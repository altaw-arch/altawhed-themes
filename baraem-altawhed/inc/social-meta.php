<?php
/**
 * Social previews (Open Graph + Twitter/X cards) and meta description.
 *
 * Skipped automatically when an SEO plugin that prints its own tags is active,
 * so the page never carries two conflicting sets.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Is an SEO plugin handling social tags?
 *
 * @return bool
 */
function baraem_seo_plugin_active() {
	$active = defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	return (bool) apply_filters( 'baraem_seo_plugin_active', $active );
}

/**
 * Plain, trimmed text.
 *
 * @param string $text  Text.
 * @param int    $words Max words.
 * @return string
 */
function baraem_plain( $text, $words = 40 ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $text ), true );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( wp_trim_words( $text, $words, '…' ) );
}

/**
 * Default share image: the one chosen in «خيارات الموقع», or the bundled 1200x630 picture.
 *
 * @return array{url:string,width:int,height:int}
 */
function baraem_default_share_image() {
	$id = (int) get_theme_mod( 'baraem_share_image' );
	if ( $id ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			return array(
				'url'    => $src[0],
				'width'  => (int) $src[1],
				'height' => (int) $src[2],
			);
		}
	}
	return array(
		'url'    => get_template_directory_uri() . '/assets/img/og-default.png',
		'width'  => 1200,
		'height' => 630,
	);
}

/**
 * Image from an attachment ID.
 *
 * @param int $id Attachment ID.
 * @return array|null
 */
function baraem_share_image_from( $id ) {
	if ( ! $id ) {
		return null;
	}
	$src = wp_get_attachment_image_src( $id, 'large' );
	if ( ! $src ) {
		return null;
	}
	return array(
		'url'    => $src[0],
		'width'  => (int) $src[1],
		'height' => (int) $src[2],
	);
}

/**
 * A share picture every app shows: the site's pictures are WebP (inc/images.php), which WhatsApp and LinkedIn often
 * leave out of a link's preview. A picture in the uploads folder that is not JPEG / PNG gets a JPEG copy beside it
 * («…-share.jpg», at most 1200 px wide, made once), and every picture gets its width and height.
 *
 * @param array $img [url, width, height].
 * @return array [url, width, height, type].
 */
function baraem_share_ready( $img ) {
	$url = (string) ( $img['url'] ?? '' );
	$up  = wp_get_upload_dir();
	$rel = '';
	foreach ( array( $up['baseurl'], set_url_scheme( $up['baseurl'], 'http' ), set_url_scheme( $up['baseurl'], 'https' ) ) as $base ) {
		if ( 0 === strpos( $url, $base . '/' ) ) {
			$rel = substr( strtok( $url, '?' ), strlen( $base ) );
			break;
		}
	}
	$file = $rel ? $up['basedir'] . rawurldecode( $rel ) : '';
	if ( ! $file || false !== strpos( $rel, '..' ) || ! is_file( $file ) ) {
		$img['type'] = preg_match( '/\.png$/i', $url ) ? 'image/png' : ( preg_match( '/\.jpe?g$/i', $url ) ? 'image/jpeg' : '' );
		return $img;
	}
	$type = (string) wp_check_filetype( $file )['type'];
	if ( ! in_array( $type, array( 'image/jpeg', 'image/png' ), true ) ) {
		$dest = preg_replace( '/\.[^.\/]+$/', '', $file ) . '-share.jpg';
		if ( ! is_file( $dest ) || filemtime( $dest ) < filemtime( $file ) ) {
			$ed = wp_get_image_editor( $file );
			if ( is_wp_error( $ed ) ) {
				return $img + array( 'type' => $type );
			}
			$size = $ed->get_size();
			if ( $size['width'] > 1200 ) {
				$ed->resize( 1200, null );
			}
			$ed->set_quality( 82 );
			$GLOBALS['baraem_keep_format'] = true; // a JPEG indeed (inc/images.php turns saved copies into WebP)
			$res = $ed->save( $dest, 'image/jpeg' );
			unset( $GLOBALS['baraem_keep_format'] );
			if ( is_wp_error( $res ) ) {
				return $img + array( 'type' => $type );
			}
		}
		$file = $dest;
		$url  = preg_replace( '/\.[^.\/]+$/', '', strtok( $url, '?' ) ) . '-share.jpg';
		$type = 'image/jpeg';
	}
	$dim = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	return array(
		'url'    => $url,
		'width'  => $dim ? (int) $dim[0] : ( $img['width'] ?? '' ),
		'height' => $dim ? (int) $dim[1] : ( $img['height'] ?? '' ),
		'type'   => $type,
	);
}

/**
 * Collect the share data for the current page.
 *
 * @return array
 */
