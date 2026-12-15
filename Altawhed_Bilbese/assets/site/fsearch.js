/* Floating search (owner's choice, 9 Dec 2026): once the header's search box has scrolled out of view, a white search
   icon on a see-through circle appears (growing from nothing; it shrinks away when the header is back in view).
   - It can be dragged anywhere on the screen (mouse or finger); its place is remembered on this device.
   - A tap opens a box growing out of it, holding the header's own search form (moved there, so the live search of
     search.js keeps working on it); ×, Escape, a tap outside or a search closes it and the form goes back.
   By default it sits just above «العودة لأعلى» (footer.php), above the audio player when that is open. */
(function () {
  const btn = document.getElementById('fsrBtn'), box = document.getElementById('fsrBox');
  const top = document.querySelector('.hdr-top'), form = top && top.querySelector('form.search');
  if (!btn || !box || !form) return;
  const input = form.querySelector('input[name="s"]');
  const KEY = 'tawhed_fsr_pos', SIZE = () => btn.offsetWidth || 46, M = 10;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let shown = false, open = false;

  /* Place: none saved → the default corner (CSS). Saved as fractions of the screen, so it stays put on rotation. */
  let pos = null;
  try { pos = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (_) { pos = null; }
  const playerH = () => parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--player-h')) || 0;
  function clamp(x, y) {
    const w = document.documentElement.clientWidth, h = innerHeight - playerH(), s = SIZE();
    return [Math.min(Math.max(M, x), w - s - M), Math.min(Math.max(M, y), h - s - M)];
  }
  function place() {
    if (!pos) { btn.style.left = btn.style.top = ''; btn.classList.remove('moved'); return; }
    const [x, y] = clamp(pos.x * document.documentElement.clientWidth, pos.y * innerHeight);
    btn.style.left = x + 'px'; btn.style.top = y + 'px'; btn.classList.add('moved');
  }
  place();
  addEventListener('resize', () => { place(); if (open) placeBox(); });
  // The keyboard opening or closing (and the page scrolled under it) moves the visible part of the screen.
  if (window.visualViewport) ['resize', 'scroll'].forEach(t => visualViewport.addEventListener(t, () => { if (open) placeBox(); }));

  /* Shown while the header's search is out of view; grows in, shrinks away (CSS .on). */
  function show(v) {
    if (v === shown) return;
    shown = v;
    if (v) { btn.hidden = false; requestAnimationFrame(() => requestAnimationFrame(() => btn.classList.add('on'))); }
    else { btn.classList.remove('on'); if (open) close(false); }
  }
  btn.addEventListener('transitionend', () => { if (!shown) btn.hidden = true; });
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(es => show(!es[0].isIntersecting), { threshold: 0 }).observe(top);
  } else {
    addEventListener('scroll', () => show(scrollY > 400), { passive: true });
  }

  /* Drag: a press that moves more than a few pixels drags; a press that does not is a tap (opens the box). */
  let drag = null;
  btn.addEventListener('pointerdown', e => {
    if (e.button) return;
    delete btn.dataset.dragged; // a drag whose click never came (touch) does not swallow this tap
    const r = btn.getBoundingClientRect();
    drag = { id: e.pointerId, sx: e.clientX, sy: e.clientY, dx: e.clientX - r.left, dy: e.clientY - r.top, moved: false };
  });
  btn.addEventListener('pointermove', e => {
    if (!drag || e.pointerId !== drag.id) return;
    if (!drag.moved && Math.hypot(e.clientX - drag.sx, e.clientY - drag.sy) < 6) return;
    if (!drag.moved) { drag.moved = true; try { btn.setPointerCapture(e.pointerId); } catch (_) { /* the pointer is gone */ } btn.classList.add('drag'); }
    const [x, y] = clamp(e.clientX - drag.dx, e.clientY - drag.dy);
    btn.style.left = x + 'px'; btn.style.top = y + 'px'; btn.classList.add('moved');
  });
  const end = e => {
    if (!drag || e.pointerId !== drag.id) return;
    const moved = drag.moved; drag = null;
    btn.classList.remove('drag');
    if (moved) {
      const r = btn.getBoundingClientRect();
      pos = { x: r.left / document.documentElement.clientWidth, y: r.top / innerHeight };
      try { localStorage.setItem(KEY, JSON.stringify(pos)); } catch (_) { /* private mode: for this visit only */ }
      btn.dataset.dragged = '1'; // the click that follows a drag does not open the box
    }
  };
  btn.addEventListener('pointerup', end);
  btn.addEventListener('pointercancel', end);
  btn.addEventListener('click', () => { if (btn.dataset.dragged) { delete btn.dataset.dragged; return; } openBox(); });
  // Double-tap: back to the default place.
  btn.addEventListener('dblclick', () => { pos = null; try { localStorage.removeItem(KEY); } catch (_) {} place(); });

  /* The box: grows out of the button toward the middle of the screen, at the button's height. */
  function placeBox() {
    const r = btn.getBoundingClientRect(), w = document.documentElement.clientWidth;
    const bw = Math.min(380, w - 2 * M), left = r.left + r.width / 2 < w / 2;
    const x = left ? Math.min(Math.max(M, r.left), w - bw - M) : Math.max(M, Math.min(r.right - bw, w - bw - M));
    // On a phone the keyboard covers the bottom of the screen: the visible part is window.visualViewport (iPhone does not
    // shrink innerHeight for it). While it is open the box goes up above it, with a gap (owner's request, 10 Dec 2026).
    const vv = window.visualViewport, vTop = vv ? vv.offsetTop : 0, vBot = vv ? vv.offsetTop + vv.height : innerHeight;
    const kb = innerHeight - vBot > 80, bh = box.offsetHeight || 52, GAP = 16;
    const y = Math.max(vTop + M, Math.min(r.top + r.height / 2 - 26, (kb ? vBot - GAP : innerHeight - playerH() - M) - bh));
    box.style.width = bw + 'px'; box.style.left = x + 'px'; box.style.top = y + 'px';
    box.style.transformOrigin = (r.left + r.width / 2 - x) + 'px 50%'; // it grows out of the button
  }
  function openBox() {
    if (open) return;
    open = true;
    box.insertBefore(form, box.firstChild);
    placeBox();
    box.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    btn.classList.add('away');
    requestAnimationFrame(() => requestAnimationFrame(() => box.classList.add('on')));
    setTimeout(() => input && input.focus(), reduce ? 0 : 60);
  }
  function close(focusBtn) {
    if (!open) return;
    open = false;
    box.classList.remove('on');
    btn.classList.remove('away');
    btn.setAttribute('aria-expanded', 'false');
    const back = () => { box.hidden = true; if (form.parentNode === box) top.insertBefore(form, document.getElementById('schemeBtn')); };
    if (reduce) back(); else setTimeout(back, 200);
    if (input) input.blur();
    if (focusBtn && shown) btn.focus();
  }
  box.querySelector('.fsr-x').addEventListener('click', () => close(true));
  box.addEventListener('keydown', e => { if (e.key === 'Escape') close(true); });
  form.addEventListener('submit', () => setTimeout(() => close(false), 0));
  document.addEventListener('pointerdown', e => {
    if (open && !box.contains(e.target) && !btn.contains(e.target) && !e.target.closest('.ls-box')) close(false);
  });
})();
