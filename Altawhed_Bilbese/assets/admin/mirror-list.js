/* The list of another site's items compared with this one's (inc/admin/mirror.php): what is not here is chosen and added.
   Used by «استيراد من موقع التوحيد» on a sheikh's site, and by «مواقع المشايخ» on altawhed.net.
   TawhedMirrorList(box, { there, sections }) → { scan(data) }: `there` is the other site's name in the words shown. */
window.TawhedMirrorList = function (box, { there, sections: SEC }) {
	const A = window.TawhedAdmin, M = window.TawhedManage, { api, esc } = A;
	const $ = s => box.querySelector(s);
	let scan = null, view = 'new', sec = 'all', busy = false, withImg = true, draft = false, serOpen = true;
	const chosen = new Set();

	if (!document.getElementById('tvmi-css')) {
		const st = document.createElement('style'); st.id = 'tvmi-css';
		st.textContent = `
.tvmi-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0 8px}
.tvmi-tabs button{all:unset;cursor:pointer;padding:6px 12px;border-radius:20px;border:1px solid var(--line,#E2DACB);font-size:13px;font-weight:600;background:#fff}
.tvmi-tabs button:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
.tvmi-tabs button.on{background:var(--burgundy,#7A1F1F);border-color:var(--burgundy,#7A1F1F);color:#fff}
.tvmi-tabs .n{opacity:.75;margin-inline-start:4px}
.tvmi-tabs+.tvmi-tabs{margin-top:0}
.tvmi-list{border:1px solid var(--line,#ECE4D3);border-radius:12px;max-height:520px;overflow:auto}
.tvmi-g{position:sticky;top:0;z-index:1;background:#FBF8F1;padding:7px 12px;font-weight:700;font-size:13.5px;color:var(--burgundy,#7A1F1F);border-bottom:1px solid var(--line,#ECE4D3);display:flex;align-items:center;gap:6px}
.tvmi-r{display:grid;grid-template-columns:26px minmax(0,1fr) auto;gap:10px;align-items:center;padding:7px 12px;border-bottom:1px solid #F3EEE3;font-size:13.5px}
.tvmi-r small{display:block;color:#7A7363;font-size:12px}
.tvmi-r .st{font-size:12px}
.tvmi-r .st.here{color:#1F6B45}.tvmi-r .st.err{color:#B3261E}
.tvmi-r .new{color:#8A5A00;font-weight:600}.tvmi-r .add{color:#1F6B45;font-weight:600}
.tvmi-ser{border:1px solid var(--line,#ECE4D3);border-radius:12px;background:#FBF8F1;padding:9px 12px;margin:0 0 10px;font-size:13.5px}
.tvmi-ser summary{cursor:pointer;font-weight:700}
.tvmi-ser ul{margin:8px 0 0;padding:0;list-style:none;max-height:240px;overflow:auto}
.tvmi-ser li{padding:5px 0;border-top:1px solid #EFE8D8;line-height:1.7}
.tvmi-ser b{font-weight:700}
.tvmi-go{display:flex;gap:10px 16px;align-items:center;flex-wrap:wrap;margin-top:12px}
.tvmi-go label,.tvmi-all{display:flex;gap:6px;align-items:center}
.tvmi-all{margin-bottom:6px}
@media(max-width:600px){.tvmi-r{grid-template-columns:26px minmax(0,1fr)}.tvmi-r .st{grid-column:2}.tvmi-r .st:empty{display:none}.tvmi-go .tve-btn{width:100%}}`;
		document.head.appendChild(st);
	}

	const edit = id => 'post.php?post=' + id + '&action=edit';
	const VIEWS = {
		new: ['غير الموجود هنا', x => !x.here && !x.like],
		like: ['عنوانه موجود برابط آخر', x => !x.here && !!x.like],
		here: ['الموجود هنا', x => !!x.here],
		all: ['الكل', () => true],
	};
	const inView = x => VIEWS[view][1](x);
	const can = x => !x.here && x.ok;
	const list = () => scan ? scan.items.filter(x => inView(x) && (sec === 'all' || x.key === sec)) : [];
	const goText = () => `<i class="ti ti-download"></i>إضافة المحدد هنا (${chosen.size})`;

	const secName = k => (SEC[k] || [k])[0];
	const counts = o => Object.entries(o).map(([k, n]) => `${esc(secName(k))}: ${n}`).join('، ');
	/* What the series here become when these items are added: made, or joined (what each holds now, and what comes to it). */
	function seriesOf(items) {
		const m = new Map(); let none = 0;
		for (const x of items) {
			if (!(x.sk || []).length) { if (!x.series) none++; continue; }
			for (const k of x.sk) {
				const s = (scan.series || {})[k]; if (!s) continue;
				const g = m.get(k) || { s, add: {}, pairs: 0 };
				g.add[x.key] = (g.add[x.key] || 0) + 1; if (x.pair) g.pairs++;
				m.set(k, g);
			}
		}
		const all = [...m.values()], made = all.filter(g => !g.s.id), join = all.filter(g => g.s.id);
		const li = g => {
			const add = counts(g.add), have = counts(g.s.have || {});
			if (!g.s.id) return `<li><i class="ti ti-plus" aria-hidden="true"></i> <b>${esc(g.s.name)}</b>: سلسلة جديدة تُنشأ هنا (${add})${g.s.other ? `. توجد هنا سلسلة بهذا الاسم للشيخ ${esc(g.s.other)}، فتبقى كل واحدة مستقلة` : ''}</li>`;
			return `<li><i class="ti ti-stack-2" aria-hidden="true"></i> <b>${esc(g.s.name)}</b>: موجودة هنا${have ? ` (${have})` : ' وهي فارغة'}، ويُضاف إليها (${add})${g.pairs ? `. منها ${g.pairs} يجتمع فيها الصوتي والمرئي في درس واحد` : ''}</li>`;
		};
		const head = [made.length ? `سلاسل جديدة تُنشأ: ${made.length}` : '', join.length ? `سلاسل موجودة يُضاف إليها: ${join.length}` : '', none ? `مواد بلا سلسلة: ${none}` : ''].filter(Boolean).join(' · ');
		return { head, rows: made.concat(join).map(li).join('') };
	}
	function rowSeries(x) {
		if (!x.series) return '';
		const s = !x.here && x.ok ? (scan.series || {})[(x.sk || [])[0]] : null;
		if (!s) return ' · ' + esc(x.series);
		const have = Object.keys(s.have || {}).filter(k => k !== x.key).map(secName);
		return ' · ' + esc(x.series) + (s.id ? ` <span class="add">(تُضاف إلى السلسلة الموجودة هنا${have.length && !(s.have || {})[x.key] ? '، وفيها ' + esc(have.join('، ')) : ''}${x.pair ? '، مع «' + esc(x.pair) + '» في درس واحد' : ''})</span>` : ' <span class="new">(سلسلة جديدة)</span>');
	}

	function state(x) {
		if (x.here) return `<a href="${esc(edit(x.here))}" target="_blank" rel="noopener">${x.done ? 'أُضيفت الآن' : 'موجودة هنا'}</a>`;
		if (!x.ok) return 'القسم غير موجود هنا';
		if (x.err) return esc(x.err);
		if (x.like) return `<a href="${esc(edit(x.like))}" target="_blank" rel="noopener">المادة التي هنا</a>`;
		return x.gone ? 'حذفتها من هنا من قبل' : '';
	}
	function paint() {
		if (!scan) { box.innerHTML = ''; return; }
		const at = $('.tvmi-list') ? $('.tvmi-list').scrollTop : 0;
		const secs = [...new Set(scan.items.map(x => x.key))], l = list(), pick = l.filter(can);
		const count = f => scan.items.filter(f).length;
		let html = `<div class="tvmi-tabs">${Object.entries(VIEWS).filter(([v, [, f]]) => v !== 'like' || count(f)).map(([v, [t, f]]) => `<button type="button" data-view="${v}" class="${view === v ? 'on' : ''}" aria-pressed="${view === v}">${t}<span class="n">${count(f)}</span></button>`).join('')}</div>
			${secs.length > 1 ? `<div class="tvmi-tabs">${[['all', 'كل الأقسام']].concat(secs.map(k => [k, (SEC[k] || [k])[0]])).map(([k, t]) => `<button type="button" data-sec="${esc(k)}" class="${sec === k ? 'on' : ''}" aria-pressed="${sec === k}">${esc(t)}<span class="n">${count(x => inView(x) && (k === 'all' || x.key === k))}</span></button>`).join('')}</div>` : ''}`;
		if (!l.length) html += `<p class="hint">${view === 'new' ? 'لا جديد: كل ما في ' + esc(there) + ' موجود هنا.' : 'لا مواد هنا.'}</p>`;
		else {
			if (view === 'like') html += '<p class="hint">لهذه المواد عنوان موجود هنا لكن برابط آخر: قارن ثم حدّد ما تراه مادة مختلفة.</p>';
			if (pick.length) html += `<label class="tvmi-all"><input type="checkbox" data-all ${pick.every(x => chosen.has(x.i)) ? 'checked' : ''}> تحديد الكل (${pick.length})</label>`;
			const picked = scan.items.filter(x => chosen.has(x.i) && can(x)), sr = pick.length || picked.length ? seriesOf(picked.length ? picked : pick) : null;
			if (sr && sr.rows) html += `<details class="tvmi-ser" data-ser${serOpen ? ' open' : ''}><summary>${picked.length ? 'سلاسل المحدد' : 'سلاسل المعروض'}: ${sr.head}</summary><ul>${sr.rows}</ul></details>`;
			html += '<div class="tvmi-list">';
			for (const k of secs) {
				const part = l.filter(x => x.key === k); if (!part.length) continue;
				html += `<div class="tvmi-g"><i class="ti ${esc((SEC[k] || [])[1] || 'ti-file')}"></i>${esc((SEC[k] || [k])[0])}</div>`;
				for (const x of part) html += `<div class="tvmi-r"><input type="checkbox" data-i="${x.i}" ${can(x) ? '' : 'disabled'} ${chosen.has(x.i) ? 'checked' : ''} aria-label="${esc(x.title)}">
					<div>${/^https?:\/\//i.test(x.link || '') ? `<a href="${esc(x.link)}" target="_blank" rel="noopener">${esc(x.title)}</a>` : esc(x.title)}<small>${esc(x.date)}${rowSeries(x)}</small></div>
					<span class="st${x.here ? ' here' : x.err ? ' err' : ''}">${state(x)}</span></div>`;
			}
			html += '</div>';
		}
		if (pick.length || chosen.size || busy) html += `<div class="tvmi-go"><label><input type="checkbox" data-img${withImg ? ' checked' : ''}> جلب صور المواد والسلاسل</label>
			<label><input type="checkbox" data-draft${draft ? ' checked' : ''}> مسودات للمراجعة بدل النشر</label>
			<button type="button" class="tve-btn pri" data-go${chosen.size && !busy ? '' : ' disabled'}>${goText()}</button>
			<div class="tvf-prog" data-prog hidden style="flex:1;min-width:200px"><div class="tvf-pbar"><span></span></div><small></small></div></div>`;
		box.innerHTML = html;
		if ($('.tvmi-list')) $('.tvmi-list').scrollTop = at;
	}

	/* The series' box alone, as items are chosen one by one (the list keeps its place and the keyboard its focus). */
	function paintSer() {
		const b = $('[data-ser]'); if (!b) return;
		const picked = scan.items.filter(x => chosen.has(x.i) && can(x)), sr = seriesOf(picked.length ? picked : list().filter(can));
		b.querySelector('summary').innerHTML = `${picked.length ? 'سلاسل المحدد' : 'سلاسل المعروض'}: ${sr.head}`; b.querySelector('ul').innerHTML = sr.rows;
	}

	async function go() {
		const ids = [...chosen];
		if (!ids.length || busy) return;
		const sr = seriesOf(scan.items.filter(x => chosen.has(x.i)));
		if (!(await M.confirmBox({ title: `${draft ? 'إضافة' : 'نشر'} المحدد هنا (${ids.length})؟`, html: `<p>تُنشأ هنا بعناوينها وروابطها وسلاسلها وتصنيفاتها وتواريخها${draft ? '، مسوداتٍ لا يراها الزوار حتى تنشرها' : ''}. الملفات نفسها لا تُنقل.</p>${sr.head ? `<div class="tvmi-ser"><b>${sr.head}</b>${sr.rows ? `<ul>${sr.rows}</ul>` : ''}</div>` : ''}`, ok: draft ? 'إضافة' : 'نشر', icon: 'ti-download' }))) return;
		busy = true; paint();
		const img = withImg, status = draft ? 'draft' : 'publish';
		let done = 0, made = 0, skipped = 0, failed = 0;
		const news = new Set(), olds = new Set();
		const show = () => { const p = $('[data-prog]'); if (!p) return; p.hidden = false; p.querySelector('span').style.width = Math.round(done / ids.length * 100) + '%'; p.querySelector('small').textContent = `${done} من ${ids.length}`; };
		show();
		for (let k = 0; k < ids.length; k += 5) {
			const part = ids.slice(k, k + 5);
			try {
				const r = await api({ path: '/tawhed/v1/mirror/import', method: 'POST', data: { ids: part, images: img, status } });
				for (const y of r.items) {
					const x = scan.items.find(z => z.i === y.i); if (!x) continue;
					chosen.delete(y.i);
					if (y.error) { x.err = y.error; failed++; }
					else { x.here = y.id; x.done = !y.skipped; y.skipped ? skipped++ : made++; (y.series || []).forEach(s => s[2] ? news.add(s[0]) : news.has(s[0]) || olds.add(s[0])); (x.sk || []).forEach((k, n) => { const s = (scan.series || {})[k], w = (y.series || [])[n]; if (s && w && !y.skipped) { s.id = s.id || w[0]; s.have = Object.assign({}, s.have, { [x.key]: ((s.have || {})[x.key] || 0) + 1 }); } }); }
				}
			} catch (err) { part.forEach(i => { const x = scan.items.find(z => z.i === i); if (x) x.err = err.message || 'تعذّر'; }); failed += part.length; if ((err.data || {}).status === 409) { M.toast(err.message, true); break; } }
			done += part.length; show();
		}
		busy = false; paint();
		M.toast(`أُضيف هنا ${made}` + (skipped ? ` · موجود من قبل ${skipped}` : '') + (news.size ? ` · سلاسل جديدة ${news.size}` : '') + (olds.size ? ` · أُضيف إلى سلاسل موجودة ${olds.size}` : '') + (failed ? ` · تعذّر ${failed}` : ''), !!failed && !made);
	}

	box.addEventListener('click', e => {
		if (busy) return;
		const v = e.target.closest('[data-view]'); if (v) { view = v.dataset.view; return paint(); }
		const s = e.target.closest('[data-sec]'); if (s) { sec = s.dataset.sec; return paint(); }
		if (e.target.closest('[data-go]')) go();
	});
	box.addEventListener('toggle', e => { if (e.target.matches('[data-ser]')) serOpen = e.target.open; }, true);
	box.addEventListener('change', e => {
		const t = e.target;
		if (t.matches('[data-img]')) { withImg = t.checked; return; }
		if (t.matches('[data-draft]')) { draft = t.checked; return; }
		if (busy) return paint();
		if (t.matches('[data-all]')) { list().filter(can).forEach(x => t.checked ? chosen.add(x.i) : chosen.delete(x.i)); return paint(); }
		if (t.matches('[data-i]')) {
			t.checked ? chosen.add(+t.dataset.i) : chosen.delete(+t.dataset.i);
			const g = $('[data-go]'), a = $('[data-all]'), p = list().filter(can);
			g.disabled = !chosen.size; g.innerHTML = goText();
			if (a) a.checked = p.every(x => chosen.has(x.i));
			paintSer();
		}
	});

	return {
		busy: () => busy,
		async scan(data) {
			if (busy) return;
			busy = true; scan = null; box.innerHTML = `<p class="tve-loading">جارٍ القراءة من ${esc(there)} والمقارنة…</p>`;
			try {
				scan = await api({ path: '/tawhed/v1/mirror/scan', method: 'POST', data });
				chosen.clear(); view = 'new'; sec = 'all'; busy = false; paint();
			} catch (err) { busy = false; box.innerHTML = `<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> ${esc(err.message || 'تعذّرت المقارنة')}</p>`; }
		},
	};
};
