<?php
/**
 * «المحتوى القديم» (تنظيم آلي): the old site's ordinary posts, whose items now live in the new sections, are hidden,
 * brought back or deleted at one click.
 *   hide     every published / private old post becomes a draft; its former status is kept in _baraem_old_status.
 *   restore  every post hidden or trashed here goes back to exactly the status it had (nothing else is touched).
 *   trash    the hidden posts go to WordPress's trash (WordPress itself empties it after EMPTY_TRASH_DAYS days).
 *   purge    the trashed ones are deleted for good, only once no imported item waits in the drafts.
 * Only posts of type «post» that this theme did not write (not the copies of «الرجوع إلى الشكل السابق»).
 * Before anything is hidden, the link of every old post that has a new item is kept (baraem_old_links), so its old
 * address leads to the new item (301) even after the post is deleted. (Ported from the Altawhed theme.)
 */

defined( 'ABSPATH' ) || exit;

const BARAEM_OLD_META  = '_baraem_old_status';
const BARAEM_OLD_LINKS = 'baraem_old_links';

/** SQL for the old posts: «post» rows not written by the revert tool. */
function baraem_old_where() {
	global $wpdb;
	return "p.post_type = 'post' AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} r WHERE r.post_id = p.ID AND r.meta_key = 'baraem_reverted_from' )";
}

/** Counts for the screen. */
function baraem_old_counts() {
	global $wpdb;
	$w   = baraem_old_where();
	$m   = BARAEM_OLD_META;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	$row = $wpdb->get_row(
		"SELECT
			SUM( p.post_status IN ('publish','private') ) AS visible,
			SUM( p.post_status = 'draft' AND h.meta_id IS NOT NULL ) AS hidden,
			SUM( p.post_status = 'trash' AND h.meta_id IS NOT NULL ) AS trashed
		FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = '$m'
		WHERE $w",
		ARRAY_A
	);
	$types  = array_values( array_map( fn( $s ) => $s['type'], baraem_sections() ) );
	$in     = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
	$drafts = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = 'baraem_source_id' WHERE p.post_status = 'draft' AND p.post_type IN ($in)" );
	$linked = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT s.meta_value) FROM {$wpdb->postmeta} s JOIN {$wpdb->posts} p ON p.ID = s.post_id WHERE s.meta_key = 'baraem_source_id' AND p.post_type IN ($in)" );
	// phpcs:enable
	return array(
		'visible'      => (int) ( $row['visible'] ?? 0 ),
		'hidden'       => (int) ( $row['hidden'] ?? 0 ),
		'trashed'      => (int) ( $row['trashed'] ?? 0 ),
		'linked'       => $linked,
		'importDone'   => (bool) get_option( 'baraem_import_done' ),
		'importDrafts' => $drafts,
		'trashDays'    => defined( 'EMPTY_TRASH_DAYS' ) ? (int) EMPTY_TRASH_DAYS : 30,
	);
}

