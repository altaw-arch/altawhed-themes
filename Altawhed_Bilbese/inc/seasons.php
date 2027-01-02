<?php
/**
 * «ملفات المواسم» (owner, 17 Dec 2026): a file for each Islamic season (رمضان، عشر ذي الحجة، المحرم وعاشوراء …) that
 * gathers the site's items about it from every section, with a page of its own (/mlf/<slug>/) shown on the home page
 * during its season.
 *
 * - The theme suggests the seasons and, for each, the items whose title or description hold its words. Nothing is added
 *   by itself: the owner reviews the items and approves creating the file; later items are suggested in the same
 *   review and added only when approved. An item taken out is not suggested again.
 * - Kept in the taxonomy tawhed_file (one term a file), on every section's post type. Term meta:
 *     tawhed_season   the suggested season's key ('' for a file made by hand)
 *     tawhed_kw       its words, one per line
 *     tawhed_from     the Hijri month and day it starts showing (m-d), tawhed_to: the last day (m-d)
 *     tawhed_color    #RRGGBB, tawhed_cover: a picture address, tawhed_desc: a short text
 *     tawhed_show     auto (in its season) · always · hide
 *     tawhed_excluded item ids taken out, never suggested again; tawhed_picks: items shown first («ابدأ من هنا»)
 * - The Hijri date: worked out by the tabular calendar, moved by tawhed_hijri_offset days (−2…+2) to match the moon.
 *
 * Screen: «تنظيم المحتوى ← ملفات المواسم» (assets/admin/manage-seasons.js). Page: templates/season.php.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- the suggested seasons ---------- */

/**
 * key => [name, slug, from m-d, to m-d, colour, words, description]. The words are matched as whole words (or phrases),
 * the Arabic way: without diacritics, any alif, ى = ي, ة = ه.
 */
function tawhed_season_presets() {
	return array(
		'ramadan'   => array( 'رمضان', 'ramadan', '8-15', '9-30', '#1F5A6B', array( 'رمضان', 'الصيام', 'الصوم', 'صيام', 'صوم', 'الصائم', 'الصائمين', 'المفطرات', 'التراويح', 'الاعتكاف', 'ليلة القدر', 'العشر الأواخر', 'السحور', 'الإفطار', 'تفطير' ), 'الصيام وأحكامه، والقيام، والعشر الأواخر وليلة القدر.' ),
		'eid-fitr'  => array( 'عيد الفطر وزكاة الفطر', 'eid-fitr', '9-20', '10-10', '#2E7D4F', array( 'عيد الفطر', 'زكاة الفطر', 'صدقة الفطر', 'صلاة العيد', 'العيد', 'الأعياد', 'ست من شوال', 'الست من شوال', 'شوال' ), 'زكاة الفطر، وأحكام العيد، وصيام الست من شوال.' ),
		'hajj'      => array( 'عشر ذي الحجة والحج', 'dhul-hijjah', '11-20', '12-13', '#6B4E16', array( 'الحج', 'حج', 'الحاج', 'الحجاج', 'العمرة', 'المناسك', 'مناسك', 'عرفة', 'يوم عرفة', 'ذي الحجة', 'ذو الحجة', 'عشر ذي الحجة', 'الأضحية', 'الأضاحي', 'أضحية', 'عيد الأضحى', 'التشريق', 'التلبية', 'الإحرام', 'الطواف', 'مزدلفة' ), 'فضل العشر، ومناسك الحج والعمرة، ويوم عرفة، والأضحية وأحكام العيد.' ),
		'muharram'  => array( 'المحرم وعاشوراء', 'muharram', '12-25', '1-15', '#4A2E6B', array( 'المحرم', 'شهر الله المحرم', 'عاشوراء', 'تاسوعاء', 'الهجرة النبوية', 'العام الهجري', 'السنة الهجرية', 'رأس السنة الهجرية' ), 'شهر الله المحرم، وصيام عاشوراء، ودروس الهجرة النبوية.' ),
		'safar'     => array( 'صفر والتشاؤم', 'safar', '1-25', '2-15', '#5A4A3A', array( 'صفر', 'التشاؤم', 'الطيرة', 'التطير' ), 'شهر صفر، وبطلان التشاؤم والتطير.' ),
		'rabi'      => array( 'ربيع الأول والسيرة', 'rabi-al-awwal', '2-25', '3-20', '#1F6B45', array( 'ربيع الأول', 'المولد', 'المولد النبوي', 'مولد النبي', 'الاحتفال بالمولد' ), 'السيرة النبوية في ربيع الأول، وحكم الاحتفال بالمولد.' ),
		'rajab'     => array( 'رجب والأشهر الحرم', 'rajab', '6-25', '7-30', '#7A1F1F', array( 'رجب', 'الأشهر الحرم', 'الاسراء والمعراج', 'الإسراء', 'المعراج' ), 'رجب والأشهر الحرم، والإسراء والمعراج، وما أُحدث فيه.' ),
		'shaban'    => array( 'شعبان', 'shaban', '7-25', '8-29', '#2C5D7A', array( 'شعبان', 'النصف من شعبان', 'ليلة النصف', 'رفع الأعمال' ), 'فضل شعبان، ورفع الأعمال، وما ورد في ليلة النصف.' ),
	);
}

/* ---------- the taxonomy and its address ---------- */

