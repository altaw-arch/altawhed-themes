/* The items' view counts (inc/front/views.php; owner, 22 Dec 2026).

   TawhedVw(item, kind, { long, cls }) → the tag a card prints: empty and hidden until its number comes, and it stays
   hidden while the number is under the least one («أرقام العرض»; when that is 1, an item without any says «لا مشاهدات»). kind: v (watched, opened) · p (played) · r (read).
   TawhedViews.hit(id) → counts a visit to an item as soon as it is opened in front of the visitor (the server allows one
     per device in 12 hours). TawhedViews.send(data, mark) → counts, and shows the number the server answers with; the mark
     («counted») is kept only once the server has answered.
     TawhedViews.dev() → this device's random number.
   TawhedViews.load(section) → Promise; then TawhedViews.of(item) gives any item's count, for «الأكثر مشاهدة».

   Every tag that appears on the page, now or later, is found by itself; the numbers of all of them are asked for in one
   request, and kept for ten minutes, so going from page to page asks only for what is new. */
window.TawhedViews = (() => {
  const C = window.TAWHED_VIEWS || {}, on = !!C.url, KEEP = 'tawhed-views', AGE = 600000;
  const get = k => { try { return sessionStorage.getItem(k); } catch (_) { return null; } };
  const put = (k, v) => { try { sessionStorage.setItem(k, v); } catch (_) {} };
  let had = { at: 0, n: {} };
  try { const k = JSON.parse(get(KEEP) || 'null'); if (k && k.n && Date.now() - k.at < AGE) had = k; } catch (_) {}
  if (!had.at) had.at = Date.now();
  const n = had.n, asked = new Set();

  // An item's posts: a lesson has its audio and its video (p: [..]); others one (p, or the number in «v12», «a12», «r12»).
  function ids(x, kind) {
    if (!x) return [];
    const l = Array.isArray(x.p) ? x.p : x.p ? [x.p] : /^[var]\d+$/.test(x.id || '') ? [x.id.slice(1)] : [];
    // Listens are its audio's and views its video's (owner, 26 Dec 2026): added together, a lesson watched once and
    // played once said «استماعان».
    const of = x.vp && l.length > 1 ? l.filter(i => (+i === +x.vp) === (kind === 'v')) : l;
    return (of.length ? of : l).map(Number).filter(i => i > 0);
  }
  // An item this visitor opened has been opened once at least, though its number was asked for before the visit was counted.
  const sum = l => l.reduce((s, i) => s + (n[i] || (C.count && get('tawhed-cnt-view-' + i) ? 1 : 0)), 0);
  const num = v => String(v).replace(/\B(?=(\d{3})+$)/g, ',');
  const WORD = { v: ['مشاهدة واحدة', 'مشاهدتان', 'مشاهدات', 'مشاهدة'], p: ['استماع واحد', 'استماعان', 'مرات استماع', 'استماعًا'], r: ['قراءة واحدة', 'قراءتان', 'قراءات', 'قراءة'] };
  const NONE = { v: 'لا مشاهدات', p: 'لا استماعات', r: 'لا قراءات' };
  const ICON = { v: 'ti-eye', p: 'ti-headphones', r: 'ti-book-2' };
  const words = (v, k) => { const w = WORD[k] || WORD.v; return !v ? NONE[k] || NONE.v : v === 1 ? w[0] : v === 2 ? w[1] : num(v) + ' ' + (v % 100 >= 3 && v % 100 <= 10 ? w[2] : w[3]); };

  function tag(x, kind = 'v', o = {}) {
    const l = on ? ids(x, kind) : [];
    return l.length ? `<span class="vw${o.cls ? ' ' + o.cls : ''}" data-vw="${l.join(',')}" data-k="${kind}"${o.long ? ' data-long' : ''} hidden></span>` : '';
  }
  function paint(el) {
    const v = sum(el.dataset.vw.split(',')), k = el.dataset.k, t = words(v, k), min = Math.max(1, C.min || 1);
    el.dataset.ok = '1';
    if (v < min && (v || min > 1)) { el.hidden = true; return; } // least number 1: «لا مشاهدات» for none (owner, 22 Dec 2026)
    el.toggleAttribute('data-none', !v);
    el.parentElement?.style.setProperty('--vw', (v ? 45.2 + 6.7 * String(v).length + 2.9 * (num(v).length - String(v).length) : 107) + 'px'); // the room it needs beside the date: its width and the gap (ui.css, phones)
    el.innerHTML = `<i class="ti ${ICON[k] || ICON.v}" aria-hidden="true"></i><span>${'long' in el.dataset || !v ? t : num(v)}</span>`;
    el.title = t;
    if (!('long' in el.dataset)) { el.setAttribute('role', 'img'); el.setAttribute('aria-label', t); }
    el.hidden = false;
  }

  let timer = 0, fails = 0;
  const later = () => { if (!timer) timer = setTimeout(scan, 150); };
  function scan() {
    timer = 0;
    document.querySelectorAll('.vw[data-hit]').forEach(el => { const id = +el.dataset.hit; el.removeAttribute('data-hit'); hit(id, el.dataset.hitK); });
    if (!on) return;
    const wait = [...document.querySelectorAll('.vw[data-vw]:not([data-ok])')], need = new Set();
    wait.forEach(el => {
      const miss = el.dataset.vw.split(',').filter(i => !(i in n));
      if (!miss.length) paint(el); else miss.forEach(i => { if (!asked.has(i)) need.add(i); });
    });
    const list = [...need];
    for (let k = 0; k < list.length; k += 100) ask(list.slice(k, k + 100));
  }
  function ask(part) {
    part.forEach(i => asked.add(i));
    fetch(C.url + (C.url.includes('?') ? '&' : '?') + 'ids=' + part.join(','))
      .then(r => r.ok ? r.json() : Promise.reject())
      .then(got => { part.forEach(i => { n[i] = Math.max(n[i] || 0, +got[i] || 0); }); keep(); later(); })
      .catch(() => { if (++fails < 3) part.forEach(i => asked.delete(i)); }); // not shown; asked again with the next change
  }
  function keep() {
    const k = Object.keys(n);
    put(KEEP, JSON.stringify({ at: had.at, n: k.length > 3000 ? {} : n }));
  }

  // Opened is counted, at once (owner, 27 Dec 2026: it waited for five seconds in one go, so a book opened and left, or
  // refreshed, was never counted). Only a page in a tab behind waits until the visitor comes to it.
  function hit(id, kind = 'view') {
    if (!C.count || !id) return;
    leave(); // the item before is not in view any more
    const count = () => send({ kind, id }, 'tawhed-cnt-view-' + id);
    if (!document.hidden) { count(); return; }
    now = () => { if (!document.hidden) { leave(); count(); } };
    document.addEventListener('visibilitychange', now);
  }
  let now = null;
  const leave = () => { if (now) document.removeEventListener('visibilitychange', now); now = null; };
  // A book's page: its reader opened is a reading, its file downloaded a download (once a visit; the server: once in 12 hours).
  document.addEventListener('click', e => {
    const b = document.querySelector('[data-book]'), id = b ? +b.dataset.book : 0;
    if (!id || !e.target.closest) return;
    if (e.target.closest('[data-read]')) { hit(id, 'read'); return; }
    if (e.target.closest('a[download]')) send({ kind: 'download', id }, 'tawhed-cnt-download-' + id);
  });
  addEventListener('tawhed:leave', leave);

  // A random number kept in this browser, so that two devices of one house are two visitors. It says nothing about them.
  let own = '';
  function dev() {
    if (own) return own;
    try { own = localStorage.getItem('tawhed-dev') || ''; } catch (_) {}
    if (!/^[a-f0-9]{32}$/.test(own)) {
      try { own = [...crypto.getRandomValues(new Uint8Array(16))].map(b => b.toString(16).padStart(2, '0')).join(''); localStorage.setItem('tawhed-dev', own); } catch (_) { own = ''; } // not kept: the network is the visitor
    }
    return own;
  }
  // A request that failed is sent again after 4 and 12 seconds, and one whose answer never came (the page was left or
  // refreshed first) when the item is next opened; the server never counts it twice. A mark holds for the server's 12 hours.
  const busy = new Set();
  function send(data, mark = '', tries = 0) {
    if (!C.count) return;
    if (mark && !tries) {
      if (busy.has(mark) || +get(mark) > Date.now() - 43200000) return;
      busy.add(mark);
      if (data.id && n[data.id] === 0) { delete n[data.id]; asked.delete(String(data.id)); keep(); } // «none» is not true from now on
    }
    fetch(data.kind === 'read' || data.kind === 'download' ? C.book : C.count, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ v: dev() }, data)), keepalive: true })
      .then(r => r.ok ? r.json() : r.status < 500 ? null : Promise.reject()).then(d => {
        busy.delete(mark);
        if (d && mark) put(mark, String(Date.now()));
        if (!d || !d.id || !d.n) return;
        document.querySelectorAll(`[data-n-${data.kind}="${+d.id}"]`).forEach(el => { el.textContent = num(+d.n); }); // the book's own figures
        if (!on || data.kind === 'download') return;
        n[d.id] = d.n; keep();
        document.querySelectorAll('.vw[data-ok]').forEach(el => { if (el.dataset.vw.split(',').includes(String(d.id))) paint(el); });
      }).catch(() => { if (tries < 2) setTimeout(() => send(data, mark, tries + 1), tries ? 12000 : 4000); else busy.delete(mark); });
  }

  const loads = {};
  function load(type) {
    if (!on) return Promise.resolve();
    return loads[type] = loads[type] || fetch(C.url + (C.url.includes('?') ? '&' : '?') + 'type=' + type)
      .then(r => r.ok ? r.json() : Promise.reject())
      .then(got => { Object.keys(got).forEach(i => { n[i] = Math.max(n[i] || 0, +got[i] || 0); }); })
      .catch(() => { delete loads[type]; });
  }

  const css = document.createElement('style');
  css.textContent = `.vw{display:inline-flex!important;align-items:center;gap:4px;white-space:nowrap;vertical-align:middle;font-variant-numeric:tabular-nums}.vw[hidden]{display:none!important}
.vw i{font-size:1.2em}.when .vw,.desc .meta>.vw{margin-inline-start:10px;color:inherit}
.desc .meta .vw,.desc .meta .vw span{background:none!important;border:0!important;padding:0!important;font-size:inherit;font-weight:inherit}
/* On cards and rows the number stands in a capsule (owner, 22 Dec 2026), tinted with the site's main colour; on the item's own page it is plain text. */
.vw:not([data-long]){padding:1px 9px!important;border-radius:20px;background:rgba(122,31,31,.07);background:color-mix(in srgb,var(--burgundy,#7A1F1F) 8%,transparent);color:var(--ink-2,#4B5563)!important;font-size:calc(12px*var(--fz,1))!important;font-weight:600;line-height:1.7}
.vw:not([data-long]) i{color:var(--burgundy,#7A1F1F)!important;font-size:1.15em!important;margin:0!important}
html[data-scheme="dark"] .vw:not([data-long]){background:rgba(255,255,255,.08);color:#D8CFC0!important}html[data-scheme="dark"] .vw:not([data-long]) i{color:#E9C96A!important}
/* Covers: the number under the title, and the buttons of a row stay level with or without it. */
.bc>.vw{margin:-4px 0 8px;align-self:flex-start}.bc>h3{margin-bottom:8px!important}.bc>.bc-acts{margin-top:auto!important}`;
  document.head.appendChild(css);

  // Pages change without a reload (nav.js): numbers older than ten minutes are asked for again.
  addEventListener('tawhed:enter', () => {
    if (Date.now() - had.at < AGE) return;
    had.at = Date.now(); asked.clear(); fails = 0;
    Object.keys(n).forEach(i => delete n[i]); Object.keys(loads).forEach(k => delete loads[k]);
    later();
  });
  new MutationObserver(later).observe(document.documentElement, { childList: true, subtree: true });
  later();
  return { on, tag, hit, leave, send, dev, load, of: x => sum(ids(x, x && x.mp3 ? 'p' : 'v')) };
})();
window.TawhedVw = window.TawhedViews.tag;
