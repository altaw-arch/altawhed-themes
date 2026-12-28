<?php
/** «عن الشيخ» في الرئيسية: صورته واسمه وأول سيرته، ورابط صفحته (inc/about-design.php). Nothing before its page is saved. */

defined( 'ABSPATH' ) || exit;
if ( ! tawhed_about_saved() ) {
	return;
}
$gm_a     = tawhed_about_get();
$gm_photo = tawhed_about_photo( $gm_a['photo'] );
$gm_bio   = '';
foreach ( $gm_a['blocks'] as $gm_b ) {
	if ( 'bio' === $gm_b['type'] && '' === $gm_bio ) {
		$gm_bio = wp_trim_words( tawhed_plain_text( (string) ( $gm_b['html'] ?? '' ) ), 55, '…' );
	}
}
$gm_name = trim( (string) $gm_a['name'] ) ?: tawhed_about_sheikh()['name'];
if ( '' === $gm_name && '' === $gm_bio && '' === $gm_photo ) {
	return;
}
?>
<section class="gm-home-section sec-about" aria-labelledby="h-about">
	<div class="gm-wrap">
		<div class="gm-sec-head">
			<h2 id="h-about"><span class="gm-h-ico"><?php echo gm_icon( 'about' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( tawhed_about_label() ); ?></h2>
			<a class="gm-more" href="<?php echo esc_url( tawhed_url( 'about' ) ); ?>">اقرأ المزيد ←</a>
		</div>
		<div class="gm-about">
			<?php if ( $gm_photo ) : ?><img src="<?php echo esc_url( $gm_photo ); ?>" alt="" width="120" height="120" loading="lazy" decoding="async"><?php endif; ?>
			<div>
				<?php if ( '' !== $gm_name ) : ?><h3 class="gm-card-title"><a href="<?php echo esc_url( tawhed_url( 'about' ) ); ?>"><?php echo esc_html( $gm_name ); ?></a></h3><?php endif; ?>
				<?php if ( '' !== trim( (string) $gm_a['line'] ) ) : ?><p class="gm-meta"><?php echo esc_html( $gm_a['line'] ); ?></p><?php endif; ?>
				<?php if ( '' !== $gm_bio ) : ?><p class="gm-about-bio"><?php echo esc_html( $gm_bio ); ?></p><?php endif; ?>
			</div>
		</div>
	</div>
</section>
