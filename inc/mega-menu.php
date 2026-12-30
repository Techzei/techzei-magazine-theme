<?php
/** Native, keyboard-accessible topic disclosures for the primary masthead. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Remove only the home destination from saved primary headers. The logo still links home. */
function techzei_tt5_is_home_nav_link( $html ) {
	if ( ! preg_match( '~\bhref=(["\x27])(.*?)\1~is', $html, $match ) ) { return false; }
	$href = html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' );
	return in_array( untrailingslashit( $href ), array( untrailingslashit( home_url( '/' ) ), untrailingslashit( wp_make_link_relative( home_url( '/' ) ) ) ), true );
}

function techzei_tt5_remove_primary_home( $html, $block ) {
	if ( is_admin() || ! in_array( 'tz-header-primary', preg_split( '/\s+/', $block['attrs']['className'] ?? '' ), true ) ) { return $html; }
	return preg_replace_callback( '~<li\b[^>]*>.*?</li>~is', static function ( $match ) {
		return techzei_tt5_is_home_nav_link( $match[0] ) ? '' : $match[0];
	}, $html );
}
add_filter( 'render_block_core/navigation', 'techzei_tt5_remove_primary_home', 15, 2 );

function techzei_tt5_remove_mobile_home( $html ) {
	if ( is_admin() || false === strpos( $html, 'tz-header-mobile-menu' ) ) { return $html; }
	return preg_replace_callback( '~<details\b[^>]*class=["\x27][^"\x27]*tz-header-mobile-menu[^"\x27]*["\x27][^>]*>.*?</details>~is', static function ( $menu ) {
		return preg_replace_callback( '~<a\b[^>]*>.*?</a>~is', static function ( $link ) {
			return techzei_tt5_is_home_nav_link( $link[0] ) ? '' : $link[0];
		}, $menu[0] );
	}, $html );
}
add_filter( 'render_block_core/html', 'techzei_tt5_remove_mobile_home', 15 );

/** Saved Site Editor HTML can strip SVGs. Render icons after block sanitization. */
function techzei_tt5_header_social_icons( $html ) {
	if ( is_admin() || false === strpos( $html, 'tz-header-social' ) ) { return $html; }
	$icons = array(
		array( 'X', 'https://x.com/techzei', '<path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.5 5.5 22H2.3l7.3-8.4L1.9 2h6.5l4.5 6.8L18.9 2zm-1.1 18h1.7L7.4 3.9H5.6z"/>', '0 0 24 24' ),
		array( 'YouTube', 'https://www.youtube.com/@techzei', '<path d="M23 7a3 3 0 0 0-2-2C19.2 4.5 12 4.5 12 4.5S4.8 4.5 3 5a3 3 0 0 0-2 2 31 31 0 0 0 0 10 3 3 0 0 0 2 2c1.8.5 9 .5 9 .5s7.2 0 9-.5a3 3 0 0 0 2-2 31 31 0 0 0 0-10zM9.5 15.5v-7l6 3.5z"/>', '0 0 24 24' ),
		array( 'RSS', home_url( '/feed/' ), '<path d="M4 4a16 16 0 0 1 16 16M4 11a9 9 0 0 1 9 9" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="5" cy="19" r="2"/>', '0 0 24 24' ),
	);
	$links = '';
	foreach ( $icons as $icon ) {
		$links .= '<a href="' . esc_url( $icon[1] ) . '" aria-label="' . esc_attr( $icon[0] ) . '"><svg width="19" height="19" viewBox="' . esc_attr( $icon[3] ) . '" fill="currentColor" aria-hidden="true" focusable="false">' . $icon[2] . '</svg></a>';
	}
	return preg_replace( '~(<div\b[^>]*class=["\x27][^"\x27]*tz-header-social[^"\x27]*["\x27][^>]*>).*?</div>~is', '$1' . $links . '</div>', $html, 1 );
}
add_filter( 'render_block_core/html', 'techzei_tt5_header_social_icons', 12 );

