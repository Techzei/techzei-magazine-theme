/** Exercise the early bootstrap without a browser or persistent storage. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import vm from 'node:vm';
const source = await readFile(new URL('../assets/js/experience-controls.js', import.meta.url), 'utf8');
function fixture(saved, dark, blocked = false) {
	const attrs = {}, handlers = {}, button = { hidden: true, setAttribute(k, v) { this[k] = v; } };
	const media = { matches: dark, addEventListener(_, fn) { handlers.change = fn; } };
	const root = { setAttribute(k, v) { attrs[k] = v; }, getAttribute(k) { return attrs[k]; } };
	const storage = { getItem() { if (blocked) throw Error(); return saved; }, setItem(k, v) { if (blocked) throw Error(); saved = v; } };
	const document = { documentElement: root, querySelectorAll: () => [button], addEventListener(k, fn) { handlers[k] = fn; } };
	const window = { matchMedia: () => media, addEventListener(k, fn) { handlers[k] = fn; } };
	vm.runInNewContext(source, { document, window, localStorage: storage });
	return { attrs, handlers, button, media, saved: () => saved };
}
const f = fixture(null, true);
assert.equal(f.attrs['data-tz-theme'], 'dark');
assert.equal(f.button['aria-pressed'], 'true');
f.handlers.click({ target: { closest: () => f.button } });
assert.equal(f.saved(), 'light');
assert.equal(fixture(f.saved(), true).attrs['data-tz-theme'], 'light');
f.handlers.storage({ key: 'tz-color-mode', newValue: null });
f.media.matches = false;
f.handlers.change();
assert.equal(f.attrs['data-tz-theme'], 'light');
const blocked = fixture(null, false, true);
blocked.handlers.click({ target: { closest: () => blocked.button } });
assert.equal(blocked.attrs['data-tz-theme'], 'dark');
console.log('Experience mode bootstrap checks passed.');
