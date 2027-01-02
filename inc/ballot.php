<?php
/**
 * The ballot (5.8.0): a reader marks a winner in each race of the next Oscars,
 * and sees the call of Lunara Film after each mark.
 *
 * The names are a file for each year (inc/ballot-2027.php). The calls are the
 * Oscar Picks that Lunara Film writes anyway: a race shows when it has a call,
 * and the picture and the sentence of the call come with it. Nobody types
 * anything twice.
 *
 * The page prints everything: each race with its names, and the sheet with all
 * calls, which a browser without JavaScript shows alone. The script
 * (assets/js/lunara-ballot.js) shows one race at a time and keeps the marks on
 * the reader's device. On the night of the show the winners come from
 * inc/ballot-night.php.
 *
 * Each name hangs under the poster of its film (5.10.0): the one that a review on
 * this site has, or else the one in the file of the year. The wide pictures come from
 * the Oscars plugin, which asks TMDB, and so does the poster of a film that only a
 * call adds. A scheduled event does that; a visitor's request never does it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The year of the show. The names of the next one come with a file of its own. */
const LUNARA_BALLOT_YEAR   = 2027;
const LUNARA_BALLOT_BLOCK  = 'lunara/oscar-ballot';
const LUNARA_BALLOT_STILLS = 'lunara_ballot_stills';
const LUNARA_BALLOT_EVENT  = 'lunara_ballot_look';

/** A race needs this many names, and the ballot this many races: with fewer, its sheet has a gap. */
const LUNARA_BALLOT_NAMES = 3;
const LUNARA_BALLOT_RACES = 5;

/** The final score stays for this many days after the show. */
const LUNARA_BALLOT_STAYS = 8;

/* ------------------------------------------------- The names and the calls ---- */

/** @return array<string,mixed> The file of this year. */
function lunara_ballot_file() {
	static $file = null;
	if ( null === $file ) {
		$file = (array) apply_filters( 'lunara_ballot_file', require __DIR__ . '/ballot-' . LUNARA_BALLOT_YEAR . '.php' );
	}
	return $file;
}

/** @return int When the show begins. */
function lunara_ballot_opens() {
	return (int) strtotime( lunara_ballot_file()['opens'] . ' UTC' );
}

/** @return bool Whether the show and its last days here are over. */
function lunara_ballot_is_over() {
	return time() > lunara_ballot_opens() + LUNARA_BALLOT_STAYS * DAY_IN_SECONDS;
}

/** @return string A name without accents, signs and capitals, to compare it. */
function lunara_ballot_plain( $name ) {
	return trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( html_entity_decode( (string) $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) ) );
}

/**
 * What stands beside the picture of a call: all of it, or the first sentences of a
 * long text. The page of all calls has the whole text.
 *
 * @param string $text The content of a call.
 * @return string At most 180 characters.
 */
function lunara_ballot_note( $text ) {
	$read = static fn( $words ) => html_entity_decode( $words, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	// The apostrophes, quotation marks and dashes are those of a book, as in the whole text. Some calls keep theirs as code (&#039;).
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $read( wptexturize( $read( wp_strip_all_tags( $text, true ) ) ) ) ) );
	if ( mb_strlen( $text ) <= 180 ) {
		return $text;
	}
	$start = mb_substr( $text, 0, 181 );
	// A short "sentence" at the start is more likely an initial or a title, as in "J. J. Abrams".
	return preg_match( '/^.{50,}[.!?][”"’)]*(?= )/u', $start, $whole ) ? $whole[0] : preg_replace( '/[\s,;:–—-]*\s\S*$/u', '', mb_substr( $start, 0, 180 ) ) . '…';
}

/**
 * The calls of Lunara Film for this year.
 *
 * @return array<string,array<int,array<string,mixed>>> Race => calls, in the order of the Oscar Desk. Without one: the strongest first and then the newest. Calls of one moment stand as they were written.
 */
