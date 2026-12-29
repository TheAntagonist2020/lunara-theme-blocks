<?php
/**
 * Behavior contract for the Debrief on its stage (inc/debrief-stage.php) and for
 * what the site knows about a film (inc/film-facts.php).
 *
 * Every question runs in a process of its own, as a request to WordPress does.
 * The checks are about which films TMDB is asked for and when, what the site
 * says about theaters and services, when an old answer leaves, what the stage
 * prints, and where it stands. Run with `--fixture` to print sections for
 * tests/debrief-stage-browser-runtime.js.
 */

declare( strict_types=1 );

/* ------------------------------------------------------------- One request ---- */

if ( '--request' === ( $argv[1] ?? '' ) ) {
	list( $site, $question, $with ) = json_decode( stream_get_contents( STDIN ), true );
	require __DIR__ . '/debrief-stage-fixture.php';
	$GLOBALS['stage'] = array_replace( $GLOBALS['stage'], $site );
	if ( isset( $site['facts'] ) ) {
		$GLOBALS['stage']['options'][ LUNARA_FILM_FACTS ] = $site['facts'];
	}
	$answer = null;
	if ( 'rounds' === $question ) {
		// One request for each round, as WordPress runs them, so the answers come from the option.
		do_action( LUNARA_FILM_FACTS_EVENT );
		$answer = array( 'facts' => get_option( LUNARA_FILM_FACTS ), 'planned' => $GLOBALS['stage']['planned'][ LUNARA_FILM_FACTS_EVENT ] ?? null, 'asked' => $GLOBALS['stage']['asked'], 'autoload' => $GLOBALS['stage']['autoload'][ LUNARA_FILM_FACTS ] ?? null );
	} elseif ( 'head' === $question ) {
		do_action( 'wp_head' );
		$answer = $GLOBALS['stage']['assets'];
	} elseif ( 'scripts' === $question ) {
		do_action( 'wp_enqueue_scripts' );
		$answer = $GLOBALS['stage']['assets'];
	} elseif ( 'hook' === $question ) {
		do_action( $with[0] );
		$answer = $GLOBALS['stage']['planned'];
	} else {
		$answer = $question( ...$with );
	}
	echo json_encode( array( $answer, $GLOBALS['stage']['assets'], $GLOBALS['stage']['asked'] ) );
	exit;
}

/* ---------------------------------------------------------------- The site ---- */

/** Ask the site a question: a function of the theme, or one of the words above. */
function ask( array $site, string $question, ...$with ) {
	$process = proc_open( array( PHP_BINARY, __FILE__, '--request' ), array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), STDERR ), $pipes );
	fwrite( $pipes[0], json_encode( array( $site, $question, $with ) ) );
	fclose( $pipes[0] );
	$out = (string) stream_get_contents( $pipes[1] );
	if ( 0 !== proc_close( $process ) || null === json_decode( $out, true ) ) {
		throw new RuntimeException( "{$question}: {$out}" );
	}
	return json_decode( $out, true )[0];
}

/** A day in the time of the site: day( -3 ) is three days ago. */
function day( int $shift, string $format = 'Y-m-d' ): string {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'America/Chicago' ) ) )->modify( "{$shift} days" )->format( $format );
}

const TMDB = 'https://image.tmdb.org/t/p/';

/** Five reviews. The newest one has three companions in text fields, and one of them has a review here. */
function posts(): array {
	$note = static fn( string $film, string $tt, string $words ) => "{$film} | https://www.imdb.com/title/{$tt}/ — {$words}";
	return array(
		20 => array(
			'type'   => 'review',
			'title'  => 'Low Candle &#8211; The House That Listens',
			'fields' => array(
				'_lunara_imdb_title_id'      => 'tt1000001',
				'_lunara_year'               => '2026',
				'_lunara_score'              => '3.5',
				'_lunara_tmdb_poster_url'    => TMDB . 'w500/low.jpg',
				'_lunara_review_hero_banner' => TMDB . 'original/low-wide.jpg',
				'_lunara_where'              => "Theatrical [GKIDS, Toho]\nhttps://tickets.example/low-candle | Tickets | affiliate",
				'_lunara_theme_echo'         => $note( 'The Long Echo (1999)', 'tt1000002', 'The Long Echo (1999) | tt1000002 | Two sisters hear the same house, and "only one" answers.' ),
				'_lunara_counter_program'    => $note( 'Bright Room (2015)', 'tt1000003', 'The same night with every lamp on.' ),
				'_lunara_career_context'     => $note( 'First Match (2009)', 'tt1000004', 'The short film where the director learned to wait.' ),
			),
		),
		19 => array(
			'type'   => 'review',
			'title'  => 'The Long Echo – Two Rooms',
			'fields' => array(
				'_lunara_imdb_title_id'      => 'tt1000002',
				'_lunara_year'               => '1999',
				'_lunara_score'              => '5',
				'_lunara_tmdb_poster_url'    => TMDB . 'w500/echo.jpg',
				'_lunara_review_hero_banner' => 'https://example.test/wp-content/uploads/echo-wide.jpg',
				'_lunara_theme_echo'         => $note( 'Bright Room (2015)', 'tt1000003', 'A second look.' ),
				'_lunara_career_context'     => 'A Film Without a Number (1970) — Nobody can look this one up.',
			),
		),
		18 => array( 'type' => 'review', 'title' => 'Alone – No Company', 'fields' => array( '_lunara_imdb_title_id' => 'tt1000005', '_lunara_year' => '2001', '_lunara_score' => '2' ) ),
		// Its three films are pages of the site, with their notes beside them.
		17 => array(
			'type'   => 'review',
			'title'  => 'Harbor – The Tide Keeps Time',
			'fields' => array(
				'_lunara_imdb_title_id'   => 'tt1000006',
				'_lunara_year'            => '2020',
				'theme_echo_movie'        => '30',
				'theme_echo_note'         => 'Salt, rope and patience.',
				'counter_program_movie'   => '31',
				'counter_program_note'    => 'A city that never waits.',
				'career_context_movie'    => '32',
				'career_context_note'     => 'Her first boat.',
				'_lunara_theme_echo'      => $note( 'An Old Field (1980)', 'tt1000009', 'This field is not used any more.' ),
			),
		),
		30 => array( 'type' => 'movie', 'title' => 'Rope', 'fields' => array( 'imdb_title_id' => 'tt1000007', 'release_year' => '1948' ) ),
		31 => array( 'type' => 'movie', 'title' => 'Metro', 'fields' => array( 'imdb_title_id' => 'tt1000003', 'release_year' => '2003' ) ),
		32 => array( 'type' => 'movie', 'title' => 'Dinghy', 'fields' => array( 'imdb_title_id' => 'tt1000008', 'release_year' => '1996' ) ),
	);
}

const SERVICES = array(
	8    => array( 'Netflix', '/netflix.jpg' ),
	9    => array( 'Amazon Prime Video', '/prime.jpg' ),
	10   => array( 'Amazon Video', '/amazon.jpg' ),
	2    => array( 'Apple TV Store', '/apple.jpg' ),
	7    => array( 'Fandango At Home', '/fandango.jpg' ),
	3    => array( 'Google Play Movies', '/google.jpg' ),
	192  => array( 'YouTube', '/youtube.jpg' ),
	73   => array( 'Tubi TV', '/tubi.jpg' ),
	386  => array( 'Peacock Premium', '/peacock.jpg' ),
	387  => array( 'Peacock Premium Plus', '/peacock.jpg' ),
	99   => array( 'Shudder', '' ),
	1796 => array( 'Netflix Standard with Ads', '/netflix.jpg' ),
	1825 => array( 'HBO Max Amazon Channel', '/hbo-at-amazon.jpg' ),
	1899 => array( 'HBO Max', '/hbo.jpg' ),
	257  => array( 'fuboTV', '/fubo.jpg' ),
	2383 => array( 'Philo', '/philo.jpg' ),
);

