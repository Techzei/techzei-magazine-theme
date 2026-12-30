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
	if ( ! techzei_tt5_home_v2_active() || 1 !== techzei_tt5_home_v2_page() ) { return; }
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
function techzei_tt5_home_v2_ids( $limit, $exclude, $slugs = array(), $preferred = array(), $image_only = false, $required_slug = '', $fresh = false ) {
	$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $limit, 'fields' => 'ids', 'post__not_in' => $exclude, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'no_found_rows' => true );
	if ( $slugs ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'category', 'field' => 'slug', 'terms' => $slugs, 'include_children' => false ) );
	}
	if ( $required_slug ) {
		$args['tax_query'][] = array( 'taxonomy' => 'category', 'field' => 'slug', 'terms' => array( $required_slug ), 'include_children' => false );
		$args['tax_query']['relation'] = 'AND';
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
	if ( ! $fresh || ! function_exists( 'techzei_tt5_home_v2_is_fresh' ) ) {
		return array_map( 'absint', get_posts( $args ) );
	}
	// The freshness helper adds its scoped SQL predicate before LIMIT.
	$args['techzei_home_fresh'] = true;
	$args['suppress_filters'] = false;
	return array_values( array_filter( array_map( 'absint', get_posts( $args ) ), 'techzei_tt5_home_v2_is_fresh' ) );
}

/** Homepage lead flag in the post editor. If several are set, newest wins. */
function techzei_tt5_home_v2_lead_control( $post ) {
	if ( ! $post || 'post' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) { return; }
	wp_nonce_field( 'techzei_home_lead_' . $post->ID, 'techzei_home_lead_nonce' );
	?>
	<p><label><input type="checkbox" name="techzei_home_lead" value="1" <?php checked( '1', get_post_meta( $post->ID, '_techzei_home_lead', true ) ); ?>> <?php esc_html_e( 'Select for homepage lead', 'techzei-magazine-theme' ); ?></label></p>
	<?php
}
function techzei_tt5_home_v2_lead_metabox() {
	add_meta_box( 'techzei-home-lead', __( 'Homepage', 'techzei-magazine-theme' ), 'techzei_tt5_home_v2_lead_control', 'post', 'side' );
}
add_action( 'add_meta_boxes_post', 'techzei_tt5_home_v2_lead_metabox' );

function techzei_tt5_home_v2_save_lead( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ||
		! isset( $_POST['techzei_home_lead_nonce'] ) || ! is_string( $_POST['techzei_home_lead_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['techzei_home_lead_nonce'] ) ), 'techzei_home_lead_' . $post_id ) ) { return; }
	if ( isset( $_POST['techzei_home_lead'] ) && '1' === $_POST['techzei_home_lead'] ) {
		update_post_meta( $post_id, '_techzei_home_lead', '1' );
	} else {
		delete_post_meta( $post_id, '_techzei_home_lead' );
	}
}
add_action( 'save_post_post', 'techzei_tt5_home_v2_save_lead' );

/** Use the same eligibility and exclusion rules as every other homepage slot. */
function techzei_tt5_home_v2_lead_ids() {
	$preferred = (array) apply_filters( 'techzei_tt5_home_v2_lead_ids', array() );
	$lead = $preferred ? techzei_tt5_home_v2_ids( 1, array(), array(), $preferred, true ) : array();
	if ( $lead ) { return $lead; }
	$selected = get_posts( array(
		'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true, 'no_found_rows' => true,
		'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'meta_query' => array( 'relation' => 'AND',
			array( 'key' => '_techzei_home_lead', 'value' => '1' ),
			array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
		),
	) );
	if ( $selected ) { return array_map( 'absint', $selected ); }
	$lead = techzei_tt5_home_v2_ids( 1, array(), array(), array(), true );
	return $lead ? $lead : techzei_tt5_home_v2_ids( 1, array() );
}

/** Allocate sections once per request, independently of the More Stories page. */
function techzei_tt5_home_v2_sections() {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}
	$lead = techzei_tt5_home_v2_lead_ids();
	$used = $lead;
	$review_ids = techzei_tt5_home_v2_latest_reviews( $used );
	$used = array_merge( $used, $review_ids );
	$take = static function ( $limit, $slugs = array(), $preferred = array(), $image = false, $required_slug = '', $fresh = false ) use ( &$used ) {
		$ids = techzei_tt5_home_v2_ids( $limit, $used, $slugs, $preferred, $image, $required_slug, $fresh );
		$used = array_values( array_unique( array_merge( $used, $ids ) ) );
		return $ids;
	};
	$mini = $take( 3 );
	// Allow a fuller editorial rail without duplicating stories in other sections.
	$read_limit = max( 1, min( 12, (int) apply_filters( 'techzei_tt5_home_v2_picks_count', 8 ) ) );
	$popular = (array) apply_filters( 'techzei_tt5_home_v2_most_read_ids', array() );
	$read = $popular ? $take( $read_limit, array(), $popular ) : array();
	$read_label = __( 'Most read', 'techzei-magazine-theme' );
	$sticky = array_values( (array) get_option( 'sticky_posts', array() ) );
	if ( ! $read && $sticky ) {
		$read = $take( $read_limit, array(), $sticky );
		if ( $read ) { $read_label = __( 'Editor’s picks', 'techzei-magazine-theme' ); }
	}
	if ( ! $read ) {
		$read = $take( $read_limit );
		$read_label = __( 'More stories', 'techzei-magazine-theme' );
	}
	$guides = $take( 3, array( 'buying-guides' ), array(), false, '', true );
	// The Phones archive includes relevant launches without an India tag.
	$phones = $take( 6, array( 'phones' ), array(), false, '', true );
	$reviews = $take( 5, array( 'review', 'reviews' ), array(), false, '', true );
	$tech = $take( 8, array( 'ai', 'computing', 'how-to' ), array(), false, '', true );
	// Keep the text row useful when there are not three freshly checked guides.
	// Allocate only after the named sections so their category slots take priority.
	$highlights = count( $guides ) < 3 ? $take( 3 - count( $guides ), array(), array(), false, '', true ) : array();
	$sections = compact( 'lead', 'review_ids', 'mini', 'read', 'read_label', 'guides', 'highlights', 'phones', 'reviews', 'tech', 'used' );
	return $sections;
}

