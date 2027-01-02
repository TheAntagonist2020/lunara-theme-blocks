<?php
/**
 * The Oscar Desk (5.23.0): every Oscar prediction on one screen.
 *
 * The screen stands first under Oscar Picks and is made for a phone. It shows all races
 * of the show. A race opens on the posters of its names: one tap makes a name the pick,
 * and a contender comes or goes the same way. The film and the people of a new name come
 * from TMDB with their numbers, their poster and their stills, so nobody types them.
 *
 * It writes the Oscar Picks that the site reads anyway (inc/oscar-picks.php). The wall,
 * the page of each pick and the ballot follow without a second step. A pick that comes
 * off the wall is a draft after that, with its text and its picture. Nothing is deleted.
 *
 * The order on the screen is the `menu_order` of the picks, and lunara_oscar_pick_turn()
 * reads it. The names of a race come from lunara_ballot_file(), so the nominees arrive
 * here by themselves. When the show begins, the picks stay as they are.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_OSCAR_DESK       = 'lunara-oscar-desk';
const LUNARA_OSCAR_DESK_ROUTE = 'lunara/v1/oscar-desk';

/** The narrowest still that the desk offers: a picture of this size fills the page of a pick (LUNARA_CALLS_WIDE). */
const LUNARA_OSCAR_DESK_STILL = 1280;

/**
 * The races of the Oscars, in the order of the ballot.
 *
 * @return array<string,array{0:string,1:string,2?:string}> Term => its name, what its card says in large letters ("film", "person"
 *                                                       or "song"), and the work at TMDB of the people who stand for it.
 */
function lunara_oscar_desk_races() {
	return array(
		'best-picture'                => array( 'Best Picture', 'film' ),
		'best-director'               => array( 'Best Director', 'person', '/^Director$/' ),
		'best-actor'                  => array( 'Best Actor', 'person', 'cast' ),
		'best-actress'                => array( 'Best Actress', 'person', 'cast' ),
		'best-supporting-actor'       => array( 'Best Supporting Actor', 'person', 'cast' ),
		'best-supporting-actress'     => array( 'Best Supporting Actress', 'person', 'cast' ),
		'best-original-screenplay'    => array( 'Best Original Screenplay', 'person', '/^(?:Screenplay|Writer|Author)$/' ),
		'best-adapted-screenplay'     => array( 'Best Adapted Screenplay', 'person', '/^(?:Screenplay|Writer)$/' ),
		'best-cinematography'         => array( 'Best Cinematography', 'person', '/^Director of Photography$/' ),
		'best-editing'                => array( 'Best Editing', 'person', '/^Editor$/' ),
		'best-original-score'         => array( 'Best Original Score', 'person', '/^Original Music Composer$/' ),
		'best-casting'                => array( 'Best Casting', 'person', '/^Casting(?: Director)?$/' ),
		'best-production-design'      => array( 'Best Production Design', 'person', '/^(?:Production Design|Set Decoration)$/' ),
		'best-costume-design'         => array( 'Best Costume Design', 'person', '/^Costume Design$/' ),
		'best-makeup-and-hairstyling' => array( 'Best Makeup and Hairstyling', 'film' ),
		'best-visual-effects'         => array( 'Best Visual Effects', 'film' ),
		'best-sound'                  => array( 'Best Sound', 'film' ),
		'best-original-song'          => array( 'Best Original Song', 'song' ),
		'best-international-feature'  => array( 'Best International Feature', 'film' ),
		'best-animated-feature'       => array( 'Best Animated Feature', 'film' ),
		'best-documentary-feature'    => array( 'Best Documentary Feature', 'film' ),
		'best-animated-short'         => array( 'Best Animated Short', 'film' ),
		'best-documentary-short'      => array( 'Best Documentary Short', 'film' ),
		'best-live-action-short'      => array( 'Best Live Action Short', 'film' ),
	);
}

/* -------------------------------------------------------- What the site has ---- */

/**
 * The picks of this show, as the wall and the ballot order them.
 *
 * @param string $slug One race, '' for all.
 * @return array<string,array{on:WP_Post[],off:WP_Post[]}> Race => the picks on the wall, and the drafts.
 */
