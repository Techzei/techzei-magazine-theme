/*
 * Progressive interaction enhancements for the Techzei header and ticker.
 *
 * The WordPress Navigation block owns menu state, focus, and its mobile
 * overlay. This file intentionally does not intercept navigation clicks.
 */
(function () {
	'use strict';

	var doc = document;
	var win = window;
	var idCounter = 0;
	var translatedLabels = win.TechzeiThemeI18n || {};

	/* Keep the full search form available until the enhancement is ready. */
	doc.documentElement.classList.add('tz-js');

	function forEachNode(nodes, callback) {
		var index;

		for (index = 0; index < nodes.length; index += 1) {
			callback(nodes[index], index);
		}
	}

	function nextId(prefix) {
		idCounter += 1;
		return prefix + '-' + idCounter;
	}

	function getLabel(name, fallback) {
		return translatedLabels[name] || fallback;
	}

	function setSearchLabel(toggle, isOpen) {
		var label = isOpen ? getLabel('closeSearch', 'Close search') : getLabel('openSearch', 'Open search');
		var screenReaderText = toggle.querySelector('.screen-reader-text');

		toggle.setAttribute('aria-label', label);

		if (screenReaderText) {
			screenReaderText.textContent = label;
		}
	}

	function setSearchFocusability(search, isOpen) {
		var controls = search.querySelectorAll('a, button, input, select, textarea, [tabindex]');

		if ('inert' in search) {
			search.inert = !isOpen;
		}

		forEachNode(controls, function (control) {
			var originalTabIndex;

			if (isOpen) {
				if (!control.hasAttribute('data-tz-search-tabindex')) {
					return;
				}

				originalTabIndex = control.getAttribute('data-tz-search-tabindex');

				if ('' === originalTabIndex) {
					control.removeAttribute('tabindex');
				} else {
					control.setAttribute('tabindex', originalTabIndex);
				}

				control.removeAttribute('data-tz-search-tabindex');
				return;
			}

			if (!control.hasAttribute('data-tz-search-tabindex')) {
				control.setAttribute(
					'data-tz-search-tabindex',
					control.hasAttribute('tabindex') ? control.getAttribute('tabindex') : ''
				);
			}

			control.setAttribute('tabindex', '-1');
		});
	}

	function initSearch(masthead) {
		var toggle = masthead.querySelector('[data-tz-search-toggle], .tz-search-toggle');
		var search = masthead.querySelector('[data-tz-search-region], .tz-header-search');
		var input;
		var searchId;
		var isOpen = false;
		var compactMode = false;

		if (!toggle || !search || toggle.hasAttribute('data-tz-search-initialized')) {
			return;
		}

		toggle.setAttribute('data-tz-search-initialized', 'true');
		searchId = search.getAttribute('id');

		if (!searchId || doc.getElementById(searchId) !== search) {
			searchId = nextId('tz-search');
			while (doc.getElementById(searchId)) {
				searchId = nextId('tz-search');
			}
			search.setAttribute('id', searchId);
		}

		toggle.setAttribute('aria-controls', searchId);
		toggle.setAttribute('aria-expanded', 'false');
		search.setAttribute('role', 'search');
		setSearchLabel(toggle, false);
		input = search.querySelector('input[type="search"]');

		function isCompactMode() {
			return 'none' !== win.getComputedStyle(toggle).display;
		}

		function refreshSearchMode() {
			compactMode = isCompactMode();

			if (!compactMode) {
				isOpen = false;
				masthead.classList.remove('is-search-open');
				toggle.setAttribute('aria-expanded', 'false');
				search.setAttribute('aria-hidden', 'false');
				setSearchFocusability(search, true);
				return;
			}

			if (!isOpen) {
				search.setAttribute('aria-hidden', 'true');
				setSearchFocusability(search, false);
			}
		}

		function closeSearch(returnFocus) {
			isOpen = false;
			masthead.classList.remove('is-search-open');
			toggle.setAttribute('aria-expanded', 'false');
			search.setAttribute('aria-hidden', compactMode ? 'true' : 'false');
			setSearchLabel(toggle, false);
			setSearchFocusability(search, !compactMode);

			if (returnFocus) {
				toggle.focus();
			}
		}

		function openSearch() {
			if (!compactMode) {
				return;
			}

			isOpen = true;
			masthead.classList.add('is-search-open');
			toggle.setAttribute('aria-expanded', 'true');
			search.setAttribute('aria-hidden', 'false');
			setSearchLabel(toggle, true);
			setSearchFocusability(search, true);

			win.setTimeout(function () {
				if (isOpen && input) {
					input.focus();
				}
			}, 0);
		}

		toggle.addEventListener('click', function (event) {
			event.preventDefault();

			if (isOpen) {
				closeSearch(true);
			} else {
				openSearch();
			}
		});

		doc.addEventListener('click', function (event) {
			if (compactMode && isOpen && !masthead.contains(event.target)) {
				/* Keep focus on the clicked control, or recover it from the hidden panel. */
				closeSearch(search.contains(doc.activeElement));
			}
		});

		doc.addEventListener('keydown', function (event) {
			var activeElement = doc.activeElement;
			var focusIsInSearch = search.contains(event.target) || search.contains(activeElement);

			if (compactMode && isOpen && ( 'Escape' === event.key || 'Esc' === event.key ) && focusIsInSearch) {
				event.preventDefault();
				closeSearch(true);
			}
		});

		win.addEventListener('resize', refreshSearchMode);
		refreshSearchMode();
	}

	/* Add a quiet elevation state without changing the sticky header's layout. */
	function initStickyHeader(header) {
		var ticking = false;

		if (!header || header.hasAttribute('data-tz-sticky-initialized')) {
			return;
		}

		header.setAttribute('data-tz-sticky-initialized', 'true');

		function measureHeader() {
			var position = win.getComputedStyle(header).position;
			var height = 'sticky' === position || 'fixed' === position ? header.getBoundingClientRect().height : 0;
			doc.body.style.setProperty('--tz-sticky-header-height', height + 'px');
		}

		if (win.ResizeObserver) {
			var headerObserver = new win.ResizeObserver(measureHeader);
			headerObserver.observe(header);
		}
		win.addEventListener('resize', measureHeader);
		measureHeader();

		function update() {
			ticking = false;
			header.classList.toggle('is-scrolled', win.scrollY > 8);
		}

		win.addEventListener('scroll', function () {
			if (!ticking) {
				ticking = true;
				if (win.requestAnimationFrame) {
					win.requestAnimationFrame(update);
				} else {
					win.setTimeout(update, 16);
				}
			}
		}, { passive: true });

		update();
	}

	/* Stick the last visible widget's outer wrapper, not a nested block whose
	 * short parent would prevent it from following the article. */
	function initStickySidebar(sidebar) {
		var observer;

		function update() {
			var clearance = parseFloat(win.getComputedStyle(doc.body).getPropertyValue('--tz-sticky-header-height')) || 0;
			var admin = parseFloat(win.getComputedStyle(doc.body).getPropertyValue('--tz-header-offset')) || 0;
			var offset = 0;
			var disabled = doc.body.classList.contains('tz-sticky-sidebar-modules-off');
			var children = Array.prototype.slice.call(sidebar.children);
			var visible = children.filter(function (item) {
				return item.getBoundingClientRect().height > 0 && win.getComputedStyle(item).visibility !== 'hidden';
			});
			var last = visible[visible.length - 1];
			sidebar.classList.remove('tz-last-widget-mode');
			children.forEach(function (item) { item.classList.remove('tz-last-sticky-widget', 'tz-latest-sticky-widget'); });
			var latest = visible.filter(function (item) {
				return item.classList.contains('tz-sidebar-latest-module') || !!item.querySelector('.tz-latest-stories');
			})[0];
			var latestHeight = 0;
			if (latest && !disabled && win.innerWidth > 900) {
				latest.classList.add('tz-latest-sticky-widget');
				latestHeight = latest.getBoundingClientRect().height + 16;
			}
			if (latest && latest.scrollHeight > latest.clientHeight + 1 && latestHeight) {
				latest.setAttribute('tabindex', '0');
				latest.setAttribute('role', 'region');
				latest.setAttribute('aria-label', 'Latest stories');
			} else if (latest && latest.classList.contains('tz-latest-sticky-widget')) {
				latest.removeAttribute('tabindex');
				latest.removeAttribute('role');
				latest.removeAttribute('aria-label');
			}
			forEachNode(sidebar.querySelectorAll('.tz-sticky-sidebar-module'), function (item) {
				item.classList.add('tz-sticky-stack-in-flow');
			});
			forEachNode(sidebar.querySelectorAll('.tz-article-toc-sidebar-part'), function (item) {
				var toc = item.classList.contains('tz-article-toc-sidebar-part');
				var height = item.getBoundingClientRect().height;
				var flow = !toc && (disabled || clearance + admin + offset + height + 32 > win.innerHeight);
				item.classList.toggle('tz-sticky-stack-in-flow', flow);
				item.style.setProperty('--tz-sticky-stack-offset', offset + 'px');
				if (!flow && height) {
					offset += height + 16;
				}
			});
			if (last && last !== latest && !last.classList.contains('tz-article-toc-sidebar-part') && !disabled &&
				clearance + admin + latestHeight + last.getBoundingClientRect().height + 32 <= win.innerHeight) {
				sidebar.classList.add('tz-last-widget-mode');
				last.classList.add('tz-last-sticky-widget');
				last.style.setProperty('--tz-sticky-stack-offset', latestHeight + 'px');
			}
			sidebar.classList.add('tz-sticky-stack-ready');
		}

		if (win.ResizeObserver) {
			observer = new win.ResizeObserver(update);
			forEachNode(sidebar.children, function (item) { observer.observe(item); });
		}
		win.addEventListener('resize', update);
		update();
	}

	/* Track article reading only; the header and footer do not affect progress. */
	function initReadingProgress(root) {
		var article;
		var bar;
		var ticking = false;

		if (!root || !doc.body.classList.contains('single-post') || doc.body.classList.contains('tz-reading-progress-off')) {
			return;
		}

		article = doc.querySelector('.tz-article-content, .wp-block-post-content');
		bar = root.querySelector('[data-tz-reading-progress-bar]');

		if (!article || !bar || root.hasAttribute('data-tz-reading-initialized')) {
			return;
		}

		root.setAttribute('data-tz-reading-initialized', 'true');

		function update() {
			var articleTop;
			var articleBottom;
			var start;
			var end;
			var progress;

			ticking = false;
			articleTop = win.scrollY + article.getBoundingClientRect().top;
			articleBottom = articleTop + article.offsetHeight;
			start = Math.max(0, articleTop - (win.innerHeight * .12));
			end = Math.max(start + 1, articleBottom - (win.innerHeight * .78));
			progress = (win.scrollY - start) / (end - start);
			progress = Math.max(0, Math.min(1, progress));
			bar.style.transform = 'scaleX(' + progress.toFixed(4) + ')';
		}

		function requestUpdate() {
			if (ticking) {
				return;
			}

			ticking = true;
			if (win.requestAnimationFrame) {
				win.requestAnimationFrame(update);
			} else {
				win.setTimeout(update, 16);
			}
		}

		win.addEventListener('scroll', requestUpdate, { passive: true });
		win.addEventListener('resize', requestUpdate);
		update();
	}

	/* Reveal only content already marked as a motion candidate; no content is hidden without JS. */
	function initRevealMotion() {
		var candidates = doc.querySelectorAll('.tz-feature-card, .tz-feed-card, .tz-home-v2 .tz-v2-section-head, .tz-home-v2 .tz-v2-grid > .tz-ds-card, .tz-home-v2 .tz-v2-guide-row > .tz-ds-card, .tz-home-v2 .tz-v2-mosaic > .tz-ds-card');
		var reducedMotion = getMediaQuery('(prefers-reduced-motion: reduce)', false).matches;
		var observer;

		if (!candidates.length || reducedMotion || !win.IntersectionObserver) {
			return;
		}

		forEachNode(candidates, function (candidate) {
			// Do not hide content already in view on initial paint.
			if (candidate.getBoundingClientRect().top < win.innerHeight) return;
			var siblings = Array.prototype.slice.call(candidate.parentElement.children);
			candidate.style.setProperty('--tz-reveal-delay', Math.min(siblings.indexOf(candidate) * 60, 180) + 'ms');
			candidate.classList.add('tz-motion-reveal');
		});

		observer = new win.IntersectionObserver(function (entries) {
			forEachNode(entries, function (entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-visible');
					observer.unobserve(entry.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.01 });

		forEachNode(candidates, function (candidate) {
			if (candidate.classList.contains('tz-motion-reveal')) observer.observe(candidate);
		});
	}

	/* Mark each lazy image loaded so CSS can fade it in; images already
	 * complete (served from cache) are marked immediately since 'load'
	 * will not fire again for them. */
	function initLazyImageFade() {
		var images = doc.querySelectorAll('img[loading="lazy"]');

		forEachNode(images, function (img) {
			function markLoaded() {
				img.classList.add('tz-img-loaded');
			}

			if (img.complete) {
				markLoaded();
				return;
			}

			img.addEventListener('load', markLoaded, { once: true });
			img.addEventListener('error', markLoaded, { once: true });
		});
	}

	function getMediaQuery(query, fallback) {
		if (!win.matchMedia) {
			return {
				matches: fallback,
				addListener: function () {},
				removeListener: function () {}
			};
		}

		return win.matchMedia(query);
	}

	function initTicker(root) {
		var list;
		var control;
		var mode;
		var speedName;
		var speed;
		var reducedMotion;
		var mobile;
		var inView = !win.IntersectionObserver;
		var documentVisible = !doc.hidden;
		var manualPause = false;
		var interactionPause = false;
		var animationId = 0;
		var lastFrame = 0;
		var direction = 1;
		var touchResumeId = 0;
		var reduceQuery;
		var mobileQuery;
		var observer;

		if (!root || root.hasAttribute('data-tz-ticker-initialized')) {
			return;
		}

		list = root.matches && root.matches('ul, ol')
			? root
			: root.querySelector('[data-tz-ticker-list], .wp-block-latest-posts');

		if (!list) {
			return;
		}

		root.setAttribute('data-tz-ticker-initialized', 'true');
		mode = root.getAttribute('data-tz-ticker-mode') || 'marquee';
		speedName = root.getAttribute('data-tz-ticker-speed') || 'slow';
		speed = 'standard' === speedName ? 34 : 22;
		reduceQuery = getMediaQuery('(prefers-reduced-motion: reduce)', false);
		mobileQuery = getMediaQuery('(max-width: 600px)', false);
		reducedMotion = reduceQuery.matches;
		mobile = mobileQuery.matches;

		if (!list.id) {
			list.id = nextId('tz-ticker-list');
		}

		root.setAttribute('role', root.getAttribute('role') || 'region');
		if (!root.getAttribute('aria-label')) {
			root.setAttribute('aria-label', getLabel('trendingHeadlines', 'Latest headlines'));
		}

		control = root.querySelector('[data-tz-ticker-control], .tz-ticker-toggle');

		if (!control && 'marquee' === mode) {
			control = doc.createElement('button');
			control.type = 'button';
			control.className = 'tz-ticker-toggle';
			control.hidden = true;
			control.setAttribute('data-tz-ticker-control', 'true');
			root.appendChild(control);
		}

		if (control) {
			control.hidden = true;
			control.setAttribute('aria-controls', list.id);
			control.setAttribute('aria-pressed', 'false');
		}

		function cancelAnimation() {
			if (animationId) {
				if (win.cancelAnimationFrame) {
					win.cancelAnimationFrame(animationId);
				} else {
					win.clearTimeout(animationId);
				}
			}

			animationId = 0;
			lastFrame = 0;
		}

		function hasOverflow() {
			return list.scrollWidth > list.clientWidth + 1;
		}

		function shouldAnimate() {
			return 'marquee' === mode && !mobile && !reducedMotion && !manualPause && !interactionPause && inView && documentVisible && !root.hidden && !list.hidden && hasOverflow();
		}

		function requestFrame(callback) {
			if (win.requestAnimationFrame) {
				return win.requestAnimationFrame(callback);
			}

			return win.setTimeout(function () {
				callback(new Date().getTime());
			}, 16);
		}

		function updateControl() {
			var pauseLabel;
			var resumeLabel;

			if (!control) {
				return;
			}

			pauseLabel = control.getAttribute('data-tz-pause-label') || root.getAttribute('data-tz-pause-label') || getLabel('pauseHeadlines', 'Pause headlines');
			resumeLabel = control.getAttribute('data-tz-resume-label') || root.getAttribute('data-tz-resume-label') || getLabel('resumeHeadlines', 'Resume headlines');
			control.textContent = manualPause ? resumeLabel : pauseLabel;
			control.setAttribute('aria-pressed', manualPause ? 'true' : 'false');
		}

		function setControlVisible(visible) {
			if (!control) {
				return;
			}

			control.hidden = !visible;
			control.setAttribute('aria-hidden', visible ? 'false' : 'true');
		}

		function startAnimation() {
			if (!animationId && shouldAnimate()) {
				animationId = requestFrame(frame);
			}
		}

		function frame(timestamp) {
			var elapsed;
			var maximum;
			var distance;

			animationId = 0;

			if (!shouldAnimate()) {
				lastFrame = 0;
				return;
			}

			if (!lastFrame) {
				lastFrame = timestamp;
			}

			elapsed = Math.min(0.1, (timestamp - lastFrame) / 1000);
			lastFrame = timestamp;
			maximum = list.scrollWidth - list.clientWidth;
			distance = speed * elapsed * direction;
			list.scrollLeft += distance;

			if (list.scrollLeft >= maximum) {
				list.scrollLeft = maximum;
				direction = -1;
			} else if (list.scrollLeft <= 0) {
				list.scrollLeft = 0;
				direction = 1;
			}

			animationId = requestFrame(frame);
		}

		function setStaticState(isStatic) {
			root.classList.toggle('tz-ticker-static', isStatic);
			list.classList.toggle('tz-ticker-static', isStatic);
			root.setAttribute('data-tz-ticker-state', isStatic ? 'static' : 'marquee');
			setControlVisible(!isStatic && hasOverflow() && 'marquee' === mode);

			if (isStatic) {
				cancelAnimation();
			} else if (shouldAnimate()) {
				startAnimation();
			}
		}

		function refreshState() {
			mobile = mobileQuery.matches;
			reducedMotion = reduceQuery.matches;
			setStaticState(mobile || reducedMotion || 'static' === mode || 'hidden' === mode);

			if ('hidden' === mode) {
				root.hidden = true;
			}
		}

		if (control) {
			updateControl();
			control.addEventListener('click', function () {
				manualPause = !manualPause;
				updateControl();

				if (manualPause) {
					cancelAnimation();
				} else {
					startAnimation();
				}
			});
		}

		list.addEventListener('mouseenter', function () {
			interactionPause = true;
			cancelAnimation();
		});

		list.addEventListener('mouseleave', function () {
			interactionPause = false;
			startAnimation();
		});

		list.addEventListener('focusin', function () {
			interactionPause = true;
			cancelAnimation();
		});

		list.addEventListener('focusout', function (event) {
			if (!event.relatedTarget || !list.contains(event.relatedTarget)) {
				interactionPause = false;
				startAnimation();
			}
		});

		list.addEventListener('touchstart', function () {
			interactionPause = true;
			cancelAnimation();
		}, { passive: true });

		list.addEventListener('touchend', function () {
			if (touchResumeId) {
				win.clearTimeout(touchResumeId);
			}

			touchResumeId = win.setTimeout(function () {
				interactionPause = false;
				startAnimation();
			}, 1600);
		});

		list.addEventListener('wheel', function () {
			interactionPause = true;
			cancelAnimation();

			if (touchResumeId) {
				win.clearTimeout(touchResumeId);
			}

			touchResumeId = win.setTimeout(function () {
				interactionPause = false;
				startAnimation();
			}, 1200);
		}, { passive: true });

		doc.addEventListener('visibilitychange', function () {
			documentVisible = !doc.hidden;

			if (documentVisible) {
				startAnimation();
			} else {
				cancelAnimation();
			}
		});

		win.addEventListener('resize', refreshState);

		if (reduceQuery.addEventListener) {
			reduceQuery.addEventListener('change', refreshState);
		} else if (reduceQuery.addListener) {
			reduceQuery.addListener(refreshState);
		}

		if (mobileQuery.addEventListener) {
			mobileQuery.addEventListener('change', refreshState);
		} else if (mobileQuery.addListener) {
			mobileQuery.addListener(refreshState);
		}

		if (win.IntersectionObserver) {
			observer = new win.IntersectionObserver(function (entries) {
				if (entries[0]) {
					inView = entries[0].isIntersecting;
				}

				if (inView) {
					startAnimation();
				} else {
					cancelAnimation();
				}
			}, { threshold: [0, 0.01] });
			observer.observe(root);
		}

		refreshState();
	}

	function initBackToTop() {
		var button = doc.createElement('button');
		var icon = doc.createElementNS('http://www.w3.org/2000/svg', 'svg');
		var path = doc.createElementNS('http://www.w3.org/2000/svg', 'path');
		var pending = false;

		button.type = 'button';
		button.className = 'tz-back-to-top';
		button.setAttribute('aria-label', translatedLabels.backToTop || 'Back to top');
		button.hidden = true;
		icon.setAttribute('viewBox', '0 0 24 24');
		icon.setAttribute('aria-hidden', 'true');
		path.setAttribute('d', 'M12 19V5m-6 6 6-6 6 6');
		icon.appendChild(path);
		button.appendChild(icon);
		doc.body.appendChild(button);

		function update() {
			pending = false;
			if (win.scrollY > 600) {
				button.hidden = false;
			} else if (doc.activeElement !== button) {
				button.hidden = true;
			}
		}

		button.addEventListener('click', function () {
			var reduced = win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var target = doc.querySelector('header') || doc.body;
			var hadTabindex = target.hasAttribute('tabindex');
			if (!hadTabindex) { target.setAttribute('tabindex', '-1'); }
			target.focus({ preventScroll: true });
			if (!hadTabindex) { target.removeAttribute('tabindex'); }
			win.scrollTo({ top: 0, behavior: reduced ? 'instant' : 'smooth' });
		});
		win.addEventListener('scroll', function () {
			if (!pending) {
				pending = true;
				win.requestAnimationFrame(update);
			}
		}, { passive: true });
		button.addEventListener('blur', update);
		update();
	}

	function init() {
		var mastheads = doc.querySelectorAll('[data-tz-masthead], .tz-masthead');
		var stickyHeaders = doc.querySelectorAll('.tz-sticky-header');
		var progressRoots = doc.querySelectorAll('[data-tz-reading-progress]');
		var tickerRoots = doc.querySelectorAll('[data-tz-ticker], .tz-trending');

		forEachNode(mastheads, initSearch);
		forEachNode(stickyHeaders, initStickyHeader);
		forEachNode(doc.querySelectorAll('.tz-article-sidebar'), initStickySidebar);
		forEachNode(progressRoots, initReadingProgress);
		forEachNode(tickerRoots, initTicker);
		initRevealMotion();
		initLazyImageFade();
		initBackToTop();
		doc.documentElement.classList.add('tz-interactions-ready');
	}

	if ('loading' === doc.readyState) {
		doc.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
