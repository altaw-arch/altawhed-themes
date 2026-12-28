<?php
/**
 * What the pages print, in the original theme's own markup: one description of an item whatever its section, and the
 * small pieces every page shares (card meta line, icons, share buttons, a series' lessons, topics, pagination).
 *
 * An item is named by its section's key (audio, video, book, consult, article, recitation, msh). While content of the
 * original theme is left unmoved (inc/gm/legacy.php), its post types belong to the same keys and show beside the new.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- sections ---------- */

/** The section key of an item, new or old; '' for anything else (a page). */
function gm_key( $post = null ) {
	$type = is_string( $post ) ? $post : (string) get_post_type( $post );
	foreach ( tawhed_sections() as $k => $s ) {
		if ( $s['type'] === $type ) {
			return $k;
		}
	}
	return (string) array_search( $type, gm_legacy_types(), true );
}

/** A section's post types: its own, and the original's while it has items left. */
function gm_types( $key ) {
	$s = tawhed_sections()[ $key ] ?? null;
	if ( ! $s ) {
		return array();
	}
	$old = gm_legacy_types()[ $key ] ?? '';
	return $old && gm_legacy_left( $old ) && post_type_exists( $old ) ? array( $s['type'], $old ) : array( $s['type'] );
}

/** Every post type the site shows and searches. */
function gm_all_types() {
	return array_merge( ...array_values( array_map( 'gm_types', array_keys( tawhed_sections() ) ) ) );
}

function gm_plural( $key ) {
	return (string) ( tawhed_sections()[ $key ]['plural'] ?? '' );
}
function gm_single_label( $key ) {
	return (string) ( tawhed_sections()[ $key ]['single'] ?? '' );
}
function gm_archive_url( $key ) {
	return (string) get_post_type_archive_link( tawhed_sections()[ $key ]['type'] ?? '' );
}

/** How many published items a section has. */
function gm_count( $key ) {
	$n = 0;
	foreach ( gm_types( $key ) as $t ) {
		$c  = wp_count_posts( $t );
		$n += (int) ( $c->publish ?? 0 );
	}
	return $n;
}

/** The section's drawing (inline SVG: trusted, no input in it). */
function gm_icon( $key ) {
	$icons = array(
		'audio'      => '<path d="M5 14v-2a7 7 0 0 1 14 0v2M5 14h3v5H6a1 1 0 0 1-1-1v-4zm14 0h-3v5h2a1 1 0 0 0 1-1v-4z"/>',
		'video'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/>',
		'consult'    => '<path d="M4 4h13a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-6l-4 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM9 8a1.8 1.8 0 1 1 2.7 1.5c-.6.3-.8.7-.8 1.3M10.9 12.6h.01"/>',
		'book'       => '<path d="M5 4h10a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4zm0 13a3 3 0 0 1 3-3h10"/>',
		'article'    => '<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/>',
		'recitation' => '<path d="M12 6.5C10 5 7 4.5 3.5 4.5v13c3.5 0 6.5.5 8.5 2 2-1.5 5-2 8.5-2v-13c-3.5 0-6.5.5-8.5 2zM12 6.5v13"/>',
		'msh'        => '<path d="m4 20 1-4L16.5 4.5a2.1 2.1 0 0 1 3 3L8 19zM14.5 6.5l3 3"/>',
		'about'      => '<circle cx="12" cy="8" r="4"/><path d="M4 20.5c.8-4 4-6 8-6s7.2 2 8 6"/>',
		'series'     => '<path d="M4 6h16M4 12h16M4 18h10"/>',
		'season'     => '<path d="M19 14.5A7.5 7.5 0 0 1 9.5 5a7.5 7.5 0 1 0 9.5 9.5z"/>',
	);
	return '<svg class="gm-type-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $icons[ $key ] ?? $icons['article'] ) . '</svg>';
}

/* ---------- one item ---------- */

/** An original field of an old item. */
function gm_old_meta( $id, $key ) {
	$v = get_post_meta( $id, '_bawaba_' . $key, true );
	return is_scalar( $v ) ? (string) $v : '';
}

/** Is it one of the original's items, not moved yet? */
function gm_is_old( $post ) {
	return in_array( get_post_type( $post ), gm_legacy_types(), true );
}

