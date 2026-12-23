<?php
/**
 * Optional runtime checks for a WordPress test suite.
 *
 * These tests intentionally require WP_UnitTestCase. The repository's normal
 * quality gate remains dependency-free; see tests/README.md for setup.
 *
 * @package Techzei_TT5
 */

if ( ! class_exists( 'WP_UnitTestCase' ) ) {
	return;
}

class Techzei_Editorial_Test extends WP_UnitTestCase {
	public function test_password_protected_instructional_post_hides_toc_and_generated_ids() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$post_id  = self::factory()->post->create(
			array(
				'post_category' => array( $category ),
				'post_password' => 'fixture-secret',
				'post_content'  => '<h2>Private section alpha</h2><h2>Private section beta</h2><h2>Private section gamma</h2>',
			)
		);
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		try {
			$content = get_post_field( 'post_content', $post_id );
			$this->assertTrue( post_password_required( $post_id ) );
			update_option( 'blogdescription', 'Techzei public site description' );
			$description = techzei_tt5_meta_description();
			$this->assertSame( 'Techzei public site description', $description );
			$this->assertStringNotContainsString( 'Private section alpha', $description );
			$this->assertFalse( techzei_tt5_should_add_article_toc_ids( $post_id ) );
			$this->assertSame( '', techzei_tt5_article_toc() );
			$this->assertSame( $content, techzei_tt5_add_article_toc_ids( $content, array() ) );
		} finally {
			wp_reset_postdata();
		}
	}

	public function test_homepage_sidebar_uses_only_editor_curated_sticky_posts() {
		$curated = self::factory()->post->create_many( 3 );
		$other   = self::factory()->post->create();
		update_option( 'sticky_posts', array( $curated[1], $curated[0], $other ) );
		$this->go_to( home_url( '/' ) );

		$query = techzei_tt5_homepage_query_vars(
			array( 'posts_per_page' => 5, 'offset' => 13, 'tax_query' => array( 'stale' ) ),
			new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'className' => 'wp-block-query tz-home-sidebar-list' ) ) ),
			1
		);

		$this->assertSame( array( $curated[1], $curated[0], $other ), $query['post__in'] );
		$this->assertSame( 'post__in', $query['orderby'] );
		$this->assertSame( 0, $query['offset'] );
		$this->assertArrayNotHasKey( 'tax_query', $query );
		$id_query = techzei_tt5_homepage_query_vars(
			array( 'posts_per_page' => 5 ),
			new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'queryId' => 13 ) ) ),
			1
		);
		$this->assertSame( array( $curated[1], $curated[0], $other ), $id_query['post__in'] );

		update_option( 'sticky_posts', array() );
		$query = techzei_tt5_homepage_query_vars(
			array( 'posts_per_page' => 5 ),
			new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'className' => 'tz-home-sidebar-list' ) ) ),
			1
		);
		$this->assertSame( array( 0 ), $query['post__in'] );
	}

	public function test_homepage_feed_pagination_advances_after_featured_grid() {
		$this->go_to( home_url( '/' ) );
		$block = new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'className' => 'wp-block-query tz-feed' ) ) );
		$query = techzei_tt5_homepage_query_vars( array( 'posts_per_page' => 8, 'offset' => 5 ), $block, 2 );
		$this->assertSame( 8, $query['posts_per_page'] );
		$this->assertSame( 13, $query['offset'] );
		$this->assertTrue( $query['techzei_homepage_feed'] );
		$wp_query = new WP_Query();
		$wp_query->set( 'techzei_homepage_feed', true );
		$wp_query->set( 'techzei_homepage_feed_base_offset', 5 );
		$this->assertSame( 19, techzei_tt5_homepage_feed_found_posts( 24, $wp_query ) );

		$settings = techzei_tt5_settings_defaults();
		$settings['values']['homepage']['show_featured_grid'] = false;
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
		$query = techzei_tt5_homepage_query_vars( array( 'posts_per_page' => 8, 'offset' => 0 ), $block, 2 );
		$this->assertSame( 8, $query['posts_per_page'] );
		$this->assertSame( 8, $query['offset'] );
		$this->assertSame( 0, $query['techzei_homepage_feed_base_offset'] );
	}

	public function test_homepage_ticker_excludes_lead_grid_story_ids() {
		$posts = self::factory()->post->create_many( 7 );
		update_option( 'sticky_posts', array() );
		$this->go_to( home_url( '/' ) );
		$featured = techzei_tt5_homepage_featured_ids();
		$ids      = techzei_tt5_homepage_ticker_posts();
		$html     = techzei_tt5_render_homepage_ticker_block(
			null,
			array( 'blockName' => 'core/latest-posts', 'attrs' => array( 'className' => 'tz-ticker-list' ) )
		);

		$this->assertCount( 5, techzei_tt5_homepage_featured_ids() );
		$this->assertSame( array(), array_values( array_intersect( $featured, $ids ) ) );
		$this->assertCount( 2, $ids );
		$this->assertStringContainsString( 'wp-block-latest-posts__list tz-ticker-list', $html );
		foreach ( $featured as $featured_id ) {
			$this->assertStringNotContainsString( get_permalink( $featured_id ), $html );
		}
	}

	public function test_homepage_ticker_category_setting_uses_the_selected_category() {
		$category = self::factory()->category->create();
		$other    = self::factory()->category->create();
		$selected = self::factory()->post->create_many( 6, array( 'post_category' => array( $category ) ) );
		self::factory()->post->create_many( 4, array( 'post_category' => array( $other ) ) );
		$settings = techzei_tt5_settings_defaults();
		$settings['values']['homepage']['headline_source']   = 'category';
		$settings['values']['homepage']['headline_category'] = $category;
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
		$this->go_to( home_url( '/' ) );

		$ids = techzei_tt5_homepage_ticker_posts();
		$this->assertNotEmpty( $ids );
		foreach ( $ids as $id ) {
			$this->assertContains( $id, $selected );
		}
	}

	public function test_homepage_sidebar_excludes_featured_and_current_feed_stories() {
		$posts = self::factory()->post->create_many( 24 );
		update_option( 'sticky_posts', array_slice( $posts, 0, 5 ) );
		$this->go_to( home_url( '/' ) );

		foreach ( array( 1, 2 ) as $page ) {
			$vars = techzei_tt5_homepage_query_vars(
				array( 'posts_per_page' => 5 ),
				new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'className' => 'tz-home-sidebar-list' ) ) ),
				$page
			);
			$this->assertSame( array(), array_values( array_intersect( $vars['post__in'], techzei_tt5_homepage_featured_ids() ) ) );
			$this->assertSame( array(), array_values( array_intersect( $vars['post__in'], techzei_tt5_homepage_feed_ids( $page ) ) ) );
		}
	}

	public function test_homepage_feed_pages_have_no_overlap_with_featured_on_or_off() {
		$posts = self::factory()->post->create_many( 26 );
		$sticky = array_slice( $posts, 0, 5 );
		update_option( 'sticky_posts', $sticky );
		$this->go_to( home_url( '/' ) );
		$settings = techzei_tt5_settings_defaults();

		foreach ( array( true, false ) as $featured_enabled ) {
			$settings['values']['homepage']['show_featured_grid'] = $featured_enabled;
			update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
			unset( $GLOBALS['techzei_tt5_homepage_feed_ids_1'], $GLOBALS['techzei_tt5_homepage_feed_ids_2'] );

			$page_one = techzei_tt5_homepage_feed_ids( 1 );
			$page_two = techzei_tt5_homepage_feed_ids( 2 );
			$feed_vars = techzei_tt5_homepage_query_vars(
				array( 'posts_per_page' => 8, 'post__not_in' => array() ),
				new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'className' => 'tz-feed' ) ) ),
				1
			);
			$this->assertCount( 8, $page_one );
			$this->assertCount( 8, $page_two );
			$this->assertSame( $sticky, $feed_vars['post__not_in'] );
			$this->assertSame( array(), array_values( array_intersect( $page_one, $sticky ) ) );
			$this->assertSame( array(), array_values( array_intersect( $page_one, $page_two ) ) );
			if ( $featured_enabled ) {
				$this->assertSame( array(), array_values( array_intersect( $page_one, techzei_tt5_homepage_featured_ids() ) ) );
			}
		}

		$id_query = techzei_tt5_homepage_query_vars(
			array( 'posts_per_page' => 8, 'post__not_in' => array() ),
			new WP_Block( array( 'blockName' => 'core/query', 'attrs' => array( 'queryId' => 12 ) ) ),
			1
		);
		$this->assertSame( $sticky, $id_query['post__not_in'] );
	}

	public function test_reddit_share_setting_migrates_only_the_previous_default() {
		$old = techzei_tt5_settings_defaults();
		$old['version'] = 3;
		$old['values']['articles']['share_destinations'] = array( 'x', 'facebook', 'linkedin', 'whatsapp' );
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $old );
		$this->assertSame( array( 'x', 'facebook', 'linkedin', 'whatsapp', 'reddit' ), techzei_tt5_get_setting( 'articles', 'share_destinations' ) );

		$old['values']['articles']['share_destinations'] = array( 'whatsapp', 'x' );
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $old );
		$this->assertSame( array( 'x', 'whatsapp' ), techzei_tt5_get_setting( 'articles', 'share_destinations' ) );

		$current = techzei_tt5_settings_defaults();
		$current['values']['articles']['share_destinations'] = array( 'whatsapp' );
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $current );
		$this->assertSame( array( 'whatsapp' ), techzei_tt5_get_setting( 'articles', 'share_destinations' ) );
	}

	public function test_reddit_share_url_and_icon_are_available() {
		$post_id = self::factory()->post->create();
		$this->go_to( get_permalink( $post_id ) );
		$data = techzei_tt5_share_destination_data();
		$this->assertStringStartsWith( 'https://www.reddit.com/submit?url=', $data['reddit']['url'] );
		$this->assertStringContainsString( 'title=', $data['reddit']['url'] );
		$this->assertStringContainsString( '<svg', techzei_tt5_share_icon( 'reddit' ) );
		$this->assertStringContainsString( 'tz-share-reddit', techzei_tt5_render_share_links() );
		$mobile = techzei_tt5_render_share_links( true );
		$this->assertStringContainsString( 'tz-share-reddit', $mobile );
		$this->assertSame( 1, preg_match( '/<a class="tz-share-([^"]+)"/', $mobile, $matches ) );
		$this->assertSame( 'whatsapp', $matches[1] );
	}

	public function test_share_urls_use_decoded_plain_text_titles() {
		$post_id = self::factory()->post->create();
		$this->go_to( get_permalink( $post_id ) );
		$filtered_title = function ( $title, $id ) use ( $post_id ) {
			return (int) $id === (int) $post_id ? 'Canva&#8217;s &amp; Craft <em>guide</em>' : $title;
		};
		add_filter( 'the_title', $filtered_title, 99, 2 );

		try {
			$data = techzei_tt5_share_destination_data();
		} finally {
			remove_filter( 'the_title', $filtered_title, 99 );
		}

		foreach ( array( 'x' => 'text', 'reddit' => 'title' ) as $destination => $parameter ) {
			parse_str( wp_parse_url( $data[ $destination ]['url'], PHP_URL_QUERY ), $query );
			$this->assertSame( 'Canva’s & Craft guide', $query[ $parameter ] );
		}

		parse_str( wp_parse_url( $data['whatsapp']['url'], PHP_URL_QUERY ), $whatsapp_query );
		$this->assertStringStartsWith( 'Canva’s & Craft guide https://', $whatsapp_query['text'] );
	}

	public function test_related_ids_are_cached_and_sidebar_excludes_in_flow_results() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$tag      = self::factory()->term->create( array( 'taxonomy' => 'post_tag', 'name' => 'iPhone' ) );
		$current  = self::factory()->post->create( array( 'post_category' => array( $category ), 'tags_input' => array( $tag ) ) );
		$related  = self::factory()->post->create_many( 5, array( 'post_category' => array( $category ), 'tags_input' => array( $tag ) ) );
		go_to( get_permalink( $current ) );
		techzei_tt5_invalidate_editorial_cache();
		$GLOBALS['techzei_tt5_editorial_query_count'] = 0;

		$first = techzei_tt5_related_story_ids( $current, 3 );
		$queries_after_first = techzei_tt5_editorial_query_count();
		$second = techzei_tt5_related_story_ids( $current, 3 );

		$this->assertSame( $first, $second );
		$this->assertGreaterThanOrEqual( 1, $queries_after_first );
		$this->assertSame( $queries_after_first, techzei_tt5_editorial_query_count() );
		$this->assertNotContains( $current, $first );
		$this->assertNotEmpty( array_intersect( $first, $related ) );

		techzei_tt5_related_stories();
		$topic_html = techzei_tt5_more_in_topic();
		foreach ( $first as $post_id ) {
			$this->assertStringNotContainsString( get_permalink( $post_id ), $topic_html );
		}
	}

	public function test_more_in_topic_prioritizes_shared_tags_and_omits_duplicates_and_weak_category_matches() {
		$news     = self::factory()->category->create( array( 'name' => 'News', 'slug' => 'news' ) );
		$rbi_tag  = self::factory()->term->create( array( 'taxonomy' => 'post_tag', 'name' => 'RBI' ) );
		$repo_tag = self::factory()->term->create( array( 'taxonomy' => 'post_tag', 'name' => 'Repo Rate' ) );
		$trai_tag = self::factory()->term->create( array( 'taxonomy' => 'post_tag', 'name' => 'TRAI' ) );
		$current  = self::factory()->post->create(
			array(
				'post_title'    => 'RBI cuts repo rate: what borrowers should know',
				'post_category' => array( $news ),
				'tags_input'    => array( $rbi_tag, $repo_tag ),
			)
		);
		$duplicate_of_current = self::factory()->post->create(
			array(
				'post_title'    => 'RBI cuts repo rate: what borrowers should know today',
				'post_category' => array( $news ),
				'tags_input'    => array( $rbi_tag, $repo_tag ),
			)
		);
		$best_match = self::factory()->post->create(
			array(
				'post_title'    => 'RBI cuts repo rate as inflation cools',
				'post_category' => array( $news ),
				'tags_input'    => array( $rbi_tag, $repo_tag ),
			)
		);
		$near_duplicate_of_best = self::factory()->post->create(
			array(
				'post_title'    => 'RBI cuts repo rate while inflation cools',
				'post_category' => array( $news ),
				'tags_input'    => array( $rbi_tag, $repo_tag ),
			)
		);
		$weak_category_match = self::factory()->post->create(
			array(
				'post_title'    => 'TRAI updates broadband rules for providers',
				'post_category' => array( $news ),
				'tags_input'    => array( $trai_tag ),
			)
		);

		techzei_tt5_invalidate_editorial_cache();
		$ids = techzei_tt5_more_in_topic_ids( $current, array( $news ), array( $rbi_tag, $repo_tag ), 4, array( $current ) );

		$this->assertCount( 1, $ids );
		$this->assertContains( $ids[0], array( $best_match, $near_duplicate_of_best ) );
		$this->assertNotContains( $duplicate_of_current, $ids );
		$this->assertNotContains( $weak_category_match, $ids );
		$this->assertTrue( techzei_tt5_topic_titles_are_near_duplicates( get_the_title( $duplicate_of_current ), get_the_title( $current ) ) );
		$this->assertFalse( techzei_tt5_topic_titles_are_near_duplicates( 'TRAI broadband rule update', 'RBI repo rate decision' ) );
	}

	public function test_toc_ids_are_unique_and_match_rendered_headings() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$content  = '<h2>Repeat</h2><h3 id="manual">Repeat</h3><h2 id="manual">Café setup</h2><h3 id="bad id">⚙</h3>';
		$post_id  = self::factory()->post->create( array( 'post_category' => array( $category ), 'post_content' => $content ) );
		go_to( get_permalink( $post_id ) );
		$items = techzei_tt5_article_toc_items( $post_id );
		$ids   = wp_list_pluck( $items, 'id' );

		$this->assertCount( count( $ids ), array_unique( $ids ) );
		$this->assertSame( 'manual', $ids[1] );
		$this->assertSame( 'manual-2', $ids[2] );
		$this->assertNotSame( '', $ids[3] );

		$rendered = techzei_tt5_add_article_toc_ids( $content, array() );
		preg_match_all( '/<h[23][^>]*\bid="([^"]+)"/i', $rendered, $matches );
		$this->assertSame( $ids, $matches[1] );
	}

	public function test_toc_omits_faq_questions_but_preserves_their_heading_ids() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$content  = '<h2>Setup</h2><h3>Prepare the device</h3><h2 id="faq">Frequently Asked Questions</h2><h3 id="faq-question-one">Can I use this offline?</h3><h3>How long does it take?</h3><h2>Next steps</h2><h3>Keep your recovery method current</h3>';
		$post_id  = self::factory()->post->create( array( 'post_category' => array( $category ), 'post_content' => $content ) );
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		try {
			$toc_items     = techzei_tt5_article_toc_items( $post_id );
			$heading_items = techzei_tt5_article_toc_heading_items( $post_id );
			$this->assertSame(
				array( 'Setup', 'Prepare the device', 'Frequently Asked Questions', 'Next steps', 'Keep your recovery method current' ),
				wp_list_pluck( $toc_items, 'label' )
			);
			$this->assertCount( 7, $heading_items );

			$rendered = techzei_tt5_add_article_toc_ids( $content, array() );
			preg_match_all( '/<h[23][^>]*\bid="([^\"]+)"/i', $rendered, $matches );
			$this->assertSame( wp_list_pluck( $heading_items, 'id' ), $matches[1] );
			$this->assertStringContainsString( 'id="faq-question-one"', $rendered );
			$this->assertStringContainsString( 'id="how-long-does-it-take"', $rendered );
		} finally {
			wp_reset_postdata();
		}
	}

	public function test_short_faq_guide_keeps_heading_ids_when_toc_is_too_short_to_render() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$content  = '<h2>Setup</h2><h2>FAQ</h2><h3>Can I use this offline?</h3>';
		$post_id  = self::factory()->post->create( array( 'post_category' => array( $category ), 'post_content' => $content ) );
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		try {
			$this->assertFalse( techzei_tt5_should_show_article_toc( $post_id ) );
			$this->assertTrue( techzei_tt5_should_add_article_toc_ids( $post_id ) );
			$this->assertSame( '', techzei_tt5_article_toc() );

			$rendered = techzei_tt5_add_article_toc_ids( $content, array() );
			$this->assertStringContainsString( '<h2 id="setup">', $rendered );
			$this->assertStringContainsString( '<h2 id="faq">', $rendered );
			$this->assertStringContainsString( '<h3 id="can-i-use-this-offline">', $rendered );
		} finally {
			wp_reset_postdata();
		}
	}

	public function test_toc_is_collapsed_by_default_and_can_be_expanded_in_the_sidebar() {
		$category = self::factory()->category->create( array( 'name' => 'How To', 'slug' => 'how-to' ) );
		$post_id  = self::factory()->post->create(
			array(
				'post_category' => array( $category ),
				'post_content'  => '<h2>First</h2><h2>Second</h2><h2>Third</h2>',
			)
		);
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		try {
			$this->assertStringContainsString( '<details><summary>', techzei_tt5_article_toc() );
			$this->assertStringContainsString( '<details open><summary>', techzei_tt5_article_toc( array( 'expanded' => '1' ) ) );
			$this->assertStringContainsString( '<details open><summary>', do_shortcode( '[techzei_article_toc expanded="yes"]' ) );
		} finally {
			wp_reset_postdata();
		}
	}

	public function test_settings_update_invalidates_discovery_namespace() {
		$before = techzei_tt5_editorial_cache_version();
		update_option( TECHZEI_TT5_SETTINGS_OPTION, techzei_tt5_settings_defaults() );
		$this->assertGreaterThan( $before, techzei_tt5_editorial_cache_version() );
	}

	public function test_featured_image_has_one_registered_default_processor() {
		$this->assertSame( 10, has_filter( 'render_block_core/post-featured-image', 'techzei_tt5_process_featured_image' ) );
		$this->assertFalse( has_filter( 'render_block_core/post-featured-image', 'techzei_tt5_prioritize_article_hero' ) );
		$this->assertFalse( has_filter( 'render_block_core/post-featured-image', 'techzei_tt5_ensure_featured_image_alt' ) );
		$this->assertFalse( has_filter( 'render_block_core/post-featured-image', 'techzei_tt5_optimize_card_images' ) );
	}

	public function test_legacy_shortcodes_remain_registered() {
		foreach ( array( 'column', 'alert', 'button', 'pullquote', 'hr', 'attention' ) as $shortcode ) {
			$this->assertArrayHasKey( $shortcode, $GLOBALS['shortcode_tags'] );
		}
	}
}
