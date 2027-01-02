<?php
/**
 * Each section's dashboard screens, built from its description in inc/content-model.php:
 * - a library (cards, search, filters) in place of WordPress's list;
 * - an editor in place of WordPress's post editor.
 * WordPress's own list / add / edit screens for these sections lead to ours.
 */

defined( 'ABSPATH' ) || exit;

function tawhed_screen_url( $section, $screen, $post_id = 0 ) {
	$s    = tawhed_sections()[ $section ];
	$args = array( 'post_type' => $s['type'], 'page' => "tawhed-{$section}-{$screen}" );
	if ( $post_id ) {
		$args['post'] = (int) $post_id;
	}
	return add_query_arg( $args, admin_url( 'edit.php' ) );
}

$GLOBALS['tawhed_screen_hooks'] = array(); // hook suffix => [section, screen]

add_action(
	'admin_menu',
	function () {
		global $menu;
		foreach ( tawhed_sections() as $key => $s ) {
			$parent = 'edit.php?post_type=' . $s['type'];
			remove_submenu_page( $parent, $parent );
			remove_submenu_page( $parent, 'post-new.php?post_type=' . $s['type'] );
			$lib = add_submenu_page( $parent, $s['plural'], 'كل ' . $s['plural'], 'edit_posts', "tawhed-{$key}-library", 'tawhed_render_screen', 0 );
			$ed  = add_submenu_page( $parent, $s['add'], $s['add'], 'edit_posts', "tawhed-{$key}-editor", 'tawhed_render_screen', 1 );
			$GLOBALS['tawhed_screen_hooks'][ $lib ] = array( $key, 'library' );
			$GLOBALS['tawhed_screen_hooks'][ $ed ]  = array( $key, 'editor' );
			// The menu's top item opens the library.
			foreach ( (array) $menu as $i => $item ) {
				if ( $parent === ( $item[2] ?? '' ) ) {
					$menu[ $i ][2] = $parent . "&page=tawhed-{$key}-library"; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
			// The taxonomy screens stay out of the menu: sheikhs, series and categories are managed from our screens.
			foreach ( array( 'tawhed_sheikh', 'tawhed_series', $s['cat'][0] ?? '' ) as $tax ) {
				if ( $tax ) {
					remove_submenu_page( $parent, "edit-tags.php?taxonomy={$tax}&amp;post_type={$s['type']}" );
				}
			}
		}
	},
	99
);

// WordPress's own list / add / edit screens lead to ours (the trash view of the list stays, for recovery).
add_action(
	'load-edit.php',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification
		list( $key ) = tawhed_section_by_type( $_GET['post_type'] ?? '' );
		if ( $key && empty( $_GET['page'] ) && 'trash' !== ( $_GET['post_status'] ?? '' ) ) {
			wp_safe_redirect( tawhed_screen_url( $key, 'library' ) );
			exit;
		}
		// phpcs:enable
	}
);
foreach ( array( 'load-post-new.php', 'load-post.php' ) as $tawhed_hook ) {
	add_action(
		$tawhed_hook,
		function () {
			// phpcs:disable WordPress.Security.NonceVerification
			// Only opening an item for editing goes to our editor: WordPress's other actions on it (restore from the trash,
			// delete permanently, trash) and any form sent to post.php are left to WordPress.
			$action = sanitize_key( $_REQUEST['action'] ?? '' );
			if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || ( '' !== $action && 'edit' !== $action ) ) {
				return;
			}
			$id   = (int) ( $_GET['post'] ?? 0 );
			$type = 'load-post-new.php' === current_action() ? ( $_GET['post_type'] ?? 'post' ) : get_post_type( $id );
			// phpcs:enable
			list( $key ) = tawhed_section_by_type( $type );
			if ( $key ) {
				wp_safe_redirect( tawhed_screen_url( $key, 'editor', $id ) );
				exit;
			}
		}
	);
}
add_filter(
	'get_edit_post_link',
	function ( $link, $post_id ) {
		list( $key ) = tawhed_section_by_type( get_post_type( $post_id ) );
		return $key ? tawhed_screen_url( $key, 'editor', $post_id ) : $link;
	},
	10,
	2
);

