<?php
// Standalone rendering fixture; the WordPress integration suite should also be run.
define( 'ABSPATH', __DIR__ );
function absint( $n ) { return abs( (int) $n ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function is_wp_error( $s ) { return false; }
function get_term( $id, $tax ) { return $id ? (object) array( 'slug' => 'phones', 'name' => 'Phones', 'description' => 'Phone coverage', 'count' => 12 ) : null; }
function get_term_link( $term ) { return '/topics/phones/'; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function _n( $a, $b, $n, $domain ) { return 1 === $n ? $a : $b; }
function __( $s, $domain ) { return $s; }
function number_format_i18n( $n, $d = 0 ) { return number_format( $n, $d ); }
function get_post( $id ) { return 2 === $id ? null : (object) array( 'post_status' => 3 === $id ? 'draft' : 'publish', 'post_author' => 1 ); }
function post_password_required( $post ) { return false; }
function get_the_category( $id ) { return array( (object) array( 'term_id' => 1, 'slug' => 'phones', 'name' => 'Phones' ) ); }
function get_post_meta( $id, $key, $single ) { return 0; }
function get_post_thumbnail_id( $id ) { return $id; }
function wp_get_attachment_metadata( $id ) { return array( 'sizes' => array( 'techzei-card-360' => array( 'width' => 360 ) ) ); }
function get_the_post_thumbnail( $id, $size, $attrs ) { return '<img alt="" src="data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400"><rect width="640" height="400" fill="#537f9f"/><circle cx="350" cy="160" r="100" fill="#25a7b5"/></svg>' ) . '">'; }
function get_the_date( $format, $id ) { return DATE_W3C === $format ? '2026-12-29T12:00:00+00:00' : '29 Dec 2026'; }
function get_the_author_meta( $key, $id ) { return 'Jash Jacob'; }
function get_the_title( $id ) { return 'A detailed guide to setting up a new phone, with a very long headline'; }
function get_permalink( $id ) { return '/story/'; }
require __DIR__ . '/../inc/editorial-card.php';
$block = (object) array( 'context' => array( 'postId' => 1 ) );
if ( isset( $argv[1] ) && 'check' === $argv[1] ) {
	if ( 'buying-guides' !== techzei_tt5_card_category_key( 'buying-guides' ) || 'reviews' !== techzei_tt5_card_category_key( 'review' ) || 'other' !== techzei_tt5_card_category_key( 'unknown' ) || '' !== techzei_tt5_render_editorial_card( array( 'postId' => 3 ), $block ) || '' !== techzei_tt5_render_editorial_card( array( 'postId' => 2 ), $block ) || '' !== techzei_tt5_render_editorial_card( array( 'variant' => 'topic' ), $block ) ) {
		exit( 1 );
	}
	echo "Card visibility checks passed.\n";
	exit;
}
foreach ( array( 'mini', 'hero', 'text', 'horizontal', 'portrait', 'vertical', 'topic' ) as $variant ) {
	echo techzei_tt5_render_editorial_card( array( 'variant' => $variant, 'termId' => 1, 'score' => 8.5 ), $block );
}
