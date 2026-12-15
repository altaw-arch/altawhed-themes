/* «حسابات الملفات» (inc/admin/file-accounts.php): the hosting's existing FTP accounts, opened in «الملفات».
   An account on this hosting is reached directly (its folder only, no password). An account on another server is reached
   over FTP; its password is never saved: «الملفات» asks for it once a session. */
(function () {
	const D = window.BARAEM_M, A = window.BaraemAdmin, M = window.BaraemManage, root = document.getElementById('baraem-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	let list = (D.accounts || []).map(a => Object.assign({}, a));

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-server"></i> إدارة FTP</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.filesUrl)}"><i class="ti ti-folders"></i>فتح «الملفات»</a><button type="button" class="tve-btn pri" id="acAdd"><i class="ti ti-plus"></i>إضافة حساب</button></div></div>
	<div class="tvm-info"><i class="ti ti-shield-check"></i><div>
		<p>أضف حسابات FTP الموجودة في الاستضافة لتفتحها من شاشة «الملفات»: تصفّح، ورفع بأي حجم، ومجلدات جديدة، وإعادة تسمية، ونقل، واستبدال، وحذف إلى سلة.</p>
		<p><b>حساب على استضافة هذا الموقع:</b> يُفتح مباشرة دون كلمة مرور، وتختار مجلده فقط (يجب أن يكون داخل <b dir="ltr">${esc(D.home)}</b>).</p>
		<p><b>حساب على خادم آخر:</b> يُتصل به عبر FTP. <b>كلمة المرور لا تُحفظ أبدًا</b>: تُطلب مرة في كل جلسة، وتبقى في تبويب المتصفح فقط حتى إغلاقه.${D.ftp ? '' : ' <span class="tvm-acc-warn">الاستضافة الحالية لا تدعم FTP من PHP، فاطلب من الاستضافة تفعيل إضافة ftp.</span>'}</p>
	</div></div>
	<div id="tveNotice"></div>
	<div class="tvm-acc" id="acList"></div>`;

	const kindLabel = a => a.kind === 'ftp' ? `FTP · <bdi dir="ltr">${esc(a.user || '')}@${esc(a.host || '')}${a.port && +a.port !== 21 ? ':' + esc(a.port) : ''}</bdi>${a.secure ? ' · مشفّر' : ''}` : `على هذه الاستضافة · <bdi dir="ltr">${esc(a.path || '')}</bdi>`;
	function paint() {
		$('#acList').innerHTML = list.length ? list.map((a, k) => `<article class="tve-card tvm-acc-i">
			<div class="ic"><i class="ti ${a.kind === 'ftp' ? 'ti-world-upload' : 'ti-folder-filled'}"></i></div>
			<div class="tx"><h2>${esc(a.name)}</h2><p class="hint">${kindLabel(a)}</p>${a.url ? `<p class="hint">روابط الملفات تبدأ بـ <bdi dir="ltr">${esc(a.url)}</bdi></p>` : ''}</div>
			<div class="acts"><button type="button" class="tve-btn" data-edit="${k}"><i class="ti ti-pencil"></i>تعديل</button><button type="button" class="tve-btn icon" data-del="${k}" aria-label="حذف الحساب من القائمة" title="إزالة من القائمة"><i class="ti ti-trash"></i></button></div>
		</article>`).join('') : '<div class="tvl-empty">لا حسابات بعد. اضغط «إضافة حساب».</div>';
	}
	async function save() {
		const r = await api({ path: '/baraem/v1/files/accounts', method: 'POST', data: { accounts: list } });
		list = r.accounts; paint();
		M.toast('حُفظت الحسابات');
	}
	function form(idx) {
		const isNew = idx == null; let a = Object.assign({ name: '', kind: 'local', path: '', host: '', port: 21, user: '', secure: true, url: '' }, isNew ? {} : list[idx]);
		const m = M.modal(`<h2>${isNew ? 'إضافة حساب' : 'تعديل الحساب'}</h2>
			<div class="tve-body tvm-acc-form">
				<label class="f">الاسم الظاهر<input type="text" data-k="name" value="${esc(a.name)}" placeholder="مثل: صوتيات الشيخ فلان"></label>
				<div class="tvm-seg" role="radiogroup">
					<label><input type="radio" name="kind" value="local" ${a.kind !== 'ftp' ? 'checked' : ''}> على استضافة هذا الموقع</label>
					<label><input type="radio" name="kind" value="ftp" ${a.kind === 'ftp' ? 'checked' : ''}> على خادم آخر (FTP)</label>
				</div>
				<div data-local>
					<label class="f">مجلد الحساب على الاستضافة<input type="text" dir="ltr" data-k="path" value="${esc(a.path)}" placeholder="${esc(D.home)}/public_html/media/…"></label>
					<p class="hint">المسار الكامل للمجلد الذي يفتحه حساب FTP (تجده في لوحة الاستضافة ← حسابات FTP ← المجلد). يجب أن يكون داخل <bdi dir="ltr">${esc(D.home)}</bdi>.</p>
				</div>
				<div data-ftp>
					<div class="tvm-two"><label class="f">الخادم<input type="text" dir="ltr" data-k="host" value="${esc(a.host)}" placeholder="ftp.example.com"></label><label class="f">المنفذ<input type="number" dir="ltr" data-k="port" value="${esc(a.port)}"></label></div>
					<label class="f">اسم المستخدم<input type="text" dir="ltr" data-k="user" value="${esc(a.user)}" autocomplete="off"></label>
					<label class="tve-toggle"><input type="checkbox" data-k="secure" ${a.secure ? 'checked' : ''}> اتصال مشفّر (FTPS) — يُفضَّل إن كان الخادم يدعمه</label>
					<p class="hint"><i class="ti ti-lock"></i> لا تُكتب كلمة المرور هنا: تُطلب عند فتح الحساب ولا تُحفظ. ويُفتح الحساب على مجلده الذي حُدد له عند إنشائه في الاستضافة.</p>
				</div>
				<label class="f">بداية روابط الملفات على الإنترنت<input type="url" dir="ltr" data-k="url" value="${esc(a.url)}" placeholder="https://example.com/media"></label>
				<p class="hint">يلزم لإنشاء مواد من ملفات الحساب («من مجلد») ولنسخ روابطها: أول رابط ملفاته على الإنترنت، مثل https://www.example.com/media إن كان الملف /a/b.mp3 يُفتح على https://www.example.com/media/a/b.mp3. يُستنتج وحده للمجلدات التي داخل الموقع فقط.</p>
				<label class="f" data-ftp-pass>كلمة المرور للتجربة فقط (لا تُحفظ)<input type="password" dir="ltr" data-test-pass autocomplete="off"></label>
				<div class="tve-row"><button type="button" class="tve-btn" data-test><i class="ti ti-plug-connected"></i>تجربة الاتصال</button><span class="hint" data-res></span></div>
				<p class="err" data-err></p>
			</div>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-ok><i class="ti ti-check"></i>حفظ</button></div>`, { label: 'حساب' });
		const q = m.q;
		const read = () => {
			const v = Object.assign({}, a);
			m.box.querySelectorAll('[data-k]').forEach(i => { v[i.dataset.k] = i.type === 'checkbox' ? i.checked : i.value.trim(); });
			v.kind = m.box.querySelector('input[name="kind"]:checked').value;
			return v;
		};
		const showKind = () => { const k = m.box.querySelector('input[name="kind"]:checked').value; q('[data-local]').hidden = k !== 'local'; q('[data-ftp]').hidden = k !== 'ftp'; q('[data-ftp-pass]').hidden = k !== 'ftp'; };
		m.box.querySelectorAll('input[name="kind"]').forEach(r => r.addEventListener('change', showKind)); showKind();
		const check = v => !v.name ? 'اكتب اسمًا للحساب' : v.kind === 'local' ? (!v.path ? 'اكتب مجلد الحساب' : '') : (!v.host || !v.user ? 'اكتب الخادم واسم المستخدم'
			: /^sftp:\/\//i.test(v.host) || +v.port === 22 || /:22$/.test(v.host) ? 'هذا حساب SFTP (المنفذ 22)، وهو نوع آخر غير مدعوم هنا. استعمل حساب FTP أو FTPS (المنفذ 21) من لوحة الاستضافة.' : '');
		q('[data-test]').addEventListener('click', async () => {
			const v = read(), bad = check(v); q('[data-err]').textContent = bad; if (bad) return;
			let pass = '';
			if (v.kind === 'ftp') { pass = q('[data-test-pass]').value; if (!pass) { q('[data-err]').textContent = 'اكتب كلمة المرور للتجربة'; return; } }
			q('[data-res]').textContent = 'جارٍ الاتصال…';
			try {
				const r = await api({ path: '/baraem/v1/files/accounts/test', method: 'POST', data: { account: v }, headers: pass ? { 'X-Baraem-Ftp-Pass': pass } : {} });
				q('[data-res]').innerHTML = `<i class="ti ti-circle-check" style="color:#2B2A6E"></i> يعمل: ${r.folders} مجلد و${r.files} ملف في المجلد الأول.`;
			} catch (e) { q('[data-res]').innerHTML = `<span class="err">${esc(e.message || 'تعذّر')}</span>`; }
			pass = ''; q('[data-test-pass]').value = '';
		});
		q('[data-ok]').addEventListener('click', async () => {
			const v = read(), bad = check(v); q('[data-err]').textContent = bad; if (bad) return;
			const before = list.slice();
			if (isNew) list.push(v); else list[idx] = v;
			try { await save(); m.close(); } catch (e) { q('[data-err]').textContent = e.message || 'تعذّر الحفظ'; list = before; }
		});
	}
	$('#acAdd').addEventListener('click', () => form(null));
	$('#acList').addEventListener('click', async e => {
		const ed = e.target.closest('[data-edit]'), del = e.target.closest('[data-del]');
		if (ed) form(+ed.dataset.edit);
		if (del) {
			const a = list[+del.dataset.del];
			if (!(await M.confirmBox({ title: `إزالة «${a.name}» من القائمة؟`, ok: 'إزالة', danger: true, html: '<p>يُزال من هذه القائمة فقط. لا يُحذف حساب FTP نفسه ولا أي ملف من ملفاته.</p>' }))) return;
			list.splice(+del.dataset.del, 1);
			try { await save(); } catch (err) { $('#tveNotice').innerHTML = `<div class="tve-notice bad">${esc(err.message || '')}</div>`; }
		}
	});
	paint();
})();
