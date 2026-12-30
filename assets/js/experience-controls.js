/* Inline in wp_head before styles: apply the preference before first paint. */
(function () {
	'use strict';
	window.tzExperienceMode = true;
	var key = 'tz-color-mode';
	var root = document.documentElement;
	var transitionTimer;
	var preference = null;
	try { preference = localStorage.getItem(key); } catch (e) { /* Storage may be blocked. */ }
	if (preference !== 'dark' && preference !== 'light') preference = null;
	function apply() {
		var mode = preference || 'light';
		root.setAttribute('data-tz-theme', mode);
		root.setAttribute('data-tz-scheme', mode);
		document.querySelectorAll('[data-tz-scheme-toggle]').forEach(function (button) {
			// Replace legacy text glyphs in saved headers with a consistent icon.
			// Repair incomplete saved markup too; otherwise retain the same SVG
			// nodes across changes so CSS can interpolate both directions.
			if (!button.querySelector('[data-tz-mode-icon="moon"]') || !button.querySelector('[data-tz-mode-icon="sun"]')) {
				function icon(name, drawing) {
					var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
					svg.setAttribute('viewBox', '0 0 24 24');
					svg.setAttribute('aria-hidden', 'true');
					svg.setAttribute('focusable', 'false');
					svg.setAttribute('data-tz-mode-icon', name);
					var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
					path.setAttribute('d', drawing);
					path.setAttribute('fill', 'none');
					path.setAttribute('stroke', 'currentColor');
					path.setAttribute('stroke-width', '2.3');
					path.setAttribute('stroke-linecap', 'round');
					path.setAttribute('stroke-linejoin', 'round');
					svg.appendChild(path);
					return svg;
				}
				button.replaceChildren(
					icon('moon', 'M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z'),
					icon('sun', 'M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2')
				);
			}
			button.setAttribute('type', 'button');
			button.setAttribute('aria-label', 'Dark mode');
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
		root.classList.add('tz-theme-changing');
		// Commit the transition rule before changing the palette.
		void root.offsetWidth;
		clearTimeout(transitionTimer);
		transitionTimer = setTimeout(function () { root.classList.remove('tz-theme-changing'); }, 450);
		preference = root.getAttribute('data-tz-theme') === 'dark' ? 'light' : 'dark';
		try { localStorage.setItem(key, preference); } catch (e) { /* Keep this page usable. */ }
		apply();
	});
}());
