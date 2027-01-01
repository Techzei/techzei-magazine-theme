<?php
/**
 * Theme setup and asset loading.
 *
 * @package Techzei_TT5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Techzei image crops and translations.
 */
function techzei_tt5_setup() {
	load_child_theme_textdomain( 'techzei-magazine-theme', get_stylesheet_directory() . '/languages' );
	add_editor_style( array( 'style.css', 'assets/css/article.css', 'assets/css/author.css' ) );

	add_image_size( 'techzei-hero', 1440, 810, true );
	add_image_size( 'techzei-tile', 720, 540, true );
	add_image_size( 'techzei-feed', 560, 360, true );
	add_image_size( 'techzei-card-160', 160, 120, true );
	add_image_size( 'techzei-card-240', 240, 180, true );
	add_image_size( 'techzei-card-360', 360, 270, true );
}
add_action( 'after_setup_theme', 'techzei_tt5_setup' );

/** Only show an editorially written standfirst, not an auto-generated intro. */
function techzei_tt5_article_deck( $html, $block, $instance ) {
	$classes = isset( $block['attrs']['className'] ) ? explode( ' ', $block['attrs']['className'] ) : array();
	if ( ! in_array( 'tz-article-deck', $classes, true ) ) {
		return $html;
	}
	$post_id = isset( $instance->context['postId'] ) ? absint( $instance->context['postId'] ) : get_the_ID();
	// A standfirst is optional: avoid repeating the headline before the story.
	return $post_id && has_excerpt( $post_id ) && apply_filters( 'techzei_tt5_show_article_deck', false, $post_id ) ? $html : '';
}
add_filter( 'render_block_core/post-excerpt', 'techzei_tt5_article_deck', 10, 3 );

/**
 * Return the labels used by the progressive header and ticker enhancements.
 *
 * Keeping these strings in PHP gives WordPress's translation system ownership
 * of both the server-rendered no-JavaScript fallback and the deferred script.
 *
 * @return array
 */
function techzei_tt5_interaction_labels() {
	return array(
		'backToTop'        => __( 'Back to top', 'techzei-magazine-theme' ),
		'openSearch'        => __( 'Open search', 'techzei-magazine-theme' ),
		'closeSearch'       => __( 'Close search', 'techzei-magazine-theme' ),
		'pauseHeadlines'    => __( 'Pause headlines', 'techzei-magazine-theme' ),
		'resumeHeadlines'   => __( 'Resume headlines', 'techzei-magazine-theme' ),
		'trendingHeadlines' => __( 'Latest headlines', 'techzei-magazine-theme' ),
	);
}

/**
 * Load the small, local stylesheets used by the child theme.
 */
