<?php
/**
 * «ضمّ المواد إلى سلاسلها» (owner, 28 Dec 2026: items brought from YouTube without their series).
 *
 * The lessons that are in no series, read from their titles («شرح كذا، الدرس 5»): each title gives its number and the
 * names its series may have (tawhed_fs_read). The screen (assets/admin/fix-series.js) puts together the items of one
 * sheikh that share a name, shows each suggested series with its lessons, and joins the ones chosen: to the sheikh's
 * series of that name, or to a new one. Nothing else of an item changes (its date, status and link stay).
 *
 * Every join is a batch in the option tawhed_fs_log (newest first, 100 kept): { id, time, name, series, made, items:
 * { post id => [ number before, number written ] } }. An undo takes out only the items still as that batch left them.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_FS_LOG = 'tawhed_fs_log';

/** The post types whose items may be lessons of a series. */
function tawhed_fs_types() {
	return array_values( array_map( fn( $s ) => $s['type'], array_filter( tawhed_sections(), fn( $s ) => ! empty( $s['series'] ) ) ) );
}

/** A name to compare by: its letters and numbers only, one writing for each letter. */
function tawhed_fs_key( $name ) {
	return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( tawhed_normalize_ar( html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' ) ) ) );
}

/**
 * What a title says: [ its number (0: none), the names its series may have, the likeliest first ].
 * «شرح الأصول الثلاثة، الدرس 5: باب الخوف» → 5, «شرح الأصول الثلاثة» (before the number), then the whole without the
 * number, then what follows it, then each part between the signs. The screen takes the one other lessons share.
 */
function tawhed_fs_read( $title ) {
	$clean = tawhed_clean_title( $title );
	$s     = tawhed_title_series( $clean );
	$names = $s ? array( $s['before'], $s['name'], $s['after'] ) : array();
	$parts = preg_split( '/\s*[|:؛،–—]\s*|\s*-\s+|\s+-\s*/u', $clean, -1, PREG_SPLIT_NO_EMPTY );
	foreach ( count( (array) $parts ) > 1 ? $parts : array() as $p ) {
		$ps      = tawhed_title_series( $p );
		$names[] = $ps ? $ps['name'] : $p;
	}
	$out = array();
	foreach ( $names as $n ) {
		$n = trim( (string) preg_replace( '/^[\s\-–—_|:،,.؛]+|[\s\-–—_|:،,.؛]+$/u', '', (string) $n ) );
		$k = tawhed_fs_key( $n );
		// One word is no name of a series, and these are kinds of items, not names.
		if ( count( preg_split( '/\s+/u', $n ) ) < 2 || mb_strlen( $n ) > 150 || in_array( $k, array( 'خطبهالجمعه', 'خطبهجمعه', 'محاضرهعامه', 'بثمباشر', 'مقطعقصير', 'كلمهقصيره', 'درسعلمي', 'دروسعلميه' ), true ) ) {
			continue;
		}
		$out[ $k ] = $out[ $k ] ?? array( $k, $n );
	}
	return array( $s ? (int) $s['order'] : 0, array_values( $out ) );
}

/** The series of the site: [ [ id, key, name, sheikh, lessons, numbers taken by type ] ]. */
function tawhed_fs_series() {
	global $wpdb;
	$who  = tawhed_series_sheikhs();
	$nums = array();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $wpdb->get_results( "SELECT t.term_id, p.post_type, m.meta_value AS n FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id AND t.taxonomy = 'tawhed_series' JOIN {$wpdb->posts} p ON p.ID = r.object_id AND p.post_status NOT IN ('trash','auto-draft') JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'tawhed_series_order' AND m.meta_value > 0" ) as $r ) {
		$nums[ (int) $r->term_id ][ $r->post_type ][] = (int) $r->n;
	}
	$out = array();
	foreach ( (array) get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) ) as $t ) {
		if ( $t instanceof WP_Term ) {
			$out[] = array(
				'id'     => $t->term_id,
				'key'    => tawhed_fs_key( $t->name ),
				'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
				'sheikh' => $who[ $t->term_id ][0] ?? 0,
				'count'  => (int) $t->count,
				'nums'   => (object) ( $nums[ $t->term_id ] ?? array() ),
			);
		}
	}
	return $out;
}

