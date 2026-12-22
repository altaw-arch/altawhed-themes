/* «أرقام العرض»: numbers of the public pages (inc/numbers.php), each with the site's former number as default.
   Saved by POST tawhed/v1/numbers. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const vals = Object.assign({}, D.values);
	const groups = {}, isBox = f => f[2] === 0 && f[3] === 1; // a yes/no
	const show = (k, el) => { if (el) isBox(D.fields[k]) ? el.checked = !!+vals[k] : el.value = vals[k]; };
	Object.entries(D.fields).forEach(([k, f]) => { (groups[f[4]] = groups[f[4]] || []).push([k, f]); });
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-adjustments-horizontal"></i> أرقام العرض</h1>
		<div class="acts"><button class="tve-btn" id="nmReset"><i class="ti ti-restore"></i>الأرقام المعتادة</button><button class="tve-btn pri" id="nmSave"><i class="ti ti-device-floppy"></i>حفظ</button></div></div>
	<p class="hint"><i class="ti ti-info-circle"></i> كل رقم يبدأ بما كان الموقع يستعمله. «دفعة» هي ما يظهر في الصفحة قبل زر «عرض المزيد».</p>
	${Object.entries(groups).map(([g, list]) => `<section class="tve-card"><h2>${esc(g)}</h2><div class="tve-body">
		${list.map(([k, f]) => isBox(f) ? `<label style="display:flex;align-items:center;gap:8px"><input type="checkbox" data-k="${k}"${+vals[k] ? ' checked' : ''}>${esc(f[0])}</label>` : `<label class="f">${esc(f[0])} <small class="hint">(من ${f[2]} إلى ${f[3]}، المعتاد ${f[1]})</small>
			<input type="number" data-k="${k}" min="${f[2]}" max="${f[3]}" step="1" value="${vals[k]}" style="max-width:140px"></label>`).join('')}
	</div></section>`).join('')}`;
	root.addEventListener('input', e => { const k = e.target.dataset.k; if (k) vals[k] = isBox(D.fields[k]) ? +e.target.checked : parseInt(e.target.value, 10) || D.fields[k][1]; });
	root.querySelector('#nmReset').onclick = () => { Object.entries(D.fields).forEach(([k, f]) => { vals[k] = f[1]; show(k, root.querySelector(`[data-k="${k}"]`)); }); };
	root.querySelector('#nmSave').onclick = async e => {
		const b = e.currentTarget; b.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/numbers', method: 'POST', data: { values: vals } });
			Object.entries(r.values).forEach(([k, v]) => { vals[k] = v; show(k, root.querySelector(`[data-k="${k}"]`)); });
			M.toast('حُفظت الأرقام');
		} catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); }
		finally { b.disabled = false; }
	};
})();
