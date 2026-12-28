/* «عن الشيخ» (inc/about-design.php): the page's small touches, in the footer's window and in the editor's preview.
   TawhedAbout.wire(root, { reveal }): the parts appear gently on scrolling (only in the window: without this file, or
   with reveal: false, all is simply shown). refresh(root) is called after the editor's preview is drawn again. */
window.TawhedAbout = (function () {
	function reveal(root) {
		const parts = root.querySelectorAll('.tw-ab-reveal');
		if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
		document.documentElement.classList.add('tw-ab-js');
		const o = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('tw-ab-in'); o.unobserve(e.target); } }), { threshold: 0.15 });
		parts.forEach(p => o.observe(p));
	}

	function wire(root, opts = {}) {
		if (opts.reveal !== false) reveal(root);
	}
	return { wire, refresh: () => {} };
})();
