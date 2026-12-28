<?php
/**
 * Updates from GitHub (owner's choice, 12 Dec 2026): the theme updates itself the way a theme from the WordPress directory
 * does, from the releases of one fixed repository.
 *
 * - The releases of TAWHED_UPDATE_REPO are read twice a day (WordPress's own update check, kept 6 hours here), and at once
 *   when GitHub calls this site's «update-ping» address on a new release. A release holding «gmalalmarakby-<version>.zip»
 *   and its signature «….zip.sig», newer than this theme, is
 *   offered in «التحديثات» and on the themes screen, and installed by WordPress's own updater (by hand, or by itself where
 *   the theme's automatic updates are on). Drafts, pre-releases and unsigned files are never offered.
 * - Before it is installed, the file is downloaded here and checked twice:
 *   1. its SHA-256 against the digest GitHub gives for it (the file is the one in the repository);
 *   2. the release signature, made with the owner's private key that never leaves the owner's computer, against the public
 *      key TAWHED_UPDATE_KEY written here. The signed text names this theme, the version and the file's SHA-256, so neither
 *      a file put up by someone else who got into the GitHub account, nor an older signed file renamed as a newer one, nor
 *      the other theme's file, is accepted.
 *   A file that fails either check, or does not come from the repository's own release address, is refused.
 * - The current version is kept in «نسخ القالب» before it is replaced (inc/admin/manage-versions.php), so it can be
 *   switched back to.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_UPDATE_REPO = 'altaw-arch/altawhed-themes';
const TAWHED_UPDATE_KEY  = 'xxo7uPtMAZTzdFvYv4e6wMv9d/VBXSSMp2bIjf1bffY='; // Ed25519 public key of the release signatures

/**
 * This theme's name in the repository: the start of its release files' names, and what a signature signs. Written here, not
 * read from the folder: put in a folder named after another of the family's themes (sheikh_altawhed), it would otherwise
 * take that theme's releases for its own.
 */
function tawhed_update_slug() {
	return 'gmalalmarakby';
}

/** Installed in a folder of another name (a copy kept beside the theme): it asks for no updates, and none is put over it. */
function tawhed_update_own_folder() {
	return tawhed_update_slug() === basename( TAWHED_DIR );
}

/** The text a release signature signs: the theme, the version and the file's SHA-256 (hex). */
function tawhed_update_signed_text( $version, $sha256 ) {
	return "tawhed-release\n" . tawhed_update_slug() . "\n" . $version . "\n" . strtolower( $sha256 );
}

/**
 * The newest signed release file of this theme: { version, package, sig, digest, url, notes } or null. Kept 6 hours;
 * $fresh asks GitHub again («تحقق مرة أخرى» in «التحديثات», or GitHub's call on a new release).
 */
