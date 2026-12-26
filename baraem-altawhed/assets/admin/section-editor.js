/* A section's editor (dashboard), built from the section's description (BARAEM_S).
   Put the link; the editor reads what it can from the file itself (title, duration, picture, pages, cover, size),
   and everything stays editable. Heavy work (reading files, capturing frames, rendering a PDF page) happens in this
   browser, not on the server. */
(function () {
	const D = window.BARAEM_S, A = window.BaraemAdmin, root = document.getElementById('baraem-screen');
	if (!root || !D || !A) return;
	const { api, esc, sheikhHTML, sheikhItem, fmtDur, parseDur, fmtSize, SURAHS, HMONTHS, hijriYear, issueName, pickMedia, addTermDialog } = A;
	const $ = s => root.querySelector(s);
	const sheikhById = id => D.sheikhs.find(s => s.id === +id);
	const catById = id => D.cats.find(c => c.id === +id);
	const RICH = !!D.body[1], BODY_ID = 'tveBody';
	const MEDIA = D.media; // video | audio | pdf | none | av (an optional recording: audio, video or YouTube)
	const OPTIONAL = MEDIA === 'av';

	const state = {
		id: +D.postId || 0, status: 'draft', link: '', info: { kind: 'empty' }, title: '', content: '',
		sheikhs: [], cats: [], series: 0, order: 1, isShort: false, image: 0, imageUrl: '', duration: 0,
		autoThumb: '', autoBlob: null, suggested: null, dirty: false, linkUrl: '', fields: {}, attachments: [],
	};
	Object.keys(D.fields).forEach(k => { state.fields[k] = D.fields[k][1] === 'surahs' ? [] : D.fields[k][1] === 'riwaya' ? 0 : ''; });
	const SURAHS_MULTI = !!(D.fields.baraem_surah && D.fields.baraem_surah[1] === 'surahs');

	// Same rules as the server (inc/links.php), so the badge reacts while typing.
	function detect(url) {
		url = (url || '').trim();
		if (!/^https?:\/\/\S+$/i.test(url)) return { kind: url ? 'unknown' : 'empty' };
		const m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/)([\w-]{11})/i);
		if (m) return { kind: 'youtube', youtube_id: m[1], short: /\/shorts\//i.test(url) };
		// A shared Google Drive file (Baraem's episodes were embedded from Drive): played in Drive's own player.
		const g = url.match(/^https?:\/\/(?:drive|docs)\.google\.com\/(?:file\/d\/|open\?(?:.*&)?id=|uc\?(?:.*&)?id=)([\w-]{20,})/i);
		if (g) return { kind: 'drive', drive_id: g[1] };
		const ext = (url.split('?')[0].split('.').pop() || '').toLowerCase();
		if (['mp4', 'webm', 'm3u8', 'mov'].includes(ext)) return { kind: 'video', ext };
		if (['mp3', 'm4a', 'ogg', 'wav', 'aac', 'opus'].includes(ext)) return { kind: 'audio', ext };
		if (ext === 'pdf') return { kind: 'pdf', ext };
		return { kind: 'unknown' };
	}
	// Which kinds of link each section accepts. Audio accepts YouTube too: a talk on a still picture belongs to audio.
	const ACCEPTS = { video: ['youtube', 'video', 'drive'], audio: ['audio', 'youtube', 'drive'], pdf: ['pdf'], none: [], av: ['audio', 'video', 'youtube', 'drive'] };
	const SECTION_OF = { youtube: 'المرئيات', video: 'المرئيات', drive: 'المرئيات', audio: 'الصوتيات', pdf: 'غير هذا الموقع' };
	const accepted = d => ACCEPTS[MEDIA].includes(d.kind);
	const LINK_HELP = {
		video: ['رابط الحلقة', 'ضع رابط يوتيوب، أو رابط ملف على Google Drive (مشارك للجميع)، أو رابط ملف الفيديو', 'https://www.youtube.com/watch?v=...'],
		audio: ['رابط الملف الصوتي', 'ضع رابط الملف الصوتي (mp3 وغيره)، أو رابط يوتيوب أو Google Drive', 'https://.../file.mp3'],
		pdf: ['رابط ملف PDF', 'ضع رابط ملف PDF أو اختره من المكتبة', 'https://.../file.pdf'],
		av: ['تسجيل الجواب (اختياري)', 'إن كان الجواب مسجّلًا: رابط ملف صوتي أو فيديو أو يوتيوب. ويظهر مشغّله في صفحة الاستشارة.', 'https://.../file.mp3'],
	}[MEDIA];

	const fieldInput = (k, [label, input, req]) => {
		const id = 'f_' + k, star = req ? ' <b class="req">*</b>' : '';
		if (input === 'surah' || input === 'hmonth') return `<div class="f"><span>${esc(label)}${star}</span><div id="${id}"></div><span class="err" data-err="${k}"></span></div>`;
		if (input === 'surahs') return `<div class="f"><span>${esc(label)}${star} <small class="hint">سورة أو أكثر: تظهر التلاوة تحت كل سورة منها</small></span><div class="tve-chips" id="tveSurahChips"></div><div id="${id}"></div><span class="err" data-err="${k}"></span></div>`;
		if (input === 'reckind') return `<label class="f">${esc(label)}<select id="${id}" data-field="${k}"><option value="">سورة (أو سور)</option><option value="mixed">تلاوة منوعة (ليست سورة بعينها)</option><option value="dua">دعاء</option></select></label>`;
		if (input === 'riwaya') return `<div class="f"><span>${esc(label)}</span><div class="tve-row tve-nowrap"><div id="${id}" style="flex:1;min-width:0"></div><button type="button" class="tve-btn icon" id="tveAddRiwaya" aria-label="إضافة رواية" title="إضافة رواية"><i class="ti ti-plus"></i></button></div></div>`;
		if (input === 'textarea') return `<label class="f">${esc(label)}${star}<textarea id="${id}" data-field="${k}" class="tall"></textarea><span class="err" data-err="${k}"></span></label>`;
		if (input === 'hyear') return `<label class="f">${esc(label)}${star}<input type="number" id="${id}" data-field="${k}" min="1300" max="1600" step="1" dir="ltr" placeholder="1447"><span class="err" data-err="${k}"></span></label>`;
		if (input === 'size') return `<label class="f">${esc(label)}<input type="text" id="${id}" data-field="${k}" readonly placeholder="يُقرأ من الملف تلقائيًا"></label>`;
		return `<label class="f">${esc(label)}${star}<input type="${input === 'number' ? 'number' : 'text'}" id="${id}" data-field="${k}" ${input === 'number' ? 'min="0"' : ''}><span class="err" data-err="${k}"></span></label>`;
	};
	const fieldKeys = Object.keys(D.fields);
	const isQuestion = !!D.fields.baraem_question;

	root.innerHTML = `
	<div class="tve-head">
		<h1 id="tveH"></h1><span class="tve-status" id="tveStatus">مسودة</span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.libraryUrl)}"><i class="ti ti-layout-grid"></i>كل ${esc(D.plural)}</a>
			<a class="tve-btn" id="tveView" target="_blank" style="display:none"><i class="ti ti-external-link"></i>عرض في الموقع</a>
			<button class="tve-btn" id="tveDraft"><i class="ti ti-device-floppy"></i>حفظ كمسودة</button>
			<button class="tve-btn pri" id="tvePublish"><i class="ti ti-send"></i>نشر</button>
			<button class="tve-btn tve-del" id="tveDel" type="button" style="display:none"><i class="ti ti-trash"></i>حذف</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	${D.asker && (D.asker.name || D.asker.contact) ? `<div class="tve-notice ok"><i class="ti ti-user-question"></i>سؤال من نموذج الموقع${D.asker.name ? ' · السائل: <b>' + esc(D.asker.name) + '</b>' : ''}${D.asker.contact ? ' · للتواصل: <b dir="ltr">' + esc(D.asker.contact) + '</b>' : ''} <span class="hint">(لا يُنشر)</span></div>` : ''}
	<div class="tve-grid">
		<div class="tve-col">
			${MEDIA !== 'none' ? `<section class="tve-card${OPTIONAL ? ' tve-fold' : ''}" id="tveMediaCard"><h2${OPTIONAL ? ' id="tveMediaHead" role="button" tabindex="0" aria-expanded="false"' : ''}><i class="ti ti-link"></i>${LINK_HELP[0]}${OPTIONAL ? '<i class="ti ti-chevron-down tve-fold-ar" aria-hidden="true"></i>' : ''}</h2><div class="tve-body">
				<label class="f">${LINK_HELP[1]}<input type="url" id="tveLink" dir="ltr" placeholder="${LINK_HELP[2]}"></label>
				<div class="tve-row"><button type="button" class="tve-btn" id="tveFromLib"><i class="ti ti-photo-video"></i>اختيار من المكتبة</button>
					<button type="button" class="tve-btn" id="tveFiles"><i class="ti ti-folders"></i>ملفات الموقع (المجلدات، والرفع)</button></div>
				<div class="tve-det" id="tveDet"></div>
				<div id="tveSugg"></div>
				<div class="tve-prev${MEDIA === 'audio' ? ' audio' : ''}" id="tvePrev" style="display:none"></div>
				${MEDIA !== 'pdf' ? `<div class="tve-row tve-mid"><label class="f tve-dur">المدة<input type="text" id="tveDur" dir="ltr" placeholder="0:00"></label>
					${MEDIA === 'video' ? '<label class="tve-toggle"><input type="checkbox" id="tveShort"> مقطع قصير</label>' : ''}</div>` : ''}
				<p class="hint" id="tveMediaNote"></p>
			</div></section>` : ''}
			<section class="tve-card"><h2><i class="ti ti-file-text"></i>البيانات</h2><div class="tve-body">
				<label class="f">${isQuestion ? 'عنوان السؤال' : 'العنوان'} <b class="req">*</b><input type="text" id="tveTitle" class="big"><span class="err" id="tveTitleErr"></span></label>
				<div class="tve-similar" id="tveSimilar" hidden aria-live="polite"></div>
				${fieldKeys.filter(k => D.fields[k][1] !== 'size').map(k => fieldInput(k, D.fields[k])).join('')}
				<div class="f"><span>${esc(D.body[0])}</span><textarea id="${BODY_ID}" class="${RICH ? 'rich' : ''}"></textarea></div>
				${fieldKeys.filter(k => D.fields[k][1] === 'size').map(k => fieldInput(k, D.fields[k])).join('')}
			</div></section>
			${D.attach ? `<section class="tve-card"><h2><i class="ti ti-paperclip"></i>المرفقات</h2><div class="tve-body">
				<ul class="tve-att" id="tveAtt"></ul>
				<div class="tve-row"><button type="button" class="tve-btn" id="tveAttLib"><i class="ti ti-upload"></i>إرفاق ملف</button><button type="button" class="tve-btn" id="tveAttUrl"><i class="ti ti-link-plus"></i>إرفاق رابط</button></div>
				<p class="hint">مثل تفريغ الدرس أو ملخصه أو شرائحه. تظهر في صفحة المادة للتحميل.</p>
			</div></section>` : ''}
		</div>
		<div class="tve-col">
			<section class="tve-card"><h2><i class="ti ti-calendar-time"></i>تاريخ النشر</h2><div class="tve-body">
				<label class="f">التاريخ والوقت<input type="datetime-local" id="tveWhen" step="60"></label>
				<p class="hint" id="tveWhenHint"></p>
			</div></section>
			${D.people ? `<section class="tve-card"><h2><i class="ti ti-users"></i>${esc(D.people)}${D.peopleReq ? ' <b class="req">*</b>' : ''}</h2><div class="tve-body">
				<div class="tve-chips" id="tveSheikhChips"></div><div class="tve-pick"><div id="tveSheikh"></div>${D.canTerms ? '<button type="button" class="tve-btn icon" id="tveAddSheikh" title="إضافة اسم جديد" aria-label="إضافة اسم جديد"><i class="ti ti-plus"></i></button>' : ''}</div>
				<span class="err" id="tveSheikhErr"></span><p class="hint" id="tveSheikhHint"></p></div></section>` : ''}
			${D.catTax ? `<section class="tve-card"><h2><i class="ti ti-category"></i>القسم</h2><div class="tve-body">
				<div class="tve-chips" id="tveCatChips"></div><div class="tve-pick"><div id="tveCat"></div>${D.canTerms ? '<button type="button" class="tve-btn icon" id="tveAddCat" title="إضافة قسم جديد" aria-label="إضافة قسم جديد"><i class="ti ti-plus"></i></button>' : ''}</div></div></section>` : ''}
			${D.series ? `<section class="tve-card"><h2><i class="ti ti-list-numbers"></i>المسلسل</h2><div class="tve-body">
				<div class="tve-pick"><div id="tveSeries"></div>${D.canTerms ? '<button type="button" class="tve-btn icon" id="tveAddSeries" title="إضافة مسلسل جديد" aria-label="إضافة مسلسل جديد"><i class="ti ti-plus"></i></button>' : ''}</div>
				<div id="tveOrderWrap" style="display:none;gap:10px">
					<label class="f">رقم الحلقة في المسلسل<input type="number" id="tveOrder" min="1" step="1"></label>
					<ol class="tve-pl" id="tvePl"></ol>
				</div>
				<p class="hint">تظهر الحلقة في صفحة مسلسلها برقمها، وفي صفحة قسمها مع المسلسلات. بلا مسلسل: تظهر في قسمها منفردة.</p>
			</div></section>` : ''}
			${D.image ? `<section class="tve-card"><h2><i class="ti ti-photo"></i>${MEDIA === 'pdf' ? 'الغلاف' : 'صورة المادة'}</h2><div class="tve-body">
				<div class="tve-img${MEDIA === 'pdf' ? ' cover' : ''}" id="tveImg">${MEDIA === 'pdf' ? 'يُستخرج الغلاف من أول صفحة في الملف إن لم يكن له غلاف مصمم.' : 'لم تُختر صورة. الصورة المصممة للحلقة هي التي تظهر في بطاقتها في الموقع.'}</div>
				<div class="tve-row"><button class="tve-btn" id="tvePick"><i class="ti ti-photo-plus"></i>${MEDIA === 'pdf' ? 'اختيار غلاف' : 'اختيار صورة'}</button>
					<button class="tve-btn" id="tveNoImg" style="display:none"><i class="ti ti-x"></i>إزالة</button></div>
			</div></section>` : ''}
		</div>
	</div>`;

	function touch() { state.dirty = true; }
	function notice(html, kind) { $('#tveNotice').innerHTML = html ? `<div class="tve-notice ${kind}">${html}</div>` : ''; if (html) $('#tveNotice').scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
	const setField = (k, v) => { state.fields[k] = v ?? ''; const el = root.querySelector(`[data-field="${k}"]`); if (el) el.value = D.fields[k][1] === 'size' ? fmtSize(v) : (v ?? ''); };

	// Main text: rich text for answers and articles, plain otherwise.
	let richReady = false;
	if (RICH && window.wp && wp.editor && wp.editor.initialize) {
		wp.editor.initialize(BODY_ID, {
			tinymce: { wpautop: true, directionality: 'rtl', toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignright,aligncenter,link,unlink,undo,redo', height: 320,
				setup: ed => ed.on('input change keyup', touch) },
			quicktags: false, mediaButtons: false,
		});
		richReady = true;
	}
	const getBody = () => richReady && window.tinymce && tinymce.get(BODY_ID) ? wp.editor.getContent(BODY_ID) : ($('#' + BODY_ID) ? $('#' + BODY_ID).value : '');
	const setBody = html => { if (richReady && window.tinymce && tinymce.get(BODY_ID)) tinymce.get(BODY_ID).setContent(html || ''); else $('#' + BODY_ID).value = html || ''; };
	if (!RICH) $('#' + BODY_ID).addEventListener('input', touch);

	// People, categories, series: chips added from a searchable picker, plus "+" to add a new one here.
	let sheikhCombo = null, catCombo = null, seriesCombo = null, surahCombo = null, monthCombo = null;
	const sheikhItems = () => [{ value: '0', label: 'إضافة: ' + (D.people || '').replace(/\s*\(.*\)$/, '') }].concat(D.sheikhs.map(sheikhItem));
	const catItems = () => [{ value: '0', label: 'اختر القسم' }].concat(D.cats.map(c => ({ value: String(c.id), label: c.name, count: c.count })));
	const seriesItems = () => [{ value: '0', label: 'بلا مسلسل (حلقة منفردة)' }].concat(D.seriesList.map(s => ({ value: String(s.id), label: s.name, count: s.count, img: s.image || undefined })));
	function addTo(list, id) { id = +id; if (id && !state[list].includes(id)) { state[list].push(id); paintChips(); touch(); } }
	function paintChips() {
		if (D.people) {
			$('#tveSheikhChips').innerHTML = state.sheikhs.map(id => { const s = sheikhById(id); return s ? `<span class="tve-chip">${s.photo ? `<img src="${esc(s.photo)}" alt="">` : ''}<span>${sheikhHTML(s)}</span><button type="button" data-rm="sheikhs" data-id="${id}" aria-label="إزالة"><i class="ti ti-x"></i></button></span>` : ''; }).join('');
			sheikhCombo.set('0');
		}
		if (D.catTax) {
			$('#tveCatChips').innerHTML = state.cats.map(id => { const c = catById(id); return c ? `<span class="tve-chip"><span>${esc(c.name)}</span><button type="button" data-rm="cats" data-id="${id}" aria-label="إزالة"><i class="ti ti-x"></i></button></span>` : ''; }).join('');
			catCombo.set('0');
		}
	}
	root.addEventListener('click', e => { const b = e.target.closest('[data-rm]'); if (!b) return; state[b.dataset.rm] = state[b.dataset.rm].filter(x => x !== +b.dataset.id); paintChips(); touch(); });
	if (D.people) {
		sheikhCombo = BaraemCombo.create($('#tveSheikh'), { placeholder: 'ابحث عن اسم', items: sheikhItems(),
			onChange: v => { addTo('sheikhs', v); $('#tveSheikhErr').textContent = ''; $('#tveSheikhHint').textContent = ''; } });
		$('#tveAddSheikh') && ($('#tveAddSheikh').onclick = () => addTermDialog('sheikh', 'baraem_sheikh', s => { D.sheikhs.push(s); sheikhCombo.setItems(sheikhItems()); addTo('sheikhs', s.id); }));
	}
	if (D.catTax) {
		catCombo = BaraemCombo.create($('#tveCat'), { placeholder: 'ابحث عن قسم', items: catItems(), onChange: v => addTo('cats', v) });
		$('#tveAddCat') && ($('#tveAddCat').onclick = () => addTermDialog('cat', D.catTax, c => { D.cats.push(c); catCombo.setItems(catItems()); addTo('cats', c.id); }));
	}
	if (D.series) {
		seriesCombo = BaraemCombo.create($('#tveSeries'), { placeholder: 'ابحث عن مسلسل', items: seriesItems(), onChange: v => { state.series = +v; touch(); loadPlaylist(true); } });
		$('#tveAddSeries') && ($('#tveAddSeries').onclick = () => addTermDialog('series', 'baraem_series', s => { D.seriesList.push(s); seriesCombo.setItems(seriesItems()); seriesCombo.set(String(s.id)); state.series = s.id; touch(); loadPlaylist(true); }));
	}
	// A recitation: its surahs as chips (one or more), the title following them until the editor writes their own.
	let autoRecTitle = '', riwayaCombo = null;
	const recTitle = () => state.fields.baraem_surah.length ? 'سورة ' + state.fields.baraem_surah.map(n => SURAHS[n - 1]).join(' و') : '';
	function paintSurahs() {
		if (!SURAHS_MULTI) return;
		$('#tveSurahChips').innerHTML = state.fields.baraem_surah.map(n => `<span class="tve-chip"><span>${n}. سورة ${esc(SURAHS[n - 1])}</span><button type="button" data-rmsurah="${n}" aria-label="إزالة"><i class="ti ti-x"></i></button></span>`).join('');
	}
	const followRecTitle = () => { const t = recTitle(); if (!state.title.trim() || state.title === autoRecTitle || /^سورة /.test(state.title) && state.title === autoRecTitle) { state.title = t; $('#tveTitle').value = t; } autoRecTitle = t; };
	if (SURAHS_MULTI) {
		surahCombo = BaraemCombo.create($('#f_baraem_surah'), { placeholder: 'ابحث عن سورة',
			items: [{ value: '0', label: 'إضافة سورة' }].concat(SURAHS.map((n, i) => ({ value: String(i + 1), label: `${i + 1}. سورة ${n}` }))),
			onChange: v => {
				if (!+v) return;
				if (!state.fields.baraem_surah.includes(+v)) state.fields.baraem_surah.push(+v);
				surahCombo.set('0'); paintSurahs(); followRecTitle(); touch(); root.querySelector('[data-err="baraem_surah"]').textContent = '';
			} });
		root.addEventListener('click', e => { const b = e.target.closest('[data-rmsurah]'); if (!b) return; state.fields.baraem_surah = state.fields.baraem_surah.filter(n => n !== +b.dataset.rmsurah); paintSurahs(); followRecTitle(); touch(); });
	}
	if (D.fields.baraem_riwaya) {
		const riwayaItems = () => [{ value: '0', label: 'حفص عن عاصم (الافتراضية)' }].concat((D.riwayat || []).map(r => ({ value: String(r.id), label: r.name })));
		riwayaCombo = BaraemCombo.create($('#f_baraem_riwaya'), { placeholder: 'ابحث عن رواية', items: riwayaItems(), onChange: v => { state.fields.baraem_riwaya = +v; touch(); } });
		$('#tveAddRiwaya').onclick = () => addTermDialog('riwaya', 'baraem_riwaya', r => { (D.riwayat = D.riwayat || []).push(r); riwayaCombo.setItems(riwayaItems()); riwayaCombo.set(String(r.id)); state.fields.baraem_riwaya = r.id; touch(); });
	}
	if (D.fields.baraem_surah && !SURAHS_MULTI) {
		surahCombo = BaraemCombo.create($('#f_baraem_surah'), { placeholder: 'ابحث عن سورة',
			items: [{ value: '0', label: 'اختر السورة' }].concat(SURAHS.map((n, i) => ({ value: String(i + 1), label: `${i + 1}. سورة ${n}` }))),
			onChange: v => {
				state.fields.baraem_surah = +v; touch(); root.querySelector('[data-err="baraem_surah"]').textContent = '';
				// The title follows the surah until the editor writes their own.
				if (+v && (!state.title || /^سورة /.test(state.title))) { state.title = 'سورة ' + SURAHS[+v - 1]; $('#tveTitle').value = state.title; }
			} });
	}
	// Magazine: the title follows the month and year («عدد محرم 1447 هـ») until the editor writes their own.
	let autoIssue = '';
	const followIssue = () => {
		const t = issueName(+state.fields.baraem_hmonth, state.fields.baraem_year);
		if (t && (!state.title.trim() || state.title === autoIssue)) { state.title = t; $('#tveTitle').value = t; $('#tveTitleErr').textContent = ''; }
		autoIssue = t;
	};
	if (D.fields.baraem_hmonth) {
		monthCombo = BaraemCombo.create($('#f_baraem_hmonth'), { placeholder: 'اختر الشهر', search: false,
			items: [{ value: '0', label: 'اختر الشهر' }].concat(HMONTHS.map((n, i) => ({ value: String(i + 1), label: `${i + 1}. ${n}` }))),
			onChange: v => { state.fields.baraem_hmonth = +v; touch(); root.querySelector('[data-err="baraem_hmonth"]').textContent = ''; followIssue(); } });
	}
	root.querySelectorAll('[data-field]').forEach(el => el.addEventListener('input', () => {
		const k = el.dataset.field; state.fields[k] = D.fields[k][1] === 'number' ? (+el.value || 0) : el.value; touch();
		const er = root.querySelector(`[data-err="${k}"]`); if (er) er.textContent = '';
		if (k === 'baraem_year' && D.fields.baraem_hmonth) followIssue();
	}));
	// «تشبه مواد موجودة» (owner, 13 Dec 2026): a title like one already in this section, with its القارئ أو المسلسل in a capsule;
	// a warning only. The section's titles come once, when a title is first written; written by hand or filled in.
	let simIdx = null, simAsked = false, simLast = '', simWanted = false;
	const STATUS_AR = { draft: 'مسودة', future: 'مجدولة', pending: 'بانتظار المراجعة', private: 'خاصة' };
	function paintSimilar() {
		const box = $('#tveSimilar'), title = state.title || '';
		simLast = title;
		if (A.normAr(title).length < 3) { box.hidden = true; return; }
		if (!simIdx) { if (!simAsked) { simAsked = true; A.titleIndex(D.key).then(r => { simIdx = r; paintSimilar(); }).catch(() => { simAsked = false; }); } return; }
		const found = A.similarTitles(simIdx.items, title, state.id, 3), names = simIdx.names;
		box.hidden = !found.length;
		if (!found.length) return;
		box.innerHTML = '<b><i class="ti ti-alert-circle"></i>تشبه مواد موجودة في هذا القسم:</b><ul>' + found.map(it => `<li>
			<a href="${esc(D.editorUrl + '&post=' + it[0])}" target="_blank" rel="noopener" title="فتح في تبويب جديد">${esc(it[1])}</a>
			${(it[4].length ? it[4] : it[5]).map(id => names[id]).filter(Boolean).map(n => `<span class="cap">${esc(n)}</span>`).join('')}
			${STATUS_AR[it[2]] ? `<span class="st">${STATUS_AR[it[2]]}</span>` : ''}</li>`).join('') + '</ul>';
	}
	let simTimer = 0;
	setInterval(() => { if ((state.title || '') !== simLast && !simTimer) simTimer = setTimeout(() => { simTimer = 0; simWanted = true; paintSimilar(); }, 250); }, 400);
	// Asked for quietly once the editor is up, so they are here before the first letter.
	setTimeout(() => { if (simAsked) return; simAsked = true; A.titleIndex(D.key).then(r => { simIdx = r; if (simWanted) paintSimilar(); }).catch(() => { simAsked = false; }); }, 1200);
	$('#tveTitle').addEventListener('input', e => { state.title = e.target.value; $('#tveTitleErr').textContent = ''; touch(); });

	// ---------- Link: badge, preview, and what can be read from the file itself ----------
	let inspectTimer = 0, inspectSeq = 0, mediaTimer = 0, mediaSeq = 0;
	const mediaNote = t => { const el = $('#tveMediaNote'); if (el) el.textContent = t || ''; };
	const titleFromFile = url => { try { return decodeURIComponent(url.split('?')[0].split('/').pop()).replace(/\.[a-z0-9]+$/i, '').replace(/[_-]+/g, ' ').trim(); } catch (_) { return ''; } };
	const fillTitle = t => { if (t && !state.title.trim()) { state.title = t; $('#tveTitle').value = t; } };
	function setDur(s) { state.duration = Math.round(s); const el = $('#tveDur'); if (el) el.value = fmtDur(s); }
	$('#tveDur') && $('#tveDur').addEventListener('input', e => { state.duration = parseDur(e.target.value); touch(); });
	$('#tveShort') && $('#tveShort').addEventListener('change', e => { state.isShort = e.target.checked; touch(); });

	function paintLink() {
		if (MEDIA === 'none') return;
		const d = detect(state.link), el = $('#tveDet'), prev = $('#tvePrev');
		state.info = d;
		const set = (cls, icon, text, badge) => { el.className = 'tve-det ' + cls; el.innerHTML = `<i class="ti ${icon}"></i><span>${text}</span>${badge ? `<span class="b">${badge}</span>` : ''}`; };
		prev.style.display = 'none'; prev.innerHTML = '';
		if (d.kind === 'empty') return set('', 'ti-link', 'ضع الرابط، ويتعرّف المحرر على نوعه ويجهّز المشغّل تلقائيًا.');
		if (d.kind === 'unknown') return set('bad', 'ti-alert-circle', 'رابط غير معروف', 'لا يمكن تشغيله');
		if (!accepted(d)) return set('warn', 'ti-arrows-exchange', `هذا الرابط مكانه قسم ${SECTION_OF[d.kind]}.`, 'ينتمي لقسم آخر');
		if (d.kind === 'youtube') {
			set('ok', 'ti-brand-youtube', (d.short ? 'مقطع قصير من يوتيوب' : 'فيديو يوتيوب') + `<br><small>${MEDIA === 'audio' ? 'يُعرض في قسم الصوتيات، ويُشغَّل في مشغّل الموقع.' : OPTIONAL ? 'يُعرض في صفحة الاستشارة.' : 'يُعرض في مشغّل الموقع الموحّد.'}</small>`, 'جاهز');
			prev.innerHTML = `<iframe src="https://www.youtube.com/embed/${d.youtube_id}?rel=0" allowfullscreen title="معاينة" loading="lazy"></iframe>`;
		} else if (d.kind === 'drive') {
			set('ok', 'ti-brand-google-drive', 'ملف على Google Drive<br><small>' + (D.driveKey ? 'يُعرض في مشغّل الموقع الموحّد.' : 'يُعرض في مشغّل Google Drive (أضف مفتاح Drive API في «إعدادات الموقع ← خيارات الموقع» ليُعرض في مشغّل الموقع).') + ' تأكد أن الملف مشارك «لأي شخص لديه الرابط».</small>', 'جاهز');
			prev.innerHTML = `<iframe src="https://drive.google.com/file/d/${esc(d.drive_id)}/preview" allow="autoplay" allowfullscreen title="معاينة" loading="lazy"></iframe>`;
		} else if (d.kind === 'video') {
			set('ok', 'ti-movie', 'ملف فيديو مرفوع<br><small>يُعرض في مشغّل الموقع الموحّد.</small>', 'جاهز');
			prev.innerHTML = `<video src="${esc(state.link)}" controls preload="metadata"></video>`;
		} else if (d.kind === 'audio') {
			set('ok', 'ti-headphones', 'ملف صوتي<br><small>يُشغَّل في مشغّل الصوت السفلي الذي يستمر أثناء التصفح.</small>', 'جاهز');
			prev.classList.add('audio'); prev.innerHTML = `<audio src="${esc(state.link)}" controls preload="none"></audio>`;
		} else if (d.kind === 'pdf') {
			set('ok', 'ti-file-type-pdf', 'ملف PDF<br><small>يُقرأ في قارئ الموقع، مع زر تحميل.</small>', 'جاهز');
		}
		if (prev.innerHTML) prev.style.display = '';
	}
	function onLink(fromUser) {
		state.link = $('#tveLink').value.trim();
		paintLink();
		const d = state.info;
		if (fromUser) touch();
		if (fromUser && d.kind === 'youtube' && $('#tveShort')) { state.isShort = d.short; $('#tveShort').checked = d.short; }
		if (fromUser && accepted(d)) { clearTimeout(mediaTimer); mediaTimer = setTimeout(() => gatherMedia(d), 600); }
		clearTimeout(inspectTimer);
		if (d.kind !== 'youtube' || !accepted(d)) { $('#tveSugg').innerHTML = ''; return; }
		const seq = ++inspectSeq;
		inspectTimer = setTimeout(() => inspectYouTube(seq), 500);
	}
	// The suggested مسلسل: chosen, or made (its name filled in, to check), and the حلقة's number from its title.
	async function useSeries(r, make) {
		const put = async id => {
			seriesCombo.setItems(seriesItems()); seriesCombo.set(String(id)); state.series = +id; touch();
			await loadPlaylist(false);
			state.order = +r.series_order; $('#tveOrder').value = state.order; paintPlaylist();
		};
		if (!make) { await put(r.series_id); return; }
		addTermDialog('series', 'baraem_series', x => { D.seriesList.push(x); put(x.id); });
		const n = document.querySelector('.tve-modal [data-k="name"]'); if (n) { n.value = r.series_name; n.select(); }
	}
	async function inspectYouTube(seq) {
		$('#tveSugg').innerHTML = '<p class="hint">جارٍ جلب بيانات الفيديو من يوتيوب…</p>';
		try {
			let r = await api({ path: '/baraem/v1/inspect', method: 'POST', data: { url: state.link } });
			// The server could not reach YouTube: fetch the title in this browser and let the server match the sheikh.
			if (r.lookup_error) {
				try {
					const o = await (await fetch('https://www.youtube.com/oembed?format=json&url=' + encodeURIComponent('https://www.youtube.com/watch?v=' + r.youtube_id))).json();
					if (o && o.title) r = await api({ path: '/baraem/v1/inspect', method: 'POST', data: { url: state.link, raw_title: o.title } });
				} catch (_) {}
			}
			if (seq !== inspectSeq) return;
			state.suggested = r;
			if (r.lookup_error) { $('#tveSugg').innerHTML = `<p class="hint">${esc(r.lookup_error)}</p>`; return; }
			fillTitle(r.title);
			if (D.people && !state.sheikhs.length && r.sheikh_id && sheikhById(r.sheikh_id)) { addTo('sheikhs', r.sheikh_id); $('#tveSheikhHint').textContent = 'اقتُرح الاسم من عنوان الفيديو على يوتيوب، فتأكد منه.'; }
			const parts = [];
			if (r.title && r.title !== state.title) parts.push(`<span>العنوان على يوتيوب: <b>${esc(r.title)}</b></span><button data-use="title">استخدامه</button>`);
			if (D.people && r.sheikh_id && sheikhById(r.sheikh_id) && !state.sheikhs.includes(r.sheikh_id)) parts.push(`<span>في العنوان: <b>${sheikhHTML(sheikhById(r.sheikh_id))}</b></span><button data-use="sheikh">إضافته</button>`);
			// A numbered حلقة (owner, 14 Dec 2026): its مسلسل, by the name in its title, with its number.
			if (D.series && r.series_name && r.series_order && !state.series) {
				const have = r.series_id && D.seriesList.find(x => x.id === +r.series_id);
				parts.push(have ? `<span>حلقة رقم <b>${+r.series_order}</b> من مسلسل <b>${esc(have.name)}</b></span><button data-use="series">ضمّه إليه</button>`
					: `<span>حلقة رقم <b>${+r.series_order}</b> من «<b>${esc(r.series_name)}</b>»، ولا مسلسل بهذا الاسم بعد</span><button data-use="newseries">إنشاؤه</button>`);
			}
			$('#tveSugg').innerHTML = parts.length ? `<div class="tve-sugg">${parts.join('')}</div>` : '';
		} catch (e) {
			if (seq === inspectSeq) $('#tveSugg').innerHTML = `<p class="hint">تعذّر جلب بيانات الفيديو: ${esc(e.message || '')}</p>`;
		}
	}
	const foldMedia = open => { const c = $('#tveMediaCard'), h = $('#tveMediaHead'); if (!c || !h) return; c.classList.toggle('open', open); h.setAttribute('aria-expanded', String(open)); };
	if (OPTIONAL) {
		$('#tveMediaHead').addEventListener('click', () => foldMedia(!$('#tveMediaCard').classList.contains('open')));
		$('#tveMediaHead').addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); foldMedia(!$('#tveMediaCard').classList.contains('open')); } });
	}
	if (MEDIA !== 'none') {
		$('#tveLink').addEventListener('input', () => onLink(true));
		$('#tveSugg').addEventListener('click', e => {
			const b = e.target.closest('[data-use]'); if (!b || !state.suggested) return;
			if (b.dataset.use === 'title') { state.title = state.suggested.title; $('#tveTitle').value = state.title; }
			if (b.dataset.use === 'sheikh') addTo('sheikhs', state.suggested.sheikh_id);
			if (b.dataset.use === 'series' || b.dataset.use === 'newseries') useSeries(state.suggested, b.dataset.use === 'newseries');
			b.previousElementSibling.remove(); b.remove(); touch();
		});
		// The site's folders, as with FTP: choose a file already there, or upload one (any size) into the folder you choose.
		$('#tveFiles').addEventListener('click', async () => {
			const accept = MEDIA === 'pdf' ? ['pdf'] : MEDIA === 'audio' ? ['mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav'] : OPTIONAL ? ['mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav', 'mp4', 'webm', 'mov'] : ['mp4', 'webm', 'mov'];
			const v = await BaraemFiles.dialog({ mode: 'file', accept, title: 'ملفات الموقع: اختر ملفًا، أو ادخل المجلد المناسب وارفع إليه' });
			if (!v || !v.url) return;
			$('#tveLink').value = v.url; fillTitle(titleFromFile(v.name || v.url)); onLink(true);
			mediaNote((v.uploaded ? 'رُفع الملف إلى ' : 'اختير من ') + (v.folder || 'المجلد الرئيسي') + '.');
		});
		$('#tveFromLib').addEventListener('click', () => pickMedia({ title: LINK_HELP[0], library: { type: MEDIA === 'pdf' ? 'application/pdf' : OPTIONAL ? ['audio', 'video'] : MEDIA } }, a => {
			$('#tveLink').value = a.url; fillTitle(a.title); onLink(true);
		}));
	}

	// YouTube: the largest picture that exists, and the duration from a hidden player.
	const bestThumb = id => new Promise(res => { const i = new Image(); i.onload = () => res(i.naturalWidth > 120 ? i.src : `https://i.ytimg.com/vi/${id}/hqdefault.jpg`); i.onerror = () => res(`https://i.ytimg.com/vi/${id}/hqdefault.jpg`); i.src = `https://i.ytimg.com/vi/${id}/maxresdefault.jpg`; });
	let ytApi = null;
	const ytReady = () => ytApi || (ytApi = new Promise(res => {
		if (window.YT && YT.Player) return res();
		const prev = window.onYouTubeIframeAPIReady; window.onYouTubeIframeAPIReady = () => { prev && prev(); res(); };
		const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
	}));
	async function ytDuration(id) {
		await ytReady();
		return new Promise(res => {
			const host = document.createElement('div'); host.style.cssText = 'position:fixed;width:2px;height:2px;left:-50px;top:0;overflow:hidden';
			const box = document.createElement('div'); host.appendChild(box); document.body.appendChild(host);
			let done = false, p = null;
			const finish = v => { if (done) return; done = true; try { p && p.destroy(); } catch (_) {} host.remove(); res(v || 0); };
			p = new YT.Player(box, { videoId: id, playerVars: { autoplay: 0, controls: 0 }, events: { onReady: () => {
				let n = 0; const t = setInterval(() => { const d = p.getDuration ? p.getDuration() : 0; if (d > 0 || ++n > 40) { clearInterval(t); finish(d); } }, 250);
			} } });
			setTimeout(() => finish(0), 15000);
		});
	}
	// Uploaded video / audio: duration, and for video a frame when the server allows reading it.
	function fileMeta(url, isVideo) {
		return new Promise(res => {
			const v = document.createElement(isVideo ? 'video' : 'audio'), out = { duration: 0, blob: null };
			let done = false, retried = false;
			const end = () => { if (done) return; done = true; v.removeAttribute('src'); v.load(); res(out); };
			v.preload = 'metadata'; v.muted = true; if (isVideo) v.crossOrigin = 'anonymous';
			// The frame comes from a random second between 5 and 60 (within a shorter video's length), so videos that share
			// one intro do not all get the same picture.
			v.onloadedmetadata = () => {
				out.duration = isFinite(v.duration) ? v.duration : 0;
				if (!isVideo) return end();
				const hi = Math.min(60, out.duration ? out.duration - 0.5 : 60), lo = Math.min(5, hi);
				v.currentTime = lo + Math.random() * Math.max(0, hi - lo);
			};
			v.onseeked = () => {
				try { const c = document.createElement('canvas'); c.width = v.videoWidth; c.height = v.videoHeight; c.getContext('2d').drawImage(v, 0, 0);
					c.toBlob(b => { out.blob = b; end(); }, 'image/jpeg', 0.85);
				} catch (_) { end(); }
			};
			// The server refuses cross-origin reading: try again for the duration only.
			v.onerror = () => { if (isVideo && !retried) { retried = true; v.removeAttribute('crossorigin'); v.src = url; return; } end(); };
			setTimeout(end, 15000);
			v.src = url;
		});
	}
	// PDF: pages, title, size and a cover from the first page, read in this browser (A.openPdf: through this site when the file is elsewhere).
	async function pdfMeta(url) {
		const doc = await A.openPdf(url);
		const out = { pages: doc.numPages, title: '', size: 0, blob: null };
		try { const meta = await doc.getMetadata(); out.title = (meta.info && meta.info.Title || '').trim(); } catch (_) {}
		out.size = doc.tawhedSize || 0;
		if (!out.size) try { const di = await Promise.race([doc.getDownloadInfo(), new Promise(r => setTimeout(() => r({}), 3000))]); out.size = di.length || 0; } catch (_) {}
		try { out.blob = await A.pdfCoverBlob(doc); } catch (_) {}
		doc.destroy();
		return out;
	}
	async function gatherMedia(d) {
		const seq = ++mediaSeq;
		state.autoThumb = ''; state.autoBlob = null; paintImage(); mediaNote('');
		if (d.kind === 'youtube') {
			mediaNote('جارٍ جلب صورة الفيديو ومدته…');
			state.autoThumb = await bestThumb(d.youtube_id);
			if (seq !== mediaSeq) return; paintImage();
			const s = await ytDuration(d.youtube_id);
			if (seq !== mediaSeq) return;
			if (s) setDur(s);
			mediaNote(s ? '' : 'تعذّرت قراءة المدة، فاكتبها يدويًا إن أردت.');
		} else if (d.kind === 'drive') {
			state.autoThumb = `https://drive.google.com/thumbnail?id=${encodeURIComponent(d.drive_id)}&sz=w1280`; paintImage();
			// Its name and duration: read by the server (Google refuses them to a browser).
			mediaNote('جارٍ قراءة اسم الملف ومدته من Google Drive…');
			try {
				const r = await api({ path: '/baraem/v1/inspect', method: 'POST', data: { url: state.link } });
				if (seq !== mediaSeq) return;
				if (r.title) fillTitle(r.title);
				if (r.duration) setDur(r.duration);
				mediaNote(r.lookup_error ? r.lookup_error : r.duration ? '' : 'تعذّرت قراءة المدة، فاكتبها يدويًا إن أردت.');
			} catch (e) {
				if (seq === mediaSeq) mediaNote('تعذّرت قراءة الملف من Google Drive، فاكتب العنوان والمدة يدويًا إن أردت.');
			}
		} else if (d.kind === 'video' || d.kind === 'audio') {
			fillTitle(titleFromFile(state.link));
			mediaNote('جارٍ قراءة الملف…');
			const m = await fileMeta(state.link, d.kind === 'video');
			if (seq !== mediaSeq) return;
			if (m.duration) setDur(m.duration);
			if (m.blob) { state.autoBlob = m.blob; state.autoThumb = URL.createObjectURL(m.blob); paintImage(); }
			mediaNote(m.duration ? '' : 'تعذّرت قراءة الملف، فتأكد من الرابط واكتب المدة يدويًا إن أردت.');
		} else if (d.kind === 'pdf') {
			mediaNote('جارٍ قراءة ملف PDF…');
			try {
				const m = await pdfMeta(state.link);
				if (seq !== mediaSeq) return;
				fillTitle(m.title || titleFromFile(state.link));
				if ('baraem_pages' in D.fields && m.pages) setField('baraem_pages', m.pages);
				if ('baraem_file_size' in D.fields && m.size) setField('baraem_file_size', m.size);
				if (m.blob) { state.autoBlob = m.blob; state.autoThumb = URL.createObjectURL(m.blob); paintImage(); }
				mediaNote(`قُرئ الملف: ${m.pages} صفحة${m.size ? '، ' + fmtSize(m.size) : ''}.`);
			} catch (e) {
				if (seq !== mediaSeq) return;
				fillTitle(titleFromFile(state.link));
				mediaNote('تعذّرت قراءة الملف من هذا الرابط (قد يكون على موقع آخر يمنع القراءة). اكتب عدد الصفحات واختر الغلاف يدويًا.');
			}
		}
	}

	// ---------- Series: order, and a preview of the series playlist (audio and video together) ----------
	let seriesItemsList = [], plSeq = 0;
	async function loadPlaylist(setOrderToEnd) {
		if (!D.series) return;
		const my = ++plSeq; // another series chosen meanwhile: this answer is dropped
		const wrap = $('#tveOrderWrap');
		if (!state.series) { wrap.style.display = 'none'; return; }
		wrap.style.display = 'grid';
		$('#tvePl').innerHTML = '<li>جارٍ التحميل…</li>';
		const q = `?baraem_series=${state.series}&per_page=100&status=publish,draft,pending,future,private&context=edit&_fields=id,title,meta,type`;
		try {
			const all = async t => { const o = []; for (let n = 1; ; n++) { const r = await api({ path: `/wp/v2/${t}${q}&page=${n}`, parse: false }); o.push(...await r.json()); if (n >= (+r.headers.get('X-WP-TotalPages') || 1)) return o; } };
			const lists = await Promise.all(['baraem_video', 'baraem_audio'].map(all));
			if (my !== plSeq) return;
			seriesItemsList = lists.flat().filter(x => !(x.id === state.id && x.type === D.type))
				.map(x => ({ t: x.title.raw || x.title.rendered, n: +(x.meta && x.meta.baraem_series_order) || 0, video: x.type === 'baraem_video' }))
				.sort((a, b) => (a.n || 1e9) - (b.n || 1e9));
		} catch (e) { // not known: no number is guessed
			if (my !== plSeq) return;
			seriesItemsList = []; if (setOrderToEnd) { state.order = 0; $('#tveOrder').value = ''; }
			$('#tvePl').innerHTML = '<li>تعذّرت قراءة حلقات المسلسل. اكتب رقم الحلقة بنفسك.</li>'; return;
		}
		if (setOrderToEnd) { state.order = Math.max(seriesItemsList.length, ...seriesItemsList.map(x => x.n)) + 1; $('#tveOrder').value = state.order; }
		paintPlaylist();
	}
	function paintPlaylist() {
		const list = seriesItemsList.slice(), pos = state.order ? Math.min(state.order, list.length + 1) : list.length + 1; // no number: at the end
		list.splice(pos - 1, 0, { me: true, t: state.title || 'هذه الحلقة', video: MEDIA === 'video' });
		$('#tvePl').innerHTML = list.map((x, i) => `<li class="${x.me ? 'me' : ''}"><span class="n">${i + 1}</span><span class="t">${esc(x.t)}</span><i class="ti ${x.video ? 'ti-video' : 'ti-headphones'}"></i></li>`).join('');
	}
	$('#tveOrder') && $('#tveOrder').addEventListener('input', e => { state.order = Math.max(0, Math.round(+e.target.value || 0)); paintPlaylist(); touch(); });

	// ---------- Image: the item's designed image; the automatic one (YouTube / frame / PDF cover) is only a fallback ----------
	function paintImage() {
		if (!D.image) return;
		const el = $('#tveImg'), url = state.imageUrl || state.autoThumb;
		el.classList.toggle('has', !!url);
		el.style.backgroundImage = url ? `url("${url}")` : '';
		el.dataset.auto = !state.imageUrl && state.autoThumb ? (MEDIA === 'pdf' ? 'الغلاف من أول صفحة، واختر الغلاف المصمم ليحل محله' : 'الصورة تلقائية، واختر الصورة المصممة لتحل محلها') : '';
		$('#tveNoImg').style.display = state.image ? '' : 'none';
	}
	if (D.image) {
		$('#tvePick').addEventListener('click', () => pickMedia({ title: MEDIA === 'pdf' ? 'الغلاف' : 'صورة المادة', library: { type: 'image' } }, a => {
			state.image = a.id; state.imageUrl = (a.sizes && (a.sizes.medium_large || a.sizes.large || a.sizes.full) || a).url; paintImage(); touch();
		}));
		$('#tveNoImg').addEventListener('click', () => { state.image = 0; state.imageUrl = ''; paintImage(); touch(); });
	}

	// ---------- Attachments ----------
	function paintAtt() {
		if (!D.attach) return;
		$('#tveAtt').innerHTML = state.attachments.length ? state.attachments.map((a, i) => `<li>
			<i class="ti ti-file"></i><input type="text" value="${esc(a.title)}" data-att-title="${i}" placeholder="اسم المرفق">
			<a href="${esc(a.url)}" target="_blank" class="u" dir="ltr">${esc(a.url.split('/').pop())}</a>
			<button type="button" class="tve-btn icon" data-att-rm="${i}" aria-label="إزالة"><i class="ti ti-x"></i></button></li>`).join('') : '<li class="none">لا مرفقات.</li>';
	}
	if (D.attach) {
		$('#tveAttLib').addEventListener('click', () => pickMedia({ title: 'إرفاق ملف' }, a => { state.attachments.push({ title: a.title || a.filename, url: a.url }); paintAtt(); touch(); }));
		$('#tveAttUrl').addEventListener('click', async () => {
			const url = await A.ask({ title: 'إضافة مرفق', icon: 'ti-paperclip', ok: 'إضافة', input: { label: 'رابط المرفق', dir: 'ltr', check: v => /^https?:\/\//i.test(v) ? '' : 'اكتب الرابط كاملًا، يبدأ بـ https://' } }); if (!url) return;
			state.attachments.push({ title: titleFromFile(url), url }); paintAtt(); touch();
		});
		$('#tveAtt').addEventListener('input', e => { const i = e.target.dataset.attTitle; if (i != null) { state.attachments[+i].title = e.target.value; touch(); } });
		$('#tveAtt').addEventListener('click', e => { const b = e.target.closest('[data-att-rm]'); if (b) { state.attachments.splice(+b.dataset.attRm, 1); paintAtt(); touch(); } });
	}

	// ---------- Save ----------
	function validate() {
		let ok = true;
		if (!state.title.trim()) { $('#tveTitleErr').textContent = 'اكتب العنوان'; ok = false; }
		if (D.people && D.peopleReq && !state.sheikhs.length) { $('#tveSheikhErr').textContent = 'اختر اسمًا واحدًا على الأقل'; ok = false; }
		for (const [k, [label, input, req]] of Object.entries(D.fields)) {
			const v = state.fields[k];
			if (input === 'surahs') { if (!state.fields.baraem_rec_kind && !v.length) { root.querySelector(`[data-err="${k}"]`).textContent = 'اختر سورة واحدة على الأقل، أو اختر النوع «تلاوة منوعة» أو «دعاء»'; ok = false; } continue; }
			if (input === 'riwaya' || input === 'reckind') continue;
			const pick = input === 'surah' || input === 'hmonth';
			if (req && !(OPTIONAL && accepted(detect(state.link))) && (!v || (pick && !+v))) { const er = root.querySelector(`[data-err="${k}"]`); if (er) er.textContent = (pick ? 'اختر ' : 'اكتب ') + label; ok = false; }
			else if (input === 'hyear' && v && !/^1[3-5]\d\d$/.test(String(v).trim())) { const er = root.querySelector(`[data-err="${k}"]`); if (er) er.textContent = 'اكتب السنة الهجرية بأربعة أرقام، مثل 1447'; ok = false; }
		}
		const recorded = OPTIONAL && accepted(detect(state.link));
		if (MEDIA !== 'none') {
			const d = detect(state.link);
			if (!accepted(d) && !(OPTIONAL && d.kind === 'empty')) { notice(d.kind === 'empty' ? 'ضع الرابط أولًا.' : 'الرابط لا يناسب هذا القسم.', 'bad'); ok = false; }
		}
		if (RICH && !recorded && !getBody().replace(/<[^>]+>/g, '').trim() && D.body[0] === 'الجواب') { notice('اكتب الجواب، أو ضع تسجيله.', 'bad'); ok = false; }
		if (!ok) root.querySelector('.err:not(:empty)')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
		return ok;
	}
	async function importAutoImage() {
		// The browser fetches the picture and uploads it, so the server makes no outside request; the server import is only a fallback.
		let blob = state.autoBlob;
		if (!blob && !/^https:\/\/drive\.google\.com\//.test(state.autoThumb)) { try { const r = await fetch(state.autoThumb); if (r.ok) blob = await r.blob(); } catch (_) {} }
		const res = blob
			? await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': blob.type || 'image/jpeg', 'Content-Disposition': `attachment; filename="${D.key}-${Date.now()}.jpg"` } })
			: await api({ path: '/baraem/v1/image', method: 'POST', data: { url: state.autoThumb, title: state.title } });
		if (res.id && state.title) api({ path: '/wp/v2/media/' + res.id, method: 'POST', data: { title: state.title, alt_text: state.title } }).catch(() => {});
		state.image = res.id; state.imageUrl = res.url || res.source_url; state.autoThumb = ''; state.autoBlob = null; paintImage();
	}
	async function save(status) {
		notice('');
		if (!validate()) return;
		const buttons = [$('#tveDraft'), $('#tvePublish')];
		buttons.forEach(b => b.disabled = true);
		let imageWarning = '';
		if (D.image && !state.image && state.autoThumb) {
			try { await importAutoImage(); } catch (e) { imageWarning = '<br>تنبيه: الصورة التلقائية تعذّر حفظها، فاختر صورة للمادة: ' + esc(e.message || ''); }
		}
		const d = detect(state.link), meta = {};
		if (MEDIA !== 'none' && OPTIONAL && d.kind === 'empty') Object.assign(meta, { baraem_media_url: '', baraem_media_kind: '', baraem_youtube_id: '', baraem_duration: 0 });
		else if (MEDIA !== 'none') {
			Object.assign(meta, { baraem_media_url: state.link, baraem_media_kind: d.kind === 'youtube' ? 'youtube' : d.kind === 'drive' ? 'drive' : d.kind === 'pdf' ? 'pdf' : 'file', baraem_youtube_id: d.youtube_id || '' });
			if (MEDIA !== 'pdf') meta.baraem_duration = state.duration || 0;
			if (MEDIA === 'video') meta.baraem_is_short = !!state.isShort;
		}
		if (D.series) meta.baraem_series_order = state.series ? state.order : 0;
		let riwayaTerms = null;
		for (const [k, [, input]] of Object.entries(D.fields)) {
			if (input === 'surahs') { meta.baraem_surah = state.fields[k][0] || 0; meta.baraem_surahs = state.fields[k].join(','); continue; }
			if (input === 'riwaya') { riwayaTerms = +state.fields[k] ? [+state.fields[k]] : []; continue; }
			meta[k] = input === 'number' || input === 'size' || input === 'surah' || input === 'hmonth' ? (+state.fields[k] || 0) : input === 'hyear' ? hijriYear(state.fields[k]) : String(state.fields[k] || '');
		}
		if (D.attach) meta.baraem_attachments = state.attachments.filter(a => a.url);
		const body = { title: state.title.trim(), content: getBody(), status, meta };
		// «تاريخ النشر» (owner, 13 Dec 2026): a chosen date; a coming one makes WordPress keep it «مجدول» until then.
		if (state.when && state.when !== state.whenLoaded) body.date = state.when + ':00';
		else if (!state.when && state.whenLoaded) body.date = nowSite() + ':00'; // emptied: now (a scheduled item is published now)
		if (D.image) body.featured_media = state.image || 0;
		if (D.people) body.baraem_sheikh = state.sheikhs;
		if (D.catTax) body[D.catTax] = state.cats;
		if (D.series) body.baraem_series = state.series ? [state.series] : [];
		if (riwayaTerms) body.baraem_riwaya = riwayaTerms;
		state.dirty = false; // what is written while it is being saved marks it again
		try {
			const r = await api({ path: `/wp/v2/${D.type}` + (state.id ? '/' + state.id : ''), method: 'POST', data: body });
			state.id = r.id; state.status = r.status; state.linkUrl = r.link;
			// The saved date shows only for a published or scheduled item (a draft's is the moment it was saved, not a choice).
			if (r.status === 'publish' || r.status === 'future') state.when = String(r.date || '').slice(0, 16);
			state.whenLoaded = state.when; $('#tveWhen').value = state.when;
			if (r.status === 'future') { history.replaceState(null, '', D.editorUrl + '&post=' + r.id); paintStatus(); buttons.forEach(b => b.disabled = false); notice(`جُدولت: تُنشر وحدها في ${esc(whenText(state.when))}.` + imageWarning, imageWarning ? 'bad' : 'ok'); return; }
			history.replaceState(null, '', D.editorUrl + '&post=' + r.id);
			paintStatus();
			notice((r.status === 'publish' ? `نُشر. <a href="${esc(r.link)}" target="_blank">عرضه في الموقع</a> · <a href="${esc(D.editorUrl)}">${esc(D.add)}</a>` : 'حُفظت المسودة.') + imageWarning, imageWarning ? 'bad' : 'ok');
		} catch (e) {
			state.dirty = true;
			notice('تعذّر الحفظ: ' + esc(e.message || ''), 'bad');
		}
		buttons.forEach(b => b.disabled = false);
	}
	// «حذف» (owner, 13 Dec 2026): after a confirmation the item goes to «المحذوفات» (never deleted for good), then back to
	// the section's list, which says so.
	function askDelete() {
		const name = (state.title || '').trim() || D.single;
		const box = document.createElement('div');
		box.className = 'tve tve-modal'; box.dir = 'rtl';
		box.innerHTML = `<div class="tve-dialog" role="alertdialog" aria-modal="true" aria-labelledby="tveDelH">
			<h2 id="tveDelH">حذف «${esc(name)}»؟</h2>
			<p class="hint" style="margin:0">تُنقل إلى المحذوفات، ويمكن استرجاعها منها.</p>
			<p class="err" data-err></p>
			<div class="tve-row end"><button type="button" class="tve-btn" data-cancel>إلغاء</button><button type="button" class="tve-btn tve-del-go" data-go><i class="ti ti-trash"></i>حذف</button></div>
		</div>`;
		document.body.appendChild(box);
		const q = s => box.querySelector(s), close = () => box.remove();
		q('[data-cancel]').focus();
		q('[data-cancel]').onclick = close;
		box.addEventListener('click', e => { if (e.target === box) close(); });
		box.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
		q('[data-go]').onclick = async () => {
			q('[data-go]').disabled = q('[data-cancel]').disabled = true;
			try {
				await api({ path: `/wp/v2/${D.type}/${state.id}`, method: 'DELETE' });
				state.dirty = false;
				try { sessionStorage.setItem('tveDeleted', name); } catch (_) {}
				location.href = D.libraryUrl;
			} catch (e) { q('[data-err]').textContent = 'تعذّر الحذف: ' + (e.message || 'خطأ غير معروف'); q('[data-go]').disabled = q('[data-cancel]').disabled = false; }
		};
	}
	$('#tveDel').onclick = askDelete;

	function paintStatus() {
		const pub = state.status === 'publish';
		$('#tveStatus').textContent = pub ? 'منشور' : state.status === 'pending' ? 'بانتظار المراجعة' : state.status === 'future' ? 'مجدول' : 'مسودة';
		$('#tveStatus').classList.toggle('pub', pub);
		$('#tvePublish').innerHTML = later() ? '<i class="ti ti-calendar-time"></i>' + (state.status === 'future' ? 'تحديث الموعد' : 'جدولة') : pub ? '<i class="ti ti-refresh"></i>تحديث' : '<i class="ti ti-send"></i>نشر';
		paintPubWhen();
		$('#tveDraft').style.display = pub ? 'none' : '';
		$('#tveH').innerHTML = `<i class="ti ${esc(D.ti)}"></i> ` + esc(state.id ? 'تعديل ' + D.single : D.add);
		const v = $('#tveView'); v.style.display = state.linkUrl && pub ? '' : 'none'; v.href = state.linkUrl || '#';
		$('#tveDel').style.display = state.id && (+D.postId ? D.canDelete : D.canDeleteNew) ? '' : 'none';
	}
	// «تاريخ النشر»: empty = now; past = published with that date; coming = scheduled.
	// The site's clock, running from the page's opening (a published item must not look «coming» after a few minutes).
	const openedAt = Date.now();
	const nowSite = () => { const d = new Date((D.siteNow || new Date().toISOString().slice(0, 16)) + ':00'); d.setTime(d.getTime() + (Date.now() - openedAt)); const p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`; };
	const later = () => !!state.when && state.when > nowSite();
	const whenText = v => { const [d, h] = String(v).split('T'); const [y, mo, da] = d.split('-'); return `${+da}/${+mo}/${y} الساعة ${h}`; };
	function paintPubWhen() {
		const el = $('#tveWhenHint'); if (!el) return;
		el.textContent = !state.when ? 'فارغ: تُنشر الآن.' : later() ? 'موعد قادم: تُجدول وتُنشر وحدها في ' + whenText(state.when) + '.' : 'تاريخ سابق أو حالي: تظهر بهذا التاريخ في ترتيب الموقع.';
	}
	$('#tveWhen').addEventListener('input', e => { state.when = e.target.value; state.dirty = true; paintStatus(); });
	$('#tveDraft').addEventListener('click', () => save('draft'));
	$('#tvePublish').addEventListener('click', () => save('publish'));
	addEventListener('beforeunload', e => { if (state.dirty) { e.preventDefault(); e.returnValue = ''; } });

	// ---------- Editing an existing item ----------
	async function load() {
		paintChips(); paintAtt(); paintImage();
		if (!state.id) { paintLink(); paintStatus(); return; }
		try {
			// Sent with the page (owner, 13 Dec 2026): no wait. Asked for only if it did not come, with «جارٍ تحميل المادة…» meanwhile.
			let p = D.post && +D.post.id === state.id ? D.post : null;
			if (!p) { $('.tve-grid').classList.add('tve-loading'); try { p = await api({ path: `/wp/v2/${D.type}/${state.id}?context=edit` }); } finally { $('.tve-grid').classList.remove('tve-loading'); } }
			const m = p.meta || {};
			Object.assign(state, {
				status: p.status, title: p.title.raw, link: m.baraem_media_url || '', isShort: !!m.baraem_is_short,
				when: p.date && (p.status !== 'draft' || p.date_gmt) ? String(p.date).slice(0, 16) : '', whenLoaded: p.date && (p.status !== 'draft' || p.date_gmt) ? String(p.date).slice(0, 16) : '',
				sheikhs: (p.baraem_sheikh || []).slice(), cats: D.catTax ? (p[D.catTax] || []).slice() : [], series: (p.baraem_series || [])[0] || 0,
				order: +m.baraem_series_order || 0, duration: +m.baraem_duration || 0, image: p.featured_media || 0, linkUrl: p.link,
				attachments: Array.isArray(m.baraem_attachments) ? m.baraem_attachments.slice() : [],
			});
			$('#tveTitle').value = state.title; setBody(p.content.raw); simLast = state.title; // opened as it is: no warning until the title changes
			$('#tveWhen').value = state.when;
			Object.keys(D.fields).forEach(k => setField(k, m[k]));
			if (SURAHS_MULTI) { state.fields.baraem_surah = String(m.baraem_surahs || '').split(',').map(Number).filter(n => n >= 1 && n <= 114); if (!state.fields.baraem_surah.length && +m.baraem_surah) state.fields.baraem_surah = [+m.baraem_surah]; paintSurahs(); autoRecTitle = recTitle(); }
			else if (surahCombo) surahCombo.set(String(+m.baraem_surah || 0));
			if (riwayaCombo) { state.fields.baraem_riwaya = (p.baraem_riwaya || [])[0] || 0; riwayaCombo.set(String(state.fields.baraem_riwaya)); }
			if (monthCombo) { monthCombo.set(String(+m.baraem_hmonth || 0)); autoIssue = issueName(+m.baraem_hmonth, m.baraem_year); }
			if (D.fields.baraem_year && D.fields.baraem_year[1] === 'hyear') setField('baraem_year', hijriYear(m.baraem_year));
			if (OPTIONAL) foldMedia(!!state.link);
			if (MEDIA !== 'none') { $('#tveLink').value = state.link; if ($('#tveShort')) $('#tveShort').checked = state.isShort; setDur(state.duration); }
			if (D.series) { seriesCombo.set(String(state.series)); $('#tveOrder').value = state.order || ''; }
			if (state.image && p._imageUrl) state.imageUrl = p._imageUrl;
			else if (state.image) {
				try { const md = await api({ path: `/wp/v2/media/${state.image}?_fields=source_url,media_details` }); state.imageUrl = (md.media_details && md.media_details.sizes && (md.media_details.sizes.medium_large || md.media_details.sizes.large) || md).source_url; } catch (_) {}
			}
			paintChips(); paintAtt(); paintLink();
			// Saved without a picture: offer the automatic one again.
			if (D.image && !state.image && accepted(state.info)) gatherMedia(state.info);
			paintImage(); paintStatus(); loadPlaylist(false);
			state.dirty = false;
		} catch (e) { paintStatus(); $('#tveDraft').disabled = $('#tvePublish').disabled = true; notice('تعذّر التحميل، فأُوقف الحفظ حتى لا تُمحى المادة. أعد فتح الصفحة. ' + esc(e.message || ''), 'bad'); }
	}
	load();
})();
