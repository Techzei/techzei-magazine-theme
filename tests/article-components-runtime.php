<?php
/** Isolated article module contracts; no WordPress database or network required. */
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['fixture_meta'] = array( 10 => array( '_techzei_article_components' => '1', '_techzei_more_read_ids' => array( 10, 11, 12, 12, 13, 14, 15, 16, 17, 18 ) ), 100 => array( '_techzei_image_credit' => 'Photographer supplied' ) );
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function add_shortcode( $name, $callback ) { $GLOBALS['shortcodes'][ $name ] = $callback; }
function get_post_field( $field, $id ) { return 42; }
function techzei_tt5_author_profile( $id ) { return array( 'role' => $GLOBALS['author_role'] ?? '' ); }
function get_userdata( $id ) { return (object) array( 'ID' => $id ); }
function get_the_author_meta( $field, $id ) { return 'Public bio'; }
function techzei_tt5_author_links( $author, $bio ) { return '<nav class="tz-author-links"><a href="https://example.test/author">Follow on X</a></nav>'; }
function post_password_required( $id ) { return ! empty( $GLOBALS['protected'] ); }
function __( $s, $domain ) { return $s; }
function is_singular( $type ) { return true; }
function is_admin() { return false; }
function get_queried_object_id() { return 10; }
function get_the_ID() { return 10; }
function in_the_loop() { return true; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['fixture_meta'][ $id ][ $key ] ?? ''; }
function apply_filters( $name, $value, ...$args ) { return $value; }
function get_post( $id ) { return (object) array( 'post_type' => 'post', 'post_status' => 16 === $id ? 'draft' : 'publish', 'post_password' => 17 === $id ? 'secret' : '' ); }
function get_post_time( ...$args ) { return 100; }
function get_post_modified_time( $format, ...$args ) { return 'U' === $format ? $GLOBALS['modified'] : '2026-01-01'; }
function get_option( $key ) { return 'F j, Y'; }
function esc_html__( $s, $domain ) { return $s; }
function esc_attr__( $s, $domain ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function wp_parse_url( $s ) { return parse_url( $s ); }
function wp_kses_post( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function get_post_thumbnail_id( $id ) { return 10 === $id ? 100 : 0; }
function wp_get_attachment_caption( $id ) { return $GLOBALS['caption']; }
function get_permalink( $id ) { return "https://example.test/$id"; }
function get_the_title( $id ) { return "Story $id"; }
function techzei_tt5_get_editorial_setting( $key, $default ) { return $default; }
function techzei_tt5_related_story_ids( $id, $limit ) { return array( 11 ); }
function absint( $id ) { return abs( (int) $id ); }
require dirname( __DIR__ ) . '/inc/article-components.php';
$assert = static function ( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } };
$assert( array( 1, 2, 3, 4, 5 ) === techzei_tt5_article_editor_picks( '1, 2, 3, 4, 5' ), 'Editor IDs not parsed.' );
$assert( array() === techzei_tt5_article_editor_picks( ' ' ), 'Blank editor IDs should clear picks.' );
foreach ( array( '1,2,3', '1,2,3,4,4', '1,2,3,4,bad', '0,2,3,4,5' ) as $invalid ) {
	$assert( null === techzei_tt5_article_editor_picks( $invalid ), 'Invalid editor IDs accepted.' );
}
$assert( techzei_tt5_article_components_enabled( 10 ) && ! techzei_tt5_article_components_enabled( 11 ), 'Opt-in must be scoped.' );
$GLOBALS['modified'] = 100;
$meta = array( 'attrs' => array( 'className' => 'tz-meta' ) );
$GLOBALS['author_role'] = 'Editor <Lead>';
$role_html = techzei_tt5_article_components_group( '<div>date</div>', $meta );
$assert( false !== strpos( $role_html, 'Editor &lt;Lead&gt;' ), 'Configured role must be escaped.' );
$assert( 1 === substr_count( techzei_tt5_article_components_group( $role_html, $meta ), 'tz-article-author-role' ), 'Role must not repeat.' );
$author_box = array( 'attrs' => array( 'className' => 'tz-author-profile' ) );
$author_html = techzei_tt5_article_components_author_links( '<div>Author</div>', $author_box );
$assert( false !== strpos( $author_html, 'Editor &lt;Lead&gt;' ) && false !== strpos( $author_html, 'Follow on X' ), 'Author role and public follow link missing.' );
$assert( $author_html === techzei_tt5_article_components_author_links( $author_html, $author_box ), 'Author links duplicated.' );
$GLOBALS['author_role'] = '';
$assert( '<div>date</div>' === techzei_tt5_article_components_group( '<div>date</div>', $meta ), 'Unchanged dates must not show updated.' );
$GLOBALS['modified'] = 101;
$assert( '<div>date</div>' === techzei_tt5_article_components_group( '<div>date</div>', $meta ), 'Routine saves must not imply editorial updates.' );
$GLOBALS['modified'] = 100 + 7 * DAY_IN_SECONDS;
$assert( '' === techzei_tt5_article_updated_date( 10 ), 'Exactly seven days must not show updated.' );
$GLOBALS['modified']++;
$updated = techzei_tt5_article_components_group( '<div>date</div>', $meta );
$assert( false !== strpos( $updated, 'tz-article-updated' ) && false !== strpos( $updated, '<time datetime=' ), 'Later update missing.' );
$assert( 1 === substr_count( techzei_tt5_article_components_group( $updated, $meta ), 'tz-article-updated' ), 'Update duplicated.' );
$other = (object) array( 'context' => array( 'postId' => 11 ) );
$assert( '<div>date</div>' === techzei_tt5_article_components_group( '<div>date</div>', $meta, $other ), 'Other post context must not receive article metadata.' );
$GLOBALS['protected'] = true;
$assert( '<div>date</div>' === techzei_tt5_article_components_group( '<div>date</div>', $meta ), 'Protected article metadata must not be appended.' );
$assert( '<div>Author</div>' === techzei_tt5_article_components_author_links( '<div>Author</div>', $author_box ), 'Protected author box changed.' );
$GLOBALS['protected'] = false;
$assert( '<div>Author</div>' === techzei_tt5_article_components_author_links( '<div>Author</div>', $author_box, $other ), 'Other post context must not receive author links.' );
$terms = array( 'blockName' => 'core/post-terms', 'attrs' => array( 'term' => 'category', 'className' => 'tz-article-category' ) );
$assert( ' ' === techzei_tt5_article_category_separator( $terms )['attrs']['separator'], 'Category pills must not use commas.' );
$terms['attrs']['className'] = 'tz-section-kicker';
$assert( ' ' === techzei_tt5_article_category_separator( $terms )['attrs']['separator'], 'Card and 404 categories must not use commas.' );
$terms['attrs']['term'] = 'post_tag';
$assert( $terms === techzei_tt5_article_category_separator( $terms ), 'Other terms must remain unchanged.' );
$share = techzei_tt5_article_components_group( '<div><nav class="tz-share-links"></nav></div>', array( 'attrs' => array( 'className' => 'tz-article-share-top' ) ) );
$assert( false !== strpos( $share, 'data-copy-url="https://example.test/10"' ), 'Copy URL missing.' );
$GLOBALS['caption'] = '';
$image = '<figure><img></figure>';
$assert( false !== strpos( techzei_tt5_article_components_image( $image, array() ), 'Photographer supplied' ), 'Explicit credit missing.' );
$captioned = '<figure><img><figcaption>Photo: Photographer supplied</figcaption></figure>';
$assert( $captioned === techzei_tt5_article_components_image( $captioned, array() ), 'Existing credit must not repeat.' );
$captioned = '<figure><img><figcaption>Actual caption</figcaption></figure>';
$credited = techzei_tt5_article_components_image( $captioned, array() );
$assert( 1 === substr_count( $credited, '<figcaption>' ) && false !== strpos( $credited, 'Actual caption' ) && false !== strpos( $credited, 'Photographer supplied' ), 'Existing caption and supplied credit must be preserved.' );
$GLOBALS['fixture_meta'][100]['_techzei_image_credit'] = '<Credit & Co>';
$assert( false !== strpos( techzei_tt5_article_components_image( $image, array() ), '&lt;Credit &amp; Co&gt;' ), 'Credit must be escaped.' );
$GLOBALS['protected'] = true;
$assert( $image === techzei_tt5_article_components_image( $image, array() ), 'Protected image must not receive credit.' );
$GLOBALS['protected'] = false;
unset( $GLOBALS['fixture_meta'][100] );
$assert( $image === techzei_tt5_article_components_image( $image, array() ), 'No credit should be invented.' );
$GLOBALS['caption'] = 'Actual caption';
$assert( false !== strpos( techzei_tt5_article_components_image( $image, array() ), 'Actual caption' ), 'Caption missing.' );
$assert( array( 11, 12, 13, 14, 15 ) === techzei_tt5_article_components_more_ids( 10 ), 'Editorial order or selection validation failed.' );
$GLOBALS['fixture_meta'][10]['_techzei_more_read_ids'] = array( 12, 13, 14, 15 );
$assert( array() === techzei_tt5_article_components_more_ids( 10 ), 'Incomplete five-item list must be omitted.' );
$GLOBALS['fixture_meta'][10]['_techzei_more_read_ids'] = array( 11, 12, 13, 14, 18 );
$content = '<p>One</p><p>Two</p><p>Three</p>';
$assert( 1 === substr_count( techzei_tt5_article_components_content( $content ), 'class="tz-article-more-read"' ), 'More Read must be inserted once.' );
$assert( array( 15 ) === techzei_tt5_article_components_exclude_related( array( 11, 12, 15, 18 ), 10 ), 'Related stories must not repeat More Read.' );
$assert( '<p>Short</p>' === techzei_tt5_article_components_content( '<p>Short</p>' ), 'Short content must remain unchanged.' );
$toc = '<nav class="tz-article-toc"><details><summary>On this page</summary></details></nav>';
$assert( false !== strpos( techzei_tt5_article_components_toc( $toc, 'techzei_article_toc', array() ), '<details open>' ), 'Inline TOC must open.' );
$assert( $toc === techzei_tt5_article_components_toc( $toc, 'techzei_article_toc', array( 'expanded' => '1' ) ), 'Sidebar TOC changed.' );
$GLOBALS['fixture_meta'][10]['_techzei_article_sources'] = array(
	array( 'label' => 'Source <one>', 'url' => 'https://example.test/source' ),
	array( 'label' => 'Unsafe', 'url' => 'javascript:alert(1)' ),
	array( 'label' => 'Credentials', 'url' => 'https://user@example.test' ),
);
$sources = techzei_tt5_article_components_content( '<p>Short</p>' );
$assert( false !== strpos( $sources, 'Source &lt;one&gt;' ) && false === strpos( $sources, 'Unsafe' ) && false === strpos( $sources, 'Credentials' ), 'Sources must use safe explicit links.' );
$assert( 1 === substr_count( techzei_tt5_article_components_content( $sources ), 'class="tz-article-sources"' ), 'Sources duplicated.' );
$assert( '' === techzei_tt5_buying_guide_comparison(), 'Missing comparison must be empty.' );
$GLOBALS['fixture_meta'][10]['_techzei_buying_guide_comparison'] = array(
	'caption' => 'Phones <2026>', 'products' => array( 'A', 'B' ),
	'rows' => array( array( 'label' => 'Price', 'values' => array( '<100', '' ) ) ),
);
$comparison = techzei_tt5_buying_guide_comparison();
$assert( false !== strpos( $comparison, '<caption>Phones &lt;2026&gt;</caption>' ) && false !== strpos( $comparison, '<th scope="row">Price</th>' ) && false !== strpos( $comparison, '<th scope="col">A</th>' ), 'Accessible table headers missing.' );
$assert( false !== strpos( $comparison, '&lt;100' ) && false !== strpos( $comparison, 'Not specified' ), 'Values must be escaped and missing data labelled.' );
$GLOBALS['fixture_meta'][10]['_techzei_buying_guide_comparison']['products'] = array_fill( 0, 6, 'Product' );
$assert( '' === techzei_tt5_buying_guide_comparison(), 'Oversized comparison must not silently truncate.' );
$GLOBALS['protected'] = true;
$assert( '' === techzei_tt5_buying_guide_comparison(), 'Protected comparison must not leak.' );
$assert( isset( $GLOBALS['shortcodes']['techzei_buying_guide_comparison'] ), 'Shortcode missing.' );
echo "Article runtime contracts passed.\n";
