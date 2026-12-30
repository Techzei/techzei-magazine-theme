<?php
/** Optional, first-party AdSense placements. No ad requests by default. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function techzei_tt5_ads_allowed() {
	$ads = techzei_tt5_get_settings( 'ads' );
	if ( empty( $ads['enabled'] ) || is_admin() || wp_doing_ajax() || is_feed() || is_search() || is_404() || ( ! empty( $ads['hide_logged_in'] ) && is_user_logged_in() ) ) { return false; }
	if ( is_singular() && in_array( (string) get_queried_object_id(), explode( ',', $ads['excluded_pages'] ), true ) ) { return false; }
	if ( ! is_front_page() && ! is_category() && ! is_singular( 'post' ) ) { return false; }
	return ! empty( $ads['placeholder'] ) || ! empty( $ads['publisher'] );
}

/** Reserve space before first paint, including on the custom homepage canvas. */
function techzei_tt5_ads_styles() {
	if ( techzei_tt5_ads_allowed() ) {
		wp_enqueue_style( 'techzei-adsense', get_theme_file_uri( 'assets/css/adsense.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/adsense.css' ) ) );
	}
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_ads_styles' );

/** Return a labelled unit only when configured; cap each request's output. */
function techzei_tt5_ad_slot( $placement ) {
	if ( ! in_array( $placement, techzei_tt5_ads_placements(), true ) || ! techzei_tt5_ads_allowed() ) { return ''; }
	$ads = techzei_tt5_get_settings( 'ads' );
	if ( ( isset( $ads[ $placement . '_enabled' ] ) && ! $ads[ $placement . '_enabled' ] ) ||
		( empty( $ads['placeholder'] ) && ( empty( $ads[ $placement ] ) || ! apply_filters( 'techzei_tt5_ads_consent_allowed', true, $placement ) ) ) ) { return ''; }
	$cap = is_front_page() ? 3 : ( is_category() ? 2 : 4 );
	if ( ! isset( $GLOBALS['techzei_tt5_ad_counts'] ) ) { $GLOBALS['techzei_tt5_ad_counts'] = array(); }
	$counts = &$GLOBALS['techzei_tt5_ad_counts'];
	if ( array_sum( $counts ) >= $cap || ( $counts[ $placement ] ?? 0 ) >= ( in_array( $placement, array( 'home_feed', 'article_content' ), true ) ? 2 : 1 ) ) { return ''; }
	$counts[ $placement ] = ( $counts[ $placement ] ?? 0 ) + 1;
	wp_enqueue_style( 'techzei-adsense', get_theme_file_uri( 'assets/css/adsense.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/adsense.css' ) ) );
	if ( empty( $ads['placeholder'] ) ) {
		wp_enqueue_script( 'techzei-adsense', get_theme_file_uri( 'assets/js/adsense.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/adsense.js' ) ), true );
	}
	$label = esc_html__( 'Advertisement', 'techzei-magazine-theme' );
	$html = '<div class="tz-ad-slot tz-ad-slot--' . esc_attr( str_replace( '_', '-', $placement ) ) . '" aria-label="' . esc_attr__( 'Advertisement', 'techzei-magazine-theme' ) . '"><span class="tz-ad-label">' . $label . '</span>';
	if ( ! empty( $ads['placeholder'] ) ) {
		$html .= '<div class="tz-ad-placeholder">' . esc_html( str_replace( '_', ' ', $placement ) ) . ' · ' . esc_html__( 'Reserved ad space', 'techzei-magazine-theme' ) . '</div>';
	} else {
		$html .= '<ins class="adsbygoogle" data-ad-client="' . esc_attr( $ads['publisher'] ) . '" data-ad-slot="' . esc_attr( $ads[ $placement ] ) . '" data-ad-format="auto" data-full-width-responsive="true"></ins>';
	}
	return $html . '</div>';
}