function techzei_tt5_enqueue_assets() {
	$theme = wp_get_theme();
	$version = $theme->get( 'Version' );

	wp_enqueue_style( 'techzei-magazine-theme', get_stylesheet_uri(), array(), $version );
	if ( is_archive() ) {
		wp_enqueue_style( 'techzei-archive', get_theme_file_uri( 'assets/css/archive.css' ), array( 'techzei-magazine-theme' ), (string) filemtime( get_theme_file_path( 'assets/css/archive.css' ) ) );
	}
	if ( is_singular( 'post' ) ) {
		wp_enqueue_style( 'techzei-article-components', get_theme_file_uri( 'assets/css/article-components.css' ), array( 'techzei-magazine-theme' ), (string) filemtime( get_theme_file_path( 'assets/css/article-components.css' ) ) );
	}
	wp_enqueue_style(
		'techzei-sticky-header',
		get_theme_file_uri( 'assets/css/sticky-header.css' ),
		array( 'techzei-magazine-theme' ),
		(string) filemtime( get_theme_file_path( 'assets/css/sticky-header.css' ) )
	);
	wp_enqueue_script(
		'techzei-sticky-header',
		get_theme_file_uri( 'assets/js/sticky-header.js' ),
		array( 'techzei-magazine-theme-navigation-fallback' ),
		(string) filemtime( get_theme_file_path( 'assets/js/sticky-header.js' ) ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	// Keep the handle registered for code-block dependencies even when the
	// custom homepage does not need the article stylesheet itself.
	wp_register_style(
		'techzei-magazine-theme-article',
		get_stylesheet_directory_uri() . '/assets/css/article.css',
		array( 'techzei-magazine-theme' ),
		$version
	);
	if ( ! function_exists( 'techzei_tt5_home_v2_active' ) || ! techzei_tt5_home_v2_active() ) {
		wp_enqueue_style( 'techzei-magazine-theme-article' );
	}
	wp_enqueue_script(
		'techzei-magazine-theme-navigation-fallback',
		get_stylesheet_directory_uri() . '/assets/js/navigation-fallback.js',
		array(),
		$version,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	wp_localize_script(
		'techzei-magazine-theme-navigation-fallback',
		'TechzeiThemeI18n',
		techzei_tt5_interaction_labels()
	);
	wp_set_script_translations(
		'techzei-magazine-theme-navigation-fallback',
		'techzei-magazine-theme',
		get_stylesheet_directory() . '/languages'
	);
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_enqueue_assets' );

/**
 * Preload the same responsive image candidates used by the rendered hero.
 * Do not emit a hint for missing images. WordPress selects the same size
 * fallback as its thumbnail renderer when a generated size is unavailable.
 */
function techzei_tt5_preload_hero_image( $attachment_id, $sizes ) {
	$src = $attachment_id ? wp_get_attachment_image_src( $attachment_id, 'techzei-hero' ) : false;
	if ( ! $src || empty( $src[0] ) || ! $sizes ) { return; }
	$srcset = wp_get_attachment_image_srcset( $attachment_id, 'techzei-hero' );
	echo '<link rel="preload" as="image" href="' . esc_url( $src[0] ) . '"';
	if ( $srcset ) {
		echo ' imagesrcset="' . esc_attr( $srcset ) . '" imagesizes="' . esc_attr( $sizes ) . '"';
	}
	echo ' fetchpriority="high">' . "\n";
}

/** The article figure is below the headline in HTML; discover it in the head. */
function techzei_tt5_article_hero_preload() {
	if ( ! is_singular( 'post' ) || is_feed() ) { return; }
	$post_id = get_queried_object_id();
	if ( ! $post_id || post_password_required( $post_id ) ) { return; }
	// Saved templates may omit the featured image; integrations can opt out.
	if ( ! apply_filters( 'techzei_tt5_preload_article_hero', true, $post_id ) ) { return; }
	techzei_tt5_preload_hero_image( get_post_thumbnail_id( $post_id ), techzei_tt5_image_sizes_for_role( 'article-hero' ) );
}
add_action( 'wp_head', 'techzei_tt5_article_hero_preload', 2 );

/**
 * Apply the enhanced header layout before the first paint.
 *
 * The deferred interaction script used to add this class in the footer. On
 * phones that briefly laid out the full no-JavaScript search form, then
 * removed it, shifting every page below the header. If scripts are disabled,
 * this head script never runs and the visible search form remains available.
 */
function techzei_tt5_mark_js_before_paint() {
	wp_print_inline_script_tag( "document.documentElement.classList.add('tz-js');window.addEventListener('load',function(){if(!document.documentElement.classList.contains('tz-interactions-ready')){document.documentElement.classList.remove('tz-js');}});" );
}
add_action( 'wp_head', 'techzei_tt5_mark_js_before_paint', 1 );

/**
 * Set the very next token's text, when that token is a text node.
 *
 * WP_HTML_Tag_Processor::set_modifiable_text() only accepts a fixed list of
 * tags (SCRIPT, STYLE, TEXTAREA, TITLE, ...) when the processor is
 * positioned on a matched opening tag of that kind — calling it while
 * positioned on a SPAN or BUTTON is a silent no-op (WordPress logs
 * "called incorrectly" via _doing_it_wrong() when WP_DEBUG is on). It does,
 * however, accept any #text node regardless of which tag contains it.
 * Advancing one token past a matched opening tag reaches that tag's own
 * text content when it has one and nothing else comes first, without
 * needing a full DOM walk to find it.
 *
 * @param WP_HTML_Tag_Processor $tags Processor positioned on a matched tag.
 * @param string                $text Replacement text.
 * @return bool Whether the text was set.
 */
function techzei_tt5_set_next_text_token( $tags, $text ) {
	return $tags->next_token() && '#text' === $tags->get_token_type() && $tags->set_modifiable_text( $text );
}

/**
 * Translate the raw-HTML controls before the page reaches the browser.
 *
 * This keeps the no-JavaScript search fallback usable and gives the ticker
 * button a translated accessible name before JavaScript enhances it.
 *
 * @param string $block_content Rendered HTML block.
 * @param array  $block         Parsed block.
 * @return string
 */
function techzei_tt5_translate_interaction_markup( $block_content, $block ) {
	if ( ! is_array( $block ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $block_content;
	}

	$labels = techzei_tt5_interaction_labels();
	$tags   = new WP_HTML_Tag_Processor( $block_content );

	if ( $tags->next_tag( array( 'tag_name' => 'BUTTON', 'class_name' => 'tz-search-toggle' ) ) ) {
		$tags->set_attribute( 'aria-label', $labels['openSearch'] );
		if ( $tags->next_tag( array( 'tag_name' => 'SPAN', 'class_name' => 'screen-reader-text' ) ) ) {
			techzei_tt5_set_next_text_token( $tags, $labels['openSearch'] );
		}
		return $tags->get_updated_html();
	}

	$tags = new WP_HTML_Tag_Processor( $block_content );
	if ( $tags->next_tag( array( 'tag_name' => 'BUTTON', 'class_name' => 'tz-ticker-toggle' ) ) ) {
		techzei_tt5_set_next_text_token( $tags, $labels['pauseHeadlines'] );
		return $tags->get_updated_html();
	}

	return $block_content;
}
add_filter( 'render_block_core/html', 'techzei_tt5_translate_interaction_markup', 10, 2 );

/** Translate the accessible name of the theme-owned headline region. */
function techzei_tt5_translate_headline_region( $block_content, $block ) {
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( false === strpos( ' ' . $class_name . ' ', ' tz-trending ' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $block_content;
	}

	$tags = new WP_HTML_Tag_Processor( $block_content );
	if ( $tags->next_tag() ) {
		$tags->set_attribute( 'aria-label', techzei_tt5_interaction_labels()['trendingHeadlines'] );
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/group', 'techzei_tt5_translate_headline_region', 10, 2 );

/** Add the footer introduction to older Site Editor copies as well. */
function techzei_tt5_footer_introduction( $content, $block ) {
	$classes = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! preg_match( '/(?:^|\s)tz-footer(?:\s|$)/', $classes ) || false !== strpos( $content, 'tz-footer-tagline' ) ) {
		return $content;
	}

	$tagline = '<p class="tz-footer-tagline">' . esc_html__( 'Independent technology journalism, from India.', 'techzei-magazine-theme' ) . '</p>';
	return preg_replace( '/(<div\b[^>]*class="[^"]*\bwp-block-site-logo\b[^"]*"[^>]*>.*?<\/div>)/s', '$1' . $tagline, $content, 1 );
}
add_filter( 'render_block_core/group', 'techzei_tt5_footer_introduction', 20, 2 );

/** Update the copyright year, including older saved footer template parts. */
function techzei_tt5_footer_copyright( $content, $block ) {
	$classes = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! preg_match( '/(?:^|\s)tz-footer(?:\s|$)/', $classes ) ) {
		return $content;
	}

	$year = max( 2012, (int) wp_date( 'Y' ) );
	$range = 2012 === $year ? '2012' : '2012–' . $year;
	return preg_replace_callback(
		'/<p\b([^>]*)>(.*?)<\/p>/s',
		static function ( $match ) use ( $range ) {
			$text = trim( html_entity_decode( wp_strip_all_tags( $match[2] ), ENT_QUOTES, 'UTF-8' ) );
			if ( false === strpos( $match[1], 'tz-footer-copyright' ) && '© Techzei · Independent technology journalism' !== $text ) {
				return $match[0];
			}
			return '<p' . $match[1] . '>' . esc_html( sprintf( '© %s Techzei. All rights reserved.', $range ) ) . '</p>';
		},
		$content
	);
}
add_filter( 'render_block_core/group', 'techzei_tt5_footer_copyright', 21, 2 );

/**
 * Return whether a parsed block has an exact Techzei class token.
 *
 * @param array  $block Parsed block.
 * @param string $class Class token.
 * @return bool
 */
function techzei_tt5_block_has_class( $block, $class ) {
	if ( $block instanceof WP_Block ) {
		$block = $block->parsed_block;
	}
	if ( ! is_array( $block ) ) {
		return false;
	}
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	return techzei_tt5_has_class_token( $class_name, $class );
}

/** Find theme-marked query IDs in the active template, including saved overrides. */
function techzei_tt5_homepage_query_ids() {
	global $_wp_current_template_content;
	static $last_content = null, $last_ids = array();

	if ( $_wp_current_template_content === $last_content ) {
		return $last_ids;
	}

	$ids = array();
	$walk = static function ( $blocks ) use ( &$walk, &$ids ) {
		foreach ( $blocks as $block ) {
			if ( 'core/query' === ( $block['blockName'] ?? '' ) && isset( $block['attrs']['queryId'] ) && is_numeric( $block['attrs']['queryId'] ) ) {
				foreach ( array( 'feed' => 'tz-feed', 'sidebar' => 'tz-home-sidebar-list' ) as $role => $class ) {
					if ( techzei_tt5_block_has_class( $block, $class ) ) {
						$ids[ $role ] = absint( $block['attrs']['queryId'] );
					}
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$walk( $block['innerBlocks'] );
			}
		}
	};

	if ( ! empty( $_wp_current_template_content ) ) {
		$walk( parse_blocks( $_wp_current_template_content ) );
	}
	$last_content = $_wp_current_template_content;
	$last_ids     = $ids;
	return $ids;
}

/** Read the same pagination parameter as core, using the feed ID, not the sidebar page. */
function techzei_tt5_homepage_feed_page() {
	$ids = techzei_tt5_homepage_query_ids();
	$key = isset( $ids['feed'] ) ? 'query-' . $ids['feed'] . '-page' : 'query-page';
	$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : '';
	$page  = filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 1000000 ) ) );
	return false === $page ? 1 : $page;
}

/** Query Loop filters receive child blocks, whose context carries the parent ID. */
function techzei_tt5_homepage_query_role( $block ) {
	if ( ! $block instanceof WP_Block || ! isset( $block->context['queryId'] ) ) {
		return '';
	}
	$id = (string) $block->context['queryId'];
	foreach ( techzei_tt5_homepage_query_ids() as $role => $query_id ) {
		if ( (string) $query_id === $id ) {
			return $role;
		}
	}
	return '';
}

/** Return the five most recent non-sticky posts used by the homepage lead grid. */
function techzei_tt5_homepage_featured_ids() {
	if ( isset( $GLOBALS['techzei_tt5_homepage_featured_ids'] ) ) {
		return $GLOBALS['techzei_tt5_homepage_featured_ids'];
	}

	$sticky_ids = array_map( 'absint', (array) get_option( 'sticky_posts', array() ) );
	$ids        = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 5,
			'fields'                 => 'ids',
			'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'post__not_in'           => $sticky_ids,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$GLOBALS['techzei_tt5_homepage_featured_ids'] = array_values( array_unique( array_map( 'absint', (array) $ids ) ) );
	return $GLOBALS['techzei_tt5_homepage_featured_ids'];
}

/** Return editor-curated sticky post IDs for the homepage sidebar. */
function techzei_tt5_homepage_more_to_read_ids() {
	if ( isset( $GLOBALS['techzei_tt5_homepage_more_to_read_ids'] ) ) {
		return $GLOBALS['techzei_tt5_homepage_more_to_read_ids'];
	}

	$sticky_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ) ) ) );
	if ( empty( $sticky_ids ) ) {
		$GLOBALS['techzei_tt5_homepage_more_to_read_ids'] = array();
		return $GLOBALS['techzei_tt5_homepage_more_to_read_ids'];
	}

	$GLOBALS['techzei_tt5_homepage_more_to_read_ids'] = array_values(
		array_unique(
			array_map(
				'absint',
				get_posts(
					array(
						'post_type'              => 'post',
						'post_status'            => 'publish',
						'posts_per_page'         => 5,
						'fields'                 => 'ids',
						'post__in'               => $sticky_ids,
						'orderby'                => 'post__in',
						'ignore_sticky_posts'    => true,
						'no_found_rows'          => true,
						'update_post_meta_cache' => false,
						'update_post_term_cache' => false,
					)
				)
			)
		)
	);
	return $GLOBALS['techzei_tt5_homepage_more_to_read_ids'];
}

