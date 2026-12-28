$o = array(); $n = 0;
foreach ( array( 'gmalalmarakby', 'sheikh_altawhed' ) as $t ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( WP_CONTENT_DIR . "/themes/$t", FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		if ( 'php' !== $f->getExtension() ) continue; $n++;
		try { token_get_all( file_get_contents( $f->getPathname() ), TOKEN_PARSE ); } catch ( ParseError $e ) { $o[] = $f->getPathname() . ':' . $e->getLine() . ' ' . $e->getMessage(); }
	}
}
return array( $n, $o );
