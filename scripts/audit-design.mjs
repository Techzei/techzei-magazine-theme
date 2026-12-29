// Read-only production baseline. Usage: node scripts/audit-design.mjs /absolute/output
import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';

const output = process.argv[2];
if (!output || !path.isAbsolute(output)) throw new Error('Pass an absolute output directory.');
// Opt in to a light/dark matrix; the default preserves baseline filenames.
const schemes = process.argv.includes('--schemes') ? ['light', 'dark'] : [null];
const pages = {
  home: 'https://techzei.com/',
  phones: 'https://techzei.com/topics/phones/',
  review: 'https://techzei.com/iphone-duo-vs-galaxy-z-fold8-ultra-which-foldable-should-you-buy/',
  guide: 'https://techzei.com/best-earbuds-under-5000-india/',
  howto: 'https://techzei.com/microsoft-account-passwordless/',
};
await mkdir(output, { recursive: true });
const browser = await chromium.launch({ headless: true });
const results = [];
try {
  for (const [name, url] of Object.entries(pages)) {
    for (const width of [360, 768, 1024, 1440]) for (const scheme of schemes) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      await page.addInitScript(({ scheme }) => {
        if (scheme) {
          try { localStorage.setItem('tz-color-mode', scheme); } catch (_) { /* Storage unavailable. */ }
        }
        window.tzAudit = { cls: 0, lcp: null };
        try {
          new PerformanceObserver(list => list.getEntries().forEach(e => { if (!e.hadRecentInput) window.tzAudit.cls += e.value; })).observe({ type: 'layout-shift', buffered: true });
          new PerformanceObserver(list => list.getEntries().forEach(e => { window.tzAudit.lcp = e.startTime; })).observe({ type: 'largest-contentful-paint', buffered: true });
        } catch (_) { /* Unsupported browser entry type. */ }
      }, { scheme });
      try {
        const response = await page.goto(url, { waitUntil: 'load', timeout: 45000 });
        await page.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(1200);
        const data = await page.evaluate(() => ({
          ...window.tzAudit, theme: document.documentElement.getAttribute('data-tz-theme'), title: document.title, canonical: document.querySelector('link[rel="canonical"]')?.href || null,
          description: document.querySelector('meta[name="description"]')?.content || null,
          ogUrl: document.querySelector('meta[property="og:url"]')?.content || null,
          schemaScripts: document.querySelectorAll('script[type="application/ld+json"]').length,
          breadcrumbs: document.querySelectorAll('[aria-label*="readcrumb"], .breadcrumbs, .tz-breadcrumbs').length,
          pagination: document.querySelectorAll('.wp-block-query-pagination, .pagination').length,
          overflow: document.documentElement.scrollWidth > innerWidth,
          images: [...document.images].map(i => ({ loaded: i.complete && i.naturalWidth > 0, loading: i.loading, width: i.getAttribute('width'), height: i.getAttribute('height') })),
        }));
        await page.screenshot({ path: path.join(output, `${name}-${width}${scheme ? `-${scheme}` : ''}.jpg`), type: 'jpeg', quality: 75 });
        results.push({ name, width, scheme, url: page.url(), status: response?.status(), ...data });
      } catch (error) {
        results.push({ name, width, scheme, url, error: String(error) });
      } finally { await page.close(); }
    }
  }
} finally { await browser.close(); }
await writeFile(path.join(output, 'baseline.json'), JSON.stringify({ capturedAt: new Date().toISOString(), results }, null, 2));
if (results.some(r => r.error || r.status >= 400)) process.exitCode = 1;
