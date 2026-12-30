/** Run with Node, Playwright and Chromium: node tests/home-redesign-browser.mjs */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const css = (await Promise.all(['design-system.css', 'home-redesign.css'].map(
	file => readFile(new URL(`../assets/css/${file}`, import.meta.url), 'utf8'),
))).join('\n');
let id = 0;
const image = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400"><rect width="640" height="400" fill="#314e68"/><circle cx="420" cy="180" r="110" fill="#78b7c4"/><rect x="70" y="90" width="220" height="190" rx="18" fill="#a3c7d2"/></svg>')}`;
function card(kind) {
	const n = ++id;
	if (kind === 'topic') return `<article class="tz-ds-card tz-ds-card--topic tz-category--${['phones','apple','android','reviews','how-to'][n % 5]}"><a href="#topic-${n}"><span class="tz-topic-heading"><span class="tz-ds-title">Topic</span><svg class="tz-topic-line-icon" viewBox="0 0 42 42" aria-hidden="true" focusable="false"><rect x="10" y="3" width="22" height="36" fill="none" stroke="currentColor"/></svg></span><span class="tz-ds-description">Practical tips and guides.</span><span class="tz-ds-meta">96 articles</span></a></article>`;
	return `<article class="tz-ds-card tz-ds-card--${kind}">${kind === 'text' || kind === 'topic' ? '' : `<div class="tz-ds-image"><img src='${image}' alt=""></div>`}
	<div class="tz-ds-copy"><span class="tz-ds-category">Phones</span><h3 class="tz-ds-title"><a href="#story-${n}">${n}: A detailed technology headline about a new device</a></h3><p class="tz-ds-meta">By Author · 29 Dec 2026</p></div></article>`;
}
const cards = (kind, count) => Array.from({ length: count }, () => card(kind)).join('');
const groups = { phones: ['horizontal', 6], reviews: ['portrait', 5], tech: ['vertical', 8], topics: ['topic', 5], more: ['horizontal', 12] };
const markup = `<main class="tz-home-v2"><div class="tz-v2-mosaic">
	<div class="tz-v2-lead">${card('hero')}</div><div class="tz-v2-mini-rail">${cards('mini', 3)}</div>
	<aside class="tz-v2-most-read"><h2>Editor’s picks</h2><ol>${Array.from({ length: 8 }, (_, i) => `<li><a href="#read-${i}"><img src='${image}' alt="" loading="lazy"><span>How to Get a Grok Email Address for Your Grok Bot ${i}</span></a></li>`).join('')}</ol></aside>
	</div><section class="tz-v2-section tz-v2-guides"><div class="tz-v2-section-head"><h2>Buying guides</h2><a href="#guides">View all</a></div><div class="tz-v2-guide-row">${cards('text', 3)}</div></section>
	${Object.entries(groups).map(([key, [kind, count]]) => `<section class="tz-v2-section"><div class="tz-v2-section-head"><h2>${key}</h2><a href="#${key}">View all</a></div><div class="tz-v2-grid tz-v2-grid--${key}">${cards(kind, count)}</div></section>`).join('')}
</main>`;
const browser = await chromium.launch({ headless: true });
try {
	for (const width of [360, 768, 1024, 1440]) for (const scheme of ['light', 'dark']) {
		const page = await browser.newPage({ viewport: { width, height: 900 } });
		try {
			await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0}${css}</style></head><body data-tz-scheme="${scheme}">${markup}</body></html>`);
			if (process.env.TECHZEI_SCREENSHOT_DIR && [360, 1440].includes(width)) {
				await page.screenshot({ path: `${process.env.TECHZEI_SCREENSHOT_DIR}/techzei-55-${width}-${scheme}.png` });
				await page.locator('.tz-v2-grid--topics').screenshot({ path: `${process.env.TECHZEI_SCREENSHOT_DIR}/techzei-topics-${width}-${scheme}.png` });
			}
			const layout = await page.evaluate(() => {
				const rect = el => { const r = el.getBoundingClientRect(); return { x: r.x, y: r.y, right: r.right, bottom: r.bottom }; };
				return { width: document.documentElement.scrollWidth,
					regions: Object.fromEntries(['lead', 'mini-rail', 'most-read', 'guides'].map(k => [k, rect(document.querySelector(`.tz-v2-${k}`))])),
					grids: Object.fromEntries(['phones', 'reviews', 'tech', 'topics', 'more'].map(k => [k, [...document.querySelectorAll(`.tz-v2-grid--${k} > *`)].map(rect)])),
				};
			});
			const label = `${width}px ${scheme}`;
			assert.equal(await page.locator('.tz-topic-line-icon').count(), 5, `${label}: topic illustrations`);
			const icon = await page.locator('.tz-topic-line-icon').first().evaluate(el => {
				const r = el.getBoundingClientRect();
				return { width: r.width, color: getComputedStyle(el).color };
			});
			assert.ok(icon.width >= 32 && icon.width <= 48 && icon.color !== 'rgba(0, 0, 0, 0)', `${label}: visible topic icon`);
			assert.ok(layout.width <= width, `${label}: page overflow`);
			assert.equal(await page.locator('.tz-v2-most-read li a img').count(), 8, `${label}: pick thumbnails`);
			assert.equal(await page.locator('.tz-v2-guide-row .tz-ds-card--text').count(), 3, `${label}: text cards`);
			assert.equal(await page.locator('.tz-v2-guide-row img').count(), 0, `${label}: text row has no images`);
			const railImage = await page.locator('.tz-v2-mini-rail .tz-ds-image').first().evaluate(el => {
				const r = el.getBoundingClientRect(); return { width: r.width, ratio: r.width / r.height };
			});
			assert.ok(railImage.width >= 90 && Math.abs(railImage.ratio - (width < 768 ? 4 / 3 : 16 / 9)) < .05, `${label}: rail thumbnail proportions ${JSON.stringify(railImage)}`);
			const picks = await page.locator('.tz-v2-most-read li a').first().evaluate(el => ({
				font: parseFloat(getComputedStyle(el).fontSize),
				thumb: el.querySelector('img').getBoundingClientRect().width,
			}));
			assert.ok(picks.font <= 16 && picks.thumb >= 48 && picks.thumb <= 64, `${label}: compact picks typography and thumbnail`);
			const { lead, 'mini-rail': rail, 'most-read': read, guides } = layout.regions;
			if (width < 768) assert.ok(lead.bottom <= rail.y && rail.bottom <= read.y && read.bottom <= guides.y, `${label}: stack order`);
			else if (width < 1024) assert.ok(rail.right <= lead.x && lead.bottom <= read.y && read.bottom <= guides.y, `${label}: tablet mosaic`);
			else assert.ok(rail.right <= lead.x && lead.right <= read.x && guides.y >= lead.bottom, `${label}: desktop mosaic`);
			const columns = width < 768 ? [1, 5, 1, 1, 1] : width < 1024 ? [2, 2, 2, 2, 2] : [2, 5, 4, 5, 2];
			Object.entries(layout.grids).forEach(([key, rows], i) => {
				assert.equal(rows.filter(r => Math.abs(r.y - rows[0].y) < 2).length, columns[i], `${label}: ${key} columns`);
				if (width < 768 && key === 'reviews') return; // Contained horizontal scroller.
				for (const r of rows) assert.ok(r.x >= 0 && r.right <= width + 1, `${label}: ${key} bounds`);
			});
			if (width < 768) {
				const row = await page.locator('.tz-v2-grid--reviews').evaluate(el => ({ scroll: el.scrollWidth, client: el.clientWidth, columns: getComputedStyle(el).gridTemplateColumns }));
				assert.ok(row.scroll > row.client, `${label}: portrait row scrolls ${JSON.stringify(row)}`);
			}
			await page.keyboard.press('Tab');
			assert.ok(await page.evaluate(() => document.activeElement.matches(':focus-visible')), `${label}: keyboard focus`);
		} finally { await page.close(); }
	}
	// Run the actual progressive enhancement against crawlable HTML pages.
	const template = await readFile(new URL('../templates/home-redesign-preview.php', import.meta.url), 'utf8');
	const script = template.match(/<script>\s*([\s\S]*?)<\/script>/)[1]
		.replace(/<\?php[\s\S]*?\?>/g, '"Status"');
	const page = await browser.newPage();
	try {
		const feed = (n, next) => `<section data-tz-more><div class="tz-v2-grid--more"><article class="tz-ds-card"><h3><a href="/story/${n}">Story ${n}</a></h3></article></div><nav>${next ? `<a data-tz-more-next href="/?tz_home_page=${next}">Load more stories</a>` : ''}</nav><p data-tz-more-status role="status"></p></section>`;
		await page.route('http://homepage.test/**', async route => {
			const n = Number(new URL(route.request().url()).searchParams.get('tz_home_page') || 1);
			await route.fulfill({ contentType: 'text/html', body: feed(n, n < 3 ? n + 1 : null) });
		});
		await page.goto('http://homepage.test/');
		assert.equal(await page.locator('[data-tz-more-next]').getAttribute('href'), '/?tz_home_page=2');
		await page.addScriptTag({ content: script });
		await page.locator('[data-tz-more-next]').focus();
		await page.keyboard.press('Enter');
		await page.locator('a[href="/story/2"]').waitFor();
		assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Story 2');
		assert.equal(await page.locator('[data-tz-more-next]').getAttribute('href'), 'http://homepage.test/?tz_home_page=3');
		await page.locator('[data-tz-more-next]').focus();
		await page.keyboard.press('Enter');
		await page.locator('a[href="/story/3"]').waitFor();
		assert.equal(await page.locator('[data-tz-more-next]').count(), 0);
		assert.equal(await page.locator('.tz-v2-grid--more > article').count(), 3);
	} finally { await page.close(); }
	console.log('Homepage mosaic responsive checks passed.');
} finally { await browser.close(); }
