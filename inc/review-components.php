<?php
/**
 * Opt-in review shortcodes. Require after the theme bootstrap or from a site plugin.
 *
 * Store a numeric 0–10 score in _techzei_review_score on the post. The existing
 * techzei_tt5_home_v2_review_score filter is shared with cards and sidebars.
 * An existing provider's non-null value takes precedence over this metadata.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Return a valid score or null; zero is a valid score. */
function techzei_tt5_review_component_score_value( $value ) {
	return is_numeric( $value ) && is_finite( (float) $value ) && (float) $value >= 0 && (float) $value <= 10 ? (float) $value : null;
}

/** Prefer a valid external score; otherwise use the editorial post value. */
function techzei_tt5_review_component_score_filter( $score, $post_id ) {
	$provided = techzei_tt5_review_component_score_value( $score );
	if ( null !== $provided ) { return $provided; }
	return techzei_tt5_review_component_score_value( get_post_meta( absint( $post_id ), '_techzei_review_score', true ) );
}
add_filter( 'techzei_tt5_home_v2_review_score', 'techzei_tt5_review_component_score_filter', 100, 2 );

/** An optional editorial score; leaving it blank never invents a rating. */
function techzei_tt5_review_score_box_register() {
	add_meta_box( 'techzei-review-score', __( 'Review score', 'techzei-magazine-theme' ), 'techzei_tt5_review_score_box', 'post', 'side' );
}
add_action( 'add_meta_boxes_post', 'techzei_tt5_review_score_box_register' );

function techzei_tt5_review_score_box( $post ) {
	$score = techzei_tt5_review_component_score_value( get_post_meta( $post->ID, '_techzei_review_score', true ) );
	wp_nonce_field( 'techzei_review_score_' . $post->ID, 'techzei_review_score_nonce' );
	?>
	<p><label for="techzei-review-score-value"><?php esc_html_e( 'Editorial score (0–10)', 'techzei-magazine-theme' ); ?></label></p>
	<input type="number" id="techzei-review-score-value" name="techzei_review_score" min="0" max="10" step="0.1" value="<?php echo esc_attr( null === $score ? '' : $score ); ?>">
	<p><?php esc_html_e( 'Leave blank for non-reviews or unrated stories. Used on review cards and verdicts.', 'techzei-magazine-theme' ); ?></p>
	<?php
}

/** Ignore invalid submissions rather than erasing a previously approved score. */
function techzei_tt5_review_score_save( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ||
		! isset( $_POST['techzei_review_score_nonce'], $_POST['techzei_review_score'] ) ||
		! is_string( $_POST['techzei_review_score_nonce'] ) || ! is_string( $_POST['techzei_review_score'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['techzei_review_score_nonce'] ) ), 'techzei_review_score_' . $post_id ) ) { return; }
	$raw = trim( wp_unslash( $_POST['techzei_review_score'] ) );
	if ( '' === $raw ) { delete_post_meta( $post_id, '_techzei_review_score' ); return; }
	if ( ! preg_match( '/^(?:\d+)(?:\.\d)?$/D', $raw ) ) { return; }
	$score = techzei_tt5_review_component_score_value( $raw );
	if ( null !== $score ) { update_post_meta( $post_id, '_techzei_review_score', number_format( $score, 1, '.', '' ) ); }
}
add_action( 'save_post_post', 'techzei_tt5_review_score_save' );

/** Optional structured article boxes. Nothing is published until an editor opts in. */
function techzei_tt5_review_details_fields() {
	return array(
		'verdict' => __( 'Verdict', 'techzei-magazine-theme' ),
		'for' => __( 'Buy it if', 'techzei-magazine-theme' ),
		'skip' => __( 'Skip it if', 'techzei-magazine-theme' ),
		'pros' => __( 'Pros (one per line)', 'techzei-magazine-theme' ),
		'cons' => __( 'Cons (one per line)', 'techzei-magazine-theme' ),
		'product' => __( 'Product name', 'techzei-magazine-theme' ),
		'price' => __( 'Verified price including currency', 'techzei-magazine-theme' ),
		'retailer' => __( 'Retailer name', 'techzei-magazine-theme' ),
		'url' => __( 'Retailer URL', 'techzei-magazine-theme' ),
		'checked' => __( 'Price checked date', 'techzei-magazine-theme' ),
		'disclosure' => __( 'Affiliate disclosure', 'techzei-magazine-theme' ),
	);
}

