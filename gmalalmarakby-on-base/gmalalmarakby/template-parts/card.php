<?php
/** بطاقة محتوى، تتغيّر حسب القسم (the original's markup). */

defined( 'ABSPATH' ) || exit;
$gm_key  = gm_key();
$gm_part = 'book' === $gm_key && ! gm_is_old( get_the_ID() ) && get_post_meta( get_the_ID(), 'tawhed_preview', true );
$gm_tag  = '<span class="gm-badge">' . gm_icon( $gm_key ) . esc_html( gm_single_label( $gm_key ) ) . '</span>';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'gm-card gm-card-' . $gm_key ); ?>>

	<?php if ( 'consult' === $gm_key ) : ?>
		<div class="gm-card-body">
			<?php echo $gm_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h3 class="gm-card-title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?></a></h3>
			<?php $gm_q = gm_question( get_the_ID() ); ?>
			<?php if ( '' !== $gm_q ) : ?>
				<p class="gm-card-excerpt"><?php echo esc_html( wp_trim_words( $gm_q, 28, '…' ) ); ?></p>
			<?php endif; ?>
			<?php echo gm_meta_line(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
		</div>

	<?php else : ?>
		<a class="gm-card-media <?php echo 'book' === $gm_key ? 'gm-is-book' : ''; ?>" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php echo gm_card_picture( null, $gm_key ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
			<?php if ( in_array( $gm_key, array( 'audio', 'video', 'recitation' ), true ) ) : ?>
				<span class="gm-play" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
			<?php endif; ?>
		</a>
		<div class="gm-card-body">
			<?php echo $gm_part ? '<span class="gm-card-badges">' . $gm_tag . '<span class="gm-badge gm-warn">غير كاملة</span></span>' : $gm_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h3 class="gm-card-title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( wp_strip_all_tags( get_the_title() ) ); ?></a></h3>
			<?php if ( in_array( $gm_key, array( 'article', 'msh' ), true ) ) : ?>
				<p class="gm-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '…' ) ); ?></p>
			<?php endif; ?>
			<?php echo gm_meta_line(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
		</div>
	<?php endif; ?>

</article>
