/* «مراجعة المسودات» (inc/admin/fix-drafts.php; owner, 27 Dec 2026): what each of the import's drafts lacks, its links
   checked as the import checked them, and the ready ones published together. Ticked by itself: only what lacks nothing. */
(function () {
	const C = window.TAWHED_FD || {}, A = window.TawhedAdmin || {}, API = '/tawhed/v1/fix-drafts';
	const $ = id => document.getElementById(id), esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const num = n => String(n).replace(/\B(?=(\d{3})+$)/g, ',');
	const items = n => n === 1 ? 'مادة واحدة' : n === 2 ? 'مادتان' : num(n) + (n % 100 >= 3 && n % 100 <= 10 ? ' مواد' : ' مادة');
	const SUR = A.SURAHS || [], links = new Map();
	let rows = [], total = 0, show = 'all', busy = false, stop = false, last = [];

	// A recitation whose title says its surahs, its kind or its narration (recDetect, as the import reads it).
	const recRead = x => {
		if (x.type !== 'tawhed_recitation' || !x.why.includes('السورة غير معروفة') || !A.recDetect) return null;
		const d = A.recDetect(x.title);
		return d.kind === null ? null : d;
	};
	const recText = d => (d.surahs.length ? 'سورة ' + d.surahs.map(n => SUR[n - 1]).join(' و') : d.kind === 'dua' ? 'دعاء' : 'تلاوة منوعة') + (d.riwaya ? ' · رواية ' + d.riwaya : '');

	// ready: lacks nothing · wait: its links are not checked yet · gap
	function judge(x) {
		const gaps = x.why.filter(w => !(x.rec && w === 'السورة غير معروفة'));
		let wait = false;
		if (C.check && !x.fix) x.urls.forEach(u => {
			const c = links.get(u.url), p = u.att ? 'مرفق: ' : '';
			if (!c) wait = true;
			else if (c.ok === false && c.fixed && !u.att) x.fixed = true;
			else if (c.ok === false) gaps.push(p + 'الرابط لا يعمل' + (c.code ? ` (${c.code})` : ''));
			else if (c.ok === null) gaps.push(p + 'تعذّر فحص الرابط الآن');
		});
		x.gaps = gaps;
		x.state = gaps.length || (x.fix && !x.publish) ? 'gap' : wait ? 'wait' : 'ready';
	}
	function say(x) {
		if (x.fix) return `<b>${esc(x.reason)}</b>`;
		const o = [];
		if (x.rec) o.push('من العنوان: ' + esc(recText(x.rec)));
		if (x.gaps.length) o.push(`<span class="tvi-iss bad">${x.gaps.map(esc).join('، ')}</span>`);
		else if (x.state === 'wait') o.push('<span class="tvi-iss warn">لم يُفحص رابطها بعد</span>');
		else o.push(`<span class="tvi-iss ok">جاهزة للنشر</span>${x.fixed ? ' رابطها معطّل، ويُستبدل بنسخة الأرشيف التي تعمل' : ''}`);
		if (x.note) o.push(`<small>سبب الاستيراد: ${esc(x.note)}</small>`);
		return o.join(' ');
	}
	const shown = () => rows.filter(x => show === 'all' || (show === 'ready' ? x.state === 'ready' : x.state !== 'ready'));

	function paint() {
		rows.forEach(judge);
		const l = shown(), ready = rows.filter(x => x.state === 'ready').length, on = rows.filter(x => x.on).length;
		$('tfdRows').innerHTML = l.map(x => `<tr data-id="${x.id}"><td class="c"><input type="checkbox"${x.on ? ' checked' : ''}${busy ? ' disabled' : ''} aria-label="تحديد ${esc(x.title)}"></td><td class="t"><a href="${esc(x.edit)}" target="_blank" rel="noopener">${esc(x.title)}</a></td><td>${esc(C.labels[x.type] || x.type)}</td><td>${say(x)}</td></tr>`).join('')
			|| `<tr><td colspan="4" class="tvi-empty">${rows.length ? 'لا شيء هنا.' : 'لا مسودات من النقل.'}</td></tr>`;
		[['all', rows.length], ['ready', ready], ['gap', rows.length - ready]].forEach(([k, n]) => { const b = document.querySelector(`[data-show="${k}"]`); b.querySelector('b').textContent = num(n); b.setAttribute('aria-pressed', String(show === k)); b.classList.toggle('on', show === k); });
		$('tfdBar').hidden = !rows.length;
		paintSel(l, on);
	}
	function paintSel(l = shown(), on = rows.filter(x => x.on).length) {
		const k = l.filter(x => x.on).length, all = $('tfdAll');
		all.checked = !!l.length && k === l.length; all.indeterminate = k > 0 && k < l.length; all.disabled = busy || !l.length;
		$('tfdGo').disabled = busy || !on; $('tfdGo').querySelector('span').textContent = on ? `نشر المحدد (${num(on)})` : 'نشر المحدد';
	}
	const msg = t => { $('tfdMsg').className = 'hint'; $('tfdMsg').textContent = t; };
	const summary = () => {
		const r = rows.filter(x => x.state === 'ready').length;
		return `مسودات النقل: ${num(total)} · الجاهز للنشر: ${num(r)}` + (total > rows.length ? ` · تُعرض أول ${num(rows.length)}، والباقي بعد نشرها` : '');
	};

	async function scan() {
		const r = await wp.apiFetch({ path: API });
		const was = new Map(rows.map(x => [x.id, x.on]));
		rows = r.items.map(x => Object.assign(x, { rec: recRead(x), gaps: [], on: false })); total = r.total;
		rows.forEach(judge);
		rows.forEach(x => { x.on = was.has(x.id) ? was.get(x.id) : x.state === 'ready'; });
		paint(); msg(summary());
		if (C.check) await check();
	}
	// The links the import looked at, a few at a time; what turns out ready is ticked.
	async function check() {
		const todo = [...new Set(rows.filter(x => !x.fix).flatMap(x => x.urls.map(u => u.url)))].filter(u => !links.has(u));
		if (!todo.length) return;
		busy = true; stop = false; $('tfdStop').hidden = false; paint();
		let fails = 0;
		for (let i = 0; i < todo.length && !stop;) {
			msg(`يفحص الروابط: ${num(i)} من ${num(todo.length)}…`);
			const part = todo.slice(i, i + 4);
			try {
				const r = await wp.apiFetch({ path: API + '/links', method: 'POST', data: { urls: part } });
				r.results.forEach((c, k) => links.set(part[k], c)); fails = 0; i += part.length;
			} catch (_) {
				if (++fails > 3) break;
				await new Promise(r => setTimeout(r, 2000 * fails)); continue;
			}
			rows.forEach(x => { const s = x.state; judge(x); if (s === 'wait' && x.state === 'ready') x.on = true; });
			if (i % 20 === 0) paint();
		}
		busy = false; $('tfdStop').hidden = true; paint();
		msg(summary() + (todo.some(u => !links.has(u)) ? ' · لم يكتمل فحص الروابط: أعد فتح الصفحة لإكماله' : ''));
	}

	$('tfdRows').addEventListener('change', e => { const tr = e.target.closest('tr[data-id]'), x = tr && rows.find(y => y.id === +tr.dataset.id); if (x) { x.on = e.target.checked; paintSel(); } });
	$('tfdAll').onchange = e => { shown().forEach(x => { x.on = e.target.checked; }); paint(); };
	document.querySelectorAll('[data-show]').forEach(b => { b.onclick = () => { show = b.dataset.show; paint(); }; });
	$('tfdStop').onclick = () => { stop = true; };

	async function send(ids, extra, word, recs = {}) {
		let n = 0, err = ''; const done = [];
		for (let i = 0; i < ids.length; i += 20) {
			msg(`${word}: ${num(i)} من ${num(ids.length)}…`);
			try { const r = await wp.apiFetch({ path: API, method: 'POST', data: Object.assign({ ids: ids.slice(i, i + 20), recs: ids.slice(i, i + 20).filter(k => recs[k]).map(k => Object.assign({ id: k }, recs[k])) }, extra) }); n += r.done.length; done.push(...r.done); }
			catch (e) { err = ' توقف: ' + (e.message || 'تعذّر الاتصال') + '.'; break; }
		}
		return { n, err, done };
	}
	$('tfdGo').onclick = async () => {
		const pick = rows.filter(x => x.on), gap = pick.filter(x => x.state !== 'ready').length;
		if (!pick.length || !(await A.ask({ title: 'نشر ' + items(pick.length), text: 'تظهر للزوار فورًا بتواريخها القديمة.' + (gap ? ` تنبيه: ${items(gap)} من المحدد فيها نقص أو لم يُفحص رابطها.` : ''), ok: 'نشر' }))) return;
		busy = true; paint();
		// A recitation takes the surahs its title names; written by the server, so that it keeps its date.
		const recs = {};
		pick.forEach(x => { if (x.rec) recs[x.id] = { surahs: x.rec.surahs, kind: x.rec.kind || '', riwaya: x.rec.riwaya || '' }; });
		const r = await send(pick.map(x => x.id), { do: 'publish' }, 'ينشر', recs);
		last = r.done; busy = false;
		await scan().catch(() => {});
		$('tfdUndo').hidden = !last.length;
		msg(`نُشرت ${items(r.n)}.${r.err} ` + summary());
	};
	$('tfdUndo').onclick = async () => {
		if (!last.length || !(await A.ask({ title: 'إعادة آخر دفعة إلى المسودات', text: `تختفي عن الزوار ${items(last.length)} نُشرت الآن، ولا يُحذف شيء.`, ok: 'إعادتها' }))) return;
		busy = true; paint();
		const r = await send(last, { do: 'draft' }, 'يعيد');
		last = last.filter(i => !r.done.includes(i)); busy = false; $('tfdUndo').hidden = !last.length;
		await scan().catch(() => {});
		msg(`عادت ${items(r.n)} إلى المسودات.${r.err} ` + summary());
	};
	scan().catch(e => msg('تعذّر الفحص: ' + (e.message || '')));
})();
