<?php
/** Render the new homepage only when enabled or explicitly previewed. */
if ( ! defined( 'ABSPATH' ) || ! techzei_tt5_home_v2_active() ) {
	exit;
}
$sections = techzei_tt5_home_v2_sections();
$page     = techzei_tt5_home_v2_page();
$more     = techzei_tt5_home_v2_more_query( $sections['used'], $page );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class( 'tz-home-preview' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"tz-sticky-header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered theme blocks. ?>
	<main class="tz-home-v2">
		<h1 class="tz-visually-hidden"><?php esc_html_e( 'Techzei — independent technology journalism', 'techzei-magazine-theme' ); ?></h1>
		<?php if ( 1 === $page ) : ?>
		<div class="tz-v2-mosaic">
			<div class="tz-v2-lead"><?php foreach ( $sections['lead'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'hero' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<div class="tz-v2-mini-rail"><?php foreach ( $sections['mini'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'mini' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php if ( $sections['read'] ) : ?>
			<aside class="tz-v2-most-read"><h2><?php echo esc_html( $sections['read_label'] ); ?></h2><ol>
				<?php foreach ( $sections['read'] as $id ) : ?><li><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></li><?php endforeach; ?>
			</ol></aside>
			<?php endif; ?>
		</div>
		<?php if ( $sections['guides'] ) : ?>
		<section class="tz-v2-section tz-v2-guides"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'Buying guides', 'techzei-magazine-theme' ); ?></h2><?php $term = get_term_by( 'slug', 'buying-guides', 'category' ); if ( $term ) { ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php esc_html_e( 'View all', 'techzei-magazine-theme' ); ?></a><?php } ?></div>
		<div class="tz-v2-guide-row"><?php foreach ( $sections['guides'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'text' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></section>
		<?php endif; ?>
		<?php
		$groups = array(
			'phones'  => array( __( 'Phones in India', 'techzei-magazine-theme' ), array( 'phones' ), 'horizontal' ),
			'reviews' => array( __( 'Reviews & Buying Guides', 'techzei-magazine-theme' ), array( 'review', 'buying-guides' ), 'portrait' ),
			'tech'    => array( __( 'AI, Computing & How-To', 'techzei-magazine-theme' ), array( 'ai', 'computing', 'how-to' ), 'vertical' ),
		);
		foreach ( $groups as $key => $group ) :
			if ( ! $sections[ $key ] ) { continue; }
			?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php echo esc_html( $group[0] ); ?></h2>
			<nav class="tz-v2-section-links" aria-label="<?php echo esc_attr( $group[0] ); ?>"><?php foreach ( $group[1] as $slug ) : $term = get_term_by( 'slug', $slug, 'category' ); if ( $term ) : ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php echo esc_html( 1 === count( $group[1] ) ? __( 'View all', 'techzei-magazine-theme' ) : $term->name ); ?></a><?php endif; endforeach; ?></nav></div>
			<div class="tz-v2-grid tz-v2-grid--<?php echo esc_attr( $key ); ?>"><?php foreach ( $sections[ $key ] as $id ) { echo techzei_tt5_home_v2_card( $id, $group[2] ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endforeach; ?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'Explore topics', 'techzei-magazine-theme' ); ?></h2></div>
			<div class="tz-v2-grid tz-v2-grid--topics"><?php foreach ( array( 'phones', 'apple', 'android', 'review', 'how-to' ) as $slug ) { echo techzei_tt5_home_v2_topic( $slug ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $more->posts ) : ?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'More stories', 'techzei-magazine-theme' ); ?></h2></div>
			<div class="tz-v2-grid tz-v2-grid--more"><?php foreach ( $more->posts as $id ) { echo techzei_tt5_home_v2_card( $id, 'horizontal' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<nav class="tz-v2-pagination" aria-label="<?php esc_attr_e( 'More stories pages', 'techzei-magazine-theme' ); ?>">
				<?php if ( $page > 1 ) : ?><a href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
				<?php if ( $page < $more->max_num_pages ) : ?><a href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $page + 1 ) ); ?>"><?php esc_html_e( 'Next stories', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
			</nav>
		</section>
		<?php endif; ?>
	</main>
	<?php echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered theme blocks. ?>
</div>
<?php wp_footer(); ?>
</body></html>
