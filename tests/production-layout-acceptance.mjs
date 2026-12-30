/** Read-only live acceptance probe for homepage and archive issues. */
import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.env.TECHZEI_QA_BASE || 'https://techzei.com';
const browser = await chromium.launch();
try {
  for (const width of [360, 1440]) for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme: scheme });
    try {
      const page = await context.newPage();
      const response = await page.goto(base, { waitUntil: 'domcontentloaded', timeout: 45000 });
      assert.equal(response?.status(), 200);
      const toggle = page.locator('[data-tz-scheme-toggle]').first();
      if (await toggle.isVisible()) {
        const dark = await page.evaluate(() => document.documentElement.dataset.tzTheme === 'dark');
        if (dark !== (scheme === 'dark')) await toggle.click();
      }
      const cards = () => page.locator('.tz-home-v2 .tz-ds-card').evaluateAll(nodes => nodes.map(n => n.querySelector('a[href]')?.href).filter(Boolean));
      const before = await cards();
      assert.ok(before.length > 0);
      assert.equal(new Set(before).size, before.length, 'Duplicate homepage stories');
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      const next = page.locator('[data-tz-more-next]');
      if (await next.count()) {
        assert.ok(await next.getAttribute('href'), 'Missing crawlable fallback');
        const count = await page.locator('.tz-v2-grid--more .tz-ds-card').count();
        await next.focus();
        await page.keyboard.press('Enter');
        await page.waitForFunction(n => document.querySelectorAll('.tz-v2-grid--more .tz-ds-card').length > n, count, { timeout: 30000 });
        const after = await cards();
        assert.equal(new Set(after).size, after.length, 'Duplicate stories after loading');
      }
      const archive = await page.goto(`${base}/topics/phones/`, { waitUntil: 'domcontentloaded', timeout: 45000 });
      assert.equal(archive?.status(), 200);
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      const cardsOnPage = await page.locator('.tz-archive-v2-stories > li').count();
      assert.ok(cardsOnPage > 0 && cardsOnPage <= 10, `Unexpected archive count ${cardsOnPage}`);
      assert.ok(await page.locator('.tz-archive-v2-pagination .current').count(), 'No current page indicator');
      const archiveLinks = () => page.locator('.tz-archive-v2-stories .tz-ds-card').evaluateAll(nodes => nodes.map(n => n.querySelector('a[href]')?.href).filter(Boolean));
      const firstPage = await archiveLinks();
      const older = page.locator('.tz-archive-v2-pagination a').last();
      const nextUrl = await older.getAttribute('href');
      if (nextUrl) {
        await page.goto(nextUrl, { waitUntil: 'domcontentloaded', timeout: 45000 });
        const secondPage = await archiveLinks();
        assert.ok(secondPage.length > 0);
        assert.equal(firstPage.filter(url => secondPage.includes(url)).length, 0, 'Repeated archive story on page 2');
      }
      console.log(`${width}px ${scheme}: ${before.length} homepage cards, ${cardsOnPage} archive cards; passed`);
    } finally { await context.close(); }
  }
} finally { await browser.close(); }
