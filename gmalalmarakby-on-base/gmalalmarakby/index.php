<?php
/**
 * Everything without its own template: search results, WordPress's own categories, tags and dates, ordinary pages, and "not found".
 * Uses the site's shared design (header, nav, footer, cards).
 */
defined( 'ABSPATH' ) || exit;
get_header();
$gm_list = function () { // the current query, one line each
	?>
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			$tawhed_s   = tawhed_sections()[ gm_key() ] ?? null;
			$tawhed_img = get_the_post_thumbnail_url( null, 'medium' );
			?>
			<a class="gen-card" href="<?php the_permalink(); ?>">
				<?php if ( $tawhed_img ) : ?><span class="th" style="background-image:url('<?php echo esc_url( $tawhed_img ); ?>')"></span><?php endif; ?>
				<span><b><?php echo esc_html( get_the_title() ); ?></b><small><?php echo esc_html( $tawhed_s ? $tawhed_s['single'] : 'صفحة' ); ?> · <?php echo esc_html( get_the_date( "j/\u{200F}n/\u{200F}Y" ) ); ?></small></span>
			</a>
		<?php endwhile; ?>
		<?php the_posts_pagination( array( 'prev_text' => 'السابق', 'next_text' => 'التالي' ) ); ?>
	<?php else : ?>
		<div class="gen-empty"><?php echo is_search() ? 'لا نتائج. جرّب كلمة أخرى.' : 'لا مواد هنا بعد.'; ?></div>
	<?php endif; ?>
	<?php
};
?>
<style>
.gen-wrap{max-width:900px;margin:22px auto;padding:0 16px}
.gen-wrap h1{font-size:calc(24px*var(--fz,1));margin:0 0 14px}
.gen-card{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:10px;display:flex;gap:12px;align-items:center}
.gen-card .th{width:110px;aspect-ratio:16/9;border-radius:10px;background:var(--deep, #3B0F0F) center/cover;flex:none}
.gen-card b{display:block;font-size:calc(15.5px*var(--fz,1));line-height:1.6}
.gen-card small{color:var(--ink-2);font-size:calc(12px*var(--fz,1))}
.gen-card:hover b{color:var(--burgundy)}
.gen-page{background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:18px 20px;line-height:2}
.gen-empty{background:var(--surface,#fff);border:1px dashed var(--line);border-radius:14px;padding:26px;text-align:center;color:var(--ink-2)}
/* Search results: a search box, the sections to choose from, one list closest first. */
.lsp-form{display:flex;align-items:center;gap:8px;background:var(--surface,#fff);border:1px solid var(--line);border-radius:14px;padding:6px 6px 6px 8px;margin:0 0 14px}
.lsp-form:focus-within{border-color:var(--gold);box-shadow:0 0 0 1px var(--gold)}
.lsp-form i{font-size:calc(20px*var(--fz,1));color:var(--ink-2);margin-inline-start:6px}
.lsp-form input{flex:1;min-width:0;border:0;background:none;font:500 calc(16px*var(--fz,1)) var(--font-body);color:var(--ink);padding:8px 4px;outline:none}
.lsp-form button{border:0;border-radius:10px;background:var(--green);color:#fff;font:700 calc(14px*var(--fz,1)) var(--font-body);padding:0 20px;height:40px;cursor:pointer}
.lsp-form button:hover{background:var(--burgundy)}
.lsp-count{color:var(--ink-2);font-size:calc(14px*var(--fz,1));margin:0 0 10px}
.lsp-count:empty{display:none}
.lsp-f{display:flex;gap:8px;overflow-x:auto;padding:2px 2px 10px;margin:0 0 6px;scrollbar-width:thin}
.lsp-f[hidden]{display:none}
.lsp-f button{flex:none;display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 12px;border-radius:18px;border:1px solid var(--line);background:var(--surface,#fff);color:var(--ink);font:600 calc(13.5px*var(--fz,1)) var(--font-body);cursor:pointer;white-space:nowrap}
.lsp-f button i{font-size:calc(16px*var(--fz,1));color:var(--gold-d, #8A6A1F)} /* the darker gold: the gold on white was too faint for an icon */
.lsp-f button span{min-width:22px;height:20px;padding:0 6px;border-radius:10px;background:var(--sand, #F1ECDF);color:var(--ink-2);font-size:calc(11.5px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center}
.lsp-f button:hover{border-color:var(--gold)}
.lsp-f button[aria-pressed="true"]{background:var(--green);border-color:var(--green);color:#fff}
.lsp-f button[aria-pressed="true"] i{color:#fff}.lsp-f button[aria-pressed="true"] span{background:rgba(0,0,0,.22);color:#fff}
.lsr-list{display:grid;gap:10px}
.lsr{display:flex;align-items:center;gap:14px;background:var(--surface,#fff);border:.5px solid var(--line);border-radius:14px;padding:10px;transition:border-color .15s,box-shadow .15s}
.lsr:hover{border-color:var(--gold);box-shadow:0 6px 16px rgba(0,0,0,.06)}
.lsr:hover b{color:var(--burgundy)}
.lsr-pic{flex:none;width:132px;aspect-ratio:16/9;border-radius:10px;background:var(--deep, #3B0F0F) center/cover no-repeat}
.lsr-pic.round{width:64px;aspect-ratio:1;border-radius:50%;margin-inline:34px}
.lsr-pic.none{display:flex;align-items:center;justify-content:center;background:linear-gradient(160deg,var(--burgundy, #7A1F1F),var(--deep-2, #2A0A0A));color:var(--gold-l, #E9C96A);font-size:calc(30px*var(--fz,1))}
.lsr-tx{min-width:0;flex:1;display:grid;gap:6px}
.lsr-tx b{font-size:calc(15.5px*var(--fz,1));line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lsr-m{display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;font-size:calc(12.5px*var(--fz,1));color:var(--ink-2)}
.lsr-m > span{display:inline-flex;align-items:center;gap:5px}
.lsr-m i{font-size:calc(15px*var(--fz,1));color:var(--gold)}
.lsr-k{background:var(--sand, #F6F1E6);border-radius:12px;padding:2px 10px;color:var(--ink);font-weight:600}
.lsr-av{width:22px;height:22px;border-radius:50%;overflow:hidden;flex:none;background:var(--deep, #3B0F0F);color:var(--gold-t, #E9D9A6);font-size:calc(9px*var(--fz,1));display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--gold)}
.lsr-av img{width:100%;height:100%;object-fit:cover}
.lsr-more{display:block;margin:14px auto 0;height:42px;padding:0 24px;border-radius:12px;border:1px solid var(--line);background:var(--surface,#fff);font:700 calc(14px*var(--fz,1)) var(--font-body);color:var(--ink);cursor:pointer}
.lsr-more:hover{border-color:var(--gold)}
@media (max-width:600px){
  .lsr{gap:10px;padding:8px}
  .lsr-pic{width:96px}
  .lsr-pic.round{width:52px;margin-inline:22px}
  .lsr-tx b{font-size:calc(14.5px*var(--fz,1))}
  .lsr-m{gap:4px 10px;font-size:calc(12px*var(--fz,1))}
}
</style>
<div class="gen-wrap">
<?php if ( is_search() ) : ?>
	<h1>نتائج البحث</h1>
	<?php /* Search again from the page itself. */ ?>
	<form class="lsp-form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<i class="ti ti-search" aria-hidden="true"></i>
		<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="ابحث عن درس أو كتاب أو شيخ…" aria-label="البحث في الموقع">
		<button type="submit">بحث</button>
	</form>
	<p class="lsp-count" id="lspCount" aria-live="polite"></p>
	<div class="lsp-f" id="lspF" role="group" aria-label="نوع النتائج" hidden></div>
	<?php /* Filled by assets/site/search.js from the site's index (closest first, spelling-tolerant); WordPress's own results below stay for a browser without JavaScript. */ ?>
	<div id="lsPage" data-q="<?php echo esc_attr( get_search_query() ); ?>"></div>
	<div id="lsServer">
	<?php $gm_list(); ?>
	</div>
<?php elseif ( is_archive() || is_home() ) : ?>
	<h1><?php echo esc_html( is_home() ? 'المدونة' : wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
	<?php $gm_list(); ?>
<?php elseif ( is_404() ) : ?>
	<h1>الصفحة غير موجودة</h1>
	<div class="gen-empty">لم نجد هذه الصفحة. يمكنك البحث من أعلى الصفحة، أو العودة إلى <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a>.</div>
<?php elseif ( have_posts() ) : ?>
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<h1><?php echo esc_html( get_the_title() ); ?></h1>
		<div class="gen-page"><?php the_content(); ?></div>
	<?php endwhile; ?>
<?php endif; ?>
</div>
<?php
get_footer();