/** The answers about some films, all from this minute if `$age` says nothing else. */
function facts( array $films, int $age = 0 ): array {
	$kept = array();
	foreach ( $films as $tt => $film ) {
		$kept[ $tt ] = $film + array( 'at' => time() - $age, 'id' => 'movie/' . substr( $tt, -1 ) );
	}
	return array( 'films' => $kept, 'services' => SERVICES );
}

/** The site with these answers. */
function site( array $films = array(), int $age = 0 ): array {
	return array( 'posts' => posts(), 'facts' => facts( $films, $age ) );
}

/* -------------------------------------------------------------- The checks ---- */

$checks = 0;
function same( $actual, $expected, string $name ): void {
	global $checks;
	if ( $actual !== $expected ) {
		throw new RuntimeException( $name . "\n  expected " . json_encode( $expected, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n  found    " . json_encode( $actual, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	}
	++$checks;
}
/** @return array<int,string> The words, or the value, of each place in the markup. */
function find( string $html, string $path ): array {
	$page = new DOMDocument();
	libxml_use_internal_errors( true );
	$page->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>' );
	$found = array();
	foreach ( ( new DOMXPath( $page ) )->query( $path ) as $node ) {
		$found[] = trim( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) );
	}
	return $found;
}
/** @return array<int,string> The file of each picture in the markup, whichever server resizes it. */
function files( string $html, string $path ): array {
	return array_map( static fn( $url ) => basename( (string) parse_url( $url, PHP_URL_PATH ) ), find( $html, $path ) );
}
/** @return string A place by its class. */
function part( string $name, string $more = '' ): string {
	return "//*[contains(concat(' ', normalize-space(@class), ' '), ' lunara-{$name} ')]{$more}";
}

/** @return array<int,string> The part that each film has on a stage. */
function roles( string $html ): array {
	return array_map( static fn( $class ) => str_replace( 'lunara-debrief-stage-part is-', '', $class ), find( $html, part( 'debrief-stage-part', '/@class' ) ) );
}

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	$wide  = static fn( string $name ) => array( 'still' => "/{$name}-wide.jpg", 'poster' => "/{$name}.jpg" );
	$films = array(
		'tt1000001' => $wide( 'low' ) + array( 'theaters' => array( day( -5 ) => 3 ), 'rent' => array( 10, 2, 7, 3 ), 'buy' => array( 10, 2 ) ),
		'tt1000002' => $wide( 'echo' ) + array( 'flatrate' => array( 8 ) ),
		'tt1000003' => $wide( 'bright' ) + array( 'ads' => array( 73 ) ),
		'tt1000004' => $wide( 'first' ) + array( 'rent' => array( 10, 2, 7, 3 ) ),
	);
	$known = site( $films ) + array( 'oscars' => array( 'tt1000001' => array( 'noms' => 3, 'wins' => 1 ) ), 'points' => array( 'low-wide.jpg' => array( .16, .4 ), 'echo-wide.jpg' => array( .84, .4 ) ) );
	$roles = ask( $known, 'lunara_debrief_method_roles' );
	// The longest texts of the site: a title of 60 letters, a word of 21, and a note of 530.
	$long                                                    = $known;
	$long['posts'][20]['title']                              = 'The Extraordinary Patience of the Lighthouse Keeper&#8217;s Wife &#8211; A Take';
	$long['posts'][20]['fields']['_lunara_theme_echo']       = 'Hippopotamusinspektor (1999) | tt1000002 — ' . rtrim( str_repeat( 'Two sisters hear the same house, and only one of them answers it before the winter ends. ', 6 ) );
	$long['posts'][20]['fields']['_lunara_career_context']   = 'What We Said to Each Other on the Last Night of the World Tour (2009) | tt1000004 — ' . rtrim( str_repeat( 'The short film where the director learned to wait. ', 5 ) );
	$long['facts']['films']['tt1000001'] += array( 'flatrate' => array( 8, 386, 99 ) );
	echo json_encode(
		array(
			'review'  => ask( $known, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) ),
			'long'    => ask( $long, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) ),
			'two'     => ask( $known, 'lunara_render_debrief_stage', 19, array( 'way' => 'scroll' ) ),
			'method'  => ask( $known, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll', 'method' => array( 'title' => 'Every pairing answers a different question.', 'kicker' => '', 'id' => 'moves', 'roles' => $roles ) ) ),
			'block'   => ask( $known, 'lunara_section_debrief_stage', array( 'review' => 20, 'copy' => 'Three films, each chosen by hand.' ) ),
			'reviews' => ask( $known + array( 'mods' => array( 'lunara_home_pairing_desk_review_id' => 20 ) ), 'lunara_render_home_pairing_desk' ),
			'end'     => ask( $known, 'lunara_debrief_stage_end', 20 ),
			'asks'    => ask( array_replace_recursive( site(), array( 'posts' => array( 20 => array( 'days' => 400 ) ) ) ), 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) ),
		)
	);
	exit;
}

/* ---- Which films TMDB is asked for ---- */

same( ask( site(), 'lunara_film_facts_films' ), array( 'tt1000001', 'tt1000002', 'tt1000003', 'tt1000004', 'tt1000005', 'tt1000006', 'tt1000007', 'tt1000008' ), 'It asks for each film that a Debrief names, once, from the newest review on' );

