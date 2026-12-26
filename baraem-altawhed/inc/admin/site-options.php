<?php
/**
 * «خيارات الموقع» (إعدادات الموقع → خيارات الموقع, baraem-options): the theme's own options, in the dashboard rather
 * than in WordPress's Customizer: the logo, the home page's welcome, the install button, sharing, and the Google
 * Drive API key (with a button that tries it on one of the site's own Drive items).
 *
 * The values stay theme mods (baraem_opt() reads them, inc/customizer.php holds their defaults).
 * Screen: assets/admin/manage-options.js. REST: baraem/v1/options (save), baraem/v1/drive-test.
 */

defined( 'ABSPATH' ) || exit;

/** Text options: key => [label, input type, hint]. */
function baraem_site_text_options() {
	return array(
		'baraem_hero_title'    => array( 'عنوان الترحيب', 'text', 'أعلى الصفحة الرئيسية.' ),
		'baraem_hero_text'     => array( 'سطر الترحيب', 'textarea', 'تحت عنوان الترحيب.' ),
		'baraem_install_title' => array( 'اسم زر «ثبّت التطبيق»', 'text', 'يقرؤه قارئ الشاشة، ويظهر عند المرور على الزر.' ),
		'baraem_install_text'  => array( 'سطر نافذة التثبيت', 'text', '' ),
		'baraem_share_text'    => array( 'وصف الموقع', 'textarea', 'يظهر عند مشاركة الموقع في مواقع التواصل، وفي أسفل الصفحات.' ),
		'baraem_app_short'        => array( 'اسم التطبيق تحت الأيقونة', 'text', 'على شاشة الجوال. يفضّل ألا يزيد على 12 حرفًا.' ),
		'baraem_app_color'        => array( 'لون شريط الجوال', 'color', '' ),
		'baraem_app_bg'           => array( 'لون شاشة فتح التطبيق', 'color', '' ),
		'baraem_copy'             => array( 'سطر الحقوق', 'text', 'فارغ: «جميع الحقوق محفوظة © السنة» واسم الموقع.' ),
		'baraem_home_heading'     => array( 'عنوان الحلقات في الرئيسية', 'text', '' ),
		'baraem_title_video'      => array( 'عنوان صفحة الحلقات', 'text', '' ),
		'baraem_title_audio'      => array( 'عنوان صفحة الصوتيات', 'text', 'وفي زر الرجوع من الحلقة الصوتية.' ),
		'baraem_title_recitation' => array( 'عنوان صفحة التلاوات', 'text', 'وفي زر الرجوع من التلاوة.' ),
		'baraem_404_title'        => array( 'عنوان صفحة «غير موجودة»', 'text', '' ),
		'baraem_404_text'         => array( 'سطر صفحة «غير موجودة»', 'text', '' ),
		'baraem_new_days'       => array( 'مدة شارة «جديد» على البطاقات (أيام)', 'number', 'المعتاد 7.', 1, 60 ),
		'baraem_new_count'      => array( 'عدد الحلقات التي تحمل «جديد» في كل قسم', 'number', 'المعتاد 10.', 1, 50 ),
		'baraem_feat_new_days'  => array( 'مدة «جديد!» على الحلقة المميزة في الرئيسية (أيام)', 'number', 'المعتاد 14.', 1, 60 ),
		'baraem_home_count'     => array( 'عدد الحلقات في الرئيسية', 'number', 'المعتاد 24.', 6, 60 ),
		'baraem_series_per'     => array( 'حلقات صفحة المسلسل في كل صفحة', 'number', 'المعتاد 48.', 12, 120 ),
		'baraem_install_delay'  => array( 'ظهور زر التثبيت بعد (ثوانٍ)', 'number', 'المعتاد 2.', 1, 60 ),
		'baraem_install_snooze' => array( 'اختفاء زر التثبيت بعد إغلاقه (أيام)', 'number', 'المعتاد 7.', 1, 90 ),
	);
}

