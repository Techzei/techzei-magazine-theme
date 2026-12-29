/** Run with Node, Playwright and Chromium: node tests/home-redesign-browser.mjs */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

// Load the shipped styles, not a replica of their responsive rules. Fail if either
// asset is missing. No WordPress instance, network images or screenshot baseline needed.
const styles = await Promise.all(['design-system.css', 'home-redesign.css'].map(
	file => readFile(new URL(`../assets/css/${file}`, import.meta.url), 'utf8'),
));
const modifiers = ['phones', 'reviews', 'tech', 'more', 'topics'];
const image = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="640" height="400"%3E%3Crect width="640" height="400" fill="%23537f9f"/%3E%3C/svg%3E';
let nextId = 0;
function card(kind = 'vertical') {
	const id = ++nextId;
	return `<article class="tz-ds-card tz-ds-card--${kind} tz-category--phones">
		<div class="tz-ds-image"><img src='${image}' alt=""></div>
		<div class="tz-ds-copy"><span class="tz-ds-category">Phones</span>
		<h3 class="tz-ds-title"><a href="#story-${id}">${id}: A detailed headline about a new device and its software ${id % 2 ? 'with a particularly long descriptive title' : ''}</a></h3>
		<p class="tz-ds-meta">29 Dec 2026</p></div></article>`;
}
const markup = `<main class="tz-home-v2">
	<div class="tz-v2-mosaic">
		<div class="tz-v2-lead">${card('hero')}</div>
		<div class="tz-v2-mini-rail">${card('mini')}${card('mini')}</div>
	</div>
	<div class="tz-v2-guide-row">${card('horizontal')}${card('horizontal')}</div>
	${modifiers.map(mod => `<section class="tz-v2-section">
		<header class="tz-v2-section-head"><h2>${mod}</h2><a href="#${mod}">More ${mod}</a></header>
		<div class="tz-v2-grid tz-v2-grid--${mod}">${Array.from({ length: 5 }, () => card()).join('')}</div>
	</section>`).join('')}
</main>`;

