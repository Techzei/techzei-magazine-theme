import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const css = (await Promise.all(['style.css', 'assets/css/article.css', 'assets/css/design-system.css', 'assets/css/home-redesign.css'].map(file =>
	readFile(new URL(`../${file}`, import.meta.url), 'utf8'),
))).join('\n');
const browser = await chromium.launch();
try {
	for (const width of [375, 768, 1024, 1440]) {
		const page = await browser.newPage({ viewport: { width, height: 900 } });
		try {
			await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>${css}</style></head><body>
				<div class="tz-article-sidebar tz-discovery-sidebar"><div class="tz-sidebar-latest-module"><h2 class="wp-block-heading">Latest stories</h2></div>
				<section class="tz-latest-reviews"><h2>Latest reviews</h2></section><section class="tz-follow-techzei"><h2>Follow Techzei</h2></section></div>
				<main class="tz-home-v2"><div class="tz-v2-page-layout tz-v2-page-layout--sidebar"><div class="tz-v2-page-stories">Stories</div><aside class="tz-v2-sidebar"><div class="tz-v2-sidebar-inner"><section class="tz-v2-sidebar-module"><h2>Latest reviews</h2></section></div></aside></div></main>
			</body></html>`);
			const result = await page.evaluate(() => ({
				width: document.documentElement.scrollWidth,
				sizes: [...document.querySelectorAll('.tz-article-sidebar h2')].map(el => getComputedStyle(el).fontSize),
			}));
			assert.ok(result.width <= width, `${width}: sidebar overflow`);
			assert.equal(new Set(result.sizes).size, 1, `${width}: inconsistent heading sizes`);
			const home = await page.evaluate(() => ({
				width: document.documentElement.scrollWidth,
				display: getComputedStyle(document.querySelector('.tz-v2-page-layout')).display,
				position: getComputedStyle(document.querySelector('.tz-v2-sidebar-inner')).position,
			}));
			assert.ok(home.width <= width, `${width}: homepage sidebar overflow`);
			assert.equal(home.display === 'grid', width >= 1024, `${width}: sidebar breakpoint`);
			assert.equal(home.position === 'sticky', width >= 1024, `${width}: sidebar sticky breakpoint`);
		} finally { await page.close(); }
	}
	console.log('Sidebar heading scale and viewport checks passed.');
} finally { await browser.close(); }