/** Latest published reviews, not buying guides or sticky posts. */
function techzei_tt5_home_v2_latest_reviews( $exclude ) {
	if ( ! techzei_tt5_get_editorial_setting( 'sidebar.reviews', true ) ) {
		return array();
	}
	$category = absint( techzei_tt5_get_editorial_setting( 'sidebar.review_category', 0 ) );
	$max_days = techzei_tt5_latest_review_max_age_days();
	$args = array(
		'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => 4, 'fields' => 'ids', 'post__not_in' => $exclude,
		'ignore_sticky_posts' => true, 'no_found_rows' => true,
		'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'date_query' => array( array( 'after' => gmdate( 'Y-m-d', time() - $max_days * DAY_IN_SECONDS ), 'inclusive' => true ) ),
		'tax_query' => array( array( 'taxonomy' => 'category', 'field' => $category ? 'term_id' : 'slug', 'terms' => $category ? array( $category ) : array( 'review', 'reviews' ), 'include_children' => false ) ),
	);
	if ( function_exists( 'techzei_tt5_home_v2_is_fresh' ) ) {
		$args['techzei_home_fresh'] = true;
		$args['suppress_filters'] = false;
		return array_values( array_filter( array_map( 'absint', get_posts( $args ) ), 'techzei_tt5_home_v2_is_fresh' ) );
	}
	return array_map( 'absint', get_posts( $args ) );
}

/** Use the shared responsive card renderer, but never serve an original as a thumbnail. */
function techzei_tt5_home_v2_sidebar_review_card( $id ) {
	$guard = static function ( $html, $post_id, $thumbnail_id, $size ) {
		$src = wp_get_attachment_image_src( $thumbnail_id, $size );
		return $src && ! empty( $src[3] ) ? $html : '';
	};
	add_filter( 'post_thumbnail_html', $guard, 10, 4 );
	try {
		$html = techzei_tt5_render_editorial_card( array( 'postId' => $id, 'variant' => 'mini', 'score' => apply_filters( 'techzei_tt5_home_v2_review_score', null, $id ) ), (object) array( 'context' => array() ) );
		return techzei_tt5_home_v2_card_checked_label( $html, $id );
	} finally {
		remove_filter( 'post_thumbnail_html', $guard, 10 );
	}
}