$movie   = static fn( int $id, array $more = array() ) => $more + array( 'imdb_id' => 'tt100000' . $id, 'backdrop_path' => "/film-{$id}-wide.jpg", 'poster_path' => "/film-{$id}.jpg" );
$service = static fn( int $id, int $priority ) => array( 'provider_id' => $id, 'provider_name' => SERVICES[ $id ][0], 'logo_path' => SERVICES[ $id ][1], 'display_priority' => $priority );
$answers = array();
foreach ( range( 1, 8 ) as $id ) {
	$answers[ "find/tt100000{$id}" ] = array( 'movie_results' => array( array( 'id' => 100 + $id ) ), 'tv_results' => array() );
	$answers[ 'movie/' . ( 100 + $id ) ] = $movie( $id, array( 'release_dates' => array( 'results' => array() ), 'watch/providers' => array( 'results' => array() ) ) );
}
$answers['find/tt1000004'] = array( 'movie_results' => array(), 'tv_results' => array( array( 'id' => 204 ) ) ); // This one is a series.
$answers['tv/204']         = array( 'backdrop_path' => '/film-4-wide.jpg', 'poster_path' => null );
$answers['tv/204/watch/providers'] = array( 'results' => array( 'US' => array( 'flatrate' => array( $service( 8, 1 ) ) ) ) );
$answers['find/tt1000005'] = array( 'movie_results' => array(), 'tv_results' => array() ); // TMDB does not know this one.
$answers['movie/101']      = $movie(
	1,
	array(
		'title'              => 'Low Candle',
		'original_title'     => 'Lågt Ljus',
		'release_date'       => '2026-05-19',
		'alternative_titles' => array( 'titles' => array( array( 'iso_3166_1' => 'FR', 'title' => 'La Bougie' ), array( 'iso_3166_1' => 'US', 'title' => 'The House & the Candle' ), array( 'iso_3166_1' => 'GB', 'title' => 'LOW CANDLE' ) ) ),
		'release_dates'   => array(
			'results' => array(
				array( 'iso_3166_1' => 'GB', 'release_dates' => array( array( 'type' => 3, 'release_date' => '2026-01-01T00:00:00.000Z' ) ) ),
				array( 'iso_3166_1' => 'US', 'release_dates' => array( array( 'type' => 1, 'release_date' => '2026-09-01T00:00:00.000Z' ), array( 'type' => 2, 'release_date' => '2026-12-04T00:00:00.000Z' ), array( 'type' => 3, 'release_date' => '2026-12-18T00:00:00.000Z' ), array( 'type' => 4, 'release_date' => '2027-02-02T00:00:00.000Z' ), array( 'type' => 3, 'release_date' => 'soon' ) ) ),
			),
		),
		'watch/providers' => array( 'results' => array( 'GB' => array( 'flatrate' => array( $service( 9, 1 ) ) ), 'US' => array( 'link' => 'https://example.test/', 'rent' => array( $service( 2, 9 ), $service( 10, 3 ), array( 'provider_id' => 5 ) ), 'buy' => array( $service( 10, 3 ) ) ) ) ),
	)
);
$new   = array( 'posts' => posts(), 'answers' => $answers );
$first = ask( $new, 'rounds' );
same( array_slice( array_column( $first['asked'], 0 ), 0, 4 ), array( 'find/tt1000001', 'movie/101', 'find/tt1000002', 'movie/102' ), 'It finds a film by its IMDb number, and then asks for all facts at once' );
same( array( $first['asked'][0][1]['external_source'], $first['asked'][1][1]['append_to_response'], $first['asked'][1][1]['api_key'] ), array( 'imdb_id', 'watch/providers,release_dates,alternative_titles', 'a key' ), 'It asks with the key of the Oscars plugin' );
$film = $first['facts']['films']['tt1000001'];
same( time() - $film['at'] < 60, true, 'An answer keeps its time' );
unset( $film['at'] );
same( $film, array( 'id' => 'movie/101', 'names' => array( 'low candle', 'lagt ljus', 'the house and the candle' ), 'year' => 2026, 'poster' => '/film-1.jpg', 'theaters' => array( '2026-12-04' => 2, '2026-12-18' => 3 ), 'home' => array( '2027-02-02' ), 'rent' => array( 10, 2 ), 'buy' => array( 10 ) ), 'It keeps the pictures, the U.S. days and the U.S. services, in the order of TMDB' );
same( $first['facts']['services'], array( 10 => SERVICES[10], 2 => SERVICES[2], 8 => SERVICES[8] ), 'It keeps the name and the logo of a service once' );
same( array( $first['facts']['films']['tt1000004']['id'], $first['facts']['films']['tt1000004']['flatrate'], isset( $first['facts']['films']['tt1000004']['poster'] ) ), array( 'tv/204', array( 8 ), false ), 'A series has its services too' );
same( array_diff_key( $first['facts']['films']['tt1000005'], array( 'at' => 0 ) ), array( 'id' => '', 'names' => array() ), 'It remembers that TMDB does not know a film' );
$episode = array( 'find/tt1000005' => array( 'movie_results' => array(), 'tv_results' => array(), 'tv_episode_results' => array( array( 'id' => 9, 'show_id' => 204, 'still_path' => '/small.jpg' ) ) ), 'tv/204' => array( 'poster_path' => '/film-4.jpg' ) );
$episode = ask( array( 'answers' => $episode + $answers ) + $new, 'rounds' )['facts']['films']['tt1000005'];
same( array( $episode['id'], $episode['poster'] ?? '', $episode['flatrate'] ?? array() ), array( 'tv/204', '/film-4.jpg', array( 8 ) ), 'One episode has the poster and the services of its series' );
same( array( count( $first['facts']['films'] ), $first['planned'], $first['autoload'] ), array( 8, 3600, false ), 'After all films it waits for an hour, and the answers do not load with each page' );
same( strpos( json_encode( $first['facts'] ), 'a key' ), false, 'The key is not in the answers' );

same( ask( array( 'facts' => $first['facts'] ) + $new, 'rounds' )['asked'], array(), 'It does not ask again on the same day' );
$before = $first['facts'];
unset( $before['films']['tt1000003']['names'] );
same( array_column( ask( array( 'facts' => $before ) + $new, 'rounds' )['asked'], 0 ), array( 'movie/103' ), 'An answer from before the names is asked for again' );
$aged = $first['facts'];
foreach ( array( 'tt1000001' => 21, 'tt1000002' => 30, 'tt1000005' => 40, 'tt1000003' => 19 ) as $tt => $hours ) {
	$aged['films'][ $tt ]['at'] -= $hours * 3600;
}
$aged['films']['tt9999999'] = array( 'id' => 'movie/999', 'at' => time() );
$next                       = ask( array( 'facts' => $aged ) + $new, 'rounds' );
same( array_column( $next['asked'], 0 ), array( 'find/tt1000005', 'movie/102', 'movie/101' ), 'The next day it asks for the oldest answers first, and it still knows where each film is' );
same( isset( $next['facts']['films']['tt9999999'] ), false, 'A film that no Debrief names any more leaves' );

$short = ask( array( 'seconds' => 0 ) + $new, 'rounds' );
same( array( $short['asked'], $short['planned'] ), array( array(), 60 ), 'When the time of a round is over, the next one comes a minute later' );
$other = $answers;
$other['movie/101']['imdb_id'] = 'tt7777777';
same( ask( array( 'answers' => $other ) + $new, 'rounds' )['facts']['films']['tt1000001']['id'], '', 'A number that leads to another film is forgotten' );

$silent               = $answers;
$silent['movie/102'] = null;
$broken               = ask( array( 'answers' => $silent, 'facts' => $aged ) + $new, 'rounds' );
same( array( $broken['facts']['films']['tt1000002']['at'] === $aged['films']['tt1000002']['at'], $broken['facts']['films']['tt1000002']['poster'], $broken['planned'] ), array( true, '/film-2.jpg', 3600 ), 'When TMDB does not answer, the last answers stay and get older, and it waits for an hour' );
$stuck                    = $answers;
$stuck['find/tt1000001'] = null;
$held                     = ask( array( 'answers' => $stuck ) + $new, 'rounds' );
same( array( array_keys( array_filter( $held['facts']['films'], static fn( $film ) => ! isset( $film['at'] ) ) ), count( $held['facts']['films'] ), $held['planned'] ), array( array( 'tt1000001' ), 8, 3600 ), 'One film without an answer does not hold the others' );
$held['facts']['films']['tt1000001']['tried'] -= 3600;
$held['facts']['films']['tt1000006']['at']    -= 21 * 3600;
same( array_column( ask( array( 'facts' => $held['facts'] ) + $new, 'rounds' )['asked'], 0 ), array( 'movie/106', 'find/tt1000001', 'movie/101' ), 'An hour later it comes after them' );
same( lines( ask( array( 'posts' => posts(), 'facts' => $held['facts'] ), 'lunara_render_film_where', 'tt1000001', 'Low Candle' ) ), array(), 'And until then nothing is said about it' );
$down = ask( array( 'answers' => array_fill_keys( array_keys( $answers ), null ) ) + $new, 'rounds' );
same( array( array_column( $down['asked'], 0 ), $down['planned'] ), array( array( 'find/tt1000001', 'find/tt1000002', 'find/tt1000003' ), 3600 ), 'When TMDB answers about no film, the round ends, and the next one comes an hour later' );
same( array( ask( array( 'key' => '' ) + $new, 'rounds' )['asked'], ask( array( 'key' => null ) + $new, 'rounds' )['asked'] ), array( array(), array() ), 'Without a key, or without the plugin, it asks nothing' );
$plan = static fn( array $planned ) => ask( array( 'planned' => $planned ) + $new, 'hook', 'init' )['lunara_film_facts_ask'];
same( array( $plan( array() ), $plan( array( 'lunara_film_facts_ask' => 1500 ) ) ), array( 60, 1500 ), 'The first round starts by itself, and a planned one stays' );

