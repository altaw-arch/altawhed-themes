/* «النقل من الموقع القديم» (inc/admin/importer.php): the old categories and what each becomes, then the posts copied in
   small batches by the server until none is left. Right after the theme is switched on it starts by itself. */
(function () {
	const D = window.BARAEM_IMP, A = window.BaraemAdmin, root = document.getElementById('baraem-screen');
	if (!root || !D || !A) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const cats = D.cats.slice(), byId = id => cats.find(c => c.id === +id);
	const map = {};
	Object.entries(D.mapping || {}).forEach(([id, m]) => { map[id] = Object.assign({}, m); });
	const kids = id => cats.filter(c => c.parent === id).sort((a, b) => (a.order - b.order) || a.name.localeCompare(b.name, 'ar'));
	const tops = cats.filter(c => !c.parent || !byId(c.parent)).sort((a, b) => (a.order - b.order) || a.name.localeCompare(b.name, 'ar'));
	const total = id => (byId(id).count || 0) + kids(id).reduce((n, k) => n + total(k.id), 0);
	let running = false, stop = false;

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-cloud-download"></i> النقل من الموقع القديم</h1></div>
	<div id="tveNotice"></div>
	<section class="tve-card"><div class="tve-body">
		<p>حلقات الموقع مقالات ووردبريس في تصنيفات: <b>القسم</b> (مرح، مغامرات…) ثم <b>المسلسل</b> تحته. تنقلها هذه الأداة إلى الأقسام الجديدة:
		كل قسم يصير قسمًا بلونه وصورته وترتيبه، وكل تصنيف تحته يصير مسلسلًا، وكل مقالة تصير حلقة بعنوانها وتاريخها وصورتها ورابط مشغّلها، ورقمها في مسلسلها بترتيب تواريخها كما كان في الموقع.</p>
		<p class="hint"><i class="ti ti-shield-check"></i> المقالات القديمة لا تُعدَّل ولا تُحذف هنا، والمقالة المنقولة لا تُنقل مرتين. وبعد النقل تُخفيها من «المحتوى القديم»، وتبقى روابطها القديمة تقود إلى الحلقات الجديدة.</p>
		<div class="oc-stats" id="imStats"></div>
	</div></section>
	<section class="tve-card"><h2><i class="ti ti-sitemap"></i>التصنيفات وما تصير إليه</h2><div class="tve-body">
		<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th>التصنيف القديم</th><th>المقالات</th><th>يصير</th></tr></thead><tbody id="imMap"></tbody></table></div>
		<p class="hint">المقالة في أكثر من تصنيف تُنقل مرة واحدة: إلى أعمق تصنيف لها (المسلسل قبل القسم).</p>
	</div></section>
	<section class="tve-card"><div class="tve-body">
		<div class="tve-row"><button class="tve-btn pri" id="imGo"><i class="ti ti-player-play"></i>ابدأ النقل</button><button class="tve-btn" id="imStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
		<div class="tvi-prog"><div class="bar"><span id="imBar"></span></div><p class="hint" id="imMsg" aria-live="polite"></p></div>
		<div id="imAfter"></div>
		<div class="tvi-tablewrap"><table class="tvi-table tvi-log"><thead><tr><th>المقالة</th><th>النتيجة</th></tr></thead><tbody id="imLog"></tbody></table></div>
	</div></section>`;

	const stats = (todo, made) => {
		$('#imStats').innerHTML = `<span><b>${todo}</b>مقالة تنتظر النقل</span><span><b>${made}</b>حلقة منقولة</span>` + (D.done ? `<span><b><i class="ti ti-circle-check"></i></b>اكتمل النقل ${esc(D.done.slice(0, 10))}</span>` : '');
	};
	stats(D.todo, D.made);
	if (D.hidden) $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i><div>المحتوى القديم مُخفى أو في السلة (${D.hidden} مقالة)، والنقل لا يقرأ إلا المنشور. أعِده أولًا من <a href="${esc(D.links.old)}">«المحتوى القديم»</a> إن أردت نقل ما بقي.</div></div>`;

	const ROLE_TOP = [['section', 'قسم'], ['ignore', 'لا يُنقل']];
	const ROLE_KID = [['series', 'مسلسل في قسمه'], ['none', 'حلقات في قسمه بلا مسلسل'], ['ignore', 'لا يُنقل']];
	const opts = (list, v) => list.map(([k, l]) => `<option value="${k}"${k === v ? ' selected' : ''}>${l}</option>`).join('');
	function row(c, depth) {
		const m = map[c.id] || { role: depth ? 'series' : 'section', type: 'video' };
		const off = depth && map[topOf(c.id)] && map[topOf(c.id)].role === 'ignore';
		return `<tr class="${off ? 'dup' : ''}"><td class="t" style="padding-inline-start:${12 + depth * 22}px">${depth ? '<i class="ti ti-corner-down-left"></i> ' : ''}${c.color ? `<span class="tvm-swatch" style="background:${esc(c.color)}"></span>` : ''}<b>${esc(c.name)}</b>${c.hide ? ' <span class="hint">(مخفي)</span>' : ''}</td>
			<td>${depth ? c.count : total(c.id)}</td>
			<td>${depth ? `<select data-role="${c.id}"${off ? ' disabled' : ''}>${opts(ROLE_KID, m.role)}</select>`
				: `<select data-role="${c.id}">${opts(ROLE_TOP, m.role)}</select> <select data-type="${c.id}"${m.role === 'ignore' ? ' disabled' : ''}>${Object.entries(D.sections).map(([k, l]) => `<option value="${k}"${k === m.type ? ' selected' : ''}>في ${esc(l)}</option>`).join('')}</select>`}</td></tr>`;
	}
	const topOf = id => { let c = byId(id), n = 0; while (c && c.parent && byId(c.parent) && n++ < 10) c = byId(c.parent); return c ? c.id : id; };
	function paintMap() {
		const out = [];
		const walk = (c, d) => { out.push(row(c, d)); kids(c.id).forEach(k => walk(k, d + 1)); };
		tops.forEach(c => walk(c, 0));
		$('#imMap').innerHTML = out.join('') || '<tr><td colspan="3" class="tvi-empty">لا تصنيفات.</td></tr>';
	}
	paintMap();
	$('#imMap').addEventListener('change', e => {
		const r = e.target.dataset.role, t = e.target.dataset.type;
		if (r) (map[r] = map[r] || { type: 'video' }).role = e.target.value;
		if (t) (map[t] = map[t] || { role: 'section' }).type = e.target.value;
		paintMap();
	});

	const log = (title, text, bad) => $('#imLog').insertAdjacentHTML('afterbegin', `<tr><td class="t">${esc(title)}</td><td>${bad ? '<span class="tvi-iss warn">' + esc(text) + '</span>' : esc(text)}</td></tr>`);
	const STATUS = { publish: 'نُقلت ونُشرت', private: 'نُقلت (خاصة)', future: 'نُقلت (مجدولة)', draft: 'نُقلت مسودة' };
	$('#imStop').onclick = () => { stop = true; };
	$('#imGo').onclick = run;
	async function run() {
		if (running) return;
		running = true; stop = false;
		$('#imGo').hidden = true; $('#imStop').hidden = false; $('#imAfter').innerHTML = '';
		try {
			$('#imMsg').textContent = 'جارٍ حفظ الاختيارات وتجهيز الأقسام والمسلسلات…';
			await api({ path: '/baraem/v1/importer/mapping', method: 'POST', data: { mapping: map } });
			const prep = await api({ path: '/baraem/v1/importer/prepare', method: 'POST' });
			const first = prep.todo || 0;
			let n = 0, drafts = 0;
			for (;;) {
				if (stop) break;
				let r;
				try { r = await api({ path: '/baraem/v1/importer/run', method: 'POST' }); }
				catch (e) { if (e.code === 'baraem_import_busy') { $('#imMsg').textContent = e.message; await new Promise(s => setTimeout(s, 4000)); continue; } throw e; }
				r.done.forEach(d => {
					n++;
					if (!d.id) { log(d.title, d.note || 'لم تُنقل', d.status !== 'skip'); return; }
					if (d.status === 'draft') drafts++;
					log(d.title, (STATUS[d.status] || 'نُقلت') + (d.note ? ' — ' + d.note : ''), d.status === 'draft');
				});
				stats(r.left, r.made);
				$('#imBar').style.width = (first ? Math.min(100, Math.round(n / first * 100)) : 100) + '%';
				$('#imMsg').textContent = `نُقل ${n} · بقي ${r.left}`;
				if (!r.left || !r.done.length) break;
			}
			if (stop) { $('#imMsg').textContent += ' — أُوقف. اضغط «ابدأ النقل» للمتابعة من حيث توقف.'; }
			else {
				$('#imMsg').textContent = 'جارٍ ترقيم الحلقات وحفظ الروابط القديمة…';
				const f = await api({ path: '/baraem/v1/importer/finish', method: 'POST' });
				D.done = new Date().toISOString(); stats(0, f.made);
				$('#imBar').style.width = '100%';
				$('#imMsg').textContent = `اكتمل النقل: ${f.made} حلقة، ورُقّمت ${f.numbered} حلقة في مسلسلاتها.`;
				$('#imAfter').innerHTML = `<div class="tve-notice ok"><i class="ti ti-circle-check"></i><div>
					راجع <a href="${esc(D.links.video)}">الحلقات</a> و<a href="${esc(D.links.series)}">المسلسلات</a> و<a href="${esc(D.links.cats)}">الأقسام</a>${drafts ? `، و<a href="${esc(D.links.drafts)}">المسودات (${drafts})</a>` : ''}.
					ثم أخفِ المقالات القديمة من <a href="${esc(D.links.old)}">«المحتوى القديم»</a>، وتبقى روابطها تقود إلى الحلقات الجديدة.</div></div>`;
			}
		} catch (e) {
			$('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر: ${esc(e.message || '')}</div>`;
		}
		running = false; $('#imGo').hidden = false; $('#imStop').hidden = true;
	}
	// Right after the theme was switched on: it runs by itself (the old posts are only read).
	if (D.auto && D.todo) { $('#imMsg').textContent = 'يبدأ النقل تلقائيًا…'; setTimeout(run, 1500); }
})();
