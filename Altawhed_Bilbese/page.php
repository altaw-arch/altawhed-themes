<?php
/**
 * A single WordPress page (عن الجمعية، سياسة الخصوصية، اتصل بنا …) in the site's design:
 * the path (and the parent page when there is one), the title, the page's own picture when it has one,
 * the text in a clear reading size, its sub-pages when it has any, and the date it was last updated (d/m/y).
 * Flat colours only, so nothing competes with the site's header and footer.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$tawhed_id     = get_queried_object_id();
$tawhed_title  = get_the_title( $tawhed_id );
$tawhed_parent = wp_get_post_parent_id( $tawhed_id );
$tawhed_img    = (string) get_the_post_thumbnail_url( $tawhed_id, 'large' );
$tawhed_kids   = get_pages( array( 'child_of' => $tawhed_id, 'parent' => $tawhed_id, 'sort_column' => 'menu_order,post_title' ) );
?>
<style>
.pg{max-width:900px}
.pg-head{display:flex;align-items:flex-start;gap:14px;margin:4px 0 16px}
.pg-head .ic{width:48px;height:48px;flex:none;border-radius:14px;background:var(--burgundy);color:var(--gold-t, #E9D9A6);display:flex;align-items:center;justify-content:center;font-size:24px}
.pg-head h1{margin:0;font-size:26px;line-height:1.5;color:var(--ink)}
.pg-head small{display:block;color:var(--ink-2);font-size:12.5px;margin-top:2px}
.pg-card{background:#fff;border:.5px solid var(--line);border-radius:16px;overflow:hidden}
.pg-img{display:block;width:100%;max-height:420px;object-fit:cover;border-bottom:.5px solid var(--line)}
.pg-body{padding:22px 26px 26px;font-size:16.5px;line-height:2.1;color:var(--ink);overflow-wrap:anywhere}
.pg-body>*:first-child{margin-top:0}
.pg-body>*:last-child{margin-bottom:0}
.pg-body h2,.pg-body h3,.pg-body h4{color:var(--burgundy);line-height:1.6;margin:1.4em 0 .5em}
.pg-body h2{font-size:21px;padding-bottom:6px;border-bottom:2px solid var(--gold)}
.pg-body h3{font-size:18px}
.pg-body h4{font-size:16.5px}
.pg-body p{margin:0 0 1em}
.pg-body a{color:var(--green);text-decoration:underline;text-underline-offset:4px}
.pg-body a:hover{color:var(--burgundy)}
.pg-body ul,.pg-body ol{margin:0 0 1em;padding-inline-start:1.4em}
.pg-body li{margin:.25em 0}
.pg-body li::marker{color:var(--gold)}
.pg-body blockquote{margin:1.2em 0;padding:12px 18px;border-inline-start:4px solid var(--gold);background:var(--cream-l, #FBF6EA);border-radius:0 12px 12px 0;font-family:Amiri,serif;font-size:18px}
.pg-body img{max-width:100%;height:auto;border-radius:12px}
.pg-body figure{margin:1.2em 0}
.pg-body figcaption{font-size:13px;color:var(--ink-2);text-align:center}
.pg-body table{width:100%;border-collapse:collapse;margin:1em 0;font-size:15px}
.pg-body th,.pg-body td{border:.5px solid var(--line);padding:8px 10px;text-align:start}
.pg-body th{background:var(--p-sand, #F6F2E8)}
.pg-body hr{border:0;border-top:1px solid var(--line);margin:1.6em 0}
.pg-body iframe{max-width:100%;border:0;border-radius:12px}
.pg-kids{margin-top:16px}
.pg-kids h2{display:flex;align-items:center;gap:8px;font-size:17px;margin:0 0 10px;color:var(--burgundy)}
.pg-kids h2 i{color:var(--gold)}
.pg-kids ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px}
.pg-kids a{display:flex;align-items:center;gap:8px;padding:12px 14px;background:#fff;border:.5px solid var(--line);border-radius:12px;font-weight:600}
.pg-kids a i{color:var(--gold);font-size:18px}
.pg-kids a:hover{border-color:var(--gold);color:var(--burgundy)}
@media(max-width:620px){.pg-head h1{font-size:22px}.pg-head .ic{width:42px;height:42px;font-size:21px}.pg-body{padding:16px 16px 20px;font-size:16px}}
<?php if ( ! tawhed_one() ) : // the dark mode: موقع التوحيد only ?>
@media (prefers-color-scheme: dark){
  .pg-card,.pg-kids a{background:#221B1A;border-color:rgba(255,255,255,.1)}
  .pg-head h1,.pg-body{color:#EDE6DA}
  .pg-body h2,.pg-body h3,.pg-body h4,.pg-kids h2{color:#E9C96A}
  .pg-body a{color:#7CC79B}
  .pg-body a:hover,.pg-kids a:hover{color:#fff}
  .pg-body blockquote{background:#2A2220}
  .pg-body th{background:#2A2220}
  .pg-body th,.pg-body td,.pg-img{border-color:rgba(255,255,255,.1)}
  .pg-head small,.pg-body figcaption{color:#B8AC9C}
}
<?php endif; ?>
</style>
<div class="wrap pg">
  <div class="crumbs">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i>
    <?php if ( $tawhed_parent ) : ?><a href="<?php echo esc_url( get_permalink( $tawhed_parent ) ); ?>"><?php echo esc_html( get_the_title( $tawhed_parent ) ); ?></a><i class="ti ti-chevron-left"></i><?php endif; ?>
    <span class="cur"><?php echo esc_html( $tawhed_title ); ?></span>
  </div>
  <header class="pg-head">
    <span class="ic" aria-hidden="true"><i class="ti ti-file-text"></i></span>
    <div><h1><?php echo esc_html( $tawhed_title ); ?></h1><small>آخر تحديث: <?php echo esc_html( get_the_modified_date( "j/\u{200F}n/\u{200F}Y", $tawhed_id ) ); ?></small></div>
  </header>
  <?php
  while ( have_posts() ) :
	  the_post();
	  ?>
  <article class="pg-card">
	  <?php if ( $tawhed_img ) : ?><img class="pg-img" src="<?php echo esc_url( $tawhed_img ); ?>" alt="<?php echo esc_attr( $tawhed_title ); ?>"><?php endif; ?>
    <div class="pg-body"><?php the_content(); ?></div>
  </article>
  <?php endwhile; ?>
  <?php if ( $tawhed_kids ) : ?>
  <section class="pg-kids"><h2><i class="ti ti-files"></i>صفحات في هذا القسم</h2><ul>
	  <?php foreach ( $tawhed_kids as $tawhed_k ) : ?>
    <li><a href="<?php echo esc_url( get_permalink( $tawhed_k ) ); ?>"><i class="ti ti-file-text"></i><?php echo esc_html( get_the_title( $tawhed_k ) ); ?></a></li>
	  <?php endforeach; ?>
  </ul></section>
  <?php endif; ?>
</div>
<?php
get_footer();
