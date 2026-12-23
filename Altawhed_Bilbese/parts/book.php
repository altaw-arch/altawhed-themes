<?php
/**
 * Book page body (markup from the approved prototype book.html), filled from the database.
 * Also used for a magazine issue. Rows without data are not shown; nothing is invented.
 */
defined( 'ABSPATH' ) || exit;

$tawhed_id    = get_queried_object_id();
$tawhed_type  = get_post_type( $tawhed_id );
$tawhed_m     = fn( $k ) => get_post_meta( $tawhed_id, $k, true );
$tawhed_title = get_the_title( $tawhed_id );
$tawhed_pdf   = (string) $tawhed_m( 'tawhed_media_url' );
$tawhed_sks   = get_the_terms( $tawhed_id, 'tawhed_sheikh' );
$tawhed_sk    = ( $tawhed_sks && ! is_wp_error( $tawhed_sks ) ) ? $tawhed_sks[0] : null;
$tawhed_auth  = (string) $tawhed_m( 'tawhed_author' );
$tawhed_full  = $tawhed_sk ? tawhed_sheikh_fullname( $tawhed_sk ) : '';
// The author written in the editor comes first (owner, 12 Dec 2026: on a sheikh's site every item carries the site's
// sheikh, so a book by someone else showed the sheikh as its author). The item's sheikh is shown, linked with his photo,
// only when no author is written or when the one written is that sheikh (the names compared without titles or marks).
$tawhed_key = function ( $n ) {
	$n = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0640}]|\([^)]*\)/u', '', (string) $n );
	$n = preg_replace( '/(?:^|\s)(?:الشيخ|الدكتور|العلامة|فضيلة|د\s*\/|د\.)(?=\s|$)/u', ' ', ' ' . $n . ' ' );
	return preg_replace( '/\s+/u', '', strtr( $n, array( 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه' ) ) );
};
if ( $tawhed_sk && '' !== trim( $tawhed_auth ) && ( '' === $tawhed_key( $tawhed_auth ) || false === mb_strpos( $tawhed_key( $tawhed_full ), $tawhed_key( $tawhed_auth ) ) ) ) {
	$tawhed_sk   = null;
	$tawhed_full = '';
}
$tawhed_cats  = get_the_terms( $tawhed_id, 'tawhed_book_cat' );
$tawhed_cat   = ( $tawhed_cats && ! is_wp_error( $tawhed_cats ) ) ? $tawhed_cats[0] : null;
$tawhed_img   = (string) get_the_post_thumbnail_url( $tawhed_id, 'large' );
$tawhed_pages = (int) $tawhed_m( 'tawhed_pages' );
$tawhed_size  = (int) $tawhed_m( 'tawhed_file_size' );
// «نسخة غير كاملة» (its editor's tick box): a notice («نسخة غير كاملة» alone, owner 12 Dec 2026), and with «قراءة فقط»
// no download.
$tawhed_prev  = 'tawhed_book' === $tawhed_type && (bool) $tawhed_m( 'tawhed_preview' );
$tawhed_dl    = ! ( $tawhed_prev && $tawhed_m( 'tawhed_preview_ro' ) );
$tawhed_mag   = 'tawhed_magazine' === $tawhed_type;
// A magazine issue is named by Hijri month and year («محرم 1447 هـ»); older items may still carry a free-text label.
$tawhed_hm    = tawhed_hijri_month( $tawhed_m( 'tawhed_hmonth' ) );
$tawhed_hy    = tawhed_hijri_year( $tawhed_m( 'tawhed_year' ) );
$tawhed_issue = $tawhed_mag && $tawhed_hm && $tawhed_hy ? tawhed_hijri_months()[ $tawhed_hm - 1 ] . ' ' . $tawhed_hy . ' هـ' : (string) $tawhed_m( 'tawhed_issue' );
$tawhed_sz    = $tawhed_size ? ( $tawhed_size >= 1048576 ? rtrim( rtrim( number_format( $tawhed_size / 1048576, 1 ), '0' ), '.' ) . ' م.ب' : max( 1, round( $tawhed_size / 1024 ) ) . ' ك.ب' ) : '';
$tawhed_list  = $tawhed_mag ? tawhed_url( 'magazine' ) : tawhed_url( 'books' );
$tawhed_listn = $tawhed_mag ? 'مجلة التوحيد' : 'الكتب';
$tawhed_about = trim( (string) get_post_field( 'post_content', $tawhed_id ) );
$tawhed_short = preg_replace( '/^كتاب\s+/u', '', $tawhed_title );
// Author: a sheikh of the site (linked, with photo) or a plain name.
$tawhed_author_html = $tawhed_sk
	? '<span data-sheikh-name="' . esc_attr( $tawhed_full ) . '" data-plain>' . tawhed_sheikh_display_html( $tawhed_full, true ) . '</span>'
	: esc_html( $tawhed_auth );
$tawhed_rows = array_filter(
	array(
		array( 'ti-user-edit', 'المؤلف', $tawhed_sk ? '<a href="' . esc_url( get_term_link( $tawhed_sk ) ) . '" data-sheikh-name="' . esc_attr( $tawhed_full ) . '">' . tawhed_sheikh_display_html( $tawhed_full ) . '</a>' : esc_html( $tawhed_auth ) ),
		array( 'ti-hash', 'العدد', esc_html( $tawhed_issue ) ),
		array( 'ti-category', 'القسم', $tawhed_cat ? '<a href="' . esc_url( get_term_link( $tawhed_cat ) ) . '">' . esc_html( $tawhed_cat->name ) . '</a>' : '' ),
		array( 'ti-building', 'الناشر', esc_html( (string) $tawhed_m( 'tawhed_publisher' ) ) ),
		array( 'ti-calendar', 'سنة النشر', $tawhed_mag ? '' : esc_html( (string) $tawhed_m( 'tawhed_year' ) ) ),
		array( 'ti-file-text', 'عدد الصفحات', $tawhed_pages ? (string) $tawhed_pages : '' ),
		// Two rows (owner's request, 0.6.8): «الصيغة: PDF», and «الحجم» once known («إكمال المدد» fills it).
		array( 'ti-file-type-pdf', 'الصيغة', $tawhed_pdf ? 'PDF' : '' ),
		array( 'ti-weight', 'الحجم', $tawhed_pdf && $tawhed_sz ? esc_html( $tawhed_sz ) : '' ),
		array( 'ti-calendar-plus', 'أُضيف للموقع', esc_html( get_the_date( "j/\u{200F}n/\u{200F}Y", $tawhed_id ) ) ),
		array( 'ti-eye', 'مرات القراءة', tawhed_count_of( $tawhed_id, 'read' ) ? esc_html( number_format_i18n( tawhed_count_of( $tawhed_id, 'read' ) ) ) : ( tawhed_num( 'view_on' ) && tawhed_num( 'view_min' ) <= 1 ? 'لا قراءات' : '' ) ), // as on the cards (views.js)
		array( 'ti-download', 'مرات التحميل', tawhed_count_of( $tawhed_id, 'download' ) ? esc_html( number_format_i18n( tawhed_count_of( $tawhed_id, 'download' ) ) ) : '' ),
	),
	fn( $r ) => '' !== $r[2]
);
$tawhed_meta_line = implode( ' · ', array_filter( array( $tawhed_pdf ? 'PDF' : '', $tawhed_pages ? $tawhed_pages . ' صفحة' : '', $tawhed_sz ) ) );
?>
<div class="wrap">
  <div class="crumbs">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i>
    <a href="<?php echo esc_url( tawhed_url( 'library' ) ); ?>">المكتبة</a><i class="ti ti-chevron-left"></i>
    <a href="<?php echo esc_url( $tawhed_list ); ?>"><?php echo esc_html( $tawhed_listn ); ?></a><i class="ti ti-chevron-left"></i>
    <?php if ( $tawhed_cat ) : ?><a href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><?php echo esc_html( $tawhed_cat->name ); ?></a><i class="ti ti-chevron-left"></i><?php endif; ?>
    <span class="cur"><?php echo esc_html( $tawhed_title ); ?></span>
  </div>

  <style>
  .bk-prev{display:flex;gap:10px;align-items:center;margin:0 0 14px;padding:12px 14px;border-radius:14px;background:#FFF6E5;border:1px solid #E8C27A;color:#5C3A00;font-size:13.5px;line-height:1.8}
  .bk-prev > i{font-size:20px;color:#9A5B00;flex:none}
  .bk-prev b{display:block;font-size:14px}
  .bk-prev span{display:block}
  @media (prefers-color-scheme: dark){.bk-prev{background:#2A2112;border-color:#6B4E16;color:#EDE6DA}.bk-prev > i{color:#E9C96A}}
  </style>
  <?php if ( $tawhed_prev ) : ?>
  <div class="bk-prev" role="note">
    <i class="ti ti-loader-2" aria-hidden="true"></i>
    <div><b>نسخة غير كاملة</b></div>
  </div>
  <?php endif; ?>
  <div class="layout">
    <aside class="card side">
      <!-- The item's own designed image; the decorated cover is only for items without one. -->
      <div class="cover gen<?php echo $tawhed_img ? ' img' : ''; ?>"<?php echo $tawhed_img ? ' style="background:url(\'' . esc_url( $tawhed_img ) . '\') center/cover #F1ECDF"' : ''; ?> aria-label="<?php echo esc_attr( 'غلاف ' . $tawhed_title ); ?>">
        <div class="orn">✦ ✦ ✦</div>
        <div class="ct"><?php echo esc_html( $tawhed_short ); ?></div>
        <?php if ( $tawhed_full || $tawhed_auth ) : ?><div class="ca"><?php echo $tawhed_author_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></div><?php endif; ?>
        <div class="cb"><?php echo esc_html( '' !== tawhed_brand()['sub'] ? tawhed_brand()['name'] . ' · ' . tawhed_brand()['sub'] : tawhed_brand()['name'] ); ?></div>
      </div>
      <div>
        <div class="bhead">
        <?php if ( $tawhed_cat ) : ?><a class="chip" href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><i class="ti ti-books"></i><?php echo esc_html( $tawhed_cat->name ); ?></a><?php endif; ?>
        <h1 class="btitle"><?php echo esc_html( $tawhed_title ); ?></h1>
        <?php if ( $tawhed_sk ) : ?>
        <a class="author" href="<?php echo esc_url( get_term_link( $tawhed_sk ) ); ?>">
          <span class="av" data-sheikh="<?php echo esc_attr( $tawhed_full ); ?>"></span>
          <span><small>المؤلف</small><b><?php echo $tawhed_author_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></b></span>
        </a>
        <?php elseif ( $tawhed_auth ) : ?>
        <span class="author"><span><small>المؤلف</small><b><?php echo esc_html( $tawhed_auth ); ?></b></span></span>
        <?php endif; ?>
        </div>
        <div class="acts">
          <?php if ( $tawhed_pdf ) : ?>
          <button class="btn btn-line" data-read title="قراءة" aria-label="قراءة"><i class="ti ti-book-2"></i><span class="lb">قراءة</span></button>
          <?php if ( $tawhed_dl ) : ?>
          <a class="btn btn-gold" href="<?php echo esc_url( tawhed_download_url( $tawhed_pdf ) ); ?>" download title="تحميل" aria-label="تحميل"><i class="ti ti-download"></i><span class="lb">تحميل</span></a>
          <?php endif; ?>
          <?php endif; ?>
          <button class="btn btn-share" data-share title="مشاركة" aria-label="مشاركة"><i class="ti ti-share"></i><span class="lb">مشاركة</span></button>
        </div>
      </div>
    </aside>

    <div class="col">
      <section class="card">
        <div class="card-h"><i class="ti ti-info-circle"></i><?php echo $tawhed_mag ? 'تفاصيل العدد' : 'تفاصيل الكتاب'; ?></div>
        <div class="card-b details">
          <?php foreach ( $tawhed_rows as list( $icon, $label, $value ) ) : ?>
          <div class="dr"><i class="ti <?php echo esc_attr( $icon ); ?>"></i><span><?php echo esc_html( $label ); ?></span><b><?php echo $value; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></b></div>
          <?php endforeach; ?>
        </div>
      </section>

      <?php if ( $tawhed_about ) : ?>
      <section class="card">
        <div class="card-h"><i class="ti ti-align-right"></i><?php echo $tawhed_mag ? 'محتويات العدد' : 'نبذة عن الكتاب'; ?></div>
        <div class="card-b"><div class="about"><?php echo wp_kses_post( wpautop( $tawhed_about ) ); ?></div></div>
      </section>
      <?php endif; ?>

      <?php if ( $tawhed_pdf ) : ?>
      <section class="card">
        <div class="card-h"><i class="ti ti-file-download"></i><?php echo $tawhed_mag ? 'ملف العدد' : 'ملفات الكتاب'; ?></div>
        <div class="card-b">
          <div class="file">
            <span class="n">1</span>
            <div class="fi"><b><?php echo esc_html( $tawhed_title ); ?></b><?php if ( $tawhed_meta_line ) : ?><small><?php echo esc_html( $tawhed_meta_line ); ?></small><?php endif; ?></div>
            <div class="fbtns"><?php /* not «fa»: Font Awesome (loaded by a plugin) owns that class and gave these buttons its icon font */ ?>
              <button class="sbtn r" data-read><i class="ti ti-book-2"></i>قراءة</button>
              <?php if ( $tawhed_dl ) : ?>
              <a class="sbtn d" href="<?php echo esc_url( tawhed_download_url( $tawhed_pdf ) ); ?>" download><i class="ti ti-download"></i>تحميل</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
      <?php endif; ?>

      <?php /* Suggestions: same author, same topic (for the magazine, the same year), and general (assets/site/suggest.js). */ ?>
      <section class="sugg" data-suggest="<?php echo $tawhed_mag ? 'magazine' : 'book'; ?>" data-current="<?php echo esc_attr( $tawhed_id ); ?>"></section>
    </div>
  </div>
</div>

<?php if ( $tawhed_pdf ) : ?>
<div class="mbar">
  <button class="btn btn-line" data-read><i class="ti ti-book-2"></i>قراءة</button>
  <?php if ( $tawhed_dl ) : ?>
  <a class="btn btn-gold" href="<?php echo esc_url( tawhed_download_url( $tawhed_pdf ) ); ?>" download><i class="ti ti-download"></i>تحميل</a>
  <?php endif; ?>
</div>

<div class="reader" id="reader" role="dialog" aria-label="قارئ الكتاب">
  <div class="rbar">
    <span class="rt"><?php echo esc_html( $tawhed_title ); ?></span>
    <div class="rgrp">
      <button class="rbtn" id="rPrev" aria-label="الصفحة السابقة"><i class="ti ti-chevron-right"></i></button>
      <span class="pg"><input id="rPage" inputmode="numeric" aria-label="رقم الصفحة" value="1"> / <span id="rTotal">–</span></span>
      <button class="rbtn" id="rNext" aria-label="الصفحة التالية"><i class="ti ti-chevron-left"></i></button>
    </div>
    <div class="rgrp">
      <button class="rbtn" id="rZoomOut" aria-label="تصغير"><i class="ti ti-zoom-out"></i></button>
      <span class="zoomv" id="rZoom">100%</span>
      <button class="rbtn" id="rZoomIn" aria-label="تكبير"><i class="ti ti-zoom-in"></i></button>
      <button class="rbtn hide-sm" id="rFit" aria-label="ملاءمة العرض"><i class="ti ti-arrows-horizontal"></i></button>
    </div>
    <div class="rgrp">
      <button class="rbtn" id="rSearchBtn" aria-label="بحث في الكتاب"><i class="ti ti-search"></i></button>
      <button class="rbtn hide-sm" id="rFull" aria-label="ملء الشاشة"><i class="ti ti-maximize"></i></button>
      <?php if ( $tawhed_dl ) : ?>
      <a class="rbtn" id="rDownload" href="<?php echo esc_url( tawhed_download_url( $tawhed_pdf ) ); ?>" download aria-label="تحميل"><i class="ti ti-download"></i></a>
      <?php endif; ?>
    </div>
    <button class="rbtn close" id="closeReader" aria-label="إغلاق"><i class="ti ti-x"></i></button>
  </div>
  <div class="sbox" id="rSearch">
    <input id="rQuery" placeholder="ابحث عن كلمة داخل الكتاب">
    <button class="rbtn" id="rFindPrev" aria-label="النتيجة السابقة"><i class="ti ti-chevron-right"></i></button>
    <button class="rbtn" id="rFindNext" aria-label="النتيجة التالية"><i class="ti ti-chevron-left"></i></button>
    <span id="rFound"></span>
  </div>
  <div class="reader-body">
    <div id="rNote"></div>
    <div class="pages" id="rPages"></div>
    <button class="resume-pill" id="rResume"></button>
  </div>
</div>
<?php endif; ?>
<script>
/* Reads and downloads are counted once a day per device (inc/front/counts.php), known only by a random number (views.js). */
(function () {
  window.TAWHED_COUNT_ID = <?php echo (int) $tawhed_id; ?>;
  if (window.TAWHED_COUNT_ON) return; window.TAWHED_COUNT_ON = true;
  var url = <?php echo wp_json_encode( rest_url( 'tawhed/v1/count' ), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); ?>;
  function hit(kind) {
    var id = window.TAWHED_COUNT_ID, k = 'tawhed-c-' + kind + '-' + id, day = new Date().toISOString().slice(0, 10);
    if (!id) return;
    try { if (localStorage.getItem(k) === day) return; localStorage.setItem(k, day); } catch (e) {}
    var body = JSON.stringify({ id: id, kind: kind, v: window.TawhedViews ? TawhedViews.dev() : '' });
    if (!(navigator.sendBeacon && navigator.sendBeacon(url, new Blob([body], { type: 'application/json' })))) fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true });
  }
  document.addEventListener('click', function (e) {
    if (!document.querySelector('.bk-page, [data-read]')) return;
    if (e.target.closest('[data-read]')) hit('read');
    else if (e.target.closest('a[download]')) hit('download');
  });
  addEventListener('tawhed:leave', function () { window.TAWHED_COUNT_ID = 0; });
})();
</script>
