import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const css = (await Promise.all(['style.css', 'assets/css/article.css', 'assets/css/design-system.css', 'assets/css/home-redesign.css'].map(file =>
	readFile(new URL(`../${file}`, import.meta.url), 'utf8'),
))).join('\n');
const browser = await chromium.launch();
try {
	for (const width of [375, 768, 1024, 1440]) {
		const page = await browser.newPage({ viewport: { width, height: 720 } });
		try {
			await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>${css}</style></head><body>
				<div class="tz-article-sidebar tz-discovery-sidebar"><div class="tz-sidebar-latest-module"><h2 class="wp-block-heading">Latest stories</h2></div>
				<section class="tz-latest-reviews"><h2>Latest reviews</h2></section><section class="tz-follow-techzei"><h2>Follow Techzei</h2></section></div>
				<main class="tz-home-v2"><aside class="tz-v2-sidebar"><div class="tz-v2-sidebar-inner"><section class="tz-v2-sidebar-module"><h2>Latest reviews</h2></section><section class="tz-v2-sidebar-module"><h2>Follow Techzei</h2></section></div></aside></main>
			</body></html>`);
			const result = await page.evaluate(() => ({
				width: document.documentElement.scrollWidth,
				sizes: [...document.querySelectorAll('.tz-article-sidebar h2')].map(el => getComputedStyle(el).fontSize),
			}));
			assert.ok(result.width <= width, `${width}: sidebar overflow`);
			assert.equal(new Set(result.sizes).size, 1, `${width}: inconsistent heading sizes`);
			const home = await page.evaluate(() => ({
				width: document.documentElement.scrollWidth,
				display: getComputedStyle(document.querySelector('.tz-v2-sidebar-inner')).display,
				columns: getComputedStyle(document.querySelector('.tz-v2-sidebar-inner')).gridTemplateColumns.split(' ').length,
			}));
			assert.ok(home.width <= width, `${width}: homepage sidebar overflow`);
			assert.equal(home.display, 'grid', `${width}: discovery modules use a grid`);
			assert.equal(home.columns, width < 768 ? 1 : 2, `${width}: discovery columns`);
		} finally { await page.close(); }
	}
	const navigation = await readFile(new URL('../assets/js/navigation-fallback.js', import.meta.url), 'utf8');
	{
		const page = await browser.newPage({ viewport: { width: 1440, height: 800 } });
		try {
			await page.setContent(`<!doctype html><style>${css}</style><body><div style="height:2400px;display:grid;grid-template-columns:2fr 1fr"><main></main>
			<aside class="tz-article-sidebar"><div class="tz-sidebar-latest-module"><div class="tz-latest-stories" style="height:1200px">Latest</div></div><div>Follow</div></aside></div></body>`);
			await page.addScriptTag({ content: navigation });
			const tall = await page.locator('.tz-sidebar-latest-module').evaluate(el => ({
				height: el.clientHeight, scroll: el.scrollHeight, tab: el.getAttribute('tabindex'),
			}));
			assert.ok(tall.height <= 520 && tall.scroll > tall.height, 'Tall Latest panel stays within the viewport');
			assert.equal(tall.tab, '0', 'Scrollable panel is keyboard accessible');
		} finally { await page.close(); }
	}
	for (const [width, disabled] of [[1440, false], [1440, true], [768, false]]) {
		const page = await browser.newPage({ viewport: { width, height: 800 } });
		try {
			await page.setContent(`<!doctype html><style>${css}
				.test-layout { display:grid; grid-template-columns: 2fr 1fr; }
				.test-article { height:2400px; }
			</style><body class="${disabled ? 'tz-sticky-sidebar-modules-off' : ''}"><div class="test-layout"><main class="test-article"></main>
			<aside class="tz-article-sidebar"><div style="height:120px">TOC</div>
			<div class="tz-sidebar-latest-module" style="height:250px"><div class="tz-latest-stories">Latest</div></div>
			<div style="height:80px">Reviews</div><div class="tz-sidebar-follow" style="height:80px">Follow</div></aside></div></body>`);
			await page.addScriptTag({ content: navigation });
			await page.evaluate(() => window.scrollTo(0, 600));
			const result = await page.evaluate(() => {
				const latest = document.querySelector('.tz-sidebar-latest-module');
				const follow = document.querySelector('.tz-sidebar-follow');
				return { position: getComputedStyle(latest).position, top: latest.getBoundingClientRect().top,
					followTop: follow.getBoundingClientRect().top, bottom: latest.getBoundingClientRect().bottom };
			});
			assert.equal(result.position, width > 900 && !disabled ? 'sticky' : 'static');
			if (width > 900 && !disabled) {
				assert.ok(result.top >= 0 && result.top < 300, 'Latest follows the viewport');
				assert.ok(result.followTop >= result.bottom, 'Follow does not overlap Latest');
			}
		} finally { await page.close(); }
	}
	for (const width of [768, 1024, 1440]) {
		const page = await browser.newPage({ viewport: { width, height: 800 } });
		try {
			await page.setContent(`<!doctype html><style>${css}
				.wp-site-blocks .has-global-padding { padding-left: 0; padding-right: 0; }
			</style><div class="wp-site-blocks"><div class="wp-block-group has-global-padding tz-article-sidebar tz-discovery-sidebar">
			<section class="tz-latest-stories"><h2>Latest stories</h2></section><section class="tz-follow-techzei">Follow</section></div></div>`);
			const sidebar = await page.locator('.tz-article-sidebar').evaluate(el => {
				const style = getComputedStyle(el);
				return { left: style.paddingLeft, top: style.paddingTop, border: style.borderLeftWidth };
			});
			assert.equal(sidebar.left, width > 900 ? '24px' : '0px', `${width}: divider inset`);
			assert.equal(sidebar.border, width > 900 ? '1px' : '0px', `${width}: divider`);
			if (width <= 900) assert.equal(sidebar.top, '32px', 'Mobile keeps top spacing');
		} finally { await page.close(); }
	}
	for (const width of [768, 1440]) {
		const page = await browser.newPage({ viewport: { width, height: 720 } });
		try {
			await page.setContent(`<!doctype html><style>${css}
				.test-layout { display: grid; grid-template-columns: 2fr 1fr; }
				.test-article { height: 2400px; }
			</style><body><div class="test-layout"><main class="test-article"></main>
			<aside class="tz-article-sidebar"><div class="wp-block-template-part"><div class="tz-article-toc-sidebar-part" style="height:500px">Long TOC</div></div><div style="height:250px">Latest</div>
			<div class="wp-block-template-part" style="height:100px"><div class="tz-sticky-sidebar-module">Last widget</div></div>
			<div style="display:none">Hidden widget</div></aside></div></body>`);
			await page.addScriptTag({ content: navigation });
			await page.evaluate(() => window.scrollTo(0, 600));
			const result = await page.evaluate(() => {
				const widget = document.querySelector('.wp-block-template-part:has(.tz-sticky-sidebar-module)');
				return { position: getComputedStyle(widget).position, top: widget.getBoundingClientRect().top };
			});
			assert.equal(result.position, width > 900 ? 'sticky' : 'static', `${width}: last widget position`);
			if (width > 900) assert.ok(result.top >= 0 && result.top < 300, 'Last widget follows the scroll');
		} finally { await page.close(); }
	}
	for (const width of [375, 1280]) {
		const page = await browser.newPage({ viewport: { width, height: 900 } });
		try {
			await page.setContent(`<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">
			<style>.is-layout-constrained > :where(*) { max-width: 760px; margin-inline: auto; } ${css}</style>
			<main class="tz-article-layout tz-layout-sidebar"><div class="tz-article-head is-layout-constrained">
			<h1 class="tz-article-title">How to Remove Your Microsoft Account Password (Go Passwordless)</h1></div>
			<div class="is-layout-constrained"><div class="tz-article-content">Article body</div></div></main>`);
			const result = await page.evaluate(() => {
				const title = document.querySelector('h1');
				return { width: title.getBoundingClientRect().width, font: parseFloat(getComputedStyle(title).fontSize),
					lines: Math.round(title.getBoundingClientRect().height / parseFloat(getComputedStyle(title).lineHeight)),
					body: document.querySelector('.tz-article-content').getBoundingClientRect().width };
			});
			if (width > 900) {
				assert.ok(result.width > 1000 && result.font <= 48 && result.lines <= 2, 'Desktop headline uses wider canvas');
				assert.ok(result.body <= 760, 'Prose remains constrained');
			} else assert.ok(result.width <= width, 'Mobile headline fits viewport');
		} finally { await page.close(); }
	}
	console.log('Sidebar layout, sticky widget and headline checks passed.');
} finally { await browser.close(); }