/** Keep the saved footer's Explore navigation useful without changing its URLs. */
function techzei_tt5_footer_explore_links( $html, $block ) {
	if ( is_admin() || 'Explore' !== ( $block['attrs']['ariaLabel'] ?? '' ) ) { return $html; }
	$links = '';
	foreach ( array( 'phones' => 'Phones', 'apple' => 'Apple', 'android' => 'Android', 'buying-guides' => 'Buying Guides' ) as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term || is_wp_error( $term ) ) { continue; }
		$url = get_category_link( $term->term_id );
		if ( is_wp_error( $url ) ) { continue; }
		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( ! is_string( $path ) || techzei_tt5_mega_has_path( $html, $path ) ) { continue; }
		$links .= '<li class="wp-block-navigation-item wp-block-navigation-link"><a class="wp-block-navigation-item__content" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	return $links ? preg_replace( '~</ul>~', $links . '</ul>', $html, 1 ) : $html;
}
add_filter( 'render_block_core/navigation', 'techzei_tt5_footer_explore_links', 25, 2 );

/** Resolve only the intended primary links, not arbitrary navigation blocks. */
function techzei_tt5_mega_topics() {
	return array(
		'news' => __( 'News', 'techzei-magazine-theme' ),
		'buying-guides' => __( 'Buying Guides', 'techzei-magazine-theme' ),
		'apple' => __( 'Apple', 'techzei-magazine-theme' ),
		'android' => __( 'Android', 'techzei-magazine-theme' ),
		'phones' => __( 'Phones', 'techzei-magazine-theme' ),
		'review' => __( 'Reviews', 'techzei-magazine-theme' ),
		'how-to' => __( 'How To', 'techzei-magazine-theme' ),
	);
}

function techzei_tt5_mega_disclosure( $slug, $label ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( ! $term || is_wp_error( $term ) ) { return ''; }
	$url = get_category_link( $term->term_id );
	if ( is_wp_error( $url ) ) { return ''; }
	$args = array(
		'category' => $term->term_id, 'post_type' => 'post', 'post_status' => 'publish',
		'has_password' => false, 'posts_per_page' => 4, 'no_found_rows' => true,
		'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	);
	// Reviews age quickly. Do not fill the menu with old buying advice when
	// there are no recent reviews; the archive remains available via Show more.
	if ( 'review' === $slug ) {
		$args['date_query'] = array( array( 'after' => '180 days ago', 'inclusive' => true ) );
	}
	$posts = get_posts( $args );
	$html = '<details class="tz-mega-menu"><summary aria-label="' . esc_attr( sprintf( __( 'More in %s', 'techzei-magazine-theme' ), $label ) ) . '"><span aria-hidden="true">⌄</span></summary>';
	$html .= '<div class="tz-mega-panel"><div class="tz-mega-heading"><h2>' . esc_html( $label ) . '</h2><a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'Show more: %s', 'techzei-magazine-theme' ), $label ) ) . '">' . esc_html__( 'Show more', 'techzei-magazine-theme' ) . '</a></div>';
	if ( $posts ) {
		$html .= '<ul>';
		foreach ( $posts as $post ) {
			$thumb = get_the_post_thumbnail( $post->ID, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) );
			$summary = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_excerpt ?: $post->post_content ) ), 16, '…' );
			$html .= '<li><a class="tz-mega-story" href="' . esc_url( get_permalink( $post ) ) . '">' .
				( $thumb ? '<span class="tz-mega-thumb" aria-hidden="true">' . $thumb . '</span>' : '' ) .
				'<span class="tz-mega-copy"><strong>' . esc_html( get_the_title( $post ) ) . '</strong>' .
				( $summary ? '<span>' . esc_html( $summary ) . '</span>' : '' ) . '</span></a></li>';
		}
		$html .= '</ul>';
	}
	return $html . '</div></details>';
}

