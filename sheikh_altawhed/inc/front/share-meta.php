<?php
/**
 * How a link to the site looks when it is shared (WhatsApp, Facebook, Telegram, X …) and in search results:
 * the page's title, a short description and its picture.
 *   an item           its own picture (else the YouTube picture), its text or question
 *   a sheikh           his photo; a series: its picture
 *   any other page     assets/site/share-default.jpg (the site's mark and name)
 * Left to an SEO plugin when one is active (Yoast, Rank Math, All in One SEO), so the tags are never doubled.
 */

defined( 'ABSPATH' ) || exit;

/** The site's picture for shared links: the logo when it is not a wide strip, else the sheikh's photo, else the site icon. */
function tawhed_share_site_image( $logo, $photo ) {
	$wide = false;
	if ( $logo ) {
		$id   = attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', (string) $logo ) );
		$m    = $id ? wp_get_attachment_metadata( $id ) : array();
		$size = ( ! empty( $m['width'] ) && ! empty( $m['height'] ) ) ? array( (int) $m['width'], (int) $m['height'] ) : array( 0, 0 );
		if ( ! $size[0] && preg_match( '/-(\d+)x(\d+)\.\w+$/', (string) $logo, $wh ) ) {
			$size = array( (int) $wh[1], (int) $wh[2] ); // a sized copy's own name says its size
		}
		$wide = $size[1] > 0 && $size[0] / $size[1] > 2;
	}
	if ( $logo && ! $wide ) {
		return $logo;
	}
	return $photo ?: ( get_site_icon_url( 512 ) ?: (string) $logo );
}

function tawhed_share_meta() {
	$site  = get_bloginfo( 'name' );
	$desc  = tawhed_site_desc();
	$ident = tawhed_identity();
	$skp   = tawhed_site_sheikh_id() ? tawhed_sheikh_parts( tawhed_site_sheikh_id() ) : array( 'photo' => '' );
	// The picture of a shared link (owner, 13 Dec 2026): never the Altawhed site's own picture (assets/site/share-default.jpg
	// is altawhed.net's), and not a wide strip of a logo, which WhatsApp and Facebook cut: the sheikh's photo then.
	$image = tawhed_share_site_image( $ident['logo'], $skp['photo'] );
	$type  = 'website';
	$title = html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' );
	$url   = home_url( add_query_arg( array(), $GLOBALS['wp']->request ? '/' . $GLOBALS['wp']->request . '/' : '/' ) );
	$short = fn( $t ) => wp_html_excerpt( trim( preg_replace( '/\s+/u', ' ', (string) $t ) ), 190, '…' );

	// The home page as the site itself (owner, 13 Dec 2026: a static front page was shared as «الصفحة الرئيسية»).
	if ( is_singular() && ! is_front_page() && ! post_password_required() ) {
		$id    = get_queried_object_id();
		$url   = get_permalink( $id );
		$title = get_the_title( $id );
		$type  = 'article';
		list( $key ) = tawhed_section_by_type( get_post_type( $id ) );
		$text  = 'consult' === $key ? (string) get_post_meta( $id, 'tawhed_question', true ) : '';
		if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
			$text = has_excerpt( $id ) ? get_the_excerpt( $id ) : tawhed_plain_text( get_post_field( 'post_content', $id ), $title );
		}
		$text = trim( wp_strip_all_tags( $text ) );
		if ( '' !== $text ) {
			$desc = $short( $text );
		} elseif ( $key ) {
			$who  = get_the_terms( $id, 'tawhed_sheikh' );
			$desc = tawhed_sections()[ $key ]['single'] . ( $who && ! is_wp_error( $who ) ? ' – ' . tawhed_sheikh_fullname( $who[0] ) : '' ) . ' | ' . $site;
		}
		$pic = function_exists( 'tawhed_post_img' ) ? tawhed_post_img( $id, 'wide' ) : get_the_post_thumbnail_url( $id, 'large' );
		$yt  = (string) get_post_meta( $id, 'tawhed_youtube_id', true );
		if ( $pic ) {
			$image = $pic;
		} elseif ( preg_match( '/^[\w-]{11}$/', $yt ) ) {
			$image = 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg';
		}
	} elseif ( is_tax( 'tawhed_sheikh' ) ) {
		$t     = get_queried_object();
		$url   = get_term_link( $t );
		$parts = tawhed_sheikh_parts( $t );
		$title = html_entity_decode( wp_strip_all_tags( tawhed_sheikh_display( $t ) ) ) . ' – ' . $site;
		$desc  = $t->description ? $short( wp_strip_all_tags( $t->description ) ) : 'مواد ' . tawhed_sheikh_fullname( $t ) . ' على ' . $site . ': مرئيات، وصوتيات، وسلاسل علمية.';
		if ( ! empty( $parts['photo'] ) ) {
			$image = $parts['photo'];
		}
	} elseif ( is_tax( 'tawhed_series' ) ) {
		$t    = get_queried_object();
		$url  = get_term_link( $t );
		$desc = $t->description ? $short( wp_strip_all_tags( $t->description ) ) : 'سلسلة علمية من ' . $t->count . ' ' . ( $t->count > 10 ? 'درسًا' : 'دروس' ) . ' على ' . $site . '.';
		$pic  = tawhed_series_image( $t->term_id );
		if ( $pic ) {
			$image = $pic;
		}
	}
	if ( is_wp_error( $url ) ) {
		$url = home_url( '/' );
	}

	// WhatsApp and Facebook drop a picture whose address has raw spaces or Arabic letters: encoded here.
	$image = tawhed_safe_url( $image );
	$tags  = array(
		'description'         => $desc,
		'og:site_name'        => $site,
		'og:locale'           => 'ar_AR',
		'og:type'             => $type,
		'og:title'            => $title,
		'og:description'      => $desc,
		'og:url'              => $url,
		'og:image'            => $image,
		'twitter:card'        => 'summary_large_image',
		'twitter:title'       => $title,
		'twitter:description' => $desc,
		'twitter:image'       => $image,
	);
	foreach ( $tags as $k => $v ) {
		if ( '' === (string) $v ) {
			continue; // an empty tag only confuses the reader (no picture: none named)
		}
		$attr = ( 0 === strpos( $k, 'og:' ) ) ? 'property' : 'name';
		echo '<meta ' . $attr . '="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- $attr is one of two fixed words
	}
}

add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || is_404() || ! apply_filters( 'tawhed_share_meta', true ) ) {
			return;
		}
		tawhed_share_meta();
	},
	5
);
