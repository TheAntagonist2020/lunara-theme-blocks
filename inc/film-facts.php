<?php
/**
 * What the site knows about a film today (5.12.0): where it plays in the United
 * States, and its poster.
 *
 * The Movie Database (TMDB) answers both, with the key that the Oscars plugin
 * already has. Its list of services comes from JustWatch. A scheduled event asks
 * about each film that a Debrief names, once a day. A visitor's request never
 * asks. Each answer keeps its date, and an old answer is no answer.
 *
 * TMDB knows the day on which a film opened, not where it plays tonight. So the
 * words are "Opened in U.S. theaters December 19", and they leave after some
 * weeks.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_FILM_FACTS       = 'lunara_film_facts';
const LUNARA_FILM_FACTS_EVENT = 'lunara_film_facts_ask';

/** A film is asked about again after 20 hours. An answer from more than 14 days ago is not shown. */
const LUNARA_FILM_FACTS_EVERY = 20 * HOUR_IN_SECONDS;
const LUNARA_FILM_FACTS_FRESH = 14 * DAY_IN_SECONDS;

/**
 * How many days after its first night a film counts as one in theaters: when a
 * reader can rent it at home, and while there is no place at home yet. Then how
 * many days after it came back, and how far ahead a date is news. Only a film
 * that is some years old comes back: a second day of a new one is often the day
 * of another cut at home, with the wrong kind at TMDB.
 */
const LUNARA_FILM_RUN   = 45;
const LUNARA_FILM_ALONE = 90;
const LUNARA_FILM_AGAIN = 14;
const LUNARA_FILM_AHEAD = 120;
const LUNARA_FILM_OLD   = 5 * 365;

/** Packages of TV channels, and the apps of such channels. Few readers have them, so they stand behind the other services. */
const LUNARA_FILM_TV = '/^(?:fubo|philo|sling tv|youtube tv|directv(?: stream)?|spectrum on demand|tnt|tbs|tcm|fxnow|amc|usa network|syfy|bravo tv|lifetime|a&e|history|adult swim|trutv|abc|nbc|cbs|fox|freeform)$/i';

/* --------------------------------------------------------------- Asking ---- */

/**
 * All answers.
 *
 * @param array<string,mixed>|null $new The answers of a round that just ended.
 * @return array{films:array<string,array<string,mixed>>,services:array<int,array{0:string,1:string}>}
 */
function lunara_film_facts( $new = null ) {
	static $facts = null;
	if ( null !== $new || null === $facts ) {
		$facts = null !== $new ? $new : get_option( LUNARA_FILM_FACTS );
		$facts = is_array( $facts ) ? $facts : array( 'films' => array(), 'services' => array() );
	}
	return $facts;
}

/** @return array<int,string> The IMDb number of each film that a Debrief names, from the newest review on. */
function lunara_film_facts_films() {
	$films   = array();
	$reviews = get_posts(
		array(
			'post_type'      => 'review',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'has_password'   => false,
			'fields'         => 'ids',
		)
	);
	update_meta_cache( 'post', $reviews );
	foreach ( $reviews as $id ) {
		$films[] = lunara_review_wall_key( $id );
		$films   = array_merge( $films, array_column( lunara_connect_films_pairings( $id ), 'tt' ) );
	}
	return array_values( array_unique( preg_grep( '/^tt\d{6,10}$/', $films ) ) );
}

/**
 * Ask TMDB.
 *
 * @param string               $path Path after the version.
 * @param array<string,string> $args Query.
 * @return array<string,mixed>|null An empty array when TMDB does not know it, null when TMDB does not answer now.
 */
function lunara_film_facts_get( $path, $args = array() ) {
	$oscars = lunara_get_oscars_plugin();
	$key    = $oscars && is_callable( array( $oscars, 'get_tmdb_api_key' ) ) ? (string) $oscars->get_tmdb_api_key() : '';
	if ( '' === $key ) {
		return null;
	}
	$answer = wp_remote_get( 'https://api.themoviedb.org/3/' . $path . '?' . http_build_query( $args + array( 'api_key' => $key ), '', '&' ), array( 'timeout' => 8 ) );
	$code   = is_wp_error( $answer ) ? 0 : (int) wp_remote_retrieve_response_code( $answer );
	$data   = 200 === $code ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;
	return 404 === $code ? array() : ( is_array( $data ) ? $data : null );
}

