import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const read = path => readFile(new URL('../' + path, import.meta.url), 'utf8');
const css = (await Promise.all(['style.css', 'assets/css/design-system.css', 'assets/css/home-redesign.css', 'assets/css/sticky-header.css', 'assets/css/experience-controls.css'].map(read))).join('\n');
const browser = await chromium.launch();
try {
	const page = await browser.newPage({ viewport: { width: 1440, height: 850 }, reducedMotion: 'no-preference' });
	await page.setContent(`<html><head><style>${css}\nbody{margin:0}.tz-ds-card{width:300px}.spacer{height:1200px}</style></head><body>
		<main class="tz-home-v2"><article class="tz-ds-card tz-motion-reveal is-visible"><div class="tz-ds-image"><img width="280" height="160" alt=""></div><a href="#story">Story</a></article>
		<div class="tz-v2-section-head"><h2>Latest</h2><a href="#story">View all</a></div>
		<details class="tz-mega-menu"><summary>Topics</summary><div class="tz-mega-panel"><ul><li>One</li><li>Two</li><li>Three</li><li>Four</li></ul></div></details>
		<button class="tz-mode-toggle" data-tz-scheme-toggle>Dark mode</button><div class="spacer"></div><div class="tz-v2-section-head"><h2>More</h2></div></main></body></html>`);
	await page.addScriptTag({ content: await read('assets/js/experience-controls.js') });
	await page.addScriptTag({ content: await read('assets/js/navigation-fallback.js') });
	await page.locator('.tz-ds-card').evaluate(el => el.getAnimations().forEach(a => a.finish()));
	await page.locator('.tz-ds-card').hover();
	await page.waitForTimeout(450);
	const card = await page.locator('.tz-ds-card').evaluate(el => ({ lift: new DOMMatrix(getComputedStyle(el).transform).m42, shadow: getComputedStyle(el).boxShadow, image: getComputedStyle(el.querySelector('img')).transform }));
	assert.ok(Math.abs(card.lift + 6) < .1, 'Revealed cards must still lift on hover');
	assert.notEqual(card.shadow, 'none');
	assert.notEqual(card.image, 'none');
	await page.locator('.tz-mega-menu summary').click();
	const delays = await page.locator('.tz-mega-panel li').evaluateAll(els => els.map(el => getComputedStyle(el).animationDelay));
	assert.equal(new Set(delays).size, 4, 'Menu stories must have distinct delays');
	await page.locator('[data-tz-scheme-toggle]').click();
	assert.equal(await page.locator('html').getAttribute('data-tz-theme'), 'dark');
	const icon = await page.locator('[data-tz-mode-icon="sun"]').evaluate(el => getComputedStyle(el).transitionDuration);
	assert.notEqual(icon, '0s');
	assert.equal(await page.getByText('View all').evaluate(el => getComputedStyle(el).borderTopStyle), 'solid');
	await page.locator('.tz-v2-section-head').last().scrollIntoViewIfNeeded();
	await page.waitForFunction(() => document.querySelectorAll('.tz-v2-section-head')[1].classList.contains('is-visible'));
	await page.close();
	console.log('Card hover, menu stagger, dark toggle, pills and scroll reveal passed.');
} finally { await browser.close(); }
