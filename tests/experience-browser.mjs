/** Synthetic browser checks for #42; does not connect to a site or provider. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';
const [theme, tokens, css, script] = await Promise.all([
	'../style.css', '../assets/css/design-system.css', '../assets/css/experience-controls.css', '../assets/js/experience-controls.js',
].map(path => readFile(new URL(path, import.meta.url), 'utf8')));
const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">
<script>${script}</script><style>${theme}\n${tokens}\n${css}</style></head><body>
<header><button data-tz-scheme-toggle class="tz-scheme-toggle tz-mode-toggle" hidden aria-label="Dark mode" aria-pressed="false">◐</button></header>
<main><article class="tz-ds-card"><h2 class="tz-ds-title"><a href="/story">Story</a></h2></article>
<nav class="tz-topic-nav"><span class="tz-topic-phone"><a class="wp-block-navigation-item__content" href="/phones">Phones</a></span></nav>
<div class="tz-share-links"><a class="tz-share-x" href="/share">X</a></div>
<aside class="tz-sponsored-slot tz-sponsored-slot--below-hero"><span class="tz-sponsored-label">Sponsored</span><div class="tz-sponsored-space" aria-hidden="true"></div></aside>
<section class="tz-newsletter-signup"><h2>Newsletter</h2><form><label>Email<input type="email" required></label><button>Subscribe</button></form><p class="tz-newsletter-message" role="status"></p></section></main>
<footer>Footer</footer></body></html>`;
const browser = await chromium.launch({ headless: true });
try {
	for (const width of [320, 768, 1440]) {
		const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme: 'dark' });
		await context.route('https://example.test/**', route => route.fulfill({ contentType: 'text/html', body: html }));
		const page = await context.newPage();
		await page.goto('https://example.test/');
		assert.equal(await page.locator('html').getAttribute('data-tz-theme'), 'light');
		const toggle = page.locator('[data-tz-scheme-toggle]');
		assert.equal(await toggle.getAttribute('aria-pressed'), 'false');
		assert.equal(await toggle.locator('svg').count(), 2);
		assert.equal(await toggle.locator('[data-tz-mode-icon="moon"]').evaluate(el => el.getBoundingClientRect().width), 24);
		assert.equal(await toggle.locator('[data-tz-mode-icon="sun"]').evaluate(el => getComputedStyle(el).opacity), '0');
		const metrics = () => page.evaluate(() => ({
			overflow: document.documentElement.scrollWidth > innerWidth,
			label: document.querySelector('.tz-sponsored-label').getBoundingClientRect().height,
			space: document.querySelector('.tz-sponsored-space').getBoundingClientRect().height,
			message: document.querySelector('.tz-newsletter-message').getBoundingClientRect().height,
		}));
		const before = await metrics();
		assert.equal(before.overflow, false);
		assert.ok(before.label > 0 && before.space >= 90);
		await page.keyboard.press('Tab');
		assert.equal(await toggle.evaluate(el => el === document.activeElement), true);
		await page.keyboard.press('Enter');
		assert.equal(await page.locator('html').getAttribute('data-tz-theme'), 'dark');
		assert.equal(await page.locator('.tz-topic-phone a').evaluate(el => getComputedStyle(el, '::before').filter), 'invert(1)');
		assert.equal(await page.locator('.tz-share-x').evaluate(el => getComputedStyle(el).color), 'rgb(245, 245, 245)');
		await page.goto('https://example.test/next');
		assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
		await page.reload();
		assert.equal(await page.locator('html').getAttribute('data-tz-theme'), 'dark');
		await page.locator('.tz-newsletter-message').evaluate(el => { el.textContent = 'You are subscribed.'; });
		assert.equal((await metrics()).message, before.message);
		await context.close();
	}
	const legacy = await browser.newContext({ colorScheme: 'dark' });
	await legacy.route('https://example.test/**', route => route.fulfill({ contentType: 'text/html', body: html.replace(/<header>.*?<\/header>/, '<header><div class="tz-search-controls"></div></header>') }));
	const legacyPage = await legacy.newPage();
	await legacyPage.goto('https://example.test/legacy');
	const legacyToggle = legacyPage.locator('[data-tz-scheme-toggle]');
	assert.equal(await legacyToggle.count(), 1);
	assert.equal(await legacyToggle.getAttribute('aria-pressed'), 'false');
	await legacyToggle.click();
	assert.equal(await legacyPage.locator('html').getAttribute('data-tz-theme'), 'dark');
	await legacy.close();
	console.log('Experience mode, reserved space and responsive checks passed.');
} finally {
	await browser.close();
}
