<?php
/**
 * Draw your line (5.6.0): a reader scores the films of one director with one
 * movement of the hand, and then sees the scores of the site on the same chart.
 *
 * The films come from the list that the Review Wall has built, so this has no
 * build and no files of its own; before the first build of the Wall it is
 * absent. The section prints the films as a chart: each poster stands as high
 * as its score. That is what shows without JavaScript and in the editors. The
 * script (assets/js/lunara-draw-line.js) reads the films from that chart, hides
 * it, and puts an empty one in its place for the reader to draw on.
 *
 * It opens the page of each director with enough films, a review leads there
 * from its end, and it is a block for any page. What a reader draws stays on
 * the reader's device; a shared link carries it in the part of the address that
 * a browser sends to no server.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_DRAW_LINE_BLOCK = 'lunara/draw-your-line';

/** Two films make no line. */
const LUNARA_DRAW_LINE_LEAST = 3;

/** ----------------------------------------------------------- The films ---- */

/**
 * Every film that has a review with a score and a year. The newest review of a
 * film speaks for it.
 *
 * @return array<string,array<string,mixed>> By film, the newest review first. `at` is higher for an older review.
 */
function lunara_draw_line_films() {
	static $read    = array();
	$state          = lunara_review_wall_state();
	list( $folder ) = lunara_review_wall_folder();
	if ( ! $state || '' === $folder ) {
		return array();
	}
	if ( ! isset( $read[ $state['list'] ] ) ) {
		$file  = $folder . '/' . $state['list'];
		$list  = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme's own build.
		$films = array();
		foreach ( is_array( $list ) && isset( $list['reviews'] ) ? $list['reviews'] : array() as $at => $row ) {
			list( $film, $take, $year, $director, $score, $url, $key, $poster ) = $row;
			if ( $year && $score && ! isset( $films[ $key ] ) ) {
				$films[ $key ] = compact( 'film', 'take', 'year', 'director', 'score', 'url', 'poster', 'at' );
			}
		}
		$read[ $state['list'] ] = $films;
	}
	return $read[ $state['list'] ];
}

/** @return array<string,array<string,array<string,mixed>>> The films of each director with enough of them, by the name on the reviews. The director of the newest review comes first. */
function lunara_draw_line_directors() {
	$lines = array();
	foreach ( lunara_draw_line_films() as $key => $film ) {
		if ( '' !== $film['director'] ) {
			$lines[ $film['director'] ][ $key ] = $film;
		}
	}
	return array_filter( $lines, static function ( $films ) { return count( $films ) >= LUNARA_DRAW_LINE_LEAST; } );
}

/** @return string "Joel Coen, Ethan Coen" on a review is "Joel Coen and Ethan Coen" in a sentence. */
function lunara_draw_line_name( $director ) {
	/* translators: between the last two names of a list. */
	return preg_replace( '/,\s*(?=[^,]+$)/u', ' ' . __( 'and', 'lunara-film' ) . ' ', $director );
}

/**
 * Films that belong together without one director. Each name stands for every
 * title that starts with it, so a new film joins with its review.
 *
 * @return array<string,array{0:string,1:string}> Key => name and films.
 */
function lunara_draw_line_sets() {
	return array(
		'marvel' => array(
			'Marvel',
			"Ant-Man\nAvengers\nBlack Panther\nBlack Widow\nCaptain America\nCaptain Marvel\nDeadpool & Wolverine\nDoctor Strange\nEternals\nFantastic Four: First Steps\nGuardians of the Galaxy\nIncredible Hulk\nIron Man\nMarvels\nShang-Chi\nSpider-Man: Brand New Day\nSpider-Man: Far From Home\nSpider-Man: Homecoming\nSpider-Man: No Way Home\nThor\nThunderbolts",
		),
	);
}

/**
 * The films with these names, one name on each line: "Thor" is every film whose
 * title starts with that word, "Thor (2011)" is one film.
 *
 * @param string $text Lines.
 * @return array{0:array<string,array<string,mixed>>,1:string[]} The films, and the lines without one.
 */
