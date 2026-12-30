<?php
/** Optional article enhancements. Require from the theme bootstrap or a site plugin. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Reserve native table geometry before deferred article styles arrive. */
function techzei_tt5_article_table_critical_geometry() {
	if ( ! is_singular( 'post' ) ) { return; }
	?>
	<style id="tz-article-table-critical">
	.tz-article-content figure.wp-block-table{margin:2rem 0;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}
	.tz-article-content figure.wp-block-table table{display:table;width:100%;max-width:100%;table-layout:auto;overflow:visible;border-collapse:collapse;font-family:var(--wp--preset--font-family--system,system-ui,sans-serif);font-size:.9375rem;line-height:1.5;overflow-wrap:normal;word-break:normal}
	.tz-article-content figure.wp-block-table :is(th,td){padding:.7rem .85rem;border:1px solid var(--tz-line);text-align:left;overflow-wrap:normal;word-break:normal}
	@media(max-width:600px){.tz-article-content figure.wp-block-table{margin:1.5rem 0}.tz-article-content figure.wp-block-table:has(tr > :nth-child(3)) table{min-width:34rem}.tz-article-content figure.wp-block-table:has(tr > :nth-child(4)) table{min-width:43rem}}
	</style>
	<?php
}
add_action( 'wp_head', 'techzei_tt5_article_table_critical_geometry', 2 );

/** Disabled unless explicitly enabled for this post or by an integration. */
function techzei_tt5_article_components_enabled( $id ) {
	return $id && is_singular( 'post' ) && (int) get_queried_object_id() === (int) $id &&
		(bool) apply_filters( 'techzei_tt5_article_components_enabled', '1' === get_post_meta( $id, '_techzei_article_components', true ), $id );
}

/** Metadata-backed components also work on articles without the enhancement opt-in. */
function techzei_tt5_article_is_current( $id ) {
	return $id && is_singular( 'post' ) && (int) get_queried_object_id() === (int) $id && ! post_password_required( $id );
}

/** Insert inside the final wrapper without rewriting the block's HTML. */
function techzei_tt5_article_components_append( $html, $addition, $closing = '</div>' ) {
	$pos = strrpos( $html, $closing );
	return false === $pos ? $html : substr_replace( $html, $addition, $pos, 0 );
}

/** Separate category pills with layout, not WordPress's default comma. */
function techzei_tt5_article_category_separator( $block ) {
	// Category labels in cards (including 404 recommendations) use layout
	// spacing too. Leave tag separators and admin rendering untouched.
	if ( ! is_admin() && 'core/post-terms' === ( $block['blockName'] ?? '' ) && 'category' === ( $block['attrs']['term'] ?? '' ) ) {
		$block['attrs']['separator'] = ' ';
	}
	return $block;
}
add_filter( 'render_block_data', 'techzei_tt5_article_category_separator' );

/** Parse an explicit list without silently dropping invalid or duplicate IDs. */
function techzei_tt5_article_editor_picks( $raw ) {
	if ( ! is_string( $raw ) ) { return null; }
	$raw = trim( $raw );
	if ( '' === $raw ) { return array(); }
	$parts = preg_split( '/[\s,]+/', $raw );
	if ( 5 !== count( $parts ) ) { return null; }
	$ids = array();
	foreach ( $parts as $part ) {
		if ( ! ctype_digit( $part ) || (int) $part < 1 ) { return null; }
		$ids[] = (int) $part;
	}
	return 5 === count( array_unique( $ids ) ) ? $ids : null;
}

function techzei_tt5_article_editor_box_register() {
	add_meta_box( 'techzei-article-reading', __( 'Article reading components', 'techzei-magazine-theme' ), 'techzei_tt5_article_editor_box', 'post', 'side' );
}
add_action( 'add_meta_boxes_post', 'techzei_tt5_article_editor_box_register' );

