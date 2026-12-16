/* «خيارات الموقع»: the theme's options in the dashboard (inc/admin/site-options.php): the logo, the welcome, the
   install button, sharing, and the Google Drive API key with a button that tries it. One «حفظ» saves them all. */
(function () {
	const D = window.BARAEM_M, A = window.BaraemAdmin, M = window.BaraemManage, root = document.getElementById('baraem-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	const $ = s => root.querySelector(s);
	const st = { values: Object.assign({}, D.values), installOn: D.installOn, logo: D.logo, share: D.share, key: D.driveKey, ep: (D.epThumbs && D.epThumbs.folder) || '' };
	let dirty = false;

	const field = (k, [label, type, hint]) => `<label class="f">${esc(label)}${type === 'textarea'
		? `<textarea rows="2" data-k="${k}">${esc(st.values[k])}</textarea>`
		: type === 'number' ? `<input type="number" data-k="${k}" min="${D.text[k][3]}" max="${D.text[k][4]}" step="1" value="${esc(st.values[k])}" style="max-width:140px">`
		: type === 'color' ? `<input type="color" data-k="${k}" value="${esc(st.values[k] || '#000000')}">`
		: `<input type="text" data-k="${k}" value="${esc(st.values[k])}">`}${hint ? `<small class="hint">${esc(hint)}</small>` : ''}</label>`;
	const pic = (k, title, note) => `<div class="f"><span>${esc(title)}</span>
		<div class="tvo-pic"><span class="tvo-th" data-th="${k}"></span>
		<div class="tve-row"><button type="button" class="tve-btn" data-pick="${k}"><i class="ti ti-photo"></i>اختيار صورة</button><button type="button" class="tve-btn" data-clear="${k}"><i class="ti ti-x"></i>إزالة</button></div></div>
		<small class="hint">${esc(note)}</small></div>`;

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-adjustments"></i> خيارات الموقع</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.home)}" target="_blank"><i class="ti ti-external-link"></i>عرض الموقع</a><button type="button" class="tve-btn pri" id="opSave"><i class="ti ti-device-floppy"></i>حفظ</button></div></div>
	<div id="tveNotice">${D.pretty ? '' : `<div class="tve-notice bad"><i class="ti ti-link"></i><div><b>روابط الموقع ما زالت بأسماء الحلقات</b> (مثل <code dir="ltr">?baraem_video=…</code>). لتصير أرقامًا ثابتة مثل <code dir="ltr">/vid/123/</code>: افتح <a href="${esc(D.linksUrl)}">الإعدادات ← الروابط الدائمة</a> واختر «اسم المقالة» ثم احفظ. الروابط القديمة كلها تبقى تعمل وتتحول إلى الجديدة.</div></div>`}</div>
	<div class="tvo-grid">
		<section class="tve-card"><h2><i class="ti ti-photo"></i> الشعار والمشاركة</h2><div class="tve-body">
			${pic('logo', 'شعار الموقع', 'في رأس الصفحات وأسفلها. بلا صورة: شعار القالب.')}
			${pic('share', 'صورة المشاركة (1200×630)', 'تظهر عند مشاركة الرئيسية أو أي صفحة بلا صورة. بلا صورة: صورة القالب.')}
			${field('baraem_share_text', D.text.baraem_share_text)}
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-home"></i> الصفحة الرئيسية</h2><div class="tve-body">
			${field('baraem_hero_title', D.text.baraem_hero_title)}
			${field('baraem_hero_text', D.text.baraem_hero_text)}
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-download"></i> تثبيت التطبيق</h2><div class="tve-body">
			<label class="tve-toggle"><input type="checkbox" id="opInstall" ${st.installOn ? 'checked' : ''}> إظهار زر «ثبّت التطبيق» للزوار</label>
			${field('baraem_install_title', D.text.baraem_install_title)}
			${field('baraem_install_text', D.text.baraem_install_text)}
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-device-mobile"></i> التطبيق والحقوق</h2><div class="tve-body">
			${['baraem_app_short', 'baraem_app_color', 'baraem_app_bg', 'baraem_copy'].map(k => field(k, D.text[k])).join('')}
			<small class="hint">أيقونة التطبيق هي «أيقونة الموقع» في ووردبريس إن اخترتها، وإلا أيقونة القالب.</small>
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-adjustments-horizontal"></i> أرقام العرض</h2><div class="tve-body">
			${Object.keys(D.text).filter(k => D.text[k][1] === 'number').map(k => field(k, D.text[k])).join('')}
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-typography"></i> عناوين الصفحات</h2><div class="tve-body">
			<small class="hint">أي حقل يُترك فارغًا يعود إلى العنوان المعتاد.</small>
			${['baraem_home_heading', 'baraem_title_video', 'baraem_title_audio', 'baraem_title_recitation', 'baraem_404_title', 'baraem_404_text'].map(k => field(k, D.text[k])).join('')}
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-brand-google-drive"></i> Google Drive</h2><div class="tve-body">
			<p class="hint">بهذا المفتاح تُشغَّل حلقات Google Drive (${D.driveItems} مادة) في مشغّل الموقع بدل مشغّل Drive. بلا مفتاح: مشغّل Drive كما كان.</p>
			<label class="f">مفتاح Google Drive API<input type="text" dir="ltr" id="opKey" value="${esc(st.key)}" autocomplete="off" spellcheck="false" placeholder="AIza…"></label>
			<div class="tve-row"><button type="button" class="tve-btn" id="opTest"><i class="ti ti-plug-connected"></i>تجربة المفتاح</button><span id="opTestOut" class="tvo-test"></span></div>
			<details class="tvo-how"><summary>كيف أنشئ المفتاح؟</summary><ol>
				<li>افتح <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener">Google Drive API</a> في Google Cloud واضغط <b>Enable</b> (أنشئ مشروعًا إن طُلب).</li>
				<li>من <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Credentials</a>: <b>Create credentials ← API key</b>.</li>
				<li>في «API restrictions» اختر <b>Google Drive API</b> وحدها.</li>
				<li>في «Application restrictions» اختر <b>Websites</b> وأضف <code dir="ltr">${esc(new URL(D.home).host)}/*</code></li>
				<li>الصق المفتاح هنا، واضغط «تجربة المفتاح» ثم «حفظ».</li>
			</ol></details>
		</div></section>
		<section class="tve-card"><h2><i class="ti ti-photo-video"></i> مجلد صور الحلقات</h2><div class="tve-body">
			<p class="hint">مجلد في Google Drive فيه صورة لكل حلقة، اسمها <b>معرّف فيديو الحلقة.jpg</b> (تصنعها أداة الصور من منتصف الحلقة). تحل محل صورة Drive التلقائية في كل مكان، ولا تمس صورة اخترتها بنفسك. اجعل المجلد «أي شخص لديه الرابط – مشاهد».</p>
			<label class="f">رابط المجلد<input type="text" dir="ltr" id="opEp" value="${esc(st.ep)}" autocomplete="off" spellcheck="false" placeholder="https://drive.google.com/drive/folders/…"></label>
			<div class="tve-row"><button type="button" class="tve-btn" id="opEpRefresh"><i class="ti ti-refresh"></i>تحديث الآن</button><span id="opEpOut" class="tvo-test"></span></div>
			<small class="hint">يُقرأ المجلد تلقائيًا كل ساعة، فالصور الجديدة تظهر وحدها. فارغ = صور Drive التلقائية كما كانت.</small>
		</div></section>
	</div>`;

	const paintPic = k => {
		const el = $(`[data-th="${k}"]`), v = st[k], url = v.url || (k === 'logo' ? D.logoFile : '');
		el.style.backgroundImage = url ? `url('${url.replace(/'/g, '%27')}')` : '';
		el.classList.toggle('empty', !url);
		$(`[data-clear="${k}"]`).hidden = !v.id;
	};
	['logo', 'share'].forEach(paintPic);
	const paintEp = s => {
		const out = $('#opEpOut');
		if (!s) { out.className = 'tvo-test'; out.textContent = ''; return; }
		if (s.error) { out.className = 'tvo-test bad'; out.innerHTML = `<i class="ti ti-alert-circle"></i>${esc(s.error)}`; return; }
		if (!s.folder) { out.className = 'tvo-test'; out.textContent = ''; return; }
		const when = s.time ? new Date(s.time * 1000).toLocaleString('ar') : '';
		out.className = 'tvo-test ' + (s.count ? 'ok' : 'bad');
		out.innerHTML = `<i class="ti ${s.count ? 'ti-circle-check' : 'ti-alert-circle'}"></i>${s.count ? esc(s.count + ' صورة في المجلد') : 'لا صور بأسماء معرّفات الفيديو في المجلد بعد'}${when ? ' — ' + esc(when) : ''}`;
	};
	paintEp(D.epThumbs);
	const touch = () => { dirty = true; $('#opSave').classList.add('tvo-dirty'); };

	root.addEventListener('input', e => {
		const k = e.target.dataset.k;
		if (k) { st.values[k] = e.target.value; touch(); }
		if (e.target.id === 'opKey') { st.key = e.target.value.trim(); $('#opTestOut').textContent = ''; touch(); }
		if (e.target.id === 'opEp') { st.ep = e.target.value.trim(); touch(); }
	});
	$('#opInstall').addEventListener('change', e => { st.installOn = e.target.checked; touch(); });
	root.addEventListener('click', e => {
		const p = e.target.closest('[data-pick]'), c = e.target.closest('[data-clear]');
		if (p) {
			const k = p.dataset.pick;
			pickMedia({ title: k === 'logo' ? 'شعار الموقع' : 'صورة المشاركة', library: { type: 'image' } }, a => {
				st[k] = { id: a.id, url: (a.sizes && (a.sizes.medium || a.sizes.large) || a).url || a.url }; paintPic(k); touch();
			});
		}
		if (c) { const k = c.dataset.clear; st[k] = { id: 0, url: '' }; paintPic(k); touch(); }
	});

	$('#opTest').addEventListener('click', async () => {
		const out = $('#opTestOut'), b = $('#opTest');
		b.disabled = true; out.className = 'tvo-test'; out.textContent = 'جارٍ التجربة على حلقة من الموقع…';
		try {
			const r = await api({ path: '/baraem/v1/drive-test', method: 'POST', data: { key: st.key } });
			out.className = 'tvo-test ' + (r.ok ? 'ok' : 'bad');
			out.innerHTML = `<i class="ti ${r.ok ? 'ti-circle-check' : 'ti-alert-circle'}"></i>${esc(r.message)}`;
		} catch (err) {
			out.className = 'tvo-test bad'; out.textContent = 'تعذّرت التجربة: ' + (err.message || '');
		}
		b.disabled = false;
	});

	$('#opEpRefresh').addEventListener('click', async () => {
		const b = $('#opEpRefresh'), out = $('#opEpOut');
		if (dirty) { M.toast('احفظ أولًا ثم اضغط «تحديث الآن»', true); return; }
		b.disabled = true; out.className = 'tvo-test'; out.textContent = 'جارٍ قراءة المجلد…';
		try { paintEp(await api({ path: '/baraem/v1/ep-thumbs-refresh', method: 'POST' })); }
		catch (err) { paintEp({ error: err.message || 'تعذّر التحديث' }); }
		b.disabled = false;
	});

	$('#opSave').addEventListener('click', async () => {
		const b = $('#opSave');
		b.disabled = true;
		try {
			const r = await api({ path: '/baraem/v1/options', method: 'POST', data: { values: Object.assign({}, st.values, {
				baraem_install_on: st.installOn, custom_logo: st.logo.id, baraem_share_image: st.share.id, baraem_drive_key: st.key,
				baraem_ep_thumbs_folder: st.ep,
			}) } });
			if (r && r.epThumbs) paintEp(r.epThumbs);
			dirty = false; b.classList.remove('tvo-dirty');
			M.toast('حُفظت الخيارات');
		} catch (err) {
			M.toast('تعذّر الحفظ: ' + (err.message || ''), true);
		}
		b.disabled = false;
	});
	window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
