<?php
/**
 * «نقل المحتوى القديم»: the original theme's items (inc/gm/legacy.php) become items of the new sections, in place. An item
 * keeps its number, title, text, author, dates, picture, comments and count; only its type changes, after its new fields
 * are written beside the old ones. Nothing is deleted, so it can be taken back at any time.
 *
 * Started by an administrator («أدوات ← نقل المحتوى القديم», assets/admin/manage-migrate.js), a few items per request:
 * it may be stopped and gone on with later, and an item is never moved twice.
 *
 * Kept: post meta _gm_moved { from, v: the values written } and, for WordPress's own posts, _gm_old_path (their former
 * address); option gm_term_links: an old series, topic or category => what it became.
 */

defined( 'ABSPATH' ) || exit;

const GM_BATCH = 15;

/* ---------- series and topics ---------- */

function gm_term_links() {
	return (array) get_option( 'gm_term_links', array() );
}

/** The new term an original series, topic or category became (the first of them), or 0. */
function gm_term_new_id( $old ) {
	foreach ( (array) ( gm_term_links()[ (int) $old ]['to'] ?? array() ) as $tax => $id ) {
		if ( taxonomy_exists( $tax ) && term_exists( (int) $id, $tax ) ) {
			return (int) $id;
		}
	}
	return 0;
}

/** The page an original series, topic or category leads to now, or ''. */
function gm_term_target( $old ) {
	$new = gm_term_new_id( $old );
	$t   = $new ? get_term( $new ) : null;
	if ( ! $t || is_wp_error( $t ) ) {
		return '';
	}
	$was = get_term( (int) $old );
	if ( ! $t->count && $was instanceof WP_Term && $was->count ) {
		return ''; // the move was undone: its items are at the original's again, and the new one is empty
	}
	$url = 'topic' === gm_term_links()[ (int) $old ]['tax'] ? gm_topic_url( $t->name ) : get_term_link( $t );
	return is_wp_error( $url ) ? '' : (string) $url;
}

function gm_term_target_by_slug( $tax, $slug ) {
	foreach ( gm_term_links() as $old => $l ) {
		if ( $l['tax'] === $tax && $l['slug'] === $slug ) {
			return gm_term_target( $old );
		}
	}
	return '';
}

/** The term of $to that stands for the old term, made the first time. */
function gm_term_move( $old, $to ) {
	$links = gm_term_links();
	$row   = $links[ $old->term_id ] ?? array( 'tax' => $old->taxonomy, 'slug' => $old->slug, 'to' => array() );
	$id    = (int) ( $row['to'][ $to ] ?? 0 );
	if ( $id && term_exists( $id, $to ) ) {
		return $id;
	}
	$id    = 0;
	$taken = array(); // by another old term of the same name (two series called «المقدمة» stay two)
	foreach ( $links as $l ) {
		$taken[] = (int) ( $l['to'][ $to ] ?? 0 );
	}
	foreach ( (array) get_terms( array( 'taxonomy' => $to, 'name' => $old->name, 'hide_empty' => false ) ) as $t ) {
		if ( $t instanceof WP_Term && ! in_array( (int) $t->term_id, $taken, true ) ) {
			$id = (int) $t->term_id;
			break;
		}
	}
	if ( ! $id ) {
		$slug = get_term_by( 'slug', $old->slug, $to ) ? $old->slug . '-' . $old->term_id : $old->slug;
		$res  = wp_insert_term( wp_slash( $old->name ), $to, array( 'slug' => $slug, 'description' => wp_slash( $old->description ) ) );
		if ( is_wp_error( $res ) ) {
			return 0;
		}
		$id = (int) $res['term_id'];
	}
	$row['to'][ $to ]       = $id;
	$links[ $old->term_id ] = $row;
	update_option( 'gm_term_links', $links, false );
	return $id;
}

