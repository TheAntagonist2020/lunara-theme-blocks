<?php
/**
 * Live names (5.5.0): the people and the films that a text names.
 *
 * A review or a Journal article names people and films that other pieces on the
 * site hold something about: a review, an article, a portrait, an Oscar record.
 * This module finds those names, marks the first mention of each one in the
 * text, and keeps one list of what the site holds about them. Nobody types
 * anything for it.
 *
 * What counts as a name:
 *   - a director of a reviewed film, and everyone in the Oscars record;
 *   - a first name with a last name that two pieces or more write;
 *   - the film of a review, a film that two Debriefs name, and a title that two
 *     Journal articles set in italics.
 * A name is live only while it leads somewhere else than the page it stands on.
 *
 * A scheduled event reads all texts after a piece was published or changed, and
 * writes the list (JSON, uploads/lunara-names/) and the index that marks the
 * texts. A visitor's request only looks words up in that index. Before the
 * first build the texts stay as they are.
 *
 * Without JavaScript a name with a page of its own is a link to that page. The
 * script (assets/js/lunara-live-names.js) opens the card: beside the text where
 * a wide screen has room, from below on a phone.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_LIVE_NAMES_OPTION = 'lunara_live_names';
const LUNARA_LIVE_NAMES_INDEX  = 'lunara_live_names_index';
const LUNARA_LIVE_NAMES_EVENT  = 'lunara_live_names_build';

/** Raise this when the list, or the index, changes shape or holds an old number: both are then built again. */
const LUNARA_LIVE_NAMES_FORMAT = 3;

/** The texts that are read and marked. */
const LUNARA_LIVE_NAMES_TYPES = array( 'review', 'journal', 'post' );

/* -------------------------------------------------------------- The text ---- */

/**
 * Walk through the text of a page, piece by piece, and change what the visitor
 * says. Tags and comments stay as they are.
 *
 * @param string   $html  Text with tags.
 * @param callable $visit Gets one piece of text, whether it stands in italics, whether a link may stand there, the piece behind it, and the number of its paragraph; returns the text to print.
 * @return string
 */
function lunara_live_names_walk( $html, $visit ) {
	// No link inside a link, a heading or a control, and nothing in what is not read as text.
	$closed = array_flip( array( 'a', 'button', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'figcaption', 'label', 'summary', 'select', 'textarea', 'code', 'pre', 'script', 'style', 'template', 'noscript', 'svg', 'iframe', 'video', 'audio' ) );
	$blocks = array_flip( array( 'p', 'li', 'blockquote', 'div', 'figure', 'td', 'dd', 'section' ) );
	$parts  = array_values( array_filter( wp_html_split( (string) $html ), 'strlen' ) );
	$inside = 0;
	$italic = 0;
	$block  = 0;
	$out    = '';
	foreach ( $parts as $n => $part ) {
		if ( '<' !== $part[0] ) {
			$behind = $parts[ $n + 1 ] ?? '';
			$out   .= $visit( $part, $italic > 0, 0 === $inside, '' !== $behind && '/' === $behind[1] ? ( $parts[ $n + 2 ] ?? '' ) : '', $block );
			continue;
		}
		$out .= $part;
		if ( preg_match( '#^<(/?)([a-z][a-z0-9]*)#i', $part, $tag ) && '/>' !== substr( $part, -2 ) ) {
			$name = strtolower( $tag[2] );
			$step = '' === $tag[1] ? 1 : -1;
			if ( isset( $closed[ $name ] ) ) {
				$inside = max( 0, $inside + $step );
			} elseif ( 'em' === $name || 'i' === $name ) {
				$italic = max( 0, $italic + $step );
			} elseif ( 1 === $step && isset( $blocks[ $name ] ) ) {
				++$block;
			}
		}
	}
	return $out;
}

/**
 * A piece of text as a reader sees it, with straight apostrophes, and where each
 * place of it stands in the source.
 *
 * @param string $raw Text without tags.
 * @return array{0:string,1:array<int,array{0:int,1:int}>} The text, and [place in the text, place in the source] behind each change of length.
 */
