<?php
/**
 * The Review Wall (5.3.0): every published review as one small poster, in
 * columns by score or by release year, or newest first.
 *
 * Three files carry it: a list of the reviews (JSON) and one sheet that holds
 * all the small posters (WebP, or JPEG where the server has no WebP), in two
 * sizes. The page prints the small sheet; the script fetches the large one for a
 * large or dense screen. A phone first gets a copy of the small sheet with half
 * the width, which the server makes from the address (?w=), and the script then
 * brings the whole one. The files live in uploads/lunara-wall/, each under a name
 * made from its content, so a browser keeps them and a changed review gets a new
 * name. A scheduled event writes them after a review changes; a visitor's
 * request never does. Before the first build the Wall is absent, and a page
 * shows what it showed without it.
 *
 * The section prints the newest review, the sheet and links, so it says
 * something without JavaScript and in the editors. The script
 * (assets/js/lunara-review-wall.js) takes the posters off the sheet and moves
 * them. What a reader marks as seen stays on the reader's device.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_REVIEW_WALL_OPTION = 'lunara_review_wall';
const LUNARA_REVIEW_WALL_EVENT  = 'lunara_review_wall_build';
const LUNARA_REVIEW_WALL_BLOCK  = 'lunara/review-wall';

/** Raise this when the files, or what is in them, change shape: the Wall is then built again. */
const LUNARA_REVIEW_WALL_FORMAT = 1;

/** One poster on the small sheet: its width, its height, and how many stand in a row. The large sheet doubles both. */
const LUNARA_REVIEW_WALL_CELL = array( 56, 84, 20 );

/* ------------------------------------------------------------- The build ---- */

/** @return array{0:string,1:string} The folder and its address; empty without an uploads folder. */
function lunara_review_wall_folder() {
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
		return array( '', '' );
	}
	return array( $uploads['basedir'] . '/lunara-wall', set_url_scheme( $uploads['baseurl'] . '/lunara-wall' ) );
}

/** @return array<string,mixed> The build visitors get; empty before the first one. */
function lunara_review_wall_state() {
	$state = get_option( LUNARA_REVIEW_WALL_OPTION );
	return is_array( $state ) && ! empty( $state['list'] ) && LUNARA_REVIEW_WALL_FORMAT === $state['format'] ? $state : array();
}

/**
 * Plan a build. Many edits in a row make one build.
 *
 * @param int $delay Seconds from now.
 */
function lunara_review_wall_schedule( $delay = MINUTE_IN_SECONDS ) {
	if ( ! wp_next_scheduled( LUNARA_REVIEW_WALL_EVENT ) ) {
		wp_schedule_single_event( time() + $delay, LUNARA_REVIEW_WALL_EVENT );
	}
}

/** A review is published, changed or taken down. */
function lunara_review_wall_on_status( $new_status, $old_status, $post ) {
	if ( 'review' === $post->post_type && in_array( 'publish', array( $new_status, $old_status ), true ) ) {
		lunara_review_wall_schedule();
	}
}
add_action( 'transition_post_status', 'lunara_review_wall_on_status', 10, 3 );

/** A published review is deleted without the trash. */
function lunara_review_wall_on_delete( $post_id, $post ) {
	if ( 'review' === $post->post_type && 'publish' === $post->post_status ) {
		lunara_review_wall_schedule();
	}
}
add_action( 'deleted_post', 'lunara_review_wall_on_delete', 10, 2 );

/** A tool changes a score, a year, a director or a poster without a save of the review. */
function lunara_review_wall_on_meta( $meta_id, $post_id, $key ) {
	$read = array( '_lunara_score', '_lunara_year', '_lunara_director', '_lunara_imdb_title_id', '_lunara_imdb_id', '_lunara_tmdb_poster_url', '_lunara_review_card_image', '_lunara_review_image_mode_card', '_lunara_review_image_card_id', '_thumbnail_id' );
	if ( in_array( $key, $read, true ) && 'review' === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id ) ) {
		lunara_review_wall_schedule();
	}
}
add_action( 'added_post_meta', 'lunara_review_wall_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'lunara_review_wall_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'lunara_review_wall_on_meta', 10, 3 );

