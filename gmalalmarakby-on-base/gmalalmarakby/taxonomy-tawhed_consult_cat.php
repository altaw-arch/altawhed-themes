<?php
/* A category of the section shows the section's page with that category chosen (window.TAWHED_CAT, read by its filters). */
defined( 'ABSPATH' ) || exit;
add_action(
	'wp_footer',
	function () {
		$term = get_queried_object();
		echo '<script>window.TAWHED_CAT = ' . wp_json_encode( $term && isset( $term->name ) ? $term->name : '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
	},
	98 // before the page scripts (99)
);
require __DIR__ . '/archive-tawhed_consult.php';