/* ---- The number of another film ---- */

$another = static fn( array $names, int $released, string $title, int $year ) => ask( site( array( 'tt1000002' => array( 'names' => $names, 'year' => $released ) ) ), 'lunara_film_is_another', 'tt1000002', $title, $year );
$cases   = array(
	'another film of the same year'         => array( array( 'get out' ), 2017, 'A Ghost Story', 2017, true ),
	'only "the" is the same'                => array( array( 'the lodge' ), 2019, 'The Return', 2019, true ),
	'one word of three is the same'         => array( array( 'some other fire', 'algun otro incendio' ), 2019, 'Fire Will Come', 2019, true ),
	'the same name from another time'       => array( array( 'the housemaid', 'hanyeo' ), 2010, 'The Housemaid', 1960, true ),
	'the same film'                         => array( array( 'leon the professional', 'leon' ), 1994, 'Léon: The Professional', 1994, false ),
	'its other name here'                   => array( array( 'mad max 2', 'the road warrior' ), 1981, 'The Road Warrior', 1981, false ),
	'a longer name in the Debrief'          => array( array( 'superman' ), 1978, 'Superman: The Movie', 1978, false ),
	'a longer name at TMDB'                 => array( array( 'bo burnham inside' ), 2021, 'Inside', 2021, false ),
	'another way to write it'               => array( array( 'blue is the warmest color', 'la vie d adele' ), 2013, 'Blue Is the Warmest Colour', 2013, false ),
	'a festival some months before'         => array( array( 'youre next' ), 2013, "You're Next", 2011, false ),
	'a series, and a year in the middle'    => array( array( 'mr robot' ), 0, 'Mr. Robot', 2019, false ),
	'a Debrief without a year'              => array( array( 'low candle' ), 1954, 'Low Candle', 0, false ),
	'a name without letters that compare'   => array( array( 'low candle' ), 1954, '七人の侍', 1954, false ),
	'an answer without a name'              => array( array(), 0, 'Low Candle', 1954, false ),
);
foreach ( $cases as $name => list( $names, $released, $title, $year, $is ) ) {
	same( $another( $names, $released, $title, $year ), $is, 'Another film: ' . $name );
}

/* ---- Theaters ---- */

$stream = array( 'flatrate' => array( 8 ) );
$rent   = array( 'rent' => array( 10 ) );
$long   = static fn( int $shift ) => day( $shift, 'F j' );
$cases  = array(
	'no day'                                   => array( array(), array(), '' ),
	'opens soon'                               => array( array( 10 => 3 ), array(), 'Opens in U.S. theaters ' . $long( 10 ) ),
	'opens much later'                         => array( array( 121 => 3 ), array(), '' ),
	'opened today'                             => array( array( 0 => 3 ), array(), 'Opened in U.S. theaters ' . $long( 0 ) ),
	'opened, and nobody has it at home'        => array( array( -90 => 3 ), array(), 'Opened in U.S. theaters ' . $long( -90 ) ),
	'opened long ago, and nobody has it'       => array( array( -91 => 3 ), array(), '' ),
	'opened, and one can rent it'              => array( array( -45 => 3 ), $rent, 'Opened in U.S. theaters ' . $long( -45 ) ),
	'opened longer ago, and one can rent it'   => array( array( -46 => 3 ), $rent, '' ),
	'opened, and a subscription has it'        => array( array( -5 => 3 ), $stream, '' ),
	'limited release soon'                     => array( array( 3 => 2 ), array(), 'Opens in select U.S. theaters ' . $long( 3 ) ),
	'limited release'                          => array( array( -3 => 2 ), array(), 'Opened in select U.S. theaters ' . $long( -3 ) ),
	'limited and then wide, both later'        => array( array( 3 => 2, 17 => 3 ), array(), 'Opens in select U.S. theaters ' . $long( 3 ) . ', wide release ' . $long( 17 ) ),
	'limited now, wide later'                  => array( array( -4 => 2, 10 => 3 ), array(), 'Opened in select U.S. theaters ' . $long( -4 ) . ', wide release ' . $long( 10 ) ),
	'limited and then wide, both over'         => array( array( -20 => 2, -5 => 3 ), array(), 'Opened in U.S. theaters ' . $long( -5 ) ),
	'a small showing after the wide release'   => array( array( -20 => 3, -10 => 2 ), array(), 'Opened in U.S. theaters ' . $long( -20 ) ),
	'an old film comes back'                   => array( array( -4000 => 3, 20 => 2 ), $stream, 'Returns to U.S. theaters ' . $long( 20 ) ),
	'an old film came back'                    => array( array( -4000 => 3, -14 => 3 ), $rent, 'Returned to U.S. theaters ' . $long( -14 ) ),
	'an old film came back some weeks ago'     => array( array( -4000 => 3, -15 => 3 ), $rent, '' ),
	'an old film comes back much later'        => array( array( -4000 => 3, 200 => 3 ), $rent, '' ),
	'a film of last year has a second day'     => array( array( -434 => 3, 7 => 3 ), $stream, '' ),
	'and that day was last week'               => array( array( -434 => 3, -7 => 2 ), $rent, '' ),
	'a film that came back each year'          => array( array( -4000 => 3, -700 => 3, -350 => 3, 7 => 3 ), $stream, 'Returns to U.S. theaters ' . $long( 7 ) ),
);
foreach ( $cases as $name => list( $days, $offers, $words ) ) {
	$film = $offers + array( 'theaters' => array_combine( array_map( 'day', array_keys( $days ) ), $days ) );
	same( ask( site( array( 'tt1000001' => $film ) ), 'lunara_film_where', 'tt1000001' )['theaters'], $words, 'Theaters: ' . $name );
}
$home = static fn( array $film ) => ask( site( array( 'tt1000001' => $film ) ), 'lunara_film_where', 'tt1000001' )['home'];
same( array( $home( array( 'home' => array( day( 30 ), day( 12 ), day( -3 ) ) ) ), $home( array( 'home' => array( day( 12 ) ) ) + $rent ), $home( array( 'home' => array( day( 130 ) ) ) ) ), array( 'At home from ' . $long( 12 ), '', '' ), 'It says when a film comes home, until it is there' );

/* ---- Services ---- */

