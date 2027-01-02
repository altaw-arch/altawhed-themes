<?php
/**
 * Content model: every section of the site, described once, then registered from that description.
 *
 * A section = a post type + (optionally) its own categories + which shared taxonomies it uses + its extra fields.
 * The dashboard's library and editor (inc/admin/sections-admin.php) are built from the same description,
 * so adding a section here gives it a library and an editor with no further code.
 *
 * Shared taxonomies:
 * - tawhed_sheikh   sheikh / speaker / reciter / answerer / author; shared by every section that has people
 * - tawhed_series   a series; shared by audio and video, so one series can mix both
 */

defined( 'ABSPATH' ) || exit;

/**
 * The sections. Keys:
 *  type        post type            plural / single   labels
 *  archive     public URL of the section list; rewrite: URL of one item
 *  cat         [taxonomy, plural label, URL] for the section's own categories, or null
 *  people      label of the person field (الشيخ، القارئ، المجيب، الكاتب) or null; people_required
 *  series      can belong to a series
 *  media       what the link must be: video | audio | pdf | none
 *  body        label of the main text (الوصف، الجواب، نص المقال) and whether it is rich text
 *  fields      extra fields shown in the editor: key => [label, input, required?]
 *  attachments extra files attached to the item (PDF of a transcript, slides …)
 *  image       the item has its own designed image
 */
