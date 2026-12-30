<?php
/**
 * The Debrief on the homepage: a film that the visitor saw, and a gold line from it
 * to each of three others, with the reason in plain words (5.20.14; the first form
 * came with 5.20.13).
 *
 * "Seen Babylon? Watch these 3 next." The lines draw one after another, then each
 * film opens with the note of the critic. A companion with a review of its own can
 * take the place of the first film, and a visitor can pick any reviewed film.
 *
 * A scheduled event writes one list (JSON, in uploads/lunara-walk/): every film of
 * every Debrief, with its scene, its poster, its link and, for a review, its three
 * notes. It runs after the film map was built, so after every change of a review or
 * a note; a visitor's request never does it. Before the first build the section is
 * absent.
 *
 * The page prints the first film with its verdict, the row of films to pick from,
 * and the three notes for a reader without JavaScript. The script
 * (assets/js/lunara-debrief-walk.js) asks for the list when the reader comes near.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_DEBRIEF_WALK_OPTION = 'lunara_debrief_walk';
const LUNARA_DEBRIEF_WALK_EVENT  = 'lunara_debrief_walk_build';
const LUNARA_DEBRIEF_WALK_BLOCK  = 'lunara/debrief-walk';

/** Raise this when the list changes shape: it is then built again. */
const LUNARA_DEBRIEF_WALK_FORMAT = 2;

/** The day on which the first film of the list below opens the scene. */
const LUNARA_DEBRIEF_WALK_BEGIN = '2026-12-30';

/** How many films the row below the scene offers. */
const LUNARA_DEBRIEF_WALK_ROW = 10;

/**
 * The films that open the scene, one each day. All pictures of their Debriefs were
 * chosen by eye. Babylon, No Country for Old Men, In the Mood for Love, Nope,
 * Barton Fink, The Dark Knight, Lost in Translation, Children of Men, The
 * Fabelmans, Fargo, Once Upon a Time in Hollywood, Annihilation, The Apartment,
 * Interstellar, Unforgiven, Weapons, Million Dollar Baby, Ex Machina, Miller's
 * Crossing, Inception, Hamnet, The Big Lebowski, 28 Years Later, Marriage Story,
 * Sicario, Memento, The Good, the Bad and the Ugly, Project Hail Mary, Mystic
 * River, Spider-Man 2, Kramer vs. Kramer, Raising Arizona, True Grit, Cache, Burn
 * After Reading, A Simple Plan.
 */
const LUNARA_DEBRIEF_WALK_FIRST = array(
	'tt10640346', 'tt0477348', 'tt0118694', 'tt10954984', 'tt0101410', 'tt0468569', 'tt0335266', 'tt0206634', 'tt14208870',
	'tt0116282', 'tt7131622', 'tt2798920', 'tt0053604', 'tt0816692', 'tt0105695', 'tt26581740', 'tt0405159', 'tt0470752',
	'tt0100150', 'tt1375666', 'tt14905854', 'tt0118715', 'tt10548174', 'tt7653254', 'tt3397884', 'tt0209144', 'tt0060196',
	'tt12042730', 'tt0327056', 'tt0316654', 'tt0079417', 'tt0093822', 'tt1403865', 'tt0387898', 'tt0887883', 'tt0120324',
);

/* ------------------------------------------------------------- The films ---- */

/** @return string A picture as the list has it: a path at TMDB begins with "/". */
function lunara_debrief_walk_pack( $src ) {
	if ( preg_match( '#^https://image\.tmdb\.org/t/p/\w+(/[\w.-]+)$#', $src, $tmdb ) ) {
		return $tmdb[1];
	}
	$sized = '' === $src ? '' : html_entity_decode( lunara_image_cdn_width_url( $src, 1280 ), ENT_QUOTES, 'UTF-8' );
	return '' !== $sized ? $sized : $src;
}

/**
 * The scene and the poster of a film.
 *
 * @param string $tt        IMDb number, or ''.
 * @param int    $review_id Its review, or 0.
 * @param string $title     Film.
 * @param int    $year      Year.
 * @return array<string,mixed> `p` a frame of the film, `at` the point of it that has to stay in view, `c` the poster. Each one only when there is one.
 */
