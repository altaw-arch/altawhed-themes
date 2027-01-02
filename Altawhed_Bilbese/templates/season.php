<?php
/**
 * «ملفات المواسم» (inc/seasons.php): /mlf/<slug>/ one file (its cover, «ابدأ من هنا», then its items by section in
 * tabs), /mlf/ every file. The server prints plain cards; the script turns them into each section's own cards and rows.
 */
defined( 'ABSPATH' ) || exit;
$tawhed_file = tawhed_season_current();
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
.mlf-page .mlf-hero small{font-size:13px;opacity:.85}.mlf-page .mlf-hero h1{margin:4px 0 8px;font-size:32px;color:#fff;line-height:1.3}
.mlf-page .mlf-hero p{margin:0 0 12px;max-width:640px;line-height:1.9;color:#F7EFDA}
.mlf-page .mlf-chips{display:flex;gap:8px;flex-wrap:wrap}.mlf-page .mlf-chips span{background:rgba(255,255,255,.16);padding:4px 12px;border-radius:999px;font-size:13px}
.mlf-page .mlf-chips .when{background:#F3DFA2;color:#2A1A08;font-weight:700}
.mlf-page .sec-h{display:flex;align-items:center;gap:8px;margin:26px 0 12px;font-size:19px;color:var(--mc)}
.mlf-page .sec-h i{color:var(--gold,#C9A24A)}
.mlf-page .mlf-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 14px}
.mlf-page .mlf-tabs button{all:unset;cursor:pointer;padding:8px 16px;border-radius:999px;border:.5px solid var(--line,#E7E0D0);background:#fff;font-size:14px;font-weight:600;color:var(--ink,#1F2328)}
.mlf-page .mlf-tabs button.on{background:var(--mc);border-color:var(--mc);color:#fff}
.mlf-page .mlf-tabs button:focus-visible{outline:2px solid var(--gold,#C9A24A);outline-offset:2px}
.mlf-page .mlf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.mlf-page .mlf-it{display:flex;gap:12px;align-items:center;padding:10px;border-radius:14px;background:#fff;border:.5px solid var(--line,#E7E0D0);color:var(--ink,#1F2328);transition:border-color .15s,transform .15s}
.mlf-page .mlf-it[hidden]{display:none}
.mlf-page .mlf-it:hover{border-color:var(--mc);transform:translateY(-2px)}
.mlf-page .mlf-it .im{width:92px;aspect-ratio:16/10;flex:none;border-radius:10px;background:center/cover no-repeat var(--sand,#F1ECDF)}
.mlf-page .mlf-it .im.none{display:flex;align-items:center;justify-content:center;background:var(--mc);color:#F3DFA2;font-size:24px}
.mlf-page .mlf-it .tx{display:flex;flex-direction:column;gap:4px;min-width:0}
.mlf-page .mlf-it b{font-size:14.5px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.mlf-page .mlf-it small{font-size:12px;color:var(--ink-2,#4B5563)}
.mlf-page .mlf-more{all:unset;cursor:pointer;display:table;margin:16px auto 0;padding:9px 22px;border-radius:999px;background:var(--mc);color:#fff;font-weight:700;font-size:14px}
.mlf-page .mlf-all{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.mlf-page .mlf-empty{text-align:center;color:var(--ink-2,#4B5563);padding:50px 10px}
.mlf-page .mlf-lost{margin-top:12px}
/* «ابدأ من هنا»: runs of one section; pictures and covers stand side by side, lists take the whole line. */
.mlf-page .mlf-runs{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start}
.mlf-page .mlf-run{flex:none;width:100%}.mlf-page .mlf-run.pic{width:min(100%,calc(var(--n)*266px - 16px))}.mlf-page .mlf-run.cov{width:min(100%,calc(var(--n)*206px - 16px))}
.mlf-page .mlf-run :is(.arow,.qcard):last-child{margin-bottom:0}
@media(max-width:560px){.mlf-page .mlf-run.mlf-run{width:100%}}
@media(max-width:600px){.mlf-page .mlf-hero{padding:24px 18px}.mlf-page .mlf-hero h1{font-size:25px}.mlf-page .mlf-grid{grid-template-columns:1fr}}
</style>
<?php if ( $tawhed_file ) : ?>
<style>
/* The sections' own items: the same rules as in archive-tawhed_*.php (keep them in step). */
.mini{width:22px;height:22px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:9px;display:inline-flex;align-items:center;justify-content:center;flex:none;border:1px solid var(--gold)}
.vgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:22px 16px}
.vc{display:block;cursor:pointer}
.vc .th{aspect-ratio:16/9;border-radius:12px;background:var(--deep, #3B0F0F) center/cover;position:relative;overflow:hidden;transition:border-radius .2s}
.vc:hover .th{border-radius:4px}
.vc .th .badge{position:absolute;bottom:6px;left:6px;background:rgba(0,0,0,.8);color:#fff;font-size:11px;padding:1px 6px;border-radius:5px}
.vc .th .play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;background:rgba(0,0,0,.25)}
.vc .th .play span{width:52px;height:52px;border-radius:50%;background:var(--gold);color:#1C1C1C;display:flex;align-items:center;justify-content:center;font-size:24px}
.vc:hover .th .play{opacity:1}
.vc .row{display:flex;gap:10px;margin-top:10px}
.vc .av{width:36px;height:36px;border-radius:50%;background:var(--burgundy);color:var(--gold-t, #E9D9A6);font-size:11px;display:flex;align-items:center;justify-content:center;flex:none;border:1.5px solid var(--gold)}
.vc h3{margin:0 0 3px;font-size:15px;line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.vc .who{font-size:12.5px}
.vc .when{font-size:12px;color:var(--ink-2)}
.tracks{background:#fff;border:.5px solid var(--line);border-radius:14px;overflow:hidden}
.tr{display:flex;align-items:center;gap:12px;padding:11px 16px;border-bottom:.5px solid var(--p-sand, #EFE9DC);transition:background .15s}
.tr:last-child{border-bottom:0}
.tr:hover{background:var(--cream-l, #FBF8F1)}
.tr.now{background:var(--p-sand, #F6EFDD)}
.tr .num{width:24px;text-align:center;font-size:12px;color:var(--ink-2);flex:none}
.tr .pb{width:40px;height:40px;border-radius:50%;border:0;background:var(--burgundy);color:#fff;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex:none}
.tr.now .pb{background:var(--gold);color:#1C1C1C}
.tr .tt{flex:1;min-width:0}
.tr .tt b{display:block;font-size:14.5px;line-height:1.6;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tr .who{display:flex;align-items:center;gap:7px;font-size:12.5px;margin-top:2px;flex-wrap:wrap}
.tr .who a.ser{font-size:11.5px;color:#fff;background:var(--ser-bg,var(--green));padding:1px 9px;border-radius:20px}
.tr .who a.ser:hover{background:var(--ser-hb,var(--gold,#C9A24A));color:var(--ser-hc,#2A1E05);filter:var(--ser-hf,none)}.tr .who a.ser i{color:inherit}
.tr .eq{display:none;align-items:flex-end;gap:2px;height:14px;margin-inline-start:4px}
.tr.now.playing .eq{display:inline-flex}
.tr .eq i{width:3px;background:var(--green);animation:eq .9s ease-in-out infinite}
.tr .eq i:nth-child(2){animation-delay:.2s}.tr .eq i:nth-child(3){animation-delay:.4s}
@keyframes eq{0%,100%{height:4px}50%{height:14px}}
.tr .acts{display:flex;gap:4px}
.tr .acts a,.tr .acts button{width:34px;height:34px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer}
.tr .acts a:hover,.tr .acts button:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
@media(max-width:560px){.tr{padding:10px 12px;gap:9px}.tr .acts .hide-sm{display:none}}
.tr .rw{display:inline-flex;align-items:center;padding:0 9px;border-radius:999px;background:var(--p-sand, #F7F3EA);border:.5px solid var(--line);font-size:11.5px;font-weight:700;color:var(--burgundy)}
.bgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px}
@media(max-width:560px){.bgrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}}
.bc{background:#fff;border:.5px solid var(--line);border-radius:14px;padding:10px;display:flex;flex-direction:column;transition:border-color .15s,transform .15s}
.bc:hover{border-color:var(--gold);transform:translateY(-2px)}
.cover{container-type:inline-size;aspect-ratio:3/4.2;border-radius:5px 9px 9px 5px;position:relative;overflow:hidden;box-shadow:0 8px 18px rgba(var(--deep-rgb, 59,15,15),.2),inset 5px 0 0 rgba(0,0,0,.18);
  display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--gold-t, #F3E6C4);text-align:center}
.cover::before{content:"";position:absolute;inset:3.7cqw;border:1.5px solid var(--gold);border-radius:4px}
.cover::after{content:"";position:absolute;inset:5.6cqw;border:.5px solid rgba(var(--gold-rgb, 201,162,74),.55);border-radius:3px}
.cover .orn{color:var(--gold);font-size:6.7cqw;letter-spacing:1.5cqw;position:relative}
.cover .ct{font-family:Amiri,serif;font-weight:700;font-size:11cqw;line-height:1.35;margin:3.7cqw 0;padding:0 10cqw;position:relative;color:#fff}
.cover .ca{font-size:5cqw;padding:0 10cqw;position:relative}
.cover.img{background-size:cover;background-position:center;background-color:var(--p-sand, #F1ECDF)}
.cover.img::before,.cover.img::after{display:none}
.cover .sk-t{color:rgba(var(--gold-t-rgb, 233,217,166),.75)}.cover .sk-n{color:var(--gold-t, #F3E6C4)}
.bc h3{margin:10px 2px 2px;font-size:14px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em}
.bc .who{font-size:12px;margin:0 2px;display:flex;align-items:center;gap:6px;min-height:22px}
.bc .who.none{color:#A8A29A}
.bc .acts{display:flex;align-items:center;gap:4px;margin-top:10px;padding-top:8px;border-top:.5px solid var(--p-sand, #EFE9DC)}
.bc .acts a.det{flex:1;font-size:12.5px;font-weight:700;color:var(--burgundy);display:inline-flex;align-items:center;gap:4px}
.bc .acts .ic{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);display:inline-flex;align-items:center;justify-content:center;font-size:16px;cursor:pointer}
.bc .acts .ic:hover{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
.bc .acts .ic.off{opacity:.35;pointer-events:none}
.alist{display:block}
.arow{display:block;padding:18px 20px;background:#fff;border:.5px solid var(--line);border-radius:14px;margin-bottom:12px;position:relative;overflow:hidden;transition:background .15s,border-color .15s}
.arow:hover{border-color:var(--gold)}
.arow:hover{background:var(--cream-l, #FBF8F1)}
.arow::before{content:"";position:absolute;inset-block:18px;inset-inline-start:0;width:3px;border-radius:3px;background:var(--gold);opacity:0;transition:opacity .15s}
.arow:hover::before{opacity:1}
.arow .top{display:flex;align-items:center;gap:6px 12px;flex-wrap:wrap;margin-bottom:10px;font-size:12px;color:var(--ink-2)}
.arow .top i{color:var(--gold)}
.acat{display:inline-block;background:var(--burgundy);color:#fff;font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px}
.arow h2{font-size:19px;line-height:1.6;margin:0 0 6px;color:var(--ink)}
.arow:hover h2{color:var(--burgundy)}
.arow .ex{margin:0;color:var(--ink-2);font-family:Amiri,serif;font-size:17px;line-height:1.9;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.arow .bot{display:flex;align-items:center;gap:8px 12px;margin-top:10px} /* the writer and «اقرأ المقال»: a line of their own, never over the excerpt */
.arow .by{display:flex;align-items:center;gap:8px;min-width:0;font-size:13px}
.arow .by .av{width:30px;height:30px;border-radius:50%;background:var(--burgundy, #7A1F1F);color:var(--gold-t, #E9D9A6);font-size:10px;display:flex;align-items:center;justify-content:center;flex:none}
.arow .by small{color:var(--ink-2)}
.arow .go{margin-inline-start:auto;flex:none;color:var(--green);font-size:13px;font-weight:700;display:flex;align-items:center;gap:2px}
@media(max-width:620px){.arow{padding:14px}.arow h2{font-size:17px}.arow .go,.arow .bot.solo{display:none}}
.qcard{background:#fff;border:.5px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:12px;transition:border-color .15s}
.qcard:hover{border-color:var(--gold)}
.qcard h2{margin:0 0 6px;font-size:17px;line-height:1.6}
.qcard h2 a:hover{color:var(--burgundy)}
.qcard .ex{margin:0 0 10px;font-size:14px;line-height:1.9;color:#3A3F46;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.qcard .meta{border:0;padding-bottom:0;display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap;font-size:12.5px;color:var(--ink-2)}
.qcard .cat{background:var(--burgundy);color:#fff;font-size:11.5px;font-weight:600;padding:2px 10px;border-radius:20px;cursor:pointer;border:0;font-family:Cairo}
.qcard .who{display:inline-flex;align-items:center;gap:6px}
.qcard .acts{margin-inline-start:auto;display:flex;gap:4px}
.qcard .acts button{width:32px;height:32px;border-radius:50%;border:.5px solid var(--line);background:#fff;color:var(--ink-2);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:16px}
.qcard .acts button:hover,.qcard .acts button.on{background:var(--burgundy);border-color:var(--burgundy);color:#fff}
</style>
	<?php
	$tawhed_s     = $tawhed_file->tw;
	$tawhed_items = tawhed_season_page_items( $tawhed_file );
	$tawhed_when  = tawhed_season_when( $tawhed_file );
	$tawhed_bg    = $tawhed_s['cover'] ? 'background-image:linear-gradient(120deg,rgba(0,0,0,.25),rgba(0,0,0,.6)),url(&quot;' . esc_url( tawhed_season_safe_url( $tawhed_s['cover'] ) ) . '&quot;);' : '';
	?>
<div class="wrap mlf-page" style="--mc:<?php echo esc_attr( $tawhed_s['color'] ); ?>">
  <div class="crumbs"><a href="<?php echo esc_url( tawhed_url( 'home' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i><a href="<?php echo esc_url( tawhed_season_url() ); ?>">ملفات المواسم</a><i class="ti ti-chevron-left"></i><span class="cur"><?php echo esc_html( $tawhed_file->name ); ?></span></div>
  <section class="mlf-hero" style="<?php echo $tawhed_bg; // phpcs:ignore WordPress.Security.EscapeOutput -- url escaped above ?>">
	<small><i class="ti ti-moon-stars"></i> ملف الموسم</small>
	<h1><?php echo esc_html( $tawhed_file->name ); ?></h1>
	<?php if ( $tawhed_s['desc'] ) : ?><p><?php echo esc_html( $tawhed_s['desc'] ); ?></p><?php endif; ?>
	<div class="mlf-chips">
	  <?php if ( $tawhed_when ) : ?><span class="when"><?php echo esc_html( $tawhed_when ); ?></span><?php endif; ?>
	  <span><?php echo esc_html( tawhed_season_count( $tawhed_file->count ) ); ?></span>
	  <span><?php echo esc_html( tawhed_hijri_text() ); ?></span>
	</div>
  </section>
	<?php if ( $tawhed_items['picks'] ) : ?>
  <h2 class="sec-h"><i class="ti ti-star"></i>ابدأ من هنا</h2>
  <div class="mlf-grid mlf-picks"><?php foreach ( $tawhed_items['picks'] as $tawhed_it ) { echo $tawhed_card( $tawhed_it, $tawhed_s['color'] ); } // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php endif; ?>
	<?php if ( $tawhed_items['secs'] ) : ?>
  <h2 class="sec-h"><i class="ti ti-folders"></i>مواد الملف</h2>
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
  <p class="mlf-empty">لا مواد في هذا الملف بعد.</p>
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
		$t = tawhed_season_current();
		if ( $t ) {
			$all = tawhed_season_page_items( $t );
			$ids = array(
				'picks' => array_map( fn( $it ) => array( $it['k'], $it['id'] ), $all['picks'] ),
				'secs'  => (object) array_map( fn( $s ) => array_column( $s[2], 'id' ), $all['secs'] ),
			);
		}
		echo '<script data-tp>window.TAWHED_SEASON = ' . wp_json_encode( $t ? $ids : null, JSON_HEX_TAG ) . ";</script>\n";
		?>
<script data-tp>(() => {
  const page = document.querySelector('.mlf-page'), Q = window.TAWHED_SEASON; if (!page) return;
  page.querySelectorAll('.mlf-tabs button').forEach(b => b.addEventListener('click', () => {
    page.querySelectorAll('.mlf-tabs button').forEach(x => { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
    page.querySelectorAll('.mlf-pane').forEach(p => { p.hidden = p.dataset.t !== b.dataset.t; });
  }));
  page.querySelectorAll('.mlf-more').forEach(m => m.addEventListener('click', () => {
    const rest = [...m.closest('.mlf-pane').querySelectorAll('[data-more][hidden]')];
    rest.slice(0, 24).forEach(a => { a.hidden = false; }); if (rest.length <= 24) m.remove();
  }));

  // Each section's items as its own page shows them (owner, 31 Dec 2026): the same cards and rows as archive-tawhed_*.php,
  // and the audio plays in the site's player. The items come from the site's data by their numbers; one that is not in
  // it (or all of them, when the data did not load) keeps the plain card printed by the server.
  if (!Q || !window.TawhedSheikhs || !window.TawhedAudio || !window.TawhedFilters) return;
  const S = TawhedSheikhs, A = TawhedAudio, T = window.TawhedSiteData || {}, D = window.TawhedAudioData || {}, NUM = window.TAWHED_NUM || {}, ONE = !!window.TAWHED_ONE;
  const dec = s => { const t = document.createElement('textarea'); t.innerHTML = String(s == null ? '' : s); return t.value; };
  const ex = s => dec(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmtDate = d => { if (!d || !/^\d{4}-/.test(d)) return ex(d || ''); const [y, m, day] = d.split('-').map(Number); return day + '/\u200F' + m + '/\u200F' + y; };
  const who = (name, cls) => `<span class="${cls || 'mini'}" data-sheikh="${ex(name)}"></span>`;
  const byP = list => new Map((list || []).map(x => [+x.p, x]));
  const series = D.SERIES || [];
  const FIND = {
    video: () => new Map((T.VIDEOS || []).map(v => [+String(v.id).slice(1), v])),
    audio: () => { const m = new Map((D.SINGLES || []).map(x => [+String(x.id).slice(1), x]));
      series.forEach(s => s.lessons.forEach(l => (l.p || []).forEach(p => { if (!m.has(+p)) m.set(+p, Object.assign({ sheikh: s.sheikh }, l)); }))); return m; },
    recitation: () => new Map((D.RECITATIONS || []).map(x => [+String(x.id).slice(1), x])),
    book: () => byP(T.BOOKS), consult: () => byP(T.QA), magazine: () => byP(T.MAGAZINE), article: () => byP(T.ARTICLES), msh: () => byP(T.MSH),
  };
  const maps = {}, get = (k, id) => FIND[k] && (maps[k] = maps[k] || FIND[k]()).get(+id);
  const COLORS = ['var(--burgundy, #7A1F1F)', 'var(--green, #1F6B45)', 'var(--p-burgundy-d, #5A2020)', 'var(--gold-d, #6B4E16)', 'var(--deep, #3B0F0F)', 'var(--green-d, #174F34)'];
  const coverTitle = t => { const w = dec(t).replace(/^كتاب\s+/, '').split(' '), h = Math.ceil(w.length / 2); return w.length > 2 ? ex(w.slice(0, h).join(' ')) + '<br>' + ex(w.slice(h).join(' ')) : ex(w.join(' ')); };
  const saved = () => { try { return JSON.parse(localStorage.getItem('tawhed-saved') || '[]'); } catch (_) { return []; } };

  const videoCard = v => `<a class="vc" href="${ex(v.url)}">
      <div class="th" style="background-image:url(&quot;${ex(v.img || (v.yt ? 'https://i.ytimg.com/vi/' + v.yt + '/hqdefault.jpg' : ''))}&quot;)">${TawhedNew.pic(v, 'video')}${v.dur && window.TawhedDur ? `<span class="vdur">${TawhedDur(v.dur)}</span>` : ''}<span class="play"><span><i class="ti ti-player-play"></i></span></span></div>
      <div class="row">${ONE ? '' : who(v.sheikh, 'av')}
        <div style="min-width:0"><h3>${ex(v.title)}</h3>${ONE ? '' : `<div class="who">${S.displayHTML(v.sheikh)}</div>`}${v.date ? `<div class="when">${v.date}${TawhedVw(v)}</div>` : ''}</div></div></a>`;
  const rowHTML = x => { const s = x.series && series.find(z => z.id === x.series), t = ex(x.t), name = x.sheikh || x.reciter;
    return `<div class="tr" data-id="${ex(x.id)}">
    <button type="button" class="pb" aria-label="تشغيل ${t}"><i class="ti ti-player-play"></i></button>
    <div class="tt">${TawhedNew.title(x, x.reciter ? 'recit' : 'audio', `<b>${t}</b>`)}<div class="who">${ONE ? '' : `${who(name)}<span>${S.displayHTML(name)}</span>`}${x.riwaya ? `<span class="rw">${ex(x.riwaya)}</span>` : ''}
      ${s ? `<a class="ser" href="series.html?id=${s.id}" title="سلسلة: ${ex(s.title)}"><i class="ti ti-stack-2" aria-hidden="true"></i>${ex(s.title)}</a>` : ''}${x.dur && window.TawhedDur ? `<span class="dur"><i class="ti ti-clock"></i>${TawhedDur(x.dur)}</span>` : ''}${TawhedVw(x, x.mp3 ? 'p' : 'v', { cls: 'dur' })}<span class="eq" aria-hidden="true"><i></i><i></i><i></i></span></div></div>
    <div class="acts">
      ${x.yt ? `<a${x.mp3 ? ' class="hide-sm"' : ''} data-watch href="${x.series ? `series.html?id=${x.series}&n=${x.n}&watch=1` : 'https://www.youtube.com/watch?v=' + ex(x.yt)}"${x.series ? '' : ' target="_blank" rel="noopener"'} aria-label="مشاهدة"><i class="ti ti-video"></i></a>` : ''}
      ${x.mp3 && !x.nodl ? `<a href="${ex(window.TawhedDL ? TawhedDL(x.mp3) : x.mp3)}" download aria-label="تحميل"><i class="ti ti-download"></i></a>` : ''}
      <button type="button" class="hide-sm" data-share data-share-title="${t}" data-share-url="${ex(x.url)}" aria-label="مشاركة"><i class="ti ti-share"></i></button>
    </div></div>`; };
  const bookCard = (b, i, kind) => `<div class="bc">
      <div class="cover${b.img ? ' img' : ''}" style="${b.img ? 'background-image:url(&quot;' + ex(b.img) + '&quot;)' : 'background:radial-gradient(circle at 50% 50%,transparent 0 46%,rgba(var(--gold-rgb, 201,162,74),.10) 47% 49%,transparent 50%) 0 0/36px 36px,linear-gradient(160deg,' + COLORS[i % COLORS.length] + ' 0%,var(--deep-2, #2A0A0A) 100%)'}">${TawhedNew.pic(b, kind)}
        ${b.img ? '' : `<div class="orn">✦ ✦ ✦</div><div class="ct">${coverTitle(b.title)}</div>${b.author && !ONE ? `<div class="ca" data-sheikh-name="${ex(b.author)}" data-plain></div>` : ''}`}</div>
      <h3><a href="${ex(b.page)}">${ex(b.title)}</a></h3>${TawhedVw(b, 'r')}
      ${ONE || kind === 'mag' ? '' : b.author ? `<div class="who${S.find(b.author)?.link ? ' sk-go' : ''}">${who(b.author)}<span>${S.displayHTML(b.author)}</span></div>` : '<div class="who none">—</div>'}
      <div class="acts bc-acts"><span class="ic" aria-hidden="true"><i class="ti ti-book-2"></i></span>${b.pdf && !b.ro ? `<a class="ic" href="${ex(b.pdf)}" download aria-label="تحميل" title="تحميل"><i class="ti ti-download"></i></a>` : ''}</div></div>`;
  const articleRow = kind => a => `<a class="arow" href="${ex(a.page)}">
    <h2>${ex(a.title)}${TawhedNew.badge(a, kind)}</h2>
    <div class="top">${(a.cats || [])[0] ? `<span class="acat">${ex(a.cats[0])}</span>` : ''}<span><i class="ti ti-calendar"></i> ${fmtDate(a.date)}</span>${TawhedVw(a)}</div>
    ${a.excerpt ? `<p class="ex">${ex(a.excerpt)}</p>` : ''}
    <div class="bot${a.who && !ONE ? '' : ' solo'}">${a.who && !ONE ? `<div class="by">${who(a.who, 'av')}<span><small>بقلم </small>${S.displayHTML(a.who)}</span></div>` : ''}<span class="go">اقرأ المقال <i class="ti ti-chevron-left"></i></span></div></a>`;
  const consultCard = x => `<article class="qcard">
      <h2><a href="${ex(x.page)}">${ex(x.t)}</a>${TawhedNew.badge(x, 'qa')}</h2>
      ${x.q ? `<p class="ex">${ex(x.q)}</p>` : ''}
      <div class="meta">${x.cat ? `<a class="cat" href="consultations.html" style="text-decoration:none">${ex(x.cat)}</a>` : ''}
        ${x.rec ? `<span class="rec"><i class="ti ${x.rec === 'video' ? 'ti-video' : 'ti-headphones'}"></i>${x.rec === 'video' ? 'مرئية' : 'صوتية'}</span>` : ''}
        ${ONE || !x.who ? '' : `<span class="who${S.find(x.who)?.link ? ' sk-go' : ''}">${who(x.who)}<span>${S.displayHTML(x.who)}</span></span>`}
        <span><i class="ti ti-calendar" style="vertical-align:-2px"></i> ${fmtDate(x.date)}</span>${TawhedVw(x)}
        <span class="acts"><button type="button" class="${saved().includes(x.p) ? 'on' : ''}" data-save="${ex(x.p)}" aria-label="حفظ في المفضلة"><i class="ti ti-bookmark"></i></button>
          <button type="button" data-share data-share-title="${ex(x.t)}" data-share-url="${ex(x.page)}" aria-label="مشاركة"><i class="ti ti-share"></i></button></span></div></article>`;
  // Section => [its box, one item, how many at first].
  const LOOK = {
    video: ['vgrid', videoCard, NUM.page_video || 24], audio: ['tracks', rowHTML, NUM.page_audio || 30], recitation: ['tracks', rowHTML, NUM.page_audio || 30],
    book: ['bgrid', (b, i) => bookCard(b, i, 'book'), NUM.page_book || 24], magazine: ['bgrid', (b, i) => bookCard(b, i, 'mag'), NUM.page_mag || 24],
    article: ['alist', articleRow('article'), 15], msh: ['alist', articleRow('msh'), 15], consult: ['clist', consultCard, NUM.page_consult || 20],
  };
  // Puts the items of one section into box (the plain cards' place); keeps the plain cards of items not in the data.
  const show = (k, ids, box, old) => {
    const items = [], lost = [];
    ids.forEach((id, i) => { const x = get(k, id); x ? items.push(x) : old[i] && lost.push(old[i]); });
    if (!items.length || !LOOK[k]) return false;
    const [cls, one, per] = LOOK[k], out = document.createElement('div'), more = document.createElement('button');
    out.className = cls; more.type = 'button'; more.hidden = true;
    const pg = TawhedFilters.pager(more, per);
    const draw = () => { out.innerHTML = pg.take(items).map((x, i) => one(x, i)).join(''); S.hydrate(out); paint(A.state()); };
    more.addEventListener('click', () => { pg.more(); draw(); });
    box.replaceWith(out, more);
    draw();
    if (lost.length) { const g = document.createElement('div'); g.className = 'mlf-grid mlf-lost'; lost.forEach(a => { a.hidden = false; g.append(a); }); more.after(g); }
    return true;
  };
  function paint(st) {
    page.querySelectorAll('.tr').forEach(r => {
      const now = st.track && st.track.id === r.dataset.id;
      r.classList.toggle('now', !!now); r.classList.toggle('playing', !!(now && st.playing));
      const pb = r.querySelector('.pb'); if (pb) pb.innerHTML = now && st.playing ? '<i class="ti ti-player-pause"></i>' : '<i class="ti ti-player-play"></i>';
    });
  }
  addEventListener('pagehide', A.onChange(paint));
  page.addEventListener('click', e => {
    const sv = e.target.closest('[data-save]');
    if (sv) { const s = saved(), i = s.indexOf(sv.dataset.save); i < 0 ? s.push(sv.dataset.save) : s.splice(i, 1); localStorage.setItem('tawhed-saved', JSON.stringify(s)); sv.classList.toggle('on', i < 0); return; }
    const b = e.target.closest('.tr .pb, .tr .tt b'); if (!b) return; // the name plays too
    const r = b.closest('.tr'), id = r.dataset.id;
    const x = [...(maps.audio || new Map()).values(), ...(maps.recitation || new Map()).values()].find(z => z.id === id); if (!x) return;
    if (!x.mp3) { const w = r.querySelector('[data-watch]'); if (w) w.click(); return; } // on YouTube only: it is watched
    const st = A.state();
    st.track && st.track.id === x.id ? A.toggle() : A.play({ id: x.id, src: x.mp3, title: x.t, sheikh: x.sheikh || x.reciter, nodl: x.nodl });
  });
  page.querySelectorAll('.mlf-pane').forEach(p => {
    const box = p.querySelector('.mlf-grid'), k = p.dataset.t;
    if (box && Q.secs[k] && show(k, Q.secs[k], box, [...box.children])) p.querySelectorAll('.mlf-more').forEach(m => m.remove());
  });
  // «ابدأ من هنا» in the owner's order: items of one section that follow one another share its box.
  const pk = page.querySelector('.mlf-picks');
  if (pk) {
    const old = [...pk.children], runs = [];
    Q.picks.forEach(([k, id], i) => { const r = runs[runs.length - 1]; r && r.k === k ? (r.ids.push(id), r.old.push(old[i])) : runs.push({ k, ids: [id], old: [old[i]] }); });
    const all = document.createElement('div'); all.className = 'mlf-runs'; pk.before(all);
    runs.forEach(r => {
      const w = document.createElement('div'), g = document.createElement('div'); g.className = 'mlf-grid'; w.append(g); all.append(w);
      w.className = 'mlf-run' + (r.k === 'video' ? ' pic' : r.k === 'book' || r.k === 'magazine' ? ' cov' : ''); w.style.setProperty('--n', r.ids.length);
      r.old.forEach(a => a && g.append(a)); show(r.k, r.ids, g, r.old);
    });
    pk.remove();
  }
})();</script>
		<?php
	},
	99
);
get_footer();