/** The sheikh's series of that name: his own, else one that has no lessons of anybody yet; 0 when there is none. */
function tawhed_fs_find( $name, $sheikh ) {
	$key  = tawhed_fs_key( $name );
	$free = 0;
	foreach ( tawhed_fs_series() as $s ) {
		if ( $s['key'] === $key ) {
			if ( (int) $s['sheikh'] === (int) $sheikh ) {
				return $s['id'];
			}
			$free = $free ?: ( $s['sheikh'] ? 0 : $s['id'] );
		}
	}
	return $free;
}

/** The log for the screen, without its items. */
function tawhed_fs_log_public() {
	$out = array();
	foreach ( (array) get_option( TAWHED_FS_LOG, array() ) as $b ) {
		$out[] = array( 'id' => $b['id'], 'time' => $b['time'], 'name' => $b['name'], 'made' => ! empty( $b['made'] ), 'n' => count( (array) $b['items'] ) );
	}
	return $out;
}

/** The items in no series, a page at a time (by id, so that joining some moves nothing). */
function tawhed_fs_items( WP_REST_Request $req ) {
	global $wpdb;
	$types = tawhed_fs_types();
	$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQLPlaceholders
	$posts = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title, p.post_type, p.post_status, p.post_date FROM {$wpdb->posts} p WHERE p.post_type IN ($in) AND p.post_status IN ('publish','draft','pending','future','private') AND p.ID > %d AND NOT EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id AND t.taxonomy = 'tawhed_series' WHERE r.object_id = p.ID ) ORDER BY p.ID LIMIT 300", array_merge( $types, array( (int) $req['after'] ) ) ) );
	// phpcs:enable
	$ids = array_map( 'intval', wp_list_pluck( $posts, 'ID' ) );
	update_object_term_cache( $ids, $types );
	update_postmeta_cache( $ids );
	$items = array();
	foreach ( $posts as $p ) {
		list( $n, $names ) = tawhed_fs_read( $p->post_title );
		$sk      = get_the_terms( (int) $p->ID, 'tawhed_sheikh' );
		$sk      = is_array( $sk ) ? reset( $sk ) : null;
		$items[] = array(
			'id'     => (int) $p->ID,
			'title'  => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'type'   => $p->post_type,
			'status' => $p->post_status,
			'date'   => substr( $p->post_date, 0, 10 ),
			'sheikh' => $sk ? (int) $sk->term_id : 0,
			'who'    => $sk ? html_entity_decode( $sk->name, ENT_QUOTES, 'UTF-8' ) : '',
			'n'      => (int) get_post_meta( (int) $p->ID, 'tawhed_series_order', true ) ?: $n,
			'names'  => $names,
		);
	}
	$out = array( 'items' => $items, 'next' => count( $posts ) === 300 ? (int) end( $ids ) : 0 );
	if ( ! (int) $req['after'] ) {
		$out += array( 'series' => tawhed_fs_series(), 'log' => tawhed_fs_log_public() );
	}
	return rest_ensure_response( $out );
}

