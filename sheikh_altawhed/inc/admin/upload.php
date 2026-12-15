<?php
/**
 * Files from the dashboard, without FTP: a file of any size is sent in pieces (one request each, so the host's upload limit
 * never stops it; a broken connection resumes at the last piece) and saved in an orderly folder, as with FTP:
 *  - the site's own «media» folder when it exists (where the current site keeps its audio and books), else
 *    uploads/media/; inside it the folder asked for (e.g. audio/سيد-عبد-العال/فاتحة-الكتاب), made when missing;
 *  - each file is also added to the media library, so it can be picked in the editors.
 *
 * POST tawhed/v1/upload  headers: X-Tawhed-Upload (id), X-Tawhed-Index, X-Tawhed-Total, X-Tawhed-Piece (piece size),
 *                         X-Tawhed-Name, X-Tawhed-Size, X-Tawhed-Folder; body: the piece's raw bytes.
 *                         → { received, done, url?, id?, path? }
 * GET  tawhed/v1/upload?id=…    → { received } (pieces already there, to resume)
 * GET  tawhed/v1/upload/folders → { base, folders[] } (existing folders, to choose from)
 * GET  tawhed/v1/files?path=…   → { base, path, folders[], files[] } (one folder, as in an FTP program)
 * POST tawhed/v1/files/folder   { path, name } → a new folder inside path
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_UPLOAD_TYPES = array(
	'mp3'  => 'audio/mpeg',
	'm4a'  => 'audio/mp4',
	'aac'  => 'audio/aac',
	'ogg'  => 'audio/ogg',
	'opus' => 'audio/ogg',
	'wav'  => 'audio/wav',
	'mp4'  => 'video/mp4',
	'webm' => 'video/webm',
	'mov'  => 'video/quicktime',
	'pdf'  => 'application/pdf',
);
const TAWHED_UPLOAD_MAX = 4 * GB_IN_BYTES; // one file

/** Where files go: [path, url, label]. The site's «media» folder when it exists and can be written, else uploads/media. */
function tawhed_upload_base() {
	$media = untrailingslashit( ABSPATH ) . '/media';
	if ( is_dir( $media ) && wp_is_writable( $media ) ) {
		return array( $media, home_url( '/media' ), 'media' );
	}
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'media';
	wp_mkdir_p( $dir );
	return array( $dir, trailingslashit( $up['baseurl'] ) . 'media', 'wp-content/uploads/media' );
}

/** A folder path asked for → safe segments (letters of any language, digits, - _ .), no «..», at most 6 deep. */
function tawhed_upload_folder( $raw ) {
	$out = array();
	foreach ( explode( '/', str_replace( '\\', '/', (string) $raw ) ) as $seg ) {
		$seg = trim( preg_replace( '/[^\p{L}\p{N}_.\-]+/u', '-', trim( $seg ) ), '-.' );
		if ( '' !== $seg && '..' !== $seg && count( $out ) < 6 ) {
			$out[] = mb_substr( $seg, 0, 80 );
		}
	}
	return implode( '/', $out );
}

/** The folder for pieces in progress (refused to the web on Apache; random names elsewhere). */
function tawhed_upload_tmp_dir() {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'tawhed-uploads-tmp';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

function tawhed_upload_id( $raw ) {
	return preg_match( '/^[a-z0-9]{16,40}$/', (string) $raw ) ? (string) $raw : '';
}

/** The file types allowed: ours, as far as the site allows them (upload_mimes). */
function tawhed_upload_types() {
	$site = get_allowed_mime_types();
	$out  = array();
	foreach ( TAWHED_UPLOAD_TYPES as $ext => $mime ) {
		foreach ( $site as $exts => $m ) {
			if ( in_array( $ext, explode( '|', $exts ), true ) ) {
				$out[ $ext ] = $mime;
				break;
			}
		}
	}
	return $out;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'upload_files' );
		register_rest_route(
			'tawhed/v1',
			'/upload',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					'callback'            => function ( WP_REST_Request $req ) {
						$id = tawhed_upload_id( $req['id'] );
						if ( ! $id ) {
							return new WP_Error( 'tawhed_upload', 'معرّف غير صالح', array( 'status' => 400 ) );
						}
						$meta = get_transient( 'tawhed_up_' . $id . '_' . get_current_user_id() ); // this user's own pieces
						return rest_ensure_response( array( 'received' => is_array( $meta ) ? (int) $meta['received'] : 0 ) );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'callback'            => 'tawhed_upload_piece',
				),
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/upload/folders',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function () {
					list( $base, , $label ) = tawhed_upload_base();
					$out = array();
					try {
						$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST, RecursiveIteratorIterator::CATCH_GET_CHILD );
						$it->setMaxDepth( 3 );
						foreach ( $it as $f ) {
							if ( $f->isDir() && count( $out ) < 800 && '.' !== $f->getFilename()[0] ) {
								$out[] = str_replace( '\\', '/', substr( $f->getPathname(), strlen( $base ) + 1 ) );
							}
						}
					} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement -- an unreadable folder: the list so far
					}
					sort( $out );
					return rest_ensure_response( array( 'base' => $label, 'folders' => $out ) );
				},
			)
		);
	}
);

