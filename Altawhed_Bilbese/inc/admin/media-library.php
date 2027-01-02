<?php
/**
 * «الوسائط» (0.6.8, the owner's design): the media library in sections by use, in place of WordPress's media screen and
 * media window everywhere in the dashboard (assets/admin/media.js).
 *  - Pictures by where they are used: the featured picture of each section's items, the pictures of series, sheikhs,
 *    slides and «عن الجمعية». A picture uploaded inside a section belongs to it (meta _tawhed_group) until it is used.
 *  - Other files by kind: PDF, audio, video, other documents.
 *  - «غير مستعملة»: pictures nothing uses and no section holds.
 * Files are WordPress attachments as before: uploads go through /wp/v2/media, so each lands in its month's folder
 * (uploads/YYYY/MM) with its date, as in WordPress. Nothing is moved or renamed.
 *
 * GET  tawhed/v1/media/groups                → { groups: { key: count } }
 * GET  tawhed/v1/media?group=&q=&page=&type= → { items[], more }
 * POST tawhed/v1/media/(id)/group  { group } → the section a picture uploaded here belongs to
 * POST tawhed/v1/media/fetch       { url, group } → a file from a link, added like an upload
 */

defined( 'ABSPATH' ) || exit;

/** Sections of the library: key => [label, icon, kind]. kind: img (by use) | file (by type) | none. */
function tawhed_media_groups() {
	$groups = array(
		'vid'  => array( 'صور المرئيات', 'ti-video', 'img' ),
		'aud'  => array( 'صور الصوتيات', 'ti-headphones', 'img' ),
		'rec'  => array( 'صور التلاوات', 'ti-book-2', 'img' ),
		'ser'  => array( 'صور السلاسل', 'ti-stack-2', 'img' ),
		'book' => array( 'أغلفة الكتب', 'ti-books', 'img' ),
		'mag'  => array( 'أغلفة المجلة', 'ti-news', 'img' ),
		'art'  => array( 'صور المقالات', 'ti-article', 'img' ),
		'ask'  => array( 'صور الاستشارات', 'ti-message-question', 'img' ),
		'shk'  => array( 'صور المشايخ', 'ti-user', 'img' ),
		'sld'  => array( 'صور السلايدر', 'ti-slideshow', 'img' ),
		'site' => array( 'صور الموقع', 'ti-building-community', 'img' ),
		'pdf'  => array( 'ملفات PDF', 'ti-file-type-pdf', 'file' ),
		'snd'  => array( 'ملفات صوت', 'ti-music', 'file' ),
		'mov'  => array( 'ملفات فيديو', 'ti-movie', 'file' ),
		'doc'  => array( 'مستندات أخرى', 'ti-file-text', 'file' ),
		'none' => array( 'غير مستعملة', 'ti-photo-off', 'none' ),
	);
	if ( tawhed_one() ) {
		unset( $groups['mag'] ); // the magazine: موقع التوحيد only
	}
	return $groups;
}

/** Post type => picture section. */
function tawhed_media_type_groups() {
	return array( 'tawhed_video' => 'vid', 'tawhed_audio' => 'aud', 'tawhed_recitation' => 'rec', 'tawhed_book' => 'book', 'tawhed_magazine' => 'mag', 'tawhed_article' => 'art', 'tawhed_consult' => 'ask', 'tawhed_msh' => 'art', 'page' => 'site', 'post' => 'site' );
}

/**
 * Where every picture is used: attachment id => [ [group, title, edit url], … ]. Kept ten minutes, cleared on any change
 * of content, terms, slides or «عن الجمعية».
 */
