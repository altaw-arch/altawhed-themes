<?php
/**
 * «نسخ القالب»: the last three versions of this theme, kept as zip files, with download and switch.
 *
 * - Before WordPress replaces this theme's folder (upload with «استبدال الحالي» or an update), the current folder
 *   is zipped into uploads/tawhed-theme-versions/<version>-<YmdHis>-<random>.zip; after the install the new one is too.
 *   The random part keeps the files unguessable where .htaccess is ignored (nginx).
 * - Only the newest three are kept (the active one is never removed).
 * - Download and switch go through admin-post.php with a nonce and the update_themes capability; the folder has
 *   a deny-all .htaccess and an index.php, so files are never served directly.
 * - Switching replaces the theme's files only. Content and settings live in the database and are untouched.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_VERSIONS_KEEP = 3;
const TAWHED_VERSIONS_RE   = '/^([0-9A-Za-z._]{1,40})-(\d{14})-[a-z0-9]{16}\.zip$/';

function tawhed_versions_dir() {
	return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'tawhed-theme-versions';
}

/** Creates the storage folder, closed to the web. */
function tawhed_versions_prepare_dir() {
	$dir = tawhed_versions_dir();
	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

/** A file name from the list, or '' if it is not a strictly valid name of an existing archive. */
function tawhed_versions_valid_file( $name ) {
	$name = (string) $name;
	if ( basename( $name ) !== $name || ! preg_match( TAWHED_VERSIONS_RE, $name ) ) {
		return '';
	}
	return is_file( tawhed_versions_dir() . '/' . $name ) ? $name : '';
}

/** Every file of the theme folder (relative path => absolute path), without VCS and dependency folders. */
function tawhed_versions_files( $dir ) {
	$out = array();
	$dir = untrailingslashit( wp_normalize_path( $dir ) );
	$it  = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
			fn( $f ) => ! in_array( $f->getFilename(), array( '.git', '.svn', 'node_modules', '.DS_Store' ), true )
		)
	);
	foreach ( $it as $f ) {
		if ( $f->isFile() ) {
			$abs                                    = wp_normalize_path( $f->getPathname() );
			$out[ ltrim( substr( $abs, strlen( $dir ) ), '/' ) ] = $abs;
		}
	}
	ksort( $out, SORT_STRING );
	return $out;
}

/** A fingerprint of the folder's contents, to tell which archive is the active one. */
function tawhed_versions_signature( $dir = TAWHED_DIR ) {
	$h = hash_init( 'md5' );
	foreach ( tawhed_versions_files( $dir ) as $rel => $abs ) {
		hash_update( $h, $rel . "\0" . md5_file( $abs ) . "\n" );
	}
	return hash_final( $h );
}

function tawhed_versions_theme_version( $dir = TAWHED_DIR ) {
	$data = get_file_data( trailingslashit( $dir ) . 'style.css', array( 'v' => 'Version' ) );
	$v    = preg_replace( '/[^0-9A-Za-z._]/', '', (string) $data['v'] );
	return '' !== $v ? substr( $v, 0, 40 ) : '0';
}

/** Saved details of each archive: file => {version, uploaded (unix time), sig}. */
function tawhed_versions_meta() {
	$m = get_option( 'tawhed_theme_versions', array() );
	return is_array( $m ) ? $m : array();
}

/**
 * Zips the theme folder as it is now. Skips it if an archive with the same contents exists.
 *
 * @return string|WP_Error the archive's file name
 */
