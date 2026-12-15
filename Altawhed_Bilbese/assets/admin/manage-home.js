/* «الرئيسية والقائمة»: home blocks (shown / order / how many items), the top menu (order, label, target),
   social links (empty = hidden) and the page shown by «عن الجمعية». One option, tawhed_site, via tawhed/v1/settings/site. */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const clone = x => JSON.parse(JSON.stringify(x));
	let st = clone(D.site), saved = JSON.stringify(D.site);
	const isDirty = () => JSON.stringify(st) !== saved;

	root.innerHTML = `
	<div class="tve-head">
		<h1><i class="ti ti-home-cog"></i> الرئيسية والقائمة</h1><span class="tve-status" id="hmDirty"></span>
		<div class="acts">
			<a class="tve-btn" href="${esc(D.menu.home[1])}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>عرض الموقع</a>
			<button class="tve-btn pri" id="hmSave"><i class="ti ti-device-floppy"></i>حفظ</button>
		</div>
	</div>
	<div id="tveNotice"></div>
	<div class="tvm-split even">
		<section class="tve-card">
			<h2><i class="ti ti-layout-rows"></i>أجزاء الرئيسية</h2>
			<div class="tve-body">
				<p class="hint">اختر ما يظهر في الرئيسية وترتيبه وعدد المواد في كل جزء. الجزء الذي ليس فيه مواد لا يظهر في الموقع.</p>
				<ol class="tvm-rows" id="hmBlocks"></ol>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-menu-2"></i>القائمة العلوية</h2>
			<div class="tve-body">
				<p class="hint">رتّب عناصر القائمة واختر ما يظهر منها. اترك الرابط فارغًا ليُستعمل رابط القسم.</p>
				<ol class="tvm-rows" id="hmMenu"></ol>
				<div class="tve-row"><button class="tve-btn" id="hmAddLink"><i class="ti ti-plus"></i>رابط آخر</button></div>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-share"></i>روابط التواصل</h2>
			<div class="tve-body">
				<p class="hint">تظهر في الفوتر. الرابط الفارغ لا تظهر أيقونته.</p>
				<div class="tvm-social" id="hmSocial"></div>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-sun-moon"></i>الوضع الافتراضي للموقع</h2>
			<div class="tve-body">
				<p class="hint">ما يراه الزائر أول مرة. زر الوضع في أعلى الموقع يبقى لكل زائر ليختار لنفسه، ويُحفظ اختياره في جهازه.</p>
				<div class="tvm-seg" id="hmScheme" role="radiogroup">
					<label><input type="radio" name="hmScheme" value="light"> فاتح</label>
					<label><input type="radio" name="hmScheme" value="dark"> داكن</label>
					<label><input type="radio" name="hmScheme" value="auto"> حسب جهاز الزائر</label>
				</div>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-message-question"></i>«أرسل استشارتك»</h2>
			<div class="tve-body">
				<p class="hint">ما يفتحه الزر للزائر.</p>
				<div class="tvm-seg" id="hmAskMode" role="radiogroup">
					<label><input type="radio" name="hmAskMode" value="bot"> بوت تليجرام</label>
					<label><input type="radio" name="hmAskMode" value="form"> نموذج الموقع</label>
					<label><input type="radio" name="hmAskMode" value="link"> رابط آخر</label>
				</div>
				<label class="f" data-askf="bot" style="margin-top:10px">رابط بوت الاستشارات<input type="url" dir="ltr" id="hmAskBot" placeholder="https://t.me/...bot"></label>
				<p class="hint" data-askf="form" style="margin-top:10px">تصل الأسئلة إلى لوحة التحكم، ويصلك بكل سؤال بريد.</p>
				<label class="f" data-askf="link" style="margin-top:10px">الرابط (واتساب، نموذج خارجي…)<input type="url" dir="ltr" id="hmAsk" placeholder="https://..."></label>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-info-circle"></i>«عن الجمعية»</h2>
			<div class="tve-body">
				<p class="hint">صفحة «عن الجمعية» (التي يفتحها زرها في الفوتر في نافذة داخلية) لها محررها الخاص الآن: الشعار، والبطاقات وتفاصيلها، والبيانات الرسمية، وأزرار التواصل.</p>
				<div class="tve-row"><a class="tve-btn pri" href="${esc(D.aboutEditor)}"><i class="ti ti-pencil"></i>تحرير «عن الجمعية»</a></div>
			</div>
		</section>
	</div>`;

	const arrows = (k, n, what) => `<span class="tvm-arrows"><button type="button" class="tvm-ib" data-mv="-1" data-k="${k}" aria-label="تقديم ${esc(what)}" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-k="${k}" aria-label="تأخير ${esc(what)}" ${k === n - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>`;
	const grip = '<button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button>';

	function paintBlocks() {
		$('#hmBlocks').innerHTML = st.home.map((b, k) => {
			const [label, ti] = D.blocks[b.key];
			return `<li class="tvm-r${b.on ? '' : ' off'}" data-sort="${b.key}">
				${grip}<i class="ti ${esc(ti)} tvm-ri"></i><b class="tvm-rl">${esc(label)}</b>
				<label class="tvm-cnt-in" title="عدد المواد">العدد<input type="number" min="1" max="24" value="${b.count}" data-count="${k}" aria-label="عدد مواد ${esc(label)}"></label>
				<label class="tve-toggle" title="يظهر في الرئيسية"><input type="checkbox" data-on="${k}" ${b.on ? 'checked' : ''} aria-label="إظهار ${esc(label)}"></label>
				${arrows(k, st.home.length, label)}
			</li>`;
		}).join('');
	}
	function paintMenu() {
		$('#hmMenu').innerHTML = st.menu.map((m, k) => {
			const def = D.menu[m.key], custom = !def;
			return `<li class="tvm-r tvm-mr${m.on ? '' : ' off'}" data-sort="${esc(m.key)}">
				${grip}
				<div class="tvm-mf">
					<input type="text" value="${esc(m.label)}" data-label="${k}" placeholder="${esc(def ? def[0] : 'اسم الرابط')}" aria-label="اسم العنصر">
					<input type="text" dir="ltr" value="${esc(m.url)}" data-url="${k}" placeholder="${esc(def ? def[1] : 'https://...')}" aria-label="رابط ${esc(m.label)}">
				</div>
				<label class="tve-toggle" title="يظهر في القائمة"><input type="checkbox" data-on="${k}" ${m.on ? 'checked' : ''} aria-label="إظهار ${esc(m.label)}"></label>
				${arrows(k, st.menu.length, m.label)}
				${custom ? `<button type="button" class="tvm-ib tvm-ib-del" data-rm="${k}" aria-label="حذف ${esc(m.label)}"><i class="ti ti-trash"></i></button>` : ''}
			</li>`;
		}).join('');
	}
	function paintSocial() {
		$('#hmSocial').innerHTML = Object.entries(D.social).map(([key, [label, ti]]) => `
			<label class="tvm-soc"><i class="ti ${esc(ti)}" aria-hidden="true"></i><span>${esc(label)}</span>
			<input type="url" dir="ltr" data-soc="${key}" value="${esc(st.social[key] || '')}" placeholder="https://..."></label>`).join('');
	}
	function paintDirty() { const d = isDirty(); $('#hmDirty').textContent = d ? 'تعديلات غير محفوظة' : ''; $('#hmDirty').classList.toggle('tvm-warn', d); }
	const touch = () => paintDirty();

	// Blocks
	$('#hmBlocks').addEventListener('input', e => {
		const c = e.target.closest('[data-count]'); if (c) { st.home[+c.dataset.count].count = Math.max(1, Math.min(24, parseInt(c.value, 10) || 1)); touch(); }
	});
	$('#hmBlocks').addEventListener('change', e => {
		const o = e.target.closest('[data-on]'); if (o) { st.home[+o.dataset.on].on = o.checked; o.closest('.tvm-r').classList.toggle('off', !o.checked); touch(); }
		const c = e.target.closest('[data-count]'); if (c) c.value = st.home[+c.dataset.count].count;
	});
	// Menu
	$('#hmMenu').addEventListener('input', e => {
		const l = e.target.closest('[data-label]'); if (l) { st.menu[+l.dataset.label].label = l.value; touch(); }
		const u = e.target.closest('[data-url]'); if (u) { st.menu[+u.dataset.url].url = u.value.trim(); touch(); }
	});
	$('#hmMenu').addEventListener('change', e => { const o = e.target.closest('[data-on]'); if (o) { st.menu[+o.dataset.on].on = o.checked; o.closest('.tvm-r').classList.toggle('off', !o.checked); touch(); } });
	$('#hmAddLink').addEventListener('click', () => {
		if (st.menu.filter(m => !D.menu[m.key]).length >= 10) { M.toast('الحد الأقصى عشرة روابط إضافية', true); return; }
		st.menu.push({ key: 'custom-' + Date.now().toString(36), label: '', url: '', on: true }); paintMenu(); touch();
		$('#hmMenu').lastElementChild.querySelector('[data-label]').focus();
	});
	// Move by arrows / remove, in both lists.
	const listOf = el => el.id === 'hmBlocks' ? 'home' : 'menu';
	const repaint = which => which === 'home' ? paintBlocks() : paintMenu();
	['#hmBlocks', '#hmMenu'].forEach(sel => {
		const el = $(sel), which = listOf(el);
		el.addEventListener('click', e => {
			const mv = e.target.closest('[data-mv]');
			if (mv) {
				const k = +mv.dataset.k, to = k + +mv.dataset.mv; if (to < 0 || to >= st[which].length) return;
				st[which] = M.move(st[which], k, to); repaint(which); touch();
				el.querySelector(`[data-mv="${mv.dataset.mv}"][data-k="${to}"]`)?.focus();
			}
			const rm = e.target.closest('[data-rm]');
			if (rm) { st.menu.splice(+rm.dataset.rm, 1); paintMenu(); touch(); }
		});
		M.sortable(el, { onEnd: ids => { st[which] = ids.map(id => st[which].find(x => x.key === id)); repaint(which); touch(); } });
	});
	// Social
	$('#hmSocial').addEventListener('input', e => { const s = e.target.closest('[data-soc]'); if (s) { st.social[s.dataset.soc] = s.value.trim(); s.classList.remove('bad'); touch(); } });
	// About
	const pageItems = [{ value: '0', label: 'بدون (لا يظهر الزر)' }].concat(D.pages.map(p => ({ value: String(p.id), label: p.title || '(بلا عنوان)' })));
	$('#hmAsk').addEventListener('input', e => { st.ask_url = e.target.value.trim(); e.target.classList.remove('bad'); touch(); });
	// «أرسل استشارتك»: the bot, the site's form, or another link (the same choice as tawhed_ask_mode() on the server).
	const askMode = () => { const m = st.ask_mode; if (m === 'form' || m === 'bot' || m === 'link') return m; const bot = st.ask_bot || '', url = st.ask_url || ''; return url && url !== bot ? 'link' : bot ? 'bot' : 'form'; };
	const paintAsk = () => {
		const m = askMode();
		root.querySelectorAll('input[name="hmAskMode"]').forEach(r => { r.checked = r.value === m; });
		root.querySelectorAll('[data-askf]').forEach(el => { el.style.display = el.dataset.askf === m ? '' : 'none'; });
		$('#hmAskBot').value = st.ask_bot || ''; $('#hmAsk').value = st.ask_url || '';
	};
	root.querySelectorAll('input[name="hmAskMode"]').forEach(r => r.addEventListener('change', e => { st.ask_mode = e.target.value; paintAsk(); touch(); }));
	$('#hmAskBot').addEventListener('input', e => { st.ask_bot = e.target.value.trim(); e.target.classList.remove('bad'); touch(); });
	root.querySelectorAll('input[name="hmScheme"]').forEach(r => r.addEventListener('change', e => { st.scheme = e.target.value; touch(); }));
	const paintScheme = () => root.querySelectorAll('input[name="hmScheme"]').forEach(r => { r.checked = r.value === (st.scheme || 'auto'); });
	function paintAll() { paintBlocks(); paintMenu(); paintSocial(); paintScheme(); paintAsk(); paintDirty(); }

	$('#hmSave').addEventListener('click', async () => {
		// Social links must be full web addresses; menu links need a name.
		const badSoc = Object.entries(st.social).filter(([, v]) => v && !/^https?:\/\/\S+\.\S+/i.test(v));
		root.querySelectorAll('[data-soc]').forEach(i => i.classList.toggle('bad', badSoc.some(([k]) => k === i.dataset.soc)));
		const badMenu = st.menu.findIndex(m => !D.menu[m.key] && (!m.label.trim() || !m.url));
		const am = askMode();
		const badAsk = am === 'link' && !/^(https?:\/\/\S+\.\S+|\/\S*)$/i.test(st.ask_url || ''), badBot = am === 'bot' && !/^https:\/\/\S+\.\S+/i.test(st.ask_bot || '');
		$('#hmAsk').classList.toggle('bad', badAsk); $('#hmAskBot').classList.toggle('bad', badBot);
		if (badAsk || badBot) { $('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${badBot ? 'ضع رابط بوت الاستشارات، ويبدأ بـ https://t.me/' : 'رابط «أرسل استشارتك» يجب أن يبدأ بـ https://'}</div>`; return; }
		if (badSoc.length || badMenu >= 0) {
			$('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>${badSoc.length ? 'روابط التواصل يجب أن تبدأ بـ https://. ' : ''}${badMenu >= 0 ? 'الرابط الإضافي في القائمة يحتاج اسمًا ورابطًا.' : ''}</div>`;
			return;
		}
		const btn = $('#hmSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/settings/site', method: 'POST', data: st });
			st = clone(r); saved = JSON.stringify(r);
			paintAll(); $('#tveNotice').innerHTML = ''; M.toast('حُفظت الإعدادات');
		} catch (err) {
			$('#tveNotice').innerHTML = `<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>تعذّر الحفظ: ${esc(err.message || '')}</div>`;
		}
		btn.disabled = false;
	});
	window.addEventListener('beforeunload', e => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });
	paintAll();
})();
