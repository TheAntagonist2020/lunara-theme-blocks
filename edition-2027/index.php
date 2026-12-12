<?php
/**
 * Edition 2027: the last fallback template.
 *
 * WordPress uses the classic index.php only when no other template fits. A
 * single entry prints its title in the one h1 and its content inside
 * .ed-prose. A list prints one h1 for the list and one h2 for each entry.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( is_singular() ) :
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
else :
	$ed_list_title = is_archive() ? wp_strip_all_tags( (string) get_the_archive_title() ) : '';
	$ed_list_title = '' !== trim( $ed_list_title ) ? $ed_list_title : (string) get_bloginfo( 'name' );
	?>
	<section class="ed-wrap ed-sheet">
		<h1 class="ed-display"><?php echo esc_html( $ed_list_title ); ?></h1>
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class(); ?>>
					<h2><a class="ed-link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="ed-prose">
						<?php the_excerpt(); ?>
					</div>
				</article>
				<?php
			endwhile;
			the_posts_pagination();
			?>
		<?php else : ?>
			<div class="ed-prose">
				<p><?php esc_html_e( 'Nothing is published here yet.', 'lunara-film' ); ?></p>
			</div>
		<?php endif; ?>
	</section>
	<?php
endif;

get_footer();
