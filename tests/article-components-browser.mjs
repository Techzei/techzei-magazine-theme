/** Browser checks using shipped article styles. Run with Playwright Chromium. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const components = await readFile(new URL('../assets/css/article-components.css', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  for (const width of [320, 768, 1600]) {
    for (const dark of [false, true]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      try {
        await page.setContent(`<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>
          :root { --tz-sticky-clearance:64px; --tz-line:#888; --tz-surface:${dark ? '#222' : '#fff'}; --tz-ink:${dark ? '#fff' : '#111'}; --tz-link:${dark ? '#ace' : '#246'}; --tz-accent:#278; --tz-accent-ink:${dark ? '#ace' : '#246'}; }
          body { margin:0; color:var(--tz-ink); background:var(--tz-surface) } .tz-article-flow { max-width:780px; margin:auto } .tz-share-links {display:flex} ${components}
          </style></head><body><main class="tz-article-layout"><header class="tz-article-head"><p class="tz-article-category"><a href="#">Review</a></p><h1 class="tz-article-title">A review</h1></header>
          <article class="tz-article-flow"><div class="tz-article-share-rail"><nav class="tz-share-links"><a href="#share">Share</a></nav></div><div class="tz-article-content"><h2 id="section">Section</h2><figure class="wp-block-table"><table><tr><td>Long comparison</td><td>More data</td></tr></table></figure><pre>${'code '.repeat(100)}</pre></div></article></main></body></html>`);
        const result = await page.evaluate(() => ({
          width: document.documentElement.scrollWidth,
          rail: getComputedStyle(document.querySelector('.tz-article-share-rail')).display,
          margin: getComputedStyle(document.querySelector('h2')).scrollMarginTop,
          table: getComputedStyle(document.querySelector('figure')).overflowX,
          code: getComputedStyle(document.querySelector('pre')).overflowX,
        }));
        assert.ok(result.width <= width, `${width}px overflow`);
        assert.equal(result.rail, width >= 1600 ? 'block' : 'none');
        assert.equal(result.margin, '80px');
        assert.equal(result.table, 'auto');
        assert.equal(result.code, 'auto');
      } finally { await page.close(); }
    }
  }
  console.log('Article component browser checks passed.');
} finally { await browser.close(); }
