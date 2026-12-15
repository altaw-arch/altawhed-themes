/* Light / dark mode. By default the site follows the device (theme-dark.css sits in @media (prefers-color-scheme: dark)).
   The header button (#schemeBtn) chooses light or dark by hand; the choice is kept in this browser (localStorage).
   A chosen mode rewrites the colour-scheme part of every such media rule of the site's own stylesheets to always / never
   match, so no stylesheet has to be duplicated. Printed inline at the top of <body> (stylesheets in <head> are ready),
   and applied again after the stylesheets linked at the end of the page and after each page change (nav.js). */
window.TawhedScheme = (function () {
	const KEY = 'tawhed-scheme', ON = '(min-width: 0px)', OFF = '(max-width: 0.001px)', RX = /\(\s*prefers-color-scheme\s*:\s*(dark|light)\s*\)/g;
	const orig = new WeakMap();
	const saved = () => { try { return localStorage.getItem(KEY); } catch (_) { return null; } };
	const device = () => matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
	// The site's default (set in «الرئيسية والقائمة»): light or dark for everyone who has not chosen, or the device's.
	const DEF = window.TAWHED_SCHEME_DEFAULT;
	const forced = () => (DEF === 'light' || DEF === 'dark' ? DEF : null);
	const base = () => forced() || device();
	const current = () => saved() || base();
	function walk(rules, mode) {
		for (const r of rules) {
			if (r.media && r.cssRules !== undefined && (orig.has(r) || RX.test(r.media.mediaText))) {
				RX.lastIndex = 0;
				if (!orig.has(r)) orig.set(r, r.media.mediaText);
				const text = orig.get(r);
				const next = mode ? text.replace(RX, (m, s) => (s === mode ? ON : OFF)) : text;
				if (r.media.mediaText !== next) r.media.mediaText = next;
			}
			RX.lastIndex = 0;
			if (r.cssRules) walk(r.cssRules, mode);
		}
	}
	function apply() {
		const mode = saved() || forced();
		for (const sh of document.styleSheets) {
			let rules = null;
			try { rules = sh.cssRules; } catch (_) { continue; } // other sites' stylesheets cannot be read: they have no such rules of ours
			if (rules) walk(rules, mode === 'light' || mode === 'dark' ? mode : null);
		}
		document.documentElement.style.colorScheme = current();
		document.documentElement.dataset.scheme = current();
		const b = document.getElementById('schemeBtn');
		if (b) {
			const dark = current() === 'dark';
			b.innerHTML = `<i class="ti ${dark ? 'ti-sun' : 'ti-moon'}" aria-hidden="true"></i>`;
			b.setAttribute('aria-label', dark ? 'الوضع الفاتح' : 'الوضع الداكن');
			b.title = dark ? 'الوضع الفاتح' : 'الوضع الداكن';
		}
	}
	function toggle() {
		const next = current() === 'dark' ? 'light' : 'dark';
		try { next === base() ? localStorage.removeItem(KEY) : localStorage.setItem(KEY, next); } catch (_) {}
		apply();
	}
	document.addEventListener('click', e => { if (e.target.closest('#schemeBtn')) toggle(); });
	matchMedia('(prefers-color-scheme: dark)').addEventListener('change', apply);
	addEventListener('tawhed:enter', apply);
	addEventListener('load', apply);
	apply();
	return { apply, toggle, current };
})();
