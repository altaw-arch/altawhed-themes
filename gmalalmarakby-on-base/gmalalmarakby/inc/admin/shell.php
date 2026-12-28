<?php
/**
 * «لوحة التوحيد»: the dashboard's own frame, in place of WordPress's.
 *
 * - The whole dashboard reads right to left (menu on the right) whatever the site's language.
 * - Our frame: a menu on the right (sections, site settings, tools, WordPress's own screens) and our own top bar
 *   in place of WordPress's toolbar; its home is «الرئيسية» (tawhed-dashboard), which replaces index.php.
 * - «لوحة ووردبريس الافتراضية» switches the current user back to WordPress's own dashboard (menu and toolbar),
 *   and «لوحة التوحيد» in WordPress's toolbar switches back. The choice is kept per user (user meta tawhed_wp_panel).
 * - On the public site WordPress's toolbar is replaced by a slim bar of ours (assets/site/adminbar.css).
 * Full-screen WordPress editors (block editor, site editor, customizer) keep their own frame.
 */

defined( 'ABSPATH' ) || exit;

// Right to left everywhere in the dashboard, so its menu is on the right even when the site's language is not Arabic.
add_action(
	'after_setup_theme',
	function () {
		if ( is_admin() && isset( $GLOBALS['wp_locale'] ) ) {
			$GLOBALS['wp_locale']->text_direction = 'rtl';
		}
	},
	0
);
add_filter(
	'gettext_with_context',
	function ( $t, $text, $ctx ) {
		return ( 'text direction' === $ctx && is_admin() ) ? 'rtl' : $t;
	},
	10,
	3
);

function tawhed_wp_panel() {
	return (bool) get_user_meta( get_current_user_id(), 'tawhed_wp_panel', true );
}

function tawhed_panel_switch_url( $to ) {
	return wp_nonce_url( add_query_arg( 'tawhed_panel', $to, admin_url( 'index.php' ) ), 'tawhed_panel' );
}

function tawhed_dashboard_url() {
	return admin_url( 'admin.php?page=tawhed-dashboard' );
}

/** Our frame is on for this screen? */
function tawhed_shell_on() {
	global $pagenow;
	if ( ! is_admin() || is_network_admin() || wp_doing_ajax() || ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) || tawhed_wp_panel() ) {
		return false;
	}
	return ! in_array( $pagenow, array( 'post.php', 'post-new.php', 'site-editor.php', 'customize.php', 'update.php', 'about.php', 'credits.php', 'freedoms.php', 'privacy.php' ), true );
}

// Switching panels.
add_action(
	'admin_init',
	function () {
		$to = sanitize_key( $_GET['tawhed_panel'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $to ) {
			return;
		}
		check_admin_referer( 'tawhed_panel' );
		if ( 'wp' === $to ) {
			update_user_meta( get_current_user_id(), 'tawhed_wp_panel', 1 );
			wp_safe_redirect( admin_url( 'index.php' ) );
		} else {
			delete_user_meta( get_current_user_id(), 'tawhed_wp_panel' );
			wp_safe_redirect( tawhed_dashboard_url() );
		}
		exit;
	},
	1
);

// «الرئيسية»: our dashboard home; WordPress's index.php leads to it while our frame is on.
add_action(
	'admin_menu',
	function () {
		add_menu_page( 'الرئيسية', 'لوحة الموقع', 'edit_posts', 'tawhed-dashboard', 'tawhed_dashboard_render', 'dashicons-admin-home', 2 );
	}
);
add_action(
	'load-index.php',
	function () {
		if ( tawhed_shell_on() ) {
			wp_safe_redirect( tawhed_dashboard_url() );
			exit;
		}
	},
	20
);

add_filter(
	'admin_body_class',
	function ( $c ) {
		return tawhed_shell_on() ? $c . ' tawhed-shell' : $c;
	}
);

add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! tawhed_shell_on() ) {
			return;
		}
		wp_enqueue_style( 'tawhed-fonts', 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap', array(), null );
		wp_enqueue_style( 'tawhed-icons', tawhed_icons_css(), array(), TAWHED_VERSION );
		wp_enqueue_style( 'tawhed-shell', TAWHED_URI . '/assets/admin/shell.css', array(), TAWHED_VERSION );
		// WordPress's own blue (owner, 27 Dec 2026: a card's title turned blue under the pointer) is the site's colour here. Added
		// straight after its colour file, so it stands exactly where the blue stood and every rule of ours still wins over it.
		$c = tawhed_get_palette()['main'];
		wp_add_inline_style( 'colors', 'body.tawhed-shell{--wp-admin-theme-color:' . $c . ';--wp-admin-theme-color--rgb:' . implode( ',', tawhed_hex_rgb( $c ) ) . ';--wp-admin-theme-color-darker-10:' . tawhed_mix( $c, '#000000', 0.14 ) . ';--wp-admin-theme-color-darker-20:' . tawhed_mix( $c, '#000000', 0.28 ) . '}a,a:hover,a:active,a:focus{color:var(--burgundy,' . $c . ')}a:focus{box-shadow:0 0 0 1.5px var(--gold)}' );
	}
);

