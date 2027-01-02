<?php
/**
 * The items the site's former tool brought from its oldest site (types mrk_lesson, mrk_video, mrk_fatwa, mrk_book; their
 * topics: mrk_cat). Found on 2 Jan 2027: 306 published ones that no section showed, and others not published.
 * «نقل المحتوى القديم» (inc/gm/migrate.php) moves them with the original theme's: here is what it needs to read them.
 *
 * Unlike the original's, their recording is not in a field but written in the text (a player, a link to the file), and the
 * question of a fatwa is the text's first quotation. The text as it was is kept in _gm_content and comes back with «تراجع».
 * The types are registered elsewhere (or no longer): everything here reads the tables, so it works either way.
 */

defined( 'ABSPATH' ) || exit;

/** Former type => its section. */
function gm_mrk_types() {
	return array( 'mrk_lesson' => 'audio', 'mrk_video' => 'video', 'mrk_fatwa' => 'consult', 'mrk_book' => 'book' );
}

/** The same, for SQL: fixed names. */
function gm_mrk_in() {
	return "'" . implode( "','", array_map( 'esc_sql', array_keys( gm_mrk_types() ) ) ) . "'";
}

/** Section => [ state => how many ], of those left. */
function gm_mrk_count() {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_results( "SELECT post_type AS t, post_status AS s, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type IN (" . gm_mrk_in() . ") AND post_status NOT IN ('auto-draft','inherit') GROUP BY post_type, post_status" ) as $r ) { // phpcs:ignore WordPress.DB
		$out[ gm_mrk_types()[ $r->t ] ][ $r->s ] = (int) $r->n;
	}
	return $out;
}

/** How many are left, in all (kept, for the notes on the dashboard; counted again after a move). */
function gm_mrk_left() {
	$n = get_option( 'gm_mrk_left' );
	if ( false === $n ) {
		$n = array_sum( array_map( 'array_sum', gm_mrk_count() ) );
		update_option( 'gm_mrk_left', $n, true );
	}
	return (int) $n;
}
function gm_mrk_forget() {
	delete_option( 'gm_mrk_left' );
}
add_action( 'after_switch_theme', 'gm_mrk_forget' );
add_action( 'import_end', 'gm_mrk_forget' );
add_action( 'save_post', fn( $id, $post ) => isset( gm_mrk_types()[ $post->post_type ] ) && gm_mrk_forget(), 10, 2 );
add_action( 'deleted_post', fn( $id, $post = null ) => $post && isset( gm_mrk_types()[ $post->post_type ] ) && gm_mrk_forget(), 10, 2 );

/* ---------- reading one ---------- */

/** The addresses written in a text, whatever holds them (a player, a shortcode, a link, a bare line). */
function gm_mrk_urls( $html ) {
	preg_match_all( '#https?://[^\s"\'<>\[\]]+#iu', (string) $html, $m );
	return array_values( array_unique( array_map( fn( $u ) => preg_replace( '/[?&]_=\d+$/', '', html_entity_decode( $u, ENT_QUOTES, 'UTF-8' ) ), $m[0] ) ) );
}

/** The YouTube video an address shows, or ''. The old players' form too (/v/ID). */
function gm_mrk_yt( $url ) {
	return preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|v/|shorts/|live/)|youtu\.be/)([\w-]{11})(?![\w-])~i', (string) $url, $m ) ? (string) tawhed_safe_yt( $m[1] ) : '';
}

