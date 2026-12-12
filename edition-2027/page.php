<?php
/**
 * Edition 2027: a generic Page.
 *
 * It prints the title in the one h1 of the page, and the content inside
 * .ed-prose. The sheet slug of this template is "utility".
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'ed-wrap ed-sheet' ); ?>>
		<h1 class="ed-display"><?php the_title(); ?></h1>
		<div class="ed-prose">
			<?php the_content(); ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
