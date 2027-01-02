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
 * The other way too (27 Dec 2026): altawhed.net's «مواقع المشايخ» lists what a sheikh published on his own site and is not
 * here, by the same comparison. What is added by itself, and the comparison: inc/admin/sync.php.
 *
 * The same file in both themes.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_MIRROR_PER   = 150;
const TAWHED_MIRROR_LIGHT = 1000; // items in a page of the light list (no text, no picture)

/** A name as compared between the two sites: no diacritics, one form of alef/yaa/taa marbuta, no titles or spaces. */
function tawhed_mirror_norm( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', (string) $s );
	$s = strtr( $s, array( 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه' ) );
	$s = preg_replace( '/^\s*(?:فضيله\s+)?(?:الشيخ|الدكتور|الدكتوره|د)\s*[\/.]?\s*/u', '', $s );
	return preg_replace( '/[^\p{L}\p{N}]+/u', '', $s );
}

/** A sheikh's name as compared: without his titles, however many («الشيخ الدكتور/»), nor the marks that are not seen (29 Dec 2026). */
function tawhed_mirror_name( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' );
	$s = trim( preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}\p{Cf}]/u', '', $s ) );
	$s = preg_replace( '/^(?:(?:فضيلة|الشيخ|الدكتور|الدكتورة|الأستاذ|أ\s*\.?\s*د|د|أ|الشيخ\s*د)(?:\s*[\/.:]\s*|\s+))+/u', '', $s );
	return tawhed_mirror_norm( $s );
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
	return (array) apply_filters( 'tawhed_mirror_keys', array( 'tawhed_media_url', 'tawhed_media_kind', 'tawhed_youtube_id', 'tawhed_alt_url', 'tawhed_alt_on', 'tawhed_is_short', 'tawhed_series_order', 'tawhed_duration', 'tawhed_surah', 'tawhed_surahs', 'tawhed_rec_kind', 'tawhed_riwaya', 'tawhed_author', 'tawhed_publisher', 'tawhed_year', 'tawhed_pages', 'tawhed_file_size', 'tawhed_issue', 'tawhed_hmonth', 'tawhed_question', 'tawhed_attachments', 'tawhed_khatma', 'tawhed_preview', 'tawhed_preview_ro' ) ); // the last three: 12 Dec 2026 (a copied book kept its download button)
}

/** The names of an item's terms in a taxonomy ([] when none, or the taxonomy is not there). */
function tawhed_mirror_term_names( $post, $tax ) {
	$t = taxonomy_exists( $tax ) ? get_the_terms( $post, $tax ) : array();
	return is_array( $t ) ? array_values( array_map( fn( $x ) => html_entity_decode( $x->name, ENT_QUOTES, 'UTF-8' ), $t ) ) : array();
}

/** The sheikh the other site asks for: by his number here when it knows it, else by his name. */
function tawhed_mirror_term( $name, $sid = 0 ) {
	if ( $sid ) {
		$t = get_term( (int) $sid, 'tawhed_sheikh' );
		if ( $t && ! is_wp_error( $t ) ) {
			return $t;
		}
	}
	$want = tawhed_mirror_name( $name );
	if ( '' === $want ) {
		return new WP_Error( 'tawhed_mirror', 'اسم الشيخ مطلوب', array( 'status' => 400 ) );
	}
	// The names of the site's sheikhs, read once until the content changes (not every unknown name).
	$nkey  = 'tawhed_export_names_' . md5( (string) get_option( 'tawhed_export_rev', '' ) );
	$names = get_transient( $nkey );
	if ( ! is_array( $names ) || ! isset( $names[ $want ] ) ) {
		$fresh = array();
		foreach ( get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
			$fresh[ tawhed_mirror_name( $t->name ) ] = $fresh[ tawhed_mirror_name( $t->name ) ] ?? (int) $t->term_id;
		}
		if ( $fresh !== $names ) { // a sheikh added or renamed since
			set_transient( $nkey, $fresh, DAY_IN_SECONDS );
		}
		$names = $fresh;
	}
	$term = isset( $names[ $want ] ) ? get_term( $names[ $want ], 'tawhed_sheikh' ) : null;
	return $term && ! is_wp_error( $term ) ? $term : new WP_Error( 'tawhed_mirror_nosheikh', 'لا يوجد شيخ بهذا الاسم في الموقع', array( 'status' => 404 ) );
}

/**
 * The published items of one sheikh, a page at a time: [ total, items ].
 *
 * @param array $o ids (only these) · light (enough to compare and choose: no text, no picture, 1000 a page)
 */
function tawhed_mirror_export( $term, $page, $o = array() ) {
	$light = ! empty( $o['light'] );
	$types = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$types[ $s['type'] ] = $key;
	}
	$args = array(
		'post_type'      => array_keys( $types ),
		'post_status'    => 'publish',
		'has_password'   => false, // a post behind a password is not given out
		'posts_per_page' => $light ? TAWHED_MIRROR_LIGHT : TAWHED_MIRROR_PER,
		'paged'          => max( 1, (int) $page ),
		'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ), // the ID too: of the same moment, none twice and none missed between pages
		'tax_query'      => array( array( 'taxonomy' => 'tawhed_sheikh', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	);
	if ( isset( $o['ids'] ) ) {
		$args['post__in'] = $o['ids'] ? array_map( 'intval', $o['ids'] ) : array( 0 ); // an empty list means every item to WordPress
	}
	$q        = new WP_Query( $args );
	$sections = tawhed_sections();
	$keys     = $light ? array( 'tawhed_media_url', 'tawhed_youtube_id', 'tawhed_duration', 'tawhed_series_order' ) : tawhed_mirror_keys();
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
		$item = array(
			'key'    => $key,
			'id'     => $p->ID,
			'title'  => (string) $p->post_title, // as stored (its entities kept: «&lt;» stays text)
			'date'   => $p->post_date,
			'meta'   => $meta,
			'series' => tawhed_mirror_term_names( $p, 'tawhed_series' ),
			'cats'   => $cat ? tawhed_mirror_term_names( $p, $cat ) : array(),
			'link'   => (string) get_permalink( $p ),
			'src'    => array_values( array_filter( get_post_meta( $p->ID, '_tawhed_src' ), 'is_string' ) ), // the same item on the other site, where it is known
		);
		if ( ! $light ) {
			$item['text']  = (string) $p->post_content;
			$item['image'] = (string) get_the_post_thumbnail_url( $p, 'full' );
			// Its series whole (29 Dec 2026): before, their names alone.
			$item['series_info'] = array();
			$ser                 = taxonomy_exists( 'tawhed_series' ) ? get_the_terms( $p, 'tawhed_series' ) : array();
			foreach ( is_array( $ser ) ? $ser : array() as $st ) {
				$item['series_info'][] = array(
					'name'  => html_entity_decode( $st->name, ENT_QUOTES, 'UTF-8' ),
					'desc'  => (string) $st->description,
					'image' => (string) get_term_meta( $st->term_id, 'tawhed_image', true ),
					'topic' => (string) get_term_meta( $st->term_id, 'tawhed_topic', true ),
				);
			}
		}
		$items[] = $item;
	}
	return array( (int) $q->found_posts, $items );
}

/* ------------------------------------------------------------------ the sheikh's site: compare and import */

/** The sheikh whose items are added: the one chosen, else the site's own. */
function tawhed_mirror_sheikh( $sheikh ) {
	return (int) $sheikh ?: ( function_exists( 'tawhed_site_sheikh_id' ) ? (int) tawhed_site_sheikh_id() : 0 );
}

/**
 * The series here that items of a sheikh join, by the names they have on the other site (owner, 29 Dec 2026).
 * → key of the name => [ id (0: to be made), name, other (the sheikh of a series of that name that is not his), items ].
 *
 * His own series of that name, else one with no sheikh's lessons yet; another sheikh's is never joined.
 * items: [ [ id, type, order, title compared ] ]
 */
function tawhed_mirror_series( $names, $sheikh ) {
	global $wpdb;
	$out = array();
	foreach ( $names as $n ) {
		$n = is_scalar( $n ) ? sanitize_text_field( (string) $n ) : '';
		if ( '' !== $n && mb_strlen( $n ) <= 190 && '' !== tawhed_fs_key( $n ) ) {
			$out += array( tawhed_fs_key( $n ) => array( 'id' => 0, 'name' => $n, 'other' => 0, 'items' => array() ) );
		}
	}
	$near = array();
	foreach ( $out ? (array) get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) ) : array() as $t ) {
		$k = $t instanceof WP_Term ? tawhed_fs_key( $t->name ) : '';
		if ( isset( $out[ $k ] ) ) {
			$near[ $t->term_id ] = array( $k, html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) );
		}
	}
	if ( ! $near ) {
		return $out;
	}
	$in   = implode( ',', array_map( 'intval', array_keys( $near ) ) );
	$from = "FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id AND t.taxonomy = 'tawhed_series' AND t.term_id IN ($in) JOIN {$wpdb->posts} p ON p.ID = r.object_id AND p.post_status NOT IN ('trash','auto-draft')";
	$who  = array();
	// phpcs:disable WordPress.DB.PreparedSQL,WordPress.DB.DirectDatabaseQuery -- numbers only
	foreach ( (array) $wpdb->get_results( "SELECT t.term_id, k.term_id AS sheikh, COUNT(*) AS n $from JOIN {$wpdb->term_relationships} q ON q.object_id = p.ID JOIN {$wpdb->term_taxonomy} k ON k.term_taxonomy_id = q.term_taxonomy_id AND k.taxonomy = 'tawhed_sheikh' GROUP BY t.term_id, k.term_id ORDER BY n DESC" ) as $r ) {
		$who[ (int) $r->term_id ][] = (int) $r->sheikh;
	}
	$free = array();
	foreach ( $near as $id => list( $k, $name ) ) {
		$w = $who[ $id ] ?? array();
		if ( in_array( (int) $sheikh, $w, true ) && ! $out[ $k ]['id'] ) {
			$out[ $k ]['id']   = $id;
			$out[ $k ]['name'] = $name;
		} elseif ( ! $w ) {
			$free[ $k ] = $free[ $k ] ?? $id;
		} elseif ( ! in_array( (int) $sheikh, $w, true ) ) {
			$out[ $k ]['other'] = $w[0];
		}
	}
	$mine = array();
	foreach ( $out as $k => $s ) {
		if ( ! $s['id'] && isset( $free[ $k ] ) ) {
			$out[ $k ]['id']   = $free[ $k ];
			$out[ $k ]['name'] = $near[ $free[ $k ] ][1];
		}
		$mine[ $out[ $k ]['id'] ] = $k;
	}
	foreach ( (array) $wpdb->get_results( "SELECT t.term_id, p.ID, p.post_type, p.post_title, m.meta_value AS n $from LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tawhed_series_order'" ) as $r ) {
		if ( isset( $mine[ (int) $r->term_id ] ) ) {
			$out[ $mine[ (int) $r->term_id ] ]['items'][] = array( (int) $r->ID, $r->post_type, (int) $r->n, tawhed_mirror_norm( html_entity_decode( $r->post_title, ENT_QUOTES, 'UTF-8' ) ) );
		}
	}
	// phpcs:enable
	return $out;
}

