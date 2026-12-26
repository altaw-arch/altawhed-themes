/* The site's player on an item's page (as in the Altawhed theme: Plyr), in Baraem's colours: one look over YouTube,
   Google Drive (through the Drive key) and hosted files. The page's own players stay as they are until this runs, so
   without it (no script, Plyr not loaded) every episode still plays.
   - YouTube: <iframe data-yt="ID"> becomes Plyr's YouTube player (its own controls over the video).
   - Drive / a hosted file: the <video> itself gets Plyr's controls (if Drive refuses the file, app.js still puts
     Drive's own player in its place).
   - Where the child stopped is kept, and offered next time («أكمل من 3:12»). */
(function () {
	'use strict';
	if (!window.Plyr) { return; }

	var AR = {
		restart: 'إعادة', rewind: 'رجوع {seektime} ث', play: 'تشغيل', pause: 'إيقاف', fastForward: 'تقديم {seektime} ث',
		seek: 'تنقّل', seekLabel: '{currentTime} من {duration}', played: 'تم تشغيله', buffered: 'تم تحميله', currentTime: 'الوقت الحالي',
		duration: 'المدة', volume: 'الصوت', mute: 'كتم', unmute: 'إلغاء الكتم', enableCaptions: 'تفعيل الترجمة', disableCaptions: 'إيقاف الترجمة',
		enterFullscreen: 'ملء الشاشة', exitFullscreen: 'خروج من ملء الشاشة', frameTitle: 'مشغّل {title}',
		captions: 'الترجمة', settings: 'الإعدادات', pip: 'صورة داخل صورة', menuBack: 'رجوع', speed: 'السرعة', normal: 'عادية',
		quality: 'الجودة', loop: 'تكرار', disabled: 'معطّل', enabled: 'مفعّل'
	};
	var ep = document.getElementById('baraem-episode');
	var itemId = ep ? ep.getAttribute('data-id') : location.pathname;
	var fmt = function (s) {
		s = Math.floor(s);
		var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = String(s % 60);
		x = x.length < 2 ? '0' + x : x;
		return h ? h + ':' + (m < 10 ? '0' : '') + m + ':' + x : m + ':' + x;
	};
	var store = {
		get: function (k) { try { return parseFloat(localStorage.getItem(k) || 0) || 0; } catch (e) { return 0; } },
		set: function (k, v) { try { localStorage.setItem(k, String(v)); } catch (e) {} },
		del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
	};
	var players = [];
	var cfg = window.BARAEM_PLAYER || {};

	function make(el, n) {
		var youtube = el.getAttribute('data-plyr-provider') === 'youtube';
		var player = new Plyr(el, {
			controls: ['play-large', 'rewind', 'play', 'fast-forward', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings', 'fullscreen'],
			settings: ['speed'],
			i18n: AR,
			seekTime: 10,
			speed: { selected: 1, options: [0.75, 1, 1.25, 1.5] },
			keyboard: { focused: true, global: n === 0 },
			tooltips: { controls: true, seek: true },
			youtube: { noCookie: true, rel: 0, modestbranding: 1, iv_load_policy: 3, playsinline: 1 },
			fullscreen: { iosNative: true },
			// Nothing from Plyr's own servers or a third party: the icons from the theme, no «blank» video from its CDN,
			// and no call to noembed.com (Plyr asks it for every YouTube video's title, telling it what the child watches;
			// «null» here is read as «no answer», and the title the page already has is used).
			iconUrl: cfg.icons || '',
			loadSprite: !!cfg.icons,
			blankVideo: '',
			title: document.title.split(' – ')[0],
			urls: { youtube: { api: 'data:application/json,null' } }
		});
		players.push(player);
		var key = 'baraem_pos_' + itemId + (n ? '_' + n : '');
		var box = player.elements && player.elements.container;

		// «أكمل من …»: where this child stopped last time (more than 5 seconds in, not at the very end).
		player.once('ready', function () {
			var saved = store.get(key);
			if (saved > 5 && box) {
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'bp-resume';
				b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5 L19 12 L8 19Z"/></svg><span></span>';
				b.lastChild.textContent = 'أكمل من ' + fmt(saved);
				b.addEventListener('click', function () {
					player.currentTime = saved;
					player.play();
					b.remove();
				});
				box.appendChild(b);
				player.once('playing', function () { if (b.parentNode) { b.remove(); } });
			}
		});
		var last = 0;
		player.on('timeupdate', function () {
			var t = player.currentTime;
			if (Math.abs(t - last) > 3) { last = t; if (player.duration && t > player.duration - 15) { store.del(key); } else { store.set(key, t); } } // the closing song is not a place to go back to
		});
		player.on('ended', function () { store.del(key); });
		// One player at a time.
		player.on('play', function () {
			players.forEach(function (p) { if (p !== player && p.playing) { p.pause(); } });
		});
		if (youtube && box) { box.classList.add('bp-yt'); }
	}

	var n = 0;
	Array.prototype.forEach.call(document.querySelectorAll('.video-box'), function (box) {
		Array.prototype.forEach.call(box.querySelectorAll('iframe[data-yt], video'), function (src) {
			var el = src;
			if (src.tagName === 'IFRAME') {
				el = document.createElement('div');
				el.setAttribute('data-plyr-provider', 'youtube');
				el.setAttribute('data-plyr-embed-id', src.getAttribute('data-yt'));
				src.parentNode.replaceChild(el, src);
			}
			// The controls stay left-to-right, so the bar fills the way every player's does.
			el.setAttribute('dir', 'ltr');
			make(el, n++);
		});
	});
})();
