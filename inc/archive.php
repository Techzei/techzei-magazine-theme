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
