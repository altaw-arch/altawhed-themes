<?php
/** نموذج البحث مع تصفية بالقسم (the original's markup). */

defined( 'ABSPATH' ) || exit;
$gm_uid = wp_unique_id( 'q-' );
$gm_now = is_search() ? gm_search_key( wp_unslash( $_GET['post_type'] ?? '' ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- cleaned inside
$gm_all = array( 'article', 'audio', 'video', 'book', 'consult' );
foreach ( array( 'recitation', 'msh' ) as $gm_k ) { // the sections the original did not have, once they hold something
	if ( isset( tawhed_sections()[ $gm_k ] ) && gm_count( $gm_k ) > 0 ) {
		$gm_all[] = $gm_k;
	}
}
?>
<form role="search" method="get" class="gm-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $gm_uid ); ?>">ابحث في الموقع</label>
	<input type="search" id="<?php echo esc_attr( $gm_uid ); ?>" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="ابحث عن درس، استشارة، مقال…" autocomplete="off" required>
	<label class="screen-reader-text" for="<?php echo esc_attr( $gm_uid ); ?>-t">القسم</label>
	<select id="<?php echo esc_attr( $gm_uid ); ?>-t" name="post_type">
		<option value="">كل الأقسام</option>
		<?php foreach ( $gm_all as $gm_k ) : ?>
			<option value="<?php echo esc_attr( tawhed_sections()[ $gm_k ]['type'] ); ?>" <?php selected( $gm_now, $gm_k ); ?>><?php echo esc_html( gm_plural( $gm_k ) ); ?></option>
		<?php endforeach; ?>
	</select>
	<button type="submit">بحث</button>
</form>
