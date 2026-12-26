<?php
/**
 * «الوسائط» (0.6.8, the owner's design): the media library in sections by use, in place of WordPress's media screen and
 * media window everywhere in the dashboard (assets/admin/media.js).
 *  - Pictures by where they are used: the featured picture of each section's items, the pictures of series, reciters
 *    and sections. A picture uploaded inside a section belongs to it (meta _baraem_group) until it is used.
 *  (Ported from the Altawhed theme.)
 *  - Other files by kind: PDF, audio, video, other documents.
 *  - «غير مستعملة»: pictures nothing uses and no section holds.
 * Files are WordPress attachments as before: uploads go through /wp/v2/media, so each lands in its month's folder
 * (uploads/YYYY/MM) with its date, as in WordPress. Nothing is moved or renamed.
 *
 * GET  baraem/v1/media/groups                → { groups: { key: count } }
 * GET  baraem/v1/media?group=&q=&page=&type= → { items[], more }
 * POST baraem/v1/media/(id)/group  { group } → the section a picture uploaded here belongs to
 * POST baraem/v1/media/fetch       { url, group } → a file from a link, added like an upload
 */

defined( 'ABSPATH' ) || exit;

/** Sections of the library: key => [label, icon, kind]. kind: img (by use) | file (by type) | none. */
function baraem_media_groups() {
	return array(
		'vid'  => array( 'صور الحلقات', 'ti-video', 'img' ),
		'aud'  => array( 'صور الصوتيات', 'ti-headphones', 'img' ),
		'rec'  => array( 'صور التلاوات', 'ti-book-2', 'img' ),
		'ser'  => array( 'صور المسلسلات', 'ti-stack-2', 'img' ),
		'sec'  => array( 'صور الأقسام', 'ti-category', 'img' ),
		'shk'  => array( 'صور القرّاء', 'ti-user', 'img' ),
		'site' => array( 'صور الموقع', 'ti-building-community', 'img' ),
		'pdf'  => array( 'ملفات PDF', 'ti-file-type-pdf', 'file' ),
		'snd'  => array( 'ملفات صوت', 'ti-music', 'file' ),
		'mov'  => array( 'ملفات فيديو', 'ti-movie', 'file' ),
		'doc'  => array( 'مستندات أخرى', 'ti-file-text', 'file' ),
		'none' => array( 'غير مستعملة', 'ti-photo-off', 'none' ),
	);
}

/** Post type => picture section. */
function baraem_media_type_groups() {
	return array( 'baraem_video' => 'vid', 'baraem_audio' => 'aud', 'baraem_recitation' => 'rec', 'page' => 'site', 'post' => 'site' );
}

/**
 * Where every picture is used: attachment id => [ [group, title, edit url], … ]. Kept ten minutes, cleared on any change
 * of content or terms.
 */
