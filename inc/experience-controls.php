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

/** Provider returns subscribed, already_subscribed, or error; no local storage of email. */
function techzei_tt5_experience_provider() {
	$provider = apply_filters( 'techzei_tt5_newsletter_provider', null );
	return is_callable( $provider ) ? $provider : null;
}

function techzei_tt5_experience_newsletter( $atts ) {
	if ( ! techzei_tt5_experience_enabled( 'newsletter' ) || ! techzei_tt5_experience_provider() ) {
		return '';
	}
	$atts = shortcode_atts( array( 'placement' => 'band' ), $atts );
	$placement = 'footer' === $atts['placement'] ? 'footer' : 'band';
	$states = array(
		'subscribed' => __( 'You are subscribed.', 'techzei-magazine-theme' ),
		'already_subscribed' => __( 'This email is already subscribed.', 'techzei-magazine-theme' ),
		'invalid' => __( 'Enter a valid email address.', 'techzei-magazine-theme' ),
		'error' => __( 'Signup failed. Please try again.', 'techzei-magazine-theme' ),
	);
	$state = isset( $_GET['tz_signup'] ) && is_string( $_GET['tz_signup'] ) ? wp_unslash( $_GET['tz_signup'] ) : '';
	$message = $states[ $state ] ?? '';
	$privacy = get_privacy_policy_url();
	return '<section class="tz-newsletter-signup tz-newsletter-signup--' . esc_attr( $placement ) . '"><h2>' . esc_html__( 'The Techzei newsletter', 'techzei-magazine-theme' ) . '</h2><p>' . esc_html__( 'Get our latest technology stories in your inbox.', 'techzei-magazine-theme' ) . '</p>' .
		'<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tz_newsletter_signup">' . wp_nonce_field( 'tz_newsletter_signup', '_tz_nonce', true, false ) .
		'<label>' . esc_html__( 'Email address', 'techzei-magazine-theme' ) . '<input type="email" name="email" autocomplete="email" required></label><button type="submit">' . esc_html__( 'Subscribe', 'techzei-magazine-theme' ) . '</button></form>' .
		'<p class="tz-newsletter-privacy">' . esc_html__( 'Your email is sent to our newsletter provider to manage your subscription.', 'techzei-magazine-theme' ) . ( $privacy ? ' <a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy policy', 'techzei-magazine-theme' ) . '</a>' : '' ) . '</p>' .
		'<p class="tz-newsletter-message" role="status">' . esc_html( $message ) . '</p></section>';
}
add_shortcode( 'techzei_newsletter', 'techzei_tt5_experience_newsletter' );

function techzei_tt5_experience_signup_result( $email, $provider ) {
	$state = 'invalid';
	if ( is_email( $email ) ) {
		$state = 'error';
		if ( $provider ) {
			try {
				$result = call_user_func( $provider, $email );
				if ( in_array( $result, array( 'subscribed', 'already_subscribed' ), true ) ) {
					$state = $result;
				}
			} catch ( Throwable $error ) {
				// Never expose provider errors or email addresses in the redirect.
			}
		}
	}
	return $state;
}

function techzei_tt5_experience_signup() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! techzei_tt5_experience_enabled( 'newsletter' ) ) {
		wp_die( esc_html__( 'Signup unavailable.', 'techzei-magazine-theme' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'tz_newsletter_signup', '_tz_nonce' );
	$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? trim( wp_unslash( $_POST['email'] ) ) : '';
	$state = techzei_tt5_experience_signup_result( $email, techzei_tt5_experience_provider() );
	$back = wp_get_referer() ?: home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	wp_safe_redirect( add_query_arg( 'tz_signup', $state, remove_query_arg( 'tz_signup', $back ) ), 303 );
	exit;
}
add_action( 'admin_post_tz_newsletter_signup', 'techzei_tt5_experience_signup' );
add_action( 'admin_post_nopriv_tz_newsletter_signup', 'techzei_tt5_experience_signup' );

/** One below-hero leaderboard and at most two in-feed slots per request. */
function techzei_tt5_experience_sponsor( $atts ) {
	static $counts = array( 'below-hero' => 0, 'in-feed' => 0 );
	if ( ! techzei_tt5_experience_enabled( 'sponsored' ) ) {
		return '';
	}
	$atts = shortcode_atts( array( 'position' => '' ), $atts );
	$position = $atts['position'];
	if ( ! is_string( $position ) || ! isset( $counts[ $position ] ) || $counts[ $position ] >= ( 'below-hero' === $position ? 1 : 2 ) ) {
		return '';
	}
	++$counts[ $position ];
	return '<aside class="tz-sponsored-slot tz-sponsored-slot--' . esc_attr( $position ) . '" aria-label="' . esc_attr__( 'Sponsored', 'techzei-magazine-theme' ) . '"><span class="tz-sponsored-label">' . esc_html__( 'Sponsored', 'techzei-magazine-theme' ) . '</span><div class="tz-sponsored-space" aria-hidden="true"></div></aside>';
}
add_shortcode( 'techzei_sponsored_slot', 'techzei_tt5_experience_sponsor' );
