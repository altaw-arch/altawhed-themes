<?php
/**
 * The automatic setup (sheikh_altawhed): once the theme is on a site, the first time an administrator opens the dashboard
 * the old content of this very site is brought into the sections, then the durations and the file sizes are completed,
 * then the pictures are lightened. Nobody has to press anything; the existing tools do the work, each on its own page:
 *
 *   import     «النقل من الموقع القديم» (assets/admin/importer.js): the source is this site's own address; the categories
 *              take their suggested places, everything is read, the links checked, and imported in the «auto» mode
 *              (complete items published, the rest drafts with a note).
 *   durations  «إكمال المدد» (assets/admin/import-tools.js): the book and magazine sizes, then the durations.
 *   images     «تخفيف الصور»: the light WebP copies.
 *   done | off finished, or stopped by the administrator («إيقاف»).
 *
 * The step is kept in the option tawhed_auto { step, t }. Each page, opened with ?tawhed_auto=1, runs its part and then
 * moves on to the next page. Opening the dashboard while the setup is not finished goes back to the step it is on, so
 * a closed tab or a broken connection only pauses it: the importer resumes where it stopped (its results are kept in the
 * browser) and never imports an item twice. A bar on every dashboard page says where it is, with «إيقاف».
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_AUTO       = 'tawhed_auto';
const TAWHED_AUTO_STEPS = array(
	'import'    => array( 'tawhed-importer', 'نقل المحتوى القديم' ),
	'durations' => array( 'tawhed-durations', 'إكمال الأحجام والمدد' ),
	'images'    => array( 'tawhed-images', 'تخفيف الصور' ),
);

/** The step the setup is on: import | durations | images | done | off. */
function tawhed_auto_step() {
	$a = get_option( TAWHED_AUTO, null );
	return is_array( $a ) && isset( $a['step'] ) ? (string) $a['step'] : '';
}

function tawhed_auto_set( $step ) {
	update_option( TAWHED_AUTO, array( 'step' => $step, 't' => time() ), false );
}

/** The page of a step, opened to run it. */
function tawhed_auto_url( $step ) {
	return isset( TAWHED_AUTO_STEPS[ $step ] ) ? admin_url( 'tools.php?page=' . TAWHED_AUTO_STEPS[ $step ][0] . '&tawhed_auto=1' ) : admin_url( 'admin.php?page=tawhed-dashboard&tawhed_auto_done=1' );
}

