/* «السلايدر»: the home slider, in a simple screen (approved by the owner):
   the selected slide's preview on top, a strip of slides under it (drag to order), one short form: an item of the site
   (filled at once) or a custom slide; title, text, picture and a button; the rest folded under «خيارات إضافية».
   The save bar appears only with changes. While nothing is saved, the home page shows automatic slides (the newest
   items): they are shown here too, and «تعديل هذه الشرائح» turns them into slides to edit.
   Slides are saved in the option tawhed_slides through tawhed/v1/settings/slides. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, sheikhHTML, sheikhItem, initials, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const TONES = { dark: 'linear-gradient(232deg,var(--hdr-a, #6D0404) 0%,var(--hdr-b, #004900) 100%)', burgundy: 'var(--p-burgundy-d, #5A0A0A)', green: 'var(--green-d, #0E4A2C)' }; // the site's colours (inc/palette.php)
	const KICK = { video: 'جديد المرئيات', audio: 'جديد الصوتيات', recitation: 'تلاوة', book: 'من المكتبة', consult: 'استشارات', magazine: 'مجلة التوحيد', article: 'مقال' };
	const BTN = { video: 'شاهد الآن', audio: 'استمع الآن', recitation: 'استمع', book: 'اقرأ الكتاب', consult: 'اقرأ الجواب', magazine: 'تصفّح العدد', article: 'اقرأ المقال' };
	const secByType = t => D.sections.find(s => s.type === t);
	const sheikhById = id => D.sheikhs.find(s => s.id === +id);
	const clone = x => JSON.parse(JSON.stringify(x));
	const strip = s => { const c = Object.assign({}, s); delete c._kind; delete c._itemImage; return c; };
	let slides = clone(D.slides || []), saved = JSON.stringify(slides), sel = 0;
	const cur = () => slides[sel];
	const isDirty = () => JSON.stringify(slides.map(strip)) !== saved;
	const newId = () => 'sl-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
	const bgStyle = s => s.image ? `background-image:url('${esc(s.image)}')` : `background:${TONES[s.tone] || TONES.dark}`;
	const out = s => (s.from && s.from > D.today) || (s.to && s.to < D.today);
	// The site's renderer (assets/site/slides.js): the preview is the home page's slide, look included.
	const S = window.TawhedSlides;
	const BTN_NAMES = { gold: 'ذهبي', white: 'أبيض', burgundy: 'عنابي', green: 'أخضر' };
	const TINT_NAMES = { dark: ['داكن', '#140606'], burgundy: ['عنابي', '#460808'], green: ['أخضر', '#062818'], black: ['أسود', '#000'] };
	const seg = (key, opts) => `<div class="tsl-seg" data-look="${key}">${opts.map(([v, ti, n]) => `<button type="button" data-v="${v}">${ti ? `<i class="ti ${ti}"></i>` : ''}${n}</button>`).join('')}</div>`;
	const lookOf = s => S.look(s);

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-slideshow"></i> سلايدر الرئيسية</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.homeUrl)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض الرئيسية</a></div></div>
	<div id="tveNotice"></div>
	<div class="tsl-auto" id="slAuto" hidden></div>
	<div class="tsl-pv-mode" role="group" aria-label="المعاينة"><button type="button" data-pv="desk" class="on" aria-pressed="true"><i class="ti ti-device-desktop"></i>حاسوب</button><button type="button" data-pv="phone" aria-pressed="false"><i class="ti ti-device-mobile"></i>جوال</button></div>
	<div class="tsl-preview" id="slPreview"></div>
	<div class="tsl-strip-w"><ol class="tsl-strip" id="slList"></ol><button type="button" class="tsl-add" id="slAdd"><i class="ti ti-plus"></i><span>شريحة</span></button></div>
	<section class="tve-card tsl-form" id="slFormCard"><div class="tve-body" id="slForm">
		<div class="tsl-row">
			<div class="tsl-seg" id="slKind" role="group" aria-label="نوع الشريحة"><button type="button" data-k="content"><i class="ti ti-link"></i>مادة من الموقع</button><button type="button" data-k="custom"><i class="ti ti-pencil"></i>شريحة مخصصة</button></div>
			<label class="tve-toggle"><input type="checkbox" id="slOn"> تظهر في الرئيسية</label>
		</div>
		<div id="slPickWrap" class="tsl-pick">
			<div class="tvm-picked" id="slPicked" hidden></div>
			<div class="tsl-find"><label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="slFind" placeholder="ابحث عن مرئي أو صوتية أو كتاب أو سلسلة…" autocomplete="off" aria-label="ابحث عن مادة"></label>
				<ul class="tsl-results" id="slResults" role="listbox" hidden></ul></div>
		</div>
		<label class="f">العنوان <b class="req">*</b><input type="text" id="title" placeholder="عنوان الشريحة"><span class="err" id="slTerr"></span></label>
		<label class="f">الوصف (اختياري)<textarea id="text" rows="2" placeholder="سطر أو سطران"></textarea></label>
		<div class="f"><span>صورة الخلفية</span><div class="tsl-img"><input type="url" id="image" dir="ltr" placeholder="https://..."><button type="button" class="tve-btn" id="slMedia"><i class="ti ti-photo"></i>من المكتبة</button><button type="button" class="tve-btn" id="slItemImg" hidden><i class="ti ti-restore"></i>صورة المادة</button></div></div>
		<div class="tsl-two"><label class="f">نص الزر<input type="text" id="b1l" placeholder="شاهد الآن"></label><label class="f">رابط الزر<input type="text" id="b1h" dir="ltr" placeholder="https://..."></label></div>
		<details class="tsl-more" open><summary><i class="ti ti-palette"></i>مظهر الشريحة</summary>
			<div class="tsl-more-b tsl-look" id="slLook">
				<section class="tsl-grp"><h4><i class="ti ti-typography"></i>النص</h4><div class="tsl-grp-b">
					<div class="f"><span><i class="ti ti-device-desktop"></i> مكانه على الحاسوب</span>${seg('pos', [['start', 'ti-align-right', 'يمين'], ['center', 'ti-align-center', 'وسط'], ['end', 'ti-align-left', 'يسار']])}</div>
					<div class="f"><span><i class="ti ti-device-mobile"></i> مكانه على الجوال</span>${seg('mpos', [['start', 'ti-align-right', 'يمين'], ['center', 'ti-align-center', 'وسط'], ['end', 'ti-align-left', 'يسار']])}</div>
					<div class="f"><span>ارتفاعه</span>${seg('valign', [['top', 'ti-layout-align-top', 'أعلى'], ['middle', 'ti-layout-align-middle', 'وسط'], ['bottom', 'ti-layout-align-bottom', 'أسفل']])}</div>
				</div></section>
				<section class="tsl-grp"><h4><i class="ti ti-click"></i>الأزرار</h4><div class="tsl-grp-b">
					<div class="f"><span>لون الزر الرئيسي</span><div class="tsl-seg" data-look="btn">${Object.entries(BTN_NAMES).map(([k, n]) => `<button type="button" data-v="${k}"><span class="tsl-sw" style="background:${S.BTN[k][0]}"></span>${n}</button>`).join('')}<label class="tsl-color" title="لون آخر"><input type="color" id="slBtnColor" aria-label="لون آخر للزر"><span>لون آخر</span></label></div></div>
					<div class="f"><span>شكل الزر الثاني</span>${seg('btn2', [['outline', 'ti-square', 'إطار'], ['glass', 'ti-droplet', 'زجاجي'], ['white', 'ti-square-filled', 'أبيض']])}</div>
				</div></section>
				<section class="tsl-grp"><h4><i class="ti ti-photo"></i>الخلفية</h4><div class="tsl-grp-b">
					<div class="f wide"><span>الحركة</span>${seg('fx', [['zoom', 'ti-zoom-in', 'تقريب هادئ'], ['pan', 'ti-arrows-horizontal', 'انزلاق بطيء'], ['blur', 'ti-blur', 'تمويه'], ['none', 'ti-photo', 'ثابتة']])}</div>
					<div class="f"><span>تعتيم الصورة</span><div class="tsl-seg" data-look="shade">${[['none', 'بلا', 0], ['light', 'خفيف', .35], ['medium', 'متوسط', .62], ['strong', 'قوي', .9]].map(([k, n, a]) => `<button type="button" data-v="${k}"><span class="tsl-sw dim" style="--a:${a}"></span>${n}</button>`).join('')}</div></div>
					<div class="f"><span>لون التعتيم</span><div class="tsl-seg" data-look="tint">${Object.entries(TINT_NAMES).map(([k, [n, c]]) => `<button type="button" data-v="${k}"><span class="tsl-sw" style="background:${c}"></span>${n}</button>`).join('')}</div></div>
				</div></section>
				<p class="hint" id="slLookHint"></p>
			</div></details>
		<details class="tsl-more"><summary><i class="ti ti-adjustments"></i>خيارات إضافية</summary>
			<div class="tsl-more-b">
				<div class="tsl-two"><label class="f">الشارة فوق العنوان<input type="text" id="kicker" placeholder="سلسلة علمية"></label><div class="f"><span>الشيخ</span><div id="slSheikh"></div></div></div>
				<div class="f"><span>الخلفية عند عدم وجود صورة</span><div class="tsl-seg" id="slTone"><button type="button" data-t="dark"><span class="tsl-sw" style="background:${TONES.dark}"></span>تدرّج الموقع</button><button type="button" data-t="burgundy"><span class="tsl-sw" style="background:${TONES.burgundy}"></span>عنابي</button><button type="button" data-t="green"><span class="tsl-sw" style="background:${TONES.green}"></span>أخضر</button></div></div>
				<div class="tsl-two"><label class="f">نص الزر الثاني<input type="text" id="b2l"></label><label class="f">رابط الزر الثاني<input type="text" id="b2h" dir="ltr"></label></div>
				<div class="tsl-two"><label class="f">تظهر من تاريخ<input type="date" id="from"></label><label class="f">حتى تاريخ<input type="date" id="to"></label></div>
			</div></details>
	</div></section>
	<div class="tsl-save" id="slSaveBar" hidden><i class="ti ti-alert-circle"></i><span>تعديلات غير محفوظة</span><button class="tve-btn" id="slRevert"><i class="ti ti-arrow-back-up"></i>تراجع</button><button class="tve-btn pri" id="slSave"><i class="ti ti-device-floppy"></i>حفظ ونشر</button></div>`;

	const sheikhPick = TawhedCombo.create($('#slSheikh'), { placeholder: 'ابحث عن شيخ', onChange: v => { if (cur()) { cur().sheikh = +v; changed(); } },
		items: [{ value: '0', label: 'بدون شيخ' }].concat(D.sheikhs.map(sheikhItem)) });

	/* ---------- automatic slides (nothing saved) ---------- */
	function paintAuto() {
		const box = $('#slAuto'), auto = D.auto || [];
		box.hidden = !!slides.length || !auto.length;
		if (box.hidden) return;
		box.innerHTML = `<div><b><i class="ti ti-sparkles"></i> الرئيسية تعرض الآن شرائح تلقائية</b><p class="hint">لا توجد شرائح محفوظة، فتعرض الرئيسية أحدث المواد. يمكنك تحويلها إلى شرائح تعدّلها وترتبها، أو إضافة شريحة جديدة.</p></div>
			<div class="tsl-auto-list">${auto.map(s => `<span class="tsl-th" style="${bgStyle(s)}"><b>${esc(s.title)}</b></span>`).join('')}</div>
			<button type="button" class="tve-btn pri" id="slTake"><i class="ti ti-edit"></i>تعديل هذه الشرائح</button>`;
		$('#slTake').onclick = () => {
			slides = auto.map(s => Object.assign(clone(s), { id: newId(), on: true, sheikh: (D.sheikhs.find(x => s.sheikh && (x.title + ' ' + x.name).replace(/\s+/g, '').includes(String(s.sheikh).replace(/الشيخ|الدكتور|\(.*?\)|\s/g, ''))) || {}).id || 0, _kind: 'custom' }));
			select(0); paintDirty();
		};
	}

	/* ---------- painting ---------- */
	function paintList() {
		$('#slList').innerHTML = slides.map((s, k) => `<li class="tsl-item${k === sel ? ' sel' : ''}${s.on ? '' : ' off'}" data-sort="${esc(s.id)}" data-k="${k}">
			<button type="button" class="tsl-th" style="${bgStyle(s)}" data-pick="${k}" aria-pressed="${k === sel}" title="${esc(s.title || 'بدون عنوان')}"><b>${esc(s.title || 'بدون عنوان')}</b>
				${!s.on ? '<span class="tsl-badge off">مخفية</span>' : out(s) ? '<span class="tsl-badge sch">خارج تاريخها</span>' : ''}</button>
			<span class="tsl-acts"><button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب" title="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button><button type="button" data-act="on" title="${s.on ? 'إخفاء' : 'إظهار'}"><i class="ti ti-${s.on ? 'eye' : 'eye-off'}"></i></button><button type="button" data-act="dup" title="نسخ"><i class="ti ti-copy"></i></button><button type="button" data-act="del" class="del" title="حذف"><i class="ti ti-trash"></i></button></span>
		</li>`).join('');
	}
	function paintForm() {
		const s = cur();
		$('#slFormCard').hidden = !s;
		if (!s) return;
		$('#slOn').checked = !!s.on;
		const kind = s.source ? 'content' : (s._kind || 'custom');
		$('#slKind').querySelectorAll('button').forEach(b => { b.classList.toggle('on', b.dataset.k === kind); b.setAttribute('aria-pressed', b.dataset.k === kind); });
		$('#slPickWrap').hidden = kind !== 'content';
		$('#slPicked').hidden = !s.source;
		if (s.source) { const sec = s.source.type === 'series' ? { ti: 'ti-list-numbers', single: 'سلسلة' } : secByType(s.source.type) || {}; $('#slPicked').innerHTML = `<span class="tve-chip"><i class="ti ${esc(sec.ti || 'ti-link')}"></i>مرتبطة بـ${esc(sec.single || 'مادة')} من الموقع</span>`; }
		$('#slFind').value = ''; $('#slResults').hidden = true;
		sheikhPick.set(String(s.sheikh || 0));
		for (const k of ['kicker', 'title', 'text', 'image', 'from', 'to']) $('#' + k).value = s[k] || '';
		$('#b1l').value = s.btn1?.label || ''; $('#b1h').value = s.btn1?.href || '';
		$('#b2l').value = s.btn2?.label || ''; $('#b2h').value = s.btn2?.href || '';
		$('#slTone').querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.t === (s.tone || 'dark')));
		$('#slItemImg').hidden = !(s._itemImage && s._itemImage !== s.image);
		$('#slTerr').textContent = '';
		paintLook();
	}
	function paintLook() {
		const s = cur(); if (!s) return;
		const l = lookOf(s), custom = /^#/.test(l.btn);
		$('#slLook').querySelectorAll('[data-look]').forEach(g => g.querySelectorAll('button').forEach(b => { const on = b.dataset.v === l[g.dataset.look]; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); }));
		$('#slBtnColor').value = custom ? l.btn : '#C9A24A';
		$('#slBtnColor').parentNode.classList.toggle('on', custom);
		// The layer only covers a picture: without one, say so instead of leaving the choices doing nothing.
		$('#slLookHint').textContent = s.image ? '' : 'التعتيم والحركة يظهران مع صورة خلفية. بدون صورة تُستعمل «الخلفية عند عدم وجود صورة» في الخيارات الإضافية.';
	}
	// The preview as on a computer or as on a phone (a phone-wide box: the slider follows its own width, slides.js).
	let pvPhone = false;
	root.querySelector('.tsl-pv-mode').addEventListener('click', e => {
		const b = e.target.closest('[data-pv]'); if (!b) return;
		pvPhone = b.dataset.pv === 'phone';
		root.querySelectorAll('.tsl-pv-mode button').forEach(x => { const on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-pressed', on); });
		paintPreview();
	});
	function paintPreview() {
		const s = cur(), host = $('#slPreview');
		host.hidden = !s;
		root.querySelector('.tsl-pv-mode').hidden = !s; // nothing to preview: no switch either
		if (!s) return;
		const sk = s.sheikh && sheikhById(s.sheikh);
		const who = sk ? `<span class="who">${sk.photo ? `<span class="av"><img src="${esc(sk.photo)}" alt=""></span>` : `<span class="av">${esc(initials(sk.name))}</span>`}<span>${sheikhHTML(sk)}</span></span>` : '';
		// slideHTML escapes the slide's text itself (as on the home page), so raw values go in: escaping them here too
		// would show «&amp;» in the preview. Links are not followed in the preview.
		const v = Object.assign({}, s, { title: s.title || 'عنوان الشريحة',
			btn1: s.btn1 && s.btn1.label ? { label: s.btn1.label, href: '#' } : null, btn2: s.btn2 && s.btn2.label ? { label: s.btn2.label, href: '#' } : null });
		host.classList.toggle('phone', pvPhone);
		host.innerHTML = `<div class="hero${pvPhone ? ' as-phone' : ''}"><div class="stage"><div class="sl on ${S.lookClass(s)}" style="${S.lookVars(s)}">${S.slideHTML(v, { whoHTML: who })}</div></div>
			<span class="arr prev" aria-hidden="true"><i class="ti ti-chevron-right"></i></span><span class="arr next" aria-hidden="true"><i class="ti ti-chevron-left"></i></span>
			<span class="pause" aria-hidden="true"><i class="ti ti-player-pause"></i></span></div>`;
		host.querySelectorAll('a').forEach(a => a.addEventListener('click', e => e.preventDefault()));
	}
	function paintDirty() { $('#slSaveBar').hidden = !isDirty(); }
	function changed() { paintList(); paintPreview(); paintDirty(); paintAuto(); }
	function select(k) { sel = Math.max(0, Math.min(slides.length - 1, k)); paintList(); paintForm(); paintPreview(); paintAuto(); }

	/* ---------- form → slide ---------- */
	const bind = (id, fn) => $('#' + id).addEventListener('input', () => { if (!cur()) return; fn(cur(), $('#' + id).value); if (id === 'title') $('#slTerr').textContent = ''; changed(); });
	['kicker', 'title', 'text', 'from', 'to'].forEach(k => bind(k, (s, v) => { s[k] = v; }));
	bind('image', (s, v) => { s.image = v.trim(); $('#slItemImg').hidden = !(s._itemImage && s._itemImage !== s.image); });
	bind('b1l', (s, v) => { s.btn1 = Object.assign({ href: '' }, s.btn1, { label: v }); });
	bind('b1h', (s, v) => { s.btn1 = Object.assign({ label: '' }, s.btn1, { href: v.trim() }); });
	bind('b2l', (s, v) => { s.btn2 = Object.assign({ href: '' }, s.btn2, { label: v }); });
	bind('b2h', (s, v) => { s.btn2 = Object.assign({ label: '' }, s.btn2, { href: v.trim() }); });
	$('#slOn').addEventListener('change', () => { if (cur()) { cur().on = $('#slOn').checked; changed(); } });
	const setLook = (k, v) => { if (!cur()) return; cur().look = Object.assign({}, lookOf(cur()), { [k]: v }); paintLook(); changed(); };
	$('#slLook').addEventListener('click', e => { const b = e.target.closest('button[data-v]'); const g = b && b.closest('[data-look]'); if (g) setLook(g.dataset.look, b.dataset.v); });
	$('#slBtnColor').addEventListener('input', e => setLook('btn', e.target.value.toUpperCase()));
	$('#slTone').addEventListener('click', e => { const b = e.target.closest('button'); if (!b || !cur()) return; cur().tone = b.dataset.t; paintForm(); changed(); });
	$('#slKind').addEventListener('click', e => {
		const b = e.target.closest('button'); if (!b || !cur()) return;
		if (b.dataset.k === 'custom') { cur().source = null; cur()._kind = 'custom'; delete cur()._itemImage; } else cur()._kind = 'content';
		paintForm(); changed();
		if (b.dataset.k === 'content') $('#slFind').focus();
	});
	$('#slMedia').addEventListener('click', () => pickMedia({ title: 'صورة الشريحة', library: { type: 'image' } }, a => { if (!cur()) return; cur().image = (a.sizes && (a.sizes.large || a.sizes.full) || a).url; paintForm(); changed(); }));
	$('#slItemImg').addEventListener('click', () => { if (cur() && cur()._itemImage) { cur().image = cur()._itemImage; paintForm(); changed(); } });

	/* ---------- choosing an item of the site ---------- */
	let findSeq = 0, findT = 0, results = [], act = -1;
	const SUBTYPES = D.sections.map(s => s.type).join(',');
	async function find(text) {
		const my = ++findSeq, nq = M.norm(text);
		const series = D.series.filter(s => M.norm(s.name).includes(nq)).slice(0, 5).map(s => ({ kind: 'series', id: s.id, title: s.name, label: 'سلسلة', ti: 'ti-list-numbers' }));
		let posts = [];
		try { const r = await api({ path: `/wp/v2/search?type=post&subtype=${SUBTYPES}&per_page=10&_fields=id,title,subtype&search=${encodeURIComponent(text)}` });
			posts = r.map(p => { const sec = secByType(p.subtype) || {}; return { kind: p.subtype, id: p.id, title: p.title, label: sec.single || '', ti: sec.ti || 'ti-file' }; }); } catch (_) {}
		if (my !== findSeq) return;
		results = series.concat(posts); act = results.length ? 0 : -1; paintResults();
	}
	function paintResults() {
		const ul = $('#slResults'); ul.hidden = false;
		ul.innerHTML = results.length ? results.map((r, i) => `<li role="option" class="${i === act ? 'act' : ''}" data-i="${i}"><i class="ti ${esc(r.ti)}"></i><span>${esc(r.title)}</span><small>${esc(r.label)}</small></li>`).join('') : '<li class="none">لا نتائج</li>';
	}
	$('#slFind').addEventListener('input', e => { clearTimeout(findT); const v = e.target.value.trim(); if (v.length < 2) { $('#slResults').hidden = true; findSeq++; return; } findT = setTimeout(() => find(v), 300); });
	$('#slFind').addEventListener('keydown', e => {
		if ($('#slResults').hidden || !results.length) return;
		if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(results.length - 1, act + 1); paintResults(); }
		else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, act - 1); paintResults(); }
		else if (e.key === 'Enter') { e.preventDefault(); act >= 0 && usePick(results[act]); }
		else if (e.key === 'Escape') $('#slResults').hidden = true;
	});
	$('#slResults').addEventListener('mousedown', e => { const li = e.target.closest('[data-i]'); if (li) { e.preventDefault(); usePick(results[+li.dataset.i]); } });
	$('#slFind').addEventListener('blur', () => setTimeout(() => { $('#slResults').hidden = true; }, 150));
	async function usePick(r) {
		const s = cur(); if (!s || !r) return;
		$('#slResults').hidden = true; $('#slFind').value = '';
		let fill;
		if (r.kind === 'series') {
			const x = D.series.find(y => y.id === r.id);
			fill = { icon: 'ti-list-numbers', kicker: 'سلسلة علمية', title: x.name, text: x.text || (x.count ? M.plural(x.count, 'درس واحد', 'درسان', 'دروس', 'درسًا') : ''),
				image: x.image, _itemImage: x.image, btn1: { label: 'ابدأ السلسلة', href: x.link }, btn2: { label: (window.TAWHED_W || {}).all || 'المنصة العلمية', href: D.seriesUrl }, source: { type: 'series', id: x.id } };
		} else {
			try {
				const p = await api({ path: `/wp/v2/${r.kind}/${r.id}?context=edit&_fields=id,title,link,excerpt,tawhed_thumb,tawhed_sheikh,meta.tawhed_youtube_id` });
				const sec = D.sections.find(x => x.type === r.kind), yt = p.meta && p.meta.tawhed_youtube_id;
				const img = p.tawhed_thumb || (yt ? `https://i.ytimg.com/vi/${yt}/hqdefault.jpg` : '');
				fill = { icon: sec.ti, kicker: KICK[sec.key] || sec.plural, title: (p.title && (p.title.raw || p.title.rendered)) || r.title, text: String((p.excerpt && p.excerpt.raw) || '').trim(),
					image: img, _itemImage: img, sheikh: (p.tawhed_sheikh || [])[0] || 0, btn1: { label: BTN[sec.key] || 'اعرض', href: p.link }, btn2: sec.archive ? { label: 'كل ' + sec.plural, href: sec.archive } : null, source: { type: r.kind, id: p.id } };
			} catch (err) { M.toast('تعذّر جلب المادة: ' + (err.message || ''), true); return; }
		}
		if (!('sheikh' in fill)) fill.sheikh = 0;
		Object.assign(s, fill); s._kind = 'content';
		paintForm(); changed();
	}

	/* ---------- the strip: select, show/hide, copy, delete, order ---------- */
	$('#slList').addEventListener('click', async e => {
		const li = e.target.closest('.tsl-item'); if (!li) return;
		const k = +li.dataset.k, b = e.target.closest('[data-act]');
		if (!b) { select(k); return; }
		if (b.dataset.act === 'on') { slides[k].on = !slides[k].on; select(k); paintDirty(); }
		else if (b.dataset.act === 'dup') { slides.splice(k + 1, 0, Object.assign(clone(slides[k]), { id: newId() })); select(k + 1); paintDirty(); }
		else if (b.dataset.act === 'del') {
			if (!await M.confirmBox({ title: 'حذف هذه الشريحة؟', html: `<p>«${esc(slides[k].title || 'بدون عنوان')}». يمكنك التراجع ما دمت لم تحفظ.</p>`, ok: 'حذف', danger: true })) return;
			slides.splice(k, 1); select(Math.min(k, slides.length - 1)); paintDirty();
		}
	});
	M.sortable($('#slList'), { onEnd: ids => { const id = cur() && cur().id; slides = ids.map(i => slides.find(s => s.id === i)); sel = Math.max(0, slides.findIndex(s => s.id === id)); paintForm(); changed(); } });
	$('#slAdd').addEventListener('click', () => {
		slides.push({ id: newId(), on: true, tone: 'dark', _kind: 'content', icon: '', kicker: '', title: '', text: '', image: '', sheikh: 0, btn1: null, btn2: null, from: '', to: '', source: null });
		select(slides.length - 1); paintDirty(); $('#slFind').focus();
	});

	/* ---------- save ---------- */
	$('#slSave').addEventListener('click', async () => {
		const bad = slides.findIndex(s => !(s.title || '').trim());
		if (bad >= 0) { select(bad); $('#slTerr').textContent = 'اكتب عنوان الشريحة'; $('#title').focus(); return; }
		const btn = $('#slSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/settings/slides', method: 'POST', data: { slides: slides.map(strip) } });
			const keepImg = {}; slides.forEach(s => { if (s._itemImage) keepImg[s.id] = s._itemImage; });
			slides = r.slides.map(s => keepImg[s.id] ? Object.assign(s, { _itemImage: keepImg[s.id] }) : s);
			saved = JSON.stringify(r.slides.map(strip)); D.auto = slides.length ? [] : D.auto;
			select(sel); paintDirty(); $('#tveNotice').innerHTML = '';
			M.toast('حُفظت الشرائح، وتظهر الآن في الرئيسية');
		} catch (err) { $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر الحفظ: ${esc(err.message || '')}</div>`; }
		btn.disabled = false;
	});
	$('#slRevert').addEventListener('click', async () => {
		if (!await M.confirmBox({ title: 'التراجع عن التعديلات؟', html: '<p>تعود الشرائح كما حُفظت آخر مرة.</p>', ok: 'تراجع' })) return;
		slides = JSON.parse(saved); select(Math.min(sel, slides.length - 1)); paintDirty();
	});
	window.addEventListener('beforeunload', e => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });

	select(0); paintDirty();
})();
