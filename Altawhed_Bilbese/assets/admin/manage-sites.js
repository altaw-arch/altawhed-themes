/* «مواقع المشايخ» on altawhed.net (inc/admin/sync.php): which sheikh has a site of his own. What is published here for him
   reaches it by itself; and what he published there and is not here is listed, to choose from (assets/admin/mirror-list.js). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	let sites = D.sites, busy = false;

	if (!document.getElementById('tvst-css')) {
		const st = document.createElement('style'); st.id = 'tvst-css';
		st.textContent = `
.tvst-add{display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end}
.tvst-add label{display:grid;gap:5px;font-weight:600;min-width:0}
.tvst-add input[type=text]{height:42px;padding:0 12px;border:1px solid #E2DACB;border-radius:10px;font:inherit;direction:ltr;text-align:left;width:100%;max-width:none}
.tvst-r{display:flex;gap:10px 14px;align-items:center;flex-wrap:wrap;padding:12px 0;border-bottom:1px solid var(--line,#ECE4D3)}
.tvst-r:last-child{border:0}
.tvst-n{flex:1;min-width:220px}
.tvst-n b{display:block;font-size:15px}
.tvst-n small{display:block;color:#7A7363;font-size:12.5px;margin-top:2px}
.tvst-n small.ok{color:#1F6B45}.tvst-n small.bad{color:#B3261E}
.tvst-b{display:flex;gap:8px;flex-wrap:wrap}
@media(max-width:782px){.tvst-add{grid-template-columns:minmax(0,1fr)}.tvst-b{width:100%}.tvst-b .tve-btn:not(.icon){flex:1}}`;
		document.head.appendChild(st);
	}
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-affiliate"></i> مواقع المشايخ</h1></div>
	<p class="hint">للشيخ الذي له موقع بقالبنا: ما تنشره له هنا يُضاف إلى موقعه وحده، وترى أنت جديد موقعه فتختار منه. تُشغَّل الإضافة التلقائية من لوحة تحكم موقع الشيخ: «المشاركة مع موقع التوحيد».</p>
	<section class="tve-card"><h2><i class="ti ti-plus"></i>ربط موقع</h2><div class="tve-body"><form class="tvst-add" id="stForm">
		<label>الشيخ<div id="stSk"></div></label>
		<label>عنوان موقعه<input type="text" id="stUrl" placeholder="example.com" required inputmode="url" autocomplete="off"></label>
		<button class="tve-btn pri" id="stAdd"><i class="ti ti-link"></i>ربط</button></form></div></section>
	<section class="tve-card" id="stCard"><h2><i class="ti ti-world"></i>المواقع المرتبطة</h2><div class="tve-body" id="stList"></div></section>
	<section class="tve-card" id="stNew" hidden><h2><i class="ti ti-git-compare"></i><span id="stNewH"></span></h2><div class="tve-body"><div id="stOut"></div></div></section>`;

	const sk = TawhedCombo.create($('#stSk'), { placeholder: 'اختر الشيخ', items: [{ value: '0', label: 'اختر الشيخ' }].concat(D.sheikhs.map(A.sheikhItem)), value: '0' });
	let list = null;

	function status(s) {
		const i = s.info;
		if (s.err) return `<small class="bad">${esc(s.err)}</small>`;
		if (!i) return '';
		if (!i.sheikh) return '<small class="bad">لم يُحفظ اسم الشيخ في موقعه بعد: افتح هناك «واجهة الموقع ← هوية الموقع» واضغط «حفظ»، ثم زر التحديث هنا.</small>';
		if (!i.match) return `<small class="bad">الاسم هناك «${esc(i.sheikh)}»: اكتبه في الموقعين كتابة واحدة.</small>`;
		return i.on ? `<small class="ok">الإضافة التلقائية تعمل${i.last ? '، وآخر فحص منه ' + esc(i.last) : ''}</small>${i.waiting ? `<small>${M.items(i.waiting)} تنتظر قرارًا هناك</small>` : ''}`
			: '<small>الإضافة التلقائية متوقفة في موقعه</small>';
	}
	function paint() {
		$('#stCard').hidden = !sites.length;
		const dis = busy ? ' disabled' : '';
		$('#stList').innerHTML = sites.map(s => `<div class="tvst-r" data-id="${s.id}"><div class="tvst-n"><b>${esc(s.name)}</b><a href="${esc(s.url)}" target="_blank" rel="noopener" dir="ltr">${esc(s.url.replace(/^https?:\/\//, '').replace(/\/$/, ''))}</a>${status(s)}${s.ok ? `<small>آخر اتصال: ${esc(s.ok)}</small>` : ''}</div>
			<div class="tvst-b"><button type="button" class="tve-btn pri" data-do="new"${dis}><i class="ti ti-list-search"></i>جديد الشيخ</button><button type="button" class="tve-btn icon" data-do="check" title="تحديث الحالة" aria-label="تحديث الحالة"${dis}><i class="ti ti-refresh"></i></button><button type="button" class="tve-btn icon tve-del" data-do="rm" title="إلغاء الربط" aria-label="إلغاء الربط"${dis}><i class="ti ti-unlink"></i></button></div></div>`).join('');
	}
	paint();
	async function call(data, said) {
		if (busy) return;
		busy = true; $('#stAdd').disabled = true; paint();
		let ok = false;
		try { sites = (await api({ path: '/tawhed/v1/sync-sites', method: 'POST', data })).sites; ok = true; if (said) M.toast(said); }
		catch (e) { M.toast(e.message || 'تعذّر', true); }
		busy = false; $('#stAdd').disabled = false; paint();
		return ok;
	}
	$('#stForm').addEventListener('submit', async e => {
		e.preventDefault();
		if (!+sk.value) return M.toast('اختر الشيخ', true);
		if (await call({ do: 'add', sheikh: +sk.value, url: $('#stUrl').value.trim() }, 'رُبط الموقع')) $('#stUrl').value = '';
	});
	root.addEventListener('click', async e => {
		const b = e.target.closest('.tvst-b [data-do]'); if (!b || busy || (list && list.busy())) return;
		const s = sites.find(x => x.id === +b.closest('[data-id]').dataset.id), what = b.dataset.do;
		if (what === 'check') return call({ do: 'check', sheikh: s.id }, '');
		if (what === 'rm') {
			if (await M.confirmBox({ title: `إلغاء ربط موقع ${s.name}؟`, html: '<p>لا يُحذف شيء من الموقعين. ولإيقاف الإضافة تمامًا أوقفها من لوحة تحكم موقعه أيضًا.</p>', ok: 'إلغاء الربط', danger: true })) { if (await call({ do: 'rm', sheikh: s.id }, 'أُلغي الربط')) $('#stNew').hidden = true; }
			return;
		}
		$('#stNew').hidden = false; $('#stNewH').textContent = `في موقع ${s.name}`;
		$('#stOut').replaceWith(Object.assign(document.createElement('div'), { id: 'stOut' })); // a list of its own for each site
		list = window.TawhedMirrorList($('#stOut'), { there: 'موقع الشيخ', sections: D.sections });
		$('#stNew').scrollIntoView({ behavior: 'smooth', block: 'start' });
		list.scan({ sheikh: s.id });
	});
})();
