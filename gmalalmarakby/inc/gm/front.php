<?php
/**
 * The public pages: this site's styles and scripts over the parent's, the topics (/tpc/<number>/), the original's
 * addresses, the titles. The inner pages are the parent's own templates; assets/site/inner.css and fit.js dress them in
 * this site's look, so every change of theirs in the parent arrives here by itself.
 */

defined( 'ABSPATH' ) || exit;

function gm_js_values( $values ) {
	$out = '';
	foreach ( $values as $k => $v ) {
		$out .= 'window.' . $k . '=' . wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . ';';
	}
	return $out;
}

/* ---------- styles and scripts ---------- */

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_dequeue_style( 'tawhed-fonts' );
		wp_dequeue_script( 'tawhed-fsearch' ); // the parent's floating search: the header here stays in view, with its own
		wp_enqueue_style( 'gm-fonts', 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'gm-inner', GM_URI . '/assets/site/inner.css', array( 'tawhed-chrome' ), gm_asset_ver( 'assets/site/inner.css' ) );
		wp_enqueue_style( 'gm-style', get_stylesheet_uri(), array( 'gm-fonts', 'gm-inner' ), gm_asset_ver( 'style.css' ) );
		wp_add_inline_style( 'gm-style', ':root{--accent:' . gm_accent() . '}' );
		wp_enqueue_script( 'gm-main', GM_URI . '/assets/site/main.js', array( 'tawhed-nav' ), gm_asset_ver( 'assets/site/main.js' ), true );
		wp_add_inline_script( 'gm-main', gm_js_values( array( 'GM' => array( 'search' => array( 'endpoint' => rest_url( 'tawhed/v1/live-search' ), 'home' => home_url( '/' ), 'min' => GM_SEARCH_MIN ) ) ) ), 'before' );
		// Vimeo's player for the parent's video and series pages (the address of its frame, or '').
		wp_add_inline_script( 'tawhed-links', 'window.TawhedEmbed=function(u,auto){var m=/^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/|channels\/[\w-]+\/|groups\/[\w-]+\/videos\/)?(\d{5,12})(?:\/([0-9a-f]{6,20}))?(?:[\/?#]|$)/i.exec(u||"");return m?"https://player.vimeo.com/video/"+m[1]+"?dnt=1"+(m[2]?"&h="+m[2]:"")+(auto?"&autoplay=1":""):""};' );
		if ( wp_style_is( 'tawhed-adminbar', 'enqueued' ) ) { // the editors' bar keeps its own look and letters
			wp_enqueue_style( 'tawhed-fonts-bar', 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
			wp_add_inline_style( 'tawhed-adminbar', str_replace( ':root{', '.tab-bar{', tawhed_palette_css() ) );
		}
	},
	20 // after the parent's
);
// The parent's pages have no use for WordPress's block styles; this site's articles, pages and widgets do.
add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wp-block-library', 'global-styles', 'classic-theme-styles' ) as $h ) {
			wp_enqueue_style( $h );
		}
	},
	101
);

// The visitor's font size before the page is drawn, so nothing jumps: --gfs for the home page, header and footer (as in the
// original), --fz for the inner pages, whose sizes are many and small: they grow and shrink by two thirds of it.
add_action(
	'wp_head',
	function () {
		echo '<script>window.gmFont=function(f){var s=document.documentElement.style;s.setProperty("--gfs",f+"px");s.setProperty("--fz",(1.06*(1+(f/18-1)*.67)).toFixed(3))};try{var f=parseFloat(localStorage.getItem("bw-font"));if(f>=15&&f<=26)gmFont(f)}catch(e){}</script>' . "\n";
	},
	1
);
// Last in <head>: the inner pages' colours, all from the site's one (after the parent's at 1000), then its letters and sizes.
add_action(
	'wp_head',
	function () {
		echo '<style id="gm-palette">' . gm_pages_palette_css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- colours checked as #RRGGBB
		echo '<script src="' . esc_url( GM_URI . '/assets/site/fit.js?ver=' . gm_asset_ver( 'assets/site/fit.js' ) ) . '"></script>' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources -- before the page is drawn
	},
	1001
);

/** What the pages' scripts know from the first moment and for the whole visit (header.php; nav.js keeps these). */
function gm_head_values() {
	$sk = tawhed_site_sheikh_id() ? get_term( tawhed_site_sheikh_id(), 'tawhed_sheikh' ) : null;
	return gm_js_values(
		array(
			'TAWHED_SITE'   => get_bloginfo( 'name' ),
			'TAWHED_ONE'    => true, // one sheikh's site: no rows, filters or names of sheikhs on the cards
			'TAWHED_NUM'    => tawhed_numbers(),
			'TAWHED_MSH'    => tawhed_msh_label(),
			'TAWHED_SHEIKH' => $sk && ! is_wp_error( $sk ) ? tawhed_sheikh_fullname( $sk ) : '',
		)
	);
}

