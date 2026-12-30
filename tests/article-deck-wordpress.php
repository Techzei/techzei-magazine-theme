<?php
/** Verify standfirst rendering on a disposable local WordPress site. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$ids = array();
// Exercise the explicitly enabled editorial deck policy.
add_filter( 'techzei_tt5_show_article_deck', '__return_true' );
try {
	foreach ( array( 'A manually written deck.', '' ) as $excerpt ) {
		$id = wp_insert_post( array( 'post_title' => 'Deck fixture', 'post_content' => 'An introduction.', 'post_excerpt' => $excerpt, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$ids[] = $id;
		$parsed = parse_blocks( '<!-- wp:post-excerpt {"className":"tz-article-deck"} /-->' );
		$block = new WP_Block( $parsed[0], array( 'postId' => $id, 'postType' => 'post' ) );
		$html = $block->render();
		if ( $excerpt && false === strpos( $html, $excerpt ) ) { throw new RuntimeException( 'Manual deck missing.' ); }
		if ( ! $excerpt && '' !== $html ) { throw new RuntimeException( 'Automatic deck was not suppressed.' ); }
	}
} finally {
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
}
echo "Article deck rendering passed.\n";