function tawhed_sections() {
	static $sections = null;
	if ( null !== $sections ) {
		return $sections;
	}
	$sections = array(
		'video'      => array(
			'type' => 'tawhed_video', 'plural' => 'المرئيات', 'single' => 'مرئي', 'add' => 'إضافة مرئي', 'icon' => 'dashicons-video-alt3', 'ti' => 'ti-video',
			'archive' => 'vid', 'rewrite' => 'vid',
			'cat' => array( 'tawhed_video_cat', 'تصنيفات المرئيات', 'vid/category' ),
			'people' => 'الشيخ', 'people_required' => true, 'series' => true, 'media' => 'video',
			'body' => array( 'الوصف (اختياري)', false ), 'fields' => array(), 'attachments' => true, 'image' => true,
		),
		'audio'      => array(
			'type' => 'tawhed_audio', 'plural' => 'الصوتيات', 'single' => 'مادة صوتية', 'add' => 'إضافة مادة صوتية', 'icon' => 'dashicons-format-audio', 'ti' => 'ti-headphones',
			'archive' => 'aud', 'rewrite' => 'aud',
			'cat' => array( 'tawhed_audio_cat', 'تصنيفات الصوتيات', 'aud/category' ),
			'people' => 'الشيخ', 'people_required' => true, 'series' => true, 'media' => 'audio',
			'body' => array( 'الوصف (اختياري)', false ), 'fields' => array(), 'attachments' => true, 'image' => true,
		),
		'recitation' => array(
			'type' => 'tawhed_recitation', 'plural' => 'التلاوات', 'single' => 'تلاوة', 'add' => 'إضافة تلاوة', 'icon' => 'dashicons-book', 'ti' => 'ti-book',
			'archive' => 'qur', 'rewrite' => 'qur',
			'cat' => null,
			'people' => 'القارئ', 'people_required' => true, 'series' => false, 'media' => 'audio',
			'body' => array( 'ملاحظة (اختياري)', false ),
			'fields' => array( 'tawhed_surah' => array( 'السور', 'surahs', true ), 'tawhed_rec_kind' => array( 'النوع', 'reckind', false ), 'tawhed_riwaya' => array( 'الرواية', 'riwaya', false ),
				// «الختمة» (owner, 12 Dec 2026): recordings gathered under a name («رمضان 1432هـ»), complete or not; the recitations page
				// shows them apart. Empty: the reciter's general recordings.
				'tawhed_khatma' => array( 'الختمة (اختياري)', 'text', false, array( 'list' => 'khatmas', 'placeholder' => 'مثل: رمضان 1432هـ', 'hint' => 'تسجيلات بالاسم نفسه تظهر معًا في صفحة التلاوات، ولا يُشترط أن تكون كاملة. اتركه فارغًا للتسجيلات العامة.' ) ) ),
			'attachments' => false, 'image' => true,
		),
		'book'       => array(
			'type' => 'tawhed_book', 'plural' => 'الكتب', 'single' => 'كتاب', 'add' => 'إضافة كتاب', 'icon' => 'dashicons-book-alt', 'ti' => 'ti-books',
			'archive' => 'bok', 'rewrite' => 'bok',
			'cat' => array( 'tawhed_book_cat', 'تصنيفات الكتب', 'bok/category' ),
			'people' => 'المؤلف من المشايخ (اختياري)', 'people_required' => false, 'series' => false, 'media' => 'pdf',
			'body' => array( 'نبذة عن الكتاب (اختياري)', false ),
			'fields' => array(
				'tawhed_author'    => array( 'المؤلف', 'text', true ),
				'tawhed_publisher' => array( 'الناشر', 'text', false ),
				'tawhed_year'      => array( 'سنة النشر', 'text', false ),
				'tawhed_pages'     => array( 'عدد الصفحات', 'number', false ),
				'tawhed_file_size' => array( 'حجم الملف', 'size', false ),
				// «نسخة غير كاملة» (owner, 12 Dec 2026): a book still being written, published for readers to look at
				// and comment on. «قراءة فقط» shows only while it is ticked (the editor's «when»).
				'tawhed_preview'      => array( 'نسخة غير كاملة', 'check', false, array( 'hint' => 'تظهر للزوار شارة «غير كاملة» على الكتاب، و«نسخة غير كاملة» في صفحته. أزل التحديد عند اكتمال الكتاب.' ) ),
				'tawhed_preview_ro'   => array( 'قراءة فقط: إخفاء زر التحميل ما دامت غير كاملة', 'check', false, array( 'when' => 'tawhed_preview' ) ),
			),
			'attachments' => false, 'image' => true,
		),
		'consult'    => array(
			'type' => 'tawhed_consult', 'plural' => 'الاستشارات', 'single' => 'استشارة', 'add' => 'إضافة استشارة', 'icon' => 'dashicons-format-chat', 'ti' => 'ti-message-question',
			'archive' => 'ask', 'rewrite' => 'ask',
			'cat' => array( 'tawhed_consult_cat', 'تصنيفات الاستشارات', 'ask/category' ),
			'people' => 'المجيب', 'people_required' => true, 'series' => false, 'media' => 'av', // av: an optional recording, audio or video
			'body' => array( 'الجواب', true ),
			'fields' => array( 'tawhed_question' => array( 'نص السؤال', 'textarea', true ) ),
			'attachments' => false, 'image' => false,
		),
		'magazine'   => array(
			'type' => 'tawhed_magazine', 'plural' => 'مجلة التوحيد', 'single' => 'عدد', 'add' => 'إضافة عدد', 'icon' => 'dashicons-media-document', 'ti' => 'ti-news',
			'archive' => 'mag', 'rewrite' => 'mag',
			'cat' => null,
			'people' => null, 'people_required' => false, 'series' => false, 'media' => 'pdf',
			'body' => array( 'محتويات العدد (اختياري)', false ),
			'fields' => array(
				// Issues are named by Hijri month and year, e.g. «عدد محرم 1447 هـ»: twelve a year.
				'tawhed_hmonth' => array( 'الشهر الهجري', 'hmonth', true ),
				'tawhed_year'   => array( 'السنة الهجرية', 'hyear', true ),
				'tawhed_pages' => array( 'عدد الصفحات', 'number', false ),
				'tawhed_file_size' => array( 'حجم الملف', 'size', false ),
			),
			'attachments' => false, 'image' => true,
		),
		'article'    => array(
			'type' => 'tawhed_article', 'plural' => 'المقالات', 'single' => 'مقال', 'add' => 'إضافة مقال', 'icon' => 'dashicons-edit-page', 'ti' => 'ti-article',
			'archive' => 'art', 'rewrite' => 'art',
			'cat' => array( 'tawhed_article_cat', 'تصنيفات المقالات', 'art/category' ),
			'people' => 'الكاتب', 'people_required' => false, 'series' => false, 'media' => 'none',
			'body' => array( 'نص المقال', true ), 'fields' => array(), 'attachments' => true, 'image' => true,
		),
	);
	if ( tawhed_one() ) {
		unset( $sections['magazine'] ); // موقع التوحيد's only
	}
	// «بقلم المشرف» (inc/msh.php): articles by the site's supervisor, a section of its own while it is switched on.
	if ( function_exists( 'tawhed_msh_on' ) && tawhed_msh_on() ) {
		$sections['msh'] = array(
			'type' => 'tawhed_msh', 'plural' => tawhed_msh_label(), 'single' => 'مقال', 'add' => 'إضافة مقال للمشرف', 'icon' => 'dashicons-welcome-write-blog', 'ti' => 'ti-pencil',
			'archive' => 'msh', 'rewrite' => 'msh',
			'cat' => array( 'tawhed_msh_cat', 'تصنيفات ' . tawhed_msh_label(), 'msh/category' ),
			'people' => 'الكاتب', 'people_required' => false, 'series' => false, 'media' => 'none',
			'body' => array( 'نص المقال', true ), 'fields' => array(), 'attachments' => true, 'image' => true,
		);
	}
	return $sections = apply_filters( 'tawhed_sections', $sections ); // a child theme's own words and fields
}

