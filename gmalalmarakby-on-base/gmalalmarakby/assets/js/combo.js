// Searchable dropdown used for every category / sheikh filter on the site (and later in the editors).
// TawhedCombo.create(container, {
//   label, icon, value, search (default true), placeholder,
//   items: [{ value, label, sheikh?, count?, icon? }],
//   onChange(value),
//   add(text) → Promise<item>   optional: when the typed text matches nothing, a last row «إضافة «…»» calls it (a new
//                               sheikh, series or category made on the spot); the item it gives is added and chosen.
//   addAlways, addLabel(text)    the «إضافة» row even when the text is an existing name (a series of the same name for
//                               another sheikh), and its wording.
// })
// Items with `sheikh` show the sheikh's small photo and the name in the site's name format.
// Items may also carry their own `img` (photo URL), `html` (rich label) and `text` (what search matches).
window.TawhedCombo = (() => {
  const style = document.createElement('style');
  style.textContent = `
  .tcb{position:relative;font-family:var(--font-body);min-width:0}
  .tcb-btn{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;height:38px;padding:0 12px;width:100%;min-width:190px;
    background:var(--surface,#fff);border:.5px solid var(--line, #E7E0D0);border-radius:10px;cursor:pointer;font-size:calc(13px*var(--fz,1));color:#1F2328;transition:background-color .15s,border-color .15s}
  .tcb-btn:hover,.tcb.open .tcb-btn{border-color:var(--burgundy, #7A1F1F);background:var(--cream-l, #FBF6EA)}
  .tcb-btn:focus-visible{outline:2px solid var(--gold, #C9A24A);outline-offset:2px}
  .tcb-btn .lab{color:#4B5563;white-space:nowrap}
  .tcb-btn .val{flex:1;min-width:0;display:flex;align-items:center;gap:6px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tcb-btn .val>span:last-child{overflow:hidden;text-overflow:ellipsis}
  .tcb-btn .chev{color:var(--burgundy, #7A1F1F);transition:transform .2s}
  .tcb.open .tcb-btn .chev{transform:rotate(180deg)}
  .tcb-pop{position:absolute;top:calc(100% + 6px);right:0;min-width:100%;width:max-content;max-width:min(340px,90vw);background:var(--surface,#fff);border:.5px solid var(--line, #E7E0D0);
    border-radius:12px;box-shadow:0 14px 34px rgba(31,35,40,.14);z-index:60;display:none;overflow:hidden}
  .tcb.open .tcb-pop{display:block}
  .tcb-s{display:flex;align-items:center;gap:6px;padding:8px 10px;border-bottom:.5px solid var(--sand, #EFE9DC)}
  .tcb-s i{color:#4B5563}
  .tcb-s input{all:unset;flex:1;font-size:calc(13px*var(--fz,1));min-width:0}
  .tcb-ul{list-style:none;margin:0;padding:4px;max-height:280px;overflow:auto}
  .tcb-li{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:8px;cursor:pointer;font-size:calc(13.5px*var(--fz,1));color:#1F2328}
  .tcb-li.act{background:var(--cream-l, #FBF6EA)}
  .tcb-li.sel{background:var(--green-t, #EAF3EE);color:var(--green, #1F6B45);font-weight:600}
  .tcb-li.sel.act{background:var(--green-t, #DCEDE3)}
  .tcb-li.dim{color:#A8A29A}
  .tcb-li .n{margin-inline-start:auto;font-size:calc(11.5px*var(--fz,1));padding:1px 8px;border-radius:20px;background:var(--sand, #F1ECDF);color:#4B5563;font-weight:400}
  .tcb-li .ok{color:var(--green, #1F6B45);display:none}
  .tcb-li.sel .ok{display:inline-block}
  .tcb-mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:calc(9px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold, #C9A24A)}
  .tcb-cap{display:inline-block;margin-inline-start:6px;padding:1px 8px;border-radius:20px;background:#F1ECDF;color:#4B5563;font-size:calc(11px*var(--fz,1));font-weight:600;white-space:nowrap;vertical-align:1px}
  .tcb-li.sel .tcb-cap{background:#DCEDE3;color:#1F6B45}
  .tcb-li.tcb-add{color:#1F6B45;font-weight:600;border-top:.5px dashed #E7E0D0;margin-top:2px}
  .tcb-li.tcb-add i{color:#1F6B45}
  .tcb-empty{padding:14px;text-align:center;color:#4B5563;font-size:calc(13px*var(--fz,1))}`;
  document.head.appendChild(style);

  const norm = s => (s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase();
  const S = () => window.TawhedSheikhs;
  const labelHTML = it => it.html || (it.sheikh && S() ? S().displayHTML(it.sheikh) : it.label);
  const textOf = it => it.text || (it.sheikh && S() ? S().display(it.sheikh) : it.label);

  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]));
  // A photo that does not load (a missing file, a wrong address): the initials in its place, as on the site.
  if (!window.TawhedComboImgFix) {
    window.TawhedComboImgFix = true;
    document.addEventListener('error', e => { const im = e.target; if (im && im.tagName === 'IMG' && im.parentNode && im.parentNode.classList && im.parentNode.classList.contains('tcb-mini')) { const p = im.parentNode; p.textContent = im.dataset.ini || ''; } }, true);
  }
  // Leading picture: an explicit photo, a sheikh (photo from TawhedSheikhs), an icon, or nothing.
  const mini = it => it.img !== undefined
    ? `<span class="tcb-mini">${it.img ? `<img src="${esc(/%[0-9A-F]{2}/i.test(it.img) ? it.img : encodeURI(it.img))}" alt="" data-ini="${esc(it.initials || '')}" style="width:100%;height:100%;object-fit:cover;object-position:top;border-radius:50%">` : esc(it.initials || '')}</span>`
    : it.sheikh ? `<span class="tcb-mini" data-sheikh="${String(it.sheikh ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span>` : it.icon ? `<i class="ti ${it.icon}" aria-hidden="true"></i>` : '';
  addEventListener('resize', () => document.querySelectorAll('.tcb.open').forEach(x => x.__fit && x.__fit())); // one listener for every list
  function create(host, opt) {
    const o = Object.assign({ search: true, placeholder: 'اكتب للبحث' }, opt);
    let value = o.value ?? (o.items[0] && o.items[0].value), act = -1, shown = [], addQ = '', adding = false;
    host.classList.add('tcb');
    host.innerHTML = `
      <button type="button" class="tcb-btn" aria-haspopup="listbox" aria-expanded="false">
        ${o.icon ? `<i class="ti ${o.icon}" aria-hidden="true" style="color:var(--burgundy, #7A1F1F)"></i>` : ''}
        ${o.label ? `<span class="lab">${o.label}:</span>` : ''}<span class="val"></span><i class="ti ti-chevron-down chev" aria-hidden="true"></i>
      </button>
      <div class="tcb-pop">
        ${o.search ? `<div class="tcb-s"><i class="ti ti-search" aria-hidden="true"></i><input placeholder="${o.placeholder}" aria-label="${o.placeholder}"></div>` : ''}
        <ul class="tcb-ul" role="listbox"></ul>
      </div>`;
    const btn = host.querySelector('.tcb-btn'), ul = host.querySelector('.tcb-ul'), input = host.querySelector('.tcb-s input');

    function paintValue() {
      const it = o.items.find(x => x.value === value) || o.items[0];
      host.querySelector('.val').innerHTML = mini(it) + `<span>${labelHTML(it)}</span>`;
      S() && S().hydrate(host.querySelector('.val'));
    }
    function paintList() {
      const q = norm(input ? input.value.trim() : '');
      shown = o.items.filter(it => !q || norm(textOf(it)).includes(q));
      // «إضافة «…»»: what was typed, when nothing is exactly it.
      addQ = o.add && q && (o.addAlways || !o.items.some(it => norm(textOf(it)) === q)) ? input.value.trim() : '';
      const addLi = addQ ? `<li class="tcb-li tcb-add${act === shown.length ? ' act' : ''}" role="option" data-add data-i="${shown.length}"><i class="ti ti-plus" aria-hidden="true"></i><span>${adding ? 'جارٍ الإضافة…' : (o.addLabel ? o.addLabel(addQ.replace(/&/g, '&amp;').replace(/</g, '&lt;')) : 'إضافة «' + addQ.replace(/&/g, '&amp;').replace(/</g, '&lt;') + '»')}</span></li>` : '';
      ul.innerHTML = (shown.length ? shown.map((it, i) => `
        <li class="tcb-li${it.value === value ? ' sel' : ''}${i === act ? ' act' : ''}${it.count === 0 ? ' dim' : ''}" role="option" aria-selected="${it.value === value}" data-i="${i}">
          ${mini(it)}
          <span>${labelHTML(it)}</span><i class="ti ti-check ok" aria-hidden="true"></i>${it.count != null ? `<span class="n">${it.count}</span>` : ''}
        </li>`).join('') : (addQ ? '' : '<li class="tcb-empty">لا نتائج</li>')) + addLi;
      S() && S().hydrate(ul);
    }
    function open() {
      document.querySelectorAll('.tcb.open').forEach(x => x !== host && x.__close && x.__close());
      const pop = host.querySelector('.tcb-pop'); if (pop) pop.style.position = 'fixed'; // measured off the page first: an open list beyond the screen widens a phone's page
      host.classList.add('open'); btn.setAttribute('aria-expanded', 'true');
      if (input) { input.value = ''; }
      act = Math.max(0, o.items.findIndex(x => x.value === value));
      paintList();
      fit();
      if (input) input.focus({ preventScroll: true });
      inView(ul.querySelector('.sel'));
    }
    // The open list stays on the screen (owner's report, 11 Dec 2026: on a phone, a list opened from a button on the left
    // ran off the screen and made the whole page slide sideways): narrowed to the screen, and moved in when it goes out.
    function fit() {
      const p = host.querySelector('.tcb-pop'); if (!p) return;
      const vw = document.documentElement.clientWidth, m = 8;
      // Width first, as a fixed box (it cannot widen the page), then placed under its button inside the screen.
      const b = host.getBoundingClientRect();
      p.style.position = 'fixed'; p.style.left = 'auto'; p.style.right = '0px'; p.style.minWidth = b.width + 'px'; p.style.maxWidth = 'min(340px, ' + (vw - 2 * m) + 'px)';
      const w = p.getBoundingClientRect().width;
      const x0 = document.documentElement.getBoundingClientRect().left + scrollX; // where the page's width starts (after a scrollbar on its left)
      // Under its button with parallel edges: lined up with the button's right edge, or, when that would run off the
      // screen, with its left edge (owner's report, 11 Dec 2026); only a list wider than the screen room moves further in.
      const lo = x0 + m, hi = x0 + vw - m;
      let left = b.right - w;
      if (left < lo) left = Math.min(b.left, hi - w);
      left = Math.max(lo, left);
      p.style.right = (b.right - (left + w)) + 'px'; p.style.position = ''; p.style.minWidth = '';
    }
    host.__fit = fit;
    // An option brought into view inside the list only: the page itself never moves (owner's report, 11 Dec 2026).
    function inView(li) {
      if (!li) return;
      const top = li.offsetTop - ul.offsetTop, bottom = top + li.offsetHeight;
      if (top < ul.scrollTop) ul.scrollTop = top; else if (bottom > ul.scrollTop + ul.clientHeight) ul.scrollTop = bottom - ul.clientHeight;
    }
    function close() { host.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
    host.__close = close;
    async function addNew() {
      if (adding || !addQ) return;
      adding = true; paintList();
      try {
        const it = await o.add(addQ);
        if (it) { if (!o.items.some(x => x.value === it.value)) o.items.push(it); value = it.value; paintValue(); close(); btn.focus(); o.onChange && o.onChange(value); }
      } catch (e) { const m = e && e.message ? e.message : 'تعذّرت الإضافة'; if (window.TawhedAdmin && TawhedAdmin.say) TawhedAdmin.say(m); else alert(m); }
      adding = false; if (host.classList.contains('open')) paintList();
    }
    function pick(i) {
      if (addQ && i === shown.length) { addNew(); return; }
      const it = shown[i]; if (!it) return;
      value = it.value; paintValue(); close(); btn.focus();
      o.onChange && o.onChange(value);
    }

    btn.addEventListener('click', () => host.classList.contains('open') ? close() : open());
    ul.addEventListener('click', e => { const li = e.target.closest('[data-i]'); if (li) pick(+li.dataset.i); });
    ul.addEventListener('mousemove', e => { const li = e.target.closest('[data-i]'); if (li && +li.dataset.i !== act) { act = +li.dataset.i; ul.querySelectorAll('.tcb-li').forEach(x => x.classList.toggle('act', +x.dataset.i === act)); } });
    input && input.addEventListener('input', () => { act = 0; paintList(); });
    host.addEventListener('keydown', e => {
      if (!host.classList.contains('open')) { if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') { if (e.target === btn) { e.preventDefault(); open(); } } return; }
      if (e.key === 'Escape') { close(); btn.focus(); }
      else if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(shown.length - (addQ ? 0 : 1), act + 1); paintList(); inView(ul.querySelector('.act')); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, act - 1); paintList(); inView(ul.querySelector('.act')); }
      else if (e.key === 'Enter') { e.preventDefault(); pick(act); }
    });
    const outside = e => { if (!host.isConnected) { document.removeEventListener('click', outside); return; } if (!host.contains(e.target)) close(); }; // gone with its list (review: redrawn lists left their listeners)
    document.addEventListener('click', outside);

    paintValue();
    return {
      get value() { return value; },
      set(v) { value = v; paintValue(); },
      setItems(items) { o.items = items; paintValue(); if (host.classList.contains('open')) paintList(); },
    };
  }
  return { create };
})();