$names = array( 'Peacock Premium Plus' => 'Peacock', 'Netflix Standard with Ads' => 'Netflix', 'Paramount Plus Premium' => 'Paramount+', 'Amazon Prime Video with Ads' => 'Prime Video', 'Amazon Video' => 'Amazon', 'MGM Plus Amazon Channel' => 'MGM+', 'Disney Plus' => 'Disney+', 'Tubi TV' => 'Tubi', 'Fandango At Home' => 'Fandango at Home', 'Hulu' => 'Hulu', 'Kanopy' => 'Kanopy' );
foreach ( $names as $name => $said ) {
	same( ask( site(), 'lunara_film_service_name', $name ), $said, "People say {$said}" );
}
$urls = array(
	'Netflix'          => 'https://www.netflix.com/search?q=Low%20Candle%20%26%20Son',
	'Fandango at Home' => 'the page',
	'YouTube TV'       => 'the page',
	'Kanopy'           => 'the page',
);
foreach ( $urls as $name => $url ) {
	same( ask( site(), 'lunara_film_service_url', $name, 'Low Candle & Son', 'the page' ), $url, "{$name} opens where it finds the film" );
}

/** What a reader reads about a film: one string for each line, the links in brackets. */
function lines( string $html ): array {
	$html = preg_replace( '#<a [^>]*>(.*?)</a>#s', ' [$1]', $html );
	return array_values( array_filter( array_map( static fn( $line ) => trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( str_replace( '<small>', ' ', $line ) ), ENT_QUOTES ) ) ), explode( '</p>', $html ) ) ) );
}
$say    = static fn( array $film, bool $line = false, int $age = 0 ) => lines( ask( site( array( 'tt1000001' => $film ), $age ), 'lunara_render_film_where', 'tt1000001', 'Low Candle', $line ) );
$source = 'Checked ' . $long( 0 ) . '. Data: JustWatch, through [TMDB].';
same( $say( array( 'theaters' => array( day( -5 ) => 3 ) ) ), array( 'Opened in U.S. theaters ' . $long( -5 ) . ' [Showtimes and tickets]', $source ), 'A film in theaters has a link to showtimes' );
same( $say( array( 'flatrate' => array( 386, 387, 8 ), 'ads' => array( 1796, 73 ), 'rent' => array( 10, 2 ), 'buy' => array( 10, 2, 7, 3, 192 ) ) ), array( 'Stream on [Peacock] [Netflix] [1 more]', 'Rent or buy on [Amazon] [Apple TV] [3 more]', $source ), 'Each service stands once, the ones for subscribers first, and a line has the names that fit' );
same( $say( array( 'free' => array( 73 ) ) ), array( 'Stream on [Tubi free]', $source ), 'A free service says so' );
same( $say( array( 'ads' => array( 73 ), 'rent' => array( 10 ) ) ), array( 'Stream on [Tubi free with ads]', 'Rent on [Amazon]', $source ), 'One that shows ads says that too' );
same( array( $say( array( 'flatrate' => array( 257, 2383, 386 ), 'ads' => array( 73 ) ) )[0], $say( array( 'flatrate' => array( 257 ) ) )[0] ), array( 'Stream on [Peacock] [Tubi free with ads] [2 more]', 'Stream on [Fubo]' ), 'A package of TV channels stands behind the services that more readers have' );
$logo = static fn( array $film ) => find( ask( site( array( 'tt1000001' => $film ) ), 'lunara_render_film_where', 'tt1000001', 'Low Candle' ), '//img/@src' );
same( array( $logo( array( 'flatrate' => array( 1825, 1899 ) ) ), $logo( array( 'flatrate' => array( 1825 ) ) ) ), array( array( TMDB . 'w92/hbo.jpg' ), array( TMDB . 'w92/hbo.jpg' ) ), 'A service has its own logo, also when a film is on its channel inside another service' );
same( $say( array( 'buy' => array( 2 ) ) ), array( 'Buy on [Apple TV]', $source ), 'A film that one can only buy' );
same( array( $say( array( 'rent' => array( 10, 2 ), 'buy' => array( 2, 7 ) ) )[0], $say( array( 'rent' => array( 10 ), 'buy' => array( 2 ) ) )[0] ), array( 'Rent or buy on [Apple TV] [2 more]', 'Rent on [Amazon] [1 more]' ), 'A store that only sells a film, or only rents it, is not named as one that does both' );
same( $say( array() ), array( 'No U.S. service has it now', $source ), 'A film that nobody has' );
same( $say( array( 'home' => array( day( 12 ) ) ) ), array( 'At home from ' . $long( 12 ), $source ), 'A film that comes home later' );
same( array( $say( array( 'flatrate' => array( 8 ), 'rent' => array( 10 ) ), true ), $say( array( 'rent' => array( 10 ) ), true ), $say( array( 'theaters' => array( day( -5 ) => 3 ) ), true ) ), array( array( 'Stream on [Netflix]' ), array( 'Rent on [Amazon]' ), array() ), 'A companion has one line: the place that costs the least' );
same( array( $say( array( 'flatrate' => array( 8 ) ), false, 13 * 86400 )[1], $say( array( 'flatrate' => array( 8 ) ), false, 15 * 86400 ), $say( array( 'id' => '' ) ) ), array( 'Checked ' . $long( -13 ) . '. Data: JustWatch, through [TMDB].', array(), array() ), 'An answer shows its day, and one from more than 14 days ago is not shown' );
same( ask( site(), 'lunara_render_film_where', 'tt1000001', 'Low Candle' ), '', 'Without an answer it says nothing' );

$html = ask( site( array( 'tt1000001' => array( 'flatrate' => array( 8, 99 ), 'theaters' => array( day( -46 ) => 3 ) ) ) ), 'lunara_render_film_where', 'tt1000001', 'Low "Candle"' );
same( array( find( $html, '//a/@aria-label' ), find( $html, '//img/@src' ), find( $html, '//a/@rel' )[0], find( $html, '//@role' ) ), array( array( 'Low "Candle" on Netflix', 'Low "Candle" on Shudder' ), array( TMDB . 'w92/netflix.jpg' ), 'noopener noreferrer', array( 'group' ) ), 'A link says the film and the service, and a service without a logo has its name' );

/* ---- The stage ---- */

