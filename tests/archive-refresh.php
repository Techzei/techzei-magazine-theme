<?php
/** Static archive contract checks. Run: php tests/archive-refresh.php */
$root = dirname( __DIR__ );
$css = file_get_contents( $root . '/assets/css/archive.css' );
$archive = file_get_contents( $root . '/templates/archive.html' );
$runtime = file_get_contents( $root . '/inc/archive.php' );
$failures = array();

foreach ( array(
	'archive.html' => array( '"type":"archive"', 'wp:term-description', 'wp:techzei/editorial-card {"variant":"horizontal","className":"tz-archive-card"}', '"inherit":true', 'wp:query-pagination', 'wp:query-no-results' ),
	'archive.css' => array( '.tz-archive-v2-header', '.tz-archive-v2-stories', '--tz-ds-dot', '--tz-ds-ink', 'max-width: 600px', ':focus-visible', '.tz-archive-lead', 'margin-inline: 0' ),
	'archive.php' => array( 'render_block_core/group', 'tz-archive-lead', "'fetchpriority', 'high'", "'loading', 'lazy'", 'is_paged()' ),
) as $file => $markers ) {
	$source = array( 'archive.css' => $css, 'archive.html' => $archive, 'archive.php' => $runtime )[ $file ];
	foreach ( $markers as $marker ) {
		if ( false === strpos( $source, $marker ) ) {
			$failures[] = "{$file}: missing {$marker}";
		}
	}
}
if ( false !== strpos( $runtime, 'render_block_core/term-description' ) ) {
	$failures[] = 'Do not synthesize missing category descriptions.';
}
if ( is_file( $root . '/category.php' ) ) {
	$failures[] = 'A PHP category override must not bypass the block template hierarchy.';
}
if ( false !== strpos( $archive, 'techzei-magazine/archive-styles' ) || is_file( $root . '/patterns/archive-styles.php' ) ) {
	$failures[] = 'Archive CSS must be enqueued, not injected through a pattern.';
}
if ( $failures ) {
	foreach ( $failures as $failure ) {
		fwrite( STDERR, "FAIL: {$failure}\n" );
	}
	exit( 1 );
}
fwrite( STDOUT, "Archive static checks passed.\n" );
