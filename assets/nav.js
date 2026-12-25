/*
 * Accessible Restaurant Menus: the sidebar style of [armenus_menu_links]. Jumps to a section land below the
 * sticky header and dropdown, the dropdown closes after a pick, a tap outside it, Escape or tabbing out of it, and the sidebar marks the
 * section being read. Runs in the capture phase, before themes' own smooth-scroll handlers.
 */
(function () {
	var layout = document.querySelector('.armenus-layout');
	if (!layout) {
		return;
	}
	var drop = layout.querySelector('.armenus-switch');
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var top = function () {
		return parseFloat(getComputedStyle(layout).getPropertyValue('--armenus-nav-top')) || 0;
	};
	var picked = null; // the section last clicked: stays marked until the reader scrolls
	var mark = null;
	var shown = function (el) {
		return el && el.offsetParent !== null;
	};

	document.addEventListener('click', function (e) {
		if (drop && drop.open && !drop.contains(e.target)) {
			drop.open = false;
		}
		var a = e.target.closest && e.target.closest('.armenus-layout a[href^="#"]');
		if (!a) {
			return;
		}
		var target = document.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
		if (!target) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var offset = shown(drop) ? drop.getBoundingClientRect().height + top() + 8 : top() + 16;
		if (drop) {
			drop.open = false;
		}
		window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - offset, behavior: reduce ? 'auto' : 'smooth' });
		if (history.replaceState) {
			history.replaceState(null, '', '#' + target.id);
		}
		if (!target.hasAttribute('tabindex')) {
			target.setAttribute('tabindex', '-1');
		}
		target.focus({ preventScroll: true });
		picked = target.id;
		if (mark) {
			mark(); // defined below when the sidebar lists sections
		}
	}, true);
	// The open dropdown covers the menu: Escape closes it (focus goes back to its button), and so does tabbing out of it.
	if (drop) {
		drop.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drop.open) {
				drop.open = false;
				drop.querySelector('summary').focus();
			}
		});
		drop.addEventListener('focusout', function (e) {
			if (drop.open && e.relatedTarget && !drop.contains(e.relatedTarget)) {
				drop.open = false;
			}
		});
	}
	['wheel', 'touchmove', 'keydown'].forEach(function (ev) {
		window.addEventListener(ev, function (e) {
			if (ev !== 'keydown' || /^(Arrow|Page|Home|End| )/.test(e.key)) {
				picked = null;
			}
		}, { passive: true });
	});

	var links = layout.querySelectorAll('.armenus-nav .armenus-nav__sections a');
	if (!links.length) {
		return;
	}
	var pairs = [];
	links.forEach(function (l) {
		var t = document.getElementById(decodeURIComponent(l.getAttribute('href').slice(1)));
		if (t) {
			pairs.push([t, l]);
		}
	});
	var ticking = false;
	mark = function () {
		ticking = false;
		// The section just picked, or else the heading closest above the reading line (menus that flow in
		// columns have several above it).
		var cur = pairs[0];
		if (picked) {
			pairs.forEach(function (p) {
				if (p[0].id === picked) {
					cur = p;
				}
			});
			return set(cur);
		}
		var best = -Infinity;
		var line = top() + 120;
		pairs.forEach(function (p) {
			var t = p[0].getBoundingClientRect().top;
			if (t < line && t > best) {
				best = t;
				cur = p;
			}
		});
		set(cur);
	};
	var set = function (cur) {
		links.forEach(function (l) {
			l.classList.remove('is-current');
			l.removeAttribute('aria-current');
		});
		if (cur) {
			cur[1].classList.add('is-current');
			cur[1].setAttribute('aria-current', 'location');
		}
	};
	window.addEventListener('scroll', function () {
		if (!ticking) {
			ticking = true;
			requestAnimationFrame(mark);
		}
	}, { passive: true });
	mark();
})();
