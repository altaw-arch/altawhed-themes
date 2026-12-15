<?php
/**
 * Four sections: the theme regroups the categories of the site once, by itself.
 *
 * The plan lives in inc/sections-map.json. It only renames categories and
 * changes their parent; no post is edited, and category links stay the same
 * (slugs are kept). Everything it changes is recorded, and an admin notice
 * offers a one-click undo.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The section map.
 *
 * @return array
 */
function baraem_sections_map() {
	static $map = null;
	if ( null === $map ) {
		$raw = file_get_contents( get_template_directory() . '/inc/sections-map.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$map = json_decode( (string) $raw, true );
		if ( ! is_array( $map ) ) {
			$map = array();
		}
	}
	return $map;
}

/**
 * Category by exact name.
 *
 * @param string $name Name.
 * @return WP_Term|null
 */
function baraem_cat_by_name( $name ) {
	$t = get_term_by( 'name', $name, 'category' );
	return ( $t && ! is_wp_error( $t ) ) ? $t : null;
}

/**
 * Regroup the categories into the four sections (runs once).
 */
function baraem_sections_migrate() {
	if ( get_option( 'baraem_sections_done' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	// Never touch the site while the theme is only being previewed.
	global $wp_customize;
	if ( $wp_customize instanceof WP_Customize_Manager && ! $wp_customize->is_theme_active() ) {
		return;
	}

	$map = baraem_sections_map();
	if ( empty( $map['sections'] ) ) {
		return;
	}

	$undo     = array();
	$remember = function ( $t ) use ( &$undo ) {
		if ( isset( $undo[ $t->term_id ] ) ) {
			return;
		}
		$undo[ $t->term_id ] = array(
			'name'   => $t->name,
			'parent' => (int) $t->parent,
			'color'  => get_term_meta( $t->term_id, 'baraem_color', true ),
			'order'  => get_term_meta( $t->term_id, 'baraem_order', true ),
		);
	};

	// 1. The four sections (renamed in place, so their links do not change).
	$targets = array();
	foreach ( $map['sections'] as $s ) {
		$t = baraem_cat_by_name( $s['from'] );
		if ( ! $t ) {
			$t = baraem_cat_by_name( $s['name'] );
		}
		if ( ! $t ) {
			continue;
		}
		$remember( $t );
		$args = array( 'parent' => 0 );
		if ( $t->name !== $s['name'] ) {
			$args['name'] = $s['name'];
		}
		wp_update_term( $t->term_id, 'category', $args );
		update_term_meta( $t->term_id, 'baraem_color', sanitize_hex_color( $s['color'] ) );
		update_term_meta( $t->term_id, 'baraem_order', (int) $s['order'] );
		$targets[ $s['name'] ] = (int) $t->term_id;
	}

	// The site does not look like the one the map was written for: do nothing.
	if ( count( $targets ) < 2 ) {
		update_option( 'baraem_sections_done', 'skipped', false );
		return;
	}

	// 2. Old sections folded into a new one: their series move up, they become a child.
	foreach ( (array) ( isset( $map['absorb'] ) ? $map['absorb'] : array() ) as $old => $target ) {
		$t = baraem_cat_by_name( $old );
		if ( ! $t || empty( $targets[ $target ] ) || in_array( (int) $t->term_id, $targets, true ) ) {
			continue;
		}
		$kids = get_terms(
			array(
				'taxonomy'   => 'category',
				'parent'     => $t->term_id,
				'hide_empty' => false,
			)
		);
		foreach ( is_wp_error( $kids ) ? array() : $kids as $k ) {
			$remember( $k );
			wp_update_term( $k->term_id, 'category', array( 'parent' => $targets[ $target ] ) );
		}
		$remember( $t );
		wp_update_term( $t->term_id, 'category', array( 'parent' => $targets[ $target ] ) );
		delete_term_meta( $t->term_id, 'baraem_order' );
		delete_term_meta( $t->term_id, 'baraem_color' );
	}

	// 3. Single series moved to another section.
	foreach ( (array) ( isset( $map['move'] ) ? $map['move'] : array() ) as $target => $names ) {
		if ( empty( $targets[ $target ] ) ) {
			continue;
		}
		foreach ( (array) $names as $name ) {
			$t = baraem_cat_by_name( $name );
			if ( ! $t || in_array( (int) $t->term_id, $targets, true ) || (int) $t->parent === $targets[ $target ] ) {
				continue;
			}
			$remember( $t );
			wp_update_term( $t->term_id, 'category', array( 'parent' => $targets[ $target ] ) );
		}
	}

	update_option( 'baraem_sections_undo', $undo, false );
	update_option( 'baraem_sections_done', time(), false );
	set_transient( 'baraem_sections_notice', 'done', WEEK_IN_SECONDS );
	baraem_flush_cover_cache();
}
add_action( 'after_switch_theme', 'baraem_sections_migrate' );
add_action( 'admin_init', 'baraem_sections_migrate' );

/**
 * Forget cached section/series covers.
 */
function baraem_flush_cover_cache() {
	global $wpdb;
	if ( function_exists( 'baraem_flush_drawer' ) ) {
		baraem_flush_drawer();
	}
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_baraem\_cover\_%' OR option_name LIKE '\_transient\_timeout\_baraem\_cover\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Undo: put every name and parent back.
 */
function baraem_sections_undo() {
	if ( ! current_user_can( 'manage_categories' ) || ! check_admin_referer( 'baraem_sections_undo' ) ) {
		wp_die( 'غير مسموح.' );
	}
	$undo = get_option( 'baraem_sections_undo', array() );
	foreach ( (array) $undo as $term_id => $was ) {
		wp_update_term(
			(int) $term_id,
			'category',
			array(
				'name'   => $was['name'],
				'parent' => (int) $was['parent'],
			)
		);
		foreach ( array( 'color', 'order' ) as $k ) {
			if ( '' === $was[ $k ] || null === $was[ $k ] ) {
				delete_term_meta( (int) $term_id, 'baraem_' . $k );
			} else {
				update_term_meta( (int) $term_id, 'baraem_' . $k, $was[ $k ] );
			}
		}
	}
	delete_option( 'baraem_sections_undo' );
	update_option( 'baraem_sections_done', 'undone', false );
	set_transient( 'baraem_sections_notice', 'undone', DAY_IN_SECONDS );
	baraem_flush_cover_cache();
	wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=category' ) );
	exit;
}
add_action( 'admin_post_baraem_sections_undo', 'baraem_sections_undo' );

/**
 * Admin notice after the regrouping (or its undo).
 */
function baraem_sections_notice() {
	$state = get_transient( 'baraem_sections_notice' );
	if ( ! $state || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	if ( 'undone' === $state ) {
		echo '<div class="notice notice-info is-dismissible"><p>أُعيدت الأقسام كما كانت قبل قالب براعم التوحيد.</p></div>';
		delete_transient( 'baraem_sections_notice' );
		return;
	}
	$names = wp_list_pluck( baraem_sections_map()['sections'], 'name' );
	$undo  = wp_nonce_url( admin_url( 'admin-post.php?action=baraem_sections_undo' ), 'baraem_sections_undo' );
	printf(
		'<div class="notice notice-success"><p><strong>براعم التوحيد:</strong> رتّب القالب المسلسلات في أربعة أقسام: %1$s. لم تُعدَّل أي حلقة، وروابط الأقسام كما هي.</p><p><a class="button" href="%2$s">تراجع عن هذا الترتيب</a> <a class="button-link" href="%3$s">إخفاء التنبيه</a></p></div>',
		esc_html( implode( '، ', $names ) ),
		esc_url( $undo ),
		esc_url( add_query_arg( 'baraem_hide_notice', '1' ) )
	);
}
add_action( 'admin_notices', 'baraem_sections_notice' );

/**
 * Dismiss the notice.
 */
function baraem_sections_notice_dismiss() {
	if ( isset( $_GET['baraem_hide_notice'] ) && current_user_can( 'manage_categories' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		delete_transient( 'baraem_sections_notice' );
	}
}
add_action( 'admin_init', 'baraem_sections_notice_dismiss', 5 );
