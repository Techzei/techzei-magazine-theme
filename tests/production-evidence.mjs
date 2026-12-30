/** Capture public, logged-out production evidence. No site changes or submissions. */
import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';

const output = process.env.TECHZEI_EVIDENCE_DIR;
if (!output) throw new Error('Set TECHZEI_EVIDENCE_DIR.');
await mkdir(output, { recursive: true });
const browser = await chromium.launch();
try {
  for (const width of [360, 1440]) for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme: scheme });
    try {
      for (const [name, url, sections] of [
        ['home', 'https://techzei.com/', { mosaic: '.tz-v2-mosaic', topics: '.tz-v2-grid--topics', phones: '.tz-v2-grid--phones', more: '.tz-v2-pagination' }],
        ['phones', 'https://techzei.com/topics/phones/', { archive: '.tz-archive-v2-header', pagination: '.tz-archive-v2-pagination' }],
        ['article', 'https://techzei.com/microsoft-account-passwordless/', { more: '.tz-article-more-read', author: '.tz-author-profile', navigation: '.tz-post-navigation' }],
      ]) {
        if (process.env.TECHZEI_EVIDENCE_ONLY && process.env.TECHZEI_EVIDENCE_ONLY !== name) continue;
        const page = await context.newPage();
        try {
          const response = await page.goto(url, { waitUntil: 'load', timeout: 45000 });
          if (!response?.ok()) throw new Error(`${name}: HTTP ${response?.status()}`);
          const toggle = page.locator('[data-tz-scheme-toggle]').first();
          if (await toggle.isVisible()) {
            const dark = await page.evaluate(() => document.documentElement.dataset.tzTheme === 'dark');
            if (dark !== (scheme === 'dark')) await toggle.click();
          }
          await page.evaluate(() => document.fonts.ready);
          await page.screenshot({ path: join(output, `${name}-${width}-${scheme}.png`) });
          for (const [section, selector] of Object.entries(sections)) {
            const element = page.locator(selector).first();
            if (await element.isVisible()) await element.screenshot({ path: join(output, `${name}-${section}-${width}-${scheme}.png`) });
          }
          if (name === 'home' && width === 1440) {
            const menu = page.locator('.tz-mega-menu summary').first();
            if (await menu.isVisible()) {
              await menu.click();
              await page.screenshot({ path: join(output, `home-menu-${width}-${scheme}.png`) });
            }
          }
        } finally { await page.close(); }
      }
    } finally { await context.close(); }
  }
} finally { await browser.close(); }
