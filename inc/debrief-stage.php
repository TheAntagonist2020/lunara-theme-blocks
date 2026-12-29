<?php
/**
 * The Debrief on one stage (5.12.0): the verdict on a film with the places where
 * it plays now, and then the three films that speak with it.
 *
 * Under a review the stage stays on the screen while the reader scrolls, and
 * each companion dissolves into the film before it, because every film is in
 * conversation with the others. As a block on another page the reader taps from
 * film to film.
 *
 * The films and the notes are those of the review, the stills come from the
 * review of each film or from TMDB, and the services from the last answer about
 * the film (inc/film-facts.php). Nobody types anything for it. The page prints
 * all four parts one below the other. The script (assets/js/lunara-debrief-stage.js)
 * puts them on one screen.
 *
 * A Debrief without a pairing keeps its old layout (inc/debrief-public.php).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_DEBRIEF_STAGE_BLOCK = 'lunara/debrief-stage';

/* ----------------------------------------------------------- The films ---- */

/** @return int The review of a film, 0 without one. */
function lunara_debrief_stage_review( $tt, $besides ) {
	$url = '' !== $tt ? lunara_get_review_permalink_by_imdb_title_id( $tt, $besides ) : '';
	return '' !== $url ? (int) url_to_postid( $url ) : 0;
}

/**
 * The still of a film: the one its review has, or the frame of the film that was chosen by eye.
 *
 * 5.20.0: never a picture that only a program brought. It can be the art of the poster, or a photo that
 * somebody took on the set. Without a frame the stage shows the whole poster, and says that it is one.
 *
 * @param string $tt        IMDb number, or '' for a film without one.
 * @param int    $review_id Its review, or 0.
 * @return array{src:string,width?:int,height?:int}|array{}
 */
function lunara_debrief_stage_still( $tt, $review_id ) {
	$found = array( $review_id ? lunara_get_review_visual_slot_data( $review_id, 'hero_banner' )['url'] ?? '' : '', lunara_film_scene( $tt )['src'] ?? '' );
	foreach ( $found as $url ) {
		$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES, 'UTF-8' );
		if ( '' === $url ) {
			continue;
		}
		if ( preg_match( '#^https://image\.tmdb\.org/t/p/\w+(/[\w.-]+)$#', $url, $tmdb ) ) {
			return array( 'src' => 'https://image.tmdb.org/t/p/w1280' . $tmdb[1], 'width' => 1280, 'height' => 720 );
		}
		$size = lunara_image_upload_size( $url );
		// A tall picture is a poster, and the stage has its own place for one. A small one cannot fill a screen.
		if ( ! $size || ( $size['width'] > $size['height'] && $size['width'] >= 900 ) ) {
			return array( 'src' => $url ) + $size;
		}
	}
	return array();
}

/**
 * The poster of a film, as the cards of the old layout find it.
 *
 * @param array<string,mixed> $film      Film.
 * @param int                 $review_id Its review, or 0.
 * @return string
 */
function lunara_debrief_stage_poster( $film, $review_id ) {
	$url = $review_id ? lunara_home_running_order_poster_url( $review_id ) : '';
	$url = '' === $url && '' !== $film['tt'] ? lunara_get_title_poster_url_from_site( $film['tt'] ) : $url;
	if ( '' === $url && '' !== lunara_film_poster( $film['tt'] ) ) {
		$url = 'https://image.tmdb.org/t/p/w500' . lunara_film_poster( $film['tt'] );
	}
	if ( '' === $url && '' !== $film['tt'] && preg_match( '/\ssrc="([^"]+)"/', lunara_get_title_poster_html( $film['tt'], 'medium', 'lunara-pair-preview-thumb', $film['title'], 'lazy', '', (string) $film['year'] ), $found ) ) {
		$url = $found[1];
	}
	return html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );
}

