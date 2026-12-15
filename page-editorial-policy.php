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

$policy_title   = trim( (string) get_the_title() );
$policy_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );
$rubric         = function_exists( 'lunara_get_scoring_rubric' ) ? lunara_get_scoring_rubric() : array();
$stats          = function_exists( 'lunara_get_press_archive_stats' ) ? lunara_get_press_archive_stats() : array();
?>

<div class="lunara-policy-page">
	<header class="lunara-policy-header">
		<p class="lunara-about-kicker"><?php esc_html_e( 'Standards & Ethics', 'lunara-film' ); ?></p>
		<h1 class="lunara-policy-title"><?php echo esc_html( '' !== $policy_title ? $policy_title : __( 'Editorial Policy & Scoring Scale', 'lunara-film' ) ); ?></h1>
		<p class="lunara-policy-lead"><?php esc_html_e( 'How Lunara Film watches films, writes criticism, handles press embargoes, separates news reporting from reviews, and assigns every rating on our 0–5 half-star scale.', 'lunara-film' ); ?></p>
	</header>

	<?php if ( '' !== $policy_content ) : ?>
		<section class="lunara-policy-section lunara-policy-prose" aria-label="<?php esc_attr_e( 'Editorial statement', 'lunara-film' ); ?>">
			<?php echo $policy_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor content through the_content filters. ?>
		</section>
	<?php endif; ?>

	<section id="scoring" class="lunara-policy-section lunara-policy-scoring" aria-labelledby="lunara-scoring-heading">
		<p class="lunara-about-kicker"><?php esc_html_e( 'Rating System', 'lunara-film' ); ?></p>
		<h2 id="lunara-scoring-heading" class="lunara-policy-heading"><?php esc_html_e( 'The 0–5 Half-Star Scoring Scale', 'lunara-film' ); ?></h2>
		<p class="lunara-policy-copy"><?php esc_html_e( 'Every Lunara Film review is rated on a consistent 0 to 5 star scale in half-star increments. Scores of 3.0 stars and above represent a positive recommendation; 2.5 stars and below indicate a mixed or negative verdict.', 'lunara-film' ); ?></p>

		<?php if ( ! empty( $rubric ) ) : ?>
			<div class="lunara-rubric-table-wrap">
				<table class="lunara-rubric-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Rating', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Stars', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Verdict', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Meaning', 'lunara-film' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rubric as $row ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $row['score'] ); ?></th>
								<td class="lunara-rubric-stars"><?php echo esc_html( $row['stars'] ); ?></td>
								<td class="lunara-rubric-label"><?php echo esc_html( $row['label'] ); ?></td>
								<td><?php echo esc_html( $row['summary'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="lunara-policy-section lunara-policy-standards" aria-labelledby="lunara-standards-heading">
		<p class="lunara-about-kicker"><?php esc_html_e( 'Journalistic Standards', 'lunara-film' ); ?></p>
		<h2 id="lunara-standards-heading" class="lunara-policy-heading"><?php esc_html_e( 'Authorship, Embargoes, Spoilers & Corrections', 'lunara-film' ); ?></h2>
		<div class="lunara-policy-pillars">
			<article class="lunara-policy-card">
				<h3><?php esc_html_e( '100% Human Criticism', 'lunara-film' ); ?></h3>
				<p><?php esc_html_e( 'Every Lunara Film review and every three-film Lunara Film Debrief pairing (Theme Echo, Counter Program, Career Context) is watched, argued, and written solely by a named critic after seeing the complete film.', 'lunara-film' ); ?></p>
			</article>
			<article class="lunara-policy-card">
				<h3><?php esc_html_e( 'Embargoes & Independence', 'lunara-film' ); ?></h3>
				<p><?php esc_html_e( 'Lunara Film strictly honors studio and festival review embargoes, discloses press screenings when applicable, accepts no payment for coverage or scores, and keeps news dispatches strictly separated from criticism.', 'lunara-film' ); ?></p>
			</article>
			<article class="lunara-policy-card">
				<h3><?php esc_html_e( 'Spoilers & Corrections', 'lunara-film' ); ?></h3>
				<p><?php esc_html_e( 'Standard reviews avoid major plot spoilers; full-spoiler discussions carry a prominent warning above the text. Factual errors in reporting or Academy Awards records are corrected promptly and transparently.', 'lunara-film' ); ?></p>
			</article>
		</div>

		<?php if ( ! empty( $stats['reviews_feed_url'] ) ) : ?>
			<div class="lunara-press-links">
				<a class="lunara-press-link" href="<?php echo esc_url( $stats['reviews_url'] ); ?>"><?php esc_html_e( 'Browse All Reviews', 'lunara-film' ); ?></a>
				<a class="lunara-press-link" href="<?php echo esc_url( $stats['reviews_feed_url'] ); ?>"><?php esc_html_e( 'Reviews RSS Feed', 'lunara-film' ); ?></a>
				<a class="lunara-press-link" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About & Masthead', 'lunara-film' ); ?></a>
			</div>
		<?php endif; ?>
	</section>
</div>

<?php
get_footer();