function lunara_draw_line_named( $text ) {
	$plain   = static function ( $words ) {
		$words = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', strtolower( remove_accents( html_entity_decode( $words, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) ) );
		return preg_replace( '/^(?:the|an?) (?=.)/', '', $words );
	};
	$found   = array();
	$missing = array();
	foreach ( preg_split( '/\R+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
		$year  = preg_match( '/^(.+?)\s*\((\d{4})\)\s*$/u', $line, $match ) ? (int) $match[2] : 0;
		$want  = $plain( $year ? $match[1] : $line );
		$match = '' === $want ? array() : array_filter(
			lunara_draw_line_films(),
			static function ( $film ) use ( $plain, $want, $year ) {
				$title = $plain( $film['film'] );
				return $year ? $title === $want && $year === $film['year'] : 0 === strpos( $title . ' ', $want . ' ' );
			}
		);
		if ( '' !== $want && ! $match ) {
			$missing[] = trim( $line );
		}
		$found += $match;
	}
	return array( $found, $missing );
}

/**
 * The pages of the directors with a line.
 *
 * @param string[] $directors Names on the reviews.
 * @return array<string,array{0:string,1:string}> Name => slug and address.
 */
function lunara_draw_line_pages( $directors ) {
	$terms = $directors ? get_terms( array( 'taxonomy' => 'lunara_director', 'name' => $directors, 'hide_empty' => true ) ) : array();
	$pages = array();
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$url = get_term_link( $term );
		if ( is_string( $url ) ) {
			$pages[ html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ] = array( $term->slug, $url );
		}
	}
	return $pages;
}

/** ----------------------------------------------------------- The section ---- */

/**
 * Print the section.
 *
 * @param array<string,mixed> $args {
 *     @type array  $films    The films, by film.
 *     @type string $director The director on their reviews, when they have one director.
 *     @type string $name     What the films have in common, when they have not.
 *     @type string $key      Under which name the browser keeps the line, when they have not.
 *     @type string $title    Heading.
 *     @type string $copy     Introduction.
 *     @type string $class    More classes for the section.
 *     @type int    $order    Its place on a page that orders its sections.
 * }
 * @return string '' with fewer films than make a line.
 */
