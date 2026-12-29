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
		for ( $i = 0; $i < ( 'category' === $taxonomy ? 4 : 8 ); $i++ ) {
			$parent = 'category' === $taxonomy && $i > 0 ? array( 'parent' => $terms[ $taxonomy ][ $i - 1 ] ) : array();
			$term = wp_insert_term( 'Benchmark ' . wp_generate_uuid4(), $taxonomy, $parent );
			if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
			$terms[ $taxonomy ][] = $term['term_id'];
		}
	}
	for ( $i = 0; $i < 30; $i++ ) {
		$id = wp_insert_post( array( 'post_title' => 'Benchmark story ' . $i, 'post_status' => 'publish', 'post_category' => array_slice( $terms['category'], 0, 1 + $i % 4 ) ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		$posts[] = $id;
		wp_set_post_terms( $id, array_slice( $terms['post_tag'], 0, 1 + $i % 8 ), 'post_tag' );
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

	// Exercise the actual resolver separately from the isolated lookup loop.
	// A unique fixture post guarantees a new related-ID cache key.
	$source = $posts[3];
	add_filter( 'techzei_tt5_related_editorial_first', '__return_false' );
	wp_cache_flush(); // Disposable local site only, as guarded above.
	foreach ( array( 'cold', 'warm' ) as $state ) {
		$before = $wpdb->num_queries;
		$start = microtime( true );
		$actual = techzei_tt5_related_story_ids( $source, 6 );
		printf( "resolver %s: %d queries, %.2f ms\n", $state, $wpdb->num_queries - $before, ( microtime( true ) - $start ) * 1000 );
		if ( 'cold' === $state ) { $cold = $actual; }
		elseif ( $cold !== $actual ) { throw new RuntimeException( 'Warm resolver differs.' ); }
	}

	// Independent pre-optimization scoring reference on the same bounded query.
	$cats = wp_get_post_terms( $source, 'category', array( 'fields' => 'ids', 'orderby' => 'term_id', 'order' => 'ASC' ) );
	$cats = array_slice( techzei_tt5_order_related_categories( $cats ), 0, 3 );
	$tags = wp_get_post_terms( $source, 'post_tag', array( 'fields' => 'ids', 'orderby' => 'term_id', 'order' => 'ASC' ) );
	$tags = techzei_tt5_normalize_editorial_ids( $tags, 8 );
	$tax_query = array( 'relation' => 'OR',
		array( 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tags, 'operator' => 'IN', 'include_children' => false ),
		array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats, 'operator' => 'IN', 'include_children' => false ),
	);
	$date_query = apply_filters( 'techzei_tt5_related_freshness_date_query', array( array( 'after' => gmdate( 'Y-m-d', strtotime( '-5 years' ) ), 'inclusive' => true ) ), $source );
	$query = techzei_tt5_editorial_query( array( 'posts_per_page' => 30, 'post__not_in' => array( $source ), 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'date_query' => $date_query, 'tax_query' => $tax_query ) );
	$ranked = array();
	$depth_reads = 0;
	$unique_depths = array();
	foreach ( $query->posts as $post ) {
		$pt = techzei_tt5_cached_post_term_ids( $post->ID, 'post_tag' );
		$pc = techzei_tt5_cached_post_term_ids( $post->ID, 'category' );
		$depth = 0;
		foreach ( array_intersect( $pc, $cats ) as $cat ) {
			++$depth_reads;
			$unique_depths[ $cat ] = true;
			$depth = max( $depth, count( get_ancestors( $cat, 'category', 'taxonomy' ) ) );
		}
		$ranked[] = array( 'post' => $post, 'score' => count( array_intersect( $pt, $tags ) ) * 100 + count( array_intersect( $pc, $cats ) ) * 35 + $depth * 5 + ( has_post_thumbnail( $post->ID ) ? 10 : 0 ) );
	}
	usort( $ranked, function ( $a, $b ) {
		return ( $b['score'] <=> $a['score'] ) ?: ( strcmp( $b['post']->post_date_gmt, $a['post']->post_date_gmt ) ?: ( $b['post']->ID <=> $a['post']->ID ) );
	} );
	$expected = array_slice( wp_list_pluck( wp_list_pluck( $ranked, 'post' ), 'ID' ), 0, 6 );
	if ( $actual !== $expected || in_array( $source, $actual, true ) ) { throw new RuntimeException( 'Related ranking or exclusion differs from reference.' ); }
	printf( "ranking reference: %d candidates, identical ordered IDs; candidate query update_post_term_cache=%s\n", count( $query->posts ), $query->get( 'update_post_term_cache' ) ? 'true' : 'false' );
	printf( "scoring depth lookups: reference %d, memoized at most %d\n", $depth_reads, count( $unique_depths ) );
} finally {
	foreach ( $posts as $id ) { wp_delete_post( $id, true ); }
	foreach ( $terms as $taxonomy => $ids ) { foreach ( $ids as $id ) { wp_delete_term( $id, $taxonomy ); } }
}
