<?php
/**
 * Content model: every section of the site, described once, then registered from that description.
 * (Ported from the Altawhed theme's dashboard; reduced to Baraem's three sections.)
 *
 * A section = a post type + (optionally) its own categories + which shared taxonomies it uses + its extra fields.
 * The dashboard's library and editor (inc/admin/sections-admin.php) are built from the same description.
 *
 *   baraem_video       المرئيات   its categories baraem_video_cat are the site's sections (مرح، مغامرات، حكايات، تعلّم)
 *   baraem_audio       الصوتيات   its categories baraem_audio_cat
 *   baraem_recitation  التلاوات   no categories; a reciter (baraem_sheikh) and its surahs
 *
 * Shared taxonomies:
 *   baraem_series   a series (مسلسل); shared by video and audio. Term meta: baraem_image (URL), baraem_color,
 *                   baraem_cat (the section it is listed under), baraem_order.
 *   baraem_sheikh   the reciter of a recitation (internal name kept from the ported code). Term meta: baraem_photo.
 *
 * Section term meta (baraem_video_cat / baraem_audio_cat): baraem_color, baraem_image (attachment id), baraem_order,
 * baraem_hide; edited on WordPress's term screen (inc/term-meta.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sections. Keys:
 *  type        post type            plural / single   labels
 *  archive     public URL of the section list; rewrite: URL of one item
 *  cat         [taxonomy, plural label, URL] for the section's own categories, or null
 *  people      label of the person field or null; people_required
 *  series      can belong to a series
 *  media       what the link must be: video | audio
 *  body        label of the main text and whether it is rich text
 *  fields      extra fields shown in the editor: key => [label, input, required?]
 *  attachments extra files attached to the item
 *  image       the item has its own designed image
 */
function baraem_sections() {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}
	$sections = array(
		'video'      => array(
			'type' => 'baraem_video', 'plural' => 'المرئيات', 'single' => 'حلقة', 'add' => 'إضافة حلقة', 'icon' => 'dashicons-video-alt3', 'ti' => 'ti-video',
			'archive' => 'vid', 'rewrite' => 'vid',
			'cat' => array( 'baraem_video_cat', 'أقسام المرئيات', 'vid/s' ),
			'people' => null, 'people_required' => false, 'series' => true, 'media' => 'video',
			'body' => array( 'الوصف (اختياري)', false ), 'fields' => array(), 'attachments' => false, 'image' => true,
		),
		'audio'      => array(
			'type' => 'baraem_audio', 'plural' => 'الصوتيات', 'single' => 'مادة صوتية', 'add' => 'إضافة مادة صوتية', 'icon' => 'dashicons-format-audio', 'ti' => 'ti-headphones',
			'archive' => 'aud', 'rewrite' => 'aud',
			'cat' => array( 'baraem_audio_cat', 'أقسام الصوتيات', 'aud/s' ),
			'people' => null, 'people_required' => false, 'series' => true, 'media' => 'audio',
			'body' => array( 'الوصف (اختياري)', false ), 'fields' => array(), 'attachments' => false, 'image' => true,
		),
		'recitation' => array(
			'type' => 'baraem_recitation', 'plural' => 'التلاوات', 'single' => 'تلاوة', 'add' => 'إضافة تلاوة', 'icon' => 'dashicons-book', 'ti' => 'ti-book',
			'archive' => 'qur', 'rewrite' => 'qur',
			'cat' => null,
			'people' => 'القارئ', 'people_required' => false, 'series' => false, 'media' => 'audio',
			'body' => array( 'ملاحظة (اختياري)', false ),
			'fields' => array( 'baraem_surah' => array( 'السور', 'surahs', true ), 'baraem_rec_kind' => array( 'النوع', 'reckind', false ) ),
			'attachments' => false, 'image' => true,
		),
	);
	return $sections;
}

/** The section taxonomies (each section's own categories). */
function baraem_cat_taxonomies() {
	return array_values( array_filter( array_map( fn( $s ) => $s['cat'][0] ?? '', baraem_sections() ) ) );
}

/** The post types of every section. */
function baraem_types() {
	return array_values( array_map( fn( $s ) => $s['type'], baraem_sections() ) );
}

function baraem_section_by_type( $post_type ) {
	foreach ( baraem_sections() as $key => $s ) {
		if ( $s['type'] === $post_type ) {
			return array( $key, $s );
		}
	}
	return array( null, null );
}

add_action( 'init', 'baraem_register_content_model' );

