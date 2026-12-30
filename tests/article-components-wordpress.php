<?php
/** Render article enhancements only on a marked disposable WordPress site. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$id = wp_insert_post( array( 'post_title' => 'Article components fixture', 'post_status' => 'publish', 'post_date' => '2001-06-15 12:00:00', 'post_content' => "<!-- wp:paragraph --><p>One.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Two.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Three.</p><!-- /wp:paragraph -->" ), true );
if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Fixture creation failed.' ); }
$query = $GLOBALS['wp_query'];
$main = $GLOBALS['wp_the_query'];
$original_user = get_current_user_id();
$original_post = $_POST;
$neighbors = array();
try {
	// WordPress initializes a backdated insert's modified date to its publish
	// date. Perform a real update so this fixture represents an older edit.
	$updated = wp_update_post( array( 'ID' => $id, 'post_title' => 'Updated article components fixture' ), true );
	if ( is_wp_error( $updated ) || ! $updated ) { throw new RuntimeException( 'Fixture update failed.' ); }
	foreach ( array( '2001-06-14 12:00:00', '2001-06-16 12:00:00' ) as $date ) {
		$neighbor = wp_insert_post( array( 'post_title' => 'Article navigation fixture ' . $date, 'post_status' => 'publish', 'post_date' => $date ), true );
		if ( is_wp_error( $neighbor ) || ! $neighbor ) { throw new RuntimeException( 'Navigation fixture creation failed.' ); }
		$neighbors[] = $neighbor;
	}
	// Exercise the editor save against real capabilities, nonces and posts.
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	if ( ! $admins ) { throw new RuntimeException( 'Fixture administrator missing.' ); }
	wp_set_current_user( $admins[0] );
	for ( $i = 0; $i < 3; $i++ ) {
		$pick = wp_insert_post( array( 'post_title' => 'More read fixture ' . $i, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $pick ) || ! $pick ) { throw new RuntimeException( 'Pick fixture creation failed.' ); }
		$neighbors[] = $pick;
	}
	$_POST = array( 'techzei_article_editor_nonce' => wp_create_nonce( 'techzei_article_editor_' . $id ), 'techzei_article_components' => '1', 'techzei_more_read_ids' => implode( ',', $neighbors ) );
	techzei_tt5_article_editor_save( $id );
	if ( array_map( 'intval', get_post_meta( $id, '_techzei_more_read_ids', true ) ) !== array_map( 'intval', $neighbors ) ) { throw new RuntimeException( 'Editor picks not saved.' ); }
	$_POST['techzei_more_read_ids'] = 'invalid';
	techzei_tt5_article_editor_save( $id );
	if ( count( get_post_meta( $id, '_techzei_more_read_ids', true ) ) !== 5 ) { throw new RuntimeException( 'Invalid picks erased existing selections.' ); }
	delete_post_meta( $id, '_techzei_more_read_ids' );
	update_post_meta( $id, '_techzei_article_components', '1' );
	update_post_meta( $id, '_techzei_review_score', '8.5' );
	update_post_meta( $id, '_techzei_buying_guide_comparison', array(
		'caption' => 'Fixture comparison', 'products' => array( 'A', 'B' ),
		'rows' => array( array( 'label' => 'Price', 'values' => array( '100', '200' ) ) ),
	) );
	$single = new WP_Query();
	$GLOBALS['wp_query'] = $single;
	$GLOBALS['wp_the_query'] = $single;
	$single->query( array( 'p' => $id, 'post_type' => 'post' ) );
	$single->the_post();
	$comparison = do_shortcode( '[techzei_buying_guide_comparison]' );
	if ( false === strpos( $comparison, '<th scope="row">Price</th>' ) || false === strpos( $comparison, '<caption>Fixture comparison</caption>' ) ) { throw new RuntimeException( 'Comparison shortcode did not render accessible table.' ); }
	$template = file_get_contents( get_theme_file_path( 'templates/single.html' ) );
	// Match get_the_block_template_html(): shortcodes run before blocks.
	$html = do_blocks( do_shortcode( shortcode_unautop( $template ) ) );
	if ( false === strpos( $html, 'data-copy-url=' ) ) { throw new RuntimeException( 'Copy control did not render.' ); }
	if ( false === strpos( $html, 'tz-article-content' ) ) { throw new RuntimeException( 'Article content did not render.' ); }
	if ( false === strpos( $html, 'tz-article-updated' ) ) { throw new RuntimeException( 'Older article update date did not render.' ); }
	if ( false === strpos( $html, 'tz-author-profile' ) ) { throw new RuntimeException( 'Author profile did not render.' ); }
	$navigation = do_blocks( file_get_contents( get_theme_file_path( 'parts/post-navigation.html' ) ) );
	foreach ( array( 'rel="prev"', 'rel="next"' ) as $rel ) {
		if ( false === strpos( $navigation, $rel ) ) { throw new RuntimeException( 'Missing navigation link: ' . $rel ); }
	}
	if ( 8.5 !== apply_filters( 'techzei_tt5_home_v2_review_score', null, $id ) ) { throw new RuntimeException( 'Shared review score did not resolve.' ); }
	echo "Rendered article components passed.\n";
} finally {
	$_POST = $original_post;
	wp_set_current_user( $original_user );
	$GLOBALS['wp_query'] = $query;
	$GLOBALS['wp_the_query'] = $main;
	wp_reset_postdata();
	foreach ( $neighbors as $neighbor ) { wp_delete_post( $neighbor, true ); }
	wp_delete_post( $id, true );
}
