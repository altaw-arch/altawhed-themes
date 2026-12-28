/* «تحديث الروابط» (owner's request, 11 Dec 2026; inc/admin/relink.php):
   1. Files moved or renamed with an FTP program: the old path and the new one → the items whose links change, before
      and after → the change. The new path is checked to exist first.
   2. Every change (here, or a move in «الملفات») in a log, each one can be undone.
   3. A check of the items' file links: the broken ones, with the files of the same name found in their account. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, F = window.TawhedFiles, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M || !F) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const accName = id => (D.accounts.find(a => a.id === id) || {}).name || 'حساب';
	const WHERE = { media: 'رابط المادة', alt: 'النسخة الاحتياطية', attach: 'ملف مرفق', content: 'نص المادة', image: 'صورة' };
	const base = n => { const s = String(n).split(/[?#]/)[0].split('/').pop() || ''; try { return decodeURIComponent(s).toLowerCase(); } catch (_) { return s.toLowerCase(); } }; // a bare «%» in a name
	// «01.mp3» is in every series: the same name is not the same lesson, so it is only suggested, never taken by itself.
	const sure = b => !b.fixed && b.sug && b.sug.length === 1 && /[^\d\s._()-]/.test(base(b.url).replace(/\.[a-z0-9]+$/, ''));
	let log = D.log || [];

	if (!document.getElementById('tvr-css')) {
		const st = document.createElement('style'); st.id = 'tvr-css';
		st.textContent = `
.tvr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:10px}
.tvr-grid label{display:flex;flex-direction:column;gap:4px;font-size:13px}
.tvr-grid input,.tvr-grid select{height:38px;padding:0 10px;border:1px solid #E2DACB;border-radius:9px;font:inherit;background:#fff}
.tvr-grid input[dir=ltr]{text-align:left}
.tvr-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:10px}
.tvr-tbl{width:100%;border-collapse:collapse;margin-top:10px;font-size:12.5px}
.tvr-tbl th,.tvr-tbl td{border-bottom:1px solid #F1EBDD;padding:6px 8px;text-align:start;vertical-align:top}
.tvr-tbl code{direction:ltr;display:block;text-align:left;word-break:break-all;font-size:11.5px;background:none;padding:0}
.tvr-tbl .was{color:#B3261E}.tvr-tbl .now{color:#1F6B45}
.tvr-box{max-height:420px;overflow:auto;border:1px solid #ECE4D3;border-radius:10px}
.tvr-log li{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-start;padding:8px 0;border-bottom:1px dashed #ECE4D3;font-size:13px}
.tvr-log .t{flex:1 1 300px;min-width:0}
.tvr-log dl{display:grid;grid-template-columns:auto minmax(0,1fr);gap:4px 8px;margin:6px 0 0;align-items:baseline}
.tvr-log dt{color:#7A7363}.tvr-log dd{margin:0}
.tvr-log dd code{word-break:break-all;font-size:11.5px}
.tvr-log .x{display:flex;gap:6px;flex:none;margin-inline-start:auto}
.tvr-sug{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px}
.tvr-sug button{font-size:11.5px;direction:ltr}
.tvm-ok{display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;background:#EAF5EE;color:#1F6B45;margin:10px 0 0}`;
		document.head.appendChild(st);
	}

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-link"></i> تحديث الروابط</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.filesUrl)}"><i class="ti ti-folders"></i>الملفات</a></div></div>
	<p class="hint">رابط كل ملف محفوظ في المواد التي تستعمله. النقل أو إعادة التسمية من شاشة «الملفات» يحدّث روابط المواد وحده. أما ما تنقله ببرنامج FTP (مثل FileZilla) فحدّث روابطه من هنا.</p>

	<section class="tve-card"><h2><i class="ti ti-arrows-exchange"></i>نقلت ملفات أو غيّرت أسماءها ببرنامج FTP</h2><div class="tve-body">
		<div class="tvr-row" style="margin-top:0"><label><input type="radio" name="rMode" value="path" checked> بالحساب والمسار</label><label><input type="radio" name="rMode" value="url"> برابطين</label></div>
		<div class="tvr-row"><label><input type="radio" name="rDir" value="1" checked> مجلد</label><label><input type="radio" name="rDir" value="0"> ملف واحد</label></div>
		<div class="tvr-grid" id="rPath" style="margin-top:10px">
			<label>الحساب<select id="rRoot">${D.accounts.map(a => `<option value="${esc(a.id)}"${a.url ? '' : ' disabled'}>${esc(a.name)}${a.url ? '' : ' (بلا رابط عام)'}</option>`).join('')}</select></label>
			<label>المسار القديم<input id="rFrom" dir="ltr" placeholder="audio/old-folder"></label>
			<label>المسار الجديد<input id="rTo" dir="ltr" placeholder="audio/2026/old-folder"></label>
		</div>
		<div class="tvr-grid" id="rUrl" hidden style="margin-top:10px">
			<label>الرابط القديم (أو بدايته)<input id="rOldUrl" dir="ltr" placeholder="https://…/audio/old-folder"></label>
			<label>الرابط الجديد<input id="rNewUrl" dir="ltr" placeholder="https://…/audio/2026/old-folder"></label>
		</div>
		<div class="tvr-row"><button type="button" class="tve-btn" id="rPrev"><i class="ti ti-eye"></i>عرض المواد التي ستتغير</button><span class="hint" id="rMsg" style="margin:0"></span></div>
		<div id="rOut"></div>
	</div></section>

	<section class="tve-card" style="margin-top:14px"><h2><i class="ti ti-link-off"></i>فحص الروابط المكسورة</h2><div class="tve-body">
		<p class="hint" style="margin-top:0">يمر على روابط ملفات المواد كلها، ويخبرك بالتي لا تعمل، ويقترح لكل منها ملفًا بالاسم نفسه في حسابه إن وُجد. روابط يوتيوب والصفحات الأخرى لا تُفحص.</p>
		<div class="tvr-row" style="margin-top:0"><button type="button" class="tve-btn pri" id="cGo"><i class="ti ti-player-play"></i>ابدأ الفحص</button><button type="button" class="tve-btn" id="cStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button><button type="button" class="tve-btn" id="cFixAll" hidden><i class="ti ti-wand"></i>إصلاح كل ما له اقتراح واحد</button></div>
		<div class="tvf-prog" id="cProg" hidden style="margin-top:10px"><div class="tvf-pbar"><span></span></div><small></small></div>
		<div id="cOut"></div>
	</div></section>

	<section class="tve-card" style="margin-top:14px"><h2><i class="ti ti-history"></i>سجل التغييرات</h2><div class="tve-body"><ul class="tvr-log" id="rLog" style="margin:0;padding:0;list-style:none"></ul></div></section>`;

	const mode = () => root.querySelector('[name=rMode]:checked').value;
	const isDir = () => root.querySelector('[name=rDir]:checked').value === '1';
	root.querySelectorAll('[name=rMode]').forEach(r => r.addEventListener('change', () => { $('#rPath').hidden = mode() !== 'path'; $('#rUrl').hidden = mode() !== 'url'; $('#rOut').innerHTML = ''; }));
	const firstUsable = D.accounts.find(a => a.url); if (firstUsable) $('#rRoot').value = firstUsable.id;
	const clean = s => s.trim().replace(/^\/+|\/+$/g, '');
	const req = () => mode() === 'path'
		? { root: $('#rRoot').value, from: clean($('#rFrom').value), to: clean($('#rTo').value), dir: isDir() }
		: { oldUrl: $('#rOldUrl').value.trim(), newUrl: $('#rNewUrl').value.trim(), dir: isDir() };
	const call = (data, path) => mode() === 'path' ? F.callAt(data.root, { path, method: 'POST', data }, accName(data.root)) : api({ path, method: 'POST', data });

	function paintLog() {
		$('#rLog').innerHTML = log.length ? log.map(e => `<li>
			<div class="t"><b>${esc(e.time)}</b> · ${esc(e.why || '')} · <b>${+e.n}</b> مادة${e.undone ? ` · <span style="color:#7A7363">تُراجع عنه ${esc(e.undone)}</span>` : ''}
			<dl><dt>من</dt><dd><code dir="ltr">${esc(e.old)}</code></dd><dt>إلى</dt><dd><code dir="ltr">${esc(e.new)}</code></dd></dl></div>
			<div class="x">${e.undone || e.why === 'تراجع' ? '' : `<button type="button" class="tve-btn" data-undo="${esc(e.id)}"><i class="ti ti-arrow-back-up"></i>تراجع</button>`}${e.id ? `<button type="button" class="tve-btn" data-forget="${esc(e.id)}"><i class="ti ti-eye-off"></i>إخفاء من السجل</button>` : ''}</div></li>`).join('') : '<li class="hint">لا تغييرات بعد.</li>';
	}
	const reloadLog = async () => { try { log = (await api({ path: '/tawhed/v1/relink/log' })).log || []; } catch (_) {} paintLog(); };
	$('#rLog').addEventListener('click', async e => {
		const h = e.target.closest('[data-forget]');
		if (h) {
			const en = log.find(x => x.id === h.dataset.forget); if (!en) return reloadLog();
			const gone = en.undone || en.why === 'تراجع';
			if (!(await M.confirmBox({ title: 'إخفاء هذا التغيير من السجل؟', html: `<p>تبقى روابط المواد كما هي الآن.${gone ? '' : ' <b>ولن يمكنك التراجع عن هذا التغيير بعدها.</b>'}</p>`, ok: 'إخفاء', icon: 'ti-eye-off' }))) return;
			h.disabled = true;
			try { log = (await api({ path: '/tawhed/v1/relink/forget', method: 'POST', data: { id: en.id } })).log || []; paintLog(); M.toast('أُخفي من السجل'); }
			catch (err) { M.toast(err.message || 'تعذّر', true); reloadLog(); }
			return;
		}
		const b = e.target.closest('[data-undo]'); if (!b) return;
		const en = log.find(x => x.id === b.dataset.undo); if (!en) return reloadLog();
		if (!(await M.confirmBox({ title: 'التراجع عن هذا التغيير؟', html: `<p>تعود روابط <b>${+en.n}</b> مادة إلى <code dir="ltr">${esc(en.old)}</code>.</p>`, ok: 'تراجع', icon: 'ti-arrow-back-up' }))) return;
		try {
			const undo = force => { const q = { path: '/tawhed/v1/relink/undo', method: 'POST', data: { id: en.id, force } }; return en.root != null ? F.callAt(en.root, q, accName(en.root)) : api(q); };
			let r;
			try { r = await undo(false); } catch (err) {
				// Not at its old place (always so for a broken link that was repaired): the former links only if they are wanted all the same.
				if (err.code !== 'tawhed_relink_gone') throw err;
				if (!(await M.confirmBox({ title: 'الملف ليس في مكانه القديم', html: `<p>${esc(err.message)}</p>`, ok: 'أعد الروابط على أي حال', icon: 'ti-alert-triangle' }))) return;
				r = await undo(true);
			}
			M.toast(r.changed ? `أُعيدت روابط ${r.changed} مادة` + (r.changed < r.places ? ' (وبقي ما عُدّل بعدها كما هو)' : '') : 'لم يتغير شيء: الروابط عُدّلت بعد ذلك', !r.changed);
		} catch (err) { M.toast(err.message || 'تعذّر', true); }
		reloadLog();
	});

	// 1. Preview, then the change.
	$('#rPrev').addEventListener('click', async () => {
		const d = req();
		if (mode() === 'path' ? (!d.from || !d.to) : (!d.oldUrl || !d.newUrl)) return M.toast('اكتب القديم والجديد', true);
		$('#rMsg').textContent = 'جارٍ البحث…'; $('#rOut').innerHTML = '';
		let r;
		try { r = await call(d, '/tawhed/v1/relink/preview'); } catch (e) { $('#rMsg').textContent = ''; $('#rOut').innerHTML = `<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> ${esc(e.message || 'تعذّر')}</p>`; return; }
		$('#rMsg').textContent = '';
		const pr = r.probe || {}, dead = pr.missing || [], silent = pr.error || 0;
		const missing = r.exists === false || dead.length > 0, items = new Set(r.rows.map(x => x.kind + x.id)).size;
		$('#rOut').innerHTML = `<p style="margin:10px 0 4px"><code dir="ltr">${esc(r.old)}</code> ← <code dir="ltr">${esc(r.new)}</code></p>
			${r.exists === false ? `<p class="tvm-warn"><i class="ti ti-alert-triangle"></i> المسار الجديد <b dir="ltr" style="word-break:break-all">${esc(d.to || r.new)}</b> غير موجود على الخادم. انقل الملفات أولًا، ثم حدّث الروابط؛ وإلا صارت الروابط إلى مكان فارغ.</p>` : dead.length ? `<div class="tvm-warn"><i class="ti ti-alert-triangle"></i> جُرّب <b>${pr.asked}</b> من الروابط الجديدة (وهي ${pr.total})، فلم يُفتح منها <b>${dead.length}</b>${silent ? `، وتعذّر فحص <b>${silent}</b>` : ''}. الملفات ليست في العنوان الجديد${pr.folders && pr.folders.length ? `، وهي من هذه المجلدات: ${pr.folders.map(x => `<b dir="ltr">${esc(x)}</b>`).join('، ')}. انقل ملفاتها أولًا، أو حدّث كل مجلد وحده واترك هذه` : ': راجعه، أو انقل الملفات أولًا'}.${dead.slice(0, 3).map(u => `<code dir="ltr" style="display:block;word-break:break-all;margin-top:4px">${esc(u)}</code>`).join('')}</div>`
				: silent ? `<p class="hint">تعذّر فحص <b>${silent}</b> من ${pr.asked} من الروابط الجديدة المجرَّبة (لم يرد خادمها)، فلا يُعرف هل تعمل: افتح واحدًا منها قبل التحديث.</p>` : pr.ok ? `<p class="hint">جُرّب <b>${pr.ok}</b> من الروابط الجديدة، وكلها تُفتح.</p>` : ''}
			${r.count ? `<p><b>${items}</b> مادة ستتغير روابطها (${r.count} رابطًا)${r.count > r.rows.length ? ` (تظهر أول ${r.rows.length})` : ''}:</p>
			<div class="tvr-box"><table class="tvr-tbl"><thead><tr><th>المادة</th><th>المكان</th><th>قبل ← بعد</th></tr></thead><tbody>
			${r.rows.map(x => `<tr><td>${x.edit ? `<a href="${esc(x.edit)}" target="_blank" rel="noopener">${esc(x.title)}</a>` : esc(x.title)}</td><td>${esc(WHERE[x.where] || x.where)}</td><td><code class="was">${esc(x.before)}</code><code class="now">${esc(x.after)}</code></td></tr>`).join('')}
			</tbody></table></div>
			<div class="tvr-row">${missing ? '<label><input type="checkbox" id="rForce"> أعرف، حدّث الروابط على أي حال</label>' : ''}<button type="button" class="tve-btn pri" id="rApply"${missing ? ' disabled' : ''}><i class="ti ti-check"></i>تحديث روابط ${items} مادة</button></div>`
			: `<p class="hint">لا مادة تستعمل هذا الرابط. تأكد من المسار القديم ومن نوعه (مجلد أو ملف).</p>${r.other ? `<p class="tvm-warn"><i class="ti ti-info-circle"></i> في المواد رابط فيه الاسم نفسه: <b dir="ltr" style="word-break:break-all">${esc(r.other)}</b> فإن كان هو المقصود فاختر «برابطين»، واكتب الرابط القديم كما يبدأ هنا.</p>` : ''}`}`;
		const force = $('#rForce'); if (force) force.onchange = () => { $('#rApply').disabled = !force.checked; };
		const ap = $('#rApply');
		if (ap) ap.onclick = async () => {
			ap.disabled = true;
			try { const x = await api({ path: '/tawhed/v1/relink/apply', method: 'POST', data: Object.assign({}, d, { oldUrl: r.old, newUrl: r.new, force: missing }) }); if (!x.changed) { ap.disabled = false; M.toast('لم يتغير شيء: أعد عرض المواد ثم حاول', true); return; } M.toast(`حُدّثت روابط ${x.changed} مادة`); $('#rOut').innerHTML = `<p class="tvm-ok"><i class="ti ti-circle-check"></i> حُدّثت روابط <b>${x.changed}</b> مادة. يمكنك التراجع من السجل أدناه.</p>`; }
			catch (e) { ap.disabled = false; M.toast(e.message || 'تعذّر', true); }
			reloadLog();
		};
	});

	// 3. The check.
	let stop = false, broken = [];
	const index = {};
	async function filesOf(rootId) {
		if (index[rootId]) return index[rootId];
		try { const r = await F.callAt(rootId, { path: '/tawhed/v1/relink/index?fresh=1&root=' + encodeURIComponent(rootId) }, accName(rootId)); index[rootId] = r.files || []; }
		catch (_) { index[rootId] = []; }
		return index[rootId];
	}
	function paintBroken() {
		const fixable = broken.filter(sure);
		$('#cFixAll').hidden = !fixable.length;
		$('#cFixAll').innerHTML = `<i class="ti ti-wand"></i>إصلاح كل ما له اقتراح واحد (${fixable.length})`;
		$('#cOut').innerHTML = broken.length ? `<div class="tvr-box" style="margin-top:10px"><table class="tvr-tbl"><thead><tr><th>المادة</th><th>الرابط المكسور واقتراحات</th></tr></thead><tbody>
			${broken.map((b, k) => `<tr><td><a href="${esc(b.edit)}" target="_blank" rel="noopener">${esc(b.title)}</a><br><small class="hint">${esc(WHERE[b.where])}</small></td><td>
				<code class="${b.fixed ? 'now' : 'was'}">${esc(b.fixed || b.url)}</code>
				${b.fixed ? '<small style="color:#1F6B45">أُصلح</small>' : b.sug == null ? '<small class="hint">يُبحث عن ملف بالاسم نفسه…</small>' : b.sug.length ? `<div class="tvr-sug">${b.sug.slice(0, 6).map((s, j) => `<button type="button" class="tve-btn" data-fix="${k}" data-s="${j}" title="استعمال هذا الملف"><i class="ti ti-check"></i>${esc(s)}</button>`).join('')}</div>` : `<small class="hint">${b.root == null ? 'ليس في أي حساب من حسابات الملفات.' : 'لا ملف بالاسم نفسه في حسابه.'}</small>`}
			</td></tr>`).join('')}</tbody></table></div>` : '';
	}
	async function fix(k, j) {
		const b = broken[k];
		try { const r = await api({ path: '/tawhed/v1/relink/fix', method: 'POST', data: { id: b.id, url: b.url, root: b.root, rel: b.sug[j] } }); if (r.changed) b.fixed = r.url; else M.toast('لم يتغير شيء في «' + b.title + '»', true); }
		catch (e) { M.toast(e.message || 'تعذّر', true); }
	}
	$('#cOut').addEventListener('click', async e => { const b = e.target.closest('[data-fix]'); if (!b) return; b.disabled = true; await fix(+b.dataset.fix, +b.dataset.s); paintBroken(); reloadLog(); });
	$('#cFixAll').addEventListener('click', async () => {
		const list = broken.map((b, k) => [b, k]).filter(([b]) => sure(b));
		if (!(await M.confirmBox({ title: `إصلاح ${list.length} رابطًا؟`, html: '<p>كل رابط مكسور له ملف واحد بالاسم نفسه في حسابه يصير إليه. يمكنك التراجع عن كل إصلاح من السجل.</p>', ok: 'إصلاح', icon: 'ti-wand' }))) return;
		for (const [, k] of list) await fix(k, 0);
		paintBroken(); reloadLog();
	});
	$('#cStop').addEventListener('click', () => { stop = true; });
	$('#cGo').addEventListener('click', async () => {
		stop = false; broken = []; paintBroken();
		$('#cGo').disabled = true; $('#cStop').hidden = false;
		const prog = $('#cProg'), bar = prog.querySelector('span'), txt = prog.querySelector('small'); prog.hidden = false;
		// The links, all pages; each link checked once.
		const items = [];
		for (let p = 0; !stop; p++) { txt.textContent = 'قراءة روابط المواد…'; let r; try { r = await api({ path: '/tawhed/v1/relink/items?page=' + p }); } catch (e) { txt.textContent = 'تعذّرت قراءة روابط المواد، فلم يُفحص شيء: ' + (e.message || ''); $('#cGo').disabled = false; $('#cStop').hidden = true; return; } items.push(...r.items); if (!r.more) break; }
		const urls = [...new Set(items.map(x => x.url))];
		let done = 0, ok = 0, silent = 0;
		for (let k = 0; k < urls.length && !stop; k += 5) {
			const part = urls.slice(k, k + 5);
			let r; try { r = await api({ path: '/tawhed/v1/relink/check', method: 'POST', data: { urls: part } }); } catch (_) { done += part.length; silent += part.length; continue; }
			for (const c of r.items) {
				if (c.state === 'account') { // in one of the accounts: asked of the account itself (is the file there?)
					try { const h = await F.callAt(c.root, { path: '/tawhed/v1/relink/exists', method: 'POST', data: { root: c.root, rels: [c.rel] } }, accName(c.root)); c.state = h.have[c.rel] ? 'ok' : 'missing'; }
					catch (_) { c.state = 'error'; }
				}
				if (c.state === 'ok') ok++;
				else if (c.state === 'missing') items.filter(x => x.url === c.url).forEach(x => broken.push(Object.assign({}, x, { root: c.root, rel: c.rel, sug: null, edit: 'post.php?post=' + x.id + '&action=edit' })));
				else silent++;
			}
			done += part.length;
			bar.style.width = Math.round(done / Math.max(1, urls.length) * 100) + '%';
			txt.textContent = `${done} من ${urls.length} رابطًا · سليم ${ok} · مكسور ${broken.length}${silent ? ` · لم يرد خادمه ${silent}` : ''}`;
			paintBroken();
		}
		// Files of the same name, account by account.
		for (const b of broken) {
			if (stop) break;
			if (b.root == null) { b.sug = []; continue; }
			const all = await filesOf(b.root), want = base(b.url);
			b.sug = all.filter(f => base(f[0]) === want && f[0] !== b.rel).map(f => f[0]);
			paintBroken();
		}
		txt.textContent = (stop ? 'أُوقف الفحص. ' : 'انتهى الفحص. ') + `سليم ${ok} · مكسور ${broken.length}${silent ? ` · لم يرد خادمه ${silent} (لم يُحكم عليها)` : ''}`;
		$('#cGo').disabled = false; $('#cStop').hidden = true;
		paintBroken();
	});

	paintLog();
})();