function tawhed_media_usage() {
	$cached = get_transient( 'tawhed_media_usage' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	global $wpdb;
	$use   = array();
	$add   = function ( $id, $g, $t, $e ) use ( &$use ) {
		$id = (int) $id;
		$row = array( $g, (string) $t, (string) $e );
		if ( $id > 0 && ! in_array( $row, $use[ $id ] ?? array(), true ) ) { // once, though in the text by number and by address
			$use[ $id ][] = $row;
		}
	};
	$types = tawhed_media_type_groups();
	$in    = implode( ',', array_map( fn( $t ) => "'" . esc_sql( $t ) . "'", array_keys( $types ) ) );
	$keyof = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$keyof[ $s['type'] ] = $k;
	}
	// Featured pictures, one query.
	$rows = $wpdb->get_results( "SELECT m.meta_value AS att, p.ID AS id, p.post_type AS type, p.post_title AS title FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_thumbnail_id' AND p.post_type IN ($in) AND p.post_status NOT IN ('trash','auto-draft','inherit')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( (array) $rows as $r ) {
		$edit = isset( $keyof[ $r->type ] ) && function_exists( 'tawhed_screen_url' ) ? tawhed_screen_url( $keyof[ $r->type ], 'editor', (int) $r->id ) : get_edit_post_link( (int) $r->id, 'raw' );
		$add( $r->att, $types[ $r->type ], $r->title, $edit );
	}
	// Pictures kept by address: series, sheikhs, slides, «عن الجمعية».
	$urls = array();
	foreach ( array( 'tawhed_series' => array( 'tawhed_image', 'ser', 'series' ), 'tawhed_sheikh' => array( 'tawhed_photo', 'shk', tawhed_people_screen() ) ) as $tax => list( $meta, $g, $screen ) ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
		foreach ( $terms as $t ) {
			$u = (string) get_term_meta( $t->term_id, $meta, true );
			if ( $u ) {
				$urls[] = array( $u, $g, $t->name, tawhed_manage_url( $screen, array( 'edit' => $t->term_id ) ) );
			}
		}
	}
	foreach ( (array) get_option( 'tawhed_slides', array() ) as $s ) {
		if ( ! empty( $s['image'] ) ) {
			$urls[] = array( $s['image'], 'sld', $s['title'] ?? '', tawhed_manage_url( 'slider' ) );
		}
	}
	$urls = array_merge( $urls, (array) apply_filters( 'tawhed_media_urls', array() ) ); // a child theme's own pictures: [ address, group, title, edit address ]
	foreach ( tawhed_identity_pictures() as $v => $label ) { // «هوية الموقع»
		if ( '' !== (string) $v ) {
			$urls[] = array( $v, 'site', $label, tawhed_manage_url( 'identity' ) );
		}
	}
	$about = get_option( 'tawhed_about' );
	if ( is_array( $about ) ) {
		if ( ! empty( $about['photo'] ) ) {
			$urls[] = array( $about['photo'], 'shk', 'صورة «عن الشيخ»', tawhed_manage_url( 'about' ) );
		}
		if ( ! empty( $about['logo'] ) ) {
			$urls[] = array( $about['logo'], 'site', 'شعار «عن الجمعية»', tawhed_manage_url( 'about' ) );
		}
		foreach ( (array) ( $about['cards'] ?? array() ) as $c ) {
			if ( ! empty( $c['image'] ) ) {
				$urls[] = array( $c['image'], 'site', 'عن الجمعية: ' . ( $c['title'] ?? '' ), tawhed_manage_url( 'about' ) );
			}
		}
	}
	// The site's icon, the seasons' covers, and the pictures inside the texts: without them a picture in use was offered as
	// «غير مستعملة», and deleted for good (26 Dec 2026).
	$add( get_option( 'site_icon' ), 'site', 'أيقونة الموقع', tawhed_manage_url( 'identity' ) );
	$add( ( (array) get_option( 'tawhed_brand', array() ) )['icon_id'] ?? 0, 'site', 'أيقونة الموقع', tawhed_manage_url( 'identity' ) );
	foreach ( (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->termmeta} WHERE meta_key = 'tawhed_cover' AND meta_value <> ''" ) as $u ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$urls[] = array( $u, 'site', 'غلاف موسم', tawhed_manage_url( 'seasons' ) );
	}
	$rows = $wpdb->get_results( "SELECT ID, post_title, post_type, post_content FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status NOT IN ('trash','auto-draft','inherit') AND ( post_content LIKE '%<img%' OR post_content LIKE '%wp-image-%' )" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $rows as $r ) {
		$edit = isset( $keyof[ $r->post_type ] ) && function_exists( 'tawhed_screen_url' ) ? tawhed_screen_url( $keyof[ $r->post_type ], 'editor', (int) $r->ID ) : get_edit_post_link( (int) $r->ID, 'raw' );
		preg_match_all( '/wp-image-(\d+)/', $r->post_content, $m );
		foreach ( array_unique( $m[1] ) as $a ) {
			$add( $a, $types[ $r->post_type ], $r->post_title, $edit );
		}
		preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $r->post_content, $m );
		foreach ( array_unique( $m[1] ) as $u ) {
			$urls[] = array( html_entity_decode( $u ), $types[ $r->post_type ], $r->post_title, $edit );
		}
	}
	if ( $urls ) {
		$base  = wp_get_upload_dir()['baseurl'];
		$paths = array();
		foreach ( $urls as $i => $u ) {
			$p = tawhed_media_rel_path( $u[0], $base );
			if ( '' !== $p ) {
				$paths[ $p ][] = $i;
			}
		}
		if ( $paths ) {
			$list = implode( ',', array_map( fn( $p ) => "'" . esc_sql( $p ) . "'", array_keys( $paths ) ) );
			$hits = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN ($list)" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( (array) $hits as $h ) {
				foreach ( $paths[ $h->meta_value ] ?? array() as $i ) {
					$add( $h->post_id, $urls[ $i ][1], $urls[ $i ][2], $urls[ $i ][3] );
				}
			}
		}
	}
	set_transient( 'tawhed_media_usage', $use, 10 * MINUTE_IN_SECONDS );
	return $use;
}

