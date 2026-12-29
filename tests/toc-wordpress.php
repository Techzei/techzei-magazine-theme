<?php
/** Render actual post-content and synced blocks on a disposable local WordPress site. */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set TECHZEI_WP_TEST_ROOT to a disposable WordPress installation.\n" );
	exit( 2 );
}
require $root . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || ! TECHZEI_HOME_TEST_SITE || ! function_exists( 'techzei_tt5_article_toc_items' ) ) {
	fwrite( STDERR, "Requires a marked local test site with the Techzei theme active.\n" );
	exit( 2 );
}

$created = array();
$failures = array();
$old_post = $GLOBALS['post'] ?? null;
$old_query = $GLOBALS['wp_query'];
$old_main_query = $GLOBALS['wp_the_query'];
$old_user = get_current_user_id();
try {
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	if ( ! $admins ) {
		throw new RuntimeException( 'An administrator is required for unfiltered fixture content.' );
	}
	wp_set_current_user( $admins[0] );
	$term = get_term_by( 'slug', 'how-to', 'category' );
	if ( ! $term ) {
		$result = wp_insert_term( 'How To', 'category', array( 'slug' => 'how-to' ) );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		$term_id = $result['term_id'];
	} else {
		$term_id = $term->term_id;
	}
	$pattern = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'TOC fixture pattern', 'post_content' => '<!-- wp:heading --><h2 class="wp-block-heading">Generated section</h2><!-- /wp:heading --><!-- wp:heading --><h2 id="generated-cafe" class="wp-block-heading">Café setup</h2><!-- /wp:heading -->' ), true );
	if ( is_wp_error( $pattern ) ) {
		throw new RuntimeException( $pattern->get_error_message() );
	}
	$created[] = $pattern;
	$content = '<!-- <h2>Hidden comment</h2> -->' . '<!-- wp:block {"ref":' . $pattern . '} /-->' .
		'<!-- wp:heading --><h2 class="wp-block-heading"></h2><!-- /wp:heading -->' .
		'<!-- wp:heading --><h2 id="manual" class="wp-block-heading">Café setup</h2><!-- /wp:heading -->' .
		'<!-- wp:heading --><h2 class="wp-block-heading">Repeat</h2><!-- /wp:heading -->' .
		'<!-- wp:heading --><h2 class="wp-block-heading">Repeat</h2><!-- /wp:heading -->' .
		'<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Can I use this offline?</h3><!-- /wp:heading -->';
	$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'TOC rendering fixture', 'post_category' => array( $term_id ), 'post_content' => $content ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$created[] = $id;
	$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $id, 'post_type' => 'post' ) );
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
	$GLOBALS['wp_query']->the_post();
	$html = render_block( array( 'blockName' => 'core/post-content', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
	$dom = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	$xpath = new DOMXPath( $dom );
	$items = techzei_tt5_article_toc_heading_items( $id );
	$toc_items = techzei_tt5_article_toc_items( $id );
	if ( array( 2, 2, 2 ) !== wp_list_pluck( $toc_items, 'level' ) ) {
		$failures[] = 'Visible TOC must contain only authored H2 headings.';
	}
	$navigation = techzei_tt5_article_toc();
	if ( false !== strpos( $navigation, 'href="#can-i-use-this-offline"' ) ) {
		$failures[] = 'H3 leaked into visible navigation.';
	}
	if ( 1 !== $xpath->query( '//h2[text()="Generated section"]' )->length ) {
		$failures[] = 'Synced block was not rendered.';
	}
	if ( 1 !== $xpath->query( '//h2[@id="generated-cafe"]' )->length ) {
		$failures[] = 'A generated heading lost its own anchor.';
	}
	$seen_ids = array();
	foreach ( $xpath->query( '//*[@id]' ) as $element ) {
		$element_id = $element->getAttribute( 'id' );
		if ( isset( $seen_ids[ $element_id ] ) ) {
			$failures[] = 'Duplicate rendered ID: ' . $element_id;
		}
		$seen_ids[ $element_id ] = true;
	}
	foreach ( $items as $item ) {
		$matches = array();
		foreach ( $xpath->query( '//h2|//h3' ) as $heading ) {
			if ( $heading->getAttribute( 'id' ) === $item['id'] ) {
				$matches[] = trim( $heading->textContent );
			}
		}
		if ( array( $item['label'] ) !== $matches ) {
			$failures[] = 'Wrong or duplicate target for ' . $item['id'] . ': ' . wp_json_encode( $matches );
		}
	}
	if ( 4 !== count( $items ) ) {
		$failures[] = 'Unexpected number of authored headings.';
	}
} finally {
	$GLOBALS['wp_query'] = $old_query;
	$GLOBALS['wp_the_query'] = $old_main_query;
	$GLOBALS['post'] = $old_post;
	wp_set_current_user( $old_user );
	foreach ( array_reverse( $created ) as $id ) {
		wp_delete_post( $id, true );
	}
}
if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}
echo "Rendered TOC targets passed.\n";
