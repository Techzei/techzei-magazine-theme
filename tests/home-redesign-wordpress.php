<?php
/**
 * Query-level homepage v2 integration test. Run only on a disposable local site:
 * TECHZEI_WP_TEST_ROOT=/path/to/wordpress php tests/home-redesign-wordpress.php
 * Define TECHZEI_HOME_TEST_SITE=true in its wp-config.php.
 *
 * @package Techzei_TT5
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set TECHZEI_WP_TEST_ROOT to a disposable WordPress installation.\n" );
	exit( 2 );
}
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_home_v2_sections' ) || ! function_exists( 'techzei_tt5_home_v2_more_query' ) ) {
	fwrite( STDERR, "Requires a marked local disposable site with the Techzei theme active.\n" );
	exit( 2 );
}

$posts = array();
$terms = array();
$old_sticky = get_option( 'sticky_posts', array() );
$old_get = $_GET;
$scope = null;
$popular_filter = null;
$old_settings_cache = $GLOBALS['techzei_tt5_settings_resolved_cache'] ?? null;
$assert = static function ( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
};

try {
	// Real slugs are required by the production queries. Never rename or delete
	// existing terms; only remove terms created by this test.
	$categories = array();
	foreach ( array( 'phones', 'india', 'buying-guides', 'reviews', 'ai', 'apple', 'android', 'how-to' ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( $term ) {
			$categories[ $slug ] = (int) $term->term_id;
			continue;
		}
		$created = wp_insert_term( 'Home test ' . $slug . ' ' . wp_generate_uuid4(), 'category', array( 'slug' => $slug ) );
		if ( is_wp_error( $created ) ) {
			throw new RuntimeException( $created->get_error_message() );
		}
		$terms[] = (int) $created['term_id'];
		$categories[ $slug ] = (int) $created['term_id'];
	}
	$make_post = static function ( $index, $category_ids = array(), $status = 'publish', $password = '' ) use ( &$posts ) {
		$date = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS + $index * 60 );
		$id = wp_insert_post( array(
			'post_type' => 'post', 'post_status' => $status, 'post_title' => 'Home v2 fixture ' . wp_generate_uuid4(),
			'post_content' => 'Disposable integration fixture.', 'post_date' => $date,
			'post_date_gmt' => get_gmt_from_date( $date ), 'post_category' => $category_ids, 'post_password' => $password,
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( is_wp_error( $id ) ? $id->get_error_message() : 'Post creation failed.' );
		}
		$posts[] = (int) $id;
		return (int) $id;
	};
	$old_sticky = $make_post( 0 );
	$lead = $make_post( 70 );
	// The selection query checks thumbnail metadata, not attachment rendering.
	update_post_meta( $lead, '_thumbnail_id', 1 );
	update_post_meta( $old_sticky, '_thumbnail_id', 1 );
	$popular_a = $make_post( 1 );
	$popular_b = $make_post( 2 );
	$stale_review = $make_post( -200000, array( $categories['reviews'] ) );
	$stale_guide = $make_post( -200001, array( $categories['buying-guides'] ) );
	$checked_guide = $make_post( -200002, array( $categories['buying-guides'] ) );
	if ( function_exists( 'techzei_tt5_home_v2_is_fresh' ) ) {
		update_post_meta( $checked_guide, '_techzei_editorial_checked_date', current_datetime()->format( 'Y-m-d' ) );
	}
	$review_fixtures = array();
	for ( $i = 3; $i < 65; ++$i ) {
		$ids = array();
		if ( $i < 15 ) { $ids[] = $categories['buying-guides']; }
		if ( $i >= 8 && $i < 30 ) { $ids[] = $categories['phones']; $ids[] = $categories['india']; }
		if ( $i >= 20 && $i < 40 ) { $ids[] = $categories['reviews']; }
		if ( $i >= 30 && $i < 50 ) { $ids[] = $categories['ai']; }
		$id = $make_post( $i, $ids );
		if ( $i >= 20 && $i < 40 ) { $review_fixtures[] = $id; }
	}
	// The configured category must win even if another review alias exists.
	$GLOBALS['techzei_tt5_settings_resolved_cache'] = techzei_tt5_settings_resolved_values();
	$GLOBALS['techzei_tt5_settings_resolved_cache']['sidebar']['review_category'] = $categories['reviews'];
	$draft = $make_post( 100, array(), 'draft' );
	$private = $make_post( 101, array(), 'private' );
	$locked = $make_post( 102, array(), 'publish', 'fixture-password' );
	update_option( 'sticky_posts', array( $old_sticky, $popular_a ) );

	// Restrict only the queries under test to our own posts. Preserve preferred
	// post__in ordering and exclusions rather than replacing them with the scope.
	$scope = static function ( $query ) use ( &$posts ) {
		if ( 'post' !== $query->get( 'post_type' ) || 'ids' !== $query->get( 'fields' ) ) {
			return;
		}
		$preferred = $query->get( 'post__in' );
		$allowed = $preferred ? array_values( array_intersect( $preferred, $posts ) ) : $posts;
		$allowed = array_values( array_diff( $allowed, (array) $query->get( 'post__not_in' ) ) );
		$query->set( 'post__in', $allowed ? $allowed : array( 0 ) );
	};
	add_action( 'pre_get_posts', $scope, 99 );
	$assert( false !== strpos( techzei_tt5_home_v2_card( $lead, 'hero' ), '<h2 class="tz-ds-title">' ), 'The lead must follow the page H1 with an H2.' );
	$assert( false !== strpos( techzei_tt5_home_v2_card( $lead, 'text' ), '<h3 class="tz-ds-title">' ), 'Section cards must retain their H3 headings.' );
	if ( function_exists( 'techzei_tt5_home_v2_is_fresh' ) ) {
		// A malformed check must not consume the query's LIMIT ahead of a valid guide.
		$invalid_check = current_datetime()->modify( 'first day of this month' )->modify( '-1 month' )->format( 'Y-m' ) . '-32';
		update_post_meta( $stale_guide, '_techzei_editorial_checked_date', $invalid_check );
		$eligible = techzei_tt5_home_v2_ids( 1, array(), array( 'buying-guides' ), array( $stale_guide, $checked_guide ), false, '', true );
		$assert( array( $checked_guide ) === $eligible, 'Fresh filtering must skip unchecked candidates before allocation.' );
		$assert( '' !== techzei_tt5_home_v2_checked_label( $checked_guide ), 'An older checked story needs an Updated label.' );
		$assert( '' === techzei_tt5_home_v2_checked_label( $stale_guide ), 'Unchecked stories must not receive a label.' );
		$assert( false !== strpos( techzei_tt5_home_v2_card( $checked_guide, 'text' ), 'tz-v2-checked' ), 'Checked label must appear in card copy.' );
		$assert( false === strpos( techzei_tt5_home_v2_card( $lead, 'text' ), 'tz-v2-checked' ), 'Fresh stories must not receive an Updated label.' );
	}
	// Editorial selections use the same published, unlocked, image-backed rules.
	update_post_meta( $old_sticky, '_techzei_home_lead', '1' );
	update_post_meta( $draft, '_techzei_home_lead', '1' );
	update_post_meta( $draft, '_thumbnail_id', 1 );
	$assert( array( $old_sticky ) === techzei_tt5_home_v2_lead_ids(), 'Editorial lead must beat the latest image, but not expose a draft.' );
	$lead_filter = static function () use ( $draft, $locked, $lead ) { return array( $draft, $locked, $lead ); };
	add_filter( 'techzei_tt5_home_v2_lead_ids', $lead_filter );
	try {
		$assert( array( $lead ) === techzei_tt5_home_v2_lead_ids(), 'Valid filter nomination must take precedence.' );
	} finally {
		remove_filter( 'techzei_tt5_home_v2_lead_ids', $lead_filter );
	}
	delete_post_meta( $old_sticky, '_techzei_home_lead' );
	delete_post_meta( $draft, '_techzei_home_lead' );
	$popular_filter = static function () use ( $lead, $popular_b, $popular_a, $draft, $private, $locked ) {
		return array( $lead, $draft, $private, $locked, $popular_b, $popular_b, $popular_a );
	};
	add_filter( 'techzei_tt5_home_v2_most_read_ids', $popular_filter );
	$sections = techzei_tt5_home_v2_sections();
	$assert( array_slice( array_reverse( $review_fixtures ), 0, 4 ) === $sections['review_ids'], 'Sidebar must select the four newest configured-category reviews: ' . wp_json_encode( $sections['review_ids'] ) . ' expected ' . wp_json_encode( array_slice( array_reverse( $review_fixtures ), 0, 4 ) ) );
	$assert( ! in_array( $stale_review, $sections['review_ids'], true ), 'Stale reviews must not appear in the sidebar.' );
	$assert( array( $lead ) === $sections['lead'], 'Latest image post must lead instead of an old sticky.' );
	$assert( __( 'Most read', 'techzei-magazine-theme' ) === $sections['read_label'], 'Filtered popular results must use the Most read label.' );
	$assert( array( $popular_b, $popular_a ) === $sections['read'], 'Popular IDs must retain order and exclude duplicates, lead and inaccessible posts.' );
	$used = array();
	$assert( count( $sections['guides'] ) + count( $sections['highlights'] ) === 3, 'Text row must fill from eligible recent stories.' );
	foreach ( array( 'lead', 'review_ids', 'mini', 'read', 'guides', 'phones', 'reviews', 'tech', 'highlights' ) as $key ) {
		if ( 'highlights' !== $key ) { $assert( ! empty( $sections[ $key ] ), "Expected nonempty $key section." ); }
		foreach ( $sections[ $key ] as $id ) {
			$assert( in_array( $id, $posts, true ) && ! in_array( $id, array( $draft, $private, $locked ), true ), "Unexpected post in $key." );
			$assert( ! in_array( $id, $used, true ), "Duplicate post $id across section allocations." );
			$used[] = $id;
		}
	}
	$assert( $used === $sections['used'], 'Exclusion list must match all allocated cards.' );
	$assert( $sections === techzei_tt5_home_v2_sections(), 'Section allocation must be stable within the request.' );

	$all_more = array();
	$pages = techzei_tt5_home_v2_more_query( $used, 1 )->max_num_pages;
	$assert( $pages >= 2, 'Fixture must span multiple More Stories pages.' );
	for ( $page = 1; $page <= $pages; ++$page ) {
		$_GET['tz_home_page'] = (string) $page;
		$assert( $page === techzei_tt5_home_v2_page(), 'Page parameter not respected.' );
		$query = techzei_tt5_home_v2_more_query( $used, $page );
		$assert( count( $query->posts ) > 0 && count( $query->posts ) <= 12, 'Invalid More Stories page size.' );
		foreach ( $query->posts as $id ) {
			$id = (int) $id;
			$assert( in_array( $id, $posts, true ) && ! in_array( $id, array_merge( $used, $all_more, array( $draft, $private, $locked ) ), true ), 'More Stories repeats or exposes an ineligible post.' );
			$all_more[] = $id;
		}
	}
	$expected = array_values( array_diff( $posts, $used, array( $draft, $private, $locked ) ) );
	$expected_order = $expected;
	usort( $expected_order, static function ( $a, $b ) {
		$date_a = get_post_field( 'post_date', $a );
		$date_b = get_post_field( 'post_date', $b );
		return $date_a === $date_b ? $b <=> $a : strcmp( $date_b, $date_a );
	} );
	$actual_sorted = $all_more;
	sort( $expected );
	sort( $actual_sorted );
	$assert( $expected === $actual_sorted, 'Pagination must cover every remaining eligible fixture exactly once.' );
	$assert( $all_more === $expected_order, 'More Stories must remain in descending date order.' );
	foreach ( array( '0', '-1', 'bad', array( '2' ) ) as $invalid ) {
		$_GET['tz_home_page'] = $invalid;
		$assert( 1 === techzei_tt5_home_v2_page(), 'Invalid page must fall back to 1.' );
	}
	// Exercise the actual template with WordPress's global $more changed by a
	// head hook, as happens during normal page rendering.
	$_GET = array();
	$old_query = $GLOBALS['wp_query'] ?? null;
	$front_query = new WP_Query();
	$front_query->is_home = true;
	$GLOBALS['wp_query'] = $front_query;
	$front_option = static function () { return 'posts'; };
	$head_mutation = static function () { $GLOBALS['more'] = 1; };
	add_filter( 'pre_option_show_on_front', $front_option );
	add_action( 'wp_head', $head_mutation, 0 );
	ob_start();
	try {
		require get_theme_file_path( 'templates/home-redesign-preview.php' );
		$rendered = ob_get_contents();
	} finally {
		ob_end_clean();
		remove_filter( 'pre_option_show_on_front', $front_option );
		remove_action( 'wp_head', $head_mutation, 0 );
		$GLOBALS['wp_query'] = $old_query;
	}
	$assert( false !== strpos( $rendered, 'tz-v2-grid--more' ) && false !== strpos( $rendered, 'Load more stories' ), 'Rendered homepage must retain its feed and pagination after wp_head.' );
	$dom = new DOMDocument();
	$previous_errors = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $rendered );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous_errors );
	$xpath = new DOMXPath( $dom );
	$assert( false === strpos( $rendered, 'Follow Techzei' ), 'Homepage must not render the Follow module.' );
	$next_links = $xpath->query( '//*[@data-tz-more-next]' );
	$assert( 1 === $next_links->length && false !== strpos( $next_links->item( 0 )->getAttribute( 'href' ), 'tz_home_page=2' ), 'Load more must expose a crawlable page URL.' );
	$class = static function ( $name ) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $name . ' ")'; };
	$topic_icons = $xpath->query( '//*[' . $class( 'tz-topic-line-icon' ) . ']' );
	$assert( 5 === $topic_icons->length, 'Each Explore topic must have its decorative line icon.' );
	foreach ( $topic_icons as $icon ) {
		$assert( 'true' === $icon->getAttribute( 'aria-hidden' ) && 'false' === $icon->getAttribute( 'focusable' ), 'Topic icons must be decorative and unfocusable.' );
	}
	foreach ( array( 'tz-v2-mosaic', 'tz-v2-lead', 'tz-v2-mini-rail', 'tz-v2-most-read', 'tz-v2-guides', 'tz-v2-grid--phones', 'tz-v2-grid--reviews', 'tz-v2-grid--tech', 'tz-v2-grid--topics' ) as $region ) {
		$assert( 1 === $xpath->query( '//*[' . $class( $region ) . ']' )->length, "Missing or repeated rendered region: $region" );
	}
	$assert( 0 === $xpath->query( '//*[' . $class( 'tz-v2-mosaic' ) . ']//*[' . $class( 'tz-v2-guides' ) . ']' )->length, 'Text cards must sit below the mosaic.' );
	$assert( count( $sections['guides'] ) + count( $sections['highlights'] ) === $xpath->query( '//*[' . $class( 'tz-v2-guide-row' ) . ']//*[' . $class( 'tz-ds-card--vertical' ) . ']' )->length, 'More to read must render all allocated image-capable cards.' );
	$links = $xpath->query( '//main//*[self::h2 or self::h3][' . $class( 'tz-ds-title' ) . ']/a | //aside[' . $class( 'tz-v2-most-read' ) . ']//li/a' );
	$seen_urls = array();
	foreach ( $links as $link ) {
		$url = $link->getAttribute( 'href' );
		$assert( ! isset( $seen_urls[ $url ] ), 'Rendered story repeated: ' . $url );
		$seen_urls[ $url ] = true;
	}
	$assert( count( $seen_urls ) > 20, 'Expected rendered story links from multiple sections.' );
	echo "Homepage v2 WordPress query integration checks passed.\n";
} finally {
	if ( $scope ) { remove_action( 'pre_get_posts', $scope, 99 ); }
	if ( $popular_filter ) { remove_filter( 'techzei_tt5_home_v2_most_read_ids', $popular_filter ); }
	if ( null === $old_settings_cache ) { unset( $GLOBALS['techzei_tt5_settings_resolved_cache'] ); } else { $GLOBALS['techzei_tt5_settings_resolved_cache'] = $old_settings_cache; }
	$_GET = $old_get;
	update_option( 'sticky_posts', $old_sticky );
	foreach ( $posts as $id ) { wp_delete_post( $id, true ); }
	foreach ( $terms as $id ) { wp_delete_term( $id, 'category' ); }
}
