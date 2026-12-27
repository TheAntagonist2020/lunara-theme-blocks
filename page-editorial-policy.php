<?php
/**
 * Template Name: Lunara Film Editorial Policy
 * Template Post Type: page
 *
 * Publishes Lunara Film's editorial standards, 100% human criticism guarantee,
 * embargo and spoiler policy, and the canonical 0–5 half-star scoring rubric.
 * Preserves any saved editor prose above the structured rubric.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

the_post();

if ( lunara_page_canvas_is_active( get_the_ID() ) ) {
	echo lunara_render_page_canvas( get_the_ID(), 'lunara-policy-page lunara-scenes-page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
	get_footer();
	return;
}

$policy_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the sections escape every value (inc/page-sections.php).
?>

<div class="lunara-policy-page lunara-scenes-page">
	<?php
	echo lunara_section_policy_header();
	if ( '' !== $policy_content ) {
		echo lunara_render_scene_words(
			$policy_content,
			array(
				'class' => 'is-prose is-rules',
				'label' => __( 'Editorial statement', 'lunara-film' ),
			)
		);
	}
	echo lunara_section_policy_scoring();
	echo lunara_section_policy_standards();
	?>
</div>

<?php
get_footer();
