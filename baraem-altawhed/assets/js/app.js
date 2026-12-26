/* Baraem Altawhed theme script. No dependencies. */
(function () {
	'use strict';

	var cfg = window.BARAEM || {};
	var DAY = 864e5;

	var store = {
		get: function (key, fallback) {
			try {
				var v = window.localStorage.getItem(key);
				return v ? JSON.parse(v) : fallback;
			} catch (e) {
				return fallback;
			}
		},
		set: function (key, value) {
			try {
				window.localStorage.setItem(key, JSON.stringify(value));
			} catch (e) { /* storage full or blocked */ }
		}
	};

	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function addUnique(key, value) {
		var list = store.get(key, []);
		if (list.indexOf(value) === -1) { list.push(value); store.set(key, list); }
		return list;
	}

	/* ---------- Series side menu ---------- */
	var dToggle = $('.series-toggle');
	var drawer2 = document.getElementById('series-drawer');
	if (dToggle && drawer2) {
		var dTimer = null;
		var openDrawer = function () {
			clearTimeout(dTimer);
			drawer2.hidden = false;
			void drawer2.offsetWidth;
			drawer2.classList.add('is-open');
			document.documentElement.classList.add('drawer-lock');
			dToggle.setAttribute('aria-expanded', 'true');
			var c = $('.drawer-close', drawer2); if (c) { c.focus({ preventScroll: true }); }
		};
		var closeDrawer = function () {
			drawer2.classList.remove('is-open');
			document.documentElement.classList.remove('drawer-lock');
			dToggle.setAttribute('aria-expanded', 'false');
			dTimer = setTimeout(function () { drawer2.hidden = true; }, 420);
			dToggle.focus({ preventScroll: true });
		};
		dToggle.addEventListener('click', function (e) { e.stopPropagation(); openDrawer(); });
		$$('[data-drawer-close]', drawer2).forEach(function (el) { el.addEventListener('click', closeDrawer); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer2.classList.contains('is-open')) { closeDrawer(); }
		});
		$$('.drawer-tabs a', drawer2).forEach(function (a) {
			a.addEventListener('click', function (e) {
				var t = document.getElementById(a.getAttribute('href').slice(1));
				var body = $('.drawer-body', drawer2);
				if (t && body) { e.preventDefault(); body.scrollTo({ top: t.offsetTop - body.offsetTop - 8, behavior: 'smooth' }); }
			});
		});
	}

	/* ---------- Search drawer ---------- */
	var sToggle = $('.search-toggle');
	var drawer = document.getElementById('site-search');
	if (sToggle && drawer) {
		// Opens under its own button (owner, 13 Dec 2026): it was anchored to the header's edge, under «المسلسلات».
		// The box keeps inside the page; its arrow points at the button's middle.
		var placeSearch = function () {
			if (drawer.hidden) { return; }
			var host = drawer.offsetParent || drawer.parentElement;
			var hb = host.getBoundingClientRect(), bb = sToggle.getBoundingClientRect();
			var w = drawer.offsetWidth, mid = bb.left + bb.width / 2 - hb.left, gap = 12;
			var left = Math.max(gap, Math.min(hb.width - w - gap, mid - 49)); // the arrow 40px (+9, its half) from the box's left end, as before
			drawer.style.left = left + 'px';
			drawer.style.right = 'auto';
			drawer.style.setProperty('--arw', Math.max(14, Math.min(w - 32, mid - left - 9)) + 'px');
			drawer.classList.add('is-placed');
		};
		var setSearch = function (open) {
			drawer.hidden = !open;
			sToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { placeSearch(); var i = $('input', drawer); if (i) { i.focus(); } }
		};
		window.addEventListener('resize', placeSearch);
		window.addEventListener('scroll', placeSearch, { passive: true }); // the header's buttons shrink as it sticks
		sToggle.addEventListener('click', function (e) {
			e.stopPropagation();
			setSearch(drawer.hidden);
		});
		document.addEventListener('click', function (e) {
			if (!drawer.hidden && !drawer.contains(e.target)) { setSearch(false); }
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !drawer.hidden) { setSearch(false); sToggle.focus(); }
		});
	}

	/* ---------- Live search (owner, 13 Dec 2026) ----------
	   As a child types, the series and episodes nearest to the letters show, with their picture and name, even before a
	   word is finished: under the box in the header, and on the search page as cards that change with every letter. The
	   list (what is published) comes once, when a box is first used. */
	var lsForm = drawer && $('.search-form', drawer), psForm = $('.page-search');
	if ((lsForm || psForm) && cfg.searchIndex && window.fetch) {
		var lsData = null, lsAsked = false, lsReady = [];
		var lsEsc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
		// Letters that differ only in writing count as one; «ال» and a leading «و» do not count at a word's start.
		var lsNorm = function (s) {
			return String(s || '').replace(/[ً-ٰٟـ]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/ؤ/g, 'و').replace(/ئ/g, 'ي')
				.toLowerCase().replace(/[^ء-ي٠-٩a-z0-9]+/g, ' ').replace(/^\s+|\s+$/g, '');
		};
		var lsBare = function (w) { return w.replace(/^(وال|بال|فال|كال|ال|لل)(?=..)/, '').replace(/^و(?=...)/, ''); };
		var lsPrep = function (name) { var n = lsNorm(name), w = n.split(' '); return { n: n, w: w, b: w.map(lsBare) }; };
		// Nearer is lower: the same name; one that starts with the letters; each word typed starts a word of it (in order,
		// then not); each is somewhere inside it. -1: not a match.
		var lsRank = function (it, q, qw) {
			if (it.n === q) { return 0; }
			if (it.n.indexOf(q) === 0 || it.b.join(' ').indexOf(qw.map(lsBare).join(' ')) === 0) { return 1; }
			var inside = 0, last = -1, ordered = true;
			for (var j = 0; j < qw.length; j++) {
				var w = qw[j], wb = lsBare(w), k = -1;
				for (var x = 0; x < it.w.length; x++) { if (it.w[x].indexOf(w) === 0 || it.b[x].indexOf(wb) === 0) { k = x; break; } }
				if (k >= 0) { if (k < last) { ordered = false; } last = k; continue; }
				if (it.n.indexOf(w) >= 0) { inside++; continue; }
				return -1;
			}
			return inside ? 4 : ordered ? 2 : 3;
		};
		var lsFail = null; // the list did not come while a search waits for it
		var lsLoad = function (cb) {
			if (lsData) { cb(); return; }
			lsReady.push(cb);
			if (lsAsked) { return; }
			lsAsked = true;
			fetch(cfg.searchIndex, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); }).then(function (d) {
				d.series.forEach(function (s) { s.p = lsPrep(s[0]); });
				d.items.forEach(function (s) { s.p = lsPrep(s[1]); });
				lsData = d;
				var w = lsReady; lsReady = []; w.forEach(function (f) { f(); });
			}).catch(function () { lsAsked = false; lsReady = []; if (lsFail) { lsFail(); } });
		};
		// Series a little before their episodes; equally near ones stay newest first.
		var lsFind = function (raw) {
			var q = lsNorm(raw), found = [];
			if (!q) { return found; }
			var qw = q.split(' ');
			lsData.series.forEach(function (s, i) { var r = lsRank(s.p, q, qw); if (r >= 0) { found.push({ r: r - 0.5, i: i, s: true, d: s }); } });
			lsData.items.forEach(function (s, i) { var r = lsRank(s.p, q, qw); if (r >= 0) { found.push({ r: r, i: 10000 + i, s: false, d: s }); } });
			return found.sort(function (a, b) { return a.r - b.r || a.i - b.i; });
		};
		var lsAllUrl = function (form, raw) { var a = form.getAttribute('action') || '/'; return a + (/\?/.test(a) ? '&' : '?') + 's=' + encodeURIComponent(raw.trim()); };
		var lsEpisodes = function (n) { return n === 1 ? 'حلقة واحدة' : n === 2 ? 'حلقتان' : n <= 10 ? n + ' حلقات' : n + ' حلقة'; };

		/* Under the box in the header. */
		if (lsForm) {
			var lsInput = $('input[type="search"]', lsForm), lsBox = document.createElement('div'), lsTimer = 0;
			lsBox.className = 'live-results'; lsBox.id = 'live-results'; lsBox.hidden = true; lsBox.setAttribute('role', 'listbox'); lsBox.setAttribute('aria-label', 'نتائج البحث');
			lsForm.parentNode.insertBefore(lsBox, lsForm.nextSibling);
			lsInput.setAttribute('autocomplete', 'off'); lsInput.setAttribute('aria-controls', 'live-results');
			var lsShow = function () {
				var raw = lsInput.value;
				if (!lsNorm(raw)) { lsBox.hidden = true; lsBox.innerHTML = ''; return; }
				if (!lsData) { lsLoad(lsShow); return; }
				var found = lsFind(raw);
				if (!found.length) {
					lsBox.innerHTML = '<p class="lr-none"><span aria-hidden="true">🔍</span> لم نجد شيئًا بهذا الاسم، جرّب كلمة أخرى.</p>';
					lsBox.hidden = false; return;
				}
				lsBox.innerHTML = found.slice(0, 8).map(function (f) {
					var d = f.d, img = f.s ? d[2] : d[3], name = f.s ? d[0] : d[1], link = f.s ? d[1] : d[2];
					var kind = f.s ? '<span class="lr-k k-ser">مسلسل · ' + lsEpisodes(d[3]) + '</span>'
						: '<span class="lr-k k-' + lsEsc(d[0]) + '">' + lsEsc(lsData.sections[d[0]] || '') + '</span>' + (d[4] ? '<span class="lr-s">' + lsEsc(d[4]) + '</span>' : '');
					return '<a class="lr-item" role="option" href="' + lsEsc(link) + '">' +
						(img ? '<img src="' + lsEsc(img) + '" alt="" loading="lazy" width="56" height="56">' : '<span class="lr-ph" aria-hidden="true">' + (f.s ? '📚' : '🎬') + '</span>') +
						'<span class="lr-tx"><span class="lr-t">' + lsEsc(name) + '</span><span class="lr-m">' + kind + '</span></span></a>';
				}).join('') + '<a class="lr-all" href="' + lsEsc(lsAllUrl(lsForm, raw)) + '">عرض كل النتائج' + (found.length > 8 ? ' (' + found.length + ')' : '') + ' ←</a>';
				lsBox.hidden = false;
			};
			lsInput.addEventListener('focus', function () { lsLoad(function () {}); });
			lsInput.addEventListener('input', function () { clearTimeout(lsTimer); lsTimer = setTimeout(lsShow, 60); });
			// Arrows move between the results; Enter on one opens it (on the box: all the results, as before).
			drawer.addEventListener('keydown', function (e) {
				if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') { return; }
				var list = [].slice.call(lsBox.querySelectorAll('a'));
				if (lsBox.hidden || !list.length) { return; }
				e.preventDefault();
				var at = list.indexOf(document.activeElement);
				if (e.key === 'ArrowDown') { (list[at + 1] || list[0]).focus(); } else if (at <= 0) { lsInput.focus(); } else { list[at - 1].focus(); }
			});
		}

		/* The search page: its own box; the series and episode cards change with every letter, without loading the page
		   again; the address and the title follow, so the page can be shared or reloaded as it is. */
		if (psForm) {
			var psInput = $('input[type="search"]', psForm), psLive = document.getElementById('page-search-live'), psCount = document.getElementById('page-search-count'),
				psH1 = $('h1', psForm.parentNode), psTimer = 0, psLast = null, PS_STEP = 24, psShown = PS_STEP;
			var psCard = function (d) {
				var audio = d[6] ? '<svg viewBox="0 0 24 24"><path d="M9 18V6l11-2v12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="6.5" cy="18" r="2.8"/><circle cx="17.5" cy="16" r="2.8"/></svg>'
					: '<svg viewBox="0 0 24 24"><path d="M8 5 L19 12 L8 19Z"/></svg>';
				return '<a class="card" href="' + lsEsc(d[2]) + '" style="--c: ' + lsEsc(d[5]) + '"><span class="card-media">' +
					(d[3] ? '<img src="' + lsEsc(d[3]) + '" alt="" loading="lazy" decoding="async">' : '') +
					'<span class="play-dot" aria-hidden="true">' + audio + '</span>' +
					(d[7] ? '<span class="dur" dir="ltr"><span class="screen-reader-text">المدة </span>' + lsEsc(d[7]) + '</span>' : '') +
					'</span><span class="card-body">' + (d[4] ? '<span class="card-kicker">' + lsEsc(d[4]) + '</span>' : '') +
					'<span class="card-title">' + lsEsc(d[1]) + '</span></span></a>';
			};
			var psSeries = function (d) {
				return '<li><a class="series-card" href="' + lsEsc(d[1]) + '" style="--c: ' + lsEsc(d[4]) + '"><span class="series-cover">' +
					(d[2] ? '<img src="' + lsEsc(d[2]) + '" alt="" loading="lazy">' : '<span class="series-cover-name" aria-hidden="true">' + lsEsc(d[0]) + '</span>') +
					'</span><span class="series-name">' + lsEsc(d[0]) + '</span></a></li>';
			};
			var psShow = function () {
				var raw = psInput.value.trim();
				if (!lsData) { lsLoad(psShow); return; }
				var server = document.getElementById('page-search-server');
				if (server) { server.parentNode.removeChild(server); } // the site's own list was for the first words
				if (raw !== psLast) { psShown = PS_STEP; }
				psLast = raw;
				var u = new URL(location.href); u.searchParams.set('s', raw); u.searchParams.delete('paged'); history.replaceState(history.state, '', u.pathname.replace(/\/page\/\d+\/?$/, '/') + u.search);
				if (psH1) { psH1.textContent = 'نتائج البحث عن: ' + raw; }
				document.title = document.title.replace(/^[^–|-]*/, 'نتائج البحث عن «' + raw + '» ');
				var found = lsFind(raw), ser = found.filter(function (f) { return f.s; }), eps = found.filter(function (f) { return !f.s; });
				psLive.hidden = false;
				if (!raw) { psCount.textContent = ''; psLive.innerHTML = '<div class="empty"><p>اكتب اسم مسلسل أو حلقة في المربع أعلاه.</p></div>'; return; }
				if (!found.length) {
					psCount.textContent = '';
					psLive.innerHTML = '<div class="empty"><p>لم نجد شيئًا بهذا الاسم. جرّب كلمة أخرى، أو اختر قسمًا تحبه.</p></div>';
					return;
				}
				psCount.textContent = [ser.length ? (ser.length === 1 ? 'مسلسل واحد' : ser.length === 2 ? 'مسلسلان' : ser.length <= 10 ? ser.length + ' مسلسلات' : ser.length + ' مسلسلًا') : '', eps.length ? lsEpisodes(eps.length) : ''].filter(Boolean).join(' و');
				psLive.innerHTML = (ser.length ? '<ul class="grid series-grid page-search-series">' + ser.slice(0, 8).map(function (f) { return psSeries(f.d); }).join('') + '</ul>' : '') +
					(eps.length ? '<div class="grid cards">' + eps.slice(0, psShown).map(function (f) { return psCard(f.d); }).join('') + '</div>' : '') +
					(eps.length > psShown ? '<p class="page-search-more"><button type="button" class="btn btn-sun">عرض المزيد (' + (eps.length - psShown) + ')</button></p>' : '');
			};
			psInput.addEventListener('input', function () { clearTimeout(psTimer); psTimer = setTimeout(psShow, 120); });
			psInput.addEventListener('focus', function () { lsLoad(function () {}); });
			psForm.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(psTimer); if (!lsData) { lsFail = function () { psForm.submit(); }; } psShow(); psInput.blur(); }); // no list: WordPress's own search
			psLive.addEventListener('click', function (e) { if (e.target.closest('.page-search-more button')) { psShown += PS_STEP; psShow(); } });
		}
	}

	/* ---------- Service worker (needed for "install app") ---------- */
	if ('serviceWorker' in navigator && cfg.sw && window.isSecureContext) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register(cfg.sw, { scope: cfg.scope || '/' }).catch(function () {});
		});
	}

	/* ---------- Install bar ---------- */
	(function installBar() {
		var bar = document.getElementById('baraem-install');
		if (!bar) { return; }

		var btn = document.getElementById('baraem-install-btn');
		var close = $('.install-close', bar);
		var sub = $('.install-sub', bar);
		var deferred = null;
		var timerDone = false;
		var shown = false;

		var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
		var snoozeMs = (cfg.snoozeDays || 7) * DAY;
		var snoozed = Date.now() - store.get('baraem_install_snooze', 0) < snoozeMs;
		var ua = window.navigator.userAgent;
		var isIOS = /iphone|ipad|ipod/i.test(ua) || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);

		if (standalone || snoozed || store.get('baraem_installed', false)) { return; }

		function show() {
			if (shown || !timerDone) { return; }
			if (!deferred && !isIOS) { return; }
			shown = true;
			if (!deferred && isIOS && sub && sub.getAttribute('data-ios')) {
				sub.textContent = sub.getAttribute('data-ios');
				sub.id = 'baraem-install-help';
				sub.hidden = false;
				btn.setAttribute('aria-describedby', 'baraem-install-help');
			}
			bar.hidden = false;
			void bar.offsetWidth; // apply the hidden position first so the slide-in plays
			bar.classList.add('is-visible');
		}

		function hide(snooze) {
			if (snooze) { store.set('baraem_install_snooze', Date.now()); }
			bar.classList.remove('is-visible');
			window.setTimeout(function () { bar.hidden = true; }, 500);
		}

		window.addEventListener('beforeinstallprompt', function (e) {
			e.preventDefault();
			deferred = e;
			show();
		});

		window.addEventListener('appinstalled', function () {
			store.set('baraem_installed', true);
			hide(false);
		});

		window.setTimeout(function () {
			timerDone = true;
			show();
		}, cfg.installDelay || 2000);

		btn.addEventListener('click', function () {
			if (deferred) {
				deferred.prompt();
				deferred.userChoice.then(function (choice) {
					if (choice && choice.outcome === 'accepted') {
						store.set('baraem_installed', true);
						hide(false);
					} else {
						hide(true);
					}
					deferred = null;
				});
			} else if (isIOS) {
				bar.classList.remove('is-visible');
				void bar.offsetWidth;
				bar.classList.add('is-visible');
			}
		});

		if (close) { close.addEventListener('click', function () { hide(true); }); }
		bar.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { hide(true); }
		});
	})();

	/* ---------- Episode page: remember it (continue watching + watched marks) ---------- */
	var ep = document.getElementById('baraem-episode');
	if (ep) {
		var d = ep.dataset;
		addUnique('baraem_watched', d.id);
		var recent = store.get('baraem_continue', []).filter(function (x) { return x && x.id !== d.id; });
		recent.unshift({ id: d.id, title: d.title, series: d.series, url: d.url, thumb: d.thumb, color: d.color, t: Date.now() });
		store.set('baraem_continue', recent.slice(0, 6));
	}

	/* ---------- Series page: watched episodes ---------- */
	var watched = store.get('baraem_watched', []);
	$$('[data-episode]').forEach(function (a) {
		if (watched.indexOf(a.getAttribute('data-episode')) > -1) {
			a.classList.add('is-watched');
			var s = $('.episode-state', a);
			if (s) { s.textContent = s.getAttribute('data-watched'); }
		}
	});

	/* ---------- Home: continue watching ---------- */
	var list = $('[data-continue-list]');
	if (list) {
		var items = store.get('baraem_continue', []).filter(function (x) { return x && x.url && x.title; }).slice(0, 3);
		if (items.length) {
			items.forEach(function (it) {
				var url;
				// An entry kept from before the number links («?baraem_video=<name>», «/vid/<name>/»): its number instead
				// («?p=123», which the site moves to «/vid/123/»), so no Arabic name shows in the link.
				if (/^\d+$/.test(String(it.id || '')) && /[?&]baraem_|%d[89]/i.test(String(it.url))) {
					it.url = window.location.origin + (cfg.scope || '/') + '?p=' + it.id;
				}
				try { url = new URL(it.url, window.location.href); } catch (e) { return; }
				if (url.origin !== window.location.origin) { return; }

				var li = document.createElement('li');
				var a = document.createElement('a');
				a.className = 'mini';
				a.href = url.href;

				var thumb = document.createElement('span');
				thumb.className = 'mini-thumb';
				if (/^#[0-9a-f]{3,8}$/i.test(it.color || '')) { thumb.style.setProperty('--c', it.color); }
				if (it.thumb && /^https?:/i.test(it.thumb)) {
					var img = document.createElement('img');
					img.src = it.thumb;
					img.alt = '';
					img.loading = 'lazy';
					thumb.appendChild(img);
				} else {
					thumb.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5 L19 12 L8 19Z"/></svg>';
				}

				var text = document.createElement('span');
				text.className = 'mini-text';
				if (it.series) {
					var s = document.createElement('span');
					s.className = 'mini-note';
					s.textContent = it.series;
					text.appendChild(s);
				}
				var t = document.createElement('span');
				t.className = 'mini-title';
				t.textContent = it.title;
				text.appendChild(t);

				a.appendChild(thumb);
				a.appendChild(text);
				li.appendChild(a);
				list.appendChild(li);
			});
			if (list.children.length) {
				$('#continue').hidden = false;
				var link = $('[data-continue-link]');
				if (link) { link.hidden = false; }
			}
		}
	}
})();

