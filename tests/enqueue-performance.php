<?php
/** Standalone enqueue regression for the custom homepage and fallback routes. */
define( 'ABSPATH', __DIR__ );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_get_theme() { return new class { public function get( $key ) { return 'test'; } }; }
function get_stylesheet_uri() { return '/style.css'; }
function get_stylesheet_directory_uri() { return '/theme'; }
function get_stylesheet_directory() { return dirname( __DIR__ ); }
function get_theme_file_uri( $path ) { return '/theme/' . $path; }
function get_theme_file_path( $path ) { return dirname( __DIR__ ) . '/' . $path; }
function is_archive() { return false; }
function is_singular( $type ) { return ! empty( $GLOBALS['singular'] ); }
function techzei_tt5_home_v2_active() { return ! empty( $GLOBALS['home'] ); }
function wp_register_style( $handle, $src, $deps, $version ) { $GLOBALS['registered'][ $handle ] = $deps; }
function wp_enqueue_style( $handle, ...$args ) { $GLOBALS['enqueued'][] = $handle; }
function wp_enqueue_script( ...$args ) {}
function wp_localize_script( ...$args ) {}
function wp_set_script_translations( ...$args ) {}
function __( $text, $domain ) { return $text; }

require dirname( __DIR__ ) . '/inc/setup.php';

foreach ( array( 'custom home' => array( true, false ), 'article' => array( false, true ), 'fallback' => array( false, false ) ) as $case => $flags ) {
	$GLOBALS['home'] = $flags[0];
	$GLOBALS['singular'] = $flags[1];
	$GLOBALS['registered'] = $GLOBALS['enqueued'] = array();
	techzei_tt5_enqueue_assets();
	$article = 'techzei-magazine-theme-article';
	if ( ! isset( $GLOBALS['registered'][ $article ] ) || array( 'techzei-magazine-theme' ) !== $GLOBALS['registered'][ $article ] ||
		in_array( $article, $GLOBALS['enqueued'], true ) === $flags[0] ) {
		fwrite( STDERR, "Unexpected article stylesheet registration/enqueue: $case\n" );
		exit( 1 );
	}
}
echo "Enqueue regression passed.\n";