/**
 * The lesson of the other kind (an audio for a video, a video for an audio) an item meets in its series: the one of the
 * same title, else the one of the same number. → [ id, order, by title ] or null. The site shows the two as one lesson.
 */
function tawhed_mirror_pair( $items, $type, $title, $n ) {
	$other = array( 'tawhed_audio' => 'tawhed_video', 'tawhed_video' => 'tawhed_audio' )[ $type ] ?? '';
	$t     = tawhed_mirror_norm( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) );
	$own   = array(); // numbers its own kind has already
	$by_n  = null;
	foreach ( $items as $i ) {
		if ( $i[1] === $type && $i[2] > 0 ) {
			$own[ $i[2] ] = true;
		}
	}
	foreach ( $items as $i ) {
		if ( '' === $other || $i[1] !== $other || $i[2] < 1 || isset( $own[ $i[2] ] ) ) {
			continue; // without a number the site does not join them
		}
		if ( '' !== $t && $i[3] === $t ) {
			return array( $i[0], $i[2], true );
		}
		if ( ! $by_n && $n > 0 && $i[2] === (int) $n ) {
			$by_n = array( $i[0], $i[2], false );
		}
	}
	return $by_n;
}

/** A picture of the other site that may be brought here. */
function tawhed_mirror_image_ok( $url, $src_host ) {
	return '' !== $url && preg_match( '#^https?://#i', $url ) && preg_match( '/\.(jpe?g|png|webp|gif)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) )
		&& ( ! function_exists( 'tawhed_xfer_url_ok' ) || tawhed_xfer_url_ok( $url ) )
		&& ( '' === $src_host || preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) ) === preg_replace( '/^www\./', '', $src_host ) ); // the site with «www.» or without is one site
}

