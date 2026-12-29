<?php
/** Homepage redesign, with an administrator preview and a rollback filter. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function techzei_tt5_home_v2_preview() {
	return is_front_page() && isset( $_GET['tz_home_preview'] ) && is_string( $_GET['tz_home_preview'] ) && '1' === wp_unslash( $_GET['tz_home_preview'] ) && current_user_can( 'manage_options' );
}

function techzei_tt5_home_v2_active() {
	return is_front_page() && ( techzei_tt5_home_v2_preview() || apply_filters( 'techzei_tt5_home_v2_enabled', true ) );
}

function techzei_tt5_home_v2_preview_headers() {
	if ( techzei_tt5_home_v2_preview() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
}
add_action( 'template_redirect', 'techzei_tt5_home_v2_preview_headers', 0 );

function techzei_tt5_home_v2_template( $template ) {
	return techzei_tt5_home_v2_active() ? get_theme_file_path( 'templates/home-redesign-preview.php' ) : $template;
}
add_filter( 'template_include', 'techzei_tt5_home_v2_template', 99 );

function techzei_tt5_home_v2_assets() {
	if ( ! techzei_tt5_home_v2_active() ) {
		return;
	}
	foreach ( array( 'design-system', 'home-redesign' ) as $asset ) {
		$path = 'assets/css/' . $asset . '.css';
		wp_enqueue_style( 'techzei-' . $asset, get_theme_file_uri( $path ), array( 'techzei-magazine-theme' ), (string) filemtime( get_theme_file_path( $path ) ) );
	}
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_home_v2_assets', 20 );

function techzei_tt5_home_v2_hero_sizes() {
	return '(max-width: 767px) calc(100vw - 32px), (max-width: 1023px) 66vw, 630px';
}

function techzei_tt5_home_v2_preload() {
	if ( ! techzei_tt5_home_v2_active() ) { return; }
	$sections = techzei_tt5_home_v2_sections();
	$id = $sections['lead'] ? get_post_thumbnail_id( $sections['lead'][0] ) : 0;
	$src = $id ? wp_get_attachment_image_src( $id, 'techzei-hero' ) : false;
	if ( ! $src ) { return; }
	$srcset = wp_get_attachment_image_srcset( $id, 'techzei-hero' );
	echo '<link rel="preload" as="image" href="' . esc_url( $src[0] ) . '"';
	if ( $srcset ) { echo ' imagesrcset="' . esc_attr( $srcset ) . '" imagesizes="' . esc_attr( techzei_tt5_home_v2_hero_sizes() ) . '"'; }
	echo ' fetchpriority="high">' . "\n";
}
add_action( 'wp_head', 'techzei_tt5_home_v2_preload', 2 );

function techzei_tt5_home_v2_admin_bar( $bar ) {
	if ( is_front_page() && current_user_can( 'manage_options' ) && ! apply_filters( 'techzei_tt5_home_v2_enabled', true ) ) {
		$bar->add_node( array( 'id' => 'tz-home-preview', 'title' => techzei_tt5_home_v2_preview() ? __( 'Current homepage', 'techzei-magazine-theme' ) : __( 'Preview homepage redesign', 'techzei-magazine-theme' ), 'href' => techzei_tt5_home_v2_preview() ? home_url( '/' ) : add_query_arg( 'tz_home_preview', '1', home_url( '/' ) ) ) );
	}
}
add_action( 'admin_bar_menu', 'techzei_tt5_home_v2_admin_bar', 90 );

/** Fetch a bounded, deterministic set, excluding all previously allocated cards. */
function techzei_tt5_home_v2_ids( $limit, $exclude, $slugs = array(), $preferred = array(), $image_only = false ) {
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $limit, 'fields' => 'ids', 'post__not_in' => $exclude, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true );
	if ( $slugs ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'category', 'field' => 'slug', 'terms' => $slugs, 'include_children' => false ) );
	}
	if ( $image_only ) {
		$args['meta_query'] = array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) );
	}
	if ( $preferred ) {
		$args['post__in'] = array_values( array_diff( array_unique( array_map( 'absint', (array) $preferred ) ), $exclude, array( 0 ) ) );
		if ( ! $args['post__in'] ) {
			return array();
		}
		$args['orderby'] = 'post__in';
	}
	return array_map( 'absint', get_posts( $args ) );
}

