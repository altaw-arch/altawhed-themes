<?php
/**
 * What the parent (sheikh_altawhed) is told of this site, all through its filters: nothing of its code is repeated here.
 * The saved options keep their names and shapes, so a site that had this theme before 2.0.0 loses nothing.
 */

defined( 'ABSPATH' ) || exit;

const GM_ACCENT = '#1B4D3E';
const GM_PAPER  = '#F5EEDC'; // the page's background (style.css --bg)

/* ---------- the sections' words and fields ---------- */

add_filter(
	'tawhed_sections',
	function ( $s ) {
		if ( isset( $s['audio'] ) ) {
			$s['audio']['single']                  = 'درس صوتي';
			$s['audio']['add']                     = 'إضافة درس صوتي';
			$s['audio']['fields']['tawhed_no_dl']  = array( 'إخفاء زر «تحميل الدرس»', 'check', false, array( 'hint' => 'للاستماع في الموقع فقط.' ) );
		}
		if ( isset( $s['book'] ) ) {
			$s['book']['series']                   = true; // the parts of one book make a series
			$s['book']['fields']['tawhed_author']  = array( 'المؤلف (إن كان غير الشيخ)', 'text', false );
		}
		if ( isset( $s['consult'] ) ) {
			$s['consult']['fields']['tawhed_questioner'] = array( 'السائل كما يظهر للزوار (اختياري)', 'text', false );
		}
		return $s;
	}
);
add_action(
	'init',
	function () {
		$can = fn() => current_user_can( 'edit_posts' );
		// Shown with the question; a visitor's own name is kept apart by the parent (_tawhed_asker), never shown.
		register_post_meta( 'tawhed_consult', 'tawhed_questioner', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => $can ) );
		register_post_meta( 'tawhed_audio', 'tawhed_no_dl', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'rest_sanitize_boolean', 'auth_callback' => $can ) );
		foreach ( tawhed_sections() as $s ) {
			if ( post_type_exists( $s['type'] ) ) {
				add_post_type_support( $s['type'], 'author' );
			}
		}
	},
	11 // after the parent's content model
);
add_action(
	'tawhed_after_question',
	function ( $id ) {
		$who = gm_questioner( $id );
		if ( '' !== $who ) {
			echo '<p class="by"><i class="ti ti-user"></i> السائل: ' . esc_html( $who ) . '</p>';
		}
	}
);

/* ---------- «أرقام العرض» ---------- */

add_filter(
	'tawhed_number_fields',
	function ( $f ) {
		$g   = 'الاقتراحات وشريط التثبيت';
		$out = array();
		foreach ( $f as $k => $v ) {
			if ( in_array( $k, array( 'foot_on', 'foot_min' ), true ) ) {
				continue; // the counters above the parent's footer: this site has its own strip («شكل الواجهة»)
			}
			if ( 'bar_delay' === $k ) {
				$out['sug_on'] = array( 'اقتراح مادة للزائر حين يفتح صفحة داخلية (لا يظهر في الرئيسية)', 1, 0, 1, $g );
				$out['bar_on'] = array( 'إظهار شريط «ثبّت الموقع تطبيقًا» للزائر من الهاتف', 0, 0, 1, $g );
				$v[0]          = 'ظهور الاقتراح أو الشريط بعد (ثوانٍ)';
			}
			if ( in_array( $k, array( 'bar_delay', 'bar_rest' ), true ) ) {
				$v[4] = $g;
			}
			$out[ $k ] = $v;
		}
		return $out;
	}
);

/* ---------- the colour: one, from which the rest is worked out ---------- */

/** An option as it is saved, without what this file adds to it. */
function gm_raw_option( $name, $default = array() ) {
	$GLOBALS['gm_raw'][ $name ] = true;
	$v                          = get_option( $name, $default );
	unset( $GLOBALS['gm_raw'][ $name ] );
	return $v;
}
function gm_is_raw( $name ) {
	return ! empty( $GLOBALS['gm_raw'][ $name ] );
}

