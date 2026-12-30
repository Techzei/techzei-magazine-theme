<?php
/** Standalone placement contracts and HTML fixture for browser tests. */
if ( 'cli' !== PHP_SAPI ) { exit; }
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function absint( $v ) { return abs( (int) $v ); }
function get_category_by_slug( $slug ) { return false; }
function __( $s, $d ) { return $s; }
function esc_html__( $s, $d ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $s, $d ) { return esc_html__( $s, $d ); }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return esc_attr( $s ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $s ) ); }
function is_admin() { return false; }
function wp_doing_ajax() { return false; }
function is_feed() { return false; }
function is_search() { return false; }
function is_404() { return false; }
function is_user_logged_in() { return ! empty( $GLOBALS['logged_in'] ); }
function is_front_page() { return 'home' === $GLOBALS['route']; }
function is_category() { return 'category' === $GLOBALS['route']; }
function is_singular( $type = null ) { return 'article' === $GLOBALS['route']; }
function get_queried_object_id() { return 42; }
function apply_filters( $name, $value ) { return $value; }
function get_theme_file_uri( $p ) { return $p; }
function get_theme_file_path( $p ) { return __DIR__ . '/../' . $p; }
function wp_enqueue_style( ...$args ) { $GLOBALS['styles'][] = $args[0]; }
function wp_enqueue_script( ...$args ) { $GLOBALS['scripts'][] = $args[0]; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function wp_html_split( $s ) { return preg_split( '~(<[^>]+>)~', $s, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ); }
require __DIR__ . '/../inc/settings.php';
require __DIR__ . '/../inc/adsense.php';
function tz_ad_assert( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } }
$GLOBALS['route'] = 'home';
$ads = array( 'enabled' => false, 'placeholder' => false, 'hide_logged_in' => true, 'publisher' => '', 'below_hero' => '', 'home_feed' => '', 'article_content' => '', 'article_sidebar' => '', 'archive_feed' => '', 'below_article' => '', 'excluded_pages' => '' );
$GLOBALS['techzei_tt5_settings_resolved_cache'] = array( 'ads' => $ads );
tz_ad_assert( '' === techzei_tt5_ad_slot( 'below_hero' ), 'Disabled ads rendered.' );
tz_ad_assert( '' === techzei_tt5_ads_setting_value( 'publisher', '<script>' ) && '' === techzei_tt5_ads_setting_value( 'home_feed', '1x' ), 'Invalid ID accepted.' );
$ads['enabled'] = true;
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
tz_ad_assert( '' === techzei_tt5_ad_slot( 'below_hero' ), 'Unconfigured ads rendered.' );
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads']['placeholder'] = true;
tz_ad_assert( false !== strpos( techzei_tt5_ad_slot( 'below_hero' ), 'tz-ad-placeholder' ), 'Unconfigured preview missing.' );
unset( $GLOBALS['techzei_tt5_ad_counts'] );
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads']['placeholder'] = false;
$ads['publisher'] = 'ca-pub-' . str_repeat( '1', 16 );
foreach ( array( 'below_hero', 'home_feed', 'article_content', 'article_sidebar', 'archive_feed', 'below_article' ) as $key ) { $ads[ $key ] = '1234567890'; }
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
$GLOBALS['logged_in'] = true;
tz_ad_assert( '' === techzei_tt5_ad_slot( 'below_hero' ), 'Logged-in ad rendered.' );
$GLOBALS['logged_in'] = false;
$GLOBALS['scripts'] = array();
foreach ( techzei_tt5_ads_placements() as $placement ) {
	tz_ad_assert( true === techzei_tt5_settings_defaults()['values']['ads'][ $placement . '_enabled' ], 'Placement switch must default on.' );
}
$ads['nav_banner'] = $ads['home_sections'] = $ads['home_sidebar'] = '1234567890';
$ads['nav_banner_enabled'] = false;
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
tz_ad_assert( '' === techzei_tt5_ad_slot( 'nav_banner' ), 'Disabled placement rendered.' );
$ads['nav_banner_enabled'] = true;
$GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
tz_ad_assert( false !== strpos( techzei_tt5_ads_navigation( '<header></header>', array( 'attrs' => array( 'slug' => 'header' ) ) ), 'tz-ad-slot--nav-banner' ), 'Navigation banner missing.' );
tz_ad_assert( '<header></header>' === techzei_tt5_ads_navigation( '<header></header>', array( 'attrs' => array( 'slug' => 'footer' ) ) ), 'Unrelated template changed.' );
tz_ad_assert( false !== strpos( techzei_tt5_ad_slot( 'home_sections' ), 'tz-ad-slot--home-sections' ), 'Section placement missing.' );
tz_ad_assert( false !== strpos( techzei_tt5_ad_slot( 'home_sidebar' ), 'tz-ad-slot--home-sidebar' ), 'Homepage sidebar placement missing.' );
unset( $GLOBALS['techzei_tt5_ad_counts'] );
tz_ad_assert( false !== strpos( techzei_tt5_ad_slot( 'below_hero' ), 'adsbygoogle' ), 'Live markup missing.' );
techzei_tt5_ad_slot( 'home_feed' ); techzei_tt5_ad_slot( 'home_feed' );
tz_ad_assert( '' === techzei_tt5_ad_slot( 'home_feed' ) && 1 === count( array_unique( $GLOBALS['scripts'] ) ), 'Homepage cap or script handle failed.' );
$GLOBALS['route'] = 'article'; unset( $GLOBALS['techzei_tt5_ad_counts'] );
$GLOBALS['scripts'] = array();
$ads['placeholder'] = true; $GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
$short = '<h2>First section</h2>' . str_repeat( '<p>Short paragraph.</p>', 3 ) . '<h2>Second section</h2><p>' . str_repeat( 'word ', 410 ) . '</p>';
$short_html = techzei_tt5_ads_insert_paragraphs( $short );
tz_ad_assert( false !== strpos( $short_html, 'tz-ad-slot--article-content' ) && strpos( $short_html, 'tz-ad-slot--article-content' ) < strpos( $short_html, '<h2>Second section' ), 'Short paragraphs should finish the first section.' );
unset( $GLOBALS['techzei_tt5_ad_counts'] );
$paragraph = '<p>' . str_repeat( 'word ', 250 ) . '</p>';
$html = techzei_tt5_ads_insert_paragraphs( '<pre><p>code</p></pre><table><tr><td><p>cell</p></td></tr></table>' . str_repeat( $paragraph, 8 ) );
tz_ad_assert( 2 === substr_count( $html, 'tz-ad-slot--article-content' ) && false === strpos( $html, 'adsbygoogle' ) && ! $GLOBALS['scripts'], 'Long placeholder insertion failed.' );
tz_ad_assert( false !== strpos( $html, '</table>' ) && false === strpos( $html, '<pre><p>code</p><div' ), 'Nested insertion.' );
tz_ad_assert( '' !== techzei_tt5_ad_slot( 'below_article' ) && '' !== techzei_tt5_ad_slot( 'article_sidebar' ) && '' === techzei_tt5_ad_slot( 'article_sidebar' ), 'Article cap failed.' );
unset( $GLOBALS['techzei_tt5_ad_counts'] ); $ads['excluded_pages'] = '42'; $GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
tz_ad_assert( '' === techzei_tt5_ad_slot( 'below_article' ), 'Excluded page rendered.' );
$ads['excluded_pages'] = ''; $GLOBALS['techzei_tt5_settings_resolved_cache']['ads'] = $ads;
if ( in_array( '--fixture', $argv, true ) ) {
	foreach ( array( 'below_hero', 'article_content', 'article_sidebar' ) as $key ) { echo techzei_tt5_ad_slot( $key ); }
} else { echo "AdSense placement contracts passed.\n"; }
