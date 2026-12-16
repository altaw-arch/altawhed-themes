<?php
/**
 * Footer: «عن الجمعية» on the right (opens a window with that page alone), white brand icons on the left,
 * and the black copyright strip. Markup as in the approved prototype.
 */
defined( 'ABSPATH' ) || exit;
?>
</div><?php /* #tawhed-page (opened in header.php) */ ?>
<?php
// The page's own styles are printed in the page area (they change with it), after <head>; ui.css (hover/contrast) and
// theme-dark.css must come after them, as in the prototype, so they are linked again here. The files are cached.
$tawhed_site_css = esc_url( TAWHED_URI . '/assets/site' );
?>
<link rel="stylesheet" href="<?php echo $tawhed_site_css; ?>/ui.css?ver=<?php echo rawurlencode( tawhed_asset_ver( 'assets/site/ui.css' ) ); ?>"><?php // phpcs:ignore ?>
<link rel="stylesheet" href="<?php echo $tawhed_site_css; ?>/theme-dark.css?ver=<?php echo rawurlencode( tawhed_asset_ver( 'assets/site/theme-dark.css' ) ); ?>" onload="window.TawhedScheme&&TawhedScheme.apply()"><?php // phpcs:ignore ?>
<div class="ft">
  <?php if ( function_exists( 'tawhed_about_get' ) ) : // its content comes from «إعدادات الموقع ← عن الجمعية» (the association's own data until then) ?>
  <a class="ft-about" href="<?php echo esc_url( tawhed_url( 'about' ) ); ?>"><i class="ti ti-info-circle"></i><?php echo esc_html( tawhed_about_label() ); ?></a>
  <?php endif; ?>
  <?php foreach ( tawhed_social_links() as $tawhed_i => list( $icon, $label, $url ) ) : // the first one is pushed to the left edge ?>
  <a<?php echo 0 === $tawhed_i ? ' class="ft-s1"' : ''; ?> href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" target="_blank" rel="noopener"><i class="fa-brands <?php echo esc_attr( $icon ); ?>"></i></a>
  <?php endforeach; ?>
</div>
<div class="copy"><?php echo esc_html( tawhed_brand()['copy'] ); ?></div>
<div class="toast" id="toast"></div>
<?php /* Back to the top: shown once the page is scrolled down, above the audio player when it is open. */ ?>
<button type="button" class="to-top" id="toTop" aria-label="العودة إلى أعلى الصفحة" title="أعلى الصفحة" hidden><i class="ti ti-arrow-up" aria-hidden="true"></i></button>
<?php /* Floating search (assets/site/fsearch.js): shown once the header's search is out of view; can be dragged; opens a box. */ ?>
<button type="button" class="fsr-btn" id="fsrBtn" aria-label="بحث في الموقع" title="بحث" aria-expanded="false" aria-controls="fsrBox" hidden><i class="ti ti-search" aria-hidden="true"></i></button>
<div class="fsr-box" id="fsrBox" role="dialog" aria-label="بحث في الموقع" hidden><button type="button" class="fsr-x" aria-label="إغلاق البحث"><i class="ti ti-x" aria-hidden="true"></i></button></div>
<script>(function(){var b=document.getElementById('toTop');if(!b)return;var on=false,t=false;
function chk(){t=false;var v=scrollY>600;if(v!==on){on=v;b.hidden=false;b.classList.toggle('show',v);}}
addEventListener('scroll',function(){if(!t){t=true;requestAnimationFrame(chk);}},{passive:true});
b.addEventListener('click',function(){scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});});chk();})();</script>
<?php wp_footer(); ?>
</body>
</html>
