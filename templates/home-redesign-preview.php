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
		</div>
		<?php $tz_home_v2_text_row = array_merge( $tz_home_v2_sections['guides'], $tz_home_v2_sections['highlights'] ); ?>
		<?php if ( $tz_home_v2_text_row ) : ?>
		<section class="tz-v2-section tz-v2-guides"><div class="tz-v2-section-head"><h2><?php echo esc_html( $tz_home_v2_sections['highlights'] ? __( 'More to read', 'techzei-magazine-theme' ) : __( 'Buying guides', 'techzei-magazine-theme' ) ); ?></h2><?php if ( ! $tz_home_v2_sections['highlights'] ) { $term = get_term_by( 'slug', 'buying-guides', 'category' ); if ( $term ) { ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php esc_html_e( 'View all', 'techzei-magazine-theme' ); ?></a><?php } } ?></div>
		<div class="tz-v2-guide-row"><?php foreach ( $tz_home_v2_text_row as $id ) { echo techzei_tt5_home_v2_card( $id, 'vertical' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div></section>
		<?php endif; ?>
		<?php echo techzei_tt5_ad_slot( 'below_hero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme-owned markup. ?>
		<?php
		$groups = array(
			'phones'  => array( __( 'Phones', 'techzei-magazine-theme' ), array( 'phones' ), 'horizontal' ),
			'reviews' => array( __( 'Reviews', 'techzei-magazine-theme' ), array( 'review', 'reviews' ), 'portrait' ),
			'tech'    => array( __( 'AI, Computing & How-To', 'techzei-magazine-theme' ), array( 'ai', 'computing', 'how-to' ), 'vertical' ),
		);
		$tz_section_ad_rendered = false;
		foreach ( $groups as $key => $group ) :
			if ( ! $tz_home_v2_sections[ $key ] ) { continue; }
			?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php echo esc_html( $group[0] ); ?></h2>
				<nav class="tz-v2-section-links" aria-label="<?php echo esc_attr( $group[0] ); ?>"><?php foreach ( $group[1] as $slug ) : $term = get_term_by( 'slug', $slug, 'category' ); if ( $term ) : ?><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php echo esc_html( 1 === count( $group[1] ) ? __( 'View all', 'techzei-magazine-theme' ) : sprintf( __( 'View all %s', 'techzei-magazine-theme' ), $term->name ) ); ?></a><?php endif; endforeach; ?></nav></div>
			<div class="tz-v2-grid tz-v2-grid--<?php echo esc_attr( $key ); ?>"><?php foreach ( $tz_home_v2_sections[ $key ] as $id ) { echo techzei_tt5_home_v2_card( $id, $group[2] ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php if ( ! $tz_section_ad_rendered ) { echo techzei_tt5_ad_slot( 'home_sections' ); $tz_section_ad_rendered = true; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php endforeach; ?>
		<section class="tz-v2-section"><div class="tz-v2-section-head"><h2><?php esc_html_e( 'Explore topics', 'techzei-magazine-theme' ); ?></h2></div>
				<div class="tz-v2-grid tz-v2-grid--topics"><?php foreach ( array( 'phones', 'apple', 'android', 'reviews', 'how-to' ) as $slug ) { echo techzei_tt5_home_v2_topic( $slug ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</section>
		<?php endif; ?>
		<?php if ( $tz_home_v2_feed->posts || $tz_home_v2_page > 1 ) : ?>
		<section class="tz-v2-section" data-tz-more><div class="tz-v2-section-head"><h2><?php esc_html_e( 'More stories', 'techzei-magazine-theme' ); ?></h2></div>
			<?php if ( ! $tz_home_v2_feed->posts ) : ?><p><?php esc_html_e( 'No more stories on this page.', 'techzei-magazine-theme' ); ?></p><?php endif; ?>
			<div class="tz-v2-grid tz-v2-grid--more"><?php foreach ( $tz_home_v2_feed->posts as $index => $id ) { echo techzei_tt5_home_v2_card( $id, 'horizontal' ); if ( in_array( $index, array( 5, 11 ), true ) ) { echo techzei_tt5_ad_slot( 'home_feed' ); } } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<nav class="tz-v2-pagination" aria-label="<?php esc_attr_e( 'More stories pages', 'techzei-magazine-theme' ); ?>">
				<?php if ( $tz_home_v2_page > 1 ) : ?><a href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $tz_home_v2_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
				<?php if ( $tz_home_v2_page < $tz_home_v2_feed->max_num_pages ) : ?><a data-tz-more-next href="<?php echo esc_url( techzei_tt5_home_v2_page_url( $tz_home_v2_page + 1 ) ); ?>"><?php esc_html_e( 'Load more stories', 'techzei-magazine-theme' ); ?></a><?php endif; ?>
			</nav>
			<p class="tz-visually-hidden" data-tz-more-status role="status" aria-live="polite"></p>
		</section>
		<?php endif; ?>
		<?php if ( 1 === $tz_home_v2_page ) { techzei_tt5_home_v2_sidebar( $tz_home_v2_sections ); } ?>
	</main>
	<?php echo $tz_home_v2_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered theme blocks. ?>
</div>
<script>
// Enhance the real next-page link. Direct requests and no-JS navigation use
// exactly the same server-rendered pagination and allocation rules.
(() => {
	const section = document.querySelector('[data-tz-more]');
	if (!section || !window.fetch || !window.DOMParser) return;
	const grid = section.querySelector('.tz-v2-grid--more');
	const status = section.querySelector('[data-tz-more-status]');
	let loading = false, failed = false;
	section.addEventListener('click', async event => {
		const link = event.target.closest('[data-tz-more-next]');
		if (!link || !grid || !status || failed || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
		if (new URL(link.href).origin !== location.origin) return;
		event.preventDefault();
		if (loading) return;
		loading = true;
		link.setAttribute('aria-disabled', 'true');
		status.textContent = <?php echo wp_json_encode( __( 'Loading stories…', 'techzei-magazine-theme' ) ); ?>;
		try {
			const response = await fetch(link.href, { credentials: 'same-origin' });
			if (!response.ok) throw new Error('Page unavailable');
			const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
			const cards = [...doc.querySelectorAll('[data-tz-more] .tz-v2-grid--more > .tz-ds-card')];
			if (!cards.length) throw new Error('No stories found');
			const next = doc.querySelector('[data-tz-more-next]');
			const fragment = document.createDocumentFragment();
		const storyKey = link => {
			if (!link) return '';
			const url = new URL(link.href, response.url);
			url.hash = '';
			return url.href;
		};
		const seen = new Set([...((section.closest('main') || section).querySelectorAll('a[href]'))].map(storyKey));
		let added = 0;
		const imageReady = image => new Promise(resolve => {
			image.loading = 'eager';
			image.decoding = 'async';
			image.classList.add('tz-img-loaded');
			if (!image.getAttribute('src') && !image.getAttribute('srcset')) return resolve();
			// Preload responsive candidates before revealing their accompanying text.
			const preload = new Image();
			const timer = setTimeout(resolve, 1500);
			const finish = () => { clearTimeout(timer); resolve(); };
			preload.onload = () => {
				if (preload.decode) preload.decode().then(finish, finish);
				else finish();
			};
			preload.onerror = finish;
			if (image.sizes) preload.sizes = image.sizes;
			if (image.srcset) preload.srcset = image.srcset;
			if (image.getAttribute('src')) preload.src = image.src;
		});
		const images = [];
		cards.forEach(card => {
			const imported = document.importNode(card, true);
			const key = storyKey(imported.querySelector('h3 a'));
			if (key && seen.has(key)) return;
			if (key) seen.add(key);
			imported.classList.add('tz-card-enter');
			imported.style.setProperty('--tz-enter-delay', Math.min(added++ * 40, 240) + 'ms');
			imported.querySelectorAll('img').forEach(image => images.push(imageReady(image)));
			fragment.append(imported);
		});
		await Promise.all(images);
			const firstLink = fragment.querySelector('h3 a');
			grid.append(fragment);
			if (next) link.href = new URL(next.getAttribute('href'), response.url).href;
			else link.remove();
			status.textContent = <?php echo wp_json_encode( __( 'More stories loaded.', 'techzei-magazine-theme' ) ); ?>;
			if (firstLink) firstLink.focus();
		} catch (error) {
			// Let the next activation follow the original, crawlable URL.
			failed = true;
			status.textContent = <?php echo wp_json_encode( __( 'Could not load stories. Follow the link to open the next page.', 'techzei-magazine-theme' ) ); ?>;
		} finally {
			loading = false;
			link.removeAttribute('aria-disabled');
		}
	});
})();
</script>
<?php wp_footer(); ?>
</body></html>
