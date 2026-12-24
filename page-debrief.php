<?php
/**
 * Template Name: Lunara Film Debrief Method
 * Template Post Type: page
 *
 * The explainer for the signature that closes every review: three films in
 * conversation with the one just reviewed. Auto-applies to the page with slug
 * "debrief"; assignable to any page via the template picker.
 *
 * Every word, section and count is a setting (inc/debrief-method.php), edited
 * in Site Studio → Reviews → Debrief page with a private preview. The page's
 * own block content renders in the "From the Desk" seat. Everything else is
 * live: the totals, and the map that connects any two films
 * (inc/connect-films.php). Until its first build, the constellation and the
 * recent Debriefs stand there. The Debrief Canon is private (a dashboard
 * widget, inc/debrief-method.php) and never renders here.
 *
 * @package Lunara_Film
 */

get_header();

the_post();

if ( lunara_page_canvas_is_active( get_the_ID() ) ) {
	echo lunara_render_page_canvas( get_the_ID(), 'lunara-debrief-page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	get_footer();
	return;
}

$debrief_settings = lunara_debrief_method_settings();
$debrief_content  = trim( (string) apply_filters( 'the_content', get_the_content() ) );
$debrief_connect  = lunara_section_connect_films();

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the sections escape every value (inc/page-sections.php).
?>

<div class="lunara-debrief-page">
	<?php
	echo lunara_section_debrief_hero();
	echo '' !== $debrief_connect ? $debrief_connect : lunara_section_debrief_constellation();
	echo lunara_section_debrief_moves();
	echo lunara_section_debrief_why();
	?>

	<?php if ( '' !== $debrief_content ) : ?>
		<section class="lunara-debrief-words" data-lunara-site-studio-section="desk">
			<?php if ( '' !== $debrief_settings['desk']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['desk']['kicker'] ); ?></p>
			<?php endif; ?>
			<div class="lunara-debrief-words-body">
				<?php echo $debrief_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor content through the_content filters. ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	echo '' !== $debrief_connect ? '' : lunara_section_debrief_recent();
	echo lunara_section_debrief_next();
	?>
</div>

<?php
get_footer();