function lunara_ballot_calls() {
	$strength = array_flip( array( 'front_runner', 'predicted', 'contender', 'watchlist' ) );
	$picks    = lunara_get_oscar_picks(
		array(
			'posts_per_page' => 100,
			'ceremony_year'  => LUNARA_BALLOT_YEAR,
		)
	);
	$calls    = array();
	foreach ( $picks->posts as $post ) {
		$races = get_the_terms( $post->ID, 'oscar_pick_category' );
		if ( ! $races || is_wp_error( $races ) ) {
			continue;
		}
		$meta = static function ( $key ) use ( $post ) { return trim( (string) get_post_meta( $post->ID, '_lunara_pick_' . $key, true ) ); };
		// The night turns a call into "won" or "missed". The ballot keeps to what it was before.
		$status  = '' !== $meta( 'status_before' ) ? $meta( 'status_before' ) : $meta( 'status' );
		$calls[ $races[0]->slug ][] = array(
			'id'     => $post->ID,
			'race'   => $races[0]->name,
			'film'   => $meta( 'film' ),
			'person' => $meta( 'person' ),
			'tt'     => lunara_oscar_pick_sanitize_imdb_id( $meta( 'imdb_id' ), 'tt' ),
			'nm'     => $meta( 'person_id' ),
			'url'    => $meta( 'oscar_entity_url' ),
			'turn'   => lunara_oscar_pick_turn( $post ),
			'place'  => $strength[ $status ] ?? count( $strength ),
			'date'   => $post->post_date,
			'note'   => lunara_ballot_note( $post->post_content ),
		);
	}
	return array_map(
		static function ( $race ) {
			usort( $race, static function ( $a, $b ) { return array( $a['turn'], $a['place'], $b['date'], $a['id'] ) <=> array( $b['turn'], $b['place'], $a['date'], $b['id'] ); } );
			return $race;
		},
		$calls
	);
}

/**
 * A name on the ballot.
 *
 * @param array{0:string,1:string} $film   Title and IMDb number, which can be empty.
 * @param string                   $person Who stands for the film in this race.
 * @return array{film:string,tt:string,person:string,id:string,key:string} The key keeps a mark on its name when others come or go. It begins with the ID of the film.
 */
function lunara_ballot_name( $film, $person = '' ) {
	$id = '' !== $film[1] ? $film[1] : str_replace( ' ', '-', lunara_ballot_plain( $film[0] ) );
	return array(
		'film'   => $film[0],
		'tt'     => $film[1],
		'person' => $person,
		'id'     => $id,
		'key'    => $id . ( '' !== $person ? ':' . str_replace( ' ', '-', lunara_ballot_plain( $person ) ) : '' ),
	);
}

/**
 * Where a call stands among the names of its race.
 *
 * @param array<string,mixed>            $call  A call.
 * @param array<int,array<string,string>> $names Names of the race.
 * @return int -1 when the race does not have it.
 */
function lunara_ballot_place( $call, $names ) {
	$film   = lunara_ballot_plain( $call['film'] );
	$person = explode( ' ', lunara_ballot_plain( $call['person'] ) );
	$last   = end( $person );
	foreach ( '' !== $last ? $names : array() as $at => $name ) { // First the same name, because 2 songs of one film can end with the same word.
		if ( '' !== $call['tt'] && $call['tt'] === $name['tt'] && lunara_ballot_plain( $name['person'] ) === implode( ' ', $person ) ) {
			return $at;
		}
	}
	foreach ( $names as $at => $name ) {
		$same = '' !== $call['tt'] && '' !== $name['tt'] ? $call['tt'] === $name['tt'] : lunara_ballot_plain( $name['film'] ) === $film;
		// Two people can stand for one film. A craft can have the film alone, and then the call says who made it.
		if ( $same && ( '' === $last || '' === $name['person'] || preg_match( '/\b' . $last . '\b/', lunara_ballot_plain( $name['person'] ) ) ) ) {
			return $at;
		}
	}
	return -1;
}