/** @return array<int,array{0:string,1:string,2:bool}> The ways on from a companion: words, address, and whether it leaves the site. */
function lunara_debrief_stage_ways( $tt, $review_id ) {
	$ways = array();
	if ( $review_id ) {
		$ways[] = array( __( 'Read the review', 'lunara-film' ), get_permalink( $review_id ), false );
	}
	if ( '' === $tt ) {
		return $ways;
	}
	$oscars = lunara_get_oscar_ledger_counts( $tt );
	$named  = (int) ( $oscars['noms'] ?? 0 );
	$won    = (int) ( $oscars['wins'] ?? 0 );
	if ( $named > 0 ) {
		$ways[] = array(
			$won
				/* translators: %s: number of Oscars. */
				? sprintf( _n( '%s Oscar', '%s Oscars', $won, 'lunara-film' ), number_format_i18n( $won ) )
				/* translators: %s: number of nominations. */
				: sprintf( _n( '%s Oscar nomination', '%s Oscar nominations', $named, 'lunara-film' ), number_format_i18n( $named ) ),
			home_url( '/oscars/title/' . $tt . '/' ),
			false,
		);
	}
	$ways[] = array( 'IMDb', 'https://www.imdb.com/title/' . $tt . '/', true );
	return $ways;
}

/**
 * The four films of a Debrief.
 *
 * @param int $review_id Review.
 * @return array<string,array<string,mixed>> By part: own, theme, counter, career. Empty without a companion.
 */
function lunara_debrief_stage_films( $review_id ) {
	static $kept = array();
	if ( isset( $kept[ $review_id ] ) ) {
		return $kept[ $review_id ];
	}
	$kept[ $review_id ] = array();

	$roles = lunara_debrief_method_roles();
	$parts = array();
	foreach ( lunara_connect_films_pairings( $review_id ) as $move => $pairing ) {
		$slug = array_keys( $roles )[ $move ];
		if ( '' === $pairing['title'] ) {
			continue;
		}
		$known  = preg_match( '/^tt\d{6,10}$/', $pairing['tt'] ) && ! lunara_film_is_another( $pairing['tt'], $pairing['title'], (int) $pairing['year'] );
		$film   = array( 'tt' => $known ? $pairing['tt'] : '' ) + $pairing;
		$review = lunara_debrief_stage_review( $film['tt'], $review_id );
		$movie  = (int) get_post_meta( $review_id, $roles[ $slug ]['relation'] . '_movie', true ); // The page of the film, when the review links it.
		$ways   = lunara_debrief_stage_ways( $film['tt'], $review );
		$parts[ $slug ] = array(
			'tt'       => $film['tt'],
			'film'     => lunara_connect_films_words( $film['title'] ),
			'year'     => (int) $film['year'],
			'note'     => lunara_connect_films_words( $film['note'] ),
			'role'     => $roles[ $slug ]['label'],
			'question' => $roles[ $slug ]['question'],
			'href'     => $movie && 'movie' === get_post_type( $movie ) && 'publish' === get_post_status( $movie ) ? array( '', get_permalink( $movie ), false ) : ( $ways[0] ?? array() ),
			'ways'     => $ways,
			'still'    => lunara_debrief_stage_still( $film['tt'], $review ),
			'poster'   => lunara_debrief_stage_poster( $film, $review ),
		);
	}
	if ( ! $parts ) {
		return array();
	}

	$row                = lunara_review_wall_row( get_post( $review_id ) );
	$tt                 = 0 === strpos( $row['key'], 'tt' ) ? $row['key'] : '';
	$kept[ $review_id ] = array(
		'own' => array(
			'tt'     => $tt,
			'key'    => $row['key'],
			'film'   => $row['film'],
			'year'   => $row['year'],
			'score'  => $row['score'],
			'url'    => get_permalink( $review_id ),
			'still'  => lunara_debrief_stage_still( $tt, $review_id ),
			'poster' => '' !== $row['poster'] ? $row['poster'] : lunara_debrief_stage_poster( array( 'tt' => $tt, 'title' => $row['film'], 'year' => $row['year'] ), 0 ),
		),
	) + $parts;
	return $kept[ $review_id ];
}

