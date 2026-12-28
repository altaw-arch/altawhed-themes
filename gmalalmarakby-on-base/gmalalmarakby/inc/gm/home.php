<?php
/**
 * The parts of the home page (front-page.php) that are more than a list of cards: the coming broadcasts and the season's
 * files, in the original's card; and items grouped by section, for a topic's page (templates/topic.php).
 */

defined( 'ABSPATH' ) || exit;

/** «البث المباشر» on the home page: the next times; nothing while there is none or it is not shown. */
function gm_live_section( $max = 6 ) {
	$items = tawhed_live_shown() ? tawhed_live_upcoming( 14, (int) $max ) : array();
	if ( ! $items ) {
		return;
	}
	$days = array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' );
	$tz   = wp_timezone();
	// The server's clock goes with it (data-now), so a visitor's wrong clock does not show a wrong «مباشر الآن».
	echo '<section class="gm-home-section sec-live" aria-labelledby="h-live"><div class="gm-wrap"><div class="gm-sec-head"><h2 id="h-live"><span class="gm-h-ico">' . gm_icon( 'video' ) . '</span>البث المباشر</h2></div>' // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own SVG
		. '<ul class="gm-live-list" data-now="' . esc_attr( (string) ( time() * 1000 ) ) . '" data-status="' . esc_url( rest_url( 'tawhed/v1/live-status' ) ) . '">';
	foreach ( $items as $x ) {
		$at   = ( new DateTimeImmutable( '@' . intdiv( $x['start'], 1000 ) ) )->setTimezone( $tz );
		$when = $days[ (int) $at->format( 'w' ) ] . ( 'once' === $x['mode'] || $x['moved'] ? ' ' . wp_date( 'j F', $at->getTimestamp() ) : '' ) . '، ' . $at->format( 'g:i' ) . ( (int) $at->format( 'G' ) < 12 ? ' ص' : ' م' );
		$by   = $x['series'] ? '<a href="' . esc_url( $x['series']['url'] ) . '">' . esc_html( $x['series']['name'] ) . '</a>' : '';
		echo '<li data-id="' . esc_attr( $x['id'] ) . '" data-start="' . esc_attr( (string) $x['start'] ) . '" data-end="' . esc_attr( (string) $x['end'] ) . '"' . ( $x['yt'] ? ' data-yt="1"' : '' ) . '>'
			. '<small class="gm-live-when" data-t="' . esc_attr( $when ) . '">' . esc_html( $when ) . '</small><b>' . esc_html( $x['title'] ) . '</b>' . ( $by ? '<small>' . $by . '</small>' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			. ( $x['link'] ? '<a class="gm-btn gm-small" href="' . esc_url( $x['link'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $x['label'] ?: 'رابط البث' ) . '</a>' : '' ) . '</li>';
	}
	echo '</ul></div></section>';
}

/**
 * A file's card on the home page: the site's own card, with its cover or its colour. $t: from tawhed_season_files(). Escaped.
 */
function gm_season_card( $t ) {
	$s    = $t->tw;
	$when = tawhed_season_when( $t );
	$pic  = $s['cover'] ? '<img src="' . esc_url( tawhed_season_safe_url( $s['cover'] ) ) . '" alt="" loading="lazy" decoding="async">' : '<span class="gm-season-media" style="--mc:' . esc_attr( $s['color'] ) . '">' . gm_icon( 'season' ) . '</span>';
	return '<article class="gm-card card-season"><span class="gm-card-media" aria-hidden="true">' . $pic . '</span><div class="gm-card-body"><span class="gm-badge">' . gm_icon( 'season' ) . 'ملف الموسم</span>'
		. '<h3 class="gm-card-title"><a href="' . esc_url( tawhed_season_url( $t ) ) . '">' . esc_html( $t->name ) . '</a></h3>'
		. ( '' !== (string) $s['desc'] ? '<p class="gm-card-excerpt">' . esc_html( wp_trim_words( $s['desc'], 24, '…' ) ) . '</p>' : '' )
		. '<p class="gm-meta"><span>' . esc_html( tawhed_season_count( $t->count ) ) . '</span>' . ( $when ? '<span class="gm-sep" aria-hidden="true">·</span><span>' . esc_html( $when ) . '</span>' : '' ) . '</p></div></article>';
}

/** The home page's files in their season (its place and number: «الرئيسية والقائمة»). */
function gm_season_band( $max = 6 ) {
	$files = tawhed_season_active_files();
	if ( ! $files ) {
		return;
	}
	echo '<section class="gm-home-section sec-season" aria-labelledby="h-season"><div class="gm-wrap"><div class="gm-sec-head"><h2 id="h-season"><span class="gm-h-ico">' . gm_icon( 'season' ) . '</span>ملفات المواسم</h2><a class="gm-more" href="' . esc_url( tawhed_season_url() ) . '">عرض الكل ←</a></div><div class="gm-grid gm-grid-3">'
		. implode( '', array_map( 'gm_season_card', array_slice( $files, 0, (int) $max ) ) ) . '</div></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
}

/**
 * Items for a page that shows them by section, in the site's order: [section key => [plural, icon, items]], each item
 * { id, title, url, img, who, date }. $posts: posts of any section, new or old.
 */
function gm_items_by_section( $posts ) {
	$secs = array();
	foreach ( tawhed_sections() as $k => $s ) {
		$secs[ $k ] = array( $s['plural'], $s['ti'] ?? 'ti-file', array() );
	}
	foreach ( $posts as $p ) {
		$k = gm_key( $p );
		if ( ! isset( $secs[ $k ] ) ) {
			continue;
		}
		$img = tawhed_post_img( $p );
		if ( ! $img && in_array( $k, array( 'audio', 'video' ), true ) && ( $yt = gm_media( $p )['yt'] ) ) {
			$img = gm_yt_poster( $yt );
		}
		$secs[ $k ][2][] = array(
			'id'    => (int) $p->ID,
			'title' => tawhed_data_title( $p ),
			'url'   => get_permalink( $p ),
			'img'   => (string) $img,
			'who'   => '', // a one-sheikh site: his name on every card says nothing
			'date'  => get_the_date( 'Y-m-d', $p ),
		);
	}
	return array_filter( $secs, fn( $s ) => (bool) $s[2] );
}
