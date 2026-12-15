<?php
/* A category of «بقلم المشرف»: its page with that category chosen (window.TAWHED_CAT). */
defined( 'ABSPATH' ) || exit;
add_action(
	'wp_footer',
	function () {
		$term = get_queried_object();
		echo '<script>window.TAWHED_CAT = ' . wp_json_encode( $term && isset( $term->name ) ? $term->name : '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
	},
	98
);
require __DIR__ . '/archive-tawhed_msh.php';
