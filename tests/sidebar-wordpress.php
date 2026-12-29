<?php
/** Local-only integration check for review selection and optional scores. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_latest_reviews' ) ) { exit( 2 ); }
$ids = array();
$term = get_term_by( 'slug', 'reviews', 'category' );
$created_term = 0;
$score_filter = null;
try {
	if ( ! $term ) {
		$result = wp_insert_term( 'Reviews', 'category', array( 'slug' => 'reviews' ) );
		if ( is_wp_error( $result ) ) { throw new RuntimeException( $result->get_error_message() ); }
		$created_term = $result['term_id'];
		$term = get_term( $created_term, 'category' );
	}
	foreach ( array( 1, 2 ) as $day ) {
		$id = wp_insert_post( array( 'post_title' => 'Sidebar review fixture ' . wp_generate_uuid4(), 'post_status' => 'publish', 'post_category' => array( $term->term_id ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - $day * DAY_IN_SECONDS ) ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$ids[] = $id;
	}
	$score_filter = static function ( $score, $id ) use ( $ids ) { return $id === $ids[0] ? 8.5 : 11; };
	add_filter( 'techzei_tt5_home_v2_review_score', $score_filter, 10, 2 );
	$html = techzei_tt5_render_story_list( array_map( 'get_post', $ids ), 'tz-latest-reviews', 'Reviews', 'Latest reviews' );
	if ( 1 !== substr_count( $html, 'tz-sidebar-review-score' ) || false === strpos( $html, '/10' ) ) { throw new RuntimeException( 'Invalid score rendering.' ); }
	if ( ! techzei_tt5_review_category_id() ) { throw new RuntimeException( 'No review category resolved.' ); }
} finally {
	if ( $score_filter ) { remove_filter( 'techzei_tt5_home_v2_review_score', $score_filter, 10 ); }
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	if ( $created_term ) { wp_delete_term( $created_term, 'category' ); }
}
echo "Sidebar review rendering passed.\n";
