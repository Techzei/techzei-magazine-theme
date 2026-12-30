import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const read = path => readFile(new URL(path, import.meta.url), 'utf8');
const [ds, home, archive] = await Promise.all([
  read('../assets/css/design-system.css'),
  read('../assets/css/home-redesign.css'),
  read('../assets/css/archive.css'),
]);
const cards = execFileSync('php', [new URL('./editorial-card-fixture.php', import.meta.url).pathname], { encoding: 'utf8' });
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage({ viewport: { width: 1200, height: 900 } });
  await page.setContent(`<style>${ds}\n${home}\n${archive}\nsection { width: 500px; margin: 20px; } .tz-ds-card { min-height: 100px; }</style>
    <section class="tz-home-v2"><div class="tz-v2-mini-rail">${cards}</div><div class="tz-v2-review-list">${cards}</div></section>
    <section class="tz-archive-v2"><div class="tz-archive-v2-stories">${cards}</div></section>`);
  const all = page.locator('.tz-ds-card');
  assert.equal(await all.count(), 21);
  for (let i = 0; i < await all.count(); i++) {
    const card = all.nth(i);
    await card.hover();
    await page.waitForFunction(el => Math.abs(new DOMMatrix(getComputedStyle(el).transform).m42 + 6) < .1, await card.elementHandle());
    assert.notEqual(await card.evaluate(el => getComputedStyle(el).boxShadow), 'none');
    const image = card.locator('.tz-ds-image img');
    if (await image.count()) {
      await page.waitForFunction(el => new DOMMatrix(getComputedStyle(el).transform).a > 1.099, await image.elementHandle());
    }
  }
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await all.first().hover();
  assert.equal(await all.first().evaluate(el => getComputedStyle(el).transform), 'none');
  await page.close();
  console.log('Card hover lift, shadow, image zoom and reduced-motion checks passed.');
} finally {
  await browser.close();
}