/**
 * The races that Lunara Film calls, in the order of the file.
 *
 * @return array<string,array{name:string,short:string,names:array<int,array<string,string>>,call:int,pick:array<string,mixed>,place:int}>
 */
function lunara_ballot_races() {
	static $races = null;
	if ( null !== $races ) {
		return $races;
	}
	$file  = lunara_ballot_file();
	$calls = lunara_ballot_calls();
	$races = array();
	foreach ( $file['races'] as $slug => $rows ) {
		$names = array_map(
			static function ( $row ) use ( $file ) { return lunara_ballot_name( $file['films'][ ( (array) $row )[0] ], ( (array) $row )[1] ?? '' ); },
			$rows
		);
		$call  = -1;
		foreach ( $calls[ $slug ] ?? array() as $pick ) {
			$at = lunara_ballot_place( $pick, $names );
			// After the nominations only a nominee can win. Before them, a call joins the race.
			if ( $at < 0 && ! $file['nominees'] && '' !== $pick['film'] ) {
				$at      = count( $names );
				$names[] = lunara_ballot_name( array( $pick['film'], $pick['tt'] ), $pick['person'] );
			}
			if ( $at >= 0 && $call < 0 ) {
				$call = $at;
				$top  = $pick;
			}
		}
		if ( $call >= 0 && count( $names ) >= LUNARA_BALLOT_NAMES ) {
			$races[ $slug ] = array(
				'name'  => $top['race'],
				'short' => (string) preg_replace( '/^Best /', '', $top['race'] ),
				'names' => $names,
				'call'  => $call,
				'pick'  => $top,
				'place' => array_search( $slug, array_keys( $file['races'] ), true ),
			);
		}
	}
	return $races;
}

/* -------------------------------------------------------- The pictures ---- */

/**
 * All films that can stand on the ballot: the ones in the file, and those that a
 * call adds.
 *
 * @return array<string,string> IMDb number => title.
 */
function lunara_ballot_films() {
	$films = array_column( lunara_ballot_file()['films'], 0, 1 );
	foreach ( array_merge( ...array_values( lunara_ballot_calls() ) ) as $call ) {
		$films += array( $call['tt'] => $call['film'] );
	}
	unset( $films[''] );
	return $films;
}

/**
 * Plan a look for the pictures of the films: soon after the names change, and
 * then once a week, because a film gets new ones before its first night.
 */
function lunara_ballot_ensure() {
	$stills = get_option( LUNARA_BALLOT_STILLS );
	$file   = lunara_ballot_file();
	$fresh  = is_array( $stills ) && md5( (string) wp_json_encode( $file['films'] ) ) === $stills['films'] && $stills['seen'] > time() - WEEK_IN_SECONDS;
	if ( ! $fresh && ! lunara_ballot_is_over() && ! wp_next_scheduled( LUNARA_BALLOT_EVENT ) ) {
		wp_schedule_single_event( time(), LUNARA_BALLOT_EVENT );
	}
}
add_action( 'init', 'lunara_ballot_ensure', 114 );

/** A call that comes or changes can bring a film without a picture. */
function lunara_ballot_ask() {
	wp_schedule_single_event( time() + MINUTE_IN_SECONDS, LUNARA_BALLOT_EVENT );
}
add_action( 'save_post_lunara_oscar_pick', 'lunara_ballot_ask' );

/** A review of a film brings a poster, changes it or takes it away. */
function lunara_ballot_ask_about( $tt ) {
	if ( isset( lunara_ballot_films()[ $tt ] ) ) {
		lunara_ballot_ask();
	}
}
add_action( 'lunara_title_poster_changed', 'lunara_ballot_ask_about' );

/** @return string The path of a picture at TMDB, '' for another address. */
function lunara_ballot_path( $address ) {
	return preg_match( '#/t/p/[^/]+(/[\w-]+\.(?:jpg|jpeg|png|webp))#', (string) $address, $path ) ? $path[1] : '';
}

