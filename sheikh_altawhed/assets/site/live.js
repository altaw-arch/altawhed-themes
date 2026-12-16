/* «جدول البث المباشر» beside the home page's slider (owner's idea and layout, 11 Dec 2026). Reads window.TAWHED_LIVE
   (inc/live.php): { tz, now, status, items: [{ id, title, sheikh, series, link, yt, label, start, end }] } (ms).
   - The schedule, by day: each day once, its lessons under it; for each «الوقت · بتوقيت القاهرة» and the icon
     of its platform (YouTube, Telegram, Facebook, Zoom, other).
   - On top while a broadcast runs: «مباشر الآن» and «شاهد الآن».
   - A YouTube broadcast is «مباشر الآن» only once YouTube says so: the site asks (tawhed/v1/live-status) from 5 minutes
     before its time, every 5 minutes, until 30 minutes after it; not begun by then: no more asking, and it leaves the box.
     Any other platform: «مباشر الآن» from its time to its end.
   No broadcast ahead, or the schedule switched off: no box, the slider takes the whole width. Runs again on each visit
   to the home page, and stops when the page is left.
   A function the home page calls each time it is shown (owner's report, 12 Dec 2026: returning to the home page without a
   reload showed no schedule: nav.js loads a script file once per visit, so this one, which ran by itself, never ran again). */
