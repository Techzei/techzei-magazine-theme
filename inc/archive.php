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

/** Match the shipped archive template without changing search or author queries. */
function techzei_tt5_archive_page_size( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ( ! $query->is_category() && ! $query->is_tag() ) ) { return; }
	$query->set( 'posts_per_page', 10 );
}
add_action( 'pre_get_posts', 'techzei_tt5_archive_page_size', 20 );

/** Load the tokens and card styles before the archive overrides. */
function techzei_tt5_archive_design_assets() {
	if ( ! is_archive() ) { return; }
	$path = 'assets/css/design-system.css';
	wp_enqueue_style( 'techzei-design-system', get_theme_file_uri( $path ), array( 'techzei-magazine-theme' ), (string) filemtime( get_theme_file_path( $path ) ) );
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_archive_design_assets', 9 );

/**
 * Reserve archive geometry before deferred styles arrive (e.g. Boost).
 * Keep these structural rules in sync with archive.css and design-system.css.
 */
function techzei_tt5_archive_critical_geometry() {
	if ( ! is_archive() ) { return; }
	?>
	<style id="tz-archive-critical">
	.tz-archive-v2{width:min(1240px,calc(100% - 2 * clamp(1rem,3vw,2rem)));margin:0 auto;padding:clamp(1.5rem,4vw,3.5rem) 0}
	.tz-archive-v2 > :is(.tz-breadcrumbs-part,.tz-archive-v2-header,.tz-archive-v2-feed){width:100%;max-width:none;margin-inline:0;box-sizing:border-box}
	.tz-archive-v2 .tz-breadcrumbs-part{margin:0 0 1.5rem}
	.tz-archive-v2-header{margin:0 0 1.5rem;padding-bottom:1.5rem;border-bottom:1px solid #d8d3ca}
	.tz-archive-v2-label{display:flex;align-items:center;gap:.5em;margin:0 0 .75rem;font:700 .6875rem/1.4 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;letter-spacing:.1em;text-transform:uppercase}
	.tz-archive-v2-title{margin:0;font:700 clamp(2rem,4vw,4rem)/1.05 Georgia,serif;overflow-wrap:anywhere}
	.tz-archive-v2-description{max-width:45rem;margin:.75rem 0 0;font:400 1.125rem/1.5 Georgia,serif}
	.tz-archive-v2-description p{margin:0}
	.tz-archive-v2-header:has(.tz-archive-illustration){display:grid;grid-template-columns:minmax(0,1fr) auto;column-gap:clamp(1rem,4vw,3rem);align-items:center}
	.tz-archive-v2-header:has(.tz-archive-illustration)>:not(.tz-archive-illustration){grid-column:1}
	.tz-archive-illustration{grid-column:2;grid-row:1/4;align-self:center;width:clamp(3.5rem,10vw,8rem);color:var(--tz-ds-dot,#627b90);pointer-events:none}
	.tz-archive-illustration svg{display:block;width:100%;height:auto}
	.tz-archive-v2 .tz-archive-v2-feed{margin-block:0}
	.tz-archive-v2 .tz-archive-v2-stories{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;margin:0;padding:0;list-style:none}
	.tz-archive-v2-stories>li{margin:0;min-width:0}
	.tz-archive-v2-stories .tz-ds-card{position:relative;display:grid;grid-template-columns:minmax(0,36%) minmax(0,1fr);min-width:0;height:100%;overflow:hidden;box-sizing:border-box}
	.tz-archive-v2-stories .tz-ds-card:not(:has(.tz-ds-image)){grid-template-columns:1fr}
	.tz-archive-v2-stories .tz-ds-image{overflow:hidden;aspect-ratio:4/3;align-self:start}
	.tz-archive-v2-stories .tz-ds-image img{display:block;width:100%;height:100%;object-fit:cover}
	.tz-archive-v2-stories .tz-ds-copy{display:flex;flex-direction:column;align-items:flex-start;gap:.375rem;min-width:0;align-self:center;padding:.75rem}
	.tz-archive-v2 .tz-archive-lead:has(.tz-ds-image){grid-template-columns:minmax(0,55%) minmax(0,1fr);align-items:center}
	.tz-archive-v2 .tz-archive-v2-stories .tz-archive-lead .tz-ds-image{width:100%;aspect-ratio:16/9}
	.tz-archive-lead .tz-ds-title{font:700 clamp(1.75rem,3vw,2rem)/1.15 Georgia,serif}
	@media(min-width:960px){.tz-archive-v2 .tz-archive-v2-stories{grid-template-columns:repeat(2,minmax(0,1fr))}.tz-archive-v2-stories>li:has(.tz-archive-lead){grid-column:1/-1}.tz-archive-v2-stories .tz-archive-lead .tz-ds-copy{padding:1.5rem}}
	@media(max-width:600px){.tz-archive-v2 .tz-archive-lead:has(.tz-ds-image){grid-template-columns:minmax(0,1fr)}.tz-archive-v2-stories{gap:.75rem}.tz-archive-v2 .tz-archive-v2-stories .tz-ds-card:not(.tz-archive-lead){grid-template-columns:minmax(0,35%) minmax(0,1fr)}}
	</style>
	<?php
}
add_action( 'wp_head', 'techzei_tt5_archive_critical_geometry', 2 );

// Leave the term-description block to WordPress. An empty description is not
// editorial copy and should not be replaced with a generated description.

/** Label only the archive template's eyebrow, not ordinary paragraphs. */
function techzei_tt5_archive_label( $html, $parsed ) {
	$classes = preg_split( '/\s+/', trim( $parsed['attrs']['className'] ?? '' ) );
	if ( ! is_archive() || ! in_array( 'tz-archive-v2-label', $classes, true ) ) { return $html; }
	if ( is_category() ) {
		$label = __( 'Category', 'techzei-magazine-theme' );
	} elseif ( is_tag() ) {
		$label = __( 'Tag', 'techzei-magazine-theme' );
	} elseif ( is_author() ) {
		$label = __( 'Author', 'techzei-magazine-theme' );
	} else {
		$label = __( 'Archive', 'techzei-magazine-theme' );
	}
	return '<p class="tz-archive-v2-label">' . esc_html( $label ) . '</p>';
}
add_filter( 'render_block_core/paragraph', 'techzei_tt5_archive_label', 10, 2 );

/** Apply the same category palette to the header as to its cards. */
function techzei_tt5_archive_header_palette( $html, $parsed ) {
	$classes = preg_split( '/\s+/', trim( $parsed['attrs']['className'] ?? '' ) );
	if ( ! is_category() || ! in_array( 'tz-archive-v2-header', $classes, true ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) { return $html; }
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term ) { return $html; }
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( 'DIV' ) ) { $tags->add_class( 'tz-category--' . techzei_tt5_card_category_key( $term->slug ) ); }
	return $tags->get_updated_html();
}
add_filter( 'render_block_core/group', 'techzei_tt5_archive_header_palette', 10, 2 );

/** Decorate only the shipped category header; never alter other archive groups. */
function techzei_tt5_archive_header_illustration( $html, $parsed ) {
	$classes = preg_split( '/\s+/', trim( $parsed['attrs']['className'] ?? '' ) );
	if ( ! is_category() || ! in_array( 'tz-archive-v2-header', $classes, true ) || false !== strpos( $html, 'tz-archive-illustration' ) ) { return $html; }
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || ! function_exists( 'techzei_tt5_home_v2_topic_icon' ) ) { return $html; }
	$key = techzei_tt5_card_category_key( $term->slug );
	$icon = techzei_tt5_home_v2_topic_icon( $key );
	if ( ! $icon ) { $icon = techzei_tt5_home_v2_topic_icon( 'other' ); }
	$end = strrpos( $html, '</div>' );
	if ( false === $end || ! $icon ) { return $html; }
	return substr_replace( $html, '<span class="tz-archive-illustration" aria-hidden="true">' . $icon . '</span>', $end, 0 );
}
add_filter( 'render_block_core/group', 'techzei_tt5_archive_header_illustration', 11, 2 );

/** Match sizes to the archive grid, without changing cards in other loops. */
function techzei_tt5_archive_card_images( $html, $parsed, $block ) {
	$classes = preg_split( '/\s+/', trim( $parsed['attrs']['className'] ?? '' ) );
	if ( ! is_archive() || ! in_array( 'tz-archive-card', $classes, true ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	global $wp_the_query;
	$first_id = isset( $wp_the_query->posts[0] ) ? (int) $wp_the_query->posts[0]->ID : 0;
	$post_id = (int) ( $block->context['postId'] ?? 0 );
	$lead = ! is_paged() && $first_id && $post_id === $first_id;
	$tags = new WP_HTML_Tag_Processor( $html );
	$has_image = $tags->next_tag( 'IMG' );
	// A lead without a thumbnail still needs the full-width grid treatment.
	if ( $has_image && $lead ) {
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
		$tags->set_attribute( 'sizes', '(max-width: 600px) calc(100vw - 2 * clamp(1rem, 3vw, 2rem)), (max-width: 1300px) 55vw, 682px' );
	} elseif ( $has_image ) {
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->remove_attribute( 'fetchpriority' );
		$tags->set_attribute( 'sizes', '(max-width: 600px) 35vw, (max-width: 959px) 36vw, 220px' );
	}
	$html = $tags->get_updated_html();
	if ( $lead ) {
		// Mark the rendered card rather than relying on a theme-specific body class.
		$card = new WP_HTML_Tag_Processor( $html );
		if ( $card->next_tag( 'ARTICLE' ) ) { $card->add_class( 'tz-archive-lead' ); }
		$html = $card->get_updated_html();
	}
	return $html;
}
add_filter( 'render_block_techzei/editorial-card', 'techzei_tt5_archive_card_images', 10, 3 );
