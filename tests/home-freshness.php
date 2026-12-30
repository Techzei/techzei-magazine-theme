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
$GLOBALS['published'][7] = '2026-10-30';
$GLOBALS['published'][8] = '2026-10-29';
$GLOBALS['published'][9] = '2026-12-30';
$GLOBALS['checked'][8] = '2026-10-30';
expect_freshness( techzei_tt5_home_v2_is_fresh( 7 ), 'The 60-day publication boundary is inclusive.' );
expect_freshness( techzei_tt5_home_v2_is_fresh( 8 ) && 'Updated 30 Oct 2026' === techzei_tt5_home_v2_checked_label( 8 ), 'The check boundary is inclusive.' );
expect_freshness( ! techzei_tt5_home_v2_is_fresh( 9 ), 'A future publication must not qualify.' );
$GLOBALS['checked'][9] = '2026-12-29';
expect_freshness( ! techzei_tt5_home_v2_is_fresh( 9 ), 'A recent check must not admit a future publication.' );
expect_freshness( '2024-02-29' === techzei_tt5_home_v2_valid_check_date( '2024-02-29' ) && '' === techzei_tt5_home_v2_valid_check_date( '2025-02-29' ), 'Leap dates must be valid.' );

// Verify the query is scoped and binds the same inclusive bounds as PHP.
class Freshness_Test_Query {
	private $fresh;
	public function __construct( $fresh ) { $this->fresh = $fresh; }
	public function get( $key ) { return 'techzei_home_fresh' === $key && $this->fresh; }
}
class Freshness_Test_DB {
	public $posts = 'wp_posts';
	public $postmeta = 'wp_postmeta';
	public $args;
	public function prepare( $sql, ...$args ) { $this->args = $args; return $sql; }
}
$GLOBALS['wpdb'] = new Freshness_Test_DB();
expect_freshness( 'WHERE 1=1' === techzei_tt5_home_v2_fresh_where( 'WHERE 1=1', new Freshness_Test_Query( false ) ), 'Unmarked queries must remain unchanged.' );
$sql = techzei_tt5_home_v2_fresh_where( 'WHERE 1=1', new Freshness_Test_Query( true ) );
expect_freshness( array( '2026-12-29 23:59:59', '2026-10-30 00:00:00', '_techzei_editorial_checked_date', '2026-10-30', '2026-12-29', '^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$' ) === $GLOBALS['wpdb']->args, 'SQL must bind matching dates and a date format guard.' );
expect_freshness( false !== strpos( $sql, 'wp_posts.post_date <= %s AND (' ), 'Future publications must be excluded before LIMIT even when checked.' );
expect_freshness( false !== strpos( $sql, 'REGEXP %s' ) && false !== strpos( $sql, 'MOD(' ), 'SQL must reject malformed and non-leap dates before LIMIT.' );
echo "Homepage freshness policy passed.\n";
