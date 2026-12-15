/* «نسخ القالب»: the last versions of the theme kept on the server, with download and switch (after a confirmation).
   Download and switch go through admin-post.php (nonce + capability on the server). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { esc, fmtSize } = A;
	const $ = s => root.querySelector(s);
	const fmtDate = t => {
		const d = new Date((t + D.gmtOffset) * 1000);
		const p = n => String(n).padStart(2, '0');
		return `${d.getUTCFullYear()}/${p(d.getUTCMonth() + 1)}/${p(d.getUTCDate())} – ${p(d.getUTCHours())}:${p(d.getUTCMinutes())}`;
	};
	const DONE = { switched: 'تم التبديل إلى النسخة المختارة. المحتوى والإعدادات كما هي.', saved: 'حُفظت نسخة من القالب الحالي.', checked: 'الملف سليم ويحتوي على هذا القالب.' };

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-versions"></i> نسخ القالب</h1><span class="tve-status">النسخة الحالية ${esc(D.current)}</span>
		<div class="acts">${D.uploadPost ? `<button type="button" class="tve-btn" id="vrUp"><i class="ti ti-upload"></i>رفع نسخة جديدة</button>` : ''}</div>
	</div>
	<div id="tveNotice">${D.done && DONE[D.done] ? `<div class="tve-notice ok"><i class="ti ti-circle-check"></i>${DONE[D.done]}</div>` : ''}${D.failed ? `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${esc(D.failed)}</div>` : ''}${D.error ? `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${esc(D.error)}</div>` : ''}</div>
	${D.archived ? '' : `<div class="tvm-savebar"><i class="ti ti-alert-triangle"></i><span>ملفات القالب الحالية تختلف عن كل النسخ المحفوظة.</span>
		<form method="post" action="${esc(D.post)}"><input type="hidden" name="action" value="tawhed_theme_save"><input type="hidden" name="_wpnonce" value="${esc(D.saveNonce)}">
		<button class="tve-btn pri"><i class="ti ti-device-floppy"></i>حفظ نسخة منها الآن</button></form></div>`}
	${D.uploadPost ? `<button type="button" class="tvm-drop" id="vrDrop"><i class="ti ti-file-zip"></i><b>اسحب ملف القالب الجديد (‎.zip‎) وأفلته هنا</b><span>أو اضغط لاختياره من جهازك</span></button>` : ''}
	<div class="tvm-versions" id="vrList"></div>
	${(D.news || []).length ? `<section class="tve-card" style="margin-top:14px"><h2><i class="ti ti-sparkles"></i>ما الجديد</h2>
		<div class="tve-body" style="max-height:50vh;overflow-y:auto;display:block">
		${D.news.map(n => `<div class="tvm-news" style="padding:10px 0;border-bottom:1px solid var(--line)"><b dir="ltr" style="display:inline-block">${esc(n.version)}</b> <small class="hint" style="display:inline">· ${esc(n.date)}${n.version === D.current ? ' · المفعّلة الآن' : ''}</small>
			<ul style="margin:6px 0 0;padding-inline-start:20px">${n.lines.map(l => `<li>${esc(l)}</li>`).join('')}</ul></div>`).join('')}
	</div></section>` : ''}
	<div class="tvm-info"><i class="ti ti-shield-check"></i><div>
		<p>يُحتفظ تلقائيًا بآخر ${D.keep} نسخ، والتبديل يخص ملفات القالب وحدها ولا يمس المحتوى والإعدادات.</p>
	</div></div>
	${D.recover ? `<div class="tvm-info"><i class="ti ti-lifebuoy"></i><div>
		<p><b>إن تعطّل الموقع بعد تحديث</b></p>
		<p>افتح هذا الرابط وأنت مسجّل الدخول، وبدّل إلى نسخة سابقة. يعمل حتى لو كان القالب معطّلًا:</p>
		<p><code dir="ltr" style="user-select:all">${esc(D.recover)}</code></p>
		<p class="hint">احفظه في مكان آمن.</p>
	</div></div>` : ''}`;

	$('#vrList').innerHTML = D.versions.length ? D.versions.map((v, k) => `
		<article class="tve-card tvm-ver${v.active ? ' active' : ''}">
			<div class="tvm-ver-n"><i class="ti ti-${v.active ? 'circle-check-filled' : 'package'}"></i><span>${k === 0 ? 'الأحدث' : ''}</span></div>
			<div class="tvm-ver-b">
				<h2>الإصدار ${esc(v.version)} ${v.active ? '<span class="tvm-badge on">المفعّلة الآن</span>' : ''}</h2>
				<p class="hint">تاريخ الرفع: <b>${fmtDate(v.uploaded)}</b>${v.saved !== v.uploaded ? ` · حُفظت: ${fmtDate(v.saved)}` : ''} · الحجم: ${esc(fmtSize(v.size))}</p>
			</div>
			<div class="tvm-ver-a">
				<a class="tve-btn" href="${esc(v.download)}"><i class="ti ti-download"></i>تنزيل</a>
				${v.active ? '' : `<button type="button" class="tve-btn pri" data-switch="${k}"><i class="ti ti-switch-horizontal"></i>التبديل إلى هذه النسخة</button>`}
			</div>
		</article>`).join('') : '<div class="tvl-empty">لا نسخ محفوظة بعد.</div>';

	$('#vrList').addEventListener('click', async e => {
		const b = e.target.closest('[data-switch]'); if (!b) return;
		const v = D.versions[+b.dataset.switch];
		const ok = await M.confirmBox({ title: `التبديل إلى الإصدار ${v.version}؟`, ok: 'التبديل الآن', icon: 'ti-switch-horizontal',
			html: `<p>تُستبدل ملفات القالب الحالية بملفات الإصدار ${esc(v.version)} (رُفع في ${fmtDate(v.uploaded)}).</p>
				<p>تُحفظ النسخة الحالية قبل التبديل، فيمكنك الرجوع إليها من هذه الصفحة.</p>
				<p class="hint">المحتوى والإعدادات لا تتأثر. قد يحتاج الزوار إلى تحديث الصفحة لرؤية التغيير.</p>` });
		if (!ok) return;
		const f = document.createElement('form');
		f.method = 'post'; f.action = D.post; f.hidden = true;
		f.innerHTML = `<input name="action" value="tawhed_theme_switch"><input name="file" value="${esc(v.file)}"><input name="_wpnonce" value="${esc(v.nonce)}">`;
		document.body.appendChild(f);
		b.disabled = true; b.innerHTML = '<i class="ti ti-loader"></i>جارٍ التبديل…';
		f.submit();
	});
	// «رفع نسخة جديدة»: the device's file browser opens at once; the chosen zip replaces the theme after a confirmation.
	if (D.uploadPost) {
		const f = document.createElement('form');
		f.hidden = true;
		f.innerHTML = '<input type="file" accept=".zip,application/zip">';
		document.body.appendChild(f);
		const input = f.querySelector('input[type=file]');
		const pick = () => { if (busy) return; input.value = ''; input.click(); };
		$('#vrUp').addEventListener('click', pick);
		$('#vrDrop').addEventListener('click', pick);
		input.addEventListener('change', () => { if (input.files[0]) upload(input.files[0]); });
		// Drag and drop (owner's request): the zip can be dropped on the area, or anywhere on the screen, which then
		// lights the area up. Outside the screen nothing happens, and the browser never opens the zip by itself.
		const zone = $('#vrDrop'), hasFiles = e => !!(e.dataTransfer && [...(e.dataTransfer.types || [])].includes('Files'));
		let depth = 0, busy = false;
		const lit = on => zone.classList.toggle('over', on);
		root.addEventListener('dragenter', e => { if (!hasFiles(e) || busy) return; e.preventDefault(); depth++; lit(true); });
		root.addEventListener('dragover', e => { if (!hasFiles(e) || busy) return; e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; });
		root.addEventListener('dragleave', e => { if (!hasFiles(e)) return; if (--depth <= 0) { depth = 0; lit(false); } });
		root.addEventListener('drop', e => {
			if (!hasFiles(e)) return;
			e.preventDefault(); depth = 0; lit(false);
			if (busy) return;
			const files = [...e.dataTransfer.files];
			if (files.length > 1) { $('#tveNotice').innerHTML = '<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>أفلت ملفًا واحدًا فقط: ملف القالب ‎.zip‎</div>'; return; }
			if (files[0]) upload(files[0]);
		});
		// A file dropped beside the screen (the menu, the margins) is not opened by the browser instead of the page.
		['dragover', 'drop'].forEach(t => window.addEventListener(t, e => { if (hasFiles(e) && !root.contains(e.target)) e.preventDefault(); }));
		async function upload(file) {
			if (!/\.zip$/i.test(file.name)) { $('#tveNotice').innerHTML = '<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>اختر ملف القالب بامتداد ‎.zip‎</div>'; return; }
			const ok = await M.confirmBox({ title: 'رفع نسخة جديدة من القالب؟', ok: 'رفع واستبدال', icon: 'ti-upload',
				html: `<p>الملف: <b dir="ltr">${esc(file.name)}</b> (${esc(fmtSize(file.size))}).</p>
					<p>تحل ملفاته محل ملفات القالب الحالية، وتُحفظ النسخة الحالية قبل ذلك، فيمكنك الرجوع إليها من هذه الصفحة.</p>
					<p class="hint">المحتوى والإعدادات لا تتأثر.</p>` });
			if (!ok) { input.value = ''; return; }
			busy = true; zone.classList.add('busy'); zone.querySelector('b').textContent = 'جارٍ رفع ' + file.name + '…';
			// Sent in pieces to the theme's own folder (tawhed/v1/theme-upload): no need for the server's PHP temporary
			// folder, which some hosts have broken («مجلد الملفات المؤقتة خاطئ»). Then the usual switch, as for any version.
			const btn = $('#vrUp'); btn.disabled = true;
			const PIECE = 2 * 1024 * 1024, total = Math.max(1, Math.ceil(file.size / PIECE));
			const id = (Date.now().toString(36) + Math.random().toString(36).slice(2, 10)).replace(/[^a-z0-9]/g, '');
			const fail = msg => { btn.disabled = false; btn.innerHTML = '<i class="ti ti-upload"></i>رفع نسخة جديدة'; input.value = '';
				busy = false; zone.classList.remove('busy'); zone.querySelector('b').textContent = 'اسحب ملف القالب الجديد (‎.zip‎) وأفلته هنا';
				$('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${esc(msg)}</div>`; };
			let res = null;
			for (let i = 0; i < total; i++) {
				btn.innerHTML = `<i class="ti ti-loader"></i>جارٍ الرفع… ${Math.round(i / total * 100)}%`;
				zone.style.setProperty('--p', Math.round(i / total * 100) + '%');
				let tries = 0;
				for (;;) {
					try {
						res = await wp.apiFetch({ path: '/tawhed/v1/theme-upload', method: 'POST', body: file.slice(i * PIECE, Math.min(file.size, (i + 1) * PIECE)),
							headers: { 'Content-Type': 'application/octet-stream', 'X-Tawhed-Upload': id, 'X-Tawhed-Index': String(i), 'X-Tawhed-Total': String(total), 'X-Tawhed-Piece': String(PIECE), 'X-Tawhed-Size': String(file.size) } });
						break;
					} catch (err) {
						// A dropped connection is tried again; a refusal from the server is shown as it is.
						if (err && err.code && err.code !== 'fetch_error') return fail(err.message || 'تعذّر الرفع');
						if (++tries >= 3) return fail('انقطع الاتصال أثناء الرفع. حاول مرة أخرى.');
						await new Promise(r => setTimeout(r, 1500 * tries));
					}
				}
			}
			if (!res || !res.done || !res.file) return fail('لم يكتمل الرفع.');
			btn.innerHTML = '<i class="ti ti-loader"></i>جارٍ التثبيت…';
			const sw = document.createElement('form');
			sw.method = 'post'; sw.action = D.post; sw.hidden = true;
			sw.innerHTML = `<input name="action" value="tawhed_theme_switch"><input name="file" value="${esc(res.file)}"><input name="_wpnonce" value="${esc(res.nonce)}">`;
			document.body.appendChild(sw); sw.submit();
		}
	}
	if (D.done || D.failed) history.replaceState(null, '', location.pathname + '?page=tawhed-versions');
})();
