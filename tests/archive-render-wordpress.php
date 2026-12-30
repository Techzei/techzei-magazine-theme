<?php
/** Render the archive blocks on a marked disposable WordPress installation. */
if ( 'cli' !== PHP_SAPI ) { exit; }
$root = getenv( 'TECHZEI_WP_TEST_ROOT' );
if ( ! $root || ! is_file( $root . '/wp-load.php' ) ) { exit( 2 ); }
require rtrim( $root, '/\\' ) . '/wp-load.php';
if ( 'local' !== wp_get_environment_type() || ! defined( 'TECHZEI_HOME_TEST_SITE' ) || true !== TECHZEI_HOME_TEST_SITE ) { exit( 2 ); }
$term = wp_insert_term( 'Archive fixture ' . wp_generate_uuid4(), 'category' );
if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
$ids = array();
$query = $GLOBALS['wp_query'];
$main = $GLOBALS['wp_the_query'];
$sticky = get_option( 'sticky_posts', array() );
$attachment = 0;
try {
	// Metadata-only fixture: unique paths, no existing media files touched.
	$file = 'archive-test-' . wp_generate_uuid4() . '.jpg';
	$attachment = wp_insert_attachment( array( 'post_title' => 'Archive image fixture', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ) );
	if ( ! $attachment || is_wp_error( $attachment ) ) { throw new RuntimeException( 'Attachment creation failed.' ); }
	update_post_meta( $attachment, '_wp_attached_file', $file );
	$stem = substr( $file, 0, -4 );
	wp_update_attachment_metadata( $attachment, array( 'file' => $file, 'width' => 1440, 'height' => 1080, 'sizes' => array(
		'techzei-card-360' => array( 'file' => $stem . '-360.jpg', 'width' => 360, 'height' => 270, 'mime-type' => 'image/jpeg' ),
		'techzei-tile' => array( 'file' => $stem . '-720.jpg', 'width' => 720, 'height' => 540, 'mime-type' => 'image/jpeg' ),
	) ) );
	for ( $i = 0; $i < 3; ++$i ) {
		$id = wp_insert_post( array( 'post_title' => 'Archive fixture story ' . $i, 'post_status' => 'publish', 'post_category' => array( (int) $term['term_id'] ) ), true );
		if ( is_wp_error( $id ) || ! $id ) { throw new RuntimeException( 'Post creation failed.' ); }
		$ids[] = $id;
		set_post_thumbnail( $id, $attachment );
	}
	update_option( 'sticky_posts', array( $ids[0] ) );
	$archive_query = new WP_Query();
	$GLOBALS['wp_query'] = $archive_query;
	$GLOBALS['wp_the_query'] = $archive_query;
	$archive_query->query( array( 'cat' => (int) $term['term_id'], 'posts_per_page' => 10 ) );
	if ( ! $archive_query->posts || (int) $archive_query->posts[0]->ID !== (int) $ids[0] ) {
		throw new RuntimeException( 'Pinned category story was not first.' );
	}
	$html = do_blocks( file_get_contents( get_theme_file_path( 'templates/archive.html' ) ) );
	if ( 3 !== substr_count( $html, 'tz-ds-card--horizontal' ) || false === strpos( $html, 'tz-archive-v2-header' ) ) {
		throw new RuntimeException( 'Archive did not render the expected three cards and header.' );
	}
	if ( 1 !== substr_count( $html, 'class="tz-archive-illustration"' ) || false === strpos( $html, 'class="tz-topic-line-icon"' ) ) {
		throw new RuntimeException( 'Category header illustration missing or duplicated.' );
	}
	if ( 1 !== substr_count( $html, 'tz-archive-lead' ) || false !== strpos( $html, esc_html( sprintf( __( 'Latest stories in %s.', 'techzei-magazine-theme' ), get_queried_object()->name ) ) ) ) {
		throw new RuntimeException( 'Lead marker missing or description invented.' );
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	$images = array();
	while ( $tags->next_tag( 'IMG' ) ) {
		if ( false !== strpos( (string) $tags->get_attribute( 'src' ), $stem ) ) {
			$images[] = array( $tags->get_attribute( 'loading' ), $tags->get_attribute( 'fetchpriority' ), $tags->get_attribute( 'sizes' ), $tags->get_attribute( 'src' ) );
		}
	}
	if ( 3 !== count( $images ) || 'eager' !== $images[0][0] || 'high' !== $images[0][1] || false === strpos( $images[0][2], '600px' ) || false === strpos( $images[0][3], '-720.jpg' ) || 'lazy' !== $images[1][0] || 'lazy' !== $images[2][0] ) {
		throw new RuntimeException( 'Archive image loading or sizing contract failed.' );
	}
	techzei_tt5_archive_design_assets();
	if ( ! wp_style_is( 'techzei-design-system', 'enqueued' ) ) { throw new RuntimeException( 'Design system not enqueued.' ); }
	// A paginated archive must not promote its first card.
	$archive_query->is_paged = false;
	$sample = '<img src="sample.jpg" loading="lazy" fetchpriority="high">';
	$block = (object) array( 'context' => array( 'postId' => $ids[0] ) );
	$marked = array( 'attrs' => array( 'className' => 'tz-archive-card' ) );
	$no_image = '<article class="tz-ds-card"><h3>Story</h3></article>';
	if ( false === strpos( techzei_tt5_archive_card_images( $no_image, $marked, $block ), 'tz-archive-lead' ) ) { throw new RuntimeException( 'Thumbnail-free lead lost its grid marker.' ); }
	$other = (object) array( 'context' => array( 'postId' => $ids[1] ) );
	if ( $no_image !== techzei_tt5_archive_card_images( $no_image, $marked, $other ) ) { throw new RuntimeException( 'Thumbnail-free secondary card changed.' ); }
	$archive_query->is_paged = true;
	$paged = new WP_HTML_Tag_Processor( techzei_tt5_archive_card_images( $sample, $marked, $block ) );
	$paged->next_tag( 'IMG' );
	if ( 'lazy' !== $paged->get_attribute( 'loading' ) || null !== $paged->get_attribute( 'fetchpriority' ) || false !== strpos( $paged->get_updated_html(), 'tz-archive-lead' ) ) { throw new RuntimeException( 'Paginated card was promoted.' ); }
	$archive_query->is_paged = false;
	if ( $sample !== techzei_tt5_archive_card_images( $sample, array( 'attrs' => array() ), $block ) ) { throw new RuntimeException( 'Unmarked card was changed.' ); }
	echo "Rendered archive blocks passed.\n";
} finally {
	$GLOBALS['wp_query'] = $query;
	$GLOBALS['wp_the_query'] = $main;
	wp_reset_postdata();
	update_option( 'sticky_posts', $sticky );
	foreach ( $ids as $id ) { wp_delete_post( $id, true ); }
	if ( $attachment && ! is_wp_error( $attachment ) ) { wp_delete_attachment( $attachment, true ); }
	wp_delete_term( (int) $term['term_id'], 'category' );
}
