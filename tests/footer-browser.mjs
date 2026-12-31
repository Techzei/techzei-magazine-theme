import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const css = await readFile(new URL('../style.css', import.meta.url), 'utf8');
const browser = await chromium.launch();
try {
	for (const width of [375, 768, 1280]) {
		const page = await browser.newPage({ viewport: { width, height: 800 } });
		try {
			await page.setContent(`<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">
			<style>${css}</style><footer class="tz-footer">
			<div class="wp-block-columns"><div class="wp-block-column"><div class="wp-block-site-logo">Techzei</div>
			<p class="tz-footer-tagline">Independent technology journalism, from India.</p></div>
			<div class="wp-block-column">Explore</div><div class="wp-block-column">Company</div>
			<div class="wp-block-column"><a href="/feed/">RSS</a> <a href="https://youtube.com/@techzei">YouTube</a></div></div>
			<hr class="wp-block-separator"><p>© Techzei</p><p class="tz-made-in-india">Proudly made in India</p>
			<p class="tz-built-by">Built by jashjacob.com</p></footer>`);
			const result = await page.evaluate(() => ({
				width: document.documentElement.scrollWidth,
				columns: getComputedStyle(document.querySelector('.wp-block-columns')).gridTemplateColumns.split(' ').length,
				icon: getComputedStyle(document.querySelector('a[href="/feed/"]'), '::before').backgroundImage,
			}));
			assert.ok(result.width <= width, `${width}: footer overflow`);
			assert.equal(result.columns, width <= 780 ? 2 : 4);
			assert.notEqual(result.icon, 'none');
		} finally { await page.close(); }
	}
	console.log('Footer responsive and social icon checks passed.');
} finally { await browser.close(); }
