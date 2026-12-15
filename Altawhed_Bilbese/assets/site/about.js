/* «عن الجمعية» (inc/about-design.php): the page's small touches, in the footer's window and in the editor's preview.
   TawhedAbout.wire(root): «نسخ» beside the lines marked to copy, a card with details opens them in a window (✕, Escape,
   a click outside close it), and the parts appear gently on scrolling (only here: without this file all is shown). */
window.TawhedAbout = (function () {
	function copyButtons(root) {
		root.querySelectorAll('.tw-ab-copy').forEach(p => {
			if (p.querySelector('.tw-ab-copy-btn')) return;
			const b = document.createElement('button');
			b.type = 'button'; b.className = 'tw-ab-copy-btn'; b.textContent = 'نسخ';
			b.addEventListener('click', e => {
				e.stopPropagation();
				const t = p.dataset.copy || (p.querySelector('span') || p).textContent.trim();
				(navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(() => {
					b.textContent = 'نُسخ'; setTimeout(() => { b.textContent = 'نسخ'; }, 1500);
				}).catch(() => {});
			});
			p.appendChild(b);
		});
	}

	function modal(root) {
		let box = root.querySelector('.tw-ab-modal');
		if (!box) {
			box = document.createElement('div');
			box.className = 'tw-ab-modal'; box.hidden = true;
			box.innerHTML = '<div class="tw-ab-dlg" role="dialog" aria-modal="true"><button type="button" class="tw-ab-x" aria-label="إغلاق"><i class="ti ti-x"></i></button><div class="tw-ab-body"></div></div>';
			root.appendChild(box); // on the container, so content drawn again (the editor's preview) leaves it in place
		}
		let back = null;
		const close = () => { box.hidden = true; if (back) back.focus(); };
		box.querySelector('.tw-ab-x').onclick = close;
		box.onclick = e => { if (e.target === box) close(); };
		document.addEventListener('keydown', e => { if (e.key === 'Escape' && !box.hidden) close(); });
		root.addEventListener('click', e => {
			const c = e.target.closest('.tw-ab-svc.has-more'); if (!c || !root.contains(c)) return;
			const t = root.querySelector('#tw-ab-d' + c.dataset.i); if (!t) return;
			back = c;
			const ic = c.querySelector('.tw-ab-ic'), h = c.querySelector('h3');
			box.querySelector('.tw-ab-dlg').setAttribute('aria-label', h ? h.textContent : '');
			box.querySelector('.tw-ab-body').innerHTML = `<h3>${ic ? ic.outerHTML : ''}<span class="tw-ab-t"></span></h3>`;
			box.querySelector('.tw-ab-body .tw-ab-t').textContent = h ? h.textContent : '';
			box.querySelector('.tw-ab-body').appendChild(t.content.cloneNode(true));
			box.hidden = false; box.querySelector('.tw-ab-x').focus();
		});
	}

	function reveal(root) {
		const parts = root.querySelectorAll('.tw-ab-reveal');
		if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
		document.documentElement.classList.add('tw-ab-js');
		const o = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('tw-ab-in'); o.unobserve(e.target); } }), { threshold: 0.15 });
		parts.forEach(p => o.observe(p));
	}

	function wire(root, opts = {}) {
		copyButtons(root);
		modal(root);
		if (opts.reveal !== false) reveal(root);
	}
	return { wire, refresh: copyButtons };
})();