function tawhed_upload_piece( WP_REST_Request $req ) {
	$types  = tawhed_upload_types();
	$id     = tawhed_upload_id( $req->get_header( 'x_tawhed_upload' ) );
	$index  = (int) $req->get_header( 'x_tawhed_index' );
	$total  = (int) $req->get_header( 'x_tawhed_total' );
	$piece  = (int) $req->get_header( 'x_tawhed_piece' );
	$size   = (int) $req->get_header( 'x_tawhed_size' );
	$root    = preg_replace( '/[^a-z0-9]/', '', (string) $req->get_header( 'x_tawhed_root' ) ); // "" = the site's media; else an account (file-accounts.php)
	$replace = '1' === (string) $req->get_header( 'x_tawhed_replace' );
	$name    = '' === $root ? sanitize_file_name( rawurldecode( (string) $req->get_header( 'x_tawhed_name' ) ) ) : tawhed_safe_name( rawurldecode( (string) $req->get_header( 'x_tawhed_name' ) ) );
	$folder  = tawhed_safe_rel( rawurldecode( (string) $req->get_header( 'x_tawhed_folder' ) ) );
	// Latin names (owner, 14 Dec 2026): the file, and the sub-folders of a folder uploaded whole (X-Tawhed-Sub); their
	// Arabic names are kept (safe-names.php), so items made from them get Arabic titles. The folder you are in stays as it is.
	$orig_name = tawhed_safe_name( rawurldecode( (string) $req->get_header( 'x_tawhed_name' ) ) ) ?: $name; // as it came (spaces and all)
	$name      = tawhed_latin_name( $name );
	$sub       = tawhed_safe_rel( rawurldecode( (string) $req->get_header( 'x_tawhed_sub' ) ) );
	$sub_lat   = '' !== $sub ? array_map( 'tawhed_latin_name', explode( '/', $sub ) ) : array();
	if ( $sub_lat ) {
		$folder = trim( $folder . '/' . implode( '/', $sub_lat ), '/' );
	}
	$ext     = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$type_ok = '' === $root ? isset( $types[ $ext ] ) : tawhed_account_ext_ok( $name );
	if ( ! tawhed_files_can( $root, $replace ? 'change' : 'read' ) ) {
		return new WP_Error( 'tawhed_upload', $replace ? 'استبدال الملفات للمحررين والمدير فقط' : 'ليس لك الوصول إلى هذا الحساب', array( 'status' => 403 ) );
	}
	if ( tawhed_rel_hidden( $folder ) || '.' === ( $name[0] ?? '' ) ) {
		return new WP_Error( 'tawhed_upload', 'لا يُرفع إلى مجلد مخفي ولا ملف مخفي', array( 'status' => 403 ) );
	}
	if ( ! $id || $total < 1 || $index < 0 || $index >= $total || $piece < MB_IN_BYTES || $piece > 8 * MB_IN_BYTES || $size < 1 || $size > TAWHED_UPLOAD_MAX
		|| (int) ceil( $size / $piece ) !== $total || ! $type_ok ) {
		return new WP_Error( 'tawhed_upload', 'نوع الملف غير مسموح به أو بيانات الرفع غير صالحة. المسموح: ' . implode( '، ', '' === $root ? array_keys( $types ) : TAWHED_ACCOUNT_EXTS ), array( 'status' => 400 ) );
	}
	// This upload already finished (the last piece sent again after its answer was lost): the same answer, not a second copy.
	$done_key = 'tawhed_up_done_' . $id;
	$done     = get_transient( $done_key );
	if ( is_array( $done ) && (int) $done['user'] === get_current_user_id() ) {
		return rest_ensure_response( $done['response'] );
	}
	// Kept an hour so that a retry finds it.
	$finish = function ( $response ) use ( $done_key ) {
		set_transient( $done_key, array( 'user' => get_current_user_id(), 'response' => $response ), HOUR_IN_SECONDS );
		return rest_ensure_response( $response );
	};
	if ( 0 === $index ) {
		// The site's storage quota (multisite) and the room left on the disk.
		if ( is_multisite() && ( get_space_allowed() - get_space_used() ) * MB_IN_BYTES < $size ) {
			return new WP_Error( 'tawhed_upload', 'المساحة المخصصة للموقع لا تتسع لهذا الملف', array( 'status' => 400 ) );
		}
		$free = function_exists( 'disk_free_space' ) ? @disk_free_space( tawhed_upload_tmp_dir() ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false !== $free && $free < 2 * $size ) {
			return new WP_Error( 'tawhed_upload', 'المساحة الحرة على الخادم لا تكفي لهذا الملف', array( 'status' => 400 ) );
		}
	}
	// The pieces are kept per user: another user with the same name, size and folder never continues or blocks them
	// (security review, 12 Dec 2026; as in براعم التوحيد).
	$key  = 'tawhed_up_' . $id . '_' . get_current_user_id();
	$part = tawhed_upload_tmp_dir() . '/' . $id . '-u' . get_current_user_id() . '.part';
	$meta = get_transient( $key );
	if ( ! is_array( $meta ) ) {
		// A new upload (or one whose record expired): the pieces already written still count, from the file's size.
		$have = file_exists( $part ) ? (int) floor( filesize( $part ) / $piece ) : 0;
		$meta = array( 'received' => min( $have, $total - 1 ), 'name' => $name, 'total' => $total, 'size' => $size, 'piece' => $piece, 'user' => get_current_user_id() );
	}
	if ( (int) $meta['user'] !== get_current_user_id() || $meta['name'] !== $name || (int) $meta['total'] !== $total || (int) $meta['piece'] !== $piece ) {
		return new WP_Error( 'tawhed_upload', 'رفع آخر بالمعرّف نفسه', array( 'status' => 409 ) );
	}
	if ( $index > (int) $meta['received'] ) {
		return new WP_Error( 'tawhed_upload', 'جزء خارج الترتيب', array( 'status' => 409, 'received' => (int) $meta['received'] ) );
	}
	$body = $req->get_body();
	$want = $index === $total - 1 ? $size - $index * $piece : $piece;
	if ( strlen( $body ) !== $want ) {
		return new WP_Error( 'tawhed_upload', 'حجم الجزء غير صحيح؛ أعد المحاولة', array( 'status' => 400 ) );
	}
	// Each piece is written at its own place in the file, so a piece sent twice (a retry) can never be added twice.
	$fh = fopen( $part, 'c+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$ok = $fh && 0 === fseek( $fh, $index * $piece ) && false !== fwrite( $fh, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $fh ) {
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! $ok ) {
		return new WP_Error( 'tawhed_upload', 'تعذّر حفظ الجزء على الخادم (المساحة؟)', array( 'status' => 500 ) );
	}
	$meta['received'] = max( (int) $meta['received'], $index + 1 );
	set_transient( $key, $meta, 2 * DAY_IN_SECONDS );
	if ( $meta['received'] < $total ) {
		return rest_ensure_response( array( 'received' => $meta['received'], 'done' => false ) );
	}

	// The last piece: the whole file goes into its folder and the media library.
	clearstatcache( true, $part );
	if ( filesize( $part ) !== $size ) {
		return new WP_Error( 'tawhed_upload', 'لم تصل كل أجزاء الملف بعد', array( 'status' => 409, 'received' => (int) floor( filesize( $part ) / $piece ) ) );
	}
	delete_transient( $key );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( '' !== $root ) {
		// An account's folder: the content must match the type; the file goes there (no media library entry).
		$mimes  = array_filter( get_allowed_mime_types(), fn( $m, $exts ) => (bool) array_intersect( explode( '|', $exts ), TAWHED_ACCOUNT_EXTS ), ARRAY_FILTER_USE_BOTH );
		$mimes += array( 'rar' => 'application/x-rar-compressed', '7z' => 'application/x-7z-compressed' );
		$chk    = wp_check_filetype_and_ext( $part, $name, $mimes );
		if ( empty( $chk['ext'] ) ) {
			wp_delete_file( $part );
			return new WP_Error( 'tawhed_upload', 'محتوى الملف لا يطابق نوعه', array( 'status' => 400 ) );
		}
		$fs = Tawhed_Files_FS::open( $root, (string) $req->get_header( 'x_tawhed_ftp_pass' ) );
		if ( is_wp_error( $fs ) ) {
			set_transient( $key, $meta, 2 * DAY_IN_SECONDS ); // the file waits here: sending the last piece again finishes it
			return $fs;
		}
		$rel = $fs->put( $part, ( '' !== $folder ? $folder . '/' : '' ) . $name, $replace );
		if ( $rel ) {
			tawhed_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat );
		}
		if ( ! $rel ) {
			set_transient( $key, $meta, 2 * DAY_IN_SECONDS );
			return new WP_Error( 'tawhed_upload', 'تعذّر وضع الملف في مجلده', array( 'status' => 500 ) );
		}
		return $finish( array( 'received' => $total, 'done' => true, 'url' => $fs->url( $rel ), 'id' => 0, 'path' => $rel ) );
	}
	$check = wp_check_filetype_and_ext( $part, $name, $types );
	if ( empty( $check['ext'] ) ) {
		wp_delete_file( $part );
		return new WP_Error( 'tawhed_upload', 'محتوى الملف لا يطابق نوعه', array( 'status' => 400 ) );
	}
	list( $base, $base_url ) = tawhed_upload_base();
	$dir = $base . ( $folder ? '/' . $folder : '' );
	if ( ! wp_mkdir_p( $dir ) ) {
		return new WP_Error( 'tawhed_upload', 'تعذّر إنشاء المجلد ' . $folder, array( 'status' => 500 ) );
	}
	// An existing file is never replaced, unless «استبدال» was chosen for it (its address and library entry stay).
	$file = $replace && is_file( $dir . '/' . $name ) ? $name : wp_unique_filename( $dir, $name );
	$path = $dir . '/' . $file;
	// Replacing: the old file steps aside (.bak) and is deleted only once the new one is in; if the move fails it comes back.
	$bak = $replace && is_file( $path ) ? $path . '.bak' : '';
	if ( $bak && ! @rename( $path, $bak ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return new WP_Error( 'tawhed_upload', 'تعذّر نقل الملف إلى مجلده', array( 'status' => 500 ) );
	}
	if ( ! @rename( $part, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $bak ) {
			@rename( $bak, $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return new WP_Error( 'tawhed_upload', 'تعذّر نقل الملف إلى مجلده', array( 'status' => 500 ) );
	}
	if ( $bak ) {
		wp_delete_file( $bak );
	}
	@chmod( $path, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$rel = ( $folder ? $folder . '/' : '' ) . $file;
	tawhed_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat );
	$url = $base_url . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) );
	global $wpdb;
	$old = $replace ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid = %s LIMIT 1", $url ) ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $old ) {
		wp_update_attachment_metadata( $old, wp_generate_attachment_metadata( $old, $path ) );
		return $finish( array( 'received' => $total, 'done' => true, 'url' => $url, 'id' => $old, 'path' => $rel ) );
	}
	$aid = wp_insert_attachment(
		array(
			'post_mime_type' => $types[ $ext ],
			'post_title'     => preg_replace( '/\.[^.]+$/', '', $orig_name ), // its Arabic name
			'post_status'    => 'inherit',
			'guid'           => $url,
		),
		$path
	);
	if ( ! is_wp_error( $aid ) && $aid ) {
		wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $path ) );
	}
	return $finish( array( 'received' => $total, 'done' => true, 'url' => $url, 'id' => is_wp_error( $aid ) ? 0 : (int) $aid, 'path' => $rel ) );
}

