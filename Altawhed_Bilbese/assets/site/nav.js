// Navigation without reload, so the audio player at the bottom keeps playing from page to page.
// A click on a link to another page of the site fetches that page and swaps only the page area (#tawhed-page, opened
// in header.php and closed in footer.php); the header, footer, toast and audio player stay. The new page's own scripts
// (marked data-tp by _dev/tools/port.js, plus the window.TAWHED_* data lines printed before them) run again in order.
// Back/forward load the page the same way. On any failure the browser simply opens the page normally.
// Events: window 'tawhed:leave' before a page is swapped out, 'tawhed:enter' after the new page's scripts ran.
(() => {
  const root = document.getElementById('tawhed-page');
  if (!root || window.TawhedNav || !window.fetch || !window.DOMParser || !history.pushState) return;
  // Values the <head> sets for the whole visit: kept when a page is swapped (see go()).
  const HEAD_KEYS = new Set(['TAWHED_URLS'].concat(...[...document.head.querySelectorAll('script:not([src])')]
    .map(s => [...s.textContent.matchAll(/window\.(TAWHED_[A-Z_]+)\s*=/g)].map(m => m[1]))));

  const add = EventTarget.prototype.addEventListener, rem = EventTarget.prototype.removeEventListener;
  const rs = (s, t, u) => History.prototype.replaceState.call(history, s, t, u);
  const key = u => { const x = new URL(u, location.href); x.hash = ''; return x.href; };

  // What the current page adds to window/document (listeners), to the audio player (subscriptions) and as intervals
  // belongs to that page and is removed when it is left. A page's 'pagehide' listeners are called then, as on a real unload.
  // Code run by a script file as it loads (shared files, plyr, slides.js) is not the page's: it stays.
  let tracking = true, owned = [], subs = [], timers = [];
  const mine = () => { const c = document.currentScript; return tracking && !(c && c.src); };
  [window, document].forEach(t => {
    t.addEventListener = function (type, fn, opts) {
      if (fn && mine()) owned.push([t, type, fn, opts]);
      return add.call(t, type, fn, opts);
    };
  });
  const si = window.setInterval;
  window.setInterval = function () { const id = si.apply(window, arguments); if (mine()) timers.push(id); return id; };
  const A = window.TawhedAudio;
  if (A && A.onChange) {
    const on = A.onChange;
    A.onChange = fn => { const off = on(fn); if (mine()) subs.push(off); return off; };
  }

  // Code that belongs to the header (e.g. the menu's drag-scroll) runs once per visit and is never removed.
  const done = new Set();
  function once(k, fn) {
    if (done.has(k)) return;
    done.add(k);
    const was = tracking; tracking = false;
    try { fn(); } finally { tracking = was; }
  }

  function leave() {
    window.dispatchEvent(new Event('tawhed:leave'));
    const list = owned; owned = [];
    list.filter(l => l[1] === 'pagehide').forEach(l => { try { typeof l[2] === 'function' ? l[2].call(l[0], new Event('pagehide')) : l[2].handleEvent(new Event('pagehide')); } catch (_) {} });
    list.forEach(([t, type, fn, opts]) => rem.call(t, type, fn, opts));
    subs.splice(0).forEach(off => { try { off(); } catch (_) {} });
    timers.splice(0).forEach(id => clearInterval(id));
    document.querySelectorAll('script[data-tp]:not([src])').forEach(s => s.remove());
    document.body.style.overflow = '';
  }

  // The fetched page must use the same shared files as this one (a new data file or theme version → open it normally).
  const srcs = (d, sel) => [...d.querySelectorAll(sel)].map(s => s.getAttribute('src') || s.getAttribute('href'));
  function sameAssets(doc) {
    const have = new Set(srcs(document, 'script[src]'));
    if (srcs(doc, 'script[src]:not([data-tp])').some(s => !have.has(s))) return false;
    const css = new Set(srcs(document, 'link[rel="stylesheet"]'));
    doc.head.querySelectorAll('link[rel="stylesheet"]').forEach(l => { if (!css.has(l.getAttribute('href'))) document.head.appendChild(document.importNode(l, true)); });
    return true;
  }

  // The page's scripts in order: data lines (window.TAWHED_… = …), external files (once per visit), the page
  // function, the reader module (awaited, so what it adds is tracked as the page's).
  const isData = s => !s.src && /^\s*window\.TAWHED_[A-Z_]+\s*=/.test(s.textContent);
  async function runScripts(doc, fresh, my) {
    const list = [...doc.body.querySelectorAll('script')].filter(s => !fresh.contains(s) && (s.hasAttribute('data-tp') || isData(s)));
    for (const old of list) {
      if (my !== seq) return;  // another page was asked for meanwhile
      const src = old.getAttribute('src');
      if (src && [...document.scripts].some(s => s.getAttribute('src') === src)) continue;
      const s = document.createElement('script');
      for (const a of old.attributes) s.setAttribute(a.name, a.value);
      if (!s.hasAttribute('data-tp')) s.setAttribute('data-tp', '');
      if (src || s.type === 'module') {
        if (!src) s.textContent = old.textContent;
        await new Promise(res => { s.onload = s.onerror = res; setTimeout(res, src ? 20000 : 10000); document.body.appendChild(s); });
      } else {
        s.textContent = old.textContent;
        document.body.appendChild(s);
      }
    }
  }

  function markMenu(doc) {
    const fresh = [...doc.querySelectorAll('#nav a')];
    document.querySelectorAll('#nav a').forEach(a => {
      const n = fresh.find(x => x.getAttribute('href') === a.getAttribute('href'));
      const on = !!n && n.classList.contains('on');
      a.classList.toggle('on', on);
      if (on) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    // The current item fully in view, as share.js does when a page opens.
    const a = document.querySelector('#nav a.on'), n = a && a.closest('.nav');
    if (n) {
      const r = a.getBoundingClientRect(), nr = n.getBoundingClientRect();
      const dx = r.left < nr.left + 66 ? r.left - nr.left - 66 : r.right > nr.right - 66 ? r.right - nr.right + 66 : 0;
      if (dx) n.scrollBy({ left: dx });
    }
    const q = document.querySelector('.hdr .search input[name="s"], .fsr-box .search input[name="s"]'), nq = doc.querySelector('.hdr .search input[name="s"]');
    if (q && nq) q.value = nq.value;
  }

  // A page fetched ahead (the pointer resting on a link, a finger touching it) is used once, if it is a few seconds
  // old at most: a page opened again (the home page from the menu) always comes fresh, never an earlier copy
  // (owner's report, 11 Dec 2026: the home page did not show its latest state). Each address is asked for once at a time.
  const pages = new Map(), KEEP = 15 * 1000;
  function getPage(url, use) {
    const k = key(url), had = pages.get(k);
    if (had && Date.now() - had.at < KEEP) { if (use) pages.delete(k); return had.p; }
    const p = fetch(url, { credentials: 'same-origin', headers: { 'X-Tawhed-Nav': '1' } }).then(async res => {
      if (!res.ok || !/text\/html/.test(res.headers.get('content-type') || '')) throw new Error('not html');
      return { html: await res.text(), redirected: res.redirected, url: res.url };
    });
    pages.set(k, { at: Date.now(), p });
    p.catch(() => { if (pages.get(k)?.p === p) pages.delete(k); });
    if (use) p.finally(() => { if (pages.get(k)?.p === p) pages.delete(k); }).catch(() => {}); // opened now: not kept for a return
    if (pages.size > 30) pages.delete(pages.keys().next().value);
    return p;
  }
  let seq = 0, st = 0, shown = key(location.href);
  async function go(url, opt = {}) {
    const my = ++seq;
    clearTimeout(st);
    root.setAttribute('aria-busy', 'true');
    document.documentElement.style.cursor = 'progress';
    document.documentElement.classList.add('tw-loading'); // a thin bar at the top at once
    try {
      const res = await getPage(url, true);
      const html = res.html;
      if (my !== seq) return;
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const fresh = doc.getElementById('tawhed-page');
      if (!fresh || !sameAssets(doc)) throw new Error('not a site page');
      // The parts of the site data this page reads (inc/front/data.php), each loaded once per visit, before the page is
      // put in: its links are made from them. A part that does not load opens the page normally.
      for (const d of doc.querySelectorAll('script[data-tawhed-data][src]')) {
        const src = d.getAttribute('src');
        if ([...document.scripts].some(s => s.getAttribute('src') === src)) continue;
        await new Promise((res, rej) => {
          const s = document.createElement('script');
          s.src = src; s.setAttribute('data-tp', ''); s.setAttribute('data-tawhed-data', '');
          s.onload = res; s.onerror = rej; setTimeout(rej, 20000);
          document.body.appendChild(s);
        });
        if (my !== seq) return;
      }
      let target = url;
      if (res.redirected && res.url) { const u = new URL(res.url); u.hash = new URL(url, location.href).hash; target = u.href; }
      if (opt.push) { rs(Object.assign({}, history.state, { tawhed: 1, y: window.scrollY }), ''); history.pushState({ tawhed: 1, y: 0 }, '', target); }
      else if (key(target) !== key(location.href)) rs({ tawhed: 1, y: 0 }, '', target);
      shown = key(location.href);

      leave();
      // The page's own data go; what the <head> set once for the whole visit (TAWHED_ONE, TAWHED_SITE, TAWHED_URLS)
      // stays: the head is not swapped, so nothing would set it again (TAWHED_ONE lost made a one-sheikh site show
      // the sheikhs' row and «شيخ واحد» on every page reached from the menu).
      Object.keys(window).filter(k => /^TAWHED_/.test(k) && !HEAD_KEYS.has(k)).forEach(k => { window[k] = undefined; });
      document.title = doc.title;
      document.body.className = doc.body.className;
      markMenu(doc);
      window.dispatchEvent(new CustomEvent('tawhed:page', { detail: doc })); // the new page before it is put in (a child theme's header)
      root.innerHTML = fresh.innerHTML;
      root.removeAttribute('aria-busy');
      document.documentElement.classList.remove('tw-loading');
      document.documentElement.style.cursor = '';
      if (!opt.y) window.scrollTo(0, 0);
      // Scripts read location (series ?id=…, video #…): the URL is already the new one.
      await runScripts(doc, fresh, my);
      if (my !== seq) return;
      if (window.TawhedSheikhs) window.TawhedSheikhs.hydrate(root);
      window.dispatchEvent(new Event('tawhed:enter'));

      const hash = decodeURIComponent(new URL(location.href).hash.slice(1));
      const el = hash && document.getElementById(hash);
      if (el) el.scrollIntoView();
      else if (opt.y) window.scrollTo(0, opt.y);
    } catch (e) {
      document.documentElement.classList.remove('tw-loading');
      if (e && e.name === 'AbortError') return;
      location.href = url;
    }
  }

  // Which clicks go through here: plain left clicks on links to other pages of this site.
  const FILE = /\.(pdf|mp3|m4a|aac|wav|ogg|opus|mp4|webm|mov|zip|rar|7z|docx?|xlsx?|pptx?|txt|csv|xml|json|jpe?g|png|gif|webp|svg|ico)$/i;
  function siteUrl(href) {
    let u;
    try { u = new URL(href, location.href); } catch (_) { return null; }
    if (!/^https?:$/.test(u.protocol) || u.origin !== location.origin) return null;
    if (/\/(wp-admin|wp-login\.php|wp-json|wp-content|wp-includes|xmlrpc\.php|feed)(\/|$)/.test(u.pathname) || FILE.test(u.pathname)) return null;
    if (u.searchParams.has('tawhed_embed') || u.searchParams.has('preview') || u.searchParams.has('customize_changeset_uuid')) return null;
    return u;
  }
  // Fetching ahead: a link the pointer rests on (a fifth of a second), touched, or reached with the keyboard.
  let pt = 0;
  const ahead = e => {
    const a = e.target.closest && e.target.closest('a[href]');
    clearTimeout(pt);
    if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-nav') || (a.target && a.target !== '_self')) return;
    const u = siteUrl(a.href);
    if (!u || key(u.href) === key(location.href)) return;
    pt = setTimeout(() => { getPage(u.href).catch(() => {}); }, e.type === 'mouseover' ? 200 : 0);
  };
  add.call(document, 'mouseover', ahead, { passive: true });
  add.call(document, 'touchstart', ahead, { passive: true });
  add.call(document, 'focusin', ahead);
  add.call(window, 'click', e => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest && e.target.closest('a[href]');
    if (!a || typeof a.href !== 'string' || a.hasAttribute('download') || a.hasAttribute('data-no-nav')) return;
    if (a.target && a.target !== '_self') return;
    const u = siteUrl(a.href);
    if (!u) return;
    if (u.hash && key(u.href) === key(location.href)) return;  // a link within the page
    e.preventDefault();
    go(u.href, { push: key(u.href) !== key(location.href) });
  });
  // The header search (GET) goes through here too.
  add.call(window, 'submit', e => {
    const f = e.target;
    if (e.defaultPrevented || !f.matches || !f.matches('.hdr form.search, .fsr-box form.search, form[data-nav]') || (f.method || 'get').toLowerCase() !== 'get') return;
    const u = siteUrl(f.action);
    if (!u) return;
    u.search = new URLSearchParams(new FormData(f)).toString();
    e.preventDefault();
    go(u.href, { push: true });
  });

  // Back/forward. Each entry keeps its scroll position; a change of the hash alone is left to the browser.
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  rs(Object.assign({}, history.state, { tawhed: 1, y: window.scrollY }), '');
  history.replaceState = function (st, t, u) {  // pages rewrite their own address (series ?id=…&n=…): keep ours
    rs(st == null ? history.state : st, t, u);
    shown = key(location.href);
  };
  add.call(window, 'scroll', () => {
    clearTimeout(st);
    st = setTimeout(() => rs(Object.assign({}, history.state, { tawhed: 1, y: window.scrollY }), ''), 200);
  }, { passive: true });
  add.call(window, 'popstate', e => {
    if (key(location.href) === shown) return;
    go(location.href, { push: false, y: e.state && e.state.y });
  });

  // Only a page of this site (security review): another site, or a javascript: address, opens normally / not at all.
  window.TawhedNav = { go: url => { const u = siteUrl(url); if (u) go(u.href, { push: true }); else if (/^https?:/i.test(String(url))) location.href = url; }, once };
})();
