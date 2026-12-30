import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const php = await readFile(new URL('../inc/article-components.php', import.meta.url), 'utf8');
const critical = php.match(/<style id="tz-article-table-critical">([\s\S]*?)<\/style>/)?.[1];
assert.ok(critical, 'Missing early table geometry');
const late = await readFile(new URL('../assets/css/article.css', import.meta.url), 'utf8');
const browser = await chromium.launch();
try {
  for (const width of [320, 375, 768, 1440]) {
    const page = await browser.newPage({ viewport: { width, height: 900 } });
    try {
      await page.setContent(`<style>body{margin:0}.tz-article-content{max-width:720px;margin:auto}figure{margin:0}table{border-collapse:collapse}</style><style>${critical}</style>
        <article class="tz-article-content"><figure class="wp-block-table"><table><thead><tr><th>Device</th><th>Price</th><th>Features</th></tr></thead><tbody>${'<tr><td>Original Google Home Max</td><td>₹39,275</td><td>Multiple features available</td></tr>'.repeat(12)}</tbody></table></figure><div id="after">Following content</div></article>`);
      const geometry = () => page.evaluate(() => Object.fromEntries(['figure', 'table', '#after'].map(selector => {
        const rect = document.querySelector(selector).getBoundingClientRect();
        return [selector, [rect.x, rect.y, rect.width, rect.height]];
      })));
      const before = await geometry();
      await page.addStyleTag({ content: late });
      const after = await geometry();
      for (const selector of Object.keys(before)) for (let i = 0; i < 4; i++) {
        assert.ok(Math.abs(before[selector][i] - after[selector][i]) <= 1,
          `${width}px ${selector} shifted: ${JSON.stringify({ before, after })}`);
      }
      console.log(`${width}px: table geometry stable`);
    } finally { await page.close(); }
  }
} finally { await browser.close(); }
