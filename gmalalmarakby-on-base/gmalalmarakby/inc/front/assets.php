<?php
/**
 * What every public page loads: the site's fonts and stylesheet (style.css: the home page, the header and the footer),
 * the engine's shared look for the inner pages (chrome.css, ui.css), its scripts (cards, filters, share sheet, audio
 * player, moving between pages without a reload …), the site's data file, and the header's own script (main.js).
 * A page's own styles and scripts are in its template. The same files on every page, so nav.js can go from any to any.
 */

defined( 'ABSPATH' ) || exit;

/*
 * The icons (Tabler Icons, MIT) are the theme's own copy in assets/vendor/tabler: a small font with the icons the theme
 * uses, preloaded, and the full font only for an icon outside it. The home page, header and footer draw theirs in the
 * page itself (gm_icon()).
 */
function tawhed_icons_css() {
	return TAWHED_URI . '/assets/vendor/tabler/tabler-icons.css';
}
function tawhed_icons_preload() {
	$v = trim( (string) @file_get_contents( TAWHED_DIR . '/assets/vendor/tabler/used.txt' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
	echo '<link rel="preload" href="' . esc_url( TAWHED_URI . '/assets/vendor/tabler/tabler-icons-used.woff2?v=' . rawurlencode( $v ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}
add_action( 'wp_head', 'tawhed_icons_preload', 1 );
add_action( 'admin_head', 'tawhed_icons_preload', 1 );

add_action(
	'wp_enqueue_scripts',
	function () {
		$v    = TAWHED_VERSION;
		$site = TAWHED_URI . '/assets/site';
		wp_enqueue_style( 'gm-fonts', 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'tawhed-tabler', tawhed_icons_css(), array(), $v );
		// Brand icons only (the share sheet): the base file holds the glyph names, brands.min.css the font.
		wp_enqueue_style( 'tawhed-fa', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css', array(), '6.5.2' );
		wp_enqueue_style( 'tawhed-fa-brands', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/brands.min.css', array( 'tawhed-fa' ), '6.5.2' );
		wp_enqueue_style( 'tawhed-chrome', $site . '/chrome.css', array(), tawhed_asset_ver( 'assets/site/chrome.css' ) );
		wp_enqueue_style( 'gm-style', get_stylesheet_uri(), array( 'gm-fonts', 'tawhed-chrome' ), tawhed_asset_ver( 'style.css' ) );
		wp_add_inline_style( 'gm-style', ':root{--accent:' . tawhed_accent() . '}' );
		// ui.css (hover, contrast) comes after every page style: printed at the end of <head>, and again by footer.php.

		$data = tawhed_front_data_file();
		// Site data: a static, cached file (no database work per visit).
		if ( ! empty( $data['inline'] ) ) {
			// The uploads folder could not be written: the same data inside the page.
			wp_register_script( 'tawhed-data', false, array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
			wp_enqueue_script( 'tawhed-data' );
			wp_add_inline_script( 'tawhed-data', $data['inline'] );
		} else {
			wp_enqueue_script( 'tawhed-data', $data['url'], array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		}
		$js = function ( $name, $deps, $footer = true ) use ( $site ) {
			wp_enqueue_script( 'tawhed-' . $name, $site . '/' . $name . '.js', $deps, tawhed_asset_ver( 'assets/site/' . $name . '.js' ), $footer );
		};
		$say = fn( $values ) => implode( '', array_map( fn( $k, $x ) => 'window.' . $k . '=' . wp_json_encode( $x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', array_keys( $values ), $values ) );
		$js( 'sheikhs', array( 'tawhed-data' ), false );
		$js( 'links', array( 'tawhed-sheikhs' ), false );
		$urls = array( 'ask' => rest_url( 'tawhed/v1/ask' ), 'search' => home_url( '/' ) );
		foreach ( array( 'home', 'videos', 'audio', 'recitations', 'library', 'books', 'consultations', 'articles', 'series', 'about' ) as $k ) {
			$urls[ $k ] = tawhed_url( $k );
		}
		wp_add_inline_script( 'tawhed-links', $say( array( 'TAWHED_URLS' => $urls ) ), 'before' );
		// The items' view counts: before every script that prints cards (inc/front/views.php).
		$js( 'views', array( 'tawhed-sheikhs' ) );
		wp_add_inline_script( 'tawhed-views', $say( array( 'TAWHED_VIEWS' => tawhed_views_config() ) ), 'before' );
		wp_enqueue_script( 'tawhed-combo', TAWHED_URI . '/assets/js/combo.js', array(), tawhed_asset_ver( 'assets/js/combo.js' ), true );
		$js( 'people', array( 'tawhed-sheikhs' ) );
		// One way of filtering in every section: heading, «مسح التصفية», order, «عرض المزيد».
		$js( 'filters', array( 'tawhed-combo', 'tawhed-views' ) );
		$js( 'suggest', array( 'tawhed-sheikhs' ) );
		$js( 'share', array( 'tawhed-links' ) );
		list( $ts ) = tawhed_turnstile_keys(); // the consultation form's public key; the secret one never leaves the server
		if ( '' !== $ts ) {
			wp_add_inline_script( 'tawhed-share', $say( array( 'TAWHED_TS' => $ts ) ), 'before' );
		}
		$js( 'audio', array( 'tawhed-sheikhs' ) );
		// The player's lists: their addresses only; each file is loaded when its list is opened.
		wp_add_inline_script( 'tawhed-audio', $say( array( 'TAWHED_RECIT_IDX' => (string) ( $data['parts']['recit'] ?? '' ), 'TAWHED_LESSONS_IDX' => (string) ( $data['parts']['lessons'] ?? '' ) ) ), 'before' );
		// The results page (/?s=): its index is loaded there only.
		$js( 'search', array( 'tawhed-sheikhs' ) );
		wp_add_inline_script( 'tawhed-search', $say( array( 'TAWHED_SEARCH_IDX' => (string) ( $data['parts']['search'] ?? '' ) ) ), 'before' );
		// Going from page to page without a reload (the audio player goes on): after the shared scripts, before the pages' own.
		$js( 'nav', array( 'tawhed-links', 'tawhed-combo', 'tawhed-people', 'tawhed-suggest', 'tawhed-share', 'tawhed-audio' ) );
		// The header (menu, search with live results, font size), the home page's live schedule, «العودة إلى الأعلى».
		wp_enqueue_script( 'gm-main', $site . '/main.js', array( 'tawhed-nav' ), tawhed_asset_ver( 'assets/site/main.js' ), true );
		wp_add_inline_script( 'gm-main', $say( array( 'GM' => array( 'search' => array( 'endpoint' => rest_url( 'tawhed/v1/live-search' ), 'home' => home_url( '/' ), 'min' => GM_SEARCH_MIN ) ) ) ), 'before' );
	}
);

/** What the pages' scripts know from the first moment and for the whole visit (header.php; nav.js keeps these). */
function gm_head_values() {
	$sk  = tawhed_site_sheikh_id() ? get_term( tawhed_site_sheikh_id(), 'tawhed_sheikh' ) : null;
	$out = '';
	foreach (
		array(
			'TAWHED_SITE'   => get_bloginfo( 'name' ),
			'TAWHED_ONE'    => true, // one sheikh's site: no rows, filters or names of sheikhs on the cards
			'TAWHED_NUM'    => tawhed_numbers(),
			'TAWHED_MSH'    => tawhed_msh_label(),
			'TAWHED_SHEIKH' => $sk && ! is_wp_error( $sk ) ? tawhed_sheikh_fullname( $sk ) : '',
		) as $k => $v
	) {
		$out .= 'window.' . $k . '=' . wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';';
	}
	return $out;
}

// The visitor's font size before the page is drawn, so nothing jumps: --gfs for the home page, header and footer (as in the
// original), --fz for the inner pages, whose sizes are many and small: they grow and shrink by two thirds of it.
add_action(
	'wp_head',
	function () {
		echo '<script>window.gmFont=function(f){var s=document.documentElement.style;s.setProperty("--gfs",f+"px");s.setProperty("--fz",(1.06*(1+(f/18-1)*.67)).toFixed(3))};try{var f=parseFloat(localStorage.getItem("bw-font"));if(f>=15&&f<=26)gmFont(f)}catch(e){}</script>' . "\n";
	},
	1
);
add_action(
	'wp_head',
	function () {
		echo '<meta name="color-scheme" content="light">' . "\n"; // the site has one look
		foreach ( array( 'https://fonts.googleapis.com', 'https://fonts.gstatic.com', 'https://cdnjs.cloudflare.com' ) as $i => $h ) {
			echo '<link rel="preconnect" href="' . esc_url( $h ) . '"' . ( $i ? ' crossorigin' : '' ) . '>' . "\n";
		}
	},
	2
);
// ui.css last in <head>, after the stylesheets; then the colours of the inner pages, all from the site's one (inc/palette.php).
add_action(
	'wp_head',
	function () {
		echo '<link rel="stylesheet" href="' . esc_url( TAWHED_URI . '/assets/site/ui.css?ver=' . tawhed_asset_ver( 'assets/site/ui.css' ) ) . '">' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
		echo '<style id="tawhed-palette">' . gm_pages_palette_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- colours checked as #RRGGBB
	},
	999
);
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/*
 * WordPress puts generic words on <body> («page», «search», «tag» …), and the engine's pages use the same words for their
 * own boxes: they get a «wp-» prefix, so no name of the design ever reaches the body.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$generic = array( 'home', 'blog', 'page', 'single', 'archive', 'search', 'search-results', 'search-no-results', 'category', 'tag', 'tax', 'author', 'date', 'paged', 'attachment', 'error404' );
		return array_map( fn( $c ) => in_array( $c, $generic, true ) ? 'wp-' . $c : $c, $classes );
	},
	99
);

// The design is written for right to left, whatever language the site is set to.
add_filter(
	'language_attributes',
	function ( $out ) {
		return is_admin() || false !== strpos( (string) $out, 'dir=' ) ? $out : trim( 'dir="rtl" ' . $out );
	}
);
add_action(
	'admin_notices',
	function () {
		if ( ! is_rtl() && current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-warning"><p>هذا القالب للغة العربية. اجعل لغة الموقع «العربية» من <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">الإعدادات ← عام ← لغة الموقع</a>، لتظهر التواريخ وعبارات ووردبريس بالعربية.</p></div>';
		}
	}
);

add_filter( 'excerpt_length', fn() => 28 );
add_filter( 'excerpt_more', fn() => '…' );