function lunara_live_names_plain( $raw ) {
	$text = '';
	$map  = array( array( 0, 0 ) );
	$from = 0;
	preg_match_all( '/&(?:#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);|’|‘|\x{00A0}/iu', $raw, $found, PREG_OFFSET_CAPTURE );
	foreach ( $found[0] as list( $written, $at ) ) {
		$sign  = str_replace( array( '’', '‘', "\u{00A0}" ), array( "'", "'", ' ' ), html_entity_decode( $written, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$text .= substr( $raw, $from, $at - $from ) . $sign;
		$from  = $at + strlen( $written );
		$map[] = array( strlen( $text ), $from );
	}
	return array( strtr( $text . substr( $raw, $from ), "\n\r\t", '   ' ), $map );
}

/** @return int Where a place of the plain text stands in the source. */
function lunara_live_names_source( $map, $at ) {
	$last = $map[0];
	foreach ( $map as $step ) {
		if ( $step[0] > $at ) {
			break;
		}
		$last = $step;
	}
	return $last[1] + $at - $last[0];
}

/** @return string A title or a name as one key: no accents, no signs, small letters. */
function lunara_live_names_key( $title ) {
	$plain = str_replace( '&', ' and ', remove_accents( lunara_connect_films_plain( $title ) ) );
	return trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', strtolower( str_replace( "'", '', $plain ) ) ) );
}

/** @return bool Whether a year in brackets behind a title is another film's: "Dune (1984)" is not the film of 2021. */
function lunara_live_names_other_year( $year, $behind ) {
	return $year && preg_match( '/^["\'”]?\s*\((?:[^()]*?\D)?((?:18|19|20)\d\d)\b/u', $behind, $found ) && abs( (int) $found[1] - $year ) > 1;
}

/** Words that can stand before a last name and are no first name: "When Nolan", "Director Nolan". */
const LUNARA_LIVE_NAMES_STARTS = array( 'Actor', 'Actress', 'After', 'All', 'Also', 'Although', 'And', 'Another', 'As', 'At', 'Because', 'Before', 'Both', 'But', 'By', 'Can', 'Cinematographer', 'Composer', 'Could', 'Did', 'Director', 'Does', 'Editor', 'Even', 'Every', 'For', 'From', 'Had', 'Has', 'Here', 'How', 'If', 'In', 'Instead', 'Is', 'Just', 'Later', 'Like', 'Maybe', 'Meanwhile', 'Not', 'Now', 'Of', 'On', 'Once', 'Only', 'Or', 'Perhaps', 'Producer', 'Screenwriter', 'Since', 'So', 'Still', 'That', 'The', 'Then', 'There', 'This', 'Though', 'Through', 'To', 'Today', 'Under', 'Unless', 'Until', 'Was', 'Watch', 'Watching', 'What', 'Whatever', 'When', 'Where', 'Whether', 'Which', 'While', 'Who', 'Why', 'With', 'Without', 'Would', 'Writer', 'Yet' );

/**
 * The names of the index that stand in a piece of text, in their order.
 *
 * @param string                           $text   Plain text.
 * @param bool                             $italic Whether it stands in italics.
 * @param string                           $behind The text behind it.
 * @param array<string,array<string,mixed>> $index  `words`: first word => name as it is written => door, the longest name first. `titles`: key of a title => door.
 * @return array<int,array{0:int,1:int,2:array<int,mixed>}> Place, length and door: name or film, address, the only piece that names it or 0, year of a film, true for a last name, true for one that is also a word.
 */
function lunara_live_names_find( $text, $italic, $behind, $index ) {
	// In italics a title stands alone, so one word is enough there.
	if ( $italic && preg_match( '/^[\s("\'“]*([\p{Lu}\d].*?)[\s.,;:)"\'”]*$/u', $text, $title, PREG_OFFSET_CAPTURE ) ) {
		$door = $index['titles'][ lunara_live_names_key( $title[1][0] ) ] ?? null;
		if ( $door ) {
			return lunara_live_names_other_year( $door[3], $behind ) ? array() : array( array( $title[1][1], strlen( $title[1][0] ), $door ) );
		}
	}

	$found = array();
	$next  = 0;
	preg_match_all( "/(?<![\p{L}\p{M}\d'-])[\p{Lu}\d][\p{L}\p{M}\d]*+/u", $text, $words, PREG_OFFSET_CAPTURE );
	foreach ( $words[0] as list( $word, $at ) ) {
		if ( $at < $next || ! isset( $index['words'][ $word ] ) ) {
			continue;
		}
		foreach ( $index['words'][ $word ] as $written => $door ) {
			$written = (string) $written;
			$end     = $at + strlen( $written );
			if ( substr( $text, $at, strlen( $written ) ) !== $written || preg_match( "/\G-?[\p{L}\p{M}\d]/u", $text, $more, 0, $end ) ) {
				continue;
			}
			// "Mad Max: Fury Road" and "The Godfather Part II" are not the film that their first words name.
			if ( isset( $door[3] ) && ( preg_match( '/\G(?::| \d| (?:Part|II|III|IV|V)\b)/u', $text, $more, 0, $end ) || lunara_live_names_other_year( $door[3], $end < strlen( $text ) ? substr( $text, $end ) : $behind ) ) ) {
				continue;
			}
			// "Nolan" and "When Nolan" are Christopher Nolan, "Jonathan Nolan" is not.
			if ( isset( $door[4] ) && ( ( preg_match( "/(\p{Lu}[\p{L}\p{M}.'-]*) $/u", substr( $text, 0, $at ), $more ) && ! in_array( $more[1], LUNARA_LIVE_NAMES_STARTS, true ) ) || preg_match( '/\G \p{Lu}/u', $text, $more, 0, $end ) ) ) {
				continue;
			}
			// "And Stone waits" is Emma Stone. "Stone by stone" can be just a word.
			if ( isset( $door[5] ) && ! preg_match( '/[\p{Ll}\d,;:)]\s*$/u', substr( $text, 0, $at ) ) ) {
				continue;
			}
			$found[] = array( $at, strlen( $written ), $door );
			$next    = $end;
			break;
		}
	}
	return $found;
}

/* --------------------------------------------------- What the texts name ---- */

/**
 * First names of people of today who stand in no Oscar nomination. Everyone in
 * the record, and every director, brings a first name of their own.
 */
const LUNARA_LIVE_NAMES_FIRST = array( 'Anya', 'Aubrey', 'Ayo', 'Charli', 'Cristian', 'Dakota', 'Davika', 'Finn', 'Gaspar', 'Inde', 'Isabela', 'Jacob', 'Jenna', 'Jordana', 'Kaitlyn', 'Kantemir', 'Kasper', 'Kenji', 'Kit', 'Kyle', 'Leila', 'Letitia', 'Lily-Rose', 'Lukas', 'Mads', 'Maika', 'Maxime', 'Millicent', 'Milly', 'Minami', 'Mia', 'Naomi', 'Nicolas', 'Odessa', 'Pedro', 'Phoebe', 'Romain', 'Ryunosuke', 'Sadie', 'Samara', 'Selena', 'Skyler', 'Sydney', 'Tang', 'Tobey', 'Vicky', 'Vin', 'Willa', 'Xolo', 'Zoe' );

/** People whom everyone knows by one word. */
const LUNARA_LIVE_NAMES_ONE = array( 'Zendaya' );

/** Last names that mostly mean a company when they stand alone. */
const LUNARA_LIVE_NAMES_COMPANIES = array( 'Disney' );

/** A group of words with one of these is a place, a company or an event. */
const LUNARA_LIVE_NAMES_PLACES = array( 'academy', 'arts', 'avenue', 'award', 'awards', 'beach', 'bros', 'brothers', 'center', 'centre', 'church', 'cinema', 'city', 'club', 'college', 'company', 'county', 'day', 'entertainment', 'festival', 'film', 'films', 'fund', 'group', 'hall', 'hill', 'hills', 'hospital', 'hotel', 'house', 'institute', 'island', 'islands', 'lake', 'library', 'media', 'museum', 'network', 'park', 'pictures', 'press', 'prize', 'productions', 'records', 'river', 'road', 'school', 'square', 'station', 'street', 'studio', 'studios', 'theater', 'theatre', 'times', 'university', 'valley', 'war' );

/** Titles in italics that are where the news comes from, and not what it is about. */
const LUNARA_LIVE_NAMES_PRESS = array( 'bloomberg', 'cahiers du cinema', 'collider', 'deadline', 'empire', 'entertainment weekly', 'esquire', 'gq', 'indiewire', 'la times', 'le monde', 'los angeles times', 'new york times', 'people', 'puck', 'rolling stone', 'screen daily', 'screen international', 'semafor', 'sight and sound', 'the atlantic', 'the guardian', 'the hollywood reporter', 'the new york times', 'the new yorker', 'the playlist', 'the wrap', 'thewrap', 'time', 'total film', 'vanity fair', 'variety', 'vogue', 'vulture' );

/**
 * What the build reads of each published piece: its text in pieces, plain, with
 * a mark on what stands in italics.
 *
 * @return array<int,array{id:int,review:bool,title:string,url:string,date:string,text:array<int,array{0:string,1:bool,2:string}>}>
 */
function lunara_live_names_pieces() {
	$query  = new WP_Query(
		array(
			'post_type'              => LUNARA_LIVE_NAMES_TYPES,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'has_password'           => false,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		)
	);
	$pieces = array();
	foreach ( $query->posts as $post ) {
		$text = array();
		lunara_live_names_walk(
			$post->post_content,
			static function ( $raw, $italic, $open, $behind ) use ( &$text ) {
				list( $plain ) = lunara_live_names_plain( $raw );
				if ( '' !== trim( $plain ) ) {
					$text[] = array( $plain, $italic, $behind );
				}
				return '';
			}
		);
		$pieces[] = array(
			'id'     => (int) $post->ID,
			'review' => 'review' === $post->post_type,
			'title'  => lunara_connect_films_words( lunara_connect_films_plain( get_the_title( $post ) ) ),
			'url'    => wp_make_link_relative( get_permalink( $post ) ),
			'date'   => substr( (string) $post->post_date, 0, 10 ),
			'text'   => $text,
		);
	}
	return $pieces;
}

/**
 * The groups of words with a capital letter in a text, cut where a sentence or
 * a possessive ends.
 *
 * @param string $text Plain text.
 * @return array<int,array{0:array<int,string>,1:bool}> The words, and whether they stand inside a sentence.
 */
function lunara_live_names_groups( $text ) {
	$small  = 'de|del|della|der|den|di|du|la|le|van|von|dos|da|bin|al|el|ter';
	$groups = array();
	preg_match_all( "/(?<![\p{L}\p{M}\d'-])\p{Lu}[\p{L}\p{M}\d'.-]*+(?: (?:(?:$small) ){0,2}\p{Lu}[\p{L}\p{M}\d'.-]*+)*/u", $text, $found, PREG_OFFSET_CAPTURE );
	foreach ( $found[0] as list( $group, $at ) ) {
		$words  = array();
		$inside = (bool) preg_match( '/[A-Za-z\d\x80-\xFF,;)]\s*$/', substr( $text, 0, $at ) );
		foreach ( explode( ' ', $group ) as $word ) {
			$words[] = $word;
			// "Eastwood. Don Siegel" and "Mann's Heat" are two groups, "J. Edgar" and "Downey Jr." are not.
			if ( preg_match( "/(?:[.-]|'s?)$/", $word ) && ! preg_match( '/^(?:(?:\p{Lu}\.)+|Jr\.|Sr\.|St\.|Dr\.|Mr\.|Mrs\.|Ms\.)$/u', $word ) ) {
				$groups[] = array( $words, $inside );
				$inside   = (bool) preg_match( "/'s?$/", $word );
				$words    = array();
			}
		}
		if ( $words ) {
			$groups[] = array( $words, $inside );
		}
	}
	return $groups;
}

/** @return string The words as one name, without the signs behind it: "Eastwood's" is Eastwood. */
function lunara_live_names_name( $words ) {
	$name = implode( ' ', $words );
	return preg_match( '/ (?:Jr|Sr)\.$/', $name ) ? $name : (string) preg_replace( "/(?:'s|[.'-])+$/", '', $name );
}

/**
 * How the texts write the people that the site knows, and who and what else
 * they name often enough to count.
 *
 * @param array<int,array<string,mixed>> $pieces Pieces.
 * @param array<string,bool>             $people Keys of the people that the site knows.
 * @param array<string,bool>             $titles Keys of the films that the site knows.
 * @return array{people:array<string,array<string,int>>,titles:array<string,array<string,int>>,small:array<string,int>,first:array<string,bool>}
 *         Key => spelling => how often; the words that the texts write without a capital letter, and the first names.
 */
function lunara_live_names_discover( $pieces, $people, $titles ) {
	$first = array_fill_keys( array_map( 'lunara_live_names_key', (array) apply_filters( 'lunara_live_names_first', LUNARA_LIVE_NAMES_FIRST ) ), true );
	foreach ( $people as $key => $known ) {
		$first[ strtok( $key, ' ' ) ] = true;
	}
	unset( $first['the'], $first['king'] ); // "The Netherlands" and "King Vidor" are in the record.
	$places = array_flip( LUNARA_LIVE_NAMES_PLACES );
	$press  = array_flip( LUNARA_LIVE_NAMES_PRESS );
	$one    = array_fill_keys( LUNARA_LIVE_NAMES_ONE, true );

	$written = array(); // Key => spelling => how often.
	$loose   = array(); // Key of a title in italics => spelling => how often.
	$new     = array(); // Key of a name of its own => what is known of it.
	$in      = array(); // Key => piece => true, for both.
	$small   = array(); // Words that the texts also write without a capital letter.
	foreach ( $pieces as $p => $piece ) {
		foreach ( $piece['text'] as list( $text, $italic ) ) {
			if ( $italic && strlen( $text ) <= 70 && preg_match( '/^[\s("\'“]*([\p{Lu}\d].*?)[\s.,;:)"\'”]*$/u', $text, $found ) ) {
				$key = lunara_live_names_key( $found[1] );
				if ( strlen( $key ) > 1 && ! isset( $titles[ $key ] ) && ! isset( $press[ $key ] ) && ! is_numeric( $key ) ) {
					$loose[ $key ][ $found[1] ] = ( $loose[ $key ][ $found[1] ] ?? 0 ) + 1;
					$in[ 't' . $key ][ $p ]     = true;
				}
			}
			preg_match_all( "/(?<![\p{L}'-])\p{Ll}{2,}(?![\p{L}'-])/u", $text, $words );
			$small += array_flip( $words[0] );
			foreach ( lunara_live_names_groups( $text ) as list( $group, $inside ) ) {
				$count = count( $group );
				for ( $at = 0; $at < $count; ++$at ) {
					$start = lunara_live_names_key( $group[ $at ] );
					if ( isset( $one[ lunara_live_names_name( array( $group[ $at ] ) ) ] ) ) {
						$start = '';
						$name  = lunara_live_names_name( array( $group[ $at ] ) );
						$written[ lunara_live_names_key( $name ) ][ $name ] = 1 + ( $written[ lunara_live_names_key( $name ) ][ $name ] ?? 0 );
					}
					if ( $at === $count - 1 || ! isset( $first[ strtok( $start, ' ' ) ] ) || ( strlen( $start ) < 2 && '.' !== substr( $group[ $at ], -1 ) ) ) {
						continue;
					}
					for ( $length = min( 5, $count - $at ); $length > 1; --$length ) {
						$name = lunara_live_names_name( array_slice( $group, $at, $length ) );
						$key  = lunara_live_names_key( $name );
						if ( isset( $people[ $key ] ) ) {
							$written[ $key ][ $name ] = ( $written[ $key ][ $name ] ?? 0 ) + 1;
							$at                      += $length - 1;
							continue 2;
						}
					}
					// A first name, perhaps an initial or a "de", and a last name.
					for ( $length = 2; $at + $length < $count && preg_match( '/^(?:(?:\p{Lu}\.)+|St\.|\p{Ll}+)$/u', $group[ $at + $length - 1 ] ); ++$length ) {
						continue;
					}
					$name = lunara_live_names_name( array_slice( $group, $at, $length ) );
					$key  = lunara_live_names_key( $name );
					if ( isset( $titles[ $key ] ) || array_intersect_key( $places, array_flip( explode( ' ', $key ) ) ) ) {
						continue;
					}
					$new[ $key ]           = $new[ $key ] ?? array( 'written' => array(), 'inside' => false, 'more' => array() );
					$more                  = isset( $group[ $at + $length ] ) ? lunara_live_names_name( array( $group[ $at + $length ] ) ) : '';
					$in[ 'p' . $key ][ $p ] = true;
					$new[ $key ]['written'][ $name ] = ( $new[ $key ]['written'][ $name ] ?? 0 ) + 1;
					$new[ $key ]['more'][ $more ]    = ( $new[ $key ]['more'][ $more ] ?? 0 ) + 1;
					$new[ $key ]['inside']           = $new[ $key ]['inside'] || ( $inside && 0 === $at );
					$at                             += $length - 1;
				}
			}
		}
	}

	$loose = array_filter( $loose, static function ( $key ) use ( $in ) { return count( $in[ 't' . $key ] ) > 1; }, ARRAY_FILTER_USE_KEY );
	foreach ( $new as $key => $name ) {
		// "Will Nolan ever" starts a sentence, and "will" is a word. "Will Smith" stands inside one as well.
		if ( count( $in[ 'p' . $key ] ) < 2 || isset( $loose[ $key ] ) || ( isset( $small[ strtok( $key, ' ' ) ] ) && ! $name['inside'] ) ) {
			continue;
		}
		// "Sarah Michelle" is always "Sarah Michelle Gellar".
		arsort( $name['more'] );
		$more = (string) key( $name['more'] );
		$last = '' !== $more && current( $name['more'] ) > 0.6 * array_sum( $name['more'] ) ? ' ' . $more : '';
		foreach ( $name['written'] as $spelling => $times ) {
			$written[ lunara_live_names_key( $spelling . $last ) ][ $spelling . $last ] = $times;
		}
	}
	return array( 'people' => $written, 'titles' => $loose, 'small' => $small, 'first' => $first );
}

/**
 * The Oscars record by person and by film. Honorary and scientific awards are
 * no nominations, the Academy says the same of some other rows, and a country
 * stands in the record without being a person.
 *
 * @return array{people:array<int,array{id:string,name:string,rows:array<int,array<int,mixed>>}>,films:array<string,array<int,array<int,mixed>>>}
 *         Rows: year, race, film, IMDb ID of the film, whether it won, group of the race.
 */
function lunara_live_names_record() {
	$data = class_exists( 'AAT_Atlas' ) ? AAT_Atlas::data() : null;
	$out  = array( 'people' => array(), 'films' => array() );
	if ( ! is_array( $data ) || empty( $data['credits'] ) || empty( $data['names']['names'] ) ) {
		return $out;
	}
	$number = static function ( $packed, $kind ) {
		return '=' === substr( $packed, 0, 1 ) ? substr( $packed, 1 ) : $kind . str_pad( base_convert( $packed, 36, 10 ), 7, '0', STR_PAD_LEFT );
	};
	$films  = array( explode( '|', $data['films']['ids'] ), explode( '|', $data['films']['names'] ) );
	$people = array( explode( '|', $data['names']['ids'] ), explode( '|', $data['names']['names'] ) );
	$place  = array( 0, 0 ); // The next film and the next person that the credits meet for the first time.
	$read   = static function ( $token, $list ) use ( &$place ) {
		return '*' === $token ? $place[ $list ]++ : (int) base_convert( $token, 36, 10 );
	};
	$row     = 0;
	$credits = explode( ';', $data['credits'] );
	$others  = array_flip( (array) ( $data['unofficial'] ?? array() ) );
	foreach ( $data['ceremonies'] as $ceremony ) {
		for ( $n = 0; $n < $ceremony[3]; ++$n, ++$row ) {
			$race   = $data['races'][ ord( $data['race'][ $row ] ) - 35 ];
			$group  = $data['groups'][ $race[2] ];
			$tokens = explode( ',', $credits[ $row ] );
			$film   = '' === $tokens[0] ? null : $read( $tokens[0], 0 );
			$named  = array();
			foreach ( array_slice( $tokens, 1 ) as $token ) {
				$named[] = $read( $token, 1 );
			}
			if ( isset( $others[ $row ] ) || in_array( $group[0], array( 'honorary', 'science' ), true ) ) {
				continue;
			}
			$tt    = null === $film ? '' : $number( $films[0][ $film ], 'tt' );
			$entry = array( (string) $ceremony[1], $group[1], null === $film ? '' : $films[1][ $film ], $tt, '1' === $data['won'][ $row ], $group[0] );
			if ( '' !== $tt ) {
				$out['films'][ $tt ][] = $entry;
			}
			foreach ( $named as $person ) {
				if ( 0 === strpos( $people[0][ $person ], 'c.' ) || 'international' === $group[0] ) {
					continue;
				}
				if ( ! isset( $out['people'][ $person ] ) ) {
					$out['people'][ $person ] = array( 'id' => $number( $people[0][ $person ], 'nm' ), 'name' => $people[1][ $person ], 'rows' => array() );
				}
				$out['people'][ $person ]['rows'][] = $entry;
			}
		}
	}
	return $out;
}

/**
 * People with one old nomination, outside acting and directing, whom the texts
 * really mean. Checked by hand on December 24, 2026.
 */
const LUNARA_LIVE_NAMES_SURE = array( 'Akiva Goldsman', 'Andrea Arnold', 'Bruce Surtees', 'Busby Berkeley', 'Dashiell Hammett', 'David Frankel', 'Dody Dorn', 'Elliott Smith', 'Griffin Dunne', 'Hossein Amini', 'Jack N. Green', 'Jeff Fowler', 'Jeff Goldblum', 'Joe Johnston', 'John Milius', 'Joss Whedon', 'Julie Taymor', 'Leonard Bernstein', 'Peter Weller', 'Raymond Chandler', 'Richard LaGravenese', 'Richard Rodgers', 'Robert Evans', 'Sam Peckinpah', 'Steven Knight', 'Terry Gilliam', 'Todd Haynes', 'Tom Waits' );

/**
 * Which person of the record a text means. A name alone is no proof: the
 * record's Chris Evans made the effects of "Willow", and the texts mean the
 * actor.
 *
 * @param string                         $name   Name.
 * @param array<int,array<string,mixed>> $people The people of the record with this name.
 * @param array<string,true>             $films  IMDb IDs of the reviewed films that this person directed, or whose review names this person.
 * @return array<string,mixed> The person; empty when it is not sure.
 */
function lunara_live_names_identity( $name, $people, $films ) {
	$proved = array_filter( $people, static function ( $person ) use ( $films ) { return (bool) array_intersect_key( array_flip( array_column( $person['rows'], 3 ) ), $films ); } );
	if ( 1 === count( $proved ) ) {
		return reset( $proved );
	}
	if ( 1 !== count( $people ) ) {
		return array();
	}
	$person = reset( $people );
	$count  = count( $person['rows'] );
	$last   = (int) $person['rows'][ $count - 1 ][0];
	$seen   = array_intersect( array_column( $person['rows'], 5 ), array( 'directing', 'actor', 'actress', 'supporting-actor', 'supporting-actress' ) );
	$sure   = $seen || $count > 9 || ( $count > 1 && $last >= 1970 ) || $last >= (int) gmdate( 'Y' ) - 20 || in_array( $name, (array) apply_filters( 'lunara_live_names_sure', LUNARA_LIVE_NAMES_SURE ), true );
	return $sure ? $person : array();
}

/**
 * The directors whom a text can call by their last name alone: no one else in
 * the texts has it, few people in the record do, and it is neither a word nor
 * somebody's first name.
 *
 * @param array<string,array<string,mixed>> $people Key => person.
 * @param array<string,array<string,mixed>> $found  What lunara_live_names_discover() found.
 * @return array<string,string> Last name => key.
 */
function lunara_live_names_last( $people, $found ) {
	$with = array();
	foreach ( $people as $key => $person ) {
		$last                          = substr( (string) strrchr( ' ' . $key, ' ' ), 1 );
		$with[ $last ]['all'][ $key ]  = true;
		if ( isset( $person['directed'] ) || isset( $found['people'][ $key ] ) ) {
			$with[ $last ]['here'][] = $key;
		}
	}
	$names = array();
	foreach ( $with as $last => $some ) {
		$key = $some['here'][0] ?? '';
		if ( 1 === count( $some['here'] ?? array() ) && isset( $people[ $key ]['directed'] ) && count( $some['all'] ) < 4 && strlen( $last ) > 3 && ! isset( $found['small'][ $last ] ) && ! isset( $found['first'][ $last ] ) ) {
			$names[ substr( strrchr( ' ' . $people[ $key ]['name'], ' ' ), 1 ) ] = (string) $key;
		}
	}
	return $names;
}

/**
 * How the card writes a name: with the accents that a text can leave out, and
 * otherwise as most texts write it. The record has "Johann" as "Jóhann", but it
 * also has "Benicio Del Toro".
 *
 * @param array<string,int> $spellings Spelling => in how many places.
 * @return string
 */
function lunara_live_names_spelling( $spellings ) {
	uksort(
		$spellings,
		static function ( $a, $b ) use ( $spellings ) {
			return array( strlen( $b ) - mb_strlen( $b ), $spellings[ $b ] ) <=> array( strlen( $a ) - mb_strlen( $a ), $spellings[ $a ] );
		}
	);
	return (string) key( $spellings );
}

/**
 * Everyone and everything that the texts name, and which pieces do it.
 *
 * @param array<int,array<string,mixed>> $pieces  Pieces, newest first.
 * @param array<int,array<string,mixed>> $reviews Rows of the reviews (inc/review-wall.php), newest first.
 * @return array{people:array<string,array<string,mixed>>,films:array<string,array<string,mixed>>,index:array<string,array<string,mixed>>}
 */
function lunara_live_names_doors( $pieces, $reviews ) {
	$record = lunara_live_names_record();
	$people = array(); // Key => person.
	$films  = array(); // IMDb ID, "r" with the number of a review, or "film:" with a title => film.
	$titles = array(); // Key of a title => film; '' when two reviewed films share it.
	foreach ( $reviews as $r => $row ) {
		foreach ( lunara_connect_films_directors( $row['director'] ) as $name ) {
			$key                              = lunara_live_names_key( $name );
			$people[ $key ]['name']           = $people[ $key ]['name'] ?? $name;
			$people[ $key ]['directed'][ $r ] = $row['key'];
		}
		if ( ! isset( $films[ $row['key'] ] ) ) {
			$films[ $row['key'] ] = array( 'title' => $row['film'], 'year' => $row['year'], 'reviews' => array(), 'url' => $row['url'], 'poster' => '' );
			$key                  = lunara_live_names_key( $row['film'] );
			$titles[ $key ]       = isset( $titles[ $key ] ) ? '' : $row['key'];
		}
		$films[ $row['key'] ]['reviews'][] = $r;
	}
	// In italics a text calls "Avengers: Endgame" also "Endgame".
	$short = array();
	foreach ( $films as $id => $film ) {
		$short[ lunara_live_names_key( (string) strrchr( $film['title'], ':' ) ) ][] = $id;
	}
	foreach ( $short as $key => $ids ) {
		if ( 1 === count( $ids ) && strlen( $key ) > 5 ) {
			$titles[ $key ] = $titles[ $key ] ?? $ids[0];
		}
	}
	foreach ( $record['people'] as $person ) {
		$key = lunara_live_names_key( $person['name'] );
		if ( strpos( $key, ' ' ) || isset( $people[ $key ] ) ) {
			$people[ $key ]['name']     = $people[ $key ]['name'] ?? lunara_connect_films_plain( $person['name'] );
			$people[ $key ]['record'][] = $person;
		}
	}
	// The films without a review that hold two Debriefs together (inc/connect-films.php).
	$web = lunara_connect_films_data();
	foreach ( array_slice( $web['films'] ?? array(), $web['reviewed'] ?? 0 ) as $film ) {
		$title = (string) preg_replace( '/ \(\d{4}\)$/', '', $film[0] );
		$key   = lunara_live_names_key( $title );
		if ( isset( $titles[ $key ] ) || isset( $films[ $film[2] ] ) ) {
			continue;
		}
		$titles[ $key ]    = $film[2];
		$films[ $film[2] ] = array( 'title' => $title, 'year' => $film[1], 'reviews' => array(), 'url' => '/' === substr( $film[3], 0, 1 ) ? $film[3] : '', 'poster' => $film[4] );
	}

	$found = lunara_live_names_discover( $pieces, $people, $titles );
	$index = array( 'words' => array(), 'titles' => array() );
	foreach ( $found['titles'] as $key => $spellings ) {
		$title          = lunara_live_names_spelling( $spellings );
		$id             = 'film:' . $title;
		$titles[ $key ] = $id;
		$films[ $id ]   = array( 'title' => $title, 'year' => 0, 'reviews' => array(), 'url' => '', 'poster' => '', 'written' => array_keys( $spellings ) );
	}
	$put    = static function ( $written, $door ) use ( &$index ) {
		if ( preg_match( '/^[\p{Lu}\d][\p{L}\p{M}\d]*+/u', $written, $first ) ) {
			$index['words'][ $first[0] ][ $written ] = $door;
		}
	};
	foreach ( $found['people'] as $key => $spellings ) {
		$people[ $key ]['name'] = lunara_live_names_spelling( $spellings + array( $people[ $key ]['name'] ?? '' => 0 ) );
		foreach ( array_keys( $spellings ) as $written ) {
			$put( (string) $written, array( (string) $key ) );
		}
	}
	foreach ( lunara_live_names_last( $people, $found ) as $written => $key ) {
		$put( (string) $written, array( (string) $key, '', 0, null, true ) );
	}
	$not = (array) apply_filters( 'lunara_connect_films_characters', LUNARA_CONNECT_FILMS_CHARACTERS );
	foreach ( array_filter( $titles ) as $key => $id ) {
		$door                    = array( $id, '', 0, $films[ $id ]['year'] );
		$index['titles'][ $key ] = $door;
		// Without italics one word is mostly just a word, and some titles are a character's name.
		foreach ( $films[ $id ]['written'] ?? array( lunara_connect_films_plain( $films[ $id ]['title'] ) ) as $written ) {
			if ( strlen( $written ) >= 8 && strpos( $written, ' ' ) && ! in_array( $written, $not, true ) ) {
				$put( $written, $door );
			}
		}
	}
	foreach ( $index['words'] as $first => $names ) {
		uksort( $names, static function ( $a, $b ) { return strlen( $b ) <=> strlen( $a ); } );
		$index['words'][ $first ] = $names;
	}

	// The same search as on the page says which piece names whom, so the two never disagree.
	foreach ( $pieces as $p => $piece ) {
		foreach ( $piece['text'] as list( $text, $italic, $behind ) ) {
			foreach ( lunara_live_names_find( $text, $italic, $behind, $index ) as $hit ) {
				if ( isset( $hit[2][3] ) ) {
					$films[ $hit[2][0] ]['pieces'][ $p ] = $films[ $hit[2][0] ]['pieces'][ $p ] ?? substr( $text, $hit[0], $hit[1] );
				} else {
					$people[ $hit[2][0] ]['pieces'][ $p ] = $people[ $hit[2][0] ]['pieces'][ $p ] ?? substr( $text, $hit[0], $hit[1] );
				}
			}
		}
	}
	return array( 'people' => $people, 'films' => $films, 'index' => $index, 'record' => $record['films'], 'small' => $found['small'], 'first' => $found['first'] );
}

/**
 * The list for the card, the critic's sentences, and the index that marks the
 * texts.
 *
 * @param array<int,array<string,mixed>> $pieces  Pieces, newest first.
 * @param array<int,array<string,mixed>> $reviews Rows of the reviews, newest first.
 * @return array{0:array<string,mixed>,1:array<string,array<int,string>>,2:array<string,array<string,mixed>>}
 */
function lunara_live_names_list( $pieces, $reviews ) {
	$doors    = lunara_live_names_doors( $pieces, $reviews );
	$articles = array();
	$of       = array(); // Piece => its place among the reviews, or -1, -2, … among the articles.
	$places   = array_flip( array_column( $reviews, 'id' ) );
	foreach ( $pieces as $p => $piece ) {
		if ( isset( $places[ $piece['id'] ] ) ) {
			$of[ $p ] = $places[ $piece['id'] ];
		} else {
			$articles[] = array( $piece['title'], $piece['url'], $piece['date'] );
			$of[ $p ]   = - count( $articles );
		}
	}
	$said  = array(); // Name => review => the name as it is written there.
	$named = static function ( $id, $in, $own ) use ( $of, &$said ) {
		$lists = array( array(), array() );
		foreach ( $in as $p => $written ) {
			if ( $of[ $p ] < 0 ) {
				$lists[1][] = - $of[ $p ] - 1;
				continue;
			}
			$said[ $id ][ $of[ $p ] ] = $written;
			if ( ! in_array( $of[ $p ], $own, true ) ) {
				$lists[0][] = $of[ $p ];
			}
		}
		return $lists;
	};
	$oscars = static function ( $rows, $more ) {
		return $rows ? array( count( $rows ), count( array_filter( array_column( $rows, 4 ) ) ), $more ) : array();
	};
	$short  = static function ( $row ) {
		while ( in_array( end( $row ), array( '', 0, array() ), true ) ) {
			array_pop( $row );
		}
		return $row;
	};

	$archives = lunara_live_names_archives();
	$list     = array( 'reviews' => array(), 'articles' => $articles, 'people' => array(), 'films' => array() );
	$door_of  = array();
	foreach ( $doors['people'] as $key => $person ) {
		if ( empty( $person['pieces'] ) ) {
			continue;
		}
		$name              = $person['name'];
		$directed          = array_keys( $person['directed'] ?? array() );
		list( $in, $told ) = $named( $name, $person['pieces'], $directed );
		$films             = array_fill_keys( array_column( array_intersect_key( $reviews, array_flip( array_merge( $directed, $in ) ) ), 'key' ), true );
		$found             = lunara_live_names_identity( $name, $person['record'] ?? array(), $films );
		$rows              = $found['rows'] ?? array();
		$url               = $archives[ $key ] ?? ( $found ? '/oscars/name/' . $found['id'] . '/' : '' );
		// Wins first, then the newest.
		usort( $rows, static function ( $a, $b ) { return array( $b[4], (int) $b[0] ) <=> array( $a[4], (int) $a[0] ); } );
		$list['people'][ $name ] = array(
			$directed,
			$in,
			$told,
			$url,
			$found['id'] ?? '',
			$oscars( $rows, array_map( static function ( $row ) { return array( $row[0], $row[1], $row[2], $row[4] ? 1 : 0 ); }, array_slice( $rows, 0, 4 ) ) ),
		);
		// A name with one place on the site leads nowhere from there.
		$one             = 1 === count( $directed ) + count( $in ) + count( $told ) && ! $found;
		$door_of[ $key ] = array( $name, $url, $one ? $pieces[ array_key_first( $person['pieces'] ) ]['id'] : 0 );
	}
	foreach ( $doors['films'] as $id => $film ) {
		list( $in, $told ) = $named( $id, array_diff_key( $film['pieces'] ?? array(), array_flip( array_keys( array_intersect( $of, $film['reviews'] ) ) ) ), array() );
		if ( ! $film['reviews'] && count( $in ) + count( $told ) < 2 ) {
			continue;
		}
		$door_of[ $id ] = array( $id, $film['url'], 0, $film['year'] );
		$rows           = $doors['record'][ $id ] ?? array();
		$won            = array_column( array_filter( $rows, static function ( $row ) { return $row[4]; } ), 1 );
		if ( $in || $told || $rows ) {
			$list['films'][ $id ] = $short( array( $film['reviews'], $in, $told, $oscars( $rows, array_values( array_unique( $won ) ) ), $film['reviews'] ? '' : $film['title'], $film['reviews'] ? 0 : $film['year'], $film['reviews'] ? '' : $film['poster'], $film['reviews'] ? '' : $film['url'] ) );
		}
	}

	$index = $doors['index'];
	$keep  = static function ( $names ) use ( $door_of ) {
		return array_filter( array_map( static function ( $door ) use ( $door_of ) { return isset( $door_of[ $door[0] ] ) ? $door_of[ $door[0] ] + $door : null; }, $names ) );
	};
	$index['words']  = array_filter( array_map( $keep, $index['words'] ) );
	$index['titles'] = $keep( $index['titles'] );
	$index['common'] = array();
	foreach ( array_keys( $list['people'] ) as $name ) {
		$word = (string) substr( (string) strrchr( ' ' . lunara_live_names_last_of( $name ), ' ' ), 1 );
		$key  = lunara_live_names_key( $word );
		// "Bong" stands first in his own name, and in nobody else's.
		if ( isset( $doors['small'][ $key ] ) || ( isset( $doors['first'][ $key ] ) && 0 !== strpos( $name, $word . ' ' ) ) ) {
			$index['common'][ $word ] = true;
		}
	}

	return array( $list, lunara_live_names_lines( $said, $reviews ), $index );
}

/** @return array<string,string> Key of a director => address of the archive with their reviews. */
function lunara_live_names_archives() {
	$terms    = taxonomy_exists( 'lunara_director' ) ? get_terms( array( 'taxonomy' => 'lunara_director', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) ) : array();
	$archives = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$names = lunara_connect_films_directors( $term->name );
		$url   = get_term_link( $term );
		foreach ( is_string( $url ) ? $names : array() as $name ) {
			$key = lunara_live_names_key( $name );
			// An archive of their own comes before one that they share.
			if ( ! isset( $archives[ $key ] ) || ( 1 === count( $names ) && ! $archives[ $key ][1] ) ) {
				$archives[ $key ] = array( wp_make_link_relative( $url ), 1 === count( $names ) );
			}
		}
	}
	return array_map( static function ( $archive ) { return $archive[0]; }, $archives );
}

/**
 * What the critic says about someone or something in each review: the first
 * sentence with the name. A review that tells the ending keeps its sentences.
 *
 * @param array<string,array<int,string>> $said    Name => review => the name as it is written there.
 * @param array<int,array<string,mixed>>  $reviews Rows of the reviews.
 * @return array<string,array<int,string>> Name => review => sentence, with a line on each side of the name: "|Nolan| cuts".
 */
function lunara_live_names_lines( $said, $reviews ) {
	$by = array();
	foreach ( $said as $name => $places ) {
		foreach ( $places as $r => $written ) {
			$by[ $r ][ $name ] = $written;
		}
	}
	$lines = array();
	foreach ( $by as $r => $names ) {
		$row        = $reviews[ $r ];
		$paragraphs = lunara_connect_films_paragraphs( get_post( $row['id'] ) );
		if ( lunara_connect_films_spoils( $row, $paragraphs ) ) {
			continue;
		}
		foreach ( $names as $name => $written ) {
			foreach ( $paragraphs as $text ) {
				$at = strpos( $text, $written );
				if ( false === $at ) {
					continue;
				}
				$sentence = lunara_connect_films_sentence( $text, $at );
				// A few words say nothing, and a sentence that runs on is a paragraph.
				if ( strlen( $sentence ) >= 40 && strlen( $sentence ) <= 420 ) {
					$at                   = strpos( $sentence, $written );
					$lines[ $name ][ $r ] = lunara_connect_films_words( substr( $sentence, 0, $at ) . '|' . $written . '|' . substr( $sentence, $at + strlen( $written ) ) );
					break;
				}
			}
		}
	}
	return $lines;
}

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_live_names_folder() {
	return array_map( static function ( $wall ) { return '' === $wall ? '' : str_replace( '/lunara-wall', '/lunara-names', $wall ); }, lunara_review_wall_folder() );
}

/** @return array<string,mixed> The build visitors get; empty before the first one. */
function lunara_live_names_state() {
	$state = get_option( LUNARA_LIVE_NAMES_OPTION );
	return is_array( $state ) && ! empty( $state['list'] ) && LUNARA_LIVE_NAMES_FORMAT === $state['format'] ? $state : array();
}

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_live_names_schedule( $delay = MINUTE_IN_SECONDS ) {
	if ( ! wp_next_scheduled( LUNARA_LIVE_NAMES_EVENT ) ) {
		wp_schedule_single_event( time() + $delay, LUNARA_LIVE_NAMES_EVENT );
	}
}

/** The Wall is built after a review or its poster changes, the film map knows films without a review, and the Oscars Ledger counts its awards again after a correction. All of them plan this build too. */
function lunara_live_names_after_others() {
	lunara_live_names_schedule();
}
add_action( LUNARA_REVIEW_WALL_EVENT, 'lunara_live_names_after_others', 20 );
add_action( 'add_option_' . LUNARA_CONNECT_FILMS_OPTION, 'lunara_live_names_after_others' );
add_action( 'update_option_' . LUNARA_CONNECT_FILMS_OPTION, 'lunara_live_names_after_others' );
add_action( 'aat_reporting_tables_rebuilt', 'lunara_live_names_after_others' );

/** A piece is published, changed or taken down. */
function lunara_live_names_on_status( $new_status, $old_status, $post ) {
	if ( in_array( $post->post_type, LUNARA_LIVE_NAMES_TYPES, true ) && in_array( 'publish', array( $new_status, $old_status ), true ) ) {
		lunara_live_names_schedule();
	}
}
add_action( 'transition_post_status', 'lunara_live_names_on_status', 10, 3 );

/** A published piece is deleted without the trash. */
function lunara_live_names_on_delete( $post_id, $post ) {
	lunara_live_names_on_status( '', $post->post_status, $post );
}
add_action( 'deleted_post', 'lunara_live_names_on_delete', 10, 2 );

/** The first build, and a new one after the format changed. One that could not be written waits a day. */
function lunara_live_names_ensure() {
	if ( lunara_live_names_state() ) {
		return;
	}
	$state = get_option( LUNARA_LIVE_NAMES_OPTION );
	if ( is_array( $state ) && LUNARA_LIVE_NAMES_FORMAT === $state['format'] && $state['failed'] > time() - DAY_IN_SECONDS ) {
		return;
	}
	lunara_live_names_schedule( 0 );
}
add_action( 'init', 'lunara_live_names_ensure', 112 );

/** Write the files. The scheduled event runs this. */
function lunara_live_names_build() {
	if ( get_transient( 'lunara_live_names_busy' ) ) {
		lunara_live_names_schedule();
		return;
	}
	set_transient( 'lunara_live_names_busy', 1, 5 * MINUTE_IN_SECONDS );

	list( $folder ) = lunara_live_names_folder();
	$reviews        = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_review_wall_rows() : array();
	$file           = '';
	if ( $reviews ) {
		list( $list, $lines, $index ) = lunara_live_names_list( lunara_live_names_pieces(), $reviews );

		$tmdb          = 'https://image.tmdb.org/t/p/';
		$list['tmdb']  = $tmdb;
		$list['faces'] = lunara_live_names_faces( array_filter( array_column( $list['people'], 4 ) ) );
		foreach ( $reviews as $row ) {
			$poster            = '' === $row['poster'] ? '' : lunara_review_wall_poster( $row['poster'], 342, 'w342' );
			$list['reviews'][] = array(
				$row['film'],
				$row['year'],
				$row['score'],
				$row['url'],
				$row['take'],
				0 === strpos( $poster, $tmdb . 'w342/' ) ? substr( $poster, strlen( $tmdb . 'w342' ) ) : $poster,
				$row['director'],
				$row['key'],
			);
		}
		$fine = lunara_live_names_write( $folder, 'lines', $lines );
		$file = '' === $fine ? '' : lunara_live_names_write( $folder, 'names', $list );
	}

	$before = get_option( LUNARA_LIVE_NAMES_OPTION );
	if ( '' === $file && lunara_live_names_state() ) {
		lunara_live_names_schedule( DAY_IN_SECONDS ); // The last build stays until a new one works.
	} else {
		$after = array(
			'format' => LUNARA_LIVE_NAMES_FORMAT,
			'list'   => $file,
			'fine'   => $fine ?? '', // The sentences, under a name that lunara_review_wall_retire() keeps.
			'failed' => '' === $file ? time() : 0,
		);
		if ( '' !== $file ) {
			update_option( LUNARA_LIVE_NAMES_INDEX, $index, false );
			lunara_review_wall_retire( $folder, $before, $after );
		}
		if ( $after !== $before ) {
			update_option( LUNARA_LIVE_NAMES_OPTION, $after, true );
		}
	}
	delete_transient( 'lunara_live_names_busy' );
}
add_action( LUNARA_LIVE_NAMES_EVENT, 'lunara_live_names_build' );

/** @return string The name of the file with this content, or '' when it could not be written. */
function lunara_live_names_write( $folder, $name, $content ) {
	return lunara_review_wall_write( $folder, $name, 'json', (string) wp_json_encode( $content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
}

/**
 * The portraits that the site holds, as crops for the card.
 *
 * @param array<string,string> $ids Name => IMDb ID.
 * @return array<string,string> IMDb ID => address.
 */
function lunara_live_names_faces( $ids ) {
	$faces = array();
	foreach ( class_exists( 'AAT_Atlas' ) && method_exists( 'AAT_Atlas', 'faces' ) ? array_chunk( array_values( array_unique( $ids ) ), AAT_Atlas::FACES_MAX ) : array() as $some ) {
		foreach ( AAT_Atlas::faces( $some )['faces'] ?? array() as $id => $url ) {
			$url  = html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );
			$wide = lunara_image_source_size_from_url( $url )['width'];
			// Most portraits are 200 pixels wide. The CDN would only blow those up.
			$crop         = $wide >= 300 ? html_entity_decode( lunara_image_cdn_crop_url( $url, 300, 450 ), ENT_QUOTES, 'UTF-8' ) : '';
			$faces[ $id ] = '' !== $crop ? $crop : $url;
		}
	}
	return $faces;
}

/* -------------------------------------------------------------- The page ---- */

/** @return bool Whether this page shows one text with live names. */
function lunara_live_names_on() {
	return is_singular( LUNARA_LIVE_NAMES_TYPES ) && ! is_feed() && ! post_password_required( get_queried_object_id() ) && lunara_live_names_state();
}

/** @return string The last name in a name: "del Toro" for Benicio del Toro, "Downey" for Robert Downey Jr., "Bong" for Bong Joon-ho, '' for one word. */
function lunara_live_names_last_of( $name ) {
	if ( preg_match( '/^(\p{Lu}\p{Ll}+) \p{Lu}\p{Ll}+-\p{Ll}+$/u', $name, $found ) ) {
		return $found[1];
	}
	$name = (string) preg_replace( '/ (?:[JS]r\.?|I{2,3}|IV)$/', '', $name );
	return preg_match( "/ ((?:\p{Ll}[\p{L}']* )*[^ ]+)$/u", $name, $found ) ? $found[1] : '';
}

/**
 * Make the first mention of each name a door. Its first mention in each later
 * paragraph gets a mark that nobody sees: from it, the card beside the text
 * knows whom the reader reads about. There, the last name alone is enough.
 *
 * @param string                              $html  Text with tags.
 * @param array<string,array<string,mixed>>   $index The index.
 * @param int                                 $id    Post.
 * @param string                              $own   Its film, when it is a review.
 * @return string
 */
function lunara_live_names_mark( $html, $index, $id, $own ) {
	$seen = array( $own => -1 ); // Name => the paragraph of its last mark; -1 for none at all.
	$last = array();             // Last name => who has it in this text; two people with one last name need their first names.
	return lunara_live_names_walk(
		$html,
		static function ( $raw, $italic, $open, $behind, $block ) use ( $index, $id, &$seen, &$last ) {
			if ( ! $open ) {
				return $raw;
			}
			list( $plain, $map ) = lunara_live_names_plain( $raw );
			$out  = '';
			$from = 0;
			foreach ( lunara_live_names_find( $plain, $italic, $behind, lunara_live_names_with( $index, $last ) ) as list( $at, $length, $door ) ) {
				$family = isset( $door[3] ) || $italic ? '' : lunara_live_names_last_of( $door[0] );
				if ( '' !== $family && ! isset( $door[4] ) && ! in_array( $family, LUNARA_LIVE_NAMES_COMPANIES, true ) ) {
					$last[ $family ][ $door[0] ] = $door;
				}
				$before = $seen[ $door[0] ] ?? null;
				if ( $block === $before || -1 === $before || $id === $door[2] ) {
					continue;
				}
				// "del Toro" is one name, also where the search finds it by its large letter.
				$more = strlen( $family ) - $length;
				if ( isset( $door[4] ) && $more > 0 && $at >= $more && substr( $plain, $at - $more, strlen( $family ) ) === $family ) {
					$at     -= $more;
					$length += $more;
				}
				$seen[ $door[0] ] = $block;
				$start            = lunara_live_names_source( $map, $at );
				$end              = lunara_live_names_source( $map, $at + $length );
				$tag              = null === $before && '' !== $door[1] ? 'a' : 'span';
				$out             .= substr( $raw, $from, $start - $from ) . '<' . $tag . ' class="lunara-name' . ( null === $before ? '' : '-again' ) . '"' . ( 'a' === $tag ? ' href="' . esc_url( $door[1] ) . '"' : '' ) . ' data-lunara-name="' . esc_attr( $door[0] ) . '">' . substr( $raw, $start, $end - $start ) . '</' . $tag . '>';
				$from             = $end;
			}
			return $out . substr( $raw, $from );
		}
	);
}

/**
 * The index with the last names of the people whom a text has named so far.
 *
 * @param array<string,array<string,mixed>>            $index The index.
 * @param array<string,array<string,array<int,mixed>>> $last  Last name => name => door.
 * @return array<string,array<string,mixed>>
 */
function lunara_live_names_with( $index, $last ) {
	foreach ( $last as $family => $doors ) {
		$word = (string) substr( (string) strrchr( ' ' . $family, ' ' ), 1 );
		$door = 1 === count( $doors ) ? array( 3 => null, 4 => true ) + reset( $doors ) : null;
		if ( $door && isset( $index['common'][ $word ] ) ) {
			$door[5] = true;
		}
		foreach ( array_unique( array( $word, ucfirst( $family ) ) ) as $written ) {
			if ( ! preg_match( '/^\p{Lu}[\p{L}\p{M}\d]*+/u', $written, $first ) ) {
				continue;
			}
			$names = $index['words'][ $first[0] ] ?? array();
			unset( $names[ $written ] );
			$index['words'][ $first[0] ] = $names + ( $door ? array( $written => $door ) : array() );
		}
	}
	return $index;
}

/**
 * The names in the text of a review or an article, and what the script needs to
 * open them.
 *
 * @param string $html Text of the page.
 * @return string
 */
function lunara_live_names_in_text( $html ) {
	if ( ! lunara_live_names_on() || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $html;
	}
	$index = get_option( LUNARA_LIVE_NAMES_INDEX );
	if ( ! is_array( $index ) || empty( $index['words'] ) ) {
		return $html;
	}
	$post   = get_queried_object();
	$own    = 'review' === $post->post_type ? lunara_review_wall_key( $post->ID ) : '';
	$marked = lunara_live_names_mark( $html, $index, (int) $post->ID, $own );
	return $marked === $html ? $html : $marked . lunara_live_names_holder();
}
add_filter( 'the_content', 'lunara_live_names_in_text', 30 );

/** @return array<string,string|array<int,string>> The words that the script puts on the card. Pairs are for one and for many. */
function lunara_live_names_says() {
	return array(
		'names'    => __( 'Names in this text', 'lunara-film' ),
		/* translators: 1: number of a name in the text, 2: number of names in the text. */
		'place'    => __( '%1$s of %2$s', 'lunara-film' ),
		'before'   => __( 'Previous name in the text', 'lunara-film' ),
		'after'    => __( 'Next name in the text', 'lunara-film' ),
		'close'    => __( 'Close', 'lunara-film' ),
		'hide'     => __( 'Hide this card', 'lunara-film' ),
		'show'     => __( 'Show who this is about', 'lunara-film' ),
		/* translators: %1$s: a person or a film. */
		'back'     => __( 'Back to %1$s', 'lunara-film' ),
		/* translators: %1$s: number of films. */
		'films'    => array( __( '1 film reviewed', 'lunara-film' ), __( '%1$s films reviewed', 'lunara-film' ) ),
		/* translators: %1$s: average score. */
		'average'  => __( '%1$s ★ average', 'lunara-film' ),
		/* translators: %1$s: number of reviews. */
		'named'    => array( __( 'Named in 1 review', 'lunara-film' ), __( 'Named in %1$s reviews', 'lunara-film' ) ),
		/* translators: %1$s: number of articles. */
		'articles' => array( __( '1 Journal article', 'lunara-film' ), __( '%1$s Journal articles', 'lunara-film' ) ),
		/* translators: %1$s: number of nominations. */
		'nominated' => array( __( '1 Oscar nomination', 'lunara-film' ), __( '%1$s Oscar nominations', 'lunara-film' ) ),
		/* translators: 1: number of Oscars, 2: number of nominations. */
		'won'      => array( __( 'Won 1 Oscar, %2$s nominations', 'lunara-film' ), __( 'Won %1$s Oscars, %2$s nominations', 'lunara-film' ) ),
		'winner'   => __( 'Won', 'lunara-film' ),
		/* translators: %1$s: director. */
		'by'       => __( 'Directed by %1$s', 'lunara-film' ),
		/* translators: %1$s: score. */
		'stars'    => __( '%1$s out of 5 stars', 'lunara-film' ),
		'directed' => __( 'Directed', 'lunara-film' ),
		'in'       => __( 'Named in', 'lunara-film' ),
		/* translators: %1$s: film. */
		'read'     => __( 'Read the review of %1$s', 'lunara-film' ),
		'journal'  => __( 'In the Journal', 'lunara-film' ),
		'story'    => __( 'The story so far', 'lunara-film' ),
		'with'     => __( 'Often in the same reviews', 'lunara-film' ),
		'inside'   => __( 'Named in the review', 'lunara-film' ),
		'record'   => __( 'Full Oscar record', 'lunara-film' ),
		/* translators: %1$s: director. */
		'archive'  => __( 'All reviews of films by %1$s', 'lunara-film' ),
	);
}

/** @return string What the script needs: the addresses of the list and of the sentences, and the words. */
function lunara_live_names_holder() {
	list( , $folder ) = lunara_live_names_folder();
	$state            = lunara_live_names_state();
	return '<div hidden data-lunara-live-names="' . esc_url( $folder . '/' . $state['list'] ) . '" data-lines="' . esc_url( $folder . '/' . $state['fine'] ) . '" data-says="' . esc_attr( (string) wp_json_encode( lunara_live_names_says() ) ) . '"></div>';
}

/** The script, on each page with a text. */
function lunara_live_names_script() {
	$script = lunara_live_names_on() ? lunara_resolve_theme_asset( 'assets/js/lunara-live-names.js' ) : array();
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-live-names', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-live-names', 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_live_names_script', 20 );

/** The names have their look before the text shows. */
function lunara_live_names_head() {
	if ( lunara_live_names_on() ) {
		lunara_print_cacheable_stylesheet( 'lunara-live-names', 'assets/css/lunara-live-names.css' );
	}
}
add_action( 'wp_head', 'lunara_live_names_head', 1011 );
