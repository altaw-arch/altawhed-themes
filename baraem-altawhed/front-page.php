<?php
/**
 * Front page.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

get_header();
// The big episode in the header: a random one with a picture, a different one on each visit (owner, 12 Dec 2026; it was
// always the newest).
$baraem_feat   = get_posts(
	array(
		'post_type'      => 'baraem_video',
		'posts_per_page' => 1,
		'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'orderby'        => 'rand',
		'no_found_rows'  => true,
	)
);
$baraem_feat   = $baraem_feat ? $baraem_feat[0] : null;
?>

<section class="hero">
	<?php baraem_doodles(); ?>
	<div class="wrap hero-inner">
		<div class="hero-text">
			<h1><?php echo baraem_highlight_last( baraem_opt( 'baraem_hero_title' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			<?php if ( '' !== baraem_owner_text( 'baraem_hero_text' ) ) : ?><p><?php echo esc_html( baraem_owner_text( 'baraem_hero_text' ) ); ?></p><?php endif; ?>
			<div class="hero-actions">
				<?php if ( $baraem_feat ) : ?>
					<a class="btn btn-ink" href="<?php echo esc_url( get_permalink( $baraem_feat ) ); ?>">
						<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M8 5 L19 12 L8 19Z"/></svg>
						شاهد الآن
					</a>
				<?php endif; ?>
				<a class="btn btn-sun" href="<?php echo esc_url( baraem_random_url() ); ?>" rel="nofollow">
					<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4" fill="none" stroke="currentColor" stroke-width="2.2"/><circle cx="8" cy="8" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="16" cy="16" r="1.5"/></svg>
					فاجئني بحلقة
				</a>
			</div>
		</div>
		<?php if ( $baraem_feat ) : ?>
			<a class="feat" href="<?php echo esc_url( get_permalink( $baraem_feat ) ); ?>">
				<span class="feat-img">
					<img src="<?php echo esc_url( baraem_post_thumb( $baraem_feat->ID, 'large' ) ); ?>" alt="" fetchpriority="high" decoding="async">
					<span class="play-dot" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5 L19 12 L8 19Z"/></svg></span>
					<?php if ( strtotime( $baraem_feat->post_date_gmt . ' UTC' ) > time() - baraem_num( 'baraem_feat_new_days' ) * DAY_IN_SECONDS ) : // «جديد!» only on a new one, now that it is chosen at random ?>
						<span class="feat-new">جديد!</span>
					<?php endif; ?>
					<?php baraem_duration_badge( $baraem_feat->ID ); ?>
				</span>
				<span class="feat-cap">
					<b><?php echo esc_html( get_the_title( $baraem_feat ) ); ?></b>
				</span>
			</a>
		<?php else : ?>
			<div class="hero-logo"><img src="<?php echo esc_url( baraem_logo_url() ); ?>" alt="" width="320" height="320"></div>
		<?php endif; ?>
	</div>
</section>

<div class="wrap stack">

	<section id="continue" class="panel panel-sun" aria-labelledby="continue-title" hidden>
		<h2 id="continue-title" class="h3">أكمل المشاهدة</h2>
		<ul class="continue-list" data-continue-list></ul>
	</section>

	<?php
	// Episodes in a random order, different on each visit (owner, 12 Dec 2026; they were the newest), at most two of one
	// series so the page is varied; all of them on «الحلقات» (/vid/).
	$baraem_pool   = get_posts(
		array(
			'post_type'      => 'baraem_video',
			'posts_per_page' => max( 120, 5 * baraem_num( 'baraem_home_count' ) ),
			'orderby'        => 'rand',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	baraem_prime( $baraem_pool );
	$baraem_latest = array();
	$baraem_seen   = array();
	foreach ( $baraem_pool as $baraem_pid ) {
		$baraem_ps  = baraem_post_series( $baraem_pid );
		$baraem_key = $baraem_ps ? $baraem_ps->term_id : 'p' . $baraem_pid;
		if ( ( $baraem_seen[ $baraem_key ] ?? 0 ) >= 2 || ( $baraem_feat && $baraem_feat->ID === $baraem_pid ) ) {
			continue;
		}
		$baraem_seen[ $baraem_key ] = ( $baraem_seen[ $baraem_key ] ?? 0 ) + 1;
		$baraem_latest[]            = $baraem_pid;
		if ( count( $baraem_latest ) >= baraem_num( 'baraem_home_count' ) ) {
			break;
		}
	}
	if ( $baraem_latest ) :
		?>
	<section aria-labelledby="latest-title">
		<h2 id="latest-title" class="h2"><?php echo esc_html( baraem_text( 'baraem_home_heading' ) ); ?></h2>
		<div class="grid cards">
			<?php
			foreach ( $baraem_latest as $baraem_pid ) {
				baraem_card( $baraem_pid, false );
			}
			?>
		</div>
	</section>
	<?php endif; ?>


</div>

<?php
get_footer();
