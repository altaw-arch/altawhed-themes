/* Real URLs for the links the page scripts build (the prototype used file names such as series.html?id=…).
   Fixed pages come from TAWHED_URLS; a sheikh, a series or a video gets its own address from the site data. */
window.TawhedLinks = (function () {
	const U = window.TAWHED_URLS || {};
	const S = () => window.TawhedSheikhs;
	const A = () => window.TawhedAudioData || { SERIES: [] };
	const T = () => window.TawhedSiteData || { VIDEOS: [] };
	const trail = u => u.replace(/\/?$/, '/');
	const L = {
		page: key => U[key] || U.home || '/',
		sheikh: name => { const s = S() && S().find(name); return s && s.link ? s.link : (U.duaat || '/'); },
		sheikhAudio: name => { const s = S() && S().find(name); if (!s || !s.link) return U.audio || '/'; return s.link.includes('?') ? s.link + '&tawhed_page=sheikh-audio' : trail(s.link) + 'aud/'; }, // «Plain» permalinks: by query
		// A series is looked up in whichever data the page has: the audio data, المنصة's list, or the home page's own.
		series: id => { const f = l => (l || []).find(x => String(x.id) === String(id)); const s = f(A().SERIES) || f(window.TawhedSeriesList) || f(((window.TawhedHome || {}).audio || {}).SERIES); return s && s.url ? s.url : (U.series || '/'); },
		video: id => { const f = l => (l || []).find(x => x.id === id); const v = f(T().VIDEOS) || f(((window.TawhedHome || {}).site || {}).VIDEOS); return v && v.url ? v.url : (U.videos || '/'); },
	};
	// The approved page scripts build links with the prototype's file names; turn each into the real URL.
	const PAGES = { 'home.html': 'home', 'videos.html': 'videos', 'audio.html': 'audio', 'recitations.html': 'recitations', 'books.html': 'books',
		'consultations.html': 'consultations', 'series-index.html': 'series', 'duaat.html': 'duaat', 'about.html': 'about',
		'book.html': 'books', 'consultation.html': 'consultations', 'magazine.html': 'magazine', 'articles.html': 'articles', 'library.html': 'library' };
	function real(href) {
		if (!href || !/\.html([?#]|$)/.test(href) || /^([a-z]+:|\/\/|\/)/i.test(href)) return null;
		const m = href.match(/^([a-z-]+\.html)(\?[^#]*)?(#.*)?$/i); if (!m) return null;
		const file = m[1], q = new URLSearchParams((m[2] || '').slice(1)), hash = (m[3] || '').slice(1);
		const withQuery = (u, drop) => { drop.forEach(k => q.delete(k)); const s = q.toString(); return u + (s ? (u.includes('?') ? '&' : '?') + s : '') + (hash && file !== 'index.html' ? '#' + hash : ''); };
		switch (file) {
			case 'series.html': return withQuery(L.series(q.get('id')), ['id']);
			case 'index.html': return hash ? L.video(hash) : L.page('videos');
			case 'sheikh.html': return withQuery(L.sheikh(q.get('s')), ['s']);
			case 'sheikh-audio.html': return withQuery(L.sheikhAudio(q.get('s')), ['s']);
			default: return PAGES[file] ? withQuery(L.page(PAGES[file]), []) : null;
		}
	}
	function fix(root) {
		const list = root.matches && root.matches('a[href]') ? [root] : [];
		root.querySelectorAll && list.push(...root.querySelectorAll('a[href]'));
		for (const a of list) { const r = real(a.getAttribute('href')); if (r) a.setAttribute('href', r); }
	}
	L.real = real;
	if (typeof MutationObserver !== 'undefined') {
		new MutationObserver(ms => { for (const m of ms) { if (m.type === 'attributes') fix(m.target); else m.addedNodes.forEach(n => n.nodeType === 1 && fix(n)); } })
			.observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['href'] });
	}
	document.addEventListener('DOMContentLoaded', () => fix(document));
	return L;
})();

/* Marks one item of a list and brings it into view: used when an item's own link opens the list page
   (?play=a123 on a sheikh's audio page, ?play=r123 on the recitations page). */
window.TawhedMark = function (id) {
	if (!id) return;
	const row = typeof id === 'object' ? id : document.querySelector('[data-id="' + String(id).replace(/[^\w-]/g, '') + '"]');
	if (!row) return;
	// Drawn inside the row (a frame outside it is cut by the list's own rounded frame), on a light gold ground.
	row.style.boxShadow = 'inset 0 0 0 2px var(--gold, #C9A24A)';
	row.style.background = '#FFF8E6';
	row.style.borderRadius = row.style.borderRadius || '10px';
	setTimeout(() => row.scrollIntoView({ block: 'center', behavior: 'smooth' }), 200);
};

/* A Vimeo video's address → its player's, or '' for any other address (inc/links.php: tawhed_vimeo_id). */
window.TawhedVimeo = function (u) {
  const m = /^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/|channels\/[\w-]+\/|groups\/[\w-]+\/videos\/)?(\d{5,12})(?:\/([0-9a-f]{6,20}))?(?:[/?#]|$)/i.exec(u || '');
  return m ? 'https://player.vimeo.com/video/' + m[1] + (m[2] ? '?h=' + m[2] : '') : '';
};
