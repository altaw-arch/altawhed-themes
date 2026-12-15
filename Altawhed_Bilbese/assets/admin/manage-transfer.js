/* «نقل الملفات» (owner's request, 11 Dec 2026): from a share link (a file or a whole folder on Google Drive, Dropbox,
   OneDrive, MediaFire, archive.org, or any direct link) into any folder of «حسابات الملفات» or the site's own files.
   The site's server does the copying, piece by piece (inc/admin/transfer.php): this page only tells it «the next piece»
   and shows how far it is, so nothing of the files passes through this device. Leaving the page pauses the transfer;
   moving the same files to the same folder again continues each one from its last piece. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, F = window.TawhedFiles, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M || !F) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const mb = n => (n == null || n < 0) ? '—' : F.mb(n);
	const ICON = n => /\.(mp3|m4a|aac|ogg|opus|wav)$/i.test(n) ? 'ti-music' : /\.(mp4|webm|mov)$/i.test(n) ? 'ti-movie' : /\.pdf$/i.test(n) ? 'ti-file-type-pdf' : /\.(jpe?g|png|gif|webp)$/i.test(n) ? 'ti-photo' : 'ti-file';
	const LASTDEST = 'tawhed-xfer-dest';
	// Names on the destination in Latin letters (owner's rule, 11 Dec 2026: the spaces refuse Arabic names), as
	// «أسماء آمنة للملفات» makes them; the Arabic names are kept on the site (tawhed/v1/safe-names), so «من مجلد» still
	// gives each item its Arabic title, series and sheikh.
	const LAT = { 'ا': 'a', 'أ': 'a', 'إ': 'i', 'آ': 'a', 'ٱ': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'ة': 'a', 'و': 'w', 'ي': 'y', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': '', 'پ': 'p', 'چ': 'ch', 'گ': 'g', 'ڤ': 'v', 'ـ': '' };
	const safePart = s => String(s).normalize('NFC').replace(/[\u064B-\u0670\u065F]/g, '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
		.replace(/./g, c => LAT[c] ?? c).toLowerCase().replace(/[^a-z0-9.]+/g, '-').replace(/-+/g, '-').replace(/^[-.]+|[-.]+$/g, '').slice(0, 80).replace(/-+$/, '');
	const latinName = (n, k) => { const m = String(n).match(/^(.*?)(\.[A-Za-z0-9]{1,5})?$/); return (safePart(m[1]) || 'file-' + (k + 1)) + (m[2] || '').toLowerCase(); };
	const isLatin = s => /^[A-Za-z0-9._-]+$/.test(s);

	let src = null;            // { source, title, items, folders }
	let trail = [];            // the folders opened, for «رجوع»: [ { url, title } ]
	let dest = null;           // { root, folder }
	try { dest = JSON.parse(localStorage.getItem(LASTDEST) || 'null'); } catch (_) {}
	let busy = false, stop = false;

	const accName = id => id ? ((D.accounts || []).find(a => a.id === id) || {}).name || 'حساب' : 'ملفات الموقع';

	if (!document.getElementById('tvx-css')) {
		const st = document.createElement('style'); st.id = 'tvx-css';
		st.textContent = `
.tvx-src{display:flex;gap:8px;flex-wrap:wrap}
.tvx-src input{flex:1;min-width:260px;height:42px;padding:0 12px;border:1px solid var(--line,#E2DACB);border-radius:10px;font:inherit;direction:ltr;text-align:left}
.tvx-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.tvx-chips span{display:inline-flex;align-items:center;gap:4px;font-size:12px;padding:3px 9px;border-radius:999px;background:#F5F0E6;color:#5E5546}
.tvx-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px}
.tvx-head h3{margin:0;font-size:15px;display:flex;align-items:center;gap:6px}
.tvx-head small{color:#7A7363}
.tvx-list{border:1px solid var(--line,#ECE4D3);border-radius:12px;max-height:460px;overflow:auto}
.tvx-row{display:grid;grid-template-columns:28px 22px minmax(0,1fr) 90px 150px;align-items:center;gap:8px;padding:7px 10px;border-bottom:1px solid #F1EBDD}
.tvx-row:last-child{border-bottom:0}
.tvx-row.dir{grid-template-columns:28px 22px minmax(0,1fr) auto;cursor:pointer}
.tvx-row.dir:hover{background:#FBF8F1}
.tvx-row.off{opacity:.55}
.tvx-row input[type=text]{width:100%;border:1px solid transparent;border-radius:7px;padding:4px 6px;font:inherit;background:transparent}
.tvx-row input[type=text]:hover,.tvx-row input[type=text]:focus{border-color:#E2DACB;background:#fff}
.tvx-row .sz{font-size:12.5px;color:#7A7363;text-align:left;direction:ltr}
.tvx-row .st{font-size:12px;color:#7A7363;display:flex;flex-direction:column;gap:3px}
.tvx-row .st.ok{color:#1F6B45}.tvx-row .st.err{color:#B3261E}
.tvx-row .pb{height:5px;border-radius:5px;background:#EFE9DC;overflow:hidden}.tvx-row .pb span{display:block;height:100%;width:0;background:#1F6B45;transition:width .2s}
.tvx-dest{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.tvx-dest b{font-size:14.5px}
.tvx-go{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px}
.tvx-sum{margin-top:12px;font-size:13.5px}
.tvx-sum a{word-break:break-all}
@media (max-width:700px){.tvx-row{grid-template-columns:24px 20px minmax(0,1fr) 70px}.tvx-row .st{grid-column:3/5}}`;
		document.head.appendChild(st);
	}

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-cloud-download"></i> نقل الملفات</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.accountsUrl || '#')}"><i class="ti ti-server"></i>إدارة FTP</a></div></div>
	<p class="hint">ضع رابط ملف أو مجلد، واختر المجلد الذي تنقل إليه، فينقل <b>خادم الموقع</b> الملفات مباشرة من المصدر إلى الوجهة قطعة بعد قطعة: لا يمر شيء منها بجهازك ولا يُستهلك من باقتك، ولا يشغل على الاستضافة أكثر من قطعة واحدة (16 م.ب) في كل مرة. أبقِ هذه الصفحة مفتوحة حتى ينتهي النقل؛ وإن أغلقتها فانقل الملفات نفسها إلى المجلد نفسه ليكمل كل ملف من حيث توقف.</p>
	${D.ftp ? '' : '<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> الاستضافة لا تدعم الاتصال بـ FTP، فالنقل ممكن إلى ملفات الموقع وحسابات هذه الاستضافة فقط.</p>'}
	<section class="tve-card"><h2><i class="ti ti-link"></i>من أين</h2><div class="tve-body">
		<form class="tvx-src" id="xSrc"><input type="url" id="xUrl" required placeholder="https://drive.google.com/drive/folders/…" autocomplete="off"><button class="tve-btn pri" id="xOpen"><i class="ti ti-folder-search"></i>عرض الملفات</button></form>
		<div class="tvx-chips"><span><i class="ti ti-brand-google-drive"></i>Google Drive</span><span><i class="ti ti-box"></i>Dropbox</span><span><i class="ti ti-brand-onedrive"></i>OneDrive</span><span><i class="ti ti-flame"></i>MediaFire</span><span><i class="ti ti-building-bank"></i>archive.org</span><span><i class="ti ti-link"></i>أي رابط مباشر لملف</span></div>
		<div id="xList" style="margin-top:14px"></div>
	</div></section>
	<section class="tve-card" style="margin-top:14px"><h2><i class="ti ti-folder-share"></i>إلى أين</h2><div class="tve-body">
		<div class="tvx-dest"><span id="xDest"></span><span class="tvf-space" id="xSpace" hidden></span><button type="button" class="tve-btn" id="xPick"><i class="ti ti-folder-open"></i>اختيار المجلد</button></div>
		<label class="tvx-subf" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:12px"><span>داخل مجلد جديد باسم:</span><input type="text" id="xSub" dir="ltr" placeholder="(بلا مجلد جديد)" style="height:36px;min-width:240px;padding:0 10px;border:1px solid #E2DACB;border-radius:9px;font:inherit"></label>
		<div class="tvx-go"><button type="button" class="tve-btn pri" id="xStart" disabled><i class="ti ti-player-play"></i>ابدأ النقل</button><button type="button" class="tve-btn" id="xStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button><span id="xAll" class="hint" style="margin:0"></span></div>
		<div class="tvf-prog" id="xProg" hidden><div class="tvf-pbar"><span></span></div><small></small></div>
		<div class="tvx-sum" id="xSum"></div>
	</div></section>`;

	const sub = () => { const v = $('#xSub').value.trim().split('/').map(safePart).filter(Boolean).join('/'); return v; };
	const target = () => [dest.folder, sub()].filter(Boolean).join('/');
	const paintDest = () => {
		$('#xDest').innerHTML = dest ? `<i class="ti ti-folder"></i> <b>${esc(accName(dest.root))}</b>${dest.folder ? ` <bdi dir="auto">/ ${esc(dest.folder)}</bdi>` : ' (المجلد الرئيسي)'}` : '<span class="hint" style="margin:0">لم يُختر مجلد بعد.</span>';
		paintGo();
		paintSpace();
	};
	// The room left where the files go, and a warning when they need more.
	let room = null;
	async function paintSpace() {
		const el = $('#xSpace'); room = null; el.hidden = true;
		if (!dest) return;
		const key = dest.root;
		try { const s = await F.spaceOf(key, accName(key)); if (!dest || dest.root !== key) return; room = s; el.innerHTML = F.spaceText(s); el.hidden = false; paintGo(); } catch (_) {}
	}
	const chosen = () => src ? src.items.filter(x => x.ok && x.on) : [];
	function paintGo() {
		const c = chosen(), size = c.reduce((s, x) => s + (x.size > 0 ? x.size : 0), 0), unknown = c.some(x => x.size == null);
		$('#xStart').disabled = busy || !c.length || !dest;
		const tight = room && room.free != null && size > room.free;
		$('#xAll').innerHTML = c.length ? esc(`${c.length} ملف · ${size > 0 ? mb(size) : '…'}${unknown ? ' (حجم بعضها يُقرأ الآن…)' : ''}`) + (tight ? ` <b style="color:#B3261E">أكبر من المساحة المتاحة (${esc(mb(room.free))})</b>` : '') : '';
		const all = root.querySelector('#xAllBox');
		if (all) { const okc = src.items.filter(x => x.ok).length; all.checked = okc > 0 && c.length === okc; all.indeterminate = c.length > 0 && c.length < okc; }
	}

	function paintList() {
		const host = $('#xList');
		if (!src) { host.innerHTML = ''; return; }
		const okc = src.items.filter(x => x.ok).length;
		host.innerHTML = `<div class="tvx-head">
				${trail.length > 1 ? '<button type="button" class="tve-btn" data-back><i class="ti ti-arrow-back-up"></i>رجوع</button>' : ''}
				<h3><i class="ti ti-folder"></i><bdi>${esc(src.title || 'الملفات')}</bdi></h3><small>${esc(src.source)} · ${src.items.length} ملف${src.folders.length ? ' · ' + src.folders.length + ' مجلد' : ''}</small>
				${okc ? '<label style="margin-inline-start:auto;display:flex;gap:6px;align-items:center"><input type="checkbox" id="xAllBox"> تحديد الكل</label>' : ''}
			</div>
			<div class="tvx-list" role="list">
				${src.folders.map((f, i) => `<div class="tvx-row dir" role="listitem" data-dir="${i}"><span></span><i class="ti ti-folder-filled" style="color:#C9A24A"></i><b><bdi dir="auto">${esc(f.name)}</bdi></b><small class="hint" style="margin:0">فتح المجلد</small></div>`).join('')}
				${src.items.map((x, i) => `<div class="tvx-row${x.ok ? '' : ' off'}" role="listitem" data-i="${i}">
					<input type="checkbox" data-on ${x.on ? 'checked' : ''} ${x.ok ? '' : 'disabled'} aria-label="تحديد ${esc(x.name)}">
					<i class="ti ${ICON(x.name)}"></i>
					<span><input type="text" data-name value="${esc(x.name)}" dir="ltr" ${x.ok ? '' : 'disabled'} aria-label="اسم الملف في الوجهة">${x.orig !== x.name ? `<small class="hint" style="margin:0;display:block;padding-inline:6px"><bdi dir="auto">${esc(x.orig)}</bdi></small>` : ''}</span>
					<span class="sz">${mb(x.size)}</span>
					<span class="st" data-st>${x.ok ? '' : 'نوع غير مسموح'}</span>
				</div>`).join('') || '<p class="hint" style="padding:10px">لا ملفات في هذا المجلد.</p>'}
			</div>`;
		paintGo();
	}
	const rowOf = i => root.querySelector(`.tvx-row[data-i="${i}"]`);
	const status = (i, html, cls, pct) => {
		const st = rowOf(i) && rowOf(i).querySelector('[data-st]'); if (!st) return;
		st.className = 'st' + (cls ? ' ' + cls : '');
		st.innerHTML = html + (pct != null ? `<span class="pb"><span style="width:${Math.round(pct * 100)}%"></span></span>` : '');
	};

	// Sizes the folder's listing has not: read a few at a time, while the list is already on screen.
	async function probeSizes(s) {
		const todo = s.items.filter(x => x.size == null && x.ok);
		for (let k = 0; k < todo.length && s === src; k += 8) {
			const part = todo.slice(k, k + 8);
			try {
				const r = await api({ path: '/tawhed/v1/transfer/probe', method: 'POST', data: { urls: part.map(x => x.url) } });
				for (const p of r.items || []) {
					const x = part.find(y => y.url === p.url); if (!x) continue;
					x.size = p.ok ? p.size : -1;
					if (!p.ok) { x.err = p.error; }
					const i = s.items.indexOf(x), row = rowOf(i);
					if (row && s === src) { row.querySelector('.sz').textContent = mb(x.size); if (!p.ok) status(i, esc(p.error || 'تعذّر الوصول'), 'err'); }
				}
			} catch (_) { part.forEach(x => { if (x.size == null) x.size = -1; }); }
			paintGo();
		}
	}

	async function open(url, push) {
		const btn = $('#xOpen'); btn.disabled = true;
		$('#xList').innerHTML = '<p class="tve-loading">جارٍ قراءة الرابط…</p>';
		try {
			const r = await api({ path: '/tawhed/v1/transfer/resolve', method: 'POST', data: { url } });
			r.items.forEach((x, k) => { x.on = x.ok; x.orig = x.name; x.name = latinName(x.name, k); });
			if (!push) $('#xSub').value = r.folders.length || r.items.length > 1 ? safePart(r.title) : '';
			src = r;
			if (push) trail.push({ url, title: r.title }); else trail = [{ url, title: r.title }];
			paintList();
			probeSizes(r);
		} catch (e) {
			$('#xList').innerHTML = `<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> ${esc(e.message || 'تعذّر قراءة الرابط')}</p>`;
			src = null; paintGo();
		}
		btn.disabled = false;
	}

	$('#xSrc').addEventListener('submit', e => { e.preventDefault(); if (!busy) open($('#xUrl').value.trim(), false); });
	root.addEventListener('click', e => {
		if (busy) return;
		const d = e.target.closest('[data-dir]');
		if (d && src) return open(src.folders[+d.dataset.dir].url, true);
		if (e.target.closest('[data-back]') && trail.length > 1) { trail.pop(); const t = trail.pop(); return open(t.url, true); }
	});
	root.addEventListener('change', e => {
		if (!src) return;
		if (e.target.id === 'xAllBox') { src.items.forEach(x => { if (x.ok) x.on = e.target.checked; }); root.querySelectorAll('[data-on]:not(:disabled)').forEach(c => { c.checked = e.target.checked; }); return paintGo(); }
		const row = e.target.closest('.tvx-row[data-i]'); if (!row) return;
		const x = src.items[+row.dataset.i];
		if (e.target.matches('[data-on]')) { x.on = e.target.checked; paintGo(); }
		if (e.target.matches('[data-name]')) {
			const n = e.target.value.trim();
			const ext = s => (s.split('.').pop() || '').toLowerCase();
			if (n && !isLatin(n)) { e.target.value = latinName(n, 0); M.toast('الأسماء بالحروف اللاتينية فقط، فحُوّل الاسم'); }
			if (!n || ext(e.target.value) !== ext(x.name)) { e.target.value = x.name; return M.toast('يبقى نوع الملف (امتداده) كما هو: .' + ext(x.name), true); }
			x.name = e.target.value.trim();
		}
	});
	$('#xPick').addEventListener('click', async () => {
		const to = await F.dialog({ mode: 'folder', chooseLabel: 'النقل إلى هذا المجلد', title: 'اختر المجلد الذي تُنقل إليه الملفات' });
		if (!to) return;
		dest = { root: to.root || '', folder: to.folder || '' };
		localStorage.setItem(LASTDEST, JSON.stringify(dest));
		paintDest();
	});

	// One file, piece by piece. The server answers where the file stands; a lost answer or a resumed file is put right there.
	async function moveOne(x, i, onBytes) {
		let offset = 0, total = x.size > 0 ? x.size : -1, piece = 16, name = x.name, tries = 0;
		for (;;) {
			if (stop) throw Object.assign(new Error('أُوقف'), { stopped: true });
			let r;
			try {
				r = await F.callAt(dest.root, { path: '/tawhed/v1/transfer/piece', method: 'POST', data: { url: x.url, root: dest.root, folder: target(), name, offset, total, piece: piece * 1048576 } }, accName(dest.root));
				tries = 0;
			} catch (e) {
				const st = (e.data && e.data.status) || 0;
				// The source's download address expired (OneDrive, MediaFire): the folder is read again, and the file goes on from where it stands.
				if (e.code === 'tawhed_xfer_expired' && (x.renewed || 0) < 3 && trail.length) {
					x.renewed = (x.renewed || 0) + 1;
					status(i, 'تجديد رابط التنزيل…', '', total > 0 ? offset / total : 0);
					try { const fresh = await api({ path: '/tawhed/v1/transfer/resolve', method: 'POST', data: { url: trail[trail.length - 1].url } }); const same = fresh.items.find(y => y.name === x.orig); if (same) { x.url = same.url; continue; } } catch (_) {}
					throw new Error('انتهت صلاحية رابط التنزيل في المصدر، فأعد عرض الملفات وانقلها من جديد (يكمل الملف من حيث توقف)');
				}
				if ([400, 401, 403, 404, 507].includes(st) || e.message === 'لم تُكتب كلمة المرور' || ++tries > 5) throw e;
				// A cut or a timeout: smaller pieces, a short wait, and again from where the destination stands.
				if (piece > 4) piece = Math.max(4, piece / 2);
				status(i, `انقطع، إعادة المحاولة (${tries} من 5)…`, '', total > 0 ? offset / total : 0);
				await new Promise(res => setTimeout(res, 2000 * tries));
				continue;
			}
			if (r.skipped) return { name: r.name, url: r.url, size: r.size, skipped: true };
			if (r.done) { onBytes(r.size - offset); return { name: r.name, url: r.url, size: r.size }; }
			if (r.name) name = r.name;
			if (r.total > 0) total = r.total;
			if (!r.resync) onBytes(r.offset - offset);
			offset = r.offset;
			status(i, `${mb(offset)} من ${mb(total)}${r.resync && offset ? ' (يكمل من حيث توقف)' : ''}`, '', total > 0 ? offset / total : 0);
		}
	}

	$('#xStart').addEventListener('click', async () => {
		const list = chosen();
		if (!list.length || !dest || busy) return;
		busy = true; stop = false;
		$('#xStart').disabled = true; $('#xStop').hidden = false; $('#xOpen').disabled = true;
		root.querySelectorAll('.tvx-row input').forEach(inp => { inp.disabled = true; });
		const prog = $('#xProg'), bar = prog.querySelector('span'), txt = prog.querySelector('small');
		prog.hidden = false; $('#xSum').innerHTML = '';
		const all = list.reduce((s, x) => s + (x.size > 0 ? x.size : 0), 0);
		let moved = 0;
		const done = [], failed = [], skipped = [];
		const guard = e => { e.preventDefault(); e.returnValue = ''; };
		window.addEventListener('beforeunload', guard);
		for (const [k, x] of list.entries()) {
			const i = src.items.indexOf(x);
			txt.textContent = `${k + 1} من ${list.length}: «${x.name}»`;
			status(i, 'جارٍ النقل…', '', 0);
			try {
				const r = await moveOne(x, i, n => { moved += Math.max(0, n); bar.style.width = (all ? Math.min(100, moved / all * 100) : (k / list.length * 100)) + '%'; });
				r.orig = x.orig;
				(r.skipped ? skipped : done).push(r);
				status(i, r.skipped ? '<i class="ti ti-check"></i> موجود من قبل بالحجم نفسه' : `<i class="ti ti-circle-check"></i> تم${r.name !== x.name ? ' باسم ' + esc(r.name) : ''}`, 'ok');
			} catch (e) {
				if (e.stopped) { status(i, 'أُوقف', 'err'); break; }
				failed.push(x.name + ': ' + (e.message || 'تعذّر'));
				status(i, esc(e.message || 'تعذّر'), 'err');
			}
		}
		window.removeEventListener('beforeunload', guard);
		bar.style.width = '100%';
		txt.textContent = stop ? 'أُوقف النقل.' : 'انتهى النقل.';
		const links = done.concat(skipped).filter(r => r.url);
		let kept = '';
		const s = sub(), names = {};
		done.concat(skipped).forEach(r => { if (r.orig && r.orig !== r.name) names[(s ? s + '/' : '') + r.name] = (s ? (src.title || s) + '/' : '') + r.orig; });
		if (Object.keys(names).length) {
			try { const sv = await api({ path: '/tawhed/v1/safe-names', method: 'POST', data: { root: (target() || 'transfer').replace(/\//g, '__'), names, merge: true } }); kept = `<p class="hint">حُفظت الأسماء العربية الأصلية لـ ${sv.count} ملفًا في الموقع: عند إنشاء المواد «من مجلد» يأخذ كل درس عنوانه العربي.</p>`; }
			catch (_) { kept = '<p class="hint" style="color:#B3261E">تعذّر حفظ الأسماء العربية الأصلية في الموقع.</p>'; }
		}
		$('#xSum').innerHTML = `<p><b>نُقل ${done.length}</b>${skipped.length ? ` · موجود من قبل ${skipped.length}` : ''}${failed.length ? ` · <span style="color:#B3261E">تعذّر ${failed.length}</span>` : ''} — إلى «${esc(accName(dest.root))}${dest.folder ? ' / ' + esc(dest.folder) : ''}».</p>`
			+ kept + (failed.length ? `<ul class="hint">${failed.slice(0, 20).map(f => `<li>${esc(f)}</li>`).join('')}</ul>` : '')
			+ (links.length ? `<p><button type="button" class="tve-btn" id="xCopy"><i class="ti ti-copy"></i>نسخ روابط الملفات (${links.length})</button></p>` : (done.length ? '<p class="hint">هذا الحساب بلا «رابط عام» في «إدارة FTP»، فلا روابط للملفات. أضفه هناك لتظهر الروابط.</p>' : ''));
		const cp = $('#xCopy');
		if (cp) cp.onclick = async () => { try { await navigator.clipboard.writeText(links.map(r => r.url).join('\n')); M.toast('نُسخت الروابط'); } catch (_) { M.toast('تعذّر النسخ', true); } };
		busy = false; stop = false;
		$('#xStop').hidden = true; $('#xOpen').disabled = false;
		root.querySelectorAll('.tvx-row input').forEach(inp => { const r = inp.closest('.tvx-row'); inp.disabled = r.classList.contains('off'); });
		paintGo();
	});
	$('#xStop').addEventListener('click', () => { stop = true; $('#xStop').disabled = true; setTimeout(() => { $('#xStop').disabled = false; }, 1500); });

	paintDest();
})();
