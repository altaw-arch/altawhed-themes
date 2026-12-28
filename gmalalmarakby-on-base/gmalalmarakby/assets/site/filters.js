/* One way of filtering in every section (owner's request, 11 Dec 2026): search, then the person (sheikh, author, writer,
   answering sheikh), then the category, then the order; the cards of people at the top filter too. Above the results, a
   heading that says what is shown («صوتيات الشيخ فلان · العقيدة») with its count, and «مسح التصفية» when anything is
   chosen; long lists show a part, then «عرض المزيد».

   TawhedFilters.sort(host, onChange, { alpha: true, views: 'video', word }) → combo («الأحدث» · «الأقدم» · «أبجديًا»;
     views: the section, for «الأكثر مشاهدة» (views.js), offered while the counts are shown)
   TawhedFilters.order(list, mode, titleOf) → a new list in that order (the data comes newest first)
   TawhedFilters.head(host, { all: 'جديد الصوتيات', icon }) → { show({ parts: [ text ], count: 'n مادة' }, onClear) }
   TawhedFilters.pager(button, per) → { reset(), take(list) → the part to show, and the button set for the rest }  */
window.TawhedFilters = (() => {
  const esc = s => String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  if (!document.getElementById('tw-filters-css')) {
    const st = document.createElement('style'); st.id = 'tw-filters-css';
    st.textContent = `
.fhead{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:20px 0 12px}
.fhead .sec-h{margin:0!important;display:flex;align-items:center;gap:8px;min-width:0}
.fhead .sec-h span{min-width:0;overflow-wrap:anywhere}
.fhead .n{font-size:calc(13px*var(--fz,1));font-weight:600;color:var(--ink-2,#4B5563);background:var(--sand,#F5F0E6);border-radius:20px;padding:2px 10px;white-space:nowrap}
.fhead .clr{all:unset;box-sizing:border-box;cursor:pointer;margin-inline-start:auto;display:inline-flex;align-items:center;gap:5px;font-size:calc(13px*var(--fz,1));font-weight:600;color:var(--burgundy,#7A1F1F);border:1px solid var(--line,#E7E0D0);border-radius:20px;padding:4px 12px;background:var(--surface,#fff)}
.fhead .clr:hover{border-color:var(--burgundy,#7A1F1F)}
.fhead .clr:focus-visible{outline:2px solid #1F6B45;outline-offset:2px}
.fmore{all:unset;box-sizing:border-box;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;margin:16px auto 0;padding:10px 26px;border-radius:24px;border:1px solid var(--line,#E7E0D0);background:var(--surface,#fff);font-weight:700;font-size:calc(14px*var(--fz,1));color:var(--burgundy,#7A1F1F)}
.fmore:hover{border-color:var(--burgundy,#7A1F1F)}
.fmore[hidden]{display:none}
html[data-scheme="dark"] .fhead .clr,html[data-scheme="dark"] .fmore{background:#221B1A;border-color:rgba(255,255,255,.12);color:#E9C96A}
html[data-scheme="dark"] .fhead .n{background:#2A2220;color:#CFC6B8}`;
    document.head.appendChild(st);
  }

  function sort(host, onChange, o = {}) {
    if (!host || !window.TawhedCombo) return null;
    const V = window.TawhedViews, views = o.views && V && V.on;
    let last = 'new';
    const change = v => { last = v; v === 'views' ? V.load(o.views).then(() => { if (last === v && host.isConnected) onChange(v); }) : onChange(v); };
    return TawhedCombo.create(host, { label: 'الترتيب', search: false, onChange: change,
      items: [{ value: 'new', label: 'الأحدث' }, { value: 'old', label: 'الأقدم' }].concat(views ? [{ value: 'views', label: o.word || 'الأكثر مشاهدة' }] : [], o.alpha === false ? [] : [{ value: 'az', label: 'أبجديًا' }]) });
  }
  const coll = (() => { try { return new Intl.Collator('ar', { numeric: true }); } catch (_) { return { compare: (a, b) => String(a).localeCompare(String(b)) }; } })();
  function order(list, mode, titleOf = x => x.title || x.t || '') {
    const l = list.slice();
    if (mode === 'old') return l.reverse();
    if (mode === 'views') { const V = window.TawhedViews, m = new Map(l.map(x => [x, V ? V.of(x) : 0])); return l.sort((a, b) => m.get(b) - m.get(a)); } // equal: newest first
    if (mode === 'az') return l.sort((a, b) => coll.compare(titleOf(a), titleOf(b)));
    return l;
  }

  function head(host, o = {}) {
    if (!host) return { show() {} };
    host.classList.add('fhead');
    return {
      show({ parts = [], count = '' } = {}, onClear) {
        const dec = s => { const t = document.createElement('textarea'); t.innerHTML = String(s); return t.value; };
        const chosen = parts.filter(Boolean).map(dec);
        host.innerHTML = `<h2 class="sec-h"><i class="ti ${chosen.length ? 'ti-filter' : (o.icon || 'ti-sparkles')}" aria-hidden="true"></i><span>${esc(chosen.length ? chosen.join(' · ') : o.all)}</span></h2>`
          + (count ? `<span class="n">${esc(count)}</span>` : '')
          + (chosen.length && onClear ? '<button type="button" class="clr"><i class="ti ti-x" aria-hidden="true"></i>مسح التصفية</button>' : '');
        const b = host.querySelector('.clr'); if (b) b.onclick = onClear;
      },
    };
  }

  function pager(btn, per = 24) {
    let shown = per, all = 0;
    if (btn) btn.classList.add('fmore');
    const paint = () => { if (!btn) return; btn.hidden = all <= shown; btn.innerHTML = `<i class="ti ti-chevron-down" aria-hidden="true"></i>عرض المزيد (${all - shown})`; };
    return {
      reset() { shown = per; },
      take(list) { all = list.length; paint(); return list.slice(0, shown); },
      more() { shown += per; },
    };
  }
  return { sort, order, head, pager };
})();