/*
 * A light dashboard. WordPress adds to every dashboard screen its command palette (Ctrl+K), which brings React,
 * its component library, moment and the editor packages: some two to three megabytes of JavaScript that the browser
 * parsed on every move between screens, and that no screen of this frame uses. It is left out while the frame is on
 * (the WordPress panel keeps it), with the emoji script. Hovering a menu link starts loading its page.
 */
add_action(
	'admin_enqueue_scripts',
	function () {
		if ( ! tawhed_shell_on() ) {
			return;
		}
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_command_palette_assets' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	},
	0
);
add_action(
	'admin_footer',
	function () {
		if ( ! tawhed_shell_on() ) {
			return;
		}
		// Only when the pointer rests on a link (a fifth of a second): passing over the menu asks the server nothing.
		echo "<script>(function(){var done={},t=0;document.addEventListener('mouseover',function(e){var a=e.target.closest&&e.target.closest('a[href]');clearTimeout(t);if(!a||a.target==='_blank'||a.origin!==location.origin||a.href.indexOf('/wp-admin/')<0||/action=|_wpnonce|logout|tawhed_panel/.test(a.href)||done[a.href])return;t=setTimeout(function(){done[a.href]=1;var l=document.createElement('link');l.rel='prefetch';l.href=a.href;document.head.appendChild(l);},200);},{passive:true});})();</script>\n";
	}
);

/** The menu: groups of [label, url, icon, capability, is-current]. */
function tawhed_shell_menu() {
	global $pagenow;
	$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$cur  = fn( $p ) => $page === $p;
	$wp   = fn( $file ) => ! $page && $pagenow === $file;

	$content = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$content[] = array( $s['plural'], tawhed_screen_url( $key, 'library' ), $s['ti'], 'edit_posts', 0 === strpos( $page, "tawhed-{$key}-" ), tawhed_screen_url( $key, 'editor' ) );
	}
	// Each screen in its place (owner, 27 Dec 2026): what orders the content, what the visitor sees, the files, the system.
	$groups = array(
		'تنظيم المحتوى'    => array( 'series', 'seasons', 'live', 'import', 'migrate', 'mirror', 'comments' ),
		'واجهة الموقع'     => array( 'look', 'home', 'identity', 'contact', 'about', 'pages', 'numbers' ),
		'الملفات والوسائط' => array( 'media', 'files', 'transfer', 'relink', 'accounts' ),
		'النظام'           => array( 'versions' ), // then WordPress's own, below
	);
	$icons    = array( 'seasons' => 'ti-moon-stars', 'numbers' => 'ti-adjustments-horizontal', 'identity' => 'ti-id-badge-2', 'series' => 'ti-stack-2', 'look' => 'ti-layout-navbar', 'migrate' => 'ti-archive', 'home' => 'ti-layout-dashboard', 'contact' => 'ti-share', 'live' => 'ti-broadcast', 'about' => 'ti-user-circle', 'media' => 'ti-photo', 'files' => 'ti-folders', 'accounts' => 'ti-server', 'transfer' => 'ti-cloud-download', 'relink' => 'ti-link', 'mirror' => 'ti-arrows-exchange', 'versions' => 'ti-versions' );
	// Every import tool behind one entry (inc/admin/import-hub.php): «تنظيم آلي» stays lit on each of them.
	$imp_on   = $cur( 'tawhed-import' ) || in_array( sanitize_key( $_GET['page'] ?? '' ), array_keys( tawhed_import_tools() ), true ); // phpcs:ignore WordPress.Security.NonceVerification
	$all      = array(
		'import'   => array( array( 'تنظيم آلي', admin_url( 'tools.php?page=tawhed-import' ), 'ti-wand', 'manage_options', $imp_on ) ),
		'comments' => array( array( 'التعليقات', admin_url( 'edit-comments.php' ), 'ti-messages', 'moderate_comments', $wp( 'edit-comments.php' ) ) ),
		'pages'    => array( array( 'الصفحات', admin_url( 'edit.php?post_type=page' ), 'ti-file-text', 'edit_pages', $wp( 'edit.php' ) && 'page' === ( $_GET['post_type'] ?? '' ) ) ), // phpcs:ignore WordPress.Security.NonceVerification
	);
	foreach ( tawhed_manage_screens() as $key => list( $label, $cap ) ) {
		if ( 'migrate' === $key && ! gm_migrate_useful() ) {
			continue; // no old content on this site
		}
		$all[ $key ] = array( array( $label, tawhed_manage_url( $key ), $icons[ $key ] ?? 'ti-settings', $cap, $cur( 'tawhed-' . $key ) ) );
	}
	$menu   = array(
		''        => array( array( 'الرئيسية', tawhed_dashboard_url(), 'ti-home', 'edit_posts', $cur( 'tawhed-dashboard' ) ) ),
		'المحتوى' => $content,
	);
	$placed = array();
	foreach ( $groups as $name => $keys ) {
		$menu[ $name ] = array_merge( array(), ...array_map( fn( $k ) => $all[ $k ] ?? array(), $keys ) );
		$placed        = array_merge( $placed, $keys );
	}
	foreach ( array_diff_key( $all, array_flip( $placed ) ) as $items ) { // a screen added later and given no place: seen all the same
		$menu['واجهة الموقع'] = array_merge( $menu['واجهة الموقع'], $items );
	}
	$wordpress = array(
		array( 'المستخدمون', admin_url( 'users.php' ), 'ti-user-cog', 'list_users', $wp( 'users.php' ) || $wp( 'user-new.php' ) || $wp( 'user-edit.php' ) ),
		array( 'الإضافات', admin_url( 'plugins.php' ), 'ti-plug', 'activate_plugins', $wp( 'plugins.php' ) || $wp( 'plugin-install.php' ) ),
		array( 'القوالب', admin_url( 'themes.php' ), 'ti-palette', 'switch_themes', $wp( 'themes.php' ) ),
		array( 'إعدادات ووردبريس', admin_url( 'options-general.php' ), 'ti-adjustments', 'manage_options', 0 === strpos( (string) $pagenow, 'options-' ) && empty( $_GET['page'] ) && 'options-general.php' === $pagenow ), // phpcs:ignore WordPress.Security.NonceVerification
	);
	// Every page of WordPress's «Settings» menu under it (owner's request): writing, reading, discussion, permalinks,
	// privacy, and any settings page a plugin adds there. Read from WordPress's own menu, so nothing is left out.
	$sub_icons = array(
		'options-general.php'    => '',
		'options-writing.php'    => 'ti-pencil',
		'options-reading.php'    => 'ti-book',
		'options-discussion.php' => 'ti-messages',
		'options-media.php'      => 'ti-photo',
		'options-permalink.php'  => 'ti-link',
		'options-privacy.php'    => 'ti-shield-lock',
	);
	$cur_page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	foreach ( (array) ( $GLOBALS['submenu']['options-general.php'] ?? array() ) as $sm ) {
		$slug = (string) ( $sm[2] ?? '' );
		if ( '' === $slug || 'options-general.php' === $slug ) {
			continue; // the general settings are the heading item itself
		}
		$is_file     = false !== strpos( $slug, '.php' );
		$wordpress[] = array(
			trim( wp_strip_all_tags( (string) $sm[0] ) ),
			$is_file ? admin_url( $slug ) : admin_url( 'options-general.php?page=' . $slug ),
			$sub_icons[ $slug ] ?? 'ti-settings',
			(string) ( $sm[1] ?? 'manage_options' ),
			$is_file ? $wp( $slug ) : ( 'options-general.php' === $pagenow && $cur_page === sanitize_key( $slug ) ),
			null,
			true, // shown as a sub-item of «إعدادات ووردبريس»
		);
	}
	$wordpress[] = array( 'التحديثات', admin_url( 'update-core.php' ), 'ti-refresh', 'update_core', $wp( 'update-core.php' ) );
	$menu['النظام'] = array_merge( $menu['النظام'], $wordpress );
	return $menu;
}