add_action(
	'init',
	function () {
		register_taxonomy(
			'tawhed_file',
			array_values( array_map( fn( $s ) => $s['type'], tawhed_sections() ) ),
			array(
				'label'             => 'ملفات المواسم',
				'public'            => false, // its page is the theme's own (/mlf/<slug>/)
				'show_ui'           => false,
				'show_in_rest'      => false,
				'hierarchical'      => false,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
		add_rewrite_tag( '%tawhed_mlf%', '([^/]+)' );
		add_rewrite_rule( '^mlf/?$', 'index.php?tawhed_page=season&tawhed_mlf=', 'top' );
		add_rewrite_rule( '^mlf/([^/]+)/?$', 'index.php?tawhed_page=season&tawhed_mlf=$matches[1]', 'top' );
		if ( get_option( 'tawhed_seasons_rules' ) !== TAWHED_VERSION ) {
			flush_rewrite_rules( false );
			add_action( 'wp_loaded', fn() => update_option( 'tawhed_seasons_rules', TAWHED_VERSION ), 20 ); // when done (see routes.php)
		}
	},
	12
);

// /mlf/<slug>/ of no file, or /mlf/ while no file is shown: «not found», not the home page.
add_action(
	'wp',
	function () {
		if ( 'season' !== get_query_var( 'tawhed_page' ) ) {
			return;
		}
		$slug = (string) get_query_var( 'tawhed_mlf' );
		$none = '' === $slug ? ! tawhed_season_any_shown() : ! tawhed_season_current();
		if ( $none ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}
);

/** Whether any file is shown on /mlf/ (it has items and is not hidden). */
function tawhed_season_any_shown() {
	return (bool) array_filter( tawhed_season_files(), fn( $t ) => $t->count && 'hide' !== $t->tw['show'] );
}

/** A file's page address; '' for the page of every file. */
function tawhed_season_url( $term = null ) {
	$pretty = (bool) get_option( 'permalink_structure' );
	if ( ! $term ) {
		return $pretty ? home_url( '/mlf/' ) : add_query_arg( array( 'tawhed_page' => 'season' ), home_url( '/' ) );
	}
	$slug = rawurldecode( (string) $term->slug );
	return $pretty ? home_url( '/mlf/' . rawurlencode( $slug ) . '/' ) : add_query_arg( array( 'tawhed_page' => 'season', 'tawhed_mlf' => $slug ), home_url( '/' ) );
}

/** The file of the page being shown (/mlf/<slug>/), or null. */
function tawhed_season_current() {
	static $t = false;
	if ( false === $t ) {
		$slug = (string) get_query_var( 'tawhed_mlf' );
		$t    = '' !== $slug ? get_term_by( 'slug', sanitize_title( rawurldecode( $slug ) ), 'tawhed_file' ) : null;
		$t    = $t && ! is_wp_error( $t ) ? $t : null;
		if ( $t ) {
			$t->tw = tawhed_season_settings( $t );
		}
	}
	return $t;
}

/* ---------- the Hijri date ---------- */

/** Days added to the worked-out Hijri date, so it matches the moon where the site is (−2…+2). */
function tawhed_hijri_offset() {
	return max( -2, min( 2, (int) get_option( 'tawhed_hijri_offset', 0 ) ) );
}

/**
 * The Hijri date of a Gregorian day (the tabular Islamic calendar, the one most software uses), moved by the offset.
 *
 * @return array{0:int,1:int,2:int} [year, month, day]
 */
function tawhed_hijri_date( $ts = null ) {
	$ts  = null === $ts ? current_time( 'timestamp' ) : (int) $ts; // the site's own day
	$ts += DAY_IN_SECONDS * tawhed_hijri_offset();
	$jd  = (int) floor( $ts / DAY_IN_SECONDS ) + 2440588; // Julian day number (1970-01-01 = 2440588)
	$l   = $jd - 1948440 + 10632;
	$n   = (int) floor( ( $l - 1 ) / 10631 );
	$l   = $l - 10631 * $n + 354;
	$j   = (int) ( floor( ( 10985 - $l ) / 5316 ) * floor( ( 50 * $l ) / 17719 ) + floor( $l / 5670 ) * floor( ( 43 * $l ) / 15238 ) );
	$l   = $l - (int) ( floor( ( 30 - $j ) / 15 ) * floor( ( 17719 * $j ) / 50 ) ) - (int) ( floor( $j / 16 ) * floor( ( 15238 * $j ) / 43 ) ) + 29;
	$m   = (int) floor( ( 24 * $l ) / 709 );
	$d   = $l - (int) floor( ( 709 * $m ) / 24 );
	$y   = 30 * $n + $j - 30;
	return array( (int) $y, (int) $m, (int) $d );
}

function tawhed_hijri_text( $h = null ) {
	$h = $h ?: tawhed_hijri_date();
	return $h[2] . ' ' . tawhed_hijri_months()[ $h[1] - 1 ] . ' ' . $h[0] . ' هـ';
}

/** «m-d» → [m, d], or null. */
function tawhed_md( $v ) {
	return preg_match( '/^(1[0-2]|[1-9])-(30|[12]\d|[1-9])$/', (string) $v, $x ) ? array( (int) $x[1], (int) $x[2] ) : null;
}

/** Is today within a file's season (from … to, crossing the year's end when to < from)? */
function tawhed_season_in_window( $from, $to, $h = null ) {
	$f = tawhed_md( $from );
	$t = tawhed_md( $to );
	if ( ! $f || ! $t ) {
		return false;
	}
	$h   = $h ?: tawhed_hijri_date();
	$now = $h[1] * 100 + $h[2];
	$a   = $f[0] * 100 + $f[1];
	$b   = $t[0] * 100 + $t[1];
	return $a <= $b ? ( $now >= $a && $now <= $b ) : ( $now >= $a || $now <= $b );
}

/* ---------- a file ---------- */

/** Every file (term objects with their settings in ->tw), in the presets' order, then by name. */
function tawhed_season_files() {
	$terms = get_terms( array( 'taxonomy' => 'tawhed_file', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$order = array_flip( array_keys( tawhed_season_presets() ) );
	foreach ( $terms as $t ) {
		$t->tw = tawhed_season_settings( $t );
	}
	usort( $terms, fn( $a, $b ) => array( $order[ $a->tw['season'] ] ?? 99, $a->name ) <=> array( $order[ $b->tw['season'] ] ?? 99, $b->name ) );
	return $terms;
}

function tawhed_season_settings( $t ) {
	$id  = (int) $t->term_id;
	$g   = fn( $k ) => get_term_meta( $id, $k, true );
	$col = tawhed_season_hex( $g( 'tawhed_color' ) ) ?: tawhed_season_color();
	return array(
		'season'   => (string) $g( 'tawhed_season' ),
		'kw'       => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $g( 'tawhed_kw' ) ) ) ) ),
		'from'     => (string) $g( 'tawhed_from' ),
		'to'       => (string) $g( 'tawhed_to' ),
		'color'    => $col,
		'cover'    => (string) $g( 'tawhed_cover' ),
		'desc'     => (string) $g( 'tawhed_desc' ),
		'show'     => in_array( $g( 'tawhed_show' ), array( 'auto', 'always', 'hide' ), true ) ? $g( 'tawhed_show' ) : 'auto',
		'excluded' => array_map( 'intval', (array) ( $g( 'tawhed_excluded' ) ?: array() ) ),
		'picks'    => array_map( 'intval', (array) ( $g( 'tawhed_picks' ) ?: array() ) ),
	);
}

/** The colour of a season's file with none of its own. */
function tawhed_season_color() {
	return (string) apply_filters( 'tawhed_season_color', '#7A1F1F' );
}

/** A picture address safe inside CSS url("…"): only plain http(s) addresses, else ''. */
function tawhed_season_safe_url( $u ) {
	$u = (string) $u;
	return preg_match( '#^https?://[^\s()\'"\\;<>]+$#i', $u ) ? $u : '';
}

function tawhed_season_hex( $v ) {
	$v = strtoupper( trim( (string) $v ) );
	return preg_match( '/^#[0-9A-F]{6}$/', $v ) ? $v : '';
}

/** Is a file shown now (on the home page): in its season, always, or never? */
function tawhed_season_active( $t ) {
	$s = $t->tw ?? tawhed_season_settings( $t );
	if ( 'hide' === $s['show'] || ! $t->count ) {
		return false;
	}
	return 'always' === $s['show'] || tawhed_season_in_window( $s['from'], $s['to'] );
}

/** The files shown on the home page now. */
function tawhed_season_active_files() {
	return array_values( array_filter( tawhed_season_files(), 'tawhed_season_active' ) );
}

/* ---------- matching items to a season's words ---------- */

/** Arabic text made comparable: no diacritics or tatweel, one alif, ى = ي, ة = ه, single spaces. */
function tawhed_season_norm( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', (string) $s );
	$s = strtr( $s, array( 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي' ) );
	$s = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $s );
	return ' ' . trim( preg_replace( '/\s+/u', ' ', $s ) ) . ' ';
}

/** The words of a list found in a text, as whole words («و»، «ف»، «ب»، «ل» before a word still count). */
function tawhed_season_hits( $text, $words ) {
	$hits = array();
	foreach ( tawhed_season_patterns( $words ) as $w => $pat ) {
		if ( preg_match( $pat, $text ) ) {
			$hits[] = $w;
		}
	}
	return $hits;
}

/** Each word's pattern, made once a request. */
function tawhed_season_patterns( $words ) {
	static $cache = array();
	$key = implode( "\n", $words );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$pats = array();
	foreach ( $words as $w ) {
		$n = trim( tawhed_season_norm( $w ) );
		if ( '' === $n ) {
			continue;
		}
		// A word written with «ال» is found with it only («المحرم» is not «محرم», forbidden): والصيام، بالصيام، للصيام.
		// A word written without it is found with or without it: صيام، الصيام، والصيام.
		$q   = preg_quote( $n, '/' );
		$pat = 0 === strpos( $n, 'ال' )
			? '/ (?:(?:و|ف)?(?:ب|ك)?' . $q . '|(?:و|ف)?لل' . preg_quote( mb_substr( $n, 2 ), '/' ) . ') /u'
			: '/ (?:و|ف)?(?:ب|ل|ك)?(?:ال|لل)?' . $q . ' /u';
		$pats[ $w ] = $pat;
	}
	return $cache[ $key ] = $pats;
}

/**
 * The site's items with their comparable text, read once a request: [id => [type, title, text]]. The description is
 * read only in part (the start says what an item is about).
 */
function tawhed_season_corpus() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	global $wpdb;
	$types = array_values( array_map( fn( $s ) => $s['type'], tawhed_sections() ) );
	$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_title, LEFT(post_content, 1500) AS c FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY post_date DESC", $types ) ); // phpcs:ignore WordPress.DB
	$all   = array();
	foreach ( (array) $rows as $r ) {
		$all[ (int) $r->ID ] = array( $r->post_type, $r->post_title, tawhed_season_norm( $r->post_title . ' ' . wp_strip_all_tags( (string) $r->c ) ) );
	}
	unset( $rows );
	return $all;
}

/** The section of a post type: [key, plural, icon]. */
function tawhed_season_section( $type ) {
	foreach ( tawhed_sections() as $k => $s ) {
		if ( $s['type'] === $type ) {
			return array( $k, $s['plural'], $s['ti'] ?? 'ti-file' );
		}
	}
	return array( '', '', 'ti-file' );
}

/**
 * Items for a file: those in it, and those its words suggest (not in it, not taken out).
 *
 * @return array{in: array, suggested: array}
 */
function tawhed_season_review( $words, $term_id = 0, $excluded = array() ) {
	$in = $term_id ? get_objects_in_term( $term_id, 'tawhed_file' ) : array();
	$in = is_wp_error( $in ) ? array() : array_map( 'intval', (array) $in );
	$in = array_flip( $in );
	$ex = array_flip( array_map( 'intval', (array) $excluded ) );
	$found = array();
	foreach ( tawhed_season_corpus() as $id => list( $type, $title, $text ) ) {
		$hits = tawhed_season_hits( $text, $words );
		if ( isset( $in[ $id ] ) || ( $hits && ! isset( $ex[ $id ] ) ) ) {
			$found[ $id ] = array( $type, $title, $hits );
		}
	}
	_prime_post_caches( array_keys( $found ), false, false ); // one query for every address and date below
	$out = array( 'in' => array(), 'suggested' => array() );
	foreach ( $found as $id => list( $type, $title, $hits ) ) {
		$out[ isset( $in[ $id ] ) ? 'in' : 'suggested' ][] = tawhed_season_row( $id, $type, $title, $hits );
	}
	return $out;
}

function tawhed_season_row( $id, $type, $title, $hits ) {
	list( $k, $plural ) = tawhed_season_section( $type );
	return array( 'id' => (int) $id, 'sec' => $k, 'secName' => $plural, 'title' => html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ), 'hits' => $hits, 'url' => get_permalink( $id ), 'date' => get_the_date( 'Y-m-d', $id ) );
}

