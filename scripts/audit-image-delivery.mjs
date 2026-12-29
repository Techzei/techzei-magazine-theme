// Read-only Chromium smoke check: node scripts/audit-image-delivery.mjs
import { chromium } from 'playwright';

const browser = await chromium.launch({ headless: true });
const urls = ['https://techzei.com/', 'https://techzei.com/topics/phones/'];
try {
  for (const url of urls) {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, deviceScaleFactor: 2 });
    try {
      const page = await context.newPage();
      const cdp = await context.newCDPSession(page);
      await cdp.send('Network.enable');
      await cdp.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 200000, uploadThroughput: 93750 });
      const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 60000 });
      const steps = [];
      // Bound the scan so an infinite feed cannot run indefinitely.
      for (let n = 0; n < 12; n++) {
        await page.waitForTimeout(1000);
        steps.push(await page.evaluate(() => ({
          y: Math.round(scrollY), width: document.documentElement.scrollWidth,
          visible: [...document.querySelectorAll('main img')].filter(i => {
            const r = i.getBoundingClientRect();
            return r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < innerHeight;
          }).map(i => ({ loaded: i.complete && i.naturalWidth > 0, complete: i.complete, src: i.currentSrc || i.src })),
        })));
        const moved = await page.evaluate(() => {
          const before = scrollY;
          // Theme smooth scrolling otherwise makes the immediate position read stale.
          window.scrollTo({ top: before + Math.round(innerHeight * .8), behavior: 'instant' });
          return scrollY > before;
        });
        if (!moved) break;
      }
      console.log(JSON.stringify({ url, status: response?.status(), network: '150ms / 1.6Mbps', steps }));
    } finally { await context.close(); }
  }
} finally { await browser.close(); }