$films = array(
	'tt1000001' => array( 'poster' => '/other-poster.jpg', 'flatrate' => array( 8 ) ),
	'tt1000003' => array( 'poster' => '/bright.jpg', 'rent' => array( 10 ) ),
	'tt1000004' => array( 'poster' => '/first.jpg' ),
);
$site  = site( $films ) + array( 'scenes' => array( 'tt1000001' => TMDB . 'original/other.jpg', 'tt1000003' => TMDB . 'original/bright-wide.jpg' ), 'oscars' => array( 'tt1000002' => array( 'noms' => 1, 'wins' => 0 ), 'tt1000003' => array( 'noms' => 5, 'wins' => 2 ), 'tt1000001' => array( 'noms' => 4, 'wins' => 1 ) ) );
$stage = ask( $site, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) );
same( find( $stage, '//@data-lunara-debrief-stage' ), array( 'scroll' ), 'Under a review the page itself turns the films' );
same( roles( $stage ), array( 'own', 'theme', 'counter', 'career' ), 'Four films: the reviewed one and its three companions' );
same( find( $stage, part( 'debrief-stage-film' ) ), array( 'Low Candle 2026', 'The Long Echo 1999', 'Bright Room 2015', 'First Match 2009' ), 'Each film has its name and its year' );
same( array( count( find( $stage, '//h2' ) ), count( find( $stage, '//h3' ) ), count( find( $stage, '//h4' ) ) ), array( 1, 3, 0 ), 'The companions stand one level under the reviewed film' );
same( find( $stage, part( 'debrief-stage-role' ) ), array( 'Theme Echo', 'Counter Program', 'Career Context' ), 'Each companion has its part' );
same( find( $stage, part( 'debrief-stage-note' ) ), array( 'Two sisters hear the same house, and “only one” answers.', 'The same night with every lamp on.', 'The short film where the director learned to wait.' ), 'A note does not say the film, the year and the number again' );
same( files( $stage, part( 'debrief-stage-part', '//figure//img[@alt!=""]/@src' ) ), array( 'low-wide.jpg', 'echo-wide.jpg', 'bright-wide.jpg', 'first.jpg' ), 'The still of a review comes first, then the frame that was chosen for the film, then a poster' );
same( find( $stage, part( 'debrief-stage-part', '//figure//img/@alt' ) ), array( 'Still from Low Candle', 'Still from The Long Echo', 'Still from Bright Room', '', 'Poster of First Match' ), 'Each picture has words for a reader who does not see it' );
same( find( $stage, part( 'debrief-stage-strip', '//img/@src' ) ), array( TMDB . 'w154/low.jpg', TMDB . 'w154/echo.jpg', TMDB . 'w154/bright.jpg', TMDB . 'w154/first.jpg' ), 'The strip has the four posters, in a small size' );
same( find( $stage, part( 'debrief-stage-strip', '//button' ) ), array( 'The verdictLow Candle', 'Theme EchoThe Long Echo', 'Counter ProgramBright Room', 'Career ContextFirst Match' ), 'And their names' );
same( find( $stage, part( 'debrief-stage-ways', '/p[last()]' ) ), array( 'Read the review1 Oscar nominationIMDb', '2 OscarsIMDb', 'IMDb' ), 'The ways on: a review, the Oscars, IMDb' );
same( find( $stage, part( 'debrief-stage-part', '//h3/a/@href' ) ), array( 'https://example.test/reviews/film-19/', 'https://example.test/oscars/title/tt1000003/', 'https://www.imdb.com/title/tt1000004/' ), 'The name of a companion leads to the first of them' );
same( find( $stage, '//h2/a' ), array(), 'The reviewed film does not lead to the page that a reader reads' );
same( array( find( $stage, part( 'debrief-stage-verdict', '//@aria-label' ) ), find( $stage, '//@data-film' ), find( $stage, '//@data-score' ), find( $stage, part( 'debrief-stage-own', '/@hidden' ) ) ), array( array( '3.5 out of 5 stars', 'Your score' ), array( 'tt1000001' ), array( '3.5' ), array( '' ) ), 'The score of Lunara Film, and one for the reader, which waits for the script' );
same( lines( ask( $site, 'lunara_debrief_stage_where', 20, array( 'tt' => 'tt1000001', 'film' => 'Low Candle' ) ) ), array( 'Stream on [Netflix]', $source, '[Tickets] Lunara Film may earn a commission from this link.' ), 'With an answer, only an address that the editor typed stays beside it' );
$typed = static fn( int $days ) => lines( ask( array_replace_recursive( site(), array( 'posts' => array( 20 => array( 'days' => $days ) ) ) ), 'lunara_debrief_stage_where', 20, array( 'tt' => 'tt1000001', 'film' => 'Low Candle' ) ) );
same( $typed( 13 ), array( 'Where to watch [Find Showtimes] [Tickets] Lunara Film may earn a commission from this link.' ), 'A new review without an answer says the words of the editor, and names in brackets stay together' );
same( $typed( 15 ), array( 'Where to watch [Tickets] Lunara Film may earn a commission from this link.' ), 'On an older review these words can be wrong, so only the address stays' );
$look = ask( site(), 'lunara_debrief_stage_where', 19, array( 'tt' => 'tt1000002', 'film' => 'The Long Echo' ) );
same( array( lines( $look ), find( $look, '//a/@href' ) ), array( array( 'Where to watch [Look it up on JustWatch]' ), array( 'https://www.justwatch.com/us/search?q=The%20Long%20Echo' ) ), 'Without an answer and without an address, a link looks the film up' );
same( find( $stage, part( 'debrief-stage-records' ) ), array( '1 Oscar' ), 'For a phone the Oscars of the film are a line' );

/* The third film of a rewritten review: its new note, with the film of that note. */
$rewritten = $site;
$rewritten['posts'][20]['fields'] = array(
	'_lunara_career_context'        => 'First Match (2009) tt1000003. The words from before the rewrite.',
	'_lunara_craft_mirror'          => 'First Match (2009) tt1000004. The new words.',
	'_lunara_engine_prepush_backup' => '<li><strong>Career Context:</strong> <em>First Match</em> (2009) tt1000003. The words from before the rewrite.</li>',
) + $site['posts'][20]['fields'];
$rewritten = ask( $rewritten, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) );
$third     = part( 'debrief-stage-part', '[contains(@class, "is-career")]' );
same( array( find( $rewritten, $third . '//p[contains(@class, "stage-note")]' ), find( $rewritten, $third . '//a/@href' ) ), array( array( 'The new words.' ), find( $stage, $third . '//a/@href' ) ), 'A rewritten review shows its new note, with the film of that note' );

/* The number of Bright Room is the one of another film: nothing of that film comes to the stage. */
$wrong = $site;
$wrong['facts']['films']['tt1000003'] = array( 'names' => array( 'dark hall' ), 'year' => 2015, 'at' => time(), 'id' => 'movie/3', 'poster' => '/dark-hall.jpg', 'flatrate' => array( 8 ) );
$wrong  = ask( $wrong, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) );
$bright = part( 'debrief-stage-part', '[contains(@class, "is-counter")]' );
same( array( find( $wrong, $bright . '//h3' ), find( $wrong, $bright . '//a' ), find( $wrong, $bright . '//img' ), count( find( $wrong, $bright . '//p[contains(@class, "stage-note")]' ) ) ), array( array( 'Bright Room 2015' ), array(), array(), 1 ), 'A number that leads to another film brings no picture, no place and no link' );
same( find( $wrong, part( 'debrief-stage-film' ) ), find( $stage, part( 'debrief-stage-film' ) ), 'And the other films stay as they are' );
same( substr_count( $stage, 'a key' ), 0, 'The key is not on the page' );

$two = ask( $site, 'lunara_render_debrief_stage', 19, array( 'way' => 'scroll' ) );
same( array( roles( $two ), find( $two, part( 'debrief-stage-film' ) ) ), array( array( 'own', 'theme', 'career' ), array( 'The Long Echo 1999', 'Bright Room 2015', 'A Film Without a Number 1970' ) ), 'A Debrief with two companions' );
same( array( find( $two, part( 'debrief-stage-part', '[contains(@class, "is-career")]//a' ) ), count( find( $two, part( 'debrief-stage-picture' ) ) ), count( find( $two, part( 'debrief-stage-strip', '//img' ) ) ) ), array( array(), 2, 2 ), 'A film without a number has no link and no picture, and nothing takes the place of its picture' );
same( ask( $site, 'lunara_render_debrief_stage', 18, array( 'way' => 'scroll' ) ), '', 'A review without a pairing has no stage' );
same( ask( $site, 'lunara_render_debrief_stage', 0 ), '', 'And no review has none' );
$linked = ask( $site, 'lunara_render_debrief_stage', 17, array( 'way' => 'scroll' ) );
same( array( find( $linked, '//h3' ), find( $linked, '//h3/a/@href' ), find( $linked, part( 'debrief-stage-note' ) ) ), array( array( 'Rope 1948', 'Metro 2003', 'Dinghy 1996' ), array( 'https://example.test/movies/film-30/', 'https://example.test/movies/film-31/', 'https://example.test/movies/film-32/' ), array( 'Salt, rope and patience.', 'A city that never waits.', 'Her first boat.' ) ), 'Films that the review links lead to their pages' );
// Two films can share a title. The words of this review name a Metro of 1997, and its link leads to the one of 2003.
$twins                       = $site;
$twins['posts'][16]          = array(
	'type'   => 'review',
	'title'  => 'Turnstile – Last Train',
	'fields' => array(
		'_lunara_imdb_title_id'   => 'tt1000010',
		'_lunara_theme_echo'      => 'Metro (1997) tt1000011. The doors close on everybody.',
		'theme_echo_movie'        => '31',
		'_lunara_counter_program' => 'Rope (1948) tt1000007. One room, no train.',
		'counter_program_movie'   => '30',
	),
);
$twin                        = ask( $twins, 'lunara_render_debrief_stage', 16, array( 'way' => 'scroll' ) );
same( array( find( $twin, '//h3' ), find( $twin, '//h3/a/@href' ) ), array( array( 'Metro 1997', 'Rope 1948' ), array( 'https://www.imdb.com/title/tt1000011/', 'https://example.test/movies/film-30/' ) ), 'A link to another film with the same title does not count' );
same( find( $linked, part( 'debrief-stage-verdict', '/p' ) ), array(), 'A review without a score shows none' );

