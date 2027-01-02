<?php
/**
 * The stills of the reviews, of the Oscar facts and of the Oscar films, ready for the pages that show them:
 * the byline, the years, the archives, the facts, and a search that finds nothing.
 *
 * A scheduled event reads the colors of each still one time (inc/frames-colors.php) and writes these files
 * into uploads/lunara-frames/, each under a name made from its content:
 *
 * films  Every review: its words, its still and the colors. The list goes from the best score down, and by
 *        color inside one score. `o` is the place of a film when all of them go by color.
 * sheet  The stills as small windows on one picture, in the order of that list. `fine` is twice as large.
 * facts  Every Oscar fact with its scenes (inc/oscar-facts-scenes.php).
 * others The films of the Oscars ledger that have no review.
 *
 * A visitor's request never writes them. Before the first build a page shows what it showed without them.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_FRAMES_OPTION = 'lunara_frames';
const LUNARA_FRAMES_EVENT  = 'lunara_frames_build';

/** Raise this when the files, or what is in them, change shape: they are then written again. */
const LUNARA_FRAMES_FORMAT = 1;

/** One still on the small sheet: its width, its height, and how many stand in a row. The large sheet doubles both. */
const LUNARA_FRAMES_CELL = array( 64, 36, 21 );

/** The post types whose entries are in the files. */
const LUNARA_FRAMES_TYPES = array( 'review', 'oscar_fact' );

/* ------------------------------------------------------------- What a page reads ---- */

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_frames_folder() {
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
		return array( '', '' );
	}
	return array( $uploads['basedir'] . '/lunara-frames', set_url_scheme( $uploads['baseurl'] . '/lunara-frames' ) );
}

/** @return array<string,mixed> The build that visitors get; empty before the first one. */
function lunara_frames_state() {
	$state = get_option( LUNARA_FRAMES_OPTION );
	return is_array( $state ) && LUNARA_FRAMES_FORMAT === ( $state['format'] ?? 0 ) ? $state : array();
}

/**
 * The address of one of the files.
 *
 * @param string $what `films`, `sheet`, `fine`, `facts` or `others`.
 * @return string '' when it is not there yet.
 */
function lunara_frames_file( $what ) {
	$name = lunara_frames_state()[ $what ] ?? '';
	return '' !== $name ? lunara_frames_folder()[1] . '/' . $name : '';
}

/**
 * What one of the lists holds.
 *
 * @param string $what `films`, `facts` or `soft`.
 * @return array<int|string,mixed> Post ID => what the list says about it, in the order of the list. For `soft`: still => lunara_frames_soft_copy().
 */
function lunara_frames_list( $what ) {
	static $kept = array();
	$name = lunara_frames_state()[ $what ] ?? '';
	if ( '' === $name ) {
		return array();
	}
	if ( ! isset( $kept[ $name ] ) ) {
		$file          = lunara_frames_folder()[0] . '/' . $name;
		$list          = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the uploads folder.
		$kept[ $name ] = isset( $list['list'] ) ? array_column( $list['list'], null, 'id' ) : (array) $list;
	}
	return $kept[ $name ];
}

/**
 * The address of a still in one width.
 *
 * @param string $still The path of a still at TMDB, or the address of an upload with `{width}` in it.
 * @param int    $width Width in pixels, or 0 for the pattern that a script fills in.
 * @return string
 */
function lunara_frames_address( $still, $width ) {
	$address = '/' === ( $still[0] ?? '' ) ? str_replace( '{still}', $still, lunara_frames_pattern() ) : (string) $still;
	return $width ? str_replace( '{width}', (string) $width, $address ) : $address;
}

/** @return string The address of any still at TMDB on the image CDN, with `{still}` and `{width}` in it. */
function lunara_frames_pattern() {
	static $pattern = null;
	$pattern = $pattern ?? lunara_frames_open_width( 'https://image.tmdb.org/t/p/original/still.jpg', '/still.jpg' );
	return $pattern;
}

/**
 * The CDN address of a picture with an open width.
 *
 * @param string $url  Address of the picture.
 * @param string $path The part of it that stays open too.
 * @return string '' when the CDN can not resize it.
 */
