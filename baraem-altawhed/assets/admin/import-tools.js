/* Tools of «الاستيراد» (inc/admin/import-tools.php). Everything is read and worked out in this browser; the server is
   only asked to save, one item at a time, with small requests.
     baraem-durations      durations of audio and video without one: files read from their first bytes, YouTube by its player
     baraem-mag-covers     a cover for each magazine issue without one: the magazine's own site, else the PDF's first page
     baraem-import-excel   a list (xlsx / csv) of titles and links → review → publish or drafts
     baraem-import-folder  a folder's files («الملفات» or an FTP account) → review → publish or drafts
     baraem-import-word    Word files (.docx), read here → review of titles, writers, categories → articles */
(function () {
	const D = window.BARAEM_IT, A = window.BaraemAdmin, root = document.getElementById('baraem-screen');
	if (!root || !D || !A) return;
	const { api, esc } = A;
	const $ = s => root.querySelector(s);
	const sleep = ms => new Promise(r => setTimeout(r, ms));
	const SEC = D.sections;
	const typeKey = t => Object.keys(SEC).find(k => SEC[k].type === t);
	const fmt = s => { s = Math.round(s || 0); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60).padStart(2, '0'); return h ? `${h}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; };
	const norm = s => String(s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/\s+/g, ' ').trim().toLowerCase();
	const ytId = u => (String(u || '').match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/)([\w-]{11})/i) || [])[1] || '';
	const extOf = u => { try { return decodeURIComponent(new URL(u).pathname).split('.').pop().toLowerCase(); } catch (_) { return ''; } };
	const driveId = u => (String(u || '').match(/^https?:\/\/(?:drive|docs)\.google\.com\/(?:file\/d\/|open\?(?:.*&)?id=|uc\?(?:.*&)?id=)([\w-]{20,})/i) || [])[1] || '';
	const kindOf = u => ytId(u) ? 'youtube' : driveId(u) ? 'drive' : ['mp4', 'webm', 'mov', 'm3u8'].includes(extOf(u)) ? 'video' : ['mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav'].includes(extOf(u)) ? 'audio' : extOf(u) === 'pdf' ? 'pdf' : '';
	const pager = async (path, each) => { for (let page = 1; page < 200; page++) { let r; try { r = await api({ path: path + (path.includes('?') ? '&' : '?') + 'per_page=100&page=' + page }); } catch (e) { if (e.code === 'rest_post_invalid_page_number') break; throw e; } if (!r.length) break; r.forEach(each); if (r.length < 100) break; } };

	/* ================= Durations ================= */
	function fileDuration(url, video) {
		return new Promise(res => {
			const m = document.createElement(video ? 'video' : 'audio'); let done = false;
			const end = d => { if (done) return; done = true; m.removeAttribute('src'); m.load(); res(d); };
			m.preload = 'metadata'; m.muted = true;
			m.onloadedmetadata = () => end(isFinite(m.duration) ? m.duration : 0);
			m.onerror = () => end(0);
			setTimeout(() => end(0), 25000);
			m.src = url;
		});
	}
	let ytReady = null;
	const ytApi = () => ytReady || (ytReady = new Promise(res => {
		if (window.YT && window.YT.Player) return res();
		window.onYouTubeIframeAPIReady = res;
		const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
	}));
	async function ytDuration(id) {
		await ytApi();
		return new Promise(res => {
			const host = document.createElement('div'); host.style.cssText = 'position:fixed;left:-9999px;width:200px;height:120px';
			const inner = document.createElement('div'); host.appendChild(inner); document.body.appendChild(host);
			let done = false;
			const end = d => { if (done) return; done = true; try { p.destroy(); } catch (_) {} host.remove(); res(d); };
			const p = new YT.Player(inner, { videoId: id, playerVars: { mute: 1, controls: 0, playsinline: 1 }, events: {
				onReady: () => { p.mute(); const d = p.getDuration(); if (d > 0) end(d); else p.playVideo(); },
				onStateChange: e => { const d = p.getDuration(); if (d > 0) { p.stopVideo(); end(d); } else if (e.data === YT.PlayerState.ENDED) end(0); },
				onError: () => end(0),
			} });
			setTimeout(() => end(0), 30000);
		});
	}
	async function durations() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-clock-play"></i> إكمال المدد</h1></div>
			<p class="hint">تقرأ مدة كل حلقة وصوت بلا مدة دون تنزيله (من يوتيوب، أو Google Drive، أو ملفات الموقع)، وتُكمل من حيث توقفت. ملف Drive غير مشارك للجميع لا تُقرأ مدته.</p>
			<div class="tve-card"><div class="tve-body"><p class="hint" id="itMsg">جارٍ البحث عن المواد بلا مدة…</p>
			<div class="tvi-prog"><div class="bar"><span id="itBar"></span></div></div>
			<div class="tve-row"><button class="tve-btn pri" id="itGo" hidden><i class="ti ti-player-play"></i>ابدأ</button><button class="tve-btn" id="itStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
			<div class="tvi-tablewrap"><table class="tvi-table tvi-log"><thead><tr><th>المادة</th><th>القسم</th><th>المدة</th></tr></thead><tbody id="itLog"></tbody></table></div></div></div>`;
		const todo = [];
		for (const k of ['video', 'audio', 'recitation']) {
			if (!SEC[k]) continue;
			await pager(`/wp/v2/${SEC[k].type}?status=publish,draft&_fields=id,title,meta.baraem_duration,meta.baraem_media_url,meta.baraem_media_kind,meta.baraem_youtube_id`, p => {
				const m = p.meta || {};
				if (!(+m.baraem_duration > 0) && (m.baraem_media_url || m.baraem_youtube_id)) todo.push({ k, id: p.id, t: (p.title && p.title.rendered) || '', url: m.baraem_media_url, yt: m.baraem_youtube_id || ytId(m.baraem_media_url) });
			});
		}
		$('#itMsg').textContent = todo.length ? `${todo.length} مادة بلا مدة.` : 'كل المواد لها مدة. لا شيء لإكماله.';
		$('#itGo').hidden = !todo.length;
		let stop = false;
		$('#itStop').onclick = () => { stop = true; };
		$('#itGo').onclick = async () => {
			$('#itGo').hidden = true; $('#itStop').hidden = false; stop = false;
			let ok = 0, i = 0;
			for (const x of todo) {
				if (stop) break;
				i++; $('#itBar').style.width = Math.round(i / todo.length * 100) + '%';
				$('#itMsg').textContent = `${i} من ${todo.length}: ${x.t}`;
				// A Google Drive file: its download address, of which the browser reads only the start (the video's header).
				const gd = driveId(x.url);
				const d = x.yt ? await ytDuration(x.yt) : gd ? await fileDuration(`https://drive.usercontent.google.com/download?id=${encodeURIComponent(gd)}&export=download&confirm=t`, x.k === 'video') : await fileDuration(x.url, x.k === 'video');
				let note = 'تعذّرت القراءة';
				if (d > 0) {
					try { await api({ path: `/wp/v2/${SEC[x.k].type}/${x.id}?_fields=id`, method: 'POST', data: { meta: { baraem_duration: Math.round(d) } } }); ok++; note = fmt(d); }
					catch (e) { note = 'تعذّر الحفظ: ' + (e.message || ''); }
				}
				$('#itLog').insertAdjacentHTML('afterbegin', `<tr><td class="t">${esc(x.t)}</td><td>${esc(SEC[x.k].plural)}</td><td>${esc(note)}</td></tr>`);
				await sleep(300);
			}
			$('#itStop').hidden = true;
			$('#itMsg').textContent = `${stop ? 'أُوقف' : 'انتهى'}: حُفظت مدة ${ok} مادة من ${todo.length}.`;
		};
	}

	/* ================= Review grid shared by Excel and folder ================= */
	// rows: [{ title, url, section, sheikh, series, order, cat, date, desc, existing, checked }]
	const SEC_BY_WORD = [['video', /مرئي|فيديو|حلق|كرتون|مقاطع|مرئيات/], ['audio', /صوت|نشيد|اناشيد|قصه صوتيه/], ['recitation', /تلاو|قرآن|قران/]];
	const secFromWord = w => { const n = norm(w); const hit = SEC_BY_WORD.find(([, re]) => re.test(n)); return hit && SEC[hit[0]] ? hit[0] : ''; };
	const secFromLink = u => ({ youtube: 'video', drive: 'video', video: 'video', audio: 'audio' })[kindOf(u)] || '';
	const findSheikh = name => { const n = norm(name).replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/g, ''); if (!n) return null; return D.sheikhs.find(s => norm(s.name) === n) || D.sheikhs.find(s => norm(s.name).includes(n) || n.includes(norm(s.name))) || null; };
	const findSeries = name => { const n = norm(name); return n ? D.seriesList.find(s => norm(s.name) === n) || null : null; };
	// The review list (owner, 13 Dec 2026, as in the Altawhed themes): one tidy row per item, searchable lists for the type,
	// reciter (recitations only), series and section, each with «إضافة «…»» that makes the new one at once (it then shows in
	// every row), a small play button, choices «للمحدد كله» applied at once, and only the changed row redrawn.
	function reviewGrid(rows, title) {
		unsaved = () => rows.some(r => r.checked && !r.existing);
		const host = $('#itReview');
		if (!document.getElementById('tvrStyle')) document.head.insertAdjacentHTML('beforeend', `<style id="tvrStyle">
			#itReview{container-type:inline-size}
			.tvr-bulk{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:8px;align-items:center;padding:12px;background:#FFF8E6;border:1px solid #F3E6C4;border-radius:12px;margin-bottom:10px}
			.tvr-bulk>.lab,.tvr-bulk>#bkMsg{grid-column:1/-1;font-size:12.5px;color:#6B6690}
			.tvr-top{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px}
			.tvr-list{border:1px solid #EFE6CF;border-radius:12px;overflow:hidden;background:#fff}
			.tvr-row{display:grid;grid-template-columns:28px 44px minmax(200px,1.2fr) minmax(0,3fr);gap:10px;align-items:center;padding:10px 12px;border-top:1px solid #F3EEE2}
			.tvr-row:first-child{border-top:0}
			.tvr-row.dup{background:#F7F7F5;opacity:.75}
			.tvr-row.off .tvr-main,.tvr-row.off .tvr-f{opacity:.55}
			.tvr-ck input{width:18px;height:18px;margin:0}
			.tvr-pv{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#F3EFFA;color:#4E4A8C;border:0;cursor:pointer;font-size:20px;overflow:hidden;padding:0}
			.tvr-pv.on{background:#2B2A6E;color:#fff}
			.tvr-pv img{width:100%;height:100%;object-fit:cover}
			.tvr-main{min-width:0}
			.tvr-main input{width:100%;box-sizing:border-box;font-weight:600;font-size:14px;border:1px solid transparent;border-radius:8px;padding:6px 8px;background:transparent}
			.tvr-main input:hover,.tvr-main input:focus{border-color:#E7E0D0;background:#fff}
			.tvr-sub{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:0 8px;font-size:11.5px;color:#8A8578;min-width:0}
			.tvr-sub a{color:#8A8578;text-decoration:none;direction:ltr;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
			.tvr-f{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1fr) minmax(0,1.4fr) minmax(0,1fr);gap:8px;align-items:center}
			.tvr-ser{display:flex;gap:6px;min-width:0}.tvr-ser>div{flex:1;min-width:0}
			.tvr-ser input{width:52px;box-sizing:border-box;border:.5px solid #E7E0D0;border-radius:10px;text-align:center;height:38px}
			.tvr-f .tcb-btn,.tvr-bulk .tcb-btn{min-width:0}
			.tvr-na{font-size:12px;color:#9A96B8}
			.tvr-iss{grid-column:3/-1;display:flex;gap:6px;flex-wrap:wrap}
			.tvr-iss:empty{display:none}
			.tvr-more{display:block;margin:10px auto}
			.tvr-raw{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:2px 8px 0;font-size:11.5px;color:#9A96A8}
			.tvr-raw span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
			.tvr-raw button{all:unset;cursor:pointer;color:#2B6CB0;font-weight:600;white-space:nowrap}
			.tvr-serhint:empty{display:none}
			.tvr-serhint{display:grid;gap:8px;margin-bottom:10px}
			.tvr-serrow{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 12px;background:#EEF6F1;border:1px solid #CFE6D8;border-radius:12px;font-size:13.5px}
			.tvr-serrow>i{color:#1F6B45;font-size:18px}
			.tvr-serrow>span{flex:1;min-width:200px}
			@container (max-width:1000px){.tvr-row{grid-template-columns:28px 44px minmax(0,1fr)}.tvr-f{grid-column:1/-1;grid-template-columns:1fr 1fr}.tvr-iss{grid-column:1/-1}.tvr-bulk{grid-template-columns:1fr 1fr}}
			@container (max-width:520px){.tvr-f{grid-template-columns:1fr}.tvr-bulk{grid-template-columns:1fr}}
		</style>`);
		const PAGE = 80;
		let shownN = PAGE, player = null, playing = -1;
		const combos = { sheikh: new Set(), series: new Set(), cat: new Set() };
		const catTaxOf = sec => (SEC[sec] || {}).catTax || '';
		const unent = s => String(s || '').replace(/&amp;/g, '&');
		const cleanSheikh = n => String(n || '').replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, '').trim();
		rows.forEach(r => { const s = r.sheikh && findSheikh(r.sheikh); if (s) r.sheikh = s.name; const e = r.series && findSeries(r.series); if (e) r.series = e.name; });
		const secItems = () => [{ value: '', label: '— النوع —' }].concat(Object.entries(SEC).map(([k, s]) => ({ value: k, label: s.plural, icon: s.ti })));
		const sheikhItems = cur => {
			const it = [{ value: '', label: '— بلا قارئ —' }].concat(D.sheikhs.map(s => Object.assign(A.sheikhItem(s), { value: s.name })));
			if (cur && !it.some(x => x.value === cur)) it.push({ value: cur, label: cur, html: esc(cur) + ' <small style="color:#B26B00">(جديد)</small>', text: cur });
			return it;
		};
		const seriesItems = cur => {
			const it = [{ value: '', label: '— بلا مسلسل —' }].concat(D.seriesList.map(s => ({ value: s.name, label: unent(s.name), icon: 'ti-stack-2' })));
			if (cur && !it.some(x => x.value === cur)) it.push({ value: cur, label: cur, html: esc(cur) + ' <small style="color:#B26B00">(جديد)</small>', text: cur });
			return it;
		};
		const catItems = (tax, cur) => {
			const it = [{ value: '', label: '— بلا قسم —' }].concat((D.cats[tax] || []).map(c => ({ value: c.name, label: unent(c.name) })));
			if (cur && !it.some(x => x.value === cur)) it.push({ value: cur, label: cur, html: esc(cur) + ' <small style="color:#B26B00">(جديد)</small>', text: cur });
			return it;
		};
		const refresh = kind => combos[kind].forEach(c => c.refresh());
		// «إضافة «…»»: made now on the site (term() keeps it in the lists), then offered in every row. An exact name only.
		const addSheikh = async q => {
			const n = cleanSheikh(q); if (!n) return null;
			if (!D.sheikhs.some(s => norm(s.name) === norm(n))) { const t = await api({ path: '/wp/v2/baraem_sheikh', method: 'POST', data: { name: n, meta: { baraem_title: /^(الدكتور|د\/|د\.)/.test(q) ? 'dr' : /^الشيخ/.test(q) ? 'sheikh' : 'none' } } }); D.sheikhs.push({ id: t.id, name: n, count: 0 }); }
			setTimeout(() => refresh('sheikh')); return { value: n, label: n };
		};
		const addSeries = async q => { await term('baraem_series', q); setTimeout(() => refresh('series')); return { value: q, label: q, icon: 'ti-stack-2' }; };
		const addCat = tax => async q => { if (!tax) throw new Error('اختر النوع أولًا: القسم من أقسام النوع.'); await term(tax, q); setTimeout(() => refresh('cat')); return { value: q, label: q }; };
		const combo = (el, kind, items, value, onChange, add) => {
			const c = BaraemCombo.create(el, { items: items(), value, onChange, add, placeholder: kind === 'sec' ? '' : 'ابحث أو اكتب اسمًا جديدًا', search: kind !== 'sec' });
			if (combos[kind]) { const h = { refresh: () => { if (!el.isConnected) { combos[kind].delete(h); return; } c.setItems(items()); } }; combos[kind].add(h); }
			return c;
		};
		const issues = r => {
			const out = [];
			if (!r.url) out.push(['bad', 'بلا رابط']);
			else if (!/^https?:\/\//i.test(r.url)) out.push(['bad', 'رابط غير صالح']);
			if (!r.section) out.push(['bad', 'اختر النوع']);
			if (r.existing) out.push(['done', 'موجودة في الموقع']);
			if (r.error) out.push(['bad', r.error]);
			if (r.dateBad) out.push(['warn', `تاريخ غير مفهوم «${r.dateBad}»: تُنشر بتاريخ اليوم`]);
			if (r.section && catTaxOf(r.section) && !r.cat) out.push(['warn', 'بلا قسم: تُحفظ مسودة']);
			if (r.sheikh && SEC[r.section] && SEC[r.section].people && !findSheikh(r.sheikh)) out.push(['warn', 'قارئ جديد يُضاف: ' + r.sheikh]);
			if (r.series && SEC[r.section] && SEC[r.section].series && !findSeries(r.series)) out.push(['warn', 'مسلسل جديد يُضاف: ' + r.series]);
			return out.map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('');
		};
		const preview = (r, i) => {
			if (!/^https?:\/\//i.test(r.url || '')) return '<span class="tvr-pv"><i class="ti ti-file"></i></span>'; // never a javascript: link
			const k = kindOf(r.url);
			if (k === 'youtube') return `<a class="tvr-pv" href="${esc(r.url)}" target="_blank" rel="noopener" title="فتح في يوتيوب"><img src="https://i.ytimg.com/vi/${ytId(r.url)}/default.jpg" alt=""></a>`;
			if (k === 'drive') return `<a class="tvr-pv" href="${esc(r.url)}" target="_blank" rel="noopener" title="فتح في Google Drive"><img src="https://drive.google.com/thumbnail?id=${encodeURIComponent(driveId(r.url))}&sz=w160" alt="" referrerpolicy="no-referrer"></a>`;
			if (k === 'audio' || k === 'video') return `<button type="button" class="tvr-pv${playing === i ? ' on' : ''}" data-play title="${k === 'audio' ? 'استماع' : 'فتح الفيديو'}"><i class="ti ti-player-${playing === i ? 'pause' : 'play'}"></i></button>`;
			return '<span class="tvr-pv"><i class="ti ti-file"></i></span>';
		};
		const urlTail = u => { try { const p = decodeURIComponent(new URL(u).pathname).split('/').filter(Boolean); return '…/' + p.slice(-2).join('/'); } catch (_) { return u; } };
		const rowHTML = (r, i) => `<div class="tvr-row${r.existing ? ' dup' : ''}${r.checked || r.existing ? '' : ' off'}" data-i="${i}">
			<label class="tvr-ck"><input type="checkbox" data-k="checked"${r.checked ? ' checked' : ''}${r.existing ? ' disabled' : ''} aria-label="تحديد"></label>
			${preview(r, i)}
			<div class="tvr-main"><input data-k="title" value="${esc(r.title)}" aria-label="العنوان">
				<div class="tvr-sub">${/^https?:\/\//i.test(r.url || '') ? `<a href="${esc(r.url)}" target="_blank" rel="noopener" title="${esc(r.url)}"><i class="ti ti-external-link"></i> ${esc(urlTail(r.url))}</a>` : ''}</div>
				${r.rawTitle ? `<div class="tvr-raw" title="العنوان كما جاء"><span>الأصل: ${esc(r.rawTitle)}</span><button type="button" data-raw>استعادة الأصل</button></div>` : ''}</div>
			<div class="tvr-f"><div data-c="sec"></div><div data-c="sheikh"></div><div class="tvr-ser"><div data-c="series"></div><input data-k="order" value="${esc(r.order)}" inputmode="numeric" placeholder="رقم" title="رقم الحلقة في المسلسل"></div><div data-c="cat"></div></div>
			<div class="tvr-iss">${issues(r)}</div></div>`;
		function mountRow(el, i) {
			const r = rows[i], on = (k, cb) => v => { r[k] = v; cb && cb(); el.querySelector('.tvr-iss').innerHTML = issues(r); };
			const mountSheikh = () => { const box = el.querySelector('[data-c="sheikh"]');
				if (!(SEC[r.section] || {}).people) { box.innerHTML = '<span class="tvr-na">القارئ للتلاوات فقط</span>'; return; }
				combo(box, 'sheikh', () => sheikhItems(r.sheikh), r.sheikh || '', on('sheikh'), addSheikh); };
			const mountCat = () => { const tax = catTaxOf(r.section), box = el.querySelector('[data-c="cat"]');
				if (!tax) { box.innerHTML = '<span class="tvr-na">لا أقسام لهذا النوع</span>'; return; }
				combo(box, 'cat', () => catItems(catTaxOf(r.section), r.cat), r.cat || '', on('cat'), addCat(tax)); };
			combo(el.querySelector('[data-c="sec"]'), 'sec', secItems, r.section, on('section', () => { mountCat(); mountSheikh(); }));
			mountSheikh();
			combo(el.querySelector('[data-c="series"]'), 'series', () => seriesItems(r.series), r.series || '', on('series'), addSeries);
			mountCat();
		}
		function paintRows() {
			const list = host.querySelector('.tvr-list');
			list.innerHTML = rows.slice(0, shownN).map(rowHTML).join('');
			list.querySelectorAll('.tvr-row').forEach(el => mountRow(el, +el.dataset.i));
			const more = host.querySelector('.tvr-more');
			more.hidden = rows.length <= shownN; more.textContent = `عرض ${Math.min(PAGE, rows.length - shownN)} أخرى (من ${rows.length})`;
		}
		const pickable = () => rows.filter(r => !r.existing);
		const pickState = () => { const p = pickable(), n = p.filter(r => r.checked).length, all = host.querySelector('#rAll');
			all.checked = !!p.length && n === p.length; all.indeterminate = n > 0 && n < p.length;
			host.querySelector('#rPickN').textContent = `المحدد: ${n} من ${p.length}`; };
		function paint() {
			if (player) { player.pause(); playing = -1; }
			host.innerHTML = `<div class="tve-card"><h2><i class="ti ti-list-check"></i>${esc(title)} (${rows.length})</h2><div class="tve-body">
				<div class="tvr-serhint" id="rSerHint" aria-live="polite"></div>
				<div class="tvr-bulk"><span class="lab">للمحدد كله: ما تختاره هنا يُطبَّق فورًا على كل المواد المحددة.</span><div id="bkSec"></div><div id="bkSh"></div><div id="bkSe"></div><div id="bkCat"></div>
					<span class="hint" id="bkMsg" aria-live="polite"></span></div>
				<div class="tvr-top"><label class="tve-btn"><input type="checkbox" id="rAll" style="margin:0"> الكل</label><span class="hint" id="rPickN"></span><button type="button" class="tve-btn" id="rStrip" style="margin-inline-start:auto"><i class="ti ti-eraser"></i>عبارات تُحذف من العناوين</button></div>
				<div class="tvr-list"></div><button class="tve-btn tvr-more" type="button" hidden></button>
				<div class="tve-row" style="margin-top:12px"><label class="f tvi-mode">النشر<select id="rMode"><option value="publish">نشر المكتمل، ومسودة لما بلا قسم</option><option value="draft">مسودات للكل</option></select></label>
					<button class="tve-btn pri" id="rGo"><i class="ti ti-file-import"></i>إنشاء الحلقات المحددة</button></div>
				<div class="tvi-prog"><div class="bar"><span id="rBar"></span></div><p class="hint" id="rMsg">${lastMsg}</p></div></div></div>`;
			const bulk = { section: '', sheikh: '', series: '', cat: '' }, keep = { value: '', label: '— كما هو —' };
			const applyBulk = k => { if (!bulk[k]) return; let n = 0; rows.forEach(r => { if (r.checked && !r.existing) { r[k] = bulk[k]; n++; } }); paintRows(); host.querySelector('#bkMsg').textContent = n ? 'طُبّق على ' + (n === 1 ? 'مادة واحدة' : n === 2 ? 'مادتين' : n <= 10 ? n + ' مواد' : n + ' مادة') + '.' : 'لا مواد محددة.'; };
			const bulkSec = () => bulk.section || (s => s.size === 1 ? [...s][0] : '')(new Set(rows.filter(r => r.checked).map(r => r.section)));
			BaraemCombo.create(host.querySelector('#bkSec'), { search: false, items: [Object.assign({}, keep, { label: '— النوع: كما هو —' })].concat(secItems().slice(1)), value: '', onChange: v => { bulk.section = v; applyBulk('section'); mountBulkCat(); } });
			combo(host.querySelector('#bkSh'), 'sheikh', () => [Object.assign({}, keep, { label: '— القارئ: كما هو —' })].concat(sheikhItems('').slice(1)), '', v => { bulk.sheikh = v; applyBulk('sheikh'); }, addSheikh);
			combo(host.querySelector('#bkSe'), 'series', () => [Object.assign({}, keep, { label: '— المسلسل: كما هو —' })].concat(seriesItems('').slice(1)), '', v => { bulk.series = v; applyBulk('series'); }, addSeries);
			const mountBulkCat = () => { const tax = catTaxOf(bulkSec()), box = host.querySelector('#bkCat'); bulk.cat = '';
				if (!tax) { box.innerHTML = '<span class="tvr-na">القسم: اختر نوعًا واحدًا</span>'; return; }
				combo(box, 'cat', () => [Object.assign({}, keep, { label: '— القسم: كما هو —' })].concat(catItems(catTaxOf(bulkSec()), '').slice(1)), '', v => { bulk.cat = v; applyBulk('cat'); }, addCat(tax)); };
			mountBulkCat();
			host.querySelector('#rAll').onchange = e => { pickable().forEach(r => { r.checked = e.target.checked; }); paintRows(); pickState(); mountBulkCat(); };
			host.querySelector('.tvr-more').onclick = () => { shownN += PAGE; paintRows(); };
			const list = host.querySelector('.tvr-list');
			list.addEventListener('change', e => {
				const el = e.target.closest('.tvr-row'), k = e.target.dataset.k; if (!el || !k) return;
				const r = rows[+el.dataset.i];
				r[k] = e.target.type === 'checkbox' ? e.target.checked : e.target.value.trim();
				if (k === 'checked') { el.classList.toggle('off', !r.checked); pickState(); mountBulkCat(); }
				el.querySelector('.tvr-iss').innerHTML = issues(r);
			});
			list.addEventListener('click', e => {
				const raw = e.target.closest('[data-raw]');
				if (raw) { const r = rows[+raw.closest('.tvr-row').dataset.i]; r.title = r.rawTitle; delete r.rawTitle; paintRows(); return; }
				const b = e.target.closest('[data-play]'); if (!b) return;
				const i = +b.closest('.tvr-row').dataset.i, r = rows[i];
				if (!/^https?:\/\//i.test(r.url || '')) return;
				if (kindOf(r.url) === 'video') { window.open(r.url, '_blank', 'noopener'); return; }
				player = player || new Audio();
				const was = playing; list.querySelectorAll('[data-play]').forEach(x => { x.classList.remove('on'); x.innerHTML = '<i class="ti ti-player-play"></i>'; });
				if (was === i) { player.pause(); playing = -1; return; }
				player.src = r.url; player.play().catch(() => {}); playing = i; b.classList.add('on'); b.innerHTML = '<i class="ti ti-player-pause"></i>';
				player.onended = () => { playing = -1; b.classList.remove('on'); b.innerHTML = '<i class="ti ti-player-play"></i>'; };
			});
			paintRows();
			pickState();
			// The site's own phrases taken out of every title that comes in (a programme's name, «شاهد قبل الحذف»…).
			host.querySelector('#rStrip').onclick = async () => {
				let have = [];
				try { have = (await api({ path: '/baraem/v1/title-strip' })).phrases || []; } catch (_) {}
				const box = document.createElement('div');
				box.className = 'tve tve-modal'; box.dir = 'rtl';
				box.innerHTML = `<div class="tve-dialog" role="dialog" aria-modal="true" aria-label="عبارات تُحذف من العناوين"><h2>عبارات تُحذف من العناوين</h2>
					<p class="hint" style="margin:0">عبارة في كل سطر، تُحذف من كل عنوان يأتي من يوتيوب أو تليجرام أو أسماء الملفات. أما الرموز والوسوم واسم الشيخ وألقابه فتُحذف وحدها.</p>
					<textarea rows="7" style="width:100%;box-sizing:border-box;font:inherit" placeholder="مثال: شاهد قبل الحذف">${esc(have.join('\n'))}</textarea><p class="err" data-err></p>
					<div class="tve-row end"><button type="button" class="tve-btn" data-cancel>إلغاء</button><button type="button" class="tve-btn pri" data-save><i class="ti ti-check"></i>حفظ وإعادة التنظيف</button></div></div>`;
				document.body.appendChild(box);
				const close = () => box.remove();
				box.querySelector('textarea').focus();
				box.querySelector('[data-cancel]').onclick = close;
				box.addEventListener('click', e => { if (e.target === box) close(); });
				box.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
				box.querySelector('[data-save]').onclick = async () => {
					const phrases = box.querySelector('textarea').value.split('\n').map(x => x.trim()).filter(x => x.length >= 2);
					box.querySelector('[data-save]').disabled = true;
					try {
						await api({ path: '/baraem/v1/title-strip', method: 'POST', data: { phrases } });
						rows.forEach(r => { if (r.rawTitle) { r.title = r.rawTitle; delete r.rawTitle; } r._clean = 0; delete r._sname; delete r._snum; });
						close(); cleanAll();
					} catch (e) { box.querySelector('[data-err]').textContent = e.message || 'تعذّر الحفظ'; box.querySelector('[data-save]').disabled = false; }
				};
			};
			host.querySelector('#rGo').onclick = () => create(rows, $('#rMode').value).then(paint);
		}
		paint();
		// Titles as they came (YouTube, Telegram, file names), cleaned by the site (owner, 14 Dec 2026): signs, hashtags,
		// tags and the sheikh's name go, the number stays; the original is shown under it, to bring back. A numbered
		// title also gives its المسلسل and its place in it, for the suggestion above the list.
		const cleanAll = async () => {
			const todo = rows.filter(r => !r.existing && !r._clean && r.title);
			if (!todo.length) return;
			try {
				for (let i = 0; i < todo.length; i += 200) {
					const part = todo.slice(i, i + 200);
					const got = (await api({ path: '/baraem/v1/clean-titles', method: 'POST', data: { titles: part.map(r => r.title) } })).items;
					part.forEach((r, k) => {
						const c = got[k] || {}; r._clean = 1;
						if (c.title && c.title !== r.title) { r.rawTitle = r.title; r.title = c.title; }
						if (c.order && r.series && !+r.order) r.order = String(c.order); // «المجلس الخامس» → 5
						if (c.series && c.order) { r._sname = c.series; r._snum = c.order; }
						if (c.sheikh && !r.sheikh && (SEC[r.section] || {}).people) r.sheikh = c.sheikh; // named in the title
					});
				}
				if (host.querySelector('.tvr-list')) { paintRows(); paintSeriesHint(); }
			} catch (_) {}
		};
		// «يبدو أن هذه 7 حلقات من مسلسل «…»»: the numbered rows not yet in a مسلسل, by the name in their titles;
		// shown for two or more, or for one when the site has that مسلسل already.
		const countOf = n => n === 2 ? 'حلقتين' : n <= 10 ? n + ' حلقات' : n + ' حلقة';
		const ignored = new Set();
		function paintSeriesHint() {
			const box = host.querySelector('#rSerHint'); if (!box) return;
			const groups = new Map();
			rows.forEach((r, i) => {
				if (r.existing || r.series || !r._sname) return;
				const name = r._sname, sheikh = r.sheikh || '', key = norm(name);
				if (ignored.has(key)) return;
				if (!groups.has(key)) groups.set(key, { key, name, sheikh, rows: [] });
				groups.get(key).rows.push(i);
			});
			const list = [...groups.values()].map(g => Object.assign(g, { target: (n => { const name = g.name, sheikh = g.sheikh; return findSeries(name) ? findSeries(name).name : name; })() }))
				.filter(g => g.rows.length >= 2 || !(n => { const name = g.name, target = g.target; return !findSeries(name); })());
			box.innerHTML = list.slice(0, 6).map(g => {
				const fresh = (() => { const name = g.name, target = g.target; return !findSeries(name); })();
				return `<div class="tvr-serrow"><i class="ti ti-stack-2"></i><span>${g.rows.length === 1 ? 'حلقة من' : 'يبدو أن هذه ' + countOf(g.rows.length) + ' من'} ${fresh ? 'مسلسل' : 'المسلسل الموجود'} «<b>${esc(g.name)}</b>»${g.sheikh ? ' · ' + esc(g.sheikh) : ''}</span>
					<button type="button" class="tve-btn pri" data-ser="${esc(g.key)}">${fresh ? 'إنشاء المسلسل ووضعها فيه بترتيبها' : 'ضمّها إليه بترتيبها'}</button>
					<button type="button" class="tve-btn" data-ser-no="${esc(g.key)}">تجاهل</button></div>`;
			}).join('');
			box.onclick = e => {
				const no = e.target.closest('[data-ser-no]');
				if (no) { ignored.add(no.dataset.serNo); paintSeriesHint(); return; }
				const b = e.target.closest('[data-ser]'); if (!b) return;
				const g = list.find(x => x.key === b.dataset.ser); if (!g) return;
				g.rows.forEach(i => { rows[i].series = g.target; rows[i].order = String(rows[i]._snum); });
				paintRows(); paintSeriesHint();
			};
		}
		cleanAll();
	}
	const made = {};
	let lastMsg = ''; // the result of the last «إنشاء», shown again after the table is redrawn
	async function term(tax, name, extra) {
		const key = tax + '|' + norm(name); if (made[key]) return made[key];
		const list = tax === 'baraem_sheikh' ? D.sheikhs : tax === 'baraem_series' ? D.seriesList : (D.cats[tax] = D.cats[tax] || []);
		const have = tax === 'baraem_sheikh' ? findSheikh(name) : list.find(t => norm(t.name) === norm(name));
		if (have) return (made[key] = have.id);
		let id;
		try { id = (await api({ path: '/wp/v2/' + tax, method: 'POST', data: Object.assign({ name }, extra || {}) })).id; }
		catch (e) { if (e.code === 'term_exists' && e.data && e.data.term_id) id = e.data.term_id; else throw e; }
		list.push({ id, name });
		return (made[key] = id);
	}
	// One run at a time (owner, 14 Dec 2026: a second press during a slow run made every item twice); the server refuses
	// a video or file it has already, too (?baraem_once=1).
	// Work not yet created is not lost without a word.
	let unsaved = () => false;
	addEventListener('beforeunload', e => { if (creating || unsaved()) { e.preventDefault(); e.returnValue = ''; } });
	const mayReplace = async () => !unsaved() || await BaraemAdmin.ask({ title: 'استبدال القائمة الحالية؟', text: 'فيها حلقات لم تُنشأ بعد، وما عدّلته فيها يُفقد.', ok: 'استبدال', danger: true });
	let creating = false;
	async function create(rows, mode) {
		if (creating) return;
		creating = true;
		if ($('#rGo')) $('#rGo').disabled = true;
		try { await createAll(rows, mode); } finally { creating = false; }
	}
	const latin = s => String(s ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
	// A date as people write it in a sheet: 31/1/2024 (the day first), 2024/1/31, ٣١-١-٢٠٢٤, or a date cell. '' when it is none.
	const isoDay = v => {
		const out = (y, m, d) => { const t = new Date(Date.UTC(+y, m - 1, +d)); return +y >= 1900 && t.getUTCMonth() === m - 1 && t.getUTCDate() === +d ? t.toISOString().slice(0, 10) : ''; };
		if (v instanceof Date) { const t = new Date(+v + 432e5); return isNaN(t) ? '' : out(t.getFullYear(), t.getMonth() + 1, t.getDate()); }
		const s = latin(v).replace(/[\u200e\u200f]/g, '').trim();
		let m = /^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})(?!\d)/.exec(s); if (m) return out(m[1], +m[2], m[3]);
		m = /^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})(?!\d)/.exec(s); if (!m) return '';
		return +m[2] > 12 ? out(m[3], +m[1], m[2]) : out(m[3], +m[2], m[1]);
	};
	async function createAll(rows, mode) {
		const list = rows.filter(r => r.checked && !r.existing && r.url && r.section);
		let i = 0, ok = 0, skipped = 0;
		for (const r of list) {
			delete r.error;
			i++; $('#rBar').style.width = Math.round(i / list.length * 100) + '%'; $('#rMsg').textContent = `${i} من ${list.length}: ${r.title}`;
			const S = SEC[r.section], k = kindOf(r.url), yt = ytId(r.url), gd = driveId(r.url);
			const gap = !!(S.catTax && !r.cat); // an episode without its section waits as a draft
			const body = { title: r.title || r.url, status: mode === 'draft' || gap ? 'draft' : 'publish', content: r.desc || '', meta: { baraem_media_url: yt ? 'https://www.youtube.com/watch?v=' + yt : r.url, baraem_media_kind: yt ? 'youtube' : gd ? 'drive' : 'file', baraem_youtube_id: yt } };
			if (r.date && /^\d{4}-\d\d-\d\d/.test(r.date)) body.date = r.date.slice(0, 10) + 'T12:00:00';
			try {
				if (S.people && r.sheikh) body.baraem_sheikh = [await term('baraem_sheikh', r.sheikh.replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, ''), { meta: { baraem_title: /^(الدكتور|د\/|د\.)/.test(r.sheikh) ? 'dr' : /^الشيخ/.test(r.sheikh) ? 'sheikh' : 'none' } })];
				if (S.series && r.series) { body.baraem_series = [await term('baraem_series', r.series)]; const ord = +latin(r.order).replace(/\D/g, ''); if (ord) body.meta.baraem_series_order = ord; }
				if (S.catTax && r.cat) body[S.catTax] = [await term(S.catTax, r.cat)];
				if (yt) { try { body.featured_media = (await api({ path: '/baraem/v1/image', method: 'POST', data: { url: `https://i.ytimg.com/vi/${yt}/hqdefault.jpg`, title: r.title, key: 'yt:' + yt } })).id; } catch (_) {} }
				else if (gd) { try { body.featured_media = (await api({ path: '/baraem/v1/image', method: 'POST', data: { url: `https://drive.google.com/thumbnail?id=${encodeURIComponent(gd)}&sz=w1280`, title: r.title, key: 'gd:' + gd } })).id; } catch (_) {} }
				await api({ path: `/wp/v2/${S.type}?_fields=id&baraem_once=1`, method: 'POST', data: body });
				r.existing = true; r.checked = false; ok++;
			} catch (e) { if (e.code === 'baraem_duplicate') { r.existing = true; r.checked = false; skipped++; } else r.error = e.message || 'تعذّر الإنشاء'; }
			await sleep(250);
		}
		const failed = list.filter(r => r.error);
		lastMsg = `أُنشئت ${ok} حلقة من ${list.length}.` + (skipped ? ` وتُركت ${skipped} لأنها موجودة في الموقع.` : '') + (failed.length ? ` تعذّر ${failed.length}: ${failed.map(r => esc(r.title) + ' (' + esc(r.error) + ')').join('، ')}.` : '') + ` <a href="${esc(D.durations)}">إكمال مددها</a>`;
		$('#rMsg').innerHTML = lastMsg;
	}

	/* ================= Excel ================= */
	async function excel() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-file-spreadsheet"></i> استيراد من ملف Excel</h1></div>
			<p class="hint">ملف xlsx أو csv بصف لكل حلقة (الرابط وحده يكفي)، تُراجع قبل إنشائها.</p>
			<div class="tve-card"><div class="tve-body"><div class="tve-row"><label class="tve-btn pri"><i class="ti ti-upload"></i>اختيار ملف<input type="file" id="xFile" accept=".xlsx,.xls,.csv" hidden></label>
			<button class="tve-btn" id="xTpl"><i class="ti ti-download"></i>ملف نموذجي</button><span class="hint" id="xMsg"></span></div></div></div><div id="itReview"></div>`;
		const HEAD = { title: /عنوان|title|اسم الحلقه|اسم الحلقة|الاسم/i, url: /رابط|link|url/i, section: /نوع|type|section/i, sheikh: /قارئ|القارئ|شيخ|reciter/i, series: /سلسل|series/i, order: /ترتيب|رقم|order|#/i, cat: /قسم|تصنيف|category/i, date: /تاريخ|date/i, desc: /وصف|description|نبذ/i };
		$('#xTpl').onclick = () => {
			const csv = '﻿' + 'العنوان,الرابط,النوع,القسم,المسلسل,رقم الحلقة,القارئ,التاريخ,الوصف\r\n' + 'الحلقة الأولى,https://drive.google.com/file/d/XXXXXXXXXXXXXXXXXXXXXXXXX/view,مرئيات,مغامرات,اسم المسلسل,1,,2024-01-31,\r\n';
			const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'baraem-import-template.csv'; a.click();
		};
		$('#xFile').onchange = async e => {
			const f = e.target.files[0]; if (!f) return;
			if (!await mayReplace()) { e.target.value = ''; return; }
			$('#xMsg').textContent = 'جارٍ قراءة الملف…';
			try {
			if (!window.XLSX) await new Promise((res, rej) => { const s = document.createElement('script'); s.src = (window.BARAEM_LIBS || {}).xlsx; /* SheetJS 0.20.3 in the theme (0.18.5 had CVE-2023-30533, CVE-2024-22363) */ s.onload = res; s.onerror = () => rej(new Error('تعذّر تحميل قارئ Excel')); document.head.appendChild(s); });
			const buf = await f.arrayBuffer(), O = { cellDates: true, raw: true };
			let csv = null; // a text file: UTF-8, or Windows Arabic as Excel saves it (its words came out as signs)
			if (/\.(csv|txt)$/i.test(f.name)) { try { csv = new TextDecoder('utf-8', { fatal: true }).decode(buf); } catch (_) { csv = new TextDecoder('windows-1256').decode(buf); } }
			const wb = csv === null ? XLSX.read(buf, Object.assign({ type: 'array' }, O)) : XLSX.read(csv.replace(/^\ufeff/, ''), Object.assign({ type: 'string' }, O));
			const data = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, raw: true, defval: '' });
			const head = (data.shift() || []).map(String), col = {};
			for (const [k, re] of Object.entries(HEAD)) { const i = head.findIndex(h => re.test(h)); if (i >= 0) col[k] = i; }
			if (col.url === undefined) { const i = (data[0] || []).findIndex(v => /^https?:\/\//.test(String(v))); if (i >= 0) col.url = i; }
			const get = (row, k) => col[k] === undefined ? '' : String(row[col[k]] || '').trim();
			const rows = data.filter(r => r.some(v => String(v).trim())).map(r => {
				const url = get(r, 'url'), rd = col.date === undefined ? '' : r[col.date], day = isoDay(rd);
				let tail = (url.split('/').pop() || '').replace(/\.[a-z0-9]+$/i, ''); try { tail = decodeURIComponent(tail); } catch (_) {}
				return { title: get(r, 'title') || tail.replace(/[_-]+/g, ' '), url, section: secFromWord(get(r, 'section')) || secFromLink(url), sheikh: get(r, 'sheikh'), series: get(r, 'series'), order: latin(get(r, 'order')).replace(/\D/g, ''), cat: get(r, 'cat'), date: day, dateBad: rd && !day ? String(rd).slice(0, 40) : '', desc: get(r, 'desc'), checked: true };
			});
			try { const ex = new Set((await api({ path: '/baraem/v1/import/existing', method: 'POST', data: { urls: rows.map(r => r.url).filter(Boolean) } })).existing); rows.forEach(r => { if (ex.has(r.url)) { r.existing = true; r.checked = false; } }); } catch (_) {}
			$('#xMsg').textContent = `قُرئ ${rows.length} صفًّا من «${f.name}».`;
			reviewGrid(rows, 'حلقات الملف');
			} catch (err) { $('#xMsg').textContent = 'تعذّرت قراءة الملف: ' + (err.message || ''); }
			finally { e.target.value = ''; }
		};
	}

	/* ================= Folder ================= */
	async function folder() {
		// A folder browser (owner, 13 Dec 2026, as in the Altawhed themes): the path as links, a filter, the folders in columns in
		// their natural order, and the folder's own files counted next to the button that uses it.
		if (!document.getElementById('tvfbStyle')) document.head.insertAdjacentHTML('beforeend', `<style id="tvfbStyle">
			.tvfb-top{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
			.tvfb-top select{height:40px;border-radius:10px;min-width:200px}
			.tvfb-crumbs{display:flex;align-items:center;flex-wrap:wrap;gap:2px;font-size:13.5px;min-width:0;flex:1}
			.tvfb-crumbs button{all:unset;cursor:pointer;padding:4px 8px;border-radius:8px;color:#2B2A6E;font-weight:600;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
			.tvfb-crumbs button:hover{background:#F3EFFA}.tvfb-crumbs button[aria-current]{color:#1F2328;cursor:default;background:none}
			.tvfb-crumbs .sep{color:#B8B0A0}
			.tvfb-find{display:flex;align-items:center;gap:6px;border:1px solid #E7E0D0;border-radius:10px;padding:0 10px;height:40px;background:#fff;margin:12px 0 8px}
			.tvfb-find input{all:unset;flex:1;font-size:13.5px}
			.tvfb-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:6px;max-height:46vh;overflow:auto;padding:2px}
			.tvfb-list button{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;padding:9px 12px;border:1px solid #EFE9DC;border-radius:10px;background:#fff;cursor:pointer;font-size:13.5px;font-weight:600;color:#1F2328;min-width:0}
			.tvfb-list button:hover,.tvfb-list button:focus-visible{border-color:#2B2A6E;background:#F3EFFA}
			.tvfb-list button .ti-folder{color:#E0A800;font-size:18px;flex:none}
			.tvfb-list button bdi{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;min-width:0}
			.tvfb-list button bdi small{display:block;font-weight:500;font-size:11px;color:#8A8578;overflow:hidden;text-overflow:ellipsis}
			.tvfb-list button .ti-chevron-left{color:#B8B0A0;flex:none}
			.tvfb-empty{grid-column:1/-1;color:#6B6690;font-size:13px;padding:8px 2px}
			.tvfb-use{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px;padding:10px 12px;background:#FFF8E6;border:1px solid #F3E6C4;border-radius:12px}
			.tvfb-use .what{flex:1;min-width:0;font-size:13.5px}
			.tvfb-use .what b{direction:ltr;unicode-bidi:plaintext}
		</style>`);
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-folder-down"></i> إنشاء حلقات من مجلد</h1></div>
			<p class="hint">اختر الحساب، ثم افتح المجلد: كل ملف فيه (وفي ما تحته) يصير حلقة باسمه، ومجلده اسم مسلسلها، وتُراجع قبل إنشائها.</p>
			<div class="tve-card"><div class="tve-body">
				<div class="tvfb-top"><select id="fAcc" aria-label="الحساب"><option value="">ملفات الموقع</option></select>
					<nav class="tvfb-crumbs" id="fPath" aria-label="المسار"></nav><button class="tve-btn" id="fUp" title="المجلد الأعلى"><i class="ti ti-arrow-up"></i>أعلى</button></div>
				<label class="tvfb-find"><i class="ti ti-search"></i><input id="fFind" placeholder="ابحث في المجلدات" aria-label="ابحث في المجلدات"></label>
				<div id="fList" class="tvfb-list"></div>
				<div class="tvfb-use"><span class="what" id="fWhat"></span><button class="tve-btn pri" id="fUse"><i class="ti ti-check"></i>استعمال هذا المجلد</button><span class="hint" id="fMsg"></span></div>
			</div></div><div id="itReview"></div>`;
		const PASS = {}; // in this page only: never kept by the browser
		const hdr = id => (id && PASS[id] ? { 'X-Baraem-Ftp-Pass': PASS[id] } : {});
		let acc = '', path = '';
		const call = async req => {
			try { return await api(Object.assign({}, req, { headers: hdr(acc) })); }
			catch (e) {
				if (e.code === 'baraem_ftp_pass' && acc) { const id = acc, p = await BaraemAdmin.ask({ title: 'كلمة مرور الحساب', icon: 'ti-lock', ok: 'فتح', input: { label: 'كلمة مرور حساب FTP', type: 'password', dir: 'ltr', hint: 'لا تُحفظ على الموقع ولا في المتصفح: تبقى في هذه الصفحة وحدها.' } }); if (!p) throw new Error('لم تُكتب كلمة المرور'); PASS[id] = p; return api(Object.assign({}, req, { headers: hdr(acc) })); }
				throw e;
			}
		};
		try { ((await api({ path: '/baraem/v1/files/accounts' })).accounts || []).forEach(a => $('#fAcc').insertAdjacentHTML('beforeend', `<option value="${esc(a.id)}">${esc(a.name || a.id)}</option>`)); } catch (_) {}
		const list = p => call({ path: '/baraem/v1/files?root=' + encodeURIComponent(acc) + '&path=' + encodeURIComponent(p) });
		const COLL = new Intl.Collator('ar', { numeric: true, sensitivity: 'base' });
		let shownFolders = [], here = { files: 0 }, origOf = {};
		// Numbered folders («…_001» … «…_031») by their number, then the others by name.
		const numOf = n => { const m = /[_\-\s](\d{1,4})$/.exec(n); return m ? +m[1] : null; };
		const byFolder = (a, b) => { const x = numOf(a), y = numOf(b); return x !== null && y !== null ? x - y || COLL.compare(a, b) : x !== null ? -1 : y !== null ? 1 : COLL.compare(a, b); };
		const count = (n, one, two, few, many) => n === 1 ? one : n === 2 ? two : n % 100 >= 3 && n % 100 <= 10 ? n + ' ' + few : n + ' ' + many;
		const paintFolders = () => {
			const q = norm($('#fFind').value);
			const list = shownFolders.filter(n => !q || norm(n).includes(q) || norm(origOf[n] || '').includes(q));
			$('#fList').innerHTML = list.length ? list.map(n => `<button type="button" data-dir="${esc(n)}" title="${esc(n)}"><i class="ti ti-folder"></i><bdi>${esc(origOf[n] || n)}${origOf[n] ? `<small dir="ltr">${esc(n)}</small>` : ''}</bdi><i class="ti ti-chevron-left"></i></button>`).join('')
				: `<p class="tvfb-empty">${shownFolders.length ? 'لا مجلد بهذا الاسم.' : 'لا مجلدات داخل هذا المجلد.'}</p>`;
		};
		let showSeq = 0;
		async function show(p) {
			const my = ++showSeq;
			$('#fMsg').textContent = '';
			$('#fList').innerHTML = '<p class="tvfb-empty">جارٍ الفتح…</p>';
			try {
				const r = await list(p); if (my !== showSeq) return; path = r.path || p;
				const parts = path.split('/').filter(Boolean), accName = $('#fAcc').selectedOptions[0] ? $('#fAcc').selectedOptions[0].text : 'الجذر';
				$('#fPath').innerHTML = [`<button type="button" data-go=""${parts.length ? '' : ' aria-current="page"'}><i class="ti ti-home"></i> ${esc(accName)}</button>`]
					.concat(parts.map((x, k) => `<span class="sep">›</span><button type="button" data-go="${esc(parts.slice(0, k + 1).join('/'))}"${k === parts.length - 1 ? ' aria-current="page"' : ''}><bdi>${esc(x)}</bdi></button>`)).join('');
				origOf = {}; (r.folders || []).forEach(f => { if (f.orig) origOf[f.name] = f.orig; }); // the Arabic name of a folder kept in Latin
				shownFolders = (r.folders || []).map(f => f.name).sort((a, b) => byFolder(origOf[a] || a, origOf[b] || b));
				here = { files: (r.files || []).length };
				$('#fFind').value = ''; paintFolders();
				$('#fUp').disabled = !parts.length;
				$('#fWhat').innerHTML = `المجلد: <b>${esc(parts[parts.length - 1] || accName)}</b> · ${here.files ? count(here.files, 'ملف واحد', 'ملفان', 'ملفات', 'ملفًا') + ' فيه' : 'لا ملفات فيه مباشرة'}${shownFolders.length ? ' · ' + count(shownFolders.length, 'مجلد واحد', 'مجلدان', 'مجلدات', 'مجلدًا') + ' داخله' : ''}`;
			} catch (e) { if (my !== showSeq) return; $('#fList').innerHTML = ''; $('#fMsg').textContent = e.message || 'تعذّر فتح المجلد'; }
		}
		$('#fFind').addEventListener('input', paintFolders);
		$('#fPath').addEventListener('click', e => { const b = e.target.closest('[data-go]'); if (b && !b.hasAttribute('aria-current')) show(b.dataset.go); });
		$('#fAcc').onchange = () => { acc = $('#fAcc').value; show(''); };
		$('#fUp').onclick = () => show(path.split('/').slice(0, -1).join('/'));
		$('#fList').onclick = e => { const b = e.target.closest('[data-dir]'); if (b) show([path, b.dataset.dir].filter(Boolean).join('/')); };
		$('#fUse').onclick = async () => {
			if (!await mayReplace()) return;
			$('#fMsg').textContent = 'جارٍ قراءة الملفات…';
			const files = [], noUrl = [], odd = {}; let cut = 0; // folders not read to their end: said, not hidden
			async function walk(p, depth) {
				const r = await list(p);
				// A file is kept only with a link the site can play, of a kind it knows; the others are counted, so «0» is
				// never shown without its reason (owner, 13 Dec 2026: an FTP account without its address gave 0 of 155).
				(r.files || []).forEach(f => {
					if (!f.url) { noUrl.push(f.name); return; }
					if (kindOf(f.url)) { files.push(Object.assign({ dir: p }, f)); return; }
					const e = (String(f.name).split('.').pop() || '').toLowerCase(); odd[e] = (odd[e] || 0) + 1;
				});
				if ((r.folders || []).length > 200 || (depth >= 4 && (r.folders || []).length)) cut++;
				if (depth < 4) for (const d of (r.folders || []).slice(0, 200)) await walk([p, d.name].filter(Boolean).join('/'), depth + 1);
			}
			try { await walk(path, 0); } catch (e) { $('#fMsg').textContent = e.message || 'تعذّرت القراءة'; return; }
			// Files renamed by «أسماء آمنة للملفات»: their original Arabic names (and their folders') come back here, so
			// titles, numbers, series and sheikhs are read from them as before.
			try {
				const maps = (await api({ path: '/baraem/v1/safe-names' })).maps || [];
				if (maps.length) files.forEach(f => {
					const full = [f.dir, f.name].filter(Boolean).join('/');
					for (const m of maps) {
						for (const [neu, old] of Object.entries(m.names || {})) {
							if (full === neu || full.endsWith('/' + neu)) {
								const o = old.split('/'), n = neu.split('/'), dirs = f.dir.split('/').filter(Boolean);
								f.name = o.pop(); n.pop();
								if (n.length && o.length === n.length) dirs.splice(dirs.length - n.length, n.length, ...o);
								f.dir = dirs.join('/'); f.renamed = true;
								return;
							}
						}
					}
				});
			} catch (_) {}
			const clean = n => n.replace(/\.[a-z0-9]+$/i, '').replace(/^[\d\s._-]+(?=\D)/, '').replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
			const coll = new Intl.Collator('ar', { numeric: true });
			files.sort((a, b) => coll.compare(a.dir + '/' + a.name, b.dir + '/' + b.name));
			const rows = files.map(f => {
				const parts = f.dir.split('/').filter(Boolean), last = parts[parts.length - 1] || '', up = parts[parts.length - 2] || '';
				const bare = f.name.replace(/\.[a-z0-9]{1,5}$/i, ''), num = (bare.match(/^\s*(\d+)/) || bare.match(/(\d+)\D*$/) || [])[1] || ''; // not the «3» of «.mp3»
				// A folder named as a section («مغامرات/اسم المسلسل/01.mp4»): that section.
				const cats = Object.values(D.cats).flat(), cat = cats.find(c => norm(c.name) === norm(up)) || cats.find(c => norm(c.name) === norm(last));
				const sec = secFromLink(f.url);
				return { title: clean(f.name) || f.name, url: f.url, section: sec, sheikh: sec === 'recitation' && findSheikh(last) ? findSheikh(last).name : '', series: last && !(cat && norm(cat.name) === norm(last)) ? last : '', order: num, cat: cat ? cat.name : '', date: '', desc: '', checked: true };
			});
			try { const ex = new Set((await api({ path: '/baraem/v1/import/existing', method: 'POST', data: { urls: rows.map(r => r.url) } })).existing); rows.forEach(r => { if (ex.has(r.url)) { r.existing = true; r.checked = false; } }); } catch (_) {}
			const why = [];
			if (cut) why.push('بعض المجلدات أكبر من الحد (200 مجلد داخل المجلد، أو 5 مستويات)، فلم تُقرأ كلها. افتح المجلد الناقص واستعمله وحده.');
			if (noUrl.length) why.push(`${noUrl.length} ملفًا بلا رابط على الإنترنت: هذا الحساب لم يُكتب له «بداية روابط الملفات على الإنترنت»${D.accountsUrl ? ` (<a href="${esc(D.accountsUrl)}" target="_blank">إدارة FTP</a>)` : ''}، مثل https://www.example.com/media إن كان هذا المجلد يُفتح على الإنترنت من هناك.`);
			const oddList = Object.entries(odd).filter(([e]) => !['jpg', 'jpeg', 'png', 'webp', 'gif', 'txt', 'db', 'ini', 'htaccess'].includes(e));
			if (oddList.length) why.push('أنواع لا تصير مواد: ' + oddList.map(([e, n]) => `${esc(e || '؟')} (${n})`).join('، ') + '.');
			$('#fMsg').innerHTML = `${rows.length} ملفًا.` + (why.length ? ' <span style="color:#B3261E">' + why.join(' ') + '</span>' : '');
			reviewGrid(rows, 'ملفات المجلد');
		};
		show('');
	}

	/* ================= Safe names (inc/admin/safe-names.php) ================= */
	// Arabic → Latin, letter by letter, for file and folder names only (titles stay Arabic on the site).
	const LAT = { 'ا': 'a', 'أ': 'a', 'إ': 'i', 'آ': 'a', 'ٱ': 'a', 'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh', 'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z', 'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q', 'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n', 'ه': 'h', 'ة': 'a', 'و': 'w', 'ي': 'y', 'ى': 'a', 'ئ': 'e', 'ؤ': 'o', 'ء': '', 'پ': 'p', 'چ': 'ch', 'گ': 'g', 'ڤ': 'v', 'ـ': '' };
	const safePart = s => {
		const t = String(s).normalize('NFC').replace(/[ً-ٰٟ]/g, '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
			.replace(/./g, c => LAT[c] ?? c).toLowerCase().replace(/[^a-z0-9.]+/g, '-').replace(/-+/g, '-').replace(/^[-.]+|[-.]+$/g, '');
		return t.slice(0, 80).replace(/-+$/, '');
	};
	const isSafe = s => /^[A-Za-z0-9._-]+$/.test(s);
	async function safeNames() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-forms"></i> أسماء آمنة للملفات</h1></div>
			<p class="hint">قبل رفع مجلد بـ FTP: أسماء لاتينية لملفاته على جهازك، وتبقى عناوين المواد عربية في الموقع.</p>
			<div class="tve-card"><div class="tve-body">
				<ol class="tvi-steps">
					<li>اختر المجلد من جهازك (تُقرأ الأسماء فقط، ولا يُرفع شيء).</li>
					<li>راجع الأسماء المقترحة، ثم نزّل ملف «إعادة التسمية» وضعه داخل المجلد نفسه، واضغطه مرتين.</li>
					<li>ارفع المجلد بـ FTP، ثم أنشئ المواد من «من مجلد»: تأخذ كل مادة اسمها العربي الأصلي.</li>
				</ol>
				<div class="tve-row" style="gap:8px;flex-wrap:wrap"><button type="button" class="tve-btn pri" id="snPick"><i class="ti ti-folder-open"></i>اختيار المجلد</button><input type="file" id="snIn" webkitdirectory directory multiple hidden><span class="hint" id="snMsg"></span></div>
			</div></div><div id="snOut"></div>`;
		const rows = [];
		let top = '', topSafe = '';
		$('#snPick').onclick = () => $('#snIn').click();
		$('#snIn').onchange = () => {
			const files = [...$('#snIn').files];
			if (!files.length) return;
			rows.length = 0;
			top = files[0].webkitRelativePath.split('/')[0];
			topSafe = safePart(top) || 'folder';
			const coll = new Intl.Collator('ar', { numeric: true });
			const rels = files.map(f => f.webkitRelativePath.split('/').slice(1).join('/')).filter(r => r && !/(^|\/)(desktop\.ini|thumbs\.db|\.ds_store)$/i.test(r) && !/^baraem-rename/.test(r)).sort(coll.compare);
			// Every folder and file once, with a new name unique in its folder.
			const taken = new Map(), newDir = new Map([['', '']]);
			const uniq = (dir, name) => { const set = taken.get(dir) || new Set(); taken.set(dir, set); let n = name, i = 2; const dot = name.lastIndexOf('.'); while (set.has(n.toLowerCase())) { n = dot > 0 ? name.slice(0, dot) + '-' + i + name.slice(dot) : name + '-' + i; i++; } set.add(n.toLowerCase()); return n; };
			const dirOf = rel => { if (newDir.has(rel)) return newDir.get(rel); const parts = rel.split('/'), name = parts.pop(), parent = dirOf(parts.join('/')); const nn = isSafe(name) ? name : (safePart(name) || 'folder'); const full = [parent, uniq(parent, nn)].filter(Boolean).join('/'); newDir.set(rel, full); if (full.split('/').pop() !== name) rows.push({ kind: 'dir', old: rel, neu: full }); return full; };
			rels.forEach(rel => {
				const parts = rel.split('/'), name = parts.pop(), dir = dirOf(parts.join('/'));
				const dot = name.lastIndexOf('.'), base = dot > 0 ? name.slice(0, dot) : name, ext = dot > 0 ? name.slice(dot + 1).toLowerCase() : '';
				const nn = isSafe(name) ? name : (safePart(base) || 'file') + (ext ? '.' + ext : '');
				const neu = [dir, uniq(dir, nn)].filter(Boolean).join('/');
				rows.push({ kind: 'file', old: rel, neu, same: neu.split('/').pop() === name });
			});
			paint();
		};
		function paint() {
			const change = rows.filter(r => !r.same);
			const files = rows.filter(r => r.kind === 'file');
			$('#snMsg').textContent = `${files.length} ملفًا، يتغير اسم ${change.filter(r => r.kind === 'file').length} منها و${change.filter(r => r.kind === 'dir').length} مجلدًا.`;
			$('#snOut').innerHTML = `<div class="tve-card"><div class="tve-body">
				${isSafe(top) ? '' : `<p class="tve-notice">اسم المجلد الرئيسي «${esc(top)}»: غيّره بنفسك إلى <b dir="ltr">${esc(topSafe)}</b> قبل الرفع (لا يغيّره الملف وهو بداخله).</p>`}
				<div class="tve-row" style="gap:8px;flex-wrap:wrap;margin-bottom:10px"><button type="button" class="tve-btn pri" id="snGo"><i class="ti ti-download"></i>تنزيل ملف إعادة التسمية</button><button type="button" class="tve-btn" id="snBack"><i class="ti ti-arrow-back-up"></i>ملف استرجاع الأسماء الأصلية</button><span class="hint" id="snSaved"></span></div>
				<div class="tvi-table"><table><thead><tr><th>الاسم الحالي</th><th>الاسم الجديد</th></tr></thead><tbody>
				${change.slice(0, 1500).map(r => `<tr><td>${r.kind === 'dir' ? '<i class="ti ti-folder"></i> ' : ''}${esc(r.old)}</td><td dir="ltr" style="text-align:left">${esc(r.neu)}</td></tr>`).join('') || '<tr><td colspan="2">كل الأسماء آمنة أصلًا، لا شيء يتغير.</td></tr>'}
				</tbody></table></div></div></div>`;
			if (!change.length) { $('#snGo').disabled = $('#snBack').disabled = true; return; }
			$('#snGo').onclick = async () => {
				const names = {};
				rows.filter(r => r.kind === 'file').forEach(r => { if (r.neu !== r.old) names[r.neu] = r.old; });
				try { const s = await api({ path: '/baraem/v1/safe-names', method: 'POST', data: { root: topSafe, names } }); $('#snSaved').textContent = `حُفظت الأسماء الأصلية لـ ${s.count} ملفًا في الموقع.`; }
				catch (e) { $('#snSaved').textContent = 'تعذّر حفظ الأسماء الأصلية في الموقع: ' + (e.message || ''); return; }
				download('baraem-rename.bat', script(change, false));
			};
			$('#snBack').onclick = () => download('baraem-rename-back.bat', script(change, true));
		}
		// A plain Windows batch file in UTF-8 (chcp 65001, then «ren»): no script engines, which hosting scanners take for
		// malware (0.6.8: the theme's upload was refused while this file held such a script). Tested on Arabic names with % and &.
		function script(change, back) {
			const q = s => '"' + String(s).replace(/%/g, '%%') + '"';
			const win = s => s.split('/').join('\\');
			// Forward: files first, then folders from the deepest. Back: folders from the shallowest, then files.
			const files = change.filter(r => r.kind === 'file'), dirs = change.filter(r => r.kind === 'dir').sort((a, b) => b.old.split('/').length - a.old.split('/').length);
			const pairs = [];
			if (!back) {
				files.forEach(r => pairs.push([win(r.old), r.neu.split('/').pop()]));
				dirs.forEach(r => pairs.push([win(r.old), r.neu.split('/').pop()]));
			} else {
				// Shallowest first: a folder's parent already has its old name back when the folder is renamed.
				dirs.slice().reverse().forEach(r => { const parent = r.old.split('/').slice(0, -1).join('/'); pairs.push([win([parent, r.neu.split('/').pop()].filter(Boolean).join('/')), r.old.split('/').pop()]); });
				files.forEach(r => { const dir = r.old.split('/').slice(0, -1).join('/'); pairs.push([win([dir, r.neu.split('/').pop()].filter(Boolean).join('/')), r.old.split('/').pop()]); });
			}
			const lines = ['@echo off', 'chcp 65001 >nul', 'cd /d "%~dp0"', 'set ok=0', 'set bad=0']
				.concat(pairs.map(([from, to]) => `if exist ${q(from)} (ren ${q(from)} ${q(to)} && set /a ok+=1 || set /a bad+=1)`))
				.concat(['echo.', 'echo Renamed: %ok%   Failed: %bad%', 'pause']);
			return lines.join("\r\n") + "\r\n";
		}
		function download(name, text) {
			const a = document.createElement('a');
			a.href = URL.createObjectURL(new Blob([text], { type: 'application/octet-stream' }));
			a.download = name; document.body.appendChild(a); a.click(); a.remove();
			setTimeout(() => URL.revokeObjectURL(a.href), 4000);
		}
	}

	// «تخفيف الصور» (inc/images.php): the light WebP copies, five pictures at a time, until none is left.
	async function images() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-photo-down"></i> تخفيف الصور</h1></div>
			<p class="hint">نسخة WebP خفيفة لكل صورة يعرضها الموقع، والأصل لا يُمس.</p>
			<div class="tve-card"><div class="tve-body"><p class="hint" id="imMsg">اضغط «ابدأ». يمكن الإيقاف في أي وقت، ثم المتابعة لاحقًا من حيث توقفت.</p>
			<div class="tvi-prog"><div class="bar"><span id="imBar"></span></div></div>
			<div class="tve-row"><button class="tve-btn pri" id="imGo"><i class="ti ti-player-play"></i>ابدأ</button><button class="tve-btn" id="imStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
			<ul class="tve-att" id="imFail"></ul></div></div>`;
		let stop = false, done = 0, saved = 0, first = 0;
		$('#imStop').onclick = () => { stop = true; };
		$('#imGo').onclick = async () => {
			$('#imGo').hidden = true; $('#imStop').hidden = false; stop = false;
			try {
				for (;;) {
					const r = await api({ path: '/baraem/v1/images/lighten', method: 'POST' });
					done += r.done; saved += r.saved; first = first || (r.left + r.done);
					(r.failed || []).forEach(f => $('#imFail').insertAdjacentHTML('beforeend', `<li><i class="ti ti-alert-circle"></i>${esc(f)}</li>`));
					$('#imBar').style.width = (first ? Math.round((first - r.left) / first * 100) : 100) + '%';
					$('#imMsg').textContent = `خُففت ${done} صورة · وُفِّر نحو ${(saved / 1048576).toFixed(1)} م.ب في كل عرض لها · بقي ${r.left}`;
					if (!r.left || stop) break;
				}
				$('#imMsg').textContent += stop ? ' — أُوقف.' : ' — انتهى.';
			} catch (e) { $('#imMsg').textContent = 'تعذّر: ' + (e.message || ''); }
			$('#imGo').hidden = false; $('#imStop').hidden = true;
		};
	}
	/* ================= Duplicates (inc/admin/import-tools.php, tawhed/v1/duplicates) ================= */
	// «فحص المواد المكررة» (owner, 14 Dec 2026): the groups of copies, the one to keep chosen (the most complete, then the
	// oldest; any can be chosen instead), the others moved to the trash (never deleted for good).
	async function duplicates() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-copy"></i> فحص المواد المكررة</h1></div>
			<p class="hint">في كل قسم على حدة: حلقتان لنفس القارئ (في التلاوات) بنفس المدة (بفارق ثانيتين) أو بنفس حجم الملف، والصوت مع الصوت والفيديو مع الفيديو؛ وما كان لنفس فيديو يوتيوب أو نفس الملف. المقترح إبقاؤه الأكمل (منشورة، في مسلسل برقمها، بصورة) ثم الأقدم، ويمكنك اختيار غيره. ما يُنقل يذهب إلى المحذوفات، ويمكن استرجاعه منها.</p>
			<div id="dupOut"><p class="hint">جارٍ الفحص…</p></div>`;
		if (!document.getElementById('tvdStyle')) document.head.insertAdjacentHTML('beforeend', `<style id="tvdStyle">
			.tvd-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
			.tvd-g{background:#fff;border:1px solid #EFE6CF;border-radius:14px;margin-bottom:12px;overflow:hidden}
			.tvd-g.done{opacity:.6}
			.tvd-h{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px 14px;background:#FAF7F0;border-bottom:1px solid #F1EADB;font-size:13px;color:#6B6690}
			.tvd-h b{color:#1F2328}
			.tvd-warn{color:#B26B00;font-weight:700}
			.tvd-i{display:grid;grid-template-columns:28px minmax(0,1fr) auto;gap:10px;align-items:center;padding:10px 14px;border-top:1px solid #F5F0E6}
			.tvd-i:first-of-type{border-top:0}
			.tvd-i.keep{background:#EEF6F1}
			.tvd-i input{width:18px;height:18px;margin:0}
			.tvd-t{min-width:0}.tvd-t a{font-weight:700;color:#1F2328;text-decoration:none}.tvd-t a:hover{text-decoration:underline}
			.tvd-m{display:flex;gap:10px;flex-wrap:wrap;font-size:12px;color:#8A8578;margin-top:3px}
			.tvd-k{font-size:12px;font-weight:700;color:#1F6B45}
			.tvd-f{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px 14px;border-top:1px solid #F1EADB}
		</style>`);
		const out = $('#dupOut');
		let groups;
		try { groups = (await api({ path: '/baraem/v1/duplicates' })).groups || []; }
		catch (e) { out.innerHTML = `<div class="tve-notice bad">${esc(e.message || 'تعذّر الفحص')}</div>`; return; }
		if (!groups.length) { out.innerHTML = '<div class="tve-notice ok"><i class="ti ti-circle-check"></i>لا حلقات مكررة.</div>'; return; }
		const ST = { publish: 'منشورة', draft: 'مسودة', future: 'مجدولة', pending: 'بانتظار المراجعة', private: 'خاصة' };
		const KIND = { video: 'فيديو', audio: 'صوت', pdf: 'PDF', other: 'ملف' };
		const dur = s => s ? (A.fmtDur ? A.fmtDur(s) : Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0')) : '';
		const mb = b => b ? (b / 1048576).toFixed(1) + ' م.ب' : '';
		const count = (n, one, two, few, many) => n === 1 ? one : n === 2 ? two : n % 100 >= 3 && n % 100 <= 10 ? n + ' ' + few : n + ' ' + many;
		// Titles far apart in the same group: the same length can be chance, so the editor checks before moving.
		const words = t => new Set(A.normAr(t).split(' ').filter(w => w.length > 1));
		const differ = g => g.items.some(a => g.items.some(b => { const x = words(a.title), y = words(b.title); const both = [...x].filter(w => y.has(w)).length; return both / Math.max(1, Math.min(x.size, y.size)) < 0.5; }));
		groups.forEach(g => { g.keep = g.items[0].id; g.differ = differ(g); });
		const extra = () => groups.filter(g => !g.done).reduce((n, g) => n + g.items.length - 1, 0);
		function paint() {
			const left = groups.filter(g => !g.done).length;
			out.innerHTML = `<div class="tvd-bar"><b>${count(groups.length, 'مجموعة واحدة', 'مجموعتان', 'مجموعات', 'مجموعة')}</b><span class="hint">${count(extra(), 'نسخة زائدة واحدة', 'نسختان زائدتان', 'نسخ زائدة', 'نسخة زائدة')}</span>
				${left ? `<button type="button" class="tve-btn danger" id="dupAll"><i class="ti ti-trash"></i>نقل كل النسخ الزائدة إلى المحذوفات</button>` : ''}<span class="hint" id="dupMsg" aria-live="polite"></span></div>`
				+ groups.map((g, i) => `<div class="tvd-g${g.done ? ' done' : ''}" data-g="${i}">
					<div class="tvd-h"><b>${esc(g.plural)}</b><span>${esc(KIND[g.items[0].kind] || '')}</span>${g.items[0].sheikh ? `<span>${esc(g.items[0].sheikh)}</span>` : ''}${g.differ ? '<span class="tvd-warn"><i class="ti ti-alert-triangle"></i> العناوين مختلفة: تأكد قبل النقل</span>' : ''}</div>
					${g.items.map(it => `<label class="tvd-i${it.id === g.keep ? ' keep' : ''}"><input type="radio" name="keep${i}" value="${it.id}"${it.id === g.keep ? ' checked' : ''}${g.done ? ' disabled' : ''} aria-label="إبقاء هذه">
						<div class="tvd-t"><a href="${esc(it.edit)}" target="_blank" rel="noopener">${esc(it.title)}</a>
							<div class="tvd-m"><span>${esc(ST[it.status] || it.status)}</span><span>${esc(it.date)}</span>${it.series ? `<span>${esc(it.series)}${it.order ? ' · ' + it.order : ''}</span>` : ''}${it.dur ? `<span dir="ltr">${dur(it.dur)}</span>` : ''}${it.size ? `<span>${mb(it.size)}</span>` : ''}${it.image ? '<span><i class="ti ti-photo"></i></span>' : ''}<a href="${esc(it.link)}" target="_blank" rel="noopener">عرض</a></div></div>
						${it.id === g.keep ? '<span class="tvd-k">تبقى</span>' : ''}</label>`).join('')}
					<div class="tvd-f">${g.done ? `<span class="hint">${esc(g.done)}</span>` : `<button type="button" class="tve-btn" data-trash="${i}"><i class="ti ti-trash"></i>نقل النسخ الأخرى إلى المحذوفات</button>`}</div></div>`).join('');
		}
		async function trash(g) {
			const type = (SEC[g.section] || {}).type, gone = g.items.filter(it => it.id !== g.keep);
			let n = 0;
			for (const it of gone) { try { await api({ path: `/wp/v2/${type}/${it.id}`, method: 'DELETE' }); n++; } catch (_) {} }
			g.done = n === gone.length ? `نُقلت ${count(n, 'نسخة واحدة', 'نسختان', 'نسخ', 'نسخة')} إلى المحذوفات.` : `نُقلت ${n} من ${gone.length}؛ تعذّر الباقي.`;
		}
		out.addEventListener('change', e => { const r = e.target.closest('input[type=radio]'); if (!r) return; groups[+r.closest('.tvd-g').dataset.g].keep = +r.value; paint(); });
		out.addEventListener('click', async e => {
			const one = e.target.closest('[data-trash]');
			if (one) { one.disabled = true; await trash(groups[+one.dataset.trash]); paint(); return; }
			if (e.target.closest('#dupAll')) {
				const left = groups.filter(g => !g.done);
				if (!await BaraemAdmin.ask({ title: `نقل ${count(extra(), 'نسخة زائدة واحدة', 'نسختين زائدتين', 'نسخ زائدة', 'نسخة زائدة')} من ${count(left.length, 'مجموعة واحدة', 'مجموعتين', 'مجموعات', 'مجموعة')} إلى المحذوفات؟`, text: 'تبقى من كل مجموعة النسخة المختارة.', ok: 'نقل', danger: true })) return;
				e.target.closest('#dupAll').disabled = true;
				for (const [k, g] of left.entries()) { $('#dupMsg').textContent = `${k + 1} من ${left.length}…`; await trash(g); }
				paint();
			}
		});
		paint();
	}
	({ 'baraem-duplicates': duplicates, 'baraem-images': images, 'baraem-durations': durations, 'baraem-import-excel': excel, 'baraem-import-folder': folder, 'baraem-safe-names': safeNames })[D.mode]?.().catch(e => { root.insertAdjacentHTML('beforeend', `<div class="tve-notice bad">${esc(e.message || 'خطأ')}</div>`); });
})();
