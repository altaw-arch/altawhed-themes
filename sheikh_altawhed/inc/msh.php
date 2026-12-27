<?php
/**
 * «بقلم المشرف» (sheikh_altawhed): an optional section of articles by the site's supervisor, beside the sheikh's own
 * articles. Owner's decisions (9–10 Dec 2026):
 *   - off until the site's manager says yes;
 *   - after the theme is installed, the dashboard asks once: «هل تريد إظهار قسم «بقلم المشرف»؟», with the note
 *     «علمًا أن المقالات على هذا الموقع هي للشيخ المشرف»;
 *   - yes: the section is on; no: it stays off and the question never comes back; ignored (closed, or the screen left
 *     without an answer): it stays off and the question comes back, 3 times in all, then no more;
 *   - «هوية الموقع» has a switch to turn it on or off at any time.
 *
 * While off, the section is not registered at all (no post type, no menu, no pages, no data): its items stay in the
 * database, untouched, and come back as they were when it is turned on.
 *
 * Options: tawhed_msh_on (bool), tawhed_msh_ask { answered: bool, shown: int, last: time }.
 */

defined( 'ABSPATH' ) || exit;

const TAWHED_MSH_ASK_TIMES = 3;
const TAWHED_MSH_ASK_GAP   = 6 * HOUR_IN_SECONDS; // one «showing» per visit to the dashboard, not per page

function tawhed_msh_on() {
	return (bool) get_option( 'tawhed_msh_on' );
}

/** Turn the section on or off; the addresses (/msh/…) change with it. */
function tawhed_msh_set( $on ) {
	update_option( 'tawhed_msh_on', $on ? 1 : 0 );
	update_option( 'tawhed_msh_flush', 1 ); // the rewrite rules are rebuilt on the next request, once the type is (un)registered
	if ( function_exists( 'tawhed_front_invalidate' ) ) {
		tawhed_front_invalidate();
	}
}

add_action(
	'init',
	function () {
		if ( get_option( 'tawhed_msh_flush' ) ) {
			flush_rewrite_rules( false );
			add_action( 'wp_loaded', fn() => delete_option( 'tawhed_msh_flush' ), 20 ); // when done (see inc/front/routes.php)
		}
	},
	99
);

/** Should the question be shown now? Counts a showing (at most one per 6 hours). */
function tawhed_msh_should_ask() {
	if ( tawhed_msh_on() || ! current_user_can( 'edit_theme_options' ) || ! get_option( 'tawhed_identity_done' ) ) {
		return false; // already on, not the manager, or the welcome screen still comes first
	}
	$ask = wp_parse_args( (array) get_option( 'tawhed_msh_ask', array() ), array( 'answered' => false, 'shown' => 0, 'last' => 0 ) );
	if ( $ask['answered'] || $ask['shown'] >= TAWHED_MSH_ASK_TIMES ) {
		return false;
	}
	if ( time() - (int) $ask['last'] >= TAWHED_MSH_ASK_GAP ) {
		$ask['shown']++;
		$ask['last'] = time();
		update_option( 'tawhed_msh_ask', $ask, false );
	}
	return true;
}

// The question: a box at the top of the theme's dashboard screens.
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || ( false === strpos( (string) $screen->id, 'tawhed' ) && 'dashboard' !== $screen->id ) || ! tawhed_msh_should_ask() ) {
			return;
		}
		$nonce = wp_create_nonce( 'wp_rest' );
		$url   = esc_url_raw( rest_url( 'tawhed/v1/msh' ) );
		?>
		<div class="tmsh-ask" id="tmshAsk" dir="rtl" role="dialog" aria-labelledby="tmshQ">
			<i class="ti ti-pencil" aria-hidden="true"></i>
			<div class="tx"><b id="tmshQ">هل تريد إظهار قسم «بقلم المشرف»؟</b>
				<p>علمًا أن المقالات على هذا الموقع هي للشيخ المشرف.</p></div>
			<div class="acts"><button type="button" class="b pri" data-a="yes"><i class="ti ti-check"></i>نعم، أظهره</button>
				<button type="button" class="b" data-a="no">لا</button></div>
			<button type="button" class="x" data-a="later" aria-label="إغلاق"><i class="ti ti-x"></i></button>
		</div>
		<style>
		.tmsh-ask{position:relative;display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:14px 0 6px;padding:14px 18px;padding-inline-end:44px;background:#fff;border:.5px solid var(--line, #E7E0D0);border-inline-start:4px solid var(--gold, #C9A24A);border-radius:12px;font-family:Cairo,sans-serif;box-shadow:0 6px 18px rgba(0,0,0,.05)}
		.tmsh-ask>i{font-size:26px;color:var(--gold-d, #B18A33)}
		.tmsh-ask .tx{flex:1;min-width:220px}.tmsh-ask .tx b{font-size:15px;color:#1F2328}.tmsh-ask .tx p{margin:2px 0 0;color:#4B5563;font-size:13px}
		.tmsh-ask .acts{display:flex;gap:8px}
		.tmsh-ask .b{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:6px;height:38px;padding:0 16px;border-radius:10px;border:1px solid var(--line, #D8CFBA);background:#fff;color:#1F2328;font:600 13.5px Cairo,sans-serif}
		.tmsh-ask .b:hover{border-color:var(--green, #1F6B45);color:var(--green, #1F6B45)}
		.tmsh-ask .b.pri{background:var(--green, #1F6B45);border-color:var(--green, #1F6B45);color:#fff}.tmsh-ask .b.pri:hover{background:var(--green-d, #174F34)}
		.tmsh-ask .x{all:unset;cursor:pointer;position:absolute;top:10px;inset-inline-end:10px;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#4B5563}
		.tmsh-ask .x:hover{background:var(--sand, #F1ECDF)}
		</style>
		<script>
		(function () {
			var box = document.getElementById('tmshAsk'); if (!box) return;
			box.addEventListener('click', function (e) {
				var b = e.target.closest('[data-a]'); if (!b) return;
				var a = b.getAttribute('data-a');
				box.style.opacity = '.5';
				fetch(<?php echo wp_json_encode( $url ); ?>, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': <?php echo wp_json_encode( $nonce ); ?> }, body: JSON.stringify({ answer: a }) })
					.then(function (r) { return r.json(); })
					.then(function () { if (a === 'yes') location.reload(); else box.remove(); })
					.catch(function () { box.style.opacity = ''; });
			});
		})();
		</script>
		<?php
	}
);

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tawhed/v1',
			'/msh',
			array(
				'methods'             => 'POST',
				'permission_callback' => fn() => current_user_can( 'edit_theme_options' ),
				'callback'            => function ( WP_REST_Request $r ) {
					$a   = sanitize_key( (string) $r['answer'] );
					$ask = wp_parse_args( (array) get_option( 'tawhed_msh_ask', array() ), array( 'answered' => false, 'shown' => 0, 'last' => 0 ) );
					if ( 'yes' === $a || 'no' === $a ) {
						$ask['answered'] = true;
						tawhed_msh_set( 'yes' === $a );
					} elseif ( 'on' === $a || 'off' === $a ) { // the switch in «هوية الموقع»
						$ask['answered'] = true;
						tawhed_msh_set( 'on' === $a );
					}
					// 'later' (×): nothing but the count already made; the question comes back on another visit.
					update_option( 'tawhed_msh_ask', $ask, false );
					return array( 'on' => (bool) get_option( 'tawhed_msh_on' ) );
				},
			)
		);
	}
);