add_filter( 'body_class', fn( $c ) => is_front_page() && ! tawhed_known_page() ? array_merge( $c, array( 'no-suggest' ) ) : $c );
// The design is written for right to left, whatever language the site is set to.
add_filter( 'language_attributes', fn( $out ) => is_admin() || false !== strpos( (string) $out, 'dir=' ) ? $out : trim( 'dir="rtl" ' . $out ) );
add_filter( 'excerpt_length', fn() => 28 );
add_filter( 'excerpt_more', fn() => '…' );

/** Which menu item the page belongs to, or ''. */
function gm_current_key() {
	$page = tawhed_known_page();
	if ( $page ) {
		return array( 'series-index' => 'series', 'about' => 'about', 'season' => 'seasons' )[ $page ] ?? '';
	}
	if ( is_search() || is_404() ) {
		return '';
	}
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_tax( array( 'tawhed_series', 'lecture_series' ) ) ) {
		return 'series';
	}
	$map = array( 'video' => 'videos', 'audio' => 'audio', 'recitation' => 'recitations', 'book' => 'books', 'consult' => 'consult', 'article' => 'articles', 'msh' => 'msh' );
	if ( is_home() || is_category() || is_tag() ) {
		return 'articles';
	}
	if ( is_tax() ) {
		foreach ( tawhed_sections() as $k => $s ) {
			if ( $s['cat'] && is_tax( $s['cat'][0] ) ) {
				return $map[ $k ] ?? '';
			}
		}
		return '';
	}
	if ( is_post_type_archive() || is_singular() ) {
		$type = is_singular() ? get_post_type() : get_query_var( 'post_type' );
		return $map[ gm_key( (string) ( is_array( $type ) ? reset( $type ) : $type ) ) ] ?? '';
	}
	return '';
}

/* ---------- the topics: /tpc/12/ (templates/topic.php, gm_topic_current()) ---------- */

add_action(
	'init',
	function () {
		add_rewrite_rule( '^tpc/([0-9]+)(?:/page/([0-9]+))?/?$', 'index.php?tawhed_page=topic&gm_tpc=$matches[1]&paged=$matches[2]', 'top' );
		// The parent writes the rules once per version of its own. A new version of this theme asks it for one more time.
		if ( get_option( 'gm_rewrite_version' ) !== GM_VERSION ) {
			delete_option( 'tawhed_rewrite_version' );
			add_action( 'wp_loaded', fn() => update_option( 'gm_rewrite_version', GM_VERSION ), 21 ); // after the parent's own mark
		}
	},
	15 // before the parent's (20)
);
add_action( 'switch_theme', fn() => delete_option( 'gm_rewrite_version' ) );
add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'gm_tpc' ) ) );
// A known page only while there is such a topic. «الدعاة» and a sheikh's audio page do not exist here; the parent leads them home.
add_filter( 'tawhed_pages', fn( $p ) => 'topic' === get_query_var( 'tawhed_page' ) && gm_topic_current() ? array_merge( $p, array( 'topic' ) ) : $p );
// A page number past a topic's last is not found.
add_filter( 'pre_handle_404', fn( $pre, $q ) => 'topic' === tawhed_known_page() && $q->is_paged() && ! $q->posts ? false : $pre, 11, 2 );

add_action(
	'template_redirect',
	function () {
		// A static page set for WordPress's posts (the original's «المقالات») leads to the articles' list, which shows them all.
		if ( is_home() && ! is_front_page() && ! tawhed_known_page() && ! is_feed() ) {
			$to = tawhed_url( 'articles' );
			$n  = (int) get_query_var( 'paged' );
			if ( $to ) {
				wp_safe_redirect( $n > 1 && tawhed_pretty_links() ? trailingslashit( $to ) . 'page/' . $n . '/' : $to, 301 );
				exit;
			}
		}
		// Every topic has one address, whichever of its categories it was opened by.
		$t = 'topic' === tawhed_known_page() ? gm_topic_current() : null;
		if ( $t && $t->id !== (int) $t->terms[0]->term_id ) {
			wp_safe_redirect( $t->url, 301 );
			exit;
		}
	},
	1
);
// A category of WordPress's own, moved with its articles (inc/gm/migrate.php), once no article is left in it.
add_action(
	'template_redirect',
	function () {
		$to = is_category() && ! gm_legacy_left( 'post' ) ? gm_term_target( get_queried_object_id() ) : '';
		if ( $to ) {
			wp_safe_redirect( $to, 301 );
			exit;
		}
	},
	11 // after the parent's own places for a category
);