/** 2730 → «45:30»; 3909 → «1:05:09». */
function gm_duration_text( $s ) {
	$s = (int) round( (float) $s );
	if ( $s <= 0 ) {
		return '';
	}
	$h = intdiv( $s, 3600 );
	return $h ? sprintf( '%d:%02d:%02d', $h, intdiv( $s % 3600, 60 ), $s % 60 ) : sprintf( '%d:%02d', intdiv( $s, 60 ), $s % 60 );
}

/**
 * What an item plays or opens:
 *   url (as entered) · yt (YouTube id) · vimeo ([id, key]) · file (an audio, video or PDF address) · alt (the video's copy,
 *   used when YouTube refuses) · short (an upright clip) · duration (words) · seconds · order (its number in its series).
 */
function gm_media( $post ) {
	$p = get_post( $post );
	static $kept = array();
	if ( isset( $kept[ $p->ID ] ) ) {
		return $kept[ $p->ID ];
	}
	$key = gm_key( $p );
	$out = array( 'url' => '', 'yt' => '', 'vimeo' => null, 'file' => '', 'alt' => '', 'short' => false, 'duration' => '', 'seconds' => 0, 'order' => 0 );
	if ( gm_is_old( $p ) ) {
		$field           = array( 'audio' => 'audio_url', 'video' => 'video_url', 'book' => 'file_url' )[ $key ] ?? '';
		$out['url']      = $field ? gm_old_meta( $p->ID, $field ) : '';
		$out['duration'] = in_array( $key, array( 'audio', 'video' ), true ) ? gm_old_meta( $p->ID, 'duration' ) : '';
		$out['order']    = absint( gm_old_meta( $p->ID, 'episode_no' ) );
		$d               = tawhed_detect_link( $out['url'] );
		if ( 'youtube' === $d['kind'] ) {
			$out['yt'] = (string) tawhed_safe_yt( $d['youtube_id'] );
		}
	} else {
		$out['url']      = (string) get_post_meta( $p->ID, 'tawhed_media_url', true );
		$out['order']    = (int) get_post_meta( $p->ID, 'tawhed_series_order', true );
		$out['seconds']  = (int) get_post_meta( $p->ID, 'tawhed_duration', true );
		$out['duration'] = gm_duration_text( $out['seconds'] ) ?: gm_old_meta( $p->ID, 'duration' ); // moved with a duration only its writer understood
		$out['short']    = (bool) get_post_meta( $p->ID, 'tawhed_is_short', true );
		if ( 'youtube' === get_post_meta( $p->ID, 'tawhed_media_kind', true ) ) {
			$src         = tawhed_video_source( $p->ID );
			$out['yt']   = (string) $src['yt'];
			$out['alt']  = (string) $src['alt'];
			$out['file'] = (string) $src['file'];
		}
	}
	if ( '' === $out['yt'] && '' === $out['file'] && '' !== $out['url'] ) {
		$out['vimeo'] = tawhed_vimeo_id( $out['url'] );
		if ( ! $out['vimeo'] ) {
			$out['file'] = $out['url'];
		}
	}
	$kept[ $p->ID ] = $out;
	return $out;
}

/** Is the address a video file (played in the page)? */
function gm_is_video_file( $url ) {
	return (bool) preg_match( '/\.(mp4|webm|ogv|m4v|mov)([?#].*)?$/i', (string) $url );
}

/** A YouTube video's picture, by its address (nothing is asked of YouTube by the server). */
function gm_yt_poster( $id ) {
	return $id ? 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg' : '';
}

/** The question of a consultation, and who asked as the site shows it. */
function gm_question( $id ) {
	return gm_is_old( $id ) ? gm_old_meta( $id, 'question' ) : (string) get_post_meta( $id, 'tawhed_question', true );
}
function gm_questioner( $id ) {
	return gm_is_old( $id ) ? gm_old_meta( $id, 'questioner' ) : (string) get_post_meta( $id, 'tawhed_questioner', true );
}

/** The minutes an article takes. */
function gm_reading_time( $post ) {
	$text  = trim( wp_strip_all_tags( get_post( $post )->post_content ) );
	$words = $text ? count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) ) : 0;
	return max( 1, (int) ceil( $words / 180 ) );
}

