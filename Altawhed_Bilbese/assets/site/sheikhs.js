// Sheikh photos, taken from the live الدعاة page (https://altawhed.net/?page_id=9349).
// In the WordPress theme this list is the "الداعية" taxonomy with an image field per sheikh.
// Any element with [data-sheikh="name"] gets the sheikh's photo; without a photo it shows initials.
window.TawhedSheikhs = (() => {
  const BASE = 'https://altawhed.net/wp-content/uploads/';
  // [full name, photo path under uploads (null = no real photo), section link]
  const LIST = [
    ['الشيخ محمد صفوت نور الدين (رحمه الله)', '2024/10/artworks-000499790880-l8nlep-t500x500-300x300.jpg', '?cat=49'],
    ['الشيخ صفوت الشوادفي (رحمه الله)', '2024/10/الشوادفي-e1731708318136.jpg', '?cat=218'],
    ['الشيخ زكريا حسيني (رحمه الله)', '2024/10/221827241_319643399729217_5000847503550100273_n-300x300.jpg', '?cat=148'],
    ['الشيخ الدكتور جمال المراكبي', '2024/10/116809854_10163790137595433_9123600953652145105_n-e1731843950924-300x300.jpg', '?cat=51'],
    ['الشيخ محمود مرسي (رحمه الله)', '2024/10/مرسي-e1731708619369-300x300.png', '?cat=232'],
    ['الشيخ أشرف وهيب (رحمه الله)', '2024/10/وهيب-e1731708713724.jpg', '?cat=228'],
    ['الشيخ الدكتور محمد حسانين (رحمه الله)', '2024/10/snapedit_1728468013713-e1731708801932-300x300.png', '?cat=41'],
    ['الشيخ الدكتور صبري عبد المجيد', '2024/10/صبري-عبد-المجيد-e1731708855263-300x300.png', '?cat=61'],
    ['الشيخ الدكتور محمد عبد العزيز', '2024/10/5878-e1731708923461-300x300.png', '?cat=54'],
    ['الشيخ الدكتور أحمد سليمان أيوب', '2024/11/أحمد-سليمان-e1731876400845-300x300.png', '?cat=50'],
    ['الشيخ ثروت الحسني', '2024/10/ثروت1-e1731709109262-300x300.png', '?cat=115'],
    ['الشيخ علي حسين', null, '?cat=227'], // the live page shows a generic placeholder icon
    ['الشيخ محمد سيف (رحمه الله)', '2024/11/125332453_3335801526531247_3328019044864117596_n.jpg', '?cat=204'],
    ['الشيخ صلاح نجيب الدق', '2024/10/888888888777777777-e1731709166384-300x300.png', '?cat=202'],
    ['الشيخ الدكتور خالد فتحي', '2024/10/خالد-فتحي-e1731709278161.png', '?cat=52'],
    ['الشيخ الدكتور سيد عبد العال', '2024/10/عبد-العال-e1731709358412-300x300.jpg', '?cat=116'],
    ['الشيخ يحيى زكريا', '2024/10/87000066-e1731817395573-300x300.png', '?cat=9'],
    ['الشيخ أحمد عبد السلام', '2024/10/أحمد-عبد-السلام-e1731816070616-300x300.png', '?cat=141'],
    ['الشيخ أحمد حفني', '2024/12/حفني-e1735029476678-300x300.jpg', '?cat=119'],
    ['الشيخ الدكتور محمود عبد الحكيم', '2024/10/عبد-الحكيم-e1731847195748-300x300.png', '?cat=213'],
  ];

  // Match names however they are written: "د. خالد فتحي" = "الشيخ الدكتور خالد فتحي".
  const norm = s => s.replace(/\(.*?\)/g, '').replace(/الشيخ|الدكتور|د\./g, '')
    .replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/\s+/g, ' ').trim();
  // In the theme the list comes from the database (window.TawhedSheikhsList: [full name, photo URL, profile URL]);
  // the fixed LIST above is only the prototype's fallback.
  const SOURCE = Array.isArray(window.TawhedSheikhsList) ? window.TawhedSheikhsList : LIST;
  // Every use encodes the photo's address (encodeURI): it is kept here in plain letters, so an address saved already
  // encoded («%D8%A7…», as the database may hold it) is not encoded twice, which broke every photo with an Arabic name.
  const plain = u => { try { return decodeURI(u); } catch (_) { return u; } };
  const abs = (u, base) => !u ? null : plain(/^(https?:)?\/\//.test(u) ? u : base + u);
  const byName = new Map(SOURCE.map(([name, img, link, , misc]) => [norm(name), { name, misc: !!misc, img: abs(img, BASE), link: SOURCE === LIST ? 'https://altawhed.net/' + link : link }]));

  const style = document.createElement('style');
  // The title ("الشيخ/" or "د/") and "(رحمه الله)" are black; the name itself is in the site's burgundy.
  style.textContent = '[data-sheikh].sk-misc{background:#FAF7F0!important;color:transparent}[data-sheikh].sk-misc img{object-fit:contain!important;object-position:center!important;padding:14%;box-sizing:border-box}[data-sheikh]{overflow:hidden}[data-sheikh] img{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:inherit;display:block}[data-sheikh].sk-ph{background-size:cover!important;background-position:center top!important;background-repeat:no-repeat!important}[data-sheikh].sk-misc.sk-ph{background-size:72%!important;background-position:center!important}'
    + '.sk-t,.sk-r{color:#1F2328;font-weight:400}.sk-n{color:var(--burgundy, #7A1F1F)}.sk-r{font-size:.85em}'
    + '[data-sk],.mini[data-sheikh]{cursor:pointer}.sk-n[data-sk]:hover{text-decoration:underline}button [data-sk],button .mini[data-sheikh]{cursor:inherit}button .sk-n[data-sk]:hover{text-decoration:none}.sk-here,.sk-here *,.sk-own [data-sk],.sk-own .mini[data-sheikh]{cursor:inherit!important;text-decoration:none!important}[role=option] [data-sk],[role=option] .mini[data-sheikh]{cursor:inherit}[role=option] .sk-n[data-sk]:hover{text-decoration:none}';
  document.head.appendChild(style);

  const find = name => byName.get(norm(name || ''));
  // Display form used everywhere: "د/ فلان" for doctors, otherwise "الشيخ/ فلان"; keeps "(رحمه الله)".
  function parts(name) {
    const full = find(name)?.name || name || '';
    const isDr = /الدكتور|د\./.test(full);
    return {
      // «منوعات» and the like come without «الشيخ» in their full name: no title then.
      title: isDr ? 'د/' : /الشيخ/.test(full) ? 'الشيخ/' : '',
      core: full.replace(/\(.*?\)/g, '').replace(/الشيخ|الدكتور|د\./g, '').replace(/\s+/g, ' ').trim(),
      rh: /\(رحمه الله\)/.test(full) ? '(رحمه الله)' : '',
    };
  }
  // Plain text, e.g. for titles and share text.
  const display = name => { const p = parts(name); return [p.title ? p.title + ' ' + p.core : p.core, p.rh].filter(Boolean).join(' '); };
  // Coloured version for the page: title and "(رحمه الله)" in black, the name in burgundy.
  // The name is plain text (from the data or a URL), so it is escaped; ordinary names come out unchanged.
  const esc = v => String(v).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const displayHTML = (name, plain) => { const p = parts(name);
    const k = ` data-sk="${esc(name)}"`; // the name opens the sheikh's page (see the click below)
    return (p.title ? `<span class="sk-t"${k}>${esc(p.title)}</span> ` : '') + `<span class="sk-n"${k}>${esc(p.core)}</span>` + (p.rh && !plain ? ` <span class="sk-r"${k}>${p.rh}</span>` : ''); };
  const initials = name => norm(name || '').split(' ').filter(Boolean).slice(0, 2).map(w => w[0]).join(' ');

  // Shows initials at once, then swaps in the photo when it has loaded (keeps initials if it fails).
  function render(el, name) {
    el.dataset.sheikh = name;
    el.textContent = initials(name);
    if (el.classList.contains('sk-ph')) { el.style.removeProperty('background-image'); el.classList.remove('sk-ph'); el.removeAttribute('role'); el.removeAttribute('aria-label'); }
    const s = find(name);
    el.classList.toggle('sk-misc', !!(s && s.misc)); // «منوعات»: the site's logo, whole
    if (!s || !s.img) return;
    // The photo is the circle's own background (owner, 11 Dec 2026: the photo circles' edges were jagged): a picture inside a
    // rounded box is cut twice and its edge steps; a background is cut once, smoothly, with the box.
    const img = new Image(), src = encodeURI(s.img);
    img.onload = () => {
      if (el.dataset.sheikh !== name) return;
      el.textContent = '';
      el.style.setProperty('background-image', 'url("' + src.replace(/["\\]/g, '\\$&') + '")', 'important');
      el.classList.add('sk-ph');
      el.setAttribute('role', 'img'); el.setAttribute('aria-label', s.name);
    };
    img.src = src;
  }
  const hydrate = (root = document) => {
    root.querySelectorAll('[data-sheikh]').forEach(el => render(el, el.dataset.sheikh));
    root.querySelectorAll('[data-sheikh-name]').forEach(el => { el.innerHTML = displayHTML(el.dataset.sheikhName, el.hasAttribute('data-plain')); });
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => hydrate());
  else hydrate();

  // The sheikh's name (or his small photo) opens his page wherever it is shown (owner's request, 10 Dec 2026): on a card,
  // itself a link to the item, the name goes to the sheikh's page instead. Not inside a button (a filter chooses a sheikh
  // there), not in the player (it has its own link), and left alone where it is already a link to his page.
  // Is this his own page (or one of its pages, such as his audio)? Then his name is not a link there (owner's request,
  // 11 Dec 2026): no click, no hand, no underline (.sk-here, set as the pointer comes over it).
  const onOwnPage = s => {
    try {
      const u = new URL(s.link, location.href), path = p => p.replace(/\/+$/, '');
      if (u.origin !== location.origin) return false;
      if (u.search) return [...u.searchParams].every(([k, v]) => new URLSearchParams(location.search).get(k) === v);
      return path(u.pathname) !== '' && (path(location.pathname) + '/').startsWith(path(u.pathname) + '/');
    } catch (_) { return false; }
  };
  document.addEventListener('mouseover', e => {
    const el = e.target.closest && e.target.closest('[data-sk], .mini[data-sheikh]');
    if (el && !el.classList.contains('sk-here')) { const s = find(el.dataset.sk || el.dataset.sheikh); if (s && s.link && onOwnPage(s)) el.classList.add('sk-here'); }
  }, true);
  document.addEventListener('click', e => {
    if (e.defaultPrevented || e.button) return;
    const el = e.target.closest && e.target.closest('[data-sk], .mini[data-sheikh]');
    if (!el || el.closest('button, [role="button"], [role="tab"], [role="option"], [role="listbox"], .tcb, label, select, .tap')) return; // a filter's list chooses the sheikh
    const s = find(el.dataset.sk || el.dataset.sheikh), a = el.closest('a[href]');
    if (!s || !s.link || onOwnPage(s)) return; // on his own page his name is just his name
    const u = new URL(s.link, location.href); if (!/^https?:$/.test(u.protocol)) return;
    const url = u.href;
    if (a && a.href === url) return;
    e.preventDefault(); e.stopPropagation();
    if (e.ctrlKey || e.metaKey || e.shiftKey) open(url, '_blank');
    else if (window.TawhedNav) window.TawhedNav.go(url);
    else location.href = url;
  }, true);

  // `list` is who the الدعاة lists show; a reciter only (4th field) keeps his name and photo everywhere but is not listed.
  return { find, display, displayHTML, render, hydrate, initials, list: SOURCE.filter(x => !x[3] && !x[4]) }; // and «منوعات» (5th field) is no sheikh
})();

/* A duration in seconds as the site writes it: 12:34 or 1:02:05 (used by the audio rows and the video cards). */
window.TawhedDur = s => { s = Math.round(+s || 0); if (!s) return ''; const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return h ? `${h}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; };

/* Honorific symbols as words in copied text (owner's request, 11 Dec 2026): the site's type draws ﷺ ﷻ ﷲ ﷽, but where a
   copied text is pasted (a message, another program) they may show as empty boxes; copied from the site, they are words. */
window.TawhedPlain = (() => {
  const WORDS = { '\uFDFA': 'صلى الله عليه وسلم', '\uFDFB': 'جل جلاله', '\uFDF2': 'الله', '\uFDFD': 'بسم الله الرحمن الرحيم' };
  const RX = /[\uFDFA\uFDFB\uFDF2\uFDFD]/g;
  const plain = s => String(s == null ? '' : s).replace(RX, c => WORDS[c]);
  document.addEventListener('copy', e => {
    const sel = getSelection();
    if (!sel || sel.isCollapsed || !e.clipboardData) return;
    const text = sel.toString();
    RX.lastIndex = 0;
    if (!RX.test(text)) return;
    if (e.target && e.target.closest && e.target.closest('input,textarea,[contenteditable="true"]')) return; // the editors keep them
    const box = document.createElement('div');
    for (let i = 0; i < sel.rangeCount; i++) box.appendChild(sel.getRangeAt(i).cloneContents());
    e.preventDefault();
    e.clipboardData.setData('text/plain', plain(text));
    e.clipboardData.setData('text/html', plain(box.innerHTML));
  });
  return plain;
})();

/* A list that scrolls inside the page (the broadcast table, a video's episodes, a series' lessons, suggestions, a book's
   pages): at its top or bottom, the wheel goes on moving the page at once (owner's request, 11 Dec 2026). Browsers keep
   a wheel gesture on the inner list even after its end; here the rest of it moves the page. Windows above the page
   (fixed: the player's list, search results, a dialog) and drop-down lists keep it, so the page behind them stays. */
(() => {
  if (window.TawhedScrollChain) return;
  window.TawhedScrollChain = true;
  // Only a list inside the page: nothing inside a fixed panel (player, reader, search box), a drop-down or a dialog,
  // and never a list that asks to keep its scroll to itself (overscroll-behavior).
  const scroller = el => {
    if (!el || !el.closest || el.closest('.tcb, [role="dialog"], [role="listbox"]')) return null;
    let found = null;
    for (let n = el; n && n !== document.body && n !== document.documentElement; n = n.parentElement) {
      const st = getComputedStyle(n);
      if (st.position === 'fixed') return null;
      if (!found && /(auto|scroll)/.test(st.overflowY) && n.scrollHeight > n.clientHeight + 1) {
        if (st.overscrollBehaviorY && st.overscrollBehaviorY !== 'auto') return null;
        found = n;
      }
    }
    return found;
  };
  addEventListener('wheel', e => {
    if (e.defaultPrevented || e.ctrlKey || !e.deltaY || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
    const n = scroller(e.target);
    if (!n) return;
    const top = n.scrollTop <= 0, end = n.scrollTop + n.clientHeight >= n.scrollHeight - 1;
    if ((e.deltaY < 0 && top) || (e.deltaY > 0 && end)) {
      e.preventDefault();
      window.scrollBy({ top: e.deltaMode === 1 ? e.deltaY * 16 : e.deltaMode === 2 ? e.deltaY * innerHeight : e.deltaY, left: 0, behavior: 'auto' });
    }
  }, { passive: false });
})();

// «جديد» on what was published lately (owner's request, 11 Dec 2026): an item of the last 3 days, or of the last 7 when
// nothing newer has come to its section since. Sections: video, audio, recit, book, qa, mag, article. The newest day of
// each section comes with the site's data (TawhedNewest); the item's day is its «day» or its «date» (Y-m-d).
(() => {
  if (window.TawhedNew) return;
  const YMD = /^\d{4}-\d{2}-\d{2}/;
  const dayOf = x => { const d = String((x && (x.day || x.date)) || ''); return YMD.test(d) ? d.slice(0, 10) : ''; };
  const utc = d => Date.UTC(+d.slice(0, 4), +d.slice(5, 7) - 1, +d.slice(8, 10));
  const today = () => { const n = new Date(); return Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()); };
  const is = (x, sec) => {
    const d = dayOf(x); if (!d || !sec) return false;
    const age = Math.round((today() - utc(d)) / 864e5);
    if (age < -1 || age >= ((window.TAWHED_NUM || {}).new_days || 7)) return false; // -1: a visitor whose day has not yet begun where the site is
    // Owner, 15 Dec 2026: only the section's newest day, its 10 added last (the magazine: its newest issue only), until
    // 7 days pass or something is added on a later day. The site names them (TawhedNewIds); an item without an id (a
    // search result) goes by its day.
    const ids = (window.TawhedNewIds || {})[sec], key = String((x && (x.id || x.p)) || '');
    if (ids && key) return ids.indexOf(key) !== -1;
    const top = (window.TawhedNewest || {})[sec];
    return !top || d >= top;
  };
  const tag = cls => '<span class="tw-new' + cls + '"><i class="ti ti-sparkles" aria-hidden="true"></i>جديد</span>';
  // «غير كاملة» (owner, 12 Dec 2026; first «للمعاينة»): a book published unfinished, for readers to look at (its editor's tick box; owner, 12 Dec 2026). Drawn with
  // «جديد», after it in a line and in the other corner of a cover.
  const prev = (x, cls) => (x && x.preview ? '<span class="tw-prev' + cls + '"><i class="ti ti-loader-2" aria-hidden="true"></i>غير كاملة</span>' : '');
  window.TawhedNew = {
    is,
    badge: (x, sec) => (is(x, sec) ? tag('') : '') + prev(x, ''), // in a card, after its title; ui.css puts «جديد» in the top left corner
    pic: (x, sec) => (is(x, sec) ? tag(' on-pic') : '') + prev(x, ' on-pic'), // in the corner of a picture or cover
    title: (x, sec, html) => (is(x, sec) || (x && x.preview) ? '<span class="tw-nl">' + html + (is(x, sec) ? tag('') : '') + prev(x, '') + '</span>' : html), // a one-line title and its badges
  };
})();
