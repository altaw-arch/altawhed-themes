<?php
/**
 * «ملفات المواسم» (inc/seasons.php): /mlf/<slug>/ one file (its cover, «ابدأ من هنا», then its items by section in
 * tabs), /mlf/ every file. Printed by the server, so it needs none of the site's data files.
 */
defined( 'ABSPATH' ) || exit;
$gm_topic    = 'topic' === tawhed_known_page() ? gm_topic_current() : null; // templates/topic.php
$tawhed_file = $gm_topic ? null : tawhed_season_current();
if ( $gm_topic ) {
	$gm_desc     = array_filter( array_map( fn( $t ) => trim( wp_strip_all_tags( $t->description ) ), $gm_topic->terms ) );
	$gm_secs     = gm_items_by_section( $GLOBALS['wp_query']->posts );
	$tawhed_file = (object) array(
		'name'  => $gm_topic->name,
		'count' => array_sum( array_map( fn( $s ) => count( $s[2] ), $gm_secs ) ),
		'tw'    => array( 'cover' => '', 'color' => 'var(--burgundy)', 'desc' => (string) reset( $gm_desc ) ),
	);
}
get_header();
$tawhed_date = function ( $d ) {
	return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $d, $m ) ? (int) $m[3] . '/' . (int) $m[2] . '/' . $m[1] : '';
};
$tawhed_card = function ( $it, $c ) use ( $tawhed_date ) {
	$who = $it['who'] && function_exists( 'tawhed_sheikh_display_html' ) ? tawhed_sheikh_display_html( $it['who'], true ) : esc_html( $it['who'] );
	return '<a class="mlf-it" href="' . esc_url( $it['url'] ) . '">'
		. ( $it['img'] ? '<span class="im" style="background-image:url(&quot;' . esc_url( tawhed_season_safe_url( $it['img'] ) ) . '&quot;)"></span>' : '<span class="im none" style="--mc:' . esc_attr( $c ) . '"><i class="ti ti-moon-stars"></i></span>' )
		. '<span class="tx"><b>' . esc_html( html_entity_decode( (string) $it['title'], ENT_QUOTES, 'UTF-8' ) ) . '</b><small>' . $who . ( $who && $it['date'] ? ' · ' : '' ) . esc_html( $tawhed_date( $it['date'] ) ) . '</small></span></a>';
};
?>
<style>
.mlf-page .mlf-hero{position:relative;border-radius:22px;padding:34px 30px;color:#fff;background-color:var(--mc);background:linear-gradient(120deg,var(--mc),color-mix(in srgb,var(--mc) 50%,#000)) center/cover no-repeat;overflow:hidden;margin-bottom:22px}
.mlf-page .mlf-hero::after{content:"";position:absolute;inset:auto -60px -80px auto;width:260px;height:260px;border-radius:50%;box-shadow:-40px -30px 0 0 rgba(243,223,162,.18)}
.mlf-page .mlf-hero small{font-size:calc(13px*var(--fz,1));opacity:.85}.mlf-page .mlf-hero h1{margin:4px 0 8px;font-size:calc(32px*var(--fz,1));color:#fff;line-height:1.3}
.mlf-page .mlf-hero p{margin:0 0 12px;max-width:640px;line-height:1.9;color:#F7EFDA}
.mlf-page .mlf-chips{display:flex;gap:8px;flex-wrap:wrap}.mlf-page .mlf-chips span{background:rgba(255,255,255,.16);padding:4px 12px;border-radius:999px;font-size:calc(13px*var(--fz,1))}
.mlf-page .mlf-chips .when{background:#F3DFA2;color:#2A1A08;font-weight:700}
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
.mlf-page .mlf-all{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.mlf-page .mlf-empty{text-align:center;color:var(--ink-2,#4B5563);padding:50px 10px}
@media(max-width:600px){.mlf-page .mlf-hero{padding:24px 18px}.mlf-page .mlf-hero h1{font-size:calc(25px*var(--fz,1))}.mlf-page .mlf-grid{grid-template-columns:1fr}}
</style>
<?php if ( $tawhed_file ) : ?>
	<?php
	$tawhed_s     = $tawhed_file->tw;
	$tawhed_items = $gm_topic ? array( 'picks' => array(), 'secs' => $gm_secs ) : tawhed_season_page_items( $tawhed_file );
	$tawhed_when  = $gm_topic ? '' : tawhed_season_when( $tawhed_file );
	$tawhed_bg    = $tawhed_s['cover'] ? 'background-image:linear-gradient(120deg,rgba(0,0,0,.25),rgba(0,0,0,.6)),url(&quot;' . esc_url( tawhed_season_safe_url( $tawhed_s['cover'] ) ) . '&quot;);' : '';
	?>
<div class="wrap mlf-page" style="--mc:<?php echo esc_attr( $tawhed_s['color'] ); ?>">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><?php if ( ! $gm_topic ) : ?><a href="<?php echo esc_url( tawhed_season_url() ); ?>">ملفات المواسم</a><i class="ti ti-chevron-left"></i><?php endif; ?><span class="cur"><?php echo esc_html( $tawhed_file->name ); ?></span></div>
  <section class="mlf-hero" style="<?php echo $tawhed_bg; // phpcs:ignore WordPress.Security.EscapeOutput -- url escaped above ?>">
	<small><?php echo $gm_topic ? '<i class="ti ti-tag"></i> موضوع' : '<i class="ti ti-moon-stars"></i> ملف الموسم'; ?></small>
	<h1><?php echo esc_html( $tawhed_file->name ); ?></h1>
	<?php if ( $tawhed_s['desc'] ) : ?><p><?php echo esc_html( $tawhed_s['desc'] ); ?></p><?php endif; ?>
	<div class="mlf-chips">
	  <?php if ( $tawhed_when ) : ?><span class="when"><?php echo esc_html( $tawhed_when ); ?></span><?php endif; ?>
	  <span><?php echo esc_html( tawhed_season_count( $tawhed_file->count ) ); ?></span>
	  <?php if ( ! $gm_topic ) : ?><span><?php echo esc_html( tawhed_hijri_text() ); ?></span><?php endif; ?>
	</div>
  </section>
	<?php if ( $tawhed_items['picks'] ) : ?>
  <h2 class="sec-h"><i class="ti ti-star"></i>ابدأ من هنا</h2>
  <div class="mlf-grid"><?php foreach ( $tawhed_items['picks'] as $tawhed_it ) { echo $tawhed_card( $tawhed_it, $tawhed_s['color'] ); } // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php endif; ?>
	<?php if ( $tawhed_items['secs'] ) : ?>
  <h2 class="sec-h"><i class="ti ti-folders"></i><?php echo $gm_topic ? 'مواد الموضوع' : 'مواد الملف'; ?></h2>
  <div class="mlf-tabs" role="tablist">
		<?php $tawhed_i = 0; foreach ( $tawhed_items['secs'] as $tawhed_k => list( $tawhed_pl, $tawhed_ic, $tawhed_list ) ) : ?>
	<button type="button" role="tab" data-t="<?php echo esc_attr( $tawhed_k ); ?>" aria-selected="<?php echo 0 === $tawhed_i ? 'true' : 'false'; ?>"<?php echo 0 === $tawhed_i++ ? ' class="on"' : ''; ?>><i class="ti <?php echo esc_attr( $tawhed_ic ); ?>"></i> <?php echo esc_html( $tawhed_pl ); ?> (<?php echo count( $tawhed_list ); ?>)</button>
		<?php endforeach; ?>
  </div>
		<?php $tawhed_i = 0; foreach ( $tawhed_items['secs'] as $tawhed_k => list( $tawhed_pl, $tawhed_ic, $tawhed_list ) ) : ?>
  <div class="mlf-pane" role="tabpanel" data-t="<?php echo esc_attr( $tawhed_k ); ?>"<?php echo 0 === $tawhed_i++ ? '' : ' hidden'; ?>>
	<div class="mlf-grid">
			<?php
			foreach ( $tawhed_list as $tawhed_n => $tawhed_it ) {
				echo $tawhed_n >= 24 ? str_replace( '<a class="mlf-it"', '<a class="mlf-it" hidden data-more', $tawhed_card( $tawhed_it, $tawhed_s['color'] ) ) : $tawhed_card( $tawhed_it, $tawhed_s['color'] ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
	</div>
			<?php if ( count( $tawhed_list ) > 24 ) : ?><button type="button" class="mlf-more">عرض المزيد</button><?php endif; ?>
  </div>
		<?php endforeach; ?>
	<?php else : ?>
  <p class="mlf-empty"><?php echo $gm_topic ? 'لا مواد في هذا الموضوع بعد.' : 'لا مواد في هذا الملف بعد.'; ?></p>
	<?php endif; ?>
</div>
<?php else : ?>
	<?php $tawhed_files = array_values( array_filter( tawhed_season_files(), fn( $t ) => $t->count && 'hide' !== $t->tw['show'] ) ); ?>
<div class="wrap mlf-page" style="--mc:var(--burgundy,#7A1F1F)">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><span class="cur">ملفات المواسم</span></div>
  <h1>ملفات المواسم</h1>
  <p><?php echo esc_html( tawhed_hijri_text() ); ?></p>
	<?php if ( $tawhed_files ) : ?>
		<?php echo tawhed_season_cards_css(); // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own CSS ?>
  <div class="mlf-band mlf-all">
		<?php foreach ( $tawhed_files as $tawhed_t ) : ?>
	<a class="mlf-card" href="<?php echo esc_url( tawhed_season_url( $tawhed_t ) ); ?>" style="--mc:<?php echo esc_attr( $tawhed_t->tw['color'] ); ?>;<?php echo $tawhed_t->tw['cover'] ? 'background-image:linear-gradient(90deg,rgba(0,0,0,.15),rgba(0,0,0,.55)),url(&quot;' . esc_url( tawhed_season_safe_url( $tawhed_t->tw['cover'] ) ) . '&quot;)' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>"><span class="mlf-ic"><i class="ti ti-moon-stars"></i></span><span class="mlf-tx"><b><?php echo esc_html( $tawhed_t->name ); ?></b><em><?php echo esc_html( tawhed_season_count( $tawhed_t->count ) ); ?></em></span><span class="mlf-go"><i class="ti ti-chevron-left"></i></span></a>
		<?php endforeach; ?>
  </div>
	<?php else : ?>
  <p class="mlf-empty">لا ملفات بعد.</p>
	<?php endif; ?>
</div>
<?php endif; ?>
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
