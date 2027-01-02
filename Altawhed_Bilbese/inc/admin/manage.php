<?php
/**
 * «إعدادات الموقع»: the theme's own management screens in the dashboard.
 *
 *   الدعاة              tawhed-sheikhs   (manage_categories)  sheikh cards, add / edit / order / delete
 *   السلاسل             tawhed-series    (manage_categories)  series cards, add / edit / delete, lesson order
 *   السلايدر            tawhed-slider    (edit_theme_options) home slider, option tawhed_slides
 *   الرئيسية والقائمة   tawhed-home      (edit_theme_options) home blocks, top menu; option tawhed_site
 *   التواصل والاستشارات tawhed-contact   (edit_theme_options) social links, «أرسل استشارتك»; the same option
 *   نسخ القالب          tawhed-versions  (update_themes)      see inc/admin/manage-versions.php
 *
 * Every screen is one root div filled by its script; data arrives as JSON, reads and writes go through REST.
 * WordPress's own term screens for sheikhs and series lead here.
 *
 * REST: GET/POST tawhed/v1/settings/slides, GET/POST tawhed/v1/settings/site
 * For the public templates: tawhed_get_slides( true ) and tawhed_get_site_settings().
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['tawhed_manage_hooks'] = array(); // hook suffix => screen key
/** Screen key => [menu label, capability, script]. The first one is also the top-level item. */
function tawhed_manage_screens() {
	$one = tawhed_one();
	return (array) apply_filters( 'tawhed_manage_screens', ( $one
		? array( 'identity' => array( 'هوية الموقع', 'manage_categories' ) ) // first there: the site's name, logo, sheikh and colours (inc/identity.php)
		: array( 'sheikhs' => array( 'الدعاة', 'manage_categories' ) ) ) + array(
		'series'   => array( tawhed_series_word(), 'manage_categories' ), // the section of the series (owner's name for it)
		'slider'   => array( 'السلايدر', 'edit_theme_options' ),
		'live'     => array( 'جدول البث', 'edit_theme_options' ), // inc/live.php
		'home'     => array( 'الرئيسية والقائمة', 'edit_theme_options' ),
		'contact'  => array( 'التواصل والاستشارات', 'edit_theme_options' ), // the social links and «أرسل استشارتك» (option tawhed_site)
		'numbers'  => array( 'أرقام العرض', 'edit_theme_options' ), // inc/numbers.php
		'seasons'  => array( 'ملفات المواسم', 'edit_theme_options' ), // inc/seasons.php
		'identity' => array( 'هوية الموقع', 'edit_theme_options' ), // inc/brand.php
		'about'    => array( tawhed_about_label(), 'edit_theme_options' ),
		'versions' => array( 'نسخ القالب', 'update_themes' ),
		'media'    => array( 'الوسائط', 'upload_files' ), // the media library in sections by use (inc/admin/media-library.php)
		'files'    => array( 'الملفات', 'upload_files' ),
		'accounts' => array( 'إدارة FTP', 'manage_options' ),
		'transfer' => array( 'نقل الملفات', 'manage_options' ), // inc/admin/transfer.php
		'relink'   => array( 'تحديث الروابط', 'manage_options' ), // inc/admin/relink.php
		( $one ? 'mirror' : 'sites' ) => array( $one ? 'المشاركة مع موقع التوحيد' : 'مواقع المشايخ', 'manage_options' ), // inc/admin/sync.php, mirror.php
		'revert'   => array( 'الرجوع إلى الشكل السابق', 'manage_options' ),
	) );
}

function tawhed_manage_url( $screen, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'tawhed-' . $screen ), $args ), admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	function () {
		$render = 'tawhed_manage_render';
		$first  = tawhed_people_screen();
		$top    = add_menu_page( 'إعدادات الموقع', 'إعدادات الموقع', 'manage_categories', 'tawhed-' . $first, $render, 'dashicons-admin-site-alt3', 58 );
		$GLOBALS['tawhed_manage_hooks'][ $top ] = $first;
		foreach ( tawhed_manage_screens() as $key => list( $label, $cap ) ) {
			$hook = add_submenu_page( 'tawhed-' . $first, $label, $label, $cap, 'tawhed-' . $key, $render );
			if ( $hook ) {
				$GLOBALS['tawhed_manage_hooks'][ $hook ] = $key;
			}
		}
		// WordPress's own term screens for sheikhs and series stay out of every menu.
		foreach ( tawhed_sections() as $s ) {
			foreach ( array( 'tawhed_sheikh', 'tawhed_series' ) as $tax ) {
				remove_submenu_page( 'edit.php?post_type=' . $s['type'], "edit-tags.php?taxonomy={$tax}&amp;post_type={$s['type']}" );
			}
		}
		remove_submenu_page( 'edit.php', 'edit-tags.php?taxonomy=tawhed_sheikh' );
		remove_submenu_page( 'edit.php', 'edit-tags.php?taxonomy=tawhed_series' );
	},
	100
);

// edit-tags.php / term.php for sheikhs and series → our screens.
foreach ( array( 'load-edit-tags.php', 'load-term.php' ) as $tawhed_hook ) {
	add_action(
		$tawhed_hook,
		function () {
			// phpcs:disable WordPress.Security.NonceVerification
			$tax = sanitize_key( $_REQUEST['taxonomy'] ?? '' );
			$map = array( 'tawhed_sheikh' => tawhed_people_screen(), 'tawhed_series' => 'series' );
			if ( ! isset( $map[ $tax ] ) || 'POST' === $_SERVER['REQUEST_METHOD'] ) {
				return;
			}
			$id = absint( $_GET['tag_ID'] ?? 0 );
			// phpcs:enable
			wp_safe_redirect( tawhed_manage_url( $map[ $tax ], $id ? array( 'edit' => $id ) : array() ) );
			exit;
		}
	);
}
add_filter(
	'get_edit_term_link',
	function ( $link, $term_id, $taxonomy ) {
		$map = array( 'tawhed_sheikh' => tawhed_people_screen(), 'tawhed_series' => 'series' );
		return isset( $map[ $taxonomy ] ) ? tawhed_manage_url( $map[ $taxonomy ], array( 'edit' => (int) $term_id ) ) : $link;
	},
	10,
	3
);

