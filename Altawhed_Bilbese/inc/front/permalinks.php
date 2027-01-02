<?php
/**
 * Permanent links: a section in three letters, then a number (the owner's decision). Never a title in Arabic or
 * English, so a link never changes when a title is edited, and stays short when shared.
 *   /vid/123/  /aud/45/  /qur/5/  /bok/19/  /art/8/  /mag/12/  /ask/27/      an item (post id)
 *   /vid/  /aud/  /qur/  /bok/  /art/  /mag/  /ask/  /lib/                  the section pages (content-model, routes)
 *   /vid/c8/ …                                                             a category of a section (term id)
 *   /shk/  /shk/20/  /shk/20/aud/                                          the sheikhs, a sheikh, his audio
 *   /plt/  /plt/31/                                                        المنصة العلمية, a series
 * Every older address still opens and leads (301) to the new one: with a title (/video/أخلاق-حملة-القرآن/), with a
 * number (/video/49/), and the former section pages (/videos/, /library/books/, /platform/, /duaat/ …).
 * Every link of the theme is made by get_permalink() / get_term_link(), so the filters below change them all.
 * With WordPress's «plain» permalinks nothing of this can work: the links are left to WordPress and the dashboard says so.
 */

defined( 'ABSPATH' ) || exit;

/** Pretty permalinks are on (Settings → Permalinks is not «Plain»). */
function tawhed_pretty_links() {
	return '' !== (string) get_option( 'permalink_structure' );
}

/** The theme's post types => their prefix (vid, aud …). */
function tawhed_permalink_types() {
	$out = array();
	foreach ( tawhed_sections() as $s ) {
		$out[ $s['type'] ] = $s['rewrite'];
	}
	return $out;
}

/** The theme's taxonomies => [prefix, form]: «shk/20» for sheikhs and series, «vid/c8» for a section's categories. */
function tawhed_permalink_taxes() {
	$out = array( 'tawhed_sheikh' => array( 'shk', '' ), 'tawhed_series' => array( 'plt', '' ) );
	foreach ( tawhed_sections() as $s ) {
		if ( $s['cat'] ) {
			$out[ $s['cat'][0] ] = array( $s['archive'], 'c' );
		}
	}
	return $out;
}

// The links themselves.
add_filter(
	'post_type_link',
	function ( $link, $post ) {
		$types = tawhed_permalink_types();
		// Only a post that has its public address (a draft keeps WordPress's preview link).
		if ( tawhed_pretty_links() && isset( $types[ $post->post_type ] ) && '' !== (string) $post->post_name && in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) ) {
			return home_url( user_trailingslashit( $types[ $post->post_type ] . '/' . $post->ID ) );
		}
		return $link;
	},
	10,
	2
);
add_filter(
	'term_link',
	function ( $link, $term, $taxonomy ) {
		$taxes = tawhed_permalink_taxes();
		if ( ! tawhed_pretty_links() || ! isset( $taxes[ $taxonomy ] ) ) {
			return $link;
		}
		list( $prefix, $form ) = $taxes[ $taxonomy ];
		return home_url( user_trailingslashit( $prefix . '/' . $form . $term->term_id ) );
	},
	10,
	3
);

// Reading them: WordPress's own rules take /vid/<anything>/ and /shk/<anything>/, and routes.php adds /vid/c8/;
// a number there is read as the item's (or the term's) number, unless something really has that number as its name.
add_filter(
	'request',
	function ( $vars ) {
		foreach ( tawhed_permalink_types() as $type => $prefix ) {
			$v = isset( $vars[ $type ] ) ? (string) $vars[ $type ] : '';
			if ( '' === $v || ! ctype_digit( $v ) ) {
				continue;
			}
			$p = get_post( (int) $v );
			if ( $p && $p->post_type === $type && ! get_page_by_path( $v, OBJECT, $type ) ) {
				unset( $vars[ $type ], $vars['name'] );
				$vars['p']         = $p->ID;
				$vars['post_type'] = $type;
			}
		}
		foreach ( tawhed_permalink_taxes() as $tax => $prefix ) {
			$v = isset( $vars[ $tax ] ) ? (string) $vars[ $tax ] : '';
			if ( '' === $v || ! ctype_digit( $v ) || get_term_by( 'slug', $v, $tax ) ) {
				continue;
			}
			$t = get_term( (int) $v, $tax );
			if ( $t && ! is_wp_error( $t ) ) {
				$vars[ $tax ] = $t->slug;
			}
		}
		return $vars;
	}
);

/**
 * Where a former address leads now, or ''. Covers the addresses of 0.6.0 and before (titles) and of the first 0.6.1
 * (numbers under the long prefixes): items, sheikhs (and their audio), series, categories and section pages.
 */
