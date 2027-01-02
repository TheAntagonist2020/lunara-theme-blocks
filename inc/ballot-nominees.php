<?php
/**
 * The nominees of the Oscars plugin take the place of the names in ballot-2027.php (5.23.0).
 *
 * The editor publishes the list of the Academy one time, on the Oscar Desk. From then on the
 * ballot, the wall of the predictions, the desk and Oscar night read the same names as the
 * Oscars ledger. Without the plugin, or before the list is there, the file stays as it is.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The races of a film. In each other race a person or a song stands with the film. */
const LUNARA_BALLOT_FILM_RACES = array( 'best-picture', 'best-makeup-and-hairstyling', 'best-visual-effects', 'best-sound', 'best-international-feature', 'best-animated-feature', 'best-documentary-feature', 'best-animated-short', 'best-documentary-short', 'best-live-action-short' );

/**
 * @param array<string,mixed> $file The file of this year.
 * @return array<string,mixed> The same, with the nominees when the ledger has them.
 */
function lunara_ballot_nominees( $file ) {
	$live = class_exists( 'AAT_Nominees' ) ? AAT_Nominees::live() : null;
	if ( ! $live || LUNARA_BALLOT_YEAR !== $live['year'] + 1 ) { // The films of 2026 have their night in 2027.
		return $file;
	}
	$keys  = array_flip( array_filter( array_map( static function ( $film ) { return $film[1]; }, $file['films'] ) ) );
	$races = array();
	foreach ( $live['races'] as $slug => $rows ) {
		foreach ( $rows as $row ) {
			$key = $keys[ $row['tt'] ] ?? ( '' !== $row['tt'] ? $row['tt'] : 'film-' . sanitize_title( $row['film'] ) );
			if ( ! isset( $file['films'][ $key ] ) ) {
				$file['films'][ $key ] = array( $row['film'], $row['tt'], $row['poster'] );
			}
			$names   = $row['people'];
			$last    = array_pop( $names );
			$who     = '' !== $row['song'] ? '“' . $row['song'] . '”' : ( $names ? implode( ', ', $names ) . ' and ' : '' ) . $last;
			$races[ $slug ][] = in_array( $slug, LUNARA_BALLOT_FILM_RACES, true ) ? $key : array( $key, $who );
		}
	}
	$races = array_replace( array_intersect_key( $file['races'], $races ), $races ); // In the order of the file, and then the races that it does not have.
	$words = array_map( static function ( $rows ) use ( $file ) { return array_map( static function ( $row ) use ( $file ) { return lunara_ballot_plain( $file['films'][ ( (array) $row )[0] ][0] . ' ' . ( ( (array) $row )[1] ?? '' ) ); }, $rows ); }, $races );
	return array(
		// A ballot that a reader sent holds the places of the names. So a list with other places has another letter, from "b" to "z".
		'letter'   => chr( 98 + crc32( (string) wp_json_encode( $words ) ) % 25 ),
		'nominees' => true,
		'races'    => $races,
	) + $file;
}
add_filter( 'lunara_ballot_file', 'lunara_ballot_nominees' );
