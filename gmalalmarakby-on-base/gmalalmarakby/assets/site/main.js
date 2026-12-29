/* The header (menu on phones, search with live results, font size), «العودة إلى الأعلى» and the home page's live schedule.
   From the original theme. The header stays while nav.js changes the page: what belongs to a page is started again on
   its event «tawhed:enter». */
(function () {
  'use strict';

  var doc = document.documentElement;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  /* قائمة الجوال */
  var menuBtn = $('#menu-toggle');
  var nav = $('#nav');
  if (menuBtn && nav) {
    menuBtn.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('open')) {
        nav.classList.remove('open');
        menuBtn.setAttribute('aria-expanded', 'false');
        menuBtn.focus();
      }
    });
  }

  /* لوحة البحث */
  var sBtn = $('#search-toggle');
  var sPanel = $('#search-panel');
  if (sBtn && sPanel) {
    sBtn.addEventListener('click', function () {
      var show = sPanel.hasAttribute('hidden');
      if (show) { sPanel.removeAttribute('hidden'); } else { sPanel.setAttribute('hidden', ''); }
      sBtn.setAttribute('aria-expanded', show ? 'true' : 'false');
      if (show) { var i = $('input[type="search"]', sPanel); if (i) i.focus(); }
    });
  }

  /* حجم الخط (بين ١٥ و٢٦ بكسل): --gfs للرئيسية والرأس والتذييل، و--fz للصفحات الداخلية (gmFont في inc/gm/front.php) */
  function curFont() {
    var v = parseFloat(getComputedStyle(doc).getPropertyValue('--gfs'));
    return isNaN(v) ? 18 : v;
  }
  function setFont(n) {
    n = Math.max(15, Math.min(26, n));
    if (window.gmFont) window.gmFont(n);
    store.set('bw-font', String(n));
    if (window.gmNavFit) window.gmNavFit();
    stick();
  }
  var fUp = $('#font-up'), fDown = $('#font-down');
  if (fUp) fUp.addEventListener('click', function () { setFont(curFont() + 1); });
  if (fDown) fDown.addEventListener('click', function () { setFont(curFont() - 1); });

  /* العودة للأعلى */
  var top = $('#to-top');
  if (top) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 700) top.removeAttribute('hidden'); else top.setAttribute('hidden', '');
    }, { passive: true });
    top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  /* الرأس ثابت في أعلى الشاشة: ارتفاعه للأعمدة الجانبية التي تثبت تحته */
  function stick() {
    var h = $('.gm-site-header');
    if (h) doc.style.setProperty('--stick', (getComputedStyle(h).position === 'sticky' ? Math.round($('.gm-bar', h).getBoundingClientRect().height) : 0) + 'px');
  }
  stick();
  window.addEventListener('resize', stick);
  window.addEventListener('load', stick);

  /* «جدول البث المباشر» في الرئيسية */
  var liveTimer = 0;
  function initSchedule() {
    clearInterval(liveTimer);
    var live = $('.gm-live-list');
    if (!live) return;
    var skew = +live.dataset.now - Date.now(), asked = {}; /* the server's clock: a visitor's wrong one says nothing false */
    function left(ms) {
      var m = Math.ceil(ms / 60000), h = Math.floor(m / 60);
      return h >= 24 ? '' : ' · بعد ' + (h ? h + ' س' + (m % 60 ? ' و' : '') : '') + (m % 60 || !h ? (m % 60) + ' د' : '');
    }
    function tick() {
      var now = Date.now() + skew;
      $$('li', live).forEach(function (li) {
        var s = +li.dataset.start, e = +li.dataset.end, w = $('.gm-live-when', li);
        if (now >= e) { li.remove(); return; }
        var on = li.dataset.yt ? li.dataset.live === '1' : now >= s;
        li.classList.toggle('on', on);
        w.textContent = on ? 'مباشر الآن' : w.dataset.t + (now < s ? left(s - now) : '');
        /* From five minutes before its time to thirty after, YouTube is asked (through the site) whether it has begun. */
        if (li.dataset.yt && !on && now > s - 300000 && now < s + 1800000 && !(asked[li.dataset.id] > now - 120000)) {
          asked[li.dataset.id] = now;
          fetch(live.dataset.status + (live.dataset.status.indexOf('?') >= 0 ? '&' : '?') + 'id=' + encodeURIComponent(li.dataset.id))
            .then(function (r) { return r.json(); }).then(function (d) {
              if (!d || !d.live) return;
              li.dataset.live = '1';
              var a = $('a.gm-btn', li);
              if (a && /^https:\/\/www\.youtube\.com\//.test(d.url || '')) a.href = d.url;
              tick();
            }).catch(function () {});
        }
      });
      if (!$('li', live)) { var sec = live.closest('section'); if (sec) sec.remove(); clearInterval(liveTimer); }
    }
    tick();
    if ($('li', live)) liveTimer = setInterval(tick, 30000);
  }
  initSchedule();
  window.addEventListener('tawhed:leave', function () { clearInterval(liveTimer); });

  /* البحث الحي: نتائج منسدلة أثناء الكتابة */
  var MARKS = '[\\u064B-\\u065F\\u0670\\u0640]*'; /* تشكيل وتطويل: لا يمنع المطابقة */
  function termsRe(q) {
    var parts = q.split(/\s+/).filter(Boolean).map(function (t) {
      return Array.prototype.map.call(t, function (ch) {
        return ch.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      }).join(MARKS);
    });
    return parts.length ? new RegExp('(' + parts.join('|') + ')', 'gi') : null;
  }
  function setHL(el, text, re) {
    el.textContent = '';
    if (!re) { el.textContent = text; return; }
    var last = 0, m;
    re.lastIndex = 0;
    while ((m = re.exec(text))) {
      if (m[0] === '') { re.lastIndex++; continue; }
      if (m.index > last) el.appendChild(document.createTextNode(text.slice(last, m.index)));
      var mk = document.createElement('mark');
      mk.textContent = m[0];
      el.appendChild(mk);
      last = m.index + m[0].length;
    }
    if (last < text.length) el.appendChild(document.createTextNode(text.slice(last)));
  }

  function initLive(form, n) {
    var cfg = (window.GM || {}).search;
    var input = $('input[type="search"]', form);
    var select = $('select', form);
    if (!input) return;

    var box = document.createElement('div');
    box.className = 'gm-live-results';
    box.id = 'live-box-' + n;
    box.hidden = true;
    var status = document.createElement('div');
    status.className = 'gm-live-status';
    status.setAttribute('role', 'status');
    var list = document.createElement('ul');
    list.id = 'live-list-' + n;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', 'نتائج البحث');
    box.appendChild(status);
    box.appendChild(list);
    form.appendChild(box);

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', list.id);

    var timer = null, ctrl = null, active = -1, cache = {}, shownKey = '';

    function options() { return $$('.gm-live-item', list); }

    list.addEventListener('mousemove', function (e) {
      var o = e.target.closest ? e.target.closest('.gm-live-item') : null;
      if (o) setActive(options().indexOf(o));
    });

    function open() {
      box.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }
    function close() {
      box.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      input.removeAttribute('aria-activedescendant');
      setActive(-1);
    }
    function setActive(i) {
      var opts = options();
      active = i;
      opts.forEach(function (o, k) {
        var on = k === i;
        o.classList.toggle('gm-is-active', on);
        o.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on) {
          input.setAttribute('aria-activedescendant', o.id);
          o.scrollIntoView({ block: 'nearest' });
        }
      });
      if (i < 0) input.removeAttribute('aria-activedescendant');
    }

    function allUrl(q, type) {
      var u = new URL(cfg.home, location.href);
      u.searchParams.set('s', q);
      if (type) u.searchParams.set('t', type);
      return u.toString();
    }

    function render(data, q, type) {
      var re = termsRe(q);
      list.innerHTML = '';
      active = -1;
      if (!data.items || !data.items.length) {
        status.className = 'gm-live-status';
        status.textContent = 'لا نتائج مطابقة لـ «' + q + '». جرّب كلمات أخرى أو غيّر القسم.';
        open();
        return;
      }
      status.className = 'gm-live-status';
      status.textContent = data.total_label + ' نتيجة';

      data.items.forEach(function (it, k) {
        var li = document.createElement('li');
        li.setAttribute('role', 'presentation');
        var a = document.createElement('a');
        a.className = 'gm-live-item';
        a.id = 'live-opt-' + n + '-' + k;
        a.href = it.url;
        a.setAttribute('role', 'option');
        a.setAttribute('aria-selected', 'false');

        var th = document.createElement('span');
        th.className = 'gm-live-thumb';
        if (it.thumb) {
          var img = document.createElement('img');
          img.src = it.thumb; img.alt = ''; img.loading = 'lazy';
          th.appendChild(img);
        } else if (it.video) {
          var vid = document.createElement('video');
          vid.src = it.video + '#t=0.5';
          vid.muted = true; vid.preload = 'metadata'; vid.setAttribute('playsinline', '');
          vid.tabIndex = -1; vid.setAttribute('aria-hidden', 'true');
          th.appendChild(vid);
        } else {
          th.innerHTML = it.icon; /* SVG موثوق من القالب */
        }

        var body = document.createElement('span');
        body.className = 'gm-live-body';
        var t = document.createElement('span'); t.className = 'gm-live-title'; setHL(t, it.title, re);
        body.appendChild(t);
        if (it.excerpt) {
          var ex = document.createElement('span'); ex.className = 'gm-live-ex'; setHL(ex, it.excerpt, re);
          body.appendChild(ex);
        }
        var mt = document.createElement('span'); mt.className = 'gm-live-meta'; mt.textContent = it.meta;
        body.appendChild(mt);

        a.appendChild(th);
        a.appendChild(body);
        li.appendChild(a);
        list.appendChild(li);
      });

      var li2 = document.createElement('li');
      li2.setAttribute('role', 'presentation');
      var all = document.createElement('a');
      all.className = 'gm-live-item gm-live-all';
      all.id = 'live-opt-' + n + '-all';
      all.href = allUrl(q, type);
      all.setAttribute('role', 'option');
      all.setAttribute('aria-selected', 'false');
      all.textContent = 'عرض كل النتائج ←';
      li2.appendChild(all);
      list.appendChild(li2);

      open();
    }

    function fetchResults(q, type, key) {
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      var mine = ctrl;
      var u = new URL(cfg.endpoint, location.href);
      u.searchParams.set('q', q);
      if (type) u.searchParams.set('type', type);
      fetch(u.toString(), { signal: mine.signal, headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
        .then(function (data) {
          if (mine !== ctrl) return;
          cache[key] = data;
          shownKey = key;
          render(data, q, type);
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          if (mine !== ctrl) return;
          list.innerHTML = '';
          status.className = 'gm-live-status';
          status.textContent = 'تعذّر جلب النتائج الآن. اضغط «بحث» لعرض النتائج كاملة.';
          open();
        });
    }

    function run() {
      clearTimeout(timer);
      var q = input.value.trim();
      var type = select ? select.value : '';
      if (q.length < (cfg.min || 2)) {
        if (ctrl) ctrl.abort();
        close();
        return;
      }
      var key = type + '|' + q;
      if (cache[key]) {
        if (ctrl) ctrl.abort();
        shownKey = key;
        render(cache[key], q, type);
        return;
      }
      status.className = 'gm-live-status gm-is-loading';
      status.textContent = 'جارٍ البحث';
      open();
      timer = setTimeout(function () { fetchResults(q, type, key); }, 250);
    }

    input.addEventListener('input', run);
    if (select) select.addEventListener('change', function () { if (input.value.trim()) run(); });

    input.addEventListener('focus', function () {
      var key = (select ? select.value : '') + '|' + input.value.trim();
      if (key === shownKey && list.children.length && input.value.trim().length >= (cfg.min || 2)) open();
    });

    input.addEventListener('keydown', function (e) {
      var opts = options();
      if (e.key === 'Escape') {
        if (!box.hidden) { close(); e.stopPropagation(); }
        return;
      }
      if (box.hidden && e.key === 'ArrowDown' && input.value.trim().length >= (cfg.min || 2)) { run(); e.preventDefault(); return; }
      if (box.hidden || !opts.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1 >= opts.length ? 0 : active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active <= 0 ? opts.length - 1 : active - 1); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); opts[active].click(); }
    });

    form.addEventListener('submit', function () { clearTimeout(timer); if (ctrl) ctrl.abort(); close(); });
    document.addEventListener('click', function away(e) {
      if (!form.isConnected) document.removeEventListener('click', away); /* the home page's form, left behind */
      else if (!form.contains(e.target)) close();
    });
    window.addEventListener('tawhed:enter', function shut() { if (form.isConnected) close(); else window.removeEventListener('tawhed:enter', shut); });
    form.addEventListener('focusout', function (e) {
      if (e.relatedTarget && !form.contains(e.relatedTarget)) close();
    });
  }

  if ((window.GM || {}).search && window.fetch && window.AbortController && window.URL) {
    var forms = 0;
    var initForms = function () {
      $$('.gm-search-form').forEach(function (f) { if (!$('.gm-live-results', f)) initLive(f, forms++); });
    };
    initForms();
    window.addEventListener('tawhed:enter', initForms);
  }

  /* The next page before it is put in (the parent's nav.js): the header stays, so its current item and its search words
     are taken from the header the new page came with. */
  window.addEventListener('tawhed:page', function (e) {
    var next = e.detail, fresh = $$('#nav a', next);
    $$('#nav a').forEach(function (a, i) {
      var href = a.getAttribute('href');
      var n = fresh[i] && fresh[i].getAttribute('href') === href ? fresh[i] : fresh.filter(function (x) { return x.getAttribute('href') === href; })[0];
      if (n && n.parentElement && a.parentElement) a.parentElement.className = n.parentElement.className;
      if (n && n.hasAttribute('aria-current')) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    ['input[name="s"]', 'select'].forEach(function (s) {
      var q = $('.gm-search-panel ' + s), nq = $('.gm-search-panel ' + s, next);
      if (q && nq) q.value = nq.value;
    });
  });

  /* A page opened without a reload: the menu and the search panel close, the page's own parts start. */
  window.addEventListener('tawhed:enter', function () {
    if (nav && nav.classList.contains('open')) { nav.classList.remove('open'); if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false'); }
    if (sPanel && !sPanel.hasAttribute('hidden')) { sPanel.setAttribute('hidden', ''); sBtn.setAttribute('aria-expanded', 'false'); }
    if (top && window.scrollY <= 700) top.setAttribute('hidden', '');
    initSchedule();
  });
})();
