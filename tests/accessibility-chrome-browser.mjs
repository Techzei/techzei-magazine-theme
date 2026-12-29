import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const read = (path) => readFile(new URL(path, import.meta.url), 'utf8');
const [style, articleStyle, script] = await Promise.all([
	read('../style.css'), read('../assets/css/article.css'), read('../assets/js/navigation-fallback.js'),
]);
const browser = await chromium.launch();
const markup = `<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body><header class="tz-sticky-header" style="height:120px">Header</header>
<div class="tz-trending"><p>Latest headlines</p><ul class="tz-ticker-list wp-block-latest-posts">${Array.from({length: 12}, (_, i) => `<li><a href="#section">Long headline number ${i}</a></li>`).join('')}</ul><button class="tz-ticker-toggle" data-tz-ticker-control>Pause headlines</button></div>
<main class="tz-article-layout tz-layout-sidebar"><div class="tz-article-columns"><article class="tz-article-primary">
<div class="tz-article-toc-part"><nav class="tz-article-toc"><details open><summary>On this page</summary><ol><li><a href="#section">Section</a></li></ol></details></nav></div>
<div class="tz-article-content"><div style="height:1000px"></div><h2 id="section">Section</h2><div style="height:1200px"></div></div></article>
<aside class="tz-article-sidebar"><div class="tz-article-toc-sidebar-part"><nav class="tz-article-toc"><details open><summary>On this page</summary></details></nav></div><div class="tz-sticky-sidebar-module" style="height:70px">Reviews</div><div class="tz-sticky-sidebar-module" style="height:60px">Follow</div></aside></div></main></body></html>`;

try {
	for (const scenario of [
		{ width: 1280, noSidebar: true, js: true },
		{ width: 1280, noSidebar: false, js: true },
		{ width: 375, noSidebar: true, js: true },
		{ width: 900, noSidebar: true, js: true },
		{ width: 901, noSidebar: true, js: true },
		{ width: 1280, noSidebar: true, js: false },
		{ width: 1280, noSidebar: true, js: true, reduced: true },
	]) {
		const page = await browser.newPage({viewport: {width: scenario.width, height: 800}, reducedMotion: scenario.reduced ? 'reduce' : 'no-preference'});
		try {
			await page.setContent(markup);
			await page.addStyleTag({content: style});
			await page.addStyleTag({content: articleStyle});
			if (scenario.noSidebar) await page.locator('body').evaluate((body) => body.classList.add('tz-default-no-sidebar'));
			if (scenario.js) {
				await page.addScriptTag({content: script});
				await page.waitForFunction(() => document.documentElement.classList.contains('tz-interactions-ready'));
			}
			const inline = page.locator('.tz-article-toc-part');
			const sidebar = page.locator('.tz-article-toc-sidebar-part');
			assert.equal(await inline.isVisible(), scenario.noSidebar || scenario.width <= 900, JSON.stringify(scenario));
			assert.equal(await sidebar.isVisible(), !scenario.noSidebar && scenario.width > 900, JSON.stringify(scenario));
			const toggle = page.locator('.tz-ticker-toggle');
			if (!scenario.js || scenario.reduced || scenario.width <= 600) {
				assert.equal(await toggle.isVisible(), false, 'Inactive ticker must not expose a dead control');
			}
			if (scenario.js && !scenario.reduced && scenario.width > 900) {
				assert.equal(await toggle.isVisible(), true, 'Overflowing desktop ticker should have a control');
				await toggle.focus();
				await page.keyboard.press('Enter');
				assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
				await page.keyboard.press('Enter');
				assert.equal(await toggle.getAttribute('aria-pressed'), 'false');
				await page.locator('#section').evaluate((heading) => heading.scrollIntoView({behavior: 'instant'}));
				const geometry = await page.evaluate(() => ({header: document.querySelector('header').getBoundingClientRect().bottom, heading: document.querySelector('#section').getBoundingClientRect().top}));
				assert.ok(geometry.heading >= geometry.header, `Heading hidden by header: ${JSON.stringify(geometry)}`);
				if (!scenario.noSidebar) {
					const boxes = await page.locator('.tz-article-sidebar > div').evaluateAll((items) => items.map((item) => ({top: item.getBoundingClientRect().top, bottom: item.getBoundingClientRect().bottom})));
					for (let i = 1; i < boxes.length; i++) assert.ok(boxes[i].top >= boxes[i - 1].bottom, `Sticky groups overlap: ${JSON.stringify(boxes)}`);
				}
			}
			console.log('PASS', scenario);
		} finally { await page.close(); }
	}
} finally { await browser.close(); }
