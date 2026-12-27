/* «هوية الموقع» (Altawhed_Bilbese): the site's name and line, logo, square icon, rights line, the association's word,
   the installed app's names and colours, and the picture and text of shared links, with a preview of the header.
   An empty field goes back to what the site showed before. Saved by POST tawhed/v1/brand (inc/brand.php). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const B = D.brand, F = D.defaults;
	const st = Object.assign({}, B, { icon_id: D.icon_id || 0, icon: D.icon || '' });
	let dirty = false;

	const txt = (id, label, key, hint = '', max = 120) => `<label class="f">${label}<input type="text" id="${id}" maxlength="${max}" placeholder="${esc(F[key])}">${hint ? `<span class="hint">${hint}</span>` : ''}</label>`;
	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-id-badge-2"></i> هوية الموقع</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.home)}" target="_blank" rel="noopener"><i class="ti ti-eye"></i>فتح الموقع</a>
		<button class="tve-btn pri" id="idSave"><i class="ti ti-device-floppy"></i>حفظ</button></div></div>
	<p class="hint"><i class="ti ti-info-circle"></i> أي حقل يُترك فارغًا يعود إلى ما كان الموقع يعرضه من قبل.</p>
	<div class="tid-grid">
		<div class="tid-col">
			<section class="tve-card tid-logo"><h2><i class="ti ti-photo-star"></i>الشعار في رأس الصفحة</h2><div class="tve-body">
				<div class="tid-pick" id="idLogoBox"></div>
				<p class="hint">PNG بخلفية شفافة. ما دام لا شعار: علامة القطرة المعتادة.</p>
				<label class="tve-toggle" id="idNamedRow"><input type="checkbox" id="idNamed"> الشعار يتضمن اسم الموقع (فلا يُكتب الاسم بجانبه)</label>
				<div class="tid-logoprev" id="idLogoPrev"></div>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-world"></i>الموقع</h2><div class="tve-body">
				${txt('idName', 'اسم الموقع', 'name', '', 80)}
				${txt('idSub', 'السطر تحت الاسم', 'sub', 'يمكن تركه فارغًا ليختفي.', 80)}
				${txt('idCopy', 'سطر الحقوق في أسفل الصفحة', 'copy')}
				${txt('idOrg', 'كلمة الجهة', 'org', 'تظهر في «عن …» وفي «يجيب عنها أحد مشايخ …».', 40)}
				<div class="f"><span>أيقونة الموقع</span><div class="tid-pick" id="idIconBox"></div>
					<p class="hint">صورة مربعة 512×512 أو أكبر: تبويب المتصفح وأيقونة التطبيق المثبت. بدونها: الأيقونات المعتادة.</p></div>
			</div></section>
		</div>
		<div class="tid-col">
			<section class="tve-card"><h2><i class="ti ti-share"></i>مشاركة الروابط</h2><div class="tve-body">
				<label class="f">الوصف<textarea id="idDesc" rows="3" maxlength="300" placeholder="${esc(F.desc)}"></textarea><span class="hint">يظهر عند مشاركة رابط الصفحة الرئيسية، وفي التطبيق المثبت.</span></label>
				<div class="f"><span>صورة المشاركة</span><div class="tid-pick" id="idShareBox"></div>
					<p class="hint">يفضّل 1200×630. بدونها: الصورة المعتادة.</p></div>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-device-mobile"></i>التطبيق المثبت</h2><div class="tve-body">
				${txt('idAppName', 'اسم التطبيق', 'app_name', '', 60)}
				${txt('idAppShort', 'الاسم القصير تحت الأيقونة', 'app_short', 'يفضّل ألا يزيد على 12 حرفًا.', 30)}
				<label class="f">وصف التطبيق<textarea id="idAppDesc" rows="2" maxlength="300" placeholder="${esc(F.app_desc)}"></textarea></label>
				<div class="tid-cols">
					<label class="f">لون شريط الجوال<input type="color" id="idAppColor"></label>
					<label class="f">لون شاشة الفتح<input type="color" id="idAppBg"></label>
				</div>
				<button type="button" class="tve-btn" id="idColorsReset"><i class="ti ti-restore"></i>الألوان المعتادة</button>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-palette"></i>ألوان الموقع</h2><div class="tve-body">
				<div class="tid-cols" style="grid-template-columns:repeat(3,1fr)">
					<label class="f">الأساسي<input type="color" id="idCMain"></label>
					<label class="f">الثانوي<input type="color" id="idCSecond"></label>
					<label class="f">الذهبي<input type="color" id="idCGold"></label>
				</div>
				<p class="hint">الأساسي مكان العنابي، والثانوي مكان الأخضر. رأس الصفحة وأسفلها يتبعانهما. اختر لونين داكنين يُقرأ عليهما النص الأبيض.</p>
				<button type="button" class="tve-btn" id="idSiteColorsReset"><i class="ti ti-restore"></i>ألوان الموقع المعتادة</button>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-sun-moon"></i>الوضع الافتراضي للموقع</h2><div class="tve-body">
				<p class="hint">ما يراه الزائر أول مرة. زر الوضع في أعلى الموقع يبقى لكل زائر ليختار لنفسه، ويُحفظ اختياره في جهازه.</p>
				<div class="tvm-seg" role="radiogroup" aria-label="الوضع الافتراضي للموقع">
					<label><input type="radio" name="idScheme" value="light"> فاتح</label>
					<label><input type="radio" name="idScheme" value="dark"> داكن</label>
					<label><input type="radio" name="idScheme" value="auto"> حسب جهاز الزائر</label>
				</div>
			</div></section>
		</div>
	</div>`;

	let scheme = D.scheme || 'auto', schemeSaved = scheme; // kept with the home's settings (option tawhed_site)
	root.querySelectorAll('[name=idScheme]').forEach(r => { r.checked = r.value === scheme; r.addEventListener('change', () => { scheme = r.value; touch(); }); });
	const fields = { idName: 'name', idSub: 'sub', idCopy: 'copy', idOrg: 'org', idAppName: 'app_name', idAppShort: 'app_short', idDesc: 'desc', idAppDesc: 'app_desc' };
	Object.entries(fields).forEach(([id, k]) => {
		const el = $('#' + id);
		el.value = st[k] === F[k] && k !== 'sub' ? '' : st[k]; // a field still at its default shows empty (its placeholder)
		if (k === 'sub') el.value = st.sub;
		el.addEventListener('input', () => { st[k] = el.value; touch(); });
	});
	$('#idNamed').checked = !!st.logo_named;
	$('#idNamed').addEventListener('change', e => { st.logo_named = e.target.checked; touch(); });
	$('#idAppColor').value = st.app_color; $('#idAppBg').value = st.app_bg;
	$('#idAppColor').addEventListener('input', e => { st.app_color = e.target.value.toUpperCase(); touch(); });
	$('#idAppBg').addEventListener('input', e => { st.app_bg = e.target.value.toUpperCase(); touch(); });
	const cIds = { idCMain: 'c_main', idCSecond: 'c_second', idCGold: 'c_gold' };
	Object.entries(cIds).forEach(([id, k]) => { $('#' + id).value = st[k]; $('#' + id).addEventListener('input', e => { st[k] = e.target.value.toUpperCase(); touch(); }); });
	$('#idSiteColorsReset').onclick = () => { Object.entries(cIds).forEach(([id, k]) => { st[k] = F[k]; $('#' + id).value = F[k]; }); touch(); };
	$('#idColorsReset').onclick = () => { st.app_color = F.app_color; st.app_bg = F.app_bg; $('#idAppColor').value = F.app_color; $('#idAppBg').value = F.app_bg; touch(); };

	function pickBox(box, url, fallback, label, onPick, onClear) {
		box.innerHTML = `<img src="${esc(url || fallback)}" alt="">
			<button type="button" class="tve-btn" data-pick><i class="ti ti-photo-plus"></i>${url ? 'تغيير' : 'اختيار'} ${esc(label)}</button>${url ? '<button type="button" class="tve-btn" data-clear><i class="ti ti-x"></i>المعتاد</button>' : ''}`;
		box.querySelector('[data-pick]').onclick = () => pickMedia({ title: label, library: { type: 'image' } }, onPick);
		const c = box.querySelector('[data-clear]'); if (c) c.onclick = onClear;
	}
	const sizeUrl = a => (a.sizes && ((a.sizes.medium_large || a.sizes.large || a.sizes.medium || {}).url)) || a.url;
	function paintPicks() {
		pickBox($('#idLogoBox'), st.logo, D.mark, 'الشعار', a => { st.logo = sizeUrl(a); st.logo_id = a.id || 0; touch(); paintPicks(); }, () => { st.logo = ''; st.logo_id = 0; touch(); paintPicks(); });
		pickBox($('#idIconBox'), st.icon, D.mark, 'الأيقونة', a => { st.icon = sizeUrl(a); st.icon_id = a.id || 0; touch(); paintPicks(); }, () => { st.icon = ''; st.icon_id = 0; touch(); paintPicks(); });
		pickBox($('#idShareBox'), st.share_img, D.share, 'الصورة', a => { st.share_img = a.url; touch(); paintPicks(); }, () => { st.share_img = ''; touch(); paintPicks(); });
	}
	const mix = (a, b, t) => '#' + [1, 3, 5].map(i => Math.round(parseInt(a.slice(i, i + 2), 16) + (parseInt(b.slice(i, i + 2), 16) - parseInt(a.slice(i, i + 2), 16)) * t).toString(16).padStart(2, '0')).join('');
	const hdr = () => st.c_main === F.c_main && st.c_second === F.c_second ? 'linear-gradient(232deg,#6D0404,#004900)' : `linear-gradient(232deg,${mix(st.c_main, '#000000', .15)},${mix(st.c_second, '#000000', .35)})`;
	function paint() {
		$('#idNamedRow').hidden = !st.logo;
		const name = st.name.trim() || F.name, sub = st.sub.trim();
		const nameHTML = st.logo && st.logo_named ? '' : `<span class="nm">${esc(name)}${sub ? `<small style="color:#E9C96A">${esc(sub)}</small>` : ''}</span>`;
		const head = (h, w) => `<div class="tid-hb" style="width:${w};background:${hdr()};border-bottom:3px solid ${st.c_gold}">${st.logo
			? `<img src="${esc(st.logo)}" alt="" style="height:${h}px">` : '<span class="mark"></span>'}${nameHTML}<span class="srch"></span></div>`;
		$('#idLogoPrev').innerHTML = `<small>الحاسوب</small>${head(54, '100%')}<small>الهاتف</small>${head(40, '375px')}`;
	}
	function touch() { dirty = true; paint(); }
	addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

	$('#idSave').addEventListener('click', async () => {
		const b = $('#idSave'); b.disabled = true;
		const v = k => String(st[k] || '').trim();
		try {
			await api({ path: '/tawhed/v1/brand', method: 'POST', data: {
				name: v('name') || F.name, sub: v('sub'), copy: v('copy'), org: v('org'), app_name: v('app_name'), app_short: v('app_short'), desc: v('desc'), app_desc: v('app_desc'),
				logo: st.logo, logo_id: st.logo_id, logo_named: !!st.logo_named, share_img: st.share_img, app_color: st.app_color, app_bg: st.app_bg, c_main: st.c_main, c_second: st.c_second, c_gold: st.c_gold, icon_id: st.icon_id } });
			if (scheme !== schemeSaved) { await api({ path: '/tawhed/v1/settings/site', method: 'POST', data: { scheme } }); schemeSaved = scheme; }
			dirty = false;
			M.toast('حُفظت هوية الموقع');
		} catch (e) {
			M.toast((e && e.message) || 'تعذّر الحفظ', true);
		} finally { b.disabled = false; }
	});

	paintPicks();
	paint();
})();
