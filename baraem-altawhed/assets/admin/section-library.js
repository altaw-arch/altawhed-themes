/* A section's library (dashboard): cards, search, filters, edit and delete. 24 items per request; more on demand. */
(function () {
	const pic = v => v.baraem_thumb || (v.meta && /^[\w-]{11}$/.test(v.meta.baraem_youtube_id || '') ? `https://i.ytimg.com/vi/${v.meta.baraem_youtube_id}/mqdefault.jpg` : '');
	const D = window.BARAEM_S, A = window.BaraemAdmin, root = document.getElementById('baraem-screen');
	if (!root || !D || !A) return;
	const { api, esc, sheikhHTML, sheikhItem, fmtDur, SURAHS } = A;
	const $ = s => root.querySelector(s);
	const byId = (list, id) => list.find(x => x.id === +id);
	const STATUS = { publish: 'منشور', draft: 'مسودة', pending: 'بانتظار المراجعة', future: 'مجدول', private: 'خاص' };
	const f = { search: '', sheikh: '0', cat: '0', series: '0', status: 'all' };
	let page = 1, total = 0, items = [], seq = 0;
	// The search (owner, 13 Dec 2026): the section's titles come once, and each letter typed is searched here, nearest
	// first, even an unfinished word; the cards of the first page show at once, then fill in. Without them (they have not
	// come yet, or failed) the site searches, as before.
	let idx = null, hits = [];
	const freshIndex = () => A.titleIndex(D.key, !!idx).then(r => { const first = !idx; idx = r; if (first && f.search) reload(true); }).catch(() => {});
	freshIndex();
	const has = x => +x.count > 0; // filters list only what has items, as on the site

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ${esc(D.ti)}"></i> ${esc(D.plural)}</h1><span class="tve-status" id="tvlCount"></span>
		<div class="acts"><a class="tve-btn pri" href="${esc(D.editorUrl)}"><i class="ti ti-plus"></i>${esc(D.add)}</a></div>
	</div>
	<div class="tvl-filters">
		<label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="tvlQ" placeholder="ابحث في العناوين"></label>
		${D.people ? '<div id="tvlSheikh"></div>' : ''}${D.catTax ? '<div id="tvlCat"></div>' : ''}${D.series ? '<div id="tvlSeries"></div>' : ''}<div id="tvlStatus"></div>
	</div>
	<div id="tveNotice"></div>
	<div class="tvl-grid${D.image ? '' : ' tvl-noimg'}" id="tvlGrid"></div>
	<div class="tvl-more"><button class="tve-btn" id="tvlMore" style="display:none"><i class="ti ti-chevron-down"></i>عرض المزيد</button></div>
	<p class="hint tvl-trash"><a href="${esc(D.trashUrl)}">المحذوفات</a>: ما يُحذف يذهب إليها أولًا، ويمكن استرجاعه منها.</p>`;
	// «حذف» in the editor came back here: say so (owner, 13 Dec 2026).
	try { const gone = sessionStorage.getItem('tveDeleted'); if (gone !== null) { sessionStorage.removeItem('tveDeleted'); document.getElementById('tveNotice').innerHTML = `<div class="tve-notice ok"><i class="ti ti-trash"></i><span>حُذفت المادة «${esc(gone)}»، وهي في <a href="${esc(D.trashUrl)}">المحذوفات</a> إن أردت استرجاعها.</span></div>`; } } catch (_) {}

	const combo = (sel, ph, all, list, key) => $(sel) && BaraemCombo.create($(sel), { placeholder: ph, items: [{ value: '0', label: all }].concat(list), onChange: v => { f[key] = v; reload(); } });
	combo('#tvlSheikh', 'ابحث عن اسم', 'الكل: ' + (D.people || '').replace(/\s*\(.*\)$/, ''), D.sheikhs.filter(has).map(sheikhItem), 'sheikh');
	combo('#tvlCat', 'ابحث عن قسم', 'كل الأقسام', D.cats.filter(has).map(c => ({ value: String(c.id), label: c.name, count: c.count })), 'cat');
	combo('#tvlSeries', 'ابحث عن مسلسل', 'كل المسلسلات', D.seriesList.filter(has).map(s => ({ value: String(s.id), label: s.name, count: s.count })), 'series');
	BaraemCombo.create($('#tvlStatus'), { placeholder: 'الحالة', items: [{ value: 'all', label: 'كل الحالات' }].concat(Object.entries(STATUS).map(([v, l]) => ({ value: v, label: l }))), onChange: v => { f.status = v; reload(); } });

	let qTimer = 0;
	$('#tvlQ').addEventListener('input', e => { clearTimeout(qTimer); qTimer = setTimeout(() => { f.search = e.target.value.trim(); reload(true); }, idx ? 60 : 350); });

	function query() {
		const fields = ['id', 'title', 'status', 'date', 'link', 'baraem_thumb', 'meta'];
		if (D.people) fields.push('baraem_sheikh');
		if (D.catTax) fields.push(D.catTax);
		if (D.series) fields.push('baraem_series');
		const q = new URLSearchParams({ context: 'edit', per_page: 24, page, orderby: 'date', order: 'desc',
			status: f.status === 'all' ? Object.keys(STATUS).join(',') : f.status, _fields: fields.join(',') });
		if (page > 1) { q.delete('page'); q.set('offset', items.length); } // after those on screen: an item deleted from them made «المزيد» skip one
		if (f.search) q.set('search', f.search);
		if (f.sheikh !== '0') q.set('baraem_sheikh', f.sheikh);
		if (f.cat !== '0') q.set(D.catTax, f.cat);
		if (f.series !== '0') q.set('baraem_series', f.series);
		return `/wp/v2/${D.type}?` + q;
	}
	// The filters, on the index: [id, title, status, date, people, series, categories].
	const keep = it => (f.status === 'all' ? it[2] in STATUS : it[2] === f.status) && (f.sheikh === '0' || it[4].includes(+f.sheikh))
		&& (f.series === '0' || it[5].includes(+f.series)) && (f.cat === '0' || it[6].includes(+f.cat));
	const quick = it => ({ id: it[0], title: { raw: it[1] }, status: it[2], link: '', meta: {}, baraem_sheikh: it[4], baraem_series: it[5], [D.catTax || '_c']: it[6], quick: true });
	async function loadHits(my) {
		if (page === 1) { hits = A.findTitles(idx.items, f.search, keep).map(it => it[0]); }
		total = hits.length;
		const from = page === 1 ? 0 : items.length, ids = hits.slice(from, from + 24);
		const before = items.slice(0, from), by = new Map(idx.items.map(it => [it[0], it]));
		items = before.concat(ids.map(id => quick(by.get(id)))); paint(); // at once, from the titles; the full cards follow
		if (!ids.length) return;
		const q = new URL('http://x' + query()).searchParams;
		['search', 'page', 'offset', 'orderby', 'order', 'baraem_sheikh', 'baraem_series', D.catTax].forEach(k => k && q.delete(k));
		q.set('include', ids.join(',')); q.set('orderby', 'include'); q.set('per_page', ids.length);
		const list = await api({ path: `/wp/v2/${D.type}?` + q });
		if (my !== seq) return;
		const got = new Map(list.map(v => [v.id, v]));
		const full = ids.map(id => got.get(id)).filter(Boolean);
		items = before.concat(full);
		paint();
	}
	async function load() {
		const my = ++seq;
		$('#tvlMore').disabled = true;
		try {
			if (idx && f.search) { await loadHits(my); $('#tvlMore').disabled = false; return; }
			const r = await api({ path: query(), parse: false });
			const list = await r.json();
			if (my !== seq) return;
			total = +r.headers.get('X-WP-Total') || 0;
			items = page === 1 ? list : items.concat(list);
			paint();
		} catch (e) {
			if (my === seq && page > 1) { page--; $('#tveNotice').innerHTML = `<div class="tve-notice bad">تعذّر تحميل المزيد: ${esc(e.message || '')}</div>`; }
			else if (my === seq) $('#tvlGrid').innerHTML = `<div class="tvl-empty">تعذّر التحميل: ${esc(e.message || '')}</div>`;
		}
		$('#tvlMore').disabled = false;
	}
	function reload(typing) { page = 1; if (!typing && idx) freshIndex(); load(); }
	function badge(v) {
		const m = v.meta || {};
		if (m.baraem_duration) return fmtDur(m.baraem_duration);
		if (m.baraem_pages) return m.baraem_pages + ' صفحة';
		return '';
	}
	function card(v) {
		const m = v.meta || {};
		const sk = (v.baraem_sheikh || []).map(id => byId(D.sheikhs, id)).filter(Boolean);
		const ser = byId(D.seriesList, (v.baraem_series || [])[0]);
		const cats = (v[D.catTax] || []).map(id => byId(D.cats, id)).filter(Boolean);
		const edit = D.editorUrl + '&post=' + v.id, b = badge(v);
		const sub = [m.baraem_surah ? 'سورة ' + SURAHS[m.baraem_surah - 1] : '', m.baraem_author || '', A.issueName(m.baraem_hmonth, m.baraem_year) ? A.issueName(m.baraem_hmonth, m.baraem_year).replace(/^عدد /, '') : m.baraem_issue ? 'العدد ' + m.baraem_issue : ''].filter(Boolean);
		return `<article class="tvl-card">
			${D.image ? `<a class="tvl-th" href="${esc(edit)}" style="${pic(v) ? `background-image:url('${esc(String(pic(v)).replace(/'/g, '%27'))}')` : ''}">
				${pic(v) ? '' : `<i class="ti ${esc(D.ti)}"></i>`}
				${b ? `<span class="tvl-dur">${esc(b)}</span>` : ''}
				<span class="tvl-st st-${esc(v.status)}">${STATUS[v.status] || esc(v.status)}</span>
			</a>` : `<span class="tvl-st inline st-${esc(v.status)}">${STATUS[v.status] || esc(v.status)}</span>`}
			<div class="tvl-b">
				<a class="tvl-t" href="${esc(edit)}">${esc(v.title.raw || v.title.rendered || '(بلا عنوان)')}</a>
				${sub.length ? `<div class="tvl-ser">${sub.map(esc).join(' · ')}</div>` : ''}
				${sk.length ? `<div class="tvl-sk">${sk.map(s => `<span>${s.photo ? `<img src="${esc(s.photo)}" alt="">` : ''}${sheikhHTML(s)}</span>`).join('')}</div>` : ''}
				${cats.length ? `<div class="tvl-cats">${cats.map(c => `<span>${esc(c.name)}</span>`).join('')}</div>` : ''}
				${ser ? `<div class="tvl-ser"><i class="ti ti-list-numbers"></i>${esc(ser.name)}${m.baraem_series_order ? ` · الحلقة ${m.baraem_series_order}` : ''}</div>` : ''}
				<div class="tvl-acts">
					<a class="tve-btn" href="${esc(edit)}"><i class="ti ti-pencil"></i>تعديل</a>
					${v.status === 'publish' ? `<a class="tve-btn" href="${esc(v.link)}" target="_blank"><i class="ti ti-external-link"></i>عرض</a>` : ''}
					<button class="tve-btn tvl-del" data-del="${v.id}" aria-label="حذف"><i class="ti ti-trash"></i></button>
				</div>
			</div>
		</article>`;
	}
	function paint() {
		$('#tvlCount').textContent = total ? (total === 1 ? 'مادة واحدة' : total === 2 ? 'مادتان' : total % 100 >= 3 && total % 100 <= 10 ? total + ' مواد' : total + ' مادة') : '';
		const filtered = f.search || f.sheikh !== '0' || f.cat !== '0' || f.series !== '0' || f.status !== 'all';
		$('#tvlGrid').innerHTML = items.length ? items.map(card).join('')
			: `<div class="tvl-empty">${filtered ? 'لا نتائج لهذا البحث.' : `لا مواد بعد. <a href="${esc(D.editorUrl)}">${esc(D.add)}</a>.`}</div>`;
		$('#tvlMore').style.display = items.length < total ? '' : 'none';
	}
	$('#tvlGrid').innerHTML = '<div class="tvl-empty">جارٍ التحميل…</div>';
	$('#tvlMore').addEventListener('click', () => { page++; load(); });
	$('#tvlGrid').addEventListener('click', async e => {
		const b = e.target.closest('[data-del]'); if (!b) return;
		const v = items.find(x => x.id === +b.dataset.del);
		if (!await A.ask({ title: `حذف «${(v && (v.title.raw || v.title.rendered)) || ''}»؟`, text: 'تنتقل إلى المحذوفات، ويمكن استرجاعها منها لاحقًا.', ok: 'حذف', danger: true })) return;
		b.disabled = true;
		try {
			await api({ path: `/wp/v2/${D.type}/${b.dataset.del}`, method: 'DELETE' });
			const id = +b.dataset.del;
			items = items.filter(x => x.id !== id); hits = hits.filter(x => x !== id); total--; paint(); if (idx) freshIndex();
		} catch (err) { b.disabled = false; $('#tveNotice').innerHTML = `<div class="tve-notice bad">تعذّر الحذف: ${esc(err.message || '')}</div>`; }
	});
	load();
})();