function baraem_register_content_model() {
	$sections = baraem_sections();
	$position = 5;
	foreach ( $sections as $s ) {
		register_post_type(
			$s['type'],
			array(
				'labels'        => array(
					'name'               => $s['plural'],
					'singular_name'      => $s['single'],
					'menu_name'          => $s['plural'],
					'add_new'            => $s['add'],
					'add_new_item'       => $s['add'],
					'edit_item'          => 'تعديل ' . $s['single'],
					'search_items'       => 'بحث في ' . $s['plural'],
					'not_found'          => 'لا توجد مواد',
					'not_found_in_trash' => 'لا توجد مواد في المحذوفات',
				),
				'public'        => true,
				'has_archive'   => $s['archive'],
				'rewrite'       => array( 'slug' => $s['rewrite'], 'with_front' => false ),
				'menu_icon'     => $s['icon'],
				'menu_position' => $position++,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
				'show_in_rest'  => true,
			)
		);
		if ( $s['cat'] ) {
			list( $tax, $label, $slug ) = $s['cat'];
			register_taxonomy(
				$tax,
				array( $s['type'] ),
				array(
					'labels'            => array( 'name' => $label, 'singular_name' => 'القسم', 'add_new_item' => 'إضافة قسم', 'edit_item' => 'تعديل القسم', 'search_items' => 'بحث في الأقسام' ),
					'hierarchical'      => true,
					'show_admin_column' => false,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => $slug, 'with_front' => false ),
				)
			);
			// A section's address sits under its items' («vid/s/…» under «vid/…»): WordPress's rule for an item's
			// attachment («vid/<item>/<attachment>») came first and took every section page (a 404). Its own rules first.
			if ( 0 === strpos( $slug, $s['rewrite'] . '/' ) ) {
				$q = preg_quote( $slug, '#' );
				add_rewrite_rule( "^{$q}/([^/]+)/page/?([0-9]{1,})/?$", 'index.php?' . $tax . '=$matches[1]&paged=$matches[2]', 'top' );
				add_rewrite_rule( "^{$q}/([^/]+)/(?:feed/)?(feed|rdf|rss|rss2|atom)/?$", 'index.php?' . $tax . '=$matches[1]&feed=$matches[2]', 'top' );
				add_rewrite_rule( "^{$q}/([^/]+)/?$", 'index.php?' . $tax . '=$matches[1]', 'top' );
			}
		}
	}

	$with_people = array_values( array_map( fn( $s ) => $s['type'], array_filter( $sections, fn( $s ) => $s['people'] ) ) );
	$with_series = array_values( array_map( fn( $s ) => $s['type'], array_filter( $sections, fn( $s ) => $s['series'] ) ) );

	register_taxonomy(
		'baraem_sheikh',
		$with_people,
		array(
			'labels'            => array( 'name' => 'القرّاء', 'singular_name' => 'القارئ', 'add_new_item' => 'إضافة قارئ', 'edit_item' => 'تعديل القارئ', 'search_items' => 'بحث في القرّاء' ),
			'hierarchical'      => false,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'qari', 'with_front' => false ),
			'sort'              => true,
			'args'              => array( 'orderby' => 'term_order' ),
		)
	);
	register_taxonomy(
		'baraem_series',
		$with_series,
		array(
			'labels'            => array( 'name' => 'المسلسلات', 'singular_name' => 'المسلسل', 'add_new_item' => 'إضافة مسلسل', 'edit_item' => 'تعديل المسلسل', 'search_items' => 'بحث في المسلسلات' ),
			'hierarchical'      => false,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'ser', 'with_front' => false ),
		)
	);

	$term_meta = array(
		'baraem_sheikh' => array(
			'baraem_photo' => 'url',
			'baraem_title' => 'string',
			'baraem_late'  => 'boolean',
			'baraem_order' => 'integer',
		),
		'baraem_series' => array(
			'baraem_image' => 'url',     // the series' picture (URL)
			'baraem_color' => 'color',   // its own colour; else its section's
			'baraem_cat'   => 'integer', // the section (a term of baraem_video_cat / baraem_audio_cat) it is listed under
			'baraem_order' => 'integer', // position among its section's series
		),
	);
	foreach ( $term_meta as $taxonomy => $keys ) {
		foreach ( $keys as $key => $type ) {
			register_term_meta(
				$taxonomy,
				$key,
				array(
					'type'              => in_array( $type, array( 'url', 'color' ), true ) ? 'string' : $type,
					'single'            => true,
					'show_in_rest'      => true,
					// Closures, not PHP built-ins: WordPress passes extra arguments, which built-ins reject on PHP 8.
					'sanitize_callback' => array(
						'string'  => fn( $v ) => sanitize_text_field( (string) $v ),
						'url'     => fn( $v ) => esc_url_raw( (string) $v ),
						'color'   => fn( $v ) => (string) sanitize_hex_color( (string) $v ),
						'boolean' => fn( $v ) => rest_sanitize_boolean( $v ),
						'integer' => fn( $v ) => (int) $v,
					)[ $type ],
					'auth_callback'     => fn() => current_user_can( 'manage_categories' ),
				)
			);
		}
	}

	// Item details. The player is chosen from the link; nothing is embedded by hand.
	$post_meta = array(
		'baraem_media_url'    => array( 'string', fn( $v ) => esc_url_raw( (string) $v ) ),
		'baraem_media_kind'   => array( 'string', fn( $v ) => sanitize_key( (string) $v ) ), // youtube | drive | file
		'baraem_youtube_id'   => array( 'string', fn( $v ) => sanitize_text_field( (string) $v ) ),
		'baraem_is_short'     => array( 'boolean', fn( $v ) => rest_sanitize_boolean( $v ) ),
		'baraem_series_order' => array( 'integer', fn( $v ) => absint( $v ) ), // the episode's number in its series
		'baraem_duration'     => array( 'integer', fn( $v ) => absint( $v ) ), // seconds
		'baraem_surah'        => array( 'integer', fn( $v ) => absint( $v ) ), // 1–114: the first of the recitation's surahs
		'baraem_surahs'       => array( 'string', fn( $v ) => implode( ',', array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $v ) ), fn( $n ) => $n >= 1 && $n <= 114 ) ) ), 0, 114 ) ) ),
		'baraem_rec_kind'     => array( 'string', fn( $v ) => in_array( $v, array( 'mixed', 'dua' ), true ) ? $v : '' ),
	);
	foreach ( $sections as $s ) {
		foreach ( $post_meta as $key => list( $type, $sanitize ) ) {
			register_post_meta(
				$s['type'],
				$key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $sanitize,
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
		register_post_meta(
			$s['type'],
			'baraem_attachments',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => 'baraem_sanitize_attachments',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'properties'           => array( 'title' => array( 'type' => 'string' ), 'url' => array( 'type' => 'string' ) ),
							'additionalProperties' => false,
						),
					),
				),
			)
		);
	}
}

