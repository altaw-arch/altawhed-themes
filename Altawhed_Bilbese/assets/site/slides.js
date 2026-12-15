// Home page slider: data, rendering and behaviour, shared by the home page and the slider editor.
// Slides are edited in the dashboard (slider-editor.html in this preview) and saved; the home page reads them.
// Slide: { id, on, kicker, title, text, image, tone, btn1:{label,href}, btn2:{label,href}, from, to, source? }
window.TawhedSlides = (() => {
  const KEY = 'tawhed-slides-v1';
  const U = 'https://altawhed.net/wp-content/uploads/';
  // Default slides, all pointing at real content on the site.
  const DEFAULTS = [
    { id: 'sl-live', on: true, tone: 'burgundy', icon: 'ti-broadcast', kicker: 'بث مباشر · المنصة العلمية',
      title: 'شرح كتاب 200 سؤال وجواب في العقيدة', text: 'محاضرات المنصة العلمية تُبث مباشرة على قناة الموقع في تليجرام.',
      sheikh: 'الشيخ الدكتور محمد عبد العزيز', image: '', btn1: { label: 'تابع البث على تليجرام', href: 'https://t.me/altawhedneteg' }, btn2: { label: 'السلاسل العلمية', href: 'series-index.html' } },
    { id: 'sl-series', on: true, tone: 'dark', icon: 'ti-list-numbers', kicker: 'سلسلة علمية', source: { type: 'series', id: '96' },
      title: 'فاتحة الكتاب أحكام وآداب', text: 'دروس في معاني سورة الفاتحة وأحكام قراءتها، بالصوت والصورة.',
      sheikh: 'الشيخ الدكتور سيد عبد العال', image: U + '2024/10/878-55442-768x420.png', btn1: { label: 'ابدأ السلسلة', href: 'series.html?id=96' }, btn2: { label: 'كل السلاسل', href: 'series-index.html' } },
    { id: 'sl-mag', on: true, tone: 'green', icon: 'ti-news', kicker: 'مجلة التوحيد',
      title: 'مجلة التوحيد 1447 هـ', text: 'جميع أعداد مجلة التوحيد الصادرة عن المركز العام للجمعية متاحة للقراءة والتحميل بصيغة PDF.',
      image: U + '2025/08/1447-768x432.jpg', btn1: { label: 'تصفّح الأعداد', href: 'books.html' }, btn2: null },
    { id: 'sl-video', on: true, tone: 'dark', icon: 'ti-video', kicker: 'جديد المرئيات', source: { type: 'video', id: 'v12932' },
      title: 'فأما اليتيم فلا تقهر', text: 'مقطع عن حق اليتيم في الإسلام.', sheikh: 'الشيخ الدكتور سيد عبد العال',
      image: U + '2025/11/Screenshot-2025-11-04-112138-768x428.png', btn1: { label: 'شاهد الآن', href: 'index.html#v12932' }, btn2: { label: 'كل المرئيات', href: 'videos.html' } },
    { id: 'sl-kids', on: true, tone: 'green', icon: 'ti-mood-kid', kicker: 'للأطفال',
      title: 'براعم التوحيد', text: 'منصة هادفة للأطفال تعرض محتوى منضبطًا بدون موسيقى.',
      image: '', btn1: { label: 'زيارة المنصة', href: 'https://kids.altawhed.net/' }, btn2: null },
  ];
  const TONES = {
    burgundy: '#5A1414',
    green: '#0E4A2C',
    dark: '#3B0F0F',
  };
  // A slide's look, chosen per slide in «السلايدر» (slide.look). The defaults are the approved design, so a slide
  // saved before these choices existed looks exactly as it did.
  //   pos: where the text sits (start = right, center, end = left); valign: top / middle / bottom;
  //   mpos: the same on phones, chosen apart (owner's request, 9 Dec 2026); centred by default;
  //   btn: main button colour (a preset or #hex); btn2: second button style; fx: background motion or blur;
  //   shade: how dark the layer over the picture is; tint: that layer's colour.
  const LOOK = { pos: 'start', mpos: 'center', valign: 'middle', btn: 'gold', btn2: 'outline', fx: 'zoom', shade: 'medium', tint: 'dark' };
  const BTN = { gold: ['#C9A24A', '#1C1C1C', '#DDBB66'], white: ['#FFFFFF', '#7A1F1F', '#F3E6C4'], burgundy: ['#7A1F1F', '#FFFFFF', '#922828'], green: ['#1F6B45', '#FFFFFF', '#25804F'] };
  const TINT = { dark: '20,6,6', burgundy: '70,8,8', green: '6,40,24', black: '0,0,0' };
  const SHADE = { none: 0, light: .6, medium: .92, strong: .97 };
  const look = s => {
    const l = Object.assign({}, LOOK, s && s.look);
    for (const k in LOOK) if (typeof l[k] !== 'string') l[k] = LOOK[k];
    return l;
  };
  // A colour's text: dark on light buttons, white on dark ones.
  const ink = hex => { const n = parseInt(hex.slice(1), 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255; return (r * 299 + g * 587 + b * 114) / 1000 > 150 ? '#1C1C1C' : '#FFFFFF'; };
  // Inline custom properties for one slide: button colours and the layer over the picture (wide and phone).
  function lookVars(s) {
    const l = look(s), out = [];
    const preset = BTN[l.btn], hex = /^#[0-9a-f]{6}$/i.test(l.btn) ? l.btn : '';
    const [bg, fg, hv] = preset || (hex ? [hex, ink(hex), hex] : BTN.gold);
    out.push(`--b1bg:${bg}`, `--b1fg:${fg}`, `--b1hv:${hv}`);
    if (s.image) {
      const t = TINT[l.tint] || TINT.dark, a = SHADE[l.shade] ?? SHADE.medium, c = x => `rgba(${t},${+(a * x).toFixed(3)})`;
      const wide = l.pos === 'center' ? `radial-gradient(ellipse at center,${c(.85)} 0%,${c(.6)} 100%)`
        : `linear-gradient(${l.pos === 'end' ? 90 : 270}deg,${c(1)} 0%,${c(.78)} 45%,${c(.16)} 100%)`;
      out.push(`--sh:${wide}`, `--shm:linear-gradient(0deg,${c(1)} 0%,${c(.87)} 55%,${c(.67)} 100%)`);
    }
    return out.join(';');
  }

  const load = () => { try { return JSON.parse(localStorage.getItem(KEY)) || DEFAULTS; } catch (_) { return DEFAULTS; } };
  const save = slides => localStorage.setItem(KEY, JSON.stringify(slides));
  const reset = () => localStorage.removeItem(KEY);
  const today = () => new Date().toISOString().slice(0, 10);
  // Shown on the home page: switched on, and within its date range if it has one.
  const live = slides => slides.filter(s => s.on && (!s.from || s.from <= today()) && (!s.to || s.to >= today()));

  const style = document.createElement('style');
  style.textContent = `
  /* The phone layout follows the slider's own width (a container), not the screen's: the same rules then draw the
     dashboard's phone preview (manage-slider.js). */
  .hero{position:relative;border-radius:22px;overflow:hidden;background:#2A0A0A;color:#fff;isolation:isolate;font-family:Cairo,sans-serif;user-select:none;touch-action:pan-y;container:tw-hero/inline-size}
  .hero .stage{position:relative;height:clamp(280px,27vw,360px)}
  .hero .sl{position:absolute;inset:0;opacity:0;visibility:hidden;transition:opacity .7s ease,visibility .7s}
  .hero .sl.on{opacity:1;visibility:visible;z-index:1}
  .hero .bg{position:absolute;inset:0;background-size:cover;background-position:center;transform:scale(1.06);transition:transform 7s ease-out}
  .hero .sl.on .bg{transform:scale(1)}
  /* The layer reaches 2px past the edges (the slider clips it), as the zoomed picture does: on a slider whose width is not
     a whole number of pixels, the last pixel column showed the picture half covered, a thin light line (owner saw it). */
  .hero .shade{position:absolute;inset:-2px;background:var(--sh)}
  .hero .tex{position:absolute;inset:-2px;opacity:.13;background:radial-gradient(circle at 50% 50%,transparent 0 46%,#C9A24A 47% 49%,transparent 50%) 0 0/64px 64px}
  /* The text keeps clear of the arrows (14px from the edge, 44px wide) on either side. */
  .hero .ct{position:absolute;top:0;bottom:44px;right:0;display:flex;flex-direction:column;justify-content:center;padding:18px 76px;box-sizing:border-box;width:min(100%,732px);gap:8px}
  .hero .sl.p-end .ct{right:auto;left:0}
  .hero .sl.p-center .ct{left:0;margin-inline:auto;align-items:center;text-align:center}
  .hero .sl.p-center .kick{align-self:center}.hero .sl.p-center .btns{justify-content:center}.hero .sl.p-center p{margin-inline:auto}
  .hero .sl.p-end .ct{align-items:flex-end}.hero .sl.p-end .kick{align-self:flex-end}.hero .sl.p-end .btns{justify-content:flex-end}
  .hero .sl.v-top .ct{justify-content:flex-start;padding-top:30px}
  .hero .sl.v-bottom .ct{justify-content:flex-end;padding-bottom:6px}
  /* Background effects: zoom (the approved default), a slow drift, a still blur, or none. */
  .hero .sl.fx-pan .bg{transform:scale(1.12);transition:none}
  .hero .sl.fx-pan.on .bg{animation:twPan 16s ease-in-out infinite alternate}
  @keyframes twPan{from{transform:scale(1.12) translateX(3%)}to{transform:scale(1.12) translateX(-3%)}}
  .hero .sl.fx-blur .bg{filter:blur(7px);transform:scale(1.1);transition:none}
  .hero .sl.fx-none .bg{transform:none;transition:none}
  @media(prefers-reduced-motion:reduce){.hero .bg{transition:none!important;animation:none!important}}
  .hero .kick{display:inline-flex;align-items:center;gap:7px;align-self:flex-start;background:rgba(255,255,255,.14);border:.5px solid rgba(255,255,255,.28);padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;color:#F3E6C4;backdrop-filter:blur(6px)}
  .hero .kick i{color:#E9C96A;font-size:16px}
  .hero h2{margin:0;font-family:Cairo,sans-serif;font-size:clamp(22px,2.5vw,34px);line-height:1.45;font-weight:700;color:#fff;text-shadow:0 2px 14px rgba(0,0,0,.25)}
  .hero p{margin:0;font-size:clamp(14px,1.3vw,16px);line-height:1.9;color:#F1E9D2;max-width:520px}
  .hero .who{display:inline-flex;align-items:center;gap:8px;font-size:14px}
  .hero .who .av{width:34px;height:34px;border-radius:50%;background:#3B0F0F;color:#E9D9A6;font-size:11px;display:inline-flex;align-items:center;justify-content:center;border:2px solid #E9C96A;flex:none}
  .hero .who .sk-t,.hero .who .sk-r{color:rgba(255,255,255,.75)}.hero .who .sk-n{color:#E9C96A}
  .hero .btns{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
  .hero .btns a{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;border-radius:12px;font-weight:700;font-size:14px;text-decoration:none;transition:background-color .15s,color .15s,border-color .15s}
  .hero .b1{background:var(--b1bg,#C9A24A);color:var(--b1fg,#1C1C1C);border:1px solid var(--b1bg,#C9A24A)}
  .hero .b1:hover{background:var(--b1hv,#DDBB66);border-color:var(--b1hv,#DDBB66);filter:brightness(1.06)}
  .hero .b2{background:rgba(255,255,255,.10);color:#fff;border:1px solid rgba(255,255,255,.5)}
  .hero .b2:hover{background:#fff;color:#7A1F1F;border-color:#fff}
  .hero .sl.b2-glass .b2{background:rgba(255,255,255,.2);border-color:rgba(255,255,255,.22);backdrop-filter:blur(8px)}
  .hero .sl.b2-white .b2{background:#fff;color:#7A1F1F;border-color:#fff}
  .hero .sl.b2-white .b2:hover{background:#F3E6C4;border-color:#F3E6C4}
  .hero .arr{position:absolute;top:50%;transform:translateY(-50%);z-index:3;width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.35);background:rgba(0,0,0,.25);color:#fff;font-size:22px;display:flex;align-items:center;justify-content:center;cursor:pointer;backdrop-filter:blur(6px)}
  .hero .arr:hover,.hero .arr:focus-visible{background:#fff;border-color:#fff;color:var(--burgundy,#7A1F1F)} /* white on hover (owner's request), as the pause button */
  .hero .arr.prev{right:14px}.hero .arr.next{left:14px}
  /* Small dots: translucent white with a thin dark ring, so they show on light and dark pictures alike (0.6.8);
     the current one is a lit white pill that fills with the time on the slide. */
  .hero .dots{position:absolute;z-index:3;bottom:14px;right:0;left:0;display:flex;justify-content:center;align-items:center;gap:8px}
  .hero .dot{all:unset;cursor:pointer;width:8px;height:8px;border-radius:8px;background:rgba(255,255,255,.55);box-shadow:0 0 0 1px rgba(0,0,0,.28),0 1px 3px rgba(0,0,0,.35);transition:width .3s,background-color .3s,box-shadow .3s;position:relative;overflow:hidden}
  .hero .dot .lb{display:none}
  .hero .dot .tr{position:absolute;inset:0;background:none}
  .hero .dot .tr i{display:block;height:100%;width:0;background:#fff}
  .hero .dot:hover{background:rgba(255,255,255,.9)}
  .hero .dot.on{width:28px;background:#fff;box-shadow:0 0 0 1px rgba(0,0,0,.2),0 1px 3px rgba(0,0,0,.35)}
  .hero .dot.on .tr i{background:rgba(0,0,0,.18)}
  .hero .dot.done .tr i{width:0}
  .hero .dot:not(.on) .tr i{width:0 !important}
  .hero .pause{position:absolute;z-index:3;top:14px;left:14px;width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,255,255,.3);background:rgba(0,0,0,.25);color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px}
  .hero .pause:hover{background:#fff;color:#7A1F1F}
  @media(max-width:700px){.hero{border-radius:16px}}
  .tsl-preview .hero.as-phone{border-radius:16px}
  @container tw-hero (max-width:680px){
    .hero .stage{height:340px}
    /* The picture fills the slider on phones (owner's request): a YouTube 4:3 picture is drawn at least 605px wide,
       so its 16:9 part (9/16 of the width = 340px, the slider's height) covers the box and its black bars fall outside. */
    .hero .bg.ytbars{background-size:max(100%,605px) auto}
    .hero .ct{padding:16px 18px;inset:0 0 34px 0;width:auto}
    .hero .sl.p-end .ct,.hero .sl.p-center .ct{right:0;left:0}
    /* The text's place on phones is its own choice (mpos), whatever it is on wide screens. */
    .hero .sl.m-start .ct{align-items:flex-start;text-align:start}.hero .sl.m-start .kick{align-self:flex-start}.hero .sl.m-start .btns{justify-content:flex-start}.hero .sl.m-start p{margin-inline:0}
    .hero .sl.m-center .ct{align-items:center;text-align:center}.hero .sl.m-center .kick{align-self:center}.hero .sl.m-center .btns{justify-content:center}.hero .sl.m-center p{margin-inline:auto}
    .hero .sl.m-end .ct{align-items:flex-end;text-align:end}.hero .sl.m-end .kick{align-self:flex-end}.hero .sl.m-end .btns{justify-content:flex-end}.hero .sl.m-end p{margin-inline:0}
    .hero .sl.v-top .ct{padding-top:56px}
    .hero p{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
    /* The text spans the whole width on phones, so the layer covers the whole image. */
    .hero .shade{background:var(--shm)}
    .hero .arr{display:none}
  }`;
  document.head.appendChild(style);

  // The classes a slide's look adds to its .sl box (position, effect, second button).
  const lookClass = s => { const l = look(s); return `p-${l.pos} m-${l.mpos} v-${l.valign} fx-${l.fx} b2-${l.btn2}`; };
  // Slide fields are plain text as typed in the dashboard (and links as saved), so every one is escaped here:
  // a « " » or « & » in a title must not break the markup or an attribute. Callers pass raw values.
  const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  // whoHTML: the sheikh line as the caller builds it, already HTML (the dashboard preview has its own sheikh data).
  function slideHTML(s, { whoHTML = null } = {}) {
    const bg = s.image ? `background-image:url('${esc(s.image)}')` : `background:${TONES[s.tone] || TONES.dark}`;
    const S = window.TawhedSheikhs;
    // The layer over the picture is darkest on the side of the text (lookVars); the slide's box carries its variables.
    // YouTube's 4:3 pictures (hqdefault, sddefault, 0.jpg) carry black bars above and below the 16:9 picture: marked,
    // so a narrow slider (phones) enlarges them until the bars fall outside (below). Wide sliders crop them anyway.
    const bars = /\/\/i\d?\.ytimg\.com\/vi(_webp)?\/[^/]+\/(hqdefault|sddefault|0)\.(jpg|webp)/i.test(String(s.image || '')) ? ' ytbars' : '';
    return `<div class="bg${bars}" style="${bg}"></div>${s.image ? '<div class="shade"></div>' : '<div class="tex"></div>'}
      <div class="ct">
        ${s.kicker ? `<span class="kick">${s.icon ? `<i class="ti ${esc(s.icon)}" aria-hidden="true"></i>` : ''}${esc(s.kicker)}</span>` : ''}
        <h2>${esc(s.title)}</h2>
        ${whoHTML !== null ? whoHTML : s.sheikh && S ? `<span class="who"><span class="av" data-sheikh="${esc(s.sheikh)}"></span><span>${S.displayHTML(s.sheikh)}</span></span>` : ''}
        ${s.text ? `<p>${esc(s.text)}</p>` : ''}
        <div class="btns">
          ${s.btn1 && s.btn1.label ? `<a class="b1" href="${esc(s.btn1.href || '#')}">${esc(s.btn1.label)}<i class="ti ti-arrow-left" aria-hidden="true"></i></a>` : ''}
          ${s.btn2 && s.btn2.label ? `<a class="b2" href="${esc(s.btn2.href || '#')}">${esc(s.btn2.label)}</a>` : ''}
        </div>
      </div>`;
  }

  // Builds an interactive slider inside `host`. Returns { go, destroy }.
  function mount(host, slides, { interval = 7000, autoplay = true } = {}) {
    if (!slides.length) { host.innerHTML = ''; host.style.display = 'none'; return { go() {}, destroy() {} }; }
    host.style.display = '';
    host.classList.add('hero');
    host.setAttribute('role', 'region'); host.setAttribute('aria-roledescription', 'carousel'); host.setAttribute('aria-label', 'أبرز المحتوى');
    host.innerHTML = `<div class="stage">${slides.map((s, k) => `<div class="sl ${lookClass(s)}" style="${lookVars(s)}" role="group" aria-roledescription="slide" aria-label="${k + 1} من ${slides.length}">${slideHTML(s)}</div>`).join('')}</div>
      ${slides.length > 1 ? `<button class="arr prev" aria-label="الشريحة السابقة"><i class="ti ti-chevron-right"></i></button>
      <button class="arr next" aria-label="الشريحة التالية"><i class="ti ti-chevron-left"></i></button>
      <button class="pause" aria-label="إيقاف التقليب"><i class="ti ti-player-pause"></i></button>
      <div class="dots">${slides.map((s, k) => `<button class="dot" data-k="${k}" aria-label="الشريحة ${k + 1}: ${esc(s.title)}"><span class="lb">${esc(s.kicker || s.title)}</span><span class="tr"><i></i></span></button>`).join('')}</div>` : ''}`;
    window.TawhedSheikhs && TawhedSheikhs.hydrate(host);
    const els = host.querySelectorAll('.sl'), dots = host.querySelectorAll('.dot');
    let i = 0, raf = 0, paused = !autoplay, hover = false, elapsed = 0;
    function go(k) {
      i = (k + slides.length) % slides.length; elapsed = 0;
      els.forEach((e, n) => e.classList.toggle('on', n === i));
      dots.forEach((d, n) => { d.classList.toggle('on', n === i); d.classList.toggle('done', n < i); d.querySelector('i').style.width = n < i ? '100%' : '0'; });
    }
    // Time only runs while the slider is not paused or hovered, so the progress bar is honest.
    let last = performance.now();
    function loop(now) {
      // The site swaps pages without reloading (nav.js): once Home is left, its slider is detached and the loop ends.
      if (!host.isConnected) return;
      const dt = now - last; last = now;
      if (!paused && !hover && slides.length > 1) {
        elapsed += dt;
        const p = Math.min(1, elapsed / interval);
        dots[i] && (dots[i].querySelector('i').style.width = (p * 100) + '%');
        if (p >= 1) go(i + 1);
      }
      raf = requestAnimationFrame(loop);
    }
    host.addEventListener('click', e => {
      if (e.target.closest('.prev')) go(i - 1);
      if (e.target.closest('.next')) go(i + 1);
      const d = e.target.closest('.dot'); if (d) go(+d.dataset.k);
      const pz = e.target.closest('.pause');
      if (pz) { paused = !paused; pz.innerHTML = `<i class="ti ti-player-${paused ? 'play' : 'pause'}"></i>`; pz.setAttribute('aria-label', paused ? 'تشغيل التقليب' : 'إيقاف التقليب'); }
    });
    host.addEventListener('mouseenter', () => hover = true);
    host.addEventListener('mouseleave', () => hover = false);
    host.addEventListener('focusin', () => hover = true);
    host.addEventListener('focusout', () => hover = false);
    host.tabIndex = 0;
    host.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') go(i + 1); if (e.key === 'ArrowRight') go(i - 1); });
    // Swipe (RTL: swipe left = next).
    let sx = null;
    host.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') sx = e.clientX; });
    host.addEventListener('pointerup', e => { if (sx === null) return; const dx = e.clientX - sx; sx = null; if (Math.abs(dx) > 40) go(dx < 0 ? i + 1 : i - 1); });
    go(0);
    raf = requestAnimationFrame(loop);
    return { go, destroy() { cancelAnimationFrame(raf); } };
  }

  return { DEFAULTS, TONES, LOOK, BTN, load, save, reset, live, look, lookClass, lookVars, slideHTML, mount };
})();
