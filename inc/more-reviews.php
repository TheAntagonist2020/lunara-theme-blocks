<?php
/**
 * More reviews: the row of posters below the Debrief of a review.
 *
 * Each review stands under its complete poster, and a line in gold says why it
 * is here: the same director, or the same year. On a phone the row slides under
 * the finger. The styles are in assets/css/lunara-review-single.css.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Why a review stands below another one.
 *
 * @param array<string,mixed> $row  The review in the row, as lunara_review_wall_row() gives it.
 * @param array<string,mixed> $here The review above the row.
 * @return string
 */
function lunara_more_reviews_reason( $row, $here ) {
	if ( function_exists( 'lunara_is_full_spoiler_review' ) && lunara_is_full_spoiler_review( $row['id'] ) ) {
		return __( 'Full spoiler review', 'lunara-film' );
	}
	if ( $row['film'] === $here['film'] && $row['year'] === $here['year'] ) {
		return __( 'The same film', 'lunara-film' );
	}
	if ( '' !== $here['director'] && $row['director'] === $here['director'] ) {
		/* translators: %s: name of a director. */
		return sprintf( __( 'Also by %s', 'lunara-film' ), $row['director'] );
	}
	if ( $here['year'] && $row['year'] === $here['year'] ) {
		/* translators: %d: year of a film. */
		return sprintf( __( 'Also from %d', 'lunara-film' ), $row['year'] );
	}

	return __( 'New on Lunara Film', 'lunara-film' );
}

/**
 * The row.
 *
 * @param WP_Post[] $reviews The reviews, in their order.
 * @param int       $post_id The review above the row.
 * @param array     $args    `title`, `kicker`, `url` of all reviews, and `spoiler`: the row waits until the reader lets spoilers in.
 * @return string Empty without a review.
 */
function lunara_render_more_reviews( $reviews, $post_id, $args = array() ) {
	$post = get_post( $post_id );
	if ( ! $post || ! $reviews ) {
		return '';
	}

	$args = wp_parse_args( $args, array( 'title' => __( 'More Lunara Film Criticism', 'lunara-film' ), 'kicker' => '', 'url' => home_url( '/reviews/' ), 'spoiler' => false ) );
	$here = lunara_review_wall_row( $post );

	ob_start();
	?>
	<section class="lunara-more-reviews<?php echo $args['spoiler'] ? ' lunara-spoiler-protected-content lunara-spoiler-protected-content--module' : ''; ?>" aria-labelledby="lunara-more-reviews-title"<?php echo $args['spoiler'] ? ' data-lunara-spoiler-protected data-lunara-spoiler-post="' . (int) $post->ID . '"' : ''; ?>>
		<div class="lunara-more-reviews-head">
			<?php if ( '' !== $args['kicker'] ) : ?>
				<p class="lunara-more-reviews-kicker"><?php echo esc_html( $args['kicker'] ); ?></p>
			<?php endif; ?>
			<h2 id="lunara-more-reviews-title"><?php echo esc_html( $args['title'] ); ?></h2>
			<a class="lunara-more-reviews-all" href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'Open Reviews', 'lunara-film' ); ?></a>
		</div>
		<ul class="lunara-more-reviews-row" role="list">
			<?php foreach ( $reviews as $review ) : ?>
				<?php
				$GLOBALS['post'] = $review; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The framing that an editor saved for a picture is the one of the current post.

				$row     = lunara_review_wall_row( $review );
				$classes = array( 'class' => 'lunara-review-grid-poster--related', 'loading' => 'lazy', 'decoding' => 'async' );
				$picture = lunara_get_review_card_image_data( $row['id'], 'lunara-review-card', $classes );
				if ( empty( $picture['html'] ) && '' !== $row['poster'] ) {
					$picture = lunara_get_review_remote_image_markup( $row['poster'], $classes + array( 'alt' => $row['film'] ), lunara_get_review_image_profile( $classes['class'] ) );
				}
				?>
				<li>
					<a class="lunara-more-reviews-card" href="<?php echo esc_url( get_permalink( $review ) ); ?>">
						<?php if ( ! empty( $picture['html'] ) ) : ?>
							<span class="lunara-more-reviews-poster" aria-hidden="true"><?php echo $picture['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php endif; ?>
						<span class="lunara-more-reviews-reason"><?php echo esc_html( lunara_more_reviews_reason( $row, $here ) ); ?></span>
						<h3 class="lunara-more-reviews-film"><?php echo esc_html( $row['film'] ); ?></h3>
						<?php if ( '' !== $row['take'] ) : ?>
							<span class="lunara-more-reviews-take"><?php echo esc_html( $row['take'] ); ?></span>
						<?php endif; ?>
						<?php echo $row['score'] ? wp_kses_post( lunara_render_stars( $row['score'] ) ) : ''; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

	return trim( ob_get_clean() );
}
