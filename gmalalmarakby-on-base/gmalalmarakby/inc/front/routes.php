<?php
/**
 * Public URLs and the pages that are not a post type archive:
 *   /lib/            «المكتبة»: the books and the articles (templates/library.php)
 *   /plt/            every series, by specialty        (templates/series-index.php); one series: /plt/31/
 *   /tpc/12/         one topic across the sections     (templates/topic.php, inc/gm/items.php)
 *   /mlf/, /mlf/x/   «ملفات المواسم»                    (templates/season.php, inc/seasons.php)
 *   /about/          «عن الشيخ»                         (templates/about.php)
 * Section archives and single items come from the post types (inc/content-model.php): archive-tawhed_*.php, single-tawhed_*.php.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$flush = get_option( 'tawhed_rewrite_version' ) !== TAWHED_VERSION . '-gm2';
		if ( $flush ) {
			tawhed_about_slug_check();
		}
		add_rewrite_tag( '%tawhed_page%', '([a-z-]+)' );
		add_rewrite_rule( '^plt/?$', 'index.php?tawhed_page=series-index', 'top' );
		add_rewrite_rule( '^lib/?$', 'index.php?tawhed_page=library', 'top' );
		add_rewrite_rule( '^tpc/([0-9]+)(?:/page/([0-9]+))?/?$', 'index.php?tawhed_page=topic&gm_tpc=$matches[1]&paged=$matches[2]', 'top' );
		add_rewrite_rule( '^' . tawhed_about_slug() . '/?$', 'index.php?tawhed_page=about', 'top' );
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
			add_action( 'wp_loaded', fn() => update_option( 'tawhed_rewrite_version', TAWHED_VERSION . '-gm2' ), 20 );
		}
	},
	20
);
add_filter( 'query_vars', fn( $v ) => array_merge( $v, array( 'tawhed_page', 'tawhed_mlf', 'gm_tpc' ) ) );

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

// One audio item or one recitation has no page of its own: it opens where it is listened to.
//  - a lesson of a series → the series page on that lesson (?a=, the post);
//  - a single lecture → the audio page with the lecture first in the list and marked (?play=);
//  - a recitation → the recitations page with the recitation marked (?play=).
add_action(
	'template_redirect',
	function () {
		if ( is_singular( 'tawhed_audio' ) ) {
			$id     = get_queried_object_id();
			$series = get_the_terms( $id, 'tawhed_series' );
			$slink  = $series && ! is_wp_error( $series ) ? get_term_link( $series[0] ) : '';
			if ( $slink && ! is_wp_error( $slink ) ) {
				// By the post itself (?a=): the series page may number its lessons differently from the stored order (a series
				// numbered only in part goes by date).
				$n = (int) get_post_meta( $id, 'tawhed_series_order', true );
				wp_safe_redirect( add_query_arg( $n ? array( 'a' => $id, 'n' => $n ) : array( 'a' => $id ), $slink ), 302 );
				exit;
			}
			wp_safe_redirect( add_query_arg( 'play', 'a' . $id, tawhed_url( 'audio' ) ), 302 );
			exit;
		}
		if ( is_singular( 'tawhed_recitation' ) ) {
			wp_safe_redirect( add_query_arg( 'play', 'r' . get_queried_object_id(), tawhed_url( 'recitations' ) ), 302 );
			exit;
		}
	},
	20 // an original lesson not moved yet is a lesson by now (inc/gm/legacy-view.php, 15)
);

add_filter(
	'template_include',
	function ( $template ) {
		// Only the theme's own pages: the value can come straight from the address (?tawhed_page=…), so it is never
		// used to build a file path.
		$page = tawhed_known_page();
		if ( $page ) {
			status_header( 200 );
			return TAWHED_DIR . '/templates/' . $page . '.php';
		}
		return $template;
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
		}
		if ( is_category() ) {
			$row = ( (array) get_option( 'tawhed_import_mapping', array() ) )[ get_queried_object_id() ] ?? null;
			$to  = '';
			if ( is_array( $row ) ) {
				if ( 'section' === $row['role'] && $row['section'] ) {
					$s  = tawhed_sections()[ $row['section'] ] ?? null;
					$to = $row['cat'] && $s && $s['cat'] ? get_term_link( (int) $row['cat'], $s['cat'][0] ) : ( $s ? get_post_type_archive_link( $s['type'] ) : '' );
				} elseif ( 'series' === $row['role'] && $row['series'] ) {
					$to = get_term_link( (int) $row['series'], 'tawhed_series' );
				}
			}
			if ( ! $to && ! gm_legacy_left( 'post' ) ) {
				$to = gm_term_target( get_queried_object_id() ); // moved to the articles' categories (inc/gm/migrate.php)
			}
			if ( $to && ! is_wp_error( $to ) ) {
				wp_safe_redirect( $to, 301 );
				exit;
			}
		}
	}
);

// Browser-tab titles of the pages that are not a post type archive.
add_filter(
	'document_title_parts',
	function ( $parts ) {
		$page   = tawhed_known_page();
		$titles = array( 'library' => 'المكتبة', 'series-index' => 'السلاسل العلمية', 'about' => tawhed_about_label() );
		if ( is_search() ) {
			$parts['title'] = 'نتائج البحث عن «' . get_search_query() . '»';
		} elseif ( is_404() ) {
			$parts['title'] = 'الصفحة غير موجودة';
		} elseif ( isset( $titles[ $page ] ) ) {
			$parts['title'] = $titles[ $page ];
		} elseif ( 'season' === $page ) {
			$parts['title'] = tawhed_season_current() ? 'ملف ' . tawhed_season_current()->name : 'ملفات المواسم';
		} elseif ( 'topic' === $page ) {
			$parts['title'] = gm_topic_current()->name;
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
 * The theme's own page asked for (library, series-index, about, season, topic), or '' for anything else.
 */
