<?php
/**
 * Where an editor chooses the still of a scene: the button "Film scene" for marked words, and the picture fields of the
 * sections (inc/page-blocks.php).
 *
 * Both open the same small window (assets/js/lunara-scenes-editor.js): look for a film, choose one of its stills, and choose
 * the point that stays in view. The result is one text, which lunara_scene() reads.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The narrowest still that the window offers. A smaller one is not sharp on a large screen. */
const LUNARA_SCENES_SMALLEST = 1280;

/** Only somebody who can change pages asks TMDB through this site. */
function lunara_scenes_routes() {
	$may = static function () {
		return current_user_can( 'edit_pages' );
	};
	register_rest_route(
		'lunara/v1',
		'/scene-films',
		array(
			'methods'             => 'GET',
			'callback'            => 'lunara_scenes_search',
			'permission_callback' => $may,
			'args'                => array( 'search' => array( 'type' => 'string', 'required' => true, 'minLength' => 2, 'maxLength' => 100 ) ),
		)
	);
	register_rest_route(
		'lunara/v1',
		'/scene-films/(?P<film>(?:movie|tv)/\d+)',
		array(
			'methods'             => 'GET',
			'callback'            => 'lunara_scenes_stills',
			'permission_callback' => $may,
		)
	);
}
add_action( 'rest_api_init', 'lunara_scenes_routes' );

/** @return WP_Error What the window says when TMDB does not answer. */
function lunara_scenes_no_answer() {
	return new WP_Error( 'lunara_scenes_no_answer', __( 'The film database does not answer now. Try again in a minute.', 'lunara-film' ), array( 'status' => 502 ) );
}

/**
 * The films with these words in their title.
 *
 * @param WP_REST_Request $request `search`.
 * @return array<int,array<string,mixed>>|WP_Error `id` is the place of the film at TMDB. A film without any still is left out.
 */
function lunara_scenes_search( $request ) {
	$found = lunara_film_facts_get( 'search/multi', array( 'query' => sanitize_text_field( $request['search'] ) ) );
	if ( null === $found ) {
		return lunara_scenes_no_answer();
	}
	$films = array();
	foreach ( (array) ( $found['results'] ?? array() ) as $film ) {
		if ( in_array( $film['media_type'] ?? '', array( 'movie', 'tv' ), true ) && ! empty( $film['backdrop_path'] ) ) {
			$films[] = array( 'id' => $film['media_type'] . '/' . (int) $film['id'], 'poster' => (string) ( $film['poster_path'] ?? '' ) ) + lunara_scenes_film_name( $film );
		}
	}
	return array_slice( $films, 0, 10 );
}

/** @return array{film:string,year:int} The title and the year of a film or a series, as TMDB gives them. */
function lunara_scenes_film_name( $film ) {
	return array(
		'film' => (string) ( $film['title'] ?? $film['name'] ?? '' ),
		'year' => (int) substr( (string) ( $film['release_date'] ?? $film['first_air_date'] ?? '' ), 0, 4 ),
	);
}

/**
 * The stills of one film, those that readers of TMDB like most first. None of them has letters in it.
 *
 * @param WP_REST_Request $request `film`, as lunara_scenes_search() gives it.
 * @return array<string,mixed>|WP_Error The number at IMDb under `tt`, title, year, and `stills`: path, width and height of each.
 */
function lunara_scenes_stills( $request ) {
	$film = lunara_film_facts_get( $request['film'], array( 'append_to_response' => 'images,external_ids', 'include_image_language' => 'null' ) );
	if ( ! $film ) {
		return lunara_scenes_no_answer();
	}
	$stills = array();
	foreach ( (array) ( $film['images']['backdrops'] ?? array() ) as $still ) {
		if ( (int) ( $still['width'] ?? 0 ) >= LUNARA_SCENES_SMALLEST && preg_match( '~^/[\w-]+\.\w+$~', (string) ( $still['file_path'] ?? '' ) ) ) {
			$stills[] = array( $still['file_path'], (int) $still['width'], (int) $still['height'] );
		}
	}
	$tt = (string) ( $film['external_ids']['imdb_id'] ?? '' );
	return array( 'tt' => preg_match( '/^tt\d{6,10}$/', $tt ) ? $tt : '-', 'stills' => array_slice( $stills, 0, 60 ) ) + lunara_scenes_film_name( $film );
}

/** The script of the window. The page blocks need it for their picture fields. */
function lunara_scenes_register_editor() {
	$asset = lunara_resolve_theme_asset( 'assets/js/lunara-scenes-editor.js' );
	if ( ! empty( $asset['path'] ) ) {
		wp_register_script(
			'lunara-scenes-editor',
			$asset['uri'],
			array( 'wp-api-fetch', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-rich-text', 'wp-url' ),
			lunara_theme_asset_version( $asset['path'] ),
			true
		);
	}
}
add_action( 'init', 'lunara_scenes_register_editor', 101 );

/** The style of the window, and the button on the pages that can show scenes. An article or a review keeps its own pictures. */
function lunara_scenes_enqueue_editor() {
	$asset = lunara_resolve_theme_asset( 'assets/css/lunara-scenes-editor.css' );
	if ( ! empty( $asset['uri'] ) ) {
		wp_enqueue_style( 'lunara-scenes-editor', $asset['uri'], array( 'wp-components' ), lunara_theme_asset_version( $asset['path'] ) );
	}
	$post = get_post();
	if ( $post instanceof WP_Post && '' !== lunara_page_canvas_kind( $post->ID ) ) {
		wp_add_inline_script( 'lunara-scenes-editor', 'window.LunaraScenesOnPage = true;', 'before' );
	}
}
add_action( 'enqueue_block_editor_assets', 'lunara_scenes_enqueue_editor', 24 );
