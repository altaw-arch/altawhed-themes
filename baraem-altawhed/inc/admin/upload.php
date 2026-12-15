<?php
/**
 * Files from the dashboard, without FTP: a file of any size is sent in pieces (one request each, so the host's upload limit
 * never stops it; a broken connection resumes at the last piece) and saved in an orderly folder, as with FTP:
 *  - the site's own «media» folder when it exists (where the current site keeps its audio and books), else
 *    uploads/media/; inside it the folder asked for (e.g. audio/سيد-عبد-العال/فاتحة-الكتاب), made when missing;
 *  - each file is also added to the media library, so it can be picked in the editors.
 *
 * POST baraem/v1/upload  headers: X-Baraem-Upload (id), X-Baraem-Index, X-Baraem-Total, X-Baraem-Piece (piece size),
 *                         X-Baraem-Name, X-Baraem-Size, X-Baraem-Folder; body: the piece's raw bytes.
 *                         → { received, done, url?, id?, path? }
 * GET  baraem/v1/upload?id=…    → { received } (pieces already there, to resume)
 * GET  baraem/v1/upload/folders → { base, folders[] } (existing folders, to choose from)
 * GET  baraem/v1/files?path=…   → { base, path, folders[], files[] } (one folder, as in an FTP program)
 * POST baraem/v1/files/folder   { path, name } → a new folder inside path
 */

defined( 'ABSPATH' ) || exit;