/* ---------- the screen and its REST ---------- */

function tawhed_manage_data_seasons() {
	$files = array();
	$used  = array();
	foreach ( tawhed_season_files() as $t ) {
		$used[ $t->tw['season'] ] = true;
		$files[] = tawhed_season_file_json( $t, true );
	}
	$presets = array();
	foreach ( tawhed_season_presets() as $k => $p ) {
		if ( empty( $used[ $k ] ) ) {
			$presets[] = array( 'key' => $k, 'name' => $p[0], 'from' => $p[2], 'to' => $p[3], 'color' => $p[4], 'kw' => $p[5], 'desc' => $p[6] );
		}
	}
	$h = tawhed_hijri_date();
	return array(
		'files'   => $files,
		'presets' => $presets,
		'months'  => tawhed_hijri_months(),
		'hijri'   => array( 'y' => $h[0], 'm' => $h[1], 'd' => $h[2], 'text' => tawhed_hijri_text( $h ) ),
		'offset'  => tawhed_hijri_offset(),
		'all'     => tawhed_season_url(),
	);
}

/** A file for the screen; $with_new adds the count of items its words find anew (a scan of every item: only when needed). */
function tawhed_season_file_json( $t, $with_new = false ) {
	$s = $t->tw ?? tawhed_season_settings( $t );
	return array_merge(
		$s,
		array(
			'id'     => (int) $t->term_id,
			'name'   => $t->name,
			'count'  => (int) $t->count,
			'url'    => tawhed_season_url( $t ),
			'active' => tawhed_season_active( $t ),
			'new'    => $with_new ? tawhed_season_new_count( $t ) : null, // null: the screen keeps what it had
		)
	);
}

