<?php
/**
 * «أسماء آمنة للملفات» (0.6.8): FTP programs and some hosts stumble on Arabic file names. Before uploading a folder, the
 * tool (assets/admin/import-tools.js, safeNames) reads the folder's names in the browser (nothing is uploaded), suggests
 * a Latin name for each file and folder, and gives a file to double-click on the computer that renames them there.
 * The original names are kept here, so «من مجلد» gives each item its Arabic title, series and sheikh as before.
 *
 * Option tawhed_safe_names: [ { root, made, names: { new relative path: original relative path } }, … ] (newest first, 30 kept)
 * GET  tawhed/v1/safe-names        → { maps }
 * POST tawhed/v1/safe-names { root, names }
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/safe-names',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => fn() => current_user_can( 'manage_options' ),
					'callback'            => fn() => array( 'maps' => array_values( (array) get_option( 'tawhed_safe_names', array() ) ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => fn() => current_user_can( 'manage_options' ),
					'callback'            => function ( WP_REST_Request $r ) {
						$clean = fn( $p ) => trim( str_replace( array( '\\', "\0" ), array( '/', '' ), wp_strip_all_tags( (string) $p ) ), '/' );
						$root  = sanitize_file_name( (string) $r['root'] );
						$names = array();
						foreach ( array_slice( (array) $r['names'], 0, 20000, true ) as $new => $old ) {
							$new = $clean( $new );
							$old = $clean( $old );
							if ( '' !== $new && '' !== $old && $new !== $old && false === strpos( $new, '..' ) ) {
								$names[ $new ] = $old;
							}
						}
						if ( '' === $root || ! $names ) {
							return new WP_Error( 'tawhed_safe_names', 'لا أسماء لحفظها', array( 'status' => 400 ) );
						}
						$maps = (array) get_option( 'tawhed_safe_names', array() );
						// «نقل الملفات» adds to a folder's names batch after batch (merge); the safe-names tool replaces them.
						if ( ! empty( $r['merge'] ) ) {
							foreach ( $maps as $m ) {
								if ( ( $m['root'] ?? '' ) === $root ) {
									$names = array_slice( array_merge( (array) ( $m['names'] ?? array() ), $names ), -20000, null, true );
								}
							}
						}
						$maps = array_values( array_filter( $maps, fn( $m ) => ( $m['root'] ?? '' ) !== $root ) );
						array_unshift( $maps, array( 'root' => $root, 'made' => current_time( 'Y-m-d' ), 'names' => $names ) );
						update_option( 'tawhed_safe_names', array_slice( $maps, 0, 30 ), false );
						return array( 'ok' => true, 'count' => count( $names ) );
					},
				),
			)
		);
	}
);

/* ---------- Latin names for what is uploaded from the dashboard (owner, 14 Dec 2026) ----------
   A file or folder uploaded or made from «الملفات» (and from the editor's «ملفات الموقع») is kept with a Latin name, the
   same letters as «أسماء آمنة للملفات»; its Arabic name is kept in this map (root "upload-<account>"), so «من مجلد», the
   editor and «الملفات» show it and give items their Arabic titles, numbers and series. */

/** A name in Latin letters, number words as digits: «المجلس الخامس.mp3» → «almjls-5.mp3». Names already Latin stay as they are. */
function tawhed_latin_name( $name ) {
	$name = (string) $name;
	if ( ! preg_match( '/[^\x20-\x7E]/', $name ) ) {
		return $name;
	}
	$lat  = array( 'ا' => 'a', 'أ' => 'a', 'إ' => 'i', 'آ' => 'a', 'ٱ' => 'a', 'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'dh', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n', 'ه' => 'h', 'ة' => 'a', 'و' => 'w', 'ي' => 'y', 'ى' => 'a', 'ئ' => 'e', 'ؤ' => 'o', 'ء' => '', 'پ' => 'p', 'چ' => 'ch', 'گ' => 'g', 'ڤ' => 'v', 'ـ' => '' );
	$ext  = pathinfo( $name, PATHINFO_EXTENSION );
	$ext  = preg_match( '/^[A-Za-z0-9]{1,5}$/', $ext ) ? strtolower( $ext ) : '';
	$base = '' !== $ext ? substr( $name, 0, -strlen( $ext ) - 1 ) : $name;
	$base = preg_replace( '/[\x{064B}-\x{065F}\x{0670}]/u', '', $base );
	$base = function_exists( 'tawhed_words_to_digits' ) ? tawhed_words_to_digits( $base ) : $base; // «الخامس» → 5
	$base = strtr( $base, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ) );
	$base = strtolower( strtr( $base, $lat ) );
	$base = trim( preg_replace( '/-+/', '-', preg_replace( '/[^a-z0-9.]+/', '-', $base ) ), '-.' );
	$base = rtrim( substr( $base, 0, 80 ), '-' );
	if ( '' === $base ) {
		$base = 'file-' . gmdate( 'YmdHis' );
	}
	return '' !== $ext ? $base . '.' . $ext : $base;
}

