/* The floating glass window at the foot of the screen (owner's requests, 9 Dec 2026). 3 seconds after the site is opened
   (any page, each time it is opened; not when moving between its pages: owner, 12 Dec 2026) it shows one of two things,
   never while audio is playing:
   1. «ثبّت التطبيق على جهازك» with a round install button (the icon only) and a small ×, where the site can really be
      installed and is not yet: Chrome / Edge / Samsung when the browser says so (beforeinstallprompt), iPhone / iPad
      always (the button shows the Share → «إضافة إلى الشاشة الرئيسية» steps). Once every 15 hours: seen on a visit it
      stays for that visit, then rests 15 hours; its × hides it for the same 15 hours.
   2. Otherwise (closed, installed, opened as the app, or resting): a video or audio item suggested to the visitor,
      chosen in this order:
      «أكمل الاستماع»   the next lesson of the series they were listening to (kept by the series page);
      «حسب اهتمامك»     an item they have not opened by the sheikh they listen to and watch most;
      «اخترنا لك»       the most played and viewed, the newest, or one at random (tawhed/v1/picks).
      One time in four it shows instead one of the site's own accounts (YouTube, Facebook…: owner, 2 Jan 2027), each in
      its turn; one the visitor has opened from here is not shown to them again.
      Its × closes it (the next opening of the site shows one again).
   It opens from its middle out to its edges, slowly, with a soft chime (once the visitor has touched the page: browsers
   allow sound only then). What the visitor listens to and watches is kept on the device only (localStorage); the
   server only ever learns a sheikh's id. Also counts views and plays (tawhed/v1/count-media) and registers the
   service worker (inc/front/app.php). */
