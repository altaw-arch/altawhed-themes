<?php
/**
 * Side menu listing every series, with its picture (one list: the site shows no sections).
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the side menu (closed until the header button opens it). Cached for 6 hours.
 */
function baraem_series_drawer() {
	$key  = 'baraem_drawer_' . BARAEM_VER . '_' . filemtime( __FILE__ );
	$html = get_transient( $key );
	if ( false === $html ) {
		ob_start();
		baraem_series_drawer_render();
		$html = (string) ob_get_clean();
		set_transient( $key, $html, 6 * HOUR_IN_SECONDS );
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while rendering.
}

/**
 * Forget the cached side menu.
 */
function baraem_flush_drawer() {
	delete_transient( 'baraem_drawer_' . BARAEM_VER . '_' . filemtime( __FILE__ ) );
}
// Any change of a section, a series or an item clears it too (baraem_front_invalidate(), inc/content-model.php).
add_action( 'switch_theme', 'baraem_flush_drawer' );

/**
 * Render the side menu markup.
 */
function baraem_series_drawer_render() {
	$series = baraem_all_series();
	if ( ! $series ) {
		return;
	}
	?>
	<div class="drawer" id="series-drawer" hidden>
		<div class="drawer-backdrop" data-drawer-close></div>
		<aside class="drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
			<div class="drawer-head">
				<h2 id="drawer-title" class="drawer-title">المسلسلات</h2>
				<button type="button" class="drawer-close" data-drawer-close aria-label="إغلاق">
					<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg>
				</button>
			</div>
			<div class="drawer-body">
				<ul class="drawer-grid">
					<?php foreach ( $series as $c ) : ?>
						<?php $img = baraem_term_cover( $c, 'medium' ); ?>
						<li>
							<a class="drawer-item" href="<?php echo esc_url( get_term_link( $c ) ); ?>" style="--c: <?php echo esc_attr( baraem_term_color( $c ) ); ?>">
								<span class="drawer-thumb">
									<?php if ( $img ) : ?>
										<img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy" decoding="async">
									<?php endif; ?>
								</span>
								<span class="drawer-name"><?php echo esc_html( $c->name ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</aside>
	</div>
	<?php
}
