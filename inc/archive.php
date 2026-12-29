<?php
/** Category archives put sticky stories first without changing result counts. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function techzei_tt5_archive_sticky_order( $orderby, $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_category() || '' === trim( $orderby ) ) {
		return $orderby;
	}
	$sticky = array_values( array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) ) );
	if ( ! $sticky ) { return $orderby; }
	global $wpdb;
	// IDs are integers; preserve the original ordering within each group.
	return 'CASE WHEN ' . $wpdb->posts . '.ID IN (' . implode( ',', $sticky ) . ') THEN 0 ELSE 1 END, ' . $orderby;
}
add_filter( 'posts_orderby', 'techzei_tt5_archive_sticky_order', 20, 2 );

/** Load the tokens and card styles before the archive overrides. */
function techzei_tt5_archive_design_assets() {
	if ( ! is_archive() ) { return; }
	$path = 'assets/css/design-system.css';
	wp_enqueue_style( 'techzei-design-system', get_theme_file_uri( $path ), array( 'techzei-magazine-theme' ), (string) filemtime( get_theme_file_path( $path ) ) );
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_archive_design_assets', 9 );

/** Match sizes to the archive grid, without changing cards in other loops. */
function techzei_tt5_archive_card_images( $html, $parsed, $block ) {
	$classes = preg_split( '/\s+/', trim( $parsed['attrs']['className'] ?? '' ) );
	if ( ! is_archive() || ! in_array( 'tz-archive-card', $classes, true ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'IMG' ) ) { return $html; }
	global $wp_the_query;
	$first_id = isset( $wp_the_query->posts[0] ) ? (int) $wp_the_query->posts[0]->ID : 0;
	$post_id = (int) ( $block->context['postId'] ?? 0 );
	$lead = ! is_paged() && $first_id && $post_id === $first_id;
	if ( $lead ) {
		// Prefer the larger registered crop only when it actually exists. Older
		// uploads may lack it; retain the original card image and its srcset then.
		$attachment = get_post_thumbnail_id( $post_id );
		$source = $attachment ? wp_get_attachment_image_src( $attachment, 'techzei-tile' ) : false;
		if ( $source && ! empty( $source[3] ) ) {
			$tags->set_attribute( 'src', $source[0] );
			$tags->set_attribute( 'width', (string) $source[1] );
			$tags->set_attribute( 'height', (string) $source[2] );
			$srcset = wp_get_attachment_image_srcset( $attachment, 'techzei-tile' );
			if ( $srcset ) { $tags->set_attribute( 'srcset', $srcset ); }
			else { $tags->remove_attribute( 'srcset' ); }
		}
		$tags->set_attribute( 'loading', 'eager' );
		$tags->set_attribute( 'fetchpriority', 'high' );
		$tags->set_attribute( 'sizes', '(max-width: 600px) calc(100vw - 2 * clamp(1rem, 3vw, 2rem)), (max-width: 1300px) 52vw, 682px' );
	} else {
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->remove_attribute( 'fetchpriority' );
		$tags->set_attribute( 'sizes', '(max-width: 1300px) 34vw, 446px' );
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_techzei/editorial-card', 'techzei_tt5_archive_card_images', 10, 3 );