/** The first build, and a new one after the format changed. One that could not be written waits a day. */
function lunara_review_wall_ensure() {
	if ( lunara_review_wall_state() ) {
		return;
	}
	$state = get_option( LUNARA_REVIEW_WALL_OPTION );
	if ( is_array( $state ) && LUNARA_REVIEW_WALL_FORMAT === $state['format'] && $state['failed'] > time() - DAY_IN_SECONDS ) {
		return;
	}
	lunara_review_wall_schedule( 0 );
}
add_action( 'init', 'lunara_review_wall_ensure', 110 );

/**
 * Every published review, newest first.
 *
 * @return array<int,array<string,mixed>>
 */
function lunara_review_wall_rows() {
	$query = new WP_Query(
		array(
			'post_type'           => 'review',
			'post_status'         => 'publish',
			'posts_per_page'      => -1,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'has_password'        => false,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	return array_map( 'lunara_review_wall_row', $query->posts );
}

/**
 * What the Wall says about one review.
 *
 * @param WP_Post $post Review.
 * @return array<string,mixed> `year` and `score` are 0 when the review has none.
 */
function lunara_review_wall_row( $post ) {
	$id       = (int) $post->ID;
	$headline = lunara_split_review_headline( wp_strip_all_tags( get_the_title( $post ) ) );
	$year     = (int) lunara_get_review_display_meta( $id, '_lunara_year' );
	$score    = lunara_get_review_display_meta( $id, '_lunara_score' );

	return array(
		'id'       => $id,
		'film'     => trim( $headline[0] ),
		'take'     => isset( $headline[2] ) ? $headline[2] : '',
		'year'     => $year > 1880 && $year < 2100 ? $year : 0,
		// Some reviews name the writer too: "Director | Writer: …".
		'director' => trim( explode( '|', wp_strip_all_tags( html_entity_decode( lunara_get_review_display_meta( $id, '_lunara_director' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) )[0] ),
		'score'    => is_numeric( $score ) ? round( max( 0, min( 5, (float) $score ) ) * 2 ) / 2 : 0,
		'url'      => wp_make_link_relative( get_permalink( $post ) ),
		'key'      => lunara_review_wall_key( $id ),
		'poster'   => html_entity_decode( lunara_home_running_order_poster_url( $id ), ENT_QUOTES, 'UTF-8' ),
	);
}

/** @return string The film of a review. Two reviews of one film are one film to a reader who has seen it. */
function lunara_review_wall_key( $id ) {
	foreach ( array( '_lunara_imdb_title_id', '_lunara_imdb_id' ) as $field ) {
		$imdb = trim( (string) get_post_meta( $id, $field, true ) );
		if ( '' !== $imdb ) {
			break;
		}
	}
	return preg_match( '/^tt\d+$/', $imdb ) ? $imdb : 'r' . $id;
}

/**
 * A poster near a size: TMDB has fixed widths, the image CDN crops an upload.
 *
 * @param string $url    Poster address.
 * @param int    $width  Width in pixels.
 * @param string $tmdb   TMDB's name for a width that is at least that.
 * @return string
 */
function lunara_review_wall_poster( $url, $width, $tmdb ) {
	if ( 0 === strpos( $url, 'https://image.tmdb.org/t/p/' ) ) {
		return lunara_resize_tmdb_image_url( $url, $tmdb );
	}
	$crop = html_entity_decode( lunara_image_cdn_crop_url( $url, $width, (int) round( $width * 1.5 ) ), ENT_QUOTES, 'UTF-8' );
	return '' !== $crop ? $crop : $url;
}

/**
 * The names the Wall offers beside its search: the four directors with the most
 * reviews. Two people who always work together are one name.
 *
 * @param array<int,array<string,mixed>> $rows Reviews.
 * @return array<int,array{0:string,1:string}> Label and search words.
 */
function lunara_review_wall_names( $rows ) {
	$films = array();
	foreach ( $rows as $index => $row ) {
		foreach ( preg_split( '/\s*(?:,|&|\band\b)\s*/u', $row['director'], -1, PREG_SPLIT_NO_EMPTY ) as $name ) {
			$films[ $name ][] = $index;
		}
	}
	uasort(
		$films,
		static function ( $a, $b ) {
			return count( $b ) <=> count( $a );
		}
	);

	$last  = static function ( $name ) {
		return preg_match( '/(?:\b(?:de|del|della|di|du|la|le|van|von|der|den|ter)\s+)*\S+$/u', $name, $match ) ? $match[0] : $name;
	};
	$names = array();
	$taken = array();
	foreach ( $films as $name => $list ) {
		if ( count( $names ) >= 4 || count( $list ) < 3 ) {
			break;
		}
		if ( in_array( $list, $taken, true ) ) {
			continue;
		}
		$taken[]    = $list;
		$short      = $last( $name );
		$namesakes  = array_filter(
			$films,
			static function ( $other, $other_name ) use ( $last, $short, $list ) {
				return $other !== $list && $last( (string) $other_name ) === $short;
			},
			ARRAY_FILTER_USE_BOTH
		);
		$names[]    = $namesakes ? array( (string) $name, (string) $name ) : array( $short, $short );
	}
	return $names;
}

/**
 * The small poster of each review as a file. A poster is fetched once.
 *
 * @param array<int,array<string,mixed>> $rows   Reviews.
 * @param string                         $folder Folder of the Wall.
 * @return array{0:array<int,string>,1:int,2:bool} Review ID => file, how many
 *         posters are missing, and whether the time ended before the last one.
 */
function lunara_review_wall_thumbs( $rows, $folder ) {
	// How long one run may fetch posters. The next run goes on where it stopped.
	$until   = time() + (int) apply_filters( 'lunara_review_wall_seconds', 20 );
	$files   = array();
	$missing = 0;
	$refused = 0;
	foreach ( $rows as $row ) {
		if ( '' === $row['poster'] ) {
			continue;
		}
		$url  = lunara_review_wall_poster( $row['poster'], 185, 'w185' );
		$file = $folder . '/thumbs/' . md5( $url );
		if ( ! is_file( $file ) ) {
			if ( time() >= $until ) {
				return array( $files, $missing, true );
			}
			// A server that refuses five in a row will refuse the rest.
			if ( $refused >= 5 || ! lunara_review_wall_fetch( $url, $file ) ) {
				++$refused;
				++$missing;
				continue;
			}
			$refused = 0;
		}
		$files[ $row['id'] ] = $file;
	}

	// A poster that no review uses any more leaves.
	if ( $files ) {
		array_map( 'wp_delete_file', array_diff( (array) glob( $folder . '/thumbs/*' ), $files ) );
	}
	return array( $files, $missing, false );
}

/**
 * Store one picture.
 *
 * @param string $url  Address.
 * @param string $file Where it goes.
 * @return bool Whether the answer was a picture.
 */
function lunara_review_wall_fetch( $url, $file ) {
	$answer = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 6,
			'limit_response_size' => 4 * MB_IN_BYTES,
			'headers'             => array( 'Accept' => 'image/jpeg,image/png' ),
		)
	);
	$image  = 200 === (int) wp_remote_retrieve_response_code( $answer ) ? wp_remote_retrieve_body( $answer ) : '';
	return '' !== $image && @getimagesizefromstring( $image ) && file_put_contents( $file, $image ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- a broken answer is a missing poster.
}

/**
 * All small posters on one sheet, in the order of the review IDs, so a new
 * review adds a poster at the end and moves none.
 *
 * @param array<int,string> $files Review ID => file.
 * @return array{0:string,1:string,2:string,3:array<int,int>} The small sheet, the
 *         large one, their extension, and review ID => place. Empty where PHP can
 *         not draw.
 */
function lunara_review_wall_sheets( $files ) {
	if ( ! $files || ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagecreatetruecolor' ) ) {
		return array( '', '', '', array() );
	}

	list( $small_width, $small_height, $columns ) = LUNARA_REVIEW_WALL_CELL;
	ksort( $files );
	$places = array();
	$width  = $small_width * 2;
	$height = $small_height * 2;
	$rows   = (int) ceil( count( $files ) / $columns );
	$large  = imagecreatetruecolor( $width * $columns, $height * $rows );
	imagefill( $large, 0, 0, imagecolorallocate( $large, 15, 29, 46 ) );
	foreach ( $files as $id => $file ) {
		$poster = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions -- a file PHP can not read has no place on the sheet.
		if ( ! $poster ) {
			continue;
		}
		$place         = count( $places );
		$places[ $id ] = $place;
		// The middle of the picture, in the shape of a poster.
		$from_width  = imagesx( $poster );
		$from_height = imagesy( $poster );
		$cut_width   = (int) min( $from_width, round( $from_height * $width / $height ) );
		$cut_height  = (int) min( $from_height, round( $from_width * $height / $width ) );
		imagecopyresampled( $large, $poster, $width * ( $place % $columns ), $height * intdiv( $place, $columns ), (int) ( ( $from_width - $cut_width ) / 2 ), (int) ( ( $from_height - $cut_height ) / 2 ), $width, $height, $cut_width, $cut_height );
	}
	// Half of an even width, so no poster mixes with the one beside it.
	$small = imagecreatetruecolor( $small_width * $columns, $small_height * $rows );
	imagecopyresampled( $small, $large, 0, 0, 0, 0, $small_width * $columns, $small_height * $rows, $width * $columns, $height * $rows );

	$webp  = function_exists( 'imagewebp' ) && ( imagetypes() & IMG_WEBP );
	$write = static function ( $sheet, $quality ) use ( $webp ) {
		ob_start();
		if ( $webp ) {
			imagewebp( $sheet, null, $quality );
		} else {
			imageinterlace( $sheet, true );
			imagejpeg( $sheet, null, $quality + 10 );
		}
		return (string) ob_get_clean();
	};
	return array( $write( $small, 55 ), $write( $large, 50 ), $webp ? 'webp' : 'jpg', $places );
}

/**
 * Write one file under a name made from its content.
 *
 * @param string $folder    Folder of the Wall.
 * @param string $name      What the file holds.
 * @param string $extension File extension.
 * @param string $content   Content.
 * @return string The file name, or '' when it could not be written.
 */
function lunara_review_wall_write( $folder, $name, $extension, $content ) {
	if ( '' === $content ) {
		return '';
	}
	$file = $name . '-' . substr( md5( $content ), 0, 12 ) . '.' . $extension;
	if ( is_file( $folder . '/' . $file ) ) {
		return $file;
	}
	$part = $folder . '/' . $file . '.part';
	// phpcs:disable WordPress.WP.AlternativeFunctions -- a whole file, or none, under its final name.
	return strlen( $content ) === file_put_contents( $part, $content ) && rename( $part, $folder . '/' . $file ) ? $file : '';
	// phpcs:enable
}

/** Write the files of the Wall. The scheduled event runs this. */
function lunara_review_wall_build() {
	if ( get_transient( 'lunara_review_wall_busy' ) ) {
		lunara_review_wall_schedule();
		return;
	}
	set_transient( 'lunara_review_wall_busy', 1, 5 * MINUTE_IN_SECONDS );

	list( $folder ) = lunara_review_wall_folder();
	$rows           = '' !== $folder && wp_mkdir_p( $folder . '/thumbs' ) ? lunara_review_wall_rows() : array();

	list( $thumbs, $missing, $late ) = lunara_review_wall_thumbs( $rows, $folder );
	if ( $late ) {
		// Visitors keep what they have until every poster is here.
		lunara_review_wall_schedule();
	} else {
		lunara_review_wall_publish( $rows, $thumbs, $folder );
		if ( $missing ) {
			lunara_review_wall_schedule( DAY_IN_SECONDS );
		}
	}
	delete_transient( 'lunara_review_wall_busy' );
}
add_action( LUNARA_REVIEW_WALL_EVENT, 'lunara_review_wall_build' );

/**
 * The sheets and the list, and then the note that tells the pages about them.
 *
 * @param array<int,array<string,mixed>> $rows   Reviews, newest first.
 * @param array<int,string>              $thumbs Review ID => small poster.
 * @param string                         $folder Folder of the Wall.
 */
function lunara_review_wall_publish( $rows, $thumbs, $folder ) {
	list( $small, $large, $extension, $places ) = lunara_review_wall_sheets( $thumbs );

	$sheet   = lunara_review_wall_write( $folder, 'posters', $extension, $small );
	$fine    = lunara_review_wall_write( $folder, 'posters-large', $extension, $large );
	$tmdb    = 'https://image.tmdb.org/t/p/';
	$reviews = array();
	foreach ( $rows as $row ) {
		$poster    = '' === $row['poster'] ? '' : lunara_review_wall_poster( $row['poster'], 342, 'w342' );
		$reviews[] = array(
			$row['film'],
			$row['take'],
			$row['year'],
			$row['director'],
			$row['score'],
			$row['url'],
			$row['key'],
			0 === strpos( $poster, $tmdb . 'w342/' ) ? substr( $poster, strlen( $tmdb . 'w342' ) ) : $poster,
			'' !== $sheet && isset( $places[ $row['id'] ] ) ? $places[ $row['id'] ] : -1,
		);
	}
	$list = $reviews ? lunara_review_wall_write(
		$folder,
		'reviews',
		'json',
		(string) wp_json_encode(
			array(
				'cell'    => LUNARA_REVIEW_WALL_CELL,
				'fine'    => $fine,
				'tmdb'    => $tmdb,
				'reviews' => $reviews,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		)
	) : '';

	if ( '' === $list && lunara_review_wall_state() ) {
		lunara_review_wall_schedule( DAY_IN_SECONDS ); // The last build stays until a new one works.
		return;
	}
	$before = get_option( LUNARA_REVIEW_WALL_OPTION );
	$after  = array(
		'format'  => LUNARA_REVIEW_WALL_FORMAT,
		'list'    => $list,
		'sheet'   => $sheet,
		'fine'    => $fine,
		'rows'    => $sheet ? (int) ceil( count( $places ) / LUNARA_REVIEW_WALL_CELL[2] ) : 0,
		'reviews' => count( $rows ),
		'names'   => lunara_review_wall_names( $rows ),
		'failed'  => '' === $list ? time() : 0,
	);
	if ( $after !== $before ) {
		update_option( LUNARA_REVIEW_WALL_OPTION, $after, true );
	}
	if ( '' !== $list ) {
		lunara_review_wall_retire( $folder, $before, $after );
	}
}

/**
 * A page in a cache still asks for the files it was printed with, so replaced
 * files stay for a week.
 *
 * @param string $folder Folder of the files.
 * @param mixed  $before The build until now.
 * @param array  $after  The new build.
 * @param array  $keys   Which parts of a build name a file.
 */
function lunara_review_wall_retire( $folder, $before, $after, $keys = array( 'list', 'sheet', 'fine' ) ) {
	$names   = static function ( $state ) use ( $keys ) {
		return is_array( $state ) ? array_values( array_intersect_key( $state, array_flip( $keys ) ) ) : array();
	};
	$current = $names( $after );
	$last    = $names( $before );
	foreach ( (array) glob( $folder . '/*-????????????.*' ) as $file ) {
		$name = basename( $file );
		if ( in_array( $name, $current, true ) ) {
			continue;
		}
		if ( in_array( $name, $last, true ) ) {
			touch( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- the week starts now.
		} elseif ( filemtime( $file ) < time() - WEEK_IN_SECONDS ) {
			wp_delete_file( $file );
		}
	}
}

/* ----------------------------------------------------------- The section ---- */

/**
 * Print the Wall.
 *
 * @param array<string,mixed> $args {
 *     @type string    $title  Heading.
 *     @type string    $copy   Introduction.
 *     @type string    $class  More classes for the section.
 *     @type string    $slot   The Home section it stands for, for Site Studio.
 *     @type int       $order  Its place on a page that orders its sections.
 *     @type WP_Post[] $posts  The newest reviews: the first is on the card, the others are links.
 *     @type string    $all    Address of the Reviews page, for a link to it.
 *     @type bool      $first  Whether the Wall opens the page.
 * }
 * @return string '' before the first build.
 */
function lunara_render_review_wall( $args = array() ) {
	$state = lunara_review_wall_state();
	$posts = isset( $args['posts'] ) ? array_values( $args['posts'] ) : array();
	if ( ! $state || ! $posts ) {
		return '';
	}

	list( , $base ) = lunara_review_wall_folder();
	list( $cell_width, $cell_height, $columns ) = LUNARA_REVIEW_WALL_CELL;

	$title  = ! empty( $args['title'] ) ? $args['title'] : __( 'Every review, on one wall', 'lunara-film' );
	$copy   = ! empty( $args['copy'] )
		? $args['copy']
		/* translators: %s: number of published reviews. */
		: sprintf( __( 'All %s reviews. Slide across the posters, or search for a film.', 'lunara-film' ), number_format_i18n( $state['reviews'] ) );
	$card   = lunara_review_wall_row( array_shift( $posts ) );
	$poster = '' !== $card['poster'] ? lunara_review_wall_poster( $card['poster'], 342, 'w342' ) : '';
	$id     = wp_unique_id( 'lunara-review-wall-' );
	$facts  = implode( ' · ', array_filter( array( $card['year'] ? (string) $card['year'] : '', $card['director'] ) ) );
	$orders = array(
		'score'  => __( 'Score', 'lunara-film' ),
		'year'   => __( 'Year', 'lunara-film' ),
		'newest' => __( 'Newest', 'lunara-film' ),
	);

	ob_start();
	?>
	<section class="lunara-home-section lunara-review-wall<?php echo ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : ''; ?>"<?php echo ! empty( $args['slot'] ) ? ' data-lunara-site-studio-section="' . esc_attr( $args['slot'] ) . '"' : ''; ?><?php echo isset( $args['order'] ) ? ' style="order:' . (int) $args['order'] . ' !important;"' : ''; ?> data-lunara-review-wall="<?php echo esc_url( $base . '/' . $state['list'] ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<div class="lunara-review-wall-inner">
			<header class="lunara-review-wall-head">
				<h2 class="lunara-review-wall-title" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2>
				<p class="lunara-review-wall-copy"><?php echo esc_html( $copy ); ?></p>
			</header>
			<div class="lunara-review-wall-stage">
				<?php if ( '' !== $state['sheet'] ) : ?>
					<picture>
						<source media="(max-width: 600px)" srcset="<?php echo esc_url( $base . '/' . $state['sheet'] . '?w=' . $cell_width * $columns / 2 . '&quality=50' ); ?>">
						<img class="lunara-review-wall-sheet" src="<?php echo esc_url( $base . '/' . $state['sheet'] ); ?>" alt="" width="<?php echo (int) ( $cell_width * $columns ); ?>" height="<?php echo (int) ( $cell_height * $state['rows'] ); ?>" loading="<?php echo ! empty( $args['first'] ) ? 'eager' : 'lazy'; ?>" decoding="async">
					</picture>
				<?php endif; ?>
				<canvas class="lunara-review-wall-canvas" tabindex="0" role="application" aria-label="<?php esc_attr_e( 'Wall of reviews. Use the arrow keys to move from film to film, and Enter to read the review.', 'lunara-film' ); ?>"></canvas>
				<div class="lunara-review-wall-card">
					<span class="lunara-review-wall-poster"><?php if ( '' !== $poster ) : ?><img src="<?php echo esc_url( $poster ); ?>" alt="" width="342" height="513" loading="<?php echo ! empty( $args['first'] ) ? 'eager' : 'lazy'; ?>" decoding="async"><?php endif; ?></span>
					<div class="lunara-review-wall-words">
						<h3 class="lunara-review-wall-film"><?php echo esc_html( $card['film'] ); ?></h3>
						<p class="lunara-review-wall-facts"><?php echo esc_html( $facts ); ?></p>
						<p class="lunara-review-wall-score"><?php echo $card['score'] ? wp_kses_post( lunara_render_stars( $card['score'] ) ) : ''; ?></p>
					</div>
					<p class="lunara-review-wall-take"><?php echo esc_html( $card['take'] ); ?></p>
				</div>
				<p class="lunara-review-wall-spoken lunara-screen-reader-text" role="status"></p>
			</div>
			<div class="lunara-review-wall-act">
				<button type="button" class="lunara-review-wall-button lunara-review-wall-seen" aria-pressed="false"><?php esc_html_e( 'I have seen it', 'lunara-film' ); ?></button>
				<a class="lunara-review-wall-button lunara-review-wall-read" href="<?php echo esc_url( $card['url'] ); ?>"><span><?php esc_html_e( 'Read the review', 'lunara-film' ); ?></span></a>
			</div>
			<p class="lunara-review-wall-say" role="status"></p>
			<div class="lunara-review-wall-tools">
				<div class="lunara-review-wall-order" role="group" aria-label="<?php esc_attr_e( 'Order of the posters', 'lunara-film' ); ?>">
					<?php foreach ( $orders as $order => $label ) : ?>
						<button type="button" data-order="<?php echo esc_attr( $order ); ?>" aria-pressed="<?php echo 'score' === $order ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
				<input class="lunara-review-wall-find" type="search" placeholder="<?php esc_attr_e( 'Film, director or year', 'lunara-film' ); ?>" aria-label="<?php esc_attr_e( 'Find a film, a director or a year on the wall', 'lunara-film' ); ?>" autocomplete="off" enterkeyhint="search">
				<?php if ( $state['names'] ) : ?>
					<div class="lunara-review-wall-names" role="group" aria-label="<?php esc_attr_e( 'Directors with the most reviews', 'lunara-film' ); ?>">
						<?php foreach ( $state['names'] as $name ) : ?>
							<button type="button" data-find="<?php echo esc_attr( $name[1] ); ?>" aria-pressed="false"><?php echo esc_html( $name[0] ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $posts ) : ?>
				<ul class="lunara-review-wall-newest" role="list" aria-label="<?php esc_attr_e( 'Newest reviews', 'lunara-film' ); ?>">
					<?php foreach ( $posts as $post ) : ?>
						<?php $row = lunara_review_wall_row( $post ); ?>
						<li>
							<a href="<?php echo esc_url( $row['url'] ); ?>">
								<span class="lunara-review-wall-newest-film"><?php echo esc_html( $row['film'] ); ?></span>
								<span class="lunara-review-wall-newest-take"><?php echo esc_html( $row['take'] ); ?></span>
								<?php echo $row['score'] ? wp_kses_post( lunara_render_stars( $row['score'] ) ) : ''; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( ! empty( $args['all'] ) ) : ?>
				<a class="lunara-review-wall-all" href="<?php echo esc_url( $args['all'] ); ?>"><span><?php esc_html_e( 'Go to the Reviews page', 'lunara-film' ); ?></span></a>
			<?php endif; ?>
		</div>
	</section>
	<?php
	lunara_review_wall_assets();
	return (string) ob_get_clean();
}

/* ----------------------------------------------------- Where it stands ---- */

/**
 * The Wall as a block, on any page.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_review_wall( $attrs = array() ) {
	return lunara_render_review_wall(
		array(
			'title' => lunara_section_text( $attrs, 'title' ),
			'copy'  => lunara_section_text( $attrs, 'copy' ),
			'posts' => lunara_get_home_running_order_reviews( isset( $attrs['newest'] ) && ! $attrs['newest'] ? 1 : 4 ),
		)
	);
}

/**
 * Whether the Reviews page opens on the Wall: its first page, in its own order,
 * for all years, unless the Wall already stands there as a block.
 *
 * @return bool
 */
function lunara_review_wall_opens_archive() {
	if ( ! lunara_review_wall_state() || ! lunara_reviews_archive_studio_is_gallery_request() || 'release_desc' !== lunara_get_review_archive_sort() || '' !== lunara_get_review_archive_year() ) {
		return false;
	}
	$canvas = lunara_archive_canvas_post( 'review' );
	return ! ( $canvas && has_block( LUNARA_REVIEW_WALL_BLOCK, $canvas ) );
}

/**
 * The Wall at the top of the Reviews page.
 *
 * @param int $order Its place among the sections of the page.
 * @return string
 */
function lunara_render_archive_review_wall( $order ) {
	if ( ! lunara_review_wall_opens_archive() ) {
		return '';
	}
	return lunara_render_review_wall(
		array(
			'class' => 'lunara-review-archive-slot-wall',
			'order' => $order,
			'posts' => lunara_get_home_running_order_reviews( 1 ),
			'first' => true,
		)
	);
}

/**
 * The Wall on Home, in the place of The Running Order.
 *
 * @return string '' before the first build: The Running Order then shows its posters.
 */
function lunara_render_home_review_wall() {
	if ( ! lunara_review_wall_state() ) {
		return '';
	}
	return lunara_render_review_wall(
		array(
			'class' => 'lunara-home-slot-featured',
			'slot'  => 'featured',
			'posts' => lunara_get_home_running_order_reviews( 4 ),
			'all'   => get_post_type_archive_link( 'review' ) ?: home_url( '/reviews/' ),
		)
	);
}

/** @return bool Whether the page that starts now shows the Wall, so that its stylesheet is in the head. */
function lunara_review_wall_is_on_page() {
	if ( ! lunara_review_wall_state() ) {
		return false;
	}
	if ( is_front_page() ) {
		return true;
	}
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	return ( $post instanceof WP_Post && has_block( LUNARA_REVIEW_WALL_BLOCK, $post ) ) || lunara_review_wall_opens_archive();
}

/** The stylesheet and the script. A Wall in a template or a widget asks for them when it prints. */
function lunara_review_wall_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-review-wall.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-review-wall', 'done' ) ) {
		wp_enqueue_style( 'lunara-review-wall', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-review-wall.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-review-wall', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-review-wall', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_review_wall_head() {
	if ( lunara_review_wall_is_on_page() ) {
		lunara_print_cacheable_stylesheet( 'lunara-review-wall', 'assets/css/lunara-review-wall.css' );
	}
}
add_action( 'wp_head', 'lunara_review_wall_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the Wall yet. */
function lunara_review_wall_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-review-wall.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-review-wall', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_review_wall_editor_style', 41 );