/* --------------------------------------------------------- The markup ---- */

/**
 * The picture of a part, in the sizes that a phone, a computer and a large
 * screen need. Without a still it is the poster.
 *
 * @param array<string,mixed> $film One film of the stage.
 * @return string '' without both: then the words stand alone.
 */
function lunara_debrief_stage_picture( $film ) {
	$still = $film['still'];
	/* translators: %s: film. */
	$alt   = esc_attr( sprintf( $still ? __( 'Still from %s', 'lunara-film' ) : __( 'Poster of %s', 'lunara-film' ), $film['film'] ) );
	if ( ! $still ) {
		if ( '' === $film['poster'] ) {
			return '';
		}
		// 5.20.7: a wide place cuts a poster to a wall, an empty board or half a face. So it stands there whole, in the light of
		// its own colors: a tiny copy, which the browser makes soft. It never grows beyond its file, so a small one stays sharp.
		if ( 0 === strpos( $film['poster'], 'https://image.tmdb.org/' ) ) {
			$light = lunara_resize_tmdb_image_url( $film['poster'], 'w92' );
			$whole = array( 'src' => lunara_resize_tmdb_image_url( $film['poster'], 'w500' ), 'srcset' => array() );
			foreach ( array( 342, 500, 780 ) as $width ) {
				$whole['srcset'][] = lunara_resize_tmdb_image_url( $film['poster'], 'w' . $width ) . ' ' . $width . 'w';
			}
			$whole['srcset'] = implode( ', ', $whole['srcset'] );
		} else {
			$light = lunara_image_cdn_crop_url( $film['poster'], 80, 120 );
			$whole = lunara_image_cdn_width_srcset( $film['poster'], array( 240, 360, 480, 780, 1080 ), 480, lunara_image_upload_size( $film['poster'] ) );
		}
		return '<figure class="lunara-debrief-stage-picture is-poster"><img class="lunara-debrief-stage-light" src="' . esc_url( '' !== $light ? $light : $film['poster'] ) . '" alt="" loading="lazy" decoding="async">'
			. '<img class="lunara-debrief-stage-poster" src="' . esc_url( '' !== $whole['src'] ? $whole['src'] : $film['poster'] ) . '"'
			. ( '' !== $whole['srcset'] ? ' srcset="' . esc_attr( $whole['srcset'] ) . '" sizes="(max-width: 759px) 58vw, min(36vw, 40vh)"' : '' )
			. ' alt="' . $alt . '" loading="lazy" decoding="async"></figure>';
	}

	// 5.20.0: a phone cuts the sides of a still away. Where its subject stands at one side, the whole still comes, and that side stays.
	$point = lunara_calls_focus( $still['src'] )[0];
	$aside = abs( $point - .5 ) > .05;
	$phone = $aside ? lunara_image_cdn_width_srcset( $still['src'], array( 960, 1280 ), 960, $still ) : lunara_image_cdn_crop_srcset( $still['src'], 1, 1, array( 480, 720, 960 ), 720, $still );
	$large = lunara_image_cdn_width_srcset( $still['src'], array( 640, 960, 1280, 1920, 2560 ), 1280, $still );
	if ( 0 === strpos( $still['src'], 'https://image.tmdb.org/' ) ) {
		// TMDB has a larger copy, which only a large screen needs.
		$more            = lunara_image_cdn_width_srcset( str_replace( '/w1280/', '/original/', $still['src'] ), array( 1920, 2560 ), 1920, array( 'width' => 2560, 'height' => 1440 ) );
		$large['srcset'] = implode( ', ', array_filter( array( $large['srcset'], $more['srcset'] ) ) );
	}
	// A picture fills its place, so on a high place its height decides.
	return '<figure class="lunara-debrief-stage-picture"' . ( $aside ? ' style="--at:' . round( 100 * max( 0, min( 1, ( 1.778 * $point - .5 ) / .778 ) ) ) . '%"' : '' ) . '><picture>'
		. ( '' !== $phone['srcset'] ? '<source media="(max-width: 759px)" srcset="' . esc_attr( $phone['srcset'] ) . '" sizes="' . ( $aside ? '155vw' : '100vw' ) . '">' : '' )
		. '<img src="' . esc_url( '' !== $large['src'] ? $large['src'] : $still['src'] ) . '"'
		. ( '' !== $large['srcset'] ? ' srcset="' . esc_attr( $large['srcset'] ) . '" sizes="max(80vw, 145vh)"' : '' )
		. ' alt="' . $alt . '" width="1280" height="720" loading="lazy" decoding="async"></picture></figure>';
}