/** The picture copied into this site's library. → its id, or 0. */
function tawhed_mirror_image_take( $url, $post ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$img = media_sideload_image( $url, $post, null, 'id' );
	return is_wp_error( $img ) ? 0 : (int) $img;
}

/** An item's series here: found or made, what is empty in them filled from the other site, and its number beside its other kind. */
function tawhed_mirror_join( $id, $type, $x, $sheikh, $with_image, $src_host ) {
	$names = array_filter( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'is_string' );
	$info  = array();
	foreach ( is_array( $x['series_info'] ?? null ) ? $x['series_info'] : array() as $s ) {
		if ( is_array( $s ) && is_string( $s['name'] ?? null ) ) {
			$info[ tawhed_fs_key( $s['name'] ) ] = $s;
		}
	}
	$ids = array();
	foreach ( tawhed_mirror_series( $names, $sheikh ) as $k => $s ) {
		if ( ! $s['id'] ) {
			// Its own address: another sheikh has a series of the same name.
			$t = wp_insert_term( wp_slash( $s['name'] ), 'tawhed_series', $s['other'] ? array( 'slug' => 'series-' . strtolower( wp_generate_password( 10, false ) ) ) : array() );
			if ( is_wp_error( $t ) ) {
				continue;
			}
			$s['id'] = (int) $t['term_id'];
		}
		$ids[] = $s['id'];
		$text  = fn( $f ) => is_string( $info[ $k ][ $f ] ?? null ) ? trim( $info[ $k ][ $f ] ) : '';
		$here  = get_term( $s['id'], 'tawhed_series' );
		if ( '' !== $text( 'desc' ) && $here instanceof WP_Term && '' === trim( $here->description ) ) {
			wp_update_term( $s['id'], 'tawhed_series', array( 'description' => wp_slash( wp_kses_post( $text( 'desc' ) ) ) ) );
		}
		if ( '' !== $text( 'topic' ) && ! get_term_meta( $s['id'], 'tawhed_topic', true ) ) {
			update_term_meta( $s['id'], 'tawhed_topic', wp_slash( mb_substr( sanitize_text_field( $text( 'topic' ) ), 0, 190 ) ) );
		}
		$pic = $text( 'image' );
		if ( $with_image && preg_match( '#^https?://#i', $pic ) && ! get_term_meta( $s['id'], 'tawhed_image', true ) ) {
			$a = tawhed_mirror_image_ok( $pic, $src_host ) ? tawhed_mirror_image_take( $pic, 0 ) : 0;
			$u = $a ? (string) wp_get_attachment_url( $a ) : esc_url_raw( $pic, array( 'http', 'https' ) ); // one kept elsewhere stays a link, as it is there
			if ( '' !== $u ) {
				update_term_meta( $s['id'], 'tawhed_image', wp_slash( $u ) );
			}
		}
		$n    = (int) get_post_meta( $id, 'tawhed_series_order', true );
		$pair = tawhed_mirror_pair( $s['items'], $type, get_post_field( 'post_title', $id, 'raw' ), $n );
		if ( $pair && $pair[2] && $pair[1] !== $n && 1 === count( $names ) ) {
			update_post_meta( $id, 'tawhed_series_order', $pair[1] );
		}
	}
	if ( $ids ) {
		wp_set_object_terms( $id, $ids, 'tawhed_series' );
	}
}

