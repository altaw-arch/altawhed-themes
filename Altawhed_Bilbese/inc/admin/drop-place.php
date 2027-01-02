<?php
/**
 * «الملفات ← الرفع بالسحب» (owner, 2 Jan 2027): files of one sheikh or several are dropped together; for each one the site
 * says whose it is and the folder his files of that kind usually go to. Nothing is uploaded here: the person reviews and
 * changes what he likes (assets/admin/files-drop.js), then the files go through the usual upload (inc/admin/upload.php).
 *
 * Whose it is, the first that names one sheikh: the file's name, the folder it was dropped in, what is written inside the
 * sound file (artist, album, title: read by the browser), the series its title names. Two sheikhs in one name: both are
 * offered and the person chooses. On one sheikh's own site it is always his.
 *
 * The usual folder comes from the links of the items on the site: the folder that holds most of his single items of that
 * kind, else the one that holds his series; a known series goes to its own folder, a folder not known yet beside his series. A sheikh with nothing yet: the folder
 * chosen for him the first time is kept (option tawhed_usual_folders) and used from then on.
 *
 * POST tawhed/v1/files/place { root, files: [ { name, dir, artist, album, title } ] } → { rows, usual: { sheikh: { kind: [ root, folder, folder of his
 *      series ] } }, series }
 * POST tawhed/v1/files/usual { sheikh, kind, root, folder }
 */

defined( 'ABSPATH' ) || exit;

/** audio | video | pdf | other, from the name's end. */
function tawhed_place_kind( $name ) {
	$ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
	if ( in_array( $ext, array( 'mp3', 'm4a', 'aac', 'ogg', 'opus', 'wav' ), true ) ) {
		return 'audio';
	}
	return in_array( $ext, array( 'mp4', 'webm', 'mov' ), true ) ? 'video' : ( 'pdf' === $ext ? 'pdf' : 'other' );
}

/** A name or title as words to compare: no signs, no extension. */
function tawhed_place_words( $s ) {
	$s = preg_replace( '/\.[A-Za-z0-9]{1,5}$/', '', (string) $s );
	return tawhed_normalize_ar( trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', $s ) ) ) );
}

/** The sheikhs, ready to be looked for: [ id => [ full pattern, short pattern or '', Latin letters or '' ] ]. */
function tawhed_place_sheikhs() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out   = array();
	$terms = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
	foreach ( is_array( $terms ) ? $terms : array() as $t ) {
		$name = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		$w    = array_values( array_filter( explode( ' ', tawhed_place_words( $name . ' ' ) ), fn( $x ) => '' !== $x && ! in_array( $x, array( 'الشيخ', 'الدكتور', 'د', 'رحمه', 'الله', 'حفظه' ), true ) ) );
		if ( ! $w ) {
			continue;
		}
		// «عبد العال» and «عبدالعال» are one name; «للشيخ», «وأحمد» too. A name begins and ends at a word.
		$re = fn( $x ) => '/(?<![\p{L}\p{N}])[ولبك]?' . implode( '\s*', array_map( fn( $y ) => preg_quote( $y, '/' ), $x ) ) . '(?![\p{L}\p{N}])/u';
		// The first two words («أحمد سليمان» of «أحمد سليمان أيوب»); «محمد عبد» alone is nobody: one word more.
		$n   = in_array( $w[1] ?? '', array( 'عبد', 'ابو', 'ابي', 'ابن', 'بن' ), true ) ? 3 : 2;
		$lat = preg_replace( '/[^a-z0-9]/', '', strtolower( tawhed_latin_name( implode( ' ', $w ) ) ) );
		$out[ (int) $t->term_id ] = array( count( $w ) > 1 ? $re( $w ) : '', count( $w ) > $n ? $re( array_slice( $w, 0, $n ) ) : '', count( $w ) > 1 && strlen( $lat ) >= 8 ? $lat : '', implode( ' ', $w ) );
	}
	return $out;
}

