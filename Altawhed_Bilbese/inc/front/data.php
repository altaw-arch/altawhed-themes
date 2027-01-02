<?php
/**
 * The public pages' data, in the same shape the approved prototype pages read
 * (window.TawhedSheikhsList, window.TawhedSiteData, window.TawhedAudioData), built from the database.
 *
 * No load on the server: the data is built once after any change (save, delete, term edit), written to a static
 * file under uploads/tawhed-cache/, and every page links that file with a content hash in its name, so browsers
 * cache it and the database is not queried per visit.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_DATA_OPTION = 'tawhed_front_data_file'; // [url, path, hash]

/** "الشيخ الدكتور فلان (رحمه الله)": the form the prototype's sheikh module reads (it shows it as «د/ فلان»). */
function tawhed_sheikh_fullname( $term ) {
	if ( ! $term ) {
		return '';
	}
	$kind = tawhed_sheikh_kind( $term );
	$late = (bool) get_term_meta( $term->term_id, 'tawhed_late', true );
	// «منوعات» and the like: the name alone (sheikhs.js then shows no title).
	// The plain name: WordPress keeps «&» in a term name as «&amp;», and the site's scripts now escape names themselves.
	return ( array( 'dr' => 'الشيخ الدكتور ', 'none' => '', 'sheikh' => 'الشيخ ' )[ $kind ] ) . tawhed_clean_name( html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ) . ( $late ? ' (رحمه الله)' : '' );
}

/**
 * The sheikh's name as sheikhs.js writes it (displayHTML: «د/» or «الشيخ/», the name, «(رحمه الله)»), printed by the page
 * itself: it showed the raw full name, or nothing, until the scripts ran, then changed (owner's report, 10 Dec 2026).
 */
function tawhed_sheikh_display_html( $full, $plain = false ) {
	$full  = (string) $full;
	// As parts() in sheikhs.js. (12 Dec 2026: these patterns had lost their backslashes, «(.*?)» emptied every name, so the
	// pages came with no name and it appeared seconds later when the script filled it; and «د.» took any «د» for a doctor.)
	$title = preg_match( '/الدكتور|د\./u', $full ) ? 'د/' : ( false !== strpos( $full, 'الشيخ' ) ? 'الشيخ/' : '' );
	$core  = trim( preg_replace( '/\s+/u', ' ', preg_replace( '/الشيخ|الدكتور|د\./u', '', preg_replace( '/\(.*?\)/u', '', $full ) ) ) );
	$rh    = false !== strpos( $full, '(رحمه الله)' );
	$k     = ' data-sk="' . esc_attr( $full ) . '"';
	return ( $title ? '<span class="sk-t"' . $k . '>' . esc_html( $title ) . '</span> ' : '' ) . '<span class="sk-n"' . $k . '>' . esc_html( $core ) . '</span>' . ( $rh && ! $plain ? ' <span class="sk-r"' . $k . '>(رحمه الله)</span>' : '' );
}

/**
 * A series' lessons in the order their titles give, where the saved order has a block out of place (owner's request,
 * 9 Dec 2026). On the live site: «شرح كتاب التتبع» showed its lesson «(1) – مقدمة» last (no saved order);
 * «الطحاوية [2] – محاضرة (1…8)» came after «[2] – محاضرة (26)»; «إعراب سورة يوسف [62 – 67]» after «[68 – …]».
 * Only when every title carries numbers, no two titles carry the same numbers (topic numbering — «البسملة (1)»,
 * «البسملة (2)» — repeats them, so it is left alone), 9 titles in 10 share one name before the numbers, and the order
 * is wrong in one or two places only (an order wrong everywhere — dates in titles, say — is not forced). Lessons are
 * then sorted by their numbers in turn: [part] then (lecture), or the first verse. The saved order is not changed.
 */
function tawhed_lessons_title_order( $lessons ) {
	$n = count( $lessons );
	if ( $n < 4 ) {
		return $lessons;
	}
	$ar = array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' );
	$tu = array();
	$pf = array();
	foreach ( $lessons as $l ) {
		$t = strtr( (string) ( $l['t'] ?? '' ), $ar );
		if ( ! preg_match_all( '/\d+/', $t, $m ) ) {
			return $lessons; // a title without a number
		}
		$tu[] = array_map( 'intval', $m[0] );
		$pf[] = trim( preg_replace( '/[\s\[\(\-–—:،]+$/u', '', preg_split( '/\d/', $t, 2 )[0] ) );
	}
	if ( count( array_unique( array_map( fn( $x ) => implode( '.', $x ), $tu ) ) ) !== $n ) {
		return $lessons; // numbers repeat: topic numbering
	}
	$count = array_count_values( $pf );
	arsort( $count );
	$top = (string) array_key_first( $count );
	if ( mb_strlen( $top ) < 6 || $count[ $top ] < $n * 0.9 ) {
		return $lessons; // not one running name
	}
	$cmp  = function ( $a, $b ) {
		$len = max( count( $a ), count( $b ) );
		for ( $k = 0; $k < $len; $k++ ) {
			$x = $a[ $k ] ?? -1;
			$y = $b[ $k ] ?? -1;
			if ( $x !== $y ) {
				return $x <=> $y;
			}
		}
		return 0;
	};
	$desc = 0;
	for ( $k = 1; $k < $n; $k++ ) {
		if ( $cmp( $tu[ $k ], $tu[ $k - 1 ] ) < 0 ) {
			++$desc;
		}
	}
	if ( $desc < 1 || $desc > 2 ) {
		return $lessons; // in order already, or out of order everywhere
	}
	$keys = array_keys( $lessons );
	usort( $keys, fn( $a, $b ) => $cmp( $tu[ $a ], $tu[ $b ] ) ?: $a <=> $b );
	return array_map( fn( $k ) => $lessons[ $k ], $keys );
}

function tawhed_front_query( $type, $extra = array() ) {
	$type  = tawhed_types_with( $type );
	$posts = get_posts(
		array_merge(
			array(
				'post_type'              => $type,
				'post_status'            => 'publish',
				'has_password'           => false, // password-protected items stay off the public data
				'numberposts'            => -1,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => true,
				'update_post_meta_cache' => true,
			),
			$extra
		)
	);
	// The pictures of all these items in one query, not one (or two) per item.
	$thumbs = array();
	foreach ( $posts as $p ) {
		$t = (int) get_post_meta( $p->ID, '_thumbnail_id', true ); // meta already in cache
		if ( $t ) {
			$thumbs[ $t ] = $t;
		}
	}
	if ( $thumbs ) {
		_prime_post_caches( array_values( $thumbs ), false, true );
	}
	return apply_filters( 'tawhed_front_posts', $posts );
}

/**
 * An address made safe to place as it is in CSS url(…), in HTML attributes and in share tags: spaces, brackets,
 * quotes and Arabic letters are percent-encoded (existing %XX stay as they are). File names with spaces or Arabic
 * letters (uploaded through «الملفات» or imported) otherwise break the pictures in the page and in link previews.
 */
/**
 * A title as plain text for the data files (security review, 10 Dec 2026). The pages' scripts put titles into HTML, some
 * of them inside attributes (aria-label="…", data-share-title="…"): a title that kept a tag or a straight quote (an
 * Author's <abbr title="…">, a visitor's question) could end the attribute and add a script. A title is text: no tags,
 * no entities, and none of the characters that end an attribute or open a tag (" < > shown as ” ‹ ›).
 */
/**
 * A recitation's narration: the one set in its editor, else the one its title names («… برواية هشام عن ابن عامر»; owner,
 * 11 Dec 2026: the site's narrations had none set, so the recitations page did not show them). Plain text: the page escapes it where it shows it.
 */
function tawhed_recitation_riwaya( $p ) {
	$rw = get_the_terms( $p->ID, 'tawhed_riwaya' );
	if ( $rw && ! is_wp_error( $rw ) ) {
		// Plain text: WordPress keeps term names escaped («&amp;»), and the page escapes what it shows, so it showed «&amp;».
		return html_entity_decode( $rw[0]->name, ENT_QUOTES, 'UTF-8' );
	}
	if ( preg_match( '/(?:^|\s)برواي[ةه]\s+([^\[\](){}|«»\-–—،,.:]+)/u', (string) $p->post_title, $m ) ) {
		$name = trim( preg_replace( '/\s+/u', ' ', $m[1] ) );
		if ( '' !== $name && mb_strlen( $name ) <= 60 && ! preg_match( '/^حفص\b/u', $name ) ) {
			return $name; // plain text, escaped where it is shown
		}
	}
	return '';
}

function tawhed_data_title( $p ) {
	$t = html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( strtr( $t, array( '"' => '”', '<' => '‹', '>' => '›' ) ) );
}

