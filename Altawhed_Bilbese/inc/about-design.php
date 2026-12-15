<?php
/**
 * «عن الجمعية»: its own editor in «إعدادات الموقع» (assets/admin/manage-about.js), its content in the option
 * tawhed_about, shown in the footer's window (templates/embed-about.php) with the design of assets/site/about.css.
 *   logo, name, branch, badge           the opening (an arch with the logo)
 *   cards_title, cards[]                cards (sign, title, a line; details and a picture open in a window inside it)
 *   facts_title, facts[]                lines of official data (label, value, «نسخ» where wanted)
 *   phone, map                          the buttons «اتصل بالجمعية» and «الموقع على الخريطة»
 * Until it is saved once, the association's own data (as on its page) fills it. Nothing here is invented.
 */

defined( 'ABSPATH' ) || exit;

/** The signs a card may carry (Tabler icons): class => name shown in the editor. */
function tawhed_about_icons() {
	return array(
		'ti-book'             => 'القرآن',
		'ti-heart-handshake'  => 'رعاية',
		'ti-moon'             => 'هلال',
		'ti-building-mosque'  => 'مسجد',
		'ti-school'           => 'تعليم',
		'ti-users'            => 'أسر',
		'ti-gift'             => 'عطاء',
		'ti-droplet'          => 'سقيا',
		'ti-microphone-2'     => 'دعوة',
		'ti-books'            => 'مكتبة',
	);
}

/** The association's data as written on its page «عن الجمعية»: the content until the editor is saved. */
function tawhed_about_defaults() {
	$site = get_option( 'tawhed_site', array() );
	$pid  = is_array( $site ) ? (int) ( $site['about'] ?? 0 ) : 0;
	$logo = '';
	if ( $pid && preg_match( '/<img[^>]+src="([^"]+)"/i', (string) get_post_field( 'post_content', $pid ), $m ) ) {
		$logo = $m[1];
	}
	return array(
		'logo'        => $logo ?: (string) get_site_icon_url( 256 ),
		'name'        => 'جمعية أنصار السنة المحمدية',
		'branch'      => 'فرع بلبيس',
		'badge'       => 'مشهرة برقم (327) لسنة 1975م',
		'cards_title' => 'خدمات الجمعية',
		'cards'       => array(
			array( 'icon' => 'ti-book', 'title' => 'تحفيظ القرآن الكريم', 'line' => 'للذكور والإناث والصغار والكبار', 'details' => '', 'image' => '' ),
			array( 'icon' => 'ti-heart-handshake', 'title' => 'رعاية الفقراء والأيتام', 'line' => 'كفالة شهرية للأيتام وعشرات الأسر الفقيرة', 'details' => '', 'image' => '' ),
			array( 'icon' => 'ti-moon', 'title' => 'مستشفى التوحيد', 'line' => 'خدمة طبية متكاملة في جميع التخصصات برسوم رمزية', 'details' => '', 'image' => '' ),
		),
		'facts_title' => 'البيانات الرسمية',
		'facts'       => array(
			array( 'label' => 'الهاتف', 'value' => '0552847990 (20+)', 'copy' => true ),
			array( 'label' => 'الحساب البنكي', 'value' => 'بنك مصر – فرع بلبيس 644/01/227', 'copy' => true ),
			array( 'label' => 'العنوان', 'value' => 'جمهورية مصر العربية – محافظة الشرقية – مدينة بلبيس – شارع أبو بكر الصديق – مجمع التوحيد خلف مستشفى التوحيد', 'copy' => false ),
		),
		'phone'       => '+20552847990',
		'map'         => 'مستشفى التوحيد بلبيس الشرقية',
	);
}

/** The content to show: what the editor saved, else the defaults. */
function tawhed_about_get() {
	$d = get_option( 'tawhed_about' );
	return is_array( $d ) ? array_merge( tawhed_about_defaults(), $d ) : tawhed_about_defaults();
}

/** Only what the editor knows, each field cleaned; at most 24 cards and 24 lines. */
function tawhed_about_sanitize( $v ) {
	$v     = is_array( $v ) ? $v : array();
	$text  = fn( $x, $n = 300 ) => mb_substr( sanitize_text_field( (string) $x ), 0, $n );
	$icons = tawhed_about_icons();
	$cards = array();
	foreach ( array_slice( (array) ( $v['cards'] ?? array() ), 0, 24 ) as $c ) {
		$c = (array) $c;
		if ( '' === trim( (string) ( $c['title'] ?? '' ) ) ) {
			continue;
		}
		$cards[] = array(
			'icon'    => isset( $icons[ $c['icon'] ?? '' ] ) ? $c['icon'] : 'ti-book',
			'title'   => $text( $c['title'], 120 ),
			'line'    => $text( $c['line'] ?? '', 240 ),
			'details' => mb_substr( sanitize_textarea_field( (string) ( $c['details'] ?? '' ) ), 0, 6000 ),
			'image'   => esc_url_raw( (string) ( $c['image'] ?? '' ), array( 'http', 'https' ) ),
		);
	}
	$facts = array();
	foreach ( array_slice( (array) ( $v['facts'] ?? array() ), 0, 24 ) as $f ) {
		$f = (array) $f;
		if ( '' === trim( (string) ( $f['value'] ?? '' ) ) ) {
			continue;
		}
		$facts[] = array( 'label' => $text( $f['label'] ?? '', 60 ), 'value' => $text( $f['value'], 400 ), 'copy' => ! empty( $f['copy'] ) );
	}
	return array(
		'logo'        => esc_url_raw( (string) ( $v['logo'] ?? '' ), array( 'http', 'https' ) ),
		'name'        => $text( $v['name'] ?? '', 120 ),
		'branch'      => $text( $v['branch'] ?? '', 120 ),
		'badge'       => $text( $v['badge'] ?? '', 160 ),
		'cards_title' => $text( $v['cards_title'] ?? '', 80 ),
		'cards'       => $cards,
		'facts_title' => $text( $v['facts_title'] ?? '', 80 ),
		'facts'       => $facts,
		'phone'       => preg_replace( '/[^0-9+]/', '', (string) ( $v['phone'] ?? '' ) ),
		'map'         => $text( $v['map'] ?? '', 300 ),
	);
}