/** A folder inside the base, checked: [absolute path, relative path] or null when outside or missing. */
function tawhed_files_dir( $rel ) {
	list( $base ) = tawhed_upload_base();
	$rel  = tawhed_upload_folder( $rel );
	$dir  = $base . ( '' !== $rel ? '/' . $rel : '' );
	$real = realpath( $dir );
	$root = realpath( $base );
	if ( ! $real || ! $root || ! is_dir( $real ) || 0 !== strpos( wp_normalize_path( $real ) . '/', wp_normalize_path( $root ) . '/' ) ) {
		return null;
	}
	return array( $real, $rel );
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'upload_files' );
		register_rest_route(
			'tawhed/v1',
			'/files',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$fs = tawhed_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$rel = tawhed_safe_rel( (string) $req['path'] );
					$l   = $fs->listing( $rel );
					if ( is_wp_error( $l ) ) {
						return $l;
					}
					// Each Latin name with its Arabic one, when it was given here (safe-names.php).
					if ( function_exists( 'tawhed_names_original' ) ) {
						foreach ( array( 0, 1 ) as $k ) {
							foreach ( $l[ $k ] as &$x ) {
								$o = tawhed_names_original( (string) $req['root'], ( '' !== $rel ? $rel . '/' : '' ) . $x['name'] );
								if ( '' !== $o ) {
									$x['orig'] = basename( $o );
								}
							}
							unset( $x );
						}
					}
					return rest_ensure_response( array( 'base' => $fs->label, 'root' => (string) $req['root'], 'path' => $rel, 'folders' => $l[0], 'files' => $l[1] ) );
				},
			)
		);
		// «تصحيح الأسماء العربية»: one folder at a time (safe-names.php), by whoever may change the account's files.
		register_rest_route(
			'tawhed/v1',
			'/files/fix-names',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					if ( ! tawhed_files_can( (string) $req['root'], 'change' ) ) {
						return new WP_Error( 'tawhed_files', 'تصحيح الأسماء للمحررين والمدير فقط', array( 'status' => 403 ) );
					}
					$fs = tawhed_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$r = tawhed_names_fix_folder( $fs, (string) $req['root'], tawhed_safe_rel( (string) $req['path'] ) );
					return is_wp_error( $r ) ? $r : rest_ensure_response( $r );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/files/folder',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$fs = tawhed_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$path = tawhed_safe_rel( (string) $req['path'] );
					$orig = tawhed_safe_name( (string) $req['name'] );
					$name = function_exists( 'tawhed_latin_name' ) ? tawhed_latin_name( $orig ) : $orig; // a Latin name; the Arabic one is kept
					if ( '' === $name || ! $fs->is_dir( $path ) ) {
						return new WP_Error( 'tawhed_files', 'اسم مجلد غير صالح', array( 'status' => 400 ) );
					}
					$new = ( '' !== $path ? $path . '/' : '' ) . $name;
					if ( $fs->exists( $new ) ) {
						return new WP_Error( 'tawhed_files', 'يوجد مجلد بهذا الاسم', array( 'status' => 409 ) );
					}
					if ( ! $fs->mkdir( $new ) ) {
						return new WP_Error( 'tawhed_files', 'تعذّر إنشاء المجلد', array( 'status' => 500 ) );
					}
					if ( $name !== $orig && function_exists( 'tawhed_names_remember' ) ) {
						tawhed_names_remember( (string) $req['root'], $new, $orig );
					}
					return rest_ensure_response( array( 'path' => $new ) );
				},
			)
		);
	}
);

