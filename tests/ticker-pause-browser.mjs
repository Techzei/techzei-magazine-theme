import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const read = (path) => readFile(new URL(path, import.meta.url), 'utf8');
const [template, css, script] = await Promise.all([
	read('../templates/front-page.html'), read('../style.css'), read('../assets/js/navigation-fallback.js'),
]);
const button = template.match(/<button\b[^>]*\bdata-tz-ticker-control\b[^>]*>[^<]*<\/button>/)?.[0];
assert.ok(button, 'Template must contain the ticker control');
const fixture = `<div class="tz-trending" data-tz-ticker data-tz-ticker-mode="marquee" style="width:300px">
<ul class="tz-ticker-list wp-block-latest-posts">${Array.from({length: 8}, (_, i) => `<li><a href="#story-${i}">Long headline number ${i}</a></li>`).join('')}</ul>${button}</div>`;
const browser = await chromium.launch();
try {
	// Native hidden must work even if both JavaScript and theme CSS are absent.
	for (const styled of [false, true]) {
		const page = await browser.newPage({javaScriptEnabled: false});
		await page.setContent(`${styled ? `<style>${css}</style>` : ''}${fixture}`);
		assert.equal(await page.getByRole('button', {name: 'Pause headlines'}).count(), 0);
		await page.keyboard.press('Tab');
		assert.equal(await page.locator('a').first().evaluate((el) => el === document.activeElement), true);
		await page.close();
	}
	const page = await browser.newPage({viewport: {width: 1280, height: 800}, reducedMotion: 'reduce'});
	await page.setContent(`<style>${css}</style>${fixture}`);
	await page.addScriptTag({content: script});
	await page.waitForFunction(() => document.querySelector('.tz-trending').hasAttribute('data-tz-ticker-initialized'));
	const toggle = page.locator('.tz-ticker-toggle');
	assert.equal(await toggle.isVisible(), false);
	await page.emulateMedia({reducedMotion: 'no-preference'});
	await toggle.waitFor({state: 'visible'});
	await toggle.focus();
	assert.equal(await toggle.evaluate((el) => el.matches(':focus-visible')), true);
	await page.keyboard.press('Enter');
	assert.equal(await toggle.getAttribute('aria-pressed'), 'true');
	await page.keyboard.press('Space');
	assert.equal(await toggle.getAttribute('aria-pressed'), 'false');
	await page.emulateMedia({reducedMotion: 'reduce'});
	await toggle.waitFor({state: 'hidden'});
	await page.close();
	console.log('PASS ticker pause: no JS, reduced motion, keyboard and focus');
} finally { await browser.close(); }
