<?php
/**
 * Name the film (5.7.0): the first words of a review, and four posters.
 *
 * Every review here opens with one line that stands for the whole film and
 * hardly ever says its name. A reader gets that line word by word, and names
 * the film from four posters. Each day has one film, the same for everybody;
 * after it, a reader can go on through all reviews.
 *
 * A scheduled event writes one list (JSON, in uploads/lunara-film/): each film
 * with its line, the films that stand beside it, and the order of the days. It
 * runs after the Review Wall was built, so after every change of a review; a
 * visitor's request never does it. Before the first build the section is
 * absent.
 *
 * The page prints the film of the day as a line and four links, so it says
 * something without JavaScript. The script (assets/js/lunara-name-film.js)
 * hides the words, lets them come, and keeps the days in a row on the reader's
 * device.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_NAME_FILM_OPTION = 'lunara_name_film';
const LUNARA_NAME_FILM_DAYS   = 'lunara_name_film_days';
const LUNARA_NAME_FILM_EVENT  = 'lunara_name_film_build';
const LUNARA_NAME_FILM_BLOCK  = 'lunara/name-the-film';

/** Raise this when the list changes shape: it is then built again. */
const LUNARA_NAME_FILM_FORMAT = 1;

/** The least and the most words of a line. */
const LUNARA_NAME_FILM_WORDS = array( 5, 36 );

/** A new review waits this many days for its turn, because until then Home shows its first words. */
const LUNARA_NAME_FILM_WAIT = 14;

/**
 * The first two weeks, chosen by hand; after them chance decides. The Holdovers,
 * The Dark Knight, Fargo, Parasite, The Grand Budapest Hotel, Get Out,
 * Spider-Man 2, Barbie, Unforgiven, Midsommar, Catch Me If You Can, Dune,
 * The Big Lebowski, Everything Everywhere All at Once.
 */
const LUNARA_NAME_FILM_FIRST = array( 'tt14849194', 'tt0468569', 'tt0116282', 'tt6751668', 'tt2278388', 'tt5052448', 'tt0316654', 'tt1517268', 'tt0105695', 'tt8772262', 'tt0264464', 'tt1160419', 'tt0118715', 'tt6710474' );

/* ------------------------------------------------------------- The lines ---- */

/**
 * The first words of a review: whole sentences of its first paragraph, up to
 * the most words of a line, without a warning about spoilers.
 *
 * @param string $paragraph Text without tags.
 * @return string '' when it is too short or too long for a line.
 */
