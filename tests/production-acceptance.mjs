/** Read-only live smoke test. Run manually: TECHZEI_QA_DIR=/tmp/techzei-qa node tests/production-acceptance.mjs */
import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';

const output = process.env.TECHZEI_QA_DIR;
if (!output) throw new Error('Set TECHZEI_QA_DIR to a local screenshot directory.');
await mkdir(output, { recursive: true });
const browser = await chromium.launch({ headless: true });
const pages = {
  home: 'https://techzei.com/',
  phones: 'https://techzei.com/topics/phones/',
  article: 'https://techzei.com/microsoft-account-passwordless/',
};
try {
  const widths = process.env.TECHZEI_QA_WIDTH ? [Number(process.env.TECHZEI_QA_WIDTH)] : [360, 1440];
  for (const width of widths) for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme: scheme });
    await context.addInitScript(() => {
      window.__tzQaShifts = [];
      window.__tzQaSources = [];
      if ('PerformanceObserver' in window) {
        try {
          new PerformanceObserver(list => {
            for (const entry of list.getEntries()) if (!entry.hadRecentInput) {
              window.__tzQaShifts.push(entry.value);
              if (entry.value > .05) window.__tzQaSources.push({
                value: entry.value,
                time: entry.startTime,
                nodes: (entry.sources || []).map(s => ({
                  tag: s.node?.nodeName, className: s.node?.className?.toString().slice(0, 120),
                  before: [s.previousRect.x, s.previousRect.y, s.previousRect.width, s.previousRect.height].map(Math.round),
                  after: [s.currentRect.x, s.currentRect.y, s.currentRect.width, s.currentRect.height].map(Math.round),
                })),
              });
            }
          }).observe({ type: 'layout-shift', buffered: true });
        } catch {}
      }
    });
    try {
      for (const [name, url] of Object.entries(pages)) {
        if (process.env.TECHZEI_QA_PAGE && process.env.TECHZEI_QA_PAGE !== name) continue;
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        try {
          const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 45000 });
          await page.waitForLoadState('load', { timeout: 20000 }).catch(() => {});
          await page.evaluate(() => document.fonts.ready);
          const initialShift = await page.evaluate(() => ({
            sum: (window.__tzQaShifts || []).reduce((a, b) => a + b, 0),
            sources: [...(window.__tzQaSources || [])],
            archiveCritical: !!document.getElementById('tz-archive-critical'),
          }));
          // Explicitly exercise the site toggle when available; OS preference alone
          // does not necessarily change a theme's persisted scheme.
          const toggle = page.locator('[data-tz-scheme-toggle]').first();
          if (await toggle.isVisible()) {
            const dark = await page.evaluate(() => document.documentElement.dataset.tzTheme === 'dark');
            if (dark !== (scheme === 'dark')) await toggle.click();
          }
          await page.evaluate(() => document.fonts.ready);
          const result = await page.evaluate(() => ({
            title: document.title, viewport: innerWidth, scrollWidth: document.documentElement.scrollWidth,
            theme: document.documentElement.dataset.tzTheme || null,
            version: [...document.querySelectorAll('link[href*="techzei-magazine-theme/style.css"]')].map(el => el.href),
            menus: [...document.querySelectorAll('.tz-mega-menu')].map(el => ({
              label: el.querySelector('summary')?.getAttribute('aria-label'),
              stories: el.querySelectorAll('.tz-mega-panel li a').length,
            })),
            mobileLinks: [...document.querySelectorAll('.tz-header-mobile-menu a')].map(el => el.textContent.trim()),
            topicIcons: document.querySelectorAll('.tz-topic-line-icon').length,
            h1: [...document.querySelectorAll('h1')].map(el => el.textContent.trim()).slice(0, 2),
            observedShiftSum: (window.__tzQaShifts || []).reduce((a, b) => a + b, 0),
            shiftSources: window.__tzQaSources || [],
          }));
          await page.screenshot({ path: join(output, `${name}-${width}-${scheme}.png`) });
          console.log(JSON.stringify({ name, width, scheme, status: response?.status(), errors, initialShift, ...result }));
        } finally { await page.close(); }
      }
    } finally { await context.close(); }
  }
} finally { await browser.close(); }