(function () {
  if (window.TawhedInstall) return;
  window.TawhedInstall = true;

  if ('serviceWorker' in navigator && window.TAWHED_SW) {
    addEventListener('load', () => { navigator.serviceWorker.register(window.TAWHED_SW, { scope: window.TAWHED_SW_SCOPE || '/' }).catch(() => {}); });
  }

  const get = (st, k) => { try { return st.getItem(k); } catch (_) { return null; } };
  const put = (st, k, v) => { try { v === null ? st.removeItem(k) : st.setItem(k, v); } catch (_) {} };
  const L = localStorage, S = sessionStorage;
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- install: where it is possible, and how often ---------- */
  const KEY = 'tawhed-app-installed';
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  if (standalone) put(L, KEY, '1');
  const installed = () => get(L, KEY) === '1';
  const AT = 'tawhed-app-bar-at', VISIT = 'tawhed-app-bar-visit', REST = ((window.TAWHED_NUM || {}).bar_rest || 15) * 3600 * 1000;
  const due = () => get(S, VISIT) === '1' || !(Date.now() - (+get(L, AT) || 0) < REST);
  const ua = navigator.userAgent;
  const ios = /iP(hone|ad|od)/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  const iosSafari = ios && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
  let deferred = null;
  const NUM = window.TAWHED_NUM || {}; // bar_on, sug_on: 0 = not shown (a child theme's choice; not there: shown)
  const canInstall = () => NUM.bar_on !== 0 && !standalone && !installed() && due() && (deferred || iosSafari);

  /* ---------- the visitor's interests, on this device only ---------- */
  const TASTE = 'tawhed-taste';
  const taste = () => { try { return JSON.parse(get(L, TASTE)) || {}; } catch (_) { return {}; } };
  const keep = t => put(L, TASTE, JSON.stringify(t));
  const path = u => { try { return new URL(u, location.href).pathname; } catch (_) { return ''; } };
  function noteSheikh(name) {
    if (!name) return;
    const t = taste(); t.sk = t.sk || {}; t.sk[name] = (t.sk[name] || 0) + 1; keep(t);
  }
  function noteSeen(key) {
    if (!key) return;
    const t = taste(); t.seen = (t.seen || []).filter(x => x !== key); t.seen.push(key); t.seen = t.seen.slice(-300); keep(t);
  }
  const seen = key => (taste().seen || []).includes(key);
  // The series page keeps «the next lesson» here when a lesson plays (taxonomy-tawhed_series.php).
  window.TawhedTaste = { cont: c => { const t = taste(); if (c) t.cont = Object.assign({ at: Date.now() }, c); else delete t.cont; keep(t); } };

  // Counts (one per visit and item; the server allows one per device in 12 hours): sent by views.js.
  function count(kind, data) {
    if (!window.TAWHED_COUNTM || !window.TawhedViews) return;
    if (kind === 'view') { TawhedViews.hit(data.id); return; }
    const mark = 'tawhed-cnt-' + kind + '-' + (data.id || data.src);
    TawhedViews.send(Object.assign({ kind }, data), mark);
  }
  // Audio: a track that starts playing counts as a play, and its sheikh as an interest.
  let lastTrack = '';
  function watchAudio() {
    const A = window.TawhedAudio; if (!A || watchAudio.on) return; watchAudio.on = true;
    const seenTrack = st => {
      if (!st.playing || !st.track || st.track.id === lastTrack) return;
      lastTrack = st.track.id;
      // Its own number too (a123, r123): items that share one file are counted each for itself.
      const own = /^[ar](\d+)$/.exec(st.track.id || '');
      if (st.track.src) count('play', Object.assign({ src: st.track.src }, own && { id: +own[1] }));
      noteSheikh(st.track.sheikh);
      noteSeen('t:' + st.track.id);
      hide(false); // a suggestion never stays over something the visitor just started
    };
    A.onChange(seenTrack);
    try { seenTrack(A.state()); } catch (_) {} // a page that started playing before this ran (the series page does)
  }
  watchAudio(); // at once: a page may start playing before the page has finished loading
  // A page: a video page counts as a view and its sheikh as an interest; every page is «seen».
  function notePage() {
    noteSeen('p:' + location.pathname);
    const cur = window.TAWHED_CURRENT_ITEM;
    if (cur && /^v\d+$/.test(cur.id || '')) { count('view', { id: +cur.id.slice(1) }); noteSheikh(cur.sheikh); }
  }

  /* ---------- the window ---------- */
  const style = document.createElement('style');
  style.textContent = `
  /* Glass (owner's request): the page shows through, blurred; a light rim and a soft shine on top; a faint dark tint
     keeps the white text readable over light and dark pages alike. */
  /* At the foot of the screen, above the audio player (--player-h), never over the header (owner's request, 11 Dec 2026:
     at the top it covered the site's name and its search). */
  /* Above the page's own bottom bar too (--page-pad: «قراءة · تحميل» of a book or an issue on a phone; owner saw it covered,
     12 Dec 2026), as above the player. */
  .tw-inst{position:fixed;z-index:995;bottom:calc(18px + var(--player-h,0px) + var(--page-pad,0px) + env(safe-area-inset-bottom,0px));left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:10px;max-width:min(420px,calc(100vw - 24px));box-sizing:border-box;
    padding:8px 8px 8px 10px;border-radius:18px;
    /* Glass (owner's choice, 11 Dec 2026): black and see-through in light mode, the page blurred behind it; white and
       see-through in dark mode (below). */
    background:linear-gradient(180deg,rgba(255,255,255,.10) 0%,rgba(255,255,255,0) 55%),rgba(14,14,14,.58);
    -webkit-backdrop-filter:blur(16px) saturate(1.4);backdrop-filter:blur(16px) saturate(1.4);
    border:1px solid rgba(255,255,255,.18);box-shadow:inset 0 1px 0 rgba(255,255,255,.14),0 12px 30px rgba(0,0,0,.28);color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.35);font:600 14px/1.5 Cairo,sans-serif;white-space:nowrap;
    /* Opens from its middle out to its edges, slowly (owner's request): a thin gold line first, then the whole window. */
    clip-path:inset(0 50% 0 50% round 18px);border-color:var(--gold-l, #E9C96A);
    transition:clip-path 1.1s cubic-bezier(.25,.8,.25,1),border-color .6s ease .7s}
  .tw-inst.on{clip-path:inset(0 0 0 0 round 18px);border-color:rgba(255,255,255,.18)}
  /* Once open, no clip at all (owner saw rough edges): the clip cut the outer shadow and roughened the rounded rim. */
  .tw-inst.on.done{clip-path:none}
  .tw-inst.off{transition:clip-path .7s cubic-bezier(.5,0,.75,0),opacity .7s ease}
  .tw-inst > *{opacity:0;transition:opacity .5s ease}
  .tw-inst.on > *{opacity:1;transition:opacity .6s ease .65s}
  .tw-inst img{width:30px;height:30px;border-radius:8px;flex:none;object-fit:cover}
  .tw-inst span{overflow:hidden;text-overflow:ellipsis}
  .tw-inst button,.tw-inst a.tw-go{all:unset;box-sizing:border-box;cursor:pointer;flex:none;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;transition:background .15s,color .15s,transform .15s}
  .tw-inst button:focus-visible,.tw-inst a:focus-visible{outline:2px solid #fff;outline-offset:2px}
  .tw-inst .tw-go,.tw-inst a.tw-go{width:36px;height:36px;background:var(--gold, #C9A24A);color:#1C1C1C;font-size:19px;text-shadow:none}
  .tw-inst .tw-go:hover,.tw-inst .tw-go:focus-visible,.tw-inst a.tw-go:hover,.tw-inst a.tw-go:focus-visible{background:#fff;color:#1C1C1C;transform:scale(1.06)} /* white on hover (owner's choice, 10 Dec 2026) */
  .tw-inst .tw-x{width:26px;height:26px;color:rgba(255,255,255,.8);font-size:16px}
  .tw-inst .tw-x:hover,.tw-inst .tw-x:focus-visible{background:rgba(255,255,255,.12);color:#fff}
  /* Dark mode (scheme.js marks <html data-scheme="dark">): clear glass (owner, 12 Dec 2026; before, an almost white panel):
     a light tint over the page, blurred, white writing, the gold of the site for the reason and the button. */
  html[data-scheme="dark"] .tw-inst{background:linear-gradient(180deg,rgba(255,255,255,.20) 0%,rgba(255,255,255,.05) 60%),rgba(255,255,255,.08);-webkit-backdrop-filter:blur(20px) saturate(1.6);backdrop-filter:blur(20px) saturate(1.6);border-color:rgba(255,255,255,.26);color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.45);box-shadow:inset 0 1px 0 rgba(255,255,255,.30),0 12px 30px rgba(0,0,0,.5)}
  html[data-scheme="dark"] .tw-inst.on{border-color:rgba(255,255,255,.26)}
  html[data-scheme="dark"] .tw-inst .tw-why{color:#E9C96A}
  html[data-scheme="dark"] .tw-inst .tw-go,html[data-scheme="dark"] .tw-inst a.tw-go{background:#C9A24A;color:#1C1C1C}
  html[data-scheme="dark"] .tw-inst .tw-go:hover,html[data-scheme="dark"] .tw-inst .tw-go:focus-visible,html[data-scheme="dark"] .tw-inst a.tw-go:hover,html[data-scheme="dark"] .tw-inst a.tw-go:focus-visible{background:#fff;color:#1C1C1C}
  html[data-scheme="dark"] .tw-inst .tw-x{color:rgba(255,255,255,.8)}
  html[data-scheme="dark"] .tw-inst .tw-x:hover,html[data-scheme="dark"] .tw-inst .tw-x:focus-visible{background:rgba(255,255,255,.14);color:#fff}
  html[data-scheme="dark"] .tw-inst button:focus-visible,html[data-scheme="dark"] .tw-inst a:focus-visible{outline-color:#fff}
  /* A suggestion: picture, why it is suggested, title. */
  .tw-inst.tw-sug{width:min(420px,calc(100vw - 24px))} /* its own width: the title is not cut down to a few letters */
  .tw-inst a.tw-sg,.tw-inst button.tw-sg{all:unset;cursor:pointer;display:flex;align-items:center;gap:10px;min-width:0;flex:1}
  .tw-inst .tw-th{width:52px;height:34px;border-radius:7px;flex:none;background:var(--deep, #3B0F0F) center/cover no-repeat;position:relative}
  .tw-inst .tw-th i{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:15px;color:#fff;background:rgba(0,0,0,.25);border-radius:inherit}
  .tw-inst .tw-soc i{background:none;font-size:20px;text-shadow:none}
  .tw-inst .tw-soc-youtube{background:#C4302B}.tw-inst .tw-soc-facebook{background:#1877F2}.tw-inst .tw-soc-telegram{background:#1F87BD}.tw-inst .tw-soc-whatsapp{background:#1A8D4A}.tw-inst .tw-soc-x-twitter{background:#111}.tw-inst .tw-soc-instagram{background:#C13584}.tw-inst .tw-soc-tiktok{background:#111}.tw-inst .tw-soc-soundcloud{background:#D94A00}
  .tw-inst .tw-tx{display:grid;min-width:0;line-height:1.35}
  .tw-inst .tw-why{font-size:11px;color:var(--gold-l, #F0D27A);font-weight:600}
  .tw-inst .tw-tt{font-size:13.5px;overflow:hidden;text-overflow:ellipsis}
  .tw-inst-tip{position:fixed;z-index:996;left:50%;bottom:calc(78px + var(--player-h,0px) + var(--page-pad,0px) + env(safe-area-inset-bottom,0px));transform:translateX(-50%);width:min(340px,calc(100vw - 24px));padding:14px 16px;border-radius:14px;background:#fff;color:#1F2328;
    box-shadow:0 14px 34px rgba(0,0,0,.25);font:500 14px/1.9 Cairo,sans-serif;text-align:center}
  .tw-inst-tip b{color:var(--burgundy, #7A1F1F)}.tw-inst-tip i{color:var(--green, #1F6B45);font-size:18px;vertical-align:-3px}
  ${window.TAWHED_ONE ? '' : '@media (prefers-color-scheme: dark){.tw-inst-tip{background:#221B1A;color:#EDE6DA}.tw-inst-tip b{color:#E9C96A}}'}
  /* A phone: the window takes the screen's width, so it sits above the round buttons at the bottom left (back to top, search). */
  @media(max-width:600px){.tw-inst{bottom:calc(118px + var(--player-h,0px) + var(--page-pad,0px) + env(safe-area-inset-bottom,0px))}.tw-inst-tip{bottom:calc(178px + var(--player-h,0px) + var(--page-pad,0px) + env(safe-area-inset-bottom,0px))}}
  @media print{.tw-inst,.tw-inst-tip{display:none}}
  @media(prefers-reduced-motion:reduce){.tw-inst,.tw-inst.off,.tw-inst > *,.tw-inst.on > *{transition:opacity .2s!important}.tw-inst{clip-path:none}}`;
  document.head.appendChild(style);

  // A soft two-note chime (no sound file). Browsers allow sound only after the visitor has touched the page.
  let actx = null;
  const wake = () => { try { actx = actx || new (window.AudioContext || window.webkitAudioContext)(); if (actx.state === 'suspended') actx.resume(); } catch (_) {} };
  ['pointerdown', 'keydown'].forEach(t => addEventListener(t, wake, { capture: true, passive: true }));
  function chime() {
    if (!actx || actx.state !== 'running') return;
    const now = actx.currentTime;
    [[880, 0], [1318.5, 0.14]].forEach(([f, d]) => {
      const o = actx.createOscillator(), g = actx.createGain();
      o.type = 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(0, now + d); g.gain.linearRampToValueAtTime(0.05, now + d + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, now + d + 0.9);
      o.connect(g).connect(actx.destination); o.start(now + d); o.stop(now + d + 1);
    });
  }

  let bar = null, kind = '';
  function open(html, k, label) {
    hide(true);
    kind = k;
    bar = document.createElement('div');
    bar.className = 'tw-inst' + (k === 'suggest' ? ' tw-sug' : ''); // not «sg»: another component's hover rule (dark mode) took it over
    bar.setAttribute('role', 'region');
    bar.setAttribute('aria-label', label);
    bar.innerHTML = html;
    document.body.appendChild(bar);
    const b = bar;
    requestAnimationFrame(() => requestAnimationFrame(() => b.classList.add('on')));
    setTimeout(() => { if (b.classList.contains('on')) b.classList.add('done'); }, 1200); // after the opening
    chime();
    return b;
  }
  function hide(now) {
    if (!bar) return;
    const b = bar; bar = null; kind = '';
    if (now) { b.remove(); return; }
    // The clip comes back, whole, for the closing (a clip cannot move from «none»), then folds to the middle.
    b.classList.remove('done'); void b.offsetWidth;
    b.classList.add('off'); b.classList.remove('on');
    setTimeout(() => b.remove(), 750);
  }

  function showInstall() {
    put(L, AT, String(Date.now())); put(S, VISIT, '1'); // counted as shown: the next visit sees it after 15 hours
    const icon = window.TAWHED_APP_ICON || '';
    const b = open(`${icon ? `<img src="${esc(icon)}" alt="">` : ''}<span>ثبّت التطبيق على جهازك</span><button type="button" class="tw-go" aria-label="تثبيت التطبيق" title="تثبيت"><i class="ti ti-download" aria-hidden="true"></i></button><button type="button" class="tw-x" aria-label="إغلاق"><i class="ti ti-x" aria-hidden="true"></i></button>`, 'install', 'تثبيت التطبيق');
    b.querySelector('.tw-go').addEventListener('click', install);
    b.querySelector('.tw-x').addEventListener('click', () => { put(L, AT, String(Date.now())); put(S, VISIT, null); hide(false); });
  }
  async function install() {
    if (deferred) {
      deferred.prompt();
      const choice = await deferred.userChoice.catch(() => null);
      deferred = null;
      if (choice && choice.outcome === 'accepted') { put(L, KEY, '1'); hide(false); }
      return;
    }
    if (iosSafari) tip();
  }
  function tip() {
    if (document.querySelector('.tw-inst-tip')) return;
    const t = document.createElement('div');
    t.className = 'tw-inst-tip';
    t.setAttribute('role', 'dialog');
    t.innerHTML = 'اضغط زر المشاركة <i class="ti ti-share-2"></i> أسفل المتصفح،<br>ثم اختر <b>«إضافة إلى الشاشة الرئيسية»</b>.';
    document.body.appendChild(t);
    setTimeout(() => document.addEventListener('pointerdown', () => t.remove(), { once: true }), 50);
  }

  /* ---------- suggestions ---------- */
  let picks = null;
  async function loadPicks(sk) {
    const key = 'tawhed-picks2-' + (sk || 0);
    const kept = get(S, key);
    if (kept) { try { return JSON.parse(kept); } catch (_) {} }
    if (!window.TAWHED_PICKS) return null;
    try {
      const r = await fetch(window.TAWHED_PICKS + (sk ? (window.TAWHED_PICKS.includes('?') ? '&' : '?') + 'sk=' + sk : ''));
      if (!r.ok) return null;
      const j = await r.json();
      put(S, key, JSON.stringify(j));
      return j;
    } catch (_) { return null; }
  }
  const pic = u => { try { return encodeURI(decodeURI(u)); } catch (_) { return ''; } };
  const fresh = it => it && it.u && path(it.u) !== location.pathname && !seen('p:' + path(it.u));
  const any = list => { const l = (list || []).filter(fresh); return l.length ? l[Math.floor(Math.random() * l.length)] : null; };
  async function choose() {
    const t = taste();
    // 1. The next lesson of the series they were listening to (within 60 days).
    if (t.cont && t.cont.u && Date.now() - (t.cont.at || 0) < 60 * 864e5 && path(t.cont.u) !== location.pathname) {
      return { it: t.cont, why: 'أكمل الاستماع' + (t.cont.st ? ' · ' + t.cont.st : '') };
    }
    // 2. The sheikh they listen to and watch most (twice at least).
    const S2 = window.TawhedSheikhs;
    const top = Object.entries(t.sk || {}).sort((a, b) => b[1] - a[1])[0];
    if (top && top[1] >= 2 && S2) {
      const p = S2.find(top[0]), m = p && p.link && /\/shk\/(\d+)/.exec(p.link);
      if (m) {
        const j = await loadPicks(+m[1]);
        const it = j && any(j.sk);
        if (it) return { it, why: 'حسب اهتمامك' };
      }
    }
    // 3. «اخترنا لك»: popular, newest or random.
    const j = picks || (picks = await loadPicks(0));
    const it = j && any(j.pick);
    return it ? { it, why: 'اخترنا لك' } : null;
  }
  // One of the site's accounts, one time in four, in turn. Kept on the device: n: windows shown, i: the last one's place
  // in the list, off: the addresses already opened from here.
  const SOC = 'tawhed-social', EVERY = 4;
  const soc = () => { try { return JSON.parse(get(L, SOC)) || {}; } catch (_) { return {}; } };
  function showSocial() {
    const s = soc(), all = Array.isArray(window.TAWHED_SOCIAL) ? window.TAWHED_SOCIAL : [], off = Array.isArray(s.off) ? s.off : [];
    if (((+s.n || 0) + 1) % EVERY) return false;
    const last = Number.isInteger(s.i) ? s.i : -1;
    const at = all.map((_, j) => (last + 1 + j) % all.length).find(j => !off.includes(all[j].u));
    if (at === undefined) return false;
    const a = all[at], link = `href="${esc(a.u)}" target="_blank" rel="noopener"`;
    const b = open(`<a class="tw-sg" ${link}><span class="tw-th tw-soc tw-soc-${esc(a.k)}"><i class="fa-brands ${esc(a.i)}" aria-hidden="true"></i></span><span class="tw-tx"><span class="tw-why">${esc(a.w)}</span><span class="tw-tt">${esc(a.t)}</span></span></a><a class="tw-go" ${link} aria-label="${esc(a.t)}" title="فتح"><i class="ti ti-external-link" aria-hidden="true"></i></a><button type="button" class="tw-x" aria-label="إغلاق"><i class="ti ti-x" aria-hidden="true"></i></button>`, 'suggest', a.w);
    put(L, SOC, JSON.stringify(Object.assign(s, { n: (+s.n || 0) + 1, i: at })));
    b.querySelectorAll('a').forEach(x => x.addEventListener('click', () => { const t = soc(); t.off = (Array.isArray(t.off) ? t.off : []).concat(a.u).slice(-30); put(L, SOC, JSON.stringify(t)); setTimeout(() => hide(false), 50); }));
    b.querySelector('.tw-x').addEventListener('click', () => hide(false));
    return true;
  }
  async function showSuggestion() {
    if (showSocial()) return;
    const c = await choose();
    if (!c || bar || playing()) return;
    const n = soc(); n.n = (+n.n || 0) + 1; put(L, SOC, JSON.stringify(n));
    const it = c.it, audio = it.k !== 'v';
    const icon = audio ? 'ti-headphones' : 'ti-player-play';
    // Audio with its file: the whole suggestion plays it here, in the site's player, without leaving the page (owner).
    // Video: its page, which starts playing at once (?play=1). Anything else: its page.
    const here = audio && it.src && window.TawhedAudio;
    const href = it.k === 'v' ? it.u + (it.u.includes('?') ? '&' : '?') + 'play=1' : it.u;
    const b = open(`<${here ? 'button type="button"' : `a href="${esc(href)}"`} class="tw-sg${here ? ' tw-play' : ''}"><span class="tw-th" style="${it.img ? `background-image:url('${esc(pic(it.img))}')` : ''}"><i class="ti ${icon}" aria-hidden="true"></i></span><span class="tw-tx"><span class="tw-why">${esc(c.why)}</span><span class="tw-tt">${esc(it.t)}</span></span></${here ? 'button' : 'a'}>${here ? `<button type="button" class="tw-go tw-play" aria-label="استماع: ${esc(it.t)}" title="استماع"><i class="ti ti-player-play-filled" aria-hidden="true"></i></button>` : `<a class="tw-go" href="${esc(href)}" aria-label="${audio ? 'استماع' : 'مشاهدة'}: ${esc(it.t)}" title="${audio ? 'استماع' : 'مشاهدة'}"><i class="ti ti-player-play-filled" aria-hidden="true"></i></a>`}<button type="button" class="tw-x" aria-label="إغلاق"><i class="ti ti-x" aria-hidden="true"></i></button>`, 'suggest', 'مقترح لك');
    b.querySelectorAll('a').forEach(a => a.addEventListener('click', () => { if (t2) clearTimeout(t2); setTimeout(() => hide(false), 50); }));
    b.querySelector('.tw-x').addEventListener('click', () => hide(false));
    // ▶ on audio: played at once in the site's player (owner: pressing it should play, not only open a page).
    b.querySelectorAll('.tw-play').forEach(pb => pb.addEventListener('click', () => { window.TawhedAudio.play({ id: it.id || 'sg-' + path(it.u), src: it.src, title: it.t, sheikh: it.w, nodl: it.nd }); hide(false); }));
  }

  /* ---------- 3 seconds after the site is opened ---------- */
  // Something playing: the site's audio player, or a video on the page (Plyr marks it .plyr--playing; a plain <video>).
  const playing = () => {
    const A = window.TawhedAudio;
    try { if (A && A.state().playing) return true; } catch (_) {}
    return !!document.querySelector('.plyr--playing') || [...document.querySelectorAll('video')].some(v => !v.paused && !v.ended);
  };
  // A window open when something starts playing closes (checked every second while it is open).
  setInterval(() => { if (bar && kind === 'suggest' && playing()) hide(false); }, 1000);
  let t2 = 0;
  // opened: the page the site was opened on (a full load); a page reached inside the site (nav.js) shows nothing new.
  function onPage(opened) {
    watchAudio();
    notePage();
    clearTimeout(t2);
    if (kind === 'suggest') hide(false); // a suggestion belongs to the page it was shown on
    if (!opened) return;
    t2 = setTimeout(() => {
      if (playing()) return; // never over something the visitor is listening to
      if (kind === 'install') return; // already there for this visit
      if (canInstall()) showInstall(); else if (NUM.sug_on !== 0 && !document.body.classList.contains('no-suggest')) showSuggestion();
    }, ((window.TAWHED_NUM || {}).bar_delay || 3) * 1000);
  }
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; });
  addEventListener('appinstalled', () => { put(L, KEY, '1'); if (kind === 'install') hide(false); });
  addEventListener('tawhed:enter', () => onPage(false));
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => onPage(true)); else onPage(true);
})();