$sharp                                  = $site;
$sharp['posts'][20]['title']            = '<b>Low</b> "Candle" & Son – A Take';
$sharp['posts'][20]['fields']['_lunara_theme_echo'] = 'Echo "One" & <script>alert(1)</script>Two (1999) | tt1000002 — A <i>note</i> & more.';
$html                                   = ask( $sharp, 'lunara_render_debrief_stage', 20, array( 'way' => 'scroll' ) );
same( array( find( $html, '//script' ), find( $html, '//h2' ), find( $html, part( 'debrief-stage-note' ) )[0] ), array( array(), array( 'Low "Candle" & Son 2026' ), 'A note & more.' ), 'No markup of a title or a note comes through' );

/* A tall upload is a poster, not a still. */
$tall = $site + array( 'sizes' => array( 'echo-wide.jpg' => array( 'width' => 600, 'height' => 900 ) ) );
same( files( ask( $tall, 'lunara_render_debrief_stage', 20 ), part( 'debrief-stage-part', '[contains(@class, "is-theme")]//figure//img[@alt!=""]/@src' ) ), array( 'echo.jpg' ), 'A tall picture is no still' );
/* A small picture cannot fill a screen, so a small still gives way to the next one. */
$small = $site + array( 'sizes' => array( 'echo-wide.jpg' => array( 'width' => 640, 'height' => 360 ) ) );
same( files( ask( $small, 'lunara_render_debrief_stage', 20 ), part( 'debrief-stage-part', '[contains(@class, "is-theme")]//figure//img[@alt!=""]/@src' ) ), array( 'echo.jpg' ), 'A small still gives way' );
/* A poster: a tiny copy gives the light, and the whole poster stands in it. No copy is larger than its file. */
$light  = static fn( string $html ) => find( $html, part( 'debrief-stage-picture', '[contains(@class, "is-poster")]/img[@alt=""]/@src' ) );
$whole  = static fn( string $html ) => find( $html, part( 'debrief-stage-picture', '[contains(@class, "is-poster")]/img[@alt="Poster of First Match"]/@*[name()="src" or name()="srcset"]' ) );
$widths = static fn( string $set ) => array_map( static fn( $one ) => substr( strrchr( $one, ' ' ), 1 ), explode( ', ', $set ) );
$upload = static function ( string $name, int $width, int $height ) use ( $site ) {
	return ask( array( 'sizes' => array( $name => compact( 'width', 'height' ) ), 'posters' => array( 'tt1000004' => 'https://example.test/wp-content/uploads/' . $name ) ) + $site, 'lunara_render_debrief_stage', 20 );
};
same( array( $light( $stage ), $whole( $stage ) ), array( array( TMDB . 'w92/first.jpg' ), array( TMDB . 'w500/first.jpg', TMDB . 'w342/first.jpg 342w, ' . TMDB . 'w500/first.jpg 500w, ' . TMDB . 'w780/first.jpg 780w' ) ), 'A poster of TMDB comes in the widths that TMDB has' );
$own = $upload( 'tall.jpg', 800, 1200 );
same( array( count( $light( $own ) ), strpos( $light( $own )[0], 'resize=80%2C120' ) !== false || strpos( $light( $own )[0], 'resize=80,120' ) !== false, $widths( $whole( $own )[1] ) ), array( 1, true, array( '240w', '360w', '480w', '780w' ) ), 'An upload comes in the widths that its file has' );
$own = $upload( 'web-series.webp', 200, 143 );
same( array( files( $own, part( 'debrief-stage-picture', '[contains(@class, "is-poster")]/img[@alt!=""]/@src' ) ), count( $whole( $own ) ), files( $own, part( 'debrief-stage-strip', '/li[last()]//img/@src' ) ) ), array( array( 'web-series.webp' ), 1, array( 'web-series.webp' ) ), 'A small poster stands there in its own size' );
/* The first poster of this film at TMDB is a sign of hate, so another one stands for it. */
same( array( ask( site( array( 'tt4781612' => array( 'poster' => '/first-of-all.jpg' ), 'tt1000004' => array( 'poster' => '/first.jpg' ) ) ), 'lunara_film_poster', 'tt4781612' ) === '/first-of-all.jpg', ask( site( array( 'tt1000004' => array( 'poster' => '/first.jpg' ) ) ), 'lunara_film_poster', 'tt1000004' ) ), array( false, '/first.jpg' ), 'A poster that no page shows gives way to another one of its film' );
$larger = find( $stage, part( 'debrief-stage-part', '[contains(@class, "is-own")]//img/@srcset' ) )[0];
same( array( strpos( $larger, 'original/low-wide.jpg' ) !== false, strpos( $larger, '2560w' ) !== false ), array( true, true ), 'A large screen gets a larger copy of a still' );
/* A phone cuts a still to its middle, and the browser test looks at what is left of it. */
$aside = ask( $site + array( 'points' => array( 'echo-wide.jpg' => array( .84, .4 ) ) ), 'lunara_render_debrief_stage', 20 );
$cut   = static fn( string $html ): array => array_map( static fn( string $set ): bool => str_contains( $set, 'resize=' ), find( $html, part( 'debrief-stage-part', '//source/@srcset' ) ) );
same( array( $cut( $stage ), $cut( $aside ) ), array( array( true, true, true ), array( true, false, true ) ), 'Where the subject of a still stands at one side, a phone gets the whole still' );

/* ---- The other places ---- */