window.TawhedLive = function () {
	const L = window.TAWHED_LIVE, box = document.getElementById('liveBox'), row = document.getElementById('heroRow');
	if (!box || !row) return;
	if (window.TawhedLiveTimer) clearInterval(window.TawhedLiveTimer);
	if (!document.getElementById('tw-live-css')) {
		const st = document.createElement('style'); st.id = 'tw-live-css';
		st.textContent = `
.hero-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(290px,32%);gap:16px;align-items:stretch}
.hero-row.solo{display:block}
.hero-row.nohero{grid-template-columns:1fr}
.hero-row > #hero{min-width:0}
.live-box{position:relative;min-height:0;background:#fff;border:1px solid var(--line,#ECE4D3);border-radius:22px;overflow:hidden;font-family:Cairo,sans-serif;color:#1F2328}
.live-box .lv-in{position:absolute;inset:0;display:flex;flex-direction:column;padding:14px 16px 10px;gap:10px}
.hero-row.nohero .live-box .lv-in{position:static}
/* The heading: a band the box's whole width, in the site's colour, white text and icon (owner's request, 11 Dec 2026). */
.lv-h{display:flex;align-items:center;gap:8px;margin:-14px -16px 0;padding:11px 16px;background:var(--burgundy,#7A1F1F);color:#fff;font-size:14.5px;font-weight:700}
.lv-h i{font-size:18px;color:#fff}
.lv-main{border-radius:16px;padding:12px 14px;display:grid;gap:6px;background:linear-gradient(135deg,var(--burgundy,#7A1F1F),var(--deep,#3B0F0F));color:#fff}
.lv-main.wait{background:linear-gradient(135deg,#FBF6EA,#F5EEDD);border:1px solid #EFE3C6;color:#1F2328}
.lv-tag{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#FFD9D9}
.lv-main.wait .lv-tag{color:#8A6A1F}
.lv-dot{width:9px;height:9px;border-radius:50%;background:#E5484D;animation:lvPulse 1.6s infinite}
.lv-main.wait .lv-dot{background:var(--gold,#C9A24A);animation:none}
@keyframes lvPulse{0%{box-shadow:0 0 0 0 rgba(229,72,77,.6)}70%{box-shadow:0 0 0 9px rgba(229,72,77,0)}100%{box-shadow:0 0 0 0 rgba(229,72,77,0)}}
.lv-main h3{margin:0;font-size:16px;line-height:1.5;font-weight:700}
.lv-sk{font-size:13px}.lv-main:not(.wait) .lv-sk .sk-t,.lv-main:not(.wait) .lv-sk .sk-r,.lv-main:not(.wait) .lv-sk .sk-n{color:#fff}
.lv-go{all:unset;box-sizing:border-box;cursor:pointer;justify-self:start;display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 16px;border-radius:10px;font-size:13.5px;font-weight:700;background:var(--gold,#C9A24A);color:#1C1C1C}
.lv-go:hover{background:#fff}
.lv-main.wait .lv-go{background:var(--burgundy,#7A1F1F);color:#fff}.lv-main.wait .lv-go:hover{background:var(--burgundy-d,#5E1616)}
.lv-go:focus-visible,.lv-ic:focus-visible,.lv-cal:focus-visible{outline:2px solid var(--green,#1F6B45);outline-offset:2px}
.lv-tbl{position:relative;overflow-y:auto;min-height:0;flex:1;display:grid;align-content:start;scrollbar-width:thin}
.lv-day{display:flex;align-items:baseline;gap:8px;padding:8px 2px 4px;border-bottom:2px solid #F1E6CC;font-size:13.5px;font-weight:700;color:var(--burgundy,#7A1F1F)}
.lv-day small{font-size:11.5px;font-weight:600;color:#9A8F7A}
/* A broadcast: its title across the whole row, then its details with the two buttons beside them (owner, 12 Dec 2026:
   the buttons' column narrowed the title, which broke onto a second line on a phone). */
.lv-row{display:block;padding:8px 2px;border-bottom:1px dashed #EFE6D4}
.lv-r2{display:flex;align-items:center;gap:10px}
.lv-row:last-child{border-bottom:0}
.lv-row .b{flex:1;min-width:0}
.lv-row .t{font-size:13.5px;font-weight:700;line-height:1.5}
.lv-row .t small{font-weight:500;color:#7A7363;font-size:11.5px}
.lv-row .m{font-size:12px;color:#5E5546;line-height:1.6}
.lv-row .m em{font-style:normal;color:#7A7363}
.lv-row .cd{display:block;margin-top:5px;font-size:12px;color:var(--green,#1F6B45);font-weight:700}
.lv-row .cdl{color:#1F2328}
.lv-row .cdp{display:inline-block;padding:1px 9px;border-radius:999px;background:var(--green,#1F6B45);color:#fff;font-weight:700;direction:rtl}
.lv-row .sk{display:flex;align-items:center;gap:6px;margin-top:3px;font-size:12.5px;line-height:1.4}
.lv-row .sk .mini{width:22px;height:22px;border-radius:50%;overflow:hidden;flex:none;display:inline-flex;align-items:center;justify-content:center;background:var(--burgundy,#7A1F1F);color:#E9D9A6;font-size:9px;box-shadow:0 0 0 1px var(--gold,#C9A24A)}
.lv-row .pill{display:inline-flex;align-items:center;gap:5px;margin-top:6px;padding:3px 10px;border-radius:999px;background:#F5F0E6;color:#5E5546;font-size:12px;line-height:1.6}
.lv-row .pill i{font-size:13px;color:var(--gold,#C9A24A)}
.lv-row .pill.multi{border-radius:10px;align-items:flex-start}
.lv-row .pill.multi i{margin-top:4px}
.lv-today{margin-inline-start:6px;font-size:11px;font-weight:700;color:#fff;background:var(--green,#1F6B45);border-radius:999px;padding:1px 8px}
.lv-ic{all:unset;box-sizing:border-box;cursor:pointer;flex:none;width:32px;height:32px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;font-size:18px;background:#FBF3F3;color:var(--burgundy,#7A1F1F)}
.lv-ic.yt{color:#E5484D}.lv-ic.tg{color:#229ED9;background:#EEF7FC}.lv-ic.fb{color:#1877F2;background:#EEF3FD}
/* «أضف إلى التقويم» as the platform's button beside it: the same size and square, a light ground, the site's colour
   (owner, 12 Dec 2026: grey and smaller, it looked switched off). */
.lv-cal{all:unset;box-sizing:border-box;cursor:pointer;flex:none;width:32px;height:32px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;font-size:18px;background:#FBF3F3;color:var(--burgundy,#7A1F1F)}
.lv-cal:hover,.lv-ic:hover{filter:brightness(.95)}
@media (max-width:900px){.hero-row{grid-template-columns:1fr}.live-box .lv-in{position:static}.lv-tbl{max-height:300px}}
html[data-scheme="dark"] .live-box{background:#221B1A;border-color:rgba(255,255,255,.1);color:#EDE6DA}
html[data-scheme="dark"] .lv-day{color:#E9C96A}
html[data-scheme="dark"] .lv-day{border-color:rgba(233,201,106,.25)}
html[data-scheme="dark"] .lv-day small,html[data-scheme="dark"] .lv-row .t small,html[data-scheme="dark"] .lv-row .m,html[data-scheme="dark"] .lv-row .m em{color:#B9AFA3}
html[data-scheme="dark"] .lv-row{border-color:rgba(255,255,255,.08)}
html[data-scheme="dark"] .lv-row .cd{color:#7CC79B}
html[data-scheme="dark"] .lv-row .cdp{background:#2E8B5A}
html[data-scheme="dark"] .lv-row .cdl{color:#EDE6DA}
html[data-scheme="dark"] .lv-row .pill{background:#2A2220;color:#CFC6B8}
html[data-scheme="dark"] .lv-ic{background:#2A2220}
html[data-scheme="dark"] .lv-cal{background:#2A2220;color:#E9C96A}
html[data-scheme="dark"] .lv-main.wait{background:#2A2220;border-color:rgba(255,255,255,.08);color:#EDE6DA}
html[data-scheme="dark"] .lv-main.wait .lv-tag{color:#E9C96A}`;
		document.head.appendChild(st);
	}

	const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const TZ = (L && L.tz) || 'Africa/Cairo';
	const TZ_LABEL = /^(Africa\/Cairo|Egypt)$/.test(TZ) ? 'بتوقيت القاهرة' : 'بتوقيت الموقع';
	const skew0 = L && L.now ? L.now - Date.now() : 0;
	const skew = Math.abs(skew0) < 10 * 60000 ? skew0 : 0; // the server's clock corrects a visitor's (close) one; an old cached page does not
	const now = () => Date.now() + skew;
	const MIN = 60000;
	const fmt = (ms, opt) => { try { return new Intl.DateTimeFormat('ar-EG-u-nu-latn', Object.assign({ timeZone: TZ }, opt)).format(new Date(ms)); } catch (_) { return new Date(ms).toLocaleString('ar-EG-u-nu-latn', opt); } };
	const dayKey = ms => { try { return new Intl.DateTimeFormat('en-CA', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(ms)); } catch (_) { return new Date(ms).toDateString(); } };
	const clock = ms => fmt(ms, { hour: 'numeric', minute: '2-digit' });
	// A day's place in the week as it is read here: السبت 0 … الجمعة 6 (in the site's time zone).
	const weekPos = ms => { let w; try { w = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(new Intl.DateTimeFormat('en-US', { timeZone: TZ, weekday: 'short' }).format(new Date(ms))); } catch (_) { w = new Date(ms).getDay(); } return (w + 1) % 7; };
	// A date in figures: 12/12/2026.
	const numDate = ms => { try { return new Intl.DateTimeFormat('en-GB', { timeZone: TZ, day: 'numeric', month: 'numeric', year: 'numeric' }).format(new Date(ms)).split('/').join('/‏'); } catch (_) { const d = new Date(ms); return d.getDate() + '/‏' + (d.getMonth() + 1) + '/‏' + d.getFullYear(); } }; // read from the right: day / month / year
	const dayName = ms => { const d = dayKey(ms), t = dayKey(now()), tm = dayKey(now() + 864e5); return d === t ? 'اليوم' : d === tm ? 'غدًا' : fmt(ms, { weekday: 'long' }); };
	const PLAT = u => /youtu\.?be/i.test(u) ? ['ti-brand-youtube', 'yt', 'يوتيوب'] : /t\.me|telegram/i.test(u) ? ['ti-brand-telegram', 'tg', 'تليجرام'] : /facebook\.com|fb\.watch/i.test(u) ? ['ti-brand-facebook', 'fb', 'فيسبوك'] : /zoom\.us/i.test(u) ? ['ti-video', '', 'زوم'] : ['ti-broadcast', '', 'رابط البث'];
	const safeLink = u => /^https?:\/\//i.test(u || '') ? u : '';
	const plural = (n, [one, two, few, many]) => n === 1 ? one : n === 2 ? two : n % 100 >= 3 && n % 100 <= 10 ? n + ' ' + few : n + ' ' + many;
	const until = ms => {
		const s = Math.max(0, Math.floor(ms / 1000)), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
		if (d >= 1) return plural(d, ['يوم واحد', 'يومين', 'أيام', 'يومًا']) + (h ? ' و' + plural(h, ['ساعة واحدة', 'ساعتين', 'ساعات', 'ساعة']) : '');
		return [h, m, s % 60].map(n => String(n).padStart(2, '0')).join(':');
	};

	// «أضف إلى التقويم»: a calendar file for one broadcast (the phone's calendar reminds the visitor).
	function ics(x) {
		const t = ms => new Date(ms).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
		const tx = s => String(s || '').replace(/\\/g, '\\\\').replace(/[,;]/g, m => '\\' + m).replace(/[\x00-\x1F\x7F]+/g, ' ');
		const body = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//tawhed//live//AR', 'BEGIN:VEVENT', 'UID:' + tx(x.id) + '@' + location.hostname, 'DTSTAMP:' + t(Date.now()),
			'DTSTART:' + t(x.start), 'DTEND:' + t(x.end), 'SUMMARY:' + tx(x.title), 'DESCRIPTION:' + tx([x.sheikh, x.label, safeLink(x.link)].filter(Boolean).join(' — ')),
			safeLink(x.link) ? 'URL:' + safeLink(x.link) : '', 'BEGIN:VALARM', 'TRIGGER:-PT15M', 'ACTION:DISPLAY', 'DESCRIPTION:' + tx(x.title), 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'].filter(Boolean).join('\r\n');
		const a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob([body], { type: 'text/calendar;charset=utf-8' }));
		a.download = 'بث-' + (x.id || 'live') + '.ics';
		document.body.appendChild(a); a.click(); a.remove();
		setTimeout(() => URL.revokeObjectURL(a.href), 4000);
	}

	// YouTube: what the site's check said for each broadcast, and when it was last asked.
	const YT = {};
	const inWindow = x => now() >= x.start - 5 * MIN && now() <= x.start + 30 * MIN;
	async function check(x) {
		const s = YT[x.id] = YT[x.id] || {};
		s.at = now(); s.busy = true;
		try {
			const r = await (await fetch(L.status + (L.status.includes('?') ? '&' : '?') + 'id=' + encodeURIComponent(x.id), { credentials: 'same-origin' })).json();
			if (r && r.live) { s.live = true; s.url = safeLink(r.url); s.title = r.title || ''; }
		} catch (_) {}
		s.busy = false; shownKey = ''; render();
	}
	function poll(list) {
		if (!L.status) return;
		for (const x of list) {
			if (!x.yt || !inWindow(x)) continue;
			const s = YT[x.id];
			if (s && (s.live || s.busy || now() - s.at < 5 * MIN)) continue;
			check(x);
		}
	}
	// live · wait (a YouTube broadcast's time has come, YouTube has not begun it yet) · next · gone (never began).
	function state(x) {
		if (x.yt) {
			if (YT[x.id] && YT[x.id].live) return 'live';
			if (now() > x.start + 30 * MIN) return 'gone';
			return now() >= x.start ? 'wait' : 'next';
		}
		return now() >= x.start ? 'live' : 'next';
	}

	let shownKey = '', firstPaint = true;
	// A capsule that wraps to two lines becomes a box with slightly rounded corners (owner's request, 11 Dec 2026).
	const pills = () => box.querySelectorAll('.lv-row .pill').forEach(p => { p.classList.remove('multi'); if (p.getBoundingClientRect().height > parseFloat(getComputedStyle(p).lineHeight || '20') * 1.6 + 8) p.classList.add('multi'); });
	if (!window.TawhedLivePills) { window.TawhedLivePills = true; addEventListener('resize', () => { const b = document.getElementById('liveBox'); if (b) b.querySelectorAll('.lv-row .pill').forEach(p => { p.classList.remove('multi'); if (p.getBoundingClientRect().height > parseFloat(getComputedStyle(p).lineHeight || '20') * 1.6 + 8) p.classList.add('multi'); }); }); }
	function render() {
		row.classList.toggle('nohero', !document.getElementById('hero'));
		const all = (L && Array.isArray(L.items) ? L.items : []).filter(x => x.end > now());
		poll(all);
		const list = all.filter(x => state(x) !== 'gone');
		if (!list.length) { box.hidden = true; row.classList.add('solo'); return false; }
		box.hidden = false; row.classList.remove('solo');
		const top = list.find(x => state(x) === 'live') || list.find(x => state(x) === 'wait');
		// The week, from Saturday to Thursday (owner's request, 11 Dec 2026; a Friday broadcast comes last): the days that have a broadcast in the next
		// seven days, each once; a weekly broadcast shows its day only, a one-off one its date too.
		const table = list.filter(x => x !== top && x.start < now() + 7 * 864e5).sort((a, b) => weekPos(a.start) - weekPos(b.start) || a.start - b.start);
		const next = table.reduce((m, x) => (!m || x.start < m.start ? x : m), null);
		const key = list.map(x => x.id + state(x)).join('|');
		if (key !== shownKey) {
			shownKey = key;
			let html = '<div class="lv-in"><div class="lv-h"><i class="ti ti-broadcast" aria-hidden="true"></i>جدول البث المباشر</div>';
			if (top) {
				const live = state(top) === 'live', s = YT[top.id] || {}, link = (live && s.url) || safeLink(top.link), [ic] = PLAT(link || '');
				html += `<div class="lv-main${live ? '' : ' wait'}">
					<span class="lv-tag"><span class="lv-dot" aria-hidden="true"></span>${live ? 'مباشر الآن' : 'بانتظار بدء البث'}</span>
					<h3>${esc(top.title)}</h3>
					${top.sheikh ? `<div class="lv-sk" data-sheikh-name="${esc(top.sheikh)}"></div>` : ''}
					${link ? `<a class="lv-go" href="${esc(link)}" target="_blank" rel="noopener"><i class="ti ${ic}" aria-hidden="true"></i>${live ? 'شاهد الآن' : 'رابط البث'}</a>` : ''}
				</div>`;
			}
			if (table.length) {
				html += '<div class="lv-tbl">';
				let day = '';
				table.forEach((x, i) => {
					const d = weekPos(x.start);
					if (d !== day) { day = d; html += `<div class="lv-day" data-day="${d}">${esc(fmt(x.start, { weekday: 'long' }))}${dayKey(x.start) === dayKey(now()) ? '<span class="lv-today">اليوم</span>' : ''}</div>`; }
					const link = safeLink(x.link), [ic, cls, pn] = PLAT(link || '');
					html += `<div class="lv-row">
						<div class="t">${esc(x.title)}</div>
						<div class="lv-r2">
						<div class="b">
							${x.sheikh ? `<div class="sk"><span class="mini" data-sheikh="${esc(x.sheikh)}"></span><span data-sheikh-name="${esc(x.sheikh)}"></span></div>` : ''}
							<div class="pill"><i class="ti ti-clock" aria-hidden="true"></i>${esc(clock(x.start))} · ${TZ_LABEL}${x.mode === 'once' || x.moved ? ' · ' + esc(numDate(x.start)) : ''}${x.moved ? ' · <b>موعد معدَّل</b>' : ''}${x.label ? ' · ' + esc(x.label) : ''}</div>
							${x === next && !top ? '<div class="cd" data-cd></div>' : ''}
						</div>
						<button type="button" class="lv-cal" data-cal="${i}" title="أضف إلى التقويم" aria-label="أضف «${esc(x.title)}» إلى التقويم"><i class="ti ti-calendar-plus" aria-hidden="true"></i></button>
						${link ? `<a class="lv-ic ${cls}" href="${esc(link)}" target="_blank" rel="noopener" title="${esc(pn)}" aria-label="${esc(pn)}: ${esc(x.title)}"><i class="ti ${ic}" aria-hidden="true"></i></a>` : `<span class="lv-ic" title="${esc(pn)}"><i class="ti ${ic}" aria-hidden="true"></i></span>`}
						</div>
					</div>`;
				});
				html += '</div>';
			}
			const kept = box.querySelector('.lv-tbl') ? box.querySelector('.lv-tbl').scrollTop : 0;
			box.innerHTML = html + '</div>';
			// The week stays in its order; on opening, the list is scrolled to the day of the next broadcast (up and down
			// both stay open to the visitor), and later repaints keep where he scrolled.
			pills();
			const tbl = box.querySelector('.lv-tbl');
			if (tbl) {
				const h = firstPaint && next ? tbl.querySelector('[data-day="' + weekPos(next.start) + '"]') : null;
				tbl.scrollTop = firstPaint ? (h ? h.offsetTop : 0) : kept;
				firstPaint = false;
			}
			if (window.TawhedSheikhs) TawhedSheikhs.hydrate(box);
			box.querySelectorAll('[data-cal]').forEach(b => { b.onclick = () => ics(table[+b.dataset.cal]); });
		}
		const cd = box.querySelector('[data-cd]');
		// «القادم: 12/12/2026 · بعد 5 أيام» (owner's wording, 11–12 Dec 2026): whole days; under a day, the clock.
		if (cd && next) {
			const ms = next.start - now(), days = Math.floor(ms / 864e5);
			const inDays = days >= 1 ? (days === 1 ? 'يوم' : days === 2 ? 'يومين' : days <= 10 ? days + ' أيام' : days + ' يومًا') : until(ms);
			// The date alone (owner, 12 Dec 2026): its day is the heading just above it, and the table never goes past a week.
			cd.innerHTML = `<span class="cdl">القادم:</span> <bdi dir="rtl">${esc(numDate(next.start))}</bdi> · <span class="cdp">بعد ${esc(inDays)}</span>`;
		}
		return true;
	}
	if (render()) {
		window.TawhedLiveTimer = setInterval(() => { if (!document.body.contains(box)) { clearInterval(window.TawhedLiveTimer); return; } render(); }, 1000);
	}
};
