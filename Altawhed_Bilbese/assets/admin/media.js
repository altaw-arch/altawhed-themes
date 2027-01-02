/* «الوسائط» (inc/admin/media-library.php): the media library in sections by use, as a screen and as the window the
   editors open to choose a picture or a file (in place of WordPress's media window).
   TawhedMedia.mount(host, { pick, type, group, onPick })   the library inside host
   TawhedMedia.pick({ title, library: { type } , group })     → Promise of the chosen file ({ id, url, title, filename, sizes })
   Uploads go to WordPress (/wp/v2/media): each file lands in its month's folder with its date, as in WordPress. */
window.TawhedMedia = (function () {
	const A = window.TawhedAdmin;
	const { api, esc } = A;
	const M = window.TAWHED_MEDIA || { groups: [] };
	const GROUPS = M.groups;
	const byKey = k => GROUPS.find(g => g.key === k);
	const KIND_LABEL = { img: 'الصور حسب استعمالها', file: 'الملفات حسب نوعها', none: 'للتنظيف' };
	const mb = n => !n ? '' : n >= 1048576 ? (n / 1048576).toFixed(1).replace(/\.0$/, '') + ' م.ب' : Math.max(1, Math.round(n / 1024)) + ' ك.ب';
	const iconOf = m => /^image\//.test(m) ? 'ti-photo' : m === 'application/pdf' ? 'ti-file-type-pdf' : /^audio\//.test(m) ? 'ti-music' : /^video\//.test(m) ? 'ti-movie' : 'ti-file-text';

	// The section a screen starts on: from the editor or settings screen it was opened in.
	function homeGroup() {
		const u = new URL(location.href), pt = u.searchParams.get('post_type') || '', page = u.searchParams.get('page') || '';
		const t = { tawhed_video: 'vid', tawhed_audio: 'aud', tawhed_recitation: 'rec', tawhed_book: 'book', tawhed_magazine: 'mag', tawhed_article: 'art', tawhed_consult: 'ask' }[pt];
		return t || { 'tawhed-series': 'ser', 'tawhed-sheikhs': 'shk', 'tawhed-identity': 'shk', 'tawhed-slider': 'sld', 'tawhed-about': 'site', ...M.pages }[page] || '';
	}
	// What a window may show, from WordPress's library.type ('image', 'application/pdf', ['audio','video'], …).
	function allowed(type) {
		const t = [].concat(type || []).map(String);
		if (!t.length) return { groups: GROUPS.map(g => g.key), all: '', accept: '' };
		const keys = new Set(); let all = '', accept = [];
		t.forEach(x => {
			if (x === 'image') { GROUPS.filter(g => g.kind !== 'file').forEach(g => keys.add(g.key)); all = all || 'image'; accept.push('image/*'); }
			else if (/pdf/.test(x)) { keys.add('pdf'); all = all || 'pdf'; accept.push('application/pdf'); }
			else if (x === 'audio') { keys.add('snd'); all = all || 'audio'; accept.push('audio/*'); }
			else if (x === 'video') { keys.add('mov'); all = all || 'video'; accept.push('video/*'); }
		});
		return { groups: [...keys], all: t.length === 1 ? all : '', accept: accept.join(',') };
	}

	function mount(host, opts = {}) {
		const lim = allowed(opts.type);
		const st = { group: '', q: '', page: 1, items: [], more: false, sel: null, counts: {}, busy: false };
		const start = opts.group || homeGroup();
		st.group = lim.groups.includes(start) ? start : (lim.all ? 'all' : lim.groups[0]);
		host.classList.add('tvx');
		host.innerHTML = `
			<nav class="tvx-side" aria-label="أقسام الوسائط"></nav>
			<div class="tvx-main">
				<div class="tvx-bar">
					<label class="tvx-search"><i class="ti ti-search"></i><input type="search" placeholder="ابحث في هذا القسم"></label>
					<button type="button" class="tve-btn pri" data-up><i class="ti ti-upload"></i>رفع من الجهاز</button>
					<button type="button" class="tve-btn" data-url><i class="ti ti-link"></i>من رابط</button>
					<input type="file" multiple hidden ${lim.accept ? `accept="${lim.accept}"` : ''}>
				</div>
				<div class="tvx-drop"><i class="ti ti-cloud-upload"></i> اسحب الملفات إلى هنا، فتدخل هذا القسم وتُحفظ في مجلد شهرها (كما في ووردبريس)</div>
				<ul class="tvx-ups" hidden></ul>
				<div class="tvx-grid" aria-live="polite"></div>
				<div class="tvx-more" hidden><button type="button" class="tve-btn">المزيد</button></div>
			</div>
			<aside class="tvx-info"><p class="tvx-empty"><i class="ti ti-hand-click"></i> اختر ملفًا لعرض معلوماته وتعديلها.</p></aside>`;
		const $ = s => host.querySelector(s);
		const side = $('.tvx-side'), grid = $('.tvx-grid'), info = $('.tvx-info'), input = $('input[type=file]');

		function paintSide() {
			let h = '', kind = '';
			if (lim.all) h += `<button type="button" class="tvx-s${st.group === 'all' ? ' on' : ''}" data-g="all"><i class="ti ti-layout-grid"></i><span>${lim.all === 'image' ? 'كل الصور' : 'الكل'}</span></button>`;
			GROUPS.filter(g => lim.groups.includes(g.key)).forEach(g => {
				if (g.kind !== kind) { kind = g.kind; h += `<h4>${KIND_LABEL[kind]}</h4>`; }
				const n = st.counts[g.key];
				h += `<button type="button" class="tvx-s${st.group === g.key ? ' on' : ''}${g.kind === 'none' ? ' warn' : ''}" data-g="${g.key}"><i class="ti ${g.icon}"></i><span>${esc(g.label)}</span>${n != null ? `<em>${n}</em>` : ''}</button>`;
			});
			side.innerHTML = h;
		}
		async function counts() { try { st.counts = (await api({ path: '/tawhed/v1/media/groups' })).groups || {}; } catch (_) {} paintSide(); }

		function card(it) {
			const img = it.thumb ? `<img src="${esc(it.thumb)}" alt="" loading="lazy">` : `<i class="ti ${iconOf(it.mime)}"></i>`;
			return `<button type="button" class="tvx-it${st.sel && st.sel.id === it.id ? ' on' : ''}" data-id="${it.id}"><span class="th">${img}</span><b>${esc(it.title || it.filename)}</b><small>${esc(it.date)}${it.uses.length ? '' : (it.mime.startsWith('image/') ? ' · غير مستعملة' : '')}</small></button>`;
		}
		function paintGrid() {
			grid.innerHTML = st.items.length ? st.items.map(card).join('') : `<p class="tvx-none">${st.busy ? 'جارٍ التحميل…' : st.q ? 'لا نتائج لهذا البحث.' : 'لا ملفات في هذا القسم بعد.'}</p>`;
			$('.tvx-more').hidden = !st.more;
		}
		let seq = 0;
		async function load(reset) {
			const my = ++seq; // two searches at once: the later one only
			if (reset) { st.page = 1; st.items = []; }
			st.busy = true; paintGrid();
			const g = st.group, p = new URLSearchParams({ page: st.page });
			if (g !== 'all') p.set('group', g); else if (lim.all) p.set('type', lim.all);
			if (st.q) p.set('q', st.q);
			try {
				const r = await api({ path: '/tawhed/v1/media?' + p });
				if (my !== seq) return;
				st.items = st.items.concat(r.items); st.more = r.more;
			} catch (e) { if (my !== seq) return; grid.innerHTML = `<p class="tvx-none err">${esc(e.message || 'تعذّر التحميل')}</p>`; st.busy = false; return; }
			st.busy = false; paintGrid();
		}

		function paintInfo() {
			const it = st.sel;
			if (!it) { info.innerHTML = '<p class="tvx-empty"><i class="ti ti-hand-click"></i> اختر ملفًا لعرض معلوماته وتعديلها.</p>'; return; }
			const isImg = it.mime.startsWith('image/');
			const prev = isImg ? `<img src="${esc((it.sizes.medium_large || it.sizes.large || it.sizes.full || {}).url || it.url)}" alt="">` : /^audio\//.test(it.mime) ? `<audio controls preload="none" src="${esc(it.url)}"></audio>` : `<i class="ti ${iconOf(it.mime)}"></i>`;
			const uses = it.uses.length ? it.uses.map(u => `<li><i class="ti ${(byKey(u.g) || {}).icon || 'ti-link'}"></i><a href="${esc(u.e)}" target="_blank">${esc(u.t || '(بلا عنوان)')}</a></li>`).join('') : '<li class="none">لا تستعمله أي مادة.</li>';
			info.innerHTML = `
				<div class="tvx-pv${isImg ? '' : ' ic'}">${prev}</div>
				<label class="f">العنوان<input type="text" data-k="title" value="${esc(it.title)}"></label>
				${isImg ? `<label class="f">النص البديل<input type="text" data-k="alt" value="${esc(it.alt)}" placeholder="وصف قصير لمن لا يرى الصورة"></label>` : ''}
				<label class="f">الوصف<textarea rows="2" data-k="desc">${esc(it.desc)}</textarea></label>
				<dl class="tvx-meta">
					<dt>رُفع</dt><dd>${esc(it.date)}</dd>
					<dt>المجلد</dt><dd dir="ltr">${esc(it.folder || '—')}</dd>
					<dt>الملف</dt><dd dir="ltr">${esc(it.filename)}</dd>
					${it.size ? `<dt>الحجم</dt><dd>${mb(it.size)}</dd>` : ''}
					${it.w ? `<dt>الأبعاد</dt><dd dir="ltr">${it.w} × ${it.h}</dd>` : ''}
				</dl>
				<div class="tvx-uses"><b>تستعمله</b><ul>${uses}</ul></div>
				<p class="tvx-msg" aria-live="polite"></p>
				<div class="tvx-acts">
					${opts.pick ? '<button type="button" class="tve-btn pri" data-a="pick"><i class="ti ti-check"></i>اختيار</button>' : ''}
					<button type="button" class="tve-btn${opts.pick ? '' : ' pri'}" data-a="save"><i class="ti ti-device-floppy"></i>حفظ المعلومات</button>
					<button type="button" class="tve-btn" data-a="copy"><i class="ti ti-copy"></i>نسخ الرابط</button>
					<a class="tve-btn" href="${esc(it.url)}" target="_blank"><i class="ti ti-external-link"></i>فتح</a>
					${!it.uses.length && M.canDelete ? '<button type="button" class="tve-btn danger" data-a="del"><i class="ti ti-trash"></i>حذف</button>' : ''}
				</div>`;
		}
		const msg = (t, bad) => { const m = info.querySelector('.tvx-msg'); if (m) { m.textContent = t; m.classList.toggle('err', !!bad); } };

		// Uploads: one request each, with progress; then the file joins the section it was uploaded in.
		const ups = $('.tvx-ups');
		function upload(files) {
			const g = byKey(st.group), list = [...files];
			if (!list.length) return;
			ups.hidden = false;
			list.forEach(f => {
				const li = document.createElement('li');
				li.innerHTML = `<i class="ti ${iconOf(f.type)}"></i><span>${esc(f.name)}</span><progress max="100" value="0"></progress><small></small>`;
				ups.prepend(li);
				const note = t => { li.querySelector('small').textContent = t; };
				if (M.maxSize && f.size > M.maxSize) {
					li.classList.add('err'); li.querySelector('progress').remove();
					note(`أكبر من حد الرفع (${mb(M.maxSize)}): ارفعه من «الملفات»`);
					li.insertAdjacentHTML('beforeend', ` <a href="${esc(M.filesUrl)}" target="_blank">الملفات</a>`);
					return;
				}
				const fd = new FormData(); fd.append('file', f, f.name);
				const x = new XMLHttpRequest();
				x.open('POST', M.rest + 'wp/v2/media');
				x.setRequestHeader('X-WP-Nonce', M.nonce);
				x.upload.onprogress = e => { if (e.lengthComputable) li.querySelector('progress').value = Math.round(e.loaded / e.total * 100); };
				x.onload = async () => {
					let r = null; try { r = JSON.parse(x.responseText); } catch (_) {}
					if (x.status >= 300 || !r || !r.id) { li.classList.add('err'); note((r && r.message) || 'تعذّر الرفع'); return; }
					try {
						const it = await api({ path: `/tawhed/v1/media/${r.id}/group`, method: 'POST', data: { group: g && g.kind === 'img' ? g.key : '' } });
						li.classList.add('ok'); note('رُفع إلى ' + (it.folder || 'uploads'));
						st.items.unshift(it); st.sel = it; paintGrid(); paintInfo(); counts();
					} catch (e) { note(e.message || 'رُفع، وتعذّر ضمه إلى القسم'); }
				};
				x.onerror = () => { li.classList.add('err'); note('انقطع الاتصال'); };
				x.send(fd);
			});
		}

		side.addEventListener('click', e => { const b = e.target.closest('[data-g]'); if (!b) return; st.group = b.dataset.g; st.sel = null; paintSide(); paintInfo(); load(true); });
		let qt = 0;
		$('.tvx-search input').addEventListener('input', e => { clearTimeout(qt); qt = setTimeout(() => { st.q = e.target.value.trim(); load(true); }, 300); });
		$('.tvx-more button').addEventListener('click', () => { st.page++; load(false); });
		grid.addEventListener('click', e => { const b = e.target.closest('[data-id]'); if (!b) return; st.sel = st.items.find(i => i.id === +b.dataset.id) || null; grid.querySelectorAll('.tvx-it').forEach(x => x.classList.toggle('on', x === b)); paintInfo(); });
		grid.addEventListener('dblclick', e => { const b = e.target.closest('[data-id]'); if (b && opts.pick && st.sel) opts.onPick(st.sel); });
		$('[data-up]').addEventListener('click', () => input.click());
		input.addEventListener('change', () => { upload(input.files); input.value = ''; });
		const drop = $('.tvx-drop');
		host.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('on'); });
		host.addEventListener('dragleave', e => { if (!host.contains(e.relatedTarget)) drop.classList.remove('on'); });
		host.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('on'); upload(e.dataTransfer.files); });
		$('[data-url]').addEventListener('click', async () => {
			const url = await ask('ملف من رابط', 'رابط الصورة أو الملف', 'https://');
			if (!url) return;
			ups.hidden = false;
			const li = document.createElement('li'); li.innerHTML = `<i class="ti ti-link"></i><span dir="ltr">${esc(url)}</span><small>جارٍ التنزيل…</small>`; ups.prepend(li);
			try {
				const g = byKey(st.group);
				const it = await api({ path: '/tawhed/v1/media/fetch', method: 'POST', data: { url, group: g && g.kind === 'img' ? g.key : '' } });
				li.classList.add('ok'); li.querySelector('small').textContent = 'أُضيف إلى ' + (it.folder || 'uploads');
				st.items.unshift(it); st.sel = it; paintGrid(); paintInfo(); counts();
			} catch (e) { li.classList.add('err'); li.querySelector('small').textContent = e.message || 'تعذّر'; }
		});
		info.addEventListener('click', async e => {
			const b = e.target.closest('[data-a]'); if (!b || !st.sel) return;
			const it = st.sel, a = b.dataset.a;
			if (a === 'pick') return opts.onPick(it);
			if (a === 'copy') { try { await navigator.clipboard.writeText(it.url); msg('نُسخ الرابط.'); } catch (_) { msg(it.url); } return; }
			if (a === 'save') {
				const v = k => (info.querySelector(`[data-k="${k}"]`) || {}).value;
				const data = { title: v('title') || '', description: v('desc') || '' };
				if (v('alt') != null) data.alt_text = v('alt');
				b.disabled = true;
				try { await api({ path: `/wp/v2/media/${it.id}`, method: 'POST', data }); it.title = data.title; it.desc = data.description; if (data.alt_text != null) it.alt = data.alt_text; msg('حُفظت المعلومات.'); paintGrid(); }
				catch (e2) { msg(e2.message || 'تعذّر الحفظ', true); }
				b.disabled = false; return;
			}
			if (a === 'del') {
				if (!(await confirmBox(`يُحذف «${it.title || it.filename}» من الموقع نهائيًا، مع كل مقاساته. لا تستعمله أي مادة. لا يمكن التراجع.`))) return;
				try { await api({ path: `/wp/v2/media/${it.id}?force=true`, method: 'DELETE' }); st.items = st.items.filter(x => x.id !== it.id); st.sel = null; paintGrid(); paintInfo(); counts(); }
				catch (e2) { msg(e2.message || 'تعذّر الحذف', true); }
			}
		});

		paintSide(); counts(); load(true);
		return { reload: () => { counts(); load(true); } };
	}

	// Small dialogs in the theme's style.
	function dialog(html, onOk) {
		return new Promise(res => {
			const box = document.createElement('div'); box.className = 'tve tve-modal'; box.dir = 'rtl';
			box.innerHTML = `<div class="tve-dialog" role="dialog" aria-modal="true">${html}<div class="tve-row end"><button type="button" class="tve-btn" data-x>إلغاء</button><button type="button" class="tve-btn pri" data-ok>موافق</button></div></div>`;
			document.body.appendChild(box);
			const done = v => { box.remove(); res(v); };
			box.querySelector('[data-x]').onclick = () => done(null);
			box.querySelector('[data-ok]').onclick = () => done(onOk(box));
			box.addEventListener('keydown', e => { if (e.key === 'Escape') done(null); if (e.key === 'Enter' && e.target.tagName === 'INPUT') done(onOk(box)); });
			const f = box.querySelector('input') || box.querySelector('[data-ok]'); f.focus();
		});
	}
	const ask = (title, label, ph) => dialog(`<h2>${esc(title)}</h2><label class="f">${esc(label)}<input type="url" dir="ltr" placeholder="${esc(ph)}"></label>`, b => b.querySelector('input').value.trim() || null);
	const confirmBox = text => dialog(`<h2><i class="ti ti-alert-triangle"></i> حذف نهائي</h2><p>${esc(text)}</p>`, () => true);

	// The window the editors open (A.pickMedia uses it).
	function pick(opts = {}) {
		return new Promise(res => {
			const box = document.createElement('div'); box.className = 'tve tve-modal tvx-modal'; box.dir = 'rtl';
			box.innerHTML = `<div class="tve-dialog" role="dialog" aria-modal="true" aria-label="${esc(opts.title || 'الوسائط')}"><div class="tvx-head"><h2><i class="ti ti-photo"></i> ${esc(opts.title || 'الوسائط')}</h2><button type="button" class="tve-btn icon" data-x aria-label="إغلاق"><i class="ti ti-x"></i></button></div><div class="tvx-host"></div></div>`;
			document.body.appendChild(box);
			const done = v => { box.remove(); document.removeEventListener('keydown', esc_, true); res(v); };
			const esc_ = e => { if (e.key === 'Escape' && [...document.querySelectorAll('.tve-modal')].pop() === box) { e.stopImmediatePropagation(); done(null); } };
			document.addEventListener('keydown', esc_, true);
			box.querySelector('[data-x]').onclick = () => done(null);
			box.addEventListener('click', e => { if (e.target === box) done(null); });
			mount(box.querySelector('.tvx-host'), { pick: true, type: (opts.library || {}).type, group: opts.group, onPick: done });
		});
	}

	return { mount, pick };
})();
