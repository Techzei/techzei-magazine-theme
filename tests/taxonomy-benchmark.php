<?php
/** Local-only benchmark of candidate taxonomy lookups; never run on production. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_related_story_ids' ) ) { exit( 2 ); }

global $wpdb;
$posts = array();
$terms = array();
try {
	foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
		for ( $i = 0; $i < 4; $i++ ) {
			$term = wp_insert_term( 'Benchmark ' . wp_generate_uuid4(), $taxonomy );
			if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
			$terms[ $taxonomy ][] = $term['term_id'];
		}
	}
	for ( $i = 0; $i < 30; $i++ ) {
		$id = wp_insert_post( array( 'post_title' => 'Benchmark story ' . $i, 'post_status' => 'publish', 'post_category' => array_slice( $terms['category'], 0, 1 + $i % 4 ) ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$posts[] = $id;
		wp_set_post_terms( $id, array_slice( $terms['post_tag'], 0, 1 + $i % 4 ), 'post_tag' );
	}
	foreach ( array( 'direct', 'cached', 'direct-primed', 'cached-primed' ) as $method ) {
		wp_cache_flush(); // Restricted to the explicitly marked disposable local site.
		if ( false !== strpos( $method, '-primed' ) ) {
			$before = $wpdb->num_queries;
			_prime_post_caches( $posts, true, true );
			printf( "priming: %d queries\n", $wpdb->num_queries - $before );
		}
		foreach ( array( 'cold', 'warm' ) as $state ) {
			$start_queries = $wpdb->num_queries;
			$start = microtime( true );
			$result = array();
			foreach ( $posts as $id ) {
				foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
					$found = 0 === strpos( $method, 'direct' ) ? wp_get_post_terms( $id, $taxonomy, array( 'fields' => 'ids' ) ) : techzei_tt5_cached_post_term_ids( $id, $taxonomy );
					$found = is_wp_error( $found ) ? array() : $found;
					sort( $found );
					$result[ $id ][ $taxonomy ] = $found;
				}
			}
			if ( 'direct' === $method ) { $baseline = $result; }
			elseif ( $baseline !== $result ) { throw new RuntimeException( 'Taxonomy results differ.' ); }
			printf( "%s %s: %d queries, %.2f ms\n", $method, $state, $wpdb->num_queries - $start_queries, ( microtime( true ) - $start ) * 1000 );
		}
	}
} finally {
	foreach ( $posts as $id ) { wp_delete_post( $id, true ); }
	foreach ( $terms as $taxonomy => $ids ) { foreach ( $ids as $id ) { wp_delete_term( $id, $taxonomy ); } }
}