function lunara_oscar_desk_posts( $slug = '' ) {
	$strength = array_flip( array( 'won', 'front_runner', 'predicted', 'contender', 'watchlist', 'lost' ) );
	$posts    = get_posts(
		array(
			'post_type'        => LUNARA_CALLS_TYPE,
			'post_status'      => array( 'publish', 'draft' ),
			'has_password'     => false,
			'numberposts'      => 500,
			'suppress_filters' => false,
			'meta_key'         => '_lunara_pick_ceremony_year', // phpcs:ignore WordPress.DB.SlowDBQuery -- a screen for editors.
			'meta_value'       => LUNARA_BALLOT_YEAR, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$races    = array();
	foreach ( $posts as $post ) {
		$terms = get_the_terms( $post->ID, LUNARA_CALLS_RACE );
		$race  = $terms && ! is_wp_error( $terms ) ? $terms[0]->slug : '';
		if ( '' !== $race && ( '' === $slug || $slug === $race ) ) {
			$races[ $race ][ 'publish' === $post->post_status ? 'on' : 'off' ][] = $post;
		}
	}
	$place = static function ( $post ) use ( $strength ) {
		return array( lunara_oscar_pick_turn( $post ), $strength[ lunara_oscar_desk_sure( $post->ID ) ] ?? count( $strength ) );
	};
	foreach ( $races as $race => $lists ) {
		$races[ $race ] = array();
		foreach ( array( 'on', 'off' ) as $list ) {
			$sorted = $lists[ $list ] ?? array();
			usort( $sorted, static function ( $a, $b ) use ( $place ) { return array( $place( $a ), $b->post_date, $a->ID ) <=> array( $place( $b ), $a->post_date, $b->ID ); } );
			$races[ $race ][ $list ] = $sorted;
		}
	}
	return $races;
}

/** @return string How sure a pick is. A decided one keeps what it was before the show. */
function lunara_oscar_desk_sure( $id ) {
	$before = (string) get_post_meta( $id, '_lunara_pick_status_before', true );
	return '' !== $before ? $before : (string) get_post_meta( $id, '_lunara_pick_status', true );
}

/**
 * The text of a pick for a plain field.
 *
 * @param string $content What the post holds.
 * @return string|null Paragraphs with an empty line between them. Null when the text has links, headings or pictures: the
 *                     field would lose them.
 */
function lunara_oscar_desk_text( $content ) {
	$text = preg_replace( array( '/<!--.*?-->/s', '#</p>\s*<p[^>]*>#i', '#</?p[^>]*>#i', '#<br\s*/?>\n?#i' ), array( '', "\n\n", '', "\n" ), (string) $content );
	$text = trim( (string) preg_replace( '/\n\s*\n\s*/', "\n\n", str_replace( "\r", '', $text ) ) );
	return preg_match( '/<[a-z]/i', $text ) ? null : html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/** @return string The same text as blocks. Its apostrophes stay letters: as code they came out wrong on the wall (5.13.2). */
function lunara_oscar_desk_blocks( $text ) {
	$paragraphs = array_filter( array_map( 'trim', preg_split( '/\n\s*\n/', str_replace( "\r", '', $text ) ) ), 'strlen' );
	return implode( "\n\n", array_map( static function ( $words ) { return "<!-- wp:paragraph -->\n<p>" . str_replace( "\n", '<br>', htmlspecialchars( $words, ENT_NOQUOTES, 'UTF-8' ) ) . "</p>\n<!-- /wp:paragraph -->"; }, $paragraphs ) );
}

/** @return string The address of a picture at TMDB, '' without one. */
function lunara_oscar_desk_image( $path, $width ) {
	return preg_match( '#^/[\w-]+\.(?:jpe?g|png|webp)$#', (string) $path ) ? 'https://image.tmdb.org/t/p/' . $width . $path : '';
}

/** @return string The small poster of a film, '' without one. It is the one that the ballot shows. */
function lunara_oscar_desk_poster( $tt ) {
	if ( '' === $tt ) {
		return '';
	}
	$seen   = get_option( LUNARA_BALLOT_STILLS );
	$poster = lunara_ballot_own_poster( $tt );
	$poster = $poster ? $poster : ( $seen['posters'][ $tt ] ?? array_column( lunara_ballot_file()['films'], 2, 1 )[ $tt ] ?? '' );
	return is_array( $poster ) ? $poster[0] : lunara_oscar_desk_image( $poster, 'w342' );
}

/**
 * A pick, as the screen shows it.
 *
 * @param WP_Post                         $post  The pick.
 * @param array<int,array<string,string>> $names The names of its race.
 * @param bool                            $named Whether the nominees are out.
 * @return array<string,mixed>
 */
function lunara_oscar_desk_pick( $post, $names, $named ) {
	$call    = lunara_call_of_post( $post );
	$film    = lunara_calls_film( $call );
	$own     = get_post_thumbnail_id( $post );
	$picture = $own ? (string) wp_get_attachment_image_url( $own, 'medium_large' ) : lunara_oscar_desk_image( lunara_ballot_path( lunara_calls_film_art( $film )['still']['src'] ?? '' ), 'w780' );
	$text    = lunara_oscar_desk_text( $post->post_content );
	return array(
		'id'        => $post->ID,
		'film'      => '' !== $call['film'] ? $call['film'] : html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'tt'        => $film['tt'],
		'person'    => $call['person'],
		'nm'        => (string) get_post_meta( $post->ID, '_lunara_pick_person_id', true ),
		'poster'    => lunara_oscar_desk_poster( $film['tt'] ),
		'sure'      => lunara_oscar_desk_sure( $post->ID ),
		'text'      => (string) $text,
		'long'      => null === $text,
		'picture'   => '' !== $picture ? array( 'id' => (int) $own, 'src' => $picture ) : null,
		'url'       => $call['url'],
		'edit'      => (string) get_edit_post_link( $post->ID, 'raw' ),
		'nominated' => $named ? lunara_ballot_place( array( 'tt' => $film['tt'] ) + $call, $names ) >= 0 : null,
	);
}

/** @return string Changes with each change of the picks and the drafts of a race, so that an old screen does not write over a newer one. */
function lunara_oscar_desk_stamp( $lists ) {
	return md5( implode( ' ', array_map( static function ( $post ) { return $post->ID . ':' . $post->post_status . ':' . $post->post_modified_gmt . ':' . $post->menu_order . ':' . lunara_oscar_desk_sure( $post->ID ); }, array_merge( $lists['on'] ?? array(), $lists['off'] ?? array() ) ) ) );
}

/**
 * A phone can lose the answer of a save. Then the same save comes again, with the old stamp.
 *
 * @param WP_Post[]                      $posts The picks as they are.
 * @param array<int,array<string,mixed>> $calls What the screen sent, lunara_oscar_desk_clean().
 * @return array<int,array<string,mixed>>|null The same with the IDs of the picks. Null when the site has other ones.
 */
function lunara_oscar_desk_again( $posts, $calls ) {
	if ( count( $posts ) !== count( $calls ) ) {
		return null;
	}
	foreach ( $posts as $n => $post ) {
		$call = $calls[ $n ];
		$has  = lunara_call_of_post( $post );
		$text = lunara_oscar_desk_text( $post->post_content );
		$told = $call['long'] || null === $text || lunara_oscar_desk_text( lunara_oscar_desk_blocks( $call['text'] ) ) === $text;
		if ( ! $told || ( $call['id'] && $call['id'] !== $post->ID ) || $call['film'] !== $has['film'] || $call['person'] !== $has['person'] || ( '' !== $call['sure'] && $call['sure'] !== lunara_oscar_desk_sure( $post->ID ) ) ) {
			return null;
		}
		$calls[ $n ]['id'] = $post->ID;
	}
	return $calls;
}

/**
 * One race, or all, with the names that can win and the picks.
 *
 * @param string $only One race, '' for all.
 * @return array<int,array<string,mixed>>
 */
function lunara_oscar_desk_state( $only = '' ) {
	$file  = lunara_ballot_file();
	$posts = lunara_oscar_desk_posts( $only );
	$races = array();
	foreach ( lunara_oscar_desk_races() as $slug => $race ) {
		if ( '' !== $only && $only !== $slug ) {
			continue;
		}
		$rows    = $file['races'][ $slug ] ?? array();
		$named   = ! empty( $file['nominees'] ) && $rows;
		$names   = array_map( static function ( $row ) use ( $file ) { return lunara_ballot_name( $file['films'][ ( (array) $row )[0] ], ( (array) $row )[1] ?? '' ); }, $rows );
		$pick    = static function ( $post ) use ( $names, $named ) { return lunara_oscar_desk_pick( $post, $names, $named ); };
		$races[] = array(
			'slug'     => $slug,
			'name'     => $race[0],
			'short'    => (string) preg_replace( '/^Best /', '', $race[0] ),
			'of'       => $race[1],
			'nominees' => (bool) $named,
			'names'    => array_map( static function ( $name ) { return array( 'film' => $name['film'], 'tt' => $name['tt'], 'person' => $name['person'], 'poster' => lunara_oscar_desk_poster( $name['tt'] ) ); }, $names ),
			'calls'    => array_map( $pick, $posts[ $slug ]['on'] ?? array() ),
			'off'      => array_map( $pick, $posts[ $slug ]['off'] ?? array() ),
			'stamp'    => lunara_oscar_desk_stamp( $posts[ $slug ] ?? array() ),
		);
	}
	return $races;
}

/* -------------------------------------------------------- Films and people ---- */

/** @return bool Whether a film of this year can be at this show. An unknown day counts as yes. */
function lunara_oscar_desk_can_win( $day ) {
	$year = (int) substr( (string) $day, 0, 4 );
	return 0 === $year || ( $year >= LUNARA_BALLOT_YEAR - 2 && $year <= LUNARA_BALLOT_YEAR );
}

/** @return array<string,mixed> A film of TMDB, as the screen shows it. */
function lunara_oscar_desk_found( $film ) {
	return array(
		'film'   => (string) ( $film['title'] ?? '' ),
		'tm'     => (int) $film['id'],
		'tt'     => '',
		'person' => '',
		'year'   => (int) substr( (string) ( $film['release_date'] ?? '' ), 0, 4 ),
		'poster' => lunara_oscar_desk_image( $film['poster_path'] ?? '', 'w342' ),
	);
}

/**
 * Names for a race: first those that the ballot has in any race, and then films and people of TMDB.
 *
 * @param WP_REST_Request $request `words` and `race`.
 * @return array<int,array<string,mixed>>|WP_Error
 */
function lunara_oscar_desk_find( $request ) {
	$words = sanitize_text_field( $request['words'] );
	$race  = lunara_oscar_desk_races()[ $request['race'] ] ?? array( '', 'film' );
	$plain = lunara_ballot_plain( $words );
	$file  = lunara_ballot_file();
	$found = array();
	$add   = static function ( $name ) use ( &$found ) {
		$key             = lunara_ballot_plain( $name['film'] ) . '|' . lunara_ballot_plain( $name['person'] );
		$found[ $key ] ??= $name;
	};
	if ( '' === $plain ) {
		return array();
	}
	foreach ( 'film' === $race[1] ? array() : $file['races'] as $slug => $rows ) {
		foreach ( $rows as $row ) {
			$row = (array) $row;
			if ( isset( $row[1] ) && ( 'song' === $race[1] ) === ( 'best-original-song' === $slug ) && false !== strpos( lunara_ballot_plain( $row[1] ), $plain ) ) {
				$add( array( 'person' => $row[1], 'film' => $file['films'][ $row[0] ][0], 'tt' => $file['films'][ $row[0] ][1], 'poster' => lunara_oscar_desk_poster( $file['films'][ $row[0] ][1] ) ) );
			}
		}
	}
	foreach ( $file['films'] as $film ) {
		if ( false !== strpos( lunara_ballot_plain( $film[0] ), $plain ) ) {
			$add( array( 'film' => $film[0], 'tt' => $film[1], 'person' => '', 'year' => 0, 'poster' => lunara_oscar_desk_poster( $film[1] ) ) );
		}
	}

	// The year at TMDB counts each country, so a film that came to a festival a year earlier is here too.
	$films = lunara_film_facts_get( 'search/movie', array( 'query' => $words, 'year' => LUNARA_BALLOT_YEAR - 1 ) );
	$more  = $films && count( (array) ( $films['results'] ?? array() ) ) >= 4 ? array() : lunara_film_facts_get( 'search/movie', array( 'query' => $words ) );
	if ( null === $films && ! $found ) {
		return lunara_scenes_no_answer();
	}
	$films = array_merge( (array) ( $films['results'] ?? array() ), (array) ( $more['results'] ?? array() ) );
	foreach ( array_slice( array_filter( $films, static function ( $film ) { return lunara_oscar_desk_can_win( $film['release_date'] ?? '' ); } ), 0, 6 ) as $film ) {
		$add( lunara_oscar_desk_found( $film ) );
	}
	if ( 'person' === $race[1] && strlen( $plain ) > 3 ) { // One word is enough: Zendaya has no other, and many people are typed by their last name.
		$people = lunara_film_facts_get( 'search/person', array( 'query' => $words ) );
		foreach ( array_slice( (array) ( $people['results'] ?? array() ), 0, 3 ) as $person ) {
			$credits = lunara_film_facts_get( 'person/' . (int) $person['id'] . '/movie_credits' );
			$credits = 'cast' === $race[2] ? ( $credits['cast'] ?? array() ) : array_filter( (array) ( $credits['crew'] ?? array() ), static function ( $work ) use ( $race ) { return preg_match( $race[2], (string) ( $work['job'] ?? '' ) ); } );
			$credits = array_filter( $credits, static function ( $film ) { return ! empty( $film['release_date'] ) && lunara_oscar_desk_can_win( $film['release_date'] ) && (int) substr( $film['release_date'], 0, 4 ) >= LUNARA_BALLOT_YEAR - 1; } );
			usort( $credits, static function ( $a, $b ) { return ( $b['popularity'] ?? 0 ) <=> ( $a['popularity'] ?? 0 ); } );
			foreach ( array_slice( $credits, 0, 3 ) as $film ) {
				$add( array( 'person' => (string) $person['name'], 'pid' => (int) $person['id'] ) + lunara_oscar_desk_found( $film ) );
			}
		}
	}
	if ( 'person' === $race[1] && in_array( $plain, array_map( 'lunara_ballot_plain', array_column( $found, 'person' ) ), true ) ) {
		$found = array_filter( $found, static function ( $one ) { return '' !== $one['person']; } ); // A complete name was typed. A film with this name in its title is about them.
	}
	$found = array_values( $found );
	usort( $found, static function ( $a, $b ) { return ( '' === $a['person'] ) <=> ( '' === $b['person'] ); } ); // Who was typed comes first. The order of the rest stays.
	return array_slice( $found, 0, 10 );
}

/**
 * What TMDB knows about one film: its number at IMDb, the people who stand for it in a race, and its stills.
 *
 * @param WP_REST_Request $request `film`, a number of IMDb or of TMDB, and `race`.
 * @return array<string,mixed>|WP_Error
 */
function lunara_oscar_desk_film( $request ) {
	$tt = lunara_oscar_pick_sanitize_imdb_id( $request['film'], 'tt' );
	$id = '' === $tt ? absint( $request['film'] ) : 0;
	if ( '' !== $tt ) {
		$found = lunara_film_facts_get( 'find/' . $tt, array( 'external_source' => 'imdb_id' ) );
		$id    = (int) ( $found['movie_results'][0]['id'] ?? 0 );
		if ( null === $found ) {
			return lunara_scenes_no_answer();
		}
	}
	$film = $id ? lunara_film_facts_get( 'movie/' . $id, array( 'append_to_response' => 'images,external_ids,credits', 'include_image_language' => 'null' ) ) : array();
	if ( null === $film ) {
		return lunara_scenes_no_answer();
	}
	$tt     = '' !== $tt ? $tt : lunara_oscar_pick_sanitize_imdb_id( $film['external_ids']['imdb_id'] ?? '', 'tt' );
	$paths  = array();
	$chosen = '' !== $tt ? lunara_ballot_path( lunara_film_scene( $tt )['src'] ?? '' ) : ''; // Somebody looked at this one by eye.
	foreach ( (array) ( $film['images']['backdrops'] ?? array() ) as $still ) {
		if ( (int) ( $still['width'] ?? 0 ) >= LUNARA_OSCAR_DESK_STILL ) {
			$paths[] = (string) $still['file_path'];
		}
	}
	$paths = array_slice( array_unique( array_filter( array_merge( array( $chosen ), $paths ), static function ( $path ) { return '' !== lunara_oscar_desk_image( $path, 'w300' ); } ) ), 0, 24 );
	return array(
		'tt'     => $tt,
		'people' => lunara_oscar_desk_people( $film['credits'] ?? array(), (string) $request['race'] ),
		'stills' => array_map( static function ( $path ) { return array( 'id' => 0, 'path' => $path, 'src' => lunara_oscar_desk_image( $path, 'w780' ) ); }, $paths ),
	);
}

/**
 * Who can stand for a film in a race. A craft has all its people in one name, as the ballot prints them.
 *
 * @param array<string,mixed> $credits As TMDB gives them.
 * @param string              $slug    The race.
 * @return array<int,array{person:string,pid:int,role:string}>
 */
function lunara_oscar_desk_people( $credits, $slug ) {
	$race = lunara_oscar_desk_races()[ $slug ] ?? array();
	if ( ! isset( $race[2] ) ) {
		return array();
	}
	if ( 'cast' === $race[2] ) {
		$not  = preg_match( '/actress$/', $slug ) ? 2 : 1; // At TMDB 1 is a woman and 2 a man. Somebody without a word about it stays.
		$cast = array_filter( (array) ( $credits['cast'] ?? array() ), static function ( $actor ) use ( $not ) { return $not !== (int) ( $actor['gender'] ?? 0 ); } );
		return array_map( static function ( $actor ) { return array( 'person' => (string) $actor['name'], 'pid' => (int) $actor['id'], 'role' => (string) ( $actor['character'] ?? '' ) ); }, array_slice( array_values( $cast ), 0, 12 ) );
	}
	$crew  = array_filter( (array) ( $credits['crew'] ?? array() ), static function ( $work ) use ( $race ) { return preg_match( $race[2], (string) ( $work['job'] ?? '' ) ); } );
	$names = array_slice( array_column( $crew, 'name', 'id' ), 0, 4, true );
	if ( ! $names ) {
		return array();
	}
	$last = array_pop( $names );
	return array( array( 'person' => $names ? implode( ', ', $names ) . ' and ' . $last : $last, 'pid' => $names ? 0 : (int) reset( $crew )['id'], 'role' => '' ) );
}

/* -------------------------------------------------------------------- Save ---- */

/**
 * Write one race: its picks in their order. The first one is the winner that Lunara Film predicts.
 *
 * @param WP_REST_Request $request `race`, `stamp` of the race when the screen read it, and `calls`.
 * @return array<string,mixed>|WP_Error The race as it is now, and under `word` what did not work.
 */
function lunara_oscar_desk_save( $request ) {
	$slug  = (string) $request['race'];
	$races = lunara_oscar_desk_races();
	$lists = lunara_oscar_desk_posts( $slug )[ $slug ] ?? array( 'on' => array(), 'off' => array() );
	$calls = array_map( static function ( $call ) { return lunara_oscar_desk_clean( (array) $call ); }, array_values( (array) $request['calls'] ) );
	$known = array_column( array_merge( $lists['on'], $lists['off'] ), null, 'ID' );
	if ( ! isset( $races[ $slug ] ) ) {
		return new WP_Error( 'lunara_oscar_desk_race', __( 'The site does not know this race.', 'lunara-film' ), array( 'status' => 400 ) );
	}
	if ( time() >= lunara_ballot_opens() ) {
		return new WP_Error( 'lunara_oscar_desk_late', __( 'The show has begun. Your picks stay as they are.', 'lunara-film' ), array( 'status' => 409 ) );
	}
	$calls = lunara_oscar_desk_stamp( $lists ) === $request['stamp'] ? $calls : lunara_oscar_desk_again( $lists['on'], $calls );
	if ( null === $calls ) {
		/* translators: %s: a race */
		return new WP_Error( 'lunara_oscar_desk_old', sprintf( __( '%s changed in another place. Load this page again, and make your change one more time.', 'lunara-film' ), $races[ $slug ][0] ), array( 'status' => 409 ) );
	}
	$stay  = array_filter( array_column( $calls, 'id' ) );
	foreach ( $calls as $call ) {
		if ( '' === $call['film'] || count( $stay ) !== count( array_unique( $stay ) ) || ( $call['id'] && ( ! isset( $known[ $call['id'] ] ) || ! current_user_can( 'edit_post', $call['id'] ) ) ) ) {
			return new WP_Error( 'lunara_oscar_desk_call', __( 'A pick has no film, or you cannot change it.', 'lunara-film' ), array( 'status' => 400 ) );
		}
	}

	$word = '';
	foreach ( $lists['on'] as $post ) {
		if ( ! in_array( $post->ID, $stay, true ) ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft', 'menu_order' => 0 ) );
			lunara_oscars_pick_after_save( $post->ID );
		}
	}
	foreach ( $calls as $n => $call ) {
		$id = lunara_oscar_desk_write( $slug, $n + 1, $call, $known[ $call['id'] ] ?? null );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( $call['path'] && ! lunara_oscar_desk_hang( $id, $call ) ) {
			/* translators: %s: title of a film */
			$word = sprintf( __( 'The picture of %s did not load. Choose it again.', 'lunara-film' ), $call['film'] );
		}
		lunara_oscars_pick_after_save( $id );
	}
	return array( 'race' => lunara_oscar_desk_state( $slug )[0], 'word' => $word );
}

/** @return array<string,mixed> What the screen sent for one pick, as the site can store it. */
function lunara_oscar_desk_clean( $call ) {
	$picture = (array) ( $call['picture'] ?? array() );
	$sure    = sanitize_key( $call['sure'] ?? '' );
	return array(
		'id'     => absint( $call['id'] ?? 0 ),
		'film'   => sanitize_text_field( $call['film'] ?? '' ),
		'tt'     => lunara_oscar_pick_sanitize_imdb_id( $call['tt'] ?? '', 'tt' ),
		'person' => sanitize_text_field( $call['person'] ?? '' ),
		'nm'     => lunara_oscar_pick_sanitize_imdb_id( $call['nm'] ?? '', 'nm' ),
		'tm'     => absint( $call['tm'] ?? 0 ),
		'pid'    => absint( $call['pid'] ?? 0 ),
		'sure'   => in_array( $sure, array( 'front_runner', 'contender', 'watchlist', 'predicted' ), true ) ? $sure : '', // '' leaves the pick as it is: the wall calls it "Predicted".
		'text'   => trim( str_replace( "\r", '', wp_check_invalid_utf8( (string) ( $call['text'] ?? '' ) ) ) ), // lunara_oscar_desk_blocks() makes text of each sign, so "<3" is no code.
		'long'   => ! empty( $call['long'] ),
		'media'  => absint( $picture['id'] ?? 0 ),
		'path'   => '' !== lunara_oscar_desk_image( $picture['path'] ?? '', 'original' ) ? (string) $picture['path'] : '',
	);
}

/**
 * Store one pick.
 *
 * @param string              $slug The race.
 * @param int                 $turn Its place in the race, from 1.
 * @param array<string,mixed> $call lunara_oscar_desk_clean().
 * @param WP_Post|null        $post The pick as it is, null for a new one.
 * @return int|WP_Error Its ID.
 */
function lunara_oscar_desk_write( $slug, $turn, $call, $post ) {
	$race = lunara_oscar_desk_races()[ $slug ];
	foreach ( array( 'tt' => array( 'movie', 'tm' ), 'nm' => array( 'person', 'pid' ) ) as $kind => $at ) { // A name that TMDB gave has only its number there.
		if ( '' === $call[ $kind ] && $call[ $at[1] ] ) {
			$ids           = lunara_film_facts_get( $at[0] . '/' . $call[ $at[1] ] . '/external_ids' );
			$call[ $kind ] = lunara_oscar_pick_sanitize_imdb_id( $ids['imdb_id'] ?? '', $kind );
		}
	}
	$row = array(
		'post_type'   => LUNARA_CALLS_TYPE,
		'post_status' => 'publish',
		'menu_order'  => $turn,
		'meta_input'  => array(
			'_lunara_pick_film'          => wp_slash( $call['film'] ),
			'_lunara_pick_person'        => wp_slash( $call['person'] ),
			'_lunara_pick_ceremony_year' => LUNARA_BALLOT_YEAR,
			'_lunara_pick_imdb_id'       => $call['tt'],
			'_lunara_pick_person_id'     => $call['nm'],
		),
	);
	if ( '' !== $call['sure'] || ! $post ) {
		$row['meta_input']['_lunara_pick_status'] = '' !== $call['sure'] ? $call['sure'] : 'contender';
	}
	if ( $post ) {
		$text = lunara_oscar_desk_text( $post->post_content );
		if ( ! $call['long'] && null !== $text && $text !== $call['text'] ) {
			$row['post_content'] = wp_slash( lunara_oscar_desk_blocks( $call['text'] ) );
		}
		$id = wp_update_post( array( 'ID' => $post->ID ) + $row, true );
	} else {
		$term    = get_term_by( 'slug', $slug, LUNARA_CALLS_RACE );
		$term    = $term ? $term->term_id : ( (array) wp_insert_term( $race[0], LUNARA_CALLS_RACE, array( 'slug' => $slug ) ) )['term_id'] ?? 0;
		$name    = 'film' === $race[1] || '' === $call['person'] ? $call['film'] : $call['person'];
		$address = sanitize_title( lunara_oscar_ceremony_ordinal_from_year( LUNARA_BALLOT_YEAR ) . ' ' . $race[0] . ' ' . $name ); // The next year has the same races, and maybe the same name.
		$id      = wp_insert_post( $row + array( 'post_title' => wp_slash( $race[0] . ' — ' . $name ), 'post_name' => $address, 'post_content' => wp_slash( lunara_oscar_desk_blocks( $call['text'] ) ), 'tax_input' => array( LUNARA_CALLS_RACE => array( $term ) ) ), true );
	}
	if ( ! is_wp_error( $id ) && $call['media'] && 'attachment' === get_post_type( $call['media'] ) ) {
		set_post_thumbnail( $id, $call['media'] );
	}
	return $id;
}

/**
 * Bring a still of TMDB into the library, and hang it on a pick. A still that the library has is not loaded a second time.
 *
 * @return bool Whether it hangs.
 */
function lunara_oscar_desk_hang( $id, $call ) {
	$address = lunara_oscar_desk_image( $call['path'], 'original' );
	$here    = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_source_url', 'meta_value' => $address ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- once for each new picture.
	if ( $here ) {
		return (bool) set_post_thumbnail( $id, $here[0] ) || (int) get_post_thumbnail_id( $id ) === (int) $here[0];
	}
	$own = lunara_sideload_image_to_post( $address, $id, $call['film'] );
	if ( $own ) {
		/* translators: %s: title of a film */
		update_post_meta( $own, '_wp_attachment_image_alt', wp_slash( sprintf( __( 'Still from %s', 'lunara-film' ), $call['film'] ) ) );
	}
	return (bool) $own;
}

/** The 3 questions of the screen and its save. Only somebody who can publish a pick gets an answer. */
function lunara_oscar_desk_routes() {
	$text   = static function ( $least, $most ) { return array( 'type' => 'string', 'required' => true, 'minLength' => $least, 'maxLength' => $most ); };
	$routes = array(
		''      => array( 'POST', 'lunara_oscar_desk_save', array( 'race' => $text( 1, 60 ), 'stamp' => $text( 32, 32 ), 'calls' => array( 'type' => 'array', 'required' => true, 'maxItems' => 30, 'items' => array( 'type' => 'object' ) ) ) ),
		'/find' => array( 'GET', 'lunara_oscar_desk_find', array( 'race' => $text( 1, 60 ), 'words' => $text( 2, 100 ) ) ),
		'/film' => array( 'GET', 'lunara_oscar_desk_film', array( 'race' => $text( 1, 60 ), 'film' => $text( 1, 14 ) ) ),
	);
	foreach ( $routes as $route => $one ) {
		register_rest_route(
			'lunara/v1',
			'/oscar-desk' . $route,
			array(
				'methods'             => $one[0],
				'callback'            => $one[1],
				'permission_callback' => static function () { return current_user_can( LUNARA_BALLOT_CAN ); },
				'args'                => $one[2],
			)
		);
	}
}
add_action( 'rest_api_init', 'lunara_oscar_desk_routes' );

/* -------------------------------------------------------------- The screen ---- */

/** The screen stands directly after the list of all picks. */
function lunara_oscar_desk_menu() {
	$screen = add_submenu_page( 'edit.php?post_type=' . LUNARA_CALLS_TYPE, __( 'Oscar Desk', 'lunara-film' ), __( 'Oscar Desk', 'lunara-film' ), LUNARA_BALLOT_CAN, LUNARA_OSCAR_DESK, 'lunara_oscar_desk_screen', 1 );
	add_action( 'load-' . $screen, static function () { add_action( 'admin_enqueue_scripts', 'lunara_oscar_desk_assets' ); } );
}
add_action( 'admin_menu', 'lunara_oscar_desk_menu' );

/** @return string The address of a screen under Oscar Picks. */
function lunara_oscar_desk_url( $screen = LUNARA_OSCAR_DESK ) {
	return admin_url( 'edit.php?post_type=' . LUNARA_CALLS_TYPE . '&page=' . $screen );
}

/** Whether the Oscars plugin takes the nominees from this screen, and this editor can publish them. */
function lunara_oscar_desk_has_nominees() {
	return class_exists( 'AAT_Nominees' ) && current_user_can( 'manage_options' ) && ! lunara_ballot_is_over();
}

/** Whether the second part of the screen is open. */
function lunara_oscar_desk_on_nominees() {
	return 'nominees' === ( $_GET['part'] ?? '' ) && lunara_oscar_desk_has_nominees(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/** The files of the screen, and what it knows at the start. */
function lunara_oscar_desk_assets() {
	$style  = lunara_resolve_theme_asset( 'assets/css/lunara-oscar-desk.css' );
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-oscar-desk.js' );
	wp_enqueue_style( 'lunara-oscar-desk', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	if ( lunara_oscar_desk_on_nominees() ) {
		$script = lunara_resolve_theme_asset( 'assets/js/lunara-oscar-nominees.js' );
		wp_enqueue_script( 'lunara-oscar-nominees', $script['uri'], array( 'wp-api-fetch' ), lunara_theme_asset_version( $script['path'] ), true );
		$data = array(
			'state'  => AAT_Nominees::state(),
			'path'   => '/lunara-ledger/v1/nominees',
			'import' => array( 'url' => admin_url( 'admin-ajax.php' ), 'action' => 'aat_import_bundled_data', 'nonce' => wp_create_nonce( 'aat_admin_nonce' ) ), // The import of the plugin writes the published list into the ledger.
			'picks'  => lunara_oscar_desk_url(),
			'named'  => wp_date( 'F j', strtotime( lunara_ballot_file()['named'] . ' UTC' ), new DateTimeZone( 'UTC' ) ),
		);
		wp_add_inline_script( 'lunara-oscar-nominees', 'window.LunaraOscarNominees = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		return;
	}
	wp_enqueue_media(); // The button "My own picture".
	wp_enqueue_script( 'lunara-oscar-desk', $script['uri'], array( 'wp-api-fetch' ), lunara_theme_asset_version( $script['path'] ), true );
	$data = array(
		'state' => array( 'races' => lunara_oscar_desk_state() ),
		'path'  => '/' . LUNARA_OSCAR_DESK_ROUTE,
		'wall'  => (string) get_post_type_archive_link( LUNARA_CALLS_TYPE ),
		'sure'  => array_intersect_key( lunara_oscar_pick_status_labels(), array_flip( array( 'front_runner', 'contender', 'watchlist' ) ) ),
	);
	wp_add_inline_script( 'lunara-oscar-desk', 'window.LunaraOscarDesk = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
}

/** The frame. The script draws the races into it. */
function lunara_oscar_desk_screen() {
	$file  = lunara_ballot_file();
	$named = strtotime( $file['named'] . ' UTC' );
	$show  = lunara_ballot_opens();
	$parts = array( lunara_oscar_desk_url() => __( 'My picks', 'lunara-film' ) );
	$here  = lunara_oscar_desk_url() . ( lunara_oscar_desk_on_nominees() ? '&part=nominees' : '' );
	if ( lunara_oscar_desk_has_nominees() ) {
		$parts[ lunara_oscar_desk_url() . '&part=nominees' ] = __( 'Nominees', 'lunara-film' );
	}
	if ( ! lunara_ballot_is_over() ) {
		$parts[ lunara_oscar_desk_url( LUNARA_BALLOT_SCREEN ) ] = __( 'Oscar night', 'lunara-film' );
	}
	?>
	<div class="wrap lunara-oscar-desk">
		<hr class="wp-header-end">
		<header class="lunara-desk-top">
			<h1><?php esc_html_e( 'Oscar Desk', 'lunara-film' ); ?></h1>
			<p class="lunara-desk-when">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: "99th", 2: a day, 3: a day */
						time() < $named + DAY_IN_SECONDS ? __( '%1$s Academy Awards. Nominations on %2$s, show on %3$s.', 'lunara-film' ) : __( '%1$s Academy Awards. Show on %3$s.', 'lunara-film' ),
						lunara_oscar_ceremony_ordinal_from_year( LUNARA_BALLOT_YEAR ),
						wp_date( 'F j', $named, new DateTimeZone( 'UTC' ) ),
						wp_date( 'F j', $show )
					)
				);
				?>
			</p>
			<nav>
				<?php foreach ( $parts as $url => $part ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"<?php echo $url === $here ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $part ); ?></a>
				<?php endforeach; ?>
			</nav>
		</header>
		<?php if ( lunara_oscar_desk_on_nominees() ) : ?>
			<section class="lunara-desk-nominees"></section>
		<?php else : ?>
			<section id="picks">
				<p class="lunara-desk-count"></p>
				<div class="lunara-desk-body">
					<div class="lunara-desk-races"></div>
					<div class="lunara-desk-panel" hidden></div>
				</div>
				<div class="lunara-desk-bar" hidden></div>
			</section>
		<?php endif; ?>
	</div>
	<?php
}
