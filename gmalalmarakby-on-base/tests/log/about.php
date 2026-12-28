$d = tawhed_about_defaults(); $d['line'] = 'الرئيس العام السابق'; $d['blocks'][0]['html'] = '<p>' . str_repeat( 'نبذة تجريبية عن الشيخ وطلبه للعلم. ', 15 ) . '</p>';
$d['blocks'][1]['items'] = array( array( 'name' => 'شيخ تجريبي', 'note' => 'في الفقه' ) );
update_option( 'tawhed_about', tawhed_about_sanitize( $d ) ); tawhed_front_invalidate(); return array( tawhed_about_saved(), wp_count_posts( 'tawhed_consult' ) );