/* ---------- A Google Drive video plays in a plain <video> (the site's player takes it like a hosted file). When Drive
   will not give the file, Drive's own player takes its place (inc/helpers.php baraem_drive_video). ---------- */
(function () {
	function fallback(v) {
		var src = v.getAttribute('data-drive-embed');
		if (!src || v.getAttribute('data-drive-done')) { return; }
		v.setAttribute('data-drive-done', '1');
		var f = document.createElement('iframe');
		f.src = src;
		f.title = v.getAttribute('title') || '';
		f.allow = 'autoplay; fullscreen';
		f.setAttribute('allowfullscreen', '');
		// Replace the whole player a script may have built around the video, not only the video inside it.
		var box = v.closest('.video-box'), el = v;
		while (box && el.parentNode && el.parentNode !== box) { el = el.parentNode; }
		el.parentNode.replaceChild(f, el);
	}
	// A media error does not bubble: listen while it goes down.
	document.addEventListener('error', function (e) {
		var t = e.target;
		if (t && t.tagName === 'VIDEO' && t.hasAttribute('data-drive-embed')) { fallback(t); }
		else if (t && t.tagName === 'SOURCE' && t.parentNode && t.parentNode.hasAttribute && t.parentNode.hasAttribute('data-drive-embed')) { fallback(t.parentNode); }
	}, true);
	Array.prototype.forEach.call(document.querySelectorAll('video[data-drive-embed]'), function (v) {
		if (v.error) { fallback(v); return; }
		// Played but nothing comes (Google slow to refuse, a network that blocks it): Drive's player after 15 seconds.
		var guard = 0;
		v.addEventListener('play', function () {
			clearTimeout(guard);
			var from = v.currentTime;
			guard = setTimeout(function () { if (v.currentTime <= from + 0.1 && !v.paused) { fallback(v); } }, 15000);
		});
		v.addEventListener('timeupdate', function () { if (v.currentTime > 0.2) { clearTimeout(guard); } });
	});
})();

