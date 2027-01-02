/* «السلاسل»: series cards (image, specialty, number of lessons), add / edit / delete, the specialties of المنصة العلمية
   (add, rename, order, remove when unused), and the lesson order of a series:
   every video and audio item of the series in one list, reordered by drag or arrows, saved as
   meta.tawhed_series_order = 1..n on the items whose position changed. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const total = s => Object.values(s.counts || {}).reduce((a, b) => a + b, 0);
	const secOf = type => D.sections.find(x => x.type === type) || { plural: '', ti: 'ti-file', type };
	const STATUS = { publish: 'منشور', draft: 'مسودة', pending: 'بانتظار المراجعة', future: 'مجدول', private: 'خاص' };
	const baseUrl = location.pathname + '?page=tawhed-series';

	let list = D.series.map(s => Object.assign({}, s, { counts: s.counts || {} })).sort((a, b) => a.name.localeCompare(b.name, 'ar'));
	let q = '', lessons = null, savedLessons = '', current = null;
	let topics = (D.topics || []).slice();

	const notice = (kind, text) => { const n = $('#tveNotice'); if (n) n.innerHTML = text ? `<div class="tve-notice ${kind}"><i class="ti ti-${kind === 'ok' ? 'circle-check' : 'alert-circle'}"></i>${text}</div>` : ''; };
	const lessonsWord = n => M.plural(n, 'درس واحد', 'درسان', 'دروس', 'درسًا');
	// The sheikhs, for a series' sheikh (a series takes its sheikh from its lessons: saving sets him on all of them).
	const SK = (D.sheikhs || []).slice().sort((a, b) => a.name.localeCompare(b.name, 'ar'));
	const skName = id => { const p = SK.find(x => x.id === id); return p ? (p.title ? p.title + ' ' : '') + p.name : ''; };

	/* ---------------- the cards */
	function showGrid() {
		current = null; lessons = null;
		history.replaceState(null, '', baseUrl);
		root.innerHTML = `
		<div class="tve-head">
			<h1><i class="ti ti-list-numbers"></i> ${esc((window.TAWHED_W || {}).series || 'المنصة العلمية')}</h1><span class="tve-status" id="srCount"></span>
			<div class="acts"><button class="tve-btn" id="srTopics"><i class="ti ti-bookmarks"></i>التخصصات</button><button class="tve-btn pri" id="srAdd"><i class="ti ti-plus"></i>إضافة سلسلة</button></div>
		</div>
		<div class="tvm-bar"><label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="srQ" placeholder="ابحث في السلاسل" aria-label="ابحث في السلاسل" value="${esc(q)}"></label></div>
		<div id="tveNotice"></div>
		<div class="tvl-grid" id="srGrid"></div>`;
		let t = 0;
		$('#srQ').addEventListener('input', e => { clearTimeout(t); t = setTimeout(() => { q = e.target.value.trim(); paintGrid(); }, 150); });
		$('#srAdd').addEventListener('click', () => edit(null));
		$('#srTopics').addEventListener('click', manageTopics);
		$('#srGrid').addEventListener('click', e => {
			const b = e.target.closest('[data-act]'); if (!b) return;
			const s = list.find(x => x.id === +b.dataset.id);
			if (b.dataset.act === 'edit') edit(s);
			else if (b.dataset.act === 'order') showOrder(s);
			else if (b.dataset.act === 'del') remove(s, b);
		});
		paintGrid();
	}
	function paintGrid() {
		const nq = M.norm(q);
		const shown = list.filter(s => !nq || M.norm(s.name + ' ' + s.topic).includes(nq));
		$('#srCount').textContent = list.length ? M.plural(list.length, 'سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة') : '';
		$('#srGrid').innerHTML = shown.length ? shown.map(s => {
			const n = total(s);
			const parts = D.sections.filter(x => s.counts[x.type]).map(x => `<span><i class="ti ${esc(x.ti)}"></i>${esc(x.plural)} ${s.counts[x.type]}</span>`).join('');
			return `<article class="tvl-card">
				<button type="button" class="tvl-th tvm-th" data-act="edit" data-id="${s.id}" style="${(s.thumb || s.image) ? `background-image:url('${esc(s.thumb || s.image)}')` : ''}" aria-label="تعديل ${esc(s.name)}">
					${(s.thumb || s.image) ? '' : '<i class="ti ti-list-numbers"></i>'}<span class="tvl-dur">${n ? lessonsWord(n) : 'فارغة'}</span>
				</button>
				<div class="tvl-b">
					<button type="button" class="tvl-t tvm-link" data-act="edit" data-id="${s.id}">${esc(s.name)}</button>
					<div class="tvl-cats">${s.topic ? `<span>${esc(s.topic)}</span>` : '<span class="hint">بلا تخصص (تظهر في «أخرى»)</span>'}</div>
					${s.sheikh ? `<div class="tvl-ser"><i class="ti ti-user"></i> ${esc(skName(s.sheikh))}${s.sheikhs > 1 ? ' <span class="hint">(وغيره في بعض الدروس)</span>' : ''}</div>` : ''}
					${parts ? `<div class="tvl-ser tvm-parts">${parts}</div>` : '<div class="tvl-ser">لا دروس بعد، فلا تظهر في الموقع</div>'}
					<div class="tvl-acts">
						<button type="button" class="tve-btn" data-act="edit" data-id="${s.id}"><i class="ti ti-pencil"></i>تعديل</button>
						${n ? `<button type="button" class="tve-btn" data-act="order" data-id="${s.id}"><i class="ti ti-arrows-sort"></i>ترتيب الدروس</button>` : ''}
						<button type="button" class="tve-btn tvl-del" data-act="del" data-id="${s.id}" aria-label="حذف ${esc(s.name)}"><i class="ti ti-trash"></i></button>
					</div>
				</div>
			</article>`;
		}).join('') : `<div class="tvl-empty">${q ? 'لا نتائج لهذا البحث.' : 'لا سلاسل بعد. أضف أول سلسلة.'}</div>`;
	}

	/* ---------------- add / edit */
	function edit(s) {
		const isNew = !s;
		const st = s ? { name: s.name, topic: s.topic, image: s.image, description: s.description, sheikh: s.sheikh || 0 } : { name: '', topic: '', image: '', description: '', sheikh: 0 };
		const hasLessons = !isNew && total(s) > 0;
		const m = M.modal(`
			<h2>${isNew ? 'إضافة سلسلة' : 'تعديل السلسلة'}</h2>
			<label class="f">اسم السلسلة<input type="text" data-k="name" value="${esc(st.name)}" autocomplete="off"></label>
			<label class="f">التخصص في ${esc((window.TAWHED_W || {}).series || 'المنصة العلمية')}<select data-k="topic"><option value="">بدون تخصص (تظهر في «أخرى»)</option>${topics.concat(st.topic && !topics.includes(st.topic) ? [st.topic] : []).map(t => `<option${t === st.topic ? ' selected' : ''}>${esc(t)}</option>`).join('')}</select>
				<small class="hint">تُدار قائمة التخصصات وترتيبها من زر «التخصصات».</small></label>
			${hasLessons ? `<label class="f">الشيخ<select data-k="sheikh">${st.sheikh ? '' : '<option value="0">بلا شيخ</option>'}${SK.map(p => `<option value="${p.id}"${p.id === st.sheikh ? ' selected' : ''}>${esc((p.title ? p.title + ' ' : '') + p.name)}</option>`).join('')}</select>
				<small class="hint">يُكتب على كل دروس السلسلة، صوتًا ومرئيًا (${lessonsWord(total(s))})${s.sheikhs > 1 ? '، وفي بعضها الآن شيخ آخر' : ''}.</small></label>` : ''}
			<div class="f"><span>صورة السلسلة</span><div class="tve-img tvm-img" data-img>اختر صورة السلسلة المصممة</div>
				<div class="tve-row"><button type="button" class="tve-btn" data-photo><i class="ti ti-photo"></i>اختيار صورة</button><button type="button" class="tve-btn" data-nophoto><i class="ti ti-x"></i>إزالة الصورة</button></div>
				<small class="hint">بلا صورة: تأخذ صورة الشيخ المعتادة في قسمها، صورة صوتياته للسلسلة الصوتية، وصورة مرئياته للمرئية. فإن لم تكن له صورة معتادة فصورة أول درس.</small></div>
			<label class="f">نبذة عن السلسلة (اختياري)<textarea data-k="description" rows="3">${esc(st.description)}</textarea></label>
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>${isNew ? 'إضافة' : 'حفظ'}</button></div>`,
			{ label: isNew ? 'إضافة سلسلة' : 'تعديل السلسلة', wide: true });
		const mq = m.q;
		const paintImg = () => { const el = mq('[data-img]'); el.classList.toggle('has', !!st.image); el.style.backgroundImage = st.image ? `url('${st.image.replace(/'/g, '%27')}')` : ''; mq('[data-nophoto]').hidden = !st.image; };
		paintImg();
		mq('[data-k="name"]').focus();
		mq('[data-photo]').addEventListener('click', () => pickMedia({ title: 'صورة السلسلة', library: { type: 'image' } }, a => { st.image = (a.sizes && (a.sizes.medium_large || a.sizes.large) || a).url; paintImg(); }));
		mq('[data-nophoto]').addEventListener('click', () => { st.image = ''; paintImg(); });
		mq('[data-save]').addEventListener('click', async () => {
			st.name = mq('[data-k="name"]').value.trim(); st.topic = mq('[data-k="topic"]').value.trim(); st.description = mq('[data-k="description"]').value.trim();
			if (!st.name) { mq('[data-err]').textContent = 'اكتب اسم السلسلة'; mq('[data-k="name"]').focus(); return; }
			const btn = mq('[data-save]'); btn.disabled = true; mq('[data-err]').textContent = '';
			try {
				const t = await api({ path: '/wp/v2/tawhed_series' + (isNew ? '' : '/' + s.id) + '?_fields=id,name,link,description', method: 'POST',
					data: { name: st.name, description: st.description, meta: { tawhed_topic: st.topic, tawhed_image: st.image } } });
				// A new sheikh: set on every lesson of the series (inc/admin/manage.php, /series/<id>/sheikh).
				const sk = hasLessons ? +mq('[data-k="sheikh"]').value : 0;
				if (sk && (sk !== (s.sheikh || 0) || s.sheikhs > 1)) {
					await api({ path: `/tawhed/v1/series/${s.id}/sheikh`, method: 'POST', data: { sheikh: sk } });
					Object.assign(s, { sheikh: sk, sheikhs: 1 });
				}
				if (isNew) { s = { id: t.id, counts: {}, link: t.link }; list.push(s); }
				Object.assign(s, { name: t.name || st.name, topic: st.topic, image: st.image, description: t.description ?? st.description });
				list.sort((a, b) => a.name.localeCompare(b.name, 'ar'));
				m.close(); paintGrid(); M.toast(isNew ? 'أُضيفت السلسلة' : 'حُفظت السلسلة');
			} catch (err) {
				btn.disabled = false;
				mq('[data-err]').textContent = err.code === 'term_exists' ? 'توجد سلسلة بهذا الاسم.' : 'تعذّر الحفظ: ' + (err.message || '');
			}
		});
	}

	/* ---------------- specialties of المنصة العلمية */
	function manageTopics() {
		// Each row keeps the name it was saved with (`was`), so a rename is applied to the series that carry it.
		let rows = topics.map(t => ({ name: t, was: t }));
		const used = t => list.filter(s => s.topic === t).length;
		const m = M.modal(`
			<h2>تخصصات ${esc((window.TAWHED_W || {}).series || 'المنصة العلمية')}</h2>
			<p class="hint">كل سلسلة تظهر في ${window.TAWHED_W && TAWHED_W.one ? 'صفحة السلاسل' : 'المنصة العلمية'} تحت تخصصها، بهذا الترتيب. رتّب بالسحب أو بالأسهم، وعدّل الاسم في مكانه. لا يُحذف تخصص فيه سلاسل.</p>
			<ol class="tvm-lessons" data-list></ol>
			<div class="tve-row"><input type="text" data-new placeholder="تخصص جديد، مثل: فقه" aria-label="تخصص جديد"><button type="button" class="tve-btn" data-add><i class="ti ti-plus"></i>إضافة</button></div>
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>حفظ</button></div>`,
			{ label: 'تخصصات ' + ((window.TAWHED_W || {}).series || 'المنصة العلمية') });
		const mq = m.q, ol = mq('[data-list]');
		const paint = () => {
			ol.innerHTML = rows.length ? rows.map((r, k) => { const n = r.was ? used(r.was) : 0;
				return `<li class="tvm-lesson" data-sort="${k}">
					<button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button>
					<span class="tvm-num">${k + 1}</span>
					<span class="tvm-lt"><input type="text" value="${esc(r.name)}" data-name="${k}" aria-label="اسم التخصص"><small>${n ? M.plural(n, 'سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة') : 'لا سلاسل فيه بعد'}</small></span>
					<span class="tvm-arrows"><button type="button" class="tvm-ib" data-mv="-1" data-k="${k}" aria-label="تقديم" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-k="${k}" aria-label="تأخير" ${k === rows.length - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>
					<button type="button" class="tvm-ib tvl-del" data-rm="${k}" aria-label="حذف التخصص" title="${n ? 'فيه سلاسل: انقلها أولًا' : 'حذف'}" ${n ? 'disabled' : ''}><i class="ti ti-trash"></i></button>
				</li>`; }).join('') : '<li class="tvm-lesson-wait">لا تخصصات. أضف أول تخصص.</li>';
		};
		paint();
		M.sortable(ol, { onEnd: ids => { rows = ids.map(i => rows[+i]); paint(); } });
		ol.addEventListener('input', e => { const k = e.target.dataset.name; if (k != null) rows[+k].name = e.target.value; });
		ol.addEventListener('click', e => {
			const mv = e.target.closest('[data-mv]');
			if (mv) { const k = +mv.dataset.k, to = k + +mv.dataset.mv; if (to >= 0 && to < rows.length) { rows = M.move(rows, k, to); paint(); } return; }
			const rm = e.target.closest('[data-rm]'); if (rm && !rm.disabled) { rows.splice(+rm.dataset.rm, 1); paint(); }
		});
		const add = () => {
			const v = mq('[data-new]').value.trim(); if (!v) return;
			if (rows.some(r => M.norm(r.name) === M.norm(v))) { mq('[data-err]').textContent = 'هذا التخصص موجود.'; return; }
			rows.push({ name: v, was: '' }); mq('[data-new]').value = ''; mq('[data-err]').textContent = ''; paint();
		};
		mq('[data-add]').addEventListener('click', add);
		mq('[data-new]').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); add(); } });
		mq('[data-save]').addEventListener('click', async () => {
			const names = rows.map(r => r.name.trim());
			if (names.some(n => !n)) { mq('[data-err]').textContent = 'اكتب اسم كل تخصص، أو احذف الفارغ.'; return; }
			if (names.includes('أخرى')) { mq('[data-err]').textContent = '«أخرى» محجوز للسلاسل التي بلا تخصص.'; return; }
			if (new Set(names.map(M.norm)).size !== names.length) { mq('[data-err]').textContent = 'في القائمة تخصص مكرر.'; return; }
			const renames = {};
			rows.forEach(r => { if (r.was && r.was !== r.name.trim()) renames[r.was] = r.name.trim(); });
			const btn = mq('[data-save]'); btn.disabled = true; mq('[data-err]').textContent = '';
			try {
				const res = await api({ path: '/tawhed/v1/settings/topics', method: 'POST', data: { topics: names, renames } });
				topics = res.topics;
				list.forEach(s => { if (renames[s.topic]) s.topic = renames[s.topic]; });
				m.close(); paintGrid(); M.toast('حُفظت التخصصات');
			} catch (err) { btn.disabled = false; mq('[data-err]').textContent = 'تعذّر الحفظ: ' + (err.message || ''); }
		});
		mq('[data-new]').focus();
	}

	async function remove(s, btn) {
		const n = total(s);
		const ok = await M.confirmBox({ title: `حذف سلسلة «${s.name}»؟`, ok: 'حذف نهائيًا', danger: true,
			html: n ? `<p><b>${lessonsWord(n)}</b> ستخرج من هذه السلسلة. الدروس نفسها لا تُحذف، وتبقى في أقسامها.</p><p class="hint">لا يمكن التراجع عن الحذف.</p>` : '<p>السلسلة فارغة. لا يمكن التراجع عن الحذف.</p>' });
		if (!ok) return;
		btn.disabled = true;
		try {
			await api({ path: `/wp/v2/tawhed_series/${s.id}?force=true&_fields=deleted`, method: 'DELETE' });
			list = list.filter(x => x !== s); paintGrid(); M.toast('حُذفت السلسلة');
		} catch (err) { btn.disabled = false; notice('bad', 'تعذّر الحذف: ' + esc(err.message || '')); }
	}

	/* ---------------- lesson order */
	async function fetchAll(type, id) {
		const out = [];
		for (let page = 1; ; page++) {
			const r = await api({ path: `/wp/v2/${type}?tawhed_series=${id}&per_page=100&page=${page}&status=publish,draft,pending,future,private&context=edit&_fields=id,date,title,type,status,meta.tawhed_series_order,tawhed_thumb`, parse: false });
			out.push(...await r.json());
			if (page >= (+r.headers.get('X-WP-TotalPages') || 1)) break;
		}
		return out;
	}
	async function showOrder(s) {
		current = s;
		history.replaceState(null, '', baseUrl + '&order=' + s.id);
		root.innerHTML = `
		<div class="tve-head">
			<h1><i class="ti ti-arrows-sort"></i> ترتيب دروس: ${esc(s.name)}</h1><span class="tve-status" id="loCount"></span>
			<div class="acts"><button class="tve-btn" id="loBack"><i class="ti ti-arrow-right"></i>كل السلاسل</button>
			<button class="tve-btn pri" id="loSave" disabled><i class="ti ti-device-floppy"></i>حفظ الترتيب</button></div>
		</div>
		<p class="hint tvm-lead">الدروس المرئية والصوتية معًا بترتيب السلسلة كما تظهر في الموقع. اسحب الدرس من المقبض <i class="ti ti-grip-vertical"></i> أو استعمل الأسهم، ثم احفظ.</p>
		<div id="tveNotice"></div>
		<ol class="tvm-lessons" id="loList"><li class="tvm-lesson-wait">جارٍ تحميل الدروس…</li></ol>`;
		$('#loBack').addEventListener('click', async () => {
			if (dirty() && !await M.confirmBox({ title: 'الخروج دون حفظ؟', html: '<p>تغيّر ترتيب الدروس ولم يُحفظ.</p>', ok: 'خروج دون حفظ', danger: true })) return;
			showGrid();
		});
		$('#loSave').addEventListener('click', saveLessons);
		lessonListEvents();
		try {
			const parts = await Promise.all(D.sections.map(x => fetchAll(x.type, s.id)));
			if (current !== s) return;
			lessons = parts.flat().map(x => ({ id: x.id, type: x.type, title: (x.title && (x.title.raw || x.title.rendered)) || '(بلا عنوان)', status: x.status, thumb: x.tawhed_thumb || '', order: +(x.meta && x.meta.tawhed_series_order) || 0, date: x.date || '' }));
			// The order the site shows (inc/front/data.php): by number when at least 4 lessons in 5 have one, else by date.
			const byNum = lessons.filter(l => l.order).length * 5 >= lessons.length * 4;
			lessons.sort((a, b) => (byNum ? (a.order || 1e6) - (b.order || 1e6) : 0) || a.date.localeCompare(b.date) || a.id - b.id);
			savedLessons = key();
			paintLessons();
		} catch (err) {
			$('#loList').innerHTML = `<li class="tvm-lesson-wait">تعذّر تحميل الدروس: ${esc(err.message || '')}</li>`;
		}
	}
	const key = () => lessons ? lessons.map(l => l.type + l.id).join() : '';
	const dirty = () => !!lessons && (key() !== savedLessons || lessons.some((l, k) => l.order !== k + 1));
	function paintLessons() {
		$('#loCount').textContent = lessonsWord(lessons.length);
		$('#loSave').disabled = !dirty();
		$('#loList').innerHTML = lessons.length ? lessons.map((l, k) => {
			const sec = secOf(l.type);
			return `<li class="tvm-lesson" data-sort="${l.type}:${l.id}">
				<button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button>
				<span class="tvm-num">${k + 1}</span>
				<span class="tvm-lth" style="${l.thumb ? `background-image:url('${esc(l.thumb)}')` : ''}">${l.thumb ? '' : `<i class="ti ${esc(sec.ti)}"></i>`}</span>
				<span class="tvm-lt"><b>${esc(l.title)}</b><small><i class="ti ${esc(sec.ti)}"></i>${esc(sec.plural)}${l.status !== 'publish' ? ` · <em class="tvm-st">${STATUS[l.status] || esc(l.status)}</em>` : ''}${l.order && l.order !== k + 1 ? ` · كان ${l.order}` : ''}</small></span>
				<span class="tvm-arrows">${sec.editor ? `<a class="tvm-ib" href="${esc(sec.editor + '&post=' + l.id)}" target="_blank" rel="noopener" title="تعديل الدرس (في تبويب جديد)" aria-label="تعديل الدرس"><i class="ti ti-pencil"></i></a>` : ''}<button type="button" class="tvm-ib" data-out="${k}" title="إخراج من السلسلة" aria-label="إخراج من السلسلة"><i class="ti ti-unlink"></i></button><button type="button" class="tvm-ib" data-mv="-1" data-k="${k}" aria-label="تقديم الدرس" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-k="${k}" aria-label="تأخير الدرس" ${k === lessons.length - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>
			</li>`;
		}).join('') : '<li class="tvm-lesson-wait">لا دروس في هذه السلسلة بعد. اختر السلسلة من محرر المرئي أو الصوتي.</li>';
	}
	function lessonListEvents() {
		const ol = $('#loList');
		M.sortable(ol, { onEnd: ids => { lessons = ids.map(i => lessons.find(l => l.type + ':' + l.id === i)); paintLessons(); } });
		ol.addEventListener('click', async e => {
			// «إخراج من السلسلة» (owner, 13 Dec 2026): the lesson leaves this series only; it stays in its section.
			const o = e.target.closest('[data-out]');
			if (o) {
				const l = lessons[+o.dataset.out];
				if (!await M.confirmBox({ title: 'إخراج الدرس من السلسلة؟', html: `<p>«${esc(l.title)}» يخرج من «${esc(current.name)}»، ويبقى في قسمه.</p>`, ok: 'إخراج', danger: true })) return;
				o.disabled = true;
				try {
					await api({ path: `/wp/v2/${l.type}/${l.id}`, method: 'POST', data: { tawhed_series: [], meta: { tawhed_series_order: 0 } } });
					const clean = savedLessons === key();
					lessons = lessons.filter(x => x !== l);
					savedLessons = clean ? key() : savedLessons.split(',').filter(x => x !== l.type + l.id).join();
					current.count = Math.max(0, (current.count || 1) - 1); if (current.counts && current.counts[l.type]) current.counts[l.type]--; paintLessons(); M.toast('خرج الدرس من السلسلة');
				} catch (err) { o.disabled = false; M.toast('تعذّر: ' + (err.message || '')); }
				return;
			}
			const b = e.target.closest('[data-mv]'); if (!b) return;
			const k = +b.dataset.k, to = k + +b.dataset.mv;
			if (to < 0 || to >= lessons.length) return;
			lessons = M.move(lessons, k, to); paintLessons();
			ol.querySelector(`[data-mv="${b.dataset.mv}"][data-k="${to}"]`)?.focus();
		});
	}
	async function saveLessons() {
		const jobs = [], sent = key(); // a lesson dragged while this is being saved is still to save
		lessons.forEach((l, k) => {
			if (l.order !== k + 1) jobs.push(() => api({ path: `/wp/v2/${l.type}/${l.id}?_fields=id`, method: 'POST', data: { meta: { tawhed_series_order: k + 1 } } }).then(() => { l.order = k + 1; }));
		});
		const btn = $('#loSave'); btn.disabled = true;
		const r = await M.runLimited(jobs, 4, (n, t) => { btn.innerHTML = `<i class="ti ti-loader"></i>${n} / ${t}`; });
		btn.innerHTML = '<i class="ti ti-device-floppy"></i>حفظ الترتيب';
		if (r.failed) notice('bad', `تعذّر حفظ ترتيب ${lessonsWord(r.failed)}. أعد المحاولة.`);
		else { savedLessons = sent; notice('', ''); M.toast('حُفظ ترتيب الدروس'); }
		paintLessons();
	}
	window.addEventListener('beforeunload', e => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });

	showGrid();
	const startOrder = D.order && list.find(x => x.id === D.order);
	const startEdit = D.editId && list.find(x => x.id === D.editId);
	if (startOrder) showOrder(startOrder);
	else if (startEdit) edit(startEdit);
})();
