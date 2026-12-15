<?php
/**
 * «النقل من الموقع القديم»: Baraem's episodes were ordinary WordPress posts, each with a Google Drive (or YouTube) player
 * in its text, filed under a category tree: a section (مرح، مغامرات، حكايات، تعلّم) → a series (a category under it).
 * This tool copies them into the new sections, on this same site:
 *   top category    → a section (a term of baraem_video_cat, or baraem_audio_cat), with its colour, picture and order;
 *   child category  → a series (baraem_series) listed under that section, with its picture and colour;
 *   post            → an item (baraem_video by default): the same title, date, picture (the same attachment, not a copy),
 *                     the player's link, the rest of its text as its description, and its number in the series
 *                     (the old site numbered episodes by date: the same order is kept).
 * The old posts are never changed (only read); «المحتوى القديم» hides them afterwards and keeps their links leading to
 * the new items. An old post is copied once only, whatever happens (two tabs, a retry): its id is kept on the item
 * (baraem_source_id) and checked by the server.
 *
 * The work is done by the server in small batches (40 posts a request) that the screen asks for one after the other,
 * so the site is never held for long. Right after the theme is switched on, opening the dashboard leads here and the
 * import runs by itself.
 *
 * Options: baraem_import_mapping  old category id => [ role: section|series|none|ignore, type: video|audio ]
 *          baraem_import_catmap   old category id => [ taxonomy, new term id ]   (also read by revert.php and helpers.php)
 *          baraem_import_pending / baraem_import_done
 *
 * REST (baraem/v1, manage_options): GET importer/plan · POST importer/mapping · POST importer/prepare
 *                                   POST importer/run · POST importer/finish
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Where an item came from ---------- */

add_action(
	'init',
	function () {
		foreach ( baraem_sections() as $s ) {
			// Written by the importer on the server only. Not in REST: a contributor could otherwise tie a draft to an old post
			// (its redirects, «مراجعة المسودات»), and anyone could read where each item came from.
			register_post_meta( $s['type'], 'baraem_source_id', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => fn( $v ) => absint( $v ), 'auth_callback' => fn() => current_user_can( 'manage_options' ) ) );
			register_post_meta( $s['type'], 'baraem_source_url', array( 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => fn( $v ) => esc_url_raw( (string) $v ), 'auth_callback' => fn() => current_user_can( 'manage_options' ) ) );
		}
	},
	20
);

/* ---------- The plan: the old categories and what each becomes ---------- */

/** The old categories with their posts (published or private, not the revert tool's copies), as a tree. */
function baraem_import_old_cats() {
	global $wpdb;
	$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	// Posts per category, counted the way the import reads them.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$rows  = $wpdb->get_results( "SELECT tt.term_id AS id, COUNT(*) AS n FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'category' JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type = 'post' AND p.post_status IN ('publish','private','future') GROUP BY tt.term_id" );
	$count = array();
	foreach ( (array) $rows as $r ) {
		$count[ (int) $r->id ] = (int) $r->n;
	}
	$out = array();
	foreach ( $terms as $t ) {
		$out[ $t->term_id ] = array(
			'id'     => $t->term_id,
			'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'parent' => (int) $t->parent,
			'count'  => $count[ $t->term_id ] ?? 0,
			'color'  => (string) sanitize_hex_color( (string) get_term_meta( $t->term_id, 'baraem_color', true ) ),
			'image'  => (string) wp_get_attachment_image_url( (int) get_term_meta( $t->term_id, 'baraem_image', true ), 'thumbnail' ),
			'order'  => (int) get_term_meta( $t->term_id, 'baraem_order', true ),
			'hide'   => '1' === get_term_meta( $t->term_id, 'baraem_hide', true ),
		);
	}
	return $out;
}

