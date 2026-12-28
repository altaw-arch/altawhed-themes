<?php
/** الصفحة الرئيسية (the original's markup; its sections' order and counts: «الرئيسية والقائمة»). */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main" class="site-main gm">

<section class="gm-hero gm-has-img" style="--hero-img:url('<?php echo esc_url( gm_look( 'hero_bg' ) ?: gm_img( 'hero.jpg' ) ); ?>')">
	<div class="gm-wrap gm-hero-in">
		<div class="gm-hero-text">
			<?php
			$gm_title = trim( gm_look( 'hero_title' ) );
			echo '' !== $gm_title ? '<h1>' . esc_html( $gm_title ) . '</h1>' : '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
			?>
			<p><?php echo esc_html( gm_look( 'hero_text' ) ); ?></p>
			<div class="gm-hero-search"><?php get_search_form(); ?></div>
			<ul class="gm-quick" aria-label="أقسام سريعة">
				<?php foreach ( array_merge( array( 'audio', 'video', 'book', 'article', 'consult' ), array_filter( array( 'recitation', 'msh' ), 'gm_count' ) ) as $gm_k ) : ?>
					<li><a href="<?php echo esc_url( gm_archive_url( $gm_k ) ); ?>"><?php echo gm_icon( $gm_k ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( gm_plural( $gm_k ) ); ?></span></a></li>
				<?php endforeach; ?>
				<?php $gm_files = array_filter( tawhed_season_files(), fn( $t ) => $t->count && 'hide' !== $t->tw['show'] ); ?>
				<?php if ( $gm_files ) : ?>
					<li><a href="<?php echo esc_url( tawhed_season_url() ); ?>"><?php echo gm_icon( 'season' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>ملفات المواسم</span></a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
</section>

<?php if ( gm_look( 'show_stats' ) ) : ?>
	<section class="gm-stats" aria-label="إحصاءات الموقع">
		<div class="gm-wrap gm-stats-in">
			<?php
			foreach ( array( 'article', 'audio', 'video', 'book', 'consult', 'recitation', 'msh' ) as $gm_k ) {
				$gm_n = gm_count( $gm_k );
				if ( $gm_n > 0 ) {
					echo '<a class="gm-stat" href="' . esc_url( gm_archive_url( $gm_k ) ) . '"><b>' . esc_html( number_format_i18n( $gm_n ) ) . '</b><span>' . esc_html( gm_plural( $gm_k ) ) . '</span></a>';
				}
			}
			if ( $gm_files ) {
				echo '<a class="gm-stat" href="' . esc_url( tawhed_season_url() ) . '"><b>' . esc_html( number_format_i18n( count( $gm_files ) ) ) . '</b><span>ملفات المواسم</span></a>';
			}
			?>
		</div>
	</section>
<?php endif; ?>

<?php
$gm_map = array( 'videos' => 'video', 'recitations' => 'recitation', 'articles' => 'article', 'books' => 'book' );
foreach ( tawhed_get_site_settings()['home'] as $gm_b ) {
	if ( ! $gm_b['on'] ) {
		continue;
	}
	if ( 'live' === $gm_b['key'] ) {
		gm_live_section( $gm_b['count'] ); // while there is a coming broadcast and it is shown («جدول البث»)
		continue;
	}
	if ( 'seasons' === $gm_b['key'] ) {
		tawhed_season_home_band( $gm_b['count'] ); // in its season
		continue;
	}
	if ( 'about' === $gm_b['key'] ) {
		get_template_part( 'template-parts/home-about' ); // once its page is saved
		continue;
	}
	if ( 'series' === $gm_b['key'] ) {
		$gm_list = gm_series_list( 'count', $gm_b['count'] );
		if ( $gm_list ) {
			echo '<section class="gm-home-section sec-series" aria-labelledby="h-series"><div class="gm-wrap"><div class="gm-sec-head"><h2 id="h-series">السلاسل العلمية</h2><a class="gm-more" href="' . esc_url( tawhed_url( 'series' ) ) . '">عرض الكل ←</a></div>' . gm_series_chips( $gm_list ) . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in gm_series_chips()
		}
		continue;
	}
	$gm_key = $gm_map[ $gm_b['key'] ] ?? $gm_b['key'];
	if ( isset( tawhed_sections()[ $gm_key ] ) ) {
		get_template_part( 'template-parts/home-section', null, array( 'key' => $gm_key, 'count' => $gm_b['count'] ) );
	}
}

$gm_social = gm_socials();
if ( $gm_social ) :
	?>
	<section class="gm-cta">
		<div class="gm-wrap gm-cta-in">
			<h2><?php echo esc_html( gm_look( 'cta_title' ) ); ?></h2>
			<p><?php echo esc_html( gm_look( 'cta_text' ) ); ?></p>
			<div class="gm-socials"><?php echo $gm_social; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in gm_socials() ?></div>
		</div>
	</section>
	<?php
endif;
?>
</main>
<?php
get_footer();