function tawhed_update_latest( $fresh = false ) {
	$key  = 'tawhed_update_latest_' . tawhed_update_slug(); // per theme: site transients are shared by a network's sites
	$have = get_site_transient( $key );
	if ( ! $fresh && is_array( $have ) ) {
		return $have['rel'] ?: null;
	}
	$api  = 'https://api.github.com/repos/' . TAWHED_UPDATE_REPO;
	$args = array(
		'timeout' => 10,
		'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'tawhed-theme-updater' ),
	);
	$fail = function () use ( $key, $have ) {
		set_site_transient( $key, array( 'rel' => is_array( $have ) ? $have['rel'] : null ), HOUR_IN_SECONDS ); // asked again in an hour
		return is_array( $have ) ? ( $have['rel'] ?: null ) : null;
	};
	// This theme's own tags, all in one answer (15 Dec 2026): the list of releases came 30 at a time and not newest first,
	// so once the other themes had 30 releases this theme's were no longer in it and its site saw no update.
	$res = wp_safe_remote_get( $api . '/git/matching-refs/tags/' . rawurlencode( tawhed_update_slug() . '-' ), $args );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return $fail();
	}
	$vers = array();
	$tre  = '#^refs/tags/' . preg_quote( tawhed_update_slug(), '#' ) . '-(\d+\.\d+\.\d+)$#';
	foreach ( (array) json_decode( (string) wp_remote_retrieve_body( $res ), true ) as $ref ) {
		if ( is_array( $ref ) && preg_match( $tre, (string) ( $ref['ref'] ?? '' ), $m ) ) {
			$vers[] = $m[1];
		}
	}
	usort( $vers, fn( $a, $b ) => version_compare( $b, $a ) );
	$best = null;
	$re   = '/^' . preg_quote( tawhed_update_slug(), '/' ) . '-(\d+\.\d+\.\d+)\.zip$/';
	// The newest tag's release; an older one only when that one is not ready (a draft, or its files not there yet).
	foreach ( array_slice( $vers, 0, 3 ) as $v ) {
		if ( $best ) {
			break;
		}
		$res = wp_safe_remote_get( $api . '/releases/tags/' . rawurlencode( tawhed_update_slug() . '-' . $v ), $args );
		$r   = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( is_wp_error( $res ) || ( 200 !== (int) wp_remote_retrieve_response_code( $res ) && 404 !== (int) wp_remote_retrieve_response_code( $res ) ) ) {
			return $fail();
		}
		if ( ! is_array( $r ) || empty( $r['tag_name'] ) || ! empty( $r['draft'] ) || ! empty( $r['prerelease'] ) ) {
			continue;
		}
		$files = array();
		foreach ( (array) ( $r['assets'] ?? array() ) as $a ) {
			if ( is_array( $a ) && isset( $a['name'] ) ) {
				$files[ (string) $a['name'] ] = $a;
			}
		}
		foreach ( $files as $name => $a ) {
			if ( ! preg_match( $re, $name, $m ) || empty( $files[ $name . '.sig' ] ) ) {
				continue; // not this theme's file, or not signed
			}
			if ( $best && version_compare( $m[1], $best['version'], '<=' ) ) {
				continue;
			}
			$cand = array(
				'version' => $m[1],
				'package' => (string) ( $a['browser_download_url'] ?? '' ),
				'sig'     => (string) ( $files[ $name . '.sig' ]['browser_download_url'] ?? '' ),
				'digest'  => strtolower( (string) ( $a['digest'] ?? '' ) ),
				'url'     => esc_url_raw( (string) ( $r['html_url'] ?? '' ) ),
				'notes'   => wp_strip_all_tags( (string) ( $r['body'] ?? '' ) ),
			);
			if ( tawhed_update_package_ok( $cand['package'], $cand['version'] ) && tawhed_update_package_ok( $cand['sig'], $cand['version'], '.sig' ) ) {
				$best = $cand;
			}
		}
	}
	set_site_transient( $key, array( 'rel' => $best ), 6 * HOUR_IN_SECONDS );
	return $best;
}

/** The release file's address is the repository's own one for this theme and version, and nothing else. */
function tawhed_update_package_ok( $url, $version, $ext = '' ) {
	$want = 'https://github.com/' . TAWHED_UPDATE_REPO . '/releases/download/';
	$name = '/' . tawhed_update_slug() . '-' . $version . '.zip' . $ext;
	return 0 === strpos( (string) $url, $want ) && substr( (string) $url, -strlen( $name ) ) === $name;
}

/** Is the release signature right for this file? */
function tawhed_update_sig_ok( $sig_b64, $version, $sha256 ) {
	$sig = base64_decode( trim( (string) $sig_b64 ), true );
	if ( false === $sig || 64 !== strlen( $sig ) ) {
		return false;
	}
	try {
		return sodium_crypto_sign_verify_detached( $sig, tawhed_update_signed_text( $version, $sha256 ), base64_decode( TAWHED_UPDATE_KEY ) );
	} catch ( Throwable $e ) {
		return false;
	}
}