/**
 * The poster that a review on this site has for a film, so a film looks the same
 * everywhere.
 *
 * @param string $tt IMDb number.
 * @return string|string[] Its path at TMDB, or the address and the sizes of an upload. '' without a poster.
 */
function lunara_ballot_own_poster( $tt ) {
	$address = lunara_get_title_poster_url_from_site( $tt );
	$path    = lunara_ballot_path( $address );
	$size    = '' === $path ? lunara_image_upload_size( $address ) : array();
	if ( ! $size || $size['height'] < 1.3 * $size['width'] ) { // The picture of a review can be a wide one.
		return $path;
	}
	$set = lunara_image_cdn_width_srcset( $address, array( 185, 342, 500, 780 ), 342, $size );
	return '' !== $set['src'] ? array( $set['src'], $set['srcset'] ) : array( $address, '' );
}

/** Look for the wide picture and the poster of each film. The scheduled event runs this. */
function lunara_ballot_look() {
	$oscars  = lunara_get_oscars_plugin();
	$films   = lunara_ballot_file()['films'];
	$listed  = array_column( $films, 2, 1 );
	$before  = get_option( LUNARA_BALLOT_STILLS );
	$before  = is_array( $before ) ? $before : array();
	$stills  = array();
	$posters = array();
	foreach ( lunara_ballot_films() as $tt => $title ) {
		$film = $oscars ? $oscars->get_title_visual_package( $tt, 'large', true ) : array();
		$data = (array) ( $film['tmdb'] ?? array() );
		$same = array_filter(
			array( $film['title'] ?? '', $data['title'] ?? '', $data['original_title'] ?? '' ),
			static function ( $name ) use ( $title ) { return lunara_ballot_plain( $name ) === lunara_ballot_plain( $title ); }
		);
		// A picture of another film is worse than none.
		$stills[ $tt ]  = $same ? lunara_ballot_path( $film['backdrop_url'] ?? '' ) : '';
		$own            = lunara_ballot_own_poster( $tt );
		$posters[ $tt ] = $own ? $own : ( ! empty( $listed[ $tt ] ) ? $listed[ $tt ] : ( $same ? lunara_ballot_path( $data['poster_full'] ?? '' ) : '' ) ); // A new nominee can come without a poster.
	}
	update_option(
		LUNARA_BALLOT_STILLS,
		array(
			'films'   => md5( (string) wp_json_encode( $films ) ),
			'seen'    => time(),
			'stills'  => array_filter( $stills ) + ( $before['stills'] ?? array() ), // A film that did not answer keeps its last picture.
			'posters' => array_filter( $posters ) + ( $before['posters'] ?? array() ),
		),
		true
	);
}
add_action( LUNARA_BALLOT_EVENT, 'lunara_ballot_look' );

/**
 * The poster of each film on the ballot. Before the first look it is the one in the
 * file.
 *
 * @param array<string,array<string,mixed>> $races The races.
 * @return array<string,string|string[]> ID of the film => the path at TMDB, or the address and the sizes of an upload.
 */
function lunara_ballot_posters( $races ) {
	$kept  = get_option( LUNARA_BALLOT_STILLS );
	$names = array_merge( ...array_values( array_column( $races, 'names' ) ) );
	return array_intersect_key( ( is_array( $kept ) ? $kept['posters'] : array() ) + array_column( lunara_ballot_file()['films'], 2, 1 ), array_column( $names, null, 'id' ) );
}

/**
 * The picture of each film where a wide one belongs: the wide one at TMDB, or the
 * picture that a call for the film has, or its poster.
 *
 * @param array<string,array<string,mixed>>                          $races   The races.
 * @param array<int,array<string,mixed>>                             $calls   The calls of the year.
 * @param array<int,array{src:string,width?:int,height?:int}>        $art     The pictures of the calls.
 * @param array<string,string|string[]>                              $posters The posters.
 * @return array<string,array{src:string,width?:int,height?:int}> ID of the film => picture. One at TMDB is only its path.
 */
