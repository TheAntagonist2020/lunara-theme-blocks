<?php
/**
 * The story so far (5.14.0): the articles that follow one person or one film, with the
 * reviews that belong to them, in the order of time.
 *
 * A headline that names somebody tells what its article is about. The people and the
 * films come from Live names (inc/live-names.php). After its list changes, a scheduled
 * event finds the stories and stores only IDs, so a page always prints the headline, the
 * date and the picture that an article has now. A reader's request never looks for one.
 *
 * An article ends with its story. The Journal page offers the longer ones by name, and
 * each has an address of its own: /journal/?story=christopher-nolan
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_STORIES_OPTION = 'lunara_journal_stories';
const LUNARA_STORIES_EVENT  = 'lunara_journal_stories_build';

/** Raise this when the stored stories, or the way to find them, change: they are then found again. */
const LUNARA_STORIES_FORMAT = 1;

/** The most parts of one story on a page. */
const LUNARA_STORIES_MOST = 8;

/** How many parts a story needs for its name on the Journal page, and how many names stand there before a tap. */
const LUNARA_STORIES_LONG  = 3;
const LUNARA_STORIES_NAMES = 12;

/* ------------------------------------------------------------- The build ---- */

/** @return array{0:string,1:string} Folder and URL of the files, or two empty texts. */
function lunara_stories_folder() {
	return array_map( static fn( $wall ) => '' === $wall ? '' : str_replace( '/lunara-wall', '/lunara-journal', $wall ), lunara_review_wall_folder() );
}

/** @return array{stories:array<string,array{0:string,1:int[],2:int[],3:int}>,of:array<int,string>,list:string}|array{} Empty before the first build. */
function lunara_stories_state() {
	$state = get_option( LUNARA_STORIES_OPTION );
	return is_array( $state ) && LUNARA_STORIES_FORMAT === ( $state['format'] ?? 0 ) ? $state : array();
}

/** Plan a build. Live names has its own build after each change of an article or a review, and this one follows. */
function lunara_stories_schedule() {
	if ( ! wp_next_scheduled( LUNARA_STORIES_EVENT ) ) {
		wp_schedule_single_event( time(), LUNARA_STORIES_EVENT );
	}
}
add_action( LUNARA_LIVE_NAMES_EVENT, 'lunara_stories_schedule', 20 );

/** The first build, and a new one after the format changed. */
function lunara_stories_ensure() {
	if ( ! lunara_stories_state() && lunara_live_names_state() ) {
		lunara_stories_schedule();
	}
}
add_action( 'init', 'lunara_stories_ensure', 113 );