/**
 * Specialties of المنصة العلمية, in display order. Every series has one (term meta tawhed_topic); the list is managed on
 * «تنظيم المحتوى ← السلاسل ← التخصصات» (option tawhed_topics). A series whose topic is not in the list shows under «أخرى».
 */
function tawhed_default_topics() {
	return array( 'تفسير', 'علوم القرآن', 'تجويد', 'عقيدة', 'حديث', 'فقه', 'سيرة', 'اللغة العربية', 'رقائق وأخلاق' );
}

/** A series about the Arabic language (إعراب، نحو، صرف، بلاغة): it belongs to «اللغة العربية», not to «تفسير». */
function tawhed_is_arabic_series( $name ) {
	return (bool) preg_match( '/إعراب|اعراب|النحو|الصرف|البلاغة|البلاغه|اللغة العربية|الآجرومية|الاجرومية|ألفية ابن مالك|الفية ابن مالك|قطر الندى/u', (string) $name );
}

/**
 * 0.6.10, once: «اللغة العربية» joins the specialties saved on the site, and the series about the language that were
 * filed under «تفسير» (their names hold «سورة», e.g. «إعراب سورة يوسف») move to it. A series the owner filed under
 * any other specialty is left as it is.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tawhed_topics_arabic_2' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'tawhed_topics_arabic_2', 1, false );
		$topics = tawhed_get_topics();
		if ( ! in_array( 'اللغة العربية', $topics, true ) ) {
			$at = array_search( 'رقائق وأخلاق', $topics, true );
			array_splice( $topics, false === $at ? count( $topics ) : $at, 0, array( 'اللغة العربية' ) );
			update_option( 'tawhed_topics', $topics );
		}
		$terms = get_terms( array( 'taxonomy' => 'tawhed_series', 'hide_empty' => false ) );
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( tawhed_is_arabic_series( $term->name ) && in_array( (string) get_term_meta( $term->term_id, 'tawhed_topic', true ), array( '', 'تفسير' ), true ) ) {
				update_term_meta( $term->term_id, 'tawhed_topic', 'اللغة العربية' );
			}
		}
		if ( function_exists( 'tawhed_front_invalidate' ) ) {
			tawhed_front_invalidate();
		}
	}
);

function tawhed_sanitize_topics( $value ) {
	$out = array();
	foreach ( (array) $value as $t ) {
		$t = trim( sanitize_text_field( is_scalar( $t ) ? (string) $t : '' ) );
		if ( '' !== $t && 'أخرى' !== $t && ! in_array( $t, $out, true ) && count( $out ) < 60 ) {
			$out[] = $t;
		}
	}
	return $out;
}

function tawhed_get_topics() {
	$saved = get_option( 'tawhed_topics', null );
	return is_array( $saved ) ? tawhed_sanitize_topics( $saved ) : tawhed_default_topics();
}

/** Hijri months, for magazine issues («عدد محرم 1447 هـ»). */
function tawhed_hijri_months() {
	return array( 'محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة' );
}