function tawhed_render_screen() {
	$hook = current_filter();
	list( , $screen ) = $GLOBALS['tawhed_screen_hooks'][ $hook ] ?? array( '', '' );
	$loading = 'editor' === $screen ? 'جارٍ تحميل المحرر…' : 'جارٍ تحميل المكتبة…';
	echo '<div class="wrap"><div id="tawhed-screen" class="tve" dir="rtl"><p class="tve-loading">' . esc_html( $loading ) . '</p></div></div>';
}

/** What a section's screens need, in one object, so lists and dropdowns open instantly. */
/**
 * The item the editor opens, sent with the page (owner, 13 Dec 2026): on a slow line the editor showed empty fields for
 * seconds while it asked for it. The same data the REST API gives it, with its picture's address.
 *
 * @param string $type The section's post type.
 */
function tawhed_editor_preload( $type ) {
	$id = (int) ( $_GET['post'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification -- only reads
	if ( ! $id || get_post_type( $id ) !== $type || ! current_user_can( 'edit_post', $id ) ) {
		return null;
	}
	$req = new WP_REST_Request( 'GET', '/wp/v2/' . $type . '/' . $id );
	$req->set_param( 'context', 'edit' );
	$res = rest_do_request( $req );
	if ( $res->is_error() ) {
		return null;
	}
	$data = rest_get_server()->response_to_data( $res, false );
	unset( $data['_links'] );
	$img               = (int) get_post_thumbnail_id( $id );
	$data['_imageUrl'] = $img ? (string) ( wp_get_attachment_image_url( $img, 'medium_large' ) ?: wp_get_attachment_image_url( $img, 'large' ) ?: wp_get_attachment_url( $img ) ) : '';
	return $data;
}

function tawhed_screen_data( $key ) {
	$s = tawhed_sections()[ $key ];
	return array(
		'key'        => $key,
		'type'       => $s['type'],
		'plural'     => $s['plural'],
		'single'     => $s['single'],
		'add'        => $s['add'],
		'ti'         => $s['ti'],
		'catTax'     => $s['cat'][0] ?? '',
		'people'     => tawhed_one() ? null : $s['people'], // one sheikh's site: the item gets the site's sheikh on saving (inc/site-sheikh.php)
		'peopleReq'  => ! tawhed_one() && $s['people_required'],
		'series'     => (bool) $s['series'],
		'media'      => $s['media'],
		'body'       => $s['body'],
		'fields'     => $s['fields'],
		'attach'     => (bool) $s['attachments'],
		'image'      => (bool) $s['image'],
		// «ملفات المواسم» (inc/seasons.php): the box of the files an item matches, for whoever manages the files.
		'seasons'    => current_user_can( 'edit_theme_options' ) && function_exists( 'tawhed_season_files' ) && (bool) tawhed_season_files(),
		'sites'      => tawhed_sync_is_one() ? array() : array_keys( tawhed_sync_sites() ), // the sheikhs who have a site of their own (inc/admin/sync.php)
		'postId'     => (int) ( $_GET['post'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
		'post'       => '-editor' === substr( (string) ( $_GET['page'] ?? '' ), -7 ) ? tawhed_editor_preload( $s['type'] ) : null, // phpcs:ignore WordPress.Security.NonceVerification -- only reads
		'libraryUrl' => tawhed_screen_url( $key, 'library' ),
		'editorUrl'  => tawhed_screen_url( $key, 'editor' ),
		'trashUrl'   => admin_url( 'edit.php?post_status=trash&post_type=' . $s['type'] ),
		'canTerms'   => current_user_can( 'manage_categories' ),
		'sheikhs'    => $s['people'] ? tawhed_admin_sheikhs() : array(),
		'cats'       => $s['cat'] ? tawhed_admin_terms( $s['cat'][0] ) : array(),
		'seriesList' => $s['series'] ? tawhed_admin_series() : array(),
		'riwayat'    => 'recitation' === $key ? array_map( fn( $t ) => array( 'id' => (int) $t->term_id, 'name' => $t->name ), (array) get_terms( array( 'taxonomy' => 'tawhed_riwaya', 'hide_empty' => false, 'orderby' => 'term_id' ) ) ) : array(),
		'topics'     => $s['series'] ? tawhed_get_topics() : array(),
		'khatmas'    => 'recitation' === $key && function_exists( 'tawhed_khatma_names' ) ? tawhed_khatma_names() : array(),
		// A question sent from the site's form: who asked and how to reach them (shown to the editor only, never published).
		'siteNow'    => current_time( 'Y-m-d\\TH:i' ), // «تاريخ النشر»: the site's own clock, to tell a past date from a coming one
		// «حذف» in the editor (owner, 13 Dec 2026): only for whoever may delete this item (an item made in this editor: whoever
		// may delete their own).
		'canDelete'    => ! empty( $_GET['post'] ) && current_user_can( 'delete_post', (int) $_GET['post'] ), // phpcs:ignore WordPress.Security.NonceVerification -- only reads
		'allSources' => current_user_can( 'manage_options' ), // the videos' list: all of them from their copies, or from YouTube
		'canDeleteNew' => ( $tvo = get_post_type_object( $s['type'] ) ) ? current_user_can( $tvo->cap->delete_posts ) : false,
		'asker'      => 'consult' === $key && ! empty( $_GET['post'] ) && 'tawhed_consult' === get_post_type( (int) $_GET['post'] ) && current_user_can( 'edit_post', (int) $_GET['post'] ) ? array_filter( array( 'name' => (string) get_post_meta( (int) $_GET['post'], '_tawhed_asker', true ), 'contact' => (string) get_post_meta( (int) $_GET['post'], '_tawhed_contact', true ) ) ) : array(), // phpcs:ignore WordPress.Security.NonceVerification
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['tawhed_screen_hooks'][ $hook ] ) ) {
			return;
		}
		list( $key, $screen ) = $GLOBALS['tawhed_screen_hooks'][ $hook ];
		tawhed_enqueue_admin_base();
		if ( 'editor' === $screen ) {
			tawhed_enqueue_media_library(); // «الوسائط», in place of WordPress's media window
		}
		$handle = 'tawhed-section-' . $screen;
		$deps   = array( 'wp-api-fetch', 'tawhed-combo', 'tawhed-admin-common' );
		if ( 'editor' === $screen ) {
			// The site's folders (pick a file there or upload one into the folder chosen), as with FTP.
			wp_enqueue_script( 'tawhed-files', TAWHED_URI . '/assets/admin/files.js', array( 'wp-api-fetch', 'tawhed-admin-common' ), TAWHED_VERSION, true );
			$deps[] = 'tawhed-files';
		}
		if ( 'editor' === $screen && tawhed_sections()[ $key ]['body'][1] ) {
			// The site's own text editor for answers and articles (not WordPress's).
			wp_enqueue_script( 'tawhed-editor', TAWHED_URI . '/assets/admin/tw-editor.js', array(), TAWHED_VERSION, true );
			wp_enqueue_style( 'tawhed-editor-font', 'https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap', array(), null ); // the text in the site's type
			$deps[] = 'tawhed-editor';
		}
		wp_enqueue_script( $handle, TAWHED_URI . "/assets/admin/section-{$screen}.js", $deps, TAWHED_VERSION, true );
		// Real JSON (wp_localize_script would turn numbers and true/false into strings).
		// JSON_HEX_TAG: a name containing </script> cannot break out of the script tag.
		wp_add_inline_script( $handle, 'window.TAWHED_S = ' . wp_json_encode( tawhed_screen_data( $key ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);