/** Return post IDs for the current page of the homepage's chronological feed. */
function techzei_tt5_homepage_feed_ids( $page = 1 ) {
	$page = max( 1, absint( $page ) );
	$key  = 'techzei_tt5_homepage_feed_ids_' . $page;
	if ( isset( $GLOBALS[ $key ] ) ) {
		return $GLOBALS[ $key ];
	}

	$per_page = min( 20, max( 4, absint( techzei_tt5_get_setting( 'homepage', 'feed_count', 8 ) ) ) );
	$offset   = techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ? 5 : 0;
	$posts    = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => $per_page,
			'offset'                 => $offset + ( ( $page - 1 ) * $per_page ),
			'fields'                 => 'ids',
			'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'post__not_in'           => array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ),
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	$GLOBALS[ $key ] = array_values( array_unique( array_map( 'absint', (array) $posts ) ) );
	return $GLOBALS[ $key ];
}

/** Return curated sidebar picks not already shown in the current homepage sections. */
function techzei_tt5_homepage_sidebar_ids( $page = 1 ) {
	$selected = techzei_tt5_homepage_more_to_read_ids();
	$exclude  = techzei_tt5_homepage_feed_ids( $page );
	if ( techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ) {
		$exclude = array_merge( $exclude, techzei_tt5_homepage_featured_ids() );
	}
	$exclude = array_unique( $exclude );
	return array_values( array_diff( $selected, $exclude ) );
}

