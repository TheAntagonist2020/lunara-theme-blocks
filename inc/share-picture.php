<?php
/**
 * 5.15.0: the picture of a page that somebody shares.
 *
 * A page without a picture of its own showed the logo of the site in a message. Now it shows a
 * film: the one that the page is about or that leads its list, else the newest review.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The still of the first of these reviews whose film has one, on 1200 by 630 pixels. Where none
 * has one, the poster of the first review stands whole on black.
 *
 * @param WP_Post[] $reviews Reviews.
 * @return array{src?:string,alt?:string}
 */
function lunara_share_review_still( $reviews ) {
	$upright = array();
	foreach ( $reviews as $review ) {
		$still = lunara_debrief_stage_still( lunara_review_wall_key( $review->ID ), $review->ID )['src'] ?? '';
		$src   = lunara_image_cdn_crop_url( '' !== $still ? $still : lunara_get_review_social_image_url( $review->ID ), 1200, 630 );
		if ( '' === $src ) {
			continue;
		}
		$card = array( 'src' => '' !== $still ? $src : str_replace( 'resize=', 'lb=', $src ), 'alt' => wp_strip_all_tags( get_the_title( $review ) ) );
		if ( '' !== $still ) {
			return $card;
		}
		$upright = $upright ? $upright : $card;
	}
	return $upright;
}

/** @return array<string,mixed> The still that opens a page with film scenes: the one beside its title, else the first one in its words. */
function lunara_share_scene( $page ) {
	$title = preg_match( '#<!-- wp:lunara/(?:about-hero|policy-header) (\{.*?\}) /-->#', $page->post_content, $block ) ? (array) json_decode( $block[1], true ) : array();
	preg_match_all( '/\bdata-scene="([^"]+)"/', $page->post_content, $marks );
	$own = LUNARA_SCENES_OWN[ lunara_page_canvas_kind( $page->ID ) ][0] ?? ''; // Until an editor chooses another one.
	foreach ( array_merge( array( $title['film1'] ?? '', $own ), array_map( 'html_entity_decode', $marks[1] ) ) as $says ) {
		$scene = lunara_scene( $says );
		if ( ! empty( $scene['src'] ) ) {
			return $scene;
		}
	}
	return array();
}

/**
 * The picture for the open page.
 *
 * @return array{src?:string,alt?:string} Empty on a page that speaks for itself. No other film stands for a review, an
 *                                        article, a call, or a film or a person whom nobody has a picture of.
 */
function lunara_share_picture() {
	if ( is_404() || lunara_calls_share_picture() || lunara_stories_share_picture() ) {
		return array();
	}
	if ( is_singular( 'review' ) ) { // The scene from the top of its page. A message cuts a strip out of an upright poster.
		return lunara_share_review_still( array( get_queried_object() ) );
	}
	$dossier = is_singular( array( 'movie', 'person' ) );
	if ( is_singular() && ! is_page() && ! $dossier ) {
		return array();
	}
	$posts   = is_singular() ? array( get_queried_object() ) : $GLOBALS['wp_query']->posts;
	$picture = array();
	if ( class_exists( 'AAT_Share' ) ) {
		$picture = lunara_is_oscars_portal_route() || is_page( 'awards-tracker' ) ? AAT_Share::latest() : AAT_Share::picture();
		if ( ! $picture && ( $dossier || is_post_type_archive( array( 'movie', 'person' ) ) ) ) {
			foreach ( $posts as $post ) {
				$picture = $picture ? $picture : AAT_Share::card( (string) get_post_meta( $post->ID, '_lunara_entity_id', true ) );
			}
		}
	}
	if ( $picture || $dossier || '' !== (string) get_query_var( 'aat_entity_id' ) || ( is_page() && has_post_thumbnail() ) ) {
		return $picture;
	}
	$scene = is_page() ? lunara_share_scene( $posts[0] ) : array();
	if ( $scene ) {
		return array( 'src' => lunara_image_cdn_crop_url( $scene['src'], 1200, 630 ), 'alt' => $scene['film'] );
	}
	$listed = array_filter( (array) $posts, static fn( $post ) => 'review' === $post->post_type );
	return lunara_share_review_still( $listed ? $listed : get_posts( array( 'post_type' => 'review', 'numberposts' => 5 ) ) );
}

/**
 * Such a page in a message: that picture in place of the logo. Home also has its title there.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_share_tags( $tags ) {
	if ( ! is_array( $tags ) ) {
		return $tags;
	}
	if ( is_front_page() ) {
		$tags['og:title']           = lunara_front_page_document_title( '' ); // Jetpack had the address of the page.
		$tags['twitter:text:title'] = $tags['og:title'];
	}
	$picture = lunara_share_picture();
	if ( $picture ) {
		unset( $tags['og:image:secure_url'] ); // Jetpack names a picture two times.
		$tags = array_merge(
			$tags,
			array(
				'og:image'          => $picture['src'],
				'og:image:width'    => 1200,
				'og:image:height'   => 630,
				'og:image:alt'      => $picture['alt'],
				'twitter:card'      => 'summary_large_image',
				'twitter:image'     => $picture['src'],
				'twitter:image:alt' => $picture['alt'],
			)
		);
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_share_tags', 15 ); // After Jetpack, and before a page with its own words (20).