/** The map's key for an account ("" = the site's own files). */
function tawhed_names_root( $root ) {
	return 'upload-' . ( '' !== (string) $root ? preg_replace( '/[^a-z0-9]/', '', (string) $root ) : 'media' );
}

/** The Arabic path of a path in an account, part by part, from what was recorded («almjls/ftrh.mp3» → «المجلس/فطرة.mp3»). */
function tawhed_names_original( $root, $rel ) {
	$rel = trim( (string) $rel, '/' );
	if ( '' === $rel ) {
		return '';
	}
	static $maps = null;
	if ( null === $maps ) {
		$maps = array();
		foreach ( (array) get_option( 'tawhed_safe_names', array() ) as $m ) {
			$maps[ (string) ( $m['root'] ?? '' ) ] = (array) ( $m['names'] ?? array() );
		}
	}
	$names = $maps[ tawhed_names_root( $root ) ] ?? array();
	if ( isset( $names[ $rel ] ) ) {
		return $names[ $rel ];
	}
	// A folder recorded on its own: its Arabic name, with the rest of the path as it is.
	$parts = explode( '/', $rel );
	$out   = array();
	for ( $i = 0; $i < count( $parts ); $i++ ) {
		$here  = implode( '/', array_slice( $parts, 0, $i + 1 ) );
		$out[] = isset( $names[ $here ] ) ? basename( $names[ $here ] ) : $parts[ $i ];
	}
	$orig = implode( '/', $out );
	return $orig !== $rel ? $orig : '';
}

/** Records the Arabic name of a path just made in Latin («upload-<account>» in tawhed_safe_names, merged). */
function tawhed_names_remember( $root, $new_rel, $old_name ) {
	$new_rel = trim( (string) $new_rel, '/' );
	$dir     = dirname( $new_rel );
	$dir     = '.' === $dir ? '' : $dir;
	$old_dir = '' !== $dir ? ( tawhed_names_original( $root, $dir ) ?: $dir ) : '';
	$old_rel = ( '' !== $old_dir ? $old_dir . '/' : '' ) . basename( (string) $old_name );
	if ( '' === $new_rel || $old_rel === $new_rel ) {
		return;
	}
	$key  = tawhed_names_root( $root );
	$maps = (array) get_option( 'tawhed_safe_names', array() );
	$have = array();
	foreach ( $maps as $m ) {
		if ( ( $m['root'] ?? '' ) === $key ) {
			$have = (array) ( $m['names'] ?? array() );
		}
	}
	$have[ $new_rel ] = $old_rel;
	$maps             = array_values( array_filter( $maps, fn( $m ) => ( $m['root'] ?? '' ) !== $key ) );
	array_unshift( $maps, array( 'root' => $key, 'made' => current_time( 'Y-m-d' ), 'names' => array_slice( $have, -20000, null, true ) ) );
	update_option( 'tawhed_safe_names', array_slice( $maps, 0, 30 ), false );
}

