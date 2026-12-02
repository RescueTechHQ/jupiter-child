/**
 * Keyboard-openable header dropdowns for Jupiter's hover-only menus.
 *
 * Jupiter toggles `.dropdownOpen` on mouseenter. We reuse that class (plus
 * `.milo-submenu-open`) so existing CSS keeps showing the submenu.
 */
(function () {
	'use strict';

	var MENU_SELECTOR = '#menu-main-menu';
	var PARENT_SELECTOR = 'li.menu-item-has-children';
	var OPEN_CLASS = 'milo-submenu-open';
	var JUPITER_OPEN = 'dropdownOpen';

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function getParents(menu) {
		return Array.prototype.slice.call(menu.querySelectorAll(':scope > ' + PARENT_SELECTOR));
	}

	function getSubLinks(li) {
		var sub = li.querySelector(':scope > ul.sub-menu');
		if (!sub) {
			return [];
		}
		return Array.prototype.slice.call(sub.querySelectorAll(':scope > li > a'));
	}

	function isOpen(li) {
		return li.classList.contains(OPEN_CLASS) || li.classList.contains(JUPITER_OPEN);
	}

	function setOpen(li, open) {
		var trigger = li.querySelector(':scope > a.menu-item-link');
		li.classList.toggle(OPEN_CLASS, open);
		li.classList.toggle(JUPITER_OPEN, open);
		if (trigger) {
			trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
	}

	function closeAll(menu, except) {
		getParents(menu).forEach(function (li) {
			if (li !== except) {
				setOpen(li, false);
			}
		});
	}

	function enhanceMaps() {
		var iframes = document.querySelectorAll(
			'iframe[src*="google.com/maps"], iframe[src*="maps.google.com"]'
		);
		Array.prototype.forEach.call(iframes, function (iframe) {
			if (!iframe.getAttribute('title')) {
				iframe.setAttribute('title', 'Map of Milo Foundation Sanctuary');
			}
		});
	}

	function initMenu(menu) {
		getParents(menu).forEach(function (li, index) {
			var trigger = li.querySelector(':scope > a.menu-item-link');
			if (!trigger) {
				return;
			}

			var submenu = li.querySelector(':scope > ul.sub-menu');
			var submenuId = 'milo-submenu-' + (li.id || String(index));
			if (submenu && !submenu.id) {
				submenu.id = submenuId;
			}

			trigger.setAttribute('aria-haspopup', 'true');
			trigger.setAttribute('aria-expanded', 'false');
			if (submenu) {
				trigger.setAttribute('aria-controls', submenu.id);
			}

			trigger.addEventListener('click', function (event) {
				var href = trigger.getAttribute('href');
				if (href === '#' || href === '' || href === window.location.href + '#') {
					event.preventDefault();
					var next = !isOpen(li);
					closeAll(menu, next ? li : null);
					setOpen(li, next);
				}
			});

			trigger.addEventListener('keydown', function (event) {
				var key = event.key;
				var links = getSubLinks(li);

				if (key === 'Enter' || key === ' ' || key === 'ArrowDown') {
					event.preventDefault();
					closeAll(menu, li);
					setOpen(li, true);
					if (links[0]) {
						links[0].focus();
					}
					return;
				}

				if (key === 'Escape') {
					setOpen(li, false);
				}
			});

			getSubLinks(li).forEach(function (link, i, links) {
				link.addEventListener('keydown', function (event) {
					var key = event.key;

					if (key === 'Escape') {
						event.preventDefault();
						setOpen(li, false);
						trigger.focus();
						return;
					}

					if (key === 'ArrowDown') {
						event.preventDefault();
						var next = links[i + 1] || links[0];
						next.focus();
						return;
					}

					if (key === 'ArrowUp') {
						event.preventDefault();
						var prev = links[i - 1] || links[links.length - 1];
						prev.focus();
					}
				});
			});

			li.addEventListener('focusout', function (event) {
				var next = event.relatedTarget;
				if (!next || !li.contains(next)) {
					setOpen(li, false);
				}
			});
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				closeAll(menu);
			}
		});
	}

	ready(function () {
		enhanceMaps();

		if (!document.body.classList.contains('milo-keyboard-nav')) {
			return;
		}

		var menu = document.querySelector(MENU_SELECTOR);
		if (!menu) {
			return;
		}

		initMenu(menu);
	});
})();
