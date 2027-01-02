<?php
/**
 * The site as an app on the phone or computer (owner's request, 9 Dec 2026): a bar «ثبّت التطبيق على شاشتك» with
 * one «تثبيت» button (assets/site/install.js). Browsers offer installing only a site that has:
 * - a web app manifest (name, icons, colours, start address): served at /?tawhed_manifest=1;
 * - a service worker: served at /?tawhed_sw=1, so its reach is the whole site. It keeps nothing and changes nothing:
 *   pages come from the network as always; only when there is no connection does a page show a short Arabic
 *   «لا يوجد اتصال» note instead of the browser's error. The dashboard and login are never touched.
 * Both from the site's root (a theme folder would limit the app to that folder).
 */

defined( 'ABSPATH' ) || exit;

// The app's names and colours come from «هوية الموقع» (inc/brand.php; inc/identity.php on a sheikh's site).
function tawhed_app_icons() {
	if ( '' !== tawhed_square_icon() ) {
		return array(
			array( 'src' => tawhed_square_icon( 192 ), 'sizes' => '192x192', 'purpose' => 'any' ),
			array( 'src' => tawhed_square_icon( 512 ), 'sizes' => '512x512', 'purpose' => 'any' ),
		);
	}
	if ( ! tawhed_theme_mark() ) { // a sheikh's site with a logo of its own never shows another site's mark
		return array();
	}
	$icons = TAWHED_URI . '/assets/site/app-icon-';
	return array(
		array( 'src' => $icons . '192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
		array( 'src' => $icons . '512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
		array( 'src' => $icons . '512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
	);
}

add_action(
	'init',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification -- public, read-only files
		if ( isset( $_GET['tawhed_manifest'] ) ) {
			$app   = tawhed_app_texts();
			$home  = home_url( '/' );
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=86400' );
			echo wp_json_encode(
				array(
					'name'             => $app['name'],
					'short_name'       => $app['short'],
					'description'      => $app['desc'],
					'lang'             => 'ar',
					'dir'              => 'rtl',
					'id'               => $home,
					'start_url'        => $home,
					'scope'            => $home,
					'display'          => 'standalone',
					'background_color' => tawhed_app_background(),
					'theme_color'      => tawhed_app_color(),
					'icons'            => tawhed_app_icons(),
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);
			exit;
		}
		if ( isset( $_GET['tawhed_sw'] ) ) {
			header( 'Content-Type: application/javascript; charset=utf-8' );
			header( 'Cache-Control: no-cache' ); // a new version of this file is picked up at once
			header( 'Service-Worker-Allowed: ' . wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
			echo tawhed_app_sw(); // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own script
			exit;
		}
		// phpcs:enable
	},
	0
);

/** The note's and the bar's colours: the site's own. */
function tawhed_app_note_colors() {
	$c = tawhed_app_note();
	return array(
		'__BG__'   => $c['bg'],
		'__TX__'   => $c['tx'],
		'__SUB__'  => $c['sub'],
		'__GOLD__' => $c['gold'],
		'__FONT__' => (string) apply_filters( 'tawhed_app_font', 'Cairo' ),
	);
}

/** The service worker: passes every request through; a page that fails is tried again, then its last kept copy, then a short note. */
function tawhed_app_sw() {
	$offline = '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( tawhed_app_texts()['short'] ) . '</title>'
		. '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:__BG__;color:__TX__;font-family:__FONT__,Tahoma,sans-serif;text-align:center}'
		. 'div{padding:24px}h1{font-size:20px;margin:0 0 8px}p{margin:0 0 18px;color:__SUB__}button{font:inherit;font-weight:700;border:0;border-radius:12px;padding:10px 22px;background:__GOLD__;color:#1C1C1C;cursor:pointer}</style></head>'
		. '<body><div><h1 id="h">تعذّر الوصول إلى الموقع الآن</h1><p id="p">قد يكون الموقع مشغولًا لحظات، وسنعيد المحاولة وحدنا.</p><button onclick="location.reload()">إعادة المحاولة</button><p id="n" style="font-size:13px;margin:14px 0 0;opacity:.8"></p></div>'
		// The note says what is true (no internet, or the site not answering) and tries again by itself, slower each time;
		// the page opens of itself when the site answers or the connection comes back.
		. '<script>(function(){var h=document.getElementById("h"),p=document.getElementById("p"),n=document.getElementById("n"),wait=5,t=5;'
		. 'function say(){var off=!navigator.onLine;h.textContent=off?"لا يوجد اتصال بالإنترنت":"تعذّر الوصول إلى الموقع الآن";p.textContent=off?"ستُفتح الصفحة وحدها حين يعود الاتصال.":"قد يكون الموقع مشغولًا لحظات، وسنعيد المحاولة وحدنا.";}'
		. 'function tick(){say();if(!navigator.onLine){n.textContent="";return;}if(--t>0){n.textContent="إعادة المحاولة تلقائيًا بعد "+t+" ث";return;}'
		. 'n.textContent="جارٍ المحاولة…";wait=Math.min(wait*2,60);t=wait;fetch(location.href,{cache:"no-store",credentials:"same-origin"}).then(function(r){if(r.ok)location.reload();}).catch(function(){});}'
		. 'say();setInterval(tick,1000);addEventListener("online",function(){location.reload();});addEventListener("offline",say);})();</script></body></html>';
	// A page that fails to load (owner, 13 Dec 2026: the note showed too often, to visitors whose internet worked, when
	// the site missed one request): tried again twice without a word; then the last copy of that page kept in this
	// browser, with a bar that says so and reloads when the site answers; only then the note. Copies: the last 30 public
	// pages the visitor opened (never while signed in).
	$js = <<<'JS'
const PAGES = 'tawhed-pages-1', KEEP = 30;
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil((async () => {
  for (const k of await caches.keys()) if (k.startsWith('tawhed-pages-') && k !== PAGES) await caches.delete(k);
  await self.clients.claim();
})()));
const pause = ms => new Promise(r => setTimeout(r, ms));
const html = (body, status) => new Response(body, { status: status || 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
const BAR = '<div style="position:fixed;z-index:2147483647;left:0;right:0;bottom:0;background:__BG__;color:__TX__;font:600 13px __FONT__,Tahoma,sans-serif;text-align:center;padding:9px 12px;direction:rtl">نسخة محفوظة من هذه الصفحة، فالموقع لا يستجيب الآن · جارٍ إعادة الاتصال…</div>'
  + '<script>(function(){var w=5000;function go(){fetch(location.href,{cache:"no-store",credentials:"same-origin"}).then(function(r){if(r.ok)location.reload();else setTimeout(go,w=Math.min(w*2,60000));}).catch(function(){setTimeout(go,w=Math.min(w*2,60000));});}setTimeout(go,w);addEventListener("online",go);})();</script>';
async function keep(req, res) {
  try {
    const type = res.headers.get('Content-Type') || '';
    if (res.status !== 200 || res.type !== 'basic' || !/text\/html/.test(type)) return;
    const text = await res.text();
    if (/<body[^>]*\blogged-in\b/.test(text)) return; // a signed-in page stays out
    const c = await caches.open(PAGES);
    await c.put(req.url.split('#')[0], html(text));
    const keys = await c.keys();
    for (let i = 0; i < keys.length - KEEP; i++) await c.delete(keys[i]);
  } catch (_) {}
}
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET' || r.mode !== 'navigate' || /\/wp-(admin|login)/.test(new URL(r.url).pathname)) return;
  e.respondWith((async () => {
    const start = Date.now();
    for (const gap of [0, 1000, 3000]) {
      if (gap) { if (Date.now() - start > 20000) break; await pause(gap); }
      try {
        const res = await fetch(r);
        if (/text\/html/.test(res.headers.get('Content-Type') || '')) e.waitUntil(keep(r, res.clone())); // a PDF opened as a page is not held in memory
        return res;
      } catch (_) {}
    }
    try {
      const old = await (await caches.open(PAGES)).match(r.url.split('#')[0]);
      if (old) { const t = await old.text(); return html(/<body[^>]*>/i.test(t) ? t.replace(/<body[^>]*>/i, m => m + BAR) : BAR + t); }
    } catch (_) {}
    return html(OFFLINE, 503);
  })());
});
JS;
	return strtr(
		'/* ' . str_replace( array( '*/', '/*' ), '', wp_strip_all_tags( tawhed_app_texts()['name'] ) ) . ' ' . TAWHED_VERSION . " */\n"
		. "const OFFLINE = " . wp_json_encode( $offline, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ";\n"
		. $js . "\n",
		tawhed_app_note_colors()
	);
}

// The manifest, the app's colour and the phone's home-screen title, on every public page.
add_action(
	'wp_head',
	function () {
		echo '<link rel="manifest" href="' . esc_url( add_query_arg( 'tawhed_manifest', '1', home_url( '/' ) ) ) . '">' . "\n";
		echo '<meta name="theme-color" content="' . esc_attr( tawhed_app_color() ) . '">' . "\n";
		echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr( tawhed_app_texts()['short'] ) . '">' . "\n";
	},
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script( 'tawhed-install', TAWHED_URI . '/assets/site/install.js', array(), tawhed_asset_ver( 'assets/site/install.js' ), true );
		wp_add_inline_script( 'tawhed-install', 'window.TAWHED_SW=' . wp_json_encode( add_query_arg( 'tawhed_sw', '1', home_url( '/' ) ) ) . ';window.TAWHED_SW_SCOPE=' . wp_json_encode( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) . ';window.TAWHED_APP_ICON=' . wp_json_encode( tawhed_square_icon( 192 ) ?: ( tawhed_theme_mark() ? TAWHED_URI . '/assets/site/app-icon-192.png' : '' ), JSON_UNESCAPED_SLASHES ) . ';window.TAWHED_PICKS=' . wp_json_encode( add_query_arg( 'v', TAWHED_VERSION, rest_url( 'tawhed/v1/picks' ) ), JSON_UNESCAPED_SLASHES ) . ';window.TAWHED_COUNTM=' . wp_json_encode( rest_url( 'tawhed/v1/count-media' ), JSON_UNESCAPED_SLASHES ) . ';window.TAWHED_SOCIAL=' . wp_json_encode( tawhed_social_picks(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	},
	30
);
