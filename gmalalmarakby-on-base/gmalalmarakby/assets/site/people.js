/* The sheikhs of a section, in one row of cards at the top of every section page: the photo, the name beside it and, under
   the name, how many items he has in this section. Only sheikhs with items in the section are shown; with none
   the row is not shown at all. The row moves by dragging or with the arrow on its outer edge (as the home page's videos);
   at the end the arrow turns round and goes back to the start.
   TawhedPeople.mount(host, { people: [{ name, count }], forms: [one, two, few, many], all: 'كل المشايخ' | null,
     value: 'all' | name, onPick: name => …  (filters the page) | href: name => url (opens the sheikh's page) })
   → { set(name) } */
window.TawhedPeople = (() => {
  const S = () => window.TawhedSheikhs;
  const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
  const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const style = document.createElement('style');
  style.textContent = `
.prow-w{position:relative;margin:0 0 14px}
.prow{display:flex;gap:10px;overflow-x:auto;scrollbar-width:none;padding:2px 2px 6px;cursor:grab;scroll-behavior:smooth;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
.prow::-webkit-scrollbar{display:none}
.prow.drag{cursor:grabbing;scroll-behavior:auto;user-select:none}
.pc{all:unset;box-sizing:border-box;cursor:pointer;flex:none;display:flex;align-items:center;gap:10px;width:250px;height:94px;padding:12px 12px;padding-inline-end:14px;background:var(--surface,#fff);border:.5px solid var(--line, #E7E0D0);border-radius:14px;transition:border-color .15s,background .15s}
.pc:hover{border-color:var(--gold, #C9A24A)}
.pc.on{border-color:var(--green, #1F6B45);background:var(--green-t, #EEF6F0)}
.pc .ph{width:52px;height:52px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:calc(15px*var(--fz,1));flex:none;border:2px solid #fff;box-shadow:0 0 0 1.5px var(--gold, #C9A24A);overflow:hidden}
.pc>div{min-width:0;flex:1;overflow:hidden;padding-inline-end:6px}.pc b *{white-space:normal}
/* Every card the same size: a long name takes two lines inside it (more is cut with «…», whole on hover). */
.pc b{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:calc(14px*var(--fz,1));font-weight:700;line-height:1.35}
.pc b .sk-r{font-size:.78em}
.pc small{display:block;font-size:calc(12px*var(--fz,1));line-height:1.5;color:var(--ink-2,#4B5563);margin-top:1px;white-space:nowrap}
.pnext{all:unset;box-sizing:border-box;cursor:pointer;position:absolute;top:50%;inset-inline-end:-6px;transform:translateY(-60%);width:40px;height:40px;border-radius:50%;background:var(--surface,#fff);color:var(--burgundy, #7A1F1F);display:flex;align-items:center;justify-content:center;font-size:calc(20px*var(--fz,1));box-shadow:0 2px 10px rgba(0,0,0,.18);z-index:2}
.pnext:hover{background:var(--burgundy, #7A1F1F);color:#fff}
.pnext.pprev{inset-inline-end:auto;inset-inline-start:-6px}
.pnext[hidden]{display:none}
@media(max-width:620px){.pc{width:215px;height:88px;padding:10px 10px}.pc .ph{width:44px;height:44px}.pc b{font-size:calc(13px*var(--fz,1))}}`;
  document.head.appendChild(style);

  function mount(host, o) {
    // One sheikh's site: no row of sheikhs (there is only one).
    if (window.TAWHED_ONE) { if (host) host.hidden = true; return { set() {} }; }
    // Only those with items; the site's own order of sheikhs first (the الدعاة page), then by count.
    const order = name => { const L = window.TawhedSheikhsList || []; const s = S() && S().find(name); const i = s ? L.findIndex(x => x[0] === s.name) : -1; return i < 0 ? 1e6 : i; };
    const people = (o.people || []).filter(p => p.name && p.count > 0).sort((a, b) => order(a.name) - order(b.name) || b.count - a.count);
    if (!people.length) { host.hidden = true; return { set() {} }; }
    const total = o.total != null ? o.total : people.reduce((n, p) => n + p.count, 0); // the «all» card counts the whole section
    let value = o.value || 'all';
    const card = (name, count, all) => {
      const tag = o.href && !all ? 'a' : 'button', attr = o.href && !all ? ` href="${esc(o.href(name))}"` : ' type="button"';
      return `<${tag} class="pc${(all ? value === 'all' : value === name) && o.onPick ? ' on' : ''}" data-p="${all ? 'all' : esc(name)}"${all ? '' : ` title="${esc(S().display(name))}"`}${attr}>
        ${all ? '<span class="ph"><i class="ti ti-users"></i></span>' : `<span class="ph" data-sheikh="${esc(name)}"></span>`}
        <div><b>${all ? esc(o.all) : S().displayHTML(name)}</b><small>${arCount(count, o.forms)}</small></div></${tag}>`;
    };
    host.innerHTML = `<div class="prow-w"><div class="prow">${(o.all && o.onPick ? card('', total, true) : '') + people.map(p => card(p.name, p.count)).join('')}</div>
      <button type="button" class="pnext pprev" aria-label="السابق"><i class="ti ti-chevron-right"></i></button>
      <button type="button" class="pnext" aria-label="التالي"><i class="ti ti-chevron-left"></i></button></div>`;
    const row = host.querySelector('.prow'), btn = host.querySelector('.pnext:not(.pprev)'), prev = host.querySelector('.pprev');
    S().hydrate(host);
    // Drag to move (a drag is not a click).
    let down = false, moved = false, sx = 0, sl = 0;
    // The mouse drags; a finger scrolls the row natively (smooth, never stuck).
    row.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; down = true; moved = false; sx = e.clientX; sl = row.scrollLeft; });
    addEventListener('pointermove', e => { if (!down) return; const dx = e.clientX - sx; if (Math.abs(dx) > 5) { moved = true; row.classList.add('drag'); } if (moved) row.scrollLeft = sl - dx; });
    const stop = () => { down = false; row.classList.remove('drag'); };
    addEventListener('pointerup', stop); addEventListener('pointercancel', stop); addEventListener('blur', stop);
    row.addEventListener('click', e => {
      if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; return; }
      const c = e.target.closest('.pc'); if (!c || !o.onPick) return;
      value = c.dataset.p; paintOn(); o.onPick(value);
    }, true);
    // Two arrows: «back» on the right once the row has moved, «on» on the left while there is more; none when all fits.
    const atEnd = () => Math.abs(row.scrollLeft) + row.clientWidth >= row.scrollWidth - 4;
    const atStart = () => Math.abs(row.scrollLeft) < 4;
    const step = () => { const c = row.querySelector('.pc'); return c ? c.getBoundingClientRect().width + 10 : 220; };
    btn.onclick = () => row.scrollBy({ left: -step() });
    prev.onclick = () => row.scrollBy({ left: step() });
    const upd = () => { const over = row.scrollWidth > row.clientWidth + 4; btn.hidden = !over || atEnd(); prev.hidden = !over || atStart(); };
    row.addEventListener('scroll', upd, { passive: true }); addEventListener('resize', upd); setTimeout(upd, 50); upd();
    function paintOn() { row.querySelectorAll('.pc').forEach(c => c.classList.toggle('on', c.dataset.p === value)); }
    return { set(v) { value = v || 'all'; paintOn(); const c = row.querySelector('.pc.on'); if (c && v !== 'all') c.scrollIntoView({ block: 'nearest', inline: 'nearest' }); } };
  }
  return { mount };
})();