// A file outside the uploads folder (the site's «media» folder) keeps its own address in the media library.
add_filter(
	'wp_get_attachment_url',
	function ( $url, $id ) {
		$file = (string) get_post_meta( $id, '_wp_attached_file', true );
		if ( $file && 0 === strpos( wp_normalize_path( $file ), wp_normalize_path( untrailingslashit( ABSPATH ) . '/media/' ) ) ) {
			return (string) get_post_field( 'guid', $id );
		}
		return $url;
	},
	10,
	2
);

// Pieces of an upload abandoned for over two days are removed (checked at most twice a day).
add_action(
	'admin_init',
	function () {
		if ( get_transient( 'tawhed_up_sweep' ) ) {
			return;
		}
		set_transient( 'tawhed_up_sweep', 1, 12 * HOUR_IN_SECONDS );
		foreach ( (array) glob( tawhed_upload_tmp_dir() . '/*.part' ) as $f ) {
			if ( $f && filemtime( $f ) < time() - 2 * DAY_IN_SECONDS ) {
				wp_delete_file( $f );
			}
		}
	}
);

/**
 * A piece of a PDF file on another host, for PDF.js in the dashboard (TawhedAdmin.openPdf): the magazine's files are on
 * ansarelsonna.com, which does not let the browser read them from this site. Only for signed-in editors, only PDF files,
 * at most 1 MB a request, with a short timeout and the safe request (no local or private addresses).
 * GET tawhed/v1/pdf-range?url=&start=&end= → the bytes, and the file's full length in X-Tawhed-Total.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/pdf-range',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'upload_files' ),
				'args'                => array(
					'url'   => array( 'required' => true, 'type' => 'string' ),
					'start' => array( 'type' => 'integer', 'default' => 0 ),
					'end'   => array( 'type' => 'integer', 'default' => 262143 ),
				),
				'callback'            => 'tawhed_pdf_range',
			)
		);
	}
);

/** Fetch bytes start..end of a PDF on another host: [ body, total ] or WP_Error. At most 1 MB a request. */
function tawhed_pdf_piece( $url, $start, $end ) {
	$start = max( 0, (int) $start );
	$end   = min( max( (int) $end, $start ), $start + MB_IN_BYTES - 1 );
	// A later piece only of a file already seen to be a PDF: else any file could be fetched through the site (security
	// review, 12 Dec 2026; as in براعم التوحيد).
	if ( $start > 0 && ! get_transient( 'tawhed_pdf_ok_' . md5( (string) $url ) ) ) {
		$head = tawhed_pdf_piece( $url, 0, 1023 );
		if ( is_wp_error( $head ) ) {
			return $head;
		}
	}
	$res   = apply_filters( 'tawhed_pdf_fetch', null, $url, $start, $end ); // for tests
	if ( null === $res ) {
		$res = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 25,
				'redirection'         => 3,
				'headers'             => array( 'Range' => "bytes={$start}-{$end}" ),
				'limit_response_size' => MB_IN_BYTES + 1024,
			)
		);
	}
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'tawhed_pdf_fetch', 'تعذّر الوصول إلى الملف: ' . $res->get_error_message(), array( 'status' => 502 ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = (string) wp_remote_retrieve_body( $res );
	if ( 206 === $code && preg_match( '#/(\d+)\s*$#', (string) wp_remote_retrieve_header( $res, 'content-range' ), $m ) ) {
		$total = (int) $m[1];
	} elseif ( 200 === $code && 0 === $start ) {
		// A host that ignores pieces: only its first part can be given.
		$total = (int) wp_remote_retrieve_header( $res, 'content-length' );
		$body  = substr( $body, 0, $end + 1 );
	} elseif ( 416 === $code ) {
		// A piece past the end of the file: not a host that cannot send pieces (that would close the book for a day).
		return new WP_Error( 'tawhed_pdf_range', 'خارج الملف', array( 'status' => 416 ) );
	} elseif ( 200 === $code ) {
		// The whole file for a later piece: this host really cannot send pieces (the only reply that closes the book for a day).
		return new WP_Error( 'tawhed_pdf_norange', 'الخادم لا يرسل الملف أجزاءً', array( 'status' => 502 ) );
	} else {
		// Any other reply (404, 429, 5xx…) is passing trouble, or a visitor's odd request: refused this time only (security
		// review, 12 Dec 2026: these used to close the book for everyone for a day).
		return new WP_Error( 'tawhed_pdf_fetch', 'تعذّر الوصول إلى الملف (' . $code . ')', array( 'status' => 502 ) );
	}
	if ( 0 === $start ) {
		if ( 0 !== strpos( $body, '%PDF' ) ) {
			return new WP_Error( 'tawhed_pdf_type', 'الملف ليس PDF', array( 'status' => 415 ) );
		}
		set_transient( 'tawhed_pdf_ok_' . md5( (string) $url ), 1, WEEK_IN_SECONDS );
	}
	return array( $body, $total );
}

