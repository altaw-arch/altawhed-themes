// Site-wide audio player: a bar at the bottom of the screen that keeps playing while the
// visitor browses, until they stop it, play a video or open a book.
// Pages call TawhedAudio.play({ id, src, title, sheikh }) / .pause() / .state() / .onChange(fn).
// Inside the site shell (site.html) every page uses the shell's single player.
// «تسجيلات السورة» (owner, 12 Dec 2026): a surah a reciter recorded more than once in one narration. Shared by the
// recitations page's player and the bottom player: the same order, the same names, the same floating list.
(() => {
  if (window.TawhedRecs) return;
  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const surahsOf = x => (x.surahs && x.surahs.length) ? x.surahs : (x.surah ? [x.surah] : []);
  const first = x => surahsOf(x)[0] || 999;
  const noRw = t => String(t || '').replace(/\s*برواي[ةه]\s+[^\[\](){}|«»\-–—،,.:]+/u, ' ').replace(/\s+/g, ' ').trim();
  // A part: «[ 1 – 59 ]», «[ 35 : 49 ]», «[من 22 إلى آخرها]».
  const partOf = x => { const m = /\[([^\]]+)\]/.exec(x.t || ''); if (!m) return null; const ns = (m[1].match(/\d+/g) || []).map(Number); return { txt: m[1].replace(/\s+/g, ' ').trim(), a: ns[0] || 0, b: ns.length > 1 ? ns[1] : 999 }; };
  // A whole recording named after its surah alone («سورة البقرة»), not «من سورة الأعلى إلى سورة المسد».
  const plain = x => !partOf(x) && surahsOf(x).length < 2 && /^سور[ةه]\s/.test(noRw(x.t)) && !/\s(?:إلى|الى|من)\s/.test(noRw(x.t));
  const idNum = x => parseInt(String(x.id).replace(/\D/g, ''), 10) || 0;
  const newer = (a, b) => String(b.date || '').localeCompare(String(a.date || '')) || idNum(b) - idNum(a);
  // Whole ones first (named after the surah alone first, then the newest), then the parts by their verses. Each is a
  // recording of its own, not part of a Mushaf: all are shown, overlapping parts too.
  const order = (a, b) => { const x = partOf(a), y = partOf(b); return (!!x - !!y) || (x && y ? x.a - y.a || x.b - y.b : 0) || surahsOf(a).length - surahsOf(b).length || plain(b) - plain(a) || newer(a, b); };
  // The recordings of x's surah by the same reciter (same(a, b) compares two names) in the same narration, in that order.
  const of = (all, x, same) => !x || !surahsOf(x).length || x.kind === 'dua' ? [] : (all || []).filter(y => y.kind !== 'dua' && (same ? same(y.reciter, x.reciter) : y.reciter === x.reciter) && (y.riwaya || '') === (x.riwaya || '') && surahsOf(y).includes(first(x))).sort(order);
  // «سورة البقرة», for the list's heading.
  const surahName = list => { const x = list.find(plain) || list[0]; return x ? noRw(x.t).replace(/\s*\[[^\]]*\]\s*/g, ' ').replace(/\s+/g, ' ').trim() : ''; };
  // A recording's name in the list: «السورة كاملة», «الآيات 87 إلى 105» («إلى», not a dash: a dash between numbers reads
  // either way in Arabic text), else its title without its narration («من سورة الأعلى إلى سورة المسد»).
  function name(x, list) {
    // Recordings from more than one «ختمة» (the bottom player lists them all): each says its own.
    const kh = new Set((list || []).map(y => y.kh || '')).size > 1 ? ' · ' + (x.kh || 'التسجيلات العامة') : '';
    const p = partOf(x);
    if (p && surahsOf(x).length < 2) return 'الآيات ' + (p.b !== 999 && /^\D*\d+\D+\d+\D*$/.test(p.txt) ? p.a + ' إلى ' + p.b : p.txt) + kh;
    if (!plain(x)) return noRw(x.t) + kh;
    const same = (list || []).filter(y => plain(y) && (y.kh || '') === (x.kh || ''));
    return (same.length > 1 ? 'السورة كاملة (' + (same.indexOf(x) + 1) + ')' : 'السورة كاملة') + kh;
  }

  // The floating list: one at a time, in the document of the button that opens it, under it (above it when there is no
  // room below, as for the bottom player). Closed by a choice, a click elsewhere, Esc, scrolling or resizing the window.
  const CSS = `.tw-rm{position:fixed;z-index:200;min-width:230px;max-width:min(340px,calc(100vw - 16px));max-height:min(330px,calc(100vh - 100px));overflow:auto;overscroll-behavior:contain;box-sizing:border-box;
    background:var(--surface,#fff);color:#1F2328;border:.5px solid rgba(0,0,0,.12);border-radius:14px;box-shadow:0 14px 34px rgba(0,0,0,.22);padding:6px;font-family:var(--font-body);direction:rtl;text-align:right;
    opacity:0;transform:translateY(6px);transition:opacity .15s ease-out,transform .18s ease-out}
  .tw-rm.up{transform:translateY(-6px)}
  .tw-rm.open{opacity:1;transform:none}
  .tw-rm h3{margin:4px 8px 6px;font:600 calc(12.5px*var(--fz,1))/1.5 var(--font-body);color:#6B6B6B}
  .tw-rm button{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;width:100%;padding:8px 10px;border-radius:9px;font:500 calc(13.5px*var(--fz,1))/1.5 var(--font-body);color:#1F2328;cursor:pointer}
  .tw-rm button:hover,.tw-rm button:focus-visible{background:var(--sand,#F4EEE0)}
  .tw-rm button > i{color:var(--green,#1F6B45);visibility:hidden;flex:none}
  .tw-rm button.on{font-weight:700;color:var(--green,#1F6B45)}
  .tw-rm button.on > i{visibility:visible}
  .tw-rm .d{margin-inline-start:auto;color:#6B6B6B;font-size:calc(12px*var(--fz,1));font-weight:400;direction:ltr;flex:none}
  @media (prefers-reduced-motion: reduce){.tw-rm,.tw-rm.up{transition:opacity .12s;transform:none}}`;
  let box = null, owner = null, onClose = null;
  function shut() {
    if (!box) return;
    const b = box, f = onClose; box = owner = onClose = null;
    b.classList.remove('open'); setTimeout(() => b.remove(), 180);
    if (f) f();
  }
  const isOpen = anchor => !!box && owner === anchor;
  function watch(doc) {
    if (doc.__twRm) return; doc.__twRm = true;
    const win = doc.defaultView;
    doc.addEventListener('pointerdown', e => { if (box && !box.contains(e.target) && !(owner && owner.contains(e.target))) shut(); }, true);
    doc.addEventListener('keydown', e => { if (e.key === 'Escape' && box) { const o = owner; shut(); if (o) o.focus(); } });
    win.addEventListener('scroll', e => { if (box && !(e.target && e.target.nodeType === 1 && box.contains(e.target))) shut(); }, true);
    win.addEventListener('resize', shut);
  }
  // rows: [{ html, dur, on }]; pick(row) when one is chosen; closed() when the list closes. opts.above: an element the list
  // goes above as a whole (the bottom player: on a phone its button is in its upper row, and the list covered the player).
  function menu(anchor, head, rows, pick, closed, opts = {}) {
    shut();
    const doc = anchor.ownerDocument, win = doc.defaultView;
    if (!doc.getElementById('tw-rm-css')) { const s = doc.createElement('style'); s.id = 'tw-rm-css'; s.textContent = CSS; doc.head.appendChild(s); }
    watch(doc);
    const b = doc.createElement('div');
    b.className = 'tw-rm'; b.setAttribute('role', 'menu'); b.setAttribute('aria-label', head);
    b.innerHTML = '<h3>' + esc(head) + '</h3>' + rows.map((r, k) => `<button type="button" role="menuitemradio" aria-checked="${r.on ? 'true' : 'false'}" data-k="${k}"${r.on ? ' class="on"' : ''}><i class="ti ti-check" aria-hidden="true"></i><span>${r.html}</span><span class="d">${esc(r.dur || '')}</span></button>`).join('');
    doc.body.appendChild(b);
    const a = anchor.getBoundingClientRect(), w = b.offsetWidth, h = b.offsetHeight, vw = doc.documentElement.clientWidth, vh = win.innerHeight;
    const edge = opts.above ? opts.above.getBoundingClientRect().top : 0;
    const down = !edge && (vh - a.bottom - 8 >= h || a.top - 8 < h);
    b.style.top = Math.max(8, down ? Math.min(a.bottom + 6, vh - h - 8) : (edge || a.top) - h - 6) + 'px';
    b.style.left = Math.min(Math.max(8, a.right - w), vw - w - 8) + 'px';
    if (!down) b.classList.add('up');
    box = b; owner = anchor; onClose = closed || null;
    b.addEventListener('click', e => { const x = e.target.closest('button[data-k]'); if (!x) return; const r = rows[+x.dataset.k]; shut(); pick(r); });
    const cur = b.querySelector('button.on');
    if (cur) cur.scrollIntoView({ block: 'nearest' });
    win.requestAnimationFrame(() => { if (box === b) b.classList.add('open'); });
  }
  window.TawhedRecs = { surahsOf, partOf, plain, order, of, name, surahName, menu, shut, isOpen, esc };
  watch(document); // while the file loads: listeners added later belong to one page, and nav.js takes them away with it
})();
(() => {
  try {
    if (window.top !== window && window.top.TawhedAudio) { window.TawhedAudio = window.top.TawhedAudio; return; }
  } catch (_) {}
  if (window.TawhedAudio) return;

  const inShell = document.body.hasAttribute('data-shell');
  const style = document.createElement('style');
  style.textContent = `
  /* Translucent black that floats over the page, with the page blurred behind it. */
  .tap{font-family:var(--font-body);color:#fff;background:rgba(var(--night-rgb, 14,10,10),.82);-webkit-backdrop-filter:blur(14px) saturate(1.2);backdrop-filter:blur(14px) saturate(1.2);
    border-top:2px solid var(--gold, #C9A24A);display:none;align-items:center;gap:14px;padding:8px 16px;box-shadow:0 -6px 20px rgba(0,0,0,.18);
    position:fixed;right:0;left:0;bottom:0;z-index:80}
  .tap.show{display:flex}
  /* Anything the player hides stays hidden: «.tap button{display:inline-flex}» outweighed the hidden attribute, so the
     playlist button showed for a single lecture too (owner saw it); it is meant only for a series lesson or a recitation. */
  .tap [hidden]{display:none!important}
  .tap .tap-av{width:44px;height:44px;border-radius:50%;flex:none;background:var(--deep, #3B0F0F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:calc(13px*var(--fz,1));border:1.5px solid var(--gold, #C9A24A)}
  /* The title takes the room it needs where the screen allows (up to 40% of the bar), and is cut with «…» only when
     it does not fit (owner, 12 Dec 2026: before, it was cut at 260px however wide the screen); the controls keep 200px. */
  .tap .tap-info{min-width:0;flex:0 1 auto;max-width:40%}
  @media(min-width:701px){.tap.show .tap-mid{min-width:200px}}
  .tap .tap-t{font-size:calc(14px*var(--fz,1));font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tap .tap-s{font-size:calc(12px*var(--fz,1));white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tap .sk-t,.tap .sk-r{color:rgba(255,255,255,.8)!important}.tap .sk-n{color:var(--gold-l, #E9C96A)!important}
  .tap .tap-mid{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;min-width:0}
  .tap .tap-ctl{display:flex;align-items:center;gap:10px}
  .tap button{border:0;background:none;color:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-family:inherit;padding:0}
  .tap .tap-sk{width:34px;height:34px;border-radius:50%;font-size:calc(19px*var(--fz,1));opacity:.9}
  .tap .tap-sk:hover{background:rgba(255,255,255,.12)}
  .tap .tap-pp{width:42px;height:42px;border-radius:50%;background:var(--gold, #C9A24A);color:#fff;font-size:calc(20px*var(--fz,1))}
  .tap .tap-bar{display:flex;align-items:center;gap:8px;width:100%;max-width:560px;font-size:calc(11px*var(--fz,1));color:rgba(255,255,255,.8)}
  .tap input[type=range]{flex:1;height:4px;accent-color:var(--gold, #C9A24A);cursor:pointer}
  .tap .tap-end{display:flex;align-items:center;gap:6px}
  .tap .tap-sp{font-size:calc(12px*var(--fz,1));font-weight:700;min-width:40px;height:30px;border-radius:8px;background:rgba(255,255,255,.12)}
  .tap .tap-ic{width:34px;height:34px;border-radius:50%;font-size:calc(18px*var(--fz,1))}
  .tap .tap-ic:hover{background:rgba(255,255,255,.12)}
  /* «تسجيلات السورة»: shown only for a surah recorded more than once; the number of its recordings beside the icon. */
  .tap .tap-rc{width:auto;min-width:34px;padding:0 8px;border-radius:17px;gap:3px;font-size:calc(16px*var(--fz,1))}
  .tap .tap-rc span{font-size:calc(11px*var(--fz,1));font-weight:700;font-family:var(--font-body)}
  .tap .tap-rc.on{background:rgba(201,162,74,.25);color:var(--gold-l,#E9C96A)}
  .tap a.tap-ic{color:#fff;display:inline-flex;align-items:center;justify-content:center;text-decoration:none}
  /* Phones: row 1 = photo, title and sheikh, speed, fold, close. Row 2 = back, play, forward and the progress bar. */
  @media(max-width:700px){
    .tap.show{display:grid}
    .tap{grid-template-columns:auto minmax(0,1fr) auto;grid-template-areas:"av info end" "mid mid mid";gap:4px 10px;padding:6px 10px 6px}
    .tap .tap-av{grid-area:av;width:36px;height:36px;font-size:calc(11px*var(--fz,1))}
    .tap .tap-info{grid-area:info;align-self:center;max-width:none}
    .tap .tap-t{font-size:calc(13px*var(--fz,1));line-height:1.4}
    .tap .tap-s{font-size:calc(11.5px*var(--fz,1));line-height:1.4}
    .tap .tap-end{grid-area:end;gap:2px}
    .tap .tap-sp{min-width:34px;height:28px;font-size:calc(11px*var(--fz,1))}
    .tap .tap-ic{width:30px;height:30px;font-size:calc(16px*var(--fz,1))}
    .tap .tap-mid{grid-area:mid;flex-direction:row;gap:8px}
    .tap .tap-ctl{gap:2px}
    .tap .tap-pp{width:32px;height:32px;font-size:calc(16px*var(--fz,1))}
    .tap .tap-sk{width:28px;height:28px;font-size:calc(16px*var(--fz,1))}
    .tap .tap-bar{font-size:calc(10.5px*var(--fz,1));gap:6px}
    .tap a.tap-dl{display:none}
  }
  /* Collapsed: one slim row with photo, title, play/pause and the arrow; a thin progress line on top. */
  .tap .tap-line{display:none;position:absolute;top:-2px;right:0;left:0;height:2px;background:rgba(255,255,255,.18)}
  .tap .tap-line i{display:block;height:100%;width:0;background:var(--gold-l, #E9C96A)}
  .tap.min .tap-line{display:block}
  .tap.min{padding-top:6px;padding-bottom:6px}
  .tap.min .tap-sk,.tap.min .tap-bar,.tap.min .tap-sp,.tap.min a.tap-dl{display:none}
  .tap.min .tap-av{width:34px;height:34px}
  .tap.min .tap-pp{width:34px;height:34px;font-size:calc(16px*var(--fz,1))}
  .tap.min .tap-mid{flex:none}
  @media(max-width:700px){
    .tap.min{grid-template-columns:auto minmax(0,1fr) auto auto;grid-template-areas:"av info mid end"}
  }
  /* The reciter's playlist: his recitations in the order of the Mushaf, above the bar. */
  .tap .tap-pl.on{background:rgba(var(--gold-rgb, 201,162,74),.25);color:var(--gold-l, #E9C96A)}
  .tap-plb{position:absolute;bottom:calc(100% + 8px);inset-inline-end:12px;width:min(380px,calc(100vw - 24px));max-height:min(62vh,480px);display:flex;flex-direction:column;
    background:rgba(var(--night-rgb, 14,10,10),.95);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:1px solid rgba(var(--gold-rgb, 201,162,74),.45);border-radius:16px;box-shadow:0 12px 30px rgba(0,0,0,.35);overflow:hidden}
  .tap-plb[hidden]{display:none}
  .tap-plb .h{display:flex;align-items:center;gap:10px;padding:12px 14px;border-bottom:1px solid rgba(255,255,255,.1)}
  .tap-plb .h b{flex:1;min-width:0;font-size:calc(14px*var(--fz,1));white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tap-plb .h small{font-size:calc(11.5px*var(--fz,1));color:rgba(255,255,255,.7);flex:none}
  .tap-plb .h button{width:30px;height:30px;border-radius:50%;font-size:calc(16px*var(--fz,1));flex:none}.tap-plb .h button:hover{background:rgba(255,255,255,.12)}
  .tap-plb ol{list-style:none;margin:0;padding:6px;overflow-y:auto;overscroll-behavior:contain}
  .tap-plb li button{width:100%;display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;text-align:start;font-size:calc(13.5px*var(--fz,1));line-height:1.5;min-height:42px}
  .tap-plb li button:hover{background:rgba(255,255,255,.08)}
  .tap-plb li.now button{background:rgba(var(--gold-rgb, 201,162,74),.18);color:var(--gold-l, #E9C96A)}
  .tap-plb .n{flex:none;min-width:32px;height:24px;padding:0 6px;border-radius:12px;background:rgba(255,255,255,.1);font-size:calc(11.5px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center}
  .tap-plb li.now .n{background:var(--gold, #C9A24A);color:#1C1C1C}
  .tap-plb .t{min-width:0;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .tap-plb .rw{flex:none;font-size:calc(11px*var(--fz,1));color:rgba(255,255,255,.65)}
  .tap-plb .d{flex:none;font-size:calc(11px*var(--fz,1));color:rgba(255,255,255,.65)}
  .tap-plb .msg{padding:18px 14px;font-size:calc(13px*var(--fz,1));color:rgba(255,255,255,.75);text-align:center}
  /* The sheikh's name opens his page (owner's request). */
  .tap .tap-s a{color:inherit;text-decoration:none}
  .tap .tap-s a:hover .sk-n,.tap .tap-s a:focus-visible .sk-n{text-decoration:underline;text-underline-offset:3px}
  .tap .tap-s a:focus-visible{outline:2px solid var(--gold, #C9A24A);outline-offset:2px;border-radius:4px}
  /* Volume (owner's request): the icon opens a column above it with a vertical slider, the level and a mute button. */
  .tap .tap-volw{position:relative;display:inline-flex}
  .tap .tap-volw[hidden]{display:none}
  .tap .tap-vol.on{background:rgba(var(--gold-rgb, 201,162,74),.25);color:var(--gold-l, #E9C96A)}
  .tap-volb{position:absolute;bottom:calc(100% + 12px);left:50%;transform:translateX(-50%);width:52px;padding:12px 0 8px;display:flex;flex-direction:column;align-items:center;gap:8px;
    background:rgba(var(--night-rgb, 14,10,10),.95);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:1px solid rgba(var(--gold-rgb, 201,162,74),.45);border-radius:26px;box-shadow:0 12px 30px rgba(0,0,0,.35);z-index:2;
    transform-origin:50% calc(100% + 12px);
    /* Closed (and while closing): small, low, see-through; it shrinks back into the button, quickly. */
    opacity:0;transform:translateX(-50%) translateY(10px) scale(.55,.25);transition:transform .18s cubic-bezier(.4,0,1,1),opacity .14s ease-in}
  /* Open: grows up out of the button with a light spring (owner's request: a nicer opening). */
  .tap-volb.open{opacity:1;transform:translateX(-50%);transition:transform .34s cubic-bezier(.2,.95,.3,1.25),opacity .18s ease-out}
  /* The pointer under the column, toward the button. */
  /* Its contents come in one after another, from the top. */
  .tap-volb > *{opacity:0;transform:translateY(6px);transition:opacity .12s,transform .12s}
  .tap-volb.open > *{opacity:1;transform:none;transition:opacity .22s ease-out,transform .28s cubic-bezier(.2,.9,.3,1.2)}
  .tap-volb.open > :nth-child(1){transition-delay:.08s}.tap-volb.open > :nth-child(2){transition-delay:.13s}.tap-volb.open > :nth-child(3){transition-delay:.18s}
  .tap .tap-vol i{transition:transform .2s}.tap .tap-vol.on i{transform:scale(1.12)}
  .tap-volb[hidden]{display:none}
  .tap-volb input[type=range]{writing-mode:vertical-lr;direction:rtl;width:22px;height:120px;flex:none;margin:0;accent-color:var(--gold, #C9A24A);cursor:pointer}
  .tap-volb .tap-volp{font-size:calc(11px*var(--fz,1));color:rgba(255,255,255,.8);direction:ltr;min-height:15px}
  .tap-volb button{width:34px;height:34px;border-radius:50%;font-size:calc(17px*var(--fz,1))}.tap-volb button:hover{background:rgba(255,255,255,.12)}
  /* Muted: the button shows the state (the muted speaker, lit), as the player's own button does (owner, 12 Dec 2026). */
  .tap-volb button.off{background:rgba(var(--gold-rgb, 201,162,74),.25);color:var(--gold-l, #E9C96A)}
  @media (hover: hover) and (pointer: fine){.tap-volb [data-a="mute"]{display:none}}
  @media(prefers-reduced-motion:reduce){.tap-volb,.tap-volb.open,.tap-volb > *,.tap-volb.open > *{transition:opacity .12s!important;transform:translateX(-50%)!important}.tap-volb > *,.tap-volb.open > *{transform:none!important}}`;
  document.head.appendChild(style);

  const bar = document.createElement('div');
  bar.className = 'tap';
  bar.setAttribute('role', 'region');
  bar.setAttribute('aria-label', 'مشغّل الصوتيات');
  bar.innerHTML = `
    <div class="tap-line" aria-hidden="true"><i></i></div>
    <span class="tap-av"></span>
    <div class="tap-info"><div class="tap-t"></div><div class="tap-s"></div></div>
    <div class="tap-mid">
      <div class="tap-ctl">
        <button class="tap-sk" data-a="back" aria-label="رجوع 15 ثانية"><i class="ti ti-rewind-backward-15"></i></button>
        <button class="tap-pp" data-a="toggle" aria-label="تشغيل"><i class="ti ti-player-play"></i></button>
        <button class="tap-sk" data-a="fwd" aria-label="تقديم 15 ثانية"><i class="ti ti-rewind-forward-15"></i></button>
      </div>
      <div class="tap-bar" dir="ltr"><span class="tap-cur">0:00</span><input type="range" min="0" max="1000" value="0" aria-label="موضع التشغيل"><span class="tap-dur">0:00</span></div>
    </div>
    <div class="tap-end">
      <button class="tap-ic tap-rc" data-a="recs" aria-label="تسجيلات السورة" title="تسجيلات السورة" aria-haspopup="menu" aria-expanded="false" hidden><i class="ti ti-stack-2"></i><span class="tap-rcn"></span></button>
      <button class="tap-ic tap-pl" data-a="list" aria-label="قائمة التشغيل" title="قائمة التشغيل" aria-expanded="false" hidden><i class="ti ti-playlist"></i></button>
      <span class="tap-volw"><button class="tap-ic tap-vol" data-a="vol" aria-label="مستوى الصوت" title="مستوى الصوت" aria-expanded="false" aria-controls="tapVolBox"><i class="ti ti-volume"></i></button>
        <span class="tap-volb" id="tapVolBox" role="dialog" aria-label="مستوى الصوت" hidden><input type="range" min="0" max="100" step="1" value="100" aria-label="مستوى الصوت" aria-orientation="vertical"><span class="tap-volp">100%</span><button data-a="mute" aria-label="كتم الصوت" aria-pressed="false" title="كتم الصوت"><i class="ti ti-volume"></i></button></span></span>
      <button class="tap-sp" data-a="speed" dir="ltr" aria-label="سرعة التشغيل">1×</button>
      <a class="tap-ic tap-dl" download aria-label="تحميل"><i class="ti ti-download"></i></a>

      <button class="tap-ic" data-a="close" aria-label="إغلاق المشغّل"><i class="ti ti-x"></i></button>
    </div>
    <div class="tap-plb" role="dialog" aria-label="قائمة التشغيل" hidden>
      <div class="h"><b></b><small></small><button data-a="list-x" aria-label="إغلاق القائمة"><i class="ti ti-x"></i></button></div>
      <ol></ol>
    </div>`;
  document.body.appendChild(bar);

  // The player is always shown in full (its fold arrow was removed: the owner found no use for it).
  try { localStorage.removeItem('tawhed-player-min'); } catch (_) {}

  // The bar floats over the page, so the page gets room at the bottom equal to the bar's height
  // (--player-h, also used by bottom-fixed parts of a page such as the book page's mobile buttons).
  function pageDocs() {
    if (!inShell) return [document];
    const f = document.getElementById('page');
    try { return f && f.contentDocument ? [f.contentDocument] : []; } catch (_) { return []; }
  }
  function reserveSpace() {
    const h = bar.classList.contains('show') ? bar.offsetHeight : 0;
    pageDocs().forEach(d => {
      d.documentElement.style.setProperty('--player-h', h + 'px');
      if (d.body) d.body.style.paddingBottom = h ? `calc(${h}px + var(--page-pad, 0px))` : '';
    });
  }
  new ResizeObserver(reserveSpace).observe(bar);
  if (inShell) document.getElementById('page')?.addEventListener('load', reserveSpace);

  const $ = s => bar.querySelector(s);
  const audio = new Audio();
  audio.preload = 'metadata';
  const SPEEDS = [1, 1.25, 1.5, 1.75, 2, 0.75];
  let track = null, si = 0, seeking = false, lastSave = 0, justEnded = false;
  const subs = new Set(), timeSubs = new Set();
  const tick = () => { const x = time(); timeSubs.forEach(fn => { try { fn(x); } catch (_) { timeSubs.delete(fn); } }); };
  function time() { return { cur: audio.currentTime || 0, dur: audio.duration || 0, rate: SPEEDS[si] }; }
  const fmt = s => { s = Math.floor(s || 0); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return h ? `${h}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; };
  const posKey = id => 'tawhed-audio-pos-' + id;

  function notify() {
    const st = state();
    subs.forEach(fn => { try { fn(st); } catch (_) { subs.delete(fn); } });  // a page that was left drops out
  }
  // `ended` lets a series page move on to the next lesson automatically. It is true only in the notification sent
  // by the 'ended' handler: audio.ended is already true during the 'pause' event that comes first, and a page that
  // moved on then made the 'ended' handler act on the new track (wrong saved position cleared, a lesson skipped).
  function state() { return { track, playing: !audio.paused && !!track, ended: !!track && justEnded }; }

  function show() {
    bar.classList.add('show');
    reserveSpace();
  }

  function play(t, opt) {
    // Another item is another track even with the same file (two recitations that share one recording).
    if (t && (!track || track.src !== t.src || (t.id && track.id !== t.id))) {
      track = t;
      audio.src = t.src;
      $('.tap-t').textContent = t.title;
      $('.tap-t').title = t.title; // the whole name on hover, when it is cut
      const S = window.TawhedSheikhs;
      const who = S ? S.displayHTML(t.sheikh) : esc(t.sheikh || ''), page = S && S.find(t.sheikh) && S.find(t.sheikh).link;
      $('.tap-s').innerHTML = page ? `<a href="${esc(page)}" title="صفحة الشيخ">${who}</a>` : who;
      $('.tap-av').hidden = !t.sheikh;
      if (S && t.sheikh) S.render($('.tap-av'), t.sheikh); else $('.tap-av').textContent = '';
      $('.tap-dl').href = t.src;
      $('.tap-dl').hidden = !!t.nodl; // to listen to only
      // The playlist button for recitations only; an open list follows the new track (or closes for other audio).
      $('.tap-pl').hidden = !listKind(t);
      paintRecBtn();
      if (!$('.tap-plb').hidden) listKind(t) ? openList() : closeList();
      let saved = 0; try { saved = parseFloat(localStorage.getItem(posKey(t.id)) || 0); } catch (_) {}
      // Only for this track: after a quick switch to another one, this listener fires for the new file.
      const at = opt && +opt.at > 0 && +opt.at < 1 ? +opt.at : 0;
      audio.addEventListener('loadedmetadata', () => { if (track !== t) return; if (at) audio.currentTime = at * audio.duration; else if (saved > 5 && saved < audio.duration - 5) audio.currentTime = saved; }, { once: true });
      if ('mediaSession' in navigator) {
        const img = S?.find(t.sheikh)?.img;
        navigator.mediaSession.metadata = new MediaMetadata({ title: t.title, artist: S ? S.display(t.sheikh) : t.sheikh, album: window.TAWHED_SITE || '', artwork: img ? [{ src: encodeURI(img), sizes: '300x300' }] : [] });
      }
    }
    if (!track) return;
    show();
    audio.playbackRate = SPEEDS[si];
    return audio.play().catch(() => {});
  }
  const pause = () => audio.pause();
  const toggle = () => (audio.paused ? play() : pause());
  /* ---------- playlists: a reciter's recitations, or a series' lessons ---------- */
  // Ids are fixed across the site (inc/front/data.php): a recitation is «r<number>», a series lesson «s<series>-<n>».
  const isRecit = t => !!t && /^r\d+$/.test(String(t.id));
  const seriesOf = t => { const m = t && /^s(\d+)-\d+$/.exec(String(t.id)); return m ? m[1] : ''; };
  const listKind = t => isRecit(t) ? 'recit' : seriesOf(t) ? 'series' : '';
  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  let plist = [], plHead = '', plCount = '', listMode = false;
  // A small data file, loaded once and only when a list is first opened (the «recit» and «lessons» parts).
  const loaded = {};
  function loadPart(url, global) {
    if (window[global]) return Promise.resolve(window[global]);
    if (!url) return Promise.resolve(null);
    return loaded[global] || (loaded[global] = new Promise(res => {
      const s = document.createElement('script');
      s.src = url; s.async = true;
      s.onload = () => res(window[global] || null);
      s.onerror = () => { delete loaded[global]; res(null); };
      document.head.appendChild(s);
    }));
  }
  const sameWho = (a, b) => { const S = window.TawhedSheikhs, x = S && S.find(a), y = S && S.find(b); return x && y ? x.name === y.name : a === b; };
  // The order of the Mushaf: by the first surah; a recitation of several surahs after the single ones that start
  // with the same surah; supplications (دعاء) last.
  const firstSurah = x => (x.surahs && x.surahs[0]) || x.surah || 999;
  const coll = new Intl.Collator('ar', { numeric: true });
  const orderKey = x => (x.kind === 'dua' ? 2000 : 0) + firstSurah(x) + ((x.surahs || []).length > 1 || x.kind === 'mixed' ? 0.5 : 0);
  const plural = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : n <= 10 ? n + ' ' + few : n + ' ' + many;
  // The list for the track playing: [{ id, t, mp3, dur, who, num, tag }] in order, with its heading.
  async function buildList(t) {
    const S = window.TawhedSheikhs;
    if (isRecit(t)) {
      const all = (await loadPart(window.TAWHED_RECIT_IDX, 'TawhedRecitList')) || ((window.TawhedAudioData || {}).RECITATIONS || []);
      const mine = all.filter(x => sameWho(x.reciter, t.sheikh)).sort((a, b) => orderKey(a) - orderKey(b) || coll.compare(a.t, b.t));
      return { head: 'تلاوات ' + (S ? S.displayHTML(t.sheikh) : esc(t.sheikh)), count: mine.length ? plural(mine.length, ['تلاوة', 'تلاوتان', 'تلاوات', 'تلاوة']) : '', empty: 'لا تلاوات أخرى لهذا القارئ.',
        items: mine.map(x => ({ id: x.id, t: x.t, mp3: x.mp3, dur: x.dur, who: x.reciter, num: x.kind === 'dua' ? '<i class="ti ti-hand-finger"></i>' : firstSurah(x) < 999 ? firstSurah(x) : '–', tag: x.riwaya || '' })) };
    }
    const sid = seriesOf(t);
    // A page that has the whole series already (the series page, a sheikh's page) needs no file.
    const here = ((window.TawhedAudioData || {}).SERIES || []).find(s => String(s.id) === sid && (s.lessons || []).length);
    const ser = here ? { t: here.title, s: here.sheikh, l: here.lessons.filter(l => l.mp3) } : ((await loadPart(window.TAWHED_LESSONS_IDX, 'TawhedLessonLists')) || {})[sid];
    const ls = ser ? ser.l.slice().sort((a, b) => a.n - b.n) : [];
    return { head: 'سلسلة: ' + esc(ser ? ser.t : ''), count: ls.length ? plural(ls.length, ['درس واحد', 'درسان', 'دروس', 'درسًا']) : '', empty: 'لا دروس صوتية أخرى في هذه السلسلة.',
      items: ls.map(l => ({ id: l.id, t: l.t, mp3: l.mp3, dur: l.dur, who: l.sheikh || ser.s, num: l.n, tag: '', nodl: l.nodl })) };
  }
  const trackFrom = x => ({ id: x.id, src: x.mp3, title: x.t, sheikh: x.who, nodl: x.nodl });
  const durTxt = s => s ? fmt(s) : '';
  function paintList(empty) {
    const box = $('.tap-plb');
    $('.tap-plb .h b').innerHTML = plHead;
    $('.tap-plb .h small').textContent = plCount;
    $('.tap-plb ol').innerHTML = plist.length ? plist.map((x, k) => `<li class="${x.id === track.id ? 'now' : ''}"><button data-k="${k}" aria-current="${x.id === track.id}">
        <span class="n">${x.num}</span><span class="t">${esc(x.t)}</span>${x.tag ? `<span class="rw">${esc(x.tag)}</span>` : ''}<span class="d" dir="ltr">${durTxt(x.dur)}</span></button></li>`).join('')
      : `<li class="msg">${empty || ''}</li>`;
    const now = box.querySelector('li.now');
    if (now) now.scrollIntoView({ block: 'nearest' });
  }
  function openList() {
    if (!listKind(track)) return;
    listMode = true; // from now on the next item follows when one ends
    $('.tap-plb').hidden = false; $('.tap-pl').classList.add('on'); $('.tap-pl').setAttribute('aria-expanded', 'true');
    // Same list as before (the next item of it is playing): only the highlight moves.
    if (plist.some(x => x.id === track.id)) { paintList(); return; }
    $('.tap-plb ol').innerHTML = '<li class="msg">جارٍ التحميل…</li>';
    const want = track;
    buildList(track).then(L => {
      if (track !== want) return;
      plist = L.items; plHead = L.head; plCount = L.count;
      if (!$('.tap-plb').hidden) paintList(L.empty);
    });
  }
  function closeList() { $('.tap-plb').hidden = true; $('.tap-pl').classList.remove('on'); $('.tap-pl').setAttribute('aria-expanded', 'false'); }
  // The lock screen's next / previous work without the panel ever opened: the list is built then (same as openList).
  function stepFromLock(d) {
    if (!listKind(track)) return;
    if (plist.some(x => x.id === track.id)) { step(d); return; }
    const want = track;
    buildList(track).then(L => {
      if (track !== want) return;
      plist = L.items; plHead = L.head; plCount = L.count;
      step(d);
    });
  }
  function step(d) {
    const k = plist.findIndex(x => x.id === (track && track.id));
    const x = k >= 0 && plist[k + d];
    if (x) play(trackFrom(x));
    return !!x;
  }
  $('.tap-plb ol').addEventListener('click', e => { const b = e.target.closest('button[data-k]'); if (b) play(trackFrom(plist[+b.dataset.k])); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('.tap-plb').hidden) closeList(); });
  document.addEventListener('pointerdown', e => { if (!$('.tap-plb').hidden && !bar.contains(e.target)) closeList(); });

  // «تسجيلات السورة» in the bottom player, on every page: the recordings of the surah playing, from the whole list of
  // recitations (its small file, loaded once when a recitation plays).
  let recSibs = [];
  async function paintRecBtn() {
    const t = track, b = $('.tap-rc');
    recSibs = []; b.hidden = true; b.classList.remove('on');
    if (window.TawhedRecs && TawhedRecs.isOpen(b)) TawhedRecs.shut();
    if (!isRecit(t) || !window.TawhedRecs) return;
    const all = (await loadPart(window.TAWHED_RECIT_IDX, 'TawhedRecitList')) || ((window.TawhedAudioData || {}).RECITATIONS || []);
    const x = all.find(y => y.id === t.id);
    if (track !== t || !x) return;
    recSibs = TawhedRecs.of(all, x, sameWho);
    b.hidden = recSibs.length < 2;
    $('.tap-rcn').textContent = recSibs.length;
    b.setAttribute('aria-label', 'تسجيلات ' + TawhedRecs.surahName(recSibs) + ': ' + recSibs.length);
  }
  function openRecs() {
    const b = $('.tap-rc');
    if (TawhedRecs.isOpen(b)) { TawhedRecs.shut(); return; }
    if (recSibs.length < 2) return;
    b.classList.add('on'); b.setAttribute('aria-expanded', 'true');
    TawhedRecs.menu(b, 'تسجيلات ' + TawhedRecs.surahName(recSibs),
      recSibs.map(x => ({ x, on: !!track && x.id === track.id, html: esc(TawhedRecs.name(x, recSibs)), dur: x.dur ? fmt(x.dur) : '' })),
      r => { r.x.id === (track && track.id) ? toggle() : play({ id: r.x.id, src: r.x.mp3, title: r.x.t, sheikh: r.x.reciter }); },
      () => { b.classList.remove('on'); b.setAttribute('aria-expanded', 'false'); }, { above: bar });
  }

  function close() {
    audio.pause();
    closeList(); listMode = false;
    bar.classList.remove('show');
    reserveSpace();
    track = null;
    notify();
  }

  audio.addEventListener('play', () => { $('.tap-pp').innerHTML = '<i class="ti ti-player-pause"></i>'; $('.tap-pp').setAttribute('aria-label', 'إيقاف مؤقت'); notify(); });
  audio.addEventListener('pause', () => { $('.tap-pp').innerHTML = '<i class="ti ti-player-play"></i>'; $('.tap-pp').setAttribute('aria-label', 'تشغيل'); notify(); });
  audio.addEventListener('loadedmetadata', () => { $('.tap-dur').textContent = fmt(audio.duration); if (track) tellDur(track, audio.duration); tick(); });
  /* ---------- durations (inc/front/durations.php) ---------- */
  // An item with no duration in the site's data: the player now knows it, so it is sent once from this browser
  // (POST tawhed/v1/duration { id, seconds }); the server saves it when two different visitors agree.
  const DURK = 'tawhed-dur-sent';
  function reportDur(pid, sec) {
    pid = parseInt(pid, 10); sec = Math.round(sec * 10) / 10;
    if (!window.TAWHED_DUR || !(pid > 0) || !isFinite(sec) || sec < 1 || sec > 36000) return;
    let sent = [];
    try { sent = JSON.parse(localStorage.getItem(DURK) || '[]'); } catch (_) {}
    if (!Array.isArray(sent)) sent = [];
    if (sent.includes(pid)) return;
    sent.push(pid);
    try { localStorage.setItem(DURK, JSON.stringify(sent.slice(-300))); } catch (_) {}
    const body = JSON.stringify({ id: pid, seconds: sec });
    try { if (navigator.sendBeacon && navigator.sendBeacon(window.TAWHED_DUR, new Blob([body], { type: 'application/json' }))) return; } catch (_) {}
    fetch(window.TAWHED_DUR, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body, keepalive: true }).catch(() => {});
  }
  // A track's item and its duration in the data loaded on this page (ids as in inc/front/data.php): a recitation
  // «r<id>», a single «a<id>», a consultation «c<id>», a series lesson «s<series>-<n>» (its audio item: «pa»).
  // dur undefined = this page has no data on it: sent anyway (the server refuses an item that has one).
  function durItem(t) {
    const id = String(t.id || ''), AD = window.TawhedAudioData || {}, H = (window.TawhedHome || {}).audio || {};
    const pick = (lists, f) => { for (const l of lists) { const x = Array.isArray(l) && l.find(f); if (x) return x; } return null; };
    let m = /^[rac](\d+)$/.exec(id);
    if (m) {
      const x = pick([AD.RECITATIONS, AD.SINGLES, AD.latest, H.RECITATIONS, H.latest, window.TawhedRecitList], y => y.id === id);
      return { pid: +m[1], dur: x ? +x.dur || 0 : undefined };
    }
    m = /^s(\d+)-\d+$/.exec(id);
    if (m) {
      const ser = (AD.SERIES || []).find(s => String(s.id) === m[1]), LL = (window.TawhedLessonLists || {})[m[1]];
      const x = pick([ser && ser.lessons, AD.latest, H.latest, LL && LL.l], y => y.id === id);
      return x && x.pa ? { pid: x.pa, dur: +x.dur || 0 } : null;
    }
    return null;
  }
  function tellDur(t, sec) {
    try { const it = durItem(t); if (it && !(it.dur > 0)) reportDur(it.pid, sec); } catch (_) {}
  }
  audio.addEventListener('timeupdate', () => {
    const d = audio.duration || 0, t = audio.currentTime;
    if (!seeking && d) $('input').value = Math.round(t / d * 1000);
    $('.tap-cur').textContent = fmt(t);
    $('.tap-line i').style.width = d ? (t / d * 100) + '%' : 0;
    if (track && Math.abs(t - lastSave) > 3) { lastSave = t; try { localStorage.setItem(posKey(track.id), t); } catch (_) {} }
    tick();
  });
  audio.addEventListener('ended', () => {
    // The finished track is kept before notifying: a page may start the next one inside notify().
    const ended = track;
    if (ended) try { localStorage.removeItem(posKey(ended.id)); } catch (_) {}
    justEnded = true;
    try { notify(); } finally { justEnded = false; }
    // In playlist mode the next item of the list follows. A page that moves on by itself (the series page with
    // «تشغيل تلقائي») may already have started the next one in notify(): then nothing more, or a lesson would be skipped.
    if (listMode && track === ended && listKind(track) && plist.length) step(1);
  });

  $('input').addEventListener('input', e => { seeking = true; $('.tap-cur').textContent = fmt(e.target.value / 1000 * (audio.duration || 0)); });
  $('input').addEventListener('change', e => { audio.currentTime = e.target.value / 1000 * (audio.duration || 0); seeking = false; });
  /* ---------- volume ---------- */
  // Kept on this device. Some phones (iPhone, iPad) let only their own buttons set the volume: there the page cannot
  // change it (audio.volume stays 1), so the button is not shown.
  const VKEY = 'tawhed-audio-vol', volBox = $('.tap-volb'), volIn = $('.tap-volb input');
  let lastVol = 1;
  // A computer with a mouse: the column opens on hover and the button itself mutes (owner, 12 Dec 2026).
  const hoverable = matchMedia('(hover: hover) and (pointer: fine)');
  const canVol = (() => { try { const a = new Audio(); a.volume = 0.5; return Math.abs(a.volume - 0.5) < 0.01; } catch (_) { return false; } })();
  if (!canVol) $('.tap-volw').hidden = true;
  function setVol(v, keep = true) {
    v = Math.min(1, Math.max(0, +v || 0));
    audio.volume = v; audio.muted = v === 0;
    if (v > 0) lastVol = v;
    volIn.value = Math.round(v * 100);
    $('.tap-volb .tap-volp').textContent = v === 0 ? 'مكتوم' : Math.round(v * 100) + '%';
    const ic = v === 0 ? 'ti-volume-3' : v < 0.5 ? 'ti-volume-2' : 'ti-volume';
    $('.tap-vol i').className = 'ti ' + ic;
    // The mute button shows the state, like the player's button (before: the action, so a muted player showed a sounding
    // speaker beside a muted one). Pressed: mutes, or gives back the level before.
    const mb = $('.tap-volb [data-a="mute"]');
    mb.querySelector('i').className = 'ti ' + (v === 0 ? 'ti-volume-3' : 'ti-volume');
    mb.classList.toggle('off', v === 0);
    mb.setAttribute('aria-pressed', v === 0 ? 'true' : 'false');
    mb.setAttribute('aria-label', 'كتم الصوت');
    mb.title = v === 0 ? 'الصوت مكتوم: اضغط لإعادته' : 'كتم الصوت';
    if (hoverable.matches) $('.tap-vol').title = v === 0 ? 'الصوت مكتوم: اضغط لإعادته' : 'مستوى الصوت · اضغط للكتم';
    if (keep) try { localStorage.setItem(VKEY, String(v)); } catch (_) {}
  }
  if (canVol) { let saved = NaN; try { saved = parseFloat(localStorage.getItem(VKEY)); } catch (_) {} setVol(isNaN(saved) ? 1 : saved, false); }
  let volOpen = false, volT = 0;
  const openVol = (focus = true) => {
    volOpen = true; clearTimeout(volT);
    volBox.hidden = false; void volBox.offsetWidth; // drawn closed first, so the opening plays
    volBox.classList.add('open');
    $('.tap-vol').classList.add('on'); $('.tap-vol').setAttribute('aria-expanded', 'true');
    if (focus) setTimeout(() => { if (volOpen) volIn.focus({ preventScroll: true }); }, 120);
  };
  const closeVol = () => {
    if (!volOpen) return;
    volOpen = false; volBox.classList.remove('open');
    $('.tap-vol').classList.remove('on'); $('.tap-vol').setAttribute('aria-expanded', 'false');
    volT = setTimeout(() => { if (!volOpen) volBox.hidden = true; }, 200); // after the closing motion
  };
  volIn.addEventListener('input', () => setVol(volIn.value / 100));
  volBox.addEventListener('keydown', e => { if (e.key === 'Escape') { closeVol(); $('.tap-vol').focus(); } });
  document.addEventListener('pointerdown', e => { if (volOpen && !e.target.closest('.tap-volw')) closeVol(); });
  // On a computer, the mouse over the button opens the column and leaving both closes it (owner, 12 Dec 2026). A short
  // wait lets the mouse cross the gap up to the column; a click there keeps it open. Touch screens keep the click only.
  let leaveT = 0;
  $('.tap-volw').addEventListener('pointerenter', e => { if (e.pointerType !== 'mouse' || !hoverable.matches) return; clearTimeout(leaveT); if (!volOpen) openVol(false); });
  $('.tap-volw').addEventListener('pointerleave', e => { if (e.pointerType !== 'mouse' || !hoverable.matches) return; clearTimeout(leaveT); leaveT = setTimeout(closeVol, 300); });
  // The mouse wheel over the button or the column changes the level too.
  $('.tap-volw').addEventListener('wheel', e => { e.preventDefault(); setVol(audio.volume + (e.deltaY < 0 ? 0.05 : -0.05)); }, { passive: false });

  function nextSpeed() { si = (si + 1) % SPEEDS.length; audio.playbackRate = SPEEDS[si]; $('.tap-sp').textContent = SPEEDS[si] + '×'; tick(); return SPEEDS[si]; }
  const skip = s => { if (track && audio.duration) audio.currentTime = Math.min(audio.duration || 0, Math.max(0, audio.currentTime + s)); };
  const seekTo = p => { if (track && audio.duration) audio.currentTime = Math.min(1, Math.max(0, +p || 0)) * audio.duration; };
  bar.addEventListener('click', e => {
    const a = e.target.closest('[data-a]')?.dataset.a;
    if (a === 'vol') {
      // A mouse click on a computer mutes or gives the sound back (the mouse already opened the column); the keyboard and
      // touch screens open and close the column, which has its own mute button there.
      if (e.detail && hoverable.matches) setVol(audio.volume > 0 ? 0 : (lastVol || 1));
      else volOpen ? closeVol() : openVol();
    }
    if (a === 'mute') setVol(audio.volume > 0 ? 0 : (lastVol || 1));
    if (a === 'toggle') toggle();
    if (a === 'back') skip(-15);
    if (a === 'fwd') skip(15); // only once its length is known (before, «تقديم» then went back to 0:00)
    if (a === 'speed') nextSpeed();
    if (a === 'close') close();
    if (a === 'list') $('.tap-plb').hidden ? openList() : closeList();
    if (a === 'recs') openRecs();
    if (a === 'list-x') closeList();
  });
  if ('mediaSession' in navigator) {
    navigator.mediaSession.setActionHandler('play', () => play());
    navigator.mediaSession.setActionHandler('pause', pause);
    navigator.mediaSession.setActionHandler('seekbackward', () => { audio.currentTime -= 15; });
    navigator.mediaSession.setActionHandler('seekforward', () => { audio.currentTime += 15; });
    // The phone's lock screen: next / previous recitation of the playlist.
    try {
      navigator.mediaSession.setActionHandler('nexttrack', () => stepFromLock(1));
      navigator.mediaSession.setActionHandler('previoustrack', () => stepFromLock(-1));
    } catch (_) {}
  }

  window.TawhedAudio = {
    play, pause, toggle, close, state, reportDur,
    itemOf: t => (durItem(t) || {}).pid || 0, // the item a track belongs to (a lesson of a series too): its play is counted for it
    onChange: fn => { subs.add(fn); return () => subs.delete(fn); },
    // For a player inside a page: time and length, moving, the speed.
    time, skip, seekTo, nextSpeed,
    onTime: fn => { timeSubs.add(fn); return () => timeSubs.delete(fn); },
  };
})();
