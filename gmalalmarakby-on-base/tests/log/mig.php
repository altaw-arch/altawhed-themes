wp_set_current_user( 1 );
$dir = $_GET['dir'] ?? 'go'; $after = 0; $o = array(); $i = 0;
do { $r = new WP_REST_Request( 'POST', '/tawhed/v1/migrate' ); $r->set_param( 'dir', $dir ); $r->set_param( 'after', $after ); $x = rest_do_request( $r )->get_data(); $o[] = array( $x['n'] ?? $x, $x['failed'] ?? 0 ); $after = $x['last'] ?? 0; } while ( ! empty( $x['more'] ) && ++$i < 40 );
return array( $o, $x['state'] ?? $x );
