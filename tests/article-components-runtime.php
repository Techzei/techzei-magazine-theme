<?php
/** Isolated article module contracts; no WordPress database or network required. */
define( 'ABSPATH', __DIR__ );
$GLOBALS['fixture_meta'] = array( 10 => array( '_techzei_article_components' => '1', '_techzei_more_read_ids' => array( 10, 11, 12, 12, 13, 14, 15, 16, 17 ) ), 100 => array( '_techzei_image_credit' => 'Photographer supplied' ) );
function add_filter( ...$args ) {}
function add_action( ...$args ) {}
function is_singular( $type ) { return true; }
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
function wp_kses_post( $s ) { return $s; }
function get_post_thumbnail_id( $id ) { return 10 === $id ? 100 : 0; }
function wp_get_attachment_caption( $id ) { return $GLOBALS['caption']; }
function get_permalink( $id ) { return "https://example.test/$id"; }
function get_the_title( $id ) { return "Story $id"; }
function techzei_tt5_get_editorial_setting( $key, $default ) { return $default; }
function techzei_tt5_related_story_ids( $id, $limit ) { return array( 11 ); }
function absint( $id ) { return abs( (int) $id ); }
require dirname( __DIR__ ) . '/inc/article-components.php';
$assert = static function ( $ok, $message ) { if ( ! $ok ) { throw new RuntimeException( $message ); } };
$assert( techzei_tt5_article_components_enabled( 10 ) && ! techzei_tt5_article_components_enabled( 11 ), 'Opt-in must be scoped.' );
$GLOBALS['modified'] = 100;
$meta = array( 'attrs' => array( 'className' => 'tz-meta' ) );
$assert( '<div>date</div>' === techzei_tt5_article_components_group( '<div>date</div>', $meta ), 'Unchanged dates must not show updated.' );
$GLOBALS['modified'] = 101;
$assert( false !== strpos( techzei_tt5_article_components_group( '<div>date</div>', $meta ), 'Last updated' ), 'Changed date missing.' );
$share = techzei_tt5_article_components_group( '<div><nav class="tz-share-links"></nav></div>', array( 'attrs' => array( 'className' => 'tz-article-share-top' ) ) );
$assert( false !== strpos( $share, 'data-copy-url="https://example.test/10"' ), 'Copy URL missing.' );
$GLOBALS['caption'] = '';
$image = '<figure><img></figure>';
$assert( false !== strpos( techzei_tt5_article_components_image( $image, array() ), 'Photographer supplied' ), 'Explicit credit missing.' );
unset( $GLOBALS['fixture_meta'][100] );
$assert( $image === techzei_tt5_article_components_image( $image, array() ), 'No credit should be invented.' );
$GLOBALS['caption'] = 'Actual caption';
$assert( false !== strpos( techzei_tt5_article_components_image( $image, array() ), 'Actual caption' ), 'Caption missing.' );
$assert( array( 12, 13, 14, 15 ) === techzei_tt5_article_components_more_ids( 10 ), 'Related, duplicate or private picks leaked.' );
$content = '<p>One</p><p>Two</p><p>Three</p>';
$assert( 1 === substr_count( techzei_tt5_article_components_content( $content ), 'class="tz-article-more-read"' ), 'More Read must be inserted once.' );
$assert( array( 11 ) === techzei_tt5_article_components_exclude_related( array( 11, 12 ), 10 ), 'Related stories must not repeat More Read.' );
$assert( '<p>Short</p>' === techzei_tt5_article_components_content( '<p>Short</p>' ), 'Short content must remain unchanged.' );
echo "Article runtime contracts passed.\n";
