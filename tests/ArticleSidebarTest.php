<?php
/** Article sidebar WordPress integration tests. */

if ( ! class_exists( 'WP_UnitTestCase' ) ) {
	return;
}

class Techzei_Article_Sidebar_Test extends WP_UnitTestCase {
	public function test_review_category_falls_back_to_existing_slug() {
		$review = self::factory()->category->create( array( 'name' => 'Reviews', 'slug' => 'reviews' ) );
		$settings = techzei_tt5_settings_defaults();
		$settings['values']['sidebar']['review_category'] = 0;
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
		techzei_tt5_settings_invalidate_cache();
		$this->assertSame( $review, techzei_tt5_review_category_id() );

		$chosen = self::factory()->category->create();
		$settings['values']['sidebar']['review_category'] = $chosen;
		update_option( TECHZEI_TT5_SETTINGS_OPTION, $settings );
		techzei_tt5_settings_invalidate_cache();
		$this->assertSame( $chosen, techzei_tt5_review_category_id() );
	}

	public function test_review_scores_are_optional_and_bounded() {
		$ids = self::factory()->post->create_many( 3 );
		$score_filter = static function ( $score, $id ) use ( $ids ) {
			return $id === $ids[0] ? 8.5 : ( $id === $ids[1] ? 11 : null );
		};
		add_filter( 'techzei_tt5_home_v2_review_score', $score_filter, 10, 2 );
		try {
			$html = techzei_tt5_render_story_list( array_map( 'get_post', $ids ), 'tz-latest-reviews', 'Reviews', 'Latest reviews' );
			$this->assertSame( 1, substr_count( $html, 'tz-sidebar-review-score' ) );
			$this->assertStringContainsString( '/10', $html );
		} finally {
			remove_filter( 'techzei_tt5_home_v2_review_score', $score_filter, 10 );
		}
	}
}