/** Allocate sections once per request, independently of the More Stories page. */
function techzei_tt5_home_v2_sections() {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}
	$used = array();
	$take = static function ( $limit, $slugs = array(), $preferred = array(), $image = false ) use ( &$used ) {
		$ids = techzei_tt5_home_v2_ids( $limit, $used, $slugs, $preferred, $image );
		$used = array_values( array_unique( array_merge( $used, $ids ) ) );
		return $ids;
	};
	$sticky = (array) get_option( 'sticky_posts', array() );
	// Sticky posts can remain pinned for months. Use the latest image story by
	// default; an explicit editorial filter can still nominate a lead.
	$lead = $take( 1, array(), (array) apply_filters( 'techzei_tt5_home_v2_lead_ids', array() ), true );
	if ( ! $lead ) {
		$lead = $take( 1, array(), array(), true );
	}
	if ( ! $lead ) {
		$lead = $take( 1 );
	}
	$mini = $take( 3 );
	$popular = (array) apply_filters( 'techzei_tt5_home_v2_most_read_ids', array() );
	$read = $popular ? $take( 5, array(), $popular ) : array();
	$read_label = __( 'Most read', 'techzei-magazine-theme' );
	if ( ! $read ) {
		$read = $sticky ? $take( 5, array(), $sticky ) : array();
		$read_label = __( 'Editor’s picks', 'techzei-magazine-theme' );
	}
	if ( ! $read ) {
		$read = $take( 5 );
		$read_label = __( 'More stories', 'techzei-magazine-theme' );
	}
	$guides = $take( 3, array( 'buying-guides' ) );
	$phones = $take( 6, array( 'phones' ) );
	$reviews = $take( 5, array( 'review', 'reviews', 'buying-guides' ) );
	$tech = $take( 8, array( 'ai', 'computing', 'how-to' ) );
	$sections = compact( 'lead', 'mini', 'read', 'read_label', 'guides', 'phones', 'reviews', 'tech', 'used' );
	return $sections;
}

function techzei_tt5_home_v2_card( $id, $variant ) {
	$attributes = array( 'postId' => $id, 'variant' => $variant );
	if ( 'hero' === $variant ) { $attributes['imageSizes'] = techzei_tt5_home_v2_hero_sizes(); }
	if ( 'mini' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 32vw, (max-width: 1023px) 12vw, 90px'; }
	if ( 'horizontal' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 36vw, (max-width: 1023px) 18vw, 220px'; }
	if ( 'portrait' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 220px'; }
	if ( 'portrait' === $variant ) {
		$attributes['score'] = apply_filters( 'techzei_tt5_home_v2_review_score', null, $id );
		$attributes['readingTime'] = true;
	}
	return techzei_tt5_render_editorial_card( $attributes, (object) array( 'context' => array() ) );
}

function techzei_tt5_home_v2_topic( $slug ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	return $term ? techzei_tt5_render_editorial_card( array( 'termId' => $term->term_id, 'variant' => 'topic' ), (object) array( 'context' => array() ) ) : '';
}

/** Render the remaining chronological feed without repeating any feature cards. */
function techzei_tt5_home_v2_more_query( $exclude, $page ) {
	return new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 12, 'paged' => max( 1, $page ), 'fields' => 'ids', 'post__not_in' => $exclude, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ) ) );
}

function techzei_tt5_home_v2_page() {
	$value = isset( $_GET['tz_home_page'] ) && is_string( $_GET['tz_home_page'] ) ? wp_unslash( $_GET['tz_home_page'] ) : '1';
	$page = filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 10000 ) ) );
	return false === $page ? 1 : $page;
}

function techzei_tt5_home_v2_page_url( $page ) {
	$url = techzei_tt5_home_v2_preview() ? add_query_arg( 'tz_home_preview', '1', home_url( '/' ) ) : home_url( '/' );
	return $page > 1 ? add_query_arg( 'tz_home_page', $page, $url ) : $url;
}