/** The Hijri year in a text («1447 هـ» → 1447; «1446-1447 هـ» → 1446), or 0. */
function tawhed_hijri_year( $text ) {
	$text = strtr( (string) $text, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
	return preg_match( '/1[3-5]\d\d/', $text, $m ) ? (int) $m[0] : 0;
}

/** A Hijri month number 1–12, or 0. */
function tawhed_hijri_month( $value ) {
	$n = absint( $value );
	return $n >= 1 && $n <= 12 ? $n : 0;
}

function tawhed_section_by_type( $post_type ) {
	foreach ( tawhed_sections() as $key => $s ) {
		if ( $s['type'] === $post_type ) {
			return array( $key, $s );
		}
	}
	return array( null, null );
}

add_action( 'init', 'tawhed_register_content_model' );

function tawhed_register_content_model() {
	$sections = tawhed_sections();
	$position = 5;
	foreach ( $sections as $s ) {
		register_post_type(
			$s['type'],
			array(
				'labels'        => array(
					'name'               => $s['plural'],
					'singular_name'      => $s['single'],
					'menu_name'          => $s['plural'],
					'add_new'            => $s['add'],
					'add_new_item'       => $s['add'],
					'edit_item'          => 'تعديل ' . $s['single'],
					'search_items'       => 'بحث في ' . $s['plural'],
					'not_found'          => 'لا توجد مواد',
					'not_found_in_trash' => 'لا توجد مواد في المحذوفات',
				),
				'public'        => true,
				'has_archive'   => $s['archive'],
				'rewrite'       => array( 'slug' => $s['rewrite'], 'with_front' => false ),
				'menu_icon'     => $s['icon'],
				'menu_position' => $position++,
				// custom-fields: required for the meta below to reach the editor.
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
				'show_in_rest'  => true,
			)
		);
		if ( $s['cat'] ) {
			list( $tax, $label, $slug ) = $s['cat'];
			register_taxonomy(
				$tax,
				array( $s['type'] ),
				array(
					'labels'            => array( 'name' => $label, 'singular_name' => 'التصنيف', 'add_new_item' => 'إضافة تصنيف' ),
					'hierarchical'      => true,
					'show_admin_column' => false,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => $slug, 'with_front' => false ),
				)
			);
		}
	}

	$with_people = array_values( array_map( fn( $s ) => $s['type'], array_filter( $sections, fn( $s ) => $s['people'] ) ) );
	$with_series = array_values( array_map( fn( $s ) => $s['type'], array_filter( $sections, fn( $s ) => $s['series'] ) ) );

	register_taxonomy(
		'tawhed_sheikh',
		$with_people,
		array(
			'labels'            => array( 'name' => 'الدعاة', 'singular_name' => 'الشيخ', 'add_new_item' => 'إضافة شيخ', 'edit_item' => 'تعديل الشيخ', 'search_items' => 'بحث في الدعاة' ),
			'hierarchical'      => false,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'shk', 'with_front' => false ),
			// The sheikhs of an item keep the order they were chosen in: the first is the one whose photo stands for
			// the item (and a series' sheikh). Before, WordPress returned them by name, so another sheikh came first.
			'sort'              => true,
			'args'              => array( 'orderby' => 'term_order' ),
		)
	);
	register_taxonomy(
		'tawhed_series',
		$with_series,
		array(
			'labels'            => array( 'name' => 'السلاسل', 'singular_name' => 'السلسلة', 'add_new_item' => 'إضافة سلسلة', 'edit_item' => 'تعديل السلسلة' ),
			'hierarchical'      => false,
			'show_admin_column' => false,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'plt', 'with_front' => false ),
		)
	);

	// The narration of a recitation (رواية حفص عن عاصم when none is chosen). Listed in the editor, filtered on the page;
	// no page of its own. New narrations are added from the editor («إضافة رواية»).
	register_taxonomy(
		'tawhed_riwaya',
		array( 'tawhed_recitation' ),
		array(
			'labels'             => array( 'name' => 'الروايات', 'singular_name' => 'الرواية', 'add_new_item' => 'إضافة رواية' ),
			'hierarchical'       => false,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => false,
			'show_in_rest'       => true,
			'rewrite'            => false,
		)
	);

	// Sheikh and series details used wherever a name, photo or series card appears.
	$term_meta = array(
		'tawhed_sheikh' => array(
			'tawhed_photo' => 'url',     // photo URL
			'tawhed_title' => 'string',  // 'dr' → "د/ فلان", otherwise "الشيخ/ فلان"
			'tawhed_late'  => 'boolean', // adds "(رحمه الله)"
			'tawhed_order' => 'integer', // position on the الدعاة page
			'tawhed_reciter' => 'boolean', // a reciter only: shown in التلاوات with his photo, not on the الدعاة page
		),
		'tawhed_series' => array(
			'tawhed_image' => 'url',     // series image URL
			'tawhed_topic' => 'string',  // تفسير، تجويد، عقيدة …
		),
	);
	foreach ( $term_meta as $taxonomy => $keys ) {
		foreach ( $keys as $key => $type ) {
			register_term_meta(
				$taxonomy,
				$key,
				array(
					'type'              => 'url' === $type ? 'string' : $type,
					'single'            => true,
					'show_in_rest'      => true,
					// Closures, not PHP built-ins: WordPress passes extra arguments, which built-ins like intval reject on PHP 8.
					'sanitize_callback' => array(
						'string'  => fn( $v ) => sanitize_text_field( (string) $v ),
						// An address keeps its encoded letters (Arabic file names are %D8%… in a URL).
						'url'     => fn( $v ) => esc_url_raw( (string) $v ),
						'boolean' => fn( $v ) => rest_sanitize_boolean( $v ),
						'integer' => fn( $v ) => (int) $v,
					)[ $type ],
					'auth_callback'     => fn() => current_user_can( 'manage_categories' ),
				)
			);
		}
	}

	// Item details. The player is chosen from the link; nothing is embedded by hand.
	$post_meta = array(
		'tawhed_media_url'    => array( 'string', 'esc_url_raw' ),
		'tawhed_media_kind'   => array( 'string', 'sanitize_key' ),        // youtube | file | pdf
		'tawhed_youtube_id'   => array( 'string', 'tawhed_safe_yt' ),
		'tawhed_alt_url'      => array( 'string', 'tawhed_alt_url' ),      // a YouTube video's copy on the storage (inc/video-backup.php)
		'tawhed_alt_on'       => array( 'boolean', 'rest_sanitize_boolean' ), // and the copy is what is shown
		'tawhed_is_short'     => array( 'boolean', 'rest_sanitize_boolean' ),
		'tawhed_series_order' => array( 'integer', 'absint' ),             // position inside its series
		'tawhed_duration'     => array( 'integer', 'absint' ),             // seconds
		'tawhed_surah'        => array( 'integer', 'absint' ),             // 1–114: the first of the recitation's surahs
		'tawhed_surahs'       => array( 'string', fn( $v ) => implode( ',', array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $v ) ), fn( $n ) => $n >= 1 && $n <= 114 ) ) ), 0, 114 ) ) ), // «2,3»
		'tawhed_rec_kind'     => array( 'string', fn( $v ) => in_array( $v, array( 'mixed', 'dua' ), true ) ? $v : '' ), // '' a surah · mixed · dua
		'tawhed_khatma'       => array( 'string', fn( $v ) => trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) $v ) ) ) ), // a recitation's «ختمة» name
		'tawhed_author'       => array( 'string', 'tawhed_sanitize_name' ),
		'tawhed_publisher'    => array( 'string', 'sanitize_text_field' ),
		'tawhed_year'         => array( 'string', 'sanitize_text_field' ),
		'tawhed_pages'        => array( 'integer', 'absint' ),
		'tawhed_file_size'    => array( 'integer', 'absint' ),             // bytes
		'tawhed_preview'      => array( 'boolean', 'rest_sanitize_boolean' ), // a book: an unfinished copy, for readers to look at
		'tawhed_preview_ro'   => array( 'boolean', 'rest_sanitize_boolean' ), // and no download while it is
		'tawhed_issue'        => array( 'string', 'sanitize_text_field' ),        // old free-text issue label, kept for older items
		'tawhed_hmonth'       => array( 'integer', fn( $v ) => tawhed_hijri_month( $v ) ), // magazine: Hijri month 1–12
		'tawhed_question'     => array( 'string', 'sanitize_textarea_field' ),
	);
	foreach ( $sections as $s ) {
		foreach ( $post_meta as $key => list( $type, $sanitize ) ) {
			register_post_meta(
				$s['type'],
				$key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $sanitize,
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
		// Attached files: [{title, url}].
		register_post_meta(
			$s['type'],
			'tawhed_attachments',
			array(
				'type'              => 'array',
				'single'            => true,
				'default'           => array(),
				'sanitize_callback' => 'tawhed_sanitize_attachments',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'properties'           => array( 'title' => array( 'type' => 'string' ), 'url' => array( 'type' => 'string' ) ),
							'additionalProperties' => false,
						),
					),
				),
			)
		);
	}
}

