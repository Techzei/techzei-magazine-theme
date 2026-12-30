<?php
/** Native, keyboard-accessible topic disclosures for the primary masthead. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Resolve only the intended primary links, not arbitrary navigation blocks. */
function techzei_tt5_mega_topics() {
	return array(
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
	$posts = get_posts( array(
		'category' => $term->term_id, 'post_type' => 'post', 'post_status' => 'publish',
		'has_password' => false, 'posts_per_page' => 5, 'no_found_rows' => true,
		'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
	) );
	$html = '<details class="tz-mega-menu"><summary aria-label="' . esc_attr( sprintf( __( 'More in %s', 'techzei-magazine-theme' ), $label ) ) . '"><span aria-hidden="true">⌄</span></summary>';
	$html .= '<div class="tz-mega-panel"><div class="tz-mega-heading"><strong>' . esc_html( $label ) . '</strong><a href="' . esc_url( $url ) . '">' . esc_html__( 'Show more', 'techzei-magazine-theme' ) . '</a></div>';
	if ( $posts ) {
		$html .= '<ul>';
		foreach ( $posts as $post ) { $html .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></li>'; }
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
