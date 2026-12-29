<?php
/**
 * A topic (/tpc/<number>/, gm_topic_current()): the original theme's «مواضيع», everything of one topic from every section,
 * in tabs. It wears the design of the parent's «ملفات المواسم» (templates/season.php). Printed by the server.
 */
defined( 'ABSPATH' ) || exit;
$gm_topic = gm_topic_current();
$gm_desc  = array_filter( array_map( fn( $t ) => trim( wp_strip_all_tags( $t->description ) ), $gm_topic->terms ) );
$gm_desc  = (string) reset( $gm_desc );
$gm_secs  = gm_items_by_section( $GLOBALS['wp_query']->posts );
$gm_count = array_sum( array_map( fn( $s ) => count( $s[2] ), $gm_secs ) );
$gm_card  = function ( $it, $more ) {
	$date = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $it['date'], $m ) ? (int) $m[3] . '/' . (int) $m[2] . '/' . $m[1] : '';
	return '<a class="mlf-it"' . ( $more ? ' hidden data-more' : '' ) . ' href="' . esc_url( $it['url'] ) . '">'
		. ( $it['img'] ? '<span class="im" style="background-image:url(&quot;' . esc_url( tawhed_season_safe_url( $it['img'] ) ) . '&quot;)"></span>' : '<span class="im none"><i class="ti ti-moon-stars"></i></span>' )
		. '<span class="tx"><b>' . esc_html( html_entity_decode( (string) $it['title'], ENT_QUOTES, 'UTF-8' ) ) . '</b><small>' . esc_html( $date ) . '</small></span></a>';
};
get_header();
?>
<style>
.mlf-page .mlf-hero{position:relative;border-radius:22px;padding:34px 30px;color:#fff;background-color:var(--mc);background:linear-gradient(120deg,var(--mc),color-mix(in srgb,var(--mc) 50%,#000)) center/cover no-repeat;overflow:hidden;margin-bottom:22px}
.mlf-page .mlf-hero::after{content:"";position:absolute;inset:auto -60px -80px auto;width:260px;height:260px;border-radius:50%;box-shadow:-40px -30px 0 0 rgba(243,223,162,.18)}
.mlf-page .mlf-hero small{font-size:calc(13px*var(--fz,1));opacity:.85}.mlf-page .mlf-hero h1{margin:4px 0 8px;font-size:calc(32px*var(--fz,1));color:#fff;line-height:1.3}
.mlf-page .mlf-hero p{margin:0 0 12px;max-width:640px;line-height:1.9;color:#F7EFDA}
.mlf-page .mlf-chips{display:flex;gap:8px;flex-wrap:wrap}.mlf-page .mlf-chips span{background:rgba(255,255,255,.16);padding:4px 12px;border-radius:999px;font-size:calc(13px*var(--fz,1))}
.mlf-page .sec-h{display:flex;align-items:center;gap:8px;margin:26px 0 12px;font-size:calc(19px*var(--fz,1));color:var(--mc)}
.mlf-page .sec-h i{color:var(--gold,#C9A24A)}
.mlf-page .mlf-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 14px}
.mlf-page .mlf-tabs button{all:unset;cursor:pointer;padding:8px 16px;border-radius:999px;border:.5px solid var(--line,#E7E0D0);background:var(--surface,#fff);font-size:calc(14px*var(--fz,1));font-weight:600;color:var(--ink,#1F2328)}
.mlf-page .mlf-tabs button.on{background:var(--mc);border-color:var(--mc);color:#fff}
.mlf-page .mlf-tabs button:focus-visible{outline:2px solid var(--gold,#C9A24A);outline-offset:2px}
.mlf-page .mlf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.mlf-page .mlf-it{display:flex;gap:12px;align-items:center;padding:10px;border-radius:14px;background:var(--surface,#fff);border:.5px solid var(--line,#E7E0D0);color:var(--ink,#1F2328);transition:border-color .15s,transform .15s}
.mlf-page .mlf-it[hidden]{display:none}
.mlf-page .mlf-it:hover{border-color:var(--mc);transform:translateY(-2px)}
.mlf-page .mlf-it .im{width:92px;aspect-ratio:16/10;flex:none;border-radius:10px;background:center/cover no-repeat var(--sand,#F1ECDF)}
.mlf-page .mlf-it .im.none{display:flex;align-items:center;justify-content:center;background:var(--mc);color:#F3DFA2;font-size:calc(24px*var(--fz,1))}
.mlf-page .mlf-it .tx{display:flex;flex-direction:column;gap:4px;min-width:0}
.mlf-page .mlf-it b{font-size:calc(14.5px*var(--fz,1));line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.mlf-page .mlf-it small{font-size:calc(12px*var(--fz,1));color:var(--ink-2,#4B5563)}
.mlf-page .mlf-more{all:unset;cursor:pointer;display:table;margin:16px auto 0;padding:9px 22px;border-radius:999px;background:var(--mc);color:#fff;font-weight:700;font-size:calc(14px*var(--fz,1))}
.mlf-page .mlf-empty{text-align:center;color:var(--ink-2,#4B5563);padding:50px 10px}
@media(max-width:600px){.mlf-page .mlf-hero{padding:24px 18px}.mlf-page .mlf-hero h1{font-size:calc(25px*var(--fz,1))}.mlf-page .mlf-grid{grid-template-columns:1fr}}
</style>
<div class="wrap mlf-page" style="--mc:var(--burgundy)">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur"><?php echo esc_html( $gm_topic->name ); ?></span></div>
  <section class="mlf-hero">
	<small><i class="ti ti-tag"></i> موضوع</small>
	<h1><?php echo esc_html( $gm_topic->name ); ?></h1>
	<?php if ( '' !== $gm_desc ) : ?><p><?php echo esc_html( $gm_desc ); ?></p><?php endif; ?>
	<div class="mlf-chips"><span><?php echo esc_html( tawhed_season_count( $gm_count ) ); ?></span></div>
  </section>
	<?php if ( $gm_secs ) : $gm_first = array_key_first( $gm_secs ); ?>
  <h2 class="sec-h"><i class="ti ti-folders"></i>مواد الموضوع</h2>
  <div class="mlf-tabs" role="tablist">
		<?php foreach ( $gm_secs as $gm_k => list( $gm_pl, $gm_ic, $gm_items ) ) : ?>
	<button type="button" role="tab" data-t="<?php echo esc_attr( $gm_k ); ?>" aria-selected="<?php echo $gm_k === $gm_first ? 'true' : 'false'; ?>"<?php echo $gm_k === $gm_first ? ' class="on"' : ''; ?>><i class="ti <?php echo esc_attr( $gm_ic ); ?>"></i> <?php echo esc_html( $gm_pl ); ?> (<?php echo count( $gm_items ); ?>)</button>
		<?php endforeach; ?>
  </div>
		<?php foreach ( $gm_secs as $gm_k => list( $gm_pl, $gm_ic, $gm_items ) ) : ?>
  <div class="mlf-pane" role="tabpanel" data-t="<?php echo esc_attr( $gm_k ); ?>"<?php echo $gm_k === $gm_first ? '' : ' hidden'; ?>>
	<div class="mlf-grid"><?php foreach ( $gm_items as $gm_n => $gm_it ) { echo $gm_card( $gm_it, $gm_n >= 24 ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></div>
			<?php if ( count( $gm_items ) > 24 ) : ?><button type="button" class="mlf-more">عرض المزيد</button><?php endif; ?>
  </div>
		<?php endforeach; ?>
	<?php else : ?>
  <p class="mlf-empty">لا مواد في هذا الموضوع بعد.</p>
	<?php endif; ?>
</div>
<?php
// The page's script at the end, with the other pages' scripts (nav.js runs it when the page is opened without reload).
add_action(
	'wp_footer',
	function () {
		?>
<script data-tp>(() => {
  const page = document.querySelector('.mlf-page'); if (!page) return;
  page.querySelectorAll('.mlf-tabs button').forEach(b => b.addEventListener('click', () => {
    page.querySelectorAll('.mlf-tabs button').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
    page.querySelectorAll('.mlf-pane').forEach(p => { p.hidden = p.dataset.t !== b.dataset.t; });
  }));
  page.querySelectorAll('.mlf-more').forEach(m => m.addEventListener('click', () => {
    const rest = [...m.closest('.mlf-pane').querySelectorAll('[data-more][hidden]')];
    rest.slice(0, 24).forEach(a => { a.hidden = false; }); if (rest.length <= 24) m.remove();
  }));
})();</script>
		<?php
	},
	99
);
get_footer();
