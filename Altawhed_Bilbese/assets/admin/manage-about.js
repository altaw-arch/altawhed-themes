/* «عن الجمعية» (inc/about-design.php): the page the footer's button opens, made here. The form on one side, the page as
   visitors see it on the other (assets/site/about.css and about.js, the same as the site), drawn again at each change.
   Cards are added, removed and dragged into order; each may have details and a picture that open in a window. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const clone = x => JSON.parse(JSON.stringify(x));
	let st = clone(D.about), saved = JSON.stringify(D.about), keyN = 0, open = -1;
	const keyed = list => list.forEach(x => { if (!x._k) x._k = 'k' + (++keyN); });
	keyed(st.cards); keyed(st.facts);
	const plain = () => JSON.stringify(Object.assign({}, st, { cards: st.cards.map(({ _k, ...c }) => c), facts: st.facts.map(({ _k, ...f }) => f) }));
	saved = plain();
	const dirty = () => plain() !== saved;
	const ICONS = D.icons;

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-info-circle"></i> عن الجمعية</h1><span class="tve-status" id="abDirty"></span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.view)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض في الموقع</a>
			<button class="tve-btn pri" id="abSave"><i class="ti ti-device-floppy"></i>حفظ</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	<div class="tab-split">
		<div class="tab-form">
			<section class="tve-card"><h2><i class="ti ti-crown"></i>الافتتاح</h2><div class="tve-body">
				<div class="tab-logo"><div class="tab-logo-img" id="abLogo"></div>
					<div class="tve-row"><button type="button" class="tve-btn" id="abLogoPick"><i class="ti ti-photo-plus"></i>اختيار الشعار</button><button type="button" class="tve-btn" id="abLogoRm"><i class="ti ti-trash"></i>إزالة</button></div></div>
				<label class="f">الاسم<input type="text" data-k="name"></label>
				<label class="f">السطر تحته<input type="text" data-k="branch"></label>
				<label class="f">الشارة<input type="text" data-k="badge" placeholder="مثل: مشهرة برقم … لسنة …"></label>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-layout-cards"></i>البطاقات</h2><div class="tve-body">
				<label class="f">عنوان القسم<input type="text" data-k="cards_title"></label>
				<p class="hint">اسحب البطاقة من المقبض لتغيير ترتيبها. البطاقة التي لها تفاصيل أو صورة تُفتح في نافذة داخلية عند الضغط عليها.</p>
				<ol class="tab-cards" id="abCards"></ol>
				<button type="button" class="tve-btn" id="abAddCard"><i class="ti ti-plus"></i>إضافة بطاقة</button>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-id"></i>البيانات الرسمية</h2><div class="tve-body">
				<label class="f">عنوان القسم<input type="text" data-k="facts_title"></label>
				<ol class="tab-facts" id="abFacts"></ol>
				<button type="button" class="tve-btn" id="abAddFact"><i class="ti ti-plus"></i>إضافة سطر</button>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-phone"></i>أزرار التواصل</h2><div class="tve-body">
				<label class="f">رقم الهاتف (لزر «اتصل بالجمعية»)<input type="tel" data-k="phone" dir="ltr" placeholder="+20…"></label>
				<label class="f">الخريطة: كلمات المكان أو رابطه (لزر «الموقع على الخريطة»)<input type="text" data-k="map"></label>
				<p class="hint">ما يُترك فارغًا لا يظهر زره.</p>
			</div></section>
		</div>
		<div class="tab-prev-col"><div class="tab-prev-label"><i class="ti ti-eye"></i>كما يراها الزائر</div><div class="tab-prev" id="abPrev"><div id="abPrevBody"></div></div></div>
	</div>`;

	/* ---------- The page as visitors see it (inc/about-design.php: tawhed_about_html) ---------- */
	const para = t => String(t || '').split(/\n\s*\n/).map(p => p.trim()).filter(Boolean).map(p => '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>').join('');
	const mapUrl = m => { m = String(m || '').trim(); return !m ? '' : /^https?:\/\//i.test(m) ? m : 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(m); };
	function html(d) {
		let o = '<div class="tw-ab"><div class="tw-ab-hero">';
		if (d.logo) o += `<figure><img src="${esc(d.logo)}" alt=""></figure>`;
		o += (d.name ? `<h2>${esc(d.name)}</h2>` : '') + (d.branch ? `<p>${esc(d.branch)}</p>` : '') + (d.badge ? `<p class="tw-ab-badge">${esc(d.badge)}</p>` : '') + '</div>';
		const cards = d.cards.filter(c => c.title.trim());
		if (cards.length) {
			o += (d.cards_title ? `<h2 class="tw-ab-title">${esc(d.cards_title)}</h2>` : '') + '<div class="tw-ab-services">';
			cards.forEach((c, i) => {
				const more = !!(c.details.trim() || c.image);
				o += `<${more ? `button type="button" data-i="${i}"` : 'div'} class="tw-ab-svc${more ? ' has-more' : ''}"><span class="tw-ab-ic"><i class="ti ${esc(c.icon)}"></i></span><h3>${esc(c.title)}</h3>${c.line ? `<p>${esc(c.line)}</p>` : ''}${more ? '<span class="tw-ab-more">التفاصيل <i class="ti ti-chevron-left"></i></span>' : ''}</${more ? 'button' : 'div'}>`;
				if (more) o += `<template id="tw-ab-d${i}">${c.image ? `<img src="${esc(c.image)}" alt="">` : ''}${para(c.details)}</template>`;
			});
			o += '</div>';
		}
		const facts = d.facts.filter(f => f.value.trim());
		if (facts.length) {
			o += (d.facts_title ? `<h2 class="tw-ab-title">${esc(d.facts_title)}</h2>` : '') + '<div class="tw-ab-facts">';
			facts.forEach(f => { o += `<p${f.copy ? ` class="tw-ab-copy" data-copy="${esc(f.value)}"` : ''}>${f.label ? `<strong>${esc(f.label)}:</strong> ` : ''}<span>${esc(f.value)}</span></p>`; });
			o += '</div>';
		}
		const map = mapUrl(d.map);
		if (d.phone || map) o += `<div class="tw-ab-actions">${d.phone ? `<a class="tw-ab-btn" href="tel:${esc(d.phone)}"><i class="ti ti-phone"></i>اتصل بالجمعية</a>` : ''}${map ? `<a class="tw-ab-btn alt" href="${esc(map)}" target="_blank" rel="noopener"><i class="ti ti-map-pin"></i>الموقع على الخريطة</a>` : ''}</div>`;
		return o + '</div>';
	}
	const prev = $('#abPrev');
	window.TawhedAbout && TawhedAbout.wire(prev, { reveal: false });
	function paintPrev() { $('#abPrevBody').innerHTML = html(st); window.TawhedAbout && TawhedAbout.refresh(prev); }

	/* ---------- The form ---------- */
	const paintDirty = () => { const d = dirty(); $('#abDirty').textContent = d ? 'تعديلات غير محفوظة' : ''; $('#abDirty').classList.toggle('tvm-warn', d); };
	const touch = () => { paintPrev(); paintDirty(); };
	root.querySelectorAll('[data-k]').forEach(i => { i.value = st[i.dataset.k] || ''; i.addEventListener('input', () => { st[i.dataset.k] = i.value; touch(); }); });
	const paintLogo = () => { $('#abLogo').innerHTML = st.logo ? `<img src="${esc(st.logo)}" alt="">` : '<i class="ti ti-photo"></i>'; $('#abLogoRm').hidden = !st.logo; };
	$('#abLogoPick').onclick = () => pickMedia({ title: 'الشعار', library: { type: 'image' } }, a => { st.logo = a.url; paintLogo(); touch(); });
	$('#abLogoRm').onclick = () => { st.logo = ''; paintLogo(); touch(); };

	// Cards: a row each (grip, sign, title, open, remove); the open one shows its fields.
	function paintCards() {
		$('#abCards').innerHTML = st.cards.map((c, i) => `
			<li class="tab-card${open === i ? ' open' : ''}" data-sort="${c._k}">
				<div class="tab-card-h"><span class="tvm-grip" title="اسحب للترتيب"><i class="ti ti-grip-vertical"></i></span>
					<span class="tab-ic"><i class="ti ${esc(c.icon)}"></i></span>
					<b>${esc(c.title) || '<span class="hint">بطاقة بلا عنوان</span>'}</b>${c.details.trim() || c.image ? '<span class="tab-tag">لها تفاصيل</span>' : ''}
					<button type="button" class="tve-btn icon" data-open="${i}" aria-label="تعديل"><i class="ti ti-chevron-down"></i></button>
					<button type="button" class="tve-btn icon" data-del="${i}" aria-label="حذف"><i class="ti ti-trash"></i></button></div>
				${open === i ? `<div class="tab-card-b">
					<div class="f"><span>العلامة</span><div class="tab-icons">${Object.entries(ICONS).map(([k, n]) => `<button type="button" class="${c.icon === k ? 'on' : ''}" data-icon="${k}" title="${esc(n)}"><i class="ti ${k}"></i></button>`).join('')}</div></div>
					<label class="f">العنوان<input type="text" data-c="title" value="${esc(c.title)}"></label>
					<label class="f">سطر قصير تحت العنوان<input type="text" data-c="line" value="${esc(c.line)}"></label>
					<label class="f">التفاصيل (تظهر في نافذة عند الضغط على البطاقة؛ سطر فارغ يبدأ فقرة جديدة)<textarea data-c="details" rows="5">${esc(c.details)}</textarea></label>
					<div class="f"><span>صورة في النافذة (اختيارية)</span><div class="tve-row">${c.image ? `<img class="tab-card-img" src="${esc(c.image)}" alt="">` : ''}<button type="button" class="tve-btn" data-img><i class="ti ti-photo-plus"></i>${c.image ? 'تغيير' : 'اختيار صورة'}</button>${c.image ? '<button type="button" class="tve-btn" data-img-rm><i class="ti ti-trash"></i>إزالة</button>' : ''}</div></div>
				</div>` : ''}
			</li>`).join('') || '<li class="hint">لا بطاقات بعد.</li>';
	}
	$('#abCards').addEventListener('click', async e => {
		const li = e.target.closest('.tab-card'); if (!li) return;
		const i = st.cards.findIndex(c => c._k === li.dataset.sort), c = st.cards[i];
		const b = e.target.closest('button');
		if (b && b.dataset.open !== undefined) { open = open === i ? -1 : i; paintCards(); return; }
		if (b && b.dataset.del !== undefined) {
			if (!(await M.confirmBox({ title: 'حذف البطاقة', danger: true, ok: 'احذف', html: `<p>تُحذف بطاقة «${esc(c.title || 'بلا عنوان')}». يظهر الحذف في الموقع بعد «حفظ».</p>` }))) return;
			st.cards.splice(i, 1); open = -1; paintCards(); touch(); return;
		}
		if (b && b.dataset.icon) { c.icon = b.dataset.icon; paintCards(); touch(); return; }
		if (b && b.hasAttribute('data-img')) { pickMedia({ title: 'صورة البطاقة', library: { type: 'image' } }, a => { c.image = a.url; paintCards(); touch(); }); return; }
		if (b && b.hasAttribute('data-img-rm')) { c.image = ''; paintCards(); touch(); return; }
		if (!b && e.target.closest('.tab-card-h')) { open = open === i ? -1 : i; paintCards(); }
	});
	$('#abCards').addEventListener('input', e => {
		const f = e.target.dataset.c; if (!f) return;
		const li = e.target.closest('.tab-card'), c = st.cards.find(x => x._k === li.dataset.sort);
		c[f] = e.target.value;
		if (f === 'title') li.querySelector('.tab-card-h b').textContent = c.title || 'بطاقة بلا عنوان';
		touch();
	});
	M.sortable($('#abCards'), { handle: '.tvm-grip', onEnd: ids => { const by = Object.fromEntries(st.cards.map(c => [c._k, c])); const was = st.cards[open]; st.cards = ids.map(k => by[k]).filter(Boolean); open = was ? st.cards.indexOf(was) : -1; paintCards(); touch(); } });
	$('#abAddCard').onclick = () => {
		st.cards.push({ _k: 'k' + (++keyN), icon: Object.keys(ICONS)[0], title: '', line: '', details: '', image: '' });
		open = st.cards.length - 1; paintCards(); touch();
		const t = $('#abCards .tab-card.open [data-c="title"]'); if (t) { t.focus(); t.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
	};

	// The lines of official data.
	function paintFacts() {
		$('#abFacts').innerHTML = st.facts.map(f => `
			<li class="tab-fact" data-sort="${f._k}"><span class="tvm-grip" title="اسحب للترتيب"><i class="ti ti-grip-vertical"></i></span>
				<input type="text" data-f="label" value="${esc(f.label)}" placeholder="العنوان (مثل: الهاتف)">
				<input type="text" data-f="value" value="${esc(f.value)}" placeholder="القيمة">
				<label class="tve-toggle" title="زر «نسخ» بجانبه"><input type="checkbox" data-f="copy"${f.copy ? ' checked' : ''}> نسخ</label>
				<button type="button" class="tve-btn icon" data-del aria-label="حذف"><i class="ti ti-trash"></i></button></li>`).join('') || '<li class="hint">لا أسطر بعد.</li>';
	}
	$('#abFacts').addEventListener('input', e => {
		const k = e.target.dataset.f; if (!k) return;
		const f = st.facts.find(x => x._k === e.target.closest('.tab-fact').dataset.sort);
		f[k] = k === 'copy' ? e.target.checked : e.target.value; touch();
	});
	$('#abFacts').addEventListener('change', e => { if (e.target.dataset.f === 'copy') { const f = st.facts.find(x => x._k === e.target.closest('.tab-fact').dataset.sort); f.copy = e.target.checked; touch(); } });
	$('#abFacts').addEventListener('click', e => {
		const b = e.target.closest('[data-del]'); if (!b) return;
		const k = b.closest('.tab-fact').dataset.sort; st.facts = st.facts.filter(f => f._k !== k); paintFacts(); touch();
	});
	M.sortable($('#abFacts'), { handle: '.tvm-grip', onEnd: ids => { const by = Object.fromEntries(st.facts.map(f => [f._k, f])); st.facts = ids.map(k => by[k]).filter(Boolean); paintFacts(); touch(); } });
	$('#abAddFact').onclick = () => { st.facts.push({ _k: 'k' + (++keyN), label: '', value: '', copy: false }); paintFacts(); touch(); const l = $('#abFacts li:last-child input'); if (l) l.focus(); };

	/* ---------- Saving ---------- */
	$('#abSave').addEventListener('click', async () => {
		if (st.cards.some(c => !c.title.trim())) { $('#tveNotice').innerHTML = '<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>بطاقة بلا عنوان: اكتب عنوانها أو احذفها.</div>'; return; }
		$('#tveNotice').innerHTML = '';
		const btn = $('#abSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/about', method: 'POST', data: JSON.parse(plain()) });
			st = clone(r); keyed(st.cards); keyed(st.facts); saved = plain(); open = -1;
			paintAll(); M.toast('حُفظ');
		} catch (e) { M.toast('تعذّر الحفظ: ' + (e.message || ''), true); }
		btn.disabled = false;
	});
	addEventListener('beforeunload', e => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });

	function paintAll() { root.querySelectorAll('[data-k]').forEach(i => { i.value = st[i.dataset.k] || ''; }); paintLogo(); paintCards(); paintFacts(); paintPrev(); paintDirty(); }
	paintAll();
})();
