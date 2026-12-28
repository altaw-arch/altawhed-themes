<?php
/**
 * The original theme's items («bawaba»), shown by the engine's pages before they are moved («نقل المحتوى القديم»): on the
 * site's public pages only, such an item is given to them as an item of its new section. Nothing is written: its real
 * type, fields and terms stay as they are, its address too, and once it is moved none of this is reached.
 *
 *   gm_types_with()  the original's post types beside a section's own, for the data files' queries
 *   gm_as_new()      the item as a post of its new type (a copy in memory)
 *   the filters      its fields (tawhed_media_url …) and terms (series, categories, the sheikh) read from the old ones
 */

defined( 'ABSPATH' ) || exit;

/** Post types asked for by the engine, with the original's of the same sections. */
function gm_types_with( $types ) {
	$out = array();
	foreach ( (array) $types as $t ) {
		$key = gm_key( $t );
		$out = array_merge( $out, '' !== $key ? gm_types( $key ) : array( $t ) );
	}
	return array_values( array_unique( $out ) );
}

/** The item as one of its new section; anything else as it is. */
function gm_as_new( $post ) {
	if ( ! $post instanceof WP_Post || ! gm_is_old( $post ) ) {
		return $post;
	}
	$new            = clone $post;
	$new->post_type = tawhed_sections()[ gm_key( $post ) ]['type'];
	return $new;
}

/** Is there anything of the original left to show? Then the filters below are put on, for the public pages only. */
add_action(
	'wp',
	function () {
		if ( is_admin() || wp_is_json_request() || ! array_sum( gm_legacy() ) ) {
			return;
		}
		add_filter( 'get_post_metadata', 'gm_old_as_new_meta', 10, 4 );
		add_filter( 'get_the_terms', 'gm_old_as_new_terms', 10, 3 );
		add_filter( 'post_type_link', 'gm_old_real_link', 999, 2 );
	},
	0
);

function gm_old_as_new_meta( $value, $id, $key, $single ) {
	static $busy = false, $fields = array();
	if ( $busy || ! is_string( $key ) || 0 !== strpos( $key, 'tawhed_' ) || ! gm_is_old( (int) $id ) ) {
		return $value;
	}
	if ( ! isset( $fields[ $id ] ) ) {
		$busy          = true;
		$fields[ $id ] = gm_new_fields( $id, gm_key( (int) $id ) ); // the same as the move writes (inc/gm/migrate.php)
		$busy          = false;
	}
	return isset( $fields[ $id ][ $key ] ) ? array( $fields[ $id ][ $key ] ) : $value; // get_metadata() takes the first for $single
}

function gm_old_as_new_terms( $terms, $id, $taxonomy ) {
	if ( 0 !== strpos( (string) $taxonomy, 'tawhed_' ) || ! gm_is_old( (int) $id ) ) {
		return $terms;
	}
	$s = tawhed_sections()[ gm_key( (int) $id ) ];
	if ( 'tawhed_sheikh' === $taxonomy ) {
		$sk = tawhed_site_sheikh_id() ? get_term( tawhed_site_sheikh_id(), 'tawhed_sheikh' ) : null;
		return $sk instanceof WP_Term ? array( $sk ) : $terms;
	}
	$from = 'tawhed_series' === $taxonomy ? 'lecture_series' : ( $s['cat'] && $s['cat'][0] === $taxonomy ? 'topic' : '' );
	$t    = $from && taxonomy_exists( $from ) ? get_the_terms( $id, $from ) : null;
	if ( ! $t && 'topic' === $from && 'post' === get_post_type( (int) $id ) ) {
		// WordPress's own categories of an article, but the one it gives by itself.
		$t = array_values( array_filter( (array) ( get_the_terms( $id, 'category' ) ?: array() ), fn( $c ) => $c instanceof WP_Term && (int) $c->term_id !== (int) get_option( 'default_category' ) ) );
	}
	return $t && ! is_wp_error( $t ) ? $t : $terms;
}

/** Its address is still the original's. */
function gm_old_real_link( $url, $post ) {
	return $post instanceof WP_Post && ! gm_is_old( $post ) && gm_is_old( (int) $post->ID ) ? (string) get_permalink( (int) $post->ID ) : $url;
}

/**
 * Its own page: the new section's page for it. After WordPress and the parent (inc/front/permalinks.php) have settled the address
 * (template_redirect 5), and before it sends a lesson to where it is listened to (routes.php, 10).
 */
function gm_old_page( $posts_too ) {
	global $wp_query, $post;
	$p = is_singular() ? get_queried_object() : null;
	if ( ! $p instanceof WP_Post || ! gm_is_old( $p ) || ( ! $posts_too && 'post' === $p->post_type ) ) {
		return;
	}
	$new                         = gm_as_new( $p );
	$wp_query->queried_object    = $new;
	$wp_query->post              = $new;
	$wp_query->posts             = array( $new );
	$post                        = $new; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- the same item, as its new type
	$GLOBALS['gm_old_as_new_on'] = $new->post_type;
}
add_action( 'template_redirect', fn() => gm_old_page( false ), 7 );
add_action( 'template_redirect', fn() => gm_old_page( true ), 11 ); // WordPress's posts: after the parent looked for an imported copy of it
add_filter(
	'template_include',
	function ( $template ) {
		if ( ! empty( $GLOBALS['gm_old_as_new_on'] ) ) {
			$file = TAWHED_DIR . '/single-' . $GLOBALS['gm_old_as_new_on'] . '.php';
			return is_file( $file ) ? $file : $template;
		}
		return is_tax( 'lecture_series' ) ? TAWHED_DIR . '/taxonomy-tawhed_series.php' : $template;
	},
	5
);

// A topic of the original theme, not moved yet: its page across the sections (templates/topic.php).
add_action(
	'template_redirect',
	function () {
		$to = is_tax( 'topic' ) ? gm_topic_url( get_queried_object()->name ) : '';
		if ( $to ) {
			wp_safe_redirect( $to, 302 );
			exit;
		}
	},
	7
);
