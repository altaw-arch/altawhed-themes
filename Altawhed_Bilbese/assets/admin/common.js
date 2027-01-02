/* Shared by the theme's dashboard screens: formatting, the agreed sheikh-name format, the surah list,
   and adding a sheikh / category / series from inside any editor without leaving it. */
window.TawhedAdmin = (function () {
	const api = wp.apiFetch;
	const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	// "د/ فلان" or "الشيخ/ فلان", then "(رحمه الله)": title and (رحمه الله) black, the name burgundy.
	const sheikhHTML = s => s ? `<span class="sk-t">${esc(s.title)}</span> <span class="sk-n">${esc(s.name)}</span>${s.late ? ' <span class="sk-r">(رحمه الله)</span>' : ''}` : '';
	const sheikhText = s => s ? `${s.title} ${s.name}${s.late ? ' (رحمه الله)' : ''}` : '';
	const initials = name => String(name || '').split(' ').slice(0, 2).map(w => w[0] || '').join(' ');
	const sheikhItem = s => ({ value: String(s.id), html: sheikhHTML(s), text: sheikhText(s), img: s.photo || '', initials: initials(s.name), count: s.count });
	const pad = n => String(n).padStart(2, '0');
	const fmtDur = s => { s = Math.round(+s || 0); if (!s) return ''; const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return h ? h + ':' + pad(m) + ':' + pad(x) : m + ':' + pad(x); };
	const parseDur = t => (t || '').trim().split(':').reduce((a, v) => a * 60 + (+v || 0), 0);
	const fmtSize = b => { b = +b || 0; if (!b) return ''; return b >= 1048576 ? (b / 1048576).toFixed(1).replace(/\.0$/, '') + ' م.ب' : Math.max(1, Math.round(b / 1024)) + ' ك.ب'; };
	const SURAHS = ['الفاتحة','البقرة','آل عمران','النساء','المائدة','الأنعام','الأعراف','الأنفال','التوبة','يونس','هود','يوسف','الرعد','إبراهيم','الحجر','النحل','الإسراء','الكهف','مريم','طه','الأنبياء','الحج','المؤمنون','النور','الفرقان','الشعراء','النمل','القصص','العنكبوت','الروم','لقمان','السجدة','الأحزاب','سبأ','فاطر','يس','الصافات','ص','الزمر','غافر','فصلت','الشورى','الزخرف','الدخان','الجاثية','الأحقاف','محمد','الفتح','الحجرات','ق','الذاريات','الطور','النجم','القمر','الرحمن','الواقعة','الحديد','المجادلة','الحشر','الممتحنة','الصف','الجمعة','المنافقون','التغابن','الطلاق','التحريم','الملك','القلم','الحاقة','المعارج','نوح','الجن','المزمل','المدثر','القيامة','الإنسان','المرسلات','النبأ','النازعات','عبس','التكوير','الانفطار','المطففين','الانشقاق','البروج','الطارق','الأعلى','الغاشية','الفجر','البلد','الشمس','الليل','الضحى','الشرح','التين','العلق','القدر','البينة','الزلزلة','العاديات','القارعة','التكاثر','العصر','الهمزة','الفيل','قريش','الماعون','الكوثر','الكافرون','النصر','المسد','الإخلاص','الفلق','الناس'];

	// The theme's own media window («الوسائط», assets/admin/media.js) when loaded; WordPress's otherwise.
	function pickMedia(opts, onPick) {
		if (window.TawhedMedia) { window.TawhedMedia.pick(opts || {}).then(a => { if (a) onPick(a); }); return; }
		const frame = wp.media(Object.assign({ multiple: false, button: { text: 'اختيار' } }, opts));
		frame.on('select', () => onPick(frame.state().get('selection').first().toJSON()));
		frame.open();
	}

	/* A question in the dashboard's own look, in place of the browser's windows (owner, 26 Dec 2026).
	   ask({ title, text, ok, danger, icon }) → Promise: true, or false when closed.
	   With input: { label, value, type, dir, hint, check(v) → '' or what is wrong } → the text written, or null when closed. */
	function ask({ title, text = '', ok = 'تأكيد', danger = false, icon = '', input = null }) {
		return new Promise(resolve => {
			const box = document.createElement('div'), prev = document.activeElement;
			box.className = 'tve tve-modal tva-modal'; box.dir = 'rtl';
			box.innerHTML = `<div class="tve-dialog tva" role="${input ? 'dialog' : 'alertdialog'}" aria-modal="true" aria-labelledby="tvaH">
				<div class="tva-h${danger ? ' danger' : ''}"><i class="ti ${icon || (danger ? 'ti-trash' : input ? 'ti-pencil' : 'ti-help-circle')}" aria-hidden="true"></i><h2 id="tvaH">${esc(title)}</h2></div>
				${String(text || '').split('\n').filter(Boolean).map(l => `<p class="tva-t">${esc(l)}</p>`).join('')}
				${input ? `<label class="f">${esc(input.label || '')}<input type="${input.type || 'text'}" dir="${input.dir || 'auto'}" autocomplete="off" value="${esc(input.value || '')}"></label>${input.hint ? `<p class="hint">${esc(input.hint)}</p>` : ''}<p class="err" data-err role="alert"></p>` : ''}
				<div class="tve-row end"><button type="button" class="tve-btn" data-x>إلغاء</button><button type="button" class="tve-btn ${danger ? 'tva-danger' : 'pri'}" data-ok><i class="ti ${danger ? 'ti-trash' : 'ti-check'}"></i>${esc(ok)}</button></div></div>`;
			document.body.appendChild(box);
			const q = s => box.querySelector(s), inp = q('input');
			const done = v => { box.remove(); document.removeEventListener('keydown', key, true); if (prev && prev.focus) prev.focus(); resolve(v); };
			const no = () => done(input ? null : false);
			const yes = () => {
				if (!input) return done(true);
				const v = input.type === 'password' ? inp.value : inp.value.trim(), bad = !v ? 'اكتبه أولًا.' : input.check ? input.check(v) : '';
				if (bad) { q('[data-err]').textContent = bad; inp.focus(); return; }
				done(v);
			};
			// Keys stay in this window: Escape closes it alone, Tab goes round its own buttons.
			const key = e => {
				if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); no(); }
				else if (e.key === 'Enter' && e.target === inp) { e.preventDefault(); yes(); }
				else if (e.key === 'Tab') { const f = [...box.querySelectorAll('input,button')], i = f.indexOf(document.activeElement); e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus(); }
			};
			document.addEventListener('keydown', key, true);
			box.addEventListener('mousedown', e => { if (e.target === box) no(); });
			q('[data-x]').onclick = no; q('[data-ok]').onclick = yes;
			if (inp) { inp.focus(); inp.select(); } else q(danger ? '[data-x]' : '[data-ok]').focus();
		});
	}
	// Something that failed, said at the foot of the screen (the browser's alert before).
	function say(text, bad = true) {
		let el = document.getElementById('tvaSay');
		if (!el) { el = document.createElement('div'); el.id = 'tvaSay'; el.className = 'tva-say'; el.dir = 'rtl'; el.setAttribute('role', 'alert'); document.body.appendChild(el); }
		el.textContent = text; el.classList.toggle('bad', bad); el.classList.add('show');
		clearTimeout(el._t); el._t = setTimeout(() => el.classList.remove('show'), 6000);
	}

	// A small dialog for adding a term from inside an editor. kind: sheikh | cat | series.
	function addTermDialog(kind, taxonomy, onAdded) {
		const titles = { sheikh: 'إضافة شيخ', cat: 'إضافة تصنيف', series: 'إضافة سلسلة', riwaya: 'إضافة رواية' };
		const box = document.createElement('div');
		box.className = 'tve tve-modal'; box.dir = 'rtl';
		box.innerHTML = `<div class="tve-dialog" role="dialog" aria-modal="true" aria-label="${titles[kind]}">
			<h2>${titles[kind]}</h2>
			<label class="f">${kind === 'sheikh' ? 'الاسم (بدون «الشيخ» أو «د/»)' : 'الاسم'}<input type="text" data-k="name"></label>
			${kind === 'sheikh' ? `<label class="f">اللقب<select data-k="title"><option value="sheikh">الشيخ/</option><option value="dr">د/ (دكتور)</option><option value="none">بلا لقب</option></select></label>
				<label class="tve-toggle"><input type="checkbox" data-k="late"> (رحمه الله)</label>
				<div class="tve-row"><button type="button" class="tve-btn" data-photo><i class="ti ti-photo"></i>صورة الشيخ</button><span class="hint" data-photo-name></span></div>` : ''}
			${kind === 'series' ? `<label class="f">التخصص في ${esc((window.TAWHED_W || {}).series || 'المنصة العلمية')}<select data-k="topic"><option value="">بدون تخصص (يظهر في «أخرى»)</option>${(((window.TAWHED_S || {}).topics) || []).map(t => `<option>${esc(t)}</option>`).join('')}</select></label>
				<div class="tve-row"><button type="button" class="tve-btn" data-photo><i class="ti ti-photo"></i>صورة السلسلة</button><span class="hint" data-photo-name></span></div>` : ''}
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-cancel>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>إضافة</button></div>
		</div>`;
		document.body.appendChild(box);
		const q = s => box.querySelector(s);
		let photo = '';
		const close = () => box.remove();
		q('[data-k="name"]').focus();
		q('[data-cancel]').onclick = close;
		box.addEventListener('click', e => { if (e.target === box) close(); });
		box.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
		const pb = q('[data-photo]');
		if (pb) pb.onclick = () => pickMedia({ title: 'اختيار صورة', library: { type: 'image' } }, a => { photo = a.url; q('[data-photo-name]').textContent = a.filename || 'تم اختيار الصورة'; });
		q('[data-save]').onclick = async () => {
			const name = q('[data-k="name"]').value.trim().replace(/^(الشيخ|د)\s*\/\s*/, '');
			if (!name) { q('[data-err]').textContent = 'اكتب الاسم'; return; }
			const data = { name };
			if (kind === 'sheikh') data.meta = { tawhed_title: q('[data-k="title"]').value, tawhed_late: q('[data-k="late"]').checked, tawhed_photo: photo };
			if (kind === 'series') data.meta = { tawhed_topic: q('[data-k="topic"]').value.trim(), tawhed_image: photo };
			q('[data-save]').disabled = true;
			try {
				let t;
				try { t = await api({ path: '/wp/v2/' + taxonomy, method: 'POST', data }); }
				catch (e) {
					// A series of this name already exists, for another sheikh (owner, 13 Dec 2026): the same name, a distinct address.
					if (kind !== 'series' || e.code !== 'term_exists') throw e;
					t = await api({ path: '/wp/v2/' + taxonomy, method: 'POST', data: Object.assign({}, data, { slug: 'series-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5) }) });
				}
				close();
				if (kind === 'sheikh') onAdded({ id: t.id, title: { dr: 'د/', none: '' }[data.meta.tawhed_title] ?? 'الشيخ/', name, late: data.meta.tawhed_late, photo, dr: data.meta.tawhed_title === 'dr', count: 0 });
				else if (kind === 'series') onAdded({ id: t.id, name, count: 0, image: photo, topic: data.meta.tawhed_topic });
				else onAdded({ id: t.id, name, count: 0, parent: 0 });
			} catch (e) {
				q('[data-save]').disabled = false;
				q('[data-err]').textContent = e.code === 'term_exists' ? 'هذا الاسم موجود بالفعل.' : 'تعذّرت الإضافة: ' + (e.message || '');
			}
		};
	}

	const HMONTHS = ['محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'];
	// A magazine issue's name: «عدد محرم 1447 هـ».
	const hijriYear = v => (String(v || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).match(/1[3-5]\d\d/) || [''])[0];
	const issueName = (month, year) => HMONTHS[month - 1] && hijriYear(year) ? `عدد ${HMONTHS[month - 1]} ${hijriYear(year)} هـ` : '';
	// A magazine issue's month and year from its file's name («ramadan1447.pdf», «gomadaa5era1447.pdf», «rabe3a5ar1448.pdf»,
	// «رجب-1447.pdf») → { month, year } or null (owner's request, 11 Dec 2026).
	const MONTH_RX = [/محرم|m[ou]h?ar+[ae]m/, /صفر|safar|sfr/, null, null, null, null, /رجب|ra[gj]+a?b/, /شعبان|sh?a(3|')?a?ba?n/, /رمضان|rama?[dz]h?a?n/, /شوال|shaw+a?l/, /القعد|qe?(3|')?a?d|ka?3da|kade?a/, /الحج|h[aie]?[jg]+a/];
	function issueFromFile(url) {
		let s = '';
		try { s = decodeURIComponent(String(url || '').split('?')[0].split('/').pop()); } catch (_) { s = String(url || '').split('/').pop(); }
		s = s.replace(/\.[a-z0-9]+$/i, '').replace(/[_-]+/g, ' ').toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
		const y = hijriYear(s), t = s.replace(/\d{3,}/g, ' ');
		const second = /اخر|ثاني|a?a(kh|5)[aie]?r|th?an[iy]|san[iy]|2/;
		let m = 0, hit;
		if ((hit = /جماد|[jg][ou]?m+a+d/.exec(t))) m = second.test(t.slice(hit.index + hit[0].length)) ? 6 : 5;
		else if ((hit = /ربيع|rabi|rabe|rbi/.exec(t))) m = second.test(t.slice(hit.index + hit[0].length)) ? 4 : 3;
		else m = MONTH_RX.findIndex(rx => rx && rx.test(t)) + 1;
		return m ? { month: m, year: y } : null;
	}
	// PDF files, opened with PDF.js (loaded only when needed). A file on this site, or on a host that lets the browser read it,
	// is read directly. A file on another host that does not (the magazine's files on ansarelsonna.com) is read through this site
	// in pieces (tawhed/v1/pdf-range): only the parts PDF.js needs, a few hundred KB for the first page, never the whole file.
	let pdfLib = null;
	const loadPdfJs = () => pdfLib || (pdfLib = import('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.min.mjs').then(m => {
		m.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.4.168/pdf.worker.min.mjs'; return m; }, e => { pdfLib = null; throw e; }));
	const timeout = (p, ms, msg) => Promise.race([p, new Promise((_, no) => setTimeout(() => no(new Error(msg)), ms))]);
	async function pdfPiece(url, start, end) {
		const r = await api({ path: `/tawhed/v1/pdf-range?url=${encodeURIComponent(url)}&start=${start}&end=${end}`, parse: false });
		return { total: +r.headers.get('X-Tawhed-Total') || 0, data: new Uint8Array(await r.arrayBuffer()) };
	}
	async function openPdf(url) {
		const lib = await loadPdfJs();
		let here = false;
		try { here = new URL(url, location.href).origin === location.origin; } catch (_) {}
		if (!here) {
			// Through this site in pieces (a direct read from another host is refused by most hosts).
			const first = await pdfPiece(url, 0, 262143);
			if (!first.total || !first.data.length) throw new Error('تعذّرت قراءة الملف');
			const tr = new lib.PDFDataRangeTransport(first.total, first.data);
			tr.requestDataRange = (begin, end) => { pdfPiece(url, begin, end - 1).then(x => tr.onDataRange(begin, x.data)).catch(() => {}); };
			const doc = await timeout(lib.getDocument({ range: tr, length: first.total, disableAutoFetch: true, rangeChunkSize: 262144 }).promise, 90000, 'انتهت مهلة قراءة الملف');
			doc.tawhedSize = first.total; // the file's size (PDF.js gives it only once the whole file is read)
			return doc;
		}
		return timeout(lib.getDocument({ url, disableAutoFetch: true }).promise, 90000, 'انتهت مهلة قراءة الملف');
	}
	// The first page as a JPEG picture (the cover), up to 900px wide.
	async function pdfCoverBlob(doc) {
		const page = await doc.getPage(1), vp0 = page.getViewport({ scale: 1 }), scale = Math.min(2, 900 / vp0.width), vp = page.getViewport({ scale });
		const c = document.createElement('canvas'); c.width = vp.width; c.height = vp.height;
		await timeout(page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise, 90000, 'انتهت مهلة رسم الصفحة');
		return new Promise(r => c.toBlob(r, 'image/jpeg', 0.85));
	}

	/* A recitation's title read: its surahs (one or more), its kind and its narration. Shared by the import and
	   «مراجعة المسودات». A surah counts only where the title says so: after «سورة / سورتي / سور», chained to one
	   already found («الفاتحة والبقرة»), or at the title's start. So «من صلاة الفجر» is not سورة الفجر.
	   kind: '' a surah · mixed (a recitation of no one surah) · dua · null (not understood). riwaya: '' = حفص. */
	const RIWAYAT = [['قالون عن نافع', ['قالون']], ['ورش عن نافع', ['ورش']], ['البزي عن ابن كثير', ['البزي']], ['قنبل عن ابن كثير', ['قنبل']],
		['الدوري عن أبي عمرو', ['الدوري عن ابي عمرو']], ['السوسي عن أبي عمرو', ['السوسي']], ['هشام عن ابن عامر', ['هشام عن ابن عامر']], ['ابن ذكوان عن ابن عامر', ['ابن ذكوان']],
		['شعبة عن عاصم', ['شعبه']], ['خلف عن حمزة', ['خلف عن حمزه']], ['خلاد عن حمزة', ['خلاد']], ['أبو الحارث عن الكسائي', ['ابو الحارث']],
		['الدوري عن الكسائي', ['الدوري عن الكسائي']], ['ابن وردان عن أبي جعفر', ['ابن وردان']], ['ابن جماز عن أبي جعفر', ['ابن جماز']], ['رويس عن يعقوب', ['رويس']],
		['روح عن يعقوب', ['روح عن يعقوب']], ['إسحاق عن خلف', ['اسحاق عن خلف']], ['إدريس عن خلف', ['ادريس عن خلف']]];
	const nrm = s => String(s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[«»"“”()\[\]:؛.!؟?]/g, ' ').replace(/[،,\-–_/]/g, ' , ').replace(/\s+/g, ' ').trim();
	const SN = SURAHS.map((n, i) => [nrm(n).split(' '), i + 1]).sort((a, b) => b[0].length - a[0].length);
	function recDetect(title) {
		const w = nrm(title).split(' ').filter(Boolean), found = [];
		const LEAD = ['سوره', 'سورتي', 'سور', 'سورتا'], LINK = [',', 'و', 'ثم', 'الي', 'حتي'], SKIP = ['من', 'اخر', 'اول', 'اواخر', 'اوائل', 'خواتيم', 'بدايه', 'مطلع', 'الايات', 'ايات', 'الايه', 'ايه', 'تلاوه', 'تلاوات', 'قراءه'];
		let lastEnd = -10;
		for (let i = 0; i < w.length; i++) {
			const tok = w[i], withWaw = /^و./.test(tok) && !SN.some(([s]) => s[0] === tok);
			for (const [s, n] of SN) {
				const first = withWaw ? tok.slice(1) : tok;
				if (first !== s[0] || !s.every((x, k) => k === 0 || w[i + k] === x)) continue;
				// What comes before: «سورة», a link to the last surah found, or the start of the title (fillers aside).
				let j = i - 1, wawSkip = false;
				while (j >= 0 && (SKIP.includes(w[j]) || SKIP.includes(w[j].replace(/^و/, '')) || /^\d+$/.test(w[j]))) { if (/^و./.test(w[j]) && !SKIP.includes(w[j])) wawSkip = true; j--; }
				const lead = j >= 0 && LEAD.includes(w[j]);
				const chained = lastEnd >= 0 && (withWaw || wawSkip || (j >= 0 && LINK.includes(w[j]))) && i - lastEnd <= 4; // «والبقرة», «وآخر البقرة»
				const start = j < 0;
				if ((lead || chained || start) && (s.join('').length > 1 || lead)) { if (!found.includes(n)) found.push(n); lastEnd = i + s.length - 1; i += s.length - 1; }
				break;
			}
		}
		const t = ' ' + w.join(' ') + ' ';
		let riwaya = '';
		for (const [name, keys] of RIWAYAT) if (keys.some(k => t.includes(' ' + nrm(k) + ' ') || t.includes(' برواي ' + nrm(k) + ' ') || t.includes(' ب' + nrm(k) + ' '))) { riwaya = name; break; }
		let kind = null;
		if (found.length) kind = '';
		else if (/دعاء|قنوت|ختم القران/.test(t)) kind = 'dua';
		else if (/تلاو|قراءه|ربع|جزء|حزب|تراويح|قيام|تهجد|صلاه|خاشع|منوع|مقطع/.test(t)) kind = 'mixed';
		return { surahs: found, kind, riwaya };
	}

	// ---------- A section's titles, searched in this browser (owner, 13 Dec 2026) ----------
	// Letters that differ only in writing count as one (marks, أ إ آ ٱ ا, ة ه, ى ي, ؤ و, ئ ي); punctuation counts as a space.
	const normAr = s => String(s || '').replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
		.replace(/ؤ/g, 'و').replace(/ئ/g, 'ي').toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
	// A word without its «ال» («وال», «بال», «فال», «كال», «لل») or its «و»: «صلا» finds «الصلاة», «أحكام» finds «وأحكامها».
	const bareW = w => w.replace(/^(وال|بال|فال|كال|ال|لل)(?=..)/, '').replace(/^و(?=...)/, '');
	const titleCache = {};
	// Each item: [id, title, status, date, people ids, series ids, category ids]; names: { term id: name }. Kept for the page.
	function titleIndex(section, fresh) {
		if (fresh || !titleCache[section]) {
			titleCache[section] = api({ path: '/tawhed/v1/titles/' + encodeURIComponent(section) }).then(r => {
				r.items.forEach(it => { it.n = normAr(it[1]); it.w = it.n.split(' '); it.b = it.w.map(bareW); });
				return r;
			});
			titleCache[section].catch(() => { delete titleCache[section]; });
		}
		return titleCache[section];
	}
	// How near a title is to what was typed (lower is nearer; -1: not a match). The same title; then one that starts with
	// it; then each typed word starts a word of the title, in order, then in any order; then each is somewhere inside.
	// The last word may be unfinished.
	function rankTitle(it, q, qw) {
		if (it.n === q) return 0;
		if (it.n.startsWith(q) || it.b.join(' ').startsWith(qw.map(bareW).join(' '))) return 1;
		let inside = 0, last = -1, ordered = true;
		for (const w of qw) {
			const wb = bareW(w), k = it.w.findIndex((x, i) => x.startsWith(w) || it.b[i].startsWith(wb));
			if (k >= 0) { if (k < last) ordered = false; last = k; continue; }
			if (it.n.includes(w)) { inside++; continue; }
			return -1;
		}
		return inside ? 4 : ordered ? 2 : 3;
	}
	// The matching items, nearest first; equally near ones stay newest first. keep(item) can narrow them (the filters).
	function findTitles(items, typed, keep) {
		const q = normAr(typed);
		if (!q) return [];
		const qw = q.split(' '), out = [];
		items.forEach((it, i) => { if (keep && !keep(it)) return; const r = rankTitle(it, q, qw); if (r >= 0) out.push([r, i, it]); });
		return out.sort((a, b) => a[0] - b[0] || a[1] - b[1]).map(x => x[2]);
	}
	// Titles like one being written (the editor's warning): the same, one that starts with what is written so far, or one
	// sharing most of their words (small words such as «من» and «شرح» aside). skipId: the item being edited.
	const STOPW = new Set(['من', 'في', 'علي', 'الي', 'عن', 'و', 'او', 'ثم', 'مع', 'ما', 'لا', 'هل', 'ان', 'هو', 'هي', 'شرح', 'كتاب', 'درس', 'باب', 'حلقه', 'جزء']);
	function similarTitles(items, typed, skipId, max) {
		const q = normAr(typed);
		if (q.length < 3) return [];
		const qw = [...new Set(q.split(' ').map(bareW).filter(w => w.length > 1 && !STOPW.has(w)))];
		if (!qw.length) return [];
		const out = [];
		items.forEach((it, i) => {
			if (it[0] === skipId) return;
			if (it.n === q) { out.push([0, i, it]); return; }
			if (q.length >= 8 && it.n.startsWith(q)) { out.push([0.05, i, it]); return; } // still being written: the start of one
			const tw = [...new Set(it.b.filter(w => w.length > 1 && !STOPW.has(w)))];
			if (!tw.length) return;
			let hit = 0;
			qw.forEach(w => { if (tw.some(x => x === w || (w.length >= 3 && x.startsWith(w)))) hit++; });
			const share = hit / Math.max(qw.length, tw.length);
			if (qw.length === 1 ? tw.length === 1 && hit === 1 && qw[0].length >= 4 : share >= 0.6) out.push([1 - share, i, it]);
		});
		return out.sort((a, b) => a[0] - b[0] || a[1] - b[1]).slice(0, max || 3).map(x => x[2]);
	}

	return { ask, say, normAr, titleIndex, findTitles, similarTitles, recDetect, openPdf, pdfCoverBlob, api, esc, sheikhHTML, sheikhText, sheikhItem, initials, fmtDur, parseDur, fmtSize, SURAHS, HMONTHS, hijriYear, issueName, issueFromFile, pickMedia, addTermDialog };
})();

// Round photos (sheikhs, the account's avatar…): drawn as the circle's own background, which the browser cuts once with a
// smooth edge, not as a picture inside a rounded box, cut twice with a stepped edge (owner, 11 Dec 2026). Every round
// photo the screens draw, now and later, is changed here.
(() => {
  const isRound = el => {
    const cs = getComputedStyle(el), r = cs.borderTopLeftRadius;
    return /%$/.test(r) ? parseFloat(r) >= 50 : el.offsetWidth > 0 && parseFloat(r) * 2 >= el.offsetWidth - 1;
  };
  const bg = (el, src, fit) => {
    el.style.setProperty('background-image', 'url("' + src.replace(/["\\]/g, '\\$&') + '")', 'important');
    el.style.setProperty('background-size', fit === 'contain' ? 'contain' : 'cover', 'important');
    el.style.setProperty('background-position', 'center ' + (fit === 'contain' ? 'center' : 'top'), 'important');
    el.style.setProperty('background-repeat', 'no-repeat', 'important');
  };
  const fix = img => {
    if (img.dataset.twRound || !img.currentSrc && !img.src || !img.offsetWidth) return;
    const p = img.parentElement, src = img.currentSrc || img.src, fit = getComputedStyle(img).objectFit;
    if (p && p.children.length === 1 && isRound(p) && Math.abs(img.offsetWidth - p.clientWidth) <= 2) {
      img.dataset.twRound = '1'; bg(p, src, fit); img.style.visibility = 'hidden';
    } else if (isRound(img)) {
      img.dataset.twRound = '1';
      const s = document.createElement('span'), cs = getComputedStyle(img);
      s.className = img.className; s.setAttribute('role', 'img'); s.setAttribute('aria-label', img.alt || '');
      s.style.cssText = `display:inline-block;flex:none;width:${cs.width};height:${cs.height};border-radius:50%;vertical-align:middle;margin:${cs.margin};border:${cs.border};box-shadow:${cs.boxShadow}`;
      bg(s, src, fit); img.replaceWith(s);
    }
  };
  let queued = false;
  const run = () => { queued = false; document.querySelectorAll('img:not([data-tw-round])').forEach(img => { if (img.complete && img.naturalWidth) fix(img); else img.addEventListener('load', () => fix(img), { once: true }); }); };
  const later = () => { if (!queued) { queued = true; requestAnimationFrame(run); } };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', later); else later();
  new MutationObserver(later).observe(document.documentElement, { childList: true, subtree: true });
})();
