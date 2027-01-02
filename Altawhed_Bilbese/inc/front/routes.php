<?php
/**
 * Public URLs and the pages that are not a post type archive:
 *   /library/                المكتبة: its three sections الكتب، المقالات، المجلة (templates/library.php)
 *   /platform/               المنصة العلمية: all series by specialty (templates/series-index.php); /series/ leads here
 *   /duaat/                  the sheikhs           (templates/duaat.php)
 *   /sheikh/{slug}/          one sheikh            (taxonomy-tawhed_sheikh.php)
 *   /sheikh/{slug}/audio/    one sheikh's audio    (templates/sheikh-audio.php)
 *   /series/{slug}/          one series            (taxonomy-tawhed_series.php)
 *   /about/                  «عن الجمعية», a page of its own (templates/about.php; before, a window)
 *   /?tawhed_embed=about     the same alone, as the window had it: an old link opened in the browser leads to /about/
 * Section archives and single items come from the post types (inc/content-model.php).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$flush = get_option( 'tawhed_rewrite_version' ) !== TAWHED_VERSION . '-links5';
		if ( $flush ) {
			tawhed_about_slug_check();
		}
		add_rewrite_tag( '%tawhed_page%', '([a-z-]+)' );
		add_rewrite_rule( '^plt/?$', 'index.php?tawhed_page=series-index', 'top' );
		add_rewrite_rule( '^lib/?$', 'index.php?tawhed_page=library', 'top' );
		add_rewrite_rule( '^' . tawhed_about_slug() . '/?$', 'index.php?tawhed_page=about', 'top' );
		add_rewrite_rule( '^shk/?$', 'index.php?tawhed_page=duaat', 'top' );
		add_rewrite_rule( '^shk/([^/]+)/aud/?$', 'index.php?tawhed_sheikh=$matches[1]&tawhed_page=sheikh-audio', 'top' );
		// A section's category: /vid/c8/ (and its pages /vid/c8/page/2/). The number is read in inc/front/permalinks.php.
		foreach ( tawhed_sections() as $tawhed_s ) {
			if ( $tawhed_s['cat'] ) {
				add_rewrite_rule( '^' . $tawhed_s['archive'] . '/c([0-9]+)(?:/page/([0-9]+))?/?$', 'index.php?' . $tawhed_s['cat'][0] . '=$matches[1]&paged=$matches[2]', 'top' );
			}
		}
		// Rewrite rules change with the theme version (and with this list): flushed once, never on every request.
		if ( $flush ) {
			flush_rewrite_rules( false );
			// Marked when done: WordPress writes the rules on wp_loaded (10), so a request that stops before it leaves them to the next.
			add_action( 'wp_loaded', fn() => update_option( 'tawhed_rewrite_version', TAWHED_VERSION . '-links5' ), 20 );
		}
	},
	20
);
add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'tawhed_page', 'tawhed_embed', 'tawhed_mlf' ) ) );

/**
 * The address of the theme's «about» page: /about/, unless the site already has a WordPress page at /about/ (security
 * review, 12 Dec 2026: the theme's rule came first and hid it), then /tawhed-about/. Decided when the rules are written,
 * and again when a page is saved or removed.
 */
function tawhed_about_slug() {
	return 'tawhed-about' === get_option( 'tawhed_about_slug' ) ? 'tawhed-about' : 'about';
}
function tawhed_about_slug_check() {
	global $wpdb;
	// Asked of the database itself: during a deletion WordPress's cache still holds the page.
	$page = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_name = 'about' AND post_parent = 0 AND post_status = 'publish' LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$want = $page ? 'tawhed-about' : 'about'; // a published page only
	if ( tawhed_about_slug() !== $want ) {
		update_option( 'tawhed_about_slug', $want, true );
		delete_option( 'tawhed_rewrite_version' ); // the rules are written again on the next request
	}
}
add_action( 'save_post_page', 'tawhed_about_slug_check' );
add_action( 'trashed_post', 'tawhed_about_slug_check' );
add_action( 'untrashed_post', 'tawhed_about_slug_check' );
add_action( 'deleted_post', 'tawhed_about_slug_check' );

