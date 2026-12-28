<?php
/**
 * «حسابات الملفات»: the hosting's existing FTP accounts, opened in the dashboard's «الملفات» screen to browse, add, rename,
 * move, delete (for good, after a confirmation) and replace files, as in an FTP program.
 *
 *   local   an account whose folder is on this site's hosting: reached directly on the disk, no password at all.
 *           Its folder must be inside the hosting account (the folder above the site), checked on every request.
 *   ftp     an account on another server: reached over FTP (FTPS when chosen). Its password is NEVER saved: the browser
 *           asks for it once a page opening, keeps it in that page's memory only (an hour at most) and sends it with each request
 *           (X-Tawhed-Ftp-Pass, over HTTPS); the server uses it for that request and forgets it.
 *
 * Option tawhed_file_accounts: [ { id, name, kind, path | host, port, user, secure, url } ] (no passwords; an FTP account
 * opens the folder its hosting set for it when it was made).
 * The site's own «media» folder (inc/admin/upload.php) is the account with id "" .
 *
 * REST (tawhed/v1):
 *   GET/POST files/accounts            the list / save it (manage_options)
 *   POST     files/accounts/test       { account, pass? } → can it be opened?
 *   GET      files?root=&path=         one folder (root "" = the site's media; see upload.php)
 *   POST     files/folder | rename | move | delete   { root, path, … }
 *   uploads: tawhed/v1/upload with X-Tawhed-Root (and X-Tawhed-Replace to overwrite a file of the same name)
 */

defined( 'ABSPATH' ) || exit;

/** Files an account may receive: media, pictures, documents and archives; never scripts or web pages. */
const TAWHED_ACCOUNT_EXTS = array( 'mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav', 'mp4', 'webm', 'mov', 'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', '7z' );

/** The folder the local accounts must be inside: the hosting account (the folder above the site). */
function tawhed_accounts_home() {
	return wp_normalize_path( dirname( untrailingslashit( ABSPATH ) ) );
}

function tawhed_file_accounts() {
	$list = get_option( 'tawhed_file_accounts', array() );
	return is_array( $list ) ? array_values( array_filter( $list, 'is_array' ) ) : array();
}

function tawhed_file_account( $id ) {
	foreach ( tawhed_file_accounts() as $a ) {
		if ( ( $a['id'] ?? '' ) === $id ) {
			return $a;
		}
	}
	return null;
}

function tawhed_sanitize_accounts( $list ) {
	$out = array();
	foreach ( (array) $list as $a ) {
		if ( ! is_array( $a ) || count( $out ) >= 30 ) {
			continue;
		}
		$kind = 'ftp' === ( $a['kind'] ?? '' ) ? 'ftp' : 'local';
		$id   = preg_match( '/^[a-z0-9]{6,20}$/', (string) ( $a['id'] ?? '' ) ) ? $a['id'] : strtolower( wp_generate_password( 10, false ) );
		$x    = array(
			'id'   => $id,
			'name' => mb_substr( sanitize_text_field( (string) ( $a['name'] ?? '' ) ), 0, 60 ) ?: 'حساب',
			'kind' => $kind,
			'url'  => esc_url_raw( (string) ( $a['url'] ?? '' ) ),
		);
		if ( 'local' === $kind ) {
			$x['path'] = wp_normalize_path( trim( preg_replace( '/[\x00-\x1F\x7F<>"]/', '', (string) ( $a['path'] ?? '' ) ) ) );
		} else {
			// As typed in FileZilla: «ftp://example.com», «example.com:21», «ftpes://…» — the scheme and path go, a port is kept.
			$host = strtolower( trim( (string) ( $a['host'] ?? '' ) ) );
			$port = (int) ( $a['port'] ?? 0 );
			if ( preg_match( '#^(s?ftp|ftps|ftpes)://#', $host, $sch ) ) {
				$host = substr( $host, strlen( $sch[0] ) );
				if ( in_array( $sch[1], array( 'ftps', 'ftpes' ), true ) ) {
					$a['secure'] = true;
				}
			}
			$host = preg_replace( '#[/?].*$#', '', $host );
			if ( preg_match( '/^(.+):(\d{1,5})$/', $host, $hp ) ) {
				$host = $hp[1];
				$port = ( ! $port || 21 === $port ) ? (int) $hp[2] : $port; // the form's default (21) gives way to a port written with the server
			}
			$x['host']   = preg_replace( '/[^a-z0-9.\-]/', '', $host );
			$x['port']   = max( 1, min( 65535, $port ?: 21 ) );
			$x['user']   = mb_substr( sanitize_text_field( (string) ( $a['user'] ?? '' ) ), 0, 120 );
			$x['secure'] = ! empty( $a['secure'] );
			// The account's folder is the one set when the FTP account was made: the server opens it on login.
			$x['root']   = '';
		}
		$out[] = $x;
	}
	return $out;
}

/** A path inside an account, as given: any name (spaces, any language), but no «..», «.», empty or control parts. */
function tawhed_safe_rel( $raw ) {
	$out = array();
	foreach ( explode( '/', str_replace( '\\', '/', (string) $raw ) ) as $seg ) {
		$seg = trim( preg_replace( '/[\x00-\x1F\x7F]/u', '', $seg ) );
		if ( '' !== $seg && '.' !== $seg && '..' !== $seg && count( $out ) < 20 ) {
			$out[] = mb_substr( $seg, 0, 160 );
		}
	}
	return implode( '/', $out );
}

