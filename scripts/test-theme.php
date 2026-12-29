<?php
/**
 * Focused, dependency-free quality checks for the theme and release gate.
 *
 * @package Techzei_TT5
 */

declare( strict_types=1 );

require_once __DIR__ . '/validate-theme.php';

function techzei_quality_assert( bool $condition, string $message, array &$failures ): void {
	if ( ! $condition ) {
		$failures[] = $message;
	}
}

function techzei_quality_read( string $path, array &$failures ): string {
	$content = file_get_contents( $path );
	techzei_quality_assert( false !== $content, 'Unable to read ' . $path . '.', $failures );

	return false === $content ? '' : $content;
}

function techzei_quality_image_conflicts( string $html ): array {
	$failures = array();
	preg_match_all( '/<img\b[^>]*>/i', $html, $images );

	foreach ( $images[0] as $image ) {
		$loading  = '';
		$priority = '';
		if ( preg_match( '/\bloading\s*=\s*["\']([^"\']*)["\']/i', $image, $match ) ) {
			$loading = strtolower( $match[1] );
		}
		if ( preg_match( '/\bfetchpriority\s*=\s*["\']([^"\']*)["\']/i', $image, $match ) ) {
			$priority = strtolower( $match[1] );
		}
		if ( 'lazy' === $loading && 'high' === $priority ) {
			$failures[] = 'Image has both loading="lazy" and fetchpriority="high".';
		}
	}

	return $failures;
}

$root     = dirname( __DIR__ );
$failures = array();

// Keep shipped topic-navigation defaults aligned and prevent known stale routes.
$expected_topic_links = array(
	'Phones'  => '/topics/phones/',
	'Apple'   => '/topics/apple/',
	'Android' => '/topics/android/',
	'Gaming'  => '/topics/gaming/',
	'Reviews' => '/topics/review/',
	'How To'  => '/topics/how-to/',
);
foreach ( array( 'topic-nav.html', 'discovery-sidebar.html' ) as $topic_part ) {
	$part_content = techzei_quality_read( $root . '/parts/' . $topic_part, $failures );
	foreach ( $expected_topic_links as $label => $url ) {
		$link = sprintf( '"label":"%s","url":"%s"', $label, $url );
		techzei_quality_assert( false !== strpos( $part_content, $link ), $topic_part . ' is missing the expected ' . $label . ' topic link.', $failures );
	}
	foreach ( array( '/topics/mac/', '/topics/cryptocurrency/', '/topics/explainer/', '/topics/startup/' ) as $stale_url ) {
		techzei_quality_assert( false === strpos( $part_content, '"url":"' . $stale_url . '"' ), $topic_part . ' still links to stale topic URL ' . $stale_url . '.', $failures );
	}
}

// Every shipped story card keeps its image decorative and the title link primary.
foreach ( array( '404.html', 'author.html', 'front-page.html', 'home.html', 'index.html', 'search.html' ) as $template ) {
	$template_content = techzei_quality_read( $root . '/templates/' . $template, $failures );
	preg_match_all( '/<!--\s*wp:post-featured-image\s+(\{[^\n]*?\})\s*\/-->/u', $template_content, $image_blocks );
	techzei_quality_assert( ! empty( $image_blocks[1] ), $template . ' should include a story-card image block.', $failures );
	foreach ( $image_blocks[1] as $attributes_json ) {
		$attributes = json_decode( $attributes_json, true );
		techzei_quality_assert( is_array( $attributes ) && array_key_exists( 'isLink', $attributes ) && false === $attributes['isLink'], $template . ' contains a linked story image that duplicates the headline tab stop.', $failures );
	}
}

// The archive uses the shared server-rendered card, whose image is decorative.
$archive = techzei_quality_read( $root . '/templates/archive.html', $failures );
techzei_quality_assert( false !== strpos( $archive, 'wp:techzei/editorial-card' ), 'Archive should use the shared editorial card.', $failures );

$valid_fixture = techzei_quality_read( __DIR__ . '/fixtures/blocks/valid-nested.html', $failures );
techzei_quality_assert( empty( techzei_validate_block_markup( $valid_fixture, 'valid fixture' ) ), 'Valid nested block fixture was rejected.', $failures );

foreach ( array( 'mismatched-nesting.html', 'malformed-attributes.html' ) as $fixture ) {
	$content = techzei_quality_read( __DIR__ . '/fixtures/blocks/' . $fixture, $failures );
	techzei_quality_assert( ! empty( techzei_validate_block_markup( $content, $fixture ) ), 'Invalid block fixture was accepted: ' . $fixture, $failures );
}