function techzei_tt5_article_editor_box( $post ) {
	$enabled = '1' === get_post_meta( $post->ID, '_techzei_article_components', true );
	$picks = get_post_meta( $post->ID, '_techzei_more_read_ids', true );
	wp_nonce_field( 'techzei_article_editor_' . $post->ID, 'techzei_article_editor_nonce' );
	?>
	<p><label><input type="checkbox" name="techzei_article_components" value="1" <?php checked( $enabled ); ?>> <?php esc_html_e( 'Enable copy link and source components', 'techzei-magazine-theme' ); ?></label></p>
	<p><label for="techzei-more-read-ids"><?php esc_html_e( 'More to read: five published post IDs', 'techzei-magazine-theme' ); ?></label></p>
	<input class="widefat" id="techzei-more-read-ids" name="techzei_more_read_ids" value="<?php echo esc_attr( is_array( $picks ) ? implode( ', ', array_map( 'absint', $picks ) ) : '' ); ?>">
	<p><?php esc_html_e( 'Separate IDs with commas. Leave blank to remove the inline list.', 'techzei-magazine-theme' ); ?></p>
	<?php
}

function techzei_tt5_article_editor_save( $id ) {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ||
		! isset( $_POST['techzei_article_editor_nonce'], $_POST['techzei_more_read_ids'] ) ||
		! is_string( $_POST['techzei_article_editor_nonce'] ) || ! is_string( $_POST['techzei_more_read_ids'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['techzei_article_editor_nonce'] ) ), 'techzei_article_editor_' . $id ) ) { return; }
	$ids = techzei_tt5_article_editor_picks( wp_unslash( $_POST['techzei_more_read_ids'] ) );
	if ( null !== $ids ) {
		foreach ( $ids as $pick ) {
			$post = get_post( $pick );
			if ( $pick === (int) $id || ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || $post->post_password ) { $ids = null; break; }
		}
	}
	if ( null === $ids ) {
		set_transient( 'tz_article_picks_error_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
	} elseif ( $ids ) {
		update_post_meta( $id, '_techzei_more_read_ids', $ids );
	} else {
		delete_post_meta( $id, '_techzei_more_read_ids' );
	}
	if ( isset( $_POST['techzei_article_components'] ) && '1' === $_POST['techzei_article_components'] ) { update_post_meta( $id, '_techzei_article_components', '1' ); }
	else { delete_post_meta( $id, '_techzei_article_components' ); }
}
add_action( 'save_post_post', 'techzei_tt5_article_editor_save' );
add_action( 'admin_notices', static function () {
	$key = 'tz_article_picks_error_' . get_current_user_id();
	if ( get_transient( $key ) ) {
		delete_transient( $key );
		echo '<div class="notice notice-error"><p>' . esc_html__( 'More to read was not changed. Enter five distinct published post IDs, excluding this post, or leave it blank.', 'techzei-magazine-theme' ) . '</p></div>';
	}
} );

/** A save is shown as an update only when it is over seven days later. */
function techzei_tt5_article_updated_date( $id ) {
	$published = (int) get_post_time( 'U', true, $id );
	$modified = (int) get_post_modified_time( 'U', true, $id );
	if ( ! $published || $modified - $published <= 7 * DAY_IN_SECONDS ) { return ''; }
	return '<span class="tz-article-updated">' . esc_html__( 'Updated', 'techzei-magazine-theme' ) . ' <time datetime="' . esc_attr( get_post_modified_time( DATE_W3C, true, $id ) ) . '">' . esc_html( get_post_modified_time( get_option( 'date_format' ), false, $id ) ) . '</time></span>';
}

