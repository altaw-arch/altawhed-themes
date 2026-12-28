/* «الرئيسية والقائمة»: home blocks (shown / order / how many items) and the header's menu (this one: order, label,
   target; or WordPress's own, which the original theme used).
   Its part of the option tawhed_site, via tawhed/v1/settings/site (the rest: manage-contact.js, manage-identity.js). */
(function () {
	const D = window.TAWHED_M, A = window.TawhedAdmin, M = window.TawhedManage, root = document.getElementById('tawhed-screen');
	if (!root || !D || !A || !M) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const clone = x => JSON.parse(JSON.stringify(x));
	D.site.menu_src = D.src; // what the header shows now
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
				<p class="hint">اختر ما يظهر في الرئيسية وترتيبه وعدد المواد في كل جزء. الجزء الذي ليس فيه مواد لا يظهر في الموقع: «البث المباشر» بعد تشغيله في «جدول البث»، و«ملفات المواسم» في وقتها، و«عن الشيخ» بعد حفظ صفحته.</p>
				<ol class="tvm-rows" id="hmBlocks"></ol>
			</div>
		</section>
		<section class="tve-card">
			<h2><i class="ti ti-menu-2"></i>القائمة العلوية</h2>
			<div class="tve-body">
				${D.wpMenu.has ? `<div class="tvm-seg" role="radiogroup" aria-label="مصدر القائمة"><label><input type="radio" name="hmSrc" value="wp"> قائمة ووردبريس</label><label><input type="radio" name="hmSrc" value="site"> القائمة هنا</label></div>
				<p class="hint" data-src="wp" style="margin-top:10px">تظهر في رأس الموقع القائمة المعدّة في <a href="${esc(D.wpMenu.url)}">المظهر ← القوائم</a>، وتُعدَّل من هناك.</p>` : ''}
				<div data-src="site">
				<p class="hint">رتّب عناصر القائمة واختر ما يظهر منها. اترك الرابط فارغًا ليُستعمل رابط القسم. التلاوات و«بقلم المشرف» و«عن الشيخ» وملفات المواسم والسلاسل لا تظهر حتى يكون فيها شيء.</p>
				<ol class="tvm-rows" id="hmMenu"></ol>
				<div class="tve-row"><button class="tve-btn" id="hmAddLink"><i class="ti ti-plus"></i>رابط آخر</button></div>
				</div>
			</div>
		</section>
	</div>
	<p class="hint"><i class="ti ti-layout-bottombar"></i> أعمدة التذييل الثلاثة من <a href="${esc(D.widgets)}">المظهر ← الودجات</a>، وروابطه السفلية من قائمة «التذييل» في <a href="${esc(D.wpMenu.url)}">المظهر ← القوائم</a>.</p>`;

	const arrows = (k, n, what) => `<span class="tvm-arrows"><button type="button" class="tvm-ib" data-mv="-1" data-k="${k}" aria-label="تقديم ${esc(what)}" ${k === 0 ? 'disabled' : ''}><i class="ti ti-chevron-up"></i></button><button type="button" class="tvm-ib" data-mv="1" data-k="${k}" aria-label="تأخير ${esc(what)}" ${k === n - 1 ? 'disabled' : ''}><i class="ti ti-chevron-down"></i></button></span>`;
	const grip = '<button type="button" class="tvm-grip" aria-label="اسحب لتغيير الترتيب"><i class="ti ti-grip-vertical"></i></button>';

	function paintBlocks() {
		$('#hmBlocks').innerHTML = st.home.map((b, k) => {
			const [label, ti, num] = D.blocks[b.key];
			return `<li class="tvm-r${b.on ? '' : ' off'}" data-sort="${b.key}">
				${grip}<i class="ti ${esc(ti)} tvm-ri"></i><b class="tvm-rl">${esc(label)}</b>
				${num ? `<label class="tvm-cnt-in" title="عدد المواد">العدد<input type="number" min="1" max="24" value="${b.count}" data-count="${k}" aria-label="عدد مواد ${esc(label)}"></label>` : ''}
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
	function paintSrc() {
		root.querySelectorAll('[name=hmSrc]').forEach(r => { r.checked = r.value === st.menu_src; });
		root.querySelectorAll('[data-src]').forEach(el => { el.style.display = el.dataset.src === st.menu_src ? '' : 'none'; });
	}
	root.addEventListener('change', e => { if (e.target.name === 'hmSrc') { st.menu_src = e.target.value; paintSrc(); touch(); } });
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
	function paintAll() { paintBlocks(); paintMenu(); paintSrc(); paintDirty(); }

	$('#hmSave').addEventListener('click', async () => {
		const badMenu = st.menu.findIndex(m => !D.menu[m.key] && (!m.label.trim() || !m.url));
		if (badMenu >= 0) { $('#tveNotice').innerHTML = '<div class="tve-notice bad"><i class="ti ti-alert-circle"></i>الرابط الإضافي في القائمة يحتاج اسمًا ورابطًا.</div>'; return; }
		const btn = $('#hmSave'); btn.disabled = true;
		try {
			const r = await api({ path: '/tawhed/v1/settings/site', method: 'POST', data: Object.assign({ home: st.home, menu: st.menu }, D.wpMenu.has ? { menu_src: st.menu_src } : {}) });
			r.menu_src = D.wpMenu.has ? r.menu_src || st.menu_src : 'site';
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
