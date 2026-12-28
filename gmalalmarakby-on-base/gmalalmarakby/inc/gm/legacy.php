<?php
/**
 * The original theme's content («bawaba» / gmalalmarakby 1.0): its post types and taxonomies, kept known to WordPress as
 * long as an item of theirs is left, so nothing disappears before it is moved to the new sections («نقل المحتوى القديم»,
 * inc/gm/migrate.php). The pages show such items beside the new ones (inc/gm/items.php).
 *
 * WordPress's own posts were the original's articles; those are never «gone», so a post written in WordPress itself is
 * still shown among the articles.
 */

defined( 'ABSPATH' ) || exit;

/** Section key => the post type the original used for it. */
function gm_legacy_types() {
	return array( 'audio' => 'audio_lesson', 'video' => 'video_lesson', 'book' => 'book', 'consult' => 'fatwa', 'article' => 'post' );
}

/** post type => how many items of it are left (any state, the trash too; not WordPress's empty auto-drafts). */
function gm_legacy() {
	static $n = null;
	if ( null !== $n && empty( $GLOBALS['gm_legacy_changed'] ) ) {
		return $n;
	}
	$GLOBALS['gm_legacy_changed'] = false;
	$n = get_option( 'gm_legacy' );
	if ( ! is_array( $n ) ) {
		$n = gm_legacy_count();
		update_option( 'gm_legacy', $n, true );
		// Do any of the posts left (WordPress's own) carry one of the original's topics?
		global $wpdb;
		update_option( 'gm_legacy_topics', (int) (bool) $wpdb->get_var( "SELECT 1 FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'topic' JOIN {$wpdb->posts} p ON p.ID = r.object_id AND p.post_type = 'post' LIMIT 1" ), true ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return $n;
}

function gm_legacy_count( $status = '' ) {
	global $wpdb;
	$types = array_values( gm_legacy_types() );
	$in    = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
	$where = $status ? $wpdb->prepare( 'post_status = %s', $status ) : "post_status NOT IN ('auto-draft','inherit')";
	$out   = array_fill_keys( $types, 0 );
	foreach ( (array) $wpdb->get_results( "SELECT post_type, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type IN ($in) AND $where GROUP BY post_type" ) as $r ) { // phpcs:ignore WordPress.DB -- fixed names
		$out[ $r->post_type ] = (int) $r->n;
	}
	return $out;
}

/** Counted again on the next read. */
function gm_legacy_forget() {
	delete_option( 'gm_legacy' );
	$GLOBALS['gm_legacy_changed'] = true;
}

/** The post type is one of the original's own (not WordPress's «post») and still has items. */
function gm_legacy_left( $type ) {
	return ( gm_legacy()[ $type ] ?? 0 ) > 0;
}
function gm_legacy_any() {
	$n = gm_legacy();
	unset( $n['post'] );
	return array_sum( $n ) > 0;
}

add_action(
	'save_post',
	function ( $id, $post ) {
		if ( in_array( $post->post_type, gm_legacy_types(), true ) ) {
			gm_legacy_forget();
		}
	},
	10,
	2
);
add_action(
	'deleted_post',
	function ( $id, $post = null ) {
		if ( $post && in_array( $post->post_type, gm_legacy_types(), true ) ) {
			gm_legacy_forget();
		}
	},
	10,
	2
);
// Content brought in while another theme was on (an import, a restored copy): counted again.
add_action( 'after_switch_theme', 'gm_legacy_forget' );
add_action( 'import_end', 'gm_legacy_forget' );

// The original's types and taxonomies. Their list pages (/audio/ …) lead to the new ones, which show both
// (inc/gm/front.php); an item's own page stays at its old address until it is moved.
add_action(
	'init',
	function () {
		$names = array( 'audio_lesson' => array( 'الصوتيات (القديمة)', 'audio' ), 'video_lesson' => array( 'المرئيات (القديمة)', 'videos' ), 'fatwa' => array( 'الاستشارات (القديمة)', 'fatwas' ), 'book' => array( 'الكتب (القديمة)', 'books' ) );
		$any   = gm_legacy_any();
		foreach ( $names as $type => list( $label, $slug ) ) {
			if ( ! gm_legacy_left( $type ) || post_type_exists( $type ) ) {
				continue;
			}
			register_post_type(
				$type,
				array(
					'labels'       => array( 'name' => $label, 'singular_name' => $label, 'menu_name' => $label ),
					'public'       => true,
					'has_archive'  => false,
					'rewrite'      => array( 'slug' => $slug, 'with_front' => false ),
					'menu_icon'    => 'dashicons-archive',
					'show_in_rest' => true,
					'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'custom-fields' ),
				)
			);
		}
		// Known too while the articles (posts) that carry a topic are not moved.
		if ( $any || ( gm_legacy_left( 'post' ) && get_option( 'gm_legacy_topics', 'x' ) ) ) {
			$types = array_values( array_filter( array( 'audio_lesson', 'video_lesson', 'book' ), 'post_type_exists' ) );
			if ( ! taxonomy_exists( 'lecture_series' ) ) {
				register_taxonomy( 'lecture_series', $types, array( 'labels' => array( 'name' => 'السلاسل (القديمة)' ), 'hierarchical' => true, 'public' => true, 'show_in_rest' => true, 'rewrite' => array( 'slug' => 'series', 'with_front' => false ) ) );
			}
			if ( ! taxonomy_exists( 'topic' ) ) {
				register_taxonomy( 'topic', array_values( array_filter( gm_legacy_types(), 'post_type_exists' ) ), array( 'labels' => array( 'name' => 'المواضيع (القديمة)' ), 'hierarchical' => true, 'public' => true, 'show_in_rest' => true, 'rewrite' => array( 'slug' => 'topic', 'with_front' => false ) ) );
			}
		}
		// The set of known types changes when the last item of one is moved or comes back: the addresses are written again.
		$sig = md5( implode( ',', array_filter( array_keys( $names ), 'post_type_exists' ) ) . '|' . ( taxonomy_exists( 'topic' ) ? 1 : 0 ) );
		if ( get_option( 'gm_legacy_sig' ) !== $sig ) {
			update_option( 'gm_legacy_sig', $sig, true );
			delete_option( 'tawhed_rewrite_version' ); // the parent (inc/front/routes.php) writes them later in this same request
		}
	},
	9 // before the content model (10): the registering order of the rules does not matter, the old slugs are other words
);

// WordPress's categories and tags of the articles go on working after the articles are moved.
add_action(
	'init',
	function () {
		register_taxonomy_for_object_type( 'category', 'tawhed_article' );
		register_taxonomy_for_object_type( 'post_tag', 'tawhed_article' );
	},
	11
);

/*
 * A menu made in WordPress (المظهر ← القوائم) may point at the original's lists, series and topics. Once those are moved
 * WordPress no longer knows them and would drop the items: they point at the new pages instead.
 */
add_filter(
	'wp_setup_nav_menu_item',
	function ( $item ) {
		if ( empty( $item->type ) ) {
			return $item;
		}
		$type = array_search( $item->object, gm_legacy_types(), true );
		if ( 'post_type_archive' === $item->type && $type ) {
			$new              = tawhed_sections()[ $type ]['type'];
			$item->object     = $new;
			$item->url        = (string) get_post_type_archive_link( $new );
			$item->_invalid   = false;
			$item->type_label = 'أرشيف قسم';
			if ( '' === (string) $item->title ) {
				$item->title = tawhed_sections()[ $type ]['plural'];
			}
		} elseif ( 'post_type' === $item->type && $type && ! post_type_exists( $item->object ) ) {
			$p = get_post( (int) $item->object_id );
			if ( $p && 'trash' !== $p->post_status ) {
				$item->object   = $p->post_type;
				$item->url      = (string) get_permalink( $p );
				$item->title    = '' === (string) $item->post_title ? get_the_title( $p ) : $item->post_title;
				$item->_invalid = false;
			}
		} elseif ( 'taxonomy' === $item->type && in_array( $item->object, array( 'lecture_series', 'topic' ), true ) ) {
			$to = function_exists( 'gm_term_target' ) ? gm_term_target( (int) $item->object_id ) : '';
			if ( $to ) {
				$item->url      = $to;
				$item->_invalid = false;
			}
		}
		// The original's page of articles («المقالات», WordPress's posts page) is the articles' list now.
		if ( 'post_type' === $item->type && 'page' === $item->object && (int) $item->object_id && (int) $item->object_id === (int) get_option( 'page_for_posts' ) && ! is_admin() ) {
			$item->url = (string) get_post_type_archive_link( 'tawhed_article' );
		}
		return $item;
	}
);
add_filter(
	'nav_menu_css_class',
	function ( $classes, $item ) {
		if ( 'page' === $item->object && (int) $item->object_id === (int) get_option( 'page_for_posts' ) && 'articles' === gm_current_key() ) {
			$classes[] = 'current-menu-item';
		}
		// One of the original's series or topics, now a page of the new model.
		if ( 'taxonomy' === $item->type && in_array( $item->object, array( 'lecture_series', 'topic' ), true ) && ! in_array( 'current-menu-item', $classes, true ) && ( is_tax( 'tawhed_series' ) || 'topic' === tawhed_known_page() ) ) {
			$here = is_tax() ? get_term_link( get_queried_object() ) : gm_topic_url( gm_topic_current()->name );
			if ( is_string( $here ) && '' !== $here && $here === $item->url ) {
				$classes[] = 'current-menu-item';
			}
		}
		return $classes;
	},
	10,
	2
);

/*
 * WordPress's own ways of listing «posts» know the articles after they are moved to «المقالات»: the footer's «Archives»
 * and «Recent posts» widgets, the pages of a year or a month, and the site's feed.
 */
add_filter( 'getarchives_where', fn( $where, $args ) => 'post' === ( $args['post_type'] ?? 'post' ) ? str_replace( "post_type = 'post'", "post_type IN ('post','tawhed_article')", $where ) : $where, 10, 2 );
add_filter( 'widget_posts_args', fn( $args ) => array( 'post_type' => gm_types( 'article' ) ) + $args );
add_filter( 'render_block_data', function ( $b ) { // the block of the same name asks for posts itself
	if ( 'core/latest-posts' === ( $b['blockName'] ?? '' ) ) {
		add_action( 'pre_get_posts', 'gm_latest_posts_block' );
	}
	return $b;
} );
function gm_latest_posts_block( $q ) {
	remove_action( 'pre_get_posts', 'gm_latest_posts_block' );
	if ( ! $q->is_main_query() && 'post' === ( $q->get( 'post_type' ) ?: 'post' ) ) {
		$q->set( 'post_type', gm_types( 'article' ) );
	}
}
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && '' === (string) $q->get( 'tawhed_page' ) && ! $q->get( 'post_type' ) && ( $q->is_date() || ( $q->is_feed() && ! $q->is_comment_feed() && ! $q->is_archive() && ! $q->is_search() && ! $q->is_singular() ) ) ) {
			$q->set( 'post_type', gm_types( 'article' ) );
		}
	}
);