const browser = await chromium.launch({ headless: true });
try {
	for (const width of [320, 360, 768, 1024, 1440]) {
		for (const scheme of ['light', 'dark']) {
			const label = `${width}px ${scheme}`;
			const page = await browser.newPage({ viewport: { width, height: 900 } });
			try {
				await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0}\n${styles.join('\n')}</style></head><body data-tz-scheme="${scheme}">${markup}</body></html>`);
				await page.locator('.tz-home-v2').waitFor();
				const hero = await page.locator('.tz-v2-lead .tz-ds-card--hero').evaluate(el => ({
					image: getComputedStyle(el.querySelector('.tz-ds-image')).position,
					background: getComputedStyle(el).backgroundColor,
					overlay: getComputedStyle(el, '::before').display,
				}));
				if (width < 768) {
					assert.equal(hero.image, 'relative', `${label}: mobile caption must not overlay the image`);
					assert.equal(hero.overlay, 'none');
				} else {
					assert.equal(hero.image, 'absolute', `${label}: desktop hero overlay remains intact`);
				}
				const layout = await page.evaluate(mods => {
					const bounds = el => {
						const r = el.getBoundingClientRect();
						return { x: r.x, y: r.y, right: r.right, width: r.width, height: r.height };
					};
					return {
						pageWidth: document.documentElement.scrollWidth,
						mosaic: Object.fromEntries(['lead', 'mini-rail'].map(name => [name, bounds(document.querySelector(`.tz-v2-${name}`))])),
						regions: [...document.querySelectorAll('.tz-home-v2, .tz-v2-mosaic, .tz-v2-mini-rail, .tz-v2-lead, .tz-v2-most-read, .tz-v2-guide-row, .tz-v2-section, .tz-v2-section-head, .tz-v2-grid, .tz-ds-card, .tz-ds-title a')].map(bounds),
						grids: mods.map(mod => {
							const grid = document.querySelector(`.tz-v2-grid--${mod}`);
							return grid && { display: getComputedStyle(grid).display, cards: [...grid.querySelectorAll('.tz-ds-card')].map(bounds) };
						}),
					};
				}, modifiers);
				assert.ok(layout.pageWidth <= width + 1, `${label}: page horizontal overflow (${layout.pageWidth})`);
				const { lead, 'mini-rail': rail } = layout.mosaic;
				if (width < 768) {
					assert.ok(lead.y < rail.y, `${label}: mobile mosaic order`);
				} else if (width < 1024) {
					assert.ok(Math.abs(lead.y - rail.y) < 2, `${label}: tablet mosaic placement`);
				} else {
					assert.ok(rail.x < lead.x && Math.abs(lead.y - rail.y) < 2, `${label}: desktop mosaic placement`);
				}
				for (const r of layout.regions) {
					assert.ok(r.width > 0 && r.height > 0 && r.x >= -1 && r.right <= width + 1, `${label}: hidden or off-screen region ${JSON.stringify(r)}`);
				}
				for (const [index, grid] of layout.grids.entries()) {
					assert.ok(grid, `${label}: missing ${modifiers[index]} grid`);
					assert.equal(grid.display, 'grid', `${label}: ${modifiers[index]} must use grid layout`);
					assert.equal(grid.cards.length, 5);
					const desktopColumns = { phones: 2, reviews: 5, tech: 4, more: 2, topics: 5 };
					const expectedColumns = width < 768 ? 1 : width < 1024 ? (modifiers[index] === 'more' ? 2 : 2) : desktopColumns[modifiers[index]];
					const firstRow = grid.cards.filter(c => Math.abs(c.y - grid.cards[0].y) < 2);
					assert.equal(firstRow.length, expectedColumns, `${label}: ${modifiers[index]} column count`);
					// On wide screens cards should share a row; at narrow widths they
					// must remain within the viewport and never overlap each other.
					if (width >= 1024) assert.ok(grid.cards.some(c => Math.abs(c.y - grid.cards[0].y) < 2 && c.x > grid.cards[0].x + 1), `${label}: ${modifiers[index]} failed to form columns`);
					for (let i = 0; i < grid.cards.length; i++) {
						for (const b of grid.cards.slice(i + 1)) {
							const a = grid.cards[i];
							const overlapX = Math.min(a.right, b.right) - Math.max(a.x, b.x);
							const overlapY = Math.min(a.y + a.height, b.y + b.height) - Math.max(a.y, b.y);
							assert.ok(overlapX <= 1 || overlapY <= 1, `${label}: overlapping ${modifiers[index]} cards`);
						}
					}
				}
				const links = await page.locator('.tz-home-v2 a').evaluateAll(els => els.map(el => el.getAttribute('href')));
				const cards = await page.locator('.tz-ds-card').evaluateAll(els => els.map(el => ({
					titles: el.querySelectorAll('.tz-ds-title a').length,
					links: el.querySelectorAll('a').length,
				})));
				assert.ok(cards.every(c => c.titles === 1 && c.links === 1), `${label}: duplicate or missing story link`);
				// Exercise the actual tab sequence, including links in section headers.
				for (const href of links) {
					await page.keyboard.press('Tab');
					const focused = await page.evaluate(() => {
						const el = document.activeElement;
						return { href: el?.getAttribute('href'), visible: el?.matches(':focus-visible'), outline: el && getComputedStyle(el).outlineStyle };
					});
					assert.equal(focused.href, href, `${label}: unexpected tab order`);
					assert.ok(focused.visible, `${label}: keyboard focus not visible on ${href}`);
					if (href.startsWith('#story-')) assert.notEqual(focused.outline, 'none', `${label}: missing card focus outline`);
				}
				await page.keyboard.press('Enter');
				assert.equal(await page.evaluate(() => location.hash), links.at(-1), `${label}: keyboard activation`);
				// Exercise the new sidebar independently of the legacy mosaic fixture.
				await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>body{margin:0;--tz-sticky-clearance:64px}${styles.join('\n')}</style></head><body data-tz-scheme="${scheme}"><main class="tz-home-v2"><div class="tz-v2-page-layout tz-v2-page-layout--sidebar"><div class="tz-v2-page-stories" style="min-height:2200px"><div class="tz-v2-mosaic"><div class="tz-v2-lead">${card('hero')}</div><div class="tz-v2-mini-rail">${card('mini')}</div></div></div><aside class="tz-v2-sidebar"><div class="tz-v2-sidebar-inner">${['Most read','Latest reviews','Follow Techzei','Newsletter'].map(t => `<section class="tz-v2-sidebar-module"><h2>${t}</h2><a href="#${t}">Link</a><div style="height:300px"></div></section>`).join('')}</div></aside></div></main>`);
				const sidebar = await page.locator('.tz-v2-sidebar-inner').evaluate(el => ({ position: getComputedStyle(el).position, overflow: getComputedStyle(el).overflowY, height: el.clientHeight, scroll: el.scrollHeight, top: getComputedStyle(el).top, x: el.getBoundingClientRect().x, storiesRight: document.querySelector('.tz-v2-page-stories').getBoundingClientRect().right }));
				if (width >= 1024) {
					assert.equal(sidebar.position, 'sticky', label);
					assert.equal(sidebar.top, '80px', label);
					assert.equal(sidebar.overflow, 'auto', label);
					assert.ok(sidebar.scroll > sidebar.height && sidebar.x >= sidebar.storiesRight, label);
				} else assert.equal(sidebar.position, 'static', label);
			} finally {
				await page.close();
			}
		}
	}
	console.log('Homepage redesign: responsive layout and keyboard checks passed.');
} finally {
	await browser.close();
}
