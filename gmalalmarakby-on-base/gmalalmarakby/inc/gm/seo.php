<?php
/**
 * What search engines and shared links read of a page: its address, title, description, picture and kind, once each.
 * The original theme's tags, fed by the engine's data. Left to an SEO plugin when one is on (Yoast, Rank Math, All in One
 * SEO, SEOPress), so nothing is said twice.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'tawhed_share_meta', '__return_false' ); // the parent's tags: these are in their place

function gm_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

/** Words for a preview: no tags, no addresses, one line. */
function gm_seo_text( $text, $words = 32 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', tawhed_plain_text( $words ? mb_substr( (string) $text, 0, 6000 ) : (string) $text ) ) );
	return $words ? wp_trim_words( $text, $words, '…' ) : $text;
}

/** A picture by its address: { url, w, h } (its «large» copy when it is in the media library). */
function gm_seo_image( $url ) {
	$id = attachment_url_to_postid( $url );
	$i  = $id ? wp_get_attachment_image_src( $id, 'large' ) : null;
	return $i ? array( 'url' => $i[0], 'w' => (int) $i[1], 'h' => (int) $i[2] ) : array( 'url' => $url, 'w' => 0, 'h' => 0 );
}

/** The site's own picture: the one chosen in «شكل الواجهة», else the hero's, else the theme's. */
function gm_seo_site_image() {
	foreach ( array( 'social_img', 'hero_bg' ) as $k ) {
		if ( '' !== gm_look( $k ) ) {
			return gm_seo_image( gm_look( $k ) );
		}
	}
	return array( 'url' => gm_img( 'social.jpg' ), 'w' => 1200, 'h' => 630 );
}

/** What the page says of itself: { title, desc, url, type, img {url,w,h}, alt, times }. */
function gm_seo() {
	$site = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$s    = array( 'title' => gm_seo_text( wp_get_document_title(), 0 ), 'desc' => gm_seo_text( tawhed_site_desc() ), 'url' => home_url( '/' ), 'type' => 'website', 'img' => null, 'alt' => $site, 'times' => array() );
	$n    = max( 1, (int) get_query_var( 'paged' ) );
	$at   = fn( $url ) => $n > 1 && $url && ! is_wp_error( $url ) ? (string) get_pagenum_link( $n, false ) : ( is_wp_error( $url ) ? home_url( '/' ) : (string) $url );
	$page = tawhed_known_page();
	if ( $page ) {
		if ( 'topic' === $page ) {
			$s['url']  = $at( gm_topic_current()->url );
			$s['desc'] = gm_seo_text( gm_topic_current()->terms[0]->description ) ?: gm_topic_current()->name . ' — ' . $site;
		} elseif ( 'season' === $page ) {
			$t        = tawhed_season_current();
			$s['url'] = tawhed_season_url( $t );
			if ( $t ) {
				$s['desc'] = gm_seo_text( $t->tw['desc'] ?? '' ) ?: $s['desc'];
				$s['img']  = ! empty( $t->tw['cover'] ) ? gm_seo_image( $t->tw['cover'] ) : null;
			}
		} else {
			$s['url'] = tawhed_url( 'about' === $page ? 'about' : ( 'library' === $page ? 'library' : 'series' ) );
			if ( 'about' === $page && '' !== tawhed_about_sheikh()['photo'] ) {
				$s['img'] = gm_seo_image( tawhed_about_sheikh()['photo'] );
			}
		}
	} elseif ( is_front_page() ) {
		$s['title'] = $site; // the site's name, not the page's own («الرئيسية»)
	} elseif ( is_singular() ) {
		$p          = get_queried_object();
		$key        = gm_key( $p );
		$s['url']   = (string) get_permalink( $p );
		$s['title'] = gm_seo_text( get_the_title( $p ), 0 );
		$s['alt']   = $s['title'];
		$text       = '';
		if ( ! post_password_required( $p ) ) {
			$text = 'consult' === $key ? gm_question( $p->ID ) : '';
			$text = gm_seo_text( '' !== $text ? $text : ( has_excerpt( $p ) ? $p->post_excerpt : $p->post_content ) );
		}
		$s['desc'] = '' !== $text ? $text : trim( gm_single_label( $key ) . ' — ' . $site, ' —' );
		if ( $key ) {
			$s['type']  = 'article';
			$s['times'] = array( get_the_date( 'c', $p ), get_the_modified_date( 'c', $p ) );
		}
		$tid = (int) get_post_thumbnail_id( $p );
		$i   = $tid ? wp_get_attachment_image_src( $tid, 'large' ) : null;
		if ( $i ) {
			$s['img'] = array( 'url' => $i[0], 'w' => (int) $i[1], 'h' => (int) $i[2] );
			$s['alt'] = trim( (string) get_post_meta( $tid, '_wp_attachment_image_alt', true ) ) ?: $s['title'];
		} elseif ( $key && '' !== ( $yt = gm_media( $p )['yt'] ) ) {
			$s['img'] = array( 'url' => gm_yt_poster( $yt ), 'w' => 480, 'h' => 360 );
		} elseif ( '' !== ( $def = gm_default_thumb( $key, true ) ) ) {
			$s['img'] = array( 'url' => $def, 'w' => 1200, 'h' => 630 );
		}
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$t          = get_queried_object();
		$s['url']   = $at( get_term_link( $t ) );
		$s['title'] = gm_seo_text( $t->name, 0 );
		$s['desc']  = gm_seo_text( $t->description ) ?: $s['title'] . ' — ' . $site;
		$pic        = 'tawhed_series' === $t->taxonomy ? gm_series_image( $t->term_id ) : '';
		if ( $pic ) {
			$s['img'] = gm_seo_image( $pic );
		}
	} elseif ( is_post_type_archive() ) {
		$t         = get_query_var( 'post_type' );
		$key       = gm_key( (string) ( is_array( $t ) ? reset( $t ) : $t ) );
		$s['url']  = $at( gm_archive_url( $key ) );
		$s['desc'] = gm_plural( $key ) . ' — ' . $site;
	} elseif ( is_search() ) {
		$s['url'] = (string) get_search_link();
	} elseif ( ! is_404() ) {
		$s['url'] = (string) get_pagenum_link( $n, false );
	}
	$s['img'] = $s['img'] ?: gm_seo_site_image();
	// WhatsApp and Facebook drop a picture whose address has raw spaces or Arabic letters.
	$s['img']['url'] = tawhed_safe_url( set_url_scheme( $s['img']['url'], is_ssl() ? 'https' : null ) );
	return $s;
}

