/* «الملفات ← الرفع بالسحب» (owner, 2 Jan 2027): files and folders of one sheikh or several dropped together. The site says
   whose each one is and the folder his files usually go to (inc/admin/drop-place.php); all of it is shown in a list to be
   reviewed and changed, and nothing is uploaded before «رفع». A file of the same name in its folder is left out unless
   the person chooses otherwise. TawhedDrop.attach(host, browser): host = where the area goes, browser = TawhedFiles.browser. */
window.TawhedDrop = (function () {
	const F = window.TawhedFiles, M = window.TawhedManage, { api, esc } = window.TawhedAdmin;
	const ONE = !!(window.TAWHED_W || {}).one;
	let D = {}, SK = [], ACC = []; // the screen's data comes after this file: read in attach()
	const WHY = { name: 'من اسم الملف', folder: 'من اسم المجلد', tags: 'من بيانات الملف الصوتي', series: 'من السلسلة' };
	const ICON = { audio: 'ti-music', video: 'ti-movie', pdf: 'ti-file-type-pdf', other: 'ti-file' };
	const files = n => M.plural(n, 'ملف واحد', 'ملفان', 'ملفات', 'ملفًا');
	const accName = id => id ? (ACC.find(a => a.id === id) || {}).name || 'حساب' : 'ملفات الموقع';
	const skName = s => (s.title ? s.title + ' ' : '') + s.name;
	const join = (...p) => p.filter(Boolean).join('/');

	/* ---------- what is written inside a sound file: the artist, the album, the title */
	// Old Arabic files say «Latin» and are written in Windows' Arabic letters.
	const text = (b, enc) => {
		let t = '';
		if (enc === 1 || enc === 2) { const be = enc === 2 || (b[0] === 0xFE && b[1] === 0xFF); t = new TextDecoder(be ? 'utf-16be' : 'utf-16le').decode(b); }
		else if (enc === 3) t = new TextDecoder('utf-8').decode(b);
		else { try { t = new TextDecoder('utf-8', { fatal: true }).decode(b); } catch (_) { t = new TextDecoder('windows-1256').decode(b); } }
		return t.replace(/^\uFEFF/, '').split('\0')[0].trim().slice(0, 300);
	};
	async function tags(file) {
		const out = {};
		try {
			if (/\.mp3$/i.test(file.name)) {
				const h = new Uint8Array(await file.slice(0, 10).arrayBuffer());
				if (h[0] !== 0x49 || h[1] !== 0x44 || h[2] !== 0x33) return out;
				const safe = (b, i) => (b[i] & 127) << 21 | (b[i + 1] & 127) << 14 | (b[i + 2] & 127) << 7 | (b[i + 3] & 127);
				const v = h[3], b = new Uint8Array(await file.slice(10, 10 + Math.min(safe(h, 6), 262144)).arrayBuffer());
				const KEY = { TPE1: 'artist', TP1: 'artist', TALB: 'album', TAL: 'album', TIT2: 'title', TT2: 'title' }, L = v === 2 ? 3 : 4, H = v === 2 ? 6 : 10;
				for (let i = 0; i + H < b.length && b[i];) {
					const id = String.fromCharCode(...b.slice(i, i + L));
					const n = v === 2 ? b[i + 3] << 16 | b[i + 4] << 8 | b[i + 5] : v === 4 ? safe(b, i + 4) : (b[i + 4] << 24 | b[i + 5] << 16 | b[i + 6] << 8 | b[i + 7]) >>> 0;
					if (!n || i + H + n > b.length) break;
					if (KEY[id]) out[KEY[id]] = text(b.slice(i + H + 1, i + H + n), b[i + H]);
					i += H + n;
				}
			} else if (/\.(m4a|mp4)$/i.test(file.name)) { // its list of facts is at the start or the end
				for (const part of [file.slice(0, 524288), file.slice(Math.max(0, file.size - 524288))]) {
					const b = new Uint8Array(await part.arrayBuffer());
					for (let i = 0; i + 24 < b.length; i++) {
						if (b[i] !== 0xA9) continue;
						const k = { ART: 'artist', alb: 'album', nam: 'title' }[String.fromCharCode(b[i + 1], b[i + 2], b[i + 3])];
						if (!k || String.fromCharCode(...b.slice(i + 8, i + 12)) !== 'data') continue;
						const n = (b[i + 4] << 24 | b[i + 5] << 16 | b[i + 6] << 8 | b[i + 7]) >>> 0;
						if (n > 16 && n < 2000) out[k] = text(b.slice(i + 20, i + 4 + n), 3);
					}
					if (out.artist || out.title) break;
				}
			}
		} catch (_) {}
		return out;
	}

	/* ---------- what was dropped: files, and folders with all that is in them */
	const hidden = p => /(^|\/)(\.|Thumbs\.db$|desktop\.ini$)/i.test(p);
	async function dropped(dt) {
		const list = [], es = [...(dt.items || [])].map(i => i.webkitGetAsEntry && i.webkitGetAsEntry()).filter(Boolean);
		if (!es.length) return [...dt.files].map(f => ({ file: f, dir: '' }));
		const walk = async (e, dir) => {
			if (hidden(e.name) || list.length >= 3000) return;
			if (e.isFile) { const f = await new Promise(r => e.file(r, () => r(null))); if (f) list.push({ file: f, dir }); return; }
			const rd = e.createReader(), sub = join(dir, e.name);
			for (;;) { const part = await new Promise(r => rd.readEntries(r, () => r([]))); if (!part.length) break; for (const x of part) await walk(x, sub); }
		};
		for (const e of es) await walk(e, '');
		return list;
	}

	function attach(host, br) {
		D = window.TAWHED_M || {}; SK = D.sheikhs || []; ACC = D.accounts || [];
		let rows = [], usual = {}, series = {}, busy = false, stop = false, seq = 0;
		host.innerHTML = `
			<div class="tvd-zone" tabindex="-1"><i class="ti ti-cloud-upload"></i><b>اسحب الملفات أو المجلدات إلى هنا</b>
				<small>${ONE ? 'يعرف الموقع القسم والسلسلة ويختار المجلد المعتاد، وتراجعه قبل الرفع.' : 'ولو لعدة مشايخ معًا: يعرف الموقع شيخ كل ملف ويختار مجلده المعتاد، وتراجع ذلك قبل الرفع.'}</small>
				<div class="tve-row"><button type="button" class="tve-btn" data-pick><i class="ti ti-files"></i>اختيار ملفات</button><button type="button" class="tve-btn" data-pickdir><i class="ti ti-folder"></i>اختيار مجلد</button></div>
				<input type="file" multiple hidden data-f><input type="file" webkitdirectory multiple hidden data-d></div>
			<div class="tvd-box" hidden>
				<div class="tvd-head"><label class="tvd-all"><input type="checkbox" data-all checked> تحديد الكل</label><span class="tvd-sum" role="status"></span></div>
				<div class="tvd-bulk"><span>للمحدد:</span>${ONE ? '' : `<select data-bsk aria-label="الشيخ للمحدد"><option value="">الشيخ…</option>${SK.map(s => `<option value="${s.id}">${esc(skName(s))}</option>`).join('')}</select>`}
					<button type="button" class="tve-btn" data-bpath><i class="ti ti-folder-symlink"></i>مجلد آخر</button>
					<select data-bdup aria-label="الموجود بالاسم نفسه" hidden><option value="">الموجود بالاسم نفسه…</option><option value="skip">يُترك ولا يُرفع</option><option value="both">يُرفع باسم آخر</option>${D.canReplace ? '<option value="replace">يحل محل القديم</option>' : ''}</select>
					<button type="button" class="tve-btn" data-brem><i class="ti ti-x"></i>إزالة من القائمة</button></div>
				<div class="tvd-list" role="list"></div>
				<div class="tve-row end"><button type="button" class="tve-btn" data-clear>إفراغ القائمة</button><button type="button" class="tve-btn" data-stop hidden><i class="ti ti-player-stop"></i>إيقاف</button><button type="button" class="tve-btn pri" data-go><i class="ti ti-upload"></i>رفع</button></div>
			</div>`;
		const $ = s => host.querySelector(s), zone = $('.tvd-zone'), listEl = $('.tvd-list');
		const dest = r => join(r.folder, r.sub), okType = r => r.root ? r.ok : r.okm, lat = r => r.root ? r.lat : r.latm;
		const ready = r => r.on && !r.done && okType(r) && r.set && !(r.dup && r.act === 'skip');
		const el = r => listEl.querySelector(`[data-i="${r.i}"]`);

		// The folder for a file: its series' own, else the sheikh's usual one; '' (not set) when he has none yet.
		function suggest(r) {
			const s = series[r.series], at = s && (!r.sheikh || !s.sheikh || s.sheikh === r.sheikh) && (s.at || {})[r.kind], u = (usual[r.sheikh] || {})[r.kind];
			r.dup = false; r.act = 'skip'; r.note = ''; r.deep = 0;
			if (at) Object.assign(r, { root: at[0], folder: at[1], sub: '', set: true, from: 'series' });
			else if (u) Object.assign(r, { root: u[0], folder: (r.sub0 && u[2]) || u[1], sub: r.sub0, set: true, from: 'usual' });
			else Object.assign(r, { root: br.at().root, folder: '', sub: r.sub0, set: false, from: '' });
		}
		function why(r) {
			if (ONE) return '';
			if (r.byHand) return '';
			if (r.sheikh) return WHY[r.why] || '';
			return r.maybe.length ? 'الاسم يحتمل أكثر من شيخ، اختر' : 'لم يُعرف، اختر الشيخ';
		}
		function state(r) {
			if (r.done) return `<span class="ok"><i class="ti ti-check"></i>رُفع</span>${r.url ? `<button type="button" class="tve-btn icon" data-copy title="نسخ الرابط" aria-label="نسخ الرابط"><i class="ti ti-link"></i></button>` : ''}`;
			if (r.err) return `<span class="bad">${esc(r.err)}</span>`;
			if (r.part != null) return `<span class="tvd-bar"><span style="width:${r.part}%"></span></span><small>${r.part}%</small>`;
			if (!okType(r)) return '<span class="bad">نوع لا يُقبل هنا</span>';
			if (!r.set) return '<span class="warn">اختر المجلد</span>';
			if (r.dup) return `<select data-act aria-label="موجود بالاسم نفسه"><option value="skip"${r.act === 'skip' ? ' selected' : ''}>موجود: يُترك</option><option value="both"${r.act === 'both' ? ' selected' : ''}>موجود: يُرفع باسم آخر</option>${D.canReplace && r.dup !== 'list' ? `<option value="replace"${r.act === 'replace' ? ' selected' : ''}>موجود: يحل محله</option>` : ''}</select>`;
			return `<small>${r.note || (r.from === 'series' ? 'مجلد السلسلة' : r.from === 'usual' ? 'المجلد المعتاد' : '')}</small>`;
		}
		function rowHTML(r) {
			const opts = r.maybe.length && !r.sheikh ? SK.filter(s => r.maybe.includes(s.id)).concat(SK.filter(s => !r.maybe.includes(s.id))) : SK;
			return `<div class="tvd-row${r.done ? ' done' : ''}${!r.on ? ' off' : ''}" data-i="${r.i}" role="listitem">
				<input type="checkbox" data-on${r.on ? ' checked' : ''}${r.done || busy ? ' disabled' : ''} aria-label="تحديد ${esc(r.file.name)}">
				<div class="nm"><i class="ti ${ICON[r.kind]}"></i><b title="${esc(r.file.name)}"><bdi>${esc(r.file.name)}</bdi></b><small>${F.mb(r.file.size)}${series[r.series] ? ` · سلسلة «${esc(series[r.series].name)}»` : ''}</small></div>
				${ONE ? '' : `<div class="sk"><select data-sk aria-label="الشيخ"${r.done || busy ? ' disabled' : ''}><option value="0">— اختر الشيخ —</option>${opts.map(s => `<option value="${s.id}"${s.id === r.sheikh ? ' selected' : ''}>${esc(skName(s))}</option>`).join('')}</select><small class="${r.sheikh || r.byHand ? '' : 'warn'}">${why(r)}</small></div>`}
				<div class="to"><div class="in"><input type="text" dir="ltr" data-path value="${esc(r.folder)}" placeholder="اكتب المجلد أو اختره" aria-label="المجلد"${r.done || busy ? ' disabled' : ''}><button type="button" class="tve-btn icon" data-browse title="اختيار المجلد" aria-label="اختيار المجلد"${r.done || busy ? ' disabled' : ''}><i class="ti ti-folder-open"></i></button></div>
					<small><i class="ti ${r.root ? 'ti-server' : 'ti-world'}"></i>${esc(accName(r.root))}${r.set && !r.folder ? ' · المجلد الرئيسي' : ''}${r.sub ? ` · داخله <bdi>${esc(r.sub)}</bdi>${r.done || busy ? '' : ' <button type="button" data-nosub title="بلا هذا المجلد" aria-label="بلا هذا المجلد"><i class="ti ti-x"></i></button>'}` : ''}</small></div>
				<div class="st">${state(r)}</div></div>`;
		}
		function sum() {
			const left = rows.filter(r => !r.done), go = rows.filter(ready), bad = left.filter(r => r.on && okType(r) && !r.set).length, dups = left.filter(r => r.on && r.dup && r.act === 'skip').length;
			$('.tvd-sum').textContent = [files(rows.length), left.length < rows.length ? `رُفع ${rows.length - left.length}` : '', bad ? `${bad} تحتاج اختيار المجلد` : '', dups ? `${dups} موجودة بالاسم نفسه وتُترك` : ''].filter(Boolean).join(' · ');
			$('[data-go]').innerHTML = `<i class="ti ti-upload"></i>${go.length ? `رفع الجاهز (${go.length})` : 'رفع'}`;
			$('[data-go]').disabled = busy || !go.length;
			$('[data-stop]').hidden = !busy;
			['[data-bsk]', '[data-bpath]', '[data-bdup]', '[data-brem]', '[data-clear]', '[data-all]'].forEach(s => { const b = $(s); if (b) b.disabled = busy; });
			$('[data-bdup]').hidden = !left.some(r => r.dup);
			const all = $('[data-all]'), on = left.filter(r => r.on).length; all.checked = !!on && on === left.length; all.indeterminate = on > 0 && on < left.length;
			$('.tvd-box').hidden = !rows.length;
		}
		const paint = () => { listEl.innerHTML = rows.map(rowHTML).join(''); sum(); };
		const again = r => { const e = el(r); if (e) e.outerHTML = rowHTML(r); };

		async function take(list) {
			if (busy || !list.length) return;
			const my = ++seq; busy = true; zone.classList.add('work');
			const note = zone.querySelector('small'), was = note.innerHTML;
			try {
				const facts = [];
				for (let i = 0; i < list.length; i += 300) {
					note.textContent = `جارٍ التعرف على الملفات: ${i + 1} من ${list.length}…`;
					const part = list.slice(i, i + 300), t = [];
					for (let j = 0; j < part.length; j += 12) t.push(...await Promise.all(part.slice(j, j + 12).map(x => tags(x.file))));
					const r = await api({ path: '/tawhed/v1/files/place', method: 'POST', data: { root: br.at().root, files: part.map((x, k) => Object.assign({ name: x.file.name, dir: x.dir }, t[k])) } });
					if (my !== seq) return;
					Object.assign(usual, r.usual); Object.assign(series, r.series);
					facts.push(...r.rows);
				}
				// A folder that only gathers several sheikhs' files («للرفع/…») is not made among theirs.
				const tops = new Map();
				facts.forEach((f, k) => { const t = list[k].dir.split('/')[0]; if (t && f.sheikh) (tops.get(t) || tops.set(t, new Set()).get(t)).add(f.sheikh); });
				facts.forEach((f, k) => { const t = list[k].dir.split('/')[0]; if (t && (tops.get(t) || []).size > 1 && f.sub.split('/')[0] === t) { f.sub = f.sub.split('/').slice(1).join('/'); f.subLat = f.subLat.split('/').slice(1).join('/'); } });
				const base = rows.length ? rows[rows.length - 1].i + 1 : 0;
				const fresh = facts.map((f, k) => { const r = Object.assign({ i: base + k, file: list[k].file, on: true, done: false, part: null, err: '' }, f, { sub0: f.sub }); suggest(r); return r; });
				// The same file dropped twice is one.
				rows.push(...fresh.filter(r => !rows.some(o => !o.done && o.file.name === r.file.name && o.file.size === r.file.size && o.sub0 === r.sub0)));
				// What needs the person first.
				rows.sort((a, b) => (a.set - b.set) || a.i - b.i);
				rows.forEach((r, k) => { r.i = k; });
			} catch (e) { M.toast(e.message || 'تعذّر التعرف على الملفات', true); }
			finally { busy = false; note.innerHTML = was; zone.classList.remove('work'); paint(); }
		}

		const moved = r => { r.dup = false; r.act = 'skip'; r.note = ''; r.err = ''; r.deep = 0; };
		async function browse(list) {
			const f = list[0]; if (!f) return;
			const to = await F.dialog({ mode: 'folder', startRoot: f.root, start: f.folder, chooseLabel: 'الرفع إلى هذا المجلد', title: list.length > 1 ? `مجلد ${files(list.length)}` : `مجلد «${f.file.name}»` });
			if (!to) return;
			list.forEach(r => { moved(r); Object.assign(r, { root: to.root, folder: to.folder, set: true, from: '' }); });
			paint();
		}
		const chosen = () => { const l = rows.filter(r => r.on && !r.done); if (!l.length) M.toast('حدّد ملفات أولًا', true); return l; };

		host.addEventListener('click', e => {
			const b = e.target.closest('button'); if (!b) return;
			if (b.matches('[data-pick]')) return $('[data-f]').click();
			if (b.matches('[data-pickdir]')) return $('[data-d]').click();
			if (b.matches('[data-stop]')) { stop = true; b.disabled = true; return; }
			const re = b.closest('.tvd-row'), r = re && rows.find(x => x.i === +re.dataset.i);
			if (b.matches('[data-copy]') && r) return navigator.clipboard.writeText(r.url).then(() => M.toast('نُسخ الرابط'), () => window.TawhedAdmin.ask({ title: 'انسخ الرابط', icon: 'ti-copy', ok: 'تم', input: { label: 'المتصفح منع النسخ التلقائي، فانسخه من هنا', value: r.url, dir: 'ltr' } }));
			if (busy) return;
			if (b.matches('[data-browse]') && r) return browse([r]);
			if (b.matches('[data-nosub]') && r) { moved(r); r.sub = ''; again(r); return sum(); }
			if (b.matches('[data-bpath]')) { const l = chosen(); if (l.length) browse(l); return; }
			if (b.matches('[data-brem]')) { const l = chosen(); rows = rows.filter(x => !l.includes(x)); return paint(); }
			if (b.matches('[data-clear]')) { rows = []; return paint(); }
			if (b.matches('[data-go]')) return go();
		});
		host.addEventListener('change', e => {
			const t = e.target;
			if (t.matches('[data-f]')) { const l = [...t.files].map(f => ({ file: f, dir: '' })); t.value = ''; return take(l); }
			if (t.matches('[data-d]')) { const l = [...t.files].filter(f => !hidden(f.webkitRelativePath)).map(f => ({ file: f, dir: f.webkitRelativePath.split('/').slice(0, -1).join('/') })); t.value = ''; return take(l.slice(0, 3000)); }
			if (busy) return;
			if (t.matches('[data-all]')) { rows.forEach(r => { if (!r.done) r.on = t.checked; }); return paint(); }
			const bySheikh = (l, id) => l.forEach(r => { r.sheikh = id; r.byHand = true; r.err = ''; suggest(r); });
			if (t.matches('[data-bsk]')) { const id = +t.value; t.value = ''; if (id) { bySheikh(chosen(), id); paint(); } return; }
			if (t.matches('[data-bdup]')) { const v = t.value; t.value = ''; if (v) { chosen().forEach(r => { if (r.dup) r.act = v === 'replace' && r.dup === 'list' ? 'both' : v; }); paint(); } return; }
			const re = t.closest('.tvd-row'), r = re && rows.find(x => x.i === +re.dataset.i); if (!r) return;
			if (t.matches('[data-on]')) { r.on = t.checked; re.classList.toggle('off', !r.on); }
			else if (t.matches('[data-sk]')) { bySheikh([r], +t.value); again(r); }
			else if (t.matches('[data-path]')) { moved(r); r.folder = t.value.replace(/\\/g, '/').split('/').map(x => x.trim()).filter(x => x && !/^\.+/.test(x)).join('/'); r.set = !!r.folder; r.from = ''; again(r); }
			else if (t.matches('[data-act]')) r.act = t.value;
			sum();
		});

		// The folders are read first: what is there by the same name is shown, and left out unless chosen otherwise.
		async function look(list) {
			const at = new Map(); let found = 0;
			list.forEach(r => { const k = r.root + '|' + join(r.folder, r.subLat && r.sub ? r.subLat : r.sub); (at.get(k) || at.set(k, []).get(k)).push(r); });
			for (const [k, l] of at) {
				const p = k.indexOf('|'), root = k.slice(0, p), path = k.slice(p + 1);
				let names = null;
				try { const d = await F.callAt(root, { path: '/tawhed/v1/files?root=' + encodeURIComponent(root) + '&path=' + encodeURIComponent(path) }, accName(root)); names = new Set((d.files || []).map(x => x.name.toLowerCase())); }
				catch (e) { if (!e.data || e.data.status !== 404) throw e; } // no such folder: it is made
				const mine = new Set();
				// A new folder typed in Arabic is made as the rest of the screen makes them: a Latin name, the Arabic one kept (upload.php, X-Tawhed-Sub).
				if (!names) l.forEach(r => {
					const s = r.folder.split('/'), i = s.findIndex(x => /[^\x20-\x7E]/.test(x)); if (i < 0) return;
					r.sub = join(s.slice(i).join('/'), r.sub); r.subLat = ''; r.folder = s.slice(0, i).join('/'); r.deep = s.length;
				});
				l.forEach(r => {
					const n = lat(r).toLowerCase(), was = r.dup;
					r.note = names ? r.note : 'مجلد جديد يُنشأ';
					r.dup = names && names.has(n) ? 'there' : mine.has(n) ? 'list' : false;
					if (r.dup && !was) { r.act = 'skip'; found++; }
					mine.add(n);
				});
			}
			return found;
		}
		async function go() {
			let list = rows.filter(ready); if (busy || !list.length) return;
			busy = true; stop = false; $('[data-stop]').disabled = false; list.forEach(r => { r.err = ''; }); paint();
			let ok = 0, bad = 0;
			try {
				if (await look(list)) { M.toast('في القائمة ملفات موجودة في مجلداتها بالاسم نفسه. اختر ما يُفعل بها ثم اضغط «رفع».', true); return; }
				for (const r of list) {
					if (stop) break;
					r.part = 0; again(r);
					try {
						const res = await F.upload(r.file, r.folder, { root: r.root, sub: r.sub, replace: r.act === 'replace' && r.dup === 'there', stopped: () => stop, onProgress: (s, t) => {
							r.part = Math.round(s / Math.max(1, t) * 100); const e = el(r); if (e) e.querySelector('.st').innerHTML = state(r); } });
						r.done = true; r.url = res.url || ''; ok++;
						// A sheikh with no usual folder yet: this one from now on.
						const home = r.deep ? String(res.path || '').split('/').slice(0, -1).slice(0, r.deep).join('/') : r.folder; // typed in Arabic: as it was made
						if (r.sheikh && home && !(usual[r.sheikh] || {})[r.kind]) {
							(usual[r.sheikh] = usual[r.sheikh] || {})[r.kind] = [r.root, home];
							api({ path: '/tawhed/v1/files/usual', method: 'POST', data: { sheikh: r.sheikh, kind: r.kind, root: r.root, folder: home } }).catch(() => {});
						}
					} catch (e) { r.err = stop ? 'أُوقف، ويكمل من حيث توقف' : (e.message || 'تعذّر الرفع'); if (!stop) bad++; }
					r.part = null; again(r);
				}
				M.toast((stop ? 'أُوقف الرفع. ' : '') + `رُفع ${files(ok)}` + (bad ? ` · تعذّر ${bad}` : ''), !!bad);
				if (ok) br.reload();
			} catch (e) { M.toast(e.message || 'تعذّر فتح المجلد', true); }
			finally { busy = false; rows.forEach(r => { r.part = null; }); paint(); }
		}

		// The whole screen takes the drop, so a file that misses the area is not opened by the browser in its place.
		const has = e => e.dataTransfer && [...e.dataTransfer.types].includes('Files');
		let over = 0;
		document.addEventListener('dragenter', e => { if (has(e)) { over++; zone.classList.add('over'); } });
		document.addEventListener('dragleave', e => { if (has(e) && --over <= 0) { over = 0; zone.classList.remove('over'); } });
		document.addEventListener('dragover', e => { if (has(e)) e.preventDefault(); });
		document.addEventListener('drop', async e => {
			if (!has(e)) return;
			e.preventDefault(); over = 0; zone.classList.remove('over');
			if (document.querySelector('.tve-modal')) return;
			if (busy || br.busy()) return M.toast('انتظر حتى ينتهي الرفع الجاري', true);
			take(await dropped(e.dataTransfer));
		});
		window.addEventListener('beforeunload', e => { if (busy && rows.some(r => r.part != null)) e.preventDefault(); });
		sum();
	}
	return { attach, tags };
})();
