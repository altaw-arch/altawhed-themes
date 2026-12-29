<?php
/**
 * Plugin Name: Tawhed theme recovery
 * Description: «إن تعطّل الموقع بعد تحديث»: /?tawhed-recover=1 lets an administrator put back a saved version of the theme, even when the theme itself stops the site with a fatal error. Installed and kept up to date by the theme (inc/admin/manage-versions.php); it does nothing on any other request.
 * Version: 2
 *
 * How it works without the theme: on a recovery request (the link itself, or the login form that leads back to it) the
 * active theme is not loaded at all, so its errors cannot stop the page. The page then lists the versions the theme
 * saved in uploads/tawhed-theme-versions and puts the chosen one in place of the theme's files.
 * Only a signed-in user who can update themes sees it; restoring needs a nonce.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_RECOVER_RE = '/^([0-9A-Za-z._]{1,40})-(\d{14})-[a-z0-9]{16}\.zip$/';

/** Is this request part of the recovery (the page, or signing in on the way to it)? */
function tawhed_recover_request() {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	$script = (string) ( $_SERVER['SCRIPT_NAME'] ?? '' );
	// Never with the Customizer or anywhere in the dashboard: there WordPress would see the missing theme and switch the
	// site to its default theme for good (validate_current_theme), before this page could check who is asking.
	foreach ( array( 'wp_customize', 'customize_changeset_uuid', 'customize_theme', 'customize_messenger_channel', 'customized' ) as $k ) {
		if ( isset( $_REQUEST[ $k ] ) ) {
			return false;
		}
	}
	if ( false !== strpos( $script, '/wp-admin/' ) || ( defined( 'WP_ADMIN' ) && WP_ADMIN ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	$login = false !== strpos( $script, 'wp-login.php' );
	if ( isset( $_GET['tawhed-recover'] ) ) {
		return ! $login; // the page itself: on the site's front (index.php)
	}
	$to = (string) ( $_REQUEST['redirect_to'] ?? '' );
	return $login && false !== strpos( $to, 'tawhed-recover=1' ); // signing in on the way to it
	// phpcs:enable
}

if ( tawhed_recover_request() ) {
	// The theme is left out of this request: an invalid name makes WordPress load no theme functions at all.
	add_filter( 'template', fn() => 'tawhed-recovery-no-theme', 1000 );
	add_filter( 'stylesheet', fn() => 'tawhed-recovery-no-theme', 1000 );
	// And WordPress must never take that name for a broken active theme and switch the site away from it.
	add_filter( 'validate_current_theme', '__return_false', 1000 );
	add_action( 'init', 'tawhed_recover_page', 0 );
}

/*
 * When the site stops with a fatal error (most often a new version of the theme), WordPress's own error page
 * («حدث خطأ فادح في هذا الموقع») offers the recovery link to whoever can fix it: one click to put back an earlier
 * version (owner's request, 11 Dec 2026). Visitors see WordPress's usual page. This file is outside the theme, so it is
 * still here when the theme is what broke.
 */
add_filter(
	'wp_php_error_message',
	function ( $message ) {
		try {
			if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() || ! current_user_can( 'update_themes' ) ) {
				return $message;
			}
			$url = add_query_arg( 'tawhed-recover', '1', home_url( '/' ) );
			return $message . '<div dir="rtl" style="margin:18px 0 0;padding:14px 16px;border-radius:10px;background:#e7f5ec;border:1px solid #bfe1cc;font:15px/1.8 Tahoma,Arial,sans-serif;text-align:right">'
				. '<b style="color:#1f6b45">إصلاح فوري</b><br>إن ظهر هذا بعد تحديث القالب، فارجع إلى نسخة سابقة منه بضغطة واحدة؛ المحتوى والإعدادات لا تتغير:<br>'
				. '<a href="' . esc_url( $url ) . '" style="display:inline-block;margin-top:8px;padding:7px 16px;border-radius:9px;background:#1f6b45;color:#fff;text-decoration:none;font-weight:700">استعادة نسخة سابقة من القالب</a>'
				. '<div style="margin-top:6px;color:#555;font-size:13px" dir="ltr">' . esc_html( $url ) . '</div></div>';
		} catch ( Throwable $e ) {
			return $message;
		}
	}
);

/** The theme's own folder (the real one, from the database, not the filtered name above). */
function tawhed_recover_theme_dir() {
	$name = preg_replace( '/[^A-Za-z0-9._-]/', '', (string) get_option( 'template' ) ); // 'template': with a child theme active, this theme and not the child
	return '' !== $name ? wp_normalize_path( get_theme_root( $name ) . '/' . $name ) : '';
}

function tawhed_recover_versions_dir() {
	return trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'tawhed-theme-versions';
}

/** The saved versions, newest first: [file, version, saved]. */
function tawhed_recover_list() {
	$out = array();
	foreach ( (array) glob( tawhed_recover_versions_dir() . '/*.zip' ) as $path ) {
		$file = basename( (string) $path );
		if ( preg_match( TAWHED_RECOVER_RE, $file, $m ) ) {
			$out[] = array( 'file' => $file, 'version' => $m[1], 'saved' => (int) strtotime( substr( $m[2], 0, 8 ) . 'T' . substr( $m[2], 8 ) . 'Z' ) );
		}
	}
	usort( $out, fn( $a, $b ) => $b['saved'] <=> $a['saved'] );
	return $out;
}

function tawhed_recover_rmdir( $dir ) {
	if ( ! is_dir( $dir ) || is_link( $dir ) ) {
		return @unlink( $dir ); // phpcs:ignore
	}
	foreach ( (array) scandir( $dir ) as $f ) {
		if ( '.' !== $f && '..' !== $f ) {
			tawhed_recover_rmdir( $dir . '/' . $f );
		}
	}
	return @rmdir( $dir ); // phpcs:ignore
}

/**
 * Puts the saved version $file in place of the theme's files. → true or an error message.
 * Unzip aside → check it is this theme → move the current folder aside → move the version in → remove the old folder
 * (or put it back if anything failed).
 */
function tawhed_recover_restore( $file ) {
	$target = tawhed_recover_theme_dir();
	$zip    = tawhed_recover_versions_dir() . '/' . $file;
	// The theme's folder may be missing (an update cut short): the version is then put in its place all the same.
	if ( ! $target || ! is_dir( dirname( $target ) ) || ! preg_match( TAWHED_RECOVER_RE, $file ) || ! is_file( $zip ) ) {
		return 'النسخة غير موجودة.';
	}
	if ( ! class_exists( 'ZipArchive' ) ) {
		return 'الخادم لا يدعم فك الملفات المضغوطة (ZipArchive).';
	}
	$tmp = dirname( $target ) . '/.tawhed-recover-' . wp_generate_password( 10, false );
	$z   = new ZipArchive();
	if ( true !== $z->open( $zip ) ) {
		return 'تعذّر فتح الملف المضغوط.';
	}
	// No entry may leave the temporary folder.
	for ( $i = 0; $i < $z->numFiles; $i++ ) {
		$n = (string) $z->getNameIndex( $i );
		if ( '' === $n || '/' === $n[0] || false !== strpos( $n, '..' ) || false !== strpos( $n, ':' ) ) {
			$z->close();
			return 'الملف المضغوط غير سليم.';
		}
	}
	if ( ! wp_mkdir_p( $tmp ) || ! $z->extractTo( $tmp ) ) {
		$z->close();
		tawhed_recover_rmdir( $tmp );
		return 'تعذّر فك الملف المضغوط (مساحة أو صلاحيات).';
	}
	$z->close();
	$dirs = glob( $tmp . '/*', GLOB_ONLYDIR );
	$src  = is_array( $dirs ) && 1 === count( $dirs ) ? $dirs[0] : '';
	// The theme's name: from the name the theme recorded when it installed this file (tawhed_recover_install), so a
	// damaged or missing style.css does not stop the recovery; else from the folder's own style.css.
	$want = (string) get_option( 'tawhed_recover_theme', '' );
	if ( '' === $want && is_file( $target . '/style.css' ) ) {
		$want = get_file_data( $target . '/style.css', array( 'n' => 'Theme Name' ) )['n'];
	}
	$got = $src && is_file( $src . '/style.css' ) ? get_file_data( $src . '/style.css', array( 'n' => 'Theme Name' ) )['n'] : '';
	if ( ! $src || ! is_file( $src . '/functions.php' ) || '' === $got || '' === $want || $got !== $want ) {
		tawhed_recover_rmdir( $tmp );
		return 'الملف المضغوط لا يحتوي على هذا القالب.';
	}
	$aside = '';
	if ( is_dir( $target ) ) {
		$aside = $target . '-broken-' . time();
		if ( ! @rename( $target, $aside ) ) { // phpcs:ignore
			tawhed_recover_rmdir( $tmp );
			return 'تعذّر نقل الملفات الحالية (صلاحيات المجلد). لم يتغير شيء.';
		}
	}
	if ( ! @rename( $src, $target ) ) { // phpcs:ignore
		if ( $aside ) {
			@rename( $aside, $target ); // phpcs:ignore
		}
		tawhed_recover_rmdir( $tmp );
		return 'تعذّر وضع ملفات النسخة. أُعيدت الملفات السابقة كما كانت.';
	}
	if ( $aside ) {
		tawhed_recover_rmdir( $aside );
	}
	tawhed_recover_rmdir( $tmp );
	if ( function_exists( 'opcache_reset' ) ) {
		opcache_reset();
	}
	return true;
}

/** The recovery page. */
function tawhed_recover_page() {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
	if ( ! isset( $_GET['tawhed-recover'] ) ) {
		return; // the login form on the way here: WordPress shows it
	}
	$self = add_query_arg( 'tawhed-recover', '1', home_url( '/' ) );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( $self ) );
		exit;
	}
	nocache_headers();
	send_frame_options_header();
	header( 'X-Robots-Tag: noindex' );
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( 'هذه الصفحة لمدير الموقع فقط.', 'استعادة القالب', array( 'response' => 403 ) );
	}
	$msg = '';
	$ok  = false;
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		$file = basename( (string) wp_unslash( $_POST['file'] ?? '' ) );
		if ( ! wp_verify_nonce( (string) ( $_POST['_wpnonce'] ?? '' ), 'tawhed_recover_' . $file ) ) {
			$msg = 'انتهت صلاحية الصفحة؛ أعد فتحها وحاول مرة أخرى.';
		} else {
			$r   = tawhed_recover_restore( $file );
			$ok  = true === $r;
			$msg = $ok ? 'تمت الاستعادة. افتح الموقع للتأكد أنه يعمل.' : $r;
		}
	}
	// phpcs:enable
	$theme = tawhed_recover_theme_dir();
	$cur   = $theme && is_file( $theme . '/style.css' ) ? get_file_data( $theme . '/style.css', array( 'v' => 'Version' ) )['v'] : '';
	$list  = tawhed_recover_list();
	$off   = (float) get_option( 'gmt_offset' ) * 3600;
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>استعادة القالب</title>
<style>
body{font:15px/1.8 system-ui,Tahoma,sans-serif;background:#f4f5f7;color:#1f2328;margin:0;padding:30px 14px}
.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #e3e5e8;border-radius:14px;padding:22px 24px}
h1{font-size:22px;margin:0 0 6px}p{margin:6px 0}.muted{color:#5b6470;font-size:13px}
.msg{padding:10px 14px;border-radius:10px;margin:14px 0;font-weight:600}.ok{background:#e7f5ec;color:#1f6b45}.bad{background:#fdecec;color:#b3261e}
.v{display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid #e3e5e8;border-radius:10px;padding:10px 14px;margin:10px 0}
button{font:inherit;font-weight:700;border:0;border-radius:9px;padding:7px 16px;background:#1f6b45;color:#fff;cursor:pointer}
a{color:#1f6b45}
</style></head><body><div class="box">
<h1>استعادة القالب</h1>
<p>اختر نسخة سابقة لتحل محل ملفات القالب الحالية<?php echo $cur ? ' (الحالية: ' . esc_html( $cur ) . ')' : ''; ?>. المحتوى والإعدادات لا تتأثر.</p>
	<?php if ( $msg ) : ?>
<div class="msg <?php echo $ok ? 'ok' : 'bad'; ?>"><?php echo esc_html( $msg ); ?></div>
	<?php endif; ?>
	<?php if ( ! $list ) : ?>
<p class="msg bad">لا توجد نسخ محفوظة بعد.</p>
		<?php
	else :
		foreach ( $list as $v ) :
			?>
<form class="v" method="post" action="<?php echo esc_url( $self ); ?>">
<div><b>الإصدار <?php echo esc_html( $v['version'] ); ?></b><div class="muted">حُفظت: <?php echo esc_html( gmdate( 'Y/m/d H:i', $v['saved'] + (int) $off ) ); ?></div></div>
<input type="hidden" name="file" value="<?php echo esc_attr( $v['file'] ); ?>"><?php wp_nonce_field( 'tawhed_recover_' . $v['file'] ); ?>
<button type="submit" onclick="return confirm('استبدال ملفات القالب الحالية بهذه النسخة؟')">استعادة</button>
</form>
			<?php
		endforeach;
	endif;
	?>
<p class="muted"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">فتح الموقع</a> · <a href="<?php echo esc_url( admin_url() ); ?>">لوحة التحكم</a></p>
</div></body></html>
	<?php
	exit;
}