/** Whether a link (a file's, or a folder's as the start of links) is used by an item or a term of the site. */
function tawhed_names_in_use( $url ) {
	global $wpdb;
	$url = (string) preg_replace( '#^https?:#i', '', untrailingslashit( (string) $url ) ); // the item may have it as http
	if ( '' === $url ) {
		return false; // an account without a public link: no item can point at it
	}
	foreach ( array_unique( array( $url, rawurldecode( $url ) ) ) as $form ) {
		$like = '%' . $wpdb->esc_like( $form ) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%%' AND p.post_status NOT IN ( 'trash', 'auto-draft' ) AND m.meta_value LIKE %s LIMIT 1", $like ) )
			|| $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_type LIKE 'tawhed\\_%%' AND post_status NOT IN ( 'trash', 'auto-draft' ) AND post_content LIKE %s LIMIT 1", $like ) )
			|| $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->termmeta} WHERE meta_key LIKE 'tawhed\\_%%' AND meta_value LIKE %s LIMIT 1", $like ) ) ) {
			return true;
		}
		// phpcs:enable
	}
	return false;
}

/** After a folder is renamed: the Arabic names recorded under its old path move to the new one. */
function tawhed_names_move( $root, $old_rel, $new_rel ) {
	$key  = tawhed_names_root( $root );
	$maps = (array) get_option( 'tawhed_safe_names', array() );
	foreach ( $maps as &$m ) {
		if ( ( $m['root'] ?? '' ) !== $key ) {
			continue;
		}
		$moved = array();
		foreach ( (array) ( $m['names'] ?? array() ) as $new => $old ) {
			if ( 0 === strpos( $new . '/', $old_rel . '/' ) ) {
				$new = $new_rel . substr( $new, strlen( $old_rel ) );
			}
			$moved[ $new ] = $old;
		}
		$m['names'] = $moved;
	}
	unset( $m );
	update_option( 'tawhed_safe_names', $maps, false );
}

/**
 * «تصحيح الأسماء العربية» (owner, 14 Dec 2026), one folder: its files and sub-folders with Arabic names get Latin ones
 * (number words as digits), and their Arabic names are kept; what an item uses is left as it is. Run on demand from
 * «الملفات», folder by folder, the deepest first (assets/admin/files.js). → [ renamed, kept (used), failed ]
 *
 * @param object $fs   The account (Tawhed_Files_FS).
 * @param string $root The account's id ("" = the site's files).
 * @param string $rel  The folder.
 */
function tawhed_names_fix_folder( $fs, $root, $rel ) {
	$l = $fs->listing( $rel );
	if ( is_wp_error( $l ) ) {
		return $l;
	}
	$out  = array( 'renamed' => 0, 'kept' => array(), 'failed' => array() );
	$todo = array();
	foreach ( $l[1] as $f ) {
		$todo[] = array( $f['name'], false );
	}
	foreach ( $l[0] as $d ) {
		$todo[] = array( $d['name'], true );
	}
	foreach ( $todo as list( $name, $dir ) ) {
		if ( ! preg_match( '/[^\x20-\x7E]/', $name ) || '.' === $name[0] ) {
			continue;
		}
		$path = ( '' !== $rel ? $rel . '/' : '' ) . $name;
		if ( tawhed_names_in_use( $fs->url( $path ) . ( $dir ? '/' : '' ) ) ) {
			$out['kept'][] = $path;
			continue;
		}
		$latin = tawhed_latin_name( $name );
		$to    = ( '' !== $rel ? $rel . '/' : '' ) . $latin;
		for ( $n = 2; $fs->exists( $to ) && $n < 50; $n++ ) { // a Latin name already there: «-2», «-3»…
			$e  = pathinfo( $latin, PATHINFO_EXTENSION );
			$to = ( '' !== $rel ? $rel . '/' : '' ) . ( $dir || '' === $e ? $latin . '-' . $n : substr( $latin, 0, -strlen( $e ) - 1 ) . '-' . $n . '.' . $e );
		}
		if ( ! $fs->rename( $path, $to ) ) {
			$out['failed'][] = $path;
			continue;
		}
		if ( $dir ) {
			tawhed_names_move( $root, $path, $to );
		}
		tawhed_names_remember( $root, $to, $name );
		$out['renamed']++;
	}
	return $out;
}