/** The depth of a category in the tree (0: a top category). */
function baraem_import_depth( $cats, $id ) {
	$d = 0;
	while ( ! empty( $cats[ $id ]['parent'] ) && isset( $cats[ $cats[ $id ]['parent'] ] ) && $d < 10 ) {
		$id = $cats[ $id ]['parent'];
		++$d;
	}
	return $d;
}

/** The top category of a category. */
function baraem_import_top( $cats, $id ) {
	$n = 0;
	while ( ! empty( $cats[ $id ]['parent'] ) && isset( $cats[ $cats[ $id ]['parent'] ] ) && $n++ < 10 ) {
		$id = $cats[ $id ]['parent'];
	}
	return $id;
}

/**
 * What the owner chose to move from the old site (December 2026), by section:
 *   false            the whole section stays behind;
 *   ['keep' => […]]  only these series are moved;
 *   ['drop' => […]]  every series is moved but these.
 * A section not listed is moved whole.
 */
function baraem_import_plan() {
	return array(
		'مرح'     => false,
		'مغامرات' => array( 'keep' => array( 'أفلام أبطال', 'الفاتحون (صقور الأرض)', 'المهند وفريق النينجا' ) ),
		'حكايات'  => array( 'keep' => array( 'أفلام حكايات', 'الابن البار', 'بستان الخير', 'حكايات العم حكيم', 'حكايات الفوانيس', 'حكايات جدي', 'حكايات من الغابة', 'روكي' ) ),
		'تعلّم'   => array( 'drop' => array( 'أناشيد', 'أناشيد الأرقام', 'بيبي باص', 'روبي', 'سوبر ماما' ) ),
	);
}

/** Single episodes (films) that stay behind, by their title, inside series that are moved. */
function baraem_import_plan_skip_titles() {
	return array(
		// أفلام أبطال
		'سيف الشجاع', 'كنز الحياة', 'بطل البحار', 'عثمان الفتى الأندلسي', 'سلام وفرسان الخير',
		// أفلام حكايات
		'غابة الغضنفر', 'فلم علي بابا والأربعين لصًا', 'حكايات باح ياباح', 'فارس الجوهرة', 'السارق خنشور', 'التوكل على الله',
	);
}

/** A name compared without diacritics, hamza forms or spaces («تعلم» = «تعلّم», «الفاتحون» = «الفاتحون (صقور الأرض)» no). */
function baraem_import_norm( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) );
	$s = str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), $s );
	return preg_replace( '/\s+/u', '', $s );
}

/** The plan's role for one old category ('ignore' | 'section' | 'series'), or '' when the plan says nothing. */
function baraem_import_plan_role( $cats, $id ) {
	$plan = array();
	foreach ( baraem_import_plan() as $name => $rule ) {
		$plan[ baraem_import_norm( $name ) ] = $rule;
	}
	$top  = baraem_import_top( $cats, $id );
	$key  = baraem_import_norm( $cats[ $top ]['name'] ?? '' );
	if ( ! array_key_exists( $key, $plan ) ) {
		return '';
	}
	$rule = $plan[ $key ];
	if ( false === $rule ) {
		return 'ignore';
	}
	if ( $top === $id ) {
		return 'section';
	}
	$name = baraem_import_norm( $cats[ $id ]['name'] );
	$in   = fn( $list ) => in_array( $name, array_map( 'baraem_import_norm', $list ), true );
	if ( isset( $rule['keep'] ) ) {
		return $in( $rule['keep'] ) ? 'series' : 'ignore';
	}
	if ( isset( $rule['drop'] ) ) {
		return $in( $rule['drop'] ) ? 'ignore' : 'series';
	}
	return '';
}