function lunara_debrief_walk_picture( $tt, $review_id, $title, $year ) {
	$still  = lunara_debrief_stage_still( $tt, $review_id )['src'] ?? '';
	$poster = lunara_debrief_walk_pack( lunara_debrief_stage_poster( array( 'tt' => $tt, 'title' => $title, 'year' => $year ), $review_id ) );
	return ( '' === $still ? array() : array( 'p' => lunara_debrief_walk_pack( $still ), 'at' => array_slice( lunara_calls_focus( $still ), 0, 2 ) ) )
		+ ( '' === $poster ? array() : array( 'c' => $poster ) );
}

/**
 * Why the third film stands there. A review that is not in the list gets only a
 * reason that is sure: a director whom both reviews name, or the director whose work
 * the note begins with.
 *
 * @param string   $key      The reviewed film.
 * @param string   $other    The film beside it.
 * @param string   $note     The note.
 * @param string[] $people   Directors of the reviewed film.
 * @param string[] $others   Directors of the other film, when it has a review.
 * @return array{0:string,1:string} The reason, and the person or ''.
 */
function lunara_debrief_walk_reason( $key, $other, $note, $people, $others ) {
	static $known = array();
	if ( ! $known ) {
		foreach ( require __DIR__ . '/debrief-reasons.php' as $reason => $names ) {
			foreach ( $names as $name => $pairs ) {
				$known += array_fill_keys( explode( ' ', $pairs ), array( $reason, (string) $name ) );
			}
		}
	}
	if ( isset( $known[ "{$key}>{$other}" ] ) ) {
		return $known[ "{$key}>{$other}" ];
	}
	$both = array_values( array_intersect( $people, $others ) );
	if ( $both ) {
		return array( isset( $both[1] ) ? __( 'Same directors', 'lunara-film' ) : __( 'Same director', 'lunara-film' ), implode( ' & ', $both ) );
	}
	$opening = preg_split( '/(?<=[.!?])\s/u', $note, 2 )[0];
	$named   = array_values(
		array_filter(
			$people,
			static function ( $name ) use ( $opening ) {
				$words = explode( ' ', $name );
				return (bool) preg_match( '/(?<!\p{L})' . preg_quote( end( $words ), '/' ) . "s?['’]/u", $opening );
			}
		)
	);
	if ( $named ) {
		return array( isset( $named[1] ) ? __( 'Same filmmakers', 'lunara-film' ) : __( 'Same filmmaker', 'lunara-film' ), implode( ' & ', $named ) );
	}
	return array( __( 'A close relative', 'lunara-film' ), '' );
}

/** @return array{0:string,1:int} Where a companion without a review leads: its page here (1), or IMDb (2). */
function lunara_debrief_walk_link( $tt, $review_id, $relation ) {
	$movie = lunara_connect_films_linked( $review_id, $relation );
	if ( $movie ) {
		return array( wp_make_link_relative( get_permalink( $movie ) ), 1 );
	}
	$way = lunara_debrief_stage_ways( $tt, 0 )[0] ?? array();
	return $way ? array( $way[2] ? $way[1] : wp_make_link_relative( $way[1] ), $way[2] ? 2 : 1 ) : array( '', 0 );
}

/**
 * Every film of every Debrief. A review that tells the ending of its film does not
 * speak here, and of two reviews of one film the newer one does.
 *
 * @return array<string,array<string,mixed>> Key => film: `t` title, `y` year, its pictures, `u` its link and `m` where
 *                                           that leads; and for a review `s` score, `h` headline, `k` its three films: key, note, reason and person.
 */
