<?php
/**
 * Shared by every dashboard screen of the theme: fonts, icons, styles, the searchable dropdown,
 * the lists of reciters / series handed to the page, and no WordPress leftovers on screen.
 */

defined( 'ABSPATH' ) || exit;

function baraem_enqueue_admin_base() {
	wp_enqueue_style( 'baraem-fonts', BARAEM_URI . '/assets/fonts/fonts.css', array(), BARAEM_VERSION );
	wp_enqueue_style( 'baraem-icons', BARAEM_URI . '/assets/vendor/tabler/tabler-icons.min.css', array(), '3.19.0' );
	wp_enqueue_style( 'baraem-admin', BARAEM_URI . '/assets/admin/editor.css', array(), BARAEM_VERSION );
	wp_enqueue_script( 'baraem-combo', BARAEM_URI . '/assets/admin/combo.js', array(), BARAEM_VERSION, true );
	wp_enqueue_script( 'baraem-admin-common', BARAEM_URI . '/assets/admin/common.js', array( 'wp-api-fetch', 'baraem-combo' ), BARAEM_VERSION, true );
	// PDF.js and the Excel reader, kept in the theme (assets/vendor, see its README): never from a CDN, which would run in
	// the dashboard with the editor's rights.
	wp_localize_script(
		'baraem-admin-common',
		'BARAEM_LIBS',
		array(
			'pdf'       => BARAEM_URI . '/assets/vendor/pdfjs/pdf.min.js?v=4.4.168',
			'pdfWorker' => BARAEM_URI . '/assets/vendor/pdfjs/pdf.worker.min.js?v=4.4.168',
			'xlsx'      => BARAEM_URI . '/assets/vendor/xlsx/xlsx.full.min.js?v=0.20.3',
		)
	);
	add_filter( 'admin_body_class', fn( $c ) => $c . ' baraem-screen' );
	add_filter( 'admin_footer_text', '__return_empty_string' );
	add_filter( 'update_footer', '__return_empty_string', 99 );
	remove_all_actions( 'admin_notices' );
	remove_all_actions( 'all_admin_notices' );
}

/** Every sheikh, with what the screens need to show the name and photo the agreed way. */
function baraem_admin_sheikhs() {
	$out = array();
	foreach ( get_terms( array( 'taxonomy' => 'baraem_sheikh', 'hide_empty' => false ) ) as $t ) {
		$p     = baraem_sheikh_parts( $t );
		$out[] = array(
			'id'    => $t->term_id,
			'title' => $p['title'],
			'name'  => $p['name'],
			'late'  => $p['late'],
			'photo' => $p['photo'],
			'dr'    => 'dr' === get_term_meta( $t->term_id, 'baraem_title', true ),
			'kind'  => baraem_sheikh_kind( $t ),
			'count' => $t->count,
		);
	}
	return $out;
}

/**
 * A term's name as plain text for the screens' scripts: WordPress keeps «&» as «&amp;»; the scripts escape every name
 * they show (BaraemAdmin.esc, combo.js), so they are given the text itself.
 */
function baraem_term_text( $name ) {
	return html_entity_decode( (string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

function baraem_admin_terms( $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	return array_map(
		fn( $t ) => array( 'id' => $t->term_id, 'name' => baraem_term_text( $t->name ), 'count' => $t->count, 'parent' => $t->parent ),
		get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) )
	);
}

function baraem_admin_series() {
	return array_map(
		fn( $t ) => array(
			'id'    => $t->term_id,
			'name'  => baraem_term_text( $t->name ),
			'count' => $t->count,
			'image' => (string) get_term_meta( $t->term_id, 'baraem_image', true ),
			'cat'   => (int) get_term_meta( $t->term_id, 'baraem_cat', true ),
		),
		get_terms( array( 'taxonomy' => 'baraem_series', 'hide_empty' => false ) )
	);
}