function tawhed_manage_render() {
	$key = $GLOBALS['tawhed_manage_hooks'][ current_filter() ] ?? '';
	echo '<div class="wrap"><div id="tawhed-screen" class="tve tvm tvm-' . esc_attr( $key ) . '" dir="rtl"><p class="tve-loading">جارٍ التحميل…</p></div></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$key = $GLOBALS['tawhed_manage_hooks'][ $hook ] ?? '';
		if ( ! $key ) {
			return;
		}
		tawhed_enqueue_admin_base();
		if ( in_array( $key, array( 'sheikhs', 'series', 'slider', 'about', 'media', 'identity', 'seasons' ), true ) ) {
			tawhed_enqueue_media_library(); // «الوسائط», in place of WordPress's media window
		}
		wp_enqueue_style( 'tawhed-manage', TAWHED_URI . '/assets/admin/manage.css', array( 'tawhed-admin' ), TAWHED_VERSION );
		if ( 'slider' === $key ) {
			wp_enqueue_style( 'tawhed-amiri', 'https://fonts.googleapis.com/css2?family=Amiri:wght@700&display=swap', array(), null );
			// The site's own slider renderer, so the preview is the home page's slide exactly (position, colours, effects).
			wp_enqueue_script( 'tawhed-slides', TAWHED_URI . '/assets/site/slides.js', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/slides.js' ) : TAWHED_VERSION, true );
		}
		wp_enqueue_script( 'tawhed-manage-common', TAWHED_URI . '/assets/admin/manage-common.js', array( 'tawhed-admin-common' ), TAWHED_VERSION, true );
		if ( 'about' === $key ) { // the page's own design and touches, for the live preview
			wp_enqueue_style( 'tawhed-about', TAWHED_URI . '/assets/site/about.css', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION );
			if ( tawhed_one() ) {
				wp_enqueue_style( 'tawhed-amiri', 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap', array(), null ); // the biography's font, as on the site
			}
			wp_enqueue_script( 'tawhed-about', TAWHED_URI . '/assets/site/about.js', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.js' ) : TAWHED_VERSION, true );
		}
		if ( in_array( $key, array( 'files', 'transfer', 'relink' ), true ) ) {
			wp_enqueue_script( 'tawhed-files', TAWHED_URI . '/assets/admin/files.js', array( 'wp-api-fetch', 'tawhed-admin-common' ), TAWHED_VERSION, true );
		}
		if ( 'files' === $key ) {
			wp_enqueue_script( 'tawhed-files-drop', TAWHED_URI . '/assets/admin/files-drop.js', array( 'tawhed-files', 'tawhed-manage-common' ), TAWHED_VERSION, true );
		}
		if ( in_array( $key, array( 'mirror', 'sites' ), true ) ) { // inc/admin/sync.php
			wp_enqueue_script( 'tawhed-mirror-list', TAWHED_URI . '/assets/admin/mirror-list.js', array( 'wp-api-fetch', 'tawhed-admin-common', 'tawhed-manage-common' ), TAWHED_VERSION, true );
		}
		$handle = 'tawhed-manage-' . $key;
		wp_enqueue_script( $handle, TAWHED_URI . "/assets/admin/manage-{$key}.js", array_merge( array( 'wp-api-fetch', 'tawhed-combo', 'tawhed-admin-common', 'tawhed-manage-common' ), in_array( $key, array( 'files', 'transfer', 'relink' ), true ) ? array( 'tawhed-files' ) : array(), 'media' === $key ? array( 'tawhed-media' ) : array(), 'slider' === $key ? array( 'tawhed-slides' ) : array() ), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( "assets/admin/manage-{$key}.js" ) : TAWHED_VERSION, true );
		$data = call_user_func( 'tawhed_manage_data_' . $key );
		// Real JSON (wp_localize_script would turn numbers and true/false into strings); HEX_TAG keeps </script> in a name harmless.
		wp_add_inline_script( $handle, 'window.TAWHED_M = ' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);

/* ------------------------------------------------------------------ data for each screen */

/** Sections that use a taxonomy: [key, plural, post type, icon]. */
function tawhed_manage_sections_with( $flag ) {
	$out = array();
	foreach ( tawhed_sections() as $key => $s ) {
		if ( $s[ $flag ] ) {
			$out[] = array( 'key' => $key, 'plural' => $s['plural'], 'type' => $s['type'], 'ti' => $s['ti'], 'editor' => tawhed_screen_url( $key, 'editor' ) );
		}
	}
	return $out;
}

/**
 * How many items (any status but trash) each term has in each post type, in one query.
 *
 * @return array<int,array<string,int>> term_id => [post_type => count]
 */
function tawhed_manage_term_counts( $taxonomy ) {
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT tt.term_id AS term_id, p.post_type AS post_type, COUNT(*) AS n
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
			WHERE tt.taxonomy = %s AND p.post_status IN ('publish','draft','pending','future','private')
			GROUP BY tt.term_id, p.post_type",
			$taxonomy
		)
	);
	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->term_id ][ $r->post_type ] = (int) $r->n;
	}
	return $out;
}

