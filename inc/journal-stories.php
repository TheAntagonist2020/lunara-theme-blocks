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
 * An older article without a picture gets one to show: the one that an editor chose for it
 * (inc/journal-pictures.php), else the first large one in its text, a still of the film that
 * its headline names, or a portrait of the person.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_STORIES_OPTION = 'lunara_journal_stories';
const LUNARA_STORIES_BUILT  = 'lunara_journal_stories_built'; // Small, because every request reads it.
const LUNARA_STORIES_EVENT  = 'lunara_journal_stories_build';

/** Raise this when the stored stories, or the way to find them, change: they are then found again. */
const LUNARA_STORIES_FORMAT = 7;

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

/** @return array{stories:array<string,array{0:string,1:int[],2:int[],3:int}>,of:array<int,string>,pictures:array<int,array<int,mixed>>,list:string}|array{} Empty before the first build. */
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

/** The first build, and a new one after the format changed. After one that did not come to its end, the next try is a day later. */
function lunara_stories_ensure() {
	list( $format, $began ) = get_option( LUNARA_STORIES_BUILT, array( 0, 0 ) );
	if ( LUNARA_STORIES_FORMAT !== $format && $began < time() - DAY_IN_SECONDS && lunara_live_names_state() ) {
		lunara_stories_schedule();
	}
}
add_action( 'init', 'lunara_stories_ensure', 113 );

/** Find the stories, and write what stands beside the list of all headlines. The scheduled event runs this. */
function lunara_stories_build() {
	update_option( LUNARA_STORIES_BUILT, array( 0, time() ), true );
	$names = lunara_live_names_state();
	$file  = $names ? lunara_live_names_folder()[0] . '/' . $names['list'] : '';
	$list  = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the uploads folder.
	if ( ! is_array( $list ) || empty( $list['articles'] ) ) {
		return; // The next list plans the next build.
	}
	$articles = lunara_headlines_newest( -1 );
	$before   = get_option( LUNARA_STORIES_OPTION );
	$after    = array( 'format' => LUNARA_STORIES_FORMAT ) + lunara_stories_find( $articles, lunara_review_wall_rows(), $list );
	$chosen   = require __DIR__ . '/journal-pictures.php';
	$looks    = array();
	$shown    = array(); // Article => the film or the person on its picture, where that is not the one of every story about it.

	$after['pictures'] = array();
	foreach ( $articles as $post ) {
		if ( lunara_headline_upload( $post->ID ) ) {
			continue;
		}
		$named   = $after['names'][ $post->ID ] ?? array();
		$picture = $chosen[ $post->ID ] ?? lunara_stories_find_picture( $post, $named, $list['faces'] ?? array() );
		if ( ! $picture ) {
			continue;
		}
		$after['pictures'][ $post->ID ] = $picture;
		if ( isset( $chosen[ $post->ID ] ) ) {
			$named = 'film' === $picture[4] ? array() : array( 'face', 0, $picture[3] ); // Somebody saw that the film belongs to the headline. `other` belongs to nobody in it.
		}
		if ( $named && 'text' !== $picture[4] ) {
			$shown[ $post->ID ] = $named;
		}
	}
	unset( $after['names'] );
	foreach ( $after['stories'] as $slug => $story ) {
		$after['stories'][ $slug ][] = $story[1][0]; // Until the pictures are known.
	}
	$after['list'] = is_array( $before ) ? $before['list'] ?? '' : '';
	update_option( LUNARA_STORIES_OPTION, $after, false ); // The headlines below ask for their pictures.
	foreach ( array_merge( $articles, array_filter( array_map( 'get_post', array_unique( array_merge( ...array_column( $after['stories'], 2 ) ) ) ) ) ) as $post ) {
		$looks[ $post->ID ] = lunara_headline_picture( lunara_headline( $post ), 1, false );
	}
	foreach ( $after['stories'] as $slug => $story ) {
		$after['stories'][ $slug ][3] = lunara_stories_face( $story, $looks, isset( $list['people'][ $story[0] ] ) ? $shown : array() );
	}
	list( $folder ) = lunara_stories_folder();
	$written        = '' !== $folder && wp_mkdir_p( $folder ) ? lunara_live_names_write( $folder, 'headlines', $looks ) : '';
	$after['list']  = '' !== $written ? $written : $after['list'];
	lunara_review_wall_retire( $folder, $before, $after );
	update_option( LUNARA_STORIES_OPTION, $after, false );
	update_option( LUNARA_STORIES_BUILT, array( LUNARA_STORIES_FORMAT, 0 ), true );
}
add_action( LUNARA_STORIES_EVENT, 'lunara_stories_build' );

