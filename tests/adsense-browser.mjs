import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile, mkdir } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright';

const css = await readFile(new URL('../assets/css/adsense.css', import.meta.url), 'utf8');
const dark = await readFile(new URL('../assets/css/experience-controls.css', import.meta.url), 'utf8');
const js = await readFile(new URL('../assets/js/adsense.js', import.meta.url), 'utf8');
const fixture = execFileSync('php', [new URL('./adsense.php', import.meta.url).pathname, '--fixture'], { encoding: 'utf8' });
const dir = process.env.TECHZEI_SCREENSHOT_DIR || join(tmpdir(), 'techzei-ads-preview');
await mkdir(dir, { recursive: true });
const browser = await chromium.launch();
try {
  for (const width of [360, 1440]) for (const mode of ['light', 'dark']) {
    const page = await browser.newPage({ viewport: { width, height: 900 } });
    await page.setContent(`<!doctype html><html data-tz-theme="${mode}"><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>${dark}\n${css}\nbody{margin:0;font:16px/1.6 Georgia,serif}main{max-width:1100px;margin:auto;padding:16px}p{max-width:70ch}.preview-columns{display:grid;grid-template-columns:minmax(0,3fr) minmax(0,1fr);gap:24px}@media(max-width:767px){.preview-columns{display:block}}</style></head><body><main><h1>Advertising placement preview</h1><div id="hero"></div><div class="preview-columns"><article><p>Editorial content continues below the labelled placement.</p><div id="content"></div></article><aside id="sidebar"></aside></div><div id="slots">${fixture}</div></main></body></html>`);
    await page.evaluate(() => {
      for (const [placement, target] of [['below-hero','hero'], ['article-content','content'], ['article-sidebar','sidebar']]) {
        document.getElementById(target).append(document.querySelector(`.tz-ad-slot--${placement}`));
      }
    });
    const layout = await page.evaluate(() => ({ width: document.documentElement.scrollWidth, labels: [...document.querySelectorAll('.tz-ad-label')].map(e => e.textContent), slots: [...document.querySelectorAll('.tz-ad-placeholder')].map(e => e.getBoundingClientRect().height), sidebar: getComputedStyle(document.querySelector('.tz-ad-slot--article-sidebar')).position }));
    assert.equal(layout.width, width);
    assert.ok(layout.labels.every(label => label === 'Advertisement'));
    assert.ok(layout.slots.filter(height => height > 0).every(height => height >= (width === 360 ? 50 : 90)));
    if (width === 1440) assert.equal(layout.sidebar, 'sticky');
    await page.screenshot({ path: join(dir, `ads-${width}-${mode}.png`), fullPage: true });
    await page.close();
  }
  const page = await browser.newPage({ viewport: { width: 360, height: 800 } });
  let requests = 0;
  await page.route('https://pagead2.googlesyndication.com/**', async route => { requests++; await route.fulfill({ contentType: 'application/javascript', body: 'window.adsbygoogle=[]' }); });
  await page.setContent(`<!doctype html><style>${css}</style><div style="height:2200px"></div><div class="tz-ad-slot"><span class="tz-ad-label">Advertisement</span><ins class="adsbygoogle" data-ad-client="ca-pub-1111111111111111" data-ad-slot="1234567890"></ins></div>`);
  await page.addScriptTag({ content: js });
  await page.waitForTimeout(150);
  assert.equal(requests, 0, 'Below-fold ad loaded too early');
  await page.locator('ins').scrollIntoViewIfNeeded();
  await page.waitForFunction(() => Array.isArray(window.adsbygoogle) && window.adsbygoogle.length > 0);
  assert.equal(requests, 1);
  const reserved = await page.locator('.tz-ad-slot').boundingBox();
  await page.locator('ins').evaluate(el => { const creative = document.createElement('div'); creative.style.height = '80px'; el.append(creative); });
  const filled = await page.locator('.tz-ad-slot').boundingBox();
  assert.equal(filled.height, reserved.height, 'A small creative shifted the reserved slot');
  await page.locator('ins').evaluate(el => el.setAttribute('data-ad-status', 'unfilled'));
  await page.waitForFunction(() => !!document.querySelector('[data-tz-unfilled]'));
  assert.equal(await page.locator('.tz-ad-slot').isVisible(), false);
  await page.close();
  console.log(`AdSense browser checks passed; placeholder screenshots: ${dir}`);
} finally { await browser.close(); }