function lunara_debrief_walk_films() {
	$reviews = array();
	$titles  = array();
	foreach ( lunara_review_wall_rows() as $row ) {
		$open = ! lunara_connect_films_spoils( $row, lunara_connect_films_paragraphs( get_post( $row['id'] ) ) );
		if ( ! isset( $reviews[ $row['key'] ] ) || ( $open && ! $reviews[ $row['key'] ]['open'] ) ) {
			$reviews[ $row['key'] ] = array( 'open' => $open ) + $row;
			$titles[ lunara_debrief_method_title_key( $row['film'], $row['year'] ? (string) $row['year'] : '' ) ] = $row['key'];
		}
	}

	$films = array();
	foreach ( $reviews as $key => $row ) {
		$films[ $key ] = array( 't' => lunara_connect_films_words( $row['film'] ), 'y' => $row['year'], 'u' => $row['url'] )
			+ lunara_debrief_walk_picture( 0 === strpos( $key, 'tt' ) ? $key : '', $row['id'], $row['film'], $row['year'] );
	}
	foreach ( $reviews as $key => $row ) {
		$three = array();
		foreach ( $row['open'] ? lunara_connect_films_pairings( $row['id'] ) : array() as $move => $pairing ) {
			$tt    = lunara_connect_films_number( $pairing );
			$name  = lunara_debrief_method_title_key( $pairing['title'], $pairing['year'] ? (string) $pairing['year'] : '' );
			$other = '' !== $tt ? $tt : ( $titles[ $name ] ?? 'film-' . substr( md5( $name ), 0, 10 ) );
			if ( '' === $pairing['title'] || '' === $pairing['note'] || $other === $key ) {
				continue;
			}
			$films[ $other ] = $films[ $other ] ?? array( 't' => lunara_connect_films_words( $pairing['title'] ), 'y' => $pairing['year'] )
				+ lunara_debrief_walk_picture( $tt, 0, $pairing['title'], $pairing['year'] );
			if ( ! isset( $reviews[ $other ] ) && 1 !== ( $films[ $other ]['m'] ?? 0 ) ) {
				list( $films[ $other ]['u'], $films[ $other ]['m'] ) = lunara_debrief_walk_link( $tt, $row['id'], array( 'theme_echo', 'counter_program', 'career_context' )[ $move ] );
			}
			$note            = lunara_connect_films_words( $pairing['note'] );
			$three[ $other ] = array_merge(
				array( (string) $other, $note ),
				2 === $move ? lunara_debrief_walk_reason( $key, (string) $other, $note, lunara_connect_films_directors( $row['director'] ), lunara_connect_films_directors( $reviews[ $other ]['director'] ?? '' ) ) : array( array( __( 'Same idea', 'lunara-film' ), __( 'The opposite', 'lunara-film' ) )[ $move ], '' )
			);
		}
		// The scene stands on three companions, each in its own part.
		if ( 3 === count( $three ) ) {
			$films[ $key ] += array( 's' => $row['score'], 'h' => lunara_connect_films_words( $row['take'] ), 'k' => array_values( $three ) );
		}
	}
	return $films;
}

/* ------------------------------------------------------------- The build ---- */

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_debrief_walk_folder() {
	return str_replace( '/lunara-wall', '/lunara-walk', lunara_review_wall_folder() );
}

/** @return array<string,mixed> The build visitors get; empty before the first one. */
function lunara_debrief_walk_state() {
	$state = get_option( LUNARA_DEBRIEF_WALK_OPTION );
	return is_array( $state ) && ! empty( $state['list'] ) && LUNARA_DEBRIEF_WALK_FORMAT === $state['format'] ? $state : array();
}

/** @return string What the pictures come from: a release of the Theme or of the Oscars Ledger can bring better ones. */
function lunara_debrief_walk_source() {
	return wp_get_theme()->get( 'Version' ) . '/' . ( defined( 'AAT_VERSION' ) ? AAT_VERSION : '' );
}

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_debrief_walk_schedule( $delay = MINUTE_IN_SECONDS ) {
	if ( ! wp_next_scheduled( LUNARA_DEBRIEF_WALK_EVENT ) ) {
		wp_schedule_single_event( time() + $delay, LUNARA_DEBRIEF_WALK_EVENT );
	}
}

/** The film map is built after a review or a note changes. That event plans this one too. */
function lunara_debrief_walk_after_map() {
	lunara_debrief_walk_schedule();
}
add_action( LUNARA_CONNECT_FILMS_EVENT, 'lunara_debrief_walk_after_map', 20 );

/** A tool changes the picture at the top of a review without a save of the review. */
function lunara_debrief_walk_on_meta( $meta_id, $post_id, $key ) {
	if ( '_lunara_review_hero_banner' === $key && 'review' === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id ) ) {
		lunara_debrief_walk_schedule();
	}
}
add_action( 'added_post_meta', 'lunara_debrief_walk_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'lunara_debrief_walk_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'lunara_debrief_walk_on_meta', 10, 3 );

/** The first build, and a new one after a release. One that could not be written waits a day. */
function lunara_debrief_walk_ensure() {
	$state = get_option( LUNARA_DEBRIEF_WALK_OPTION );
	if ( is_array( $state ) && LUNARA_DEBRIEF_WALK_FORMAT === $state['format'] && lunara_debrief_walk_source() === $state['source'] && ( $state['list'] || $state['failed'] > time() - DAY_IN_SECONDS ) ) {
		return;
	}
	lunara_debrief_walk_schedule( 0 );
}
add_action( 'init', 'lunara_debrief_walk_ensure', 114 );