function baraem_share_data() {
	$site  = get_bloginfo( 'name' );
	$data  = array(
		'type'        => 'website',
		'title'       => $site,
		'description' => baraem_opt( 'baraem_share_text' ),
		'url'         => home_url( '/' ),
		'image'       => null,
	);

	if ( is_front_page() || is_home() ) {
		// The site itself: its name, its description and its share picture, even when the home is a page («الأولى»).
		$data['url'] = home_url( '/' );
	} elseif ( is_singular() ) {
		$post          = get_queried_object();
		$data['type']  = 'article';
		$data['title'] = get_the_title( $post );
		$data['url']   = get_permalink( $post );
		$excerpt       = has_excerpt( $post ) ? $post->post_excerpt : $post->post_content;
		$desc          = baraem_plain( $excerpt, 35 );
		if ( in_array( $post->post_type, baraem_types(), true ) ) {
			$series = baraem_post_series( $post->ID );
			if ( $series ) {
				$prefix = $series->name;
				$desc   = $desc ? $desc : 'شاهد «' . $data['title'] . '» من ' . $prefix . ' على ' . $site;
				$data['title'] = $prefix === $data['title'] ? $data['title'] : $data['title'] . ' — ' . $prefix;
				$cover         = baraem_term_cover( $series, 'large' );
				$data['image'] = $cover ? array( 'url' => $cover, 'width' => '', 'height' => '' ) : '';
			}
		}
		if ( $desc ) {
			$data['description'] = $desc;
		}
		$ep    = baraem_ep_thumb( $post->ID, 'large' );
		$thumb = $ep ? array( 'url' => $ep, 'width' => 1280, 'height' => 720 ) : baraem_share_image_from( (int) get_post_thumbnail_id( $post ) );
		if ( $thumb ) {
			$data['image'] = $thumb;
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term          = get_queried_object();
		$data['title'] = $term->name;
		$data['url']   = get_term_link( $term );
		$desc          = baraem_plain( term_description( $term ), 35 );
		$data['description'] = $desc ? $desc : 'كل حلقات «' . $term->name . '» على ' . $site;
		$data['image'] = 'baraem_series' === $term->taxonomy ? '' : baraem_share_image_from( (int) get_term_meta( $term->term_id, 'baraem_image', true ) );
		if ( ! $data['image'] && ( is_category() || is_tax( array_merge( array( 'baraem_series' ), baraem_cat_taxonomies() ) ) ) ) {
			$cover = baraem_term_cover( $term, 'large' );
			if ( $cover ) {
				$data['image'] = array(
					'url'    => $cover,
					'width'  => '',
					'height' => '',
				);
			}
		}
	} elseif ( is_search() ) {
		$data['title'] = 'بحث: ' . get_search_query();
		$data['url']   = get_search_link();
	} else {
		$data['title'] = wp_get_document_title();
	}

	if ( ! $data['image'] ) {
		$data['image'] = baraem_default_share_image();
	}
	$data['image'] = baraem_share_ready( $data['image'] );
	if ( is_wp_error( $data['url'] ) ) {
		$data['url'] = home_url( '/' );
	}

	return apply_filters( 'baraem_share_data', $data );
}

/**
 * Print the tags.
 */
function baraem_social_meta() {
	if ( baraem_seo_plugin_active() || is_404() ) {
		return;
	}
	$d    = baraem_share_data();
	$img  = $d['image'];
	$site = get_bloginfo( 'name' );

	$tags = array(
		array( 'name', 'description', $d['description'] ),
		array( 'property', 'og:locale', 'ar_AR' ),
		array( 'property', 'og:site_name', $site ),
		array( 'property', 'og:type', $d['type'] ),
		array( 'property', 'og:title', $d['title'] ),
		array( 'property', 'og:description', $d['description'] ),
		array( 'property', 'og:url', $d['url'] ),
		array( 'property', 'og:image', $img['url'] ),
		array( 'property', 'og:image:secure_url', set_url_scheme( $img['url'], 'https' ) ),
		array( 'property', 'og:image:width', $img['width'] ),
		array( 'property', 'og:image:height', $img['height'] ),
		array( 'property', 'og:image:type', $img['type'] ?? '' ),
		array( 'property', 'og:image:alt', $d['title'] ),
		array( 'name', 'twitter:card', 'summary_large_image' ),
		array( 'name', 'twitter:title', $d['title'] ),
		array( 'name', 'twitter:description', $d['description'] ),
		array( 'name', 'twitter:image', $img['url'] ),
	);

	if ( 'article' === $d['type'] && is_singular() ) {
		$tags[] = array( 'property', 'article:published_time', get_the_date( 'c' ) );
		$tags[] = array( 'property', 'article:modified_time', get_the_modified_date( 'c' ) );
	}

	echo "\n<!-- Baraem social preview -->\n";
	foreach ( $tags as $t ) {
		if ( '' === (string) $t[2] ) {
			continue;
		}
		$value = in_array( $t[1], array( 'og:url', 'og:image', 'og:image:secure_url', 'twitter:image' ), true ) ? esc_url( $t[2] ) : esc_attr( $t[2] );
		printf( '<meta %1$s="%2$s" content="%3$s">' . "\n", esc_attr( $t[0] ), esc_attr( $t[1] ), $value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_head', 'baraem_social_meta', 4 );

/**
 * Stop Jetpack printing a second set of Open Graph tags when the theme prints them.
 *
 * @param bool $enabled Enabled.
 * @return bool
 */
function baraem_jetpack_og( $enabled ) {
	return baraem_seo_plugin_active() ? $enabled : false;
}
add_filter( 'jetpack_enable_open_graph', 'baraem_jetpack_og', 99 );