function techzei_tt5_article_components_group( $html, $block, $instance = null ) {
	$id = get_queried_object_id();
	// Groups can also render inside Query Loops on a single-post page.
	if ( ! techzei_tt5_article_is_current( $id ) || ( isset( $instance->context['postId'] ) && (int) $instance->context['postId'] !== (int) $id ) ) { return $html; }
	$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
	if ( $id && is_singular( 'post' ) && in_array( 'tz-meta', $classes, true ) && false === strpos( $html, 'tz-article-updated' ) ) {
		$html = techzei_tt5_article_components_append( $html, techzei_tt5_article_updated_date( $id ) );
	}
	if ( $id && is_singular( 'post' ) && in_array( 'tz-meta', $classes, true ) && function_exists( 'techzei_tt5_author_profile' ) && false === strpos( $html, 'tz-article-author-role' ) ) {
		$author = (int) get_post_field( 'post_author', $id );
		$profile = $author ? techzei_tt5_author_profile( $author ) : array();
		$role = isset( $profile['role'] ) && is_string( $profile['role'] ) ? trim( $profile['role'] ) : '';
		if ( '' !== $role ) {
			$html = techzei_tt5_article_components_append( $html, '<span class="tz-article-author-role">' . esc_html( $role ) . '</span>' );
		}
	}
	if ( ! techzei_tt5_article_components_enabled( $id ) ) { return $html; }
	// A WordPress modification timestamp can reflect a routine save. Keep the
	// published date; do not imply a substantive editorial update from it.
	if ( ( in_array( 'tz-article-share-top', $classes, true ) || in_array( 'tz-article-share-rail', $classes, true ) ) && false !== strpos( $html, 'tz-share-links' ) ) {
		$html = techzei_tt5_article_components_append( $html, '<button type="button" class="tz-article-copy-link" data-copy-url="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'Copy link', 'techzei-magazine-theme' ) . '</button><span class="tz-article-copy-status" role="status" aria-live="polite"></span>' );
	}
	return $html;
}
add_filter( 'render_block_core/group', 'techzei_tt5_article_components_group', 20, 3 );

/** Keep the inline TOC available even when the normal desktop layout uses a sidebar. */
function techzei_tt5_article_components_toc( $output, $tag, $attributes ) {
	if ( 'techzei_article_toc' !== $tag || ! $output || ! techzei_tt5_article_components_enabled( get_queried_object_id() ) ) { return $output; }
	// Leave the separate expanded sidebar invocation alone.
	if ( ! empty( $attributes['expanded'] ) ) { return $output; }
	$output = str_replace( 'class="tz-article-toc"', 'class="tz-article-toc tz-article-toc--inline"', $output );
	return str_replace( '<details>', '<details open>', $output );
}
add_filter( 'do_shortcode_tag', 'techzei_tt5_article_components_toc', 20, 3 );

/** Extend the existing author box with public profile links, not account roles or emails. */
function techzei_tt5_article_components_author_links( $html, $block, $instance = null ) {
	$id = get_queried_object_id();
	$classes = preg_split( '/\s+/', $block['attrs']['className'] ?? '' );
	if ( ! techzei_tt5_article_is_current( $id ) || ( isset( $instance->context['postId'] ) && (int) $instance->context['postId'] !== (int) $id ) || ! in_array( 'tz-author-profile', $classes, true ) || ! function_exists( 'techzei_tt5_author_links' ) || ! function_exists( 'techzei_tt5_author_profile' ) || false !== strpos( $html, 'tz-author-links' ) ) { return $html; }
	$author = get_userdata( (int) get_post_field( 'post_author', $id ) );
	if ( ! $author ) { return $html; }
	$bio = get_the_author_meta( 'description', $author->ID );
	$role = techzei_tt5_author_profile( $author->ID )['role'] ?? '';
	$role_html = $role && false === strpos( $html, 'tz-article-author-role' ) ? '<p class="tz-article-author-role">' . esc_html( $role ) . '</p>' : '';
	return techzei_tt5_article_components_append( $html, $role_html . techzei_tt5_author_links( $author, $bio ) );
}
add_filter( 'render_block_core/group', 'techzei_tt5_article_components_author_links', 21, 3 );

/** Render only editor-supplied source links. Never infer citations from prose. */
function techzei_tt5_article_components_sources( $id ) {
	$sources = get_post_meta( $id, '_techzei_article_sources', true );
	if ( ! is_array( $sources ) ) { return ''; }
	$items = '';
	foreach ( array_slice( $sources, 0, 30 ) as $source ) {
		if ( ! is_array( $source ) || ! isset( $source['label'], $source['url'] ) || ! is_string( $source['label'] ) || ! is_string( $source['url'] ) || '' === trim( $source['label'] ) ) { continue; }
		$url = wp_parse_url( $source['url'] );
		if ( ! is_array( $url ) || ! in_array( strtolower( $url['scheme'] ?? '' ), array( 'http', 'https' ), true ) || empty( $url['host'] ) || isset( $url['user'] ) || isset( $url['pass'] ) ) { continue; }
		$link = esc_url( $source['url'], array( 'http', 'https' ) );
		if ( $link ) { $items .= '<li><a href="' . $link . '">' . esc_html( $source['label'] ) . '</a></li>'; }
	}
	return $items ? '<section class="tz-article-sources"><h2>' . esc_html__( 'Sources', 'techzei-magazine-theme' ) . '</h2><ul>' . $items . '</ul></section>' : '';
}

/** Only show an actual attachment caption or explicitly supplied credit. */
function techzei_tt5_article_components_image( $html, $block, $instance = null ) {
	$id = $instance->context['postId'] ?? get_queried_object_id();
	if ( ! techzei_tt5_article_is_current( $id ) || ! $html ) { return $html; }
	$attachment = get_post_thumbnail_id( $id );
	if ( ! $attachment ) { return $html; }
	$credit = get_post_meta( $attachment, '_techzei_image_credit', true );
	$credit = is_string( $credit ) ? trim( $credit ) : '';
	$caption = trim( (string) wp_get_attachment_caption( $attachment ) );
	$credit_html = $credit ? '<span class="tz-article-image-credit">' . esc_html__( 'Credit:', 'techzei-magazine-theme' ) . ' ' . esc_html( $credit ) . '</span>' : '';
	if ( false !== strpos( $html, '</figcaption>' ) ) {
		// The rendered caption may already contain the explicit credit.
		preg_match( '~<figcaption\b[^>]*>(.*?)</figcaption>~is', $html, $match );
		if ( $credit && isset( $match[1] ) && false !== strpos( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $credit ) ) { return $html; }
		return $credit_html ? techzei_tt5_article_components_append( $html, $credit_html, '</figcaption>' ) : $html;
	}
	if ( ! $caption && ! $credit_html ) { return $html; }
	$caption_html = '<figcaption class="wp-element-caption">' . ( $caption ? wp_kses_post( $caption ) : '' ) . $credit_html . '</figcaption>';
	return techzei_tt5_article_components_append( $html, $caption_html, '</figure>' );
}
add_filter( 'render_block_core/post-featured-image', 'techzei_tt5_article_components_image', 20, 3 );


/** Explicit editorial picks only; exclude the same related IDs used at the end. */
function techzei_tt5_article_components_more_ids( $id ) {
	$picks = get_post_meta( $id, '_techzei_more_read_ids', true );
	if ( ! is_array( $picks ) || ! $picks ) { return array(); }
	$exclude = array( (int) $id );
	if ( function_exists( 'techzei_tt5_get_editorial_setting' ) && techzei_tt5_get_editorial_setting( 'articles.related_stories', true ) && function_exists( 'techzei_tt5_related_story_ids' ) ) {
		$limit = min( 6, max( 2, absint( techzei_tt5_get_editorial_setting( 'articles.related_count', 3 ) ) ) );
		$exclude = array_merge( $exclude, techzei_tt5_related_story_ids( $id, $limit ) );
	}
	$ids = array();
	foreach ( $picks as $pick ) {
		if ( ! is_scalar( $pick ) || ! ctype_digit( (string) $pick ) ) { continue; }
		$pick = (int) $pick;
		if ( ! $pick || in_array( $pick, $exclude, true ) || in_array( $pick, $ids, true ) ) { continue; }
		$post = get_post( $pick );
		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || $post->post_password ) { continue; }
		$ids[] = $pick;
		if ( count( $ids ) === 5 ) { break; }
	}
	return 5 === count( $ids ) ? $ids : array();
}