function techzei_tt5_review_details_box_register() {
	add_meta_box( 'techzei-review-details', __( 'Review article boxes', 'techzei-magazine-theme' ), 'techzei_tt5_review_details_box', 'post', 'normal' );
}
add_action( 'add_meta_boxes_post', 'techzei_tt5_review_details_box_register' );

function techzei_tt5_review_details_box( $post ) {
	$data = get_post_meta( $post->ID, '_techzei_review_details', true );
	$data = is_array( $data ) ? $data : array();
	wp_nonce_field( 'techzei_review_details_' . $post->ID, 'techzei_review_details_nonce' );
	?>
	<p><label><input type="checkbox" name="techzei_review_details[enabled]" value="1" <?php checked( ! empty( $data['enabled'] ) ); ?>> <?php esc_html_e( 'Append completed review boxes to this article', 'techzei-magazine-theme' ); ?></label></p>
	<p><?php esc_html_e( 'Enter only verified editorial information. Incomplete boxes are not displayed. Existing review shortcodes take precedence.', 'techzei-magazine-theme' ); ?></p>
	<?php foreach ( techzei_tt5_review_details_fields() as $key => $label ) : ?>
		<p><label for="techzei-review-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><br>
		<?php if ( in_array( $key, array( 'verdict', 'for', 'skip', 'pros', 'cons', 'disclosure' ), true ) ) : ?>
			<textarea class="widefat" rows="3" id="techzei-review-<?php echo esc_attr( $key ); ?>" name="techzei_review_details[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $data[ $key ] ?? '' ); ?></textarea>
		<?php else : ?>
			<input class="widefat" type="<?php echo 'checked' === $key ? 'date' : ( 'url' === $key ? 'url' : 'text' ); ?>" id="techzei-review-<?php echo esc_attr( $key ); ?>" name="techzei_review_details[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $data[ $key ] ?? '' ); ?>">
		<?php endif; ?></p>
	<?php endforeach;
}

