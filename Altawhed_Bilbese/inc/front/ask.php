<?php
/**
 * «أرسل استشارتك» inside the site: a visitor's question becomes a consultation «بانتظار المراجعة» in the dashboard;
 * it is answered in the editor and published from there. The asker's name and contact stay private (never published).
 * POST tawhed/v1/ask { question, name?, contact?, hp (empty trap field), t (seconds the form was open) }.
 * Guarded against spam: a hidden trap field, a minimum time on the form, at most 10 questions a day per visitor and 50 a day
 * for the whole site.
 * The site's administrator gets an email for each new question.
 */

defined( 'ABSPATH' ) || exit;

/**
 * What «أرسل استشارتك» opens (owner's request, 11 Dec 2026: the Telegram bot by default, when there is one):
 *   bot  → the consultation bot on Telegram · form → this site's own form (#ask) · link → another link set in the settings.
 * Not chosen yet: a link set before stays; else the bot when there is one; else the form.
 */
function tawhed_ask_mode( $site ) {
	$bot  = (string) ( $site['ask_bot'] ?? '' );
	$url  = (string) ( $site['ask_url'] ?? '' );
	$mode = (string) ( $site['ask_mode'] ?? '' );
	if ( 'form' === $mode || ( 'bot' === $mode && $bot ) || ( 'link' === $mode && $url ) ) {
		return $mode;
	}
	if ( $url && $url !== $bot ) {
		return 'link';
	}
	return $bot ? 'bot' : 'form';
}

/** The link the «أرسل استشارتك» button opens: the bot, another link, or this site's own form (#ask). */
function tawhed_ask_href() {
	$site = function_exists( 'tawhed_get_site_settings' ) ? tawhed_get_site_settings() : get_option( 'tawhed_site' );
	if ( ! is_array( $site ) ) {
		return '#ask';
	}
	$mode = tawhed_ask_mode( $site );
	return (string) apply_filters( 'tawhed_ask_href', 'bot' === $mode ? (string) $site['ask_bot'] : ( 'link' === $mode ? (string) $site['ask_url'] : '#ask' ), $site ); // '' = no button
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/ask',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'question' => array( 'required' => true, 'type' => 'string' ),
					'name'     => array( 'type' => 'string', 'default' => '' ),
					'contact'  => array( 'type' => 'string', 'default' => '' ),
					'hp'       => array( 'type' => 'string', 'default' => '' ),
					't'        => array( 'type' => 'integer', 'default' => 0 ),
					'ts'       => array( 'type' => 'string', 'default' => '' ), // Cloudflare Turnstile answer, when it is on
				),
				'callback'            => 'tawhed_ask_receive',
			)
		);
	}
);

function tawhed_ask_receive( WP_REST_Request $req ) {
	$question = trim( sanitize_textarea_field( (string) $req['question'] ) );
	$name     = mb_substr( trim( sanitize_text_field( (string) $req['name'] ) ), 0, 80 );
	$contact  = mb_substr( trim( sanitize_text_field( (string) $req['contact'] ) ), 0, 120 );
	// A filled trap field or a form sent within 3 seconds: a robot. It is told «received» and nothing is kept.
	if ( '' !== (string) $req['hp'] || (int) $req['t'] < 3 ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}
	if ( mb_strlen( $question ) < 15 ) {
		return new WP_Error( 'tawhed_ask', 'اكتب سؤالك بوضوح (15 حرفًا على الأقل).', array( 'status' => 400 ) );
	}
	if ( mb_strlen( $question ) > 4000 ) {
		return new WP_Error( 'tawhed_ask', 'السؤال طويل جدًا؛ اختصره قليلًا.', array( 'status' => 400 ) );
	}
	// Turnstile on (its keys set): a robot is stopped here, before anything is counted or kept.
	// Each address may make the server ask Cloudflare 30 times an hour (a robot sending made-up answers would
	// otherwise hold the server's workers on Cloudflare's replies).
	if ( '' !== tawhed_turnstile_keys()[0] && ! tawhed_rate_ok( 'ask-ts', 30, 3000, HOUR_IN_SECONDS ) ) {
		return new WP_Error( 'tawhed_ask', 'محاولات كثيرة؛ حاول بعد قليل.', array( 'status' => 429 ) );
	}
	$ts = tawhed_turnstile_check( $req['ts'] );
	if ( true !== $ts ) {
		return new WP_Error( 'tawhed_ask', $ts, array( 'status' => 400 ) );
	}
	// Limited by address (owner's choice, 12 Dec 2026): at most 5 questions a day from one address (an IPv6 visitor is
	// one /64). The whole site's ceiling, 300 a day, is only a guard against many addresses at once: it was 50, which
	// questions from five addresses could use up, closing the form for everyone for the day.
	if ( ! tawhed_rate_ok( 'ask', tawhed_num( 'ask_daily' ), 300, DAY_IN_SECONDS ) ) {
		return new WP_Error( 'tawhed_ask', 'وصل الحد اليومي للأسئلة؛ حاول غدًا إن شاء الله.', array( 'status' => 429 ) );
	}
	// A question waits unpublished: saving it does not rebuild the site's data files (a stream of questions did, each time).
	$GLOBALS['tawhed_no_invalidate'] = true;
	$id = wp_insert_post(
		array(
			'post_type'    => 'tawhed_consult',
			'post_status'  => 'pending',
			'post_title'   => wp_trim_words( $question, 12, '…' ),
			'post_content' => '',
			'meta_input'   => array(
				'tawhed_question' => $question,
				'_tawhed_asker'   => $name,
				'_tawhed_contact' => $contact,
			),
		),
		true
	);
	$GLOBALS['tawhed_no_invalidate'] = false;
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'tawhed_ask', 'تعذّر الإرسال الآن؛ حاول بعد قليل.', array( 'status' => 500 ) );
	}
	$edit = function_exists( 'tawhed_screen_url' ) ? tawhed_screen_url( 'consult', 'editor', $id ) : admin_url();
	wp_mail(
		get_option( 'admin_email' ),
		'استشارة جديدة على ' . get_bloginfo( 'name' ),
		"وصلت استشارة جديدة تنتظر الجواب:\n\n" . $question . "\n\n" . ( $name ? 'الاسم: ' . $name . "\n" : '' ) . ( $contact ? 'للتواصل: ' . $contact . "\n" : '' ) . "\nللإجابة عنها: " . $edit
	);
	return rest_ensure_response( array( 'ok' => true ) );
}

