<?php
/**
 * «إعدادات الموقع»: the theme's own management screens in the dashboard.
 *
 *   المسلسلات           baraem-series    (manage_categories)  series cards, add / edit / delete, episode order
 *   خيارات الموقع       baraem-options   (edit_theme_options) see inc/admin/site-options.php
 *   الوسائط             baraem-media     (upload_files)       inc/admin/media-library.php
 *   الملفات / إدارة FTP baraem-files / baraem-accounts           inc/admin/upload.php, inc/admin/file-accounts.php
 *   نسخ القالب          baraem-versions  (update_themes)      see inc/admin/manage-versions.php
 *   الرجوع إلى الشكل السابق baraem-revert (manage_options)     see inc/admin/revert.php
 *
 * Every screen is one root div filled by its script; data arrives as JSON, reads and writes go through REST.
 * WordPress's own term screens for sheikhs and series lead here.
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['baraem_manage_hooks'] = array(); // hook suffix => screen key
/** Screen key => [menu label, capability, script]. The first one is also the top-level item. */
function baraem_manage_screens() {
	return array(
		'series'   => array( 'المسلسلات', 'manage_categories' ),
		'options'  => array( 'خيارات الموقع', 'edit_theme_options' ), // the logo, the welcome, sharing, Drive (inc/admin/site-options.php)
		'versions' => array( 'نسخ القالب', 'update_themes' ),
		'media'    => array( 'الوسائط', 'upload_files' ), // the media library in sections by use (inc/admin/media-library.php)
		'files'    => array( 'الملفات', 'upload_files' ),
		'accounts' => array( 'إدارة FTP', 'manage_options' ),
		'revert'   => array( 'الرجوع إلى الشكل السابق', 'manage_options' ),
	);
}

function baraem_manage_url( $screen, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'baraem-' . $screen ), $args ), admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	function () {
		$render = 'baraem_manage_render';
		$top    = add_menu_page( 'إعدادات الموقع', 'إعدادات الموقع', 'manage_categories', 'baraem-series', $render, 'dashicons-admin-site-alt3', 58 );
		$GLOBALS['baraem_manage_hooks'][ $top ] = 'series';
		foreach ( baraem_manage_screens() as $key => list( $label, $cap ) ) {
			$hook = add_submenu_page( 'baraem-series', $label, $label, $cap, 'baraem-' . $key, $render );
			if ( $hook ) {
				$GLOBALS['baraem_manage_hooks'][ $hook ] = $key;
			}
		}
		// WordPress's own term screens for reciters and series stay out of every menu.
		foreach ( baraem_sections() as $s ) {
			foreach ( array( 'baraem_sheikh', 'baraem_series' ) as $tax ) {
				remove_submenu_page( 'edit.php?post_type=' . $s['type'], "edit-tags.php?taxonomy={$tax}&amp;post_type={$s['type']}" );
			}
		}
		remove_submenu_page( 'edit.php', 'edit-tags.php?taxonomy=baraem_sheikh' );
		remove_submenu_page( 'edit.php', 'edit-tags.php?taxonomy=baraem_series' );
	},
	100
);

// edit-tags.php / term.php for sheikhs and series → our screens.
foreach ( array( 'load-edit-tags.php', 'load-term.php' ) as $baraem_hook ) {
	add_action(
		$baraem_hook,
		function () {
			// phpcs:disable WordPress.Security.NonceVerification
			$tax = sanitize_key( $_REQUEST['taxonomy'] ?? '' );
			$map = array( 'baraem_series' => 'series' );
			if ( ! isset( $map[ $tax ] ) || 'POST' === $_SERVER['REQUEST_METHOD'] ) {
				return;
			}
			$id = absint( $_GET['tag_ID'] ?? 0 );
			// phpcs:enable
			wp_safe_redirect( baraem_manage_url( $map[ $tax ], $id ? array( 'edit' => $id ) : array() ) );
			exit;
		}
	);
}
add_filter(
	'get_edit_term_link',
	function ( $link, $term_id, $taxonomy ) {
		$map = array( 'baraem_series' => 'series' );
		return isset( $map[ $taxonomy ] ) ? baraem_manage_url( $map[ $taxonomy ], array( 'edit' => (int) $term_id ) ) : $link;
	},
	10,
	3
);

