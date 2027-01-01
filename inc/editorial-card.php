<?php
/** Server-rendered editorial cards. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Return a stable palette key, never a CSS value from content. */
function techzei_tt5_card_category_key( $slug ) {
	if ( 'review' === $slug ) {
		$slug = 'reviews';
	}
	$keys = array( 'phones', 'apple', 'android', 'reviews', 'buying-guides', 'how-to', 'ai', 'computing', 'news', 'india' );
	return in_array( $slug, $keys, true ) ? $slug : 'other';
}

/** Render a card for an explicit post/category or the enclosing Query Loop. */
function techzei_tt5_render_editorial_card( $attributes, $block ) {
	$variants = array( 'mini', 'hero', 'text', 'horizontal', 'portrait', 'vertical', 'topic' );
	$variant  = isset( $attributes['variant'] ) && in_array( $attributes['variant'], $variants, true ) ? $attributes['variant'] : 'horizontal';
	if ( 'topic' === $variant ) {
		$term = get_term( absint( $attributes['termId'] ?? 0 ), 'category' );
		if ( ! $term || is_wp_error( $term ) ) {
			return '';
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			return '';
		}
		return sprintf( '<article class="tz-ds-card tz-ds-card--topic tz-category--%1$s"><a href="%2$s"><span class="tz-ds-title">%3$s</span><span class="tz-ds-description">%4$s</span><span class="tz-ds-meta">%5$s</span></a></article>',
			esc_attr( techzei_tt5_card_category_key( $term->slug ) ), esc_url( $url ), esc_html( $term->name ), esc_html( wp_strip_all_tags( $term->description ) ),
			esc_html( sprintf( _n( '%s article', '%s articles', $term->count, 'techzei-magazine-theme' ), number_format_i18n( $term->count ) ) ) );
	}
	$id   = absint( $attributes['postId'] ?? 0 );
	$id   = $id ?: absint( $block->context['postId'] ?? 0 );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
		return '';
	}
	$categories = get_the_category( $id );
	$category   = $categories ? $categories[0] : null;
	// Respect an explicitly selected Yoast primary category when available.
	$primary_id = absint( get_post_meta( $id, '_yoast_wpseo_primary_category', true ) );
	foreach ( $categories as $candidate ) {
		if ( (int) $candidate->term_id === $primary_id ) {
			$category = $candidate;
			break;
		}
	}
	$key        = techzei_tt5_card_category_key( $category ? $category->slug : '' );
	$image      = '';
	if ( 'text' !== $variant ) {
		$size  = 'hero' === $variant ? 'techzei-hero' : ( 'mini' === $variant ? 'techzei-feed' : 'techzei-tile' );
		// Existing uploads may not have the new crops yet. Keep their old
		// fallback rather than requesting the full-size original.
		if ( in_array( $variant, array( 'mini', 'horizontal', 'vertical' ), true ) ) {
			$metadata = wp_get_attachment_metadata( get_post_thumbnail_id( $id ) );
			if ( ! empty( $metadata['sizes']['techzei-card-360'] ) ) {
				$size = 'techzei-card-360';
			}
		}
		$image_attributes = array( 'alt' => '', 'loading' => 'hero' === $variant ? 'eager' : 'lazy', 'decoding' => 'async' );
		if ( 'mini' === $variant && 'eager' === ( $attributes['imageLoading'] ?? '' ) ) {
			$image_attributes['loading'] = 'eager';
		}
		if ( ! empty( $attributes['imageSizes'] ) ) {
			$image_attributes['sizes'] = $attributes['imageSizes'];
		} elseif ( 'mini' === $variant ) {
			$image_attributes['sizes'] = '120px';
		} elseif ( 'horizontal' === $variant ) {
			$image_attributes['sizes'] = '(max-width: 600px) 36vw, 240px';
		} elseif ( 'vertical' === $variant ) {
			$image_attributes['sizes'] = '(max-width: 600px) 100vw, (max-width: 900px) 50vw, 240px';
		}
		if ( 'hero' === $variant && ! empty( $attributes['imageSizes'] ) ) {
			$image_attributes['fetchpriority'] = 'high';
		}
		$image = get_the_post_thumbnail( $id, $size, $image_attributes );
	}
	$meta = get_the_date( 'j M Y', $id );
	$author = get_the_author_meta( 'display_name', $post->post_author );
	$score = isset( $attributes['score'] ) && is_numeric( $attributes['score'] ) && $attributes['score'] >= 0 && $attributes['score'] <= 10 ? (float) $attributes['score'] : null;
	$html = '<article class="tz-ds-card tz-ds-card--' . esc_attr( $variant ) . ' tz-category--' . esc_attr( $key ) . '">';
	if ( $image ) {
		$html .= '<div class="tz-ds-image" aria-hidden="true">' . $image . '</div>';
	}
	$html .= '<div class="tz-ds-copy">';
	if ( $category ) {
		$html .= '<span class="tz-ds-category">' . esc_html( $category->name ) . '</span>';
	}
	// The lead story follows the page H1; do not skip directly to H3.
	$heading = 'hero' === $variant ? 'h2' : 'h3';
	$html .= '<' . $heading . ' class="tz-ds-title"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></' . $heading . '>';
	$html .= '<p class="tz-ds-meta">' . ( $author ? esc_html( sprintf( __( 'By %s', 'techzei-magazine-theme' ), $author ) ) . ' · ' : '' ) . '<time datetime="' . esc_attr( get_the_date( DATE_W3C, $id ) ) . '">' . esc_html( $meta ) . '</time></p>';
	if ( 'portrait' === $variant && ! empty( $attributes['readingTime'] ) ) {
		$content = wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
		$words = preg_match_all( '/[\p{L}\p{N}]+/u', $content, $matches );
		$minutes = max( 1, (int) ceil( ( false === $words ? str_word_count( $content ) : $words ) / 220 ) );
		$html .= '<p class="tz-ds-meta">' . esc_html( sprintf( _n( '%s min read', '%s min read', $minutes, 'techzei-magazine-theme' ), number_format_i18n( $minutes ) ) ) . '</p>';
	}
	if ( null !== $score ) {
		$html .= '<span class="tz-ds-score">' . esc_html( number_format_i18n( $score, 1 ) . '/10' ) . '</span>';
	}
	return $html . '</div></article>';
}
