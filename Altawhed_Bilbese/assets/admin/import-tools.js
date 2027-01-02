/* Tools of «الاستيراد» (inc/admin/import-tools.php). Everything is read and worked out in this browser; the server is
   only asked to save, one item at a time, with small requests.
     tawhed-durations      durations of audio and video without one: files read from their first bytes, YouTube by its player
     tawhed-mag-covers     a cover for each magazine issue without one: the magazine's own site, else the PDF's first page
     tawhed-import-excel   a list (xlsx / csv) of titles and links → review → publish or drafts
     tawhed-import-folder  a folder's files («الملفات» or an FTP account) → review → publish or drafts
     tawhed-import-word    Word files (.docx), read here → review of titles, writers, categories → articles */
(function () {
	const HERE = document.currentScript.src;
	const D = window.TAWHED_IT, A = window.TawhedAdmin, root = document.getElementById('tawhed-screen');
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
	const kindOf = u => ytId(u) ? 'youtube' : ['mp4', 'webm', 'mov', 'm3u8'].includes(extOf(u)) ? 'video' : ['mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav'].includes(extOf(u)) ? 'audio' : extOf(u) === 'pdf' ? 'pdf' : '';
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
	const ytApi = () => ytReady || (ytReady = new Promise((res, rej) => {
		if (window.YT && window.YT.Player) return res();
		window.onYouTubeIframeAPIReady = res;
		const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; s.onerror = () => { ytReady = null; rej(new Error('يوتيوب لا يفتح من هنا')); }; document.head.appendChild(s);
	}));
	async function ytDuration(id) {
		try { await ytApi(); } catch (_) { return 0; }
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
			<p class="hint">تقرأ مدة كل صوت وفيديو بلا مدة دون تنزيله، وتُكمل من حيث توقفت.</p>
			${D.durLeft ? `<p class="hint" id="itLeft">${D.durLeft.all ? `على الموقع الآن <b>${D.durLeft.all}</b> مادة منشورة بلا مدة${D.durLeft.mp3 ? ` (منها ${D.durLeft.mp3} ملف MP3 يقرؤه الخادم وحده كل ساعة)` : ''}، ويُكمل الزوار ما يفتحونه منها تلقائيًا.` : 'كل المواد المنشورة لها مدة.'}</p>` : ''}
			<div class="tve-card"><div class="tve-body"><p class="hint" id="itMsg">جارٍ البحث عن المواد بلا مدة…</p>
			<div class="tvi-prog"><div class="bar"><span id="itBar"></span></div></div>
			<div class="tve-row"><button class="tve-btn pri" id="itGo" hidden><i class="ti ti-player-play"></i>ابدأ</button><button class="tve-btn" id="itStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
			<div class="tvi-tablewrap"><table class="tvi-table tvi-log"><thead><tr><th>المادة</th><th>القسم</th><th>المدة</th></tr></thead><tbody id="itLog"></tbody></table></div></div></div>`;
		// The sizes of books and magazine issues (their «الصيغة والحجم»): asked of each file's host by the server.
		root.insertAdjacentHTML('beforeend', '<div class="tve-card"><h2><i class="ti ti-file-type-pdf"></i>أحجام الكتب وأعداد المجلة</h2><div class="tve-body"><p class="hint" id="szMsg">يُسأل موقع كل ملف عن حجمه دون تنزيله، فيظهر في صفحته.</p><div class="tve-row"><button class="tve-btn pri" id="szGo"><i class="ti ti-player-play"></i>إكمال الأحجام</button></div></div></div>');
		$('#szGo').onclick = async () => {
			$('#szGo').disabled = true; let n = 0;
			// The server marks a file whose host does not say, so what is left always shrinks and this ends.
			try {
				for (;;) {
					const r = await api({ path: '/tawhed/v1/sizes', method: 'POST' });
					n += r.done;
					$('#szMsg').textContent = `أُكمل حجم ${n} ملفًا · بقي ${r.left}`;
					if (!r.left) break;
				}
				$('#szMsg').textContent += ' — انتهى.';
			}
			catch (e) { $('#szMsg').textContent = 'تعذّر: ' + (e.message || ''); }
			$('#szGo').disabled = false;
		};
		const todo = [];
		for (const k of ['video', 'audio', 'recitation']) {
			if (!SEC[k]) continue;
			await pager(`/wp/v2/${SEC[k].type}?status=publish,draft&_fields=id,title,meta.tawhed_duration,meta.tawhed_media_url,meta.tawhed_media_kind,meta.tawhed_youtube_id`, p => {
				const m = p.meta || {};
				if (!(+m.tawhed_duration > 0) && (m.tawhed_media_url || m.tawhed_youtube_id)) todo.push({ k, id: p.id, t: (dc => { dc.innerHTML = (p.title && p.title.rendered) || ''; return dc.value; })(document.createElement('textarea')), url: m.tawhed_media_url, yt: m.tawhed_youtube_id || ytId(m.tawhed_media_url) });
			});
		}
		$('#itMsg').textContent = todo.length ? `${todo.length} مادة بلا مدة.` : 'كل المواد لها مدة. لا شيء لإكماله.';
		$('#itGo').hidden = !todo.length;
		let stop = false;
		$('#itStop').onclick = () => { stop = true; };
		$('#itGo').onclick = async () => {
			$('#itGo').hidden = true; $('#itStop').hidden = false; stop = false;
			let ok = 0, i = 0;
			const all = todo.length;
			for (const x of todo) {
				if (stop) break;
				i++; $('#itBar').style.width = Math.round(i / all * 100) + '%';
				$('#itMsg').textContent = `${i} من ${all}: ${x.t}`;
				const d = x.yt ? await ytDuration(x.yt) : await fileDuration(x.url, x.k === 'video');
				let note = 'تعذّرت القراءة';
				if (d > 0) {
					try { await api({ path: `/wp/v2/${SEC[x.k].type}/${x.id}?_fields=id`, method: 'POST', data: { meta: { tawhed_duration: Math.round(d) } } }); ok++; note = fmt(d); }
					catch (e) { note = 'تعذّر الحفظ: ' + (e.message || ''); }
				}
				$('#itLog').insertAdjacentHTML('afterbegin', `<tr><td class="t">${esc(x.t)}</td><td>${esc(SEC[x.k].plural)}</td><td>${esc(note)}</td></tr>`);
				await sleep(300);
			}
			$('#itStop').hidden = true;
			$('#itMsg').textContent = `${stop ? 'أُوقف' : 'انتهى'}: حُفظت مدة ${ok} مادة من ${all}.`;
			todo.splice(0, i); $('#itGo').hidden = !todo.length; // stopped: it can go on from there
		};
		// The automatic setup: the sizes, then the durations, then the next step.
		if (autoHere('durations')) {
			autoMsg('إكمال أحجام الكتب وأعداد المجلة… أبقِ هذه الصفحة مفتوحة.');
			await $('#szGo').onclick();
			if (todo.length) { autoMsg('قراءة مدة كل صوت وفيديو بلا مدة… أبقِ هذه الصفحة مفتوحة.'); await $('#itGo').onclick(); }
			await autoNext();
		}
	}

	/* ================= Magazine covers ================= */
	async function covers() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-photo-search"></i> أغلفة مجلة التوحيد</h1></div>
			<p class="hint">غلاف كل عدد بلا غلاف من موقع المجلة، وإلا فأول صفحة من ملفه. ويُكمل عدد صفحات العدد وحجم ملفه إن كانا ناقصين.</p>
			<div class="tve-card"><div class="tve-body"><p class="hint" id="itMsg">جارٍ البحث عن الأعداد بلا غلاف…</p>
			<div class="tvi-prog"><div class="bar"><span id="itBar"></span></div></div>
			<div class="tve-row"><button class="tve-btn pri" id="itGo" hidden><i class="ti ti-player-play"></i>ابدأ</button><button class="tve-btn" id="itStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
			<div class="tvi-tablewrap"><table class="tvi-table tvi-log"><thead><tr><th>العدد</th><th>النتيجة</th></tr></thead><tbody id="itLog"></tbody></table></div></div></div>`;
		if (!SEC.magazine) return;
		const todo = [], deco = document.createElement('textarea');
		await pager(`/wp/v2/${SEC.magazine.type}?status=publish,draft&_fields=id,title,featured_media,meta.tawhed_year,meta.tawhed_hmonth,meta.tawhed_media_url,meta.tawhed_pages,meta.tawhed_file_size`, p => {
			const m = p.meta || {};
			deco.innerHTML = (p.title && p.title.rendered) || '';
			if (!p.featured_media) todo.push({ id: p.id, t: deco.value, y: m.tawhed_year, m: m.tawhed_hmonth, pdf: m.tawhed_media_url, pages: +m.tawhed_pages || 0, size: +m.tawhed_file_size || 0 });
		});
		// Oldest last: the newest issues (the ones just added) first. And where they come from, said plainly (owner's question,
		// 11 Dec 2026: «109 when only 13 were added»): the old issues brought from the old site had never had a cover.
		todo.sort((a, b) => ((+b.y || 0) * 100 + (+b.m || 0)) - ((+a.y || 0) * 100 + (+a.m || 0)));
		const years = [...new Set(todo.map(x => +x.y).filter(Boolean))].sort((a, b) => a - b);
		const NEWY = Math.max(0, ...todo.map(x => +x.y || 0)) - 3;
		const fresh = todo.filter(x => +x.y >= NEWY).length, old = todo.length - fresh;
		$('#itMsg').textContent = !todo.length ? 'كل الأعداد لها غلاف.'
			: `${todo.length} عددًا بلا غلاف` + (years.length ? ` (من سنة ${years[0]} إلى ${years[years.length - 1]} هـ)` : '') + '.'
				+ (old && fresh ? ` منها ${fresh} حديثة، و${old} أعداد قديمة نُقلت من الموقع القديم بلا غلاف، يُصنع غلافها من أول صفحة في ملفها (بضع ثوانٍ لكل عدد).` : '');
		$('#itGo').hidden = !todo.length;
		const yearsCache = {};
		const coverOf = (y, m) => (yearsCache[y] || (yearsCache[y] = api({ path: '/tawhed/v1/importer/mag-covers?year=' + y }).then(r => r.covers || {}, () => ({})))).then(c => c[m] || c[String(m)] || '');
		// The first page as the cover, plus the page count and the size while the file is open.
		async function fromPdf(x) {
			const out = { media: 0, pages: 0, size: 0, err: '' };
			let doc;
			try { doc = await A.openPdf(x.pdf); } catch (e) { out.err = 'تعذّر فتح الملف: ' + (e.message || ''); return out; }
			try {
				out.pages = doc.numPages; out.size = doc.tawhedSize || 0;
				let blob;
				try { blob = await A.pdfCoverBlob(doc); } catch (e) { out.err = 'تعذّر رسم الصفحة الأولى: ' + (e.message || ''); return out; }
				if (!blob) { out.err = 'الصفحة الأولى فارغة'; return out; }
				try {
					const r = await api({ path: '/wp/v2/media', method: 'POST', body: blob, headers: { 'Content-Type': 'image/jpeg', 'Content-Disposition': `attachment; filename="magazine-${x.id}-cover.jpg"` } });
					api({ path: '/wp/v2/media/' + r.id, method: 'POST', data: { title: x.t, alt_text: x.t } }).catch(() => {});
					out.media = r.id;
				} catch (e) { out.err = 'تعذّر رفع الصورة: ' + (e.message || ''); }
			} finally { doc.destroy(); }
			return out;
		}
		let stop = false;
		$('#itStop').onclick = () => { stop = true; };
		$('#itGo').onclick = async () => {
			$('#itGo').hidden = true; $('#itStop').hidden = false; stop = false;
			let ok = 0, i = 0;
			for (const x of todo) {
				if (stop) break;
				i++; $('#itBar').style.width = Math.round(i / todo.length * 100) + '%'; $('#itMsg').textContent = `${i} من ${todo.length}: ${x.t}`;
				let media = 0, how = '', why = '', got = null;
				for (let attempt = 0; attempt < 3 && !media; attempt++) {
					try {
						const c = x.y && x.m ? await coverOf(x.y, x.m) : '';
						if (c) { media = (await api({ path: '/tawhed/v1/image', method: 'POST', data: { url: c, title: x.t, key: c } })).id; how = 'من موقع المجلة'; }
					} catch (_) {}
					if (!media && x.pdf) { got = await fromPdf(x); media = got.media; why = got.err; if (media) how = 'من أول صفحة في الملف'; }
					if (!x.pdf) why = 'لا رابط لملف العدد';
					if (!media && x.pdf) await sleep(2000 * (attempt + 1)); // a busy server: a little longer each time
				}
				const data = {};
				if (media) data.featured_media = media;
				if (got && got.pages && !x.pages) data.meta = Object.assign(data.meta || {}, { tawhed_pages: got.pages });
				if (got && got.size && !x.size) data.meta = Object.assign(data.meta || {}, { tawhed_file_size: got.size });
				let note = media ? 'أُضيف الغلاف ' + how : 'لم يُصنع غلاف: ' + (why || 'لا غلاف له في موقع المجلة') + '. يبقى الغلاف المرسوم، ويُعاد في التشغيل التالي';
				if (Object.keys(data).length) {
					try {
						await api({ path: `/wp/v2/${SEC.magazine.type}/${x.id}?_fields=id`, method: 'POST', data });
						if (media) ok++;
						if (data.meta) note += ' · ' + [data.meta.tawhed_pages ? data.meta.tawhed_pages + ' صفحة' : '', data.meta.tawhed_file_size ? A.fmtSize(data.meta.tawhed_file_size) : ''].filter(Boolean).join('، ');
					} catch (e) { note = 'تعذّر الحفظ: ' + (e.message || ''); }
				}
				$('#itLog').insertAdjacentHTML('afterbegin', `<tr><td class="t">${esc(x.t)}</td><td>${esc(note)}</td></tr>`);
				await sleep(300);
			}
			$('#itStop').hidden = true;
			const left = todo.length - ok;
			$('#itMsg').textContent = `${stop ? 'أُوقف' : 'انتهى'}: أُضيف غلاف ${ok} عددًا من ${todo.length}.` + (left ? ` وبقي ${left} بلا غلاف: ترى السبب بجانب كل عدد، وتُعاد محاولته إذا شغّلت الأداة مرة أخرى.` : '');
		};
	}

	/* ================= Review grid shared by Excel and folder ================= */
	// rows: [{ title, url, section, sheikh, series, order, cat, date, desc, existing, checked }]
	const SEC_BY_WORD = [['video', /مرئي|فيديو|مقاطع|مرئيات/], ['audio', /صوت|دروس|محاضر/], ['recitation', /تلاو|قرآن|قران/], ['book', /كتاب|كتب|مكتبه/], ['consult', /استشار|فتوي|فتاوي/], ['magazine', /مجله/], ['article', /مقال/]];
	const secFromWord = w => { const n = norm(w); const hit = SEC_BY_WORD.find(([, re]) => re.test(n)); return hit && SEC[hit[0]] ? hit[0] : ''; };
	const secFromLink = u => ({ youtube: 'video', video: 'video', audio: 'audio', pdf: 'book' })[kindOf(u)] || '';
	const findSheikh = name => { const n = norm(name).replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/g, ''); if (!n) return null; return D.sheikhs.find(s => norm(s.name) === n) || D.sheikhs.find(s => norm(s.name).includes(n) || n.includes(norm(s.name))) || null; };
	const nameWords = s => norm(s).replace(/[^\p{L}\p{N}\s]/gu, ' ').split(/\s+/).filter(w => w && !/^(الشيخ|الدكتور|د|فضيله|فضيلة|العلامه|العلامة|الاستاذ|الأستاذ|بن|ابن|رحمه|الله|حفظه|تعالي|تعالى)$/.test(w));
	const nameMatch = raw => { const w = nameWords(raw); if (w.length < 2) return null; const hits = D.sheikhs.filter(s => { let i = 0; for (const x of nameWords(s.name)) if (x === w[i]) i++; return i === w.length; }); return hits.length === 1 ? hits[0] : null; };
	const findSeries = name => { const n = norm(name); return n ? D.seriesList.find(s => norm(s.name) === n) || null : null; };
	// Series by number, not by name (owner, 13 Dec 2026): several sheikhs explain the same book under the same series name.
	// A row's series is its id, or «new:name» until it is made; each series knows its sheikh (inc/admin/base.php).
	const unent = s => String(s || '').replace(/&amp;/g, '&').replace(/&#0?38;/g, '&'); // WordPress keeps «&» as «&amp;» in names
	const seriesById = id => D.seriesList.find(s => String(s.id) === String(id)) || null;
	const seriesName = v => String(v || '').startsWith('new:') ? String(v).slice(4) : ((seriesById(v) || {}).name || '');
	const bareSheikh = n => norm(String(n || '').replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, ''));
	const sameSheikh = (a, b) => !!a && !!b && bareSheikh(a) === bareSheikh(b);
	const seriesFor = (name, sheikh) => { // a name (a folder's, a spreadsheet's) → this sheikh's series of that name, else a new one
		const n = norm(name); if (!n) return '';
		const c = D.seriesList.filter(s => norm(unent(s.name)) === n);
		const own = c.find(s => sameSheikh(s.sheikh, sheikh)) || c.find(s => !s.sheikh) || (!sheikh && c.length === 1 ? c[0] : null);
		return own ? String(own.id) : 'new:' + String(name).trim();
	};
	const madeSeries = {};
	async function makeSeries(name, sheikh) { // the same name as another sheikh's series is allowed: told apart by its address
		const key = norm(name) + '|' + bareSheikh(sheikh); if (madeSeries[key]) return madeSeries[key];
		const dup = D.seriesList.some(s => norm(unent(s.name)) === norm(name));
		const t = await api({ path: '/wp/v2/tawhed_series', method: 'POST', data: dup ? { name, slug: 'series-' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5) } : { name } });
		const s = { id: t.id, name: (t.name && String(t.name).replace(/&amp;/g, '&')) || name, count: 0, sheikh: sheikh || '', sheikhId: 0 };
		D.seriesList.push(s);
		return (madeSeries[key] = s);
	}
	const seriesId = async r => { const v = String(r.series || ''); return v.startsWith('new:') ? (await makeSeries(seriesName(v), r.sheikh)).id : +v; };
	// The review list (owner, 13 Dec 2026: «التصميم بدائي», and no way to add a sheikh, series or category not in the lists):
	// one tidy row per item, searchable lists for the section, sheikh, series and category, each with «إضافة «…»» that
	// makes the new one at once (it then shows in every row), a small play button, and only that row redrawn on a change.
	function reviewGrid(rows, title, files) {
		unsaved = () => rows.some(r => r.checked && !r.existing);
		const host = $('#itReview');
		if (!document.getElementById('tvrStyle')) document.head.insertAdjacentHTML('beforeend', `<style id="tvrStyle">
			.tvr-bulk{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr)) auto;gap:8px;align-items:center;padding:12px;background:#FBF6EA;border:1px solid #EFE6CF;border-radius:12px;margin-bottom:10px}
			.tvr-bulk>.lab{grid-column:1/-1;font-size:12.5px;color:#6B6B6B}
			.tvr-top{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px}
			.tvr-list{border:1px solid #EFE6CF;border-radius:12px;overflow:hidden;background:#fff}
			.tvr-row{display:grid;grid-template-columns:28px 44px minmax(200px,1.2fr) minmax(0,3fr);gap:10px;align-items:center;padding:10px 12px;border-top:1px solid #F3EEE2}
			.tvr-row:first-child{border-top:0}
			.tvr-row.dup{background:#F7F7F5;opacity:.75}
			.tvr-row.off .tvr-main,.tvr-row.off .tvr-f{opacity:.55}
			.tvr-ck input{width:18px;height:18px;margin:0}
			.tvr-pv{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#F5EFE2;color:#7A1F1F;border:0;cursor:pointer;font-size:20px;overflow:hidden;padding:0}
			.tvr-pv.on{background:#7A1F1F;color:#fff}
			.tvr-pv img{width:100%;height:100%;object-fit:cover}
			.tvr-main{min-width:0}
			.tvr-main input{width:100%;box-sizing:border-box;font-weight:600;font-size:14px;border:1px solid transparent;border-radius:8px;padding:6px 8px;background:transparent}
			.tvr-main input:hover,.tvr-main input:focus{border-color:#E7E0D0;background:#fff}
			.tvr-sub{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:0 8px;font-size:11.5px;color:#8A8578;min-width:0}
			.tvr-sub a{color:#8A8578;text-decoration:none;direction:ltr;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
			.tvr-sub a:hover{color:#7A1F1F}
			.tvr-f{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr) minmax(0,1.4fr) minmax(0,1fr);gap:8px;align-items:center}
			.tvr-ser{display:flex;gap:6px;min-width:0}.tvr-ser>div{flex:1;min-width:0}
			.tvr-ser input{width:52px;box-sizing:border-box;border:.5px solid #E7E0D0;border-radius:10px;text-align:center;height:38px}
			.tvr-f .tcb-btn,.tvr-bulk .tcb-btn{min-width:0}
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
			#itReview{container-type:inline-size}
			@container (max-width:1000px){.tvr-row{grid-template-columns:28px 44px minmax(0,1fr)}.tvr-f{grid-column:1/-1;grid-template-columns:1fr 1fr}.tvr-iss{grid-column:1/-1}.tvr-bulk{grid-template-columns:1fr 1fr}}
			@container (max-width:520px){.tvr-f{grid-template-columns:1fr}.tvr-bulk{grid-template-columns:1fr}}
		</style>`);
		const PAGE = 80;
		let shownN = PAGE, player = null, playing = -1;
		const combos = { sheikh: new Set(), series: new Set(), cat: new Set() }; // every list of a kind, so a new name reaches them all
		const catTaxOf = sec => (SEC[sec] || {}).catTax || '';
		const cleanSheikh = n => String(n || '').replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, '').trim();
		// Names as the site has them (the folder's spelling becomes the site's sheikh where it is the same person).
		rows.forEach(r => { const s = r.sheikh && findSheikh(r.sheikh); if (s) r.sheikh = s.name; if (r.series && !r._ser) r.series = seriesFor(r.series, r.sheikh); r._ser = 1; });
		const secItems = () => [{ value: '', label: '— القسم —' }].concat(Object.entries(SEC).map(([k, s]) => ({ value: k, label: esc(s.plural), icon: s.ti })));
		const sheikhItems = cur => {
			const it = [{ value: '', label: '— بلا شيخ —' }].concat(D.sheikhs.map(s => Object.assign(A.sheikhItem(s), { value: s.name })));
			if (cur && !it.some(x => x.value === cur)) it.push({ value: cur, label: esc(cur) + ' <small style="color:#B26B00">(جديد)</small>', text: cur });
			return it;
		};
		// Only the chosen sheikh's series (and those with no lesson yet), each with its sheikh in a capsule.
		const cap = n => n ? `<span class="tcb-cap">${esc(unent(n))}</span>` : '';
		const serItem = s => ({ value: String(s.id), label: esc(unent(s.name)) + cap(s.sheikh), text: unent(s.name) + ' ' + unent(s.sheikh), icon: 'ti-stack-2' });
		const seriesItems = (cur, sheikh) => {
			const it = [{ value: '', label: '— بلا سلسلة —' }].concat(D.seriesList.filter(s => !sheikh || !s.sheikh || sameSheikh(s.sheikh, sheikh)).map(serItem));
			if (cur && !it.some(x => x.value === String(cur))) { const s = seriesById(cur); it.push(s ? serItem(s) : { value: String(cur), label: esc(seriesName(cur)) + ' <small style="color:#B26B00">(جديدة)</small>', text: seriesName(cur) }); }
			return it;
		};
		const catItems = (tax, cur) => {
			const it = [{ value: '', label: '— بلا تصنيف —' }].concat((D.cats[tax] || []).map(c => ({ value: c.name, label: esc(c.name) })));
			if (cur && !it.some(x => x.value === cur)) it.push({ value: cur, label: esc(cur) + ' <small style="color:#B26B00">(جديد)</small>', text: cur });
			return it;
		};
		const refresh = kind => combos[kind].forEach(c => c.refresh());
		// «إضافة «…»»: made now on the site (term() keeps it in the lists), then offered in every row.
		const addSheikh = async q => { // an exact name only: «محمد علي» never becomes «محمد علي الصابوني» (review)
			const n = cleanSheikh(q); if (!n) return null;
			if (!D.sheikhs.some(s => norm(s.name) === norm(n))) { const t = await api({ path: '/wp/v2/tawhed_sheikh', method: 'POST', data: { name: n, meta: { tawhed_title: /^(الدكتور|د\/|د\.)/.test(q) ? 'dr' : 'sheikh' } } }); D.sheikhs.push({ id: t.id, name: n, count: 0 }); }
			setTimeout(() => refresh('sheikh')); return { value: n, label: esc(n) }; };
		const addSeries = sheikhOf => async q => { const s = await makeSeries(q, sheikhOf()); setTimeout(() => refresh('series')); return serItem(s); };
		const SER_ADD = { addAlways: true, addLabel: q => 'إضافة سلسلة «' + q + '»' };
		const misfit = r => { const s = seriesById(r.series); return !!(s && s.sheikh && r.sheikh && !sameSheikh(s.sheikh, r.sheikh)); };
		const addCat = tax => async q => { if (!tax) throw new Error('اختر القسم أولًا: التصنيف من تصنيفات القسم.'); await term(tax, q); setTimeout(() => refresh('cat')); return { value: q, label: esc(q) }; };
		const combo = (el, kind, items, value, onChange, add) => {
			const c = TawhedCombo.create(el, Object.assign({ items: items(), value, onChange, add, placeholder: kind === 'sec' ? '' : 'ابحث أو اكتب اسمًا جديدًا', search: kind !== 'sec' }, kind === 'series' ? SER_ADD : {}));
			if (combos[kind]) { const h = { refresh: () => { if (!el.isConnected) { combos[kind].delete(h); return; } c.setItems(items()); } }; combos[kind].add(h); }
			return c;
		};
		const issues = r => {
			const out = [];
			if (r.attachTo) { // on the site already: only its copy is added
				if (r.existing) out.push(['done', 'أُضيفت نسختها']);
				else out.push(r.file ? (canBackup(r) ? ['ok', 'موجودة في الموقع: تُضاف لها النسخة فقط'] : ['bad', 'النسخة ملف فيديو: mp4 أو webm أو mov']) : ['bad', 'اختر ملفها']);
				if (r.error) out.push(['bad', r.error]);
				return out.map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('');
			}
			if (!r.url && !r.file) out.push(['bad', files ? 'اختر ملفها' : 'بلا رابط']);
			else if (r.url && !/^https?:\/\//i.test(r.url)) out.push(['bad', 'رابط غير صالح']);
			if (!r.section) out.push(['bad', 'اختر القسم']);
			if (r.existing) out.push(['done', 'موجودة في الموقع']);
			if (r.error) out.push(['bad', r.error]);
			if (r.dateBad) out.push(['warn', `تاريخ غير مفهوم «${r.dateBad}»: تُنشر بتاريخ اليوم`]);
			if (r.section && SEC[r.section].people && !r.sheikh && !['book', 'article'].includes(r.section)) out.push(['warn', 'بلا شيخ: تُحفظ مسودة']);
			if (r.sheikh && !findSheikh(r.sheikh)) out.push(['warn', 'شيخ جديد يُضاف: ' + r.sheikh]);
			if (String(r.series || '').startsWith('new:')) out.push(['warn', 'سلسلة جديدة تُضاف: ' + seriesName(r.series)]);
			if (misfit(r)) out.push(['warn', 'السلسلة لشيخ آخر']);
			return out.map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('');
		};
		const preview = (r, i) => {
			if (!/^https?:\/\//i.test(r.url || '')) return '<span class="tvr-pv"><i class="ti ti-file"></i></span>'; // never a javascript: link (review)
			const k = kindOf(r.url);
			if (k === 'youtube') return `<a class="tvr-pv" href="${esc(r.url)}" target="_blank" rel="noopener" title="فتح في يوتيوب"><img src="https://i.ytimg.com/vi/${ytId(r.url)}/default.jpg" alt=""></a>`;
			if (k === 'audio' || k === 'video') return `<button type="button" class="tvr-pv${playing === i ? ' on' : ''}" data-play title="${k === 'audio' ? 'استماع' : 'فتح الفيديو'}"><i class="ti ti-player-${playing === i ? 'pause' : 'play'}"></i></button>`;
			if (k === 'pdf' && /^https?:\/\//i.test(r.url)) return `<a class="tvr-pv" href="${esc(r.url)}" target="_blank" rel="noopener" title="فتح PDF"><i class="ti ti-file-type-pdf"></i></a>`;
			return '<span class="tvr-pv"><i class="ti ti-file"></i></span>';
		};
		const urlTail = u => { try { const p = decodeURIComponent(new URL(u).pathname).split('/').filter(Boolean); return '…/' + p.slice(-2).join('/'); } catch (_) { return u; } };
		const rowHTML = (r, i) => `<div class="tvr-row${r.existing ? ' dup' : ''}${r.checked || r.existing ? '' : ' off'}" data-i="${i}">
			<label class="tvr-ck"><input type="checkbox" data-k="checked"${r.checked ? ' checked' : ''}${r.existing ? ' disabled' : ''} aria-label="تحديد"></label>
			${preview(r, i)}
			<div class="tvr-main"><input data-k="title" value="${esc(r.title)}" aria-label="العنوان">
				<div class="tvr-sub">${/^https?:\/\//i.test(r.url || '') ? `<a href="${esc(r.url)}" target="_blank" rel="noopener" title="${esc(r.url)}"><i class="ti ti-external-link"></i> ${esc(urlTail(r.url))}</a>` : ''}</div>
				${r.rawTitle ? `<div class="tvr-raw" title="العنوان كما جاء"><span>الأصل: ${esc(r.rawTitle)}</span><button type="button" data-raw>استعادة الأصل</button></div>` : ''}</div>
			<div class="tvr-f"><div data-c="sec"></div><div data-c="sheikh"></div><div class="tvr-ser"><div data-c="series"></div><input data-k="order" value="${esc(r.order)}" inputmode="numeric" placeholder="رقم" title="رقم الدرس في السلسلة"></div><div data-c="cat"></div></div>
			${files && !r.existing ? fileHTML(r) : ''}
			<div class="tvr-iss">${issues(r)}</div></div>`;
		// The row's own file, and for a YouTube video what is shown.
		const fileHTML = r => files.list.length || r.stored ? `<div class="tvr-file"><i class="ti ti-file-upload"></i>${r.stored ? `<span>على المساحة:</span><small>${esc(r.stored.name)}</small>` : `<select data-file aria-label="ملف المادة"><option value="">— بلا ملف —</option>${files.list.map((f, k) => `<option value="${k}"${r.file === f ? ' selected' : ''}>${esc(f.name)}</option>`).join('')}</select>`}${canBackup(r) ? `<select data-showas aria-label="مصدر العرض"><option value="backup">من يوتيوب، والملف نسخة احتياطية</option><option value="file"${r.show === 'file' ? ' selected' : ''}>العرض من المساحة</option></select>` : r.file && !r.attachTo ? '<span class="hint" style="margin:0">تُشغَّل المادة من هذا الملف</span>' : ''}</div>` : '';
		function mountRow(el, i) {
			const fs = el.querySelector('[data-file]'), sa = el.querySelector('[data-showas]');
			if (fs) fs.onchange = () => { const f = files.list[+fs.value], x = fs.value === '' ? null : f; if (x) rows.forEach(o => { if (o.file === x && !o.stored) o.file = null; }); files.give(rows[i], x); paintRows(); };
			if (sa) sa.onchange = () => { rows[i].show = sa.value; };
			if (rows[i].attachTo) { el.querySelector('.tvr-f').innerHTML = ''; el.querySelector('.tvr-main input').readOnly = true; return; }
			const r = rows[i], on = (k, cb) => v => { r[k] = v; cb && cb(); el.querySelector('.tvr-iss').innerHTML = issues(r); };
			combo(el.querySelector('[data-c="sec"]'), 'sec', secItems, r.section, on('section', () => { mountCat(); if (r.file) setTimeout(paintRows); }));
			let serC = null;
			// Another sheikh: his series only; a series of the former one is let go.
			combo(el.querySelector('[data-c="sheikh"]'), 'sheikh', () => sheikhItems(r.sheikh), r.sheikh || '', on('sheikh', () => { if (misfit(r)) { r.series = ''; } if (serC) { serC.setItems(seriesItems(r.series, r.sheikh)); serC.set(String(r.series || '')); } }), addSheikh);
			serC = combo(el.querySelector('[data-c="series"]'), 'series', () => seriesItems(r.series, r.sheikh), String(r.series || ''), on('series'), addSeries(() => r.sheikh));
			const mountCat = () => { const tax = catTaxOf(r.section), box = el.querySelector('[data-c="cat"]');
				if (!tax) { box.innerHTML = '<span class="hint" style="font-size:12px">لا تصنيفات لهذا القسم</span>'; return; }
				combo(box, 'cat', () => catItems(catTaxOf(r.section), r.cat), r.cat || '', on('cat'), addCat(tax)); };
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
				<div class="tve-row" style="margin-top:12px"><label class="f tvi-mode">النشر<select id="rMode"><option value="publish">نشر المكتمل، ومسودة لما فيه نقص</option><option value="draft">مسودات للكل</option></select></label>
					<button class="tve-btn pri" id="rGo"><i class="ti ti-file-import"></i>إنشاء المواد المحددة</button></div>
				<div class="tvi-prog"><div class="bar"><span id="rBar"></span></div><p class="hint" id="rMsg">${lastMsg}</p></div></div></div>`;
			// The bulk lists: the same lists as the rows, with «إضافة».
			const bulk = { section: '', sheikh: '', series: '', cat: '' }, keep = { value: '', label: '— كما هو —' };
			// Applied at once (owner, 13 Dec 2026: a series chosen here, with no «تطبيق» pressed, reached no item).
			const applyBulk = k => { if (!bulk[k]) return; let n = 0; rows.forEach(r => { if (r.checked && !r.existing && !r.attachTo) { r[k] = bulk[k] === 'none' ? '' : bulk[k]; if (k === 'sheikh' && misfit(r)) r.series = ''; n++; } }); if (k === 'sheikh') refresh('series'); paintRows(); host.querySelector('#bkMsg').textContent = n ? 'طُبّق على ' + (n === 1 ? 'مادة واحدة' : n === 2 ? 'مادتين' : n <= 10 ? n + ' مواد' : n + ' مادة') + '.' : 'لا مواد محددة.'; };
			const bulkSec = () => bulk.section || (s => s.size === 1 ? [...s][0] : '')(new Set(rows.filter(r => r.checked).map(r => r.section)));
			TawhedCombo.create(host.querySelector('#bkSec'), { search: false, items: [Object.assign({}, keep, { label: '— القسم: كما هو —' })].concat(secItems().slice(1)), value: '', onChange: v => { bulk.section = v; applyBulk('section'); mountBulkCat(); } });
			combo(host.querySelector('#bkSh'), 'sheikh', () => [Object.assign({}, keep, { label: '— الشيخ: كما هو —' })].concat(sheikhItems('').slice(1)), '', v => { bulk.sheikh = v; applyBulk('sheikh'); }, addSheikh);
			combo(host.querySelector('#bkSe'), 'series', () => [Object.assign({}, keep, { label: '— السلسلة: كما هي —' }), { value: 'none', label: '— بلا سلسلة —' }].concat(seriesItems('', bulk.sheikh).slice(1)), '', v => { bulk.series = v; applyBulk('series'); }, addSeries(() => bulk.sheikh));
			const mountBulkCat = () => { const tax = catTaxOf(bulkSec()), box = host.querySelector('#bkCat'); bulk.cat = '';
				if (!tax) { box.innerHTML = '<span class="hint" style="font-size:12px">التصنيف: اختر قسمًا واحدًا</span>'; return; }
				combo(box, 'cat', () => [Object.assign({}, keep, { label: '— التصنيف: كما هو —' })].concat(catItems(catTaxOf(bulkSec()), '').slice(1)), '', v => { bulk.cat = v; applyBulk('cat'); }, addCat(tax)); };
			mountBulkCat();
			host.querySelector('#rAll').onchange = e => { pickable().forEach(r => { r.checked = e.target.checked; }); paintRows(); pickState(); mountBulkCat(); };
			host.querySelector('.tvr-more').onclick = () => { shownN += PAGE; paintRows(); };
			const list = host.querySelector('.tvr-list');
			list.addEventListener('change', e => {
				const el = e.target.closest('.tvr-row'), k = e.target.dataset.k; if (!el || !k) return;
				const r = rows[+el.dataset.i];
				r[k] = e.target.type === 'checkbox' ? e.target.checked : e.target.value.trim();
				if (k === 'title') { r._mine = 1; delete r.rawTitle; const raw = el.querySelector('.tvr-raw'); if (raw) raw.remove(); } // written by hand: never cleaned over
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
				// Not read: not opened empty, or saving it would wipe the whole list.
				try { have = (await api({ path: '/tawhed/v1/title-strip' })).phrases || []; } catch (e) { A.say('تعذّرت قراءة العبارات: ' + (e.message || '')); return; }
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
						await api({ path: '/tawhed/v1/title-strip', method: 'POST', data: { phrases } });
						rows.forEach(r => { if (r._mine) return; if (r.rawTitle) { r.title = r.rawTitle; delete r.rawTitle; } r._clean = 0; delete r._sname; delete r._snum; });
						close(); cleanAll();
					} catch (e) { box.querySelector('[data-err]').textContent = e.message || 'تعذّر الحفظ'; box.querySelector('[data-save]').disabled = false; }
				};
			};
			host.querySelector('#rGo').onclick = () => create(rows, $('#rMode').value, files).then(paint);
		}
		if (files) { files.rows = rows; files.repaint = () => { if (host.querySelector('.tvr-list')) paintRows(); }; }
		paint();
		if (files) files.match();
		// Titles as they came (YouTube, Telegram, file names), cleaned by the site (owner, 14 Dec 2026): signs, hashtags,
		// tags and the sheikh's name go, the number stays; the original is shown under it, to bring back. A numbered
		// title also gives its السلسلة and its place in it, for the suggestion above the list.
		const cleanAll = async () => {
			const todo = rows.filter(r => !r.existing && !r.attachTo && !r._clean && !r._mine && r.title);
			if (!todo.length) return;
			try {
				for (let i = 0; i < todo.length; i += 200) {
					const part = todo.slice(i, i + 200);
					const got = (await api({ path: '/tawhed/v1/clean-titles', method: 'POST', data: { titles: part.map(r => r.title) } })).items;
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
		// «يبدو أن هذه 7 دروس من سلسلة «…»»: the numbered rows not yet in a سلسلة, by the name in their titles;
		// shown for two or more, or for one when the site has that سلسلة already.
		const countOf = n => n === 2 ? 'درسين' : few(n) ? n + ' دروس' : n + ' درسًا';
		const ignored = new Set();
		function paintSeriesHint() {
			const box = host.querySelector('#rSerHint'); if (!box) return;
			const groups = new Map();
			rows.forEach((r, i) => {
				if (r.existing || r.series || !r._sname) return;
				const name = r._sname, sheikh = r.sheikh || '', key = norm(name) + '|' + norm(sheikh);
				if (ignored.has(key)) return;
				if (!groups.has(key)) groups.set(key, { key, name, sheikh, rows: [] });
				groups.get(key).rows.push(i);
			});
			const list = [...groups.values()].map(g => Object.assign(g, { target: (n => { const name = g.name, sheikh = g.sheikh; return seriesFor(name, sheikh); })() }))
				.filter(g => g.rows.length >= 2 || !(n => { const name = g.name, target = g.target; return String(target).startsWith('new:'); })());
			box.innerHTML = list.slice(0, 6).map(g => {
				const fresh = (() => { const name = g.name, target = g.target; return String(target).startsWith('new:'); })();
				return `<div class="tvr-serrow"><i class="ti ti-stack-2"></i><span>${g.rows.length === 1 ? 'درس من' : 'يبدو أن هذه ' + countOf(g.rows.length) + ' من'} ${fresh ? 'سلسلة' : 'السلسلة الموجودة'} «<b>${esc(g.name)}</b>»${g.sheikh ? ' · ' + esc(g.sheikh) : ''}</span>
					<button type="button" class="tve-btn pri" data-ser="${esc(g.key)}">${fresh ? 'إنشاء السلسلة ووضعها فيها بترتيبها' : 'ضمّها إليها بترتيبها'}</button>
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
	/* ---------- The items' own files (owner, 24 Dec 2026) ----------
	   In «مقارنة القنوات»: files from a shared folder (Drive, Dropbox…) or from this device, each given to its item by its
	   title, then moved to the account and folder chosen when the item is made: a Latin name there, made from the item's
	   Arabic title, and the Arabic title on the site. A YouTube item keeps YouTube and takes the file as its copy
	   (inc/video-backup.php), or shows the file; an item with no YouTube video plays the file. */
	const plain = s => norm(s).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[^\p{L}\p{N}]+/gu, ' ').replace(/(^| )0+(?=\d)/g, '$1').trim();
	const noExt = s => String(s || '').replace(/\.[a-z0-9]{2,5}$/i, '');
	/** How near a file's name is to a title: 1 the same, 0 not at all. Two different numbers are two different lessons. */
	function nameScore(file, title) {
		const a = plain(noExt(file)), b = plain(title);
		if (!a || !b) return 0;
		if (a === b) return 1;
		const na = a.match(/\d+/g) || [], nb = b.match(/\d+/g) || [];
		const [few, more] = na.length < nb.length ? [na, nb] : [nb, na];
		if (!few.every(n => more.includes(n))) return 0; // «رمضان 1446 (5)» is not «رمضان 1446 (6)»
		const [s, l] = a.length < b.length ? [a, b] : [b, a];
		if (s.length >= 10 && l.startsWith(s)) return 0.95; // a long title cut in the file's name
		const A1 = new Set(a.split(' ')), B1 = new Set(b.split(' ')), both = [...A1].filter(w => B1.has(w)).length;
		return both / (A1.size + B1.size - both);
	}
	function filesCard(host) {
		const F = window.TawhedFiles, MEDIA_FILE = /\.(mp4|webm|mov|mp3|m4a|aac|ogg|opus|wav|pdf)$/i, LASTDEST = 'tawhed-xfer-dest';
		const ctx = { list: [], dest: null, show: 'backup', busy: false, stop: false, repaint: null, rows: [] };
		try { ctx.dest = JSON.parse(localStorage.getItem(LASTDEST) || 'null'); } catch (_) {}
		const acc = id => (D.accounts || []).find(a => a.id === id);
		if (ctx.dest && ctx.dest.root && !acc(ctx.dest.root)) ctx.dest = null; // an account removed since
		const accName = id => id ? (acc(id) || {}).name || 'حساب' : 'ملفات الموقع';
		host.innerHTML = `<style>
			.tvb-src{display:flex;gap:8px;flex-wrap:wrap}.tvb-src input[type=url]{flex:1;min-width:min(260px,100%);height:40px;padding:0 12px;border:1px solid #E7E0D0;border-radius:10px;font:inherit;direction:ltr;text-align:left}
			.tvb-line{display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid #EFE9DC}
			.tvb-line select,.tvr-file select{height:36px;max-width:100%;border:1px solid #E7E0D0;border-radius:9px;padding:0 10px;font:600 13px Cairo,sans-serif;background-color:#fff}
			.tvr-file{grid-column:1/-1;display:flex;align-items:center;gap:8px 10px;flex-wrap:wrap;padding:8px 10px;border-radius:10px;background:#F6F3EA;font-size:13px}
			.tvr-file select[data-file]{flex:1 1 220px;min-width:0}.tvr-file small{color:#6B7280;direction:ltr;overflow-wrap:anywhere}</style>
			<div class="tve-card"><h2><i class="ti ti-cloud-upload"></i>ملفات هذه المواد على المساحة (اختياري)</h2><div class="tve-body">
				<p class="hint">ضع رابط مجلد مشترك (Google Drive أو Dropbox أو غيرهما) أو اختر الملفات من جهازك، فيُطابَق كل ملف مع مادته بالعنوان. تُنقل الملفات عند «إنشاء المواد المحددة»: باسم لاتيني على المساحة، وبالعنوان العربي في الموقع.</p>
				<form class="tvb-src"><input type="url" placeholder="https://drive.google.com/drive/folders/…" aria-label="رابط المجلد" autocomplete="off"><button class="tve-btn"><i class="ti ti-folder-search"></i>قراءة المجلد</button>
					<label class="tve-btn"><i class="ti ti-file-upload"></i>ملفات من الجهاز<input type="file" data-dev multiple hidden accept="video/*,audio/*,.pdf"></label>
					<label class="tve-btn"><i class="ti ti-folder-up"></i>مجلد من الجهاز<input type="file" data-dev webkitdirectory multiple hidden></label></form>
				<p class="hint" data-msg aria-live="polite"></p>
				<div class="tvb-line"><span data-dest></span><span class="tvf-space" data-space hidden></span><button type="button" class="tve-btn" data-pick><i class="ti ti-folder-open"></i>اختيار المساحة والمجلد</button></div>
				<div class="tvb-line"><label>فيديو يوتيوب الذي له ملف: <select data-show><option value="backup">يُعرض من يوتيوب، والملف نسخة احتياطية</option><option value="file">يُعرض من المساحة</option></select></label>
					<button type="button" class="tve-btn" data-stop hidden><i class="ti ti-player-stop"></i>إيقاف النقل</button></div>
			</div></div>`;
		const $f = s => host.querySelector(s), msg = t => { $f('[data-msg]').textContent = t; };
		const paintDest = async () => {
			const d = ctx.dest, sp = $f('[data-space]'); sp.hidden = true;
			$f('[data-dest]').innerHTML = !d ? '<span class="hint" style="margin:0">لم تُختر المساحة بعد.</span>'
				: `<i class="ti ti-folder"></i> <b>${esc(accName(d.root))}</b>${d.folder ? ` <bdi>/ ${esc(d.folder)}</bdi>` : ' (المجلد الرئيسي)'}${ctx.noWeb() ? ' <span style="color:#B3261E">هذا الحساب بلا «رابط عام» في «إدارة FTP»، فلا تُشغَّل ملفاته في الموقع. أضفه أو اختر حسابًا آخر.</span>' : ''}`;
			if (d) try { const s = await F.spaceOf(d.root, accName(d.root)); if (ctx.dest === d) { sp.innerHTML = F.spaceText(s); sp.hidden = false; } } catch (_) {}
		};
		ctx.noWeb = () => !!(ctx.dest && ctx.dest.root && !(acc(ctx.dest.root) || {}).web);
		$f('[data-pick]').onclick = async () => {
			if (ctx.busy) return;
			const to = await F.dialog({ mode: 'folder', chooseLabel: 'الحفظ في هذا المجلد', title: 'اختر المساحة والمجلد' });
			if (!to) return;
			ctx.dest = { root: to.root || '', folder: to.folder || '' };
			try { localStorage.setItem(LASTDEST, JSON.stringify(ctx.dest)); } catch (_) {}
			paintDest();
		};
		$f('[data-show]').onchange = e => { ctx.show = e.target.value; ctx.rows.forEach(r => { if (!r.stored) r.show = ctx.show; }); ctx.repaint && ctx.repaint(); };
		$f('[data-stop]').onclick = () => { ctx.stop = true; };
		// Each file to the nearest item, the surest pairs first; an item with a file already keeps it.
		ctx.match = () => {
			const pairs = [], taken = new Set(ctx.rows.map(r => r.file).filter(Boolean));
			ctx.rows.forEach(r => { if (r.file || r.existing) return; ctx.list.forEach(f => {
				if (taken.has(f) || (ytId(r.url) && !/\.(mp4|webm|mov)$/i.test(f.name))) return; // a sound file is given to a video by hand only
				const id = r.url && ytId(r.url), names = [r.title, r.rawTitle, r.srcTitle].concat(r.names || []).filter(Boolean);
				const s = (id && f.name.includes(id)) || (r.names || []).includes(f.name) ? 2 : Math.max(0, ...names.map(n => nameScore(f.name, n)));
				if (s >= 0.6) pairs.push([s, r, f]);
			}); });
			pairs.sort((a, b) => b[0] - a[0]).forEach(([, r, f]) => { if (!r.file && !taken.has(f)) { ctx.give(r, f); taken.add(f); } });
			const n = ctx.rows.filter(r => r.file).length;
			msg(ctx.list.length ? `الملفات: ${ctx.list.length}. طُوبق منها ${n} مع موادها${n < ctx.rows.length ? '، والباقي تختار ملفه من الجدول أو تتركه' : ''}.` : '');
			ctx.repaint && ctx.repaint();
		};
		ctx.give = (r, f) => { r.file = f || null; delete r.error; if (r.attachTo) return; const of = f && secFromLink('https://x/' + encodeURIComponent(f.name)); if (f && (!r.section || (of !== 'video' && r.section === 'video')) && SEC[of]) r.section = of; else if (!f && ytId(r.url) && SEC.video) r.section = 'video'; }; // a sound file never makes a video
		const add = files => {
			const have = new Set(ctx.list.map(f => f.name + '|' + f.size));
			const fresh = files.filter(f => MEDIA_FILE.test(f.name) && !have.has(f.name + '|' + f.size));
			ctx.list = ctx.list.concat(fresh);
			ctx.match();
			if (!fresh.length) msg(files.length ? 'لا جديد: هذه الملفات مضافة من قبل، أو ليست صوتًا ولا فيديو ولا PDF.' : 'لا ملفات في هذا المجلد.');
		};
		host.querySelectorAll('[data-dev]').forEach(inp => { inp.onchange = () => { add([...inp.files].filter(f => f.size > 0 && f.name[0] !== '.').map(f => ({ name: f.name, size: f.size, dev: f }))); inp.value = ''; }; });
		$f('form').onsubmit = async e => {
			e.preventDefault();
			const url = $f('input[type=url]').value.trim(), btn = $f('form button'); if (!url || ctx.busy) return;
			btn.disabled = true;
			const got = [];
			let opened = 0;
			const read = async (u, depth) => { // the folder and those inside it (a Takeout folder has its videos three deep)
				msg(`جارٍ قراءة المجلد… ${got.length ? got.length + ' ملف' : ''}`);
				const r = await api({ path: '/tawhed/v1/transfer/resolve', method: 'POST', data: { url: u } }); opened++;
				r.items.forEach(x => { if (x.ok) got.push({ name: x.name, size: x.size > 0 ? x.size : -1, url: x.url, from: u }); });
				if (depth < 4) for (const f of r.folders || []) { if (opened >= 60) break; await read(f.url, depth + 1); }
			};
			try { await read(url, 0); add(got); } catch (err) { if (got.length) add(got); msg((got.length ? `قُرئ ${got.length} ملفًا ثم تعذّر الباقي: ` : '') + (err.message || 'تعذّر قراءة الرابط')); }
			btn.disabled = false;
		};
		/** An item's file, moved to the storage under a Latin name made from its title. → { url, name } */
		ctx.put = async (r, say) => {
			const f = r.file, ext = f.name.split('.').pop().toLowerCase(), name = F.latinName((r.title || noExt(f.name)).replace(/\./g, ' ') + '.' + ext, 0), d = ctx.dest;
			const stopped = () => ctx.stop;
			let out;
			if (f.dev) out = await F.upload(f.dev, d.folder, { root: d.root, name, stopped, onProgress: (n, all) => say(`${F.mb(n)} من ${F.mb(all)}`) });
			else out = await F.move({ url: f.url, name, size: f.size }, { root: d.root, folder: d.folder, account: accName(d.root) }, { stopped, onStatus: say,
				renew: async () => ((await api({ path: '/tawhed/v1/transfer/resolve', method: 'POST', data: { url: f.from } })).items.find(x => x.name === f.name) || {}).url || '' });
			if (!out.url) throw new Error('حُفظ الملف، لكن هذا الحساب بلا «رابط عام» في «إدارة FTP»');
			const saved = decodeURIComponent(out.url.split(/[?#]/)[0].split('/').pop());
			ctx.names[saved] = (r.title || noExt(f.name)).replace(/[\\/]/g, ' ') + '.' + ext;
			return { url: out.url, name: saved };
		};
		ctx.names = {};
		// The Arabic names, kept on the site as «نقل الملفات» keeps them («من مجلد» reads them back).
		ctx.keepNames = async () => { if (Object.keys(ctx.names).length) try { await api({ path: '/tawhed/v1/safe-names', method: 'POST', data: { root: (ctx.dest.folder || 'transfer').replace(/\//g, '__'), names: ctx.names, merge: true } }); ctx.names = {}; } catch (_) {} };
		ctx.setBusy = on => { ctx.busy = on; ctx.stop = false; $f('[data-stop]').hidden = !on; };
		paintDest();
		return ctx;
	}
	// The copy of a YouTube video is a video file, in «المرئيات»; elsewhere the file is what the item plays.
	const canBackup = r => !!(r.attachTo || (ytId(r.url) && r.section === 'video')) && !!r.file && /\.(mp4|webm|mov)$/i.test(r.file.name);

	const made = {};
	let lastMsg = ''; // the result of the last «إنشاء», shown again after the table is redrawn
	async function term(tax, name, extra) {
		const key = tax + '|' + norm(name); if (made[key]) return made[key];
		const list = tax === 'tawhed_sheikh' ? D.sheikhs : tax === 'tawhed_series' ? D.seriesList : (D.cats[tax] = D.cats[tax] || []);
		const have = tax === 'tawhed_sheikh' ? findSheikh(name) : list.find(t => norm(t.name) === norm(name));
		if (have) return (made[key] = have.id);
		let id;
		try { id = (await api({ path: '/wp/v2/' + tax, method: 'POST', data: Object.assign({ name }, extra || {}) })).id; }
		catch (e) { if (e.code === 'term_exists' && e.data && e.data.term_id) id = e.data.term_id; else throw e; }
		list.push({ id, name });
		return (made[key] = id);
	}
	// One run at a time (owner, 14 Dec 2026: a second press during a slow run made every item twice); the server refuses
	// a video or file it has already, too (?tawhed_once=1).
	// Work not yet created is not lost without a word (a review of 200 rows, closed by mistake).
	let unsaved = () => false;
	addEventListener('beforeunload', e => { if (creating || unsaved()) { e.preventDefault(); e.returnValue = ''; } });
	const mayReplace = async () => !unsaved() || await A.ask({ title: 'استبدال القائمة الحالية؟', text: 'فيها مواد لم تُنشأ بعد، وما عدّلته فيها يُفقد.', ok: 'استبدال', danger: true });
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
	const few = n => n % 100 >= 3 && n % 100 <= 10;
	let creating = false;
	async function create(rows, mode, files) {
		if (creating) return;
		creating = true;
		if ($('#rGo')) $('#rGo').disabled = true;
		try { await createAll(rows, mode, files); } finally { creating = false; }
	}
	async function createAll(rows, mode, files) {
		const list = rows.filter(r => r.checked && !r.existing && (r.attachTo ? canBackup(r) : (r.url || r.file) && r.section));
		const moving = list.some(r => r.file && !r.stored);
		if (moving && (!files.dest || files.noWeb())) { lastMsg = files.dest ? 'الحساب المختار بلا «رابط عام» في «إدارة FTP»: أضفه، أو اختر حسابًا آخر للملفات.' : 'اختر المساحة والمجلد اللذين تُحفظ فيهما الملفات، ثم أعد «إنشاء المواد المحددة».'; return; }
		const guard = e => { e.preventDefault(); e.returnValue = ''; };
		if (moving) { files.setBusy(true); window.addEventListener('beforeunload', guard); }
		try { await createList(list, mode, files); }
		finally { if (moving) { files.setBusy(false); window.removeEventListener('beforeunload', guard); await files.keepNames(); } }
	}
	async function createList(list, mode, files) {
		let i = 0, ok = 0, skipped = 0, copies = 0;
		for (const r of list) {
			i++; $('#rBar').style.width = Math.round(i / list.length * 100) + '%'; $('#rMsg').textContent = `${i} من ${list.length}: ${r.title}`;
			delete r.error;
			if (files && files.stop) break;
			// Its file first: an item is never made with a file that did not arrive.
			if (r.file && !r.stored) {
				const say = t => { $('#rMsg').textContent = `${i} من ${list.length}: ${r.title} — ${t}`; };
				try { say('نقل الملف…'); r.stored = await files.put(r, say); }
				catch (e) { if (files.stop) break; r.error = 'الملف: ' + (e.message || 'تعذّر نقله'); continue; }
			}
			const alt = r.stored && canBackup(r) ? { tawhed_alt_url: r.stored.url, tawhed_alt_on: r.show === 'file' } : null;
			if (r.attachTo) {
				try { await api({ path: `/wp/v2/${r.attachTo.type}/${r.attachTo.id}?_fields=id`, method: 'POST', data: { meta: alt } }); r.existing = true; r.checked = false; copies++; }
				catch (e) { r.error = e.message || 'تعذّر الحفظ'; }
				continue;
			}
			const link = r.stored && !alt ? r.stored.url : r.url, thumbOf = ytId(r.url);
			const S = SEC[r.section], k = kindOf(link), yt = ytId(link);
			const gap = (S.people && !r.sheikh && !['book', 'article'].includes(r.section));
			const body = { title: r.title || link, status: mode === 'draft' || gap ? 'draft' : 'publish', content: r.desc || '', meta: { tawhed_media_url: yt ? 'https://www.youtube.com/watch?v=' + yt : link, tawhed_media_kind: yt ? 'youtube' : k === 'pdf' ? 'pdf' : 'file', tawhed_youtube_id: yt } };
			if (alt) Object.assign(body.meta, alt);
			if (r.date && /^\d{4}-\d\d-\d\d/.test(r.date)) body.date = r.date.slice(0, 10) + 'T12:00:00';
			try {
				if (S.people && r.sheikh) body.tawhed_sheikh = [await term('tawhed_sheikh', r.sheikh.replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, ''), { meta: { tawhed_title: /^(الدكتور|د\/|د\.)/.test(r.sheikh) ? 'dr' : 'sheikh' } })];
				if (S.series && r.series) { body.tawhed_series = [await seriesId(r)]; const ord = +latin(r.order).replace(/\D/g, ''); if (ord) body.meta.tawhed_series_order = ord; }
				if (S.catTax && r.cat) body[S.catTax] = [await term(S.catTax, r.cat)];
				if (thumbOf) { try { body.featured_media = (await api({ path: '/tawhed/v1/image', method: 'POST', data: { url: r.thumb || `https://i.ytimg.com/vi/${thumbOf}/hqdefault.jpg`, title: r.title, key: 'yt:' + thumbOf } })).id; } catch (_) {} }
				if (thumbOf && r.dur && A.parseDur) { const s = A.parseDur(r.dur); if (s) body.meta.tawhed_duration = s; }
				await api({ path: `/wp/v2/${S.type}?_fields=id&tawhed_once=1`, method: 'POST', data: body });
				r.existing = true; r.checked = false; ok++;
			} catch (e) { if (e.code === 'tawhed_duplicate') { r.existing = true; r.checked = false; skipped++; } else r.error = e.message || 'تعذّر الإنشاء'; }
			await sleep(250);
		}
		const failed = list.filter(r => r.error);
		lastMsg = (files && files.stop ? 'أُوقف النقل. ' : '') + `أُنشئت ${ok} مادة من ${list.filter(r => !r.attachTo).length}.` + (copies ? ` وأُضيفت نسخة على المساحة لـ ${copies} من المواد الموجودة.` : '') + (skipped ? ` وتُركت ${skipped} لأنها موجودة في الموقع.` : '') + (failed.length ? ` تعذّر ${failed.length}: ${failed.map(r => esc(r.title) + ' (' + esc(r.error) + ')').join('، ')}.` : '') + ` <a href="${esc(D.durations)}">إكمال مددها</a>`;
		$('#rMsg').innerHTML = lastMsg;
	}

	/* ================= Excel ================= */
	async function excel() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-file-spreadsheet"></i> استيراد من ملف Excel</h1></div>
			<p class="hint">ملف xlsx أو csv بصف لكل مادة (الرابط وحده يكفي)، تُراجع قبل إنشائها.</p>
			<div class="tve-card"><div class="tve-body"><div class="tve-row"><label class="tve-btn pri"><i class="ti ti-upload"></i>اختيار ملف<input type="file" id="xFile" accept=".xlsx,.xls,.csv" hidden></label>
			<button class="tve-btn" id="xTpl"><i class="ti ti-download"></i>ملف نموذجي</button><span class="hint" id="xMsg"></span></div></div></div><div id="itReview"></div>`;
		const HEAD = { title: /عنوان|title|اسم الدرس|الاسم/i, url: /رابط|link|url/i, section: /قسم|section|نوع/i, sheikh: /شيخ|محاضر|كاتب|مؤلف|sheikh|author/i, series: /سلسل|series/i, order: /ترتيب|رقم|order|#/i, cat: /تصنيف|category/i, date: /تاريخ|date/i, desc: /وصف|description|نبذ/i };
		$('#xTpl').onclick = () => {
			const csv = '﻿' + 'العنوان,الرابط,القسم,الشيخ,السلسلة,الترتيب,التصنيف,التاريخ,الوصف\r\n' + 'الدرس الأول,https://www.youtube.com/watch?v=XXXXXXXXXXX,مرئيات,سيد عبد العال,اسم السلسلة,1,محاضرات ودروس,2024-01-31,\r\n';
			const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'tawhed-import-template.csv'; a.click();
		};
		$('#xFile').onchange = async e => {
			const f = e.target.files[0]; if (!f) return;
			if (!await mayReplace()) { e.target.value = ''; return; }
			$('#xMsg').textContent = 'جارٍ قراءة الملف…';
			try {
			if (!window.XLSX) await new Promise((res, rej) => { const s = document.createElement('script'); s.src = HERE.replace(/admin\/import-tools\.js.*$/, 'vendor/xlsx/xlsx.full.min.js?v=0.20.3'); /* SheetJS 0.20.3 in the theme (0.18.5 had CVE-2023-30533, CVE-2024-22363) */ s.onload = res; s.onerror = () => rej(new Error('تعذّر تحميل قارئ Excel')); document.head.appendChild(s); });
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
			try { const ex = new Set((await api({ path: '/tawhed/v1/import/existing', method: 'POST', data: { urls: rows.map(r => r.url).filter(Boolean) } })).existing); rows.forEach(r => { if (ex.has(r.url)) { r.existing = true; r.checked = false; } }); } catch (_) {}
			$('#xMsg').textContent = `قُرئ ${rows.length} صفًّا من «${f.name}».`;
			reviewGrid(rows, 'مواد الملف');
			} catch (err) { $('#xMsg').textContent = 'تعذّرت قراءة الملف: ' + (err.message || ''); }
			finally { e.target.value = ''; }
		};
	}

	/* ================= Folder ================= */
	async function folder() {
		// A folder browser (owner, 13 Dec 2026: «أليس هناك شكل أفضل»): the path as links, a filter, the folders in columns in
		// their natural order, and the folder's own files counted next to the button that uses it.
		if (!document.getElementById('tvfbStyle')) document.head.insertAdjacentHTML('beforeend', `<style id="tvfbStyle">
			.tvfb-top{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
			.tvfb-top select{height:40px;border-radius:10px;min-width:200px}
			.tvfb-crumbs{display:flex;align-items:center;flex-wrap:wrap;gap:2px;font-size:13.5px;min-width:0;flex:1}
			.tvfb-crumbs button{all:unset;cursor:pointer;padding:4px 8px;border-radius:8px;color:var(--burgundy,#7A1F1F);font-weight:600;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
			.tvfb-crumbs button:hover{background:#FBF6EA}.tvfb-crumbs button[aria-current]{color:#1F2328;cursor:default;background:none}
			.tvfb-crumbs .sep{color:#B8B0A0}
			.tvfb-find{display:flex;align-items:center;gap:6px;border:1px solid var(--line,#E7E0D0);border-radius:10px;padding:0 10px;height:40px;background:#fff;margin:12px 0 8px}
			.tvfb-find input{all:unset;flex:1;font-size:13.5px}
			.tvfb-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:6px;max-height:46vh;overflow:auto;padding:2px}
			.tvfb-list button{all:unset;box-sizing:border-box;display:flex;align-items:center;gap:8px;padding:9px 12px;border:1px solid #EFE9DC;border-radius:10px;background:#fff;cursor:pointer;font-size:13.5px;font-weight:600;color:#1F2328;min-width:0}
			.tvfb-list button:hover,.tvfb-list button:focus-visible{border-color:var(--burgundy,#7A1F1F);background:#FBF6EA}
			.tvfb-list button .ti-folder{color:#C9A24A;font-size:18px;flex:none}
			.tvfb-list button bdi{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;min-width:0}
			.tvfb-list button bdi small{display:block;font-weight:500;font-size:11px;color:#8A8578;overflow:hidden;text-overflow:ellipsis}
			.tvfb-list button .ti-chevron-left{color:#B8B0A0;flex:none}
			.tvfb-empty{grid-column:1/-1;color:#6B6B6B;font-size:13px;padding:8px 2px}
			.tvfb-use{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px;padding:10px 12px;background:#FBF6EA;border:1px solid #EFE6CF;border-radius:12px}
			.tvfb-use .what{flex:1;min-width:0;font-size:13.5px}
			.tvfb-use .what b{direction:ltr;unicode-bidi:plaintext}
		</style>`);
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-folder-down"></i> إنشاء مواد من مجلد</h1></div>
			<p class="hint">اختر الحساب، ثم افتح المجلد: كل ملف فيه (وفي ما تحته) يصير مادة باسمه، وتُراجع قبل إنشائها.</p>
			<div class="tve-card"><div class="tve-body">
				<div class="tvfb-top"><select id="fAcc" aria-label="الحساب"><option value="">ملفات الموقع</option></select>
					<nav class="tvfb-crumbs" id="fPath" aria-label="المسار"></nav><button class="tve-btn" id="fUp" title="المجلد الأعلى"><i class="ti ti-arrow-up"></i>أعلى</button></div>
				<label class="tvfb-find"><i class="ti ti-search"></i><input id="fFind" placeholder="ابحث في المجلدات" aria-label="ابحث في المجلدات"></label>
				<div id="fList" class="tvfb-list"></div>
				<div class="tve-row" style="margin-top:12px"><label class="tve-toggle"><input type="checkbox" id="fSer" checked> اجعل اسم المجلد سلسلة</label><span class="hint" id="fSerMsg"></span></div>
				<div class="tvfb-use"><span class="what" id="fWhat"></span><button class="tve-btn pri" id="fUse"><i class="ti ti-check"></i>استعمال هذا المجلد</button><span class="hint" id="fMsg"></span></div>
			</div></div><div id="itReview"></div>`;
		const PASS = {}; // in this page only, as in files.js: never kept by the browser
		const hdr = id => (id && PASS[id] ? { 'X-Tawhed-Ftp-Pass': PASS[id] } : {});
		let acc = '', path = '';
		const call = async req => {
			try { return await api(Object.assign({}, req, { headers: hdr(acc) })); }
			catch (e) {
				if (e.code === 'tawhed_ftp_pass' && acc) { const id = acc, p = await A.ask({ title: 'كلمة مرور الحساب', icon: 'ti-lock', ok: 'فتح', input: { label: 'كلمة مرور حساب FTP', type: 'password', dir: 'ltr', hint: 'لا تُحفظ على الموقع ولا في المتصفح: تبقى في هذه الصفحة وحدها.' } }); if (!p) throw new Error('لم تُكتب كلمة المرور'); PASS[id] = p; return api(Object.assign({}, req, { headers: hdr(acc) })); }
				throw e;
			}
		};
		try { ((await api({ path: '/tawhed/v1/files/accounts' })).accounts || []).forEach(a => $('#fAcc').insertAdjacentHTML('beforeend', `<option value="${esc(a.id)}">${esc(a.name || a.id)}</option>`)); } catch (_) {}
		const list = p => call({ path: '/tawhed/v1/files?root=' + encodeURIComponent(acc) + '&path=' + encodeURIComponent(p) });
		const COLL = new Intl.Collator('ar', { numeric: true, sensitivity: 'base' });
		let shownFolders = [], here = { files: 0 }, origOf = {};
		// Numbered folders («noraldeen_001» … «MoRaaft_031») by their number, then the others by name.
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
				const parts = path.split('/').filter(Boolean);
				$('#fPath').innerHTML = [`<button type="button" data-go=""${parts.length ? '' : ' aria-current="page"'}><i class="ti ti-home"></i> ${esc($('#fAcc').selectedOptions[0] ? $('#fAcc').selectedOptions[0].text : 'الجذر')}</button>`]
					.concat(parts.map((x, k) => `<span class="sep">›</span><button type="button" data-go="${esc(parts.slice(0, k + 1).join('/'))}"${k === parts.length - 1 ? ' aria-current="page"' : ''}><bdi>${esc(x)}</bdi></button>`)).join('');
				origOf = {}; (r.folders || []).forEach(f => { if (f.orig) origOf[f.name] = f.orig; }); // the Arabic name of a folder kept in Latin
				shownFolders = (r.folders || []).map(f => f.name).sort((a, b) => byFolder(origOf[a] || a, origOf[b] || b));
				here = { files: (r.files || []).length };
				$('#fFind').value = ''; paintFolders();
				$('#fUp').disabled = !parts.length;
				const name = parts[parts.length - 1] || ($('#fAcc').selectedOptions[0] ? $('#fAcc').selectedOptions[0].text : '');
				$('#fWhat').innerHTML = `المجلد: <b>${esc(name)}</b> · ${here.files ? count(here.files, 'ملف واحد', 'ملفان', 'ملفات', 'ملفًا') + ' فيه' : 'لا ملفات فيه مباشرة'}${shownFolders.length ? ' · ' + count(shownFolders.length, 'مجلد واحد', 'مجلدان', 'مجلدات', 'مجلدًا') + ' داخله' : ''}`;
			} catch (e) { if (my !== showSeq) return; $('#fList').innerHTML = ''; $('#fMsg').textContent = e.message || 'تعذّر فتح المجلد'; }
		}
		$('#fFind').addEventListener('input', paintFolders);
		$('#fPath').addEventListener('click', e => { const b = e.target.closest('[data-go]'); if (b && !b.hasAttribute('aria-current')) show(b.dataset.go); });
		$('#fAcc').onchange = () => { acc = $('#fAcc').value; show(''); };
		$('#fUp').onclick = () => show(path.split('/').slice(0, -1).join('/'));
		$('#fList').onclick = e => { const b = e.target.closest('[data-dir]'); if (b) show([path, b.dataset.dir].filter(Boolean).join('/')); };
		// A folder that only gathers files is not a series (owner, 26 Dec 2026).
		const serHint = () => { $('#fSerMsg').textContent = ($('#fSer').checked ? '' : 'المواد بلا سلسلة، ويمكن اختيارها في المراجعة. ') + ($('#itReview').childElementCount ? 'اضغط «استعمال هذا المجلد» من جديد ليُطبّق.' : ''); };
		$('#fSer').onchange = serHint;
		$('#fUse').onclick = async () => {
			if (!await mayReplace()) return;
			const asSeries = $('#fSer').checked;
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
				const maps = (await api({ path: '/tawhed/v1/safe-names' })).maps || [];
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
				const sh = findSheikh(up) ? findSheikh(up).name : findSheikh(last) ? findSheikh(last).name : '';
				return { title: clean(f.name) || f.name, url: f.url, section: secFromLink(f.url), sheikh: sh, series: asSeries && last && !findSheikh(last) ? last : '', order: num, cat: '', date: '', desc: '', checked: true };
			});
			try { const ex = new Set((await api({ path: '/tawhed/v1/import/existing', method: 'POST', data: { urls: rows.map(r => r.url) } })).existing); rows.forEach(r => { if (ex.has(r.url)) { r.existing = true; r.checked = false; } }); } catch (_) {}
			const why = [];
			if (cut) why.push('بعض المجلدات أكبر من الحد (200 مجلد داخل المجلد، أو 5 مستويات)، فلم تُقرأ كلها. افتح المجلد الناقص واستعمله وحده.');
			if (noUrl.length) why.push(`${noUrl.length} ملفًا بلا رابط على الإنترنت: هذا الحساب لم يُكتب له «بداية روابط الملفات على الإنترنت»${D.accountsUrl ? ` (<a href="${esc(D.accountsUrl)}" target="_blank">إدارة FTP</a>)` : ''}، مثل https://www.example.com/media إن كان هذا المجلد يُفتح على الإنترنت من هناك.`);
			const oddList = Object.entries(odd).filter(([e]) => !['jpg', 'jpeg', 'png', 'webp', 'gif', 'txt', 'db', 'ini', 'htaccess'].includes(e));
			if (oddList.length) why.push('أنواع لا تصير مواد: ' + oddList.map(([e, n]) => `${esc(e || '؟')} (${n})`).join('، ') + '.');
			$('#fMsg').innerHTML = `${rows.length} ملفًا.` + (why.length ? ' <span style="color:#B3261E">' + why.join(' ') + '</span>' : '');
			reviewGrid(rows, 'ملفات المجلد');
			$('#fSerMsg').textContent = asSeries ? '' : 'المواد بلا سلسلة، ويمكن اختيارها في المراجعة.';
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
			const rels = files.map(f => f.webkitRelativePath.split('/').slice(1).join('/')).filter(r => r && !/(^|\/)(desktop\.ini|thumbs\.db|\.ds_store)$/i.test(r) && !/^tawhed-rename/.test(r)).sort(coll.compare);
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
				try { const s = await api({ path: '/tawhed/v1/safe-names', method: 'POST', data: { root: topSafe, names } }); $('#snSaved').textContent = `حُفظت الأسماء الأصلية لـ ${s.count} ملفًا في الموقع.`; }
				catch (e) { $('#snSaved').textContent = 'تعذّر حفظ الأسماء الأصلية في الموقع: ' + (e.message || ''); return; }
				download('tawhed-rename.bat', script(change, false));
			};
			$('#snBack').onclick = () => download('tawhed-rename-back.bat', script(change, true));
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
					const r = await api({ path: '/tawhed/v1/images/lighten', method: 'POST' });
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
		if (autoHere('images')) {
			autoMsg('إنشاء نسخ خفيفة من الصور… أبقِ هذه الصفحة مفتوحة.');
			await $('#imGo').onclick();
			await autoNext();
		}
	}
	/* ================= Word files → articles ================= */
	// A .docx is a zip: its central directory lists the files; each one is stored or deflated, and the browser's own
	// DecompressionStream opens it (no library, nothing sent to the server to read it).
	async function readZip(file) {
		const buf = new Uint8Array(await file.arrayBuffer()), dv = new DataView(buf.buffer), dec = new TextDecoder();
		let eocd = -1;
		for (let i = buf.length - 22; i >= Math.max(0, buf.length - 65557); i--) if (dv.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
		if (eocd < 0) throw new Error('ليس ملف Word بصيغة ‎.docx‎');
		const files = {};
		let p = dv.getUint32(eocd + 16, true);
		for (let n = dv.getUint16(eocd + 10, true); n > 0 && dv.getUint32(p, true) === 0x02014b50; n--) {
			const nlen = dv.getUint16(p + 28, true);
			files[dec.decode(buf.subarray(p + 46, p + 46 + nlen))] = { method: dv.getUint16(p + 10, true), size: dv.getUint32(p + 20, true), off: dv.getUint32(p + 42, true) };
			p += 46 + nlen + dv.getUint16(p + 30, true) + dv.getUint16(p + 32, true);
		}
		const get = async name => {
			const f = files[name]; if (!f) return null;
			const start = f.off + 30 + dv.getUint16(f.off + 26, true) + dv.getUint16(f.off + 28, true), data = buf.subarray(start, start + f.size);
			if (f.method === 0) return data;
			if (f.method !== 8) throw new Error('طريقة ضغط غير معروفة داخل الملف');
			return new Uint8Array(await new Response(new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).arrayBuffer());
		};
		return { get, text: async name => { const b = await get(name); return b ? dec.decode(b) : ''; } };
	}
	const parseXml = s => new DOMParser().parseFromString(s, 'application/xml');
	const kid = (el, name) => el ? [...el.children].find(c => c.localName === name) : null;
	const kidsOf = (el, name) => el ? [...el.children].filter(c => c.localName === name) : [];
	const wval = el => el ? (el.getAttribute('w:val') ?? el.getAttribute('val')) : null;
	const IMG_TYPES = { png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg', gif: 'image/gif', webp: 'image/webp' };
	// One Word file → { title, html, author, words, images: [{ rid, path, ext }], zip }. Kept: paragraphs, headings,
	// bold and italic, lists, tables, links and pictures (in their place). Word's own look (fonts, colours) is left out:
	// the article takes the site's.
	async function docxToArticle(file) {
		const z = await readZip(file);
		const doc = parseXml(await z.text('word/document.xml'));
		const body = doc.documentElement && kid(doc.documentElement, 'body');
		if (!body) throw new Error('تعذّر قراءة نص الملف');
		const rels = {};
		const relDoc = await z.text('word/_rels/document.xml.rels');
		if (relDoc) for (const r of parseXml(relDoc).documentElement.children) rels[r.getAttribute('Id')] = { target: r.getAttribute('Target') || '', external: r.getAttribute('TargetMode') === 'External' };
		// Style ids are often local («1», «Titre»); their names are not («heading 1», «title»).
		const styles = {};
		const stDoc = await z.text('word/styles.xml');
		if (stDoc) for (const s of parseXml(stDoc).getElementsByTagNameNS('*', 'style')) {
			const ol = s.getElementsByTagNameNS('*', 'outlineLvl')[0];
			styles[s.getAttribute('w:styleId')] = { name: String(wval(kid(s, 'name')) || '').toLowerCase(), lvl: ol ? +wval(ol) : null };
		}
		const numFmt = {};
		const nbDoc = await z.text('word/numbering.xml');
		if (nbDoc) {
			const N = parseXml(nbDoc), abs = {};
			for (const a of N.getElementsByTagNameNS('*', 'abstractNum')) {
				const l0 = [...a.getElementsByTagNameNS('*', 'lvl')].find(l => l.getAttribute('w:ilvl') === '0');
				abs[a.getAttribute('w:abstractNumId')] = l0 ? wval(l0.getElementsByTagNameNS('*', 'numFmt')[0]) : 'bullet';
			}
			for (const n of N.getElementsByTagNameNS('*', 'num')) numFmt[n.getAttribute('w:numId')] = abs[wval(n.getElementsByTagNameNS('*', 'abstractNumId')[0])] || 'bullet';
		}
		const images = [], seen = {};
		const imagePath = t => t.startsWith('/') ? t.slice(1) : ('word/' + t).replace(/[^/]+\/\.\.\//g, '');
		const runs = el => {
			let out = '';
			for (const c of el.children) {
				if (c.localName === 'r') {
					const pr = kid(c, 'rPr'), on = tags => tags.some(tag => { const e = kid(pr, tag); return e && !['0', 'false'].includes(wval(e)); });
					let t = '';
					for (const x of c.children) {
						if (x.localName === 't') t += esc(x.textContent);
						else if (x.localName === 'tab') t += ' ';
						else if (x.localName === 'br' || x.localName === 'cr') t += '<br>';
						else if (x.localName === 'drawing' || x.localName === 'pict' || x.localName === 'object') {
							const b = x.getElementsByTagNameNS('*', 'blip')[0], im = x.getElementsByTagNameNS('*', 'imagedata')[0];
							const rid = b ? b.getAttribute('r:embed') : im ? im.getAttribute('r:id') : '';
							const rel = rid && rels[rid], ext = rel ? rel.target.split('.').pop().toLowerCase() : '';
							if (rel && !rel.external && IMG_TYPES[ext]) {
								if (!seen[rid]) { seen[rid] = 1; images.push({ rid, path: imagePath(rel.target), ext }); }
								t += `<img data-tw-img="${esc(rid)}" alt="">`;
							}
						}
					}
					if (t.replace(/<[^>]+>/g, '').trim()) {
						if (on(['b', 'bCs'])) t = `<strong>${t}</strong>`;
						if (on(['i', 'iCs'])) t = `<em>${t}</em>`;
					}
					out += t;
				} else if (c.localName === 'hyperlink') {
					const rel = rels[c.getAttribute('r:id')], inner = runs(c);
					out += rel && rel.external && /^https?:\/\//i.test(rel.target) ? `<a href="${esc(rel.target)}">${inner}</a>` : inner;
				} else if (['ins', 'smartTag', 'sdt', 'sdtContent', 'fldSimple', 'customXml'].includes(c.localName)) out += runs(c);
			}
			return out;
		};
		const blocks = [];
		const walk = parent => {
			for (const c of parent.children) {
				if (c.localName === 'p') {
					const pr = kid(c, 'pPr'), s = styles[wval(kid(pr, 'pStyle'))] || { name: String(wval(kid(pr, 'pStyle')) || '').toLowerCase(), lvl: null };
					const olEl = kid(pr, 'outlineLvl'), lvl = olEl ? +wval(olEl) : s.lvl, num = kid(pr, 'numPr'), numId = num && wval(kid(num, 'numId'));
					const html = runs(c).replace(/^(\s|&nbsp;|<br>)+|(\s|&nbsp;|<br>)+$/g, '');
					if (!html.replace(/<(?!img)[^>]+>/g, '').trim()) continue; // empty lines
					const hm = /^heading (\d)/.exec(s.name);
					if (s.name === 'title' || s.name === 'subtitle' && !blocks.length) blocks.push({ kind: 'title', html });
					else if (hm || (lvl !== null && lvl < 6)) blocks.push({ kind: 'h', level: hm ? +hm[1] : lvl + 1, html: html.replace(/<\/?(strong|em)>/g, '') });
					else if (numId && numId !== '0') blocks.push({ kind: 'li', list: numFmt[numId] === 'bullet' ? 'ul' : 'ol', html });
					else blocks.push({ kind: 'p', html, center: wval(kid(pr, 'jc')) === 'center' });
				} else if (c.localName === 'tbl') {
					const rows = kidsOf(c, 'tr').map(tr => '<tr>' + kidsOf(tr, 'tc').map(tc => '<td>' + kidsOf(tc, 'p').map(runs).filter(Boolean).join('<br>') + '</td>').join('') + '</tr>').join('');
					if (rows) blocks.push({ kind: 'table', html: `<table>${rows}</table>` });
				} else if (c.localName === 'sdt') walk(kid(c, 'sdtContent') || c);
			}
		};
		walk(body);
		const strip = h => h.replace(/<[^>]+>/g, '').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/\s+/g, ' ').trim();
		// The title: the document's «Title», else a first heading near the top, else the file's name.
		let title = '';
		// A line that opens the text («الحمد لله…») is never its title, even marked as a heading in Word (owner's file «الإلمام بمحاسن الصيام»).
		const ti = blocks.slice(0, 3).findIndex(b => (b.kind === 'title' || (b.kind === 'h' && b.level <= 2)) && !/^(الحمد ?لله|بسم الله|إن الحمد|أما بعد)/.test(strip(b.html)));
		if (ti >= 0 && strip(blocks[ti].html).length <= 200) { title = strip(blocks[ti].html); blocks.splice(ti, 1); }
		const PRE = /^(بقلم|كتبه|كتب|كتابة|إعداد|اعداد|الكاتب|المؤلف|تأليف|تاليف|للشيخ|لفضيلة الشيخ|لفضيلة)\s*[:：\/\-–]?\s*/;
		if (!title) {
			// The centred lines at the top, joined («المفاوز» / «بين أجيال المساجد…»), else the first short line.
			const isLine = b => { if (!b || !['p', 'h'].includes(b.kind) || /<img/.test(b.html)) return ''; const t = strip(b.html); return t && t.length <= 150 && t.split(' ').length <= 16 && !/[.،:]$/.test(t) && !PRE.test(t) && !/^(الحمد ?لله|بسم الله|إن الحمد|أما بعد)/.test(t) ? t : ''; };
			let n = 0;
			if (blocks[0] && blocks[0].center) while (n < 3 && blocks[n] && blocks[n].center && isLine(blocks[n])) n++;
			if (!n && isLine(blocks[0])) n = 1;
			if (n) { title = blocks.slice(0, n).map(b => isLine(b).replace(/^[\s–—-]+|[\s–—-]+$/g, '')).filter(Boolean).join(' ').replace(/\s+/g, ' ').trim(); blocks.splice(0, n); }
		}
		if (title && blocks[0] && norm(strip(blocks[0].html)) === norm(title)) blocks.splice(0, 1);
		if (!title) title = file.name.replace(/\.docx$/i, '').replace(/[_]+/g, ' ').trim();
		// The writer's line in the text («بقلم: الشيخ فلان», or the name alone at the top or the end) becomes the
		// article's writer and leaves the text (owner's request). A line counts only when it starts with such a word,
		// or is nothing but a sheikh of the site with his titles: a real sentence that mentions a sheikh stays.
		let writer = '';
		const HON = /(^|\s)(فضيلة|الشيخ|الدكتور|العلامة|الأستاذ|الاستاذ|د\s*[\/.]|أ\s*[\/.]|حفظه الله تعالى|رحمه الله تعالى|حفظه الله|رحمه الله)(?=\s|$)/g;
		const near = [...blocks.keys()].filter(k => k < 3 || k >= blocks.length - 3);
		const nameOf = line => line.replace(PRE, '').replace(HON, ' ').replace(/[()«»"]/g, ' ').replace(/\s+/g, ' ').trim();
		const knownOf = (name, pre) => D.sheikhs.find(s => norm(s.name) === norm(name)) || nameMatch(name) || (pre ? findSheikh(name) : null);
		for (const k of near) {
			const b = blocks[k]; if (!b || !['p', 'h', 'title'].includes(b.kind)) continue;
			const line = strip(b.html).replace(/[.،:]+$/, '').trim();
			if (!line || line.split(' ').length > 12) continue;
			const pre = PRE.test(line);
			let name = nameOf(line), cut = 1;
			const nx = blocks[k + 1];
			if (pre && !name && nx && ['p', 'h'].includes(nx.kind)) { const n2 = nameOf(strip(nx.html).replace(/[.،:]+$/, '').trim()); if (n2 && n2.split(' ').length <= 6) { name = n2; cut = 2; } }
			if (!name || name.split(' ').length > 6) continue;
			const known = knownOf(name, pre);
			if (known || pre) { writer = known ? known.name : name; blocks.splice(k, cut); break; }
		}
		if (!writer) {
			const extra = [...doc.getElementsByTagNameNS('*', 'txbxContent')];
			for (const nm of ['header1', 'header2', 'header3', 'footer1', 'footer2', 'footer3']) { const x = await z.text(`word/${nm}.xml`); if (x) extra.push(parseXml(x).documentElement); }
			const lines = extra.flatMap(el => [...el.getElementsByTagNameNS('*', 'p')].map(p => [...p.getElementsByTagNameNS('*', 't')].map(t => t.textContent).join('').replace(/\s+/g, ' ').replace(/[.،:]+$/, '').trim())).filter(Boolean);
			for (let i = 0; i < lines.length && !writer; i++) {
				if (lines[i].split(' ').length > 12) continue;
				const pre = PRE.test(lines[i]);
				let name = nameOf(lines[i]);
				if (pre && !name && lines[i + 1]) name = nameOf(lines[i + 1]);
				if (!name || name.split(' ').length > 6) continue;
				const known = knownOf(name, pre);
				if (known || pre) writer = known ? known.name : name;
			}
		}
		let html = '', list = null;
		for (const b of blocks) {
			if (b.kind === 'li') { if (list !== b.list) { if (list) html += `</${list}>`; html += `<${b.list}>`; list = b.list; } html += `<li>${b.html}</li>`; continue; }
			if (list) { html += `</${list}>`; list = null; }
			if (b.kind === 'h' || b.kind === 'title') { const n = Math.min(4, (b.level || 1) + 1); html += `<h${n}>${b.html}</h${n}>`; }
			else if (b.kind === 'table') html += b.html;
			else html += b.center ? `<p style="text-align:center">${b.html}</p>` : `<p>${b.html}</p>`;
		}
		if (list) html += `</${list}>`;
		const coreDoc = await z.text('docProps/core.xml');
		const author = coreDoc ? ((parseXml(coreDoc).getElementsByTagNameNS('*', 'creator')[0] || {}).textContent || '').trim() : '';
		const text = strip(html);
		return { title, html, author, writer, words: text ? text.split(' ').length : 0, images, zip: z };
	}

	async function word() {
		const ART = SEC.article, CAT = ART.catTax, cats = D.cats[CAT] || [];
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-file-word"></i> مقالات من ملفات Word</h1></div>
			<p class="hint">اختر ملفات Word ‏(‎.docx‎) كلها مرة واحدة أو اسحبها إلى المربع. تُقرأ في هذا المتصفح، ثم تراجع العناوين والكتّاب والتصنيفات قبل إنشاء المقالات. الصور التي في الملفات تُرفع معها في أماكنها، وأولاها صورة المقال.</p>
			<div class="tve-card tvi-drop" id="wDrop"><div class="tve-body"><div class="tve-row">
				<label class="tve-btn pri"><i class="ti ti-file-upload"></i>اختيار ملفات Word<input type="file" id="wFiles" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" multiple hidden></label>
				<span class="hint" id="wMsg">أو اسحب الملفات إلى هذا المربع.</span></div></div></div>
			<div id="wReview"></div>`;
		let rows = [], existing = null, last = '';
		unsaved = () => rows.some(r => r.checked && !r.done && !r.error);
		const findCat = name => cats.find(c => norm(c.name) === norm(name));
		// An article without a picture of its own takes the one its writer's other articles use most (owner's request); it can be changed.
		const wpCache = {};
		async function writerPic(name) {
			const s = name && (findSheikh(name) || nameMatch(name)); if (!s) return null;
			if (wpCache[s.id] !== undefined) return wpCache[s.id];
			const n = {};
			const list = await api({ path: `/wp/v2/${ART.type}?tawhed_sheikh=${s.id}&per_page=100&status=publish,draft&_fields=featured_media` }).catch(() => []);
			list.forEach(p => { if (p.featured_media) n[p.featured_media] = (n[p.featured_media] || 0) + 1; });
			const best = Object.entries(n).sort((a, b) => b[1] - a[1])[0];
			let out = null;
			if (best) { try { const m = await api({ path: `/wp/v2/media/${best[0]}?_fields=source_url,media_details` }); out = { id: +best[0], url: ((m.media_details && m.media_details.sizes && (m.media_details.sizes.thumbnail || m.media_details.sizes.medium)) || {}).source_url || m.source_url }; } catch (_) {} }
			return (wpCache[s.id] = out);
		}
		async function fillPics() {
			for (const r of rows) {
				if (r.done || r.picManual || r.images.length) continue;
				const p = await writerPic(r.sheikh);
				r.pic = p ? p.id : 0; r.picUrl = p ? p.url : '';
			}
		}
		async function loadExisting() {
			if (existing) return existing;
			existing = new Set();
			const deco = document.createElement('textarea');
			await pager(`/wp/v2/${ART.type}?status=publish,draft,pending&_fields=title`, p => { deco.innerHTML = (p.title && p.title.rendered) || ''; existing.add(norm(deco.value)); });
			return existing;
		}
		async function take(list) {
			const files = [...list].filter(f => /\.docx$/i.test(f.name)), old = [...list].filter(f => /\.doc$/i.test(f.name));
			if (!files.length) { $('#wMsg').textContent = old.length ? 'ملفات ‎.doc‎ القديمة لا تُقرأ: افتحها في Word واحفظها بصيغة ‎.docx‎ ثم اخترها.' : 'لم تُختر ملفات ‎.docx‎.'; return; }
			const ex = await loadExisting().catch(() => new Set());
			let k = 0;
			for (const f of files) {
				$('#wMsg').textContent = `جارٍ قراءة ${++k} من ${files.length}: ${f.name}`;
				const r = { file: f.name, checked: true, title: '', html: '', sheikh: '', cat: '', words: 0, images: [] };
				try {
					Object.assign(r, await docxToArticle(f));
					// The writer named in the text first; else the file's author, when he is a sheikh of the site.
					const sk = r.author && findSheikh(r.author);
					r.sheikh = r.writer || (sk ? sk.name : '');
					r.fromText = !!r.writer;
					if (ex.has(norm(r.title))) { r.dup = true; r.checked = false; }
					if (!r.words && !r.images.length) { r.error = 'الملف فارغ'; r.checked = false; }
				} catch (e) { r.error = e.message || 'تعذّرت قراءة الملف'; r.checked = false; r.title = f.name.replace(/\.docx$/i, ''); }
				rows.push(r);
			}
			await fillPics();
			$('#wMsg').textContent = `قُرئ ${files.length} ملفًا.` + (old.length ? ` وتُرك ${old.length} بصيغة ‎.doc‎ القديمة: احفظها ‎.docx‎ أولًا.` : '');
			paint();
		}
		$('#wFiles').onchange = e => { take(e.target.files); e.target.value = ''; };
		const drop = $('#wDrop');
		drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('over'); });
		drop.addEventListener('dragleave', () => drop.classList.remove('over'));
		drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('over'); take(e.dataTransfer.files); });

		const issues = r => {
			const out = [];
			if (r.error) out.push(['bad', r.error]);
			if (r.done) out.push(['done', 'أُنشئ']);
			if (r.dup && !r.done) out.push(['done', 'بالعنوان نفسه في الموقع']);
			if (!r.title.trim()) out.push(['bad', 'بلا عنوان']);
			if (r.fromText && !r.done) out.push(['done', 'الكاتب من نص المقال، وحُذف سطره']);
			if (r.sheikh && !findSheikh(r.sheikh)) out.push(['warn', 'كاتب جديد يُضاف إلى الدعاة']);
			if (r.cat && !findCat(r.cat)) out.push(['warn', 'تصنيف جديد']);
			if (r.saveError) out.push(['bad', r.saveError]);
			return out;
		};
		function paint() {
			const host = $('#wReview');
			if (!rows.length) { host.innerHTML = ''; return; }
			const n = rows.filter(r => r.checked && !r.done).length;
			host.innerHTML = `<div class="tve-card"><h2><i class="ti ti-list-check"></i>المقالات (${rows.length})</h2><div class="tve-body">
				<div class="tve-row tvi-bulk"><span class="hint">للمحدد:</span><input id="wbSh" placeholder="الكاتب" list="wSheikhs"><input id="wbCat" placeholder="التصنيف" list="wCats">
					<button class="tve-btn" id="wbSet"><i class="ti ti-check"></i>تطبيق على المحدد</button><button class="tve-btn" id="wClear"><i class="ti ti-trash"></i>إفراغ القائمة</button></div>
				<datalist id="wSheikhs">${D.sheikhs.map(s => `<option value="${esc(s.name)}">`).join('')}</datalist><datalist id="wCats">${cats.map(c => `<option value="${esc(c.name)}">`).join('')}</datalist>
				<div class="tvi-tablewrap"><table class="tvi-table tvi-word"><thead><tr><th><input type="checkbox" id="wAll" aria-label="تحديد الكل"></th><th>الملف</th><th>العنوان</th><th>الكاتب</th><th>الصورة</th><th>التصنيف</th><th>ملاحظات</th></tr></thead><tbody>
				${rows.map((r, i) => `<tr data-i="${i}" class="${r.done || r.dup ? 'dup' : ''}"><td><input type="checkbox" data-k="checked"${r.checked ? ' checked' : ''}${r.done || r.error === 'الملف فارغ' ? ' disabled' : ''}></td>
					<td class="wf"><b dir="auto">${esc(r.file)}</b><small>${r.words} كلمة${r.images.length ? ` · ${r.images.length} صورة` : ''}</small>${r.html ? `<button type="button" class="tvl-link" data-prev="${i}"><i class="ti ti-eye"></i>معاينة</button>` : ''}${r.link ? `<a class="tvl-link" href="${esc(r.link)}" target="_blank" rel="noopener"><i class="ti ti-external-link"></i>فتحه</a>` : ''}</td>
					<td><input data-k="title" value="${esc(r.title)}" class="wt"></td>
					<td><input data-k="sheikh" value="${esc(r.sheikh)}" list="wSheikhs" placeholder="بلا كاتب"></td>
					<td class="wpc"><span class="wpic" style="${r.picUrl ? `background-image:url('${esc(String(r.picUrl).replace(/['()\\\s"]/g, c => '%' + c.charCodeAt(0).toString(16).toUpperCase().padStart(2, '0')))}')` : ''}" title="${r.picManual ? 'صورة اخترتها' : r.images.length ? 'أول صورة في الملف' : r.pic ? 'صورة مقالات الكاتب' : 'بلا صورة'}">${r.picUrl ? '' : r.images.length ? '<i class="ti ti-file-word"></i>' : '<i class="ti ti-photo-off"></i>'}</span><button type="button" class="tvl-link" data-pic="${i}">تغيير</button></td>
					<td><input data-k="cat" value="${esc(r.cat)}" list="wCats" placeholder="بلا تصنيف"></td>
					<td>${issues(r).map(([k, t]) => `<span class="tvi-iss ${k}">${esc(t)}</span>`).join('')}</td></tr>`).join('')}
				</tbody></table></div>
				<div class="tve-row" style="margin-top:12px"><label class="f tvi-mode">الحالة<select id="wMode"><option value="publish">نشر مباشرة</option><option value="draft">حفظ مسودات للمراجعة</option></select></label>
					<button class="tve-btn pri" id="wGo"${n && !making ? '' : ' disabled'}><i class="ti ti-file-import"></i>إنشاء المقالات المحددة (${n})</button></div>
				<div class="tvi-prog"><div class="bar"><span id="wBar"></span></div><p class="hint" id="wOut">${last}</p></div></div></div>`;
			host.querySelector('#wAll').onchange = e => { rows.forEach(r => { if (!r.done && r.error !== 'الملف فارغ') r.checked = e.target.checked; }); paint(); };
			host.querySelector('tbody').addEventListener('change', e => {
				const tr = e.target.closest('tr'), k = e.target.dataset.k; if (!tr || !k) return;
				rows[+tr.dataset.i][k] = e.target.type === 'checkbox' ? e.target.checked : e.target.value.trim();
				if (k === 'sheikh') fillPics().then(paint); else paint();
			});
			host.querySelector('tbody').addEventListener('click', e => {
				const b = e.target.closest('[data-prev]'); if (b) { preview(rows[+b.dataset.prev]); return; }
				const p = e.target.closest('[data-pic]');
				if (p) A.pickMedia({ title: 'صورة المقال', library: { type: 'image' } }, a => { const r = rows[+p.dataset.pic]; r.pic = a.id; r.picUrl = (a.sizes && (a.sizes.thumbnail || a.sizes.medium || {}).url) || a.url; r.picManual = true; paint(); });
			});
			host.querySelector('#wbSet').onclick = () => {
				const sh = $('#wbSh').value.trim(), cat = $('#wbCat').value.trim();
				rows.forEach(r => { if (r.checked && !r.done) { if (sh) r.sheikh = sh; if (cat) r.cat = cat; } });
				(sh ? fillPics() : Promise.resolve()).then(paint);
			};
			host.querySelector('#wClear').onclick = () => { rows = []; last = ''; paint(); };
			host.querySelector('#wGo').onclick = create;
		}
		// The article as it will be saved, pictures included (read from the file, nothing uploaded yet).
		async function preview(r) {
			const dlg = document.createElement('dialog'); dlg.className = 'tvi-dlg';
			let html = r.html;
			const urls = [];
			for (const im of r.images) { const b = await r.zip.get(im.path); if (b) { const u = URL.createObjectURL(new Blob([b], { type: IMG_TYPES[im.ext] })); urls.push(u); html = html.split(`data-tw-img="${im.rid}"`).join(`src="${u}"`); } }
			dlg.innerHTML = `<div class="h"><b>${esc(r.title)}</b><button type="button" class="tve-btn" aria-label="إغلاق"><i class="ti ti-x"></i></button></div><article class="tvi-art" dir="rtl">${html}</article>`;
			document.body.appendChild(dlg);
			dlg.querySelector('button').onclick = () => dlg.close();
			dlg.addEventListener('close', () => { urls.forEach(u => URL.revokeObjectURL(u)); dlg.remove(); });
			dlg.showModal();
		}
		let making = false; // pressed twice, every article was made twice
		async function create() {
			if (making) return;
			making = true; $('#wGo').disabled = true;
			try { await createRows(); } finally { making = false; }
			paint();
		}
		async function createRows() {
			const list = rows.filter(r => r.checked && !r.done && r.title.trim() && !r.error);
			const status = $('#wMode').value;
			let k = 0, ok = 0;
			for (const r of list) {
				k++; $('#wBar').style.width = Math.round(k / list.length * 100) + '%'; $('#wOut').textContent = `${k} من ${list.length}: ${r.title}`;
				r.saveError = '';
				try {
					let content = r.html, featured = 0;
					for (const im of r.images) {
						const bytes = await r.zip.get(im.path); if (!bytes) continue;
						const type = IMG_TYPES[im.ext];
						const up = await api({ path: '/wp/v2/media?_fields=id,source_url', method: 'POST', body: new Blob([bytes], { type }), headers: { 'Content-Type': type, 'Content-Disposition': `attachment; filename="article-${Date.now()}-${im.rid.replace(/\W/g, '')}.${im.ext}"` } });
						api({ path: `/wp/v2/media/${up.id}`, method: 'POST', data: { title: r.title, alt_text: r.title } }).catch(() => {});
						content = content.split(`data-tw-img="${im.rid}"`).join(`src="${esc(up.source_url)}"`);
						featured = featured || up.id;
					}
					content = content.replace(/<img data-tw-img="[^"]*" alt="">/g, '');
					const body = { title: r.title.replace(/[<>]/g, '').trim(), content, status };
					if (r.picManual && r.pic) body.featured_media = r.pic;
					else if (featured) body.featured_media = featured;
					else if (r.pic) body.featured_media = r.pic;
					if (r.sheikh) body.tawhed_sheikh = [await term('tawhed_sheikh', r.sheikh.replace(/^(الشيخ|الدكتور|د\/|د\.)\s*/, ''), { meta: { tawhed_title: /^(الدكتور|د\/|د\.)/.test(r.sheikh) ? 'dr' : 'sheikh' } })];
					if (r.cat && CAT) body[CAT] = [await term(CAT, r.cat)];
					const res = await api({ path: `/wp/v2/${ART.type}?_fields=id,link`, method: 'POST', data: body });
					r.done = true; r.checked = false; r.link = res.link; ok++; if (existing) existing.add(norm(r.title));
				} catch (e) { r.saveError = e.message || 'تعذّر الإنشاء'; }
				await sleep(200);
			}
			const failed = list.filter(r => r.saveError);
			last = `أُنشئ ${ok} مقالًا من ${list.length}${status === 'draft' ? ' (مسودات)' : ''}.` + (failed.length ? ` تعذّر ${failed.length}، وسببه في عمود الملاحظات.` : '');
			paint();
		}
	}

	/* ================= «مقارنة القنوات»: YouTube and Telegram against the site ================= */
	// «قبل 3 أيام» → [days ago, uncertainty in days]: YouTube's list gives only this; the exact day is asked later, and
	// only for what the site does not have.
	const AGO_UNITS = [[/ثاني|ثوان|دقيق|دقائق|ساع/, 0], [/يوم|أيام|ايام/, 1], [/أسبوع|اسبوع|أسابيع|اسابيع/, 7], [/شهر|أشهر|اشهر|شهور/, 30], [/سنة|سنه|سنوات|سنين|سنتين|عام|أعوام/, 365]];
	function agoDays(s) {
		s = String(s || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
		const unit = AGO_UNITS.find(([re]) => re.test(s));
		if (!unit) return null;
		const num = (s.match(/\d+/) || [])[0];
		const n = num ? +num : /(يومين|أسبوعين|اسبوعين|شهرين|سنتين|عامين)/.test(s) ? 2 : 1;
		return [n * unit[1], Math.max(2, unit[1])];
	}
	const dayStr = d => d.toISOString().slice(0, 10);
	const shiftDays = (ymd, n) => { const d = new Date(ymd + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return dayStr(d); };
	const showDate = ymd => { const m = /^(\d{4})-(\d\d)-(\d\d)/.exec(ymd || ''); return m ? (+m[3]) + '/‏' + (+m[2]) + '/‏' + m[1] : ''; };
	const ytIdIn = s => [...String(s || '').matchAll(/(?:youtube\.com\/(?:watch\?(?:[^"\s]*&)?v=|shorts\/|live\/|embed\/)|youtu\.be\/)([\w-]{11})/g)].map(m => m[1]);
	const baseName = s => norm(decodeURIComponent(String(s || '').split(/[\\/]/).pop()).replace(/\.[a-z0-9]{2,5}$/i, '').replace(/[_-]+/g, ' '));

	// A Telegram export (Telegram Desktop → ⋮ → تصدير سجل الدردشة → JSON) read here: its messages in the tool's shape.
	function telegramExport(json, channel) {
		const msgs = (json && json.messages) || [];
		const plain = t => Array.isArray(t) ? t.map(p => typeof p === 'string' ? p : (p.text || '')).join('') : String(t || '');
		const hrefs = t => Array.isArray(t) ? t.filter(p => p && typeof p === 'object').map(p => p.href || (p.type === 'link' ? p.text : '')).filter(Boolean) : [];
		return msgs.filter(m => m.type === 'message').map(m => {
			const text = plain(m.text), files = [m.file_name, m.title].filter(Boolean);
			const kind = /video/.test(m.media_type || m.mime_type || '') ? 'video' : /audio|voice/.test(m.media_type || m.mime_type || '') ? 'audio' : m.file || m.file_name ? 'file' : m.photo ? 'photo' : 'text';
			const yt = [...new Set(ytIdIn(text + ' ' + hrefs(m.text).join(' ')))];
			return { id: m.id, link: channel ? `https://t.me/${channel}/${m.id}` : '', date: String(m.date || '').slice(0, 10), text: text.slice(0, 600), files, yt, kind: kind === 'text' && yt.length ? 'video' : kind };
		});
	}

	async function channels() {
		const today = dayStr(new Date()), monthAgo = shiftDays(today, -30);
		const handleOf = u => String(u || '').replace(/^.*youtube\.com\//i, '').replace(/^@?/, '@').split('/')[0];
		const tgOf = u => String(u || '').replace(/^.*t\.me\/(s\/)?/i, '').split(/[/?]/)[0];
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-brand-youtube"></i> مقارنة القنوات بالموقع</h1></div>
			<p class="hint">ما نُشر في قناة يوتيوب وقناة تليجرام في مدة تختارها، ولم يُنشر في الموقع، مع روابطه. تُقرأ القناتان عبر الموقع، وتتم المقارنة في هذا المتصفح.</p>
			<div class="tve-card"><div class="tve-body">
				<div class="tve-row tvc-dates"><label class="f">من تاريخ<input type="date" id="cFrom" value="${monthAgo}" max="${today}"></label><label class="f">إلى تاريخ<input type="date" id="cTo" value="${today}" max="${today}"></label></div>
				<div class="tvc-src">
					<label class="tve-toggle"><input type="checkbox" id="cYt" checked> <i class="ti ti-brand-youtube"></i> يوتيوب</label>
					<input id="cYtName" dir="ltr" value="${esc(handleOf(D.channels && D.channels.youtube) || '@altawhedneteg')}" placeholder="@channel" aria-label="قناة يوتيوب">
				</div>
				<div class="tvc-src">
					<label class="tve-toggle"><input type="checkbox" id="cTg" checked> <i class="ti ti-brand-telegram"></i> تليجرام</label>
					<input id="cTgName" dir="ltr" value="${esc(tgOf(D.channels && D.channels.telegram) || 'altawhedneteg')}" placeholder="channel" aria-label="قناة تليجرام">
					<label class="tve-btn"><i class="ti ti-file-upload"></i>ملف تصدير تليجرام (اختياري)<input type="file" id="cTgFile" accept=".json,application/json" hidden></label>
					<span class="hint" id="cTgFileName"></span>
				</div>
				<details class="tvc-help"><summary>تليجرام لا تظهر منشوراته؟</summary><p class="hint">إن كان في القناة «تقييد حفظ المحتوى» فلا تُقرأ صفحتها العامة. صدّر سجلها مرة: افتح القناة في <b>Telegram Desktop</b> ← القائمة ⋮ ← «تصدير سجل الدردشة» ← اختر الصيغة <b>JSON</b> وأزل علامات الصور والملفات (يكفي النص) ← ثم اختر هنا ملف <b dir="ltr">result.json</b>.</p></details>
				<div class="tve-row"><button class="tve-btn pri" id="cGo"><i class="ti ti-arrows-diff"></i>قارن</button><button class="tve-btn" id="cStop" hidden><i class="ti ti-player-stop"></i>إيقاف</button></div>
				<div class="tvi-prog"><div class="bar"><span id="cBar"></span></div><p class="hint" id="cMsg"></p></div>
			</div></div>
			<div id="cOut"></div><div id="itFiles"></div><div id="itReview"></div>`;
		let tgJson = null, stop = false, rows = [], show = { miss: true, maybe: true, have: false, text: false };
		$('#cTgFile').onchange = async e => {
			const f = e.target.files[0]; if (!f) return;
			try { tgJson = JSON.parse(await f.text()); $('#cTgFileName').textContent = `${f.name}: ${(tgJson.messages || []).length} رسالة`; }
			catch (_) { tgJson = null; $('#cTgFileName').textContent = 'الملف ليس تصدير تليجرام بصيغة JSON.'; }
		};
		const msg = t => { $('#cMsg').textContent = t; };
		const bar = p => { $('#cBar').style.width = Math.round(p * 100) + '%'; };

		// What the site has: YouTube ids, file names, titles.
		async function siteIndex() {
			const r = await api({ path: '/tawhed/v1/channels/site-index' });
			const yt = new Map(), files = new Map(), titles = [];
			for (const [type, title, id, file, link, pid, copy] of r.items) {
				const it = { type, title, link, id: pid, yt: id, copy };
				if (id) yt.set(id, it);
				if (file) files.set(baseName(file), it);
				if (title) titles.push([norm(title), it]);
			}
			return { yt, files, titles, count: r.items.length };
		}
		// A title that may be on the site: the same, or one inside the other (long enough not to match by chance).
		function titleMatch(text, idx) {
			const n = norm(String(text || '').split('\n').find(l => l.trim()) || '').slice(0, 160);
			// A short title («عقد الشيطان»), written on the channel with the sheikh after it: one part of the line is the whole title.
			const parts = String(text || '').split('\n').filter(l => l.trim()).slice(0, 1).flatMap(l => l.split(/\s[-–—|:]+\s|[|(){}\[\]]/)).map(plain).filter(p => p.length >= 5 && p.includes(' '));
			const hit = (n.length >= 5 && idx.titles.find(([t]) => t === n)) || (n.length >= 8 && idx.titles.find(([t]) => t.length >= 12 && (n.includes(t) || t.includes(n)))) || idx.titles.find(([t]) => t.length < 12 && parts.includes(plain(t)));
			return hit ? hit[1] : null;
		}

		async function youtube(idx, from, to) {
			const out = [];
			let token = '', channel = '', page = 0, seen = 0, older = false;
			do {
				if (stop) break;
				const r = await api({ path: '/tawhed/v1/channels/youtube', method: 'POST', data: token ? { token } : { handle: $('#cYtName').value } });
				channel = r.channel; token = r.token; page++; seen += r.items.length;
				msg(`يوتيوب: قُرئ ${seen} فيديو…`);
				for (const v of r.items) {
					const ago = agoDays(v.ago);
					const approx = ago ? shiftDays(today, -ago[0]) : '';
					if (ago && shiftDays(approx, ago[1]) < from) { older = true; continue; } // surely before the period
					if (ago && shiftDays(approx, -ago[1]) > to) continue; // surely after it
					out.push({ src: 'yt', id: v.id, title: v.t, dur: v.dur, approx, link: 'https://www.youtube.com/watch?v=' + v.id });
				}
			} while (token && !older && page < 60);
			// On the site by its YouTube id; the others get their exact day (10 per request) and a title check.
			const ask = [];
			for (const v of out) { const s = idx.yt.get(v.id); if (s) { v.status = 'have'; v.site = s; } else ask.push(v); }
			for (let i = 0; i < ask.length && !stop; i += 10) {
				msg(`يوتيوب: تاريخ نشر ${Math.min(i + 10, ask.length)} من ${ask.length} فيديو ليس في الموقع…`); bar(i / Math.max(1, ask.length));
				const r = await api({ path: '/tawhed/v1/channels/youtube-dates', method: 'POST', data: { ids: ask.slice(i, i + 10).map(v => v.id) } });
				ask.slice(i, i + 10).forEach(v => { v.date = r.dates[v.id] || ''; });
			}
			const list = out.filter(v => (v.date || v.approx) >= from && (v.date || v.approx) <= to);
			list.forEach(v => { v.date = v.date || v.approx; if (!v.status) { const m = titleMatch(v.title, idx); v.status = m ? 'maybe' : 'miss'; v.site = m; } });
			return { list, channel };
		}

		async function telegram(idx, from, to) {
			const name = tgOf($('#cTgName').value);
			let items = [];
			if (tgJson) items = telegramExport(tgJson, name);
			else {
				let before = 0, page = 0, closed = false;
				do {
					if (stop) break;
					const r = await api({ path: '/tawhed/v1/channels/telegram', method: 'POST', data: { channel: name, before } });
					if (r.closed) { closed = true; break; }
					items = items.concat(r.items); before = r.before; page++;
					msg(`تليجرام: قُرئ ${items.length} منشورًا…`);
					if (r.items.length && r.items.every(x => x.date && x.date < from)) break;
				} while (before && page < 150);
				if (closed) return { list: [], closed: true };
			}
			const list = items.filter(x => x.date >= from && x.date <= to).map(x => {
				const first = (x.text.split('\n').find(l => l.trim()) || x.files[0] || '').trim();
				const v = { src: 'tg', id: x.id, title: first || (x.kind === 'photo' ? 'صورة' : 'منشور'), text: x.text, date: x.date, link: x.link, kind: x.kind, yt: x.yt, files: x.files };
				const byYt = x.yt.map(id => idx.yt.get(id)).find(Boolean), byFile = x.files.map(f => idx.files.get(baseName(f))).find(Boolean);
				if (byYt || byFile) { v.status = 'have'; v.site = byYt || byFile; }
				else { const m = titleMatch(x.files[0] || x.text, idx); v.status = m ? 'maybe' : 'miss'; v.site = m; }
				// Text-only posts (announcements, greetings) are not content: kept apart unless asked for.
				v.textOnly = x.kind === 'text' && !x.yt.length;
				return v;
			});
			return { list };
		}

		// The YouTube videos that can be added, among those the filters show.
		const pickable = () => rows.filter(r => r.src === 'yt' && r.status !== 'have' && show[r.status]);
		// What can be ticked: a YouTube video not on the site, a Telegram file not on the site, and a YouTube video on the site that has no copy yet.
		const canCopy = r => r.src === 'yt' && r.status === 'have' && r.site && r.site.type === 'tawhed_video' && r.site.yt === r.id && !r.site.copy;
		const canAdd = r => r.status === 'have' ? canCopy(r) : r.src === 'yt' || (['audio', 'video', 'file'].includes(r.kind) && !r.textOnly);
		function paint(notes) {
			const vis = rows.filter(r => show[r.status] && (show.text || !r.textOnly));
			const count = (src, st) => rows.filter(r => r.src === src && (!st || r.status === st) && !r.textOnly).length;
			const KIND = { video: 'فيديو', audio: 'صوت', file: 'ملف', photo: 'صورة', text: 'نص' };
			const ST = { miss: ['bad', 'ليس في الموقع'], maybe: ['warn', 'ربما في الموقع'], have: ['done', 'في الموقع'] };
			$('#cOut').innerHTML = `<div class="tve-card"><h2><i class="ti ti-list-check"></i>النتيجة</h2><div class="tve-body">
				${notes.map(n => `<div class="tve-notice ${n[0]}"><i class="ti ti-${n[0] === 'bad' ? 'alert-circle' : 'info-circle'}"></i>${n[1]}</div>`).join('')}
				<div class="tvc-sum">${['yt', 'tg'].filter(s => rows.some(r => r.src === s)).map(s => `<div><b><i class="ti ti-brand-${s === 'yt' ? 'youtube' : 'telegram'}"></i>${s === 'yt' ? 'يوتيوب' : 'تليجرام'}</b><span>${count(s)} في المدة</span><span class="bad">${count(s, 'miss')} ليس في الموقع</span><span class="warn">${count(s, 'maybe')} ربما</span><span class="done">${count(s, 'have')} في الموقع</span></div>`).join('')}</div>
				<div class="tve-row tvc-filters">${[['miss', 'ليس في الموقع'], ['maybe', 'ربما في الموقع'], ['have', 'في الموقع'], ['text', 'المنشورات النصية']].map(([k, l]) => `<label class="tve-toggle"><input type="checkbox" data-show="${k}"${show[k] ? ' checked' : ''}> ${l}</label>`).join('')}
					${rows.some(canAdd) ? `<button class="tve-btn pri" id="cAdd"><i class="ti ti-playlist-add"></i>إضافة المحدد (<span id="cAddN">${rows.filter(r => r.add).length}</span>)</button><button class="tve-btn" id="cAddAll"><i class="ti ti-${pickable().every(r => r.add) ? 'square-off' : 'checks'}"></i>${pickable().every(r => r.add) ? 'إلغاء تحديد الكل' : 'تحديد الكل'}</button>` : ''}<button class="tve-btn" id="cCopy"><i class="ti ti-copy"></i>نسخ روابط ما ليس في الموقع</button><button class="tve-btn" id="cCsv"><i class="ti ti-download"></i>تنزيل الجدول (CSV)</button></div>
				<div class="tvi-tablewrap"><table class="tvi-table tvc-table"><thead><tr><th></th><th>المصدر</th><th>التاريخ</th><th>العنوان</th><th>النوع</th><th>الحالة</th></tr></thead><tbody>
				${vis.length ? vis.map(r => `<tr><td>${canAdd(r) ? `<input type="checkbox" data-add="${rows.indexOf(r)}"${r.add ? ' checked' : ''} aria-label="${r.status === 'have' ? 'إضافة نسخة على المساحة' : 'إضافته إلى الموقع'}"${r.status === 'have' ? ' title="موجود في الموقع: تُضاف له نسخة على المساحة"' : ''}>` : ''}</td><td><i class="ti ti-brand-${r.src === 'yt' ? 'youtube' : 'telegram'}"></i></td><td class="d">${showDate(r.date)}</td>
					<td class="t"><a href="${esc(r.link)}" target="_blank" rel="noopener">${esc(r.title.slice(0, 140))}</a>${r.files && r.files[0] && r.files[0] !== r.title ? `<small dir="auto">${esc(r.files[0])}</small>` : ''}</td>
					<td>${r.src === 'yt' ? 'فيديو' + (r.dur ? ` <small dir="ltr">${esc(r.dur)}</small>` : '') : KIND[r.kind] || ''}</td>
					<td><span class="tvi-iss ${ST[r.status][0]}">${ST[r.status][1]}</span>${r.site ? `<a class="tvc-site" href="${esc(r.site.link)}" target="_blank" rel="noopener">${esc(r.site.title.slice(0, 60))}</a>` : ''}</td></tr>`).join('') : '<tr><td colspan="6" class="tvi-empty">لا شيء بهذه الاختيارات.</td></tr>'}
				</tbody></table></div></div></div>`;
			$('#cOut').querySelectorAll('[data-show]').forEach(c => { c.onchange = () => { show[c.dataset.show] = c.checked; paint(notes); }; });
			$('#cOut').querySelectorAll('[data-add]').forEach(c => { c.onchange = () => { rows[+c.dataset.add].add = c.checked; $('#cAddN').textContent = rows.filter(r => r.add).length; }; });
			if ($('#cAdd')) $('#cAdd').onclick = () => addVideos(rows.filter(r => r.add));
			// All or none of the YouTube videos shown (owner's request, 11 Dec 2026: every one came ticked, with no way to start from none).
			if ($('#cAddAll')) $('#cAddAll').onclick = () => { const list = pickable(), on = !list.every(r => r.add); list.forEach(r => { r.add = on; }); paint(notes); };
			$('#cCopy').onclick = async () => {
				const links = rows.filter(r => r.status === 'miss' && !r.textOnly).map(r => r.link).join('\n');
				try { await navigator.clipboard.writeText(links); $('#cCopy').innerHTML = '<i class="ti ti-check"></i>نُسخت ' + links.split('\n').filter(Boolean).length + ' روابط'; } catch (_) { A.ask({ title: 'انسخ الروابط', icon: 'ti-copy', ok: 'تم', input: { label: 'المتصفح منع النسخ التلقائي، فانسخها من هنا', value: links.split('\n').join(' '), dir: 'ltr' } }); }
			};
			$('#cCsv').onclick = () => {
				const q = s => '"' + String(s || '').replace(/"/g, '""') + '"';
				const csv = '﻿' + 'المصدر,التاريخ,العنوان,الرابط,الحالة,في الموقع\r\n' + rows.filter(r => !r.textOnly || show.text).map(r => [r.src === 'yt' ? 'يوتيوب' : 'تليجرام', r.date, r.title, r.link, ST[r.status][1], r.site ? r.site.link : ''].map(q).join(',')).join('\r\n');
				const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = `channels-${$('#cFrom').value}-${$('#cTo').value}.csv`; a.click();
			};
		}

		// The ticked YouTube videos → the review table, every detail filled in from YouTube: the title cleaned of the
		// sheikh's name, the sheikh, the date it was published, its length and its largest picture. Nothing is created
		// before «إنشاء المواد المحددة» (owner's request, 11 Dec 2026).
		const bestThumb = id => new Promise(res => { const i = new Image(); i.onload = () => res(i.naturalWidth > 120 ? i.src : `https://i.ytimg.com/vi/${id}/hqdefault.jpg`); i.onerror = () => res(`https://i.ytimg.com/vi/${id}/hqdefault.jpg`); i.src = `https://i.ytimg.com/vi/${id}/maxresdefault.jpg`; });
		async function addVideos(list) {
			if (!list.length || creating) return; // files being moved now: that run ends first
			const sec = SEC.video ? 'video' : '';
			$('#cAdd').disabled = true;
			const out = [];
			for (let [k, v] of list.entries()) {
				if (v.status === 'have') { out.push({ title: v.site.title, srcTitle: v.title, url: v.link, section: 'video', order: '', attachTo: { id: v.site.id, type: v.site.type }, show: 'backup', checked: true }); continue; }
				if (v.src === 'tg' && !(v.yt || []).length) { out.push({ title: noExt(v.title), srcTitle: v.title, names: v.files, url: '', section: { audio: 'audio', video: 'video' }[v.kind] && SEC[v.kind] ? v.kind : '', sheikh: '', series: '', order: '', cat: '', date: v.date || '', desc: '', show: 'backup', checked: true }); continue; }
				if (v.src === 'tg') v = Object.assign({}, v, { id: v.yt[0], link: 'https://www.youtube.com/watch?v=' + v.yt[0] }); // a post with a YouTube link: that video
				msg(`تجهيز ${k + 1} من ${list.length}: ${v.title}`); bar((k + 1) / list.length);
				let title = v.title, sheikh = '';
				try {
					const r = await api({ path: '/tawhed/v1/inspect', method: 'POST', data: { url: v.link, raw_title: v.title } });
					if (r.title) title = r.title;
					const s = r.sheikh_id && D.sheikhs.find(x => x.id === +r.sheikh_id);
					if (s) sheikh = (s.dr ? 'د/ ' : '') + s.name;
				} catch (_) {}
				out.push({ title, srcTitle: v.title, names: v.files || [], show: 'backup', url: v.link, section: sec, sheikh, series: '', order: '', cat: '', date: v.date || '', desc: '', dur: v.dur || '', thumb: await bestThumb(v.id), checked: true });
			}
			try { const ex = new Set((await api({ path: '/tawhed/v1/import/existing', method: 'POST', data: { urls: out.filter(r => r.url).map(r => r.url) } })).existing); out.forEach(r => { if (!r.attachTo && r.url && ex.has(r.url)) { r.existing = true; r.checked = false; } }); } catch (_) {}
			msg(`جُهّز ${out.length}: راجعها في الجدول تحت، ثم «إنشاء المواد المحددة».`);
			$('#cAdd').disabled = false;
			reviewGrid(out, 'المواد المختارة', filesCard($('#itFiles')));
			$('#itFiles').scrollIntoView({ behavior: 'smooth', block: 'start' });
		}

		$('#cStop').onclick = () => { stop = true; msg('جارٍ الإيقاف…'); };
		$('#cGo').onclick = async () => {
			const from = $('#cFrom').value, to = $('#cTo').value || today;
			if (!from || from > to) { msg('اختر تاريخ بداية قبل تاريخ النهاية.'); return; }
			stop = false; rows = []; const notes = [];
			$('#cGo').hidden = true; $('#cStop').hidden = false; bar(0); $('#cOut').innerHTML = '';
			try {
				msg('قراءة ما في الموقع…');
				const idx = await siteIndex();
				if ($('#cYt').checked) {
					try { rows = rows.concat((await youtube(idx, from, to)).list); }
					catch (e) { notes.push(['bad', 'يوتيوب: ' + esc(e.message || 'تعذّرت القراءة')]); }
				}
				if ($('#cTg').checked) {
					try { const t = await telegram(idx, from, to); rows = rows.concat(t.list); if (t.closed) notes.push(['bad', 'تليجرام: صفحة القناة العامة غير متاحة (غالبًا «تقييد حفظ المحتوى» مفعّل). اختر ملف تصدير القناة، والطريقة تحت «تليجرام لا تظهر منشوراته؟».']); }
					catch (e) { notes.push(['bad', 'تليجرام: ' + esc(e.message || 'تعذّرت القراءة')]); }
				}
				rows.forEach(r => { r.add = r.src === 'yt' && r.status === 'miss'; });
				rows.sort((a, b) => (b.date || '').localeCompare(a.date || ''));
				msg(stop ? 'أُوقفت المقارنة؛ هذه نتيجة ما قُرئ.' : `انتهت المقارنة (الموقع: ${idx.count} مادة).`); bar(1);
				paint(notes);
			} catch (e) { msg('تعذّرت المقارنة: ' + (e.message || '')); }
			$('#cGo').hidden = false; $('#cStop').hidden = true;
		};
	}

	/* The automatic setup (inc/admin/autosetup.php): this page runs its step, then opens the next one. */
	function autoHere(step) { return !!(window.TAWHED_AUTO && TAWHED_AUTO.run && TAWHED_AUTO.step === step); }
	function autoMsg(t) { const el = document.getElementById('tawhedAutoMsg'); if (el) el.textContent = t; }
	async function autoNext() {
		try { await api({ path: '/tawhed/v1/autosetup', method: 'POST', data: { step: TAWHED_AUTO.next } }); }
		catch (e) { autoMsg('تعذّر الانتقال إلى الخطوة التالية: ' + (e.message || '') + '. يُعاد عند فتح لوحة التحكم.'); return; }
		autoMsg('اكتملت هذه الخطوة. الانتقال…');
		setTimeout(() => { location.href = TAWHED_AUTO.url; }, 1500);
	}

	/* ---------- «إصلاح المقالات المستوردة» (owner's request, 11 Dec 2026) ----------
	   Articles brought from Word before the importer read titles and writers well: each one is read here and what would be
	   mended is shown, nothing is saved until «تطبيق»:
	     - the title: the text's first line when the title is the file's name (it is the opening of the text, or ends with
	       digits / underscores), and that first line leaves the text; a first line repeating the title leaves the text too;
	     - the writer's lines at the end («كتبه» then the name, or «بقلم: الاسم» on one line) leave the text; the name gives
	       the writer when the article has none;
	     - the picture: an article without one gets the picture its writer's other articles use most (it can be changed,
	       for one article or for all of the writer's). */
	async function fixArticles() {
		const ART = D.sections.article;
		if (!ART) { root.innerHTML = '<p class="tve-loading">لا يوجد قسم للمقالات.</p>'; return; }
		const TYPE = ART.type, { pickMedia, sheikhHTML } = A;
		const norm = s => String(s || '').replace(/[ً-ْٰـ]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
		const nameWords = s => norm(s).split(' ').filter(w => w && !/^(الشيخ|الدكتور|د|فضيله|العلامه|الاستاذ|ا|بن|ابن|رحمه|الله|حفظه|تعالي)$/.test(w));
		// A name written in an article («أحمد بن سليمان») → the site's writer («أحمد سليمان أيوب»): all its words, in order.
		const findWriter = raw => {
			const w = nameWords(raw);
			if (w.length < 2) return null;
			const hits = D.sheikhs.filter(s => { const sw = nameWords(s.name); let i = 0; for (const x of sw) if (x === w[i]) i++; return i === w.length; });
			return hits.length === 1 ? hits[0] : null;
		};
		const PRE = /^(كتبه|كتب|بقلم|إعداد|اعداد|الكاتب|تأليف|تاليف)\s*[:：\-–]?\s*/;
		const arts = n => (n === 1 ? 'مقال واحد' : n === 2 ? 'مقالان' : n % 100 >= 3 && n % 100 <= 10 ? n + ' مقالات' : n + ' مقالًا');
		const text = el => (el.textContent || '').replace(/\s+/g, ' ').trim();

		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-wand"></i> إصلاح المقالات المستوردة</h1></div>
			<p class="hint">تُقرأ المقالات هنا ويُعرض ما يُصلَح في كل منها، ولا يُحفظ شيء حتى تضغط «تطبيق». العنوان يُكتب بيدك إن شئت، والصورة تُغيَّر لمقال واحد أو لكل مقالات الكاتب.</p>
			<div class="tve-card"><div class="tve-body"><div class="tve-row">
				<label class="f" style="flex:1">المقالات المضافة منذ<input type="date" id="faFrom"></label>
				<label class="f" style="flex:1">أو آخر<select id="faLast"><option value="50">50 مقالًا</option><option value="100">100 مقال</option><option value="300">300 مقال</option><option value="0">كل المقالات</option></select></label>
				<button class="tve-btn pri" id="faScan" style="align-self:end"><i class="ti ti-search"></i>فحص</button></div>
				<p class="hint" id="faMsg"></p></div></div>
			<div id="faOut"></div>`;
		const stl = document.createElement('style');
		stl.textContent = `
.fa-w{margin:14px 0;border:1px solid var(--line,#E7E0D0);border-radius:14px;overflow:hidden;background:#fff}
.fa-wh{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 14px;background:#F3F8F5;border-bottom:1px solid var(--line,#E7E0D0)}
.fa-wh b{font-size:15px}.fa-wh .sp{flex:1}
.fa-r{display:grid;grid-template-columns:28px 64px minmax(0,1fr);gap:12px;align-items:start;padding:12px 14px;border-top:1px solid #F0EADF}
.fa-r:first-of-type{border-top:0}
.fa-r.off{opacity:.55}
.fa-r input[type=checkbox]{width:18px;height:18px;margin-top:6px;accent-color:#1F6B45}
.fa-pic{width:64px;height:64px;border-radius:10px;background:#F1ECDF center/cover no-repeat;display:flex;align-items:center;justify-content:center;color:#9a8f7a;font-size:22px;position:relative}
.fa-pic button{all:unset;cursor:pointer;position:absolute;bottom:-8px;left:50%;transform:translateX(-50%);font:600 11px Cairo,sans-serif;background:#fff;border:1px solid var(--line,#E7E0D0);border-radius:999px;padding:1px 8px;color:#1F6B45;white-space:nowrap}
.fa-t{width:100%;font:700 15px Cairo,sans-serif;border:1px solid var(--line,#E7E0D0);border-radius:10px;padding:6px 10px}
.fa-old{font-size:12px;color:#8a8478;margin-top:3px}.fa-old s{color:#b0453a}
.fa-ch{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.fa-ch span{font-size:12px;padding:2px 9px;border-radius:999px;background:#EAF3EE;color:#1F6B45}
.fa-ch span.w{background:#FBF1E1;color:#8A5A10}
.fa-bar{position:sticky;bottom:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 14px;margin-top:12px;border-radius:14px;background:linear-gradient(180deg,#174A31,#0D2E1E);color:#E6F2EA;box-shadow:0 14px 34px rgba(6,30,18,.35)}
.fa-bar .sp{flex:1}
.fa-bar .tvl-go{all:unset;box-sizing:border-box;cursor:pointer;height:38px;padding:0 18px;border-radius:12px;display:inline-flex;align-items:center;gap:6px;font:700 14px Cairo,sans-serif;background:#3FA36E;color:#fff}
.fa-bar .tvl-go:hover:not([disabled]){background:#4DB87F}.fa-bar .tvl-go[disabled]{opacity:.45;cursor:default}`;
		document.head.appendChild(stl);
		const msg = t => { $('#faMsg').textContent = t; };
		let rows = [];
		const pics = {}; // media id → url
		const picUrl = async id => {
			if (!id) return '';
			if (pics[id] !== undefined) return pics[id];
			try { const m = await api({ path: `/wp/v2/media/${id}?_fields=source_url,media_details` }); pics[id] = (m.media_details && m.media_details.sizes && (m.media_details.sizes.thumbnail || m.media_details.sizes.medium || {}).source_url) || m.source_url || ''; }
			catch (_) { pics[id] = ''; }
			return pics[id];
		};
		// The picture a writer's articles use most (their own pictures, not counting these without one).
		const writerPic = {};
		const commonPic = async sk => {
			if (!sk) return 0;
			if (writerPic[sk] !== undefined) return writerPic[sk];
			const n = {};
			for (let page = 1; page <= 5; page++) {
				const list = await api({ path: `/wp/v2/${TYPE}?tawhed_sheikh=${sk}&per_page=100&page=${page}&status=publish,draft&context=edit&_fields=featured_media` }).catch(() => []);
				list.forEach(p => { if (p.featured_media) n[p.featured_media] = (n[p.featured_media] || 0) + 1; });
				if (list.length < 100) break;
			}
			const best = Object.entries(n).sort((a, b) => b[1] - a[1])[0];
			writerPic[sk] = best ? +best[0] : 0;
			return writerPic[sk];
		};

		function plan(p) {
			// An inert document: nothing in the text (an image's onerror…) runs while it is read.
			const box = new DOMParser().parseFromString('<!DOCTYPE html><body><div></div>', 'text/html').body.firstChild;
			box.innerHTML = (p.content && p.content.raw) || '';
			const blocks = [...box.children].filter(el => text(el) || el.querySelector('img'));
			const oldTitle = (p.title && (p.title.raw || '')).trim();
			const out = { id: p.id, oldTitle, title: oldTitle, notes: [], sk: (p.tawhed_sheikh || [])[0] || 0, skFound: '', img: p.featured_media || 0, imgNew: false, link: p.link };
			let drop = new Set();
			// The title: the centred lines at the top, joined («المفاوز» / «بين أجيال المساجد وأجيال الهواتف»; owner's
			// articles, 11 Dec 2026), else the first short line. It replaces the title the file's name gave, whatever it was.
			const OPEN = /^(الحمد ?لله|بسم الله|إن الحمد|أما بعد)/;
			const isLine = t => !!t && t.length <= 150 && t.split(' ').length <= 16 && !/[.،:]$/.test(t) && !OPEN.test(t) && !PRE.test(t);
			const centred = el => /center/.test(el.getAttribute('style') || '') || /center/.test(el.getAttribute('align') || '');
			const used = [];
			if (blocks[0] && centred(blocks[0])) for (const b of blocks.slice(0, 3)) { if (!centred(b) || !isLine(text(b)) || b.querySelector('img')) break; used.push(b); }
			if (!used.length && blocks[0] && !blocks[0].querySelector('img') && isLine(text(blocks[0]))) used.push(blocks[0]);
			if (used.length) {
				const t0 = used.map(b => text(b).replace(/^[\s–—-]+|[\s–—-]+$/g, '')).filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
				used.forEach(b => drop.add(b));
				if (norm(t0) === norm(oldTitle)) out.notes.push(['حذف العنوان المكرر من أول النص']);
				else { out.title = t0; out.notes.push([used.length > 1 ? 'العنوان من أول ' + (used.length === 2 ? 'سطرين' : '3 أسطر') : 'العنوان من أول سطر']); }
			}
			// The writer's lines at the end.
			const tail = blocks.slice(-3);
			for (let i = 0; i < tail.length; i++) {
				const t = text(tail[i]);
				if (!PRE.test(t) || t.split(' ').length > 8) continue;
				let name = t.replace(PRE, '').trim(), used = [tail[i]];
				if (!name && tail[i + 1] && text(tail[i + 1]).split(' ').length <= 7) { name = text(tail[i + 1]); used.push(tail[i + 1]); }
				if (!name) continue;
				used.forEach(b => drop.add(b));
				out.notes.push(['حذف سطري الكاتب: «' + used.map(text).join(' / ') + '»']);
				const w = findWriter(name);
				if (w && !out.sk) { out.sk = w.id; out.skFound = w.name; out.notes.push(['الكاتب: ' + w.name]); }
				else if (!w && !out.sk) out.notes.push(['لم يُعرف الكاتب «' + name + '»: اختره بيدك', 'w']);
				break;
			}
			drop.forEach(b => b.remove());
			out.content = drop.size ? box.innerHTML : null;
			return out;
		}

		$('#faScan').onclick = async () => {
			const btn = $('#faScan'); btn.disabled = true; $('#faOut').innerHTML = ''; rows = [];
			try {
				const from = $('#faFrom').value, last = +$('#faLast').value;
				const all = [];
				for (let page = 1; page <= 30; page++) {
					msg('قراءة المقالات… ' + all.length);
					const q = new URLSearchParams({ context: 'edit', per_page: 100, page, orderby: 'date', order: 'desc', status: 'publish,draft,pending', _fields: 'id,title,content,tawhed_sheikh,featured_media,date,link' });
					if (from) q.set('after', from + 'T00:00:00');
					const list = await api({ path: `/wp/v2/${TYPE}?` + q }).catch(e => { if (e.code === 'rest_post_invalid_page_number') return []; throw e; });
					all.push(...list);
					if (list.length < 100 || (!from && last && all.length >= last)) break;
				}
				const list = from || !last ? all : all.slice(0, last);
				msg('فحص ' + arts(list.length) + '…');
				for (const p of list) {
					const r = plan(p);
					if (!r.img && r.sk) { const c = await commonPic(r.sk); if (c) { r.img = c; r.imgNew = true; r.notes.push(['صورة الكاتب']); } }
					if (!r.img) r.notes.push(['بلا صورة: لا صورة لمقالات كاتبه', 'w']);
					r.on = r.title !== r.oldTitle || r.content !== null || r.imgNew || (!!r.skFound);
					rows.push(r);
				}
				await Promise.all([...new Set(rows.map(r => r.img).filter(Boolean))].map(picUrl));
				paint();
				const n = rows.filter(r => r.on).length;
				msg(n ? `في ${n} من ${rows.length} ما يُصلَح. راجعها ثم اضغط «تطبيق».` : `لا شيء يُصلَح في ${arts(rows.length)}.`);
			} catch (e) { msg('تعذّر الفحص: ' + (e.message || '')); }
			btn.disabled = false;
		};

		function paint() {
			const groups = {};
			rows.forEach(r => { (groups[r.sk || 0] = groups[r.sk || 0] || []).push(r); });
			const skName = id => (D.sheikhs.find(s => s.id === +id) || {}).name || 'بلا كاتب';
			$('#faOut').innerHTML = Object.entries(groups).map(([sk, list]) => `<section class="fa-w" data-sk="${sk}">
				<div class="fa-wh"><b>${+sk ? sheikhHTML(D.sheikhs.find(s => s.id === +sk) || { name: skName(sk) }) : 'بلا كاتب'}</b><span class="hint">${arts(list.length)}</span><span class="sp"></span>
					${+sk ? `<button class="tve-btn" data-allpic="${sk}"><i class="ti ti-photo-edit"></i>صورة لكل مقالاته هنا</button>` : ''}</div>
				${list.map(r => `<div class="fa-r${r.on ? '' : ' off'}" data-id="${r.id}">
					<input type="checkbox" data-on="${r.id}"${r.on ? ' checked' : ''} aria-label="إصلاح هذا المقال">
					<div class="fa-pic" style="${r.img && pics[r.img] ? `background-image:url('${esc(String(pics[r.img]).replace(/['()\\\s"]/g, c => '%' + c.charCodeAt(0).toString(16).toUpperCase().padStart(2, '0')))}')` : ''}">${r.img && pics[r.img] ? '' : '<i class="ti ti-photo-off"></i>'}<button data-pic="${r.id}">تغيير</button></div>
					<div><input class="fa-t" data-title="${r.id}" value="${esc(r.title)}">
						${r.title !== r.oldTitle ? `<div class="fa-old">كان: <s>${esc(r.oldTitle)}</s></div>` : ''}
						<div class="fa-ch">${r.notes.map(([t, k]) => `<span class="${k || ''}">${esc(t)}</span>`).join('')}<a class="hint" href="${esc(r.link || '#')}" target="_blank">عرض</a></div></div>
				</div>`).join('')}
			</section>`).join('') + (rows.length ? `<div class="fa-bar"><b id="faN"></b><span class="sp"></span><button class="tvl-go" id="faApply"><i class="ti ti-checks"></i>تطبيق</button></div>` : '');
			count();
		}
		const count = () => { const n = rows.filter(r => r.on).length; if ($('#faN')) $('#faN').textContent = n ? `سيُصلَح ${arts(n)}` : 'لم يُحدَّد شيء'; if ($('#faApply')) $('#faApply').disabled = !n; };
		const setPic = async (r, a) => { r.img = a.id; r.imgNew = true; pics[a.id] = (a.sizes && (a.sizes.thumbnail || a.sizes.medium || {}).url) || a.url; r.on = true; };
		$('#faOut').addEventListener('change', e => {
			const c = e.target.closest('[data-on]'); if (c) { const r = rows.find(x => x.id === +c.dataset.on); r.on = c.checked; c.closest('.fa-r').classList.toggle('off', !c.checked); count(); return; }
			const t = e.target.closest('[data-title]'); if (t) { const r = rows.find(x => x.id === +t.dataset.title); r.title = t.value.trim() || r.oldTitle; r.on = true; }
		});
		$('#faOut').addEventListener('click', e => {
			const b = e.target.closest('[data-pic]');
			if (b) { const r = rows.find(x => x.id === +b.dataset.pic); pickMedia({ title: 'صورة المقال', library: { type: 'image' } }, async a => { await setPic(r, a); paint(); }); return; }
			const g = e.target.closest('[data-allpic]');
			if (g) { pickMedia({ title: 'صورة مقالات الكاتب', library: { type: 'image' } }, async a => { for (const r of rows.filter(x => String(x.sk) === g.dataset.allpic)) await setPic(r, a); paint(); }); return; }
			if (e.target.closest('#faApply')) apply();
		});
		async function apply() {
			const todo = rows.filter(r => r.on);
			if (!todo.length || !(await A.ask({ title: `إصلاح ${arts(todo.length)} كما في القائمة؟`, ok: 'إصلاح' }))) return;
			$('#faApply').disabled = true;
			let done = 0; const fails = [];
			for (const r of todo) {
				const data = {};
				if (r.title !== r.oldTitle) data.title = r.title.replace(/[<>]/g, '').trim();
				if (r.content !== null) data.content = r.content;
				if (r.imgNew && r.img) data.featured_media = r.img;
				if (r.skFound && r.sk) data.tawhed_sheikh = [r.sk];
				try { if (Object.keys(data).length) await api({ path: `/wp/v2/${TYPE}/${r.id}`, method: 'POST', data }); r.on = false; r.oldTitle = r.title; r.content = null; r.imgNew = false; r.skFound = ''; r.notes = [['أُصلِح']]; }
				catch (err) { fails.push(r.oldTitle + ': ' + (err.message || '')); }
				done++; $('#faN').textContent = `تم ${done} من ${todo.length}`;
			}
			paint();
			msg(fails.length ? `أُصلِح ${done - fails.length}، وتعذّر ${fails.length}: ${fails.join(' | ')}` : `أُصلِح ${arts(done)}.`);
		}
	}

	/* ---------- «أعداد المجلة من روابط» (owner's request, 11 Dec 2026) ----------
	   Links to the issues' PDF files, pasted one a line: each becomes an issue, its month and year read from the file's
	   name («ramadan1447.pdf» → «عدد رمضان 1447 هـ»), its page count and size read from the file. An issue already on the
	   site (the same month and year, or the same link) is left out. The covers come next, from «أغلفة مجلة التوحيد». */
	async function magLinks() {
		const MAG = SEC.magazine;
		if (!MAG) { root.innerHTML = '<p class="tve-loading">لا يوجد قسم للمجلة.</p>'; return; }
		const { issueFromFile, issueName, HMONTHS } = A;
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-news"></i> أعداد المجلة من روابط</h1></div>
			<p class="hint">ألصق روابط ملفات PDF للأعداد، كل رابط في سطر. يُعرف شهر كل عدد وسنته من اسم ملفه، ويُعرض ذلك للمراجعة قبل الإنشاء.</p>
			<div class="tve-card"><div class="tve-body">
				<textarea id="mlIn" rows="8" dir="ltr" style="width:100%;font:13px/1.7 monospace" placeholder="https://…/1447/ramadan1447.pdf"></textarea>
				<div class="tve-row" style="margin-top:10px"><button class="tve-btn pri" id="mlRead"><i class="ti ti-list-search"></i>قراءة الروابط</button><span class="hint" id="mlMsg"></span></div>
			</div></div><div id="mlOut"></div>`;
		let rows = [], have = null;
		async function existing() {
			if (have) return have;
			have = { months: new Set(), links: new Set() };
			await pager(`/wp/v2/${MAG.type}?status=publish,draft,pending&_fields=id,meta.tawhed_year,meta.tawhed_hmonth,meta.tawhed_media_url`, p => {
				const m = p.meta || {};
				if (m.tawhed_year && m.tawhed_hmonth) have.months.add(String(m.tawhed_year) + '-' + (+m.tawhed_hmonth));
				if (m.tawhed_media_url) have.links.add(m.tawhed_media_url.trim());
			});
			return have;
		}
		$('#mlRead').onclick = async () => {
			$('#mlRead').disabled = true; $('#mlMsg').textContent = 'جارٍ القراءة…';
			let ex;
			try { ex = await existing(); } catch (e) { have = null; $('#mlRead').disabled = false; $('#mlMsg').textContent = 'تعذّرت قراءة أعداد الموقع، فلم تُقارن الروابط: ' + (e.message || ''); return; }
			const links = [...new Set($('#mlIn').value.split(/\s+/).map(s => s.trim()).filter(s => /^https?:\/\/\S+\.pdf(\?\S*)?$/i.test(s)))];
			const seen = new Set();
			rows = links.map(url => {
				const r = issueFromFile(url) || { month: 0, year: '' };
				const key = r.year + '-' + r.month;
				const row = { url, month: r.month, year: r.year, title: issueName(r.month, r.year), checked: true, note: '' };
				if (!r.month || !r.year) { row.checked = false; row.note = 'لم يُعرف ' + (!r.month ? 'الشهر' : 'السنة') + ' من اسم الملف: اختره'; }
				else if (ex.links.has(url) || ex.months.has(key)) { row.checked = false; row.dup = true; row.note = 'موجود في الموقع'; }
				else if (seen.has(key)) { row.checked = false; row.dup = true; row.note = 'مكرر في القائمة'; }
				seen.add(key);
				return row;
			}).sort((a, b) => (+a.year - +b.year) || (a.month - b.month));
			$('#mlRead').disabled = false;
			$('#mlMsg').textContent = links.length ? '' : 'لم يُعثر على روابط PDF.';
			paint();
		};
		let making = false; // pressed twice, an issue was made twice
		const paintGo = () => { const b = $('#mlGo'); if (b) b.disabled = making || !rows.some(r => r.checked && !r.done); };
		const monthSel = (r, i) => `<select data-m="${i}"><option value="0">الشهر</option>${HMONTHS.map((n, k) => `<option value="${k + 1}"${r.month === k + 1 ? ' selected' : ''}>${esc(n)}</option>`).join('')}</select>`;
		function paint() {
			const n = rows.filter(r => r.checked && !r.done).length;
			$('#mlOut').innerHTML = rows.length ? `<div class="tve-card"><h2><i class="ti ti-list-check"></i>الأعداد (${rows.length})</h2><div class="tve-body">
				<div class="tvi-tablewrap"><table class="tvi-table"><thead><tr><th></th><th>الملف</th><th>الشهر</th><th>السنة</th><th>العنوان</th><th>ملاحظات</th></tr></thead><tbody>
				${rows.map((r, i) => `<tr class="${r.dup || r.done ? 'dup' : ''}"><td><input type="checkbox" data-c="${i}"${r.checked ? ' checked' : ''}${r.done ? ' disabled' : ''}></td>
					<td dir="ltr" style="font-size:12px;overflow-wrap:anywhere"><a href="${esc(r.url)}" target="_blank" rel="noopener">${esc(r.url.split('/').pop())}</a></td>
					<td>${monthSel(r, i)}</td><td><input data-y="${i}" value="${esc(r.year)}" style="width:70px" inputmode="numeric"></td>
					<td><b>${esc(r.title || '—')}</b></td><td>${r.done ? `<span class="tvi-iss done">أُنشئ</span><small class="hint">${esc(r.note || '')}</small>` : r.note ? `<span class="tvi-iss ${r.dup ? 'done' : 'warn'}">${esc(r.note)}</span>` : ''}${r.err ? `<span class="tvi-iss bad">${esc(r.err)}</span>` : ''}</td></tr>`).join('')}
				</tbody></table></div>
				<div class="tve-row" style="margin-top:12px"><label class="f tvi-mode">الحالة<select id="mlMode"><option value="publish">نشر مباشرة</option><option value="draft">حفظ مسودات</option></select></label>
					<button class="tve-btn pri" id="mlGo"${n && !making ? '' : ' disabled'}><i class="ti ti-file-import"></i>إنشاء الأعداد المحددة (${n})</button></div>
				<div class="tvi-prog"><div class="bar"><span id="mlBar"></span></div><p class="hint" id="mlLog"></p></div></div></div>` : '';
		}
		const fix = r => { r.title = issueName(r.month, r.year); if (r.title && !r.dup) { r.note = ''; } };
		$('#mlOut').addEventListener('change', e => {
			const el = e.target, i = +(el.dataset.c ?? el.dataset.m ?? el.dataset.y);
			if (Number.isNaN(i) || !rows[i]) return;
			const r = rows[i];
			if (el.dataset.c !== undefined) r.checked = el.checked;
			if (el.dataset.m !== undefined) { r.month = +el.value; fix(r); if (r.title && !r.dup) r.checked = true; }
			if (el.dataset.y !== undefined) { r.year = A.hijriYear(el.value); fix(r); if (r.title && !r.dup) r.checked = true; }
			paint();
		});
		$('#mlOut').addEventListener('click', async e => {
			if (making || !e.target.closest('#mlGo')) return;
			making = true;
			const list = rows.filter(r => r.checked && !r.done && r.title);
			const status = $('#mlMode').value;
			$('#mlGo').disabled = true;
			let k = 0, ok = 0, nocover = 0;
			const years = {};
			const coverOf = (y, m) => (years[y] || (years[y] = api({ path: '/tawhed/v1/importer/mag-covers?year=' + y }).then(x => x.covers || {}, () => ({})))).then(c => c[m] || c[String(m)] || '');
			for (const r of list) {
				k++; $('#mlBar').style.width = Math.round(k / list.length * 100) + '%'; $('#mlLog').textContent = `${k} من ${list.length}: ${r.title}`;
				const meta = { tawhed_media_url: r.url, tawhed_media_kind: 'pdf', tawhed_youtube_id: '', tawhed_hmonth: r.month, tawhed_year: String(r.year) };
				// Pages, size and cover in one go (owner's request, 11 Dec 2026: an issue without its cover spoils the magazine's
				// page). The cover: the magazine's own site for that month, else the PDF's first page.
				let doc = null, media = 0, how = '';
				try {
					doc = await A.openPdf(r.url);
					meta.tawhed_pages = doc.numPages;
					let size = doc.tawhedSize || 0;
					if (!size) try { size = (await Promise.race([doc.getDownloadInfo(), new Promise(ok => setTimeout(() => ok({}), 3000))])).length || 0; } catch (_) {}
					if (size) meta.tawhed_file_size = size;
				} catch (_) {}
				try {
					const c = await coverOf(r.year, r.month);
					if (c) { media = (await api({ path: '/tawhed/v1/image', method: 'POST', data: { url: c, title: r.title, key: c } })).id; how = 'من موقع المجلة'; }
				} catch (_) {}
				if (!media && doc) {
					try {
						const blob = await A.pdfCoverBlob(doc);
						if (blob) {
							media = (await api({ path: '/wp/v2/media?_fields=id', method: 'POST', body: blob, headers: { 'Content-Type': 'image/jpeg', 'Content-Disposition': `attachment; filename="magazine-${r.year}-${r.month}-cover.jpg"` } })).id;
							api({ path: '/wp/v2/media/' + media, method: 'POST', data: { title: r.title, alt_text: r.title } }).catch(() => {});
							how = 'من أول صفحة في الملف';
						}
					} catch (_) {}
				}
				if (doc) try { doc.destroy(); } catch (_) {}
				const data = { title: r.title, status, meta };
				if (media) data.featured_media = media;
				try {
					await api({ path: `/wp/v2/${MAG.type}?_fields=id&tawhed_once=1`, method: 'POST', data });
					r.done = true; r.checked = false; r.err = ''; ok++;
					r.note = (meta.tawhed_pages ? meta.tawhed_pages + ' صفحة' : 'لم يُقرأ عدد الصفحات') + ' · ' + (media ? 'الغلاف ' + how : 'بلا غلاف: أكمله من «أغلفة مجلة التوحيد»');
					if (!media) nocover++;
				} catch (err) { r.err = err.message || 'تعذّر الإنشاء'; }
				paint();
			}
			$('#mlLog').innerHTML = `أُنشئ ${ok} من ${list.length}.` + (nocover ? ` وبقي ${nocover} بلا غلاف: <a href="tools.php?page=tawhed-mag-covers">أغلفة مجلة التوحيد</a>.` : '');
			have = null; making = false; paintGo();
		});
	}

	/* ================= Duplicates (inc/admin/import-tools.php, tawhed/v1/duplicates) ================= */
	// «فحص المواد المكررة» (owner, 14 Dec 2026): the groups of copies, the one to keep chosen (the most complete, then the
	// oldest; any can be chosen instead), the others moved to the trash (never deleted for good).
	async function duplicates() {
		root.innerHTML = `<div class="tve-head"><h1><i class="ti ti-copy"></i> فحص المواد المكررة</h1></div>
			<p class="hint">في كل قسم على حدة: مادتان لنفس الشيخ بنفس المدة (بفارق ثانيتين) أو بنفس حجم الملف، والصوت مع الصوت والفيديو مع الفيديو؛ وما كان لنفس فيديو يوتيوب أو نفس الملف. المقترح إبقاؤه الأكمل (منشورة، في سلسلة بترتيبها، بصورة) ثم الأقدم، ويمكنك اختيار غيره. ما يُنقل يذهب إلى المحذوفات، ويمكن استرجاعه منها.</p>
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
		try { groups = (await api({ path: '/tawhed/v1/duplicates' })).groups || []; }
		catch (e) { out.innerHTML = `<div class="tve-notice bad">${esc(e.message || 'تعذّر الفحص')}</div>`; return; }
		if (!groups.length) { out.innerHTML = '<div class="tve-notice ok"><i class="ti ti-circle-check"></i>لا مواد مكررة.</div>'; return; }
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
			const was = gone.length;
			for (const it of gone) { try { await api({ path: `/wp/v2/${type}/${it.id}`, method: 'DELETE' }); n++; g.items = g.items.filter(x => x !== it); } catch (_) {} }
			if (n < was) { A.say(`نُقلت ${n} من ${was}، وتعذّر الباقي. أعد المحاولة.`); return; }
			g.done = n === gone.length ? `نُقلت ${count(n, 'نسخة واحدة', 'نسختان', 'نسخ', 'نسخة')} إلى المحذوفات.` : `نُقلت ${n} من ${gone.length}؛ تعذّر الباقي.`;
		}
		out.addEventListener('change', e => { const r = e.target.closest('input[type=radio]'); if (!r) return; groups[+r.closest('.tvd-g').dataset.g].keep = +r.value; paint(); });
		out.addEventListener('click', async e => {
			const one = e.target.closest('[data-trash]');
			if (one) { one.disabled = true; await trash(groups[+one.dataset.trash]); paint(); return; }
			if (e.target.closest('#dupAll')) {
				const left = groups.filter(g => !g.done);
				if (!(await A.ask({ title: 'نقل النسخ الزائدة إلى المحذوفات؟', danger: true, ok: 'نقل', text: `نقل ${count(extra(), 'نسخة زائدة واحدة', 'نسختين زائدتين', 'نسخ زائدة', 'نسخة زائدة')} من ${count(left.length, 'مجموعة واحدة', 'مجموعتين', 'مجموعات', 'مجموعة')} إلى المحذوفات. تبقى من كل مجموعة النسخة المختارة، ويمكن الاسترجاع من المحذوفات.` }))) return;
				e.target.closest('#dupAll').disabled = true;
				for (const [k, g] of left.entries()) { $('#dupMsg').textContent = `${k + 1} من ${left.length}…`; await trash(g); }
				paint();
			}
		});
		paint();
	}
	({ 'tawhed-duplicates': duplicates, 'tawhed-mag-links': magLinks, 'tawhed-fix-articles': fixArticles, 'tawhed-images': images, 'tawhed-durations': durations, 'tawhed-mag-covers': covers, 'tawhed-import-excel': excel, 'tawhed-import-folder': folder, 'tawhed-safe-names': safeNames, 'tawhed-import-word': word, 'tawhed-channels': channels })[D.mode]?.().catch(e => { root.insertAdjacentHTML('beforeend', `<div class="tve-notice bad">${esc(e.message || 'خطأ')}</div>`); });
})();
