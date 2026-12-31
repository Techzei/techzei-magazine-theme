<?php
/** Verify footer copyright rendering for shipped and saved block markup. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }

$legacy = '<!-- wp:group {"className":"tz-footer"} --><div class="wp-block-group tz-footer"><!-- wp:paragraph --><p>© Techzei · Independent technology journalism</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
$expected = '© 2012–' . max( 2012, (int) wp_date( 'Y' ) ) . ' Techzei. All rights reserved.';
foreach ( array( $legacy, file_get_contents( get_theme_file_path( 'parts/footer.html' ) ) ) as $markup ) {
	$html = do_blocks( $markup );
	if ( false === strpos( html_entity_decode( $html, ENT_QUOTES, 'UTF-8' ), $expected ) || false !== strpos( $html, '© Techzei · Independent technology journalism' ) ) {
		throw new RuntimeException( 'Footer copyright did not render correctly.' );
	}
}
echo "Footer copyright rendering passed.\n";
