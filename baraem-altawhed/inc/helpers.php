<?php
/**
 * Helper functions of the public site.
 *
 * Since 2.0 the episodes are items of the sections described in inc/content-model.php (no longer ordinary posts):
 *   a section  = a term of baraem_video_cat (مرح، مغامرات، حكايات، تعلّم) or baraem_audio_cat;
 *   a series   = a term of baraem_series, listed under the section saved in its meta baraem_cat;
 *   an episode = a baraem_video / baraem_audio item; a recitation = a baraem_recitation item.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fallback colours for sections that have none set.
 *
 * @return string[]
 */
function baraem_palette() {
	return array( '#F28C28', '#169FD9', '#E05A9F', '#3FA34D', '#E04646', '#8A5CD0', '#13A3A3' );
}

/**
 * Path of the site home, with trailing slash ("/" or "/sub/").
 *
 * @return string
 */
function baraem_home_path() {
	$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	return trailingslashit( $path ? $path : '/' );
}

/**
 * Logo URL: the Customizer logo if set, else the bundled one.
 *
 * @return string
 */
function baraem_logo_url() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$src = wp_get_attachment_image_url( $logo_id, 'full' );
		if ( $src ) {
			return $src;
		}
	}
	return get_template_directory_uri() . '/assets/img/logo.png';
}

/**
 * Loads the items, their terms and their meta in a few queries, before cards are printed for them (each card reads
 * its series, section and picture: without this, every card asked the database again).
 *
 * @param int[] $ids Post IDs.
 */
function baraem_prime( $ids ) {
	$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	if ( ! $ids ) {
		return;
	}
	_prime_post_caches( $ids, true, true );
	$thumbs = array_filter( array_map( fn( $id ) => (int) get_post_meta( $id, '_thumbnail_id', true ), $ids ) );
	if ( $thumbs ) {
		_prime_post_caches( array_values( $thumbs ), false, true );
	}
}

/* ------------------------------------------------------------------ sections and series */

/**
 * The top sections of one part of the site (video: مرح، مغامرات…), in admin-set order, hidden ones left out.
 *
 * @param string $key video | audio.
 * @return WP_Term[]
 */
function baraem_front_sections( $key = 'video' ) {
	static $cache = array();
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$tax = baraem_sections()[ $key ]['cat'][0] ?? '';
	if ( ! $tax ) {
		return array();
	}
	// The list is kept until anything changes (baraem_front_invalidate()): it was worked out on every page.
	$ids = get_transient( 'baraem_fsec_' . $key );
	if ( is_array( $ids ) ) {
		$terms = $ids ? get_terms( array( 'taxonomy' => $tax, 'include' => $ids, 'hide_empty' => false, 'orderby' => 'include' ) ) : array();
		$cache[ $key ] = is_wp_error( $terms ) ? array() : array_values( $terms );
		return $cache[ $key ];
	}
	$terms = get_terms(
		array(
			'taxonomy'   => $tax,
			'parent'     => 0,
			'hide_empty' => false,
		)
	);
	$terms = is_wp_error( $terms ) ? array() : array_values(
		array_filter(
			$terms,
			fn( $t ) => '1' !== get_term_meta( $t->term_id, 'baraem_hide', true ) && ( $t->count > 0 || baraem_section_series( $t ) )
		)
	);
	usort( $terms, 'baraem_term_cmp' );
	set_transient( 'baraem_fsec_' . $key, wp_list_pluck( $terms, 'term_id' ), DAY_IN_SECONDS );
	$cache[ $key ] = $terms;
	return $terms;
}

/** Order of terms: their baraem_order, then name. */
function baraem_term_cmp( $a, $b ) {
	$oa = (int) get_term_meta( $a->term_id, 'baraem_order', true );
	$ob = (int) get_term_meta( $b->term_id, 'baraem_order', true );
	return $oa === $ob ? strcmp( $a->name, $b->name ) : $oa - $ob;
}

/** Whether a part of the site has published items (for the menu and the home page). */
function baraem_has_items( $key ) {
	$s = baraem_sections()[ $key ] ?? null;
	if ( ! $s ) {
		return false;
	}
	$c = wp_count_posts( $s['type'] );
	return ! empty( $c->publish );
}

/**
 * The places a child can go from the menu and the home page: the video sections, then «صوتيات» and «تلاوات» when
 * they have something. Each: [ name, url, colour, image, is current ].
 *
 * @return array[]
 */
