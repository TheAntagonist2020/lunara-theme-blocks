<?php
/**
 * The pages of the Oscar predictions (5.13.0): one wall of pictures with every call,
 * and a page for each call with its picture over the whole screen.
 *
 * The calls are the Oscar Picks (inc/oscar-picks.php) of every year. Nothing here
 * is typed twice: the order of the races, the numbers of the films and the
 * pictures that TMDB gave come from the ballot (inc/ballot.php), and an older film
 * has its own page on this site.
 *
 * A picture fills the screen only when it is large and wide enough. A small or a
 * tall one stands in its own size on the wide picture of its film, so nothing is
 * ever blown up. The point that must stay in view (a face, mostly) comes from
 * Lunara Core, or from inc/oscar-calls-focus.php for the pictures that were
 * looked at by eye.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_CALLS_TYPE = 'lunara_oscar_pick';
const LUNARA_CALLS_RACE = 'oscar_pick_category';

/** From this size, in pixels, the picture of a call fills a screen. */
const LUNARA_CALLS_WIDE = 1200;
const LUNARA_CALLS_HIGH = 640;

/** Below this width the page of a call has its picture above the words. */
const LUNARA_CALLS_PHONE = '(max-width: 899px)';

/* ------------------------------------------------------------ The calls ---- */

/**
 * Every published call, in the order of the wall: the newest ceremony first, then
 * the races in the order of the ballot, and in a race the order of the Oscar Desk. Without
 * one, and after the show, the strongest call stands first. Equal calls stand newest first,
 * and calls of one moment as they were written.
 *
 * @return array<int,array<string,mixed>> Post ID => call.
 */
function lunara_calls() {
	static $calls = null;
	if ( null !== $calls ) {
		return $calls;
	}
	$calls = array();
	$posts = get_posts(
		array(
			'post_type'    => LUNARA_CALLS_TYPE,
			'post_status'  => 'publish',
			'has_password' => false,
			'numberposts'  => 500,
		)
	);
	_prime_post_caches( array_filter( array_map( 'get_post_thumbnail_id', $posts ) ), false ); // All pictures with one question.
	foreach ( $posts as $post ) {
		$calls[ $post->ID ] = lunara_call_of_post( $post );
	}
	uasort( $calls, static function ( $a, $b ) { return array( $b['year'], $a['place'], $b['date'], $a['id'] ) <=> array( $a['year'], $b['place'], $a['date'], $b['id'] ); } );
	return $calls;
}

/**
 * What a post says about a race.
 *
 * @param WP_Post $post An Oscar Pick.
 * @return array<string,mixed>
 */
function lunara_call_of_post( $post ) {
	$races = get_the_terms( $post->ID, LUNARA_CALLS_RACE );
	$race  = $races && ! is_wp_error( $races ) ? $races[0] : null;
	$slug  = $race ? $race->slug : '';
	$meta  = static function ( $key ) use ( $post ) { return trim( (string) get_post_meta( $post->ID, '_lunara_pick_' . $key, true ) ); };

	$status  = array_key_exists( $meta( 'status' ), lunara_oscar_pick_status_labels() ) ? $meta( 'status' ) : 'predicted';
	$decided = in_array( $status, array( 'won', 'lost' ), true );
	$year    = absint( $meta( 'ceremony_year' ) );
	$film    = $meta( 'film' );
	$person  = $meta( 'person' );
	// Best Picture and the feature races go to a film. Its people stand under it.
	$of_film  = '' === $person || ( '' !== $film && preg_match( '/-(?:picture|feature|short)$/', $slug ) );
	$order    = array_flip( array_keys( lunara_ballot_file()['races'] ) );
	$strength = array_flip( array( 'won', 'front_runner', 'predicted', 'contender', 'watchlist', 'lost' ) );

	return array(
		'id'      => $post->ID,
		'url'     => (string) get_permalink( $post ),
		'race'    => $race ? $race->name : '',
		'slug'    => $slug,
		'film'    => $film,
		'person'  => $person,
		'name'    => $of_film ? ( '' !== $film ? $film : get_the_title( $post ) ) : $person,
		'with'    => $of_film ? $person : $film,
		'tt'      => lunara_oscar_pick_sanitize_imdb_id( $meta( 'imdb_id' ), 'tt' ),
		'record'  => $meta( 'oscar_entity_url' ),
		'status'  => $status,
		'decided' => $decided,
		'year'    => $year ? $year : lunara_oscar_pick_year( $post, $status ),
		'text'    => $post->post_content,
		'date'    => $post->post_date,
		'place'   => array( $order[ $slug ] ?? 99, isset( $order[ $slug ] ) ? '' : $slug, $decided ? 0 : lunara_oscar_pick_turn( $post ), $strength[ $status ] ),
	);
}

/** @return array<string,mixed> One call. An editor also sees one that is not published yet. */
function lunara_call( $id ) {
	$post = get_post( $id );
	return lunara_calls()[ (int) $id ] ?? ( $post instanceof WP_Post && LUNARA_CALLS_TYPE === $post->post_type ? lunara_call_of_post( $post ) : array() );
}

/** @return string What a call says about a race: "Best Actor: Matt Damon, The Odyssey". */
function lunara_call_title( $call ) {
	$name = '' !== $call['person'] && '' !== $call['film'] && $call['name'] === $call['person'] ? $call['person'] . ', ' . $call['film'] : $call['name'];
	return ( '' !== $call['race'] ? $call['race'] . ': ' : '' ) . $name;
}

/* ------------------------------------------------------------- The films ---- */

/**
 * The film of a call: its IMDb number and its page here.
 *
 * @param array<string,mixed> $call A call.
 * @return array{tt:string,movie:int}
 */