/* ---------- Faster moves between pages: a page starts loading when the pointer rests on its link (or a finger
   touches it), so it is often ready by the click. Only this site's pages, once each, never on a slow or data-saving
   connection. ---------- */
(function () {
	var c = navigator.connection;
	if (c && (c.saveData || /2g/.test(c.effectiveType || ''))) { return; }
	var done = {}, timer = 0;
	function want(a) {
		if (!a || a.target === '_blank' || a.origin !== location.origin || a.hasAttribute('download')) { return false; }
		var h = a.href.split('#')[0];
		return h !== location.href.split('#')[0] && !done[h] && !/wp-admin|wp-login|baraem_random|\.(?:pdf|mp3|mp4|zip)(?:\?|$)/i.test(h);
	}
	function go(a) {
		var h = a.href.split('#')[0];
		done[h] = 1;
		var l = document.createElement('link'); l.rel = 'prefetch'; l.href = h; document.head.appendChild(l);
	}
	document.addEventListener('mouseover', function (e) {
		var a = e.target.closest && e.target.closest('a[href]');
		clearTimeout(timer);
		if (want(a)) { timer = setTimeout(function () { go(a); }, 120); }
	}, { passive: true });
	document.addEventListener('touchstart', function (e) {
		var a = e.target.closest && e.target.closest('a[href]');
		if (want(a)) { go(a); }
	}, { passive: true });
})();

/* ---------- The header gets small with the scroll (style.css 2.0.3): --p goes from 0 at the top to 1 at 70px, and
   every size and the glass follow it, so there is no moment where it switches (nothing to jump or shake). It is fixed,
   so getting small never changes the page's height; the spacer under it keeps its full height (--head-h). ---------- */
(function () {
	var h = document.querySelector('.site-header');
	if (!h) { return; }
	var root = document.documentElement;
	var RANGE = 70, last = -1, ticking = false;
	function measure() {
		var p = h.style.getPropertyValue('--p');
		h.style.setProperty('--p', '0');
		h.classList.remove('is-stuck');
		root.style.setProperty('--head-h', h.offsetHeight + 'px');
		h.style.setProperty('--p', p || '0');
		last = -1;
		update();
	}
	function update() {
		ticking = false;
		var y = window.scrollY || window.pageYOffset;
		var p = Math.round(Math.min(1, Math.max(0, y / RANGE)) * 100) / 100;
		if (p === last) { return; }
		last = p;
		h.style.setProperty('--p', String(p));
		h.classList.toggle('is-stuck', p >= 1);
	}
	window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
	window.addEventListener('resize', measure);
	measure();
})();
