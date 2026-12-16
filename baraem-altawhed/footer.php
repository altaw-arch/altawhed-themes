<?php
/**
 * Site footer + install bar.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

?>
</main>

<footer class="site-footer">
	<svg class="footer-wave" viewBox="0 0 1440 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40 C120 0 240 0 360 20 C480 40 600 0 720 20 C840 40 960 0 1080 20 C1200 40 1320 0 1440 16 V40Z"/></svg>
	<div class="footer-inner">
		<div class="wrap footer-cols">
			<div class="footer-brand">
				<img src="<?php echo esc_url( baraem_logo_url() ); ?>" alt="" width="88" height="88" loading="lazy">
				<div>
					<div class="footer-name"><?php bloginfo( 'name' ); ?></div>
					<p><?php echo esc_html( baraem_opt( 'baraem_share_text' ) ); ?></p>
				</div>
			</div>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<div>
					<div class="footer-title">روابط</div>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'footer-links',
							'depth'          => 1,
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<div class="wrap footer-bottom">
			<span><?php echo '' !== trim( (string) baraem_opt( 'baraem_copy' ) ) ? esc_html( baraem_opt( 'baraem_copy' ) ) : 'جميع الحقوق محفوظة © ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( get_bloginfo( 'name' ) ); ?></span>
		</div>
	</div>
</footer>

<?php baraem_series_drawer(); ?>

<?php if ( baraem_opt( 'baraem_install_on' ) ) : ?>
<div class="install-bar" id="baraem-install" hidden>
	<button class="install-btn" type="button" id="baraem-install-btn" aria-label="<?php echo esc_attr( baraem_opt( 'baraem_install_title' ) ); ?>">
		<svg class="install-icon" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true">
			<path d="M12 3.5v10.5" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/>
			<path d="M7.5 10l4.5 4.5 4.5-4.5" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
			<path d="M4.5 15.5v2.5a2.5 2.5 0 0 0 2.5 2.5h10a2.5 2.5 0 0 0 2.5-2.5v-2.5" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/>
		</svg>
	</button>
	<span class="install-sub" data-ios="اضغط زر المشاركة في المتصفح ثم «إضافة إلى الشاشة الرئيسية»"<?php echo '' !== baraem_owner_text( 'baraem_install_text' ) ? '>' . esc_html( baraem_owner_text( 'baraem_install_text' ) ) : ' hidden>'; ?></span>
</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