// Our menu and top bar, at the top of every dashboard screen in our frame.
add_action(
	'in_admin_header',
	function () {
		if ( ! tawhed_shell_on() ) {
			return;
		}
		global $title;
		$user = wp_get_current_user();
		// The site's own logo from «هوية الموقع», else its icon, else the name alone.
		$ident = function_exists( 'tawhed_identity' ) ? tawhed_identity() : array( 'logo' => '' );
		$wide  = (bool) $ident['logo'];
		$logo  = $ident['logo'] ?: ( has_site_icon() ? get_site_icon_url( 96 ) : '' );

		echo '<input type="checkbox" id="tsbOpen" class="tsb-open" hidden><aside class="tsb" aria-label="قائمة لوحة التحكم">';
		echo '<a class="tsb-logo" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener" title="فتح الموقع في تبويب جديد"' . ( $wide ? ' data-wide' : '' ) . '>' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '' ) . '<span><b>' . esc_html( get_bloginfo( 'name' ) ) . '</b><small>لوحة التحكم</small></span></a><nav class="tsb-nav">';
		foreach ( tawhed_shell_menu() as $group => $items ) {
			$items = array_filter( $items, fn( $i ) => current_user_can( $i[3] ) );
			if ( ! $items ) {
				continue;
			}
			if ( $group ) { // «النظام» starts folded; what is opened or folded is remembered in this browser
				$on = (bool) array_filter( $items, fn( $i ) => $i[4] );
				echo '<details class="tsb-gr" data-g="' . esc_attr( $group ) . '"' . ( $on ? ' data-on' : '' ) . ( $on || 'النظام' !== $group ? ' open' : '' ) . '><summary class="tsb-g">' . esc_html( $group ) . '<i class="ti ti-chevron-down"></i></summary>';
			}
			foreach ( $items as $i ) {
				echo '<div class="tsb-i' . ( $i[4] ? ' on' : '' ) . ( ! empty( $i[6] ) ? ' sub' : '' ) . '"><a href="' . esc_url( $i[1] ) . '"' . ( $i[4] ? ' aria-current="page"' : '' ) . '><i class="ti ' . esc_attr( $i[2] ) . '"></i><span>' . esc_html( $i[0] ) . '</span></a>';
				if ( ! empty( $i[5] ) ) {
					echo '<a class="tsb-add" href="' . esc_url( $i[5] ) . '" title="إضافة" aria-label="إضافة إلى ' . esc_attr( $i[0] ) . '"><i class="ti ti-plus"></i></a>';
				}
				echo '</div>';
			}
			if ( $group ) {
				echo '</details>';
			}
		}
		echo '</nav>';
		// The group of the open screen is always open. Right after the menu, so nothing moves on the screen; the open item is in view.
		echo "<script>(function(){var K='tsbGroups',s={};try{s=JSON.parse(localStorage.getItem(K))||{}}catch(e){}document.querySelectorAll('.tsb-gr').forEach(function(d){var g=d.dataset.g;if(g in s&&!d.hasAttribute('data-on'))d.open=!!s[g];d.querySelector('summary').addEventListener('click',function(){s[g]=d.open?0:1;try{localStorage.setItem(K,JSON.stringify(s))}catch(e){}});});var o=document.querySelector('.tsb-i.on'),n=document.querySelector('.tsb-nav');if(o&&n){var r=o.getBoundingClientRect(),b=n.getBoundingClientRect();if(r.bottom>b.bottom-8)n.scrollTop+=r.bottom-b.bottom+60;}})();</script>";
		echo '<a class="tsb-wp" href="' . esc_url( tawhed_panel_switch_url( 'wp' ) ) . '"><i class="ti ti-brand-wordpress"></i>لوحة ووردبريس الافتراضية</a></aside>';
		echo '<label for="tsbOpen" class="tsb-shade" aria-hidden="true"></label>';

		// Top bar.
		echo '<header class="ttb"><label for="tsbOpen" class="ttb-menu" title="القائمة"><i class="ti ti-menu-2"></i></label>';
		echo '<h1 class="ttb-title">' . esc_html( tawhed_shell_title( wp_strip_all_tags( (string) $title ) ) ) . '</h1><div class="ttb-acts">';
		echo tawhed_update_button( 'ttb-btn' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (inc/admin/updater.php)
		echo '<details class="ttb-dd"><summary class="ttb-btn pri"><i class="ti ti-plus"></i><span>جديد</span></summary><div class="ttb-menu-l">';
		foreach ( tawhed_sections() as $key => $s ) {
			echo '<a href="' . esc_url( tawhed_screen_url( $key, 'editor' ) ) . '"><i class="ti ' . esc_attr( $s['ti'] ) . '"></i>' . esc_html( $s['add'] ) . '</a>';
		}
		if ( current_user_can( 'edit_pages' ) ) {
			echo '<a href="' . esc_url( admin_url( 'post-new.php?post_type=page' ) ) . '"><i class="ti ti-file-text"></i>صفحة</a>';
		}
		echo '</div></details>';
		echo '<a class="ttb-btn" href="' . esc_url( home_url( '/' ) ) . '" target="_blank"><i class="ti ti-world"></i><span>عرض الموقع</span></a>';
		echo '<details class="ttb-dd"><summary class="ttb-user">' . get_avatar( $user->ID, 32 ) . '<span>' . esc_html( $user->display_name ) . '</span><i class="ti ti-chevron-down"></i></summary><div class="ttb-menu-l">';
		echo '<a href="' . esc_url( admin_url( 'profile.php' ) ) . '"><i class="ti ti-user-circle"></i>ملفي الشخصي</a>';
		echo '<a href="' . esc_url( tawhed_panel_switch_url( 'wp' ) ) . '"><i class="ti ti-brand-wordpress"></i>لوحة ووردبريس الافتراضية</a>';
		echo '<a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '"><i class="ti ti-logout"></i>خروج</a>';
		echo '</div></details></div></header>';
		// A click anywhere else closes an open dropdown.
		echo "<script>document.addEventListener('click',function(e){document.querySelectorAll('.ttb-dd[open]').forEach(function(d){if(!d.contains(e.target))d.removeAttribute('open');});});</script>";
	},
	1
);