/** The saved mapping, completed with the default for every category not decided yet. */
function baraem_import_mapping( $cats = null ) {
	$cats  = $cats ?? baraem_import_old_cats();
	$saved = (array) get_option( 'baraem_import_mapping', array() );
	$def   = (int) get_option( 'default_category' );
	$out   = array();
	foreach ( $cats as $id => $c ) {
		$row = is_array( $saved[ $id ] ?? null ) ? $saved[ $id ] : array();
		$top = 0 === baraem_import_depth( $cats, $id );
		// Default: a top category is a section of المرئيات, a category under it a series. The default category
		// («غير مصنف») and empty top categories with nothing under them are left out.
		$kids = array_filter( $cats, fn( $x ) => $x['parent'] === $id );
		$role = $top ? ( $id === $def || ( ! $c['count'] && ! $kids ) ? 'ignore' : 'section' ) : 'series';
		// The owner's choice of what is moved (baraem_import_plan()), unless changed on the import's screen.
		$plan = baraem_import_plan_role( $cats, $id );
		if ( $plan ) {
			$role = $plan;
		}
		$out[ $id ] = array(
			'role' => in_array( $row['role'] ?? '', array( 'section', 'series', 'none', 'ignore' ), true ) ? $row['role'] : $role,
			'type' => in_array( $row['type'] ?? '', array( 'video', 'audio' ), true ) ? $row['type'] : 'video',
		);
		// A top category is a section or left out; a category under it is a series, its section only, or left out.
		if ( $top && ! in_array( $out[ $id ]['role'], array( 'section', 'ignore' ), true ) ) {
			$out[ $id ]['role'] = 'section';
		}
		if ( ! $top && 'section' === $out[ $id ]['role'] ) {
			$out[ $id ]['role'] = 'series';
		}
	}
	return $out;
}

/** Old posts still to copy: [ids] ($limit), or how many with $count. */
function baraem_import_todo( $limit = 0, $count = false ) {
	global $wpdb;
	$types = "'" . implode( "','", array_map( 'esc_sql', baraem_types() ) ) . "'";
	$sql   = "FROM {$wpdb->posts} p WHERE p.post_type = 'post' AND p.post_status IN ('publish','private','future')
		AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} r WHERE r.post_id = p.ID AND r.meta_key = 'baraem_reverted_from' )
		AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} s JOIN {$wpdb->posts} n ON n.ID = s.post_id AND n.post_type IN ($types) WHERE s.meta_key = 'baraem_source_id' AND s.meta_value = CAST(p.ID AS CHAR) )";
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	if ( $count ) {
		return (int) $wpdb->get_var( "SELECT COUNT(*) $sql" );
	}
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT p.ID $sql ORDER BY p.post_date ASC, p.ID ASC LIMIT %d", max( 1, (int) $limit ) ) ) );
	// phpcs:enable
}

/** How many items were made by the import (trash aside). */
function baraem_import_made() {
	global $wpdb;
	$types = "'" . implode( "','", array_map( 'esc_sql', baraem_types() ) ) . "'";
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = 'baraem_source_id' WHERE p.post_type IN ($types) AND p.post_status <> 'trash'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
}

/* ---------- Step 1: the sections and series ---------- */

/** A term of $taxonomy named $name (found or made). → term id, or 0. */
function baraem_import_term( $name, $taxonomy, $slug = '' ) {
	$have = term_exists( $name, $taxonomy );
	if ( $have ) {
		return (int) ( is_array( $have ) ? $have['term_id'] : $have );
	}
	$args = $slug ? array( 'slug' => $slug ) : array();
	$r    = wp_insert_term( $name, $taxonomy, $args );
	if ( is_wp_error( $r ) && $slug ) {
		$r = wp_insert_term( $name, $taxonomy ); // the slug is taken (an old term of the same name): WordPress picks one
	}
	if ( is_wp_error( $r ) ) {
		return (int) ( $r->get_error_data( 'term_exists' ) ?: 0 );
	}
	return (int) $r['term_id'];
}

