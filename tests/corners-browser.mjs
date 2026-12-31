import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const styles = await Promise.all(['style.css', 'assets/css/design-system.css', 'assets/css/sticky-header.css', 'assets/css/archive.css'].map(path => readFile(new URL(`../${path}`, import.meta.url), 'utf8')));
const browser = await chromium.launch();
try {
	const page = await browser.newPage();
	await page.setContent(`<style>${styles.join('\n')}</style><div class="tz-ds-card"></div><div class="tz-mega-thumb"></div><div class="tz-archive-v2-pagination"><a>1</a></div><div class="tz-ds-score">5</div><img class="wp-block-post-author__avatar">`);
	const radii = await page.evaluate(() => ['.tz-ds-card', '.tz-mega-thumb', '.tz-archive-v2-pagination a', '.tz-ds-score'].map(selector => getComputedStyle(document.querySelector(selector)).borderTopLeftRadius));
	assert.deepEqual(radii, ['12px', '6px', '6px', '999px']);
	await page.close();
	console.log('Corner scale checks passed.');
} finally { await browser.close(); }
