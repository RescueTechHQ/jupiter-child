/**
 * Milo UX / a11y helpers: Shelterluv embed, mobile nav, FAQ, landmarks.
 */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	function headerOffset() {
		var sticky = document.querySelector('.mk-header.a-sticky, .mk-header');
		var h = sticky ? sticky.getBoundingClientRect().height : 0;
		/* Logged-in WP admin bar sits above the sticky header and eats clearance. */
		var admin = document.getElementById('wpadminbar');
		if (admin) {
			var adminPos = window.getComputedStyle(admin).position;
			if (adminPos === 'fixed' || adminPos === 'absolute') {
				h += admin.getBoundingClientRect().height;
			}
		}
		document.documentElement.style.setProperty(
			'--milo-sticky-header-offset',
			Math.max(64, Math.round(h)) + 'px'
		);
		return h;
	}

	function isSlHash(hash) {
		return typeof hash === 'string' && hash.indexOf('sl_embed') !== -1;
	}

	function findShelterluvContainer() {
		var parsed = null;
		var hash = (window.location.hash || '').replace(/^#/, '');
		if (isSlHash(hash)) {
			var page = hash.replace(/.*page=(.*?)(?:&.*|$)/, '$1');
			try {
				page = decodeURIComponent(page);
			} catch (e) {
				/* ignore */
			}
			var m = String(page).match(/^(shelterluv_wrap_\d+)/);
			if (m) {
				parsed = document.getElementById(m[1]);
			}
		}
		if (parsed) {
			return parsed;
		}
		return document.querySelector('[id^="shelterluv_wrap_"]');
	}

	function scrollShelterluvIntoView() {
		var el = findShelterluvContainer();
		if (!el) {
			return;
		}
		headerOffset();
		var top =
			el.getBoundingClientRect().top +
			window.pageYOffset -
			headerOffset() -
			12;
		window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
	}

	function setSlEmbedBodyClass() {
		document.body.classList.toggle(
			'milo-sl-embed-active',
			isSlHash(window.location.hash || '')
		);
	}

	/**
	 * Decode Shelterluv if_url the same way shelterluv_embed.js does (Chrome double-decode).
	 */
	function decodeShelterluvIfUrl(raw) {
		var ifUrl = String(raw == null ? '' : raw);
		ifUrl = ifUrl.replace(/.*if_url=(.*?)(?:&.*|$)/, '$1');
		try {
			if (window.chrome) {
				ifUrl = decodeURIComponent(ifUrl);
			}
		} catch (e1) {
			/* ignore */
		}
		try {
			ifUrl = decodeURIComponent(ifUrl).replace(/#.*$/, '');
		} catch (e2) {
			ifUrl = ifUrl.replace(/#.*$/, '');
		}
		return ifUrl;
	}

	function clearShelterluvHash() {
		if (!isSlHash(window.location.hash || '')) {
			setSlEmbedBodyClass();
			return;
		}
		history.replaceState(
			history.state,
			document.title,
			window.location.pathname + window.location.search
		);
		setSlEmbedBodyClass();
	}

	/**
	 * #1 Shelterluv Back / re-click sync.
	 *
	 * Browser or in-iframe Back can restore the list while leaving
	 * `#sl_embed&page=…/animal/…` in place. Re-clicking that animal sets the
	 * same hash, so Shelterluv's hashchange loader never runs and the embed
	 * goes blank. Force-load when if_url matches the current hash; clear the
	 * hash when the embed asks for the initial search (in-iframe Back).
	 *
	 * Note: patching Location.prototype.hash is a no-op in Chromium (hash is an
	 * own property on location), so do not rely on replaceState hash wrapping.
	 */
	function patchShelterluvHashHistory() {
		var lastHashChangeAt = 0;
		window.addEventListener('hashchange', function () {
			lastHashChangeAt = Date.now();
		});

		window.addEventListener('message', function (event) {
			if (!event.origin || event.origin.indexOf('shelterluv.com') === -1) {
				return;
			}
			var data = event.data;
			if (!data) {
				return;
			}

			if (data.if_url) {
				var want = decodeShelterluvIfUrl(data.if_url);
				var iframeId = data.iframeId;
				/*
				 * Shelterluv's own message handler runs first and assigns
				 * location.hash. Defer so we only force-load when that assignment
				 * was a no-op (stale hash after Back) and hashchange did not fire.
				 */
				window.setTimeout(function () {
					if (
						typeof window.shelterluvParseHash !== 'function' ||
						typeof window.shelterluvLoadIframe !== 'function'
					) {
						return;
					}
					var parsed = window.shelterluvParseHash();
					if (
						!parsed ||
						iframeId !== parsed.containerId ||
						parsed.containerId + parsed.url !== want
					) {
						return;
					}
					if (Date.now() - lastHashChangeAt < 100) {
						return;
					}
					window.shelterluvLoadIframe(parsed.containerId, parsed.url);
					setSlEmbedBodyClass();
				}, 0);
				return;
			}

			if (data.if_load_initial_search) {
				/* In-iframe Back reloads the list but leaves a stale animal hash. */
				clearShelterluvHash();
			}
		});
	}

	/**
	 * Shelterluv posts if_height:0 while a detail/list document is swapping.
	 * Applying that collapses the iframe to the CSS min-height blank box, so
	 * gallery arrows / Back look dead until a later non-zero height arrives
	 * (and can stick blank if the follow-up never comes). Keep the last good
	 * height instead.
	 */
	function patchShelterluvZeroHeight() {
		window.addEventListener(
			'message',
			function (event) {
				if (!event.origin || event.origin.indexOf('shelterluv.com') === -1) {
					return;
				}
				var data = event.data;
				if (!data || data.if_height == null) {
					return;
				}
				var next = Number(data.if_height);
				if (!isFinite(next) || next > 0) {
					return;
				}
				var iframeId = data.iframeId;
				if (!iframeId) {
					return;
				}
				var container = document.getElementById(iframeId);
				if (!container) {
					return;
				}
				var iframe = container.querySelector('iframe.shelterluv, iframe');
				if (!iframe) {
					return;
				}
				var current = parseInt(iframe.style.height, 10);
				if (!current || current < 1) {
					current = Math.round(iframe.getBoundingClientRect().height);
				}
				if (current > 0) {
					/* Re-assert after Shelterluv's own handler writes height 0. */
					window.setTimeout(function () {
						var applied = parseInt(iframe.style.height, 10);
						if (!applied || applied < 1) {
							iframe.style.height = current + 'px';
						}
					}, 0);
				}
			},
			true
		);
	}

	/**
	 * Override Shelterluv scroll helper to clear sticky header overlap (#3).
	 */
	function patchShelterluvScroll() {
		window.shelterluvScrollToTop = function (containerId) {
			var container = document.getElementById(containerId);
			if (!container) {
				return;
			}
			headerOffset();
			var top =
				container.getBoundingClientRect().top +
				window.pageYOffset -
				headerOffset() -
				12;
			window.scrollTo(0, Math.max(0, top));
		};
	}

	function enhanceShelterluvIframes() {
		function titleFor(iframe, container) {
			if (iframe.getAttribute('title')) {
				return;
			}
			var path = (location.pathname || '').toLowerCase();
			var label = 'Animals available for adoption';
			if (path.indexOf('cat') !== -1) {
				label = 'Cats available for adoption';
			} else if (path.indexOf('dog') !== -1) {
				label = 'Dogs available for adoption';
			} else if (path.indexOf('sanctuary') !== -1) {
				label = 'Sanctuary animals';
			} else if (container && container.id) {
				label = 'Shelterluv animal listing';
			}
			iframe.setAttribute('title', label);
		}

		function scan() {
			document.querySelectorAll('[id^="shelterluv_wrap_"]').forEach(function (wrap) {
				wrap.querySelectorAll('iframe').forEach(function (iframe) {
					titleFor(iframe, wrap);
					/*
					 * Do not set loading=lazy on Shelterluv iframes: the vendor
					 * swaps src for list/detail navigation, and lazy can leave a
					 * blank non-interactive frame after those swaps.
					 */
					if (iframe.getAttribute('loading') === 'lazy') {
						iframe.removeAttribute('loading');
					}
				});
			});
		}

		scan();
		var obs = new MutationObserver(scan);
		obs.observe(document.body, { childList: true, subtree: true });
	}

	/**
	 * #9 Turn hamburger div into a labelled button; accordion submenus.
	 */
	function enhanceMobileNav() {
		var trigger = document.querySelector('.mk-nav-responsive-link');
		if (!trigger) {
			return;
		}

		if (trigger.tagName !== 'BUTTON') {
			trigger.setAttribute('role', 'button');
			trigger.setAttribute('tabindex', '0');
		}
		if (!trigger.getAttribute('aria-label')) {
			trigger.setAttribute('aria-label', 'Menu');
		}
		trigger.setAttribute('aria-expanded', 'false');
		trigger.setAttribute('aria-controls', 'mk-responsive-nav');

		var responsiveNav =
			document.getElementById('mk-responsive-nav') ||
			document.querySelector('.mk-responsive-nav');
		if (responsiveNav && !responsiveNav.id) {
			responsiveNav.id = 'mk-responsive-nav';
		}

		function syncExpanded() {
			var open =
				document.body.classList.contains('mk-opened-nav') ||
				document.documentElement.classList.contains('mk-opened-nav') ||
				(responsiveNav && responsiveNav.offsetParent !== null &&
					window.getComputedStyle(document.querySelector('.mk-responsive-wrap') || document.body).display !== 'none' &&
					document.querySelector('.mk-responsive-wrap.is-active, .mk-responsive-wrap[style*="block"]'));
			/* Jupiter toggles shared classes; also check wrap visibility. */
			var wrap = document.querySelector('.mk-responsive-wrap');
			var visible =
				!!wrap &&
				window.getComputedStyle(wrap).display !== 'none' &&
				wrap.offsetHeight > 0;
			trigger.setAttribute('aria-expanded', visible || open ? 'true' : 'false');
		}

		trigger.addEventListener('click', function () {
			window.setTimeout(syncExpanded, 50);
		});
		trigger.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				trigger.click();
				window.setTimeout(syncExpanded, 50);
			}
		});

		/* Accordion: collapse nested menus; toggle via button. */
		var wrap = document.querySelector('.mk-responsive-wrap');
		if (wrap) {
			wrap.querySelectorAll('li.menu-item-has-children').forEach(function (li, index) {
				var link = li.querySelector(':scope > a');
				var sub = li.querySelector(':scope > .sub-menu, :scope > ul');
				if (!link || !sub) {
					return;
				}
				var btn = document.createElement('button');
				btn.type = 'button';
				btn.className = 'milo-mobile-sub-toggle';
				btn.setAttribute('aria-expanded', 'false');
				btn.setAttribute(
					'aria-label',
					'Show submenu for ' + (link.textContent || 'section').trim()
				);
				btn.innerHTML = '<span aria-hidden="true">▾</span>';
				link.parentNode.insertBefore(btn, link.nextSibling);

				btn.addEventListener('click', function (event) {
					event.preventDefault();
					event.stopPropagation();
					var open = !li.classList.contains('milo-mobile-sub-open');
					li.classList.toggle('milo-mobile-sub-open', open);
					btn.setAttribute('aria-expanded', open ? 'true' : 'false');
				});
			});
		}

		var mo = new MutationObserver(syncExpanded);
		mo.observe(document.body, { attributes: true, attributeFilter: ['class'] });
		if (document.querySelector('.mk-responsive-wrap')) {
			mo.observe(document.querySelector('.mk-responsive-wrap'), {
				attributes: true,
				attributeFilter: ['class', 'style'],
			});
		}
	}

	/** #10 Social aria-labels */
	function labelSocialIcons() {
		document.querySelectorAll('.mk-header-social a, .mk-footer-social a').forEach(function (a) {
			if (a.getAttribute('aria-label')) {
				return;
			}
			var href = (a.getAttribute('href') || '').toLowerCase();
			var cls = (a.className || '').toLowerCase();
			if (href.indexOf('facebook') !== -1 || cls.indexOf('facebook') !== -1) {
				a.setAttribute('aria-label', 'Milo Foundation on Facebook');
			} else if (href.indexOf('instagram') !== -1 || cls.indexOf('instagram') !== -1) {
				a.setAttribute('aria-label', 'Milo Foundation on Instagram');
			} else if (href.indexOf('twitter') !== -1 || href.indexOf('x.com') !== -1) {
				a.setAttribute('aria-label', 'Milo Foundation on X');
			} else if (href.indexOf('youtube') !== -1) {
				a.setAttribute('aria-label', 'Milo Foundation on YouTube');
			} else {
				a.setAttribute('aria-label', 'Social media link');
			}
		});
	}

	/** #21 Search field label */
	function labelSearch() {
		var input = document.getElementById('mk-fullscreen-search-input');
		if (input && !input.getAttribute('aria-label')) {
			input.setAttribute('aria-label', 'Search the Milo Foundation site');
		}
		var side = document.getElementById('s');
		if (side && !side.getAttribute('aria-label') && !document.querySelector('label[for="s"]')) {
			side.setAttribute('aria-label', 'Search');
		}
		var trigger = document.querySelector('.mk-search-trigger');
		if (trigger && !trigger.getAttribute('aria-label')) {
			trigger.setAttribute('aria-label', 'Open search');
		}
	}

	/** #25 FAQ VC toggles keyboard + ARIA */
	function enhanceFaqToggles() {
		document.querySelectorAll('.vc_toggle').forEach(function (toggle, index) {
			var title = toggle.querySelector('.vc_toggle_title');
			var content = toggle.querySelector('.vc_toggle_content');
			if (!title) {
				return;
			}
			var contentId = 'milo-faq-panel-' + index;
			if (content && !content.id) {
				content.id = contentId;
			}
			title.setAttribute('role', 'button');
			title.setAttribute('tabindex', '0');
			title.setAttribute(
				'aria-expanded',
				toggle.classList.contains('vc_toggle_active') ? 'true' : 'false'
			);
			if (content) {
				title.setAttribute('aria-controls', content.id);
			}

			function sync() {
				title.setAttribute(
					'aria-expanded',
					toggle.classList.contains('vc_toggle_active') ? 'true' : 'false'
				);
			}

			title.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					title.click();
					window.setTimeout(sync, 0);
				}
			});
			title.addEventListener('click', function () {
				window.setTimeout(sync, 0);
			});
		});
	}

	/** #6 / #35 / #39 Link hygiene */
	function fixLinks() {
		document.querySelectorAll('a[target="_blank"]').forEach(function (a) {
			var rel = (a.getAttribute('rel') || '').toLowerCase();
			var parts = rel ? rel.split(/\s+/) : [];
			if (parts.indexOf('noopener') === -1) {
				parts.push('noopener');
			}
			if (parts.indexOf('noreferrer') === -1) {
				parts.push('noreferrer');
			}
			a.setAttribute('rel', parts.join(' ').trim());
		});

		/* Fix malformed target attribute leftovers if any remain in DOM. */
		document.querySelectorAll('a[target]').forEach(function (a) {
			var t = a.getAttribute('target') || '';
			if (t.indexOf('_blank') !== -1 && t !== '_blank') {
				a.setAttribute('target', '_blank');
			}
		});

		document.querySelectorAll('a[href^="http://"]').forEach(function (a) {
			var href = a.getAttribute('href') || '';
			if (/adoptapet\.com/i.test(href) || /milofoundation\.org/i.test(href)) {
				a.setAttribute('href', href.replace(/^http:\/\//i, 'https://'));
			}
		});
		document.querySelectorAll('img[src^="http://"]').forEach(function (img) {
			var src = img.getAttribute('src') || '';
			if (/adoptapet\.com/i.test(src)) {
				img.setAttribute('src', src.replace(/^http:\/\//i, 'https://'));
			}
		});
	}

	/** #29 Landmark labels for dual navs */
	function labelNavLandmarks() {
		var main = document.querySelector('#menu-main-menu');
		if (main && !main.getAttribute('aria-label')) {
			var nav = main.closest('nav') || main;
			if (!nav.getAttribute('aria-label')) {
				nav.setAttribute('aria-label', 'Primary');
			}
		}
		var resp = document.querySelector('.mk-responsive-nav');
		if (resp && !resp.getAttribute('aria-label')) {
			resp.setAttribute('aria-label', 'Mobile');
		}
		var footerNav = document.querySelector('.mk-footer-menu, #menu-footer');
		if (footerNav && !footerNav.getAttribute('aria-label')) {
			footerNav.setAttribute('aria-label', 'Footer');
		}
	}

	/** #30 Linked images without alt — use nearest text when available */
	function fillLinkedImageAlts() {
		document.querySelectorAll('a img[alt=""], a img:not([alt])').forEach(function (img) {
			var a = img.closest('a');
			if (!a) {
				return;
			}
			var text = (a.getAttribute('title') || a.textContent || '').replace(/\s+/g, ' ').trim();
			if (text && text.length < 120) {
				img.setAttribute('alt', text);
			} else if (!img.getAttribute('alt')) {
				img.setAttribute('alt', '');
			}
		});
	}

	ready(function () {
		patchShelterluvHashHistory();
		patchShelterluvZeroHeight();
		patchShelterluvScroll();
		headerOffset();
		window.addEventListener('resize', headerOffset);

		enhanceShelterluvIframes();
		enhanceMobileNav();
		labelSocialIcons();
		labelSearch();
		enhanceFaqToggles();
		fixLinks();
		labelNavLandmarks();
		fillLinkedImageAlts();
		setSlEmbedBodyClass();

		if (isSlHash(window.location.hash || '')) {
			window.setTimeout(scrollShelterluvIntoView, 400);
			window.setTimeout(scrollShelterluvIntoView, 1200);
		}

		window.addEventListener('hashchange', function () {
			setSlEmbedBodyClass();
			if (isSlHash(window.location.hash || '')) {
				window.setTimeout(scrollShelterluvIntoView, 100);
			}
		});

		window.addEventListener('message', function (event) {
			if (!event.origin || event.origin.indexOf('shelterluv.com') === -1) {
				return;
			}
			if (event.data && (event.data.if_url || event.data.reset_to_top)) {
				window.setTimeout(scrollShelterluvIntoView, 50);
				setSlEmbedBodyClass();
			}
		});
	});
})();
