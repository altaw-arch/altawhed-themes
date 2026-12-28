<?php
/**
 * Consultation page body (markup from the approved prototype consultation.html), filled from the database.
 * Also used for an article (no question box; «الكاتب» instead of «أجاب عنها»).
 */
defined( 'ABSPATH' ) || exit;

$tawhed_id      = get_queried_object_id();
$tawhed_type    = get_post_type( $tawhed_id );
$tawhed_article = 'tawhed_article' === $tawhed_type;
$tawhed_tax     = $tawhed_article ? 'tawhed_article_cat' : 'tawhed_consult_cat';
$tawhed_list    = $tawhed_article ? tawhed_url( 'articles' ) : tawhed_url( 'consultations' );
$tawhed_listn   = $tawhed_article ? 'المقالات' : 'استشارات';
$tawhed_title   = get_the_title( $tawhed_id );
$tawhed_q       = (string) get_post_meta( $tawhed_id, 'tawhed_question', true );
$tawhed_cats    = get_the_terms( $tawhed_id, $tawhed_tax );
$tawhed_cat     = ( $tawhed_cats && ! is_wp_error( $tawhed_cats ) ) ? $tawhed_cats[0] : null;
$tawhed_sks     = get_the_terms( $tawhed_id, 'tawhed_sheikh' );
$tawhed_sk      = ( $tawhed_sks && ! is_wp_error( $tawhed_sks ) ) ? $tawhed_sks[0] : null;
$tawhed_full    = $tawhed_sk ? tawhed_sheikh_fullname( $tawhed_sk ) : '';
$tawhed_body    = apply_filters( 'the_content', get_post_field( 'post_content', $tawhed_id ) );
$tawhed_attach  = (array) ( get_post_meta( $tawhed_id, 'tawhed_attachments', true ) ?: array() );
$tawhed_site    = get_option( 'tawhed_site' );
$tawhed_ask     = tawhed_ask_href(); // the settings' link, else this site's own form
// Previous / next in the same category (or the whole section without a category).
$tawhed_adj = function ( $prev ) use ( $tawhed_cat, $tawhed_tax ) {
	return get_adjacent_post( (bool) $tawhed_cat, '', $prev, $tawhed_cat ? $tawhed_tax : 'category' );
};
$tawhed_prev = $tawhed_adj( true );
$tawhed_next = $tawhed_adj( false );
// Related: three more from the same category.
$tawhed_rel = $tawhed_cat ? get_posts(
	array(
		'post_type'      => $tawhed_type,
		'posts_per_page' => 3,
		'post__not_in'   => array( $tawhed_id ),
		'no_found_rows'  => true,
		'tax_query'      => array( array( 'taxonomy' => $tawhed_tax, 'terms' => $tawhed_cat->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
	)
) : array();
?>
<div class="wrap">
  <div class="crumbs">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>">الرئيسية</a><i class="ti ti-chevron-left"></i>
    <?php if ( $tawhed_article ) : ?><a href="<?php echo esc_url( tawhed_url( 'library' ) ); ?>">المكتبة</a><i class="ti ti-chevron-left"></i><?php endif; ?>
    <a href="<?php echo esc_url( $tawhed_list ); ?>"><?php echo esc_html( $tawhed_listn ); ?></a><i class="ti ti-chevron-left"></i>
    <?php if ( $tawhed_cat ) : ?><a href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><?php echo esc_html( $tawhed_cat->name ); ?></a><i class="ti ti-chevron-left"></i><?php endif; ?>
    <span class="cur"><?php echo esc_html( $tawhed_title ); ?></span>
  </div>

  <div class="layout">
    <main>
      <article class="card article" id="article">
        <div class="rail" aria-label="أدوات">
          <button data-tip="مشاركة" data-share aria-label="مشاركة"><i class="ti ti-share"></i></button>
          <button data-tip="تكبير الخط" id="fsUp" aria-label="تكبير الخط"><i class="ti ti-text-increase"></i></button>
          <button data-tip="تصغير الخط" id="fsDown" aria-label="تصغير الخط"><i class="ti ti-text-decrease"></i></button>
          <button data-tip="<?php echo $tawhed_article ? 'نسخ المقال' : 'نسخ الاستشارة'; ?>" id="copyBtn" aria-label="<?php echo $tawhed_article ? 'نسخ المقال' : 'نسخ الاستشارة'; ?>"><i class="ti ti-copy"></i></button>
          <button data-tip="حفظ في المفضلة" id="saveBtn" aria-label="حفظ في المفضلة"><i class="ti ti-bookmark"></i></button>
          <button data-tip="طباعة" id="printBtn" aria-label="طباعة"><i class="ti ti-printer"></i></button>
        </div>

        <div>
          <div class="head">
            <?php if ( $tawhed_cat ) : ?><a class="cat" href="<?php echo esc_url( get_term_link( $tawhed_cat ) ); ?>"><i class="ti ti-category"></i><?php echo esc_html( $tawhed_cat->name ); ?></a><?php endif; ?>
            <h1><?php echo esc_html( $tawhed_title ); ?></h1>
            <div class="meta">
              <?php if ( $tawhed_sk ) : ?>
              <span><?php echo $tawhed_article ? 'الكاتب:' : 'أجاب عنها:'; ?> <span class="mini-av" data-sheikh="<?php echo esc_attr( $tawhed_full ); ?>"></span><a href="<?php echo esc_url( tawhed_url( 'about' ) ); ?>" data-sheikh-name="<?php echo esc_attr( $tawhed_full ); ?>"><?php echo tawhed_sheikh_display_html( $tawhed_full ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a></span>
              <?php endif; ?>
              <span><i class="ti ti-calendar"></i><?php echo esc_html( get_the_date( "j/\u{200F}n/\u{200F}Y", $tawhed_id ) ); ?></span>
              <?php echo tawhed_views_tag( $tawhed_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
            </div>
          </div>

          <?php if ( ! $tawhed_article && $tawhed_q ) : ?>
          <section class="box q">
            <h2><i class="ti ti-help-circle"></i>السؤال</h2>
            <p><?php echo nl2br( esc_html( $tawhed_q ) ); ?></p>
            <?php if ( '' !== gm_questioner( $tawhed_id ) ) : ?><p class="by"><i class="ti ti-user"></i> السائل: <?php echo esc_html( gm_questioner( $tawhed_id ) ); ?></p><?php endif; ?>
          </section>
          <?php endif; ?>

          <?php
          // The answer recorded (optional): audio plays in the site's player at the bottom (it goes on while browsing),
          // a video (YouTube or a file) plays here.
          $tawhed_rec  = $tawhed_article ? '' : (string) get_post_meta( $tawhed_id, 'tawhed_media_url', true );
          $tawhed_ryt  = $tawhed_rec ? (string) get_post_meta( $tawhed_id, 'tawhed_youtube_id', true ) : '';
          $tawhed_rvid = $tawhed_rec && ! $tawhed_ryt && preg_match( '#\.(mp4|webm|mov|m3u8)(\?|$)#i', $tawhed_rec );
          $tawhed_rdur = $tawhed_rec ? (int) get_post_meta( $tawhed_id, 'tawhed_duration', true ) : 0;
          if ( $tawhed_rec && ( $tawhed_ryt || preg_match( '#^https?://#i', $tawhed_rec ) ) ) :
          ?>
          <section class="box rec-box">
            <h2><i class="ti <?php echo ( $tawhed_ryt || $tawhed_rvid ) ? 'ti-video' : 'ti-headphones'; ?>"></i>الجواب مسجّلًا</h2>
            <?php if ( $tawhed_ryt ) : ?>
            <div class="rec-video"><iframe src="<?php echo esc_url( 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $tawhed_ryt ) . '?rel=0' ); ?>" title="<?php echo esc_attr( $tawhed_title ); ?>" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
            <?php elseif ( $tawhed_rvid ) : ?>
            <div class="rec-video"><video src="<?php echo esc_url( $tawhed_rec ); ?>" controls preload="metadata" playsinline></video></div>
            <?php else : ?>
            <div class="rec-audio">
              <button type="button" class="rec-play" id="recPlay" data-src="<?php echo esc_url( $tawhed_rec ); ?>" data-id="<?php echo esc_attr( 'c' . $tawhed_id ); ?>" aria-label="استماع إلى الجواب"><i class="ti ti-player-play"></i></button>
              <div class="rec-t"><b>استماع إلى الجواب</b><?php if ( $tawhed_rdur ) : ?><small><i class="ti ti-clock"></i><?php echo esc_html( $tawhed_rdur >= 3600 ? gmdate( 'G:i:s', $tawhed_rdur ) : gmdate( 'i:s', $tawhed_rdur ) ); ?></small><?php endif; ?></div>
              <a class="rec-dl" href="<?php echo esc_url( function_exists( 'tawhed_download_url' ) ? tawhed_download_url( $tawhed_rec ) : $tawhed_rec ); ?>" download aria-label="تحميل"><i class="ti ti-download"></i></a>
            </div>
            <?php
            // The button's script goes with the page's other scripts, after the page area (wp_footer). A script inside the
            // page area does not run when the page is opened from another page of the site (nav.js swaps the area as
            // HTML), and the button then did nothing.
            add_action(
            	'wp_footer',
            	function () use ( $tawhed_title, $tawhed_full ) {
            		?>
            <script data-tp>(() => {
              // The site's player (audio.js) is loaded at the end of the page: on a first visit this waits for it.
              const go = () => {
              const b = document.getElementById('recPlay'), A = window.TawhedAudio; if (!b || !A) return;
              const track = { id: b.dataset.id, src: b.dataset.src, title: <?php echo wp_json_encode( $tawhed_title, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?>, sheikh: <?php echo wp_json_encode( $tawhed_full, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?> };
              const paint = st => { const on = st.track && st.track.id === track.id && st.playing; b.innerHTML = '<i class="ti ti-player-' + (on ? 'pause' : 'play') + '"></i>'; b.setAttribute('aria-label', on ? 'إيقاف' : 'استماع إلى الجواب'); };
              b.addEventListener('click', () => { const st = A.state(); st.track && st.track.id === track.id ? A.toggle() : A.play(track); });
              A.onChange(paint); paint(A.state());
              };
              document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', go, { once: true }) : go();
            })();</script>
            		<?php
            	}
            );
            ?>
            <?php endif; ?>
          </section>
          <?php endif; ?>

          <section class="ans">
            <?php if ( ! $tawhed_article && '' !== trim( wp_strip_all_tags( $tawhed_body ) ) ) : // no answer text, no heading ?><h2>الجواب</h2><?php endif; ?>
            <div class="body" id="answerBody"><?php echo $tawhed_body; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output ?></div>
          </section>

          <?php if ( $tawhed_attach ) : ?>
          <details class="refs" open>
            <summary><i class="ti ti-paperclip" style="color:var(--gold)"></i>المرفقات<i class="ti ti-chevron-down"></i></summary>
            <ol><?php foreach ( $tawhed_attach as $a ) : ?><li><a href="<?php echo esc_url( $a['url'] ?? '' ); ?>" download><?php echo esc_html( ( $a['title'] ?? '' ) ?: basename( (string) ( $a['url'] ?? '' ) ) ); ?></a></li><?php endforeach; ?></ol>
          </details>
          <?php endif; ?>

          <div class="helpful" id="helpful">
            <span><?php echo $tawhed_article ? 'هل أفادك هذا المقال؟' : 'هل أفادتك هذه الاستشارة؟'; ?></span>
            <button data-v="yes"><i class="ti ti-thumb-up"></i>نعم</button>
            <button data-v="no"><i class="ti ti-thumb-down"></i>لا</button>
          </div>
        </div>
      </article>

      <?php if ( $tawhed_prev || $tawhed_next ) : ?>
      <div class="nextprev">
        <?php if ( $tawhed_prev ) : ?><a href="<?php echo esc_url( get_permalink( $tawhed_prev ) ); ?>"><small><?php echo $tawhed_article ? 'المقال السابق' : 'الاستشارة السابقة'; ?></small><?php echo esc_html( get_the_title( $tawhed_prev ) ); ?></a><?php else : ?><span></span><?php endif; ?>
        <?php if ( $tawhed_next ) : ?><a href="<?php echo esc_url( get_permalink( $tawhed_next ) ); ?>"><small><?php echo $tawhed_article ? 'المقال التالي' : 'الاستشارة التالية'; ?></small><?php echo esc_html( get_the_title( $tawhed_next ) ); ?></a><?php endif; ?>
      </div>
      <?php endif; ?>
    </main>

    <aside class="side">
      <?php if ( ! $tawhed_article && $tawhed_ask ) : ?>
      <div class="ask">
        <h3>لديك سؤال؟</h3>
        <p>أرسل استشارتك، ويجيب عنها الشيخ.</p>
        <a href="<?php echo '#ask' === $tawhed_ask ? '#ask' : esc_url( $tawhed_ask ); ?>"<?php echo '#ask' === $tawhed_ask ? ' data-ask' : ''; ?>><i class="ti ti-send"></i>أرسل استشارتك</a>
      </div>
      <?php endif; ?>
      <?php /* Suggestions: same sheikh, same topic, and general (assets/site/suggest.js). */ ?>
      <section class="sugg" data-suggest="<?php echo $tawhed_article ? 'article' : 'consult'; ?>" data-current="<?php echo esc_attr( $tawhed_id ); ?>"></section>
    </aside>
  </div>
</div>
