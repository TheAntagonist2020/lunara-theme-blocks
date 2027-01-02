<?php
/**
 * The pages that show films as stills: the byline, the years, the categories, tags and dates, and a search that
 * finds nothing. inc/oscar-facts.php has the pages of the Oscar facts. The template is stills.php.
 *
 * Each page prints its words, its first still and all its links, so it says the same without JavaScript. The
 * scripts add the movement, from the lists that inc/frames.php wrote:
 *
 * lunara-frames.js        colors, pictures, the change from one still to the next, and the large view of a film
 * lunara-frames-wall.js   the wall of stills without a gap, and the line of its colors at the side
 * lunara-byline.js        the city, where each review is one window
 * lunara-years.js         the films of one year as strips, and the line of all years
 * lunara-search-near.js   the film whose name is the nearest to the words of the reader
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The widths that the image CDN makes of a still. */
const LUNARA_FRAMES_WIDTHS = array( 480, 768, 1200, 1600, 2048 );

const LUNARA_FRAMES_YEAR = 'lunara_review_year';

/** @return bool Whether the stills of the reviews are ready. */
function lunara_frames_ready() {
	return '' !== lunara_frames_file( 'films' ) && '' !== lunara_frames_file( 'sheet' );
}

/* ------------------------------------------------------------- The parts ---- */

/**
 * An image that fills its place around the point that has to stay in view. On the first screen it has a very small
 * picture of itself behind it, so the place is never dark.
 *
 * @param array<string,mixed> $still `still`, `x` and `y`.
 * @param string              $sizes How wide the picture is on the page.
 * @param string              $alt   What it shows. '' beside a link that says it.
 * @param bool                $first Whether it stands on the first screen.
 * @return string
 */
function lunara_frames_image( $still, $sizes, $alt = '', $first = false ) {
	if ( '' === (string) ( $still['still'] ?? '' ) ) {
		return '';
	}
	$soft = $first && empty( $still['whole'] ) ? lunara_frames_list( 'soft' )[ $still['still'] ] ?? '' : '';
	$set  = array_map( static function ( $width ) use ( $still ) { return esc_url( lunara_frames_address( $still['still'], $width ) ) . ' ' . $width . 'w'; }, LUNARA_FRAMES_WIDTHS );
	return sprintf(
		'<img src="%s" srcset="%s" sizes="%s" alt="%s" width="%d" height="900" style="--x:%s;--y:%s%s" %s decoding="async">',
		esc_url( lunara_frames_address( $still['still'], 768 ) ),
		esc_attr( implode( ', ', $set ) ),
		esc_attr( empty( $still['whole'] ) ? $sizes : preg_replace_callback( '/\d+(?=v[wh])/', static function ( $wide ) { return (string) ceil( $wide[0] * .45 ); }, $sizes ) ), // A poster in the place of a still.
		esc_attr( $alt ),
		empty( $still['whole'] ) ? 1600 : 600,
		(float) $still['x'],
		(float) $still['y'],
		'' === $soft ? '' : ';background:url(' . esc_attr( $soft ) . ') center/cover',
		$first ? 'fetchpriority="high"' : 'loading="lazy"'
	);
}

/**
 * One still, or parts of 2 to 6 stills beside each other. The scripts make the same markup for the next one.
 *
 * @param array<int,array<string,mixed>> $cuts  Stills.
 * @param string                         $sizes How wide the whole place is.
 * @param string                         $alt   What the stills show.
 * @param bool                           $first Whether they stand on the first screen.
 * @return string
 */
function lunara_frames_face( $cuts, $sizes, $alt, $first = true ) {
	$html = '';
	foreach ( array_values( $cuts ) as $n => $cut ) {
		$html .= sprintf( '<div class="lunara-frames-cut%s"><div class="lunara-frames-cam" style="--x:%s;--y:%s">%s</div></div>', empty( $cut['whole'] ) ? '' : ' is-whole', (float) $cut['x'], (float) $cut['y'], lunara_frames_image( $cut, $sizes, $n ? '' : $alt, $first ) );
	}
	return '<div class="lunara-frames-face" data-parts="' . count( $cuts ) . '">' . $html . '</div>';
}

/** @return string The stars of a score, half stars too. '' without a score. */
function lunara_frames_stars( $score ) {
	if ( ! $score ) {
		return '';
	}
	$star = '<path%s d="M12 1.8l3.1 6.6 7.2.9-5.3 5 1.4 7.1L12 17.9l-6.4 3.5L7 14.3 1.7 9.3l7.2-.9z"/>';
	$html = '';
	for ( $n = 0; $n < 5; $n++ ) {
		$part  = max( 0, min( 1, $score - $n ) );
		$html .= '<svg viewBox="0 0 24 24" aria-hidden="true">' . sprintf( $star, ' class="is-off"' ) . ( $part ? sprintf( $star, $part < 1 ? ' style="clip-path:inset(0 50% 0 0)"' : '' ) : '' ) . '</svg>';
	}
	/* translators: %s: a score, for example 4.5. */
	return '<span class="lunara-frames-stars" role="img" aria-label="' . esc_attr( sprintf( __( '%s of 5 stars', 'lunara-film' ), $score ) ) . '">' . $html . '</span>';
}

/**
 * What the page tells its script.
 *
 * @param string                $page `byline`, `years`, `archive`, `search`, `facts` or `day`.
 * @param array<string,string>  $more More of it.
 * @return string Attributes.
 */
