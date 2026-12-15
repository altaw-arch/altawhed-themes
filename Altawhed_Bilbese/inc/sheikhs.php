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
	return TAWHED_URI . '/assets/site/logo-mark.png';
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
 * Sheikhs from the site's الدعاة page: [name, title, late, photo path under uploads].
 * Names are stored without "الشيخ"/"الدكتور"; the title field decides how they are shown.
 */
function tawhed_initial_sheikhs() {
	return array(
		array( 'محمد صفوت نور الدين', 'sheikh', true, '2024/10/artworks-000499790880-l8nlep-t500x500-300x300.jpg' ),
		array( 'صفوت الشوادفي', 'sheikh', true, '2024/10/الشوادفي-e1731708318136.jpg' ),
		array( 'زكريا حسيني', 'sheikh', true, '2024/10/221827241_319643399729217_5000847503550100273_n-300x300.jpg' ),
		array( 'جمال المراكبي', 'dr', false, '2024/10/116809854_10163790137595433_9123600953652145105_n-e1731843950924-300x300.jpg' ),
		array( 'محمود مرسي', 'sheikh', true, '2024/10/مرسي-e1731708619369-300x300.png' ),
		array( 'أشرف وهيب', 'sheikh', true, '2024/10/وهيب-e1731708713724.jpg' ),
		array( 'محمد حسانين', 'dr', true, '2024/10/snapedit_1728468013713-e1731708801932-300x300.png' ),
		array( 'صبري عبد المجيد', 'dr', false, '2024/10/صبري-عبد-المجيد-e1731708855263-300x300.png' ),
		array( 'محمد عبد العزيز', 'dr', false, '2024/10/5878-e1731708923461-300x300.png' ),
		array( 'أحمد سليمان أيوب', 'dr', false, '2024/11/أحمد-سليمان-e1731876400845-300x300.png' ),
		array( 'ثروت الحسني', 'sheikh', false, '2024/10/ثروت1-e1731709109262-300x300.png' ),
		array( 'علي حسين', 'sheikh', false, '' ),
		array( 'محمد سيف', 'sheikh', true, '2024/11/125332453_3335801526531247_3328019044864117596_n.jpg' ),
		array( 'صلاح نجيب الدق', 'sheikh', false, '2024/10/888888888777777777-e1731709166384-300x300.png' ),
		array( 'خالد فتحي', 'dr', false, '2024/10/خالد-فتحي-e1731709278161.png' ),
		array( 'سيد عبد العال', 'dr', false, '2024/10/عبد-العال-e1731709358412-300x300.jpg' ),
		array( 'يحيى زكريا', 'sheikh', false, '2024/10/87000066-e1731817395573-300x300.png' ),
		array( 'أحمد عبد السلام', 'sheikh', false, '2024/10/أحمد-عبد-السلام-e1731816070616-300x300.png' ),
		array( 'أحمد حفني', 'sheikh', false, '2024/12/حفني-e1735029476678-300x300.jpg' ),
		array( 'محمود عبد الحكيم', 'dr', false, '2024/10/عبد-الحكيم-e1731847195748-300x300.png' ),
	);
}

/**
 * First run: add the sheikhs and the starting video categories once.
 * In the import step these will be matched to the old site's content.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_seeded_v1' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		// add_option succeeds only once: two simultaneous first requests cannot both seed.
		if ( ! add_option( 'tawhed_seeded_v1', 1, '', false ) ) {
			return;
		}
		foreach ( tawhed_initial_sheikhs() as $i => list( $name, $title, $late, $photo ) ) {
			$existing = term_exists( $name, 'tawhed_sheikh' );
			if ( $existing ) {
				$term_id = (int) $existing['term_id'];
			} else {
				$r       = wp_insert_term( $name, 'tawhed_sheikh' );
				$term_id = is_wp_error( $r ) ? 0 : (int) $r['term_id'];
			}
			if ( ! $term_id ) {
				continue;
			}
			update_term_meta( $term_id, 'tawhed_title', $title );
			update_term_meta( $term_id, 'tawhed_late', $late );
			update_term_meta( $term_id, 'tawhed_order', $i + 1 ); // the الدعاة page order, as on the current site
			if ( $photo ) {
				update_term_meta( $term_id, 'tawhed_photo', tawhed_uploads_url( $photo ) );
			}
		}
		foreach ( array( 'مقاطع', 'محاضرات ودروس', 'خطب الجمعة' ) as $cat ) {
			if ( ! term_exists( $cat, 'tawhed_video_cat' ) ) {
				wp_insert_term( $cat, 'tawhed_video_cat' );
			}
		}
	}
);

/**
 * Reciters of the current site's التلاوات who are not on its الدعاة page: [name, title].
 * They are added once as «قارئ فقط»: shown in التلاوات, each with his photo (set on the الدعاة screen), not on the الدعاة page.
 */
