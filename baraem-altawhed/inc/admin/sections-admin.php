<?php
/**
 * Each section's dashboard screens, built from its description in inc/content-model.php:
 * - a library (cards, search, filters) in place of WordPress's list;
 * - an editor in place of WordPress's post editor.
 * WordPress's own list / add / edit screens for these sections lead to ours.
 */

defined( 'ABSPATH' ) || exit;

function baraem_screen_url( $section, $screen, $post_id = 0 ) {
	$s    = baraem_sections()[ $section ];
	$args = array( 'post_type' => $s['type'], 'page' => "baraem-{$section}-{$screen}" );
	if ( $post_id ) {
		$args['post'] = (int) $post_id;
	}
	return add_query_arg( $args, admin_url( 'edit.php' ) );
}

$GLOBALS['baraem_screen_hooks'] = array(); // hook suffix => [section, screen]

add_action(
	'admin_menu',
	function () {
		global $menu;
		foreach ( baraem_sections() as $key => $s ) {
			$parent = 'edit.php?post_type=' . $s['type'];
			remove_submenu_page( $parent, $parent );
			remove_submenu_page( $parent, 'post-new.php?post_type=' . $s['type'] );
			$lib = add_submenu_page( $parent, $s['plural'], 'كل ' . $s['plural'], 'edit_posts', "baraem-{$key}-library", 'baraem_render_screen', 0 );
			$ed  = add_submenu_page( $parent, $s['add'], $s['add'], 'edit_posts', "baraem-{$key}-editor", 'baraem_render_screen', 1 );
			$GLOBALS['baraem_screen_hooks'][ $lib ] = array( $key, 'library' );
			$GLOBALS['baraem_screen_hooks'][ $ed ]  = array( $key, 'editor' );
			// The menu's top item opens the library.
			foreach ( (array) $menu as $i => $item ) {
				if ( $parent === ( $item[2] ?? '' ) ) {
					$menu[ $i ][2] = $parent . "&page=baraem-{$key}-library"; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
			// The reciters and series stay out of the menu (managed from our screens); the sections keep WordPress's term screen.
			foreach ( array( 'baraem_sheikh', 'baraem_series' ) as $tax ) {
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
		list( $key ) = baraem_section_by_type( $_GET['post_type'] ?? '' );
		if ( $key && empty( $_GET['page'] ) && 'trash' !== ( $_GET['post_status'] ?? '' ) ) {
			wp_safe_redirect( baraem_screen_url( $key, 'library' ) );
			exit;
		}
		// phpcs:enable
	}
);
foreach ( array( 'load-post-new.php', 'load-post.php' ) as $baraem_hook ) {
	add_action(
		$baraem_hook,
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
			list( $key ) = baraem_section_by_type( $type );
			if ( $key ) {
				wp_safe_redirect( baraem_screen_url( $key, 'editor', $id ) );
				exit;
			}
		}
	);
}
add_filter(
	'get_edit_post_link',
	function ( $link, $post_id ) {
		list( $key ) = baraem_section_by_type( get_post_type( $post_id ) );
		return $key ? baraem_screen_url( $key, 'editor', $post_id ) : $link;
	},
	10,
	2
);

function baraem_render_screen() {
	$hook = current_filter();
	list( , $screen ) = $GLOBALS['baraem_screen_hooks'][ $hook ] ?? array( '', '' );
	$loading = 'editor' === $screen ? 'جارٍ تحميل المحرر…' : 'جارٍ تحميل المكتبة…';
	echo '<div class="wrap"><div id="baraem-screen" class="tve" dir="rtl"><p class="tve-loading">' . esc_html( $loading ) . '</p></div></div>';
}

/** What a section's screens need, in one object, so lists and dropdowns open instantly. */
/**
 * The item the editor opens, sent with the page (owner, 13 Dec 2026): on a slow line the editor showed empty fields for
 * seconds while it asked for it. The same data the REST API gives it, with its picture's address.
 *
 * @param string $type The section's post type.
 */
function baraem_editor_preload( $type ) {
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

function baraem_screen_data( $key ) {
	$s = baraem_sections()[ $key ];
	return array(
		'key'        => $key,
		'type'       => $s['type'],
		'plural'     => $s['plural'],
		'single'     => $s['single'],
		'add'        => $s['add'],
		'ti'         => $s['ti'],
		'catTax'     => $s['cat'][0] ?? '',
		'people'     => $s['people'],
		'peopleReq'  => (bool) $s['people_required'],
		'series'     => (bool) $s['series'],
		'media'      => $s['media'],
		'body'       => $s['body'],
		'fields'     => $s['fields'],
		'attach'     => (bool) $s['attachments'],
		'image'      => (bool) $s['image'],
		'postId'     => (int) ( $_GET['post'] ?? 0 ), // phpcs:ignore WordPress.Security.NonceVerification
		'post'       => '-editor' === substr( (string) ( $_GET['page'] ?? '' ), -7 ) ? baraem_editor_preload( $s['type'] ) : null, // phpcs:ignore WordPress.Security.NonceVerification -- only reads
		'siteNow'    => current_time( 'Y-m-d\\TH:i' ), // «تاريخ النشر»: the site's own clock, to tell a past date from a coming one
		// «حذف» in the editor (owner, 13 Dec 2026): only for whoever may delete this item (an item made in this editor: whoever
		// may delete their own).
		'canDelete'    => ! empty( $_GET['post'] ) && current_user_can( 'delete_post', (int) $_GET['post'] ), // phpcs:ignore WordPress.Security.NonceVerification -- only reads
		'canDeleteNew' => ( $tvo = get_post_type_object( $s['type'] ) ) ? current_user_can( $tvo->cap->delete_posts ) : false,
		'libraryUrl' => baraem_screen_url( $key, 'library' ),
		'editorUrl'  => baraem_screen_url( $key, 'editor' ),
		'trashUrl'   => admin_url( 'edit.php?post_status=trash&post_type=' . $s['type'] ),
		'canTerms'   => current_user_can( 'manage_categories' ),
		'driveKey'   => '' !== (string) baraem_opt( 'baraem_drive_key' ),
		'sheikhs'    => $s['people'] ? baraem_admin_sheikhs() : array(),
		'cats'       => $s['cat'] ? baraem_admin_terms( $s['cat'][0] ) : array(),
		'seriesList' => $s['series'] ? baraem_admin_series() : array(),
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['baraem_screen_hooks'][ $hook ] ) ) {
			return;
		}
		list( $key, $screen ) = $GLOBALS['baraem_screen_hooks'][ $hook ];
		baraem_enqueue_admin_base();
		if ( 'editor' === $screen ) {
			baraem_enqueue_media_library(); // «الوسائط», in place of WordPress's media window
		}
		$handle = 'baraem-section-' . $screen;
		$deps   = array( 'wp-api-fetch', 'baraem-combo', 'baraem-admin-common' );
		if ( 'editor' === $screen ) {
			// The site's folders (pick a file there or upload one into the folder chosen), as with FTP.
			wp_enqueue_script( 'baraem-files', BARAEM_URI . '/assets/admin/files.js', array( 'wp-api-fetch', 'baraem-admin-common' ), BARAEM_VERSION, true );
			$deps[] = 'baraem-files';
		}
		if ( 'editor' === $screen && baraem_sections()[ $key ]['body'][1] ) {
			wp_enqueue_editor(); // rich text for answers and articles
			$deps[] = 'editor';
		}
		wp_enqueue_script( $handle, BARAEM_URI . "/assets/admin/section-{$screen}.js", $deps, BARAEM_VERSION, true );
		// Real JSON (wp_localize_script would turn numbers and true/false into strings).
		// JSON_HEX_TAG: a name containing </script> cannot break out of the script tag.
		wp_add_inline_script( $handle, 'window.BARAEM_S = ' . wp_json_encode( baraem_screen_data( $key ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);