function techzei_tt5_article_components_content( $html ) {
	$id = get_queried_object_id();
	if ( ! techzei_tt5_article_is_current( $id ) || (int) get_the_ID() !== (int) $id ) { return $html; }
	if ( techzei_tt5_article_components_enabled( $id ) && false === strpos( $html, 'class="tz-article-sources"' ) ) { $html .= techzei_tt5_article_components_sources( $id ); }
	if ( false !== strpos( $html, 'class="tz-article-more-read"' ) ) { return $html; }
	// Insert only at a paragraph boundary; short or non-prose posts remain unchanged.
	if ( ! preg_match_all( '~</p>\s*(?=<p\b)~i', $html, $matches, PREG_OFFSET_CAPTURE ) || count( $matches[0] ) < 2 ) { return $html; }
	$ids = techzei_tt5_article_components_more_ids( $id );
	if ( ! $ids ) { return $html; }
	$GLOBALS['techzei_tt5_article_more_read_ids'][ $id ] = $ids;
	$box = '<section class="tz-article-more-read" aria-label="' . esc_attr__( 'More to read', 'techzei-magazine-theme' ) . '"><h2>' . esc_html__( 'More to read', 'techzei-magazine-theme' ) . '</h2><ul>';
	foreach ( $ids as $pick ) {
		$thumb_id = get_post_thumbnail_id( $pick );
		$src = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'techzei-feed' ) : false;
		$thumb = $src && ! empty( $src[3] ) ? get_the_post_thumbnail( $pick, 'techzei-feed', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '88px' ) ) : '';
		$box .= '<li><a href="' . esc_url( get_permalink( $pick ) ) . '">' . $thumb . '<span>' . esc_html( get_the_title( $pick ) ) . '</span></a></li>';
	}
	$box .= '</ul></section>';
	$offset = $matches[0][1][1] + strlen( $matches[0][1][0] );
	return substr_replace( $html, $box, $offset, 0 );
}
add_filter( 'render_block_core/post-content', 'techzei_tt5_article_components_content', 20 );