/** An item's terms of a taxonomy, read from the tables (the taxonomy may no longer be registered). */
function gm_terms_raw( $id, $tax ) {
	global $wpdb;
	return $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, t.name, t.slug, tt.taxonomy, tt.description, tt.term_taxonomy_id FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE r.object_id = %d AND tt.taxonomy = %s ORDER BY t.term_id", $id, $tax ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/* ---------- one item ---------- */

/** «45:30», «1:05:09», «٤٥:٣٠», «45 دقيقة», «ساعة و10 دقائق» → seconds; 0 when it is not understood. */
function gm_duration_seconds( $s ) {
	$s = trim( strtr( (string) $s, array_combine( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '：' ), array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', ':' ) ) ) );
	if ( preg_match( '/^(?:(\d{1,3}):)?(\d{1,3}):(\d{1,2})$/', $s, $m ) ) {
		return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
	}
	if ( preg_match( '/^(?:(\d*)\s*(ساعة|ساعات|ساعتان))?\s*(?:و\s*)?(?:(\d+)\s*(?:دقيقة|دقائق|د))?$/u', $s, $m ) && '' !== $s ) {
		$h = ! empty( $m[2] ) ? ( 'ساعتان' === $m[2] ? 2 : ( '' !== $m[1] ? (int) $m[1] : 1 ) ) : 0;
		return $h * 3600 + (int) ( $m[3] ?? 0 ) * 60;
	}
	return 0;
}

/** The new fields of an original item: meta key => value. Cleaned as the editor cleans them. */
function gm_new_fields( $id, $key ) {
	$old = fn( $k ) => gm_old_meta( $id, $k );
	$out = array();
	$url = esc_url_raw( trim( $old( array( 'audio' => 'audio_url', 'video' => 'video_url', 'book' => 'file_url' )[ $key ] ?? '-' ) ), array( 'http', 'https' ) );
	if ( '' !== $url ) {
		$d                         = tawhed_detect_link( $url );
		$yt                        = 'youtube' === $d['kind'] ? (string) tawhed_safe_yt( $d['youtube_id'] ) : '';
		$out['tawhed_media_url']   = $url;
		$out['tawhed_media_kind']  = $yt ? 'youtube' : ( 'book' === $key ? 'pdf' : 'file' );
		$out['tawhed_youtube_id']  = $yt;
		$out['tawhed_is_short']    = $yt && ! empty( $d['short'] ) ? 1 : 0;
	}
	if ( in_array( $key, array( 'audio', 'video', 'book' ), true ) ) {
		$out['tawhed_series_order'] = absint( $old( 'episode_no' ) );
	}
	if ( in_array( $key, array( 'audio', 'video' ), true ) ) {
		$out['tawhed_duration'] = gm_duration_seconds( $old( 'duration' ) );
	}
	if ( 'audio' === $key ) {
		$out['tawhed_no_dl'] = '0' === $old( 'allow_dl' ) ? 1 : 0;
	} elseif ( 'book' === $key ) {
		$out['tawhed_publisher'] = sanitize_text_field( $old( 'publisher' ) );
		$out['tawhed_year']      = sanitize_text_field( $old( 'year' ) );
		$out['tawhed_pages']     = absint( $old( 'pages' ) );
	} elseif ( 'consult' === $key ) {
		$out['tawhed_question']   = sanitize_textarea_field( $old( 'question' ) );
		$out['tawhed_questioner'] = sanitize_text_field( $old( 'questioner' ) );
	}
	return $out;
}

/** The new type of an item, written last: only if it still has the old one. The dates stay (no wp_update_post). */
function gm_switch_type( $id, $from, $to ) {
	global $wpdb;
	$n = $wpdb->update( $wpdb->posts, array( 'post_type' => $to ), array( 'ID' => $id, 'post_type' => $from ), array( '%s' ), array( '%d', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	clean_post_cache( $id );
	return 1 === $n;
}

function gm_move_item( $post ) {
	$mrk = isset( gm_mrk_types()[ $post->post_type ] ); // inc/gm/mrk.php
	$key = $mrk ? gm_mrk_types()[ $post->post_type ] : (string) array_search( $post->post_type, gm_legacy_types(), true );
	$s   = tawhed_sections()[ $key ] ?? null;
	if ( ! $s ) {
		return false;
	}
	if ( $mrk && metadata_exists( 'post', $post->ID, '_gm_content' ) ) { // a move that was cut short: its own text first
		gm_mrk_back( $post );
		$post = get_post( $post->ID );
	}
	$from = $post->post_type;
	$vals = $mrk ? gm_mrk_fields( $post, $key ) : gm_new_fields( $post->ID, $key );
	foreach ( $vals as $k => $v ) {
		if ( '' === $v || 0 === $v ) {
			if ( metadata_exists( 'post', $post->ID, $k ) ) { // moved before, taken back and emptied since
				update_post_meta( $post->ID, $k, $v );
			}
			continue;
		}
		update_post_meta( $post->ID, $k, wp_slash( $v ) );
	}
	if ( ( $mrk || 'post' === $from ) && 'publish' === $post->post_status && tawhed_pretty_links() ) {
		$path = $mrk ? gm_mrk_path( $post ) : trim( rawurldecode( (string) wp_parse_url( (string) get_permalink( $post ), PHP_URL_PATH ) ), '/' );
		if ( '' !== $path ) {
			update_post_meta( $post->ID, '_gm_old_path', wp_slash( $path ) );
		}
	}
	// What it is in: its series, and its topics as its section's categories.
	$terms = $mrk ? gm_mrk_terms( $post, $s ) : array();
	if ( $s['series'] ) {
		foreach ( gm_terms_raw( $post->ID, 'lecture_series' ) as $t ) {
			$terms['tawhed_series'][] = gm_term_move( $t, 'tawhed_series' );
		}
	}
	$topics = gm_terms_raw( $post->ID, 'topic' );
	if ( 'post' === $from ) {
		$default = (int) get_option( 'default_category' ); // «غير مصنف» says nothing
		$topics  = array_merge( $topics, array_filter( gm_terms_raw( $post->ID, 'category' ), fn( $t ) => (int) $t->term_id !== $default ) );
	}
	foreach ( $topics as $t ) {
		$terms[ $s['cat'][0] ][] = gm_term_move( $t, $s['cat'][0] );
	}
	if ( tawhed_site_sheikh_id() && in_array( $s['type'], tawhed_site_sheikh_types(), true ) ) {
		$terms['tawhed_sheikh'] = array( tawhed_site_sheikh_id() );
	}
	foreach ( $terms as $tax => $ids ) {
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		if ( $ids ) {
			wp_set_object_terms( $post->ID, $ids, $tax, true ); // added: nothing it was given is taken away
		}
	}
	if ( $mrk ) {
		gm_mrk_before( $post, $key );
	}
	update_post_meta( $post->ID, '_gm_moved', wp_slash( array( 'from' => $from, 'v' => $vals ) ) );
	return gm_switch_type( $post->ID, $from, $s['type'] );
}

/** Back to its original type. What was edited in the new fields since is written in the original's fields too. */
function gm_unmove_item( $post ) {
	$log = get_post_meta( $post->ID, '_gm_moved', true );
	$mrk = gm_mrk_types()[ $log['from'] ?? '' ] ?? '';
	if ( $mrk && ( tawhed_sections()[ $mrk ]['type'] ?? '' ) === $post->post_type ) {
		gm_mrk_back( $post ); // its new fields stay beside the text, for the next time
		return gm_switch_type( $post->ID, $post->post_type, $log['from'] );
	}
	$key = (string) array_search( $log['from'] ?? '', gm_legacy_types(), true );
	if ( '' === $key || ( tawhed_sections()[ $key ]['type'] ?? '' ) !== $post->post_type ) {
		return false; // not one of ours, or already back
	}
	$back = array(
		'tawhed_media_url'    => array( 'audio' => 'audio_url', 'video' => 'video_url', 'book' => 'file_url' )[ $key ] ?? '',
		'tawhed_series_order' => 'episode_no',
		'tawhed_duration'     => 'duration',
		'tawhed_publisher'    => 'publisher',
		'tawhed_year'         => 'year',
		'tawhed_pages'        => 'pages',
		'tawhed_question'     => 'question',
		'tawhed_questioner'   => 'questioner',
		'tawhed_no_dl'        => 'allow_dl',
	);
	$fields = array_merge( array( 'tawhed_media_url' => '' ), (array) ( $log['v'] ?? array() ) );
	foreach ( $fields as $k => $was ) {
		$now = get_post_meta( $post->ID, $k, true );
		if ( empty( $back[ $k ] ) || (string) ( $now ?: '' ) === (string) ( $was ?: '' ) ) {
			continue;
		}
		$now = 'tawhed_duration' === $k ? gm_duration_text( $now ) : ( 'tawhed_no_dl' === $k ? ( $now ? '0' : '1' ) : (string) $now );
		update_post_meta( $post->ID, '_bawaba_' . $back[ $k ], wp_slash( $now ) );
	}
	return gm_switch_type( $post->ID, $post->post_type, $log['from'] );
}

/** After a batch: the counts of the terms and types it touched, and the site told that its content changed. */
function gm_migrate_after( $ids ) {
	global $wpdb;
	if ( $ids ) {
		$in   = implode( ',', array_map( 'absint', $ids ) );
		$rows = $wpdb->get_results( "SELECT DISTINCT tt.term_taxonomy_id AS id, tt.taxonomy AS tax FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id WHERE r.object_id IN ($in)" ); // phpcs:ignore WordPress.DB
		$by   = array();
		foreach ( $rows as $r ) {
			$by[ $r->tax ][] = (int) $r->id;
		}
		foreach ( $by as $tax => $tt ) {
			if ( taxonomy_exists( $tax ) ) {
				wp_update_term_count_now( $tt, $tax );
			}
			if ( in_array( $tax, array( 'lecture_series', 'topic', 'mrk_cat' ), true ) ) {
				// Counted here as well: WordPress may not know these two at this moment (none of their items is left, or the
				// first ones have just come back), and the original theme lists its series by this number.
				$types = 'mrk_cat' === $tax ? gm_mrk_in() : ( 'topic' === $tax ? "'audio_lesson','video_lesson','book','fatwa','post'" : "'audio_lesson','video_lesson','book'" );
				foreach ( $tt as $id ) {
					$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_relationships} r JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE r.term_taxonomy_id = %d AND p.post_status = 'publish' AND p.post_type IN ($types)", $id ) ); // phpcs:ignore WordPress.DB
					$wpdb->update( $wpdb->term_taxonomy, array( 'count' => $n ), array( 'term_taxonomy_id' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
				wp_cache_set_terms_last_changed();
			}
		}
	}
	foreach ( gm_legacy_types() as $key => $old ) {
		wp_cache_delete( _count_posts_cache_key( $old ), 'counts' );
		wp_cache_delete( _count_posts_cache_key( tawhed_sections()[ $key ]['type'] ), 'counts' );
	}
	gm_legacy_forget();
	gm_mrk_forget();
	tawhed_front_invalidate();
	update_option( 'tawhed_export_rev', uniqid( '', true ), false ); // the list the other sites read (inc/admin/mirror.php)
}

/* ---------- the batches ---------- */

function gm_moved_count() {
	global $wpdb;
	$out = array_fill_keys( array_keys( gm_legacy_types() ), 0 );
	foreach ( $wpdb->get_results( "SELECT p.post_type AS t, COUNT(*) AS n FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_gm_moved' GROUP BY p.post_type" ) as $r ) { // phpcs:ignore WordPress.DB
		foreach ( array_keys( $out ) as $key ) {
			if ( tawhed_sections()[ $key ]['type'] === $r->t ) {
				$out[ $key ] = (int) $r->n;
			}
		}
	}
	return $out;
}

/** The screen is of use: something to move, or to take back. */
function gm_migrate_useful() {
	return array_sum( gm_legacy() ) > 0 || gm_mrk_left() > 0 || (bool) get_option( 'gm_migrated' );
}

/** What there is to move, read only: nothing changes by looking. */
function gm_migrate_state() {
	global $wpdb;
	$all  = gm_legacy_count();
	$pub  = gm_legacy_count( 'publish' );
	$mrk  = gm_mrk_count();
	$rows = array();
	$done = gm_moved_count();
	$link = array( 'audio' => 'audio_url', 'video' => 'video_url', 'book' => 'file_url' );
	foreach ( gm_legacy_types() as $key => $type ) {
		$none = 0;
		if ( isset( $link[ $key ] ) && $all[ $type ] ) {
			$none = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value <> '' WHERE p.post_type = %s AND p.post_status NOT IN ('auto-draft','inherit') AND m.meta_id IS NULL", '_bawaba_' . $link[ $key ], $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		$rows[] = array( 'key' => $key, 'label' => gm_plural( $key ), 'ti' => tawhed_sections()[ $key ]['ti'], 'left' => $all[ $type ] + array_sum( $mrk[ $key ] ?? array() ), 'publish' => $pub[ $type ] + ( $mrk[ $key ]['publish'] ?? 0 ), 'trash' => $mrk[ $key ]['trash'] ?? 0, 'nolink' => $none, 'moved' => $done[ $key ] );
	}
	$terms = array();
	foreach ( array( 'lecture_series', 'topic' ) as $tax ) {
		$terms[ $tax ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tt.term_id) FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = tt.term_taxonomy_id JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE tt.taxonomy = %s AND p.post_type IN ('audio_lesson','video_lesson','book','fatwa','post') AND p.post_status NOT IN ('auto-draft','inherit')", $tax ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	// The former topics that hold something and become series.
	$terms['mrk'] = 0;
	foreach ( (array) $wpdb->get_results( "SELECT DISTINCT t.term_id, t.name, tt.term_taxonomy_id FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = tt.term_taxonomy_id JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE tt.taxonomy = 'mrk_cat' AND p.post_type IN (" . gm_mrk_in() . ") AND p.post_status NOT IN ('auto-draft','inherit')" ) as $t ) { // phpcs:ignore WordPress.DB
		$terms['mrk'] += 'series' === gm_mrk_term_kind( $t ) ? 1 : 0;
	}
	return array( 'rows' => $rows, 'left' => array_sum( $all ) + array_sum( array_map( 'array_sum', $mrk ) ), 'moved' => array_sum( $done ), 'series' => $terms['lecture_series'] + $terms['mrk'], 'mrk' => array_sum( array_map( 'array_sum', $mrk ) ), 'topics' => $terms['topic'] );
}

/**
 * One batch: $dir go | back, the items after number $after. → { n, last, more, failed, skipped }
 * $same: those of the former tool that repeat an item of the sections are moved as well (else left where they are).
 */
function gm_migrate_batch( $dir, $after, $same = false ) {
	global $wpdb;
	if ( 'back' === $dir ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_gm_moved' WHERE p.ID > %d AND p.post_type NOT IN ('audio_lesson','video_lesson','book','fatwa','post'," . gm_mrk_in() . ") ORDER BY p.ID LIMIT %d", $after, GM_BATCH ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type IN ('audio_lesson','video_lesson','book','fatwa','post'," . gm_mrk_in() . ") AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID LIMIT %d", $after, GM_BATCH ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	$ids    = array_map( 'intval', $ids );
	$ok     = array();
	$failed = array();
	$skip   = 0;
	_prime_post_caches( $ids );
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( $p && 'go' === $dir && ! $same && isset( gm_mrk_types()[ $p->post_type ] ) && gm_mrk_same( $p, gm_mrk_types()[ $p->post_type ] ) ) {
			++$skip;
			continue;
		}
		if ( $p && ( 'back' === $dir ? gm_unmove_item( $p ) : gm_move_item( $p ) ) ) {
			$ok[] = $id;
		} else {
			$failed[] = $id;
		}
	}
	if ( $ok ) {
		update_option( 'gm_migrated', 1, true );
	}
	gm_migrate_after( $ids );
	return array( 'n' => count( $ok ), 'last' => $ids ? end( $ids ) : $after, 'more' => count( $ids ) === GM_BATCH, 'failed' => $failed, 'skipped' => $skip );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/migrate',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ), // the nonce is WordPress's own (X-WP-Nonce): without it nobody is signed in here
				'args'                => array(
					'dir'   => array( 'required' => true, 'type' => 'string', 'enum' => array( 'go', 'back' ) ),
					'after' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
					'same'  => array( 'type' => 'boolean', 'default' => false ),
				),
				'callback'            => function ( WP_REST_Request $r ) {
					// One at a time: two tabs would make a series twice. A request that died leaves the mark for a minute.
					$at = (int) get_option( 'gm_migrate_lock', 0 );
					if ( $at && time() - $at < 60 ) {
						return new WP_Error( 'gm_busy', 'النقل يعمل الآن في صفحة أخرى. انتظر دقيقة ثم أكمل.', array( 'status' => 409 ) );
					}
					if ( $at ) {
						delete_option( 'gm_migrate_lock' );
					}
					if ( ! add_option( 'gm_migrate_lock', time(), '', false ) ) {
						return new WP_Error( 'gm_busy', 'النقل يعمل الآن في صفحة أخرى. انتظر دقيقة ثم أكمل.', array( 'status' => 409 ) );
					}
					try {
						$out = gm_migrate_batch( $r['dir'], (int) $r['after'], (bool) $r['same'] );
					} finally {
						delete_option( 'gm_migrate_lock' );
					}
					$out['state'] = gm_migrate_state();
					return $out;
				},
			)
		);
	}
);

function tawhed_manage_data_migrate() {
	return array( 'state' => gm_migrate_state(), 'review' => gm_mrk_review(), 'home' => home_url( '/' ), 'batch' => GM_BATCH );
}

// Old content found: said once on the dashboard's screens, until it is moved.
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! ( gm_legacy_any() || gm_mrk_left() ) || 'tawhed-migrate' === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! gm_legacy_any() ) {
			echo '<div class="notice notice-warning"><p><b>في الموقع ' . esc_html( number_format_i18n( gm_mrk_left() ) ) . ' مادة قديمة لا تظهر في الأقسام.</b> <a href="' . esc_url( tawhed_manage_url( 'migrate' ) ) . '">راجعها وانقلها</a> (لا يُحذف شيء، ويمكن التراجع).</p></div>';
			return;
		}
		echo '<div class="notice notice-info"><p><b>في الموقع محتوى من الإصدار السابق للقالب.</b> يظهر للزوار كما كان، ولا يُحرَّر من لوحة القالب حتى يُنقل. <a href="' . esc_url( tawhed_manage_url( 'migrate' ) ) . '">راجعه وانقله</a> (لا يُحذف شيء، ويمكن التراجع).</p></div>';
	}
);

// The former address of a post that became an article (/2025/03/title/ …), when nothing is there now.
add_action(
	'template_redirect',
	function () {
		if ( ! is_404() || ! get_option( 'gm_migrated' ) ) {
			return;
		}
		global $wp, $wpdb;
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$path = trim( ( '' !== $base ? $base . '/' : '' ) . rawurldecode( (string) $wp->request ), '/' );
		$id   = '' !== $path ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_gm_old_path' AND meta_value = %s LIMIT 1", $path ) ) : 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $id && 'publish' === get_post_status( $id ) ) {
			wp_safe_redirect( get_permalink( $id ), 301 );
			exit;
		}
	},
	1
);

// The same addresses in WordPress's «plain» form (?lecture_series=…, ?topic=…, ?audio_lesson=…, ?post_type=…): once the old
// types are gone WordPress does not know these words and would show the home page.
add_action(
	'template_redirect',
	function () {
		if ( ! is_front_page() || is_search() || ! get_option( 'gm_migrated' ) ) {
			return;
		}
		$get = fn( $k ) => isset( $_GET[ $k ] ) && is_string( $_GET[ $k ] ) ? sanitize_title( wp_unslash( $_GET[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- only reads
		$to  = '';
		foreach ( array( 'lecture_series', 'topic' ) as $tax ) {
			if ( ! $to && '' !== $get( $tax ) && ! taxonomy_exists( $tax ) ) {
				$to = gm_term_target_by_slug( $tax, $get( $tax ) );
			}
		}
		foreach ( gm_legacy_types() as $key => $type ) {
			if ( $to || 'post' === $type || post_type_exists( $type ) ) {
				continue;
			}
			$new = tawhed_sections()[ $key ]['type'];
			if ( '' !== $get( $type ) ) {
				$p  = get_page_by_path( $get( $type ), OBJECT, $new );
				$to = $p && 'publish' === $p->post_status ? (string) get_permalink( $p ) : '';
			} elseif ( $get( 'post_type' ) === $type ) {
				$to = (string) get_post_type_archive_link( $new );
			}
		}
		if ( $to ) {
			wp_safe_redirect( $to, 301 );
			exit;
		}
	},
	1
);
