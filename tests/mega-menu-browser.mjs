import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const css = await readFile(new URL('../assets/css/sticky-header.css', import.meta.url), 'utf8');
const js = await readFile(new URL('../assets/js/sticky-header.js', import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
const item = (name) => `<li class="wp-block-navigation-item"><a class="wp-block-navigation-item__content" href="#${name}">${name}</a><details class="tz-mega-menu"><summary aria-label="More in ${name}">⌄</summary><div class="tz-mega-panel"><div class="tz-mega-heading"><strong>${name}</strong><a href="#more">Show more</a></div><ul><li><a href="#story">Story</a></li></ul></div></details></li>`;
const markup = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0} .wp-block-navigation__container{display:flex;list-style:none} ${css}</style></head><body><header class="tz-header-bar"><div class="tz-masthead"><nav class="tz-header-primary"><ul class="wp-block-navigation__container">${item('Phones')}${item('Reviews')}${item('HowTo')}</ul></nav><details class="tz-header-mobile-menu"><summary>Menu</summary><nav><a href="#phones">Phones</a></nav></details></div></header><main>Article</main></body></html>`;
try {
  for (const width of [375, 1100, 1280, 1600]) {
    const page = await browser.newPage({ viewport: { width, height: 900 } });
    try {
      await page.setContent(markup.replace('body{margin:0}', 'body{margin:0} main{min-height:500px;padding-top:100px}'));
      await page.addScriptTag({ content: js });
      if (width <= 1100) {
        assert.equal(await page.locator('.tz-header-primary').isVisible(), false);
        await page.locator('.tz-header-mobile-menu summary').click();
        assert.equal(await page.locator('.tz-header-mobile-menu nav').isVisible(), true);
      } else {
        const summaries = page.locator('.tz-mega-menu > summary');
        await page.locator('.wp-block-navigation-item').first().hover();
        await page.waitForFunction(() => document.querySelector('.tz-mega-menu').open);
        assert.equal(await page.locator('.tz-mega-panel').first().evaluate(el => getComputedStyle(el).animationName), 'tz-mega-enter');
        await page.locator('.tz-mega-panel').first().hover();
        assert.equal(await page.locator('.tz-mega-menu').first().evaluate(el => el.open), true);
        // Escape must dismiss a hover panel even when focus is outside it.
        await page.locator('main').evaluate(el => { el.tabIndex = -1; el.focus(); });
        await page.keyboard.press('Escape');
        await page.waitForFunction(() => !document.querySelector('.tz-mega-menu').open);
        assert.equal(await page.locator('main').evaluate(el => el === document.activeElement), true);
        await page.locator('main').hover();
        await page.waitForFunction(() => !document.querySelector('.tz-mega-menu').open);
        await summaries.first().focus();
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('.tz-mega-menu').first().evaluate(el => el.open), true);
        const box = await page.locator('.tz-mega-panel').first().boundingBox();
        assert.ok(box && box.x >= 0 && box.x + box.width <= width + 1);
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Show more');
        // Hovering a sibling must not hide the link currently used by keyboard.
        await page.locator('.wp-block-navigation-item').nth(1).hover();
        assert.equal(await page.locator('.tz-mega-menu').first().evaluate(el => el.open), true);
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Show more');
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('.tz-mega-menu').first().evaluate(el => el.open), false);
        assert.equal(await summaries.first().evaluate(el => el === document.activeElement), true);
        await summaries.first().click();
        await summaries.nth(1).click();
        await page.waitForFunction(() => document.querySelectorAll('.tz-mega-menu[open]').length === 1);
        await page.locator('main').click();
        assert.equal(await page.locator('.tz-mega-menu[open]').count(), 0);
      }
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    } finally { await page.close(); }
  }
  console.log('Mega-menu browser checks passed.');
} finally { await browser.close(); }