add_filter(
	'document_title_parts',
	function ( $parts ) {
		$page = tawhed_known_page();
		if ( 'series-index' === $page ) {
			$parts['title'] = 'السلاسل العلمية';
		} elseif ( 'topic' === $page ) {
			$parts['title'] = gm_topic_current()->name;
		}
		return $parts;
	},
	11
);

/* ---------- the original theme's addresses ---------- */

/**
 * Where a former address leads now, or '' (then WordPress goes on: an original item not moved yet keeps its address).
 * First the original's (/audio/, /videos/, /fatwas/, /books/, their items by name, /series/x/, /topic/x/), then what the
 * parent says ($to).
 */
add_filter(
	'tawhed_old_link',
	function ( $to, $request ) {
		$path  = trim( rawurldecode( (string) $request ), '/' );
		$paged = '';
		if ( preg_match( '#^(.*?)/page/(\d+)$#', $path, $m ) ) {
			$path  = $m[1];
			$paged = 'page/' . $m[2] . '/';
		}
		$items = array( 'audio' => 'tawhed_audio', 'videos' => 'tawhed_video', 'fatwas' => 'tawhed_consult', 'books' => 'tawhed_book', // the original's
			'video' => 'tawhed_video', 'audio-item' => 'tawhed_audio', 'recitation' => 'tawhed_recitation', 'book' => 'tawhed_book', 'consultation' => 'tawhed_consult', 'article' => 'tawhed_article' );
		if ( preg_match( '#^(' . implode( '|', array_keys( $items ) ) . ')/([^/]+)$#u', $path, $m ) ) {
			$type = $items[ $m[1] ];
			$p    = get_page_by_path( sanitize_title( $m[2] ), OBJECT, $type ); // a name first: a lesson may be named «12»
			$p    = $p ?: ( ctype_digit( $m[2] ) ? get_post( (int) $m[2] ) : null );
			return ( $p && $p->post_type === $type && 'publish' === $p->post_status ) ? (string) get_permalink( $p ) : '';
		}
		// The original's series and topics, by name, with their parents' names before them.
		if ( preg_match( '#^(series|topic)/(?:[^/]+/)*([^/]+)$#u', $path, $m ) ) {
			$tax = 'series' === $m[1] ? 'lecture_series' : 'topic';
			$new = gm_term_target_by_slug( $tax, sanitize_title( $m[2] ) );
			if ( $new || taxonomy_exists( $tax ) ) {
				return $new ? trailingslashit( $new ) . $paged : '';
			}
			return $to;
		}
		if ( preg_match( '#^(?:sheikh|shk|duaat)(?:/.*)?$#u', $path ) ) {
			return 'duaat' === $path && get_page_by_path( $path ) ? '' : home_url( '/' ); // one sheikh's site
		}
		$pages = array( 'audio' => 'audio', 'videos' => 'videos', 'fatwas' => 'consultations', 'books' => 'books' );
		if ( isset( $pages[ $path ] ) ) {
			return trailingslashit( tawhed_url( $pages[ $path ] ) ) . $paged;
		}
		return $to && '' !== $path && get_page_by_path( $path ) ? '' : $to; // a WordPress page of the site's own at that address stays
	},
	10,
	2
);

/* ---------- a series that holds books ---------- */

add_action(
	'tawhed_after_series',
	function ( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		$all   = array_map( 'get_post', gm_series_ids( $term ) );
		$books = array_values( array_filter( $all, fn( $p ) => 'book' === gm_key( $p ) ) );
		if ( ! $books ) {
			return;
		}
		if ( count( $books ) === count( $all ) ) { // the parts of one book: no player
			echo '<style>.slay{display:none!important}</style><div class="lhead"><h1>' . esc_html( $term->name ) . '</h1></div>';
		} else {
			echo '<h2 class="sec-h"><i class="ti ti-books"></i>كتب السلسلة</h2>';
		}
		echo '<div class="gm-sbooks">';
		foreach ( $books as $b ) {
			$img = tawhed_post_img( $b );
			echo '<a href="' . esc_url( get_permalink( $b ) ) . '"><span class="im">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '<i class="ti ti-book"></i>' ) . '</span><b>' . esc_html( tawhed_data_title( $b ) ) . '</b></a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped here
		}
		echo '</div>';
	}
);