$settings = techzei_quality_read( $root . '/inc/settings.php', $failures );
foreach ( array(
	'TECHZEI_TT5_SETTINGS_OPTION',
	"'header'   => array(",
	"'sticky_mobile'",
	"'logo_alignment'",
	"'homepage' => array(",
	"'headline_mode'",
	"'articles' => array(",
	"'default_layout'",
	"'related_stories'",
	"'breadcrumbs'",
	"'toc'",
	"'mobile_share_dock'",
	"'share_destinations'",
	"'sidebar'  => array(",
	"'sticky_modules' => true",
	"'sticky_modules'",
	"'more_in_topic'",
	"'newsletter_slot'",
	"'review_max_age'",
	"'review_category'",
	"'sanitize_callback' => 'techzei_tt5_settings_sanitize'",
	"add_action( 'admin_init', 'techzei_tt5_settings_register' )",
	"add_action( 'admin_menu', 'techzei_tt5_settings_menu' )",
	'does not reset templates',
) as $needle ) {
	techzei_quality_assert( false !== strpos( $settings, $needle ), 'Settings contract is missing: ' . $needle, $failures );
}
$resolver_start = strpos( $settings, 'function techzei_tt5_get_settings' );
$resolver_end   = strpos( $settings, 'function techzei_tt5_get_setting( ', (int) $resolver_start );
$resolver       = false !== $resolver_start && false !== $resolver_end ? substr( $settings, $resolver_start, $resolver_end - $resolver_start ) : '';
techzei_quality_assert( '' !== $resolver && 1 !== preg_match( '/\b(?:add|update|delete)_option\s*\(/', $resolver ), 'Settings resolver must remain read-only.', $failures );

$setup = techzei_quality_read( $root . '/inc/setup.php', $failures );
foreach ( array( 'WP_HTML_Tag_Processor', "'fetchpriority'", "remove_attribute( 'fetchpriority' )", "'article-hero'", "'homepage-lead'", 'query_loop_block_query_vars', 'techzei_tt5_homepage_more_to_read_ids', "'tz-home-sidebar-list'", "'tz-ticker-list'" ) as $needle ) {
	techzei_quality_assert( false !== strpos( $setup, $needle ), 'Image handling contract is missing: ' . $needle, $failures );
}
techzei_quality_assert( 1 === preg_match( '/if \( \'lazy\' === strtolower\(.*?remove_attribute\( \'fetchpriority\' \)/s', $setup ), 'Image handling must remove high priority from lazy images.', $failures );
$image_source = $setup . techzei_quality_read( $root . '/inc/editorial.php', $failures );
techzei_quality_assert( 0 === preg_match( '/<img\b[^>]*loading=["\']lazy["\'][^>]*fetchpriority=["\']high["\']/i', $image_source ), 'Theme source contains a lazy/high image combination.', $failures );
$valid_images = techzei_quality_read( __DIR__ . '/fixtures/images-valid.html', $failures );
$invalid_images = techzei_quality_read( __DIR__ . '/fixtures/images-invalid.html', $failures );
techzei_quality_assert( empty( techzei_quality_image_conflicts( $valid_images ) ), 'Valid image invariant fixture was rejected.', $failures );
techzei_quality_assert( ! empty( techzei_quality_image_conflicts( $invalid_images ) ), 'Invalid image invariant fixture was accepted.', $failures );

$legacy = techzei_quality_read( $root . '/inc/legacy-shortcodes.php', $failures );
$legacy_fixture = json_decode( techzei_quality_read( __DIR__ . '/fixtures/legacy-shortcodes.json', $failures ), true );
techzei_quality_assert( JSON_ERROR_NONE === json_last_error() && is_array( $legacy_fixture ), 'Legacy shortcode fixture is not valid JSON.', $failures );
foreach ( $legacy_fixture['shortcodes'] ?? array() as $shortcode ) {
	techzei_quality_assert( false !== strpos( $legacy, "add_shortcode( '" . $shortcode . "'" ), 'Legacy shortcode registration is missing: ' . $shortcode, $failures );
}
foreach ( array( 'shortcode_atts', 'shortcode_unautop', 'wp_kses_post', 'esc_url', 'sanitize_key', 'noopener noreferrer' ) as $needle ) {
	techzei_quality_assert( false !== strpos( $legacy, $needle ), 'Legacy shortcode safety contract is missing: ' . $needle, $failures );
}
techzei_quality_assert( count( $legacy_fixture['cases'] ?? array() ) >= 5, 'Legacy shortcode fixture coverage is too small.', $failures );

