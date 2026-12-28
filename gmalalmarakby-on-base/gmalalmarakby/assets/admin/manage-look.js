/* «شكل الواجهة»: the words and pictures of the header and the home page (the original theme's Customizer settings).
   Saved by POST tawhed/v1/look (inc/gm/look.php). The site's name, logo and colour: manage-identity.js. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	let st = Object.assign({}, D.look), saved = JSON.stringify(st);
	const isDirty = () => JSON.stringify(st) !== saved;
	const text = (k, label, hint) => `<label class="f">${label}<input type="text" data-k="${k}" maxlength="160">${hint ? `<span class="hint">${hint}</span>` : ''}</label>`;
	const lines = (k, label, hint) => `<label class="f">${label}<textarea data-k="${k}" rows="3" maxlength="600"></textarea>${hint ? `<span class="hint">${hint}</span>` : ''}</label>`;

	root.classList.add('tvm-identity');
	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-layout-navbar"></i> شكل الواجهة</h1><span class="tve-status" id="lkDirty"></span>
		<div class="acts">
			<button class="tve-btn" id="lkReset"><i class="ti ti-restore"></i>القيم الأصلية</button>
			<a class="tve-btn" href="${esc(D.home)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض الموقع</a>
			<button class="tve-btn pri" id="lkSave"><i class="ti ti-device-floppy"></i>حفظ</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	<div class="tid-grid">
		<div class="tid-col">
			<section class="tve-card"><h2><i class="ti ti-signature"></i>الاسم في رأس الصفحة</h2><div class="tve-body">
				${text('brand_pre', 'السطر الأول (صغير)')}
				${text('brand_name', 'السطر الثاني (الاسم)', `فارغان معًا: يظهر اسم الموقع «${esc(D.name)}».`)}
				<label class="tve-toggle wide"><input type="checkbox" data-k="show_name_img">إظهار الاسم صورة مخطوطة بدل النص</label>
				<div class="tid-pick" data-pic="brand_img"></div>
				<p class="hint">السطر تحت الاسم والشعار واللون من <a href="${esc(D.identity)}">هوية الموقع</a>.</p>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-share"></i>صورة المشاركة</h2><div class="tve-body">
				<div class="tid-pick" data-pic="social_img"></div>
				<p class="hint">تظهر مع رابط الموقع في واتساب وغيره حين لا تكون للصفحة صورة. المقاس المناسب 1200×630. بلا اختيار: خلفية الواجهة إن غُيّرت، وإلا صورة القالب.</p>
			</div></section>
		</div>
		<div class="tid-col">
			<section class="tve-card"><h2><i class="ti ti-photo"></i>أعلى الرئيسية</h2><div class="tve-body">
				<div class="tid-pick" data-pic="hero_bg"></div>
				${text('hero_title', 'العنوان الكبير (اختياري)')}
				${lines('hero_text', 'العبارة تحته', 'كل سطر هنا سطر في الموقع.')}
				<label class="tve-toggle wide"><input type="checkbox" data-k="show_stats">إظهار شريط الأعداد تحتها</label>
			</div></section>
			<section class="tve-card"><h2><i class="ti ti-bell"></i>دعوة المتابعة آخر الرئيسية</h2><div class="tve-body">
				${text('cta_title', 'العنوان')}
				${lines('cta_text', 'النص')}
				<p class="hint">تظهر مع أيقونات حسابات الموقع، ولا تظهر حتى يُضاف حساب واحد على الأقل من <a href="${esc(D.contact)}">التواصل والاستشارات</a>.</p>
			</div></section>
		</div>
	</div>`;

	const sizeUrl = a => (a.sizes && ((a.sizes.full || a.sizes.large || {}).url)) || a.url;
	const pics = { brand_img: 'صورة الاسم', hero_bg: 'الخلفية', social_img: 'صورة المشاركة' };
	function paintPics() {
		root.querySelectorAll('[data-pic]').forEach(box => {
			const k = box.dataset.pic, own = st[k];
			box.innerHTML = `<img src="${esc(own || D.images[k])}" alt="" style="background:#f5eedc">
				<button type="button" class="tve-btn" data-pick><i class="ti ti-photo-plus"></i>تغيير ${pics[k]}</button>${own ? '<button type="button" class="tve-btn" data-clear><i class="ti ti-restore"></i>صورة القالب</button>' : ''}`;
			box.querySelector('[data-pick]').onclick = () => pickMedia({ title: pics[k], library: { type: 'image' } }, a => { st[k] = sizeUrl(a); paintPics(); dirty(); });
			const c = box.querySelector('[data-clear]'); if (c) c.onclick = () => { st[k] = ''; paintPics(); dirty(); };
		});
		$('[data-pic=brand_img]').style.display = +st.show_name_img ? '' : 'none';
	}
	function dirty() { const d = isDirty(); $('#lkDirty').textContent = d ? 'تعديلات غير محفوظة' : ''; $('#lkDirty').classList.toggle('tvm-warn', d); }
	function paint() {
		root.querySelectorAll('[data-k]').forEach(el => { if (el.type === 'checkbox') el.checked = !!+st[el.dataset.k]; else el.value = st[el.dataset.k]; });
		paintPics(); dirty();
	}
	root.addEventListener('input', e => {
		const k = e.target.dataset.k; if (!k) return;
		st[k] = e.target.type === 'checkbox' ? +e.target.checked : e.target.value;
		if (k === 'show_name_img') paintPics();
		dirty();
	});
	$('#lkReset').onclick = () => { st = Object.assign({}, D.defaults); paint(); M.toast('راجع القيم ثم احفظ'); };
	$('#lkSave').onclick = async e => {
		const b = e.currentTarget; b.disabled = true;
		try {
			st = Object.assign({}, (await api({ path: '/tawhed/v1/look', method: 'POST', data: st })).look); saved = JSON.stringify(st);
			paint(); $('#tveNotice').innerHTML = ''; M.toast('حُفظ شكل الواجهة');
		} catch (err) { $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر الحفظ: ${esc(err.message || '')}</div>`; }
		b.disabled = false;
	};
	addEventListener('beforeunload', e => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });
	paint();
})();