/**
 * Ask about one film.
 *
 * @param string                              $tt       IMDb number.
 * @param string                              $id       Its place at TMDB from the last answer, '' when it is new.
 * @param array<int,array{0:string,1:string}> $services Name and logo of each service. New ones join.
 * @return array<string,mixed>|null Null when TMDB does not answer now.
 */
function lunara_film_facts_ask_one( $tt, $id, &$services ) {
	if ( '' === $id ) {
		$found = lunara_film_facts_get( 'find/' . $tt, array( 'external_source' => 'imdb_id' ) );
		if ( null === $found ) {
			return null;
		}
		// One episode has the picture and the places of its series (5.15.0).
		foreach ( array( 'movie' => 'id', 'tv' => 'id', 'tv_episode' => 'show_id' ) as $kind => $field ) {
			$number = (int) ( $found[ $kind . '_results' ][0][ $field ] ?? 0 );
			$id     = '' === $id && $number ? strtok( $kind, '_' ) . '/' . $number : $id;
		}
		if ( '' === $id ) {
			return array( 'id' => '', 'names' => array() );
		}
	}

	$film = lunara_film_facts_get( $id, array( 'append_to_response' => 'watch/providers,release_dates,alternative_titles' ) );
	if ( null === $film ) {
		return null;
	}
	// TMDB can join two entries. Then the number leads nowhere, or to another film, and the next round looks for the film again.
	if ( ! $film || ( ! empty( $film['imdb_id'] ) && $tt !== $film['imdb_id'] ) ) {
		return array( 'id' => '', 'names' => array() );
	}

	$facts = array( 'id' => $id, 'names' => lunara_film_names( $film ), 'year' => (int) substr( (string) ( $film['release_date'] ?? '' ), 0, 4 ) );
	if ( preg_match( '#^/[\w-]+\.(?:jpg|jpeg|png|webp)$#', (string) ( $film['poster_path'] ?? '' ) ) ) {
		$facts['poster'] = $film['poster_path'];
	}
	// 2 is a limited release in theaters, 3 a wide one, and 4 the first day at home.
	foreach ( (array) ( $film['release_dates']['results'] ?? array() ) as $country ) {
		foreach ( 'US' === ( $country['iso_3166_1'] ?? '' ) ? (array) ( $country['release_dates'] ?? array() ) : array() as $release ) {
			$day  = substr( (string) ( $release['release_date'] ?? '' ), 0, 10 );
			$type = (int) ( $release['type'] ?? 0 );
			if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $day ) ) {
				continue;
			}
			if ( 4 === $type ) {
				$facts['home'][] = $day;
			} elseif ( 2 === $type || 3 === $type ) {
				$facts['theaters'][ $day ] = max( $type, $facts['theaters'][ $day ] ?? 0 );
			}
		}
	}
	$offers = $film['watch/providers'] ?? lunara_film_facts_get( $id . '/watch/providers' );
	if ( null === $offers ) {
		return null;
	}
	$offers = (array) ( $offers['results']['US'] ?? array() );
	foreach ( array( 'flatrate', 'free', 'ads', 'rent', 'buy' ) as $kind ) {
		$list = array_filter( (array) ( $offers[ $kind ] ?? array() ), static function ( $service ) { return ! empty( $service['provider_id'] ) && ! empty( $service['provider_name'] ); } );
		usort( $list, static function ( $a, $b ) { return ( $a['display_priority'] ?? 999 ) <=> ( $b['display_priority'] ?? 999 ); } );
		foreach ( $list as $service ) {
			$facts[ $kind ][]                             = (int) $service['provider_id'];
			$services[ (int) $service['provider_id'] ] = array( trim( (string) $service['provider_name'] ), (string) ( $service['logo_path'] ?? '' ) );
		}
	}
	return $facts;
}

/** @return array<int,string> The names of a film as keys: here, in its own country, and the other ones in English. */
function lunara_film_names( $film ) {
	$names = array( $film['title'] ?? $film['name'] ?? '', $film['original_title'] ?? $film['original_name'] ?? '' );
	foreach ( (array) ( $film['alternative_titles']['titles'] ?? $film['alternative_titles']['results'] ?? array() ) as $other ) {
		if ( in_array( $other['iso_3166_1'] ?? '', array( 'US', 'GB' ), true ) ) {
			$names[] = $other['title'] ?? '';
		}
	}
	return array_slice( array_values( array_unique( array_filter( array_map( 'lunara_live_names_key', $names ), 'strlen' ) ) ), 0, 10 );
}