function baraem_manage_render() {
	$key = $GLOBALS['baraem_manage_hooks'][ current_filter() ] ?? '';
	echo '<div class="wrap"><div id="baraem-screen" class="tve tvm tvm-' . esc_attr( $key ) . '" dir="rtl"><p class="tve-loading">جارٍ التحميل…</p></div></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$key = $GLOBALS['baraem_manage_hooks'][ $hook ] ?? '';
		if ( ! $key ) {
			return;
		}
		baraem_enqueue_admin_base();
		if ( in_array( $key, array( 'series', 'media', 'options' ), true ) ) {
			baraem_enqueue_media_library(); // «الوسائط», in place of WordPress's media window
		}
		wp_enqueue_style( 'baraem-manage', BARAEM_URI . '/assets/admin/manage.css', array( 'baraem-admin' ), BARAEM_VERSION );
		wp_enqueue_script( 'baraem-manage-common', BARAEM_URI . '/assets/admin/manage-common.js', array( 'baraem-admin-common' ), BARAEM_VERSION, true );
		if ( 'files' === $key ) {
			wp_enqueue_script( 'baraem-files', BARAEM_URI . '/assets/admin/files.js', array( 'wp-api-fetch', 'baraem-admin-common' ), BARAEM_VERSION, true );
		}
		$handle = 'baraem-manage-' . $key;
		wp_enqueue_script( $handle, BARAEM_URI . "/assets/admin/manage-{$key}.js", array_merge( array( 'wp-api-fetch', 'baraem-combo', 'baraem-admin-common', 'baraem-manage-common' ), 'files' === $key ? array( 'baraem-files' ) : array(), 'media' === $key ? array( 'baraem-media' ) : array() ), baraem_asset_ver( "assets/admin/manage-{$key}.js" ), true );
		$data = call_user_func( 'baraem_manage_data_' . $key );
		// Real JSON (wp_localize_script would turn numbers and true/false into strings); HEX_TAG keeps </script> in a name harmless.
		wp_add_inline_script( $handle, 'window.BARAEM_M = ' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);

/* ------------------------------------------------------------------ data for each screen */

/** Sections that use a taxonomy: [key, plural, post type, icon]. */
function baraem_manage_sections_with( $flag ) {
	$out = array();
	foreach ( baraem_sections() as $key => $s ) {
		if ( $s[ $flag ] ) {
			$out[] = array( 'key' => $key, 'plural' => $s['plural'], 'type' => $s['type'], 'ti' => $s['ti'] );
		}
	}
	return $out;
}

/**
 * How many items (any status but trash) each term has in each post type, in one query.
 *
 * @return array<int,array<string,int>> term_id => [post_type => count]
 */
function baraem_manage_term_counts( $taxonomy ) {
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

function baraem_manage_data_media() {
	return array();
}

function baraem_manage_data_files() {
	list( , , $label ) = baraem_upload_base();
	return array( 'base' => $label, 'accounts' => array_map( fn( $a ) => array( 'id' => $a['id'], 'name' => $a['name'], 'kind' => $a['kind'] ), baraem_file_accounts() ), 'canAccounts' => current_user_can( 'manage_options' ), 'accountsUrl' => baraem_manage_url( 'accounts' ) );
}

function baraem_manage_data_accounts() {
	return array( 'accounts' => baraem_file_accounts(), 'home' => baraem_accounts_home(), 'ftp' => function_exists( 'ftp_connect' ), 'filesUrl' => baraem_manage_url( 'files' ) );
}

function baraem_manage_data_revert() {
	return array( 'counts' => baraem_revert_counts() );
}

function baraem_manage_data_series() {
	$counts = baraem_manage_term_counts( 'baraem_series' );
	$list   = array();
	$terms  = get_terms( array( 'taxonomy' => 'baraem_series', 'hide_empty' => false ) );
	update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
	foreach ( $terms as $t ) {
		$list[] = array(
			'id'          => $t->term_id,
			'name'        => baraem_term_text( $t->name ),
			'description' => baraem_term_text( $t->description ),
			'image'       => (string) get_term_meta( $t->term_id, 'baraem_image', true ),
			'thumb'       => baraem_series_image( $t->term_id ), // its own picture, else its first episode's (for the card)
			'cat'         => (int) get_term_meta( $t->term_id, 'baraem_cat', true ),
			'color'       => (string) get_term_meta( $t->term_id, 'baraem_color', true ),
			'order'       => (int) get_term_meta( $t->term_id, 'baraem_order', true ),
			'counts'      => (object) ( $counts[ $t->term_id ] ?? array() ),
			'link'        => (string) get_term_link( $t ),
		);
	}
	// The sections a series can be listed under: the categories of every section that has series.
	$cats = array();
	foreach ( baraem_sections() as $s ) {
		if ( $s['series'] && $s['cat'] ) {
			foreach ( baraem_admin_terms( $s['cat'][0] ) as $c ) {
				$cats[] = array( 'id' => $c['id'], 'name' => $c['name'], 'section' => $s['plural'] );
			}
		}
	}
	return array(
		'series'   => $list,
		'cats'     => $cats,
		'sections' => baraem_manage_sections_with( 'series' ),
		'editId'   => absint( $_GET['edit'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
		'order'    => absint( $_GET['order'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
	);
}