/** How many old posts are hidden or trashed by this tool (cheap; for the importer and the revert screen). */
function baraem_old_hidden_count() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s", BARAEM_OLD_META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/** Keep old post → new item for every imported item: by the old post's number and by its name. */
function baraem_old_remember_links() {
	global $wpdb;
	$types = array_values( array_map( fn( $s ) => $s['type'], baraem_sections() ) );
	$in    = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	$rows = $wpdb->get_results( "SELECT CAST(s.meta_value AS UNSIGNED) AS old, p.ID AS new FROM {$wpdb->postmeta} s JOIN {$wpdb->posts} p ON p.ID = s.post_id WHERE s.meta_key = 'baraem_source_id' AND p.post_type IN ($in) AND p.post_status <> 'trash'" );
	$map  = get_option( BARAEM_OLD_LINKS, array() );
	$map  = array( 'id' => (array) ( $map['id'] ?? array() ), 'slug' => (array) ( $map['slug'] ?? array() ) );
	$new  = array();
	foreach ( $rows as $r ) {
		if ( (int) $r->old ) {
			$new[ (int) $r->old ] = (int) $r->new;
		}
	}
	foreach ( array_chunk( array_keys( $new ), 500 ) as $ids ) {
		$names = $wpdb->get_results( "SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type = 'post' AND ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' );
		foreach ( $names as $n ) {
			$slug = preg_replace( '/__trashed(-\d+)?$/', '', (string) $n->post_name );
			if ( '' !== $slug ) {
				$map['slug'][ $slug ] = $new[ (int) $n->ID ];
			}
		}
	}
	// phpcs:enable
	$map['id'] = $new + $map['id'];
	update_option( BARAEM_OLD_LINKS, $map, false );
	return count( $new );
}

/** Every hidden (draft) old post back to its former status, in one statement; the marks go. */
function baraem_old_restore_drafts() {
	global $wpdb;
	$m = BARAEM_OLD_META;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = '$m' WHERE p.post_type = 'post' AND p.post_status = 'draft'" );
	if ( $ids ) {
		$wpdb->query( "UPDATE {$wpdb->posts} SET post_status = ( SELECT h.meta_value FROM {$wpdb->postmeta} h WHERE h.post_id = {$wpdb->posts}.ID AND h.meta_key = '$m' LIMIT 1 ) WHERE post_type = 'post' AND post_status = 'draft' AND ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '$m' )" );
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '$m' AND post_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' );
		foreach ( $ids as $id ) {
			clean_post_cache( (int) $id );
		}
	}
	// phpcs:enable
	return count( $ids );
}

/** The old posts this tool put in the trash: ids, $limit at a time. */
function baraem_old_ids( $status, $limit ) {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} h ON h.post_id = p.ID AND h.meta_key = %s WHERE p.post_type = 'post' AND p.post_status = %s ORDER BY p.ID LIMIT %d", BARAEM_OLD_META, $status, $limit ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/** True while this tool itself is changing statuses (set once per request by its REST callback). */
function baraem_old_busy( $set = null ) {
	static $busy = false;
	if ( null !== $set ) {
		$busy = (bool) $set;
	}
	return $busy;
}

// The owner changed an old post's status by hand (published it again, trashed it…): it is no longer this tool's,
// so «restore» must not later put it back to the status it had before hiding. The tool's own changes keep the mark.
add_action(
	'transition_post_status',
	function ( $new_status, $old_status, $post ) {
		if ( $new_status === $old_status || 'post' !== $post->post_type || baraem_old_busy() ) {
			return;
		}
		delete_post_meta( $post->ID, BARAEM_OLD_META );
	},
	10,
	3
);

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'manage_options' );
		register_rest_route( 'baraem/v1', '/old-content', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => fn() => rest_ensure_response( baraem_old_counts() ) ) );
		register_rest_route(
			'baraem/v1',
			'/old-content/(?P<act>hide|restore|trash|purge)',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					global $wpdb;
					// This tool's own status changes keep their marks (see the transition_post_status hook below).
					baraem_old_busy( true );
					$act  = $req['act'];
					$left = 0;
					$done = 0;
					if ( 'hide' === $act ) {
						// The links first: an old address must never lose its way.
						baraem_old_remember_links();
						$m = BARAEM_OLD_META;
						$w = baraem_old_where();
						// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
						$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p WHERE $w AND p.post_status IN ('publish','private') AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} h WHERE h.post_id = p.ID AND h.meta_key = '$m' )" );
						foreach ( array_chunk( $ids, 500 ) as $chunk ) {
							$list = implode( ',', array_map( 'intval', $chunk ) );
							$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT ID, '$m', post_status FROM {$wpdb->posts} WHERE ID IN ($list)" );
							$wpdb->query( "UPDATE {$wpdb->posts} SET post_status = 'draft' WHERE ID IN ($list)" );
						}
						// phpcs:enable
						foreach ( $ids as $id ) {
							clean_post_cache( (int) $id );
						}
						$done = count( $ids );
					} elseif ( 'restore' === $act ) {
						// Out of the trash a few at a time (WordPress's own way: it gives the post its name back), then every
						// hidden post to its former status at once.
						$ids = baraem_old_ids( 'trash', 100 );
						foreach ( $ids as $id ) {
							wp_untrash_post( $id ); // becomes a draft; the statement below gives the former status
						}
						$left = count( baraem_old_ids( 'trash', 1 ) );
						$done = count( $ids ) + ( $left ? 0 : baraem_old_restore_drafts() );
					} elseif ( 'trash' === $act ) {
						// With the trash turned off, wp_trash_post() deletes for good: refuse rather than lose the posts.
						if ( ! EMPTY_TRASH_DAYS ) {
							return new WP_Error( 'baraem_old', 'سلة الموقع معطّلة، فلو نُقلت المنشورات إليها لحُذفت نهائيًا. أبقها مخفية، أو احذفها حذفًا نهائيًا عن قصد.', array( 'status' => 409 ) );
						}
						$ids = baraem_old_ids( 'draft', 100 );
						foreach ( $ids as $id ) {
							// Counted only when it really went to the trash.
							if ( wp_trash_post( $id ) ) {
								++$done;
							}
						}
						$left = count( baraem_old_ids( 'draft', 1 ) );
					} else {
						$c = baraem_old_counts();
						if ( $c['importDrafts'] > 0 ) {
							return new WP_Error( 'baraem_old', 'في المسودات ' . $c['importDrafts'] . ' مادة منقولة لم تُراجع بعد؛ راجعها أولًا، فهي تحتاج منشوراتها القديمة.', array( 'status' => 409 ) );
						}
						baraem_old_remember_links();
						$ids = baraem_old_ids( 'trash', 50 );
						foreach ( $ids as $id ) {
							wp_delete_post( $id, true );
						}
						$done = count( $ids );
						$left = count( baraem_old_ids( 'trash', 1 ) );
					}
					return rest_ensure_response( array( 'done' => $done, 'left' => $left, 'counts' => baraem_old_counts() ) );
				},
			)
		);
	}
);

