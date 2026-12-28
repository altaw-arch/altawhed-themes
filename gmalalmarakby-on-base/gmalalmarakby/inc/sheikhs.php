<?php
/**
 * Sheikhs: the name format used everywhere, and the initial list from the site's الدعاة page.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The title before a name: 'dr' (د/), 'sheikh' (الشيخ/) or 'none' (no title: «منوعات» and the like are not people).
 * Names such as «منوعات» never take a title, whatever was saved; anything else follows «اللقب» on the الدعاة screen.
 */
function tawhed_sheikh_kind( $term ) {
	$m = (string) get_term_meta( $term->term_id, 'tawhed_title', true );
	if ( 'dr' === $m ) {
		return 'dr';
	}
	if ( 'none' === $m || preg_match( '/^(منوعات|متنوعة|متنوع|متفرقات|عام|عامة)$/u', trim( (string) $term->name ) ) ) {
		return 'none';
	}
	return 'sheikh';
}

/**
 * Name parts for display: "د/" for doctors, otherwise "الشيخ/", plus "(رحمه الله)" when set.
 *
 * @return array{title:string,name:string,late:bool,photo:string}
 */
function tawhed_sheikh_parts( $term ) {
	$term = is_object( $term ) ? $term : get_term( (int) $term, 'tawhed_sheikh' );
	if ( ! $term || is_wp_error( $term ) ) {
		return array( 'title' => '', 'name' => '', 'late' => false, 'photo' => '' );
	}
	return array(
		'title' => array( 'dr' => 'د/', 'none' => '', 'sheikh' => 'الشيخ/' )[ tawhed_sheikh_kind( $term ) ],
		'name'  => $term->name,
		'late'  => (bool) get_term_meta( $term->term_id, 'tawhed_late', true ),
		'photo' => (string) get_term_meta( $term->term_id, 'tawhed_photo', true ),
	);
}

/** Plain text, e.g. "د/ سيد عبد العال" or "الشيخ/ صفوت الشوادفي (رحمه الله)". */
function tawhed_sheikh_display( $term ) {
	$p = tawhed_sheikh_parts( $term );
	return trim( $p['title'] . ' ' . $p['name'] . ( $p['late'] ? ' (رحمه الله)' : '' ) );
}
