<?php
/**
 * Not found.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

get_header();
?>
<div class="wrap page-pad">
	<section class="empty empty-big">
		<img src="<?php echo esc_url( baraem_logo_url() ); ?>" alt="" width="180" height="180">
		<h1 class="h2">أوه! هذه الصفحة طارت مع السحاب</h1>
		<p>لا بأس، هيا نعود ونختار شيئًا ممتعًا.</p>
		<div class="hero-actions">
			<a class="btn btn-sun" href="<?php echo esc_url( home_url( '/' ) ); ?>">إلى الرئيسية</a>
			<a class="btn btn-light" href="<?php echo esc_url( baraem_random_url() ); ?>" rel="nofollow">فاجئني بحلقة</a>
		</div>
	</section>
</div>
<?php
get_footer();
