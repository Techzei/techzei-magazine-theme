<?php
/** Render the registered card block on the marked disposable WordPress site. */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set TECHZEI_WP_TEST_ROOT to a disposable WordPress installation.\n" );
	exit( 2 );
}
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE || ! WP_Block_Type_Registry::get_instance()->is_registered( 'techzei/editorial-card' ) ) {
	fwrite( STDERR, "Requires a marked local test site with the Techzei theme active.\n" );
	exit( 2 );
}
$ids = array();
try {
	foreach ( array( 'publish', 'draft' ) as $status ) {
		$id = wp_insert_post( array( 'post_title' => 'Card fixture &amp; headline', 'post_status' => $status, 'post_type' => 'post' ), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$ids[] = $id;
	}
	foreach ( array( 'mini', 'hero', 'text', 'horizontal', 'portrait', 'vertical' ) as $variant ) {
		$attrs = array( 'variant' => $variant, 'postId' => $ids[0], 'score' => 8.5 );
		$html  = render_block( array( 'blockName' => 'techzei/editorial-card', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
		if ( false === strpos( $html, 'tz-ds-card--' . $variant ) || 1 !== substr_count( $html, '<a ' ) || false === strpos( $html, '/10' ) ) {
			throw new RuntimeException( "Invalid $variant card." );
		}
	}
	$attrs = array( 'variant' => 'text', 'postId' => $ids[1] );
	if ( '' !== render_block( array( 'blockName' => 'techzei/editorial-card', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ) ) {
		throw new RuntimeException( 'Draft card must not render.' );
	}
	echo "Registered editorial card variants passed.\n";
} finally {
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
}