function lunara_frames_open_width( $url, $path = '' ) {
	$address = html_entity_decode( lunara_image_cdn_width_url( $url, 987654 ), ENT_QUOTES, 'UTF-8' );
	return str_replace( array( '987654', '' !== $path ? $path : "\n" ), array( '{width}', '{still}' ), $address );
}

/**
 * A picture in the form that the lists hold.
 *
 * @param array<string,mixed> $art lunara_calls_art(), or empty.
 * @return array{still:string,x:float,y:float}|array{} `x` and `y` are the point that has to stay in view.
 */
function lunara_frames_still( $art ) {
	if ( empty( $art['src'] ) ) {
		return array();
	}
	$path  = lunara_ballot_path( $art['src'] );
	$still = '' !== $path ? $path : lunara_frames_open_width( $art['src'] );
	$point = lunara_frames_chosen()['points'][ pathinfo( (string) wp_parse_url( $art['src'], PHP_URL_PATH ), PATHINFO_FILENAME ) ] ?? array( $art['x'], $art['y'] );
	return '' !== $still ? array( 'still' => $still, 'x' => round( $point[0], 2 ), 'y' => round( $point[1], 2 ) ) : array();
}

/** @return array{second:array<int,string>,points:array<string,float[]>,tours:array<string,string[]>} inc/frames-chosen.php */
function lunara_frames_chosen() {
	static $chosen = null;
	$chosen = $chosen ?? require __DIR__ . '/frames-chosen.php';
	return $chosen;
}

/**
 * The still of a review: what the review shows at its top. An address that somebody typed there years ago is
 * often the art of the poster, so the scene that was chosen by eye for the film (data/film-stills.php of the
 * Oscars Ledger) goes before it.
 *
 * @param int    $post_id Review.
 * @param string $film    IMDb number.
 * @return array<string,mixed> lunara_calls_art(), or empty.
 */
function lunara_frames_scene( $post_id, $film ) {
	$second = lunara_frames_chosen()['second'][ $post_id ] ?? '';
	if ( '' !== $second ) {
		return lunara_calls_art( $second );
	}
	$own   = is_callable( array( 'Lunara_Review_Image_Studio', 'resolve_slot' ) ) ? Lunara_Review_Image_Studio::resolve_slot( $post_id, 'hero_banner' ) : array();
	$scene = empty( $own['attachment_id'] ) && is_callable( array( 'AAT_Film_Stills', 'chosen' ) ) ? AAT_Film_Stills::chosen( $film ) : array();
	return $scene ? lunara_calls_art( $scene['url'], $scene['width'], $scene['height'] ) : lunara_headline_still( $post_id );
}

/**
 * What the list of films says about a review.
 *
 * @param WP_Post $post Review.
 * @return array<string,mixed> Its row. One that was published a moment ago has no colors yet.
 */
function lunara_frames_film( $post ) {
	$row = lunara_frames_list( 'films' )[ $post->ID ] ?? array();
	return $row ? $row : lunara_frames_film_row( lunara_review_wall_row( $post ) ) + array( 'cell' => -1 ) + lunara_frames_look();
}

/* ------------------------------------------------------------- When the files are written ---- */

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_frames_schedule( $delay = MINUTE_IN_SECONDS ) {
	$next = wp_next_scheduled( LUNARA_FRAMES_EVENT );
	if ( $next && $next > time() + $delay + 15 * MINUTE_IN_SECONDS ) { // The next try of a still that did not come. A change does not wait for it.
		wp_clear_scheduled_hook( LUNARA_FRAMES_EVENT );
		$next = false;
	}
	if ( ! $next ) {
		wp_schedule_single_event( time() + $delay, LUNARA_FRAMES_EVENT );
	}
}

/** A review or a fact is published, changed or taken down. */
function lunara_frames_on_status( $new_status, $old_status, $post ) {
	if ( in_array( $post->post_type, LUNARA_FRAMES_TYPES, true ) && in_array( 'publish', array( $new_status, $old_status ), true ) ) {
		lunara_frames_schedule();
	}
}
add_action( 'transition_post_status', 'lunara_frames_on_status', 10, 3 );