function baraem_sanitize_attachments( $value ) {
	$out = array();
	foreach ( (array) $value as $row ) {
		$url = esc_url_raw( $row['url'] ?? '' );
		if ( $url ) {
			$out[] = array( 'title' => sanitize_text_field( $row['title'] ?? '' ), 'url' => $url );
		}
	}
	return $out;
}

// A cheap field with each item's picture URL for the dashboard cards, instead of embedding whole media records.
add_action(
	'rest_api_init',
	function () {
		foreach ( baraem_sections() as $s ) {
			register_rest_field(
				$s['type'],
				'baraem_thumb',
				array(
					'get_callback' => fn( $p ) => baraem_ep_thumb( $p['id'], 'medium_large' ) ?: (string) get_the_post_thumbnail_url( $p['id'], 'medium_large' ),
					'schema'       => array( 'type' => 'string', 'context' => array( 'view', 'edit' ) ),
				)
			);
		}
	}
);

/*
 * A series is listed under one section. When an item is saved with a series that has none yet, the series takes the
 * item's section (the first one chosen), so a new series shows on its section's page with no further step.
 */
add_action(
	'set_object_terms',
	function ( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( ! in_array( $taxonomy, array_merge( array( 'baraem_series' ), baraem_cat_taxonomies() ), true ) ) {
			return;
		}
		list( , $s ) = baraem_section_by_type( get_post_type( $object_id ) );
		if ( ! $s || ! $s['series'] || ! $s['cat'] ) {
			return;
		}
		$series = wp_get_object_terms( $object_id, 'baraem_series', array( 'fields' => 'ids' ) );
		$cats   = wp_get_object_terms( $object_id, $s['cat'][0], array( 'fields' => 'ids' ) );
		if ( is_wp_error( $series ) || is_wp_error( $cats ) || ! $series || ! $cats ) {
			return;
		}
		foreach ( $series as $sid ) {
			if ( ! (int) get_term_meta( $sid, 'baraem_cat', true ) ) {
				update_term_meta( $sid, 'baraem_cat', (int) $cats[0] );
			}
		}
	},
	10,
	4
);

/** The reciter's name and photo, the way the dashboard shows a person (kept from the ported code's sheikh format). */
function baraem_sheikh_parts( $term ) {
	$term = get_term( $term, 'baraem_sheikh' );
	if ( ! $term || is_wp_error( $term ) ) {
		return array( 'title' => '', 'name' => '', 'late' => false, 'photo' => '' );
	}
	$kind = baraem_sheikh_kind( $term );
	return array(
		'title' => 'dr' === $kind ? 'د/' : ( 'sheikh' === $kind ? 'الشيخ/' : '' ),
		'name'  => $term->name,
		'late'  => (bool) get_term_meta( $term->term_id, 'baraem_late', true ),
		'photo' => (string) get_term_meta( $term->term_id, 'baraem_photo', true ),
	);
}