function techzei_tt5_review_details_save( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ||
		! isset( $_POST['techzei_review_details_nonce'] ) || ! is_string( $_POST['techzei_review_details_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['techzei_review_details_nonce'] ) ), 'techzei_review_details_' . $post_id ) ||
		! isset( $_POST['techzei_review_details'] ) || ! is_array( $_POST['techzei_review_details'] ) ) { return; }
	$input = wp_unslash( $_POST['techzei_review_details'] );
	$data = array( 'enabled' => isset( $input['enabled'] ) && '1' === $input['enabled'] );
	foreach ( techzei_tt5_review_details_fields() as $key => $label ) {
		$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
		$data[ $key ] = 'url' === $key ? esc_url_raw( $value, array( 'http', 'https' ) ) : sanitize_textarea_field( $value );
	}
	update_post_meta( $post_id, '_techzei_review_details', wp_slash( $data ) );
}
add_action( 'save_post_post', 'techzei_tt5_review_details_save' );

/** Resolve the same filtered score used by cards, without inventing a rating. */
function techzei_tt5_review_component_post_score( $post_id ) {
	if ( ! $post_id ) { return null; }
	return techzei_tt5_review_component_score_value( apply_filters( 'techzei_tt5_home_v2_review_score', null, absint( $post_id ) ) );
}

/** [techzei_review_score] — for articles that do not use the verdict box. */
function techzei_tt5_review_score_shortcode() {
	$score = techzei_tt5_review_component_post_score( get_the_ID() );
	if ( null === $score ) { return ''; }
	return '<span class="tz-review-score-badge">' . esc_html( number_format_i18n( $score, 1 ) . '/10' ) . '</span>';
}
add_shortcode( 'techzei_review_score', 'techzei_tt5_review_score_shortcode' );

/** [techzei_review_verdict verdict="..." for="..." skip="..."] */
function techzei_tt5_review_verdict_shortcode( $atts, $content = null, $tag = '', $show_score = true ) {
	$atts = shortcode_atts( array( 'verdict' => '', 'for' => '', 'skip' => '' ), $atts, 'techzei_review_verdict' );
	$verdict = trim( (string) $atts['verdict'] );
	$for = trim( (string) $atts['for'] );
	$skip = trim( (string) $atts['skip'] );
	$id = get_the_ID();
	$score = techzei_tt5_review_component_post_score( $id );
	// A verdict needs editorial advice, not necessarily a numeric rating.
	if ( '' === $verdict || '' === $for || '' === $skip ) { return ''; }
	$html = '<section class="tz-review-verdict"><h2>' . esc_html__( 'Our verdict', 'techzei-magazine-theme' ) . '</h2>';
	if ( $show_score && null !== $score ) {
		$html .= '<p class="tz-review-verdict-score"><span class="tz-review-score-badge">' . esc_html( number_format_i18n( $score, 1 ) . '/10' ) . '</span></p>';
	}
	$html .= '<p>' . esc_html( $verdict ) . '</p>';
	foreach ( array( 'for' => __( 'Buy it if', 'techzei-magazine-theme' ), 'skip' => __( 'Skip it if', 'techzei-magazine-theme' ) ) as $key => $label ) {
		if ( '' !== trim( (string) $atts[ $key ] ) ) {
			$html .= '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $atts[ $key ] ) . '</p>';
		}
	}
	return $html . '</section>';
}
add_shortcode( 'techzei_review_verdict', 'techzei_tt5_review_verdict_shortcode' );

/** [techzei_review_pros_cons pros="Fast|Bright" cons="Heavy|Expensive"] */
function techzei_tt5_review_pros_cons_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'pros' => '', 'cons' => '' ), $atts, 'techzei_review_pros_cons' );
	$lists = array();
	foreach ( array( 'pros', 'cons' ) as $key ) {
		$lists[ $key ] = array_values( array_filter( array_map( 'trim', explode( '|', (string) $atts[ $key ] ) ), static function ( $item ) { return '' !== $item; } ) );
	}
	if ( ! $lists['pros'] || ! $lists['cons'] ) { return ''; }
	$html = '<div class="tz-review-pros-cons">';
	foreach ( array( 'pros' => __( 'Pros', 'techzei-magazine-theme' ), 'cons' => __( 'Cons', 'techzei-magazine-theme' ) ) as $key => $label ) {
		$html .= '<section class="tz-review-' . esc_attr( $key ) . '"><h3>' . esc_html( $label ) . '</h3><ul>';
		foreach ( $lists[ $key ] as $item ) { $html .= '<li>' . esc_html( $item ) . '</li>'; }
		$html .= '</ul></section>';
	}
	return $html . '</div>';
}
add_shortcode( 'techzei_review_pros_cons', 'techzei_tt5_review_pros_cons_shortcode' );