function baraem_manage_data_options() {
	$v = array();
	foreach ( array_keys( baraem_site_text_options() ) as $k ) {
		$v[ $k ] = (string) baraem_opt( $k );
	}
	$img = function ( $id ) {
		$id = (int) $id;
		return array( 'id' => $id, 'url' => $id ? (string) wp_get_attachment_image_url( $id, 'medium' ) : '' );
	};
	return array(
		'text'       => baraem_site_text_options(),
		'values'     => $v,
		'installOn'  => (bool) baraem_opt( 'baraem_install_on' ),
		'logo'       => $img( get_theme_mod( 'custom_logo' ) ),
		'logoFile'   => get_template_directory_uri() . '/assets/img/logo.png',
		'share'      => $img( get_theme_mod( 'baraem_share_image' ) ),
		'driveKey'   => (string) baraem_opt( 'baraem_drive_key' ),
		'driveItems' => baraem_drive_item_count(),
		'epThumbs'   => baraem_ep_status(),
		'home'       => home_url( '/' ),
		'pretty'     => baraem_pretty_links(),
		'linksUrl'   => admin_url( 'options-permalink.php' ),
	);
}

/** How many items play from Google Drive. */
function baraem_drive_item_count() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = 'baraem_media_kind' AND meta_value = 'drive'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Tries a Drive API key the way a visitor's browser will use it: the first bytes of one of the site's Drive videos,
 * sent with the site's address as referrer (a key limited to the site's address accepts only that).
 *
 * @return array{ok:bool,message:string}
 */
