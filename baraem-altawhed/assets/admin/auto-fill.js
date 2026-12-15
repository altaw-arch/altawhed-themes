/* Pictures and durations of the episodes, completed by themselves while the dashboard is open (inc/admin/auto-fill.php).
   Starts a few seconds after a screen opens, works one small step at a time, and stops when the screen is left; the next
   screen carries on where it stopped. A small note in the corner says what is being done. */
(function () {
	if (!window.wp || !wp.apiFetch) return;
	const api = wp.apiFetch, sleep = ms => new Promise(r => setTimeout(r, ms));
	let note = null;
	const say = t => {
		if (!t) { if (note) { note.remove(); note = null; } return; }
		if (!note) {
			note = document.createElement('div');
			note.dir = 'rtl';
			note.style.cssText = 'position:fixed;bottom:14px;left:14px;z-index:99999;background:#2B2A6E;color:#FFF4D9;font:600 12.5px "Baloo Bhaijaan 2",Cairo,sans-serif;padding:7px 12px;border-radius:12px;box-shadow:0 6px 18px rgba(43,42,110,.3);border-bottom:3px solid #FFD23F;pointer-events:none;max-width:70vw';
			document.body.appendChild(note);
		}
		note.textContent = t;
	};

	/* The duration of a media file, read from its start only (the browser asks for the first bytes). */
	function fileDuration(url, video) {
		return new Promise(res => {
			const m = document.createElement(video ? 'video' : 'audio'); let done = false;
			const end = d => { if (done) return; done = true; m.removeAttribute('src'); try { m.load(); } catch (_) {} res(d); };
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
		const prev = window.onYouTubeIframeAPIReady; window.onYouTubeIframeAPIReady = () => { prev && prev(); res(); };
		const s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
	}));
	async function ytDuration(id) {
		await ytApi();
		return new Promise(res => {
			const host = document.createElement('div'); host.style.cssText = 'position:fixed;left:-9999px;width:200px;height:120px';
			const inner = document.createElement('div'); host.appendChild(inner); document.body.appendChild(host);
			let done = false, p = null;
			const end = d => { if (done) return; done = true; try { p && p.destroy(); } catch (_) {} host.remove(); res(d); };
			p = new YT.Player(inner, { videoId: id, playerVars: { mute: 1, controls: 0, playsinline: 1 }, events: {
				onReady: () => { const d = p.getDuration(); if (d > 0) end(d); else { p.mute(); p.playVideo(); } },
				onStateChange: () => { const d = p.getDuration(); if (d > 0) { p.stopVideo(); end(d); } },
				onError: () => end(0),
			} });
			setTimeout(() => end(0), 30000);
		});
	}
	const durationOf = x => x.yt ? ytDuration(x.yt) : fileDuration(x.url, x.video);

	async function run() {
		let todo;
		try { todo = await api({ path: '/baraem/v1/auto/todo' }); } catch (_) { return; }
		// Pictures first (the server imports them, three a request), then durations (read here, one by one).
		let left = todo.images;
		while (left > 0) {
			say(`جارٍ جلب صور الحلقات من Google Drive… بقي ${left}`);
			let r;
			try { r = await api({ path: '/baraem/v1/auto/images', method: 'POST' }); } catch (_) { break; }
			if (r.left >= left && !r.done) { left = r.left; if (!left) break; continue; }
			left = r.left;
		}
		// Drive episodes and MP4 files: the server reads them (two a request) until none is left.
		for (let i = 0; i < 500; i++) {
			say('جارٍ إكمال مدد الحلقات…');
			let r;
			try { r = await api({ path: '/baraem/v1/auto/server-durations', method: 'POST' }); } catch (_) { break; }
			if (!r.more) break;
		}
		for (let round = 0; round < 50; round++) {
			const list = round ? (await api({ path: '/baraem/v1/auto/todo' }).catch(() => ({ durations: [] }))).durations : todo.durations;
			if (!list || !list.length) break;
			for (const x of list) {
				say('جارٍ إكمال مدد الحلقات…');
				if (!x.yt && (x.drive || /\.(mp4|m4v|mov|m4a)(\?|$)/i.test(x.url))) continue; // the server tried it
				const d = await durationOf(x).catch(() => 0);
				try { await api({ path: '/baraem/v1/auto/duration', method: 'POST', data: { id: x.id, duration: Math.round(d || 0) } }); } catch (_) { say(''); return; }
				await sleep(200);
			}
		}
		say('');
	}
	// A few seconds after the screen opened, when the browser is free.
	addEventListener('load', () => setTimeout(() => (window.requestIdleCallback || (f => f()))(() => run()), 3000));
})();