/** How many items a file's words find that are neither in it nor taken out (added since it was made, mostly). */
function tawhed_season_new_count( $t ) {
	$s = $t->tw ?? tawhed_season_settings( $t );
	if ( ! $s['kw'] ) {
		return 0;
	}
	$in = get_objects_in_term( (int) $t->term_id, 'tawhed_file' );
	$in = is_wp_error( $in ) ? array() : array_flip( array_map( 'intval', (array) $in ) );
	$ex = array_flip( $s['excluded'] );
	$n  = 0;
	foreach ( tawhed_season_corpus() as $id => $row ) {
		if ( ! isset( $in[ $id ] ) && ! isset( $ex[ $id ] ) && tawhed_season_hits( $row[2], $s['kw'] ) ) {
			++$n;
		}
	}
	return $n;
}

/** An item into the files of 'add' and out of those of 'remove' (taken out: not suggested again). */
function tawhed_season_assign( $post_id, $sel ) {
	foreach ( array( 'add', 'remove' ) as $k ) {
		foreach ( (array) ( $sel[ $k ] ?? array() ) as $f ) {
			$f = absint( $f );
			if ( $f && term_exists( $f, 'tawhed_file' ) ) {
				'add' === $k ? tawhed_season_set_items( $f, array( $post_id ), array(), array() ) : tawhed_season_set_items( $f, array(), array(), array( $post_id ) );
			}
		}
	}
}

// The files chosen in the editor for a draft or a scheduled item, done once it is published (by hand or on its date).
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' !== $new || 'publish' === $old ) {
			return;
		}
		$sel = get_post_meta( $post->ID, '_tawhed_season_pending', true );
		if ( is_array( $sel ) ) {
			delete_post_meta( $post->ID, '_tawhed_season_pending' );
			tawhed_season_assign( (int) $post->ID, $sel );
		}
	},
	10,
	3
);

/**
 * The files an item belongs to or whose words its title and description match (the item's editor, before saving):
 * [{ id, name, color, in, hits, excluded }].
 */
