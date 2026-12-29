<?php
/** Render the archive blocks on a marked disposable WordPress installation. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$term = wp_insert_term( 'Archive fixture ' . wp_generate_uuid4(), 'category' );
if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
$ids = array();
$query = $GLOBALS['wp_query'];
$main = $GLOBALS['wp_the_query'];
$sticky = get_option( 'sticky_posts', array() );
try {
	for ( $i = 0; $i < 3; ++$i ) {
		$id = wp_insert_post( array( 'post_title' => 'Archive fixture story ' . $i, 'post_status' => 'publish', 'post_category' => array( (int) $term['term_id'] ) ), true );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Post creation failed.' ); }
		$ids[] = $id;
	}
	update_option( 'sticky_posts', array( $ids[0] ) );
	$archive_query = new WP_Query();
	$GLOBALS['wp_query'] = $archive_query;
	$GLOBALS['wp_the_query'] = $archive_query;
	$archive_query->query( array( 'cat' => (int) $term['term_id'], 'posts_per_page' => 10 ) );
	if ( ! $archive_query->posts || (int) $archive_query->posts[0]->ID !== (int) $ids[0] ) {
		throw new RuntimeException( 'Pinned category story was not first.' );
	}
	$html = do_blocks( file_get_contents( get_theme_file_path( 'templates/archive.html' ) ) );
	if ( 3 !== substr_count( $html, 'tz-ds-card--horizontal' ) || false === strpos( $html, 'tz-archive-v2-header' ) ) {
		throw new RuntimeException( 'Archive did not render the expected three cards and header.' );
	}
	echo "Rendered archive blocks passed.\n";
} finally {
	$GLOBALS['wp_query'] = $query;
	$GLOBALS['wp_the_query'] = $main;
	wp_reset_postdata();
	update_option( 'sticky_posts', $sticky );
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	wp_delete_term( (int) $term['term_id'], 'category' );
}
