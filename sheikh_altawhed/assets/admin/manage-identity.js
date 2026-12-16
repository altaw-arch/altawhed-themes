/* «هوية الموقع» (sheikh_altawhed): the site's name, the line under it, its description and logo; the sheikh (name,
   title, «رحمه الله», photo); the colours (a ready palette or three of one's own, and the page background), with a live
   preview of the header and a card. The first time (D.firstRun) it is the welcome wizard: one page, saved once.
   Saved by POST tawhed/v1/identity (inc/identity.php). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const st = {
		name: D.identity.name || '', sub: D.identity.sub || '', desc: D.identity.desc || '', logo_id: D.identity.logo_id || 0, logo: D.identity.logo || '', logo_size: D.identity.logo_size || 'm', logo_plate: !!D.identity.logo_plate, logo_named: D.identity.logo_named !== false, icon_id: D.identity.icon_id || 0, icon: D.identity.icon || '', copy: D.identity.copy || '', about_label: D.identity.about_label || '', msh_label: D.identity.msh_label || '',
		sheikh: Object.assign({ name: '', kind: 'sheikh', late: false, photo: '' }, D.sheikh),
		palette: Object.assign({ key: '', main: '', second: '', gold: '', bg: 'cream' }, D.palette),
	};
	if (!st.palette.key) st.palette.key = 'green';
	let dirty = D.firstRun;

	// ---- colours: the same arithmetic as inc/palette.php, for the preview only (the server keeps the truth).
	const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
	const hex = a => '#' + a.map(v => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
	const mix = (a, b, t) => hex(rgb(a).map((v, i) => v + (rgb(b)[i] - v) * t));
	const lum = h => { const c = rgb(h).map(v => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]; };
	const contrast = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
	const okHex = v => /^#[0-9a-f]{6}$/i.test(v || '');
	function colours() {
		const p = st.palette, ready = D.palettes.find(x => x.key === p.key);
		const main = ready ? ready.main : okHex(p.main) ? p.main : '#1D6B3C', second = ready ? ready.second : okHex(p.second) ? p.second : '#7A4B1F', gold = ready ? ready.gold : okHex(p.gold) ? p.gold : '#C9A24A';
		const bgc = (D.backgrounds.find(b => b.key === p.bg) || {}).color || mix(main, '#FFFFFF', .955);
		const own = p.key === 'burgundy';
		return { main, second, gold, bg: bgc, hdrA: own ? '#6D0404' : mix(main, '#000000', .15), hdrB: own ? '#004900' : mix(second, '#000000', .35),
			ftA: own ? '#8B0000' : main, ftB: own ? '#007F29' : second, line: mix(bgc, '#7A6A4A', .14) };
	}

	const kinds = [['sheikh', 'الشيخ/'], ['dr', 'د/'], ['none', 'بلا لقب']];
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-id-badge-2"></i> هوية الموقع</h1>
		<div class="acts"><a class="tve-btn" id="idPreview" target="_blank" rel="noopener"><i class="ti ti-eye"></i>معاينة على الموقع</a>
		<button class="tve-btn pri" id="idSave"><i class="ti ti-device-floppy"></i>${D.firstRun ? 'حفظ وابدأ' : 'حفظ'}</button></div></div>
	${D.firstRun ? `<div class="tid-welcome"><i class="ti ti-sparkles"></i><div><b>أهلًا بك في قالب موقع الشيخ.</b>
		<p>اكتب اسم الموقع واسم الشيخ، واختر الألوان، ثم «حفظ وابدأ». يمكن تغيير كل شيء هنا لاحقًا من «إعدادات الموقع ← هوية الموقع».</p></div></div>` : ''}
	<div id="tveNotice"></div>
	<div class="tid-grid">
		<div class="tid-col">
			<section class="tve-card tid-logo"><h2><i class="ti ti-photo-star"></i>شعار الموقع في الرأس</h2><div class="tve-body">
				<div class="tid-pick" id="idLogoBox"></div>
				<p class="hint">صورة الشعار كاملة، بالاسم إن كان فيها: PNG بخلفية شفافة، بعرض 600 بكسل أو أكثر. يظهر أعلى كل صفحة، وفي قائمة لوحة التحكم. إن لم يكن اسم الموقع في الصورة يُكتب بجانبها. ما دام لا شعار: علامة موقع التوحيد وبجانبها اسم الموقع والسطر تحته.</p>
				<div class="f" id="idLogoOpts"><span>حجمه</span><div class="tvm-seg" id="idLogoSize" role="radiogroup">
					<label><input type="radio" name="idLogoSize" value="s"> صغير</label><label><input type="radio" name="idLogoSize" value="m"> متوسط</label><label><input type="radio" name="idLogoSize" value="l"> كبير</label></div>
					<label class="tve-toggle"><input type="checkbox" id="idLogoNamed"> الشعار يتضمن اسم الموقع (فلا يُكتب الاسم بجانبه)</label>
					<label class="tve-toggle"><input type="checkbox" id="idLogoPlate"> لوحة بيضاء خلف الشعار (لشعار بألوان داكنة)</label></div>
				<div class="tid-logoprev" id="idLogoPrev"></div>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-world"></i>الموقع</h2><div class="tve-body">
				<label class="f">اسم الموقع <b class="req">*</b><input type="text" id="idName" maxlength="80" placeholder="الملتقى العلمي"><span class="err" id="idNameErr"></span></label>
				<label class="f">سطر تحت الاسم<input type="text" id="idSub" maxlength="120" placeholder="موقع فضيلة الشيخ الدكتور …"></label>
				<label class="f">وصف قصير<textarea id="idDesc" rows="2" maxlength="300" placeholder="يظهر عند مشاركة رابط الموقع، وفي التطبيق المثبت"></textarea></label>
				<label class="f">سطر الحقوق في أسفل الصفحة<input type="text" id="idCopy" maxlength="120" placeholder="جميع الحقوق محفوظة لموقع (اسم الموقع)"><span class="hint">فارغ: «جميع الحقوق محفوظة لموقع» واسم الموقع.</span></label>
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
			<section class="tve-card"><h2><i class="ti ti-palette"></i>الألوان</h2><div class="tve-body">
				<div class="tid-pals" id="idPals"></div>
				<div class="tid-custom" id="idCustom" hidden>
					<label class="f">الأساسي<input type="color" id="idMain"></label>
					<label class="f">الثانوي<input type="color" id="idSecond"></label>
					<label class="f">الذهبي<input type="color" id="idGold"></label>
					<p class="hint">يُغمَّق اللون عند الحفظ إن لزم، حتى يُقرأ النص الأبيض عليه ويُقرأ هو على الخلفية.</p>
				</div>
				<div class="f"><span>خلفية الصفحة</span><div class="tvm-seg" id="idBg" role="radiogroup"></div></div>
				<div class="tid-prev" id="idPrev"></div>
			</div></section>
		</div>
	</div>`;

	// ---- fill
	$('#idName').value = st.name; $('#idSub').value = st.sub; $('#idDesc').value = st.desc; $('#idSk').value = st.sheikh.name;
	$('#idLate').checked = !!st.sheikh.late;
	root.querySelectorAll('input[name="idLogoSize"]').forEach(r => { r.checked = r.value === st.logo_size; r.addEventListener('change', () => { st.logo_size = r.value; touch(); }); });
	$('#idLogoPlate').checked = st.logo_plate;
	$('#idLogoNamed').checked = st.logo_named;
	$('#idLogoNamed').addEventListener('change', e => { st.logo_named = e.target.checked; touch(); });
	$('#idLogoPlate').addEventListener('change', e => { st.logo_plate = e.target.checked; touch(); });
	root.querySelectorAll('input[name="idKind"]').forEach(r => { r.checked = r.value === (st.sheikh.kind || 'sheikh'); });
	$('#idPals').innerHTML = D.palettes.map(p => `<button type="button" class="tid-pal" data-k="${esc(p.key)}" title="${esc(p.name)}">
		<span class="sw"><i style="background:${p.main}"></i><i style="background:${p.second}"></i><i style="background:${p.gold}"></i></span><span>${esc(p.name)}</span></button>`).join('')
		+ `<button type="button" class="tid-pal" data-k="custom"><span class="sw custom"><i class="ti ti-color-picker"></i></span><span>ألوان أخرى</span></button>`;
	$('#idBg').innerHTML = D.backgrounds.map(b => `<label><input type="radio" name="idBg" value="${esc(b.key)}"> ${b.color ? `<i class="tid-dot" style="background:${b.color}"></i>` : ''}${esc(b.name)}</label>`).join('');
	const c0 = colours();
	$('#idMain').value = okHex(st.palette.main) ? st.palette.main : c0.main;
	$('#idSecond').value = okHex(st.palette.second) ? st.palette.second : c0.second;
	$('#idGold').value = okHex(st.palette.gold) ? st.palette.gold : c0.gold;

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
		root.querySelectorAll('.tid-pal').forEach(b => b.classList.toggle('on', b.dataset.k === st.palette.key));
		$('#idCustom').hidden = st.palette.key !== 'custom';
		root.querySelectorAll('input[name="idBg"]').forEach(r => { r.checked = r.value === st.palette.bg; });
		const c = colours();
		const title = { sheikh: 'الشيخ/', dr: 'د/', none: '' }[st.sheikh.kind] || '';
		const skName = (st.sheikh.name || 'اسم الشيخ').trim();
		$('#idSkShow').innerHTML = `يظهر في الموقع: <b>${esc(title)}</b> <b style="color:${c.main}">${esc(skName)}</b>${st.sheikh.late ? ' (رحمه الله)' : ''}`;
		const weak = st.palette.key === 'custom' && (contrast('#FFFFFF', c.main) < 4.5 || contrast(c.main, c.bg) < 4.5);
		$('#idPrev').innerHTML = `<div class="tid-hdr" style="background:linear-gradient(232deg,${c.hdrA},${c.hdrB});border-bottom:3px solid ${c.gold}">
				${st.logo ? `<img src="${esc(st.logo)}" alt="">` : `<span class="nm">${esc(st.name || 'اسم الموقع')}<small style="color:${mix(c.gold, '#FFFFFF', .3)}">${esc(st.sub)}</small></span>`}
				<span class="srch"><i class="ti ti-search" style="background:${c.gold}"></i></span></div>
			<div class="tid-body" style="background:${c.bg}">
				<div class="tid-card" style="border-color:${c.line}"><b style="color:${c.main}">شرح الأصول الثلاثة (3)</b>
				<span class="btns"><i style="background:${c.main}">استماع</i><i style="background:${c.second}">صوتيات</i><i style="background:${c.gold};color:#1C1C1C">تحميل</i></span></div></div>
			<div class="tid-ft" style="background:linear-gradient(230deg,${c.ftA},${c.ftB})">جميع الحقوق محفوظة لـ${esc(st.name || 'اسم الموقع')}</div>
			${weak ? '<p class="hint warn"><i class="ti ti-alert-triangle"></i> اللون الأساسي فاتح: سيُغمَّق قليلًا عند الحفظ ليُقرأ.</p>' : ''}`;
		$('#idLogoOpts').hidden = !st.logo;
		const lh = { s: 44, m: 58, l: 72 }[st.logo_size] || 58, lhm = { s: 36, m: 44, l: 52 }[st.logo_size] || 44;
		const plate = st.logo_plate ? 'background:#fff;padding:6px 12px;border-radius:12px;' : '';
		const nameHTML = `<span class="nm">${esc(st.name || 'اسم الموقع')}<small style="color:${mix(c.gold, '#FFFFFF', .3)}">${esc(st.sub)}</small></span>`;
		const head = (h, w) => `<div class="tid-hb" style="width:${w};background:linear-gradient(232deg,${c.hdrA},${c.hdrB});border-bottom:3px solid ${c.gold}">${st.logo
			? `<img src="${esc(st.logo)}" alt="" style="height:${h}px;${plate}${st.logo_named ? '' : 'max-width:28%;'}">${st.logo_named ? '' : nameHTML}`
			: `<span class="mark"></span>${nameHTML}`}<span class="srch"></span></div>`;
		$('#idLogoPrev').innerHTML = `<small>الحاسوب</small>${head(lh, '100%')}<small>الهاتف</small>${head(lhm, '375px')}`;
		const q = new URLSearchParams({ tawhed_palette: st.palette.key, tawhed_bg: st.palette.bg });
		if (st.palette.key === 'custom') { q.set('tawhed_main', $('#idMain').value); q.set('tawhed_second', $('#idSecond').value); q.set('tawhed_gold', $('#idGold').value); }
		$('#idPreview').href = D.home + '?' + q.toString();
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
	root.querySelectorAll('input[name="idBg"]').forEach(r => r.addEventListener('change', () => { st.palette.bg = r.value; touch(); }));
	$('#idPals').addEventListener('click', e => { const b = e.target.closest('.tid-pal'); if (!b) return; st.palette.key = b.dataset.k; touch(); });
	['#idMain', '#idSecond', '#idGold'].forEach((id, i) => $(id).addEventListener('input', e => { st.palette[['main', 'second', 'gold'][i]] = e.target.value.toUpperCase(); touch(); }));
	addEventListener('beforeunload', e => { if (dirty && !D.firstRun) { e.preventDefault(); e.returnValue = ''; } });

	$('#idSave').addEventListener('click', async () => {
		let ok = true;
		if (!st.name.trim()) { $('#idNameErr').textContent = 'اكتب اسم الموقع'; ok = false; }
		if (!st.sheikh.name.trim()) { $('#idSkErr').textContent = 'اكتب اسم الشيخ'; ok = false; }
		if (!ok) { M.toast('أكمل الحقول المطلوبة', true); return; }
		const pal = Object.assign({}, st.palette);
		if (pal.key === 'custom') { pal.main = $('#idMain').value; pal.second = $('#idSecond').value; pal.gold = $('#idGold').value; }
		const b = $('#idSave'); b.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/identity', method: 'POST', data: { name: st.name.trim(), sub: st.sub.trim(), desc: st.desc.trim(), logo_id: st.logo_id, logo: st.logo, logo_size: st.logo_size, logo_plate: !!st.logo_plate, logo_named: !!st.logo_named, icon_id: st.icon_id, copy: st.copy.trim(), about_label: st.about_label.trim(), msh_label: st.msh_label.trim(),
				sheikh: { name: st.sheikh.name.trim(), kind: st.sheikh.kind, late: !!st.sheikh.late, photo: st.sheikh.photo }, palette: pal } });
			dirty = false;
			if (r.adjusted) { st.palette.main = r.main; st.palette.second = r.second; $('#idMain').value = r.main; $('#idSecond').value = r.second; paint(); }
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