/** Find the stories, and write what stands beside the list of all headlines. The scheduled event runs this. */
function lunara_stories_build() {
	$names = lunara_live_names_state();
	$list  = $names ? json_decode( (string) file_get_contents( lunara_live_names_folder()[0] . '/' . $names['list'] ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the uploads folder.
	if ( ! is_array( $list ) || empty( $list['articles'] ) ) {
		return; // The next list plans the next build.
	}
	$articles = lunara_headlines_newest( -1 );
	$before   = get_option( LUNARA_STORIES_OPTION );
	$after    = array( 'format' => LUNARA_STORIES_FORMAT ) + lunara_stories_find( $articles, lunara_review_wall_rows(), $list );
	$looks    = array();
	foreach ( array_merge( $articles, array_filter( array_map( 'get_post', array_unique( array_merge( ...array_column( $after['stories'], 2 ) ) ) ) ) ) as $post ) {
		$looks[ $post->ID ] = lunara_headline_picture( lunara_headline( $post ), 1, false );
	}
	foreach ( $after['stories'] as $slug => $story ) {
		$after['stories'][ $slug ][] = lunara_stories_face( array_merge( $story[1], $story[2] ), $looks );
	}
	list( $folder ) = lunara_stories_folder();
	$after['list']  = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_live_names_write( $folder, 'headlines', $looks ) : '';
	lunara_review_wall_retire( $folder, $before, $after );
	update_option( LUNARA_STORIES_OPTION, $after, false );
}
add_action( LUNARA_STORIES_EVENT, 'lunara_stories_build' );

/** @return int The part of a story whose picture stands for all of it: the newest one that has a picture. */
function lunara_stories_face( $ids, $looks ) {
	foreach ( $ids as $id ) {
		if ( false !== strpos( $looks[ $id ] ?? '', '<img' ) ) {
			return $id;
		}
	}
	return (int) $ids[0];
}

/** @return string The words of a headline, each between spaces, without the ending of "Nolan’s". */
function lunara_stories_words( $title ) {
	return ' ' . lunara_live_names_key( (string) preg_replace( "/[’'](?:s\b|(?!\p{L}))/u", '', $title ) ) . ' ';
}

/**
 * Whether a text names a film. One word has to stand alone, because "Michael" is a film and also a first name. And it
 * is a title when it stands inside a sentence with a capital, or when the text never has it without one.
 *
 * @param string $text  Plain text.
 * @param string $title Title without its article.
 * @return bool
 */
function lunara_stories_says( $text, $title ) {
	$film = preg_quote( $title, '/' );
	if ( strpos( $title, ' ' ) ) {
		return 1 === preg_match( "/(?<!\p{L}){$film}(?!\p{L})/u", $text );
	}
	$alone = "[\"“‘(]*{$film}(?![\p{L}-]|[’']\p{L}{2}| \p{Lu})";
	return 1 === preg_match( "/[\p{Ll}\d,;:—–] {$alone}/u", $text )
		|| ( preg_match_all( "/(?<!\p{L}){$alone}/u", $text ) > 1 && ! preg_match( '/(?<!\p{L})' . preg_quote( mb_strtolower( $title ), '/' ) . '(?!\p{L})/u', $text ) );
}

/**
 * The stories of the Journal.
 *
 * @param WP_Post[]                      $articles Published articles, newest first.
 * @param array<int,array<string,mixed>> $reviews  lunara_review_wall_rows(), newest first.
 * @param array<string,mixed>            $list     The list of Live names.
 * @return array{stories:array<string,array{0:string,1:int[],2:int[]}>,of:array<int,string>} Story => its name, its
 *         articles and its reviews, the newest first; and article => its story. The story with the newest article is first.
 */
function lunara_stories_find( $articles, $reviews, $list ) {
	$path  = static fn( $url ) => untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$heads = array();
	$texts = array();
	$days  = array();
	$at    = array();
	foreach ( $articles as $post ) {
		$title              = lunara_headline_words( $post->post_title );
		$heads[ $post->ID ] = lunara_stories_words( $title );
		$texts[ $post->ID ] = lunara_headline_text( $post );
		$days[ $post->ID ]  = strtotime( $post->post_date );

		$at[ $path( get_permalink( $post ) ) ] = $post->ID;
	}
	$told = static fn( $places ) => array_filter( array_map( static fn( $place ) => $at[ $path( $list['articles'][ $place ][1] ?? '' ) ] ?? 0, $places ) );
	// A review belongs to a story when its film came out in the days of the articles. The other films of a director have a page of their own.
	$of   = array_column( $reviews, 'id', 'url' );
	$fits = static function ( $places, $ids ) use ( $list, $of, $days ) {
		$year  = (int) gmdate( 'Y', min( array_intersect_key( $days, $ids ) ) );
		$films = array_filter( array_intersect_key( $list['reviews'], array_flip( $places ) ), static fn( $film ) => (int) $film[1] >= $year );
		return array_values( array_filter( array_map( static fn( $film ) => $of[ $film[3] ] ?? 0, $films ) ) );
	};

	$films = array(); // Words of the title => title, articles, places of its reviews.
	foreach ( $list['films'] as $film ) {
		$title = $film[0] ? $list['reviews'][ $film[0][0] ][0] : (string) ( $film[4] ?? '' );
		$short = (string) preg_replace( '/^(?:The|An?) /', '', $title );
		$words = trim( lunara_stories_words( $short ) );
		if ( strlen( $words ) < 4 ) {
			continue;
		}
		$names = $told( $film[2] ?? array() );
		$ids   = array_filter( array_keys( $heads ), static fn( $id ) => false !== strpos( $heads[ $id ], " {$words} " ) && ( in_array( $id, $names, true ) || lunara_stories_says( $texts[ $id ], $short ) ) );
		if ( $ids ) {
			$known           = $films[ $words ] ?? array( '', array(), array() );
			$films[ $words ] = array( strlen( $title ) > strlen( $known[0] ) ? $title : $known[0], $known[1] + array_combine( $ids, $ids ), array_merge( $known[2], $film[0] ) );
		}
	}

	$found = array();
	foreach ( $list['people'] as $name => $person ) {
		$name  = (string) $name;
		$full  = lunara_stories_words( $name );
		$last  = trim( lunara_stories_words( lunara_live_names_last_of( $name ) ) );
		$names = $told( $person[2] );
		$ids   = array();
		foreach ( $heads as $id => $head ) {
			// "Koreeda" is Kore-eda. A last name alone counts when the article has the whole name.
			if ( false !== strpos( $head, $full ) || ( '' !== $last && in_array( $id, $names, true ) && ( false !== strpos( $head, " {$last} " ) || false !== strpos( $head, ' ' . str_replace( ' ', '', $last ) . ' ' ) ) ) ) {
				$ids[ $id ] = $id;
			}
		}
		if ( ! $ids ) {
			continue;
		}
		$own = $fits( $person[0], $ids );
		// The articles about a film belong to the story of its director too.
		foreach ( $films as $film ) {
			$ids += array_intersect( $fits( $film[2], $film[1] ), $own ) ? $film[1] : array();
		}
		$found[] = array( $name, $ids, $own, 0 );
	}
	foreach ( $films as $film ) {
		$found[] = array( $film[0], $film[1], $fits( $film[2], $film[1] ), 1 );
	}

	// Newest first, as the articles came.
	return lunara_stories_choose( array_map( static fn( $story ) => array( $story[0], array_values( array_intersect( array_keys( $heads ), $story[1] ) ), $story[2], $story[3] ), $found ), $heads );
}

/**
 * Keep the stories that have more than one part, and no story twice.
 *
 * @param array<int,array{0:string,1:int[],2:int[],3:int}> $found Name, articles, reviews, and 1 for a film.
 * @param array<int,string>                                $heads Words of each headline.
 * @return array{stories:array<string,array{0:string,1:int[],2:int[]}>,of:array<int,string>}
 */
function lunara_stories_choose( $found, $heads ) {
	$found = array_filter( $found, static fn( $story ) => count( $story[1] ) + count( $story[2] ) > 1 );
	// The longest first. With the same articles, a film is more exact than a person, and the first name in the headline is the one.
	$first = static fn( $story ) => (int) strpos( $heads[ $story[1][0] ], trim( lunara_stories_words( lunara_live_names_last_of( $story[0] ) ?: $story[0] ) ) );
	usort( $found, static fn( $a, $b ) => array( count( $b[1] ), $b[3], $first( $a ) ) <=> array( count( $a[1] ), $a[3], $first( $b ) ) );
	$kept = array();
	foreach ( $found as $story ) {
		foreach ( $kept as $longer ) {
			if ( ! array_diff( $story[1], $longer[1] ) && ! array_diff( $story[2], $longer[2] ) ) {
				continue 2;
			}
		}
		$kept[] = $story;
	}
	$order = array_flip( array_keys( $heads ) );
	usort( $kept, static fn( $a, $b ) => $order[ $a[1][0] ] <=> $order[ $b[1][0] ] );

	$stories = array();
	$of      = array();
	foreach ( $kept as list( $name, $ids, $reviews, $is_film ) ) {
		$slug             = sanitize_title( $name );
		$stories[ $slug ] = array( $name, $ids, $reviews );
		foreach ( $ids as $id ) {
			// An article about a film and its director belongs to the film.
			$rank = array( $is_film, count( $ids ) );
			if ( ! isset( $of[ $id ] ) || $rank > $of[ $id ][0] ) {
				$of[ $id ] = array( $rank, $slug );
			}
		}
	}
	return array(
		'stories' => $stories,
		'of'      => array_map( static fn( $one ) => $one[1], $of ),
	);
}

/* ------------------------------------------------------------- On a page ---- */

/** @return string The story that an address asks for, /journal/?story=christopher-nolan, or ''. */
function lunara_stories_asked() {
	$slug = is_post_type_archive( 'journal' ) && ! is_paged() ? sanitize_title( wp_unslash( (string) ( $_GET['story'] ?? '' ) ) ) : ''; // phpcs:ignore WordPress.Security -- a public address, and only a known story counts.
	return isset( lunara_stories_state()['stories'][ $slug ] ) ? $slug : '';
}

/** @return string The address of a story. */
function lunara_stories_url( $slug ) {
	return add_query_arg( 'story', $slug, (string) get_post_type_archive_link( 'journal' ) );
}

/**
 * The parts of a story in the order of time.
 *
 * @param string $slug Story.
 * @param int    $here The article that the reader has open, or 0. It is always one of the parts.
 * @return WP_Post[] Published articles and reviews, LUNARA_STORIES_MOST at most. Empty for a story of one part.
 */
function lunara_stories_parts( $slug, $here = 0 ) {
	list( , $articles, $reviews ) = lunara_stories_state()['stories'][ $slug ] ?? array( '', array(), array() );

	$most  = LUNARA_STORIES_MOST - ( $here ? 1 : 0 );
	$ids   = array_slice( array_merge( array_diff( $articles, array( $here ) ), $reviews ), 0, $most );
	$posts = array_filter( array_map( 'get_post', $here ? array_merge( $ids, array( $here ) ) : $ids ), static fn( $post ) => $post instanceof WP_Post && 'publish' === $post->post_status && '' === $post->post_password );
	usort( $posts, static fn( $a, $b ) => strcmp( $a->post_date, $b->post_date ) );
	return count( $posts ) > 1 ? $posts : array();
}

/**
 * The names of the longer stories, the one with the newest article first.
 *
 * @param string $here The story that the page shows, or ''.
 * @return string
 */
function lunara_stories_names( $here ) {
	$names = array();
	foreach ( lunara_stories_state()['stories'] ?? array() as $slug => list( $name, $articles, $reviews, $face ) ) {
		$parts = count( $articles ) + count( $reviews );
		if ( $parts >= LUNARA_STORIES_LONG && $slug !== $here ) {
			$names[] = '<li><a href="' . esc_url( lunara_stories_url( $slug ) ) . '" data-look="' . (int) $face . '">' . esc_html( $name ) . ' <span>' . esc_html( number_format_i18n( $parts ) ) . '</span></a></li>';
		}
	}
	if ( ! $names ) {
		return '';
	}
	$list  = static fn( $some ) => '<ul class="lunara-index-names" role="list">' . implode( '', $some ) . '</ul>';
	$older = array_splice( $names, LUNARA_STORIES_NAMES );
	return '<h2 class="lunara-headlines-title">' . esc_html( '' === $here ? __( 'Follow a story', 'lunara-film' ) : __( 'Follow another story', 'lunara-film' ) ) . '</h2>' . $list( $names )
		. ( $older ? '<details class="lunara-index-older"><summary>' . esc_html__( 'Older stories', 'lunara-film' ) . '</summary>' . $list( $older ) . '</details>' : '' );
}

/**
 * The Journal page: its newest articles, or the story that the address asks for. The names of the stories and every
 * headline follow.
 *
 * @param WP_Post[] $posts Newest articles.
 * @return string
 */
function lunara_render_journal_page( $posts ) {
	$slug  = lunara_stories_asked();
	$group = '' === $slug ? array( 'posts' => $posts ) : array(
		'title'  => lunara_stories_state()['stories'][ $slug ][0],
		'tag'    => 'h1',
		'posts'  => lunara_stories_parts( $slug ),
		'thread' => true,
	);
	return lunara_render_headlines(
		array(
			'groups' => array( $group ),
			'first'  => true,
			'class'  => 'is-page',
			'slot'   => 'grid',
		)
	) . lunara_render_headlines_index( $slug );
}

/** @return array<string,string> The title of the page of a story. */
function lunara_stories_document_title( $parts ) {
	$slug = lunara_stories_asked();
	return '' === $slug ? $parts : array_merge( $parts, array( 'title' => lunara_stories_state()['stories'][ $slug ][0] . ' – ' . __( 'Journal', 'lunara-film' ) ) );
}
add_filter( 'document_title_parts', 'lunara_stories_document_title', 20 );

/**
 * The end of an article: the story that it belongs to, and what to read next.
 *
 * @param WP_Post $post Article.
 * @return string
 */
function lunara_render_journal_end( $post ) {
	$slug  = lunara_stories_state()['of'][ $post->ID ] ?? '';
	$story = '' !== $slug ? lunara_stories_parts( $slug, $post->ID ) : array();
	$known = array_merge( array( $post->ID ), wp_list_pluck( $story, 'ID' ) );
	// After a new article the next one is the one before it. Who finds an old article wants to know what is new.
	$next  = array_slice( array_filter( lunara_headlines_newest( 40 ), static fn( $one ) => ! in_array( $one->ID, $known, true ) ), 0 );
	$older = array_values( array_filter( $next, static fn( $one ) => $one->post_date < $post->post_date ) );

	return lunara_render_headlines(
		array(
			'class'  => 'is-end',
			'groups' => array(
				array(
					'title'  => __( 'The story so far', 'lunara-film' ),
					'posts'  => $story,
					'thread' => true,
					'here'   => $post->ID,
				),
				array(
					'title' => __( 'Keep reading', 'lunara-film' ),
					'posts' => array_slice( count( $older ) > 2 ? $older : $next, 0, 3 ),
					'link'  => array( __( 'Open the Journal', 'lunara-film' ), (string) get_post_type_archive_link( 'journal' ) ),
				),
			),
		)
	);
}