// WordPress's update check: a newer release is offered as this theme's update.
add_filter(
	'pre_set_site_transient_update_themes',
	function ( $t ) {
		if ( ! is_object( $t ) || ! tawhed_update_own_folder() ) {
			return $t;
		}
		$fresh = is_admin() && ! empty( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification -- «تحقق مرة أخرى»: only reads
		$rel   = tawhed_update_latest( $fresh );
		$slug  = tawhed_update_slug();
		$item  = array( 'theme' => $slug, 'new_version' => $rel['version'] ?? TAWHED_VERSION, 'url' => $rel['url'] ?? 'https://github.com/' . TAWHED_UPDATE_REPO . '/releases', 'package' => $rel['package'] ?? '', 'requires' => (string) wp_get_theme( $slug )->get( 'RequiresWP' ), 'requires_php' => (string) wp_get_theme( $slug )->get( 'RequiresPHP' ) ); // this theme's own minimums (style.css)
		if ( $rel && version_compare( $rel['version'], TAWHED_VERSION, '>' ) ) {
			$t->response[ $slug ] = $item;
			unset( $t->no_update[ $slug ] );
		} else {
			unset( $t->response[ $slug ] );
			$t->no_update[ $slug ] = $item; // known: the themes screen offers its automatic updates
		}
		return $t;
	}
);

// Before WordPress installs it: the file is downloaded here and checked; WordPress then installs the checked copy.
add_filter(
	'upgrader_pre_download',
	function ( $reply, $package, $upgrader, $extra = array() ) {
		$slug = tawhed_update_slug();
		$for  = (array) ( $extra['theme'] ?? array() );
		if ( false !== $reply || ( ! in_array( $slug, $for, true ) && ( $extra['theme'] ?? '' ) !== $slug ) ) {
			return $reply;
		}
		$rel = tawhed_update_latest();
		if ( $rel && $package !== $rel['package'] && tawhed_update_package_ok( $rel['package'], $rel['version'] ) ) { // a newer one came out since WordPress looked
			delete_site_transient( 'update_themes' );
			return new WP_Error( 'tawhed_update_newer', 'صدر إصدار أحدث من القالب؛ أعد فتح صفحة التحديثات ثم حدّث.' );
		}
		if ( ! $rel || $package !== $rel['package'] || ! tawhed_update_package_ok( $package, $rel['version'] ) || ! tawhed_update_package_ok( $rel['sig'] ?? '', $rel['version'], '.sig' ) ) {
			return new WP_Error( 'tawhed_update_source', 'رُفض التحديث: الملف ليس من مستودع تحديثات القالب.' );
		}
		if ( ! preg_match( '/^sha256:([0-9a-f]{64})$/', $rel['digest'], $d ) ) {
			return new WP_Error( 'tawhed_update_digest', 'رُفض التحديث: لا توجد بصمة للملف في GitHub للتحقق منه.' );
		}
		$get = array( 'timeout' => 120, 'redirection' => 5, 'headers' => array( 'User-Agent' => 'tawhed-theme-updater' ) );
		$res = wp_safe_remote_get( $package, $get + array( 'limit_response_size' => 60 * MB_IN_BYTES ) );
		$sig = wp_safe_remote_get( $rel['sig'], $get + array( 'limit_response_size' => 1024 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) || is_wp_error( $sig ) || 200 !== (int) wp_remote_retrieve_response_code( $sig ) ) {
			return new WP_Error( 'tawhed_update_download', 'تعذّر تنزيل التحديث من GitHub؛ أعد المحاولة لاحقًا.' );
		}
		$body = (string) wp_remote_retrieve_body( $res );
		$hash = hash( 'sha256', $body );
		if ( ! hash_equals( $d[1], $hash ) ) {
			return new WP_Error( 'tawhed_update_digest', 'رُفض التحديث: بصمة الملف لا تطابق بصمته في GitHub.' );
		}
		if ( ! tawhed_update_sig_ok( wp_remote_retrieve_body( $sig ), $rel['version'], $hash ) ) {
			return new WP_Error( 'tawhed_update_sig', 'رُفض التحديث: توقيع الإصدار غير صحيح؛ لم يوقّعه صاحب القالب.' );
		}
		$tmp = wp_tempnam( $slug . '-' . $rel['version'] . '.zip' );
		if ( ! $tmp || false === file_put_contents( $tmp, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return new WP_Error( 'tawhed_update_tmp', 'تعذّر حفظ التحديث مؤقتًا على الخادم.' );
		}
		return $tmp;
	},
	10,
	4
);

/* ------------------------------------------------------------------ at once on a new release */

/**
 * POST /wp-json/tawhed/v1/update-ping: GitHub calls it when a release is published (a webhook of the repository). It takes
 * nothing from the call: it only has this site ask the fixed repository again, a moment later, so whoever calls it can do
 * no more than that, and at most once in 5 minutes (GitHub's 60 questions an hour for the server stay untouched).
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/update-ping',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					$gap = 'tawhed_update_ping_' . tawhed_update_slug();
					if ( get_site_transient( $gap ) ) {
						// Within 5 minutes of the last one: not dropped (it may be GitHub's own call, after someone else's), but
						// done once at the end of the 5 minutes.
						if ( ! wp_next_scheduled( 'tawhed_update_ping_run', array( 'again' ) ) ) {
							// Its own event (WordPress keeps one event of a name in 10 minutes): a release whose file came after the
							// first look is not left to the 6-hour check (review).
							wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'tawhed_update_ping_run', array( 'again' ) );
						}
						return new WP_REST_Response( array( 'queued' => 'later' ), 202 );
					}
					set_site_transient( $gap, 1, 5 * MINUTE_IN_SECONDS );
					// 90 seconds later, not at once (12 Dec 2026): GitHub calls as a release is being made, before its file is
					// listed, and its answers are kept a minute; asked at once, the site found nothing new.
					if ( ! wp_next_scheduled( 'tawhed_update_ping_run' ) ) {
						wp_schedule_single_event( time() + 90, 'tawhed_update_ping_run' );
					}
					spawn_cron();
					return new WP_REST_Response( array( 'queued' => true ), 202 );
				},
			)
		);
	}
);

/**
 * The check GitHub's call asks for: a fresh look at this repository only, and, where the theme updates itself, the install
 * right after. WordPress's own list of theme updates is written again (so this theme's line in it is refreshed), not thrown
 * away: that would have it ask wordpress.org again too, as often as the call came.
 */
function tawhed_update_ping_run() {
	delete_site_transient( 'tawhed_update_latest_' . tawhed_update_slug() );
	$t = get_site_transient( 'update_themes' );
	if ( is_object( $t ) ) {
		set_site_transient( 'update_themes', $t ); // runs the filter above, which asks the repository afresh
	} else {
		wp_update_themes(); // no list yet: WordPress's own first check
	}
	require_once ABSPATH . 'wp-admin/includes/update.php'; // wp_is_auto_update_enabled_for_type() (not loaded in a cron run)
	$t    = get_site_transient( 'update_themes' );
	$slug = tawhed_update_slug();
	$auto = in_array( $slug, (array) get_site_option( 'auto_update_themes', array() ), true ) && wp_is_auto_update_enabled_for_type( 'theme' );
	if ( $auto && is_object( $t ) && isset( $t->response[ $slug ] ) ) {
		// WordPress's own automatic update, now instead of at its twice-daily time (a second one within 10 minutes is ignored).
		wp_schedule_single_event( time() + 30, 'wp_maybe_auto_update' );
	}
}
add_action( 'tawhed_update_ping_run', 'tawhed_update_ping_run' );

/* ------------------------------------------------------------------ «تحديث جديد» alerts (owner's request, 12 Dec 2026) */

/**
 * A newer version of this theme waiting to be installed, for someone who can install it: [ version, one-click update
 * address, release page, will it install by itself ] or null. Read from WordPress's own list of updates (refreshed twice a
 * day, and at once on GitHub's call), so it costs nothing on a page view.
 */
function tawhed_update_waiting() {
	if ( ! is_user_logged_in() || ! current_user_can( 'update_themes' ) ) {
		return null;
	}
	$t    = get_site_transient( 'update_themes' );
	$slug = tawhed_update_slug();
	$r    = is_object( $t ) ? ( $t->response[ $slug ] ?? null ) : null;
	if ( ! is_array( $r ) || empty( $r['new_version'] ) || ! version_compare( (string) $r['new_version'], TAWHED_VERSION, '>' ) ) {
		return null;
	}
	// Only when automatic updates are on for the site's themes too (review: it said «سيُثبَّت تلقائيًا» when they were off).
	$auto = in_array( $slug, (array) get_site_option( 'auto_update_themes', array() ), true )
		&& ( ! function_exists( 'wp_is_auto_update_enabled_for_type' ) || wp_is_auto_update_enabled_for_type( 'theme' ) )
		&& ! ( defined( 'AUTOMATIC_UPDATER_DISABLED' ) && AUTOMATIC_UPDATER_DISABLED );
	return array(
		(string) $r['new_version'],
		wp_nonce_url( self_admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( $slug ) ), 'upgrade-theme_' . $slug ), // WordPress's own one-click update
		(string) ( $r['url'] ?? '' ),
		$auto,
	);
}

/** Before the update: asked in the dashboard's own window, or the browser's where its scripts are not loaded. */
function tawhed_update_ask( $version ) {
	$q = wp_json_encode( 'تحديث القالب إلى ' . $version . ' الآن؟', JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG );
	return 'if(!window.TawhedAdmin||!TawhedAdmin.ask)return confirm(' . $q . ');var a=this;TawhedAdmin.ask({title:' . $q . ",icon:'ti-refresh',ok:'تحديث'}).then(function(y){if(y)location.href=a.href});return false";
}

/** The red button for a bar: '' when nothing waits. $class: the bar's own button class. */
function tawhed_update_button( $class ) {
	$w = tawhed_update_waiting();
	if ( ! $w ) {
		return '';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $w[1] ) . '" style="background:#C62828;color:#fff;border-color:#C62828" title="' . esc_attr( 'إصدار جديد من القالب: ' . $w[0] . ( $w[3] ? ' (سيُثبَّت تلقائيًا، أو اضغط للتحديث الآن)' : ' (اضغط للتحديث)' ) ) . '" onclick="' . esc_attr( tawhed_update_ask( $w[0] ) ) . '"><i class="ti ti-refresh-alert"></i><span>تحديث القالب ' . esc_html( $w[0] ) . '</span></a>';
}

/** The note on the dashboard's home: '' when nothing waits. */
function tawhed_update_note() {
	$w = tawhed_update_waiting();
	if ( ! $w ) {
		return '';
	}
	$news = $w[2] ? ' <a href="' . esc_url( $w[2] ) . '" target="_blank" rel="noopener">ما الجديد</a> ·' : '';
	return '<div class="tdb-note" style="border-color:#C62828;background:#fdecea;color:#7f1d1d"><i class="ti ti-refresh-alert"></i><span><b>إصدار جديد من القالب: ' . esc_html( $w[0] ) . '</b> (المثبّت ' . esc_html( TAWHED_VERSION ) . '). '
		. ( $w[3] ? 'سيُثبَّت تلقائيًا خلال ساعات.' : 'التحديث التلقائي غير مفعّل.' ) . $news
		. ' <a href="' . esc_url( $w[1] ) . '" onclick="' . esc_attr( tawhed_update_ask( $w[0] ) ) . '"><b>حدّث الآن</b></a></span></div>';
}