$tap = ask( $site, 'lunara_section_debrief_stage', array( 'review' => 20, 'title' => 'After the credits', 'copy' => 'Three films.' ) );
same( array( find( $tap, '//@data-lunara-debrief-stage' ), find( $tap, '//h2' ), find( $tap, '//h3' ), find( $tap, '//h3/a/@href' ), find( $tap, part( 'debrief-stage-kicker' ) ), count( find( $tap, '//h4' ) ), find( $tap, part( 'debrief-stage-records' ) ) ), array( array( 'tap' ), array( 'After the credits' ), array( 'Low Candle 2026' ), array( 'https://example.test/reviews/film-20/' ), array( 'From the Debrief of' ), 3, array() ), 'The block: a reader taps, and the film leads to its review' );
$newest = ask( $site, 'lunara_section_debrief_stage', array() );
same( array( find( $newest, '//h2' ), find( $newest, part( 'debrief-stage-kicker' ) ), find( $newest, part( 'debrief-stage-film' ) )[0] ), array( array( 'Every review ends with three more films.' ), array( 'Fresh from the Debrief of' ), 'Low Candle 2026' ), 'Without a choice it shows the newest Debrief' );
same( find( ask( $site, 'lunara_section_debrief_stage', array( 'review' => 30 ) ), part( 'debrief-stage-film' ) )[0], 'Low Candle 2026', 'A choice that is no review gives way to the newest one' );
same( find( $tap, part( 'where-credit' ) ), array( 'Where to watch: JustWatch. This product uses the TMDB API but is not endorsed or certified by TMDB.' ), 'The source has its line under the stage' );
same( find( ask( site(), 'lunara_section_debrief_stage', array( 'review' => 20 ) ), part( 'where-credit' ) ), array(), 'A stage that names no place needs no source' );
$desk = ask( $site, 'lunara_render_home_pairing_desk' );
same( array( find( $desk, '//section/@class' )[0], find( $desk, '//h2' ), find( $desk, part( 'debrief-stage-kicker' ) ), find( $desk, part( 'pairing-desk-source' ) ), find( $desk, part( 'pairing-desk-backdrop' ) ) ), array( 'lunara-home-section lunara-home-slot-pairing-desk lunara-pairing-desk-section has-stage', array( 'The Lunara Film Debrief' ), array( 'Fresh from the debrief of' ), array(), array() ), 'The reviews page: the stage names the review, and has its own pictures' );
$desk = ask( array( 'mods' => array( 'lunara_home_pairing_desk_review_id' => 18 ) ) + $site, 'lunara_render_home_pairing_desk' );
same( array( find( $desk, '//section/@class' )[0], find( $desk, part( 'cards' ) ), count( find( $desk, part( 'pairing-desk-source' ) ) ), count( find( $desk, part( 'pairing-desk-backdrop' ) ) ) ), array( 'lunara-home-section lunara-home-slot-pairing-desk lunara-pairing-desk-section has-desk-backdrop', array( 'Three cards' ), 1, 1 ), 'A review that the stage cannot show keeps its cards' );

same( ask( $site, 'lunara_debrief_stage_choices' ), array( '' => 'Your newest review', 20 => 'Low Candle – The House That Listens', 19 => 'The Long Echo – Two Rooms', 17 => 'Harbor – The Tide Keeps Time' ), 'The editor offers each review that names a companion' );

/* The Debrief page explains its three moves with a real Debrief that has four stills. */
$stills                                 = $site;
$stills['scenes']['tt1000004']           = TMDB . 'original/first-wide.jpg';
$method                                 = ask( $stills, 'lunara_section_debrief_moves' );
same( array( find( $method, '//section/@class' )[0], find( $method, '//h2' ), find( $method, '//h3' ), find( $method, '//@data-lunara-debrief-stage' ) ), array( 'lunara-debrief-moves has-stage', array( 'Every pairing answers a different question.' ), array( 'Theme Echo', 'Counter Program', 'Career Context' ), array( 'scroll' ) ), 'The Debrief page: its heading and its three moves' );
$words = find( $method, part( 'debrief-stage-words' ) );
same( array( $words[0], 1 === preg_match( '/^Theme EchoWhat is this film really about.+Not a lookalike\..+Here: The Long Echo 1999$/u', $words[1] ) ), array( 'Every pairing answers a different question.Here: the Debrief of Low Candle 2026', true ), 'Each move says its question, what it is, what it is not, and names a real film' );
same( array( find( $method, part( 'debrief-stage-words', '//a/@href' ) ), find( $method, part( 'debrief-stage-verdict' ) ), find( $method, part( 'debrief-stage-records' ) ) ), array( array( 'https://example.test/reviews/film-20/', 'https://example.test/reviews/film-19/', 'https://example.test/oscars/title/tt1000003/', 'https://www.imdb.com/title/tt1000004/' ), array(), array() ), 'Its films lead on, and it gives no verdict' );
$roles = ask( $stills, 'lunara_debrief_method_roles' );
foreach ( array( 'theme' => 'Who else said it?', 'counter' => '', 'career' => 'What came before?' ) as $slug => $question ) {
	$roles[ $slug ]['question'] = $question;
}
$short = ask( $stills, 'lunara_render_debrief_stage', 20, array( 'method' => array( 'title' => 'Three moves', 'kicker' => '', 'id' => 'moves', 'roles' => $roles ) ) );
same( array( find( $short, part( 'debrief-stage-film' ) ), find( $short, part( 'debrief-stage-role' ) ) ), array( array( 'Three moves', 'Who else said it?', 'Counter Program', 'What came before?' ), array( 'Theme Echo', 'Career Context' ) ), 'A move without its question has its name as the title' );
$cards = ask( $site, 'lunara_section_debrief_moves' );
same( array( find( $cards, '//section/@class' )[0], find( $cards, '//li/h3' ) ), array( 'lunara-debrief-moves', array( 'Theme Echo', 'Counter Program', 'Career Context' ) ), 'Without four stills the moves are three cards' );

/* The styles come with the head of each page that has a stage, and of no other page. */
$block  = '<!-- wp:lunara/debrief-stage {"review":"20"} /-->';
$places = array(
	'a review'                             => array( array( 'page' => 20 ), true ),
	'a review without a pairing'           => array( array( 'page' => 18 ), false ),
	'the page of a film'                   => array( array( 'page' => 30 ), false ),
	'the homepage'                         => array( array( 'page' => 'front' ), false ),
	'the Debrief page'                     => array( array( 'page' => 'debrief' ), true ),
	'the reviews page'                     => array( array( 'page' => 'review archive' ), true ),
	'the reviews page without the section' => array( array( 'page' => 'review archive', 'mods' => array( 'lunara_reviews_archive_show_pairing_desk' => false ) ), false ),
	'the reviews page with the block'      => array( array( 'page' => 'review archive', 'mods' => array( 'lunara_reviews_archive_show_pairing_desk' => false ), 'canvas' => 40 ), true ),
	'the Journal page with the block'      => array( array( 'page' => 'journal archive', 'canvas' => 40 ), true ),
	'the Journal page'                     => array( array( 'page' => 'journal archive' ), false ),
	'a page with the block'                => array( array( 'page' => 40 ), true ),
	'a page without it'                    => array( array( 'page' => 41 ), false ),
);
foreach ( $places as $name => list( $here, $has ) ) {
	$posts = array( 'posts' => $site['posts'] + array( 40 => array( 'type' => 'page', 'title' => 'With', 'content' => $block ), 41 => array( 'type' => 'page', 'title' => 'Without', 'content' => 'Words' ) ) );
	same( in_array( 'lunara-debrief-stage in the head', ask( $here + $posts + $site, 'head' ), true ), $has, 'The styles in the head of ' . $name . ( $has ? '' : ' (none)' ) );
}

/* The gold thread belongs to the three cards of a Debrief without a stage. */
$thread = static fn( int $page ) => array_values( preg_grep( '/^lunara-pair-thread /', ask( array( 'page' => $page ) + $site, 'scripts' ) ) );
same( $thread( 20 ), array(), 'A Debrief on its stage does not load the script of the cards' );
same( $thread( 18 ), array( 'lunara-pair-thread script after ' ), 'A review without a stage loads it' );

echo "Debrief stage: {$checks} checks passed.\n";
