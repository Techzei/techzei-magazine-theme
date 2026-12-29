import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const fixture = new URL('./editorial-card-fixture.php', import.meta.url);
const markup = execFileSync('php', [fixture.pathname], { encoding: 'utf8' });
execFileSync('php', [fixture.pathname, 'check']);
const css = await readFile(new URL('../assets/css/design-system.css', import.meta.url), 'utf8');
function contrast(a, b) {
  const luminance = hex => {
    let value = hex.trim().replace('#', '');
    if (value.length === 3) value = [...value].map(c => c + c).join('');
    const rgb = value.match(/../g).map(x => parseInt(x, 16) / 255)
      .map(c => c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
    return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
  };
  const x = luminance(a), y = luminance(b);
  return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}
const browser = await chromium.launch({ headless: true });
try {
  for (const width of [360, 768, 1024, 1440]) {
    for (const scheme of ['light', 'dark']) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      await page.setContent(`<!doctype html><html><head><style>${css}\nbody{margin:0;background:var(--tz-ds-paper)} main{max-width:1000px;margin:auto;padding:12px;display:grid;grid-template-columns:minmax(0,1fr);gap:16px} @media(min-width:768px){main{grid-template-columns:repeat(2,minmax(0,1fr))}.tz-ds-card--hero{grid-column:1/-1}.tz-ds-card--portrait{width:min(100%,280px)}}</style></head><body><main data-tz-scheme="${scheme}">${markup}</main></body></html>`);
      assert.equal(await page.locator('.tz-ds-card').count(), 7);
      const result = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > innerWidth,
        cards: [...document.querySelectorAll('.tz-ds-card')].map(card => ({
          width: card.getBoundingClientRect().width,
          links: card.querySelectorAll('a').length,
          text: card.querySelector('.tz-ds-title')?.getBoundingClientRect().width || 0,
        })),
        background: getComputedStyle(document.querySelector('.tz-ds-card')).backgroundColor,
      }));
      assert.equal(result.overflow, false, `${width} ${scheme} page overflow`);
      assert.ok(result.cards.every(c => c.width > 0 && c.text > 0 && c.links === 1));
      assert.equal(result.background, scheme === 'dark' ? 'rgb(32, 43, 55)' : 'rgb(255, 255, 255)');
      const tokens = await page.evaluate(() => {
        const style = getComputedStyle(document.querySelector('main'));
        return Object.fromEntries(['ink', 'reading', 'meta', 'link', 'card', 'paper', 'focus'].map(k => [k, style.getPropertyValue(`--tz-ds-${k}`)]));
      });
      for (const text of ['ink', 'reading', 'meta', 'link', 'focus']) {
        for (const surface of ['card', 'paper']) {
          assert.ok(contrast(tokens[text], tokens[surface]) >= 4.5, `${scheme}: ${text} on ${surface} contrast`);
        }
      }
      await page.keyboard.press('Tab');
      assert.equal(await page.evaluate(() => document.activeElement?.tagName), 'A');
      if (process.env.TZ_CARD_SCREENSHOTS) {
        await page.screenshot({ path: `${process.env.TZ_CARD_SCREENSHOTS}/cards-${width}-${scheme}.png`, fullPage: true });
      }
      await page.close();
    }
  }
  console.log('Seven card variants pass light/dark, viewport, link and keyboard checks.');
} finally {
  await browser.close();
}