/** The sheikhs named in a text: none, one, or several (then the person chooses). */
function tawhed_place_who( $text ) {
	$t = tawhed_place_words( $text );
	if ( '' === $t ) {
		return array();
	}
	$full  = array();
	$short = array();
	foreach ( tawhed_place_sheikhs() as $id => $s ) {
		if ( ( '' !== $s[0] && preg_match( $s[0], $t ) ) || $t === $s[3] ) {
			$full[ $id ] = str_replace( ' ', '', $s[3] );
		} elseif ( '' !== $s[1] && preg_match( $s[1], $t ) ) {
			$short[] = $id;
		}
	}
	if ( $full ) { // «أحمد سليمان» inside «أحمد سليمان أيوب»: the longer name is the one meant
		return array_keys( array_filter( $full, fn( $n ) => ! array_filter( $full, fn( $m ) => $m !== $n && false !== strpos( $m, $n ) ) ) );
	}
	if ( $short ) {
		return $short;
	}
	if ( ! preg_match( '/\p{Arabic}/u', $t ) ) {
		$l = preg_replace( '/[^a-z0-9]/', '', strtolower( $t ) );
		return array_keys( array_filter( tawhed_place_sheikhs(), fn( $s ) => '' !== $s[2] && false !== strpos( $l, $s[2] ) ) );
	}
	return array();
}

/** The series a title or a folder names: its term id (that sheikh's, when one is known), or 0. */
function tawhed_place_series( $text, $sheikh ) {
	static $by = null, $who = array();
	if ( null === $by ) {
		$by    = array();
		$who   = tawhed_admin_series_sheikhs();
		$terms = get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$by[ str_replace( ' ', '', tawhed_place_words( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) . ' ' ) ) ][] = (int) $t->term_id;
		}
	}
	$text  = trim( preg_replace( '/[_]+/', ' ', preg_replace( '/\.[A-Za-z0-9]{1,5}$/', '', (string) $text ) ) );
	$clean = function_exists( 'tawhed_clean_title' ) ? tawhed_clean_title( $text ) : $text;
	foreach ( array( $clean, $text ) as $x ) {
		$n = tawhed_title_series( $x );
		foreach ( array( $x, $n['name'] ?? '', $n['before'] ?? '', $n['after'] ?? '' ) as $name ) {
			$k    = str_replace( ' ', '', tawhed_place_words( $name . ' ' ) );
			$hits = '' !== $k ? ( $by[ $k ] ?? array() ) : array();
			if ( $sheikh ) {
				$hits = array_values( array_filter( $hits, fn( $id ) => in_array( (int) ( $who[ $id ][0] ?? 0 ), array( 0, (int) $sheikh ), true ) ) );
			}
			if ( 1 === count( $hits ) ) {
				return $hits[0];
			}
		}
	}
	return 0;
}

/**
 * Where the files on the site are: [ usual: [ sheikh => [ kind => [ root, folder ] ] ], series: [ series => [ kind => [ root,
 * folder ] ] ] ]. $root: the account open on the screen, taken when two accounts are the same folder.
 */
