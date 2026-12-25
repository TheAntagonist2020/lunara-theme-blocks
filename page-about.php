<?php
/**
 * Template Name: Lunara Film About
 * Template Post Type: page
 *
 * The desk's own dossier — composed from the house instruments so the
 * one page that introduces the critic stops being the one page that
 * looks like WordPress. Auto-applies to the page with slug "about";
 * assignable to any page via the template picker. The editor's block
 * content renders inside the composition (the "In their words" seat),
 * so copy stays editable without touching this layout.
 *
 * @package Lunara_Film
 */

get_header();

the_post();

if ( lunara_page_canvas_is_active( get_the_ID() ) ) {
	echo lunara_render_page_canvas( get_the_ID(), 'lunara-about-page', lunara_section_about_credits() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks, and a section that escapes every value.
	get_footer();
	return;
}

$about_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the sections escape every value (inc/page-sections.php).
?>

<div class="lunara-about-page">
	<?php
	echo lunara_section_about_hero();
	echo lunara_section_critic_card();
	echo lunara_section_about_pillars();
	?>

	<?php if ( '' !== $about_content ) : ?>
		<section class="lunara-about-words">
			<p class="lunara-about-kicker"><?php esc_html_e( 'In Their Words', 'lunara-film' ); ?></p>
			<div class="lunara-about-words-body">
				<?php echo $about_content; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	echo lunara_section_about_method();
	echo lunara_section_about_credits();
	?>
</div>

<?php
get_footer();