/** sheikh | dr | none: a reciter has no title unless one was chosen. */
function baraem_sheikh_kind( $term ) {
	$t = (string) get_term_meta( is_object( $term ) ? $term->term_id : (int) $term, 'baraem_title', true );
	return in_array( $t, array( 'sheikh', 'dr' ), true ) ? $t : 'none';
}

function baraem_sheikh_display( $term ) {
	$p = baraem_sheikh_parts( $term );
	return trim( $p['title'] . ' ' . $p['name'] );
}

/** A series' picture: its own, else its first episode's (lowest number, then oldest). */
function baraem_series_image( $term_id, $kind = 'card' ) {
	$own = (string) get_term_meta( (int) $term_id, 'baraem_image', true );
	if ( '' !== $own ) {
		return $own;
	}
	$key = 'baraem_simg_' . (int) $term_id . '_' . $kind;
	$hit = get_transient( $key );
	if ( false !== $hit ) {
		return (string) $hit;
	}
	$ids = get_posts(
		array(
			'post_type'      => baraem_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => array( 'date' => 'ASC' ),
			'tax_query'      => array( array( 'taxonomy' => 'baraem_series', 'terms' => (int) $term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$url = $ids ? ( baraem_ep_thumb( $ids[0], 'wide' === $kind ? 'large' : 'medium_large' ) ?: baraem_img_url( get_post_thumbnail_id( $ids[0] ), $kind ) ) : '';
	set_transient( $key, $url, 12 * HOUR_IN_SECONDS );
	return $url;
}

/** An asset's version: the theme's, plus the file's time, so an edited file reaches browsers at once. */
function baraem_asset_ver( $rel ) {
	$file = BARAEM_DIR . '/' . ltrim( (string) $rel, '/' );
	return BARAEM_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
}

/**
 * Something the public pages show changed (an item, a series, a section): their cached parts are dropped.
 * (The ported dashboard code calls this after its bulk changes.)
 */
function baraem_front_invalidate() {
	// Once per request, at its end: a batch of the import saves forty items, and the caches are dropped once.
	static $queued = false;
	if ( ! $queued ) {
		$queued = true;
		add_action( 'shutdown', 'baraem_front_invalidate_now' );
	}
	return true;
}

function baraem_front_invalidate_now() {
	global $wpdb;
	if ( function_exists( 'baraem_flush_drawer' ) ) {
		baraem_flush_drawer();
	}
	delete_transient( 'baraem_media_usage' );
	delete_transient( 'baraem_media_usage_pub' );
	delete_transient( 'baraem_search_idx' ); // the live search's list
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_baraem\_simg\_%' OR option_name LIKE '\_transient\_timeout\_baraem\_simg\_%' OR option_name LIKE '\_transient\_baraem\_cover\_%' OR option_name LIKE '\_transient\_timeout\_baraem\_cover\_%' OR option_name LIKE '\_transient\_baraem\_sids\_%' OR option_name LIKE '\_transient\_timeout\_baraem\_sids\_%' OR option_name LIKE '\_transient\_baraem\_fsec\_%' OR option_name LIKE '\_transient\_timeout\_baraem\_fsec\_%'" );
	if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
		wp_cache_flush_group( 'transient' );
	}
}
add_action( 'deleted_post', fn( $id, $post = null ) => $post && in_array( $post->post_type, baraem_types(), true ) && baraem_front_invalidate(), 10, 2 );
add_action( 'save_post', fn( $id ) => in_array( get_post_type( $id ), baraem_types(), true ) && baraem_front_invalidate() );
foreach ( array( 'created_term', 'edited_term', 'delete_term' ) as $baraem_hook ) {
	add_action(
		$baraem_hook,
		function ( $term_id, $tt_id, $taxonomy ) {
			if ( in_array( $taxonomy, array_merge( array( 'baraem_series' ), baraem_cat_taxonomies() ), true ) ) {
				baraem_front_invalidate();
			}
		},
		10,
		3
	);
}

// The link rules are rebuilt once after each new version of the theme (new rules, such as the sections' above, apply
// with no visit to «Settings → Permalinks»).
add_action(
	'init',
	function () {
		if ( get_option( 'baraem_rewrite_ver' ) !== BARAEM_VERSION ) {
			flush_rewrite_rules( false );
			// Marked when done: WordPress writes the rules on wp_loaded (10), so a request that stops before it leaves them to the next.
			add_action( 'wp_loaded', function () { update_option( 'baraem_rewrite_ver', BARAEM_VERSION, true ); }, 20 );
		}
	},
	99
);