$theme_json = json_decode( techzei_quality_read( $root . '/theme.json', $failures ), true );
techzei_quality_assert( JSON_ERROR_NONE === json_last_error() && is_array( $theme_json ), 'Theme metadata is not valid JSON for layout checks.', $failures );
$template_names = array();
foreach ( $theme_json['customTemplates'] ?? array() as $template ) {
	if ( isset( $template['name'] ) ) {
		$template_names[] = $template['name'];
	}
}
techzei_quality_assert( in_array( 'single-with-sidebar', $template_names, true ) && in_array( 'single-no-sidebar', $template_names, true ), 'Both explicit article templates must remain registered.', $failures );
techzei_quality_assert( false !== strpos( $setup, 'get_page_template_slug' ) && false !== strpos( $setup, "! \$selected_template || 'default' === \$selected_template" ), 'Layout precedence check is missing the explicit-template guard.', $failures );

$editorial = techzei_quality_read( $root . '/inc/editorial.php', $failures );
$code_styles = techzei_quality_read( $root . '/assets/css/code-blocks.css', $failures );
$header    = techzei_quality_read( $root . '/parts/header.html', $failures );
$style     = techzei_quality_read( $root . '/style.css', $failures );
$script    = techzei_quality_read( $root . '/assets/js/navigation-fallback.js', $failures );
foreach ( array( 'techzei_more_in_topic', 'techzei_breadcrumbs', 'techzei_article_toc', 'techzei_mobile_share_dock', 'techzei_tt5_related_freshness_date_query', 'WP_HTML_Tag_Processor' ) as $needle ) {
	techzei_quality_assert( false !== strpos( $editorial, $needle ), 'Article discovery contract is missing: ' . $needle, $failures );
}
techzei_quality_assert( false !== strpos( $header, 'data-tz-reading-progress' ), 'Header is missing the article reading-progress marker.', $failures );
techzei_quality_assert( false !== strpos( $header, 'tz-search-close-icon' ), 'Header is missing the animated search close icon.', $failures );
techzei_quality_assert( false !== strpos( $settings, "'logo_alignment' => array( 'left', 'center' )" ), 'Logo alignment allowlist is missing.', $failures );
techzei_quality_assert( false !== strpos( $style, '.tz-logo-center .tz-masthead' ), 'Centered logo styling is missing.', $failures );
techzei_quality_assert( false !== strpos( $style, '.tz-masthead .tz-header-search.wp-block-search' ) && false !== strpos( $style, 'html:not(.tz-js) .tz-masthead .tz-header-search.wp-block-search' ) && false !== strpos( $style, 'html:not(.tz-js) .tz-search-toggle' ), 'Search must be icon-first with a no-JavaScript fallback.', $failures );
techzei_quality_assert( false === strpos( $style, '.tz-js .tz-masthead .tz-header-search' ), 'The collapsed search header must not depend on .tz-js; critical-CSS tools drop those rules and cause a layout shift.', $failures );
techzei_quality_assert( false !== strpos( $setup, 'tz-article-toc-sidebar-part' ) && false !== strpos( $setup, 'Saved Site Editor sidebar parts' ), 'Saved sidebar templates must receive the article TOC compatibility fallback.', $failures );
techzei_quality_assert( false !== strpos( $setup, "'tz-sticky-sidebar-modules-off'" ) && false !== strpos( $setup, "techzei_tt5_get_setting( 'sidebar', 'sticky_modules', true )" ), 'The sticky sidebar master setting must disable selected modules through a body class.', $failures );
techzei_quality_assert( false !== strpos( $script, 'initReadingProgress' ) && false !== strpos( $script, 'requestAnimationFrame' ), 'Motion script is missing the reading-progress frame loop.', $failures );
techzei_quality_assert( false !== strpos( $script, 'prefers-reduced-motion' ), 'Motion script is missing reduced-motion detection.', $failures );
techzei_quality_assert( false !== strpos( $style, '.tz-reading-progress' ) && false !== strpos( $style, '.tz-motion-reveal' ), 'Motion styles are missing progress or reveal states.', $failures );
techzei_quality_assert( false === strpos( $style, 'body:not(.tz-sticky-sidebar-modules-off) .tz-article-sidebar .tz-more-in-topic' ) && false !== strpos( $style, '.tz-article-sidebar .tz-sticky-sidebar-module' ) && false !== strpos( $style, '@media (min-width: 901px)' ) && false !== strpos( $style, 'body:not(.tz-sticky-sidebar-modules-off)' ) && false !== strpos( $style, 'background: var(--tz-paper);' ), 'Only opted-in sidebar groups may stick, with an opaque background and master-switch guard.', $failures );
techzei_quality_assert( false !== strpos( $style, '.tz-article-sidebar .tz-sticky-sidebar-module' ) && false !== strpos( $style, 'position: static;' ), 'Sticky sidebar groups must return to normal flow on mobile.', $failures );
foreach ( array( 'article-sidebar.html', 'article-toc.html', 'article-toc-sidebar.html', 'breadcrumbs.html', 'mobile-share-dock.html', 'newsletter-cta.html', 'follow-techzei.html' ) as $part ) {
	techzei_quality_assert( is_file( $root . '/parts/' . $part ), 'Article discovery template part is missing: ' . $part, $failures );
}
$article_sidebar = techzei_quality_read( $root . '/parts/article-sidebar.html', $failures );
$follow_sidebar  = techzei_quality_read( $root . '/parts/follow-techzei.html', $failures );
techzei_quality_assert( false !== strpos( $article_sidebar, 'tz-sidebar-reviews' ) && false === strpos( $article_sidebar, 'tz-sidebar-reviews tz-sticky-sidebar-module' ), 'Latest reviews must remain in flow so the list cannot obscure sticky modules.', $failures );
techzei_quality_assert( false !== strpos( $follow_sidebar, 'tz-sidebar-follow tz-sticky-sidebar-module' ), 'Follow Techzei must be one of the explicitly sticky sidebar modules.', $failures );
techzei_quality_assert( false === strpos( $article_sidebar, 'tz-sidebar-latest-module tz-sticky-sidebar-module' ), 'The long Latest stories list must remain non-sticky.', $failures );

