<?php
/**
 * «عن الشيخ»: the sheikh's biography page. Its own editor in «إعدادات الموقع» (assets/admin/manage-about.js), its
 * content in the option tawhed_about, shown in the footer's window (templates/embed-about.php) with the design of
 * assets/site/about.css. The editor's preview builds the same HTML in JS: change both together.
 *
 * tawhed_about = {
 *   v: 2,
 *   photo, name, line                   the opening: the sheikh's photo, his name with his title, one line about him
 *                                       photo: '' = the sheikh's photo of «هوية الموقع» (followed: a new one shows at once),
 *                                       'none' = no photo, else a picture chosen for this page only
 *   blocks: [                           in display order; each optional, an empty one is not shown
 *     { type: 'bio',      title, html }                     the biography: paragraphs, bold, lists (wp_kses)
 *     { type: 'teachers'|'books'|'posts'|'list', title, items: [ { text, book } ] }
 *                                                           short items; book = a published tawhed_book id (a link) or 0
 *     { type: 'contact',  title, site, items: [ { net, url, label } ] }
 *                                                           site = also show the site's own social links (live)
 *   ]
 * }
 * Until it is saved once, it is built from real data only: the site's sheikh (name, title, photo), the biography text
 * the importer kept from the old site (option tawhed_about_import = { html, url }), the site's saved social links.
 * Nothing here is invented. A value saved by the association's theme (no "blocks") counts as not saved.
 */

defined( 'ABSPATH' ) || exit;

/** The kinds of blocks: type => [name in the editor, sign, default title, the sign of each item]. */
function tawhed_about_types() {
	return array(
		'bio'      => array( 'السيرة', 'ti-feather', 'السيرة', '' ),
		'teachers' => array( 'شيوخه', 'ti-school', 'شيوخه', 'ti-user' ),
		'books'    => array( 'مؤلفاته', 'ti-books', 'مؤلفاته', 'ti-book-2' ),
		'posts'    => array( 'الإجازات والمناصب', 'ti-certificate', 'الإجازات والمناصب', 'ti-award' ),
		'list'     => array( 'قائمة أخرى', 'ti-list', '', 'ti-point-filled' ),
		'contact'  => array( 'التواصل', 'ti-link', 'التواصل', '' ),
	);
}

/** The kinds of contact links: net => [name, sign]. The site's social networks, and «صفحة» for any other link. */
function tawhed_about_nets() {
	$nets = function_exists( 'tawhed_social_networks' ) ? tawhed_social_networks() : array();
	$nets['link'] = array( 'صفحة', 'ti-world' );
	return $nets;
}

/** The site's own social links, as saved in «إعدادات الموقع» (never the defaults filled before that): [{net, url}]. */
function tawhed_about_site_links() {
	$raw = get_option( 'tawhed_site', array() );
	if ( ! is_array( $raw ) || ! isset( $raw['social'] ) || ! function_exists( 'tawhed_get_site_settings' ) ) {
		return array();
	}
	$out = array();
	foreach ( tawhed_get_site_settings()['social'] as $net => $url ) {
		if ( $url ) {
			$out[] = array( 'net' => $net, 'url' => $url );
		}
	}
	return $out;
}

/** The site's sheikh as «هوية الموقع» has him: { name: «د/ …», photo }. */
function tawhed_about_sheikh() {
	$sk = function_exists( 'tawhed_site_sheikh_id' ) ? tawhed_site_sheikh_id() : 0;
	if ( ! $sk ) {
		return array( 'name' => '', 'photo' => '' );
	}
	$p = tawhed_sheikh_parts( $sk );
	return array( 'name' => tawhed_sheikh_display( $sk ), 'photo' => (string) $p['photo'] );
}

/**
 * The biography's HTML, safe and simple: paragraphs, sub-headings, bold, italic, lists, quotes and links.
 * Also turns the old site's markup into that (divs into paragraphs, big headings into sub-headings, plain text into
 * paragraphs). The editor's cleaner (manage-about.js: clean) keeps the same tags.
 */
