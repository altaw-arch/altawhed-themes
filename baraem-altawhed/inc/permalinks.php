<?php
/**
 * Permanent links by number, never by name: an item is «/vid/123/», a series «/ser/45/», a reciter «/qari/7/».
 * Names made Arabic, very long addresses («/vid/%d8%a3%d8%b9…/») that changed whenever a title was corrected.
 *
 * - Needs WordPress's readable links (Settings → Permalinks: anything but «Plain»). With «Plain» nothing changes here.
 * - Every old address (by name, «?baraem_video=…», «/vid/<name>/», «/ser/<name>/») still opens: it moves for good (301)
 *   to the new one, so links already shared keep working and search engines move to the new ones.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit;

/** Are readable links on? (With «Plain», WordPress has no address rules at all.) */
function baraem_pretty_links() {
	return '' !== (string) get_option( 'permalink_structure' );
}

/** The taxonomies with a number address: taxonomy => its address word. */
function baraem_id_taxonomies() {
	$out = array(
		'baraem_series' => 'ser',
		'baraem_sheikh' => 'qari',
	);
	foreach ( baraem_sections() as $s ) {
		if ( $s['cat'] ) {
			$out[ $s['cat'][0] ] = $s['cat'][2];
		}
	}
	return $out;
}

// ---------- The addresses ----------

add_filter(
	'post_type_link',
	function ( $link, $post ) {
		if ( ! baraem_pretty_links() || ! in_array( $post->post_type, baraem_types(), true ) || ! in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) ) {
			return $link; // a draft keeps WordPress's preview address
		}
		list( , $s ) = baraem_section_by_type( $post->post_type );
		return $s ? home_url( user_trailingslashit( $s['rewrite'] . '/' . $post->ID ) ) : $link;
	},
	20,
	2
);

add_filter(
	'term_link',
	function ( $url, $term, $taxonomy ) {
		$map = baraem_id_taxonomies();
		if ( ! baraem_pretty_links() || ! isset( $map[ $taxonomy ] ) ) {
			return $url;
		}
		return home_url( user_trailingslashit( $map[ $taxonomy ] . '/' . $term->term_id ) );
	},
	20,
	3
);

// ---------- The rules that open them (before WordPress's rules by name) ----------

add_action(
	'init',
	function () {
		foreach ( baraem_sections() as $s ) {
			$w = preg_quote( $s['rewrite'], '#' );
			add_rewrite_rule( "^{$w}/([0-9]+)/?$", 'index.php?post_type=' . $s['type'] . '&p=$matches[1]', 'top' );
		}
		foreach ( baraem_id_taxonomies() as $tax => $word ) {
			$w = preg_quote( $word, '#' );
			add_rewrite_rule( "^{$w}/([0-9]+)/page/?([0-9]{1,})/?$", 'index.php?baraem_tax=' . $tax . '&baraem_tid=$matches[1]&paged=$matches[2]', 'top' );
			add_rewrite_rule( "^{$w}/([0-9]+)/?$", 'index.php?baraem_tax=' . $tax . '&baraem_tid=$matches[1]', 'top' );
		}
	},
	5 // before the sections' own rules by name (inc/content-model.php, init 10): «/vid/s/12/» is a number, not a name
);

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'baraem_tax';
		$vars[] = 'baraem_tid';
		return $vars;
	}
);

// «/ser/45/» → the series with the number 45 (WordPress finds a term by its name only).
add_filter(
	'request',
	function ( $q ) {
		if ( empty( $q['baraem_tid'] ) || empty( $q['baraem_tax'] ) ) {
			return $q;
		}
		$tax  = (string) $q['baraem_tax'];
		$term = isset( baraem_id_taxonomies()[ $tax ] ) ? get_term( (int) $q['baraem_tid'], $tax ) : null;
		unset( $q['baraem_tax'], $q['baraem_tid'] );
		if ( $term instanceof WP_Term ) {
			$q[ $tax ] = $term->slug;
		} else {
			$q['error'] = '404';
		}
		return $q;
	}
);

// ---------- Old addresses → the new ones, for good ----------

add_action(
	'template_redirect',
	function () {
		if ( ! baraem_pretty_links() || is_preview() || is_feed() || is_embed() || is_robots() || is_404() ) {
			return;
		}
		if ( is_singular( baraem_types() ) ) {
			$to = get_permalink( get_queried_object_id() );
		} elseif ( is_tax( array_keys( baraem_id_taxonomies() ) ) ) {
			$to = get_term_link( get_queried_object() );
			$n  = (int) get_query_var( 'paged' );
			if ( ! is_wp_error( $to ) && $n > 1 ) {
				$to = trailingslashit( $to ) . user_trailingslashit( 'page/' . $n, 'paged' );
			}
		} else {
			return;
		}
		if ( ! $to || is_wp_error( $to ) ) {
			return;
		}
		$want = wp_parse_url( $to, PHP_URL_PATH );
		$uri  = (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$have = (string) wp_parse_url( $uri, PHP_URL_PATH );
		// Only the old ways of naming the item are dropped from the query; anything else (?utm_…) is kept.
		parse_str( (string) wp_parse_url( $uri, PHP_URL_QUERY ), $args );
		$drop = array_merge( array( 'p', 'page_id', 'post_type', 'name', 'taxonomy', 'term', 'paged', 'baraem_tax', 'baraem_tid' ), baraem_types(), array_keys( baraem_id_taxonomies() ) );
		$keep = array_diff_key( $args, array_flip( $drop ) );
		if ( rawurldecode( $have ) === rawurldecode( (string) $want ) && count( $keep ) === count( $args ) ) {
			return; // already the number address
		}
		// Plain values only: «?x[]=1» is an array, and rawurlencode() on it stopped the page with a fatal error.
		$keep = array_filter( $keep, 'is_scalar' );
		wp_safe_redirect( $keep ? add_query_arg( array_map( 'rawurlencode', $keep ), $to ) : $to, 301 );
		exit;
	},
	1 // before the theme's other moves (old site's addresses, sections → home)
);

// WordPress's own guess («the address looks like another item's») must not move a number address elsewhere.
add_filter(
	'redirect_canonical',
	function ( $redirect, $requested ) {
		if ( baraem_pretty_links() && ( is_singular( baraem_types() ) || is_tax( array_keys( baraem_id_taxonomies() ) ) ) ) {
			return false; // the move above decides
		}
		return $redirect;
	},
	10,
	2
);