/** [techzei_price_guide product="..." price="..." retailer="..." url="https://..." checked="2026-12-29" disclosure="..."] */
function techzei_tt5_price_guide_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'product' => '', 'price' => '', 'retailer' => '', 'url' => '', 'checked' => '', 'disclosure' => '' ), $atts, 'techzei_price_guide' );
	foreach ( $atts as $value ) { if ( '' === trim( (string) $value ) ) { return ''; } }
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $atts['checked'], $date ) || ! checkdate( (int) $date[2], (int) $date[3], (int) $date[1] ) ) { return ''; }
	// Compare ISO dates in the site's timezone, not the server's timezone.
	if ( $atts['checked'] > current_time( 'Y-m-d' ) ) { return ''; }
	$url = parse_url( $atts['url'] );
	if ( ! is_array( $url ) || ! in_array( strtolower( $url['scheme'] ?? '' ), array( 'http', 'https' ), true ) || empty( $url['host'] ) || isset( $url['user'] ) || isset( $url['pass'] ) ) { return ''; }
	$link = esc_url( $atts['url'], array( 'http', 'https' ) );
	if ( ! $link ) { return ''; }
	return '<section class="tz-price-guide"><h3>' . esc_html( $atts['product'] ) . '</h3><p class="tz-price-guide-price">' . esc_html( $atts['price'] ) .
		' · <a href="' . $link . '" rel="sponsored nofollow noopener">' . esc_html( $atts['retailer'] ) . '</a></p><p class="tz-price-guide-date">' .
		esc_html__( 'Price checked on:', 'techzei-magazine-theme' ) . ' <time datetime="' . esc_attr( $atts['checked'] ) . '">' . esc_html( $atts['checked'] ) .
		'</time></p><p class="tz-price-guide-disclosure">' . esc_html( $atts['disclosure'] ) . '</p></section>';
}
add_shortcode( 'techzei_price_guide', 'techzei_tt5_price_guide_shortcode' );

/** Render only completed, explicitly enabled boxes; never infer editorial claims. */
function techzei_tt5_review_details_render( $data, $source ) {
	if ( ! is_array( $data ) || empty( $data['enabled'] ) ) { return ''; }
	$html = '';
	$has = static function ( $tag ) use ( $source ) { return has_shortcode( $source, $tag ); };
	$verdict = techzei_tt5_review_verdict_shortcode( array_intersect_key( $data, array_flip( array( 'verdict', 'for', 'skip' ) ) ), null, '', ! $has( 'techzei_review_score' ) );
	if ( ! $has( 'techzei_review_verdict' ) ) {
		$html .= $verdict;
	}
	if ( ( '' === $verdict || $has( 'techzei_review_verdict' ) ) && ! $has( 'techzei_review_score' ) && ! $has( 'techzei_review_verdict' ) ) {
		$html .= techzei_tt5_review_score_shortcode();
	}
	if ( ! $has( 'techzei_review_pros_cons' ) ) {
		$lines = static function ( $value ) { return implode( '|', preg_split( '/\R/u', (string) $value ) ); };
		$html .= techzei_tt5_review_pros_cons_shortcode( array( 'pros' => $lines( $data['pros'] ?? '' ), 'cons' => $lines( $data['cons'] ?? '' ) ) );
	}
	if ( ! $has( 'techzei_price_guide' ) ) {
		$html .= techzei_tt5_price_guide_shortcode( array_intersect_key( $data, array_flip( array( 'product', 'price', 'retailer', 'url', 'checked', 'disclosure' ) ) ) );
	}
	return $html;
}

/** Limit automatic boxes to the main public article body, not excerpts or feeds. */
function techzei_tt5_review_details_content( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || is_feed() || post_password_required() ) { return $content; }
	$id = get_the_ID();
	$data = get_post_meta( $id, '_techzei_review_details', true );
	$source = (string) get_post_field( 'post_content', $id, 'raw' );
	if ( is_array( $data ) && ! empty( $data['enabled'] ) ) {
		return $content . techzei_tt5_review_details_render( $data, $source );
	}
	// An explicitly entered score can stand alone, without enabling other boxes.
	if ( null !== techzei_tt5_review_component_score_value( get_post_meta( $id, '_techzei_review_score', true ) ) &&
		! has_shortcode( $source, 'techzei_review_score' ) && ! has_shortcode( $source, 'techzei_review_verdict' ) ) {
		return $content . techzei_tt5_review_score_shortcode();
	}
	return $content;
}
add_filter( 'the_content', 'techzei_tt5_review_details_content', 20, 1 );
