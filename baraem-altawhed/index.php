<?php
/**
 * Fallback template: search results, tags, dates, blog.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

get_header();

if ( is_search() ) {
	/* translators: %s: search terms */
	$baraem_title = sprintf( 'نتائج البحث عن: %s', get_search_query() );
} elseif ( is_archive() ) {
	$baraem_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$baraem_title = 'أحدث الحلقات';
}
?>
<div class="wrap stack page-pad">
	<section>
		<h1 class="h2"><?php echo esc_html( $baraem_title ); ?></h1>
		<?php if ( is_search() ) : ?>
			<?php /* Search again from the page itself: the results change as the words are typed (assets/js/app.js, 13 Dec 2026). */ ?>
			<form class="search-form page-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label class="screen-reader-text" for="page-search-q">ابحث</label>
				<input type="search" id="page-search-q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="ابحث عن مسلسل أو حلقة" autocomplete="off">
				<button type="submit" aria-label="بحث"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></button>
			</form>
			<p class="page-search-count" id="page-search-count" aria-live="polite"></p>
			<div id="page-search-live" hidden></div>
		<?php endif; ?>
		<div id="page-search-server">
		<?php if ( have_posts() ) : ?>
			<div class="grid cards">
				<?php
				while ( have_posts() ) :
					the_post();
					baraem_card( get_the_ID() );
				endwhile;
				?>
			</div>
			<?php baraem_pagination(); ?>
		<?php else : ?>
			<div class="empty">
				<p>لم نجد شيئًا هنا. جرّب كلمة أخرى، أو اختر قسمًا تحبه.</p>
				<a class="btn btn-sun" href="<?php echo esc_url( baraem_random_url() ); ?>" rel="nofollow">فاجئني بحلقة</a>
			</div>
		<?php endif; ?>
		</div>
	</section>
</div>
<?php
get_footer();