/** The small poster of a film on the strip. Without a poster it is a part of the still. */
function lunara_debrief_stage_thumb( $film ) {
	$picture = '' !== $film['poster'] ? $film['poster'] : ( $film['still']['src'] ?? '' );
	if ( '' === $picture ) {
		return '';
	}
	if ( '' !== $film['poster'] && 0 === strpos( $picture, 'https://image.tmdb.org/' ) ) {
		$small = lunara_resize_tmdb_image_url( $picture, 'w154' );
		$set   = array( 'src' => $small, 'srcset' => $small . ' 154w, ' . lunara_resize_tmdb_image_url( $picture, 'w342' ) . ' 342w' );
	} else {
		$set = lunara_image_cdn_crop_srcset( $picture, 2, 3, array( 104, 160, 240 ), 160 );
	}
	return '<img src="' . esc_url( '' !== $set['src'] ? $set['src'] : $picture ) . '"'
		. ( '' !== $set['srcset'] ? ' srcset="' . esc_attr( $set['srcset'] ) . '" sizes="(max-width: 759px) 44px, clamp(52px, 4.4vw, 120px)"' : '' )
		. ' alt="" width="160" height="240" loading="lazy" decoding="async">';
}

/** The words of a link that can leave the site. */
function lunara_debrief_stage_link( $way, $words ) {
	return '<a href="' . esc_url( $way[1] ) . '"' . ( $way[2] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $words ) . '</a>';
}

/**
 * Where the reviewed film plays: the last answer about it. The words that the
 * editor typed were true on the day of the review, so they stand there only for a
 * new review that has no answer yet. An address that the editor typed always
 * stays. Without any of these, a link looks the film up.
 *
 * @param int                 $review_id Review.
 * @param array<string,mixed> $own       The reviewed film.
 * @return string
 */
function lunara_debrief_stage_where( $review_id, $own ) {
	$now   = lunara_render_film_where( $own['tt'], $own['film'] );
	$typed = '' === $now && (int) get_post_time( 'U', true, $review_id ) > time() - LUNARA_FILM_FACTS_FRESH;
	$links = '';
	$said  = false;
	foreach ( lunara_split_review_where_entries( lunara_get_review_display_meta( $review_id, '_lunara_where' ) ) as $entry ) {
		$place = lunara_normalize_review_where_entry( $entry, $own['film'] );
		if ( '' === $place['label'] || ! ( $typed || 'direct' === $place['type'] ) ) {
			continue;
		}
		$said   = $said || $place['affiliate'];
		$links .= '' !== $place['url']
			? '<a href="' . esc_url( $place['url'] ) . '" target="_blank" rel="' . ( $place['affiliate'] ? 'sponsored nofollow ' : '' ) . 'noopener noreferrer">' . esc_html( $place['label'] ) . '</a>'
			: '<span>' . esc_html( $place['label'] ) . '</span>';
	}
	if ( '' === $now . $links ) {
		$links = lunara_debrief_stage_link( array( '', 'https://www.justwatch.com/us/search?q=' . rawurlencode( $own['film'] ), true ), __( 'Look it up on JustWatch', 'lunara-film' ) );
	}
	if ( '' !== $links ) {
		$links = '<p class="lunara-debrief-stage-links">' . ( '' === $now ? '<span>' . esc_html__( 'Where to watch', 'lunara-film' ) . '</span>' : '' ) . $links
			. ( $said ? '<small>' . esc_html__( 'Lunara Film may earn a commission from this link.', 'lunara-film' ) . '</small>' : '' ) . '</p>';
	}
	return $now . $links;
}