/** The site's colour, #RRGGBB: the one saved, else the original's Customizer, else its green. */
function gm_accent() {
	$saved = (array) gm_raw_option( 'tawhed_palette' );
	return tawhed_valid_hex( $saved['main'] ?? '' ) ?: ( tawhed_valid_hex( sanitize_hex_color( (string) gm_old_mod( 'accent' ) ) ) ?: GM_ACCENT );
}

function gm_palette_option( $v ) {
	if ( gm_is_raw( 'tawhed_palette' ) || ! function_exists( 'tawhed_valid_hex' ) ) {
		return $v;
	}
	$a = gm_accent();
	return array( 'key' => 'custom', 'main' => $a, 'second' => $a, 'gold' => '#C9A24A', 'bg' => 'cream' );
}
add_filter( 'option_tawhed_palette', 'gm_palette_option' );
add_filter( 'default_option_tawhed_palette', 'gm_palette_option' );

/**
 * The inner pages' colours: the parent's variables from this site's look (style.css), so that they and the home page read
 * as one site: its colour, a darker step of it where the parent has its second one, its gold, paper, lines and ink.
 */
function gm_pages_palette_css() {
	$m   = tawhed_readable( gm_accent(), GM_PAPER );
	$v   = array( 'line' => '#DDD0B0', 'sand' => '#EFE4CA', 'ink' => '#2B2218', 'ink-2' => '#6B5F4E' )
		+ tawhed_palette_vars( array( 'key' => 'custom', 'main' => $m, 'second' => tawhed_mix( $m, '#000000', 0.22 ), 'gold' => '#C9A24A', 'bg' => 'cream', 'bgColor' => GM_PAPER ) );
	$out = '';
	foreach ( $v as $k => $c ) {
		$out .= "--{$k}:{$c};";
	}
	return 'html:root{' . $out . '}'; // stronger than :root: some of the parent's pages set --ink with themselves
}
add_filter( 'tawhed_app_color', 'gm_accent', 10, 0 );
add_filter( 'tawhed_app_background', fn() => GM_PAPER );
add_filter( 'tawhed_app_font', fn() => 'Tajawal' );
add_filter( 'tawhed_season_color', 'gm_accent', 10, 0 );

/* ---------- identity and settings: the original's Customizer until they are saved here ---------- */

function gm_identity_option( $v ) {
	if ( gm_is_raw( 'tawhed_identity' ) ) {
		return $v;
	}
	$v        = is_array( $v ) ? $v : array();
	$v['sub'] = (string) get_option( 'blogdescription' ); // the line under the name: WordPress's own tagline
	if ( ! isset( $v['logo'] ) ) {
		$v['logo_id'] = (int) get_theme_mod( 'custom_logo' );
		$v['logo']    = (string) wp_get_attachment_image_url( $v['logo_id'], 'full' );
	}
	if ( ! isset( $v['copy'] ) ) {
		$v['copy'] = (string) ( gm_old_mod( 'footer_text' ) ?? '' );
	}
	return $v;
}
add_filter( 'option_tawhed_identity', 'gm_identity_option' );
add_filter( 'default_option_tawhed_identity', 'gm_identity_option' );
add_filter( 'tawhed_theme_mark', '__return_false' ); // the parent's own mark is another site's
add_filter( 'tawhed_shell_mark', '__return_empty_string' );
function gm_copy_default() {
	return '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) . ' — جميع الحقوق محفوظة';
}
add_filter( 'tawhed_copy_default', 'gm_copy_default', 10, 0 );
add_filter( 'tawhed_desc_default', fn( $d ) => (string) get_option( 'blogdescription' ) ?: $d );

