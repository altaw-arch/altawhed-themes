/* «استيراد من موقع التوحيد» (owner's request, 11 Dec 2026; inc/admin/mirror.php): the items of this site's sheikh on
   altawhed.net, compared with this site's own by their links: those not published here are chosen and created here
   (with their series and order, categories, date, duration and picture), those already here are skipped. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const SEC = D.sections || {};
	let scan = null, view = 'new', sec = 'all', busy = false;
	const chosen = new Set();

	if (!document.getElementById('tvmi-css')) {
		const st = document.createElement('style'); st.id = 'tvmi-css';
		st.textContent = `
.tvmi-src{display:flex;gap:8px;flex-wrap:wrap}
.tvmi-src input{flex:1;min-width:240px;height:42px;padding:0 12px;border:1px solid #E2DACB;border-radius:10px;font:inherit;direction:ltr;text-align:left}
.tvmi-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0 8px}
.tvmi-tabs button{all:unset;cursor:pointer;padding:6px 12px;border-radius:20px;border:1px solid #E2DACB;font-size:13px;font-weight:600;background:#fff}
.tvmi-tabs button.on{background:#7A1F1F;border-color:#7A1F1F;color:#fff}
.tvmi-tabs .n{opacity:.75;margin-inline-start:4px}
.tvmi-list{border:1px solid #ECE4D3;border-radius:12px;max-height:520px;overflow:auto}
.tvmi-g{position:sticky;top:0;z-index:1;background:#FBF8F1;padding:7px 12px;font-weight:700;font-size:13.5px;color:#7A1F1F;border-bottom:1px solid #ECE4D3;display:flex;align-items:center;gap:6px}
.tvmi-r{display:grid;grid-template-columns:26px minmax(0,1fr) auto;gap:10px;align-items:center;padding:7px 12px;border-bottom:1px solid #F3EEE3;font-size:13.5px}
.tvmi-r small{display:block;color:#7A7363;font-size:12px}
.tvmi-r .st{font-size:12px;white-space:nowrap}
.tvmi-r .st.here{color:#1F6B45}.tvmi-r .st.err{color:#B3261E}
.tvmi-go{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:12px}`;
		document.head.appendChild(st);
	}

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-arrows-exchange"></i> استيراد من موقع التوحيد</h1></div>
	<p class="hint">مواد الشيخ المنشورة على موقع التوحيد، مقارنةً بمواد هذا الموقع برابط كل مادة: ما لم يُنشر هنا تختاره فيُنشأ هنا بكل بياناته (السلسلة وترتيبها، والتصنيف، والتاريخ، والمدة، والصورة)، وما هو موجود يُتخطّى. الملفات لا تُنقل: المواد هنا تستعمل الروابط نفسها.</p>
	${D.sheikh ? `<p class="tvm-ok" style="display:flex;gap:8px;align-items:center;padding:10px 12px;border-radius:10px;background:#EAF5EE;color:#1F6B45"><i class="ti ti-user-check"></i> شيخ هذا الموقع: <b>${esc(D.sheikh)}</b>، وبه يُبحث في موقع التوحيد.</p>`
		: '<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> لم يُحدَّد شيخ هذا الموقع بعد: حدّده في «هوية الموقع» أولًا.</p>'}
	<section class="tve-card"><div class="tve-body">
		<form class="tvmi-src" id="miForm"><input id="miSrc" type="url" value="${esc(D.source)}" required><button class="tve-btn pri" id="miScan"${D.sheikh ? '' : ' disabled'}><i class="ti ti-git-compare"></i>مقارنة</button></form>
		<div id="miOut"></div>
	</div></section>`;

	const here = x => !!x.here;
	function list() {
		if (!scan) return [];
		return scan.items.filter(x => (view === 'all' || (view === 'new' ? !here(x) : here(x))) && (sec === 'all' || x.key === sec));
	}
	function paint() {
		const out = $('#miOut');
		if (!scan) { out.innerHTML = ''; return; }
		const nNew = scan.items.filter(x => !here(x)).length, nHere = scan.items.length - nNew;
		const secs = [...new Set(scan.items.map(x => x.key))];
		const l = list();
		const pickable = l.filter(x => !here(x) && x.ok && !x.done);
		let html = `<p style="margin:12px 0 0">في موقع التوحيد <b>${scan.items.length}</b> مادة لـ «${esc(scan.sheikh)}»: <b style="color:#B3261E">${nNew}</b> غير منشورة هنا، و<b style="color:#1F6B45">${nHere}</b> منشورة هنا.</p>
			<div class="tvmi-tabs">
				${[['new', 'غير المنشور هنا', nNew], ['here', 'المنشور هنا', nHere], ['all', 'الكل', scan.items.length]].map(([v, t, n]) => `<button type="button" data-view="${v}" class="${view === v ? 'on' : ''}">${t}<span class="n">${n}</span></button>`).join('')}
				<span style="width:10px"></span>
				${[['all', 'كل الأقسام']].concat(secs.map(k => [k, (SEC[k] || [k])[0]])).map(([k, t]) => `<button type="button" data-sec="${esc(k)}" class="${sec === k ? 'on' : ''}">${esc(t)}<span class="n">${(k === 'all' ? scan.items : scan.items.filter(x => x.key === k)).filter(x => view === 'all' || (view === 'new' ? !here(x) : here(x))).length}</span></button>`).join('')}
			</div>`;
		if (!l.length) html += '<p class="hint">لا مواد هنا.</p>';
		else {
			html += `${pickable.length ? `<label style="display:flex;gap:6px;align-items:center;margin-bottom:6px"><input type="checkbox" id="miAll" ${pickable.every(x => chosen.has(x.i)) ? 'checked' : ''}> تحديد الكل (${pickable.length})</label>` : ''}<div class="tvmi-list">`;
			let g = '';
			for (const x of l) {
				if (x.key !== g) { g = x.key; html += `<div class="tvmi-g"><i class="ti ${esc((SEC[g] || [])[1] || 'ti-file')}"></i>${esc((SEC[g] || [g])[0])}</div>`; }
				const can = !here(x) && x.ok && !x.done;
				html += `<div class="tvmi-r"><input type="checkbox" data-i="${x.i}" ${can ? '' : 'disabled'} ${chosen.has(x.i) ? 'checked' : ''} aria-label="${esc(x.title)}">
					<div>${/^https?:\/\//i.test(x.link || '') ? `<a href="${esc(x.link)}" target="_blank" rel="noopener">${esc(x.title)}</a>` : esc(x.title)}<small>${esc(x.date)}${x.series ? ' · ' + esc(x.series) : ''}</small></div>
					<span class="st${here(x) ? ' here' : x.err ? ' err' : ''}">${here(x) ? (x.edit ? `<a href="${esc(x.edit)}" target="_blank" rel="noopener">${x.done ? 'نُشر الآن' : 'منشور هنا'}</a>` : 'منشور هنا') : !x.ok ? 'القسم غير موجود هنا' : x.err ? esc(x.err) : ''}</span></div>`;
			}
			html += '</div>';
		}
		html += `<div class="tvmi-go"><label><input type="checkbox" id="miImg"${withImg ? ' checked' : ''}> جلب صور المواد</label>
			<button type="button" class="tve-btn pri" id="miGo"${chosen.size && !busy ? '' : ' disabled'}><i class="ti ti-download"></i>نشر المحدد هنا (${chosen.size})</button>
			<div class="tvf-prog" id="miProg" hidden style="flex:1;min-width:200px"><div class="tvf-pbar"><span></span></div><small></small></div></div>`;
		out.innerHTML = html;
	}

	let withImg = true; // kept when the list is drawn again
	$('#miForm').addEventListener('submit', async e => {
		e.preventDefault(); if (busy) return;
		$('#miScan').disabled = true; $('#miOut').innerHTML = '<p class="tve-loading">جارٍ القراءة من موقع التوحيد والمقارنة…</p>';
		try {
			scan = await api({ path: '/tawhed/v1/mirror/scan', method: 'POST', data: { source: $('#miSrc').value.trim() } });
			chosen.clear(); view = 'new'; sec = 'all';
			scan.items.forEach(x => { if (x.here) x.edit = 'post.php?post=' + x.here + '&action=edit'; });
		} catch (err) { scan = null; $('#miOut').innerHTML = `<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> ${esc(err.message || 'تعذّرت المقارنة')}</p>`; $('#miScan').disabled = false; return; }
		$('#miScan').disabled = false;
		paint();
	});
	root.addEventListener('click', async e => {
		const v = e.target.closest('[data-view]'); if (v) { view = v.dataset.view; return paint(); }
		const s = e.target.closest('[data-sec]'); if (s) { sec = s.dataset.sec; return paint(); }
		if (e.target.closest('#miGo')) {
			const ids = [...chosen];
			if (!ids.length || busy) return;
			if (!(await M.confirmBox({ title: `نشر ${ids.length} مادة هنا؟`, html: '<p>تُنشأ هنا بعناوينها وروابطها وسلاسلها وتصنيفاتها وتواريخها، وتُنسب إلى شيخ هذا الموقع. ما وُجد هنا في أثناء ذلك يُتخطّى.</p>', ok: 'نشر', icon: 'ti-download' }))) return;
			busy = true; paint();
			const prog = $('#miProg'), bar = prog.querySelector('span'), txt = prog.querySelector('small'); prog.hidden = false;
			const img = withImg;
			let done = 0, made = 0, skipped = 0, failed = 0;
			for (let k = 0; k < ids.length; k += 5) {
				const part = ids.slice(k, k + 5);
				try {
					const r = await api({ path: '/tawhed/v1/mirror/import', method: 'POST', data: { ids: part, images: img } });
					for (const y of r.items) {
						const x = scan.items.find(z => z.i === y.i); if (!x) continue;
						chosen.delete(y.i);
						if (y.error) { x.err = y.error; failed++; }
						else { x.here = y.id; x.done = !y.skipped; x.edit = y.edit || ('post.php?post=' + y.id + '&action=edit'); y.skipped ? skipped++ : made++; }
					}
				} catch (err) { part.forEach(i => { const x = scan.items.find(z => z.i === i); if (x) x.err = err.message || 'تعذّر'; }); failed += part.length; if ((err.data || {}).status === 409) break; }
				done += part.length;
				bar.style.width = Math.round(done / ids.length * 100) + '%';
				txt.textContent = `${done} من ${ids.length}`;
			}
			busy = false; paint();
			M.toast(`نُشر هنا ${made}` + (skipped ? ` · موجود من قبل ${skipped}` : '') + (failed ? ` · تعذّر ${failed}` : ''), !!failed && !made);
		}
	});
	root.addEventListener('change', e => {
		if (e.target.id === 'miImg') { withImg = e.target.checked; return; }
		if (e.target.id === 'miAll') { list().filter(x => !here(x) && x.ok && !x.done).forEach(x => e.target.checked ? chosen.add(x.i) : chosen.delete(x.i)); return paint(); }
		const c = e.target.closest('[data-i]'); if (c) { c.checked ? chosen.add(+c.dataset.i) : chosen.delete(+c.dataset.i); const g = $('#miGo'); if (g) { g.disabled = !chosen.size; g.innerHTML = `<i class="ti ti-download"></i>نشر المحدد هنا (${chosen.size})`; } }
	});
})();