/** Return homepage ticker stories, excluding the featured lead stories. */
function techzei_tt5_homepage_ticker_posts() {
	if ( isset( $GLOBALS['techzei_tt5_homepage_ticker_posts'] ) ) {
		return $GLOBALS['techzei_tt5_homepage_ticker_posts'];
	}

	$args = array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => min( 8, max( 3, absint( techzei_tt5_get_setting( 'homepage', 'headline_count', 4 ) ) ) ),
		'fields'                 => 'ids',
		'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);

	if ( techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ) {
		$args['post__not_in'] = techzei_tt5_homepage_featured_ids();
	}

	if ( 'category' === techzei_tt5_get_setting( 'homepage', 'headline_source', 'latest' ) ) {
		$category = absint( techzei_tt5_get_setting( 'homepage', 'headline_category', 0 ) );
		$term     = $category ? get_term( $category, 'category' ) : false;
		if ( ! $term || is_wp_error( $term ) ) {
			$GLOBALS['techzei_tt5_homepage_ticker_posts'] = array();
			return $GLOBALS['techzei_tt5_homepage_ticker_posts'];
		}
		$args['category__in'] = array( $category );
	}

	$GLOBALS['techzei_tt5_homepage_ticker_posts'] = array_values( array_unique( array_map( 'absint', (array) get_posts( $args ) ) ) );
	return $GLOBALS['techzei_tt5_homepage_ticker_posts'];
}

/** Render the themed Latest Posts ticker using a query that honours exclusions. */
function techzei_tt5_render_homepage_ticker_block( $pre_render, $parsed_block ) {
	if ( null !== $pre_render || ! is_front_page() || ! is_array( $parsed_block ) || 'core/latest-posts' !== ( isset( $parsed_block['blockName'] ) ? $parsed_block['blockName'] : '' ) || ! techzei_tt5_block_has_class( $parsed_block, 'tz-ticker-list' ) ) {
		return $pre_render;
	}

	$ids = techzei_tt5_homepage_ticker_posts();
	if ( empty( $ids ) ) {
		return '';
	}

	$items = '';
	foreach ( $ids as $post_id ) {
		$items .= '<li><a class="wp-block-latest-posts__post-title" href="' . esc_url( get_permalink( $post_id ) ) . '">' . esc_html( get_the_title( $post_id ) ) . '</a></li>';
	}

	return '<ul class="wp-block-latest-posts wp-block-latest-posts__list tz-ticker-list">' . $items . '</ul>';
}
add_filter( 'pre_render_block', 'techzei_tt5_render_homepage_ticker_block', 10, 2 );

/** Primary navigation already supplies these shortcuts on home and article pages. */
function techzei_tt5_hide_redundant_quick_links( $pre_render, $block ) {
	if ( null !== $pre_render || ! ( is_front_page() || is_singular( 'post' ) ) || ! is_array( $block ) ) {
		return $pre_render;
	}
	$name = $block['blockName'] ?? '';
	if ( ( 'core/template-part' === $name && 'quick-links' === ( $block['attrs']['slug'] ?? '' ) ) ||
		( 'core/group' === $name && techzei_tt5_block_has_class( $block, 'tz-quick-links' ) ) ) {
		return '';
	}
	return $pre_render;
}
add_filter( 'pre_render_block', 'techzei_tt5_hide_redundant_quick_links', 10, 2 );

