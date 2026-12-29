<?php
/**
 * The lists of WordPress's own (its categories, tags, dates, authors, the blog): one line for each, printed by the server,
 * the articles not moved yet among them. Search, ordinary pages and «not found» are the parent's index.php.
 */
defined( 'ABSPATH' ) || exit;
if ( is_search() || is_404() || ! ( is_archive() || is_home() ) ) {
	require is_file( __DIR__ . '/index-base.php' ) ? __DIR__ . '/index-base.php' : TAWHED_DIR . '/index.php'; // the first: as released, one theme (tools/build.py)
	return;
}
get_header();
?>
<style>
.gen-wrap{max-width:900px;margin:22px auto;padding:0 16px}
.gen-wrap h1{font-size:calc(24px*var(--fz,1));margin:0 0 14px}
.gen-card{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:10px;display:flex;gap:12px;align-items:center}
.gen-card .th{width:110px;aspect-ratio:16/9;border-radius:10px;background:var(--deep, #3B0F0F) center/cover;flex:none}
.gen-card b{display:block;font-size:calc(15.5px*var(--fz,1));line-height:1.6}
.gen-card small{color:var(--ink-2);font-size:calc(12px*var(--fz,1))}
.gen-card:hover b{color:var(--burgundy)}
.gen-empty{background:var(--surface,#fff);border:1px dashed var(--line);border-radius:14px;padding:26px;text-align:center;color:var(--ink-2)}
</style>
<div class="gen-wrap">
	<h1><?php echo esc_html( is_home() ? 'المدونة' : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			$gm_s   = tawhed_sections()[ gm_key() ] ?? null;
			$gm_img = get_the_post_thumbnail_url( null, 'medium' );
			?>
	<a class="gen-card" href="<?php the_permalink(); ?>">
			<?php if ( $gm_img ) : ?><span class="th" style="background-image:url('<?php echo esc_url( $gm_img ); ?>')"></span><?php endif; ?>
		<span><b><?php echo esc_html( get_the_title() ); ?></b><small><?php echo esc_html( $gm_s ? $gm_s['single'] : 'صفحة' ); ?> · <?php echo esc_html( get_the_date( "j/\u{200F}n/\u{200F}Y" ) ); ?></small></span>
	</a>
		<?php endwhile; ?>
		<?php the_posts_pagination( array( 'prev_text' => 'السابق', 'next_text' => 'التالي' ) ); ?>
	<?php else : ?>
	<div class="gen-empty">لا مواد هنا بعد.</div>
	<?php endif; ?>
</div>
<?php
get_footer();
