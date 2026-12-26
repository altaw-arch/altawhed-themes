// Searchable dropdown used for every category / sheikh filter on the site (and later in the editors).
// BaraemCombo.create(container, {
//   label, icon, value, search (default true), placeholder,
//   items: [{ value, label, sheikh?, count?, icon? }],
//   onChange(value),
//   add(text) → Promise<item>   optional: when the typed text matches nothing, a last row «إضافة «…»» calls it (a new
//                               series, category or reciter made on the spot); the item it gives is added and chosen.
// })
// Items with `sheikh` show the sheikh's small photo and the name in the site's name format.
// Items may also carry their own `img` (photo URL), `html` (rich label) and `text` (what search matches).
window.BaraemCombo = (() => {
  const style = document.createElement('style');
  style.textContent = `
  .tcb{position:relative;font-family:Cairo,sans-serif;min-width:0}
  .tcb-btn{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;height:38px;padding:0 12px;width:100%;min-width:190px;
    background:#fff;border:.5px solid #EFE3C2;border-radius:10px;cursor:pointer;font-size:13px;color:#2B2A6E;transition:background-color .15s,border-color .15s}
  .tcb-btn:hover,.tcb.open .tcb-btn{border-color:#E2457A;background:#FFFDF6}
  .tcb-btn:focus-visible{outline:2px solid #E0A800;outline-offset:2px}
  .tcb-btn .lab{color:#6B6690;white-space:nowrap}
  .tcb-btn .val{flex:1;min-width:0;display:flex;align-items:center;gap:6px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tcb-btn .val>span:last-child{overflow:hidden;text-overflow:ellipsis}
  .tcb-btn .chev{color:#E2457A;transition:transform .2s}
  .tcb.open .tcb-btn .chev{transform:rotate(180deg)}
  .tcb-pop{position:absolute;top:calc(100% + 6px);right:0;min-width:100%;width:max-content;max-width:min(340px,90vw);background:#fff;border:.5px solid #EFE3C2;
    border-radius:12px;box-shadow:0 14px 34px rgba(31,35,40,.14);z-index:60;display:none;overflow:hidden}
  .tcb.open .tcb-pop{display:block}
  .tcb-s{display:flex;align-items:center;gap:6px;padding:8px 10px;border-bottom:.5px solid #F6EDD3}
  .tcb-s i{color:#6B6690}
  .tcb-s input{all:unset;flex:1;font-size:13px;min-width:0}
  .tcb-ul{list-style:none;margin:0;padding:4px;max-height:280px;overflow:auto}
  .tcb-li{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:8px;cursor:pointer;font-size:13.5px;color:#2B2A6E}
  .tcb-li.act{background:#FFFDF6}
  .tcb-li.sel{background:#ECEBFA;color:#2B2A6E;font-weight:600}
  .tcb-li.sel.act{background:#DCEDE3}
  .tcb-li.dim{color:#A8A29A}
  .tcb-li .n{margin-inline-start:auto;font-size:11.5px;padding:1px 8px;border-radius:20px;background:#F1ECDF;color:#6B6690;font-weight:400}
  .tcb-li .ok{margin-inline-start:6px;color:#2B2A6E;visibility:hidden}
  .tcb-li.sel .ok{visibility:visible}
  .tcb-mini{width:22px;height:22px;border-radius:50%;background:#E2457A;color:#FFE69A;font-size:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid #E0A800}
  .tcb-li.tcb-add{color:#1F6B45;font-weight:600;border-top:.5px dashed #E7E0D0;margin-top:2px}
  .tcb-li.tcb-add i{color:#1F6B45}
  .tcb-empty{padding:14px;text-align:center;color:#6B6690;font-size:13px}`;
  document.head.appendChild(style);

  const norm = s => (s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase();
  const S = () => window.BaraemSheikhs;
  const escH = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  // A plain label is text, never HTML (it.html is for markup the caller built and escaped itself).
  const labelHTML = it => it.html || (it.sheikh && S() ? S().displayHTML(it.sheikh) : escH(it.label));
  const textOf = it => it.text || (it.sheikh && S() ? S().display(it.sheikh) : it.label);

  // Leading picture: an explicit photo, a sheikh (photo from BaraemSheikhs), an icon, or nothing.
  const mini = it => it.img !== undefined
    ? `<span class="tcb-mini">${it.img ? `<img src="${encodeURI(it.img)}" alt="" style="width:100%;height:100%;object-fit:cover;object-position:top;border-radius:50%">` : (it.initials || '')}</span>`
    : it.sheikh ? `<span class="tcb-mini" data-sheikh="${it.sheikh}"></span>` : it.icon ? `<i class="ti ${it.icon}" aria-hidden="true"></i>` : '';
  function create(host, opt) {
    const o = Object.assign({ search: true, placeholder: 'اكتب للبحث' }, opt);
    let value = o.value ?? (o.items[0] && o.items[0].value), act = -1, shown = [], addQ = '', adding = false;
    host.classList.add('tcb');
    host.innerHTML = `
      <button type="button" class="tcb-btn" aria-haspopup="listbox" aria-expanded="false">
        ${o.icon ? `<i class="ti ${o.icon}" aria-hidden="true" style="color:#E2457A"></i>` : ''}
        ${o.label ? `<span class="lab">${escH(o.label)}:</span>` : ''}<span class="val"></span><i class="ti ti-chevron-down chev" aria-hidden="true"></i>
      </button>
      <div class="tcb-pop">
        ${o.search ? `<div class="tcb-s"><i class="ti ti-search" aria-hidden="true"></i><input placeholder="${escH(o.placeholder)}" aria-label="${escH(o.placeholder)}"></div>` : ''}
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
      addQ = o.add && q && !o.items.some(it => norm(textOf(it)) === q) ? input.value.trim() : '';
      const addLi = addQ ? `<li class="tcb-li tcb-add${act === shown.length ? ' act' : ''}" role="option" data-add data-i="${shown.length}"><i class="ti ti-plus" aria-hidden="true"></i><span>${adding ? 'جارٍ الإضافة…' : 'إضافة «' + addQ.replace(/&/g, '&amp;').replace(/</g, '&lt;') + '»'}</span></li>` : '';
      ul.innerHTML = (shown.length ? shown.map((it, i) => `
        <li class="tcb-li${it.value === value ? ' sel' : ''}${i === act ? ' act' : ''}${it.count === 0 ? ' dim' : ''}" role="option" aria-selected="${it.value === value}" data-i="${i}">
          ${mini(it)}
          <span>${labelHTML(it)}</span>${it.count != null ? `<span class="n">${it.count}</span>` : ''}<i class="ti ti-check ok" aria-hidden="true"></i>
        </li>`).join('') : (addQ ? '' : '<li class="tcb-empty">لا نتائج</li>')) + addLi;
      S() && S().hydrate(ul);
    }
    function open() {
      document.querySelectorAll('.tcb.open').forEach(x => x !== host && x.__close && x.__close());
      host.classList.add('open'); btn.setAttribute('aria-expanded', 'true');
      if (input) { input.value = ''; }
      act = Math.max(0, o.items.findIndex(x => x.value === value));
      paintList();
      if (input) input.focus();
      ul.querySelector('.sel')?.scrollIntoView({ block: 'nearest' });
    }
    function close() { host.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
    host.__close = close;
    async function addNew() {
      if (adding || !addQ) return;
      adding = true; paintList();
      try {
        const it = await o.add(addQ);
        if (it) { if (!o.items.some(x => x.value === it.value)) o.items.push(it); value = it.value; paintValue(); close(); btn.focus(); o.onChange && o.onChange(value); }
      } catch (e) { const m = e && e.message ? e.message : 'تعذّرت الإضافة'; if (window.BaraemAdmin && BaraemAdmin.say) BaraemAdmin.say(m); else alert(m); }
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
      else if (e.key === 'ArrowDown') { e.preventDefault(); act = Math.min(shown.length - (addQ ? 0 : 1), act + 1); paintList(); ul.querySelector('.act')?.scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); act = Math.max(0, act - 1); paintList(); ul.querySelector('.act')?.scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'Enter') { e.preventDefault(); pick(act); }
    });
    const outside = e => { if (!host.isConnected) { document.removeEventListener('click', outside); return; } if (!host.contains(e.target)) close(); }; // gone with its list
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
