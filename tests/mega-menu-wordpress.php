<?php
/** Render actual primary navigation on a marked disposable WordPress site. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$created_terms = array(); $posts = array(); $terms = array();
// The disposable runner uses plain permalinks; emulate Techzei's topic URLs.
add_filter( 'category_link', static function ( $url, $id ) {
	$term = get_term( $id, 'category' );
	return $term && ! is_wp_error( $term ) ? home_url( '/topics/' . $term->slug . '/' ) : $url;
}, 10, 2 );
try {
	foreach ( techzei_tt5_mega_topics() as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$result = wp_insert_term( $label, 'category', array( 'slug' => $slug ) );
			if ( is_wp_error( $result ) ) { throw new RuntimeException( 'Term fixture failed.' ); }
			$created_terms[] = $result['term_id']; $terms[] = $result['term_id'];
		} else { $terms[] = $term->term_id; }
	}
	for ( $i = 0; $i < 4; $i++ ) {
		$id = wp_insert_post( array( 'post_title' => 'Mega menu fixture ' . $i, 'post_status' => 'publish', 'post_category' => $terms ), true );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Post fixture failed.' ); }
		$posts[] = $id;
	}
	$old = wp_insert_post( array( 'post_title' => 'Expired review fixture', 'post_status' => 'publish', 'post_date' => gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS ), 'post_category' => array( $terms[1] ) ), true );
	if ( is_wp_error( $old ) || ! $old ) { throw new RuntimeException( 'Old review fixture failed.' ); }
	$posts[] = $old;
	$links = '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => 'Home', 'url' => home_url( '/' ), 'kind' => 'custom' ) ) . ' /-->';
	foreach ( techzei_tt5_mega_topics() as $slug => $label ) {
		$links .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'url' => home_url( '/topics/' . $slug . '/' ), 'kind' => 'custom' ) ) . ' /-->';
	}
	$nav = '<!-- wp:navigation {"className":"tz-header-primary","overlayMenu":"never"} -->' . $links . '<!-- /wp:navigation -->';
	$html = do_blocks( $nav );
	if ( false !== strpos( $html, '>Home</a>' ) ) { throw new RuntimeException( 'Primary Home link was not removed.' ); }
	$mobile_home = do_blocks( '<!-- wp:html --><details class="tz-header-mobile-menu"><summary>Menu</summary><nav><a href="' . esc_url( home_url( '/' ) ) . '">Home</a><a href="/topics/news/">News</a></nav></details><!-- /wp:html -->' );
	if ( false !== strpos( $mobile_home, '>Home</a>' ) || false === strpos( $mobile_home, '>News</a>' ) ) { throw new RuntimeException( 'Mobile Home link removal failed.' ); }
	if ( false !== strpos( $html, 'Expired review fixture' ) ) { throw new RuntimeException( 'Stale review appeared in the menu.' ); }
	$menu_count = count( techzei_tt5_mega_topics() );
	$story_count = 4 * $menu_count;
	if ( $menu_count !== substr_count( $html, 'class="tz-mega-menu"' ) || $story_count !== substr_count( $html, 'Mega menu fixture ' ) || $menu_count !== substr_count( $html, '>Show more</a>' ) ) {
		throw new RuntimeException( 'Primary disclosures or story links missing.' );
	}
	if ( $story_count !== substr_count( $html, 'class="tz-mega-story"' ) || $story_count !== substr_count( $html, 'class="tz-mega-copy"' ) ) {
		throw new RuntimeException( 'Mega-menu story cards missing.' );
	}
	$social = do_blocks( '<!-- wp:html --><div class="tz-header-social"><a href="/feed/">RSS</a></div><!-- /wp:html -->' );
	if ( 3 !== substr_count( $social, '<svg' ) || false === strpos( $social, 'aria-label="YouTube"' ) ) {
		throw new RuntimeException( 'Saved header social icons were not restored.' );
	}
	$other = do_blocks( str_replace( 'tz-header-primary', 'other-navigation', $nav ) );
	if ( false !== strpos( $other, 'tz-mega-menu' ) ) { throw new RuntimeException( 'Unrelated navigation changed.' ); }
	// Older saved headers omit Phones on both desktop and mobile.
	$old_links = '';
	foreach ( array( 'review' => 'Reviews', 'how-to' => 'How To' ) as $slug => $label ) {
		$old_links .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'url' => home_url( '/topics/' . $slug . '/' ), 'kind' => 'custom' ) ) . ' /-->';
	}
	$old_nav = do_blocks( '<!-- wp:navigation {"className":"tz-header-primary","overlayMenu":"never"} -->' . $old_links . '<!-- /wp:navigation -->' );
	if ( 3 !== substr_count( $old_nav, 'class="tz-mega-menu"' ) || 1 !== substr_count( $old_nav, '>Phones</span>' ) ) {
		throw new RuntimeException( 'Saved desktop header did not recover Phones.' );
	}
	$mobile = do_blocks( '<!-- wp:html --><details class="tz-header-mobile-menu"><summary>Menu</summary><nav><a href="/reviews/">Reviews</a></nav></details><!-- /wp:html -->' );
	if ( 1 !== substr_count( $mobile, '>Phones</a>' ) ) { throw new RuntimeException( 'Saved mobile header did not recover Phones.' ); }
	if ( 1 !== substr_count( techzei_tt5_mega_mobile_header( $mobile ), '>Phones</a>' ) ) { throw new RuntimeException( 'Duplicate mobile Phones link.' ); }
	echo "Rendered mega-menu checks passed.\n";
} finally {
	foreach ( $posts as $id ) { wp_delete_post( $id, true ); }
	foreach ( $created_terms as $id ) { wp_delete_term( $id, 'category' ); }
}
