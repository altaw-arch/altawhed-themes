<?php
// Test content for the recitations page: two reciters, three narrations.
$sk = function ( $name ) { $t = term_exists( $name, 'tawhed_sheikh' ); if ( ! $t ) { $t = wp_insert_term( $name, 'tawhed_sheikh' ); } return (int) $t['term_id']; };
$base = home_url( '/test-audio/' );
$items = array(
	array( 'سورة الفاتحة', 'يحيى زكريا', 1, 'y1' ),
	array( 'سورة هود [ 35 : 49 ] برواية أبي الحارث عن الكسائي', 'يحيى زكريا', 11, 'y11a' ),
	array( 'سورة الفتح [من 22 إلى آخرها] برواية خلف عن حمزة', 'يحيى زكريا', 48, 'y48k' ),
	array( 'سورة الملك', 'يحيى زكريا', 67, 'y67' ),
	array( 'سورة هود', 'يحيى زكريا', 11, 'y11h' ),
	array( 'سورة الفاتحة', 'عمر عبد الكافي', 1, 'o1' ),
	array( 'سورة البقرة', 'عمر عبد الكافي', 2, 'o2' ),
	array( 'سورة هود', 'عمر عبد الكافي', 11, 'o11' ),
);
foreach ( $items as $k => list( $t, $who, $s, $f ) ) {
	$id = wp_insert_post( array( 'post_type' => 'tawhed_recitation', 'post_status' => 'publish', 'post_title' => $t, 'post_date' => date( 'Y-m-d H:i:s', time() - 86400 * ( 10 + $k ) ) ) );
	wp_set_object_terms( $id, array( $sk( $who ) ), 'tawhed_sheikh' );
	update_post_meta( $id, 'tawhed_media_url', $base . $f . '.wav' );
	update_post_meta( $id, 'tawhed_surah', $s );
	update_post_meta( $id, 'tawhed_duration', 90 );
}
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
echo 'seeded ' . count( $items );