function tawhed_season_match( $post_id, $title, $content ) {
	$text = tawhed_season_norm( $title . ' ' . wp_strip_all_tags( mb_substr( (string) $content, 0, 1500 ) ) );
	$out  = array();
	foreach ( tawhed_season_files() as $t ) {
		$s    = $t->tw;
		$in   = $post_id && has_term( (int) $t->term_id, 'tawhed_file', $post_id );
		$hits = $s['kw'] ? tawhed_season_hits( $text, $s['kw'] ) : array();
		if ( $in || $hits ) {
			$out[] = array( 'id' => (int) $t->term_id, 'name' => $t->name, 'color' => $s['color'], 'in' => (bool) $in, 'hits' => $hits, 'excluded' => in_array( (int) $post_id, $s['excluded'], true ) );
		}
	}
	return $out;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'edit_theme_options' );
		$r   = fn( $path, $method, $cb ) => register_rest_route( 'tawhed/v1', $path, array( 'methods' => $method, 'permission_callback' => $can, 'callback' => $cb ) );
		// The item's editor: the files its title and description match. Body: { post, title, content }.
		$r(
			'/seasons/match',
			'POST',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['post'] );
				if ( $id && ! current_user_can( 'edit_post', $id ) ) {
					return new WP_Error( 'tawhed_season', 'لا تملك تعديل هذه المادة.', array( 'status' => 403 ) );
				}
				return tawhed_season_match( $id, (string) $q['title'], (string) $q['content'] );
			}
		);
		// The item's editor, once it is published: into the files ticked (add), out of those unticked (remove: taken
		// out, as in the review, so it is not suggested again). Body: { post, add[], remove[] }.
		$r(
			'/seasons/assign',
			'POST',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['post'] );
				if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
					return new WP_Error( 'tawhed_season', 'لا تملك تعديل هذه المادة.', array( 'status' => 403 ) );
				}
				$sel = array(
					'add'    => array_values( array_filter( array_unique( array_map( 'absint', (array) $q['add'] ) ) ) ),
					'remove' => array_values( array_filter( array_unique( array_map( 'absint', (array) $q['remove'] ) ) ) ),
				);
				// A draft or a scheduled item: kept with it, and done when it is published (the transition_post_status hook above).
				if ( 'publish' !== get_post_status( $id ) ) {
					update_post_meta( $id, '_tawhed_season_pending', $sel );
					$names = array();
					foreach ( tawhed_season_files() as $t ) {
						if ( in_array( (int) $t->term_id, $sel['add'], true ) ) {
							$names[] = $t->name;
						}
					}
					return array( 'in' => array(), 'pending' => $names );
				}
				delete_post_meta( $id, '_tawhed_season_pending' );
				tawhed_season_assign( $id, $sel );
				$names = array();
				foreach ( tawhed_season_files() as $t ) {
					if ( has_term( (int) $t->term_id, 'tawhed_file', $id ) ) {
						$names[] = $t->name;
					}
				}
				return array( 'in' => $names, 'pending' => array() );
			}
		);
		// The items of a file, or of a season not made yet: GET ?file=ID or ?season=key.
		$r(
			'/seasons/review',
			'GET',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['file'] );
				if ( $id ) {
					$t = get_term( $id, 'tawhed_file' );
					if ( ! $t || is_wp_error( $t ) ) {
						return new WP_Error( 'tawhed_season', 'الملف غير موجود.', array( 'status' => 404 ) );
					}
					$s = tawhed_season_settings( $t );
					return tawhed_season_review( $s['kw'], $id, $s['excluded'] );
				}
				// A season not made yet (its words, or the words being tried), or a file of one's own being made (its words).
				$p     = tawhed_season_presets()[ sanitize_key( (string) $q['season'] ) ] ?? null;
				$words = tawhed_season_words( $q['kw'] );
				$words = $words ?: ( $p ? $p[5] : array() );
				return $words ? tawhed_season_review( array_slice( $words, 0, 60 ) ) : array( 'in' => array(), 'suggested' => array() );
			}
		);
		// Creates a file (the owner's approval), with the items chosen. Body: { season?, name, kw[], from, to, color,
		// cover, desc, show, items[], excluded[] }.
		$r(
			'/seasons/create',
			'POST',
			function ( WP_REST_Request $q ) {
				$name = sanitize_text_field( (string) $q['name'] );
				if ( '' === $name ) {
					return new WP_Error( 'tawhed_season', 'اكتب اسم الملف.', array( 'status' => 400 ) );
				}
				$key  = sanitize_key( (string) $q['season'] );
				$pre  = tawhed_season_presets()[ $key ] ?? null;
				$args = $pre ? array( 'slug' => $pre[1] ) : array();
				$res  = wp_insert_term( $name, 'tawhed_file', $args );
				if ( is_wp_error( $res ) ) {
					return new WP_Error( 'tawhed_season', 'تعذّر إنشاء الملف: ' . $res->get_error_message(), array( 'status' => 400 ) );
				}
				$id = (int) $res['term_id'];
				update_term_meta( $id, 'tawhed_season', $pre ? $key : '' );
				tawhed_season_save_fields( $id, $q );
				tawhed_season_set_items( $id, (array) $q['items'], array(), (array) $q['excluded'] );
				return tawhed_season_file_json( get_term( $id, 'tawhed_file' ) );
			}
		);
		// Its settings. Body: { file, name, kw[], from, to, color, cover, desc, show }.
		$r(
			'/seasons/update',
			'POST',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['file'] );
				$t  = get_term( $id, 'tawhed_file' );
				if ( ! $t || is_wp_error( $t ) ) {
					return new WP_Error( 'tawhed_season', 'الملف غير موجود.', array( 'status' => 404 ) );
				}
				$name = sanitize_text_field( (string) $q['name'] );
				if ( '' !== $name && $name !== $t->name ) {
					$res = wp_update_term( $id, 'tawhed_file', array( 'name' => $name ) );
					if ( is_wp_error( $res ) ) {
						return new WP_Error( 'tawhed_season', 'تعذّر تغيير الاسم: ' . $res->get_error_message(), array( 'status' => 400 ) );
					}
				}
				tawhed_season_save_fields( $id, $q );
				return tawhed_season_file_json( get_term( $id, 'tawhed_file' ), true ); // its words may have changed
			}
		);
		// Its items. Body: { file, add[], remove[], exclude[], picks[]? }.
		$r(
			'/seasons/items',
			'POST',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['file'] );
				if ( ! term_exists( $id, 'tawhed_file' ) ) {
					return new WP_Error( 'tawhed_season', 'الملف غير موجود.', array( 'status' => 404 ) );
				}
				tawhed_season_set_items( $id, (array) $q['add'], (array) $q['remove'], (array) $q['exclude'] );
				if ( null !== $q['picks'] ) {
					update_term_meta( $id, 'tawhed_picks', array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $q['picks'] ) ) ) ), 0, 12 ) );
				}
				return tawhed_season_file_json( get_term( $id, 'tawhed_file' ) );
			}
		);
		// Deletes a file: the file only; its items stay as they are.
		$r(
			'/seasons/delete',
			'POST',
			function ( WP_REST_Request $q ) {
				$id = absint( $q['file'] );
				$ok = term_exists( $id, 'tawhed_file' ) && ! is_wp_error( wp_delete_term( $id, 'tawhed_file' ) );
				return $ok ? array( 'ok' => true ) : new WP_Error( 'tawhed_season', 'تعذّر حذف الملف.', array( 'status' => 400 ) );
			}
		);
		$r(
			'/seasons/offset',
			'POST',
			function ( WP_REST_Request $q ) {
				update_option( 'tawhed_hijri_offset', max( -2, min( 2, (int) $q['offset'] ) ) );
				$h = tawhed_hijri_date();
				return array( 'offset' => tawhed_hijri_offset(), 'hijri' => array( 'y' => $h[0], 'm' => $h[1], 'd' => $h[2], 'text' => tawhed_hijri_text( $h ) ) );
			}
		);
	}
);

