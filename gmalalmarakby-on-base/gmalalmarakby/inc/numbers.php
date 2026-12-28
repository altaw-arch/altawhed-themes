<?php
/**
 * «أرقام العرض» (owner, 16 Dec 2026): numbers that were written in the templates, now set in the dashboard. Each
 * default is the number the site used before, so nothing changes until the owner saves another.
 *
 * Saved in the option tawhed_numbers. The pages read them with tawhed_num(), their scripts from window.TAWHED_NUM (header.php).
 * Screen: «واجهة الموقع ← أرقام العرض» (assets/admin/manage-numbers.js). REST: POST tawhed/v1/numbers.
 */

defined( 'ABSPATH' ) || exit;

/** key => [label, default, min, max, group]; from 0 to 1 is a yes/no box. */
function tawhed_number_fields() {
	return array(
		'new_days'     => array( 'مدة شارة «جديد» بالأيام', 7, 1, 60, 'جديد' ),
		'new_count'    => array( 'عدد المواد التي تحمل «جديد» في كل قسم', 10, 1, 50, 'جديد' ),
		'page_video'   => array( 'المرئيات في كل دفعة', 24, 6, 96, 'صفحات الأقسام' ),
		'page_audio'   => array( 'الصوتيات في كل دفعة', 40, 6, 96, 'صفحات الأقسام' ),
		'page_book'    => array( 'الكتب في كل دفعة', 24, 6, 96, 'صفحات الأقسام' ),
		'page_consult' => array( 'الاستشارات في كل دفعة', 20, 6, 96, 'صفحات الأقسام' ),
		'view_on'      => array( 'إظهار عدد المشاهدات والاستماع في البطاقات والصفحات', 1, 0, 1, 'المشاهدات' ), // inc/front/views.php
		'view_min'     => array( 'لا يظهر العدد حتى يبلغ (1: يظهر دائمًا، و«لا مشاهدات» لما لم يُفتح)', 1, 1, 100000, 'المشاهدات' ),
		'ask_daily'    => array( 'أقصى عدد استشارات للزائر في اليوم', 5, 1, 50, 'الاستشارات' ),
		'sug_on'       => array( 'اقتراح مادة للزائر حين يفتح صفحة داخلية (لا يظهر في الرئيسية)', 1, 0, 1, 'الاقتراحات وشريط التثبيت' ), // assets/site/install.js
		'bar_on'       => array( 'إظهار شريط «ثبّت الموقع تطبيقًا» للزائر من الهاتف', 0, 0, 1, 'الاقتراحات وشريط التثبيت' ),
		'bar_delay'    => array( 'ظهور الاقتراح أو الشريط بعد (ثوانٍ)', 3, 1, 60, 'الاقتراحات وشريط التثبيت' ),
		'bar_rest'     => array( 'اختفاء الشريط بعد إغلاقه (ساعات)', 15, 1, 720, 'الاقتراحات وشريط التثبيت' ),
	);
}

/** Every number, saved or default, kept within its limits. */
function tawhed_numbers() {
	static $n = null;
	if ( null === $n ) {
		$saved = (array) get_option( 'tawhed_numbers', array() );
		$n     = array();
		foreach ( tawhed_number_fields() as $k => $f ) {
			$v       = isset( $saved[ $k ] ) ? (int) $saved[ $k ] : $f[1];
			$n[ $k ] = max( $f[2], min( $f[3], $v ) );
		}
	}
	return $n;
}

function tawhed_num( $key ) {
	return (int) ( tawhed_numbers()[ $key ] ?? 0 );
}

function tawhed_manage_data_numbers() {
	return array( 'fields' => tawhed_number_fields(), 'values' => tawhed_numbers() );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/numbers',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $r ) {
					$in  = (array) $r['values'];
					$out = array();
					foreach ( tawhed_number_fields() as $k => $f ) {
						$v         = isset( $in[ $k ] ) ? (int) $in[ $k ] : $f[1];
						$out[ $k ] = max( $f[2], min( $f[3], $v ) );
					}
					update_option( 'tawhed_numbers', $out );
					if ( function_exists( 'tawhed_front_invalidate' ) ) {
						tawhed_front_invalidate();
					}
					return array( 'ok' => true, 'values' => $out );
				},
			)
		);
	}
);