function gm_site_option( $v ) {
	$v = is_array( $v ) ? $v : array();
	if ( ! isset( $v['social'] ) ) { // nothing saved here yet: the accounts of the original theme's Customizer
		foreach ( array( 'telegram', 'whatsapp', 'youtube', 'facebook', 'x', 'soundcloud', 'instagram', 'tiktok' ) as $k ) {
			$v['social'][ $k ] = (string) ( gm_old_mod( 'x' === $k ? 'x_twitter' : $k ) ?? '' );
		}
	}
	return $v;
}
add_filter( 'option_tawhed_site', 'gm_site_option' );
add_filter( 'default_option_tawhed_site', 'gm_site_option' );
add_filter( 'pre_option_tawhed_mig_rec5', fn() => 1 ); // the parent's own change of its old default count: not for this site's counts

add_filter(
	'tawhed_social_networks',
	function ( $n ) {
		$own = array( 'telegram' => 'تيليجرام', 'whatsapp' => 'واتساب', 'youtube' => 'يوتيوب', 'facebook' => 'فيسبوك', 'x' => 'X', 'soundcloud' => 'ساوند كلاود', 'instagram' => 'إنستجرام', 'tiktok' => 'تيك توك' );
		$out = array();
		foreach ( $own as $k => $label ) {
			if ( isset( $n[ $k ] ) ) {
				$out[ $k ] = array( $label, $n[ $k ][1] );
			}
		}
		return $out + $n; // one the parent adds later comes after them
	}
);
/** The site's accounts: [ label, url ], the empty ones left out. */
function gm_social_links() {
	$out = array();
	$url = tawhed_get_site_settings()['social'];
	foreach ( tawhed_social_networks() as $k => $n ) {
		if ( ! empty( $url[ $k ] ) ) {
			$out[] = array( $n[0], $url[ $k ] );
		}
	}
	return $out;
}

/**
 * Home sections in their default order: key => [label, icon, default count (0: it has no number), shown by default]. The
 * original's six and counts; the others show once they have something.
 */
add_filter(
	'tawhed_home_blocks',
	fn() => array(
		'live'        => array( 'البث المباشر', 'ti-broadcast', 6, true ),
		'seasons'     => array( 'ملفات المواسم', 'ti-moon-stars', 6, true ),
		'audio'       => array( 'الصوتيات', 'ti-headphones', 6, true ),
		'videos'      => array( 'المرئيات', 'ti-video', 6, true ),
		'recitations' => array( 'التلاوات', 'ti-book', 6, true ),
		'series'      => array( 'السلاسل العلمية', 'ti-list-numbers', 8, true ),
		'articles'    => array( 'المقالات', 'ti-article', 6, true ),
		'msh'         => array( tawhed_msh_label(), 'ti-pencil', 6, true ),
		'books'       => array( 'الكتب', 'ti-books', 6, true ),
		'consult'     => array( 'الاستشارات', 'ti-message-question', 6, true ),
		'about'       => array( tawhed_about_label(), 'ti-user', 0, true ),
	)
);

/** Top menu items in their default order: key => [label, default URL, shown by default]. */
add_filter(
	'tawhed_menu_defaults',
	fn() => array(
		'home'        => array( 'الرئيسية', home_url( '/' ), true ),
		'audio'       => array( 'الصوتيات', tawhed_url( 'audio' ), true ),
		'videos'      => array( 'المرئيات', tawhed_url( 'videos' ), true ),
		'recitations' => array( 'التلاوات', tawhed_url( 'recitations' ), true ),
		'books'       => array( 'الكتب', tawhed_url( 'books' ), true ),
		'articles'    => array( 'المقالات', tawhed_url( 'articles' ), true ),
		'msh'         => array( tawhed_msh_label(), tawhed_url( 'msh' ), true ),
		'consult'     => array( 'الاستشارات', tawhed_url( 'consultations' ), true ),
		'about'       => array( tawhed_about_label(), tawhed_url( 'about' ), true ),
		'seasons'     => array( 'ملفات المواسم', tawhed_season_url(), true ),
		'series'      => array( 'السلاسل', tawhed_url( 'series' ), false ),
	)
);
// The sections the original did not have show in the menu once they have something.
add_filter(
	'tawhed_menu_shown',
	function ( $items ) {
		$has = array(
			'recitations' => fn() => gm_count( 'recitation' ) > 0,
			'msh'         => fn() => gm_count( 'msh' ) > 0,
			'about'       => fn() => tawhed_about_saved(),
			'seasons'     => fn() => tawhed_season_any_shown(),
			'series'      => fn() => (bool) gm_series_list( 'name', 1 ),
		);
		return array_values( array_filter( $items, fn( $m ) => ! isset( $has[ $m['key'] ] ) || $has[ $m['key'] ]() ) );
	}
);