/**
 * One round: the films with the oldest answers first, for some seconds. The
 * first rounds follow each other until TMDB was asked about each film. A film
 * that gets no answer keeps its last one, which gets older until it is not shown,
 * and an hour later it comes after all others.
 */
function lunara_film_facts_ask() {
	$facts = lunara_film_facts();
	$films = lunara_film_facts_films();
	$kept  = array_intersect_key( $facts['films'], array_flip( $films ) ); // A film that no Debrief names any more leaves.
	$due   = array();
	foreach ( $films as $tt ) {
		$at = $kept[ $tt ]['at'] ?? 0;
		if ( $at < time() - LUNARA_FILM_FACTS_EVERY || ! isset( $kept[ $tt ]['names'] ) ) { // An answer from before 5.13.1 has no names.
			$due[ $tt ] = max( $at, $kept[ $tt ]['tried'] ?? 0 );
		}
	}
	asort( $due );

	$stop   = time() + (int) apply_filters( 'lunara_film_facts_seconds', 20 );
	$silent = 0; // After 3 films in a row without an answer, TMDB itself does not answer now.
	foreach ( array_keys( $due ) as $tt ) {
		if ( time() >= $stop || 3 === $silent ) {
			break;
		}
		$film        = lunara_film_facts_ask_one( $tt, $kept[ $tt ]['id'] ?? '', $facts['services'] );
		$silent      = null === $film ? $silent + 1 : 0;
		$kept[ $tt ] = null === $film ? array( 'tried' => time() ) + ( $kept[ $tt ] ?? array() ) : array( 'at' => time() ) + $film;
		unset( $due[ $tt ] );
	}
	$facts['films'] = $kept;
	update_option( LUNARA_FILM_FACTS, $facts, false );
	lunara_film_facts( $facts );
	wp_schedule_single_event( time() + ( $due && 3 > $silent ? MINUTE_IN_SECONDS : HOUR_IN_SECONDS ), LUNARA_FILM_FACTS_EVENT );
}
add_action( LUNARA_FILM_FACTS_EVENT, 'lunara_film_facts_ask' );

/** Each round plans the next one. This starts the first, and starts again after a round that broke. */
function lunara_film_facts_ensure() {
	if ( ! wp_next_scheduled( LUNARA_FILM_FACTS_EVENT ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, LUNARA_FILM_FACTS_EVENT );
	}
}
add_action( 'init', 'lunara_film_facts_ensure', 115 );

/** A new review, or a new pairing, brings films that nobody asked about. The Wall and the film map are built then too. */
function lunara_film_facts_soon() {
	wp_clear_scheduled_hook( LUNARA_FILM_FACTS_EVENT );
	wp_schedule_single_event( time() + MINUTE_IN_SECONDS, LUNARA_FILM_FACTS_EVENT );
}
add_action( LUNARA_CONNECT_FILMS_EVENT, 'lunara_film_facts_soon', 20 );

/* --------------------------------------------------------- What it says ---- */

/** 5.20.7: another poster of the same film, where the first one at TMDB shows what no page of the site shows. */
const LUNARA_FILM_POSTERS = array(
	'tt4781612' => '/7oeqqW8rwvaArVJS2bj0oKWPlfy.jpg', // Imperium (2016): the first one is a large swastika.
);

/** @return string The path of the poster at TMDB, '' without one. A poster does not get old. */
function lunara_film_poster( $tt ) {
	return LUNARA_FILM_POSTERS[ $tt ] ?? (string) ( lunara_film_facts()['films'][ $tt ]['poster'] ?? '' );
}

/**
 * Whether the IMDb number of a film leads to another film. One wrong digit in a
 * Debrief would bring the picture, the places and the Oscars of that other one.
 * A film has several names ("Mad Max 2" is "The Road Warrior"), so one of them
 * with half of the words is enough. A film with the same name from another time
 * is another film.
 *
 * @param string $tt    IMDb number.
 * @param string $title Title in the Debrief.
 * @param int    $year  Year in the Debrief, or 0.
 * @return bool
 */
