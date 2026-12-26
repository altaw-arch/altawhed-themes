<?php
/**
 * «الرجوع إلى الشكل السابق»: before leaving this theme for an ordinary WordPress theme, every item added with it (videos,
 * audio, recitations, books, consultations, magazine issues, articles) is copied as an ordinary WordPress post, the way the
 * old site's posts are: the video or audio in the text, the PDF as a link, the question then the answer, the picture, the
 * categories (the old site's own ones where the importer's mapping knows them) and the date.
 *
 * Nothing is ever deleted: neither the old posts nor this theme's items. An item already copied is not copied twice.
 * Items imported from the old posts are skipped by default (their originals are still there), unless asked for (when the
 * site moved to a new host without the old posts).
 */

defined( 'ABSPATH' ) || exit;

/** The theme's item types. */
function tawhed_revert_types() {
	return array_values( array_map( fn( $s ) => $s['type'], tawhed_sections() ) );
}

/** Items still to copy: [ids, total]. With $all, the imported ones too. */
function tawhed_revert_pending( $all, $limit = 0 ) {
	$meta = array( array( 'key' => 'tawhed_reverted_post', 'compare' => 'NOT EXISTS' ) );
	if ( ! $all ) {
		$meta[]             = array( 'key' => 'tawhed_source_id', 'compare' => 'NOT EXISTS' );
		$meta['relation'] = 'AND';
	}
	$q = new WP_Query(
		array(
			'post_type'      => tawhed_revert_types(),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => $limit ? $limit : 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return array( $q->posts, (int) $q->found_posts );
}

/** Counts for the screen. */
function tawhed_revert_counts() {
	$done = new WP_Query( array( 'post_type' => tawhed_revert_types(), 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => 'tawhed_reverted_post' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return array(
		'new'      => tawhed_revert_pending( false )[1],
		'imported' => tawhed_revert_pending( true )[1] - tawhed_revert_pending( false )[1],
		'done'     => (int) $done->found_posts,
	);
}

/** An ordinary category for a name (found or made). */
function tawhed_revert_category( $name, $parent = 0 ) {
	$name = trim( (string) $name );
	if ( '' === $name ) {
		return 0;
	}
	$t = term_exists( $name, 'category', $parent );
	if ( $t ) {
		return (int) $t['term_id'];
	}
	$r = wp_insert_term( $name, 'category', array( 'parent' => $parent ) );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}

/** The ordinary categories for an item: the old site's own where the importer's mapping knows them, else by name. */
function tawhed_revert_categories( $id, $key, $s ) {
	$map  = (array) get_option( 'tawhed_import_mapping', array() );
	$old  = fn( $cid ) => ( $cid && ( $t = get_term( (int) $cid, 'category' ) ) && ! is_wp_error( $t ) ) ? (int) $cid : 0;
	$find = function ( $test ) use ( $map, $old ) {
		foreach ( $map as $cid => $row ) {
			if ( is_array( $row ) && $test( $row ) && $old( $cid ) ) {
				return (int) $cid;
			}
		}
		return 0;
	};
	$cats  = array();
	$terms = $s['cat'] ? get_the_terms( $id, $s['cat'][0] ) : array();
	foreach ( ( $terms && ! is_wp_error( $terms ) ) ? $terms : array() as $t ) {
		$cats[] = $find( fn( $r ) => 'section' === $r['role'] && $key === $r['section'] && (int) $r['cat'] === $t->term_id ) ?: tawhed_revert_category( $t->name, tawhed_revert_category( $s['plural'] ) );
	}
	if ( ! $cats ) {
		$cats[] = $find( fn( $r ) => 'section' === $r['role'] && $key === $r['section'] ) ?: tawhed_revert_category( $s['plural'] );
	}
	foreach ( array( 'tawhed_sheikh' => 'sheikh', 'tawhed_series' => 'series' ) as $tax => $role ) {
		$terms = get_the_terms( $id, $tax );
		foreach ( ( $terms && ! is_wp_error( $terms ) ) ? $terms : array() as $t ) {
			$name   = 'tawhed_sheikh' === $tax ? tawhed_sheikh_display( $t ) : $t->name;
			$cats[] = $find( fn( $r ) => $role === $r['role'] && (int) $r[ $role ] === $t->term_id ) ?: tawhed_revert_category( $name, tawhed_revert_category( 'tawhed_sheikh' === $tax ? 'الدعاة' : 'السلاسل' ) );
		}
	}
	return array_values( array_unique( array_filter( array_map( 'intval', $cats ) ) ) );
}

/** The text of the ordinary post: what the theme showed, in the editor's usual form. */
function tawhed_revert_content( $p, $key ) {
	$m    = fn( $k ) => get_post_meta( $p->ID, $k, true );
	$out  = array();
	$url  = (string) $m( 'tawhed_media_url' );
	$kind = (string) $m( 'tawhed_media_kind' );
	$sks  = get_the_terms( $p->ID, 'tawhed_sheikh' );
	if ( $sks && ! is_wp_error( $sks ) ) {
		$out[] = '<p><strong>' . esc_html( 'consult' === $key ? 'أجاب عنها:' : ( 'article' === $key ? 'الكاتب:' : ( 'recitation' === $key ? 'القارئ:' : 'الشيخ:' ) ) ) . '</strong> ' . esc_html( implode( '، ', array_map( 'tawhed_sheikh_display', $sks ) ) ) . '</p>';
	}
	if ( 'consult' === $key && $m( 'tawhed_question' ) ) {
		$out[] = '<h3>السؤال</h3>' . wpautop( esc_html( $m( 'tawhed_question' ) ) ) . '<h3>الجواب</h3>';
	}
	if ( $url ) {
		if ( 'youtube' === $kind ) {
			$yt    = (string) $m( 'tawhed_youtube_id' );
			$out[] = "\n" . ( $yt ? 'https://www.youtube.com/watch?v=' . $yt : esc_url( $url ) ) . "\n"; // WordPress shows the video itself
		} elseif ( 'pdf' === $kind ) {
			$out[] = '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( 'magazine' === $key ? 'قراءة العدد وتحميله (PDF)' : 'قراءة الكتاب وتحميله (PDF)' ) . '</a></p>';
		} elseif ( 'video' === tawhed_sections()[ $key ]['media'] ) {
			$out[] = '[video src="' . esc_url( $url ) . '"]';
		} else {
			$out[] = '[audio src="' . esc_url( $url ) . '"]';
		}
	}
	$rows = array();
	foreach ( array( 'tawhed_author' => 'المؤلف', 'tawhed_publisher' => 'الناشر', 'tawhed_year' => 'السنة', 'tawhed_pages' => 'عدد الصفحات' ) as $k => $label ) {
		if ( $m( $k ) ) {
			$rows[] = '<li>' . esc_html( $label . ': ' . $m( $k ) ) . '</li>';
		}
	}
	if ( 'magazine' !== $key && $rows ) {
		$out[] = '<ul>' . implode( '', $rows ) . '</ul>';
	}
	if ( trim( $p->post_content ) ) {
		$out[] = $p->post_content;
	}
	$att = array_filter( (array) ( $m( 'tawhed_attachments' ) ?: array() ), fn( $a ) => ! empty( $a['url'] ) );
	if ( $att ) {
		$out[] = '<h3>مرفقات</h3><ul>' . implode( '', array_map( fn( $a ) => '<li><a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['title'] ?: wp_basename( $a['url'] ) ) . '</a></li>', $att ) ) . '</ul>';
	}
	return implode( "\n\n", $out );
}

/** Copies one item as an ordinary post. Returns the new post id (or an error). The item itself is left as it is. */
function tawhed_revert_one( $id ) {
	$p = get_post( $id );
	list( $key, $s ) = $p ? tawhed_section_by_type( $p->post_type ) : array( null, null );
	if ( ! $key ) {
		return new WP_Error( 'tawhed_revert', 'ليست مادة من مواد القالب' );
	}
	$new = wp_insert_post(
		wp_slash( array( // wp_insert_post takes its slashes off: a «\\» of the text was lost
			'post_type'     => 'post',
			'post_status'   => $p->post_status,
			'post_title'    => $p->post_title,
			'post_content'  => tawhed_revert_content( $p, $key ),
			'post_excerpt'  => $p->post_excerpt,
			'post_date'     => $p->post_date,
			'post_date_gmt' => $p->post_date_gmt,
			'post_author'   => $p->post_author,
			'post_category' => tawhed_revert_categories( $id, $key, $s ),
			'meta_input'    => array( 'tawhed_reverted_from' => $id ),
		) ),
		true
	);
	if ( is_wp_error( $new ) ) {
		return $new;
	}
	$thumb = get_post_thumbnail_id( $id );
	if ( $thumb ) {
		set_post_thumbnail( $new, $thumb ); // the same picture, not a copy
	}
	update_post_meta( $id, 'tawhed_reverted_post', $new );
	return $new;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'tawhed/v1',
			'/revert/status',
			array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => fn() => rest_ensure_response( tawhed_revert_counts() ) )
		);
		// A few items per request, so the site is never slowed; the screen calls again until nothing is left.
		register_rest_route(
			'tawhed/v1',
			'/revert/run',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'args'                => array( 'all' => array( 'type' => 'boolean', 'default' => false ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$all  = (bool) $req['all'];
					$done = array();
					foreach ( tawhed_revert_pending( $all, 10 )[0] as $id ) {
						$r      = tawhed_revert_one( $id );
						$done[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'post' => is_wp_error( $r ) ? 0 : $r, 'error' => is_wp_error( $r ) ? $r->get_error_message() : '', 'link' => is_wp_error( $r ) ? '' : get_edit_post_link( $r, 'raw' ) );
					}
					return rest_ensure_response( array( 'done' => $done, 'left' => tawhed_revert_pending( $all )[1], 'counts' => tawhed_revert_counts() ) );
				},
			)
		);
	}
);
