<?php
/**
 * Search form.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

$baraem_sid = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $baraem_sid ); ?>">ابحث</label>
	<input type="search" id="<?php echo esc_attr( $baraem_sid ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="ابحث عن مسلسل أو حلقة">
	<button type="submit" aria-label="بحث">
		<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
	</button>
</form>