function lunara_render_draw_line( $args ) {
	$films = $args['films'];
	$count = count( $films );
	if ( $count < LUNARA_DRAW_LINE_LEAST ) {
		return '';
	}
	uasort( $films, static function ( $a, $b ) { return array( $a['year'], $b['at'] ) <=> array( $b['year'], $a['at'] ); } );

	// A shared line names the films by the age of their reviews, so a new review changes no older line.
	$ages = array_column( $films, 'at' );
	rsort( $ages );
	$ages = array_flip( $ages );

	$director = isset( $args['director'] ) ? $args['director'] : '';
	$name     = '' !== $director ? lunara_draw_line_name( $director ) : ( isset( $args['name'] ) ? $args['name'] : '' );
	$lines    = lunara_draw_line_directors();
	$pages    = lunara_draw_line_pages( array_keys( $lines ) );
	$page     = isset( $pages[ $director ] ) ? $pages[ $director ] : array( ! empty( $args['key'] ) ? $args['key'] : sanitize_title( $name ? $name : 'films' ), (string) get_permalink() );
	$title    = ! empty( $args['title'] ) ? $args['title'] : __( 'Draw your line', 'lunara-film' );
	if ( ! empty( $args['copy'] ) ) {
		$copy = $args['copy'];
	} elseif ( '' !== $director ) {
		/* translators: 1: number of films, 2: director. */
		$copy = sprintf( __( 'Score %1$s films by %2$s in one go. Then see the line of Lunara Film.', 'lunara-film' ), number_format_i18n( $count ), $name );
	} else {
		/* translators: %s: number of films. */
		$copy = sprintf( __( 'Score these %s films in one go. Then see the line of Lunara Film.', 'lunara-film' ), number_format_i18n( $count ) );
	}

	// The other lines, those with the most films first.
	unset( $lines[ $director ] );
	$lines = array_intersect_key( $lines, $pages );
	uasort( $lines, static function ( $a, $b ) { return count( $b ) <=> count( $a ); } );

	$id = wp_unique_id( 'lunara-draw-line-' );
	ob_start();
	?>
	<section class="lunara-home-section lunara-draw-line<?php echo ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : ''; ?>" id="draw-your-line"<?php echo isset( $args['order'] ) ? ' style="order:' . (int) $args['order'] . ' !important;"' : ''; ?> data-lunara-draw-line="<?php echo esc_attr( $page[0] ); ?>" data-name="<?php echo esc_attr( $name ); ?>" data-page="<?php echo esc_url( $page[1] ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<div class="lunara-draw-line-inner">
			<header class="lunara-draw-line-head">
				<h2 class="lunara-draw-line-title" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2>
				<p class="lunara-draw-line-copy"><?php echo esc_html( $copy ); ?></p>
			</header>
			<div class="lunara-draw-line-stage">
				<canvas class="lunara-draw-line-canvas" aria-hidden="true"></canvas>
				<p class="lunara-draw-line-hint"><?php esc_html_e( 'Draw from left to right', 'lunara-film' ); ?></p>
			</div>
			<div class="lunara-draw-line-card">
				<h3 class="lunara-draw-line-film"><span></span> <small></small></h3>
				<div class="lunara-draw-line-score">
					<button type="button" class="lunara-draw-line-step" data-step="-1" aria-label="<?php esc_attr_e( 'Previous film', 'lunara-film' ); ?>"></button>
					<div class="lunara-draw-line-marks">
						<input class="lunara-draw-line-range" type="range" min="0" max="5" step="0.5" value="0">
						<p class="lunara-draw-line-mine"><span class="lunara-draw-line-who"><?php esc_html_e( 'You', 'lunara-film' ); ?></span> <span class="lunara-draw-line-stars"></span></p>
						<p class="lunara-draw-line-theirs"><span class="lunara-draw-line-who"><?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></span> <span class="lunara-draw-line-stars"></span></p>
					</div>
					<button type="button" class="lunara-draw-line-step" data-step="1" aria-label="<?php esc_attr_e( 'Next film', 'lunara-film' ); ?>"></button>
				</div>
			</div>
			<div class="lunara-draw-line-end">
				<p class="lunara-draw-line-count"></p>
				<p class="lunara-draw-line-say"></p>
				<p class="lunara-draw-line-spoken lunara-screen-reader-text" role="status"></p>
				<button type="button" class="lunara-draw-line-button lunara-draw-line-show" disabled><?php esc_html_e( 'Show the line of Lunara Film', 'lunara-film' ); ?></button>
				<div class="lunara-draw-line-result" hidden>
					<p class="lunara-draw-line-take"></p>
					<a class="lunara-draw-line-button lunara-draw-line-read" href="<?php echo esc_url( reset( $films )['url'] ); ?>"><span><?php esc_html_e( 'Read the review', 'lunara-film' ); ?></span></a>
					<button type="button" class="lunara-draw-line-button lunara-draw-line-share"><?php esc_html_e( 'Share your line', 'lunara-film' ); ?></button>
					<button type="button" class="lunara-draw-line-button lunara-draw-line-again"><?php esc_html_e( 'Draw again', 'lunara-film' ); ?></button>
				</div>
			</div>
			<details class="lunara-draw-line-list" open>
				<summary><?php esc_html_e( 'All scores as a list', 'lunara-film' ); ?></summary>
				<ol class="lunara-draw-line-films" role="list">
					<?php foreach ( $films as $key => $film ) : ?>
						<li data-film="<?php echo esc_attr( $key ); ?>" data-year="<?php echo (int) $film['year']; ?>" data-score="<?php echo esc_attr( (string) $film['score'] ); ?>" data-age="<?php echo (int) $ages[ $film['at'] ]; ?>" data-take="<?php echo esc_attr( $film['take'] ); ?>" data-poster="<?php echo esc_attr( $film['poster'] ); ?>" style="--score:<?php echo esc_attr( (string) $film['score'] ); ?>">
							<a href="<?php echo esc_url( $film['url'] ); ?>">
								<?php if ( '' !== $film['poster'] ) : ?>
									<img src="<?php echo esc_url( lunara_draw_line_poster( $film['poster'], 185 ) ); ?>" alt="" width="185" height="278" loading="lazy" decoding="async">
								<?php endif; ?>
								<span class="lunara-draw-line-name"><?php echo esc_html( $film['film'] ); ?></span>
								<span class="lunara-draw-line-year"><?php echo (int) $film['year']; ?></span>
								<?php echo wp_kses_post( lunara_render_stars( $film['score'] ) ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</details>
			<?php if ( $lines ) : ?>
				<nav class="lunara-draw-line-more" aria-label="<?php esc_attr_e( 'More lines to draw', 'lunara-film' ); ?>">
					<h3><?php esc_html_e( 'More lines to draw', 'lunara-film' ); ?></h3>
					<ul role="list">
						<?php foreach ( $lines as $other => $theirs ) : ?>
							<li>
								<a href="<?php echo esc_url( $pages[ $other ][1] ); ?>#draw-your-line" data-line="<?php echo esc_attr( $pages[ $other ][0] ); ?>">
									<span><?php echo esc_html( lunara_draw_line_name( $other ) ); ?></span>
									<?php /* translators: %s: number of films. */ ?>
									<small><?php echo esc_html( sprintf( _n( '%s film', '%s films', count( $theirs ), 'lunara-film' ), number_format_i18n( count( $theirs ) ) ) ); ?></small>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	</section>
	<?php
	lunara_draw_line_assets();
	return (string) ob_get_clean();
}

/** @return string The address of a poster near a width. The list of the Wall has the path of a TMDB poster, or an address of the image CDN. */
function lunara_draw_line_poster( $poster, $width ) {
	return 0 === strpos( $poster, '/' )
		? 'https://image.tmdb.org/t/p/w' . $width . $poster
		: preg_replace( '/resize=\d+%2C\d+/', 'resize=' . $width . '%2C' . round( $width * 1.5 ), $poster );
}

/** ----------------------------------------------------- Where it stands ---- */

/**
 * The section as a block, on any page.
 *
 * Without a choice it is the director of the newest review who has more than
 * the least number of films, so the block changes when a review comes out.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_draw_line( $attrs = array() ) {
	$args  = array( 'title' => lunara_section_text( $attrs, 'title' ), 'copy' => lunara_section_text( $attrs, 'copy' ) );
	$names = lunara_section_text( $attrs, 'films' );
	$whose = lunara_section_text( $attrs, 'whose' );
	$sets  = lunara_draw_line_sets();
	if ( '' !== $names ) {
		$args['name']                    = is_front_page() ? '' : wp_strip_all_tags( get_the_title() );
		list( $args['films'], $missing ) = lunara_draw_line_named( $names );
		$section                         = lunara_render_draw_line( $args );
		$notes                           = array();
		if ( '' === $section ) {
			$notes[] = __( 'A line needs 3 films that have a review with a score.', 'lunara-film' );
		}
		if ( $missing ) {
			/* translators: %s: names of films. */
			$notes[] = sprintf( __( 'No review with a score starts with %s.', 'lunara-film' ), implode( ', ', $missing ) );
		}
		if ( $notes && defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ) ) { // The preview in the editor, never the page.
			$section .= '<p class="lunara-draw-line-missing">' . esc_html( __( 'Only you see this:', 'lunara-film' ) . ' ' . implode( ' ', $notes ) ) . '</p>';
		}
		return $section;
	}
	if ( isset( $sets[ $whose ] ) ) {
		return lunara_render_draw_line( array( 'films' => lunara_draw_line_named( $sets[ $whose ][1] )[0], 'name' => $sets[ $whose ][0], 'key' => $whose ) + $args );
	}

	$lines    = lunara_draw_line_directors();
	$director = $whose;
	if ( ! isset( $lines[ $director ] ) ) {
		$long     = array_filter( $lines, static function ( $films ) { return count( $films ) > LUNARA_DRAW_LINE_LEAST; } );
		$director = (string) key( $long ? $long : $lines );
	}
	return $lines ? lunara_render_draw_line( array( 'films' => $lines[ $director ], 'director' => $director ) + $args ) : '';
}

