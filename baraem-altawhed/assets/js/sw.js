/* Baraem Altawhed service worker. Served by the theme at /?baraem_sw=VERSION */
var CACHE = 'baraem-__BARAEM_VER__';
var STATIC = /\.(?:css|js|png|jpe?g|gif|webp|svg|woff2?|ttf)$/i;

self.addEventListener('install', function () {
	self.skipWaiting();
});

self.addEventListener('activate', function (event) {
	event.waitUntil(
		caches.keys().then(function (keys) {
			return Promise.all(keys.filter(function (k) {
				return k.indexOf('baraem-') === 0 && k !== CACHE;
			}).map(function (k) { return caches.delete(k); }));
		}).then(function () { return self.clients.claim(); })
	);
});

function skip(url) {
	return /\/wp-(admin|login|json)|wp-cron|xmlrpc/.test(url.pathname) ||
		url.searchParams.has('preview') ||
		url.searchParams.has('baraem_random') ||
		url.searchParams.has('baraem_sw') ||
		url.searchParams.has('s');
}

self.addEventListener('fetch', function (event) {
	var req = event.request;
	if (req.method !== 'GET') { return; }
	var url = new URL(req.url);
	if (url.origin !== self.location.origin || skip(url)) { return; }

	// Pages: network first, fall back to the last copy when offline.
	if (req.mode === 'navigate') {
		event.respondWith(
			fetch(req).then(function (res) {
				// A page made for someone logged in is not kept (WordPress marks it «no-store» or «private»).
				if (res.ok && res.type === 'basic' && !/no-store|private/.test(res.headers.get('Cache-Control') || '') && /text\/html/.test(res.headers.get('Content-Type') || '')) {
					var copy = res.clone();
					caches.open(CACHE).then(function (c) { c.put(req, copy); });
				}
				return res;
			}).catch(function () {
				return caches.match(req).then(function (hit) {
					return hit || caches.match(self.registration.scope);
				});
			})
		);
		return;
	}

	// The site's pictures: the kept copy at once, and a fresh one for the next time (a replaced picture stayed old).
	if (STATIC.test(url.pathname) && url.pathname.indexOf('/themes/') < 0 && url.pathname.indexOf('/wp-includes/') < 0) {
		event.respondWith(
			caches.match(req).then(function (hit) {
				var net = fetch(req).then(function (res) {
					if (res.ok && res.type === 'basic') {
						var copy = res.clone();
						caches.open(CACHE).then(function (c) { c.put(req, copy); });
					}
					return res;
				});
				if (!hit) { return net; }
				event.waitUntil(net.catch(function () {}));
				return hit;
			})
		);
		return;
	}
	// Theme files (each with its version in its address): cache first.
	if (STATIC.test(url.pathname)) {
		event.respondWith(
			caches.match(req).then(function (hit) {
				return hit || fetch(req).then(function (res) {
					if (res.ok) {
						var copy = res.clone();
						caches.open(CACHE).then(function (c) { c.put(req, copy); });
					}
					return res;
				});
			})
		);
	}
});
