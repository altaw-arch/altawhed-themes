<?php
/**
 * The list of one part of the site: الحلقات (/vid/), الصوتيات (/aud/), التلاوات (/qur/).
 * Any other archive (an old category not moved, a date, a tag) uses index.php.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

$baraem_type = get_query_var( 'post_type' );
$baraem_type = is_array( $baraem_type ) ? reset( $baraem_type ) : $baraem_type;
list( $baraem_key, $baraem_s ) = baraem_section_by_type( (string) $baraem_type );

if ( ! $baraem_key || ! is_post_type_archive() ) {
	get_template_part( 'index' );
	return;
}

get_header();

$baraem_names = array(
	'video'      => array( baraem_text( 'baraem_title_video' ), '#169FD9' ),
	'audio'      => array( baraem_text( 'baraem_title_audio' ), '#E05A9F' ),
	'recitation' => array( baraem_text( 'baraem_title_recitation' ), '#13A3A3' ),
);
list( $baraem_title, $baraem_color ) = $baraem_names[ $baraem_key ];
$baraem_paged    = max( 1, (int) get_query_var( 'paged' ) );
$baraem_sections = array(); // the site shows no sections
?>
<section class="term-hero" style="--c: <?php echo esc_attr( $baraem_color ); ?>">
	<?php baraem_doodles(); ?>
	<div class="wrap term-hero-inner">
		<div>
			<h1 class="term-title"><?php echo esc_html( $baraem_title ); ?></h1>
		</div>
	</div>
</section>

<div class="wrap stack">
	<?php if ( $baraem_sections && 1 === $baraem_paged ) : ?>
	<section aria-labelledby="sections-title">
		<h2 id="sections-title" class="h2">اختر</h2>
		<ul class="bubbles">
			<?php foreach ( $baraem_sections as $baraem_sec ) : ?>
				<?php $baraem_img = baraem_term_cover( $baraem_sec, 'medium' ); ?>
				<li>
					<a class="bubble" href="<?php echo esc_url( get_term_link( $baraem_sec ) ); ?>" style="--c: <?php echo esc_attr( baraem_term_color( $baraem_sec ) ); ?>">
						<span class="bubble-circle">
							<?php if ( $baraem_img ) : ?>
								<img src="<?php echo esc_url( $baraem_img ); ?>" alt="" loading="lazy">
							<?php else : ?>
								<span class="bubble-letter" aria-hidden="true"><?php echo esc_html( mb_substr( $baraem_sec->name, 0, 1 ) ); ?></span>
							<?php endif; ?>
						</span>
						<span class="bubble-label"><?php echo esc_html( $baraem_sec->name ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php endif; ?>

	<section aria-labelledby="list-title">
		<h2 id="list-title" class="h2"><?php echo 1 === $baraem_paged ? 'الجديد' : esc_html( $baraem_title ); ?></h2>
		<?php if ( have_posts() ) : ?>
			<div class="grid cards">
				<?php
				while ( have_posts() ) :
					the_post();
					baraem_card( get_the_ID(), 'recitation' !== $baraem_key );
				endwhile;
				?>
			</div>
			<?php baraem_pagination(); ?>
		<?php else : ?>
			<p class="empty">لا يوجد شيء هنا بعد. عُد قريبًا!</p>
		<?php endif; ?>
	</section>
</div>
<?php
get_footer();
