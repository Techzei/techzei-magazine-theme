<?php
/** Optional #42 controls. Include explicitly from the theme bootstrap. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function techzei_tt5_experience_enabled( $feature ) {
	return in_array( $feature, array( 'dark_mode', 'newsletter', 'sponsored' ), true ) && true === apply_filters( 'techzei_tt5_experience_' . $feature, 'dark_mode' === $feature );
}

/** Execute before styles are painted. The same script also wires the toggle. */
function techzei_tt5_experience_bootstrap() {
	if ( ! techzei_tt5_experience_enabled( 'dark_mode' ) ) {
		return;
	}
	$script = dirname( __DIR__ ) . '/assets/js/experience-controls.js';
	if ( is_readable( $script ) ) {
		// Local, theme-owned static JS only. Do not interpolate user data here.
		echo '<script>' . file_get_contents( $script ) . '</script>';
	}
}
add_action( 'wp_head', 'techzei_tt5_experience_bootstrap', 0 );

function techzei_tt5_experience_styles() {
	if ( techzei_tt5_experience_enabled( 'dark_mode' ) || techzei_tt5_experience_enabled( 'newsletter' ) || techzei_tt5_experience_enabled( 'sponsored' ) ) {
		wp_enqueue_style( 'techzei-experience-controls', get_theme_file_uri( 'assets/css/experience-controls.css' ), array(), (string) filemtime( dirname( __DIR__ ) . '/assets/css/experience-controls.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_experience_styles' );

function techzei_tt5_experience_toggle() {
	if ( ! techzei_tt5_experience_enabled( 'dark_mode' ) ) {
		return '';
	}
	return '<button type="button" class="tz-mode-toggle" data-tz-scheme-toggle hidden aria-pressed="false">' . esc_html__( 'Dark mode', 'techzei-magazine-theme' ) . '</button>';
}
add_shortcode( 'techzei_dark_mode', 'techzei_tt5_experience_toggle' );

/** Provider returns pending, subscribed, already_subscribed, or error; no local email storage. */
function techzei_tt5_experience_provider() {
	$provider = apply_filters( 'techzei_tt5_newsletter_provider', null );
	return is_callable( $provider ) ? $provider : null;
}

/** Only known placements may be used as feedback targets. */
function techzei_tt5_newsletter_placement( $placement ) {
	return is_string( $placement ) && in_array( $placement, array( 'band', 'footer', 'rail', 'page' ), true ) ? $placement : 'band';
}

function techzei_tt5_experience_newsletter( $atts ) {
	if ( ! techzei_tt5_newsletter_available() ) {
		return '';
	}
	$atts = shortcode_atts( array( 'placement' => 'band' ), $atts );
	$placement = techzei_tt5_newsletter_placement( $atts['placement'] );
	$states = array(
		'pending' => __( 'If confirmation is needed, check your inbox for a signup link.', 'techzei-magazine-theme' ),
		'invalid' => __( 'Enter a valid email address.', 'techzei-magazine-theme' ),
		'error' => __( 'Signup failed. Please try again.', 'techzei-magazine-theme' ),
	);
	$state = isset( $_GET['tz_signup'] ) && is_string( $_GET['tz_signup'] ) ? wp_unslash( $_GET['tz_signup'] ) : '';
	$target = isset( $_GET['tz_signup_placement'] ) && is_string( $_GET['tz_signup_placement'] ) ? wp_unslash( $_GET['tz_signup_placement'] ) : '';
	$message = $target === $placement ? ( $states[ $state ] ?? '' ) : '';
	$privacy = get_privacy_policy_url();
	return '<section id="tz-newsletter-' . esc_attr( $placement ) . '" class="tz-newsletter-signup tz-newsletter-signup--' . esc_attr( $placement ) . '"><h2>' . esc_html__( 'The Techzei newsletter', 'techzei-magazine-theme' ) . '</h2><p>' . esc_html__( 'Get our latest technology stories in your inbox.', 'techzei-magazine-theme' ) . '</p>' .
		'<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tz_newsletter_signup">' . wp_nonce_field( 'tz_newsletter_signup', '_tz_nonce', true, false ) .
		'<input type="hidden" name="placement" value="' . esc_attr( $placement ) . '">' .
		'<label>' . esc_html__( 'Email address', 'techzei-magazine-theme' ) . '<input type="email" name="email" autocomplete="email" required></label>' .
		'<label class="tz-newsletter-consent"><input type="checkbox" name="consent" value="1" required> ' . esc_html__( 'I agree to receive the Techzei newsletter by email.', 'techzei-magazine-theme' ) . '</label>' .
		'<label class="tz-newsletter-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><button type="submit">' . esc_html__( 'Subscribe', 'techzei-magazine-theme' ) . '</button></form>' .
		'<p class="tz-newsletter-privacy">' . esc_html__( 'Your email is sent to our newsletter provider to manage your subscription.', 'techzei-magazine-theme' ) . ( $privacy ? ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'techzei-magazine-theme' ) . '</a>' : '' ) . '</p>' .
		'<p class="tz-newsletter-message" role="status">' . esc_html( $message ) . '</p></section>';
}
add_shortcode( 'techzei_newsletter', 'techzei_tt5_experience_newsletter' );

function techzei_tt5_experience_signup_result( $email, $provider ) {
	$state = 'invalid';
	// Bound input before invoking the provider, even if its validator is permissive.
	if ( is_string( $email ) && strlen( $email ) <= 254 && is_email( $email ) ) {
		$state = 'error';
		if ( $provider ) {
			try {
				$result = call_user_func( $provider, $email );
				if ( in_array( $result, array( 'pending', 'subscribed', 'already_subscribed' ), true ) ) {
					// Avoid exposing whether an address is already on the list.
					$state = 'pending';
				}
			} catch ( Throwable $error ) {
				// Never expose provider errors or email addresses in the redirect.
			}
		}
	}
	return $state;
}

function techzei_tt5_experience_signup() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! techzei_tt5_newsletter_available() ) {
		wp_die( esc_html__( 'Signup unavailable.', 'techzei-magazine-theme' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tz_newsletter_signup', '_tz_nonce' );
	$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? trim( wp_unslash( $_POST['email'] ) ) : '';
	$placement = techzei_tt5_newsletter_placement( isset( $_POST['placement'] ) && is_string( $_POST['placement'] ) ? wp_unslash( $_POST['placement'] ) : '' );
	$consent = isset( $_POST['consent'] ) && '1' === $_POST['consent'];
	$trap = isset( $_POST['website'] ) && '' !== $_POST['website'];
	// Store only a salted address hash, briefly, to limit repeated submissions.
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
	$key = 'tz_newsletter_rate_' . hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	$count = (int) get_transient( $key );
	if ( ! $consent || $trap || $count >= 10 ) {
		$state = 'error';
	} else {
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
		$state = techzei_tt5_experience_signup_result( $email, techzei_tt5_experience_provider() );
	}
	$fallback = home_url( '/newsletter/' );
	$back = wp_validate_redirect( wp_get_referer() ?: $fallback, $fallback );
	if ( $back === $fallback ) {
		$placement = 'page';
	}
	// Never carry an old fragment or result into the next submission.
	$back = explode( '#', $back, 2 )[0];
	$back = remove_query_arg( array( 'tz_signup', 'tz_signup_placement' ), $back );
	$back = add_query_arg( array( 'tz_signup' => $state, 'tz_signup_placement' => $placement ), $back );
	wp_safe_redirect( $back . '#tz-newsletter-' . $placement, 303 );
	exit;
}
add_action( 'admin_post_tz_newsletter_signup', 'techzei_tt5_experience_signup' );
add_action( 'admin_post_nopriv_tz_newsletter_signup', 'techzei_tt5_experience_signup' );

/** Serve a signup page only when configured; an existing WP page takes precedence. */
function techzei_tt5_newsletter_page_route() {
	global $wp;
	if ( is_404() && isset( $wp->request ) && 'newsletter' === trim( $wp->request, '/' ) &&
		techzei_tt5_newsletter_available() ) {
		$GLOBALS['techzei_newsletter_page'] = true;
		global $wp_query;
		$wp_query->is_404 = false;
		$wp_query->is_page = true;
		status_header( 200 );
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}
add_action( 'template_redirect', 'techzei_tt5_newsletter_page_route', 1 );
function techzei_tt5_newsletter_page_template( $template ) {
	return ! empty( $GLOBALS['techzei_newsletter_page'] ) ? get_theme_file_path( 'templates/newsletter.php' ) : $template;
}
add_filter( 'template_include', 'techzei_tt5_newsletter_page_template', 99 );

function techzei_tt5_newsletter_available() {
	return techzei_tt5_experience_enabled( 'newsletter' ) && (bool) techzei_tt5_experience_provider() && (bool) get_privacy_policy_url();
}

add_filter( 'pre_get_document_title', static function ( $title ) {
	return ! empty( $GLOBALS['techzei_newsletter_page'] ) ? __( 'Techzei newsletter', 'techzei-magazine-theme' ) : $title;
} );
add_shortcode( 'techzei_newsletter_link', static function () {
	return techzei_tt5_newsletter_available() ? '<a class="tz-quick-links-newsletter" href="' . esc_url( home_url( '/newsletter/' ) ) . '">' . esc_html__( 'Newsletter', 'techzei-magazine-theme' ) . '</a>' : '';
} );

/** Backwards-compatible aliases for the configured AdSense placements. */
function techzei_tt5_experience_sponsor( $atts ) {
	$atts = shortcode_atts( array( 'position' => '' ), $atts );
	$map = array( 'below-hero' => 'below_hero', 'in-feed' => 'home_feed' );
	return is_string( $atts['position'] ) && isset( $map[ $atts['position'] ] ) && function_exists( 'techzei_tt5_ad_slot' ) ? techzei_tt5_ad_slot( $map[ $atts['position'] ] ) : '';
}
add_shortcode( 'techzei_sponsored_slot', 'techzei_tt5_experience_sponsor' );
