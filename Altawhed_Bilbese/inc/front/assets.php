<?php
/**
 * Files every public page needs: fonts, icons, the shared design (chrome, hover rules, dark mode),
 * the sheikh names, the dropdown, the share sheet, the persistent audio player, and the site data file.
 * Page-specific CSS and scripts live in each template, exactly as in the approved prototype.
 */

defined( 'ABSPATH' ) || exit;

/*
 * The icons (Tabler Icons, MIT) are the theme's own copy in assets/vendor/tabler (owner's report, 11 Dec 2026: from the
 * outside server they came late): a small font with the icons the theme uses, preloaded at the top of <head> so the
 * browser fetches it at once, and the full font only for an icon outside it.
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
		wp_enqueue_style( 'tawhed-fonts', 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Amiri:wght@400;700&family=Markazi+Text:wght@400;600&family=Noto+Naskh+Arabic:wght@400;600&display=swap', array(), null );
		wp_enqueue_style( 'tawhed-tabler', tawhed_icons_css(), array(), TAWHED_VERSION );
		// Brand icons only (social links): the base file holds the glyph names, brands.min.css the font.
		wp_enqueue_style( 'tawhed-fa', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css', array(), '6.5.2' );
		wp_enqueue_style( 'tawhed-fa-brands', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/brands.min.css', array( 'tawhed-fa' ), '6.5.2' );
		wp_enqueue_style( 'tawhed-chrome', $site . '/chrome.css', array(), $v );
		// ui.css (hover/contrast) and theme-dark.css must come after every page style: printed at the end of <head> (see below).

		$data = tawhed_front_data_file();
		// Site data: a static, cached file (no database work per visit).
		if ( ! empty( $data['inline'] ) ) {
			// The uploads folder could not be written: the same data inside the page.
			wp_register_script( 'tawhed-data', false, array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
			wp_enqueue_script( 'tawhed-data' );
			wp_add_inline_script( 'tawhed-data', $data['inline'] );
		} else {
			wp_enqueue_script( 'tawhed-data', $data['url'], array(), null, false );
		}
		wp_enqueue_script( 'tawhed-sheikhs', $site . '/sheikhs.js', array( 'tawhed-data' ), $v, false );
		wp_enqueue_script( 'tawhed-links', $site . '/links.js', array( 'tawhed-sheikhs' ), $v, false );
		wp_add_inline_script(
			'tawhed-links',
			'window.TAWHED_URLS = ' . wp_json_encode(
				array(
					'home'          => tawhed_url( 'home' ),
					'videos'        => tawhed_url( 'videos' ),
					'audio'         => tawhed_url( 'audio' ),
					'recitations'   => tawhed_url( 'recitations' ),
					'library'       => tawhed_url( 'library' ),
					'books'         => tawhed_url( 'books' ),
					'consultations' => tawhed_url( 'consultations' ),
					'articles'      => tawhed_url( 'articles' ),
					'series'        => tawhed_url( 'series' ),
					'duaat'         => tawhed_url( 'duaat' ),
					'about'         => tawhed_url( 'about' ),
					'ask'           => rest_url( 'tawhed/v1/ask' ),
					'search'        => home_url( '/' ),
				) + ( tawhed_one() ? array() : array( 'magazine' => tawhed_url( 'magazine' ) ) ),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
			) . ';',
			'before'
		);
		// The items' view counts: before every script that prints cards (inc/front/views.php).
		wp_enqueue_script( 'tawhed-views', $site . '/views.js', array( 'tawhed-sheikhs' ), $v, true );
		wp_add_inline_script( 'tawhed-views', 'window.TAWHED_VIEWS=' . wp_json_encode( tawhed_views_config(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';', 'before' );
		wp_enqueue_script( 'tawhed-combo', TAWHED_URI . '/assets/js/combo.js', array(), $v, true );
		// The sheikhs of a section in a row of cards (every section page).
		wp_enqueue_script( 'tawhed-people', $site . '/people.js', array( 'tawhed-sheikhs' ), $v, true );
		// One way of filtering in every section: heading, «مسح التصفية», order, «عرض المزيد».
		wp_enqueue_script( 'tawhed-filters', $site . '/filters.js', array( 'tawhed-combo', 'tawhed-views' ), $v, true );
		// Suggestions on an item's page: same sheikh, same topic, general (every item page).
		wp_enqueue_script( 'tawhed-suggest', $site . '/suggest.js', array( 'tawhed-sheikhs' ), $v, true );
		wp_enqueue_script( 'tawhed-share', $site . '/share.js', array( 'tawhed-links' ), $v, true );
		wp_enqueue_script( 'tawhed-audio', $site . '/audio.js', array( 'tawhed-sheikhs' ), $v, true );
		// The reciter playlist's data: its address only; the file is loaded when the list is opened.
		wp_add_inline_script( 'tawhed-audio', 'window.TAWHED_RECIT_IDX=' . wp_json_encode( (string) ( $data['parts']['recit'] ?? '' ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';window.TAWHED_LESSONS_IDX=' . wp_json_encode( (string) ( $data['parts']['lessons'] ?? '' ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';', 'before' );
		// Live search in the header: its index is loaded only when the search box is clicked.
		wp_enqueue_script( 'tawhed-search', $site . '/search.js', array( 'tawhed-sheikhs' ), $v, true );
		wp_add_inline_script( 'tawhed-search', 'window.TAWHED_SEARCH_IDX=' . wp_json_encode( (string) ( $data['parts']['search'] ?? '' ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';', 'before' );
		// The floating search (footer.php): moves the header's search form into its box, so after search.js.
		wp_enqueue_script( 'tawhed-fsearch', $site . '/fsearch.js', array( 'tawhed-search' ), $v, true );
		// Navigation without reload (the audio player keeps playing): after the shared scripts, before the page scripts.
		wp_enqueue_script( 'tawhed-nav', $site . '/nav.js', array( 'tawhed-links', 'tawhed-combo', 'tawhed-people', 'tawhed-suggest', 'tawhed-share', 'tawhed-audio' ), $v, true );
	}
);

// ui.css and theme-dark.css last in <head>, after the page styles, as in the prototype.
add_action(
	'wp_head',
	function () {
		$site = esc_url( TAWHED_URI . '/assets/site' );
		echo '<link rel="stylesheet" href="' . $site . '/ui.css?ver=' . rawurlencode( tawhed_asset_ver( 'assets/site/ui.css' ) ) . '">' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
		if ( ! tawhed_one() ) {
			echo '<link rel="stylesheet" href="' . $site . '/theme-dark.css?ver=' . rawurlencode( tawhed_asset_ver( 'assets/site/theme-dark.css' ) ) . '">' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
		}
	},
	999
);

// Browser-tab icon for light and dark mode, and the colour scheme.
add_action(
	'wp_head',
	function () {
		$site = esc_url( TAWHED_URI . '/assets/site' );
		// The fonts and icons come from three outside hosts: their connections are opened at once, not one after another.
		echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
		echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>' . "\n";
		echo '<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>' . "\n";
		echo '<meta name="color-scheme" content="' . ( tawhed_one() ? 'light' : 'light dark' ) . '">' . "\n"; // the dark mode: موقع التوحيد only
		// The square icon chosen in «هوية الموقع», else the theme's own (on a sheikh's site only while it has no logo of its own).
		if ( '' !== ( $ic = tawhed_square_icon( 32 ) ) ) {
			echo '<link rel="icon" href="' . esc_url( $ic ) . '" sizes="32x32">' . "\n";
			echo '<link rel="icon" href="' . esc_url( tawhed_square_icon( 192 ) ) . '" sizes="192x192">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . esc_url( tawhed_square_icon( 180 ) ) . '">' . "\n";
		} elseif ( ! tawhed_one() || tawhed_theme_mark() ) {
			echo '<link rel="icon" href="' . $site . '/favicon-light.png" media="(prefers-color-scheme: light)">' . "\n";
			echo '<link rel="icon" href="' . $site . '/favicon-dark.png" media="(prefers-color-scheme: dark)">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . $site . '/apple-touch-icon.png">' . "\n";
		}
	},
	1
);
// WordPress's own site icon would compete with the ones above (the square icon is chosen in «هوية الموقع»).
// On a sheikh's site only its links on the public pages: «هوية الموقع» there still shows it.
if ( tawhed_one() ) {
	add_action( 'wp', fn() => remove_action( 'wp_head', 'wp_site_icon', 99 ) );
} else {
	add_filter( 'get_site_icon_url', '__return_empty_string' );
}

// Nothing from WordPress that the design does not use on the public pages.
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	},
	100
);
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/*
 * WordPress puts generic words on <body> («home», «page», «search», «tag», «author»…), and the design uses the same
 * words for its own boxes. On the home page the body itself took the design's «.home» rule (a grid with 8px gaps)
 * and every part of the header and the footer came apart; «.page», «.search», «.tag» did the same on their pages.
 * WordPress's words get a «wp-» prefix on the public pages, so no name of the design can ever reach the body.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$generic = array( 'home', 'blog', 'page', 'single', 'archive', 'search', 'search-results', 'search-no-results', 'category', 'tag', 'tax', 'author', 'date', 'paged', 'attachment', 'error404' );
		return array_map( fn( $c ) => in_array( $c, $generic, true ) ? 'wp-' . $c : $c, $classes );
	},
	99
);
