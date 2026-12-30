<?php
/**
 * Connect two films (5.4.0): the thread between any two films on the site.
 *
 * Every Debrief names three films, and another Debrief names one of them again,
 * so the reviews already form one large web. This module reads that web: the
 * Debrief notes first, then the sentences in which a review names another film,
 * then the directors and the people that two reviews share, and last the year.
 * Between two films it finds the thread with the most of the critic's own
 * words, and it prints those words as they were published.
 *
 * Two files carry it, like the Review Wall (inc/review-wall.php): a list of the
 * films, their places on one map and their links (JSON), and one sheet with all
 * the small posters in two sizes. They live in uploads/lunara-connect/. A
 * scheduled event writes them after the Wall was built or a pairing changed; a
 * visitor's request never does. Before the first build the section is absent.
 *
 * The page prints one whole thread as text and links, so it says something
 * without JavaScript. The script (assets/js/lunara-connect-films.js) draws the
 * map, moves along the thread as the reader scrolls, and finds every other
 * thread in the browser.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_CONNECT_FILMS_OPTION = 'lunara_connect_films';
const LUNARA_CONNECT_FILMS_ENDS   = 'lunara_connect_films_ends';
const LUNARA_CONNECT_FILMS_EVENT  = 'lunara_connect_films_build';
const LUNARA_CONNECT_FILMS_BLOCK  = 'lunara/connect-films';

/** Raise this when the files, or what is in them, change: they are then built again. */
const LUNARA_CONNECT_FILMS_FORMAT = 4;

/** The oldest files that the pages still read. They stay on the site until the new ones are there. */
const LUNARA_CONNECT_FILMS_READS = 1;

/**
 * What one step along the thread costs. A Debrief note is the shortest way, then
 * a sentence of a review, then a note that may tell an ending. A person or a
 * year stands between two films, so each side pays its half: 17 for a film the
 * person directed, 30 for a review that names the person, 70 for a year.
 */
const LUNARA_CONNECT_FILMS_COST = array(
	'link'     => array( 20, 20, 20, 22 ), // Theme Echo, Counter Program, Career Context, a sentence.
	'secret'   => 3,                       // More for a note that may tell an ending.
	'directed' => 17,
	'named'    => 30,
	'year'     => 70,
);

/** Films that are also a character: a review that names one of them mostly means the person. */
const LUNARA_CONNECT_FILMS_CHARACTERS = array( 'Iron Man', 'Black Widow', 'Black Panther', 'Doctor Strange', 'Wonder Woman' );

/* ------------------------------------------------------------- The build ---- */

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_connect_films_folder() {
	return str_replace( '/lunara-wall', '/lunara-connect', lunara_review_wall_folder() );
}

/** @return array<string,mixed> The build visitors get; empty before the first one. */
function lunara_connect_films_state() {
	$state = get_option( LUNARA_CONNECT_FILMS_OPTION );
	return is_array( $state ) && ! empty( $state['list'] ) && LUNARA_CONNECT_FILMS_READS <= $state['format'] ? $state : array();
}

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_connect_films_schedule( $delay = MINUTE_IN_SECONDS ) {
	if ( ! wp_next_scheduled( LUNARA_CONNECT_FILMS_EVENT ) ) {
		wp_schedule_single_event( time() + $delay, LUNARA_CONNECT_FILMS_EVENT );
	}
}

/** The Wall is built after a review or its poster changes, so that event plans this one too. */
function lunara_connect_films_after_wall() {
	lunara_connect_films_schedule();
}
add_action( LUNARA_REVIEW_WALL_EVENT, 'lunara_connect_films_after_wall', 20 );

/** A tool changes a pairing without a save of the review. */
function lunara_connect_films_on_meta( $meta_id, $post_id, $key ) {
	$read = array_merge( lunara_debrief_method_pairing_meta_keys(), array( 'theme_echo_note', 'counter_program_note', 'career_context_note' ) );
	if ( in_array( $key, $read, true ) && 'review' === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id ) ) {
		lunara_connect_films_schedule();
	}
}
add_action( 'added_post_meta', 'lunara_connect_films_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'lunara_connect_films_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'lunara_connect_films_on_meta', 10, 3 );

/** The first build, and a new one after the format changed. One that could not be written waits a day. */
function lunara_connect_films_ensure() {
	$state = get_option( LUNARA_CONNECT_FILMS_OPTION );
	if ( is_array( $state ) && LUNARA_CONNECT_FILMS_FORMAT === $state['format'] && ( $state['list'] || $state['failed'] > time() - DAY_IN_SECONDS ) ) {
		return;
	}
	lunara_connect_films_schedule( 0 );
}
add_action( 'init', 'lunara_connect_films_ensure', 111 );

