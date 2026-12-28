/* Suggestions on an item's page (a book, a magazine issue, a consultation, an article), in three tabs:
   «من نفس الشيخ», «في نفس الموضوع» (shares a category; for the magazine, the same year) and «مقترح عام» (everything else of
   the section, in random order). Articles, consultations and «بقلم المشرف» have two tabs only: «للشيخ» and «مقترح»,
   5 items each. A tab with nothing in it is not shown. The list scrolls inside itself and never makes
   the page longer. Fills any <section class="sugg" data-suggest="book|magazine|consult|article" data-current="ID">,
   on load and after each page change (nav.js). Data: the site's data file (window.TawhedSiteData). */
window.TawhedSuggest = (() => {
  const esc = s => String(s || '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return d || ''; const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
  const shuffle = a => { a = a.slice(); for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  const COLORS = ['var(--burgundy, #7A1F1F)', 'var(--green, #1F6B45)', 'var(--burgundy-d, #5A2020)', 'var(--gold-d, #6B4E16)', 'var(--deep, #3B0F0F)', 'var(--green-d, #174F34)'];
  // Each section's items in one shape: { id, title, who, topics, img, url, date }.
  const SECTIONS = {
    book: T => (T.BOOKS || []).map(b => ({ id: b.p, title: b.title, who: b.author || '', topics: b.cats || [], img: b.img, url: b.page, date: fmtDate(b.date), day: b.date, sec: 'book', cover: true })),
    magazine: T => (T.MAGAZINE || []).map(m => ({ id: m.p, title: m.title, who: '', topics: m.year ? [String(m.year)] : [], img: m.img, url: m.page, date: '', day: m.date, sec: 'mag', cover: true })),
    consult: T => (T.QA || []).map(q => ({ id: q.p, title: q.t, who: q.who || '', topics: q.cats || (q.cat ? [q.cat] : []), url: q.page, date: fmtDate(q.date), day: q.date, sec: 'qa' })),
    msh: T => (T.MSH || []).map(a => ({ id: a.p, title: a.title, who: a.who || '', topics: a.cats || [], url: a.page, date: fmtDate(a.date), day: a.date, sec: 'msh' })),
    article: T => (T.ARTICLES || []).map(a => ({ id: a.p, title: a.title, who: a.who || '', topics: a.cats || [], url: a.page, date: fmtDate(a.date), day: a.date, sec: 'article' })),
  };
  const style = document.createElement('style');
  style.textContent = `
.sugg{background:var(--surface,#fff);border:.5px solid var(--line, #E7E0D0);border-radius:16px;overflow:hidden;margin-top:22px}
.sugg h2{display:flex;align-items:center;gap:8px;font-size:calc(16px*var(--fz,1));margin:0;padding:12px 16px 0;color:var(--burgundy, #7A1F1F)}
.sugg h2 i{color:var(--gold, #C9A24A)}
.sg-tabs{display:flex;gap:6px;padding:10px 16px;overflow-x:auto;scrollbar-width:none;border-bottom:.5px solid var(--line, #E7E0D0)}
.sg-tabs::-webkit-scrollbar{display:none}
.sg-tabs button{all:unset;cursor:pointer;white-space:nowrap;font-size:calc(12.5px*var(--fz,1));font-weight:700;padding:5px 13px;border-radius:999px;border:.5px solid var(--line, #E7E0D0);color:var(--ink-2,#4B5563)}
.sg-tabs button:hover{background:var(--burgundy, #7A1F1F);border-color:var(--burgundy, #7A1F1F);color:#fff}
.sg-tabs button.on{background:var(--green, #1F6B45);border-color:var(--green, #1F6B45);color:#fff}
.sg-tabs .n{font-weight:600;opacity:.75;margin-inline-start:4px;font-size:calc(11px*var(--fz,1))}
.sg-list{max-height:min(460px,60vh);overflow-y:auto;scrollbar-width:thin;scrollbar-color:rgba(var(--burgundy-rgb, 122,31,31),.35) transparent}
.sg-it{display:flex;gap:12px;align-items:center;padding:10px 16px;border-top:.5px solid var(--line, #E7E0D0);color:var(--ink,#1F2328)}
.sg-it:first-child{border-top:0}
.sg-it:hover{background:var(--cream-l, #FBF8F1)}
.sg-it .cv{width:46px;aspect-ratio:3/4;border-radius:6px;flex:none;background:center/cover no-repeat;display:flex;align-items:center;justify-content:center;color:rgba(var(--gold-t-rgb, 233,217,166),.9);font-size:calc(16px*var(--fz,1))}
.sg-it .tx{min-width:0;flex:1}
.sg-it b{display:block;font-size:calc(14px*var(--fz,1));line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.sg-it:hover b{color:var(--burgundy, #7A1F1F)}
.sg-it small{display:block;margin-top:3px;font-size:calc(12px*var(--fz,1));line-height:1.7;color:var(--ink-2,#4B5563);min-width:0}
.sg-it small>span:not(.mini){white-space:normal;overflow-wrap:anywhere;margin-inline-end:4px} /* the sheikh and the date run on and wrap like a sentence, never cut with «…» (owner, 13 Dec 2026) */
.sg-it small>.mini{display:inline-flex!important;vertical-align:-6px;margin-inline-end:6px}
.sg-it .mini{width:20px;height:20px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:calc(8px*var(--fz,1));display:flex;align-items:center;justify-content:center;flex:none;overflow:hidden}`;
  document.head.appendChild(style);

  function fill(box) {
    const kind = box.dataset.suggest, make = SECTIONS[kind], T = window.TawhedSiteData, S = window.TawhedSheikhs;
    if (!make || !T || !S) return;
    const all = make(T), cur = all.find(x => String(x.id) === String(box.dataset.current)), others = all.filter(x => x !== cur);
    if (!others.length) { box.hidden = true; return; }
    const same = (a, b) => a && b && S.find(a) && S.find(a) === S.find(b);
    // Articles, consultations and «بقلم المشرف» (owner's request, 10 Dec 2026): two tabs only, «للشيخ» and «مقترح», 5
    // items each, in random order, no item in both. On one sheikh's site every item of the section is his; on a page of
    // «بقلم المشرف», «للشيخ» shows the sheikh's own articles.
    const TWO = ['article', 'consult', 'msh', 'book'].includes(kind), MAX = TWO ? 5 : 40; // books too (owner's request, 10 Dec 2026)
    let tabs;
    if (TWO) {
      const his = kind === 'msh' ? SECTIONS.article(T)
        : window.TAWHED_ONE ? others
        : cur && cur.who ? others.filter(x => same(x.who, cur.who) || x.who === cur.who) : [];
      const mine = shuffle(his).slice(0, MAX);
      tabs = [['sheikh', 'للشيخ', mine], ['all', 'مقترح', shuffle(others.filter(x => !mine.includes(x))).slice(0, MAX)]];
    } else {
      tabs = [
        ['sheikh', 'من نفس الشيخ', cur && cur.who && !window.TAWHED_ONE ? others.filter(x => same(x.who, cur.who) || x.who === cur.who) : []],
        ['topic', kind === 'magazine' ? 'من نفس السنة' : 'في نفس الموضوع', cur && cur.topics.length ? others.filter(x => x.topics.some(t => cur.topics.includes(t))) : []],
        ['all', 'مقترح عام', shuffle(others)],
      ];
    }
    tabs = tabs.filter(t => t[2].length);
    // The open tab is kept in the address (?t=), so a reload returns to it.
    const want = new URLSearchParams(location.search).get('t');
    let on = tabs.some(t => t[0] === want) ? want : tabs[0][0];
    box.innerHTML = `<h2><i class="ti ti-sparkles"></i>مقترحات</h2><div class="sg-tabs" role="tablist">${tabs.map(([k, l, list]) => `<button type="button" role="tab" data-t="${k}">${l}${TWO ? '' : `<span class="n">${list.length}</span>`}</button>`).join('')}</div><div class="sg-list"></div>`;
    const paint = () => {
      box.querySelectorAll('.sg-tabs button').forEach(b => { b.classList.toggle('on', b.dataset.t === on); b.setAttribute('aria-selected', b.dataset.t === on); });
      const list = tabs.find(t => t[0] === on)[2].slice(0, MAX);
      const ls = box.querySelector('.sg-list');
      ls.innerHTML = list.map((x, k) => `<a class="sg-it" href="${esc(x.url)}">
        ${x.cover ? `<span class="cv" style="${x.img ? `background-image:url('${esc(x.img)}')` : `background-color:${COLORS[k % COLORS.length]}`}">${x.img ? '' : '<i class="ti ti-book-2"></i>'}</span>` : ''}
        <span class="tx">${window.TawhedNew ? TawhedNew.title(x, x.sec, `<b>${esc(x.title)}</b>`) : `<b>${esc(x.title)}</b>`}<small>${window.TAWHED_ONE ? '' : x.who && S.find(x.who) ? `<span class="mini" data-sheikh="${esc(x.who)}"></span><span>${S.displayHTML(x.who)}</span>` : x.who ? `<span>${esc(x.who)}</span>` : ''}${!window.TAWHED_ONE && x.who && x.date ? '<span>·</span>' : ''}${x.date ? `<span>${esc(x.date)}</span>` : ''}</small></span></a>`).join('');
      ls.scrollTop = 0;
      S.hydrate(ls);
    };
    box.querySelector('.sg-tabs').onclick = e => { const b = e.target.closest('[data-t]'); if (!b) return; on = b.dataset.t; const u = new URL(location.href); u.searchParams.set('t', on); history.replaceState(history.state, '', u); paint(); };
    paint();
  }
  const run = () => document.querySelectorAll('section.sugg[data-suggest]').forEach(fill);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
  addEventListener('tawhed:enter', run);
  return { run };
})();
