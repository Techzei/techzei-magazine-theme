import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const base = await readFile(new URL('../style.css', import.meta.url), 'utf8');
const experience = await readFile(new URL('../assets/css/experience-controls.css', import.meta.url), 'utf8');
const browser = await chromium.launch();
try {
  const page = await browser.newPage();
  await page.setContent(`<!doctype html><style>${base}</style><style>body { background: #f7f5f0; } .cre_cate_link { background: #f0f0f1; }</style><style>${experience}</style>
    <nav class="tz-share-links"><a class="tz-share-facebook">Facebook</a><a class="tz-share-whatsapp">WhatsApp</a></nav>
    <article class="tz-article-content"><ul class="credits"><li><span class="cre_cate_link"><a href="#source">Source</a></span></li></ul></article>`);
  async function ratio(selector) {
    return page.locator(selector).evaluate(el => {
      const rgb = s => (s.match(/[\d.]+/g) || []).map(Number);
      const fg = rgb(getComputedStyle(el).color);
      let node = el, bg;
      while (node) {
        const color = rgb(getComputedStyle(node).backgroundColor);
        if (color.length === 3 || color[3] === 1) { bg = color; break; }
        node = node.parentElement;
      }
      if (!bg) return 0;
      const lum = c => c.slice(0, 3).map(v => v / 255).map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4)
        .reduce((sum, v, i) => sum + v * [.2126, .7152, .0722][i], 0);
      const a = lum(fg), b = lum(bg);
      return (Math.max(a, b) + .05) / (Math.min(a, b) + .05);
    });
  }
  for (const theme of ['light', 'dark']) {
    await page.evaluate(theme => { document.documentElement.dataset.tzTheme = theme; }, theme);
    for (const selector of ['.tz-share-facebook', '.tz-share-whatsapp', '.cre_cate_link a']) {
      const value = await ratio(selector);
      assert.ok(value >= 4.5, `${theme} ${selector}: ${value.toFixed(2)}:1`);
      await page.locator(selector).hover();
      const hover = await ratio(selector);
      assert.ok(hover >= 4.5, `${theme} ${selector} hover: ${hover.toFixed(2)}:1`);
    }
  }
  console.log('Share and source contrast checks passed.');
} finally { await browser.close(); }