function tawhed_about_clean_html( $h ) {
	$h = (string) $h;
	$h = preg_replace( '#<(script|style|iframe|noscript|template)\b[^>]*>.*?</\1>#is', '', $h );
	$h = preg_replace( '#<(/?)h[12]\b[^>]*>#i', '<$1h3>', $h );
	$h = preg_replace( '#<(/?)h[56]\b[^>]*>#i', '<$1h4>', $h );
	$h = preg_replace( '#</?(?:div|section|article)\b[^>]*>#i', "\n\n", $h );
	$h = preg_replace( '#<(/?)b\b[^>]*>#i', '<$1strong>', $h );
	$h = preg_replace( '#<(/?)i\b[^>]*>#i', '<$1em>', $h );
	$h = wp_kses(
		$h,
		array(
			'p'          => array(),
			'br'         => array(),
			'strong'     => array(),
			'em'         => array(),
			'h3'         => array(),
			'h4'         => array(),
			'ul'         => array(),
			'ol'         => array(),
			'li'         => array(),
			'blockquote' => array(),
			'a'          => array( 'href' => true ),
		),
		array( 'http', 'https', 'mailto' )
	);
	if ( '' === trim( wp_strip_all_tags( $h ) ) ) {
		return '';
	}
	// Loose text (between the old divs, or plain text) into paragraphs; headings and lists stay outside them.
	$h = wpautop( $h, ! preg_match( '#<[a-z]#i', $h ) ); // plain text: its single line breaks are kept too
	$h = preg_replace( '#\s*(</?(?:p|h3|h4|ul|ol|li|blockquote)>)\s*#i', '$1', $h );
	for ( $i = 0; $i < 3; $i++ ) {
		$h = preg_replace( '#<(p|h3|h4|li|blockquote|strong|em)>(\s|&nbsp;|\x{00A0}|<br\s*/?>)*</\1>#iu', '', $h );
	}
	return trim( mb_substr( $h, 0, 60000 ) );
}

/** The old site's «سيرة الشيخ» kept by the importer: { html (cleaned), url }, or null. */
function tawhed_about_import() {
	$imp = get_option( 'tawhed_about_import' );
	if ( ! is_array( $imp ) || '' === trim( wp_strip_all_tags( (string) ( $imp['html'] ?? '' ) ) ) ) {
		return null;
	}
	return array(
		'html' => tawhed_about_clean_html( $imp['html'] ),
		'url'  => esc_url_raw( (string) ( $imp['url'] ?? '' ) ),
	);
}

/** Before the first save: the sheikh, the imported biography, empty lists, the site's links. Nothing invented. */
function tawhed_about_defaults() {
	$sk  = tawhed_about_sheikh();
	$imp = tawhed_about_import();
	$t   = tawhed_about_types();
	return array(
		'v'      => 2,
		'photo'  => '', // the sheikh's own photo, followed (tawhed_about_photo)
		'name'   => $sk['name'],
		'line'   => '',
		'blocks' => array(
			array( 'type' => 'bio', 'title' => $t['bio'][2], 'html' => $imp ? $imp['html'] : '' ),
			array( 'type' => 'teachers', 'title' => $t['teachers'][2], 'items' => array() ),
			array( 'type' => 'books', 'title' => $t['books'][2], 'items' => array() ),
			array( 'type' => 'posts', 'title' => $t['posts'][2], 'items' => array() ),
			array( 'type' => 'contact', 'title' => $t['contact'][2], 'site' => true, 'items' => array() ),
		),
	);
}

/** True once the editor has saved the sheikh's page (not the association's old value). */
function tawhed_about_saved() {
	$d = get_option( 'tawhed_about' );
	return is_array( $d ) && isset( $d['blocks'] ) && is_array( $d['blocks'] );
}

/** The content to show: what the editor saved, else the defaults. */
function tawhed_about_get() {
	if ( ! tawhed_about_saved() ) {
		return tawhed_about_defaults();
	}
	$d = get_option( 'tawhed_about' );
	return array_merge( array( 'v' => 2, 'photo' => '', 'name' => '', 'line' => '', 'blocks' => array() ), $d );
}

/** A contact link as typed: a WhatsApp number becomes wa.me, a Telegram @name becomes t.me (the editor does the same). */
function tawhed_about_net_url( $net, $url ) {
	$url = trim( (string) $url );
	if ( 'whatsapp' === $net && preg_match( '/^\+?[0-9][0-9\s-]{5,}$/', $url ) ) {
		return 'https://wa.me/' . preg_replace( '/\D/', '', $url );
	}
	if ( 'telegram' === $net && preg_match( '/^@([A-Za-z0-9_]{3,})$/', $url, $m ) ) {
		return 'https://t.me/' . $m[1];
	}
	return $url;
}