function tawhed_safe_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	return preg_replace_callback(
		'~%(?![0-9A-Fa-f]{2})|[^A-Za-z0-9\-._\~:/?#\[\]@!$&*+,;=%]~u',
		fn( $m ) => rawurlencode( $m[0] ),
		$url
	);
}

/**
 * A video's kind, for its player only: «short» (a vertical YouTube Short: the player stands upright) or «long» (any other).
 * The site shows no «مقطع» / «محاضرة» label: a video's duration says it (owner's decision, 11 Dec 2026). The other
 * parameters are kept so the callers need not change.
 */
function tawhed_video_type( $post_id, $dur = null, $in_series = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	return get_post_meta( $post_id, 'tawhed_is_short', true ) ? 'short' : 'long';
}

/**
 * A picture's name without the numbers WordPress adds to copies («صوتيات-جمال-7.png» → «صوتيات-جمال»): the same design
 * uploaded again. '' for names that say nothing (YouTube's own, photos named by their date, numbers alone).
 */
function tawhed_pic_key( $file ) {
	$n = mb_strtolower( preg_replace( '/\.[^.]+$/', '', wp_basename( (string) $file ) ) );
	$n = preg_replace( array( '/-(?:scaled|\d+x\d+|\d+w)$/', '/-\d{1,3}$/' ), '', $n );
	return preg_match( '/^(?:(?:maxres|sd|hq|mq)?default|photo_|image|img|screenshot|whatsapp|capture|video-\d|audio-\d)|^[\d\-_. ]*$/u', $n ) ? '' : $n;
}

/**
 * Each sheikh's own design for his audio and for his videos (owner, 2 Jan 2027): the picture most of his items of that kind
 * carry. One item, or one whole series, is one vote, so a long series' design is not taken for the sheikh's; two votes
 * at least; a design used more in the other kind belongs there. [ sheikh term id => [ 'tawhed_audio' | 'tawhed_video' =>
 * attachment id ] ], kept an hour and made again with the site's data (tawhed_front_build).
 */
function tawhed_sheikh_pics( $fresh = false ) {
	static $now = null;
	if ( ! $fresh && null !== $now ) {
		return $now;
	}
	$kept = $fresh ? false : get_transient( 'tawhed_sheikh_pics' );
	if ( is_array( $kept ) ) {
		$now = $kept;
		return $now;
	}
	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$rows = (array) $wpdb->get_results(
		"SELECT p.ID AS id, p.post_type AS type, tt.term_id AS sheikh, m.meta_value AS pic, f.meta_value AS file
		FROM {$wpdb->posts} p
		JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id'
		JOIN {$wpdb->postmeta} f ON f.post_id = m.meta_value AND f.meta_key = '_wp_attached_file'
		JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
		JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'tawhed_sheikh'
		WHERE p.post_type IN ('tawhed_audio','tawhed_video') AND p.post_status = 'publish'"
	);
	$in = array(); // item => its series
	foreach ( (array) $wpdb->get_results( "SELECT r.object_id AS id, tt.term_id AS series FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'tawhed_series'" ) as $r ) {
		$in[ (int) $r->id ] = (int) $r->series;
	}
	// phpcs:enable
	$votes = array(); // sheikh => design => kind => voters
	$files = array(); // sheikh => design => attachment => items
	foreach ( $rows as $r ) {
		$k = tawhed_pic_key( $r->file );
		if ( '' === $k ) {
			continue;
		}
		$s = (int) $r->sheikh;
		$votes[ $s ][ $k ][ $r->type ][ isset( $in[ (int) $r->id ] ) ? 's' . $in[ (int) $r->id ] : 'p' . (int) $r->id ] = 1;
		$files[ $s ][ $k ][ (int) $r->pic ] = ( $files[ $s ][ $k ][ (int) $r->pic ] ?? 0 ) + 1;
	}
	$now = array();
	foreach ( $votes as $s => $designs ) {
		foreach ( array( 'tawhed_audio' => 'tawhed_video', 'tawhed_video' => 'tawhed_audio' ) as $kind => $other ) {
			$best = 1;
			foreach ( $designs as $k => $v ) {
				$n = count( $v[ $kind ] ?? array() );
				if ( $n > $best && $n >= count( $v[ $other ] ?? array() ) ) {
					$best = $n;
					arsort( $files[ $s ][ $k ] );
					$now[ $s ][ $kind ] = (int) array_key_first( $files[ $s ][ $k ] );
				}
			}
		}
	}
	set_transient( 'tawhed_sheikh_pics', $now, HOUR_IN_SECONDS );
	return $now;
}

/**
 * The picture of a series that was given none: its sheikh's design for its kind, audio or video (owner, 2 Jan 2027). ''
 * when he has none, or when the lessons themselves carry one design of their own (then it is the series').
 */
