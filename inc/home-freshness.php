<?php
/** Editorially verified freshness for homepage discovery sections. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Limit only explicitly marked homepage queries before applying their LIMIT. */
function techzei_tt5_home_v2_fresh_where( $where, $query ) {
	if ( ! $query->get( 'techzei_home_fresh' ) ) { return $where; }
	global $wpdb;
	$today = current_datetime();
	$cutoff = $today->modify( '-60 days' )->format( 'Y-m-d' );
	return $where . $wpdb->prepare(
		" AND ( {$wpdb->posts}.post_date >= %s OR EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} AS tz_checked
			WHERE tz_checked.post_id = {$wpdb->posts}.ID AND tz_checked.meta_key = %s
			AND tz_checked.meta_value >= %s AND tz_checked.meta_value <= %s
		) )",
		$cutoff . ' 00:00:00', '_techzei_editorial_checked_date', $cutoff, $today->format( 'Y-m-d' )
	);
}
add_filter( 'posts_where', 'techzei_tt5_home_v2_fresh_where', 10, 2 );

/** Accept real ISO dates only, never a future editorial check. */
function techzei_tt5_home_v2_valid_check_date( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m ) ||
		! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || $value > current_datetime()->format( 'Y-m-d' ) ) {
		return '';
	}
	return $value;
}

/** Publication dates are not changed when an editor verifies a guide. */
function techzei_tt5_home_v2_is_fresh( $id ) {
	$cutoff = current_datetime()->modify( '-60 days' )->format( 'Y-m-d' );
	$published = get_post_time( 'Y-m-d', false, $id );
	$checked = techzei_tt5_home_v2_valid_check_date( get_post_meta( $id, '_techzei_editorial_checked_date', true ) );
	return ( $published && $published >= $cutoff ) || ( $checked && $checked >= $cutoff );
}

/** Only explicitly checked older stories receive an Updated label. */
function techzei_tt5_home_v2_checked_label( $id ) {
	$cutoff = current_datetime()->modify( '-60 days' )->format( 'Y-m-d' );
	$published = get_post_time( 'Y-m-d', false, $id );
	$checked = techzei_tt5_home_v2_valid_check_date( get_post_meta( $id, '_techzei_editorial_checked_date', true ) );
	if ( ! $published || $published >= $cutoff || ! $checked || $checked < $cutoff ) { return ''; }
	$date = date_create_immutable( $checked, wp_timezone() );
	return $date ? sprintf( __( 'Updated %s', 'techzei-magazine-theme' ), wp_date( 'j M Y', $date->getTimestamp(), wp_timezone() ) ) : '';
}

/** Make the checked date an explicit editorial action, not a modified-time heuristic. */
function techzei_tt5_home_v2_checked_metabox() {
	add_meta_box( 'techzei-editorial-check', __( 'Editorial check', 'techzei-magazine-theme' ), 'techzei_tt5_home_v2_checked_control', 'post', 'side' );
}
add_action( 'add_meta_boxes_post', 'techzei_tt5_home_v2_checked_metabox' );

function techzei_tt5_home_v2_checked_control( $post ) {
	$value = techzei_tt5_home_v2_valid_check_date( get_post_meta( $post->ID, '_techzei_editorial_checked_date', true ) );
	wp_nonce_field( 'techzei_editorial_check_' . $post->ID, 'techzei_editorial_check_nonce' );
	?>
	<p><label for="techzei-editorial-check-date"><?php esc_html_e( 'Date facts and prices were checked', 'techzei-magazine-theme' ); ?></label></p>
	<input type="date" id="techzei-editorial-check-date" name="techzei_editorial_check_date" value="<?php echo esc_attr( $value ); ?>" max="<?php echo esc_attr( current_datetime()->format( 'Y-m-d' ) ); ?>">
	<p><?php esc_html_e( 'Leave blank if not verified. Older homepage guides need a recent check.', 'techzei-magazine-theme' ); ?></p>
	<?php
}

function techzei_tt5_home_v2_save_checked( $id ) {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ||
		! isset( $_POST['techzei_editorial_check_nonce'], $_POST['techzei_editorial_check_date'] ) ||
		! is_string( $_POST['techzei_editorial_check_nonce'] ) || ! is_string( $_POST['techzei_editorial_check_date'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['techzei_editorial_check_nonce'] ) ), 'techzei_editorial_check_' . $id ) ) { return; }
	$raw = sanitize_text_field( wp_unslash( $_POST['techzei_editorial_check_date'] ) );
	$date = techzei_tt5_home_v2_valid_check_date( $raw );
	if ( $date ) { update_post_meta( $id, '_techzei_editorial_checked_date', $date ); }
	elseif ( '' === $raw ) { delete_post_meta( $id, '_techzei_editorial_checked_date' ); }
}
add_action( 'save_post_post', 'techzei_tt5_home_v2_save_checked' );
