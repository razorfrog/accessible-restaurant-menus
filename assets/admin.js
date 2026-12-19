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
	function handle(label) { return el('span', { 'class': 'armenus-handle', title: label, 'aria-hidden': 'true', text: '☰' }); }

	function itemRow(item) {
		item = item || { name: '', desc: '', price: '', tags: [], hidden: false, image: 0, alt: '', featured: false };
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
		var row = el('li', { 'class': 'armenus-item' + (item.hidden ? ' is-hidden' : '') }, [
			handle('Drag to reorder'),
			el('div', { 'class': 'armenus-item-main' }, [
				el('div', { 'class': 'armenus-row' }, [
					field('Dish', el('input', { type: 'text', 'class': 'armenus-name', value: item.name })),
					field('Price', el('input', { type: 'text', 'class': 'armenus-price small-text', value: item.price || '' }))
				]),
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
				remove
			]),
			body
		]);
		toggle.addEventListener('click', function () { setOpen(card, card.classList.contains('is-closed')); saveOpen(); });
		card.querySelector('.armenus-title').addEventListener('input', function () { summarize(card); buildJump(); });
		card.querySelector('.armenus-sub').addEventListener('change', function () { card.classList.toggle('is-sub', this.checked); });
		card.querySelector('.armenus-hide-section').addEventListener('change', function () { card.classList.toggle('is-hidden', this.checked); });
		$(list).sortable({ handle: '.armenus-handle', axis: 'y', connectWith: '.armenus-items', update: function () { markDirty(); summarizeAll(); } });
		return card;
	}

	/* ---- folding, counts and jump links ---- */
	function summarize(card) {
		var title = card.querySelector('.armenus-title').value.trim() || 'Untitled section';
		var rows = card.querySelectorAll('.armenus-items > .armenus-item');
		var hidden = card.querySelectorAll('.armenus-items > .armenus-item.is-hidden').length;
		var open = !card.classList.contains('is-closed');
		var text = (open ? 'Close: ' : 'Open: ') + rows.length + (rows.length === 1 ? ' item' : ' items') + (hidden ? ' (' + hidden + ' hidden)' : '');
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
				items: []
			};
			card.querySelectorAll('.armenus-items > .armenus-item').forEach(function (row) {
				s.items.push({
					name: row.querySelector('.armenus-name').value,
					desc: row.querySelector('.armenus-desc').value,
					price: row.querySelector('.armenus-price').value,
					hidden: row.querySelector('.armenus-hide').checked,
					featured: row.querySelector('.armenus-featured').checked,
					image: row.querySelector('.armenus-image') ? parseInt(row.querySelector('.armenus-image').value, 10) || 0 : 0,
					alt: row.querySelector('.armenus-alt') ? row.querySelector('.armenus-alt').value : '',
					tags: Array.prototype.map.call(row.querySelectorAll('.armenus-tag:checked'), function (b) { return b.getAttribute('data-tag'); })
				});
			});
			out.sections.push(s);
		});
		store.value = JSON.stringify(out);
	}
	$('#post').on('submit', function () { submitting = true; collect(); });
}(jQuery));
