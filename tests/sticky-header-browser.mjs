/**
 * Run with Playwright Chromium: node tests/sticky-header-browser.mjs
 * Browser fixture mirrors the header blocks; WordPress rendering needs staging QA.
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const read = (path) => readFile(new URL(path, import.meta.url), 'utf8');
const styles = await Promise.all(['../style.css', '../assets/css/sticky-header.css', '../assets/css/experience-controls.css'].map(read));
const scripts = await Promise.all(['../assets/js/navigation-fallback.js', '../assets/js/sticky-header.js', '../assets/js/experience-controls.js'].map(read));
const header = await read('../parts/header.html');
assert.match(header, /class="tz-scheme-toggle tz-mode-toggle" data-tz-scheme-toggle/);
assert.match(header, /"slug":"quick-links"/);
assert.doesNotMatch(scripts[1], /localStorage|data-tz-theme|data-tz-scheme/);

const browser = await chromium.launch();
try {
	for (const width of [320, 768, 1101, 1440]) {
		const page = await browser.newPage({ viewport: { width, height: 800 }, colorScheme: 'light' });
		try {
			await page.setContent(`<!doctype html><html><body><div class="wp-site-blocks">
				<header class="tz-sticky-header"><div class="tz-header-bar"><div class="tz-shell tz-masthead">
				<div class="tz-brand"><p class="wp-block-site-title"><a href="/">Techzei</a></p></div>
				<nav class="tz-header-primary"><ul class="wp-block-navigation__container">${['Home','News','Buying Guides','Apple','Android','Reviews','How To'].map(x => `<li class="wp-block-navigation-item"><a class="wp-block-navigation-item__content" href="#">${x}</a>${x === 'Reviews' ? '<details class="tz-mega-menu"><summary><span>⌄</span></summary><div class="tz-mega-panel">Stories</div></details>' : ''}</li>`).join('')}</ul></nav>
				<div class="tz-search-controls"><div class="tz-header-social"><a href="#">X</a></div>
				<button class="tz-scheme-toggle tz-mode-toggle" data-tz-scheme-toggle hidden aria-pressed="false">Dark</button>
				<button class="tz-search-toggle" data-tz-search-toggle><span class="tz-search-label">Search</span></button>
				<form id="tz-header-search" class="wp-block-search tz-header-search"><input type="search"></form>
				<details class="tz-header-mobile-menu"><summary>Menu</summary><nav><a href="#">Home</a><a href="#">News</a></nav></details>
				</div></div></div><div class="tz-quick-links"><div class="tz-quick-links-inner"><p class="tz-quick-links-label">Quick Links</p>
				<nav class="tz-quick-links-list"><ul class="wp-block-navigation__container"><li><a class="wp-block-navigation-item__content" href="#">A long shortcut</a></li></ul></nav>
				<p class="tz-quick-links-newsletter"><a href="#">Newsletter</a></p></div></div></header>
				<main style="height:2000px">Article</main></div></body></html>`);
			for (const content of styles) { await page.addStyleTag({ content }); }
			for (const content of [scripts[2], scripts[0], scripts[1]]) { await page.addScriptTag({ content }); }
			const bar = page.locator('.tz-header-bar');
			assert.equal(await page.locator('.tz-mega-menu summary span').evaluate(el => getComputedStyle(el).display), 'none');
			assert.equal(await page.locator('.tz-quick-links-list a').evaluate(el => getComputedStyle(el).fontSize), '14px');
			assert.equal((await bar.boundingBox()).height, width > 1100 ? 80 : 56);
			assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
			await page.locator('[data-tz-scheme-toggle]').click();
			assert.equal(await page.locator('html').getAttribute('data-tz-theme'), 'dark');
			assert.equal(await page.locator('[data-tz-scheme-toggle]').getAttribute('aria-pressed'), 'true');
			await page.locator('[data-tz-search-toggle]').click();
			assert.equal(await page.locator('[data-tz-search-toggle]').getAttribute('aria-expanded'), 'true');
			await page.keyboard.press('Escape');
			if (width <= 1100) {
				await page.locator('.tz-header-mobile-menu summary').click();
				assert.equal(await page.locator('.tz-header-mobile-menu').evaluate(el => el.open), true);
				await page.keyboard.press('Escape');
				assert.equal(await page.locator('.tz-header-mobile-menu').evaluate(el => el.open), false);
			}
			await page.evaluate(() => window.scrollTo({ top: 500, behavior: 'instant' }));
			if (width > 1100) { await page.waitForFunction(() => document.body.classList.contains('tz-header-compact')); }
			assert.equal((await bar.boundingBox()).y, width > 1100 ? -24 : 0);
			assert.ok((await page.locator('.tz-quick-links').boundingBox()).y < 0);
			if (width > 1100) {
				assert.equal((await page.locator('.tz-masthead').boundingBox()).height, 55);
				await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
				await page.waitForFunction(() => !document.body.classList.contains('tz-header-compact'));
				assert.equal((await page.locator('.tz-masthead').boundingBox()).height, 79);
			}
			console.log(`${width}px header passed`);
		} finally { await page.close(); }
	}
} finally { await browser.close(); }
