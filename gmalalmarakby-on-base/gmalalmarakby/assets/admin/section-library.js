/* A section's library (dashboard): cards, search, filters, edit and delete. 24 items per request; more on demand. */
(function () {
	const pic = v => v.tawhed_thumb || (v.meta && /^[\w-]{11}$/.test(v.meta.tawhed_youtube_id || '') ? `https://i.ytimg.com/vi/${v.meta.tawhed_youtube_id}/mqdefault.jpg` : '');
	const D = window.TAWHED_S, A = window.TawhedAdmin, root = document.getElementById('tawhed-screen');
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
	// A series with its sheikh in a capsule (owner, 13 Dec 2026: the same series name for several sheikhs).
	const unent = s => String(s || '').replace(/&amp;/g, '&');
	const serLabel = s => esc(unent(s.name)) + (s.sheikh ? `<span class="tcb-cap">${esc(unent(s.sheikh))}</span>` : '');
	const VIEW = 'tawhed-lib-view-' + (D.key || D.type);
	let view = (() => { try { return localStorage.getItem(VIEW) || ''; } catch (_) { return ''; } })() || 'list'; // rows first (owner, 26 Dec 2026); the cards by their button

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ${esc(D.ti)}"></i> ${esc(D.plural)}</h1><span class="tve-status" id="tvlCount"></span>
		<div class="acts"><span class="tvl-view" role="group" aria-label="طريقة العرض"><button type="button" class="tve-btn" data-view="grid" title="بطاقات" aria-label="بطاقات"><i class="ti ti-layout-grid"></i></button><button type="button" class="tve-btn" data-view="list" title="صفوف" aria-label="صفوف"><i class="ti ti-list"></i></button></span><button class="tve-btn" id="tvlPickMode" type="button"><i class="ti ti-checkbox"></i>تحديد</button><a class="tve-btn pri" href="${esc(D.editorUrl)}"><i class="ti ti-plus"></i>${esc(D.add)}</a></div>
	</div>
	<div class="tvl-filters">
		<label class="tvl-search"><i class="ti ti-search"></i><input type="search" id="tvlQ" placeholder="ابحث في العناوين"></label>
		${D.people ? '<div id="tvlSheikh"></div>' : ''}${D.catTax ? '<div id="tvlCat"></div>' : ''}${D.series ? '<div id="tvlSeries"></div>' : ''}<div id="tvlStatus"></div>
	</div>
	<div class="tvl-bulk" id="tvlBulk" role="region" aria-label="تعديل المحدد">
		<button class="tvl-bx" id="tvlNone" type="button" title="إلغاء التحديد" aria-label="إلغاء التحديد"><i class="ti ti-x"></i></button>
		<span class="tvl-bulk-n" id="tvlSelN"></span>
		<label class="tvl-bulk-all"><input type="checkbox" id="tvlAll"><span class="tvl-sw"></span>تحديد الكل</label>
		<span class="tvl-bulk-act" id="tvlActs">
			<select id="tvlAct"><option value="">ماذا تريد أن تطبّق؟</option>
				${D.catTax ? '<optgroup label="التصنيف"><option value="cat-add">إضافة تصنيف</option><option value="cat-set">جعل التصنيف (بدل الحالي)</option><option value="cat-rm">إزالة تصنيف</option></optgroup>' : ''}
				${D.people ? `<optgroup label="${esc((D.people || '').replace(/\s*\(.*\)$/, ''))}"><option value="sk-set">تغيير ${esc((D.people || '').replace(/\s*\(.*\)$/, ''))}</option></optgroup>` : ''}
				${D.series ? '<optgroup label="السلسلة"><option value="ser-set">ضمّ إلى سلسلة</option><option value="ser-rm">إخراج من السلسلة</option></optgroup>' : ''}
				${D.key === 'recitation' ? '<optgroup label="الختمة"><option value="kh-set">نقل إلى ختمة</option><option value="kh-rm">إخراج من الختمة (إلى التسجيلات العامة)</option></optgroup>' : ''}
				${D.key === 'video' ? `<optgroup label="مصدر العرض"><option value="src-copy">العرض من نسخة المساحة</option><option value="src-yt">العرض من يوتيوب</option>${D.allSources ? '<option value="all-copy">كل فيديوهات الموقع: من نسخة المساحة</option><option value="all-yt">كل فيديوهات الموقع: من يوتيوب</option>' : ''}</optgroup>` : ''}
				<optgroup label="الحالة"><option value="st-publish">نشر</option><option value="st-draft">تحويل إلى مسودة</option></optgroup>
				<optgroup label="حذف"><option value="trash">نقل إلى المحذوفات</option></optgroup>
			</select>
			<span id="tvlVal"></span>
			<button class="tvl-go" id="tvlApply" disabled type="button"><i class="ti ti-checks"></i>تطبيق</button>
		</span>
		<span class="tvl-bulk-prog" id="tvlProg"></span>
	</div>
	<div id="tveNotice"></div>
	<div class="tvl-grid${D.image ? '' : ' tvl-noimg'}" id="tvlGrid"></div>
	<div class="tvl-more"><button class="tve-btn" id="tvlMore" style="display:none"><i class="ti ti-chevron-down"></i>عرض المزيد</button></div>
	<p class="hint tvl-trash"><a href="${esc(D.trashUrl)}">المحذوفات</a>: ما يُحذف يذهب إليها أولًا، ويمكن استرجاعه منها.</p>`;
	// «حذف» in the editor came back here: say so (owner, 13 Dec 2026).
	try { const gone = sessionStorage.getItem('tveDeleted'); if (gone !== null) { sessionStorage.removeItem('tveDeleted'); document.getElementById('tveNotice').innerHTML = `<div class="tve-notice ok"><i class="ti ti-trash"></i><span>حُذفت المادة «${esc(gone)}»، وهي في <a href="${esc(D.trashUrl)}">المحذوفات</a> إن أردت استرجاعها.</span></div>`; } } catch (_) {}

	const combo = (sel, ph, all, list, key) => $(sel) && TawhedCombo.create($(sel), { placeholder: ph, items: [{ value: '0', label: all }].concat(list), onChange: v => { f[key] = v; reload(); } });
	combo('#tvlSheikh', 'ابحث عن اسم', 'الكل: ' + (D.people || '').replace(/\s*\(.*\)$/, ''), D.sheikhs.filter(has).map(sheikhItem), 'sheikh');
	combo('#tvlCat', 'ابحث عن تصنيف', 'كل التصنيفات', D.cats.filter(has).map(c => ({ value: String(c.id), label: c.name, count: c.count })), 'cat');
	combo('#tvlSeries', 'ابحث عن سلسلة', 'كل السلاسل', D.seriesList.filter(has).map(s => ({ value: String(s.id), label: serLabel(s), text: s.name + ' ' + (s.sheikh || ''), count: s.count })), 'series');
	TawhedCombo.create($('#tvlStatus'), { placeholder: 'الحالة', items: [{ value: 'all', label: 'كل الحالات' }].concat(Object.entries(STATUS).map(([v, l]) => ({ value: v, label: l }))), onChange: v => { f.status = v; reload(); } });

	let qTimer = 0;
	$('#tvlQ').addEventListener('input', e => { clearTimeout(qTimer); qTimer = setTimeout(() => { f.search = e.target.value.trim(); reload(true); }, idx ? 60 : 350); });

	// «تحديد الكل» (owner, 26 Dec 2026): every item of the list as filtered, shown or not. The ids as the list itself finds
	// them; ordered by id, so no item is lost between two pages of the same date.
	let allOf = null;
	async function allIds() {
		if (idx && f.search) return A.findTitles(idx.items, f.search, keep).map(it => it[0]);
		const ids = new Set(), q = new URL('http://x' + query()).searchParams;
		q.delete('offset'); q.set('per_page', 100); q.set('orderby', 'id'); q.set('_fields', 'id');
		const get = async n => { q.set('page', n); const r = await api({ path: `/wp/v2/${D.type}?` + q, parse: false }); (await r.json()).forEach(v => ids.add(v.id)); return +r.headers.get('X-WP-TotalPages') || 1; };
		const pages = await get(1);
		let n = 2;
		await Promise.all([1, 2, 3].map(async () => { while (n <= pages) await get(n++); }));
		return [...ids];
	}
	// What a change needs to know of the ticked items that are not on screen (their categories, lesson number, file).
	async function details(ids) {
		const got = new Map(items.filter(v => !v.quick).map(v => [v.id, v])), need = ids.filter(id => !got.has(id));
		for (let i = 0; i < need.length; i += 100) {
			const q = new URLSearchParams({ context: 'edit', per_page: 100, status: Object.keys(STATUS).join(','), include: need.slice(i, i + 100).join(','), _fields: ['id', 'title', 'meta', D.series ? 'tawhed_series' : '', D.catTax || ''].filter(Boolean).join(',') });
			(await api({ path: `/wp/v2/${D.type}?` + q })).forEach(v => got.set(v.id, v));
		}
		return got;
	}

	function query() {
		const fields = ['id', 'title', 'status', 'date', 'link', 'tawhed_thumb', 'tawhed_vw', 'meta'];
		if (D.people) fields.push('tawhed_sheikh');
		if (D.catTax) fields.push(D.catTax);
		if (D.series) fields.push('tawhed_series');
		const q = new URLSearchParams({ context: 'edit', per_page: 24, page, orderby: 'date', order: 'desc',
			status: f.status === 'all' ? Object.keys(STATUS).join(',') : f.status, _fields: fields.join(',') });
		if (page > 1) { q.delete('page'); q.set('offset', items.length); } // after those on screen: an item deleted from them made «المزيد» skip one
		if (f.search) q.set('search', f.search);
		if (f.sheikh !== '0') q.set('tawhed_sheikh', f.sheikh);
		if (f.cat !== '0') q.set(D.catTax, f.cat);
		if (f.series !== '0') q.set('tawhed_series', f.series);
		return `/wp/v2/${D.type}?` + q;
	}
	// The filters, on the index: [id, title, status, date, people, series, categories].
	const keep = it => (f.status === 'all' ? it[2] in STATUS : it[2] === f.status) && (f.sheikh === '0' || it[4].includes(+f.sheikh))
		&& (f.series === '0' || it[5].includes(+f.series)) && (f.cat === '0' || it[6].includes(+f.cat));
	const quick = it => ({ id: it[0], title: { raw: it[1] }, status: it[2], link: '', meta: {}, tawhed_sheikh: it[4], tawhed_series: it[5], [D.catTax || '_c']: it[6], quick: true });
	async function loadHits(my) {
		if (page === 1) { hits = A.findTitles(idx.items, f.search, keep).map(it => it[0]); }
		total = hits.length;
		const from = page === 1 ? 0 : items.length, ids = hits.slice(from, from + 24);
		const before = items.slice(0, from), by = new Map(idx.items.map(it => [it[0], it]));
		items = before.concat(ids.map(id => quick(by.get(id)))); paint(); // at once, from the titles; the full cards follow
		if (!ids.length) return;
		const q = new URL('http://x' + query()).searchParams;
		['search', 'page', 'offset', 'orderby', 'order', 'tawhed_sheikh', 'tawhed_series', D.catTax].forEach(k => k && q.delete(k));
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
	function reload(typing) { page = 1; allOf = null; if (!typing && idx) freshIndex(); load(); }
	// The item's views, plays or reads on this site (owner, 26 Dec 2026), as its page says them.
	const VW = { audio: ['ti-headphones', 'لا استماعات', 'استماع واحد', 'استماعان', 'مرات استماع', 'استماعًا'], book: ['ti-book-2', 'لا قراءات', 'قراءة واحدة', 'قراءتان', 'قراءات', 'قراءة'], '': ['ti-eye', 'لا مشاهدات', 'مشاهدة واحدة', 'مشاهدتان', 'مشاهدات', 'مشاهدة'] };
	function views(v) {
		if (v.tawhed_vw === undefined || (v.status !== 'publish' && !v.tawhed_vw)) return '';
		const n = +v.tawhed_vw, w = VW[{ recitation: 'audio', magazine: 'book' }[D.key] || D.key] || VW[''], r = n % 100;
		return `<div class="tvl-vw${n ? '' : ' none'}"><span><i class="ti ${w[0]}"></i>${n < 3 ? w[n + 1] : n.toLocaleString('en') + ' ' + (r >= 3 && r <= 10 ? w[4] : w[5])}</span></div>`;
	}
	function badge(v) {
		const m = v.meta || {};
		if (m.tawhed_duration) return fmtDur(m.tawhed_duration);
		if (+m.tawhed_pages) { const n = +m.tawhed_pages; return n === 1 ? 'صفحة واحدة' : n === 2 ? 'صفحتان' : n + (n % 100 >= 3 && n % 100 <= 10 ? ' صفحات' : ' صفحة'); }
		return '';
	}
	function card(v) {
		const m = v.meta || {};
		const sk = (v.tawhed_sheikh || []).map(id => byId(D.sheikhs, id)).filter(Boolean);
		const ser = byId(D.seriesList, (v.tawhed_series || [])[0]);
		const cats = (v[D.catTax] || []).map(id => byId(D.cats, id)).filter(Boolean);
		const edit = D.editorUrl + '&post=' + v.id, b = badge(v);
		const sub = [m.tawhed_surah ? 'سورة ' + SURAHS[m.tawhed_surah - 1] : '', m.tawhed_khatma ? 'ختمة: ' + m.tawhed_khatma : '', m.tawhed_author || '', A.issueName(m.tawhed_hmonth, m.tawhed_year) ? A.issueName(m.tawhed_hmonth, m.tawhed_year).replace(/^عدد /, '') : m.tawhed_issue ? 'العدد ' + m.tawhed_issue : '', m.tawhed_alt_url && m.tawhed_media_kind === 'youtube' ? (m.tawhed_alt_on ? 'يُعرض من المساحة' : 'له نسخة على المساحة') : ''].filter(Boolean);
		return `<article class="tvl-card${picked.has(v.id) ? ' picked' : ''}">
			<label class="tvl-pick" title="تحديد"><input type="checkbox" data-pick="${v.id}"${picked.has(v.id) ? ' checked' : ''} aria-label="تحديد"><span class="tvl-tick"><i class="ti ti-check"></i></span></label>
			${D.image ? `<a class="tvl-th" href="${esc(edit)}" style="${pic(v) ? `background-image:url('${esc(pic(v))}')` : ''}">
				${pic(v) ? '' : `<i class="ti ${esc(D.ti)}"></i>`}
				${b ? `<span class="tvl-dur">${esc(b)}</span>` : ''}
				<span class="tvl-st st-${esc(v.status)}">${STATUS[v.status] || esc(v.status)}</span>
			</a>` : `<span class="tvl-st inline st-${esc(v.status)}">${STATUS[v.status] || esc(v.status)}</span>`}
			<div class="tvl-b">
				<a class="tvl-t" href="${esc(edit)}">${esc(v.title.raw || v.title.rendered || '(بلا عنوان)')}</a>
				${sub.length ? `<div class="tvl-ser">${sub.map(esc).join(' · ')}</div>` : ''}
				${sk.length ? `<div class="tvl-sk">${sk.map(s => `<span>${s.photo ? `<img src="${esc(s.photo)}" alt="">` : ''}${sheikhHTML(s)}</span>`).join('')}</div>` : ''}
				${cats.length ? `<div class="tvl-cats">${cats.map(c => `<span>${esc(c.name)}</span>`).join('')}</div>` : ''}
				${ser ? `<div class="tvl-ser"><i class="ti ti-list-numbers"></i>${esc(ser.name)}${m.tawhed_series_order ? ` · الدرس ${m.tawhed_series_order}` : ''}</div>` : ''}
				${views(v)}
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
		paintPicked();
	}

	/* ---------- Several items at once (owner's request, 11 Dec 2026): tick them, choose one setting, apply it to all. ---------- */
	const picked = new Set();
	const SK_LABEL = (D.people || '').replace(/\s*\(.*\)$/, '');
	const many = n => (n === 1 ? 'مادة واحدة' : n === 2 ? 'مادتين' : n % 100 >= 3 && n % 100 <= 10 ? n + ' مواد' : n + ' مادة');
	const st = document.createElement('style');
	st.textContent = `
/* The floating bar: slides up from the bottom when something is ticked, away when nothing is. */
.tvl-bulk{position:fixed;bottom:22px;left:50%;z-index:9990;display:flex;flex-wrap:wrap;align-items:center;gap:10px;width:max-content;max-width:min(1040px,calc(100vw - 32px));
  padding:10px 12px 10px 16px;border-radius:18px;background:linear-gradient(180deg,#174A31,#0D2E1E);color:#E6F2EA;
  box-shadow:0 22px 50px rgba(6,30,18,.42),0 0 0 1px rgba(124,199,155,.28) inset;
  transform:translate(-50%,calc(100% + 40px));opacity:0;pointer-events:none;transition:transform .32s cubic-bezier(.2,.9,.3,1.15),opacity .2s}
.tvl-bulk.on{transform:translate(-50%,0);opacity:1;pointer-events:auto}
.tvl-bx{all:unset;cursor:pointer;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.1);color:#fff;font-size:18px;transition:background .15s}
.tvl-bx:hover{background:rgba(255,255,255,.22)}
.tvl-bulk-n{font-weight:700;color:#fff;padding:5px 12px;border-radius:999px;background:#1F6B45;box-shadow:0 0 0 1px rgba(124,199,155,.6) inset;white-space:nowrap}
.tvl-bulk-all{display:inline-flex;align-items:center;gap:8px;font-weight:600;cursor:pointer;white-space:nowrap;color:#D7EBDF}
.tvl-bulk-all{position:relative}.tvl-bulk-all input{position:absolute!important;opacity:0;pointer-events:none}
.tvl-sw{width:34px;height:20px;border-radius:999px;background:rgba(255,255,255,.18);position:relative;transition:background .2s}
.tvl-sw::after{content:"";position:absolute;top:3px;right:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:right .2s}
.tvl-bulk-all input:checked + .tvl-sw{background:#3FA36E}.tvl-bulk-all input:checked + .tvl-sw::after{right:17px}
.tvl-bulk-act{display:inline-flex;flex-wrap:wrap;align-items:center;gap:8px}
.tvl-bulk-act select{height:38px;border:0;border-radius:12px;padding:0 12px;font:600 13.5px Cairo,sans-serif;min-width:230px;background:#fff;color:#1F2328}
#tvlVal{min-width:210px}#tvlVal:empty{display:none}
/* The bar is at the bottom of the screen: its list (category, sheikh, series) opens upward, not off the screen. */
.tvl-bulk .tcb-pop{top:auto;bottom:calc(100% + 8px);max-height:min(360px,calc(100vh - 160px));overflow:auto;box-shadow:0 -12px 30px rgba(0,0,0,.25)}
#tvlVal .tc-btn,#tvlVal button{background:#fff;border-radius:12px}
.tvl-go{all:unset;box-sizing:border-box;cursor:pointer;height:38px;padding:0 18px;border-radius:12px;display:inline-flex;align-items:center;gap:6px;font:700 14px Cairo,sans-serif;background:#3FA36E;color:#fff;transition:background .15s,transform .15s}
.tvl-go:hover:not([disabled]){background:#4DB87F;transform:translateY(-1px)}
.tvl-go[disabled]{opacity:.45;cursor:default}
.tvl-bulk-prog{font-size:13px;color:#D7EBDF}.tvl-bulk-prog:empty{display:none}
/* The tick on each card: a round mark that shows on hover, always while choosing (and on touch screens). */
.tvl-card{position:relative;transition:transform .18s ease,box-shadow .18s ease}
.tvl-pick{position:absolute;top:10px;right:10px;z-index:3;width:30px;height:30px;cursor:pointer;opacity:0;transform:scale(.8);transition:opacity .15s,transform .15s}
.tvl-card:hover .tvl-pick,.tvl-grid.picking .tvl-pick,.tvl-pick:focus-within{opacity:1;transform:none}
@media (hover:none){.tvl-pick{opacity:1;transform:none}}
.tvl-pick input{position:absolute!important;inset:0;width:100%;height:100%;opacity:0;margin:0;cursor:pointer} /* out of the line: the dashboard's own ticks are placed in it, and pushed this one down */
.tvl-tick{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.88);border:2px solid #fff;box-shadow:0 2px 10px rgba(0,0,0,.28);color:transparent;transition:background .15s,color .15s,transform .15s}
.tvl-tick i{font-size:17px}
/* Rows (owner, 13 Dec 2026): one line per item, its picture small at the start, its details beside the title, the buttons at the end. */
.tvl-view{display:inline-flex;border:1px solid var(--line,#E7E0D0);border-radius:10px;overflow:hidden}
.tvl-view .tve-btn{border:0;border-radius:0;padding:6px 10px}
.tvl-view .tve-btn.on{background:var(--burgundy,#7A1F1F);color:#fff}
.tvl-grid.as-list{grid-template-columns:1fr;gap:0;border:1px solid var(--line,#E7E0D0);border-radius:14px;overflow:hidden;background:#fff}
.tvl-grid.as-list .tvl-card{flex-direction:row;align-items:center;gap:12px;padding:8px 12px;border:0;border-top:1px solid #F1ECDF;border-radius:0}
.tvl-grid.as-list .tvl-card:first-child{border-top:0}
.tvl-grid.as-list .tvl-card:hover{transform:none;box-shadow:none;background:#FCFAF5}
.tvl-grid.as-list .tvl-card.picked{transform:none;box-shadow:inset -3px 0 0 #1F6B45;background:#F3FAF6}
.tvl-grid.as-list .tvl-card.picked .tvl-th::after{display:none}
.tvl-grid.as-list .tvl-pick{position:relative;top:auto;right:auto;opacity:1;transform:none;flex:none;width:24px;height:24px}
.tvl-grid.as-list .tvl-tick{width:24px;height:24px;border:1.5px solid #BFB6A6;box-shadow:none}
.tvl-grid.as-list .tvl-th{width:112px;flex:none;border-radius:8px;font-size:20px}
.tvl-grid.as-list .tvl-th .tvl-st{font-size:10px;padding:1px 6px;top:4px;left:4px}
.tvl-grid.as-list .tvl-th .tvl-dur{font-size:10px}
.tvl-grid.as-list .tvl-st.inline{margin:0;flex:none}
.tvl-grid.as-list .tvl-pick ~ .tvl-st.inline{margin:0}
.tvl-vw span{display:inline-flex;align-items:center;gap:5px;padding:2px 10px;border-radius:999px;background:#EEF6F1;color:#1F6B45;font-size:12px;font-weight:600;white-space:nowrap}
.tvl-vw.none span{background:#F5F1E8;color:#7A7363;font-weight:500}
.tvl-grid.as-list .tvl-b{display:grid;grid-template-columns:minmax(0,1fr) auto auto;column-gap:14px;row-gap:3px;padding:0;min-width:0}
.tvl-grid.as-list .tvl-b>*{grid-column:1;min-width:0}
.tvl-grid.as-list .tvl-t{font-size:14px;line-height:1.5}
.tvl-grid.as-list .tvl-vw{grid-column:2;grid-row:1 / span 6;align-self:center}
.tvl-grid.as-list .tvl-acts{grid-column:3;grid-row:1 / span 6;align-self:center;margin:0;padding:0}
/* Phones (owner, 26 Dec 2026): the tick on the picture's corner, «منشور» unsaid (only another status is), and the views with
   the buttons, as icons, on one last line. */
@media (max-width:640px){
.tvl-grid.as-list .tvl-card{align-items:flex-start;gap:10px;padding:12px 10px}
.tvl-grid.as-list .tvl-th{width:96px}
.tvl-grid.as-list:not(.tvl-noimg) .tvl-pick{position:absolute;top:16px;right:14px}
.tvl-bulk{width:calc(100vw - 32px);box-sizing:border-box;bottom:14px;padding:12px}
.tvl-bulk-all{margin-inline-start:auto}
.tvl-bulk-act{flex:1 1 100%}.tvl-bulk-act select,#tvlVal{flex:1 1 100%;min-width:0;max-width:none}
.tvl-go{flex:1;justify-content:center}
.tvl-grid.as-list:not(.tvl-noimg) .tvl-tick{background:rgba(255,255,255,.92);border-color:#fff}
.tvl-grid.as-list .tvl-card .tvl-pick input:checked + .tvl-tick{background:#1F6B45}
.tvl-grid.as-list .tvl-st.st-publish{display:none}
.tvl-grid.as-list .tvl-b{flex:1;grid-template-columns:minmax(0,1fr) auto;column-gap:8px;row-gap:4px}
.tvl-grid.as-list .tvl-b>*{grid-column:1 / -1}
.tvl-grid.as-list .tvl-vw{grid-column:1;grid-row:auto;align-self:center;margin-top:4px}
.tvl-grid.as-list .tvl-acts{grid-column:2;grid-row:auto;gap:6px;margin-top:4px}
.tvl-grid.as-list .tvl-acts .tve-btn{width:34px;height:34px;padding:0;gap:0;font-size:0;justify-content:center;flex:none;margin:0}
.tvl-grid.as-list .tvl-acts .tve-btn i{font-size:16px}
}
.tvl-pick ~ .tvl-st.inline{margin-inline-start:50px}
.tvl-pick:hover .tvl-tick{color:#B8A98A}
.tvl-pick input:checked + .tvl-tick{background:#1F6B45;color:#fff;transform:scale(1.06)}
.tvl-pick input:focus-visible + .tvl-tick{outline:2px solid #3FA36E;outline-offset:2px}
.tvl-grid.picking .tvl-card,.tvl-grid.picking .tvl-card a,.tvl-grid.picking .tvl-card button{cursor:pointer}
.tvl-card.picked{box-shadow:0 0 0 3px #1F6B45,0 14px 30px rgba(31,107,69,.2);transform:translateY(-3px)}
.tvl-card.picked .tvl-th::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(31,107,69,.32),rgba(31,107,69,.08));pointer-events:none}
#tvlPickMode.on{background:#1F6B45;color:#fff;border-color:#1F6B45}
body{padding-bottom:0}`;
	document.head.appendChild(st);
	let valCombo = null, val = '', pickMode = false;
	// «تحديد» in the header: shows the ticks on every card (a touch screen has no hover to show them).
	$('#tvlPickMode').addEventListener('click', () => { pickMode = !(pickMode || picked.size); if (!pickMode) picked.clear(); paint(); });
	let running = false; // a change is being applied: no second one over it
	function paintPicked() {
		const n = picked.size;
		$('#tvlBulk').classList.toggle('on', n > 0);
		$('#tvlGrid').classList.toggle('picking', n > 0 || pickMode);
		$('#tvlPickMode').classList.toggle('on', n > 0 || pickMode);
		if (n) $('#tvlSelN').textContent = n === 1 ? 'مادة واحدة' : n === 2 ? 'مادتان' : `${n} ${n % 100 >= 3 && n % 100 <= 10 ? 'مواد' : 'مادة'}`;
		$('#tvlAll').checked = allOf ? allOf.length > 0 && allOf.every(id => picked.has(id)) : items.length > 0 && items.length >= total && items.every(v => picked.has(v.id));
		$('#tvlApply').disabled = running || !n || !$('#tvlAct').value || (/^(cat|sk|ser-set|kh-set)/.test($('#tvlAct').value) && !val);
	}
	// The value a setting needs (which category, sheikh or series), chosen from a searchable list.
	$('#tvlAct').addEventListener('change', () => {
		const a = $('#tvlAct').value, host = $('#tvlVal');
		host.innerHTML = ''; val = ''; valCombo = null;
		const list = /^cat/.test(a) ? D.cats.map(c => ({ value: String(c.id), label: c.name }))
			: a === 'sk-set' ? D.sheikhs.map(sheikhItem)
			: a === 'ser-set' ? D.seriesList.map(s => ({ value: String(s.id), label: serLabel(s), text: s.name + ' ' + (s.sheikh || '') })) : null;
		// «نقل إلى ختمة»: a name, written or chosen from those already used.
		if (a === 'kh-set') {
			host.innerHTML = `<input type="text" list="tvlKh" autocomplete="off" placeholder="اسم الختمة، مثل: رمضان 1432هـ" style="height:38px;border:0;border-radius:12px;padding:0 12px;font:600 13.5px Cairo,sans-serif;min-width:230px"><datalist id="tvlKh">${(D.khatmas || []).map(n => `<option value="${esc(n)}">`).join('')}</datalist>`;
			host.querySelector('input').addEventListener('input', e => { val = e.target.value.trim(); paintPicked(); });
		}
		if (list) {
			const d = document.createElement('div'); host.appendChild(d);
			// Nothing chosen at first (the list showed its first entry as if chosen, while «تطبيق» waited for a choice).
			const ph = /^cat/.test(a) ? 'اختر التصنيف' : a === 'sk-set' ? 'اختر ' + SK_LABEL : 'اختر السلسلة';
			valCombo = TawhedCombo.create(d, { placeholder: ph, value: '', items: [{ value: '', label: '— ' + ph + ' —' }].concat(list), onChange: v => { val = v; paintPicked(); } });
		}
		paintPicked();
	});
	$('#tvlAll').addEventListener('change', async e => {
		const box = e.target, on = box.checked, my = seq;
		if (!allOf && items.length < total) {
			box.disabled = true; $('#tvlApply').disabled = true; $('#tvlProg').textContent = 'جارٍ تحديد الكل…';
			let ids = null;
			try { ids = await allIds(); } catch (err) { $('#tveNotice').innerHTML = `<div class="tve-notice bad">تعذّر تحديد الكل: ${esc(err.message || '')}</div>`; }
			box.disabled = false; $('#tvlProg').textContent = '';
			if (!ids || my !== seq) { paintPicked(); return; } // failed, or another list was asked for meanwhile
			allOf = ids;
		}
		(allOf || items.map(v => v.id)).forEach(id => (on ? picked.add(id) : picked.delete(id)));
		paint();
	});
	$('#tvlNone').addEventListener('click', () => { picked.clear(); pickMode = false; paint(); });
	$('#tvlApply').addEventListener('click', async () => {
		const a = $('#tvlAct').value, ids = [...picked], opt = $('#tvlAct').selectedOptions[0];
		const name = a === 'kh-set' ? val : valCombo && val ? ((/^cat/.test(a) ? D.cats : a === 'sk-set' ? D.sheikhs : D.seriesList).find(x => String(x.id) === String(val)) || {}).name || '' : '';
		if (/^all-/.test(a)) {
			if (!(await A.ask({ title: `${opt.textContent}؟`, text: 'يشمل كل فيديو من يوتيوب له نسخة على المساحة، لا المحدد وحده، ويمكن الرجوع عنه.' }))) return;
			$('#tvlApply').disabled = true;
			try {
				const r = await api({ path: '/tawhed/v1/video-source', method: 'POST', data: { copy: a === 'all-copy' } });
				picked.clear(); pickMode = false; reload();
				$('#tveNotice').innerHTML = `<div class="tve-notice good"><i class="ti ti-circle-check"></i> ${r.count ? `«${esc(opt.textContent)}»: ${many(r.count)}.` : 'لا فيديو له نسخة على المساحة بعد.'}</div>`;
			} catch (e) { $('#tveNotice').innerHTML = `<div class="tve-notice bad">تعذّر: ${esc(e.message || '')}</div>`; $('#tvlApply').disabled = false; }
			return;
		}
		if (!(await A.ask({ title: `${opt.textContent}${name ? ': ' + name : ''}`, text: `يُطبَّق على ${many(ids.length)}.${a === 'trash' ? '\nتذهب إلى المحذوفات، ويمكن استرجاعها منها.' : ''}`, ok: a === 'trash' ? 'نقل إلى المحذوفات' : 'تطبيق', danger: a === 'trash' }))) return;
		if (running) return; running = true;
		const btn = $('#tvlApply'), prog = $('#tvlProg'), fails = [], shown = new Set(items.map(v => v.id));
		btn.disabled = true;
		let done = 0, known;
		const guard = e => { e.preventDefault(); e.returnValue = ''; };
		if (ids.length > 24) prog.textContent = 'جارٍ التجهيز…';
		try { known = await details(ids); }
		catch (e) { running = false; prog.textContent = ''; btn.disabled = false; $('#tveNotice').innerHTML = `<div class="tve-notice bad">لم يتغير شيء. تعذّرت قراءة المواد المحددة: ${esc(e.message || '')}</div>`; return; }
		window.addEventListener('beforeunload', guard);
		// Four at a time (owner, 13 Dec 2026: «بطيئة»): the wait is about a quarter, and the server is never sent more.
		const one = async id => {
			const v = known.get(id) || { id };
			try {
				if (!known.has(id)) throw new Error('لم تعد موجودة، أو لا تملك تعديلها');
				if (a === 'trash') {
					await api({ path: `/wp/v2/${D.type}/${id}`, method: 'DELETE' });
					items = items.filter(x => x.id !== id); total--; picked.delete(id);
				} else {
					const data = {}, cur = (k) => (v[k] || []).map(Number);
					if (/^src-/.test(a)) {
						const m = v.meta && !v.quick ? v.meta : (await api({ path: `/wp/v2/${D.type}/${id}?context=edit&_fields=meta` })).meta || {};
						if (m.tawhed_media_kind !== 'youtube' || !m.tawhed_alt_url) throw new Error('ليست له نسخة على المساحة مع يوتيوب');
						data.meta = { tawhed_alt_on: a === 'src-copy' };
					}
					if (a === 'cat-add') data[D.catTax] = [...new Set(cur(D.catTax).concat(+val))];
					if (a === 'cat-set') data[D.catTax] = [+val];
					if (a === 'cat-rm') data[D.catTax] = cur(D.catTax).filter(x => x !== +val);
					if (a === 'sk-set') data.tawhed_sheikh = [+val];
					if (a === 'ser-set') {
						data.tawhed_series = [+val];
						// No lesson number yet: the one in its file's name («01 طلب العلم.mp3», «005.mp3») (owner, 13 Dec 2026: lessons
						// made from a folder without their series could be put in it again in their order).
						const m = v.meta || {};
						if (!+m.tawhed_series_order || !cur('tawhed_series').length) { // a number left from a series it is not in any more does not count
							let file = ''; try { file = decodeURIComponent(new URL(m.tawhed_media_url || '').pathname.split('/').pop()); } catch (_) {}
							const n = +((file.match(/^\s*(\d{1,4})(?!\d)/) || file.replace(/\.[a-z0-9]+$/i, '').match(/(\d{1,4})\D*$/) || [])[1] || 0);
							if (n || +m.tawhed_series_order) data.meta = { tawhed_series_order: n };
						}
					}
					if (a === 'ser-rm') { data.tawhed_series = []; data.meta = { tawhed_series_order: 0 }; }
					if (a === 'st-publish') data.status = 'publish';
					if (a === 'st-draft') data.status = 'draft';
					if (a === 'kh-set' || a === 'kh-rm') data.meta = { tawhed_khatma: a === 'kh-set' ? val : '' };
					await api({ path: `/wp/v2/${D.type}/${id}`, method: 'POST', data });
					if (data.meta) { v.meta = Object.assign({}, v.meta, data.meta); delete data.meta; }
					Object.assign(v, data);
				}
			} catch (err) { fails.push(`${(v.title && (v.title.raw || v.title.rendered)) || id}: ${err.message || ''}`); }
			done++;
			prog.textContent = `تم ${done} من ${ids.length}`;
		};
		let next = 0;
		await Promise.all(Array.from({ length: Math.min(4, ids.length) }, async () => { while (next < ids.length) await one(ids[next++]); }));
		window.removeEventListener('beforeunload', guard);
		// The bar goes away with the ticks: the result is said above the list.
		prog.textContent = '';
		if (a === 'kh-set' && val && !(D.khatmas || []).includes(val)) (D.khatmas = D.khatmas || []).push(val);
		$('#tveNotice').innerHTML = fails.length
			? `<div class="tve-notice bad">تم على ${many(done - fails.length)}، وتعذّر على ${fails.length}:<br>${fails.map(esc).join('<br>')}</div>`
			: `<div class="tve-notice good"><i class="ti ti-circle-check"></i> «${esc(opt.textContent)}${name ? ': ' + esc(name) : ''}» على ${many(ids.length)}.</div>`;
		$('#tveNotice').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
		running = false; btn.disabled = false;
		if (!fails.length) { picked.clear(); pickMode = false; }
		if (ids.some(id => !shown.has(id))) { if (idx) await freshIndex(); reload(true); } else paint(); // items off the screen changed: the list is read again
	});
	$('#tvlGrid').innerHTML = '<div class="tvl-empty">جارٍ التحميل…</div>';
	$('#tvlMore').addEventListener('click', () => { page++; load(); });
	$('#tvlGrid').addEventListener('change', e => {
		const c = e.target.closest('[data-pick]'); if (!c) return;
		const id = +c.dataset.pick;
		c.checked ? picked.add(id) : picked.delete(id);
		c.closest('.tvl-card').classList.toggle('picked', c.checked);
		paintPicked();
	});
	// While selecting (owner's request, 11 Dec 2026): a click anywhere on a card selects or unselects it, its links and
	// buttons included; a card opens again only once selection is over (no card ticked, «تحديد» off).
	$('#tvlGrid').addEventListener('click', e => {
		if (!(pickMode || picked.size)) return;
		const card = e.target.closest('.tvl-card'); if (!card || e.target.closest('.tvl-pick')) return;
		e.preventDefault(); e.stopPropagation();
		const c = card.querySelector('[data-pick]'); if (!c) return;
		c.checked = !c.checked; c.dispatchEvent(new Event('change', { bubbles: true }));
	}, true);
	$('#tvlGrid').addEventListener('click', async e => {
		const b = e.target.closest('[data-del]'); if (!b) return;
		const v = items.find(x => x.id === +b.dataset.del);
		if (!(await A.ask({ title: `حذف «${(v && (v.title.raw || v.title.rendered)) || 'المادة'}»؟`, text: 'تُنقل إلى المحذوفات، ويمكن استرجاعها منها.', ok: 'حذف', danger: true }))) return;
		b.disabled = true;
		try {
			await api({ path: `/wp/v2/${D.type}/${b.dataset.del}`, method: 'DELETE' });
			const id = +b.dataset.del;
			items = items.filter(x => x.id !== id); hits = hits.filter(x => x !== id); picked.delete(id); total--; paint(); if (idx) freshIndex();
		} catch (err) { b.disabled = false; $('#tveNotice').innerHTML = `<div class="tve-notice bad">تعذّر الحذف: ${esc(err.message || '')}</div>`; }
	});
	load();
	// Cards or rows (owner, 13 Dec 2026): the button in the header, remembered for each section.
	function paintView() {
		const g = root.querySelector('#tvlGrid'); if (g) g.classList.toggle('as-list', view === 'list');
		root.querySelectorAll('.tvl-view [data-view]').forEach(b => { b.classList.toggle('on', b.dataset.view === view); b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'); });
	}
	root.querySelector('.tvl-view').addEventListener('click', e => { const b = e.target.closest('[data-view]'); if (!b) return; view = b.dataset.view; try { localStorage.setItem(VIEW, view); } catch (_) {} paintView(); });
	paintView();
})();