add_action(
	'wp_head',
	function () {
		if ( gm_seo_plugin() ) {
			return;
		}
		remove_action( 'wp_head', 'rel_canonical' ); // WordPress's own would repeat the one below
		$s = gm_seo();
		if ( is_404() ) {
			$s['url'] = '';
		}
		$out = '' !== $s['url'] ? '<link rel="canonical" href="' . esc_url( $s['url'] ) . '">' . "\n" : '';
		foreach (
			array(
				array( 'name', 'description', $s['desc'] ),
				array( 'property', 'og:locale', 'ar_AR' ),
				array( 'property', 'og:type', $s['type'] ),
				array( 'property', 'og:title', $s['title'] ),
				array( 'property', 'og:description', $s['desc'] ),
				array( 'property', 'og:url', $s['url'] ),
				array( 'property', 'og:site_name', html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) ),
				array( 'property', 'article:published_time', $s['times'][0] ?? '' ),
				array( 'property', 'article:modified_time', $s['times'][1] ?? '' ),
				array( 'property', 'og:image', $s['img']['url'] ),
				array( 'property', 'og:image:width', $s['img']['w'] ?: '' ),
				array( 'property', 'og:image:height', $s['img']['h'] ?: '' ),
				array( 'property', 'og:image:alt', $s['alt'] ),
				array( 'name', 'twitter:card', 'summary_large_image' ),
				array( 'name', 'twitter:title', $s['title'] ),
				array( 'name', 'twitter:description', $s['desc'] ),
				array( 'name', 'twitter:image', $s['img']['url'] ),
			) as list( $attr, $name, $value )
		) {
			if ( '' !== (string) $value ) {
				$out .= '<meta ' . $attr . '="' . $name . '" content="' . esc_attr( $value ) . '">' . "\n";
			}
		}
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- each value escaped above
	},
	5
);

// The item for search engines (schema.org).
add_action(
	'wp_head',
	function () {
		$p   = is_singular() ? get_queried_object() : null;
		$key = $p instanceof WP_Post ? gm_key( $p ) : '';
		if ( gm_seo_plugin() || '' === $key || post_password_required( $p ) ) {
			return;
		}
		$s    = gm_seo();
		$sk   = tawhed_site_sheikh_id();
		$data = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'book' === $key ? 'Book' : 'Article',
			'name'             => $s['title'],
			'headline'         => $s['title'],
			'datePublished'    => $s['times'][0],
			'dateModified'     => $s['times'][1],
			'inLanguage'       => 'ar',
			'mainEntityOfPage' => $s['url'],
			'image'            => $s['img']['url'],
			'author'           => array( '@type' => 'Person', 'name' => $sk ? tawhed_sheikh_parts( $sk )['name'] : get_the_author_meta( 'display_name', $p->post_author ) ),
			'publisher'        => array( '@type' => 'Organization', 'name' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) ),
		);
		$m = gm_media( $p );
		if ( in_array( $key, array( 'audio', 'video', 'recitation' ), true ) && '' !== $m['url'] ) {
			$film          = 'video' === $key || $m['yt'] || $m['vimeo'];
			$data['@type'] = $film ? 'VideoObject' : 'AudioObject';
			unset( $data['headline'] );
			$data['description'] = $s['desc'];
			$data['uploadDate']  = $s['times'][0];
			$data['thumbnailUrl'] = $s['img']['url'];
			if ( $m['yt'] || $m['vimeo'] ) {
				$data['embedUrl'] = $m['yt'] ? 'https://www.youtube.com/embed/' . $m['yt'] : 'https://player.vimeo.com/video/' . $m['vimeo'][0];
			} else {
				$data['contentUrl'] = tawhed_safe_url( $m['file'] );
			}
			if ( $m['seconds'] ) {
				$data['duration'] = 'PT' . (int) $m['seconds'] . 'S';
			}
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
	},
	6
);