// In WordPress's own dashboard: a way back to ours in its toolbar.
add_action(
	'admin_bar_menu',
	function ( $bar ) {
		if ( is_admin() && current_user_can( 'edit_posts' ) && tawhed_wp_panel() ) {
			$bar->add_node(
				array(
					'id'    => 'tawhed-panel',
					'title' => '« لوحة الموقع',
					'href'  => tawhed_panel_switch_url( 'tawhed' ),
					'meta'  => array( 'class' => 'tawhed-panel-back' ),
				)
			);
		}
	},
	5
);

/** «الرئيسية»: what each section holds, quick additions, the latest changes. */
function tawhed_dashboard_render() {
	$user = wp_get_current_user();
	echo '<div class="tdb" dir="rtl">';
	echo '<div class="tdb-hello"><div><h2>أهلًا، ' . esc_html( $user->display_name ) . '</h2><p>لوحة تحكم ' . esc_html( get_bloginfo( 'name' ) ) . '</p></div>';
	echo '<a class="tdb-btn" href="' . esc_url( home_url( '/' ) ) . '" target="_blank"><i class="ti ti-world"></i>عرض الموقع</a></div>';
	echo tawhed_update_note(); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped (inc/admin/updater.php)

	$ask = current_user_can( 'manage_options' ) ? count( tawhed_sync_waiting() ) : 0; // inc/admin/sync.php
	if ( $ask ) {
		echo '<a class="tdb-note" href="' . esc_url( tawhed_manage_url( 'mirror' ) ) . '"><i class="ti ti-help-circle"></i><span><b>مواد من موقع التوحيد تنتظر قرارك: ' . (int) $ask . '</b></span><i class="ti ti-chevron-left"></i></a>';
	}
	$old = gm_legacy(); // the original theme's content, not moved yet (inc/gm/migrate.php)
	if ( ( gm_legacy_any() || $old['post'] ) && current_user_can( 'manage_options' ) ) {
		echo '<a class="tdb-note" href="' . esc_url( tawhed_manage_url( 'migrate' ) ) . '"><i class="ti ti-archive"></i><span><b>محتوى سابق لم يُنقل إلى الأقسام: ' . esc_html( number_format_i18n( array_sum( $old ) ) ) . '.</b> يظهر للزوار كما كان، ويُحرَّر من هنا بعد نقله (لا يُحذف شيء).</span><i class="ti ti-chevron-left"></i></a>';
	}

	echo '<div class="tdb-cards">';
	foreach ( tawhed_sections() as $key => $s ) {
		$c     = wp_count_posts( $s['type'] );
		$pub   = (int) ( $c->publish ?? 0 );
		$draft = (int) ( $c->draft ?? 0 ) + (int) ( $c->pending ?? 0 );
		echo '<div class="tdb-card"><a class="tdb-card-main" href="' . esc_url( tawhed_screen_url( $key, 'library' ) ) . '"><span class="ic"><i class="ti ' . esc_attr( $s['ti'] ) . '"></i></span>';
		echo '<span class="tx"><b>' . esc_html( $s['plural'] ) . '</b><small>' . esc_html( number_format_i18n( $pub ) ) . ' منشور' . ( $draft ? ' · ' . esc_html( number_format_i18n( $draft ) ) . ' مسودة' : '' ) . '</small></span></a>';
		echo '<a class="tdb-add" href="' . esc_url( tawhed_screen_url( $key, 'editor' ) ) . '" title="' . esc_attr( $s['add'] ) . '"><i class="ti ti-plus"></i></a></div>';
	}
	echo '</div>';

	echo '<div class="tdb-grid"><section class="tdb-box"><h3><i class="ti ti-clock"></i>آخر ما أُضيف أو عُدّل</h3>';
	$types = array();
	foreach ( tawhed_sections() as $key => $s ) {
		$types[ $s['type'] ] = array( $key, $s );
	}
	$recent = get_posts(
		array(
			'post_type'      => array_keys( $types ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
			'posts_per_page' => 10,
			'orderby'        => 'modified',
			'no_found_rows'  => true,
		)
	);
	if ( $recent ) {
		echo '<ul class="tdb-list">';
		foreach ( $recent as $p ) {
			list( $key, $s ) = $types[ $p->post_type ];
			$st = 'publish' === $p->post_status ? '' : '<span class="tdb-st">مسودة</span>';
			echo '<li><a href="' . esc_url( tawhed_screen_url( $key, 'editor', $p->ID ) ) . '"><i class="ti ' . esc_attr( $s['ti'] ) . '"></i><span class="t">' . esc_html( get_the_title( $p ) ?: '(بلا عنوان)' ) . '</span>' . $st . '<small>' . esc_html( $s['single'] ) . ' · ' . esc_html( get_the_modified_date( "j/\u{200F}n/\u{200F}Y", $p ) ) . '</small></a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</ul>';
	} else {
		echo '<p class="tdb-empty">لا مواد بعد.</p>';
	}
	echo '</section><section class="tdb-box"><h3><i class="ti ti-bolt"></i>اختصارات</h3><div class="tdb-quick">';
	$quick = array(
		array( 'هوية الموقع', tawhed_manage_url( 'identity' ), 'ti-id-badge-2', 'manage_categories' ),
		array( 'السلاسل', tawhed_manage_url( 'series' ), 'ti-stack-2', 'manage_categories' ),
		array( 'شكل الواجهة', tawhed_manage_url( 'look' ), 'ti-layout-navbar', 'edit_theme_options' ),
		array( 'الرئيسية والقائمة', tawhed_manage_url( 'home' ), 'ti-layout-dashboard', 'edit_theme_options' ),
		array( 'الملفات', tawhed_manage_url( 'files' ), 'ti-folders', 'upload_files' ),
		array( 'الصفحات', admin_url( 'edit.php?post_type=page' ), 'ti-file-text', 'edit_pages' ),
	);
	foreach ( $quick as $q ) {
		if ( current_user_can( $q[3] ) ) {
			echo '<a href="' . esc_url( $q[1] ) . '"><i class="ti ' . esc_attr( $q[2] ) . '"></i>' . esc_html( $q[0] ) . '</a>';
		}
	}
	echo '</div></section></div></div>';
}

// ---------- Public site: our slim bar in place of WordPress's toolbar.
add_filter( 'show_admin_bar', '__return_false' );

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
			wp_enqueue_style( 'tawhed-fonts', 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
			wp_enqueue_style( 'tawhed-icons', tawhed_icons_css(), array(), TAWHED_VERSION );
			wp_enqueue_style( 'tawhed-adminbar', TAWHED_URI . '/assets/site/adminbar.css', array( 'gm-style' ), TAWHED_VERSION );
			wp_add_inline_style( 'tawhed-adminbar', str_replace( ':root{', '.tab-bar{', tawhed_palette_css() ) ); // the bar's own colours only
		}
	}
);

