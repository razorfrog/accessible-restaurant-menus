/* Menu editor: builds the sections-and-dishes form from the JSON in #armenus-data and writes it back
   before the post is saved. Drag handles use jQuery UI Sortable (shipped with WordPress). */
(function ($) {
	'use strict';
	var store = document.getElementById('armenus-data');
	var app = document.getElementById('armenus-app');
	if (!store || !app) { return; }

	var tags = JSON.parse(app.getAttribute('data-tags') || '[]');
	var images = JSON.parse(app.getAttribute('data-images') || '{}'); // id -> { thumb, alt }
	var canUpload = app.getAttribute('data-media') === '1' && window.wp && wp.media;
	var data;
	try { data = JSON.parse(store.value || '{}'); } catch (e) { data = {}; }
	data.sections = data.sections || [];
	var uid = 0;
	var dirty = false;
	var submitting = false;
	var postId = app.getAttribute('data-post') || 'new';
	var openKey = 'armenus-menu-open-' + postId;
	var totalDishes = data.sections.reduce(function (n, s) { return n + (s.items || []).length; }, 0);
	// Long menus start folded so staff can find a section; what they open stays open while they work.
	var foldByDefault = totalDishes > 15;
	var remembered = null;
	try { remembered = JSON.parse(window.sessionStorage.getItem(openKey) || 'null'); } catch (e) { remembered = null; }

	function el(tag, attrs, kids) {
		var n = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'value') { n.value = attrs[k]; } else if (k === 'checked') { n.checked = !!attrs[k]; } else { n.setAttribute(k, attrs[k]); }
		});
		(kids || []).forEach(function (c) { if (c) { n.appendChild(c); } });
		return n;
	}
	function field(label, input) {
		var id = 'armenus-f-' + (++uid);
		input.id = id;
		return el('div', { 'class': 'armenus-field' }, [el('label', { 'for': id, text: label }), input]);
	}
	function check(label, on, cls) {
		var id = 'armenus-c-' + (++uid);
		var box = el('input', { type: 'checkbox', id: id, 'class': cls, checked: on });
		return el('span', { 'class': 'armenus-check' }, [box, el('label', { 'for': id, text: label })]);
	}
	/* Optional photo: picked from the Media Library. The description for screen readers is kept with the
	   dish (staff may not be able to edit the Media Library), prefilled from the photo's own alt text. */
	function photoBox(item) {
		var box = el('div', { 'class': 'armenus-photo' });
		var idInput = el('input', { type: 'hidden', 'class': 'armenus-image', value: item.image ? String(item.image) : '' });
		var alt = el('input', { type: 'text', 'class': 'armenus-alt', value: item.alt || '' });
		var altField = field('Photo description for screen readers (optional: leave empty when the dish name says enough)', alt);
		var thumb = el('span', { 'class': 'armenus-thumb' });
		var pick = el('button', { type: 'button', 'class': 'button' });
		var drop = el('button', { type: 'button', 'class': 'button-link armenus-photo-remove', text: 'Remove photo' });
		function show(id, url) {
			thumb.textContent = '';
			if (id) {
				thumb.appendChild(el('img', { src: url || '', alt: '', width: '64', height: '64' }));
			}
			pick.textContent = id ? 'Change photo' : 'Add photo';
			drop.hidden = !id;
			altField.hidden = !id;
			box.classList.toggle('has-photo', !!id);
		}
		var known = item.image && images[item.image];
		show(item.image && known ? item.image : 0, known ? known.thumb : '');
		if (item.image && !known) { idInput.value = ''; } // the photo was deleted from the Media Library
		pick.addEventListener('click', function () {
			var frame = wp.media({ title: 'Photo for this dish', button: { text: 'Use this photo' }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				var url = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				images[a.id] = { thumb: url, alt: a.alt || '' };
				idInput.value = String(a.id);
				if (!alt.value) { alt.value = a.alt || ''; }
				show(a.id, url);
				markDirty();
			});
			frame.open();
		});
		drop.addEventListener('click', function () { idInput.value = ''; alt.value = ''; show(0); markDirty(); pick.focus(); });
		if (!canUpload) { pick.hidden = true; drop.hidden = true; }
		box.appendChild(el('div', { 'class': 'armenus-photo-row' }, [thumb, pick, drop, idInput]));
		box.appendChild(altField);
		return (canUpload || item.image) ? box : null;
	}
	/* Section dates, as the editor's own clock sees them (the site uses its time zone; close enough for a hint). */
	// Today in the site's time zone (Settings › General), not the browser's: that's the day the site uses to show or hide dated sections.
	var tzOffset = parseInt(app.getAttribute('data-tz-offset'), 10);
	function today() {
		if (isNaN(tzOffset)) { return app.getAttribute('data-today') || new Date().toISOString().slice(0, 10); }
		return new Date(Date.now() + tzOffset * 60000).toISOString().slice(0, 10);
	}
	function niceDate(v) { var p = v.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); }
	function dateText(from, until) {
		var t = today();
		if (!from && !until) { return 'Pick a first day, a last day or both.'; }
		if (from && until && until < from) { return 'The last day is before the first day, so this section will never show. Check the dates.'; }
		if (from && t < from) { return 'Not showing yet: starts ' + niceDate(from) + '.'; }
		if (until && t > until) { return 'Not showing: ended ' + niceDate(until) + '.'; }
		return 'Showing now' + (until ? ', until ' + niceDate(until) : '') + '.';
	}
	function sectionLive(card) {
		if (!card.querySelector('.armenus-dated').checked) { return true; }
		var f = card.querySelector('.armenus-from').value, u = card.querySelector('.armenus-until').value, t = today();
		return (!f || t >= f) && (!u || t <= u);
	}
	function handle(label) { return el('span', { 'class': 'armenus-handle', title: label, 'aria-hidden': 'true', text: '☰' }); }

	function itemRow(item) {
		item = item || { name: '', desc: '', price: '', tags: [], hidden: false, image: 0, alt: '', featured: false };
		var more = item.more || [];
		var tagBoxes = el('span', { 'class': 'armenus-tags' }, tags.map(function (t) {
			var c = check(t.short, (item.tags || []).indexOf(t.key) !== -1, 'armenus-tag');
			c.querySelector('input').setAttribute('data-tag', t.key);
			c.querySelector('label').setAttribute('title', t.name);
			c.querySelector('input').setAttribute('aria-label', t.name);
			return c;
		}));
		var remove = el('button', { type: 'button', 'class': 'button-link armenus-remove', text: 'Remove dish' });
		remove.addEventListener('click', function () {
			if (window.confirm('Remove this dish?')) { row.remove(); }
		});
		// Several prices: a label for the first one ("Glass") and more rows ("Bottle", "$48"), six in all.
		var firstLabel = field('Label', el('input', { type: 'text', 'class': 'armenus-price-label small-text', value: item.price_label || '', placeholder: 'e.g. Glass' }));
		var morePrices = el('div', { 'class': 'armenus-more-prices' });
		var addPrice = el('button', { type: 'button', 'class': 'button-link armenus-add-price', text: '+ Add another price (glass and bottle, small and large)' });
		function syncPrices() {
			var n = morePrices.children.length;
			firstLabel.hidden = !n && !firstLabel.querySelector('input').value;
			addPrice.hidden = n >= 5;
		}
		function priceRow(m, focus) {
			var r = el('div', { 'class': 'armenus-row armenus-price-row' }, [
				field('Label', el('input', { type: 'text', 'class': 'armenus-more-label small-text', value: m.label || '', placeholder: 'e.g. Bottle' })),
				field('Price', el('input', { type: 'text', 'class': 'armenus-more-price small-text', value: m.price || '' }))
			]);
			var x = el('button', { type: 'button', 'class': 'button-link armenus-remove', text: 'Remove price' });
			x.addEventListener('click', function () { r.remove(); syncPrices(); markDirty(); addPrice.focus(); });
			r.appendChild(x);
			morePrices.appendChild(r);
			if (focus) { r.querySelector('input').focus(); }
		}
		more.forEach(function (m) { priceRow(m); });
		addPrice.addEventListener('click', function () { priceRow({}, false); syncPrices(); markDirty(); (firstLabel.querySelector('input').value ? morePrices.lastChild.querySelector('input') : firstLabel.querySelector('input')).focus(); });
		syncPrices();
		var row = el('li', { 'class': 'armenus-item' + (item.hidden ? ' is-hidden' : '') }, [
			handle('Drag to reorder'),
			el('div', { 'class': 'armenus-item-main' }, [
				el('div', { 'class': 'armenus-row' }, [
					field('Dish', el('input', { type: 'text', 'class': 'armenus-name', value: item.name })),
					firstLabel,
					field('Price', el('input', { type: 'text', 'class': 'armenus-price small-text', value: item.price || '' }))
				]),
				morePrices,
				addPrice,
				field('Description', el('textarea', { 'class': 'armenus-desc', rows: '2', value: item.desc || '' })),
				photoBox(item),
				el('div', { 'class': 'armenus-row armenus-row--meta' }, [tagBoxes, check('Featured', item.featured, 'armenus-featured'), check('Hide', item.hidden, 'armenus-hide'), remove])
			])
		]);
		row.querySelector('.armenus-hide').addEventListener('change', function () { row.classList.toggle('is-hidden', this.checked); });
		return row;
	}

	function sectionCard(section) {
		section = section || { title: '', note: '', hidden: false, sub: false, items: [] };
		var dated = !!(section.from || section.until);
		var fromIn = el('input', { type: 'date', 'class': 'armenus-from', value: section.from || '' });
		var untilIn = el('input', { type: 'date', 'class': 'armenus-until', value: section.until || '' });
		var dateState = el('span', { 'class': 'armenus-date-state' });
		var dates = el('div', { 'class': 'armenus-dates' }, [field('Show from', fromIn), field('Until (the last day it shows)', untilIn), dateState]);
		var list = el('ol', { 'class': 'armenus-items' }, (section.items || []).map(itemRow));
		var add = el('button', { type: 'button', 'class': 'button', text: '+ Add dish' });
		add.addEventListener('click', function () {
			var r = itemRow();
			list.appendChild(r);
			r.querySelector('.armenus-name').focus();
		});
		var remove = el('button', { type: 'button', 'class': 'button-link armenus-remove', text: 'Remove section' });
		remove.addEventListener('click', function () {
			if (window.confirm('Remove this whole section and its dishes?')) { card.remove(); }
		});
		var bodyId = 'armenus-sec-body-' + (++uid);
		var toggle = el('button', { type: 'button', 'class': 'button-link armenus-toggle', 'aria-expanded': 'true', 'aria-controls': bodyId }, [
			el('span', { 'class': 'armenus-toggle-icon', 'aria-hidden': 'true' }),
			el('span', { 'class': 'armenus-summary' })
		]);
		var body = el('div', { 'class': 'armenus-section-body', id: bodyId }, [
			field('Note under the section heading (optional)', el('textarea', { 'class': 'armenus-note', rows: '2', value: section.note || '' })),
			list,
			add
		]);
		var card = el('li', { 'class': 'armenus-section' + (section.hidden ? ' is-hidden' : '') + (section.sub ? ' is-sub' : '') }, [
			el('div', { 'class': 'armenus-section-head' }, [
				handle('Drag to reorder'),
				toggle,
				field('Section', el('input', { type: 'text', 'class': 'armenus-title regular-text', value: section.title })),
				check('Subsection of the one above', section.sub, 'armenus-sub'),
				check('Hide section', section.hidden, 'armenus-hide-section'),
				check('Only between dates (specials)', dated, 'armenus-dated'),
				remove,
				dates
			]),
			body
		]);
		toggle.addEventListener('click', function () { setOpen(card, card.classList.contains('is-closed')); saveOpen(); });
		card.querySelector('.armenus-title').addEventListener('input', function () { summarize(card); buildJump(); });
		card.querySelector('.armenus-sub').addEventListener('change', function () { card.classList.toggle('is-sub', this.checked); });
		card.querySelector('.armenus-hide-section').addEventListener('change', function () { card.classList.toggle('is-hidden', this.checked); });
		function syncDates() {
			var on = card.querySelector('.armenus-dated').checked;
			dates.hidden = !on;
			dateState.textContent = on ? dateText(fromIn.value, untilIn.value) : '';
			summarize(card);
		}
		card.querySelector('.armenus-dated').addEventListener('change', function () { syncDates(); if (this.checked) { fromIn.focus(); } });
		fromIn.addEventListener('change', syncDates);
		untilIn.addEventListener('change', syncDates);
		syncDates();
		$(list).sortable({ handle: '.armenus-handle', axis: 'y', connectWith: '.armenus-items', update: function () { markDirty(); summarizeAll(); } });
		return card;
	}

	/* ---- folding, counts and jump links ---- */
	function summarize(card) {
		var title = card.querySelector('.armenus-title').value.trim() || 'Untitled section';
		var rows = card.querySelectorAll('.armenus-items > .armenus-item');
		var hidden = card.querySelectorAll('.armenus-items > .armenus-item.is-hidden').length;
		var open = !card.classList.contains('is-closed');
		var text = (open ? 'Close: ' : 'Open: ') + rows.length + (rows.length === 1 ? ' item' : ' items') + (hidden ? ' (' + hidden + ' hidden)' : '') + (sectionLive(card) ? '' : ', not showing today');
		var s = card.querySelector('.armenus-summary');
		s.textContent = '';
		s.appendChild(el('span', { 'class': 'screen-reader-text', text: title + ': ' }));
		s.appendChild(document.createTextNode(text));
	}
	function summarizeAll() { sections.querySelectorAll(':scope > .armenus-section').forEach(summarize); }
	function setOpen(card, open) {
		card.classList.toggle('is-closed', !open);
		card.querySelector('.armenus-toggle').setAttribute('aria-expanded', open ? 'true' : 'false');
		summarize(card);
	}
	function cards() { return Array.prototype.slice.call(sections.querySelectorAll(':scope > .armenus-section')); }
	function saveOpen() {
		try { window.sessionStorage.setItem(openKey, JSON.stringify(cards().map(function (c) { return !c.classList.contains('is-closed'); }))); } catch (e) {}
	}
	var jump = el('nav', { 'class': 'armenus-jump', 'aria-label': 'Sections' });
	function buildJump() {
		jump.textContent = '';
		var list = el('ul');
		cards().forEach(function (card) {
			var b = el('button', { type: 'button', 'class': 'button-link', text: card.querySelector('.armenus-title').value.trim() || 'Untitled section' });
			b.addEventListener('click', function () {
				setOpen(card, true); saveOpen();
				card.scrollIntoView({ behavior: 'smooth', block: 'start' });
				card.querySelector('.armenus-title').focus({ preventScroll: true });
			});
			list.appendChild(el('li', {}, [b]));
		});
		var all = el('button', { type: 'button', 'class': 'button button-small', text: 'Open all' });
		var none = el('button', { type: 'button', 'class': 'button button-small', text: 'Close all' });
		all.addEventListener('click', function () { cards().forEach(function (c) { setOpen(c, true); }); saveOpen(); });
		none.addEventListener('click', function () { cards().forEach(function (c) { setOpen(c, false); }); saveOpen(); });
		jump.appendChild(el('span', { 'class': 'armenus-jump-label', text: 'Jump to:' }));
		jump.appendChild(list);
		jump.appendChild(el('span', { 'class': 'armenus-jump-all' }, [all, none]));
	}


	/* ---- spreadsheet import and export ----
	   Columns (by header name, any order; only Dish is needed): Section, Dish, Description, Price, Price label,
	   Price 2, Price 2 label ... Price 6, Tags (letters or names, comma separated), Hidden (yes). A row with no
	   Section stays in the section above it. Pasting from Google Sheets or Excel gives tab-separated text; CSV works too. */
	function parseTable(text) {
		text = text.replace(/^\uFEFF/, '');
		var first = text.split(/\r?\n/)[0] || '';
		var counts = { '\t': (first.match(/\t/g) || []).length, ',': (first.match(/,/g) || []).length, ';': (first.match(/;/g) || []).length };
		var d = Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; })[0];
		var rows = [], row = [], cell = '', q = false;
		for (var i = 0; i < text.length; i++) {
			var c = text[i];
			if (q) {
				if (c === '"') { if (text[i + 1] === '"') { cell += '"'; i++; } else { q = false; } } else { cell += c; }
			} else if (c === '"' && cell === '') { q = true; }
			else if (c === d) { row.push(cell); cell = ''; }
			else if (c === '\n' || c === '\r') {
				if (c === '\r' && text[i + 1] === '\n') { i++; }
				row.push(cell); rows.push(row); row = []; cell = '';
			} else { cell += c; }
		}
		if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
		return rows.filter(function (r) { return r.some(function (x) { return x.trim() !== ''; }); });
	}
	function tagKey(word) {
		var w = word.trim().toLowerCase();
		for (var i = 0; i < tags.length; i++) {
			if (tags[i].short.toLowerCase() === w || tags[i].name.toLowerCase() === w || tags[i].key === w) { return tags[i].key; }
		}
		return null;
	}
	function readTable(text) {
		var rows = parseTable(text), col = {}, unknown = {}, out = [], cur = null;
		if (!rows.length) { return { sections: [], dishes: 0, unknown: [] }; }
		var head = rows[0].map(function (h) { return h.trim().toLowerCase(); });
		if (head.indexOf('dish') !== -1 || head.indexOf('section') !== -1) {
			head.forEach(function (h, n) { col[h] = n; });
			rows.shift();
		} else {
			col = { section: 0, dish: 1, description: 2, price: 3, tags: 4 };
		}
		// Undo the ' our export puts before a cell that would otherwise be read as a formula.
		function get(r, name) { var v = col[name] === undefined ? '' : (r[col[name]] || '').trim(); return /^'[=+\-@]/.test(v) ? v.slice(1) : v; }
		var dishes = 0;
		rows.forEach(function (r) {
			var sec = get(r, 'section');
			if (sec && (!cur || cur.title !== sec)) { cur = { title: sec, note: '', hidden: false, sub: false, items: [] }; out.push(cur); }
			var name = get(r, 'dish');
			if (!name) { return; }
			if (!cur) { cur = { title: 'Menu', note: '', hidden: false, sub: false, items: [] }; out.push(cur); }
			var item = { name: name, desc: get(r, 'description'), price: get(r, 'price'), price_label: get(r, 'price label'), more: [], tags: [], hidden: /^(y|yes|x|1|true|hidden)$/i.test(get(r, 'hidden')), featured: /^(y|yes|x|1|true)$/i.test(get(r, 'featured')), image: 0, alt: '' };
			for (var n = 2; n <= 6; n++) {
				var pr = get(r, 'price ' + n), lb = get(r, 'price ' + n + ' label');
				if (pr || lb) { item.more.push({ label: lb, price: pr }); }
			}
			get(r, 'tags').split(/[,;\/]+/).forEach(function (t) {
				if (!t.trim()) { return; }
				var k = tagKey(t);
				if (k) { if (item.tags.indexOf(k) === -1) { item.tags.push(k); } } else { unknown[t.trim()] = 1; }
			});
			cur.items.push(item); dishes++;
		});
		return { sections: out, dishes: dishes, unknown: Object.keys(unknown) };
	}
	// A cell starting with = + - @ (or a tab or return) would open in Excel or Sheets as a formula: start it with ' instead.
	function csvCell(v) { v = String(v == null ? '' : v); if (/^[=+\-@\t\r]/.test(v)) { v = "'" + v; } return /[",\n\r]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }
	function exportCsv() {
		var d = collect(), head = ['Section', 'Dish', 'Description', 'Price', 'Price label'], max = 0;
		d.sections.forEach(function (s) { s.items.forEach(function (i) { max = Math.max(max, (i.more || []).length); }); });
		for (var n = 2; n <= max + 1; n++) { head.push('Price ' + n, 'Price ' + n + ' label'); }
		head.push('Tags', 'Hidden', 'Featured');
		var lines = [head.map(csvCell).join(',')];
		d.sections.forEach(function (s) {
			if (!s.items.length) { lines.push(csvCell(s.title)); }
			s.items.forEach(function (i) {
				var r = [s.title, i.name, i.desc, i.price, i.price_label];
				for (var n = 0; n < max; n++) { var m = (i.more || [])[n] || {}; r.push(m.price || '', m.label || ''); }
				r.push(i.tags.map(function (k) { var t = tags.filter(function (x) { return x.key === k; })[0]; return t ? t.short : k; }).join(', '), i.hidden ? 'yes' : '', i.featured ? 'yes' : '');
				lines.push(r.map(csvCell).join(','));
			});
		});
		var title = (document.getElementById('title') || {}).value || 'menu';
		var a = el('a', { href: URL.createObjectURL(new Blob(['\uFEFF' + lines.join('\r\n') + '\r\n'], { type: 'text/csv' })), download: title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.csv' });
		document.body.appendChild(a); a.click(); a.remove();
	}
	/**
	 * Spreadsheet files come in several encodings: UTF-8 (with or without a BOM), UTF-16 from Excel's
	 * "Unicode text", and Windows-1252 from Excel's plain "CSV" on Windows. Use the BOM if there is one,
	 * else UTF-8 if the bytes are valid UTF-8, else Windows-1252.
	 */
	function decode(bytes) {
		if (bytes[0] === 0xFF && bytes[1] === 0xFE) { return new TextDecoder('utf-16le').decode(bytes.subarray(2)); }
		if (bytes[0] === 0xFE && bytes[1] === 0xFF) { return new TextDecoder('utf-16be').decode(bytes.subarray(2)); }
		if (bytes[0] === 0xEF && bytes[1] === 0xBB && bytes[2] === 0xBF) { bytes = bytes.subarray(3); }
		try {
			return new TextDecoder('utf-8', { fatal: true }).decode(bytes);
		} catch (e) {
			return new TextDecoder('windows-1252').decode(bytes);
		}
	}
	function importExport() {
		var box = el('details', { 'class': 'armenus-io' });
		var text = el('textarea', { 'class': 'large-text code', rows: '6', placeholder: 'Section\tDish\tDescription\tPrice\tTags' });
		var file = el('input', { type: 'file', accept: '.csv,.tsv,.txt,text/csv,text/plain' });
		var mode = 'armenus-io-mode-' + (++uid);
		var add = el('input', { type: 'radio', name: mode, id: mode + '-a', value: 'add', checked: true });
		var rep = el('input', { type: 'radio', name: mode, id: mode + '-r', value: 'replace' });
		var status = el('p', { 'class': 'armenus-io-status', role: 'status' });
		var preview = el('button', { type: 'button', 'class': 'button', text: 'Check' });
		var go = el('button', { type: 'button', 'class': 'button button-primary', text: 'Import', disabled: 'disabled' });
		var exp = el('button', { type: 'button', 'class': 'button', text: 'Download this menu as a spreadsheet (CSV)' });
		var parsed = null;
		file.addEventListener('change', function () {
			if (!file.files[0]) { return; }
			var rd = new FileReader();
			rd.onload = function () { text.value = decode(new Uint8Array(rd.result)); check(); };
			rd.readAsArrayBuffer(file.files[0]);
		});
		text.addEventListener('input', function () { parsed = null; go.disabled = true; status.textContent = ''; });
		function check() {
			parsed = readTable(text.value);
			if (!parsed.dishes) { status.textContent = 'No dishes found. The first row should name the columns: Section, Dish, Description, Price, Tags.'; go.disabled = true; return; }
			status.textContent = 'Found ' + parsed.dishes + (parsed.dishes === 1 ? ' dish' : ' dishes') + ' in ' + parsed.sections.length + (parsed.sections.length === 1 ? ' section' : ' sections') + '.' + (parsed.unknown.length ? ' Tags not recognized (left off): ' + parsed.unknown.join(', ') + '.' : '') + ' Press Import, then save the menu.';
			go.disabled = false;
		}
		preview.addEventListener('click', check);
		go.addEventListener('click', function () {
			if (!parsed || !parsed.dishes) { return; }
			if (rep.checked) {
				if (!window.confirm('Replace every section and dish on this menu with the imported ones?')) { return; }
				cards().forEach(function (c) { c.remove(); });
			}
			parsed.sections.forEach(function (sec) {
				var match = rep.checked ? null : cards().filter(function (c) { return c.querySelector('.armenus-title').value.trim().toLowerCase() === sec.title.toLowerCase(); })[0];
				if (match) {
					var list = match.querySelector('.armenus-items');
					sec.items.forEach(function (i) { list.appendChild(itemRow(i)); });
				} else {
					sections.appendChild(sectionCard(sec));
				}
			});
			cards().forEach(function (c) { summarize(c); setOpen(c, false); });
			buildJump(); saveOpen(); markDirty();
			status.textContent = 'Imported ' + parsed.dishes + (parsed.dishes === 1 ? ' dish' : ' dishes') + '. Check them, then save the menu.';
			parsed = null; go.disabled = true; text.value = '';
		});
		exp.addEventListener('click', exportCsv);
		box.appendChild(el('summary', { text: 'Import from a spreadsheet, or download this menu as one' }));
		box.appendChild(el('p', { 'class': 'description', text: 'Copy rows from Google Sheets or Excel and paste them below, or choose a CSV file. The first row names the columns: Section, Dish, Description, Price, Tags (letters like V, GF), and optionally Price label, Price 2, Price 2 label, Hidden, Featured. Nothing changes until you save the menu.' }));
		box.appendChild(field('Spreadsheet rows', text));
		box.appendChild(field('Or choose a file', file));
		box.appendChild(el('fieldset', { 'class': 'armenus-io-mode' }, [
			el('legend', { text: 'Imported dishes' }),
			el('span', { 'class': 'armenus-check' }, [add, el('label', { 'for': mode + '-a', text: 'Add to this menu (into sections with the same name)' })]),
			el('span', { 'class': 'armenus-check' }, [rep, el('label', { 'for': mode + '-r', text: 'Replace everything on this menu' })])
		]));
		box.appendChild(el('p', { 'class': 'armenus-io-buttons' }, [preview, go]));
		box.appendChild(status);
		box.appendChild(el('hr'));
		box.appendChild(el('p', {}, [exp]));
		return box;
	}

	var intro = el('textarea', { 'class': 'large-text', rows: '2', value: data.intro || '' });
	var footer = el('textarea', { 'class': 'large-text', rows: '3', value: data.footer || '' });
	var sections = el('ol', { 'class': 'armenus-sections' }, data.sections.map(sectionCard));
	var addSection = el('button', { type: 'button', 'class': 'button button-secondary', text: '+ Add section' });
	addSection.addEventListener('click', function () {
		var c = sectionCard();
		sections.appendChild(c);
		summarize(c); buildJump(); markDirty();
		c.querySelector('.armenus-title').focus();
	});
	/* ---- save bar: stays at the bottom of the screen while the editor is on it ---- */
	var publish = document.getElementById('publish');
	var status = el('span', { 'class': 'armenus-status', role: 'status', text: '' });
	var save = el('button', { type: 'button', 'class': 'button button-primary button-large', text: publish ? publish.value : 'Update' });
	save.addEventListener('click', function () { if (publish) { publish.click(); } });
	var barKids = [status];
	var view = app.getAttribute('data-view');
	if (view) {
		barKids.push(el('a', { href: view, 'class': 'button button-large', target: '_blank', rel: 'noopener' }, [
			document.createTextNode('View menu'), el('span', { 'class': 'screen-reader-text', text: ' (opens in a new tab)' })
		]));
	}
	barKids.push(save);
	var bar = el('div', { 'class': 'armenus-savebar' }, barKids);
	function markDirty() {
		if (!dirty) { dirty = true; status.textContent = 'Unsaved changes'; bar.classList.add('is-dirty'); }
	}

	app.appendChild(jump);
	app.appendChild(field('Note at the top of the menu (optional)', intro));
	app.appendChild(sections);
	app.appendChild(addSection);
	app.appendChild(field('Note at the bottom, e.g. gratuity and allergy notices (optional)', footer));
	app.appendChild(importExport());

	app.appendChild(bar);
	$(sections).sortable({ handle: '.armenus-section-head > .armenus-handle', axis: 'y', update: function () { markDirty(); buildJump(); saveOpen(); } });

	cards().forEach(function (card, n) {
		summarize(card);
		var open = remembered && typeof remembered[n] === 'boolean' ? remembered[n] : !foldByDefault;
		setOpen(card, open);
	});
	buildJump();

	app.addEventListener('input', markDirty);
	app.addEventListener('change', function () { markDirty(); summarizeAll(); });
	app.addEventListener('click', function (e) {
		if (e.target.closest('.armenus-remove') || e.target.closest('.armenus-section > .armenus-section-body > .button')) {
			window.setTimeout(function () { markDirty(); summarizeAll(); buildJump(); }, 0);
		}
	});
	window.addEventListener('beforeunload', function (e) {
		if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
	});

	function collect() {
		var out = { intro: intro.value, footer: footer.value, sections: [] };
		sections.querySelectorAll(':scope > .armenus-section').forEach(function (card) {
			var s = {
				title: card.querySelector('.armenus-title').value,
				note: card.querySelector('.armenus-note').value,
				hidden: card.querySelector('.armenus-hide-section').checked,
				sub: card.querySelector('.armenus-sub').checked,
				from: card.querySelector('.armenus-dated').checked ? card.querySelector('.armenus-from').value : '',
				until: card.querySelector('.armenus-dated').checked ? card.querySelector('.armenus-until').value : '',
				items: []
			};
			card.querySelectorAll('.armenus-items > .armenus-item').forEach(function (row) {
				s.items.push({
					name: row.querySelector('.armenus-name').value,
					desc: row.querySelector('.armenus-desc').value,
					price: row.querySelector('.armenus-price').value,
					hidden: row.querySelector('.armenus-hide').checked,
					featured: row.querySelector('.armenus-featured').checked,
					price_label: row.querySelector('.armenus-price-label').value,
					more: Array.prototype.map.call(row.querySelectorAll('.armenus-price-row'), function (r) {
						return { label: r.querySelector('.armenus-more-label').value, price: r.querySelector('.armenus-more-price').value };
					}),
					image: row.querySelector('.armenus-image') ? parseInt(row.querySelector('.armenus-image').value, 10) || 0 : 0,
					alt: row.querySelector('.armenus-alt') ? row.querySelector('.armenus-alt').value : '',
					tags: Array.prototype.map.call(row.querySelectorAll('.armenus-tag:checked'), function (b) { return b.getAttribute('data-tag'); })
				});
			});
			out.sections.push(s);
		});
		store.value = JSON.stringify(out);
		return out;
	}
	$('#post').on('submit', function () { submitting = true; collect(); });
}(jQuery));
