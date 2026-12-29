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
	// Simulate metadata from a newly generated upload without touching media files.
	$attachment = wp_insert_attachment( array( 'post_title' => 'Card image fixture', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), '2026/01/techzei-card-fixture.jpg', $ids[0], true );
	if ( is_wp_error( $attachment ) ) { throw new RuntimeException( $attachment->get_error_message() ); }
	$ids[] = $attachment;
	update_attached_file( $attachment, '2026/01/techzei-card-fixture.jpg' );
	$sizes = array();
	foreach ( array( 160, 240, 360, 720 ) as $width ) {
		$sizes[ 720 === $width ? 'techzei-tile' : 'techzei-card-' . $width ] = array( 'file' => "techzei-card-fixture-{$width}x" . ( $width * 3 / 4 ) . '.jpg', 'width' => $width, 'height' => $width * 3 / 4, 'mime-type' => 'image/jpeg' );
	}
	wp_update_attachment_metadata( $attachment, array( 'file' => '2026/01/techzei-card-fixture.jpg', 'width' => 720, 'height' => 540, 'sizes' => $sizes ) );
	update_post_meta( $ids[0], '_thumbnail_id', $attachment );
	$card = techzei_tt5_render_editorial_card( array( 'postId' => $ids[0], 'variant' => 'mini' ), (object) array( 'context' => array() ) );
	if ( false === strpos( $card, 'sizes="' ) || false === strpos( $card, '160w' ) || false === strpos( $card, '360w' ) || false === strpos( $card, 'loading="lazy"' ) ) {
		throw new RuntimeException( 'Mini card must offer responsive, lazy-loaded crops.' );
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
