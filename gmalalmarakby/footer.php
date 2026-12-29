<?php
/** تذييل الصفحة */

defined( 'ABSPATH' ) || exit;
?>
</div><?php /* #tawhed-page (header.php) */ ?>
<?php /* A page prints its own styles with itself, after <head>: the shared ones that come after them are linked again here (the file is cached). */ ?>
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/site/ui.css?ver=' . tawhed_asset_ver( 'assets/site/ui.css' ) ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources ?>

<?php /* The parent's footer (owner's request, 29 Dec 2026): a slim band with the accounts' icons, and the black copyright strip.
   Its colours are this site's: --ft-a and --ft-b (gm_pages_palette_css()). */ ?>
<footer>
	<?php tawhed_foot_counters_html(); // the sections' counters on its edge, as in the parent (owner, 29 Dec 2026); «أرقام العرض» ?>
	<div class="ft">
		<?php foreach ( tawhed_social_links() as $gm_i => list( $gm_icon, $gm_label, $gm_url ) ) : ?>
		<a<?php echo 0 === $gm_i ? ' class="ft-s1"' : ''; ?> href="<?php echo esc_url( $gm_url ); ?>" aria-label="<?php echo esc_attr( $gm_label ); ?>" target="_blank" rel="noopener"><i class="fa-brands <?php echo esc_attr( $gm_icon ); ?>" aria-hidden="true"></i></a>
		<?php endforeach; ?>
	</div>
	<div class="copy"><?php echo esc_html( tawhed_copy_line() ); ?></div>
</footer>

<div class="toast" id="toast" role="status"></div>
<button type="button" id="to-top" class="gm-to-top gm" aria-label="العودة إلى الأعلى" hidden>
	<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 14 6-6 6 6"/></svg>
</button>

<?php wp_footer(); ?>
</body>
</html>