/* ---------------------------------------------------------------- Cloudflare Turnstile (optional) */

/** The two Turnstile keys set in «الإعدادات ← حماية نموذج الاستشارة»; both empty = the form works as before. */
function tawhed_turnstile_keys() {
	$site   = trim( (string) get_option( 'tawhed_turnstile_site', '' ) );
	$secret = trim( (string) get_option( 'tawhed_turnstile_secret', '' ) );
	return '' !== $site && '' !== $secret ? array( $site, $secret ) : array( '', '' );
}

/** A visitor's Turnstile answer, checked with Cloudflare. → true, or an error message. */
function tawhed_turnstile_check( $token ) {
	list( , $secret ) = tawhed_turnstile_keys();
	if ( '' === $secret ) {
		return true;
	}
	$token = (string) $token;
	if ( '' === $token || strlen( $token ) > 2048 ) {
		return 'أكمل خانة التحقق قبل الإرسال.';
	}
	$res = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $secret,
				'response' => $token,
				'remoteip' => (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return 'تعذّر التحقق الآن؛ حاول بعد قليل.';
	}
	$j = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	return ! empty( $j['success'] ) ? true : 'لم ينجح التحقق؛ أعد المحاولة.';
}

// The site key for the form (assets/site/share.js); the secret key never leaves the server.
add_action(
	'wp_enqueue_scripts',
	function () {
		list( $site ) = tawhed_turnstile_keys();
		if ( '' !== $site ) {
			wp_add_inline_script( 'tawhed-share', 'window.TAWHED_TS=' . wp_json_encode( $site ) . ';', 'before' );
		}
	},
	30
);

// «الإعدادات ← حماية نموذج الاستشارة»: the two keys, administrators only.
add_action(
	'admin_init',
	function () {
		$clean = fn( $v ) => preg_replace( '/[^A-Za-z0-9_\-.]/', '', (string) $v );
		register_setting( 'tawhed_turnstile', 'tawhed_turnstile_site', array( 'type' => 'string', 'sanitize_callback' => $clean, 'default' => '' ) );
		register_setting( 'tawhed_turnstile', 'tawhed_turnstile_secret', array( 'type' => 'string', 'sanitize_callback' => $clean, 'default' => '' ) );
	}
);
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_tawhed-turnstile' === $hook && function_exists( 'tawhed_enqueue_admin_base' ) ) {
			tawhed_enqueue_admin_base();
		}
	}
);
add_action(
	'admin_menu',
	function () {
		add_options_page(
			'حماية نموذج الاستشارة',
			'حماية نموذج الاستشارة',
			'manage_options',
			'tawhed-turnstile',
			function () {
				$on = '' !== tawhed_turnstile_keys()[0];
				?>
				<?php // In the dashboard's own look (owner's request, 11 Dec 2026: no screen in the plain WordPress style). ?>
				<div class="wrap"><div class="tve" dir="rtl">
					<div class="tve-head"><h1><i class="ti ti-shield-check"></i> حماية نموذج «أرسل استشارتك»</h1><span class="tve-status<?php echo $on ? ' pub' : ''; ?>"><?php echo $on ? 'مفعّلة' : 'غير مفعّلة'; ?></span></div>
					<p class="hint">خانة تحقق من Cloudflare Turnstile تمنع الروبوتات من إرسال الأسئلة. أنشئ مفتاحين مجانًا من لوحة Cloudflare (Turnstile ← Add site)، ثم ضعهما هنا. اتركهما فارغين لتعطيل الخانة.</p>
					<form method="post" action="options.php" style="max-width:640px;margin-top:14px">
						<?php settings_fields( 'tawhed_turnstile' ); ?>
						<div class="tve-card"><h2><i class="ti ti-key"></i>المفتاحان</h2><div class="tve-body">
							<label class="f" for="tts">مفتاح الموقع (Site key)<input id="tts" name="tawhed_turnstile_site" type="text" dir="ltr" value="<?php echo esc_attr( get_option( 'tawhed_turnstile_site', '' ) ); ?>"></label>
							<label class="f" for="ttk">المفتاح السري (Secret key)<input id="ttk" name="tawhed_turnstile_secret" type="password" dir="ltr" autocomplete="off" value="<?php echo esc_attr( get_option( 'tawhed_turnstile_secret', '' ) ); ?>"></label>
							<div class="tve-row"><button type="submit" class="tve-btn pri"><i class="ti ti-device-floppy"></i>حفظ</button></div>
						</div></div>
					</form>
				</div></div>
				<?php
			}
		);
	}
);