/** Guard against a later related-story filter changing its selection. */
function techzei_tt5_article_components_exclude_related( $ids, $post_id ) {
	$reserved = $GLOBALS['techzei_tt5_article_more_read_ids'][ $post_id ] ?? array();
	return $reserved ? array_values( array_diff( $ids, $reserved ) ) : $ids;
}
add_filter( 'techzei_tt5_related_story_ids', 'techzei_tt5_article_components_exclude_related', PHP_INT_MAX, 2 );

function techzei_tt5_article_components_script() {
	if ( techzei_tt5_article_components_enabled( get_queried_object_id() ) ) {
		wp_enqueue_script( 'techzei-article-components', get_theme_file_uri( 'assets/js/article-components.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/article-components.js' ) ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'techzei_tt5_article_components_script' );

/** Render an explicitly requested comparison from the current post's structured data. */
function techzei_tt5_buying_guide_comparison() {
	$id = get_the_ID();
	if ( ! $id || ! is_singular( 'post' ) || (int) $id !== (int) get_queried_object_id() || post_password_required( $id ) ) { return ''; }
	$data = get_post_meta( $id, '_techzei_buying_guide_comparison', true );
	if ( ! is_array( $data ) || empty( $data['products'] ) || ! is_array( $data['products'] ) || empty( $data['rows'] ) || ! is_array( $data['rows'] ) ) { return ''; }
	// Reject oversized data rather than silently dropping products or features.
	$products = array_values( $data['products'] );
	if ( count( $products ) < 2 || count( $products ) > 5 || count( $data['rows'] ) > 20 ) { return ''; }
	foreach ( $products as $product ) {
		if ( ! is_string( $product ) || '' === trim( $product ) ) { return ''; }
	}
	$rows = '';
	foreach ( $data['rows'] as $row ) {
		if ( ! is_array( $row ) || ! isset( $row['label'], $row['values'] ) || ! is_string( $row['label'] ) || '' === trim( $row['label'] ) || ! is_array( $row['values'] ) ) { continue; }
		$rows .= '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th>';
		$values = array_values( $row['values'] );
		foreach ( $products as $index => $product ) {
			$value = $values[ $index ] ?? '';
			$rows .= '<td>' . ( is_string( $value ) && '' !== trim( $value ) ? esc_html( $value ) : esc_html__( 'Not specified', 'techzei-magazine-theme' ) ) . '</td>';
		}
		$rows .= '</tr>';
	}
	if ( '' === $rows ) { return ''; }
	$caption = isset( $data['caption'] ) && is_string( $data['caption'] ) && '' !== trim( $data['caption'] ) ? $data['caption'] : __( 'Buying guide comparison', 'techzei-magazine-theme' );
	$html = '<div class="tz-buying-guide-comparison" role="region" tabindex="0" aria-label="' . esc_attr( $caption ) . '"><table><caption>' . esc_html( $caption ) . '</caption><thead><tr><th scope="col">' . esc_html__( 'Feature', 'techzei-magazine-theme' ) . '</th>';
	foreach ( $products as $product ) { $html .= '<th scope="col">' . esc_html( $product ) . '</th>'; }
	return $html . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
}
add_shortcode( 'techzei_buying_guide_comparison', 'techzei_tt5_buying_guide_comparison' );