function baraem_drive_key_test( $key ) {
	$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
	if ( '' === $key ) {
		return array( 'ok' => false, 'message' => 'اكتب المفتاح أولًا.' );
	}
	global $wpdb;
	$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT k.post_id AS id, u.meta_value AS url FROM {$wpdb->postmeta} k
		JOIN {$wpdb->postmeta} u ON u.post_id = k.post_id AND u.meta_key = 'baraem_media_url'
		JOIN {$wpdb->posts} p ON p.ID = k.post_id AND p.post_status = 'publish'
		WHERE k.meta_key = 'baraem_media_kind' AND k.meta_value = 'drive' ORDER BY p.post_date DESC LIMIT 1"
	);
	$id = $row ? baraem_drive_id( (string) $row->url ) : '';
	if ( '' === $id ) {
		return array( 'ok' => false, 'message' => 'لا توجد مادة منشورة من Google Drive لتجربة المفتاح عليها.' );
	}
	$r = wp_remote_get(
		'https://www.googleapis.com/drive/v3/files/' . rawurlencode( $id ) . '?alt=media&supportsAllDrives=true&key=' . rawurlencode( $key ),
		array(
			'timeout'             => 15,
			'headers'             => array( 'Range' => 'bytes=0-1023', 'Referer' => home_url( '/' ) ),
			'limit_response_size' => 2048,
		)
	);
	if ( is_wp_error( $r ) ) {
		return array( 'ok' => false, 'message' => 'تعذّر الاتصال بـ Google: ' . $r->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
	if ( in_array( $code, array( 200, 206 ), true ) && ( 0 === strpos( $type, 'video/' ) || 0 === strpos( $type, 'audio/' ) ) ) {
		return array( 'ok' => true, 'message' => 'المفتاح يعمل: جُرِّب على «' . get_the_title( (int) $row->id ) . '». حلقات Google Drive تُعرض الآن في مشغّل الموقع.' );
	}
	$err    = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	$reason = (string) ( $err['error']['errors'][0]['reason'] ?? '' );
	$msg    = (string) ( $err['error']['message'] ?? '' );
	$why    = array(
		'keyInvalid'                    => 'المفتاح غير صحيح: انسخه من جديد.',
		'badRequest'                    => 'المفتاح غير صحيح: انسخه من جديد.',
		'accessNotConfigured'           => '«Google Drive API» غير مفعّلة في مشروع المفتاح: فعّلها من Library ثم انتظر دقيقة.',
		'SERVICE_DISABLED'              => '«Google Drive API» غير مفعّلة في مشروع المفتاح: فعّلها من Library ثم انتظر دقيقة.',
		'ipRefererBlocked'              => 'قيود المفتاح ترفض هذا الموقع: أضف ' . wp_parse_url( home_url(), PHP_URL_HOST ) . '/* في «Website restrictions».',
		'forbidden'                     => 'Google رفض الطلب: تأكد أن المفتاح مقيّد بـ Google Drive API وبعنوان هذا الموقع.',
		'notFound'                      => 'الملف غير موجود أو غير مشارك «لأي شخص لديه الرابط».',
		'downloadQuotaExceeded'         => 'المفتاح يعمل، لكن هذا الملف تجاوز حد التنزيل اليومي في Google: سيُعرض في مشغّل Drive حتى يُرفع الحد.',
		'cannotDownloadAbusiveFile'     => 'المفتاح يعمل، لكن Google يمنع تنزيل هذا الملف.',
		'dailyLimitExceededUnreg'       => 'المفتاح غير صحيح: انسخه من جديد.',
		'userRateLimitExceeded'         => 'المفتاح يعمل، لكن الطلبات كثيرة الآن: جرّب بعد قليل.',
	);
	if ( isset( $why[ $reason ] ) ) {
		return array( 'ok' => in_array( $reason, array( 'downloadQuotaExceeded', 'cannotDownloadAbusiveFile', 'userRateLimitExceeded' ), true ), 'message' => $why[ $reason ] );
	}
	if ( false !== stripos( $msg, 'referer' ) ) {
		return array( 'ok' => false, 'message' => $why['ipRefererBlocked'] );
	}
	if ( false !== stripos( $msg, 'has not been used' ) || false !== stripos( $msg, 'disabled' ) ) {
		return array( 'ok' => false, 'message' => $why['accessNotConfigured'] );
	}
	return array( 'ok' => false, 'message' => 'Google رفض المفتاح (' . $code . ( $msg ? ': ' . $msg : '' ) . ').' );
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'edit_theme_options' );
		register_rest_route(
			'baraem/v1',
			'/options',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $req ) {
					$v = (array) $req->get_param( 'values' );
					foreach ( baraem_site_text_options() as $k => $f ) {
						if ( array_key_exists( $k, $v ) ) {
							if ( 'number' === $f[1] ) {
								if ( '' === trim( (string) $v[ $k ] ) ) {
									remove_theme_mod( $k ); // emptied: back to the default
								} else {
									set_theme_mod( $k, max( (int) $f[3], min( (int) $f[4], (int) $v[ $k ] ) ) );
								}
								delete_transient( 'baraem_new_ids' ); // the «جديد» list follows the new numbers
								continue;
							}
							if ( 'color' === $f[1] ) {
								$c = sanitize_hex_color( (string) $v[ $k ] );
								$c ? set_theme_mod( $k, strtoupper( $c ) ) : remove_theme_mod( $k );
								continue;
							}
							set_theme_mod( $k, 'textarea' === $f[1] ? sanitize_textarea_field( (string) $v[ $k ] ) : sanitize_text_field( (string) $v[ $k ] ) );
						}
					}
					if ( array_key_exists( 'baraem_install_on', $v ) ) {
						set_theme_mod( 'baraem_install_on', rest_sanitize_boolean( $v['baraem_install_on'] ) );
					}
					foreach ( array( 'custom_logo', 'baraem_share_image' ) as $k ) {
						if ( array_key_exists( $k, $v ) ) {
							$id = absint( $v[ $k ] );
							if ( $id && ! wp_attachment_is_image( $id ) ) {
								return new WP_Error( 'baraem_options', 'الملف المختار ليس صورة.', array( 'status' => 400 ) );
							}
							$id ? set_theme_mod( $k, $id ) : remove_theme_mod( $k );
						}
					}
					$ep = null;
					if ( array_key_exists( 'baraem_ep_thumbs_folder', $v ) ) {
						$raw = trim( sanitize_text_field( (string) $v['baraem_ep_thumbs_folder'] ) );
						if ( '' !== $raw && '' === baraem_ep_folder( $raw ) ) {
							return new WP_Error( 'baraem_options', 'رابط مجلد صور الحلقات غير صالح: الصق رابط المجلد من Google Drive.', array( 'status' => 400 ) );
						}
						$changed = baraem_ep_folder( $raw ) !== baraem_ep_folder();
						'' === $raw ? remove_theme_mod( 'baraem_ep_thumbs_folder' ) : set_theme_mod( 'baraem_ep_thumbs_folder', $raw );
						if ( $changed ) {
							$n  = baraem_ep_refresh(); // read the new folder now, so the answer can say how many pictures it has
							$ep = is_wp_error( $n ) ? array( 'error' => $n->get_error_message() ) : baraem_ep_status();
							if ( '' === $raw ) {
								baraem_ep_flush_series_images();
							}
						}
					}
					if ( array_key_exists( 'baraem_drive_key', $v ) ) {
						set_theme_mod( 'baraem_drive_key', preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v['baraem_drive_key'] ) );
					}
					baraem_front_invalidate(); // the home page and the pictures' uses are kept by copy
					return rest_ensure_response( array( 'saved' => true, 'epThumbs' => $ep ) );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/drive-test',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'args'                => array( 'key' => array( 'type' => 'string', 'default' => '' ) ),
				'callback'            => fn( WP_REST_Request $req ) => rest_ensure_response( baraem_drive_key_test( $req['key'] ) ),
			)
		);
	}
);