function tawhed_versions_snapshot( $uploaded = 0 ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'tawhed_nozip', 'الخادم لا يدعم إنشاء الملفات المضغوطة (ZipArchive).' );
	}
	$dir = tawhed_versions_prepare_dir();
	if ( ! $dir ) {
		return new WP_Error( 'tawhed_dir', 'تعذّر إنشاء مجلد حفظ النسخ.' );
	}
	$sig  = tawhed_versions_signature();
	$meta = tawhed_versions_meta();
	foreach ( tawhed_versions_list() as $v ) {
		if ( $v['sig'] === $sig ) {
			tawhed_versions_trim(); // also here: an upload saved by the screen is counted from now on
			return $v['file'];
		}
	}
	$version = tawhed_versions_theme_version();
	$file    = $version . '-' . gmdate( 'YmdHis' ) . '-' . strtolower( wp_generate_password( 16, false ) ) . '.zip';
	$path    = $dir . '/' . $file;
	$folder  = basename( TAWHED_DIR );
	$zip     = new ZipArchive();
	if ( true !== $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		return new WP_Error( 'tawhed_zip', 'تعذّر إنشاء الملف المضغوط.' );
	}
	foreach ( tawhed_versions_files( TAWHED_DIR ) as $rel => $abs ) {
		$zip->addFile( $abs, $folder . '/' . $rel ); // forward slashes, so it installs on any server
	}
	if ( ! $zip->close() ) {
		return new WP_Error( 'tawhed_zip', 'تعذّر حفظ الملف المضغوط.' );
	}
	$installed      = get_option( 'tawhed_theme_installed', array() );
	$meta[ $file ]  = array(
		'version'  => $version,
		'uploaded' => $uploaded ?: ( ( $installed['version'] ?? '' ) === $version && ! empty( $installed['time'] ) ? (int) $installed['time'] : (int) filemtime( TAWHED_DIR . '/style.css' ) ),
		'sig'      => $sig,
	);
	update_option( 'tawhed_theme_versions', $meta, false );
	tawhed_versions_trim();
	return $file;
}

/** The archives on disk, newest first. */
function tawhed_versions_list() {
	$dir  = tawhed_versions_dir();
	$meta = tawhed_versions_meta();
	$out  = array();
	foreach ( (array) glob( $dir . '/*.zip' ) as $path ) {
		$file = basename( $path );
		if ( ! preg_match( TAWHED_VERSIONS_RE, $file, $m ) ) {
			continue;
		}
		$saved = strtotime( substr( $m[2], 0, 8 ) . 'T' . substr( $m[2], 8 ) . 'Z' );
		$out[] = array(
			'file'     => $file,
			'version'  => $meta[ $file ]['version'] ?? $m[1],
			'saved'    => (int) $saved,
			'uploaded' => (int) ( $meta[ $file ]['uploaded'] ?? $saved ),
			'sig'      => (string) ( $meta[ $file ]['sig'] ?? '' ),
			'size'     => (int) filesize( $path ),
		);
	}
	usort( $out, fn( $a, $b ) => $b['saved'] <=> $a['saved'] ?: strcmp( $b['file'], $a['file'] ) );
	return $out;
}

/** Keeps three: the archive of the active files (never removed), then the newest others. */
function tawhed_versions_trim() {
	$list = tawhed_versions_list();
	$sig  = tawhed_versions_signature();
	$meta = tawhed_versions_meta();
	$keep = array();
	foreach ( $list as $v ) {
		if ( $v['sig'] === $sig ) {
			$keep[ $v['file'] ] = true; // the active one counts as one of the three
			break;
		}
	}
	foreach ( $list as $v ) {
		if ( count( $keep ) >= TAWHED_VERSIONS_KEEP ) {
			break;
		}
		$keep[ $v['file'] ] = true;
	}
	foreach ( $list as $v ) {
		if ( empty( $keep[ $v['file'] ] ) ) {
			wp_delete_file( tawhed_versions_dir() . '/' . $v['file'] );
			unset( $meta[ $v['file'] ] );
		}
	}
	update_option( 'tawhed_theme_versions', array_intersect_key( $meta, array_flip( wp_list_pluck( tawhed_versions_list(), 'file' ) ) ), false );
}

/* ------------------------------------------------------------------ automatic archives around an upload */

/** Is this upgrader about to write into this theme's folder? */
function tawhed_versions_targets_me( $source, $upgrader ) {
	return $upgrader instanceof Theme_Upgrader && basename( untrailingslashit( wp_normalize_path( (string) $source ) ) ) === basename( TAWHED_DIR );
}

// Before the replacement: archive the current files (an upload never fails because of this).
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source, $upgrader ) {
		if ( ! is_wp_error( $source ) && tawhed_versions_targets_me( $source, $upgrader ) && is_dir( TAWHED_DIR ) ) {
			try {
				tawhed_versions_snapshot();
			} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
			}
		}
		return $source;
	},
	10,
	3
);