function tawhed_known_page() {
	$page = (string) get_query_var( 'tawhed_page' );
	if ( ! in_array( $page, array( 'library', 'series-index', 'about', 'season', 'topic' ), true ) ) {
		return '';
	}
	// Only at its own address (/plt/, /tpc/20/ …) or at the site's root with the query form; any other address
	// with ?tawhed_page= added is not found, not a second copy of the page.
	global $wp;
	if ( $wp && '' !== (string) $wp->request && false === strpos( (string) $wp->matched_query, 'tawhed_page=' ) ) {
		return '';
	}
	if ( 'topic' === $page && ! gm_topic_current() ) {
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
// A page number past a topic's last is one too.
add_filter(
	'pre_handle_404',
	function ( $pre, $q ) {
		$page = tawhed_known_page();
		return $page && ! ( 'topic' === $page && $q->is_paged() && ! $q->posts ) ? true : $pre;
	},
	10,
	2
);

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
		'articles'      => get_post_type_archive_link( 'tawhed_article' ),
		'msh'           => post_type_exists( 'tawhed_msh' ) ? get_post_type_archive_link( 'tawhed_msh' ) : '',
		'series'        => $page( 'plt', 'series-index' ),
		'about'         => $page( tawhed_about_slug(), 'about' ),
	);
	return $map[ $key ] ?? home_url( '/' );
}

/** Which menu key the current page belongs to (for the highlighted menu item). */
function tawhed_current_key() {
	$page = tawhed_known_page();
	if ( $page ) {
		return array( 'series-index' => 'series', 'about' => 'about', 'season' => 'seasons' )[ $page ] ?? '';
	}
	// Search results and «not found» belong to no section.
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

/** The site's accounts: [ label, url ], the empty ones left out. */
function tawhed_social_links() {
	$out = array();
	$url = tawhed_get_site_settings()['social'];
	foreach ( tawhed_social_networks() as $k => list( $label ) ) {
		if ( ! empty( $url[ $k ] ) ) {
			$out[] = array( $label, $url[ $k ] );
		}
	}
	return $out;
}

/*
 * One sheikh's site: no page for the sheikh's own term (its address, from a shared link, leads to the home page). A static
 * page set for the posts in WordPress (the original's «المقالات») leads to the articles' list, which shows them all.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_tax( 'tawhed_sheikh' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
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
