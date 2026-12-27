<?php
/**
 * The films of each score, for the scale on the editorial policy (lunara_render_scale()).
 *
 * They stand in one file, which a scheduled event writes after each build of the Review Wall. So a new review, a new score
 * and a new poster come here by themselves, and a visitor waits for nothing. The page takes the names from that file. The
 * script takes the posters and the stills from it, when a reader comes near the scale.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_SCALE_OPTION = 'lunara_scale';

/** Raise this when the file changes shape: it is then written again. Its name starts with it. */
const LUNARA_SCALE_FORMAT = 'films1';

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_scale_folder() {
	$uploads = wp_get_upload_dir();
	return empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ? array( $uploads['basedir'] . '/lunara-scale', set_url_scheme( $uploads['baseurl'] . '/lunara-scale' ) ) : array( '', '' );
}

/** @return string The name of the file that visitors get, '' before the first one. */
function lunara_scale_file() {
	$file = (string) get_option( LUNARA_SCALE_OPTION );
	return 0 === strpos( $file, LUNARA_SCALE_FORMAT . '-' ) ? $file : '';
}

/** Write the file. It runs after the Wall, whose event every change of a review plans. */
function lunara_scale_build() {
	list( $folder ) = lunara_scale_folder();
	$films          = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_scale_films() : array();
	$file           = $films ? lunara_review_wall_write( $folder, LUNARA_SCALE_FORMAT, 'json', (string) wp_json_encode( array( 'films' => $films ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) : '';
	if ( '' === $file ) {
		return; // The last file stays until a new one works.
	}
	$before = lunara_scale_file();
	update_option( LUNARA_SCALE_OPTION, $file, false );
	foreach ( (array) glob( $folder . '/*.json' ) as $old ) {
		if ( basename( $old ) === $before && $before !== $file ) {
			touch( $old ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a page in a cache asks for it for some days. The week starts now.
		} elseif ( basename( $old ) !== $file && filemtime( $old ) < time() - WEEK_IN_SECONDS ) {
			wp_delete_file( $old );
		}
	}
}
add_action( LUNARA_REVIEW_WALL_EVENT, 'lunara_scale_build', 20 );

/** The first file, and a new one after its shape changed. */
function lunara_scale_ensure() {
	if ( '' === lunara_scale_file() && ! get_transient( 'lunara_scale_asked' ) ) {
		set_transient( 'lunara_scale_asked', 1, HOUR_IN_SECONDS );
		lunara_review_wall_schedule( 0 );
	}
}
add_action( 'init', 'lunara_scale_ensure', 111 );

/**
 * Every film that has a score, newest first. A film with 2 reviews and one score stands there one time, with the review that
 * keeps the end of the film to itself.
 *
 * @return array<int,array<string,mixed>>
 */
function lunara_scale_films() {
	$rows = array();
	foreach ( lunara_review_wall_rows() as $row ) {
		$key = $row['key'] . ' ' . $row['score'];
		if ( $row['score'] && ( ! isset( $rows[ $key ] ) || lunara_is_full_spoiler_review( $rows[ $key ]['id'] ) ) ) {
			$rows[ $key ] = $row;
		}
	}
	return array_map( 'lunara_scale_film', array_values( $rows ) );
}

/**
 * What the file says about one film.
 *
 * @param array<string,mixed> $row lunara_review_wall_row().
 * @return array<string,mixed> `still` is an address with a `w=` that the script changes, up to `wide` pixels.
 */
function lunara_scale_film( $row ) {
	$still = lunara_headline_still( $row['id'] );
	$sized = $still ? html_entity_decode( lunara_image_cdn_width_url( $still['src'], min( 1080, $still['width'] ? $still['width'] : 1080 ) ), ENT_QUOTES, 'UTF-8' ) : '';
	return array(
		'tt'     => $row['key'],
		'film'   => $row['film'],
		'year'   => $row['year'],
		'score'  => $row['score'],
		'url'    => $row['url'],
		'poster' => '' === $row['poster'] ? '' : lunara_review_wall_poster( $row['poster'], 342, 'w342' ),
	) + ( $still ? array(
		'still' => '' !== $sized ? $sized : $still['src'],
		'wide'  => '' !== $sized ? $still['width'] : 0,
		'r'     => $still['ratio'],
		'x'     => $still['x'],
		'y'     => $still['y'],
	) : array() );
}

/** @return array<int,array<string,mixed>> The films of that file, newest first. Empty before the first one. */
function lunara_scale_list() {
	static $films = null;
	if ( null === $films ) {
		$file  = lunara_scale_file();
		$path  = lunara_scale_folder()[0] . '/' . $file;
		$films = '' !== $file && is_file( $path ) ? json_decode( (string) file_get_contents( $path ), true )['films'] ?? array() : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of this site.
	}
	return $films;
}

/** @return string The address of that file for the script, '' before the first one. */
function lunara_scale_url() {
	return lunara_scale_list() ? lunara_scale_folder()[1] . '/' . lunara_scale_file() : '';
}

/** @return array<string,array<int,array<string,mixed>>> Score => its films. Without a file nobody knows how many films a score has, and the list is empty. */
function lunara_scale_by_score() {
	$scores = array();
	foreach ( lunara_scale_list() as $film ) {
		$scores[ number_format( (float) $film['score'], 1, '.', '' ) ][] = $film;
	}
	return $scores;
}
