<?php
/**
 * A section (مرح، مغامرات… or a section of the audio), a series (its episodes), or a reciter (his recitations).
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

$baraem_term = get_queried_object();

if ( ! $baraem_term instanceof WP_Term ) {
	get_template_part( 'index' );
	return;
}

get_header();

$baraem_color = baraem_term_color( $baraem_term );
$baraem_paged = max( 1, (int) get_query_var( 'paged' ) );

if ( 'baraem_series' === $baraem_term->taxonomy ) :
	/* ---------- SERIES: its episodes in their order ---------- */
	$baraem_all   = baraem_series_ids( $baraem_term->term_id );
	$baraem_per   = baraem_num( 'baraem_series_per' );
	$baraem_pages = (int) ceil( count( $baraem_all ) / $baraem_per );
	$baraem_eps   = array_slice( $baraem_all, ( $baraem_paged - 1 ) * $baraem_per, $baraem_per );
	?>
	<section class="series-hero" style="--c: <?php echo esc_attr( $baraem_color ); ?>">
		<?php baraem_doodles(); ?>
		<div class="wrap series-hero-inner">
			<div class="series-hero-text">
				<h1 class="term-title"><?php echo esc_html( $baraem_term->name ); ?></h1>
				<div class="hero-actions">
					<?php if ( $baraem_all ) : ?>
						<a class="btn btn-sun" href="<?php echo esc_url( get_permalink( $baraem_all[0] ) ); ?>">
							<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M8 5 L19 12 L8 19Z"/></svg>
							ابدأ من الحلقة الأولى
						</a>
					<?php endif; ?>
					<a class="btn btn-ghost" href="<?php echo esc_url( baraem_random_url( $baraem_term ) ); ?>" rel="nofollow">حلقة عشوائية</a>
				</div>
			</div>
		</div>
	</section>

	<div class="wrap stack">
		<section aria-labelledby="eps-title">
			<div class="section-head">
				<h2 id="eps-title" class="h2">الحلقات</h2>
			</div>
			<?php if ( $baraem_eps ) : ?>
				<?php baraem_prime( $baraem_eps ); ?>
				<ol class="grid episodes episodes-thumbs" style="--c: <?php echo esc_attr( $baraem_color ); ?>">
					<?php foreach ( $baraem_eps as $baraem_i => $baraem_pid ) : ?>
						<?php
						$baraem_num = (int) get_post_meta( $baraem_pid, 'baraem_series_order', true );
						$baraem_num = $baraem_num ? $baraem_num : ( $baraem_paged - 1 ) * $baraem_per + $baraem_i + 1;
						?>
						<li>
							<a class="episode" href="<?php echo esc_url( get_permalink( $baraem_pid ) ); ?>" data-episode="<?php echo esc_attr( $baraem_pid ); ?>">
								<?php $baraem_thumb = baraem_post_thumb( $baraem_pid ); ?>
								<span class="episode-thumb">
									<?php if ( $baraem_thumb ) : ?>
										<img src="<?php echo esc_url( $baraem_thumb ); ?>" alt="" loading="<?php echo $baraem_i < 4 ? 'eager' : 'lazy'; ?>" decoding="async">
									<?php endif; ?>
									<span class="play-dot" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5 L19 12 L8 19Z"/></svg></span>
									<span class="episode-num"><?php echo esc_html( number_format_i18n( $baraem_num ) ); ?></span>
									<?php baraem_duration_badge( $baraem_pid ); ?>
								</span>
								<span class="episode-text">
									<span class="episode-title"><?php echo esc_html( get_the_title( $baraem_pid ) ); ?></span>
									<span class="episode-state" data-watched="شاهدتها">لم تشاهدها بعد</span>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php baraem_pagination( $baraem_pages ); ?>
			<?php else : ?>
				<p class="empty">لا توجد حلقات بعد. عُد قريبًا!</p>
			<?php endif; ?>
		</section>
	</div>
	<?php

else :
	/* ---------- SECTION (or a reciter): its series, then its episodes without a series ---------- */
	$baraem_is_sec = baraem_is_section( $baraem_term );
	$baraem_series = $baraem_is_sec ? baraem_section_series( $baraem_term ) : array();
	?>
	<section class="term-hero" style="--c: <?php echo esc_attr( $baraem_color ); ?>">
		<?php baraem_doodles(); ?>
		<div class="wrap term-hero-inner">
			<div>
				<h1 class="term-title"><?php echo esc_html( $baraem_term->name ); ?></h1>
			</div>
		</div>
	</section>

	<div class="wrap stack">
		<?php if ( $baraem_series && 1 === $baraem_paged ) : ?>
		<section aria-label="المسلسلات">
			<ul class="grid series-grid">
				<?php
				foreach ( $baraem_series as $baraem_i => $baraem_s ) {
					baraem_series_card( $baraem_s, $baraem_i );
				}
				?>
			</ul>
		</section>
		<?php endif; ?>

		<?php
		// The section's episodes that belong to no series (films, single stories), newest first.
		$baraem_args = array(
			'post_type'           => baraem_types(),
			'posts_per_page'      => 24,
			'paged'               => $baraem_paged,
			'ignore_sticky_posts' => true,
			'tax_query'           => array( array( 'taxonomy' => $baraem_term->taxonomy, 'terms' => $baraem_term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);
		if ( $baraem_is_sec ) {
			$baraem_args['tax_query'][] = array( 'taxonomy' => 'baraem_series', 'operator' => 'NOT EXISTS' );
		}
		$baraem_films = new WP_Query( $baraem_args );
		if ( $baraem_films->have_posts() ) :
			?>
		<section aria-labelledby="films-title">
			<h2 id="films-title" class="h2"><?php echo $baraem_series ? 'أفلام وحكايات' : 'شاهد'; ?></h2>
			<div class="grid cards">
				<?php
				while ( $baraem_films->have_posts() ) :
					$baraem_films->the_post();
					baraem_card( get_the_ID(), false );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php baraem_pagination( (int) $baraem_films->max_num_pages ); ?>
		</section>
		<?php elseif ( ! $baraem_series ) : ?>
			<p class="empty">لا توجد حلقات بعد. عُد قريبًا!</p>
		<?php endif; ?>
	</div>
	<?php
endif;

get_footer();
