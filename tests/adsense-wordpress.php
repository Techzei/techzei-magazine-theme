<?php
/** Saved Site Editor part regression on the marked disposable CI site only. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$existing = get_block_template( get_stylesheet() . '//article-sidebar', 'wp_template_part' );
if ( $existing && 'custom' === $existing->source ) { throw new RuntimeException( 'Fixture requires a clean saved sidebar.' ); }
$old = get_option( TECHZEI_TT5_SETTINGS_OPTION, null );
$query = $GLOBALS['wp_query']; $main = $GLOBALS['wp_the_query'];
$created = array();
try {
	$settings = techzei_tt5_settings_defaults();
	$settings['values']['ads']['enabled'] = true;
	$settings['values']['ads']['placeholder'] = true;
	$settings['values']['ads']['hide_logged_in'] = false;
	$settings['values']['ads']['article_sidebar'] = '1234567890';
	$settings['values']['ads']['article_content'] = '1234567890';
	update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
	techzei_tt5_settings_invalidate_cache();
	$part = wp_insert_post( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_name' => 'article-sidebar', 'post_title' => 'Fixture sidebar', 'post_content' => '<!-- wp:paragraph --><p>Saved sidebar fixture</p><!-- /wp:paragraph -->' ), true );
	if ( is_wp_error( $part ) || ! $part ) { throw new RuntimeException( 'Saved part creation failed.' ); }
	$created[] = $part;
	wp_set_object_terms( $part, get_stylesheet(), 'wp_theme' );
	$post = wp_insert_post( array( 'post_title' => 'Ad placement fixture', 'post_status' => 'publish', 'post_content' => str_repeat( '<!-- wp:paragraph --><p>' . str_repeat( 'word ', 150 ) . '</p><!-- /wp:paragraph -->', 5 ) ), true );
	if ( is_wp_error( $post ) || ! $post ) { throw new RuntimeException( 'Post creation failed.' ); }
	$created[] = $post;
	$q = new WP_Query( array( 'p' => $post, 'post_type' => 'post' ) );
	$GLOBALS['wp_query'] = $q; $GLOBALS['wp_the_query'] = $q;
	$q->the_post();
	$saved = get_block_template( get_stylesheet() . '//article-sidebar', 'wp_template_part' );
	if ( ! $saved || 'custom' !== $saved->source ) { throw new RuntimeException( 'Saved Site Editor part not resolved.' ); }
	$content = do_blocks( '<!-- wp:post-content /-->' );
	$sidebar = do_blocks( '<!-- wp:template-part {"slug":"article-sidebar"} /-->' );
	if ( false === strpos( $content, 'tz-ad-slot--article-content' ) || false === strpos( $sidebar, 'Saved sidebar fixture' ) || false === strpos( $sidebar, 'tz-ad-slot--article-sidebar' ) ) {
		throw new RuntimeException( 'Rendered blocks did not include configured placements with saved sidebar.' );
	}
	echo "Saved Site Editor AdSense placements passed.\n";
} finally {
	$GLOBALS['wp_query'] = $query; $GLOBALS['wp_the_query'] = $main; wp_reset_postdata();
	foreach ( $created as $id ) { wp_delete_post( $id, true ); }
	if ( null === $old ) { delete_option( TECHZEI_TT5_SETTINGS_OPTION ); } else { update_option( TECHZEI_TT5_SETTINGS_OPTION, $old ); }
	techzei_tt5_settings_invalidate_cache();
}
