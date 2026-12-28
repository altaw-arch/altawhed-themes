if ( get_option( 'gm_seeded' ) ) return 'already';
global $wpdb;
$att = array();
foreach ( array( 'article-default.jpg', 'book-default.jpg', 'audio-default.jpg', 'hero.jpg' ) as $f ) {
	$u = wp_upload_bits( 'pic-' . $f, null, file_get_contents( WP_CONTENT_DIR . '/themes/bawaba/assets/images/' . $f ) );
	$id = wp_insert_attachment( array( 'post_title' => $f, 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), $u['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $u['file'] ) ); $att[] = $id;
}
$n = 8000 * 3; $wav = 'RIFF' . pack( 'V', 36 + $n ) . 'WAVEfmt ' . pack( 'VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8 ) . 'data' . pack( 'V', $n ) . str_repeat( chr( 128 ), $n );
$w = wp_upload_bits( 'lesson.wav', null, $wav );
$pdf = wp_upload_bits( 'book.pdf', null, "%PDF-1.4\n%%EOF" );
update_option( 'blogname', 'موقع الشيخ جمال المراكبي' ); update_option( 'blogdescription', 'دروس ومحاضرات ومقالات' );
update_option( 'permalink_structure', '/%year%/%monthnum%/%postname%/' );
$t = array();
foreach ( array( 'شرح الأصول الثلاثة', 'شرح كتاب التوحيد', 'السيرة النبوية', 'سلسلة بلا دروس' ) as $s ) { $r = wp_insert_term( $s, 'lecture_series', array( 'description' => 'وصف ' . $s ) ); $t['s'][] = $r['term_id']; }
$r = wp_insert_term( 'المقدمة', 'lecture_series', array( 'parent' => $t['s'][0], 'slug' => 'muq-1' ) ); $t['c1'] = $r['term_id'];
$r = wp_insert_term( 'المقدمة', 'lecture_series', array( 'parent' => $t['s'][1], 'slug' => 'muq-2' ) ); $t['c2'] = $r['term_id'];
foreach ( array( 'العقيدة', 'الفقه', 'الآداب' ) as $s ) { $r = wp_insert_term( $s, 'topic' ); $t['t'][] = $r['term_id']; }
$cat = wp_create_category( 'رسائل' );
$txt = '<p>هذا نص تجريبي طويل للمادة يبيّن شكل القراءة في الموقع، وفيه فوائد متعددة عن العلم والعمل به والدعوة إليه.</p><h2>عنوان فرعي</h2><p>' . str_repeat( 'وقد قال أهل العلم في ذلك كلامًا نافعًا ينبغي أن يُحفظ ويُعمل به. ', 20 ) . '</p><blockquote><p>اقتباس من كلام أهل العلم</p></blockquote><ul><li>الفائدة الأولى</li><li>الفائدة الثانية</li></ul>';
$make = function ( $type, $title, $i, $meta, $terms, $pic = 0, $st = 'publish' ) use ( $txt, $wpdb ) {
	$d  = date( 'Y-m-d H:i:s', strtotime( '2025-03-01 10:00:00' ) + $i * 86400 * 3 );
	$id = wp_insert_post( array( 'post_type' => $type, 'post_title' => $title, 'post_content' => $txt, 'post_status' => $st, 'post_date' => $d, 'post_author' => 1, 'post_name' => $type . '-' . $i ), true );
	foreach ( $meta as $k => $v ) update_post_meta( $id, '_bawaba_' . $k, wp_slash( $v ) );
	foreach ( $terms as $tax => $ids ) wp_set_object_terms( $id, $ids, $tax );
	if ( $pic ) set_post_thumbnail( $id, $pic );
	$wpdb->update( $wpdb->posts, array( 'post_modified' => $d, 'post_modified_gmt' => $d ), array( 'ID' => $id ) ); clean_post_cache( $id );
	return $id;
};
$ids = array();
for ( $i = 1; $i <= 16; $i++ ) $ids['a'][] = $make( 'audio_lesson', 'شرح الأصول الثلاثة: الدرس ' . $i, $i, array( 'audio_url' => $w['url'], 'duration' => $i % 4 ? "4$i:05" : ( 4 === $i ? '٤٥ دقيقة' : '1:05:09' ), 'episode_no' => (string) ( 17 - $i ), 'allow_dl' => 3 === $i ? '0' : '1', 'views' => (string) ( $i * 37 ) ), array( 'lecture_series' => array( $t['s'][0] ), 'topic' => array( $t['t'][0] ) ), $i % 3 ? 0 : $att[2] );
$ids['a'][] = $make( 'audio_lesson', 'مقدمة أولى', 17, array( 'audio_url' => $w['url'] ), array( 'lecture_series' => array( $t['c1'] ) ) );
$ids['a'][] = $make( 'audio_lesson', 'مقدمة ثانية بلا ملف', 18, array(), array( 'lecture_series' => array( $t['c2'] ) ), 0 );
$vids = array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://vimeo.com/76979871', home_url( '/x/film.mp4' ), 'https://example.com/watch/5', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' );
foreach ( $vids as $i => $u ) $ids['v'][] = $make( 'video_lesson', 'محاضرة مرئية رقم ' . ( $i + 1 ), 20 + $i, array( 'video_url' => $u, 'duration' => '12:05', 'episode_no' => (string) ( $i + 1 ), 'views' => '1240' ), array( 'lecture_series' => array( $t['s'][1] ), 'topic' => array( $t['t'][ $i % 3 ] ) ), $att[3] );
for ( $i = 1; $i <= 5; $i++ ) $ids['b'][] = $make( 'book', 'كتاب في أصول الدين ' . $i, 30 + $i, array( 'file_url' => $pdf['url'], 'pages' => (string) ( 100 + $i ), 'year' => '1445هـ', 'publisher' => 'دار النشر', 'episode_no' => (string) $i, 'views' => '88' ), array( 'topic' => array( $t['t'][0] ), 'lecture_series' => $i < 3 ? array( $t['s'][2] ) : array() ), $i % 2 ? $att[1] : 0 );
for ( $i = 1; $i <= 7; $i++ ) $ids['f'][] = $make( 'fatwa', 'ما حكم المسألة رقم ' . $i . '؟', 40 + $i, array( 'question' => "السلام عليكم، ما الحكم في المسألة رقم {$i}؟\nوما الدليل \"على\" ذلك \\ جزاكم الله خيرًا؟", 'questioner' => $i % 2 ? 'سائل من القاهرة' : '', 'views' => '15' ), array( 'topic' => array( $t['t'][1] ) ) );
for ( $i = 1; $i <= 14; $i++ ) { $x = $make( 'post', 'مقال في آداب طالب العلم ' . $i, 50 + $i, array( 'views' => (string) ( $i * 9 ) ), array( 'topic' => array( $t['t'][2] ), 'category' => array( $cat ) ), $i % 2 ? $att[0] : 0 ); $ids['p'][] = $x; }
$ids['d'] = array( $make( 'audio_lesson', 'مسودة درس', 70, array( 'audio_url' => $w['url'] ), array(), 0, 'draft' ), $make( 'fatwa', 'استشارة في السلة', 71, array( 'question' => 'س' ), array(), 0, 'trash' ) );
$pg = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'صفحة عن الموقع', 'post_content' => $txt, 'post_status' => 'publish', 'post_name' => 'info' ) );
$blog = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'المقالات', 'post_status' => 'publish', 'post_name' => 'articles' ) );
$front = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'الرئيسية', 'post_status' => 'publish', 'post_name' => 'home' ) );
update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $front ); update_option( 'page_for_posts', $blog );
$mods = array( 'telegram' => 'https://t.me/example', 'youtube' => 'https://youtube.com/@example', 'whatsapp' => 'https://wa.me/20100', 'facebook' => 'https://facebook.com/example' );
$m = (array) get_option( 'theme_mods_bawaba', array() );
$menu = wp_create_nav_menu( 'الرئيسية' );
$it = fn( $a ) => wp_update_nav_menu_item( $menu, 0, $a + array( 'menu-item-status' => 'publish' ) );
$it( array( 'menu-item-title' => 'الرئيسية', 'menu-item-type' => 'custom', 'menu-item-url' => home_url( '/' ) ) );
foreach ( array( 'audio_lesson' => 'الصوتيات', 'video_lesson' => 'المرئيات', 'book' => 'الكتب', 'fatwa' => 'الاستشارات' ) as $pt => $l ) $it( array( 'menu-item-title' => $l, 'menu-item-type' => 'post_type_archive', 'menu-item-object' => $pt ) );
$it( array( 'menu-item-title' => 'المقالات', 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $blog ) );
$it( array( 'menu-item-title' => 'سلسلة الأصول', 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'lecture_series', 'menu-item-object-id' => $t['s'][0] ) );
$m['nav_menu_locations'] = array( 'primary' => $menu );
update_option( 'theme_mods_bawaba', array_merge( $m, $mods ) );
$g = (array) get_option( 'theme_mods_gmalalmarakby', array() ); $g['nav_menu_locations'] = array( 'primary' => $menu ); update_option( 'theme_mods_gmalalmarakby', $g );
flush_rewrite_rules();
update_option( 'gm_seeded', array( 'ids' => $ids, 't' => $t, 'pg' => $pg ) );
return get_option( 'gm_seeded' );
