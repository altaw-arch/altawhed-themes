<?php
/** أعلى الرئيسية: الصورة والعبارة والبحث (the original's markup). Under it: the parent's home page. */

defined( 'ABSPATH' ) || exit;
?>
<div class="gm">
<section class="gm-hero gm-has-img" style="--hero-img:url('<?php echo esc_url( gm_look( 'hero_bg' ) ?: gm_img( 'hero.jpg' ) ); ?>')">
	<div class="gm-wrap gm-hero-in">
		<div class="gm-hero-text">
			<?php
			$gm_title = trim( gm_look( 'hero_title' ) );
			echo '' !== $gm_title ? '<h1>' . esc_html( $gm_title ) . '</h1>' : '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
			?>
			<p><?php echo esc_html( gm_look( 'hero_text' ) ); ?></p>
			<div class="gm-hero-search"><?php get_search_form(); ?></div>
		</div>
	</div>
</section>
</div>