/** @return array<string,string> The lines that the block offers in the editor. */
function lunara_draw_line_choices() {
	$choices = array( '' => __( 'The director of your newest review', 'lunara-film' ) );
	$lines   = array();
	foreach ( lunara_draw_line_sets() as $key => $set ) {
		$lines[ $key ] = array( $set[0], count( lunara_draw_line_named( $set[1] )[0] ) );
	}
	foreach ( lunara_draw_line_directors() as $director => $films ) {
		$lines[ $director ] = array( lunara_draw_line_name( $director ), count( $films ) );
	}
	asort( $lines );
	foreach ( $lines as $key => $line ) {
		/* translators: 1: director, or what the films have in common, 2: number of films. */
		$choices[ $key ] = sprintf( __( '%1$s (%2$s films)', 'lunara-film' ), $line[0], number_format_i18n( $line[1] ) );
	}
	return $choices;
}

/**
 * The director whose page this is, when the section opens it: page 1 of the
 * archive, in its own order.
 *
 * @return string '' when it does not.
 */
function lunara_draw_line_director() {
	$term = is_tax( 'lunara_director' ) && ! is_paged() && 'release_desc' === lunara_get_review_archive_sort() ? get_queried_object() : null;
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$name = html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return isset( lunara_draw_line_directors()[ $name ] ) ? $name : '';
}

