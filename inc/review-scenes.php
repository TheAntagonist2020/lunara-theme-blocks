<?php
/**
 * 5.20.0: scenes of the film in the text of its review.
 *
 * A review opened with one picture, and after it came nothing but text: nine screens of it on a phone.
 * Now a scene stands beside the words that it belongs to, with one line of the review under it
 * (Dalton, 2026-12-26: "I don't like boring text no one wants to look at that they click away").
 *
 * What an editor chose in the Image Studio of the review comes first: Context Shot, Visual Evidence and
 * Thematic Echo. The page of a review never printed those three before.
 *
 * 5.20.7: the longest Journal articles have them, too. Each scene is of a film that the text names.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The text of a review, or of a Journal article, with its scenes.
 *
 * The line under a scene stands word for word in the text, and the scene goes to the nearer end of that
 * paragraph. A line within its first or last 120 letters has its scene at the other end, because nobody
 * wants to read the same words two times in a row. Somebody may write the text anew. Then the line is
 * gone, and its scene keeps its share of the text and says nothing.
 *
 * @param string $html      What the_content() makes of the text.
 * @param int    $review_id Review or article.
 * @param string $top       The markup of the picture that the page opens with. That one does not come a second time.
 * @return string
 */
function lunara_place_review_scenes( $html, $review_id, $top = '' ) {
	static $list = null;
	$list  = $list ?? require __DIR__ . '/review-scenes-list.php';
	$parts = preg_split( '~(?<=</p>)(?!\s*</)~i', (string) $html ); // Never between a paragraph and the end of a quote.
	$many  = count( $parts ) - 1;
	$at    = array(); // The paragraph that a scene stands before => its markup.

	if ( $many < 4 ) {
		return $html;
	}
	foreach ( array( 'context_shot' => .3, 'visual_evidence' => .55, 'thematic_echo' => .8 ) as $slot => $share ) {
		$own = lunara_get_review_visual_slot_data( $review_id, $slot );
		if ( $own ) {
			$art  = $own['id'] ? lunara_calls_upload( $own['id'] ) : array();
			$art  = $art ? $art : lunara_calls_art( html_entity_decode( $own['url'], ENT_QUOTES, 'UTF-8' ) ); // Also an upload whose size nobody noted.
			$spot = max( 2, (int) round( $many * $share ) );
			$at[ isset( $at[ $spot ] ) ? $spot + 1 : $spot ] = lunara_review_scene( $art, $own['alt'], $own['caption'] ); // In a short text two of them meet.
		}
	}
	$rows  = $list[ $review_id ] ?? array();
	$words = $rows ? array_map( static function ( $part ) { return remove_accents( html_entity_decode( wp_strip_all_tags( $part ), ENT_QUOTES, 'UTF-8' ) ); }, $parts ) : array(); // A name can get its accent later than its row here.
	foreach ( $rows as $number => list( $picture, $line, $alt ) ) {
		if ( strpos( $top, strtok( $picture, ' ' ) ) ) {
			continue;
		}
		$spot = null;
		foreach ( $words as $place => $text ) {
			$before = stripos( $text, rtrim( remove_accents( $line ), '.' ) );
			if ( false !== $before ) {
				$after = strlen( $text ) - $before - strlen( remove_accents( $line ) );
				$spot  = $place + ( ( $before < $after ) === ( min( $before, $after ) < 120 ) ? 1 : 0 );
				break;
			}
		}
		if ( null === $spot ) {
			$line = '';
			$spot = (int) round( $many * ( $number + 1 ) / ( count( $rows ) + 1 ) );
		}
		$spot = min( $many - 1, max( 2, $spot ) ); // The review opens with a picture, and the Debrief below it does, too.
		if ( ! array_intersect( array( $spot - 1, $spot, $spot + 1 ), array_keys( $at ) ) ) { // Two scenes in a row hold up the text.
			$at[ $spot ] = lunara_review_scene( lunara_calls_art( ...explode( ' ', $picture ) ), $alt, $line, true );
		}
	}
	foreach ( $at as $spot => $scene ) {
		$parts[ $spot ] = $scene . ( $parts[ $spot ] ?? '' );
	}
	return implode( '', $parts );
}

/**
 * One scene, with a line in large letters below it.
 *
 * @param array<string,mixed> $art  As lunara_calls_art().
 * @param string              $alt  What the picture shows.
 * @param string              $line A line of the review, or the caption of an editor. Empty for none.
 * @param bool                $said The line stands in the text already: who hears the page hears it there.
 * @return string
 */
function lunara_review_scene( $art, $alt, $line, $said = false ) {
	return '<figure class="lunara-review-scene" style="--r:' . $art['ratio'] . '"><div class="lunara-review-scene-frame"><img class="lunara-review-visual-image" alt="' . esc_attr( $alt ) . '" loading="lazy"'
		. lunara_calls_image( $art, lunara_image_sizes_for( 'review-scene' ), array( 480, 640, 828, 960, 1180, 1440, 1920, 2360 ) ) . '></div>'
		. ( '' === $line ? '' : '<figcaption' . ( $said ? ' aria-hidden="true"' : '' ) . '>' . esc_html( $line ) . '</figcaption>' ) . '</figure>';
}