/** Hide article breadcrumbs and the top share row in saved templates too. */
function techzei_tt5_article_header_chrome( $pre_render, $block ) {
	if ( null !== $pre_render || ! is_singular( 'post' ) || ! is_array( $block ) ) {
		return $pre_render;
	}
	$name = $block['blockName'] ?? '';
	if ( ( 'core/template-part' === $name && 'breadcrumbs' === ( $block['attrs']['slug'] ?? '' ) ) ||
		( 'core/group' === $name && ( techzei_tt5_block_has_class( $block, 'tz-breadcrumbs-part' ) || techzei_tt5_block_has_class( $block, 'tz-article-share-top' ) ) ) ) {
		return '';
	}
	return $pre_render;
}
add_filter( 'pre_render_block', 'techzei_tt5_article_header_chrome', 10, 2 );

/** Restrict the homepage sidebar to explicitly curated sticky stories. */
function techzei_tt5_homepage_query_vars( $query_vars, $block, $page ) {
	if ( ! is_front_page() ) {
		return $query_vars;
	}

	$role = techzei_tt5_homepage_query_role( $block );
	if ( 'feed' === $role ) {
		$per_page = min( 20, max( 4, absint( techzei_tt5_get_setting( 'homepage', 'feed_count', 8 ) ) ) );
		$offset   = techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ? 5 : 0;
		$page     = techzei_tt5_homepage_feed_page();
		$sticky   = array_map( 'absint', (array) get_option( 'sticky_posts', array() ) );
		$excluded = isset( $query_vars['post__not_in'] ) && is_array( $query_vars['post__not_in'] ) ? array_map( 'absint', $query_vars['post__not_in'] ) : array();
		$query_vars['posts_per_page'] = $per_page;
		$query_vars['offset']         = $offset + ( ( $page - 1 ) * $per_page );
		$query_vars['post__not_in']   = array_values( array_unique( array_merge( $excluded, $sticky ) ) );
		$query_vars['techzei_homepage_feed'] = true;
		$query_vars['techzei_homepage_feed_base_offset'] = $offset;
		return $query_vars;
	}

	if ( 'sidebar' !== $role ) {
		return $query_vars;
	}

	$selected = techzei_tt5_homepage_sidebar_ids( techzei_tt5_homepage_feed_page() );
	$query_vars['post__in']            = empty( $selected ) ? array( 0 ) : $selected;
	$query_vars['post__not_in']        = array();
	unset( $query_vars['tax_query'], $query_vars['category__in'], $query_vars['category__not_in'] );
	$query_vars['orderby']             = 'post__in';
	$query_vars['posts_per_page']      = empty( $selected ) ? 1 : min( 5, count( $selected ) );
	$query_vars['offset']              = 0;
	$query_vars['ignore_sticky_posts'] = true;
	return $query_vars;
}
add_filter( 'query_loop_block_query_vars', 'techzei_tt5_homepage_query_vars', 10, 3 );

/** Correct the homepage feed page count for its deliberate featured-grid offset. */
function techzei_tt5_homepage_feed_found_posts( $found_posts, $query ) {
	if ( ! is_object( $query ) || ! $query->get( 'techzei_homepage_feed' ) ) {
		return $found_posts;
	}

	$base_offset = absint( $query->get( 'techzei_homepage_feed_base_offset' ) );
	return max( 0, absint( $found_posts ) - $base_offset );
}
add_filter( 'found_posts', 'techzei_tt5_homepage_feed_found_posts', 10, 2 );

/**
 * Apply central Techzei behaviour settings to recognised theme blocks.
 *
 * This only touches blocks marked by the theme. It never rewrites arbitrary
 * core blocks or recreates components removed in the Site Editor.
 *
 * @param array $block        Parsed block.
 * @param array $source_block Original block.
 * @param array $parent_block Parent block.
 * @return array
 */
function techzei_tt5_apply_block_settings( $block, $source_block, $parent_block ) {
	if ( ! function_exists( 'techzei_tt5_get_setting' ) || ! is_array( $block ) ) {
		return $block;
	}

	if ( 'core/query' === ( isset( $block['blockName'] ) ? $block['blockName'] : '' ) && is_front_page() && techzei_tt5_block_has_class( $block, 'tz-feed' ) ) {
		if ( ! isset( $block['attrs']['query'] ) || ! is_array( $block['attrs']['query'] ) ) {
			$block['attrs']['query'] = array();
		}
		$block['attrs']['query']['perPage'] = min( 20, max( 4, absint( techzei_tt5_get_setting( 'homepage', 'feed_count', 8 ) ) ) );
		$block['attrs']['query']['offset']  = techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ? 5 : 0;
	}

	// core/latest-posts ignores its `exclude` attribute. The marked homepage
	// ticker is queried and rendered by techzei_tt5_render_homepage_ticker_block.

	if ( 'core/post-date' === ( isset( $block['blockName'] ) ? $block['blockName'] : '' ) && 'modified' === ( isset( $block['attrs']['displayType'] ) ? $block['attrs']['displayType'] : '' ) ) {
		// Keep saved Site Editor or legacy templates from reintroducing modified dates.
		$block['attrs']['className'] = trim( ( isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '' ) . ' tz-hide-updated-date' );
	}

	return $block;
}
add_filter( 'render_block_data', 'techzei_tt5_apply_block_settings', 10, 3 );

/**
 * Hide or annotate recognised Techzei components from central settings.
 *
 * @param string $block_content Rendered block.
 * @param array  $block         Parsed block.
 * @return string
 */
