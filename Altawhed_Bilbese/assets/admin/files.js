/* The site's files, as in an FTP program (inc/admin/upload.php): browse the folders of «media», make a folder, upload
   files or a whole folder (with its sub-folders) into the folder you are in, copy a file's link.
   TawhedFiles.upload(file, folder, { onProgress(sent, total), stopped() }) → { url, id, path }
     a file of any size, in pieces of 4 MB; a broken connection resumes from the last piece (also after a reload).
   TawhedFiles.browser(host, { mode: 'manage' | 'folder' | 'file', accept: ['mp3', …], start: 'path', root: '', startRoot: '' (the accounts stay open to choose), onPick(x) })
     root: "" = the site's «media»; else one of «حسابات الملفات» (inc/admin/file-accounts.php). A remote (FTP) account's
     password is asked once a page opening and kept in the page's memory only (an hour at most), never on the site.
     'manage': the full screen; 'file' (editors): choose a file already on the site, or upload one into the folder
     you are in, which is then chosen; the last folder used is remembered. */
window.TawhedFiles = (function () {
	const A = window.TawhedAdmin;
	const { api, esc } = A;
	const PIECE = 4 * 1024 * 1024;
	const LAST = 'tawhed-files-last';
	const mb = n => n >= 1073741824 ? (n / 1073741824).toFixed(2) + ' ج.ب' : n >= 1048576 ? (n / 1048576).toFixed(1).replace(/\.0$/, '') + ' م.ب' : Math.max(1, Math.round(n / 1024)) + ' ك.ب';
	const ext = n => (n.split('.').pop() || '').toLowerCase();
	const ICON = { mp3: 'ti-music', m4a: 'ti-music', aac: 'ti-music', ogg: 'ti-music', opus: 'ti-music', wav: 'ti-music', mp4: 'ti-movie', webm: 'ti-movie', mov: 'ti-movie', pdf: 'ti-file-type-pdf' };
	const join = (a, b) => [a, b].filter(Boolean).join('/');
	const SPACE = new Map();
	// «المتاح: 3.2 ج.ب من 10 ج.ب»; a server that does not tell: said so.
	const spaceText = s => s && s.free != null
		? `<i class="ti ti-database"></i> المتاح: <b>${mb(s.free)}</b>${s.total ? ' من ' + mb(s.total) : ''}${s.how === 'disk' ? ' <small>(قرص الخادم)</small>' : ''}`
		: '<i class="ti ti-database"></i> المساحة المتاحة: الخادم لا يخبر بها';
	// A remote account's password lives in this page's memory only (owner's request, 10 Dec 2026): asked once when the page
	// is opened, and gone when the page is left, closed or reloaded, or an hour after it was typed. Nothing in the browser's
	// storage (an older version kept it in sessionStorage, which outlived a reload: cleared here).
	const PASS = id => 'tawhed-ftp-' + id, HOUR = 60 * 60 * 1000, PASSES = new Map();
	try { Object.keys(sessionStorage).filter(k => k.startsWith('tawhed-ftp-')).forEach(k => sessionStorage.removeItem(k)); } catch (_) {}
	const passOf = id => { const p = id && PASSES.get(id); if (!p) return ''; if (Date.now() - p.at > HOUR) { PASSES.delete(id); return ''; } return p.v; };
	const hdr = id => (passOf(id) ? { 'X-Tawhed-Ftp-Pass': passOf(id) } : {});
	// A remote account's password: asked in a small window.
	function askPass(name, id, again) {
		return new Promise(res => {
			const box = document.createElement('div');
			box.className = 'tve tve-modal'; box.dir = 'rtl';
			box.innerHTML = `<div class="tve-dialog" role="dialog" aria-modal="true" aria-label="كلمة المرور"><h2><i class="ti ti-lock"></i> كلمة مرور «${esc(name)}»</h2>
				${again ? '<p class="err">كلمة المرور غير صحيحة، أعد كتابتها.</p>' : ''}
				<label class="f">كلمة مرور حساب FTP<input type="password" dir="ltr" autocomplete="off"></label>
				<p class="hint"><i class="ti ti-shield-check"></i> لا تُحفظ على الموقع ولا في المتصفح: تبقى في هذه الصفحة وحدها حتى تغادرها أو تعيد تحميلها، أو تمر ساعة.</p>
				<div class="tve-row end"><button type="button" class="tve-btn" data-x>إلغاء</button><button type="button" class="tve-btn pri" data-ok><i class="ti ti-login"></i>فتح</button></div></div>`;
			document.body.appendChild(box);
			const inp = box.querySelector('input');
			const done = v => { box.remove(); res(v); };
			box.querySelector('[data-x]').onclick = () => done('');
			box.querySelector('[data-ok]').onclick = () => { if (inp.value) { PASSES.set(id, { v: inp.value, at: Date.now() }); done(inp.value); } };
			inp.addEventListener('keydown', e => { if (e.key === 'Enter') box.querySelector('[data-ok]').click(); });
			inp.focus();
		});
	}

	async function upload(file, folder, o = {}) {
		const root = o.root || '', name = o.name || file.name;
		const id = (Array.from(root + '|' + folder + '|' + name + (o.replace ? '|r' : '') + '|' + file.size + file.lastModified).reduce((h, c) => (h * 31 + c.charCodeAt(0)) >>> 0, 7).toString(36) + file.size.toString(36) + 'tawhedupload').slice(0, 24);
		const total = Math.max(1, Math.ceil(file.size / PIECE));
		let i = 0, res = null;
		try { i = (await api({ path: '/tawhed/v1/upload?id=' + id })).received || 0; } catch (_) {}
		// Every piece already there but the file not placed (its folder refused it last time): the last piece again finishes it.
		if (i >= total) i = total - 1;
		const more = Object.assign({ 'X-Tawhed-Root': root, 'X-Tawhed-Replace': o.replace ? '1' : '0', 'X-Tawhed-Sub': encodeURIComponent(o.sub || '') }, hdr(root)); // sub-folders of a folder uploaded whole: given Latin names on the server
		while (i < total) {
			if (o.stopped && o.stopped()) throw new Error('أُوقف الرفع. ارفع الملف نفسه إلى المجلد نفسه ليكمل من حيث توقف.');
			o.onProgress && o.onProgress(Math.min(file.size, i * PIECE), file.size, i > 0);
			let tries = 0;
			for (;;) {
				try {
					res = await api({ path: '/tawhed/v1/upload', method: 'POST', body: file.slice(i * PIECE, (i + 1) * PIECE),
						headers: { 'Content-Type': 'application/octet-stream', 'X-Tawhed-Upload': id, 'X-Tawhed-Index': String(i), 'X-Tawhed-Total': String(total),
							'X-Tawhed-Piece': String(PIECE), 'X-Tawhed-Name': encodeURIComponent(name), 'X-Tawhed-Size': String(file.size), 'X-Tawhed-Folder': encodeURIComponent(folder || ''), ...more } });
					i = res.received;
					break;
				} catch (err) {
					const d = err.data || {};
					if (d.received !== undefined) { i = d.received; res = null; break; } // the server knows better where we are
					if (++tries > 6 || d.status === 400) throw err;
					await new Promise(r => setTimeout(r, 1500 * tries));
				}
			}
		}
		o.onProgress && o.onProgress(file.size, file.size);
		// An account without a public link answers with no url: the file is in its folder all the same.
		if (!res || !res.done) throw new Error('لم يكتمل الرفع');
		return res;
	}

	function browser(host, o = {}) {
		const mode = o.mode || 'manage';
		const LASTROOT = 'tawhed-files-root';
		let root = o.root != null ? o.root : o.startRoot != null ? o.startRoot : (mode === 'manage' ? localStorage.getItem(LASTROOT) || '' : '');
		let path = o.start != null ? o.start : (localStorage.getItem(LAST + (root ? '-' + root : '')) || ''), data = null, q = '', stop = false, busy = false, accounts = [];
		const can = mode === 'manage';
		host.innerHTML = `<div class="tvf">
			<div class="tvf-bar">
				${o.root == null ? '<div class="tvf-accounts" hidden></div>' : ''}
				<nav class="tvf-crumbs" aria-label="المسار"></nav><span class="tvf-space" hidden></span>
				<div class="tvf-acts">
					<label class="tvf-q"><i class="ti ti-search"></i><input type="search" placeholder="ابحث في هذا المجلد"></label>
					<button type="button" class="tve-btn" data-new><i class="ti ti-folder-plus"></i>مجلد جديد</button>
					<button type="button" class="tve-btn" data-up-files><i class="ti ti-upload"></i>${mode === 'file' ? 'رفع ملف إلى هذا المجلد' : 'رفع ملفات'}</button>${mode === 'manage' ? '<button type="button" class="tve-btn" data-up-dir><i class="ti ti-folder-up"></i>رفع مجلد كامل</button><button type="button" class="tve-btn" data-fix-names title="أسماء لاتينية لما اسمه عربي في هذا الحساب، مع حفظ أسمائها العربية"><i class="ti ti-language"></i>تصحيح الأسماء العربية</button>' : ''}
					${mode === 'folder' ? `<button type="button" class="tve-btn pri" data-choose><i class="ti ti-check"></i>${esc(o.chooseLabel || 'الرفع إلى هذا المجلد')}</button>` : ''}
				</div>
				<input type="file" hidden data-replace><input type="file" ${mode === 'file' ? '' : 'multiple'} hidden data-files${o.accept ? ` accept="${o.accept.map(x => '.' + x).join(',')}"` : ''}><input type="file" hidden data-dir webkitdirectory multiple>
			</div>
			<div class="tvf-prog" hidden><div class="tvf-pbar"><span></span></div><small></small><button type="button" class="tve-btn icon" data-stop aria-label="إيقاف"><i class="ti ti-player-stop"></i></button></div>
			<div class="tvf-list" role="list"></div>
		</div>`;
		const $ = s => host.querySelector(s);
		const accName = id => (accounts.find(a => a.id === id) || {}).name || id;
		// A request to the current account; a remote one asks for its password when needed (once a session).
		async function call(req, again) {
			try { return await api(Object.assign({}, req, { headers: Object.assign({}, req.headers || {}, hdr(root)) })); }
			catch (e) {
				if (e.code === 'tawhed_ftp_pass' && root) {
					PASSES.delete(root);
					if (!(await askPass(accName(root), root, again || e.message !== 'كلمة مرور الحساب مطلوبة'))) throw new Error('لم تُكتب كلمة المرور');
					return call(req, true);
				}
				throw e;
			}
		}
		let loadSeq = 0;
		async function load(p) {
			const my = ++loadSeq, r0 = root; // another folder or account opened meanwhile: this answer is dropped
			$('.tvf-list').innerHTML = '<p class="tve-loading">جارٍ التحميل…</p>';
			try { const got = await call({ path: '/tawhed/v1/files?root=' + encodeURIComponent(root) + '&path=' + encodeURIComponent(p) }); if (my !== loadSeq || r0 !== root) return; data = got; path = data.path; localStorage.setItem(LAST + (root ? '-' + root : ''), path); }
			catch (e) { if (my !== loadSeq) return; if (p && e.code !== 'tawhed_ftp_pass') return load(''); $('.tvf-list').innerHTML = `<p class="tvf-empty">${esc(e.message || '')}</p>`; data = null; return; }
			paint();
			showSpace();
		}
		// The room left in the account (inc/admin/file-accounts.php, space()): read once a page opening.
		async function showSpace() {
			const el = $('.tvf-space'), key = root; if (!el) return;
			let s = SPACE.get(key);
			if (!s) { try { s = await call({ path: '/tawhed/v1/files/space?root=' + encodeURIComponent(key) }); SPACE.set(key, s); } catch (_) { return; } }
			if (key !== root) return;
			el.hidden = false; el.innerHTML = spaceText(s);
		}
		async function loadAccounts() {
			const bar = $('.tvf-accounts'); if (!bar) return;
			try { accounts = (await api({ path: '/tawhed/v1/files/accounts' })).accounts || []; } catch (_) { accounts = []; }
			if (root && !accounts.some(a => a.id === root)) { root = ''; path = ''; }
			if (!accounts.length) { bar.hidden = true; return; }
			bar.hidden = false;
			bar.innerHTML = `<span class="lbl">الحساب:</span>` + [{ id: '', name: 'ملفات الموقع', kind: 'site' }].concat(accounts).map(a => `<button type="button" class="tvf-acc${a.id === root ? ' on' : ''}" data-root="${esc(a.id)}"><i class="ti ${a.kind === 'ftp' ? 'ti-world-upload' : a.kind === 'site' ? 'ti-world' : 'ti-folder-filled'}"></i>${esc(a.name)}</button>`).join('');
		}
		const ACTS = file => `<span class="tvf-ops">${file ? '<button type="button" class="tve-btn icon" data-op="replace" title="استبدال بنسخة جديدة" aria-label="استبدال"><i class="ti ti-replace"></i></button>' : ''}<button type="button" class="tve-btn icon" data-op="rename" title="إعادة تسمية" aria-label="إعادة تسمية"><i class="ti ti-pencil"></i></button><button type="button" class="tve-btn icon" data-op="move" title="نقل إلى مجلد آخر" aria-label="نقل"><i class="ti ti-folder-symlink"></i></button><button type="button" class="tve-btn icon" data-op="delete" title="حذف نهائي" aria-label="حذف نهائي"><i class="ti ti-trash"></i></button></span>`;
		function paint() {
			if (!data) return;
			const segs = path ? path.split('/') : [];
			$('.tvf-crumbs').innerHTML = `<button type="button" data-go=""><i class="ti ti-folder"></i><bdi>${esc(data.base)}</bdi></button>` + segs.map((s, k) => `<i class="ti ti-chevron-left"></i><button type="button" data-go="${esc(segs.slice(0, k + 1).join('/'))}"><bdi>${esc(s)}</bdi></button>`).join('');
			const nq = q.toLowerCase();
			const folders = data.folders.filter(f => !nq || f.name.toLowerCase().includes(nq));
			const files = data.files.filter(f => (!nq || f.name.toLowerCase().includes(nq)) && (mode !== 'file' || !o.accept || o.accept.includes(ext(f.name))));
			$('.tvf-list').innerHTML = (path ? `<div class="tvf-row up" role="listitem" data-go="${esc(segs.slice(0, -1).join('/'))}"><i class="ti ti-arrow-back-up"></i><b>رجوع إلى المجلد الأعلى</b></div>` : '')
				+ folders.map(f => `<div class="tvf-row dir" role="listitem" data-go="${esc(join(path, f.name))}" data-name="${esc(f.name)}"><i class="ti ti-folder-filled"></i><b><bdi>${esc(f.name)}</bdi>${f.orig ? `<em class="tvf-orig"><bdi>${esc(f.orig)}</bdi></em>` : ''}</b><small>${f.count < 0 ? 'مجلد' : (f.count >= 1000 ? '+999' : f.count) + ' عنصر'}</small>${can ? ACTS(false) : ''}</div>`).join('')
				+ files.map(f => `<div class="tvf-row file" role="listitem" data-url="${esc(f.url)}" data-name="${esc(f.name)}"${f.orig ? ` data-orig="${esc(f.orig)}"` : ''}><i class="ti ${ICON[ext(f.name)] || 'ti-file'}"></i><b><bdi>${esc(f.name)}</bdi>${f.orig ? `<em class="tvf-orig"><bdi>${esc(f.orig)}</bdi></em>` : ''}</b><small>${mb(f.size)} · ${esc(f.mtime)}</small>
					<span class="tvf-fa">${mode === 'file' && f.url ? '<button type="button" class="tve-btn pri" data-pick>اختيار</button>' : ''}${f.url ? `<button type="button" class="tve-btn icon" data-copy title="نسخ الرابط" aria-label="نسخ الرابط"><i class="ti ti-link"></i></button><a class="tve-btn icon" href="${esc(f.url)}" target="_blank" rel="noopener" title="فتح" aria-label="فتح"><i class="ti ti-external-link"></i></a>` : ''}</span>${can ? ACTS(true) : ''}</div>`).join('')
				|| '<p class="tvf-empty">المجلد فارغ.</p>';
		}
		host.addEventListener('click', async e => {
			const acc = e.target.closest('[data-root]');
			if (acc) { root = acc.dataset.root; localStorage.setItem(LASTROOT, root); path = localStorage.getItem(LAST + (root ? '-' + root : '')) || ''; host.querySelectorAll('.tvf-acc').forEach(b => b.classList.toggle('on', b === acc)); q = ''; $('.tvf-q input').value = ''; return load(path); }
			const opb = e.target.closest('[data-op]');
			if (opb) { e.stopPropagation(); return op(opb.dataset.op, opb.closest('.tvf-row')); }
			const go = e.target.closest('[data-go]');
			if (go && !e.target.closest('.tvf-fa')) { q = ''; $('.tvf-q input').value = ''; return load(go.dataset.go); }
			const row = e.target.closest('.tvf-row.file');
			if (e.target.closest('[data-copy]') && row) { const cb = e.target.closest('[data-copy]'); try { await navigator.clipboard.writeText(row.dataset.url); cb.innerHTML = '<i class="ti ti-check"></i>'; } catch (_) { TawhedAdmin.ask({ title: 'انسخ الرابط', icon: 'ti-copy', ok: 'تم', input: { label: 'المتصفح منع النسخ التلقائي، فانسخه من هنا', value: row.dataset.url, dir: 'ltr' } }); } return; }
			if (e.target.closest('[data-pick]') && row) return o.onPick && o.onPick({ url: row.dataset.url, name: row.dataset.orig || row.dataset.name, folder: path }); // its Arabic name when it has one
			if (e.target.closest('[data-choose]')) return o.onPick && o.onPick({ folder: path, root });
			if (e.target.closest('[data-new]')) {
				const name = await TawhedAdmin.ask({ title: 'مجلد جديد', icon: 'ti-folder-plus', ok: 'إنشاء', input: { label: 'اسم المجلد داخل «' + (path || data.base) + '»' } }); if (!name) return;
				try { const r = await call({ path: '/tawhed/v1/files/folder', method: 'POST', data: { root, path, name } }); return load(r.path); }
				catch (err) { TawhedAdmin.say(err.message || 'تعذّر إنشاء المجلد'); }
			}
			if (e.target.closest('[data-up-files]')) $('[data-files]').click();
			if (e.target.closest('[data-up-dir]')) $('[data-dir]').click();
			if (e.target.closest('[data-stop]')) stop = true;
		});
		$('.tvf-q input').addEventListener('input', e => { q = e.target.value.trim(); paint(); });
		const ask = (t, h, ok, danger) => window.TawhedManage ? TawhedManage.confirmBox({ title: t, html: h, ok, danger, icon: danger ? 'ti-trash' : 'ti-alert-triangle' }) : TawhedAdmin.ask({ title: t, text: h.replace(/<\/p>/g, '\n').replace(/<[^>]+>/g, ''), ok, danger });
		let replacing = null;
		async function op(kind, row) {
			const name = row.dataset.name, target = join(path, name), isDir = row.classList.contains('dir');
			// How many items use it (inc/admin/relink.php): a move or a new name takes their links along; a deletion breaks them.
			let used = -1, res = null;
			if (kind !== 'replace') { try { used = (await call({ path: '/tawhed/v1/files/usage?root=' + encodeURIComponent(root) + '&path=' + encodeURIComponent(target) + '&dir=' + (isDir ? 1 : 0) })).count; } catch (_) {} }
			if ((kind === 'rename' || kind === 'move') && used > 0 && !(await ask('روابط المواد تتبعه', `<p>${isDir ? 'ملفات هذا المجلد مستعملة' : 'هذا الملف مستعمل'} في <b>${used}</b> مادة. بعد ${kind === 'rename' ? 'إعادة التسمية' : 'النقل'} تُحدَّث روابطها تلقائيًا فتبقى تعمل، ويمكن التراجع من «تحديث الروابط».</p>`, 'متابعة'))) return;
			try {
				if (kind === 'rename') {
					const nn = await TawhedAdmin.ask({ title: `إعادة تسمية «${name}»`, ok: 'حفظ الاسم', input: { label: 'الاسم الجديد', value: name } }); if (!nn || nn === name) return;
					if (!isDir && ext(nn) !== ext(name) && !(await ask('تغيير نوع الملف؟', `<p>الامتداد يتغير من <b>.${esc(ext(name))}</b> إلى <b>.${esc(ext(nn))}</b>. قد لا يعمل الملف بعدها.</p>`, 'تغيير'))) return;
					res = await call({ path: '/tawhed/v1/files/rename', method: 'POST', data: { root, path: target, name: nn } });
				} else if (kind === 'move') {
					const to = await dialog({ mode: 'folder', root, start: path, chooseLabel: 'النقل إلى هذا المجلد', title: `نقل «${name}» إلى…` });
					if (!to || to.folder === path) return;
					res = await call({ path: '/tawhed/v1/files/move', method: 'POST', data: { root, path: target, to: to.folder } });
				} else if (kind === 'delete') {
					if (!(await ask(`حذف «${name}»؟`, `<p>${isDir ? 'المجلد بكل ما فيه' : 'الملف'} يُحذف <b>نهائيًا</b>، ولا يمكن استرجاعه بعد ذلك. ${row.dataset.url ? 'ورابطه يتوقف عن العمل.' : ''}</p>${used < 0 ? '<p style="color:#B3261E">تعذّر التأكد هل تستعمله مادة في الموقع، فتأكد قبل الحذف.</p>' : ''}${used > 0 ? `<p style="color:#B3261E"><b>${isDir ? 'ملفات هذا المجلد مستعملة' : 'هذا الملف مستعمل'} في ${used} مادة</b>: تتوقف عن تشغيله بعد الحذف.</p>` : ''}`, 'حذف', true))) return;
					await call({ path: '/tawhed/v1/files/delete', method: 'POST', data: { root, path: target } });
				} else if (kind === 'replace') {
					replacing = name; $('[data-replace]').accept = '.' + ext(name); $('[data-replace]').click(); return;
				}
				load(path);
				if (res && res.relinked > 0 && window.TawhedManage) TawhedManage.toast(`حُدّثت روابط ${res.relinked} مادة`);
				if (res && res.relinked < 0) TawhedAdmin.say('تم، لكن هذا الحساب بلا «رابط عام» في «إدارة FTP»، فلم تُحدَّث روابط المواد. إن كانت مادة تستعمل ' + (isDir ? 'ملفات هذا المجلد' : 'هذا الملف') + ' فحدّث رابطها من «تحديث الروابط» ← «برابطين».');
			} catch (err) { TawhedAdmin.say(err.message || 'تعذّر'); }
		}
		$('[data-replace]').addEventListener('change', async e => {
			const f = e.target.files[0]; e.target.value = ''; if (!f || !replacing) return;
			const name = replacing; replacing = null;
			if (!(await ask(`استبدال «${name}»؟`, `<p>يحل الملف <b dir="ltr">${esc(f.name)}</b> (${mb(f.size)}) محل <b dir="ltr">${esc(name)}</b>، ويبقى الاسم والرابط كما هما.</p>`, 'استبدال'))) return;
			run([f], { name, replace: true });
		});
		// Upload into the folder you are in; a whole folder keeps its sub-folders. The files chosen show at once in the list,
		// faded, each with its own bar (a folder uploaded whole: one row, «12 من 40 ملفًا»); clear once in place; red with
		// «إعادة المحاولة» when one fails (owner, 14 Dec 2026).
		const run = async (list, one = {}) => {
			if (busy || !list.length) return; busy = true; stop = false;
			const box = $('.tvf-prog'), bar = box.querySelector('span'), txt = box.querySelector('small');
			box.hidden = false;
			const base = path, done = [], failed = [];
			const all = list.reduce((n, f) => n + f.size, 0); let before = 0;
			const groups = [], groupOf = [];
			list.forEach((f, k) => {
				const rel = f.webkitRelativePath || '', top = rel.includes('/') ? rel.split('/')[0] : '';
				let g = top && groups.find(x => x.dir && x.name === top);
				if (!g) { g = { dir: !!top, name: top || one.name || f.name, files: [], bytes: 0, sent: 0, ok: 0, bad: 0 }; groups.push(g); }
				g.files.push(k); g.bytes += f.size; groupOf[k] = g;
			});
			const listEl = $('.tvf-list');
			listEl.querySelector('.tvf-empty')?.remove();
			listEl.insertAdjacentHTML('afterbegin', groups.map((g, i) => `<div class="tvf-row ${g.dir ? 'dir' : 'file'} tvf-up" data-up="${i}" role="listitem"><i class="ti ${g.dir ? 'ti-folder-filled' : 'ti-file-upload'}"></i><b><bdi>${esc(g.name)}</bdi></b><small>في الانتظار</small><span class="tvf-ubar" aria-hidden="true"><span></span></span></div>`).join(''));
			const rowOf = g => listEl.querySelector(`[data-up="${groups.indexOf(g)}"]`);
			const paintRow = (g, now) => {
				const el = rowOf(g); if (!el) return;
				const sent = g.sent + (now || 0), pct = Math.min(100, Math.round(sent / Math.max(1, g.bytes) * 100));
				el.querySelector('.tvf-ubar span').style.width = pct + '%';
				el.querySelector('small').textContent = g.ok + g.bad === g.files.length ? (g.bad ? `تعذّر ${g.bad} من ${g.files.length}` : (g.dir ? `${g.files.length} ملفًا` : mb(g.bytes)))
					: (g.dir ? `${g.ok} من ${g.files.length} ملفًا · ` : '') + `${pct}% · ${mb(sent)} من ${mb(g.bytes)}`;
				el.classList.toggle('ok', g.ok === g.files.length);
				el.classList.toggle('bad', g.bad > 0 && g.ok + g.bad === g.files.length);
			};
			for (const [k, f] of list.entries()) {
				const sub = (f.webkitRelativePath || '').split('/').slice(0, -1).join('/'), g = groupOf[k];
				try {
					if (root && !passOf(root) && accounts.some(a => a.id === root && a.kind === 'ftp')) await call({ path: '/tawhed/v1/files?root=' + encodeURIComponent(root) + '&path=' + encodeURIComponent(base) });
					const r = await upload(f, base, { root, sub, name: one.name, replace: one.replace, stopped: () => stop, onProgress: (s, t, resumed) => {
						bar.style.width = Math.round((before + s) / Math.max(1, all) * 100) + '%';
						txt.textContent = `${k + 1} من ${list.length}: «${f.name}» ${mb(s)} من ${mb(t)}${resumed ? ' (يكمل من حيث توقف)' : ''}`;
						paintRow(g, s); } });
					done.push(r); g.ok++;
					if (list.length === 1 && o.onUploaded) o.onUploaded(r);
				} catch (err) {
					failed.push(f.name + ': ' + (err.message || '')); g.bad++;
					const el = rowOf(g);
					if (el && !g.dir && !stop) el.insertAdjacentHTML('beforeend', `<button type="button" class="tve-btn icon" data-retry="${k}" title="إعادة المحاولة" aria-label="إعادة المحاولة"><i class="ti ti-reload"></i></button>`);
					if (stop) break;
				}
				g.sent += f.size; before += f.size; paintRow(g, 0);
			}
			txt.textContent = `رُفع ${done.length} من ${list.length}` + (failed.length ? ` · تعذّر ${failed.length}: ${failed.slice(0, 3).join('، ')}` : '');
			busy = false;
			// The list as it is now (the new files in their places, with their Arabic names); a file that failed stays, to retry.
			const retry = groups.filter(g => g.bad && !g.dir).map(g => g.files.find(k => !done.some(r => r && r.path && r.path.endsWith(list[k].name))));
			await load(path);
			if (retry.length && !stop) {
				listEl.insertAdjacentHTML('afterbegin', retry.filter(k => k != null).map(k => `<div class="tvf-row file tvf-up bad" role="listitem"><i class="ti ti-file-alert"></i><b><bdi>${esc(list[k].name)}</bdi></b><small>تعذّر الرفع</small><button type="button" class="tve-btn icon" data-retry="${k}" title="إعادة المحاولة" aria-label="إعادة المحاولة"><i class="ti ti-reload"></i></button></div>`).join(''));
				lastList = list; lastOne = one;
			}
			if (mode !== 'manage' && done.length === 1 && o.onPick && done[0].url) o.onPick({ url: done[0].url, name: list[0].name, folder: base, uploaded: true, root });
		};
		let lastList = [], lastOne = {};
		$('.tvf-list').addEventListener('click', e => { const b = e.target.closest('[data-retry]'); if (!b || busy) return; const f = lastList[+b.dataset.retry]; if (f) run([f], lastOne); });
		// «تصحيح الأسماء العربية» (owner, 14 Dec 2026): the whole account, once, on demand. Folder by folder, the deepest
		// first, so a folder is renamed after what is in it; what an item uses is left as it is (the server checks).
		const fixBtn = $('[data-fix-names]');
		if (fixBtn) fixBtn.onclick = async () => {
			if (busy) return;
			if (!(await ask('تصحيح الأسماء العربية؟', '<p>كل ملف أو مجلد اسمه عربي في هذا الحساب يُعطى اسمًا لاتينيًا (والأعداد أرقامًا)، ويحفظ الموقع اسمه العربي: يظهر بجانبه هنا، وتأخذه المادة عنوانًا عند إضافة رابطها أو استيراد مجلدها.</p><p>ما تستعمله مادة في الموقع يبقى كما هو، حتى لا ينقطع رابطها.</p>', 'تصحيح الأسماء'))) return;
			busy = true; stop = false;
			const box = $('.tvf-prog'), txt = box.querySelector('small'), bar = box.querySelector('span');
			box.hidden = false; bar.style.width = '0%';
			const sum = { renamed: 0, kept: [], failed: [] };
			let seen = 0;
			const walk = async p => {
				if (stop) return;
				const r = await call({ path: '/tawhed/v1/files?root=' + encodeURIComponent(root) + '&path=' + encodeURIComponent(p) });
				for (const d of (r.folders || [])) await walk(join(p, d.name));
				if (stop) return;
				txt.textContent = `تصحيح الأسماء: ${++seen} مجلدًا${p ? ' · ' + p : ''}`;
				const f = await call({ path: '/tawhed/v1/files/fix-names', method: 'POST', data: { root, path: p } });
				sum.renamed += f.renamed || 0; sum.kept.push(...(f.kept || [])); sum.failed.push(...(f.failed || []));
			};
			try { await walk(''); bar.style.width = '100%'; }
			catch (err) { sum.failed.push(err.message || 'تعذّر'); }
			const names = n => n === 1 ? 'اسم واحد' : n === 2 ? 'اسمان' : n % 100 >= 3 && n % 100 <= 10 ? n + ' أسماء' : n + ' اسمًا';
			txt.textContent = (stop ? 'أُوقف التصحيح. ' : '') + (sum.renamed ? `صُحّح ${names(sum.renamed)}` : 'لا أسماء عربية تحتاج تصحيحًا') + (sum.kept.length ? ` · تُرك ${names(sum.kept.length)} لأنها مستعملة في مواد` : '') + (sum.failed.length ? ` · تعذّر ${sum.failed.length}: ${sum.failed.slice(0, 3).join('، ')}` : '') + '.';
			busy = false;
			await load(''); // the folders may have new names: from the top
		};
		$('[data-files]').addEventListener('change', e => { const l = [...e.target.files]; e.target.value = ''; run(l); });
		$('[data-dir]').addEventListener('change', e => { const l = [...e.target.files].filter(f => !/(^|\/)\./.test(f.webkitRelativePath)); e.target.value = ''; run(l); });
		loadAccounts().then(() => load(path));
		return { reload: () => load(path), at: () => ({ root, path }), busy: () => busy };
	}

	/** The browser in a window (from the editors). Resolves with what was picked, or null. */
	function dialog(o) {
		return new Promise(res => {
			const box = document.createElement('div');
			box.className = 'tve tve-modal tvf-modal'; box.dir = 'rtl';
			box.innerHTML = `<div class="tve-dialog wide" role="dialog" aria-modal="true" aria-label="${esc(o.title || 'ملفات الموقع')}"><h2>${esc(o.title || 'ملفات الموقع')}</h2><div data-b></div><div class="tve-row end"><button type="button" class="tve-btn" data-close>إغلاق</button></div></div>`;
			document.body.appendChild(box);
			const close = v => { box.remove(); res(v); };
			box.querySelector('[data-close]').onclick = () => close(null);
			box.addEventListener('mousedown', e => { if (e.target === box) close(null); });
			browser(box.querySelector('[data-b]'), Object.assign({}, o, { onPick: v => close(v) }));
		});
	}
	/** A request to an account from another screen (inc/admin/transfer.php): its password asked when needed, as above. */
	async function callAt(root, req, name, again) {
		try { return await api(Object.assign({}, req, { headers: Object.assign({}, req.headers || {}, hdr(root)) })); }
		catch (e) {
			if (e.code === 'tawhed_ftp_pass' && root) {
				PASSES.delete(root);
				if (!(await askPass(name || root, root, again || e.message !== 'كلمة مرور الحساب مطلوبة'))) throw new Error('لم تُكتب كلمة المرور');
				return callAt(root, req, name, true);
			}
			throw e;
		}
	}
	// Names on the destination in Latin letters (owner's rule, 11 Dec 2026: the spaces refuse Arabic names), as
	// «أسماء آمنة للملفات» makes them; the Arabic names are kept on the site (tawhed/v1/safe-names), so «من مجلد» still
	// gives each item its Arabic title, series and sheikh.
	const LAT = { 'ا': 'a', 'أ': 'a', 'إ': 'i', 'آ': 'a', 'ٱ': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'ة': 'a', 'و': 'w', 'ي': 'y', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': '', 'پ': 'p', 'چ': 'ch', 'گ': 'g', 'ڤ': 'v', 'ـ': '' };
	const safePart = s => String(s).normalize('NFC').replace(/[\u064B-\u0670\u065F]/g, '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
		.replace(/./g, c => LAT[c] ?? c).toLowerCase().replace(/[^a-z0-9.]+/g, '-').replace(/-+/g, '-').replace(/^[-.]+|[-.]+$/g, '').slice(0, 80).replace(/-+$/, '');
	const latinName = (n, k) => { const m = String(n).match(/^(.*?)(\.[A-Za-z0-9]{1,5})?$/); return (safePart(m[1]) || 'file-' + (k + 1)) + (m[2] || '').toLowerCase(); };
	const isLatin = s => /^[A-Za-z0-9._-]+$/.test(s);
	/**
	 * One file from a link to an account, piece by piece, the site's server doing the copying (inc/admin/transfer.php).
	 * The server answers where the file stands; a lost answer or a resumed file is put right there.
	 * x { url, name, size }, to { root, folder, account (its name) }, o { onStatus(text, part), onBytes(n), stopped(), renew() → a new url }.
	 */
	async function move(x, to, o = {}) {
		let offset = 0, total = x.size > 0 ? x.size : -1, piece = 16, name = x.name, tries = 0;
		const say = t => o.onStatus && o.onStatus(t, total > 0 ? offset / total : 0), bytes = n => o.onBytes && o.onBytes(n);
		for (;;) {
			if (o.stopped && o.stopped()) throw Object.assign(new Error('أُوقف'), { stopped: true });
			let r;
			try {
				r = await callAt(to.root, { path: '/tawhed/v1/transfer/piece', method: 'POST', data: { url: x.url, root: to.root, folder: to.folder, name, offset, total, piece: piece * 1048576 } }, to.account);
				tries = 0;
			} catch (e) {
				const st = (e.data && e.data.status) || 0;
				// The source's download address expired (OneDrive, MediaFire): the folder is read again, and the file goes on from where it stands.
				if (e.code === 'tawhed_xfer_expired' && (x.renewed || 0) < 3 && o.renew) {
					x.renewed = (x.renewed || 0) + 1;
					say('تجديد رابط التنزيل…');
					try { const url = await o.renew(); if (url) { x.url = url; continue; } } catch (_) {}
					throw new Error('انتهت صلاحية رابط التنزيل في المصدر، فأعد عرض الملفات وانقلها من جديد (يكمل الملف من حيث توقف)');
				}
				if ([400, 401, 403, 404, 507].includes(st) || e.message === 'لم تُكتب كلمة المرور' || ++tries > 5) throw e;
				// A cut or a timeout: smaller pieces, a short wait, and again from where the destination stands.
				if (piece > 4) piece = Math.max(4, piece / 2);
				say(`انقطع، إعادة المحاولة (${tries} من 5)…`);
				await new Promise(res => setTimeout(res, 2000 * tries));
				continue;
			}
			if (r.skipped) return { name: r.name, url: r.url, size: r.size, skipped: true };
			if (r.done) { bytes(r.size - offset); return { name: r.name, url: r.url, size: r.size }; }
			if (r.name) name = r.name;
			if (r.total > 0) total = r.total;
			if (!r.resync) bytes(r.offset - offset);
			offset = r.offset;
			say(`${mb(offset)} من ${total > 0 ? mb(total) : '—'}${r.resync && offset ? ' (يكمل من حيث توقف)' : ''}`);
		}
	}
	/** The room left in an account, for other screens: { free, total, used, how } (cached a page opening). */
	async function spaceOf(root, name) {
		if (SPACE.has(root)) return SPACE.get(root);
		const s = await callAt(root, { path: '/tawhed/v1/files/space?root=' + encodeURIComponent(root) }, name);
		SPACE.set(root, s); return s;
	}
	return { upload, browser, dialog, mb, callAt, spaceOf, spaceText, move, safePart, latinName, isLatin };
})();
