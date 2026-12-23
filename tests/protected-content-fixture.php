<?php
/**
 * Exercise protected-content metadata and TOC guards without a WordPress DB.
 * Run with: php tests/protected-content-fixture.php
 *
 * @package Techzei_TT5
 */

define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['tz_protected_fixture_locked'] = false;
$GLOBALS['tz_protected_fixture_post']   = (object) array(
	'ID'            => 41,
	'post_type'     => 'post',
	'post_password' => 'fixture-secret',
	'post_excerpt'  => '',
	'post_content'  => '<h2>Public setup</h2><h2>Public options</h2><h2>Public finish</h2>',
);

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_shortcode( ...$args ) {}
function is_singular( $post_type = '' ) {
	return '' === $post_type || 'post' === $post_type;
}
function absint( $value ) {
	return abs( (int) $value );
}
function get_post( $post = null ) {
	return $GLOBALS['tz_protected_fixture_post'];
}
function get_post_field( $field, $post_id ) {
	return $GLOBALS['tz_protected_fixture_post']->{$field};
}
function post_password_required( $post = null ) {
	$post = is_object( $post ) ? $post : $GLOBALS['tz_protected_fixture_post'];
	return ! empty( $GLOBALS['tz_protected_fixture_locked'] ) && ! empty( $post->post_password );
}
function get_the_ID() {
	return $GLOBALS['tz_protected_fixture_post']->ID;
}
function get_the_category( $post_id = 0 ) {
	return array( (object) array( 'term_id' => 9, 'slug' => 'how-to', 'name' => 'How To' ) );
}
function get_ancestors( $term_id, $taxonomy, $resource_type = '' ) {
	return array();
}
function get_term( $term_id, $taxonomy = '' ) {
	return null;
}
function is_wp_error( $thing ) {
	return false;
}
function sanitize_title( $title ) {
	return trim( preg_replace( '/[^a-z0-9]+/i', '-', strtolower( (string) $title ) ), '-' );
}
function get_bloginfo( $show = '' ) {
	return 'description' === $show ? 'Techzei site description' : 'UTF-8';
}
function is_admin() {
	return false;
}
function is_feed() {
	return false;
}
function is_trackback() {
	return false;
}
function __( $text, $domain = '' ) {
	return $text;
}
function strip_shortcodes( $text ) {
	return preg_replace( '/\[[^\]]+\]/', '', (string) $text );
}
function wp_strip_all_tags( $text ) {
	return strip_tags( (string) $text );
}
function wp_html_excerpt( $text, $length, $more = null ) {
	return strlen( $text ) > $length ? substr( $text, 0, $length ) . $more : $text;
}

require dirname( __DIR__ ) . '/inc/editorial.php';
require dirname( __DIR__ ) . '/inc/seo.php';

$secret_content = '<h2>Secret section alpha</h2><p>Protected paragraph sentinel-91x</p><h2>Secret section beta</h2><h2>Secret section gamma</h2>';
$GLOBALS['tz_protected_fixture_post']->post_content = $secret_content;
$GLOBALS['tz_protected_fixture_post']->post_excerpt = '';
$GLOBALS['tz_protected_fixture_locked']             = true;

$description = techzei_tt5_meta_description();
if ( 'Techzei site description' !== $description || false !== strpos( $description, 'sentinel-91x' ) ) {
	fwrite( STDERR, "Protected content leaked into fallback metadata.\n" );
	exit( 1 );
}
if ( techzei_tt5_should_add_article_toc_ids( 41 ) || '' !== techzei_tt5_article_toc() ) {
	fwrite( STDERR, "Protected headings leaked into the table of contents.\n" );
	exit( 1 );
}
if ( $secret_content !== techzei_tt5_add_article_toc_ids( $secret_content, array() ) ) {
	fwrite( STDERR, "Protected headings received generated IDs while locked.\n" );
	exit( 1 );
}

$GLOBALS['tz_protected_fixture_locked'] = false;
$description = techzei_tt5_meta_description();
if ( false === strpos( $description, 'sentinel-91x' ) || ! techzei_tt5_should_add_article_toc_ids( 41 ) ) {
	fwrite( STDERR, "Public article metadata or TOC behavior regressed.\n" );
	exit( 1 );
}

$GLOBALS['tz_protected_fixture_post']->post_excerpt = 'Manual public excerpt';
$GLOBALS['tz_protected_fixture_locked']             = true;
if ( 'Techzei site description' !== techzei_tt5_meta_description() ) {
	fwrite( STDERR, "Protected manual excerpt leaked into fallback metadata.\n" );
	exit( 1 );
}

if ( techzei_tt5_has_seo_provider() ) {
	fwrite( STDERR, "SEO provider unexpectedly detected before the provider fixture.\n" );
	exit( 1 );
}
if ( ! class_exists( 'WPSEO_Options' ) ) {
	class WPSEO_Options {}
}
if ( ! techzei_tt5_has_seo_provider() ) {
	fwrite( STDERR, "SEO provider fixture was not detected.\n" );
	exit( 1 );
}
ob_start();
techzei_tt5_output_meta_tags();
$provider_output = ob_get_clean();
if ( '' !== $provider_output ) {
	fwrite( STDERR, "Theme emitted duplicate metadata while an SEO provider is active.\n" );
	exit( 1 );
}

fwrite( STDOUT, "Protected content fixture checks passed.\n" );