add_action(
	'admin_init',
	function () {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		// The first time an administrator opens the dashboard with this theme: the setup starts, from the import.
		$step = tawhed_auto_step();
		if ( '' === $step ) {
			tawhed_auto_set( 'import' );
			$step = 'import';
		}
		// The source of the old content: this site's own address (its posts are in this database), unless one is set.
		if ( 'import' === $step && '' === (string) get_option( 'tawhed_import_source', '' ) ) {
			update_option( 'tawhed_import_source', trailingslashit( home_url() ) );
		}
		// Opening the dashboard while the setup is not finished: back to its step.
		global $pagenow;
		$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$home = 'index.php' === $pagenow || ( 'admin.php' === $pagenow && 'tawhed-dashboard' === $page );
		if ( $home && isset( TAWHED_AUTO_STEPS[ $step ] ) && ! isset( $_GET['tawhed_auto_skip'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( tawhed_auto_url( $step ) );
			exit;
		}
	}
);

// Where the setup is, for the page's script (window.TAWHED_AUTO) and as a bar at the top of every dashboard page.
add_action(
	'admin_head',
	function () {
		$step = tawhed_auto_step();
		if ( ! current_user_can( 'manage_options' ) || ! isset( TAWHED_AUTO_STEPS[ $step ] ) ) {
			return;
		}
		$keys = array_keys( TAWHED_AUTO_STEPS );
		$next = $keys[ array_search( $step, $keys, true ) + 1 ] ?? 'done';
		$here = isset( $_GET['tawhed_auto'] ) && TAWHED_AUTO_STEPS[ $step ][0] === sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$data = array(
			'step' => $step,
			'run'  => $here, // this page runs the step now
			'next' => $next,
			'url'  => tawhed_auto_url( $next ),
			'rest' => esc_url_raw( rest_url( 'tawhed/v1/autosetup' ) ),
		);
		echo '<script>window.TAWHED_AUTO=' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';</script>' . "\n";
	}
);

add_action(
	'in_admin_header', // not admin_notices: the theme's own screens remove those (inc/admin/base.php)
	function () {
		$step = tawhed_auto_step();
		if ( ! current_user_can( 'manage_options' ) || ! isset( TAWHED_AUTO_STEPS[ $step ] ) ) {
			return;
		}
		$keys = array_keys( TAWHED_AUTO_STEPS );
		$n    = array_search( $step, $keys, true ) + 1;
		$here = isset( $_GET['tawhed_auto'] ); // phpcs:ignore WordPress.Security.NonceVerification
		// In the dashboard's colours (owner's request, 11 Dec 2026: no WordPress-blue notice or buttons).
		echo '<div class="tawhed-auto-bar" dir="rtl" style="display:flex;gap:10px 12px;align-items:center;flex-wrap:wrap;padding:12px 16px;margin:12px 20px 0 2px;background:#FBF6EA;border:1px solid #E9DDC0;border-inline-start:4px solid #C9A24A;border-radius:12px;font:14px/1.7 Cairo,sans-serif;color:#1F2328">'
			. '<i class="ti ti-wand" aria-hidden="true" style="font-size:20px;color:#C9A24A"></i>'
			. '<b style="flex:1 1 260px">الإعداد التلقائي للموقع: الخطوة ' . (int) $n . ' من ' . count( $keys ) . '، ' . esc_html( TAWHED_AUTO_STEPS[ $step ][1] ) . '</b>'
			. ( $here
				? '<span id="tawhedAutoMsg" style="color:#4B5563;font-size:13px">يعمل الآن. أبقِ هذه الصفحة مفتوحة حتى ينتهي؛ إن أُغلقت يكمل من حيث توقف عند فتح لوحة التحكم.</span>'
				: '<a href="' . esc_url( tawhed_auto_url( $step ) ) . '" style="display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:6px 14px;border-radius:10px;font:700 13px Cairo,sans-serif;text-decoration:none;cursor:pointer;background:#1F6B45;border:1px solid #1F6B45;color:#fff"><i class="ti ti-player-play" aria-hidden="true"></i>متابعة</a>' )
			. '<button type="button" id="tawhedAutoOff" style="display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:6px 14px;border-radius:10px;font:700 13px Cairo,sans-serif;text-decoration:none;cursor:pointer;background:#fff;border:1px solid #E3DED3;color:#1F2328"><i class="ti ti-player-stop" aria-hidden="true"></i>إيقاف الإعداد التلقائي</button></div>';
		?>
<script>
document.getElementById('tawhedAutoOff').addEventListener('click', async function () {
	var q = 'إيقاف الإعداد التلقائي؟', d = 'لا يُحذف شيء مما تم، وتبقى كل الأدوات في «تنظيم آلي» لتكمل بها يدويًا.';
	if (!(window.TawhedAdmin ? await TawhedAdmin.ask({ title: q, text: d, ok: 'إيقاف' }) : confirm(q + ' ' + d))) return;
	wp.apiFetch({ path: '/tawhed/v1/autosetup', method: 'POST', data: { step: 'off' } }).then(function () { location.href = <?php echo wp_json_encode( admin_url( 'index.php?tawhed_auto_skip=1' ) ); ?>; });
});
</script>
		<?php
	}
);
// Finished: said once, on the first dashboard page opened after it (a new site is sent to «هوية الموقع» first).
add_action(
	'in_admin_header', // not admin_notices: the theme's own screens remove those (inc/admin/base.php)
	function () {
		$a = get_option( TAWHED_AUTO, null );
		if ( is_array( $a ) && 'done' === ( $a['step'] ?? '' ) && empty( $a['seen'] ) && current_user_can( 'manage_options' ) ) {
			update_option( TAWHED_AUTO, array_merge( $a, array( 'seen' => 1 ) ), false );
			echo '<div class="tawhed-auto-done" dir="rtl" style="padding:12px 16px;margin:12px 20px 0 2px;background:#EAF3EE;border:1px solid #CFE3D6;border-inline-start:4px solid #1F6B45;border-radius:12px;font:14px/1.7 Cairo,sans-serif;color:#1F2328"><p style="margin:0"><b>اكتمل الإعداد التلقائي للموقع:</b> نُقل المحتوى القديم، وأُكملت الأحجام والمدد، وخُففت الصور. ما حُفظ مسودة لنقص فيه تجده في «تنظيم آلي ← مراجعة المسودات».</p></div>';
		}
	}
);
add_action( 'admin_enqueue_scripts', fn() => isset( TAWHED_AUTO_STEPS[ tawhed_auto_step() ] ) && current_user_can( 'manage_options' ) ? wp_enqueue_script( 'wp-api-fetch' ) : null );

// The pages move the setup on: POST tawhed/v1/autosetup { step }.
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/autosetup',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'args'                => array( 'step' => array( 'required' => true, 'type' => 'string', 'enum' => array_merge( array_keys( TAWHED_AUTO_STEPS ), array( 'done', 'off' ) ) ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					tawhed_auto_set( (string) $req['step'] );
					return rest_ensure_response( array( 'step' => tawhed_auto_step(), 'url' => tawhed_auto_url( (string) $req['step'] ) ) );
				},
			)
		);
	}
);