function tawhed_place_folders( $root ) {
	global $wpdb;
	$strip = fn( $u ) => rawurldecode( preg_replace( '#^https?://(?:www\.)?#i', '', (string) $u ) );
	$bases = array();
	foreach ( array_merge( array( '' ), current_user_can( 'manage_options' ) ? wp_list_pluck( tawhed_file_accounts(), 'id' ) : array() ) as $r ) {
		$b = $strip( untrailingslashit( tawhed_relink_account_url( $r, '' ) ) );
		if ( '' !== $b ) {
			$bases[] = array( (string) $r, $b . '/' );
		}
	}
	usort( $bases, fn( $a, $b ) => strlen( $b[1] ) <=> strlen( $a[1] ) ?: ( $b[0] === $root ) <=> ( $a[0] === $root ) );

	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$terms = array(); // item => [ sheikhs, series ]
	foreach ( (array) $wpdb->get_results( "SELECT r.object_id AS id, tt.term_id AS term, tt.taxonomy AS tax FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id WHERE tt.taxonomy IN ('tawhed_sheikh','tawhed_series')" ) as $r ) {
		$terms[ (int) $r->id ][ 'tawhed_sheikh' === $r->tax ? 0 : 1 ][] = (int) $r->term;
	}
	$links = (array) $wpdb->get_results( "SELECT m.post_id AS id, m.meta_key AS k, m.meta_value AS v FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type LIKE 'tawhed\\_%' AND p.post_status IN ('publish','draft','pending','future','private') AND m.meta_key IN ('tawhed_media_url','tawhed_alt_url','tawhed_attachments') AND m.meta_value <> ''" );
	// phpcs:enable
	$n = array(); // sheikh => kind => root => [ single => [ folder => n ], parent => [ … ] ]
	$m = array(); // series => kind => "root|folder" => n
	foreach ( $links as $l ) {
		$urls = 'tawhed_attachments' === $l->k ? wp_list_pluck( array_filter( (array) maybe_unserialize( $l->v ), 'is_array' ), 'url' ) : array( $l->v );
		foreach ( $urls as $u ) {
			$u = preg_replace( '/[?#].*$/', '', (string) $u );
			if ( ! preg_match( '#^https?://#i', $u ) ) {
				continue;
			}
			$u    = $strip( $u );
			$kind = tawhed_place_kind( $u );
			foreach ( $bases as $b ) {
				if ( 0 !== strpos( $u, $b[1] ) ) {
					continue;
				}
				$dir = dirname( tawhed_safe_rel( substr( $u, strlen( $b[1] ) ) ) );
				$dir = '.' === $dir ? '' : $dir;
				if ( tawhed_rel_hidden( $dir ) ) {
					break;
				}
				$of = $terms[ (int) $l->id ] ?? array();
				foreach ( $of[1] ?? array() as $s ) {
					$m[ $s ][ $kind ][ $b[0] . '|' . $dir ] = ( $m[ $s ][ $kind ][ $b[0] . '|' . $dir ] ?? 0 ) + 1;
				}
				$where = empty( $of[1] ) ? 'single' : 'parent';
				$at    = empty( $of[1] ) ? $dir : ( '.' === dirname( $dir ) ? '' : dirname( $dir ) ); // a series' folder is its own: the one above it
				foreach ( $of[0] ?? array() as $s ) {
					$n[ $s ][ $kind ][ $b[0] ][ $where ][ $at ] = ( $n[ $s ][ $kind ][ $b[0] ][ $where ][ $at ] ?? 0 ) + 1;
				}
				break;
			}
		}
	}
	$usual = array();
	$kept  = get_option( 'tawhed_usual_folders', array() );
	foreach ( is_array( $kept ) ? $kept : array() as $s => $kinds ) {
		foreach ( (array) $kinds as $kind => $x ) {
			if ( is_array( $x ) && in_array( (string) ( $x[0] ?? '' ), array_column( $bases, 0 ), true ) ) {
				$usual[ (int) $s ][ $kind ] = array( (string) $x[0], (string) ( $x[1] ?? '' ), '' );
			}
		}
	}
	foreach ( $n as $s => $kinds ) {
		foreach ( $kinds as $kind => $roots ) {
			uasort( $roots, fn( $a, $b ) => array_sum( array_map( 'array_sum', $b ) ) <=> array_sum( array_map( 'array_sum', $a ) ) );
			$r    = (string) array_key_first( $roots );
			$dirs = $roots[ $r ]['single'] ?? $roots[ $r ]['parent'];
			arsort( $dirs );
			$dir = (string) array_key_first( $dirs );
			if ( '' !== $dir ) { // the account's own first folder is nobody's: asked for
				$above = $roots[ $r ]['parent'] ?? array();
				arsort( $above );
				$usual[ $s ][ $kind ] = array( $r, $dir, (string) array_key_first( $above ) ); // and where his series' folders are
			}
		}
	}
	$series = array();
	foreach ( $m as $s => $kinds ) {
		foreach ( $kinds as $kind => $at ) {
			arsort( $at );
			$x = explode( '|', (string) array_key_first( $at ), 2 );
			if ( '' !== $x[1] ) {
				$series[ $s ][ $kind ] = $x;
			}
		}
	}
	return array( $usual, $series );
}

