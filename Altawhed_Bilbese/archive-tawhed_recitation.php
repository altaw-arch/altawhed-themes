<?php
/* Ported from the approved prototype page recitations.html by port.js. Edit the prototype and re-run the port, or edit here and keep both in step. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<style>
.lhead{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.lhead h1{margin:0;font-size:26px}
.lhead p{margin:2px 0 0;font-size:13px;color:var(--ink-2)}
.filters-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;position:relative;z-index:5}
.filters-row>*{flex:1 1 200px;min-width:0}
.filters-row .tcb-btn{min-width:0}
.lsearch{display:flex;align-items:center;gap:6px;background:#fff;border:.5px solid var(--line);border-radius:10px;padding:0 10px;height:38px;flex:1.4 1 240px;min-width:0}
.lsearch i{color:var(--ink-2)}
.lsearch input{border:0;outline:none;flex:1;font-family:Cairo;font-size:13px;background:none;min-width:0}
@media(max-width:560px){.filters-row .lsearch{flex:1 1 100%}.filters-row>div{flex:1 1 calc(50% - 4px)}.filters-row .tcb-btn .lab{display:none}}
.empty{padding:30px 16px;text-align:center;color:var(--ink-2);font-size:14px}
.sec-h{display:flex;align-items:center;gap:8px;margin:22px 0 12px;font-size:18px;color:var(--burgundy)}
.sec-h i{color:var(--gold);font-size:20px}
.sec-h a{margin-inline-start:auto;font-size:13px;color:var(--green);font-weight:600}
/* The narrations (shown only when one other than حفص exists), and a recitation's narration in its row. */
.rw-chips{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 12px}
.rw-chips[hidden]{display:none}
.rw-chips button{font-family:Cairo;font-size:13px;font-weight:700;padding:5px 14px;border-radius:999px;border:.5px solid var(--line);background:#fff;color:var(--ink-2);cursor:pointer}
.rw-chips button:hover{border-color:var(--gold)}
.rw-chips button.on{background:var(--green);border-color:var(--green);color:#fff}
.tr .rw{display:inline-flex;align-items:center;padding:0 9px;border-radius:999px;background:var(--p-sand, #F7F3EA);border:.5px solid var(--line);font-size:11.5px;font-weight:700;color:var(--burgundy)}
.sec-h[hidden],.tracks[hidden]{display:none}
/* Sheikh cards */
.sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}
@media(max-width:560px){.sgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
.scard{background:#fff;border:.5px solid var(--line);border-radius:16px;padding:18px 12px 14px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:6px;transition:border-color .15s,transform .15s,box-shadow .15s}
.scard:hover{border-color:var(--gold);transform:translateY(-3px);box-shadow:0 10px 22px rgba(var(--deep-rgb, 59,15,15),.10)}
.scard .ph{width:86px;height:86px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:22px;display:flex;align-items:center;justify-content:center;border:3px solid #fff;box-shadow:0 0 0 2px var(--gold)}
.scard .nm{font-size:14.5px;font-weight:700;line-height:1.5;margin-top:6px}
.scard .st{font-size:12px;color:var(--ink-2)}
.scard .go{margin-top:6px;font-size:12px;font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
/* Audio rows */
.tracks{background:#fff;border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.tr{display:flex;align-items:center;gap:12px;padding:11px 16px;border-bottom:.5px solid var(--p-sand, #EFE9DC);transition:background .15s}
.tr:last-child{border-bottom:0}
.tr:hover{background:var(--cream-l, #FBF8F1)}
.tr.now{background:var(--p-sand, #F6EFDD)}
.tr .num{width:24px;text-align:center;font-size:12px;color:var(--ink-2);flex:none}
.tr .pb{width:40px;height:40px;border-radius:50%;border:0;background:var(--burgundy);color:#fff;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex:none}
.tr.now .pb{background:var(--gold);color:#1C1C1C}
.tr .tt{flex:1;min-width:0}
.tr .tt b{display:block;font-size:14.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tr .who{display:flex;align-items:center;gap:7px;font-size:12.5px;margin-top:2px;flex-wrap:wrap}
.tr .who a.ser{font-size:11.5px;color:#fff;background:var(--ser-bg,var(--green));padding:1px 9px;border-radius:20px}
.tr .who a.ser:hover{background:var(--ser-hb,var(--gold,#C9A24A));color:var(--ser-hc,#2A1E05);filter:var(--ser-hf,none)}.tr .who a.ser i{color:inherit}
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}
.tr .eq{display:none;align-items:flex-end;gap:2px;height:14px;margin-inline-start:4px}
.tr.now.playing .eq{display:inline-flex}
.tr .eq i{width:3px;background:var(--green);animation:eq .9s ease-in-out infinite}
.tr .eq i:nth-child(2){animation-delay:.2s}.tr .eq i:nth-child(3){animation-delay:.4s}
@keyframes eq{0%,100%{height:4px}50%{height:14px}}
.tr .acts{display:flex;gap:4px}
.tr .acts a,.tr .acts button{width:34px;height:34px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer}
.tr .acts a:hover,.tr .acts button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
@media(max-width:560px){.tr{padding:10px 12px;gap:9px}.tr .acts .hide-sm{display:none}}
/* Series cards */
.sergrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}
.sercard{background:#fff;border:.5px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.sercard:hover{border-color:var(--gold);transform:translateY(-2px)}
.sercard .top{background:linear-gradient(0deg,rgba(var(--night-rgb, 20,6,6),.88) 0%,rgba(var(--night-rgb, 20,6,6),.35) 70%,rgba(var(--night-rgb, 20,6,6),.15) 100%),var(--img,var(--p-burgundy-d, #5A1414));background-size:cover;background-position:center;color:#fff;padding:16px 14px;min-height:130px;display:flex;align-items:flex-end;position:relative}
.sercard .top i{position:absolute;top:12px;left:12px;font-size:22px;color:var(--gold-l, #E9C96A)}
.sercard .top b{font-size:15.5px;line-height:1.55}
.sercard .bot{padding:10px 14px;display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--ink-2)}
.sercard .bot .play{margin-inline-start:auto;display:inline-flex;align-items:center;gap:5px;background:var(--burgundy);color:#fff;border-radius:20px;padding:4px 12px;font-weight:700;font-size:12px}
.sercard:hover .bot .play{background:var(--green)}
.sercard.empty-s .bot .play{background:var(--p-line, #E7E0D0);color:var(--ink-2)}
/* Tabs (solid, light) */
.tabs{display:flex;gap:6px;margin:6px 0 14px;border-bottom:.5px solid var(--line)}
.tabs button{all:unset;cursor:pointer;padding:9px 14px;font-size:14px;font-weight:600;color:var(--ink-2);border-bottom:3px solid transparent;margin-bottom:-.5px}
.tabs button:hover{color:var(--burgundy)}
.tabs button.on{color:var(--burgundy);border-bottom-color:var(--burgundy)}
.tabs .n{font-size:11px;background:var(--sand);color:var(--ink-2);border-radius:20px;padding:0 7px;margin-inline-start:4px}

.reciters{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px;margin-bottom:6px}
.rc{display:flex;align-items:center;gap:12px;background:#fff;border:.5px solid var(--line);border-radius:14px;padding:12px;cursor:pointer;transition:border-color .15s,background .15s}
.rc:hover{border-color:var(--gold);background:var(--cream-l, #FBF6EA)}
.rc.on{border-color:var(--green);background:var(--green-t, #EAF3EE)}
.rc .ph{width:52px;height:52px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:15px;flex:none;border:2px solid #fff;box-shadow:0 0 0 1.5px var(--gold)}
.rc b{display:block;font-size:14px;line-height:1.5}
.rc small{font-size:12px;color:var(--ink-2)}
.surahs{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px}
.su{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;background:#fff;border:.5px solid var(--line);border-radius:12px;padding:9px 10px;font-size:13.5px;color:#A8A29A;cursor:default}
.su .n{width:30px;height:30px;border-radius:8px;background:var(--p-sand, #F4F1EA);color:#A8A29A;display:flex;align-items:center;justify-content:center;font-size:12px;flex:none;transform:rotate(45deg)}
.su .n span{transform:rotate(-45deg)}
.su.has{color:var(--ink);cursor:pointer;border-color:var(--gold-t, #E6D3A3)}
.su.has .n{background:var(--burgundy);color:#fff}
.su.has:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.su.has:hover .n{background:var(--gold);color:#1C1C1C}
.su.now{background:var(--green-t, #EAF3EE);border-color:var(--green);color:var(--green);font-weight:700}
.su.now .n{background:var(--green);color:#fff}
/* «المصحف المرتّل»: the chosen reciter's player, in the page (owner's request, 11 Dec 2026): a light card like the
   site's cards, burgundy for the controls, gold for the accents. */
#mzPick[hidden]{display:none}
.mz{background:#fff;border:.5px solid var(--line,#E7E0D0);border-radius:18px;padding:16px 18px 12px;margin:0 0 6px;display:grid;gap:10px;color:var(--ink,#1F2328);box-shadow:0 8px 22px rgba(59,15,15,.06);position:relative;overflow:hidden}
.mz::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,var(--gold,#C9A24A),var(--burgundy,#7A1F1F))}
.mz[hidden]{display:none}
.mz button{font-family:inherit;border:0;background:none;color:var(--burgundy,#7A1F1F);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0}
.mz-top{display:flex;align-items:center;gap:14px;min-width:0}
.mz-ph{width:64px;height:64px;border-radius:50%;flex:none;background:var(--burgundy,#7A1F1F);color:#E9D9A6;display:flex;align-items:center;justify-content:center;font-size:18px;border:2px solid #fff;box-shadow:0 0 0 2px var(--gold,#C9A24A);overflow:hidden}
.mz-ph img{width:100%;height:100%;object-fit:cover}
.mz-tx{min-width:0;flex:1;display:flex;flex-direction:column;gap:2px}
.mz-tx b{font-size:18px;line-height:1.5;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--ink,#1F2328)}
.mz-tx > span{font-size:13px;line-height:1.5;overflow:hidden;text-overflow:ellipsis}
.mz-tx small{display:block;margin-top:2px;color:var(--ink-2,#6B6B6B);font-size:12.5px;line-height:1.6;white-space:normal}
.mz .mz-sp{min-width:42px;height:30px;border-radius:8px;background:var(--sand,#F4EEE0);color:var(--ink-2,#4B5563);font-size:12px;font-weight:700;flex:none}
.mz .mz-sp:hover{background:#EFE5CC}
.mz-bar{display:flex;align-items:center;gap:10px;font-size:12px;color:var(--ink-2,#6B6B6B)}
.mz-bar input{flex:1;min-width:0;accent-color:var(--burgundy,#7A1F1F);height:4px;cursor:pointer}
.mz-bar input:disabled{opacity:.45;cursor:default}
.mz-ctl{display:flex;align-items:center;justify-content:center;gap:14px}
.mz .mz-ctl button{width:40px;height:40px;border-radius:50%;font-size:21px}
.mz .mz-ctl button:hover:not(:disabled){background:#FBF6EA}
.mz .mz-ctl button:disabled{color:#C9C2B6;cursor:default}
.mz .mz-ctl .mz-pp{width:54px;height:54px} /* its look: the site's one play mark (ui.css) */
.mz-cont{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:6px;font-size:12.5px;font-weight:600;color:var(--green,#1F6B45);cursor:pointer;user-select:none}
.mz-cont input{accent-color:var(--green,#1F6B45);margin:0;cursor:pointer}
.mz-cont span{color:var(--ink-2,#6B6B6B);font-weight:400}
/* «تسجيلات السورة» (owner, 12 Dec 2026): a surah recorded more than once has a button beside the speed, with their number;
   it opens the list of them under the title. */
.mz .mz-rb{gap:4px;padding:0 9px}
.mz .mz-rb[hidden]{display:none}
.mz .mz-rb[aria-expanded="true"]{background:var(--burgundy,#7A1F1F);color:#fff}
.su-c{margin-inline-start:auto;min-width:20px;height:20px;padding:0 6px;box-sizing:border-box;border-radius:10px;background:var(--sand,#F4EEE0);color:var(--ink-2,#6B6B6B);font-size:11px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;flex:none}
.su.has:hover .su-c,.su.now .su-c{background:rgba(255,255,255,.85);color:var(--ink,#1F2328)}
@media(max-width:560px){.mz{padding:14px 12px 10px;border-radius:16px}.mz-ph{width:52px;height:52px}.mz-tx b{font-size:16px}.mz-ctl{gap:4px}.mz .mz-ctl button{width:38px;height:38px}.mz .mz-ctl .mz-pp{width:50px;height:50px}}
.legend{display:flex;gap:14px;font-size:12.5px;color:var(--ink-2);margin:-4px 0 10px;flex-wrap:wrap}
.legend span{display:inline-flex;align-items:center;gap:6px}
.legend i{width:12px;height:12px;border-radius:3px;display:inline-block}
</style>
<div class="wrap">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">تلاوات</span></div>
  <div class="lhead"><div><h1>تلاوات</h1><p id="count"></p></div></div>
  <div class="filters-row" id="mzPick"><div id="fReciter"></div><div id="fRiwaya" hidden></div><div id="fKhatma" hidden></div></div>
  <section class="mz" id="mz" aria-label="المصحف المرتّل" hidden>
    <div class="mz-top"><span class="mz-ph" id="mzPh"></span><div class="mz-tx"><b id="mzT"></b><span id="mzS"></span></div><button type="button" class="mz-sp mz-rb" data-m="recs" id="mzRb" aria-expanded="false" aria-haspopup="menu" hidden><i class="ti ti-stack-2" aria-hidden="true"></i><span id="mzRn"></span></button><button type="button" class="mz-sp" data-m="sp" id="mzSp" dir="ltr" aria-label="سرعة التشغيل">1×</button></div>
    <div class="mz-bar" dir="ltr"><span id="mzCur">0:00</span><input type="range" id="mzPos" min="0" max="1000" value="0" aria-label="موضع التشغيل"><span id="mzDur">0:00</span></div>
    <div class="mz-ctl">
      <button type="button" data-m="prev" aria-label="السورة السابقة" title="السورة السابقة"><i class="ti ti-player-skip-forward"></i></button>
      <button type="button" data-m="back" aria-label="رجوع 15 ثانية"><i class="ti ti-rewind-backward-15"></i></button>
      <button type="button" class="mz-pp" data-m="pp" id="mzPP" aria-label="تشغيل"><i class="ti ti-player-play"></i></button>
      <button type="button" data-m="fwd" aria-label="تقديم 15 ثانية"><i class="ti ti-rewind-forward-15"></i></button>
      <button type="button" data-m="next" aria-label="السورة التالية" title="السورة التالية"><i class="ti ti-player-skip-back"></i></button>
    </div>
    <label class="mz-cont"><input type="checkbox" id="mzCont"><i class="ti ti-repeat" aria-hidden="true"></i>تلاوة متصلة<span id="mzNext"></span></label>
  </section>
  <h2 class="sec-h"><i class="ti ti-book-2"></i>سور القارئ</h2>
  <div class="filters-row"><label class="lsearch"><i class="ti ti-search"></i><input id="q" placeholder="ابحث عن سورة أو رقمها"></label></div>
  <div class="surahs" id="surahs"></div>
  <h2 class="sec-h" id="mixH"><i class="ti ti-playlist"></i>تلاوات منوعة</h2>
  <div class="tracks" id="mixed"></div>
  <h2 class="sec-h" id="duaH"><i class="ti ti-pray"></i>أدعية</h2>
  <div class="tracks" id="duas"></div>
</div>
<?php
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {


const arCount = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : (n % 100 >= 3 && n % 100 <= 10) ? n + ' ' + few : n + ' ' + many;
const S = TawhedSheikhs, A = TawhedAudio, D = TawhedAudioData, $ = id => document.getElementById(id);
const norm = s => (s || '').replace(/[\u064B-\u0652\u0670\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
const seriesCount = sh => D.SERIES.filter(s => s.sheikh === sh).length;
const sheikhAudio = sh => D.SERIES.filter(s => s.sheikh === sh).flatMap(s => s.lessons).length + D.SINGLES.filter(x => x.sheikh === sh).length;
const sheikhUrl = sh => 'sheikh-audio.html?s=' + encodeURIComponent(sh);
const trackOf = x => ({ id: x.id, src: x.mp3, title: x.t, sheikh: x.sheikh || x.reciter });

// One audio row. opts.num shows the lesson number, opts.series links the series it belongs to.
function rowHTML(x, opts = {}) {
  const s = x.series && D.SERIES.find(z => z.id === x.series);
  return `<div class="tr" data-id="${x.id}">
    ${opts.num ? `<span class="num">${x.n}</span>` : ''}
    <button class="pb" aria-label="تشغيل ${x.t}"><i class="ti ti-player-play"></i></button>
    <div class="tt">${TawhedNew.title(x, x.reciter ? 'recit' : 'audio', `<b>${x.t}</b>`)}<div class="who">${opts.noSheikh || window.TAWHED_ONE ? '' : `<span class="mini" data-sheikh="${String(x.sheikh || x.reciter || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"></span><span>${S.displayHTML(x.sheikh || x.reciter)}</span>`}${x.riwaya ? `<span class="rw">${TawhedRecs.esc(x.riwaya)}</span>` : ''}
      ${s && !opts.num ? `<a class="ser" href="series.html?id=${s.id}" title="سلسلة: ${String(s.title).replace(/&/g, '&amp;').replace(/"/g, '&quot;')}"><i class="ti ti-stack-2" aria-hidden="true"></i>${s.title}</a>` : ''}${x.dur && window.TawhedDur ? `<span class="dur"><i class="ti ti-clock"></i>${TawhedDur(x.dur)}</span>` : ''}${TawhedVw(x, x.mp3 ? 'p' : 'v', { cls: 'dur' })}<span class="eq" aria-hidden="true"><i></i><i></i><i></i></span></div></div>
    <div class="acts">
      ${x.yt ? `<a class="hide-sm" href="series.html?id=${x.series}&n=${x.n}&watch=1" aria-label="مشاهدة"><i class="ti ti-video"></i></a>` : ''}
      <a href="${window.TawhedDL ? TawhedDL(x.mp3) : x.mp3}" download aria-label="تحميل"><i class="ti ti-download"></i></a>
      <button class="hide-sm" data-share data-share-title="${x.t}" data-share-url="${x.url || ''}" aria-label="مشاركة"><i class="ti ti-share"></i></button>
    </div></div>`;
}
// Rows play through the site-wide bottom player and show which one is playing.
function wireRows(root, list) {
  root.addEventListener('click', e => {
    const b = e.target.closest('.pb, .tt b'); if (!b) return; // the name plays too
    const x = list().find(z => z.id === b.closest('.tr').dataset.id);
    const st = A.state();
    st.track && st.track.id === x.id ? A.toggle() : A.play(trackOf(x));
  });
}
function paintRows(st) {
  document.querySelectorAll('.tr').forEach(r => {
    const now = st.track && st.track.id === r.dataset.id;
    r.classList.toggle('now', !!now); r.classList.toggle('playing', !!(now && st.playing));
    const pb = r.querySelector('.pb'); if (pb) pb.innerHTML = now && st.playing ? '<i class="ti ti-player-pause"></i>' : '<i class="ti ti-player-play"></i>';
  });
}
addEventListener('pagehide', A.onChange(paintRows));

const NAMES = ['الفاتحة','البقرة','آل عمران','النساء','المائدة','الأنعام','الأعراف','الأنفال','التوبة','يونس','هود','يوسف','الرعد','إبراهيم','الحجر','النحل','الإسراء','الكهف','مريم','طه','الأنبياء','الحج','المؤمنون','النور','الفرقان','الشعراء','النمل','القصص','العنكبوت','الروم','لقمان','السجدة','الأحزاب','سبأ','فاطر','يس','الصافات','ص','الزمر','غافر','فصلت','الشورى','الزخرف','الدخان','الجاثية','الأحقاف','محمد','الفتح','الحجرات','ق','الذاريات','الطور','النجم','القمر','الرحمن','الواقعة','الحديد','المجادلة','الحشر','الممتحنة','الصف','الجمعة','المنافقون','التغابن','الطلاق','التحريم','الملك','القلم','الحاقة','المعارج','نوح','الجن','المزمل','المدثر','القيامة','الإنسان','المرسلات','النبأ','النازعات','عبس','التكوير','الانفطار','المطففين','الانشقاق','البروج','الطارق','الأعلى','الغاشية','الفجر','البلد','الشمس','الليل','الضحى','الشرح','التين','العلق','القدر','البينة','الزلزلة','العاديات','القارعة','التكاثر','العصر','الهمزة','الفيل','قريش','الماعون','الكوثر','الكافرون','النصر','المسد','الإخلاص','الفلق','الناس'];
// «المصحف المرتّل» (owner's request, 11 Dec 2026, inspired by an audio Mushaf page): the page is always one reciter's.
// Before, «كل القرّاء» showed one grid of every surah and a click played the first recitation found, whoever read it.
// Now a reciter is chosen (his photo, in the filters' list; the last one heard is kept on this device), the player in the
// page plays his surahs in the Mushaf's order (previous / next, «تلاوة متصلة» goes on to the next one by itself), and
// choosing another reciter while a surah plays goes on with the same surah in his voice, at the same point.
const R = D.RECITATIONS;
const cnt = w => R.filter(x => x.reciter === w).length;
const reciters = [...new Set(R.map(r => r.reciter))].sort((a, b) => cnt(b) - cnt(a));
const PLAY = new URLSearchParams(location.search).get('play');
const store = (k, v) => { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (_) {} return null; };
const FAV = 'tawhed-reciter', CONT = 'tawhed-recit-cont';
const nowRec = () => { const st = A.state(); return st.track ? R.find(x => x.id === st.track.id) || null : null; };
// Opening the page: a recitation already playing goes on; else each visit opens the next reciter in turn, at his recitation
// last heard (from where it stopped) or at Al-Fatiha, and it starts at once (below, after the page is drawn).
const playingRec = A.state().playing ? nowRec() : null;
const LAST = 'tawhed-recit-last', ROT = 'tawhed-recit-rot';
const lastOf = () => { try { return JSON.parse(store(LAST) || '{}') || {}; } catch (_) { return {}; } };
let turnWho = '';
if (!PLAY && !playingRec && reciters.length) { const k = ((parseInt(store(ROT), 10) + 1) || 0) % reciters.length; store(ROT, String(k)); turnWho = reciters[k]; }
const startRec = (PLAY && R.find(x => x.id === PLAY)) || playingRec || (turnWho && R.find(x => x.id === lastOf()[turnWho] && x.reciter === turnWho)) || null;
let who = (startRec || {}).reciter || turnWho || (reciters.includes(store(FAV)) ? store(FAV) : reciters[0]) || 'all', q = '';
$('count').textContent = arCount(R.length, ['تلاوة واحدة', 'تلاوتان', 'تلاوات', 'تلاوة']) + ' · ' + arCount(reciters.length, ['قارئ واحد', 'قارئان', 'قراء', 'قارئًا']);
{ const n = new Set(R.map(r => r.riwaya || '')).size; if (n > 1) $('count').textContent += ' · ' + arCount(n, ['رواية واحدة', 'روايتان', 'روايات', 'رواية']); }
const rwOf = w => [...new Set(R.filter(r => r.reciter === w).map(r => r.riwaya || ''))];
const rwFirst = w => { const l = rwOf(w); return l.includes('') ? '' : (l[0] || ''); };
let rw = startRec && startRec.reciter === who ? (startRec.riwaya || '') : rwFirst(who);
// «الختمة» (owner, 12 Dec 2026): recordings gathered under a name in the editor; '' the reciter's general recordings.
// The list shows when the reciter has more than one in this narration; the last chosen with each reciter is kept.
const khOf = r => r.kh || '', KH = 'tawhed-recit-kh';
const khSaved = () => { try { return JSON.parse(store(KH) || '{}') || {}; } catch (_) { return {}; } };
const khList = (w, v) => { const l = R.filter(r => r.reciter === w && (r.riwaya || '') === v); const first = n => l.filter(r => khOf(r) === n).map(r => String(r.date || '')).sort().pop() || ''; return [...new Set(l.map(khOf))].sort((a, b) => (a === '' ? -1 : b === '' ? 1 : first(b).localeCompare(first(a)))); };
const khFor = (w, v, want) => { const l = khList(w, v); return l.includes(want) ? want : l.includes(khSaved()[w]) ? khSaved()[w] : (l[0] || ''); };
let kh = startRec && startRec.reciter === who ? khOf(startRec) : khFor(who, rw);
$('q').addEventListener('input', e => { q = norm(e.target.value.trim()); paintSurahs(); });
const surahsOf = r => (r.surahs && r.surahs.length) ? r.surahs : (r.surah ? [r.surah] : []);
const firstSurah = r => surahsOf(r)[0] || 999;
const shown = r => (who === 'all' || r.reciter === who) && (r.riwaya || '') === rw && khOf(r) === kh;
// Every recording of a surah by the chosen reciter and narration (owner, 12 Dec 2026: a surah had one button for all of
// them and only its first could be reached; 76 recordings of altawhed.net were out of reach). Each is a recording of its
// own, not part of a Mushaf: the whole ones first (the newest first), then the parts by their verses, all shown.
// Their order (TawhedRecs.order, audio.js): the whole ones first, then the parts by their verses.
const recsFor = n => R.filter(r => surahsOf(r).includes(n) && shown(r) && r.kind !== 'dua').sort(TawhedRecs.order);
// The surah's main recording: the one its button starts, and the one the player's previous / next and «تلاوة متصلة» take.
const mainOf = n => recsFor(n)[0] || null;
// The reciter's surahs in the order of the Mushaf, one recording each (its main one).
const seq = () => { const out = []; for (let n = 1; n <= 114; n++) { const m = mainOf(n); if (m && !out.includes(m)) out.push(m); } return out; };
// A recording's place in that order: its own, else (another recording of a surah) its surah's.
const placeOf = (list, r) => { if (!r) return -1; const k = list.indexOf(r); return k >= 0 ? k : list.findIndex(x => surahsOf(x).includes(firstSurah(r))); };
const mine = r => !!r && shown(r);
// What the player in the page starts with: the reciter's recitation last heard, else Al-Fatiha, else his first surah.
const firstOf = () => { const list = seq(), last = R.find(x => x.id === lastOf()[who]); return (last && mine(last) && last.kind !== 'dua' && surahsOf(last).length && last) || list.find(r => surahsOf(r)[0] === 1) || list[0]; };
// While a recitation plays, the page and the bottom player always show the same one (owner, 12 Dec 2026). A new choice
// of reciter or narration goes on with the same surah in it, from the same point, else with its first surah.
function retune(cur, tm) {
  const same = cur && mainOf(firstSurah(cur));
  const f = same || firstOf() || R.find(shown);
  if (f) A.play(trackOf(f), same && tm && tm.dur ? { at: tm.cur / tm.dur } : undefined);
}
// The pickers: the reciter (with his photo), and his narration when he has more than one.
// The narrations of the whole site (حفص first, then the most recorded): the list shows whenever there are two or more, and
// the reciters' list then holds those who recorded the chosen one.
const cntRw = v => R.filter(r => (r.riwaya || '') === v).length;
const allRw = [...new Set(R.map(r => r.riwaya || ''))].sort((a, b) => (a === '' ? -1 : b === '' ? 1 : cntRw(b) - cntRw(a)));
const rwName = v => v || 'حفص عن عاصم';
const hasRw = (w, v) => R.some(r => r.reciter === w && (r.riwaya || '') === v);
const recitersFor = v => reciters.filter(r => hasRw(r, v));
const rcItems = () => recitersFor(rw).map(r => ({ value: r, sheikh: r, count: R.filter(x => x.reciter === r && (x.riwaya || '') === rw).length }));
const RC = reciters.length > 1 ? TawhedCombo.create($('fReciter'), { label: 'القارئ', placeholder: 'ابحث عن قارئ', value: who,
  items: rcItems(), onChange: v => setWho(v) }) : ($('fReciter').remove(), null);
let RW = null;
function paintRiwaya() {
  const host = $('fRiwaya');
  host.hidden = allRw.length < 2;
  if (!host.hidden) {
    if (!RW) RW = TawhedCombo.create(host, { label: 'الرواية', search: false, value: rw, items: allRw.map(v => ({ value: v, label: TawhedRecs.esc(rwName(v)), count: cntRw(v) })), onChange: v => setRw(v) });
    else RW.set(rw);
  }
  if (RC) { RC.setItems(rcItems()); RC.set(who); }
  const kl = khList(who, rw), kHost = $('fKhatma');
  kHost.hidden = kl.length < 2;
  const kItems = kl.map(v => ({ value: v, label: TawhedRecs.esc(v || 'التسجيلات العامة'), count: R.filter(r => r.reciter === who && (r.riwaya || '') === rw && khOf(r) === v).length }));
  if (!kHost.hidden) { if (!KHC) KHC = TawhedCombo.create(kHost, { label: 'الختمة', search: false, value: kh, items: kItems, onChange: v => setKh(v) }); else { KHC.setItems(kItems); KHC.set(kh); } }
  $('mzPick').hidden = !RC && host.hidden && kHost.hidden;
}
let KHC = null;
// Another khatma: while a recitation plays, the same surah in it (else its first), as for a narration.
function setKh(v) {
  const cur = nowRec(), was = A.state().playing && !!cur, tm = A.time ? A.time() : null;
  kh = v; const m = khSaved(); m[who] = v; store(KH, JSON.stringify(m));
  if (was && !mine(cur)) retune(cur, tm);
  paintRiwaya(); paintAll();
}
// Another narration: the reciter stays if he recorded it, else its first reciter (the most recorded) is chosen.
function setRw(v) {
  const cur = nowRec(), was = A.state().playing && !!cur, tm = A.time ? A.time() : null;
  rw = v;
  if (!hasRw(who, v) && recitersFor(v)[0]) { who = recitersFor(v)[0]; store(FAV, who); }
  kh = khFor(who, rw, kh);
  if (was && !mine(cur)) retune(cur, tm);
  paintRiwaya(); paintAll();
}
function setWho(v) {
  const cur = nowRec(), was = A.state().playing && !!cur, tm = A.time ? A.time() : null;
  who = v; store(FAV, v); rw = hasRw(v, rw) ? rw : rwFirst(v); kh = khFor(v, rw);
  if (was) { // the same surah in the new voice, from the same point
    const same = R.filter(r => r.reciter === v && r.kind !== 'dua' && surahsOf(r).includes(firstSurah(cur))).sort(TawhedRecs.order)[0];
    if (same) { rw = same.riwaya || ''; kh = khOf(same); A.play(trackOf(same), { at: tm && tm.dur ? tm.cur / tm.dur : 0 }); }
    else if (!mine(cur)) retune(cur, tm);
  }
  paintRiwaya(); paintAll();
}
function paintSurahs() {
  const st = A.state();
  $('surahs').innerHTML = NAMES.map((nm, k) => ({ nm, n: k + 1 })).filter(s => (!q || norm(s.nm).includes(q) || String(s.n) === q) && recsFor(s.n).length)
    .map(s => { const r = recsFor(s.n), now = r.length && st.track && r.some(x => x.id === st.track.id), c = r.length > 1 ? `<span class="su-c" title="${arCount(r.length, ['تسجيل واحد', 'تسجيلان', 'تسجيلات', 'تسجيلًا'])}">${r.length}</span>` : '';
      return `<button class="su${r.length ? ' has' : ''}${now ? ' now' : ''}" data-s="${s.n}" ${r.length ? '' : 'tabindex="-1" aria-disabled="true"'} title="${r.length > 1 ? arCount(r.length, ['تسجيل واحد', 'تسجيلان', 'تسجيلات', 'تسجيلًا']) + ' لهذه السورة' : r.length ? bare(r[0].t) : 'غير متوفرة بعد'}"><span class="n"><span>${s.n}</span></span>${s.nm}${c}</button>`; }).join('') || '<div class="empty" style="grid-column:1/-1">لا توجد سورة بهذا البحث</div>';
}
$('surahs').onclick = e => { const b = e.target.closest('.su.has'); if (!b) return; const rs = recsFor(+b.dataset.s), st = A.state();
  st.track && rs.some(x => x.id === st.track.id) ? A.toggle() : rs[0] && A.play(trackOf(rs[0])); };
addEventListener('pagehide', A.onChange(paintSurahs));
let mixed = [], duas = [];
function paintLists() {
  mixed = R.filter(r => r.kind === 'mixed' && shown(r));
  duas = R.filter(r => (r.kind === 'dua' || (!r.kind && !surahsOf(r).length)) && shown(r));
  $('mixed').innerHTML = mixed.map(x => rowHTML(x)).join(''); $('mixed').hidden = $('mixH').hidden = !mixed.length;
  $('duas').innerHTML = duas.map(x => rowHTML(x)).join(''); $('duas').hidden = $('duaH').hidden = !duas.length;
  S.hydrate($('mixed')); S.hydrate($('duas')); paintRows(A.state());
}
wireRows($('mixed'), () => mixed);
wireRows($('duas'), () => duas);
// The player in the page.
const clock = s => { s = Math.floor(s || 0); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return h ? h + ':' + String(m).padStart(2, '0') + ':' + x : m + ':' + x; };
let seeking = false;
$('mzCont').checked = store(CONT) !== '0';
$('mzCont').addEventListener('change', () => { store(CONT, $('mzCont').checked ? '1' : '0'); paintPlayer(); });
// A title without «برواية …» while the line under the name gives the narration.
const bare = t => { if (allRw.length < 2) return t; const b = String(t || '').replace(/\s*برواي[ةه]\s+[^\[\](){}|«»\-–—،,.:]+/u, ' ').replace(/\s+/g, ' ').trim(); return b || t; };
function paintPlayer() {
  const st = A.state(), cur = nowRec(), on = mine(cur), list = seq(), k = on ? placeOf(list, cur) : -1;
  $('mz').hidden = who === 'all' || !list.length;
  if ($('mz').hidden) return;
  if ($('mzPh').dataset.who !== who) { $('mzPh').dataset.who = who; S.render($('mzPh'), who); }
  // The title of what plays, else of what the play button starts (owner, 12 Dec 2026: no «اختر سورة، أو ابدأ من …»).
  const head = on ? cur : firstOf();
  $('mzT').textContent = bare(head.t);
  paintRecs(head);
  // The narration and the count on a line of their own, under the name (owner's request, 11 Dec 2026).
  $('mzS').innerHTML = S.displayHTML(who) + '<small>' + (allRw.length > 1 ? 'رواية ' + TawhedRecs.esc(rwName(rw)) + ' · ' : '') + (kh ? 'ختمة ' + TawhedRecs.esc(kh) + ' · ' : '') + arCount(R.filter(x => shown(x) && x.kind !== 'dua' && surahsOf(x).length).length, ['تلاوة واحدة', 'تلاوتان', 'تلاوات', 'تلاوة']) + '</small>';
  const playing = on && st.playing;
  $('mzPP').innerHTML = '<i class="ti ' + (playing ? 'ti-player-pause' : 'ti-player-play') + '"></i>';
  $('mzPP').setAttribute('aria-label', playing ? 'إيقاف مؤقت' : 'تشغيل');
  $('mz').querySelector('[data-m="prev"]').disabled = !(k > 0);
  $('mz').querySelector('[data-m="next"]').disabled = k >= 0 ? k >= list.length - 1 : !list.length;
  $('mz').querySelector('[data-m="back"]').disabled = $('mz').querySelector('[data-m="fwd"]').disabled = $('mzPos').disabled = !on;
  const nx = k >= 0 && $('mzCont').checked && list[k + 1];
  $('mzNext').textContent = nx ? ': بعدها ' + nx.t : '';
  const tm = A.time ? A.time() : null;
  if (!on) { $('mzPos').value = 0; $('mzCur').textContent = '0:00'; $('mzDur').textContent = head.dur ? clock(head.dur) : '0:00'; }
  else if (tm) paintTime(tm);
  if (tm) $('mzSp').textContent = tm.rate + '×';
}
// «تسجيلات السورة»: the button beside the speed, for the surah in the player (the one playing, else the one its play
// button starts); it opens the floating list (TawhedRecs in audio.js, the same as the bottom player's).
function paintRecs(head) {
  const n = head ? firstSurah(head) : 0, list = n && n < 999 ? recsFor(n) : [], b = $('mzRb');
  b.hidden = list.length < 2;
  if (b.hidden) { if (TawhedRecs.isOpen(b)) TawhedRecs.shut(); return; }
  $('mzRn').textContent = list.length;
  b.title = 'تسجيلات السورة';
  b.setAttribute('aria-label', 'تسجيلات ' + TawhedRecs.surahName(list) + ': ' + list.length);
}
function openRecs() {
  const b = $('mzRb');
  if (TawhedRecs.isOpen(b)) { TawhedRecs.shut(); return; }
  const cur = nowRec(), on = mine(cur), head = on ? cur : firstOf(), list = head ? recsFor(firstSurah(head)) : [];
  if (list.length < 2) return;
  b.setAttribute('aria-expanded', 'true');
  TawhedRecs.menu(b, 'تسجيلات ' + TawhedRecs.surahName(list),
    list.map(x => ({ x, on: on && x.id === cur.id, html: TawhedNew.title(x, 'recit', TawhedRecs.esc(TawhedRecs.name(x, list))), dur: x.dur ? clock(x.dur) : '' })),
    r => { const st = A.state(); st.track && st.track.id === r.x.id ? A.toggle() : A.play(trackOf(r.x)); },
    () => b.setAttribute('aria-expanded', 'false'));
}
function paintTime(tm) {
  if (!mine(nowRec())) return;
  if (!seeking) $('mzPos').value = tm.dur ? Math.round(tm.cur / tm.dur * 1000) : 0;
  $('mzCur').textContent = clock(seeking ? $('mzPos').value / 1000 * tm.dur : tm.cur);
  $('mzDur').textContent = clock(tm.dur || (nowRec() || {}).dur);
  $('mzSp').textContent = tm.rate + '×';
}
$('mz').addEventListener('click', e => {
  const m = e.target.closest('[data-m]'); if (!m || m.disabled) return;
  const cur = nowRec(), on = mine(cur), list = seq(), k = on ? placeOf(list, cur) : -1, a = m.dataset.m;
  if (a === 'pp') { const f = on ? null : firstOf(); on ? A.toggle() : f && A.play(trackOf(f)); }
  else if (a === 'prev' && k > 0) A.play(trackOf(list[k - 1]));
  else if (a === 'next') { const n = k >= 0 ? list[k + 1] : firstOf(); if (n) A.play(trackOf(n)); }
  else if (a === 'back' && on && A.skip) A.skip(-15);
  else if (a === 'fwd' && on && A.skip) A.skip(15);
  else if (a === 'sp' && A.nextSpeed) $('mzSp').textContent = A.nextSpeed() + '×';
  else if (a === 'recs') openRecs();
});
$('mzPos').addEventListener('input', () => { seeking = true; const tm = A.time && A.time(); if (tm) $('mzCur').textContent = clock($('mzPos').value / 1000 * tm.dur); });
$('mzPos').addEventListener('change', () => { if (A.seekTo) A.seekTo($('mzPos').value / 1000); seeking = false; });
if (A.onTime) addEventListener('pagehide', A.onTime(paintTime));
// «تلاوة متصلة»: when a surah of this reciter ends, his next one starts.
addEventListener('pagehide', A.onChange(st => {
  // Each reciter's recitation last heard, for the next visit.
  if (st.track) { const r = R.find(x => x.id === st.track.id); if (r) { const m = lastOf(); if (m[r.reciter] !== r.id) { m[r.reciter] = r.id; store(LAST, JSON.stringify(m)); } } }
  // The page follows the player (owner, 12 Dec 2026): a recitation of another reciter or narration playing (from the
  // bottom player's list, another page, or one that began after this page opened) turns the page to it.
  const pr = st.playing && nowRec();
  if (pr && !mine(pr)) { who = pr.reciter; rw = pr.riwaya || ''; kh = khOf(pr); store(FAV, who); paintRiwaya(); paintSurahs(); paintLists(); }
  if (st.ended && $('mzCont').checked) {
    const done = st.track && R.find(x => x.id === st.track.id);
    if (mine(done)) { const list = seq(), k = placeOf(list, done); if (k >= 0 && list[k + 1]) A.play(trackOf(list[k + 1])); }
  }
  paintPlayer();
}));
function paintAll() { paintSurahs(); paintLists(); paintPlayer(); }
paintRiwaya(); paintAll(); S.hydrate(document); paintRows(A.state());
// Starts at once when nothing plays: his recitation last heard (from where it stopped: the player keeps the place), else
// Al-Fatiha, else his first surah. A browser that allows no sound before a click leaves it ready in the player.
if (!PLAY && !playingRec && who !== 'all') { const first = (startRec && mine(startRec) && startRec) || firstOf(); if (first) A.play(trackOf(first)); }
{ const pr = PLAY && D.RECITATIONS.find(x => x.id === PLAY), n = pr && surahsOf(pr)[0]; TawhedMark(n ? document.querySelector('.su[data-s="' + n + '"]') : PLAY); }




})();</script>
<script data-tp>(window.TawhedNav ? TawhedNav.once : (k, f) => f())('nav-drag', () => {
(n => { if (!n) return; let d = false, mv = false, sx = 0, sl = 0;
  n.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button) return; d = true; mv = false; sx = e.clientX; sl = n.scrollLeft; n.classList.add('drag'); });
  addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - sx; if (Math.abs(dx) > 4) mv = true; n.scrollLeft = sl - dx; });
  addEventListener('pointerup', () => { d = false; n.classList.remove('drag'); }); addEventListener('pointercancel', () => { d = false; n.classList.remove('drag'); });
  n.addEventListener('click', e => { if (mv) { e.preventDefault(); e.stopPropagation(); } }, true);
})(document.getElementById('nav'));
});</script>
		<?php
	},
	99 // after the shared scripts (wp_print_footer_scripts runs at 20)
);
get_footer();
