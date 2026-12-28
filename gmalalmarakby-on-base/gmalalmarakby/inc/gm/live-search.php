<?php
/**
 * The live search of the original theme (results with pictures while typing), and the search page.
 * GET tawhed/v1/live-search?q=word&type=audio → { total, total_label, items: [ id, title, url, type, icon, thumb, video,
 * excerpt, meta ] }. Read by assets/site/main.js. Public: only what the site already shows to everyone.
 */

defined( 'ABSPATH' ) || exit;

const GM_SEARCH_MIN   = 2; // letters before it starts
const GM_SEARCH_ITEMS = 6;

/** Section key => its word in the results page's address (?t=, the parent's assets/site/search.js). */
const GM_SEARCH_WORDS = array( 'video' => 'vid', 'audio' => 'aud', 'recitation' => 'qur', 'book' => 'bok', 'article' => 'art', 'msh' => 'msh', 'consult' => 'ask' );
function gm_search_word( $key ) {
	return GM_SEARCH_WORDS[ $key ] ?? '';
}

/** The section asked for: its word («aud»), its key («audio»), its post type, or the original's name for it («audio_lesson»); '' = all. */
function gm_search_key( $v ) {
	$v = sanitize_key( is_scalar( $v ) ? (string) $v : '' );
	$v = array_search( $v, GM_SEARCH_WORDS, true ) ?: $v;
	return isset( tawhed_sections()[ $v ] ) ? $v : gm_key( $v ?: '-' );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/live-search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'    => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'type' => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_key' ),
				),
				'callback'            => 'gm_live_search',
			)
		);
	}
);

function gm_live_search( WP_REST_Request $r ) {
	$q     = mb_substr( trim( (string) $r['q'] ), 0, 100 );
	$key   = gm_search_key( $r['type'] );
	$data  = array( 'total' => 0, 'total_label' => '0', 'items' => array() );
	$query = mb_strlen( $q ) < GM_SEARCH_MIN ? null : new WP_Query(
		array(
			's'                      => $q,
			'post_type'              => $key ? gm_types( $key ) : gm_all_types(),
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => GM_SEARCH_ITEMS,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query ? $query->posts : array() as $p ) {
		$k     = gm_key( $p );
		$m     = in_array( $k, array( 'audio', 'video', 'recitation' ), true ) ? gm_media( $p ) : null;
		$thumb = (string) get_the_post_thumbnail_url( $p, 'thumbnail' ) ?: ( $m ? gm_yt_poster( $m['yt'] ) : '' ) ?: gm_default_thumb( $k );
		$text  = 'consult' === $k ? gm_question( $p->ID ) : ( has_excerpt( $p ) ? $p->post_excerpt : $p->post_content );
		$text  = wp_trim_words( tawhed_plain_text( $text ), 16, '…' );
		$data['items'][] = array(
			'id'      => $p->ID,
			'title'   => html_entity_decode( wp_strip_all_tags( get_the_title( $p ) ), ENT_QUOTES, 'UTF-8' ),
			'url'     => get_permalink( $p ),
			'type'    => $k,
			'icon'    => gm_icon( $k ),
			'thumb'   => $thumb,
			'video'   => ! $thumb && $m && gm_is_video_file( $m['file'] ) ? esc_url_raw( $m['file'] ) : '', // a frame of it, taken by the browser
			'excerpt' => html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ),
			'meta'    => implode( ' · ', array_filter( array( gm_single_label( $k ), get_the_date( '', $p ), $m && $m['duration'] ? 'المدة: ' . $m['duration'] : '' ) ) ),
		);
	}
	if ( $query ) {
		$data['total']       = (int) $query->found_posts;
		$data['total_label'] = number_format_i18n( $data['total'] );
	}
	$res = rest_ensure_response( $data );
	$res->header( 'Cache-Control', 'public, max-age=60' );
	return $res;
}

// The original's address of a section's results (?s=…&post_type=audio_lesson): the same results under the parent's word.
add_action(
	'template_redirect',
	function () {
		if ( ! is_search() || empty( $_GET['post_type'] ) || ! is_string( $_GET['post_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$word = gm_search_word( gm_search_key( wp_unslash( $_GET['post_type'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- cleaned there
		wp_safe_redirect( add_query_arg( array_filter( array( 's' => rawurlencode( get_search_query( false ) ), 't' => $word ) ), home_url( '/' ) ), 302 );
		exit;
	},
	1
);

/* ---------- the lists that read the main query ---------- */

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_feed() ) {
			return;
		}
		if ( $q->is_search() ) { // seen without JavaScript only: assets/site/search.js shows its own list
			$key = gm_search_key( wp_unslash( $_GET['t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- cleaned there
			$q->set( 'post_type', $key ? gm_types( $key ) : array_merge( gm_all_types(), array( 'page' ) ) );
			$q->set( 'posts_per_page', 20 );
			return;
		}
		if ( 'topic' === tawhed_known_page() && gm_topic_current() ) {
			$tax = array( 'relation' => 'OR' );
			foreach ( gm_topic_current()->terms as $t ) {
				$tax[] = array( 'taxonomy' => $t->taxonomy, 'terms' => $t->term_id );
			}
			$q->set( 'post_type', gm_all_types() );
			$q->set( 'tax_query', $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$q->set( 'nopaging', true ); // in tabs, on one page
			$q->set( 'ignore_sticky_posts', true );
			return;
		}
		if ( $q->is_category() || $q->is_tag() ) { // WordPress's own categories (index.php); the sections' lists take the site's data
			$q->set( 'post_type', gm_types( 'article' ) );
			$q->set( 'posts_per_page', 20 );
		}
	},
	11 // after the parent's own (routes.php), whose search asks for its sections' types only
);
