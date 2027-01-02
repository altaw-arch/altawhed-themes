<?php
/**
 * The dashboard: this site's two screens («شكل الواجهة», «نقل المحتوى القديم») and its own forms of the parent's
 * «هوية الموقع» (one colour) and «الرئيسية والقائمة» (WordPress's menu can be kept), their places in the menu, and what
 * does not belong to this site left out (the slider, «الرجوع إلى الشكل السابق», «المحتوى القديم»).
 */

defined( 'ABSPATH' ) || exit;

// A parent without the filters this theme speaks through (an older one): said to the administrator, the site goes on.
add_action(
	'admin_notices',
	function () {
		if ( current_user_can( 'switch_themes' ) && ! did_filter( 'tawhed_sections' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( 'قالب الشيخ جمال المراكبي يحتاج نسخة أحدث من القالب الأصل sheikh_altawhed؛ حدّث القالب الأصل ليظهر الموقع ولوحة التحكم كما ينبغي.' ) . '</p></div>';
		}
	}
);

add_filter(
	'tawhed_manage_screens',
	function ( $s ) {
		unset( $s['slider'], $s['revert'] );
		$s['look']    = array( 'شكل الواجهة', 'edit_theme_options' ); // inc/gm/look.php
		$s['migrate'] = array( 'نقل المحتوى القديم', 'manage_options' ); // inc/gm/migrate.php
		return $s;
	}
);
// Hides or deletes the posts an import left behind: here the original's posts are the site's own articles, moved in place.
add_filter(
	'tawhed_import_tools',
	function ( $t ) {
		unset( $t['tawhed-old-content'] );
		return $t;
	}
);
add_action( 'admin_menu', fn() => remove_submenu_page( 'tools.php', 'tawhed-old-content' ), 200 );
add_action(
	'load-tools_page_tawhed-old-content',
	function () {
		wp_safe_redirect( tawhed_manage_url( 'migrate' ) );
		exit;
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$c = tawhed_get_palette()['main'];
		wp_add_inline_style( 'colors', 'body.tawhed-shell{--wp-admin-theme-color:' . $c . ';--wp-admin-theme-color--rgb:' . implode( ',', tawhed_hex_rgb( $c ) ) . ';--wp-admin-theme-color-darker-10:' . tawhed_mix( $c, '#000000', 0.14 ) . ';--wp-admin-theme-color-darker-20:' . tawhed_mix( $c, '#000000', 0.28 ) . '}a,a:hover,a:active,a:focus{color:var(--burgundy,' . $c . ')}' );

		$key = $GLOBALS['tawhed_manage_hooks'][ $hook ] ?? '';
		// This theme's own script for the screen, in the parent's place for it.
		if ( in_array( $key, array( 'look', 'migrate', 'identity', 'home' ), true ) ) {
			$s = wp_scripts()->registered[ 'tawhed-manage-' . $key ] ?? null;
			if ( $s ) {
				$s->src = GM_URI . "/assets/admin/manage-{$key}.js";
				$s->ver = gm_asset_ver( "assets/admin/manage-{$key}.js" );
			}
		}
		if ( 'look' === $key ) {
			tawhed_enqueue_media_library();
			wp_add_inline_script( 'tawhed-media', 'Object.assign(window.TAWHED_MEDIA,{pages:{"tawhed-look":"site"}});', 'before' );
		}
		$more = array(
			'identity' => 'gm_identity_data',
			'home'     => 'gm_home_data',
			'contact'  => fn() => array( 'askOff' => true ),
			'seasons'  => fn() => array( 'accent' => gm_accent() ),
		)[ $key ] ?? null;
		if ( $more ) {
			wp_add_inline_script( 'tawhed-manage-' . $key, 'Object.assign(window.TAWHED_M,' . wp_json_encode( $more(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ');', 'before' );
		}
		// A Vimeo address in a section's editor.
		if ( wp_script_is( 'tawhed-admin-common', 'enqueued' ) || wp_script_is( 'tawhed-admin-common', 'registered' ) ) {
			wp_add_inline_script( 'tawhed-admin-common', 'window.TawhedLinkKind=function(u){return /^https?:\/\/(?:www\.|player\.)?vimeo\.com\/(?:video\/|channels\/[\w-]+\/|groups\/[\w-]+\/videos\/)?\d{5,12}(?:\/[0-9a-f]{6,20})?(?:[\/?#]|$)/i.test(u)?{kind:"vimeo",as:"video",icon:"ti-video",note:"فيديو فيميو: يُعرض في صفحته بمشغّل فيميو."}:null};' );
		}
	},
	20 // after the parent's
);

/** «هوية الموقع»: what this site's form of it adds to the parent's data. */
function gm_identity_data() {
	$sk   = tawhed_site_sheikh_id();
	$term = $sk ? get_term( $sk, 'tawhed_sheikh' ) : null;
	$out  = array( 'accent' => gm_accent(), 'paper' => GM_PAPER, 'copyDefault' => gm_copy_default() );
	if ( ! $term instanceof WP_Term ) { // the first time
		$out['sheikh'] = array( 'id' => 0, 'name' => (string) ( gm_old_mod( 'brand_name' ) ?? 'جمال المراكبي' ), 'kind' => 'dr', 'late' => false, 'photo' => '' );
	}
	return $out;
}

function gm_home_data() {
	return array(
		'src'     => gm_menu_src(), // which of the two menus the header shows
		'wpMenu'  => array( 'has' => has_nav_menu( 'primary' ), 'url' => current_user_can( 'edit_theme_options' ) ? admin_url( 'nav-menus.php' ) : '' ),
	);
}

/**
 * Saving «هوية الموقع»: the parent's own saving, given the one colour in its palette's form. Two things are kept in this
 * site's way after it: the line under the name (WordPress's tagline) and the colour alone, from which the rest is worked
 * out. Runs in place of the route's own answer, after WordPress has checked who asks.
 */
add_filter(
	'rest_dispatch_request',
	function ( $res, $request, $route ) {
		if ( null !== $res || '/tawhed/v1/identity' !== $route || 'POST' !== $request->get_method() ) {
			return $res;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return new WP_Error( 'rest_forbidden', 'ليس لك تعديل هوية الموقع.', array( 'status' => 403 ) );
		}
		$accent = tawhed_valid_hex( $request['accent'] ?? '' );
		if ( ! $accent ) {
			return new WP_Error( 'tawhed_identity', 'اختر لون الموقع.', array( 'status' => 400 ) );
		}
		$kept = gm_accent() === $accent ? $accent : tawhed_readable( $accent, GM_PAPER ); // white on it, and it on the page, are read
		$request->set_param( 'palette', array( 'key' => 'custom', 'main' => $kept, 'second' => $kept, 'gold' => '#C9A24A', 'bg' => 'cream' ) );
		$GLOBALS['gm_raw']['tawhed_identity'] = true; // compared with what is saved, not with what is added to it
		$GLOBALS['gm_raw']['tawhed_palette']  = true;
		$out                                  = tawhed_identity_save( $request );
		if ( ! is_wp_error( $out ) ) {
			update_option( 'blogdescription', sanitize_text_field( (string) $request['sub'] ) );
			update_option( 'tawhed_palette', array( 'main' => $kept ) );
			$out['adjusted'] = $kept !== $accent;
			$out['accent']   = $kept;
		}
		unset( $GLOBALS['gm_raw']['tawhed_identity'], $GLOBALS['gm_raw']['tawhed_palette'] );
		return $out;
	},
	10,
	3
);

/* ---------- the menu, the dashboard's first page, the editors' bar ---------- */

add_filter(
	'tawhed_shell_menu',
	function ( $menu ) {
		$take = array();
		foreach ( $menu as $g => $items ) {
			foreach ( $items as $i => $it ) {
				foreach ( array( 'look' => 'ti-layout-navbar', 'migrate' => 'ti-archive' ) as $k => $icon ) {
					if ( tawhed_manage_url( $k ) === $it[1] ) {
						$it[2]      = $icon;
						$take[ $k ] = $it;
						unset( $menu[ $g ][ $i ] );
					}
				}
			}
			$menu[ $g ] = array_values( $menu[ $g ] );
		}
		if ( isset( $take['look'], $menu['واجهة الموقع'] ) ) {
			array_unshift( $menu['واجهة الموقع'], $take['look'] );
		}
		if ( isset( $take['migrate'], $menu['تنظيم المحتوى'] ) && gm_migrate_useful() ) { // only with old content here
			$at = array_search( admin_url( 'tools.php?page=tawhed-import' ), array_column( $menu['تنظيم المحتوى'], 1 ), true );
			array_splice( $menu['تنظيم المحتوى'], false === $at ? count( $menu['تنظيم المحتوى'] ) : $at + 1, 0, array( $take['migrate'] ) );
		}
		return $menu;
	}
);
/** The slider's link in a list of the parent's becomes «شكل الواجهة»'s. */
function gm_no_slider( $list ) {
	foreach ( $list as &$x ) {
		if ( tawhed_manage_url( 'slider' ) === $x[1] ) {
			$x[0] = 'شكل الواجهة';
			$x[1] = tawhed_manage_url( 'look' );
			$x[2] = 'ti-layout-navbar';
		}
	}
	return $list;
}
add_filter( 'tawhed_dashboard_quick', 'gm_no_slider' );
add_filter(
	'tawhed_bar_links',
	function ( $list ) {
		if ( is_singular() && gm_is_old( get_queried_object_id() ) ) { // an item of the original's, not moved yet: its WordPress editor
			$id  = get_queried_object_id();
			$url = current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id, 'raw' ) : '';
			return $url ? array( array( 'تعديل هذه المادة', $url, 'ti-pencil' ) ) : array();
		}
		return gm_no_slider( $list );
	}
);
add_action(
	'tawhed_dashboard_notes',
	function () {
		$old = gm_legacy(); // the original theme's content, not moved yet
		if ( ( gm_legacy_any() || $old['post'] ) && current_user_can( 'manage_options' ) ) {
			echo '<a class="tdb-note" href="' . esc_url( tawhed_manage_url( 'migrate' ) ) . '"><i class="ti ti-archive"></i><span><b>محتوى سابق لم يُنقل إلى الأقسام: ' . esc_html( number_format_i18n( array_sum( $old ) ) ) . '.</b> يظهر للزوار كما كان، ويُحرَّر من هنا بعد نقله (لا يُحذف شيء).</span><i class="ti ti-chevron-left"></i></a>';
		}
		if ( gm_mrk_left() && current_user_can( 'manage_options' ) ) { // inc/gm/mrk.php
			echo '<a class="tdb-note" href="' . esc_url( tawhed_manage_url( 'migrate' ) ) . '"><i class="ti ti-archive"></i><span><b>مواد قديمة لا تظهر في الأقسام: ' . esc_html( number_format_i18n( gm_mrk_left() ) ) . '.</b> راجعها وانقلها من هنا (لا يُحذف شيء).</span><i class="ti ti-chevron-left"></i></a>';
		}
	}
);
add_action(
	'admin_notices',
	function () {
		if ( ! is_rtl() && current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-warning"><p>هذا القالب للغة العربية. اجعل لغة الموقع «العربية» من <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">الإعدادات ← عام ← لغة الموقع</a>، لتظهر التواريخ وعبارات ووردبريس بالعربية.</p></div>';
		}
	}
);

/* ---------- «الوسائط» ---------- */

add_filter(
	'tawhed_media_urls',
	function ( $urls ) {
		foreach ( array( 'brand_img' => 'صورة الاسم', 'hero_bg' => 'خلفية الواجهة', 'social_img' => 'صورة المشاركة' ) as $k => $label ) {
			if ( '' !== gm_look( $k ) ) {
				$urls[] = array( gm_look( $k ), 'site', $label, tawhed_manage_url( 'look' ) );
			}
		}
		return $urls;
	}
);
foreach ( array( 'add_option_gm_look', 'update_option_gm_look' ) as $gm_h ) {
	add_action( $gm_h, fn() => delete_transient( 'tawhed_media_usage' ) );
}
unset( $gm_h );