/**
 * The part of a story whose picture stands for all of it: the newest one that has a picture. Beside the name of a person
 * the portrait of somebody else would be wrong, and so would a still of a film that is not theirs.
 *
 * @param array{0:string,1:int[],2:int[]}                  $story Name, articles, reviews.
 * @param array<int,string>                                $looks The picture of each part, or its first words.
 * @param array<int,array{0:string,1:int|string,2:string}> $shown For a person: the one film or person that a picture belongs to.
 * @return int 0 when every part shows somebody else.
 */
function lunara_stories_face( $story, $looks, $shown ) {
	$words = 0;
	foreach ( array_merge( $story[1], $story[2] ) as $id ) {
		list( $kind, $which, $name ) = $shown[ $id ] ?? array( '', 0, '' );
		if ( ( 'face' === $kind && $name !== $story[0] ) || ( 'film' === $kind && ! in_array( $which, $story[2], true ) ) ) {
			continue;
		}
		if ( false !== strpos( $looks[ $id ] ?? '', '<img' ) ) {
			return $id;
		}
		$words = $words ? $words : $id;
	}
	return $words;
}

/**
 * A picture for an article that has none.
 *
 * @param WP_Post                               $post  Article.
 * @param array{0:string,1:int|string,2:string} $named What its headline names: `film` with a review, or `face` with an IMDb number. And the name.
 * @param array<string,string>                  $faces Portraits of Live names.
 * @return array{0:string,1:int,2:int,3:string,4:string}|null Address, width, height, what it shows, and `text`, `film` or `face`.
 */
function lunara_stories_find_picture( $post, $named, $faces ) {
	preg_match_all( '/<img\b[^>]*?\ssrc="([^"]+)"/i', $post->post_content, $inside );
	foreach ( $inside[1] as $src ) {
		$upload = lunara_stories_upload( $src, 600, 300 );
		if ( $upload ) {
			return array_merge( $upload, array( '', 'text' ) );
		}
	}
	list( $kind, $which, $name ) = $named ? $named : array( '', 0, '' );
	if ( 'film' === $kind ) {
		$still = lunara_debrief_stage_still( lunara_get_review_imdb_title_id( $which ), $which );
		return $still ? array( $still['src'], $still['width'] ?? 0, $still['height'] ?? 0, $name, 'film' ) : null;
	}
	$upload = 'face' === $kind ? lunara_stories_upload( $faces[ $which ], 500, 800 ) : array();
	return $upload ? array_merge( $upload, array( $name, 'face' ) ) : null;
}

/** @return array{0:string,1:int,2:int}|array{} The upload behind the address of a picture and its size, when it is large enough. */
function lunara_stories_upload( $src, $wide, $high ) {
	$size = lunara_image_upload_size( $src );
	return $size && $size['width'] >= $wide && $size['height'] >= $high
		? array( (string) preg_replace( array( '#^https?://i[0-3]\.wp\.com/#', '/\?.*$/' ), array( 'https://', '' ), html_entity_decode( $src, ENT_QUOTES, 'UTF-8' ) ), $size['width'], $size['height'] )
		: array();
}

/**
 * Article => its upload that a reader must not see: the picture of another film (Project Hail Mary, I Am Legend 2, Masters of
 * the Universe, Jimpa, a war film) or of another person, a plain portrait, one of 452 pixels, the art of a poster or a
 * photo of the set that a program took over (Unforgiven, Juror #2, The Matrix Resurrections), or, since 5.20.7, a poster
 * where a real frame of the film exists (Doomsday, Resident Evil, Supergirl, Onslaught, Michael). The chosen picture
 * (inc/journal-pictures.php) stands in its place, until an editor gives the article a new one.
 */
const LUNARA_STORIES_LEFT_UPLOADS = array(
	104217 => 33793,
	104218 => 101159,
	104219 => 33793,
	104216 => 100949,
	103433 => 103435,
	101951 => 101952,
	101571 => 101578,
	99912  => 99929,
	33372  => 33369,
	32663  => 32686,
	32654  => 32651,
	32617  => 32614,
	32612  => 32609,
	32611  => 32613,
	30218  => 30297,
	29556  => 28360,
	29555  => 28360,
	29554  => 28360,
	29553  => 28360,
	29552  => 28360,
	29540  => 29198,
	29539  => 29198,
	29538  => 29198,
	29537  => 29198,
	29535  => 29198,
);

