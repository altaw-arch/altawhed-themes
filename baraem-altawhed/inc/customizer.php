<?php
/**
 * Customizer options.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default texts.
 *
 * @return array
 */
function baraem_defaults() {
	return array(
		'baraem_hero_title'    => 'مرحبًا بك :)',
		'baraem_hero_text'     => '', // shown under the welcome title when written (empty: nothing, as before)
		'baraem_install_title' => 'ثبّت التطبيق على جهازك',
		'baraem_install_text'  => '', // shown under the install button when written
		// Words and colours of the site (owner, 16 Dec 2026): each default is what the templates showed before.
		'baraem_app_short'        => 'براعم',
		'baraem_app_color'        => '#169FD9',
		'baraem_app_bg'           => '#FFFFFF',
		'baraem_copy'             => '',
		'baraem_home_heading'     => 'الحلقات',
		'baraem_title_video'      => 'الحلقات',
		'baraem_title_audio'      => 'صوتيات',
		'baraem_title_recitation' => 'تلاوات',
		'baraem_404_title'        => 'أوه! هذه الصفحة طارت مع السحاب',
		'baraem_404_text'         => 'لا بأس، هيا نعود ونختار شيئًا ممتعًا.',
		// Numbers (owner, 16 Dec 2026): each default is what the site used before.
		'baraem_new_days'      => 7,
		'baraem_new_count'     => 10,
		'baraem_feat_new_days' => 14,
		'baraem_home_count'    => 24,
		'baraem_series_per'    => 48,
		'baraem_install_delay' => 2,
		'baraem_install_snooze' => 7,
		'baraem_share_text'    => 'رسوم متحركة وحكايات وأناشيد هادفة للأطفال',
		'baraem_install_on'    => true,
	);
}

/**
 * Read a theme option with its default.
 *
 * @param string $key Option key.
 * @return mixed
 */
function baraem_opt( $key ) {
	$d = baraem_defaults();
	return get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/**
 * The welcome line or the install line, when written by the owner. Saving «خيارات الموقع» used to store every field,
 * the defaults of these two included, though no page showed them: a stored old default counts as not written.
 *
 * @param string $key baraem_hero_text or baraem_install_text.
 * @return string
 */
function baraem_owner_text( $key ) {
	$old = array(
		'baraem_hero_text'    => 'نرجو لكم قضاء وقت ممتع معنا. ماذا تحب أن تشاهد اليوم؟',
		'baraem_install_text' => 'حلقاتك المفضلة بلمسة واحدة',
	);
	$v = trim( (string) baraem_opt( $key ) );
	return isset( $old[ $key ] ) && $old[ $key ] === $v ? '' : $v;
}

/**
 * A number option, kept within its limits (inc/admin/site-options.php).
 *
 * @param string $key Option key.
 * @return int
 */
function baraem_num( $key ) {
	$d = baraem_defaults();
	$f = function_exists( 'baraem_site_text_options' ) ? baraem_site_text_options() : array();
	$v = (int) get_theme_mod( $key, isset( $d[ $key ] ) ? $d[ $key ] : 0 );
	if ( isset( $f[ $key ][3], $f[ $key ][4] ) ) {
		$v = max( (int) $f[ $key ][3], min( (int) $f[ $key ][4], $v ) );
	}
	return $v;
}

/**
 * A text option that is never empty: the saved one, else its default.
 *
 * @param string $key Option key.
 * @return string
 */
function baraem_text( $key ) {
	$v = trim( (string) baraem_opt( $key ) );
	if ( '' === $v ) {
		$d = baraem_defaults();
		$v = isset( $d[ $key ] ) ? (string) $d[ $key ] : '';
	}
	return $v;
}

/*
 * The options are set in the dashboard: «إعدادات الموقع ← خيارات الموقع» (inc/admin/site-options.php), not in the
 * Customizer. WordPress's own «Site Identity» logo control is removed too: the logo is chosen there.
 */
add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->remove_control( 'custom_logo' );
	},
	20
);

// 2.0: the new welcome. A site that kept the old one as it was (saved unchanged) takes the new one, once.
add_action(
	'after_setup_theme',
	function () {
		if ( get_option( 'baraem_welcome_2' ) ) {
			return;
		}
		update_option( 'baraem_welcome_2', 1, false );
		if ( 'مرحبًا يا أصدقاء' === get_theme_mod( 'baraem_hero_title' ) ) {
			set_theme_mod( 'baraem_hero_title', 'مرحبًا بك :)' );
		}
	}
);