/** Makes (or finds) the sections and series of the mapping, with their colour, picture and order. → the catmap. */
function baraem_import_prepare() {
	$cats = baraem_import_old_cats();
	$map  = baraem_import_mapping( $cats );
	$out  = array();
	$secs = baraem_sections();
	// Sections first, so the series can point at them.
	foreach ( $map as $id => $m ) {
		if ( 'section' !== $m['role'] ) {
			continue;
		}
		$c   = $cats[ $id ];
		$tax = $secs[ $m['type'] ]['cat'][0];
		$old = get_term( $id, 'category' );
		$tid = baraem_import_term( $c['name'], $tax, $old && ! is_wp_error( $old ) ? $old->slug : '' );
		if ( ! $tid ) {
			continue;
		}
		$out[ $id ] = array( $tax, $tid );
		foreach ( array( 'baraem_color', 'baraem_image', 'baraem_order', 'baraem_hide' ) as $k ) {
			$v = get_term_meta( $id, $k, true );
			if ( '' !== $v && '' === (string) get_term_meta( $tid, $k, true ) ) {
				update_term_meta( $tid, $k, $v );
			}
		}
	}
	foreach ( $map as $id => $m ) {
		if ( 'series' !== $m['role'] ) {
			continue;
		}
		$top = baraem_import_top( $cats, $id );
		if ( empty( $out[ $top ] ) ) {
			continue; // its section is left out: so are its series
		}
		$c   = $cats[ $id ];
		$old = get_term( $id, 'category' );
		$tid = baraem_import_term( $c['name'], 'baraem_series', $old && ! is_wp_error( $old ) ? $old->slug : '' );
		if ( ! $tid ) {
			continue;
		}
		$out[ $id ] = array( 'baraem_series', $tid );
		if ( ! (int) get_term_meta( $tid, 'baraem_cat', true ) ) {
			update_term_meta( $tid, 'baraem_cat', (int) $out[ $top ][1] );
		}
		$img = (int) get_term_meta( $id, 'baraem_image', true );
		if ( $img && '' === (string) get_term_meta( $tid, 'baraem_image', true ) ) {
			update_term_meta( $tid, 'baraem_image', esc_url_raw( (string) wp_get_attachment_image_url( $img, 'medium_large' ) ) );
		}
		foreach ( array( 'baraem_color', 'baraem_order' ) as $k ) {
			$v = get_term_meta( $id, $k, true );
			if ( '' !== $v && '' === (string) get_term_meta( $tid, $k, true ) ) {
				update_term_meta( $tid, $k, 'baraem_color' === $k ? sanitize_hex_color( $v ) : (int) $v );
			}
		}
		if ( '' !== trim( (string) $old->description ) ) {
			wp_update_term( $tid, 'baraem_series', array( 'description' => $old->description ) );
		}
	}
	update_option( 'baraem_import_catmap', $out + (array) get_option( 'baraem_import_catmap', array() ), false );
	baraem_front_invalidate();
	return $out;
}

/* ---------- Step 2: the posts ---------- */

/** The players in an old post's text: [ [kind, url, drive/youtube id], … ] in order. */
function baraem_import_players( $html ) {
	$out = array();
	if ( preg_match_all( '#<iframe[^>]+src=["\']([^"\']+)["\']#i', (string) $html, $m ) ) {
		foreach ( $m[1] as $src ) {
			$src = html_entity_decode( $src, ENT_QUOTES, 'UTF-8' );
			$src = 0 === strpos( $src, '//' ) ? 'https:' . $src : $src;
			$d   = baraem_detect_link( $src );
			if ( 'drive' === $d['kind'] ) {
				$out[] = array( 'drive', 'https://drive.google.com/file/d/' . $d['drive_id'] . '/view', $d['drive_id'] );
			} elseif ( 'youtube' === $d['kind'] ) {
				$out[] = array( 'youtube', 'https://www.youtube.com/watch?v=' . $d['youtube_id'], $d['youtube_id'] );
			}
		}
	}
	// A YouTube or Drive address alone on its line (WordPress shows it as a player), or a [video] / <video> file.
	if ( ! $out && preg_match_all( '#(?:^|>|\s)(https?://[^\s<"\']+)#i', (string) $html, $m ) ) {
		foreach ( $m[1] as $u ) {
			$d = baraem_detect_link( $u );
			if ( in_array( $d['kind'], array( 'drive', 'youtube', 'video', 'audio' ), true ) ) {
				$out[] = array( 'drive' === $d['kind'] ? 'drive' : ( 'youtube' === $d['kind'] ? 'youtube' : 'file' ), $u, $d['drive_id'] ?? ( $d['youtube_id'] ?? '' ), $d['kind'] );
			}
		}
	}
	return $out;
}

