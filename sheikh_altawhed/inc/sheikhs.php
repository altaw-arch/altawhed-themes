<?php
/**
 * Sheikhs: the name format used everywhere, and the initial list from the site's الدعاة page.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name parts for display: "د/" for doctors, otherwise "الشيخ/", plus "(رحمه الله)" when set.
 *
 * @return array{title:string,name:string,late:bool,photo:string}
 */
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
 * «منوعات» and the like (owner's rule, 11 Dec 2026): not a sheikh, but the items of people the site has no page for yet.
 * Its picture is the site's logo, it is not listed among الدعاة, and its page is the «منوعات» page.
 */
function tawhed_sheikh_is_misc( $term ) {
	return $term && ! is_wp_error( $term ) && (bool) preg_match( '/^(منوعات|متنوعة|متنوع|متفرقات|عام|عامة)$/u', trim( (string) $term->name ) );
}
function tawhed_misc_photo() {
	$icon = function_exists( 'tawhed_square_icon' ) ? (string) tawhed_square_icon( 192 ) : '';
	if ( '' === $icon && function_exists( 'tawhed_identity' ) ) {
		$icon = (string) ( tawhed_identity()['logo'] ?? '' );
	}
	return $icon;
}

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






/**
 * A picture already on this site: the file in its own uploads folder when it is there (the theme installed on the
 * current site), otherwise the current site's address.
 */
function tawhed_uploads_url( $path ) {
	$up = wp_upload_dir( null, false );
	if ( empty( $up['error'] ) && file_exists( trailingslashit( $up['basedir'] ) . $path ) ) {
		return trailingslashit( $up['baseurl'] ) . str_replace( '%2F', '/', rawurlencode( $path ) );
	}
	return 'https://altawhed.net/wp-content/uploads/' . $path;
}

/** A person's photo from the media library, found by the picture's title or file name containing the name; or ''. */
function tawhed_find_photo( $name ) {
	$norm = fn( $s ) => trim( preg_replace( '/\s+/u', ' ', str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة', '-', '_' ), array( 'ا', 'ا', 'ا', 'ي', 'ه', ' ', ' ' ), (string) $s ) ) );
	$want = $norm( $name );
	$hits = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'post_status'    => 'inherit',
			's'              => $name,
			'posts_per_page' => 10,
			'fields'         => 'ids',
		)
	);
	foreach ( $hits as $id ) {
		$file = wp_basename( (string) get_attached_file( $id ) );
		if ( false !== strpos( $norm( get_the_title( $id ) ), $want ) || false !== strpos( $norm( rawurldecode( $file ) ), $want ) ) {
			$url = tawhed_existing_image_url( $id );
			if ( $url ) {
				return $url;
			}
		}
	}
	return '';
}

/**
 * An attachment's picture whose file is really on the disk: the medium size, else the thumbnail, else the original.
 * (A copied site may list sizes whose files were not copied.) '' when none exists.
 */
function tawhed_existing_image_url( $id ) {
	$main = (string) get_attached_file( $id );
	foreach ( array( 'medium', 'thumbnail', 'full' ) as $size ) {
		$src = wp_get_attachment_image_src( $id, $size );
		if ( ! $src ) {
			continue;
		}
		$path = 'full' === $size ? $main : trailingslashit( dirname( $main ) ) . rawurldecode( wp_basename( $src[0] ) );
		if ( $path && file_exists( $path ) ) {
			return (string) $src[0];
		}
	}
	return '';
}

/** A picture address on this site whose file is missing (another site's address is not checked). */
function tawhed_local_image_missing( $url ) {
	$up = wp_upload_dir( null, false );
	if ( '' === (string) $url || ! empty( $up['error'] ) || 0 !== strpos( (string) $url, $up['baseurl'] ) ) {
		return false;
	}
	return ! file_exists( $up['basedir'] . rawurldecode( substr( (string) $url, strlen( $up['baseurl'] ) ) ) );
}



/**
 * The page «عن الجمعية» shows: the one chosen in «إعدادات الموقع» when it is published, else the site's own published
 * page of that name. 0: none (the footer then shows no button). Before, the name was looked for only once, the first
 * time the dashboard opened: a page made or renamed afterwards, or a choice emptied, hid the button for good.
 */
function tawhed_about_page_id() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$site = get_option( 'tawhed_site', array() );
	$pid  = is_array( $site ) ? (int) ( $site['about'] ?? 0 ) : 0;
	$p    = $pid ? get_post( $pid ) : null;
	if ( $p && 'page' === $p->post_type && 'publish' === $p->post_status ) {
		return $id = $pid;
	}
	$found = get_transient( 'tawhed_about_guess' );
	if ( false === $found ) {
		$found = 0;
		foreach ( array( 'عن الجمعية', 'نبذة عن الجمعية', 'من نحن', 'عن الموقع' ) as $title ) {
			$ids = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'title' => $title, 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ) );
			if ( $ids ) {
				$found = (int) $ids[0];
				break;
			}
		}
		set_transient( 'tawhed_about_guess', $found, DAY_IN_SECONDS );
	}
	return $id = (int) $found;
}
// A page saved, renamed or removed: looked for again on the next visit.
add_action( 'save_post_page', fn() => delete_transient( 'tawhed_about_guess' ) );
add_action( 'deleted_post', fn() => delete_transient( 'tawhed_about_guess' ) );
