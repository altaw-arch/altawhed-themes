/* «ملفات المواسم» (inc/seasons.php): the files made, the seasons suggested, and the review: the items a season's words
   find are listed with the words found; the owner keeps or takes out each one, and only then is the file made (or the
   items added). Taken out = never suggested again. REST: tawhed/v1/seasons/{review,create,update,items,delete,offset}. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	let files = D.files.slice(), presets = D.presets.slice(), hijri = D.hijri;
	const MONTHS = D.months;
	const mdText = v => { const m = /^(\d+)-(\d+)$/.exec(v || ''); return m ? `${m[2]} ${MONTHS[m[1] - 1]}` : '—'; };
	const fmt = d => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d || ''); return m ? `${+m[3]}/${+m[2]}/${m[1]}` : ''; };

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-moon-stars"></i> ملفات المواسم</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.all)}" target="_blank" rel="noopener"><i class="ti ti-eye"></i>صفحة الملفات</a>
		<button class="tve-btn pri" id="snNew"><i class="ti ti-plus"></i>ملف جديد</button></div></div>
	<section class="tve-card"><div class="tve-body sn-today">
		<span><i class="ti ti-calendar"></i> اليوم: <b id="snHijri"></b></span>
		<label>ضبط اليوم الهجري <select id="snOffset">${[-2, -1, 0, 1, 2].map(o => `<option value="${o}">${o > 0 ? '+' + o : o} ${Math.abs(o) === 1 ? 'يوم' : Math.abs(o) === 2 ? 'يومان' : ''}</option>`).join('')}</select></label>
		<small class="hint">إن خالف التاريخ رؤية الهلال عندكم فقدّمه أو أخّره. منه يُعرف وقت ظهور كل ملف في الرئيسية.</small>
	</div></section>
	<h2 class="sn-h">الملفات</h2><div id="snFiles" class="sn-grid"></div>
	<h2 class="sn-h">مواسم مقترحة</h2><p class="hint">لكل موسم كلماته: يبحث بها القالب في عناوين المواد ووصفها، ثم تراجع ما وجده وتختار، ولا يُنشأ الملف إلا بموافقتك.</p><div id="snPresets" class="sn-grid"></div>
	<style>
	.tvm-seasons .sn-today{display:flex;align-items:center;gap:16px;flex-wrap:wrap}.tvm-seasons .sn-today select{margin-inline-start:6px}
	.tvm-seasons .sn-h{margin:22px 0 10px;font-size:17px}
	.tvm-seasons .sn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}
	.tvm-seasons .sn-card{background:#fff;border:.5px solid var(--line,#E7E0D0);border-radius:14px;padding:14px;display:grid;gap:8px;border-top:5px solid var(--mc)}
	.tvm-seasons .sn-card h3{margin:0;font-size:16px;display:flex;align-items:center;gap:8px}.tvm-seasons .sn-card p{margin:0;color:#4B5563;font-size:13px;line-height:1.7}
	.tvm-seasons .sn-st{font-size:12px;padding:2px 10px;border-radius:999px;background:#F1ECDF;color:#4B5563;margin-inline-start:auto;font-weight:600}
	.tvm-seasons .sn-st.on{background:#E3F2E8;color:#1F6B45}
	.tvm-seasons .sn-acts{display:flex;gap:6px;flex-wrap:wrap}.tvm-seasons .sn-acts .tve-btn{padding:6px 10px;font-size:13px}
	.sn-rev .sn-list{max-height:52vh;overflow:auto;border:.5px solid #E7E0D0;border-radius:10px;margin:8px 0}
	.sn-rev .sn-row{display:flex;align-items:flex-start;gap:10px;padding:8px 10px;border-top:.5px solid #EFE9DC;font-size:13.5px}
	.sn-rev .sn-row:first-child{border-top:0}.sn-rev .sn-row .t{flex:1;min-width:0;line-height:1.6}.sn-rev .sn-row .t a{color:inherit}
	.sn-rev .sn-row small{display:block;color:#6B7280;font-size:12px}.sn-rev .sn-row mark{background:#FFF1C2;padding:0 4px;border-radius:4px}
	.sn-rev .sn-row .star{all:unset;cursor:pointer;font-size:18px;color:#C9C2B2}.sn-rev .sn-row .star.on{color:#C9A24A}
	.sn-rev .sn-row .x{all:unset;cursor:pointer;color:#B42318;font-size:17px}
	.sn-rev .sn-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.sn-rev .sn-tools input[type=search]{flex:1;min-width:160px}
	.sn-rev .sn-two{display:grid;grid-template-columns:1fr 1fr;gap:10px}.sn-rev .sn-md{display:flex;gap:6px}
	@media(max-width:700px){.sn-rev .sn-two{grid-template-columns:1fr}}
	</style>`;
	const $ = s => root.querySelector(s);

	const paintToday = () => { $('#snHijri').textContent = hijri.text; $('#snOffset').value = String(D.offset); };
	paintToday();
	$('#snOffset').addEventListener('change', async e => {
		try { const r = await api({ path: '/tawhed/v1/seasons/offset', method: 'POST', data: { offset: +e.target.value } }); D.offset = r.offset; hijri = r.hijri; paintToday(); M.toast('حُفظ ضبط التاريخ'); }
		catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); }
	});

	const state = f => f.show === 'hide' ? ['مخفي', ''] : f.show === 'always' ? ['ظاهر دائمًا', 'on'] : f.active ? ['ظاهر الآن في الرئيسية', 'on'] : [`يظهر من ${mdText(f.from)} إلى ${mdText(f.to)}`, ''];
	function paint() {
		$('#snFiles').innerHTML = files.length ? files.map(f => { const [st, on] = state(f); return `<div class="sn-card" style="--mc:${esc(f.color)}">
			<h3><i class="ti ti-moon-stars" style="color:${esc(f.color)}"></i>${esc(f.name)}<span class="sn-st ${on}">${esc(st)}</span></h3>
			<p>${M.items(f.count)}${f.desc ? ' · ' + esc(f.desc) : ''}</p>
			<div class="sn-acts"><button class="tve-btn pri" data-rev="${f.id}"><i class="ti ti-list-check"></i>مراجعة المواد</button>
			<button class="tve-btn" data-set="${f.id}"><i class="ti ti-settings"></i>الإعدادات</button>
			<a class="tve-btn" href="${esc(f.url)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>الصفحة</a>
			<button class="tve-btn" data-del="${f.id}" title="حذف الملف"><i class="ti ti-trash"></i></button></div></div>`; }).join('')
			: '<p class="hint">لا ملفات بعد. اختر موسمًا من المقترحة لمراجعة مواده وإنشاء ملفه.</p>';
		$('#snPresets').innerHTML = presets.length ? presets.map(p => `<div class="sn-card" style="--mc:${esc(p.color)}">
			<h3><i class="ti ti-moon-stars" style="color:${esc(p.color)}"></i>${esc(p.name)}</h3><p>${esc(p.desc)}</p>
			<p><small>يظهر في الرئيسية من ${mdText(p.from)} إلى ${mdText(p.to)}</small></p>
			<div class="sn-acts"><button class="tve-btn pri" data-pre="${esc(p.key)}"><i class="ti ti-search"></i>مراجعة المواد وإنشاء الملف</button></div></div>`).join('')
			: '<p class="hint">أُنشئت ملفات كل المواسم المقترحة.</p>';
	}
	paint();

	root.addEventListener('click', e => {
		const b = e.target.closest('button'); if (!b) return;
		if (b.dataset.pre) openReview({ preset: presets.find(p => p.key === b.dataset.pre) });
		else if (b.dataset.rev) openReview({ file: files.find(f => f.id === +b.dataset.rev) });
		else if (b.dataset.set) openSettings(files.find(f => f.id === +b.dataset.set));
		else if (b.dataset.del) delFile(files.find(f => f.id === +b.dataset.del));
		else if (b.id === 'snNew') openReview({ preset: { key: '', name: '', from: '', to: '', color: '#7A1F1F', kw: [], desc: '' } });
	});

	async function delFile(f) {
		if (!await M.confirmBox({ title: `حذف «${f.name}»؟`, html: '<p>يُحذف الملف وصفحته فقط، وتبقى مواده في أقسامها كما هي.</p>', ok: 'حذف الملف', danger: true })) return;
		try { await api({ path: '/tawhed/v1/seasons/delete', method: 'POST', data: { file: f.id } }); files = files.filter(x => x.id !== f.id); location.reload(); }
		catch (err) { M.toast((err && err.message) || 'تعذّر الحذف', true); }
	}

	// A month and a day (Hijri).
	const mdField = (id, label, v) => { const m = /^(\d+)-(\d+)$/.exec(v || '') || [0, 0, 0]; return `<div class="f"><span>${label}</span><div class="sn-md">
		<select data-md="${id}-d">${Array.from({ length: 30 }, (_, i) => `<option${+m[2] === i + 1 ? ' selected' : ''}>${i + 1}</option>`).join('')}</select>
		<select data-md="${id}-m">${MONTHS.map((n, i) => `<option value="${i + 1}"${+m[1] === i + 1 ? ' selected' : ''}>${esc(n)}</option>`).join('')}</select></div></div>`; };
	const mdRead = (box, id) => `${box.querySelector(`[data-md="${id}-m"]`).value}-${box.querySelector(`[data-md="${id}-d"]`).value}`;
	const fields = s => `<div class="sn-two"><label class="f">اسم الملف<input type="text" data-f="name" maxlength="80" value="${esc(s.name)}"></label>
		<label class="f">لونه<input type="color" data-f="color" value="${esc(s.color || '#7A1F1F')}"></label></div>
		<label class="f">وصف قصير<textarea data-f="desc" rows="2" maxlength="300">${esc(s.desc || '')}</textarea></label>
		<div class="sn-two">${mdField('from', 'يظهر في الرئيسية من', s.from)}${mdField('to', 'إلى', s.to)}</div>
		<label class="f">كلمات البحث (كلمة أو عبارة في كل سطر)<textarea data-f="kw" rows="4">${esc((s.kw || []).join('\n'))}</textarea>
		<small class="hint">الكلمة المكتوبة بـ«ال» لا تطابق إلا بها: «المحرم» لا تطابق «محرم» بمعنى الحرام.</small></label>`;
	const readFields = box => ({ name: box.querySelector('[data-f="name"]').value.trim(), color: box.querySelector('[data-f="color"]').value, desc: box.querySelector('[data-f="desc"]').value.trim(),
		from: mdRead(box, 'from'), to: mdRead(box, 'to'), kw: box.querySelector('[data-f="kw"]').value.split(/\n|,|،/).map(w => w.trim()).filter(Boolean) });

	function openSettings(f) {
		let cover = f.cover || '';
		const m = M.modal(`<h2><i class="ti ti-settings"></i> إعدادات «${esc(f.name)}»</h2><div class="sn-rev">
			${fields(f)}
			<div class="f"><span>صورة الغلاف</span><div class="tve-row"><span id="snCv"></span><button type="button" class="tve-btn" data-cv><i class="ti ti-photo"></i>اختيار</button><button type="button" class="tve-btn" data-cvx><i class="ti ti-x"></i>بلا صورة</button></div></div>
			<div class="f"><span>الظهور في الرئيسية</span><select data-f="show"><option value="auto">في موسمه فقط</option><option value="always">دائمًا</option><option value="hide">مخفي</option></select></div>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-device-floppy"></i>حفظ</button></div></div>`, { label: 'إعدادات الملف', wide: true });
		m.q('[data-f="show"]').value = f.show;
		const pc = () => { m.q('#snCv').innerHTML = cover ? `<img src="${esc(cover)}" alt="" style="height:44px;border-radius:8px">` : '<small class="hint">لون الملف وحده</small>'; };
		pc();
		m.q('[data-cv]').onclick = () => pickMedia({ title: 'صورة الغلاف', library: { type: 'image' } }, a => { cover = (a.sizes && a.sizes.large && a.sizes.large.url) || a.url; pc(); });
		m.q('[data-cvx]').onclick = () => { cover = ''; pc(); };
		m.q('[data-save]').onclick = async () => {
			const v = readFields(m.box);
			if (!v.name) { M.toast('اكتب اسم الملف', true); return; }
			try { const r = await api({ path: '/tawhed/v1/seasons/update', method: 'POST', data: Object.assign(v, { file: f.id, cover, show: m.q('[data-f="show"]').value }) }); files = files.map(x => x.id === f.id ? r : x); paint(); m.close(); M.toast('حُفظت الإعدادات'); }
			catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); }
		};
	}

	/* The review: a preset or a new file (made on approval), or a file's items (kept, taken out, added, picked). */
	function openReview({ preset, file }) {
		const making = !file;
		let rows = { in: [], suggested: [] }, keep = new Set(), out = new Set(), picks = new Set(file ? file.picks : []), q = '';
		const m = M.modal(`<h2><i class="ti ti-list-check"></i> ${making ? (preset.key ? `ملف «${esc(preset.name)}»` : 'ملف جديد') : `مواد «${esc(file.name)}»`}</h2><div class="sn-rev">
			${making ? fields(preset) + '<div class="tve-row"><button type="button" class="tve-btn" data-again><i class="ti ti-refresh"></i>ابحث بهذه الكلمات</button></div>' : ''}
			<div class="sn-tools"><input type="search" placeholder="تصفية القائمة…" data-q><button type="button" class="tve-btn" data-all>اختيار الكل</button><button type="button" class="tve-btn" data-none>إلغاء الكل</button></div>
			<div id="snBody"><p class="tve-loading">جارٍ البحث في المواد…</p></div>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إغلاق</button><button type="button" class="tve-btn pri" data-go><i class="ti ti-check"></i><span></span></button></div></div>`, { label: 'مراجعة المواد', wide: true });
		const body = m.q('#snBody'), go = m.q('[data-go]');
		const label = () => { go.querySelector('span').textContent = making ? `إنشاء الملف بالمواد المختارة (${keep.size})` : `حفظ (${[...keep].filter(id => !rows.in.some(r => r.id === id)).length} جديدة، ${out.size} تُزال)`; };
		const row = (r, inFile) => `<div class="sn-row" data-id="${r.id}">
			${inFile ? `<button type="button" class="star${picks.has(r.id) ? ' on' : ''}" data-pick title="ابدأ من هنا"><i class="ti ti-star${picks.has(r.id) ? '-filled' : ''}"></i></button>` : `<input type="checkbox" data-keep${keep.has(r.id) ? ' checked' : ''}>`}
			<span class="t"><a href="${esc(r.url)}" target="_blank" rel="noopener">${esc(r.title)}</a><small>${esc(r.secName)} · ${fmt(r.date)}${r.hits.length ? ' · ' + r.hits.map(h => `<mark>${esc(h)}</mark>`).join(' ') : ''}</small></span>
			${inFile ? `<button type="button" class="x" data-out title="إزالة من الملف"><i class="ti ti-${out.has(r.id) ? 'arrow-back-up' : 'x'}"></i></button>` : ''}</div>`;
		const match = r => !q || (r.title + ' ' + r.secName).includes(q);
		function draw() {
			const sug = rows.suggested.filter(match), inn = rows.in.filter(match);
			body.innerHTML = (making ? '' : `<h3>في الملف (${rows.in.length}) <small class="hint">النجمة: يظهر في «ابدأ من هنا» (حتى 12)</small></h3>
				<div class="sn-list">${inn.map(r => row(r, true)).join('') || '<p class="hint" style="padding:10px">لا مواد.</p>'}</div>`)
				+ `<h3>${making ? 'المواد التي وُجدت' : 'مقترحة جديدة'} (${rows.suggested.length}) <small class="hint">غير المختارة تُستبعد ولا تُقترح مرة أخرى</small></h3>
				<div class="sn-list">${sug.map(r => row(r, false)).join('') || '<p class="hint" style="padding:10px">لا مواد مقترحة.</p>'}</div>`;
			body.querySelectorAll('.sn-row').forEach(el => { const id = +el.dataset.id; if (out.has(id)) el.style.opacity = .45; });
			label();
		}
		body.addEventListener('change', e => { if (e.target.matches('[data-keep]')) { const id = +e.target.closest('.sn-row').dataset.id; e.target.checked ? keep.add(id) : keep.delete(id); label(); } });
		body.addEventListener('click', e => {
			const b = e.target.closest('button'); if (!b) return; const id = +b.closest('.sn-row').dataset.id;
			if (b.matches('[data-pick]')) { if (picks.has(id)) picks.delete(id); else if (picks.size < 12) picks.add(id); else M.toast('حتى 12 مادة', true); draw(); }
			if (b.matches('[data-out]')) { out.has(id) ? out.delete(id) : out.add(id); picks.delete(id); draw(); }
		});
		m.q('[data-q]').addEventListener('input', e => { q = e.target.value.trim(); draw(); });
		m.q('[data-all]').onclick = () => { rows.suggested.filter(match).forEach(r => keep.add(r.id)); draw(); };
		m.q('[data-none]').onclick = () => { rows.suggested.filter(match).forEach(r => keep.delete(r.id)); draw(); };
		async function load(kw) {
			body.innerHTML = '<p class="tve-loading">جارٍ البحث في المواد…</p>';
			const qs = file ? `file=${file.id}` : `season=${encodeURIComponent(preset.key || '')}` + (kw ? `&kw=${encodeURIComponent(kw.join('\n'))}` : '');
			try {
				rows = await api({ path: '/tawhed/v1/seasons/review?' + qs });
				keep = new Set(rows.suggested.map(r => r.id)); // all found are kept until unticked
				draw();
			} catch (err) { body.innerHTML = `<p class="tve-notice bad">${esc((err && err.message) || 'تعذّر البحث')}</p>`; }
		}
		if (making) m.q('[data-again]').onclick = () => { const v = readFields(m.box); if (!v.kw.length) { M.toast('اكتب كلمة واحدة على الأقل', true); return; } load(v.kw); };
		go.onclick = async () => {
			go.disabled = true;
			const notKept = rows.suggested.filter(r => !keep.has(r.id)).map(r => r.id);
			try {
				if (making) {
					const v = readFields(m.box);
					if (!v.name) { M.toast('اكتب اسم الملف', true); go.disabled = false; return; }
					if (!keep.size && !await M.confirmBox({ title: 'ملف بلا مواد؟', html: '<p>لم تختر أي مادة. يُنشأ الملف فارغًا، ولا يظهر في الرئيسية حتى تُضاف إليه مواد.</p>', ok: 'إنشاء' })) { go.disabled = false; return; }
					const r = await api({ path: '/tawhed/v1/seasons/create', method: 'POST', data: Object.assign(v, { season: preset.key, show: 'auto', items: [...keep], excluded: notKept }) });
					files.push(r); presets = presets.filter(p => p.key !== preset.key);
					M.toast(`أُنشئ «${r.name}» بـ${r.count} مادة`);
				} else {
					const add = [...keep].filter(id => !rows.in.some(r => r.id === id));
					const r = await api({ path: '/tawhed/v1/seasons/items', method: 'POST', data: { file: file.id, add, remove: [...out], exclude: notKept, picks: [...picks].filter(id => !out.has(id)) } });
					files = files.map(x => x.id === file.id ? r : x);
					M.toast('حُفظت مواد الملف');
				}
				paint(); m.close();
			} catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); go.disabled = false; }
		};
		if (making && !preset.key) { body.innerHTML = '<p class="hint">اكتب اسم الملف وكلماته، ثم «ابحث بهذه الكلمات».</p>'; label(); }
		else load();
	}
})();
