/* Live search in the header (the owner's request): results appear under the box while typing, grouped by section.
   No request per letter: the site's index (titles, section, address, sheikh; inc/front/data.php, part «search») is loaded
   once, the first time the box is clicked, and searched in the browser. Spelling differences do not matter (أ/إ/ا،
   ة/ه، ى/ي، diacritics). Enter, or «عرض كل النتائج», opens the full results page (/?s=…). */
(function () {
  // A header with a search of its own (a child theme): a box that is not in the page, so the results page works all the same.
  const form = document.querySelector('.hdr form.search') || Object.assign(document.createElement('form'), { innerHTML: '<input name="s">' }), input = form.querySelector('input[name="s"]');
  if (!input) return;
  const SEC = {
    vid: ['المرئيات', 'ti-video'], aud: ['الصوتيات', 'ti-headphones'], ser: ['السلاسل', 'ti-list-numbers'], qur: ['التلاوات', 'ti-book'],
    bok: ['الكتب', 'ti-books'], art: ['المقالات', 'ti-article'], msh: [window.TAWHED_MSH || 'بقلم المشرف', 'ti-pencil'], mag: ['مجلة التوحيد', 'ti-news'], ask: ['الاستشارات', 'ti-message-question'], shk: ['الدعاة', 'ti-user'],
  };
  const ORDER = ['shk', 'ser', 'vid', 'aud', 'bok', 'art', 'msh', 'ask', 'mag', 'qur'];
  const norm = s => String(s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه')
    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[^\p{L}\p{N}]+/gu, ' ').trim().toLowerCase();
  const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const S = () => window.TawhedSheikhs;
  const picUrl = s => { try { return encodeURI(decodeURI(s)).replace(/'/g, '%27'); } catch (_) { return ''; } };

  // The index: loaded once (a cached static file), searched in the browser.
  let idx = null, loading = null;
  function load() {
    if (idx) return Promise.resolve(idx);
    if (Array.isArray(window.TawhedSearchIndex)) return Promise.resolve(idx = prep(window.TawhedSearchIndex));
    if (!window.TAWHED_SEARCH_IDX) return Promise.resolve(idx = []);
    return loading || (loading = new Promise(res => {
      const s = document.createElement('script');
      s.src = window.TAWHED_SEARCH_IDX; s.async = true;
      s.onload = () => res(idx = prep(window.TawhedSearchIndex || []));
      s.onerror = () => { loading = null; res([]); };
      document.head.appendChild(s);
    }));
  }
  const prep = list => list.map(([k, t, u, w, img, date, dur]) => ({ k, t, u, w, img, date: date || '', dur: +dur || 0, n: norm(t), nw: norm(w) }));

  // Every word typed must be found in the title or the sheikh. Closest first (the owner's rule):
  //   0 the title is the search · 1 it starts with it · 2 it contains it as typed · 3 every word in the title
  //   4 some words only in the sheikh's name; then the shorter title (closer to what was typed).
  // Titles that differ only by a number come in natural order: (1), (2) … (10), not (1), (10), (2).
  const coll = new Intl.Collator('ar', { numeric: true, sensitivity: 'base' });
  const stem = t => t.replace(/\d+/g, '#');
  function find(q) {
    const words = norm(q).split(' ').filter(Boolean);
    if (!words.length || !idx) return [];
    const nq = words.join(' '), out = [];
    for (const it of idx) {
      if (!words.every(w => it.n.includes(w) || it.nw.includes(w))) continue;
      const score = it.n === nq ? 0 : it.n.startsWith(nq) ? 1 : it.n.includes(nq) ? 2 : words.every(w => it.n.includes(w)) ? 3 : 4;
      out.push({ score, it });
    }
    return out.sort((a, b) => a.score - b.score
      || (stem(a.it.n) === stem(b.it.n) ? coll.compare(a.it.n, b.it.n) : a.it.n.length - b.it.n.length || coll.compare(a.it.n, b.it.n)))
      .map(x => x.it);
  }

  // The list under the box.
  const box = document.createElement('div');
  box.className = 'ls-box'; box.id = 'lsBox'; box.setAttribute('role', 'listbox'); box.hidden = true;
  document.body.appendChild(box); // outside the form: the form clips what overflows it (its rounded corners)
  input.setAttribute('autocomplete', 'off'); input.setAttribute('aria-controls', 'lsBox'); input.setAttribute('aria-expanded', 'false');
  let act = -1, links = [];
  const who = w => w && S() ? S().displayHTML(w) : esc(w);
  function paint(q) {
    const all = find(q);
    if (!q.trim()) { close(); return; }
    // The 10 best matches in one list, each with its picture (a sheikh's photo; the section's icon when there is none).
    let html = all.slice(0, 10).map(it => {
      const pic = it.img ? `<span class="ls-pic${it.k === 'shk' ? ' round' : ''}" style="background-image:url('${picUrl(it.img)}')"></span>` : `<span class="ls-pic none"><i class="ti ${SEC[it.k][1]}" aria-hidden="true"></i></span>`;
      return `<a class="ls-it" role="option" href="${esc(it.u)}">${pic}<span class="ls-tx"><b>${esc(it.t)}</b><small><i class="ti ${SEC[it.k][1]}" aria-hidden="true"></i>${SEC[it.k][0]}${it.w && it.k !== 'shk' ? ' · ' + who(it.w) : ''}</small></span></a>`;
    }).join('');
    html = html || '<p class="ls-none">لا نتائج لهذا البحث.</p>';
    html += `<a class="ls-all" href="${esc(form.action || '/')}?s=${encodeURIComponent(q)}"><i class="ti ti-search" aria-hidden="true"></i>عرض كل النتائج${all.length ? ` (${all.length})` : ''}</a>`;
    box.innerHTML = html; box.hidden = false; input.setAttribute('aria-expanded', 'true'); place();
    links = [...box.querySelectorAll('a')]; act = -1;
  }
  // Right under the search box, its right edge on the box's (wider when the box is narrow; full width on phones).
  function place() {
    if (box.hidden) return;
    const r = form.getBoundingClientRect(), vw = document.documentElement.clientWidth;
    const w = vw <= 600 ? vw - 16 : Math.min(Math.max(r.width, 360), vw - 16);
    // Under the box; above it when the box is low on the screen (the floating search, fsearch.js) and there is more room above.
    // Measured on the visible part of the screen (window.visualViewport): on a phone the keyboard covers the rest, and the
    // list must fit between the box and the keyboard, scrolling inside itself (owner's request, 10 Dec 2026).
    const vv = window.visualViewport, vTop = vv ? vv.offsetTop : 0, vBot = vv ? vv.offsetTop + vv.height : innerHeight;
    const below = vBot - r.bottom - 14, above = r.top - vTop - 14, up = below < 260 && above > below;
    box.style.top = up ? 'auto' : Math.round(r.bottom + 6) + 'px';
    box.style.bottom = up ? Math.round(innerHeight - r.top + 6) + 'px' : 'auto';
    box.style.maxHeight = Math.round(Math.max(120, Math.min(520, up ? above : below))) + 'px';
    box.style.width = w + 'px';
    box.style.left = Math.round(vw <= 600 ? 8 : Math.max(8, Math.min(r.right - w, vw - w - 8))) + 'px';
  }
  let pt = 0;
  addEventListener('scroll', () => { if (!box.hidden && !pt) pt = requestAnimationFrame(() => { pt = 0; place(); }); }, { passive: true });
  addEventListener('resize', place);
  // The keyboard opening or closing: after fsearch.js has moved the floating box (next frame).
  if (window.visualViewport) ['resize', 'scroll'].forEach(t => visualViewport.addEventListener(t, () => requestAnimationFrame(place)));
  function close() { box.hidden = true; input.setAttribute('aria-expanded', 'false'); act = -1; }
  function mark(i) {
    links.forEach((a, k) => a.classList.toggle('act', k === i));
    if (links[i]) links[i].scrollIntoView({ block: 'nearest' });
  }

  let t = 0;
  input.addEventListener('focus', () => { load(); if (input.value.trim()) load().then(() => paint(input.value)); });
  input.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => load().then(() => paint(input.value)), 120); });
  input.addEventListener('keydown', e => {
    if (box.hidden || !links.length) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(links.length - 1, act + 1); mark(act); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(-1, act - 1); mark(act); }
    else if (e.key === 'Enter' && act >= 0) { e.preventDefault(); links[act].click(); }
    else if (e.key === 'Escape') close();
  });
  document.addEventListener('click', e => { if (!form.contains(e.target)) close(); });
  box.addEventListener('click', e => { if (e.target.closest('a')) close(); });
  window.addEventListener('tawhed:enter', close);

  // The results page (owner's request): one list, the closest results first whatever their section, each with its
  // picture, sheikh (photo and name), date and duration; a row of sections to show one kind only; a search box to
  // search again. Same index and matching as the box in the header.
  const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  const fmtDate = d => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d || ''); return m ? (+m[3]) + ' ' + MONTHS[+m[2] - 1] + ' ' + m[1] : ''; };
  const fmtDur = s => s ? (window.TawhedDur ? TawhedDur(s) : Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0')) : '';
  const STEP = 30;
  const NEWSEC = { vid: 'video', aud: 'audio', qur: 'recit', bok: 'book', art: 'article', msh: 'msh', mag: 'mag', ask: 'qa' }; // «جديد» (TawhedNew)
  function card(it) {
    const sec = SEC[it.k] || ['', 'ti-file'], round = it.k === 'shk';
    const pic = it.img ? `<span class="lsr-pic${round ? ' round' : ''}" style="background-image:url('${picUrl(it.img)}')"></span>`
      : `<span class="lsr-pic none${round ? ' round' : ''}"><i class="ti ${sec[1]}" aria-hidden="true"></i></span>`;
    const meta = [`<span class="lsr-k"><i class="ti ${sec[1]}" aria-hidden="true"></i>${sec[0]}</span>`];
    if (it.w && it.k !== 'shk' && !window.TAWHED_ONE) meta.push(`<span class="lsr-who"><span class="lsr-av" data-sheikh="${esc(it.w)}"></span>${who(it.w)}</span>`);
    if (it.date) meta.push(`<span class="lsr-d"><i class="ti ti-calendar" aria-hidden="true"></i>${fmtDate(it.date)}</span>`);
    if (it.dur) meta.push(`<span class="lsr-d" dir="ltr"><i class="ti ti-clock" aria-hidden="true"></i>${fmtDur(it.dur)}</span>`);
    return `<a class="lsr" href="${esc(it.u)}">${pic}<span class="lsr-tx">${window.TawhedNew ? TawhedNew.title({ date: it.date }, NEWSEC[it.k], `<b>${esc(it.t)}</b>`) : `<b>${esc(it.t)}</b>`}<span class="lsr-m">${meta.join('')}</span></span></a>`;
  }
  window.TawhedSearchPage = host => load().then(() => {
    const q = host.dataset.q || '', all = find(q), filters = document.getElementById('lspF'), count = document.getElementById('lspCount');
    if (!q.trim()) { host.innerHTML = '<div class="gen-empty">اكتب ما تبحث عنه في المربع أعلاه.</div>'; hideServer(); filters.hidden = true; if (count) count.textContent = ''; return; }
    if (!all.length) {
      // Nothing in the index: WordPress's own list stays if it found something (pages of the site), else a hint.
      const srv = document.getElementById('lsServer');
      if (srv && srv.querySelector('.gen-card')) { host.innerHTML = ''; return; }
      host.innerHTML = '<div class="gen-empty"><b>لا نتائج لـ «' + esc(q) + '».</b><br>جرّب كلمة أقصر، أو جزءًا من اسم الشيخ أو العنوان.</div>'; hideServer(); filters.hidden = true;
      if (count) count.textContent = '';
      return;
    }
    hideServer();
    const counts = {}; all.forEach(it => { counts[it.k] = (counts[it.k] || 0) + 1; });
    let kind = new URLSearchParams(location.search).get('t') || '';
    if (kind && !counts[kind]) kind = '';
    let shown = STEP;
    // The sections: a row of choices with how many results each has (only those that have some).
    filters.innerHTML = [['', 'الكل', 'ti-layout-list', all.length]].concat(ORDER.filter(k => counts[k]).map(k => [k, SEC[k][0], SEC[k][1], counts[k]]))
      .map(([k, label, ic, n]) => `<button type="button" data-k="${k}" aria-pressed="${k === kind}"><i class="ti ${ic}" aria-hidden="true"></i>${label}<span>${n}</span></button>`).join('');
    filters.hidden = false;
    function paint() {
      const list = kind ? all.filter(it => it.k === kind) : all;
      filters.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.k === kind)));
      if (count) count.textContent = (list.length === 1 ? 'نتيجة واحدة' : list.length === 2 ? 'نتيجتان' : list.length + ' ' + (list.length <= 10 ? 'نتائج' : 'نتيجة')) + ' لـ «' + q + '»' + (kind ? ' في ' + SEC[kind][0] : '');
      host.innerHTML = '<div class="lsr-list">' + list.slice(0, shown).map(card).join('') + '</div>'
        + (list.length > shown ? `<button type="button" class="lsr-more">عرض المزيد (${list.length - shown})</button>` : '');
      if (S()) S().hydrate(host);
    }
    filters.onclick = e => {
      const b = e.target.closest('button[data-k]'); if (!b) return;
      kind = b.dataset.k; shown = STEP; paint();
      const u = new URL(location.href); kind ? u.searchParams.set('t', kind) : u.searchParams.delete('t'); history.replaceState(history.state, '', u);
    };
    host.onclick = e => { if (e.target.closest('.lsr-more')) { shown += STEP; paint(); } };
    paint();
  });
  function hideServer() { const srv = document.getElementById('lsServer'); if (srv) srv.hidden = true; }
  // Live (owner, 13 Dec 2026): the page's own box searches as it is typed in, without loading the page again; the address
  // and the tab's title follow, so the page can be shared or reloaded as it is.
  let liveTimer = 0;
  const live = (input, now) => {
    clearTimeout(liveTimer);
    liveTimer = setTimeout(() => {
      const host = document.getElementById('lsPage');
      if (!host || !window.TawhedSearchPage) return;
      const q = input.value.trim();
      if (q === (host.dataset.q || '').trim()) return;
      host.dataset.q = q;
      const srv = document.getElementById('lsServer'); if (srv) srv.remove(); // the site's own list was for the first words
      const u = new URL(location.href); u.searchParams.set('s', q); u.searchParams.delete('t'); history.replaceState(history.state, '', u);
      document.title = document.title.replace(/«[^»]*»/, '«' + q + '»');
      window.TawhedSearchPage(host);
    }, now ? 0 : 150);
  };
  document.addEventListener('input', e => { if (e.target.matches && e.target.matches('.lsp-form input[name="s"]')) live(e.target); });
  document.addEventListener('submit', e => {
    const f = e.target.closest && e.target.closest('.lsp-form');
    if (!f || !document.getElementById('lsPage')) return;
    e.preventDefault(); live(f.querySelector('input[name="s"]'), true);
  });
  window.addEventListener('tawhed:enter', () => { const h = document.getElementById('lsPage'); if (h && window.TawhedSearchPage) window.TawhedSearchPage(h); });
})();

/* The full results page (/?s=…): every match from the same index, closest first, with the same spelling-tolerant matching.
   WordPress's own list (#lsServer) stays only when the index finds nothing (pages of the site are not in the index). */
(function () {
  const host = document.getElementById('lsPage');
  if (!host || !window.TawhedSearchPage) return;
  window.TawhedSearchPage(host);
})();