function techzei_tt5_render_block_settings( $block_content, $block ) {
	if ( ! function_exists( 'techzei_tt5_get_setting' ) || ! is_array( $block ) ) {
		return $block_content;
	}

	$block_name = isset( $block['blockName'] ) ? $block['blockName'] : '';
	$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	$slug       = isset( $block['attrs']['slug'] ) ? sanitize_key( $block['attrs']['slug'] ) : '';

	// Saved Site Editor templates may still include the retired sidebar module.
	if ( is_singular( 'post' ) && ( 'follow-techzei' === $slug || techzei_tt5_has_class_token( $class_name, 'tz-sidebar-follow' ) ) ) {
		return '';
	}

	if (
		is_front_page()
		&& ( techzei_tt5_has_class_token( $class_name, 'tz-home-sidebar-heading' ) || techzei_tt5_has_class_token( $class_name, 'tz-home-sidebar-list' ) )
		&& empty( techzei_tt5_homepage_sidebar_ids( techzei_tt5_homepage_feed_page() ) )
	) {
		return '';
	}

	if ( 'core/template-part' === $block_name ) {
		$part_settings = array(
			'topic-nav'       => array( 'header', 'show_topics', true ),
			'author-profile'  => array( 'articles', 'author_card', true ),
			'share'           => array( 'articles', 'share_links', true ),
			'related-stories' => array( 'articles', 'related_stories', true ),
			'newsletter-cta'  => array( 'sidebar', 'newsletter_slot', false ),
		);
		if ( isset( $part_settings[ $slug ] ) && ! techzei_tt5_get_setting( $part_settings[ $slug ][0], $part_settings[ $slug ][1], $part_settings[ $slug ][2] ) ) {
			return '';
		}
		if ( 'share' === $slug && false === strpos( $block_content, 'tz-share-links' ) ) {
			return '';
		}
		if ( 'related-stories' === $slug && false === strpos( $block_content, 'tz-related-stories' ) ) {
			return '';
		}
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-hero' ) && is_front_page() && ! techzei_tt5_get_setting( 'homepage', 'show_featured_grid', true ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-topic-nav' ) && ! techzei_tt5_get_setting( 'header', 'show_topics', true ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-sidebar-latest-heading' ) && ! techzei_tt5_get_setting( 'sidebar', 'latest_stories', true ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-sidebar-latest-module' ) && ( ! techzei_tt5_get_setting( 'sidebar', 'latest_stories', true ) || false === strpos( $block_content, 'tz-latest-stories' ) ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-sidebar-reviews' ) && ( ! techzei_tt5_get_setting( 'sidebar', 'reviews', true ) || false === strpos( $block_content, 'tz-latest-reviews' ) ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-sidebar-newsletter-slot' ) && ! techzei_tt5_get_setting( 'sidebar', 'newsletter_slot', false ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-breadcrumbs-part' ) && ( ! techzei_tt5_get_setting( 'articles', 'breadcrumbs', true ) || ( ! is_singular( 'post' ) && ! is_archive() ) ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-reading-progress-wrapper' ) && ! techzei_tt5_get_setting( 'articles', 'reading_progress', true ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-article-toc-part' ) && ( ! function_exists( 'techzei_tt5_should_show_article_toc' ) || ! techzei_tt5_should_show_article_toc( get_the_ID() ) ) ) {
		return '';
	}

	/*
	 * Saved Site Editor sidebar parts can predate the shipped theme part. Add
	 * the sidebar TOC as a wrapper in that case, without replacing the saved
	 * template or duplicating a newer sidebar TOC part.
	 */
	if ( techzei_tt5_has_class_token( $class_name, 'tz-article-sidebar' ) && is_singular( 'post' ) && function_exists( 'techzei_tt5_should_show_article_toc' ) && techzei_tt5_should_show_article_toc( get_the_ID() ) && false === strpos( $block_content, 'tz-article-toc-sidebar-part' ) && function_exists( 'do_shortcode' ) ) {
		$toc = do_shortcode( '[techzei_article_toc expanded="1"]' );
		if ( '' !== trim( $toc ) ) {
			$block_content = '<div class="wp-block-group tz-article-toc-sidebar-part">' . $toc . '</div>' . $block_content;
		}
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-mobile-share-dock-part' ) && ( ! is_singular( 'post' ) || ! techzei_tt5_get_setting( 'articles', 'mobile_share_dock', true ) || ! techzei_tt5_get_setting( 'articles', 'share_links', true ) || ! function_exists( 'techzei_tt5_has_enabled_share_destinations' ) || ! techzei_tt5_has_enabled_share_destinations() ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-search-controls' ) && ! techzei_tt5_get_setting( 'header', 'show_search', true ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-updated-label' ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-hide-updated-date' ) ) {
		return '';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-trending' ) ) {
		$mode   = techzei_tt5_get_setting( 'homepage', 'headline_mode', 'marquee' );
		$source = techzei_tt5_get_setting( 'homepage', 'headline_source', 'latest' );
		if ( 'hidden' === $mode ) {
			return '';
		}
		if ( 'category' === $source ) {
			$category = absint( techzei_tt5_get_setting( 'homepage', 'headline_category', 0 ) );
			$term = $category ? get_term( $category, 'category' ) : false;
			if ( ! $term || is_wp_error( $term ) ) {
				return '';
			}
		}
		if ( empty( techzei_tt5_homepage_ticker_posts() ) ) {
			return '';
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$tags = new WP_HTML_Tag_Processor( $block_content );
			if ( $tags->next_tag( array( 'tag_name' => 'DIV', 'class_name' => 'tz-trending' ) ) ) {
				$tags->set_attribute( 'data-tz-ticker', 'true' );
				$tags->set_attribute( 'data-tz-ticker-mode', $mode );
				$tags->set_attribute( 'data-tz-ticker-speed', techzei_tt5_get_setting( 'homepage', 'marquee_speed', 'slow' ) );
			}
			$block_content = $tags->get_updated_html();
		}
	}

	return $block_content;
}
add_filter( 'render_block', 'techzei_tt5_render_block_settings', 10, 2 );