function lunara_frames_data( $page, $more = array() ) {
	$html = ' data-lunara-frames="' . esc_attr( $page ) . '"';
	foreach ( array_filter( $more, 'strlen' ) as $name => $value ) {
		$html .= ' data-' . $name . '="' . esc_attr( $value ) . '"';
	}
	return $html;
}

/** @return array<string,string> The list of the films and its two sheets, for lunara_frames_data(). */
function lunara_frames_films_data() {
	return array( 'films' => lunara_frames_file( 'films' ), 'sheet' => lunara_frames_file( 'sheet' ), 'fine' => lunara_frames_file( 'fine' ) );
}

/** @return string Style with the ground of a still and the quieter words on it. */
function lunara_frames_tone( $look ) {
	return '--tone:#' . sanitize_hex_color_no_hash( $look['tone'] ) . ';--quiet:#' . sanitize_hex_color_no_hash( $look['soft'] );
}

/* ------------------------------------------------------------- A list of entries ---- */

/**
 * One entry of a list: a review, or an article of the Journal.
 *
 * @param WP_Post $post Entry.
 * @return array<string,mixed> `film` its name, `take` the line below it, `score`, `url`, `still`, `x`, `y` and `k`.
 */
function lunara_frames_entry( $post ) {
	if ( 'review' === $post->post_type ) {
		return lunara_frames_film( $post );
	}
	return array(
		'id'    => $post->ID,
		'film'  => lunara_headline_words( get_the_title( $post ) ),
		'take'  => (string) get_the_date( '', $post ),
		'score' => 0,
		'url'   => wp_make_link_relative( (string) get_permalink( $post ) ),
		'k'     => '0f1d2e',
	) + lunara_frames_still( lunara_headline_art( $post->ID ) ) + array( 'still' => '', 'x' => .5, 'y' => .3 );
}

/** @return int[] For each entry of a list, how many stand in its row on a wide screen. No row has a gap. */
function lunara_frames_rows( $count ) {
	return array_merge( array(), ...array_map( static function ( $row ) { return array_fill( 0, $row, $row ); }, $count ? lunara_calls_rows( $count, 3 ) : array() ) );
}

/**
 * Entries as tiles: the still, and the words on a solid ground below it. No row has a gap.
 *
 * @param array<int,array<string,mixed>> $entries lunara_frames_entry().
 * @param bool                           $first   Whether the first of them stand on the first screen.
 * @return string
 */
function lunara_frames_tiles( $entries, $first = false ) {
	$rows  = lunara_frames_rows( count( $entries ) );
	$html  = '';
	$place = 0; // In its row on a wide screen.
	foreach ( array_values( $entries ) as $n => $entry ) {
		$alone   = 0 === $n % 2 && count( $entries ) === $n + 1; // Below 1000 pixels 2 stand in a row, and the last one can be alone.
		$picture = lunara_frames_image( $entry, sprintf( '(min-width: 1000px) %dvw, (min-width: 700px) %dvw, %dvw', ceil( 100 / $rows[ $n ] ), $alone ? 100 : 50, $alone ? 74 : 37 ), '', $first && $n < 2 );
		$html   .= sprintf(
			'<li class="lunara-frames-item is-%d%s%s" data-still="%s" data-k="%s" data-score="%s"><a href="%s">%s<span class="lunara-frames-item-words">%s<b>%s</b><i>%s</i></span></a></li>',
			$rows[ $n ],
			$place ? '' : ' is-first',
			$place + 1 === $rows[ $n ] ? ' is-last' : '',
			esc_attr( $entry['still'] ),
			esc_attr( $entry['k'] ),
			esc_attr( (string) $entry['score'] ),
			esc_url( $entry['url'] ),
			'' !== $picture ? '<span class="lunara-frames-item-picture">' . $picture . '</span>' : '',
			lunara_frames_stars( $entry['score'] ),
			esc_html( $entry['film'] ),
			esc_html( $entry['take'] )
		);
		$place   = ( $place + 1 ) % $rows[ $n ];
	}
	return '' !== $html ? '<ul class="lunara-frames-tiles" role="list">' . $html . '</ul>' : '';
}

/**
 * The way to the other pages of a list.
 *
 * @param bool $dated False for a list that is not in the order of time.
 * @return string
 */
function lunara_frames_pages( $dated = true ) {
	$links = paginate_links(
		array(
			'mid_size'  => 1,
			'prev_text' => $dated ? __( 'Newer', 'lunara-film' ) : __( 'Previous', 'lunara-film' ),
			'next_text' => $dated ? __( 'Older', 'lunara-film' ) : __( 'Next', 'lunara-film' ),
		)
	);
	return $links ? '<nav class="lunara-frames-pages" aria-label="' . esc_attr__( 'Pages of this list', 'lunara-film' ) . '">' . wp_kses_post( $links ) . '</nav>' : '';
}

/**
 * The ways to the large parts of the site: a still, and below it the words.
 *
 * @param string[] $keys `journal`, `reviews` and `oscars`.
 * @return string
 */
function lunara_frames_doors( $keys ) {
	$html = '';
	foreach ( lunara_pillar_desk_items() as $item ) {
		$still = in_array( $item['key'], $keys, true ) ? lunara_frames_still( lunara_pillar_desk_picture( $item ) ) : array();
		if ( in_array( $item['key'], $keys, true ) ) {
			$html .= sprintf(
				'<a class="lunara-frames-door" href="%s">%s<span class="lunara-frames-door-words"><b>%s</b><span>%s</span></span></a>',
				esc_url( $item['url'] ),
				$still ? '<span class="lunara-frames-door-picture">' . lunara_frames_image( $still, count( $keys ) > 1 ? '(min-width: 700px) 34vw, 59vw' : '(min-width: 1000px) 62vw, 59vw' ) . '</span>' : '',
				esc_html( $item['label'] ),
				esc_html( lunara_headline_words( $item['title'] ) )
			);
		}
	}
	return '' !== $html ? '<nav class="lunara-frames-doors' . ( 1 === count( $keys ) ? ' is-one' : '' ) . '" aria-label="' . esc_attr__( 'More of Lunara Film', 'lunara-film' ) . '">' . $html . '</nav>' : '';
}