function lunara_ballot_pictures( $races, $calls, $art, $posters ) {
	$kept     = get_option( LUNARA_BALLOT_STILLS );
	$stills   = is_array( $kept ) ? $kept['stills'] : array();
	$pictures = array();
	foreach ( array_merge( ...array_values( array_column( $races, 'names' ) ) ) as $name ) {
		$own = array_values( array_filter( $calls, static function ( $call ) use ( $name, $art ) { return ! empty( $art[ $call['id'] ]['src'] ) && lunara_ballot_place( array( 'person' => '' ) + $call, array( $name ) ) === 0; } ) );
		if ( isset( $stills[ $name['id'] ] ) ) {
			$pictures[ $name['id'] ] = array( 'src' => $stills[ $name['id'] ], 'width' => 1280, 'height' => 720 );
		} elseif ( $own ) {
			$pictures[ $name['id'] ] = $art[ $own[0]['id'] ];
		} elseif ( isset( $posters[ $name['id'] ] ) ) {
			$pictures[ $name['id'] ] = array( 'src' => ( (array) $posters[ $name['id'] ] )[0], 'width' => 780, 'height' => 1170 );
		}
	}
	return $pictures;
}

/**
 * The picture of a call, in the sizes that a phone, a computer and a large
 * screen need.
 *
 * @param array{src?:string,width?:int,height?:int} $art   The picture. One at TMDB is only its path.
 * @param bool                                     $large Whether it stands on the large tile.
 * @return string Attributes for an image, '' without a picture.
 */
function lunara_ballot_picture( $art, $large = false ) {
	$source = (string) ( $art['src'] ?? '' );
	if ( '' === $source ) {
		return '';
	}
	$tall = ( $art['height'] ?? 0 ) > ( $art['width'] ?? 0 );
	if ( '/' === $source[0] ) {
		$source = 'https://image.tmdb.org/t/p/' . ( $tall ? 'w780' : 'w1280' ) . $source;
	}
	$sizes = array( 420, 640, 960, 1280, 1800, 2400 );
	$set   = $tall
		? lunara_image_cdn_width_srcset( $source, $sizes, 640, $art ) // The place of a face in a poster is above its middle, so the browser cuts it.
		: lunara_image_cdn_crop_srcset( $source, 3, 2, $sizes, 640, $art );
	return ( $tall ? ' class="is-tall"' : '' )
		. ' src="' . esc_url( '' !== $set['src'] ? $set['src'] : $source ) . '"'
		. ( '' !== $set['srcset'] ? ' srcset="' . esc_attr( $set['srcset'] ) . '" sizes="' . ( $large ? '(min-width: 936px) 34vw, (min-width: 600px) 67vw, 100vw' : '(min-width: 936px) 17vw, (min-width: 600px) 34vw, 50vw' ) . '"' : '' );
}

/** @return bool Whether readers can have a ballot: there are enough calls, and the season is not over. */
function lunara_ballot_is_open() {
	return ! lunara_ballot_is_over() && count( lunara_ballot_races() ) >= LUNARA_BALLOT_RACES;
}

/* ----------------------------------------------------------- The section ---- */

/** The large words of a name: the person, or the film in a race for films. */
function lunara_ballot_large( $name ) {
	return '' !== $name['person'] ? $name['person'] : $name['film'];
}

/**
 * The size of a tile. The first one, Best Picture, has 2 rows and 2 columns. As
 * many of the next ones are 2 columns wide as the last row needs to be full, on a
 * phone (2 columns), a tablet (3) and a computer (6). A tablet has no room for a
 * wide one beside the first tile, and only one in each row below it.
 *
 * @param int $n     The place of the tile, from 0.
 * @param int $races How many tiles there are.
 * @return string Classes.
 */
function lunara_ballot_tile_size( $n, $races ) {
	$size = $n ? '' : ' is-large';
	foreach ( array( 2, 3, 6 ) as $columns ) {
		$turn  = 3 === $columns ? ( $n % 2 ? ( $n - 1 ) / 2 : 0 ) : $n;
		$size .= $turn && $turn <= ( $columns - ( $races + 3 ) % $columns ) % $columns ? ' is-wide-' . $columns : '';
	}
	return $size;
}