/**
 * The Oscars and the film page of the reviewed film, for a phone. On a wide screen both have a box beside the
 * review. On a phone these boxes would stand between the review and its Debrief.
 *
 * @param array<string,mixed> $film      The reviewed film.
 * @param int                 $review_id Review.
 * @return string
 */
function lunara_debrief_stage_records( $film, $review_id ) {
	$ways = array();
	foreach ( lunara_debrief_stage_ways( $film['tt'], 0 ) as $way ) {
		if ( ! $way[2] ) {
			$ways[] = $way;
		}
	}
	$movie = function_exists( 'lunara_entity_movie_for_review' ) ? lunara_entity_movie_for_review( $review_id ) : 0;
	if ( $movie ) {
		$ways[] = array( __( 'Film dossier', 'lunara-film' ), get_permalink( $movie ), false );
	}
	$links = '';
	foreach ( $ways as $way ) {
		$links .= lunara_debrief_stage_link( $way, $way[0] );
	}
	return '' === $links ? '' : '<p class="lunara-debrief-stage-links lunara-debrief-stage-records">' . $links . '</p>';
}

/** @return string The small words above the verdict: the ones from the settings, when an editor changed them. */
function lunara_debrief_stage_kicker() {
	$words = trim( (string) get_theme_mod( 'lunara_debrief_kicker_text', '' ) );
	return '' === $words || 'A LUNARA FILM SIGNATURE' === $words ? __( 'Lunara Film Debrief', 'lunara-film' ) : $words;
}

/** @return string A film and its year. */
function lunara_debrief_stage_title( $film, $link ) {
	return ( $link ? lunara_debrief_stage_link( $link, $film['film'] ) : esc_html( $film['film'] ) )
		. ( $film['year'] ? ' <span class="lunara-debrief-stage-year">' . (int) $film['year'] . '</span>' : '' );
}

/**
 * The words of the reviewed film: the verdict, the score of the reader, and where the film plays.
 *
 * @param array<string,mixed> $film      The reviewed film.
 * @param int                 $review_id Review.
 * @param array<string,mixed> $args      As for the stage.
 * @return string
 */
