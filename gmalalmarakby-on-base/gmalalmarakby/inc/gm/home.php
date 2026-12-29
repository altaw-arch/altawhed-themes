<?php
/**
 * The home page: the parent's own (its front-page.php), with this site's picture and search in the slider's place
 * (owner, 29 Dec 2026); and items grouped by section, for a topic's page (templates/topic.php).
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'tawhed_home_slider', '__return_false' );
add_action( 'tawhed_home_top', fn() => get_template_part( 'template-parts/home-top' ) );

/**
 * Items for a page that shows them by section, in the site's order: [section key => [plural, icon, items]], each item
 * { id, title, url, img, who, date }. $posts: posts of any section, new or old.
 */
function gm_items_by_section( $posts ) {
	$secs = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$secs[ $k ] = array( $s['plural'], $s['ti'] ?? 'ti-file', array() );
	}
	foreach ( $posts as $p ) {
		$k = gm_key( $p );
		if ( ! isset( $secs[ $k ] ) ) {
			continue;
		}
		$img = tawhed_post_img( $p );
		if ( ! $img && in_array( $k, array( 'audio', 'video' ), true ) && ( $yt = gm_media( $p )['yt'] ) ) {
			$img = gm_yt_poster( $yt );
		}
		$secs[ $k ][2][] = array(
			'id'    => (int) $p->ID,
			'title' => tawhed_data_title( $p ),
			'url'   => get_permalink( $p ),
			'img'   => (string) $img,
			'who'   => '', // a one-sheikh site: his name on every card says nothing
			'date'  => get_the_date( 'Y-m-d', $p ),
		);
	}
	return array_filter( $secs, fn( $s ) => (bool) $s[2] );
}