/**
 * The section at the top of a director's page.
 *
 * @param int $order Its place among the sections of the page.
 * @return string
 */
function lunara_render_director_line( $order ) {
	$director = lunara_draw_line_director();
	return '' === $director ? '' : lunara_render_draw_line(
		array(
			'films'    => lunara_draw_line_directors()[ $director ],
			'director' => $director,
			'class'    => 'lunara-review-archive-slot-line',
			'order'    => $order,
		)
	);
}

/**
 * The way from the end of a review to the line of its director.
 *
 * @param int $review_id Review.
 * @return string '' when the director has no line.
 */
function lunara_render_draw_line_door( $review_id ) {
	$lines = lunara_draw_line_directors();
	$film  = $lines ? lunara_review_wall_row( get_post( $review_id ) ) : array();
	$name  = $film ? $film['director'] : '';
	$page  = isset( $lines[ $name ] ) ? lunara_draw_line_pages( array( $name ) ) : array();
	if ( ! isset( $page[ $name ] ) ) {
		return '';
	}

	ob_start();
	?>
	<a class="lunara-review-line" href="<?php echo esc_url( $page[ $name ][1] ); ?>#draw-your-line">
		<svg class="lunara-review-line-art" viewBox="0 0 132 52" aria-hidden="true" focusable="false"><path pathLength="1" d="M6 36C22 36 22 14 38 14s16 10 28 10 16-14 28-14 16 26 32 26"/><circle cx="6" cy="36" r="4"/><circle cx="38" cy="14" r="4"/><circle cx="66" cy="24" r="4"/><circle cx="94" cy="10" r="4"/><circle cx="126" cy="36" r="4"/></svg>
		<span class="lunara-review-line-title"><?php esc_html_e( 'Draw your line', 'lunara-film' ); ?></span>
		<?php /* translators: 1: number of films, 2: director. */ ?>
		<span class="lunara-review-line-copy"><?php echo esc_html( sprintf( __( 'Score %1$s films by %2$s in one go. Then see the line of Lunara Film.', 'lunara-film' ), number_format_i18n( count( $lines[ $name ] ) ), lunara_draw_line_name( $name ) ) ); ?></span>
	</a>
	<?php
	return (string) ob_get_clean();
}

/** The stylesheet and the script. A section in a template or a widget asks for them when it prints. */
function lunara_draw_line_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-draw-line.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-draw-line', 'done' ) ) {
		wp_enqueue_style( 'lunara-draw-line', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-draw-line.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-draw-line', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-draw-line', 'strategy', 'defer' );
	}
}

/** Print the stylesheet after the theme's own rules for sections, headings and links. */
function lunara_draw_line_head() {
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	if ( ( $post instanceof WP_Post && has_block( LUNARA_DRAW_LINE_BLOCK, $post ) ) || '' !== lunara_draw_line_director() ) {
		lunara_print_cacheable_stylesheet( 'lunara-draw-line', 'assets/css/lunara-draw-line.css' );
	}
}
add_action( 'wp_head', 'lunara_draw_line_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the section yet. */
function lunara_draw_line_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-draw-line.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-draw-line', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_draw_line_editor_style', 41 );

/**
 * What a shared line looks like in a post or a message: the page of a director
 * asks for a line, and shows a film of that director.
 *
 * @param array<string,string> $tags Open Graph tags of Jetpack.
 * @return array<string,string>
 */
function lunara_draw_line_share_tags( $tags ) {
	$director = lunara_draw_line_director();
	if ( '' === $director ) {
		return $tags;
	}
	$films = lunara_draw_line_directors()[ $director ];
	/* translators: %s: director. */
	$tags['og:title']       = sprintf( __( 'Draw your line: %s', 'lunara-film' ), lunara_draw_line_name( $director ) );
	/* translators: %s: number of films. */
	$tags['og:description'] = sprintf( __( 'Score %s films in one go. Then see how close you are to Lunara Film.', 'lunara-film' ), number_format_i18n( count( $films ) ) );
	return $tags;
}
add_filter( 'jetpack_open_graph_tags', 'lunara_draw_line_share_tags', 20 );