/** A published one is deleted without the trash. */
function lunara_frames_on_delete( $post_id, $post ) {
	if ( in_array( $post->post_type, LUNARA_FRAMES_TYPES, true ) && 'publish' === $post->post_status ) {
		lunara_frames_schedule();
	}
}
add_action( 'deleted_post', 'lunara_frames_on_delete', 10, 2 );

/** A tool changes a score, a year, a director or a picture without a save of the review. */
function lunara_frames_on_meta( $meta_id, $post_id, $key ) {
	if ( preg_match( '/^(?:_thumbnail_id|_lunara_(?:score|year|director|imdb_id|imdb_title_id|tmdb_backdrop_url|review_hero_banner|review_image_.*|fact_.*))$/', $key ) && in_array( get_post_type( $post_id ), LUNARA_FRAMES_TYPES, true ) && 'publish' === get_post_status( $post_id ) ) {
		lunara_frames_schedule();
	}
}
add_action( 'added_post_meta', 'lunara_frames_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'lunara_frames_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'lunara_frames_on_meta', 10, 3 );

/** The first build, one after each release, and one each day, because the still of a film can also change without its review. */
function lunara_frames_ensure() {
	$state = lunara_frames_state();
	if ( (int) get_transient( 'lunara_frames_built' ) < time() - DAY_IN_SECONDS || ( $state['versions'] ?? '' ) !== lunara_frames_versions() ) {
		lunara_frames_schedule( 0 );
	}
}
add_action( 'init', 'lunara_frames_ensure', 110 );

/** @return string The versions of everything that chooses a still, a point or a color. */
function lunara_frames_versions() {
	return implode( ' ', array( wp_get_theme()->get( 'Version' ), defined( 'AAT_VERSION' ) ? AAT_VERSION : '', defined( 'LUNARA_CORE_VERSION' ) ? LUNARA_CORE_VERSION : '' ) );
}

/* ------------------------------------------------------------- What goes into the files ---- */

/** @return array<int,array<string,mixed>> Every published review with its still, by post ID. */
function lunara_frames_films() {
	return array_column( array_map( 'lunara_frames_film_row', lunara_review_wall_rows() ), null, 'id' );
}

/**
 * The words and the still of one review.
 *
 * @param array<string,mixed> $row lunara_review_wall_row().
 * @return array<string,mixed>
 */
function lunara_frames_film_row( $row ) {
	$first = lunara_connect_films_paragraphs( get_post( $row['id'] ) )[0] ?? '';
	return array(
		'id'    => $row['id'],
		'tt'    => $row['key'],
		'who'   => (int) get_post_field( 'post_author', $row['id'] ),
		'film'  => $row['film'],
		'take'  => $row['take'],
		'year'  => $row['year'],
		'by'    => str_replace( ', ', ' and ', $row['director'] ),
		'score' => $row['score'],
		'url'   => $row['url'],
		'line'  => mb_strlen( $first ) < 260 ? $first : '', // The first paragraph where it is one or two sentences.
	) + lunara_frames_still( lunara_frames_scene( $row['id'], $row['key'] ) ) + array( 'still' => '', 'x' => .5, 'y' => .3 );
}

/**
 * The scene of a film that somebody chose by eye, else its poster. What a program brought from TMDB is often a
 * photo from the studio, or the art of the poster in the shape of a scene, and nobody sees that in the film.
 *
 * @param string $film IMDb number.
 * @return array<string,mixed> lunara_frames_still(), or empty. A poster has `whole`: nothing of it is cut off.
 */
function lunara_frames_film_still( $film ) {
	$scene = is_callable( array( 'AAT_Film_Stills', 'chosen' ) ) ? AAT_Film_Stills::chosen( $film ) : array();
	return $scene ? lunara_frames_still( lunara_calls_art( $scene['url'], $scene['width'], $scene['height'] ) ) : lunara_frames_poster( $film );
}

/** @return array<string,mixed> The poster of a film, whole. */
function lunara_frames_poster( $film ) {
	$still = lunara_frames_still( lunara_search_picture( 'title:' . $film ) );
	return $still ? array( 'x' => .5, 'y' => .5, 'whole' => 1 ) + $still : array();
}

