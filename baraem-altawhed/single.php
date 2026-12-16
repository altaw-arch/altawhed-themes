<?php
/**
 * An episode, an audio item or a recitation — kept simple for children:
 * back button, title, player, previous/next, more to watch.
 * (An old post not moved yet keeps its own text: its embedded player.)
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

get_header();

while ( have_posts() ) :
	the_post();
	$baraem_id      = get_the_ID();
	$baraem_type    = get_post_type();
	$baraem_ours    = in_array( $baraem_type, baraem_types(), true );
	$baraem_series  = $baraem_ours ? baraem_post_series( $baraem_id ) : null;
	$baraem_section = $baraem_ours ? baraem_post_section( $baraem_id ) : null;
	$baraem_color   = $baraem_series ? baraem_term_color( $baraem_series ) : ( $baraem_section ? baraem_term_color( $baraem_section ) : '#169FD9' );
	$baraem_num     = $baraem_series ? baraem_episode_number( $baraem_id, $baraem_series->term_id ) : 0;
	$baraem_prev    = null;
	$baraem_next    = null;
	if ( $baraem_series ) {
		// Previous and next in the series' own order.
		$baraem_list = baraem_series_ids( $baraem_series->term_id );
		$baraem_at   = array_search( $baraem_id, $baraem_list, true );
		if ( false !== $baraem_at ) {
			$baraem_prev = $baraem_list[ $baraem_at - 1 ] ?? null;
			$baraem_next = $baraem_list[ $baraem_at + 1 ] ?? null;
		}
	} elseif ( $baraem_ours ) {
		list( , $baraem_sdef ) = baraem_section_by_type( $baraem_type );
		$baraem_tax  = $baraem_section && $baraem_sdef['cat'] ? $baraem_sdef['cat'][0] : '';
		$baraem_p    = get_adjacent_post( (bool) $baraem_tax, '', true, $baraem_tax ? $baraem_tax : 'category' );
		$baraem_n    = get_adjacent_post( (bool) $baraem_tax, '', false, $baraem_tax ? $baraem_tax : 'category' );
		$baraem_prev = $baraem_p ? $baraem_p->ID : null;
		$baraem_next = $baraem_n ? $baraem_n->ID : null;
	}
	if ( $baraem_series ) {
		$baraem_back = array( $baraem_series->name, get_term_link( $baraem_series ) );
	} elseif ( $baraem_section ) {
		$baraem_back = array( $baraem_section->name, get_term_link( $baraem_section ) );
	} elseif ( $baraem_ours && 'baraem_video' !== $baraem_type ) {
		$baraem_back = array( baraem_text( 'baraem_audio' === $baraem_type ? 'baraem_title_audio' : 'baraem_title_recitation' ), get_post_type_archive_link( $baraem_type ) );
	} else {
		$baraem_back = null;
	}
	$baraem_word = 'baraem_video' === $baraem_type ? 'الحلقة' : 'المادة';
	?>
	<div class="wrap single-layout" style="--c: <?php echo esc_attr( $baraem_color ); ?>">
		<article <?php post_class( 'single-main' ); ?>>
			<header class="single-head">
				<?php if ( $baraem_back ) : ?>
					<a class="back" href="<?php echo esc_url( $baraem_back[1] ); ?>">
						<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<?php echo esc_html( $baraem_back[0] ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $baraem_num ) : ?>
					<span class="ep-badge"><?php echo esc_html( number_format_i18n( $baraem_num ) ); ?></span>
				<?php endif; ?>
				<h1 class="single-title"><?php the_title(); ?></h1>
				<?php $baraem_dur = $baraem_ours ? baraem_duration_label( $baraem_id ) : ''; ?>
				<?php if ( $baraem_dur ) : ?>
					<span class="single-dur"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg><span class="screen-reader-text">المدة </span><span dir="ltr"><?php echo esc_html( $baraem_dur ); ?></span></span>
				<?php endif; ?>
			</header>

			<div class="video-box entry-content">
				<?php
				if ( $baraem_ours ) {
					baraem_player( $baraem_id );
				} else {
					the_content();
				}
				?>
			</div>
			<?php if ( $baraem_ours && '' !== trim( get_the_content() ) ) : ?>
				<div class="entry-content single-desc"><?php the_content(); ?></div>
			<?php endif; ?>

			<div class="ep-bar">
				<?php if ( $baraem_prev ) : ?>
					<a class="ep-arrow" href="<?php echo esc_url( get_permalink( $baraem_prev ) ); ?>" rel="prev" aria-label="<?php echo esc_attr( $baraem_word . ' السابقة: ' . get_the_title( $baraem_prev ) ); ?>">
						<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				<?php else : ?>
					<span class="ep-arrow is-off" aria-hidden="true"></span>
				<?php endif; ?>

				<?php if ( $baraem_next ) : ?>
					<a class="ep-arrow ep-arrow-next" href="<?php echo esc_url( get_permalink( $baraem_next ) ); ?>" rel="next" aria-label="<?php echo esc_attr( $baraem_word . ' التالية: ' . get_the_title( $baraem_next ) ); ?>">
						<span>التالية</span>
						<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</a>
				<?php else : ?>
					<span class="ep-arrow is-off" aria-hidden="true"></span>
				<?php endif; ?>
			</div>

			<span id="baraem-episode" hidden
				data-id="<?php echo esc_attr( $baraem_id ); ?>"
				data-title="<?php echo esc_attr( get_the_title() ); ?>"
				data-series="<?php echo esc_attr( $baraem_series ? $baraem_series->name : '' ); ?>"
				data-url="<?php echo esc_url( get_permalink() ); ?>"
				data-thumb="<?php echo esc_url( baraem_post_thumb( $baraem_id, 'thumbnail' ) ); ?>"
				data-color="<?php echo esc_attr( $baraem_color ); ?>"></span>
		</article>

		<?php
		// More to watch: the next episodes of this series, else the newest of the same part of the site.
		$baraem_more = array();
		if ( $baraem_series && isset( $baraem_list, $baraem_at ) && false !== $baraem_at ) {
			$baraem_more = array_slice( $baraem_list, $baraem_at + 1, 4 );
		}
		if ( count( $baraem_more ) < 4 ) {
			$baraem_more = array_merge(
				$baraem_more,
				get_posts(
					array(
						'post_type'      => $baraem_ours ? $baraem_type : baraem_types(),
						'posts_per_page' => 4 - count( $baraem_more ),
						'post__not_in'   => array_merge( array( $baraem_id ), $baraem_more ),
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				)
			);
		}
		baraem_prime( $baraem_more );
		if ( $baraem_more ) :
			?>
		<section class="more-row" aria-labelledby="more-title">
			<h2 id="more-title" class="h2"><?php echo 'baraem_video' === $baraem_type ? 'شاهد أيضًا' : 'استمع أيضًا'; ?></h2>
			<div class="grid cards">
				<?php
				foreach ( $baraem_more as $baraem_pid ) {
					baraem_card( $baraem_pid, false );
				}
				?>
			</div>
		</section>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
