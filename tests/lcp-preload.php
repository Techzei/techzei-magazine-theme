<?php
/** Standalone regression for responsive LCP hints and article scoping. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_singular( $type ) { return ! empty( $GLOBALS['article'] ) && 'post' === $type; }
function is_feed() { return ! empty( $GLOBALS['feed'] ); }
function get_queried_object_id() { return 42; }
function post_password_required( $id ) { return ! empty( $GLOBALS['protected'] ); }
function apply_filters( $name, $value, ...$args ) { return empty( $GLOBALS['disabled'] ) && $value; }
function get_post_thumbnail_id( $id ) { return empty( $GLOBALS['missing'] ) ? 99 : 0; }
function wp_get_attachment_image_src( $id, $size ) { return 99 === $id && 'techzei-hero' === $size ? array( '/hero.jpg' ) : false; }
function wp_get_attachment_image_srcset( $id, $size ) { return empty( $GLOBALS['no_srcset'] ) ? '/small.jpg 720w, /hero.jpg 1440w' : false; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
require dirname( __DIR__ ) . '/inc/setup.php';

foreach ( array( 'other', 'feed', 'protected', 'disabled', 'missing', 'article', 'no_srcset' ) as $case ) {
	foreach ( array( 'article', 'feed', 'protected', 'disabled', 'missing', 'no_srcset' ) as $flag ) {
		$GLOBALS[ $flag ] = $case === $flag || ( 'article' === $flag && 'other' !== $case );
	}
	ob_start();
	techzei_tt5_article_hero_preload();
	$html = ob_get_clean();
	$expected = in_array( $case, array( 'article', 'no_srcset' ), true );
	if ( $expected !== ( '' !== $html ) || ( $expected && ( false === strpos( $html, 'fetchpriority="high"' ) || ( 'article' === $case && false === strpos( $html, 'imagesizes="(max-width: 900px) 100vw, 1220px"' ) ) ) ) || ( 'no_srcset' === $case && false !== strpos( $html, 'imagesrcset' ) ) ) {
		fwrite( STDERR, "Unexpected preload output for $case\n" );
		exit( 1 );
	}
}
echo "LCP preload regression passed.\n";