/** Insert only after complete top-level paragraphs, never inside nested blocks. */
function techzei_tt5_ads_insert_paragraphs( $content ) {
	$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( $content ) ), -1, PREG_SPLIT_NO_EMPTY );
	$total = count( $words ?: array() );
	if ( $total < 400 ) { return $content; }
	$tokens = wp_html_split( $content );
	$stack = array(); $paragraphs = 0; $seen_words = 0; $inserted = 0; $out = '';
	$headings = 0; $paragraph_start = 0; $short_paragraphs = 0;
	$void = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );
	foreach ( $tokens as $token ) {
		// When the opening paragraphs are short, prefer the end of the first
		// H2 section rather than interrupting it or separating a heading from text.
		if ( ! $stack && preg_match( '~^<h2\b~i', $token ) ) {
			if ( $headings && $paragraphs >= 3 && $short_paragraphs >= 3 && 0 === $inserted ) {
				$slot = techzei_tt5_ad_slot( 'article_content' );
				if ( $slot ) { $out .= $slot; ++$inserted; }
			}
			++$headings;
		}
		if ( ! $stack && preg_match( '~^<p\b~i', $token ) ) { $paragraph_start = $seen_words; }
		$out .= $token;
		if ( '<' !== substr( $token, 0, 1 ) ) {
			$seen_words += count( preg_split( '/\s+/u', trim( $token ), -1, PREG_SPLIT_NO_EMPTY ) ?: array() );
			continue;
		}
		if ( preg_match( '~^</([a-z0-9]+)\s*>~i', $token, $m ) ) {
			$tag = strtolower( $m[1] );
			if ( $stack && end( $stack ) === $tag ) {
				array_pop( $stack );
				if ( 'p' === $tag && ! $stack ) {
					++$paragraphs;
					if ( $paragraphs <= 3 && $seen_words - $paragraph_start < 25 ) { ++$short_paragraphs; }
					$first_ready = $paragraphs >= 3 && ( ! $headings || $short_paragraphs < 3 || $paragraphs >= 6 );
					if ( ( 0 === $inserted && $first_ready ) || ( 1 === $inserted && $total >= 1600 && $seen_words >= $total * .6 ) ) {
						$slot = techzei_tt5_ad_slot( 'article_content' );
						if ( $slot ) { $out .= $slot; ++$inserted; }
					}
				}
			}
		} elseif ( preg_match( '~^<([a-z0-9]+)\b[^>]*>~i', $token, $m ) ) {
			$tag = strtolower( $m[1] );
			if ( ! in_array( $tag, $void, true ) && '/>' !== substr( $token, -2 ) ) { $stack[] = $tag; }
		}
	}
	return $out;
}

function techzei_tt5_ads_article_content( $html ) {
	if ( ! is_singular( 'post' ) || get_the_ID() !== get_queried_object_id() || ! techzei_tt5_ads_allowed() ) { return $html; }
	// The core/post-content block wraps the filtered content in a div.
	if ( ! preg_match( '~^(\s*<div\b[^>]*>)(.*)(</div>\s*)$~s', $html, $parts ) ) { return $html; }
	return $parts[1] . techzei_tt5_ads_insert_paragraphs( $parts[2] ) . $parts[3] . techzei_tt5_ad_slot( 'below_article' );
}
add_filter( 'render_block_core/post-content', 'techzei_tt5_ads_article_content', 30 );

/** Template-part hook also runs for Site Editor saved parts. */
function techzei_tt5_ads_sidebar( $html, $block ) {
	if ( is_singular( 'post' ) && 'article-sidebar' === ( $block['attrs']['slug'] ?? '' ) ) {
		return $html . techzei_tt5_ad_slot( 'article_sidebar' );
	}
	return $html;
}
add_filter( 'render_block_core/template-part', 'techzei_tt5_ads_sidebar', 20, 2 );

/** Place a non-sticky banner after the header, including saved header parts. */
function techzei_tt5_ads_navigation( $html, $block ) {
	if ( 'header' !== ( $block['attrs']['slug'] ?? '' ) ) { return $html; }
	return $html . techzei_tt5_ad_slot( 'nav_banner' );
}
add_filter( 'render_block_core/template-part', 'techzei_tt5_ads_navigation', 20, 2 );

/** Insert after a top-level story list item in the inherited category query. */
function techzei_tt5_ads_archive( $html, $block ) {
	if ( ! is_category() || empty( $block['attrs']['query']['inherit'] ) || ! techzei_tt5_ads_allowed() ) { return $html; }
	$tokens = wp_html_split( $html );
	$depth = 0; $count = 0; $out = '';
	foreach ( $tokens as $token ) {
		$out .= $token;
		if ( preg_match( '~^<li\b~i', $token ) ) { ++$depth; }
		if ( preg_match( '~^</li\s*>~i', $token ) && $depth > 0 && 0 === --$depth && 5 === ++$count ) {
			$slot = techzei_tt5_ad_slot( 'archive_feed' );
			if ( $slot ) { $out .= '<li class="tz-ad-list-item">' . $slot . '</li>'; }
		}
	}
	return $out;
}
add_filter( 'render_block_core/query', 'techzei_tt5_ads_archive', 20, 2 );
