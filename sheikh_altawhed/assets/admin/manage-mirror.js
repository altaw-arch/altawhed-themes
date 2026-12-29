/* «المشاركة مع موقع التوحيد» on a sheikh's site (inc/admin/sync.php, mirror.php):
   1. what is published there for this sheikh is added here by itself (owner's request, 27 Dec 2026), and what needs a decision;
   2. what is there and is not here, compared and chosen (11 Dec 2026; assets/admin/mirror-list.js). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, fmtDur } = A;
	const $ = s => root.querySelector(s);
	const SEC = D.sections || {};
	let S = D.sync, busy = false;

	if (!document.getElementById('tvsy-css')) {
		const st = document.createElement('style'); st.id = 'tvsy-css';
		st.textContent = `
.tvmi-src{display:flex;gap:8px;flex-wrap:wrap}
.tvmi-src input{flex:1;min-width:200px;height:42px;padding:0 12px;border:1px solid #E2DACB;border-radius:10px;font:inherit;direction:ltr;text-align:left}
.tvsy-on{display:flex;gap:10px;align-items:center;font-weight:700;font-size:15px}
.tvsy-set{display:grid;gap:12px;margin-top:14px;padding-top:14px;border-top:1px solid var(--line,#ECE4D3)}
.tvsy-l{display:flex;gap:8px 18px;flex-wrap:wrap;align-items:center}
.tvsy-l>b{min-width:92px}
.tvsy-l label{display:flex;gap:6px;align-items:center}
.tvsy-st{display:flex;gap:8px 14px;flex-wrap:wrap;align-items:center}
.tvsy-w{border:1px solid var(--line,#ECE4D3);border-radius:12px;padding:12px;margin-top:10px}
.tvsy-w h3{margin:0 0 8px;font:700 14.5px Cairo,sans-serif}
.tvsy-two{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.tvsy-s{background:#FBF8F1;border-radius:10px;padding:9px 11px;font-size:13px;min-width:0}
.tvsy-s b{display:block;margin-bottom:3px}
.tvsy-s a{overflow-wrap:anywhere}
.tvsy-b{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.tvsy-log{margin:10px 0 0;padding:0;list-style:none;max-height:300px;overflow:auto}
.tvsy-log li{display:flex;gap:4px 10px;flex-wrap:wrap;padding:6px 0;border-bottom:1px solid #F3EEE3;font-size:13px;margin:0}
.tvsy-log time{color:#7A7363}
@media(max-width:600px){.tvsy-two{grid-template-columns:1fr}.tvsy-b .tve-btn{flex:1 1 100%}.tvsy-l>b{flex-basis:100%}}`;
		document.head.appendChild(st);
	}

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-arrows-exchange"></i> المشاركة مع موقع التوحيد</h1></div>
	${D.sheikh ? '' : '<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> لم يُحدَّد شيخ هذا الموقع بعد: حدّده في «هوية الموقع» أولًا.</p>'}
	<section class="tve-card"><h2><i class="ti ti-refresh"></i>الإضافة التلقائية</h2><div class="tve-body" id="syBox"></div></section>
	<section class="tve-card" id="syWaitCard" hidden><h2><i class="ti ti-help-circle"></i><span id="syWaitH"></span></h2><div class="tve-body" id="syWait"></div></section>
	<section class="tve-card"><h2><i class="ti ti-git-compare"></i>مقارنة واختيار</h2><div class="tve-body">
		<p class="hint" style="margin-top:0">مواد ${D.sheikh ? '«' + esc(D.sheikh) + '»' : 'الشيخ'} في موقع التوحيد مقارنةً بمواد هذا الموقع: تختار مما ليس هنا فيُنشأ بكل بياناته. الملفات لا تُنقل: المواد هنا تستعمل الروابط نفسها.</p>
		<form class="tvmi-src" id="miForm"><input id="miSrc" type="url" value="${esc(D.source)}" required aria-label="عنوان موقع التوحيد"><button class="tve-btn pri" id="miScan"${D.sheikh ? '' : ' disabled'}><i class="ti ti-git-compare"></i>مقارنة</button></form>
		<div id="miOut"></div>
	</div></section>`;

	const WHAT = { add: 'أُضيفت', here: 'موجودة من قبل', ask: 'تنتظر قرارك', fail: 'تعذّرت', link: 'أُخذ رابطها الجديد' };
	function paint() {
		$('#syBox').innerHTML = `
			<label class="tvsy-on"><input type="checkbox" id="syOn"${S.on ? ' checked' : ''}${D.sheikh && !busy ? '' : ' disabled'}> أضف إلى هذا الموقع كل جديد للشيخ يُنشر في موقع التوحيد</label>
			<p class="hint">${S.on ? 'يصل الجديد بعد دقائق من نشره هناك. الموجود هنا بالرابط نفسه لا يتكرر ولو اختلف عنوانه، وما تحذفه من هنا لا يعود.' : 'يبدأ من لحظة التشغيل. أما القديم فتختار منه في «مقارنة واختيار».'}</p>
			${S.on ? `<div class="tvsy-set">
				<div class="tvsy-l"><b>عند وصولها</b><label><input type="radio" name="sySt" value="publish"${S.status === 'publish' ? ' checked' : ''}> تُنشر مباشرة</label><label><input type="radio" name="sySt" value="draft"${S.status === 'draft' ? ' checked' : ''}> تُحفظ مسودة</label></div>
				<div class="tvsy-l"><b>الأقسام</b>${Object.entries(SEC).map(([k, [t]]) => `<label><input type="checkbox" data-sec="${esc(k)}"${S.off.includes(k) ? '' : ' checked'}> ${esc(t)}</label>`).join('')}</div>
				<div class="tvsy-st"><button type="button" class="tve-btn" id="syRun"${busy ? ' disabled' : ''}><i class="ti ti-refresh"></i>${busy ? 'جارٍ الفحص…' : 'افحص الآن'}</button><span class="hint" style="margin:0">${S.last ? 'آخر فحص: ' + esc(S.last) : 'لم يُفحص بعد'}</span></div>
				${S.err ? `<p class="tvm-warn" style="margin:0"><i class="ti ti-alert-triangle"></i> ${esc(S.err)}</p>` : ''}
			</div>` : ''}
			${S.log.length ? `<details style="margin-top:12px"><summary>السجل</summary><ul class="tvsy-log">${S.log.map(l => `<li><time>${esc(l.at)}</time><b>${esc(WHAT[l.what] || '')}</b><span>${l.edit ? `<a href="${esc(l.edit)}">${esc(l.title)}</a>` : esc(l.title)}</span></li>`).join('')}</ul></details>` : ''}`;
		const w = S.wait, plain = w.filter(x => !x.mine), like = w.filter(x => x.mine);
		$('#syWaitCard').hidden = !w.length;
		$('#syWaitH').textContent = `تحتاج قرارك (${w.length})`;
		const side = (h, x, link) => `<div class="tvsy-s"><b>${h}</b>${link ? `<a href="${esc(link)}" target="_blank" rel="noopener">${esc(x.title)}</a>` : esc(x.title)}<br>${[x.date, fmtDur(x.dur), x.series].filter(Boolean).map(esc).join(' · ')}${/^https?:/i.test(x.media || '') ? `<br><a href="${esc(x.media)}" target="_blank" rel="noopener">فتح الملف</a>` : ''}</div>`;
		const dis = busy ? ' disabled' : '';
		$('#syWait').innerHTML = (like.length ? `<p class="hint" style="margin-top:0">العنوان موجود هنا لكن برابط آخر، فلم تُضف حتى تقرر.</p>` + like.map(x => `<div class="tvsy-w" data-src="${esc(x.src)}"><div class="tvsy-two">${side('في هذا الموقع', x.mine, x.mine.edit)}${side('في موقع التوحيد', x, x.link)}</div>
				<div class="tvsy-b"><button type="button" class="tve-btn pri" data-do="same"${dis}>هي نفسها</button><button type="button" class="tve-btn" data-do="link"${dis}>هي نفسها، وخذ الرابط الجديد</button><button type="button" class="tve-btn" data-do="add"${dis}>مادة مختلفة، أضفها</button></div></div>`).join('') : '')
			+ (plain.length ? `<div class="tvsy-w"><h3>${M.items(plain.length)} لم تُضف</h3><p class="hint" style="margin-top:0">${plain.some(x => x.why === 'many') ? `وصل أكثر من ${S.many} مادة دفعة واحدة، فتوقفت الإضافة حتى تراها.` : 'تعذّرت إضافتها أو حُذف ما يشبهها.'}</p>
				<label class="tvmi-all"><input type="checkbox" id="syAll" checked> تحديد الكل (${plain.length})</label>
				<div class="tvmi-list">${plain.map(x => `<div class="tvmi-r"><input type="checkbox" data-pick="${esc(x.src)}" checked aria-label="${esc(x.title)}"><div>${x.link ? `<a href="${esc(x.link)}" target="_blank" rel="noopener">${esc(x.title)}</a>` : esc(x.title)}<small>${[(SEC[x.key] || [])[0], x.date, x.series].filter(Boolean).map(esc).join(' · ')}</small></div><span class="st err">${x.why === 'fail' ? 'تعذّرت' : ''}</span></div>`).join('')}</div>
				<div class="tvsy-b"><button type="button" class="tve-btn pri" data-many="add"${dis}><i class="ti ti-download"></i>إضافة المحدد</button><button type="button" class="tve-btn" data-many="no"${dis}>لا أريد المحدد</button></div></div>` : '');
	}
	const list = window.TawhedMirrorList($('#miOut'), { there: 'موقع التوحيد', sections: SEC }); // its styles are used above too
	paint();

	async function call(path, data, said) {
		if (busy) return;
		busy = true; paint();
		try { S = await api({ path: '/tawhed/v1/' + path, method: 'POST', data }); busy = false; paint(); said && M.toast(said(S)); return S; }
		catch (e) { busy = false; paint(); M.toast(e.message || 'تعذّر الحفظ', true); }
	}
	root.addEventListener('change', e => {
		const t = e.target;
		if (t.id === 'syOn') call('sync', { on: t.checked }, s => s.on ? 'تعمل الإضافة التلقائية' : 'توقفت الإضافة التلقائية');
		else if (t.name === 'sySt') call('sync', { status: t.value }, () => 'حُفظ');
		else if (t.dataset.sec !== undefined && t.type === 'checkbox') call('sync', { off: [...root.querySelectorAll('input[data-sec]')].filter(c => !c.checked).map(c => c.dataset.sec) }, () => 'حُفظ');
		else if (t.id === 'syAll') root.querySelectorAll('[data-pick]').forEach(c => { c.checked = t.checked; });
		else if (t.dataset.pick !== undefined) $('#syAll').checked = [...root.querySelectorAll('[data-pick]')].every(c => c.checked);
	});
	root.addEventListener('click', async e => {
		if (e.target.closest('#syRun')) {
			const before = S.log.length ? S.log[0].at + S.log[0].title : '';
			for (let k = 0; k < 20; k++) { const r = await call('sync/run', {}); if (!r) return; if (!r.more) break; } // a few at a time until nothing is left
			M.toast((S.log.length ? S.log[0].at + S.log[0].title : '') === before ? 'لا جديد نُشر بعد التشغيل. القديم تجلبه من «مقارنة واختيار».' : 'وصل جديد: انظر السجل');
			return;
		}
		const one = e.target.closest('[data-do]');
		if (one) { const r = await call('sync/decide', { src: [one.closest('[data-src]').dataset.src], do: one.dataset.do }); if (r) M.toast(r.errors[0] || 'تم', !!r.errors.length); return; }
		const many = e.target.closest('[data-many]');
		if (many) {
			const src = [...root.querySelectorAll('[data-pick]:checked')].map(c => c.dataset.pick), what = many.dataset.many;
			if (!src.length) return M.toast('حدّد مادة أولًا', true);
			if (!(await M.confirmBox(what === 'add' ? { title: `إضافة المحدد (${src.length})؟`, html: `<p>${S.status === 'draft' ? 'تُحفظ مسودات.' : 'تُنشر في هذا الموقع.'}</p>`, ok: 'إضافة', icon: 'ti-download' } : { title: `ترك المحدد (${src.length})؟`, html: '<p>لا تُضاف تلقائيًا بعد ذلك، وتبقى متاحة في «مقارنة واختيار».</p>', ok: 'ترك' }))) return;
			let bad = 0;
			for (let k = 0; k < src.length; k += what === 'add' ? 4 : 500) { const r = await call('sync/decide', { src: src.slice(k, k + (what === 'add' ? 4 : 500)), do: what }); if (!r) return; bad += r.errors.length; }
			M.toast(bad ? `تم، وتعذّر ${bad}` : 'تم', !!bad);
		}
	});
	$('#miForm').addEventListener('submit', async e => {
		e.preventDefault(); if (list.busy()) return;
		$('#miScan').disabled = true;
		await list.scan({ source: $('#miSrc').value.trim() });
		$('#miScan').disabled = false;
	});
})();
