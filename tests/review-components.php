<?php
/** Isolated shortcode contracts. Run: php tests/review-components.php */
define( 'ABSPATH', __DIR__ );
$GLOBALS['filters'] = array();
$GLOBALS['shortcodes'] = array();
$GLOBALS['score'] = '8.5';
function add_filter( $name, $callback, $priority, $args ) { $GLOBALS['filters'][ $name ][] = $callback; }
function add_shortcode( $name, $callback ) { $GLOBALS['shortcodes'][ $name ] = $callback; }
function add_action( $name, $callback ) {}
function wp_is_post_revision( $id ) { return false; }
function wp_is_post_autosave( $id ) { return false; }
function current_user_can( $cap, $id ) { return $GLOBALS['can_edit'] ?? true; }
function wp_unslash( $value ) { return $value; }
function wp_slash( $value ) { return $value; }
function sanitize_textarea_field( $value ) { return $value; }
function esc_url_raw( $value, $protocols ) { return $value; }
function has_shortcode( $source, $tag ) { return false !== strpos( $source, '[' . $tag ); }
function sanitize_text_field( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['saved'] = $value; }
function delete_post_meta( $id, $key ) { $GLOBALS['saved'] = null; }
function apply_filters( $name, $value, ...$args ) {
	foreach ( $GLOBALS['filters'][ $name ] ?? array() as $callback ) { $value = $callback( $value, ...$args ); }
	return $value;
}
function absint( $value ) { return abs( (int) $value ); }
function get_post_meta( $id, $key, $single ) {
	if ( 42 !== $id ) { return ''; }
	if ( '_techzei_review_score' === $key ) { return $GLOBALS['score']; }
	return '_techzei_review_details' === $key ? ( $GLOBALS['article_details'] ?? '' ) : '';
}
function is_singular( $type ) { return true; }
function in_the_loop() { return true; }
function is_main_query() { return $GLOBALS['main_query'] ?? true; }
function is_feed() { return false; }
function post_password_required() { return false; }
function get_post_field( $field, $id, $context ) { return $GLOBALS['source'] ?? ''; }
function get_the_ID() { return 42; }
function shortcode_atts( $defaults, $atts, $name ) { return array_merge( $defaults, array_intersect_key( (array) $atts, $defaults ) ); }
function __( $text, $domain ) { return $text; }
function esc_html__( $text, $domain ) { return esc_html( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $text, $protocols ) { return esc_attr( $text ); }
function number_format_i18n( $number, $decimals ) { return number_format( $number, $decimals ); }
function current_time( $format ) { return '2026-12-29'; }
require dirname( __DIR__ ) . '/inc/review-components.php';
$assert = static function ( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } };
$_POST = array( 'techzei_review_score_nonce' => 'valid', 'techzei_review_score' => '8.5' );
techzei_tt5_review_score_save( 42 );
$assert( '8.5' === $GLOBALS['saved'], 'Editorial score not saved.' );
foreach ( array( '11', '-1', '8.55', 'bad' ) as $invalid ) {
	$_POST['techzei_review_score'] = $invalid;
	techzei_tt5_review_score_save( 42 );
	$assert( '8.5' === $GLOBALS['saved'], 'Invalid score overwrote saved score.' );
}
$_POST['techzei_review_score'] = '';
$_POST['techzei_review_score_nonce'] = 'invalid';
techzei_tt5_review_score_save( 42 );
$assert( '8.5' === $GLOBALS['saved'], 'Invalid nonce cleared score.' );
$_POST['techzei_review_score_nonce'] = 'valid';
$GLOBALS['can_edit'] = false;
techzei_tt5_review_score_save( 42 );
$assert( '8.5' === $GLOBALS['saved'], 'Unauthorized edit cleared score.' );
$GLOBALS['can_edit'] = true;
techzei_tt5_review_score_save( 42 );
$assert( null === $GLOBALS['saved'], 'Blank score was not cleared.' );
$assert( 4 === count( $GLOBALS['shortcodes'] ), 'Shortcodes not registered.' );
$assert( 8.5 === apply_filters( 'techzei_tt5_home_v2_review_score', null, 42 ), 'Shared score missing.' );
$assert( false !== strpos( techzei_tt5_review_score_shortcode(), '8.5/10' ), 'Standalone score missing.' );
$assert( null === techzei_tt5_review_component_post_score( 0 ), 'Missing post should not have a score.' );
$assert( 9.0 === techzei_tt5_review_component_score_filter( 9, 42 ), 'Existing score provider must win.' );
$assert( 8.5 === techzei_tt5_review_component_score_filter( 'invalid', 42 ), 'Invalid provider should fall back to editorial score.' );
$verdict = techzei_tt5_review_verdict_shortcode( array( 'verdict' => '<script>x</script>', 'for' => 'Readers', 'skip' => 'Gamers' ) );
$assert( false !== strpos( $verdict, '8.5/10' ) && false === strpos( $verdict, '<script>' ) && false !== strpos( $verdict, '&lt;script&gt;' ), 'Score or escaping invalid.' );
foreach ( array( '', 'bad', -1, 11 ) as $invalid ) {
	$GLOBALS['score'] = $invalid;
	$assert( '' === techzei_tt5_review_score_shortcode(), 'Invalid score produced a badge.' );
	$assert( '' === techzei_tt5_review_verdict_shortcode( array( 'verdict' => 'Verdict' ) ), 'Invalid score accepted.' );
	$unrated = techzei_tt5_review_verdict_shortcode( array( 'verdict' => 'Verdict', 'for' => 'Readers', 'skip' => 'Gamers' ) );
	$assert( false !== strpos( $unrated, 'Verdict' ) && false === strpos( $unrated, '/10' ), 'Unrated verdict should render without a score.' );
}
$GLOBALS['score'] = 0;
$assert( false !== strpos( techzei_tt5_review_score_shortcode(), '0.0/10' ), 'Zero badge lost.' );
$assert( '' === techzei_tt5_review_verdict_shortcode( array( 'verdict' => 'Verdict' ) ), 'Incomplete audience guidance accepted.' );
$assert( false !== strpos( techzei_tt5_review_verdict_shortcode( array( 'verdict' => 'Verdict', 'for' => 'Readers', 'skip' => 'Gamers' ) ), '0.0/10' ), 'Zero score lost.' );
$assert( '' === techzei_tt5_review_pros_cons_shortcode( array( 'pros' => 'Fast' ) ), 'Incomplete lists accepted.' );
$lists = techzei_tt5_review_pros_cons_shortcode( array( 'pros' => 'Fast|<b>Bright</b>', 'cons' => 'Heavy' ) );
$assert( false !== strpos( $lists, '&lt;b&gt;Bright' ) && false !== strpos( $lists, 'tz-review-cons' ), 'Lists not escaped or separated.' );
$price = array( 'product' => 'Phone', 'price' => '₹20,000', 'retailer' => 'Shop', 'url' => 'https://example.test/item?a=1&b=2', 'checked' => '2026-12-29', 'disclosure' => 'We may earn a commission.' );
$html = techzei_tt5_price_guide_shortcode( $price );
$assert( false !== strpos( $html, 'rel="sponsored' ) && false !== strpos( $html, '2026-12-29' ) && false !== strpos( $html, 'commission' ) && false !== strpos( $html, '&amp;' ), 'Price disclosure or link invalid.' );
foreach ( array_keys( $price ) as $key ) {
	$bad = $price; unset( $bad[ $key ] );
	$assert( '' === techzei_tt5_price_guide_shortcode( $bad ), "Missing $key accepted." );
}
foreach ( array( 'javascript:alert(1)', '//example.test', 'https://user@example.test' ) as $url ) {
	$bad = $price; $bad['url'] = $url;
	$assert( '' === techzei_tt5_price_guide_shortcode( $bad ), 'Unsafe URL accepted.' );
}
$bad = $price; $bad['checked'] = '2026-02-30';
$assert( '' === techzei_tt5_price_guide_shortcode( $bad ), 'Invalid date accepted.' );
$bad = $price; $bad['checked'] = '2026-12-30';
$assert( '' === techzei_tt5_price_guide_shortcode( $bad ), 'Future check date accepted.' );
$GLOBALS['score'] = '8.5';
$details = array_merge( $price, array( 'enabled' => true, 'verdict' => 'Verdict', 'for' => 'Readers', 'skip' => 'Gamers', 'pros' => "Fast\nBright", 'cons' => 'Heavy' ) );
$rendered = techzei_tt5_review_details_render( $details, '' );
foreach ( array( '8.5/10', 'Our verdict', 'Bright', 'tz-review-cons', 'tz-price-guide', 'sponsored' ) as $marker ) {
	$assert( false !== strpos( $rendered, $marker ), "Structured box missing $marker." );
}
$assert( '' === techzei_tt5_review_details_render( array_merge( $details, array( 'enabled' => false ) ), '' ), 'Disabled boxes rendered.' );
$duplicate = techzei_tt5_review_details_render( $details, '[techzei_review_verdict] [techzei_review_pros_cons] [techzei_price_guide]' );
$assert( '' === $duplicate, 'Existing shortcodes must not be duplicated.' );
$standalone = techzei_tt5_review_details_render( $details, '[techzei_review_score]' );
$assert( false !== strpos( $standalone, 'Our verdict' ) && false === strpos( $standalone, '8.5/10' ), 'Structured verdict duplicated standalone score.' );
$incomplete = techzei_tt5_review_details_render( array( 'enabled' => true, 'pros' => 'Fast', 'price' => '100' ), '[techzei_review_score]' );
$assert( '' === $incomplete, 'Incomplete structured boxes rendered.' );
$GLOBALS['article_details'] = $details;
$assert( false !== strpos( techzei_tt5_review_details_content( 'Body' ), 'Our verdict' ), 'Main article did not render boxes.' );
$GLOBALS['main_query'] = false;
$assert( 'Body' === techzei_tt5_review_details_content( 'Body' ), 'Secondary query received review boxes.' );
$GLOBALS['main_query'] = true;
$GLOBALS['article_details'] = array();
$assert( false !== strpos( techzei_tt5_review_details_content( 'Body' ), '8.5/10' ), 'Explicit article score missing.' );
$GLOBALS['source'] = '[techzei_review_score]';
$assert( 'Body' === techzei_tt5_review_details_content( 'Body' ), 'Article score duplicated.' );
$_POST = array( 'techzei_review_details_nonce' => 'valid', 'techzei_review_details' => $details );
$_POST['techzei_review_details']['enabled'] = '1';
techzei_tt5_review_details_save( 42 );
$assert( true === $GLOBALS['saved']['enabled'] && 'Verdict' === $GLOBALS['saved']['verdict'], 'Structured details not saved.' );
$saved = $GLOBALS['saved'];
$_POST['techzei_review_details_nonce'] = 'invalid';
techzei_tt5_review_details_save( 42 );
$assert( $saved === $GLOBALS['saved'], 'Invalid nonce changed review details.' );
$GLOBALS['can_edit'] = false;
$_POST['techzei_review_details_nonce'] = 'valid';
$_POST['techzei_review_details'] = array( 'verdict' => 'Changed' );
techzei_tt5_review_details_save( 42 );
$assert( $saved === $GLOBALS['saved'], 'Unauthorized edit changed review details.' );
echo "Review component contracts passed.\n";
