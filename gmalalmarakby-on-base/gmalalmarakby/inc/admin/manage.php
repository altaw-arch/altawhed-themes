<?php
/**
 * «إعدادات الموقع»: the theme's own management screens in the dashboard.
 *
 *   الدعاة              tawhed-sheikhs   (manage_categories)  sheikh cards, add / edit / order / delete
 *   السلاسل             tawhed-series    (manage_categories)  series cards, add / edit / delete, lesson order
 *   شكل الواجهة         tawhed-look      (edit_theme_options) the name, the hero and the home page's words (inc/gm/look.php)
 *   نقل المحتوى القديم  tawhed-migrate   (manage_options)     the original theme's content (inc/gm/migrate.php)
 *   الرئيسية والقائمة   tawhed-home      (edit_theme_options) home blocks, top menu; option tawhed_site
 *   التواصل والاستشارات tawhed-contact   (edit_theme_options) social links, «أرسل استشارتك»; the same option
 *   نسخ القالب          tawhed-versions  (update_themes)      see inc/admin/manage-versions.php
 *
 * Every screen is one root div filled by its script; data arrives as JSON, reads and writes go through REST.
 * WordPress's own term screens for sheikhs and series lead here.
 *
 * REST: GET/POST tawhed/v1/settings/site
 * For the public templates: tawhed_get_site_settings().
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['tawhed_manage_hooks'] = array(); // hook suffix => screen key
/** Screen key => [menu label, capability, script]. The first one is also the top-level item. */
function tawhed_manage_screens() {
	return array(
		'identity' => array( 'هوية الموقع', 'manage_categories' ), // the site's name, logo, sheikh and colours (inc/identity.php)
		'look'     => array( 'شكل الواجهة', 'edit_theme_options' ), // inc/gm/look.php
		'series'   => array( 'السلاسل', 'manage_categories' ), // the section of the series (owner's name for it)
		'live'     => array( 'جدول البث', 'edit_theme_options' ), // inc/live.php
		'home'     => array( 'الرئيسية والقائمة', 'edit_theme_options' ),
		'contact'  => array( 'التواصل والاستشارات', 'edit_theme_options' ), // the social links and «أرسل استشارتك» (option tawhed_site)
		'numbers'  => array( 'أرقام العرض', 'edit_theme_options' ), // inc/numbers.php
		'seasons'  => array( 'ملفات المواسم', 'edit_theme_options' ), // inc/seasons.php
		'about'    => array( tawhed_about_label(), 'edit_theme_options' ),
		'versions' => array( 'نسخ القالب', 'update_themes' ),
		'media'    => array( 'الوسائط', 'upload_files' ), // the media library in sections by use (inc/admin/media-library.php)
		'files'    => array( 'الملفات', 'upload_files' ),
		'accounts' => array( 'إدارة FTP', 'manage_options' ),
		'transfer' => array( 'نقل الملفات', 'manage_options' ), // inc/admin/transfer.php
		'relink'   => array( 'تحديث الروابط', 'manage_options' ), // inc/admin/relink.php
		'mirror'   => array( 'المشاركة مع موقع التوحيد', 'manage_options' ), // inc/admin/sync.php, mirror.php
		'migrate'  => array( 'نقل المحتوى القديم', 'manage_options' ), // inc/gm/migrate.php
	);
}

