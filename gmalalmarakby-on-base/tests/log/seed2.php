// Content of the new sections, after the original's was moved (or without it).
if ( get_option( 'gm_seeded2' ) ) return 'already';
global $wpdb;
$up = wp_upload_dir(); $w = $up['url'] . '/lesson.wav';
if ( ! file_exists( $up['path'] . '/lesson.wav' ) ) { $n = 24000; wp_upload_bits( 'lesson.wav', null, 'RIFF' . pack( 'V', 36 + $n ) . 'WAVEfmt ' . pack( 'VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8 ) . 'data' . pack( 'V', $n ) . str_repeat( chr( 128 ), $n ) ); }
$txt = '<p>' . str_repeat( 'هذا نص تجريبي للمادة يبين شكل القراءة في الموقع. ', 12 ) . '</p><h2>عنوان فرعي</h2><p>خاتمة قصيرة.</p>';
$mk = function ( $type, $title, $i, $meta = array(), $terms = array(), $st = 'publish' ) use ( $txt ) {
	$id = wp_insert_post( array( 'post_type' => 'tawhed_' . $type, 'post_title' => $title, 'post_content' => $txt, 'post_status' => $st, 'post_date' => date( 'Y-m-d H:i:s', strtotime( '2026-02-01 10:00:00' ) + $i * 86400 ), 'post_name' => "$type-new-$i", 'post_author' => 1 ), true );
	foreach ( $meta as $k => $v ) update_post_meta( $id, $k, $v );
	foreach ( $terms as $tax => $ids ) wp_set_object_terms( $id, $ids, $tax );
	return $id;
};
$s1 = wp_insert_term( 'سلسلة الفقه الميسر', 'tawhed_series', array( 'description' => 'شرح ميسر' ) )['term_id'];
$s2 = wp_insert_term( 'سلسلة كتب الدعوة', 'tawhed_series' )['term_id'];
$ids = array();
for ( $i = 1; $i <= 6; $i++ ) $ids['audio'][] = $mk( 'audio', "درس صوتي جديد $i", $i, array( 'tawhed_media_url' => $w, 'tawhed_media_kind' => 'audio', 'tawhed_duration' => 125 * $i, 'tawhed_series_order' => $i, 'tawhed_no_dl' => 2 === $i ? 1 : 0 ), $i < 5 ? array( 'tawhed_series' => array( $s1 ) ) : array() );
foreach ( array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://vimeo.com/76979871', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ) as $i => $u ) $ids['video'][] = $mk( 'video', 'مرئي جديد ' . ( $i + 1 ), 10 + $i, array( 'tawhed_media_url' => $u, 'tawhed_media_kind' => 1 === $i ? 'vimeo' : 'youtube', 'tawhed_youtube_id' => 1 === $i ? '' : substr( $u, -11 ) ) );
for ( $i = 1; $i <= 3; $i++ ) $ids['recitation'][] = $mk( 'recitation', "تلاوة مباركة $i", 20 + $i, array( 'tawhed_media_url' => $w, 'tawhed_media_kind' => 'audio', 'tawhed_surah' => 17 + $i, 'tawhed_duration' => 300 ) );
for ( $i = 1; $i <= 3; $i++ ) $ids['book'][] = $mk( 'book', "كتاب جديد جزء $i", 30 + $i, array( 'tawhed_media_url' => $up['url'] . '/book.pdf', 'tawhed_media_kind' => 'pdf', 'tawhed_series_order' => $i, 'tawhed_pages' => 120 ), $i < 3 ? array( 'tawhed_series' => array( $s2 ) ) : array() );
for ( $i = 1; $i <= 3; $i++ ) $ids['consult'][] = $mk( 'consult', "استشارة جديدة $i", 40 + $i, array( 'tawhed_question' => "ما حكم المسألة الجديدة {$i}؟", 'tawhed_questioner' => 1 === $i ? 'سائل من طنطا' : '' ) );
for ( $i = 1; $i <= 4; $i++ ) $ids['article'][] = $mk( 'article', "مقال جديد $i", 50 + $i );
for ( $i = 1; $i <= 3; $i++ ) $ids['msh'][] = post_type_exists( 'tawhed_msh' ) ? $mk( 'msh', "كلمة المشرف $i", 60 + $i ) : 0;
$ids['draft'] = $mk( 'article', 'مسودة للمراجعة', 70, array(), array(), 'draft' );
wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'صفحة عن الموقع', 'post_content' => $txt, 'post_status' => 'publish', 'post_name' => 'info2' ) );
$f = wp_insert_term( 'ملف رمضان', 'tawhed_file' )['term_id'];
foreach ( array( 'season' => 'ramadan', 'kw' => 'رمضان', 'from' => '09-01', 'to' => '09-30', 'color' => '#14532D', 'desc' => 'كل ما يخص الشهر', 'show' => 'always' ) as $k => $v ) update_term_meta( $f, 'tawhed_' . $k, $v );
foreach ( array( 'audio', 'video', 'article', 'book' ) as $k ) foreach ( array_slice( $ids[ $k ], 0, 3 ) as $x ) wp_set_object_terms( $x, array( $f ), 'tawhed_file' );
update_option( 'tawhed_live', array( tawhed_live_clean_item( array( 'id' => 'abc', 'title' => 'درس الفقه الأسبوعي', 'link' => 'https://t.me/example', 'mode' => 'weekly', 'days' => array( 0, 2, 4 ), 'time' => '20:30', 'series' => $s1 ) ) ), false );
update_option( 'tawhed_live_show', true, true );
delete_option( 'rewrite_rules' );
update_option( 'gm_seeded2', array( 'ids' => $ids, 's' => array( $s1, $s2 ) ) );
return get_option( 'gm_seeded2' );