function tawhed_sanitize_attachments( $value ) {
	$out = array();
	foreach ( (array) $value as $row ) {
		$url = esc_url_raw( $row['url'] ?? '' );
		if ( $url ) {
			$out[] = array( 'title' => sanitize_text_field( $row['title'] ?? '' ), 'url' => $url );
		}
	}
	return $out;
}

// A cheap field with each item's picture URL for the dashboard cards, instead of embedding whole media records.
add_action(
	'rest_api_init',
	function () {
		foreach ( tawhed_sections() as $s ) {
			register_rest_field(
				$s['type'],
				'tawhed_thumb',
				array(
					'get_callback' => fn( $p ) => (string) get_the_post_thumbnail_url( $p['id'], 'medium_large' ),
					'schema'       => array( 'type' => 'string', 'context' => array( 'view', 'edit' ) ),
				)
			);
		}
	}
);

/** The narrations, made once: the twenty of the ten readings (حفص عن عاصم is the default and needs none). */
add_action(
	'init',
	function () {
		if ( get_option( 'tawhed_riwaya_seeded' ) || ! taxonomy_exists( 'tawhed_riwaya' ) ) {
			return;
		}
		update_option( 'tawhed_riwaya_seeded', 1, false );
		foreach ( tawhed_riwayat_known() as $name => $keys ) {
			if ( ! term_exists( $name, 'tawhed_riwaya' ) ) {
				wp_insert_term( $name, 'tawhed_riwaya' );
			}
		}
	},
	20
);

