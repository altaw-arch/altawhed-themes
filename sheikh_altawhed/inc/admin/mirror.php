<?php
/**
 * «استيراد من موقع التوحيد» (owner's request, 11 Dec 2026): a sheikh's own site (sheikh_altawhed) holds the same items
 * as his page on altawhed.net (Altawhed_Bilbese), with the same links. Instead of publishing them again one by one:
 *
 *   altawhed.net   GET tawhed/v1/export?sheikh=<name>&page=N   (public: the published items of that sheikh, with the
 *                  fields any visitor sees — title, text, links, series and order, categories, date, duration, picture)
 *   sheikh's site  the «استيراد من موقع التوحيد» screen: its own sheikh (from «شيخ الموقع») is looked up there, the
 *                  items are compared with its own by their links, and those not published here are created (the
 *                  site's sheikh is given to each by inc/site-sheikh.php on saving), skipping anything already here.
 *
 * The same file in both themes; the screen is listed in the sheikh theme only.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_MIRROR_PER = 150;

/** A name as compared between the two sites: no diacritics, one form of alef/yaa/taa marbuta, no titles or spaces. */
function tawhed_mirror_norm( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', (string) $s );
	$s = strtr( $s, array( 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه' ) );
	$s = preg_replace( '/^\s*(?:فضيله\s+)?(?:الشيخ|الدكتور|الدكتوره|د)\s*[\/.]?\s*/u', '', $s );
	return preg_replace( '/[^\p{L}\p{N}]+/u', '', $s );
}

/** A media link as compared: no scheme, no «www.», decoded, no trailing slash. A YouTube video: «yt:ID». */
function tawhed_mirror_key( $url, $yt = '' ) {
	if ( $yt ) {
		return 'yt:' . $yt;
	}
	$u = (string) $url;
	if ( preg_match( '#(?:youtube\.com/(?:watch\?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})#', $u, $m ) ) {
		return 'yt:' . $m[1];
	}
	$u = rawurldecode( strtolower( preg_replace( '#^https?://(www\.)?#i', '', trim( $u ) ) ) );
	return '' === $u ? '' : 'u:' . rtrim( $u, '/' );
}

/* ------------------------------------------------------------------ altawhed.net: the export */

/** The fields an item carries from one site to the other. */
function tawhed_mirror_keys() {
	return array( 'tawhed_media_url', 'tawhed_media_kind', 'tawhed_youtube_id', 'tawhed_alt_url', 'tawhed_alt_on', 'tawhed_is_short', 'tawhed_series_order', 'tawhed_duration', 'tawhed_surah', 'tawhed_surahs', 'tawhed_rec_kind', 'tawhed_riwaya', 'tawhed_author', 'tawhed_publisher', 'tawhed_year', 'tawhed_pages', 'tawhed_file_size', 'tawhed_issue', 'tawhed_hmonth', 'tawhed_question', 'tawhed_attachments', 'tawhed_khatma', 'tawhed_preview', 'tawhed_preview_ro' ); // the last three: 12 Dec 2026 (a copied book kept its download button)
}

/** The names of an item's terms in a taxonomy ([] when none, or the taxonomy is not there). */
function tawhed_mirror_term_names( $post, $tax ) {
	$t = taxonomy_exists( $tax ) ? get_the_terms( $post, $tax ) : array();
	return is_array( $t ) ? array_values( array_map( fn( $x ) => html_entity_decode( $x->name, ENT_QUOTES, 'UTF-8' ), $t ) ) : array();
}

/** The published items of one sheikh, a page at a time: [ total, items ]. */
function tawhed_mirror_export( $term, $page ) {
	$types = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$types[ $s['type'] ] = $key;
	}
	$q     = new WP_Query(
		array(
			'post_type'      => array_keys( $types ),
			'post_status'    => 'publish',
			'has_password'   => false, // a post behind a password is not given out
			'posts_per_page' => TAWHED_MIRROR_PER,
			'paged'          => max( 1, (int) $page ),
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => array( array( 'taxonomy' => 'tawhed_sheikh', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$sections = tawhed_sections();
	$keys     = tawhed_mirror_keys();
	$items    = array();
	foreach ( $q->posts as $p ) {
		$key  = $types[ $p->post_type ];
		$meta = array();
		foreach ( $keys as $k ) {
			$v = get_post_meta( $p->ID, $k, true );
			if ( '' !== $v && null !== $v && array() !== $v ) {
				$meta[ $k ] = $v;
			}
		}
		$cat     = $sections[ $key ]['cat'][0] ?? '';
		$items[] = array(
			'key'    => $key,
			'id'     => $p->ID,
			'title'  => (string) $p->post_title, // as stored (its entities kept: «&lt;» stays text)
			'date'   => $p->post_date,
			'text'   => (string) $p->post_content,
			'meta'   => $meta,
			'series' => tawhed_mirror_term_names( $p, 'tawhed_series' ),
			'cats'   => $cat ? tawhed_mirror_term_names( $p, $cat ) : array(),
			'image'  => (string) get_the_post_thumbnail_url( $p, 'full' ),
			'link'   => (string) get_permalink( $p ),
		);
	}
	return array( (int) $q->found_posts, $items );
}

/* ------------------------------------------------------------------ the sheikh's site: compare and import */

/** What this site has already: keys of its items' links, and type|title for items without a link. */
function tawhed_mirror_have() {
	global $wpdb;
	$have = array();
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$rows = $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_title, m1.meta_value AS url, m2.meta_value AS yt FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m1 ON m1.post_id = p.ID AND m1.meta_key = 'tawhed_media_url' LEFT JOIN {$wpdb->postmeta} m2 ON m2.post_id = p.ID AND m2.meta_key = 'tawhed_youtube_id' WHERE p.post_type LIKE 'tawhed\\_%' AND p.post_status NOT IN ('trash','auto-draft','inherit')" );
	// phpcs:enable
	foreach ( (array) $rows as $r ) {
		$k = tawhed_mirror_key( (string) $r->url, (string) $r->yt );
		if ( '' !== $k ) {
			$have[ $k ] = (int) $r->ID;
		}
		$have[ 't:' . $r->post_type . '|' . tawhed_mirror_norm( $r->post_title ) ] = (int) $r->ID;
	}
	return $have;
}

/** Is a remote item here already? → the local id, or 0. */
function tawhed_mirror_found( $x, $have ) {
	$type = tawhed_sections()[ is_string( $x['key'] ?? null ) ? $x['key'] : '' ]['type'] ?? '';
	$k    = tawhed_mirror_key( $x['meta']['tawhed_media_url'] ?? '', $x['meta']['tawhed_youtube_id'] ?? '' );
	if ( '' !== $k && isset( $have[ $k ] ) ) {
		return $have[ $k ];
	}
	if ( '' === $k ) { // an article or a consultation: by its title
		return $have[ 't:' . $type . '|' . tawhed_mirror_norm( $x['title'] ) ] ?? 0;
	}
	return 0;
}

/** One remote item created here. → the new id or WP_Error. */
function tawhed_mirror_create( $x, $with_image, $src_host = '' ) {
	$s = tawhed_sections()[ is_string( $x['key'] ?? null ) ? $x['key'] : '' ] ?? null;
	if ( ! $s ) {
		return new WP_Error( 'tawhed_mirror', 'قسم غير موجود في هذا القالب' );
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => $s['type'],
				'post_status'  => 'draft', // published at the end, when everything is in place
				'post_title'   => wp_kses( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', array() ), // as stored there, tags removed
				'post_content' => wp_kses_post( is_scalar( $x['text'] ?? '' ) ? (string) ( $x['text'] ?? '' ) : '' ),
				'post_date'    => preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string) ( is_scalar( $x['date'] ?? '' ) ? $x['date'] ?? '' : '' ) ) ? $x['date'] : current_time( 'mysql' ),
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	// The fields, each through its own registered cleaning (inc/content-model.php).
	$meta = is_array( $x['meta'] ?? null ) ? $x['meta'] : array();
	foreach ( tawhed_mirror_keys() as $k ) {
		if ( ! isset( $meta[ $k ] ) || ! registered_meta_key_exists( 'post', $k, $s['type'] ) ) {
			continue;
		}
		$v = $meta[ $k ];
		if ( 'tawhed_attachments' === $k ) { // a list of { title, url }, both text
			$v = is_array( $v ) ? array_values( array_filter( array_map( fn( $a ) => is_array( $a ) && is_scalar( $a['url'] ?? null ) ? array( 'title' => is_scalar( $a['title'] ?? null ) ? (string) $a['title'] : '', 'url' => (string) $a['url'] ) : null, $v ) ) ) : array();
		} elseif ( ! is_scalar( $v ) ) {
			continue;
		}
		update_post_meta( $id, $k, wp_slash( $v ) );
	}
	// Its series and categories by name, made here when missing.
	$terms = function ( $names, $tax ) use ( $id ) {
		$ids = array();
		foreach ( (array) $names as $n ) {
			$n = sanitize_text_field( (string) $n );
			if ( '' === $n || mb_strlen( $n ) > 190 || ! taxonomy_exists( $tax ) ) {
				continue;
			}
			$t = term_exists( $n, $tax );
			if ( ! $t ) {
				$t = wp_insert_term( $n, $tax );
			}
			if ( ! is_wp_error( $t ) && $t ) {
				$ids[] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
			}
		}
		if ( $ids ) {
			wp_set_object_terms( $id, $ids, $tax );
		}
	};
	if ( in_array( 'tawhed_series', get_object_taxonomies( $s['type'] ), true ) ) {
		$terms( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'tawhed_series' );
	}
	if ( ! empty( $s['cat'][0] ) ) {
		$terms( is_array( $x['cats'] ?? null ) ? $x['cats'] : array(), $s['cat'][0] );
	}
	// Its picture, brought here (a picture only).
	$img_url = is_scalar( $x['image'] ?? null ) ? (string) $x['image'] : '';
	$img_ok  = '' !== $img_url && preg_match( '#^https?://#i', $img_url ) && preg_match( '/\.(jpe?g|png|webp|gif)$/i', (string) wp_parse_url( $img_url, PHP_URL_PATH ) )
		&& ( ! function_exists( 'tawhed_xfer_url_ok' ) || tawhed_xfer_url_ok( $img_url ) )
		&& ( '' === $src_host || strtolower( (string) wp_parse_url( $img_url, PHP_URL_HOST ) ) === $src_host );
	if ( $with_image && $img_ok ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$img = media_sideload_image( $img_url, $id, null, 'id' );
		if ( ! is_wp_error( $img ) ) {
			set_post_thumbnail( $id, $img );
		}
	}
	wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'edit_date' => true ) ); // edit_date: its own date stays (a draft's is reset to now)
	return $id;
}

/** The last scan of this person, in a protected folder of this hosting (an hour): kept, or read back. */
function tawhed_mirror_file() {
	return tawhed_upload_tmp_dir() . '/mirror-' . get_current_user_id() . '-' . substr( wp_hash( 'mirror' . get_current_user_id() ), 0, 12 ) . '.json';
}
function tawhed_mirror_keep( $data ) {
	return false !== file_put_contents( tawhed_mirror_file(), wp_json_encode( $data ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
function tawhed_mirror_kept() {
	$f = tawhed_mirror_file();
	if ( ! is_file( $f ) || filemtime( $f ) < time() - HOUR_IN_SECONDS ) {
		return array();
	}
	$d = json_decode( (string) file_get_contents( $f ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return is_array( $d ) ? $d : array();
}

/** The source's address as saved (altawhed.net unless changed). */
function tawhed_mirror_source() {
	return (string) get_option( 'tawhed_mirror_source', 'https://altawhed.net/' );
}

add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 0 === strpos( (string) $post->post_type, 'tawhed_' ) && ( 'publish' === $new || 'publish' === $old ) ) {
			update_option( 'tawhed_export_rev', uniqid( '', true ), false );
		}
	},
	10,
	3
);

/* ------------------------------------------------------------------ REST */

add_action(
	'rest_api_init',
	function () {
		// altawhed.net: one sheikh's published items (what the site shows anyone anyway). Kept 10 minutes.
		register_rest_route(
			'tawhed/v1',
			'/export',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					$want = tawhed_mirror_norm( (string) $req['sheikh'] );
					$page = max( 1, min( 100, (int) $req['page'] ) );
					if ( '' === $want ) {
						return new WP_Error( 'tawhed_mirror', 'اسم الشيخ مطلوب', array( 'status' => 400 ) );
					}
					$key = 'tawhed_export_' . md5( $want . '|' . $page . '|' . get_option( 'tawhed_export_rev', '' ) );
					$hit = get_transient( $key );
					if ( is_array( $hit ) ) {
						return rest_ensure_response( $hit );
					}
					if ( function_exists( 'tawhed_rate_ok' ) && ! tawhed_rate_ok( 'export', 300 ) ) {
						return new WP_Error( 'tawhed_mirror_busy', 'طلبات كثيرة، حاول بعد قليل', array( 'status' => 429 ) );
					}
					// The names of the site's sheikhs, read once until the content changes (not every unknown name).
					$nkey  = 'tawhed_export_names_' . md5( (string) get_option( 'tawhed_export_rev', '' ) );
					$names = get_transient( $nkey );
					if ( ! is_array( $names ) ) {
						$names = array();
						foreach ( get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
							$names[ tawhed_mirror_norm( $t->name ) ] = $names[ tawhed_mirror_norm( $t->name ) ] ?? (int) $t->term_id;
						}
						set_transient( $nkey, $names, DAY_IN_SECONDS );
					}
					$term = isset( $names[ $want ] ) ? get_term( $names[ $want ], 'tawhed_sheikh' ) : null;
					if ( ! $term || is_wp_error( $term ) ) {
						return new WP_Error( 'tawhed_mirror_nosheikh', 'لا يوجد شيخ بهذا الاسم في الموقع', array( 'status' => 404 ) );
					}
					list( $total, $items ) = tawhed_mirror_export( $term, $page );
					$out                   = array( 'sheikh' => function_exists( 'tawhed_sheikh_fullname' ) ? tawhed_sheikh_fullname( $term ) : $term->name, 'total' => $total, 'page' => $page, 'more' => $page * TAWHED_MIRROR_PER < $total, 'items' => $items );
					set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
					return rest_ensure_response( $out );
				},
			)
		);

		if ( ! function_exists( 'tawhed_site_sheikh_id' ) ) {
			return; // the import is for a sheikh's own site
		}
		$admin = fn() => current_user_can( 'manage_options' );
		// The comparison: every item of this site's sheikh there, and whether it is here.
		register_rest_route(
			'tawhed/v1',
			'/mirror/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$src = esc_url_raw( trim( (string) $req['source'] ) ?: tawhed_mirror_source() );
					if ( ! preg_match( '#^https?://#i', $src ) ) {
						return new WP_Error( 'tawhed_mirror', 'عنوان الموقع غير صالح', array( 'status' => 400 ) );
					}
					update_option( 'tawhed_mirror_source', $src, false );
					$sid  = tawhed_site_sheikh_id();
					$term = $sid ? get_term( $sid, 'tawhed_sheikh' ) : null;
					if ( ! $term || is_wp_error( $term ) ) {
						return new WP_Error( 'tawhed_mirror', 'لم يُحدَّد شيخ هذا الموقع بعد («هوية الموقع» ← شيخ الموقع)', array( 'status' => 400 ) );
					}
					if ( function_exists( 'set_time_limit' ) ) {
						@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					}
					$get   = function_exists( 'tawhed_xfer_get' ) ? 'tawhed_xfer_get' : fn( $u, $a ) => wp_safe_remote_get( $u, $a );
					$items = array();
					$name  = '';
					for ( $page = 1; $page <= 30; $page++ ) {
						$res  = call_user_func( $get, trailingslashit( $src ) . '?rest_route=' . rawurlencode( '/tawhed/v1/export' ) . '&sheikh=' . rawurlencode( $term->name ) . '&page=' . $page, array( 'timeout' => 20, 'limit_response_size' => 30 * MB_IN_BYTES ) );
						$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
						$j    = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
						if ( 404 === $code && is_array( $j ) && 'tawhed_mirror_nosheikh' === ( $j['code'] ?? '' ) ) {
							return new WP_Error( 'tawhed_mirror', 'لم يُعثر في ' . $src . ' على شيخ باسم «' . $term->name . '». تأكد أن الاسم مكتوب هنا كما هو هناك.', array( 'status' => 404 ) );
						}
						if ( ! is_array( $j ) || ! isset( $j['items'] ) ) {
							return new WP_Error( 'tawhed_mirror', is_wp_error( $res ) ? 'تعذّر الوصول إلى ' . $src . ': ' . $res->get_error_message() : 'الموقع لا يعطي المواد بعد: ثبّت عليه آخر نسخة من قالب بلبيس أولًا.', array( 'status' => 502 ) );
						}
						$name  = (string) ( $j['sheikh'] ?? '' );
						$items = array_merge( $items, array_values( array_filter( (array) $j['items'], 'is_array' ) ) );
						if ( empty( $j['more'] ) ) {
							break;
						}
					}
					// Kept for the import (an hour, for this person): the import takes items from here, never from the browser.
					if ( ! tawhed_mirror_keep( array( 'host' => strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) ), 'at' => time(), 'items' => $items ) ) ) {
						return new WP_Error( 'tawhed_mirror', 'تعذّر حفظ نتيجة المقارنة على الاستضافة (مساحتها؟)', array( 'status' => 507 ) );
					}
					$have     = tawhed_mirror_have();
					$sections = tawhed_sections();
					$out      = array();
					foreach ( $items as $i => $x ) {
						$out[] = array(
							'i'      => $i,
							'key'    => is_string( $x['key'] ?? null ) ? $x['key'] : '',
							'ok'     => is_string( $x['key'] ?? null ) && isset( $sections[ $x['key'] ] ),
							'title'  => html_entity_decode( (string) ( $x['title'] ?? '' ), ENT_QUOTES, 'UTF-8' ), // text (the screen escapes it)
							'date'   => substr( (string) ( $x['date'] ?? '' ), 0, 10 ),
							'series' => implode( '، ', (array) ( $x['series'] ?? array() ) ),
							'here'   => tawhed_mirror_found( $x, $have ),
							'link'   => esc_url_raw( (string) ( $x['link'] ?? '' ) ),
						);
					}
					return rest_ensure_response( array( 'sheikh' => $name ?: $term->name, 'source' => $src, 'items' => $out ) );
				},
			)
		);
		// The import: some items at a time, by their place in the scan.
		register_rest_route(
			'tawhed/v1',
			'/mirror/import',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					$kept  = tawhed_mirror_kept();
					$items = $kept['items'] ?? null;
					if ( ! is_array( $items ) ) {
						return new WP_Error( 'tawhed_mirror', 'انتهت مدة المقارنة، فاضغط «مقارنة» مرة أخرى', array( 'status' => 409 ) );
					}
					if ( function_exists( 'set_time_limit' ) ) {
						@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					}
					$have = tawhed_mirror_have();
					$out  = array();
					foreach ( array_slice( array_map( 'intval', (array) $req['ids'] ), 0, 10 ) as $i ) {
						if ( ! isset( $items[ $i ] ) ) {
							continue;
						}
						$found = tawhed_mirror_found( $items[ $i ], $have );
						if ( $found ) {
							$out[] = array( 'i' => $i, 'id' => $found, 'skipped' => true );
							continue;
						}
						$r = tawhed_mirror_create( $items[ $i ], ! empty( $req['images'] ), (string) ( $kept['host'] ?? '' ) );
						if ( is_wp_error( $r ) ) {
							$out[] = array( 'i' => $i, 'error' => $r->get_error_message() );
						} else {
							$out[] = array( 'i' => $i, 'id' => $r, 'edit' => get_edit_post_link( $r, 'raw' ) );
							$have  = tawhed_mirror_have(); // the next of the same link is not made twice
						}
					}
					return rest_ensure_response( array( 'items' => $out ) );
				},
			)
		);
	}
);

/* ------------------------------------------------------------------ the dashboard screen (sheikh theme) */

function tawhed_manage_data_mirror() {
	$sid  = function_exists( 'tawhed_site_sheikh_id' ) ? tawhed_site_sheikh_id() : 0;
	$term = $sid ? get_term( $sid, 'tawhed_sheikh' ) : null;
	$secs = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$secs[ $k ] = array( $s['plural'], $s['ti'] ?? 'ti-file' );
	}
	return array(
		'source'   => tawhed_mirror_source(),
		'sheikh'   => $term && ! is_wp_error( $term ) ? ( function_exists( 'tawhed_sheikh_fullname' ) ? tawhed_sheikh_fullname( $term ) : $term->name ) : '',
		'sections' => $secs,
	);
}
