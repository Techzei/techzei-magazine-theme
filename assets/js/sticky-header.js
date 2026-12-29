/* Menu enhancement only. #42 experience-controls.js owns the color scheme. */
(function () {
	'use strict';
	var menu = document.querySelector('.tz-header-mobile-menu');
	if (!menu) { return; }
	var summary = menu.querySelector('summary');
	var compact = window.matchMedia('(max-width: 1100px)');

	document.addEventListener('keydown', function (event) {
		if ('Escape' === event.key && menu.open) {
			menu.open = false;
			summary.focus();
		}
	});
	document.addEventListener('click', function (event) {
		if (menu.open && !menu.contains(event.target)) { menu.open = false; }
	});
	function refreshMenu() {
		if (!compact.matches) { menu.open = false; }
	}
	if (compact.addEventListener) { compact.addEventListener('change', refreshMenu); }
	else if (compact.addListener) { compact.addListener(refreshMenu); }
}());
