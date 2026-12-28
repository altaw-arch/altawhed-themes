/* Importer from a sheikh's old WordPress site (its address is typed on the screen):
   address → map its categories → scan, check the links and review → import (published, or drafts where something is missing).
   All reading and parsing happens in the browser. Requests to the old site are sequential, 20 posts per page,
   at least 300ms apart, retried with backoff; the scan is saved in IndexedDB so it can stop and resume.
   Every item gets the site's sheikh on the server (inc/site-sheikh.php): nothing here asks for one.
   Nothing is invented: what cannot be found is left empty and flagged. */
(function () {
	const D = window.TAWHED_IMP, A = window.TawhedAdmin, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A) return;
	const { api, esc, SURAHS } = A;
	// A link from the old site opens only as a web address (security review, 12 Dec 2026: «javascript:» there would run here).
	const webUrl = u => (/^https?:\/\//i.test(String(u || '')) ? u : '#');
	const SEC = D.sections;
	const PAUSE = 300, PER_PAGE = 20, CHECK_BATCH = 4;
	const sleep = ms => new Promise(r => setTimeout(r, ms));
	const $ = s => root.querySelector(s);
	const $$ = s => Array.from(root.querySelectorAll(s));

	/* ---------- Arabic text helpers ---------- */
	const AR_DIGITS = s => String(s || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
	const norm = s => AR_DIGITS(s).replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
		.replace(/[«»"“”'‘’()\[\]]/g, ' ').replace(/\s+/g, ' ').trim().toLowerCase();
	const decoder = document.createElement('textarea');
	const decode = s => { decoder.innerHTML = String(s || ''); return decoder.value; };
	// "صوتيات صوتيات" (an old theme's icon label + name) → "صوتيات"
	const cleanName = n => {
		n = decode(n).replace(/\s+/g, ' ').trim();
		const w = n.split(' ');
		if (w.length % 2 === 0) { const h = w.length / 2; if (w.slice(0, h).join(' ') === w.slice(h).join(' ')) return w.slice(0, h).join(' '); }
		return n;
	};
	// "عنوان - د. فلان" / "عنوان l الشيخ فلان": the sheikh's name written after the title is dropped (the site has one sheikh).
	const SHEIKH_TAIL = /^(?:فضيلة\s+)?(?:الشيخ\s+الدكتور|الشيخ\s+د\s*[.\/]|الشيخ|الدكتور|د\s*[.\/])\s*\S+\s+\S+/;
	function splitTitle(raw) {
		const parts = raw.split(/\s+(?:l|\||–|-|ـ)\s+/);
		for (let i = parts.length - 1; i > 0; i--) if (SHEIKH_TAIL.test(parts[i].trim())) return parts.slice(0, i).join(' - ').trim();
		return raw.trim();
	}

	/* ---------- Links ---------- */
	function detect(url) {
		let u; try { u = new URL(url); } catch (_) { return { kind: 'unknown' }; }
		if (!/^https?:$/.test(u.protocol)) return { kind: 'unknown' };
		const m = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/)([\w-]{11})/i);
		if (m) return { kind: 'youtube', yt: m[1], short: /\/shorts\//i.test(url) };
		const ext = (u.pathname.split('.').pop() || '').toLowerCase();
		const map = { mp4: 'video', webm: 'video', m3u8: 'video', mp3: 'audio', m4a: 'audio', ogg: 'audio', wav: 'audio', pdf: 'pdf' };
		return map[ext] ? { kind: map[ext], ext } : { kind: 'unknown' };
	}
	const KIND_LABEL = { youtube: 'يوتيوب', video: 'ملف فيديو', audio: 'ملف صوتي', pdf: 'PDF' };
	const fileName = url => { try { return decodeURIComponent(new URL(url).pathname.split('/').pop()); } catch (_) { return url; } };
	const hostOf = url => { try { return new URL(url).host.replace(/^www\./, ''); } catch (_) { return ''; } };
	const SELF = hostOf(D.source) && hostOf(D.source) === hostOf(D.home);

	/* ---------- Storage: scan results in IndexedDB (they can be thousands, with text), so the work can resume ---------- */
	const DB = (() => {
		let p;
		const open = () => p || (p = new Promise((res, rej) => {
			const r = indexedDB.open('tawhed-importer', 1);
			r.onupgradeneeded = () => { r.result.createObjectStore('items', { keyPath: 'id' }); r.result.createObjectStore('kv'); };
			r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error);
		}));
		const tx = async (store, mode, fn) => {
			const d = await open();
			return new Promise((res, rej) => {
				const t = d.transaction(store, mode), req = fn(t.objectStore(store));
				t.oncomplete = () => res(req && 'result' in req ? req.result : undefined);
				t.onerror = () => rej(t.error);
			});
		};
		return {
			put: items => tx('items', 'readwrite', s => { items.forEach(i => s.put(i)); }),
			all: () => tx('items', 'readonly', s => s.getAll()),
			clear: () => tx('items', 'readwrite', s => s.clear()),
			get: k => tx('kv', 'readonly', s => s.get(k)),
			set: (k, v) => tx('kv', 'readwrite', s => s.put(v, k)),
		};
	})();

	/* ---------- Reading the old site ---------- */
	// form: «q» = <site>/?rest_route=/wp/v2/… (what the old sites answer), «json» = <site>/wp-json/wp/v2/…
	const Src = { mode: 'direct', form: 'q', directOk: false, proxyOk: false, proxyFailed: false, lastAt: 0 };
	let run = null; // the running scan/check/import: { stop: bool }
	const srcUrl = (route, params) => Src.form === 'json'
		? D.source + 'wp-json' + route + '?' + new URLSearchParams(params || {})
		: D.source + '?' + new URLSearchParams(Object.assign({ rest_route: route }, params || {}));
	const status = e => +((e && e.status) || (e && e.data && e.data.status) || 0);
	async function getDirect(url) {
		const ctl = new AbortController(), timer = setTimeout(() => ctl.abort(), 60000);
		try {
			const r = await fetch(url, { credentials: 'omit', signal: ctl.signal }); // another site: no cookies are sent
			if (!r.ok) { const e = new Error('HTTP ' + r.status); e.status = r.status; try { const b = await r.json(); e.code = b.code; } catch (_) {} throw e; }
			let body;
			try { body = await r.json(); } catch (_) { throw Object.assign(new Error('الرد ليس من واجهة ووردبريس'), { notJson: true }); }
			return { body, total: +r.headers.get('X-WP-Total') || 0, totalPages: +r.headers.get('X-WP-TotalPages') || 0 };
		} finally { clearTimeout(timer); }
	}
	const getProxy = url => api({ path: '/tawhed/v1/importer/proxy?url=' + encodeURIComponent(url) });
	async function src(route, params, onWait) {
		let wait = 2000;
		for (let i = 0; ; i++) {
			if (run && run.stop) throw Object.assign(new Error('أُوقف'), { stopped: true });
			const gap = Src.lastAt + PAUSE - Date.now();
			if (gap > 0) await sleep(gap);
			Src.lastAt = Date.now();
			const url = srcUrl(route, params);
			try {
				const r = Src.mode === 'proxy' ? await getProxy(url) : await getDirect(url);
				if (Src.mode === 'direct') Src.directOk = true; else Src.proxyOk = true;
				paintSrc();
				return r;
			} catch (e) {
				Src.lastAt = Date.now();
				const st = status(e);
				// A site that does not answer ?rest_route= (an HTML page or 404 before anything worked): the /wp-json/ form, once.
				if (Src.mode === 'direct' && !Src.directOk && Src.form === 'q' && (e.notJson || st === 404)) { Src.form = 'json'; continue; }
				if (st === 400 && e.code === 'rest_post_invalid_page_number') throw e;
				if (st >= 400 && st < 500 && ![408, 429].includes(st) && !(Src.mode === 'proxy' && e.code === 'tawhed_proxy')) throw e;
				// The browser has not managed to read the site itself yet (CORS or network): try the server proxy once.
				if (Src.mode === 'direct' && !Src.directOk && !Src.proxyFailed && (e instanceof TypeError || e.notJson)) { Src.mode = 'proxy'; Src.form = 'q'; continue; }
				// The proxy cannot reach the site either: go back to the browser and keep retrying with pauses.
				if (Src.mode === 'proxy' && !Src.proxyOk && e.code === 'tawhed_proxy') { Src.proxyFailed = true; Src.mode = 'direct'; }
				if (i >= 6) throw e;
				onWait && onWait(`الموقع الحالي بطيء أو لا يستجيب، إعادة المحاولة بعد ${Math.round(wait / 1000)} ث…`);
				await sleep(wait); wait = Math.min(60000, wait * 2.5);
			}
		}
	}

	/* ---------- State ---------- */
	let M = Object.assign({}, D.mapping); // old category id → mapping row
	let CATS = Object.keys(M).length ? Object.entries(M).map(([id, r]) => ({ id: +id, name: r.name, path: r.path, parent: r.parent, count: r.count })) : [];
	let ITEMS = new Map(); // old post id → scanned item
	let SCAN = { page: 0, totalPages: 0, total: 0, done: false };
	let CHECKS = {}; // media URL → { ok: true|false|null, code, fixed, by }
	let PAGES = []; // the old site's pages that matter (the sheikh's biography)
	let LOG = [];
	const catById = id => CATS.find(c => c.id === +id);
	let VERSION = 0; // raised whenever the items or the mapping change (series orders are cached by it)
	const changed = () => { VERSION++; };

	/* ---------- Step 1: suggestions ---------- */
	const SECTION_WORDS = [
		['article', /مفرغ|مقالات|مقال|كتابات|بقلم|مدونه|ابحاث|بحوث|خواطر/],
		['video', /مرئيات|مرئي|فيديو|مقاطع/],
		['recitation', /تلاوات|تلاوه|قرانيه/],
		['consult', /فتاوي|فتوي|استشارات|استشاره/],
		['book', /^كتب|كتب$|مكتبه|مؤلفات|^الكتب/],
		['audio', /صوتيات|صوتي|دروس|محاضرات|خطب/],
	];
	const sectionOf = name => {
		const n = norm(name);
		if (/بقلم المشرف/.test(n)) return SEC.msh ? 'msh' : 'article';
		const hit = SECTION_WORDS.find(([k, re]) => SEC[k] && re.test(n));
		return hit ? hit[0] : '';
	};
	// A series by its name: «شرح كتاب …», «تفسير سورة …», «سلسلة …»…
	const SERIES_NAME = /^(شرح|تفسير|قراءه|سلسله|دوره|تلخيص|مختصر|التعليق علي|دروس في)\s/;
	const ancestors = c => { const out = []; let p = catById(c.parent); while (p && out.length < 10) { out.push(p); p = catById(p.parent); } return out; };
	const findTerm = (list, name) => (list || []).find(t => norm(t.name) === norm(name));
	// The category of a section from an old category's name: «فتاوى الزكاة» → «الزكاة»; the section's own name → none.
	function catFor(row, section, name) {
		row.cat = 0; row.catNew = '';
		const tax = section && SEC[section].catTax;
		if (!tax) return;
		const label = name.replace(/^(فتاوى|فتاوي|فتوى|استشارات|صوتيات|مرئيات|مقالات|كتب|مقاطع|كتابات|دروس)\s+/, '').trim();
		if (!label || label.split(' ').length === 1 && sectionOf(label) || /بقلم المشرف/.test(norm(label))) return; // «فتاوى», «صوتيات», «مقاطع»
		const t = findTerm(D.cats[tax], label);
		if (t) row.cat = t.id; else row.catNew = label;
	}
	const blankRow = c => ({ role: 'ignore', section: '', cat: 0, catNew: '', short: false, series: 0, seriesNew: '', name: c.name, path: c.path, parent: c.parent, count: c.count });
	function asSeries(row, name) {
		row.role = 'series';
		const t = findTerm(D.seriesList, name);
		if (t) { row.series = t.id; row.seriesNew = ''; } else { row.series = 0; row.seriesNew = name; }
		return row;
	}
	// numbered: the share of the category's titles that number their lessons (read before, for names without a section word).
	function suggest(c, numbered) {
		const row = blankRow(c), n = norm(c.name);
		if (!c.count || /^(uncategorized|غير مصنف)$/.test(n)) return row;
		const sec = sectionOf(c.name);
		if (sec) {
			row.role = 'section'; row.section = sec;
			if (sec === 'video' && /مقاطع/.test(n)) row.short = true;
			catFor(row, sec, c.name);
			return row;
		}
		if (SERIES_NAME.test(n) || (numbered || 0) >= 0.6 && c.count >= 2) return asSeries(row, c.name);
		return row;
	}

	/* ---------- Series: the order of the lessons and a picture shared by all of them ---------- */
	const ORD = { 'الاول': 1, 'الثاني': 2, 'الثالث': 3, 'الرابع': 4, 'الخامس': 5, 'السادس': 6, 'السابع': 7, 'الثامن': 8, 'التاسع': 9, 'العاشر': 10 };
	function orderFromTitle(title) {
		const t = norm(title);
		let m = t.match(/(?:الدرس|الحلقه|المجلس|المحاضره|اللقاء|الجزء|الشريط|درس|حلقه|مجلس|محاضره)\s*(?:رقم\s*)?(\d+)/);
		if (m) return [+m[1], true];
		m = t.match(/(?:الدرس|الحلقه|المجلس|المحاضره|اللقاء|الجزء)\s+(الاول|الثاني|الثالث|الرابع|الخامس|السادس|السابع|الثامن|التاسع|العاشر)(?!\s+عشر)/);
		if (m) return [ORD[m[1]], true];
		m = AR_DIGITS(decode(title)).match(/\(\s*(\d+)\s*\)\s*$/); // "شرح العقيدة الطحاوية (3)"
		if (m) return [+m[1], true];
		m = t.match(/(\d+)\s*$/) || t.match(/^\s*(\d+)\s*[-–.:]/);
		if (m && +m[1] > 0 && +m[1] < 1000) return [+m[1], false];
		return [0, false];
	}
	const seriesRowOf = it => { for (const id of it.cats) { const r = M[id]; if (r && r.role === 'series') return [id, r]; } return null; };
	let SER = { v: -1, order: new Map(), how: new Map(), image: new Map() };
	// For every series: lesson → its place. The titles' numbers when every lesson has one, each different («… (5)»);
	// else, the same rule as the site's pages (tawhed_lessons_title_order() in data.php): every title has numbers, all
	// different, under one running name → in the order of those numbers; else by date, oldest first.
	function seriesInfo() {
		if (SER.v === VERSION) return SER;
		const groups = new Map();
		for (const it of ITEMS.values()) { const s = seriesRowOf(it); if (s) { const g = groups.get(s[0]) || []; g.push(it); groups.set(s[0], g); } }
		const order = new Map(), how = new Map(), image = new Map();
		for (const [sid, list] of groups) {
			list.sort((a, b) => (a.date || '').localeCompare(b.date || '') || a.id - b.id);
			const nums = list.map(it => orderFromTitle(it.title));
			const uniq = new Set(nums.map(x => x[0]));
			let byNum = nums.every(x => x[0] > 0 && x[1]) && uniq.size === list.length;
			if (byNum) { list.forEach((it, i) => order.set(it.id, nums[i][0])); how.set(sid, 'title'); }
			else {
				const tu = list.map(it => (AR_DIGITS(it.title).match(/\d+/g) || []).map(Number));
				const pf = list.map(it => AR_DIGITS(it.title).split(/\d/)[0].replace(/[\s\[\(\-–—:،"“”«»]+$/, '').trim());
				const count = {}; pf.forEach(p => { count[p] = (count[p] || 0) + 1; });
				const top = Object.keys(count).sort((a, b) => count[b] - count[a])[0] || '';
				const ok = tu.every(x => x.length) && new Set(tu.map(x => x.join('.'))).size === list.length && top.length >= 6 && count[top] >= list.length * 0.9;
				const cmp = (a, b) => { for (let k = 0; k < Math.max(a.length, b.length); k++) { const x = a[k] ?? -1, y = b[k] ?? -1; if (x !== y) return x - y; } return 0; };
				const idx = list.map((_, i) => i);
				if (ok) idx.sort((a, b) => cmp(tu[a], tu[b]));
				idx.forEach((i, place) => order.set(list[i].id, place + 1));
				how.set(sid, ok ? 'title' : 'date');
			}
			// One picture on (nearly) every lesson: it is the series' picture, not each lesson's.
			const fm = {}; list.forEach(it => { if (it.fm && !it.fmIcon) fm[it.fm] = (fm[it.fm] || 0) + 1; });
			const best = Object.keys(fm).sort((a, b) => fm[b] - fm[a])[0];
			if (best && list.length >= 2 && fm[best] >= list.length * 0.8) image.set(sid, +best);
		}
		SER = { v: VERSION, order, how, image };
		return SER;
	}

	/* ---------- Link checks ---------- */
	const ARCHIVE = D.archive;
	const archiveOf = url => { try { const p = new URL(url).pathname, at = p.indexOf('/media/'); if (at < 0) return ''; const alt = ARCHIVE + p.slice(at + 7).replace(/^\/+/, ''); return alt === url ? '' : alt; } catch (_) { return ''; } };
	// The link that will be used: the archive's copy when the original is broken and the copy answers.
	const liveUrl = url => { const c = CHECKS[url]; return c && c.ok === false && c.fixed ? c.fixed : url; };

	/* ---------- Resolving one item against the current mapping ---------- */
	function resolve(it) {
		const rows = it.cats.map(id => [id, M[id]]).filter(([, r]) => r && r.role !== 'ignore');
		const issues = it.parseError ? [['bad', 'تعذّرت قراءة نص المنشور: ' + it.parseError]] : [];
		const L = it.links;
		const has = k => L.some(l => l.kind === k);
		const first = k => L.find(l => l.kind === k) || null;
		const sr = rows.find(([, r]) => r.role === 'series');
		let secRows = rows.filter(([, r]) => r.role === 'section' && r.section && SEC[r.section]);
		// The most specific category wins over its parent.
		secRows = secRows.filter(([id]) => !secRows.some(([o]) => o !== id && catById(o) && ancestors(catById(o)).some(a => a.id === +id)));
		const secs = [...new Set(secRows.map(([, r]) => r.section))];
		let section = '', series = null, twin = null;
		if (sr) {
			const r = sr[1];
			series = r.series ? { id: r.series } : r.seriesNew ? { name: r.seriesNew } : null;
			// A lesson goes where its media is: a sound file → الصوتيات (with its video beside it when it has one), else a video.
			section = has('audio') ? 'audio' : (has('youtube') || has('video')) ? 'video' : (secs.find(s => SEC[s].series) || '');
			if (!section) issues.push(['bad', 'درس بلا صوت ولا فيديو']);
			if (section === 'audio' && has('youtube') && SEC.video) twin = first('youtube');
		} else if (secs.length) {
			section = secs.length > 1 && secs.includes(M[it.cats[0]] && M[it.cats[0]].section) ? M[it.cats[0]].section : secs[0];
			if (secs.length > 1) issues.push(['warn', 'في أكثر من قسم: ' + secs.map(s => SEC[s].plural).join('، ')]);
		}
		if (!section) return { section: '', issues: issues.concat([['bad', 'لا قسم له في الربط']]), cats: [], attachments: [], fields: {} };
		// Where the media says otherwise: a sound file without a video goes to الصوتيات, a video without a sound file to
		// المرئيات, a post with both to المرئيات (the video, with its sound file attached), a PDF with little text to الكتب.
		if (!series) {
			if (section === 'video' && has('audio') && !has('youtube') && !has('video') && SEC.audio) { section = 'audio'; issues.push(['warn', 'نُقل إلى الصوتيات لأنه ملف صوتي']); }
			else if (section === 'audio' && !has('audio') && (has('youtube') || has('video')) && SEC.video) { section = 'video'; issues.push(['warn', 'نُقل إلى المرئيات لأنه فيديو']); }
			else if (section === 'audio' && has('audio') && has('youtube') && SEC.video) { section = 'video'; issues.push(['warn', 'فيه صوت ويوتيوب: مادة مرئية والصوت مرفق بها']); }
			else if ((section === 'article' || section === 'msh') && has('pdf') && (it.desc || '').length < 400 && SEC.book) { section = 'book'; issues.push(['warn', 'نُقل إلى الكتب لأنه ملف PDF']); }
		}
		const S = SEC[section];
		// Categories of the chosen section (from every row of that section).
		const cats = [];
		for (const [, r] of secRows) if (r.section === section && S.catTax) { if (r.cat) cats.push({ id: r.cat }); else if (r.catNew) cats.push({ name: r.catNew }); }
		const short = section === 'video' && rows.some(([, r]) => r.short);

		// The link
		const pick = kinds => { for (const k of kinds) { const l = first(k); if (l) return l; } return null; };
		let media = null;
		if (S.media === 'video') media = pick(['youtube', 'video']);
		else if (S.media === 'audio') media = pick(['audio', 'youtube']);
		else if (S.media === 'pdf') media = pick(['pdf']);
		else if (S.media === 'av') media = pick(['audio', 'youtube', 'video']);
		if (!media && S.media !== 'none' && S.media !== 'av') issues.push(['bad', 'لا رابط']);
		if (media && section === 'consult') issues.push(['warn', 'استشارة مسجّلة (' + KIND_LABEL[media.kind] + ')']);
		let attachments = S.attach ? L.filter(l => l !== media && l !== twin && (l.kind === 'pdf' || l.kind === 'audio')).map(l => ({ title: l.kind === 'audio' ? (l.text && !/^https?:/.test(l.text) ? l.text : 'التسجيل الصوتي') : (l.text || fileName(l.url)), url: l.url, kind: l.kind })) : [];
		const unused = L.filter(l => l !== media && l !== twin && !attachments.some(a => a.url === l.url) && !(media && l.kind === 'youtube' && media.kind !== 'youtube' && twin));
		if (unused.length) issues.push(['warn', `روابط أخرى لن تُستورد (${unused.length}): ` + unused.map(l => KIND_LABEL[l.kind]).join('، ')]);
		if (twin) issues.push(['ok', 'درس بالوضعين: استماع ومشاهدة']);

		// The links' checks: a broken link fixed from the archive is used and noted; a broken one makes a draft.
		const checkOf = (l, label) => {
			if (!l || l.kind === 'youtube') return l;
			const c = CHECKS[l.url];
			if (!c) { issues.push(['warn', label + 'لم يُفحص بعد']); return l; }
			if (c.ok === true) return l;
			if (c.ok === false && c.fixed) { issues.push(['fix', label + 'أُصلح الرابط من الأرشيف']); return Object.assign({}, l, { url: c.fixed, from: l.url }); }
			if (c.ok === false) { issues.push(['bad', label + 'الرابط لا يعمل' + (c.code ? ` (${c.code})` : '')]); return l; }
			issues.push(['warn', label + 'تعذّر فحص الرابط']);
			return l;
		};
		media = checkOf(media, '');
		attachments = attachments.map(a => { const c = CHECKS[a.url]; return c && c.ok === false && c.fixed ? Object.assign({}, a, { url: c.fixed }) : a; });

		// Image: the item's own featured image (never the small PDF icon); else an image inside it; YouTube's picture last.
		// A picture shared by (nearly) all the lessons of a series becomes the series' picture.
		let image = null;
		const info = series && sr ? seriesInfo() : null;
		if (S.image) {
			if (it.fmUrl && !it.fmIcon) {
				image = { key: 'm' + it.fm, url: it.fmUrl, thumb: it.fmThumb || it.fmUrl };
				if (info && info.image.get(sr[0]) === it.fm) { image.series = true; issues.push(['ok', 'صورة السلسلة']); }
			} else if (it.contentImg) { image = { key: it.contentImg, url: it.contentImg, thumb: it.contentImg }; issues.push(['warn', 'الصورة من داخل المحتوى']); }
			else if (media && media.kind === 'youtube') { const u = `https://i.ytimg.com/vi/${media.yt}/hqdefault.jpg`; image = { key: u, url: u, thumb: u }; issues.push(['warn', 'صورة يوتيوب بديلة']); }
			else if (media && media.kind === 'pdf') issues.push(['warn', 'الغلاف من أول صفحة في الملف']);
			else if (!series) issues.push(['warn', 'بلا صورة مصممة (تُعرض الصورة البديلة)']);
			if (it.fm && !it.fmUrl && it.fmMissing) issues.push(['warn', 'الصورة البارزة غير موجودة في الموقع الحالي']);
		}

		// Section fields, only from what is written
		const fields = {};
		if (section === 'recitation' && A.recDetect) {
			const d = A.recDetect(it.title);
			if (d.surahs.length) { fields.tawhed_surah = d.surahs[0]; fields.tawhed_surahs = d.surahs.join(','); }
			if (d.kind) fields.tawhed_rec_kind = d.kind;
			if (d.riwaya) fields._riwaya = d.riwaya;
			if (d.kind === null) issues.push(['bad', 'السورة غير معروفة']);
		}
		if (section === 'book') {
			// The author: written in the book's description («تأليف: …»), else the site's sheikh (his own site's books).
			const written = authorIn(it.desc);
			if (written) { fields.tawhed_author = written; issues.push(['warn', 'المؤلف من نص الوصف: ' + written]); }
			else if (D.sheikh) fields.tawhed_author = D.sheikh.name;
			else issues.push(['bad', 'المؤلف غير معروف']);
		}
		let question = '', body = it.desc;
		if (section === 'consult') {
			question = it.qa ? it.qa.q : '';
			body = it.qa ? it.qa.a : it.html;
			if (!it.qa) issues.push(['bad', 'لا نص منفصل للسؤال: النص كله في الجواب']);
			else if (!it.qa.a && !media) issues.push(['bad', 'لا جواب مكتوب ولا تسجيل']);
		} else if (S.richBody) body = it.html;
		if ((section === 'article' || section === 'msh') && !(it.desc || '').trim()) issues.push(['bad', 'المقال بلا نص']);

		let order = 0;
		if (series && info) {
			order = info.order.get(it.id) || 0;
			if (info.how.get(sr[0]) === 'date') issues.push(['warn', 'ترتيبه في السلسلة بالتاريخ: ' + order]);
		}
		const dup = D.imported[it.id];
		if (dup) issues.unshift(['done', dup[2] === 'trash' ? 'مستورد ثم حُذف' : 'مستورد سابقًا']);
		return { section, title: it.title, cats, series, order, media, twin, short: short || !!(media && media.short), attachments, image, fields, question, body, issues, dup };
	}

	/* ---------- Parsing one old post ---------- */
	// Elementor's parts that are the old site's frame, not the post's text.
	const JUNK = ['script', 'style', 'noscript', 'svg', 'form', 'input', 'button', 'select', 'textarea', 'nav',
		'.elementor-widget-spacer', '.elementor-widget-divider', '.elementor-widget-social-icons', '.elementor-widget-share-buttons',
		'.elementor-widget-nav-menu', '.elementor-widget-search', '.elementor-widget-search-form', '.elementor-widget-posts',
		'.elementor-widget-post-info', '.elementor-widget-theme-post-title', '.elementor-widget-post-navigation', '.elementor-widget-button',
		'.elementor-widget-sitemap', '.elementor-screen-only', '.elementor-icon', '.screen-reader-text', '.post-views', '.sharedaddy'].join(',');
	function cleanHTML(box, dropUrls) {
		box.querySelectorAll(JUNK + ',iframe,audio,video,object,embed,figure.wp-block-embed,figure.wp-block-audio,figure.wp-block-video,.wp-block-file,.elementor-widget-video,.elementor-widget-audio').forEach(n => n.remove());
		box.querySelectorAll('a[href]').forEach(a => { if (dropUrls.has(a.href) || dropUrls.has(a.getAttribute('href'))) { if (a.querySelector('img') || !a.textContent.trim() || /^https?:/.test(a.textContent.trim())) a.remove(); else a.replaceWith(...a.childNodes); } });
		box.querySelectorAll('img[data-src]').forEach(i => { if (!/^https?:/.test(i.getAttribute('src') || '')) i.setAttribute('src', i.getAttribute('data-src')); });
		box.querySelectorAll('img').forEach(i => { const w = +i.getAttribute('width') || parseInt((i.getAttribute('style') || '').match(/width:\s*(\d+)px/)?.[1] || '0', 10); if (w && w <= 80) i.remove(); });
		box.querySelectorAll('*').forEach(el => {
			for (const at of Array.from(el.attributes)) if (!['href', 'src', 'alt', 'title', 'colspan', 'rowspan'].includes(at.name)) el.removeAttribute(at.name);
		});
		box.querySelectorAll('span,div,font,section,article,header,footer,main,figure').forEach(el => { if (el.tagName !== 'FIGURE' || !el.querySelector('img')) el.replaceWith(...el.childNodes); });
		box.querySelectorAll('a:not([href])').forEach(el => el.replaceWith(...el.childNodes));
		box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li,blockquote,strong,em,b,figure').forEach(el => { if (!el.textContent.replace(/[\s ]+/g, '').trim() && !el.querySelector('img')) el.remove(); });
		return box.innerHTML.replace(/\n{3,}/g, '\n\n').trim();
	}
	// The text: its paragraphs, or, when the text is not in paragraphs (plain lines in a div), all of it.
	const textOf = box => Array.from(box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li')).filter(el => !el.parentElement.closest('p,li')).map(el => el.textContent.trim()).filter(Boolean).join('\n\n')
		|| (box.innerText || box.textContent || '').replace(/[ \t]+/g, ' ').replace(/\s*\n\s*/g, '\n').trim();
	// An author's name written in a text: «تأليف: فلان», «المؤلف: …», «إعداد …». Titles are dropped.
	function authorIn(text) {
		const m = String(text || '').replace(/(^|\s)د\.\s*/g, '$1د/ ').match(/(?:تأليف|تاليف|المؤلف|المؤلّف|إعداد|اعداد|جمع وترتيب)\s*[:：\-–]?\s*([^\n،,.:(]{3,60})/);
		if (!m) return '';
		const name = m[1].replace(/^(فضيلة\s+)?(الشيخ|الدكتور|د\s*[\/.]|الأستاذ)\s*/, '').replace(/\s+(حفظه|رحمه)\s+الله.*$/, '').trim();
		return name.split(/\s+/).length >= 2 ? name : '';
	}
	// «السؤال:» … «الجواب:» … (the old sites put each in its own quote block). The answer may be only a recording.
	function parseQA(box) {
		const blocks = Array.from(box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li,pre')).filter(el => !el.parentElement.closest('p,li'));
		const Q = /^\s*(?:السؤال|نص السؤال|سؤال)\s*[:：]?\s*/, Aw = /^\s*(?:الجواب|الإجابة|الاجابة|الرد|الجـواب)\s*[:：]?\s*/;
		const qi = blocks.findIndex(b => Q.test(b.textContent));
		const ai = blocks.findIndex((b, i) => i > qi && Aw.test(b.textContent));
		if (qi < 0 || ai < 0) return null;
		const q = [blocks[qi].textContent.replace(Q, '').trim()].concat(blocks.slice(qi + 1, ai).map(b => b.textContent.trim())).filter(Boolean).join('\n');
		const rest = document.createElement('div');
		const firstA = blocks[ai].textContent.replace(Aw, '').trim();
		if (firstA) { const p = document.createElement('p'); p.textContent = firstA; rest.appendChild(p); }
		blocks.slice(ai + 1).forEach(b => rest.appendChild(b.cloneNode(true)));
		const a = cleanHTML(rest, new Set());
		return q ? { q, a } : null;
	}
	function parsePost(p) {
		const raw = cleanName(p.title && p.title.rendered);
		const html = (p.content && p.content.rendered) || '';
		const doc = new DOMParser().parseFromString('<div id="r">' + html + '</div>', 'text/html');
		const box = doc.getElementById('r');
		// Every link in the content: players, file links, embedded viewers (?file=…), Elementor's widget settings, bare URLs.
		const found = [], seenUrl = new Set();
		const add = (url, text) => {
			if (!url || typeof url !== 'string') return;
			try { url = new URL(url.trim(), D.source).href; } catch (_) { return; }
			try { new URL(url).searchParams.forEach(v => { if (/^https?:\/\//.test(v)) add(v, text); }); } catch (_) {}
			const d = detect(url);
			if (d.kind === 'unknown') return;
			const key = d.kind === 'youtube' ? 'yt:' + d.yt : url;
			if (seenUrl.has(key)) return;
			seenUrl.add(key); found.push(Object.assign({ url: d.kind === 'youtube' ? (d.short ? 'https://www.youtube.com/shorts/' : 'https://www.youtube.com/watch?v=') + d.yt : url, text: (text || '').trim().slice(0, 150) }, d));
		};
		const walk = v => { if (typeof v === 'string') { if (/^https?:\/\//.test(v)) add(v); } else if (v && typeof v === 'object') Object.values(v).forEach(walk); };
		box.querySelectorAll('iframe[src],audio[src],video[src],source[src],embed[src]').forEach(el => add(el.getAttribute('src')));
		box.querySelectorAll('iframe[data-src],video[data-src]').forEach(el => add(el.getAttribute('data-src')));
		box.querySelectorAll('object[data]').forEach(el => add(el.getAttribute('data')));
		box.querySelectorAll('[data-settings]').forEach(el => { try { walk(JSON.parse(el.getAttribute('data-settings'))); } catch (_) {} });
		box.querySelectorAll('[data-video-url],[data-url]').forEach(el => add(el.getAttribute('data-video-url') || el.getAttribute('data-url')));
		box.querySelectorAll('a[href]').forEach(el => add(el.getAttribute('href'), el.textContent));
		(html.match(/https?:\/\/[^\s"'<>\]\\]+/g) || []).forEach(u => add(decode(u)));
		const fm = p.featured_media || 0;
		// The featured image is the small PDF icon of a download link (the books of the old sites): not a cover.
		const fmEl = fm ? box.querySelector('img.wp-image-' + fm) : null;
		const small = i => { const w = +i.getAttribute('width') || 0, sw = +((i.getAttribute('style') || '').match(/width:\s*(\d+)px/) || [])[1] || 0; return (sw && sw <= 80) || (w && w <= 80); };
		const fmIcon = !!(fmEl && (small(fmEl) || fmEl.closest('a[href$=".pdf" i]')));
		const img = Array.from(box.querySelectorAll('img')).filter(i => !small(i) && !i.closest('a[href$=".pdf" i]')).map(i => i.getAttribute('src') || i.getAttribute('data-src')).find(s => /^https?:/.test(s || ''));
		const qa = parseQA(box.cloneNode(true));
		const drop = new Set(found.map(l => l.url).concat(Array.from(box.querySelectorAll('a[href]')).map(a => a.getAttribute('href')).filter(h => detect(h).kind !== 'unknown')));
		const cleaned = cleanHTML(box.cloneNode(true), drop);
		const tmp = doc.createElement('div'); tmp.innerHTML = cleaned;
		return {
			id: p.id, link: p.link, date: p.date, title: splitTitle(raw), rawTitle: raw, cats: p.categories || [], fm, fmIcon,
			links: found, contentImg: img || '', html: cleaned, desc: textOf(tmp), qa,
			checked: !D.imported[p.id],
		};
	}
	// One post that cannot be read never stops the scan: it is kept with what is known, flagged, and imported as a draft.
	function parsePostSafe(p) {
		try { return parsePost(p); }
		catch (e) {
			const title = cleanName(p.title && p.title.rendered);
			return { id: p.id, link: p.link, date: p.date, title, rawTitle: title, cats: p.categories || [], fm: p.featured_media || 0, fmIcon: false,
				links: [], contentImg: '', html: '', desc: '', qa: null, checked: !D.imported[p.id], parseError: String((e && e.message) || e).slice(0, 120) };
		}
	}

	/* ---------- Layout ---------- */
	const sk = D.sheikh;
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-cloud-download"></i> استيراد من الموقع الحالي</h1><span class="tve-status" id="tviSrc"></span></div>
	<p class="hint tvi-lead">تنقل محتوى موقع الشيخ الحالي (ووردبريس) إلى أقسام هذا الموقع على مهل، دون تغيير شيء فيه.</p>
	<div class="tve-card tvi-source"><h2><i class="ti ti-world"></i>عنوان الموقع الحالي</h2>
		<div class="tve-body">
			<form class="tvi-srcrow" id="tviSrcForm"><label class="tvi-q tvi-url"><i class="ti ti-link"></i><input type="text" id="tviSrcUrl" dir="ltr" inputmode="url" placeholder="https://example.com" value="${esc(D.source)}" aria-label="عنوان الموقع الحالي"></label>
				<button type="submit" class="tve-btn pri" id="tviSrcSave"><i class="ti ti-plug-connected"></i>حفظ وقراءة التصنيفات</button></form>
			<p class="tvi-who">${sk ? `<i class="ti ti-user-check"></i> كل مادة تُستورد تُنسب إلى شيخ الموقع: <b>${esc(sk.title)} ${esc(sk.name)}</b>` : `<i class="ti ti-alert-triangle"></i> لم يُحدَّد شيخ الموقع بعد. حدّده في <a href="${esc(D.identity)}">«هوية الموقع»</a> قبل الاستيراد، لتُنسب إليه المواد.`}</p>
		</div></div>
	<nav class="tvi-steps" id="tviSteps">
		<button type="button" data-step="1" class="on"><b>1</b> ربط التصنيفات</button>
		<button type="button" data-step="2"><b>2</b> الفحص والمراجعة</button>
		<button type="button" data-step="3"><b>3</b> الاستيراد والسجل</button>
	</nav>
	<div id="tveNotice"></div>
	<section data-pane="1">
		<div class="tve-card"><h2><i class="ti ti-arrows-shuffle"></i>تصنيفات الموقع الحالي وأين تذهب</h2>
			<div class="tve-body">
				<p class="hint">لكل تصنيف: قسم في هذا الموقع، أو سلسلة (منشوراته دروس سلسلة باسمه، في الصوتيات أو المرئيات حسب ملفاتها)، أو تجاهل. المنشور في تصنيفات عدة يأخذ قسمه من أيٍّ منها؛ وما لم يأخذ قسمًا لا يُستورد.</p>
				<div class="tve-row"><button type="button" class="tve-btn pri" id="tviSaveMap"><i class="ti ti-device-floppy"></i>حفظ الربط</button>
					<button type="button" class="tve-btn" id="tviReloadCats"><i class="ti ti-refresh"></i>تحديث التصنيفات من الموقع الحالي</button>
					<button type="button" class="tve-btn" id="tviResuggest"><i class="ti ti-wand"></i>إعادة الاقتراح التلقائي</button>
					<label class="tvi-q"><i class="ti ti-search"></i><input type="search" id="tviMapQ" placeholder="ابحث في التصنيفات"></label></div>
				<div id="tviMap" class="tvi-map"></div>
			</div></div>
	</section>
	<section data-pane="2" hidden>
		<div class="tve-card"><h2><i class="ti ti-scan"></i>فحص المواد</h2>
			<div class="tve-body">
				<p class="hint">تُقرأ منشورات الموقع كلها، ثم تُفحص روابط ملفاتها (طلب صغير لكل رابط من خادم موقعك). يمكن الإيقاف والمتابعة لاحقًا.</p>
				<div class="tve-row tvi-ctl">
					<button type="button" class="tve-btn pri" id="tviScan"><i class="ti ti-player-play"></i>بدء الفحص / المتابعة</button>
					<button type="button" class="tve-btn" id="tviCheck"><i class="ti ti-checklist"></i>فحص الروابط</button>
					<button type="button" class="tve-btn" id="tviStop" disabled><i class="ti ti-player-stop"></i>إيقاف</button>
					<label class="tvi-lim">التوقف بعد<input type="number" min="0" step="20" id="tviLimit" value="0"> منشور (0 = الكل)</label>
					<button type="button" class="tve-btn" id="tviReset"><i class="ti ti-trash"></i>مسح نتائج الفحص</button>
				</div>
				<div class="tvi-prog"><div class="bar"><span id="tviBar"></span></div><p class="hint" id="tviProg"></p></div>
				<div class="tvi-prog"><div class="bar"><span id="tviBarC"></span></div><p class="hint" id="tviProgC"></p></div>
			</div></div>
		<div class="tve-card" id="tviPagesCard" hidden><h2><i class="ti ti-file-text"></i>صفحات الموقع الحالي</h2><div class="tve-body"><div id="tviPages" class="tvi-pages"></div></div></div>
		<div class="tve-card"><h2><i class="ti ti-list-check"></i>المراجعة</h2>
			<div class="tve-body">
				<div class="tvi-filters"><label class="tvi-q"><i class="ti ti-search"></i><input type="search" id="tviQ" placeholder="ابحث في العناوين"></label><div id="tviFSec"></div><div id="tviFIss"></div></div>
				<div class="tve-row"><span class="hint" id="tviSel"></span></div>
				<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th><input type="checkbox" id="tviAll" aria-label="تحديد الكل"></th><th>الصورة</th><th>العنوان</th><th>القسم والتصنيف</th><th>الرابط</th><th>ملاحظات</th></tr></thead><tbody id="tviRows"></tbody></table></div>
				<div class="tvl-more"><button type="button" class="tve-btn" id="tviMore" hidden><i class="ti ti-chevron-down"></i>عرض المزيد</button></div>
			</div></div>
	</section>
	<section data-pane="3" hidden>
		<div class="tve-card"><h2><i class="ti ti-file-import"></i>الاستيراد</h2>
			<div class="tve-body">
				<p class="hint">تُستورد المواد المحددة واحدة تلو الأخرى، وما استُورد سابقًا يُتخطى. وتبقى روابط المنشورات القديمة (‎?p=‎ و‎?cat=‎) تؤدي إلى المواد الجديدة.</p>
				<div class="tve-row tvi-ctl">
					<label class="f tvi-mode">النشر<select id="tviMode"><option value="auto" selected>نشر المكتمل مباشرة، ومسودة لما فيه نقص</option><option value="publish">نشر الكل</option><option value="draft">مسودات للكل</option></select></label>
					<button type="button" class="tve-btn pri" id="tviImport"><i class="ti ti-file-import"></i>استيراد المحدد</button>
					<button type="button" class="tve-btn" id="tviStop2" disabled><i class="ti ti-player-stop"></i>إيقاف</button>
				</div>
				<div class="tvi-prog"><div class="bar"><span id="tviBar2"></span></div><p class="hint" id="tviProg2"></p></div>
			</div></div>
		<div class="tve-card"><h2><i class="ti ti-notes"></i>السجل</h2>
			<div class="tve-body">
				<div class="tve-row"><button type="button" class="tve-btn" id="tviCsv"><i class="ti ti-download"></i>تنزيل السجل (CSV)</button><button type="button" class="tve-btn" id="tviClearLog"><i class="ti ti-eraser"></i>مسح السجل</button><span class="hint" id="tviLogSum"></span></div>
				<div class="tvi-tablewrap"><table class="tvi-table tvi-log"><thead><tr><th>الوقت</th><th>المادة</th><th>القسم</th><th>النتيجة</th><th>ملاحظات</th></tr></thead><tbody id="tviLog"></tbody></table></div>
			</div></div>
	</section>`;

	function notice(html, kind) { $('#tveNotice').innerHTML = html ? `<div class="tve-notice ${kind || 'ok'}">${html}</div>` : ''; }
	function paintSrc() { $('#tviSrc').textContent = !D.source ? '' : Src.mode === 'proxy' ? 'القراءة عبر خادم موقعك' : 'القراءة من المتصفح مباشرة'; }
	$('#tviSteps').addEventListener('click', e => {
		const b = e.target.closest('[data-step]'); if (!b) return;
		$$('#tviSteps button').forEach(x => x.classList.toggle('on', x === b));
		$$('[data-pane]').forEach(p => { p.hidden = p.dataset.pane !== b.dataset.step; });
		if (b.dataset.step === '2') { paintReview(); paintPages(); }
		if (b.dataset.step === '3') { paintLog(); paintImportCount(); }
	});

	/* ---------- The old site's address ---------- */
	$('#tviSrcForm').addEventListener('submit', async e => {
		e.preventDefault();
		const btn = $('#tviSrcSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/importer/source', method: 'POST', data: { url: $('#tviSrcUrl').value } });
			$('#tviSrcUrl').value = r.source;
			if (r.changed) {
				// Another site: its results and mapping do not apply here.
				D.source = r.source; D.mapping = {}; M = {}; CATS = []; ITEMS = new Map(); SCAN = { page: 0, totalPages: 0, total: 0, done: false }; CHECKS = {}; PAGES = [];
				Object.assign(Src, { mode: 'direct', form: 'q', directOk: false, proxyOk: false, proxyFailed: false });
				await DB.clear().catch(() => {}); await DB.set('scan', SCAN).catch(() => {}); await DB.set('checks', CHECKS).catch(() => {}); await DB.set('pages', PAGES).catch(() => {}); await DB.set('source', D.source).catch(() => {});
				changed();
			}
			D.source = r.source;
			await loadCats();
		} catch (err) { notice('تعذّر: ' + esc(err.message || ''), 'bad'); }
		btn.disabled = false;
	});

	/* ---------- Step 1 UI ---------- */
	const SECTION_OPTS = sel => `<option value="">— القسم —</option>` + Object.entries(SEC).map(([k, s]) => `<option value="${k}"${k === sel ? ' selected' : ''}>${esc(s.plural)}</option>`).join('');
	function rowHTML(c) {
		const r = M[c.id], depth = ancestors(c).length;
		return `<div class="tvi-mrow role-${r.role}" data-cat="${c.id}">
			<div class="tvi-mname" style="padding-inline-start:${depth * 18}px"><span>${esc(c.name)}</span><span class="n">${c.count}</span>${depth ? `<small>${esc(c.path)}</small>` : ''}</div>
			<select data-k="role" aria-label="الدور"><option value="section"${r.role === 'section' ? ' selected' : ''}>قسم</option><option value="series"${r.role === 'series' ? ' selected' : ''}>سلسلة</option><option value="ignore"${r.role === 'ignore' ? ' selected' : ''}>تجاهل</option></select>
			<div class="tvi-mt"></div>
		</div>`;
	}
	function paintTarget(el) {
		const id = +el.dataset.cat, r = M[id], box = el.querySelector('.tvi-mt');
		el.className = 'tvi-mrow role-' + r.role;
		if (r.role === 'ignore') { box.innerHTML = '<span class="hint">لا يُضيف شيئًا</span>'; return; }
		if (r.role === 'section') {
			const tax = r.section && SEC[r.section].catTax;
			box.innerHTML = `<select data-k="section" aria-label="القسم">${SECTION_OPTS(r.section)}</select>${tax ? '<div data-combo="cat"></div>' : ''}<input type="text" data-k="catNew" placeholder="اسم التصنيف الجديد" value="${esc(r.catNew)}"${tax && !r.cat && r.catNew ? '' : ' hidden'}>`
				+ (r.section === 'video' ? `<label class="tvi-scan"><input type="checkbox" data-k="short"${r.short ? ' checked' : ''}> مقاطع قصيرة</label>` : '');
			if (tax) {
				const items = [{ value: '0', label: '— بلا تصنيف —' }].concat((D.cats[tax] || []).map(t => ({ value: String(t.id), label: t.name }))).concat([{ value: 'new', label: 'تصنيف جديد' + (r.catNew ? ': «' + r.catNew + '»' : ''), icon: 'ti-plus' }]);
				TawhedCombo.create(box.querySelector('[data-combo="cat"]'), { placeholder: 'ابحث عن تصنيف', items, value: r.cat ? String(r.cat) : r.catNew ? 'new' : '0', onChange: v => {
					if (v === 'new') { r.cat = 0; r.catNew = r.catNew || r.name; } else { r.cat = +v; r.catNew = ''; }
					changed(); paintTarget(el);
				} });
			}
			return;
		}
		box.innerHTML = `<div data-combo="series"></div><input type="text" data-k="seriesNew" placeholder="اسم السلسلة الجديدة" value="${esc(r.seriesNew)}"${!r.series ? '' : ' hidden'}><span class="hint">القسم من ملفات كل درس</span>`;
		const items = D.seriesList.map(t => ({ value: String(t.id), label: t.name, icon: 'ti-list-numbers' })).concat([{ value: 'new', label: 'سلسلة جديدة' + (r.seriesNew ? ': «' + r.seriesNew + '»' : ''), icon: 'ti-plus' }]);
		TawhedCombo.create(box.querySelector('[data-combo="series"]'), { placeholder: 'ابحث عن سلسلة', items, value: r.series ? String(r.series) : 'new', onChange: v => {
			if (v === 'new') { r.series = 0; r.seriesNew = r.seriesNew || r.name; } else { r.series = +v; r.seriesNew = ''; }
			changed(); paintTarget(el);
		} });
	}
	function paintMap() {
		const q = norm($('#tviMapQ').value);
		const list = CATS.filter(c => c.count > 0 && M[c.id] && (!q || norm(c.path + ' ' + c.name).includes(q))).sort((a, b) => a.path.localeCompare(b.path, 'ar'));
		$('#tviMap').innerHTML = list.length ? `<div class="tvi-mhead"><span>التصنيف في الموقع الحالي</span><span>الدور</span><span>أين يذهب</span></div>` + list.map(rowHTML).join('')
			: `<p class="hint tvi-empty">${D.source ? 'لا توجد تصنيفات بعد. اضغط «تحديث التصنيفات من الموقع الحالي».' : 'اكتب عنوان الموقع الحالي أعلاه، ثم «حفظ وقراءة التصنيفات».'}</p>`;
		$$('.tvi-mrow').forEach(paintTarget);
	}
	$('#tviMapQ').addEventListener('input', () => { clearTimeout(paintMap.t); paintMap.t = setTimeout(paintMap, 250); });
	$('#tviMap').addEventListener('change', e => {
		const el = e.target.closest('.tvi-mrow'), k = e.target.dataset.k; if (!el || !k) return;
		const c = catById(+el.dataset.cat), r = M[c.id];
		if (k === 'role') {
			r.role = e.target.value;
			if (r.role === 'section' && !r.section) { r.section = sectionOf(c.name); catFor(r, r.section, c.name); }
			if (r.role === 'series' && !r.series && !r.seriesNew) asSeries(r, c.name);
			paintTarget(el);
		} else if (k === 'section') {
			r.section = e.target.value; catFor(r, r.section, c.name);
			r.short = r.section === 'video' && /مقاطع/.test(norm(c.name));
			paintTarget(el);
		} else if (k === 'short') r.short = e.target.checked;
		else r[k] = e.target.value.trim();
		changed();
	});
	async function saveMapping(quiet) {
		const out = {};
		for (const [id, r] of Object.entries(M)) if (+id) out[id] = r;
		const saved = await api({ path: '/tawhed/v1/importer/mapping', method: 'POST', data: { mapping: out } });
		M = Object.assign({}, saved); changed();
		if (!quiet) notice('حُفظ الربط. يمكنك الانتقال إلى الخطوة الثانية.', 'ok');
	}
	$('#tviSaveMap').addEventListener('click', async e => {
		e.currentTarget.disabled = true;
		try { await saveMapping(); } catch (err) { notice('تعذّر الحفظ: ' + esc(err.message || ''), 'bad'); }
		$('#tviSaveMap').disabled = false;
	});
	// The share of a category's titles that number their lessons («(3)», «الدرس 3», «… 3»): one small request.
	async function numberedShare(c) {
		try {
			const r = await src('/wp/v2/posts', { categories: c.id, per_page: 10, _fields: 'title' });
			const t = (r.body || []).map(p => cleanName(p.title && p.title.rendered));
			return t.length ? t.filter(x => orderFromTitle(x)[0] > 0).length / t.length : 0;
		} catch (_) { return 0; }
	}
	async function loadCats() {
		if (!D.source) { paintMap(); return; }
		notice('');
		$('#tviMap').innerHTML = '<p class="tve-loading">جارٍ قراءة تصنيفات الموقع الحالي…</p>';
		const all = [];
		for (let page = 1; page < 20; page++) {
			const r = await src('/wp/v2/categories', { per_page: 100, page, _fields: 'id,name,count,parent' }, m => { $('#tviMap').innerHTML = `<p class="tve-loading">${esc(m)}</p>`; });
			if (!Array.isArray(r.body)) throw new Error('الرد ليس قائمة تصنيفات');
			all.push(...r.body);
			if (!r.totalPages || page >= r.totalPages) break;
		}
		const byId = {}; all.forEach(c => { byId[c.id] = c; c.name = cleanName(c.name); });
		const path = c => (c.parent && byId[c.parent] ? path(byId[c.parent]) + ' › ' : '') + c.name;
		CATS = all.map(c => ({ id: c.id, name: c.name, parent: c.parent, count: c.count, path: path(c) }));
		const fresh = [];
		for (const c of CATS) {
			if (M[c.id]) Object.assign(M[c.id], { name: c.name, path: c.path, parent: c.parent, count: c.count });
			else fresh.push(c);
		}
		for (let i = 0; i < fresh.length; i++) {
			const c = fresh[i];
			// Only a name with no section word and no series word is looked into (are its titles numbered?).
			const look = c.count >= 2 && !sectionOf(c.name) && !SERIES_NAME.test(norm(c.name));
			if (look) $('#tviMap').innerHTML = `<p class="tve-loading">اقتراح دور كل تصنيف… (${i + 1} من ${fresh.length})</p>`;
			M[c.id] = suggest(c, look ? await numberedShare(c) : 0);
		}
		changed(); paintMap();
		notice(fresh.length ? `قُرئ ${CATS.length} تصنيفًا، منها ${fresh.length} عليها اقتراحات. راجعها ثم اضغط «حفظ الربط».` : 'التصنيفات محدّثة.', 'ok');
		loadPages().catch(() => {});
	}
	$('#tviReloadCats').addEventListener('click', () => loadCats().catch(e => notice('تعذّرت قراءة التصنيفات: ' + esc(e.message || ''), 'bad')));
	$('#tviResuggest').addEventListener('click', async () => {
		if (!(await TawhedAdmin.ask({ title: 'إعادة الاقتراح التلقائي لكل التصنيفات؟', text: 'تُستبدل اختياراتك الحالية، ولا يُحفظ ذلك حتى تضغط «حفظ الربط».', ok: 'إعادة الاقتراح' }))) return;
		for (const c of CATS) { const look = c.count >= 2 && !sectionOf(c.name) && !SERIES_NAME.test(norm(c.name)); M[c.id] = suggest(c, look ? await numberedShare(c) : 0); }
		changed(); paintMap();
	});

	/* ---------- The old site's pages: the sheikh's biography goes to «عن الشيخ» ---------- */
	const ABOUT_RX = /سيره|نبذه|ترجمه|عن الشيخ|السيره الذاتيه/;
	async function loadPages() {
		const r = await src('/wp/v2/pages', { per_page: 20, _fields: 'id,title,link,content' });
		PAGES = (r.body || []).filter(p => ABOUT_RX.test(norm(cleanName(p.title && p.title.rendered)))).map(p => {
			const box = new DOMParser().parseFromString('<div id="r">' + ((p.content && p.content.rendered) || '') + '</div>', 'text/html').getElementById('r');
			const html = cleanHTML(box, new Set());
			const tmp = document.createElement('div'); tmp.innerHTML = html;
			return { id: p.id, title: cleanName(p.title.rendered), link: p.link, html, len: textOf(tmp).length };
		});
		await DB.set('pages', PAGES).catch(() => {});
		paintPages();
	}
	function paintPages() {
		$('#tviPagesCard').hidden = !PAGES.length;
		$('#tviPages').innerHTML = PAGES.map(p => `<div class="tvi-page" data-page="${p.id}">
			<div><b><i class="ti ti-id-badge-2"></i> صفحة: ${esc(p.title)}</b>
			<small>${p.len ? `فيها ${p.len.toLocaleString('ar-EG')} حرفًا من النص` : 'الصفحة فارغة في الموقع الحالي: لا نص يُنقل (قد يكون نصها في تصميم Elementor لا تعرضه الواجهة البرمجية). انسخه يدويًا من الصفحة.'} · <a href="${esc(p.link)}" target="_blank" rel="noopener">فتحها في الموقع الحالي</a>${D.about && D.about.url === p.link ? ' · <span class="tvi-iss ok">نُسخت إلى «عن الشيخ»</span>' : ''}</small></div>
			<button type="button" class="tve-btn" data-about${p.len ? '' : ' disabled'}><i class="ti ti-copy"></i>نسخ نصها إلى «عن الشيخ»</button></div>`).join('');
	}
	$('#tviPages').addEventListener('click', async e => {
		const b = e.target.closest('[data-about]'); if (!b) return;
		const p = PAGES.find(x => x.id === +b.closest('[data-page]').dataset.page); if (!p) return;
		b.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/importer/about', method: 'POST', data: { html: p.html, url: p.link, title: p.title } });
			D.about = { url: r.url, at: r.at }; paintPages();
			notice('نُسخ نص «' + esc(p.title) + '». يظهر في محرر «عن الشيخ» قبل أول حفظ له.', 'ok');
		} catch (err) { b.disabled = false; notice('تعذّر النسخ: ' + esc(err.message || ''), 'bad'); }
	});

	/* ---------- Step 2: scan ---------- */
	function paintProgress(msg) {
		const pct = SCAN.done ? 100 : SCAN.totalPages ? Math.round(SCAN.page / SCAN.totalPages * 100) : 0;
		$('#tviBar').style.width = pct + '%';
		$('#tviProg').textContent = (msg ? msg + ' · ' : '') + `قُرئ ${ITEMS.size}${SCAN.total ? ' من ' + SCAN.total : ''} منشورًا` + (SCAN.done ? ' · اكتملت القراءة' : '');
	}
	async function fetchImages(items) {
		const need = [...new Set(items.filter(i => i.fm && !i.fmIcon).map(i => i.fm))];
		const got = {};
		for (let k = 0; k < need.length; k += PER_PAGE) {
			const ids = need.slice(k, k + PER_PAGE);
			const r = await src('/wp/v2/media', { include: ids.join(','), per_page: ids.length, _fields: 'id,source_url,media_details.sizes' }, paintProgress);
			(r.body || []).forEach(m => { const z = (m.media_details && m.media_details.sizes) || {}, t = z.medium_large || z.medium || null; got[m.id] = { url: m.source_url, thumb: t ? t.source_url : '' }; });
		}
		items.forEach(i => { if (i.fm && !i.fmIcon) { const g = got[i.fm]; if (g) { i.fmUrl = g.url; i.fmThumb = g.thumb; } else i.fmMissing = true; } });
	}
	const busy = on => { $('#tviScan').disabled = on; $('#tviCheck').disabled = on; $('#tviReset').disabled = on; $('#tviStop').disabled = !on; };
	async function scan() {
		if (run) return;
		if (!D.source) { notice('اكتب عنوان الموقع الحالي أولًا.', 'bad'); return; }
		run = { stop: false }; busy(true); notice('');
		await saveMapping(true).catch(() => {});
		const limit = +$('#tviLimit').value || 0, start = ITEMS.size;
		try {
			while (!SCAN.done) {
				if (limit && ITEMS.size - start >= limit) throw Object.assign(new Error(''), { limit: true });
				const page = SCAN.page + 1;
				paintProgress(`قراءة الصفحة ${page}${SCAN.totalPages ? ' من ' + SCAN.totalPages : ''}`);
				let r;
				const params = { per_page: PER_PAGE, page, orderby: 'id', order: 'asc', _fields: 'id,date,title,content,featured_media,categories,link' };
				if (SELF) params.tawhed_skip_reverted = 1;
				try { r = await src('/wp/v2/posts', params, m => paintProgress(m)); }
				catch (e) { if (status(e) === 400) { SCAN.done = true; break; } throw e; } // past the last page
				const fresh = (r.body || []).filter(p => !ITEMS.has(p.id)).map(parsePostSafe);
				await fetchImages(fresh);
				fresh.forEach(i => ITEMS.set(i.id, i));
				await DB.put(fresh);
				SCAN.page = page; SCAN.totalPages = r.totalPages || SCAN.totalPages; SCAN.total = r.total || SCAN.total;
				if (!(r.body || []).length || page >= (r.totalPages || 0)) SCAN.done = true;
				await DB.set('scan', SCAN);
				changed(); paintProgress(); paintReviewSoon();
			}
			if (!PAGES.length) await loadPages().catch(() => {});
			run = null;
			notice('اكتملت قراءة المنشورات. تُفحص الروابط الآن…', 'ok');
			await checkLinks();
			return;
		} catch (e) {
			if (e.limit) notice(`توقفت القراءة بعد ${ITEMS.size - start} منشور كما طلبت. اضغط «بدء الفحص / المتابعة» للمتابعة، أو «فحص الروابط».`, 'ok');
			else if (e.stopped) notice('أُوقف الفحص. يمكنك المتابعة لاحقًا من حيث توقف.', 'ok');
			else notice('توقف الفحص بسبب خطأ: ' + esc(e.message || '') + '. يمكنك المتابعة لاحقًا من حيث توقف.', 'bad');
		}
		await DB.set('scan', SCAN).catch(() => {});
		run = null; busy(false); paintSrc();
		paintProgress(); paintReview();
	}

	/* ---------- Step 2: link checks ---------- */
	// The server checks each link with a one-byte request; when it cannot reach the outside (a closed test server), the
	// browser tries to play the file's start instead (audio and video only).
	function probeMedia(url, kind) {
		return new Promise(res => {
			const el = document.createElement(kind === 'video' ? 'video' : 'audio');
			let done = false;
			const end = v => { if (done) return; done = true; clearTimeout(t); el.removeAttribute('src'); try { el.load(); } catch (_) {} res(v); };
			const t = setTimeout(() => end(null), 20000);
			el.preload = 'metadata'; el.muted = true;
			el.onloadedmetadata = () => end(true);
			el.onerror = () => end(false);
			el.src = url;
		});
	}
	async function browserCheck(url, kind) {
		if (kind !== 'audio' && kind !== 'video') return { ok: null, by: 'browser' };
		const ok = await probeMedia(url, kind);
		const out = { ok, code: 0, fixed: '', by: 'browser' };
		if (ok === false) { const alt = archiveOf(url); if (alt && await probeMedia(alt, kind) === true) out.fixed = alt; }
		return out;
	}
	function linksToCheck() {
		const out = new Map();
		for (const it of ITEMS.values()) {
			if (D.imported[it.id]) continue;
			const r = resolve(it);
			if (!r.section) continue;
			for (const l of it.links) if (l.kind !== 'youtube' && !(l.url in CHECKS) && !out.has(l.url)) out.set(l.url, l.kind);
		}
		return out;
	}
	function paintChecks(msg) {
		const urls = new Set(); for (const it of ITEMS.values()) it.links.forEach(l => { if (l.kind !== 'youtube') urls.add(l.url); });
		let ok = 0, bad = 0, fixed = 0, unknown = 0, done = 0;
		urls.forEach(u => { const c = CHECKS[u]; if (!c) return; done++; if (c.ok === true) ok++; else if (c.ok === false && c.fixed) fixed++; else if (c.ok === false) bad++; else unknown++; });
		$('#tviBarC').style.width = urls.size ? Math.round(done / urls.size * 100) + '%' : '0';
		$('#tviProgC').textContent = (msg ? msg + ' · ' : '') + (done ? `الروابط: سليمة ${ok} · أُصلحت من الأرشيف ${fixed} · لا تعمل ${bad}` + (unknown ? ` · تعذّر فحصها ${unknown}` : '') + ` (من ${urls.size})` : urls.size ? `لم تُفحص روابط الملفات بعد (${urls.size}).` : '');
	}
	async function checkLinks() {
		if (run) return;
		run = { stop: false }; busy(true);
		const todo = [...linksToCheck()];
		let i = 0, tries = 0;
		try {
			while (i < todo.length) {
				if (run.stop) throw Object.assign(new Error(''), { stopped: true });
				const batch = todo.slice(i, i + CHECK_BATCH);
				paintChecks(`فحص الروابط ${i + 1}–${i + batch.length} من ${todo.length}`);
				let res = {};
				try { res = (await api({ path: '/tawhed/v1/importer/check', method: 'POST', data: { urls: batch.map(([u]) => u) } })).results || {}; }
				catch (e) { if (++tries > 5) throw e; await sleep(3000 * tries); continue; } // the server is busy: the same batch again, a few times
				tries = 0;
				for (const [u, kind] of batch) {
					const c = res[u];
					CHECKS[u] = c && c.ok !== null ? Object.assign({ by: 'server' }, c) : await browserCheck(u, kind);
				}
				i += batch.length;
				await DB.set('checks', CHECKS).catch(() => {});
				changed(); paintReviewSoon();
				await sleep(PAUSE);
			}
			const bad = Object.values(CHECKS).filter(c => c.ok === false && !c.fixed).length;
			notice('اكتمل الفحص. راجع المواد ثم انتقل إلى الاستيراد.' + (bad ? ` <b>${bad}</b> رابطًا لا يعمل في الموقع الحالي ولا في الأرشيف: موادها تُستورد مسودات مع ملاحظة، ويحسن إبلاغ مدير الموقع.` : ''), bad ? 'bad' : 'ok');
		} catch (e) {
			notice(e.stopped ? 'أُوقف فحص الروابط. اضغط «فحص الروابط» للمتابعة.' : 'توقف فحص الروابط: ' + esc(e.message || ''), e.stopped ? 'ok' : 'bad');
		}
		run = null; busy(false); paintChecks(); paintReview();
	}
	$('#tviScan').addEventListener('click', () => scan());
	$('#tviCheck').addEventListener('click', () => checkLinks());
	$('#tviStop').addEventListener('click', () => { if (run) run.stop = true; });
	$('#tviReset').addEventListener('click', async () => {
		if (run || !(await TawhedAdmin.ask({ title: 'مسح نتائج الفحص؟', text: 'تُمسح من هذا المتصفح فقط. لا يُحذف شيء مما استُورد، ويمكن الفحص من جديد.', ok: 'مسح', danger: true })) || run) return;
		await DB.clear(); ITEMS = new Map(); SCAN = { page: 0, totalPages: 0, total: 0, done: false }; CHECKS = {};
		await DB.set('scan', SCAN); await DB.set('checks', CHECKS);
		changed(); paintProgress(); paintChecks(); paintReview();
	});

	/* ---------- Step 2: review ---------- */
	const F = { q: '', sec: 'all', iss: 'all' };
	let shown = 120;
	const SEC_FILTER = [{ value: 'all', label: 'كل الأقسام' }].concat(Object.entries(SEC).map(([k, s]) => ({ value: k, label: s.plural, icon: s.ti }))).concat([{ value: 'series', label: 'دروس السلاسل', icon: 'ti-list-numbers' }, { value: 'none', label: 'بلا قسم (لا يُستورد)' }]);
	TawhedCombo.create($('#tviFSec'), { search: false, items: SEC_FILTER, onChange: v => { F.sec = v; shown = 120; paintReview(); } });
	TawhedCombo.create($('#tviFIss'), { search: false, items: [
		{ value: 'all', label: 'كل المواد' }, { value: 'ok', label: 'جاهزة بلا ملاحظات' }, { value: 'bad', label: 'فيها نقص (تُستورد مسودة)' }, { value: 'warn', label: 'فيها تنبيه' },
		{ value: 'fix', label: 'رابط أُصلح من الأرشيف' }, { value: 'done', label: 'مستوردة سابقًا' }, { value: 'checked', label: 'المحددة للاستيراد' },
	], onChange: v => { F.iss = v; shown = 120; paintReview(); } });
	$('#tviQ').addEventListener('input', e => { clearTimeout(F.t); F.t = setTimeout(() => { F.q = norm(e.target.value); shown = 120; paintReview(); }, 300); });
	let reviewTimer = 0;
	const paintReviewSoon = () => { clearTimeout(reviewTimer); reviewTimer = setTimeout(paintReview, 400); };
	function filtered() {
		const out = [];
		for (const it of ITEMS.values()) {
			const r = resolve(it);
			if (F.sec === 'none' ? r.section : F.sec === 'series' ? !r.series : F.sec !== 'all' && r.section !== F.sec) continue;
			if (F.q && !norm(it.title).includes(F.q)) continue;
			const kinds = r.issues.map(x => x[0]);
			if (F.iss === 'ok' && kinds.some(k => k === 'bad' || k === 'warn' || k === 'done')) continue;
			if (['bad', 'warn', 'done', 'fix'].includes(F.iss) && !kinds.includes(F.iss)) continue;
			if (F.iss === 'checked' && !it.checked) continue;
			out.push([it, r]);
		}
		return out.sort((a, b) => (b[0].date || '').localeCompare(a[0].date || ''));
	}
	const termName = (list, ref) => ref.id ? ((list || []).find(t => t.id === ref.id) || {}).name || '#' + ref.id : 'جديد: ' + ref.name;
	const CHECK_BADGE = c => !c ? '' : c.ok === true ? '<i class="ti ti-circle-check tvi-chk ok" title="الرابط يعمل"></i>' : c.ok === false && c.fixed ? '<i class="ti ti-tool tvi-chk fix" title="أُصلح من الأرشيف"></i>' : c.ok === false ? '<i class="ti ti-circle-x tvi-chk bad" title="الرابط لا يعمل"></i>' : '<i class="ti ti-help-circle tvi-chk" title="تعذّر الفحص"></i>';
	const linkBadge = l => l ? `<a class="tvi-badge k-${l.kind}" href="${esc(l.url)}" target="_blank" rel="noopener">${KIND_LABEL[l.kind]}</a>${CHECK_BADGE(CHECKS[l.from || l.url])}` : '';
	function rowReview([it, r]) {
		const S = SEC[r.section];
		const catsTxt = S ? r.cats.map(c => termName(D.cats[S.catTax], c)) : [];
		const ser = r.series ? termName(D.seriesList, r.series) + (r.order ? ' · ' + r.order : '') : '';
		const extra = [];
		if (r.fields.tawhed_surah) extra.push('سورة ' + String(r.fields.tawhed_surahs || r.fields.tawhed_surah).split(',').map(n => SURAHS[n - 1]).join(' و'));
		if (r.fields.tawhed_rec_kind) extra.push(r.fields.tawhed_rec_kind === 'dua' ? 'دعاء' : 'تلاوة منوعة');
		if (r.fields._riwaya) extra.push('رواية ' + r.fields._riwaya);
		if (r.short) extra.push('مقطع قصير');
		const libKey = r.dup ? (Object.entries(SEC).find(([, s]) => s.type === r.dup[1]) || [''])[0] : '';
		return `<tr class="${r.dup ? 'dup' : ''}" data-id="${it.id}">
			<td><input type="checkbox" data-check${it.checked ? ' checked' : ''}${r.dup || !r.section ? ' disabled' : ''} aria-label="تحديد"></td>
			<td>${r.image ? `<img class="tvi-th" src="${esc(r.image.thumb)}" alt="" loading="lazy">` : S && S.image ? '<span class="tvi-th none"><i class="ti ti-photo-off"></i></span>' : ''}</td>
			<td class="t"><a href="${esc(webUrl(it.link))}" target="_blank" rel="noopener">${esc(it.title || '(بلا عنوان)')}</a><small>${esc((it.date || '').slice(0, 10))}${extra.length ? ' · ' + esc(extra.join(' · ')) : ''}</small>${libKey && D.libraries[libKey] ? `<small><a href="${esc(D.libraries[libKey])}">في الموقع الجديد</a></small>` : ''}</td>
			<td>${S ? `<b><i class="ti ${esc(S.ti)}"></i> ${esc(S.plural)}</b>${catsTxt.length ? `<small>${catsTxt.map(esc).join('، ')}</small>` : ''}${ser ? `<small><i class="ti ti-list-numbers"></i> ${esc(ser)}</small>` : ''}` : '<span class="hint">—</span>'}</td>
			<td>${linkBadge(r.media)}${r.twin ? linkBadge(r.twin) : ''}${r.attachments.length ? `<span class="tvi-badge">+${r.attachments.length} مرفق</span>` : ''}</td>
			<td>${r.issues.map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('')}</td>
		</tr>`;
	}
	let VIEW = [];
	function paintReview() {
		VIEW = filtered();
		$('#tviRows').innerHTML = VIEW.length ? VIEW.slice(0, shown).map(rowReview).join('') : `<tr><td colspan="6" class="tvi-empty">${ITEMS.size ? 'لا نتائج لهذا البحث.' : 'لم يُفحص شيء بعد.'}</td></tr>`;
		$('#tviMore').hidden = VIEW.length <= shown;
		let checked = 0; for (const it of ITEMS.values()) if (it.checked && !D.imported[it.id]) checked++;
		$('#tviSel').textContent = `المعروض ${VIEW.length} من ${ITEMS.size} · المحدد للاستيراد ${checked}`;
		$('#tviAll').checked = VIEW.length > 0 && VIEW.every(([it, r]) => it.checked || r.dup || !r.section);
	}
	$('#tviMore').addEventListener('click', () => { shown += 120; paintReview(); });
	const saveSoon = (() => { const dirty = new Set(); let t = 0; return it => { dirty.add(it); clearTimeout(t); t = setTimeout(() => { DB.put([...dirty]); dirty.clear(); }, 500); }; })();
	$('#tviRows').addEventListener('change', e => {
		if (!e.target.matches('[data-check]')) return;
		const it = ITEMS.get(+e.target.closest('tr').dataset.id); it.checked = e.target.checked; saveSoon(it);
		paintReview();
	});
	$('#tviAll').addEventListener('change', e => { VIEW.forEach(([it, r]) => { if (!r.dup && r.section) { it.checked = e.target.checked; saveSoon(it); } }); paintReview(); });

	/* ---------- Step 3: import ---------- */
	const created = {}; // taxonomy|normalised name → term id, during this session
	const createdSeries = new Set(); // series made by this import (their specialty may be filled in)
	async function ensureTerm(tax, ref) {
		if (ref.id) return ref.id;
		const list = tax === 'tawhed_series' ? D.seriesList : (D.cats[tax] = D.cats[tax] || []);
		const key = tax + '|' + norm(ref.name);
		if (created[key]) return created[key];
		const have = (findTerm(list, ref.name) || {}).id;
		if (have) return (created[key] = have);
		const data = { name: ref.name };
		if (tax === 'tawhed_series') { const t = topicOf(ref.name); if (t) data.meta = { tawhed_topic: t }; createdSeries.add(ref.name); }
		let id;
		try { id = (await api({ path: '/wp/v2/' + tax, method: 'POST', data })).id; }
		catch (e) { if (e.code === 'term_exists' && e.data && e.data.term_id) id = e.data.term_id; else throw e; }
		list.push({ id, name: ref.name, count: 0, parent: 0, image: '', topic: data.meta ? data.meta.tawhed_topic : '' });
		// Remember it in the mapping so the next items (and old ?cat= links) use the same term.
		for (const r of Object.values(M)) {
			if (tax === 'tawhed_series' && r.role === 'series' && !r.series && r.seriesNew && norm(r.seriesNew) === norm(ref.name)) { r.series = id; r.seriesNew = ''; }
			if (r.role === 'section' && r.section && SEC[r.section].catTax === tax && !r.cat && r.catNew && norm(r.catNew) === norm(ref.name)) { r.cat = id; r.catNew = ''; }
		}
		M.__dirty = true;
		return (created[key] = id);
	}
	// Hosts whose images the browser cannot read (no CORS headers): tried once, then straight to the server import.
	const noCors = new Set();
	async function ensureImage(img, title, oldId, fm) {
		if (D.media[img.key]) return D.media[img.key];
		if (SELF) {
			// The theme on the old site itself: its pictures are used as they are, never copied.
			try {
				const f = await api({ path: '/tawhed/v1/importer/find-image', method: 'POST', data: { url: img.url, fm: fm || 0 } });
				if (f && f.id) { D.media[img.key] = f.id; api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key: img.key, id: f.id } }).catch(() => {}); return f.id; }
			} catch (_) {}
		}
		let res = null, host = '';
		try { host = new URL(img.url).host; } catch (_) {}
		if (!noCors.has(host)) {
			let blob = null;
			try {
				const r = await fetch(img.url, { credentials: 'omit', mode: 'cors' });
				if (r.ok) blob = await r.blob();
			} catch (e) { if (e instanceof TypeError) noCors.add(host); }
			if (blob && /^image\//.test(blob.type)) {
				const ext = (blob.type.split('/')[1] || 'jpg').replace('jpeg', 'jpg').replace(/[^a-z]/g, '');
				res = await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': blob.type, 'Content-Disposition': `attachment; filename="import-${oldId}-${Date.now() % 100000}.${ext}"` } });
				await api({ path: '/wp/v2/media/' + res.id, method: 'POST', data: { title, alt_text: title } }).catch(() => {});
			}
		}
		// The key goes with it: the server returns the picture it already has for this key instead of fetching it again.
		if (!res) res = await api({ path: '/tawhed/v1/image', method: 'POST', data: { url: img.url, title, key: img.key } });
		D.media[img.key] = res.id;
		api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key: img.key, id: res.id } }).catch(() => {});
		return res.id;
	}
	// A book's cover from the first page of its PDF, drawn in this browser with PDF.js, when it has no designed cover.
	async function pdfCover(url, title, oldId) {
		const key = 'pdf:' + url;
		if (D.media[key]) return D.media[key];
		const doc = await A.openPdf(url);
		let blob = null;
		try { blob = await A.pdfCoverBlob(doc); } finally { doc.destroy(); }
		if (!blob) return 0;
		const res = await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': 'image/jpeg', 'Content-Disposition': `attachment; filename="import-${oldId}-cover.jpg"` } });
		await api({ path: '/wp/v2/media/' + res.id, method: 'POST', data: { title, alt_text: title } }).catch(() => {});
		D.media[key] = res.id;
		api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key, id: res.id } }).catch(() => {});
		return res.id;
	}
	// A series' picture: the one picture its lessons share, once (a series that has its own keeps it).
	const seriesPics = new Set();
	async function setSeriesImage(seriesId, mediaId) {
		const s = (D.seriesList || []).find(x => x.id === seriesId);
		if (!s || s.image || seriesPics.has(seriesId)) return;
		seriesPics.add(seriesId);
		const m = await api({ path: `/wp/v2/media/${mediaId}?_fields=source_url` });
		if (m && m.source_url) { await api({ path: `/wp/v2/tawhed_series/${seriesId}?_fields=id`, method: 'POST', data: { meta: { tawhed_image: m.source_url } } }); s.image = m.source_url; }
	}
	function addLog(it, section, result, note, url) {
		LOG.unshift({ at: new Date().toISOString(), id: it.id, title: it.title, old: it.link, section: section && SEC[section] ? SEC[section].plural : '', result, note: note || '', url: url || '' });
		if (LOG.length > 5000) LOG.length = 5000;
	}
	const RES = { created: ['ok', 'أُنشئت'], skipped: ['warn', 'تُخطيت'], failed: ['bad', 'فشلت'] };
	function paintLog() {
		$('#tviLog').innerHTML = LOG.length ? LOG.slice(0, 500).map(l => `<tr><td>${esc(new Date(l.at).toLocaleString('ar-EG'))}</td><td class="t"><a href="${esc(webUrl(l.old))}" target="_blank" rel="noopener">${esc(l.title)}</a>${l.url ? `<small><a href="${esc(l.url)}">فتحها في المحرر</a></small>` : ''}</td><td>${esc(l.section)}</td><td><span class="tvi-iss ${RES[l.result][0]}">${RES[l.result][1]}</span></td><td>${esc(l.note)}</td></tr>`).join('')
			: '<tr><td colspan="5" class="tvi-empty">لا شيء بعد.</td></tr>';
		const c = { created: 0, skipped: 0, failed: 0 }; LOG.forEach(l => c[l.result]++);
		$('#tviLogSum').textContent = LOG.length ? `أُنشئت ${c.created} · تُخطيت ${c.skipped} · فشلت ${c.failed}` : '';
	}
	function paintImportCount() {
		let n = 0; for (const it of ITEMS.values()) if (it.checked && !D.imported[it.id] && resolve(it).section) n++;
		$('#tviImport').innerHTML = `<i class="ti ti-file-import"></i>استيراد المحدد (${n})`;
	}
	// A series' specialty in المنصة العلمية, from words in its name; only one of the site's specialties, else none («أخرى»).
	const TOPIC_WORDS = [
		['علوم القرآن', /علوم\s+القر|اسباب\s+النزول|الناسخ|المكي\s+والمدني|اعجاز/],
		['تجويد', /تجويد|احكام\s+التلاو|مخارج|الوقف\s+والابتداء|التلاوه/],
		['اللغه العربيه', /اعراب|النحو|الصرف|البلاغه|اللغه\s+العربيه|الاجروميه|الفيه\s+ابن\s+مالك|قطر\s+الندي/],
		['تفسير', /تفسير|فاتحه\s+الكتاب|الفاتحه|سوره|ايات|جزء\s+عم|جزء\s+تبارك|القران\s+الكريم/],
		['عقيده', /عقيد|توحيد|الايمان|اسماء\s+الله|الشرك|الواسطيه|الطحاويه|الاصول\s+الثلاثه|نواقض|السنه\s+والبدع|الاشاعره/],
		['حديث', /حديث|الاربعين|البخاري|مسلم|رياض\s+الصالحين|بلوغ\s+المرام|السنن|مصطلح|الراوي|الروايه|مسند|الباعث\s+الحثيث/],
		['فقه', /فقه|احكام|الصلاه|الزكاه|الصيام|الحج|الطهاره|المعاملات|النكاح|الفرائض|المواريث|عمده/],
		['سيره', /سير|غزو|الصحابه|الخلفاء|الانبياء|قصص|تاريخ/],
		['رقائق واخلاق', /اخلاق|رقائق|اداب|تزكي|القلوب|الزهد|مواعظ|خواطر|الفضيله/],
	];
	const topicOf = name => {
		const n = norm(name || ''), topics = D.topics || [];
		for (const [t, rx] of TOPIC_WORDS) if (rx.test(n)) { const hit = topics.find(x => norm(x) === norm(t)); if (hit) return hit; }
		return '';
	};
	// Publishing: what is complete goes live; only an item with a real gap (no link, a broken link …) waits as a draft.
	const statusFor = (r, mode) => mode === 'draft' ? 'draft' : mode === 'publish' ? 'publish' : (r.issues.some(([k]) => k === 'bad') ? 'draft' : 'publish');
	const mediaMeta = l => ({ tawhed_media_url: l.url, tawhed_media_kind: l.kind === 'youtube' ? 'youtube' : l.kind === 'pdf' ? 'pdf' : 'file', tawhed_youtube_id: l.yt || '' });
	async function importOne(it, mode) {
		const r = resolve(it);
		const status = statusFor(r, mode);
		if (r.dup) { addLog(it, r.section, 'skipped', 'مستورد سابقًا'); return; }
		if (!r.section) { addLog(it, '', 'failed', 'لا قسم له في الربط'); return; }
		const S = SEC[r.section], notes = r.issues.filter(([k]) => k === 'bad' || k === 'warn' || k === 'fix').map(([, t]) => t);
		const body = { title: r.title || it.title, content: r.body || '', status, date: it.date, meta: { tawhed_source_id: it.id, tawhed_source_url: it.link } };
		if (status === 'draft') body.tawhed_note = r.issues.filter(([k]) => k === 'bad').map(([, x]) => x).join('، '); // why it waits, for «مراجعة المسودات»
		if (r.media) Object.assign(body.meta, mediaMeta(r.media));
		if (r.media && r.media.from) body.tawhed_was = r.media.from; // its own link, before the archive's copy took its place
		if (S.media === 'video') body.meta.tawhed_is_short = !!r.short;
		if (S.attach && r.attachments.length) body.meta.tawhed_attachments = r.attachments.map(a => ({ title: a.title, url: a.url }));
		const { _riwaya, ...metaFields } = r.fields;
		Object.assign(body.meta, metaFields);
		if (_riwaya) body.tawhed_riwaya = [await ensureTerm('tawhed_riwaya', { name: _riwaya })];
		if (r.section === 'consult') body.meta.tawhed_question = r.question;
		if (S.catTax) { body[S.catTax] = []; for (const c of r.cats) body[S.catTax].push(await ensureTerm(S.catTax, c)); }
		let seriesId = 0;
		if (S.series && r.series) { seriesId = await ensureTerm('tawhed_series', r.series); body.tawhed_series = [seriesId]; if (r.order) body.meta.tawhed_series_order = r.order; }
		let mediaId = 0;
		if (S.image && r.image) {
			try { mediaId = await ensureImage(r.image, it.title, it.id, it.fm); }
			catch (e) { notes.push(e.message || 'تعذّر استيراد الصورة'); }
			if (mediaId && r.image.series && seriesId) { try { await setSeriesImage(seriesId, mediaId); } catch (_) {} }
			if (mediaId && !(r.image.series && seriesId)) body.featured_media = mediaId;
		}
		if (S.image && !body.featured_media && !r.image && r.media && r.media.kind === 'pdf' && A.openPdf) {
			try { body.featured_media = await pdfCover(r.media.url, r.title || it.title, it.id) || undefined; }
			catch (e) { notes.push('تعذّر رسم الغلاف من الملف'); }
		}
		const post = await api({ path: `/wp/v2/${S.type}`, method: 'POST', data: body });
		D.imported[it.id] = [post.id, S.type, post.status];
		it.checked = false; saveSoon(it);
		// A lesson with a sound file and a video: its video too, in the same series at the same place (one lesson, two ways).
		if (r.twin && seriesId) {
			const tb = { title: body.title, content: '', status: post.status, date: it.date, meta: Object.assign({ tawhed_source_id: it.id * 1000 + 1, tawhed_source_url: it.link + '#video', tawhed_is_short: false }, mediaMeta(r.twin)), tawhed_series: [seriesId] };
			if (r.order) tb.meta.tawhed_series_order = r.order;
			if (body.featured_media) tb.featured_media = body.featured_media;
			try { await api({ path: `/wp/v2/${SEC.video.type}`, method: 'POST', data: tb }); notes.push('ومعه الفيديو في المرئيات'); }
			catch (e) { if (e.code !== 'tawhed_duplicate') notes.push('تعذّر إنشاء الفيديو المصاحب: ' + (e.message || '')); }
		}
		addLog(it, r.section, 'created', (post.status === 'publish' ? 'منشورة' : 'مسودة') + (notes.length ? ' · ' + notes.join(' · ') : ''), D.libraries[r.section].replace('-library', '-editor') + '&post=' + post.id);
	}
	// A failure of the server or the connection, not of the item: timeouts, lost connection, 5xx, «too many requests».
	const serverBusy = e => { const st = status(e); return !e || e.code === 'fetch_error' || e.name === 'AbortError' || e instanceof TypeError || st >= 500 || st === 429 || st === 408 || /timeout|timed out|network|Failed to fetch|NetworkError|invalid_json/i.test((e && (e.message || e.code)) || ''); };
	async function runImport() {
		if (run) return;
		if (navigator.locks && !runImport.inLock) {
			const ok = await navigator.locks.request('tawhed-import', { ifAvailable: true }, async lock => { if (!lock) return false; runImport.inLock = true; try { await runImport(); } finally { runImport.inLock = false; } return true; });
			if (!ok) notice('النقل يعمل الآن في نافذة أخرى.', 'bad');
			return;
		}
		run = { stop: false };
		$('#tviImport').disabled = true; $('#tviStop2').disabled = false; notice('');
		$('#tviProg2').textContent = 'جارٍ التحقق مما استُورد سابقًا…';
		try { D.imported = await api({ path: '/tawhed/v1/importer/imported' }); } catch (_) {}
		await saveMapping(true).catch(() => {});
		const list = [...ITEMS.values()].filter(it => it.checked && !D.imported[it.id] && resolve(it).section);
		const mode = $('#tviMode').value;
		if (!list.length) {
			notice('لا مواد محددة للاستيراد. حدّدها في خطوة المراجعة.', 'bad');
			run = null; $('#tviImport').disabled = false; $('#tviStop2').disabled = true; $('#tviProg2').textContent = '';
			return;
		}
		let i = 0;
		for (const it of list) {
			if (run.stop) break;
			$('#tviProg2').textContent = `استيراد ${i + 1} من ${list.length}: ${it.title}`;
			$('#tviBar2').style.width = Math.round(i / list.length * 100) + '%';
			let tries = 0;
			for (;;) {
				try { await importOne(it, mode); break; }
				catch (e) {
					if (e.code === 'tawhed_duplicate') { D.imported[it.id] = [(e.data && e.data.id) || 0, '', '']; it.checked = false; saveSoon(it); addLog(it, resolve(it).section, 'skipped', 'مستورد سابقًا'); break; }
					// The server did not answer (busy, timed out): the same item again after a pause, three times.
					if (serverBusy(e) && ++tries < 4 && !run.stop) { $('#tviProg2').textContent = `الخادم لم يستجب، إعادة المحاولة بعد ${tries * 5} ث…`; await sleep(tries * 5000); continue; }
					addLog(it, resolve(it).section, 'failed', (e.message || 'خطأ غير معروف') + (serverBusy(e) ? ' — يبقى محددًا ليُعاد لاحقًا' : ''));
					break;
				}
			}
			i++;
			await DB.set('log', LOG); paintLog();
			await sleep(PAUSE);
		}
		if (M.__dirty) { delete M.__dirty; await saveMapping(true).catch(() => {}); }
		// Series this import made without a specialty get it from their name (series made by hand are left as they are).
		for (const sr of D.seriesList || []) {
			if (sr.topic || !createdSeries.has(sr.name)) continue;
			const t = topicOf(sr.name); if (!t) continue;
			try { await api({ path: `/wp/v2/tawhed_series/${sr.id}?_fields=id`, method: 'POST', data: { meta: { tawhed_topic: t } } }); sr.topic = t; } catch (_) {}
		}
		// Old addresses (?p=…) of everything imported lead to the new items; the import is «done» when nothing is left.
		const left = [...ITEMS.values()].filter(it => !D.imported[it.id] && resolve(it).section).length;
		try { await api({ path: '/tawhed/v1/importer/links', method: 'POST', data: { done: SCAN.done && !left } }); } catch (_) {}
		$('#tviBar2').style.width = Math.round(i / list.length * 100) + '%';
		$('#tviProg2').textContent = run.stop ? `أُوقف بعد ${i} من ${list.length}.` : `انتهى: ${i} من ${list.length}.`;
		run = null;
		$('#tviImport').disabled = false; $('#tviStop2').disabled = true;
		changed(); paintImportCount(); paintLog();
	}
	$('#tviImport').addEventListener('click', () => runImport());
	$('#tviStop2').addEventListener('click', () => { if (run) run.stop = true; });
	$('#tviClearLog').addEventListener('click', async () => { if (!(await TawhedAdmin.ask({ title: 'مسح السجل؟', text: 'يُمسح من هذا المتصفح فقط. لا يُحذف شيء مما استُورد.', ok: 'مسح', danger: true }))) return; LOG = []; await DB.set('log', LOG); paintLog(); });
	$('#tviCsv').addEventListener('click', () => {
		const cell = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
		const rows = [['الوقت', 'المعرف في الموقع الحالي', 'العنوان', 'القسم', 'النتيجة', 'ملاحظات', 'الرابط في الموقع الحالي', 'رابط التحرير']]
			.concat(LOG.map(l => [l.at, l.id, l.title, l.section, RES[l.result][1], l.note, l.old, l.url]));
		const blob = new Blob(['﻿' + rows.map(r => r.map(cell).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
		const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'import-log.csv'; document.body.appendChild(a); a.click(); a.remove();
	});

	/* ---------- Start ---------- */
	(async () => {
		try {
			const [source, items, scanState, checks, pages, log] = await Promise.all([DB.get('source'), DB.all(), DB.get('scan'), DB.get('checks'), DB.get('pages'), DB.get('log')]);
			if (source && source !== D.source) {
				// The results kept in this browser are of another site.
				await DB.clear(); await DB.set('scan', null); await DB.set('checks', {}); await DB.set('pages', []);
			} else {
				(items || []).forEach(i => ITEMS.set(i.id, i));
				SCAN = scanState || SCAN; CHECKS = checks || {}; PAGES = pages || [];
			}
			LOG = log || [];
			if (D.source) await DB.set('source', D.source);
		} catch (e) { notice('تعذّر فتح التخزين المحلي في المتصفح؛ لن تُحفظ نتائج الفحص بين الزيارات.', 'bad'); }
		changed(); paintSrc(); paintProgress(); paintChecks();
		if (!D.source) { paintMap(); $('#tviSrcUrl').focus(); return; }
		if (AUTO) { autoRun(); return; }
		if (CATS.length) { paintMap(); if (!PAGES.length) loadPages().catch(() => {}); }
		else loadCats().catch(e => notice('تعذّرت قراءة تصنيفات الموقع الحالي: ' + esc(e.message || '') + ' — جرّب «تحديث التصنيفات» بعد قليل.', 'bad'));
	})();
	/* ---------- The automatic setup (inc/admin/autosetup.php): every step on its own, then the next tool ---------- */
	const AUTO = !!(window.TAWHED_AUTO && TAWHED_AUTO.run && TAWHED_AUTO.step === 'import');
	async function autoRun() {
		const msg = t => { const el = document.getElementById('tawhedAutoMsg'); if (el) el.textContent = t; };
		const step = n => { const b = $(`#tviSteps [data-step="${n}"]`); if (b) b.click(); };
		try {
			msg('قراءة تصنيفات الموقع واقتراح مكان كل منها… أبقِ هذه الصفحة مفتوحة.');
			await loadCats();
			await saveMapping(true);
			step(2);
			msg('قراءة المنشورات القديمة وفحص روابط ملفاتها… أبقِ هذه الصفحة مفتوحة.');
			await scan();
			if (!SCAN.done) { msg('توقفت القراءة (انظر الرسالة أدناه). تُكمل من حيث توقفت عند فتح لوحة التحكم مرة أخرى.'); return; }
			step(3);
			$('#tviMode').value = 'auto'; // complete items published, the rest drafts with a note
			msg('نقل المواد إلى الأقسام… أبقِ هذه الصفحة مفتوحة.');
			await runImport();
			if (/^أُوقف/.test($('#tviProg2').textContent)) { msg('أُوقف النقل. يُكمل من حيث توقف عند فتح لوحة التحكم مرة أخرى.'); return; }
			msg('اكتمل النقل. الانتقال إلى الخطوة التالية…');
			await api({ path: '/tawhed/v1/autosetup', method: 'POST', data: { step: TAWHED_AUTO.next } });
			setTimeout(() => { location.href = TAWHED_AUTO.url; }, 1500);
		} catch (e) {
			msg('توقف الإعداد التلقائي: ' + (e.message || 'خطأ غير معروف') + '. يُعاد عند فتح لوحة التحكم مرة أخرى.');
		}
	}

	// Exposed for testing in the browser console.
	window.TawhedImporter = { resolve, parsePost, suggest, seriesInfo, orderFromTitle, ITEMS: () => ITEMS, M: () => M, CHECKS: () => CHECKS, PAGES: () => PAGES };
})();