/** Send a piece as raw bytes, with the file's full length in X-Tawhed-Total. */
function tawhed_pdf_send( $piece, $cache = false ) {
	if ( is_wp_error( $piece ) ) {
		return $piece;
	}
	list( $body, $total ) = $piece;
	if ( $cache ) {
		header( 'Cache-Control: public, max-age=86400' ); // a reader opening the same issue again does not ask the server again
	} else {
		nocache_headers();
	}
	header( 'Content-Type: application/octet-stream' );
	header( 'X-Content-Type-Options: nosniff' ); // never read as anything else by the browser (security review)
	header( 'X-Tawhed-Total: ' . $total );
	header( 'Content-Length: ' . strlen( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- raw bytes of the PDF piece
	exit;
}

function tawhed_pdf_range( WP_REST_Request $req ) {
	$url = esc_url_raw( (string) $req['url'] );
	if ( ! preg_match( '#^https?://#i', $url ) || ! preg_match( '#\.pdf$#i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
		return new WP_Error( 'tawhed_pdf_url', 'رابط ملف PDF غير صالح', array( 'status' => 400 ) );
	}
	return tawhed_pdf_send( tawhed_pdf_piece( $url, $req['start'], $req['end'] ) );
}

/**
 * The site's book / magazine reader, for visitors: the published item's own PDF (never any other address), in pieces,
 * only when the file is on another host that does not let the browser read it (the magazine on ansarelsonna.com).
 * GET tawhed/v1/read/<item id>?start=&end=
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/read/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'start' => array( 'type' => 'integer', 'default' => 0 ),
					'end'   => array( 'type' => 'integer', 'default' => 262143 ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					$id = (int) $req['id'];
					// No limit per address: on mobile networks many readers share one address, and a reader must never be stopped.
					list( $key, $s ) = tawhed_section_by_type( get_post_type( $id ) );
					$url = (string) get_post_meta( $id, 'tawhed_media_url', true );
					if ( ! $key || 'pdf' !== $s['media'] || 'publish' !== get_post_status( $id ) || '' !== (string) get_post_field( 'post_password', $id ) || ! preg_match( '#^https?://#i', $url ) || ! preg_match( '#\.pdf$#i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
						return new WP_Error( 'tawhed_read', 'لا ملف لهذه المادة', array( 'status' => 404 ) );
					}
					$piece = tawhed_pdf_piece_cached( $url, $req['start'], $req['end'] );
					// A book or issue with no size yet (imported ones): the reader has just learnt the file's whole length, so it is
					// kept and shown on its page from now on.
					if ( ! is_wp_error( $piece ) && (int) $piece[1] > 0 && ! (int) get_post_meta( $id, 'tawhed_file_size', true ) ) {
						update_post_meta( $id, 'tawhed_file_size', (int) $piece[1] );
						if ( function_exists( 'tawhed_front_invalidate' ) ) {
							tawhed_front_invalidate();
						}
					}
					return tawhed_pdf_send( $piece, true );
				},
			)
		);
	}
);

/**
 * The visitors' reader asks for the same pieces of the same issue again and again (every reader of the issue). Each
 * piece is now fetched from the other host once and kept on disk for a week (uploads/tawhed-cache/pdf, closed to the
 * web), so later readers cost the server a file read instead of a slow outside request that holds a PHP worker.
 */
function tawhed_pdf_piece_cached( $url, $start, $end ) {
	// The reader asks for pieces on a 256 KB grid, one to four at a time. Any other range is moved onto that grid. Each
	// grid cell is kept on its own (never a range of cells), so a file has exactly one kept copy of each of its parts: no
	// choice of ranges can fill the store or keep the same bytes twice, and a reader is never served without the store.
	$grid  = 262144;
	$start = max( 0, (int) $start );
	$start = $start - ( $start % $grid );
	$n     = min( 4, max( 1, (int) ceil( ( max( (int) $end, $start ) - $start + 1 ) / $grid ) ) );
	$up    = wp_upload_dir();
	$dir   = trailingslashit( $up['basedir'] ) . 'tawhed-cache/pdf';
	$base  = $dir . '/' . md5( $url );
	$len   = "{$base}.len";
	$bad   = "{$base}.bad";
	// phpcs:disable WordPress.WP.AlternativeFunctions
	$total = is_readable( $len ) ? (int) file_get_contents( $len ) : 0;
	// Past the end of the file, or a host found unable to send pieces within the day: refused without asking it again.
	if ( $total > 0 && $start >= $total ) {
		return new WP_Error( 'tawhed_pdf_range', 'خارج الملف', array( 'status' => 416 ) );
	}
	// No piece past 300 MB (security review, 12 Dec 2026): the file's length is the host's own word, so a host that claimed a
	// huge file could have the site keep piece after piece of it, a megabyte per visit, until the disk was full. A book or
	// an issue is far smaller; a file this large is read by downloading it.
	if ( $start >= 314572800 ) {
		return new WP_Error( 'tawhed_pdf_range', 'الملف أكبر من أن يُقرأ في الموقع؛ حمّله لقراءته', array( 'status' => 416 ) );
	}
	if ( $start > 0 && is_file( $bad ) && filemtime( $bad ) > time() - DAY_IN_SECONDS ) {
		return new WP_Error( 'tawhed_pdf_norange', 'الخادم لا يرسل الملف أجزاءً', array( 'status' => 502 ) );
	}
	if ( $total > 0 ) {
		$n = min( $n, (int) ceil( ( $total - $start ) / $grid ) ); // no cells past the end of the file
	}
	$cells = array();
	$miss  = array();
	for ( $i = 0; $i < $n; $i++ ) {
		$f = $base . '-' . ( $start + $i * $grid ) . '.bin';
		if ( $total > 0 && is_readable( $f ) && filemtime( $f ) > time() - WEEK_IN_SECONDS && '' !== ( $b = (string) file_get_contents( $f ) ) ) {
			$cells[ $i ] = $b;
		} else {
			$miss[] = $i;
		}
	}
	if ( $miss ) {
		// One request for the cells not kept yet (from the first missing to the last: at most four, 1 MB).
		$a     = min( $miss );
		$z     = max( $miss );
		$piece = tawhed_pdf_piece( $url, $start + $a * $grid, $start + ( $z + 1 ) * $grid - 1 );
		if ( is_wp_error( $piece ) ) {
			if ( $start + $a * $grid > 0 && 'tawhed_pdf_norange' === $piece->get_error_code() && wp_mkdir_p( $dir ) ) {
				touch( $bad );
			}
			if ( 0 === $a ) {
				return $piece;
			}
			// The cells before it are kept: they are sent, and the reader asks again for the rest.
		} else {
			$total = (int) $piece[1];
			$keep  = $total > 0 && wp_mkdir_p( $dir );
			if ( $keep && ! file_exists( $dir . '/.htaccess' ) ) {
				file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
				file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" );
			}
			for ( $i = $a; $i <= $z; $i++ ) {
				$b = substr( (string) $piece[0], ( $i - $a ) * $grid, $grid );
				if ( '' === $b ) {
					break;
				}
				$cells[ $i ] = $b;
				$at          = $start + $i * $grid;
				// Only a whole cell, or the file's last one, is kept (a short answer is sent, never kept as a cell).
				if ( $keep && ( strlen( $b ) === $grid || $at + strlen( $b ) >= $total ) ) {
					$f   = "{$base}-{$at}.bin";
					$tmp = $f . '.' . wp_generate_password( 6, false ) . '.tmp';
					if ( false !== file_put_contents( $tmp, $b ) && @rename( $tmp, $f ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
						file_put_contents( $len, (string) $total );
					} elseif ( file_exists( $tmp ) ) {
						wp_delete_file( $tmp );
					}
				}
			}
		}
	}
	// The cells in order from the first, up to the first one missing.
	$body = '';
	for ( $i = 0; $i < $n && isset( $cells[ $i ] ); $i++ ) {
		$body .= $cells[ $i ];
	}
	// Now and then, pieces older than a week go (one request in a hundred looks).
	if ( 1 === wp_rand( 1, 100 ) ) {
		foreach ( array_merge( (array) glob( $dir . '/*.bin' ), (array) glob( $dir . '/*.len' ), (array) glob( $dir . '/*.bad' ), (array) glob( $dir . '/*.tmp' ) ) as $old ) {
			if ( $old && filemtime( $old ) < time() - WEEK_IN_SECONDS ) {
				wp_delete_file( $old );
			}
		}
	}
	// phpcs:enable
	if ( '' === $body ) {
		return new WP_Error( 'tawhed_pdf_fetch', 'تعذّر الوصول إلى الملف', array( 'status' => 502 ) );
	}
	return array( $body, $total );
}

/** The Arabic names of an upload just put in its place: each Latin sub-folder, then the file. */
function tawhed_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat ) {
	if ( ! function_exists( 'tawhed_names_remember' ) ) {
		return;
	}
	if ( $sub_lat ) {
		$subs = explode( '/', $sub );
		$path = trim( substr( $folder, 0, strlen( $folder ) - strlen( implode( '/', $sub_lat ) ) ), '/' );
		foreach ( $sub_lat as $i => $s ) {
			$path = trim( $path . '/' . $s, '/' );
			if ( $s !== $subs[ $i ] ) {
				tawhed_names_remember( $root, $path, $subs[ $i ] );
			}
		}
	}
	if ( basename( (string) $rel ) !== (string) $orig_name ) {
		tawhed_names_remember( $root, $rel, $orig_name );
	}
}