/** The map link: a link as written, else a search for the words on Google Maps. */
function tawhed_about_map_url( $map ) {
	$map = trim( (string) $map );
	if ( '' === $map ) {
		return '';
	}
	return preg_match( '#^https?://#i', $map ) ? $map : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $map );
}

/** The page's HTML (the editor's preview builds the same in assets/admin/manage-about.js). */
function tawhed_about_html( $d ) {
	$e   = fn( $s ) => esc_html( (string) $s );
	$out = '<div class="tw-ab">';
	$out .= '<div class="tw-ab-hero tw-ab-reveal">';
	if ( $d['logo'] ) {
		$out .= '<figure><img src="' . esc_url( $d['logo'] ) . '" alt="' . esc_attr( $d['name'] ) . '"></figure>';
	}
	$out .= ( $d['name'] ? '<h2>' . $e( $d['name'] ) . '</h2>' : '' ) . ( $d['branch'] ? '<p>' . $e( $d['branch'] ) . '</p>' : '' ) . ( $d['badge'] ? '<p class="tw-ab-badge">' . $e( $d['badge'] ) . '</p>' : '' );
	$out .= '</div>';
	if ( $d['cards'] ) {
		$out .= ( $d['cards_title'] ? '<h2 class="tw-ab-title">' . $e( $d['cards_title'] ) . '</h2>' : '' ) . '<div class="tw-ab-services">';
		foreach ( $d['cards'] as $i => $c ) {
			$more = '' !== $c['details'] || '' !== $c['image'];
			$tag  = $more ? 'button type="button" data-i="' . (int) $i . '"' : 'div';
			$out .= '<' . $tag . ' class="tw-ab-svc tw-ab-reveal' . ( $more ? ' has-more' : '' ) . '"><span class="tw-ab-ic"><i class="ti ' . esc_attr( $c['icon'] ) . '"></i></span><h3>' . $e( $c['title'] ) . '</h3>' . ( $c['line'] ? '<p>' . $e( $c['line'] ) . '</p>' : '' ) . ( $more ? '<span class="tw-ab-more">التفاصيل <i class="ti ti-chevron-left"></i></span>' : '' ) . '</' . ( $more ? 'button' : 'div' ) . '>';
			if ( $more ) {
				$out .= '<template id="tw-ab-d' . (int) $i . '">' . ( $c['image'] ? '<img src="' . esc_url( $c['image'] ) . '" alt="">' : '' ) . wpautop( $e( $c['details'] ) ) . '</template>';
			}
		}
		$out .= '</div>';
	}
	if ( $d['facts'] ) {
		$out .= ( $d['facts_title'] ? '<h2 class="tw-ab-title">' . $e( $d['facts_title'] ) . '</h2>' : '' ) . '<div class="tw-ab-facts tw-ab-reveal">';
		foreach ( $d['facts'] as $f ) {
			$out .= '<p' . ( $f['copy'] ? ' class="tw-ab-copy" data-copy="' . esc_attr( $f['value'] ) . '"' : '' ) . '>' . ( $f['label'] ? '<strong>' . $e( $f['label'] ) . ':</strong> ' : '' ) . '<span>' . $e( $f['value'] ) . '</span></p>';
		}
		$out .= '</div>';
	}
	$map = tawhed_about_map_url( $d['map'] );
	if ( $d['phone'] || $map ) {
		$out .= '<div class="tw-ab-actions">' . ( $d['phone'] ? '<a class="tw-ab-btn" href="tel:' . esc_attr( $d['phone'] ) . '"><i class="ti ti-phone"></i>اتصل بالجمعية</a>' : '' ) . ( $map ? '<a class="tw-ab-btn alt" href="' . esc_url( $map ) . '" target="_blank" rel="noopener"><i class="ti ti-map-pin"></i>الموقع على الخريطة</a>' : '' ) . '</div>';
	}
	return $out . '</div>';
}

/* ---------- The editor's screen («إعدادات الموقع ← عن الجمعية») ---------- */

function tawhed_manage_data_about() {
	return array(
		'about'   => tawhed_about_get(),
		'icons'   => tawhed_about_icons(),
		'view'    => tawhed_url( 'about' ),
		'css'     => TAWHED_URI . '/assets/site/about.css?ver=' . ( function_exists( 'tawhed_asset_ver' ) ? tawhed_asset_ver( 'assets/site/about.css' ) : TAWHED_VERSION ),
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/about',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $req ) {
					$d = tawhed_about_sanitize( $req->get_json_params() );
					update_option( 'tawhed_about', $d, false );
					return rest_ensure_response( tawhed_about_get() );
				},
			)
		);
	}
);