/** Every opening, play and read of an item, the original theme's count included (it is kept where it was). */
function gm_views( $id ) {
	$n = 0;
	foreach ( array( '_tawhed_views', '_tawhed_plays', '_tawhed_reads', '_bawaba_views' ) as $k ) {
		$n += (int) get_post_meta( $id, $k, true );
	}
	return $n;
}

/**
 * The line under a card's title: date, length, reading time, views (hidden under the least number, «أرقام العرض»).
 */
function gm_meta_line( $post = null ) {
	$p     = get_post( $post );
	$key   = gm_key( $p );
	$sep   = '<span class="gm-sep" aria-hidden="true">·</span><wbr>'; // a line may break between two facts, never inside one
	$items = array( '<time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time>' );
	if ( in_array( $key, array( 'audio', 'video', 'recitation' ), true ) && '' !== ( $d = gm_media( $p )['duration'] ) ) {
		$items[] = '<span>المدة: <bdi>' . esc_html( $d ) . '</bdi></span>';
	}
	if ( 'article' === $key || 'msh' === $key ) {
		$items[] = '<span>' . esc_html( number_format_i18n( gm_reading_time( $p ) ) ) . ' د للقراءة</span>';
	}
	$out = implode( $sep, $items );
	if ( tawhed_num( 'view_on' ) ) {
		$n = gm_views( $p->ID );
		if ( $n >= max( 1, tawhed_num( 'view_min' ) ) ) {
			$out .= $sep . '<span class="gm-vw">' . esc_html( number_format_i18n( $n ) ) . ' مشاهدة</span>';
		}
	}
	return '<p class="gm-meta">' . $out . '</p>';
}

/** The picture of a card, or what stands for it. $size: gm-card | gm-book. Escaped. */
function gm_card_picture( $post, $key ) {
	$p = get_post( $post );
	if ( has_post_thumbnail( $p ) ) {
		$img = get_the_post_thumbnail( $p, 'book' === $key ? 'bawaba-book' : 'bawaba-card', array( 'loading' => 'lazy', 'alt' => '' ) );
		if ( $img ) {
			return $img;
		}
	}
	$m = in_array( $key, array( 'video', 'audio' ), true ) ? gm_media( $p ) : null;
	if ( $m && $m['yt'] ) {
		return '<img src="' . esc_url( gm_yt_poster( $m['yt'] ) ) . '" alt="" loading="lazy">';
	}
	if ( 'video' === $key && $m['file'] && gm_is_video_file( $m['file'] ) ) {
		return '<video class="gm-card-frame" src="' . esc_url( $m['file'] ) . '#t=0.5" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true"></video>';
	}
	$def = gm_default_thumb( $key );
	return $def ? '<img src="' . esc_url( $def ) . '" alt="" loading="lazy">' : '<span class="gm-media-ph">' . gm_icon( $key ) . '</span>';
}

/* ---------- series ---------- */

/**
 * The published items of a series in their order: by number, then those with no number, each by date.
 * $type: only the items of one post type (the list beside a lesson: its own kind).
 */
function gm_series_ids( $term, $type = '' ) {
	$ids = get_posts(
		array(
			'post_type'      => $type ? $type : gm_all_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'orderby'        => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => (int) $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( ! $ids ) {
		return array();
	}
	update_meta_cache( 'post', $ids );
	$key = 'lecture_series' === $term->taxonomy ? '_bawaba_episode_no' : 'tawhed_series_order';
	$at  = array_flip( $ids );
	$no  = array();
	foreach ( $ids as $id ) {
		$no[ $id ] = absint( get_post_meta( $id, $key, true ) ) ?: PHP_INT_MAX;
	}
	usort( $ids, fn( $a, $b ) => array( $no[ $a ], $at[ $a ] ) <=> array( $no[ $b ], $at[ $b ] ) );
	return $ids;
}

/**
 * The series shown as chips: most items first ($by 'count') or by name. Old series are listed while they have items.
 * → terms, each with ->url and ->n.
 */
function gm_series_list( $by = 'count', $max = 0 ) {
	$tax   = array_values( array_filter( array( 'tawhed_series', 'lecture_series' ), 'taxonomy_exists' ) );
	$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'parent' => 0 ) );
	$out   = array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$url = get_term_link( $t );
		if ( $t->count > 0 && ! is_wp_error( $url ) ) {
			$t->url = $url;
			$t->n   = (int) $t->count;
			$out[]  = $t;
		}
	}
	usort( $out, 'count' === $by ? fn( $a, $b ) => array( $b->n, $a->term_id ) <=> array( $a->n, $b->term_id ) : fn( $a, $b ) => strcmp( $a->name, $b->name ) );
	return $max ? array_slice( $out, 0, $max ) : $out;
}

