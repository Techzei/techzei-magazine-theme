<?php
/**
 * Techzei Magazine Theme bootstrap.
 *
 * @package Techzei_TT5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_theme_file_path( 'inc/setup.php' );
require get_theme_file_path( 'inc/mega-menu.php' );
require get_theme_file_path( 'inc/settings.php' );
require get_theme_file_path( 'inc/editorial.php' );
require get_theme_file_path( 'inc/article-components.php' );
require get_theme_file_path( 'inc/review-components.php' );
require get_theme_file_path( 'inc/authors.php' );
require get_theme_file_path( 'inc/legacy-shortcodes.php' );
require get_theme_file_path( 'inc/code-blocks.php' );
require get_theme_file_path( 'inc/seo.php' );
require get_theme_file_path( 'inc/design-system.php' );
require get_theme_file_path( 'inc/editorial-card.php' );
require get_theme_file_path( 'inc/home-redesign.php' );
require get_theme_file_path( 'inc/home-freshness.php' );
require get_theme_file_path( 'inc/archive.php' );
require get_theme_file_path( 'inc/experience-controls.php' );
require get_theme_file_path( 'inc/adsense.php' );

/**
 * Add the body contract used to hide the optional article discovery rail on
 * mobile without changing the Site Editor's desktop composition.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function techzei_tt5_add_mobile_discovery_class( $classes ) {
	if ( is_singular( 'post' ) && function_exists( 'techzei_tt5_get_setting' ) && ! techzei_tt5_get_setting( 'sidebar', 'mobile_discovery', true ) ) {
		$classes[] = 'tz-mobile-sidebar-off';
	}
	if ( is_singular( 'post' ) && function_exists( 'techzei_tt5_get_setting' ) && function_exists( 'techzei_tt5_has_enabled_share_destinations' ) && techzei_tt5_get_setting( 'articles', 'share_links', true ) && techzei_tt5_get_setting( 'articles', 'mobile_share_dock', true ) && techzei_tt5_has_enabled_share_destinations() ) {
		$classes[] = 'tz-mobile-share-dock-on';
	}

	return $classes;
}
add_filter( 'body_class', 'techzei_tt5_add_mobile_discovery_class' );

/**
 * Add the optional centered-logo header contract without replacing the logo
 * or header composition owned by the Site Editor.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function techzei_tt5_add_logo_alignment_class( $classes ) {
	if ( function_exists( 'techzei_tt5_get_setting' ) && 'center' === techzei_tt5_get_setting( 'header', 'logo_alignment', 'left' ) ) {
		$classes[] = 'tz-logo-center';
	}

	return $classes;
}
add_filter( 'body_class', 'techzei_tt5_add_logo_alignment_class' );