/** Can this visitor use our bar on the public site? */
function tawhed_bar_on() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

add_filter( 'body_class', fn( $c ) => tawhed_bar_on() ? array_merge( $c, array( 'has-tab' ) ) : $c );

/** The editors for the page being viewed: [label, url, icon]. */
function tawhed_bar_links() {
	$out  = array();
	$secs = tawhed_sections();
	$add  = function ( $key, $label = '' ) use ( &$out, $secs ) {
		$s     = $secs[ $key ];
		$out[] = array( $label ? $label : $s['plural'], tawhed_screen_url( $key, 'library' ), $s['ti'] );
	};
	$page = tawhed_known_page();
	if ( is_front_page() && ! $page ) {
		if ( current_user_can( 'edit_theme_options' ) ) {
			$out[] = array( 'الرئيسية والقائمة', tawhed_manage_url( 'home' ), 'ti-layout-dashboard' );
			$out[] = array( 'شكل الواجهة', tawhed_manage_url( 'look' ), 'ti-layout-navbar' );
		}
	} elseif ( is_singular() ) {
		$id = get_queried_object_id();
		list( $key ) = tawhed_section_by_type( get_post_type( $id ) );
		if ( $key && current_user_can( 'edit_post', $id ) ) {
			$out[] = array( 'تعديل هذه المادة', tawhed_screen_url( $key, 'editor', $id ), 'ti-pencil' );
			$add( $key );
		} elseif ( current_user_can( 'edit_post', $id ) && get_edit_post_link( $id, 'raw' ) ) {
			$out[] = array( gm_is_old( $id ) ? 'تعديل هذه المادة' : 'تعديل هذه الصفحة', get_edit_post_link( $id, 'raw' ), 'ti-pencil' );
		}
	} elseif ( is_tax( array( 'tawhed_sheikh', 'tawhed_series' ) ) ) {
		$t = get_queried_object();
		if ( current_user_can( 'manage_categories' ) ) {
			$sheikh = 'tawhed_sheikh' === $t->taxonomy;
			$out[]  = array( $sheikh ? 'هوية الموقع' : 'تعديل السلسلة وترتيب دروسها', tawhed_manage_url( $sheikh ? 'identity' : 'series', array( 'edit' => $t->term_id ) ), 'ti-pencil' );
		}
	} elseif ( 'library' === $page ) {
		foreach ( array( 'book', 'article' ) as $k ) {
			if ( isset( $secs[ $k ] ) ) {
				$add( $k );
			}
		}
	} elseif ( 'series-index' === $page ) {
		if ( current_user_can( 'manage_categories' ) ) {
			$out[] = array( 'السلاسل والتخصصات', tawhed_manage_url( 'series' ), 'ti-stack-2' );
		}
	} else {
		$type = get_query_var( 'post_type' );
		list( $key ) = tawhed_section_by_type( is_array( $type ) ? reset( $type ) : $type );
		if ( ! $key && is_tax() ) {
			foreach ( $secs as $k => $s ) {
				if ( ( $s['cat'][0] ?? '' ) === get_queried_object()->taxonomy ) {
					$key = $k;
				}
			}
		}
		if ( $key ) {
			$add( $key, 'إدارة ' . $secs[ $key ]['plural'] );
			$out[] = array( $secs[ $key ]['add'], tawhed_screen_url( $key, 'editor' ), 'ti-plus' );
		}
	}
	return $out;
}

