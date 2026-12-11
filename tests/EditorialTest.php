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