// One audio item or one recitation has no page of its own in the approved design: it opens where it is listened to.
//  - a lesson of a series → the series page on that lesson (?a=, the post);
//  - a single lecture → its sheikh's audio page, single lectures tab, with the lecture marked (?play=);
//  - a recitation → the recitations page with its reciter chosen and the recitation marked (?play=).
add_action(
	'template_redirect',
	function () {
		if ( is_singular( 'tawhed_audio' ) ) {
			$id     = get_queried_object_id();
			$series = get_the_terms( $id, 'tawhed_series' );
			$slink  = $series && ! is_wp_error( $series ) ? get_term_link( $series[0] ) : '';
			if ( $slink && ! is_wp_error( $slink ) ) {
				// By the post itself (?a=): the series page may number its lessons differently from the stored order (a series
				// numbered only in part goes by date). ?n= stays for links shared before.
				$n = (int) get_post_meta( $id, 'tawhed_series_order', true );
				wp_safe_redirect( add_query_arg( $n ? array( 'a' => $id, 'n' => $n ) : array( 'a' => $id ), $slink ), 302 );
				exit;
			}
			$sheikhs = get_the_terms( $id, 'tawhed_sheikh' );
			if ( $sheikhs && ! is_wp_error( $sheikhs ) && ! is_wp_error( get_term_link( $sheikhs[0] ) ) ) {
				wp_safe_redirect( add_query_arg( 'play', 'a' . $id, tawhed_sheikh_audio_url( $sheikhs[0] ) ), 302 );
				exit;
			}
			wp_safe_redirect( add_query_arg( 'play', 'a' . $id, tawhed_url( 'audio' ) ), 302 );
			exit;
		}
		if ( is_singular( 'tawhed_recitation' ) ) {
			wp_safe_redirect( add_query_arg( 'play', 'r' . get_queried_object_id(), tawhed_url( 'recitations' ) ), 302 );
			exit;
		}
	}
);

add_filter(
	'template_include',
	function ( $template ) {
		// Only the theme's own pages: the value can come straight from the address (?tawhed_page=…), so it is never
		// used to build a file path.
		$page = tawhed_known_page();
		if ( $page ) {
			status_header( 200 );
			return get_theme_file_path( 'templates/' . $page . '.php' ); // a child theme's own, else this theme's
		}
		if ( 'about' === get_query_var( 'tawhed_embed' ) ) {
			header( 'Vary: Sec-Fetch-Dest' ); // two answers to one address: a page cache must keep them apart
			// The old window's address: inside a frame (an old page still open) it is shown as before; opened in the
			// browser (a shared or saved link) it leads to the page.
			if ( 'iframe' !== strtolower( (string) ( $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				wp_safe_redirect( tawhed_url( 'about' ), 302 ); // not 301: browsers keep a 301 for good, whatever the header
				exit;
			}
			return TAWHED_DIR . '/templates/embed-about.php';
		}
		return $template;
	}
);
// Search: the site's items and pages only. The old posts stay in the database untouched, but their items now live in the
// new sections, so they are not listed twice.
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post_type', array_merge( array_map( fn( $s ) => $s['type'], array_values( tawhed_sections() ) ), array( 'page' ) ) );
		}
	}
);