/** A name for a new file or folder: one part, no slashes, nothing hidden (no leading dot). */
function tawhed_safe_name( $raw ) {
	$n = trim( preg_replace( '/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '-', (string) $raw ), " .\t" );
	return mb_substr( $n, 0, 160 );
}

/** The extension may be received by an account? */
function tawhed_account_ext_ok( $name ) {
	$ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
	return in_array( $ext, TAWHED_ACCOUNT_EXTS, true ) && ! preg_match( '/\.(php\d*|pht|phtm|phtml|phps|phar|cgi|pl|py|sh|asp|aspx|jsp|html?|shtml|svg|js|htaccess|user\.ini)(\.|$)/i', (string) $name ); // pht, phtm, phps, php7…: 12 Dec 2026 (servers that run them)
}

/* ------------------------------------------------------------------ the two kinds of folders */

/**
 * One account's folders: list, mkdir, rename (also moves), trash, put (a finished upload), url.
 * Every path is relative to the account's folder; it can never leave it.
 */
class Tawhed_Files_FS {
	public $acc;
	public $label;
	private $base;
	private $ftp = null;

	public static function open( $root, $pass = '' ) {
		$fs = new self();
		if ( '' === $root ) {
			list( $base, $url, $label ) = tawhed_upload_base();
			$fs->acc   = array( 'id' => '', 'kind' => 'local', 'url' => $url );
			$fs->base  = wp_normalize_path( realpath( $base ) );
			$fs->label = $label;
			return $fs;
		}
		$acc = tawhed_file_account( $root );
		if ( ! $acc ) {
			return new WP_Error( 'tawhed_files', 'حساب غير معروف', array( 'status' => 404 ) );
		}
		$fs->acc   = $acc;
		$fs->label = $acc['name'];
		if ( 'local' === $acc['kind'] ) {
			$real = $acc['path'] ? realpath( $acc['path'] ) : false;
			$home = untrailingslashit( tawhed_accounts_home() );
			if ( ! $real || ! is_dir( $real ) || 0 !== strpos( untrailingslashit( wp_normalize_path( $real ) ) . '/', $home . '/' ) ) {
				return new WP_Error( 'tawhed_files', 'مجلد الحساب غير موجود على هذه الاستضافة', array( 'status' => 404 ) );
			}
			$fs->base = wp_normalize_path( $real );
			return $fs;
		}
		if ( ! function_exists( 'ftp_connect' ) ) {
			return new WP_Error( 'tawhed_files', 'الاستضافة لا تدعم الاتصال بـ FTP (إضافة PHP ftp غير مفعّلة)', array( 'status' => 501 ) );
		}
		if ( '' === $pass ) {
			return new WP_Error( 'tawhed_ftp_pass', 'كلمة مرور الحساب مطلوبة', array( 'status' => 401 ) );
		}
		$c = $acc['secure'] && function_exists( 'ftp_ssl_connect' ) ? @ftp_ssl_connect( $acc['host'], $acc['port'], 15 ) : @ftp_connect( $acc['host'], $acc['port'], 15 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $c ) {
			return new WP_Error( 'tawhed_files', 'تعذّر الاتصال بالخادم ' . $acc['host'], array( 'status' => 502 ) );
		}
		if ( ! @ftp_login( $c, $acc['user'], $pass ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			ftp_close( $c );
			return new WP_Error( 'tawhed_ftp_pass', 'اسم المستخدم أو كلمة المرور غير صحيحة', array( 'status' => 401 ) );
		}
		// A server behind a router often announces its inside address for the data connection (PASV reply), which
		// cannot be reached from here: listings then fail although the login worked. FileZilla falls back to the
		// server's own address in that case; so do we, by never using the announced address.
		if ( defined( 'FTP_USEPASVADDRESS' ) ) {
			@ftp_set_option( $c, FTP_USEPASVADDRESS, false ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		ftp_pasv( $c, true );
		ftp_set_option( $c, FTP_TIMEOUT_SEC, 60 );
		// Names in UTF-8 (owner's report, 13 Dec 2026: Arabic folder names came as «??????»): many servers send names in their
		// own old code page, with «?» for every Arabic letter, until they are asked for UTF-8, as FileZilla asks.
		@ftp_raw( $c, 'OPTS UTF8 ON' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a server without it answers «unknown command», and nothing changes
		$fs->ftp  = $c;
		$home     = @ftp_pwd( $c ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- where the server put this account on login
		$fs->base = rtrim( false === $home ? '' : $home, '/' );
		return $fs;
	}

	public function __destruct() {
		if ( $this->ftp ) {
			@ftp_close( $this->ftp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}

	private function abs( $rel ) {
		$rel = tawhed_safe_rel( $rel );
		$p   = $this->base . ( '' !== $rel ? '/' . $rel : '' );
		return '' === $p ? '/' : $p;
	}

	/** Local only: the real path, checked to be inside the account (links cannot lead out). */
	private function real( $rel, $must_exist = true ) {
		$p    = $this->abs( $rel );
		$real = $must_exist ? realpath( $p ) : realpath( dirname( $p ) );
		if ( ! $real || 0 !== strpos( wp_normalize_path( $real ) . '/', $this->base . '/' ) ) {
			return null;
		}
		return $must_exist ? wp_normalize_path( $real ) : wp_normalize_path( $real ) . '/' . basename( $p );
	}

	public function url( $rel ) {
		$rel  = tawhed_safe_rel( $rel );
		$base = untrailingslashit( (string) ( $this->acc['url'] ?? '' ) );
		if ( ! $base && ! $this->ftp ) {
			$site = wp_normalize_path( untrailingslashit( ABSPATH ) );
			if ( 0 === strpos( $this->base . '/', $site . '/' ) ) {
				$base = home_url( substr( $this->base, strlen( $site ) ) );
			}
		}
		return $base ? $base . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) ) : '';
	}

	public function is_dir( $rel ) {
		if ( $this->ftp ) {
			return '' === tawhed_safe_rel( $rel ) || @ftp_chdir( $this->ftp, $this->abs( $rel ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$r = $this->real( $rel );
		return $r && is_dir( $r );
	}

	/** [ folders: [ {name, count} ], files: [ {name, size, mtime, url} ] ] or WP_Error. */
	public function listing( $rel ) {
		$folders = array();
		$files   = array();
		$rel     = tawhed_safe_rel( $rel );
		if ( $this->ftp ) {
			$dir = $this->abs( $rel );
			// The folder itself first: a missing folder and a listing the server will not send are different troubles.
			if ( ! @ftp_chdir( $this->ftp, $dir ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				return new WP_Error( 'tawhed_files', 'المجلد غير موجود على الخادم: ' . $dir, array( 'status' => 404 ) );
			}
			$items = @ftp_mlsd( $this->ftp, $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( false === $items ) {
				$items = $this->raw_list( $dir );
			}
			if ( false === $items ) { // some servers only list the current folder, by its relative name
				$items = @ftp_mlsd( $this->ftp, '.' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$items = false === $items ? $this->raw_list( '.' ) : $items;
			}
			if ( false === $items ) {
				return new WP_Error( 'tawhed_files', 'المجلد موجود، لكن الخادم لم يرسل قائمة ملفاته (اتصال البيانات مرفوض). جرّب تشغيل «اتصال مشفّر» أو إيقافه في إعدادات الحساب، أو اطلب من صاحب الخادم السماح بالوضع السلبي (Passive).', array( 'status' => 502 ) );
			}
			foreach ( $items as $x ) {
				$n = $x['name'] ?? '';
				if ( '' === $n || '.' === $n[0] || in_array( $x['type'] ?? '', array( 'cdir', 'pdir' ), true ) ) {
					continue;
				}
				if ( 'dir' === ( $x['type'] ?? '' ) ) {
					$folders[] = array( 'name' => $n, 'count' => -1 );
				} elseif ( count( $files ) < 3000 ) {
					$t       = isset( $x['modify'] ) ? strtotime( preg_replace( '/^(\d{4})(\d\d)(\d\d)(\d\d)(\d\d)(\d\d).*$/', '$1-$2-$3 $4:$5:$6', $x['modify'] ) . ' UTC' ) : 0;
					$files[] = array( 'name' => $n, 'size' => (int) ( $x['size'] ?? 0 ), 'mtime' => $t ? wp_date( "j/\u{200F}n/\u{200F}Y", $t ) : '', 'url' => $this->url( ( '' !== $rel ? $rel . '/' : '' ) . $n ) );
				}
			}
		} else {
			$dir = $this->real( $rel );
			if ( ! $dir || ! is_dir( $dir ) ) {
				return new WP_Error( 'tawhed_files', 'المجلد غير موجود', array( 'status' => 404 ) );
			}
			foreach ( new DirectoryIterator( $dir ) as $f ) {
				if ( $f->isDot() || '.' === $f->getFilename()[0] ) {
					continue;
				}
				if ( $f->isDir() ) {
					$n = 0;
					try {
						foreach ( new FilesystemIterator( $f->getPathname() ) as $x ) {
							if ( ++$n > 999 ) {
								break;
							}
						}
					} catch ( Exception $e ) {
						$n = -1; // a folder that cannot be read: shown, without a count
					}
					$folders[] = array( 'name' => $f->getFilename(), 'count' => $n );
				} elseif ( count( $files ) < 3000 ) {
					$files[] = array( 'name' => $f->getFilename(), 'size' => $f->getSize(), 'mtime' => wp_date( "j/\u{200F}n/\u{200F}Y", $f->getMTime() ), 'url' => $this->url( ( '' !== $rel ? $rel . '/' : '' ) . $f->getFilename() ) );
				}
			}
		}
		$sort = fn( $a, $b ) => strnatcasecmp( $a['name'], $b['name'] );
		usort( $folders, $sort );
		usort( $files, $sort );
		return array( $folders, $files );
	}

	/** Servers without MLSD: the classic «ls -l» listing. */
	private function raw_list( $dir ) {
		$lines = @ftp_rawlist( $this->ftp, $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false === $lines ) {
			return false;
		}
		$out = array();
		foreach ( $lines as $l ) {
			if ( preg_match( '/^([dl\-])\S+\s+\d+\s+\S+\s+\S+\s+(\d+)\s+(\w{3}\s+\d+\s+[\d:]+)\s+(.+)$/', $l, $m ) ) {
				$name  = 'l' === $m[1] ? preg_replace( '/ -> .*$/', '', $m[4] ) : $m[4]; // a link shows «name -> target»
				$out[] = array( 'name' => $name, 'type' => 'd' === $m[1] ? 'dir' : 'file', 'size' => (int) $m[2] );
			} elseif ( preg_match( '/^\d\d-\d\d-\d\d+\s+\d\d:\d\d(?:AM|PM)?\s+(<DIR>|\d+)\s+(.+)$/i', $l, $m ) ) { // Windows (IIS) servers
				$out[] = array( 'name' => $m[2], 'type' => '<DIR>' === strtoupper( $m[1] ) ? 'dir' : 'file', 'size' => '<DIR>' === strtoupper( $m[1] ) ? 0 : (int) $m[1] );
			}
		}
		return $out;
	}

	/** Local folders: does it (or a sub-folder) hold program files or server settings? (FTP: the remote server's own rules apply.) */
	public function holds_code( $rel ) {
		if ( $this->ftp ) {
			return false;
		}
		$dir = $this->real( $rel );
		if ( ! $dir ) {
			return true;
		}
		$n = 0;
		try {
			foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
				if ( ++$n > 20000 || preg_match( '/\.(php\d*|pht|phtm|phtml|phps|phar|cgi|pl|py|sh|asp|aspx|jsp)$|^\.ht|^\.user\.ini$/i', $f->getFilename() ) ) {
					return true; // too big to check, or code found: left alone
				}
			}
		} catch ( Exception $e ) {
			return true;
		}
		return false;
	}

	public function exists( $rel ) {
		if ( $this->ftp ) {
			return $this->is_dir( $rel ) || -1 !== @ftp_size( $this->ftp, $this->abs( $rel ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return (bool) $this->real( $rel );
	}

	public function mkdir( $rel ) {
		if ( $this->ftp ) {
			$path = '';
			foreach ( explode( '/', tawhed_safe_rel( $rel ) ) as $seg ) {
				$path .= ( '' === $path ? '' : '/' ) . $seg;
				if ( ! $this->is_dir( $path ) && false === @ftp_mkdir( $this->ftp, $this->abs( $path ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
					return false;
				}
			}
			return true;
		}
		// The nearest folder that exists must be inside the account; the missing ones are made from there.
		$rel  = tawhed_safe_rel( $rel );
		$near = $rel;
		while ( '' !== $near && ! file_exists( $this->abs( $near ) ) ) {
			$near = '.' === dirname( $near ) ? '' : dirname( $near );
		}
		$ok = '' === $near ? (bool) realpath( $this->base ) : (bool) $this->real( $near );
		return $ok && wp_mkdir_p( $this->abs( $rel ) );
	}

	/** Rename or move (both are a rename to a new path inside the account). */
	public function rename( $from, $to ) {
		if ( $this->ftp ) {
			return @ftp_rename( $this->ftp, $this->abs( $from ), $this->abs( $to ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$a = $this->real( $from );
		$b = $this->real( $to, false );
		return $a && $b && ! file_exists( $b ) && @rename( $a, $b ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/** Deleting moves into the account's hidden «.tawhed-trash» folder (dated), where it can be taken back with an FTP program. */
	public function trash( $rel ) {
		$rel = tawhed_safe_rel( $rel );
		$day = '.tawhed-trash/' . gmdate( 'Y-m-d' );
		if ( ! $this->mkdir( $day ) ) {
			return false;
		}
		$to = $day . '/' . gmdate( 'His' ) . '-' . basename( $rel );
		return $this->rename( $rel, $to );
	}

	/**
	 * Deleting for good (owner's request, 10 Dec 2026: the hidden trash could only be emptied with an FTP program). A
	 * folder goes with everything in it. The account's own folder never; program files never (a local folder holding
	 * them is refused before this; on FTP the whole folder is listed first and nothing is deleted if one is found).
	 * → true, false (failed), or 'code' (FTP: a program file inside).
	 */
	public function remove( $rel ) {
		$rel = tawhed_safe_rel( $rel );
		if ( '' === $rel ) {
			return false;
		}
		if ( $this->ftp ) {
			$abs = $this->abs( $rel );
			if ( ! $this->is_dir( $rel ) ) {
				return @ftp_delete( $this->ftp, $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$all = array();
			if ( ! $this->ftp_walk( $abs, $all, 0 ) ) {
				return false;
			}
			foreach ( $all as $e ) {
				if ( 'file' === $e[1] && ! tawhed_account_ext_ok( basename( $e[0] ) ) && preg_match( '/\.(php\d*|pht|phtm|phtml|phps|phar|cgi|pl|py|sh|asp|aspx|jsp)$|^\.ht|^\.user\.ini$/i', basename( $e[0] ) ) ) {
					return 'code';
				}
			}
			foreach ( array_reverse( $all ) as $e ) { // the deepest first
				$ok = 'dir' === $e[1] ? @ftp_rmdir( $this->ftp, $e[0] ) : @ftp_delete( $this->ftp, $e[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				if ( ! $ok ) {
					return false;
				}
			}
			return @ftp_rmdir( $this->ftp, $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$p = $this->real( $rel );
		if ( ! $p || $p === $this->base ) {
			return false;
		}
		if ( is_dir( $p ) && ! is_link( $p ) ) {
			try {
				// Links inside are removed as links: never followed out of the folder.
				$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $p, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
				foreach ( $it as $f ) {
					$ok = $f->isDir() && ! $f->isLink() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					if ( ! $ok ) {
						return false;
					}
				}
			} catch ( Exception $e ) {
				return false;
			}
			return @rmdir( $p ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		return @unlink( $p ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	/** FTP: everything under a folder, parents before children: [ [abs path, 'dir'|'file'] ]. At most 5000 entries, 20 deep. */
	private function ftp_walk( $abs, &$all, $depth ) {
		if ( $depth > 20 || count( $all ) > 5000 ) {
			return false;
		}
		$list = $this->raw_list( $abs );
		if ( false === $list ) {
			return false;
		}
		foreach ( $list as $e ) {
			if ( '.' === $e['name'] || '..' === $e['name'] || false !== strpos( $e['name'], '/' ) ) {
				continue;
			}
			$p     = $abs . '/' . $e['name'];
			$all[] = array( $p, $e['type'] );
			if ( 'dir' === $e['type'] && ! $this->ftp_walk( $p, $all, $depth + 1 ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The room left (owner's request, 11 Dec 2026): { free, total, used, how } in bytes, null when unknown.
	 *   local  the disk the folder is on (on shared hosting: the server's disk; the account's own quota, if any, is in cPanel).
	 *   ftp    asked of the server: AVBL (free bytes), then SITE QUOTA (ProFTPD / Pure-FTPd «… used … authorized …»).
	 *          Many servers tell neither: then unknown.
	 */
	public function space() {
		if ( ! $this->ftp ) {
			$free  = function_exists( 'disk_free_space' ) ? @disk_free_space( $this->base ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$total = function_exists( 'disk_total_space' ) ? @disk_total_space( $this->base ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return array( 'free' => false === $free ? null : (int) $free, 'total' => false === $total ? null : (int) $total, 'used' => null, 'how' => 'disk' );
		}
		$raw = fn( $cmd ) => implode( "\n", (array) @ftp_raw( $this->ftp, $cmd ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$a   = $raw( 'AVBL' );
		if ( preg_match( '/^213\s+(\d+)/m', $a, $m ) ) {
			return array( 'free' => (int) $m[1], 'total' => null, 'used' => null, 'how' => 'avbl' );
		}
		$q = $raw( 'SITE QUOTA' );
		// Pure-FTPd: «12345 Kbytes used (5%) - authorized: 51200 Kb»
		if ( preg_match( '/(\d+)\s*Kbytes used.*?authorized:\s*(\d+)\s*Kb/is', $q, $m ) ) {
			$used = (int) $m[1] * 1024;
			$tot  = (int) $m[2] * 1024;
			return array( 'free' => max( 0, $tot - $used ), 'total' => $tot, 'used' => $used, 'how' => 'quota' );
		}
		// ProFTPD (mod_quotatab): «Uploaded bytes: 1234.00 (Limit: 5000.00)» (or «Uploaded Kb/Mb»), «unlimited» when none.
		if ( preg_match( '/Uploaded\s+(bytes|Kb|Mb|Gb):\s*([\d.]+)(?:\s*\(.*?Limit:\s*([\d.]+|unlimited))?/is', $q, $m ) ) {
			$mul  = array( 'bytes' => 1, 'kb' => 1024, 'mb' => 1048576, 'gb' => 1073741824 )[ strtolower( $m[1] ) ];
			$used = (int) ( (float) $m[2] * $mul );
			$tot  = isset( $m[3] ) && is_numeric( $m[3] ) ? (int) ( (float) $m[3] * $mul ) : null;
			return array( 'free' => null === $tot ? null : max( 0, $tot - $used ), 'total' => $tot, 'used' => $used, 'how' => 'quota' );
		}
		return array( 'free' => null, 'total' => null, 'used' => null, 'how' => 'unknown' );
	}

	/**
	 * Every file under a folder (sub-folders included, hidden ones left out): [ [ rel path, size ] ], at most $max,
	 * 12 folders deep (inc/admin/relink.php: «files of the same name» for a broken link).
	 */
	public $walk_partial = false; // the last walk() left something out (too many files, a folder that would not open)

	public function walk( $rel = '', $max = 20000 ) {
		$out                = array();
		$queue              = array( array( tawhed_safe_rel( $rel ), 0 ) );
		$this->walk_partial = false;
		for ( $q = 0; $q < count( $queue ); $q++ ) { // phpcs:ignore Generic.CodeAnalysis.ForLoopWithTestFunctionCall
			if ( count( $out ) >= $max ) {
				$this->walk_partial = true;
				break;
			}
			list( $dir, $depth ) = $queue[ $q ];
			$l                   = $this->listing( $dir );
			if ( is_wp_error( $l ) ) {
				$this->walk_partial = true;
				continue;
			}
			foreach ( $l[1] as $f ) {
				$out[] = array( ( '' !== $dir ? $dir . '/' : '' ) . $f['name'], (int) $f['size'] );
			}
			if ( $depth < 12 ) {
				foreach ( $l[0] as $d ) {
					$queue[] = array( ( '' !== $dir ? $dir . '/' : '' ) . $d['name'], $depth + 1 );
				}
			} elseif ( $l[0] ) {
				$this->walk_partial = true;
			}
		}
		if ( count( $out ) > $max ) {
			$this->walk_partial = true;
		}
		return array_slice( $out, 0, $max );
	}

	/** A file's size in bytes, -1 when there is no such file (inc/admin/transfer.php). */
	public function size( $rel ) {
		if ( $this->ftp ) {
			$s = @ftp_size( $this->ftp, $this->abs( $rel ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return false === $s ? -1 : (int) $s;
		}
		$r = $this->real( $rel );
		return $r && is_file( $r ) ? (int) filesize( $r ) : -1;
	}

	/**
	 * Writes a piece (a local file) into rel at byte $offset: 0 starts the file anew; any other offset must be the file's
	 * present size (the transfer continues where it stopped). The folders on the way are made. → true or false.
	 */
	/** An account on another server (FTP), not a folder of this hosting. */
	public function is_remote() {
		return (bool) $this->ftp;
	}

	/** Why the last write_at() failed, in words (the server's own answer when it gave one). */
	public $write_error = '';

	/** The last PHP warning, without its function name: for an FTP server, its own answer («553 Prohibited file name»). */
	private function last_warning() {
		$e = error_get_last();
		return $e ? trim( preg_replace( '/^\w+\(\):\s*/', '', (string) $e['message'] ) ) : '';
	}

	public function write_at( $local, $rel, $offset ) {
		$this->write_error = '';
		$rel               = tawhed_safe_rel( $rel );
		$dir               = dirname( $rel );
		$dir               = '.' === $dir ? '' : $dir;
		if ( '' !== $dir && ! $this->is_dir( $dir ) ) {
			error_clear_last();
			if ( ! $this->mkdir( $dir ) ) {
				$this->write_error = 'تعذّر إنشاء المجلد «' . $dir . '»' . ( $this->last_warning() ? ': ' . $this->last_warning() : '' );
				return false;
			}
		}
		$offset = (int) $offset;
		if ( $this->ftp ) {
			$h = fopen( $local, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $h ) {
				$this->write_error = 'تعذّرت قراءة القطعة المؤقتة على الاستضافة';
				return false;
			}
			error_clear_last();
			// Continuing a file: REST + STOR from its end; a server without REST gets APPE (append) instead.
			$ok = $offset > 0 ? @ftp_fput( $this->ftp, $this->abs( $rel ), $h, FTP_BINARY, $offset ) : @ftp_fput( $this->ftp, $this->abs( $rel ), $h, FTP_BINARY ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$why = $ok ? '' : $this->last_warning();
			if ( ! $ok && $offset > 0 && function_exists( 'ftp_append' ) ) {
				error_clear_last();
				$ok  = @ftp_append( $this->ftp, $this->abs( $rel ), $local, FTP_BINARY ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				$why = $ok ? '' : ( $this->last_warning() ?: $why );
			}
			if ( ! $ok ) {
				$this->write_error = 'رفض خادم FTP كتابة الملف' . ( $why ? ': ' . $why : '' );
			}
			return (bool) $ok;
		}
		$target = $this->real( $rel, false );
		if ( ! $target || is_dir( $target ) || is_link( $target ) ) {
			$this->write_error = 'المسار غير صالح في هذا الحساب';
			return false;
		}
		error_clear_last();
		$out = @fopen( $target, 'cb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.PHP.NoSilencedErrors -- made if missing, never emptied here
		$in  = fopen( $local, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $out || ! $in ) {
			$this->write_error = 'لا صلاحية للكتابة في المجلد' . ( $this->last_warning() ? ': ' . $this->last_warning() : '' );
			return false;
		}
		$ok = 0 === fseek( $out, $offset ) && false !== stream_copy_to_stream( $in, $out ) && fflush( $out ) && ftruncate( $out, ftell( $out ) );
		fclose( $in ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		@chmod( $target, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $ok ) {
			$this->write_error = 'تعذّرت الكتابة على القرص (قد تكون مساحة الحساب ممتلئة)';
		}
		return $ok;
	}

	/** A finished upload: the local file goes to rel (made unique unless $replace). → final rel or false. */
	public function put( $local, $rel, $replace ) {
		$rel  = tawhed_safe_rel( $rel );
		$dir  = dirname( $rel );
		$dir  = '.' === $dir ? '' : $dir;
		$name = basename( $rel );
		if ( '' !== $dir && ! $this->is_dir( $dir ) && ! $this->mkdir( $dir ) ) {
			return false;
		}
		if ( ! $replace ) {
			$stem = pathinfo( $name, PATHINFO_FILENAME );
			$ext  = pathinfo( $name, PATHINFO_EXTENSION );
			for ( $i = 1; $this->exists( ( '' !== $dir ? $dir . '/' : '' ) . $name ) && $i < 500; $i++ ) {
				$name = $stem . '-' . $i . ( '' !== $ext ? '.' . $ext : '' );
			}
		}
		$rel = ( '' !== $dir ? $dir . '/' : '' ) . $name;
		if ( $this->ftp ) {
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$ok = @ftp_put( $this->ftp, $this->abs( $rel ), $local, FTP_BINARY ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $ok ) {
				wp_delete_file( $local );
			}
			return $ok ? $rel : false;
		}
		$target = $this->real( $rel, false );
		if ( ! $target ) {
			return false;
		}
		// Replacing: the old file steps aside (.bak) and is deleted only once the new one is in; if the move fails it comes back.
		$bak = $replace && file_exists( $target ) && ! is_dir( $target ) ? $target . '.bak' : '';
		if ( $bak && ! @rename( $target, $bak ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return false;
		}
		if ( ! @rename( $local, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( $bak ) {
				@rename( $bak, $target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			return false;
		}
		if ( $bak ) {
			wp_delete_file( $bak );
		}
		@chmod( $target, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return $rel;
	}
}

/**
 * A rename or move, and then the links of the items that use the file or folder (inc/admin/relink.php): they follow it
 * (owner's request, 11 Dec 2026), and the change is logged in «تحديث الروابط», where it can be undone.
 */
function tawhed_files_moved( $fs, $path, $to, WP_REST_Request $req, $fail ) {
	$dir = $fs->is_dir( $path );
	if ( ! $fs->rename( $path, $to ) ) {
		return new WP_Error( 'tawhed_files', $fail, array( 'status' => 500 ) );
	}
	$n = 0;
	if ( function_exists( 'tawhed_relink_apply' ) ) {
		$root = (string) $req['root'];
		$old  = tawhed_relink_account_url( $root, $path );
		$new  = tawhed_relink_account_url( $root, $to );
		if ( '' !== $old && '' !== $new ) {
			list( $n ) = tawhed_relink_all( $old, $new, $dir, 'نقل أو إعادة تسمية في «الملفات»' );
		} else {
			$n = -1; // no public link: which items use it is not known, and the screen says so
		}
	}
	tawhed_files_library( (string) $req['root'], $path, $to, $dir );
	return rest_ensure_response( array( 'path' => $to, 'relinked' => $n ) );
}

/**
 * «الوسائط» follows what is done to a file or folder of the site's own in «الملفات»: its entries move with it ($to), or
 * go with it ($to null). Before, the picker kept offering pictures that were not there any more.
 */
function tawhed_files_library( $root, $path, $to, $dir ) {
	if ( '' !== $root ) {
		return;
	}
	global $wpdb;
	list( $base ) = tawhed_upload_base();
	$base = wp_normalize_path( $base );
	$url  = tawhed_relink_account_url( '', $path );
	$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND ( guid = %s OR guid LIKE %s )", $url, $wpdb->esc_like( $url . '/' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $ids as $id ) {
		$id = (int) $id;
		if ( null === $to ) {
			wp_delete_attachment( $id, true );
			continue;
		}
		$file = wp_normalize_path( (string) get_attached_file( $id, true ) );
		$was  = $base . '/' . $path;
		if ( $file !== $was && 0 !== strpos( $file, $was . '/' ) ) {
			continue;
		}
		$now = $base . '/' . $to . substr( $file, strlen( $was ) );
		update_attached_file( $id, $now );
		$wpdb->update( $wpdb->posts, array( 'guid' => tawhed_relink_account_url( '', $to ) . substr( (string) get_post_field( 'guid', $id, 'raw' ), strlen( $url ) ) ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
		$meta = wp_get_attachment_metadata( $id, true );
		if ( ! $dir && wp_attachment_is_image( $id ) ) { // its small sizes stayed where it was: made again beside it
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $id, $now );
		} elseif ( is_array( $meta ) && ! empty( $meta['file'] ) ) {
			$meta['file'] = _wp_relative_upload_path( $now );
		}
		if ( is_array( $meta ) ) {
			wp_update_attachment_metadata( $id, $meta );
		}
	}
	delete_transient( 'tawhed_media_usage' );
}

/** The password of a remote account, from the request (never stored). */
function tawhed_ftp_pass( WP_REST_Request $req ) {
	return (string) $req->get_header( 'x_tawhed_ftp_pass' );
}

function tawhed_files_fs( WP_REST_Request $req ) {
	if ( ! tawhed_files_can( (string) $req['root'], 'read' ) ) {
		return new WP_Error( 'tawhed_files', 'ليس لك الوصول إلى هذا الحساب', array( 'status' => 403 ) );
	}
	if ( tawhed_rel_hidden( (string) $req['path'] ) || tawhed_rel_hidden( (string) $req['to'] ) ) {
		return new WP_Error( 'tawhed_files', 'الملفات والمجلدات المخفية لا تُفتح من هنا', array( 'status' => 403 ) );
	}
	return Tawhed_Files_FS::open( (string) $req['root'], tawhed_ftp_pass( $req ) );
}

/**
 * Who may do what. The accounts (other folders, other servers) are for the site's administrator only.
 * In the site's own «media»: anyone who may upload browses and adds; changing or removing files (rename, move,
 * delete, replace) needs an editor or above, since items of other people may use them.
 */
function tawhed_files_can( $root, $what ) {
	if ( '' !== (string) $root ) {
		return current_user_can( 'manage_options' );
	}
	return 'change' === $what ? current_user_can( 'edit_others_posts' ) : current_user_can( 'upload_files' );
}

/** A path with a hidden part (.htaccess, .user.ini, the trash …): never reached from the screen. */
function tawhed_rel_hidden( $raw ) {
	// Checked as it will be used: control characters gone first («\x01.well-known» is «.well-known»).
	$raw = tawhed_safe_rel( str_replace( chr( 92 ), '/', (string) $raw ) );
	foreach ( explode( '/', $raw ) as $seg ) {
		if ( '' !== trim( $seg ) && '.' === trim( $seg )[0] ) {
			return true;
		}
	}
	return false;
}

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		$can   = fn() => current_user_can( 'upload_files' );
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/files/accounts',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					// Only the administrator sees the accounts (and the server's details); others see the site's files only.
					'callback'            => fn() => rest_ensure_response( current_user_can( 'manage_options' ) ? array( 'accounts' => tawhed_file_accounts(), 'home' => tawhed_accounts_home(), 'ftp' => function_exists( 'ftp_connect' ) ) : array( 'accounts' => array() ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'callback'            => function ( WP_REST_Request $req ) {
						update_option( 'tawhed_file_accounts', tawhed_sanitize_accounts( (array) $req['accounts'] ), false );
						return rest_ensure_response( array( 'accounts' => tawhed_file_accounts() ) );
					},
				),
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/files/accounts/test',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$acc = tawhed_sanitize_accounts( array( (array) $req['account'] ) )[0] ?? null;
					if ( ! $acc ) {
						return new WP_Error( 'tawhed_files', 'بيانات ناقصة', array( 'status' => 400 ) );
					}
					// Tried as it would be saved, without saving it.
					$keep = get_option( 'tawhed_file_accounts', array() );
					add_filter( 'pre_option_tawhed_file_accounts', fn() => array( $acc ) );
					$fs = Tawhed_Files_FS::open( $acc['id'], tawhed_ftp_pass( $req ) );
					remove_all_filters( 'pre_option_tawhed_file_accounts' );
					unset( $keep );
					if ( is_wp_error( $fs ) ) {
						return $fs;
					}
					$l = $fs->listing( '' );
					return is_wp_error( $l ) ? $l : rest_ensure_response( array( 'ok' => true, 'folders' => count( $l[0] ), 'files' => count( $l[1] ) ) );
				},
			)
		);
		// GET files/space?root= → { free, total, used, how } (see Tawhed_Files_FS::space).
		register_rest_route(
			'tawhed/v1',
			'/files/space',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$fs = tawhed_files_fs( $req );
					return is_wp_error( $fs ) ? $fs : rest_ensure_response( $fs->space() );
				},
			)
		);
		$op = function ( $name, $fn ) use ( $can ) {
			register_rest_route(
				'tawhed/v1',
				'/files/' . $name,
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'callback'            => function ( WP_REST_Request $req ) use ( $fn ) {
						$fs = tawhed_files_fs( $req );
						if ( is_wp_error( $fs ) ) {
							return $fs;
						}
						if ( ! tawhed_files_can( (string) $req['root'], 'change' ) ) {
							return new WP_Error( 'tawhed_files', 'تغيير الملفات وحذفها للمحررين والمدير فقط', array( 'status' => 403 ) );
						}
						$path = tawhed_safe_rel( (string) $req['path'] );
						if ( '' === $path ) {
							return new WP_Error( 'tawhed_files', 'لا يمكن تغيير المجلد الرئيسي للحساب', array( 'status' => 400 ) );
						}
						if ( ! $fs->exists( $path ) ) {
							return new WP_Error( 'tawhed_files', 'الملف أو المجلد غير موجود', array( 'status' => 404 ) );
						}
						// Program files (and folders holding them) are never renamed, moved or deleted from here.
						$dir = $fs->is_dir( $path );
						if ( ( ! $dir && ! tawhed_account_ext_ok( basename( $path ) ) ) || ( $dir && $fs->holds_code( $path ) ) ) {
							return new WP_Error( 'tawhed_files', $dir ? 'هذا المجلد فيه ملفات برمجية، فلا يُغيَّر من هنا' : 'هذا النوع من الملفات لا يُغيَّر من هنا', array( 'status' => 403 ) );
						}
						return $fn( $fs, $path, $req );
					},
				)
			);
		};
		$op(
			'rename',
			function ( $fs, $path, $req ) {
				$name = tawhed_safe_name( (string) $req['name'] );
				$dir  = dirname( $path );
				$to   = ( '.' === $dir ? '' : $dir . '/' ) . $name;
				if ( '' === $name || ( ! $fs->is_dir( $path ) && ! tawhed_account_ext_ok( $name ) ) ) {
					return new WP_Error( 'tawhed_files', 'اسم غير صالح (ولا يُسمح بتغيير نوع الملف إلى نوع غير مسموح)', array( 'status' => 400 ) );
				}
				if ( $fs->exists( $to ) ) {
					return new WP_Error( 'tawhed_files', 'يوجد ملف أو مجلد بهذا الاسم', array( 'status' => 409 ) );
				}
				return tawhed_files_moved( $fs, $path, $to, $req, 'تعذّرت إعادة التسمية' );
			}
		);
		$op(
			'move',
			function ( $fs, $path, $req ) {
				$dest = tawhed_safe_rel( (string) $req['to'] );
				if ( ! $fs->is_dir( $dest ) ) {
					return new WP_Error( 'tawhed_files', 'المجلد المقصود غير موجود', array( 'status' => 404 ) );
				}
				if ( $fs->is_dir( $path ) && ( $dest === $path || 0 === strpos( $dest . '/', $path . '/' ) ) ) {
					return new WP_Error( 'tawhed_files', 'لا يُنقل مجلد إلى داخل نفسه', array( 'status' => 400 ) );
				}
				$to = ( '' !== $dest ? $dest . '/' : '' ) . basename( $path );
				if ( $fs->exists( $to ) ) {
					return new WP_Error( 'tawhed_files', 'يوجد في المجلد المقصود ملف أو مجلد بالاسم نفسه', array( 'status' => 409 ) );
				}
				return tawhed_files_moved( $fs, $path, $to, $req, 'تعذّر النقل' );
			}
		);
		$op(
			'delete',
			function ( $fs, $path, $req ) {
				// For good (no hidden trash: owner's request, 10 Dec 2026).
				$r = $fs->remove( $path );
				if ( 'code' === $r ) {
					return new WP_Error( 'tawhed_files', 'هذا المجلد فيه ملفات برمجية، فلا يُحذف من هنا', array( 'status' => 403 ) );
				}
				if ( true === $r ) {
					tawhed_files_library( (string) $req['root'], $path, null, false );
				}
				return true === $r ? rest_ensure_response( array( 'ok' => true ) ) : new WP_Error( 'tawhed_files', 'تعذّر الحذف', array( 'status' => 500 ) );
			}
		);
	}
);
