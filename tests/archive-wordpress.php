<?php
/** Read-only render probe. TECHZEI_WP_TEST_ROOT=/path/to/local/wp php tests/archive-wordpress.php */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set TECHZEI_WP_TEST_ROOT to a disposable WordPress installation.\n" );
	exit( 2 );
}
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_render_editorial_card' ) ) {
	fwrite( STDERR, "Requires a marked local Techzei test site.\n" );
	exit( 2 );
}
$term = get_term_by( 'slug', getenv( 'TECHZEI_ARCHIVE_SLUG' ) ?: 'phones', 'category' );
if ( ! $term ) {
	fwrite( STDERR, "Test category not found.\n" );
	exit( 2 );
}
$GLOBALS['wp_query'] = new WP_Query( array( 'cat' => $term->term_id, 'posts_per_page' => 10 ) );
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
// Use the actual hierarchy, including more-specific and database-saved templates.
$path = get_category_template();
if ( ! $path ) {
	$path = get_archive_template();
}
$content = $GLOBALS['_wp_current_template_content'] ?? '';
$id = $GLOBALS['_wp_current_template_id'] ?? '';
if ( ! $path || '' === $content || '' === wp_get_document_title() ) {
	throw new RuntimeException( 'Expected a resolved block template and document title.' );
}
$html = do_blocks( $content );
if ( '' === trim( $html ) ) {
	throw new RuntimeException( 'Archive block render was empty.' );
}
$resolved = $id ? get_block_template( $id ) : null;
if ( ! $resolved ) {
	throw new RuntimeException( 'Could not resolve the selected block template.' );
}
if ( 'custom' === $resolved->source && 'custom' !== $resolved->origin && empty( $resolved->wp_id ) ) {
	throw new RuntimeException( 'Saved template has no database ID.' );
}
echo 'Archive rendered: ' . $id . ' (source: ' . $resolved->source . ", " . strlen( $html ) . " bytes).\n";
