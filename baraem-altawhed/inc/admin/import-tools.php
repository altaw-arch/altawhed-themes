<?php
/**
 * Four tools of «الاستيراد», all worked in the browser (assets/admin/import-tools.js), the server only saving:
 *   baraem-import-excel   a list of lessons and links (xlsx / csv): reviewed, then published or saved as drafts;
 *   baraem-import-folder  the files of a folder («الملفات» or an FTP account) become items, reviewed the same way;
 *   baraem-durations      the duration of every audio and video without one (files read by the browser, YouTube too).
 */

defined( 'ABSPATH' ) || exit;

const BARAEM_IMPORT_TOOL_PAGES = array( 'baraem-safe-names', 'baraem-import-excel', 'baraem-import-folder', 'baraem-durations', 'baraem-images', 'baraem-duplicates' );

add_action(
	'admin_menu',
	function () {
		foreach ( BARAEM_IMPORT_TOOL_PAGES as $slug ) {
			$label = baraem_import_tools()[ $slug ][0];
			add_management_page( $label, $label, 'manage_options', $slug, 'baraem_import_tool_render' );
		}
	}
);

function baraem_import_tool_render() {
	$slug = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="wrap">' . baraem_import_tabs( $slug ) . '<div id="baraem-screen" class="tve tvi" dir="rtl" data-mode="' . esc_attr( $slug ) . '"><p class="tve-loading">جارٍ التحميل…</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
}

add_action(
	'admin_enqueue_scripts',
	function () {
		$slug = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $slug, BARAEM_IMPORT_TOOL_PAGES, true ) ) {
			return;
		}
		wp_enqueue_style( 'baraem-importer', BARAEM_URI . '/assets/admin/importer.css', array( 'baraem-admin' ), BARAEM_VERSION );
		wp_enqueue_script( 'baraem-import-tools', BARAEM_URI . '/assets/admin/import-tools.js', array( 'wp-api-fetch', 'baraem-combo', 'baraem-admin-common' ), BARAEM_VERSION, true );
		$sections = array();
		$cats     = array();
		foreach ( baraem_sections() as $key => $s ) {
			$sections[ $key ] = array( 'type' => $s['type'], 'plural' => $s['plural'], 'single' => $s['single'], 'ti' => $s['ti'], 'media' => $s['media'], 'catTax' => $s['cat'][0] ?? '', 'people' => (bool) $s['people'], 'series' => (bool) $s['series'] );
			if ( $s['cat'] ) {
				$cats[ $s['cat'][0] ] = baraem_admin_terms( $s['cat'][0] );
			}
		}
		wp_add_inline_script(
			'baraem-import-tools',
			'window.BARAEM_IT=' . wp_json_encode(
				array(
					'mode'       => $slug,
					'sections'   => $sections,
					'cats'       => $cats,
					'sheikhs'    => baraem_admin_sheikhs(),
					'seriesList' => baraem_admin_series(),
					'accountsUrl' => baraem_manage_url( 'accounts' ), // «من مجلد»: where an account's address is set
					'durations'  => admin_url( 'tools.php?page=baraem-durations' ),
				),
				JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
);

// Which of these links are already an item's media (so a list or a folder never adds the same file twice).
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/import/existing',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_others_posts' ), // it sees every item, drafts included
				'args'                => array( 'urls' => array( 'required' => true, 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					global $wpdb;
					$urls = array_values( array_unique( array_filter( array_map( 'strval', array_slice( (array) $req['urls'], 0, 2000 ) ) ) ) );
					if ( ! $urls ) {
						return rest_ensure_response( array( 'existing' => array() ) );
					}
					// YouTube links are compared by their video id.
					$ids = array();
					foreach ( $urls as $u ) {
						if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~i', $u, $m ) ) {
							$ids[ $m[1] ] = $u;
						}
					}
					$in    = implode( ',', array_fill( 0, count( $urls ), '%s' ) );
					$found = $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'baraem_media_url' AND meta_value IN ($in)", $urls ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders
					if ( $ids ) {
						$in2 = implode( ',', array_fill( 0, count( $ids ), '%s' ) );
						foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'baraem_youtube_id' AND meta_value IN ($in2)", array_keys( $ids ) ) ) as $y ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders
							// MySQL compares without case, but a video id is case-sensitive: only an exact match counts.
							if ( isset( $ids[ $y ] ) ) {
								$found[] = $ids[ $y ];
							}
						}
					}
					// Google Drive links by their file's id: one file has several addresses.
					$gd = array();
					foreach ( $urls as $u ) {
						$d = baraem_drive_id( $u );
						if ( $d ) {
							$gd[ $d ][] = $u;
						}
					}
					if ( $gd ) {
						foreach ( $wpdb->get_col( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'baraem_media_url' AND m.meta_value LIKE '%.google.com/%' AND p.post_status <> 'trash'" ) as $v ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
							$found = array_merge( $found, $gd[ baraem_drive_id( $v ) ] ?? array() );
						}
					}
					return rest_ensure_response( array( 'existing' => array_values( array_unique( $found ) ) ) );
				},
			)
		);
	}
);