/** The old post's text without its players and empty blocks: what is left is the item's description. */
function baraem_import_rest_text( $html ) {
	$html = preg_replace( '#<iframe\b[^>]*>.*?</iframe>#is', '', (string) $html );
	$html = preg_replace( '#<!-- /?wp:[^>]*-->#', '', $html );
	$html = preg_replace( '#<(p|div|figure)[^>]*>\s*(&nbsp;|\xC2\xA0)?\s*</\1>#i', '', $html );
	return trim( $html );
}

/** Copies one old post. → [new id, status, note]. */
function baraem_import_one( $post_id, $cats, $map, $catmap ) {
	$p = get_post( $post_id );
	if ( ! $p || 'post' !== $p->post_type ) {
		return array( 0, '', 'ليس منشورًا' );
	}
	$terms   = wp_get_post_categories( $post_id );
	$section = 0;
	$sec_tax = '';
	$series  = 0;
	$type    = 'video';
	// The deepest category decides: a series (with its section), else a section.
	usort( $terms, fn( $a, $b ) => baraem_import_depth( $cats, $b ) - baraem_import_depth( $cats, $a ) );
	foreach ( $terms as $cid ) {
		$m = $map[ $cid ] ?? null;
		if ( ! $m || 'ignore' === $m['role'] ) {
			continue;
		}
		$top = baraem_import_top( $cats, $cid );
		if ( empty( $catmap[ $top ] ) ) {
			continue;
		}
		if ( ! $section ) {
			list( $sec_tax, $section ) = $catmap[ $top ];
			$type                      = $map[ $top ]['type'] ?? 'video';
		}
		if ( ! $series && 'series' === $m['role'] && ! empty( $catmap[ $cid ] ) ) {
			$series = (int) $catmap[ $cid ][1];
		}
	}
	if ( ! $section ) {
		// No category kept: left out, unless the post has no category at all (then it waits as a draft of المرئيات).
		// WordPress's default category («غير مصنف») counts as no category: its posts wait as drafts, never lost.
		$def         = (int) get_option( 'default_category' );
		$all_ignored = (bool) array_filter( $terms, fn( $c ) => $c !== $def && isset( $map[ $c ] ) && 'ignore' === $map[ $c ]['role'] );
		if ( $all_ignored ) {
			return array( 0, 'skip', 'تصنيفه مستبعد' );
		}
	}
	// A film the owner chose not to move.
	if ( in_array( baraem_import_norm( $p->post_title ), array_map( 'baraem_import_norm', baraem_import_plan_skip_titles() ), true ) ) {
		return array( 0, 'skip', 'لا يُنقل (بحسب الاختيار)' );
	}
	$players = baraem_import_players( $p->post_content );
	$main    = $players[0] ?? null;
	// A sound file only: an audio item.
	if ( $main && 'file' === $main[0] && 'audio' === ( $main[3] ?? '' ) ) {
		$type = 'audio';
	}
	$s       = baraem_sections()[ $type ];
	$status  = ( $main && $section && in_array( $p->post_status, array( 'publish', 'private', 'future' ), true ) ) ? $p->post_status : 'draft';
	$meta    = array(
		'baraem_source_id'  => $post_id,
		'baraem_source_url' => get_permalink( $p ),
	);
	if ( $main ) {
		$meta['baraem_media_url']  = $main[1];
		$meta['baraem_media_kind'] = $main[0];
		$meta['baraem_youtube_id'] = 'youtube' === $main[0] ? $main[2] : '';
	}
	$manual = (int) get_post_meta( $post_id, 'baraem_episode', true ); // the old site's own episode number, when set
	if ( $manual > 0 ) {
		$meta['baraem_series_order'] = $manual;
	}
	// Further players (a second part of the episode): kept as attachments, so nothing is lost.
	$extra = array();
	foreach ( array_slice( $players, 1 ) as $i => $x ) {
		$extra[] = array( 'title' => 'الجزء ' . ( $i + 2 ), 'url' => $x[1] );
	}
	if ( $extra ) {
		$meta['baraem_attachments'] = $extra;
	}
	$new = wp_insert_post(
		array(
			'post_type'     => $s['type'],
			'post_status'   => $status,
			'post_title'    => $p->post_title,
			'post_content'  => baraem_import_rest_text( $p->post_content ),
			'post_excerpt'  => $p->post_excerpt,
			'post_date'     => $p->post_date,
			'post_date_gmt' => $p->post_date_gmt,
			'post_author'   => $p->post_author,
			'meta_input'    => $meta,
		),
		true
	);
	if ( is_wp_error( $new ) ) {
		return array( 0, '', $new->get_error_message() );
	}
	if ( $section && $s['cat'] && $sec_tax === $s['cat'][0] ) {
		wp_set_object_terms( $new, array( (int) $section ), $sec_tax );
	}
	if ( $series && $s['series'] ) {
		wp_set_object_terms( $new, array( $series ), 'baraem_series' );
	}
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb ) {
		set_post_thumbnail( $new, $thumb ); // the same picture, not a copy
	}
	$note = $main ? '' : 'بلا مشغّل معروف: حُفظت مسودة';
	if ( $main && ! $section ) {
		$note = 'بلا قسم: حُفظت مسودة';
	}
	return array( (int) $new, $status, $note );
}