/** @return string A note without the title, the year and the IMDb number that some notes begin with. The film stands above its note already. */
function lunara_connect_films_note( $note, $title ) {
	// 5.20.11: WordPress makes the marks of a title round ("Winter’s Bone", "When Harry Met Sally…"). A note has them as somebody typed them.
	$marks = array( "'" => "['’‘]", '"' => '["“”]', '-' => '[-–—]', '…' => '(?:…|\.\.\.)' );
	$plain = strtr( html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), array( '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '...' => '…' ) );
	$film  = '/^\s*';
	foreach ( preg_split( '/([\'"…-])/u', $plain, -1, PREG_SPLIT_DELIM_CAPTURE ) as $part ) {
		$film .= $marks[ $part ] ?? preg_quote( $part, '/' );
	}
	$end   = '\s*[|,.:;\x{2013}\x{2014}-]*\s*';
	return trim( (string) preg_replace( array( $film . '\s*\(?(?:[^()]*?\d{4})?\)?' . $end . '(?:IMDb\s*:?\s*)?tt\d{6,10}' . $end . '/iu', $film . '\s*\([^()]*\d{4}\)\s*[|.:]' . $end . '/iu' ), '', $note ) );
}

/**
 * The three films that a review prints under its Debrief: its linked films with
 * their notes when all three are there, else its text fields. The cards under
 * the review follow the same rule (inc/debrief-public.php).
 *
 * @param int $review_id Review.
 * @return array<int,array{tt:string,title:string,year:int,note:string}> By move: 0 Theme Echo, 1 Counter Program, 2 Career Context.
 */
function lunara_connect_films_pairings( $review_id ) {
	$linked = array();
	foreach ( array( 'theme_echo', 'counter_program', 'career_context' ) as $relation ) {
		$movie = (int) get_post_meta( $review_id, $relation . '_movie', true );
		$note  = trim( wp_strip_all_tags( (string) get_post_meta( $review_id, $relation . '_note', true ) ) );
		if ( $movie <= 0 || '' === $note || 'movie' !== get_post_type( $movie ) || 'publish' !== get_post_status( $movie ) ) {
			break;
		}
		$title    = trim( wp_strip_all_tags( get_the_title( $movie ) ) );
		$linked[] = array(
			'tt'    => strtolower( trim( (string) get_post_meta( $movie, 'imdb_title_id', true ) ) ),
			'title' => $title,
			'year'  => (int) get_post_meta( $movie, 'release_year', true ),
			'note'  => lunara_connect_films_note( $note, $title ),
		);
	}
	if ( 3 === count( $linked ) ) {
		return $linked;
	}

	$pairings = array();
	foreach ( array( '_lunara_theme_echo', '_lunara_counter_program', lunara_career_context_field( $review_id ) ) as $move => $field ) {
		$value = trim( lunara_get_review_display_meta( $review_id, $field ) );
		if ( '' === $value ) {
			continue;
		}
		$data = lunara_parse_pair_it_with_value( $value, $review_id, false, false );
		list( $title, $year ) = lunara_debrief_method_split_title_year( trim( '' !== $data['title_base'] ? $data['title_base'] : $data['title'], " \t\n\r\0\x0B|" ), $data['year'] );
		// "Pinocchio (Disney, 1940)" and "Inglourious Basterds (2009) | IMDB:".
		if ( '' === $year && preg_match( '/^(.+?)\s*\([^()]*?(\d{4})\)/', $title, $found ) ) {
			list( , $title, $year ) = $found;
		}
		$pairings[ $move ]    = array(
			'tt'    => $data['tt'],
			'title' => $title,
			'year'  => (int) $year,
			'note'  => lunara_connect_films_note( wp_strip_all_tags( $data['note'] ), $title ),
		);
	}
	return $pairings;
}

/** @return string The IMDb number of a companion film. '' when it has none, or when the number leads to another film than its title. */
function lunara_connect_films_number( $pairing ) {
	return preg_match( '/^tt\d{6,10}$/', $pairing['tt'] ) && ! lunara_film_is_another( $pairing['tt'], $pairing['title'], (int) $pairing['year'] ) ? $pairing['tt'] : '';
}

/**
 * The page of a companion film, as the review links it. Two films can share a
 * title: three reviews named the older film, and their links led to the newer
 * one. So a link counts only when it leads to the film that the review prints.
 *
 * @param int    $review_id Review.
 * @param string $relation  The field: theme_echo, counter_program or career_context.
 * @return int Film post, 0 = none.
 */
function lunara_connect_films_linked( $review_id, $relation ) {
	$movie = (int) get_post_meta( $review_id, $relation . '_movie', true );
	if ( $movie <= 0 || 'movie' !== get_post_type( $movie ) || 'publish' !== get_post_status( $movie ) ) {
		return 0;
	}
	$move    = array_search( $relation, array( 'theme_echo', 'counter_program', 'career_context' ), true );
	$pairing = lunara_connect_films_pairings( $review_id )[ $move ] ?? null;
	$printed = $pairing ? lunara_connect_films_number( $pairing ) : '';
	$own     = strtolower( trim( (string) get_post_meta( $movie, 'imdb_title_id', true ) ) );
	return '' === $printed || '' === $own || $own === $printed ? $movie : 0;
}

/** @return string Text with plain apostrophes, without entities, tags or double spaces. */
function lunara_connect_films_plain( $html ) {
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘' ), "'", $text ) ) );
}

/** @return string The critic's words with the quotation marks and dashes that the text of a review gets. */
function lunara_connect_films_words( $text ) {
	return html_entity_decode( wptexturize( trim( (string) $text ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * The paragraphs of a review.
 *
 * @param WP_Post $post Review.
 * @return array<int,string>
 */
function lunara_connect_films_paragraphs( $post ) {
	$html = false === stripos( $post->post_content, '<p' ) ? wpautop( $post->post_content ) : $post->post_content;
	preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $html, $found );
	return array_values( array_filter( array_map( 'lunara_connect_films_plain', $found[1] ), 'strlen' ) );
}

/** @return bool Whether a review tells the ending: it is marked so, or its headline or first paragraphs say it. */
function lunara_connect_films_spoils( $row, $paragraphs ) {
	return lunara_is_full_spoiler_review( $row['id'] ) || false !== stripos( $row['take'] . ' ' . implode( ' ', array_slice( $paragraphs, 0, 3 ) ), 'full spoiler' );
}

/**
 * The web of the reviews: films, the links between them, and the people that
 * hold two of them together.
 *
 * A film without a review stays only when two reviews name it, because one name
 * leads nowhere.
 *
 * @return array{films:array<int,array<string,mixed>>,reviewed:int,links:array<int,array<int,mixed>>,people:array<int,array{0:string,1:int[],2:int[]}>}
 */
function lunara_connect_films_web() {
	$films = array();
	$texts = array();
	$index = array();
	foreach ( lunara_review_wall_rows() as $row ) {
		if ( ! isset( $index[ $row['key'] ] ) ) {
			$index[ $row['key'] ] = count( $films );
			$films[]              = $row + array( 'reviews' => array(), 'open' => array() );
		}
		$film       = $index[ $row['key'] ];
		$paragraphs = lunara_connect_films_paragraphs( get_post( $row['id'] ) );
		$spoils     = lunara_connect_films_spoils( $row, $paragraphs );
		// A film with two reviews leads to the one that does not tell the ending.
		if ( ! $spoils && $films[ $film ]['reviews'] && ! $films[ $film ]['open'] ) {
			$films[ $film ] = $row + $films[ $film ];
		}
		$films[ $film ]['reviews'][ $row['id'] ] = $spoils;
		$texts[ $film ]                          = array_merge( $texts[ $film ] ?? array(), $paragraphs );
		// A sentence of a review that tells the ending is not shown somewhere else.
		if ( ! $spoils ) {
			$films[ $film ]['open'] = array_merge( $films[ $film ]['open'], $paragraphs );
		}
	}
	$reviewed = count( $films );

	$titles = array();
	foreach ( $films as $film => $row ) {
		$titles[ lunara_debrief_method_title_key( $row['film'], $row['year'] ? (string) $row['year'] : '' ) ] = $film;
	}
	$pairs = array();
	$names = array();
	for ( $film = 0; $film < $reviewed; ++$film ) {
		foreach ( $films[ $film ]['reviews'] as $review_id => $spoils ) {
			foreach ( lunara_connect_films_pairings( $review_id ) as $move => $pairing ) {
				$key   = lunara_debrief_method_title_key( $pairing['title'], $pairing['year'] ? (string) $pairing['year'] : '' );
				$other = preg_match( '/^tt\d{6,10}$/', $pairing['tt'] ) ? ( $index[ $pairing['tt'] ] ?? null ) : ( $titles[ $key ] ?? null );
				if ( null === $other ) {
					if ( ! preg_match( '/^tt\d{6,10}$/', $pairing['tt'] ) || '' === $pairing['title'] ) {
						continue;
					}
					$other                   = count( $films );
					$index[ $pairing['tt'] ] = $other;
					$titles[ $key ]          = $titles[ $key ] ?? $other;
					$films[]                 = array(
						'id'       => 1000000000 + (int) substr( $pairing['tt'], 2 ), // Its place on the sheet comes after the reviews.
						'film'     => lunara_connect_films_words( $pairing['title'] ),
						'year'     => $pairing['year'],
						'key'      => $pairing['tt'],
						'director' => '',
						'score'    => 0,
						'url'      => '',
						'poster'   => '',
					);
				}
				if ( $other !== $film && '' !== $pairing['note'] ) {
					// The last number marks a note that may tell the ending.
					$pairs[]                  = array_merge( array( $film, $other, $move, lunara_connect_films_words( $pairing['note'] ) ), $spoils ? array( 1 ) : array() );
					$names[ $other ][ $film ] = true;
				}
			}
		}
	}

	// Close the list: the reviews, then the films that hold two of them together.
	$kept  = array_filter(
		$films,
		static function ( $film ) use ( $reviewed, $names ) {
			return $film < $reviewed || count( $names[ $film ] ?? array() ) > 1;
		},
		ARRAY_FILTER_USE_KEY
	);
	$place = array_flip( array_keys( $kept ) );
	$links = array();
	foreach ( $pairs as $pair ) {
		if ( isset( $place[ $pair[1] ] ) ) {
			$links[] = array_replace( $pair, array( $place[ $pair[0] ], $place[ $pair[1] ] ) );
		}
	}
	$films = array_values( $kept );
	$links = array_merge( $links, lunara_connect_films_sentences( $films, $reviewed ) );

	// Two films with one name tell each other apart by their years.
	$same = array_count_values( array_column( $films, 'film' ) );
	foreach ( $films as $film => $row ) {
		if ( $same[ $row['film'] ] > 1 && $row['year'] ) {
			$films[ $film ]['film'] .= ' (' . $row['year'] . ')';
		}
	}

	return array(
		'films'    => $films,
		'reviewed' => $reviewed,
		'links'    => $links,
		'people'   => lunara_connect_films_people( $films, $texts, $reviewed ),
	);
}

/**
 * The first sentence of each review that names another film of the web.
 *
 * Only a title of two words or more counts, because one word is mostly just a
 * word. A longer title that begins the same way ("Alien" in "Alien: Romulus")
 * and the review's own title do not count.
 *
 * @param array<int,array<string,mixed>> $films    Films.
 * @param int                            $reviewed How many of them have a review.
 * @return array<int,array{0:int,1:int,2:int,3:string}> Links of kind 3.
 */
function lunara_connect_films_sentences( $films, $reviewed ) {
	$skip   = (array) apply_filters( 'lunara_connect_films_characters', LUNARA_CONNECT_FILMS_CHARACTERS );
	$titles = array();
	foreach ( $films as $film => $row ) {
		$titles[ lunara_connect_films_plain( $row['film'] ) ][] = $film;
	}
	$titles = array_filter(
		$titles,
		static function ( $found, $title ) use ( $skip ) {
			return 1 === count( $found ) && strlen( $title ) >= 8 && strpos( $title, ' ' ) && ! in_array( $title, $skip, true );
		},
		ARRAY_FILTER_USE_BOTH
	);
	if ( ! $titles ) {
		return array();
	}
	$words = array_map( 'strval', array_keys( $titles ) );
	usort(
		$words,
		static function ( $a, $b ) {
			return strlen( $b ) <=> strlen( $a );
		}
	);
	$named = '/(?<![\w\'-])(?:' . implode( '|', array_map( static function ( $title ) { return preg_quote( $title, '/' ); }, $words ) ) . ')(?![\w\'-]|:| \d| (?:II|III|IV|V)\b)/u';

	$links = array();
	for ( $film = 0; $film < $reviewed; ++$film ) {
		$own  = lunara_connect_films_plain( $films[ $film ]['film'] );
		$seen = array();
		foreach ( $films[ $film ]['open'] as $text ) {
			if ( ! preg_match_all( $named, $text, $found, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $found[0] as $match ) {
				$other = $titles[ $match[0] ][0];
				if ( $other === $film || isset( $seen[ $other ] ) || 0 === strpos( $own, $match[0] ) ) {
					continue;
				}
				$sentence = lunara_connect_films_sentence( $text, $match[1] );
				// A sentence that runs on is a paragraph, and the thread shows one thought at a time.
				if ( strlen( $sentence ) <= 480 ) {
					$seen[ $other ] = true;
					$links[]        = array( $film, $other, 3, lunara_connect_films_words( $sentence ) );
				}
			}
		}
	}
	return $links;
}

/**
 * The sentence around a place in a paragraph.
 *
 * @param string $text Paragraph, plain.
 * @param int    $at   Place in it.
 * @return string
 */
function lunara_connect_films_sentence( $text, $at ) {
	// Where a sentence ends: not after an initial or a short form of a word.
	preg_match_all( '/(?<!\b[A-Z]|\bMr|\bMs|\bMrs|\bDr|\bSt|\bJr|\bSr|\bvs|\bVol|\bNo)[.!?]["”\')\]]*\s+(?=["“\'(\[]*[\p{Lu}\d])/u', $text, $stops, PREG_OFFSET_CAPTURE );
	$from = 0;
	foreach ( $stops[0] as $end ) {
		$next = $end[1] + strlen( $end[0] );
		if ( $next > $at ) {
			return trim( substr( $text, $from, $next - $from ) );
		}
		$from = $next;
	}
	return trim( substr( $text, $from ) );
}

/**
 * The people in the director field of a review.
 *
 * @param string $field Such as "Joel Coen, Ethan Coen".
 * @return string[] "Anthony & Joe Russo" are two Russos.
 */
function lunara_connect_films_directors( $field ) {
	$names = preg_split( '/\s*(?:,|&|\band\b)\s*/u', lunara_connect_films_plain( $field ), -1, PREG_SPLIT_NO_EMPTY );
	foreach ( $names as $n => $name ) {
		$names[ $n ] = $name . ( strpos( $name, ' ' ) ? '' : strrchr( $names[ $n + 1 ] ?? '', ' ' ) );
	}
	return $names;
}

/**
 * The people who hold two films together: the directors, and everyone in the
 * Oscars record whom two reviews name.
 *
 * @param array<int,array<string,mixed>> $films    Films.
 * @param array<int,array<int,string>>   $texts    Paragraphs of each reviewed film.
 * @param int                            $reviewed How many films have a review.
 * @return array<int,array{0:string,1:int[],2:int[]}> Name, the films this person directed, the films whose review names this person.
 */
function lunara_connect_films_people( $films, $texts, $reviewed ) {
	$directed = array();
	for ( $film = 0; $film < $reviewed; ++$film ) {
		foreach ( lunara_connect_films_directors( $films[ $film ]['director'] ) as $name ) {
			$directed[ $name ][] = $film;
		}
	}
	$known = array_fill_keys( array_filter( array_keys( $directed ), static function ( $name ) { return (bool) strpos( (string) $name, ' ' ); } ), true ) + lunara_connect_films_oscar_names();

	$named = array();
	foreach ( $texts as $film => $paragraphs ) {
		foreach ( $paragraphs as $text ) {
			// A name never runs across a comma, a quotation mark or a dash with spaces.
			foreach ( preg_split( '/[^\p{L}\p{M}\d\'. -]+|\s-\s/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $phrase ) {
				$words = preg_split( '/\s+/u', trim( $phrase ), -1, PREG_SPLIT_NO_EMPTY );
				$count = count( $words );
				for ( $at = 0; $at < $count - 1; ++$at ) {
					if ( ! preg_match( '/^\p{Lu}/u', $words[ $at ] ) ) {
						continue;
					}
					for ( $length = min( 4, $count - $at ); $length > 1; --$length ) {
						$name = implode( ' ', array_slice( $words, $at, $length ) );
						foreach ( array( $name, preg_replace( "/(?:'s?|\\.)+$/", '', $name ) ) as $spelling ) {
							if ( isset( $known[ $spelling ] ) ) {
								$named[ $spelling ][ $film ] = $film;
								$at                         += $length - 1;
								break 2;
							}
						}
					}
				}
			}
		}
	}

	$people = array();
	foreach ( array_keys( $directed + $named ) as $name ) {
		$films_of = $directed[ $name ] ?? array();
		$naming   = array_values( array_diff( $named[ $name ] ?? array(), $films_of ) );
		// A name that stands in a dozen reviews says little about any two of them.
		if ( count( $films_of ) + count( $naming ) > 12 ) {
			$naming = array();
		}
		// People who stand in the same films are one step: "Joel Coen and Ethan Coen".
		if ( count( $films_of ) + count( $naming ) > 1 ) {
			$group              = implode( ',', $films_of ) . '|' . implode( ',', $naming );
			$people[ $group ]   = $people[ $group ] ?? array( array(), $films_of, $naming );
			$people[ $group ][0][] = (string) $name;
		}
	}
	foreach ( $people as $group => $person ) {
		$people[ $group ][0] = wp_sprintf( '%l', array_slice( $person[0], 0, 3 ) );
	}
	return array_values( $people );
}

/** @return array<string,bool> The people in the Oscars record, when the Oscars plugin is there. */
function lunara_connect_films_oscar_names() {
	$data = class_exists( 'AAT_Atlas' ) ? AAT_Atlas::data() : null;
	if ( ! is_array( $data ) || empty( $data['names']['names'] ) ) {
		return array();
	}
	$names = explode( '|', (string) $data['names']['names'] );
	$ids   = explode( '|', (string) $data['names']['ids'] );
	$known = array();
	foreach ( $names as $n => $name ) {
		// "c." marks a company, and a person's number can start with a c. One word is not a name that a text can be searched for.
		if ( 0 !== strpos( $ids[ $n ] ?? 'c.', 'c.' ) && strpos( $name, ' ' ) ) {
			$known[ lunara_connect_films_plain( $name ) ] = true;
		}
	}
	return $known;
}

/**
 * A place on the map for every film. Linked films pull at each other, all films
 * push their neighbours away, and no poster covers another one.
 *
 * A film that was on the last map starts where it stood, so the map keeps its
 * shape when a review comes in, and stays as it is when nothing else changed.
 *
 * @param array<string,mixed> $web  The web.
 * @param array<string,mixed> $last The last list; empty for the first build.
 * @return array<int,array{0:int,1:int}> Places, where the poster of a reviewed film is 100 wide.
 */
function lunara_connect_films_places( $web, $last ) {
	$films    = $web['films'];
	$count    = count( $films );
	$reviewed = $web['reviewed'];
	$before   = array();
	if ( ! $count ) {
		return array();
	}
	foreach ( $last['films'] ?? array() as $film ) {
		$before[ $film[2] ] = array( $film[6], $film[7] );
	}
	if ( $last && array_column( $last['films'], 2 ) === array_column( $films, 'key' ) && $last['links'] === $web['links'] && $last['people'] === $web['people'] ) {
		return array_values( $before );
	}
	$springs  = array();
	foreach ( $web['links'] as $link ) {
		$springs[] = array( $link[0], $link[1], 1.0 );
	}
	foreach ( $web['people'] as $person ) {
		for ( $n = 1; $n < count( $person[1] ); ++$n ) {
			$springs[] = array( $person[1][ $n - 1 ], $person[1][ $n ], 0.5 );
		}
	}
	$degree = array_fill( 0, $count, 0 );
	foreach ( $springs as $spring ) {
		++$degree[ $spring[0] ];
		++$degree[ $spring[1] ];
	}

	$space  = 153;                                    // The room of one film, a square.
	$radius = array( 1.147 * $space * sqrt( $count ) / 2, 0.872 * $space * sqrt( $count ) / 2 );
	$x      = array();
	$y      = array();
	$known  = 0;
	foreach ( $films as $film => $row ) {
		if ( isset( $before[ $row['key'] ] ) ) {
			list( $x[ $film ], $y[ $film ] ) = $before[ $row['key'] ];
			++$known;
		}
	}
	// The last map counts from its corner; here the middle is 0.
	$middle = $known ? array( ( min( $x ) + max( $x ) ) / 2, ( min( $y ) + max( $y ) ) / 2 ) : array( 0, 0 );
	foreach ( $x as $film => $unused ) {
		$x[ $film ] -= $middle[0];
		$y[ $film ] -= $middle[1];
	}
	foreach ( $films as $film => $row ) {
		if ( isset( $x[ $film ] ) ) {
			continue;
		}
		$near = array();
		foreach ( $springs as $spring ) {
			$other = $spring[0] === $film ? $spring[1] : ( $spring[1] === $film ? $spring[0] : -1 );
			if ( isset( $x[ $other ] ) && $known ) {
				$near[] = $other;
			}
		}
		$turn       = $film * 2.39996; // The golden angle spreads the first places evenly.
		$out        = sqrt( ( $film + 0.5 ) / $count ) * 0.9;
		$x[ $film ] = $near ? array_sum( array_intersect_key( $x, array_flip( $near ) ) ) / count( $near ) + cos( $turn ) * 60 : cos( $turn ) * $out * $radius[0];
		$y[ $film ] = $near ? array_sum( array_intersect_key( $y, array_flip( $near ) ) ) / count( $near ) + sin( $turn ) * 60 : sin( $turn ) * $out * $radius[1];
	}

	$steps = $known > 0.8 * $count ? 60 : 260;
	$vx    = array_fill( 0, $count, 0.0 );
	$vy    = $vx;
	$wide  = array();
	for ( $film = 0; $film < $count; ++$film ) {
		$wide[ $film ] = $film < $reviewed ? 100 : 62;
	}
	for ( $step = 0; $step < $steps + 40; ++$step ) {
		$heat  = $step < $steps ? pow( 1 - $step / $steps, 1.2 ) * ( $steps < 100 ? 0.4 : 1 ) : 0;
		$pairs = lunara_connect_films_neighbours( $x, $y, 1.7 * $space );
		if ( $heat ) {
			foreach ( $pairs as $pair ) {
				list( $a, $b ) = $pair;
				$dx            = $x[ $a ] - $x[ $b ];
				$dy            = $y[ $a ] - $y[ $b ];
				$force         = 0.06 * $heat * $space * $space / ( $dx * $dx + $dy * $dy + 40 );
				$vx[ $a ]     += $dx * $force;
				$vy[ $a ]     += $dy * $force;
				$vx[ $b ]     -= $dx * $force;
				$vy[ $b ]     -= $dy * $force;
			}
			foreach ( $springs as $spring ) {
				list( $a, $b, $strength ) = $spring;
				$dx                       = $x[ $b ] - $x[ $a ];
				$dy                       = $y[ $b ] - $y[ $a ];
				$far                      = sqrt( $dx * $dx + $dy * $dy ) + 0.01;
				$force                    = ( $far - 0.95 * $space ) / $far * 0.16 * $strength * $heat / sqrt( min( $degree[ $a ], $degree[ $b ] ) );
				$vx[ $a ]                += $dx * $force;
				$vy[ $a ]                += $dy * $force;
				$vx[ $b ]                -= $dx * $force;
				$vy[ $b ]                -= $dy * $force;
			}
			for ( $film = 0; $film < $count; ++$film ) {
				$edge         = pow( $x[ $film ] / $radius[0], 2 ) + pow( $y[ $film ] / $radius[1], 2 );
				$pull         = ( 0.012 + max( 0, $edge - 0.82 ) * 0.12 ) * $heat;
				$vx[ $film ] -= $x[ $film ] * $pull;
				$vy[ $film ] -= $y[ $film ] * $pull;
				$x[ $film ]  += $vx[ $film ];
				$y[ $film ]  += $vy[ $film ];
				$vx[ $film ] *= 0.55;
				$vy[ $film ] *= 0.55;
			}
		}
		// Two posters that touch move apart along the shorter way.
		foreach ( $pairs as $pair ) {
			list( $a, $b ) = $pair;
			$room          = $wide[ $a ] + $wide[ $b ];
			$over_x        = $room / 2 + 6 - abs( $x[ $a ] - $x[ $b ] );
			$over_y        = $room * 0.75 + 6 - abs( $y[ $a ] - $y[ $b ] );
			if ( $over_x <= 0 || $over_y <= 0 ) {
				continue;
			}
			if ( $over_x < $over_y ) {
				$move     = $over_x / 2 * ( $x[ $a ] < $x[ $b ] ? -1 : 1 );
				$x[ $a ] += $move;
				$x[ $b ] -= $move;
			} else {
				$move     = $over_y / 2 * ( $y[ $a ] < $y[ $b ] ? -1 : 1 );
				$y[ $a ] += $move;
				$y[ $b ] -= $move;
			}
		}
	}

	$places = array();
	$left   = min( $x );
	$top    = min( $y );
	for ( $film = 0; $film < $count; ++$film ) {
		$places[ $film ] = array( (int) round( $x[ $film ] - $left + 50 ), (int) round( $y[ $film ] - $top + 75 ) );
	}
	return $places;
}

/**
 * The pairs of films that stand in the same square of a grid, or in the next one.
 *
 * @param float[] $x    Places from left to right.
 * @param float[] $y    Places from top to bottom.
 * @param float   $size Side of a square.
 * @return array<int,array{0:int,1:int}>
 */
function lunara_connect_films_neighbours( $x, $y, $size ) {
	$grid = array();
	foreach ( $x as $film => $left ) {
		$grid[ (int) floor( $left / $size ) ][ (int) floor( $y[ $film ] / $size ) ][] = $film;
	}
	$pairs = array();
	foreach ( $grid as $column => $squares ) {
		foreach ( $squares as $row => $here ) {
			foreach ( $here as $n => $a ) {
				for ( $m = $n + 1, $count = count( $here ); $m < $count; ++$m ) {
					$pairs[] = array( $a, $here[ $m ] );
				}
			}
			foreach ( array( array( 0, 1 ), array( 1, -1 ), array( 1, 0 ), array( 1, 1 ) ) as $next ) {
				foreach ( $grid[ $column + $next[0] ][ $row + $next[1] ] ?? array() as $b ) {
					foreach ( $here as $a ) {
						$pairs[] = array( $a, $b );
					}
				}
			}
		}
	}
	return $pairs;
}

/**
 * Where a film without a review leads, and its poster.
 *
 * @param array<string,mixed> $film A film of the web.
 * @param string              $last Its poster in the last build.
 * @return array{0:string,1:string} Address and poster address.
 */
function lunara_connect_films_visit( $film, $last ) {
	$url = lunara_get_internal_title_reference_url( $film['key'] );
	if ( '' === $url ) {
		$movie = get_posts(
			array(
				'post_type'      => 'movie',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => 'imdb_title_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one film, in the background.
				'meta_value'     => $film['key'],    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$url   = $movie ? (string) get_permalink( $movie[0] ) : '';
	}
	$poster = lunara_get_title_poster_html( $film['key'], 'large', '', $film['film'], 'lazy', '', $film['year'] ? (string) $film['year'] : '' );
	return array(
		'' !== $url ? wp_make_link_relative( $url ) : 'https://www.imdb.com/title/' . $film['key'] . '/',
		preg_match( '/\ssrc="([^"]+)"/', $poster, $source ) ? html_entity_decode( $source[1], ENT_QUOTES, 'UTF-8' ) : $last,
	);
}

/** Write the files. The scheduled event runs this. */
function lunara_connect_films_build() {
	if ( get_transient( 'lunara_connect_films_busy' ) ) {
		lunara_connect_films_schedule();
		return;
	}
	set_transient( 'lunara_connect_films_busy', 1, 5 * MINUTE_IN_SECONDS );

	list( $folder ) = lunara_connect_films_folder();
	$ready          = '' !== $folder && wp_mkdir_p( $folder . '/thumbs' );
	$last           = $ready ? lunara_connect_films_data() : array();
	$web            = $ready ? lunara_connect_films_web() : array( 'films' => array(), 'reviewed' => 0, 'links' => array(), 'people' => array() );
	$posters        = array_column( $last['films'] ?? array(), 4, 2 );

	// How long one run may ask for films without a review. Their answers are kept, so the next run goes on.
	$until = time() + (int) apply_filters( 'lunara_connect_films_seconds', 20 );
	$late  = false;
	for ( $film = $web['reviewed']; $film < count( $web['films'] ) && ! $late; ++$film ) {
		$poster = $posters[ $web['films'][ $film ]['key'] ] ?? '';
		list( $web['films'][ $film ]['url'], $web['films'][ $film ]['poster'] ) = lunara_connect_films_visit( $web['films'][ $film ], 0 === strpos( $poster, '/' ) ? 'https://image.tmdb.org/t/p/w342' . $poster : $poster );
		$late = time() >= $until;
	}
	if ( ! $late ) {
		list( $thumbs, $missing, $late ) = lunara_review_wall_thumbs( $web['films'], $folder );
	}
	if ( $late ) {
		// Visitors keep what they have until every poster is here.
		lunara_connect_films_schedule();
	} else {
		lunara_connect_films_publish( $web, lunara_connect_films_places( $web, $last ), $thumbs, $folder );
		if ( $missing ) {
			lunara_connect_films_schedule( DAY_IN_SECONDS );
		}
	}
	delete_transient( 'lunara_connect_films_busy' );
}
add_action( LUNARA_CONNECT_FILMS_EVENT, 'lunara_connect_films_build' );

/**
 * The sheets and the list, and then the note that tells the pages about them.
 *
 * @param array<string,mixed>           $web    The web.
 * @param array<int,array{0:int,1:int}> $places Place of each film.
 * @param array<int,string>             $thumbs Film ID => small poster.
 * @param string                        $folder Folder of the files.
 */
function lunara_connect_films_publish( $web, $places, $thumbs, $folder ) {
	list( $small, $large, $extension, $cells ) = lunara_review_wall_sheets( $thumbs );

	$sheet = lunara_review_wall_write( $folder, 'posters', $extension, $small );
	$fine  = lunara_review_wall_write( $folder, 'posters-large', $extension, $large );
	$tmdb  = 'https://image.tmdb.org/t/p/';
	$films = array();
	foreach ( $web['films'] as $film => $row ) {
		$poster  = '' === $row['poster'] ? '' : lunara_review_wall_poster( $row['poster'], 342, 'w342' );
		$films[] = array(
			$row['film'],
			$row['year'],
			$row['key'],
			$row['url'],
			0 === strpos( $poster, $tmdb . 'w342/' ) ? substr( $poster, strlen( $tmdb . 'w342' ) ) : $poster,
			'' !== $sheet && isset( $cells[ $row['id'] ] ) ? $cells[ $row['id'] ] : -1,
			$places[ $film ][0],
			$places[ $film ][1],
		);
	}
	$data                  = array(
		'cell'     => LUNARA_REVIEW_WALL_CELL,
		'cost'     => LUNARA_CONNECT_FILMS_COST,
		'fine'     => $fine,
		'tmdb'     => $tmdb,
		'reviewed' => $web['reviewed'],
		'films'    => $films,
		'links'    => $web['links'],
		'people'   => $web['people'],
	);
	list( $pairs, $ends ) = lunara_connect_films_choose( $data, $web['films'] );
	$data['pairs']        = $pairs;

	$list = $pairs ? lunara_review_wall_write( $folder, 'films', 'json', (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) : '';
	if ( '' === $list && lunara_connect_films_state() ) {
		lunara_connect_films_schedule( DAY_IN_SECONDS ); // The last build stays until a new one works.
		return;
	}
	$before = get_option( LUNARA_CONNECT_FILMS_OPTION );
	$after  = array(
		'format'   => LUNARA_CONNECT_FILMS_FORMAT,
		'list'     => $list,
		'sheet'    => $sheet,
		'fine'     => $fine,
		'reviewed' => $web['reviewed'],
		'failed'   => '' === $list ? time() : 0,
	);
	if ( $after !== $before ) {
		update_option( LUNARA_CONNECT_FILMS_OPTION, $after, true );
	}
	if ( '' !== $list ) {
		update_option( LUNARA_CONNECT_FILMS_ENDS, $ends, false );
		lunara_review_wall_retire( $folder, $before, $after );
	}
}

/**
 * Where each review leads: three films a few steps away, by threads that are
 * mostly the critic's own words, and that start in different directions.
 *
 * @param array<string,mixed>            $data  The list.
 * @param array<int,array<string,mixed>> $films Films of the web, with their reviews and scores.
 * @return array{0:array<int,array{0:int,1:int}>,1:array<string,array<int,array{0:string,1:string,2:string}>>}
 *         The best pairs, and for the key of each film the key, the name and the kinds of the steps of three others.
 */
function lunara_connect_films_choose( $data, $films ) {
	$graph = lunara_connect_films_graph( $data );
	$used  = array();
	$best  = array();
	$ends  = array();
	for ( $from = 0; $from < $data['reviewed']; ++$from ) {
		$tree    = lunara_connect_films_tree( $graph, $from );
		$choices = array();
		for ( $to = 0; $to < $data['reviewed']; ++$to ) {
			$thread = $to === $from ? array() : lunara_connect_films_thread( $tree, $from, $to, $data );
			$steps  = count( $thread );
			if ( $steps < 3 || $steps > 6 ) {
				continue;
			}
			$kinds = array_column( $thread, 2 );
			$own   = count( array_filter( $kinds, static function ( $kind ) { return $kind < 4; } ) ) / $steps;
			$years = $films[ $from ]['year'] && $films[ $to ]['year'] ? abs( $films[ $from ]['year'] - $films[ $to ]['year'] ) : 0;
			// The page offers a thread when all of it is the critic's words, and no note tells an ending.
			$offer = 1.0 === (float) $own && ! array_filter( $thread, static function ( $step ) use ( $data ) { return isset( $data['links'][ $step[3] ][4] ); } );
			// Two films that are far apart in time, a thread that is easy to follow, and a film the critic likes.
			$choices[] = array( 3 * $own + min( 40, $years ) / 20 - abs( $steps - 4 ) / 2 + $films[ $to ]['score'] / 5 - 0.4 * ( $used[ $to ] ?? 0 ), $to, $offer, $kinds, $thread[0][1] );
		}
		usort(
			$choices,
			static function ( $a, $b ) {
				return $b[0] <=> $a[0] ?: $a[1] <=> $b[1];
			}
		);
		$taken = array();
		$three = array();
		foreach ( array( true, false ) as $apart ) {
			foreach ( $choices as $choice ) {
				if ( count( $three ) < 3 && ! isset( $three[ $choice[1] ] ) && ! ( $apart && isset( $taken[ $choice[4] ] ) ) ) {
					$taken[ $choice[4] ] = true;
					$three[ $choice[1] ] = array( $data['films'][ $choice[1] ][2], $data['films'][ $choice[1] ][0], implode( '', $choice[3] ) );
					$used[ $choice[1] ]  = ( $used[ $choice[1] ] ?? 0 ) + 1;
					if ( $choice[2] && ! isset( $best[ $from ] ) ) {
						$best[ $from ] = array( $from, $choice[1] );
					}
				}
			}
		}
		if ( $three ) {
			$ends[ $data['films'][ $from ][2] ] = array_values( $three );
		}
	}

	// A mixed order, and the same one in each build, so a new day brings a new pair.
	usort(
		$best,
		static function ( $a, $b ) use ( $data ) {
			return crc32( $data['films'][ $a[0] ][2] ) <=> crc32( $data['films'][ $b[0] ][2] );
		}
	);
	return array( $best, $ends );
}

/* ------------------------------------------------------------ The thread ---- */

/** @return array<string,mixed> The list of the current build; empty without one. */
function lunara_connect_films_data() {
	static $read = array();
	$state          = lunara_connect_films_state();
	list( $folder ) = lunara_connect_films_folder();
	if ( ! $state || '' === $folder ) {
		return array();
	}
	if ( ! isset( $read[ $state['list'] ] ) ) {
		$file                   = $folder . '/' . $state['list'];
		$data                   = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme's own build.
		$read[ $state['list'] ] = is_array( $data ) && ! empty( $data['pairs'] ) ? $data : array();
	}
	return $read[ $state['list'] ];
}

/**
 * Which films, people and years touch each other. People and years stand after
 * the films in the numbering. The script builds the same web in the same order.
 *
 * @param array<string,mixed> $data The list.
 * @return array<int,array<int,array{0:int,1:int,2:int}>> Node => neighbour, cost, and the number of the link or -1.
 */
function lunara_connect_films_graph( $data ) {
	$graph = array();
	$join  = static function ( $a, $b, $cost, $link ) use ( &$graph ) {
		$graph[ $a ][] = array( $b, $cost, $link );
		$graph[ $b ][] = array( $a, $cost, $link );
	};
	foreach ( $data['links'] as $number => $link ) {
		$join( $link[0], $link[1], LUNARA_CONNECT_FILMS_COST['link'][ $link[2] ] + ( isset( $link[4] ) ? LUNARA_CONNECT_FILMS_COST['secret'] : 0 ), $number );
	}
	$node = count( $data['films'] );
	foreach ( $data['people'] as $person ) {
		foreach ( array( 'directed', 'named' ) as $side => $how ) {
			foreach ( $person[ $side + 1 ] as $film ) {
				$join( $film, $node, LUNARA_CONNECT_FILMS_COST[ $how ], -1 );
			}
		}
		++$node;
	}
	for ( $film = 0; $film < $data['reviewed']; ++$film ) {
		if ( $data['films'][ $film ][1] ) {
			$join( $film, $node + $data['films'][ $film ][1], LUNARA_CONNECT_FILMS_COST['year'], -1 );
		}
	}
	return $graph;
}

/**
 * The cheapest way from one film to all others. The costs are whole numbers, so
 * films wait in a row for each cost, and two equal ways end the same everywhere.
 *
 * @param array<int,array<int,array{0:int,1:int,2:int}>> $graph The web.
 * @param int                                            $from  Film.
 * @return array<int,array{0:int,1:int}> Node => the node before it, and the link between them.
 */
function lunara_connect_films_tree( $graph, $from ) {
	$best  = array( $from => 0 );
	$back  = array();
	$rows  = array( array( $from ) );
	$limit = 0;
	for ( $cost = 0; $cost <= $limit; ++$cost ) {
		foreach ( $rows[ $cost ] ?? array() as $node ) {
			if ( $best[ $node ] !== $cost ) {
				continue;
			}
			foreach ( $graph[ $node ] ?? array() as $edge ) {
				$total = $cost + $edge[1];
				if ( ! isset( $best[ $edge[0] ] ) || $total < $best[ $edge[0] ] ) {
					$best[ $edge[0] ] = $total;
					$back[ $edge[0] ] = array( $node, $edge[2] );
					$rows[ $total ][] = $edge[0];
					$limit            = max( $limit, $total );
				}
			}
		}
	}
	return $back;
}

/**
 * The steps of one thread, from film to film.
 *
 * @param array<int,array{0:int,1:int}> $tree From lunara_connect_films_tree().
 * @param int                           $from First film.
 * @param int                           $to   Last film.
 * @param array<string,mixed>           $data The list.
 * @return array<int,array{0:int,1:int,2:int,3:int}> Film, next film, kind, and the number of the link or of the person.
 *         Kinds: 0 to 2 a pairing, 3 a sentence, 4 one director, 5 one name, 6 one year. Empty when nothing connects them.
 */
function lunara_connect_films_thread( $tree, $from, $to, $data ) {
	$films  = count( $data['films'] );
	$people = count( $data['people'] );
	$steps  = array();
	for ( $film = $to; $film !== $from; $film = $before ) {
		if ( ! isset( $tree[ $film ] ) ) {
			return array();
		}
		list( $before, $link ) = $tree[ $film ];
		$kind                  = $link < 0 ? 6 : $data['links'][ $link ][2];
		if ( $before >= $films ) {
			$person = $before - $films;
			$before = $tree[ $before ][0];
			if ( $person < $people ) {
				$link = $person;
				$kind = in_array( $before, $data['people'][ $person ][1], true ) && in_array( $film, $data['people'][ $person ][1], true ) ? 4 : 5;
			}
		}
		array_unshift( $steps, array( $before, $film, $kind, $link ) );
	}
	return $steps;
}

/**
 * The words for the steps. The script gets the same ones.
 *
 * @return array<string,mixed>
 */
function lunara_connect_films_says() {
	$moves = array_values( wp_list_pluck( lunara_debrief_method_roles(), 'label' ) );
	return array(
		'kinds'    => array_merge( $moves, array( __( 'A sentence', 'lunara-film' ), __( 'Same director', 'lunara-film' ), __( 'Same name', 'lunara-film' ), __( 'Same year', 'lunara-film' ) ) ),
		/* translators: %1$s: film. */
		'source'   => __( 'from the review of %1$s', 'lunara-film' ),
		/* translators: %1$s: director. */
		'directed' => __( '%1$s directed both films.', 'lunara-film' ),
		/* translators: 1: director, 2: film of the director, 3: another film. */
		'director' => __( '%1$s directed %2$s. The review of %3$s names %1$s.', 'lunara-film' ),
		/* translators: %1$s: a person. */
		'named'    => __( 'Both reviews name %1$s.', 'lunara-film' ),
		/* translators: %1$s: year. */
		'year'     => __( 'Both films came out in %1$s.', 'lunara-film' ),
		/* translators: %1$s: film. */
		'secret'   => __( 'This note can give away the ending of %1$s. Read it', 'lunara-film' ),
		'one'      => __( '1 step', 'lunara-film' ),
		/* translators: %1$s: number of steps. */
		'many'     => __( '%1$s steps', 'lunara-film' ),
		/* translators: 1: film, 2: film. */
		'route'    => __( 'from %1$s to %2$s', 'lunara-film' ),
		/* translators: 1: film, 2: film. */
		'none'     => __( 'No thread runs from %1$s to %2$s yet.', 'lunara-film' ),
		'unknown'  => __( 'No film with this name is on the map.', 'lunara-film' ),
		/* translators: %1$s: number of films. */
		'found'    => __( '%1$s films', 'lunara-film' ),
		'copied'   => __( 'The link is copied', 'lunara-film' ),
	);
}

/**
 * What one step says.
 *
 * @param array{0:int,1:int,2:int,3:int} $step A step of the thread.
 * @param array<string,mixed>            $data The list.
 * @return array{0:string,1:string,2:string} The label, whose words they are, and the words.
 */
function lunara_connect_films_say( $step, $data ) {
	$says                      = lunara_connect_films_says();
	list( $a, $b, $kind, $by ) = $step;
	$name                      = static function ( $film ) use ( $data ) {
		return $data['films'][ $film ][0];
	};
	if ( $kind < 4 ) {
		$link = $data['links'][ $by ];
		return array( $says['kinds'][ $kind ], sprintf( $says['source'], $name( $link[0] ) ), $link[3] );
	}
	if ( 6 === $kind ) {
		return array( $says['kinds'][6], '', sprintf( $says['year'], $data['films'][ $a ][1] ) );
	}
	$person = $data['people'][ $by ];
	if ( 4 === $kind ) {
		$words = sprintf( $says['directed'], $person[0] );
	} elseif ( in_array( $a, $person[1], true ) || in_array( $b, $person[1], true ) ) {
		$own   = in_array( $a, $person[1], true ) ? $a : $b;
		$words = sprintf( $says['director'], $person[0], $name( $own ), $name( $own === $a ? $b : $a ) );
	} else {
		$words = sprintf( $says['named'], $person[0] );
	}
	return array( $says['kinds'][ $kind ], '', $words );
}

/* ----------------------------------------------------------- The section ---- */

/**
 * The two films in the address, else the pair of the day. One film in the
 * address leads to the first of the three films that its review leads to.
 *
 * @param array<string,mixed> $data The list.
 * @return array{0:int,1:int,2:array<int,array{0:int,1:int,2:int,3:int}>} First film, last film, and the steps between them.
 */
function lunara_connect_films_asked( $data ) {
	$films = array_flip( array_column( $data['films'], 2 ) );
	$asked = array();
	foreach ( array( 'from', 'to' ) as $end ) {
		$key = isset( $_GET[ $end ] ) && is_string( $_GET[ $end ] ) ? sanitize_key( wp_unslash( $_GET[ $end ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a shared link, read only.
		if ( isset( $films[ $key ] ) ) {
			$asked[] = $films[ $key ];
		}
	}
	if ( ! $asked ) {
		$asked = $data['pairs'][ (int) wp_date( 'z' ) % count( $data['pairs'] ) ];
	} elseif ( ! isset( $asked[1] ) || $asked[1] === $asked[0] ) {
		$ends     = get_option( LUNARA_CONNECT_FILMS_ENDS );
		$lead     = $ends[ $data['films'][ $asked[0] ][2] ][0][0] ?? '';
		$asked[1] = $films[ $lead ] ?? (int) current( array_diff( array_column( $data['pairs'], 1 ), array( $asked[0] ) ) );
	}
	$tree = lunara_connect_films_tree( lunara_connect_films_graph( $data ), $asked[0] );
	return array( $asked[0], $asked[1], lunara_connect_films_thread( $tree, $asked[0], $asked[1], $data ) );
}

/** @return array{0:string,1:string} The answer: how many steps, and between which films. */
function lunara_connect_films_answer( $from, $to, $steps, $data ) {
	$says  = lunara_connect_films_says();
	$names = array( $data['films'][ $from ][0], $data['films'][ $to ][0] );
	if ( ! $steps ) {
		return array( '', vsprintf( $says['none'], $names ) );
	}
	return array( 1 === count( $steps ) ? $says['one'] : sprintf( $says['many'], number_format_i18n( count( $steps ) ) ), vsprintf( $says['route'], $names ) );
}

/**
 * One film on the thread, and what leads from it to the next one. The script
 * builds the same markup for the threads it finds.
 *
 * @param int                                 $film Film.
 * @param array{0:int,1:int,2:int,3:int}|null $step The step that starts here; null for the last film.
 * @param array<string,mixed>                 $data The list.
 */
function lunara_connect_films_stop( $film, $step, $data ) {
	$row = $data['films'][ $film ];
	?>
	<li class="lunara-connect-films-stop"<?php echo $step ? ' data-kind="' . (int) $step[2] . '"' : ''; ?>>
		<div class="lunara-connect-films-pin">
		<h3 class="lunara-connect-films-film"><a href="<?php echo esc_url( $row[3] ); ?>"><span><?php echo esc_html( $row[0] ); ?></span></a></h3>
		<?php if ( $step ) : ?>
			<?php list( $label, $source, $words ) = lunara_connect_films_say( $step, $data ); ?>
			<p class="lunara-connect-films-kind"><b><?php echo esc_html( $label ); ?></b> <?php echo esc_html( $source ); ?></p>
			<?php if ( $step[2] < 3 && isset( $data['links'][ $step[3] ][4] ) ) : ?>
				<details class="lunara-connect-films-secret">
					<summary><?php echo esc_html( sprintf( lunara_connect_films_says()['secret'], $data['films'][ $data['links'][ $step[3] ][0] ][0] ) ); ?></summary>
					<p class="lunara-connect-films-words"><?php echo esc_html( $words ); ?></p>
				</details>
			<?php else : ?>
				<p class="lunara-connect-films-words"><?php echo esc_html( $words ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		</div>
	</li>
	<?php
}

/**
 * Print the section: the two search fields, the map and one whole thread.
 *
 * @param array<string,string> $args { @type string $title Heading. @type string $copy Introduction. }
 * @return string '' before the first build.
 */
function lunara_render_connect_films( $args = array() ) {
	static $printed = 0;
	$data = lunara_connect_films_data();
	if ( ! $data ) {
		return '';
	}

	$state           = lunara_connect_films_state();
	list( , $base )  = lunara_connect_films_folder();
	list( $cell_width, $cell_height, $columns ) = $data['cell'];
	list( $from, $to, $steps )                  = lunara_connect_films_asked( $data );
	list( $count, $route )                      = lunara_connect_films_answer( $from, $to, $steps, $data );

	$anchor = 'connect-films' . ( $printed++ ? '-' . $printed : '' );
	$title  = ! empty( $args['title'] ) ? $args['title'] : __( 'Connect any two films', 'lunara-film' );
	$copy   = ! empty( $args['copy'] ) ? $args['copy'] : __( 'Every review ends with three more films, so one thread runs through them all. Choose two films, and follow it.', 'lunara-film' );
	$fields = array(
		'from' => array( __( 'From', 'lunara-film' ), $data['films'][ $from ] ),
		'to'   => array( __( 'To', 'lunara-film' ), $data['films'][ $to ] ),
	);

	ob_start();
	?>
	<section class="lunara-connect-films" id="<?php echo esc_attr( $anchor ); ?>" data-lunara-connect-films="<?php echo esc_url( $base . '/' . $state['list'] ); ?>" data-from="<?php echo esc_attr( $data['films'][ $from ][2] ); ?>" data-to="<?php echo esc_attr( $data['films'][ $to ][2] ); ?>" data-says="<?php echo esc_attr( (string) wp_json_encode( lunara_connect_films_says() ) ); ?>" aria-labelledby="<?php echo esc_attr( $anchor ); ?>-title">
		<div class="lunara-connect-films-inner">
			<header class="lunara-connect-films-head">
				<h2 class="lunara-connect-films-title" id="<?php echo esc_attr( $anchor ); ?>-title"><?php echo esc_html( $title ); ?></h2>
				<p class="lunara-connect-films-copy"><?php echo esc_html( $copy ); ?></p>
			</header>
			<div class="lunara-connect-films-ask">
				<?php foreach ( $fields as $end => $field ) : ?>
					<div class="lunara-connect-films-field">
						<label for="<?php echo esc_attr( $anchor . '-' . $end ); ?>"><?php echo esc_html( $field[0] ); ?></label>
						<input id="<?php echo esc_attr( $anchor . '-' . $end ); ?>" type="text" value="<?php echo esc_attr( $field[1][0] ); ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo esc_attr( $anchor . '-' . $end ); ?>-films" autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="done">
						<ul class="lunara-connect-films-found" id="<?php echo esc_attr( $anchor . '-' . $end ); ?>-films" role="listbox" aria-label="<?php esc_attr_e( 'Films', 'lunara-film' ); ?>" hidden></ul>
					</div>
				<?php endforeach; ?>
				<button type="button" class="lunara-connect-films-button lunara-connect-films-other"><?php esc_html_e( 'Two other films', 'lunara-film' ); ?></button>
				<span class="lunara-connect-films-spoken lunara-screen-reader-text" role="status"></span>
			</div>
			<div class="lunara-connect-films-map">
				<?php if ( '' !== $state['sheet'] ) : ?>
					<img class="lunara-connect-films-sheet" src="<?php echo esc_url( $base . '/' . $state['sheet'] ); ?>" alt="" width="<?php echo (int) ( $cell_width * $columns ); ?>" height="<?php echo (int) ( $cell_height * ( 1 + intdiv( max( array_column( $data['films'], 5 ) ), $columns ) ) ); ?>" loading="lazy" decoding="async">
				<?php endif; ?>
				<canvas class="lunara-connect-films-canvas" aria-hidden="true"></canvas>
			</div>
			<div class="lunara-connect-films-thread">
				<p class="lunara-connect-films-answer" role="status"><b><?php echo esc_html( $count ); ?></b> <span><?php echo esc_html( $route ); ?></span></p>
				<ol class="lunara-connect-films-stops" role="list">
					<?php
					foreach ( $steps as $step ) {
						lunara_connect_films_stop( $step[0], $step, $data );
					}
					lunara_connect_films_stop( $to, null, $data );
					?>
				</ol>
				<div class="lunara-connect-films-act">
					<button type="button" class="lunara-connect-films-button lunara-connect-films-other"><?php esc_html_e( 'Two other films', 'lunara-film' ); ?></button>
					<button type="button" class="lunara-connect-films-button lunara-connect-films-share"><?php esc_html_e( 'Share this thread', 'lunara-film' ); ?></button>
				</div>
			</div>
		</div>
	</section>
	<?php
	lunara_connect_films_assets();
	return (string) ob_get_clean();
}

/* ----------------------------------------------------- Where it stands ---- */

/**
 * The section as a block, on any page.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_connect_films( $attrs = array() ) {
	return lunara_render_connect_films(
		array(
			'title' => lunara_section_text( $attrs, 'title' ),
			'copy'  => lunara_section_text( $attrs, 'copy' ),
		)
	);
}

/** @return bool Whether this page prints the section: it holds the block, or it is the Debrief page in its own layout. */
function lunara_connect_films_on( $post ) {
	if ( ! $post instanceof WP_Post || ! lunara_connect_films_state() ) {
		return false;
	}
	return has_block( LUNARA_CONNECT_FILMS_BLOCK, $post ) || ( 'debrief' === lunara_page_canvas_kind( $post->ID ) && ! lunara_page_canvas_is_active( $post->ID ) );
}

/** @return string Address of the Debrief page when it shows the section, else ''. */
function lunara_connect_films_page_url() {
	$url = lunara_debrief_method_page_url();
	return '' !== $url && lunara_connect_films_on( get_page_by_path( 'debrief' ) ) ? $url : '';
}

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_connect_films_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-connect-films.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-connect-films', 'done' ) ) {
		wp_enqueue_style( 'lunara-connect-films', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-connect-films.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-connect-films', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-connect-films', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_connect_films_head() {
	if ( is_singular() && lunara_connect_films_on( get_queried_object() ) ) {
		lunara_print_cacheable_stylesheet( 'lunara-connect-films', 'assets/css/lunara-connect-films.css' );
	}
}
add_action( 'wp_head', 'lunara_connect_films_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the section yet. */
function lunara_connect_films_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-connect-films.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-connect-films', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_connect_films_editor_style', 41 );

/**
 * A shared thread shows its two films in the preview of the link.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_connect_films_share_tags( $tags ) {
	$post = is_singular() && isset( $_GET['from'], $_GET['to'] ) ? get_queried_object() : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a shared link, read only.
	$data = lunara_connect_films_on( $post ) ? lunara_connect_films_data() : array();
	if ( ! $data || ! is_array( $tags ) ) {
		return $tags;
	}
	list( $from, $to, $steps ) = lunara_connect_films_asked( $data );
	if ( $steps ) {
		/* translators: 1: film, 2: film, 3: number of steps, such as "3 steps". */
		$tags['og:title'] = sprintf( __( '%1$s to %2$s in %3$s', 'lunara-film' ), $data['films'][ $from ][0], $data['films'][ $to ][0], lunara_connect_films_answer( $from, $to, $steps, $data )[0] );
		$tags['og:url']   = add_query_arg( array( 'from' => $data['films'][ $from ][2], 'to' => $data['films'][ $to ][2] ), get_permalink( $post ) );
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_connect_films_share_tags', 20 );

/**
 * The end of a review: the three films that it leads to, each with the kinds of
 * the steps on the way.
 *
 * @param int $review_id Review.
 * @return string '' without a map, or when the Debrief page does not show it.
 */
function lunara_render_connect_films_ends( $review_id ) {
	$page = lunara_connect_films_page_url();
	$ends = '' !== $page ? get_option( LUNARA_CONNECT_FILMS_ENDS ) : array();
	$film = $ends ? lunara_review_wall_row( get_post( $review_id ) ) : array();
	if ( ! $film || empty( $ends[ $film['key'] ] ) ) {
		return '';
	}
	$says = lunara_connect_films_says();

	ob_start();
	?>
	<nav class="lunara-review-leads" aria-label="<?php esc_attr_e( 'Where this review leads', 'lunara-film' ); ?>">
		<?php /* translators: %s: film. */ ?>
		<h3 class="lunara-review-leads-title"><?php printf( esc_html__( 'Where %s leads', 'lunara-film' ), '<cite>' . esc_html( $film['film'] ) . '</cite>' ); ?></h3>
		<ul class="lunara-review-leads-list" role="list">
			<?php foreach ( $ends[ $film['key'] ] as $end ) : ?>
				<li>
					<a href="<?php echo esc_url( add_query_arg( array( 'from' => $film['key'], 'to' => $end[0] ), $page ) . '#connect-films' ); ?>" rel="nofollow">
						<span class="lunara-review-leads-thread" aria-hidden="true"><?php foreach ( str_split( $end[2] ) as $kind ) : ?><i data-kind="<?php echo (int) $kind; ?>"></i><?php endforeach; ?></span>
						<span class="lunara-review-leads-film"><?php echo esc_html( $end[1] ); ?></span>
						<span class="lunara-review-leads-steps"><?php echo esc_html( 1 === strlen( $end[2] ) ? $says['one'] : sprintf( $says['many'], number_format_i18n( strlen( $end[2] ) ) ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<a class="lunara-review-leads-any" href="<?php echo esc_url( add_query_arg( 'from', $film['key'], $page ) . '#connect-films' ); ?>" rel="nofollow"><?php echo esc_html__( 'Connect it to any film', 'lunara-film' ); ?></a>
	</nav>
	<?php
	return (string) ob_get_clean();
}