/**
 * Test whether a block class list contains one exact class token.
 *
 * @param string $class_name Class list.
 * @param string $needle     Class to find.
 * @return bool
 */
function techzei_tt5_has_class_token( $class_name, $needle ) {
	$tokens = preg_split( '/\s+/', trim( (string) $class_name ) );
	return in_array( $needle, $tokens, true );
}

/**
 * Classify a featured-image block by its rendered component.
 *
 * A crop name alone is not enough to infer priority: editors can select the
 * same crop in more than one component. The templates' role classes and the
 * current request determine the intended layout instead.
 *
 * @param array $block Parsed block data.
 * @return string
 */
function techzei_tt5_featured_image_role( $block ) {
	$attrs      = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class_name = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$size_slug  = isset( $attrs['sizeSlug'] ) ? sanitize_key( $attrs['sizeSlug'] ) : '';

	if ( is_singular( 'post' ) && techzei_tt5_has_class_token( $class_name, 'tz-feature-image' ) ) {
		return 'article-hero';
	}

	if ( is_front_page() && 'techzei-hero' === $size_slug ) {
		return 'homepage-lead';
	}

	if ( is_front_page() && techzei_tt5_has_class_token( $class_name, 'tz-home-sidebar-thumb' ) ) {
		return 'homepage-sidebar';
	}

	if ( 'techzei-tile' === $size_slug || techzei_tt5_has_class_token( $class_name, 'tz-feature-card-small' ) ) {
		return 'homepage-tile';
	}

	if ( techzei_tt5_has_class_token( $class_name, 'tz-author-feed-image' ) && is_author() ) {
		return 'author-list-card';
	}

	if ( 'techzei-feed' === $size_slug || techzei_tt5_has_class_token( $class_name, 'tz-feed-card' ) ) {
		return 'list-card';
	}

	if ( 'techzei-hero' === $size_slug || techzei_tt5_has_class_token( $class_name, 'tz-feature-image' ) ) {
		return 'hero';
	}

	return 'unknown';
}

/**
 * Return the responsive width hint for a known image component.
 *
 * @param string $role Image role.
 * @return string
 */
function techzei_tt5_image_sizes_for_role( $role ) {
	$sizes = array(
		'article-hero'   => '(max-width: 900px) 100vw, 1220px',
		'homepage-lead'   => '(max-width: 900px) 100vw, 708px',
		'homepage-sidebar' => '(max-width: 600px) 92px, (max-width: 900px) 112px, 104px',
		'homepage-tile'  => '(max-width: 900px) 50vw, 255px',
		'list-card'      => '(max-width: 600px) 108px, 240px',
		'author-list-card' => '(max-width: 600px) 96px, 155px',
		'hero'           => '(max-width: 900px) 100vw, 1220px',
	);

	return isset( $sizes[ $role ] ) ? $sizes[ $role ] : '';
}

/**
 * Update the first image in rendered markup without regex-rewriting HTML.
 *
 * The theme requires WordPress 6.7+, where WP_HTML_Tag_Processor is present.
 * Keeping the no-processor branch unchanged is safer than trying to parse
 * arbitrary HTML with a replacement expression on unsupported installations.
 *
 * @param string $html       Rendered image markup.
 * @param string $role       Image role.
 * @param string $sizes      Responsive sizes value.
 * @param string $fallback_alt Optional fallback alt text.
 * @return string
 */