/** Such an upload is nobody's picture: not on a page, in a list, in a shared link or in a build. */
function lunara_stories_right_upload( $upload, $post ) {
	return $post && $upload && (int) $upload === ( LUNARA_STORIES_LEFT_UPLOADS[ $post->ID ] ?? 0 ) ? 0 : $upload;
}
add_filter( 'post_thumbnail_id', 'lunara_stories_right_upload', 10, 2 );

/** @return array<string,mixed> The picture that lunara_stories_build() found for an article without one, as lunara_headline_art(), with `from`. */
function lunara_stories_picture( $id ) {
	list( $src, $width, $height, $name, $from, $point ) = ( lunara_stories_state()['pictures'][ $id ] ?? array( '', 0, 0, '', '' ) ) + array( 5 => array() );

	$art = lunara_calls_art( $src, $width, $height );
	if ( $art && 'face' === $from && .3 === $art['y'] ) {
		$art['y'] = .36; // The eyes of a portrait.
	}
	if ( $art && $point ) { // An editor looked at it.
		list( $art['x'], $art['y'] ) = $point;
	}
	return $art ? $art + array( 'whole' => false, 'from' => $from, 'alt' => $name ) : array();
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
 * @return array{stories:array<string,array{0:string,1:int[],2:int[]}>,of:array<int,string>,names:array<int,array{0:string,1:int|string,2:string}>}
 *         Story => its name, its articles and its reviews, the newest first; article => its story; and article => the film
 *         or the person of its headline that a picture can show. The story with the newest article is first.
 */
function lunara_stories_find( $articles, $reviews, $list ) {
	$path   = static fn( $url ) => untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$titles = array();
	$heads  = array();
	$texts  = array();
	$days   = array();
	$at     = array();
	foreach ( $articles as $post ) {
		$titles[ $post->ID ] = lunara_headline_words( $post->post_title );
		$heads[ $post->ID ]  = lunara_stories_words( $titles[ $post->ID ] );
		$texts[ $post->ID ]  = lunara_headline_text( $post );
		$days[ $post->ID ]   = strtotime( $post->post_date );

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

	$longer = array(); // Place of a review with a title such as "Star Wars: The Mandalorian and Grogu" => its words, and the ones behind the colon.
	foreach ( $list['reviews'] as $place => $review ) {
		$behind = strstr( $review[0], ': ' );
		if ( $behind ) {
			$longer[ $place ] = array( lunara_stories_words( $review[0] ), lunara_stories_words( $behind ) );
		}
	}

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
			foreach ( $longer as $place => list( $long, $behind ) ) { // It belongs to the articles about The Mandalorian when one of them names it.
				if ( false !== strpos( $long, " {$words} " ) && array_filter( $ids, static fn( $id ) => false !== strpos( lunara_stories_words( $texts[ $id ] ), $behind ) ) ) {
					$film[0][] = $place;
				}
			}
			$known           = $films[ $words ] ?? array( '', array(), array() );
			$films[ $words ] = array( strlen( $title ) > strlen( $known[0] ) ? $title : $known[0], $known[1] + array_combine( $ids, $ids ), array_merge( $known[2], $film[0] ) );
		}
	}

	$shows = array(); // Article => the place of a name in its headline, and what a picture can show.
	$show  = static function ( $id, $words, $what ) use ( &$shows, $heads ) {
		$place = strpos( $heads[ $id ], " {$words} " );
		if ( ! isset( $shows[ $id ] ) || $place < $shows[ $id ][0] ) {
			$shows[ $id ] = array( $place, $what );
		}
	};

	$starts = implode( '|', LUNARA_LIVE_NAMES_STARTS );
	// "When Nolan" is Christopher Nolan. "Jonathan Nolan" is not, and the text has that name too.
	$another = static fn( $id, $last ) => preg_match( "/(?<!\p{L})(?!(?:{$starts}) )(\p{Lu}[\p{L}\p{M}.'’-]*) (?i:{$last})(?!\p{L})/u", $titles[ $id ], $first )
		&& preg_match( '/(?<!\p{L})' . preg_quote( $first[1], '/' ) . " (?i:{$last})(?!\p{L})/u", $texts[ $id ] );
	// "Harris Doesn’t Owe Tarantino a Thing" is about Harris. So a last name alone brings a portrait only where the headline, or a part of it, begins.
	$opens = static fn( $id, $last ) => preg_match( "/(?:^|[,:;.?!—–] |\band )[\"“‘]?(?:(?:{$starts}) )?{$last}(?!\p{L})/ui", $titles[ $id ] );

	$found = array();
	foreach ( $list['people'] as $name => $person ) {
		$name    = (string) $name;
		$full    = lunara_stories_words( $name );
		$written = lunara_live_names_last_of( $name );
		$last    = trim( lunara_stories_words( $written ) );
		$written = preg_quote( $written, '/' );
		$face    = isset( $list['faces'][ $person[4] ?? '' ] );
		$names   = $told( $person[2] );
		$ids     = array();
		foreach ( $heads as $id => $head ) {
			$whole = false !== strpos( $head, $full );
			// A last name alone counts when the article has the whole name, unless it is a company or somebody else.
			$alone = ! $whole && '' !== $last && in_array( $id, $names, true ) && preg_match( "/ {$last} (?!(?:animation|company|entertainment|pictures|studios?) )/", $head ) && ! $another( $id, $written );
			if ( $whole || $alone ) {
				$ids[ $id ] = $id;
			}
			if ( $face && ( $whole || ( $alone && $opens( $id, $written ) ) ) ) {
				$show( $id, '' !== $last ? $last : trim( $full ), array( 'face', $person[4], $name ) );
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
		$found[] = array( $name, $ids, $own, 0, $face );
	}
	$stills = array();
	foreach ( $films as $film ) {
		$own     = $fits( $film[2], $film[1] );
		$found[] = array( $film[0], $film[1], $own, 1, false );
		foreach ( $own ? $film[1] : array() as $id ) {
			$stills[ $id ] = array( 'film', $own[0], $film[0] ); // A still fills the screen, so it goes before a portrait.
		}
	}

	// Newest first, as the articles came, and the same headline only once.
	foreach ( $found as $place => $story ) {
		$found[ $place ][1] = array_keys( array_unique( array_intersect_key( $heads, $story[1] ) ) );
	}
	return lunara_stories_choose( $found, $heads )
		+ array( 'names' => $stills + array_map( static fn( $one ) => $one[1], $shows ) );
}

/**
 * Keep the stories that have more than one part, and no story twice.
 *
 * @param array<int,array{0:string,1:int[],2:int[],3:int,4:bool}> $found Name, articles, reviews, 1 for a film, and whether the person has a portrait.
 * @param array<int,string>                                       $heads Words of each headline.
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
	foreach ( $kept as list( $name, $ids, $reviews, $is_film, $face ) ) {
		$slug             = sanitize_title( $name );
		$stories[ $slug ] = array( $name, $ids, $reviews );
		foreach ( $ids as $id ) {
			// An article about a film and its director belongs to the film, and one about 2 people to the one with a portrait.
			$rank = array( $is_film, count( $ids ), $face );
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
	$asked = $_GET['story'] ?? ''; // phpcs:ignore WordPress.Security -- a public address, and only a known story counts.
	$slug  = is_string( $asked ) && '' !== $asked && lunara_headlines_open_archive() ? sanitize_title( wp_unslash( $asked ) ) : '';
	return lunara_stories_parts( $slug ) ? $slug : '';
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
		if ( $parts >= LUNARA_STORIES_LONG && (string) $slug !== $here ) { // PHP makes a number of "1917".
			$names[] = '<li><a href="' . esc_url( lunara_stories_url( $slug ) ) . '"' . ( $face ? ' data-look="' . (int) $face . '"' : '' ) . '>' . esc_html( $name ) . ' <span>' . esc_html( number_format_i18n( $parts ) ) . '</span></a></li>';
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
 * @param WP_Post[] $posts Newest articles, as Site Studio chose them.
 * @return string
 */
function lunara_render_journal_page( $posts ) {
	$slug  = lunara_stories_asked();
	$group = array( 'posts' => array_slice( $posts, 0, LUNARA_HEADLINES_MOST ) );
	if ( '' !== $slug ) {
		$parts = lunara_stories_parts( $slug );
		$group = array(
			'title'  => lunara_stories_state()['stories'][ $slug ][0],
			'tag'    => 'h1',
			'note'   => lunara_stories_span( $parts ),
			'posts'  => $parts,
			'thread' => true,
		);
	}
	return lunara_render_headlines(
		array(
			'groups' => array( $group ),
			'first'  => true,
			'class'  => 'is-page lunara-journal-list',
			'slot'   => 'grid',
		)
	) . lunara_render_headlines_index( $slug );
}

/** @return string The days from the first part of a story to the last one. */
function lunara_stories_span( $parts ) {
	$days = array_unique( array_map( static fn( $post ) => (string) get_the_date( lunara_headline_year( $post, 'F j', 'F j, Y' ), $post ), $parts ) );
	/* translators: 1: first day, 2: last day. */
	return count( $days ) > 1 ? sprintf( __( 'From %1$s to %2$s', 'lunara-film' ), reset( $days ), end( $days ) ) : (string) reset( $days );
}

/** @return array<string,string> The title of the page of a story. */
function lunara_stories_document_title( $parts ) {
	$slug = lunara_stories_asked();
	return '' === $slug ? $parts : array_merge( $parts, array( 'title' => lunara_stories_state()['stories'][ $slug ][0] . ' – ' . __( 'Journal', 'lunara-film' ) ) );
}
add_filter( 'document_title_parts', 'lunara_stories_document_title', 20 );

/**
 * The picture that a message shows for the Journal page, for a story, and for an article without a picture of its own.
 * The page has the newest wide one of its articles, a story the one that stands for it, and an article the one that
 * opens it. An upright picture stands whole on black.
 *
 * @return array{src?:string,alt?:string} Empty without one, and on another page.
 */
function lunara_stories_share_picture() {
	$posts = array();
	if ( is_singular( 'journal' ) ) {
		$posts = '' === lunara_get_journal_social_image_url( get_queried_object_id() ) ? array( get_queried_object() ) : array();
	} elseif ( lunara_headlines_open_archive() ) {
		$slug  = lunara_stories_asked();
		$face  = lunara_stories_state()['stories'][ $slug ][3] ?? 0;
		$posts = '' === $slug ? $GLOBALS['wp_query']->posts : array_filter( lunara_stories_parts( $slug ), static fn( $post ) => $post->ID === $face );
	}
	$upright = array();
	foreach ( $posts as $post ) {
		$art = lunara_headline_art( $post->ID );
		// A wide picture fills the card, and an upright one stands whole in its height.
		$src = $art && ( ! $art['width'] || $art['width'] >= 800 || ( $art['ratio'] < 1.2 && $art['height'] >= 630 ) ) ? lunara_image_cdn_crop_url( $art['src'], 1200, 630 ) : '';
		if ( '' === $src ) {
			continue;
		}
		$card = array( 'src' => $src, 'alt' => lunara_headline_words( get_the_title( $post ) ) );
		if ( $art['ratio'] >= 1.2 ) {
			return $card;
		}
		$upright = $upright ? $upright : array( 'src' => str_replace( 'resize=', 'lb=', $src ) ) + $card;
	}
	return $upright;
}

/** The Journal in a message: each page with that picture, and a story with its address and its newest part. */
function lunara_stories_share_tags( $tags ) {
	if ( ! is_array( $tags ) ) {
		return $tags;
	}
	$slug    = lunara_stories_asked();
	$picture = lunara_stories_share_picture();
	if ( '' !== $slug ) {
		$parts = lunara_stories_parts( $slug );
		$last  = end( $parts );

		$tags['og:url'] = lunara_stories_url( $slug );
		/* translators: 1: number of articles, 2: day, 3: headline. */
		$tags['og:description'] = sprintf( __( '%1$s parts, the newest on %2$s: %3$s', 'lunara-film' ), number_format_i18n( count( $parts ) ), get_the_date( lunara_headline_year( $last, 'F j', 'F j, Y' ), $last ), lunara_headline_words( get_the_title( $last ) ) );
	}
	if ( $picture || lunara_stories_share_lost( $tags['og:image'] ?? '' ) ) {
		// Jetpack names the first picture of a text, and often a second time as `secure_url`.
		$tags = array_diff_key( $tags, array_flip( array( 'og:image', 'og:image:secure_url', 'og:image:width', 'og:image:height', 'og:image:alt', 'twitter:image', 'twitter:image:alt' ) ) );
	}
	return ! $picture ? $tags : array_merge(
		$tags,
		array(
			'og:image'          => $picture['src'],
			'og:image:width'    => 1200,
			'og:image:height'   => 630,
			'og:image:alt'      => $picture['alt'],
			'twitter:card'      => 'summary_large_image',
			'twitter:image'     => $picture['src'],
			'twitter:image:alt' => $picture['alt'],
		)
	);
}
add_filter( 'jetpack_open_graph_tags', 'lunara_stories_share_tags', 99 ); // The last word, also after the logo of the site.

/** Whether an article names a picture in its text whose file is gone. A message shows the logo then. */
function lunara_stories_share_lost( $src ) {
	return is_string( $src ) && is_singular( 'journal' ) && '' === lunara_get_journal_social_image_url( get_queried_object_id() ) && lunara_picture_is_lost( $src );
}

/** A search engine finds a story at its own address. Jetpack names /journal/ for every view of that page. */
function lunara_stories_main_address( $url ) {
	$slug = lunara_stories_asked();
	return '' !== $slug ? lunara_stories_url( $slug ) : $url;
}
add_filter( 'jetpack_canonical_url', 'lunara_stories_main_address', 20 );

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
			'class'  => 'is-end lunara-journal-end',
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
