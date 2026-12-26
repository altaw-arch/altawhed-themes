/* Shared by the «إعدادات الموقع» screens: dialogs, confirmation, toast, Arabic-insensitive search,
   drag-to-reorder (mouse and touch, by a handle), and running many small REST writes a few at a time. */
window.TawhedManage = (function () {
	const esc = window.TawhedAdmin.esc;
	const norm = s => String(s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase().trim();

	// A modal dialog. Returns { box, q, close }. Escape and a click outside close it.
	function modal(html, { label = '', wide = false, onClose } = {}) {
		const box = document.createElement('div');
		box.className = 'tve tve-modal tvm-modal'; box.dir = 'rtl';
		box.innerHTML = `<div class="tve-dialog${wide ? ' wide' : ''}" role="dialog" aria-modal="true" aria-label="${esc(label)}">${html}</div>`;
		const prev = document.activeElement;
		document.body.appendChild(box);
		const close = () => { box.remove(); document.removeEventListener('keydown', key); onClose && onClose(); prev && prev.focus && prev.focus(); };
		const key = e => { if (e.key === 'Escape' && !box.querySelector('.tcb.open') && [...document.querySelectorAll('.tve-modal')].pop() === box) close(); };
		document.addEventListener('keydown', key);
		box.addEventListener('mousedown', e => { if (e.target === box) close(); });
		box.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', close));
		return { box, q: s => box.querySelector(s), close };
	}

	// Confirmation with our own look. Resolves true / false.
	function confirmBox({ title, html, ok = 'تأكيد', danger = false, icon = 'ti-alert-triangle' }) {
		return new Promise(resolve => {
			let done = false;
			const m = modal(`<div class="tvm-confirm${danger ? ' danger' : ''}"><i class="ti ${icon}"></i><h2>${esc(title)}</h2></div>
				<div class="tvm-confirm-b">${html}</div>
				<div class="tve-row end"><button type="button" class="tve-btn" data-close>إلغاء</button>
				<button type="button" class="tve-btn ${danger ? 'tvm-danger' : 'pri'}" data-ok><i class="ti ti-check"></i>${esc(ok)}</button></div>`,
				{ label: title, onClose: () => { if (!done) resolve(false); } });
			m.q('[data-ok]').focus();
			m.q('[data-ok]').addEventListener('click', () => { done = true; m.close(); resolve(true); });
		});
	}

	function toast(text, bad = false) {
		let el = document.getElementById('tvmToast');
		if (!el) { el = document.createElement('div'); el.id = 'tvmToast'; el.className = 'tvm-toast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
		el.textContent = text; el.classList.toggle('bad', bad); el.classList.add('show');
		clearTimeout(el._t); el._t = setTimeout(() => el.classList.remove('show'), 2600);
	}

	/* Drag to reorder inside `list`. Items carry data-sort="<id>"; dragging starts on `handle` (or the whole item
	   when handle is null). Pointer events, so it works with a mouse, a finger or a pen. onEnd(ids in new order). */
	function sortable(list, { handle = '.tvm-grip', onEnd }) {
		let drag = null, ghostStart = null;
		list.addEventListener('pointerdown', e => {
			const h = handle ? e.target.closest(handle) : e.target.closest('[data-sort]');
			if (!h || !list.contains(h) || e.button > 0) return;
			if (!handle && e.target.closest('button,a,input,select,textarea,label')) return;
			drag = h.closest('[data-sort]'); if (!drag) return;
			e.preventDefault();
			ghostStart = drag.dataset.sort;
			drag.classList.add('tvm-dragging');
			list.classList.add('tvm-sorting');
		});
		// On the window: the dragged node is moved in the DOM, and the pointer may leave the list.
		window.addEventListener('pointermove', e => {
			if (!drag) return;
			const under = document.elementFromPoint(e.clientX, e.clientY);
			const over = under && under.closest('[data-sort]');
			if (!over || over === drag || over.parentNode !== drag.parentNode) return;
			const items = [...drag.parentNode.children];
			drag.parentNode.insertBefore(drag, items.indexOf(drag) < items.indexOf(over) ? over.nextSibling : over);
		});
		const end = () => {
			if (!drag) return;
			drag.classList.remove('tvm-dragging'); list.classList.remove('tvm-sorting');
			const ids = [...drag.parentNode.querySelectorAll(':scope > [data-sort]')].map(x => x.dataset.sort);
			drag = null;
			onEnd(ids, ghostStart);
		};
		window.addEventListener('pointerup', end);
		window.addEventListener('pointercancel', end);
	}

	// Runs async jobs `limit` at a time; resolves with { ok, failed }.
	async function runLimited(jobs, limit = 4, onProgress) {
		let i = 0, ok = 0, failed = 0;
		const worker = async () => { while (i < jobs.length) { const j = jobs[i++]; try { await j(); ok++; } catch (_) { failed++; } onProgress && onProgress(ok + failed, jobs.length); } };
		await Promise.all(Array.from({ length: Math.min(limit, jobs.length) }, worker));
		return { ok, failed };
	}

	const move = (arr, from, to) => { const a = arr.slice(); const [x] = a.splice(from, 1); a.splice(to, 0, x); return a; };
	const plural = (n, one, two, few, many) => n === 1 ? one : n === 2 ? two : n % 100 >= 3 && n % 100 <= 10 ? `${n} ${few}` : `${n} ${many}`;
	const items = n => plural(n, 'مادة واحدة', 'مادتان', 'مواد', 'مادة');

	return { esc, norm, modal, confirmBox, toast, sortable, runLimited, move, plural, items };
})();