/** A published book of the site: its title and address, or null. */
function tawhed_about_book( $id ) {
	$id = absint( $id );
	if ( ! $id || 'tawhed_book' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	return array( 'title' => get_the_title( $id ), 'url' => get_permalink( $id ) );
}

/** Only what the editor knows, each field cleaned; at most 20 blocks, 80 items in a list, 20 links. */
function tawhed_about_sanitize( $v ) {
	$v     = is_array( $v ) ? $v : array();
	$text  = fn( $x, $n = 300 ) => mb_substr( sanitize_text_field( (string) $x ), 0, $n );
	$types = tawhed_about_types();
	$nets  = tawhed_about_nets();
	$out   = array();
	$once  = array();
	foreach ( array_slice( (array) ( $v['blocks'] ?? array() ), 0, 20 ) as $b ) {
		$b    = (array) $b;
		$type = (string) ( $b['type'] ?? '' );
		if ( ! isset( $types[ $type ] ) || ( in_array( $type, array( 'bio', 'contact' ), true ) && isset( $once[ $type ] ) ) ) {
			continue;
		}
		$once[ $type ] = true;
		$title         = $text( $b['title'] ?? '', 80 );
		$blk           = array( 'type' => $type, 'title' => '' !== $title ? $title : $types[ $type ][2] );
		if ( 'bio' === $type ) {
			$blk['html'] = tawhed_about_clean_html( $b['html'] ?? '' );
		} elseif ( 'contact' === $type ) {
			$blk['site']  = ! empty( $b['site'] );
			$blk['items'] = array();
			foreach ( array_slice( (array) ( $b['items'] ?? array() ), 0, 20 ) as $it ) {
				$it  = (array) $it;
				$net = isset( $nets[ $it['net'] ?? '' ] ) ? $it['net'] : 'link';
				$url = esc_url_raw( tawhed_about_net_url( $net, $it['url'] ?? '' ), array( 'http', 'https', 'mailto' ) );
				if ( $url ) {
					$blk['items'][] = array( 'net' => $net, 'url' => $url, 'label' => $text( $it['label'] ?? '', 60 ) );
				}
			}
		} else {
			$blk['items'] = array();
			foreach ( array_slice( (array) ( $b['items'] ?? array() ), 0, 80 ) as $it ) {
				$it   = (array) $it;
				$book = 'books' === $type ? tawhed_about_book( $it['book'] ?? 0 ) : null;
				$t    = $text( $it['text'] ?? '', 300 );
				if ( '' === $t && $book ) {
					$t = $text( $book['title'], 300 );
				}
				if ( '' !== $t ) {
					$blk['items'][] = array( 'text' => $t, 'book' => $book ? absint( $it['book'] ) : 0 );
				}
			}
		}
		$out[] = $blk;
	}
	return array(
		'v'      => 2,
		'photo'  => 'none' === ( $v['photo'] ?? '' ) ? 'none' : esc_url_raw( (string) ( $v['photo'] ?? '' ), array( 'http', 'https' ) ),
		'name'   => $text( $v['name'] ?? '', 120 ),
		'line'   => $text( $v['line'] ?? '', 240 ),
		'blocks' => $out,
	);
}

/**
 * The photo the page shows (owner's report, 10 Dec 2026: a new photo of the sheikh uploaded in the dashboard did not reach
 * «عن الشيخ», which kept the copy it had when first saved). '' follows the sheikh's photo of «هوية الموقع»; 'none' is no
 * photo; anything else is a picture chosen for this page.
 */
function tawhed_about_photo( $p ) {
	$p = (string) $p;
	if ( 'none' === $p ) {
		return '';
	}
	return '' === $p ? tawhed_about_sheikh()['photo'] : $p;
}

/** The page's HTML (the editor's preview builds the same in assets/admin/manage-about.js: html). */
function tawhed_about_html( $d ) {
	$d['photo'] = tawhed_about_photo( $d['photo'] ?? '' );
	$e     = fn( $s ) => esc_html( (string) $s );
	$types = tawhed_about_types();
	$nets  = tawhed_about_nets();
	$head  = fn( $b ) => '' !== (string) $b['title'] ? '<h2 class="tw-sk-h"><i class="ti ' . esc_attr( $types[ $b['type'] ][1] ) . '"></i>' . $e( $b['title'] ) . '</h2>' : '';
	$out   = '<div class="tw-sk">';
	if ( $d['photo'] || $d['name'] || $d['line'] ) {
		$out .= '<header class="tw-sk-hero tw-ab-reveal">';
		$out .= $d['photo'] ? '<figure class="tw-sk-photo"><img src="' . esc_url( $d['photo'] ) . '" alt="' . esc_attr( $d['name'] ) . '"></figure>' : '';
		$out .= ( $d['name'] ? '<h1>' . $e( $d['name'] ) . '</h1>' : '' ) . ( $d['line'] ? '<p>' . $e( $d['line'] ) . '</p>' : '' );
		$out .= '</header>';
	}
	foreach ( (array) $d['blocks'] as $b ) {
		$type = $b['type'] ?? '';
		if ( ! isset( $types[ $type ] ) ) {
			continue;
		}
		if ( 'bio' === $type ) {
			$html = (string) ( $b['html'] ?? '' );
			if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
				$out .= '<section class="tw-sk-sec tw-sk-bio tw-ab-reveal">' . $head( $b ) . '<div class="tw-sk-text">' . str_replace( '<a ', '<a target="_blank" rel="noopener" ', $html ) . '</div></section>';
			}
		} elseif ( 'contact' === $type ) {
			$links = array_merge( ! empty( $b['site'] ) ? tawhed_about_site_links() : array(), (array) ( $b['items'] ?? array() ) );
			$seen  = array();
			$li    = '';
			foreach ( $links as $l ) {
				$net = isset( $nets[ $l['net'] ] ) ? $l['net'] : 'link';
				if ( isset( $seen[ $l['url'] ] ) ) {
					continue;
				}
				$seen[ $l['url'] ] = true;
				$li               .= '<a class="tw-sk-link" data-net="' . esc_attr( $net ) . '" href="' . esc_url( $l['url'] ) . '" target="_blank" rel="noopener"><i class="ti ' . esc_attr( $nets[ $net ][1] ) . '"></i><span>' . $e( '' !== (string) ( $l['label'] ?? '' ) ? $l['label'] : $nets[ $net ][0] ) . '</span></a>';
			}
			if ( $li ) {
				$out .= '<section class="tw-sk-sec tw-ab-reveal">' . $head( $b ) . '<div class="tw-sk-links">' . $li . '</div></section>';
			}
		} elseif ( ! empty( $b['items'] ) ) {
			$li = '';
			foreach ( $b['items'] as $it ) {
				$book = 'books' === $type && ! empty( $it['book'] ) ? tawhed_about_book( $it['book'] ) : null;
				$in   = '<i class="ti ' . esc_attr( $types[ $type ][3] ) . '"></i><span>' . $e( $it['text'] ) . '</span>';
				$li  .= $book ? '<li class="has-link"><a href="' . esc_url( $book['url'] ) . '" target="_top">' . $in . '<i class="ti ti-chevron-left tw-sk-go"></i></a></li>' : '<li>' . $in . '</li>';
			}
			$out .= '<section class="tw-sk-sec tw-ab-reveal">' . $head( $b ) . '<ul class="tw-sk-list" data-type="' . esc_attr( $type ) . '">' . $li . '</ul></section>';
		}
	}
	return $out . '</div>';
}