/** An uploads address → the original file's path as WordPress keeps it (2026/12/x.png), without size suffixes. */
function tawhed_media_rel_path( $url, $base ) {
	$url  = strtok( (string) $url, '?#' );
	$base = preg_replace( '#^https?:#', '', untrailingslashit( $base ) );
	$bare = preg_replace( '#^https?:#', '', $url );
	if ( 0 !== strpos( $bare, $base . '/' ) ) {
		return '';
	}
	$p = rawurldecode( substr( $bare, strlen( $base ) + 1 ) );
	return preg_replace( '#-(\d+x\d+|\d+w|scaled)(\.[a-z0-9]+)$#i', '$2', $p );
}

foreach ( array( 'save_post', 'deleted_post', 'add_attachment', 'delete_attachment', 'edited_term', 'created_term', 'delete_term', 'update_option_tawhed_slides', 'update_option_tawhed_about', 'add_option_tawhed_slides', 'add_option_tawhed_about', 'add_option_tawhed_identity', 'update_option_tawhed_identity', 'add_option_tawhed_brand', 'update_option_tawhed_brand', 'add_option_site_icon', 'update_option_site_icon' ) as $tawhed_h ) {
	add_action( $tawhed_h, fn() => delete_transient( 'tawhed_media_usage' ) );
}

/** WHERE for a file kind. */
function tawhed_media_mime_where( $g ) {
	switch ( $g ) {
		case 'pdf':
			return "post_mime_type = 'application/pdf'";
		case 'snd':
			return "post_mime_type LIKE 'audio/%'";
		case 'mov':
			return "post_mime_type LIKE 'video/%'";
		case 'doc':
			return "post_mime_type NOT LIKE 'image/%' AND post_mime_type NOT LIKE 'audio/%' AND post_mime_type NOT LIKE 'video/%' AND post_mime_type <> 'application/pdf'";
	}
	return "post_mime_type LIKE 'image/%'";
}

/** The ids of a picture section: used there, or uploaded there and not used anywhere. */
function tawhed_media_group_ids( $g ) {
	global $wpdb;
	$use = tawhed_media_usage();
	$ids = array();
	foreach ( $use as $id => $list ) {
		foreach ( $list as $u ) {
			if ( $u[0] === $g ) {
				$ids[ $id ] = true;
				break;
			}
		}
	}
	$held = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_tawhed_group' AND meta_value = %s", $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $held as $id ) {
		if ( empty( $use[ (int) $id ] ) ) {
			$ids[ (int) $id ] = true;
		}
	}
	return array_keys( $ids );
}

