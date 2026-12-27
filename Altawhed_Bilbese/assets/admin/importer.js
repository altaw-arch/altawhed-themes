/* Importer from the current site (altawhed.net): map categories → scan and review → import as drafts.
   All reading and parsing happens in the browser. Requests to the old site are sequential, 20 items per page,
   at least 300ms apart, retried with backoff; the scan is saved in IndexedDB so it can stop and resume.
   Nothing is invented: what cannot be found is left empty and flagged. */
(function () {
	const D = window.TAWHED_IMP, A = window.TawhedAdmin, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A) return;
	const { api, esc, sheikhHTML, sheikhItem, SURAHS, HMONTHS, issueName } = A;
	// A link from the old site opens only as a web address (security review, 12 Dec 2026: «javascript:» there would run here).
	const webUrl = u => (/^https?:\/\//i.test(String(u || '')) ? u : '#');
	const SEC = D.sections;
	const PAUSE = 300, PER_PAGE = 20;
	const sleep = ms => new Promise(r => setTimeout(r, ms));
	const $ = s => root.querySelector(s);
	const $$ = s => Array.from(root.querySelectorAll(s));

	/* ---------- Arabic text helpers ---------- */
	const AR_DIGITS = s => String(s || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
	const norm = s => AR_DIGITS(s).replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
		.replace(/[«»"“”'‘’()\[\]]/g, ' ').replace(/\s+/g, ' ').trim().toLowerCase();
	// Hijri month from a normalised text, accepting the usual spellings (ربيع الآخر = ربيع الثاني, ذو / ذي القعدة …).
	const MONTH_NAMES = ['(ال)?محرم', 'صفر', 'ربيع\\s+(ال)?اول', 'ربيع\\s+(ال)?(اخر|ثاني)', 'جماد[يا]\\s+(ال)?(اولي|اول)', 'جماد[يا]\\s+(ال)?(اخره|اخر|ثانيه|ثاني)',
		'رجب', 'شعبان', 'رمضان', 'شوال', '(ذو|ذي)\\s+القعده', '(ذو|ذي)\\s+الحجه'];
	const MONTH_RX = MONTH_NAMES.map(n => new RegExp('(^|[\\s،,–-])' + n + '([\\s،,–-]|$)'));
	const monthOf = s => { const i = MONTH_RX.findIndex(rx => rx.test(s)); return i < 0 ? 0 : i + 1; };
	// In a whole title a month counts only next to «عدد» or a year, so «المحرمات» or «فضل شعبان» are not issues.
	const monthInTitle = s => /عدد|1[34]\d\d/.test(s) ? monthOf(s) : 0;
	const decoder = document.createElement('textarea');
	const decode = s => { decoder.innerHTML = String(s || ''); return decoder.value; };
	// "صوتيات صوتيات" (old theme's icon label + name) → "صوتيات"
	const cleanName = n => {
		n = decode(n).replace(/\s+/g, ' ').trim();
		const w = n.split(' ');
		if (w.length % 2 === 0) { const h = w.length / 2; if (w.slice(0, h).join(' ') === w.slice(h).join(' ')) return w.slice(0, h).join(' '); }
		return n;
	};
	// Honorifics removed before comparing names; "عبد ال…" joined so "عبدالعال" = "عبد العال".
	const HONOR = /^(?:فضيله\s+)?(?:الشيخ\s+الدكتور|الشيخ\s+د\s*[.\/]|الشيخ|الدكتور|الاستاذ\s+الدكتور|الاستاذ|د\s*[.\/])\s*/;
	const nameKey = s => norm(s).replace(/[.\/]/g, m => m + ' ').replace(HONOR, '').replace(HONOR, '').replace(/(^|\s)عبد\s+/g, '$1عبد').replace(/[.\/,،:]/g, ' ').replace(/\s+/g, ' ').trim();
	const words = s => nameKey(s).split(' ').filter(Boolean).map(w => w.replace(/^ال(?=..)/, ''));
	// "د. أحمد سليمان" / "الشيخ زكريا حسيني" inside a longer name → {name, dr}
	function extractSheikh(text) {
		const t = decode(text).replace(/\s+/g, ' ').trim();
		const m = t.match(/(?:^|\s)(فضيلة\s+)?(الشيخ\s+الدكتور|الشيخ\s+د\s*[.\/]|الشيخ|الدكتور|د\s*[.\/])\s*(.+)$/);
		if (!m) return null;
		const name = m[3].replace(/\s*\(.*$/, '').replace(/\s*(?:حفظه الله|رحمه الله)\s*$/, '').trim();
		if (name.split(' ').length < 2) return null;
		return { name, dr: /د|الدكتور/.test(m[2]) };
	}
	// Existing sheikh for a name: the full name; else the name's words (≥2) all in the sheikh's name («أحمد سليمان» →
	// «أحمد سليمان أيوب»), or the sheikh's words all in the name («أحمد سليمان أيوب» in a longer form of his name).
	// Never by the first two words alone: «محمد حسن عبد الغفار» was given to «محمد حسن يعقوب». Only one possible sheikh counts.
	function matchSheikh(name) {
		const w = words(name);
		if (w.length < 2) return 0;
		const joined = w.join(' ');
		const exact = D.sheikhs.filter(s => words(s.name).join(' ') === joined);
		if (exact.length === 1) return exact[0].id;
		const hits = D.sheikhs.filter(s => {
			const tw = words(s.name);
			return tw.length >= 2 && (w.every(x => tw.includes(x)) || tw.every(x => w.includes(x)));
		});
		return hits.length === 1 ? hits[0].id : 0;
	}
	const sheikhById = id => D.sheikhs.find(s => s.id === +id);

	/* ---------- Links ---------- */
	function detect(url) {
		let u; try { u = new URL(url); } catch (_) { return { kind: 'unknown' }; }
		if (!/^https?:$/.test(u.protocol)) return { kind: 'unknown' };
		const m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/)([\w-]{11})/i);
		if (m) return { kind: 'youtube', yt: m[1], short: /\/shorts\//i.test(url) };
		const ext = (u.pathname.split('.').pop() || '').toLowerCase();
		const map = { mp4: 'video', webm: 'video', m3u8: 'video', mp3: 'audio', m4a: 'audio', ogg: 'audio', wav: 'audio', pdf: 'pdf' };
		return map[ext] ? { kind: map[ext], ext } : { kind: 'unknown' };
	}
	const KIND_LABEL = { youtube: 'يوتيوب', video: 'ملف فيديو', audio: 'ملف صوتي', pdf: 'PDF' };
	const fileName = url => { try { return decodeURIComponent(new URL(url).pathname.split('/').pop()); } catch (_) { return url; } };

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
	const Src = { mode: 'direct', directOk: false, lastAt: 0 };
	let run = null; // the running scan/import: { stop: bool }
	const srcUrl = (route, params) => D.source + '?' + new URLSearchParams(Object.assign({ rest_route: route }, params || {}));
	async function getDirect(url) {
		const ctl = new AbortController(), timer = setTimeout(() => ctl.abort(), 60000);
		try {
			const r = await fetch(url, { credentials: 'same-origin', signal: ctl.signal }); // never sent to another site
			if (!r.ok) { const e = new Error('HTTP ' + r.status); e.status = r.status; throw e; }
			return { body: await r.json(), total: +r.headers.get('X-WP-Total') || 0, totalPages: +r.headers.get('X-WP-TotalPages') || 0 };
		} finally { clearTimeout(timer); }
	}
	const getProxy = url => api({ path: '/tawhed/v1/importer/proxy?url=' + encodeURIComponent(url) });
	async function src(route, params, onWait) {
		const url = srcUrl(route, params);
		let wait = 2000;
		for (let i = 0; ; i++) {
			if (run && run.stop) throw Object.assign(new Error('أُوقف'), { stopped: true });
			const gap = Src.lastAt + PAUSE - Date.now();
			if (gap > 0) await sleep(gap);
			Src.lastAt = Date.now();
			try {
				const r = Src.mode === 'proxy' ? await getProxy(url) : await getDirect(url);
				if (Src.mode === 'direct') Src.directOk = true; else Src.proxyOk = true;
				paintSrc();
				return r;
			} catch (e) {
				Src.lastAt = Date.now();
				if (e.status && e.status >= 400 && e.status < 500 && ![408, 429].includes(e.status)) throw e;
				// The browser has not managed to read the site itself yet (CORS or network): try the server proxy once.
				if (Src.mode === 'direct' && !Src.directOk && !Src.proxyFailed && e instanceof TypeError) { Src.mode = 'proxy'; continue; }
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
	let SCAN = { cats: {} }; // per category: { page, totalPages, done }
	let NAMES = {}; // normalised unknown name → sheikh id (0 = none) chosen by the editor
	let LOG = [];
	const catById = id => CATS.find(c => c.id === +id);

	/* ---------- Step 1: suggestions ---------- */
	const SECTION_WORDS = [
		['recitation', /تلاوات|تلاوه|القران الكريم|قرانيه/], ['video', /مرئيات|مرئي|فيديو|مقاطع/], ['consult', /استشارات|فتاوي|فتوي|استشاره/],
		['article', /مقالات|مقال|زاد الواعظين/], ['magazine', /مجله/], ['book', /كتب|مكتبه|كتاب/], ['audio', /صوتيات|صوتي|دروس|محاضرات/],
	];
	const sectionOf = name => { const n = norm(name); const hit = SECTION_WORDS.find(([, re]) => re.test(n)); return hit ? hit[0] : ''; };
	const ancestors = c => { const out = []; let p = catById(c.parent); while (p && out.length < 10) { out.push(p); p = catById(p.parent); } return out; };
	const findTerm = (list, name) => (list || []).find(t => norm(t.name) === norm(name));
	function suggest(c) {
		const row = { role: 'ignore', section: '', cat: 0, catNew: '', sheikh: 0, sheikhNew: '', sheikhDr: false, series: 0, seriesNew: '', scan: false, name: c.name, path: c.path, parent: c.parent, count: c.count };
		const anc = ancestors(c), nm = c.name, top = anc[anc.length - 1];
		if (!c.count || /الاقسام الرئيسيه/.test(norm(nm)) && !c.parent) return row;
		if (top && /سلاسل/.test(norm(top.name))) {
			const [title, who] = nm.split(/\s+[-–]\s+/);
			row.role = 'series';
			// Two sheikhs explaining the same book are two series: keep the sheikh in the name when the title repeats.
			const twin = CATS.some(o => o.id !== c.id && o.parent === c.parent && norm(o.name.split(/\s+[-–]\s+/)[0]) === norm(title));
			const label = twin ? nm.trim() : title.trim();
			const t = findTerm(D.seriesList, label);
			if (t) row.series = t.id; else row.seriesNew = label;
			const sk = who && (extractSheikh(who) || { name: who.trim(), dr: false });
			if (sk) { row.sheikh = matchSheikh(sk.name); if (!row.sheikh) { row.sheikhNew = sk.name; row.sheikhDr = sk.dr; } }
			return row;
		}
		if (!c.parent && /سلاسل/.test(norm(nm))) return row;
		if (/مسابقه|اعلان|تعليم/.test(norm(nm))) return row; // competitions and notices are not content sections
		const sk = extractSheikh(nm), sec = sectionOf(nm) || (anc.map(a => sectionOf(a.name)).find(Boolean) || '');
		if (sk) {
			row.role = 'sheikh'; row.section = sec;
			row.sheikh = matchSheikh(sk.name);
			if (!row.sheikh) { row.sheikhNew = sk.name; row.sheikhDr = sk.dr; }
			return row;
		}
		if (!sec) return row;
		row.role = 'section'; row.section = sec;
		const tax = SEC[sec].catTax;
		if (tax && c.parent && anc.some(a => sectionOf(a.name))) {
			// A sub-category ("استشارات الطهارة والصلاة") → a category of the section with the section word removed.
			const label = nm.replace(/^(استشارات|فتاوى|فتاوي|صوتيات|مرئيات|مقالات|كتب|مقاطع)\s+/, '').trim() || nm;
			const t = findTerm(D.cats[tax], label) || findTerm(D.cats[tax], nm);
			if (t) row.cat = t.id; else row.catNew = label;
		} else if (tax) {
			const t = findTerm(D.cats[tax], nm);
			if (t) row.cat = t.id; // "مقاطع" → the existing «مقاطع»; "صوتيات" (the section itself) → no category
		}
		return row;
	}
	// Scan only the outermost section categories: their posts include their sub-categories' posts.
	function defaultScan() {
		for (const c of CATS) {
			const r = M[c.id]; if (!r) continue;
			r.scan = r.role === 'section' && r.count > 0 && !ancestors(c).some(a => M[a.id] && M[a.id].role === 'section');
		}
	}

	/* ---------- Resolving one item against the current mapping ---------- */
	function sheikhRef(r) { return r.sheikh ? { id: r.sheikh } : r.sheikhNew ? { name: r.sheikhNew, dr: r.sheikhDr } : null; }
	function resolve(it) {
		const rows = it.cats.map(id => [id, M[id]]).filter(([, r]) => r && r.role !== 'ignore');
		const issues = it.parseError ? [['bad', 'تعذّرت قراءة نص المنشور: ' + it.parseError]] : [];
		let secRows = rows.filter(([, r]) => r.role === 'section' && r.section);
		// The most specific category wins over its parent ("مقالات مجلة التوحيد" over "مجلة التوحيد").
		secRows = secRows.filter(([id]) => !secRows.some(([o]) => o !== id && catById(o) && ancestors(catById(o)).some(a => a.id === +id)));
		const secs = [...new Set(secRows.map(([, r]) => r.section))];
		let section = '';
		if (secs.length === 1) section = secs[0];
		else if (secs.length > 1) {
			section = M[it.from] && secs.includes(M[it.from].section) ? M[it.from].section : secs[0];
			issues.push(['warn', 'في أكثر من قسم: ' + secs.map(s => SEC[s].plural).join('، ')]);
		} else {
			const hint = rows.find(([, r]) => r.role === 'sheikh' && r.section);
			if (hint) section = hint[1].section;
		}
		if (!section) return { section: '', issues: [['bad', 'لا قسم له في الربط']] };
		// The approved rule: sound without a video goes to الصوتيات. An item of a videos category whose only media is an
		// audio file is imported there (and published), not left as a draft with a suggestion.
		if (SEC[section].media === 'video' && SEC.audio && it.links.some(l => l.kind === 'audio') && !it.links.some(l => l.kind === 'youtube' || l.kind === 'video')) {
			section = 'audio';
			issues.push(['warn', 'نُقل إلى الصوتيات لأنه ملف صوتي']);
		}
		const S = SEC[section];
		const cats = [], sheikhs = [], seen = new Set();
		let series = null;
		const addSheikh = ref => { if (!ref) return; const k = ref.id ? 'i' + ref.id : 'n' + nameKey(ref.name); if (!seen.has(k)) { seen.add(k); sheikhs.push(ref); } };
		for (const [, r] of rows) {
			if (r.role === 'section' && r.section === section && S.catTax) {
				if (r.cat) cats.push({ id: r.cat }); else if (r.catNew) cats.push({ name: r.catNew });
			}
			if (r.role === 'sheikh') addSheikh(sheikhRef(r));
			if (r.role === 'series' && !series) { series = r.series ? { id: r.series } : r.seriesNew ? { name: r.seriesNew } : null; addSheikh(sheikhRef(r)); }
		}
		// No sheikh from the categories: the name written in the title or the video's title, when it matches.
		let unknown = '';
		if (!sheikhs.length && it.nameHint) {
			const k = nameKey(it.nameHint.name);
			const chosen = NAMES[k];
			const id = chosen !== undefined ? +chosen : matchSheikh(it.nameHint.name);
			if (id) addSheikh({ id }); else if (chosen === undefined) unknown = it.nameHint.name;
		}
		if (S.people) {
			if (unknown) issues.push(['bad', 'شيخ غير معروف: ' + unknown]);
			else if (!sheikhs.length && SEC[section].people && section !== 'book' && section !== 'article') issues.push(['bad', 'بلا شيخ']);
		}
		if (!S.people) sheikhs.length = 0;
		if (!S.series) series = null;

		// Link
		const L = it.links;
		const pick = kinds => { for (const k of kinds) { const l = L.find(x => x.kind === k); if (l) return l; } return null; };
		let media = null;
		if (S.media === 'video') { media = pick(['youtube', 'video']); if (!media && pick(['audio'])) issues.push(['bad', 'لا رابط فيديو، وفيه ملف صوتي (قد يناسب الصوتيات)']); }
		else if (S.media === 'audio') { media = pick(['audio', 'youtube']); if (media && media.kind === 'youtube') issues.push(['warn', 'رابط يوتيوب في قسم صوتي']); }
		else if (S.media === 'pdf') media = pick(['pdf']);
		else media = pick(['audio', 'youtube', 'video']);
		if (!media && S.media !== 'none' && S.media !== 'av') issues.push(['bad', 'لا رابط']); // av: a recording is optional
		if (media && section === 'consult') issues.push(['warn', 'استشارة مسجّلة (' + KIND_LABEL[media.kind] + '): يظهر مشغّلها في صفحتها']);
		const attachments = S.attach ? L.filter(l => l !== media && (l.kind === 'pdf' || l.kind === 'audio')).map(l => ({ title: l.text || fileName(l.url), url: l.url })) : [];
		const unused = L.filter(l => l !== media && !attachments.some(a => a.url === l.url) && !(media && media.kind !== 'youtube' && l.kind === 'youtube'));
		if (unused.length) issues.push(['warn', `روابط أخرى لن تُستورد (${unused.length}): ` + unused.map(l => KIND_LABEL[l.kind]).join('، ')]);
		if (media && media.kind !== 'youtube' && L.some(l => l.kind === 'youtube')) issues.push(['warn', 'له نسخة على يوتيوب أيضًا']);

		// Image: the item's own featured image; else an image inside it; YouTube's picture only as the last fallback.
		let image = null;
		if (S.image) {
			if (it.fmUrl) image = { key: 'm' + it.fm, url: it.fmUrl, thumb: it.fmThumb || it.fmUrl };
			else if (it.contentImg) { image = { key: it.contentImg, url: it.contentImg, thumb: it.contentImg }; issues.push(['warn', 'الصورة من داخل المحتوى']); }
			else if (media && media.kind === 'youtube') { const u = `https://i.ytimg.com/vi/${media.yt}/hqdefault.jpg`; image = { key: u, url: u, thumb: u }; issues.push(['warn', 'صورة يوتيوب بديلة']); }
			else if (media && media.kind === 'pdf') issues.push(['warn', 'الغلاف من أول صفحة في الملف']);
			else issues.push(['warn', 'بلا صورة مصممة (تُعرض الصورة البديلة)']);
			if (it.fm && !it.fmUrl && it.fmMissing) issues.push(['warn', 'الصورة البارزة غير موجودة في الموقع الحالي']);
		}

		// Section fields, only from what is written
		const fields = {};
		const t = norm(it.title);
		if (section === 'recitation') {
			// Its surahs (one or more), its kind and its narration, read from the title (TawhedAdmin.recDetect, shared
			// with «مراجعة المسودات»). Only a title that says neither a surah nor a kind waits as a draft.
			const d = A.recDetect(it.title);
			if (d.surahs.length) { fields.tawhed_surah = d.surahs[0]; fields.tawhed_surahs = d.surahs.join(','); }
			if (d.kind) fields.tawhed_rec_kind = d.kind;
			if (d.riwaya) fields._riwaya = d.riwaya;
			if (d.kind === null) issues.push(['bad', 'السورة غير معروفة']);
		}
		let title = it.title;
		if (section === 'magazine') {
			// An issue is named by Hijri month and year: «عدد محرم 1447 هـ». The month comes from the issue's own label;
			// in a year table of exactly 12 issues without month names, from its row (the 12 issues are in month order).
			const y = t.match(/(1[34]\d\d)\s*ه/) || (it.issueOf ? t.match(/(1[34]\d\d)/) : null);
			const month = monthOf(norm(it.issueLabel || '')) || monthInTitle(t) || (it.issueOf && it.issueCount === 12 ? it.issueRow : 0);
			if (y) fields.tawhed_year = y[1]; else issues.push(['bad', 'السنة الهجرية غير معروفة']);
			if (month) { fields.tawhed_hmonth = month; if (!monthOf(norm(it.issueLabel || '')) && !monthInTitle(t)) issues.push(['warn', 'الشهر من ترتيب العدد في جدول السنة']); }
			else issues.push(['bad', 'الشهر الهجري غير معروف']);
			if (month && y) title = issueName(month, y[1]);
			// A combined issue («محرم إلى جمادى الأولى») keeps the months as the table gives them.
			const lbl = (it.issueLabel || '').replace(/\s+/g, ' ').trim();
			if (month && y && MONTH_RX.filter(rx => rx.test(norm(lbl))).length > 1) title = 'عدد ' + lbl + ' ' + y[1] + ' هـ';
			if (it.issueOf && it.fmUrl) issues.push(['warn', 'صورة السنة كلها، لا صورة العدد']);
		}
		if (section === 'book') {
			// The author: a sheikh of the site, else the name written in the book's description («تأليف: …», «للشيخ …»).
			const names = sheikhs.map(r => r.id ? (sheikhById(r.id) || {}).name : r.name).filter(Boolean);
			const written = authorIn(it.desc);
			if (names.length) fields.tawhed_author = names.join('، ');
			else if (written) { fields.tawhed_author = written; issues.push(['warn', 'المؤلف من نص الوصف: ' + written]); }
			else issues.push(['warn', 'المؤلف غير معروف']);
		}
		let question = '', body = it.desc;
		if (section === 'consult') {
			question = it.qa ? it.qa.q : '';
			body = it.qa ? it.qa.a : it.html;
			if (!it.qa) issues.push([media ? 'warn' : 'bad', media ? 'لا نص مكتوب للسؤال' : 'تعذّر فصل السؤال عن الجواب: النص كله في الجواب']);
		} else if (S.richBody) body = it.html;

		let order = 0;
		if (series) {
			if (it.order) { order = it.order; if (!it.orderSure) issues.push(['warn', 'ترتيب مستنتج: ' + order]); }
			else issues.push(['warn', 'ترتيبه في السلسلة غير معروف']);
		}
		const dup = D.imported[it.id];
		if (dup) issues.unshift(['done', dup[2] === 'trash' ? 'مستورد ثم حُذف' : 'مستورد سابقًا']);
		return { section, title, cats, sheikhs, series, order, media, attachments, image, fields, question, body, issues, dup };
	}

	/* ---------- Parsing one old post ---------- */
	const ORD = { 'الاول': 1, 'الثاني': 2, 'الثالث': 3, 'الرابع': 4, 'الخامس': 5, 'السادس': 6, 'السابع': 7, 'الثامن': 8, 'التاسع': 9, 'العاشر': 10 };
	function orderFromTitle(title) {
		const t = norm(title);
		let m = t.match(/(?:الدرس|الحلقه|المجلس|المحاضره|اللقاء|الجزء|الشريط|درس|حلقه|مجلس|محاضره)\s*(?:رقم\s*)?(\d+)/);
		if (m) return [+m[1], true];
		m = t.match(/(?:الدرس|الحلقه|المجلس|المحاضره|اللقاء|الجزء)\s+(الاول|الثاني|الثالث|الرابع|الخامس|السادس|السابع|الثامن|التاسع|العاشر)(?!\s+عشر)/);
		if (m) return [ORD[m[1]], true];
		m = decode(title).match(/\(\s*([0-9٠-٩]+)\s*\)\s*$/); // "شرح العقيدة الطحاوية (3)"
		if (m) return [+AR_DIGITS(m[1]), true];
		m = t.match(/(\d+)\s*$/) || t.match(/^\s*(\d+)\s*[-–.:]/);
		if (m && +m[1] > 0 && +m[1] < 1000) return [+m[1], false];
		return [0, false];
	}
	// Splits "عنوان - فضيلة الشيخ فلان" / "عنوان l الشيخ فلان": the name part only when it is a sheikh's name.
	function splitTitle(raw) {
		const parts = raw.split(/\s+(?:l|\||–|-|ـ)\s+/);
		for (let i = parts.length - 1; i > 0; i--) {
			const sk = extractSheikh(parts[i]);
			if (sk && /^(فضيلة\s+)?(الشيخ|الدكتور|د\s*[.\/])/.test(parts[i].trim())) return { title: parts.slice(0, i).join(' - ').trim(), sk };
		}
		return { title: raw.trim(), sk: null };
	}
	const BLOCKS = 'p,h1,h2,h3,h4,h5,h6,li,pre,table,figure,blockquote,ul,ol';
	function cleanHTML(box, dropUrls) {
		box.querySelectorAll('script,style,noscript,iframe,audio,video,object,embed,form,input,button,figure.wp-block-embed,figure.wp-block-audio,figure.wp-block-video,.wp-block-file').forEach(n => n.remove());
		box.querySelectorAll('a[href]').forEach(a => { if (dropUrls.has(a.href) || dropUrls.has(a.getAttribute('href'))) a.remove(); });
		box.querySelectorAll('*').forEach(el => {
			for (const at of Array.from(el.attributes)) if (!['href', 'src', 'alt', 'title', 'colspan', 'rowspan'].includes(at.name)) el.removeAttribute(at.name);
		});
		box.querySelectorAll('span,div,font').forEach(el => el.replaceWith(...el.childNodes));
		box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li,blockquote,strong,em,b').forEach(el => { if (!el.textContent.trim() && !el.querySelector('img')) el.remove(); });
		return box.innerHTML.replace(/\n{3,}/g, '\n\n').trim();
	}
	// The description's text: its paragraphs, or, when the text is not in paragraphs (plain lines in a div), all of it.
	const textOf = box => Array.from(box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li')).filter(el => !el.parentElement.closest('p,li')).map(el => el.textContent.trim()).filter(Boolean).join('\n\n')
		|| (box.innerText || box.textContent || '').replace(/[ \t]+/g, ' ').replace(/\s*\n\s*/g, '\n').trim();
	// An author's name written in a text: «تأليف: فلان», «المؤلف: …», «بقلم …», «للشيخ …», «إعداد …». Titles are dropped.
	function authorIn(text) {
		const m = String(text || '').replace(/(^|\s)د\.\s*/g, '$1د/ ').match(/(?:تأليف|تاليف|المؤلف|المؤلّف|بقلم|إعداد|اعداد|جمع وترتيب|للشيخ|للدكتور|لفضيلة الشيخ)\s*[:：\-–]?\s*([^\n،,.:(]{3,60})/);
		if (!m) return '';
		const name = m[1].replace(/^(فضيلة\s+)?(الشيخ|الدكتور|د\s*[\/.]|الأستاذ)\s*/, '').replace(/\s+(حفظه|رحمه)\s+الله.*$/, '').trim();
		return name.split(/\s+/).length >= 2 ? name : '';
	}
	function parseQA(box) {
		const blocks = Array.from(box.querySelectorAll('p,h1,h2,h3,h4,h5,h6,li,pre'));
		const Q = /^\s*(?:السؤال|نص السؤال|سؤال)\s*[:：]?\s*/, Aw = /^\s*(?:الجواب|الإجابة|الاجابة|الرد|الجـواب)\s*[:：]?\s*/;
		const qi = blocks.findIndex(b => Q.test(b.textContent) && b.textContent.replace(Q, '').length < b.textContent.length);
		const ai = blocks.findIndex((b, i) => i > qi && Aw.test(b.textContent));
		if (qi < 0 || ai < 0) return null;
		const q = [blocks[qi].textContent.replace(Q, '').trim()].concat(blocks.slice(qi + 1, ai).map(b => b.textContent.trim())).filter(Boolean).join('\n');
		const rest = document.createElement('div');
		const first = blocks[ai].textContent.replace(Aw, '').trim();
		if (first) { const p = document.createElement('p'); p.textContent = first; rest.appendChild(p); }
		blocks.slice(ai + 1).forEach(b => rest.appendChild(b.cloneNode(true)));
		const a = cleanHTML(rest, new Set());
		return q && a ? { q, a } : null;
	}
	function parsePost(p, from) {
		const raw = cleanName(p.title && p.title.rendered);
		const html = (p.content && p.content.rendered) || '';
		const doc = new DOMParser().parseFromString('<div id="r">' + html + '</div>', 'text/html');
		const box = doc.getElementById('r');
		// Every link in the content: players, file links, embedded PDF viewers (?file=…), and bare URLs in the text.
		const found = [], seenUrl = new Set();
		const add = (url, text) => {
			if (!url) return;
			try { url = new URL(url, D.source).href; } catch (_) { return; }
			try { new URL(url).searchParams.forEach(v => { if (/^https?:\/\//.test(v)) add(v, text); }); } catch (_) {}
			const d = detect(url);
			if (d.kind === 'unknown') return;
			const key = d.kind === 'youtube' ? 'yt:' + d.yt : url;
			if (seenUrl.has(key)) return;
			seenUrl.add(key); found.push(Object.assign({ url: d.kind === 'youtube' ? (d.short ? 'https://www.youtube.com/shorts/' : 'https://www.youtube.com/watch?v=') + d.yt : url, text: (text || '').trim().slice(0, 150) }, d));
		};
		box.querySelectorAll('iframe[src],audio[src],video[src],source[src],embed[src]').forEach(el => add(el.getAttribute('src')));
		box.querySelectorAll('object[data]').forEach(el => add(el.getAttribute('data')));
		box.querySelectorAll('a[href]').forEach(el => add(el.getAttribute('href'), el.textContent));
		(html.match(/https?:\/\/[^\s"'<>\]]+/g) || []).forEach(u => add(decode(u)));
		const ifr = box.querySelector('iframe[title]');
		const split = splitTitle(raw);
		let nameHint = split.sk;
		if (!nameHint && ifr) { const s2 = splitTitle(decode(ifr.getAttribute('title'))); nameHint = s2.sk; }
		// The item's picture inside its text: never a small icon (the PDF icon beside a download link, 40×49).
		const img = Array.from(box.querySelectorAll('img[src]')).filter(i => !(+i.getAttribute('width') && +i.getAttribute('width') <= 80) && !i.closest('a[href$=".pdf" i]')).map(i => i.getAttribute('src')).find(s => /^https?:/.test(s));
		const qa = parseQA(box.cloneNode(true));
		const drop = new Set(found.map(l => l.url).concat(Array.from(box.querySelectorAll('a[href]')).map(a => a.getAttribute('href')).filter(h => detect(h).kind !== 'unknown')));
		const cleanBox = box.cloneNode(true);
		const cleaned = cleanHTML(cleanBox, drop);
		const tmp = doc.createElement('div'); tmp.innerHTML = cleaned;
		const [order, orderSure] = orderFromTitle(split.title);
		// A table of issues (the magazine's year pages): one row per issue with its PDF.
		// A malformed address in one row («http://», «https://site:port») used to throw here and stop the whole scan.
		const abs = h => { try { return new URL(h, D.source).href; } catch (_) { return ''; } };
		const rows = Array.from(box.querySelectorAll('tr')).map(tr => {
			const a = Array.from(tr.querySelectorAll('a[href]')).find(x => { const u = abs(x.getAttribute('href')); return u && detect(u).kind === 'pdf'; });
			const cells = Array.from(tr.querySelectorAll('td')).map(td => td.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean);
			const label = cells.find(c => !/^\d+$/.test(AR_DIGITS(c))) || '';
			return a && label ? { label, url: abs(a.getAttribute('href')) } : null;
		}).filter(Boolean);
		return {
			rows,
			id: p.id, from, link: p.link, date: p.date, title: split.title, rawTitle: raw, cats: p.categories || [], fm: p.featured_media || 0,
			links: found, nameHint, contentImg: img || '', html: cleaned, desc: textOf(tmp), qa, order, orderSure,
			checked: !D.imported[p.id],
		};
	}
	// One post that cannot be read never stops the scan (before, the scan stopped on it, and the automatic import tried
	// the same page again every minute without end): it is kept with what is known, flagged, and imported as a draft.
	function parsePostSafe(p, from) {
		try { return parsePost(p, from); }
		catch (e) {
			const title = cleanName(p.title && p.title.rendered);
			return { rows: [], id: p.id, from, link: p.link, date: p.date, title, rawTitle: title, cats: p.categories || [], fm: p.featured_media || 0,
				links: [], nameHint: null, contentImg: '', html: '', desc: '', qa: null, order: 0, orderSure: false, checked: !D.imported[p.id],
				parseError: String((e && e.message) || e).slice(0, 120) };
		}
	}

	/* ---------- Layout ---------- */
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-cloud-download"></i> استيراد من الموقع الحالي</h1><span class="tve-status" id="tviSrc"></span></div>
	<p class="hint tvi-lead">تنقل محتوى الموقع الحالي إلى أقسامه الجديدة على مهل، دون تغيير شيء فيه.</p>
	<div class="tvi-auto" id="tviAuto" hidden></div>
	<nav class="tvi-steps" id="tviSteps">
		<button type="button" data-step="1" class="on"><b>1</b> ربط التصنيفات</button>
		<button type="button" data-step="2"><b>2</b> الفحص والمراجعة</button>
		<button type="button" data-step="3"><b>3</b> الاستيراد والسجل</button>
	</nav>
	<div id="tveNotice"></div>
	<section data-pane="1">
		<div class="tve-card"><h2><i class="ti ti-arrows-shuffle"></i>تصنيفات الموقع الحالي وأين تذهب</h2>
			<div class="tve-body">
				<p class="hint">اختر لكل تصنيف دوره: قسم أو شيخ أو سلسلة أو تجاهل.</p>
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
				<p class="hint">تُفحص التصنيفات المعلَّمة، ويمكن الإيقاف والمتابعة لاحقًا.</p>
				<div class="tve-row tvi-ctl">
					<button type="button" class="tve-btn pri" id="tviScan"><i class="ti ti-player-play"></i>بدء الفحص / المتابعة</button>
					<button type="button" class="tve-btn" id="tviStop" disabled><i class="ti ti-player-stop"></i>إيقاف</button>
					<label class="tvi-lim">التوقف بعد<input type="number" min="0" step="20" id="tviLimit" value="0"> مادة (0 = الكل)</label>
					<button type="button" class="tve-btn" id="tviReset"><i class="ti ti-trash"></i>مسح نتائج الفحص</button>
				</div>
				<div class="tvi-prog"><div class="bar"><span id="tviBar"></span></div><p class="hint" id="tviProg"></p></div>
			</div></div>
		<div class="tve-card" id="tviNamesCard" hidden><h2><i class="ti ti-user-question"></i>أسماء مشايخ لم تُطابَق</h2>
			<div class="tve-body"><p class="hint">أسماء في العناوين لا تطابق أحدًا من الدعاة: اختر صاحبها أو أضفه.</p><div id="tviNames" class="tvi-names"></div></div></div>
		<div class="tve-card"><h2><i class="ti ti-list-check"></i>المراجعة</h2>
			<div class="tve-body">
				<div class="tvi-filters"><label class="tvi-q"><i class="ti ti-search"></i><input type="search" id="tviQ" placeholder="ابحث في العناوين"></label><div id="tviFSec"></div><div id="tviFIss"></div></div>
				<div class="tve-row"><span class="hint" id="tviSel"></span></div>
				<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th><input type="checkbox" id="tviAll" aria-label="تحديد الكل"></th><th>الصورة</th><th>العنوان</th><th>القسم والتصنيف</th><th>الشيخ</th><th>الرابط</th><th>ملاحظات</th></tr></thead><tbody id="tviRows"></tbody></table></div>
				<div class="tvl-more"><button type="button" class="tve-btn" id="tviMore" style="display:none"><i class="ti ti-chevron-down"></i>عرض المزيد</button></div>
			</div></div>
	</section>
	<section data-pane="3" hidden>
		<div class="tve-card"><h2><i class="ti ti-file-import"></i>الاستيراد</h2>
			<div class="tve-body">
				<p class="hint">تُستورد المواد المحددة واحدة تلو الأخرى، وما استُورد سابقًا يُتخطى.</p>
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
	function paintSrc() { $('#tviSrc').textContent = Src.mode === 'proxy' ? 'القراءة عبر خادم موقعك' : 'القراءة من المتصفح مباشرة'; }
	$('#tviSteps').addEventListener('click', e => {
		const b = e.target.closest('[data-step]'); if (!b) return;
		$$('#tviSteps button').forEach(x => x.classList.toggle('on', x === b));
		$$('[data-pane]').forEach(p => { p.hidden = p.dataset.pane !== b.dataset.step; });
		if (b.dataset.step === '2') paintReview();
		if (b.dataset.step === '3') { paintLog(); paintImportCount(); }
	});

	/* ---------- Step 1 UI ---------- */
	const SECTION_OPTS = sel => `<option value="">— القسم —</option>` + Object.entries(SEC).map(([k, s]) => `<option value="${k}"${k === sel ? ' selected' : ''}>${esc(s.plural)}</option>`).join('');
	const sheikhItems = (r, allowNone) => (allowNone ? [{ value: '0', label: '— بلا شيخ —' }] : []).concat(D.sheikhs.map(sheikhItem)).concat(r.sheikhNew || !r.sheikh ? [{ value: 'new', label: 'شيخ جديد: «' + (r.sheikhNew || '…') + '»', icon: 'ti-user-plus' }] : []);
	function rowHTML(c) {
		const r = M[c.id], depth = ancestors(c).length;
		return `<div class="tvi-mrow role-${r.role}" data-cat="${c.id}">
			<div class="tvi-mname" style="padding-inline-start:${depth * 18}px"><span>${esc(c.name)}</span><span class="n">${c.count}</span>${depth ? `<small>${esc(c.path)}</small>` : ''}</div>
			<select data-k="role" aria-label="الدور"><option value="section"${r.role === 'section' ? ' selected' : ''}>قسم</option><option value="sheikh"${r.role === 'sheikh' ? ' selected' : ''}>شيخ</option><option value="series"${r.role === 'series' ? ' selected' : ''}>سلسلة</option><option value="ignore"${r.role === 'ignore' ? ' selected' : ''}>تجاهل</option></select>
			<div class="tvi-mt"></div>
		</div>`;
	}
	function paintTarget(el) {
		const id = +el.dataset.cat, r = M[id], box = el.querySelector('.tvi-mt');
		el.className = 'tvi-mrow role-' + r.role;
		if (r.role === 'ignore') { box.innerHTML = '<span class="hint">لا يُستورد منه شيء</span>'; return; }
		if (r.role === 'section') {
			const tax = r.section && SEC[r.section].catTax;
			box.innerHTML = `<select data-k="section">${SECTION_OPTS(r.section)}</select>${tax ? '<div data-combo="cat"></div>' : ''}<input type="text" data-k="catNew" placeholder="اسم التصنيف الجديد" value="${esc(r.catNew)}"${tax && !r.cat && r.catNew ? '' : ' hidden'}>
				<label class="tvi-scan"><input type="checkbox" data-k="scan"${r.scan ? ' checked' : ''}> يُفحص</label>`;
			if (tax) {
				const items = [{ value: '0', label: '— بلا تصنيف —' }].concat((D.cats[tax] || []).map(t => ({ value: String(t.id), label: t.name }))).concat([{ value: 'new', label: 'تصنيف جديد' + (r.catNew ? ': «' + r.catNew + '»' : ''), icon: 'ti-plus' }]);
				TawhedCombo.create(box.querySelector('[data-combo="cat"]'), { placeholder: 'ابحث عن تصنيف', items, value: r.cat ? String(r.cat) : r.catNew ? 'new' : '0', onChange: v => {
					if (v === 'new') { r.cat = 0; r.catNew = r.catNew || r.name; } else { r.cat = +v; r.catNew = ''; }
					paintTarget(el);
				} });
			}
			return;
		}
		const withSheikh = `<div data-combo="sheikh"></div><input type="text" data-k="sheikhNew" placeholder="اسم الشيخ الجديد" value="${esc(r.sheikhNew)}"${!r.sheikh && r.sheikhNew ? '' : ' hidden'}><label class="tvi-scan"${!r.sheikh && r.sheikhNew ? '' : ' hidden'}><input type="checkbox" data-k="sheikhDr"${r.sheikhDr ? ' checked' : ''}> دكتور</label>`;
		if (r.role === 'sheikh') {
			box.innerHTML = withSheikh + `<select data-k="section" title="القسم عند غياب تصنيف القسم">${SECTION_OPTS(r.section).replace('— القسم —', '— القسم من تصنيف آخر —')}</select>`;
		} else {
			box.innerHTML = `<div data-combo="series"></div><input type="text" data-k="seriesNew" placeholder="اسم السلسلة الجديدة" value="${esc(r.seriesNew)}"${!r.series && r.seriesNew ? '' : ' hidden'}>` + withSheikh;
			const items = D.seriesList.map(t => ({ value: String(t.id), label: t.name, icon: 'ti-list-numbers' })).concat([{ value: 'new', label: 'سلسلة جديدة' + (r.seriesNew ? ': «' + r.seriesNew + '»' : ''), icon: 'ti-plus' }]);
			TawhedCombo.create(box.querySelector('[data-combo="series"]'), { placeholder: 'ابحث عن سلسلة', items, value: r.series ? String(r.series) : 'new', onChange: v => {
				if (v === 'new') { r.series = 0; r.seriesNew = r.seriesNew || r.name.split(/\s+[-–]\s+/)[0]; } else { r.series = +v; r.seriesNew = ''; }
				paintTarget(el);
			} });
		}
		TawhedCombo.create(box.querySelector('[data-combo="sheikh"]'), { placeholder: 'ابحث عن اسم', items: sheikhItems(r, true), value: r.sheikh ? String(r.sheikh) : r.sheikhNew ? 'new' : '0', onChange: v => {
			if (v === 'new') { r.sheikh = 0; r.sheikhNew = r.sheikhNew || ''; } else { r.sheikh = +v; r.sheikhNew = ''; }
			paintTarget(el);
			if (v === 'new') { const i = el.querySelector('[data-k="sheikhNew"]'); i.hidden = false; i.focus(); }
		} });
	}
	function paintMap() {
		const q = norm($('#tviMapQ').value);
		const list = CATS.filter(c => c.count > 0 && M[c.id] && (!q || norm(c.path + ' ' + c.name).includes(q))).sort((a, b) => a.path.localeCompare(b.path, 'ar'));
		$('#tviMap').innerHTML = list.length ? `<div class="tvi-mhead"><span>التصنيف في الموقع الحالي</span><span>الدور</span><span>أين يذهب</span></div>` + list.map(rowHTML).join('')
			: '<p class="hint">لا توجد تصنيفات بعد. اضغط «تحديث التصنيفات من الموقع الحالي».</p>';
		$$('.tvi-mrow').forEach(paintTarget);
	}
	$('#tviMapQ').addEventListener('input', () => { clearTimeout(paintMap.t); paintMap.t = setTimeout(paintMap, 250); });
	$('#tviMap').addEventListener('change', e => {
		const el = e.target.closest('.tvi-mrow'), k = e.target.dataset.k; if (!el || !k) return;
		const r = M[+el.dataset.cat];
		if (k === 'role') {
			const s = suggest(catById(+el.dataset.cat));
			r.role = e.target.value;
			if (r.role === s.role) Object.assign(r, s); // back to its suggestion
			if (r.role === 'section') r.scan = !ancestors(catById(+el.dataset.cat)).some(a => M[a.id] && M[a.id].role === 'section');
			paintTarget(el);
		} else if (k === 'section') {
			r.section = e.target.value; r.cat = 0; r.catNew = '';
			if (r.section && SEC[r.section].catTax) { const t = findTerm(D.cats[SEC[r.section].catTax], r.name); if (t) r.cat = t.id; }
			paintTarget(el);
		} else if (k === 'scan' || k === 'sheikhDr') r[k] = e.target.checked;
		else r[k] = e.target.value.trim();
	});
	async function saveMapping(quiet) {
		const out = {};
		for (const [id, r] of Object.entries(M)) out[id] = r;
		const saved = await api({ path: '/tawhed/v1/importer/mapping', method: 'POST', data: { mapping: out } });
		M = Object.assign({}, saved);
		if (!quiet) notice('حُفظ الربط. يمكنك الانتقال إلى الخطوة الثانية.', 'ok');
	}
	$('#tviSaveMap').addEventListener('click', async e => {
		e.target.disabled = true;
		try { await saveMapping(); } catch (err) { notice('تعذّر الحفظ: ' + esc(err.message || ''), 'bad'); }
		e.target.disabled = false;
	});
	async function loadCats() {
		notice('');
		$('#tviMap').innerHTML = '<p class="tve-loading">جارٍ قراءة تصنيفات الموقع الحالي…</p>';
		const all = [];
		for (let page = 1; page < 20; page++) {
			const r = await src('/wp/v2/categories', { per_page: 100, page, _fields: 'id,name,count,parent' }, m => { $('#tviMap').innerHTML = `<p class="tve-loading">${esc(m)}</p>`; });
			paintSrc();
			all.push(...r.body);
			if (!r.totalPages || page >= r.totalPages) break;
		}
		const byId = {}; all.forEach(c => { byId[c.id] = c; c.name = cleanName(c.name); });
		const path = c => (c.parent && byId[c.parent] ? path(byId[c.parent]) + ' › ' : '') + c.name;
		CATS = all.map(c => ({ id: c.id, name: c.name, parent: c.parent, count: c.count, path: path(c) }));
		const fresh = [];
		for (const c of CATS) {
			if (M[c.id]) Object.assign(M[c.id], { name: c.name, path: c.path, parent: c.parent, count: c.count });
			else { M[c.id] = suggest(c); fresh.push(c.id); }
		}
		if (fresh.length) {
			const keep = {}; fresh.forEach(id => keep[id] = M[id]);
			defaultScan();
			for (const id of Object.keys(M)) if (!keep[id] && D.mapping[id]) M[id].scan = D.mapping[id].scan; // saved choices stay
		}
		paintMap();
		notice(fresh.length ? `قُرئت ${CATS.length} تصنيفًا، منها ${fresh.length} جديدة عليها اقتراحات. راجعها ثم اضغط «حفظ الربط».` : 'التصنيفات محدّثة.', 'ok');
	}
	$('#tviReloadCats').addEventListener('click', () => loadCats().catch(e => notice('تعذّرت قراءة التصنيفات: ' + esc(e.message || ''), 'bad')));
	$('#tviResuggest').addEventListener('click', async () => {
		if (!(await TawhedAdmin.ask({ title: 'إعادة الاقتراح التلقائي لكل التصنيفات؟', text: 'تُستبدل اختياراتك المحفوظة وغير المحفوظة، ولا يُحفظ ذلك حتى تضغط «حفظ الربط».', ok: 'إعادة الاقتراح' }))) return;
		CATS.forEach(c => { M[c.id] = suggest(c); }); defaultScan(); paintMap();
	});

	/* ---------- Step 2: scan ---------- */
	const scanTargets = () => CATS.filter(c => M[c.id] && M[c.id].role === 'section' && M[c.id].scan && c.count > 0);
	function paintProgress(msg) {
		const t = scanTargets();
		let done = 0, all = 0;
		t.forEach(c => { const pages = Math.max(1, Math.ceil(c.count / PER_PAGE)); const st = SCAN.cats[c.id] || {}; all += pages; done += st.done ? pages : Math.min(pages, st.page || 0); });
		$('#tviBar').style.width = all ? Math.round(done / all * 100) + '%' : '0';
		$('#tviProg').textContent = (msg ? msg + ' · ' : '') + `فُحصت ${ITEMS.size} مادة` + (all ? ` · ${Math.round(done / all * 100)}٪ من الصفحات` : '');
	}
	async function fetchImages(items) {
		const need = [...new Set(items.filter(i => i.fm).map(i => i.fm))];
		const got = {};
		for (let k = 0; k < need.length; k += PER_PAGE) {
			const ids = need.slice(k, k + PER_PAGE);
			const r = await src('/wp/v2/media', { include: ids.join(','), per_page: ids.length, _fields: 'id,source_url,media_details.sizes' }, paintProgress);
			r.body.forEach(m => { const z = (m.media_details && m.media_details.sizes) || {}, t = z.medium_large || z.medium || null; got[m.id] = { url: m.source_url, thumb: t ? t.source_url : '' }; });
		}
		items.forEach(i => { if (i.fm) { const g = got[i.fm]; if (g) { i.fmUrl = g.url; i.fmThumb = g.thumb; } else i.fmMissing = true; } });
	}
	// A magazine year page with a table of issues becomes one item per issue. Its id on the new site is
	// old post id × 1000 + row number, and its source URL ends with #row, so each issue is imported once.
	function expandIssues(it) {
		if (!M[it.from] || M[it.from].section !== 'magazine' || it.rows.length < 2) return [it];
		return it.rows.map((row, i) => Object.assign({}, it, {
			id: it.id * 1000 + i + 1, issueOf: it.id, link: it.link + '#' + (i + 1), title: it.title + ' – ' + row.label, issueLabel: row.label, issueRow: i + 1, issueCount: it.rows.length,
			fm: 0, fmUrl: '', fmThumb: '', contentImg: '', // an issue's picture is its own cover, never the year page's picture or the PDF icon in its table
			links: [Object.assign({ url: row.url, text: row.label }, detect(row.url))], html: '', desc: '', rows: [], order: 0, checked: !D.imported[it.id * 1000 + i + 1],
		}));
	}
	async function scan() {
		if (run) return;
		if (!scanTargets().length) { notice('لا يوجد تصنيف عليه علامة «يُفحص». ارجع إلى الخطوة الأولى.', 'bad'); return; }
		run = { stop: false };
		$('#tviScan').disabled = true; $('#tviStop').disabled = false; notice('');
		await saveMapping(true).catch(() => {});
		const limit = +$('#tviLimit').value || 0, start = ITEMS.size;
		try {
			for (const c of scanTargets()) {
				const st = SCAN.cats[c.id] = SCAN.cats[c.id] || { page: 0, totalPages: 0, done: false };
				while (!st.done) {
					if (limit && ITEMS.size - start >= limit) throw Object.assign(new Error(''), { limit: true });
					const page = st.page + 1;
					paintProgress(`فحص «${c.name}»: الصفحة ${page}${st.totalPages ? ' من ' + st.totalPages : ''}`);
					let r;
					try {
						r = await src('/wp/v2/posts', { categories: c.id, per_page: PER_PAGE, page, orderby: 'id', order: 'asc', _fields: 'id,date,title,content,featured_media,categories,link', tawhed_skip_reverted: 1 }, m => paintProgress(m));
					} catch (e) { if (e.status === 400) { st.done = true; break; } throw e; } // past the last page
					const fresh = r.body.filter(p => !ITEMS.has(p.id) && !ITEMS.has(p.id * 1000 + 1)).map(p => parsePostSafe(p, c.id)).flatMap(expandIssues);
					await fetchImages(fresh);
					fresh.forEach(i => ITEMS.set(i.id, i));
					await DB.put(fresh);
					st.page = page; st.totalPages = r.totalPages || st.totalPages;
					if (!r.body.length || page >= (r.totalPages || 0)) st.done = true;
					await DB.set('scan', SCAN);
					paintProgress(); paintReviewSoon();
				}
			}
			notice('اكتمل الفحص. راجع المواد ثم انتقل إلى الاستيراد.', 'ok');
		} catch (e) {
			if (e.limit) notice(`توقف الفحص بعد ${ITEMS.size - start} مادة جديدة كما طلبت. اضغط «بدء الفحص / المتابعة» للمتابعة.`, 'ok');
			else if (e.stopped) notice('أُوقف الفحص. يمكنك المتابعة لاحقًا من حيث توقف.', 'ok');
			else notice('توقف الفحص بسبب خطأ: ' + esc(e.message || '') + '. يمكنك المتابعة لاحقًا من حيث توقف.', 'bad');
		}
		await DB.set('scan', SCAN);
		run = null; paintSrc();
		$('#tviScan').disabled = false; $('#tviStop').disabled = true;
		paintProgress(); paintReview();
	}
	$('#tviScan').addEventListener('click', () => scan());
	$('#tviStop').addEventListener('click', () => { if (run) run.stop = true; });
	$('#tviReset').addEventListener('click', async () => {
		if (run || !(await TawhedAdmin.ask({ title: 'مسح نتائج الفحص؟', text: 'تُمسح من هذا المتصفح فقط. لا يُحذف شيء مما استُورد، ويمكن الفحص من جديد.', ok: 'مسح', danger: true })) || run) return;
		await DB.clear(); ITEMS = new Map(); SCAN = { cats: {} }; await DB.set('scan', SCAN);
		paintProgress(); paintReview();
	});

	/* ---------- Step 2: review ---------- */
	const F = { q: '', sec: 'all', iss: 'all' };
	let shown = 120;
	const SEC_FILTER = [{ value: 'all', label: 'كل الأقسام' }].concat(Object.entries(SEC).map(([k, s]) => ({ value: k, label: s.plural, icon: s.ti }))).concat([{ value: 'none', label: 'بلا قسم' }]);
	TawhedCombo.create($('#tviFSec'), { search: false, items: SEC_FILTER, onChange: v => { F.sec = v; shown = 120; paintReview(); } });
	TawhedCombo.create($('#tviFIss'), { search: false, items: [
		{ value: 'all', label: 'كل المواد' }, { value: 'ok', label: 'جاهزة بلا ملاحظات' }, { value: 'bad', label: 'فيها نقص' }, { value: 'warn', label: 'فيها تنبيه' },
		{ value: 'done', label: 'مستوردة سابقًا' }, { value: 'checked', label: 'المحددة للاستيراد' },
	], onChange: v => { F.iss = v; shown = 120; paintReview(); } });
	$('#tviQ').addEventListener('input', e => { clearTimeout(F.t); F.t = setTimeout(() => { F.q = norm(e.target.value); shown = 120; paintReview(); }, 300); });
	let reviewTimer = 0;
	const paintReviewSoon = () => { clearTimeout(reviewTimer); reviewTimer = setTimeout(paintReview, 400); };
	function filtered() {
		const out = [];
		for (const it of ITEMS.values()) {
			const r = resolve(it);
			if (F.sec !== 'all' && (F.sec === 'none' ? r.section : r.section !== F.sec)) continue;
			if (F.q && !norm(it.title).includes(F.q)) continue;
			const kinds = r.issues.map(x => x[0]);
			if (F.iss === 'ok' && (kinds.length)) continue;
			if (['bad', 'warn', 'done'].includes(F.iss) && !kinds.includes(F.iss)) continue;
			if (F.iss === 'checked' && !it.checked) continue;
			out.push([it, r]);
		}
		return out.sort((a, b) => (b[0].date || '').localeCompare(a[0].date || ''));
	}
	function sheikhCell(r) {
		if (!r.sheikhs.length) return '<span class="hint">—</span>';
		return r.sheikhs.map(ref => {
			if (ref.id) { const s = sheikhById(ref.id); return s ? `<span class="tvi-sk">${s.photo ? `<img src="${esc(s.photo)}" alt="" loading="lazy">` : ''}${sheikhHTML(s)}</span>` : ''; }
			return `<span class="tvi-sk new"><i class="ti ti-user-plus"></i>جديد: ${esc(ref.name)}</span>`;
		}).join('');
	}
	const termName = (list, ref) => ref.id ? ((list || []).find(t => t.id === ref.id) || {}).name || '#' + ref.id : 'جديد: ' + ref.name;
	function rowReview([it, r]) {
		const S = SEC[r.section];
		const catsTxt = S ? r.cats.map(c => termName(D.cats[S.catTax], c)) : [];
		const ser = r.series ? termName(D.seriesList, r.series) + (r.order ? ' · ' + r.order : '') : '';
		const extra = [];
		if (r.fields.tawhed_surah) extra.push('سورة ' + String(r.fields.tawhed_surahs || r.fields.tawhed_surah).split(',').map(n => SURAHS[n - 1]).join(' و'));
		if (r.fields.tawhed_rec_kind) extra.push(r.fields.tawhed_rec_kind === 'dua' ? 'دعاء' : 'تلاوة منوعة');
		if (r.fields._riwaya) extra.push('رواية ' + r.fields._riwaya);
		if (r.fields.tawhed_hmonth) extra.push(HMONTHS[r.fields.tawhed_hmonth - 1] + (r.fields.tawhed_year ? ' ' + r.fields.tawhed_year + ' هـ' : ''));
		return `<tr class="${r.dup ? 'dup' : ''}" data-id="${it.id}">
			<td><input type="checkbox" data-check${it.checked ? ' checked' : ''}${r.dup ? ' disabled' : ''} aria-label="تحديد"></td>
			<td>${r.image ? `<img class="tvi-th" src="${esc(r.image.thumb)}" alt="" loading="lazy">` : S && S.image ? '<span class="tvi-th none"><i class="ti ti-photo-off"></i></span>' : ''}</td>
			<td class="t"><a href="${esc(webUrl(it.link))}" target="_blank" rel="noopener">${esc(it.title || '(بلا عنوان)')}</a><small>${esc((it.date || '').slice(0, 10))}${extra.length ? ' · ' + esc(extra.join(' · ')) : ''}</small>${r.dup ? `<small><a href="${esc(D.libraries[(Object.entries(SEC).find(([, s]) => s.type === r.dup[1]) || [''])[0]] || '#')}">في الموقع الجديد</a></small>` : ''}</td>
			<td>${S ? `<b><i class="ti ${esc(S.ti)}"></i> ${esc(S.plural)}</b>${catsTxt.length ? `<small>${catsTxt.map(esc).join('، ')}</small>` : ''}${ser ? `<small><i class="ti ti-list-numbers"></i> ${esc(ser)}</small>` : ''}` : '<span class="hint">—</span>'}</td>
			<td>${sheikhCell(r)}</td>
			<td>${r.media ? `<a class="tvi-badge k-${r.media.kind}" href="${esc(r.media.url)}" target="_blank" rel="noopener">${KIND_LABEL[r.media.kind]}</a>` : ''}${r.attachments.length ? `<span class="tvi-badge">+${r.attachments.length} مرفق</span>` : ''}</td>
			<td>${r.issues.map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('')}</td>
		</tr>`;
	}
	let VIEW = [];
	function paintReview() {
		VIEW = filtered();
		$('#tviRows').innerHTML = VIEW.length ? VIEW.slice(0, shown).map(rowReview).join('') : `<tr><td colspan="7" class="tvi-empty">${ITEMS.size ? 'لا نتائج لهذا البحث.' : 'لم يُفحص شيء بعد.'}</td></tr>`;
		$('#tviMore').style.display = VIEW.length > shown ? '' : 'none';
		let checked = 0; for (const it of ITEMS.values()) if (it.checked && !D.imported[it.id]) checked++;
		$('#tviSel').textContent = `المعروض ${VIEW.length} من ${ITEMS.size} · المحدد للاستيراد ${checked}`;
		$('#tviAll').checked = VIEW.length > 0 && VIEW.every(([it, r]) => it.checked || r.dup);
		paintNames();
	}
	$('#tviMore').addEventListener('click', () => { shown += 120; paintReview(); });
	const saveSoon = (() => { const dirty = new Set(); let t = 0; return it => { dirty.add(it); clearTimeout(t); t = setTimeout(() => { DB.put([...dirty]); dirty.clear(); }, 500); }; })();
	$('#tviRows').addEventListener('change', e => {
		if (!e.target.matches('[data-check]')) return;
		const it = ITEMS.get(+e.target.closest('tr').dataset.id); it.checked = e.target.checked; saveSoon(it);
		paintReview();
	});
	$('#tviAll').addEventListener('change', e => { VIEW.forEach(([it, r]) => { if (!r.dup) { it.checked = e.target.checked; saveSoon(it); } }); paintReview(); });

	// Unknown names from titles: the editor maps them to a sheikh, to nobody, or adds the sheikh.
	function paintNames() {
		const names = {};
		for (const it of ITEMS.values()) {
			if (!it.nameHint) continue;
			const k = nameKey(it.nameHint.name);
			if (NAMES[k] !== undefined && !names[k]) { names[k] = { name: it.nameHint.name, dr: it.nameHint.dr, n: 0, set: true }; }
			const r = resolve(it);
			if (r.issues.some(([, t]) => t.startsWith('شيخ غير معروف')) || NAMES[k] !== undefined) { names[k] = names[k] || { name: it.nameHint.name, dr: it.nameHint.dr, n: 0 }; names[k].n++; }
		}
		const list = Object.entries(names);
		$('#tviNamesCard').hidden = !list.length;
		const sig = JSON.stringify(list) + JSON.stringify(NAMES) + D.sheikhs.length;
		if (!list.length || sig === paintNames.sig) return;
		paintNames.sig = sig;
		$('#tviNames').innerHTML = list.map(([k, x]) => `<div class="tvi-name" data-k="${esc(k)}"><span><b>${esc(x.name)}</b> <span class="n">${x.n}</span></span><div data-combo></div><button type="button" class="tve-btn" data-add><i class="ti ti-user-plus"></i>إضافة شيخ جديد</button></div>`).join('');
		$$('.tvi-name').forEach(el => {
			const k = el.dataset.k, x = names[k];
			TawhedCombo.create(el.querySelector('[data-combo]'), { placeholder: 'ابحث عن اسم', items: [{ value: '', label: '— لم يُحدَّد —' }, { value: '0', label: '— لا أحد —' }].concat(D.sheikhs.map(sheikhItem)),
				value: NAMES[k] === undefined ? '' : String(NAMES[k]), onChange: v => { if (v === '') delete NAMES[k]; else NAMES[k] = +v; DB.set('names', NAMES); paintReview(); } });
			el.querySelector('[data-add]').onclick = async () => {
				const b = el.querySelector('[data-add]'); b.disabled = true;
				try { const id = await ensureTerm('tawhed_sheikh', { name: x.name, dr: x.dr }); NAMES[k] = id; await DB.set('names', NAMES); paintReview(); }
				catch (e) { b.disabled = false; notice('تعذّرت إضافة الشيخ: ' + esc(e.message || ''), 'bad'); }
			};
		});
	}

	/* ---------- Step 3: import ---------- */
	const created = {}; // taxonomy|normalised name → term id, during this session
	const createdSeries = new Set(); // series made by this import (their specialty may be filled in)
	async function ensureTerm(tax, ref) {
		if (ref.id) return ref.id;
		const list = tax === 'tawhed_sheikh' ? D.sheikhs : tax === 'tawhed_series' ? D.seriesList : (D.cats[tax] = D.cats[tax] || []);
		const key = tax + '|' + norm(ref.name);
		if (created[key]) return created[key];
		const have = tax === 'tawhed_sheikh' ? matchSheikh(ref.name) || (findTerm(list, ref.name) || {}).id : (findTerm(list, ref.name) || {}).id;
		if (have) return (created[key] = have);
		const data = { name: ref.name };
		if (tax === 'tawhed_sheikh') data.meta = { tawhed_title: ref.dr ? 'dr' : 'sheikh' };
		if (tax === 'tawhed_series') { const t = topicOf(ref.name); if (t) data.meta = { tawhed_topic: t }; createdSeries.add(ref.name); }
		let id;
		try { id = (await api({ path: '/wp/v2/' + tax, method: 'POST', data })).id; }
		catch (e) { if (e.code === 'term_exists' && e.data && e.data.term_id) id = e.data.term_id; else throw e; }
		if (tax === 'tawhed_sheikh') list.push({ id, title: ref.dr ? 'د/' : 'الشيخ/', name: ref.name, late: false, photo: '', dr: !!ref.dr, count: 0 });
		else list.push({ id, name: ref.name, count: 0, parent: 0, image: '', topic: '' });
		// Remember it in the mapping so the next items (and the next visit) use the same term.
		for (const r of Object.values(M)) {
			if (tax === 'tawhed_sheikh' && !r.sheikh && r.sheikhNew && norm(r.sheikhNew) === norm(ref.name)) { r.sheikh = id; r.sheikhNew = ''; }
			if (tax === 'tawhed_series' && !r.series && r.seriesNew && norm(r.seriesNew) === norm(ref.name)) { r.series = id; r.seriesNew = ''; }
			if (r.role === 'section' && r.section && SEC[r.section].catTax === tax && !r.cat && r.catNew && norm(r.catNew) === norm(ref.name)) { r.cat = id; r.catNew = ''; }
		}
		M.__dirty = true;
		return (created[key] = id);
	}
	// Hosts whose images the browser cannot read (no CORS headers): tried once, then straight to the server import.
	// The current site does not let the browser read its images, so its pictures go to the server import from the start:
	// the new site's server fetches them itself, one at a time, with a short timeout.
	const noCors = new Set();
	try { noCors.add(new URL(D.source).host); } catch (_) {}
	async function ensureImage(img, title, oldId, fm) {
		if (D.media[img.key]) return D.media[img.key];
		// Already in this site's media library (the theme on the current site): used as it is, never copied.
		try {
			const f = await api({ path: '/tawhed/v1/importer/find-image', method: 'POST', data: { url: img.url, fm: fm || 0 } });
			if (f && f.id) { D.media[img.key] = f.id; api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key: img.key, id: f.id } }).catch(() => {}); return f.id; }
		} catch (_) {}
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
				res = await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': blob.type, 'Content-Disposition': `attachment; filename="altawhed-${oldId}-${Date.now() % 100000}.${ext}"` } });
				await api({ path: '/wp/v2/media/' + res.id, method: 'POST', data: { title, alt_text: title } }).catch(() => {});
			}
		}
		// The key goes with it: the server returns the picture it already has for this key instead of fetching it again.
		if (!res) res = await api({ path: '/tawhed/v1/image', method: 'POST', data: { url: img.url, title, key: img.key } });
		D.media[img.key] = res.id;
		api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key: img.key, id: res.id } }).catch(() => {});
		return res.id;
	}
	// A cover from the first page of the PDF, drawn in this browser with PDF.js (loaded only when needed) and uploaded.
	// Every magazine issue takes its picture this way; a book only when it has no designed cover.
	const magYears = {};
	const magCover = (year, month) => (magYears[year] || (magYears[year] = api({ path: '/tawhed/v1/importer/mag-covers?year=' + year }).then(r => r.covers || {}, () => ({}))))
		.then(c => c[month] || c[String(month)] || '');
	async function pdfCover(url, title, oldId) {
		const key = 'pdf:' + url;
		if (D.media[key]) return D.media[key];
		const doc = await A.openPdf(url);
		let blob = null;
		try { blob = await A.pdfCoverBlob(doc); } finally { doc.destroy(); }
		if (!blob) return 0;
		const res = await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': 'image/jpeg', 'Content-Disposition': `attachment; filename="altawhed-${oldId}-cover.jpg"` } });
		await api({ path: '/wp/v2/media/' + res.id, method: 'POST', data: { title, alt_text: title } }).catch(() => {});
		D.media[key] = res.id;
		api({ path: '/tawhed/v1/importer/media', method: 'POST', data: { key, id: res.id } }).catch(() => {});
		return res.id;
	}
	function addLog(it, section, result, note, url) {
		LOG.unshift({ at: new Date().toISOString(), id: it.id, title: it.title, old: it.link, section: section ? SEC[section].plural : '', result, note: note || '', url: url || '' });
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
		let n = 0; for (const it of ITEMS.values()) if (it.checked && !D.imported[it.id]) n++;
		$('#tviImport').innerHTML = `<i class="ti ti-file-import"></i>استيراد المحدد (${n})`;
	}
	// A series' specialty in المنصة العلمية, from words in its name; only one of the site's specialties, else none («أخرى»).
	const TOPIC_WORDS = [
		['علوم القرآن', /علوم\s+القر|اسباب\s+النزول|الناسخ|المكي\s+والمدني|اعجاز/],
		['تجويد', /تجويد|احكام\s+التلاو|مخارج|الوقف\s+والابتداء|التلاوه/],
		// Before «تفسير»: «إعراب سورة يوسف» is about the language, though its name holds «سورة».
		['اللغه العربيه', /اعراب|النحو|الصرف|البلاغه|اللغه\s+العربيه|الاجروميه|الفيه\s+ابن\s+مالك|قطر\s+الندي/],
		['تفسير', /تفسير|فاتحه\s+الكتاب|الفاتحه|سوره|ايات|جزء\s+عم|جزء\s+تبارك|القران\s+الكريم/],
		['عقيده', /عقيد|توحيد|الايمان|اسماء\s+الله|الشرك|الواسطيه|الطحاويه|الاصول\s+الثلاثه|نواقض|السنه\s+والبدع/],
		['حديث', /حديث|الاربعين|البخاري|مسلم|رياض\s+الصالحين|بلوغ\s+المرام|السنن|مصطلح/],
		['فقه', /فقه|احكام|الصلاه|الزكاه|الصيام|الحج|الطهاره|المعاملات|النكاح|الفرائض|المواريث|عمده/],
		['سيره', /سير|غزو|الصحابه|الخلفاء|الانبياء|قصص|تاريخ/],
		['رقائق واخلاق', /اخلاق|رقائق|اداب|تزكي|القلوب|الزهد|مواعظ|خواطر/],
	];
	const topicOf = name => {
		const n = norm(name || ''), topics = D.topics || [];
		for (const [t, rx] of TOPIC_WORDS) if (rx.test(n)) { const hit = topics.find(x => norm(x) === norm(t)); if (hit) return hit; }
		return '';
	};
	// Publishing: what is complete goes live; only an item with a real gap (no link, no section, no surah …) waits as a draft.
	const statusFor = (r, mode) => mode === 'draft' ? 'draft' : mode === 'publish' ? 'publish' : (r.issues.some(([k]) => k === 'bad') ? 'draft' : 'publish');
	async function importOne(it, mode) {
		const r = resolve(it);
		const status = statusFor(r, mode);
		if (r.dup) { addLog(it, r.section, 'skipped', 'مستورد سابقًا'); return; }
		if (!r.section) { addLog(it, '', 'failed', 'لا قسم له في الربط'); return; }
		const S = SEC[r.section], notes = r.issues.filter(([k]) => k === 'bad' || k === 'warn').map(([, t]) => t);
		const body = { title: r.title || it.title, content: r.body || '', status, date: it.date, meta: { tawhed_source_id: it.id, tawhed_source_url: it.link } };
		if (status === 'draft') body.tawhed_note = r.issues.filter(([k]) => k === 'bad').map(([, x]) => x).join('، '); // why it waits, for «مراجعة المسودات»
		if (r.media) Object.assign(body.meta, { tawhed_media_url: r.media.url, tawhed_media_kind: r.media.kind === 'youtube' ? 'youtube' : r.media.kind === 'pdf' ? 'pdf' : 'file', tawhed_youtube_id: r.media.yt || '' });
		if (r.media && S.media === 'video') body.meta.tawhed_is_short = !!r.media.short;
		if (S.attach && r.attachments.length) body.meta.tawhed_attachments = r.attachments;
		const { _riwaya, ...metaFields } = r.fields;
		Object.assign(body.meta, metaFields);
		if (_riwaya) body.tawhed_riwaya = [await ensureTerm('tawhed_riwaya', { name: _riwaya })];
		if (r.section === 'consult') body.meta.tawhed_question = r.question;
		if (S.catTax) body[S.catTax] = [];
		for (const c of r.cats) body[S.catTax].push(await ensureTerm(S.catTax, c));
		if (S.people) { body.tawhed_sheikh = []; for (const s of r.sheikhs) body.tawhed_sheikh.push(await ensureTerm('tawhed_sheikh', s)); }
		if (S.series && r.series) { body.tawhed_series = [await ensureTerm('tawhed_series', r.series)]; if (r.order) body.meta.tawhed_series_order = r.order; }
		// A magazine issue: its cover from the magazine's own site (by year and month), else the first page of its PDF.
		if (S.image && r.section === 'magazine' && r.fields.tawhed_year && r.fields.tawhed_hmonth) {
			const c = await magCover(r.fields.tawhed_year, r.fields.tawhed_hmonth);
			if (c) { try { body.featured_media = await ensureImage({ key: c, url: c, thumb: c }, r.title || it.title, it.id, 0); } catch (_) {} }
		}
		if (S.image && !body.featured_media && r.media && r.media.kind === 'pdf' && (r.section === 'magazine' || !r.image)) {
			try { body.featured_media = await pdfCover(r.media.url, r.title || it.title, it.id) || undefined; }
			catch (e) { if (!r.image) notes.push('تعذّر رسم الغلاف من الملف'); }
		}
		if (S.image && r.image && !body.featured_media) {
			try { body.featured_media = await ensureImage(r.image, it.title, it.id, r.image.url === it.fmUrl ? it.fm : 0); }
			catch (e) { notes.push(e.message || 'تعذّر استيراد الصورة'); }
		}
		const post = await api({ path: `/wp/v2/${S.type}`, method: 'POST', data: body });
		D.imported[it.id] = [post.id, S.type, post.status];
		it.checked = false; saveSoon(it);
		addLog(it, r.section, 'created', (post.status === 'publish' ? 'منشورة' : 'مسودة') + (notes.length ? ' · ' + notes.join(' · ') : ''), D.libraries[r.section].replace('-library', '-editor') + '&post=' + post.id);
	}
	async function runImport() {
		if (run) return;
		if (navigator.locks && !autoRun.inLock) { const ok = await navigator.locks.request('tawhed-import', { ifAvailable: true }, async lock => { if (!lock) return false; autoRun.inLock = true; try { await runImport(); } finally { autoRun.inLock = false; } return true; }); if (!ok) notice('النقل يعمل الآن في نافذة أخرى.', 'bad'); return; }
		run = { stop: false };
		$('#tviImport').disabled = true; $('#tviStop2').disabled = false; notice('');
		$('#tviProg2').textContent = 'جارٍ التحقق مما استُورد سابقًا…';
		try { D.imported = await api({ path: '/tawhed/v1/importer/imported' }); } catch (_) {}
		const list = [...ITEMS.values()].filter(it => it.checked && !D.imported[it.id]);
		const status = $('#tviMode').value;
		if (!list.length) {
			if (!list.length) notice('لا مواد محددة للاستيراد. حدّدها في خطوة المراجعة.', 'bad');
			run = null; $('#tviImport').disabled = false; $('#tviStop2').disabled = true; $('#tviProg2').textContent = '';
			return;
		}
		let i = 0;
		for (const it of list) {
			if (run.stop) break;
			$('#tviProg2').textContent = `استيراد ${i + 1} من ${list.length}: ${it.title}`;
			$('#tviBar2').style.width = Math.round(i / list.length * 100) + '%';
			try { await importOne(it, status); }
			catch (e) {
				if (e.code === 'tawhed_duplicate') { D.imported[it.id] = [(e.data && e.data.id) || 0, '', '']; it.checked = false; saveSoon(it); addLog(it, resolve(it).section, 'skipped', 'مستورد سابقًا'); }
				else if (serverBusy(e)) {
					// The server did not answer (busy, timed out, connection lost): never held against the item; it stays in
					// the list and is tried again in the next round (every minute) until it goes through.
					addLog(it, resolve(it).section, 'failed', 'الخادم لم يستجب الآن؛ سيُعاد تلقائيًا');
				} else {
					// A real fault in the item itself, three times: set aside (listed in the log), so the import can finish.
					it.fails = (it.fails || 0) + 1;
					if (it.fails >= 3) { it.checked = false; saveSoon(it); }
					addLog(it, resolve(it).section, 'failed', (e.message || 'خطأ غير معروف') + (it.fails >= 3 ? ' — تُرك بعد 3 محاولات، ويمكن إعادته من زر «إعادة ما فشل»' : ''));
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
		$('#tviBar2').style.width = Math.round(i / list.length * 100) + '%';
		$('#tviProg2').textContent = run.stop ? `أُوقف بعد ${i} من ${list.length}.` : `انتهى: ${i} من ${list.length}.`;
		run = null;
		$('#tviImport').disabled = false; $('#tviStop2').disabled = true;
		paintImportCount(); paintLog();
	}
	$('#tviImport').addEventListener('click', () => runImport());
	$('#tviStop2').addEventListener('click', () => { if (run) run.stop = true; });
	$('#tviClearLog').addEventListener('click', async () => { if (!(await TawhedAdmin.ask({ title: 'مسح السجل؟', text: 'يُمسح من هذا المتصفح فقط. لا يُحذف شيء مما استُورد.', ok: 'مسح', danger: true }))) return; LOG = []; await DB.set('log', LOG); paintLog(); });
	$('#tviCsv').addEventListener('click', () => {
		const cell = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
		const rows = [['الوقت', 'المعرف في الموقع الحالي', 'العنوان', 'القسم', 'النتيجة', 'ملاحظات', 'الرابط في الموقع الحالي', 'رابط التحرير']]
			.concat(LOG.map(l => [l.at, l.id, l.title, l.section, RES[l.result][1], l.note, l.old, l.url]));
		const blob = new Blob(['﻿' + rows.map(r => r.map(cell).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
		const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'tawhed-import-log.csv'; document.body.appendChild(a); a.click(); a.remove();
	});

	/* ---------- Automatic import (right after the theme is switched on): every step by itself ---------- */
	// The mapping takes the automatic suggestions, everything is scanned, unknown sheikh names are added as sheikhs,
	// and every item is imported (complete ones published, ones with a real gap as drafts). Closing the page stops it;
	// the next visit to the dashboard brings it back here and it carries on where it stopped, never twice the same item.
	// A failure of the server or the connection, not of the item: timeouts, lost connection, 5xx, «too many requests».
	const serverBusy = e => { const st = +((e && e.data && e.data.status) || (e && e.status) || 0); return !e || e.code === 'fetch_error' || e.name === 'AbortError' || e instanceof TypeError || st >= 500 || st === 429 || st === 408 || /timeout|timed out|network|Failed to fetch|NetworkError|invalid_json/i.test((e && (e.message || e.code)) || ''); };
	async function autoRun() {
		// One tab at a time: a second open tab waits instead of importing the same items.
		if (navigator.locks && !autoRun.inLock) {
			return navigator.locks.request('tawhed-import', { ifAvailable: true }, async lock => {
				if (!lock) { $('#tviAuto').hidden = false; $('#tviAuto').innerHTML = '<i class="ti ti-info-circle"></i><div><b>النقل يعمل الآن في نافذة أخرى.</b> لا حاجة لفتحه هنا.</div>'; return; }
				autoRun.inLock = true; try { await autoRun(); } finally { autoRun.inLock = false; }
			});
		}
		// Waiting before the next round: a minute, then longer each time nothing moved (up to 30 minutes), so a fault that
		// does not go away never keeps both sites busy all day; any progress brings it back to a minute.
		const later = t => { const w = autoRun.wait = Math.min(30 * 60000, autoRun.wait ? autoRun.wait * 2 : 60000); say(t + ` — ستُستأنف المحاولة بعد ${Math.round(w / 60000)} دقيقة…`); setTimeout(autoRun, w); };
		const say = t => { $('#tviAuto').innerHTML = `<i class="ti ti-loader-2 tvi-spin"></i><div><b>نقل مواد الموقع يعمل تلقائيًا</b><br>${t}<br><small>اترك هذه الصفحة مفتوحة حتى ينتهي. إن أُغلقت، يكمل من حيث توقف عند فتح لوحة التحكم مرة أخرى.</small></div>`; };
		$('#tviAuto').hidden = false;
		try {
			say('قراءة تصنيفات الموقع الحالي…');
			if (!CATS.length) await loadCats();
			await saveMapping(true);
			say('فحص كل المواد…');
			$('#tviLimit').value = 0;
			await scan();
			if (scanTargets().some(c => !(SCAN.cats[c.id] || {}).done)) { later('الموقع الحالي لم يستجب الآن'); return; }
			say('إضافة أسماء المشايخ الجديدة…');
			for (const it of ITEMS.values()) {
				if (!it.nameHint) continue;
				const k = nameKey(it.nameHint.name);
				if (NAMES[k] !== undefined || matchSheikh(it.nameHint.name)) continue;
				try { NAMES[k] = await ensureTerm('tawhed_sheikh', { name: it.nameHint.name, dr: it.nameHint.dr }); } catch (_) {}
			}
			await DB.set('names', NAMES);
			try { D.imported = await api({ path: '/tawhed/v1/importer/imported' }); } catch (_) {}
			// Every round: all that is not yet here, except what failed three times for a fault of its own.
			for (const it of ITEMS.values()) { const r = resolve(it); it.checked = !!r.section && !r.dup && !D.imported[it.id] && (it.fails || 0) < 3; }
			$('#tviMode').value = 'auto';
			say('نقل المواد إلى الأقسام الجديدة…');
			$('#tviSteps [data-step="3"]').click();
			await runImport();
			const left = [...ITEMS.values()].filter(it => it.checked && !D.imported[it.id]).length;
			if (!left) {
				await api({ path: '/tawhed/v1/importer/auto-done', method: 'POST' });
				const aside = [...ITEMS.values()].filter(it => (it.fails || 0) >= 3 && !D.imported[it.id]);
				$('#tviAuto').innerHTML = '<i class="ti ti-circle-check"></i><div><b>اكتمل نقل المواد.</b> المكتمل منها منشور، وما فيه نقص حقيقي محفوظ مسودة ومعلَّم في السجل أدناه. لم يُحذف شيء من الموقع القديم.'
					+ (aside.length ? `<br><b>${aside.length}</b> مادة لم تُنقل لخطأ فيها (مذكورة في السجل). <button type="button" class="tve-btn" id="tviRetryFailed"><i class="ti ti-refresh"></i>إعادة ما فشل</button>` : '') + '</div>';
				const rb = $('#tviRetryFailed');
				if (rb) rb.onclick = () => { aside.forEach(it => { it.fails = 0; saveSoon(it); }); rb.disabled = true; autoRun(); };
			} else { if (left < (autoRun.left ?? Infinity)) autoRun.wait = 0; autoRun.left = left; later(`بقي ${left} مادة`); }
		} catch (e) {
			later('توقف مؤقتًا: ' + esc(e.message || ''));
		}
	}

	/* ---------- Start ---------- */
	(async () => {
		try {
			const [items, scanState, names, log] = await Promise.all([DB.all(), DB.get('scan'), DB.get('names'), DB.get('log')]);
			(items || []).forEach(i => ITEMS.set(i.id, i));
			SCAN = scanState || { cats: {} }; NAMES = names || {}; LOG = log || [];
		} catch (e) { notice('تعذّر فتح التخزين المحلي في المتصفح؛ لن تُحفظ نتائج الفحص بين الزيارات.', 'bad'); }
		paintSrc(); paintProgress();
		if (D.auto) return autoRun();
		if (CATS.length) paintMap();
		else loadCats().catch(e => notice('تعذّرت قراءة تصنيفات الموقع الحالي: ' + esc(e.message || '') + ' — جرّب «تحديث التصنيفات» بعد قليل.', 'bad'));
	})();
	// Exposed for testing in the browser console.
	window.TawhedImporter = { resolve, parsePost, suggest, matchSheikh, ITEMS: () => ITEMS, M: () => M };
})();
