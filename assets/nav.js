/*
 * Accessible Restaurant Menus: the sidebar style of [armenus_menu_links]. Jumps to a section land below the
 * sticky header and dropdown, the dropdown closes after a pick or a tap outside it, and the sidebar marks the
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
	}, true);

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
	var mark = function () {
		ticking = false;
		// The heading closest above the reading line (menus that flow in columns have several above it).
		var cur = pairs[0];
		var best = -Infinity;
		var line = top() + 120;
		pairs.forEach(function (p) {
			var t = p[0].getBoundingClientRect().top;
			if (t < line && t > best) {
				best = t;
				cur = p;
			}
		});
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
