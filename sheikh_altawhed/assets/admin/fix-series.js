/* «ضمّ المواد إلى سلاسلها» (inc/admin/fix-series.php; owner, 28 Dec 2026): the items in no series, put together by the name
   their titles share and their sheikh. Ticked by itself: only a series whose lessons are numbered, each number once. */
(function () {
	const C = window.TAWHED_FS || {}, A = window.TawhedAdmin || {}, API = '/tawhed/v1/fix-series';
	const $ = id => document.getElementById(id), esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const num = n => String(n).replace(/\B(?=(\d{3})+$)/g, ',');
	const word = (n, one, two, few, many) => n === 1 ? one : n === 2 ? two : num(n) + ' ' + (n % 100 >= 3 && n % 100 <= 10 ? few : many);
	const lessons = n => word(n, 'درس واحد', 'درسان', 'دروس', 'درسًا'), items = n => word(n, 'مادة واحدة', 'مادتان', 'مواد', 'مادة'), sers = n => word(n, 'سلسلة واحدة', 'سلسلتان', 'سلاسل', 'سلسلة');
	const ST = { draft: 'مسودة', pending: 'بانتظار المراجعة', future: 'مجدول', private: 'خاص' };
	// As tawhed_fs_key() writes it.
	const key = s => String(s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/(^|\s)(?:الشيخ|الدكتور|د\.|د\/)\s*/g, ' ').toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '');
	let all = [], series = [], log = [], groups = [], busy = false, q = '', alone = 0;

	const seriesOf = (k, sheikh) => { const c = series.filter(s => s.key === k); return c.find(s => +s.sheikh === +sheikh) || c.find(s => !+s.sheikh) || null; };

	// Each item takes one of its names: a series the site has, else the first that three lessons share, else the one most share.
	function group() {
		const count = new Map(), at = (k, x) => k + '|' + x.sheikh;
		all.forEach(x => x.names.forEach(([k]) => count.set(at(k, x), (count.get(at(k, x)) || 0) + 1)));
		const map = new Map(); alone = 0;
		all.forEach(x => {
			const n = c => count.get(at(c[0], x));
			let c = x.names.find(c => seriesOf(c[0], x.sheikh)) || x.names.find(c => n(c) >= 3);
			if (!c) c = x.names.filter(c => n(c) === 2)[0];
			if (!c) { alone++; return; }
			const k = at(c[0], x);
			if (!map.has(k)) map.set(k, { k, name: c[1], sheikh: x.sheikh, who: x.who, list: [], open: false, on: false });
			map.get(k).list.push(Object.assign(x, { on: true }));
		});
		groups = [...map.values()].filter(g => { if (g.list.length > 1 || seriesOf(key(g.name), g.sheikh)) return true; alone++; return false; });
		groups.forEach(g => {
			const s = seriesOf(key(g.name), g.sheikh); if (s) g.name = s.name;
			g.list.sort((a, b) => (a.n || 1e6) - (b.n || 1e6) || a.date.localeCompare(b.date) || a.id - b.id);
			judge(g);
			g.on = g.list.every(x => x.n) && !g.dups && !!g.sheikh;
		});
		groups.sort((a, b) => b.on - a.on || b.list.length - a.list.length);
	}
	// Its target, the numbers twice in one section (or taken in the series already), and those missing.
	function judge(g) {
		g.to = seriesOf(key(g.name), g.sheikh);
		const seen = new Map(), on = g.list.filter(x => x.on);
		if (g.to) Object.entries(g.to.nums || {}).forEach(([t, l]) => l.forEach(n => seen.set(t + n, 1)));
		on.forEach(x => { if (x.n) seen.set(x.type + x.n, (seen.get(x.type + x.n) || 0) + 1); });
		g.dups = 0; g.list.forEach(x => { x.dup = !!(x.on && x.n && seen.get(x.type + x.n) > 1); g.dups += x.dup; });
		const ns = [...new Set(on.map(x => x.n).filter(Boolean))].sort((a, b) => a - b), have = new Set(ns);
		if (g.to) Object.values(g.to.nums || {}).forEach(l => l.forEach(n => have.add(n)));
		g.none = on.filter(x => !x.n).length; g.min = ns[0]; g.max = ns[ns.length - 1]; g.miss = [];
		for (let i = 1; i < (g.max || 0) && g.max < 1000; i++) if (!have.has(i)) g.miss.push(i);
	}
	const about = g => {
		const n = g.list.filter(x => x.on).length, o = [];
		o.push(g.to ? `<span class="tfs-tag">تُضمّ إلى سلسلة موجودة${g.to.count ? ' (' + lessons(g.to.count) + ')' : ''}</span>` : '<span class="tfs-tag new">سلسلة جديدة</span>');
		o.push((g.who ? esc(g.who) + ' · ' : '<span class="tfs-w">بلا شيخ</span> · ') + lessons(n) + (g.min ? g.min === g.max ? ` · رقم ${g.min}` : ` · الأرقام من ${g.min} إلى ${g.max}` : ''));
		if (g.miss.length) o.push(`<br>ناقص: ${g.miss.slice(0, 12).join('، ')}${g.miss.length > 12 ? ` و${num(g.miss.length - 12)} غيرها` : ''}`);
		if (g.dups) o.push('<br><span class="tfs-w">رقم مكرر أو مستعمل في السلسلة: راجع الأرقام المظللة</span>');
		if (g.none) o.push(`<br><span class="tfs-w">${g.none === n ? 'بلا أرقام في العناوين: تُرتَّب بالتاريخ' : lessons(g.none) + ' بلا رقم'}</span>`);
		return o.join('');
	};
	const rowsOf = g => g.open ? `<ul class="tfs-l">${g.list.map(x => `<li data-id="${x.id}"><input type="checkbox" data-x${x.on ? ' checked' : ''} aria-label="ضمّ ${esc(x.title)}"><input type="number" min="0" max="9998" inputmode="numeric" data-n value="${x.n || ''}" class="${x.dup ? 'dup' : ''}" aria-label="رقم الدرس"><a href="${esc(C.edit + x.id)}" target="_blank" rel="noopener">${esc(x.title)}</a><small>${esc(C.labels[x.type] || '')}${ST[x.status] ? ' · ' + ST[x.status] : ''}</small></li>`).join('')}</ul>` : '';
	const card = g => `<div class="tfs-g${g.on ? ' on' : ''}" data-g="${esc(g.k)}"><div class="tfs-h"><input type="checkbox" data-on${g.on ? ' checked' : ''} aria-label="تحديد السلسلة"><input type="text" data-name value="${esc(g.name)}" maxlength="200" aria-label="اسم السلسلة"><button type="button" class="tve-btn" data-open aria-expanded="${g.open}"><i class="ti ti-chevron-${g.open ? 'up' : 'down'}"></i>${g.open ? 'إخفاء الدروس' : 'عرض الدروس'}</button><div class="m">${about(g)}</div></div>${rowsOf(g)}</div>`;
	const shown = () => q ? groups.filter(g => (key(g.name) + key(g.who)).includes(key(q))) : groups;

	function paint() {
		const l = shown();
		$('tfsList').innerHTML = l.map(card).join('') || (groups.length ? '<p class="hint">لا نتائج لهذا البحث.</p>' : '');
		$('tfsBar').hidden = !groups.length; sel();
	}
	function sel() {
		const l = shown(), k = l.filter(g => g.on).length, on = groups.filter(g => g.on);
		$('tfsAll').checked = !!l.length && k === l.length; $('tfsAll').indeterminate = k > 0 && k < l.length;
		$('tfsGo').disabled = busy || !on.length; $('tfsGo').querySelector('span').textContent = on.length ? `ضمّ المحدد (${sers(on.length)})` : 'ضمّ المحدد';
		$('tfs').querySelectorAll('input,[data-open],[data-undo]').forEach(e => { e.disabled = busy; });
	}
	function paintLog() {
		$('tfsLogCard').hidden = !log.length;
		$('tfsLog').innerHTML = log.map(b => `<div class="tfs-lg"><span><b>${esc(b.name)}</b> · ${items(b.n)} · ${esc(b.time)}${b.made ? ' · سلسلة جديدة' : ''}</span><button type="button" class="tve-btn" data-undo="${esc(b.id)}"><i class="ti ti-arrow-back-up"></i>تراجع</button></div>`).join('');
	}
	const msg = t => { $('tfsMsg').className = 'hint'; $('tfsMsg').textContent = t; };
	const summary = () => all.length ? `مواد بلا سلسلة: ${num(all.length)} · سلاسل مقترحة: ${num(groups.length)}` + (alone ? ` · ${items(alone)} لا يظهر في عناوينها اسم مشترك: تُضمّ من قسمها بـ«تحديد» ثم «ضمّ إلى سلسلة»` : '') : 'كل المواد في سلاسل.';

	async function scan() {
		let after = 0; const got = [];
		do {
			const r = await wp.apiFetch({ path: API + '?after=' + after });
			if (!after) { series = r.series; log = r.log; }
			got.push(...r.items); after = r.next;
			if (after) msg(`جارٍ قراءة العناوين: ${num(got.length)}…`);
		} while (after);
		all = got; group(); paint(); paintLog(); msg(summary());
	}

	const find = e => { const d = e.target.closest('[data-g]'); return d && [groups.find(g => g.k === d.dataset.g), d]; };
	const again = (g, d) => { judge(g); d.querySelector('.m').innerHTML = about(g); g.list.forEach(x => { const i = d.querySelector(`li[data-id="${x.id}"] [data-n]`); if (i) i.classList.toggle('dup', x.dup); }); };
	$('tfsList').addEventListener('click', e => { if (!e.target.closest('[data-open]')) return; const [g, d] = find(e); g.open = !g.open; d.outerHTML = card(g); sel(); });
	$('tfsList').addEventListener('input', e => {
		const f = find(e); if (!f || !f[0]) return; const [g, d] = f, t = e.target, li = t.closest('li'), x = li && g.list.find(y => y.id === +li.dataset.id);
		if (t.matches('[data-on]')) { g.on = t.checked; d.classList.toggle('on', g.on); sel(); return; }
		if (t.matches('[data-name]')) g.name = t.value;
		if (x && t.matches('[data-x]')) x.on = t.checked;
		if (x && t.matches('[data-n]')) x.n = Math.min(9998, Math.max(0, parseInt(t.value, 10) || 0));
		again(g, d);
	});
	$('tfsAll').onchange = e => { shown().forEach(g => { g.on = e.target.checked; }); paint(); };
	$('tfsQ').oninput = e => { q = e.target.value.trim(); paint(); };

	$('tfsGo').onclick = async () => {
		const pick = groups.filter(g => g.on && g.list.some(x => x.on)), n = pick.reduce((s, g) => s + g.list.filter(x => x.on).length, 0);
		if (!pick.length) return;
		if (pick.some(g => !key(g.name))) { A.say('اكتب اسم كل سلسلة محددة.'); return; }
		const fresh = pick.filter(g => !g.to).length, dup = pick.filter(g => g.dups).length;
		if (!(await A.ask({ title: `ضمّ ${items(n)} إلى ${sers(pick.length)}؟`, text: (fresh ? `تُنشأ ${sers(fresh)} جديدة. ` : '') + 'لا تتغير المواد نفسها ولا تواريخها، ويمكن التراجع عن كل سلسلة.' + (dup ? ` تنبيه: في ${sers(dup)} أرقام مكررة.` : ''), ok: 'ضمّ' }))) return;
		busy = true; sel();
		let done = 0, err = ''; const guard = e => { e.preventDefault(); e.returnValue = ''; };
		window.addEventListener('beforeunload', guard);
		for (const g of pick) {
			const l = g.list.filter(x => x.on); let batch = '';
			try {
				for (let i = 0; i < l.length; i += 25) {
					msg(`يضمّ: ${num(done)} من ${num(n)}…`);
					const r = await wp.apiFetch({ path: API, method: 'POST', data: { name: g.name.trim(), sheikh: g.sheikh, series: g.to ? g.to.id : 0, batch, items: l.slice(i, i + 25).map(x => ({ id: x.id, n: x.n || 0 })) } });
					batch = r.batch; done += r.done.length; log = r.log;
				}
			} catch (e) { err = ' توقف عند «' + g.name + '»: ' + (e.message || 'تعذّر الاتصال') + '.'; break; }
		}
		window.removeEventListener('beforeunload', guard); busy = false;
		await scan().catch(() => {}); sel();
		msg(`ضُمّت ${items(done)}.${err} ` + summary());
	};
	$('tfsLog').addEventListener('click', async e => {
		const b = e.target.closest('[data-undo]'), x = b && log.find(y => y.id === b.dataset.undo);
		if (!x || busy || !(await A.ask({ title: `التراجع عن «${x.name}»؟`, text: `تخرج ${items(x.n)} من السلسلة، ولا تُحذف.` + (x.made ? ' وتُحذف السلسلة إن بقيت فارغة.' : ''), ok: 'تراجع' }))) return;
		busy = true; sel(); let t = '';
		try { const r = await wp.apiFetch({ path: API + '/undo', method: 'POST', data: { batch: x.id } }); t = `خرجت ${items(r.back)} من السلسلة.` + (r.back < r.of ? ' وبقي ما عُدّل بعدها كما هو.' : '') + ' '; }
		catch (err) { t = 'تعذّر التراجع: ' + (err.message || '') + ' '; }
		busy = false; await scan().catch(() => {}); sel(); msg(t + summary());
	});
	scan().catch(e => msg('تعذّرت القراءة: ' + (e.message || '')));
})();