function tawhed_manage_url( $screen, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'tawhed-' . $screen ), $args ), admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	function () {
		$render = 'tawhed_manage_render';
		$top    = add_menu_page( 'إعدادات الموقع', 'إعدادات الموقع', 'manage_categories', 'tawhed-identity', $render, 'dashicons-admin-site-alt3', 58 );
		$GLOBALS['tawhed_manage_hooks'][ $top ] = 'identity';
		foreach ( tawhed_manage_screens() as $key => list( $label, $cap ) ) {
			$hook = add_submenu_page( 'tawhed-identity', $label, $label, $cap, 'tawhed-' . $key, $render );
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
			$map = array( 'tawhed_sheikh' => 'identity', 'tawhed_series' => 'series' );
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
		$map = array( 'tawhed_sheikh' => 'identity', 'tawhed_series' => 'series' );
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
		if ( in_array( $key, array( 'identity', 'look', 'series', 'about', 'media', 'seasons' ), true ) ) {
			tawhed_enqueue_media_library(); // «الوسائط», in place of WordPress's media window
		}
		wp_enqueue_style( 'tawhed-manage', TAWHED_URI . '/assets/admin/manage.css', array( 'tawhed-admin' ), TAWHED_VERSION );
		wp_enqueue_script( 'tawhed-manage-common', TAWHED_URI . '/assets/admin/manage-common.js', array( 'tawhed-admin-common' ), TAWHED_VERSION, true );
		if ( 'about' === $key ) { // the page's own design and touches, for the live preview
			wp_enqueue_style( 'tawhed-about', TAWHED_URI . '/assets/site/about.css', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION );
			wp_enqueue_style( 'tawhed-amiri', 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap', array(), null ); // the biography's font, as on the site
			wp_enqueue_script( 'tawhed-about', TAWHED_URI . '/assets/site/about.js', array(), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.js' ) : TAWHED_VERSION, true );
		}
		if ( in_array( $key, array( 'files', 'transfer', 'relink' ), true ) ) {
			wp_enqueue_script( 'tawhed-files', TAWHED_URI . '/assets/admin/files.js', array( 'wp-api-fetch', 'tawhed-admin-common' ), TAWHED_VERSION, true );
		}
		if ( in_array( $key, array( 'mirror', 'sites' ), true ) ) { // inc/admin/sync.php
			wp_enqueue_script( 'tawhed-mirror-list', TAWHED_URI . '/assets/admin/mirror-list.js', array( 'wp-api-fetch', 'tawhed-admin-common', 'tawhed-manage-common' ), TAWHED_VERSION, true );
		}
		$handle = 'tawhed-manage-' . $key;
		wp_enqueue_script( $handle, TAWHED_URI . "/assets/admin/manage-{$key}.js", array_merge( array( 'wp-api-fetch', 'tawhed-combo', 'tawhed-admin-common', 'tawhed-manage-common' ), in_array( $key, array( 'files', 'transfer', 'relink' ), true ) ? array( 'tawhed-files' ) : array(), 'media' === $key ? array( 'tawhed-media' ) : array()), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( "assets/admin/manage-{$key}.js" ) : TAWHED_VERSION, true );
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

function tawhed_manage_data_media() {
	return array();
}

function tawhed_manage_data_files() {
	list( , , $label ) = tawhed_upload_base();
	return array( 'base' => $label, 'accounts' => array_map( fn( $a ) => array( 'id' => $a['id'], 'name' => $a['name'], 'kind' => $a['kind'] ), tawhed_file_accounts() ), 'canAccounts' => current_user_can( 'manage_options' ), 'accountsUrl' => tawhed_manage_url( 'accounts' ) );
}

function tawhed_manage_data_accounts() {
	return array( 'accounts' => tawhed_file_accounts(), 'home' => tawhed_accounts_home(), 'ftp' => function_exists( 'ftp_connect' ), 'filesUrl' => tawhed_manage_url( 'files' ) );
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

function tawhed_manage_data_home() {
	return array(
		'site'   => tawhed_get_site_settings(),
		'blocks' => tawhed_home_blocks(),
		'menu'   => tawhed_menu_defaults(),
		'src'    => gm_menu_src(), // which of the two menus the header shows
		'wpMenu' => array( 'has' => has_nav_menu( 'primary' ), 'url' => current_user_can( 'edit_theme_options' ) ? admin_url( 'nav-menus.php' ) : '' ),
		'widgets' => admin_url( 'widgets.php' ),
	);
}

function tawhed_manage_data_contact() {
	return array(
		'site'   => tawhed_get_site_settings(),
		'social' => tawhed_social_networks(),
		'home'   => home_url( '/' ),
	);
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

/* ------------------------------------------------------------------ the site option (home blocks, menu, social, about) */

/**
 * Home sections in their default order: key => [label, icon, default count (0: it has no number), shown by default]. The
 * original's six and counts; the others show once they have something.
 */
function tawhed_home_blocks() {
	return array(
		'live'        => array( 'البث المباشر', 'ti-broadcast', 6, true ),
		'seasons'     => array( 'ملفات المواسم', 'ti-moon-stars', 6, true ),
		'audio'       => array( 'الصوتيات', 'ti-headphones', 6, true ),
		'videos'      => array( 'المرئيات', 'ti-video', 6, true ),
		'recitations' => array( 'التلاوات', 'ti-book', 6, true ),
		'series'      => array( 'السلاسل العلمية', 'ti-list-numbers', 8, true ),
		'articles'    => array( 'المقالات', 'ti-article', 6, true ),
		'msh'         => array( tawhed_msh_label(), 'ti-pencil', 6, true ),
		'books'       => array( 'الكتب', 'ti-books', 6, true ),
		'consult'     => array( 'الاستشارات', 'ti-message-question', 6, true ),
		'about'       => array( tawhed_about_label(), 'ti-user', 0, true ),
	);
}

/**
 * Top menu items in their default order: key => [label, default URL, shown by default, only when it has something].
 * The original's six are always there; the sections it did not have show once they have items.
 */
function tawhed_menu_defaults() {
	return array(
		'home'        => array( 'الرئيسية', home_url( '/' ), true, false ),
		'audio'       => array( 'الصوتيات', tawhed_url( 'audio' ), true, false ),
		'videos'      => array( 'المرئيات', tawhed_url( 'videos' ), true, false ),
		'recitations' => array( 'التلاوات', tawhed_url( 'recitations' ), true, true ),
		'books'       => array( 'الكتب', tawhed_url( 'books' ), true, false ),
		'articles'    => array( 'المقالات', tawhed_url( 'articles' ), true, false ),
		'msh'         => array( tawhed_msh_label(), tawhed_url( 'msh' ), true, true ),
		'consult'     => array( 'الاستشارات', tawhed_url( 'consultations' ), true, false ),
		'about'       => array( tawhed_about_label(), tawhed_url( 'about' ), true, true ),
		'seasons'     => array( 'ملفات المواسم', tawhed_season_url(), true, true ),
		'series'      => array( 'السلاسل', tawhed_url( 'series' ), false, true ),
	);
}

/** Social networks in the original's order: key => [label, icon]. */
function tawhed_social_networks() {
	return array(
		'telegram'   => array( 'تيليجرام', 'ti-brand-telegram' ),
		'whatsapp'   => array( 'واتساب', 'ti-brand-whatsapp' ),
		'youtube'    => array( 'يوتيوب', 'ti-brand-youtube' ),
		'facebook'   => array( 'فيسبوك', 'ti-brand-facebook' ),
		'x'          => array( 'X', 'ti-brand-x' ),
		'soundcloud' => array( 'ساوند كلاود', 'ti-brand-soundcloud' ),
		'instagram'  => array( 'إنستجرام', 'ti-brand-instagram' ),
		'tiktok'     => array( 'تيك توك', 'ti-brand-tiktok' ),
	);
}

/** The menu the header shows: 'site' (made here) or 'wp' (WordPress's own, as the original used). Not chosen: WordPress's when one is assigned. */
function gm_menu_src() {
	$v = (string) ( tawhed_get_site_settings()['menu_src'] ?? '' );
	return 'site' === $v ? 'site' : ( has_nav_menu( 'primary' ) ? 'wp' : 'site' );
}

/**
 * The site settings with defaults filled in.
 *
 * home:   [{key, on, count}] in display order
 * menu:   [{key, label, url, on}] in display order; url '' = the item's default; custom items have keys "custom-…"
 * social: {network: url}; '' = hidden
 * menu_src: site | wp | '' (gm_menu_src())
 */
function tawhed_get_site_settings() {
	$saved = get_option( 'tawhed_site', array() );
	$saved = is_array( $saved ) ? $saved : array();
	if ( ! isset( $saved['social'] ) ) { // nothing saved here yet: the accounts of the original theme's Customizer
		foreach ( tawhed_social_networks() as $k => $n ) {
			$saved['social'][ $k ] = gm_old_mod( 'x' === $k ? 'x_twitter' : $k ) ?? '';
		}
	}
	return tawhed_sanitize_site( $saved );
}

/** The menu as the header prints it: [ key, label, url ], shown items only. */
function tawhed_get_menu_items() {
	$defaults = tawhed_menu_defaults();
	$has      = array(
		'recitations' => fn() => gm_count( 'recitation' ) > 0,
		'msh'         => fn() => gm_count( 'msh' ) > 0,
		'about'       => fn() => tawhed_about_saved(),
		'seasons'     => fn() => tawhed_season_any_shown(),
		'series'      => fn() => (bool) gm_series_list( 'name', 1 ),
	);
	$out      = array();
	foreach ( tawhed_get_site_settings()['menu'] as $m ) {
		$url = $m['url'] ?: ( $defaults[ $m['key'] ][1] ?? '' );
		if ( $m['on'] && $url && ( ! isset( $has[ $m['key'] ] ) || $has[ $m['key'] ]() ) ) {
			$out[] = array( 'key' => $m['key'], 'label' => $m['label'], 'url' => $url );
		}
	}
	return $out;
}

function tawhed_sanitize_site( $value ) {
	$value = is_array( $value ) ? $value : array();

	// Home blocks: every known block exactly once, saved order first.
	$blocks = tawhed_home_blocks();
	$home   = array();
	foreach ( (array) ( $value['home'] ?? array() ) as $b ) {
		$key = is_array( $b ) ? sanitize_key( $b['key'] ?? '' ) : '';
		if ( isset( $blocks[ $key ] ) && ! isset( $home[ $key ] ) ) {
			$home[ $key ] = array( 'key' => $key, 'on' => rest_sanitize_boolean( $b['on'] ?? true ), 'count' => $blocks[ $key ][2] ? max( 1, min( 24, absint( $b['count'] ?? $blocks[ $key ][2] ) ) ) : 0 );
		}
	}
	$first = array(); // «البث» and «ملفات المواسم» in an order saved before they were in it: where they were shown, at the top
	foreach ( $blocks as $key => $b ) {
		if ( ! isset( $home[ $key ] ) ) {
			$new = array( 'key' => $key, 'on' => $b[3], 'count' => $b[2] );
			in_array( $key, array( 'live', 'seasons' ), true ) ? $first[] = $new : $home[ $key ] = $new;
		}
	}
	$home = array_merge( $first, array_values( $home ) );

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

	// No social accounts by default: each site fills in its own in «التواصل والاستشارات».
	$social = array();
	foreach ( tawhed_social_networks() as $key => $n ) {
		$social[ $key ] = esc_url_raw( trim( (string) ( $value['social'][ $key ] ?? '' ) ), array( 'http', 'https' ) );
	}

	// «أرسل استشارتك»'s Telegram bot: the one set in the settings, else the Telegram link in the social links when it is a bot («…bot»).
	$ask_bot = tawhed_sanitize_href( $value['ask_bot'] ?? '' );
	if ( '' === $ask_bot ) {
		$ask_bot = preg_match( '~^https://(t\\.me|telegram\\.me)/[A-Za-z0-9_]{2,}bot/?$~i', (string) ( $social['telegram'] ?? '' ) ) ? $social['telegram'] : '';
	}

	return array(
		'home'    => $home,
		'menu'    => array_values( $menu ),
		'social'  => $social,
		'menu_src' => in_array( $value['menu_src'] ?? '', array( 'site', 'wp' ), true ) ? $value['menu_src'] : '',
		'ask_url' => tawhed_sanitize_href( $value['ask_url'] ?? '' ),
		'ask_bot'  => $ask_bot,
		'ask_mode' => in_array( $value['ask_mode'] ?? '', array( 'bot', 'form', 'link', 'off' ), true ) ? $value['ask_mode'] : '',
	);
}


/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'edit_theme_options' );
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
		// its lessons, so the chosen sheikh is set on every lesson of it: its audio, its video and its books, in any status.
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
							'post_type'      => array( 'tawhed_audio', 'tawhed_video', 'tawhed_book' ),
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