/* ---------- The editor's screen («واجهة الموقع ← عن الشيخ») ---------- */

function tawhed_manage_data_about() {
	$books = array();
	$ids   = get_posts(
		array(
			'post_type'        => 'tawhed_book',
			'post_status'      => 'publish',
			'numberposts'      => 1000,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'fields'           => 'ids',
			'suppress_filters' => true,
			'no_found_rows'    => true,
		)
	);
	foreach ( $ids as $id ) {
		$books[] = array( 'id' => (int) $id, 't' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), 'u' => get_permalink( $id ) );
	}
	return array(
		'about'     => tawhed_about_get(),
		'saved'     => tawhed_about_saved(),
		'sheikh'    => tawhed_about_sheikh(),
		'types'     => tawhed_about_types(),
		'nets'      => tawhed_about_nets(),
		'siteLinks' => tawhed_about_site_links(),
		'socialUrl' => function_exists( 'tawhed_manage_url' ) ? tawhed_manage_url( 'contact' ) : '',
		'books'     => $books,
		'import'    => tawhed_about_import(),
		'view'      => tawhed_url( 'about' ),
		// The site's colours for the preview only (inc/palette.php), on its box instead of the whole dashboard.
		'palette'   => function_exists( 'tawhed_palette_css' ) ? str_replace( ':root{', '.tab-prev{', tawhed_palette_css() ) : '',
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/about',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $req ) {
					$d = tawhed_about_sanitize( $req->get_json_params() );
					update_option( 'tawhed_about', $d, false );
					return rest_ensure_response( tawhed_about_get() );
				},
			)
		);
	}
);

/*
 * A page saved with a copy of the sheikh's photo (before it followed it): when that photo is changed (in «هوية الموقع» or
 * on the sheikh's page), the page follows the new one instead of keeping the old.
 */
add_action(
	'update_term_meta',
	function ( $meta_id, $term_id, $key ) {
		if ( 'tawhed_photo' !== $key || ! function_exists( 'tawhed_site_sheikh_id' ) || (int) $term_id !== (int) tawhed_site_sheikh_id() || ! tawhed_about_saved() ) {
			return;
		}
		$d = get_option( 'tawhed_about' );
		if ( (string) ( $d['photo'] ?? '' ) === (string) get_term_meta( $term_id, 'tawhed_photo', true ) ) {
			$d['photo'] = '';
			update_option( 'tawhed_about', $d );
		}
	},
	10,
	3
);