/** Pictures nothing uses and no section holds. */
function tawhed_media_unused_ids() {
	global $wpdb;
	$used = array_keys( tawhed_media_usage() );
	$held = array_map( 'intval', $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_tawhed_group' AND meta_value <> ''" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$all  = array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array_values( array_diff( $all, $used, $held ) );
}

/** One file, as the screen and the editors use it (the editors read url, id, filename, title and sizes.*.url). */
function tawhed_media_item( $p ) {
	$id    = $p->ID;
	$meta  = wp_get_attachment_metadata( $id );
	$file  = (string) get_post_meta( $id, '_wp_attached_file', true );
	$url   = (string) wp_get_attachment_url( $id );
	$sizes = array( 'full' => array( 'url' => $url ) );
	foreach ( array( 'thumbnail', 'medium', 'medium_large', 'large', 'tawhed-card', 'tawhed-wide' ) as $k ) {
		$s = wp_get_attachment_image_src( $id, $k );
		if ( $s && ! empty( $meta['sizes'][ $k ] ) ) {
			$sizes[ $k ] = array( 'url' => $s[0] );
		}
	}
	$size = (int) ( $meta['filesize'] ?? 0 );
	if ( ! $size ) {
		$path = get_attached_file( $id );
		$size = $path && file_exists( $path ) ? (int) filesize( $path ) : 0;
	}
	$uses = array();
	foreach ( tawhed_media_usage()[ $id ] ?? array() as $u ) {
		// Titles and links of where a file is used only for those who may see others' items (an Author would otherwise read
		// the titles of others' drafts: security review); the others see that it is used, not where.
		$uses[] = current_user_can( 'edit_others_posts' ) ? array( 'g' => $u[0], 't' => $u[1], 'e' => $u[2] ) : array( 'g' => $u[0], 't' => 'مادة', 'e' => '' );
	}
	return array(
		'id'       => $id,
		'title'    => get_the_title( $p ),
		'filename' => wp_basename( $file ?: $url ),
		'url'      => $url,
		'thumb'    => ( $sizes['medium']['url'] ?? $sizes['thumbnail']['url'] ?? ( 0 === strpos( $p->post_mime_type, 'image/' ) ? $url : '' ) ),
		'sizes'    => $sizes,
		'mime'     => $p->post_mime_type,
		'size'     => $size,
		'w'        => (int) ( $meta['width'] ?? 0 ),
		'h'        => (int) ( $meta['height'] ?? 0 ),
		'date'     => get_the_date( "j/\u{200F}n/\u{200F}Y", $p ),
		'folder'   => dirname( $file ) === '.' ? '' : dirname( $file ),
		'alt'      => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'caption'  => $p->post_excerpt,
		'desc'     => $p->post_content,
		'group'    => (string) get_post_meta( $id, '_tawhed_group', true ),
		'uses'     => $uses,
	);
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'upload_files' );
		register_rest_route(
			'tawhed/v1',
			'/media/groups',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function () {
					global $wpdb;
					$out = array();
					foreach ( tawhed_media_groups() as $g => list( , , $kind ) ) {
						if ( 'img' === $kind ) {
							$out[ $g ] = count( tawhed_media_group_ids( $g ) );
						} elseif ( 'file' === $kind ) {
							$out[ $g ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND " . tawhed_media_mime_where( $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
						} else {
							$out[ $g ] = count( tawhed_media_unused_ids() );
						}
					}
					return array( 'groups' => $out );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/media',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$g    = sanitize_key( (string) $r['group'] );
					$all  = tawhed_media_groups();
					$kind = $all[ $g ][2] ?? '';
					$per  = 40;
					$page = max( 1, absint( $r['page'] ) );
					$args = array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => $per + 1, 'offset' => ( $page - 1 ) * $per, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true );
					$q    = trim( (string) $r['q'] );
					if ( '' !== $q ) {
						$args['s'] = $q;
					}
					if ( 'img' === $kind || 'none' === $kind ) {
						$ids              = 'img' === $kind ? tawhed_media_group_ids( $g ) : tawhed_media_unused_ids();
						$args['post__in'] = $ids ? $ids : array( 0 );
					} elseif ( 'file' === $kind ) {
						$ids              = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND " . tawhed_media_mime_where( $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
						$args['post__in'] = $ids ? $ids : array( 0 );
					} else {
						// Every file, or only one kind (the editors' window: image | pdf | audio | video).
						$t = sanitize_key( (string) $r['type'] );
						if ( $t ) {
							$args['post_mime_type'] = 'pdf' === $t ? 'application/pdf' : $t;
						}
					}
					$posts = get_posts( $args );
					$more  = count( $posts ) > $per;
					return array( 'items' => array_map( 'tawhed_media_item', array_slice( $posts, 0, $per ) ), 'more' => $more );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/media/(?P<id>\d+)/group',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
				'callback'            => function ( WP_REST_Request $r ) {
					$g = sanitize_key( (string) $r['group'] );
					if ( 'attachment' !== get_post_type( (int) $r['id'] ) ) {
						return new WP_Error( 'tawhed_media', 'ملف غير موجود', array( 'status' => 404 ) );
					}
					if ( isset( tawhed_media_groups()[ $g ] ) && 'img' === tawhed_media_groups()[ $g ][2] ) {
						update_post_meta( (int) $r['id'], '_tawhed_group', $g );
					} else {
						delete_post_meta( (int) $r['id'], '_tawhed_group' );
					}
					return tawhed_media_item( get_post( (int) $r['id'] ) );
				},
			)
		);
		register_rest_route(
			'tawhed/v1',
			'/media/fetch',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) {
					$url = esc_url_raw( trim( (string) $r['url'] ), array( 'http', 'https' ) );
					if ( ! $url || ! wp_http_validate_url( $url ) ) {
						return new WP_Error( 'tawhed_media', 'الرابط غير صالح', array( 'status' => 400 ) );
					}
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$tmp = download_url( $url, 30 );
					if ( is_wp_error( $tmp ) ) {
						return new WP_Error( 'tawhed_media', 'تعذّر تنزيل الملف من الرابط', array( 'status' => 400 ) );
					}
					$name = sanitize_file_name( rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
					if ( ! pathinfo( $name, PATHINFO_EXTENSION ) ) {
						$mime = wp_get_image_mime( $tmp );
						$ext  = $mime ? array_search( $mime, array( 'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' ), true ) : '';
						$name = ( $name ?: 'file' ) . ( $ext ? '.' . $ext : '' );
					}
					$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0 );
					if ( is_wp_error( $id ) ) {
						wp_delete_file( $tmp );
						return new WP_Error( 'tawhed_media', 'نوع الملف غير مسموح أو تعذّر حفظه', array( 'status' => 400 ) );
					}
					$g = sanitize_key( (string) $r['group'] );
					if ( isset( tawhed_media_groups()[ $g ] ) && 'img' === tawhed_media_groups()[ $g ][2] && wp_attachment_is_image( $id ) ) {
						update_post_meta( $id, '_tawhed_group', $g );
					}
					return tawhed_media_item( get_post( $id ) );
				},
			)
		);
	}
);