/** Joins some lessons to a series: { name, sheikh, series (0: found by its name, or made), batch, items: [ { id, n } ] }. */
function tawhed_fs_join( WP_REST_Request $req ) {
	$log   = array_values( (array) get_option( TAWHED_FS_LOG, array() ) );
	$at    = array_search( (string) $req['batch'], array_column( $log, 'id' ), true );
	$batch = '' !== (string) $req['batch'] && false !== $at ? $log[ $at ] : null;
	$types = tawhed_fs_types();
	$todo  = array();
	foreach ( array_slice( (array) $req['items'], 0, 50 ) as $i ) {
		$id = absint( $i['id'] ?? 0 );
		$p  = $id ? get_post( $id ) : null;
		// Still in no series (someone may have put it in one since the list was made).
		if ( $p && in_array( $p->post_type, $types, true ) && 'trash' !== $p->post_status && current_user_can( 'edit_post', $id ) && ! wp_get_object_terms( $id, 'tawhed_series', array( 'fields' => 'ids' ) ) ) {
			$todo[ $id ] = min( 9998, absint( $i['n'] ?? 0 ) );
		}
	}
	if ( ! $todo ) {
		return rest_ensure_response( array( 'done' => array(), 'batch' => $batch ? $batch['id'] : '', 'log' => tawhed_fs_log_public() ) );
	}
	if ( ! $batch ) {
		$name = trim( sanitize_text_field( (string) $req['name'] ) );
		$term = (int) $req['series'];
		if ( $term && ! get_term( $term, 'tawhed_series' ) instanceof WP_Term ) {
			return new WP_Error( 'tawhed_fs', 'السلسلة لم تعد موجودة. أعد فتح الصفحة.', array( 'status' => 409 ) );
		}
		if ( ! $term && '' === tawhed_fs_key( $name ) ) {
			return new WP_Error( 'tawhed_fs', 'اكتب اسم السلسلة', array( 'status' => 400 ) );
		}
		$term = $term ?: tawhed_fs_find( $name, (int) $req['sheikh'] );
		$made = false;
		if ( ! $term ) {
			// Its own address: another sheikh may have a series of the same name.
			$t = wp_insert_term( wp_slash( $name ), 'tawhed_series', get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false, 'name' => $name, 'fields' => 'ids' ) ) ? array( 'slug' => 'series-' . strtolower( wp_generate_password( 10, false ) ) ) : array() );
			if ( is_wp_error( $t ) ) {
				return $t;
			}
			$term = (int) $t['term_id'];
			$made = true;
		}
		$batch = array( 'id' => strtolower( wp_generate_password( 12, false ) ), 'time' => current_time( 'Y-m-d H:i' ), 'name' => html_entity_decode( get_term( $term )->name, ENT_QUOTES, 'UTF-8' ), 'series' => $term, 'made' => $made, 'items' => array() );
		array_unshift( $log, $batch );
		$at = 0;
	}
	foreach ( $todo as $id => $n ) {
		$was                   = (int) get_post_meta( $id, 'tawhed_series_order', true );
		$batch['items'][ $id ] = array( $was, $n );
	}
	// The log first: a request cut in the middle still leaves its record.
	$log[ $at ] = $batch;
	update_option( TAWHED_FS_LOG, array_slice( $log, 0, 100 ), false );
	$done = array();
	foreach ( $todo as $id => $n ) {
		if ( ! is_wp_error( wp_set_object_terms( $id, array( (int) $batch['series'] ), 'tawhed_series' ) ) ) {
			update_post_meta( $id, 'tawhed_series_order', $n );
			$done[] = $id;
		}
	}
	tawhed_front_invalidate();
	return rest_ensure_response( array( 'done' => $done, 'batch' => $batch['id'], 'series' => (int) $batch['series'], 'log' => tawhed_fs_log_public() ) );
}