function tawhed_manage_data_sheikhs() {
	$counts = tawhed_manage_term_counts( 'tawhed_sheikh' );
	$list   = array();
	$terms  = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
	update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
	foreach ( $terms as $t ) {
		$p      = tawhed_sheikh_parts( $t );
		$list[] = array(
			'id'     => $t->term_id,
			'name'   => $t->name,
			'title'  => $p['title'],
			'dr'     => 'dr' === get_term_meta( $t->term_id, 'tawhed_title', true ),
			'kind'   => tawhed_sheikh_kind( $t ),
			'late'   => $p['late'],
			'photo'  => $p['photo'],
			'order'  => (int) get_term_meta( $t->term_id, 'tawhed_order', true ),
			'reciter' => (bool) get_term_meta( $t->term_id, 'tawhed_reciter', true ),
			'counts' => (object) ( $counts[ $t->term_id ] ?? array() ),
			'link'   => (string) get_term_link( $t ),
		);
	}
	return array(
		'sheikhs'  => $list,
		'sections' => tawhed_manage_sections_with( 'people' ),
		'editId'   => absint( $_GET['edit'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
	);
}

function tawhed_manage_data_media() {
	return array();
}

function tawhed_manage_data_files() {
	list( , , $label ) = tawhed_upload_base();
	return array( 'base' => $label, 'accounts' => array_map( fn( $a ) => array( 'id' => $a['id'], 'name' => $a['name'], 'kind' => $a['kind'] ), tawhed_file_accounts() ), 'canAccounts' => current_user_can( 'manage_options' ), 'accountsUrl' => tawhed_manage_url( 'accounts' ), 'sheikhs' => tawhed_admin_sheikhs(), 'canReplace' => tawhed_files_can( '', 'change' ) );
}

function tawhed_manage_data_accounts() {
	return array( 'accounts' => tawhed_file_accounts(), 'home' => tawhed_accounts_home(), 'ftp' => function_exists( 'ftp_connect' ), 'filesUrl' => tawhed_manage_url( 'files' ) );
}

function tawhed_manage_data_revert() {
	return array( 'counts' => tawhed_revert_counts() );
}

/**
 * The sheikh of each series: a series has no sheikh of its own, the site shows its lessons' (inc/front/data.php).
 * [series term id => [the sheikh of most of its lessons, how many sheikhs its lessons have]], in one query.
 */
function tawhed_series_sheikhs() {
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT t1.term_id AS series, t2.term_id AS sheikh, COUNT(*) AS n
		FROM {$wpdb->term_relationships} r1
		JOIN {$wpdb->term_taxonomy} t1 ON t1.term_taxonomy_id = r1.term_taxonomy_id AND t1.taxonomy = 'tawhed_series'
		JOIN {$wpdb->term_relationships} r2 ON r2.object_id = r1.object_id
		JOIN {$wpdb->term_taxonomy} t2 ON t2.term_taxonomy_id = r2.term_taxonomy_id AND t2.taxonomy = 'tawhed_sheikh'
		GROUP BY t1.term_id, t2.term_id"
	);
	$out = array();
	foreach ( (array) $rows as $r ) {
		$s = (int) $r->series;
		if ( ! isset( $out[ $s ] ) ) {
			$out[ $s ] = array( 0, 0, 0 ); // sheikh, its lessons, number of sheikhs
		}
		++$out[ $s ][2];
		if ( (int) $r->n > $out[ $s ][1] ) {
			$out[ $s ][0] = (int) $r->sheikh;
			$out[ $s ][1] = (int) $r->n;
		}
	}
	return array_map( fn( $x ) => array( $x[0], $x[2] ), $out );
}

function tawhed_manage_data_series() {
	$counts = tawhed_manage_term_counts( 'tawhed_series' );
	$list   = array();
	$terms  = get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) );
	$who    = tawhed_series_sheikhs();
	tawhed_sheikh_pics( true ); // as the items are now, not as kept an hour ago
	update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
	foreach ( $terms as $t ) {
		$list[] = array(
			'sheikh'      => $who[ $t->term_id ][0] ?? 0, // the sheikh of most of its lessons (0: none)
			'sheikhs'     => $who[ $t->term_id ][1] ?? 0, // how many different sheikhs its lessons have
			'id'          => $t->term_id,
			'name'        => $t->name,
			'description' => $t->description,
			'image'       => (string) get_term_meta( $t->term_id, 'tawhed_image', true ),
			'thumb'       => tawhed_series_image( $t->term_id ), // its own picture, else its first lesson's (for the card)
			'topic'       => (string) get_term_meta( $t->term_id, 'tawhed_topic', true ),
			'counts'      => (object) ( $counts[ $t->term_id ] ?? array() ),
			'link'        => (string) get_term_link( $t ),
		);
	}
	return array(
		'series'   => $list,
		'sheikhs'  => tawhed_admin_sheikhs(),
		'topics'   => tawhed_get_topics(),
		'sections' => tawhed_manage_sections_with( 'series' ),
		'editId'   => absint( $_GET['edit'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
		'order'    => absint( $_GET['order'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
	);
}

function tawhed_manage_data_slider() {
	$sections = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$sections[] = array(
			'key'     => $key,
			'type'    => $s['type'],
			'plural'  => $s['plural'],
			'single'  => $s['single'],
			'ti'      => $s['ti'],
			'archive' => (string) get_post_type_archive_link( $s['type'] ),
		);
	}
	$series = array();
	foreach ( get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) ) as $t ) {
		$series[] = array(
			'id'    => $t->term_id,
			'name'  => $t->name,
			'image' => (string) get_term_meta( $t->term_id, 'tawhed_image', true ),
			'topic' => (string) get_term_meta( $t->term_id, 'tawhed_topic', true ),
			'text'  => wp_strip_all_tags( $t->description ),
			'count' => (int) $t->count,
			'link'  => (string) get_term_link( $t ),
		);
	}
	return array(
		'slides'    => tawhed_get_slides(),
		'auto'      => get_option( 'tawhed_slides' ) ? array() : tawhed_auto_slides(), // what the home page shows while no slide is saved
		'sheikhs'   => tawhed_admin_sheikhs(),
		'sections'  => $sections,
		'series'    => $series,
		'seriesUrl' => tawhed_url( 'series' ), // المنصة العلمية
		'homeUrl'   => home_url( '/' ),
		'today'     => current_time( 'Y-m-d' ),
	);
}

function tawhed_manage_data_home() {
	return array(
		'site'   => tawhed_get_site_settings(),
		'blocks' => tawhed_home_blocks(),
		'menu'   => tawhed_menu_defaults(),
	);
}

function tawhed_manage_data_contact() {
	return array(
		'site'   => tawhed_get_site_settings(),
		'social' => tawhed_social_networks(),
		'home'   => home_url( '/' ),
	);
}

/* ------------------------------------------------------------------ the slider option */

const TAWHED_SLIDE_TONES = array( 'dark', 'burgundy', 'green' );

/** Kinds of site item a slide can point at: every section's post type, or a series. */
function tawhed_slide_source_types() {
	return array_merge( array_values( wp_list_pluck( tawhed_sections(), 'type' ) ), array( 'series' ) );
}

/**
 * The slides as saved. $live = only what the home page shows now: switched on, inside its dates, with a title.
 *
 * Slide: { id, on, icon, kicker, title, text, image, tone, sheikh (term id), btn1:{label,href}, btn2:{label,href}|null,
 *          from, to (Y-m-d or ''), source:{type,id}|null, look:{pos,mpos,valign,btn,btn2,fx,shade,tint} }
 */
