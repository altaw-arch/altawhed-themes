/* «المسلسلات»: series cards (picture, section, number of episodes), add / edit / delete, and the episode order of a
   series: every video and audio item of the series in one list, reordered by drag or arrows, saved as
   meta.baraem_series_order = 1..n on the items whose position changed. (Ported from the Altawhed theme's «السلاسل».) */
(function () {
	const D = window.BARAEM_M, A = window.BaraemAdmin, M = window.BaraemManage, root = document.getElementById('baraem-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const total = s => Object.values(s.counts || {}).reduce((a, b) => a + b, 0);
	const secOf = type => D.sections.find(x => x.type === type) || { plural: '', ti: 'ti-file', type };
	const STATUS = { publish: 'منشور', draft: 'مسودة', pending: 'بانتظار المراجعة', future: 'مجدول', private: 'خاص' };
	const baseUrl = location.pathname + '?page=baraem-series';

	let list = D.series.map(s => Object.assign({}, s, { counts: s.counts || {} })).sort((a, b) => a.name.localeCompare(b.name, 'ar'));
	let q = '', lessons = null, savedLessons = '', current = null;
	const CATS = D.cats || [];
	const catName = id => { const c = CATS.find(x => x.id === +id); return c ? c.name : ''; };

	const notice = (kind, text) => { const n = $('#tveNotice'); if (n) n.innerHTML = text ? `<div class="tve-notice ${kind}"><i class="ti ti-${kind === 'ok' ? 'circle-check' : 'alert-circle'}"></i>${text}</div>` : ''; };
	const lessonsWord = n => M.plural(n, 'حلقة واحدة', 'حلقتان', 'حلقات', 'حلقة');

	/* ---------------- the cards */
	function showGrid() {
		current = null; lessons = null;
		history.replaceState(null, '', baseUrl);
		root.innerHTML = `
		<div class="tve-head">
			<h1><i class="ti ti-list-numbers"></i> المسلسلات</h1><span class="tve-status" id="srCount"></span>
			<div class="acts"><button class="tve-btn pri" id="srAdd"><i class="ti ti-plus"></i>إضافة مسلسل</button></div>
		</div>
		<div class="tvm-bar"><label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="srQ" placeholder="ابحث في المسلسلات" aria-label="ابحث في المسلسلات" value="${esc(q)}"></label></div>
		<div id="tveNotice"></div>
		<div class="tvl-grid" id="srGrid"></div>`;
		let t = 0;
		$('#srQ').addEventListener('input', e => { clearTimeout(t); t = setTimeout(() => { q = e.target.value.trim(); paintGrid(); }, 150); });
		$('#srAdd').addEventListener('click', () => edit(null));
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
		const shown = list.filter(s => !nq || M.norm(s.name + ' ' + catName(s.cat)).includes(nq));
		$('#srCount').textContent = list.length ? M.plural(list.length, 'مسلسل واحد', 'مسلسلان', 'مسلسلات', 'مسلسلًا') : '';
		$('#srGrid').innerHTML = shown.length ? shown.map(s => {
			const n = total(s);
			const parts = D.sections.filter(x => s.counts[x.type]).map(x => `<span><i class="ti ${esc(x.ti)}"></i>${esc(x.plural)} ${s.counts[x.type]}</span>`).join('');
			return `<article class="tvl-card">
				<button type="button" class="tvl-th tvm-th" data-act="edit" data-id="${s.id}" style="${(s.thumb || s.image) ? `background-image:url('${esc(String(s.thumb || s.image).replace(/'/g, '%27'))}')` : ''}" aria-label="تعديل ${esc(s.name)}">
					${(s.thumb || s.image) ? '' : '<i class="ti ti-list-numbers"></i>'}<span class="tvl-dur">${n ? lessonsWord(n) : 'فارغ'}</span>
				</button>
				<div class="tvl-b">
					<button type="button" class="tvl-t tvm-link" data-act="edit" data-id="${s.id}">${esc(s.name)}</button>
					<div class="tvl-cats">${s.color ? `<span class="tvm-swatch" style="background:${esc(s.color)}"></span>` : ''}${s.cat && catName(s.cat) ? `<span>${esc(catName(s.cat))}</span>` : '<span class="hint">بلا قسم: يأخذ قسم أول حلقة تُضاف إليه</span>'}</div>
					${parts ? `<div class="tvl-ser tvm-parts">${parts}</div>` : '<div class="tvl-ser">لا حلقات بعد، فلا يظهر في الموقع</div>'}
					<div class="tvl-acts">
						<button type="button" class="tve-btn" data-act="edit" data-id="${s.id}"><i class="ti ti-pencil"></i>تعديل</button>
						${n ? `<button type="button" class="tve-btn" data-act="order" data-id="${s.id}"><i class="ti ti-arrows-sort"></i>ترتيب الحلقات</button>` : ''}
						<button type="button" class="tve-btn tvl-del" data-act="del" data-id="${s.id}" aria-label="حذف ${esc(s.name)}"><i class="ti ti-trash"></i></button>
					</div>
				</div>
			</article>`;
		}).join('') : `<div class="tvl-empty">${q ? 'لا نتائج لهذا البحث.' : 'لا مسلسلات بعد. أضف أول مسلسل.'}</div>`;
	}

	/* ---------------- add / edit */
	function edit(s) {
		const isNew = !s;
		const st = s ? { name: s.name, cat: s.cat || 0, color: s.color || '', order: s.order || 0, image: s.image, description: s.description } : { name: '', cat: 0, color: '', order: 0, image: '', description: '' };
		const groups = [...new Set(CATS.map(c => c.section))];
		const m = M.modal(`
			<h2>${isNew ? 'إضافة مسلسل' : 'تعديل المسلسل'}</h2>
			<label class="f">اسم المسلسل<input type="text" data-k="name" value="${esc(st.name)}" autocomplete="off"></label>
			<label class="f">القسم الذي يظهر فيه<select data-k="cat"><option value="0">بلا قسم (يأخذ قسم أول حلقة تُضاف إليه)</option>${groups.map(g => `<optgroup label="${esc(g)}">${CATS.filter(c => c.section === g).map(c => `<option value="${c.id}"${c.id === st.cat ? ' selected' : ''}>${esc(c.name)}</option>`).join('')}</optgroup>`).join('')}</select></label>
			<div class="tve-row"><div class="f"><span>لون المسلسل</span><span class="tve-row"><input type="color" data-k="color" value="${esc(st.color || '#169FD9')}" aria-label="لون المسلسل"><label class="tve-toggle"><input type="checkbox" data-k="nocolor"${st.color ? '' : ' checked'}> لون قسمه</label></span></div>
				<label class="f">ترتيبه بين مسلسلات قسمه<input type="number" data-k="order" min="0" step="1" value="${st.order || ''}" placeholder="بالاسم" style="max-width:140px"></label></div>
			<div class="f"><span>صورة المسلسل</span><div class="tve-img tvm-img" data-img>اختر صورة المسلسل المصممة</div>
				<div class="tve-row"><button type="button" class="tve-btn" data-photo><i class="ti ti-photo"></i>اختيار صورة</button><button type="button" class="tve-btn" data-nophoto><i class="ti ti-x"></i>إزالة الصورة</button></div></div>
			<label class="f">نبذة عن المسلسل (اختياري)<textarea data-k="description" rows="3">${esc(st.description)}</textarea></label>
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>${isNew ? 'إضافة' : 'حفظ'}</button></div>`,
			{ label: isNew ? 'إضافة مسلسل' : 'تعديل المسلسل', wide: true });
		const mq = m.q;
		const paintImg = () => { const el = mq('[data-img]'); el.classList.toggle('has', !!st.image); el.style.backgroundImage = st.image ? `url('${st.image.replace(/'/g, '%27')}')` : ''; mq('[data-nophoto]').hidden = !st.image; };
		paintImg();
		mq('[data-k="name"]').focus();
		mq('[data-k="color"]').addEventListener('input', () => { mq('[data-k="nocolor"]').checked = false; });
		mq('[data-photo]').addEventListener('click', () => pickMedia({ title: 'صورة المسلسل', library: { type: 'image' } }, a => { st.image = (a.sizes && (a.sizes.medium_large || a.sizes.large) || a).url; paintImg(); }));
		mq('[data-nophoto]').addEventListener('click', () => { st.image = ''; paintImg(); });
		mq('[data-save]').addEventListener('click', async () => {
			st.name = mq('[data-k="name"]').value.trim(); st.cat = +mq('[data-k="cat"]').value || 0; st.description = mq('[data-k="description"]').value.trim();
			st.color = mq('[data-k="nocolor"]').checked ? '' : mq('[data-k="color"]').value; st.order = Math.max(0, Math.round(+mq('[data-k="order"]').value || 0));
			if (!st.name) { mq('[data-err]').textContent = 'اكتب اسم المسلسل'; mq('[data-k="name"]').focus(); return; }
			const btn = mq('[data-save]'); btn.disabled = true; mq('[data-err]').textContent = '';
			try {
				const t = await api({ path: '/wp/v2/baraem_series' + (isNew ? '' : '/' + s.id) + '?_fields=id,name,link,description', method: 'POST',
					data: { name: st.name, description: st.description, meta: { baraem_cat: st.cat, baraem_color: st.color, baraem_order: st.order, baraem_image: st.image } } });
				if (isNew) { s = { id: t.id, counts: {}, link: t.link }; list.push(s); }
				Object.assign(s, { name: t.name || st.name, cat: st.cat, color: st.color, order: st.order, image: st.image, description: t.description ?? st.description });
				list.sort((a, b) => a.name.localeCompare(b.name, 'ar'));
				m.close(); paintGrid(); M.toast(isNew ? 'أُضيف المسلسل' : 'حُفظ المسلسل');
			} catch (err) {
				btn.disabled = false;
				mq('[data-err]').textContent = err.code === 'term_exists' ? 'يوجد مسلسل بهذا الاسم.' : 'تعذّر الحفظ: ' + (err.message || '');
			}
		});
	}

	async function remove(s, btn) {
		const n = total(s);
		const ok = await M.confirmBox({ title: `حذف مسلسل «${s.name}»؟`, ok: 'حذف نهائيًا', danger: true,
			html: n ? `<p><b>${lessonsWord(n)}</b> ستخرج من هذا المسلسل. الحلقات نفسها لا تُحذف، وتبقى في أقسامها.</p><p class="hint">لا يمكن التراجع عن الحذف.</p>` : '<p>المسلسل فارغ. لا يمكن التراجع عن الحذف.</p>' });
		if (!ok) return;
		btn.disabled = true;
		try {
			await api({ path: `/wp/v2/baraem_series/${s.id}?force=true&_fields=deleted`, method: 'DELETE' });
			list = list.filter(x => x !== s); paintGrid(); M.toast('حُذف المسلسل');
		} catch (err) { btn.disabled = false; notice('bad', 'تعذّر الحذف: ' + esc(err.message || '')); }
	}

	/* ---------------- lesson order */
	async function fetchAll(type, id) {
		const out = [];
		for (let page = 1; ; page++) {
			const r = await api({ path: `/wp/v2/${type}?baraem_series=${id}&per_page=100&page=${page}&status=publish,draft,pending,future,private&context=edit&_fields=id,date,title,type,status,meta.baraem_series_order,baraem_thumb`, parse: false });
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
			<h1><i class="ti ti-arrows-sort"></i> ترتيب حلقات: ${esc(s.name)}</h1><span class="tve-status" id="loCount"></span>
			<div class="acts"><button class="tve-btn" id="loBack"><i class="ti ti-arrow-right"></i>كل المسلسلات</button>
			<button class="tve-btn pri" id="loSave" disabled><i class="ti ti-device-floppy"></i>حفظ الترتيب</button></div>
		</div>
		<p class="hint tvm-lead">الحلقات المرئية والصوتية معًا بترتيب المسلسل كما تظهر في الموقع (الأولى أولًا). اسحب الحلقة من المقبض <i class="ti ti-grip-vertical"></i> أو استعمل الأسهم، ثم احفظ.</p>
		<div id="tveNotice"></div>
		<ol class="tvm-lessons" id="loList"><li class="tvm-lesson-wait">جارٍ تحميل الحلقات…</li></ol>`;
		$('#loBack').addEventListener('click', async () => {
			if (dirty() && !await M.confirmBox({ title: 'الخروج دون حفظ؟', html: '<p>تغيّر ترتيب الحلقات ولم يُحفظ.</p>', ok: 'خروج دون حفظ', danger: true })) return;
			showGrid();
		});
		$('#loSave').addEventListener('click', saveLessons);
		lessonListEvents();
		try {
			const parts = await Promise.all(D.sections.map(x => fetchAll(x.type, s.id)));
			if (current !== s) return;
			lessons = parts.flat().map(x => ({ id: x.id, type: x.type, title: (x.title && (x.title.raw || x.title.rendered)) || '(بلا عنوان)', status: x.status, thumb: x.baraem_thumb || '', order: +(x.meta && x.meta.baraem_series_order) || 0, date: x.date || '' }));
			// The order the site shows (inc/helpers.php): by number (episodes without one after), then oldest first.
			lessons.sort((a, b) => (a.order || 1e6) - (b.order || 1e6) || a.date.localeCompare(b.date) || a.id - b.id);
			savedLessons = key();
			paintLessons();
		} catch (err) {
			$('#loList').innerHTML = `<li class="tvm-lesson-wait">تعذّر تحميل الحلقات: ${esc(err.message || '')}</li>`;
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
				<span class="tvm-lth" style="${l.thumb ? `background-image:url('${esc(String(l.thumb).replace(/'/g, '%27'))}')` : ''}">${l.thumb ? '' : `<i class="ti ${esc(sec.ti)}"></i>`}</span>
				<span class="tvm-lt"><b>${esc(l.title)}</b><small><i class="ti ${esc(sec.ti)}"></i>${esc(sec.plural)}${l.status !== 'publish' ? ` · <em class="tvm-st">${STATUS[l.status] || esc(l.status)}</em>` : ''}${l.order && l.order !== k + 1 ? ` · كان ${l.order}` : ''}</small></span>
				<span class="tvm-arrows"><button type="button" class="tvm-ib" data-mv="-1" data-k="${k}" aria-label="تقديم الحلقة" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-k="${k}" aria-label="تأخير الحلقة" ${k === lessons.length - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>
			</li>`;
		}).join('') : '<li class="tvm-lesson-wait">لا حلقات في هذا المسلسل بعد. اختر المسلسل من محرر الحلقة أو المادة الصوتية.</li>';
	}
	function lessonListEvents() {
		const ol = $('#loList');
		M.sortable(ol, { onEnd: ids => { lessons = ids.map(i => lessons.find(l => l.type + ':' + l.id === i)); paintLessons(); } });
		ol.addEventListener('click', e => {
			const b = e.target.closest('[data-mv]'); if (!b) return;
			const k = +b.dataset.k, to = k + +b.dataset.mv;
			if (to < 0 || to >= lessons.length) return;
			lessons = M.move(lessons, k, to); paintLessons();
			ol.querySelector(`[data-mv="${b.dataset.mv}"][data-k="${to}"]`)?.focus();
		});
	}
	async function saveLessons() {
		const jobs = [];
		lessons.forEach((l, k) => {
			if (l.order !== k + 1) jobs.push(() => api({ path: `/wp/v2/${l.type}/${l.id}?_fields=id`, method: 'POST', data: { meta: { baraem_series_order: k + 1 } } }).then(() => { l.order = k + 1; }));
		});
		const btn = $('#loSave'); btn.disabled = true;
		const r = await M.runLimited(jobs, 4, (n, t) => { btn.innerHTML = `<i class="ti ti-loader"></i>${n} / ${t}`; });
		btn.innerHTML = '<i class="ti ti-device-floppy"></i>حفظ الترتيب';
		if (r.failed) notice('bad', `تعذّر حفظ ترتيب ${lessonsWord(r.failed)}. أعد المحاولة.`);
		else { savedLessons = key(); notice('', ''); M.toast('حُفظ ترتيب الحلقات'); }
		paintLessons();
	}
	window.addEventListener('beforeunload', e => { if (dirty()) { e.preventDefault(); e.returnValue = ''; } });

	showGrid();
	const startOrder = D.order && list.find(x => x.id === D.order);
	const startEdit = D.editId && list.find(x => x.id === D.editId);
	if (startOrder) showOrder(startOrder);
	else if (startEdit) edit(startEdit);
})();
