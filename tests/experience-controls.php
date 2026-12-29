<?php
/** Standalone feature policy tests; no WordPress installation or network. */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ );
$GLOBALS['tz_filters'] = array();
function apply_filters( $name, $default ) { return $GLOBALS['tz_filters'][ $name ] ?? $default; }
function add_action( $a, $b, $c = 10 ) {}
function add_filter( $a, $b, $c = 10 ) {}
function is_404() { return $GLOBALS['is_404'] ?? true; }
function status_header( $status ) { $GLOBALS['status'] = $status; }
function remove_action( $hook, $callback ) { $GLOBALS['removed'] = $callback; }
function get_theme_file_path( $path ) { return $path; }
function home_url( $path ) { return 'https://example.test' . $path; }
function add_shortcode( $a, $b ) {}
function shortcode_atts( $defaults, $atts ) { return array_merge( $defaults, array_intersect_key( (array) $atts, $defaults ) ); }
function __( $s, $d ) { return $s; }
function esc_html__( $s, $d ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $s, $d ) { return esc_html__( $s, $d ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function is_email( $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function get_privacy_policy_url() { return 'https://example.test/privacy/'; }
function admin_url( $s ) { return 'https://example.test/wp-admin/' . $s; }
function wp_nonce_field( $a, $n, $r, $echo ) { return '<input name="' . $n . '">'; }
function wp_unslash( $s ) { return $s; }
require __DIR__ . '/../inc/experience-controls.php';
function tz_test( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
tz_test( '' !== techzei_tt5_experience_toggle() && '' === techzei_tt5_experience_newsletter( array() ) && '' === techzei_tt5_experience_sponsor( array() ), 'Dark mode defaults on; commercial features default off.' );
$GLOBALS['tz_filters']['techzei_tt5_experience_dark_mode'] = false;
tz_test( '' === techzei_tt5_experience_toggle(), 'Dark mode opt-out failed.' );
$GLOBALS['tz_filters']['techzei_tt5_experience_dark_mode'] = true;
$GLOBALS['tz_filters']['techzei_tt5_experience_newsletter'] = true;
tz_test( false !== strpos( techzei_tt5_experience_toggle(), 'hidden' ), 'Toggle starts hidden without JS.' );
tz_test( '' === techzei_tt5_experience_newsletter( array() ), 'No provider means no form.' );
$GLOBALS['tz_filters']['techzei_tt5_newsletter_provider'] = static function () { return 'subscribed'; };
tz_test( false !== strpos( techzei_tt5_experience_newsletter( array( 'placement' => 'footer' ) ), 'tz-newsletter-signup--footer' ), 'Footer form missing.' );
tz_test( false !== strpos( techzei_tt5_experience_newsletter( array() ), 'Your email is sent to our newsletter provider' ), 'Privacy explanation missing when policy URL exists.' );
tz_test( 'invalid' === techzei_tt5_experience_signup_result( 'bad', static function () { throw new RuntimeException(); } ), 'Invalid email reached provider.' );
foreach ( array( 'pending', 'subscribed', 'already_subscribed', 'error' ) as $state ) {
	$expected = 'error' === $state ? 'error' : 'pending';
	tz_test( $expected === techzei_tt5_experience_signup_result( 'reader@example.test', static function () use ( $state ) { return $state; } ), 'Provider result mismatch.' );
}
tz_test( false !== strpos( techzei_tt5_experience_newsletter( array() ), 'name="consent"' ), 'Consent control missing.' );
tz_test( false !== strpos( techzei_tt5_experience_newsletter( array( 'placement' => 'rail' ) ), 'tz-newsletter-signup--rail' ), 'Rail form missing.' );
$GLOBALS['wp'] = (object) array( 'request' => 'newsletter' );
$GLOBALS['wp_query'] = (object) array( 'is_404' => true, 'is_page' => false );
$GLOBALS['is_404'] = false;
techzei_tt5_newsletter_page_route();
tz_test( empty( $GLOBALS['techzei_newsletter_page'] ), 'Existing pages must take precedence.' );
$GLOBALS['is_404'] = true;
techzei_tt5_newsletter_page_route();
tz_test( 200 === $GLOBALS['status'] && ! $GLOBALS['wp_query']->is_404 && $GLOBALS['wp_query']->is_page && 'templates/newsletter.php' === techzei_tt5_newsletter_page_template( 'default' ), 'Configured fallback route missing.' );
unset( $GLOBALS['tz_filters']['techzei_tt5_newsletter_provider'] );
tz_test( ! techzei_tt5_newsletter_available(), 'Unconfigured newsletter must remain hidden.' );
tz_test( 'error' === techzei_tt5_experience_signup_result( 'reader@example.test', static function () { throw new RuntimeException( 'secret' ); } ), 'Provider exception must be masked.' );
$GLOBALS['tz_filters']['techzei_tt5_experience_sponsored'] = true;
foreach ( array( 'below-hero', 'in-feed' ) as $position ) {
	tz_test( '' === techzei_tt5_experience_sponsor( array( 'position' => $position ) ), 'Legacy aliases must not render without the configured ad layer.' );
}
tz_test( '' === techzei_tt5_experience_sponsor( array( 'position' => 'unknown' ) ), 'Invalid slot accepted.' );
echo "Experience controls policy checks passed.\n";