function baraem_worlds() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$current = baraem_current_section();
	$out     = array();
	foreach ( baraem_front_sections( 'video' ) as $s ) {
		$out[] = array( $s->name, get_term_link( $s ), baraem_term_color( $s ), baraem_term_cover( $s, 'medium' ), $current && $current->term_id === $s->term_id );
	}
	$extra = array(
		'audio'      => array( 'صوتيات', '#E05A9F' ),
		'recitation' => array( 'تلاوات', '#13A3A3' ),
	);
	foreach ( $extra as $key => list( $name, $color ) ) {
		if ( baraem_has_items( $key ) ) {
			$type  = baraem_sections()[ $key ]['type'];
			$here  = is_post_type_archive( $type ) || is_singular( $type ) || ( 'audio' === $key && is_tax( 'baraem_audio_cat' ) ) || ( 'recitation' === $key && is_tax( 'baraem_sheikh' ) );
			$out[] = array( $name, get_post_type_archive_link( $type ), $color, baraem_type_cover( $type ), $here );
		}
	}
	return $out;
}

/** The newest picture of a part of the site (its card on the home page). */
function baraem_type_cover( $type ) {
	$ids = get_posts(
		array(
			'post_type'      => $type,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	return $ids ? baraem_post_thumb( $ids[0], 'medium' ) : '';
}

/** Is this term a section (of any part of the site)? */
function baraem_is_section( $term ) {
	return $term instanceof WP_Term && in_array( $term->taxonomy, baraem_cat_taxonomies(), true );
}

/**
 * The section a term belongs to: a section's top ancestor; a series' saved section.
 *
 * @param WP_Term|null $term Term.
 * @return WP_Term|null
 */
function baraem_section_of( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return null;
	}
	if ( 'baraem_series' === $term->taxonomy ) {
		$id = (int) get_term_meta( $term->term_id, 'baraem_cat', true );
		if ( ! $id ) {
			return null;
		}
		$sec = get_term( $id );
		return $sec && ! is_wp_error( $sec ) ? baraem_section_of( $sec ) : null;
	}
	$n = 0;
	while ( $term->parent && $n++ < 10 ) {
		$parent = get_term( $term->parent, $term->taxonomy );
		if ( ! $parent || is_wp_error( $parent ) ) {
			break;
		}
		$term = $parent;
	}
	return $term;
}

/** The section of the page being viewed (for the menu), or null. */
function baraem_current_section() {
	if ( is_tax( baraem_cat_taxonomies() ) || is_tax( 'baraem_series' ) ) {
		return baraem_section_of( get_queried_object() );
	}
	if ( is_singular( baraem_types() ) ) {
		$series = baraem_post_series( get_queried_object_id() );
		return $series ? baraem_section_of( $series ) : baraem_post_section( get_queried_object_id() );
	}
	return null;
}

/**
 * Colour of a term: its own, else its section's (a series) or its parent's, else from the palette.
 *
 * @param WP_Term|int|null $term Term.
 * @return string Hex colour.
 */
function baraem_term_color( $term ) {
	if ( ! $term instanceof WP_Term ) {
		$term = $term ? get_term( (int) $term ) : null;
	}
	if ( ! $term || is_wp_error( $term ) ) {
		return '#169FD9';
	}
	$color = sanitize_hex_color( (string) get_term_meta( $term->term_id, 'baraem_color', true ) );
	if ( $color ) {
		return $color;
	}
	if ( 'baraem_series' === $term->taxonomy ) {
		$sec = baraem_section_of( $term );
		return $sec ? baraem_term_color( $sec ) : '#169FD9';
	}
	if ( $term->parent ) {
		return baraem_term_color( $term->parent );
	}
	$palette = baraem_palette();
	$index   = 0;
	foreach ( baraem_front_sections( baraem_tax_key( $term->taxonomy ) ) as $i => $s ) {
		if ( $s->term_id === $term->term_id ) {
			$index = $i;
			break;
		}
	}
	return $palette[ $index % count( $palette ) ];
}

/** The section key (video | audio) of a section taxonomy. */
function baraem_tax_key( $taxonomy ) {
	foreach ( baraem_sections() as $k => $s ) {
		if ( ( $s['cat'][0] ?? '' ) === $taxonomy ) {
			return $k;
		}
	}
	return 'video';
}

/**
 * Image URL of a term, or empty string: a section's picture (an attachment), a series' (an address).
 *
 * @param WP_Term|int $term Term.
 * @param string      $size Image size.
 * @return string
 */
function baraem_term_image( $term, $size = 'medium' ) {
	if ( ! $term instanceof WP_Term ) {
		$term = get_term( (int) $term );
	}
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$v = get_term_meta( $term->term_id, 'baraem_image', true );
	if ( 'baraem_series' === $term->taxonomy ) {
		return (string) $v;
	}
	$id = (int) $v;
	if ( ! $id ) {
		return '';
	}
	$src = wp_get_attachment_image_url( $id, $size );
	return $src ? $src : '';
}

/**
 * Cover image of a term: its own image, else the picture of its newest item (a section) or its first episode (a
 * series). Cached for 12 hours, cleared on any change (baraem_front_invalidate()).
 *
 * @param WP_Term|int $term Term.
 * @param string      $size Image size.
 * @return string
 */
function baraem_term_cover( $term, $size = 'baraem-card' ) {
	$img = baraem_term_image( $term, $size );
	if ( $img ) {
		return $img;
	}
	if ( ! $term instanceof WP_Term ) {
		$term = get_term( (int) $term );
	}
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	if ( 'baraem_series' === $term->taxonomy ) {
		return baraem_series_image( $term->term_id );
	}
	$key    = 'baraem_cover_' . $term->term_id . '_' . $size;
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (string) $cached;
	}
	$ids = get_posts(
		array(
			'post_type'      => baraem_types(),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		)
	);
	$url = $ids ? baraem_post_thumb( $ids[0], $size ) : '';
	set_transient( $key, $url, 12 * HOUR_IN_SECONDS );
	return $url;
}