/** Render homepage-only discovery modules. Scores are supplied by the existing integration. */
function techzei_tt5_home_v2_sidebar( $sections ) {
	$ad = techzei_tt5_ad_slot( 'home_sidebar' );
	if ( ! $ad && empty( $sections['review_ids'] ) && ! techzei_tt5_get_editorial_setting( 'sidebar.follow_techzei', true ) && ! techzei_tt5_get_editorial_setting( 'sidebar.newsletter_slot', false ) ) {
		return;
	}
	?>
	<aside class="tz-v2-sidebar" aria-label="<?php esc_attr_e( 'Homepage discovery', 'techzei-magazine-theme' ); ?>">
		<div class="tz-v2-sidebar-inner">
		<?php if ( $sections['review_ids'] ) : ?>
		<section class="tz-v2-sidebar-module"><h2><?php esc_html_e( 'Latest reviews', 'techzei-magazine-theme' ); ?></h2><ul class="tz-v2-sidebar-list tz-v2-review-list">
			<?php foreach ( $sections['review_ids'] as $id ) : ?>
			<li><?php echo techzei_tt5_home_v2_sidebar_review_card( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php endforeach; ?>
		</ul></section>
		<?php endif; ?>
		<?php if ( techzei_tt5_get_editorial_setting( 'sidebar.follow_techzei', true ) ) : ?>
		<section class="tz-v2-sidebar-module"><h2><?php esc_html_e( 'Follow Techzei', 'techzei-magazine-theme' ); ?></h2><ul class="tz-v2-sidebar-list">
			<li><a href="<?php echo esc_url( home_url( '/feed/' ) ); ?>">RSS</a></li>
			<li><a href="https://twitter.com/techzei">X / Twitter</a></li>
			<li><a href="https://www.youtube.com/@techzei">YouTube</a></li>
		</ul></section>
		<?php endif; ?>
		<?php if ( techzei_tt5_get_editorial_setting( 'sidebar.newsletter_slot', false ) ) {
			echo do_blocks( '<!-- wp:template-part {"slug":"newsletter-cta"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} ?>
		<?php echo $ad; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-owned ad markup. ?>
		</div>
	</aside>
	<?php
}

/** Ranked discovery stays in the mosaic; fallback labels never imply analytics. */
function techzei_tt5_home_v2_read_list( $sections ) {
	if ( ! $sections['read'] ) { return; }
	?>
	<aside class="tz-v2-most-read" aria-labelledby="tz-v2-read-heading">
		<h2 id="tz-v2-read-heading"><?php echo esc_html( $sections['read_label'] ); ?></h2>
		<ol role="list"><?php foreach ( $sections['read'] as $id ) : ?>
			<li><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php
				$thumbnail_id = get_post_thumbnail_id( $id );
				$metadata = $thumbnail_id ? wp_get_attachment_metadata( $thumbnail_id ) : array();
				$size = ! empty( $metadata['sizes']['techzei-card-360'] ) ? 'techzei-card-360' : 'thumbnail';
				// A missing intermediate size makes WordPress return the original.
				// Do not download a full-size original for a 44px rail thumbnail.
				$src = $thumbnail_id ? wp_get_attachment_image_src( $thumbnail_id, $size ) : false;
				if ( $src && ! empty( $src[3] ) ) {
					echo get_the_post_thumbnail( $id, $size, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '44px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			?><span><?php echo esc_html( get_the_title( $id ) ); ?></span></a></li>
		<?php endforeach; ?></ol>
	</aside>
	<?php
}

function techzei_tt5_home_v2_card( $id, $variant ) {
	$attributes = array( 'postId' => $id, 'variant' => $variant );
	if ( 'hero' === $variant ) { $attributes['imageSizes'] = techzei_tt5_home_v2_hero_sizes(); }
	if ( 'mini' === $variant ) {
		$attributes['imageSizes'] = '(max-width: 767px) 96px, (max-width: 1023px) 28vw, 220px';
		$attributes['imageLoading'] = 'eager';
	}
	if ( 'horizontal' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 36vw, (max-width: 1023px) 18vw, 220px'; }
	if ( 'vertical' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 33vw'; }
	if ( 'portrait' === $variant ) { $attributes['imageSizes'] = '(max-width: 767px) 100vw, (max-width: 1023px) 50vw, 220px'; }
	if ( 'portrait' === $variant ) {
		$attributes['score'] = apply_filters( 'techzei_tt5_home_v2_review_score', null, $id );
		$attributes['readingTime'] = true;
	}
	$html = techzei_tt5_render_editorial_card( $attributes, (object) array( 'context' => array() ) );
	return techzei_tt5_home_v2_card_checked_label( $html, $id );
}

/** Add an explicit check label only when the freshness helper supplies one. */
function techzei_tt5_home_v2_card_checked_label( $html, $id ) {
	if ( function_exists( 'techzei_tt5_home_v2_checked_label' ) ) {
		$label = techzei_tt5_home_v2_checked_label( $id );
		if ( $label && false !== strpos( $html, '</h3>' ) ) {
			$pos = strpos( $html, '</h3>' ) + strlen( '</h3>' );
			$html = substr_replace( $html, '<p class="tz-v2-checked">' . esc_html( $label ) . '</p>', $pos, 0 );
		}
	}
	return $html;
}

/** Original decorative line icons; labels remain the accessible link names. */
function techzei_tt5_home_v2_topic_icon( $slug ) {
	$paths = array(
		'phones' => '<rect x="12" y="3" width="16" height="34" rx="3"/><path d="M17 7h6M18 33h4"/>',
		'apple' => '<rect x="3" y="8" width="26" height="20" rx="2"/><path d="M1 31h24M12 25h8"/><rect x="27" y="17" width="10" height="20" rx="2"/><path d="M31 34h2"/>',
		'android' => '<path d="M9 18a11 11 0 0 1 22 0H9Zm3-8L9 6m19 4 3-4M9 21h22v9a3 3 0 0 1-3 3H12a3 3 0 0 1-3-3v-9ZM14 33v4m12-4v4M5 21v8m30-8v8"/><path d="M15 15h.1m10 0h.1"/>',
		'reviews' => '<rect x="7" y="5" width="26" height="32" rx="3"/><path d="m20 12 2.3 5 5.5.6-4 3.8 1.1 5.4-4.9-2.7-4.9 2.7 1.1-5.4-4-3.8 5.5-.6L20 12ZM14 32h12"/>',
		'how-to' => '<path d="M7 9h17M7 20h10M7 31h10M3 9h.1M3 20h.1M3 31h.1"/><path d="m22 28 9-9a6 6 0 0 1 7-8l-4 4 2 2 4-4a6 6 0 0 1-8 8l-9 9a2 2 0 0 1-1-2Z"/>',
		'buying-guides' => '<path d="M5 15h32l-3 20H8L5 15ZM13 15V9a7 7 0 0 1 14 0v6"/><path d="m16 24 3 3 7-7"/>',
		'ai' => '<rect x="10" y="10" width="22" height="22" rx="4"/><path d="M16 4v6m10-6v6M16 32v6m10-6v6M4 16h6m-6 10h6m22-10h6m-6 10h6M16 25l4-9 4 9m-7-3h6m4-6v9"/>',
		'computing' => '<rect x="6" y="5" width="30" height="23" rx="2"/><path d="M21 28v6m-9 3h18M10 24h22"/>',
		'news' => '<rect x="5" y="7" width="32" height="28" rx="3"/><path d="M10 13h22M10 19h10v9H10zM24 19h8m-8 5h8m-8 5h8"/>',
		'india' => '<circle cx="21" cy="21" r="15"/><path d="M6 21h30M21 6c-9 8-9 22 0 30 9-8 9-22 0-30Z"/>',
		'other' => '<path d="M6 11h30v22H6zM6 11l15 12 15-12M6 33l11-10m19 10L25 23"/>',
	);
	if ( ! isset( $paths[ $slug ] ) ) { return ''; }
	return '<svg class="tz-topic-line-icon" viewBox="0 0 42 42" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $slug ] . '</svg>';
}

function techzei_tt5_home_v2_topic( $slug ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( ! $term && 'reviews' === $slug ) { $term = get_term_by( 'slug', 'review', 'category' ); }
	if ( ! $term ) { return ''; }
	$url = get_term_link( $term );
	if ( is_wp_error( $url ) ) { return ''; }
	// Count the same public, unlocked posts that the homepage can surface.
	$count_query = new WP_Query( array(
		'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
		'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true,
		'tax_query' => array( array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => array( $term->term_id ), 'include_children' => false ) ),
	) );
	$count = (int) $count_query->found_posts;
	$descriptions = array(
		'phones' => __( 'Smartphones, launches and buying advice.', 'techzei-magazine-theme' ),
		'apple' => __( 'iPhone, Mac and the Apple ecosystem.', 'techzei-magazine-theme' ),
		'android' => __( 'Android devices, updates and apps.', 'techzei-magazine-theme' ),
		'reviews' => __( 'Hands-on verdicts on the latest devices.', 'techzei-magazine-theme' ),
		'how-to' => __( 'Practical tips and step-by-step guides.', 'techzei-magazine-theme' ),
	);
	return sprintf( '<article class="tz-ds-card tz-ds-card--topic tz-category--%1$s"><a href="%2$s"><span class="tz-topic-heading"><span class="tz-ds-title">%3$s</span>%6$s</span><span class="tz-ds-description">%4$s</span><span class="tz-ds-meta">%5$s</span></a></article>',
		esc_attr( $slug ), esc_url( $url ), esc_html( $term->name ), esc_html( $descriptions[ $slug ] ?? '' ),
		esc_html( sprintf( _n( '%s article', '%s articles', $count, 'techzei-magazine-theme' ), number_format_i18n( $count ) ) ),
		techzei_tt5_home_v2_topic_icon( $slug ) );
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
