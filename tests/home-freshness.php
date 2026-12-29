<?php
/** Isolated freshness policy checks; no WordPress database required. */
define( 'ABSPATH', __DIR__ );
function current_datetime() { return new DateTimeImmutable( '2026-12-29 12:00:00', new DateTimeZone( 'Asia/Kolkata' ) ); }
function wp_timezone() { return new DateTimeZone( 'Asia/Kolkata' ); }
function wp_date( $format, $timestamp, $zone ) { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $zone )->format( $format ); }
function __( $text, $domain ) { return $text; }
function add_action( $hook, $callback ) {}
function add_filter( $hook, $callback, $priority, $args ) {}
function get_post_time( $format, $gmt, $id ) { return $GLOBALS['published'][ $id ] ?? false; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['checked'][ $id ] ?? ''; }
require __DIR__ . '/../inc/home-freshness.php';
function expect_freshness( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( $message ); }
}
$GLOBALS['published'] = array( 1 => '2026-12-01', 2 => '2026-10-01', 3 => '2026-10-01', 4 => '2026-10-01', 5 => '2026-10-01' );
$GLOBALS['checked'] = array( 2 => '2026-12-20', 3 => '2026-10-15', 4 => '2027-01-01', 5 => '2026-02-30' );
expect_freshness( techzei_tt5_home_v2_is_fresh( 1 ) && '' === techzei_tt5_home_v2_checked_label( 1 ), 'Recent publication needs no label.' );
expect_freshness( techzei_tt5_home_v2_is_fresh( 2 ) && 'Updated 20 Dec 2026' === techzei_tt5_home_v2_checked_label( 2 ), 'Checked older story must be labelled.' );
foreach ( array( 3, 4, 5, 6 ) as $id ) {
	expect_freshness( ! techzei_tt5_home_v2_is_fresh( $id ) && '' === techzei_tt5_home_v2_checked_label( $id ), 'Stale, invalid or missing dates must not qualify.' );
}
echo "Homepage freshness policy passed.\n";
