<?php
/**
 * Static page.
 *
 * @package Baraem
 */

defined( 'ABSPATH' ) || exit; // not opened directly (it would show the server's folder in an error)

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap page-pad">
		<article <?php post_class( 'page-article' ); ?>>
			<h1 class="h2"><?php the_title(); ?></h1>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>
	</div>
	<?php
endwhile;
get_footer();