// After the install: record when it was uploaded and archive it, so it can be switched back to later.
add_action(
	'upgrader_process_complete',
	function ( $upgrader, $extra ) {
		if ( ! $upgrader instanceof Theme_Upgrader || 'theme' !== ( $extra['type'] ?? '' ) ) {
			return;
		}
		$dest = is_array( $upgrader->result ) ? ( $upgrader->result['destination_name'] ?? '' ) : '';
		if ( basename( TAWHED_DIR ) !== $dest ) {
			return;
		}
		clearstatcache();
		update_option( 'tawhed_theme_installed', array( 'version' => tawhed_versions_theme_version(), 'time' => time() ), false );
		try {
			tawhed_versions_snapshot( time() );
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
		}
	},
	10,
	2
);

/* ------------------------------------------------------------------ screen data */

function tawhed_manage_data_versions() {
	$error = '';
	if ( ! tawhed_versions_list() ) {
		$r = tawhed_versions_snapshot(); // first visit: keep the current version
		if ( is_wp_error( $r ) ) {
			$error = $r->get_error_message();
		}
	}
	// The newest three only, also for archives piled up by versions before 0.2.5 / 0.6.40 (an upload from this screen
	// was kept without trimming the older ones).
	tawhed_versions_trim();
	$sig  = tawhed_versions_signature();
	$list = array_map(
		function ( $v ) use ( $sig ) {
			$v['active']   = $v['sig'] === $sig;
			// A plain address (the screen escapes it once): wp_nonce_url() gives one already escaped for HTML, whose «&amp;»
			// escaped again lost the file and the nonce («غير مسموح»).
			$v['download'] = add_query_arg(
				array(
					'action'   => 'tawhed_theme_download',
					'file'     => rawurlencode( $v['file'] ),
					'_wpnonce' => wp_create_nonce( 'tawhed_theme_download_' . $v['file'] ),
				),
				admin_url( 'admin-post.php' )
			);
			$v['nonce']    = wp_create_nonce( 'tawhed_theme_switch_' . $v['file'] );
			unset( $v['sig'] );
			return $v;
		},
		tawhed_versions_list()
	);
	// phpcs:disable WordPress.Security.NonceVerification
	return array(
		'versions'     => $list,
		'current'      => tawhed_versions_theme_version(),
		'archived'     => (bool) array_filter( $list, fn( $v ) => $v['active'] ),
		'keep'         => TAWHED_VERSIONS_KEEP,
		// «ما الجديد» (changelog.php): what each version brought, newest first.
		// Only the version in use and the saved ones: a version deleted from the list leaves «ما الجديد» too (owner's request, 11 Dec 2026).
		'news'         => ( function () use ( $list ) {
			$log  = is_readable( TAWHED_DIR . '/changelog.php' ) ? (array) include TAWHED_DIR . '/changelog.php' : array();
			$have = array_merge( array( (string) tawhed_versions_theme_version() ), array_map( fn( $v ) => (string) $v['version'], $list ) );
			$log  = array_filter( $log, fn( $v ) => in_array( (string) $v, $have, true ), ARRAY_FILTER_USE_KEY );
			return array_map( fn( $v, $e ) => array( 'version' => (string) $v, 'date' => (string) ( $e[0] ?? '' ), 'lines' => array_values( (array) ( $e[1] ?? array() ) ) ), array_keys( $log ), array_values( $log ) );
		} )(),
		'post'         => admin_url( 'admin-post.php' ),
		'saveNonce'    => wp_create_nonce( 'tawhed_theme_save' ),
		'uploadUrl'    => admin_url( 'theme-install.php?upload' ),
		// «رفع نسخة جديدة» sends the chosen file straight to WordPress's theme upload, replacing this theme
		// (the current files are archived first, above), without going through the themes screens.
		'uploadPost'   => current_user_can( 'upload_themes' ) ? admin_url( 'update.php?action=upload-theme&overwrite=update-theme' ) : '',
		'uploadNonce'  => wp_create_nonce( 'theme-upload' ),
		'error'        => $error,
		'recover'      => tawhed_recover_url(),
		'done'         => sanitize_key( $_GET['tawhed_done'] ?? '' ),
		'failed'       => sanitize_text_field( wp_unslash( $_GET['tawhed_failed'] ?? '' ) ),
		'gmtOffset'    => (float) get_option( 'gmt_offset' ) * 3600,
	);
	// phpcs:enable
}

/* ------------------------------------------------------------------ download, save now, switch */

function tawhed_versions_back( $args ) {
	wp_safe_redirect( tawhed_manage_url( 'versions', $args ) );
	exit;
}