function tawhed_series_sheikh_pic( $term_id ) {
	$posts = get_posts(
		array(
			'post_type'      => array( 'tawhed_audio', 'tawhed_video' ),
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'tawhed_series', 'terms' => (int) $term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$kinds   = array();
	$sheikhs = array();
	$designs = array();
	foreach ( $posts as $p ) {
		$kinds[ $p->post_type ] = ( $kinds[ $p->post_type ] ?? 0 ) + 1;
		foreach ( (array) ( get_the_terms( $p->ID, 'tawhed_sheikh' ) ?: array() ) as $t ) {
			if ( $t instanceof WP_Term ) {
				$sheikhs[ $t->term_id ] = ( $sheikhs[ $t->term_id ] ?? 0 ) + 1;
			}
		}
		$th = (int) get_post_thumbnail_id( $p );
		$k  = $th ? tawhed_pic_key( get_post_meta( $th, '_wp_attached_file', true ) ) : '';
		if ( '' !== $k ) {
			$designs[ $k ] = ( $designs[ $k ] ?? 0 ) + 1;
		}
	}
	if ( ! $sheikhs || ( $designs && max( $designs ) > 1 ) ) {
		return '';
	}
	arsort( $sheikhs );
	$kind = ( $kinds['tawhed_video'] ?? 0 ) > ( $kinds['tawhed_audio'] ?? 0 ) ? 'tawhed_video' : 'tawhed_audio';
	$pic  = tawhed_sheikh_pics()[ array_key_first( $sheikhs ) ][ $kind ] ?? 0;
	return $pic ? tawhed_img_url( $pic ) : '';
}

/**
 * A series' picture: its own; else its sheikh's design for its kind; else its first lesson's (the lesson's own picture, else its YouTube picture). The owner's
 * rule, wherever a series is shown (cards, search, slider, link previews). '' when none of its lessons has one.
 */
function tawhed_series_image( $term_id ) {
	$own = (string) get_term_meta( $term_id, 'tawhed_image', true );
	if ( '' !== $own ) {
		return $own;
	}
	$cached = wp_cache_get( 'series_img_' . $term_id, 'tawhed' );
	if ( false !== $cached ) {
		return $cached;
	}
	$img = tawhed_series_sheikh_pic( $term_id );
	if ( '' !== $img ) {
		wp_cache_set( 'series_img_' . $term_id, $img, 'tawhed' );
		return $img;
	}
	$posts = get_posts(
		array(
			'post_type'      => array( 'tawhed_audio', 'tawhed_video' ),
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'no_found_rows'  => true,
			'tax_query'      => array( array( 'taxonomy' => 'tawhed_series', 'terms' => (int) $term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array( 'date' => 'ASC' ),
		)
	);
	// The lesson numbered first (an unnumbered one counts last), then the oldest.
	usort( $posts, fn( $a, $b ) => ( (int) get_post_meta( $a->ID, 'tawhed_series_order', true ) ?: 9999 ) <=> ( (int) get_post_meta( $b->ID, 'tawhed_series_order', true ) ?: 9999 ) );
	$img = '';
	foreach ( $posts as $p ) {
		$img = function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $p ) : (string) get_the_post_thumbnail_url( $p, 'medium_large' );
		$yt  = tawhed_safe_yt( get_post_meta( $p->ID, 'tawhed_youtube_id', true ) );
		$img = $img ?: ( preg_match( '/^[\w-]{11}$/', $yt ) ? 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg' : '' );
		if ( $img ) {
			break;
		}
	}
	wp_cache_set( 'series_img_' . $term_id, $img, 'tawhed' );
	return $img;
}

function tawhed_front_build() {
	tawhed_sheikh_pics( true ); // each sheikh's designs, from the items as they are now
	$first = function ( $post_id, $tax ) {
		$t = get_the_terms( $post_id, $tax );
		return ( $t && ! is_wp_error( $t ) ) ? $t : array();
	};
	$img   = fn( $id ) => tawhed_safe_url( function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $id ) : get_the_post_thumbnail_url( $id, 'medium_large' ) ); // the light WebP copy where there is one
	$meta  = fn( $id, $k ) => get_post_meta( $id, $k, true );
	$murl  = fn( $id ) => tawhed_safe_url( get_post_meta( $id, 'tawhed_media_url', true ) );
	$date  = fn( $p ) => date_i18n( "j/\u{200F}n/\u{200F}Y", strtotime( $p->post_date ) );

	// Sheikhs: [full name, photo, profile URL, reciter only], ordered as set on the الدعاة screen.
	// A reciter only is known everywhere (name and photo in التلاوات) but is not listed on the الدعاة page.
	$sheikh_terms = get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) );
	usort( $sheikh_terms, fn( $a, $b ) => ( (int) get_term_meta( $a->term_id, 'tawhed_order', true ) ?: 9999 ) <=> ( (int) get_term_meta( $b->term_id, 'tawhed_order', true ) ?: 9999 ) );
	$sheikhs_list = array();
	foreach ( $sheikh_terms as $t ) {
		// As saved: sheikhs.js encodes it itself (encoding it here too broke the Arabic file names).
		$photo          = (string) get_term_meta( $t->term_id, 'tawhed_photo', true );
		$misc           = tawhed_sheikh_is_misc( $t ); // «منوعات»: the site's logo, not listed among الدعاة
		$sheikhs_list[] = array( tawhed_sheikh_fullname( $t ), ( $misc ? tawhed_misc_photo() : $photo ) ?: null, get_term_link( $t ), (bool) get_term_meta( $t->term_id, 'tawhed_reciter', true ), $misc );
	}
	$who = function ( $post_id ) use ( $first ) {
		$t = $first( $post_id, 'tawhed_sheikh' );
		return $t ? tawhed_sheikh_fullname( $t[0] ) : '';
	};
	$who_all = function ( $post_id ) use ( $first ) {
		return array_map( 'tawhed_sheikh_fullname', $first( $post_id, 'tawhed_sheikh' ) );
	};
	$cat_names = fn( $post_id, $tax ) => $tax ? wp_list_pluck( $first( $post_id, $tax ), 'name' ) : array();
	$attach    = fn( $id ) => array_values( (array) ( $meta( $id, 'tawhed_attachments' ) ?: array() ) );

	// Videos.
	$videos      = array();
	$video_posts = tawhed_front_query( 'tawhed_video' );
	foreach ( $video_posts as $p ) {
		$src      = tawhed_video_source( $p->ID );
		$videos[] = array(
			'id'      => 'v' . $p->ID,
			'yt'      => $src['yt'],
			'file'    => $src['file'],
			'title'   => tawhed_data_title( $p ),
			'sheikh'  => $who( $p->ID ),
			'sheikhs' => $who_all( $p->ID ),
			'type'    => tawhed_video_type( $p->ID, (int) $meta( $p->ID, 'tawhed_duration' ), (bool) $first( $p->ID, 'tawhed_series' ) ),
			'date'    => $date( $p ),
			'day'     => get_the_date( 'Y-m-d', $p ), // for «جديد» (sheikhs.js TawhedNew)
			'dur'     => (int) $meta( $p->ID, 'tawhed_duration' ),
			'img'     => $img( $p->ID ) ?: null,
			'cats'    => $cat_names( $p->ID, 'tawhed_video_cat' ),
			'series'  => $cat_names( $p->ID, 'tawhed_series' ), // the series it is a lesson of (the video page's filter)
			'url'     => get_permalink( $p ),
			'desc'    => tawhed_plain_text( $p->post_content, $p->post_title ),
			'attach'  => $attach( $p->ID ),
		);
		if ( $src['alt'] ) {
			$videos[ count( $videos ) - 1 ]['alt'] = $src['alt']; // its copy on the storage, should YouTube not play it
		}
	}

	// Books.
	$books = array();
	foreach ( tawhed_front_query( 'tawhed_book' ) as $p ) {
		$books[] = array(
			'p'         => (string) $p->ID,
			'title'     => tawhed_data_title( $p ),
			'author'    => tawhed_clean_name( $meta( $p->ID, 'tawhed_author' ) ) ?: $who( $p->ID ),
			'date'      => get_the_date( 'Y-m-d', $p ),
			// «قراءة فقط»: no file address in the cards' data (only the download button used it; the book's page reads it).
			'pdf'       => ( $meta( $p->ID, 'tawhed_preview' ) && $meta( $p->ID, 'tawhed_preview_ro' ) ) ? null : ( $murl( $p->ID ) ?: null ),
			'page'      => get_permalink( $p ),
			'img'       => $img( $p->ID ) ?: null,
			'pages'     => (int) $meta( $p->ID, 'tawhed_pages' ),
			'size'      => (int) $meta( $p->ID, 'tawhed_file_size' ),
			'publisher' => $meta( $p->ID, 'tawhed_publisher' ),
			'year'      => $meta( $p->ID, 'tawhed_year' ),
			'cats'      => $cat_names( $p->ID, 'tawhed_book_cat' ),
			'desc'      => tawhed_plain_text( $p->post_content, $p->post_title ),
			'preview'   => (bool) $meta( $p->ID, 'tawhed_preview' ), // «غير كاملة» on its card (sheikhs.js TawhedNew)
			'ro'        => $meta( $p->ID, 'tawhed_preview' ) && $meta( $p->ID, 'tawhed_preview_ro' ), // «قراءة فقط»: no download button on its card
		);
	}

	// Consultations.
	$qa = array();
	foreach ( tawhed_front_query( 'tawhed_consult' ) as $p ) {
		$cats = $cat_names( $p->ID, 'tawhed_consult_cat' );
		$qa[] = array(
			'p'    => (string) $p->ID,
			't'    => tawhed_data_title( $p ),
			'q'    => wp_trim_words( tawhed_plain_text( (string) $meta( $p->ID, 'tawhed_question' ) ), 40, '…' ),
			'who'  => $who( $p->ID ),
			'date' => get_the_date( 'Y-m-d', $p ),
			'cat'  => $cats[0] ?? '',
			'cats' => $cats,
			'page' => get_permalink( $p ),
			// A recorded answer: audio, or video (YouTube or a video file).
			'rec'  => ( $u = (string) $meta( $p->ID, 'tawhed_media_url' ) ) ? ( ( 'youtube' === $meta( $p->ID, 'tawhed_media_kind' ) || preg_match( '#\.(mp4|webm|mov|m3u8)(\?|$)#i', $u ) ) ? 'video' : 'audio' ) : '',
		);
	}
	$qa_cats = array_values( array_unique( array_merge( ...array_map( fn( $x ) => $x['cats'], $qa ?: array( array( 'cats' => array() ) ) ) ) ) );

	// Magazine (موقع التوحيد only: elsewhere its list stays empty, in the data's shape) and articles.
	$magazine = tawhed_one() ? array() : array_map(
		fn( $p ) => array(
			'p'     => (string) $p->ID,
			'title' => tawhed_data_title( $p ),
			'issue' => $meta( $p->ID, 'tawhed_issue' ),
			'year'  => tawhed_hijri_year( $meta( $p->ID, 'tawhed_year' ) ) ?: null, // Hijri year, e.g. 1447
			'month' => tawhed_hijri_month( $meta( $p->ID, 'tawhed_hmonth' ) ) ?: null, // Hijri month 1–12
			'pdf'   => $murl( $p->ID ) ?: null,
			'pages' => (int) $meta( $p->ID, 'tawhed_pages' ),
			'img'   => $img( $p->ID ) ?: null,
			'page'  => get_permalink( $p ),
			'date'  => get_the_date( 'Y-m-d', $p ),
		),
		tawhed_front_query( 'tawhed_magazine' )
	);
	// Newest issue first: by Hijri year, then month.
	usort( $magazine, fn( $a, $b ) => ( ( $b['year'] ?? 0 ) * 100 + ( $b['month'] ?? 0 ) ) <=> ( ( $a['year'] ?? 0 ) * 100 + ( $a['month'] ?? 0 ) ) );
	$articles = array_map(
		fn( $p ) => array(
			'p'       => (string) $p->ID,
			'title'   => tawhed_data_title( $p ),
			'who'     => $who( $p->ID ),
			'excerpt' => wp_trim_words( tawhed_plain_text( $p->post_content, $p->post_title ), 30, '…' ),
			'img'     => $img( $p->ID ) ?: null,
			'page'    => get_permalink( $p ),
			'date'    => get_the_date( 'Y-m-d', $p ),
			'cats'    => $cat_names( $p->ID, 'tawhed_article_cat' ),
		),
		tawhed_front_query( 'tawhed_article' )
	);
	// «بقلم المشرف» (inc/msh.php), in the articles' shape; empty while the section is off.
	$msh = post_type_exists( 'tawhed_msh' ) ? array_map(
		fn( $p ) => array(
			'p'       => (string) $p->ID,
			'title'   => tawhed_data_title( $p ),
			'who'     => $who( $p->ID ),
			'excerpt' => wp_trim_words( tawhed_plain_text( $p->post_content, $p->post_title ), 30, '…' ),
			'img'     => $img( $p->ID ) ?: null,
			'page'    => get_permalink( $p ),
			'date'    => get_the_date( 'Y-m-d', $p ),
			'cats'    => $cat_names( $p->ID, 'tawhed_msh_cat' ),
		),
		tawhed_front_query( 'tawhed_msh' )
	) : array();

	// Audio: series (lessons from audio AND video, merged by their order: one lesson can have both), singles, recitations.
	// All audio is read once, and every series takes its lessons from it and from the videos above: one query in all,
	// instead of one per series (the site has well over a hundred series).
	$audio_posts = tawhed_front_query( 'tawhed_audio' );
	$av          = array_merge( $audio_posts, $video_posts );
	// Oldest first: a lesson without its order in the series takes its place by date, so the first lesson published is
	// lesson 1 (before, newest first: the last lesson was shown as the first).
	usort( $av, fn( $a, $b ) => strcmp( $a->post_date, $b->post_date ) ?: $a->ID <=> $b->ID );
	$by_series = array();
	foreach ( $av as $p ) {
		foreach ( $first( $p->ID, 'tawhed_series' ) as $st ) {
			$by_series[ $st->term_id ][] = $p;
		}
	}
	$series = array();
	foreach ( get_terms( array( 'taxonomy' => (array) apply_filters( 'tawhed_series_taxonomies', array( 'tawhed_series' ) ), 'hide_empty' => true ) ) as $t ) {
		$items   = $by_series[ $t->term_id ] ?? array();
		$lessons = array();
		$has     = array(); // lesson key => the post types already in it
		// The lessons' numbers are followed only when the series is really numbered (at least 4 lessons in 5 have one,
		// as after ordering it by hand in «المنصة العلمية», which numbers them all). A few numbers read from titles
		// («أعمال الحج (1)», «صوم رمضان (2)») are parts of a topic, not places in the series: such a series goes by date.
		$numbered = count( array_filter( $items, fn( $p ) => (int) $meta( $p->ID, 'tawhed_series_order' ) > 0 ) );
		$trust    = $items && $numbered * 5 >= count( $items ) * 4;
		foreach ( $items as $p ) {
			$n   = $trust ? ( (int) $meta( $p->ID, 'tawhed_series_order' ) ?: 9999 ) : 9999;
			$key = 9999 === $n ? 'x' . $p->ID : (string) $n;
			// One lesson joins its audio AND its video only. Two audios (or two videos) with the same number are two
			// different lessons, often of two sheikhs: before, they were merged into one, with one's title and the
			// other's sheikh. The second one now stays a lesson of its own, after the numbered ones.
			if ( isset( $has[ $key ][ $p->post_type ] ) ) {
				$n   = 9999;
				$key = 'x' . $p->ID;
			}
			$has[ $key ][ $p->post_type ] = true;
			$l   = $lessons[ $key ] ?? array( 'n' => $n, 't' => tawhed_data_title( $p ), 'yt' => null, 'mp3' => null, 'file' => null, 'img' => null, 'dur' => 0, 'url' => get_permalink( $p ) );
			if ( 'tawhed_audio' === $p->post_type ) {
				$kind = $meta( $p->ID, 'tawhed_media_kind' );
				if ( 'youtube' === $kind ) {
					$l['yt'] = $l['yt'] ?: tawhed_safe_yt( $meta( $p->ID, 'tawhed_youtube_id' ) );
					$l['vp'] = $l['vp'] ?? $p->ID;
				} else {
					$l['mp3'] = $murl( $p->ID );
					if ( tawhed_one() ) {
						$l['pa']  = $p->ID; // the audio item whose file it is (its duration is reported for it: inc/front/durations.php)
					}
				}
				if ( $l['mp3'] || $l['yt'] ) {
					$l['snd'] = 1; // it has an item in the audio section: only such a lesson is counted and listed as audio (31 Dec 2026)
				}
				$l['t']   = tawhed_data_title( $p ); // the audio title wins when both exist
				$l['url'] = get_permalink( $p );
			} else {
				$l['vp'] = $p->ID; // the post of its video: a watched lesson is counted there (views.js)
				$src     = tawhed_video_source( $p->ID );
				if ( null !== $src['yt'] ) {
					$l['yt'] = $src['yt'];
				} else {
					$l['file'] = $src['file'];
				}
				if ( $src['alt'] ) {
					$l['alt'] = $src['alt']; // its copy on the storage, should YouTube not play it
				}
			}
			$l['img']        = $l['img'] ?: ( $img( $p->ID ) ?: null );
			$l['dur']        = $l['dur'] ?: (int) $meta( $p->ID, 'tawhed_duration' );
			$l['sheikh']     = $l['sheikh'] ?? $who( $p->ID );
			$l['attach']     = array_merge( $l['attach'] ?? array(), $attach( $p->ID ) );
			$l['p'][]       = $p->ID; // its posts: a lesson's own address opens this lesson (routes.php, ?a=)
			$l['_t']         = max( (string) ( $l['_t'] ?? '' ), $p->post_date ); // newest of its audio and video (for «latest»)
			$lessons[ $key ] = $l;
		}
		$lessons = array_values( $lessons );
		usort( $lessons, fn( $a, $b ) => $a['n'] <=> $b['n'] ); // stable: lessons without a number stay in date order
		// Lessons without a number come after the numbered ones, numbered on from the highest (never a number in use).
		$next = 0;
		foreach ( $lessons as $l ) {
			if ( 9999 !== $l['n'] ) {
				$next = max( $next, $l['n'] );
			}
		}
		foreach ( $lessons as &$l ) {
			if ( 9999 === $l['n'] ) {
				$l['n'] = ++$next;
			}
			$l['id']     = 's' . $t->term_id . '-' . $l['n'];
			$l['series'] = (string) $t->term_id;
		}
		unset( $l );
		// A series whose titles number its lessons, put back in that order where a block is out of place
		// (tawhed_lessons_title_order); the lessons are then numbered by their new places.
		$ordered = tawhed_lessons_title_order( $lessons );
		if ( $ordered !== $lessons ) {
			foreach ( $ordered as $k => &$l ) {
				$l['n']  = $k + 1;
				$l['id'] = 's' . $t->term_id . '-' . $l['n'];
			}
			unset( $l );
			$lessons = $ordered;
		}
		if ( ! $lessons ) {
			continue; // nothing empty is ever shown
		}
		$simg     = tawhed_safe_url( get_term_meta( $t->term_id, 'tawhed_image', true ) );
		$sheikh   = $lessons[0]['sheikh'] ?? '';
		// No picture of its own: the first lesson's picture, else the first lesson's YouTube picture (lessons in order).
		$first_pic = '';
		foreach ( $lessons as $l ) {
			$first_pic = ( $l['img'] ?? '' ) ?: ( ! empty( $l['yt'] ) ? 'https://i.ytimg.com/vi/' . $l['yt'] . '/mqdefault.jpg' : '' ); // mq: no black bars (hq has them, and a series card is not 16:9)
			if ( $first_pic ) {
				break;
			}
		}
		$series[] = array(
			'id'      => (string) $t->term_id,
			'title'   => str_replace( '&amp;', '&', $t->name ), // the pages escape it themselves
			'sheikh'  => $sheikh,
			'topic'   => (string) get_term_meta( $t->term_id, 'tawhed_topic', true ),
			'desc'    => $t->description,
			'img'     => $simg ?: ( tawhed_safe_url( tawhed_series_sheikh_pic( $t->term_id ) ) ?: ( $first_pic ?: null ) ),
			'url'     => is_wp_error( get_term_link( $t ) ) ? '' : get_term_link( $t ),
			'last'    => substr( max( array_column( $lessons, '_t' ) ), 0, 10 ), // its newest lesson's date
			// A lesson without its own picture shows the series' picture.
			'lessons' => array_map( fn( $l ) => array_merge( $l, array( 'img' => ( $l['img'] ?? null ) ?: ( $simg ?: null ) ) ), $lessons ),
		);
	}
	$singles = array();
	foreach ( $audio_posts as $p ) {
		if ( $first( $p->ID, 'tawhed_series' ) ) {
			continue; // a lesson of a series: listed in its series
		}
		$cats      = $cat_names( $p->ID, 'tawhed_audio_cat' );
		$kind      = $meta( $p->ID, 'tawhed_media_kind' );
		$singles[] = array(
			'id'     => 'a' . $p->ID,
			't'      => tawhed_data_title( $p ),
			'sheikh' => $who( $p->ID ),
			'mp3'    => 'youtube' === $kind ? null : $murl( $p->ID ),
			'yt'     => 'youtube' === $kind ? tawhed_safe_yt( $meta( $p->ID, 'tawhed_youtube_id' ) ) : null,
			'cat'    => $cats[0] ?? '',
			'img'    => $img( $p->ID ) ?: null,
			'dur'    => (int) $meta( $p->ID, 'tawhed_duration' ),
			'url'    => get_permalink( $p ),
			'date'   => get_the_date( 'Y-m-d', $p ),
			'attach' => $attach( $p->ID ),
			'_t'     => $p->post_date,
		);
	}
	$recitations = array();
	// Not ordered by the surah in the query: that would leave out every recitation without one (a دعاء, a mixed one).
	foreach ( tawhed_front_query( 'tawhed_recitation' ) as $p ) {
		$recitations[] = array(
			'id'      => 'r' . $p->ID,
			'surah'   => (int) $meta( $p->ID, 'tawhed_surah' ) ?: null,
			// Every surah of the recitation (it is listed under each), its kind (mixed · dua · '' a surah) and its narration.
			'surahs'  => array_values( array_filter( array_map( 'intval', explode( ',', (string) $meta( $p->ID, 'tawhed_surahs' ) ) ) ) ) ?: ( (int) $meta( $p->ID, 'tawhed_surah' ) ? array( (int) $meta( $p->ID, 'tawhed_surah' ) ) : array() ),
			'kind'    => (string) $meta( $p->ID, 'tawhed_rec_kind' ),
			'riwaya'  => tawhed_recitation_riwaya( $p ),
			'kh'      => (string) $meta( $p->ID, 'tawhed_khatma' ), // its «ختمة», '' for the general recordings
			't'       => tawhed_data_title( $p ),
			'reciter' => $who( $p->ID ),
			'mp3'     => $murl( $p->ID ),
			'img'     => $img( $p->ID ) ?: null,
			'dur'     => (int) $meta( $p->ID, 'tawhed_duration' ),
			'url'     => get_permalink( $p ),
			'date'    => get_the_date( 'Y-m-d', $p ),
		);
	}
	// In Mushaf order; those without a surah after them (usort keeps the query's order among equals).
	usort( $recitations, fn( $a, $b ) => ( $a['surah'] ?: 999 ) <=> ( $b['surah'] ?: 999 ) );
	$audio_sheikhs = array_values( array_unique( array_filter( array_merge( wp_list_pluck( $series, 'sheikh' ), wp_list_pluck( $singles, 'sheikh' ) ) ) ) );
	// Latest audio: the newest lessons and single items together, by the date they were published (before: the last
	// lessons of the first series in alphabetical order, then the first singles, whatever their dates).
	$latest = array();
	foreach ( $series as $s ) {
		foreach ( $s['lessons'] as $l ) {
			if ( ! empty( $l['snd'] ) ) {
				$latest[] = $l + array( 'seriesTitle' => $s['title'] );
			}
		}
	}
	$latest = array_merge( $latest, $singles );
	usort( $latest, fn( $a, $b ) => strcmp( $b['_t'], $a['_t'] ) );
	$latest = array_slice( $latest, 0, 24 );
	// The publishing times were only for that: they do not go into the site's data.
	// A lesson keeps its day (Y-m-d) for the search results page; the full time goes.
	$drop = function ( &$list ) {
		foreach ( $list as &$x ) {
			if ( ! isset( $x['date'] ) && ! empty( $x['_t'] ) ) {
				$x['date'] = substr( (string) $x['_t'], 0, 10 );
			}
			unset( $x['_t'] );
		}
	};
	$drop( $latest );
	$drop( $singles );
	foreach ( $series as &$s ) {
		$drop( $s['lessons'] );
	}
	unset( $s );

	return apply_filters( 'tawhed_front_data', array(
		'sheikhs' => $sheikhs_list,
		'site'    => array( 'VIDEOS' => $videos, 'BOOKS' => $books, 'QA' => $qa, 'CATS' => $qa_cats, 'MAGAZINE' => $magazine, 'ARTICLES' => $articles, 'MSH' => $msh, 'MAGAZINE_IMG' => $magazine[0]['img'] ?? null ),
		'audio'   => array( 'SERIES' => $series, 'SINGLES' => $singles, 'RECITATIONS' => $recitations, 'sheikhs' => $audio_sheikhs, 'latest' => $latest ),
	) );
}

const TAWHED_DATA_REV  = 'tawhed_front_data_rev';  // changes with every change of content
const TAWHED_DATA_LOCK = 'tawhed_front_data_lock'; // one rebuild at a time

/**
 * The cached data file: [url, hash]. Rebuilt only when content changed, by ONE request at a time: while it is being
 * rebuilt, every other visitor gets the previous file at once (before, every visit after a change rebuilt the whole
 * file at the same time, which is what loaded the server most during an import). For visitors it is rebuilt at most
 * once a minute (an import saves an item every second or so); editors see their change at once.
 */
function tawhed_front_data_file() {
	// A new theme version (or a change to this file) rebuilds the file once: its shapes and formats may have changed.
	$build  = TAWHED_VERSION . '-' . filemtime( __FILE__ ) . '-' . filemtime( __DIR__ . '/permalinks.php' ) . '-' . md5( get_option( 'home' ) . get_option( 'permalink_structure' ) . apply_filters( 'tawhed_front_build', '' ) ); // the links are in the data too
	$rev    = (string) get_option( TAWHED_DATA_REV, '' );
	$cached = get_option( TAWHED_DATA_OPTION );
	if ( ! is_array( $cached ) || empty( $cached['path'] ) || ! file_exists( $cached['path'] ) ) {
		$cached = get_transient( 'tawhed_front_data_inline' ); // the uploads folder could not be written
	}
	$have = is_array( $cached ) && ( $cached['build'] ?? '' ) === $build;
	if ( $have && (string) ( $cached['rev'] ?? '' ) === $rev ) {
		return $cached;
	}
	if ( $have && time() - (int) ( $cached['at'] ?? 0 ) < MINUTE_IN_SECONDS && ! current_user_can( 'edit_posts' ) ) {
		return $cached;
	}
	$locked = tawhed_front_lock();
	// Another request is rebuilding it now: the file there is sent, even one of an older version (after an update every
	// visitor arrives with an old build at once, and all of them rebuilding together is what would load the server).
	// Only a site with no file at all builds without the lock.
	if ( ! $locked && is_array( $cached ) ) {
		return $cached;
	}
	try {
		return tawhed_front_write( $build, $rev );
	} finally {
		if ( $locked ) {
			tawhed_front_unlock();
		}
	}
}

/** An atomic lock in the options table (add_option is not one: it updates an existing row). Freed after 2 minutes at most. */
function tawhed_front_lock() {
	global $wpdb;
	$take = fn() => (bool) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", TAWHED_DATA_LOCK, (string) time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $take() ) {
		return true;
	}
	$at = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", TAWHED_DATA_LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $at && $at < time() - 2 * MINUTE_IN_SECONDS ) {
		// Left by a request that died. Taken over in one step, only if it still holds the old time: two requests seeing
		// it at once cannot both take it (before, the second deleted the first one's fresh lock and both rebuilt).
		$won = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", (string) time(), TAWHED_DATA_LOCK, (string) $at ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( TAWHED_DATA_LOCK, 'options' );
		return 1 === $won;
	}
	return false;
}

