<?php
/**
 * Render the real front-page blocks on a disposable WordPress installation.
 *
 * TECHZEI_WP_TEST_ROOT=/path/to/wordpress php tests/homepage-wordpress.php
 * Requires WP_ENVIRONMENT_TYPE=local and TECHZEI_HOME_TEST_SITE=true.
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
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_homepage_feed_ids' ) ) {
	fwrite( STDERR, "Requires a marked local test site with the Techzei theme active.\n" );
	exit( 2 );
}

function techzei_run_homepage_regression() {
$posts    = array();
$failures = array();
$checks   = 0;
$old_get  = $_GET;
$old_sticky = get_option( 'sticky_posts', array() );
$old_settings = get_option( TECHZEI_TT5_SETTINGS_OPTION, false );
$old_front = get_option( 'show_on_front' );
$old_content = $GLOBALS['_wp_current_template_content'] ?? null;
$old_query = $GLOBALS['wp_query'];
$old_main = $GLOBALS['wp_the_query'];
$assert = static function ( $condition, $message ) use ( &$failures, &$checks ) {
	++$checks;
	if ( ! $condition ) {
		$failures[] = $message;
	}
};
$reset = static function () {
	foreach ( array_keys( $GLOBALS ) as $key ) {
		if ( 0 === strpos( $key, 'techzei_tt5_homepage_' ) ) {
			unset( $GLOBALS[ $key ] );
		}
	}
	techzei_tt5_settings_invalidate_cache();
};
$links = static function ( $html, $class, $selector = '//h2/a|//h3/a' ) {
	$dom = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	$xpath = new DOMXPath( $dom );
	$ids = array();
	foreach ( $xpath->query( '//*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]' ) as $node ) {
		foreach ( $xpath->query( str_replace( '//', './/', $selector ), $node ) as $link ) {
			$ids[] = (int) url_to_postid( $link->getAttribute( 'href' ) );
		}
	}
	return $ids;
};

try {
	update_option( 'show_on_front', 'posts' );
	for ( $i = 0; $i < 30; ++$i ) {
		$date = gmdate( 'Y-m-d H:i:s', time() - ( 30 - $i ) * 3600 );
		$id = wp_insert_post(
			array( 'post_title' => 'Homepage regression ' . $i, 'post_status' => 'publish', 'post_type' => 'post', 'post_date' => $date, 'post_date_gmt' => $date ),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$posts[] = $id;
	}

	$template = get_block_template( get_stylesheet() . '//front-page', 'wp_template' );
	if ( ! $template ) {
		throw new RuntimeException( 'Front-page template not found.' );
	}
	// Exercise both the shipped template and an actual saved Site Editor override.
	$saved = wp_insert_post(
		array(
			'post_type'    => 'wp_template',
			'post_status'  => 'publish',
			'post_name'    => 'front-page',
			'post_title'   => 'Front Page',
			'post_content' => str_replace( array( '"queryId":12', '"queryId":13' ), array( '"queryId":72', '"queryId":89' ), $template->content ),
		),
		true
	);
	if ( is_wp_error( $saved ) ) {
		throw new RuntimeException( $saved->get_error_message() );
	}
	$posts[] = $saved;
	wp_set_object_terms( $saved, get_stylesheet(), 'wp_theme' );
	$override = get_block_template( get_stylesheet() . '//front-page', 'wp_template' );
	if ( ! $override || (int) $override->wp_id !== $saved ) {
		throw new RuntimeException( 'Saved front-page override was not resolved.' );
	}
	$find_ids = static function ( $blocks ) use ( &$find_ids ) {
		$ids = array();
		foreach ( $blocks as $block ) {
			foreach ( array( 'feed' => 'tz-feed', 'sidebar' => 'tz-home-sidebar-list' ) as $role => $class ) {
				if ( 'core/query' === ( $block['blockName'] ?? '' ) && techzei_tt5_block_has_class( $block, $class ) && isset( $block['attrs']['queryId'] ) ) {
					$ids[ $role ] = $block['attrs']['queryId'];
				}
			}
			$ids = array_merge( $ids, $find_ids( $block['innerBlocks'] ?? array() ) );
		}
		return $ids;
	};
	foreach ( array( 'shipped' => $template->content, 'saved' => $override->content ) as $variant => $content ) {
		$GLOBALS['_wp_current_template_content'] = $content;
		$ids = $find_ids( parse_blocks( $content ) );
		$assert( isset( $ids['feed'], $ids['sidebar'] ), "$variant: marked query IDs missing" );
		if ( ! isset( $ids['feed'], $ids['sidebar'] ) ) {
			continue;
		}
		foreach ( array( true, false ) as $featured ) {
			foreach ( array( 0, 1, 5 ) as $sticky_count ) {
				$sticky = array_slice( $posts, 0, $sticky_count );
				update_option( 'sticky_posts', $sticky );
				$settings = techzei_tt5_settings_defaults();
				$settings['values']['homepage']['show_featured_grid'] = $featured;
				$settings['values']['homepage']['feed_count'] = 8;
				update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
				$expected = get_posts(
					array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 16, 'offset' => $featured ? 5 : 0, 'post__not_in' => $sticky, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'fields' => 'ids' )
				);
				$pages = array();
				foreach ( array( 1, 2 ) as $page ) {
					$reset();
					$_GET = array( 'query-' . $ids['feed'] . '-page' => (string) $page );
					$GLOBALS['wp_query'] = new WP_Query( array( 'post_type' => 'post' ) );
					$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
					$html = do_blocks( $content );
					$hero = $links( $html, 'tz-hero' );
					$feed = $links( $html, 'tz-feed' );
					$side = $links( $html, 'tz-home-sidebar-list' );
					$ticker = $links( $html, 'tz-ticker-list', '//a' );
					$label = "$variant featured=" . (int) $featured . " sticky=$sticky_count page=$page";
					$assert( count( $hero ) === ( $featured ? 5 : 0 ), "$label: featured count " . count( $hero ) );
					$assert( $feed === array_slice( $expected, ( $page - 1 ) * 8, 8 ), "$label: feed " . wp_json_encode( $feed ) . ' expected ' . wp_json_encode( array_slice( $expected, ( $page - 1 ) * 8, 8 ) ) );
					$assert( count( $side ) === $sticky_count, "$label: sidebar count " . count( $side ) );
					$assert( ! array_intersect( $hero, $feed ) && ! array_intersect( $hero, $side ) && ! array_intersect( $feed, $side ), "$label: section overlap" );
					$assert( ! array_intersect( $hero, $ticker ), "$label: ticker repeats featured" );
					$assert( (bool) preg_match( '/tz-home-sidebar-heading/', $html ) === ( $sticky_count > 0 ), "$label: empty sidebar heading" );
					$pages[] = $feed;
				}
				$assert( ! array_intersect( $pages[0], $pages[1] ), "$variant: repeated feed across pages" );
			}
		}
	}
	// Render a real matching-ID loop on non-home requests; the filter must be inert.
	$feed_block = null;
	$find_feed = static function ( $blocks ) use ( &$find_feed, &$feed_block ) {
		foreach ( $blocks as $block ) {
			if ( 'core/query' === ( $block['blockName'] ?? '' ) && techzei_tt5_block_has_class( $block, 'tz-feed' ) ) {
				$feed_block = $block;
			}
			$find_feed( $block['innerBlocks'] ?? array() );
		}
	};
	$find_feed( parse_blocks( $content ) );
	if ( ! $feed_block ) {
		throw new RuntimeException( 'Feed block missing from saved template.' );
	}
	foreach ( array( array( 's' => 'Homepage regression' ), array( 'author' => 1 ), array( 'cat' => 1 ) ) as $args ) {
		$GLOBALS['wp_query'] = new WP_Query( $args );
		$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
		$assert( ! is_front_page(), 'Non-home query unexpectedly identified as front page' );
		$before = array();
		$after = array();
		$record_before = static function ( $vars ) use ( &$before ) { $before[] = $vars; return $vars; };
		$record_after = static function ( $vars ) use ( &$after ) { $after[] = $vars; return $vars; };
		add_filter( 'query_loop_block_query_vars', $record_before, 9 );
		add_filter( 'query_loop_block_query_vars', $record_after, 11 );
		try {
			render_block( $feed_block );
		} finally {
			remove_filter( 'query_loop_block_query_vars', $record_before, 9 );
			remove_filter( 'query_loop_block_query_vars', $record_after, 11 );
		}
		$assert( ! empty( $before ) && $before === $after, 'Unrelated rendered query modified or not exercised' );
	}
} catch ( Throwable $error ) {
	$failures[] = $error->getMessage();
} finally {
	foreach ( $posts as $id ) {
		wp_delete_post( $id, true );
	}
	update_option( 'sticky_posts', $old_sticky );
	if ( false === $old_settings ) {
		delete_option( TECHZEI_TT5_SETTINGS_OPTION );
	} else {
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $old_settings );
	}
	update_option( 'show_on_front', $old_front );
	$_GET = $old_get;
	$GLOBALS['_wp_current_template_content'] = $old_content;
	$GLOBALS['wp_query'] = $old_query;
	$GLOBALS['wp_the_query'] = $old_main;
	$reset();
}
echo 'WordPress ' . get_bloginfo( 'version' ) . ": $checks checks, " . count( $failures ) . " failures\n";
foreach ( $failures as $failure ) {
	fwrite( STDERR, "FAIL $failure\n" );
}
return $failures ? 1 : 0;
}

exit( techzei_run_homepage_regression() );