function lunara_name_film_line( $paragraph ) {
	$text = trim( (string) preg_split( '/\s*\b(?:(?:FULL|MAJOR|MILD) )?SPOILERS?\b/', $paragraph )[0] );
	$line = '';
	foreach ( preg_split( '/(?<=[.!?…"”\'])\s+(?=["“\']?\p{Lu})/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $sentence ) {
		if ( '' !== $line && lunara_name_film_count( $line . ' ' . $sentence ) > LUNARA_NAME_FILM_WORDS[1] ) {
			break;
		}
		$line = trim( $line . ' ' . $sentence );
	}
	$count = lunara_name_film_count( $line );
	return $count >= LUNARA_NAME_FILM_WORDS[0] && $count <= LUNARA_NAME_FILM_WORDS[1] ? $line : '';
}

/** @return int How many words a text has. */
function lunara_name_film_count( $text ) {
	return count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * Put bars around the name of the film where the line says it: the whole name,
 * a part of it ("Batman" for Batman Begins, "Eddie Coyle" for The Friends of
 * Eddie Coyle), or one telling word ("marriage" for Marriage Story). Small
 * words, and those that any review can hold, stay.
 *
 * @param string $line Line with plain apostrophes.
 * @param string $film Name of the film.
 * @return string The line; each second part between bars is the name.
 */
function lunara_name_film_hide( $line, $film ) {
	$small = array( 'the', 'a', 'an', 'of', 'and', 'in', 'to', 'on', 'for', 'with', 'from', 'at', 'by', 'is', 'it', 'its', 'not', 'no', 'or', 'as', 'my', 'your', 'our', 'we', 'he', 'she', 'one', 'part', 'vol', 'chapter', 'movie', 'film', 'story', 'after', 'again', 'another', 'before', 'every', 'everything', 'everywhere', 'first', 'last', 'little', 'never', 'other', 'place', 'thing', 'three', 'time', 'under', 'where', 'years' );
	preg_match_all( "/[\p{L}\p{N}][\p{L}\p{N}'.-]*/u", str_replace( array( '’', '‘' ), "'", html_entity_decode( $film, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), $found );
	$words = array_map( static function ( $word ) { return (string) preg_replace( "/(?:'s)?[.']*$/u", '', $word ); }, $found[0] );
	$count = count( $words );
	$tells = array_map( static function ( $word ) use ( $small, $count ) { return 1 === $count || ! in_array( strtolower( $word ), $small, true ); }, $words );
	$alone = static function ( $pattern ) { return '/(?<![\p{L}\p{N}])' . $pattern . '(?![\p{L}\p{N}])/u'; };
	$rules = array();
	for ( $from = 0; $from < $count; ++$from ) {
		// Two words or more of the name, as they stand there.
		for ( $to = $count; $to > $from + 1; --$to ) {
			$run   = array_slice( $words, $from, $to - $from );
			$large = count( preg_grep( '/^[\p{Lu}\p{N}]/u', $run ) );
			if ( array_filter( array_slice( $tells, $from, $to - $from ) ) && $large > 1 && preg_match( '/^[\p{Lu}\p{N}]/u', $run[0] ) ) {
				$rules[] = $alone( implode( "(?:'s)?[\s:,–—-]+", array_map( static function ( $word ) { return preg_quote( $word, '/' ); }, $run ) ) );
			}
		}
		// One word: a long one in any case, a short one as it stands in the name.
		$word   = $words[ $from ];
		$length = (int) preg_match_all( '/./u', $word );
		if ( $tells[ $from ] && ( $length > 3 || 1 === $count || ( $length > 2 && preg_match( '/^(?:\d+|[\p{Lu}.]+)$/u', $word ) ) ) ) {
			$rules[] = $alone( preg_quote( $word, '/' ) ) . ( $length > 4 ? 'i' : '' );
		}
	}

	$spans = array();
	foreach ( $rules as $rule ) {
		preg_match_all( $rule, $line, $matches, PREG_OFFSET_CAPTURE );
		foreach ( $matches[0] as list( $match, $at ) ) {
			$spans[] = array( $at, $at + strlen( $match ) );
		}
	}
	sort( $spans );
	$parts = array();
	foreach ( $spans as list( $from, $to ) ) {
		$last = count( $parts ) - 1;
		if ( $last >= 0 && $from <= $parts[ $last ][1] + 1 ) {
			$parts[ $last ][1] = max( $parts[ $last ][1], $to );
		} else {
			$parts[] = array( $from, $to );
		}
	}
	foreach ( array_reverse( $parts ) as list( $from, $to ) ) {
		$line = substr( $line, 0, $from ) . '|' . substr( $line, $from, $to - $from ) . '|' . substr( $line, $to );
	}
	return $line;
}

/* ---------------------------------------------------- The other posters ---- */

/** @return int A number that is always the same for the same words, and looks like chance. */
function lunara_name_film_luck( ...$words ) {
	return (int) hexdec( substr( md5( implode( '|', $words ) ), 0, 7 ) );
}

/**
 * Every film with a line and a poster, newest review first. A film with two
 * reviews opens with the one that does not tell the ending.
 *
 * @return array<string,array<string,mixed>> Key => row of the Wall and `line`.
 */
function lunara_name_film_films() {
	$films = array();
	foreach ( lunara_review_wall_rows() as $row ) {
		$paragraphs = lunara_connect_films_paragraphs( get_post( $row['id'] ) );
		$line       = lunara_name_film_line( $paragraphs[0] ?? '' );
		$spoils     = lunara_connect_films_spoils( $row, $paragraphs );
		if ( '' !== $line && '' !== $row['poster'] && ( ! isset( $films[ $row['key'] ] ) || ( ! $spoils && $films[ $row['key'] ]['spoils'] ) ) ) {
			$films[ $row['key'] ] = array( 'line' => $line, 'spoils' => $spoils ) + $row;
		}
	}
	return $films;
}

/**
 * Three films to stand beside each film, near enough to make a reader think:
 * by the same director when the line names the director, from the same world,
 * linked to it by a review, or from the same years. A film that the line names
 * is none of them.
 *
 * @param array<string,array<string,mixed>> $films Films.
 * @return array<string,string[]> Key => three keys.
 */
function lunara_name_film_beside( $films ) {
	$map  = lunara_connect_films_data();
	$near = array();
	foreach ( $map ? $map['links'] : array() as $link ) {
		$from                 = $map['films'][ $link[0] ][2];
		$to                   = $map['films'][ $link[1] ][2];
		$near[ $from ][ $to ] = true;
		$near[ $to ][ $from ] = true;
	}
	$marvel = lunara_draw_line_named( lunara_draw_line_sets()['marvel'][1] )[0];
	$people = array_map( static function ( $film ) { return lunara_connect_films_directors( $film['director'] ); }, $films );
	$beside = array();
	foreach ( $films as $key => $film ) {
		$named = array_filter( $people[ $key ], static function ( $name ) use ( $film ) { return preg_match( '/\b' . preg_quote( ltrim( strrchr( ' ' . $name, ' ' ) ), '/' ) . '\b/u', $film['line'] ); } );
		$fits  = array();
		foreach ( $films as $other => $row ) {
			if ( $other === $key || $row['film'] === $film['film'] || false !== strpos( $film['line'], lunara_connect_films_plain( $row['film'] ) ) ) {
				continue;
			}
			$same           = (bool) array_intersect( $people[ $key ], $people[ $other ] );
			$world          = isset( $marvel[ $key ] ) + isset( $marvel[ $other ] );
			$fits[ $other ] = lunara_name_film_luck( $key, $other ) / 0xfffffff
				+ ( $same ? ( $named ? 10 : 1.2 ) : 0 )
				+ array( 0, -1.5, 6 )[ $world ]
				+ ( isset( $near[ $key ][ $other ] ) ? 1.6 : 0 )
				- ( $film['year'] && $row['year'] ? min( 30, abs( $film['year'] - $row['year'] ) ) / 12 : 1 );
		}
		arsort( $fits );
		$three = array();
		foreach ( array_keys( $fits ) as $other ) {
			$three += array( $films[ $other ]['film'] => (string) $other ); // Of two films with one name, one.
		}
		$beside[ $key ] = array_slice( array_values( $three ), 0, 3 );
	}
	return array_filter( $beside, static function ( $three ) { return 3 === count( $three ); } );
}

/* -------------------------------------------------------------- The days ---- */

/** @return int How many days one date is after another. */
function lunara_name_film_day( $from, $to ) {
	return max( 0, (int) round( ( strtotime( $to . ' UTC' ) - strtotime( $from . ' UTC' ) ) / DAY_IN_SECONDS ) );
}

/**
 * The film of each day. A day that began keeps its film, and so does the next
 * one, which begins earlier in the east. A new review has its day two to six
 * weeks later. A film that had its day waits behind all others.
 *
 * @param string[] $keys  Films, newest review first.
 * @param string   $today Date.
 * @return array{start:string,order:string[]} The date of the first film, and a film for each day from then on.
 */
function lunara_name_film_days( $keys, $today ) {
	$days = get_option( LUNARA_NAME_FILM_DAYS );
	$plan = is_array( $days ) ? $days['order'] : LUNARA_NAME_FILM_FIRST;
	$now  = is_array( $days ) ? lunara_name_film_day( $days['start'], $today ) : 0;
	$done = array_slice( $plan, 0, $now );
	$keep = max( 0, count( $keys ) - 30 );
	$past = $keep ? array_slice( $done, -$keep ) : array();
	$next = array_values( array_diff( array_intersect( array_merge( array_slice( $plan, $now ), $done ), $keys ), $past ) );
	$free = array_diff( $keys, $past, $next );
	$new  = array_intersect( $free, array_slice( $keys, 0, LUNARA_NAME_FILM_WAIT ) );
	$old  = array_diff( $free, $new );
	usort( $old, static function ( $a, $b ) { return lunara_name_film_luck( 'first', $a ) <=> lunara_name_film_luck( 'first', $b ); } );
	$next = array_merge( $next, $old );
	foreach ( $new as $key ) {
		array_splice( $next, min( count( $next ), LUNARA_NAME_FILM_WAIT + lunara_name_film_luck( 'day', $key ) % 30 ), 0, $key );
	}
	return array(
		'start' => gmdate( 'Y-m-d', strtotime( $today . ' UTC' ) - count( $past ) * DAY_IN_SECONDS ),
		'order' => array_merge( $past, $next ),
	);
}

/* ------------------------------------------------------------- The build ---- */

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_name_film_folder() {
	return array_map( static function ( $wall ) { return '' === $wall ? '' : str_replace( '/lunara-wall', '/lunara-film', $wall ); }, lunara_review_wall_folder() );
}

/** @return array<string,mixed> The build visitors get; empty before the first one. */
function lunara_name_film_state() {
	$state = get_option( LUNARA_NAME_FILM_OPTION );
	return is_array( $state ) && ! empty( $state['list'] ) && LUNARA_NAME_FILM_FORMAT === $state['format'] ? $state : array();
}

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_name_film_schedule( $delay = MINUTE_IN_SECONDS ) {
	if ( ! wp_next_scheduled( LUNARA_NAME_FILM_EVENT ) ) {
		wp_schedule_single_event( time() + $delay, LUNARA_NAME_FILM_EVENT );
	}
}

/** The Wall is built after a review or its poster changes, and the film map knows which films belong together. Both plan this build too. */
function lunara_name_film_after_others() {
	lunara_name_film_schedule();
}
add_action( LUNARA_REVIEW_WALL_EVENT, 'lunara_name_film_after_others', 20 );
add_action( 'add_option_' . LUNARA_CONNECT_FILMS_OPTION, 'lunara_name_film_after_others' );
add_action( 'update_option_' . LUNARA_CONNECT_FILMS_OPTION, 'lunara_name_film_after_others' );

/** The first build, and a new one after the format changed. One that could not be written waits a day. */
function lunara_name_film_ensure() {
	if ( lunara_name_film_state() ) {
		return;
	}
	$state = get_option( LUNARA_NAME_FILM_OPTION );
	if ( is_array( $state ) && LUNARA_NAME_FILM_FORMAT === $state['format'] && $state['failed'] > time() - DAY_IN_SECONDS ) {
		return;
	}
	lunara_name_film_schedule( 0 );
}
add_action( 'init', 'lunara_name_film_ensure', 113 );

/** Write the list. The scheduled event runs this. */
function lunara_name_film_build() {
	list( $folder ) = lunara_name_film_folder();
	$films          = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_name_film_films() : array();
	$beside         = lunara_name_film_beside( $films );
	$films          = array_intersect_key( $films, $beside );
	$file           = '';
	if ( $films ) {
		$keys  = array_map( 'strval', array_keys( $films ) );
		$place = array_flip( $keys );
		$today = wp_date( 'Y-m-d' );
		$days  = lunara_name_film_days( $keys, $today );
		$from  = max( 0, lunara_name_film_day( $days['start'], $today ) - 1 ); // Yesterday, which is not over in the west.
		$list  = array(
			'start' => gmdate( 'Y-m-d', strtotime( $days['start'] . ' UTC' ) + $from * DAY_IN_SECONDS ),
			'days'  => array(),
			'films' => array(),
		);
		foreach ( array_slice( $days['order'], $from ) as $key ) {
			$list['days'][] = $place[ $key ] ?? 0; // The film of yesterday can be gone.
		}
		foreach ( $films as $key => $film ) {
			$four = array_values( array_intersect_key( $place, array_flip( $beside[ $key ] ) ) );
			array_splice( $four, lunara_name_film_luck( 'place', $key ) % 4, 0, $place[ $key ] );
			$poster          = lunara_review_wall_poster( $film['poster'], 342, 'w342' );
			$list['films'][] = array(
				$film['film'],
				$film['year'],
				$film['director'],
				$film['score'],
				$film['url'],
				(string) $key,
				(string) preg_replace( '#^https://image\.tmdb\.org/t/p/w342(?=/)#', '', $poster ),
				$film['take'],
				lunara_connect_films_words( lunara_name_film_hide( $film['line'], $film['film'] ) ),
				$four,
			);
		}
		$file = lunara_review_wall_write( $folder, 'films', 'json', (string) wp_json_encode( $list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	}

	$before = get_option( LUNARA_NAME_FILM_OPTION );
	if ( '' === $file && lunara_name_film_state() ) {
		lunara_name_film_schedule( DAY_IN_SECONDS ); // The last build stays until a new one works.
		return;
	}
	$after = array(
		'format' => LUNARA_NAME_FILM_FORMAT,
		'list'   => $file,
		'failed' => '' === $file ? time() : 0,
	);
	if ( '' !== $file ) {
		update_option( LUNARA_NAME_FILM_DAYS, $days, false );
		lunara_review_wall_retire( $folder, $before, $after );
	}
	if ( $after !== $before ) {
		update_option( LUNARA_NAME_FILM_OPTION, $after, true );
	}
}
add_action( LUNARA_NAME_FILM_EVENT, 'lunara_name_film_build' );

/* ----------------------------------------------------------- The section ---- */

/** @return array<string,mixed> The list of the current build; empty without one. */
function lunara_name_film_data() {
	static $read = array();
	$state          = lunara_name_film_state();
	list( $folder ) = lunara_name_film_folder();
	if ( ! $state || '' === $folder ) {
		return array();
	}
	if ( ! isset( $read[ $state['list'] ] ) ) {
		$file                   = $folder . '/' . $state['list'];
		$data                   = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme's own build.
		$read[ $state['list'] ] = is_array( $data ) && ! empty( $data['days'] ) ? $data : array();
	}
	return $read[ $state['list'] ];
}

/** @return int The film in the address, for a link that a friend sent; -1 without one. */
function lunara_name_film_asked( $data ) {
	$key = isset( $_GET['name-the-film'] ) && is_string( $_GET['name-the-film'] ) ? sanitize_key( wp_unslash( $_GET['name-the-film'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a shared link, read only.
	$at  = '' === $key ? false : array_search( $key, array_column( $data['films'], 5 ), true );
	return false === $at ? -1 : $at;
}

/**
 * Print the section.
 *
 * @param array<string,mixed> $args {
 *     @type string $title Heading.
 *     @type string $copy  Introduction.
 *     @type int[]  $order Its place among the sections of Home, on a computer and on a phone.
 * }
 * @return string '' before the first build.
 */
function lunara_render_name_film( $args = array() ) {
	$args = wp_parse_args( $args, array( 'title' => '', 'copy' => '', 'order' => array() ) );
	$data = lunara_name_film_data();
	if ( ! $data ) {
		return '';
	}
	$asked  = lunara_name_film_asked( $data );
	$today  = $data['days'][ lunara_name_film_day( $data['start'], wp_date( 'Y-m-d' ) ) % count( $data['days'] ) ];
	$film   = $data['films'][ $asked >= 0 ? $asked : $today ];
	$four   = array_map( static function ( $at ) use ( $data ) { return $data['films'][ $at ]; }, $film[9] );
	$puzzle = array(
		'film' => $film,
		// The script needs only the name, the key and the poster of the others.
		'four' => array_map( static function ( $one ) { return array( $one[0], 5 => $one[5], 6 => $one[6] ); }, $four ),
	);
	list( , $address ) = lunara_name_film_folder();
	$heading           = wp_unique_id( 'lunara-name-film-' );

	ob_start();
	?>
	<section class="lunara-home-section lunara-name-film" id="name-the-film"<?php echo $args['order'] ? vsprintf( ' style="--film-order:%d;--film-order-phone:%d"', $args['order'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two numbers. ?> data-lunara-name-film="<?php echo esc_url( $address . '/' . lunara_name_film_state()['list'] ); ?>" data-day="<?php echo esc_attr( $asked < 0 || $asked === $today ? wp_date( 'Y-m-d' ) : '' ); ?>" data-puzzle="<?php echo esc_attr( (string) wp_json_encode( $puzzle, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?>" aria-labelledby="<?php echo esc_attr( $heading ); ?>">
		<div class="lunara-name-film-inner"><div class="lunara-name-film-table">
			<header class="lunara-name-film-head">
				<h2 class="lunara-name-film-title" id="<?php echo esc_attr( $heading ); ?>"><?php echo esc_html( '' !== $args['title'] ? $args['title'] : __( 'Name the film', 'lunara-film' ) ); ?></h2>
				<p class="lunara-name-film-copy"><?php echo esc_html( '' !== $args['copy'] ? $args['copy'] : __( 'The first words of a review. Which film is it?', 'lunara-film' ) ); ?></p>
				<p class="lunara-name-film-count" hidden></p>
			</header>
			<p class="lunara-name-film-line" style="--film-fit:<?php echo esc_attr( (string) round( 1 / sqrt( mb_strlen( $film[8] ) ), 3 ) ); ?>">
				<span class="lunara-name-film-words">
					<?php
					foreach ( explode( '|', $film[8] ) as $n => $part ) {
						echo $n % 2 ? '<span class="lunara-name-film-gap"><span class="lunara-screen-reader-text">' . esc_html__( 'the film', 'lunara-film' ) . '</span></span>' : esc_html( $part );
					}
					?>
				</span>
			</p>
			<div class="lunara-name-film-stage">
				<ul class="lunara-name-film-four" role="list">
					<?php foreach ( $four as $n => $one ) : ?>
						<li style="--n:<?php echo (int) $n; ?>">
							<a href="<?php echo esc_url( $one[4] ); ?>">
								<img src="<?php echo esc_url( lunara_draw_line_poster( $one[6], 342 ) ); ?>" alt="" width="342" height="513" loading="lazy" decoding="async">
								<span><?php echo esc_html( $one[0] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<div class="lunara-name-film-told" hidden>
					<p class="lunara-name-film-verdict"></p>
					<p class="lunara-name-film-name"></p>
					<p class="lunara-name-film-facts"></p>
					<p class="lunara-name-film-take"></p>
				</div>
				<div class="lunara-name-film-ways" hidden>
					<a class="lunara-name-film-read" href="<?php echo esc_url( $film[4] ); ?>"><span><?php esc_html_e( 'Read the review', 'lunara-film' ); ?></span></a>
					<button type="button" class="lunara-name-film-next"><?php esc_html_e( 'Another film', 'lunara-film' ); ?></button>
					<button type="button" class="lunara-name-film-share"><?php esc_html_e( 'Send to a friend', 'lunara-film' ); ?></button>
				</div>
			</div>
			<button type="button" class="lunara-name-film-all" hidden><?php esc_html_e( 'Show all words', 'lunara-film' ); ?></button>
		</div></div>
	</section>
	<?php
	lunara_name_film_assets();
	return (string) ob_get_clean();
}

/* ------------------------------------------------------- Where it stands ---- */

/** The section as a block, on any page. */
function lunara_section_name_film( $attrs = array() ) {
	return lunara_render_name_film(
		array(
			'title' => lunara_section_text( $attrs, 'title' ),
			'copy'  => lunara_section_text( $attrs, 'copy' ),
		)
	);
}

/** @return bool Whether Home shows the section by itself: until its layout is in blocks, or it holds the block. */
function lunara_name_film_is_on_home() {
	return is_front_page() && ! lunara_home_canvas_is_active() && ! has_block( LUNARA_NAME_FILM_BLOCK, lunara_home_front_page_id() );
}

/** @return string The section on Home, directly after the Review Wall. */
function lunara_render_home_name_film() {
	$orders = array( lunara_get_home_section_order_map(), lunara_get_home_section_mobile_order_map() );
	return lunara_name_film_is_on_home() ? lunara_render_name_film( array( 'order' => array_column( $orders, 'featured' ) ) ) : '';
}

/** @return bool Whether the page that starts now shows the section. */
function lunara_name_film_is_on_page() {
	if ( ! lunara_name_film_state() ) {
		return false;
	}
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	return ( $post instanceof WP_Post && has_block( LUNARA_NAME_FILM_BLOCK, $post ) ) || lunara_name_film_is_on_home();
}

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_name_film_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-name-film.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-name-film', 'done' ) ) {
		wp_enqueue_style( 'lunara-name-film', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-name-film.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-name-film', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-name-film', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_name_film_head() {
	if ( lunara_name_film_is_on_page() ) {
		lunara_print_cacheable_stylesheet( 'lunara-name-film', 'assets/css/lunara-name-film.css' );
	}
}
add_action( 'wp_head', 'lunara_name_film_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the section yet. */
function lunara_name_film_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-name-film.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-name-film', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_name_film_editor_style', 41 );

/**
 * A link that a reader sends asks its question in the preview of the message:
 * the line, without the name of the film.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_name_film_share_tags( $tags ) {
	$data  = is_array( $tags ) && isset( $_GET['name-the-film'] ) && lunara_name_film_is_on_page() ? lunara_name_film_data() : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a shared link, read only.
	$asked = $data ? lunara_name_film_asked( $data ) : -1;
	if ( $asked >= 0 ) {
		$film                   = $data['films'][ $asked ];
		$tags['og:title']       = __( 'Which film is it?', 'lunara-film' );
		$tags['og:description'] = '“' . preg_replace( '/\|[^|]*\|/u', '▇▇▇▇', $film[8] ) . '”';
		$tags['og:url']         = add_query_arg( 'name-the-film', $film[5], is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' ) );
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_name_film_share_tags', 20 );