function lunara_calls_film( $call ) {
	static $kept = array();
	$plain = lunara_ballot_plain( $call['film'] );
	$key   = $plain . ' ' . $call['tt']; // Only one of 2 calls can have the number, and a title in other letters is empty here.
	if ( ! isset( $kept[ $key ] ) ) {
		$tt = $call['tt'];
		if ( '' === $tt ) {
			foreach ( lunara_ballot_file()['films'] as $film ) {
				$tt = '' !== $plain && lunara_ballot_plain( $film[0] ) === $plain ? $film[1] : $tt;
			}
		}
		if ( '' === $tt && '' !== $plain ) {
			$tt = (string) lunara_oscars_find_post_for_film( $call['film'] )['tt'];
		}
		$movies = '' !== $tt && post_type_exists( 'movie' )
			? get_posts( array( 'post_type' => 'movie', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'imdb_title_id', 'meta_value' => $tt ) ) // phpcs:ignore WordPress.DB.SlowDBQuery -- once for each film.
			: array();
		$kept[ $key ] = array( 'tt' => $tt, 'movie' => (int) ( $movies[0] ?? 0 ) );
	}
	return $kept[ $key ];
}

/** @return int The newest review of a film, 0 without one. */
function lunara_calls_review( $tt ) {
	static $kept = array();
	if ( '' !== $tt && ! isset( $kept[ $tt ] ) ) {
		$reviews     = get_posts( array( 'post_type' => 'review', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_lunara_imdb_title_id', 'meta_value' => $tt ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- once for each film.
		$kept[ $tt ] = (int) ( $reviews[0] ?? 0 );
	}
	return $kept[ $tt ] ?? 0;
}

/**
 * A picture that a page can show.
 *
 * @param string $src    Address. A picture at TMDB can be only its path, and comes in its full size.
 * @param int    $width  Width of the original, 0 when nobody knows it.
 * @param int    $height Its height.
 * @param float  $ratio  Width through height when the size is not known.
 * @param int    $id     Attachment, 0 for a picture at TMDB.
 * @return array{src:string,width:int,height:int,ratio:float,x:float,y:float,near:bool}|array{}
 */
function lunara_calls_art( $src, $width = 0, $height = 0, $ratio = 1.778, $id = 0 ) {
	$src = (string) $src;
	if ( '' === $src ) {
		return array();
	}
	$path = lunara_ballot_path( '/' === $src[0] ? '/t/p/w1' . $src : $src );
	$src  = '' !== $path ? 'https://image.tmdb.org/t/p/original' . $path : $src;
	$point = lunara_calls_focus( $src, $id );
	return array(
		'src'    => $src,
		'width'  => (int) $width,
		'height' => (int) $height,
		'ratio'  => $width && $height ? round( $width / $height, 3 ) : $ratio,
		'x'      => $point[0],
		'y'      => $point[1],
		'near'   => ! empty( $point[2] ),
	);
}

/** @return array<string,mixed> A picture from the media library, empty when it is gone. */
function lunara_calls_upload( $id ) {
	$id   = absint( $id );
	$size = $id ? lunara_oscars_attachment_size( $id ) : array();
	return $size ? lunara_calls_art( (string) wp_get_attachment_url( $id ), $size['width'], $size['height'], 1.778, $id ) : array();
}

/**
 * The point of a picture that has to stay in view, from 0 to 1.
 *
 * @param string $src Address.
 * @param int    $id  Attachment.
 * @return array{0:float,1:float,2?:bool} From the left, and from the top. The last one is
 *                                        true for a face that is too near to fill a page.
 */
function lunara_calls_focus( $src, $id = 0 ) {
	static $known = null;
	$known  = $known ?? require __DIR__ . '/oscar-calls-focus.php';
	// WordPress adds "-scaled", and a number to a second copy.
	$file   = preg_replace( '/(?:-scaled|-\d+x\d+|-e\d{9,})*$/', '', pathinfo( (string) wp_parse_url( $src, PHP_URL_PATH ), PATHINFO_FILENAME ) );
	$point  = $known[ $file ] ?? array( .5, .3 );
	$chosen = $id ? lunara_get_post_image_framing( 0, '', $id ) : array();
	$chosen = ! empty( $chosen['has_custom'] ) ? array( $chosen['focal_x'] / 100, $chosen['focal_y'] / 100 ) : array();
	return $chosen && array( .5, .3 ) !== $chosen ? $chosen + $point : $point; // Each save of a picture in the library stores these 2 as well. They are nobody's choice.
}

/**
 * The wide picture of a film and its English poster.
 *
 * @param array{tt:string,movie:int} $film lunara_calls_film().
 * @return array{still:array,poster:array}
 */
function lunara_calls_film_art( $film ) {
	static $kept = array();
	$tt = $film['tt'];
	if ( isset( $kept[ $tt ] ) ) {
		return $kept[ $tt ];
	}
	$seen  = get_option( LUNARA_BALLOT_STILLS );
	$seen  = is_array( $seen ) ? $seen : array();
	$still = $film['movie'] ? lunara_calls_upload( get_post_meta( $film['movie'], 'backdrop_image', true ) ) : array();
	if ( ! $still ) {
		$oscars = '' !== $tt ? lunara_get_oscars_plugin() : null;
		$paths  = array_filter(
			array(
				$film['movie'] ? trim( (string) get_post_meta( $film['movie'], 'tmdb_backdrop_url', true ) ) : '',
				(string) ( $seen['stills'][ $tt ] ?? '' ),
				$oscars ? (string) ( $oscars->get_title_visual_package( $tt )['backdrop_url'] ?? '' ) : '', // What the plugin holds. It asks nobody here.
			)
		);
		$still  = lunara_calls_art( (string) reset( $paths ) );
	}
	$poster = '' !== $tt ? lunara_ballot_own_poster( $tt ) : '';
	$size   = array();
	if ( is_array( $poster ) ) { // An upload. The ballot has a small copy of it, and a page has room for more.
		$poster = lunara_get_title_poster_url_from_site( $tt );
		$size   = lunara_image_upload_size( $poster );
	}
	$poster = $poster ? $poster : ( $seen['posters'][ $tt ] ?? array_column( lunara_ballot_file()['films'], 2, 1 )[ $tt ] ?? '' );
	$poster = lunara_calls_art( (string) ( ( (array) $poster )[0] ?? '' ), $size['width'] ?? 0, $size['height'] ?? 0, .667 );

	$kept[ $tt ] = array( 'still' => $still, 'poster' => $poster );
	return $kept[ $tt ];
}

/**
 * The pictures of a call.
 *
 * `tile` stands on the wall. `screen` fills the page of the call. `photo` is the
 * picture of the call where it is too small or too tall for that: a computer shows it
 * in its own size beside the words, and a phone shows it above them. `soft` is true
 * when nothing is large enough, so that only the colors of the picture fill the page.
 *
 * @param array<string,mixed> $call A call.
 * @return array{tile:array,screen:array,photo:array,poster:array,soft:bool}
 */
function lunara_call_pictures( $call ) {
	static $kept = array();
	if ( isset( $kept[ $call['id'] ] ) ) {
		return $kept[ $call['id'] ];
	}
	$own    = lunara_calls_upload( get_post_thumbnail_id( $call['id'] ) );
	$film   = lunara_calls_film_art( lunara_calls_film( $call ) );
	$own    = $own && $own['ratio'] >= 2.4 && $own['height'] < LUNARA_CALLS_HIGH && $film['still'] ? array() : $own; // A narrow strip says less than the wide picture of the film.
	$is_big = $own && ! $own['near'] && $own['ratio'] >= 1.2 && $own['width'] >= LUNARA_CALLS_WIDE && $own['height'] >= LUNARA_CALLS_HIGH;
	$poster = $own && abs( $own['ratio'] - .667 ) < .035 && $call['name'] === $call['film']; // The call for a film has its poster.

	$screen = $is_big ? $own : ( $film['still'] ? $film['still'] : ( $own ? $own : $film['poster'] ) );
	$photo  = $own && ! $poster && ! $is_big;
	$kept[ $call['id'] ] = array(
		'tile'   => $own && ! $poster ? $own : $screen,
		'screen' => $screen,
		'photo'  => $photo ? $own : array(),
		'poster' => $poster ? $own : $film['poster'],
		'soft'   => ! $is_big && ! $film['still'],
	);
	return $kept[ $call['id'] ];
}

/**
 * The attributes of an image that covers its place around the point that must stay
 * in view. The style has the numbers that assets/css/lunara-calls.css needs for it.
 *
 * @param array<string,mixed> $art   A picture.
 * @param string              $sizes How wide the picture is on the page.
 * @param int[]               $widths The widths to offer.
 * @return string
 */
function lunara_calls_image( $art, $sizes, $widths ) {
	$set = lunara_image_cdn_width_srcset( $art['src'], $widths, 960, array_filter( array( 'width' => $art['width'], 'height' => $art['height'] ) ) );
	return ' src="' . esc_url( '' !== $set['src'] ? $set['src'] : $art['src'] ) . '"'
		. ( '' !== $set['srcset'] ? ' srcset="' . esc_attr( $set['srcset'] ) . '" sizes="' . esc_attr( $sizes ) . '"' : '' )
		. sprintf( ' width="%d" height="%d" style="--w:%d;--r:%s;--x:%s;--y:%s%s" decoding="async"', $art['width'] ? $art['width'] : round( 960 * min( 1, $art['ratio'] ) ), $art['height'] ? $art['height'] : round( 960 * min( 1, $art['ratio'] ) / $art['ratio'] ), $art['width'], $art['ratio'], $art['x'], $art['y'], ( $art['zoom'] ?? 1 ) > 1 ? sprintf( ';--zoom:%s;transform-origin:%s%% %s%%', $art['zoom'], 100 * $art['x'], 100 * $art['y'] ) : '' );
}

/* -------------------------------------------------------------- The wall ---- */

/**
 * How many tiles stand in each row, so that no row has a gap.
 *
 * @param int $count How many tiles.
 * @param int $most  The most in one row: 3 on a computer, 4 on a large screen.
 * @return int[] Tiles in each row. Rows of $most and of one fewer take turns.
 */
function lunara_calls_rows( $count, $most ) {
	$best = array();
	for ( $many = 0; $many * $most <= $count; $many++ ) {
		$few = ( $count - $many * $most ) / ( $most - 1 );
		if ( is_int( $few ) && ( ! $best || abs( $many - $few ) < abs( $best[0] - $best[1] ) ) ) {
			$best = array( $many, $few );
		}
	}
	if ( ! $best ) {
		return array( $count );
	}
	list( $many, $few ) = $best;
	$rows               = array();
	while ( $many || $few ) {
		$is_many = $many >= $few;
		$rows[]  = $is_many ? $most : $most - 1;
		$many   -= (int) $is_many;
		$few    -= (int) ! $is_many;
	}
	return $rows;
}

/**
 * The size of each tile, as classes. The first call of a year is large, with 2 calls
 * beside it on a computer, and 4 on a large screen.
 *
 * @param int $count How many tiles.
 * @return string[] Classes for each tile.
 */
function lunara_calls_sizes( $count ) {
	$sizes = array_fill( 0, $count, '' );
	foreach ( array( 'mid' => 3, 'big' => 4 ) as $screen => $most ) {
		$beside = array( 'mid' => 2, 'big' => 4 )[ $screen ];
		// The rows under the large one have to be full. With too few calls it has 2 beside it, or none.
		while ( $beside && ( $count <= $beside || in_array( $count - 1 - $beside, 3 === $most ? array( 1 ) : array( 1, 2, 5 ), true ) ) ) {
			$beside -= 2;
		}
		$n = $beside ? 1 + $beside : 0;
		for ( $i = 0; $i < $n; $i++ ) {
			$sizes[ $i ] .= $i ? " $screen-by-$beside" : " $screen-lead-$beside";
		}
		foreach ( lunara_calls_rows( $count - $n, $most ) as $row ) {
			for ( $i = 0; $i < $row; $i++ ) {
				$sizes[ $n++ ] .= " $screen-$row";
			}
		}
	}
	for ( $i = 0; $i < $count; $i++ ) {
		// A tablet: the first one is wide, then 2 in a row. A phone: one, then 2, and so on.
		$sizes[ $i ] .= ! $i || ( $i === $count - 1 && 0 === $count % 2 ) ? ' two-wide' : '';
		$sizes[ $i ] .= 0 === $i % 3 && ! ( 2 === $count % 3 && $i === $count - 2 && $count > 2 ) ? ' one-wide' : '';
		$sizes[ $i ] .= 2 === $count ? ' one-wide' : '';
	}
	return array_map( 'trim', $sizes );
}

/** @return string How wide the picture of a tile is on each screen, for the browser. */
function lunara_calls_tile_sizes( $classes, $ratio ) {
	$of   = static function ( $share, $frame ) use ( $ratio ) { return (int) ceil( $share * max( 1, $ratio / $frame ) ); };
	$has  = static function ( $name ) use ( $classes ) { return (bool) preg_match( '/(?:^| )' . $name . '(?: |$)/', $classes ); };
	$big  = $has( 'big-lead-4' ) ? $of( 50, 1.5 ) : ( $has( 'big-lead-2' ) ? $of( 67, 1.5 ) : ( $has( 'big-1' ) ? $of( 100, 2.35 ) : ( $has( 'big-2' ) ? $of( 50, 1.778 ) : ( $has( 'big-3|big-by-2' ) ? $of( 34, 1.5 ) : $of( 25, 1.5 ) ) ) ) );
	$mid  = $has( 'mid-lead-2' ) ? $of( 67, 1.5 ) : ( $has( 'mid-1' ) ? $of( 100, 2.35 ) : ( $has( 'mid-2' ) ? $of( 50, 1.778 ) : $of( 34, 1.5 ) ) );
	$two  = $has( 'two-wide' ) ? $of( 100, 1.778 ) : $of( 50, 1.5 );
	$one  = $has( 'one-wide' ) ? $of( 100, 1.5 ) : $of( 50, .8 );
	return "(min-width: 1800px) {$big}vw, (min-width: 900px) {$mid}vw, (min-width: 600px) {$two}vw, {$one}vw";
}

/**
 * The picture of a tile. A tile over the whole width, or the large one of a year, takes
 * the picture of the page of its call when the call's own one is too small for it.
 *
 * @param array<string,mixed> $pictures lunara_call_pictures().
 * @param string              $classes  The size of the tile.
 * @return array<string,mixed>
 */
function lunara_calls_tile_art( $pictures, $classes ) {
	$needs = preg_match( '/(?:^| )(?:mid|big)-1(?: |$)/', $classes ) ? LUNARA_CALLS_WIDE : ( preg_match( '/(?:^| )(?:mid|big)-lead-/', $classes ) ? 900 : 0 );
	$own   = $pictures['tile'];
	return $own && $own['width'] && $own['width'] < $needs ? $pictures['screen'] : $own;
}

/**
 * The first sentence of a call for its tile, without the headings between its paragraphs.
 *
 * @param string $text The text as the editor saved it.
 * @return string
 */
function lunara_calls_sentence( $text ) {
	$plain = (string) preg_replace( '#<h([1-6])\b[^>]*>(?:(?!</h\1>).){0,200}</h\1>#is', ' ', $text );
	return lunara_ballot_note( '' !== trim( wp_strip_all_tags( $plain ) ) ? $plain : $text );
}

/**
 * A wall of pictures: each one leads to the page of its call.
 *
 * @param array<int,array<string,mixed>> $calls The calls.
 * @param bool                           $first Whether the wall is at the top of the page.
 * @return string
 */
function lunara_render_calls_wall( $calls, $first = false ) {
	$calls = array_values( $calls );
	$sizes = lunara_calls_sizes( count( $calls ) );
	ob_start();
	?>
	<ul class="lunara-calls-wall" role="list"<?php echo $first ? ' id="lunara-calls-first"' : ''; ?>>
		<?php foreach ( $calls as $n => $call ) : ?>
			<?php
			$art   = lunara_calls_tile_art( lunara_call_pictures( $call ), $sizes[ $n ] );
			$load  = ! $first || $n > 2 ? ' loading="lazy"' : ( $n ? '' : ' fetchpriority="high"' );
			$image = $art ? '<img' . lunara_calls_image( $art, lunara_calls_tile_sizes( $sizes[ $n ], $art['ratio'] ), array( 420, 640, 960, 1280, 1800, 2400 ) ) . $load . ' alt="">' : '';
			?>
			<li class="<?php echo esc_attr( $sizes[ $n ] ); ?>">
				<a class="lunara-calls-tile<?php echo $call['decided'] ? ' is-' . esc_attr( $call['status'] ) : ''; ?>" href="<?php echo esc_url( $call['url'] ); ?>" data-call="<?php echo (int) $call['id']; ?>">
					<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in lunara_calls_image(). ?>
					<span class="lunara-calls-words">
						<span class="lunara-calls-race"><?php echo esc_html( $call['race'] ); ?></span>
						<b class="lunara-calls-name"><?php echo esc_html( $call['name'] ); ?></b>
						<span class="lunara-calls-under">
							<?php if ( '' !== $call['with'] && $call['name'] !== $call['film'] ) : ?>
								<span class="lunara-calls-film"><?php echo esc_html( $call['with'] ); ?></span>
							<?php endif; ?>
							<span class="lunara-calls-status"><?php echo esc_html( lunara_oscar_pick_status_label( $call['status'] ) ); ?></span>
						</span>
						<span class="lunara-calls-note" aria-hidden="true"><span><?php echo esc_html( lunara_calls_sentence( $call['text'] ) ); ?></span></span>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
	return (string) ob_get_clean();
}

/** @return array<int,array<int,array<string,mixed>>> Year of the show => its calls. */
function lunara_calls_by_year( $calls ) {
	$years = array();
	foreach ( $calls as $id => $call ) {
		$years[ $call['year'] ][ $id ] = $call;
	}
	return $years;
}

/**
 * What stands beside the name of a ceremony: its day, or how the calls did.
 *
 * @param int                            $year  Year of the show.
 * @param array<int,array<string,mixed>> $calls All calls of that year.
 * @return string
 */
function lunara_calls_line( $year, $calls ) {
	// A race with 3 calls has only one winner, so the races count and not the calls.
	$races   = static function ( $calls ) { return count( array_unique( array_column( $calls, 'slug' ) ) ); };
	$decided = array_filter( $calls, static function ( $call ) { return $call['decided']; } );
	$won     = array_filter( $calls, static function ( $call ) { return 'won' === $call['status']; } );
	if ( $decided && count( $won ) === count( $calls ) ) {
		return __( 'The winners', 'lunara-film' );
	}
	if ( $decided ) {
		return sprintf( /* translators: 1: number of races that were called right, 2: number of races that are decided */ __( '%1$d of %2$d races called right', 'lunara-film' ), $races( $won ), $races( $decided ) );
	}
	return LUNARA_BALLOT_YEAR === $year ? wp_date( 'F j, Y', lunara_ballot_opens(), new DateTimeZone( 'America/Los_Angeles' ) ) : '';
}

/** @return string The link to the ballot of a reader, '' when it is closed or not on the page of the Oscars. */
function lunara_calls_ballot_link( $class ) {
	return lunara_ballot_is_open() && lunara_oscars_portal_live_ready() && lunara_oscars_portal_live_shows( 'board' )
		? '<a class="' . esc_attr( $class ) . '" href="' . esc_url( home_url( '/oscars/#ballot' ) ) . '">' . esc_html__( 'Mark your ballot', 'lunara-film' ) . '</a>'
		: '';
}

/**
 * The page of all calls, or of one race.
 *
 * @param string $slug The race, '' for all.
 * @return string
 */
function lunara_render_calls_archive( $slug = '' ) {
	$all   = lunara_calls();
	$calls = '' === $slug ? $all : array_filter( $all, static function ( $call ) use ( $slug ) { return $slug === $call['slug']; } );
	$years = lunara_calls_by_year( $calls );
	$race  = '' !== $slug ? get_term_by( 'slug', $slug, LUNARA_CALLS_RACE ) : false;
	ob_start();
	?>
	<div id="primary" class="site-main lunara-calls" data-lunara-calls>
		<header class="lunara-calls-head">
			<h1 class="lunara-calls-title"><?php echo esc_html( $race ? $race->name : __( 'Oscar predictions', 'lunara-film' ) ); ?></h1>
			<p class="lunara-calls-ways">
				<?php if ( '' !== $slug ) : ?>
					<a href="<?php echo esc_url( (string) get_post_type_archive_link( LUNARA_CALLS_TYPE ) ); ?>"><?php esc_html_e( 'All predictions', 'lunara-film' ); ?></a>
				<?php elseif ( count( $years ) > 1 ) : ?>
					<?php foreach ( array_keys( $years ) as $year ) : ?>
						<a href="#oscars-<?php echo (int) $year; ?>"><?php echo esc_html( lunara_oscar_ceremony_ordinal_from_year( $year ) ); ?></a>
					<?php endforeach; ?>
				<?php endif; ?>
				<?php echo lunara_calls_ballot_link( 'lunara-calls-button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
			</p>
		</header>
		<?php if ( ! $calls ) : ?>
			<p class="lunara-calls-none" id="lunara-calls-first"><?php esc_html_e( 'The first predictions come soon.', 'lunara-film' ); ?></p>
		<?php endif; ?>
		<?php foreach ( $years as $year => $of_year ) : ?>
			<section class="lunara-calls-year" id="oscars-<?php echo (int) $year; ?>" aria-labelledby="oscars-<?php echo (int) $year; ?>-name">
				<header class="lunara-calls-year-head">
					<h2 id="oscars-<?php echo (int) $year; ?>-name"><?php echo esc_html( sprintf( /* translators: %s: "99th" */ __( '%s Academy Awards', 'lunara-film' ), lunara_oscar_ceremony_ordinal_from_year( $year ) ) ); ?></h2>
					<p><?php echo esc_html( lunara_calls_line( $year, $of_year ) ); ?></p>
				</header>
				<?php echo lunara_render_calls_wall( $of_year, array_key_first( $years ) === $year ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* -------------------------------------------------- The page of one call ---- */

/**
 * The text of a call as plain paragraphs. Some were pasted with the type of another
 * page: a whole text in a bold heading, or with colors of its own.
 *
 * @param string $html The content as WordPress prints it.
 * @return string
 */
function lunara_call_text( $html ) {
	$html = (string) preg_replace( '#(<(?:p|h[1-6]|span|b|strong|em|i|u|font)\b)[^>]*>#i', '$1>', $html );
	$html = (string) preg_replace_callback(
		'#<h([1-6])>(.*?)</h\1>#s',
		static function ( $heading ) {
			return mb_strlen( wp_strip_all_tags( $heading[2] ) ) > 120
				? '<p>' . preg_replace( '#</?(?:b|strong)>#', '', $heading[2] ) . '</p>'
				: '<h2>' . $heading[2] . '</h2>';
		},
		$html
	);
	return trim( (string) preg_replace( '#<p>(?:\s|&nbsp;|<br\s*/?>)*</p>#', '', $html ) );
}

/**
 * The pictures that fill the page of a call, as a browser needs them: one for a phone,
 * and one for each wider screen.
 *
 * @param array<string,mixed> $call A call.
 * @return array<int,array{media:string,srcset:string,sizes:string}>
 */
function lunara_call_screens( $call ) {
	$pictures = lunara_call_pictures( $call );
	$screens  = array();
	foreach ( array( LUNARA_CALLS_PHONE => $pictures['photo'] ? $pictures['photo'] : $pictures['screen'], '' => $pictures['screen'] ) as $media => $art ) {
		if ( $art ) {
			$set       = lunara_image_cdn_width_srcset( $art['src'], $media ? array( 640, 960, 1280, 1800, 2400 ) : array( 640, 960, 1280, 1800, 2400, 3200 ), 960, array_filter( array( 'width' => $art['width'], 'height' => $art['height'] ) ) );
			$screens[] = array(
				'media'  => $media,
				'srcset' => '' !== $set['srcset'] ? $set['srcset'] : $art['src'],
				'sizes'  => sprintf( 'max(100vw, %dvh)', ceil( ( $media ? 62 : 93 ) * $art['ratio'] ) ), // A phone gives it the upper two thirds.
			);
		}
	}
	return $screens;
}

/**
 * How many letters of a name stand on one line, so that a phone can make them as
 * large as the line allows. A long name gets 2 lines, or more.
 */
function lunara_call_letters( $name ) {
	$letters = mb_strlen( $name );
	$lines   = (int) ceil( $letters / 21 );
	$words   = array_map( 'mb_strlen', preg_split( '/\s+/u', $name ) );
	return max( $lines > 1 ? (int) ceil( 1.15 * $letters / $lines ) : $letters, max( $words ), 1 );
}

/**
 * The calls beside a call, in the order of the wall and in the same year. After the last
 * one comes the first.
 *
 * @param array<string,mixed> $call A call.
 * @return array{prev?:array<string,mixed>,next?:array<string,mixed>} Empty when it is alone.
 */
function lunara_call_turns( $call ) {
	$calls = array_values( array_filter( lunara_calls(), static function ( $other ) use ( $call ) { return $other['year'] === $call['year']; } ) );
	$at    = array_search( $call['id'], array_column( $calls, 'id' ), true );
	$count = count( $calls );
	if ( false === $at ) { // Only an editor sees it. After it comes the first one.
		return $calls ? array( 'prev' => $calls[ $count - 1 ], 'next' => $calls[0] ) : array();
	}
	return $count > 1 ? array( 'prev' => $calls[ ( $at + $count - 1 ) % $count ], 'next' => $calls[ ( $at + 1 ) % $count ] ) : array();
}

/**
 * The page of a call.
 *
 * @param array<string,mixed> $call A call.
 * @param string              $html Its text, as WordPress prints it.
 * @return string
 */
function lunara_render_call( $call, $html = '' ) {
	$others   = array_filter( lunara_calls(), static function ( $other ) use ( $call ) { return $other['year'] === $call['year'] && $other['id'] !== $call['id']; } );
	$turns    = lunara_call_turns( $call );
	$pictures = lunara_call_pictures( $call );
	$film     = lunara_calls_film( $call );
	$review   = lunara_calls_review( $film['tt'] );
	$record   = '' !== $call['record'] ? $call['record'] : ( $film['movie'] ? lunara_entity_ledger_url( $film['movie'] ) : '' );
	$record   = $call['decided'] ? $record : ''; // A film of the next show has no record yet.
	$ordinal  = lunara_oscar_ceremony_ordinal_from_year( $call['year'] );
	$plain    = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
	$is_long  = mb_strlen( html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) > 260 || preg_match( '/<(?:iframe|video|audio|img|table)\b/i', $html ); // A film has no room beside the poster.
	$screens  = lunara_call_screens( $call );
	$photo    = $pictures['photo'];
	ob_start();
	?>
	<div id="primary" class="site-main lunara-calls lunara-call<?php echo $is_long ? ' is-long' : ''; ?><?php echo $pictures['photo'] ? ' has-photo' : ''; ?>" data-lunara-calls="<?php echo (int) $call['id']; ?>">
		<article class="lunara-call-stage">
			<div class="lunara-call-screen<?php echo $pictures['soft'] ? ' is-soft' : ''; ?>"<?php if ( $photo ) : ?> style="<?php echo esc_attr( sprintf( '--tall:%d;--photo-r:%s;--photo-x:%s;--photo-y:%s', $photo['height'], $photo['ratio'], $photo['x'], $photo['y'] ) ); ?>"<?php endif; ?>>
				<?php if ( $screens ) : ?>
					<picture>
						<source media="<?php echo esc_attr( $screens[0]['media'] ); ?>" srcset="<?php echo esc_attr( $screens[0]['srcset'] ); ?>" sizes="<?php echo esc_attr( $screens[0]['sizes'] ); ?>">
						<img class="lunara-call-picture"<?php echo lunara_calls_image( $pictures['screen'], $screens[1]['sizes'], array( 640, 960, 1280, 1800, 2400, 3200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> fetchpriority="high" alt="">
					</picture>
				<?php endif; ?>
				<i class="lunara-call-shade" aria-hidden="true"></i>
			</div>
			<div class="lunara-call-front" id="lunara-call-front">
				<a class="lunara-call-all" href="<?php echo esc_url( get_post_type_archive_link( LUNARA_CALLS_TYPE ) . '#oscars-' . $call['year'] ); ?>"><?php echo esc_html( sprintf( /* translators: %s: "99th" */ __( '%s Academy Awards', 'lunara-film' ), $ordinal ) ); ?></a>
				<?php if ( $pictures['poster'] ) : ?>
					<img class="lunara-call-poster"<?php echo lunara_calls_image( $pictures['poster'], '(min-width: 900px) 20vw, 34vw', array( 185, 342, 500, 780 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> alt="<?php echo esc_attr( sprintf( /* translators: %s: title of a film */ __( 'Poster of %s', 'lunara-film' ), $call['film'] ) ); ?>">
				<?php endif; ?>
				<div class="lunara-call-words">
					<h1>
						<span class="lunara-call-race"><?php echo esc_html( $call['race'] ); ?></span>
						<span class="lunara-call-name<?php echo mb_strlen( $call['name'] ) > 18 ? ' is-long' : ''; ?>" style="--letters:<?php echo (int) lunara_call_letters( $call['name'] ); ?>"><?php echo esc_html( $call['name'] ); ?></span>
					</h1>
					<p class="lunara-call-under">
						<?php if ( '' !== $call['with'] ) : ?>
							<span class="lunara-call-film"><?php echo esc_html( $call['with'] ); ?></span>
						<?php endif; ?>
						<span class="lunara-call-status is-<?php echo esc_attr( $call['status'] ); ?>"><?php echo esc_html( lunara_oscar_pick_status_label( $call['status'] ) ); ?></span>
					</p>
					<?php if ( ! $is_long && '' !== $plain ) : ?>
						<div class="lunara-call-note"><?php echo lunara_call_text( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the content of the post, as the_content() prints it. ?></div>
					<?php endif; ?>
					<p class="lunara-call-links">
						<?php if ( $review ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( $review ) ); ?>"><?php esc_html_e( 'Read the review', 'lunara-film' ); ?> <?php echo lunara_render_stars( get_post_meta( $review, '_lunara_score', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></a>
						<?php endif; ?>
						<?php if ( '' !== $record ) : ?>
							<a href="<?php echo esc_url( $record ); ?>"><?php esc_html_e( 'Oscar record', 'lunara-film' ); ?></a>
						<?php endif; ?>
						<?php echo $call['decided'] ? '' : lunara_calls_ballot_link( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
					</p>
				</div>
				<?php if ( $photo ) : ?>
					<img class="lunara-call-photo<?php echo $photo['ratio'] < 1.1 ? ' is-tall' : ''; ?>"<?php echo lunara_calls_image( $photo, '34vw', array( 420, 640, 960, 1280 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> loading="lazy" alt="<?php echo esc_attr( '' !== $call['person'] ? $call['person'] : $call['film'] ); ?>">
				<?php endif; ?>
				<?php if ( $turns ) : ?>
					<nav class="lunara-call-turns" aria-label="<?php esc_attr_e( 'More predictions', 'lunara-film' ); ?>">
						<?php foreach ( $turns as $way => $turn ) : ?>
							<a class="is-<?php echo esc_attr( $way ); ?>" rel="<?php echo esc_attr( $way ); ?>" href="<?php echo esc_url( $turn['url'] ); ?>" data-screens="<?php echo esc_attr( (string) wp_json_encode( lunara_call_screens( $turn ) ) ); ?>">
								<span><?php echo esc_html( $turn['race'] ); ?></span>
								<b><?php echo esc_html( $turn['name'] ); ?></b>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</div>
			<?php if ( $is_long ) : ?>
				<div class="lunara-call-text"><?php echo lunara_call_text( $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the content of the post, as the_content() prints it. ?></div>
			<?php endif; ?>
		</article>
		<?php if ( $others ) : ?>
			<section class="lunara-calls-year" aria-labelledby="lunara-calls-more">
				<header class="lunara-calls-year-head">
					<h2 id="lunara-calls-more"><?php echo esc_html( sprintf( /* translators: %s: "99th" */ __( 'More of the %s', 'lunara-film' ), $ordinal ) ); ?></h2>
					<?php echo $call['decided'] ? '' : '<p>' . lunara_calls_ballot_link( 'lunara-calls-button' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
				</header>
				<?php echo lunara_render_calls_wall( $others ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
			</section>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ------------------------------------------------------ In WordPress ---- */

/** @return string The page of the call in the loop. With a password, it is only the form for it. */
function lunara_render_call_in_loop() {
	return post_password_required()
		? '<div id="primary" class="site-main lunara-calls"><div class="lunara-calls-head" id="lunara-call-front">' . get_the_password_form() . '</div></div>'
		: lunara_render_call( lunara_call( get_the_ID() ), (string) apply_filters( 'the_content', get_the_content() ) );
}

/** @return array<string,mixed> The call whose page this is, empty on another page and before its password is there. */
function lunara_calls_shown() {
	return is_singular( LUNARA_CALLS_TYPE ) && ! post_password_required( get_queried_object_id() ) ? lunara_call( get_queried_object_id() ) : array();
}

/** @return bool Whether this is the page of all calls, of one race, or of one call. */
function lunara_calls_is_page() {
	return is_post_type_archive( LUNARA_CALLS_TYPE ) || is_tax( LUNARA_CALLS_RACE ) || is_singular( LUNARA_CALLS_TYPE );
}

/** All calls stand on one page. */
function lunara_calls_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ! $query->is_feed() && ( $query->is_post_type_archive( LUNARA_CALLS_TYPE ) || $query->is_tax( LUNARA_CALLS_RACE ) ) ) {
		$query->set( 'nopaging', true );
	}
}
add_action( 'pre_get_posts', 'lunara_calls_query' );

/** The second page of the old list leads to the wall. */
function lunara_calls_one_page() {
	if ( get_query_var( 'paged' ) > 1 && ! is_feed() && ( is_post_type_archive( LUNARA_CALLS_TYPE ) || is_tax( LUNARA_CALLS_RACE ) ) ) {
		$to = is_tax() ? get_term_link( get_queried_object() ) : get_post_type_archive_link( LUNARA_CALLS_TYPE );
		if ( is_string( $to ) && wp_safe_redirect( $to, 301 ) ) {
			exit;
		}
	}
}
add_action( 'template_redirect', 'lunara_calls_one_page', 9 );

/**
 * Print the stylesheet after the theme's own rules for headings, links and pictures.
 * With it come the calls beside this one, and the script that has to be there before the
 * page shows.
 */
function lunara_calls_head() {
	if ( ! lunara_calls_is_page() ) {
		return;
	}
	lunara_print_cacheable_stylesheet( 'lunara-calls', 'assets/css/lunara-calls.css' );
	$shown = lunara_calls_shown();
	foreach ( $shown ? lunara_call_turns( $shown ) : array() as $way => $call ) {
		printf( '<link rel="%s" href="%s">' . "\n", esc_attr( $way ), esc_url( $call['url'] ) );
	}
	// The page shows when its words are there. Without them a change has nothing to bring.
	$first = is_singular( LUNARA_CALLS_TYPE ) ? 'lunara-call-front' : 'lunara-calls-first';
	echo '<link rel="expect" href="#' . esc_attr( $first ) . '" blocking="render">' . "\n";
	$change = lunara_resolve_theme_asset( 'assets/js/lunara-calls-change.js' );
	if ( ! empty( $change['path'] ) ) {
		wp_print_inline_script_tag( (string) file_get_contents( $change['path'] ), array( 'data-jetpack-boost' => 'ignore' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme.
	}
}
add_action( 'wp_head', 'lunara_calls_head', 1011 );

/** The script: the arrow keys and a finger. */
function lunara_calls_assets() {
	$script = is_singular( LUNARA_CALLS_TYPE ) ? lunara_resolve_theme_asset( 'assets/js/lunara-calls.js' ) : array();
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-calls', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-calls', 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_calls_assets', 116 );

/**
 * The name of the page in the tab and in a search: the race with the name, where some
 * calls have only the name of a person as their title.
 *
 * @param array<string,string> $parts Parts of the title.
 * @return array<string,string>
 */
function lunara_calls_document_title( $parts ) {
	if ( is_post_type_archive( LUNARA_CALLS_TYPE ) ) {
		$parts['title'] = __( 'Oscar predictions', 'lunara-film' );
	} elseif ( lunara_calls_shown() ) {
		$parts['title'] = lunara_call_title( lunara_calls_shown() );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'lunara_calls_document_title', 20 );

/**
 * The wide picture of a page that somebody shares: of its call, or of the first call on a wall.
 *
 * @return array{src?:string,alt?:string} Empty without one, and on another page.
 */
function lunara_calls_share_picture() {
	$calls = array_filter( array( lunara_calls_shown() ) );
	if ( ! $calls && lunara_calls_is_page() && ! is_singular( LUNARA_CALLS_TYPE ) ) {
		$race  = is_tax( LUNARA_CALLS_RACE ) ? get_queried_object()->slug : '';
		$calls = '' === $race ? lunara_calls() : array_filter( lunara_calls(), static function ( $call ) use ( $race ) { return $race === $call['slug']; } );
	}
	foreach ( $calls as $call ) {
		$art     = lunara_call_pictures( $call )['screen'];
		$picture = $art && $art['ratio'] >= 1.2 ? lunara_image_cdn_crop_url( $art['src'], 1200, 630 ) : '';
		if ( '' !== $picture ) {
			return array( 'src' => $picture, 'alt' => lunara_call_title( $call ) );
		}
	}
	return array();
}

/**
 * A call that somebody shares has the same name, and the wide picture of its page.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_calls_share_tags( $tags ) {
	$call    = is_array( $tags ) ? lunara_calls_shown() : array();
	$picture = is_array( $tags ) ? lunara_calls_share_picture() : array();
	if ( $call ) {
		$tags['og:title']           = lunara_call_title( $call );
		$tags['twitter:text:title'] = $tags['og:title'];
	}
	if ( $picture ) {
		$tags['og:image']          = $picture['src'];
		$tags['og:image:width']    = 1200;
		$tags['og:image:height']   = 630;
		$tags['og:image:alt']      = $picture['alt'];
		$tags['twitter:card']      = 'summary_large_image';
		$tags['twitter:image']     = $picture['src']; // Jetpack has the picture of the call here, which can be a tall poster.
		$tags['twitter:image:alt'] = $picture['alt'];
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_calls_share_tags', 20 );
