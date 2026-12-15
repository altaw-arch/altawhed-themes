<?php
/**
 * Section fields: colour, image, order, hide from home. On the sections of the new parts of the site (baraem_video_cat,
 * baraem_audio_cat) and, while they exist, on the old categories.
 *
 * @package Baraem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fields on the "Add category" screen.
 */
function baraem_cat_add_fields() {
	wp_nonce_field( 'baraem_term_meta', 'baraem_term_nonce' );
	?>
	<div class="form-field">
		<label for="baraem_color">لون القسم</label>
		<input type="color" name="baraem_color" id="baraem_color" value="#169FD9">
		<p>يظهر في الدائرة والقائمة وبطاقات الحلقات. المسلسلات ترث لون قسمها إن تُركت بلا لون.</p>
	</div>
	<div class="form-field">
		<label>صورة القسم أو المسلسل</label>
		<?php baraem_image_picker( 0 ); ?>
	</div>
	<div class="form-field">
		<label for="baraem_order">الترتيب في الصفحة الرئيسية</label>
		<input type="number" name="baraem_order" id="baraem_order" value="0" min="0" step="1">
	</div>
	<?php
}
foreach ( array( 'category', 'baraem_video_cat', 'baraem_audio_cat' ) as $baraem_tax ) {
	add_action( "{$baraem_tax}_add_form_fields", 'baraem_cat_add_fields' );
	add_action( "{$baraem_tax}_edit_form_fields", 'baraem_cat_edit_fields' );
	add_action( "created_{$baraem_tax}", 'baraem_save_cat_fields' );
	add_action( "edited_{$baraem_tax}", 'baraem_save_cat_fields' );
}

/**
 * Fields on the "Edit category" screen.
 *
 * @param WP_Term $term Term.
 */
function baraem_cat_edit_fields( $term ) {
	$color = sanitize_hex_color( get_term_meta( $term->term_id, 'baraem_color', true ) );
	$image = (int) get_term_meta( $term->term_id, 'baraem_image', true );
	$order = (int) get_term_meta( $term->term_id, 'baraem_order', true );
	$hide  = '1' === get_term_meta( $term->term_id, 'baraem_hide', true );
	wp_nonce_field( 'baraem_term_meta', 'baraem_term_nonce' );
	?>
	<tr class="form-field">
		<th scope="row"><label for="baraem_color">لون القسم</label></th>
		<td>
			<input type="color" name="baraem_color" id="baraem_color" value="<?php echo esc_attr( $color ? $color : baraem_term_color( $term ) ); ?>">
			<label style="margin-inline-start:12px"><input type="checkbox" name="baraem_color_inherit" value="1" <?php checked( ! $color ); ?>> بلا لون خاص (يرث لون القسم)</label>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row">صورة القسم أو المسلسل</th>
		<td><?php baraem_image_picker( $image ); ?></td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="baraem_order">الترتيب في الصفحة الرئيسية</label></th>
		<td><input type="number" name="baraem_order" id="baraem_order" value="<?php echo esc_attr( $order ); ?>" min="0" step="1"></td>
	</tr>
	<?php if ( ! $term->parent ) : ?>
	<tr class="form-field">
		<th scope="row">الإخفاء</th>
		<td><label><input type="checkbox" name="baraem_hide" value="1" <?php checked( $hide ); ?>> لا تعرضه ضمن الأقسام في الرئيسية</label></td>
	</tr>
	<?php endif; ?>
	<?php
}

/**
 * Image picker markup.
 *
 * @param int $image_id Attachment ID.
 */
function baraem_image_picker( $image_id ) {
	$src = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
	?>
	<div class="baraem-image-picker">
		<input type="hidden" name="baraem_image" value="<?php echo esc_attr( $image_id ? $image_id : '' ); ?>">
		<img src="<?php echo esc_url( $src ); ?>" alt="" style="max-width:120px;height:auto;border-radius:12px;<?php echo $src ? '' : 'display:none;'; ?>">
		<p>
			<button type="button" class="button baraem-pick">اختر صورة</button>
			<button type="button" class="button-link baraem-clear" style="<?php echo $src ? '' : 'display:none;'; ?>">إزالة</button>
		</p>
	</div>
	<?php
}

/**
 * Save the fields.
 *
 * @param int $term_id Term ID.
 */
function baraem_save_cat_fields( $term_id ) {
	if ( ! isset( $_POST['baraem_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['baraem_term_nonce'] ) ), 'baraem_term_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$inherit = ! empty( $_POST['baraem_color_inherit'] );
	$color   = isset( $_POST['baraem_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['baraem_color'] ) ) : '';
	if ( $inherit || ! $color ) {
		delete_term_meta( $term_id, 'baraem_color' );
	} else {
		update_term_meta( $term_id, 'baraem_color', $color );
	}

	$image = isset( $_POST['baraem_image'] ) ? absint( $_POST['baraem_image'] ) : 0;
	if ( $image ) {
		update_term_meta( $term_id, 'baraem_image', $image );
	} else {
		delete_term_meta( $term_id, 'baraem_image' );
	}

	update_term_meta( $term_id, 'baraem_order', isset( $_POST['baraem_order'] ) ? absint( $_POST['baraem_order'] ) : 0 );

	if ( ! empty( $_POST['baraem_hide'] ) ) {
		update_term_meta( $term_id, 'baraem_hide', '1' );
	} else {
		delete_term_meta( $term_id, 'baraem_hide' );
	}
}

/**
 * Media picker script on category screens.
 *
 * @param string $hook Admin page.
 */
function baraem_term_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->taxonomy, array( 'category', 'baraem_video_cat', 'baraem_audio_cat' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	$js = <<<'JS'
jQuery(function ($) {
	$(document).on('click', '.baraem-pick', function (e) {
		e.preventDefault();
		var box = $(this).closest('.baraem-image-picker');
		var frame = wp.media({ title: 'اختر صورة', button: { text: 'استخدم هذه الصورة' }, multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
			box.find('input[name="baraem_image"]').val(a.id);
			box.find('img').attr('src', url).show();
			box.find('.baraem-clear').show();
		});
		frame.open();
	});
	$(document).on('click', '.baraem-clear', function (e) {
		e.preventDefault();
		var box = $(this).closest('.baraem-image-picker');
		box.find('input[name="baraem_image"]').val('');
		box.find('img').attr('src', '').hide();
		$(this).hide();
	});
	$(document).on('input change', '#baraem_color', function () {
		$('input[name="baraem_color_inherit"]').prop('checked', false);
	});
	$(document).ajaxSuccess(function (ev, xhr, settings) {
		if (settings.data && settings.data.indexOf('action=add-tag') > -1) {
			$('.baraem-image-picker input[name="baraem_image"]').val('');
			$('.baraem-image-picker img').attr('src', '').hide();
			$('.baraem-clear').hide();
		}
	});
});
JS;
	wp_add_inline_script( 'media-editor', $js );
}
add_action( 'admin_enqueue_scripts', 'baraem_term_admin_assets' );

/**
 * Optional manual episode number on posts.
 */
function baraem_episode_meta() {
	register_post_meta(
		'post',
		'baraem_episode',
		array(
			'type'              => 'integer',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'absint',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
}
add_action( 'init', 'baraem_episode_meta' );