add_filter(
	'tawhed_site_settings',
	function ( $out, $value ) {
		$blocks = tawhed_home_blocks();
		$saved  = array_map( fn( $b ) => is_array( $b ) ? sanitize_key( $b['key'] ?? '' ) : '', (array) ( $value['home'] ?? array() ) );
		$home   = array_column( $out['home'], null, 'key' );
		foreach ( $home as $k => &$b ) {
			$b['count'] = $blocks[ $k ][2] ? $b['count'] : 0;
		}
		unset( $b );
		// The saved order, then what it does not know: «البث» and «ملفات المواسم» at the top, the others at the end, in their own order.
		$order = array_values( array_intersect( array_unique( $saved ), array_keys( $blocks ) ) );
		$new   = array_diff( array_keys( $blocks ), $order );
		$top   = array_intersect( $new, array( 'live', 'seasons' ) );
		$out['home']     = array_map( fn( $k ) => $home[ $k ], array_merge( array_values( $top ), $order, array_values( array_diff( $new, $top ) ) ) );
		$out['menu_src'] = in_array( $value['menu_src'] ?? '', array( 'site', 'wp' ), true ) ? $value['menu_src'] : '';
		if ( 'off' === ( $value['ask_mode'] ?? '' ) ) {
			$out['ask_mode'] = 'off';
		}
		return $out;
	},
	10,
	2
);

/** The menu the header shows: 'site' (made here) or 'wp' (WordPress's own, as the original used). Not chosen: WordPress's when one is assigned. */
function gm_menu_src() {
	$v = (string) ( tawhed_get_site_settings()['menu_src'] ?? '' );
	return 'site' === $v ? 'site' : ( has_nav_menu( 'primary' ) ? 'wp' : 'site' );
}

/* ---------- «أرسل استشارتك»: off until a way is chosen ---------- */

add_filter(
	'tawhed_ask_href',
	function ( $href, $site ) {
		$m = (string) ( $site['ask_mode'] ?? '' );
		return 'form' === $m || ( 'bot' === $m && ! empty( $site['ask_bot'] ) ) || ( 'link' === $m && ! empty( $site['ask_url'] ) ) ? $href : '';
	},
	10,
	2
);
add_filter(
	'rest_pre_dispatch',
	function ( $res, $server, $request ) {
		$route = untrailingslashit( (string) $request->get_route() );
		if ( 0 === strcasecmp( '/tawhed/v1/ask', $route ) && '#ask' !== tawhed_ask_href() ) {
			return new WP_Error( 'tawhed_ask', 'استقبال الاستشارات متوقف الآن.', array( 'status' => 403 ) );
		}
		// The import reads another site and copies; this site's own former content is moved in place (inc/gm/migrate.php).
		if ( 0 === strcasecmp( '/tawhed/v1/importer/source', $route ) && 'POST' === $request->get_method() && current_user_can( 'manage_options' ) ) {
			$bare = fn( $u ) => preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( preg_match( '~^https?://~i', $u ) ? $u : 'https://' . $u, PHP_URL_HOST ) ) );
			foreach ( (array) $request->get_params() as $v ) {
				if ( is_string( $v ) && '' !== trim( $v ) && $bare( trim( $v ) ) === $bare( home_url() ) ) {
					return new WP_Error( 'tawhed_import', 'هذا عنوان موقعك نفسه. محتواه السابق يُنقل من «تنظيم المحتوى ← نقل المحتوى القديم»، بلا نسخ.', array( 'status' => 400 ) );
				}
			}
		}
		// «المحتوى القديم» and «الرجوع إلى الشكل السابق» act on WordPress's own posts: here those are articles still shown.
		if ( preg_match( '~^/tawhed/v1/(old-content|revert)(/|$)~i', $route ) ) {
			return new WP_Error( 'tawhed_off', 'هذه الأداة غير متاحة في هذا الموقع.', array( 'status' => 403 ) );
		}
		return $res;
	},
	10,
	3
);