/** The recording or the file of an item: a YouTube video, else the file a browser plays best; '' when there is none. */
function gm_mrk_media( $post, $key ) {
	$urls = gm_mrk_urls( $post->post_content );
	if ( ! $urls ) { // not in its text: perhaps in a field of its own
		foreach ( (array) get_post_meta( $post->ID ) as $k => $v ) {
			if ( false !== stripos( $k, 'mrk' ) && is_string( $v[0] ?? null ) ) {
				$urls = array_merge( $urls, gm_mrk_urls( $v[0] ) );
			}
		}
	}
	if ( 'book' !== $key ) {
		foreach ( $urls as $u ) {
			if ( '' !== gm_mrk_yt( $u ) ) {
				return 'https://www.youtube.com/watch?v=' . gm_mrk_yt( $u );
			}
		}
	}
	$sound = array( 'mp3', 'm4a', 'ogg', 'wav' );
	$film  = array( 'mp4', 'webm', 'm4v', 'mov', 'ogv' );
	$old   = array( 'wmv', 'avi', 'rmvb', 'flv', 'mpg', 'mpeg', '3gp', 'rm', 'wma', 'ram', 'ra' ); // downloaded, not played
	$order = array(
		'audio'   => array_merge( $sound, $film, $old ),
		'video'   => array_merge( $film, $old, $sound ),
		'consult' => array_merge( $sound, $film, $old ),
		'book'    => array( 'pdf', 'epub', 'docx', 'doc', 'rar', 'zip' ),
	)[ $key ];
	$best  = '';
	$rank  = PHP_INT_MAX;
	foreach ( $urls as $u ) {
		$at = array_search( strtolower( pathinfo( (string) wp_parse_url( $u, PHP_URL_PATH ), PATHINFO_EXTENSION ) ), $order, true );
		if ( false !== $at && $at < $rank ) {
			$best = $u;
			$rank = $at;
		}
	}
	return $best;
}

/** What is written beside the recording: the text without its players, their links and the empty lines they leave. */
function gm_mrk_text( $html, $key ) {
	$t = (string) $html;
	if ( 'consult' === $key ) {
		$t = preg_replace( '#<blockquote[^>]*fatwa-question[^>]*>.*?</blockquote>#isu', '', $t ) ?? $t;
	}
	$t = preg_replace( '#<(iframe|video|audio|object)\b[^>]*>.*?</\1>#isu', '', $t ) ?? $t;
	$t = preg_replace( '#<(?:embed|source|param)\b[^>]*>#iu', '', $t ) ?? $t;
	$t = preg_replace( '#\[(audio|video|embed)\b[^\]]*\](?:.*?\[/\1\])?#isu', '', $t ) ?? $t;
	$t = preg_replace_callback(
		'#<a\b[^>]*href=(["\'])(.*?)\1[^>]*>.*?</a>#isu',
		fn( $m ) => preg_match( '/\.(?:mp3|m4a|ogg|wav|mp4|webm|m4v|mov|ogv|wmv|avi|rmvb|flv|mpe?g|3gp|rm|wma|ram|ra|pdf|epub|docx?|rar|zip)(?:[?\#]|$)/i', html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ) || '' !== gm_mrk_yt( $m[2] ) ? '' : $m[0],
		$t
	) ?? $t;
	$t = preg_replace( '#^[ \t]*https?://\S+[ \t]*$#mu', '', $t ) ?? $t;
	$t = preg_replace( '#(<p[^>]*>)\s*https?://[^\s<]+\s*(</p>)#iu', '$1$2', $t ) ?? $t;
	$t = preg_replace( '#<!--\s*/?wp:[^>]*-->#u', '', $t ) ?? $t;
	$t = preg_replace( '#<(p|div|figure|center)[^>]*>(?:\s|&nbsp;|<br\s*/?>)*</\1>#iu', '', $t ) ?? $t;
	return '' === trim( str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) ) ) && ! preg_match( '/<img\b/i', $t ) ? '' : trim( $t );
}

/** Its new fields: meta key => value, as gm_new_fields() gives them for the original's items. */
function gm_mrk_fields( $post, $key ) {
	$out = array();
	$url = esc_url_raw( gm_mrk_media( $post, $key ), array( 'http', 'https' ) );
	if ( '' !== $url ) {
		$yt                       = gm_mrk_yt( $url );
		$out['tawhed_media_url']  = $url;
		$out['tawhed_media_kind'] = $yt ? 'youtube' : ( 'book' === $key ? 'pdf' : 'file' );
		$out['tawhed_youtube_id'] = $yt;
	}
	if ( 'consult' === $key && preg_match( '#<blockquote[^>]*fatwa-question[^>]*>(.*?)</blockquote>#isu', $post->post_content, $m ) ) {
		$out['tawhed_question'] = sanitize_textarea_field( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) );
	}
	if ( in_array( $key, array( 'audio', 'video' ), true ) ) {
		foreach ( gm_terms_raw( $post->ID, 'mrk_cat' ) as $t ) {
			$n = 'series' === gm_mrk_term_kind( $t ) ? ( gm_mrk_numbers( $t )[ $post->ID ] ?? 0 ) : 0;
			if ( $n ) {
				$out['tawhed_series_order'] = $n;
				break;
			}
		}
	}
	return $out;
}

