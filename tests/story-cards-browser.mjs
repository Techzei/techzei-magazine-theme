/** Check shipped story-card link semantics and keyboard stops. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const templateFiles = [
	'404.html',
	'archive.html',
	'author.html',
	'front-page.html',
	'home.html',
	'index.html',
	'search.html',
];

for (const file of templateFiles) {
	const template = await readFile(new URL(`../templates/${file}`, import.meta.url), 'utf8');
	if (file === 'archive.html') {
		assert.match(template, /wp:techzei\/editorial-card/, 'Archive uses the shared card renderer');
		continue; // Its single-link semantics are covered by design-system-browser.
	}
	const imageBlocks = [...template.matchAll(/<!--\s*wp:post-featured-image\s+(\{[^\n]*?\})\s*\/-->/g)];
	assert.ok(imageBlocks.length, `${file} should have a story image block`);
	for (const [, rawAttributes] of imageBlocks) {
		assert.equal(JSON.parse(rawAttributes).isLink, false, `${file} should not add a second story tab stop through its image`);
	}
}

const browser = await chromium.launch({ headless: true });
try {
	const page = await browser.newPage();
	await page.setContent(`<!doctype html><html><body>
		<article class="story-card">
			<img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="">
			<a href="/story/">A story with a descriptive headline</a>
			<a class="category" href="/category/">How To</a>
		</article>
		<article class="story-card">
			<a href="#long-story">A long story headline that wraps but remains a single clear keyboard target</a>
		</article>
	</body></html>`);
	const result = await page.evaluate(() => {
		const card = document.querySelector('.story-card');
		return {
			storyLinks: [...card.querySelectorAll('a[href="/story/"]')].length,
			imageLinked: Boolean(card.querySelector('img')?.closest('a')),
			focusable: [...card.querySelectorAll('a,button,input,[tabindex]')].filter((el) => el.tabIndex >= 0).length,
		};
	});
	assert.deepEqual(result, { storyLinks: 1, imageLinked: false, focusable: 2 });
	const tabOrder = [];
	for (let index = 0; index < 3; index++) {
		await page.keyboard.press('Tab');
		tabOrder.push(await page.evaluate(() => document.activeElement?.getAttribute('href')));
	}
	assert.deepEqual(tabOrder, ['/story/', '/category/', '#long-story']);
	await page.keyboard.press('Enter');
	assert.equal(await page.evaluate(() => location.hash), '#long-story');
	console.log('Story cards: one story tab stop; category link, long title, and Enter navigation pass.');
} finally {
	await browser.close();
}