/* ---------- the parent's first-run import of a site's own posts: not here ---------- */

function gm_auto_off() {
	return array( 'step' => 'off' );
}
add_filter( 'option_tawhed_auto', 'gm_auto_off' );
add_filter( 'default_option_tawhed_auto', 'gm_auto_off' );
add_filter( 'option_tawhed_import_source', fn( $v ) => trailingslashit( home_url() ) === trailingslashit( (string) $v ) ? '' : $v ); // left by the parent's setup, if it ran here

/* ---------- Vimeo: known to the original theme, not to the parent ---------- */

/** [ id, key of an unlisted one ] of a Vimeo address, or null. */
function gm_vimeo_id( $url ) {
	return preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/)?(\d{5,12})(?:/([0-9a-f]{6,20}))?(?:[/?#]|$)~i', (string) $url, $m ) ? array( $m[1], $m[2] ?? '' ) : null;
}
add_filter(
	'tawhed_detect_link',
	function ( $v, $url ) {
		if ( gm_vimeo_id( $url ) ) {
			return array( 'kind' => 'vimeo', 'section' => 'video' );
		}
		return preg_match( '/\\.ogv([?#].*)?$/i', (string) $url ) ? array( 'kind' => 'video', 'section' => 'video', 'ext' => 'ogv' ) : $v;
	},
	10,
	2
);

/* ---------- the original's items in the parent's lists (inc/gm/legacy-view.php) ---------- */

add_filter( 'tawhed_query_types', fn( $types ) => gm_types_with( $types ) );
add_filter( 'tawhed_front_posts', fn( $posts ) => array_map( 'gm_as_new', $posts ) );
// A description in plain text keeps its lines: a paragraph's end is a new line, not two words stuck together.
add_filter( 'tawhed_plain_html', fn( $h ) => preg_replace( '#</(?:p|div|h[1-6]|li|blockquote|tr)>|<br\\s*/?>#i', "\n", $h ) );
add_filter( 'tawhed_series_taxonomies', fn( $t ) => array_values( array_filter( array_merge( $t, array( 'lecture_series' ) ), 'taxonomy_exists' ) ) );
add_filter( 'tawhed_views_keys', fn( $k ) => array_merge( $k, array( '_bawaba_views' ) ) );
add_filter( 'tawhed_mirror_keys', fn( $k ) => array_merge( $k, array( 'tawhed_questioner', 'tawhed_no_dl' ) ) );

/** The original's item a played file belongs to (its counts), or 0. $as: the ways its address may be written. */
add_filter(
	'tawhed_item_of_file',
	function ( $id, $as ) {
		global $wpdb;
		if ( $id || ! $as || ! gm_legacy_left( 'audio_lesson' ) ) {
			return $id;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_status = 'publish' AND p.post_type = 'audio_lesson' AND m.meta_key = '_bawaba_audio_url' AND m.meta_value IN (" . implode( ',', array_fill( 0, count( $as ), '%s' ) ) . ') LIMIT 1', $as ) ); // phpcs:ignore WordPress.DB
	},
	10,
	2
);
add_filter(
	'tawhed_pick_item',
	function ( $it, $p ) {
		if ( get_post_meta( $p->ID, 'tawhed_no_dl', true ) ) {
			$it['nd'] = 1; // listened to only
		}
		return $it;
	},
	10,
	2
);

/** The pictures of a series: its own or a lesson's (the parent), else its first book's cover. */
function gm_series_image( $term_id ) {
	$img = (string) tawhed_series_image( $term_id );
	$t   = '' === $img ? get_term( (int) $term_id ) : null;
	foreach ( $t instanceof WP_Term ? gm_series_ids( $t, 'tawhed_book' ) : array() as $id ) {
		$img = (string) tawhed_post_img( $id );
		if ( '' !== $img ) {
			break;
		}
	}
	return $img;
}

// The site's data files: what is for listening only, and the series made of books alone (they have no lessons to be in the audio's data).
add_filter(
	'tawhed_front_data',
	function ( $d ) {
		$mark = function ( &$list ) {
			foreach ( $list as &$x ) {
				$id = (int) ( $x['pa'] ?? ( preg_match( '/^a(\d+)$/', (string) ( $x['id'] ?? '' ), $m ) ? $m[1] : 0 ) );
				if ( $id && get_post_meta( $id, 'tawhed_no_dl', true ) ) {
					$x['nodl'] = 1;
				}
			}
		};
		$mark( $d['audio']['SINGLES'] );
		$mark( $d['audio']['latest'] );
		foreach ( $d['audio']['SERIES'] as &$s ) {
			$mark( $s['lessons'] );
		}
		return $d;
	}
);
add_filter(
	'tawhed_front_series',
	function ( $plt ) {
		$ids = array_column( $plt, 'id' );
		foreach ( gm_series_list( 'name' ) as $t ) {
			$n = in_array( (string) $t->term_id, $ids, true ) ? 0 : count( gm_series_ids( $t ) );
			if ( $n ) {
				$plt[] = array(
					'id'      => (string) $t->term_id,
					'title'   => str_replace( '&amp;', '&', $t->name ),
					'sheikh'  => '',
					'topic'   => (string) get_term_meta( $t->term_id, 'tawhed_topic', true ),
					'desc'    => $t->description,
					'img'     => tawhed_safe_url( gm_series_image( $t->term_id ) ) ?: null,
					'url'     => (string) $t->url,
					'last'    => '',
					'lessons' => array(),
					'count'   => 0,
					'note'    => 1 === $n ? 'كتاب واحد' : ( 2 === $n ? 'كتابان' : $n . ( $n % 100 >= 3 && $n % 100 <= 10 ? ' كتب' : ' كتابًا' ) ),
				);
			}
		}
		return $plt;
	}
);
add_filter( 'tawhed_front_build', fn( $s ) => $s . '|gm' . GM_VERSION . filemtime( __FILE__ ) );

// The parts of the data a page of this theme reads; the home page and the lists of index.php are printed by the server.
add_filter(
	'tawhed_page_data',
	function ( $own, $page ) {
		if ( 'series-index' === $page ) {
			return array( 'plt' );
		}
		if ( $page ) {
			return 'library' === $page ? $own : array(); // a topic, the seasons, «عن الشيخ»: printed by the server
		}
		if ( is_front_page() || is_home() || is_category() || is_tag() || is_date() || is_author() ) {
			return array();
		}
		return is_tax( 'lecture_series' ) ? array( 'audio' ) : $own;
	},
	10,
	2
);

// The data is written again when the original's content changes too.
$gm_dirty = function ( $type ) {
	if ( in_array( $type, gm_legacy_types(), true ) ) {
		tawhed_front_invalidate();
	}
};
add_action( 'save_post', fn( $id, $post ) => $gm_dirty( $post->post_type ), 10, 2 );
add_action( 'deleted_post', fn( $id, $post = null ) => $post && $gm_dirty( $post->post_type ), 10, 2 );
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $gm_h ) {
	add_action( $gm_h, fn( $id, $tt, $tax ) => in_array( $tax, array( 'lecture_series', 'topic', 'category' ), true ) && tawhed_front_invalidate(), 10, 3 );
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $gm_h ) {
	add_action( $gm_h, fn( $mid, $id, $key ) => is_string( $key ) && 0 === strpos( $key, '_bawaba_' ) && '_bawaba_views' !== $key && tawhed_front_invalidate(), 10, 3 );
}
unset( $gm_dirty, $gm_h );
