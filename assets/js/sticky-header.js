/* Menu enhancement only. #42 experience-controls.js owns the color scheme. */
(function () {
	'use strict';
	var pending = false;
	function updateHeader() {
		var compact = document.body.classList.contains('tz-header-compact');
		var y = window.scrollY || 0;
		if (y > 110 || (compact && y > 70)) { document.body.classList.add('tz-header-compact'); }
		else { document.body.classList.remove('tz-header-compact'); }
		pending = false;
	}
	window.addEventListener('scroll', function () {
		if (!pending) { pending = true; window.requestAnimationFrame(updateHeader); }
	}, { passive: true });
	window.addEventListener('pageshow', updateHeader);
	updateHeader();
}());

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

/* Native details supply the baseline; enhance dismissal and focus handling. */
(function () {
	'use strict';
	var menus = Array.prototype.slice.call(document.querySelectorAll('.tz-mega-menu'));
	if (!menus.length) { return; }
	var hover = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 1101px)');
	function focusedPanelOtherThan(menu) {
		return menus.some(function (other) {
			return other !== menu && other.open && other.contains(document.activeElement) &&
				document.activeElement.matches(':focus-visible');
		});
	}
	menus.forEach(function (menu) {
		var item = menu.closest('.wp-block-navigation-item') || menu;
		var closeTimer;
		var inside = false;
		var dismissed = false;
		var pinned = false;
		item.addEventListener('pointerenter', function (event) {
			if (!hover.matches || 'mouse' !== event.pointerType) { return; }
			inside = true;
			window.clearTimeout(closeTimer);
			// Pointer movement must not hide a disclosure being used by keyboard.
			if (!dismissed && !focusedPanelOtherThan(menu)) { menu.open = true; }
		});
		item.addEventListener('pointerleave', function (event) {
			if ('mouse' !== event.pointerType) { return; }
			inside = false;
			dismissed = false;
			// Allow the pointer to cross the small gap to the panel.
			closeTimer = window.setTimeout(function () {
				var keyboardFocus = menu.contains(document.activeElement) && document.activeElement.matches(':focus-visible');
				if (!inside && !pinned && !keyboardFocus) { menu.open = false; }
			}, 200);
		});
		menu.querySelector('summary').addEventListener('click', function (event) {
			if (!hover.matches || !event.detail || !inside) { return; }
			// A click on a hover-open menu pins it; a second click dismisses it.
			event.preventDefault();
			pinned = !pinned;
			dismissed = !pinned;
			menu.open = pinned;
		});
		menu.addEventListener('toggle', function () {
			if (!menu.open) { pinned = false; }
			if (menu.open) { menus.forEach(function (other) { if (other !== menu) { other.open = false; } }); }
		});
		// Escape also dismisses a hover-open panel when focus is elsewhere.
		document.addEventListener('keydown', function (event) {
			if ('Escape' !== event.key || !menu.open) { return; }
			event.preventDefault();
			dismissed = true;
			window.clearTimeout(closeTimer);
			var restoreFocus = menu.contains(document.activeElement);
			menu.open = false;
			if (restoreFocus) { menu.querySelector('summary').focus(); }
		});
		menu.addEventListener('focusout', function (event) {
			if (event.relatedTarget && !menu.contains(event.relatedTarget)) { menu.open = false; }
		});
	});
	document.addEventListener('click', function (event) {
		menus.forEach(function (menu) { if (menu.open && !menu.contains(event.target)) { menu.open = false; } });
	});
}());
