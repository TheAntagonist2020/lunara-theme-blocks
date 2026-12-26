<?php
/**
 * A picture for each result of the search (5.17.0): the still of a review or of an article, the
 * poster of a film, and the portrait of a person. A person without a portrait, and a company,
 * have the poster of one of their films, and the result names that film. A page of the site has
 * no picture. The quick search of the header has the same pictures, small.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The picture of one result.
 *
 * @param string $key `post:` with the number of a post, or `title:`, `name:` or `company:` with an IMDb number.
 * @return array<string,mixed> lunara_calls_art(), with `shape` (`still` or `poster`), and `film` for the title of a film
 *                             whose poster stands for somebody else. Empty without a picture.
 */
function lunara_search_picture( $key ) {
	list( $kind, $id ) = explode( ':', $key . ':' );

	$type = 'post' === $kind ? get_post_type( (int) $id ) : 'ledger';
	if ( 'review' === $type || 'journal' === $type || 'post' === $type ) {
		$art = 'review' === $type ? lunara_headline_still( (int) $id ) : lunara_headline_art( (int) $id );
		return $art ? $art + array( 'shape' => 'still', 'film' => '' ) : array();
	}
	if ( 'page' === $type ) {
		return array();
	}
	$upload = 'ledger' === $type ? 0 : (int) get_post_thumbnail_id( (int) $id );
	$number = 'ledger' === $type ? $id : (string) get_post_meta( (int) $id, '_lunara_entity_id', true );
	$media  = ! $upload && is_callable( array( 'AAT_Ledger_Media', 'shown' ) ) ? AAT_Ledger_Media::shown( $number ) : array( 'attachment' => $upload );
	$art    = empty( $media['attachment'] ) ? lunara_calls_art( $media['url'] ?? '', 0, 0, .667 ) : lunara_calls_upload( $media['attachment'] );
	return $art ? $art + array(
		'shape' => 'poster',
		'film'  => empty( $media['film'] ) ? '' : (string) Academy_Awards_Table::get_instance()->lookup_title_label( $media['film'] ),
	) : array();
}

/** @return string That picture in its frame. The result says its name, so the picture says nothing more. */
function lunara_search_picture_markup( $picture ) {
	$slot   = 'search-' . $picture['shape'];
	$widths = 'poster' === $picture['shape'] ? array( 112, 224, 336 ) : array( 160, 240, 360, 480, 640, 840 );
	return '<div class="lunara-search-picture"><img alt="" loading="lazy"' . lunara_calls_image( $picture, lunara_image_sizes_for( $slot ), $widths ) . '></div>';
}

/**
 * The same picture for one line of the quick search (inc/live-search.php). Such a line is too small to say which film is
 * on a poster, so somebody without a portrait has no picture there.
 *
 * @param string $key `post:` with the number of a post, or the address of a page of the Oscars Ledger.
 * @return array{src:string,shape:string,at:string}|array{}
 */
function lunara_search_thumb( $key ) {
	$key     = preg_match( '#/oscars/(title|name|company)/(\w+)/#', $key, $page ) ? "{$page[1]}:{$page[2]}" : $key;
	$picture = preg_match( '/^(post|title|name|company):/', $key ) ? lunara_search_picture( $key ) : array();
	if ( ! $picture || '' !== $picture['film'] ) {
		return array();
	}
	$small = lunara_image_cdn_width_url( $picture['src'], 'poster' === $picture['shape'] ? 120 : 240 );
	return array(
		'src'   => '' !== $small ? html_entity_decode( $small, ENT_QUOTES, 'UTF-8' ) : $picture['src'],
		'shape' => $picture['shape'],
		'at'    => 100 * $picture['x'] . '% ' . 100 * $picture['y'] . '%',
	);
}

/** Print the stylesheet of the results after the theme's own rules. */
function lunara_search_pictures_head() {
	if ( is_search() ) {
		lunara_print_cacheable_stylesheet( 'lunara-search-pictures', 'assets/css/lunara-search-pictures.css' );
	}
}
add_action( 'wp_head', 'lunara_search_pictures_head', 1011 );