/** Takes a batch back: the items still in its series with the number it wrote; a series it made and left empty goes too. */
function tawhed_fs_undo( WP_REST_Request $req ) {
	$log = array_values( (array) get_option( TAWHED_FS_LOG, array() ) );
	$at  = array_search( (string) $req['batch'], array_column( $log, 'id' ), true );
	if ( false === $at ) {
		return new WP_Error( 'tawhed_fs', 'هذه الدفعة ليست في السجل', array( 'status' => 404 ) );
	}
	$b    = $log[ $at ];
	$term = (int) $b['series'];
	$back = 0;
	foreach ( (array) $b['items'] as $id => list( $was, $n ) ) {
		$now = wp_get_object_terms( $id, 'tawhed_series', array( 'fields' => 'ids' ) );
		if ( array( $term ) !== $now || (int) get_post_meta( $id, 'tawhed_series_order', true ) !== (int) $n || ! current_user_can( 'edit_post', $id ) ) {
			continue; // changed since: left as it is
		}
		wp_set_object_terms( $id, array(), 'tawhed_series' );
		update_post_meta( $id, 'tawhed_series_order', (int) $was );
		++$back;
	}
	$gone = false;
	if ( ! empty( $b['made'] ) && ! get_objects_in_term( $term, 'tawhed_series' ) && ! get_term_meta( $term, 'tawhed_image', true ) && ! get_term_meta( $term, 'tawhed_topic', true ) && '' === (string) term_description( $term ) ) {
		$gone = true === wp_delete_term( $term, 'tawhed_series' );
	}
	unset( $log[ $at ] );
	update_option( TAWHED_FS_LOG, array_values( $log ), false );
	tawhed_front_invalidate();
	return rest_ensure_response( array( 'back' => $back, 'of' => count( (array) $b['items'] ), 'gone' => $gone, 'log' => tawhed_fs_log_public() ) );
}

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/fix-series',
			array(
				array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => 'tawhed_fs_items', 'args' => array( 'after' => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ) ) ),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'callback'            => 'tawhed_fs_join',
					'args'                => array(
						'name'   => array( 'type' => 'string', 'default' => '', 'maxLength' => 200 ),
						'sheikh' => array( 'type' => 'integer', 'default' => 0 ),
						'series' => array( 'type' => 'integer', 'default' => 0 ),
						'batch'  => array( 'type' => 'string', 'default' => '' ),
						'items'  => array( 'type' => 'array', 'required' => true, 'maxItems' => 50, 'items' => array( 'type' => 'object', 'properties' => array( 'id' => array( 'type' => 'integer' ), 'n' => array( 'type' => 'integer', 'minimum' => 0 ) ) ) ),
					),
				),
			)
		);
		register_rest_route( 'tawhed/v1', '/fix-series/undo', array( 'methods' => 'POST', 'permission_callback' => $admin, 'callback' => 'tawhed_fs_undo', 'args' => array( 'batch' => array( 'type' => 'string', 'required' => true ) ) ) );
	}
);

add_action(
	'admin_menu',
	function () {
		$GLOBALS['tawhed_fix_series_hook'] = add_management_page( 'ضمّ المواد إلى سلاسلها', 'ضمّ المواد إلى سلاسلها', 'manage_options', 'tawhed-fix-series', 'tawhed_fix_series_render' );
	}
);

