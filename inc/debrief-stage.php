<?php
/**
 * The Debrief on one stage (5.10.0): the verdict on a film with the places where
 * it plays now, and then the three films that speak with it.
 *
 * Under a review the stage stays on the screen while the reader scrolls, and
 * each companion comes to the reviewed film in its own way: the Theme Echo melts
 * into it, the Counter Program cuts against it, and the Career Context opens
 * inside it like an aperture. As a block on another page the reader taps from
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
 * The still of a film: the one its review has, or the one at TMDB.
 *
 * @param string $tt        IMDb number, or '' for a film without one.
 * @param int    $review_id Its review, or 0.
 * @return array{src:string,width?:int,height?:int}|array{}
 */
function lunara_debrief_stage_still( $tt, $review_id ) {
	$path  = lunara_film_picture( $tt, 'still' );
	$found = $review_id ? array( lunara_get_review_visual_slot_data( $review_id, 'hero_banner' )['url'] ?? '', get_post_meta( $review_id, '_lunara_tmdb_backdrop_url', true ) ) : array();
	array_push( $found, '' !== $path ? 'https://image.tmdb.org/t/p/w1280' . $path : '', '' !== $tt ? lunara_home_stills_that_rhyme_ledger_backdrop( $tt ) : '' );
	foreach ( $found as $url ) {
		$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES, 'UTF-8' );
		if ( '' === $url ) {
			continue;
		}
		if ( preg_match( '#^https://image\.tmdb\.org/t/p/\w+(/[\w.-]+)$#', $url, $tmdb ) ) {
			return array( 'src' => 'https://image.tmdb.org/t/p/w1280' . $tmdb[1], 'width' => 1280, 'height' => 720 );
		}
		$size = lunara_image_upload_size( $url );
		// A tall picture is a poster, and the stage has its own place for one.
		if ( ! $size || $size['width'] > $size['height'] ) {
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
	if ( '' === $url && '' !== lunara_film_picture( $film['tt'], 'poster' ) ) {
		$url = 'https://image.tmdb.org/t/p/w500' . lunara_film_picture( $film['tt'], 'poster' );
	}
	if ( '' === $url && '' !== $film['tt'] && preg_match( '/\ssrc="([^"]+)"/', lunara_get_title_poster_html( $film['tt'], 'medium', 'lunara-pair-preview-thumb', $film['title'], 'lazy', '', (string) $film['year'] ), $found ) ) {
		$url = $found[1];
	}
	return html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' );
}

/** A note says why this film. Some begin with its title, its year and its number, which stand above the note already. */
function lunara_debrief_stage_note( $note, $title ) {
	$name = preg_quote( $title, '/' );
	$note = (string) preg_replace( '/^\s*' . $name . '\s*\(?(?:[^()]*?\d{4})?\)?\s*[|,.:;\x{2013}\x{2014}-]*\s*(?:IMDb\s*:?\s*)?tt\d{6,10}\s*[|,.:;\x{2013}\x{2014}-]*\s*/iu', '', $note );
	return trim( lunara_connect_films_words( $note ) );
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
		$film   = array( 'tt' => preg_match( '/^tt\d{6,10}$/', $pairing['tt'] ) ? $pairing['tt'] : '' ) + $pairing;
		$review = lunara_debrief_stage_review( $film['tt'], $review_id );
		$movie  = (int) get_post_meta( $review_id, $roles[ $slug ]['relation'] . '_movie', true ); // The page of the film, when the review links it.
		$ways   = lunara_debrief_stage_ways( $film['tt'], $review );
		$parts[ $slug ] = array(
			'tt'       => $film['tt'],
			'film'     => lunara_connect_films_words( $film['title'] ),
			'year'     => (int) $film['year'],
			'note'     => lunara_debrief_stage_note( $film['note'], $film['title'] ),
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
 * @return string
 */
function lunara_debrief_stage_picture( $film ) {
	$still = $film['still'];
	/* translators: %s: film. */
	$alt   = esc_attr( sprintf( $still ? __( 'Still from %s', 'lunara-film' ) : __( 'Poster of %s', 'lunara-film' ), $film['film'] ) );
	if ( ! $still ) {
		if ( '' === $film['poster'] ) {
			return '<figure class="lunara-debrief-stage-picture is-empty"></figure>';
		}
		$large = 0 === strpos( $film['poster'], 'https://image.tmdb.org/' ) ? lunara_resize_tmdb_image_url( $film['poster'], 'w780' ) : $film['poster'];
		return '<figure class="lunara-debrief-stage-picture is-poster"><img src="' . esc_url( $large ) . '" alt="' . $alt . '" loading="lazy" decoding="async"></figure>';
	}

	$phone = lunara_image_cdn_crop_srcset( $still['src'], 1, 1, array( 480, 720, 960 ), 720, $still );
	$large = lunara_image_cdn_width_srcset( $still['src'], array( 640, 960, 1280, 1920, 2560 ), 1280, $still );
	if ( 0 === strpos( $still['src'], 'https://image.tmdb.org/' ) ) {
		// TMDB has a larger copy, which only a large screen needs.
		$more            = lunara_image_cdn_width_srcset( str_replace( '/w1280/', '/original/', $still['src'] ), array( 1920, 2560 ), 1920, array( 'width' => 2560, 'height' => 1440 ) );
		$large['srcset'] = implode( ', ', array_filter( array( $large['srcset'], $more['srcset'] ) ) );
	}
	// A picture fills its place, so on a high place its height decides.
	return '<figure class="lunara-debrief-stage-picture"><picture>'
		. ( '' !== $phone['srcset'] ? '<source media="(max-width: 759px)" srcset="' . esc_attr( $phone['srcset'] ) . '" sizes="100vw">' : '' )
		. '<img src="' . esc_url( '' !== $large['src'] ? $large['src'] : $still['src'] ) . '"'
		. ( '' !== $large['srcset'] ? ' srcset="' . esc_attr( $large['srcset'] ) . '" sizes="max(80vw, 145vh)"' : '' )
		. ' alt="' . $alt . '" width="1280" height="720" loading="lazy" decoding="async"></picture></figure>';
}

/** The small poster of a film on the strip. */
function lunara_debrief_stage_thumb( $film ) {
	if ( '' === $film['poster'] ) {
		return '<span class="lunara-debrief-stage-blank" aria-hidden="true"></span>';
	}
	if ( 0 === strpos( $film['poster'], 'https://image.tmdb.org/' ) ) {
		$small = lunara_resize_tmdb_image_url( $film['poster'], 'w154' );
		$set   = array( 'src' => $small, 'srcset' => $small . ' 154w, ' . lunara_resize_tmdb_image_url( $film['poster'], 'w342' ) . ' 342w' );
	} else {
		$set = lunara_image_cdn_crop_srcset( $film['poster'], 2, 3, array( 104, 160, 240 ), 160 );
	}
	return '<img src="' . esc_url( '' !== $set['src'] ? $set['src'] : $film['poster'] ) . '"'
		. ( '' !== $set['srcset'] ? ' srcset="' . esc_attr( $set['srcset'] ) . '" sizes="max(52px, 4.4vw)"' : '' )
		. ' alt="" width="160" height="240" loading="lazy" decoding="async">';
}

/** The words of a link that can leave the site. */
function lunara_debrief_stage_link( $way, $words ) {
	return '<a href="' . esc_url( $way[1] ) . '"' . ( $way[2] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $words ) . '</a>';
}

/**
 * Where the reviewed film plays: the last answer about it, or else the words that
 * the editor typed. A link that the editor typed stays in both cases.
 *
 * @param int                 $review_id Review.
 * @param array<string,mixed> $own       The reviewed film.
 * @return string
 */
function lunara_debrief_stage_where( $review_id, $own ) {
	$now   = lunara_render_film_where( $own['tt'], $own['film'] );
	$links = '';
	$said  = false;
	foreach ( lunara_split_review_where_entries( lunara_get_review_display_meta( $review_id, '_lunara_where' ) ) as $entry ) {
		$place = lunara_normalize_review_where_entry( $entry, $own['film'] );
		if ( '' === $place['label'] || ( '' !== $now && 'direct' !== $place['type'] ) ) {
			continue;
		}
		$said   = $said || $place['affiliate'];
		$links .= '' !== $place['url']
			? '<a href="' . esc_url( $place['url'] ) . '" target="_blank" rel="' . ( $place['affiliate'] ? 'sponsored nofollow ' : '' ) . 'noopener noreferrer">' . esc_html( $place['label'] ) . '</a>'
			: '<span>' . esc_html( $place['label'] ) . '</span>';
	}
	if ( '' !== $links ) {
		$links = '<p class="lunara-debrief-stage-links">' . ( '' === $now ? '<span>' . esc_html__( 'Where to watch', 'lunara-film' ) . '</span>' : '' ) . $links
			. ( $said ? '<small>' . esc_html__( 'Lunara Film may earn a commission from this link.', 'lunara-film' ) . '</small>' : '' ) . '</p>';
	}
	return $now . $links;
}

/** @return string The small words above the verdict: the ones from the settings, when an editor changed them. */
function lunara_debrief_stage_kicker() {
	$words = trim( (string) get_theme_mod( 'lunara_debrief_kicker_text', '' ) );
	return '' === $words || 'A LUNARA FILM SIGNATURE' === $words ? __( 'Lunara Film Debrief', 'lunara-film' ) : $words;
}

/**
 * The stage.
 *
 * @param int                 $review_id Review.
 * @param array<string,mixed> $args      `way`: "scroll" under a review, where the page itself turns the films, or "tap".
 *                                       `link`: whether the film leads to its review, on another page.
 * @return string '' when the review names no film.
 */
function lunara_render_debrief_stage( $review_id, $args = array() ) {
	$films = lunara_debrief_stage_films( $review_id );
	if ( ! $films ) {
		return '';
	}
	$own  = $films['own'];
	$link = ! empty( $args['link'] );

	ob_start();
	?>
	<section class="lunara-debrief-stage" data-lunara-debrief-stage="<?php echo 'scroll' === ( $args['way'] ?? '' ) ? 'scroll' : 'tap'; ?>" aria-label="<?php esc_attr_e( 'Lunara Film Debrief', 'lunara-film' ); ?>">
		<div class="lunara-debrief-stage-screen">
			<div class="lunara-debrief-stage-parts">
				<?php foreach ( $films as $slug => $film ) : ?>
				<div class="lunara-debrief-stage-part is-<?php echo esc_attr( $slug ); ?>" data-role="<?php echo esc_attr( $slug ); ?>">
					<?php echo lunara_debrief_stage_picture( $film ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
					<div class="lunara-debrief-stage-words">
						<?php if ( 'own' === $slug ) : ?>
							<p class="lunara-debrief-stage-kicker"><?php echo esc_html( lunara_debrief_stage_kicker() ); ?></p>
							<h2 class="lunara-debrief-stage-film"><?php echo $link ? '<a href="' . esc_url( $film['url'] ) . '">' . esc_html( $film['film'] ) . '</a>' : esc_html( $film['film'] ); ?><?php if ( $film['year'] ) : ?> <span class="lunara-debrief-stage-year"><?php echo (int) $film['year']; ?></span><?php endif; ?></h2>
							<div class="lunara-debrief-stage-verdict">
								<?php if ( $film['score'] ) : ?>
									<?php /* translators: %s: score. */ ?>
									<span class="lunara-debrief-stage-stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( '%s out of 5 stars', 'lunara-film' ), $film['score'] ) ); ?>" style="--score:<?php echo esc_attr( (string) $film['score'] ); ?>"></span>
								<?php endif; ?>
								<div class="lunara-debrief-stage-own" data-film="<?php echo esc_attr( $film['key'] ); ?>" data-score="<?php echo esc_attr( (string) $film['score'] ); ?>" hidden><span class="lunara-debrief-stage-slide"><span class="lunara-debrief-stage-stars" style="--score:0"></span><input type="range" min="0" max="5" step="0.5" value="0" aria-label="<?php esc_attr_e( 'Your score', 'lunara-film' ); ?>"></span><span class="lunara-debrief-stage-say" role="status"><?php esc_html_e( 'Slide to give your score', 'lunara-film' ); ?></span></div>
							</div>
							<?php echo lunara_debrief_stage_where( $review_id, $film ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
						<?php else : ?>
							<p class="lunara-debrief-stage-role"><?php echo esc_html( $film['role'] ); ?></p>
							<p class="lunara-debrief-stage-question"><?php echo esc_html( $film['question'] ); ?></p>
							<h3 class="lunara-debrief-stage-film"><?php echo $film['href'] ? lunara_debrief_stage_link( $film['href'], $film['film'] ) : esc_html( $film['film'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?><?php if ( $film['year'] ) : ?> <span class="lunara-debrief-stage-year"><?php echo (int) $film['year']; ?></span><?php endif; ?></h3>
							<?php if ( '' !== $film['note'] ) : ?>
								<p class="lunara-debrief-stage-note"><?php echo esc_html( $film['note'] ); ?></p>
							<?php endif; ?>
							<div class="lunara-debrief-stage-ways">
								<?php echo lunara_render_film_where( $film['tt'], $film['film'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
								<?php if ( $film['ways'] ) : ?>
									<p class="lunara-debrief-stage-links"><?php foreach ( $film['ways'] as $way ) { echo lunara_debrief_stage_link( $way, $way[0] ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
			<ol class="lunara-debrief-stage-strip">
				<li class="lunara-debrief-stage-thread" aria-hidden="true"></li>
				<?php foreach ( $films as $slug => $film ) : ?>
					<li class="is-<?php echo esc_attr( $slug ); ?>"><button type="button"><?php echo lunara_debrief_stage_thumb( $film ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?><span><b><?php echo esc_html( 'own' === $slug ? __( 'The verdict', 'lunara-film' ) : $film['role'] ); ?></b><i><?php echo esc_html( $film['film'] ); ?></i></span></button></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>
	<?php
	lunara_debrief_stage_assets();
	return (string) preg_replace( '/>\s*\n\s*</', '><', trim( (string) ob_get_clean() ) );
}

/** @return bool Whether the stage of a review says where a film plays. Then the page names the source. */
function lunara_debrief_stage_has_places( $review_id ) {
	foreach ( lunara_debrief_stage_films( $review_id ) as $film ) {
		if ( lunara_film_where( $film['tt'] ) ) {
			return true;
		}
	}
	return false;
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

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_debrief_stage_head() {
	if ( is_singular( 'review' ) && lunara_debrief_stage_films( get_queried_object_id() ) ) {
		lunara_print_cacheable_stylesheet( 'lunara-debrief-stage', 'assets/css/lunara-debrief-stage.css' );
	}
}
add_action( 'wp_head', 'lunara_debrief_stage_head', 1011 );