function tawhed_get_slides( $live = false ) {
	$slides = get_option( 'tawhed_slides', array() );
	$slides = is_array( $slides ) ? $slides : array();
	if ( ! $live ) {
		return $slides;
	}
	$today = current_time( 'Y-m-d' );
	$live  = array_values(
		array_filter(
			$slides,
			fn( $s ) => ! empty( $s['on'] ) && '' !== $s['title'] && ( ! $s['from'] || $s['from'] <= $today ) && ( ! $s['to'] || $s['to'] >= $today )
		)
	);
	// The site's slider (assets/site/slides.js) shows the sheikh by full name, and a slide's default background is
	// the picture of the item it points at.
	foreach ( $live as &$s ) {
		$sid         = (int) ( $s['sheikh'] ?? 0 );
		$term        = $sid ? get_term( $sid, 'tawhed_sheikh' ) : null;
		$s['sheikh'] = $term && ! is_wp_error( $term ) ? tawhed_sheikh_fullname( $term ) : '';
		if ( '' === (string) $s['image'] ) {
			// Its source, or (a slide saved before it kept one: the automatic slides saved from the dashboard) the item or
			// series its button opens (owner, 12 Dec 2026: such slides showed no picture).
			$src        = ! empty( $s['source'] ) ? $s['source'] : tawhed_slide_source_of( $s['btn1']['href'] ?? '' );
			$s['image'] = $src ? tawhed_slide_picture( $src ) : '';
		}
		$s['image'] = tawhed_safe_url( $s['image'] ); // placed as it is in CSS url(…) by the slider
		// A button saved with a former address of this site (e.g. /ser/32/ before المنصة moved to /plt/) gets the
		// current one, so a click never waits on a redirect (0.6.8).
		foreach ( array( 'btn1', 'btn2' ) as $b ) {
			if ( ! empty( $s[ $b ]['href'] ) ) {
				$s[ $b ]['href'] = tawhed_slide_fresh_href( $s[ $b ]['href'] );
			}
		}
	}
	unset( $s );
	// No slide saved on the dashboard: the newest real items of the site, so the home page never starts empty.
	return $slides ? $live : tawhed_auto_slides(); // slides saved but all switched off: no slider
}

/** A slide's picture from its source: a series' picture; an item's own picture, or for a YouTube video YouTube's. */
function tawhed_slide_picture( $src ) {
	$id = (int) ( $src['id'] ?? 0 );
	if ( ! $id ) {
		return '';
	}
	if ( 'series' === ( $src['type'] ?? '' ) ) {
		return (string) tawhed_series_image( $id );
	}
	$img = function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $id, 'wide' ) : (string) get_the_post_thumbnail_url( $id, 'large' );
	if ( '' === (string) $img && 'youtube' === get_post_meta( $id, 'tawhed_media_kind', true ) ) {
		$yt  = (string) get_post_meta( $id, 'tawhed_youtube_id', true );
		$img = preg_match( '/^[\w-]{11}$/', $yt ) ? 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' : '';
	}
	return (string) $img;
}

/** The item or series a link on this site opens: { type, id } (as a slide's source) or null. */
function tawhed_slide_source_of( $href ) {
	$href = (string) $href;
	if ( '' === $href ) {
		return null;
	}
	$path = trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' );
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
		$path = substr( $path, strlen( $base ) + 1 );
	}
	$host = wp_parse_url( $href, PHP_URL_HOST );
	if ( $host && strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return null; // another site
	}
	if ( preg_match( '~^plt/(\d+)$~', $path, $m ) && term_exists( (int) $m[1], 'tawhed_series' ) ) {
		return array( 'type' => 'series', 'id' => (int) $m[1] );
	}
	// Only a section's own address («vid/12», «aud/7»…): «shk/20» or an old «ser/32» is not item 20 or 32 (review).
	$pre = implode( '|', array_map( 'preg_quote', array_filter( array_values( tawhed_permalink_types() ) ) ) );
	$id  = ( $pre && preg_match( '~^(?:' . $pre . ')/(\d+)$~', $path, $m ) ) ? (int) $m[1] : ( preg_match( '~^[a-z]+/\d+$~', $path ) ? 0 : url_to_postid( $href ) );
	$type = $id ? get_post_type( $id ) : '';
	return ( $type && in_array( $type, tawhed_slide_source_types(), true ) ) ? array( 'type' => $type, 'id' => $id ) : null;
}

/**
 * Automatic slides (only while no slide is saved): the newest series, video, book, article and magazine issue, each
 * with its own picture, its sheikh and a button to it. Only what exists is shown; nothing is invented.
 * Kept for an hour, and cleared with the site's data file whenever content changes.
 */