function tawhed_old_link_target( $path ) {
	$path  = trim( rawurldecode( (string) $path ), '/' );
	$paged = '';
	if ( preg_match( '#^(.*?)/page/(\d+)$#', $path, $m ) ) {
		$path  = $m[1];
		$paged = 'page/' . $m[2] . '/';
	}
	$post_of = function ( $x, $type ) {
		$p = ctype_digit( $x ) ? get_post( (int) $x ) : get_page_by_path( sanitize_title( $x ), OBJECT, $type );
		return ( $p && $p->post_type === $type ) ? get_permalink( $p ) : '';
	};
	$term_of = function ( $x, $tax ) {
		$t = ctype_digit( $x ) ? get_term( (int) $x, $tax ) : get_term_by( 'slug', sanitize_title( $x ), $tax );
		$l = ( $t && ! is_wp_error( $t ) ) ? get_term_link( $t ) : '';
		return is_wp_error( $l ) ? '' : $l;
	};
	// Items.
	$items = array( 'video' => 'tawhed_video', 'audio-item' => 'tawhed_audio', 'recitation' => 'tawhed_recitation', 'book' => 'tawhed_book', 'consultation' => 'tawhed_consult', 'magazine-issue' => 'tawhed_magazine', 'article' => 'tawhed_article' );
	if ( tawhed_one() ) {
		unset( $items['magazine-issue'] );
	}
	if ( preg_match( '#^(' . implode( '|', array_keys( $items ) ) . ')/([^/]+)$#u', $path, $m ) ) {
		return $post_of( $m[2], $items[ $m[1] ] );
	}
	// Sheikhs, their audio, series.
	if ( preg_match( '#^sheikh/([^/]+)(/audio)?$#u', $path, $m ) ) {
		$l = $term_of( $m[1], 'tawhed_sheikh' );
		return $l ? ( empty( $m[2] ) ? $l : trailingslashit( $l ) . 'aud/' ) : '';
	}
	if ( preg_match( '#^(?:series|ser)/([^/]+)$#u', $path, $m ) ) {
		return $term_of( $m[1], 'tawhed_series' );
	}
	// Categories of a section.
	$cats = array( 'videos' => 'tawhed_video_cat', 'audio' => 'tawhed_audio_cat', 'library/books' => 'tawhed_book_cat', 'consultations' => 'tawhed_consult_cat', 'library/articles' => 'tawhed_article_cat' );
	foreach ( $cats as $old => $tax ) {
		if ( preg_match( '#^' . preg_quote( $old, '#' ) . '/category/([^/]+)$#u', $path, $m ) ) {
			$l = $term_of( $m[1], $tax );
			return $l ? trailingslashit( $l ) . $paged : '';
		}
	}
	// Section pages (longest first).
	$pages = array(
		'library/books'    => 'books',
		'library/magazine' => 'magazine',
		'library/articles' => 'articles',
		'library'          => 'library',
		'videos'           => 'videos',
		'audio'            => 'audio',
		'recitations'      => 'recitations',
		'consultations'    => 'consultations',
		'platform'         => 'series',
		'series'           => 'series',
		'ser'              => 'series',
		'duaat'            => 'duaat',
	);
	if ( isset( $pages[ $path ] ) ) {
		return trailingslashit( tawhed_url( $pages[ $path ] ) ) . $paged;
	}
	return '';
}

// Former addresses: read before WordPress decides the page is missing.
add_action(
	'parse_request',
	function ( $wp ) {
		if ( is_admin() || ! tawhed_pretty_links() ) {
			return;
		}
		$to = (string) apply_filters( 'tawhed_old_link', tawhed_old_link_target( $wp->request ), (string) $wp->request );
		if ( $to ) {
			$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( $to . ( '' !== $query ? '?' . $query : '' ), 301 );
			exit;
		}
	}
);

// Under the new prefixes, a title or WordPress's own form (/vid/أخلاق…/, /vid/category/x/) leads to the link by number.
add_action(
	'template_redirect',
	function () {
		if ( is_preview() || is_feed() || ! tawhed_pretty_links() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$want = '';
		if ( is_singular( array_keys( tawhed_permalink_types() ) ) ) {
			$want = get_permalink( get_queried_object_id() );
		} elseif ( is_tax( array_keys( tawhed_permalink_taxes() ) ) ) {
			$want = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $want ) && function_exists( 'tawhed_known_page' ) && 'sheikh-audio' === tawhed_known_page() ) {
				$want = trailingslashit( $want ) . 'aud/';
			}
		}
		if ( ! $want || is_wp_error( $want ) ) {
			return;
		}
		$have = trim( (string) wp_parse_url( $want, PHP_URL_PATH ), '/' );
		if ( '' !== $path && rawurldecode( $path ) !== rawurldecode( $have ) && false === strpos( $path, '/page/' ) ) {
			$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( $want . ( '' !== $query ? '?' . $query : '' ), 301 );
			exit;
		}
	},
	5
);

// «Plain» permalinks: say so on the dashboard, with the one setting to change.
add_action(
	'admin_notices',
	function () {
		if ( tawhed_pretty_links() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><b>روابط الموقع:</b> إعداد «الروابط الدائمة» على «عادي»، فتظهر الروابط بالشكل <code>?tawhed_sheikh=…</code>. اختر أي خيار غيره (مثل «اسم المقالة») من <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">الإعدادات ← الروابط الدائمة</a>، فتصير روابط الموقع قصيرة بالأرقام: <code>/vid/123</code>.</p></div>';
	}
);