/** Words from a list or a text (one a line, or separated by commas). */
function tawhed_season_words( $raw ) {
	$list = is_array( $raw ) ? $raw : preg_split( '/[\n,،]+/u', (string) $raw );
	return array_values( array_unique( array_filter( array_map( fn( $w ) => trim( sanitize_text_field( (string) $w ) ), (array) $list ) ) ) );
}

function tawhed_season_save_fields( $id, WP_REST_Request $q ) {
	$kw = tawhed_season_words( $q['kw'] );
	update_term_meta( $id, 'tawhed_kw', implode( "\n", array_slice( $kw, 0, 60 ) ) );
	foreach ( array( 'from', 'to' ) as $k ) {
		$v = (string) $q[ $k ];
		update_term_meta( $id, 'tawhed_' . $k, tawhed_md( $v ) ? $v : '' );
	}
	update_term_meta( $id, 'tawhed_color', tawhed_season_hex( $q['color'] ) ?: tawhed_season_color() );
	update_term_meta( $id, 'tawhed_cover', tawhed_season_safe_url( esc_url_raw( (string) $q['cover'] ) ) );
	update_term_meta( $id, 'tawhed_desc', sanitize_textarea_field( (string) $q['desc'] ) );
	update_term_meta( $id, 'tawhed_show', in_array( $q['show'], array( 'auto', 'always', 'hide' ), true ) ? $q['show'] : 'auto' );
}

/** Adds and removes items (only the site's published items of a section), and keeps those taken out. */
function tawhed_season_set_items( $id, $add, $remove, $exclude ) {
	$types = array_values( array_map( fn( $s ) => $s['type'], tawhed_sections() ) );
	$ok    = fn( $p ) => $p && in_array( get_post_type( $p ), $types, true ) && 'publish' === get_post_status( $p );
	$now   = get_objects_in_term( (int) $id, 'tawhed_file' );
	$now   = is_wp_error( $now ) ? array() : array_flip( array_map( 'intval', (array) $now ) );
	foreach ( array_unique( array_map( 'absint', $add ) ) as $p ) {
		if ( $ok( $p ) ) {
			wp_set_object_terms( $p, array( (int) $id ), 'tawhed_file', true );
		}
	}
	foreach ( array_unique( array_map( 'absint', array_merge( $remove, $exclude ) ) ) as $p ) {
		if ( isset( $now[ $p ] ) ) { // only an item in the file (a new file has none to take out)
			wp_remove_object_terms( $p, array( (int) $id ), 'tawhed_file' );
		}
	}
	if ( $exclude ) {
		$old = array_map( 'intval', (array) ( get_term_meta( $id, 'tawhed_excluded', true ) ?: array() ) );
		$new = array_values( array_unique( array_merge( $old, array_filter( array_map( 'absint', $exclude ) ) ) ) );
		update_term_meta( $id, 'tawhed_excluded', $new );
	}
	// An item added again is no longer «taken out».
	if ( $add ) {
		$old = array_map( 'intval', (array) ( get_term_meta( $id, 'tawhed_excluded', true ) ?: array() ) );
		update_term_meta( $id, 'tawhed_excluded', array_values( array_diff( $old, array_map( 'absint', $add ) ) ) );
	}
	clean_term_cache( (int) $id, 'tawhed_file' );
}

/* ---------- the public pages ---------- */

/**
 * A file's items for its page, by section in the site's order: [section key => [plural, icon, items]], each item
 * { id, title, url, img, who, date }; the picks («ابدأ من هنا») apart.
 */