techzei_quality_assert( 1 === preg_match( "/add_filter\\( 'render_block_core\\/post-featured-image', 'techzei_tt5_process_featured_image', 10, 2 \\)/", $setup ), 'Featured-image processing must have one default registration.', $failures );
techzei_quality_assert( 0 === preg_match( "/add_filter\\( 'render_block_core\\/post-featured-image', 'techzei_tt5_(?:prioritize_article_hero|ensure_featured_image_alt|optimize_card_images)'/", $setup ), 'Historical featured-image callbacks must remain callable without duplicate registrations.', $failures );
techzei_quality_assert( false !== strpos( $editorial, 'techzei_tt5_editorial_ids_cache_get' ) && false !== strpos( $editorial, 'techzei_tt5_invalidate_editorial_cache' ), 'Editorial ID-list caching and invalidation are missing.', $failures );
techzei_quality_assert( false !== strpos( $editorial, 'techzei_tt5_inflow_related_exclusions' ) && false !== strpos( $editorial, "'post__not_in' => " . '$exclude' ), 'In-flow related IDs must be excluded from the topic module.', $failures );
techzei_quality_assert( false === strpos( $editorial, "'loading' => 'lazy', 'fetchpriority' => 'high'" ), 'Editorial images must not declare lazy loading and high fetch priority together.', $failures );
foreach ( array( 'data-lang', 'token.keyword', 'token.string', 'token.comment', 'token.function', 'token.number', 'token.inserted', 'token.deleted' ) as $needle ) {
	techzei_quality_assert( false !== strpos( $code_styles, $needle ), 'Code-block syntax styling is missing: ' . $needle, $failures );
}

$release_workflow = techzei_quality_read( $root . '/.github/workflows/release-theme.yml', $failures );
$quality_workflow = techzei_quality_read( $root . '/.github/workflows/quality.yml', $failures );
techzei_quality_assert( false !== strpos( $release_workflow, "types: [published]" ), 'Release packaging must remain limited to published releases.', $failures );
techzei_quality_assert( false !== strpos( $release_workflow, 'gh release upload' ), 'Published release workflow must attach the ZIP.', $failures );
techzei_quality_assert( false !== strpos( $release_workflow, 'package-theme.sh' ), 'Release workflow must use the packaging integrity helper.', $failures );
techzei_quality_assert( false !== strpos( $quality_workflow, 'push:' ) && false !== strpos( $quality_workflow, 'pull_request:' ), 'Quality workflow must run on pushes and pull requests.', $failures );
techzei_quality_assert( is_file( $root . '/scripts/package-theme.sh' ), 'Packaging helper is missing.', $failures );

if ( empty( $failures ) ) {
	echo "Focused theme quality checks passed.\n";
	exit( 0 );
}

fwrite( STDERR, implode( "\n", $failures ) . "\n" );
exit( 1 );