/* ---------- its former topics ---------- */

/**
 * What a former topic becomes: 'series'; 'cat' (a category of the section); '' (nothing: «الصوتيات», «المرئيات»,
 * «الفتاوي»… are the sections themselves, the topics of the first level).
 */
function gm_mrk_term_kind( $t ) {
	global $wpdb;
	static $top = array();
	if ( ! isset( $top[ $t->term_taxonomy_id ] ) ) {
		$top[ $t->term_taxonomy_id ] = ! (int) $wpdb->get_var( $wpdb->prepare( "SELECT parent FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id = %d", $t->term_taxonomy_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	if ( $top[ $t->term_taxonomy_id ] ) {
		return '';
	}
	// Subjects, not lessons that follow one another.
	return in_array( tawhed_normalize_ar( $t->name ), array_map( 'tawhed_normalize_ar', array( 'خطب الجمعة', 'العقيدة', 'القرآن وفضائله', 'فقة مقارن', 'فقه مقارن' ) ), true ) ? 'cat' : 'series';
}

/**
 * The numbers of a series' items, read in their titles («26- …», «02 …», «المحاضرة السابعة عشر»): item => number. Empty
 * when fewer than four titles in five carry one or when numbers are repeated: its items then go by their dates.
 */
function gm_mrk_numbers( $t ) {
	global $wpdb;
	static $kept = array();
	$tt = (int) $t->term_taxonomy_id;
	if ( isset( $kept[ $tt ] ) ) {
		return $kept[ $tt ];
	}
	$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title FROM {$wpdb->term_relationships} r JOIN {$wpdb->posts} p ON p.ID = r.object_id WHERE r.term_taxonomy_id = %d AND p.post_status NOT IN ('auto-draft','inherit','trash')", $tt ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out  = array();
	foreach ( $rows as $r ) {
		$title = trim( html_entity_decode( $r->post_title, ENT_QUOTES, 'UTF-8' ) );
		$n     = preg_match( '/^(\d{1,3})(?:\s*[-–—.)]|\s)\s*\D/u', $title, $m ) ? (int) $m[1] : (int) ( tawhed_title_series( $title )['order'] ?? 0 );
		if ( ! $n && preg_match( '/^(?:ال)?(?:حلقة|محاضرة|درس|مجلس)\s/u', $title ) ) { // «الحلقة الأولى» alone
			$n = (int) ( tawhed_title_series( $title . ' من السلسلة' )['order'] ?? 0 );
		}
		if ( $n ) {
			$out[ (int) $r->ID ] = $n;
		}
	}
	if ( count( $out ) * 5 < count( $rows ) * 4 || count( array_unique( $out ) ) !== count( $out ) ) {
		$out = array();
	}
	return $kept[ $tt ] = $out;
}

/** [ taxonomy => new term ids ] of an item. */
function gm_mrk_terms( $post, $s ) {
	$out = array();
	foreach ( gm_terms_raw( $post->ID, 'mrk_cat' ) as $t ) {
		$kind = gm_mrk_term_kind( $t );
		$tax  = 'series' === $kind ? ( $s['series'] ? 'tawhed_series' : '' ) : ( 'cat' === $kind ? (string) ( $s['cat'][0] ?? '' ) : '' );
		if ( '' !== $tax ) {
			$out[ $tax ][] = gm_term_move( $t, $tax );
		}
	}
	return $out;
}

/* ---------- already in the sections? ---------- */

/** What the sections hold now: the recordings (by address) and the titles (by section), each => item. */
function gm_mrk_shown() {
	global $wpdb;
	static $kept = null;
	if ( null !== $kept ) {
		return $kept;
	}
	$kept  = array( 'media' => array(), 'title' => array() );
	$types = array();
	foreach ( array_unique( gm_mrk_types() ) as $key ) {
		$types[ tawhed_sections()[ $key ]['type'] ] = $key;
	}
	$in = "'" . implode( "','", array_map( 'esc_sql', array_keys( $types ) ) ) . "'";
	// Those moved from here are not «already there».
	$rows = (array) $wpdb->get_results( "SELECT p.ID, p.post_type, p.post_title, u.meta_value AS url, y.meta_value AS yt FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} u ON u.post_id = p.ID AND u.meta_key = 'tawhed_media_url' LEFT JOIN {$wpdb->postmeta} y ON y.post_id = p.ID AND y.meta_key = 'tawhed_youtube_id' WHERE p.post_type IN ($in) AND p.post_status NOT IN ('trash','auto-draft') AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} g WHERE g.post_id = p.ID AND g.meta_key = '_gm_moved' )" ); // phpcs:ignore WordPress.DB
	foreach ( $rows as $r ) {
		$m = tawhed_mirror_key( (string) $r->url, (string) $r->yt );
		if ( '' !== $m ) {
			$kept['media'][ $m ] = (int) $r->ID;
		}
		$t = tawhed_mirror_norm( html_entity_decode( $r->post_title, ENT_QUOTES, 'UTF-8' ) );
		if ( mb_strlen( $t ) > 7 ) {
			$kept['title'][ $types[ $r->post_type ] ][ $t ] = (int) $r->ID;
		}
	}
	return $kept;
}

/** The item of the sections an old one repeats: [ id, 'media' | 'title' ], or null. */
function gm_mrk_same( $post, $key ) {
	$shown = gm_mrk_shown();
	$url   = gm_mrk_media( $post, $key );
	$m     = '' !== $url ? tawhed_mirror_key( $url, gm_mrk_yt( $url ) ) : '';
	if ( '' !== $m && isset( $shown['media'][ $m ] ) ) {
		return array( $shown['media'][ $m ], 'media' );
	}
	$t = tawhed_mirror_norm( html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) );
	return isset( $shown['title'][ $key ][ $t ] ) ? array( $shown['title'][ $key ][ $t ], 'title' ) : null;
}

/** For the screen, read only: those that repeat an item of the sections, and those with no recording or file, and those
 * whose file browsers do not play. */
function gm_mrk_review() {
	global $wpdb;
	$same = array();
	$none = array();
	$old  = array();
	foreach ( array_chunk( array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN (" . gm_mrk_in() . ") AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID" ) ), 200 ) as $ids ) { // phpcs:ignore WordPress.DB
		_prime_post_caches( $ids, false, true );
		foreach ( $ids as $id ) {
			$p   = get_post( $id );
			$key = gm_mrk_types()[ $p->post_type ];
			$row = array( 'id' => $id, 'title' => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ), 'label' => gm_single_label( $key ), 'public' => 'publish' === $p->post_status );
			$hit = gm_mrk_same( $p, $key );
			if ( $hit ) {
				$same[] = $row + array( 'as' => $hit[0], 'why' => $hit[1], 'url' => 'publish' === get_post_status( $hit[0] ) ? (string) get_permalink( $hit[0] ) : '' );
			}
			if ( gm_mrk_empty( $p, $key ) ) {
				$none[] = $row;
			} elseif ( preg_match( '/\.(ogv|wmv|avi|rmvb|flv|mpe?g|3gp|rm|wma|ram|ra)$/i', (string) wp_parse_url( gm_mrk_media( $p, $key ), PHP_URL_PATH ), $m ) ) {
				$old[] = $row + array( 'ext' => strtolower( $m[1] ) );
			}
		}
	}
	return array( 'same' => $same, 'none' => $none, 'old' => $old );
}

/** Nothing to hear, watch or open in it (a fatwa: nor anything to read). */
function gm_mrk_empty( $post, $key ) {
	return '' === gm_mrk_media( $post, $key ) && ( 'consult' !== $key || '' === gm_mrk_text( $post->post_content, $key ) );
}

/* ---------- its move, and back ---------- */

/** The address it had, as «/lessons/…» (kept for the visitors who come by it). */
function gm_mrk_path( $post ) {
	if ( post_type_exists( $post->post_type ) ) {
		return trim( rawurldecode( (string) wp_parse_url( (string) get_permalink( $post ), PHP_URL_PATH ) ), '/' );
	}
	$base = array( 'mrk_lesson' => 'lessons', 'mrk_video' => 'videos', 'mrk_fatwa' => 'fatawa', 'mrk_book' => 'library' )[ $post->post_type ];
	return trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) . '/' . $base . '/' . rawurldecode( $post->post_name ), '/' );
}