function tawhed_auto_slides() {
	// The links are kept with the address scheme they were built with: a change of version or of permalinks rebuilds
	// them (0.6.8: a slide kept /ser/32/ after المنصة moved to /plt/ and went through a redirect on every click).
	$key    = TAWHED_VERSION . '|' . get_option( 'permalink_structure' );
	$cached = get_transient( 'tawhed_auto_slides' );
	if ( is_array( $cached ) && ( $cached['key'] ?? '' ) === $key && is_array( $cached['slides'] ?? null ) ) {
		return $cached['slides'];
	}
	$one   = function ( $type ) {
		$p = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => 1, 'no_found_rows' => true ) );
		return $p ? $p[0] : null;
	};
	$who   = function ( $id ) {
		$t = get_the_terms( $id, 'tawhed_sheikh' );
		return ( $t && ! is_wp_error( $t ) ) ? tawhed_sheikh_fullname( $t[0] ) : '';
	};
	$pic   = fn( $id ) => tawhed_safe_url( function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $id, 'wide' ) : get_the_post_thumbnail_url( $id, 'large' ) );
	$slide = fn( $id, $icon, $kicker, $title, $sheikh, $image, $tone, $b1, $u1, $b2, $u2, $text = '' ) => array(
		'id' => 'auto-' . $id, 'on' => true, 'icon' => $icon, 'kicker' => $kicker, 'title' => html_entity_decode( (string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'text' => html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), // plain text: the slider and its editor escape it themselves
		'image' => $image, // (12 Dec 2026: it had slipped into the comment above, and no automatic slide had its picture)
		'tone' => $tone, 'sheikh' => $sheikh, 'btn1' => array( 'label' => $b1, 'href' => $u1 ), 'btn2' => $b2 ? array( 'label' => $b2, 'href' => $u2 ) : null,
		'from' => '', 'to' => '', 'source' => tawhed_slide_source_of( $u1 ), // kept when saved from the dashboard: its picture follows the item
	);
	$out = array();
	// The newest series with lessons.
	$series = get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => true, 'orderby' => 'term_id', 'order' => 'DESC', 'number' => 1 ) );
	if ( $series && ! is_wp_error( $series ) ) {
		$t      = $series[0];
		$lesson = get_posts( array( 'post_type' => array( 'tawhed_audio', 'tawhed_video' ), 'posts_per_page' => 1, 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => 'tawhed_series', 'terms' => $t->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$image  = tawhed_safe_url( tawhed_series_image( $t->term_id ) );
		$out[]  = $slide( 's' . $t->term_id, 'ti-list-numbers', 'سلسلة علمية', $t->name, $lesson ? $who( $lesson[0]->ID ) : '', $image, 'dark', 'ابدأ السلسلة', get_term_link( $t ), tawhed_one() ? 'كل السلاسل' : 'المنصة العلمية', tawhed_url( 'series' ) );
	}
	$v = $one( 'tawhed_video' );
	if ( $v ) {
		$image = tawhed_safe_url( tawhed_slide_picture( array( 'type' => 'tawhed_video', 'id' => $v->ID ) ) ); // the designed picture first; YouTube's only without it
		$out[] = $slide( $v->ID, 'ti-video', 'جديد المرئيات', get_the_title( $v ), $who( $v->ID ), $image, 'burgundy', 'شاهد الآن', get_permalink( $v ), 'كل المرئيات', tawhed_url( 'videos' ) );
	}
	$b = $one( 'tawhed_book' );
	if ( $b ) {
		$out[] = $slide( $b->ID, 'ti-books', 'جديد الكتب', get_the_title( $b ), $who( $b->ID ), $pic( $b->ID ), 'green', 'اقرأ الكتاب', get_permalink( $b ), 'المكتبة', tawhed_url( 'library' ) );
	}
	$a = $one( 'tawhed_article' );
	if ( $a ) {
		$out[] = $slide( $a->ID, 'ti-article', 'جديد المقالات', get_the_title( $a ), $who( $a->ID ), $pic( $a->ID ), 'dark', 'اقرأ المقال', get_permalink( $a ), 'كل المقالات', tawhed_url( 'articles' ), has_excerpt( $a ) ? get_the_excerpt( $a ) : wp_trim_words( tawhed_plain_text( $a->post_content ), 22, '…' ) );
	}
	$m = tawhed_one() ? null : $one( 'tawhed_magazine' );
	if ( $m ) {
		$out[] = $slide( $m->ID, 'ti-news', 'جديد مجلة التوحيد', get_the_title( $m ), '', $pic( $m->ID ), 'green', 'تصفّح العدد', get_permalink( $m ), 'كل الأعداد', tawhed_url( 'magazine' ) );
	}
	set_transient( 'tawhed_auto_slides', array( 'key' => $key, 'slides' => $out ), HOUR_IN_SECONDS );
	return $out;
}

/** A link on this site at a former address → its current address; anything else as it is. */
function tawhed_slide_fresh_href( $href ) {
	$href = (string) $href;
	if ( ! function_exists( 'tawhed_old_link_target' ) ) {
		return $href;
	}
	$home = home_url( '/' );
	if ( 0 === strpos( $href, $home ) ) {
		$rest = substr( $href, strlen( $home ) );
	} elseif ( preg_match( '~^/(?!/)~', $href ) ) {
		$base = (string) wp_parse_url( $home, PHP_URL_PATH );
		$rest = 0 === strpos( $href, $base ) ? substr( $href, strlen( $base ) ) : ltrim( $href, '/' );
	} else {
		return $href;
	}
	if ( false !== strpbrk( $rest, '?#' ) || '' === trim( $rest, '/' ) ) {
		return $href;
	}
	$now = tawhed_old_link_target( $rest );
	return $now ? $now : $href;
}

/** Link targets: full http(s) URLs, or paths on this site. */
function tawhed_sanitize_href( $href ) {
	$href = trim( (string) $href );
	if ( '' === $href ) {
		return '';
	}
	if ( preg_match( '~^/(?!/)~', $href ) ) {
		return esc_url_raw( $href );
	}
	return esc_url_raw( $href, array( 'http', 'https' ) );
}

function tawhed_sanitize_slides( $value ) {
	$out = array();
	foreach ( array_slice( (array) $value, 0, 30 ) as $s ) {
		if ( ! is_array( $s ) ) {
			continue;
		}
		$btn = function ( $b ) {
			if ( ! is_array( $b ) ) {
				return null;
			}
			$label = sanitize_text_field( $b['label'] ?? '' );
			$href  = tawhed_sanitize_href( $b['href'] ?? '' );
			return '' === $label && '' === $href ? null : array( 'label' => $label, 'href' => $href );
		};
		$date   = fn( $d ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ) ? (string) $d : '';
		$source = null;
		if ( is_array( $s['source'] ?? null ) && in_array( $s['source']['type'] ?? '', tawhed_slide_source_types(), true ) && absint( $s['source']['id'] ?? 0 ) ) {
			$source = array( 'type' => $s['source']['type'], 'id' => absint( $s['source']['id'] ) );
		}
		$icon  = sanitize_html_class( $s['icon'] ?? '' );
		$out[] = array(
			'id'     => substr( sanitize_key( $s['id'] ?? '' ), 0, 40 ) ?: 'sl-' . wp_generate_password( 8, false ),
			'on'     => rest_sanitize_boolean( $s['on'] ?? false ),
			'icon'   => 0 === strpos( $icon, 'ti-' ) ? $icon : '',
			'kicker' => sanitize_text_field( $s['kicker'] ?? '' ),
			'title'  => sanitize_text_field( $s['title'] ?? '' ),
			'text'   => sanitize_textarea_field( $s['text'] ?? '' ),
			'image'  => esc_url_raw( $s['image'] ?? '', array( 'http', 'https' ) ),
			'tone'   => in_array( $s['tone'] ?? '', TAWHED_SLIDE_TONES, true ) ? $s['tone'] : 'dark',
			'sheikh' => absint( $s['sheikh'] ?? 0 ),
			'btn1'   => $btn( $s['btn1'] ?? null ),
			'btn2'   => $btn( $s['btn2'] ?? null ),
			'from'   => $date( $s['from'] ?? '' ),
			'to'     => $date( $s['to'] ?? '' ),
			'source' => $source,
			'look'   => tawhed_sanitize_slide_look( $s['look'] ?? array() ),
		);
	}
	return $out;
}

/**
 * A slide's look (see LOOK in assets/site/slides.js): text position, main button colour (preset or #hex), second
 * button style, background effect, and the layer over the picture. Anything unknown falls back to the approved design.
 */
function tawhed_sanitize_slide_look( $look ) {
	$look  = is_array( $look ) ? $look : array();
	$pick  = fn( $k, $allowed ) => in_array( $look[ $k ] ?? '', $allowed, true ) ? $look[ $k ] : $allowed[0];
	$btn   = (string) ( $look['btn'] ?? '' );
	return array(
		'pos'    => $pick( 'pos', array( 'start', 'center', 'end' ) ),
		'mpos'   => $pick( 'mpos', array( 'center', 'start', 'end' ) ), // on phones, apart (centred by default)
		'valign' => $pick( 'valign', array( 'middle', 'top', 'bottom' ) ),
		'btn'    => in_array( $btn, array( 'gold', 'white', 'burgundy', 'green' ), true ) || preg_match( '/^#[0-9a-fA-F]{6}$/', $btn ) ? $btn : 'gold',
		'btn2'   => $pick( 'btn2', array( 'outline', 'glass', 'white' ) ),
		'fx'     => $pick( 'fx', array( 'zoom', 'pan', 'blur', 'none' ) ),
		'shade'  => $pick( 'shade', array( 'medium', 'light', 'strong', 'none' ) ),
		'tint'   => $pick( 'tint', array( 'dark', 'burgundy', 'green', 'black' ) ),
	);
}

/* ------------------------------------------------------------------ the site option (home blocks, menu, social, about) */

/** Home blocks in their default order: key => [label, icon, default count]. The counts are the approved design's. */
function tawhed_home_blocks() {
	// key => [label, icon, default count, shown by default]
	$one    = tawhed_one();
	$blocks = array(
		// «بقلم المشرف» right under the slider (owner's request, 10 Dec 2026); shown only while the section is on and has items.
		'msh'         => array( $one ? tawhed_msh_label() : '', 'ti-pencil', 5, true ),
		'videos'      => array( 'المرئيات', 'ti-video', 8, true ),
		'recitations' => array( 'التلاوات', 'ti-book', 5, true ), // as many as the audio beside them (owner's request, 11 Dec 2026)
		'audio'       => array( 'الصوتيات', 'ti-headphones', 5, true ),
		'series'      => array( tawhed_series_word(), 'ti-list-numbers', 8, true ),
		'books'       => array( 'الكتب', 'ti-books', 10, true ),
		'articles'    => array( 'المقالات', 'ti-article', 5, true ),
		'consult'     => array( 'استشارات', 'ti-message-question', 5, true ),
		'magazine'    => array( 'مجلة التوحيد', 'ti-news', 8, true ),
		'duaat'       => array( 'الدعاة', 'ti-users', 12, true ),
	);
	foreach ( $one ? array( 'magazine', 'duaat' ) : array( 'msh' ) as $k ) {
		unset( $blocks[ $k ] );
	}
	return (array) apply_filters( 'tawhed_home_blocks', $blocks );
}

/** Top menu items in their default order: key => [label, default URL, shown by default]. */
function tawhed_menu_defaults() {
	$arch = fn( $type ) => (string) get_post_type_archive_link( $type );
	$menu = array(
		'home'        => array( 'الرئيسية', home_url( '/' ), true ),
		'recitations' => array( 'تلاوات', $arch( 'tawhed_recitation' ), true ),
		'videos'      => array( 'مرئيات', $arch( 'tawhed_video' ), true ),
		'audio'       => array( 'صوتيات', $arch( 'tawhed_audio' ), true ),
		'library'     => array( 'المكتبة', tawhed_url( 'library' ), true ), // الكتب، المقالات والمجلة in one page
		'consult'     => array( 'استشارات', $arch( 'tawhed_consult' ), true ),
		'duaat'       => array( 'الدعاة', tawhed_url( 'duaat' ), true ),
		'series'      => array( tawhed_one() ? 'السلاسل' : 'المنصة', tawhed_url( 'series' ), true ), // all series by specialty; replaces «السلاسل»
		'magazine'    => array( 'مجلة التوحيد', $arch( 'tawhed_magazine' ), false ),
		'articles'    => array( 'المقالات', $arch( 'tawhed_article' ), false ),
	);
	if ( tawhed_one() ) {
		unset( $menu['duaat'], $menu['magazine'] );
	}
	return (array) apply_filters( 'tawhed_menu_defaults', $menu );
}

/** Social networks in display order: key => [label, icon]. */
function tawhed_social_networks() {
	return (array) apply_filters( 'tawhed_social_networks', array(
		'facebook'   => array( 'فيسبوك', 'ti-brand-facebook' ),
		'youtube'    => array( 'يوتيوب', 'ti-brand-youtube' ),
		'telegram'   => array( 'تليجرام', 'ti-brand-telegram' ),
		'whatsapp'   => array( 'واتساب', 'ti-brand-whatsapp' ),
		'x'          => array( 'إكس (تويتر)', 'ti-brand-x' ),
		'instagram'  => array( 'إنستجرام', 'ti-brand-instagram' ),
		'tiktok'     => array( 'تيك توك', 'ti-brand-tiktok' ),
		'soundcloud' => array( 'ساوند كلاود', 'ti-brand-soundcloud' ),
	) );
}

/**
 * The site settings with defaults filled in.
 *
 * home:   [{key, on, count}] in display order
 * menu:   [{key, label, url, on}] in display order; url '' = the item's default; custom items have keys "custom-…"
 * social: {network: url}; '' = hidden
 * about:  page id whose content the footer's «عن الجمعية» window shows (0 = hidden)
 */
function tawhed_get_site_settings() {
	$saved = get_option( 'tawhed_site', array() );
	$saved = is_array( $saved ) ? $saved : array();
	return tawhed_sanitize_site( $saved );
}

// Once: a site that kept the old count of recitations (4) takes the new one (5); a count chosen since stays.
add_action(
	'init',
	function () {
		if ( get_option( 'tawhed_mig_rec5' ) ) {
			return;
		}
		$site = get_option( 'tawhed_site', array() );
		if ( is_array( $site ) && ! empty( $site['home'] ) && is_array( $site['home'] ) ) {
			foreach ( $site['home'] as &$b ) {
				if ( is_array( $b ) && 'recitations' === ( $b['key'] ?? '' ) && 4 === (int) ( $b['count'] ?? 0 ) ) {
					$b['count'] = 5;
				}
			}
			unset( $b );
			update_option( 'tawhed_site', $site );
		}
		update_option( 'tawhed_mig_rec5', 1, true );
	}
);

/** The menu as the public header needs it: shown items only, each with its final URL. */
function tawhed_get_menu_items() {
	$defaults = tawhed_menu_defaults();
	$out      = array();
	foreach ( tawhed_get_site_settings()['menu'] as $m ) {
		if ( $m['on'] ) {
			$url = $m['url'] ?: ( $defaults[ $m['key'] ][1] ?? '' );
			if ( $url ) {
				$out[] = array( 'key' => $m['key'], 'label' => $m['label'], 'url' => $url );
			}
		}
	}
	return (array) apply_filters( 'tawhed_menu_shown', $out );
}

function tawhed_sanitize_site( $value ) {
	$value = is_array( $value ) ? $value : array();

	// Home blocks: every known block exactly once, saved order first.
	$blocks = tawhed_home_blocks();
	$home   = array();
	foreach ( (array) ( $value['home'] ?? array() ) as $b ) {
		$key = is_array( $b ) ? sanitize_key( $b['key'] ?? '' ) : '';
		if ( isset( $blocks[ $key ] ) && ! isset( $home[ $key ] ) ) {
			$home[ $key ] = array( 'key' => $key, 'on' => rest_sanitize_boolean( $b['on'] ?? true ), 'count' => max( 1, min( 24, absint( $b['count'] ?? $blocks[ $key ][2] ) ) ) );
		}
	}
	foreach ( $blocks as $key => $b ) {
		if ( ! isset( $home[ $key ] ) ) {
			$new = array( 'key' => $key, 'on' => $b[3] ?? true, 'count' => $b[2] );
			// A block new to a saved order goes to the end, but «بقلم المشرف» goes first, under the slider.
			$home = 'msh' === $key ? array( $key => $new ) + $home : $home + array( $key => $new );
		}
	}

	// Menu: known items once each, plus up to 10 custom links.
	$defaults = tawhed_menu_defaults();
	$menu     = array();
	$custom   = 0;
	foreach ( (array) ( $value['menu'] ?? array() ) as $m ) {
		if ( ! is_array( $m ) ) {
			continue;
		}
		$key = sanitize_key( $m['key'] ?? '' );
		$url = tawhed_sanitize_href( $m['url'] ?? '' );
		if ( isset( $defaults[ $key ] ) && ! isset( $menu[ $key ] ) ) {
			$label        = sanitize_text_field( $m['label'] ?? '' );
			if ( 'series' === $key && in_array( $label, array( 'السلاسل', 'المنصة العلمية', 'المنصة' ), true ) ) {
				$label = ''; // saved before المنصة العلمية replaced the series page: take the new name
			}
			if ( 'series' === $key && in_array( untrailingslashit( $url ), array( home_url( '/series' ), '/series' ), true ) ) {
				$url = '';
			}
			$menu[ $key ] = array( 'key' => $key, 'label' => '' !== $label ? $label : $defaults[ $key ][0], 'url' => $url === $defaults[ $key ][1] ? '' : $url, 'on' => rest_sanitize_boolean( $m['on'] ?? true ) );
		} elseif ( 0 === strpos( $key, 'custom-' ) && $custom < 10 && ! isset( $menu[ $key ] ) ) {
			$label = sanitize_text_field( $m['label'] ?? '' );
			if ( '' !== $label && '' !== $url ) {
				$menu[ $key ] = array( 'key' => $key, 'label' => $label, 'url' => $url, 'on' => rest_sanitize_boolean( $m['on'] ?? true ) );
				++$custom;
			}
		}
	}
	foreach ( $defaults as $key => $d ) {
		if ( ! isset( $menu[ $key ] ) ) {
			$menu[ $key ] = array( 'key' => $key, 'label' => $d[0], 'url' => '', 'on' => $d[2] );
		}
	}

	// Never saved yet on موقع التوحيد: its own accounts, so the footer is not empty on install. A sheikh's site has none by
	// default: it fills in its own in «التواصل والاستشارات».
	if ( ! tawhed_one() && ! isset( $value['social'] ) ) {
		$value['social'] = array(
			'facebook' => 'https://www.facebook.com/altawhedneteg/',
			'youtube'  => 'https://www.youtube.com/@altawhedneteg',
			'telegram' => 'https://t.me/altawhedneteg',
		);
	}
	$social = array();
	foreach ( tawhed_social_networks() as $key => $n ) {
		$social[ $key ] = esc_url_raw( trim( (string) ( $value['social'][ $key ] ?? '' ) ), array( 'http', 'https' ) );
	}

	// «أرسل استشارتك»'s Telegram bot: the one set in the settings, else the association's consultation bot; on a sheikh's site
	// the Telegram link in the social links when it is a bot («…bot»), else none: the site's own form.
	$ask_bot = tawhed_sanitize_href( $value['ask_bot'] ?? '' );
	if ( '' === $ask_bot ) {
		if ( ! tawhed_one() ) {
			$ask_bot = 'https://t.me/altawhedftawabot';
		} else {
			$ask_bot = preg_match( '~^https://(t\\.me|telegram\\.me)/[A-Za-z0-9_]{2,}bot/?$~i', (string) ( $social['telegram'] ?? '' ) ) ? $social['telegram'] : '';
		}
	}

	$about = absint( $value['about'] ?? 0 );
	if ( $about && 'page' !== get_post_type( $about ) ) {
		$about = 0;
	}

	return (array) apply_filters( 'tawhed_site_settings', array(
		'home'    => array_values( $home ),
		'menu'    => array_values( $menu ),
		'social'  => $social,
		'about'   => $about,
		// «أرسل استشارتك»: a link set here (a form elsewhere, WhatsApp, Telegram …), else the site's own form.
		'ask_url' => tawhed_sanitize_href( $value['ask_url'] ?? '' ),
		'ask_bot'  => $ask_bot,
		'ask_mode' => in_array( $value['ask_mode'] ?? '', array( 'bot', 'form', 'link' ), true ) ? $value['ask_mode'] : '',
	) + ( tawhed_one() ? array() : array(
		// The site's mode for a visitor who has not chosen one: light, dark, or as the visitor's device («auto»).
		'scheme'  => in_array( $value['scheme'] ?? '', array( 'light', 'dark' ), true ) ? $value['scheme'] : 'auto',
	) ), $value );
}

/** The site's default mode (light, dark or auto) as a script line, printed just before scheme.js. */
function tawhed_scheme_default_js() {
	$site = function_exists( 'tawhed_get_site_settings' ) ? tawhed_get_site_settings() : array();
	return 'window.TAWHED_SCHEME_DEFAULT=' . wp_json_encode( $site['scheme'] ?? 'auto' ) . ';';
}

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'edit_theme_options' );
		register_rest_route(
			'tawhed/v1',
			'/settings/slides',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					'callback'            => fn() => rest_ensure_response( array( 'slides' => tawhed_get_slides() ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'args'                => array( 'slides' => array( 'required' => true, 'type' => 'array' ) ),
					'callback'            => function ( WP_REST_Request $req ) {
						$slides = tawhed_sanitize_slides( $req['slides'] );
						update_option( 'tawhed_slides', $slides, true ); // read on every home page view
						return rest_ensure_response( array( 'slides' => $slides ) );
					},
				),
			)
		);
		// Specialties of المنصة العلمية: the ordered list, plus renames applied to the series that carry the old name.
		// A specialty still used by a series cannot be removed (its series are moved first).
		register_rest_route(
			'tawhed/v1',
			'/settings/topics',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_categories' ),
				'args'                => array(
					'topics'  => array( 'required' => true, 'type' => 'array' ),
					'renames' => array( 'type' => 'object', 'default' => array() ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$old     = tawhed_get_topics();
					$topics  = tawhed_sanitize_topics( $req['topics'] );
					$renames = array();
					foreach ( (array) $req['renames'] as $from => $to ) {
						$from = trim( sanitize_text_field( (string) $from ) );
						$to   = trim( sanitize_text_field( (string) $to ) );
						if ( '' !== $from && '' !== $to && $from !== $to && in_array( $from, $old, true ) && in_array( $to, $topics, true ) ) {
							$renames[ $from ] = $to;
						}
					}
					$used = array();
					foreach ( get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false, 'fields' => 'ids' ) ) as $tid ) {
						$used[ $tid ] = (string) get_term_meta( $tid, 'tawhed_topic', true );
					}
					foreach ( $old as $t ) {
						if ( ! in_array( $t, $topics, true ) && ! isset( $renames[ $t ] ) && in_array( $t, $used, true ) ) {
							return new WP_Error( 'tawhed_topic_used', 'التخصص «' . $t . '» فيه سلاسل، فانقلها إلى تخصص آخر قبل حذفه.', array( 'status' => 409 ) );
						}
					}
					foreach ( $used as $tid => $t ) {
						if ( isset( $renames[ $t ] ) ) {
							update_term_meta( $tid, 'tawhed_topic', $renames[ $t ] );
						}
					}
					update_option( 'tawhed_topics', $topics, false );
					return rest_ensure_response( array( 'topics' => $topics, 'renamed' => (object) $renames ) );
				},
			)
		);
		// The sheikh of a series (owner's request: «لا أستطيع تغيير اسم الشيخ في السلسلة»). A series takes its sheikh from
		// its lessons, so the chosen sheikh is set on every lesson of it: its audio and its video, in any status.
		register_rest_route(
			'tawhed/v1',
			'/series/(?P<id>\d+)/sheikh',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_categories' ) && current_user_can( 'edit_others_posts' ),
				'args'                => array( 'sheikh' => array( 'required' => true, 'type' => 'integer' ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$series = get_term( (int) $req['id'], 'tawhed_series' );
					$sheikh = get_term( (int) $req['sheikh'], 'tawhed_sheikh' );
					if ( ! $series || is_wp_error( $series ) ) {
						return new WP_Error( 'tawhed_series', 'السلسلة غير موجودة', array( 'status' => 404 ) );
					}
					if ( ! $sheikh || is_wp_error( $sheikh ) ) {
						return new WP_Error( 'tawhed_series', 'اختر شيخًا من القائمة', array( 'status' => 400 ) );
					}
					$ids = get_posts(
						array(
							'post_type'      => array( 'tawhed_audio', 'tawhed_video' ),
							'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
							'posts_per_page' => -1,
							'fields'         => 'ids',
							'no_found_rows'  => true,
							'tax_query'      => array( array( 'taxonomy' => 'tawhed_series', 'terms' => $series->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					);
					foreach ( $ids as $id ) {
						wp_set_object_terms( $id, array( $sheikh->term_id ), 'tawhed_sheikh' );
					}
					tawhed_front_invalidate(); // a change of terms only: the site's data is rebuilt
					return rest_ensure_response( array( 'sheikh' => $sheikh->term_id, 'lessons' => count( $ids ) ) );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/settings/site',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					'callback'            => fn() => rest_ensure_response( tawhed_get_site_settings() ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'callback'            => function ( WP_REST_Request $req ) {
						// Each screen sends its own part; the rest stays as saved.
						$site = tawhed_sanitize_site( array_merge( tawhed_get_site_settings(), (array) $req->get_json_params() ) );
						update_option( 'tawhed_site', $site, true ); // read on every page (menu, footer)
						return rest_ensure_response( $site );
					},
				),
			)
		);
	}
);