const BARAEM_UPLOAD_TYPES = array(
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
const BARAEM_UPLOAD_MAX = 4 * GB_IN_BYTES; // one file

/** Where files go: [path, url, label]. The site's «media» folder when it exists and can be written, else uploads/media. */
function baraem_upload_base() {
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
function baraem_upload_folder( $raw ) {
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
function baraem_upload_tmp_dir() {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . 'baraem-uploads-tmp';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

function baraem_upload_id( $raw ) {
	return preg_match( '/^[a-z0-9]{16,40}$/', (string) $raw ) ? (string) $raw : '';
}

/** The file types allowed: ours, as far as the site allows them (upload_mimes). */
function baraem_upload_types() {
	$site = get_allowed_mime_types();
	$out  = array();
	foreach ( BARAEM_UPLOAD_TYPES as $ext => $mime ) {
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
			'baraem/v1',
			'/upload',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					'callback'            => function ( WP_REST_Request $req ) {
						$id = baraem_upload_id( $req['id'] );
						if ( ! $id ) {
							return new WP_Error( 'baraem_upload', 'معرّف غير صالح', array( 'status' => 400 ) );
						}
						$meta = get_transient( 'baraem_up_' . $id . '_' . get_current_user_id() ); // this user's own pieces (they are kept per user)
						return rest_ensure_response( array( 'received' => is_array( $meta ) ? (int) $meta['received'] : 0 ) );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'callback'            => 'baraem_upload_piece',
				),
			)
		);
		register_rest_route(
			'baraem/v1',
			'/upload/folders',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function () {
					list( $base, , $label ) = baraem_upload_base();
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

function baraem_upload_piece( WP_REST_Request $req ) {
	$types  = baraem_upload_types();
	$id     = baraem_upload_id( $req->get_header( 'x_baraem_upload' ) );
	$index  = (int) $req->get_header( 'x_baraem_index' );
	$total  = (int) $req->get_header( 'x_baraem_total' );
	$piece  = (int) $req->get_header( 'x_baraem_piece' );
	$size   = (int) $req->get_header( 'x_baraem_size' );
	$root    = preg_replace( '/[^a-z0-9]/', '', (string) $req->get_header( 'x_baraem_root' ) ); // "" = the site's media; else an account (file-accounts.php)
	$replace = '1' === (string) $req->get_header( 'x_baraem_replace' );
	$name    = '' === $root ? sanitize_file_name( rawurldecode( (string) $req->get_header( 'x_baraem_name' ) ) ) : baraem_safe_name( rawurldecode( (string) $req->get_header( 'x_baraem_name' ) ) );
	$folder  = baraem_safe_rel( rawurldecode( (string) $req->get_header( 'x_baraem_folder' ) ) );
	// Latin names (owner, 14 Dec 2026): the file, and the sub-folders of a folder uploaded whole (X-Baraem-Sub); their
	// Arabic names are kept (safe-names.php), so items made from them get Arabic titles. The folder you are in stays as it is.
	$orig_name = baraem_safe_name( rawurldecode( (string) $req->get_header( 'x_baraem_name' ) ) ) ?: $name; // as it came (spaces and all)
	$name      = baraem_latin_name( $name );
	$sub       = baraem_safe_rel( rawurldecode( (string) $req->get_header( 'x_baraem_sub' ) ) );
	$sub_lat   = '' !== $sub ? array_map( 'baraem_latin_name', explode( '/', $sub ) ) : array();
	if ( $sub_lat ) {
		$folder = trim( $folder . '/' . implode( '/', $sub_lat ), '/' );
	}
	$ext     = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	$type_ok = '' === $root ? isset( $types[ $ext ] ) : baraem_account_ext_ok( $name );
	if ( ! baraem_files_can( $root, $replace ? 'change' : 'read' ) ) {
		return new WP_Error( 'baraem_upload', $replace ? 'استبدال الملفات للمحررين والمدير فقط' : 'ليس لك الوصول إلى هذا الحساب', array( 'status' => 403 ) );
	}
	if ( baraem_rel_hidden( $folder ) || '.' === ( $name[0] ?? '' ) ) {
		return new WP_Error( 'baraem_upload', 'لا يُرفع إلى مجلد مخفي ولا ملف مخفي', array( 'status' => 403 ) );
	}
	if ( ! $id || $total < 1 || $index < 0 || $index >= $total || $piece < MB_IN_BYTES || $piece > 8 * MB_IN_BYTES || $size < 1 || $size > BARAEM_UPLOAD_MAX
		|| (int) ceil( $size / $piece ) !== $total || ! $type_ok ) {
		return new WP_Error( 'baraem_upload', 'نوع الملف غير مسموح به أو بيانات الرفع غير صالحة. المسموح: ' . implode( '، ', '' === $root ? array_keys( $types ) : BARAEM_ACCOUNT_EXTS ), array( 'status' => 400 ) );
	}
	// This upload already finished (the last piece sent again after its answer was lost): the same answer, not a second copy.
	$done_key = 'baraem_up_done_' . $id;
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
			return new WP_Error( 'baraem_upload', 'المساحة المخصصة للموقع لا تتسع لهذا الملف', array( 'status' => 400 ) );
		}
		$free = function_exists( 'disk_free_space' ) ? @disk_free_space( baraem_upload_tmp_dir() ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false !== $free && $free < 2 * $size ) {
			return new WP_Error( 'baraem_upload', 'المساحة الحرة على الخادم لا تكفي لهذا الملف', array( 'status' => 400 ) );
		}
	}
	// The pieces are kept per user: another user with the same name, size and folder never continues them.
	$key  = 'baraem_up_' . $id . '_' . get_current_user_id();
	$part = baraem_upload_tmp_dir() . '/' . $id . '-u' . get_current_user_id() . '.part';
	$meta = get_transient( $key );
	if ( ! is_array( $meta ) ) {
		// A new upload (or one whose record expired): the pieces already written still count, from the file's size.
		$have = file_exists( $part ) ? (int) floor( filesize( $part ) / $piece ) : 0;
		$meta = array( 'received' => min( $have, $total - 1 ), 'name' => $name, 'total' => $total, 'size' => $size, 'piece' => $piece, 'user' => get_current_user_id() );
	}
	if ( (int) $meta['user'] !== get_current_user_id() || $meta['name'] !== $name || (int) $meta['total'] !== $total || (int) $meta['piece'] !== $piece ) {
		return new WP_Error( 'baraem_upload', 'رفع آخر بالمعرّف نفسه', array( 'status' => 409 ) );
	}
	if ( $index > (int) $meta['received'] ) {
		return new WP_Error( 'baraem_upload', 'جزء خارج الترتيب', array( 'status' => 409, 'received' => (int) $meta['received'] ) );
	}
	$body = $req->get_body();
	$want = $index === $total - 1 ? $size - $index * $piece : $piece;
	if ( strlen( $body ) !== $want ) {
		return new WP_Error( 'baraem_upload', 'حجم الجزء غير صحيح؛ أعد المحاولة', array( 'status' => 400 ) );
	}
	// Each piece is written at its own place in the file, so a piece sent twice (a retry) can never be added twice.
	$fh = fopen( $part, 'c+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$ok = $fh && 0 === fseek( $fh, $index * $piece ) && false !== fwrite( $fh, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $fh ) {
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! $ok ) {
		return new WP_Error( 'baraem_upload', 'تعذّر حفظ الجزء على الخادم (المساحة؟)', array( 'status' => 500 ) );
	}
	$meta['received'] = max( (int) $meta['received'], $index + 1 );
	set_transient( $key, $meta, 2 * DAY_IN_SECONDS );
	if ( $meta['received'] < $total ) {
		return rest_ensure_response( array( 'received' => $meta['received'], 'done' => false ) );
	}

	// The last piece: the whole file goes into its folder and the media library.
	clearstatcache( true, $part );
	if ( filesize( $part ) !== $size ) {
		return new WP_Error( 'baraem_upload', 'لم تصل كل أجزاء الملف بعد', array( 'status' => 409, 'received' => (int) floor( filesize( $part ) / $piece ) ) );
	}
	delete_transient( $key );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( '' !== $root ) {
		// An account's folder: the content must match the type; the file goes there (no media library entry).
		$mimes  = array_filter( get_allowed_mime_types(), fn( $m, $exts ) => (bool) array_intersect( explode( '|', $exts ), BARAEM_ACCOUNT_EXTS ), ARRAY_FILTER_USE_BOTH );
		$mimes += array( 'rar' => 'application/x-rar-compressed', '7z' => 'application/x-7z-compressed' );
		$chk    = wp_check_filetype_and_ext( $part, $name, $mimes );
		if ( empty( $chk['ext'] ) ) {
			wp_delete_file( $part );
			return new WP_Error( 'baraem_upload', 'محتوى الملف لا يطابق نوعه', array( 'status' => 400 ) );
		}
		$fs = Baraem_Files_FS::open( $root, (string) $req->get_header( 'x_baraem_ftp_pass' ) );
		if ( is_wp_error( $fs ) ) {
			set_transient( $key, $meta, 2 * DAY_IN_SECONDS ); // the file waits here: sending the last piece again finishes it
			return $fs;
		}
		$rel = $fs->put( $part, ( '' !== $folder ? $folder . '/' : '' ) . $name, $replace );
		if ( $rel ) {
			baraem_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat );
		}
		if ( ! $rel ) {
			set_transient( $key, $meta, 2 * DAY_IN_SECONDS );
			return new WP_Error( 'baraem_upload', 'تعذّر وضع الملف في مجلده', array( 'status' => 500 ) );
		}
		return $finish( array( 'received' => $total, 'done' => true, 'url' => $fs->url( $rel ), 'id' => 0, 'path' => $rel ) );
	}
	$check = wp_check_filetype_and_ext( $part, $name, $types );
	if ( empty( $check['ext'] ) ) {
		wp_delete_file( $part );
		return new WP_Error( 'baraem_upload', 'محتوى الملف لا يطابق نوعه', array( 'status' => 400 ) );
	}
	list( $base, $base_url ) = baraem_upload_base();
	$dir = $base . ( $folder ? '/' . $folder : '' );
	if ( ! wp_mkdir_p( $dir ) ) {
		return new WP_Error( 'baraem_upload', 'تعذّر إنشاء المجلد ' . $folder, array( 'status' => 500 ) );
	}
	// An existing file is never replaced, unless «استبدال» was chosen for it (its address and library entry stay).
	$file = $replace && is_file( $dir . '/' . $name ) ? $name : wp_unique_filename( $dir, $name );
	$path = $dir . '/' . $file;
	// Replacing: the old file steps aside (.bak) and is deleted only once the new one is in; if the move fails it comes back.
	$bak = $replace && is_file( $path ) ? $path . '.bak' : '';
	if ( $bak && ! @rename( $path, $bak ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return new WP_Error( 'baraem_upload', 'تعذّر نقل الملف إلى مجلده', array( 'status' => 500 ) );
	}
	if ( ! @rename( $part, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $bak ) {
			@rename( $bak, $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return new WP_Error( 'baraem_upload', 'تعذّر نقل الملف إلى مجلده', array( 'status' => 500 ) );
	}
	if ( $bak ) {
		wp_delete_file( $bak );
	}
	@chmod( $path, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$rel = ( $folder ? $folder . '/' : '' ) . $file;
	baraem_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat );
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
function baraem_files_dir( $rel ) {
	list( $base ) = baraem_upload_base();
	$rel  = baraem_upload_folder( $rel );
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
			'baraem/v1',
			'/files',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$fs = baraem_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$rel = baraem_safe_rel( (string) $req['path'] );
					$l   = $fs->listing( $rel );
					if ( is_wp_error( $l ) ) {
						return $l;
					}
					// Each Latin name with its Arabic one, when it was given here (safe-names.php).
					if ( function_exists( 'baraem_names_original' ) ) {
						foreach ( array( 0, 1 ) as $k ) {
							foreach ( $l[ $k ] as &$x ) {
								$o = baraem_names_original( (string) $req['root'], ( '' !== $rel ? $rel . '/' : '' ) . $x['name'] );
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
			'baraem/v1',
			'/files/fix-names',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					if ( ! baraem_files_can( (string) $req['root'], 'change' ) ) {
						return new WP_Error( 'baraem_files', 'تصحيح الأسماء للمحررين والمدير فقط', array( 'status' => 403 ) );
					}
					$fs = baraem_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$r = baraem_names_fix_folder( $fs, (string) $req['root'], baraem_safe_rel( (string) $req['path'] ) );
					return is_wp_error( $r ) ? $r : rest_ensure_response( $r );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/files/folder',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$fs = baraem_files_fs( $req );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$path = baraem_safe_rel( (string) $req['path'] );
					$orig = baraem_safe_name( (string) $req['name'] );
					$name = function_exists( 'baraem_latin_name' ) ? baraem_latin_name( $orig ) : $orig; // a Latin name; the Arabic one is kept
					if ( '' === $name || ! $fs->is_dir( $path ) ) {
						return new WP_Error( 'baraem_files', 'اسم مجلد غير صالح', array( 'status' => 400 ) );
					}
					$new = ( '' !== $path ? $path . '/' : '' ) . $name;
					if ( $fs->exists( $new ) ) {
						return new WP_Error( 'baraem_files', 'يوجد مجلد بهذا الاسم', array( 'status' => 409 ) );
					}
					if ( ! $fs->mkdir( $new ) ) {
						return new WP_Error( 'baraem_files', 'تعذّر إنشاء المجلد', array( 'status' => 500 ) );
					}
					if ( $name !== $orig && function_exists( 'baraem_names_remember' ) ) {
						baraem_names_remember( (string) $req['root'], $new, $orig );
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
		if ( get_transient( 'baraem_up_sweep' ) ) {
			return;
		}
		set_transient( 'baraem_up_sweep', 1, 12 * HOUR_IN_SECONDS );
		foreach ( (array) glob( baraem_upload_tmp_dir() . '/*.part' ) as $f ) {
			if ( $f && filemtime( $f ) < time() - 2 * DAY_IN_SECONDS ) {
				wp_delete_file( $f );
			}
		}
	}
);

/**
 * A piece of a PDF file on another host, for PDF.js in the dashboard (BaraemAdmin.openPdf): the magazine's files are on
 * ansarelsonna.com, which does not let the browser read them from this site. Only for signed-in editors, only PDF files,
 * at most 1 MB a request, with a short timeout and the safe request (no local or private addresses).
 * GET baraem/v1/pdf-range?url=&start=&end= → the bytes, and the file's full length in X-Baraem-Total.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/pdf-range',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'upload_files' ),
				'args'                => array(
					'url'   => array( 'required' => true, 'type' => 'string' ),
					'start' => array( 'type' => 'integer', 'default' => 0 ),
					'end'   => array( 'type' => 'integer', 'default' => 262143 ),
				),
				'callback'            => 'baraem_pdf_range',
			)
		);
	}
);

/** Fetch bytes start..end of a PDF on another host: [ body, total ] or WP_Error. At most 1 MB a request. */
function baraem_pdf_piece( $url, $start, $end ) {
	$start = max( 0, (int) $start );
	$end   = min( max( (int) $end, $start ), $start + MB_IN_BYTES - 1 );
	// A later piece only of a file already seen to be a PDF: else any file could be fetched through the site.
	$seen = 'baraem_pdf_ok_' . md5( (string) $url );
	if ( $start > 0 && ! get_transient( $seen ) ) {
		$head = baraem_pdf_piece( $url, 0, 1023 );
		if ( is_wp_error( $head ) ) {
			return $head;
		}
	}
	$res   = apply_filters( 'baraem_pdf_fetch', null, $url, $start, $end ); // for tests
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
		return new WP_Error( 'baraem_pdf_fetch', 'تعذّر الوصول إلى الملف: ' . $res->get_error_message(), array( 'status' => 502 ) );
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
		return new WP_Error( 'baraem_pdf_range', 'خارج الملف', array( 'status' => 416 ) );
	} elseif ( 200 === $code ) {
		// The whole file for a later piece: this host really cannot send pieces (the only reply that closes the book for a day).
		return new WP_Error( 'baraem_pdf_norange', 'الخادم لا يرسل الملف أجزاءً', array( 'status' => 502 ) );
	} else {
		// Any other reply (404, 429, 5xx…) is passing trouble, or a visitor's odd request: refused this time only (security
		// review, 12 Dec 2026: these used to close the book for everyone for a day).
		return new WP_Error( 'baraem_pdf_fetch', 'تعذّر الوصول إلى الملف (' . $code . ')', array( 'status' => 502 ) );
	}
	if ( 0 === $start ) {
		if ( 0 !== strpos( $body, '%PDF' ) ) {
			return new WP_Error( 'baraem_pdf_type', 'الملف ليس PDF', array( 'status' => 415 ) );
		}
		set_transient( 'baraem_pdf_ok_' . md5( (string) $url ), 1, WEEK_IN_SECONDS );
	}
	return array( $body, $total );
}

/** Send a piece as raw bytes, with the file's full length in X-Baraem-Total. */
function baraem_pdf_send( $piece, $cache = false ) {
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
	header( 'X-Baraem-Total: ' . $total );
	header( 'Content-Length: ' . strlen( $body ) );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- raw bytes of the PDF piece
	exit;
}

function baraem_pdf_range( WP_REST_Request $req ) {
	$url = esc_url_raw( (string) $req['url'] );
	if ( ! preg_match( '#^https?://#i', $url ) || ! preg_match( '#\.pdf$#i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
		return new WP_Error( 'baraem_pdf_url', 'رابط ملف PDF غير صالح', array( 'status' => 400 ) );
	}
	return baraem_pdf_send( baraem_pdf_piece( $url, $req['start'], $req['end'] ) );
}

/**
 * The site's book / magazine reader, for visitors: the published item's own PDF (never any other address), in pieces,
 * only when the file is on another host that does not let the browser read it (the magazine on ansarelsonna.com).
 * GET baraem/v1/read/<item id>?start=&end=
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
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
					list( $key, $s ) = baraem_section_by_type( get_post_type( $id ) );
					$url = (string) get_post_meta( $id, 'baraem_media_url', true );
					if ( ! $key || 'pdf' !== $s['media'] || 'publish' !== get_post_status( $id ) || post_password_required( $id ) || ! preg_match( '#^https?://#i', $url ) || ! preg_match( '#\.pdf$#i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
						return new WP_Error( 'baraem_read', 'لا ملف لهذه المادة', array( 'status' => 404 ) );
					}
					return baraem_pdf_send( baraem_pdf_piece_cached( $url, $req['start'], $req['end'] ), true );
				},
			)
		);
	}
);

/**
 * The visitors' reader asks for the same pieces of the same issue again and again (every reader of the issue). Each
 * piece is now fetched from the other host once and kept on disk for a week (uploads/baraem-cache/pdf, closed to the
 * web), so later readers cost the server a file read instead of a slow outside request that holds a PHP worker.
 */
function baraem_pdf_piece_cached( $url, $start, $end ) {
	// The reader asks for pieces on a 256 KB grid, one to four at a time. Any other range is moved onto that grid, so a
	// file has a few dozen possible pieces at most: nobody can make the server fetch and keep endless different ranges.
	$grid  = 262144;
	$start = max( 0, (int) $start );
	$start = $start - ( $start % $grid );
	$n     = (int) ceil( ( max( (int) $end, $start ) - $start + 1 ) / $grid );
	$end   = $start + min( 4, max( 1, $n ) ) * $grid - 1;
	$up    = wp_upload_dir();
	$dir   = trailingslashit( $up['basedir'] ) . 'baraem-cache/pdf';
	$base  = $dir . '/' . md5( $url );
	$file  = "{$base}-{$start}-{$end}.bin";
	$len   = "{$base}.len";
	$bad   = "{$base}.bad";
	// phpcs:disable WordPress.WP.AlternativeFunctions
	// Past the end of the file, or a host found unable to send pieces within the day: refused without asking it again.
	if ( is_readable( $len ) && $start >= (int) file_get_contents( $len ) && (int) file_get_contents( $len ) > 0 ) {
		return new WP_Error( 'baraem_pdf_range', 'خارج الملف', array( 'status' => 416 ) );
	}
	if ( $start > 0 && is_file( $bad ) && filemtime( $bad ) > time() - DAY_IN_SECONDS ) {
		return new WP_Error( 'baraem_pdf_norange', 'الخادم لا يرسل الملف أجزاءً', array( 'status' => 502 ) );
	}
	if ( is_readable( $file ) && is_readable( $len ) && filemtime( $file ) > time() - WEEK_IN_SECONDS ) {
		$body  = (string) file_get_contents( $file );
		$total = (int) file_get_contents( $len );
		if ( '' !== $body && $total > 0 ) {
			return array( $body, $total );
		}
	}
	$piece = baraem_pdf_piece( $url, $start, $end );
	if ( is_wp_error( $piece ) && $start > 0 && 'baraem_pdf_norange' === $piece->get_error_code() && wp_mkdir_p( $dir ) ) {
		touch( $bad );
	}
	if ( is_wp_error( $piece ) || ! wp_mkdir_p( $dir ) ) {
		return $piece;
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
		file_put_contents( $dir . '/index.php', "<?php\n// Silence.\n" );
	}
	$tmp = $file . '.' . wp_generate_password( 6, false ) . '.tmp';
	if ( false !== file_put_contents( $tmp, $piece[0] ) && @rename( $tmp, $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		file_put_contents( $len, (string) $piece[1] );
	} elseif ( file_exists( $tmp ) ) {
		wp_delete_file( $tmp );
	}
	// Now and then, pieces older than a week go (one request in a hundred looks).
	if ( 1 === wp_rand( 1, 100 ) ) {
		foreach ( array_merge( (array) glob( $dir . '/*.bin' ), (array) glob( $dir . '/*.len' ), (array) glob( $dir . '/*.bad' ) ) as $old ) {
			if ( $old && filemtime( $old ) < time() - WEEK_IN_SECONDS ) {
				wp_delete_file( $old );
			}
		}
	}
	// phpcs:enable
	return $piece;
}

/** The Arabic names of an upload just put in its place: each Latin sub-folder, then the file. */
function baraem_names_remember_upload( $root, $rel, $orig_name, $folder, $sub, $sub_lat ) {
	if ( ! function_exists( 'baraem_names_remember' ) ) {
		return;
	}
	if ( $sub_lat ) {
		$subs = explode( '/', $sub );
		$path = trim( substr( $folder, 0, strlen( $folder ) - strlen( implode( '/', $sub_lat ) ) ), '/' );
		foreach ( $sub_lat as $i => $s ) {
			$path = trim( $path . '/' . $s, '/' );
			if ( $s !== $subs[ $i ] ) {
				baraem_names_remember( $root, $path, $subs[ $i ] );
			}
		}
	}
	if ( basename( (string) $rel ) !== (string) $orig_name ) {
		baraem_names_remember( $root, $rel, $orig_name );
	}
}