/**
 * The series listed under a section that have episodes, sorted.
 *
 * @param WP_Term $section Section.
 * @return WP_Term[]
 */
function baraem_section_series( $section ) {
	$kids = get_terms(
		array(
			'taxonomy'   => 'baraem_series',
			'hide_empty' => true,
			'meta_query' => array( array( 'key' => 'baraem_cat', 'value' => (string) $section->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	if ( is_wp_error( $kids ) ) {
		return array();
	}
	usort( $kids, 'baraem_term_cmp' );
	return $kids;
}

/**
 * Every series with episodes, in one list (the site shows no sections: owner's choice), in their set order then by name.
 * Kept until anything changes (baraem_front_invalidate()).
 *
 * @return WP_Term[]
 */
function baraem_all_series() {
	static $all = null;
	if ( null !== $all ) {
		return $all;
	}
	$ids = get_transient( 'baraem_fsec_all' );
	if ( is_array( $ids ) ) {
		$terms = $ids ? get_terms( array( 'taxonomy' => 'baraem_series', 'include' => $ids, 'hide_empty' => false, 'orderby' => 'include' ) ) : array();
		$all   = is_wp_error( $terms ) ? array() : array_values( $terms );
		return $all;
	}
	$terms = get_terms( array( 'taxonomy' => 'baraem_series', 'hide_empty' => true ) );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	usort( $terms, 'baraem_term_cmp' );
	set_transient( 'baraem_fsec_all', wp_list_pluck( $terms, 'term_id' ), DAY_IN_SECONDS );
	$all = $terms;
	return $all;
}

/* ------------------------------------------------------------------ items */

/**
 * The series of an item.
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function baraem_post_series( $post_id ) {
	$t = get_the_terms( $post_id, 'baraem_series' );
	return $t && ! is_wp_error( $t ) ? reset( $t ) : null;
}

/**
 * The section of an item (its own category; for an item in a series, the series' section when it has none).
 *
 * @param int $post_id Post ID.
 * @return WP_Term|null
 */
function baraem_post_section( $post_id ) {
	list( , $s ) = baraem_section_by_type( get_post_type( $post_id ) );
	if ( $s && $s['cat'] ) {
		$t = get_the_terms( $post_id, $s['cat'][0] );
		if ( $t && ! is_wp_error( $t ) ) {
			return baraem_section_of( reset( $t ) );
		}
	}
	$series = baraem_post_series( $post_id );
	return $series ? baraem_section_of( $series ) : null;
}

/**
 * The episodes of a series, in their order: by number (episodes without one after), then oldest first.
 *
 * @param int $term_id Series term ID.
 * @return int[] IDs.
 */
function baraem_series_ids( $term_id ) {
	static $cache = array();
	if ( isset( $cache[ $term_id ] ) ) {
		return $cache[ $term_id ];
	}
	$kept = get_transient( 'baraem_sids_' . (int) $term_id ); // kept until anything changes (baraem_front_invalidate())
	if ( is_array( $kept ) ) {
		$cache[ $term_id ] = $kept;
		return $kept;
	}
	$posts = get_posts(
		array(
			'post_type'      => baraem_types(),
			'posts_per_page' => 1000,
			'orderby'        => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'baraem_series', 'terms' => (int) $term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		)
	);
	update_postmeta_cache( wp_list_pluck( $posts, 'ID' ) );
	$rank = array();
	foreach ( $posts as $i => $p ) {
		$n          = (int) get_post_meta( $p->ID, 'baraem_series_order', true );
		$rank[ $i ] = array( $n ? $n : PHP_INT_MAX, $i, $p->ID );
	}
	usort( $rank, fn( $a, $b ) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1] );
	$cache[ $term_id ] = array_map( fn( $r ) => $r[2], $rank );
	set_transient( 'baraem_sids_' . (int) $term_id, $cache[ $term_id ], DAY_IN_SECONDS );
	return $cache[ $term_id ];
}

/**
 * Episode number of an item inside its series (1-based).
 *
 * @param int $post_id Post ID.
 * @param int $term_id Series term ID.
 * @return int 0 if unknown.
 */
function baraem_episode_number( $post_id, $term_id ) {
	$n = (int) get_post_meta( $post_id, 'baraem_series_order', true );
	if ( $n > 0 ) {
		return $n;
	}
	$pos = array_search( (int) $post_id, baraem_series_ids( $term_id ), true );
	return false === $pos ? 0 : $pos + 1;
}

/**
 * Thumbnail URL for an item: its picture (the light copy when there is one), else its series' picture.
 *
 * @param int    $post_id Post ID.
 * @param string $size    Image size.
 * @return string
 */
function baraem_post_thumb( $post_id, $size = 'baraem-card' ) {
	$ep = function_exists( 'baraem_ep_thumb' ) ? baraem_ep_thumb( $post_id, $size ) : ''; // «مجلد صور الحلقات»
	if ( '' !== $ep ) {
		return $ep;
	}
	$id = (int) get_post_thumbnail_id( $post_id );
	if ( $id ) {
		if ( in_array( $size, array( 'baraem-card', 'medium', 'medium_large' ), true ) ) {
			$meta = wp_get_attachment_metadata( $id );
			if ( is_array( $meta ) && ! empty( $meta['sizes']['baraem-light'] ) ) {
				return (string) wp_get_attachment_image_url( $id, 'baraem-light' );
			}
		}
		$src = wp_get_attachment_image_url( $id, $size );
		if ( $src ) {
			return $src;
		}
	}
	$series = baraem_post_series( $post_id );
	return $series ? baraem_term_image( $series, $size ) : '';
}

/**
 * The player of an item, from its link (nothing is embedded by hand): YouTube, Google Drive, or a file.
 *
 * @param int $post_id Post ID.
 */
function baraem_player( $post_id ) {
	$url   = (string) get_post_meta( $post_id, 'baraem_media_url', true );
	$kind  = (string) get_post_meta( $post_id, 'baraem_media_kind', true );
	$title = get_the_title( $post_id );
	if ( '' === $url ) {
		echo '<p class="empty">لا يوجد ما يُعرض هنا بعد.</p>';
		return;
	}
	$d = baraem_detect_link( $url );
	if ( 'youtube' === $d['kind'] ) {
		printf(
			'<iframe src="%s" title="%s" data-yt="%s" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_url( 'https://www.youtube-nocookie.com/embed/' . $d['youtube_id'] . '?rel=0&modestbranding=1' ),
			esc_attr( $title ),
			esc_attr( $d['youtube_id'] )
		);
	} elseif ( 'drive' === $d['kind'] ) {
		baraem_drive_video( $d['drive_id'], $title, baraem_post_thumb( $post_id, 'large' ) );
	} elseif ( 'audio' === $d['kind'] || ( 'file' === $kind && 'video' !== $d['kind'] && 'baraem_video' !== get_post_type( $post_id ) ) ) {
		$thumb = baraem_post_thumb( $post_id, 'baraem-card' );
		echo '<div class="audio-box">';
		if ( $thumb ) {
			echo '<img src="' . esc_url( $thumb ) . '" alt="">';
		}
		echo '<audio controls preload="none" src="' . esc_url( $url ) . '"></audio></div>';
	} else {
		printf( '<video controls preload="metadata" playsinline src="%s"%s></video>', esc_url( $url ), ( $poster = baraem_post_thumb( $post_id, 'large' ) ) ? ' poster="' . esc_url( $poster ) . '"' : '' );
	}
	// A second part (kept as an attachment by the import): its player under the first.
	foreach ( (array) get_post_meta( $post_id, 'baraem_attachments', true ) as $att ) {
		$a = baraem_detect_link( $att['url'] ?? '' );
		if ( 'drive' === $a['kind'] ) {
			baraem_drive_video( $a['drive_id'], ( $att['title'] ?? '' ) ?: $title, baraem_drive_thumb( $a['drive_id'] ) );
		} elseif ( 'youtube' === $a['kind'] ) {
			printf( '<iframe src="%s" title="%s" data-yt="%s" allowfullscreen loading="lazy"></iframe>', esc_url( 'https://www.youtube-nocookie.com/embed/' . $a['youtube_id'] . '?rel=0' ), esc_attr( ( $att['title'] ?? '' ) ?: $title ), esc_attr( $a['youtube_id'] ) );
		}
	}
}

/**
 * A Google Drive video. With the Drive API key (theme options): a plain <video> streamed through Google's API, so it
 * plays in the site's own player like a hosted file; if Google will not give it (over its quota, not shared…), app.js
 * puts Drive's own player in its place (data-drive-embed). Without a key: Drive's own player, as before.
 *
 * @param string $id     Drive file id.
 * @param string $title  Title.
 * @param string $poster Picture shown before playing.
 */
function baraem_drive_video( $id, $title, $poster = '' ) {
	$stream = baraem_drive_stream( $id );
	if ( '' === $stream ) {
		printf( '<iframe src="%s" title="%s" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe>', esc_url( baraem_drive_embed( $id ) ), esc_attr( $title ) );
		return;
	}
	$poster = $poster ? $poster : baraem_drive_thumb( $id );
	printf(
		'<video class="drive-video" controls preload="metadata" playsinline src="%s" poster="%s" title="%s" data-drive-embed="%s"></video>',
		esc_url( $stream ),
		esc_url( $poster ),
		esc_attr( $title ),
		esc_url( baraem_drive_embed( $id ) )
	);
}

/**
 * An item's length as shown on its picture: «9:47», «1:02:05»; '' when unknown (baraem_duration, in seconds).
 *
 * @param int $post_id Post ID.
 */
function baraem_duration_label( $post_id ) {
	$s = (int) get_post_meta( $post_id, 'baraem_duration', true );
	if ( $s <= 0 ) {
		return '';
	}
	$h = intdiv( $s, 3600 );
	$m = intdiv( $s % 3600, 60 );
	$x = $s % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $x ) : sprintf( '%d:%02d', $m, $x );
}

/** The length on an item's picture (nothing when unknown). */
function baraem_duration_badge( $post_id ) {
	$d = baraem_duration_label( $post_id );
	if ( '' !== $d ) {
		echo '<span class="dur" dir="ltr"><span class="screen-reader-text">المدة </span>' . esc_html( $d ) . '</span>';
	}
}

/**
 * «جديد» on episode cards (owner, 15 Dec 2026, as on the Altawhed sites): in each section, of its newest day, the 10
 * added last; none once that day is 7 days old (or something is added on a later day). Worked out once a day, and again
 * when an item is saved, published or deleted.
 *
 * @return int[] IDs.
 */
function baraem_new_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$today = current_time( 'Y-m-d' );
	$kept  = get_transient( 'baraem_new_ids' );
	if ( is_array( $kept ) && ( $kept['day'] ?? '' ) === $today && is_array( $kept['ids'] ?? null ) ) {
		return $ids = array_map( 'intval', $kept['ids'] );
	}
	$ids = array();
	foreach ( baraem_sections() as $s ) {
		$last = get_posts(
			array(
				'post_type'        => $s['type'],
				'post_status'      => 'publish',
				'numberposts'      => baraem_num( 'baraem_new_count' ),
				'orderby'          => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		if ( ! $last ) {
			continue;
		}
		$top = get_the_date( 'Y-m-d', $last[0] );
		if ( ( strtotime( $today ) - strtotime( $top ) ) / DAY_IN_SECONDS >= baraem_num( 'baraem_new_days' ) ) {
			continue; // the section's newest day is a week old: nothing is new
		}
		foreach ( $last as $id ) {
			if ( get_the_date( 'Y-m-d', $id ) === $top ) {
				$ids[] = (int) $id;
			}
		}
	}
	set_transient( 'baraem_new_ids', array( 'day' => $today, 'ids' => $ids ), DAY_IN_SECONDS );
	return $ids;
}
add_action( 'save_post', fn() => delete_transient( 'baraem_new_ids' ) );
add_action( 'deleted_post', fn() => delete_transient( 'baraem_new_ids' ) );
add_action( 'transition_post_status', fn() => delete_transient( 'baraem_new_ids' ) );

/**
 * Print an episode card.
 *
 * @param int  $post_id   Post ID.
 * @param bool $show_meta Show the section badge.
 */
function baraem_card( $post_id, $show_meta = true ) {
	$series  = baraem_post_series( $post_id );
	$section = baraem_post_section( $post_id );
	$color   = $series ? baraem_term_color( $series ) : ( $section ? baraem_term_color( $section ) : '#169FD9' );
	$thumb   = baraem_post_thumb( $post_id );
	$audio   = 'baraem_video' !== get_post_type( $post_id );
	?>
	<a class="card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" style="--c: <?php echo esc_attr( $color ); ?>">
		<span class="card-media">
			<?php if ( $thumb ) : ?>
				<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy" decoding="async">
			<?php endif; ?>
			<span class="play-dot" aria-hidden="true">
				<?php if ( $audio ) : ?>
					<svg viewBox="0 0 24 24"><path d="M9 18V6l11-2v12" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="6.5" cy="18" r="2.8"/><circle cx="17.5" cy="16" r="2.8"/></svg>
				<?php else : ?>
					<svg viewBox="0 0 24 24"><path d="M8 5 L19 12 L8 19Z"/></svg>
				<?php endif; ?>
			</span>
			<?php baraem_duration_badge( $post_id ); ?>
			<?php if ( in_array( (int) $post_id, baraem_new_ids(), true ) ) : ?>
				<span class="card-new">جديد</span>
			<?php endif; ?>
		</span>
		<span class="card-body">
			<?php if ( $show_meta && $series ) : ?>
				<span class="card-kicker"><?php echo esc_html( $series->name ); ?></span>
			<?php endif; ?>
			<span class="card-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></span>
		</span>
	</a>
	<?php
}

/**
 * Print a series card.
 *
 * @param WP_Term $series Series.
 * @param int     $i      Its position (for a colour when it has none).
 */
function baraem_series_card( $series, $i = 0 ) {
	$img    = baraem_term_cover( $series, 'baraem-card' );
	$color  = sanitize_hex_color( (string) get_term_meta( $series->term_id, 'baraem_color', true ) );
	$tints  = baraem_palette();
	$color  = $color ? $color : $tints[ $i % count( $tints ) ];
	?>
	<li>
		<a class="series-card" href="<?php echo esc_url( get_term_link( $series ) ); ?>" style="--c: <?php echo esc_attr( $color ); ?>">
			<span class="series-cover">
				<?php if ( $img ) : ?>
					<img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy">
				<?php else : ?>
					<span class="series-cover-name" aria-hidden="true"><?php echo esc_html( $series->name ); ?></span>
				<?php endif; ?>
			</span>
			<span class="series-name"><?php echo esc_html( $series->name ); ?></span>
		</a>
	</li>
	<?php
}

/**
 * Print a small list item.
 *
 * @param int    $post_id Post ID.
 * @param string $note    Small note under the title.
 * @param bool   $current Is the current post.
 */
function baraem_mini_item( $post_id, $note = '', $current = false ) {
	$thumb = baraem_post_thumb( $post_id, 'thumbnail' );
	?>
	<li>
		<a class="mini<?php echo $current ? ' is-current' : ''; ?>" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"<?php echo $current ? ' aria-current="page"' : ''; ?>>
			<span class="mini-thumb" style="--c: <?php echo esc_attr( baraem_term_color( baraem_post_series( $post_id ) ) ); ?>">
				<?php if ( $thumb ) : ?>
					<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
				<?php else : ?>
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5 L19 12 L8 19Z"/></svg>
				<?php endif; ?>
				<?php baraem_duration_badge( $post_id ); ?>
			</span>
			<span class="mini-text">
				<span class="mini-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></span>
				<?php if ( $note ) : ?>
					<span class="mini-note"><?php echo esc_html( $note ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	</li>
	<?php
}

/* ------------------------------------------------------------------ random episode */

/**
 * URL that opens a random episode (optionally inside one section or series).
 *
 * @param WP_Term|int $term Term (or 0).
 * @return string
 */
function baraem_random_url( $term = 0 ) {
	$args = array( 'baraem_random' => 1 );
	if ( $term ) {
		$t = $term instanceof WP_Term ? $term : get_term( (int) $term );
		if ( $t && ! is_wp_error( $t ) ) {
			$args['in'] = (int) $t->term_id;
		}
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/**
 * Redirect ?baraem_random=1 to a random published episode.
 */
function baraem_random_redirect() {
	if ( empty( $_GET['baraem_random'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$args = array(
		'post_type'      => 'baraem_video',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'orderby'        => 'rand',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	$in = isset( $_GET['in'] ) ? absint( $_GET['in'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$t  = $in ? get_term( $in ) : null;
	if ( $t && ! is_wp_error( $t ) && in_array( $t->taxonomy, array_merge( array( 'baraem_series' ), baraem_cat_taxonomies() ), true ) ) {
		$args['post_type'] = baraem_types();
		$args['tax_query'] = array( array( 'taxonomy' => $t->taxonomy, 'terms' => $t->term_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}
	$ids = get_posts( $args );
	nocache_headers();
	wp_safe_redirect( $ids ? get_permalink( $ids[0] ) : home_url( '/' ), 302 );
	exit;
}
add_action( 'template_redirect', 'baraem_random_redirect', 1 );

/* ------------------------------------------------------------------ old addresses */

/**
 * The old site's addresses lead to the new ones (301): a category (?cat=12, /category/…) to its section or series, a post
 * already copied to its item. The old posts' addresses after they are hidden are kept by inc/admin/old-content.php.
 */
function baraem_old_address_redirect() {
	if ( is_category() ) {
		$map = (array) get_option( 'baraem_import_catmap', array() );
		$to  = $map[ get_queried_object_id() ] ?? null;
		$t   = $to ? get_term( (int) $to[1], $to[0] ) : null;
		if ( $t && ! is_wp_error( $t ) ) {
			wp_safe_redirect( get_term_link( $t ), 301 );
			exit;
		}
		// A category under a section kept as «حلقات في قسمه بلا مسلسل»: its section.
		$top = baraem_section_of( get_queried_object() );
		$to  = $top ? ( $map[ $top->term_id ] ?? null ) : null;
		$t   = $to ? get_term( (int) $to[1], $to[0] ) : null;
		if ( $t && ! is_wp_error( $t ) ) {
			wp_safe_redirect( get_term_link( $t ), 301 );
			exit;
		}
	}
	if ( is_singular( 'post' ) ) {
		global $wpdb;
		$to = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id AND p.post_status = 'publish' WHERE m.meta_key = 'baraem_source_id' AND m.meta_value = %s LIMIT 1", (string) get_queried_object_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $to ) {
			wp_safe_redirect( get_permalink( $to ), 301 );
			exit;
		}
	}
}
add_action( 'template_redirect', 'baraem_old_address_redirect', 2 );

/** The site shows no sections (owner's choice): a section's address, new or old, leads to the home page. */
add_action(
	'template_redirect',
	function () {
		if ( is_tax( baraem_cat_taxonomies() ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	3
);

/** The search looks in the episodes, audio and recitations. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post_type', baraem_types() );
		}
		// The series page lists its episodes in their order (inc/helpers.php: baraem_series_ids()).
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_tax( baraem_cat_taxonomies() ) || $q->is_post_type_archive( baraem_types() ) ) ) {
			$q->set( 'posts_per_page', 24 );
		}
	}
);

/* ------------------------------------------------------------------ menu */

/** Is a menu item a section (old category or new section)? */
function baraem_menu_is_section( $item ) {
	return isset( $item->object ) && ( 'category' === $item->object || in_array( $item->object, baraem_cat_taxonomies(), true ) || 'baraem_series' === $item->object );
}

/**
 * Add a colour dot before section items in nav menus.
 *
 * @param string  $title Item title.
 * @param WP_Post $item  Menu item.
 * @return string
 */
function baraem_menu_dot( $title, $item ) {
	if ( baraem_menu_is_section( $item ) && ! is_admin() ) {
		$title = '<span class="dot" aria-hidden="true"></span>' . $title;
	}
	return $title;
}
add_filter( 'nav_menu_item_title', 'baraem_menu_dot', 10, 2 );

/**
 * Put the section colour on menu links so they can be drawn as stickers.
 *
 * @param array   $atts Link attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function baraem_menu_link_color( $atts, $item ) {
	if ( baraem_menu_is_section( $item ) ) {
		$map = (array) get_option( 'baraem_import_catmap', array() );
		$id  = (int) $item->object_id;
		if ( 'category' === $item->object && isset( $map[ $id ] ) ) {
			$id = (int) $map[ $id ][1]; // an old category in a saved menu: the colour of its new section
		}
		$atts['style'] = '--c: ' . baraem_term_color( $id );
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'baraem_menu_link_color', 10, 2 );

/**
 * Fallback for the primary menu: home + the places of the site.
 */
function baraem_menu_fallback() {
	echo '<ul class="nav-list">';
	printf(
		'<li class="%s"><a href="%s" style="--c:#2B2A6E"><span class="dot" aria-hidden="true"></span>%s</a></li>',
		is_front_page() ? 'current-menu-item' : '',
		esc_url( home_url( '/' ) ),
		esc_html__( 'الرئيسية', 'baraem' )
	);
	foreach ( baraem_worlds() as list( $name, $url, $color, , $here ) ) {
		printf(
			'<li class="%s"><a href="%s" style="--c:%s"><span class="dot" aria-hidden="true"></span>%s</a></li>',
			$here ? 'current-menu-item' : '',
			esc_url( $url ),
			esc_attr( $color ),
			esc_html( $name )
		);
	}
	echo '</ul>';
}

/**
 * Pagination markup.
 *
 * @param int $total Total pages.
 */
function baraem_pagination( $total = 0 ) {
	global $wp_query;
	$total = $total ? $total : (int) $wp_query->max_num_pages;
	if ( $total < 2 ) {
		return;
	}
	$links = paginate_links(
		array(
			'total'     => $total,
			'current'   => max( 1, (int) get_query_var( 'paged' ) ),
			'prev_text' => 'السابق',
			'next_text' => 'المزيد',
			'type'      => 'list',
		)
	);
	if ( $links ) {
		echo '<nav class="pagination" aria-label="' . esc_attr__( 'الصفحات', 'baraem' ) . '">' . wp_kses_post( $links ) . '</nav>';
	}
}

/**
 * Wrap the last word of a title in <em> (highlighted like a sticker).
 *
 * @param string $text Text.
 * @return string Safe HTML.
 */
function baraem_highlight_last( $text ) {
	$text  = trim( (string) $text );
	$parts = preg_split( '/\s+/u', $text );
	if ( count( $parts ) < 2 ) {
		return esc_html( $text );
	}
	$last = array_pop( $parts );
	// A smiley or a sign alone («مرحبًا بك :)») goes with the word before it.
	if ( $parts && ! preg_match( '/\p{L}/u', $last ) ) {
		$last = array_pop( $parts ) . ' ' . $last;
	}
	if ( ! $parts ) {
		return esc_html( $text );
	}
	return esc_html( implode( ' ', $parts ) ) . ' <em>' . esc_html( $last ) . '</em>';
}

/**
 * Decorative hand-drawn doodles (stars, squiggles, hearts) for hero areas.
 */
function baraem_doodles() {
	?>
	<div class="doodles" aria-hidden="true">
		<svg class="dd dd-star" viewBox="0 0 40 40"><path d="M20 3l4.6 10.6L36 15l-8.6 7.6L30 34l-10-6-10 6 2.6-11.4L4 15l11.4-1.4z" fill="#FFD23F" stroke="#2B2A6E" stroke-width="2.2" stroke-linejoin="round"/></svg>
		<svg class="dd dd-squig" viewBox="0 0 80 24"><path d="M3 14c8-10 14 10 22 0s14 10 22 0 14 10 22 0 8-4 8-4" fill="none" stroke="#E2457A" stroke-width="4" stroke-linecap="round"/></svg>
		<svg class="dd dd-heart" viewBox="0 0 40 36"><path d="M20 33S3 22 3 11.5A8.5 8.5 0 0 1 20 8a8.5 8.5 0 0 1 17 3.5C37 22 20 33 20 33z" fill="#FF8FB8" stroke="#2B2A6E" stroke-width="2.2" stroke-linejoin="round"/></svg>
		<svg class="dd dd-sun" viewBox="0 0 48 48"><circle cx="24" cy="24" r="10" fill="#FFB547" stroke="#2B2A6E" stroke-width="2.2"/><g stroke="#2B2A6E" stroke-width="2.6" stroke-linecap="round"><path d="M24 3v6M24 39v6M3 24h6M39 24h6M9 9l4 4M35 35l4 4M39 9l-4 4M13 35l-4 4"/></g></svg>
		<svg class="dd dd-spark" viewBox="0 0 32 32"><path d="M16 2c1.5 8 6 12.5 14 14-8 1.5-12.5 6-14 14-1.5-8-6-12.5-14-14 8-1.5 12.5-6 14-14z" fill="#7FD3F7" stroke="#2B2A6E" stroke-width="2" stroke-linejoin="round"/></svg>
		<svg class="dd dd-swirl" viewBox="0 0 40 40"><path d="M20 20c0-3 4-3 4 0 0 5-8 5-8 0 0-7 12-7 12 0 0 9-16 9-16 0" fill="none" stroke="#5CC98E" stroke-width="3.4" stroke-linecap="round"/></svg>
		<svg class="dd dd-dots" viewBox="0 0 40 40"><g fill="#B48CF2"><circle cx="8" cy="8" r="4"/><circle cx="26" cy="12" r="3"/><circle cx="14" cy="28" r="3.5"/><circle cx="32" cy="30" r="4"/></g></svg>
	</div>
	<?php
}
