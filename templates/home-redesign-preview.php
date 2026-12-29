<?php
/** Render the new homepage only when enabled or explicitly previewed. */
if ( ! defined( 'ABSPATH' ) || ! techzei_tt5_home_v2_active() ) {
	exit;
}
$tz_home_v2_sections = techzei_tt5_home_v2_sections();
$tz_home_v2_page = techzei_tt5_home_v2_page();
$tz_home_v2_feed = techzei_tt5_home_v2_more_query( $tz_home_v2_sections['used'], $tz_home_v2_page );
// Render template parts before wp_head() so block script modules register their
// import maps in time. Never use WordPress globals such as $more or $page here.
$tz_home_v2_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header","className":"tz-sticky-header"} /-->' );
$tz_home_v2_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class( 'tz-home-preview' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $tz_home_v2_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered theme blocks. ?>
	<main class="tz-home-v2">
		<h1 class="tz-visually-hidden"><?php esc_html_e( 'Techzei — independent technology journalism', 'techzei-magazine-theme' ); ?></h1>
		<?php if ( 1 === $tz_home_v2_page ) : ?>
		<div class="tz-v2-mosaic">
			<div class="tz-v2-lead"><?php foreach ( $tz_home_v2_sections['lead'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'hero' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<div class="tz-v2-mini-rail"><?php foreach ( $tz_home_v2_sections['mini'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'mini' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php techzei_tt5_home_v2_read_list( $tz_home_v2_sections ); ?>
		<?php if ( $tz_home_v2_sections['guides'] ) : ?>
		<section class="tz-v2-section tz-v2-guides"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'Buying guides', 'techzei-magazine-theme' ); ?></h2><?php $term = get_term_by( 'slug', 'buying-guides', 'category' ); if ( $term ) { ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php esc_html_e( 'View all', 'techzei-magazine-theme' ); ?></a><?php } ?></div>
		<div class="tz-v2-guide-row"><?php foreach ( $tz_home_v2_sections['guides'] as $id ) { echo techzei_tt5_home_v2_card( $id, 'text' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></section>
		<?php endif; ?>
			</div>
		<?php echo do_shortcode( '[techzei_sponsored_slot position="below-hero"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-owned shortcode. ?>
		<?php
		$groups = array(
			'phones'  => array( __( 'Phones in India', 'techzei-magazine-theme' ), array( 'phones' ), 'horizontal' ),
			'reviews' => array( __( 'Reviews & Buying Guides', 'techzei-magazine-theme' ), array( 'review', 'reviews', 'buying-guides' ), 'portrait' ),
			'tech'    => array( __( 'AI, Computing & How-To', 'techzei-magazine-theme' ), array( 'ai', 'computing', 'how-to' ), 'vertical' ),
		);
		foreach ( $groups as $key => $group ) :
			if ( ! $tz_home_v2_sections[ $key ] ) { continue; }
			?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php echo esc_html( $group[0] ); ?></h2>
				<nav class="tz-v2-section-links" aria-label="<?php echo esc_attr( $group[0] ); ?>"><?php foreach ( $group[1] as $slug ) : $term = get_term_by( 'slug', $slug, 'category' ); if ( $term ) : ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php echo esc_html( 1 === count( $group[1] ) ? __( 'View all', 'techzei-magazine-theme' ) : sprintf( __( 'View all %s', 'techzei-magazine-theme' ), $term->name ) ); ?></a><?php endif; endforeach; ?></nav></div>
			<div class="tz-v2-grid tz-v2-grid--<?php echo esc_attr( $key ); ?>"><?php foreach ( $tz_home_v2_sections[ $key ] as $id ) { echo techzei_tt5_home_v2_card( $id, $group[2] ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endforeach; ?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'Explore topics', 'techzei-magazine-theme' ); ?></h2></div>
				<div class="tz-v2-grid tz-v2-grid--topics"><?php foreach ( array( 'phones', 'apple', 'android', 'reviews', 'how-to' ) as $slug ) { echo techzei_tt5_home_v2_topic( $slug ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $tz_home_v2_feed->posts || $tz_home_v2_page > 1 ) : ?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'More stories', 'techzei-magazine-theme' ); ?></h2></div>
			<?php if ( ! $tz_home_v2_feed->posts ) : ?><p><?php esc_html_e( 'No more stories on this page.', 'techzei-magazine-theme' ); ?></p><?php endif; ?>
			<div class="tz-v2-grid tz-v2-grid--more"><?php foreach ( $tz_home_v2_feed->posts as $index => $id ) { echo techzei_tt5_home_v2_card( $id, 'horizontal' ); if ( 5 === $index ) { echo do_shortcode( '[techzei_sponsored_slot position="in-feed"]' ); } } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<nav class="tz-v2-pagination" aria-label="<?php esc_attr_e( 'More stories pages', 'techzei-magazine-theme' ); ?>">
				<?php if ( $tz_home_v2_page > 1 ) : ?><a href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $tz_home_v2_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
				<?php if ( $tz_home_v2_page < $tz_home_v2_feed->max_num_pages ) : ?><a href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $tz_home_v2_page + 1 ) ); ?>"><?php esc_html_e( 'Next stories', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
			</nav>
		</section>
		<?php endif; ?>
		<?php if ( 1 === $tz_home_v2_page ) { techzei_tt5_home_v2_sidebar( $tz_home_v2_sections ); } ?>
	</main>
	<?php echo $tz_home_v2_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered theme blocks. ?>
</div>
<?php wp_footer(); ?>
</body></html>