/** @return string The words on the still of a film: a link to its review. */
function lunara_frames_sight( $film, $class ) {
	return sprintf(
		'<a class="lunara-frames-%s" href="%s"><i class="lunara-frames-sight-bar"></i>%s<span class="lunara-frames-sight-words"><b>%s</b><span class="lunara-frames-sight-take">%s</span></span></a>',
		esc_attr( $class ),
		esc_url( $film['url'] ),
		lunara_frames_stars( $film['score'] ),
		esc_html( $film['film'] ),
		esc_html( $film['take'] )
	);
}

/* ------------------------------------------------------------- The byline ---- */

/** @return array<int,array<string,mixed>> The reviews of an author that have a still, in the order of the list. */
function lunara_frames_films_by( $author_id ) {
	return array_filter( lunara_frames_list( 'films' ), static function ( $film ) use ( $author_id ) { return $author_id === $film['who'] && '' !== $film['still']; } );
}

/**
 * The page of an author: the name, the city of all their reviews, and the wall of the stills.
 *
 * @param int $author_id Author.
 * @return string
 */
function lunara_render_frames_byline( $author_id ) {
	$profile = lunara_get_press_profile( $author_id );
	$films   = lunara_frames_films_by( $author_id );
	$city    = ! is_paged() && count( $films ) > 11 && 'date_desc' === lunara_get_editorial_archive_sort();
	$tours   = $city ? lunara_frames_tours( $films ) : array();
	$first   = $city ? $films[ $tours['score'][0] ] : array();
	$ties    = array( array( home_url( '/editorial-policy/' ), __( 'How the scores work', 'lunara-film' ) ), array( trailingslashit( (string) get_post_type_archive_link( 'review' ) ) . 'feed/', __( 'Reviews feed', 'lunara-film' ) ) );
	$orders  = array( 'score' => __( 'Score', 'lunara-film' ), 'year' => __( 'Year', 'lunara-film' ), 'director' => __( 'Director', 'lunara-film' ), 'color' => __( 'Color', 'lunara-film' ) );
	if ( '' !== $profile['contact_email'] ) {
		$ties[] = array( 'mailto:' . $profile['contact_email'], __( 'Contact', 'lunara-film' ) );
	}
	foreach ( $profile['social_links'] as $social ) {
		$ties[] = array( $social['url'], $social['label'], ' rel="me noopener"' );
	}

	ob_start();
	?>
	<div id="primary" class="lunara-frames lunara-frames-byline<?php echo $city ? ' has-city' : ''; ?>"<?php echo $city ? lunara_frames_data( 'byline', lunara_frames_films_data() + array( 'who' => (string) $author_id, 'tours' => (string) wp_json_encode( $tours ) ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<section class="lunara-frames-opening">
			<div class="lunara-frames-lead"><h1><?php echo esc_html( $profile['name'] ); ?></h1></div>
			<div class="lunara-frames-bio">
				<?php if ( '' !== $profile['bio'] && ! is_paged() ) : ?>
					<p><?php echo esc_html( $profile['bio'] ); ?></p>
				<?php endif; ?>
				<p class="lunara-frames-ties">
					<span><?php echo esc_html( implode( ', ', array_merge( array( $profile['role'] ), $profile['affiliations'] ) ) ); ?></span>
					<?php foreach ( $ties as $tie ) : ?>
						<a href="<?php echo esc_url( $tie[0], array( 'http', 'https', 'mailto' ) ); ?>"<?php echo $tie[2] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a constant. ?>><?php echo esc_html( $tie[1] ); ?></a>
					<?php endforeach; ?>
				</p>
			</div>
			<?php if ( $city ) : ?>
				<div class="lunara-frames-city">
					<div class="lunara-frames-sky"><?php echo lunara_frames_face( array( $first ), '(max-width: 700px) 120vw, 116vw', $first['film'] . ', ' . $first['year'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></div>
					<div class="lunara-frames-signs"></div>
					<?php echo lunara_frames_sight( $first, 'sight' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
				</div>
				<div class="lunara-frames-ways" role="group" aria-label="<?php esc_attr_e( 'Order of the films', 'lunara-film' ); ?>">
					<?php foreach ( $orders as $order => $label ) : ?>
						<button type="button" value="<?php echo esc_attr( $order ); ?>" aria-pressed="<?php echo 'score' === $order ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		<div class="lunara-frames-wall">
			<?php echo lunara_frames_tiles( array_map( 'lunara_frames_entry', lunara_get_loop_posts() ), ! $city ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		</div>
		<?php echo lunara_frames_pages() . lunara_frames_doors( array( 'journal' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * The films that the city shows by itself, in their order.
 *
 * @param array<int,array<string,mixed>> $films The films of the author.
 * @return array{score:int[],director:int[]} Post IDs, never an empty list.
 */
function lunara_frames_tours( $films ) {
	$ids = array_column( $films, 'id', 'tt' );
	$all = array();
	foreach ( lunara_frames_chosen()['tours'] as $order => $numbers ) {
		$tour          = array_values( array_intersect_key( array_replace( array_flip( $numbers ), $ids ), array_flip( $numbers ), $ids ) );
		$all[ $order ] = $tour ? $tour : array_slice( array_keys( $films ), 0, 12 );
	}
	return $all;
}

/* ------------------------------------------------------------- The years ---- */

/**
 * The films of one release year: as strips, as a wall, and a line of all years.
 *
 * @param WP_Term $term Year.
 * @return string
 */
function lunara_render_frames_year( $term ) {
	$films = lunara_frames_by_color( array_map( 'lunara_frames_film', lunara_get_loop_posts() ) );
	$count = count( $films );
	$years = lunara_frames_all_years();
	$list  = array_keys( $years );
	$at    = array_search( (int) $term->slug, $list, true );
	$first = lunara_frames_middle( $films );
	$doors = array();
	foreach ( false !== $at ? array( $at - 1, $at + 1 ) : array() as $n ) {
		if ( isset( $list[ $n ] ) ) {
			$doors[ $list[ $n ] ] = lunara_frames_middle( array_filter( lunara_frames_list( 'films' ), static function ( $film ) use ( $list, $n ) { return $list[ $n ] === $film['year']; } ) );
		}
	}
	/* translators: %s: number of films. */
	$say   = static function ( $sum ) { return sprintf( _n( '%s film', '%s films', $sum, 'lunara-film' ), number_format_i18n( $sum ) ); };

	ob_start();
	?>
	<div id="primary" class="lunara-frames lunara-frames-years"<?php echo lunara_frames_data( 'years', lunara_frames_films_data() + array( 'year' => $term->slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<section class="lunara-frames-year">
			<div class="lunara-frames-year-head">
				<h1><span class="lunara-frames-unseen"><?php esc_html_e( 'Reviews of films from', 'lunara-film' ); ?> </span><span class="lunara-frames-digits"><?php echo esc_html( $term->name ); ?></span></h1>
				<div class="lunara-frames-year-side"><p class="lunara-frames-year-count"><?php echo esc_html( $say( $count ) ); ?></p></div>
			</div>
			<nav class="lunara-frames-year-line" aria-label="<?php esc_attr_e( 'All years', 'lunara-film' ); ?>">
				<?php foreach ( $years as $year => $url ) : ?>
					<a href="<?php echo esc_url( $url ); ?>"<?php echo (int) $term->slug === $year ? ' aria-current="page"' : ''; ?>><?php echo esc_html( (string) $year ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php echo $first ? lunara_frames_strips( $first ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		</section>
		<div class="lunara-frames-wall">
			<?php echo lunara_frames_tiles( $films ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		</div>
		<nav class="lunara-frames-year-doors" aria-label="<?php esc_attr_e( 'Other years', 'lunara-film' ); ?>">
			<?php foreach ( array_filter( $doors ) as $year => $film ) : ?>
				<a class="lunara-frames-year-door" href="<?php echo esc_url( $years[ $year ] ); ?>"><?php echo lunara_frames_image( $film, '50vw' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?><span><b><?php echo esc_html( (string) $year ); ?></b></span></a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
	return (string) ob_get_clean();
}

/** @return array<int,string> Each year with a reviewed film => the address of its page, the oldest first. */
function lunara_frames_all_years() {
	static $years = null;
	if ( null === $years ) {
		$years = lunara_frames_years( lunara_frames_list( 'films' ) );
	}
	return $years;
}

/**
 * The film that stands for others: in the middle of those with the best score. lunara-years.js chooses it the same way.
 *
 * @param array<int,array<string,mixed>> $films Films.
 * @return array<string,mixed> Empty without a still.
 */
function lunara_frames_middle( $films ) {
	$films = lunara_frames_by_color( array_filter( $films, static function ( $film ) { return '' !== $film['still']; } ) );
	$best  = $films ? max( array_column( $films, 'score' ) ) : 0;
	$good  = array_values( array_filter( $films, static function ( $film ) use ( $best ) { return (float) $film['score'] === (float) $best; } ) );
	return $good ? $good[ intdiv( count( $good ), 2 ) ] : array();
}

/** @return array<int,array<string,mixed>> Films in the order of their colors. */
function lunara_frames_by_color( $films ) {
	usort( $films, static function ( $one, $two ) { return ( $one['o'] ?? 9999 ) <=> ( $two['o'] ?? 9999 ); } );
	return $films;
}

/** @return string The place of the strips, with the first still and its words. */
function lunara_frames_strips( $film ) {
	return '<div class="lunara-frames-strips">' . lunara_frames_face( array( $film ), '100vw', $film['film'] ) . '</div>'
		. '<div class="lunara-frames-cap-row"><div class="lunara-frames-cap-box">' . lunara_frames_sight( $film, 'cap' ) . '</div></div>';
}

/* ------------------------------------------------------------- Categories, tags and dates ---- */

/**
 * The entries of a category, a tag or a date: as strips, and as tiles with their words.
 *
 * @param string $title Heading.
 * @return string
 */
function lunara_render_frames_archive( $title ) {
	$entries = array_map( 'lunara_frames_entry', lunara_get_loop_posts() );
	$stills  = array_values( array_filter( $entries, static function ( $entry ) { return '' !== $entry['still']; } ) );
	$strips  = count( $stills ) > 3;
	$pages   = (int) ( $GLOBALS['wp_query']->max_num_pages ?? 1 );
	if ( $strips ) {
		lunara_frames_scripts( array( 'lunara-frames.js', 'lunara-years.js' ) );
	}

	ob_start();
	?>
	<div id="primary" class="lunara-frames lunara-frames-archive<?php echo $strips ? ' has-strips' : ''; ?>"<?php echo $strips ? lunara_frames_data( 'archive', array( 'pattern' => lunara_frames_pattern() ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<header class="lunara-frames-archive-head">
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php if ( $pages > 1 ) : ?>
				<?php /* translators: 1: page, 2: number of pages. */ ?>
				<p><?php echo esc_html( sprintf( __( 'Page %1$s of %2$s', 'lunara-film' ), number_format_i18n( max( 1, (int) get_query_var( 'paged' ) ) ), number_format_i18n( $pages ) ) ); ?></p>
			<?php endif; ?>
		</header>
		<?php echo $strips ? lunara_frames_strips( $stills[ intdiv( count( $stills ), 2 ) ] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		<?php echo $entries ? lunara_frames_tiles( $entries, ! $strips ) . lunara_frames_pages() : '<p class="lunara-frames-none">' . esc_html__( 'Nothing is here yet.', 'lunara-film' ) . '</p>' . lunara_frames_doors( array( 'journal', 'reviews', 'oscars' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ------------------------------------------------------------- The search ---- */

/** @return string One large still, and beside it the words of its review or article. The script makes the same markup for the nearest film. */
function lunara_frames_ask_one( $entry ) {
	return sprintf(
		'<div class="lunara-frames-ask-one%s" style="%s"><div class="lunara-frames-scene">%s</div><div class="lunara-frames-ask-words"><h2%s>%s</h2><p class="lunara-frames-ask-take">%s</p>%s<p class="lunara-frames-ask-foot"><a class="lunara-frames-button" href="%s">%s</a></p></div></div>',
		empty( $entry['bright'] ) ? '' : ' is-bright',
		esc_attr( lunara_frames_tone( $entry + lunara_frames_look() ) ),
		lunara_frames_face( array( $entry ), '(min-width: 1000px) 66vw, 100vw', $entry['film'] ),
		mb_strlen( $entry['film'] ) > 24 ? ' class="is-long"' : '',
		esc_html( $entry['film'] ),
		esc_html( $entry['take'] ),
		lunara_frames_stars( $entry['score'] ),
		esc_url( $entry['url'] ),
		'review' === get_post_type( $entry['id'] ) ? esc_html__( 'Read the review', 'lunara-film' ) : esc_html__( 'Read the article', 'lunara-film' )
	);
}

/**
 * Films and people by their names: a poster or a face, and the ways to their pages.
 *
 * @param array<int,array{title:string,key:string,ways:array<string,string>}> $names The key is for lunara_search_picture(), and `ways` are addresses by their name.
 * @return string
 */
function lunara_frames_names( $names ) {
	$rows = lunara_frames_rows( count( $names ) );
	$html = '';
	foreach ( array_values( $names ) as $n => $name ) {
		$art  = lunara_search_picture( $name['key'] );
		$many = count( $name['ways'] ) > 1;
		/* translators: %s: film title. */
		$lines = array_filter( array( empty( $art['film'] ) ? '' : sprintf( __( 'On the poster: %s', 'lunara-film' ), $art['film'] ), $many ? '' : (string) key( $name['ways'] ) ), 'strlen' );
		$html .= '<li class="lunara-frames-name is-' . $rows[ $n ] . ( $art ? '' : ' is-plain' ) . '"><a href="' . esc_url( (string) reset( $name['ways'] ) ) . '">'
			. ( $art ? '<span class="lunara-frames-name-picture"><img alt="" loading="lazy"' . lunara_calls_image( $art, '(min-width: 1000px) 170px, 120px', array( 120, 170, 240, 340, 510 ) ) . '></span>' : '' )
			. '<b>' . esc_html( $name['title'] ) . '</b>' . ( $lines ? '<i>' . implode( '</i><i>', array_map( 'esc_html', $lines ) ) . '</i>' : '' ) . '</a>';
		foreach ( $many ? $name['ways'] : array() as $label => $url ) {
			$html .= sprintf( '<a class="lunara-frames-name-way" href="%s" aria-label="%s">%s</a>', esc_url( $url ), esc_attr( $name['title'] . ', ' . $label ), esc_html( $label ) );
		}
		$html .= '</li>';
	}
	return '' !== $html ? '<ul class="lunara-frames-names" role="list">' . $html . '</ul>' : '';
}

/**
 * What a search found, for its page.
 *
 * @param array<string,array{label:string,posts:WP_Post[]}> $groups  lunara_search_group_posts().
 * @param array<int,array<string,mixed>>                    $matches lunara_get_oscars_search_matches().
 * @param int                                               $total   How many posts the site found. The page can hold fewer.
 * @param int                                               $before  How many of them are on the pages before this one.
 * @return array<string,mixed> `groups` of reviews and articles, `names` for lunara_frames_names() by their heading, `shown`, `total` and `before`. Empty without a result.
 */
function lunara_frames_results( $groups, $matches, $total, $before = 0 ) {
	if ( ! $groups && ! $matches ) {
		return array();
	}
	$names = array(); // One entry for each film, person and company, with the ways to all of its pages.
	foreach ( $matches as $match ) {
		$names[ (string) strrchr( $match['key'], ':' ) ] = array( 'title' => $match['title'], 'key' => $match['key'], 'ways' => array( __( 'Oscars', 'lunara-film' ) => $match['url'] ) );
	}
	foreach ( array( 'movie' => __( 'Film page', 'lunara-film' ), 'person' => __( 'Talent page', 'lunara-film' ) ) as $type => $label ) {
		foreach ( $groups[ $type ]['posts'] ?? array() as $post ) {
			$id           = strtolower( trim( (string) get_post_meta( $post->ID, '_lunara_entity_id', true ) ) );
			$id           = '' !== $id ? ':' . $id : $post->ID;
			$names[ $id ] = array( 'title' => get_the_title( $post ), 'key' => 'post:' . $post->ID, 'ways' => array( $label => (string) get_permalink( $post ) ) + ( $names[ $id ]['ways'] ?? array() ) );
		}
	}
	$pages = array_map( static function ( $post ) { return array( 'title' => get_the_title( $post ), 'key' => 'post:' . $post->ID, 'ways' => array( '' => (string) get_permalink( $post ) ) ); }, $groups['page']['posts'] ?? array() );
	return array(
		'groups' => array_values( array_diff_key( $groups, array( 'movie' => 1, 'person' => 1, 'page' => 1 ) ) ),
		'names'  => array_filter( array( __( 'Films and people', 'lunara-film' ) => array_values( $names ), $groups['page']['label'] ?? '' => $pages ) ),
		'shown'  => count( array_merge( array(), ...array_column( $groups, 'posts' ) ) ),
		'total'  => $total,
		'before' => $before,
	);
}

/** @return string How many results the site found. */
function lunara_frames_results_say( $words, $results ) {
	if ( $results['before'] ) {
		/* translators: 1: place of the first result on the page, 2: place of the last one, 3: number of all results, 4: the words of the reader. */
		return sprintf( __( 'Results %1$s to %2$s of %3$s for “%4$s”.', 'lunara-film' ), number_format_i18n( $results['before'] + 1 ), number_format_i18n( $results['before'] + $results['shown'] ), number_format_i18n( $results['total'] ), $words );
	}
	if ( $results['total'] > $results['shown'] ) {
		/* translators: 1: number of results on the page, 2: number of all results, 3: the words of the reader. */
		return sprintf( __( 'The first %1$s of %2$s results for “%3$s”.', 'lunara-film' ), number_format_i18n( $results['shown'] ), number_format_i18n( $results['total'] ), $words );
	}
	$count = array_sum( array_map( 'count', array_merge( array_column( $results['groups'], 'posts' ), array_values( $results['names'] ) ) ) );
	/* translators: 1: number of results, 2: the words of the reader. */
	return sprintf( _n( '%1$s result for “%2$s”.', '%1$s results for “%2$s”.', $count, 'lunara-film' ), number_format_i18n( $count ), $words );
}

/** @return string The stills of all reviews and articles as strips, or one large still. Then each other result with its words. */
function lunara_frames_results_list( $results ) {
	$groups = array_map( static function ( $group ) { return array( $group['label'], array_map( 'lunara_frames_entry', $group['posts'] ) ); }, $results['groups'] );
	$stills = array_values( array_filter( array_merge( array(), ...array_column( $groups, 1 ) ), static function ( $entry ) { return '' !== $entry['still']; } ) );
	$strips = count( $stills ) > 3;
	$html   = $stills ? lunara_frames_ask_one( $stills[0] ) : '';
	if ( $strips ) { // The script takes the strips from the tiles. So the first one is a tile too, but nobody sees it.
		$html = '<div class="lunara-frames-ask-many">' . lunara_frames_strips( $stills[0] ) . '</div><div hidden>' . lunara_frames_tiles( array( $stills[0] ) ) . '</div>';
	}
	foreach ( $groups as list( $label, $entries ) ) {
		$entries = array_filter( $entries, static function ( $entry ) use ( $stills ) { return ! $stills || $entry['id'] !== $stills[0]['id']; } ); // It stands large above them.
		$html   .= $entries ? '<h2 class="lunara-frames-ask-also">' . esc_html( $label ) . '</h2>' . lunara_frames_tiles( $entries ) : '';
	}
	foreach ( $results['names'] as $label => $names ) {
		$html .= '<section data-lunara-site-studio-section="direct-matches"><h2 class="lunara-frames-ask-also">' . esc_html( $label ) . '</h2>' . lunara_frames_names( $names ) . '</section>';
	}
	return '<div class="lunara-frames-ask-found" data-lunara-site-studio-section="result-run"' . ( $strips ? lunara_frames_data( 'archive', array( 'pattern' => lunara_frames_pattern(), 'at' => '0' ) ) : '' ) . '>' . $html . lunara_frames_pages( false )
		. '<h2 class="lunara-frames-ask-also">' . esc_html__( 'Elsewhere on Lunara Film', 'lunara-film' ) . '</h2></div>'; // The doors follow.
}

/**
 * The field, and what the site found. Without a result, the script finds the film with the nearest name.
 *
 * @param string              $words   What the reader looked for, '' for a search that has not started.
 * @param string              $near    Cards of entries with a similar name, as search.php prints them.
 * @param array<string,mixed> $results lunara_frames_results().
 * @return string
 */
function lunara_render_frames_search( $words, $near = '', $results = array() ) {
	$own = function_exists( 'lunara_search_command_url' );
	$say = $results ? lunara_frames_results_say( $words, $results ) : ( '' !== $words ? sprintf( /* translators: %s: the words of the reader. */ __( 'Nothing for “%s”.', 'lunara-film' ), $words ) : '' );
	ob_start();
	lunara_frames_print_styles();
	?>
	<div id="primary" class="lunara-frames lunara-frames-search"<?php echo lunara_frames_data( 'search', lunara_frames_films_data() + array( 'others' => lunara_frames_file( 'others' ), 'words' => $words ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<h1 class="lunara-frames-unseen"><?php $results ? esc_html_e( 'Search Results', 'lunara-film' ) : esc_html_e( 'Search Lunara Film', 'lunara-film' ); ?></h1>
		<form role="search" method="get" class="lunara-frames-ask" data-lunara-site-studio-section="search-command" action="<?php echo esc_url( $own ? lunara_search_command_url() : home_url( '/' ) ); ?>">
			<label class="lunara-frames-unseen" for="lunara-frames-field"><?php esc_html_e( 'Search Lunara Film', 'lunara-film' ); ?></label>
			<input id="lunara-frames-field" type="search" name="<?php echo $own ? 'q' : 's'; ?>" value="<?php echo esc_attr( $words ); ?>" placeholder="<?php esc_attr_e( 'A film, a director, a year', 'lunara-film' ); ?>" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="search">
			<button type="submit" class="lunara-frames-ask-go"><?php esc_html_e( 'Search', 'lunara-film' ); ?></button>
		</form>
		<p class="lunara-frames-ask-say" role="status"><?php echo esc_html( $say ); ?></p>
		<?php echo $results ? lunara_frames_results_list( $results ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		<div class="lunara-frames-ask-stage" data-lunara-site-studio-section="recovery"<?php echo $results ? ' hidden' : ''; ?>></div>
		<?php if ( '' !== $near ) : ?>
			<section class="lunara-frames-ask-near">
				<h2><?php esc_html_e( 'Close names on the site', 'lunara-film' ); ?></h2>
				<div class="lunara-search-oscar-grid lunara-search-recovery-grid"><?php echo $near; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by search.php. ?></div>
			</section>
		<?php endif; ?>
		<?php echo lunara_frames_doors( array( 'journal', 'reviews', 'oscars' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
	</div>
	<?php
	lunara_frames_scripts( array( 'lunara-frames.js', 'lunara-frames-wall.js', 'lunara-years.js', 'lunara-search-near.js' ) );
	return (string) ob_get_clean();
}

/* ------------------------------------------------------------- Where they stand ---- */

/** @return string Which of these pages is shown: `byline`, `years`, `archive`, `facts`, `day` (the Oscars page), or ''. */
function lunara_frames_page() {
	if ( is_feed() || is_embed() ) {
		return '';
	}
	if ( is_post_type_archive( LUNARA_FACTS_TYPE ) || is_singular( LUNARA_FACTS_TYPE ) || is_tax( LUNARA_FACTS_KIND ) ) {
		return '' !== lunara_frames_file( 'facts' ) && ! ( is_singular() && ! isset( lunara_frames_list( 'facts' )[ get_queried_object_id() ] ) ) ? 'facts' : '';
	}
	if ( is_page( 'oscars' ) ) {
		return '' !== lunara_frames_file( 'facts' ) ? 'day' : '';
	}
	if ( ! lunara_frames_ready() ) {
		return '';
	}
	return is_author() ? 'byline' : ( is_tax( LUNARA_FRAMES_YEAR ) ? 'years' : ( is_category() || is_tag() || is_date() ? 'archive' : '' ) );
}

/**
 * The page is printed by stills.php. Without the files of inc/frames.php the old templates print it.
 *
 * @param string $template Path of a template.
 * @return string
 */
function lunara_frames_template( $template ) {
	return in_array( lunara_frames_page(), array( 'byline', 'years', 'archive', 'facts' ), true ) ? get_theme_file_path( 'stills.php' ) : $template;
}
add_filter( 'template_include', 'lunara_frames_template', 20 );

/**
 * All films of a year, and all facts, stand on one page. In the longer lists many reviews have the same second in
 * their date, and only their ID gives them an order that stays from page to page.
 *
 * @param WP_Query $query Query of the page.
 */
function lunara_frames_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || $query->is_feed() ) {
		return;
	}
	$by = $query->get( 'orderby' );
	if ( in_array( $by, array( 'date', 'modified' ), true ) && ( $query->is_author() || $query->is_category() || $query->is_tag() || $query->is_date() ) ) {
		$query->set( 'orderby', array_fill_keys( array( $by, 'ID' ), $query->get( 'order' ) ) );
	}
	if ( $query->is_tax( LUNARA_FRAMES_YEAR ) ? lunara_frames_ready() : ( ( $query->is_post_type_archive( LUNARA_FACTS_TYPE ) || $query->is_tax( LUNARA_FACTS_KIND ) ) && '' !== lunara_frames_file( 'facts' ) ) ) {
		$query->set( 'nopaging', true );
	}
}
add_action( 'pre_get_posts', 'lunara_frames_query', 13 );

/** The second page of such an old list leads to its one page. */
function lunara_frames_one_page() {
	if ( get_query_var( 'paged' ) > 1 && ( ( is_tax( LUNARA_FRAMES_YEAR ) && 'years' === lunara_frames_page() ) || ( ! is_singular() && 'facts' === lunara_frames_page() ) ) ) {
		$to = is_tax() ? get_term_link( get_queried_object() ) : get_post_type_archive_link( LUNARA_FACTS_TYPE );
		if ( is_string( $to ) && wp_safe_redirect( $to, 301 ) ) {
			exit;
		}
	}
}
add_action( 'template_redirect', 'lunara_frames_one_page', 9 );

/** Print the stylesheets after the theme's own rules for headings, links and pictures. */
function lunara_frames_print_styles() {
	lunara_print_cacheable_stylesheet( 'lunara-frames', 'assets/css/lunara-frames.css' );
	if ( ! in_array( lunara_frames_page(), array( 'facts', 'day' ), true ) ) {
		lunara_print_cacheable_stylesheet( 'lunara-frames-wall', 'assets/css/lunara-frames-wall.css' );
	}
}

/** The stylesheets, and the files that the script reads first. */
function lunara_frames_head() {
	$page = lunara_frames_page();
	if ( '' === $page ) {
		return;
	}
	lunara_frames_print_styles();
	if ( ( 'byline' === $page && ! is_paged() ) || 'years' === $page ) {
		printf( '<link rel="preload" as="image" href="%s">' . "\n" . '<link rel="preload" as="fetch" crossorigin href="%s">' . "\n", esc_url( lunara_frames_file( 'sheet' ) ), esc_url( lunara_frames_file( 'films' ) ) );
	}
}
add_action( 'wp_head', 'lunara_frames_head', 1011 );

/**
 * Ask for scripts. Each one waits for the one before it.
 *
 * @param string[] $files Names of files in assets/js/. They stand in full in the code: the build of the small CSS
 *                        files reads them there (tests/tools/route-css-words.cjs).
 */
function lunara_frames_scripts( $files ) {
	$needs = array( 'lunara-page-lifecycle' );
	foreach ( $files as $file ) {
		$script = lunara_resolve_theme_asset( 'assets/js/' . $file );
		$name   = basename( $file, '.js' );
		if ( ! empty( $script['uri'] ) ) {
			wp_enqueue_script( $name, $script['uri'], $needs, lunara_theme_asset_version( $script['path'] ), true );
			wp_script_add_data( $name, 'strategy', 'defer' );
			$needs = array( $name );
		}
	}
}

/** The scripts of a page. A search and an archive ask for theirs when they print. */
function lunara_frames_assets() {
	$scripts = array(
		'byline' => is_paged() ? array() : array( 'lunara-frames.js', 'lunara-frames-wall.js', 'lunara-byline.js' ),
		'years'  => array( 'lunara-frames.js', 'lunara-frames-wall.js', 'lunara-years.js' ),
		'facts'  => array( 'lunara-frames.js', 'lunara-facts.js' ),
		'day'    => array( 'lunara-frames.js', 'lunara-facts.js' ),
	);
	lunara_frames_scripts( $scripts[ lunara_frames_page() ] ?? array() );
}
add_action( 'wp_enqueue_scripts', 'lunara_frames_assets', 116 );

/** @return string What the page is about, for the tab, a search and a shared link. '' when WordPress says it well. */
function lunara_frames_title() {
	$page = lunara_frames_page();
	if ( 'years' === $page ) {
		/* translators: %s: year. */
		return sprintf( __( 'Reviews of films from %s', 'lunara-film' ), single_term_title( '', false ) );
	}
	return 'facts' === $page && is_singular() ? lunara_frames_list( 'facts' )[ get_queried_object_id() ]['title'] : '';
}

function lunara_frames_document_title( $parts ) {
	$title = lunara_frames_title();
	return '' !== $title ? array_merge( $parts, array( 'title' => $title ) ) : $parts;
}
add_filter( 'document_title_parts', 'lunara_frames_document_title', 20 );

/** @return array<string,mixed> The still that stands for the page: `still`, and `alt`. */
function lunara_frames_share_still() {
	$page = lunara_frames_page();
	if ( 'facts' === $page ) {
		$fact = is_singular() ? lunara_frames_list( 'facts' )[ get_queried_object_id() ] : lunara_oscar_fact_of_day();
		return $fact && $fact['cuts'] ? $fact['cuts'][0] + array( 'alt' => $fact['cuts'][0]['film'] ) : array();
	}
	if ( 'byline' === $page ) {
		$films = lunara_frames_films_by( (int) get_queried_object_id() );
		$film  = $films ? $films[ lunara_frames_tours( $films )['score'][0] ] : array();
	} else {
		$film = in_array( $page, array( 'years', 'archive' ), true ) ? lunara_frames_middle( array_map( 'lunara_frames_entry', lunara_get_loop_posts() ) ) : array();
	}
	return $film ? $film + array( 'alt' => $film['film'] ) : array();
}

/**
 * A page that somebody shares has a still.
 *
 * @param array<string,mixed> $tags Open Graph tags.
 * @return array<string,mixed>
 */
function lunara_frames_share_tags( $tags ) {
	$still   = is_array( $tags ) && 'day' !== lunara_frames_page() ? lunara_frames_share_still() : array();
	$address = $still ? ( '/' === $still['still'][0] ? 'https://image.tmdb.org/t/p/original' . $still['still'] : lunara_frames_address( $still['still'], 1600 ) ) : '';
	if ( ! empty( $still['whole'] ) ) { // A poster stands whole on black.
		$address = esc_url( add_query_arg( array( 'lb' => '1200,630', 'quality' => '86', 'ssl' => '1' ), lunara_image_cdn_source( $address ) ) );
	} elseif ( $still ) {
		$address = lunara_image_cdn_crop_url( $address, 1200, 630 );
	}
	if ( '' !== $address ) {
		$tags['og:image']          = html_entity_decode( $address, ENT_QUOTES, 'UTF-8' );
		$tags['og:image:width']    = 1200;
		$tags['og:image:height']   = 630;
		$tags['og:image:alt']      = $still['alt'];
		$tags['twitter:card']      = 'summary_large_image';
		$tags['twitter:image']     = $tags['og:image'];
		$tags['twitter:image:alt'] = $still['alt'];
	}
	if ( is_array( $tags ) && '' !== lunara_frames_title() ) {
		$tags['og:title']           = lunara_frames_title();
		$tags['twitter:text:title'] = $tags['og:title'];
	}
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_frames_share_tags', 20 );