function tawhed_front_unlock() {
	global $wpdb;
	$wpdb->delete( $wpdb->options, array( 'option_name' => TAWHED_DATA_LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_cache_delete( TAWHED_DATA_LOCK, 'options' );
}

/**
 * The data in parts (0.6.1). Before, every page loaded all the site's data in one file in <head>, before the page was
 * shown: thousands of items, with every video's full description. Now:
 *   core     (every page, in <head>)  the sheikhs, the specialties, and empty lists, so any page script finds its keys;
 *   videos · books · qa · magazine · articles · audio   one file per section, loaded only by the pages that read it
 *            (tawhed_front_page_groups()), at the end of the page, before the page's own script;
 *   vdesc    the videos' descriptions, only on a video's page (they were most of the weight; nothing else shows them).
 * Each part has its own name and hash: a change in the books does not make visitors download the videos again.
 * The books' descriptions are not in the data at all: no page script reads them (the book page has its own text).
 */

/** The JavaScript of each part. */
function tawhed_front_parts( $data ) {
	$j    = fn( $v ) => wp_json_encode( $v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
	$site = $data['site'];
	$desc = array();
	foreach ( $site['VIDEOS'] as &$v ) {
		if ( '' !== (string) $v['desc'] ) {
			$desc[ $v['id'] ] = $v['desc'];
		}
		unset( $v['desc'] );
	}
	unset( $v );
	foreach ( $site['BOOKS'] as &$b ) {
		unset( $b['desc'] );
	}
	unset( $b );
	$set = fn( $obj, $vals ) => 'Object.assign(window.' . $obj . ',' . $j( $vals ) . ");\n";
	// The live search's index (assets/site/search.js): [section, title, address, sheikh, picture, date (Y-m-d), duration
	// (seconds)] for every item, series and sheikh. Loaded only when a visitor clicks into the search box.
	$audio = $data['audio'];
	$idx   = array();
	$yt    = fn( $id ) => $id ? 'https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg' : '';
	// Dates come as Y-m-d, «j/n/Y» (videos) or a full date-time (lessons): all become Y-m-d.
	$ymd   = function ( $d ) {
		$d = str_replace( "\u{200F}", '', (string) $d ); // the right-to-left marks of the shown dates
		if ( preg_match( '~^(\d{1,2})/(\d{1,2})/(\d{4})$~', $d, $m ) ) {
			return sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] );
		}
		return preg_match( '/^\d{4}-\d{2}-\d{2}/', $d ) ? substr( $d, 0, 10 ) : '';
	};
	$add   = function ( $k, $t, $u, $w = '', $img = '', $date = '', $dur = 0 ) use ( &$idx, $ymd ) {
		if ( '' !== (string) $t && '' !== (string) $u ) {
			$idx[] = array( $k, (string) $t, (string) $u, (string) $w, (string) $img, $ymd( $date ), (int) $dur );
		}
	};
	foreach ( $site['VIDEOS'] as $x ) {
		$add( 'vid', $x['title'], $x['url'], $x['sheikh'], $x['img'] ?: $yt( $x['yt'] ), $x['date'] ?? '', $x['dur'] ?? 0 );
	}
	foreach ( $audio['SERIES'] as $s ) {
		$add( 'ser', $s['title'], $s['url'], $s['sheikh'], $s['img'], $s['last'] ?? '' );
		foreach ( $s['lessons'] as $l ) {
			if ( ! empty( $l['snd'] ) ) { // a lesson that is a video alone is in the videos above
				$add( 'aud', $l['t'], $s['url'] . ( false === strpos( $s['url'], '?' ) ? '?' : '&' ) . 'n=' . $l['n'], $l['sheikh'] ?? '', $l['img'] ?: $yt( $l['yt'] ), $l['date'] ?? '', $l['dur'] ?? 0 );
			}
		}
	}
	foreach ( $audio['SINGLES'] as $x ) {
		$add( 'aud', $x['t'], $x['url'], $x['sheikh'], $x['img'] ?: $yt( $x['yt'] ), $x['date'] ?? '', $x['dur'] ?? 0 );
	}
	foreach ( $audio['RECITATIONS'] as $x ) {
		$add( 'qur', $x['t'], $x['url'], $x['reciter'], $x['img'], $x['date'] ?? '', $x['dur'] ?? 0 );
	}
	foreach ( $site['BOOKS'] as $x ) {
		$add( 'bok', $x['title'], $x['page'], $x['author'], $x['img'], $x['date'] ?? '' );
	}
	foreach ( $site['ARTICLES'] as $x ) {
		$add( 'art', $x['title'], $x['page'], $x['who'], $x['img'], $x['date'] ?? '' );
	}
	foreach ( $site['MAGAZINE'] as $x ) {
		$add( 'mag', $x['title'], $x['page'], '', $x['img'], $x['date'] ?? '' );
	}
	foreach ( $site['MSH'] ?? array() as $x ) {
		$add( 'msh', $x['title'], $x['page'], $x['who'], $x['img'], $x['date'] ?? '' );
	}
	foreach ( $site['QA'] as $x ) {
		$add( 'ask', $x['t'], $x['page'], $x['who'], '', $x['date'] ?? '' );
	}
	foreach ( $data['sheikhs'] as $s ) {
		$add( 'shk', $s[0], is_string( $s[2] ) ? $s[2] : '', '', (string) $s[1] );
	}

	/*
	 * The home page shows a few of the newest items of each section (24 at most, the dashboard's limit), and how many
	 * items each sheikh has. Before, it loaded every section whole (about 2 MB) and its blocks stayed empty until all of it
	 * had come. Its own small part now carries just that, under its own name (window.TawhedHome), so a section's full data,
	 * loaded later on its own page, is never mixed with these few items.
	 */
	$k      = 24;
	$by     = fn( $key ) => fn( $a, $b ) => strcmp( (string) ( $b[ $key ] ?? '' ), (string) ( $a[ $key ] ?? '' ) );
	$qa     = $site['QA'];
	$arts   = $site['ARTICLES'];
	usort( $qa, $by( 'date' ) );
	usort( $arts, $by( 'date' ) );
	$arts   = array_map( fn( $a ) => array_intersect_key( $a, array_flip( array( 'p', 'title', 'page', 'who', 'date', 'cats', 'img' ) ) ), array_slice( $arts, 0, $k ) );
	$mshs   = $site['MSH'] ?? array();
	usort( $mshs, $by( 'date' ) );
	$mshs   = array_map( fn( $a ) => array_intersect_key( $a, array_flip( array( 'p', 'title', 'page', 'who', 'date', 'cats', 'img' ) ) ), array_slice( $mshs, 0, $k ) );
	$latest = array_slice( $audio['latest'], 0, $k );
	$need   = array_flip( array_filter( array_column( $latest, 'series' ) ) );
	// The newest of each section: series by their newest lesson, recitations by date (their own page lists by surah).
	$all_series = $audio['SERIES'];
	usort( $all_series, $by( 'last' ) );
	$recits = $audio['RECITATIONS'];
	usort( $recits, $by( 'date' ) );
	$series = array();
	foreach ( $all_series as $i => $s ) {
		if ( $i < $k || isset( $need[ $s['id'] ] ) ) {
			$series[] = array_merge( $s, array( 'lessons' => array(), 'count' => count( $s['lessons'] ) ) );
		}
	}
	// What each sheikh has, counted as the home page counts it (its series' lessons under the series' sheikh).
	$counts = array();
	$plus   = function ( $who, $n = 1 ) use ( &$counts ) {
		$who = (string) $who;
		if ( '' !== $who ) {
			$counts[ $who ] = ( $counts[ $who ] ?? 0 ) + $n;
		}
	};
	foreach ( $site['VIDEOS'] as $x ) {
		$plus( $x['sheikh'] ?? '' );
	}
	foreach ( $audio['SINGLES'] as $x ) {
		$plus( $x['sheikh'] ?? '' );
	}
	foreach ( $audio['SERIES'] as $s ) {
		$plus( $s['sheikh'] ?? '', 1 + count( array_filter( $s['lessons'], fn( $l ) => ! empty( $l['snd'] ) ) ) ); // its videos are counted above
	}
	foreach ( $site['BOOKS'] as $x ) {
		$plus( $x['author'] ?? '' );
	}
	foreach ( $site['QA'] as $x ) {
		$plus( $x['who'] ?? '' );
	}
	foreach ( $audio['RECITATIONS'] as $x ) {
		$plus( $x['reciter'] ?? '' );
	}
	$home = array(
		'site'   => array(
			'VIDEOS'       => array_slice( $site['VIDEOS'], 0, $k ),
			'BOOKS'        => array_slice( $site['BOOKS'], 0, $k ),
			'QA'           => array_slice( $qa, 0, $k ),
			'CATS'         => $site['CATS'],
			'MAGAZINE'     => array_slice( $site['MAGAZINE'], 0, $k ),
			'MAGAZINE_IMG' => $site['MAGAZINE_IMG'],
			'ARTICLES'     => $arts,
			'MSH'          => $mshs,
		),
		'audio'  => array(
			'SERIES'      => $series,
			'SINGLES'     => array(),
			// The home page shows recitations at random (owner's request): a mixed pool, from which each visit picks its
			// own few in the browser. The pool is mixed again whenever the file is rebuilt.
			'RECITATIONS' => ( function () use ( $recits ) {
				$pool = $recits;
				shuffle( $pool );
				return array_slice( $pool, 0, 40 );
			} )(),
			'sheikhs'     => $audio['sheikhs'],
			'latest'      => $latest,
		),
		'counts' => $counts,
	);
	// «جديد»: each section's newest day (sheikhs.js TawhedNew), from all its items (pages see only part of them).
	$newest = function ( $list ) {
		$m = '';
		foreach ( $list as $x ) {
			$d = substr( (string) ( $x['day'] ?? $x['date'] ?? '' ), 0, 10 );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && $d > $m ) {
				$m = $d;
			}
		}
		return $m;
	};
	$tw_newest = array(
		'video'   => $newest( $site['VIDEOS'] ),
		'audio'   => $newest( array_merge( $audio['SINGLES'], ...array_values( array_map( fn( $s ) => $s['lessons'], $audio['SERIES'] ) ) ) ),
		'recit'   => $newest( $audio['RECITATIONS'] ),
		'book'    => $newest( $site['BOOKS'] ),
		'qa'      => $newest( $site['QA'] ),
		'mag'     => $newest( $site['MAGAZINE'] ?? array() ),
		'article' => $newest( $site['ARTICLES'] ?? array() ),
		'msh'     => $newest( $site['MSH'] ?? array() ),
	);
	// «جديد» on which items (owner, 15 Dec 2026): of the section's newest day, the 10 added last (the highest post ids);
	// in the magazine only the newest issue (the list's first: by Hijri year and month), even with others added with it.
	$day_of  = fn( $x ) => substr( (string) ( $x['day'] ?? $x['date'] ?? '' ), 0, 10 );
	$key_of  = fn( $x ) => (string) ( $x['id'] ?? $x['p'] ?? '' );
	$new_ids = function ( $list, $top ) use ( $day_of, $key_of ) {
		$on = array_values( array_filter( $list, fn( $x ) => '' !== $top && $day_of( $x ) === $top && '' !== $key_of( $x ) ) );
		usort( $on, fn( $a, $b ) => (int) preg_replace( '/\D/', '', $key_of( $b ) ) <=> (int) preg_replace( '/\D/', '', $key_of( $a ) ) );
		return array_values( array_unique( array_map( $key_of, array_slice( $on, 0, tawhed_num( 'new_count' ) ) ) ) );
	};
	$tw_new_ids = array(
		'video'   => $new_ids( $site['VIDEOS'], $tw_newest['video'] ),
		'audio'   => $new_ids( array_merge( $audio['SINGLES'], ...array_values( array_map( fn( $s ) => $s['lessons'], $audio['SERIES'] ) ) ), $tw_newest['audio'] ),
		'recit'   => $new_ids( $audio['RECITATIONS'], $tw_newest['recit'] ),
		'book'    => $new_ids( $site['BOOKS'], $tw_newest['book'] ),
		'qa'      => $new_ids( $site['QA'], $tw_newest['qa'] ),
		'mag'     => ! empty( $site['MAGAZINE'][0] ) && '' !== $key_of( $site['MAGAZINE'][0] ) ? array( $key_of( $site['MAGAZINE'][0] ) ) : array(),
		'article' => $new_ids( $site['ARTICLES'] ?? array(), $tw_newest['article'] ),
		'msh'     => $new_ids( $site['MSH'] ?? array(), $tw_newest['msh'] ),
	);
	// المنصة العلمية: the series alone, with their lesson count and newest-lesson date, without the lessons themselves.
	$plt = apply_filters( 'tawhed_front_series', array_map( fn( $s ) => array_merge( $s, array( 'lessons' => array(), 'count' => count( $s['lessons'] ) ) ), $audio['SERIES'] ) );
	return array(
		'home'     => 'window.TawhedHome=' . $j( $home ) . ";\n",
		'plt'      => 'window.TawhedSeriesList=' . $j( $plt ) . ";\n",
		'search'   => 'window.TawhedSearchIndex=' . $j( $idx ) . ";\n",
		// The player's reciter playlist (assets/site/audio.js): every recitation in a few fields, loaded only when the
		// visitor opens the list.
		'recit'    => 'window.TawhedRecitList=' . $j(
			array_map(
				fn( $x ) => array_intersect_key( $x, array_flip( array( 'id', 't', 'reciter', 'mp3', 'dur', 'surah', 'surahs', 'kind', 'riwaya', 'kh' ) ) ),
				$audio['RECITATIONS']
			)
		) . ";\n",
		// The player's series playlist: each series' lessons that have audio, in their order, in a few fields; loaded
		// only when the visitor opens the list of a lesson playing.
		'lessons'  => 'window.TawhedLessonLists=' . $j(
			(object) array_column(
				array_map(
					fn( $s ) => array(
						'id' => $s['id'],
						'v'  => array(
							't' => $s['title'],
							's' => $s['sheikh'],
							'l' => array_values(
								array_map(
									fn( $l ) => array( 'id' => $l['id'], 't' => $l['t'], 'mp3' => $l['mp3'], 'dur' => $l['dur'] ?? 0, 'n' => $l['n'], 'sheikh' => $l['sheikh'] ?? $s['sheikh'] ) + array_intersect_key( $l, array( 'nodl' => 1, 'pa' => 1 ) ),
									array_filter( $s['lessons'], fn( $l ) => ! empty( $l['mp3'] ) )
								)
							),
						),
					),
					$audio['SERIES']
				),
				'v',
				'id'
			)
		) . ";\n",
		'core'     => 'window.TawhedSheikhsList=' . $j( $data['sheikhs'] ) . ";\n"
			. 'window.TawhedNewest=' . $j( $tw_newest ) . ";\n"
			. 'window.TawhedNewIds=' . $j( $tw_new_ids ) . ";\n"
			. 'window.TawhedTopics=' . $j( tawhed_get_topics() ) . ";\n"
			// Every key present from the start (empty until its part is loaded): a script never meets «undefined».
			. 'window.TawhedSiteData=window.TawhedSiteData||{VIDEOS:[],BOOKS:[],QA:[],CATS:[],MAGAZINE:[],ARTICLES:[],MSH:[],MAGAZINE_IMG:null};' . "\n"
			. 'window.TawhedAudioData=window.TawhedAudioData||{SERIES:[],SINGLES:[],RECITATIONS:[],sheikhs:[],latest:[]};' . "\n",
		'videos'   => $set( 'TawhedSiteData', array( 'VIDEOS' => $site['VIDEOS'] ) ),
		'vdesc'    => '(function(d){(window.TawhedSiteData.VIDEOS||[]).forEach(function(v){v.desc=d[v.id]||"";});})(' . $j( (object) $desc ) . ");\n",
		'books'    => $set( 'TawhedSiteData', array( 'BOOKS' => $site['BOOKS'] ) ),
		'qa'       => $set( 'TawhedSiteData', array( 'QA' => $site['QA'], 'CATS' => $site['CATS'] ) ),
		'magazine' => $set( 'TawhedSiteData', array( 'MAGAZINE' => $site['MAGAZINE'], 'MAGAZINE_IMG' => $site['MAGAZINE_IMG'] ) ),
		'articles' => $set( 'TawhedSiteData', array( 'ARTICLES' => $site['ARTICLES'] ) ),
		'msh'      => $set( 'TawhedSiteData', array( 'MSH' => $site['MSH'] ?? array() ) ),
		'audio'    => $set( 'TawhedAudioData', $data['audio'] ),
	);
}