// The current page's editors travel with the page area (nav.js swaps it), so the bar always shows the right ones.
add_action(
	'tawhed_page_start',
	function () {
		if ( ! tawhed_bar_on() ) {
			return;
		}
		echo '<template id="tabCtx">';
		foreach ( tawhed_bar_links() as $l ) {
			echo '<a href="' . esc_url( $l[1] ) . '"><i class="ti ' . esc_attr( $l[2] ) . '"></i>' . esc_html( $l[0] ) . '</a>';
		}
		echo '</template>';
	}
);

add_action(
	'wp_body_open',
	function () {
		if ( ! tawhed_bar_on() ) {
			return;
		}
		$user = wp_get_current_user();
		echo '<div class="tab-bar" dir="rtl"><a class="tab-home" href="' . esc_url( admin_url() ) . '"><i class="ti ti-layout-dashboard"></i>لوحة التحكم</a>' . tawhed_update_button( 'tab-home' ) . '<span class="tab-ctx" id="tabCtxOut"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<details class="tab-dd"><summary><i class="ti ti-plus"></i>جديد</summary><div>';
		foreach ( tawhed_sections() as $key => $s ) {
			echo '<a href="' . esc_url( tawhed_screen_url( $key, 'editor' ) ) . '"><i class="ti ' . esc_attr( $s['ti'] ) . '"></i>' . esc_html( $s['add'] ) . '</a>';
		}
		echo '</div></details><span class="tab-me">' . get_avatar( $user->ID, 22 ) . '<b>' . esc_html( $user->display_name ) . '</b></span>';
		echo '<a class="tab-out" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '" title="خروج"><i class="ti ti-logout"></i><span>خروج</span></a></div>';
		echo "<script>(function(){function f(){var t=document.getElementById('tabCtx'),o=document.getElementById('tabCtxOut');if(o)o.innerHTML=t?t.innerHTML:'';}document.addEventListener('DOMContentLoaded',f);addEventListener('tawhed:enter',f);document.addEventListener('click',function(e){document.querySelectorAll('.tab-dd[open]').forEach(function(d){if(!d.contains(e.target))d.removeAttribute('open');});});})();</script>";
	}
);

/**
 * An editor opened on an existing item says «تعديل …», not its menu name «إضافة …» (owner, 13 Dec 2026: the top bar said
 * «إضافة مادة صوتية» above «تعديل مادة صوتية»). The browser tab too.
 */
function tawhed_shell_title( $title ) {
	$page = sanitize_key( (string) ( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only reads
	if ( ! empty( $_GET['post'] ) && preg_match( '/^tawhed-[a-z]+-editor$/', $page ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$title = preg_replace( '/^إضافة\s+/u', 'تعديل ', (string) $title );
	}
	return $title;
}
add_filter( 'admin_title', fn( $t ) => tawhed_shell_title( $t ) );
