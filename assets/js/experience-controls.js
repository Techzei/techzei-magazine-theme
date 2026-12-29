/* Inline in wp_head before styles: apply the preference before first paint. */
(function () {
	'use strict';
	window.tzExperienceMode = true;
	var key = 'tz-color-mode';
	var root = document.documentElement;
	var preference = null;
	try { preference = localStorage.getItem(key); } catch (e) { /* Storage may be blocked. */ }
	if (preference !== 'dark' && preference !== 'light') preference = null;
	function apply() {
		var mode = preference || 'light';
		root.setAttribute('data-tz-theme', mode);
		root.setAttribute('data-tz-scheme', mode);
		document.querySelectorAll('[data-tz-scheme-toggle]').forEach(function (button) {
			button.hidden = false;
			button.setAttribute('aria-pressed', String(mode === 'dark'));
		});
	}
	apply();
	window.addEventListener('storage', function (event) {
		if (event.key === key || event.key === null) {
			preference = event.newValue === 'dark' || event.newValue === 'light' ? event.newValue : null;
			apply();
		}
	});
	document.addEventListener('DOMContentLoaded', function () {
		// Saved Site Editor headers may predate the theme's toggle block.
		var controls = document.querySelector('.tz-search-controls');
		if (controls && !document.querySelector('[data-tz-scheme-toggle]')) {
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'tz-scheme-toggle tz-mode-toggle';
			button.setAttribute('data-tz-scheme-toggle', '');
			button.setAttribute('aria-label', 'Dark mode');
			button.textContent = '◐';
			controls.prepend(button);
		}
		apply();
	});
	document.addEventListener('click', function (event) {
		var button = event.target.closest && event.target.closest('[data-tz-scheme-toggle]');
		if (!button) return;
		preference = root.getAttribute('data-tz-theme') === 'dark' ? 'light' : 'dark';
		try { localStorage.setItem(key, preference); } catch (e) { /* Keep this page usable. */ }
		apply();
	});
}());