function techzei_tt5_process_image_html( $html, $role = 'unknown', $sizes = '', $fallback_alt = '' ) {
	if ( false === stripos( $html, '<img' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}

	$tags = new WP_HTML_Tag_Processor( $html );
	if ( ! $tags->next_tag( 'IMG' ) ) {
		return $html;
	}

	$promotion_roles = array( 'article-hero', 'homepage-lead' );
	$is_promotion   = in_array( $role, $promotion_roles, true );
	$promoted       = false;

	if ( $is_promotion ) {
		global $techzei_tt5_promoted_image;
		if ( empty( $techzei_tt5_promoted_image ) ) {
			$techzei_tt5_promoted_image = true;
			$promoted                    = true;
		}
	}

	if ( $sizes ) {
		$tags->set_attribute( 'sizes', $sizes );
	}

	if ( $promoted ) {
		$tags->set_attribute( 'loading', 'eager' );
		$tags->set_attribute( 'fetchpriority', 'high' );
	} elseif ( in_array( $role, array( 'homepage-tile', 'list-card', 'author-list-card' ), true ) ) {
		// The 4 featured-grid tiles beside the hero image are above the fold on
		// desktop, where .tz-hero lays the hero and tile grid out side by side —
		// but below 900px (see the .tz-hero flex-direction: column rule in
		// style.css) the hero stacks above the tile grid instead, and the hero
		// card alone is tall enough on a phone viewport to push most or all of
		// these tiles below the fold. Eager-loading them unconditionally (as an
		// earlier version of this function did) competes for bandwidth with the
		// one real LCP candidate, the hero image, for tiles the visitor on that
		// viewport hasn't scrolled to yet — the opposite of the intended fix.
		//
		// Lazy stays correct here rather than trying to special-case eager for
		// a device class PHP can't reliably know at render time: native
		// loading="lazy" uses a distance-from-viewport threshold rather than a
		// strict viewport check, so on desktop these still fetch promptly with
		// minimal visible delay, while on mobile they're correctly deferred.
		$tags->set_attribute( 'loading', 'lazy' );
		$tags->remove_attribute( 'fetchpriority' );
	}

	if ( 'lazy' === strtolower( (string) $tags->get_attribute( 'loading' ) ) ) {
		// Core or a plugin may have supplied both attributes. Never retain the
		// invalid lazy/high combination, regardless of who added it.
		$tags->remove_attribute( 'fetchpriority' );
	}

	$current_alt = $tags->get_attribute( 'alt' );
	if ( ( null === $current_alt || '' === trim( (string) $current_alt ) ) && $fallback_alt ) {
		$tags->set_attribute(
			'alt',
			wp_specialchars_decode( wp_strip_all_tags( $fallback_alt ), ENT_QUOTES )
		);
	}

	return $tags->get_updated_html();
}

/**
 * Resolve the featured-image fallback alt text for the current post.
 *
 * @return string
 */
function techzei_tt5_featured_image_fallback_alt() {
	$post_id        = get_the_ID();
	$thumbnail_id   = $post_id ? get_post_thumbnail_id( $post_id ) : 0;
	$attachment_alt = $thumbnail_id ? get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) : '';
	$fallback       = $attachment_alt ? $attachment_alt : ( $post_id ? get_the_title( $post_id ) : '' );

	return wp_specialchars_decode( wp_strip_all_tags( (string) $fallback ), ENT_QUOTES );
}

/**
 * Consolidated featured-image renderer.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block data.
 * @return string
 */
function techzei_tt5_process_featured_image( $block_content, $block ) {
	$role = techzei_tt5_featured_image_role( $block );
	return techzei_tt5_process_image_html(
		$block_content,
		$role,
		techzei_tt5_image_sizes_for_role( $role ),
		techzei_tt5_featured_image_fallback_alt()
	);
}
add_filter( 'render_block_core/post-featured-image', 'techzei_tt5_process_featured_image', 10, 2 );

/**
 * Backwards-compatible entry points retained for integrations that called the
 * former split handlers directly. Rendering uses the consolidated filter.
 */
function techzei_tt5_prioritize_article_hero( $block_content, $block ) {
	return techzei_tt5_process_featured_image( $block_content, $block );
}

function techzei_tt5_ensure_featured_image_alt( $block_content, $block ) {
	return techzei_tt5_process_featured_image( $block_content, $block );
}

function techzei_tt5_optimize_card_images( $block_content, $block ) {
	return techzei_tt5_process_featured_image( $block_content, $block );
}

// The historical split callbacks remain callable for integrations, but only
// the consolidated processor is registered so each image is parsed once.

/**
 * Identify posts authored under the former Valenti system without changing
 * their content. Sites can override this decision with the theme filter.
 *
 * @param WP_Post $post Post being inspected.
 * @return bool
 */
function techzei_tt5_is_legacy_post( $post ) {
	if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
		return false;
	}

	$legacy_shortcodes = array( 'column', 'alert', 'button', 'pullquote', 'hr', 'attention' );
	$has_legacy_markup = false;
	foreach ( $legacy_shortcodes as $shortcode ) {
		if ( has_shortcode( $post->post_content, $shortcode ) ) {
			$has_legacy_markup = true;
			break;
		}
	}

	$is_pre_relaunch = strtotime( $post->post_date_gmt ) < strtotime( '2024-01-01 00:00:00' );

	return (bool) apply_filters( 'techzei_tt5_is_legacy_post', $has_legacy_markup || $is_pre_relaunch, $post );
}

/** Add an intentional layout class to each individual post. */
function techzei_tt5_post_layout_class( $classes ) {
	if ( function_exists( 'techzei_tt5_get_setting' ) ) {
		if ( ! techzei_tt5_get_setting( 'header', 'sticky_desktop', true ) ) {
			$classes[] = 'tz-sticky-desktop-off';
		}
		if ( ! techzei_tt5_get_setting( 'header', 'sticky_mobile', true ) ) {
			$classes[] = 'tz-sticky-mobile-off';
		}
		if ( ! techzei_tt5_get_setting( 'sidebar', 'sticky_modules', true ) ) {
			$classes[] = 'tz-sticky-sidebar-modules-off';
		}
	}

	if ( ! is_singular( 'post' ) ) {
		return $classes;
	}

	$legacy_enabled = ! function_exists( 'techzei_tt5_get_setting' ) || techzei_tt5_get_setting( 'articles', 'automatic_legacy', true );
	$classes[]       = $legacy_enabled && techzei_tt5_is_legacy_post( get_post() ) ? 'tz-legacy-post' : 'tz-current-post';

	$selected_template = get_page_template_slug( get_queried_object_id() );
	if ( ! $selected_template || 'default' === $selected_template ) {
		$default_layout = function_exists( 'techzei_tt5_get_setting' ) ? techzei_tt5_get_setting( 'articles', 'default_layout', 'sidebar' ) : 'sidebar';
		if ( 'no-sidebar' === $default_layout ) {
			$classes[] = 'tz-default-no-sidebar';
		}
	}

	return $classes;
}
add_filter( 'body_class', 'techzei_tt5_post_layout_class' );
