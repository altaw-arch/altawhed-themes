<?php
/**
 * Article page body (design: _dev/prototype/article.html), filled from the database.
 * A reading page: one narrow column, the article's head (category, title, lede, writer, date, reading time), its own
 * designed picture when it has one, the text in a classic Arabic face (Amiri) at a large reading size, attachments,
 * the writer's box and the previous / next article; beside it, as on the site's other item pages, the suggestions. Nothing is shown without data; nothing is invented.
 */
defined( 'ABSPATH' ) || exit;

$tawhed_id    = get_queried_object_id();
$tawhed_title = get_the_title( $tawhed_id );
$tawhed_raw   = (string) get_post_field( 'post_content', $tawhed_id );
$tawhed_body  = apply_filters( 'the_content', $tawhed_raw );
$tawhed_lede  = has_excerpt( $tawhed_id ) ? get_the_excerpt( $tawhed_id ) : '';
$tawhed_img   = (string) get_the_post_thumbnail_url( $tawhed_id, 'large' );
$tawhed_msh   = 'tawhed_msh' === get_post_type( $tawhed_id ); // «بقلم المشرف» (inc/msh.php) uses this page too
$tawhed_cats  = get_the_terms( $tawhed_id, $tawhed_msh ? 'tawhed_msh_cat' : 'tawhed_article_cat' );
$tawhed_cat   = ( $tawhed_cats && ! is_wp_error( $tawhed_cats ) ) ? $tawhed_cats[0] : null;
$tawhed_sks   = get_the_terms( $tawhed_id, 'tawhed_sheikh' );
$tawhed_sks   = ( $tawhed_sks && ! is_wp_error( $tawhed_sks ) ) ? $tawhed_sks : array();
$tawhed_sk    = $tawhed_sks ? $tawhed_sks[0] : null;
$tawhed_full  = $tawhed_sk ? tawhed_sheikh_fullname( $tawhed_sk ) : '';
// The date goes on the author's line (no reading time: the owner's decision).
$tawhed_date  = '<span class="art-date"><i class="ti ti-calendar"></i>' . esc_html( get_the_date( "j/\u{200F}n/\u{200F}Y", $tawhed_id ) ) . '</span>' . tawhed_views_tag( $tawhed_id, 'art-date' );
$tawhed_att   = array_values( array_filter( (array) ( get_post_meta( $tawhed_id, 'tawhed_attachments', true ) ?: array() ), fn( $a ) => ! empty( $a['url'] ) ) );
// How many articles the writer has (for his box).
$tawhed_count = $tawhed_sk ? (int) ( new WP_Query(
	array(
		'post_type'      => $tawhed_msh ? 'tawhed_msh' : 'tawhed_article',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'tax_query'      => array( array( 'taxonomy' => 'tawhed_sheikh', 'terms' => $tawhed_sk->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	)
) )->found_posts : 0;
// Previous / next article (by date, the whole section).
$tawhed_prev = get_adjacent_post( false, '', true );
$tawhed_next = get_adjacent_post( false, '', false );
$tawhed_who  = function ( $p ) {
	$t = get_the_terms( $p, 'tawhed_sheikh' );
	return ( $t && ! is_wp_error( $t ) ) ? tawhed_sheikh_fullname( $t[0] ) : '';
};
?>
<div class="art-progress" id="artProgress" aria-hidden="true"><span></span></div>
<div class="wrap art">
  <div class="crumbs">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i>
    <a href="<?php echo esc_url( tawhed_url( 'library' ) ); ?>">المكتبة</a><i class="ti ti-chevron-left"></i>
    <a href="<?php echo esc_url( tawhed_url( $tawhed_msh ? 'msh' : 'articles' ) ); ?>"><?php echo $tawhed_msh ? 'بقلم المشرف' : 'المقالات'; ?></a><i class="ti ti-chevron-left"></i>
    <?php if ( $tawhed_cat ) : ?><a href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><?php echo esc_html( $tawhed_cat->name ); ?></a><i class="ti ti-chevron-left"></i><?php endif; ?>
    <span class="cur"><?php echo esc_html( $tawhed_title ); ?></span>
  </div>

  <div class="layout">
  <article class="card art-main">
    <header class="art-head<?php echo $tawhed_img ? ' has-pic' : ''; ?>">
      <?php /* With a picture (owner's choice, option د): it is the darkened background of the title, the writer and the date;
         the tools stay under it. */ ?>
      <div class="art-hi"<?php echo $tawhed_img ? ' style="--img:url(&quot;' . esc_url( $tawhed_img ) . '&quot;)"' : ''; ?>>
      <div class="art-hbox">
      <?php if ( $tawhed_cat ) : ?><a class="art-cat" href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><?php echo esc_html( $tawhed_cat->name ); ?></a><?php endif; ?>
      <h1><span><?php echo esc_html( $tawhed_title ); ?></span></h1>
      <?php if ( $tawhed_lede ) : ?><p class="art-lede"><span><?php echo esc_html( $tawhed_lede ); ?></span></p><?php endif; ?>
      <div class="art-by">
        <?php if ( $tawhed_sk ) : ?>
        <?php $tawhed_sk_url = tawhed_sheikh_page( $tawhed_sk ); ?>
        <div class="art-who"><a class="av" href="<?php echo esc_url( $tawhed_sk_url ); ?>" data-sheikh="<?php echo esc_attr( $tawhed_full ); ?>" aria-hidden="true" tabindex="-1"></a><span><small>بقلم</small><span class="art-line"><a href="<?php echo esc_url( $tawhed_sk_url ); ?>" data-sheikh-name="<?php echo esc_attr( $tawhed_full ); ?>"><?php echo tawhed_sheikh_display_html( $tawhed_full ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a><?php echo $tawhed_date; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></span></span></div>
        <?php else : ?>
        <?php echo $tawhed_date; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?>
        <?php endif; ?>
      </div>
      </div>
      </div>
      <div class="art-tools" role="toolbar" aria-label="أدوات المقال">
        <button type="button" data-share data-share-title="<?php echo esc_attr( $tawhed_title ); ?>" title="مشاركة"><i class="ti ti-share"></i><span>مشاركة</span></button>
        <button type="button" id="artBigger" title="تكبير الخط" aria-label="تكبير الخط"><i class="ti ti-text-increase"></i></button>
        <button type="button" id="artSmaller" title="تصغير الخط" aria-label="تصغير الخط"><i class="ti ti-text-decrease"></i></button>
        <button type="button" id="artCopy" title="نسخ الرابط" aria-label="نسخ الرابط"><i class="ti ti-link"></i></button>
        <button type="button" id="artPrint" title="طباعة" aria-label="طباعة"><i class="ti ti-printer"></i></button>
      </div>
    </header>

    <div class="art-body" id="artBody"><?php echo $tawhed_body; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output ?></div>

    <?php if ( $tawhed_att ) : ?>
    <section class="art-att">
      <h2><i class="ti ti-paperclip"></i>مرفقات</h2>
      <?php foreach ( $tawhed_att as $tawhed_a ) : ?>
      <a href="<?php echo esc_url( tawhed_download_url( $tawhed_a['url'] ) ); ?>" download><i class="ti ti-file-download"></i><span><?php echo esc_html( $tawhed_a['title'] ?: wp_basename( $tawhed_a['url'] ) ); ?></span></a>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ( $tawhed_sk ) : ?>
    <section class="art-author">
      <span class="av" data-sheikh="<?php echo esc_attr( $tawhed_full ); ?>"></span>
      <div>
        <small>الكاتب</small>
        <b data-sheikh-name="<?php echo esc_attr( $tawhed_full ); ?>"><?php echo tawhed_sheikh_display_html( $tawhed_full ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></b>
        <?php if ( $tawhed_count > 1 ) : ?><span class="n"><?php echo esc_html( $tawhed_count <= 10 ? $tawhed_count . ' مقالات' : $tawhed_count . ' مقالًا' ); ?></span><?php endif; ?>
      </div>
      <a class="go" href="<?php echo esc_url( tawhed_sheikh_page( $tawhed_sk ) ); ?>"><?php echo esc_html( tawhed_one() ? tawhed_about_label() : 'صفحة الشيخ' ); ?> <i class="ti ti-chevron-left"></i></a>
    </section>
    <?php endif; ?>

    <?php if ( $tawhed_prev || $tawhed_next ) : ?>
    <nav class="art-nav">
      <?php if ( $tawhed_prev ) : ?><a href="<?php echo esc_url( get_permalink( $tawhed_prev ) ); ?>"><small><i class="ti ti-chevron-right"></i>المقال السابق</small><b><?php echo esc_html( get_the_title( $tawhed_prev ) ); ?></b></a><?php else : ?><span></span><?php endif; ?>
      <?php if ( $tawhed_next ) : ?><a class="nx" href="<?php echo esc_url( get_permalink( $tawhed_next ) ); ?>"><small>المقال التالي<i class="ti ti-chevron-left"></i></small><b><?php echo esc_html( get_the_title( $tawhed_next ) ); ?></b></a><?php endif; ?>
    </nav>
    <?php endif; ?>
  </article>
  <aside class="art-side">
    <?php /* Suggestions: same writer, same topic, and general (assets/site/suggest.js). */ ?>
    <section class="sugg" data-suggest="<?php echo $tawhed_msh ? 'msh' : 'article'; ?>" data-current="<?php echo esc_attr( $tawhed_id ); ?>"></section>
  </aside>
  </div>
</div>