/**
 * The ballot.
 *
 * @param array $args {
 *     @type string $title  Heading.
 *     @type string $copy   Introduction.
 *     @type int[]  $order  Its place among the sections of Home, on a computer and on a phone.
 *     @type string $anchor A second name that older links use for this place.
 * }
 * @return string '' without calls, and when the season is over.
 */
function lunara_render_ballot( $args = array() ) {
	$args  = wp_parse_args( $args, array( 'title' => '', 'copy' => '', 'order' => array(), 'anchor' => '' ) );
	if ( ! lunara_ballot_is_open() ) {
		return '';
	}
	$races    = lunara_ballot_races();
	$file     = lunara_ballot_file();
	$calls    = array_merge( ...array_values( lunara_ballot_calls() ) );
	$art      = lunara_oscars_pick_visuals(
		array_map(
			static function ( $call ) {
				return array( 'id' => $call['id'], 'call' => $call['film'], 'film_raw' => $call['film'], 'person' => $call['person'], 'person_id' => $call['nm'], 'imdb_id' => $call['tt'], 'url' => $call['url'] );
			},
			$calls
		)
	);
	$posters  = lunara_ballot_posters( $races );
	$pictures = lunara_ballot_pictures( $races, $calls, $art, $posters );
	$facts    = array(
		'year'     => $file['year'],
		'letter'   => $file['letter'],
		'nominees' => $file['nominees'],
		'opens'    => lunara_ballot_opens(),
		'winners'  => (object) lunara_ballot_winners(),
		'results'  => rest_url( LUNARA_BALLOT_ROUTE ),
		'send'     => home_url( '/oscars/' ),
		'stills'   => (object) array_column( array_map( null, array_keys( $pictures ), array_column( $pictures, 'src' ) ), 1, 0 ),
		'tall'     => array_keys( array_filter( $pictures, static function ( $picture ) { return ( $picture['height'] ?? 0 ) > ( $picture['width'] ?? 0 ); } ) ),
		'posters'  => (object) $posters,
	);
	$heading  = wp_unique_id( 'lunara-ballot-' );
	$ordinal  = lunara_oscar_ceremony_ordinal_from_year( $file['year'] );

	ob_start();
	?>
	<section class="lunara-home-section lunara-ballot" id="ballot"<?php echo $args['order'] ? ' data-home' : ''; ?><?php echo $args['order'] ? vsprintf( ' style="--ballot-order:%d;--ballot-order-phone:%d"', $args['order'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two numbers. ?> data-lunara-ballot="<?php echo esc_attr( (string) wp_json_encode( $facts ) ); ?>" aria-labelledby="<?php echo esc_attr( $heading ); ?>">
		<?php if ( '' !== $args['anchor'] ) : ?>
			<span id="<?php echo esc_attr( $args['anchor'] ); ?>"></span>
		<?php endif; ?>
		<div class="lunara-ballot-inner">
			<header class="lunara-ballot-head">
				<h2 class="lunara-ballot-title" id="<?php echo esc_attr( $heading ); ?>"><?php echo esc_html( '' !== $args['title'] ? $args['title'] : __( 'Your Oscar ballot', 'lunara-film' ) ); ?></h2>
				<p class="lunara-ballot-copy"><?php echo esc_html( '' !== $args['copy'] ? $args['copy'] : sprintf( /* translators: %d: number of races */ __( 'Mark %d winners. Compare with Lunara Film.', 'lunara-film' ), count( $races ) ) ); ?></p>
				<p class="lunara-ballot-days" hidden></p>
			</header>
			<div class="lunara-ballot-stage">
				<?php foreach ( array_keys( $races ) as $n => $slug ) : ?>
					<?php
					$race = $races[ $slug ];
					$all  = count( $race['names'] );
					$word = max( array_map( 'mb_strlen', preg_split( '/[\s-]+/u', implode( ' ', array_map( 'lunara_ballot_large', $race['names'] ) ) ) ) ); // The longest one must fit under a poster.
					?>
					<div class="lunara-ballot-race<?php echo $n ? '' : ' is-open'; ?>" data-race="<?php echo esc_attr( $slug ); ?>" data-place="<?php echo (int) $race['place']; ?>" data-call="<?php echo (int) $race['call']; ?>">
						<p class="lunara-ballot-race-name" role="heading" aria-level="3" tabindex="-1"><?php echo esc_html( $race['name'] ); ?></p>
						<div class="lunara-ballot-names<?php echo esc_attr( ( $all > 6 ? ' is-long' : '' ) . ( $all > 7 ? ' is-many' : '' ) ); ?>" role="list" style="--all:<?php echo (int) $all; ?>;--word:<?php echo (int) $word; ?>">
							<?php foreach ( array_chunk( $race['names'], 2, true ) as $pair ) : ?>
								<div class="lunara-ballot-pair" role="none">
									<?php foreach ( $pair as $i => $name ) : ?>
										<div class="lunara-ballot-film" role="listitem" style="--n:<?php echo (int) $i; ?>;--long:<?php echo (int) mb_strlen( lunara_ballot_large( $name ) ); ?>"><button type="button" data-key="<?php echo esc_attr( $name['key'] ); ?>" aria-pressed="false"><b><?php echo esc_html( lunara_ballot_large( $name ) ); ?></b><?php echo '' !== $name['person'] ? ' <i>' . esc_html( $name['film'] ) . '</i>' : ''; ?></button></div>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<ol class="lunara-ballot-sheet" role="list" hidden>
				<?php foreach ( array_keys( $races ) as $n => $slug ) : ?>
					<?php $race = $races[ $slug ]; ?>
					<li class="lunara-ballot-tile<?php echo esc_attr( lunara_ballot_tile_size( $n, count( $races ) ) ); ?>" data-race="<?php echo esc_attr( $slug ); ?>">
						<?php
						// A call without a picture of its own shows the one of its film.
						$picture = $art[ $race['pick']['id'] ] ?? array();
						$picture = ! empty( $picture['src'] ) ? $picture : ( $pictures[ $race['names'][ $race['call'] ]['id'] ] ?? array() );
						$picture = lunara_ballot_picture( $picture, ! $n );
						echo '' !== $picture ? '<img' . $picture . ' width="600" height="400" alt="" loading="lazy" decoding="async">' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lunara_ballot_picture().
						$person = '' !== $race['pick']['person'] ? $race['pick']['person'] : $race['names'][ $race['call'] ]['person'];
						?>
						<p class="lunara-ballot-tile-race"><?php echo esc_html( $race['short'] ); ?></p>
						<p class="lunara-ballot-tile-name"><?php echo esc_html( '' !== $person ? $person : $race['pick']['film'] ); ?></p>
						<?php if ( '' !== $person ) : ?>
							<p class="lunara-ballot-tile-film"><?php echo esc_html( $race['pick']['film'] ); ?></p>
						<?php endif; ?>
						<p class="lunara-ballot-tile-note"><?php echo esc_html( $race['pick']['note'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="lunara-ballot-source">
				<?php
				if ( $file['nominees'] ) {
					$source = sprintf( /* translators: %s: "99th" */ __( 'The nominees of the %s Academy Awards.', 'lunara-film' ), $ordinal );
				} elseif ( gmdate( 'Y-m-d' ) <= $file['named'] ) {
					$source = sprintf( /* translators: %s: "January 21" */ __( 'Until %s: names from the Critics Choice Awards, the Golden Globes and Lunara Film.', 'lunara-film' ), wp_date( 'F j', strtotime( $file['named'] . ' 18:00 UTC' ) ) );
				} else { // The day is past, and the file does not hold the nominees yet.
					$source = __( 'Names from the Critics Choice Awards, the Golden Globes and Lunara Film.', 'lunara-film' );
				}
				echo esc_html( $source );
				?>
				<a href="<?php echo esc_url( home_url( '/oscar-picks/' ) ); ?>"><?php esc_html_e( 'All calls', 'lunara-film' ); ?></a>
				<?php if ( current_user_can( LUNARA_BALLOT_CAN ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=lunara_oscar_pick&page=' . LUNARA_BALLOT_SCREEN ) ); ?>"><?php esc_html_e( 'Set the winners', 'lunara-film' ); ?></a>
				<?php endif; ?>
			</p>
			<noscript><style>.lunara-ballot-stage{display:none}.lunara-ballot .lunara-ballot-sheet[hidden]{display:grid!important}</style></noscript>
		</div>
	</section>
	<?php
	lunara_ballot_assets();
	return (string) ob_get_clean();
}

/* ------------------------------------------------------- Where it stands ---- */

/** The section as a block, on any page. */
function lunara_section_ballot( $attrs = array() ) {
	return lunara_render_ballot(
		array(
			'title' => lunara_section_text( $attrs, 'title' ),
			'copy'  => lunara_section_text( $attrs, 'copy' ),
		)
	);
}

/** @return bool Whether Home shows the section by itself: until its layout is in blocks, or it holds the block. */
function lunara_ballot_is_on_home() {
	return is_front_page() && ! lunara_home_canvas_is_active() && ! has_block( LUNARA_BALLOT_BLOCK, lunara_home_front_page_id() );
}

/** @return string The section on Home, where it is the last one (front-page.php). */
function lunara_render_home_ballot() {
	return lunara_ballot_is_on_home() ? lunara_render_ballot( array( 'order' => array( 99, 99 ) ) ) : '';
}

/** @return bool Whether the page that starts now shows the section. */
function lunara_ballot_is_on_page() {
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	$here = ( $post instanceof WP_Post && has_block( LUNARA_BALLOT_BLOCK, $post ) ) || lunara_ballot_is_on_home() || lunara_ballot_is_on_oscars();
	return $here && lunara_ballot_is_open(); // The calls come last: a page without the section does not ask for them.
}

/** @return bool Whether this is the front page of the Oscars, with the live views of the plugin. */
function lunara_ballot_is_on_oscars() {
	return lunara_is_oscars_portal_route() && lunara_oscars_portal_live_ready() && lunara_oscars_portal_live_shows( 'board' );
}

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_ballot_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-ballot.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-ballot', 'done' ) ) {
		wp_enqueue_style( 'lunara-ballot', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-ballot.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-ballot', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-ballot', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_ballot_head() {
	if ( lunara_ballot_is_on_page() ) {
		lunara_print_cacheable_stylesheet( 'lunara-ballot', 'assets/css/lunara-ballot.css' );
	}
}
add_action( 'wp_head', 'lunara_ballot_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the section yet. */
function lunara_ballot_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-ballot.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-ballot', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_ballot_editor_style', 41 );

/**
 * A ballot that a reader sends says so in the preview of the message.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_ballot_share_tags( $tags ) {
	$races = is_array( $tags ) && isset( $_GET['ballot'] ) && lunara_ballot_is_on_page() ? lunara_ballot_races() : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a shared link, read only.
	if ( $races ) {
		$tags['og:title']       = sprintf( /* translators: %d: year of the show */ __( 'My %d Oscar ballot', 'lunara-film' ), lunara_ballot_file()['year'] );
		$tags['og:description'] = time() < lunara_ballot_opens()
			? sprintf( /* translators: %d: number of races */ __( 'I marked my winners in %d races. Mark yours, and see where we agree.', 'lunara-film' ), count( $races ) )
			: sprintf( /* translators: %d: number of races */ __( 'I marked my winners in %d races. See how my ballot does against Lunara Film.', 'lunara-film' ), count( $races ) );
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_ballot_share_tags', 20 );
