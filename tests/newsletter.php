<?php
/** Offline newsletter contract checks. No WordPress, provider or network required. */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ );
$GLOBALS['filters'] = array();
function apply_filters( $name, $default ) { return $GLOBALS['filters'][ $name ] ?? $default; }
function add_action( $a, $b, $c = 10 ) {}
function add_filter( $a, $b, $c = 10 ) {}
function add_shortcode( $a, $b ) {}
function shortcode_atts( $defaults, $atts ) { return array_merge( $defaults, array_intersect_key( (array) $atts, $defaults ) ); }
function __( $s, $d ) { return $s; }
function esc_html__( $s, $d ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function get_privacy_policy_url() { return $GLOBALS['privacy'] ?? 'https://example.test/privacy/'; }
function admin_url( $s ) { return 'https://example.test/wp-admin/' . $s; }
function wp_nonce_field( $a, $n, $r, $echo ) { return '<input name="' . $n . '">'; }
function wp_unslash( $s ) { return $s; }
require __DIR__ . '/../inc/experience-controls.php';
function newsletter_check( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }

$GLOBALS['filters']['techzei_tt5_experience_newsletter'] = true;
newsletter_check( '' === techzei_tt5_experience_newsletter( array() ), 'Missing provider must hide forms.' );
$GLOBALS['filters']['techzei_tt5_newsletter_provider'] = static function () { return 'pending'; };
$GLOBALS['privacy'] = '';
newsletter_check( ! techzei_tt5_newsletter_available() && '' === techzei_tt5_experience_newsletter( array() ), 'Missing privacy policy must hide forms.' );
unset( $GLOBALS['privacy'] );
foreach ( array( 'band', 'footer', 'rail', 'page' ) as $placement ) {
	$_GET = array( 'tz_signup' => 'pending', 'tz_signup_placement' => $placement );
	$html = techzei_tt5_experience_newsletter( array( 'placement' => $placement ) );
	newsletter_check( false !== strpos( $html, 'id="tz-newsletter-' . $placement . '"' ) && false !== strpos( $html, 'name="placement" value="' . $placement . '"' ), 'Placement target missing.' );
	newsletter_check( false !== strpos( $html, 'check your inbox' ) && false !== strpos( $html, '/privacy/' ), 'Feedback or privacy missing.' );
}
$_GET = array( 'tz_signup' => 'pending', 'tz_signup_placement' => 'rail' );
newsletter_check( false === strpos( techzei_tt5_experience_newsletter( array( 'placement' => 'footer' ) ), 'check your inbox' ), 'Feedback leaked to another placement.' );
newsletter_check( 'band' === techzei_tt5_newsletter_placement( array( 'rail' ) ), 'Invalid placement accepted.' );
$called = false;
newsletter_check( 'invalid' === techzei_tt5_experience_signup_result( 'invalid', static function () use ( &$called ) { $called = true; } ) && ! $called, 'Invalid address reached provider.' );
newsletter_check( 'invalid' === techzei_tt5_experience_signup_result( str_repeat( 'a', 250 ) . '@example.test', static function () use ( &$called ) { $called = true; } ) && ! $called, 'Oversized address reached provider.' );
foreach ( array( 'pending', 'subscribed', 'already_subscribed' ) as $result ) {
	newsletter_check( 'pending' === techzei_tt5_experience_signup_result( 'reader@example.test', static function () use ( $result ) { return $result; } ), 'Success must be non-enumerating.' );
}
newsletter_check( 'error' === techzei_tt5_experience_signup_result( 'reader@example.test', static function () { throw new RuntimeException( 'private' ); } ), 'Exception not masked.' );
newsletter_check( 'error' === techzei_tt5_experience_signup_result( 'reader@example.test', static function () { return 'unexpected'; } ), 'Unknown result accepted.' );
echo "Newsletter offline checks passed.\n";
