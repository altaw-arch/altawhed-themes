<?php
/** تذييل الصفحة (the original's markup). */

defined( 'ABSPATH' ) || exit;
$gm_cols = array_filter( array( 'footer-1', 'footer-2', 'footer-3' ), 'is_active_sidebar' );
?>
</div><?php /* #tawhed-page (header.php) */ ?>
<?php /* A page prints its own styles with itself, after <head>: the shared ones that come after them are linked again here (the file is cached). */ ?>
<link rel="stylesheet" href="<?php echo esc_url( TAWHED_URI . '/assets/site/ui.css?ver=' . tawhed_asset_ver( 'assets/site/ui.css' ) ); ?>"><?php // phpcs:ignore WordPress.WP.EnqueuedResources ?>

<footer class="gm-site-footer gm">
	<?php if ( $gm_cols ) : ?>
		<div class="gm-wrap gm-footer-widgets">
			<?php foreach ( $gm_cols as $gm_col ) : ?>
				<div class="gm-footer-col"><?php dynamic_sidebar( $gm_col ); ?></div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="gm-wrap gm-footer-bottom">
		<?php
		wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'container_class' => 'gm-footer-nav', 'container_aria_label' => 'روابط التذييل', 'menu_class' => 'menu', 'fallback_cb' => false, 'depth' => 1 ) );
		$gm_social = gm_socials();
		if ( $gm_social ) {
			echo '<div class="gm-socials">' . $gm_social . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in gm_socials()
		}
		?>
		<p class="gm-copy"><?php echo esc_html( tawhed_copy_line() ); ?></p>
	</div>
</footer>

<div class="toast" id="toast" role="status"></div>
<button type="button" id="to-top" class="gm-to-top gm" aria-label="العودة إلى الأعلى" hidden>
	<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 14 6-6 6 6"/></svg>
</button>

<?php wp_footer(); ?>
</body>
</html>