// Leaving this theme: the hidden posts are shown again at once (the other theme knows nothing of this tool, and the
// site must not lose its content). Those in the trash stay there.
add_action( 'switch_theme', fn() => baraem_old_restore_drafts() );

// An old post's address (hidden, trashed or deleted) leads to its new item.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() ) {
			return;
		}
		$id   = (int) get_query_var( 'p' );
		$name = (string) get_query_var( 'name' );
		if ( ! $id && '' === $name ) {
			return;
		}
		$map  = (array) get_option( BARAEM_OLD_LINKS, array() );
		$slug = '' !== $name ? sanitize_title_for_query( $name ) : '';
		$to   = $id ? (int) ( $map['id'][ $id ] ?? 0 ) : (int) ( $map['slug'][ $slug ] ?? 0 );
		if ( ! $to && $slug ) {
			// Not kept yet (an import after the posts were hidden): asked of the database.
			global $wpdb;
			$old = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND ( post_name = %s OR post_name LIKE %s ) LIMIT 1", $slug, $wpdb->esc_like( $slug . '__trashed' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$id  = $old;
		}
		if ( ! $to && $id ) {
			global $wpdb;
			$to = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'baraem_source_id' AND meta_value = %s LIMIT 1", (string) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		if ( $to && 'publish' === get_post_status( $to ) && in_array( get_post_type( $to ), baraem_types(), true ) ) {
			wp_safe_redirect( get_permalink( $to ), 301 );
			exit;
		}
	},
	0
);

add_action(
	'admin_menu',
	function () {
		add_management_page( 'المحتوى القديم', 'المحتوى القديم', 'manage_options', 'baraem-old-content', 'baraem_old_render' );
	}
);

function baraem_old_render() {
	echo '<div class="wrap">' . baraem_import_tabs( 'baraem-old-content' ) . '<div id="baraem-screen" class="tve tvi" dir="rtl"><p class="tve-loading">جارٍ التحميل…</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
}

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( 'baraem-old-content' !== sanitize_key( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_enqueue_style( 'baraem-importer', BARAEM_URI . '/assets/admin/importer.css', array( 'baraem-admin' ), BARAEM_VERSION );
		wp_enqueue_style( 'baraem-manage', BARAEM_URI . '/assets/admin/manage.css', array( 'baraem-admin' ), BARAEM_VERSION );
		wp_enqueue_script( 'baraem-manage-common', BARAEM_URI . '/assets/admin/manage-common.js', array( 'baraem-admin-common' ), BARAEM_VERSION, true );
		wp_enqueue_script( 'baraem-old-content', BARAEM_URI . '/assets/admin/old-content.js', array( 'wp-api-fetch', 'baraem-admin-common', 'baraem-manage-common' ), BARAEM_VERSION, true );
		wp_add_inline_script(
			'baraem-old-content',
			'window.BARAEM_OLD=' . wp_json_encode(
				array(
					'counts'  => baraem_old_counts(),
					'drafts'  => admin_url( 'tools.php?page=baraem-fix-drafts' ),
					'trash'   => admin_url( 'edit.php?post_status=trash&post_type=post' ),
					'posts'   => admin_url( 'edit.php?post_type=post' ),
					'importer' => admin_url( 'tools.php?page=baraem-importer' ),
				),
				JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);
