<?php
/**
 * Link detection shared by every section's editor: the editor is given a link and the
 * site picks the right player from it. Nothing is embedded by hand.
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return array{kind:string,section:string,youtube_id?:string,short?:bool,ext?:string}
 *   kind:    youtube | vimeo | video | audio | pdf | unknown
 *   section: which editor the link belongs to: video | audio | book | ''
 */
function tawhed_detect_link( $url ) {
	$url = trim( (string) $url );
	if ( ! wp_http_validate_url( $url ) ) {
		return array( 'kind' => 'unknown', 'section' => '' );
	}
	if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})~i', $url, $m ) ) {
		return array(
			'kind'       => 'youtube',
			'section'    => 'video',
			'youtube_id' => $m[1],
			'short'      => (bool) preg_match( '~/shorts/~i', $url ),
		);
	}
	if ( tawhed_vimeo_id( $url ) ) { // played in Vimeo's own player (inc/gm/items.php)
		return array( 'kind' => 'vimeo', 'section' => 'video' );
	}
	$path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$ext  = pathinfo( $path, PATHINFO_EXTENSION );
	$map  = array(
		'mp4'  => array( 'video', 'video' ),
		'webm' => array( 'video', 'video' ),
		'ogv'  => array( 'video', 'video' ),
		'm3u8' => array( 'video', 'video' ),
		'mp3'  => array( 'audio', 'audio' ),
		'm4a'  => array( 'audio', 'audio' ),
		'ogg'  => array( 'audio', 'audio' ),
		'wav'  => array( 'audio', 'audio' ),
		'pdf'  => array( 'pdf', 'book' ),
	);
	if ( isset( $map[ $ext ] ) ) {
		return array( 'kind' => $map[ $ext ][0], 'section' => $map[ $ext ][1], 'ext' => $ext );
	}
	return array( 'kind' => 'unknown', 'section' => '' );
}

/** A Vimeo video's number and its private key («vimeo.com/123/abc»): [ id, key ], or null. */
function tawhed_vimeo_id( $url ) {
	return preg_match( '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/)?(\d{5,12})(?:/([0-9a-f]{6,20}))?(?:[/?#]|$)~i', (string) $url, $m ) ? array( $m[1], $m[2] ?? '' ) : null;
}

/** Arabic-insensitive normalisation used when matching sheikh names in titles. */
function tawhed_normalize_ar( $s ) {
	$s = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', (string) $s );
	$s = str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), $s );
	// Not \b: in PCRE it is ASCII-only, so it never matches before an Arabic word.
	$s = preg_replace( '/(?:^|\s)(?:الشيخ|الدكتور|د\.|د\/)\s*/u', ' ', $s );
	return trim( preg_replace( '/\s+/u', ' ', $s ) );
}

/**
 * Splits a channel title like "فأما اليتيم فلا تقهر l الشيخ سيد عبدالعال" into the lesson title
 * and a suggested sheikh term (matched against the sheikhs list).
 *
 * @return array{title:string,sheikh_id:int}
 */
function tawhed_split_title_and_sheikh( $raw ) {
	$parts = preg_split( '/\s+(?:l|\||–|-|ـ)\s+/u', (string) $raw );
	$title = trim( $parts[0] ?? $raw );
	$rest  = tawhed_normalize_ar( implode( ' ', array_slice( $parts, 1 ) ) . ' ' . $raw );
	$rest  = str_replace( ' ', '', $rest );
	// The full name first ("سيد عبدالعال" = "سيد عبد العال"). The first two words alone ("أحمد سليمان" for
	// "أحمد سليمان أيوب") only when exactly one sheikh has them: else "محمد حسن …" went to whichever came first.
	$full  = array();
	$short = array();
	foreach ( get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $term ) {
		$name = str_replace( ' ', '', tawhed_normalize_ar( $term->name ) );
		$two  = implode( '', array_slice( preg_split( '/\s+/u', tawhed_normalize_ar( $term->name ) ), 0, 2 ) );
		if ( $name && false !== mb_strpos( $rest, $name ) ) {
			$full[ (int) $term->term_id ] = mb_strlen( $name );
		} elseif ( $two && false !== mb_strpos( $rest, $two ) ) {
			$short[] = (int) $term->term_id;
		}
	}
	// Two full names in the text ("أحمد سليمان" inside "أحمد سليمان أيوب"): the longest is the one meant.
	arsort( $full );
	$found = $full ? (int) array_key_first( $full ) : ( 1 === count( $short ) ? $short[0] : 0 );
	// The title cleaned (owner, 14 Dec 2026): signs, hashtags, tags and the sheikh's name with his titles go.
	$title = function_exists( 'tawhed_clean_title' ) ? tawhed_clean_title( $raw ) : $title;
	return array( 'title' => $title, 'sheikh_id' => $found );
}