function tawhed_fix_series_render() {
	echo '<div class="wrap">' . tawhed_import_tabs( 'tawhed-fix-series' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
	?>
	<div class="tve" dir="rtl" id="tfs">
		<div class="tve-head"><h1><i class="ti ti-stack-2"></i> ضمّ المواد إلى سلاسلها</h1></div>
		<p class="hint">المواد التي بلا سلسلة، مجموعة حسب الاسم المشترك في عناوينها وشيخها. راجع كل سلسلة مقترحة، وعدّل اسمها وأرقام دروسها إن لزم، ثم اضغط «ضمّ المحدد».</p>
		<div class="tve-card"><div class="tve-body">
			<p id="tfsMsg" class="tve-loading">جارٍ قراءة العناوين…</p>
			<div class="tfs-bar" id="tfsBar" hidden>
				<label class="tfs-all"><input type="checkbox" id="tfsAll"> تحديد الكل</label>
				<input type="search" id="tfsQ" placeholder="ابحث في السلاسل المقترحة" aria-label="ابحث في السلاسل المقترحة">
				<button type="button" class="tve-btn pri" id="tfsGo" disabled><i class="ti ti-check"></i><span>ضمّ المحدد</span></button>
			</div>
			<div id="tfsList"></div>
		</div></div>
		<div class="tve-card" id="tfsLogCard" hidden><h2><i class="ti ti-history"></i>آخر ما ضُمّ</h2><div class="tve-body" id="tfsLog" style="max-height:420px;overflow:auto"></div></div>
	</div></div>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['tawhed_fix_series_hook'] ) || $hook !== $GLOBALS['tawhed_fix_series_hook'] ) {
			return;
		}
		$labels = array();
		foreach ( tawhed_sections() as $s ) {
			$labels[ $s['type'] ] = $s['single'];
		}
		wp_add_inline_style(
			'tawhed-admin',
			'.tfs-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}.tfs-bar #tfsGo{margin-inline-start:auto}.tfs-all{display:inline-flex;align-items:center;gap:8px;font:600 13.5px Cairo,sans-serif}'
			. '#tfs .tfs-bar input[type=search]{flex:0 1 260px;height:38px;padding:0 12px;border:1px solid #E2DACB;border-radius:10px;font:inherit;background:#fff;margin:0}'
			. '#tfs input[type=checkbox]{margin:0;flex:none}'
			. '.tfs-g{border:1px solid #ECE4D3;border-radius:14px;margin-bottom:10px;background:#fff}.tfs-g.on{border-color:#1F6B45}'
			. '.tfs-h{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:4px 12px;align-items:center;padding:12px 14px}.tfs-h .m{grid-column:2;color:#5F5847;font-size:13px;line-height:1.9}'
			. '#tfs .tfs-h input[type=text]{width:100%;max-width:520px;height:38px;padding:0 12px;border:1px solid #E2DACB;border-radius:10px;font:700 14px Cairo,sans-serif;background:#fff;margin:0}'
			. '.tfs-tag{display:inline-block;padding:1px 10px;border-radius:99px;font-weight:600;font-size:12px;background:#EAF5EE;color:#1F6B45;margin-inline-end:6px}.tfs-tag.new{background:#F7F0DC;color:#7A5A12}.tfs-w{color:#8A5A00}'
			. '.tfs-l{list-style:none;margin:0;padding:0 14px 10px;border-top:1px solid #F1EBDD}.tfs-l li{display:grid;grid-template-columns:auto 64px minmax(0,1fr) auto;gap:10px;align-items:center;padding:7px 0;margin:0;border-bottom:1px solid #F6F1E6;font-size:13px}.tfs-l li:last-child{border:0}'
			. '#tfs .tfs-l input[type=number]{width:64px;height:32px;padding:0 6px;text-align:center;border:1px solid #E2DACB;border-radius:8px;margin:0;min-height:0}#tfs .tfs-l input.dup{border-color:#B3261E;background:#FDF1F0}.tfs-l a{overflow-wrap:anywhere;color:inherit;text-decoration:none}.tfs-l a:hover{text-decoration:underline}.tfs-l small{color:#7A7363;white-space:nowrap}'
			. '.tfs-lg{display:flex;gap:10px;align-items:center;padding:8px 0;border-bottom:1px dashed #ECE4D3;font-size:13px}.tfs-lg:last-child{border:0}.tfs-lg span{flex:1;min-width:0;overflow-wrap:anywhere}'
			. '@media(max-width:700px){.tfs-bar #tfsGo,#tfs .tfs-bar input[type=search]{flex:1 1 100%;justify-content:center;margin-inline-start:0}.tfs-h{grid-template-columns:auto minmax(0,1fr);padding:12px 10px}.tfs-h>.tve-btn{grid-column:2;justify-self:start}.tfs-l{padding:0 10px 8px}.tfs-l li{grid-template-columns:auto 56px minmax(0,1fr)}.tfs-l small{grid-column:3;white-space:normal}#tfs .tfs-l input[type=number]{width:56px}}'
		);
		wp_enqueue_script( 'tawhed-fix-series', TAWHED_URI . '/assets/admin/fix-series.js', array( 'tawhed-admin-common', 'wp-api-fetch' ), TAWHED_VERSION, true );
		wp_add_inline_script( 'tawhed-fix-series', 'window.TAWHED_FS=' . wp_json_encode( array( 'labels' => $labels, 'edit' => admin_url( 'post.php?action=edit&post=' ), 'order' => admin_url( 'admin.php?page=tawhed-series&order=' ) ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ';', 'before' );
	}
);