// Old links keep working: an old post that was moved into a section leads to its new page; an old category leads to the
// section, sheikh or series it was linked to by the import. The old post itself is never changed or removed.
add_action(
	'template_redirect',
	function () {
		if ( is_singular( 'post' ) ) {
			$new = get_posts(
				array(
					'post_type'      => array_map( fn( $s ) => $s['type'], array_values( tawhed_sections() ) ),
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array( array( 'key' => 'tawhed_source_id', 'value' => (string) get_queried_object_id() ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			if ( $new ) {
				wp_safe_redirect( get_permalink( $new[0] ), 301 );
				exit;
			}
			// A magazine year page of the old site became one item per issue (old id × 1000 + row): it leads to the
			// magazine's page (before, it stayed on the old post).
			$base   = get_queried_object_id() * 1000;
			$issues = get_posts(
				array(
					'post_type'      => 'tawhed_magazine',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => array( array( 'key' => 'tawhed_source_id', 'value' => array( $base + 1, $base + 999 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			if ( $issues ) {
				wp_safe_redirect( tawhed_url( 'magazine' ), 301 );
				exit;
			}
		}
		if ( is_category() ) {
			$row = ( (array) get_option( 'tawhed_import_mapping', array() ) )[ get_queried_object_id() ] ?? null;
			$to  = '';
			if ( is_array( $row ) ) {
				if ( 'section' === $row['role'] && $row['section'] ) {
					$s  = tawhed_sections()[ $row['section'] ] ?? null;
					$to = $row['cat'] && $s && $s['cat'] ? get_term_link( (int) $row['cat'], $s['cat'][0] ) : ( $s ? get_post_type_archive_link( $s['type'] ) : '' );
				} elseif ( 'sheikh' === $row['role'] && $row['sheikh'] ) {
					$to = get_term_link( (int) $row['sheikh'], 'tawhed_sheikh' );
				} elseif ( 'series' === $row['role'] && $row['series'] ) {
					$to = get_term_link( (int) $row['series'], 'tawhed_series' );
				}
			}
			if ( $to && ! is_wp_error( $to ) ) {
				wp_safe_redirect( $to, 301 );
				exit;
			}
		}
	}
);

// WordPress marks the search results page with the body class «search», which is also the header search box's class:
// the whole page would take the box's look. The page keeps «search-results» only.
add_filter( 'body_class', fn( $classes ) => array_values( array_diff( $classes, array( 'search' ) ) ) );

// Browser-tab titles of the pages that are not a post type archive.
add_filter(
	'document_title_parts',
	function ( $parts ) {
		$page   = tawhed_known_page();
		$titles = array( 'series-index' => tawhed_series_word(), 'duaat' => 'الدعاة', 'library' => 'المكتبة', 'about' => tawhed_about_label() );
		if ( is_search() ) {
			$parts['title'] = 'نتائج البحث عن «' . get_search_query() . '»';
		} elseif ( is_404() ) {
			$parts['title'] = 'الصفحة غير موجودة';
		} elseif ( isset( $titles[ $page ] ) ) {
			$parts['title'] = $titles[ $page ];
		} elseif ( 'season' === $page ) {
			$parts['title'] = tawhed_season_current() ? 'ملف ' . tawhed_season_current()->name : 'ملفات المواسم';
		} elseif ( 'sheikh-audio' === $page ) {
			$t = get_term_by( 'slug', get_query_var( 'tawhed_sheikh' ), 'tawhed_sheikh' );
			$parts['title'] = ( $t ? tawhed_sheikh_display( $t ) . ' – ' : '' ) . 'صوتيات';
		}
		// These pages are read by WordPress as the front page, which leaves the site's name out: put it back, as on every page.
		if ( $page ) {
			unset( $parts['tagline'] );
			$parts['site'] = get_bloginfo( 'name' );
		}
		return $parts;
	}
);
/**
 * The theme's own page asked for (library, series-index, duaat, sheikh-audio), or '' for anything else.
 * A sheikh's audio page exists only for a sheikh that exists.
 */
function tawhed_known_page() {
	$page = (string) get_query_var( 'tawhed_page' );
	if ( ! in_array( $page, (array) apply_filters( 'tawhed_pages', array( 'library', 'series-index', 'duaat', 'sheikh-audio', 'about', 'season' ) ), true ) ) {
		return '';
	}
	// Only at its own address (/lib/, /shk/20/aud/…) or at the site's root with the query form; any other address
	// with ?tawhed_page= added is not found, not a second copy of the page.
	global $wp;
	if ( $wp && '' !== (string) $wp->request && false === strpos( (string) $wp->matched_query, 'tawhed_page=' ) ) {
		return '';
	}
	if ( 'sheikh-audio' === $page && ! get_term_by( 'slug', (string) get_query_var( 'tawhed_sheikh' ), 'tawhed_sheikh' ) ) {
		return '';
	}
	// «ملفات المواسم» (inc/seasons.php): /mlf/ while a file is shown, /mlf/<slug>/ one that exists.
	if ( 'season' === $page ) {
		$slug = (string) get_query_var( 'tawhed_mlf' );
		if ( '' === $slug ? ! tawhed_season_any_shown() : ! tawhed_season_current() ) {
			return '';
		}
	}
	return $page;
}
// The routes above are not 404s (only those: anything else asked for this way is a real «not found»).
add_filter( 'pre_handle_404', fn( $pre ) => tawhed_known_page() ? true : $pre );

/** URL of a fixed page of the site. */
function tawhed_url( $key ) {
	// With WordPress's «Plain» permalinks the short addresses cannot work: the same pages by their query (always work).
	$pretty = '' !== (string) get_option( 'permalink_structure' );
	$page   = fn( $slug, $p ) => $pretty ? home_url( '/' . $slug . '/' ) : add_query_arg( 'tawhed_page', $p, home_url( '/' ) );
	$map    = array(
		'home'          => home_url( '/' ),
		'videos'        => get_post_type_archive_link( 'tawhed_video' ),
		'audio'         => get_post_type_archive_link( 'tawhed_audio' ),
		'recitations'   => get_post_type_archive_link( 'tawhed_recitation' ),
		'library'       => $page( 'lib', 'library' ),
		'books'         => get_post_type_archive_link( 'tawhed_book' ),
		'consultations' => get_post_type_archive_link( 'tawhed_consult' ),
		'magazine'      => get_post_type_archive_link( 'tawhed_magazine' ),
		'articles'      => get_post_type_archive_link( 'tawhed_article' ),
		'msh'           => post_type_exists( 'tawhed_msh' ) ? get_post_type_archive_link( 'tawhed_msh' ) : '',
		'series'        => $page( 'plt', 'series-index' ),
		'duaat'         => $page( 'shk', 'duaat' ),
		'about'         => $page( tawhed_about_slug(), 'about' ),
	);
	return $map[ $key ] ?? home_url( '/' );
}

/** Which menu key the current page belongs to (for the highlighted menu item). */
function tawhed_current_key() {
	$page = get_query_var( 'tawhed_page' );
	if ( 'series-index' === $page ) {
		return 'series';
	}
	if ( 'library' === $page ) {
		return 'library';
	}
	if ( 'about' === $page ) {
		return 'about';
	}
	if ( is_tax( 'tawhed_book_cat' ) ) {
		return 'books';
	}
	if ( is_tax( 'tawhed_article_cat' ) ) {
		return 'articles';
	}
	if ( is_tax( 'tawhed_msh_cat' ) ) {
		return 'msh';
	}
	if ( 'duaat' === $page || 'sheikh-audio' === $page || is_tax( 'tawhed_sheikh' ) ) {
		return 'duaat';
	}
	if ( is_tax( 'tawhed_series' ) ) {
		return 'series';
	}
	if ( is_front_page() ) {
		return 'home';
	}
	// Search results and «not found» belong to no section (the first result's type lit «مرئيات» on every search).
	if ( is_search() || is_404() ) {
		return '';
	}
	$type = get_post_type() ?: get_query_var( 'post_type' );
	$map  = array(
		'tawhed_video'      => 'videos',
		'tawhed_audio'      => 'audio',
		'tawhed_recitation' => 'recitations',
		'tawhed_book'       => 'books', // each of المكتبة's three sections is its own menu item since 0.6.8
		'tawhed_consult'    => 'consultations',
		'tawhed_magazine'   => 'magazine',
		'tawhed_article'    => 'articles',
		'tawhed_msh'        => 'msh',
	);
	return $map[ is_array( $type ) ? reset( $type ) : $type ] ?? '';
}

/**
 * The top menu: from «إعدادات الموقع» when set, otherwise the agreed default.
 * Each item: [key, label, url]. A section with no published items is not shown (nothing empty is shown).
 */
function tawhed_menu_items() {
	$default = array(
		array( 'home', 'الرئيسية' ),
		array( 'recitations', 'تلاوات' ),
		array( 'videos', 'مرئيات' ),
		array( 'audio', 'صوتيات' ),
		array( 'library', 'المكتبة' ),
		array( 'consultations', 'استشارات' ),
		array( 'duaat', 'الدعاة' ),
		array( 'series', tawhed_one() ? 'السلاسل' : 'المنصة' ),
	);
	if ( tawhed_one() ) {
		$default = array_filter( $default, fn( $d ) => 'duaat' !== $d[0] ); // one sheikh's site: no «الدعاة» page
	}
	$items = array();
	// The menu saved on «واجهة الموقع ← الرئيسية والقائمة» (inc/admin/manage.php); its keys «library» and «consult» are
	// this file's «books» and «consultations».
	$alias = array( 'consult' => 'consultations' );
	$saved = function_exists( 'tawhed_get_menu_items' ) && get_option( 'tawhed_site' ) ? tawhed_get_menu_items() : array();
	if ( $saved ) {
		foreach ( $saved as $m ) {
			$key     = $alias[ $m['key'] ] ?? $m['key'];
			if ( 'duaat' === $key && tawhed_one() ) {
				continue; // one sheikh's site: no «الدعاة» page
			}
			$items[] = array( $key, $m['label'], $m['url'] ?: tawhed_url( $key ) );
		}
	} else {
		foreach ( $default as list( $key, $label ) ) {
			$items[] = array( $key, $label, tawhed_url( $key ) );
		}
	}
	// 0.6.8 (owner's request): المكتبة is not a menu item any more; its three sections take its place in the menu
	// itself (the page /lib/ stays for old links).
	// Order agreed with the owner: …، كتب، مقالات، استشارات، مجلة التوحيد، … (the magazine right after the consultations,
	// or in المكتبة's place when the consultations are not in the menu).
	$flat     = array();
	$magazine = tawhed_one() ? null : array( 'magazine', 'مجلة التوحيد', tawhed_url( 'magazine' ) );
	$has_lib  = in_array( 'library', array_column( $items, 0 ), true );
	$has_ask  = in_array( 'consultations', array_column( $items, 0 ), true );
	foreach ( $items as $it ) {
		if ( 'library' === $it[0] ) {
			$flat[] = array( 'books', 'كتب', tawhed_url( 'books' ) );
			$flat[] = array( 'articles', 'مقالات', tawhed_url( 'articles' ) );
			if ( $magazine && ! $has_ask ) {
				$flat[] = $magazine;
			}
		} else {
			$flat[] = $it;
			if ( $magazine && 'consultations' === $it[0] && $has_lib ) {
				$flat[] = $magazine;
			}
		}
		// «بقلم المشرف» right after the articles, while it is on (and once it has an item: see the filter below).
		if ( in_array( $it[0], array( 'library', 'articles' ), true ) && post_type_exists( 'tawhed_msh' ) && ! in_array( 'msh', array_column( $flat, 0 ), true ) ) {
			$flat[] = array( 'msh', 'بقلم المشرف', tawhed_url( 'msh' ) );
		}
	}
	$items    = $flat;
	$type_of = array( 'recitations' => 'tawhed_recitation', 'videos' => 'tawhed_video', 'audio' => 'tawhed_audio', 'books' => 'tawhed_book', 'consultations' => 'tawhed_consult', 'magazine' => 'tawhed_magazine', 'articles' => 'tawhed_article', 'msh' => 'tawhed_msh' );
	return array_values(
		array_filter(
			$items,
			function ( $it ) use ( $type_of ) {
				if ( isset( $type_of[ $it[0] ] ) ) {
					$c = wp_count_posts( $type_of[ $it[0] ] );
					return $c && $c->publish > 0;
				}
				// الدعاة and المنصة: shown once a sheikh / a series has published items.
				if ( 'duaat' === $it[0] || 'series' === $it[0] ) {
					$terms = get_terms( array( 'taxonomy' => 'duaat' === $it[0] ? 'tawhed_sheikh' : 'tawhed_series', 'hide_empty' => true, 'number' => 1, 'fields' => 'ids' ) );
					return ! is_wp_error( $terms ) && ! empty( $terms );
				}
				if ( 'library' === $it[0] ) { // shown when any of its sections has something
					foreach ( tawhed_one() ? array( 'tawhed_book', 'tawhed_article' ) : array( 'tawhed_book', 'tawhed_article', 'tawhed_magazine' ) as $t ) {
						$c = wp_count_posts( $t );
						if ( $c && $c->publish > 0 ) {
							return true;
						}
					}
					return false;
				}
				if ( 'series' === $it[0] ) {
					return (int) wp_count_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => true ) ) > 0;
				}
				return true;
			}
		)
	);
}

/** Social links from «إعدادات الموقع»: [icon class, label, url]; empty ones are hidden. */
function tawhed_social_links() {
	$site  = function_exists( 'tawhed_get_site_settings' ) ? tawhed_get_site_settings() : get_option( 'tawhed_site' );
	$saved = is_array( $site ) && isset( $site['social'] ) && is_array( $site['social'] ) ? $site['social'] : array();
	$known = array(
		'facebook'   => array( 'fa-facebook', 'فيسبوك' ),
		'youtube'    => array( 'fa-youtube', 'يوتيوب' ),
		'telegram'   => array( 'fa-telegram', 'تليجرام' ),
		'whatsapp'   => array( 'fa-whatsapp', 'واتساب' ),
		'x'          => array( 'fa-x-twitter', 'إكس' ),
		'instagram'  => array( 'fa-instagram', 'إنستجرام' ),
		'tiktok'     => array( 'fa-tiktok', 'تيك توك' ),
		'soundcloud' => array( 'fa-soundcloud', 'ساوند كلاود' ),
	);
	$out = array();
	foreach ( $known as $k => list( $icon, $label ) ) {
		$url = $saved[ $k ] ?? '';
		if ( is_string( $url ) && $url ) {
			$out[] = array( $icon, $label, $url );
		}
	}
	return $out;
}

/**
 * The same accounts as the floating suggestion shows them, one at a time (assets/site/install.js; owner, 2 Jan 2027):
 * { k: its name, i: icon, u: address, w: the small line, t: the title }.
 */
function tawhed_social_picks() {
	$say = array(
		'fa-facebook'   => 'صفحتنا على فيسبوك',
		'fa-youtube'    => 'قناتنا على يوتيوب',
		'fa-telegram'   => 'قناتنا على تليجرام',
		'fa-x-twitter'  => 'حسابنا على إكس',
		'fa-instagram'  => 'حسابنا على إنستجرام',
		'fa-tiktok'     => 'حسابنا على تيك توك',
		'fa-soundcloud' => 'حسابنا على ساوند كلاود',
	);
	$out = array();
	foreach ( tawhed_social_links() as list( $icon, $label, $url ) ) {
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' === $url ) {
			continue;
		}
		$why   = 'تابعنا';
		$title = $say[ $icon ] ?? 'صفحتنا على ' . $label;
		if ( 'fa-whatsapp' === $icon ) { // a channel, a group, or a number to write to
			$channel = false !== stripos( $url, '/channel/' );
			$group   = false !== stripos( $url, 'chat.whatsapp.com' );
			$title   = $channel ? 'قناتنا على واتساب' : ( $group ? 'مجموعتنا على واتساب' : 'راسلنا على واتساب' );
			$why     = $channel || $group ? $why : 'تواصل معنا';
		}
		$out[] = array( 'k' => substr( $icon, 3 ), 'i' => $icon, 'u' => $url, 'w' => $why, 't' => $title );
	}
	return $out;
}

/** A sheikh's audio page: /shk/20/aud/, or by its query with «Plain» permalinks. */
function tawhed_sheikh_audio_url( $term ) {
	$term = is_object( $term ) ? $term : get_term( (int) $term, 'tawhed_sheikh' );
	if ( ! $term || is_wp_error( $term ) ) {
		return tawhed_url( 'audio' );
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		return add_query_arg( array( 'tawhed_sheikh' => $term->slug, 'tawhed_page' => 'sheikh-audio' ), home_url( '/' ) );
	}
	return trailingslashit( get_term_link( $term ) ) . 'aud/';
}

/*
 * One sheikh's site (sheikh_altawhed): no «الدعاة» page and no sheikh pages. Their addresses (from the old site, a
 * shared link) are not lost: a sheikh's audio page leads to the audio section, the others to the home page.
 */
add_action(
	'template_redirect',
	function () {
		if ( ! tawhed_one() ) {
			return;
		}
		$page = tawhed_known_page();
		if ( 'sheikh-audio' === $page ) {
			// A shared lecture's mark (?play=, from /aud/<id>/) goes along to the audio section.
			$play = isset( $_GET['play'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) wp_unslash( $_GET['play'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$to   = tawhed_url( 'audio' ) ?: home_url( '/' );
			wp_safe_redirect( $play ? add_query_arg( 'play', $play, $to ) : $to, 301 );
			exit;
		}
		if ( 'duaat' === $page || is_tax( 'tawhed_sheikh' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);
