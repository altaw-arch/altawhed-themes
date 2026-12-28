/* «جدول البث»: the live broadcasts shown in the home page, under its opening (owner's idea, 11 Dec 2026). Each is weekly (one or
   more days at a time) or on one day; times are the site's (its time zone, Settings ← General). Saved as one list
   through tawhed/v1/settings/live (inc/live.php), which answers with the next times as the home page will show them. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
	const ORDER = [6, 0, 1, 2, 3, 4, 5]; // the week as it is read here: السبت first
	let items = JSON.parse(JSON.stringify(D.all || [])), upcoming = D.upcoming || [];
	const sheikhName = id => { const s = D.sheikhs.find(x => x.id === +id); return s ? s.name : ''; };
	const seriesName = id => { const s = D.series.find(x => x.id === +id); return s ? s.name : ''; };
	const platform = u => /youtu\.?be/i.test(u) ? ['ti-brand-youtube', 'يوتيوب'] : /facebook\.com|fb\.watch/i.test(u) ? ['ti-brand-facebook', 'فيسبوك'] : /t\.me|telegram/i.test(u) ? ['ti-brand-telegram', 'تليجرام'] : /zoom\.us/i.test(u) ? ['ti-video', 'زوم'] : u ? ['ti-link', 'رابط'] : ['ti-link-off', 'بلا رابط'];
	const fmt12 = t => { if (!t) return ''; const [h, m] = t.split(':').map(Number); return `${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'ص' : 'م'}`; };
	const when = x => (x.mode === 'once' ? (x.date ? new Date(x.date + 'T00:00:00').toLocaleDateString('ar-EG-u-nu-latn', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : 'بلا تاريخ')
		: (x.days.length === 7 ? 'كل يوم' : x.days.length ? 'كل أسبوع: ' + ORDER.filter(d => x.days.includes(d)).map(d => DAYS[d]).join('، ') : 'بلا أيام')) + ' · ' + (fmt12(x.time) || 'بلا ساعة') + (x.label ? ' · ' + x.label : '');
	const fmtAt = ms => new Date(ms).toLocaleString('ar-EG-u-nu-latn', { timeZone: D.tz || undefined, weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' });

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-broadcast"></i> جدول البث المباشر</h1><span class="tve-status" id="lvCount"></span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.home)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض الرئيسية</a>
			<button class="tve-btn pri" id="lvAdd"><i class="ti ti-plus"></i>إضافة موعد</button>
		</div>
	</div>
	<section class="tve-card tvm-live-show"><div class="tve-body">
		<label class="tvm-sw"><input type="checkbox" id="lvShow"${D.show ? ' checked' : ''}><span class="tvm-sw-k" aria-hidden="true"></span>
			<span><b>عرض البث في الموقع</b><small id="lvShowHint"></small></span></label>
	</div></section>
	<p class="hint">يظهر الجدول في قسم أعلى الرئيسية تحت الإحصاءات، مرتبًا بالأيام: لكل درس موعده بتوقيت الموقع (${esc(D.tz || '')}، من <a href="${esc(D.settings)}">إعدادات ← عام</a>) وأيقونة منصته. لا موعد قادم = لا قسم.<br>
	<b>يوتيوب:</b> إن كان الرابط رابط القناة (مثل youtube.com/@القناة) أو رابط البث نفسه، عرف الموقع وحده بدء البث: يسأل يوتيوب من قبل الموعد بخمس دقائق، كل خمس دقائق، حتى نصف ساعة بعده؛ فإن بدأ صار «مباشر الآن» برابط البث نفسه، وإن لم يبدأ كفّ عن السؤال وأُخفي الموعد.</p>
	<div id="tveNotice"></div>
	<div class="tvm-live-list" id="lvList"></div>
	<section class="tve-card" style="margin-top:16px"><h2><i class="ti ti-calendar-time"></i>القادم كما يظهر في الموقع</h2><div class="tve-body" id="lvNext"></div></section>`;
	const st = document.createElement('style');
	st.textContent = `
.tvm-live-list{display:grid;gap:10px}
.tvm-lv{display:flex;align-items:center;gap:14px;padding:14px 16px;background:#fff;border:1px solid var(--line,#E7E0D0);border-radius:14px}
.tvm-lv.off{opacity:.55}
.tvm-lv .ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;background:#FBF3F3;color:#7A1F1F;flex:none}
.tvm-lv .b{flex:1;min-width:0}.tvm-lv .b b{display:block;font-size:15px}.tvm-lv .b small{display:block;color:var(--ink-2,#6B6B6B);font-size:12.5px;line-height:1.7}
.tvm-lv .a{display:flex;gap:6px;flex:none}
.tvm-lv-empty{padding:28px;text-align:center;color:var(--ink-2,#6B6B6B);background:#fff;border:1px dashed var(--line,#E7E0D0);border-radius:14px}
.tvm-days{display:flex;flex-wrap:wrap;gap:6px}
.tvm-days label{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border:1px solid var(--line,#E7E0D0);border-radius:999px;cursor:pointer;font-size:13px}
.tvm-days input{accent-color:#1F6B45}
.tvm-days label:has(input:checked){background:#EAF3EE;border-color:#1F6B45;color:#1F6B45;font-weight:700}
.tvm-next li{padding:6px 0;border-bottom:1px dashed var(--line,#E7E0D0);font-size:13.5px}.tvm-next li:last-child{border:0}
.tvm-live-show{margin-bottom:12px}
.tvm-sw{display:flex;align-items:center;gap:14px;cursor:pointer}
.tvm-sw input{position:absolute;opacity:0;width:1px;height:1px}
.tvm-sw-k{position:relative;flex:none;width:48px;height:26px;border-radius:999px;background:#D9D2C3;transition:background .2s}
.tvm-sw-k::after{content:"";position:absolute;top:3px;right:3px;width:20px;height:20px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .2s}
.tvm-sw input:checked + .tvm-sw-k{background:#1F6B45}
.tvm-sw input:checked + .tvm-sw-k::after{transform:translateX(-22px)}
.tvm-sw input:focus-visible + .tvm-sw-k{outline:2px solid #3FA36E;outline-offset:2px}
.tvm-sw b{display:block;font-size:15px}.tvm-sw small{display:block;color:var(--ink-2,#6B6B6B);font-size:12.5px}`;
	document.head.appendChild(st);

	function paint() {
		$('#lvCount').textContent = items.length ? `${items.length} ${items.length === 1 ? 'موعد' : items.length === 2 ? 'موعدان' : items.length % 100 >= 3 && items.length % 100 <= 10 ? 'مواعيد' : 'موعدًا'}` : '';
		$('#lvList').innerHTML = items.length ? items.map((x, i) => { const [ic, pn] = platform(x.link); return `
			<div class="tvm-lv${x.on ? '' : ' off'}">
				<span class="ic" title="${esc(pn)}"><i class="ti ${ic}"></i></span>
				<div class="b"><b>${esc(x.title || '(بلا عنوان)')}</b>
					<small>${esc(when(x))} · ${esc(x.dur)} دقيقة</small>
					<small>${esc([sheikhName(x.sheikh), seriesName(x.series) ? 'سلسلة: ' + seriesName(x.series) : ''].filter(Boolean).join(' · ') || '—')}</small>
					${Object.entries(x.moves || {}).map(([d, to]) => `<small style="color:#8A6A1F"><i class="ti ti-calendar-event"></i> ${esc(dayLabel(d))}: ${to === 'cancel' ? 'أُلغي' : 'نُقل إلى ' + esc(dayLabel(to.slice(0, 10))) + ' · ' + esc(fmt12(to.slice(11)))}</small>`).join('')}</div>
				<div class="a">
					<button class="tve-btn" data-tg="${i}" title="${x.on ? 'إيقافه مؤقتًا' : 'تشغيله'}"><i class="ti ti-${x.on ? 'eye' : 'eye-off'}"></i></button>
					${x.mode === 'weekly' ? `<button class="tve-btn" data-mv="${i}" title="نقل موعد واحد إلى يوم أو ساعة أخرى، أو إلغاؤه"><i class="ti ti-calendar-time"></i>الموعد القادم</button>` : ''}
					<button class="tve-btn" data-ed="${i}"><i class="ti ti-pencil"></i>تعديل</button>
					<button class="tve-btn" data-rm="${i}" aria-label="حذف"><i class="ti ti-trash"></i></button>
				</div>
			</div>`; }).join('') : '<div class="tvm-lv-empty"><i class="ti ti-broadcast" style="font-size:28px"></i><p>لا مواعيد بعد. أضف موعد البث الأول.</p></div>';
		$('#lvNext').innerHTML = upcoming.length ? `<ul class="tvm-next">${upcoming.map(u => `<li><b>${esc(fmtAt(u.start))}</b> — ${esc(u.title)}${u.sheikh ? ' · ' + esc(u.sheikh) : ''}</li>`).join('')}</ul>` : '<p class="hint">لا بث في الأسبوعين القادمين، فلا يظهر المربع في الرئيسية.</p>';
	}

	let good = JSON.stringify(items); // as the site has it: what could not be saved is not left on the screen
	async function save(msg) {
		try {
			const r = await api({ path: '/tawhed/v1/settings/live', method: 'POST', data: { items } });
			items = r.all || []; upcoming = r.upcoming || []; good = JSON.stringify(items);
			paint(); M.toast(msg || 'حُفظ الجدول');
		} catch (e) { items = JSON.parse(good); paint(); M.toast('تعذّر الحفظ: ' + (e.message || ''), true); }
	}

	// A day as written here: «الأحد 13/12/2026».
	const dayLabel = d => { const dt = new Date(d + 'T12:00:00'); return isNaN(dt) ? d : dt.toLocaleDateString('ar-EG-u-nu-latn', { weekday: 'long' }) + ' ' + dt.getDate() + '/' + (dt.getMonth() + 1) + '/' + dt.getFullYear(); };
	// One time of a weekly broadcast moved or cancelled (owner's request, 11 Dec 2026); the next ones keep their day and hour.
	function move(i) {
		const x = items[i];
		const times = upcoming.filter(u => String(u.id).startsWith(x.id + '-') && u.day).slice(0, 4);
		const days = [...new Set(times.map(u => u.day).concat(Object.keys(x.moves || {})))].sort().slice(0, 6);
		if (!days.length) return M.toast('لا موعد قادم لهذا الدرس في الأسبوعين القادمين', true);
		const m = M.modal(`<h2>الموعد القادم: ${esc(x.title)}</h2>
			<div class="tve-body" style="display:grid;gap:12px">
				<label class="f">أي موعد؟<select id="mvDay">${days.map(d => `<option value="${esc(d)}">${esc(dayLabel(d))}${x.moves && x.moves[d] ? ' (معدَّل)' : ''}</option>`).join('')}</select></label>
				<div class="tvm-seg" role="radiogroup" style="grid-template-columns:1fr 1fr 1fr"><label><input type="radio" name="mvAct" value="move" checked> نقله إلى</label><label><input type="radio" name="mvAct" value="cancel"> إلغاؤه</label><label><input type="radio" name="mvAct" value="reset"> إعادته كما كان</label></div>
				<div class="tve-row" id="mvTo" style="gap:10px">
					<label class="f" style="flex:1">اليوم<input id="mvDate" type="date" lang="en" dir="ltr"></label>
					<label class="f" style="flex:1">الساعة<input id="mvTime" type="time" lang="en" dir="ltr" value="${esc(x.time)}"></label>
				</div>
				<p class="hint">يتغيّر هذا الموعد وحده، ويبقى الدرس بعده على يومه وساعته كل أسبوع. والموعد المعدَّل يظهر في الرئيسية بتاريخه.</p>
				<p class="err" id="mvErr"></p>
			</div>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إغلاق</button><button type="button" class="tve-btn pri" id="mvOk"><i class="ti ti-check"></i>حفظ</button></div>`, { label: 'الموعد القادم' });
		const fill = () => { const d = m.q('#mvDay').value, cur = (x.moves || {})[d]; m.q('#mvDate').value = cur && cur !== 'cancel' ? cur.slice(0, 10) : d; m.q('#mvTime').value = cur && cur !== 'cancel' ? cur.slice(11) : x.time; };
		const act = () => m.box.querySelector('input[name=mvAct]:checked').value;
		m.q('#mvDay').addEventListener('change', fill); fill();
		m.box.querySelectorAll('input[name=mvAct]').forEach(r => r.addEventListener('change', () => { m.q('#mvTo').style.display = act() === 'move' ? '' : 'none'; }));
		m.q('#mvOk').addEventListener('click', () => {
			const d = m.q('#mvDay').value, a = act(), moves = Object.assign({}, x.moves || {});
			if (a === 'reset') delete moves[d];
			else if (a === 'cancel') moves[d] = 'cancel';
			else {
				const nd = m.q('#mvDate').value, nt = m.q('#mvTime').value;
				if (!nd || !nt) { m.q('#mvErr').textContent = 'اختر اليوم والساعة.'; return; }
				if (nd === d && nt === x.time) delete moves[d]; else moves[d] = nd + ' ' + nt;
			}
			x.moves = moves;
			m.close(); save(a === 'cancel' ? 'أُلغي هذا الموعد' : a === 'reset' ? 'عاد الموعد كما كان' : 'نُقل الموعد');
		});
	}

	function edit(i) {
		const x = i == null ? { title: '', sheikh: 0, series: 0, link: '', mode: 'weekly', days: [], date: '', time: '', label: '', dur: 60, on: true } : JSON.parse(JSON.stringify(items[i]));
		const m = M.modal(`<h2>${i == null ? 'موعد بث جديد' : 'تعديل الموعد'}</h2>
			<div class="tve-body" style="display:grid;gap:12px">
				<label class="f">العنوان<input id="lvT" value="${esc(x.title)}" placeholder="مثال: شرح كتاب التوحيد"></label>
				<div class="tve-row" style="gap:10px"><div class="f" style="flex:1"><span>الشيخ</span><div id="lvSk"></div></div><div class="f" style="flex:1"><span>السلسلة (اختياري)</span><div id="lvSer"></div></div></div>
				<label class="f">رابط البث<input id="lvL" dir="ltr" value="${esc(x.link)}" placeholder="https://www.youtube.com/@channel/live"><small class="hint">يوتيوب أو فيسبوك أو تليجرام أو زوم أو غيرها. يُفتح من زر «شاهد الآن».</small></label>
				<div class="f"><span>التكرار</span><div class="tvm-seg" role="radiogroup" style="grid-template-columns:1fr 1fr">
					<label><input type="radio" name="lvMode" value="weekly"${x.mode !== 'once' ? ' checked' : ''}> كل أسبوع</label>
					<label><input type="radio" name="lvMode" value="once"${x.mode === 'once' ? ' checked' : ''}> مرة واحدة</label></div></div>
				<div class="f" id="lvDaysF"><span>الأيام</span><div class="tvm-days">${ORDER.map(d => `<label><input type="checkbox" value="${d}"${x.days.includes(d) ? ' checked' : ''}> ${DAYS[d]}</label>`).join('')}</div></div>
				<label class="f" id="lvDateF">التاريخ<input id="lvDate" type="date" lang="en" dir="ltr" value="${esc(x.date)}"></label>
				<div class="tve-row" style="gap:10px">
					<label class="f" style="flex:1">الساعة (بتوقيت الموقع)<input id="lvTime" type="time" lang="en" dir="ltr" value="${esc(x.time)}"></label>
					<label class="f" style="flex:1">المدة بالدقائق<input id="lvDur" type="number" lang="en" dir="ltr" min="5" max="600" step="5" value="${esc(x.dur)}"></label>
				</div>
				<label class="f">ملاحظة بجانب الوقت (اختياري)<input id="lvLabel" value="${esc(x.label)}" placeholder="مثال: بعد صلاة المغرب" maxlength="60"></label>
				<p class="err" id="lvErr"></p>
			</div>
			<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button><button type="button" class="tve-btn pri" id="lvOk"><i class="ti ti-check"></i>حفظ الموعد</button></div>`, { label: 'موعد البث', wide: true });
		const sk = TawhedCombo.create(m.q('#lvSk'), { placeholder: 'اختر الشيخ', items: [{ value: '0', label: 'بلا شيخ' }].concat(D.sheikhs.map(A.sheikhItem)), value: String(x.sheikh || 0), onChange: v => { x.sheikh = +v; } });
		const se = TawhedCombo.create(m.q('#lvSer'), { placeholder: 'اختر السلسلة', items: [{ value: '0', label: 'بلا سلسلة' }].concat(D.series.map(s => ({ value: String(s.id), label: esc(s.name) }))), value: String(x.series || 0), onChange: v => { x.series = +v; } });
		const modeNow = () => m.box.querySelector('input[name=lvMode]:checked').value;
		const showMode = () => { const once = modeNow() === 'once'; m.q('#lvDaysF').style.display = once ? 'none' : ''; m.q('#lvDateF').style.display = once ? '' : 'none'; };
		m.box.querySelectorAll('input[name=lvMode]').forEach(r => r.addEventListener('change', showMode)); showMode();
		m.q('#lvOk').addEventListener('click', () => {
			x.title = m.q('#lvT').value.trim(); x.link = m.q('#lvL').value.trim(); x.mode = modeNow();
			x.days = [...m.box.querySelectorAll('.tvm-days input:checked')].map(c => +c.value);
			x.date = m.q('#lvDate').value; x.time = m.q('#lvTime').value; x.dur = Math.max(5, Math.min(600, +m.q('#lvDur').value || 60)); x.label = m.q('#lvLabel').value.trim();
			const err = !x.title ? 'اكتب عنوان البث.' : !x.time ? 'اختر ساعة البث.' : x.mode === 'once' && !x.date ? 'اختر تاريخ البث.' : x.mode !== 'once' && !x.days.length ? 'اختر يومًا واحدًا على الأقل.' : x.link && !/^https?:\/\/\S+\.\S+/i.test(x.link) ? 'الرابط يجب أن يبدأ بـ https://' : '';
			if (err) { m.q('#lvErr').textContent = err; return; }
			if (i == null) items.push(x); else items[i] = x;
			m.close(); save(i == null ? 'أُضيف الموعد' : 'حُفظ الموعد');
		});
		m.q('#lvT').focus();
	}

	// «عرض البث في الموقع»: off by default; saved at once.
	const paintShow = () => { $('#lvShowHint').textContent = $('#lvShow').checked ? 'الجدول ظاهر في الرئيسية.' : 'الجدول مخفي عن زوار الموقع، والمواعيد محفوظة كما هي.'; };
	$('#lvShow').addEventListener('change', async e => {
		const on = e.target.checked; paintShow();
		try { const r = await api({ path: '/tawhed/v1/settings/live', method: 'POST', data: { show: on } }); M.toast(r.show ? 'صار جدول البث ظاهرًا في الموقع' : 'أُخفي جدول البث من الموقع'); }
		catch (err) { e.target.checked = !on; paintShow(); M.toast('تعذّر الحفظ: ' + (err.message || ''), true); }
	});
	paintShow();
	$('#lvAdd').addEventListener('click', () => edit(null));
	$('#lvList').addEventListener('click', async e => {
		const mv = e.target.closest('[data-mv]'); if (mv) { move(+mv.dataset.mv); return; }
		const ed = e.target.closest('[data-ed]'); if (ed) { edit(+ed.dataset.ed); return; }
		const tg = e.target.closest('[data-tg]'); if (tg) { const x = items[+tg.dataset.tg]; x.on = !x.on; save(x.on ? 'عاد الموعد إلى الجدول' : 'أُوقف الموعد مؤقتًا'); return; }
		const rm = e.target.closest('[data-rm]');
		if (rm) {
			const x = items[+rm.dataset.rm];
			if (await M.confirmBox({ title: 'حذف الموعد', html: `<p>حذف «${esc(x.title)}» من جدول البث؟</p>`, ok: 'حذف', danger: true })) { items.splice(+rm.dataset.rm, 1); save('حُذف الموعد'); }
		}
	});
	paint();
})();
