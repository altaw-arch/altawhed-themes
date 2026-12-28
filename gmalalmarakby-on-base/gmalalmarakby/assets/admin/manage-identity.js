/* «هوية الموقع»: the site's name, the line under it, its description, logo and icon; the sheikh (name, title,
   «رحمه الله», photo); the site's colour. The first time (D.firstRun) it is the welcome wizard: one page, saved once.
   The words and pictures of the header and the home page are in «شكل الواجهة» (manage-look.js).
   Saved by POST tawhed/v1/identity (inc/identity.php). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const st = {
		name: D.identity.name || '', sub: D.identity.sub || '', desc: D.identity.desc || '', logo_id: D.identity.logo_id || 0, logo: D.identity.logo || '', icon_id: D.identity.icon_id || 0, icon: D.identity.icon || '', copy: D.identity.copy || '', about_label: D.identity.about_label || '', msh_label: D.identity.msh_label || '',
		sheikh: Object.assign({ name: '', kind: 'sheikh', late: false, photo: '' }, D.sheikh),
		accent: D.accent,
	};
	let dirty = D.firstRun;

	// ---- colours: the same arithmetic as the parent's inc/palette.php, for the preview only (the server keeps the truth).
	const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
	const lum = h => { const c = rgb(h).map(v => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
	const contrast = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };

	const kinds = [['sheikh', 'الشيخ/'], ['dr', 'د/'], ['none', 'بلا لقب']];
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-id-badge-2"></i> هوية الموقع</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.home)}" target="_blank" rel="noopener"><i class="ti ti-eye"></i>زيارة الموقع</a>
		<button class="tve-btn pri" id="idSave"><i class="ti ti-device-floppy"></i>${D.firstRun ? 'حفظ وابدأ' : 'حفظ'}</button></div></div>
	${D.firstRun ? `<div class="tid-welcome"><i class="ti ti-sparkles"></i><div><b>أهلًا بك في قالب موقع الشيخ.</b>
		<p>راجع اسم الموقع واسم الشيخ ولون الموقع، ثم «حفظ وابدأ». يمكن تغيير كل شيء هنا لاحقًا من «واجهة الموقع ← هوية الموقع».</p></div></div>` : ''}
	<div id="tveNotice"></div>
	<div class="tid-grid">
		<div class="tid-col">
			<section class="tve-card tid-logo"><h2><i class="ti ti-photo-star"></i>شعار الموقع في الرأس</h2><div class="tve-body">
				<div class="tid-pick" id="idLogoBox"></div>
				<p class="hint">يظهر في أعلى كل صفحة بجانب الاسم، وفي قائمة لوحة التحكم. الاسم نفسه وصورته المخطوطة من «شكل الواجهة». بلا شعار: يظهر الاسم وحده.</p>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-world"></i>الموقع</h2><div class="tve-body">
				<label class="f">اسم الموقع <b class="req">*</b><input type="text" id="idName" maxlength="80" placeholder="موقع فضيلة الشيخ …"><span class="err" id="idNameErr"></span></label>
				<label class="f">سطر تحت الاسم<input type="text" id="idSub" maxlength="120"><span class="hint">يظهر تحت الاسم في رأس الصفحة، وفي نتائج البحث. اتركه فارغًا لإخفائه.</span></label>
				<label class="f">وصف قصير<textarea id="idDesc" rows="2" maxlength="300" placeholder="يظهر عند مشاركة رابط الموقع، وفي التطبيق المثبت"></textarea></label>
				<label class="f">سطر الحقوق في أسفل الصفحة<input type="text" id="idCopy" maxlength="120"><span class="hint">فارغ: «${esc(D.copyDefault)}».</span></label>
				<label class="f">اسم صفحة «عن الشيخ»<input type="text" id="idAbout" maxlength="40" placeholder="عن الشيخ"><span class="hint">في القائمة وعنوان الصفحة.</span></label>
				<div class="f"><span>أيقونة الموقع</span><div class="tid-pick" id="idIconBox"></div>
					<p class="hint">صورة مربعة (512×512 أو أكبر): تظهر في تبويب المتصفح وأيقونةً للتطبيق المثبت.</p></div>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-user"></i>الشيخ</h2><div class="tve-body">
				<label class="f">اسم الشيخ <b class="req">*</b><input type="text" id="idSk" maxlength="80" placeholder="محمد عبد العزيز"><span class="err" id="idSkErr"></span></label>
				<div class="f"><span>اللقب</span><div class="tvm-seg" id="idKind" role="radiogroup">${kinds.map(([k, l]) => `<label><input type="radio" name="idKind" value="${k}"> ${l}</label>`).join('')}</div></div>
				<label class="tve-toggle"><input type="checkbox" id="idLate"> (رحمه الله)</label>
				<div class="f"><span>صورة الشيخ</span><div class="tid-pick" id="idPhotoBox"></div></div>
				<p class="hint" id="idSkShow"></p>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-pencil"></i>قسم «بقلم المشرف»</h2><div class="tve-body">
				<label class="tve-toggle"><input type="checkbox" id="idMsh"> إظهار قسم «بقلم المشرف»</label>
				<label class="f">اسم القسم<input type="text" id="idMshLabel" maxlength="40" placeholder="بقلم المشرف"><span class="hint">يُحفظ مع زر «حفظ» أعلى الصفحة.</span></label>
				<p class="hint">قسم لمقالات المشرف على الموقع، غير مقالات الشيخ. يُحفظ فور تغييره، وإيقافه يخفي القسم فقط ولا يحذف مقالاته.</p>
			</div></section>
		</div>
		<div class="tid-col">
			<section class="tve-card"><h2><i class="ti ti-palette"></i>لون الموقع</h2><div class="tve-body">
				<label class="f">اللون الأساسي<input type="color" id="idMain"></label>
				<p class="hint">لون الأزرار والعناوين والروابط والتذييل. يُغمَّق عند الحفظ إن كان فاتحًا، ليُقرأ النص الأبيض عليه.</p>
				<div class="tid-prev" id="idPrev"></div>
			</div></section>
		</div>
	</div>`;

	// ---- fill
	$('#idName').value = st.name; $('#idSub').value = st.sub; $('#idDesc').value = st.desc; $('#idSk').value = st.sheikh.name;
	$('#idLate').checked = !!st.sheikh.late;
	root.querySelectorAll('input[name="idKind"]').forEach(r => { r.checked = r.value === (st.sheikh.kind || 'sheikh'); });
	$('#idMain').value = st.accent.toLowerCase();

	function pickBox(box, url, label, onPick, onClear) {
		box.innerHTML = `${url ? `<img src="${esc(url)}" alt="">` : '<span class="none"><i class="ti ti-photo"></i></span>'}
			<button type="button" class="tve-btn" data-pick><i class="ti ti-photo-plus"></i>${url ? 'تغيير' : 'اختيار'} ${esc(label)}</button>${url ? '<button type="button" class="tve-btn" data-clear><i class="ti ti-x"></i>إزالة</button>' : ''}`;
		box.querySelector('[data-pick]').onclick = () => pickMedia({ title: label, library: { type: 'image' } }, onPick);
		const c = box.querySelector('[data-clear]'); if (c) c.onclick = onClear;
	}
	const sizeUrl = a => (a.sizes && ((a.sizes.medium_large || a.sizes.large || a.sizes.medium || {}).url)) || a.url;
	function paintPicks() {
		pickBox($('#idLogoBox'), st.logo, 'شعار الموقع', a => { st.logo = sizeUrl(a); st.logo_id = a.id || 0; touch(); paintPicks(); }, () => { st.logo = ''; st.logo_id = 0; touch(); paintPicks(); });
		pickBox($('#idIconBox'), st.icon, 'الأيقونة', a => { st.icon = sizeUrl(a); st.icon_id = a.id || 0; touch(); paintPicks(); }, () => { st.icon = ''; st.icon_id = 0; touch(); paintPicks(); });
		pickBox($('#idPhotoBox'), st.sheikh.photo, 'الصورة', a => { st.sheikh.photo = (a.sizes && a.sizes.medium && a.sizes.medium.url) || a.url; touch(); paintPicks(); }, () => { st.sheikh.photo = ''; touch(); paintPicks(); });
	}
	function paint() {
		const title = { sheikh: 'الشيخ/', dr: 'د/', none: '' }[st.sheikh.kind] || '';
		const skName = (st.sheikh.name || 'اسم الشيخ').trim();
		$('#idSkShow').innerHTML = `يظهر في الموقع: <b>${esc(title)}</b> <b style="color:${st.accent}">${esc(skName)}</b>${st.sheikh.late ? ' (رحمه الله)' : ''}`;
		const weak = contrast('#FFFFFF', st.accent) < 4.5 || contrast(st.accent, D.paper) < 4.5;
		$('#idPrev').innerHTML = `<div class="tid-body" style="background:${D.paper}"><div class="tid-card" style="border-color:#ddd0b0;background:#fcf8ec"><b style="color:${st.accent}">شرح الأصول الثلاثة (3)</b>
			<span class="btns"><i style="background:${st.accent}">تحميل الدرس</i></span></div></div>
			<div class="tid-ft" style="background:${st.accent}">${esc(st.name || 'اسم الموقع')}</div>
			${weak ? '<p class="hint warn"><i class="ti ti-alert-triangle"></i> اللون فاتح: سيُغمَّق قليلًا عند الحفظ ليُقرأ.</p>' : ''}`;
	}
	function touch() { dirty = true; paint(); }

	// ---- events
	$('#idName').addEventListener('input', e => { st.name = e.target.value; $('#idNameErr').textContent = ''; touch(); });
	$('#idSub').addEventListener('input', e => { st.sub = e.target.value; touch(); });
	$('#idDesc').addEventListener('input', e => { st.desc = e.target.value; touch(); });
	[['#idCopy', 'copy'], ['#idAbout', 'about_label'], ['#idMshLabel', 'msh_label']].forEach(([id, k]) => { $(id).value = st[k]; $(id).addEventListener('input', e => { st[k] = e.target.value; touch(); }); });
	$('#idSk').addEventListener('input', e => { st.sheikh.name = e.target.value.replace(/^\s*(الشيخ|د)\s*\/\s*/, ''); $('#idSkErr').textContent = ''; touch(); });
	$('#idLate').addEventListener('change', e => { st.sheikh.late = e.target.checked; touch(); });
	root.querySelectorAll('input[name="idKind"]').forEach(r => r.addEventListener('change', () => { st.sheikh.kind = r.value; touch(); }));
	$('#idMain').addEventListener('input', e => { st.accent = e.target.value.toUpperCase(); touch(); });
	addEventListener('beforeunload', e => { if (dirty && !D.firstRun) { e.preventDefault(); e.returnValue = ''; } });

	$('#idSave').addEventListener('click', async () => {
		let ok = true;
		if (!st.name.trim()) { $('#idNameErr').textContent = 'اكتب اسم الموقع'; ok = false; }
		if (!st.sheikh.name.trim()) { $('#idSkErr').textContent = 'اكتب اسم الشيخ'; ok = false; }
		if (!ok) { M.toast('أكمل الحقول المطلوبة', true); return; }
		const b = $('#idSave'); b.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/identity', method: 'POST', data: { name: st.name.trim(), sub: st.sub.trim(), desc: st.desc.trim(), logo_id: st.logo_id, logo: st.logo, icon_id: st.icon_id, copy: st.copy.trim(), about_label: st.about_label.trim(), msh_label: st.msh_label.trim(),
				sheikh: { name: st.sheikh.name.trim(), kind: st.sheikh.kind, late: !!st.sheikh.late, photo: st.sheikh.photo }, accent: st.accent } });
			dirty = false;
			if (r.adjusted) { st.accent = r.accent; $('#idMain').value = r.accent.toLowerCase(); paint(); }
			M.toast(r.adjusted ? 'حُفظت الهوية، وغُمِّق اللون قليلًا ليُقرأ النص عليه' : 'حُفظت هوية الموقع');
			if (D.firstRun) setTimeout(() => { location.href = D.dashboard; }, 900);
		} catch (e) {
			M.toast((e && e.message) || 'تعذّر الحفظ', true);
		} finally { b.disabled = false; }
	});

	$('#idMsh').checked = !!D.msh;
	$('#idMsh').addEventListener('change', async e => {
		const on = e.target.checked; e.target.disabled = true;
		try { await api({ path: '/tawhed/v1/msh', method: 'POST', data: { answer: on ? 'on' : 'off' } }); M.toast(on ? 'ظهر قسم «بقلم المشرف»' : 'أُخفي قسم «بقلم المشرف»'); }
		catch (err) { e.target.checked = !on; M.toast((err && err.message) || 'تعذّر الحفظ', true); }
		finally { e.target.disabled = false; }
	});

	paintPicks();
	paint();
})();
