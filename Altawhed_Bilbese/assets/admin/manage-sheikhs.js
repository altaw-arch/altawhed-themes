/* «الدعاة»: sheikh cards (photo, name in the agreed format, items per section), search, add / edit, order of the
   الدعاة page (drag, arrows or a number), delete with the number of items that lose the name. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, sheikhHTML, initials, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const total = s => Object.values(s.counts || {}).reduce((a, b) => a + b, 0);
	// The title before a name: 'sheikh' (الشيخ/), 'dr' (د/) or 'none' (no title, e.g. «منوعات»).
	const titleOf = k => k === 'dr' || k === true ? 'د/' : k === 'none' ? '' : 'الشيخ/';
	const byOrder = (a, b) => (a.order || 1e6) - (b.order || 1e6) || a.name.localeCompare(b.name, 'ar');

	let list = D.sheikhs.map(s => Object.assign({}, s, { counts: s.counts || {} })).sort(byOrder);
	let saved = list.map(s => s.id), q = '';

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-users"></i> الدعاة</h1><span class="tve-status" id="skCount"></span>
		<div class="acts"><button class="tve-btn pri" id="skAdd"><i class="ti ti-plus"></i>إضافة داعية</button></div>
	</div>
	<div class="tvm-bar">
		<label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="skQ" placeholder="ابحث عن اسم" aria-label="ابحث عن اسم"></label>
		<p class="hint" id="skHint">رتّب صفحة الدعاة بسحب البطاقة من المقبض <i class="ti ti-grip-vertical"></i> أو بالأسهم.</p>
	</div>
	<div id="skOrder" class="tvm-savebar" hidden><i class="ti ti-arrows-sort"></i><span>تغيّر ترتيب الدعاة ولم يُحفظ بعد.</span>
		<button class="tve-btn pri" id="skSaveOrder"><i class="ti ti-device-floppy"></i>حفظ الترتيب</button><button class="tve-btn" id="skUndo"><i class="ti ti-arrow-back-up"></i>تراجع</button></div>
	<div id="tveNotice"></div>
	<div class="tvm-grid" id="skGrid"></div>`;

	function chips(s) {
		const c = D.sections.filter(x => s.counts[x.type]).map(x => `<span class="tve-chip tvm-cnt"><i class="ti ${esc(x.ti)}"></i>${esc(x.plural)} <b>${s.counts[x.type]}</b></span>`);
		return c.length ? c.join('') : '<span class="tvm-none">لا مواد بعد، فلا يظهر في الموقع</span>';
	}
	function avatar(s, cls = 'tvm-av') {
		return s.photo ? `<span class="${cls}"><img src="${esc(s.photo)}" alt="" loading="lazy"></span>` : `<span class="${cls} empty">${esc(initials(s.name))}</span>`;
	}
	function paint() {
		const nq = M.norm(q);
		const shown = list.filter(s => !nq || M.norm(s.name).includes(nq));
		$('#skCount').textContent = list.length ? M.plural(list.length, 'داعية واحد', 'داعيتان', 'دعاة', 'داعية') : '';
		$('#skHint').hidden = !!q;
		root.classList.toggle('tvm-searching', !!q);
		$('#skGrid').innerHTML = shown.length ? shown.map(s => {
			const k = list.indexOf(s);
			return `<article class="tvm-card tvm-sk" data-sort="${s.id}">
				<div class="tvm-sk-top">
					<button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب" title="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button>
					<span class="tvm-num" title="الترتيب في صفحة الدعاة">${k + 1}</span>
					<span class="tvm-arrows"><button type="button" class="tvm-ib" data-mv="-1" data-id="${s.id}" aria-label="تقديم" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-id="${s.id}" aria-label="تأخير" ${k === list.length - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>
				</div>
				<div class="tvm-sk-who">${avatar(s)}<div class="tvm-sk-name">${sheikhHTML(s)}${s.reciter ? '<span class="tve-chip tvm-cnt" title="يظهر في التلاوات فقط"><i class="ti ti-book"></i>قارئ فقط</span>' : ''}</div></div>
				<div class="tvm-chips">${chips(s)}</div>
				<div class="tvl-acts">
					<button type="button" class="tve-btn" data-edit="${s.id}"><i class="ti ti-pencil"></i>تعديل</button>
					${total(s) ? `<a class="tve-btn" href="${esc(s.link)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض</a>` : ''}
					<button type="button" class="tve-btn tvl-del" data-del="${s.id}" aria-label="حذف ${esc(s.name)}"><i class="ti ti-trash"></i></button>
				</div>
			</article>`;
		}).join('') : `<div class="tvl-empty">${q ? 'لا نتائج لهذا البحث.' : 'لا دعاة بعد. أضف أول داعية.'}</div>`;
		const dirty = list.map(s => s.id).join() !== saved.join();
		$('#skOrder').hidden = !dirty;
	}
	const notice = (kind, text) => { $('#tveNotice').innerHTML = text ? `<div class="tve-notice ${kind}"><i class="ti ti-${kind === 'ok' ? 'circle-check' : 'alert-circle'}"></i>${text}</div>` : ''; };

	let qt = 0;
	$('#skQ').addEventListener('input', e => { clearTimeout(qt); qt = setTimeout(() => { q = e.target.value.trim(); paint(); }, 150); });

	// Order: drag, arrows, then one save that writes only what changed.
	M.sortable($('#skGrid'), { onEnd: ids => { if (q) return; list = ids.map(id => list.find(s => s.id === +id)); paint(); } });
	$('#skGrid').addEventListener('click', async e => {
		const mv = e.target.closest('[data-mv]');
		if (mv) {
			const k = list.findIndex(s => s.id === +mv.dataset.id), to = k + +mv.dataset.mv;
			if (to < 0 || to >= list.length) return;
			list = M.move(list, k, to); paint();
			root.querySelector(`[data-mv="${mv.dataset.mv}"][data-id="${mv.dataset.id}"]`)?.focus();
			return;
		}
		const ed = e.target.closest('[data-edit]'); if (ed) return edit(list.find(s => s.id === +ed.dataset.edit));
		const del = e.target.closest('[data-del]'); if (del) remove(list.find(s => s.id === +del.dataset.del), del);
	});
	async function saveOrder() {
		const jobs = [], sent = list.map(s => s.id);
		list.forEach((s, k) => {
			if (s.order !== k + 1) jobs.push(() => api({ path: `/wp/v2/tawhed_sheikh/${s.id}?_fields=id`, method: 'POST', data: { meta: { tawhed_order: k + 1 } } }).then(() => { s.order = k + 1; }));
		});
		if (!jobs.length) { saved = list.map(s => s.id); paint(); return true; }
		const btn = $('#skSaveOrder'); btn.disabled = true;
		const r = await M.runLimited(jobs, 4, (n, t) => { btn.innerHTML = `<i class="ti ti-loader"></i>${n} / ${t}`; });
		btn.disabled = false; btn.innerHTML = '<i class="ti ti-device-floppy"></i>حفظ الترتيب';
		if (r.failed) { notice('bad', `تعذّر حفظ ترتيب ${r.failed} من الدعاة. أعد المحاولة.`); return false; }
		saved = sent; notice('', ''); paint(); M.toast('حُفظ ترتيب صفحة الدعاة');
		return true;
	}
	$('#skSaveOrder').addEventListener('click', saveOrder);
	$('#skUndo').addEventListener('click', () => { list = saved.map(id => list.find(s => s.id === id)).filter(Boolean); paint(); });

	// Add / edit.
	function edit(s) {
		const isNew = !s;
		const st = s ? { name: s.name, kind: s.kind || (s.dr ? 'dr' : 'sheikh'), late: s.late, photo: s.photo, reciter: !!s.reciter } : { name: '', kind: 'sheikh', late: false, photo: '', reciter: false };
		const pos = isNew ? list.length + 1 : list.indexOf(s) + 1;
		const m = M.modal(`
			<h2>${isNew ? 'إضافة داعية' : 'تعديل بيانات الداعية'}</h2>
			<div class="tvm-preview" aria-live="polite"></div>
			<label class="f">الاسم (بدون «الشيخ» أو «د/»)<input type="text" data-k="name" value="${esc(st.name)}" autocomplete="off"></label>
			<div class="f"><span>اللقب</span><div class="tvm-seg" data-k="title"><button type="button" data-v="sheikh">الشيخ/</button><button type="button" data-v="dr">د/ (دكتور)</button><button type="button" data-v="none">بلا لقب</button></div></div>
			<label class="tve-toggle"><input type="checkbox" data-k="late" ${st.late ? 'checked' : ''}> يُكتب بعد اسمه (رحمه الله)</label>
			<label class="tve-toggle"><input type="checkbox" data-k="reciter" ${st.reciter ? 'checked' : ''}> قارئ فقط: يظهر في التلاوات بصورته، ولا يظهر في صفحة الدعاة</label>
			<div class="f"><span>الصورة</span><div class="tve-row"><button type="button" class="tve-btn" data-photo><i class="ti ti-photo"></i>اختيار صورة</button><button type="button" class="tve-btn" data-nophoto><i class="ti ti-x"></i>بدون صورة</button></div></div>
			<label class="f">الترتيب في صفحة الدعاة (من 1 إلى ${list.length + (isNew ? 1 : 0)})<input type="number" data-k="order" min="1" max="${list.length + (isNew ? 1 : 0)}" value="${pos}"></label>
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>${isNew ? 'إضافة' : 'حفظ'}</button></div>`,
			{ label: isNew ? 'إضافة داعية' : 'تعديل بيانات الداعية' });
		const { q: mq } = m;
		const preview = () => {
			mq('.tvm-preview').innerHTML = `${avatar({ name: st.name, photo: st.photo }, 'tvm-av big')}<div class="tvm-sk-name">${st.name.trim() ? sheikhHTML({ title: titleOf(st.kind), name: st.name.trim(), late: st.late }) : '<span class="hint">اكتب الاسم ليظهر هنا كما سيظهر في الموقع</span>'}</div>`;
			mq('[data-k="title"]').querySelectorAll('button').forEach(b => { b.classList.toggle('on', b.dataset.v === st.kind); b.setAttribute('aria-pressed', b.dataset.v === st.kind); });
			mq('[data-nophoto]').hidden = !st.photo;
		};
		preview();
		mq('[data-k="name"]').focus();
		mq('[data-k="name"]').addEventListener('input', e => { st.name = e.target.value.replace(/^\s*(الشيخ|الدكتور|د)\s*[\/.]?\s+/, ''); preview(); });
		mq('[data-k="title"]').addEventListener('click', e => { const b = e.target.closest('button'); if (b) { st.kind = b.dataset.v; preview(); } });
		mq('[data-k="late"]').addEventListener('change', e => { st.late = e.target.checked; preview(); });
		mq('[data-k="reciter"]').addEventListener('change', e => { st.reciter = e.target.checked; });
		mq('[data-photo]').addEventListener('click', () => pickMedia({ title: 'صورة الداعية', library: { type: 'image' } }, a => { st.photo = (a.sizes && (a.sizes.medium || a.sizes.thumbnail) || a).url; preview(); }));
		mq('[data-nophoto]').addEventListener('click', () => { st.photo = ''; preview(); });
		mq('[data-k="name"]').addEventListener('keydown', e => { if (e.key === 'Enter') mq('[data-save]').click(); });
		mq('[data-save]').addEventListener('click', async () => {
			const name = st.name.trim();
			if (!name) { mq('[data-err]').textContent = 'اكتب الاسم'; mq('[data-k="name"]').focus(); return; }
			const dup = list.find(x => x !== s && M.norm(x.name) === M.norm(name));
			if (dup) { mq('[data-err]').textContent = 'هذا الاسم موجود بالفعل.'; return; }
			const btn = mq('[data-save]'); btn.disabled = true; mq('[data-err]').textContent = '';
			const orderWasClean = saved.join() === list.map(x => x.id).join();
			try {
				const t = await api({ path: '/wp/v2/tawhed_sheikh' + (isNew ? '' : '/' + s.id) + '?_fields=id,name,link', method: 'POST',
					data: { name, meta: { tawhed_title: st.kind, tawhed_late: st.late, tawhed_photo: st.photo, tawhed_reciter: st.reciter } } });
				let item = s;
				if (isNew) { item = { id: t.id, counts: {}, order: 0, link: t.link || '' }; list.push(item); saved.push(item.id); }
				Object.assign(item, { name: t.name || name, dr: st.kind === 'dr', kind: st.kind, title: titleOf(st.kind), late: st.late, photo: st.photo, reciter: st.reciter });
				// Position: move it, then save the positions that changed.
				const want = Math.max(1, Math.min(list.length, parseInt(mq('[data-k="order"]').value, 10) || list.length)) - 1;
				const from = list.indexOf(item);
				if (want !== from || isNew) list = M.move(list, from, want);
				m.close(); paint();
				if (orderWasClean) await saveOrder(); // otherwise the editor still has an unsaved drag to save or undo
				M.toast(isNew ? 'أُضيف الداعية' : 'حُفظت بيانات الداعية');
			} catch (err) {
				btn.disabled = false;
				mq('[data-err]').textContent = err.code === 'term_exists' ? 'هذا الاسم موجود بالفعل.' : 'تعذّر الحفظ: ' + (err.message || '');
			}
		});
	}
	$('#skAdd').addEventListener('click', () => edit(null));

	async function remove(s, btn) {
		const n = total(s);
		const lose = n ? `<p><b>${M.items(n)}</b> ستفقد هذا الاسم:</p><div class="tvm-chips">${chips(s)}</div><p class="hint">المواد نفسها لا تُحذف، لكن يُزال منها اسم الداعية. لا يمكن التراجع عن الحذف.</p>`
			: '<p>لا توجد مواد باسمه. لا يمكن التراجع عن الحذف.</p>';
		const ok = await M.confirmBox({ title: 'حذف ' + A.sheikhText(s) + '؟', html: `<div class="tvm-sk-who">${avatar(s)}<div class="tvm-sk-name">${sheikhHTML(s)}</div></div>${lose}`, ok: 'حذف نهائيًا', danger: true });
		if (!ok) return;
		btn.disabled = true;
		try {
			await api({ path: `/wp/v2/tawhed_sheikh/${s.id}?force=true&_fields=deleted`, method: 'DELETE' });
			list = list.filter(x => x !== s); saved = saved.filter(id => id !== s.id);
			paint(); M.toast('حُذف الداعية');
		} catch (err) { btn.disabled = false; notice('bad', 'تعذّر الحذف: ' + esc(err.message || '')); }
	}

	window.addEventListener('beforeunload', e => { if (list.map(s => s.id).join() !== saved.join()) { e.preventDefault(); e.returnValue = ''; } });
	paint();
	if (D.editId) { const s = list.find(x => x.id === D.editId); s && edit(s); }
})();