/** One dropped file: whose, how it was known, its series, the folders it came in that are kept, and its Latin names. */
function tawhed_place_one( $f, $only, $types ) {
	$s    = fn( $k ) => mb_substr( is_scalar( $f[ $k ] ?? '' ) ? trim( wp_strip_all_tags( (string) ( $f[ $k ] ?? '' ) ) ) : '', 0, 300 );
	$name = tawhed_safe_name( $s( 'name' ) );
	$dirs = array_filter( explode( '/', tawhed_safe_rel( $s( 'dir' ) ) ), fn( $d ) => '' !== $d );
	$ask  = array();
	$who  = $only;
	$why  = $only ? 'one' : '';
	$try  = array( array( 'name', $name ) );
	foreach ( array_reverse( $dirs ) as $d ) {
		$try[] = array( 'folder', $d );
	}
	foreach ( array( 'artist', 'album', 'title' ) as $k ) {
		$try[] = array( 'tags', $s( $k ) );
	}
	foreach ( $try as $x ) {
		if ( $who ) {
			break;
		}
		$got = tawhed_place_who( $x[1] );
		$got = $ask && $got ? array_values( array_intersect( $ask, $got ) ) : $got;
		if ( 1 === count( $got ) ) {
			$who = (int) $got[0];
			$why = $x[0];
		} elseif ( $got ) {
			$ask = $got;
		}
	}
	$series = 0;
	foreach ( array_merge( array( $name ), array_reverse( $dirs ), array( $s( 'album' ), $s( 'title' ) ) ) as $x ) {
		$series = $series ?: ( '' !== $x ? tawhed_place_series( $x, $who ) : 0 );
	}
	if ( $series && ! $who ) {
		$of = (int) ( tawhed_admin_series_sheikhs_once()[ $series ][0] ?? 0 );
		if ( $of && ( ! $ask || in_array( $of, $ask, true ) ) ) {
			$who = $of;
			$why = 'series';
		}
	}
	// The folders it was dropped in, kept inside the usual one: not the sheikh's own («الشيخ فلان/…»).
	$sub = implode( '/', array_filter( $dirs, fn( $d ) => ! tawhed_place_who( $d ) ) );
	$lat = fn( $p ) => '' === $p ? '' : implode( '/', array_map( 'tawhed_latin_name', explode( '/', $p ) ) );
	$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
	return array(
		'sheikh' => (int) $who,
		'why'    => $why,
		'maybe'  => $who ? array() : array_values( $ask ),
		'series' => $series,
		'kind'   => tawhed_place_kind( $name ),
		'sub'    => $sub,
		'subLat' => $lat( $sub ),
		'lat'    => tawhed_latin_name( $name ), // its name in an account
		'latm'   => tawhed_latin_name( sanitize_file_name( $name ) ), // and in the site's media (upload.php)
		'okm'    => isset( $types[ $ext ] ),
		'ok'     => tawhed_account_ext_ok( $name ),
	);
}

function tawhed_admin_series_sheikhs_once() {
	static $x = null;
	$x = $x ?? tawhed_admin_series_sheikhs();
	return $x;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'upload_files' );
		register_rest_route(
			'tawhed/v1',
			'/files/place',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$only  = tawhed_one() ? (int) tawhed_site_sheikh_id() : 0; // «هوية الموقع»
					$types = tawhed_upload_types();
					$rows  = array();
					foreach ( array_slice( (array) $req['files'], 0, 300 ) as $f ) {
						$rows[] = tawhed_place_one( (array) $f, $only, $types );
					}
					list( $usual, $series ) = tawhed_place_folders( is_scalar( $req['root'] ) ? (string) $req['root'] : '' );
					$names = array();
					foreach ( array_unique( array_filter( array_column( $rows, 'series' ) ) ) as $id ) {
						$t = get_term( $id, 'tawhed_series' );
						if ( $t instanceof WP_Term ) {
							$names[ $id ] = array( 'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ), 'sheikh' => (int) ( tawhed_admin_series_sheikhs_once()[ $id ][0] ?? 0 ), 'at' => (object) ( $series[ $id ] ?? array() ) );
						}
					}
					return rest_ensure_response( array( 'rows' => $rows, 'usual' => (object) $usual, 'series' => (object) $names ) );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/files/usual',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$s      = absint( $req['sheikh'] );
					$str    = fn( $k ) => is_scalar( $req[ $k ] ) ? (string) $req[ $k ] : '';
					$kind   = $str( 'kind' );
					$root   = $str( 'root' );
					$folder = mb_substr( tawhed_safe_rel( $str( 'folder' ) ), 0, 500 );
					if ( ! in_array( $kind, array( 'audio', 'video', 'pdf', 'other' ), true ) || ! term_exists( $s, 'tawhed_sheikh' ) || '' === $folder || tawhed_rel_hidden( $folder ) || ( '' !== $root && ! tawhed_file_account( $root ) ) ) {
						return new WP_Error( 'tawhed_files', 'بيانات غير صالحة', array( 'status' => 400 ) );
					}
					if ( ! tawhed_files_can( $root, 'read' ) ) {
						return new WP_Error( 'tawhed_files', 'ليس لك الوصول إلى هذا الحساب', array( 'status' => 403 ) );
					}
					$all = get_option( 'tawhed_usual_folders', array() );
					$all = is_array( $all ) ? $all : array();
					$all[ $s ][ $kind ] = array( $root, $folder );
					update_option( 'tawhed_usual_folders', $all, false );
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
);