function tawhed_season_page_items( $t ) {
	static $done = array(); // asked for more than once while the page is printed
	return $done[ $t->term_id ] ??= tawhed_season_read_items( $t );
}
function tawhed_season_read_items( $t ) {
	$ids = get_objects_in_term( (int) $t->term_id, 'tawhed_file' );
	$ids = is_wp_error( $ids ) ? array() : array_map( 'intval', (array) $ids );
	if ( ! $ids ) {
		return array( 'picks' => array(), 'secs' => array() );
	}
	$posts = get_posts(
		array(
			'post_type'      => array_values( array_map( fn( $s ) => $s['type'], tawhed_sections() ) ),
			'post_status'    => 'publish',
			'post__in'       => $ids,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$item = function ( $p ) {
		$img = function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $p ) : (string) get_the_post_thumbnail_url( $p, 'medium_large' );
		$yt  = function_exists( 'tawhed_safe_yt' ) ? tawhed_safe_yt( get_post_meta( $p->ID, 'tawhed_youtube_id', true ) ) : '';
		$img = $img ?: ( preg_match( '/^[\w-]{11}$/', (string) $yt ) ? 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' : '' );
		$sk  = get_the_terms( $p, 'tawhed_sheikh' );
		return array(
			'id'    => (int) $p->ID,
			'title' => function_exists( 'tawhed_data_title' ) ? tawhed_data_title( $p ) : get_the_title( $p ),
			'url'   => get_permalink( $p ),
			'img'   => (string) $img,
			'who'   => $sk && ! is_wp_error( $sk ) && ! function_exists( 'tawhed_site_sheikh_id' ) ? html_entity_decode( (string) $sk[0]->name, ENT_QUOTES, 'UTF-8' ) : '', // a one-sheikh site: his name on every card says nothing
			'date'  => get_the_date( 'Y-m-d', $p ),
		);
	};
	$secs = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$secs[ $k ] = array( $s['plural'], $s['ti'] ?? 'ti-file', array() );
	}
	$by_id = array();
	foreach ( $posts as $p ) {
		list( $k ) = tawhed_season_section( $p->post_type );
		if ( isset( $secs[ $k ] ) ) {
			$it               = $item( $p ) + array( 'k' => $k );
			$secs[ $k ][2][]  = $it;
			$by_id[ $p->ID ]  = $it;
		}
	}
	$picks = array();
	foreach ( ( $t->tw ?? tawhed_season_settings( $t ) )['picks'] as $id ) {
		if ( isset( $by_id[ $id ] ) ) {
			$picks[] = $by_id[ $id ];
		}
	}
	return array( 'picks' => $picks, 'secs' => array_filter( $secs, fn( $s ) => (bool) $s[2] ) );
}

/** The parts of the site's data a file's page reads: those of the sections it has items of. */
function tawhed_season_data_parts() {
	$t = tawhed_season_current();
	if ( ! $t ) {
		return array(); // /mlf/: the files' cards only
	}
	$part = array( 'video' => 'videos', 'audio' => 'audio', 'recitation' => 'audio', 'book' => 'books', 'consult' => 'qa', 'magazine' => 'magazine', 'article' => 'articles', 'msh' => 'msh' );
	return array_values( array_unique( array_intersect_key( $part, tawhed_season_page_items( $t )['secs'] ) ) );
}

/** «مادة واحدة»، «مادتان»، «5 مواد»، «12 مادة». */
function tawhed_season_count( $n ) {
	$n = (int) $n;
	return 1 === $n ? 'مادة واحدة' : ( 2 === $n ? 'مادتان' : ( $n % 100 >= 3 && $n % 100 <= 10 ? $n . ' مواد' : $n . ' مادة' ) );
}

/** «بقي على رمضان 12 يومًا» / «اليوم 5 من رمضان» for a preset whose month is known; '' otherwise. */
function tawhed_season_when( $t ) {
	$months = array( 'ramadan' => 9, 'shaban' => 8, 'rajab' => 7, 'muharram' => 1, 'safar' => 2, 'rabi' => 3 );
	$s      = $t->tw ?? tawhed_season_settings( $t );
	$h      = tawhed_hijri_date();
	if ( 'hajj' === $s['season'] && 12 === $h[1] && $h[2] <= 13 ) {
		return 9 === $h[2] ? 'اليوم يوم عرفة' : ( 10 === $h[2] ? 'اليوم عيد الأضحى' : ( $h[2] < 9 ? 'اليوم ' . $h[2] . ' من ذي الحجة' : 'أيام التشريق' ) );
	}
	if ( ! isset( $months[ $s['season'] ] ) ) {
		return '';
	}
	$m = $months[ $s['season'] ];
	if ( $h[1] === $m ) {
		return 'اليوم ' . $h[2] . ' من ' . tawhed_hijri_months()[ $m - 1 ];
	}
	if ( ( $h[1] % 12 ) + 1 === $m ) { // the month before: days left (a month counted as 30, the last day as 29 or 30)
		$left = 30 - $h[2] + 1;
		if ( $left <= 2 ) {
			return 'يبدأ ' . tawhed_hijri_months()[ $m - 1 ] . ' خلال يومين بإذن الله';
		}
		return 'بقي نحو ' . $left . ( $left <= 10 ? ' أيام' : ' يومًا' ) . ' على ' . tawhed_hijri_months()[ $m - 1 ];
	}
	return '';
}

/**
 * The cards' look (the home page's band and the page of every file). Printed with them in the page's body: the site
 * opens pages without reload (assets/site/nav.js swaps the page, never <head>).
 */
function tawhed_season_cards_css() {
	return '<style>'
		. '.mlf-band{display:grid;gap:12px;margin:18px 0 6px}'
		. '.mlf-card{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:18px;color:#fff;background-color:var(--mc);background:linear-gradient(120deg,var(--mc),color-mix(in srgb,var(--mc) 55%,#000)) center/cover no-repeat;box-shadow:0 6px 20px -10px var(--mc);transition:transform .15s}'
		. '.mlf-card:hover{transform:translateY(-2px)}.mlf-ic{width:52px;height:52px;flex:none;border-radius:50%;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;font-size:27px;color:#F3DFA2}'
		. '.mlf-tx{display:flex;flex-direction:column;gap:2px;min-width:0}.mlf-tx small{font-size:12px;opacity:.85}.mlf-tx b{font-size:21px;line-height:1.35}.mlf-tx em{font-style:normal;font-size:13px;color:#F3DFA2}'
		. '.mlf-n{margin-inline-start:auto;font-size:13px;background:rgba(255,255,255,.16);padding:4px 12px;border-radius:999px;white-space:nowrap}.mlf-go{width:34px;height:34px;flex:none;border-radius:50%;background:#fff;color:var(--mc);display:flex;align-items:center;justify-content:center;font-size:18px}'
		. '@media(max-width:600px){.mlf-card{padding:13px 14px;gap:10px}.mlf-ic{width:42px;height:42px;font-size:22px}.mlf-tx b{font-size:17px}.mlf-n{display:none}}</style>';
}

/**
 * The home page's files in their season (under the slider): tiles side by side, three in view; more move like the
 * videos' row (dragged, or the arrow on its edge: front-page.php's edgeArrow), with a heading and «كل الملفات».
 */
function tawhed_season_home_band() {
	$files = tawhed_season_active_files();
	if ( ! $files ) {
		return;
	}
	$n    = count( $files );
	$more = $n > 3;
	echo tawhed_season_tiles_css(); // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own CSS
	echo '<section class="mlf-home">';
	if ( $more ) {
		echo '<h2 class="sec-h"><i class="ti ti-moon-stars"></i>ملفات المواسم<a href="' . esc_url( tawhed_season_url() ) . '">كل الملفات <i class="ti ti-chevron-left"></i></a></h2>';
	}
	echo '<div class="vrow"><div class="mlf-tiles n' . (int) min( $n, 4 ) . '" id="hFiles">';
	foreach ( $files as $t ) {
		$s    = $t->tw;
		$when = tawhed_season_when( $t );
		$desc = (string) $s['desc'];
		if ( mb_strlen( $desc ) > 110 ) { // two lines at most on the tile; the full text is on the file's page
			$desc = rtrim( mb_substr( $desc, 0, 105 ), " \t،,.؛" ) . '…';
		}
		$bg = $s['cover'] ? 'background-image:linear-gradient(160deg,rgba(0,0,0,.1),rgba(0,0,0,.6)),url(&quot;' . esc_url( tawhed_season_safe_url( $s['cover'] ) ) . '&quot;);' : '';
		echo '<a class="mlf-tile" href="' . esc_url( tawhed_season_url( $t ) ) . '" style="--mc:' . esc_attr( $s['color'] ) . ';' . $bg . '">' // phpcs:ignore WordPress.Security.EscapeOutput -- url escaped above
			. '<span class="mlf-top"><span class="mlf-ic"><i class="ti ti-moon-stars"></i></span><span class="mlf-n">' . esc_html( tawhed_season_count( $t->count ) ) . '</span></span>'
			. '<b>' . esc_html( $t->name ) . '</b>'
			. ( '' !== $desc ? '<span class="mlf-d">' . esc_html( $desc ) . '</span>' : '' )
			. '<span class="mlf-foot">' . ( $when ? '<em>' . esc_html( $when ) . '</em>' : '<em class="dim">ملف الموسم</em>' ) . '<span class="mlf-go" aria-hidden="true"><i class="ti ti-chevron-left"></i></span></span></a>';
	}
	echo '</div><button class="vnext" id="fNext" aria-label="الملف التالي"><i class="ti ti-chevron-left"></i></button></div></section>';
}

/** The tiles of the home page (one to three side by side; a sideways row on phones). */
function tawhed_season_tiles_css() {
	return '<style>'
		. '.mlf-home{margin:18px 0 6px}.mlf-home .sec-h{margin-bottom:12px}'
		. '.mlf-tiles{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:none;padding:6px 4px 18px;margin:-6px -4px -16px;scroll-padding-inline:4px;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain;touch-action:pan-x pan-y}.mlf-tiles::-webkit-scrollbar{display:none}'
		. '.mlf-tiles.n4{cursor:grab}.mlf-tiles > .mlf-tile{flex:0 0 calc((100% - 28px) / 3);min-width:0;scroll-snap-align:start}.mlf-tiles.n1 > .mlf-tile{flex-basis:100%}.mlf-tiles.n2 > .mlf-tile{flex-basis:calc((100% - 14px) / 2)}'
		. '.mlf-tile{position:relative;overflow:hidden;display:flex;flex-direction:column;gap:6px;min-height:178px;padding:16px 16px 14px;border-radius:18px;color:#fff;text-decoration:none;background-color:var(--mc);background:linear-gradient(150deg,var(--mc),color-mix(in srgb,var(--mc) 55%,#000)) center/cover no-repeat;box-shadow:0 8px 22px -12px var(--mc);transition:transform .15s,box-shadow .15s}'
		. '.mlf-tile:hover{transform:translateY(-3px);box-shadow:0 14px 28px -14px var(--mc)}.mlf-tile:focus-visible{outline:3px solid #C9A24A;outline-offset:3px}'
		. '.mlf-tile::after{content:"";position:absolute;inset-inline-end:-38px;top:-38px;width:130px;height:130px;border-radius:50%;border:16px solid rgba(255,255,255,.06);pointer-events:none}'
		. '.mlf-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px}'
		. '.mlf-tile .mlf-ic{width:42px;height:42px;flex:none;border-radius:12px;background:rgba(255,255,255,.16);display:flex;align-items:center;justify-content:center;font-size:22px;color:#F3DFA2}'
		. '.mlf-tile .mlf-n{font-size:12px;background:rgba(255,255,255,.16);padding:3px 10px;border-radius:999px;white-space:nowrap}'
		. '.mlf-tile b{font-size:19px;line-height:1.4}'
		. '.mlf-d{font-size:13px;line-height:1.7;opacity:.88;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}'
		. '.mlf-foot{margin-top:auto;padding-top:8px;display:flex;align-items:center;justify-content:space-between;gap:8px}'
		. '.mlf-foot em{font-style:normal;font-size:12.5px;color:#F3DFA2;line-height:1.5}.mlf-foot em.dim{color:rgba(255,255,255,.7)}'
		. '.mlf-tile .mlf-go{width:30px;height:30px;flex:none;border-radius:50%;background:#fff;color:var(--mc);display:flex;align-items:center;justify-content:center;font-size:16px;transition:transform .15s}.mlf-tile:hover .mlf-go{transform:translateX(-3px)}'
		. '@media(max-width:700px){.mlf-tiles{gap:12px}.mlf-tiles > .mlf-tile,.mlf-tiles.n2 > .mlf-tile{flex-basis:min(80%,290px);min-height:160px}.mlf-tiles.n1 > .mlf-tile{flex-basis:100%}.mlf-tile b{font-size:17px}}'
		. '</style>';
}