add_action(
	'admin_post_tawhed_theme_download',
	function () {
		$file = tawhed_versions_valid_file( wp_unslash( $_GET['file'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! current_user_can( 'update_themes' ) || ! $file || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'tawhed_theme_download_' . $file ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_die( 'غير مسموح.', '', array( 'response' => 403 ) );
		}
		$path = tawhed_versions_dir() . '/' . $file;
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . basename( TAWHED_DIR ) . '-' . $file . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

add_action(
	'admin_post_tawhed_theme_save',
	function () {
		if ( ! current_user_can( 'update_themes' ) || ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'tawhed_theme_save' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_die( 'غير مسموح.', '', array( 'response' => 403 ) );
		}
		$r = tawhed_versions_snapshot();
		tawhed_versions_back( is_wp_error( $r ) ? array( 'tawhed_failed' => rawurlencode( $r->get_error_message() ) ) : array( 'tawhed_done' => 'saved' ) );
	}
);

add_action(
	'admin_post_tawhed_theme_switch',
	function () {
		$file = tawhed_versions_valid_file( wp_unslash( $_POST['file'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! current_user_can( 'update_themes' ) || ! $file || ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'tawhed_theme_switch_' . $file ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_die( 'غير مسموح.', '', array( 'response' => 403 ) );
		}
		$dry = ! empty( $_POST['dry'] ); // checks the archive fully without touching the theme folder
		$r   = tawhed_versions_switch( $file, $dry );
		if ( is_wp_error( $r ) ) {
			tawhed_versions_back( array( 'tawhed_failed' => rawurlencode( $r->get_error_message() ) ) );
		}
		tawhed_versions_back( array( 'tawhed_done' => $dry ? 'checked' : 'switched' ) );
	}
);

/* ------------------------------------------------------------------ files and a temporary folder of our own */

/**
 * wp-content/tawhed-tmp: the theme's own temporary folder, closed to the web. Some hosts have a missing or broken PHP
 * temporary folder («مجلد الملفات المؤقتة خاطئ»), which stopped WordPress's theme upload and this screen's switch. Made
 * as soon as the theme runs in the dashboard, so it is there after the first install.
 *
 * @return string the folder, or '' if it cannot be made
 */
function tawhed_own_tmp_dir() {
	$dir = wp_normalize_path( WP_CONTENT_DIR ) . '/tawhed-tmp';
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return '';
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		@file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
	return wp_is_writable( $dir ) ? $dir : '';
}
add_action( 'admin_init', 'tawhed_own_tmp_dir' );
add_action( 'after_switch_theme', 'tawhed_own_tmp_dir' );

// Leftovers in wp-content/tawhed-tmp older than a day (an upload given up, a switch cut short) are removed, checked at
// most twice a day. Only upload-*.part files and switch-* folders, and nothing outside that folder.
add_action(
	'admin_init',
	function () {
		if ( get_transient( 'tawhed_tmp_sweep' ) ) {
			return;
		}
		set_transient( 'tawhed_tmp_sweep', 1, 12 * HOUR_IN_SECONDS );
		$dir = wp_normalize_path( WP_CONTENT_DIR ) . '/tawhed-tmp';
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$old = time() - DAY_IN_SECONDS;
		foreach ( (array) glob( $dir . '/upload-*.part' ) as $f ) {
			if ( $f && is_file( $f ) && filemtime( $f ) < $old ) {
				wp_delete_file( $f );
			}
		}
		foreach ( (array) glob( $dir . '/switch-*', GLOB_ONLYDIR ) as $d ) {
			if ( ! $d || is_link( $d ) || filemtime( $d ) >= $old || dirname( wp_normalize_path( $d ) ) !== $dir ) {
				continue;
			}
			try {
				// Links are removed as links, never followed.
				$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
				foreach ( $it as $f ) {
					if ( $f->isDir() && ! $f->isLink() ) {
						@rmdir( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
					} else {
						@unlink( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
					}
				}
				@rmdir( $d ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement -- an unreadable folder: tried again next time
			}
		}
	}
);

/**
 * WordPress's file access for replacing the theme's files. When WordPress will not write directly (the files belong to
 * another user, so it wants FTP details) but PHP can write in the themes folder anyway, the files are written
 * directly. Otherwise the error names the real cause, instead of «تعذّر الوصول إلى ملفات الموقع».
 *
 * @return true|WP_Error
 */
function tawhed_versions_fs() {
	global $wp_filesystem;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	// WordPress connected (directly, or through FTP details saved in wp-config.php): use it.
	if ( WP_Filesystem() && $wp_filesystem ) {
		return true;
	}
	$themes = get_theme_root();
	if ( wp_is_writable( $themes ) && wp_is_writable( TAWHED_DIR ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$wp_filesystem = new WP_Filesystem_Direct( null ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		return true;
	}
	return new WP_Error( 'tawhed_fs', 'لا يملك الموقع صلاحية الكتابة في مجلد القوالب (' . wp_normalize_path( $themes ) . '). الحل في الاستضافة: اجعل مالك المجلد هو مستخدم الموقع نفسه، أو صلاحياته 755، أو أضف في wp-config.php السطر define( \'FS_METHOD\', \'direct\' );' );
}

/**
 * «رفع نسخة جديدة» without WordPress's upload (which needs the server's PHP temporary folder): the zip comes in pieces,
 * like the media uploads, into the theme's own folder, is checked to be this theme, and joins the kept versions;
 * the screen then switches to it as to any other version.
 *
 * POST tawhed/v1/theme-upload  headers: X-Tawhed-Upload (id), X-Tawhed-Index, X-Tawhed-Total, X-Tawhed-Piece, X-Tawhed-Size
 *                               body: the piece → { done, received } then { done, file, version, nonce }
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/theme-upload',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'update_themes' ) && current_user_can( 'upload_themes' ),
				'callback'            => 'tawhed_versions_upload_piece',
			)
		);
	}
);

function tawhed_versions_upload_piece( WP_REST_Request $req ) {
	$id    = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $req->get_header( 'x_tawhed_upload' ) ) );
	$index = (int) $req->get_header( 'x_tawhed_index' );
	$total = (int) $req->get_header( 'x_tawhed_total' );
	$piece = (int) $req->get_header( 'x_tawhed_piece' );
	$size  = (int) $req->get_header( 'x_tawhed_size' );
	if ( strlen( $id ) < 8 || $total < 1 || $index < 0 || $index >= $total || $piece < 256 * KB_IN_BYTES || $piece > 8 * MB_IN_BYTES
		|| $size < 1 || $size > 100 * MB_IN_BYTES || (int) ceil( $size / $piece ) !== $total ) {
		return new WP_Error( 'tawhed_up', 'بيانات الرفع غير صالحة.', array( 'status' => 400 ) );
	}
	$dir = tawhed_own_tmp_dir();
	if ( ! $dir ) {
		return new WP_Error( 'tawhed_up', 'تعذّر إنشاء المجلد المؤقت wp-content/tawhed-tmp: مجلد wp-content غير قابل للكتابة.', array( 'status' => 500 ) );
	}
	$part = $dir . '/upload-' . $id . '.part';
	$body = $req->get_body();
	$want = $index === $total - 1 ? $size - $index * $piece : $piece;
	if ( strlen( $body ) !== $want ) {
		return new WP_Error( 'tawhed_up', 'حجم الجزء غير صحيح؛ أعد المحاولة.', array( 'status' => 400 ) );
	}
	$fh = fopen( $part, 0 === $index ? 'wb' : 'c+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$ok = $fh && 0 === fseek( $fh, $index * $piece ) && false !== fwrite( $fh, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $fh ) {
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! $ok ) {
		return new WP_Error( 'tawhed_up', 'تعذّر حفظ الملف على الخادم (هل المساحة ممتلئة؟).', array( 'status' => 500 ) );
	}
	if ( $index < $total - 1 ) {
		return rest_ensure_response( array( 'done' => false, 'received' => $index + 1 ) );
	}
	clearstatcache( true, $part );
	if ( filesize( $part ) !== $size ) {
		wp_delete_file( $part ); // the upload starts again from the first piece
		return new WP_Error( 'tawhed_up', 'لم يصل الملف كاملًا؛ أعد الرفع.', array( 'status' => 409 ) );
	}
	// It must be a zip holding this theme: one folder with style.css named as this theme, and functions.php.
	$bad = function ( $msg ) use ( $part ) {
		wp_delete_file( $part );
		return new WP_Error( 'tawhed_up', $msg, array( 'status' => 400 ) );
	};
	if ( ! class_exists( 'ZipArchive' ) ) {
		return $bad( 'الخادم لا يدعم الملفات المضغوطة (ZipArchive).' );
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $part ) ) {
		return $bad( 'الملف ليس ملفًا مضغوطًا صالحًا (zip).' );
	}
	$style = '';
	$has_f = false;
	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$n = str_replace( '\\', '/', (string) $zip->getNameIndex( $i ) );
		if ( preg_match( '~^[^/]+/style\.css$~', $n ) ) {
			$style = (string) $zip->getFromIndex( $i );
		}
		$has_f = $has_f || (bool) preg_match( '~^[^/]+/functions\.php$~', $n );
	}
	$zip->close();
	preg_match( '/^[ \t\/*#@]*Theme Name:(.*)$/mi', $style, $nm );
	preg_match( '/^[ \t\/*#@]*Version:(.*)$/mi', $style, $vr );
	$mine = wp_get_theme( basename( TAWHED_DIR ) )->get( 'Name' );
	if ( ! $has_f || trim( $nm[1] ?? '' ) !== $mine ) {
		return $bad( 'الملف المضغوط لا يحتوي على هذا القالب (' . $mine . ').' );
	}
	$version = preg_replace( '/[^0-9A-Za-z._]/', '', trim( $vr[1] ?? '' ) ) ?: 'new';
	$store   = tawhed_versions_prepare_dir();
	if ( ! $store ) {
		return $bad( 'تعذّر إنشاء مجلد حفظ النسخ.' );
	}
	$file = substr( $version, 0, 40 ) . '-' . gmdate( 'YmdHis' ) . '-' . strtolower( wp_generate_password( 16, false ) ) . '.zip';
	if ( ! @rename( $part, $store . '/' . $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return $bad( 'تعذّر نقل الملف إلى مجلد النسخ.' );
	}
	$meta          = tawhed_versions_meta();
	$meta[ $file ] = array( 'version' => $version, 'uploaded' => time(), 'sig' => '' );
	update_option( 'tawhed_theme_versions', $meta, false );
	tawhed_versions_trim(); // the newest three only (this one is the newest)
	return rest_ensure_response( array( 'done' => true, 'file' => $file, 'version' => $version, 'nonce' => wp_create_nonce( 'tawhed_theme_switch_' . $file ) ) );
}

/**
 * Puts the archive's files in place of the theme's files, keeping the folder name.
 * Order: unzip into a temporary folder → check it is this theme → archive the current files if they are not
 * archived yet → move the current folder aside → move the new one in → remove the old one (or restore it on failure).
 *
 * @return true|WP_Error
 */
function tawhed_versions_switch( $file, $dry = false ) {
	global $wp_filesystem;
	$fs = tawhed_versions_fs();
	if ( is_wp_error( $fs ) ) {
		return $fs;
	}
	// The theme's own temporary folder (wp-content/tawhed-tmp): the server's may be missing or full.
	$own = tawhed_own_tmp_dir();
	$tmp = ( $own ? $own : untrailingslashit( get_temp_dir() ) ) . '/switch-' . wp_generate_password( 10, false );
	$r   = unzip_file( tawhed_versions_dir() . '/' . $file, $tmp );
	if ( is_wp_error( $r ) ) {
		$wp_filesystem->delete( $tmp, true );
		return new WP_Error( 'tawhed_unzip', 'تعذّر فك الملف المضغوط: ' . $r->get_error_message() );
	}
	// The archive holds one folder (this theme's); accept another folder name too, the files are what matter.
	$src = $tmp . '/' . basename( TAWHED_DIR );
	if ( ! is_dir( $src ) ) {
		$dirs = glob( $tmp . '/*', GLOB_ONLYDIR );
		$src  = is_array( $dirs ) && 1 === count( $dirs ) ? $dirs[0] : '';
	}
	$head = $src && is_file( $src . '/style.css' ) ? get_file_data( $src . '/style.css', array( 'name' => 'Theme Name' ) ) : array( 'name' => '' );
	$mine = wp_get_theme( basename( TAWHED_DIR ) )->get( 'Name' );
	if ( ! $src || ! is_file( $src . '/functions.php' ) || $head['name'] !== $mine ) {
		$wp_filesystem->delete( $tmp, true );
		return new WP_Error( 'tawhed_bad', 'الملف المضغوط لا يحتوي على هذا القالب.' );
	}
	if ( $dry ) {
		$wp_filesystem->delete( $tmp, true );
		return true;
	}
	// The current files must stay recoverable.
	$snap = tawhed_versions_snapshot();
	if ( is_wp_error( $snap ) ) {
		$wp_filesystem->delete( $tmp, true );
		return $snap;
	}
	$target = untrailingslashit( TAWHED_DIR );
	$aside  = $target . '-old-' . time();
	if ( ! $wp_filesystem->move( $target, $aside ) ) {
		$wp_filesystem->delete( $tmp, true );
		return new WP_Error( 'tawhed_move', 'تعذّر نقل الملفات الحالية. لم يتغير شيء.' );
	}
	$ok = $wp_filesystem->move( $src, $target );
	if ( ! $ok ) {
		// Different disks: copy instead of move.
		$ok = $wp_filesystem->mkdir( $target ) && ! is_wp_error( copy_dir( $src, $target ) );
	}
	if ( ! $ok ) {
		$wp_filesystem->delete( $target, true );
		$wp_filesystem->move( $aside, $target );
		$wp_filesystem->delete( $tmp, true );
		return new WP_Error( 'tawhed_move', 'تعذّر وضع ملفات النسخة. أُعيدت الملفات السابقة كما كانت.' );
	}
	$wp_filesystem->delete( $aside, true );
	$wp_filesystem->delete( $tmp, true );
	if ( function_exists( 'opcache_reset' ) ) {
		opcache_reset();
	}
	wp_clean_themes_cache();
	// An uploaded archive was kept without a fingerprint (its files were never unpacked): its files are now the active
	// ones, so it takes their fingerprint. Without it the screen would not know it as the active version, and «save»
	// would archive the same files again (pushing out an older real version).
	clearstatcache();
	$meta                 = tawhed_versions_meta();
	$meta[ $file ]        = (array) ( $meta[ $file ] ?? array() );
	$meta[ $file ]['sig'] = tawhed_versions_signature();
	update_option( 'tawhed_theme_versions', $meta, false );
	tawhed_versions_trim();
	return true;
}


/* ------------------------------------------------------------------ «إن تعطّل الموقع بعد تحديث» */

/**
 * The recovery link (/?tawhed-recover=1) lives outside the theme, in mu-plugins/tawhed-recover.php (source:
 * inc/recover-mu.php), so it still works when a new version of the theme stops the site. Copied there, and refreshed
 * when the theme brings a newer copy, on an administrator's visit to the dashboard.
 */
function tawhed_recover_mu_path() {
	return defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR . '/tawhed-recover.php' : '';
}

function tawhed_recover_install() {
	$src = TAWHED_DIR . '/inc/recover-mu.php';
	$dst = tawhed_recover_mu_path();
	if ( ! $dst || ! is_readable( $src ) ) {
		return false;
	}
	// The theme's name, for the recovery page when the theme's own style.css cannot be read.
	$name = wp_get_theme( basename( TAWHED_DIR ) )->get( 'Name' );
	if ( $name && get_option( 'tawhed_recover_theme' ) !== $name ) {
		update_option( 'tawhed_recover_theme', $name, false );
	}
	if ( is_file( $dst ) && md5_file( $dst ) === md5_file( $src ) ) {
		return true;
	}
	if ( ! wp_mkdir_p( dirname( $dst ) ) ) {
		return false;
	}
	// Written aside, then moved in at once: a request never loads a half-written file.
	$tmp = $dst . '.' . wp_generate_password( 8, false ) . '.tmp';
	if ( false === @file_put_contents( $tmp, (string) file_get_contents( $src ) ) ) { // phpcs:ignore
		return false;
	}
	if ( ! @rename( $tmp, $dst ) ) { // phpcs:ignore
		@unlink( $tmp ); // phpcs:ignore
		return false;
	}
	return true;
}

// Another theme activated: the recovery file goes (it is put back when one of these themes is active again).
add_action(
	'switch_theme',
	function () {
		$dst = tawhed_recover_mu_path();
		if ( $dst && is_file( $dst ) ) {
			@unlink( $dst ); // phpcs:ignore
		}
	}
);
add_action(
	'admin_init',
	function () {
		if ( current_user_can( 'update_themes' ) ) {
			tawhed_recover_install();
		}
	}
);
add_action( 'after_switch_theme', 'tawhed_recover_install' );

/** The recovery link, once it is installed ('' otherwise). */
function tawhed_recover_url() {
	$dst = tawhed_recover_mu_path();
	return $dst && is_file( $dst ) ? add_query_arg( 'tawhed-recover', '1', home_url( '/' ) ) : '';
}
