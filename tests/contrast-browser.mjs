/** Synthetic #52 contrast and responsive control regression; no live site required. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const [base, header, experience] = await Promise.all([
  '../style.css', '../assets/css/sticky-header.css', '../assets/css/experience-controls.css',
].map(path => readFile(new URL(path, import.meta.url), 'utf8')));
const networks = ['x', 'facebook', 'linkedin', 'whatsapp', 'reddit'];
const links = prefix => networks.map(name =>
  `<a class="tz-share-${name}" href="#${prefix}-${name}">${name}</a>`).join('');
const browser = await chromium.launch();
try {
  for (const width of [360, 1440]) {
    const page = await browser.newPage({ viewport: { width, height: 800 } });
    try {
      await page.setContent(`<!doctype html><html class="tz-js"><head><meta name="viewport" content="width=device-width,initial-scale=1">
        <style>${base}\n${header}\n${experience}</style>
        <style>body { background: var(--tz-paper); color: var(--tz-ink); } .cre_cate_link { background: #f0f0f1; }</style>
        </head><body>
        <header class="tz-header-bar"><div class="tz-masthead">
          <details class="tz-header-mobile-menu"><summary>Menu</summary><nav><a href="#topic">Topic</a></nav></details>
          <button class="tz-search-toggle">Search</button><button class="tz-scheme-toggle">Mode</button>
        </div></header>
        <nav class="tz-share-links">${links('inline')}</nav>
        <article class="tz-article-content"><p><span class="cre_cate_link"><a href="#source">Source</a></span></p></article>
        <div class="tz-mobile-share-dock-part"><nav class="tz-mobile-share-dock">${links('dock')}</nav></div>
        </body></html>`);

      const ratio = locator => locator.evaluate(el => {
        const rgb = s => (s.match(/[\d.]+/g) || []).map(Number);
        const fg = rgb(getComputedStyle(el).color);
        let node = el, bg;
        while (node) {
          const color = rgb(getComputedStyle(node).backgroundColor);
          if (color.length === 3 || color[3] === 1) { bg = color; break; }
          node = node.parentElement;
        }
        if (!bg) return 0;
        const lum = c => c.slice(0, 3).map(v => v / 255)
          .map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4)
          .reduce((sum, v, i) => sum + v * [.2126, .7152, .0722][i], 0);
        const a = lum(fg), b = lum(bg);
        return (Math.max(a, b) + .05) / (Math.min(a, b) + .05);
      });
      for (const theme of ['light', 'dark']) {
        await page.evaluate(theme => { document.documentElement.dataset.tzTheme = theme; }, theme);
        const selectors = ['.tz-share-links a', '.cre_cate_link a'];
        if (width === 360) selectors.push('.tz-mobile-share-dock a');
        for (const selector of selectors) {
          for (const link of await page.locator(selector).all()) {
            for (const hover of [false, true]) {
              if (hover) await link.hover();
              const value = await ratio(link);
              assert.ok(value >= 4.5, `${width} ${theme} ${selector} hover=${hover}: ${value.toFixed(2)}:1`);
            }
            const box = await link.boundingBox();
            if (selector !== '.cre_cate_link a') assert.ok(box.height >= 43.99, `${selector} target height: ${box.height}`);
          }
        }
      }
      if (width === 360) {
        for (const selector of ['.tz-header-mobile-menu summary', '.tz-search-toggle', '.tz-scheme-toggle']) {
          const box = await page.locator(selector).boundingBox();
          assert.ok(box.width >= 44 && box.height >= 44, `${selector} touch target`);
        }
        await page.keyboard.press('Tab');
        const summary = page.locator('.tz-header-mobile-menu summary');
        assert.equal(await summary.evaluate(el => el.matches(':focus-visible')), true);
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('.tz-header-mobile-menu').getAttribute('open'), '');
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('.tz-header-mobile-menu nav a').evaluate(el => el === document.activeElement), true);
      }
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
    } finally { await page.close(); }
  }
  console.log('Share/source contrast and responsive accessibility checks passed.');
} finally { await browser.close(); }
