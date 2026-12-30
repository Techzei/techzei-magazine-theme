/** Exercise the early bootstrap without a browser or persistent storage. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import vm from 'node:vm';
const source = await readFile(new URL('../assets/js/experience-controls.js', import.meta.url), 'utf8');
function fixture(saved, dark, blocked = false) {
	const attrs = {}, handlers = {}, button = { hidden: true, querySelector() { return this.icons; }, replaceChildren(...icons) { this.icons = icons; }, setAttribute(k, v) { this[k] = v; } };
	const media = { matches: dark, addEventListener(_, fn) { handlers.change = fn; } };
	const classes = new Set();
	const root = { classList: { add: k => classes.add(k), remove: k => classes.delete(k) }, setAttribute(k, v) { attrs[k] = v; }, getAttribute(k) { return attrs[k]; } };
	const storage = { getItem() { if (blocked) throw Error(); return saved; }, setItem(k, v) { if (blocked) throw Error(); saved = v; } };
	const document = { documentElement: root, createElementNS() { return { setAttribute(k, v) { this[k] = v; }, appendChild(child) { this.child = child; } }; }, querySelectorAll: () => [button], addEventListener(k, fn) { handlers[k] = fn; } };
	const window = { matchMedia: () => media, addEventListener(k, fn) { handlers[k] = fn; } };
	vm.runInNewContext(source, { document, window, localStorage: storage, setTimeout: () => 1, clearTimeout() {} });
	return { attrs, handlers, button, media, saved: () => saved };
}
const f = fixture(null, true);
assert.equal(f.attrs['data-tz-theme'], 'light');
assert.equal(f.button['aria-pressed'], 'false');
assert.equal(f.button.icons[0].viewBox, '0 0 24 24');
assert.deepEqual(f.button.icons.map(icon => icon['data-tz-mode-icon']), ['moon', 'sun']);
assert.equal(f.button['aria-label'], 'Dark mode');
f.handlers.click({ target: { closest: () => f.button } });
assert.equal(f.saved(), 'dark');
assert.equal(fixture(f.saved(), false).attrs['data-tz-theme'], 'dark');
f.handlers.storage({ key: 'tz-color-mode', newValue: null });
f.media.matches = false;
assert.equal(f.attrs['data-tz-theme'], 'light');
const blocked = fixture(null, false, true);
blocked.handlers.click({ target: { closest: () => blocked.button } });
assert.equal(blocked.attrs['data-tz-theme'], 'dark');
console.log('Experience mode bootstrap checks passed.');