/** «السلاسل العلمية» as chips. Escaped. */
function gm_series_chips( $list, $label = '' ) {
	$html = '';
	foreach ( $list as $t ) {
		$html .= '<li><a href="' . esc_url( $t->url ) . '">' . esc_html( $t->name ) . ' <em>' . esc_html( number_format_i18n( $t->n ) ) . '</em></a></li>';
	}
	return $html ? '<ul class="gm-chips"' . ( $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $html . '</ul>' : '';
}

/* ---------- topics ---------- */

/*
 * The original's «topics» crossed its sections: one topic page listed its lessons, articles and answers together. Each
 * section has its own categories now, so a topic is the categories that carry one name: /tpc/<number>/ lists them all.
 */
function gm_topic_taxes() {
	$out = array();
	foreach ( tawhed_sections() as $s ) {
		if ( $s['cat'] ) {
			$out[] = $s['cat'][0];
		}
	}
	if ( taxonomy_exists( 'topic' ) ) {
		$out[] = 'topic';
	}
	return $out;
}

/** The terms of every section named $name, the smallest number first (its number is the topic's address). */
function gm_topic_terms( $name ) {
	$t = get_terms( array( 'taxonomy' => gm_topic_taxes(), 'name' => (string) $name, 'hide_empty' => false, 'orderby' => 'term_id' ) );
	return is_wp_error( $t ) ? array() : array_values( $t );
}

/** The topic of the page asked for: { name, terms, url }, or null. */
function gm_topic_current() {
	static $c = false;
	if ( false === $c ) {
		$c  = null;
		$id = absint( get_query_var( 'gm_tpc' ) );
		if ( $id ) {
			$to = gm_term_new_id( $id ) ?: $id; // the number of an original topic, moved since
			$t  = get_term( $to );
			if ( $t && ! is_wp_error( $t ) && in_array( $t->taxonomy, gm_topic_taxes(), true ) ) {
				$terms = gm_topic_terms( $t->name );
				$c     = $terms ? (object) array( 'name' => $t->name, 'terms' => $terms, 'url' => gm_topic_url( $t->name, $terms ), 'id' => $id ) : null;
			}
		}
	}
	return $c;
}

function gm_topic_url( $name, $terms = null ) {
	$terms = $terms ?? gm_topic_terms( $name );
	if ( ! $terms ) {
		return '';
	}
	return tawhed_pretty_links() ? home_url( user_trailingslashit( 'tpc/' . $terms[0]->term_id ) ) : add_query_arg( array( 'tawhed_page' => 'topic', 'gm_tpc' => $terms[0]->term_id ), home_url( '/' ) );
}

/* ---------- small pieces ---------- */

/** The site's accounts as the original printed them. Escaped. */
function gm_socials() {
	$html = '';
	foreach ( tawhed_social_links() as list( $label, $url ) ) {
		$html .= '<a class="gm-social" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
	}
	return $html;
}

/** The grid of a section's cards. */
function gm_grid( $key ) {
	return array( 'consult' => 'gm-grid-2', 'book' => 'gm-grid-books' )[ $key ] ?? 'gm-grid-3';
}

/** The cards of the current loop (or of $q). */
function gm_cards( $grid = 'gm-grid-3', $q = null ) {
	global $wp_query;
	$q = $q ?: $wp_query;
	echo '<div class="gm-grid ' . esc_attr( $grid ) . '">';
	while ( $q->have_posts() ) {
		$q->the_post();
		get_template_part( 'template-parts/card' );
	}
	echo '</div>';
	wp_reset_postdata();
}