/** Keep the original destination link; the disclosure is a separate control. */
function techzei_tt5_mega_navigation( $html, $block ) {
	if ( is_admin() || ! in_array( 'tz-header-primary', preg_split( '/\s+/', $block['attrs']['className'] ?? '' ), true ) ) { return $html; }
	// Saved Site Editor headers may predate the Phones item in parts/header.html.
	$phones = get_term_by( 'slug', 'phones', 'category' );
	if ( $phones && ! is_wp_error( $phones ) ) {
		$phones_url = get_category_link( $phones->term_id );
		$phones_path = ! is_wp_error( $phones_url ) ? wp_parse_url( $phones_url, PHP_URL_PATH ) : null;
		if ( is_string( $phones_path ) && ! techzei_tt5_mega_has_path( $html, $phones_path ) ) {
			$item = '<li class="wp-block-navigation-item wp-block-navigation-link"><a class="wp-block-navigation-item__content" href="' . esc_url( $phones_url ) . '"><span class="wp-block-navigation-item__label">' . esc_html__( 'Phones', 'techzei-magazine-theme' ) . '</span></a></li>';
			// Insert before Reviews, or at the end of the primary list if absent.
			$count = 0;
			$html = preg_replace( '~<li\b[^>]*>(?:(?!</li>).)*?href=["\x27][^"\x27]*/topics/review/?["\x27](?:(?!</li>).)*?</li>~is', $item . '$0', $html, 1, $count );
			if ( ! $count ) { $html = preg_replace( '~</ul>~', $item . '</ul>', $html, 1 ); }
		}
	}
	$paths = array();
	foreach ( techzei_tt5_mega_topics() as $slug => $label ) {
		$path = wp_parse_url( home_url( '/topics/' . $slug . '/' ), PHP_URL_PATH );
		$paths[ untrailingslashit( $path ) ] = array( $slug, $label );
	}
	return preg_replace_callback( '~<a\b[^>]*\bhref=(["\x27])(.*?)\1[^>]*>.*?</a>~is', static function ( $match ) use ( $paths ) {
		$path = wp_parse_url( html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' ), PHP_URL_PATH );
		if ( ! is_string( $path ) || ! isset( $paths[ untrailingslashit( $path ) ] ) ) { return $match[0]; }
		list( $slug, $label ) = $paths[ untrailingslashit( $path ) ];
		return $match[0] . techzei_tt5_mega_disclosure( $slug, $label );
	}, $html );
}
add_filter( 'render_block_core/navigation', 'techzei_tt5_mega_navigation', 20, 2 );

/** Check link destinations rather than labels, which may be translated. */
function techzei_tt5_mega_has_path( $html, $path ) {
	if ( ! preg_match_all( '~\bhref=(["\x27])(.*?)\1~is', $html, $matches ) ) { return false; }
	foreach ( $matches[2] as $href ) {
		$actual = wp_parse_url( html_entity_decode( $href, ENT_QUOTES, 'UTF-8' ), PHP_URL_PATH );
		if ( is_string( $actual ) && untrailingslashit( $actual ) === untrailingslashit( $path ) ) { return true; }
	}
	return false;
}

/** Mirror the missing link in saved native mobile header markup. */
function techzei_tt5_mega_mobile_header( $html ) {
	if ( is_admin() || false === strpos( $html, 'tz-header-mobile-menu' ) ) { return $html; }
	$term = get_term_by( 'slug', 'phones', 'category' );
	if ( ! $term || is_wp_error( $term ) ) { return $html; }
	$url = get_category_link( $term->term_id );
	if ( is_wp_error( $url ) ) { return $html; }
	$path = wp_parse_url( $url, PHP_URL_PATH );
	if ( ! is_string( $path ) ) { return $html; }
	return preg_replace_callback( '~<details\b[^>]*class=["\x27][^"\x27]*tz-header-mobile-menu[^"\x27]*["\x27][^>]*>.*?</details>~is', static function ( $match ) use ( $url, $path ) {
		if ( techzei_tt5_mega_has_path( $match[0], $path ) ) { return $match[0]; }
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Phones', 'techzei-magazine-theme' ) . '</a>';
		return preg_replace( '~</nav>~', $link . '</nav>', $match[0], 1 );
	}, $html );
}
add_filter( 'render_block_core/html', 'techzei_tt5_mega_mobile_header', 20 );
