<?php
/** Article component contract checks. Run: php tests/article-components-static.php */
$root = dirname( __DIR__ );
$failures = array();
$check = static function ( $condition, $message ) use ( &$failures ) {
	if ( ! $condition ) { $failures[] = $message; }
};
foreach ( array( 'single.html', 'single-with-sidebar.html', 'single-no-sidebar.html' ) as $file ) {
	$html = file_get_contents( $root . '/templates/' . $file );
	$category = strpos( $html, 'tz-article-category' );
	$title = strpos( $html, 'wp:post-title' );
	$check( false !== $category && false !== $title && $category < $title, "$file: category must precede title" );
	foreach ( array( 'wp:post-author ', '"showAvatar":true', 'wp:post-excerpt', 'techzei_reading_time', 'tz-article-share-top', 'tz-article-share-rail', 'article-toc', 'wp:post-content', 'author-profile', 'post-navigation', 'related-stories', 'mobile-share-dock' ) as $marker ) {
		$check( false !== strpos( $html, $marker ), "$file: missing $marker" );
	}
	$check( 2 === substr_count( $html, '[techzei_share]' ), "$file: top and rail share controls required" );
}
$css = file_get_contents( $root . '/assets/css/article-components.css' );
foreach ( array( '--tz-sticky-clearance', 'position: sticky', 'overflow-x: auto', 'tz-review-verdict-score', 'tz-price-guide', 'tz-review-pros' ) as $marker ) {
	$check( false !== strpos( $css, $marker ), "Article CSS missing $marker" );
}
$check( false !== strpos( file_get_contents( $root . '/inc/setup.php' ), "get_theme_file_uri( 'assets/css/article-components.css' )" ), 'Article components must enqueue their stylesheet' );
if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}
echo "Article component static checks passed.\n";
