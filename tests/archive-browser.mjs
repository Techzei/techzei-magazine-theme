/** Archive geometry fixture; run with Playwright Chromium installed. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import { chromium } from 'playwright';

const styles = await Promise.all(['design-system.css', 'archive.css'].map(
	name => readFile(new URL(`../assets/css/${name}`, import.meta.url), 'utf8')
));
const browser = await chromium.launch({ headless: true });
const card = lead => `<li><article class="tz-ds-card tz-ds-card--horizontal ${lead ? 'tz-archive-lead' : ''}"><div class="tz-ds-image"><img alt="" width="360" height="270" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='270'/%3E"></div><div class="tz-ds-copy"><h3 class="tz-ds-title">A representative story title</h3></div></article></li>`;
try {
	for (const scheme of ['light', 'dark']) {
		for (const width of [320, 375, 600, 601, 1024, 1440]) {
			const page = await browser.newPage({ viewport: { width, height: 900 } });
			try {
				await page.setContent(`<html data-tz-scheme="${scheme}"><body><main class="tz-archive-v2 is-layout-constrained"><div class="tz-breadcrumbs-part"><nav class="tz-breadcrumbs">Home</nav></div><div class="tz-archive-v2-header tz-category--phones"><p class="tz-archive-v2-label">Category</p><h1 class="tz-archive-v2-title">Phones</h1><p class="tz-archive-v2-description">Latest stories in Phones.</p></div><div class="tz-archive-v2-feed"><ul class="tz-archive-v2-stories">${card(true)}${card(false)}${card(false)}</ul><nav class="tz-archive-v2-pagination"><span class="page-numbers current">1</span><a href="/page/2/">2</a></nav></div></main></body></html>`);
				for (const content of styles) await page.addStyleTag({ content });
				// Simulate WordPress's constrained child widths after theme styles.
				await page.addStyleTag({ content: 'body{margin:0}.is-layout-constrained > :where(div){max-width:650px;margin-inline:auto}.tz-breadcrumbs{max-width:760px;margin-inline:auto}' });
				const result = await page.evaluate(() => {
					const rect = selector => { const r = document.querySelector(selector).getBoundingClientRect(); return { left: r.left, right: r.right, width: r.width }; };
					return { crumb: rect('.tz-breadcrumbs'), title: rect('.tz-archive-v2-title'), card: rect('.tz-archive-lead'), second: rect('.tz-archive-v2-stories > li:nth-child(2)'), third: rect('.tz-archive-v2-stories > li:nth-child(3)'), image: rect('.tz-archive-lead .tz-ds-image'), copy: rect('.tz-archive-lead .tz-ds-copy'), scroll: document.documentElement.scrollWidth, background: getComputedStyle(document.querySelector('.tz-ds-card')).backgroundColor };
				});
				assert.ok(result.scroll <= width + 1, `${scheme} ${width}: overflow`);
				assert.ok(Math.abs(result.title.left - result.card.left) <= 1 && Math.abs(result.title.right - result.card.right) <= 1, `${scheme} ${width}: misaligned`);
				assert.ok(Math.abs(result.crumb.left - result.title.left) <= 1, `${scheme} ${width}: breadcrumb alignment`);
				if (width >= 960) assert.ok(Math.abs(result.second.left - result.third.left) > 100, `${scheme} ${width}: compact grid`);
				assert.ok(width <= 600 ? result.copy.left <= result.image.left + 1 : result.copy.left > result.image.left + 1, `${scheme} ${width}: lead layout`);
				assert.equal(result.background, scheme === 'dark' ? 'rgb(32, 43, 55)' : 'rgb(255, 255, 255)');
				await page.locator('.tz-archive-v2-header').evaluate(el => {
					el.insertAdjacentHTML('beforeend', '<span class="tz-archive-illustration" aria-hidden="true"><svg viewBox="0 0 42 42"><rect width="42" height="42"/></svg></span>');
				});
				const illustration = await page.locator('.tz-archive-illustration').boundingBox();
				const title = await page.locator('.tz-archive-v2-title').boundingBox();
				assert.ok(illustration && title && illustration.x >= title.x + title.width, `${scheme} ${width}: illustration overlaps title`);
				await page.emulateMedia({ reducedMotion: 'reduce' });
				assert.equal(await page.locator('.tz-archive-illustration svg').evaluate(el => getComputedStyle(el).animationName), 'none');
				if (process.env.TECHZEI_ARCHIVE_SCREENSHOT_DIR && [375, 1440].includes(width)) {
					await mkdir(process.env.TECHZEI_ARCHIVE_SCREENSHOT_DIR, { recursive: true });
					await page.locator('.tz-archive-v2-header').screenshot({ path: join(process.env.TECHZEI_ARCHIVE_SCREENSHOT_DIR, `archive-${width}-${scheme}.png`) });
				}
			} finally { await page.close(); }
		}
	}
	console.log('Archive geometry and scheme checks passed.');
} finally { await browser.close(); }