/** The library's script and style, for the screen and for the window in the editors. */
function tawhed_enqueue_media_library() {
	wp_enqueue_style( 'tawhed-media', TAWHED_URI . '/assets/admin/media.css', array( 'tawhed-admin' ), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/admin/media.css' ) : TAWHED_VERSION );
	wp_enqueue_script( 'tawhed-media', TAWHED_URI . '/assets/admin/media.js', array( 'wp-api-fetch', 'tawhed-admin-common' ), function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/admin/media.js' ) : TAWHED_VERSION, true );
	$groups = array();
	foreach ( tawhed_media_groups() as $k => list( $label, $icon, $kind ) ) {
		$groups[] = array( 'key' => $k, 'label' => $label, 'icon' => $icon, 'kind' => $kind );
	}
	wp_add_inline_script(
		'tawhed-media',
		'window.TAWHED_MEDIA = ' . wp_json_encode(
			array(
				'groups'  => $groups,
				'maxSize' => (int) wp_max_upload_size(),
				'filesUrl' => tawhed_manage_url( 'files' ),
				'canDelete' => current_user_can( 'delete_posts' ),
				'rest'     => esc_url_raw( rest_url() ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}

// WordPress's media screens → «الوسائط» (its own screen stays reachable with ?tawhed_wp=1).
foreach ( array( 'load-upload.php', 'load-media-new.php' ) as $tawhed_h ) {
	add_action(
		$tawhed_h,
		function () {
			if ( empty( $_GET['tawhed_wp'] ) && empty( $_GET['item'] ) && 'POST' !== $_SERVER['REQUEST_METHOD'] ) { // phpcs:ignore WordPress.Security.NonceVerification
				wp_safe_redirect( tawhed_manage_url( 'media' ) );
				exit;
			}
		}
	);
}