/** Write the list. The scheduled event runs this. */
function lunara_debrief_walk_build() {
	list( $folder ) = lunara_debrief_walk_folder();
	$films          = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_debrief_walk_films() : array();
	$file           = '';
	if ( array_filter( array_column( $films, 'k' ) ) ) {
		$sized = html_entity_decode( lunara_image_cdn_width_url( 'https://image.tmdb.org/t/p/original/x.jpg', 1280 ), ENT_QUOTES, 'UTF-8' );
		$list  = array(
			'picture' => '' !== $sized ? str_replace( '/x.jpg', '%s', $sized ) : 'https://image.tmdb.org/t/p/w1280%s',
			'roles'   => array_column( lunara_debrief_method_roles(), 'label' ),
			'first'   => lunara_debrief_walk_first( $films ),
			'films'   => $films,
		);
		$file = lunara_review_wall_write( $folder, 'debriefs', 'json', (string) wp_json_encode( $list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	}
	$before = get_option( LUNARA_DEBRIEF_WALK_OPTION );
	if ( '' === $file && lunara_debrief_walk_state() ) {
		lunara_debrief_walk_schedule( DAY_IN_SECONDS ); // The last build stays until a new one works.
		return;
	}
	$after = array(
		'format' => LUNARA_DEBRIEF_WALK_FORMAT,
		'source' => lunara_debrief_walk_source(),
		'list'   => $file,
		'failed' => '' === $file ? time() : 0,
	);
	if ( '' !== $file ) {
		lunara_review_wall_retire( $folder, $before, $after );
	}
	if ( $after !== $before ) {
		update_option( LUNARA_DEBRIEF_WALK_OPTION, $after, true );
	}
}
add_action( LUNARA_DEBRIEF_WALK_EVENT, 'lunara_debrief_walk_build' );

/* ----------------------------------------------------------- The section ---- */

/** @return array<string,mixed> The list of the current build; empty without one. */
function lunara_debrief_walk_data() {
	static $read = array();
	$state          = lunara_debrief_walk_state();
	list( $folder ) = lunara_debrief_walk_folder();
	if ( ! $state || '' === $folder ) {
		return array();
	}
	if ( ! isset( $read[ $state['list'] ] ) ) {
		$file                   = $folder . '/' . $state['list'];
		$data                   = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme's own build.
		$read[ $state['list'] ] = is_array( $data ) && ! empty( $data['films'] ) ? $data : array();
	}
	return $read[ $state['list'] ];
}

/**
 * The films that open the scene, in their order. Each one has a scene and its Debrief.
 *
 * @param array<string,array<string,mixed>> $films Films of the list.
 * @return string[] Keys.
 */
function lunara_debrief_walk_first( $films ) {
	$speaks = static function ( $key ) use ( $films ) {
		return isset( $films[ $key ]['k'], $films[ $key ]['p'] );
	};
	$first = array_values( array_filter( LUNARA_DEBRIEF_WALK_FIRST, $speaks ) );
	return $first ? $first : array_values( array_filter( array_map( 'strval', array_keys( $films ) ), $speaks ) );
}

/**
 * The film that opens the scene on a day, and the films that follow it.
 *
 * @param string[] $first Films in their order.
 * @param string   $date  Date.
 * @return string[] Keys.
 */
function lunara_debrief_walk_today( $first, $date ) {
	$days = intdiv( strtotime( $date . ' UTC' ) - strtotime( LUNARA_DEBRIEF_WALK_BEGIN . ' UTC' ), DAY_IN_SECONDS );
	$at   = $first ? ( $days % count( $first ) + count( $first ) ) % count( $first ) : 0;
	return array_slice( array_merge( array_slice( $first, $at ), array_slice( $first, 0, $at ) ), 0, LUNARA_DEBRIEF_WALK_ROW );
}

/** @return string The address of a picture in one width. */
function lunara_debrief_walk_address( $data, $picture, $width ) {
	$src = '/' === $picture[0] ? str_replace( '%s', $picture, $data['picture'] ) : $picture;
	return (string) preg_replace( '/([?&]w=)\d+/', '${1}' . (int) $width, $src );
}

/** @return string "Seen Babylon?" A title that is a question keeps its own mark. */
function lunara_debrief_walk_asks( $title ) {
	/* translators: %s: film. */
	return sprintf( __( 'Seen %s?', 'lunara-film' ), rtrim( $title, '?' ) );
}

/**
 * Print the section.
 *
 * @param array<string,mixed> $args {
 *     @type string $title Name of the section, before its introduction.
 *     @type string $copy  Introduction.
 *     @type int[]  $order Its place among the sections of Home, on a computer and on a phone.
 * }
 * @return string '' before the first build.
 */
function lunara_render_debrief_walk( $args = array() ) {
	$args = wp_parse_args( $args, array( 'title' => '', 'copy' => '', 'order' => array() ) );
	$data = lunara_debrief_walk_data();
	$row  = $data ? lunara_debrief_walk_today( $data['first'], wp_date( 'Y-m-d' ) ) : array();
	if ( ! $row ) {
		return '';
	}
	$film              = $data['films'][ $row[0] ];
	list( , $address ) = lunara_debrief_walk_folder();
	$heading           = wp_unique_id( 'lunara-debrief-walk-' );
	$how               = lunara_debrief_method_page_url();

	ob_start();
	?>
	<section class="lunara-home-section lunara-debrief-walk" id="debrief"<?php echo $args['order'] ? vsprintf( ' style="--walk-order:%d;--walk-order-phone:%d"', $args['order'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two numbers. ?> data-lunara-debrief-walk="<?php echo esc_url( $address . '/' . lunara_debrief_walk_state()['list'] ); ?>" data-start="<?php echo esc_attr( $row[0] ); ?>" aria-labelledby="<?php echo esc_attr( $heading ); ?>">
		<div class="lunara-debrief-walk-head">
			<h2 id="<?php echo esc_attr( $heading ); ?>" tabindex="-1"><span><?php echo esc_html( lunara_debrief_walk_asks( $film['t'] ) ); ?></span> <span><?php esc_html_e( 'Watch these 3 next.', 'lunara-film' ); ?></span></h2>
			<p><b><?php echo esc_html( '' !== $args['title'] ? $args['title'] : __( 'The Debrief', 'lunara-film' ) ); ?></b> <?php echo esc_html( '' !== $args['copy'] ? $args['copy'] : __( 'Follow the gold line to see why.', 'lunara-film' ) ); ?></p>
		</div>
		<div class="lunara-debrief-walk-stage">
			<div class="lunara-debrief-walk-film is-start is-lit">
				<img class="lunara-debrief-walk-scene" src="<?php echo esc_url( lunara_debrief_walk_address( $data, $film['p'], 1280 ) ); ?>" alt="" width="1280" height="720" loading="lazy" decoding="async" style="object-position:<?php echo 100 * (float) $film['at'][0]; ?>% <?php echo 100 * (float) $film['at'][1]; ?>%">
				<?php if ( ! empty( $film['c'] ) ) : ?>
					<img class="lunara-debrief-walk-poster" src="<?php echo esc_url( lunara_debrief_walk_address( $data, $film['c'], 480 ) ); ?>" alt="" width="480" height="720" loading="lazy" decoding="async">
				<?php endif; ?>
				<div class="lunara-debrief-walk-say">
					<p class="lunara-debrief-walk-why"><?php esc_html_e( 'You saw', 'lunara-film' ); ?></p>
					<h3 class="lunara-debrief-walk-title"><?php echo esc_html( $film['t'] ); ?><?php echo $film['y'] ? ' <span class="lunara-debrief-walk-year">' . (int) $film['y'] . '</span>' : ''; ?></h3>
					<?php if ( $film['s'] ) : ?>
						<?php /* translators: %s: score from 0.5 to 5. */ ?>
						<p class="lunara-debrief-walk-score"><span class="lunara-debrief-walk-stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%s out of 5 stars', 'lunara-film' ), $film['s'] ) ); ?>" style="--score:<?php echo (float) $film['s']; ?>"></span> <?php esc_html_e( 'from Lunara Film', 'lunara-film' ); ?></p>
					<?php endif; ?>
					<p class="lunara-debrief-walk-take"><?php echo esc_html( $film['h'] ); ?></p>
					<a class="lunara-debrief-walk-read" href="<?php echo esc_url( $film['u'] ); ?>"><?php esc_html_e( 'Read the review', 'lunara-film' ); ?></a>
				</div>
			</div>
		</div>
		<noscript>
			<ul class="lunara-debrief-walk-list">
				<?php foreach ( $film['k'] as $part => $pair ) : ?>
					<?php $other = $data['films'][ $pair[0] ]; ?>
					<li>
						<p class="lunara-debrief-walk-why"><?php echo esc_html( $pair[2] ); ?></p>
						<h3 class="lunara-debrief-walk-title"><?php echo empty( $other['u'] ) ? esc_html( $other['t'] ) : '<a href="' . esc_url( $other['u'] ) . '">' . esc_html( $other['t'] ) . '</a>'; ?></h3>
						<p class="lunara-debrief-walk-role"><?php echo esc_html( ( $other['y'] ? $other['y'] . ' · ' : '' ) . $data['roles'][ $part ] ); ?></p>
						<p class="lunara-debrief-walk-note"><?php echo esc_html( $pair[1] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ul>
		</noscript>
		<div class="lunara-debrief-walk-tools">
			<button type="button" class="lunara-debrief-walk-play"><?php esc_html_e( 'Pause', 'lunara-film' ); ?></button>
			<?php if ( '' !== $how && ! lunara_is_debrief_method_page() ) : ?>
				<a href="<?php echo esc_url( $how ); ?>"><?php esc_html_e( 'How the Debrief works', 'lunara-film' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="lunara-debrief-walk-pick">
			<h3><?php esc_html_e( 'Pick another film that you have seen', 'lunara-film' ); ?></h3>
			<input class="lunara-debrief-walk-find" type="search" placeholder="<?php esc_attr_e( 'Type a title', 'lunara-film' ); ?>" aria-label="<?php esc_attr_e( 'Find a film that you have seen', 'lunara-film' ); ?>" autocomplete="off" enterkeyhint="search">
			<ul class="lunara-debrief-walk-row" aria-live="polite">
				<?php foreach ( $row as $key ) : ?>
					<li><a href="<?php echo esc_url( $data['films'][ $key ]['u'] ); ?>" data-film="<?php echo esc_attr( $key ); ?>"><span><?php if ( ! empty( $data['films'][ $key ]['c'] ) ) : ?><img src="<?php echo esc_url( lunara_debrief_walk_address( $data, $data['films'][ $key ]['c'], 320 ) ); ?>" alt="" width="320" height="480" loading="lazy" decoding="async"><?php endif; ?></span><b><?php echo esc_html( $data['films'][ $key ]['t'] ); ?></b></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php
	lunara_debrief_walk_assets();
	return (string) ob_get_clean();
}

/* ------------------------------------------------------- Where it stands ---- */

/** The section as a block, on any page. */
function lunara_section_debrief_walk( $attrs = array() ) {
	return lunara_render_debrief_walk(
		array(
			'title' => lunara_section_text( $attrs, 'title' ),
			'copy'  => lunara_section_text( $attrs, 'copy' ),
		)
	);
}

/** @return bool Whether Home shows the section by itself: until its layout is in blocks, or it holds the block. */
function lunara_debrief_walk_is_on_home() {
	return is_front_page() && ! lunara_home_canvas_is_active() && ! has_block( LUNARA_DEBRIEF_WALK_BLOCK, lunara_home_front_page_id() );
}

/** @return string The section on Home, directly after the reviews. */
function lunara_render_home_debrief_walk() {
	$orders = array( lunara_get_home_section_order_map(), lunara_get_home_section_mobile_order_map() );
	return lunara_debrief_walk_is_on_home() ? lunara_render_debrief_walk( array( 'order' => array_column( $orders, 'featured' ) ) ) : '';
}

/** @return bool Whether the page that starts now shows the section. */
function lunara_debrief_walk_is_on_page() {
	if ( ! lunara_debrief_walk_state() ) {
		return false;
	}
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	return ( $post instanceof WP_Post && has_block( LUNARA_DEBRIEF_WALK_BLOCK, $post ) ) || lunara_debrief_walk_is_on_home();
}

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_debrief_walk_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-debrief-walk.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-debrief-walk', 'done' ) ) {
		wp_enqueue_style( 'lunara-debrief-walk', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-debrief-walk.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-debrief-walk', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-debrief-walk', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_debrief_walk_head() {
	if ( lunara_debrief_walk_is_on_page() ) {
		lunara_print_cacheable_stylesheet( 'lunara-debrief-walk', 'assets/css/lunara-debrief-walk.css' );
	}
}
add_action( 'wp_head', 'lunara_debrief_walk_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the section yet. */
function lunara_debrief_walk_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-debrief-walk.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-debrief-walk', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_debrief_walk_editor_style', 41 );