/** The newest term here: a series with a higher number was made after. */
function tawhed_mirror_last_term() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT MAX(term_id) FROM {$wpdb->terms}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/** The series an item went to: [ [ id, name, made just now ] ]. */
function tawhed_mirror_went( $id, $last ) {
	$t = taxonomy_exists( 'tawhed_series' ) ? get_the_terms( $id, 'tawhed_series' ) : array();
	return is_array( $t ) ? array_values( array_map( fn( $x ) => array( $x->term_id, html_entity_decode( $x->name, ENT_QUOTES, 'UTF-8' ), $x->term_id > $last ), $t ) ) : array();
}

/**
 * One remote item created here. → the new id or WP_Error.
 *
 * @param array $o status (publish|draft) · by (the author: in the background there is no one signed in) · src («host|id»,
 *                 its place on the other site) · sheikh (its sheikh here; a sheikh's own site gives its own by itself)
 */
function tawhed_mirror_create( $x, $with_image, $src_host = '', $o = array() ) {
	$s = tawhed_sections()[ is_string( $x['key'] ?? null ) ? $x['key'] : '' ] ?? null;
	if ( ! $s ) {
		return new WP_Error( 'tawhed_mirror', 'قسم غير موجود في هذا القالب' );
	}
	$date  = is_scalar( $x['date'] ?? '' ) && preg_match( '/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string) ( $x['date'] ?? '' ) ) ? $x['date'] : current_time( 'mysql' );
	$draft = 'draft' === ( $o['status'] ?? '' );
	$id    = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => $s['type'],
				'post_status'  => 'draft', // published at the end, when everything is in place
				'post_title'   => wp_kses( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', array() ), // as stored there, tags removed
				'post_content' => wp_kses_post( is_scalar( $x['text'] ?? '' ) ? (string) ( $x['text'] ?? '' ) : '' ),
				'post_date'    => $date,
				'meta_input'   => array( '_tawhed_making' => time() ), // taken off at the end; one that stopped half way is cleared (sync.php)
			)
			+ ( $draft ? array( 'post_date_gmt' => get_gmt_from_date( $date ) ) : array() ) // a draft with its own date keeps it when published
			+ ( empty( $o['by'] ) ? array() : array( 'post_author' => (int) $o['by'] ) )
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
	// Its categories by name, made here when missing (its series: tawhed_mirror_join()).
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
		tawhed_mirror_join( $id, $s['type'], $x, tawhed_mirror_sheikh( $o['sheikh'] ?? 0 ), $with_image, $src_host );
	}
	if ( ! empty( $s['cat'][0] ) ) {
		$terms( is_array( $x['cats'] ?? null ) ? $x['cats'] : array(), $s['cat'][0] );
	}
	if ( ! empty( $o['sheikh'] ) && in_array( 'tawhed_sheikh', get_object_taxonomies( $s['type'] ), true ) ) {
		wp_set_object_terms( $id, array( (int) $o['sheikh'] ), 'tawhed_sheikh' );
	}
	// Its picture, brought here (a picture only).
	$img_url = is_scalar( $x['image'] ?? null ) ? (string) $x['image'] : '';
	if ( $with_image && tawhed_mirror_image_ok( $img_url, $src_host ) ) {
		$img = tawhed_mirror_image_take( $img_url, $id );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
	}
	delete_post_meta( $id, '_tawhed_making' );
	if ( ! empty( $o['src'] ) ) {
		tawhed_sync_tie( $id, (string) $o['src'] );
	}
	if ( $draft ) {
		return $id;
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
					$page  = max( 1, min( 100, (int) $req['page'] ) );
					$light = ! empty( $req['light'] );
					// Some items by their numbers (what was chosen there): not kept, any list could be asked for.
					$ids = isset( $req['ids'] ) ? array_slice( array_filter( array_map( 'absint', explode( ',', (string) $req['ids'] ) ) ), 0, 20 ) : null;
					$key = 'tawhed_export_' . md5( tawhed_mirror_norm( (string) $req['sheikh'] ) . '|' . (int) $req['sid'] . '|' . (int) $light . '|' . $page . '|' . get_option( 'tawhed_export_rev', '' ) );
					$hit = null === $ids ? get_transient( $key ) : null;
					if ( is_array( $hit ) ) {
						return rest_ensure_response( $hit );
					}
					if ( ! tawhed_rate_ok( null === $ids ? 'export' : 'exportids', null === $ids ? 300 : 900 ) ) {
						return new WP_Error( 'tawhed_mirror_busy', 'طلبات كثيرة، حاول بعد قليل', array( 'status' => 429 ) );
					}
					$term = tawhed_mirror_term( (string) $req['sheikh'], (int) $req['sid'] );
					if ( is_wp_error( $term ) ) {
						return $term;
					}
					list( $total, $items ) = tawhed_mirror_export( $term, $page, array( 'light' => $light ) + ( null === $ids ? array() : array( 'ids' => $ids ) ) );
					$out                   = array( 'sheikh' => function_exists( 'tawhed_sheikh_fullname' ) ? tawhed_sheikh_fullname( $term ) : $term->name, 'total' => $total, 'page' => $page, 'more' => $page * ( $light ? TAWHED_MIRROR_LIGHT : TAWHED_MIRROR_PER ) < $total, 'items' => $items );
					if ( null === $ids ) {
						set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
					}
					return rest_ensure_response( $out );
				},
			)
		);

		$admin = fn() => current_user_can( 'manage_options' );
		// The comparison: every item of this site's sheikh there, and whether it is here.
		register_rest_route(
			'tawhed/v1',
			'/mirror/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function ( WP_REST_Request $req ) {
					// A sheikh's own site reads the source for its sheikh; altawhed.net reads the site of the sheikh chosen.
					if ( tawhed_sync_is_one() ) {
						$src = esc_url_raw( trim( (string) $req['source'] ) ?: tawhed_mirror_source() );
						if ( ! preg_match( '#^https?://#i', $src ) ) {
							return new WP_Error( 'tawhed_mirror', 'عنوان الموقع غير صالح', array( 'status' => 400 ) );
						}
						if ( $src !== tawhed_mirror_source() ) {
							update_option( 'tawhed_mirror_source', $src, false );
						}
						$who = tawhed_sync_who();
						if ( is_wp_error( $who ) ) {
							return $who;
						}
						$sheikh = 0;
					} else {
						$sheikh = (int) $req['sheikh'];
						$src    = tawhed_sync_sites()[ $sheikh ]['url'] ?? '';
						$term   = get_term( $sheikh, 'tawhed_sheikh' );
						if ( ! $src || ! $term || is_wp_error( $term ) ) {
							return new WP_Error( 'tawhed_mirror', 'لا يوجد موقع لهذا الشيخ', array( 'status' => 404 ) );
						}
						$who = array( 'sheikh' => $term->name );
					}
					if ( function_exists( 'set_time_limit' ) ) {
						@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
					}
					$items = array();
					$name  = '';
					for ( $page = 1; $page <= 30; $page++ ) {
						$j = tawhed_sync_read( $src, '/tawhed/v1/export', $who + array( 'light' => 1, 'page' => $page ), 40 );
						if ( is_wp_error( $j ) ) {
							return $j;
						}
						$name  = (string) ( $j['sheikh'] ?? '' );
						$items = array_merge( $items, array_values( array_filter( (array) ( $j['items'] ?? array() ), 'is_array' ) ) );
						if ( empty( $j['more'] ) ) {
							break;
						}
					}
					// Kept for the import (an hour, for this person): the import takes items from here, never from the browser.
					if ( ! tawhed_mirror_keep( array( 'host' => strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) ), 'site' => $src, 'who' => $who, 'sheikh' => $sheikh, 'items' => $items ) ) ) {
						return new WP_Error( 'tawhed_mirror', 'تعذّر حفظ نتيجة المقارنة على الاستضافة (مساحتها؟)', array( 'status' => 507 ) );
					}
					$ix       = tawhed_sync_index();
					$skip     = tawhed_sync_skipped();
					$host     = tawhed_sync_host( $src );
					$sections = tawhed_sections();
					$out      = array();
					// Where each series there goes here: said before anything is added.
					$names = array();
					foreach ( $items as $x ) {
						foreach ( array_filter( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'is_string' ) as $n ) {
							$names[ $n ] = $n;
						}
					}
					$series = tawhed_mirror_series( $names, tawhed_mirror_sheikh( $sheikh ) );
					$pair   = function ( $x ) use ( $series, $sections ) {
						$k = is_string( $x['series'][0] ?? null ) ? tawhed_fs_key( $x['series'][0] ) : '';
						$n = $x['meta']['tawhed_series_order'] ?? 0;
						$p = isset( $series[ $k ] ) ? tawhed_mirror_pair( $series[ $k ]['items'], $sections[ is_string( $x['key'] ?? null ) ? $x['key'] : '' ]['type'] ?? '', is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', is_scalar( $n ) ? (int) $n : 0 ) : null;
						return $p ? html_entity_decode( get_the_title( $p[0] ), ENT_QUOTES, 'UTF-8' ) : '';
					};
					foreach ( $items as $i => $x ) {
						list( $is, $id ) = tawhed_sync_judge( $x, $ix, $host );
						$out[]           = array(
							'i'      => $i,
							'key'    => is_string( $x['key'] ?? null ) ? $x['key'] : '',
							'ok'     => is_string( $x['key'] ?? null ) && isset( $sections[ $x['key'] ] ),
							'title'  => html_entity_decode( is_scalar( $x['title'] ?? '' ) ? (string) ( $x['title'] ?? '' ) : '', ENT_QUOTES, 'UTF-8' ), // text (the screen escapes it)
							'date'   => is_scalar( $x['date'] ?? '' ) ? substr( (string) ( $x['date'] ?? '' ), 0, 10 ) : '',
							'series' => implode( '، ', array_filter( (array) ( $x['series'] ?? array() ), 'is_string' ) ),
							'sk'     => array_values( array_intersect( array_map( 'tawhed_fs_key', array_filter( is_array( $x['series'] ?? null ) ? $x['series'] : array(), 'is_string' ) ), array_map( 'strval', array_keys( $series ) ) ) ),
							'pair'   => 'here' === $is ? '' : $pair( $x ), // its other kind here: the two become one lesson
							'here'   => 'here' === $is ? $id : 0,
							'like'   => 'ask' === $is ? $id : 0, // the same title here, with another link
							'gone'   => 'gone' === $is || isset( $skip[ $host . '|' . (int) ( $x['id'] ?? 0 ) ] ), // deleted here before
							'link'   => is_scalar( $x['link'] ?? '' ) ? esc_url_raw( (string) ( $x['link'] ?? '' ), array( 'http', 'https' ) ) : '',
						);
					}
					$types = tawhed_sync_types();
					$view  = array();
					foreach ( $series as $k => $s ) {
						$have = array();
						foreach ( $s['items'] as $it ) {
							$key          = $types[ $it[1] ] ?? '';
							$have[ $key ] = ( $have[ $key ] ?? 0 ) + 1;
						}
						$o          = $s['other'] && ! $s['id'] ? get_term( $s['other'], 'tawhed_sheikh' ) : null;
						$view[ $k ] = array(
							'id'    => $s['id'],
							'name'  => $s['name'],
							'have'  => (object) $have,
							'other' => $o instanceof WP_Term ? html_entity_decode( $o->name, ENT_QUOTES, 'UTF-8' ) : '',
						);
					}
					return rest_ensure_response( array( 'sheikh' => $name ?: $who['sheikh'], 'source' => $src, 'items' => $out, 'series' => (object) $view ) );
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
					$ids  = array_values( array_filter( array_unique( array_slice( array_map( 'intval', (array) $req['ids'] ), 0, 10 ) ), fn( $i ) => isset( $items[ $i ] ) ) );
					$site = (string) ( $kept['site'] ?? '' );
					$host = tawhed_sync_host( $site );
					$need = array_map( fn( $i ) => (int) ( $items[ $i ]['id'] ?? 0 ), array_filter( $ids, fn( $i ) => ! isset( $items[ $i ]['text'] ) ) );
					// The list was a light one: the chosen items are read whole now.
					$whole = $need ? tawhed_sync_whole( $site, (array) ( $kept['who'] ?? array() ), array_values( $need ) ) : array();
					if ( is_wp_error( $whole ) ) {
						return $whole;
					}
					$ix    = tawhed_sync_index();
					$draft = 'draft' === $req['status'] ? 'draft' : 'publish';
					$out   = array();
					foreach ( $ids as $i ) {
						$x = isset( $items[ $i ]['text'] ) ? $items[ $i ] : ( $whole[ (int) $items[ $i ]['id'] ] ?? null );
						if ( ! $x ) {
							$out[] = array( 'i' => $i, 'error' => 'لم تعد منشورة هناك' );
							continue;
						}
						$src             = $host . '|' . (int) $x['id'];
						list( $is, $id ) = tawhed_sync_judge( $x, $ix, $host );
						if ( 'here' === $is ) {
							tawhed_sync_tie( $id, $src );
							$out[] = array( 'i' => $i, 'id' => $id, 'skipped' => true );
							continue;
						}
						$last = tawhed_mirror_last_term();
						$r    = tawhed_mirror_create( $x, ! empty( $req['images'] ), (string) ( $kept['host'] ?? '' ), array( 'status' => $draft, 'src' => $src, 'sheikh' => (int) ( $kept['sheikh'] ?? 0 ) ) );
						if ( is_wp_error( $r ) ) {
							$out[] = array( 'i' => $i, 'error' => $r->get_error_message() );
						} else {
							$out[] = array( 'i' => $i, 'id' => $r, 'edit' => get_edit_post_link( $r, 'raw' ), 'series' => tawhed_mirror_went( $r, $last ) );
							$ix    = tawhed_sync_index(); // the next of the same link is not made twice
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
		'sync'     => tawhed_sync_view(),
	);
}
