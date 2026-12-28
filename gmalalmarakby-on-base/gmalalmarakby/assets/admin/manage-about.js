/* «عن الشيخ» (inc/about-design.php): the sheikh's page that the footer's button opens, made here. The form on one side,
   the page as visitors see it on the other (assets/site/about.css and about.js, the same as the site, in the site's
   colours), drawn again at each change. The page is an opening (photo, name, a line) and blocks that are added, removed
   and dragged into order: the biography (a small text editor: paragraphs, bold, lists), lists of short items (his
   teachers, his books — each may link to a book of the site —, his licences and posts, any other list) and the contact
   links (the site's own social links, plus any others). html() below builds the same HTML as tawhed_about_html(). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const clone = x => JSON.parse(JSON.stringify(x));
	const TYPES = D.types, NETS = D.nets, SITE_LINKS = D.siteLinks || [];
	const BOOKS = Object.fromEntries((D.books || []).map(b => [b.id, b]));
	let keyN = 0;
	const key = () => 'k' + (++keyN);
	const opened = new Set();
	let st, saved;

	function load(d) {
		st = clone(d);
		st.photo = st.photo || ''; st.name = st.name || ''; st.line = st.line || '';
		st.blocks = (st.blocks || []).filter(b => TYPES[b.type]);
		st.blocks.forEach(b => {
			b._k = key(); b.title = b.title || '';
			if (b.type === 'bio') { b.html = b.html || ''; return; }
			if (b.type === 'contact') b.site = !!b.site;
			b.items = (b.items || []).map(it => Object.assign({ _k: key() }, it));
		});
	}
	const plain = () => JSON.stringify({
		photo: st.photo, name: st.name, line: st.line,
		blocks: st.blocks.map(({ _k, ...b }) => b.items ? Object.assign({}, b, { items: b.items.map(({ _k: k2, ...it }) => it) }) : b),
	});
	load(D.about);
	saved = plain();
	const dirty = () => plain() !== saved;
	if (!st.blocks.length) opened.clear(); else opened.add(st.blocks[0]._k);

	/* ---------- The biography's HTML: the same tags as tawhed_about_clean_html() keeps ---------- */
	const BLOCK = { P: 'p', DIV: 'p', H1: 'h3', H2: 'h3', H3: 'h3', H4: 'h4', H5: 'h4', H6: 'h4', UL: 'ul', OL: 'ol', BLOCKQUOTE: 'blockquote' };
	const INLINE = { STRONG: 'strong', B: 'strong', EM: 'em', I: 'em', A: 'a', BR: 'br', LI: 'li' };
	const DROP = /^(SCRIPT|STYLE|IFRAME|NOSCRIPT|TEMPLATE|IMG|VIDEO|AUDIO|OBJECT|EMBED|SVG|META|LINK|TITLE|BUTTON|INPUT|SELECT|TEXTAREA)$/;
	const escT = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	const hasBlock = n => [...n.children].some(c => BLOCK[c.nodeName] || c.nodeName === 'LI');
	function walk(n) {
		if (n.nodeType === 3) return escT(n.nodeValue);
		if (n.nodeType !== 1 || DROP.test(n.nodeName)) return '';
		if ((n.nodeName === 'DIV' || n.nodeName === 'P') && hasBlock(n)) return blocks([...n.childNodes]);
		const inner = [...n.childNodes].map(walk).join('');
		const t = BLOCK[n.nodeName] || INLINE[n.nodeName];
		if (!t) return inner;
		if (t === 'br') return '<br>';
		if (t === 'a') { const h = (n.getAttribute('href') || '').trim(); return /^(https?:|mailto:)/i.test(h) ? `<a href="${esc(h)}">${inner}</a>` : inner; }
		return `<${t}>${inner}</${t}>`;
	}
	function blocks(nodes) {
		let out = '', run = '';
		const flush = () => { const r = run.replace(/^(\s|<br>)+|(\s|<br>)+$/g, ''); if (r) out += `<p>${r}</p>`; run = ''; };
		nodes.forEach(n => { if (n.nodeType === 1 && BLOCK[n.nodeName]) { flush(); out += walk(n); } else run += walk(n); });
		flush();
		return out;
	}
	function clean(html) {
		const t = document.createElement('template'); t.innerHTML = String(html || '');
		let out = blocks([...t.content.childNodes]);
		for (let i = 0; i < 3; i++) out = out.replace(/<(p|h3|h4|li|blockquote|strong|em)>(\s|&nbsp;| |<br>)*<\/\1>/g, '');
		return out.trim();
	}
	const textOf = html => { const t = document.createElement('template'); t.innerHTML = String(html || ''); return t.content.textContent || ''; };

	/* ---------- The page as visitors see it (inc/about-design.php: tawhed_about_html) ---------- */
	const netUrl = (net, u) => {
		u = String(u || '').trim();
		if (net === 'whatsapp' && /^\+?[0-9][0-9\s-]{5,}$/.test(u)) return 'https://wa.me/' + u.replace(/\D/g, '');
		if (net === 'telegram' && /^@[A-Za-z0-9_]{3,}$/.test(u)) return 'https://t.me/' + u.slice(1);
		if (u && !/^(https?:|mailto:)/i.test(u) && /^[^\s/]+\.[^\s]+$/.test(u)) return 'http://' + u;
		return /^(https?:|mailto:)/i.test(u) ? u : '';
	};
	const itemsOf = b => b.items.map(it => {
		const bk = b.type === 'books' && it.book ? BOOKS[it.book] : null;
		return { text: (it.text || '').trim() || (bk ? bk.t : ''), book: bk };
	}).filter(it => it.text);
	const linksOf = b => {
		const all = (b.site ? SITE_LINKS : []).concat(b.items.map(i => ({ net: NETS[i.net] ? i.net : 'link', url: netUrl(i.net, i.url), label: (i.label || '').trim() })).filter(i => i.url));
		const seen = new Set();
		return all.filter(l => !seen.has(l.url) && seen.add(l.url));
	};
	function html(d) {
		let o = '<div class="tw-sk">';
		const name = d.name.trim(), line = d.line.trim();
		const photo = d.photo === 'none' ? '' : (d.photo || (D.sheikh || {}).photo || ''); // '' follows the sheikh's photo
		if (photo || name || line) {
			o += '<header class="tw-sk-hero tw-ab-reveal">' + (photo ? `<figure class="tw-sk-photo"><img src="${esc(photo)}" alt="${esc(name)}"></figure>` : '') + (name ? `<h1>${esc(name)}</h1>` : '') + (line ? `<p>${esc(line)}</p>` : '') + '</header>';
		}
		d.blocks.forEach(b => {
			const T = TYPES[b.type]; if (!T) return;
			const title = b.title.trim() || T[2];
			const head = title ? `<h2 class="tw-sk-h"><i class="ti ${esc(T[1])}"></i>${esc(title)}</h2>` : '';
			if (b.type === 'bio') {
				if (textOf(b.html).trim()) o += `<section class="tw-sk-sec tw-sk-bio tw-ab-reveal">${head}<div class="tw-sk-text">${b.html.split('<a ').join('<a target="_blank" rel="noopener" ')}</div></section>`;
			} else if (b.type === 'contact') {
				const li = linksOf(b).map(l => { const n = NETS[l.net] ? l.net : 'link'; return `<a class="tw-sk-link" data-net="${esc(n)}" href="${esc(l.url)}" target="_blank" rel="noopener"><i class="ti ${esc(NETS[n][1])}"></i><span>${esc(l.label || NETS[n][0])}</span></a>`; }).join('');
				if (li) o += `<section class="tw-sk-sec tw-ab-reveal">${head}<div class="tw-sk-links">${li}</div></section>`;
			} else {
				const items = itemsOf(b);
				if (!items.length) return;
				const li = items.map(it => {
					const inn = `<i class="ti ${esc(T[3])}"></i><span>${esc(it.text)}</span>`;
					return it.book ? `<li class="has-link"><a href="${esc(it.book.u)}" target="_top">${inn}<i class="ti ti-chevron-left tw-sk-go"></i></a></li>` : `<li>${inn}</li>`;
				}).join('');
				o += `<section class="tw-sk-sec tw-ab-reveal">${head}<ul class="tw-sk-list" data-type="${esc(b.type)}">${li}</ul></section>`;
			}
		});
		return o + '</div>';
	}

	/* ---------- The screen ---------- */
	if (D.palette) { const s = document.createElement('style'); s.textContent = D.palette; document.head.appendChild(s); }
	try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (_) { /* older browsers: the cleaner makes paragraphs */ }
	const imp = D.import;
	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-user-circle"></i> عن الشيخ</h1><span class="tve-status" id="abDirty"></span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.view)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض في الموقع</a>
			<button class="tve-btn pri" id="abSave"><i class="ti ti-device-floppy"></i>حفظ</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	<div class="tab-split">
		<div class="tab-form">
			<div class="tsk-note" id="abFirst"><i class="ti ti-info-circle"></i><span>لم تُحفظ هذه الصفحة بعد: الاسم والصورة من «هوية الموقع»${imp ? '، ونص السيرة من الموقع القديم' : ''}. راجعها ثم اضغط «حفظ».</span></div>
			${imp ? `<section class="tve-card tsk-import"><div class="tve-body">
				<p><i class="ti ti-file-import"></i>وُجد نص صفحة «سيرة الشيخ» في الموقع القديم${imp.url ? ` (<a href="${esc(imp.url)}" target="_blank" rel="noopener">الصفحة الأصلية</a>)` : ''}.</p>
				<div class="tve-row"><button type="button" class="tve-btn" data-import><i class="ti ti-download"></i>استيراد نص السيرة من الموقع القديم</button></div>
			</div></section>` : ''}
			<section class="tve-card"><h2><i class="ti ti-id-badge-2"></i>الافتتاح</h2><div class="tve-body">
				<div class="tab-logo"><div class="tab-logo-img tsk-photo" id="abPhoto"></div>
					<div class="tve-row"><button type="button" class="tve-btn" id="abPhotoPick"><i class="ti ti-photo-plus"></i>اختيار صورة</button>
						<button type="button" class="tve-btn" id="abPhotoSk"><i class="ti ti-user-check"></i>اتّباع صورة الشيخ من «هوية الموقع»</button>
						<button type="button" class="tve-btn" id="abPhotoRm"><i class="ti ti-trash"></i>إزالة</button></div></div>
				<label class="f">الاسم واللقب<input type="text" data-k="name"></label>
				<div class="tve-row tsk-from" id="abNameSk"></div>
				<label class="f">سطر تعريفي (اختياري)<input type="text" data-k="line" placeholder="سطر واحد يعرّف بالشيخ، يظهر تحت اسمه"></label>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-layout-list"></i>أجزاء الصفحة</h2><div class="tve-body">
				<p class="hint">اسحب الجزء من مقبضه لتغيير ترتيبه، واضغط عنوانه لفتحه. الجزء الفارغ لا يظهر في الموقع.</p>
				<ol class="tsk-blocks" id="abBlocks"></ol>
				<div class="tsk-add" id="abAdd"></div>
			</div></section>
		</div>
		<div class="tab-prev-col"><div class="tab-prev-label"><i class="ti ti-eye"></i>كما يراها الزائر</div><div class="tab-prev" id="abPrev"><div id="abPrevBody"></div></div></div>
	</div>`;

	const prev = $('#abPrev');
	window.TawhedAbout && TawhedAbout.wire(prev, { reveal: false });
	function paintPrev() { $('#abPrevBody').innerHTML = html(st); window.TawhedAbout && TawhedAbout.refresh(prev); }
	const paintDirty = () => { const d = dirty(); $('#abDirty').textContent = d ? 'تعديلات غير محفوظة' : ''; $('#abDirty').classList.toggle('tvm-warn', d); };
	const touch = () => { paintPrev(); paintDirty(); };

	/* ---------- The opening ---------- */
	root.querySelectorAll('[data-k]').forEach(i => i.addEventListener('input', () => { st[i.dataset.k] = i.value; touch(); paintFrom(); }));
	const SK = D.sheikh || { name: '', photo: '' };
	// '' = the sheikh's photo of «هوية الموقع», followed (a new one shows at once); 'none' = no photo; else this page's own.
	function paintPhoto() {
		const ph = st.photo === 'none' ? '' : (st.photo || SK.photo);
		$('#abPhoto').innerHTML = ph ? `<img src="${esc(ph)}" alt="">` : '<i class="ti ti-user"></i>';
		$('#abPhotoRm').hidden = !ph;
		$('#abPhotoSk').hidden = st.photo === '';
	}
	function paintFrom() {
		const show = SK.name && st.name.trim() !== SK.name;
		$('#abNameSk').innerHTML = show ? `<span class="hint">في «هوية الموقع»: ${esc(SK.name)}</span><button type="button" class="tve-btn" data-sk-name><i class="ti ti-arrow-back-up"></i>استعماله</button>` : '';
	}
	$('#abNameSk').addEventListener('click', e => { if (e.target.closest('[data-sk-name]')) { st.name = SK.name; $('[data-k="name"]').value = st.name; paintFrom(); touch(); } });
	$('#abPhotoPick').onclick = () => pickMedia({ title: 'صورة الشيخ', library: { type: 'image' } }, a => { st.photo = a.url; paintPhoto(); touch(); });
	$('#abPhotoSk').onclick = () => { st.photo = ''; paintPhoto(); touch(); };
	$('#abPhotoRm').onclick = () => { st.photo = 'none'; paintPhoto(); touch(); };

	/* ---------- The blocks ---------- */
	const ITEM_PH = { teachers: 'اسم الشيخ', books: 'عنوان الكتاب', posts: 'إجازة أو منصب', list: 'سطر قصير' };
	const CMDS = [['bold', 'ti-bold', 'عريض'], ['italic', 'ti-italic', 'مائل'], ['h3', 'ti-heading', 'عنوان فرعي'], ['p', 'ti-pilcrow', 'فقرة عادية'], ['ul', 'ti-list', 'قائمة نقطية'], ['ol', 'ti-list-numbers', 'قائمة مرقمة'], ['quote', 'ti-quote', 'اقتباس'], ['link', 'ti-link', 'رابط'], ['clear', 'ti-clear-formatting', 'إزالة التنسيق']];
	const blockOf = el => { const li = el.closest('.tsk-blk'); return li ? st.blocks.find(b => b._k === li.dataset.sort) : null; };
	const itemOf = (b, el) => { const li = el.closest('.tsk-it'); return li && b && b.items ? b.items.find(i => i._k === li.dataset.sort) : null; };
	function summary(b) {
		if (b.type === 'bio') { const w = textOf(b.html).trim().split(/\s+/).filter(Boolean).length; return w ? M.plural(w, 'كلمة واحدة', 'كلمتان', 'كلمات', 'كلمة') : ''; }
		const n = b.type === 'contact' ? linksOf(b).length : itemsOf(b).length;
		return n ? M.plural(n, 'عنصر واحد', 'عنصران', 'عناصر', 'عنصرًا') : '';
	}
	const sumHTML = b => { const s = summary(b); return s ? `<span class="tsk-sum">${esc(s)}</span>` : '<span class="tsk-sum tsk-empty">فارغ: لا يظهر</span>'; };

	function itemRow(b, it) {
		const grip = '<span class="tvm-grip tsk-igrip" title="اسحب للترتيب"><i class="ti ti-grip-vertical"></i></span>';
		const del = '<button type="button" class="tve-btn icon" data-idel aria-label="حذف"><i class="ti ti-trash"></i></button>';
		if (b.type === 'contact') {
			return `<li class="tsk-it tsk-net" data-sort="${it._k}">${grip}
				<select data-i="net" aria-label="النوع">${Object.entries(NETS).map(([k, n]) => `<option value="${k}"${it.net === k ? ' selected' : ''}>${esc(n[0])}</option>`).join('')}</select>
				<input type="text" data-i="url" dir="ltr" value="${esc(it.url)}" placeholder="${it.net === 'whatsapp' ? 'https://wa.me/… أو رقم الهاتف' : it.net === 'telegram' ? 'https://t.me/… أو ‎@name' : 'https://…'}" aria-label="الرابط">
				<input type="text" data-i="label" value="${esc(it.label || '')}" placeholder="${esc(NETS[it.net] ? NETS[it.net][0] : 'النص')}" aria-label="النص على الزر (اختياري)">${del}</li>`;
		}
		const bk = b.type === 'books' && it.book ? BOOKS[it.book] : null;
		const link = b.type !== 'books' ? '' : bk
			? `<span class="tsk-book" title="${esc(bk.t)}"><i class="ti ti-link"></i><span>${esc(bk.t)}</span><button type="button" data-unlink aria-label="إلغاء الربط"><i class="ti ti-x"></i></button></span>`
			: (D.books || []).length ? '<button type="button" class="tve-btn icon" data-link title="ربط بكتاب من الموقع" aria-label="ربط بكتاب من الموقع"><i class="ti ti-link-plus"></i></button>' : '';
		return `<li class="tsk-it" data-sort="${it._k}">${grip}<input type="text" data-i="text" value="${esc(it.text || '')}" placeholder="${esc(bk ? bk.t : ITEM_PH[b.type] || '')}">${link}${del}</li>`;
	}
	function body(b) {
		const T = TYPES[b.type];
		let o = `<label class="f">عنوان الجزء<input type="text" data-t value="${esc(b.title)}" placeholder="${esc(T[2] || 'بلا عنوان')}"></label>`;
		if (b.type === 'bio') {
			o += `<div class="tsk-rte-wrap"><div class="tsk-tools" role="toolbar" aria-label="تنسيق النص">${CMDS.map(([c, i, n]) => `<button type="button" data-cmd="${c}" title="${n}" aria-label="${n}"><i class="ti ${i}"></i></button>`).join('')}</div>
				<div class="tsk-rte" contenteditable="true" data-rte role="textbox" aria-multiline="true" aria-label="نص السيرة" data-ph="اكتب السيرة هنا، أو الصقها: يُحفظ النص بلا ألوانه وخطوطه.">${b.html || ''}</div></div>
				<p class="hint">سطر جديد (Enter) يبدأ فقرة. المحدد من النص يصير عريضًا أو عنوانًا فرعيًا أو قائمة من الأزرار أعلاه.</p>
				${imp ? '<div class="tve-row"><button type="button" class="tve-btn" data-import><i class="ti ti-download"></i>استيراد نص السيرة من الموقع القديم</button></div>' : ''}`;
			return o;
		}
		if (b.type === 'contact') {
			o += `<label class="tve-toggle"><input type="checkbox" data-site${b.site ? ' checked' : ''}> إظهار روابط الموقع (من «التواصل والاستشارات»)</label>
				<div class="tsk-site${b.site ? '' : ' off'}">${SITE_LINKS.length ? SITE_LINKS.map(l => `<span class="tsk-chip"><i class="ti ${esc((NETS[l.net] || NETS.link)[1])}"></i>${esc((NETS[l.net] || NETS.link)[0])}</span>`).join('') : '<span class="hint">لا روابط محفوظة في إعدادات الموقع بعد.</span>'}
				${D.socialUrl ? `<a class="tsk-edit" href="${esc(D.socialUrl)}">تعديلها <i class="ti ti-chevron-left"></i></a>` : ''}</div>
				<p class="hint">روابط أخرى لهذه الصفحة وحدها (صفحة، قناة، رقم واتساب…):</p>`;
		}
		o += `<ol class="tsk-items">${b.items.map(it => itemRow(b, it)).join('')}</ol>
			<div class="tve-row"><button type="button" class="tve-btn" data-iadd><i class="ti ti-plus"></i>${b.type === 'contact' ? 'إضافة رابط' : 'إضافة سطر'}</button>${b.type === 'books' && (D.books || []).length ? '<button type="button" class="tve-btn" data-bookadd><i class="ti ti-books"></i>إضافة كتاب من الموقع</button>' : ''}</div>
			${b.type === 'books' && !(D.books || []).length ? '<p class="hint">لا كتب منشورة في الموقع بعد: حين تُنشر يمكن ربط كل مؤلَّف بصفحة كتابه.</p>' : ''}
			${b.type !== 'contact' ? '<p class="hint">لصق عدة أسطر في خانة واحدة يجعل كل سطر عنصرًا.</p>' : ''}`;
		return o;
	}
	function paintBlocks() {
		$('#abBlocks').innerHTML = st.blocks.map(b => {
			const T = TYPES[b.type], open = opened.has(b._k);
			return `<li class="tsk-blk${open ? ' open' : ''}" data-sort="${b._k}" data-type="${b.type}">
				<div class="tsk-blk-h"><span class="tvm-grip tsk-grip" title="اسحب للترتيب"><i class="ti ti-grip-vertical"></i></span>
					<span class="tab-ic"><i class="ti ${esc(T[1])}"></i></span>
					<b>${esc(b.title.trim() || T[0])}</b>${sumHTML(b)}
					<button type="button" class="tve-btn icon" data-open aria-expanded="${open}" aria-label="${open ? 'طي' : 'فتح'}"><i class="ti ti-chevron-down"></i></button>
					<button type="button" class="tve-btn icon" data-del aria-label="حذف الجزء"><i class="ti ti-trash"></i></button></div>
				${open ? `<div class="tsk-blk-b">${body(b)}</div>` : ''}
			</li>`;
		}).join('') || '<li class="hint">لا أجزاء: أضف جزءًا من الأزرار أدناه.</li>';
		const has = t => st.blocks.some(b => b.type === t);
		$('#abAdd').innerHTML = '<span>إضافة جزء:</span>' + Object.entries(TYPES).map(([t, T]) => `<button type="button" class="tve-btn" data-add="${t}"${(t === 'bio' || t === 'contact') && has(t) ? ' disabled title="موجود في الصفحة"' : ''}><i class="ti ${esc(T[1])}"></i>${esc(T[0])}</button>`).join('');
	}
	const repaintHead = b => { const li = $(`.tsk-blk[data-sort="${b._k}"]`); if (!li) return; li.querySelector('.tsk-blk-h b').textContent = b.title.trim() || TYPES[b.type][0]; li.querySelector('.tsk-sum').outerHTML = sumHTML(b); };
	const focusLast = b => { const i = $(`.tsk-blk[data-sort="${b._k}"] .tsk-it:last-child input`); if (i) i.focus(); };

	$('#abAdd').addEventListener('click', e => {
		const t = e.target.closest('[data-add]'); if (!t || t.disabled) return;
		const type = t.dataset.add, b = { _k: key(), type, title: TYPES[type][2] };
		if (type === 'bio') b.html = ''; else { b.items = []; if (type === 'contact') b.site = true; }
		st.blocks.push(b); opened.add(b._k); paintBlocks(); touch();
		const li = $(`.tsk-blk[data-sort="${b._k}"]`); if (li) li.scrollIntoView({ block: 'center', behavior: 'smooth' });
		const f = li && li.querySelector(type === 'bio' ? '[data-rte]' : type === 'list' ? '[data-t]' : '[data-iadd]'); if (f) f.focus();
	});

	// A book of the site, chosen in a small window with a search.
	function pickBook(cb) {
		const m = M.modal(`<h2 class="tsk-mh"><i class="ti ti-books"></i>كتاب من الموقع</h2>
			<input type="search" class="tsk-search" placeholder="ابحث في عناوين الكتب…" aria-label="بحث">
			<ul class="tsk-picks"></ul><div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button></div>`, { label: 'كتاب من الموقع' });
		const draw = () => {
			const q = M.norm(m.q('.tsk-search').value);
			const list = D.books.filter(b => !q || M.norm(b.t).includes(q)).slice(0, 200);
			m.q('.tsk-picks').innerHTML = list.map(b => `<li><button type="button" data-id="${b.id}"><i class="ti ti-book-2"></i><span>${esc(b.t)}</span></button></li>`).join('') || '<li class="hint">لا نتائج.</li>';
		};
		m.q('.tsk-search').addEventListener('input', draw); draw(); m.q('.tsk-search').focus();
		m.q('.tsk-picks').addEventListener('click', e => { const x = e.target.closest('[data-id]'); if (!x) return; m.close(); cb(BOOKS[x.dataset.id]); });
	}
	// A link for the biography's text.
	function askLink(cb) {
		const m = M.modal(`<h2 class="tsk-mh"><i class="ti ti-link"></i>رابط على النص المحدد</h2>
			<label class="f">العنوان<input type="url" dir="ltr" placeholder="https://"></label>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-ok><i class="ti ti-check"></i>إضافة</button></div>`, { label: 'رابط' });
		const i = m.q('input'); i.focus();
		const ok = () => { const v = i.value.trim(); m.close(); if (v) cb(/^(https?:|mailto:)/i.test(v) ? v : 'https://' + v); };
		m.q('[data-ok]').onclick = ok;
		i.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); ok(); } });
	}
	function exec(cmd, ed) {
		ed.focus();
		const run = (c, v) => document.execCommand(c, false, v);
		if (cmd === 'link') {
			const sel = getSelection(), r = sel.rangeCount && ed.contains(sel.anchorNode) ? sel.getRangeAt(0).cloneRange() : null;
			if (!r || r.collapsed) { M.toast('حدد كلمات من النص أولًا ثم اضغط «رابط».', true); return; }
			askLink(url => { ed.focus(); sel.removeAllRanges(); sel.addRange(r); run('createLink', url); ed.dispatchEvent(new Event('input', { bubbles: true })); });
			return;
		}
		({ bold: () => run('bold'), italic: () => run('italic'), h3: () => run('formatBlock', '<h3>'), p: () => run('formatBlock', '<p>'), ul: () => run('insertUnorderedList'), ol: () => run('insertOrderedList'),
			quote: () => run('formatBlock', '<blockquote>'), clear: () => { run('removeFormat'); run('unlink'); } })[cmd]();
		ed.dispatchEvent(new Event('input', { bubbles: true }));
	}
	async function importBio() {
		if (!imp) return;
		const html = clean(imp.html);
		let b = st.blocks.find(x => x.type === 'bio');
		if (b && textOf(b.html).trim() && b.html !== html && !(await M.confirmBox({ title: 'استبدال نص السيرة', ok: 'استبدل', html: '<p>يحلّ نص الموقع القديم محل نص السيرة الحالي. يظهر التغيير في الموقع بعد «حفظ».</p>' }))) return;
		if (!b) { b = { _k: key(), type: 'bio', title: TYPES.bio[2], html: '' }; st.blocks.unshift(b); }
		b.html = html; opened.add(b._k); paintBlocks(); touch();
		const li = $(`.tsk-blk[data-sort="${b._k}"]`); if (li) li.scrollIntoView({ block: 'start', behavior: 'smooth' });
		M.toast('استُورد نص السيرة: راجعه ثم اضغط «حفظ»');
	}
	root.addEventListener('click', e => { if (e.target.closest('[data-import]')) importBio(); });

	const L = $('#abBlocks');
	L.addEventListener('mousedown', e => { if (e.target.closest('.tsk-tools')) e.preventDefault(); }); // the text keeps its selection
	L.addEventListener('click', async e => {
		const b = blockOf(e.target); if (!b) return;
		const x = e.target.closest('button');
		if (x && x.dataset.cmd) { exec(x.dataset.cmd, x.closest('.tsk-rte-wrap').querySelector('[data-rte]')); return; }
		if ((x && x.hasAttribute('data-open')) || (!x && !e.target.closest('.tvm-grip') && e.target.closest('.tsk-blk-h'))) {
			opened.has(b._k) ? opened.delete(b._k) : opened.add(b._k); paintBlocks(); return;
		}
		if (x && x.hasAttribute('data-del')) {
			const T = TYPES[b.type];
			if (!(await M.confirmBox({ title: 'حذف الجزء', danger: true, ok: 'احذف', html: `<p>يُحذف جزء «${esc(b.title.trim() || T[0])}» بما فيه. يظهر الحذف في الموقع بعد «حفظ».</p>` }))) return;
			st.blocks = st.blocks.filter(y => y !== b); opened.delete(b._k); paintBlocks(); touch(); return;
		}
		if (x && x.hasAttribute('data-iadd')) { b.items.push(b.type === 'contact' ? { _k: key(), net: 'youtube', url: '', label: '' } : { _k: key(), text: '', book: 0 }); paintBlocks(); touch(); focusLast(b); return; }
		if (x && x.hasAttribute('data-bookadd')) { pickBook(bk => { b.items.push({ _k: key(), text: bk.t, book: bk.id }); paintBlocks(); touch(); }); return; }
		const it = itemOf(b, e.target);
		if (x && x.hasAttribute('data-idel') && it) { b.items = b.items.filter(y => y !== it); paintBlocks(); touch(); return; }
		if (x && x.hasAttribute('data-link') && it) { pickBook(bk => { it.book = bk.id; if (!it.text.trim()) it.text = bk.t; paintBlocks(); touch(); }); return; }
		if (x && x.hasAttribute('data-unlink') && it) { it.book = 0; paintBlocks(); touch(); }
	});
	function onField(e) {
		const b = blockOf(e.target); if (!b) return;
		const t = e.target;
		if (t.hasAttribute('data-t')) { b.title = t.value; repaintHead(b); touch(); return; }
		if (t.hasAttribute('data-rte')) { b.html = clean(t.innerHTML); repaintHead(b); touch(); return; }
		if (t.hasAttribute('data-site')) { b.site = t.checked; t.closest('.tsk-blk-b').querySelector('.tsk-site').classList.toggle('off', !b.site); repaintHead(b); touch(); return; }
		const it = itemOf(b, t), f = t.dataset.i; if (!it || !f) return;
		if (it[f] === t.value) return;
		it[f] = t.value;
		if (f === 'net') { const li = t.closest('.tsk-it'); li.outerHTML = itemRow(b, it); }
		repaintHead(b); touch();
	}
	L.addEventListener('input', onField);
	L.addEventListener('change', onField);
	L.addEventListener('paste', e => {
		const t = e.target, cd = e.clipboardData; if (!cd) return;
		if (t.closest && t.closest('[data-rte]')) {
			e.preventDefault();
			const h = cd.getData('text/html');
			const out = h ? clean(h) : clean(String(cd.getData('text/plain')).split(/\n\s*\n/).map(p => '<p>' + escT(p).replace(/\n/g, '<br>') + '</p>').join(''));
			document.execCommand('insertHTML', false, out);
			return;
		}
		if (t.dataset && t.dataset.i === 'text') {
			const lines = String(cd.getData('text/plain')).split(/\r?\n/).map(s => s.replace(/^\s*([-•*–]|\d+[.)-])\s*/, '').trim()).filter(Boolean);
			if (lines.length < 2) return;
			e.preventDefault();
			const b = blockOf(t), it = itemOf(b, t), at = b.items.indexOf(it);
			const add = lines.map(s => ({ _k: key(), text: s, book: 0 }));
			if (!it.text.trim()) b.items.splice(at, 1, ...add); else b.items.splice(at + 1, 0, ...add);
			paintBlocks(); touch();
		}
	});
	L.addEventListener('keydown', e => {
		if (e.key !== 'Enter' || !e.target.dataset || e.target.dataset.i !== 'text') return;
		e.preventDefault();
		const b = blockOf(e.target), it = itemOf(b, e.target), n = { _k: key(), text: '', book: 0 };
		b.items.splice(b.items.indexOf(it) + 1, 0, n); paintBlocks(); touch();
		const i = $(`.tsk-it[data-sort="${n._k}"] input`); if (i) i.focus();
	});
	M.sortable(L, { handle: '.tsk-grip', onEnd: ids => { const by = Object.fromEntries(st.blocks.map(b => [b._k, b])); st.blocks = ids.map(k => by[k]).filter(Boolean); paintBlocks(); touch(); } });
	M.sortable(L, { handle: '.tsk-igrip', onEnd: (ids, start) => {
		const b = st.blocks.find(y => y.items && y.items.some(i => i._k === start)); if (!b) return;
		const by = Object.fromEntries(b.items.map(i => [i._k, i])); b.items = ids.map(k => by[k]).filter(Boolean); paintBlocks(); touch();
	} });

	/* ---------- Saving ---------- */
	$('#abSave').addEventListener('click', async () => {
		$('#tveNotice').innerHTML = '';
		const btn = $('#abSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/about', method: 'POST', data: JSON.parse(plain()) });
			const was = st.blocks.map(b => opened.has(b._k));
			load(r); saved = plain(); D.saved = true; opened.clear();
			st.blocks.forEach((b, i) => { if (was[i]) opened.add(b._k); });
			paintAll(); M.toast('حُفظ');
		} catch (e) { M.toast('تعذّر الحفظ: ' + (e.message || ''), true); }
		btn.disabled = false;
	});
	addEventListener('beforeunload', e => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });

	function paintAll() {
		root.querySelectorAll('[data-k]').forEach(i => { i.value = st[i.dataset.k] || ''; });
		$('#abFirst').hidden = !!D.saved;
		paintPhoto(); paintFrom(); paintBlocks(); paintPrev(); paintDirty();
	}
	paintAll();
})();