function lunara_debrief_stage_verdict( $film, $review_id, $args ) {
	$tag = 'h' . (int) ( $args['level'] ?? 2 );
	ob_start();
	?>
	<p class="lunara-debrief-stage-kicker"><?php echo esc_html( $args['kicker'] ?? lunara_debrief_stage_kicker() ); ?></p>
	<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h and a number. ?> class="lunara-debrief-stage-film"><?php echo lunara_debrief_stage_title( $film, empty( $args['link'] ) ? array() : array( '', $film['url'], false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h and a number. ?>>
	<div class="lunara-debrief-stage-verdict">
		<?php if ( $film['score'] ) : ?>
			<?php /* translators: %s: score. */ ?>
			<p><span class="lunara-debrief-stage-stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%s out of 5 stars', 'lunara-film' ), $film['score'] ) ); ?>" style="--score:<?php echo esc_attr( (string) $film['score'] ); ?>"></span><span><?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></span></p>
		<?php endif; ?>
		<div class="lunara-debrief-stage-own" data-film="<?php echo esc_attr( $film['key'] ); ?>" data-score="<?php echo esc_attr( (string) $film['score'] ); ?>" hidden><span class="lunara-debrief-stage-slide"><span class="lunara-debrief-stage-stars" style="--score:0"></span><input type="range" min="0" max="5" step="0.5" value="0" aria-label="<?php esc_attr_e( 'Your score', 'lunara-film' ); ?>"></span><span class="lunara-debrief-stage-say" role="status"><?php esc_html_e( 'Your score', 'lunara-film' ); ?></span></div>
	</div>
	<?php
	return ob_get_clean() . lunara_debrief_stage_where( $review_id, $film ) . ( empty( $args['link'] ) ? lunara_debrief_stage_records( $film, $review_id ) : '' );
}

/**
 * The words of a companion: its part in the Debrief, the film, why this film, and the ways on.
 *
 * @param array<string,mixed> $film A companion.
 * @param array<string,mixed> $args As for the stage.
 * @return string
 */
function lunara_debrief_stage_companion( $film, $args ) {
	$tag = 'h' . ( 1 + (int) ( $args['level'] ?? 2 ) );
	ob_start();
	?>
	<p class="lunara-debrief-stage-role"><?php echo esc_html( $film['role'] ); ?></p>
	<p class="lunara-debrief-stage-question"><?php echo esc_html( lunara_connect_films_words( $film['question'] ) ); ?></p>
	<<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h and a number. ?> class="lunara-debrief-stage-film"><?php echo lunara_debrief_stage_title( $film, $film['href'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h and a number. ?>>
	<?php if ( '' !== $film['note'] ) : ?>
		<p class="lunara-debrief-stage-note"><?php echo esc_html( $film['note'] ); ?></p>
	<?php endif; ?>
	<div class="lunara-debrief-stage-ways">
		<?php echo lunara_render_film_where( $film['tt'], $film['film'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
		<?php if ( $film['ways'] ) : ?>
			<p class="lunara-debrief-stage-links"><?php foreach ( $film['ways'] as $way ) { echo lunara_debrief_stage_link( $way, $way[0] ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * The words that explain a part of the Debrief, with a film of this one as the example.
 *
 * @param string              $slug   Part of the stage.
 * @param array<string,mixed> $film   Its film.
 * @param array<string,mixed> $method `title`, `kicker` and `id` of the section, and `roles` (lunara_debrief_method_display_roles).
 * @return string
 */
function lunara_debrief_stage_lesson( $slug, $film, $method ) {
	$link = 'own' === $slug ? array( '', $film['url'], false ) : $film['href'];
	/* translators: %s: film and year. */
	$here = sprintf( 'own' === $slug ? __( 'Here: the Debrief of %s', 'lunara-film' ) : __( 'Here: %s', 'lunara-film' ), '<b>' . lunara_debrief_stage_title( $film, $link ) . '</b>' );
	$role = $method['roles'][ $slug ] ?? array();
	ob_start();
	?>
	<?php if ( 'own' === $slug ) : ?>
		<?php if ( '' !== $method['kicker'] ) : ?>
			<p class="lunara-debrief-stage-kicker"><?php echo esc_html( $method['kicker'] ); ?></p>
		<?php endif; ?>
		<h2 class="lunara-debrief-stage-film" id="<?php echo esc_attr( $method['id'] ); ?>"><?php echo esc_html( lunara_connect_films_words( $method['title'] ) ); ?></h2>
	<?php else : ?>
		<?php // The question is the title of its part. An editor can empty it, and then the name of the part is the title. ?>
		<h3 class="lunara-debrief-stage-<?php echo '' !== trim( $role['question'] ) ? 'role' : 'film'; ?>"><?php echo esc_html( $role['label'] ); ?></h3>
		<?php foreach ( array( 'question' => 'film', 'copy' => 'note', 'not' => 'not' ) as $words => $style ) : ?>
			<?php if ( '' !== trim( $role[ $words ] ) ) : ?>
				<p class="lunara-debrief-stage-<?php echo esc_attr( $style ); ?>"><?php echo esc_html( lunara_connect_films_words( $role[ $words ] ) ); ?></p>
			<?php endif; ?>
		<?php endforeach; ?>
	<?php endif; ?>
	<p class="lunara-debrief-stage-here"><?php echo $here; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?></p>
	<?php
	return (string) ob_get_clean();
}

/**
 * The stage. The section around it gives it a name.
 *
 * @param int                 $review_id Review.
 * @param array<string,mixed> $args      `way`: "scroll", where the page itself turns the films, or "tap".
 *                                       `link`: whether the reviewed film leads to its review, on another page.
 *                                       `kicker`: other small words above the verdict.
 *                                       `level`: level of the heading of the reviewed film, 2 without it.
 *                                       `method`: words that explain the Debrief, in place of the words of this one.
 * @return string '' when the review names no film.
 */
function lunara_render_debrief_stage( $review_id, $args = array() ) {
	$films = $review_id ? lunara_debrief_stage_films( $review_id ) : array();
	if ( ! $films ) {
		return '';
	}
	$method = $args['method'] ?? array();

	ob_start();
	?>
	<div class="lunara-debrief-stage<?php echo $method ? ' is-method' : ''; ?>" data-lunara-debrief-stage="<?php echo 'scroll' === ( $args['way'] ?? '' ) ? 'scroll' : 'tap'; ?>">
		<div class="lunara-debrief-stage-screen">
			<div class="lunara-debrief-stage-parts">
				<?php foreach ( $films as $slug => $film ) : ?>
				<div class="lunara-debrief-stage-part is-<?php echo esc_attr( $slug ); ?>">
					<?php echo lunara_debrief_stage_picture( $film ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
					<div class="lunara-debrief-stage-words">
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
						if ( $method ) {
							echo lunara_debrief_stage_lesson( $slug, $film, $method );
						} else {
							echo 'own' === $slug ? lunara_debrief_stage_verdict( $film, $review_id, $args ) : lunara_debrief_stage_companion( $film, $args );
						}
						// phpcs:enable
						?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
			<ol class="lunara-debrief-stage-strip">
				<li class="lunara-debrief-stage-thread" aria-hidden="true"></li>
				<?php foreach ( $films as $slug => $film ) : ?>
					<li class="is-<?php echo esc_attr( $slug ); ?>"><button type="button"><?php echo lunara_debrief_stage_thumb( $film ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?><span><b><?php echo esc_html( 'own' !== $slug ? $film['role'] : ( $method ? __( 'The film', 'lunara-film' ) : __( 'The verdict', 'lunara-film' ) ) ); ?></b><i><?php echo esc_html( $film['film'] ); ?></i></span></button></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
	<?php
	lunara_debrief_stage_assets();
	return (string) preg_replace( '/>\s*\n\s*</', '><', trim( (string) ob_get_clean() ) );
}

/** @return string What stands under a stage: the way to the page that explains the Debrief, and the source of the places when the stage names one. */
function lunara_debrief_stage_end( $review_id ) {
	foreach ( lunara_debrief_stage_films( $review_id ) as $film ) {
		if ( lunara_film_where( $film['tt'] ) ) {
			return lunara_debrief_method_link_html() . lunara_film_facts_credit();
		}
	}
	return lunara_debrief_method_link_html();
}

/* ------------------------------------------------- On the other pages ---- */

/**
 * The Debrief that stands for all others on the page that explains them. Each
 * day another one of the newest reviews has its turn.
 *
 * @return int Review, 0 when none of them has four stills.
 */
function lunara_debrief_stage_example() {
	$all = array_filter( lunara_debrief_method_index()['recent'], static fn( $entry ) => 3 === count( $entry['pairs'] ) );
	$ids = array_map( 'intval', array_column( $all, 'review_id' ) );
	$day = (int) wp_date( 'z' );
	foreach ( array_keys( $ids ) as $turn ) {
		$review_id = $ids[ ( $day + $turn ) % count( $ids ) ];
		if ( 4 === count( array_filter( array_column( lunara_debrief_stage_films( $review_id ), 'still' ) ) ) ) {
			return $review_id;
		}
	}
	return 0;
}

/**
 * The block: one Debrief on any page, where the reader taps from film to film.
 *
 * @param array<string,mixed> $attrs Block attributes: `review`, `title`, `copy`.
 * @return string '' without a review that names a film.
 */
function lunara_section_debrief_stage( $attrs = array() ) {
	$chosen = absint( $attrs['review'] ?? 0 );
	$chosen = lunara_method_review_available( $chosen ) ? $chosen : 0;
	$shown  = $chosen ? $chosen : lunara_method_automatic_review_id();
	$stage  = lunara_render_debrief_stage(
		$shown,
		array(
			'link'   => true,
			'level'  => 3,
			'kicker' => $chosen ? __( 'From the Debrief of', 'lunara-film' ) : __( 'Fresh from the Debrief of', 'lunara-film' ),
		)
	);
	if ( '' === $stage ) {
		return '';
	}
	$copy = lunara_section_text( $attrs, 'copy' );
	return '<section class="lunara-home-section lunara-debrief-desk" id="debrief" aria-labelledby="lunara-debrief-desk-title"><div class="lunara-debrief-desk-head">'
		. '<h2 id="lunara-debrief-desk-title">' . esc_html( lunara_section_text( $attrs, 'title', lunara_home_pairing_desk_copy_defaults()['title'] ) ) . '</h2>'
		. ( '' !== $copy ? '<p>' . esc_html( $copy ) . '</p>' : '' )
		. '</div>' . $stage . '<div class="lunara-debrief-stage-after">' . lunara_debrief_stage_end( $shown ) . '</div></section>';
}

/** @return array<string,string> The reviews that the block can show, for the editor. */
function lunara_debrief_stage_choices() {
	$choices = array( '' => __( 'Your newest review', 'lunara-film' ) );
	// Every opening of the editor asks for this list. So the filled fields say that a review names a film, and nobody looks these films up.
	$fields = lunara_debrief_method_pairing_meta_keys();
	foreach ( get_posts( array( 'post_type' => 'review', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => -1, 'no_found_rows' => true, 'update_post_term_cache' => false ) ) as $review ) {
		foreach ( $fields as $field ) {
			if ( get_post_meta( $review->ID, $field, true ) ) {
				$choices[ (string) $review->ID ] = html_entity_decode( wp_strip_all_tags( get_the_title( $review ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				break;
			}
		}
	}
	return $choices;
}

/* ----------------------------------------------------- Where it stands ---- */

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_debrief_stage_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-debrief-stage.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-debrief-stage', 'done' ) ) {
		wp_enqueue_style( 'lunara-debrief-stage', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-debrief-stage.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-debrief-stage', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-debrief-stage', 'strategy', 'defer' );
	}
}

/** @return bool Whether this page shows a stage: a review, the page that explains the Debrief, the reviews, or a page with the block. */
function lunara_debrief_stage_is_here() {
	if ( is_singular( 'review' ) ) {
		return (bool) lunara_debrief_stage_films( get_queried_object_id() );
	}
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	return ( $post instanceof WP_Post && has_block( LUNARA_DEBRIEF_STAGE_BLOCK, $post ) )
		|| lunara_is_debrief_method_page()
		|| ( is_post_type_archive( 'review' ) && lunara_reviews_archive_section_is_enabled( 'pairing-desk' ) );
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_debrief_stage_head() {
	if ( lunara_debrief_stage_is_here() ) {
		lunara_print_cacheable_stylesheet( 'lunara-debrief-stage', 'assets/css/lunara-debrief-stage.css' );
	}
}
add_action( 'wp_head', 'lunara_debrief_stage_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show a stage yet. */
function lunara_debrief_stage_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-debrief-stage.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-debrief-stage', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_debrief_stage_editor_style', 41 );
