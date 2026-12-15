<?php
/**
 * «الرجوع إلى الشكل السابق»: before leaving this theme for an ordinary WordPress theme, every item added with it (episodes,
 * audio, recitations) is copied as an ordinary WordPress post, the way the old site's posts are: the video (Google Drive's
 * player, as before) or audio in the text, the picture, the categories (section → series, the old site's own ones where
 * the import kept them) and the date. (Ported from the Altawhed theme.)
 *
 * Nothing is ever deleted: neither the old posts nor this theme's items. An item already copied is not copied twice.
 * Items imported from the old posts are skipped by default (their originals are still there), unless asked for (when the
 * site moved to a new host without the old posts).
 */

defined( 'ABSPATH' ) || exit;

/** The theme's item types. */
function baraem_revert_types() {
	return array_values( array_map( fn( $s ) => $s['type'], baraem_sections() ) );
}

/** Items still to copy: [ids, total]. With $all, the imported ones too. */
function baraem_revert_pending( $all, $limit = 0 ) {
	$meta = array( array( 'key' => 'baraem_reverted_post', 'compare' => 'NOT EXISTS' ) );
	if ( ! $all ) {
		$meta[]             = array( 'key' => 'baraem_source_id', 'compare' => 'NOT EXISTS' );
		$meta['relation'] = 'AND';
	}
	$q = new WP_Query(
		array(
			'post_type'      => baraem_revert_types(),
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
function baraem_revert_counts() {
	$done = new WP_Query( array( 'post_type' => baraem_revert_types(), 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => 'baraem_reverted_post' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return array(
		'new'      => baraem_revert_pending( false )[1],
		'imported' => baraem_revert_pending( true )[1] - baraem_revert_pending( false )[1],
		'done'     => (int) $done->found_posts,
	);
}

/** An ordinary category for a name (found or made). */
function baraem_revert_category( $name, $parent = 0 ) {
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

/**
 * The ordinary categories for an item, as the old site had them: its section (a top category) and its series (a category
 * under the section). The old site's own categories where the import kept them (option baraem_import_catmap), else by name.
 */
function baraem_revert_categories( $id, $key, $s ) {
	$map  = (array) get_option( 'baraem_import_catmap', array() ); // old category id => [taxonomy, new term id]
	$back = function ( $tax, $term_id ) use ( $map ) {
		foreach ( $map as $old => $to ) {
			if ( is_array( $to ) && $to[0] === $tax && (int) $to[1] === (int) $term_id && term_exists( (int) $old, 'category' ) ) {
				return (int) $old;
			}
		}
		return 0;
	};
	$section = 0;
	$terms   = $s['cat'] ? get_the_terms( $id, $s['cat'][0] ) : array();
	if ( $terms && ! is_wp_error( $terms ) ) {
		$t       = reset( $terms );
		$section = $back( $s['cat'][0], $t->term_id ) ?: baraem_revert_category( $t->name );
	}
	if ( ! $section ) {
		$section = baraem_revert_category( $s['plural'] );
	}
	$cats   = array();
	$series = $s['series'] ? get_the_terms( $id, 'baraem_series' ) : array();
	foreach ( ( $series && ! is_wp_error( $series ) ) ? $series : array() as $t ) {
		$cats[] = $back( 'baraem_series', $t->term_id ) ?: baraem_revert_category( $t->name, $section );
	}
	if ( ! $cats ) {
		$cats[] = $section;
	}
	return array_values( array_unique( array_filter( array_map( 'intval', $cats ) ) ) );
}

/** The text of the ordinary post: what the theme showed, in the editor's usual form. */
function baraem_revert_content( $p, $key ) {
	$m    = fn( $k ) => get_post_meta( $p->ID, $k, true );
	$out  = array();
	$url  = (string) $m( 'baraem_media_url' );
	$kind = (string) $m( 'baraem_media_kind' );
	$sks  = get_the_terms( $p->ID, 'baraem_sheikh' );
	if ( $sks && ! is_wp_error( $sks ) ) {
		$out[] = '<p><strong>القارئ:</strong> ' . esc_html( implode( '، ', array_map( 'baraem_sheikh_display', $sks ) ) ) . '</p>';
	}
	if ( $url ) {
		if ( 'youtube' === $kind ) {
			$yt    = (string) $m( 'baraem_youtube_id' );
			$out[] = "\n" . ( $yt ? 'https://www.youtube.com/watch?v=' . $yt : esc_url( $url ) ) . "\n"; // WordPress shows the video itself
		} elseif ( 'drive' === $kind && baraem_drive_id( $url ) ) {
			// Google Drive's player, the way the old posts embedded it.
			$out[] = '<iframe loading="lazy" src="' . esc_url( baraem_drive_embed( baraem_drive_id( $url ) ) ) . '" width="640" height="480" allow="autoplay" allowfullscreen="allowfullscreen"></iframe>';
		} elseif ( 'video' === baraem_sections()[ $key ]['media'] ) {
			$out[] = '[video src="' . esc_url( $url ) . '"]';
		} else {
			$out[] = '[audio src="' . esc_url( $url ) . '"]';
		}
	}
	if ( trim( $p->post_content ) ) {
		$out[] = $p->post_content;
	}
	$att = array_filter( (array) ( $m( 'baraem_attachments' ) ?: array() ), fn( $a ) => ! empty( $a['url'] ) );
	if ( $att ) {
		$out[] = '<h3>مرفقات</h3><ul>' . implode( '', array_map( fn( $a ) => '<li><a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['title'] ?: wp_basename( $a['url'] ) ) . '</a></li>', $att ) ) . '</ul>';
	}
	return implode( "\n\n", $out );
}

/** Copies one item as an ordinary post. Returns the new post id (or an error). The item itself is left as it is. */
function baraem_revert_one( $id ) {
	$p = get_post( $id );
	list( $key, $s ) = $p ? baraem_section_by_type( $p->post_type ) : array( null, null );
	if ( ! $key ) {
		return new WP_Error( 'baraem_revert', 'ليست مادة من مواد القالب' );
	}
	$new = wp_insert_post(
		array(
			'post_type'     => 'post',
			'post_status'   => $p->post_status,
			'post_title'    => $p->post_title,
			'post_content'  => baraem_revert_content( $p, $key ),
			'post_excerpt'  => $p->post_excerpt,
			'post_date'     => $p->post_date,
			'post_date_gmt' => $p->post_date_gmt,
			'post_author'   => $p->post_author,
			'post_category' => baraem_revert_categories( $id, $key, $s ),
			'meta_input'    => array( 'baraem_reverted_from' => $id ),
		),
		true
	);
	if ( is_wp_error( $new ) ) {
		return $new;
	}
	$thumb = get_post_thumbnail_id( $id );
	if ( $thumb ) {
		set_post_thumbnail( $new, $thumb ); // the same picture, not a copy
	}
	update_post_meta( $id, 'baraem_reverted_post', $new );
	return $new;
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'manage_options' );
		register_rest_route(
			'baraem/v1',
			'/revert/status',
			array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => fn() => rest_ensure_response( baraem_revert_counts() ) )
		);
		// A few items per request, so the site is never slowed; the screen calls again until nothing is left.
		register_rest_route(
			'baraem/v1',
			'/revert/run',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'args'                => array( 'all' => array( 'type' => 'boolean', 'default' => false ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$all  = (bool) $req['all'];
					$done = array();
					foreach ( baraem_revert_pending( $all, 10 )[0] as $id ) {
						$r      = baraem_revert_one( $id );
						$done[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'post' => is_wp_error( $r ) ? 0 : $r, 'error' => is_wp_error( $r ) ? $r->get_error_message() : '', 'link' => is_wp_error( $r ) ? '' : get_edit_post_link( $r, 'raw' ) );
					}
					return rest_ensure_response( array( 'done' => $done, 'left' => baraem_revert_pending( $all )[1], 'counts' => baraem_revert_counts() ) );
				},
			)
		);
	}
);