/* ---------- Step 3: episode numbers, old links ---------- */

/** Every series' episodes without a number get one, by date (the old site's order), after the numbered ones. */
function baraem_import_number() {
	$done = 0;
	$ids  = get_terms( array( 'taxonomy' => 'baraem_series', 'hide_empty' => false, 'fields' => 'ids' ) );
	foreach ( is_wp_error( $ids ) ? array() : $ids as $sid ) {
		$items = get_posts(
			array(
				'post_type'      => baraem_types(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => array( 'date' => 'ASC', 'ID' => 'ASC' ),
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => 'baraem_series', 'terms' => (int) $sid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$taken = array();
		foreach ( $items as $it ) {
			$n = (int) get_post_meta( $it->ID, 'baraem_series_order', true );
			if ( $n ) {
				$taken[ $n ] = true;
			}
		}
		$next = 1;
		foreach ( $items as $it ) {
			if ( (int) get_post_meta( $it->ID, 'baraem_series_order', true ) ) {
				continue;
			}
			while ( isset( $taken[ $next ] ) ) {
				++$next;
			}
			update_post_meta( $it->ID, 'baraem_series_order', $next );
			$taken[ $next ] = true;
			++$done;
		}
	}
	return $done;
}

/* ---------- Screen ---------- */

add_action(
	'admin_menu',
	function () {
		$GLOBALS['baraem_importer_hook'] = add_management_page( 'النقل من الموقع القديم', 'النقل من الموقع القديم', 'manage_options', 'baraem-importer', 'baraem_importer_render' );
	}
);

function baraem_importer_render() {
	echo '<div class="wrap">' . baraem_import_tabs( 'baraem-importer' ) . '<div id="baraem-screen" class="tve tvi" dir="rtl"><p class="tve-loading">' . esc_html( 'جارٍ تحميل أداة النقل…' ) . '</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped
}

/** Everything the screen needs at once. */
function baraem_importer_data() {
	$cats = baraem_import_old_cats();
	return array(
		'cats'     => array_values( $cats ),
		'mapping'  => (object) baraem_import_mapping( $cats ),
		'todo'     => baraem_import_todo( 0, true ),
		'made'     => baraem_import_made(),
		'auto'     => (bool) get_option( 'baraem_import_pending' ) && ! get_option( 'baraem_import_done' ),
		'done'     => (string) get_option( 'baraem_import_done', '' ),
		'hidden'   => function_exists( 'baraem_old_hidden_count' ) ? baraem_old_hidden_count() : 0,
		'sections' => array_map( fn( $s ) => $s['plural'], array_intersect_key( baraem_sections(), array_flip( array( 'video', 'audio' ) ) ) ),
		'links'    => array(
			'video'  => baraem_screen_url( 'video', 'library' ),
			'audio'  => baraem_screen_url( 'audio', 'library' ),
			'series' => baraem_manage_url( 'series' ),
			'drafts' => admin_url( 'tools.php?page=baraem-fix-drafts' ),
			'old'    => admin_url( 'tools.php?page=baraem-old-content' ),
			'cats'   => admin_url( 'edit-tags.php?taxonomy=baraem_video_cat&post_type=baraem_video' ),
		),
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( empty( $GLOBALS['baraem_importer_hook'] ) || $hook !== $GLOBALS['baraem_importer_hook'] ) {
			return;
		}
		baraem_enqueue_admin_base();
		wp_enqueue_style( 'baraem-importer', BARAEM_URI . '/assets/admin/importer.css', array( 'baraem-admin' ), baraem_asset_ver( 'assets/admin/importer.css' ) );
		wp_enqueue_script( 'baraem-importer', BARAEM_URI . '/assets/admin/importer.js', array( 'wp-api-fetch', 'baraem-admin-common' ), baraem_asset_ver( 'assets/admin/importer.js' ), true );
		wp_add_inline_script( 'baraem-importer', 'window.BARAEM_IMP = ' . wp_json_encode( baraem_importer_data(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);

/* ---------- REST ---------- */

add_action(
	'rest_api_init',
	function () {
		$admin = fn() => current_user_can( 'manage_options' );
		register_rest_route( 'baraem/v1', '/importer/plan', array( 'methods' => 'GET', 'permission_callback' => $admin, 'callback' => fn() => rest_ensure_response( baraem_importer_data() ) ) );
		register_rest_route(
			'baraem/v1',
			'/importer/mapping',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'args'                => array( 'mapping' => array( 'required' => true, 'type' => 'object' ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$clean = array();
					foreach ( (array) $req['mapping'] as $id => $row ) {
						$id = absint( $id );
						if ( $id && is_array( $row ) ) {
							$clean[ $id ] = array(
								'role' => in_array( $row['role'] ?? '', array( 'section', 'series', 'none', 'ignore' ), true ) ? $row['role'] : 'ignore',
								'type' => in_array( $row['type'] ?? '', array( 'video', 'audio' ), true ) ? $row['type'] : 'video',
							);
						}
					}
					update_option( 'baraem_import_mapping', $clean, false );
					return rest_ensure_response( (object) baraem_import_mapping() );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/importer/prepare',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => fn() => rest_ensure_response( array( 'catmap' => (object) baraem_import_prepare(), 'todo' => baraem_import_todo( 0, true ) ) ),
			)
		);
		// A batch of old posts; the screen asks again until nothing is left.
		register_rest_route(
			'baraem/v1',
			'/importer/run',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function () {
					// One request at a time: a second tab waits for the first instead of copying the same posts.
					if ( get_transient( 'baraem_import_lock' ) ) {
						return new WP_Error( 'baraem_import_busy', 'النقل يعمل الآن في نافذة أخرى.', array( 'status' => 409 ) );
					}
					set_transient( 'baraem_import_lock', 1, 60 );
					wp_defer_term_counting( true );
					$cats   = baraem_import_old_cats();
					$map    = baraem_import_mapping( $cats );
					$catmap = (array) get_option( 'baraem_import_catmap', array() );
					$done   = array();
					$skip   = array_map( 'intval', (array) get_option( 'baraem_import_skipped', array() ) );
					foreach ( baraem_import_todo( 40 + count( $skip ) ) as $id ) {
						if ( in_array( $id, $skip, true ) ) {
							continue;
						}
						if ( count( $done ) >= 40 ) {
							break;
						}
						list( $new, $status, $note ) = baraem_import_one( $id, $cats, $map, $catmap );
						if ( ! $new ) {
							$skip[] = $id; // never asked again in this run
						}
						$done[] = array( 'old' => $id, 'id' => $new, 'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'status' => $status, 'note' => $note );
					}
					update_option( 'baraem_import_skipped', array_values( array_unique( $skip ) ), false );
					wp_defer_term_counting( false );
					delete_transient( 'baraem_import_lock' );
					return rest_ensure_response( array( 'done' => $done, 'left' => max( 0, baraem_import_todo( 0, true ) - count( $skip ) ), 'made' => baraem_import_made() ) );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/importer/finish',
			array(
				'methods'             => 'POST',
				'permission_callback' => $admin,
				'callback'            => function () {
					$numbered = baraem_import_number();
					$links    = function_exists( 'baraem_old_remember_links' ) ? baraem_old_remember_links() : 0;
					delete_option( 'baraem_import_skipped' );
					update_option( 'baraem_import_done', current_time( 'mysql' ), false );
					delete_option( 'baraem_import_pending' );
					baraem_front_invalidate();
					return rest_ensure_response( array( 'numbered' => $numbered, 'links' => $links, 'made' => baraem_import_made() ) );
				},
			)
		);
	}
);

/* ---------- Switched on: the import runs by itself ---------- */

add_action(
	'after_switch_theme',
	function () {
		if ( ! get_option( 'baraem_import_done' ) ) {
			update_option( 'baraem_import_pending', 1, false );
			delete_option( 'baraem_import_redirected' );
		}
	}
);
// Once, from the dashboard's home (never the themes screen): it leads to the import, which runs by itself.
add_action(
	'admin_init',
	function () {
		if ( ! get_option( 'baraem_import_pending' ) || get_option( 'baraem_import_done' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		global $pagenow;
		$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ( ( 'index.php' === $pagenow && '' === $page ) || 'baraem-dashboard' === $page ) && ! is_network_admin() && ! get_option( 'baraem_import_redirected' ) ) {
			update_option( 'baraem_import_redirected', 1, false );
			wp_safe_redirect( admin_url( 'tools.php?page=baraem-importer' ) );
			exit;
		}
	}
);

// The import keeps the old post's id on its item: an item with the same id is refused (never two copies).
add_action(
	'init',
	function () {
		foreach ( baraem_sections() as $s ) {
			add_filter(
				'rest_pre_insert_' . $s['type'],
				function ( $prepared, WP_REST_Request $req ) {
					$meta = (array) ( $req['meta'] ?? array() );
					$src  = absint( $meta['baraem_source_id'] ?? 0 );
					if ( ! $src || ! empty( $prepared->ID ) ) {
						return $prepared;
					}
					$have = get_posts(
						array(
							'post_type'      => baraem_types(),
							'post_status'    => 'any',
							'posts_per_page' => 1,
							'fields'         => 'ids',
							'no_found_rows'  => true,
							'meta_query'     => array( array( 'key' => 'baraem_source_id', 'value' => (string) $src ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					);
					return $have ? new WP_Error( 'baraem_duplicate', 'منقول سابقًا', array( 'status' => 409, 'id' => (int) $have[0] ) ) : $prepared;
				},
				10,
				2
			);
		}
	},
	30
);