/** Its text and its state, written beside its new type. */
function gm_mrk_write( $id, $row ) {
	global $wpdb;
	$wpdb->update( $wpdb->posts, $row, array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the dates stay
	clean_post_cache( $id );
}

/** Before its type is changed: the text without its player (kept as it was), and a draft when it holds nothing. One that
 * was private or waiting is a draft too: «مراجعة المسودات» shows drafts. */
function gm_mrk_before( $post, $key ) {
	$text = gm_mrk_text( $post->post_content, $key );
	update_post_meta( $post->ID, '_gm_content', wp_slash( array( 'was' => $post->post_content, 'now' => $text, 'status' => $post->post_status ) ) );
	$row = array( 'post_content' => $text );
	if ( in_array( $post->post_status, array( 'private', 'pending' ), true ) || ( 'publish' === $post->post_status && gm_mrk_empty( $post, $key ) ) ) {
		$row['post_status'] = 'draft';
	}
	gm_mrk_write( $post->ID, $row );
}

/** Back: the text it had (what was written in it since is kept before it), and its state if the move had changed it. */
function gm_mrk_back( $post ) {
	$was = get_post_meta( $post->ID, '_gm_content', true );
	if ( ! is_array( $was ) ) {
		return;
	}
	$row = array( 'post_content' => $post->post_content === $was['now'] ? $was['was'] : $post->post_content . "\n\n" . $was['was'] );
	if ( 'draft' === $post->post_status && ( in_array( $was['status'], array( 'private', 'pending' ), true ) || ( 'publish' === $was['status'] && '' === (string) get_post_meta( $post->ID, 'tawhed_media_url', true ) ) ) ) {
		$row['post_status'] = $was['status'];
	}
	gm_mrk_write( $post->ID, $row );
	delete_post_meta( $post->ID, '_gm_content' );
}

/* ---------- its former lists ---------- */

// /lessons/, /fatawa/, /library/ and a former topic's page, once nothing is left in them: to the new ones.
add_action(
	'template_redirect',
	function () {
		if ( ! get_option( 'gm_migrated' ) || is_preview() ) {
			return;
		}
		$to = '';
		if ( is_tax( 'mrk_cat' ) ) {
			$t  = get_queried_object();
			$to = have_posts() ? '' : gm_term_target( $t->term_id );
			if ( ! have_posts() && ! $to && ! $t->parent ) { // «الصوتيات», «المرئيات»…: the sections themselves
				foreach ( array( 'صوت' => 'audio', 'مرئي' => 'video', 'فتاو' => 'consult', 'كتب' => 'book' ) as $word => $key ) {
					$to = $to ?: ( false !== mb_strpos( $t->name, $word ) ? gm_archive_url( $key ) : '' );
				}
			}
		} elseif ( is_post_type_archive( array_keys( gm_mrk_types() ) ) && ! have_posts() ) {
			$to = gm_archive_url( gm_mrk_types()[ get_queried_object()->name ] ?? '' );
		} elseif ( is_404() ) {
			global $wp;
			$path = trim( rawurldecode( (string) $wp->request ), '/' );
			$list = array( 'lessons' => 'audio', 'fatawa' => 'consult' );
			if ( isset( $list[ $path ] ) ) {
				$to = gm_archive_url( $list[ $path ] );
			} elseif ( preg_match( '#^section/(?:[^/]+/)*([^/]+)$#u', $path, $m ) ) {
				$to = gm_term_target_by_slug( 'mrk_cat', sanitize_title( $m[1] ) );
			}
		}
		if ( $to ) {
			wp_safe_redirect( $to, 301 );
			exit;
		}
	},
	1
);
