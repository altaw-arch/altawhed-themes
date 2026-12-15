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
		'baraem_hero_text'     => 'نرجو لكم قضاء وقت ممتع معنا. ماذا تحب أن تشاهد اليوم؟',
		'baraem_install_title' => 'ثبّت التطبيق على جهازك',
		'baraem_install_text'  => 'حلقاتك المفضلة بلمسة واحدة',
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
