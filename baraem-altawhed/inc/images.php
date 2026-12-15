<?php
/**
 * Lighter pictures. Cards showed copies 768 px wide, often PNG (300–900 KB each: the home page and a video's page took
 * seconds to fill). Two copies are made in WebP, the size the site shows:
 *   baraem-light 640 px wide (cards, lists, a video's suggestions)     baraem-wide  1280 px wide (the slider, share tags)
 * New uploads get them by themselves (where the server can write WebP); pictures already on the site get them from
 * «تنظيم آلي ← تخفيف الصور», a few at a time. The original file is never changed or removed.
 * baraem_img_url() gives the light copy when it exists, else the size used before.
 */

defined( 'ABSPATH' ) || exit;

const BARAEM_IMG_SIZES = array( 'baraem-light' => 640, 'baraem-wide' => 1280 );

/** Whether this server can write WebP. */
function baraem_webp_ok() {
	static $ok = null;
	if ( null === $ok ) {
		$ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}
	return $ok;
}

add_action(
	'after_setup_theme',
	function () {
		foreach ( BARAEM_IMG_SIZES as $name => $w ) {
			add_image_size( $name, $w, 0, false );
		}
	}
);

// New uploads: the copies WordPress makes are written as WebP (the original stays as it was uploaded).
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( baraem_webp_ok() && empty( $GLOBALS['baraem_keep_format'] ) ) { // kept: a share picture's JPEG (social-meta.php)
			$formats['image/png']  = 'image/webp';
			$formats['image/jpeg'] = 'image/webp';
		}
		return $formats;
	}
);

/** A picture's address in the light copy when it has one, else in the size used before. $kind: card | wide. */
function baraem_img_url( $attachment_id, $kind = 'card' ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) {
		return '';
	}
	$size = 'wide' === $kind ? 'baraem-wide' : 'baraem-light';
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['sizes'][ $size ] ) ) {
		return (string) wp_get_attachment_image_url( $attachment_id, $size );
	}
	return (string) wp_get_attachment_image_url( $attachment_id, 'wide' === $kind ? 'large' : 'medium_large' );
}

/** An item's picture (its featured image) in the light copy. */
function baraem_post_img( $post, $kind = 'card' ) {
	$id = get_post_thumbnail_id( $post );
	return $id ? baraem_img_url( $id, $kind ) : '';
}

/**
 * The light copies for one picture already on the site: each size it is wider than, plus one at its own width when it
 * is narrower (a small PNG becomes WebP). → bytes saved, or WP_Error.
 */
function baraem_lighten_one( $id ) {
	$file = get_attached_file( $id );
	if ( ! $file || ! file_exists( $file ) ) {
		return new WP_Error( 'baraem_img', 'الملف غير موجود' );
	}
	$meta = wp_get_attachment_metadata( $id );
	$meta = is_array( $meta ) ? $meta : array();
	$orig = (int) ( $meta['width'] ?? 0 );
	$was  = (int) @filesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$made = 0;
	foreach ( BARAEM_IMG_SIZES as $name => $w ) {
		if ( ! empty( $meta['sizes'][ $name ] ) ) {
			continue;
		}
		$ed = wp_get_image_editor( $file );
		if ( is_wp_error( $ed ) ) {
			return $ed;
		}
		if ( $orig > $w ) {
			$ed->resize( $w, null, false );
		}
		$sz   = $ed->get_size();
		$dest = preg_replace( '/\.[^.]+$/', '', $file ) . '-' . $sz['width'] . 'w.webp';
		$res  = $ed->save( $dest, 'image/webp' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$meta['sizes'][ $name ] = array( 'file' => wp_basename( $res['path'] ), 'width' => (int) $res['width'], 'height' => (int) $res['height'], 'mime-type' => 'image/webp', 'filesize' => (int) @filesize( $res['path'] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$made++;
	}
	if ( $made ) {
		wp_update_attachment_metadata( $id, $meta );
	}
	$card = (int) ( $meta['sizes']['baraem-light']['filesize'] ?? 0 );
	return max( 0, $was - $card );
}

/* ---------- «تنظيم آلي ← تخفيف الصور» ---------- */

/** The pictures the site shows: the featured images of its items, not lightened yet. */
function baraem_lighten_todo( $limit ) {
	global $wpdb;
	$types = array_values( array_map( fn( $s ) => $s['type'], baraem_sections() ) );
	$in    = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT CAST(t.meta_value AS UNSIGNED) FROM {$wpdb->postmeta} t JOIN {$wpdb->posts} p ON p.ID = t.post_id WHERE t.meta_key = '_thumbnail_id' AND p.post_type IN ($in) AND p.post_status = 'publish' AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} d WHERE d.post_id = CAST(t.meta_value AS UNSIGNED) AND d.meta_key = '_baraem_light' ) LIMIT %d", $limit ) ) );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'baraem/v1',
			'/images/lighten',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'callback'            => function () {
					if ( ! baraem_webp_ok() ) {
						return new WP_Error( 'baraem_img', 'الخادم لا يدعم صيغة WebP (مكتبة GD أو Imagick بلا WebP). اطلب من الاستضافة تفعيلها.', array( 'status' => 501 ) );
					}
					$done  = 0;
					$saved = 0;
					$fail  = array();
					foreach ( baraem_lighten_todo( 5 ) as $id ) {
						$r = baraem_lighten_one( $id );
						update_post_meta( $id, '_baraem_light', is_wp_error( $r ) ? 'x' : 1 ); // never tried again in a loop
						if ( is_wp_error( $r ) ) {
							$fail[] = get_the_title( $id ) . ': ' . $r->get_error_message();
						} else {
							$done++;
							$saved += $r;
						}
					}
					if ( $done && function_exists( 'baraem_front_invalidate' ) ) {
						baraem_front_invalidate(); // the site's data take the light copies
					}
					return rest_ensure_response( array( 'done' => $done, 'saved' => $saved, 'failed' => $fail, 'left' => count( baraem_lighten_todo( 500 ) ) ) );
				},
			)
		);
	}
);