/*
 * Never the same video twice from the importers (owner, 14 Dec 2026: from «مقارنة القنوات» every item was made twice, two
 * runs going at once on a slow line). A request marked ?baraem_once=1 is refused (409, baraem_duplicate) when an item of the
 * site (not in the trash) has that YouTube video or that file, and while another request for the same one is being saved.
 */
add_action(
	'init',
	function () {
		foreach ( baraem_sections() as $s ) {
			add_filter( 'rest_pre_insert_' . $s['type'], 'baraem_import_once', 10, 2 );
		}
	},
	20
);

/**
 * @param stdClass|WP_Error $post    The item about to be made.
 * @param WP_REST_Request  $request The request.
 */
function baraem_import_once( $post, $request ) {
	global $wpdb;
	if ( is_wp_error( $post ) || empty( $request['baraem_once'] ) || ! empty( $request['id'] ) ) {
		return $post;
	}
	$meta = (array) $request['meta'];
	$url  = (string) ( $meta['baraem_media_url'] ?? '' );
	$yt   = (string) ( $meta['baraem_youtube_id'] ?? '' );
	if ( '' === $yt && preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~i', $url, $m ) ) {
		$yt = $m[1];
	}
	if ( '' === $url && '' === $yt ) {
		return $post;
	}
	$gd = '' === $yt ? (string) baraem_drive_id( $url ) : '';
	$dup = new WP_Error( 'baraem_duplicate', 'هذه المادة موجودة في الموقع.', array( 'status' => 409 ) );
	// Another request for the same one is being saved now: one lock per video or file, gone when that request ends.
	$key = 'baraem_once_' . md5( '' !== $yt ? 'yt:' . $yt : ( $gd ? 'gd:' . $gd : $url ) );
	if ( ! add_option( $key, time(), '', 'no' ) ) {
		if ( (int) get_option( $key ) > time() - 120 ) {
			return $dup;
		}
		update_option( $key, time(), false ); // left by a request that stopped
	}
	add_action( 'shutdown', fn() => delete_option( $key ) );
	// Already an item of the site.
	$have = '' !== $yt
		? $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'baraem_youtube_id' AND m.meta_value = %s AND p.post_status <> 'trash'", $yt ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		: array();
	$have = array_filter( $have, fn( $v ) => $v === $yt ); // a video id is case-sensitive
	if ( ! $have && '' !== $url ) {
		$have = $wpdb->get_col( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'baraem_media_url' AND m.meta_value = %s AND p.post_status <> 'trash' LIMIT 1", $url ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	if ( ! $have && $gd ) {
		$have = $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'baraem_media_url' AND m.meta_value LIKE %s AND p.post_status <> 'trash'", '%' . $wpdb->esc_like( $gd ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$have = array_filter( $have, fn( $v ) => baraem_drive_id( $v ) === $gd ); // an id is case-sensitive
	}
	return $have ? $dup : $post;
}

/*
 * «فحص المواد المكررة» (owner, 14 Dec 2026): within one section and one kind of media (an audio is never a video's copy),
 * two items are copies when three things meet (owner, 14 Dec 2026): the same sheikh (where the section has sheikhs), the
 * same duration (±2 s; the same file size when a duration is missing), and the same title or one of the same meaning
 * (the same words once cleaned and made plain, and the same lesson number). The same YouTube video or the same file
 * is always a copy. GET baraem/v1/duplicates → groups.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/duplicates',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'edit_others_posts' ),
				'callback'            => fn() => rest_ensure_response( array( 'groups' => baraem_find_duplicates() ) ),
			)
		);
	}
);

/** The kind of media of an item: video, audio, pdf or other. */
function baraem_dup_kind( $kind, $url ) {
	if ( 'youtube' === $kind ) {
		return 'video';
	}
	$ext = strtolower( pathinfo( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
	if ( in_array( $ext, array( 'mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav', 'wma', 'amr' ), true ) ) {
		return 'audio';
	}
	if ( in_array( $ext, array( 'mp4', 'webm', 'mov', 'mkv', 'avi', 'm4v', '3gp' ), true ) ) {
		return 'video';
	}
	return 'pdf' === $ext ? 'pdf' : ( '' !== (string) $url ? 'other' : '' );
}

/**
 * A title's words for comparing: cleaned as a YouTube title is, letters made plain, number words as digits, without
 * «ال», a leading «و» or small words. Returns [ words, numbers ].
 */
function baraem_dup_words( $title ) {
	$t = function_exists( 'baraem_clean_title' ) ? baraem_clean_title( $title ) : (string) $title;
	$t = strtr( baraem_normalize_ar( $t ), array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
	$t = baraem_words_to_digits( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $t ) );
	$t = preg_replace( '/(\d)(\p{L})|(\p{L})(\d)/u', '$1$3 $2$4', $t );
	static $stop = null;
	if ( null === $stop ) {
		$stop = array_flip( array( 'في', 'من', 'علي', 'عن', 'الي', 'او', 'ام', 'ثم', 'مع', 'ما', 'ماذا', 'هل', 'ان', 'لا', 'لم', 'لن', 'قد', 'كل', 'هو', 'هي', 'هذا', 'هذه', 'ذلك', 'تلك', 'التي', 'الذي', 'الذين', 'كيف', 'متي', 'اين', 'لماذا', 'بين', 'حتي', 'بعد', 'قبل', 'عند', 'يا', 'به', 'بها', 'له', 'لها', 'فيه', 'فيها', 'منه', 'منها', 'عليه', 'عليها', 'درس', 'الدرس', 'محاضره', 'المحاضره', 'حلقه', 'الحلقه', 'مجلس', 'المجلس', 'جزء', 'الجزء', 'رقم', 'مقطع', 'كامل', 'كامله', 'جديد' ) );
	}
	$words = array();
	$nums  = array();
	foreach ( preg_split( '/\s+/u', trim( $t ) ) as $w ) {
		if ( '' === $w || isset( $stop[ $w ] ) ) {
			continue;
		}
		if ( preg_match( '/^\d+$/', $w ) ) {
			$nums[] = (int) $w;
			continue;
		}
		$w = preg_replace( '/^(?:وال|فال|بال|كال|لل|ال)(?=\p{L}{2})/u', '', $w );
		$w = preg_replace( '/^[وف](?=\p{L}{3})/u', '', $w );
		if ( mb_strlen( $w ) > 1 && ! isset( $stop[ $w ] ) ) {
			$words[ $w ] = true;
		}
	}
	sort( $nums );
	return array( array_keys( $words ), $nums );
}

/** Two titles the same or of the same meaning: the same lesson numbers, and most of their words shared. */
function baraem_dup_same_title( $a, $b ) {
	if ( $a[1] !== $b[1] || ! $a[0] || ! $b[0] ) {
		return false;
	}
	$both  = count( array_intersect( $a[0], $b[0] ) );
	$small = min( count( $a[0] ), count( $b[0] ) );
	$large = max( count( $a[0] ), count( $b[0] ) );
	return $both >= min( 2, $small ) && $both / $small >= 0.7 && $both / $large >= 0.4;
}

function baraem_find_duplicates() {
	global $wpdb;
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$groups = array();
	foreach ( baraem_sections() as $key => $s ) {
		$keys = array( 'baraem_duration', 'baraem_file_size', 'baraem_media_url', 'baraem_youtube_id', 'baraem_media_kind', 'baraem_series_order', '_thumbnail_id' );
		$cols = implode( ', ', array_map( fn( $k ) => "MAX( CASE WHEN m.meta_key = '$k' THEN m.meta_value END ) AS `$k`", $keys ) ); // the theme's own key names
		$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title, p.post_status, p.post_date, $cols FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ($in) WHERE p.post_type = %s AND p.post_status IN ( 'publish', 'future', 'draft', 'pending', 'private' ) GROUP BY p.ID", array_merge( $keys, array( $s['type'] ) ) ), ARRAY_A );
		if ( count( $rows ) < 2 ) {
			continue;
		}
		$terms = array();
		$names = array();
		$taxes = array_values( array_filter( array( $s['people'] ? 'baraem_sheikh' : '', $s['series'] ? 'baraem_series' : '' ) ) );
		if ( $taxes ) {
			$tin = implode( ',', array_fill( 0, count( $taxes ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT r.object_id, tt.taxonomy, t.term_id, t.name FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE p.post_type = %s AND tt.taxonomy IN ($tin)", array_merge( array( $s['type'] ), $taxes ) ), ARRAY_N ) as $x ) {
				$terms[ $x[0] ][ $x[1] ][] = (int) $x[2];
				$names[ $x[2] ]            = html_entity_decode( $x[3], ENT_QUOTES, 'UTF-8' );
			}
		}
		// Copies joined two by two (union-find), then gathered.
		$up   = array();
		$find = function ( $a ) use ( &$up, &$find ) {
			return ( $up[ $a ] ?? $a ) === $a ? $a : ( $up[ $a ] = $find( $up[ $a ] ) );
		};
		$join = function ( $a, $b ) use ( &$up, $find ) {
			$a = $find( $a );
			$b = $find( $b );
			if ( $a !== $b ) {
				$up[ $b ] = $a;
			}
		};
		$by = array();
		foreach ( $rows as $r ) {
			$id   = (int) $r['ID'];
			$kind = baraem_dup_kind( (string) $r['baraem_media_kind'], (string) $r['baraem_media_url'] );
			$sh   = $terms[ $id ]['baraem_sheikh'] ?? array();
			sort( $sh );
			// Where there are no sheikhs (the kids' episodes), two in different series are never copies.
			$who  = $s['people'] ? implode( ',', $sh ) : ( $s['series'] ? 's' . (string) ( $terms[ $id ]['baraem_series'][0] ?? '-' ) : '-' );
			if ( $s['people'] && '' === $who ) {
				$who = 'none';
			}
			if ( '' !== (string) $r['baraem_youtube_id'] ) {
				$by[ 'yt|' . $r['baraem_youtube_id'] ][] = $id;
			} elseif ( '' !== (string) $r['baraem_media_url'] ) {
				$by[ 'url|' . rawurldecode( (string) $r['baraem_media_url'] ) ][] = $id;
			}
			if ( 'none' === $who || '' === $kind ) {
				continue; // no sheikh, or no media: nothing to compare by
			}
			$dur  = (int) round( (float) $r['baraem_duration'] );
			$size = (int) $r['baraem_file_size'];
			if ( $dur > 0 ) {
				$by[ "dur|$kind|$who" ][] = array( $dur, $id );
			} elseif ( $size > 0 ) { // no duration: the same file size instead
				$by[ "size|$kind|$who|$size" ][] = array( 0, $id );
			}
		}
		$rows = array_column( $rows, null, 'ID' );
		$words = array();
		$wf    = function ( $id ) use ( &$words, $rows ) {
			return $words[ $id ] ?? ( $words[ $id ] = baraem_dup_words( html_entity_decode( $rows[ $id ]['post_title'], ENT_QUOTES, 'UTF-8' ) ) );
		};
		foreach ( $by as $k => $ids ) {
			if ( 0 === strpos( $k, 'yt|' ) || 0 === strpos( $k, 'url|' ) ) { // the same video or file
				for ( $i = 1; $i < count( $ids ); $i++ ) {
					$join( $ids[0], $ids[ $i ] );
				}
				continue;
			}
			// The same duration within 2 seconds (or the same size), and the same title or one of the same meaning.
			usort( $ids, fn( $a, $b ) => $a[0] <=> $b[0] );
			$n = count( $ids );
			for ( $i = 0; $i < $n; $i++ ) {
				for ( $j = $i + 1; $j < $n && $ids[ $j ][0] - $ids[ $i ][0] <= 2; $j++ ) {
					if ( baraem_dup_same_title( $wf( $ids[ $i ][1] ), $wf( $ids[ $j ][1] ) ) ) {
						$join( $ids[ $i ][1], $ids[ $j ][1] );
					}
				}
			}
		}
		$sets = array();
		foreach ( $up as $a => $b ) {
			$sets[ $find( $a ) ][ $a ] = true;
			$sets[ $find( $a ) ][ $find( $a ) ] = true;
		}
		$info = $rows;
		foreach ( $sets as $set ) {
			$items = array();
			foreach ( array_keys( $set ) as $id ) {
				$r       = $info[ $id ];
				$t       = $terms[ $id ] ?? array();
				$ser     = $t['baraem_series'][0] ?? 0;
				$items[] = array(
					'id'     => $id,
					'title'  => html_entity_decode( $r['post_title'], ENT_QUOTES, 'UTF-8' ),
					'status' => $r['post_status'],
					'date'   => substr( $r['post_date'], 0, 10 ),
					'sheikh' => implode( '، ', array_map( fn( $x ) => $names[ $x ] ?? '', $t['baraem_sheikh'] ?? array() ) ),
					'series' => $ser ? ( $names[ $ser ] ?? '' ) : '',
					'order'  => (int) $r['baraem_series_order'],
					'image'  => (int) $r['_thumbnail_id'] > 0,
					'dur'    => (int) round( (float) $r['baraem_duration'] ),
					'size'   => (int) $r['baraem_file_size'],
					'kind'   => baraem_dup_kind( (string) $r['baraem_media_kind'], (string) $r['baraem_media_url'] ),
					'link'   => (string) get_permalink( $id ),
					'edit'   => baraem_screen_url( $key, 'editor', $id ),
				);
			}
			// The one to keep: the most complete (published, in a series with its place, with a picture), then the oldest.
			usort( $items, fn( $a, $b ) => ( ( 'publish' === $b['status'] ) * 4 + ( '' !== $b['series'] ) * 2 + ( $b['order'] > 0 ) + $b['image'] ) <=> ( ( 'publish' === $a['status'] ) * 4 + ( '' !== $a['series'] ) * 2 + ( $a['order'] > 0 ) + $a['image'] ) ?: strcmp( $a['date'], $b['date'] ) ?: $a['id'] <=> $b['id'] );
			$groups[] = array( 'section' => $key, 'plural' => $s['plural'], 'items' => $items );
		}
	}
	return $groups;
}