function tawhed_initial_reciters() {
	return array(
		// The current site's picture is titled «أكرم» only, so the search by full name misses it: its file is given here.
		array( 'أكرم عبد الله', 'sheikh', '2024/11/أكرم-300x300.png' ),
		array( 'محمد ثروت', 'sheikh', '' ),
		array( 'عمرو السيد', 'dr', '' ),
	);
}

/** Once: a reciter added without a photo gets his known one from the current site (only when none was set by hand). */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_reciter_photos_v1' ) || ! current_user_can( 'manage_categories' ) || ! add_option( 'tawhed_reciter_photos_v1', 1, '', false ) ) {
			return;
		}
		foreach ( tawhed_initial_reciters() as list( $name, , $photo ) ) {
			$t = $photo ? term_exists( $name, 'tawhed_sheikh' ) : null;
			if ( $t && '' === (string) get_term_meta( (int) $t['term_id'], 'tawhed_photo', true ) ) {
				update_term_meta( (int) $t['term_id'], 'tawhed_photo', tawhed_uploads_url( $photo ) );
			}
		}
	}
);

add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_seeded_reciters_v1' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		// add_option succeeds only once: two simultaneous first requests cannot both add them.
		if ( ! add_option( 'tawhed_seeded_reciters_v1', 1, '', false ) ) {
			return;
		}
		foreach ( tawhed_initial_reciters() as list( $name, $title, $known ) ) {
			if ( term_exists( $name, 'tawhed_sheikh' ) ) {
				continue; // already there (added by hand or by the importer): left as it is
			}
			$r = wp_insert_term( $name, 'tawhed_sheikh' );
			if ( is_wp_error( $r ) ) {
				continue;
			}
			update_term_meta( (int) $r['term_id'], 'tawhed_title', $title );
			update_term_meta( (int) $r['term_id'], 'tawhed_reciter', true );
			$photo = tawhed_find_photo( $name ) ?: ( $known ? tawhed_uploads_url( $known ) : '' );
			if ( $photo ) {
				update_term_meta( (int) $r['term_id'], 'tawhed_photo', $photo );
			}
		}
	}
);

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
 * Once: sheikh photos saved before the fix lost the Arabic letters of their file names (e.g. «/2024/10/-e1731708318136.jpg»).
 * A photo whose file is missing on this site is found again: from the sheikh's known photo, else in the media library.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_photos_fixed_v1' ) || ! current_user_can( 'manage_categories' ) || ! add_option( 'tawhed_photos_fixed_v1', 1, '', false ) ) {
			return;
		}
		$known = array();
		foreach ( tawhed_initial_sheikhs() as list( $name, , , $photo ) ) {
			$known[ $name ] = $photo;
		}
		foreach ( get_terms( array( 'taxonomy' => 'tawhed_sheikh', 'hide_empty' => false ) ) as $t ) {
			$now = (string) get_term_meta( $t->term_id, 'tawhed_photo', true );
			if ( '' === $now || ! tawhed_local_image_missing( $now ) ) {
				continue;
			}
			$new = ! empty( $known[ $t->name ] ) ? tawhed_uploads_url( $known[ $t->name ] ) : '';
			if ( '' === $new || tawhed_local_image_missing( $new ) ) {
				$new = tawhed_find_photo( $t->name );
			}
			// Changed only when a replacement was found: a stored address is never thrown away on a guess (the file may
			// come back, or be served from elsewhere).
			if ( '' !== $new ) {
				update_term_meta( $t->term_id, 'tawhed_photo', $new );
			}
		}
		// A series picture has nothing to be replaced with here, so it is left as it is.
		if ( function_exists( 'tawhed_front_invalidate' ) ) {
			tawhed_front_invalidate();
		}
	}
);

/**
 * First run on the current site: «عن الجمعية» points at the site's own page of that name when none is chosen yet.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_about_found_v1' ) || ! current_user_can( 'edit_theme_options' ) || ! add_option( 'tawhed_about_found_v1', 1, '', false ) ) {
			return;
		}
		$site = get_option( 'tawhed_site', array() );
		$site = is_array( $site ) ? $site : array();
		if ( ! empty( $site['about'] ) ) {
			return;
		}
		foreach ( array( 'عن الجمعية', 'نبذة عن الجمعية', 'من نحن', 'عن الموقع' ) as $title ) {
			$found = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'title' => $title, 'posts_per_page' => 1, 'fields' => 'ids' ) );
			if ( $found ) {
				$site['about'] = (int) $found[0];
				update_option( 'tawhed_site', function_exists( 'tawhed_sanitize_site' ) ? tawhed_sanitize_site( $site ) : $site, true );
				return;
			}
		}
	}
);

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