function lunara_film_is_another( $tt, $title, $year ) {
	$film = lunara_film_facts()['films'][ $tt ] ?? array();
	if ( empty( $film['names'] ) ) {
		return false;
	}
	if ( $year && $film['year'] && abs( $year - $film['year'] ) > 2 ) {
		return true;
	}
	$words = static function ( $key ) { return array_values( array_diff( explode( ' ', $key ), array( '', 'a', 'an', 'and', 'of', 'the' ) ) ); };
	$own   = $words( lunara_live_names_key( $title ) );
	foreach ( $own ? $film['names'] : array() as $name ) {
		$same = count( array_intersect( $own, $words( $name ) ) );
		if ( $same && $same * 2 >= min( count( $own ), count( $words( $name ) ) ) ) {
			return false;
		}
	}
	return (bool) $own;
}

/** @return string A day as "December 19". */
function lunara_film_day( $day ) {
	return wp_date( _x( 'F j', 'a day without its year', 'lunara-film' ), strtotime( $day . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
}

/**
 * What can be said about theaters: when the film opens, or that it opened some
 * weeks ago. The source does not know whether it still plays.
 *
 * @param array<string,int>   $days  U.S. days in theaters => 2 for a limited release, 3 for a wide one.
 * @param array<string,array> $kinds Services that have the film now, by kind. When it is one for subscribers, the weeks in theaters are over.
 * @return string '' when the film is not one in theaters.
 */
function lunara_film_theaters( $days, $kinds ) {
	$today = wp_date( 'Y-m-d' );
	$run   = empty( $kinds['stream'] ) ? ( $kinds ? LUNARA_FILM_RUN : LUNARA_FILM_ALONE ) : -1;
	$shift = static function ( $day, $count ) { return gmdate( 'Y-m-d', strtotime( $day . ' UTC' ) + $count * DAY_IN_SECONDS ); };

	// A limited release and a wide one some days later are one run. A run of its own begins when the film comes back after a long time.
	$runs = array();
	$last = '';
	ksort( $days );
	foreach ( $days as $day => $type ) {
		if ( '' === $last || $shift( $last, 300 ) < $day ) {
			$runs[] = array();
		}
		$runs[ count( $runs ) - 1 ] += array( $type => $day );
		$last                        = $day;
	}
	while ( $runs && min( end( $runs ) ) > $shift( $today, LUNARA_FILM_AHEAD ) ) {
		array_pop( $runs );
	}
	if ( ! $runs ) {
		return '';
	}
	$wide    = end( $runs )[3] ?? '';
	$limited = end( $runs )[2] ?? '';
	$limited = '' !== $wide && $limited >= $wide ? '' : $limited;
	$first   = '' !== $limited ? $limited : $wide;

	if ( count( $runs ) > 1 && min( $runs[0] ) > $shift( $today, -LUNARA_FILM_OLD ) ) {
		$words = '';
	} elseif ( count( $runs ) > 1 ) {
		/* translators: %s: day. */
		$words = $first > $today ? __( 'Returns to U.S. theaters %s', 'lunara-film' ) : ( $shift( $first, LUNARA_FILM_AGAIN ) >= $today ? __( 'Returned to U.S. theaters %s', 'lunara-film' ) : '' );
	} elseif ( '' !== $limited && $wide > $today ) {
		/* translators: 1: day of the limited release, 2: day of the wide release. */
		$words = $limited > $today ? __( 'Opens in select U.S. theaters %1$s, wide release %2$s', 'lunara-film' ) : __( 'Opened in select U.S. theaters %1$s, wide release %2$s', 'lunara-film' );
	} elseif ( $first > $today ) {
		/* translators: %s: day. */
		$words = '' !== $limited ? __( 'Opens in select U.S. theaters %s', 'lunara-film' ) : __( 'Opens in U.S. theaters %s', 'lunara-film' );
	} else {
		$first = '' !== $wide ? $wide : $limited;
		/* translators: %s: day. */
		$words = $run < 0 || $shift( $first, $run ) < $today ? '' : ( '' !== $wide ? __( 'Opened in U.S. theaters %s', 'lunara-film' ) : __( 'Opened in select U.S. theaters %s', 'lunara-film' ) );
	}
	return sprintf( $words, lunara_film_day( $first ), lunara_film_day( '' !== $wide ? $wide : $first ) );
}

/**
 * The name of a service, as people say it. The way that a reader pays for it
 * leaves: "Peacock Premium" and "Peacock Premium Plus" are Peacock.
 *
 * @param string $name Name at TMDB.
 * @return string
 */
function lunara_film_service_name( $name ) {
	do {
		$before = $name;
		$name   = trim( (string) preg_replace( '/ (?:amazon channel|apple tv channel|roku premium channel|(?:standard |basic )?with ads|with showtime|premium plus|premium|essential|standard|free)$/i', '', $name ) );
	} while ( $before !== $name );
	$said = array(
		'Amazon Prime Video' => 'Prime Video',
		'Amazon Video'       => 'Amazon',
		'Apple TV Store'     => 'Apple TV',
		'Fandango At Home'   => 'Fandango at Home',
		'Google Play Movies' => 'Google Play',
		'Tubi TV'            => 'Tubi',
		'fuboTV'             => 'Fubo',
	);
	return $said[ $name ] ?? (string) preg_replace( '/ plus$/i', '+', $name );
}

/** @return string The name of a service without spaces and capitals: all its ways to pay have the same one. */
function lunara_film_service_key( $name ) {
	return str_replace( ' ', '', strtolower( lunara_film_service_name( $name ) ) );
}

/**
 * The logo of each service. "HBO Max Amazon Channel" has a logo with both names
 * on it. The service itself has the shortest name, and its logo stands for all.
 *
 * @param array<int,array{0:string,1:string}> $services Name and logo of all services that a film has.
 * @return array<string,string> Key of a service => path of its logo.
 */
function lunara_film_service_logos( $services ) {
	static $from  = null;
	static $logos = array();
	if ( $from !== $services ) {
		$from  = $services;
		$logos = array();
		usort( $services, static function ( $a, $b ) { return strlen( $b[0] ) <=> strlen( $a[0] ); } );
		foreach ( $services as $service ) {
			if ( '' !== $service[1] ) {
				$logos[ lunara_film_service_key( $service[0] ) ] = $service[1];
			}
		}
	}
	return $logos;
}

/**
 * The page of a service that finds a film, for a service whose address takes
 * its name. The others open from the page of the film at TMDB.
 *
 * @param string $service Name at TMDB.
 * @param string $film    Film.
 * @param string $page    The page at TMDB.
 * @return string
 */
function lunara_film_service_url( $service, $film, $page ) {
	foreach ( 'YouTube TV' === $service ? array() : lunara_get_review_where_provider_catalog() as $key => $known ) {
		if ( false !== strpos( $known['url'], '%s' ) && preg_match( '/(?<![a-z0-9])' . preg_quote( $key, '/' ) . '(?![a-z0-9])/i', $service ) ) {
			return str_replace( '%s', rawurlencode( $film ), $known['url'] );
		}
	}
	return $page;
}

/**
 * Where a film plays in the United States, by the last answer.
 *
 * @param string $tt IMDb number.
 * @return array{at:int,page:string,theaters:string,home:string,kinds:array<string,array<int,array{0:string,1:string}>>}|array{} Empty without a fresh answer.
 */
function lunara_film_where( $tt ) {
	$facts = lunara_film_facts();
	$film  = $facts['films'][ $tt ] ?? array();
	if ( empty( $film['id'] ) || $film['at'] < time() - LUNARA_FILM_FACTS_FRESH ) {
		return array();
	}

	$services = static function ( $ids ) use ( $facts ) {
		$one = array();
		foreach ( $ids as $id ) {
			$name = lunara_film_service_name( $facts['services'][ $id ][0] ?? '' );
			$key  = lunara_film_service_key( $name );
			$one += '' !== $name ? array( $key => array( $name, lunara_film_service_logos( $facts['services'] )[ $key ] ?? '' ) ) : array();
		}
		return $one;
	};
	$rent  = $services( $film['rent'] ?? array() );
	$buy   = $services( $film['buy'] ?? array() );
	$kinds = array( 'stream' => $services( $film['flatrate'] ?? array() ) );
	$kinds['free'] = array_diff_key( $services( $film['free'] ?? array() ), $kinds['stream'] );
	$kinds['ads']  = array_diff_key( $services( $film['ads'] ?? array() ), $kinds['stream'], $kinds['free'] );
	$kinds['both'] = array_intersect_key( $rent, $buy );
	$kinds['rent'] = array_diff_key( $rent, $buy );
	$kinds['buy']  = array_diff_key( $buy, $rent );
	$kinds         = array_filter( $kinds );

	$today = wp_date( 'Y-m-d' );
	$days  = array_filter( $film['home'] ?? array(), static function ( $day ) use ( $today ) { return $day > $today && $day <= gmdate( 'Y-m-d', time() + LUNARA_FILM_AHEAD * DAY_IN_SECONDS ); } );

	return array(
		'at'       => (int) $film['at'],
		'page'     => 'https://www.themoviedb.org/' . $film['id'] . '/watch?locale=US',
		'theaters' => lunara_film_theaters( $film['theaters'] ?? array(), $kinds ),
		/* translators: %s: day on which a film comes out for the home. */
		'home'     => $days && ! $kinds ? sprintf( __( 'At home from %s', 'lunara-film' ), lunara_film_day( min( $days ) ) ) : '',
		'kinds'    => array_map( 'array_values', $kinds ),
	);
}

/** A link to a service. */
function lunara_render_film_service( $service, $film, $page, $inside ) {
	/* translators: 1: film, 2: service, for example "Midsommar on Netflix". */
	return '<a href="' . esc_url( lunara_film_service_url( $service[0], $film, $page ) ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( sprintf( __( '%1$s on %2$s', 'lunara-film' ), $film, $service[0] ) ) . '">' . $inside . '</a>';
}

/** The number of the services that a line has no room for. */
function lunara_render_film_more( $count, $film, $page ) {
	/* translators: 1: number of services, 2: film. */
	return $count > 0 ? '<a href="' . esc_url( $page ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( sprintf( __( '%1$s more services for %2$s', 'lunara-film' ), number_format_i18n( $count ), $film ) ) . '">'
		/* translators: %s: number of services. */
		. esc_html( sprintf( __( '%s more', 'lunara-film' ), number_format_i18n( $count ) ) ) . '</a>' : '';
}

/**
 * The services that one line has room for, in their order. A long name gives way
 * to a short one behind it, and the last one can take the room of "1 more".
 *
 * @param array<int,array{0:string,1:string,2?:string}> $services Name, logo, and what it costs in words.
 * @param int                                           $letters  Letters that fit.
 * @param int                                           $others   How many more services only the "more" can hold.
 * @return array<int,array{0:string,1:string,2?:string}>
 */
function lunara_film_services_that_fit( $services, $letters, $others = 0 ) {
	$fit = array();
	foreach ( $services as $service ) {
		$size = mb_strlen( $service[0] . ( $service[2] ?? '' ) ) + 2;
		if ( ! $fit || $size <= $letters + ( ! $others && count( $fit ) + 1 === count( $services ) ? 6 : 0 ) ) {
			$fit[]    = $service;
			$letters -= $size;
		}
	}
	return $fit;
}

/**
 * The services that show a film to their subscribers, or for free: logo and name.
 *
 * @param array<string,array<int,array{0:string,1:string}>> $kinds   Services by kind (lunara_film_where).
 * @param string                                            $film    Film.
 * @param string                                            $page    Its page at TMDB.
 * @param int                                               $letters How many letters the line can hold.
 * @return string
 */
function lunara_render_film_streams( $kinds, $film, $page, $letters ) {
	$list = array();
	foreach ( array( 'stream' => '', 'free' => __( 'free', 'lunara-film' ), 'ads' => __( 'free with ads', 'lunara-film' ) ) as $kind => $pays ) {
		foreach ( $kinds[ $kind ] ?? array() as $service ) {
			$list[] = array( $service[0], $service[1], $pays );
		}
	}
	if ( ! $list ) {
		return '';
	}
	$tv   = array_filter( $list, static function ( $service ) { return 1 === preg_match( LUNARA_FILM_TV, $service[0] ); } );
	$list = array_merge( array_diff_key( $list, $tv ), $tv );
	$fit  = lunara_film_services_that_fit( $list, $letters );
	$html = '';
	foreach ( $fit as $service ) {
		$logo  = preg_match( '#^/[\w-]+\.(?:jpg|jpeg|png|webp)$#', $service[1] ) ? 'https://image.tmdb.org/t/p/%s' . $service[1] : '';
		$html .= lunara_render_film_service(
			$service,
			$film,
			$page,
			( '' !== $logo ? '<img src="' . esc_url( sprintf( $logo, 'w92' ) ) . '" srcset="' . esc_url( sprintf( $logo, 'w92' ) ) . ' 92w, ' . esc_url( sprintf( $logo, 'w154' ) ) . ' 154w" sizes="max(32px, 2.2vw)" alt="" width="92" height="92" loading="lazy" decoding="async">' : '' )
				. '<b>' . esc_html( $service[0] ) . '</b>' . ( '' !== $service[2] ? '<small>' . esc_html( $service[2] ) . '</small>' : '' )
		);
	}
	return '<p class="lunara-where-streams"><span>' . esc_html__( 'Stream on', 'lunara-film' ) . '</span>' . $html . lunara_render_film_more( count( $list ) - count( $fit ), $film, $page ) . '</p>';
}

/**
 * The stores that rent a film or sell it: the names that fit, and the number of
 * the others. The stores that do both come first, and one that only sells the
 * film counts as one of the others then.
 */
function lunara_render_film_stores( $kinds, $film, $page ) {
	$stores = array_intersect_key( $kinds, array_flip( array( 'both', 'rent', 'buy' ) ) );
	foreach ( array( 'both' => __( 'Rent or buy on', 'lunara-film' ), 'rent' => __( 'Rent on', 'lunara-film' ), 'buy' => __( 'Buy on', 'lunara-film' ) ) as $kind => $words ) {
		if ( empty( $stores[ $kind ] ) ) {
			continue;
		}
		$html   = '';
		$others = array_sum( array_map( 'count', $stores ) ) - count( $stores[ $kind ] );
		$fit    = lunara_film_services_that_fit( $stores[ $kind ], 20, $others );
		foreach ( $fit as $service ) {
			$html .= lunara_render_film_service( $service, $film, $page, esc_html( $service[0] ) );
		}
		return '<p class="lunara-where-stores"><span>' . esc_html( $words ) . '</span>' . $html . lunara_render_film_more( $others + count( $stores[ $kind ] ) - count( $fit ), $film, $page ) . '</p>';
	}
	return '';
}

/**
 * Where a film plays: theaters, then the services for the home.
 *
 * @param string $tt   IMDb number.
 * @param string $film Film.
 * @param bool   $line Whether there is room for one line only: the one that costs a reader the least.
 * @return string '' without a fresh answer, or when there is nothing to say on one line.
 */
function lunara_render_film_where( $tt, $film, $line = false ) {
	$where = lunara_film_where( $tt );
	if ( ! $where ) {
		return '';
	}
	$streams = lunara_render_film_streams( $where['kinds'], $film, $where['page'], $line ? 22 : 30 );
	$stores  = lunara_render_film_stores( $where['kinds'], $film, $where['page'] );
	if ( $line ) {
		$html = '' !== $streams ? $streams : $stores;
		return '' !== $html ? '<div class="lunara-where">' . $html . '</div>' : '';
	}

	$theaters = '' === $where['theaters'] ? '' : '<p class="lunara-where-theaters"><span>' . esc_html( $where['theaters'] ) . '</span>'
		. '<a href="' . esc_url( 'https://www.fandango.com/search?q=' . rawurlencode( $film ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Showtimes and tickets', 'lunara-film' ) . '</a></p>';
	$home     = '' !== $where['home'] ? $where['home'] : ( '' === $theaters . $streams . $stores ? __( 'No U.S. service has it now', 'lunara-film' ) : '' );

	return '<div class="lunara-where" role="group" aria-label="' . esc_attr__( 'Where to watch', 'lunara-film' ) . '">' . $theaters . $streams . $stores
		. ( '' !== $home ? '<p class="lunara-where-home"><span>' . esc_html( $home ) . '</span></p>' : '' )
		. '<p class="lunara-where-source">' . sprintf(
			/* translators: 1: day of the last check, 2: JustWatch, 3: TMDB, with a link. */
			esc_html__( 'Checked %1$s. Data: %2$s, through %3$s.', 'lunara-film' ),
			esc_html( lunara_film_day( wp_date( 'Y-m-d', $where['at'] ) ) ),
			'JustWatch',
			'<a href="' . esc_url( $where['page'] ) . '" target="_blank" rel="noopener noreferrer">TMDB</a>'
		) . '</p></div>';
}

/** @return string The line that TMDB asks for. */
function lunara_film_facts_credit() {
	return '<p class="lunara-where-credit">' . esc_html__( 'Where to watch: JustWatch. This product uses the TMDB API but is not endorsed or certified by TMDB.', 'lunara-film' ) . '</p>';
}
