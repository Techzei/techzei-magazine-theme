<?php
/** Fallback signup page, served only when the newsletter provider is enabled. */
if ( ! defined( 'ABSPATH' ) || empty( $GLOBALS['techzei_newsletter_page'] ) ) { exit; }
$header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
$footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<main class="tz-shell tz-newsletter-page"><h1><?php esc_html_e( 'Newsletter', 'techzei-magazine-theme' ); ?></h1>
<?php echo techzei_tt5_experience_newsletter( array( 'placement' => 'page' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</main>
<?php echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div><?php wp_footer(); ?></body></html>
