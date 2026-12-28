<?php
/**
 * A YouTube video's own copy on the site's storage (owner, 24 Dec 2026): the item keeps its YouTube link, and beside it
 *   tawhed_alt_url  the address of the copy («النسخة الاحتياطية»);
 *   tawhed_alt_on   the copy is what the site shows now, instead of YouTube.
 * Nothing else of the item changes, so going from one to the other and back loses nothing. While YouTube is shown, the
 * player goes to the copy by itself when YouTube says the video is deleted, private or not allowed on other sites.
 */

defined( 'ABSPATH' ) || exit;

/** What a video plays: [ 'yt' => id | null, 'file' => address | null, 'alt' => its copy, while YouTube is shown | null ]. */
function tawhed_video_source( $id ) {
	if ( 'youtube' !== get_post_meta( $id, 'tawhed_media_kind', true ) ) {
		return array( 'yt' => null, 'file' => tawhed_safe_url( get_post_meta( $id, 'tawhed_media_url', true ) ), 'alt' => null );
	}
	$alt = tawhed_alt_url( get_post_meta( $id, 'tawhed_alt_url', true ) );
	$alt = '' !== $alt ? tawhed_safe_url( $alt ) : '';
	if ( $alt && get_post_meta( $id, 'tawhed_alt_on', true ) ) {
		return array( 'yt' => null, 'file' => $alt, 'alt' => null );
	}
	return array( 'yt' => tawhed_safe_yt( get_post_meta( $id, 'tawhed_youtube_id', true ) ), 'file' => null, 'alt' => $alt ?: null );
}

/** The copy's address as it is saved: a video file on the web, never a YouTube page. */
function tawhed_alt_url( $v ) {
	$v = esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) );
	return preg_match( '~^https?://[^?#]+\.(mp4|webm|mov|m4v)([?#]|$)~i', $v ) ? $v : '';
}

/** Every video that has a copy, from its copy or from YouTube, at once (the videos' list). → { count } */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/video-source',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => array( 'copy' => array( 'required' => true, 'type' => 'boolean' ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					$ids = get_posts(
						array(
							'post_type'      => 'tawhed_video',
							'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
							'posts_per_page' => -1,
							'fields'         => 'ids',
							'no_found_rows'  => true,
							'meta_query'     => array( array( 'key' => 'tawhed_alt_url', 'value' => '', 'compare' => '!=' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					);
					$n   = 0;
					foreach ( $ids as $id ) {
						if ( 'youtube' === get_post_meta( $id, 'tawhed_media_kind', true ) ) {
							update_post_meta( $id, 'tawhed_alt_on', (bool) $req['copy'] );
							++$n;
						}
					}
					if ( $n ) {
						tawhed_front_invalidate();
					}
					return rest_ensure_response( array( 'count' => $n ) );
				},
			)
		);
	}
);
