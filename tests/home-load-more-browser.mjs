/** Run: node tests/home-load-more-browser.mjs (PHP, Playwright and Chromium required). */
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

// Render the real template; WordPress query allocation is covered separately by
// home-redesign-wordpress.php. Keep only the surrounding WP functions stubbed.
const template = fileURLToPath(new URL('../templates/home-redesign-preview.php', import.meta.url));
const php = `
define('ABSPATH', __DIR__);
$n = (int) $argv[2];
function techzei_tt5_home_v2_active() { return true; }
function techzei_tt5_home_v2_sections() { return array_fill_keys(array('used','lead','mini','guides','highlights','phones','reviews','tech'), array()); }
function techzei_tt5_home_v2_page() { global $n; return $n; }
function techzei_tt5_home_v2_more_query($used, $page) {
    return (object) array('posts' => $page <= 3 ? range(($page-1)*12+1, min($page*12, 27)) : array(), 'max_num_pages' => 3);
}
function techzei_tt5_home_v2_page_url($page) { return '/?tz_home_preview=1' . ($page > 1 ? '&tz_home_page=' . $page : ''); }
function techzei_tt5_home_v2_card($id, $variant) { return '<article class="tz-ds-card"><img loading="lazy" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt=""><h3><a href="/story/' . $id . '">Story ' . $id . '</a></h3></article>'; }
function techzei_tt5_home_v2_read_list($s) {}
function techzei_tt5_home_v2_topic($s) { return ''; }
function techzei_tt5_home_v2_sidebar($s) {}
function techzei_tt5_ad_slot($slot) { return '<aside class="ad">Ad</aside>'; }
function do_blocks($s) { return ''; }
function language_attributes() { echo 'lang="en"'; }
function bloginfo($s) { echo 'UTF-8'; }
function body_class($s) { echo 'class="fixture"'; }
function wp_head() {} function wp_body_open() {} function wp_footer() {}
function __($s, $domain) { return $s; }
function esc_html_e($s, $domain) { echo htmlspecialchars($s); }
function esc_attr_e($s, $domain) { echo htmlspecialchars($s); }
function esc_html($s) { return htmlspecialchars($s); }
function esc_attr($s) { return htmlspecialchars($s); }
function esc_url($s) { return htmlspecialchars($s); }
function wp_json_encode($s) { return json_encode($s); }
require $argv[1];
`;
const base = 'http://homepage.test/?tz_home_preview=1';
async function serveFixture(context) {
	await context.route('http://homepage.test/**', async route => {
		const url = new URL(route.request().url());
		const n = Number(url.searchParams.get('tz_home_page') || 1);
		const result = spawnSync('php', ['-r', php, template, String(n)], { encoding: 'utf8' });
		assert.equal(result.status, 0, result.stderr);
		await route.fulfill({ contentType: 'text/html; charset=utf-8', body: result.stdout });
	});
}
let browser;
try {
	browser = await chromium.launch();
	// The link works without JavaScript, including preview parameters and back.
	const plain = await browser.newContext({ javaScriptEnabled: false });
	try {
		await serveFixture(plain);
		const page = await plain.newPage();
		await page.goto(base);
		await page.locator('[data-tz-more-next]').focus();
		await page.keyboard.press('Enter');
		await page.waitForURL('**tz_home_page=2');
		assert.equal(await page.locator('.tz-v2-grid--more article').count(), 12);
		await page.getByRole('link', { name: 'Previous' }).click();
		assert.equal(page.url(), base);
		await page.goto('http://homepage.test/?tz_home_preview=1&tz_home_page=3');
		assert.equal(await page.locator('.tz-v2-grid--more article').count(), 3);
		assert.equal(await page.locator('[data-tz-more-next]').count(), 0);
		await page.getByRole('link', { name: 'Previous' }).click();
		assert.match(page.url(), /tz_home_page=2$/);
	} finally { await plain.close(); }

	// Browsers without the enhancement APIs must retain normal navigation.
	const unsupported = await browser.newContext();
	try {
		await unsupported.addInitScript(() => { window.fetch = undefined; });
		await serveFixture(unsupported);
		const page = await unsupported.newPage();
		await page.goto(base);
		await page.locator('[data-tz-more-next]').focus();
		await page.keyboard.press('Enter');
		await page.waitForURL('**tz_home_page=2');
	} finally { await unsupported.close(); }

	const page = await browser.newPage();
	try {
		await serveFixture(page.context());
		await page.goto(base);
		const next = page.locator('[data-tz-more-next]');
		const status = page.getByRole('status');
		let release;
		const gate = new Promise(resolve => { release = resolve; });
		await page.route('**tz_home_page=2', async route => { await gate; await route.fallback(); });
		await next.focus();
		await page.keyboard.press('Enter');
		await page.getByText('Loading stories…').waitFor();
		assert.equal(await next.getAttribute('aria-disabled'), 'true');
		await page.keyboard.press('Enter'); // Repeated activation must not append twice.
		release();
		await status.getByText('More stories loaded.').waitFor();
		assert.equal(page.url(), base);
		assert.equal(await page.locator('.tz-v2-grid--more article').count(), 24);
		assert.equal(await page.locator('.tz-v2-grid--more article').nth(12).locator('img').getAttribute('loading'), 'eager');
		await page.waitForFunction(() => [...document.querySelectorAll('.tz-v2-grid--more article')].slice(12).every(card => card.querySelector('img')?.naturalWidth > 0));
		assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Story 13');
		assert.equal(await next.getAttribute('aria-disabled'), null);
		await next.focus();
		await page.keyboard.press('Enter');
		await status.getByText('More stories loaded.').waitFor();
		await page.getByRole('link', { name: 'Story 25', exact: true }).waitFor();
		assert.equal(await next.count(), 0);
		assert.equal(await page.locator('.tz-v2-grid--more article').count(), 27);
		assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Story 25');
	} finally { await page.close(); }

	// Each failure leaves the original URL usable on the next activation.
	for (const failure of ['http', 'network', 'empty']) {
		const page = await browser.newPage();
		try {
			await serveFixture(page.context());
			await page.goto(base);
			await page.route('**tz_home_page=2', route => {
				if (failure === 'network') return route.abort();
				return route.fulfill({ status: failure === 'http' ? 503 : 200, contentType: 'text/html', body: '<html><body>No stories</body></html>' });
			}, { times: 1 });
			const next = page.locator('[data-tz-more-next]');
			const href = await next.getAttribute('href');
			await next.focus();
			await page.keyboard.press('Enter');
			await page.getByRole('status').getByText(/Could not load stories/).waitFor();
			assert.equal(await next.getAttribute('href'), href);
			assert.equal(await next.getAttribute('aria-disabled'), null);
			assert.equal(await page.locator('.tz-v2-grid--more article').count(), 12);
			await next.focus();
			await page.keyboard.press('Enter');
			await page.waitForURL('**tz_home_page=2');
			assert.equal(await page.locator('.tz-v2-grid--more article').count(), 12);
		} finally { await page.close(); }
	}
	console.log('Homepage load-more progressive enhancement checks passed.');
} finally {
	if (browser) await browser.close();
}