/** @return array<string,array<string,mixed>> The films of the ledger with an Oscar, or with 4 nominations or more, that have a picture and no review. */
function lunara_frames_others() {
	global $wpdb;
	if ( ! class_exists( 'AAT_Film_Stills' ) ) {
		return array();
	}
	$reviewed = array_flip( array_column( lunara_review_wall_rows(), 'key' ) );
	$rows     = array();
	foreach ( (array) $wpdb->get_results( "SELECT entity_id, label, nominations, wins, first_ceremony FROM {$wpdb->prefix}aat_entity_stats WHERE entity_type = 'title' AND ( wins > 0 OR nominations > 3 ) ORDER BY wins DESC, nominations DESC, entity_id", ARRAY_A ) as $film ) { // phpcs:ignore WordPress.DB -- a table of the ledger, one time in a build.
		$still = isset( $reviewed[ $film['entity_id'] ] ) ? array() : lunara_frames_film_still( $film['entity_id'] );
		if ( $still ) {
			$rows[ $film['entity_id'] ] = array(
				'tt'   => $film['entity_id'],
				'film' => html_entity_decode( $film['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'year' => 1927 + (int) $film['first_ceremony'],
				'noms' => (int) $film['nominations'],
				'wins' => (int) $film['wins'],
			) + $still;
		}
	}
	return $rows;
}

/**
 * What the lists say about the colors of a still.
 *
 * @param array<string,mixed> $colors lunara_still_colors(); empty for a still that could not be read.
 * @return array{c:string[],p:int[],k:string,tone:string,soft:string,bright:int} The colors from dark to light and their
 *         shares, the key color, and the ground for words beside the still (lunara_still_tone()).
 */
function lunara_frames_look( $colors = array() ) {
	$key = $colors['key'] ?? '0f1d2e';
	return array( 'c' => $colors['colors'] ?? array( '0a1520', '0f1d2e', '1c3048' ), 'p' => $colors['shares'] ?? array( 34, 33, 33 ), 'k' => $key ) + lunara_still_tone( $key );
}

/* ------------------------------------------------------------- The build ---- */

/** Write the files. The scheduled event runs this. */
function lunara_frames_build() {
	if ( get_transient( 'lunara_frames_busy' ) ) {
		lunara_frames_schedule();
		return;
	}
	set_transient( 'lunara_frames_busy', 1, 5 * MINUTE_IN_SECONDS );

	// How long one run may fetch stills. The next run goes on where it stopped.
	$until          = time() + (int) apply_filters( 'lunara_frames_seconds', 20 );
	list( $folder ) = lunara_frames_folder();
	$missing        = 0;
	$late           = false;
	$files          = array( 'versions' => lunara_frames_versions() );
	if ( '' !== $folder && wp_mkdir_p( $folder . '/thumbs' ) ) {
		$known = lunara_frames_known( $folder );
		$used  = array();
		$soft  = array();
		foreach ( array(
			'facts'  => 'lunara_oscar_facts_rows',
			'films'  => 'lunara_frames_films',
			'others' => 'lunara_frames_others',
		) as $what => $find ) {
			$rows   = $find();
			$stills = 'facts' === $what ? array_merge( array(), ...array_column( $rows, 'cuts' ) ) : $rows;
			$stills = array_values( array_unique( array_filter( array_column( $stills, 'still' ) ) ) );
			$used   = array_merge( $used, $stills );
			$lost   = lunara_frames_read( $stills, $folder, $known, $until, $what );
			if ( $lost < 0 ) {
				$late = true; // Visitors keep what they have until every still of this list is here.
				break;
			}
			$missing += $lost;
			$files    = array_merge( $files, lunara_frames_write( $what, $rows, $folder, $known ) );
			$soft    += 'others' === $what ? array() : array_filter( array_map( static function ( $still ) { return $still['soft'] ?? ''; }, array_intersect_key( $known, array_flip( $stills ) ) ) );
		}
		if ( ! $late && $soft ) {
			ksort( $soft ); // The same stills give the same file.
			$files['soft'] = lunara_review_wall_write( $folder, 'soft', 'json', (string) wp_json_encode( $soft, JSON_UNESCAPED_SLASHES ) );
		}
		lunara_frames_known( $folder, $late ? $known : array_intersect_key( $known, array_flip( $used ) ) );
	}
	lunara_frames_publish( $files, $folder );
	set_transient( 'lunara_frames_built', time() ); // Not in the option: a changed option makes every page that the Oscars Ledger keeps an old one.
	if ( $late || $missing ) {
		lunara_frames_schedule( $late ? MINUTE_IN_SECONDS : DAY_IN_SECONDS );
	}
	delete_transient( 'lunara_frames_busy' );
}
add_action( LUNARA_FRAMES_EVENT, 'lunara_frames_build' );

/**
 * The colors of every still that was read until now.
 *
 * @param string     $folder Folder of the files.
 * @param array|null $known  The new list, to keep it.
 * @return array<string,array<string,mixed>> Still => lunara_still_colors(), and `soft`, lunara_frames_soft_copy().
 */
function lunara_frames_known( $folder, $known = null ) {
	$file = $folder . '/colors.json';
	// phpcs:disable WordPress.WP.AlternativeFunctions -- a whole file, or none, under its final name.
	if ( null === $known ) {
		$known = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
		return is_array( $known ) ? $known : array();
	}
	$text = (string) wp_json_encode( $known, JSON_UNESCAPED_SLASHES );
	if ( ! is_file( $file ) || file_get_contents( $file ) !== $text ) {
		file_put_contents( $file . '.part', $text ) && rename( $file . '.part', $file );
	}
	// phpcs:enable
	return $known;
}

/**
 * Read the colors of stills. Each one is fetched one time, as a small copy.
 *
 * @param string[]                          $stills Stills of one list.
 * @param string                            $folder Folder of the files.
 * @param array<string,array<string,mixed>> $known  lunara_frames_known(). The new ones are added.
 * @param int                               $until  When this run has to end.
 * @param string                            $what   `facts`, `films` or `others`. The small copies of the films stay, for the sheets.
 * @return int How many could not be read, or -1 when the time ended before the last one.
 */
function lunara_frames_read( $stills, $folder, &$known, $until, $what ) {
	$keep    = 'films' === $what;
	$need    = 'others' === $what ? 'key' : 'soft'; // A page starts with a still of a review or of a fact.
	$missing = 0;
	$refused = 0;
	foreach ( $stills as $still ) {
		$copy = lunara_frames_copy( $still, $folder );
		if ( isset( $known[ $still ][ $need ] ) && ( ! $keep || is_file( $copy ) ) ) {
			continue;
		}
		if ( time() >= $until ) {
			return -1;
		}
		// A server that refuses five in a row will refuse the rest.
		$small = '/' === $still[0] ? 'https://image.tmdb.org/t/p/w300' . $still : lunara_frames_address( $still, 300 );
		$image = $refused < 5 && ( is_file( $copy ) || lunara_review_wall_fetch( $small, $copy ) ) ? lunara_frames_open( $copy ) : null;
		if ( ! $image ) {
			++$refused;
			++$missing;
			continue;
		}
		$refused         = 0;
		$known[ $still ] = ( $known[ $still ] ?? lunara_still_colors( $image ) ) + ( 'soft' === $need ? array( 'soft' => lunara_frames_soft_copy( $image ) ) : array() );
		if ( ! $keep ) {
			wp_delete_file( $copy );
		}
	}
	if ( $keep ) { // The copy of a still that no review shows any more leaves.
		$copies = array_map( static function ( $still ) use ( $folder ) { return lunara_frames_copy( $still, $folder ); }, $stills );
		array_map( 'wp_delete_file', array_diff( (array) glob( $folder . '/thumbs/*' ), $copies ) );
	}
	return $missing;
}

/** @return string The file with the small copy of a still. */
function lunara_frames_copy( $still, $folder ) {
	return $folder . '/thumbs/' . md5( $still );
}

/** @return GdImage|null */
function lunara_frames_open( $file ) {
	$image = function_exists( 'imagecreatefromstring' ) && is_file( $file ) ? @imagecreatefromstring( (string) file_get_contents( $file ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- a file that PHP can not read is a still without colors.
	return $image ? $image : null;
}

/**
 * A picture as the content of a file.
 *
 * @param GdImage $image   Picture.
 * @param int     $quality For WebP. A JPEG gets a little more.
 * @return array{0:string,1:string} The content, and `webp` or `jpeg`.
 */
function lunara_frames_encode( $image, $quality ) {
	$webp = function_exists( 'imagewebp' ) && ( imagetypes() & IMG_WEBP );
	ob_start();
	if ( $webp ) {
		imagewebp( $image, null, $quality );
	} else {
		imageinterlace( $image, true );
		imagejpeg( $image, null, $quality + 10 );
	}
	return array( (string) ob_get_clean(), $webp ? 'webp' : 'jpeg' );
}

/**
 * A still as a picture of 48 pixels, for the page itself. So the first scene has its colors before its own picture is here.
 *
 * @param GdImage $image Small copy of the still.
 * @return string An address that holds the picture.
 */
function lunara_frames_soft_copy( $image ) {
	$soft = imagecreatetruecolor( 48, max( 1, (int) round( 48 * imagesy( $image ) / imagesx( $image ) ) ) );
	imagecopyresampled( $soft, $image, 0, 0, 0, 0, 48, imagesy( $soft ), imagesx( $image ), imagesy( $image ) );
	if ( function_exists( 'imagefilter' ) ) { // Out of focus. Sharp, its pixels show when it is large.
		imagefilter( $soft, IMG_FILTER_GAUSSIAN_BLUR );
		imagefilter( $soft, IMG_FILTER_GAUSSIAN_BLUR );
	}
	list( $content, $kind ) = lunara_frames_encode( $soft, 50 );
	return 'data:image/' . $kind . ';base64,' . base64_encode( $content ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a picture inside the page.
}

/**
 * Write one list, and the sheets of the films.
 *
 * @param string                            $what   `facts`, `films` or `others`.
 * @param array<int|string,array>           $rows   What goes into it.
 * @param string                            $folder Folder of the files.
 * @param array<string,array<string,mixed>> $known  The colors.
 * @return array<string,mixed> What the state says about it.
 */
function lunara_frames_write( $what, $rows, $folder, $known ) {
	$files = array();
	$data  = array( 'pattern' => lunara_frames_pattern() );
	if ( 'films' === $what ) {
		$rows           = lunara_frames_in_order( $rows, $known );
		$files          = lunara_frames_sheets( $rows, $folder );
		$data['cell']   = LUNARA_FRAMES_CELL;
		$data['rows']   = $files['rows'];
		$data['years']  = lunara_frames_years( $rows );
		$files['count'] = count( $rows );
	} elseif ( 'facts' === $what ) {
		$rows           = array_map( static function ( $row ) use ( $known ) { return $row + lunara_oscar_fact_look( $row['cuts'], $known ); }, $rows );
		$files['told']  = count( $rows );
	} else {
		$rows = array_map( static function ( $row ) use ( $known ) { return $row + array_diff_key( lunara_frames_look( $known[ $row['still'] ] ?? array() ), array( 'c' => 1, 'p' => 1 ) ); }, $rows );
	}
	$data['list'] = array_values( $rows );
	if ( $rows ) {
		$files[ $what ] = lunara_review_wall_write( $folder, $what, 'json', (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
	}
	return array_filter( $files );
}

/**
 * The films from the best score down, by color inside one score.
 *
 * @param array<int,array<string,mixed>>    $rows  lunara_frames_films().
 * @param array<string,array<string,mixed>> $known The colors.
 * @return array<int,array<string,mixed>> With `o`, the place of each film when all of them go by color.
 */
function lunara_frames_in_order( $rows, $known ) {
	$none   = array( 'kind' => 'night', 'hue' => 0, 'light' => 0 );
	$scores = array();
	$colors = array();
	foreach ( $rows as $id => $row ) {
		$colors[ $id ]                             = $known[ $row['still'] ] ?? $none;
		$scores[ (string) $row['score'] ][ $id ]   = $colors[ $id ];
	}
	krsort( $scores, SORT_NUMERIC );
	$place = array_flip( lunara_stills_by_color( $colors ) );
	$list  = array();
	foreach ( $scores as $films ) {
		foreach ( lunara_stills_by_color( $films, 5 ) as $id ) {
			$list[ $id ] = $rows[ $id ] + array( 'o' => $place[ $id ] ) + lunara_frames_look( $known[ $rows[ $id ]['still'] ] ?? array() );
		}
	}
	return $list;
}

/** @return array<int,string> Each year with a reviewed film => the address of its page. */
function lunara_frames_years( $rows ) {
	$years = array();
	foreach ( array_unique( array_filter( array_column( $rows, 'year' ) ) ) as $year ) {
		$term = get_term_by( 'slug', (string) $year, 'lunara_review_year' );
		$link = $term ? get_term_link( $term ) : '';
		if ( is_string( $link ) && '' !== $link ) {
			$years[ $year ] = wp_make_link_relative( $link );
		}
	}
	ksort( $years );
	return $years;
}

/**
 * All stills as small windows, in the order of the list.
 *
 * @param array<int,array<string,mixed>> $rows   Films. `cell` is set to the place of each one, or to -1.
 * @param string                         $folder Folder of the files.
 * @return array{sheet:string,fine:string,rows:int} Empty names where PHP can not draw.
 */
function lunara_frames_sheets( &$rows, $folder ) {
	list( $width, $height, $columns ) = LUNARA_FRAMES_CELL;
	$count = count( $rows );
	$lines = (int) ceil( $count / $columns );
	$cell  = 0;
	foreach ( $rows as $id => $row ) {
		$rows[ $id ]['cell'] = $cell++;
	}
	if ( ! $count || ! function_exists( 'imagecreatetruecolor' ) ) {
		return array( 'sheet' => '', 'fine' => '', 'rows' => 0 );
	}
	$large = imagecreatetruecolor( 2 * $width * $columns, 2 * $height * $lines );
	imagefill( $large, 0, 0, imagecolorallocate( $large, 15, 29, 46 ) );
	foreach ( $rows as $id => $row ) {
		$image = '' !== $row['still'] ? lunara_frames_open( lunara_frames_copy( $row['still'], $folder ) ) : null;
		if ( ! $image ) {
			$rows[ $id ]['cell'] = -1;
			continue;
		}
		// The part around the point that has to stay in view, in the shape of a window.
		$wide  = imagesx( $image );
		$high  = imagesy( $image );
		$cut_w = (int) min( $wide, round( $high * $width / $height ) );
		$cut_h = (int) min( $high, round( $wide * $height / $width ) );
		$from  = static function ( $point, $size, $cut ) { return (int) max( 0, min( $size - $cut, round( $point * $size - $cut / 2 ) ) ); };
		imagecopyresampled( $large, $image, 2 * $width * ( $row['cell'] % $columns ), 2 * $height * intdiv( $row['cell'], $columns ), $from( $row['x'], $wide, $cut_w ), $from( $row['y'], $high, $cut_h ), 2 * $width, 2 * $height, $cut_w, $cut_h );
	}
	// Half of an even width, so no window mixes with the one beside it.
	$small = imagecreatetruecolor( $width * $columns, $height * $lines );
	imagecopyresampled( $small, $large, 0, 0, 0, 0, $width * $columns, $height * $lines, 2 * $width * $columns, 2 * $height * $lines );

	$write = static function ( $name, $sheet, $quality ) use ( $folder ) {
		list( $content, $kind ) = lunara_frames_encode( $sheet, $quality );
		return lunara_review_wall_write( $folder, $name, 'jpeg' === $kind ? 'jpg' : $kind, $content );
	};
	return array( 'sheet' => $write( 'stills', $small, 66 ), 'fine' => $write( 'stills-large', $large, 60 ), 'rows' => $lines );
}

/**
 * The note that tells the pages about the files. A list that could not be written keeps its last file.
 *
 * @param array<string,mixed> $files  New files.
 * @param string              $folder Folder of the files.
 */
function lunara_frames_publish( $files, $folder ) {
	$before = get_option( LUNARA_FRAMES_OPTION );
	$after  = array( 'format' => LUNARA_FRAMES_FORMAT ) + $files + lunara_frames_state();
	if ( $after !== $before ) {
		update_option( LUNARA_FRAMES_OPTION, $after, true );
	}
	if ( '' !== $folder ) {
		lunara_review_wall_retire( $folder, $before, $after, array( 'films', 'sheet', 'fine', 'facts', 'others', 'soft' ) );
	}
}