/** Builds and writes the data files for content revision $rev. */
function tawhed_front_write( $build, $rev ) {
	$data   = tawhed_front_build();
	$totals = function_exists( 'tawhed_front_totals' ) ? tawhed_front_totals( $data ) : null; // the footer's counters (inc/counters.php)
	$parts  = tawhed_front_parts( $data );
	unset( $data );
	$up    = wp_upload_dir();
	$dir   = trailingslashit( $up['basedir'] ) . 'tawhed-cache';
	$url   = trailingslashit( $up['baseurl'] ) . 'tawhed-cache';
	$files = array();
	$ok    = wp_mkdir_p( $dir );
	foreach ( $parts as $name => $js ) {
		if ( ! $ok ) {
			break;
		}
		$hash = substr( md5( $js ), 0, 10 );
		$path = $dir . '/data-' . ( 'core' === $name ? '' : $name . '-' ) . $hash . '.js';
		if ( ! file_exists( $path ) ) {
			// Written to a temporary name and then renamed, so a visitor never gets half a file.
			$tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
			$ok  = false !== file_put_contents( $tmp, '/* ' . $name . ' ' . gmdate( 'c' ) . " */\n" . $js ) && @rename( $tmp, $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
			if ( ! $ok && file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
		}
		$files[ $name ] = array( 'url' => $url . '/' . basename( $path ), 'path' => $path );
	}
	if ( ! $ok ) {
		// The uploads folder cannot be written: all the data goes in the page itself, kept a day so it is not rebuilt on each visit.
		$js     = implode( '', $parts );
		$inline = array( 'inline' => $js, 'hash' => substr( md5( $js ), 0, 10 ), 'build' => $build, 'rev' => $rev, 'at' => time(), 'parts' => array(), 'totals' => $totals );
		set_transient( 'tawhed_front_data_inline', $inline, DAY_IN_SECONDS );
		delete_option( TAWHED_DATA_OPTION );
		return $inline;
	}
	// Older files go once the new ones are in place; one retired in the last hour stays for pages already served.
	// The files of the build being replaced are touched now, so their hour counts from today, not from when they
	// were written (a part unchanged for days would otherwise vanish under pages opened a moment ago).
	$keep = wp_list_pluck( $files, 'path' );
	$prev = get_option( TAWHED_DATA_OPTION );
	if ( is_array( $prev ) ) {
		foreach ( array_merge( array( (string) ( $prev['url'] ?? '' ) ), array_values( (array) ( $prev['parts'] ?? array() ) ) ) as $was ) {
			$was = $was ? $dir . '/' . basename( (string) $was ) : '';
			if ( $was && ! in_array( $was, $keep, true ) && file_exists( $was ) ) {
				@touch( $was ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
	}
	foreach ( (array) glob( $dir . '/data-*.js' ) as $old ) {
		if ( $old && ! in_array( $old, $keep, true ) && filemtime( $old ) < time() - HOUR_IN_SECONDS ) {
			wp_delete_file( $old );
		}
	}
	$core   = $files['core'];
	$cached = array(
		'url'   => $core['url'],
		'path'  => $core['path'],
		'hash'  => substr( md5( $core['url'] ), 0, 10 ),
		'parts' => array_map( fn( $f ) => $f['url'], array_diff_key( $files, array( 'core' => 1 ) ) ),
		'build' => $build,
		'rev'   => $rev,
		'at'    => time(),
		'totals' => $totals,
	);
	update_option( TAWHED_DATA_OPTION, $cached, true );
	delete_transient( 'tawhed_front_data_inline' );
	return $cached;
}

/**
 * Which parts of the data the page being shown reads. Pages listed here were checked against what their scripts read;
 * any other page (one added later) gets every part, so nothing is ever missing.
 */
function tawhed_front_page_groups() {
	$own = tawhed_one() ? 'msh' : 'magazine'; // the section only one kind of site has
	$all = array( 'videos', 'books', 'qa', 'articles', $own, 'audio' );
	$page = function_exists( 'tawhed_known_page' ) ? tawhed_known_page() : '';
	$own  = apply_filters( 'tawhed_page_data', null, $page ); // the parts a child theme's own page reads
	if ( is_array( $own ) ) {
		return $own;
	}
	if ( 'library' === $page ) {
		return tawhed_one() ? array( 'books', 'articles' ) : array( 'books', 'magazine', 'articles' );
	}
	if ( 'sheikh-audio' === $page ) {
		return array( 'audio' );
	}
	// WordPress calls the theme's own pages (/plt/, /shk/ …) «the front page» too: they carry no content of their own.
	if ( is_front_page() && ! $page ) {
		return array( 'home' ); // the newest of each section and the counts only (see tawhed_front_parts)
	}
	if ( 'series-index' === $page ) {
		return array( 'plt' ); // المنصة العلمية: the list of series and their counts only
	}
	if ( 'season' === $page ) {
		return tawhed_season_data_parts(); // a season's file: the sections it has items of
	}
	if ( $page || is_tax( 'tawhed_sheikh' ) ) {
		return $all; // الدعاة, المنصة العلمية and a sheikh's page show every section
	}
	if ( is_singular( 'tawhed_msh' ) ) {
		return array( 'msh', 'articles' ); // «للشيخ» beside «بقلم المشرف» in the suggestions
	}
	if ( is_singular( 'tawhed_video' ) ) {
		return array( 'videos', 'vdesc' );
	}
	$by_type = array(
		'tawhed_video'      => 'videos',
		'tawhed_audio'      => 'audio',
		'tawhed_recitation' => 'audio',
		'tawhed_book'       => 'books',
		'tawhed_consult'    => 'qa',
		'tawhed_magazine'   => 'magazine',
		'tawhed_article'    => 'articles',
		'tawhed_msh'        => 'msh',
	);
	$by_tax  = array(
		'tawhed_video_cat'   => 'videos',
		'tawhed_audio_cat'   => 'audio',
		'tawhed_series'      => 'audio',
		'tawhed_book_cat'    => 'books',
		'tawhed_consult_cat' => 'qa',
		'tawhed_article_cat' => 'articles',
		'tawhed_msh_cat'     => 'msh',
	);
	foreach ( $by_type as $type => $group ) {
		if ( is_post_type_archive( $type ) || is_singular( $type ) ) {
			return array( $group );
		}
	}
	foreach ( $by_tax as $tax => $group ) {
		if ( is_tax( $tax ) ) {
			return array( $group );
		}
	}
	if ( is_search() || is_404() || is_page() ) {
		return array(); // these pages read no list
	}
	return $all;
}

// The page's parts: at the very start of the page's own scripts (wp_footer, before the templates' scripts). Marked data-tp,
// so nav.js loads each of them once per visit when a page that needs it is opened without reload.
add_action(
	'wp_footer',
	function () {
		if ( is_admin() ) {
			return;
		}
		$data  = tawhed_front_data_file();
		$parts = (array) ( $data['parts'] ?? array() );
		$first = true;
		foreach ( tawhed_front_page_groups() as $g ) {
			if ( ! empty( $parts[ $g ] ) ) {
				if ( $first ) {
					// A part that does not load (the server busy for a moment, as while many items are saved one after
					// another) would leave the page's list empty («0 عددًا», owner's report 11 Dec 2026): the page is
					// opened again instead, at most once a minute for the same page.
					echo '<script>window.TawhedDataFail=window.TawhedDataFail||function(){try{var k="tw-data-retry:"+location.pathname,t=+sessionStorage.getItem(k)||0;if(Date.now()-t<60000)return;sessionStorage.setItem(k,String(Date.now()));}catch(e){return;}location.reload();};</script>' . "\n";
					$first = false;
				}
				echo '<script data-tp data-tawhed-data src="' . esc_url( $parts[ $g ] ) . '" onerror="TawhedDataFail()"></script>' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
			}
		}
	},
	1
);

/**
 * Any change to content marks the file out of date; it is rebuilt on a later page view (see above). Marked once when the
 * request makes its first change and once more when it ends, so a rebuild that started in between never hides the rest.
 */
function tawhed_front_invalidate() {
	if ( ! empty( $GLOBALS['tawhed_no_invalidate'] ) ) {
		return; // a visitor's question being saved (ask.php): nothing public changes
	}
	static $queued = false;
	if ( $queued ) {
		return; // a save writes many fields: one mark is enough (and one more at the end)
	}
	$queued = true;
	update_option( TAWHED_DATA_REV, uniqid( '', true ), true );
	delete_transient( 'tawhed_auto_slides' ); // the home page's automatic slides follow the content too
	add_action(
		'shutdown',
		function () {
			update_option( TAWHED_DATA_REV, uniqid( '', true ), true );
			delete_transient( 'tawhed_auto_slides' );
		}
	);
}
// The specialties of المنصة العلمية are in the file too.
add_action( 'add_option_tawhed_topics', 'tawhed_front_invalidate' );
add_action( 'update_option_tawhed_topics', 'tawhed_front_invalidate' );
add_action(
	'save_post',
	function ( $id, $post ) {
		if ( 0 === strpos( $post->post_type, 'tawhed_' ) ) {
			tawhed_front_invalidate();
		}
	},
	10,
	2
);
add_action(
	'deleted_post',
	function ( $id, $post = null ) {
		// Only the site's own items (not revisions, auto-drafts or attachments that WordPress removes by itself).
		if ( ! $post || 0 === strpos( (string) $post->post_type, 'tawhed_' ) ) {
			tawhed_front_invalidate();
		}
	},
	10,
	2
);
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $tawhed_h ) {
	add_action(
		$tawhed_h,
		function ( $term_id, $tt_id, $taxonomy ) {
			if ( 0 === strpos( $taxonomy, 'tawhed_' ) ) {
				tawhed_front_invalidate();
			}
		},
		10,
		3
	);
}
// Meta-only saves through REST (e.g. reordering a series, a new sheikh photo) also count: added, updated or deleted.
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $tawhed_h ) {
	add_action(
		$tawhed_h,
		function ( $mid, $object_id, $key ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'tawhed_' ) ) {
				tawhed_front_invalidate();
			}
		},
		10,
		3
	);
}

/**
 * An item's text as plain words for descriptions and excerpts: no tags, no shortcodes, and no bare addresses
 * (the YouTube or file link that an imported post carries in its text is the item's media, not part of its description).
 */
function tawhed_plain_text( $html, $title = '' ) {
	$t = wp_strip_all_tags( strip_shortcodes( (string) apply_filters( 'tawhed_plain_html', (string) $html ) ) );
	// Plain letters, not HTML codes: «&nbsp;» and «&hellip;» were shown as they are in the excerpts.
	$t = html_entity_decode( $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$t = str_replace( "\xC2\xA0", ' ', $t ); // a non-breaking space is a space
	$t = preg_replace( '#https?://\S+#u', '', $t );
	$t = preg_replace( '/[ \t]+/u', ' ', $t );
	$t = preg_replace( '/\s*\n\s*/u', "\n", $t );
	// A line that only repeats the item's title (as imported posts often carry under the video) is dropped.
	if ( '' !== (string) $title ) {
		$norm  = fn( $x ) => preg_replace( '/[\s\.\x{060C}\x{061B}\x{061F}:!\-–]+/u', '', (string) $x );
		$title = $norm( wp_strip_all_tags( $title ) );
		$t     = implode( "\n", array_filter( explode( "\n", $t ), fn( $line ) => $norm( $line ) !== $title ) );
	}
	return trim( $t );
}