/** Each narration and the words a title names it by (the detection in assets/admin/common.js uses the same list). */
function tawhed_riwayat_known() {
	return array(
		'قالون عن نافع'          => array( 'قالون' ),
		'ورش عن نافع'            => array( 'ورش' ),
		'البزي عن ابن كثير'      => array( 'البزي' ),
		'قنبل عن ابن كثير'       => array( 'قنبل' ),
		'الدوري عن أبي عمرو'     => array( 'الدوري عن ابي عمرو' ),
		'السوسي عن أبي عمرو'     => array( 'السوسي' ),
		'هشام عن ابن عامر'       => array( 'هشام عن ابن عامر' ),
		'ابن ذكوان عن ابن عامر'  => array( 'ابن ذكوان' ),
		'شعبة عن عاصم'           => array( 'شعبه' ),
		'خلف عن حمزة'            => array( 'خلف عن حمزه' ),
		'خلاد عن حمزة'           => array( 'خلاد' ),
		'أبو الحارث عن الكسائي'  => array( 'ابو الحارث' ),
		'الدوري عن الكسائي'      => array( 'الدوري عن الكسائي' ),
		'ابن وردان عن أبي جعفر'  => array( 'ابن وردان' ),
		'ابن جماز عن أبي جعفر'   => array( 'ابن جماز' ),
		'رويس عن يعقوب'          => array( 'رويس' ),
		'روح عن يعقوب'           => array( 'روح عن يعقوب' ),
		'إسحاق عن خلف'           => array( 'اسحاق عن خلف' ),
		'إدريس عن خلف'           => array( 'ادريس عن خلف' ),
	);
}

/** The «ختمة» names already used, for the editor's suggestions and «نقل إلى ختمة» (most used first). */
function tawhed_khatma_names() {
	global $wpdb;
	return array_map( 'strval', (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'tawhed_khatma' AND pm.meta_value <> '' AND p.post_type = 'tawhed_recitation' AND p.post_status <> 'trash' GROUP BY meta_value ORDER BY COUNT(*) DESC, meta_value LIMIT 200" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
