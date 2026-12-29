/* «ملفات المواسم» (inc/seasons.php): the files made, the seasons suggested, and the review: the items a season's words
   find are listed with the words found; the owner keeps or takes out each one, and only then is the file made (or the
   items added). Taken out = never suggested again. REST: tawhed/v1/seasons/{review,create,update,items,delete,offset}. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc, pickMedia } = A;
	let files = D.files.slice(), presets = D.presets.slice(), hijri = D.hijri;
	const MONTHS = D.months, OWN = (D.accent || '#7A1F1F').toUpperCase(); // the first colour offered (accent: a child theme's own)
	const mdText = v => { const m = /^(\d+)-(\d+)$/.exec(v || ''); return m ? `${m[2]} ${MONTHS[m[1] - 1]}` : '—'; };
	const fmt = d => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d || ''); return m ? `${+m[3]}/${+m[2]}/${m[1]}` : ''; };

	root.innerHTML = `
	<div class="tve-head"><h1><i class="ti ti-moon-stars"></i> ملفات المواسم</h1>
		<div class="acts"><a class="tve-btn" href="${esc(D.all)}" target="_blank" rel="noopener"><i class="ti ti-eye"></i>صفحة الملفات</a>
		<button class="tve-btn pri" id="snNew"><i class="ti ti-plus"></i>ملف جديد</button></div></div>
	<section class="tve-card sn-today"><div class="sn-day"><i class="ti ti-calendar-event"></i><div><small>اليوم الهجري</small><b id="snHijri"></b></div></div>
		<div class="sn-adj"><span>ضبط التاريخ</span><div class="sn-show" id="snOffset" role="group" aria-label="ضبط اليوم الهجري">${[-2, -1, 0, 1, 2].map(o => `<button type="button" data-off="${o}" title="${o ? (o > 0 ? 'تقديم ' : 'تأخير ') + (Math.abs(o) === 1 ? 'يوم' : 'يومين') : 'بلا ضبط'}">${o > 0 ? '+' + o : o}</button>`).join('')}</div></div>
		<p class="hint"><i class="ti ti-info-circle"></i> إن خالف التاريخ رؤية الهلال عندكم فقدّمه أو أخّره. منه يُعرف وقت ظهور كل ملف في الرئيسية.</p></section>
	<h2 class="sn-h">الملفات</h2><div id="snFiles" class="sn-grid"></div>
	<h2 class="sn-h">مواسم مقترحة</h2><p class="hint">لكل موسم كلماته: يبحث بها القالب في عناوين المواد ووصفها، ثم تراجع ما وجده وتختار، ولا يُنشأ الملف إلا بموافقتك.</p><div id="snPresets" class="sn-grid"></div>
	<style>
	.tvm-seasons .sn-today{display:grid;grid-template-columns:1fr auto;align-items:center;gap:14px 24px;padding:16px 18px}
	.tvm-seasons .sn-day{display:flex;align-items:center;gap:12px}
	.tvm-seasons .sn-day > i{width:44px;height:44px;border-radius:12px;background:#FBF6EA;color:#C9A24A;display:inline-flex;align-items:center;justify-content:center;font-size:22px;flex:none}
	.tvm-seasons .sn-day small{display:block;font:600 12px Cairo,sans-serif;color:#6B7280}.tvm-seasons .sn-day b{font:700 18px Cairo,sans-serif;color:#1F2328}
	.tvm-seasons .sn-adj{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.tvm-seasons .sn-adj > span{font:600 12.5px Cairo,sans-serif;color:#4B5563}
	.tvm-seasons .sn-adj .sn-show button{min-width:22px;justify-content:center;direction:ltr}
	.tvm-seasons .sn-today .hint{grid-column:1/-1;margin:0;padding-top:12px;border-top:1px solid #EFE9DC;font-size:12.5px;color:#6B7280}.tvm-seasons .sn-today .hint .ti{color:#C9A24A;vertical-align:-2px}
	@media(max-width:700px){.tvm-seasons .sn-today{grid-template-columns:1fr}}
	.tvm-seasons .sn-h{margin:22px 0 10px;font-size:17px}
	.tvm-seasons .sn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}
	.tvm-seasons .sn-card{background:#fff;border:.5px solid var(--line,#E7E0D0);border-radius:14px;padding:14px;display:grid;gap:8px;border-top:5px solid var(--mc)}
	.tvm-seasons .sn-card h3{margin:0;font-size:16px;display:flex;align-items:center;gap:8px}.tvm-seasons .sn-card p{margin:0;color:#4B5563;font-size:13px;line-height:1.7}
	.tvm-seasons .sn-st{font-size:12px;padding:2px 10px;border-radius:999px;background:#F1ECDF;color:#4B5563;margin-inline-start:auto;font-weight:600}
	.tvm-seasons .sn-st.on{background:#E3F2E8;color:#1F6B45}
	.tvm-seasons .sn-new{all:unset;box-sizing:border-box;cursor:pointer;justify-self:start;display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:#FFF4D6;border:1px solid #F1D58A;color:#8A5A00;font:600 12.5px Cairo,sans-serif}
	.tvm-seasons .sn-new:hover{background:#FDEBB8}.tvm-seasons .sn-new:focus-visible{outline:2px solid #C9A24A;outline-offset:2px}
	.tvm-seasons .sn-acts{display:flex;gap:6px;flex-wrap:wrap}.tvm-seasons .sn-acts .tve-btn{padding:6px 10px;font-size:13px}
	/* The file's windows (create, settings, items): groups with a heading, as in «هوية الموقع»; the buttons stay at the bottom. */
	.tvm-modal .tve-dialog:has(> .sn-rev){max-width:760px;width:94vw;max-height:calc(100vh - 32px);overflow-y:auto;padding:0;gap:0;scrollbar-width:thin;scrollbar-color:#D9CBA8 transparent}
	.tvm-modal .tve-dialog:has(> .sn-rev) > h2{position:sticky;top:0;z-index:3;background:#fff;margin:0;padding:16px 22px;border-bottom:1px solid #EFE9DC;display:flex;align-items:center;gap:8px;border-radius:16px 16px 0 0}
	.tvm-modal .tve-dialog:has(> .sn-rev) > h2 .ti{color:#C9A24A}
	.sn-rev{display:grid;padding:0 22px}
	.sn-grp{display:grid;gap:14px;padding:18px 0;border-top:1px solid #EFE9DC}.sn-grp:first-child{border-top:0}
	.sn-grp h4{margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;font:700 14px Cairo,sans-serif;color:#1F2328}
	.sn-grp h4 > i{width:28px;height:28px;border-radius:8px;background:#FBF6EA;color:#C9A24A;display:inline-flex;align-items:center;justify-content:center;font-size:16px}
	.sn-rev .n{font:600 12px Cairo,sans-serif;background:#F1ECDF;color:#4B5563;border-radius:999px;padding:1px 10px}
	.sn-rev .f{display:grid;gap:7px;margin:0;align-content:start;font:600 12.5px Cairo,sans-serif;color:#4B5563}
	.sn-rev .f input,.sn-rev .f textarea,.sn-rev .f select{font-weight:400;color:#1F2328}
	.sn-rev textarea{min-height:0;line-height:1.8}
	.sn-rev .hint{margin:0;font:400 12px/1.8 Cairo,sans-serif;color:#6B7280}
	.sn-two{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px}
	.sn-md{display:grid;grid-template-columns:86px 1fr;gap:8px}
	.sn-sw{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:2px}
	.sn-sw button,.sn-sw label{all:unset;box-sizing:border-box;position:relative;cursor:pointer;width:30px;height:30px;border-radius:50%;background:var(--c);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:16px;box-shadow:0 0 0 2px #fff,0 0 0 3px rgba(0,0,0,.14);transition:transform .12s}
	.sn-sw button:hover,.sn-sw label:hover{transform:scale(1.08)}
	.sn-sw .on{box-shadow:0 0 0 2px #fff,0 0 0 4px #C9A24A}
	.sn-sw button:focus-visible,.sn-sw label:focus-within{outline:2px solid #C9A24A;outline-offset:4px}
	.sn-sw label{background:conic-gradient(#E5484D,#F5A524,#46A758,#2C8EBB,#6E56CF,#E5484D)}
	.sn-sw label.on{background:var(--c)}
	.sn-sw input[type=color]{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;border:0;padding:0}
	.sn-sw code{font:12px ui-monospace,Consolas,monospace;color:#6B7280;direction:ltr;background:#F6F3EC;padding:3px 8px;border-radius:6px}
	.sn-show{display:inline-flex;flex-wrap:wrap;gap:4px;padding:4px;border-radius:12px;background:#F4EEE2;border:.5px solid #E7E0D0;justify-self:start}
	.sn-show button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;font:600 13px Cairo,sans-serif;color:#4B5563}
	.sn-show button.on{background:#fff;color:#7A1F1F;box-shadow:0 1px 3px rgba(0,0,0,.1)}
	.sn-show button:focus-visible{outline:2px solid #C9A24A}
	.sn-cv{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
	.sn-cv .pv{width:132px;height:62px;border-radius:12px;background:var(--c) center/cover no-repeat;display:inline-flex;align-items:center;justify-content:center;color:rgba(255,255,255,.75);font-size:24px;box-shadow:inset 0 0 0 1px rgba(0,0,0,.06)}
	.sn-rev .sn-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.sn-rev .sn-tools .tvl-search{flex:1;min-width:200px}
	.sn-rev .sn-lh{margin:4px 0 0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;font:700 13.5px Cairo,sans-serif;color:#1F2328}
	.sn-rev .sn-lh small,.sn-grp h4 small{font:400 12px Cairo,sans-serif;color:#6B7280}
	.sn-rev .sn-list{max-height:46vh;overflow:auto;border:1px solid #E7E0D0;border-radius:12px;background:#fff}
	.sn-rev .sn-row{display:flex;align-items:center;gap:12px;padding:10px 14px;border-top:1px solid #F1ECDF;font-size:14px;transition:background .12s}
	.sn-rev .sn-row:first-child{border-top:0}.sn-rev .sn-row:hover{background:#FBF8F1}
	.sn-rev .sn-row .t{flex:1;min-width:0;line-height:1.6}.sn-rev .sn-row .t a{color:#1F2328;text-decoration:none;font-weight:600}.sn-rev .sn-row .t a:hover{color:#7A1F1F;text-decoration:underline}
	.sn-rev .sn-row small{display:flex;flex-wrap:wrap;align-items:center;gap:4px 6px;margin-top:3px;color:#6B7280;font-size:12px}
	.sn-rev .sn-row mark{background:#FFF1C2;color:#6B4E16;padding:0 7px;border-radius:999px;font-size:11.5px}
	.sn-rev .sn-row input[type=checkbox]{width:18px;height:18px;margin:0;accent-color:#1F6B45;cursor:pointer;flex:none}
	.sn-rev .sn-row .star,.sn-rev .sn-row .x{all:unset;cursor:pointer;flex:none;width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;font-size:18px}
	.sn-rev .sn-row .star{color:#B8B0A0}.sn-rev .sn-row .star.on{color:#C9A24A}.sn-rev .sn-row .star:hover{background:#FBF6EA}
	.sn-rev .sn-row .x{color:#B42318;font-size:17px}.sn-rev .sn-row .x:hover{background:#FDECEA}
	.sn-rev .sn-row .star:focus-visible,.sn-rev .sn-row .x:focus-visible{outline:2px solid #C9A24A}
	.sn-rev .sn-empty{padding:14px;margin:0;color:#6B7280;font-size:13px}
	.sn-foot{position:sticky;bottom:0;z-index:3;display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin:0 -22px;padding:12px 22px;background:#fff;border-top:1px solid #EFE9DC;border-radius:0 0 16px 16px}
	@media(max-width:700px){.sn-two{grid-template-columns:1fr}.sn-rev{padding:0 14px}.tvm-modal .tve-dialog:has(> .sn-rev) > h2{padding:14px}.sn-foot{margin:0 -14px;padding:10px 14px;flex-wrap:nowrap}.sn-foot [data-go],.sn-foot [data-save]{flex:1;justify-content:center;white-space:nowrap}.sn-rev .sn-tools .tvl-search{flex-basis:100%}.sn-rev .sn-tools .tve-btn{flex:1;justify-content:center}.sn-rev .sn-row{padding:10px}}
	</style>`;
	const $ = s => root.querySelector(s);

	const paintToday = () => { $('#snHijri').textContent = hijri.text; $('#snOffset').querySelectorAll('[data-off]').forEach(b => { const on = +b.dataset.off === +D.offset; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); }); };
	paintToday();
	$('#snOffset').addEventListener('click', async e => {
		const g = e.currentTarget, b = e.target.closest('[data-off]'); if (!b || g.dataset.busy || +b.dataset.off === +D.offset) return;
		// Shown chosen at once; the date follows the server's answer.
		g.dataset.busy = 1; g.style.opacity = .7; g.querySelectorAll('[data-off]').forEach(x => x.classList.toggle('on', x === b));
		try { const r = await api({ path: '/tawhed/v1/seasons/offset', method: 'POST', data: { offset: +b.dataset.off } }); D.offset = r.offset; hijri = r.hijri; M.toast('حُفظ ضبط التاريخ'); }
		catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); }
		delete g.dataset.busy; g.style.opacity = ''; paintToday();
	});

	const state = f => f.show === 'hide' ? ['مخفي', ''] : f.show === 'always' ? ['ظاهر دائمًا', 'on'] : f.active ? ['ظاهر الآن في الرئيسية', 'on'] : [`يظهر من ${mdText(f.from)} إلى ${mdText(f.to)}`, ''];
	// Items the file's words found since it was made (or that were never decided): the badge that opens the review.
	// A file as the server sent it back; its count of new items stays as it was unless sent (n: known otherwise).
	const put = (r, n) => { files = files.map(x => x.id === r.id ? Object.assign({}, r, { new: r.new != null ? r.new : n != null ? n : x.new }) : x); };
	const newText = n => n === 1 ? 'مادة جديدة مقترحة' : n === 2 ? 'مادتان جديدتان مقترحتان' : (n % 100 >= 3 && n % 100 <= 10 ? n + ' مواد جديدة مقترحة' : n + ' مادة جديدة مقترحة');
	function paint() {
		$('#snFiles').innerHTML = files.length ? files.map(f => { const [st, on] = state(f); return `<div class="sn-card" style="--mc:${esc(f.color)}">
			<h3><i class="ti ti-moon-stars" style="color:${esc(f.color)}"></i>${esc(f.name)}<span class="sn-st ${on}">${esc(st)}</span></h3>
			<p>${M.items(f.count)}${f.desc ? ' · ' + esc(f.desc) : ''}</p>
			${f.new ? `<button class="sn-new" data-rev="${f.id}" title="مراجعتها"><i class="ti ti-sparkles"></i>${newText(f.new)}</button>` : ''}
			<div class="sn-acts"><button class="tve-btn pri" data-rev="${f.id}"><i class="ti ti-list-check"></i>مراجعة المواد</button>
			<button class="tve-btn" data-set="${f.id}"><i class="ti ti-settings"></i>الإعدادات</button>
			<a class="tve-btn" href="${esc(f.url)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>الصفحة</a>
			<button class="tve-btn" data-del="${f.id}" title="حذف الملف"><i class="ti ti-trash"></i></button></div></div>`; }).join('')
			: '<p class="hint">لا ملفات بعد. اختر موسمًا من المقترحة لمراجعة مواده وإنشاء ملفه.</p>';
		$('#snPresets').innerHTML = presets.length ? presets.map(p => `<div class="sn-card" style="--mc:${esc(p.color)}">
			<h3><i class="ti ti-moon-stars" style="color:${esc(p.color)}"></i>${esc(p.name)}</h3><p>${esc(p.desc)}</p>
			<p><small>يظهر في الرئيسية من ${mdText(p.from)} إلى ${mdText(p.to)}</small></p>
			<div class="sn-acts"><button class="tve-btn pri" data-pre="${esc(p.key)}"><i class="ti ti-search"></i>مراجعة المواد وإنشاء الملف</button></div></div>`).join('')
			: '<p class="hint">أُنشئت ملفات كل المواسم المقترحة.</p>';
	}
	paint();

	root.addEventListener('click', e => {
		const b = e.target.closest('button'); if (!b) return;
		if (b.dataset.pre) openReview({ preset: presets.find(p => p.key === b.dataset.pre) });
		else if (b.dataset.rev) openReview({ file: files.find(f => f.id === +b.dataset.rev) });
		else if (b.dataset.set) openSettings(files.find(f => f.id === +b.dataset.set));
		else if (b.dataset.del) delFile(files.find(f => f.id === +b.dataset.del));
		else if (b.id === 'snNew') openReview({ preset: { key: '', name: '', from: '', to: '', color: OWN, kw: [], desc: '' } });
	});

	async function delFile(f) {
		if (!await M.confirmBox({ title: `حذف «${f.name}»؟`, html: '<p>يُحذف الملف وصفحته فقط، وتبقى مواده في أقسامها كما هي.</p>', ok: 'حذف الملف', danger: true })) return;
		try { await api({ path: '/tawhed/v1/seasons/delete', method: 'POST', data: { file: f.id } }); files = files.filter(x => x.id !== f.id); location.reload(); }
		catch (err) { M.toast((err && err.message) || 'تعذّر الحذف', true); }
	}

	// A month and a day (Hijri).
	const mdField = (id, label, v) => { const m = /^(\d+)-(\d+)$/.exec(v || '') || [0, 0, 0]; return `<div class="f"><span>${label}</span><div class="sn-md">
		<select data-md="${id}-d" aria-label="${label}: اليوم">${Array.from({ length: 30 }, (_, i) => `<option${+m[2] === i + 1 ? ' selected' : ''}>${i + 1}</option>`).join('')}</select>
		<select data-md="${id}-m" aria-label="${label}: الشهر">${MONTHS.map((n, i) => `<option value="${i + 1}"${+m[1] === i + 1 ? ' selected' : ''}>${esc(n)}</option>`).join('')}</select></div></div>`; };
	const mdRead = (box, id) => `${box.querySelector(`[data-md="${id}-m"]`).value}-${box.querySelector(`[data-md="${id}-d"]`).value}`;
	// The colours of the seasons to choose from, or any other (the last circle).
	const PAL = [OWN, '#1F5A6B', '#2E7D4F', '#1F6B45', '#2C5D7A', '#4A2E6B', '#6B4E16', '#5A4A3A'];
	const swatches = c => `<div class="sn-sw">${PAL.map(p => `<button type="button" data-sw="${p}" style="--c:${p}" aria-label="لون ${p}"></button>`).join('')}
		<label title="لون آخر"><input type="color" data-f="color" value="${esc(/^#[0-9a-f]{6}$/i.test(c || '') ? c.toLowerCase() : OWN.toLowerCase())}" aria-label="لون آخر"></label><code data-hex></code></div>`;
	const SHOW = [['auto', 'ti-calendar-event', 'في موسمه'], ['always', 'ti-eye', 'دائمًا'], ['hide', 'ti-eye-off', 'مخفي']];
	const fields = (s, ex = {}) => `<section class="sn-grp"><h4><i class="ti ti-id"></i>بيانات الملف</h4>
		<label class="f">اسم الملف<input type="text" data-f="name" maxlength="80" value="${esc(s.name)}" placeholder="مثل: رمضان"></label>
		<div class="f"><span>اللون</span>${swatches(s.color)}</div>
		<label class="f">وصف قصير<textarea data-f="desc" rows="2" maxlength="300" placeholder="سطر يظهر تحت اسم الملف في صفحته">${esc(s.desc || '')}</textarea></label>${ex.cover || ''}</section>
		<section class="sn-grp"><h4><i class="ti ti-calendar-event"></i>الظهور في الرئيسية</h4>${ex.show || ''}
		<div class="sn-two">${mdField('from', 'من', s.from)}${mdField('to', 'إلى', s.to)}</div>
		<p class="hint">بالتاريخ الهجري، في كل عام. خارج هذه المدة تبقى صفحة الملف، ولا يظهر في الرئيسية.</p></section>
		<section class="sn-grp"><h4><i class="ti ti-search"></i>كلمات البحث</h4>
		<textarea data-f="kw" rows="5" aria-label="كلمات البحث">${esc((s.kw || []).join('\n'))}</textarea>
		<p class="hint">كلمة أو عبارة في كل سطر. الكلمة المكتوبة بـ«ال» لا تطابق إلا بها: «المحرم» لا تطابق «محرم» بمعنى الحرام.</p>${ex.again || ''}</section>`;
	// The colour circles and the «show» choice of a window.
	function wireLook(box) {
		const inp = box.querySelector('[data-f="color"]'), sw = box.querySelector('.sn-sw');
		const sync = () => { const c = inp.value.toUpperCase(), own = !PAL.includes(c);
			sw.querySelectorAll('[data-sw]').forEach(b => { const on = b.dataset.sw === c; b.classList.toggle('on', on); b.innerHTML = on ? '<i class="ti ti-check"></i>' : ''; b.setAttribute('aria-pressed', on); });
			const l = inp.parentNode; l.classList.toggle('on', own); l.style.setProperty('--c', c); sw.querySelector('[data-hex]').textContent = c;
			box.querySelectorAll('.sn-cv .pv').forEach(p => p.style.setProperty('--c', c)); };
		sw.addEventListener('click', e => { const b = e.target.closest('[data-sw]'); if (b) { inp.value = b.dataset.sw.toLowerCase(); sync(); } });
		inp.addEventListener('input', sync); sync();
		const seg = box.querySelector('.sn-show');
		if (seg) seg.addEventListener('click', e => { const b = e.target.closest('[data-show]'); if (!b) return; seg.dataset.v = b.dataset.show; seg.querySelectorAll('[data-show]').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b); }); });
	}
	const readFields = box => ({ name: box.querySelector('[data-f="name"]').value.trim(), color: box.querySelector('[data-f="color"]').value, desc: box.querySelector('[data-f="desc"]').value.trim(),
		from: mdRead(box, 'from'), to: mdRead(box, 'to'), kw: box.querySelector('[data-f="kw"]').value.split(/\n|,|،/).map(w => w.trim()).filter(Boolean) });

	function openSettings(f) {
		let cover = f.cover || '';
		const m = M.modal(`<h2><i class="ti ti-settings"></i> إعدادات «${esc(f.name)}»</h2><div class="sn-rev">
			${fields(f, {
				cover: `<div class="f"><span>صورة الغلاف</span><div class="sn-cv"><span class="pv" id="snCv"></span><button type="button" class="tve-btn" data-cv><i class="ti ti-photo"></i>اختيار صورة</button><button type="button" class="tve-btn" data-cvx><i class="ti ti-x"></i>بلا صورة</button></div></div>`,
				show: `<div class="sn-show" role="group" aria-label="الظهور في الرئيسية" data-v="${esc(f.show)}">${SHOW.map(([v, i, t]) => `<button type="button" data-show="${v}" class="${f.show === v ? 'on' : ''}" aria-pressed="${f.show === v}"><i class="ti ${i}"></i>${t}</button>`).join('')}</div>`,
			})}
			<div class="sn-foot"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-device-floppy"></i>حفظ</button></div></div>`, { label: 'إعدادات الملف', wide: true });
		const pc = () => { const p = m.q('#snCv'); p.style.backgroundImage = cover ? `url("${encodeURI(cover).replace(/"/g, '%22')}")` : ''; p.innerHTML = cover ? '' : '<i class="ti ti-moon-stars"></i>'; p.title = cover ? '' : 'بلا صورة: لون الملف وحده'; };
		pc(); wireLook(m.box);
		m.q('[data-cv]').onclick = () => pickMedia({ title: 'صورة الغلاف', library: { type: 'image' } }, a => { cover = (a.sizes && a.sizes.large && a.sizes.large.url) || a.url; pc(); });
		m.q('[data-cvx]').onclick = () => { cover = ''; pc(); };
		m.q('[data-save]').onclick = async () => {
			const v = readFields(m.box);
			if (!v.name) { M.toast('اكتب اسم الملف', true); return; }
			try { const r = await api({ path: '/tawhed/v1/seasons/update', method: 'POST', data: Object.assign(v, { file: f.id, cover, show: m.q('.sn-show').dataset.v }) }); put(r); paint(); m.close(); M.toast('حُفظت الإعدادات'); }
			catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); }
		};
	}

	/* The review: a preset or a new file (made on approval), or a file's items (kept, taken out, added, picked). */
	function openReview({ preset, file }) {
		const making = !file;
		let rows = { in: [], suggested: [] }, keep = new Set(), out = new Set(), picks = new Set(file ? file.picks : []), q = '', pickQ = Promise.resolve();
		const m = M.modal(`<h2><i class="ti ti-list-check"></i> ${making ? (preset.key ? `ملف «${esc(preset.name)}»` : 'ملف جديد') : `مواد «${esc(file.name)}»`}</h2><div class="sn-rev">
			${making ? fields(preset, { again: '<div class="tve-row"><button type="button" class="tve-btn" data-again><i class="ti ti-refresh"></i>ابحث بهذه الكلمات</button></div>' }) : ''}
			<section class="sn-grp"><h4><i class="ti ti-list-check"></i>${making ? 'المواد التي وُجدت' : 'مواد الملف'}${making ? ' <span class="n" data-n>…</span> <small>غير المختارة تُستبعد ولا تُقترح مرة أخرى</small>' : ''}</h4>
			<div class="sn-tools"><label class="tvl-search"><i class="ti ti-search"></i><input type="search" placeholder="ابحث في هذه المواد" data-q aria-label="ابحث في هذه المواد"></label><button type="button" class="tve-btn" data-all><i class="ti ti-checks"></i>اختيار الكل</button><button type="button" class="tve-btn" data-none><i class="ti ti-square"></i>إلغاء الكل</button></div>
			<div id="snBody" style="display:grid;gap:10px"><p class="tve-loading">جارٍ البحث في المواد…</p></div></section>
			<div class="sn-foot"><button type="button" class="tve-btn" data-close>إغلاق</button><button type="button" class="tve-btn pri" data-go><i class="ti ti-check"></i><span></span></button></div></div>`, { label: 'مراجعة المواد', wide: true });
		if (making) wireLook(m.box);
		const body = m.q('#snBody'), go = m.q('[data-go]');
		const label = () => { go.querySelector('span').textContent = making ? `إنشاء الملف بالمواد المختارة (${keep.size})` : `حفظ (${[...keep].filter(id => !rows.in.some(r => r.id === id)).length} جديدة، ${out.size} تُزال)`; };
		const row = (r, inFile) => `<div class="sn-row" data-id="${r.id}">
			${inFile ? `<button type="button" class="star${picks.has(r.id) ? ' on' : ''}" data-pick title="ابدأ من هنا"><i class="ti ti-star${picks.has(r.id) ? '-filled' : ''}"></i></button>` : `<input type="checkbox" data-keep${keep.has(r.id) ? ' checked' : ''}>`}
			<span class="t"><a href="${esc(r.url)}" target="_blank" rel="noopener">${esc(r.title)}</a><small><span>${esc(r.secName)} · ${fmt(r.date)}</span>${r.hits.map(h => `<mark>${esc(h)}</mark>`).join('')}</small></span>
			${inFile ? `<button type="button" class="x" data-out title="إزالة من الملف"><i class="ti ti-${out.has(r.id) ? 'arrow-back-up' : 'x'}"></i></button>` : ''}</div>`;
		const match = r => !q || (r.title + ' ' + r.secName).includes(q);
		function draw() {
			const sug = rows.suggested.filter(match), inn = rows.in.filter(match);
			const none = t => `<p class="sn-empty">${t}</p>`;
			body.innerHTML = making
				? `<div class="sn-list">${sug.map(r => row(r, false)).join('') || none('لم تُوجد مواد بهذه الكلمات.')}</div>`
				: `<h5 class="sn-lh">في الملف <span class="n">${rows.in.length}</span><small>النجمة تضع المادة في «ابدأ من هنا» (حتى 12)، وتُحفظ فورًا</small></h5>
				<div class="sn-list">${inn.map(r => row(r, true)).join('') || none('لا مواد.')}</div>
				<h5 class="sn-lh">مقترحة جديدة <span class="n">${rows.suggested.length}</span><small>غير المختارة تُستبعد ولا تُقترح مرة أخرى</small></h5>
				<div class="sn-list">${sug.map(r => row(r, false)).join('') || none('لا مواد مقترحة.')}</div>`;
			const n = m.q('[data-n]'); if (n) n.textContent = rows.suggested.length;
			body.querySelectorAll('.sn-row').forEach(el => { const id = +el.dataset.id; if (out.has(id)) el.style.opacity = .45; });
			label();
		}
		body.addEventListener('change', e => { if (e.target.matches('[data-keep]')) { const id = +e.target.closest('.sn-row').dataset.id; e.target.checked ? keep.add(id) : keep.delete(id); label(); } });
		body.addEventListener('click', e => {
			const b = e.target.closest('button'); if (!b) return; const id = +b.closest('.sn-row').dataset.id;
			if (b.matches('[data-pick]')) {
				// Saved at once (not with «حفظ»): a star is easily lost when the window is closed.
				const had = picks.has(id);
				if (!had && picks.size >= 12) { M.toast('حتى 12 مادة', true); return; }
				had ? picks.delete(id) : picks.add(id); draw();
				// One save at a time, each with the stars as they are when it goes: quick clicks never end on an older set.
				pickQ = pickQ.then(() => api({ path: '/tawhed/v1/seasons/items', method: 'POST', data: { file: file.id, add: [], remove: [], exclude: [], picks: [...picks] } })
					.then(r => { put(r); paint(); M.toast(had ? 'أُزيلت من «ابدأ من هنا»' : 'أُضيفت إلى «ابدأ من هنا»'); })
					.catch(err => { had ? picks.add(id) : picks.delete(id); draw(); M.toast((err && err.message) || 'تعذّر الحفظ', true); }));
			}
			if (b.matches('[data-out]')) { out.has(id) ? out.delete(id) : out.add(id); picks.delete(id); draw(); }
		});
		m.q('[data-q]').addEventListener('input', e => { q = e.target.value.trim(); draw(); });
		m.q('[data-all]').onclick = () => { rows.suggested.filter(match).forEach(r => keep.add(r.id)); draw(); };
		m.q('[data-none]').onclick = () => { rows.suggested.filter(match).forEach(r => keep.delete(r.id)); draw(); };
		async function load(kw) {
			body.innerHTML = '<p class="tve-loading">جارٍ البحث في المواد…</p>';
			const qs = file ? `file=${file.id}` : `season=${encodeURIComponent(preset.key || '')}` + (kw ? `&kw=${encodeURIComponent(kw.join('\n'))}` : '');
			try {
				rows = await api({ path: '/tawhed/v1/seasons/review?' + qs });
				keep = new Set(rows.suggested.map(r => r.id)); // all found are kept until unticked
				draw();
			} catch (err) { body.innerHTML = `<p class="tve-notice bad">${esc((err && err.message) || 'تعذّر البحث')}</p>`; }
		}
		if (making) m.q('[data-again]').onclick = () => { const v = readFields(m.box); if (!v.kw.length) { M.toast('اكتب كلمة واحدة على الأقل', true); return; } load(v.kw); };
		go.onclick = async () => {
			go.disabled = true;
			const notKept = rows.suggested.filter(r => !keep.has(r.id)).map(r => r.id);
			try {
				if (making) {
					const v = readFields(m.box);
					if (!v.name) { M.toast('اكتب اسم الملف', true); go.disabled = false; return; }
					if (!keep.size && !await M.confirmBox({ title: 'ملف بلا مواد؟', html: '<p>لم تختر أي مادة. يُنشأ الملف فارغًا، ولا يظهر في الرئيسية حتى تُضاف إليه مواد.</p>', ok: 'إنشاء' })) { go.disabled = false; return; }
					const r = await api({ path: '/tawhed/v1/seasons/create', method: 'POST', data: Object.assign(v, { season: preset.key, show: 'auto', items: [...keep], excluded: notKept }) });
					files.push(Object.assign(r, { new: 0 })); presets = presets.filter(p => p.key !== preset.key);
					M.toast(`أُنشئ «${r.name}»، وفيه ` + (r.count ? M.items(r.count) : 'لا مواد بعد'));
				} else {
					const add = [...keep].filter(id => !rows.in.some(r => r.id === id));
					const r = await api({ path: '/tawhed/v1/seasons/items', method: 'POST', data: { file: file.id, add, remove: [...out], exclude: notKept, picks: [...picks].filter(id => !out.has(id)) } });
					put(r, 0); // every suggestion was just decided
					M.toast('حُفظت مواد الملف');
				}
				paint(); m.close();
			} catch (err) { M.toast((err && err.message) || 'تعذّر الحفظ', true); go.disabled = false; }
		};
		if (making && !preset.key) { body.innerHTML = '<p class="hint">اكتب اسم الملف وكلماته، ثم «ابحث بهذه الكلمات».</p>'; label(); }
		else load();
	}
})();