function baraem_media_usage() {
	// Two lists: editors see what drafts use too; others only what published items use.
	$ckey   = current_user_can( 'edit_others_posts' ) ? 'baraem_media_usage' : 'baraem_media_usage_pub';
	$cached = get_transient( $ckey );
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
	$types = baraem_media_type_groups();
	$in    = implode( ',', array_map( fn( $t ) => "'" . esc_sql( $t ) . "'", array_keys( $types ) ) );
	$keyof = array();
	foreach ( baraem_sections() as $k => $s ) {
		$keyof[ $s['type'] ] = $k;
	}
	// Featured pictures, one query.
	$rows = $wpdb->get_results( "SELECT m.meta_value AS att, p.ID AS id, p.post_type AS type, p.post_title AS title FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_thumbnail_id' AND p.post_type IN ($in) AND p.post_status " . ( current_user_can( 'edit_others_posts' ) ? "NOT IN ('trash','auto-draft','inherit')" : "= 'publish'" ) ); // others' drafts only for editors. phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( (array) $rows as $r ) {
		$edit = isset( $keyof[ $r->type ] ) && function_exists( 'baraem_screen_url' ) ? baraem_screen_url( $keyof[ $r->type ], 'editor', (int) $r->id ) : get_edit_post_link( (int) $r->id, 'raw' );
		$add( $r->att, $types[ $r->type ], $r->title, $edit );
	}
	// The sections' pictures (kept by attachment id on their terms, inc/term-meta.php).
	foreach ( baraem_cat_taxonomies() as $tax ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			$add( (int) get_term_meta( $t->term_id, 'baraem_image', true ), 'sec', $t->name, get_edit_term_link( $t->term_id, $tax ) );
		}
	}
	// The site's logo (Customizer).
	$add( (int) get_theme_mod( 'custom_logo' ), 'site', 'شعار الموقع', baraem_manage_url( 'options' ) );
	$add( (int) get_theme_mod( 'baraem_share_image' ), 'site', 'صورة المشاركة', baraem_manage_url( 'options' ) );
	// Pictures kept by address: series and reciters.
	$add( get_option( 'site_icon' ), 'site', 'أيقونة الموقع', baraem_manage_url( 'options' ) );
	$urls = array();
	// Pictures inside the texts: without them a picture in use was offered as «غير مستعملة», and deleted (26 Dec 2026).
	$rows = $wpdb->get_results( "SELECT ID, post_title, post_type, post_content FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status NOT IN ('trash','auto-draft','inherit') AND ( post_content LIKE '%<img%' OR post_content LIKE '%wp-image-%' )" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $rows as $r ) {
		$edit = isset( $keyof[ $r->post_type ] ) && function_exists( 'baraem_screen_url' ) ? baraem_screen_url( $keyof[ $r->post_type ], 'editor', (int) $r->ID ) : get_edit_post_link( (int) $r->ID, 'raw' );
		preg_match_all( '/wp-image-(\d+)/', $r->post_content, $m );
		foreach ( array_unique( $m[1] ) as $a ) {
			$add( $a, $types[ $r->post_type ], $r->post_title, $edit );
		}
		preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $r->post_content, $m );
		foreach ( array_unique( $m[1] ) as $u ) {
			$urls[] = array( html_entity_decode( $u ), $types[ $r->post_type ], $r->post_title, $edit );
		}
	}
	foreach ( array( 'baraem_series' => array( 'baraem_image', 'ser', 'series' ), 'baraem_sheikh' => array( 'baraem_photo', 'shk', 'sheikhs' ) ) as $tax => list( $meta, $g, $screen ) ) {
		$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
		foreach ( $terms as $t ) {
			$u = (string) get_term_meta( $t->term_id, $meta, true );
			if ( $u ) {
				$urls[] = array( $u, $g, $t->name, 'series' === $screen ? baraem_manage_url( $screen, array( 'edit' => $t->term_id ) ) : baraem_screen_url( 'recitation', 'library' ) );
			}
		}
	}
	if ( $urls ) {
		$base  = wp_get_upload_dir()['baseurl'];
		$paths = array();
		foreach ( $urls as $i => $u ) {
			$p = baraem_media_rel_path( $u[0], $base );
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
	set_transient( $ckey, $use, 10 * MINUTE_IN_SECONDS );
	return $use;
}

/** An uploads address → the original file's path as WordPress keeps it (2026/12/x.png), without size suffixes. */
function baraem_media_rel_path( $url, $base ) {
	$url  = strtok( (string) $url, '?#' );
	$base = preg_replace( '#^https?:#', '', untrailingslashit( $base ) );
	$bare = preg_replace( '#^https?:#', '', $url );
	if ( 0 !== strpos( $bare, $base . '/' ) ) {
		return '';
	}
	$p = rawurldecode( substr( $bare, strlen( $base ) + 1 ) );
	return preg_replace( '#-(\d+x\d+|\d+w|scaled)(\.[a-z0-9]+)$#i', '$2', $p );
}

foreach ( array( 'save_post', 'deleted_post', 'add_attachment', 'delete_attachment', 'edited_term', 'created_term', 'delete_term', 'update_option_baraem_slides', 'update_option_baraem_about', 'add_option_site_icon', 'update_option_site_icon' ) as $baraem_h ) {
	add_action(
		$baraem_h,
		function () {
			delete_transient( 'baraem_media_usage' );
			delete_transient( 'baraem_media_usage_pub' );
		}
	);
}

/** WHERE for a file kind. */
function baraem_media_mime_where( $g ) {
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
function baraem_media_group_ids( $g ) {
	global $wpdb;
	$use = baraem_media_usage();
	$ids = array();
	foreach ( $use as $id => $list ) {
		foreach ( $list as $u ) {
			if ( $u[0] === $g ) {
				$ids[ $id ] = true;
				break;
			}
		}
	}
	$held = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_baraem_group' AND meta_value = %s", $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $held as $id ) {
		if ( empty( $use[ (int) $id ] ) ) {
			$ids[ (int) $id ] = true;
		}
	}
	return array_keys( $ids );
}

/** Pictures nothing uses and no section holds. */
function baraem_media_unused_ids() {
	global $wpdb;
	$used = array_keys( baraem_media_usage() );
	$held = array_map( 'intval', $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_baraem_group' AND meta_value <> ''" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$all  = array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array_values( array_diff( $all, $used, $held ) );
}

/** One file, as the screen and the editors use it (the editors read url, id, filename, title and sizes.*.url). */
function baraem_media_item( $p ) {
	$id    = $p->ID;
	$meta  = wp_get_attachment_metadata( $id );
	$file  = (string) get_post_meta( $id, '_wp_attached_file', true );
	$url   = (string) wp_get_attachment_url( $id );
	$sizes = array( 'full' => array( 'url' => $url ) );
	foreach ( array( 'thumbnail', 'medium', 'medium_large', 'large', 'baraem-card', 'baraem-wide' ) as $k ) {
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
	foreach ( baraem_media_usage()[ $id ] ?? array() as $u ) {
		// Titles only for those who may see others' items: an Author would read the titles of others' drafts.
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
		'folder'   => baraem_media_folder_label( $file ),
		'alt'      => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		'caption'  => $p->post_excerpt,
		'desc'     => $p->post_content,
		'group'    => (string) get_post_meta( $id, '_baraem_group', true ),
		'uses'     => $uses,
	);
}

add_action(
	'rest_api_init',
	function () {
		$can = fn() => current_user_can( 'upload_files' );
		register_rest_route(
			'baraem/v1',
			'/media/groups',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function () {
					global $wpdb;
					$out = array();
					foreach ( baraem_media_groups() as $g => list( , , $kind ) ) {
						if ( 'img' === $kind ) {
							$out[ $g ] = count( baraem_media_group_ids( $g ) );
						} elseif ( 'file' === $kind ) {
							$out[ $g ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND " . baraem_media_mime_where( $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
						} else {
							$out[ $g ] = count( baraem_media_unused_ids() );
						}
					}
					return array( 'groups' => $out );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/media',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) {
					global $wpdb;
					$g    = sanitize_key( (string) $r['group'] );
					$all  = baraem_media_groups();
					$kind = $all[ $g ][2] ?? '';
					$per  = 40;
					$page = max( 1, absint( $r['page'] ) );
					$args = array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => $per + 1, 'offset' => ( $page - 1 ) * $per, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true );
					$q    = trim( (string) $r['q'] );
					if ( '' !== $q ) {
						$args['s'] = $q;
					}
					if ( 'img' === $kind || 'none' === $kind ) {
						$ids              = 'img' === $kind ? baraem_media_group_ids( $g ) : baraem_media_unused_ids();
						$args['post__in'] = $ids ? $ids : array( 0 );
					} elseif ( 'file' === $kind ) {
						$ids              = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND " . baraem_media_mime_where( $g ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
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
					return array( 'items' => array_map( 'baraem_media_item', array_slice( $posts, 0, $per ) ), 'more' => $more );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/media/(?P<id>\d+)/group',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
				'callback'            => function ( WP_REST_Request $r ) {
					$g = sanitize_key( (string) $r['group'] );
					if ( 'attachment' !== get_post_type( (int) $r['id'] ) ) {
						return new WP_Error( 'baraem_media', 'ملف غير موجود', array( 'status' => 404 ) );
					}
					if ( isset( baraem_media_groups()[ $g ] ) && 'img' === baraem_media_groups()[ $g ][2] ) {
						update_post_meta( (int) $r['id'], '_baraem_group', $g );
					} else {
						delete_post_meta( (int) $r['id'], '_baraem_group' );
					}
					return baraem_media_item( get_post( (int) $r['id'] ) );
				},
			)
		);
		register_rest_route(
			'baraem/v1',
			'/media/fetch',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $r ) {
					$url = esc_url_raw( trim( (string) $r['url'] ), array( 'http', 'https' ) );
					if ( ! $url || ! wp_http_validate_url( $url ) ) {
						return new WP_Error( 'baraem_media', 'الرابط غير صالح', array( 'status' => 400 ) );
					}
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$tmp = baraem_download_capped( $url, 30, 200 * MB_IN_BYTES );
					if ( is_wp_error( $tmp ) ) {
						return new WP_Error( 'baraem_media', 'تعذّر تنزيل الملف من الرابط', array( 'status' => 400 ) );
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
						return new WP_Error( 'baraem_media', 'نوع الملف غير مسموح أو تعذّر حفظه', array( 'status' => 400 ) );
					}
					$g = sanitize_key( (string) $r['group'] );
					if ( isset( baraem_media_groups()[ $g ] ) && 'img' === baraem_media_groups()[ $g ][2] && wp_attachment_is_image( $id ) ) {
						update_post_meta( $id, '_baraem_group', $g );
					}
					return baraem_media_item( get_post( $id ) );
				},
			)
		);
	}
);

/** The library's script and style, for the screen and for the window in the editors. */
function baraem_enqueue_media_library() {
	wp_enqueue_style( 'baraem-media', BARAEM_URI . '/assets/admin/media.css', array( 'baraem-admin' ), function_exists( 'baraem_asset_ver' ) ? baraem_asset_ver( 'assets/admin/media.css' ) : BARAEM_VERSION );
	wp_enqueue_script( 'baraem-media', BARAEM_URI . '/assets/admin/media.js', array( 'wp-api-fetch', 'baraem-admin-common' ), function_exists( 'baraem_asset_ver' ) ? baraem_asset_ver( 'assets/admin/media.js' ) : BARAEM_VERSION, true );
	$groups = array();
	foreach ( baraem_media_groups() as $k => list( $label, $icon, $kind ) ) {
		$groups[] = array( 'key' => $k, 'label' => $label, 'icon' => $icon, 'kind' => $kind );
	}
	wp_add_inline_script(
		'baraem-media',
		'window.BARAEM_MEDIA = ' . wp_json_encode(
			array(
				'groups'  => $groups,
				'maxSize' => (int) wp_max_upload_size(),
				'filesUrl' => baraem_manage_url( 'files' ),
				'canDelete' => current_user_can( 'delete_posts' ),
				'rest'     => esc_url_raw( rest_url() ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}

// WordPress's media screens → «الوسائط» (its own screen stays reachable with ?baraem_wp=1).
foreach ( array( 'load-upload.php', 'load-media-new.php' ) as $baraem_h ) {
	add_action(
		$baraem_h,
		function () {
			if ( empty( $_GET['baraem_wp'] ) && empty( $_GET['item'] ) && 'POST' !== $_SERVER['REQUEST_METHOD'] ) { // phpcs:ignore WordPress.Security.NonceVerification
				wp_safe_redirect( baraem_manage_url( 'media' ) );
				exit;
			}
		}
	);
}

/**
 * A file's folder as shown in «الوسائط»: relative to the site (a file kept outside the uploads folder is stored with its
 * full server path, which is never sent to the browser).
 */
function baraem_media_folder_label( $file ) {
	$dir = wp_normalize_path( dirname( (string) $file ) );
	if ( '.' === $dir ) {
		return '';
	}
	if ( path_is_absolute( $dir ) ) {
		$root = wp_normalize_path( untrailingslashit( ABSPATH ) );
		$dir  = 0 === strpos( $dir, $root . '/' ) ? substr( $dir, strlen( $root ) + 1 ) : basename( $dir );
	}
	return $dir;
}
