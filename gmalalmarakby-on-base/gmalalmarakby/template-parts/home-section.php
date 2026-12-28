<?php
/** قسم في الصفحة الرئيسية. $args: key, count. */

defined( 'ABSPATH' ) || exit;
$gm_key = $args['key'];
$gm_q   = new WP_Query( array( 'post_type' => gm_types( $gm_key ), 'post_status' => 'publish', 'posts_per_page' => (int) $args['count'], 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
if ( ! $gm_q->have_posts() ) {
	return;
}
$gm_more = gm_archive_url( $gm_key );
?>
<section class="gm-home-section sec-<?php echo esc_attr( $gm_key ); ?>" aria-labelledby="h-<?php echo esc_attr( $gm_key ); ?>">
	<div class="gm-wrap">
		<div class="gm-sec-head">
			<h2 id="h-<?php echo esc_attr( $gm_key ); ?>"><span class="gm-h-ico"><?php echo gm_icon( $gm_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo esc_html( 'msh' === $gm_key ? gm_plural( $gm_key ) : 'أحدث ' . gm_plural( $gm_key ) ); ?></h2>
			<a class="gm-more" href="<?php echo esc_url( $gm_more ); ?>">عرض الكل ←</a>
		</div>
		<?php gm_cards( gm_grid( $gm_key ), $gm_q ); ?>
	</div>
</section>
