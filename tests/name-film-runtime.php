<?php
/**
 * Behavior contract for Name the film (inc/name-film.php).
 *
 * Forty made-up reviews go through the real builds of the Review Wall and of
 * this section, in a temporary uploads folder. The checks are about the first
 * words of a review, the name that they must not say, the three films beside
 * it, the order of the days, and where the section stands. Run with
 * `--fixture <folder>` to build into a folder and print the section for
 * tests/name-film-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

class WP_Post {
	public $ID, $post_type, $post_status = 'publish', $post_title, $post_content;
	public function __construct( int $id, string $title, string $content = '', string $type = 'review' ) {
		list( $this->ID, $this->post_title, $this->post_content, $this->post_type ) = array( $id, $title, $content, $type );
	}
}

/** Reviews leave newest first, which is the highest ID here. */
class WP_Query {
	public $posts;
	public function __construct( array $args ) {
		krsort( $GLOBALS['site']['reviews'] );
		$this->posts = array_map( 'get_post', array_keys( $GLOBALS['site']['reviews'] ) );
	}
}

/** @return array<int,array<string,mixed>> Forty made-up reviews, by ID. */
function film_reviews(): array {
	$film    = static fn( string $title, int $year, string $director, string $text, array $fields = array() ) => compact( 'title', 'year', 'director', 'text', 'fields' );
	$reviews = array(
		// Three films of the first two weeks.
		101 => $film( 'Fargo &#8211; A Coat', 1996, 'Joel Coen, Ethan Coen', 'A small town is polite to a crime until the crime runs out of snow.', array( '_lunara_imdb_title_id' => 'tt0116282' ) ),
		102 => $film( 'The Holdovers &#8211; A School', 2023, 'Alexander Payne', 'Three people stay for the winter, and the school learns more than they do.', array( '_lunara_imdb_title_id' => 'tt14849194' ) ),
		103 => $film( 'The Dark Knight &#8211; A Coin', 2008, 'Christopher Nolan', "The city asks for a hero, and gets a question. Then it tosses a coin.\n\nThis paragraph is not a first one.", array( '_lunara_imdb_title_id' => 'tt0468569' ) ),
		// The line says the name of its film.
		104 => $film( 'Amber Harbor &#8211; A Tide', 1984, 'Ada Coal', 'The tide comes in twice, and only one man counts it. Nobody in Amber Harbor asks him why.' ),
		105 => $film( 'The Friends of Otto Vale &#8211; A Debt', 1973, 'Omar Reed', 'Otto Vale owes money to everyone who likes him, and he likes everyone.' ),
		106 => $film( 'Lantern Story &#8211; A Light', 1974, 'Iris Vale', 'Every lantern in this house is lit, and nobody is at home.' ),
		// Not a line.
		107 => $film( 'Quiet Man &#8211; A Word', 1975, '', 'Yes. No.' ),
		108 => $film( 'Long Way &#8211; A Breath', 1976, '', 'This sentence ' . str_repeat( 'goes on and on, ', 10 ) . 'and does not end.' ),
		109 => $film( 'Pale Door &#8211; No Poster', 1977, '', 'A door without a poster opens for nobody at all.', array( '_lunara_tmdb_poster_url' => '' ) ),
		// Two reviews of one film. The newer one tells the ending.
		110 => $film( 'Glass Orchard &#8211; A Tree', 2001, 'Lena Holm', 'The trees are made of glass, and the storm knows it.' ),
		111 => $film( 'Glass Orchard &#8211; The Ending', 2001, 'Lena Holm', 'The storm wins, and this is how it breaks the last tree.', array( '_lunara_imdb_title_id' => 'tt1000110', '_lunara_review_spoiler_mode' => 'full_spoiler' ) ),
		112 => $film( 'Low Candle &#8211; A House', 1999, 'Paul North', 'The house keeps its one secret until the last stair. FULL SPOILERS from here on.' ),
		// The line names the director, and there are three other films by the same one.
		113 => $film( 'Storm Ledger &#8211; A Bill', 1930, 'Ada Coal', 'Ada Coal films this storm as if it owed her money.' ),
		114 => $film( 'Birch Station &#8211; A Stop', 2024, 'Ada Coal', 'A train is late for ninety years, and nobody complains.' ),
		115 => $film( 'Copper Field &#8211; A Row', 1951, 'Ada Coal, Ben Stone', 'The field is copper, the sky is tin, and the farmer is honest.' ),
		// The line names another film, to which a review links it too.
		116 => $film( 'Dune Crossing &#8211; A Line', 1984, '', 'Since Amber Harbor, no water has looked this cold.' ),
		// One world.
		117 => $film( 'Iron Man &#8211; A Suit', 2008, '', 'A rich man builds a conscience out of scrap in a cave.' ),
		118 => $film( 'Thor &#8211; A Hammer', 2011, '', 'A god learns to say please, and the hammer hears it.' ),
		119 => $film( 'Captain Marvel &#8211; A Fist', 2019, '', 'She stands up again and again, and the film counts each time.' ),
		120 => $film( 'Black Widow &#8211; A Table', 2021, '', 'A family of spies sits down to dinner, and only the pig is honest.' ),
		// Two films with one name.
		121 => $film( 'Winter Road &#8211; A Truck', 1953, '', 'The truck is slow, the road is ice, and the coffee is worse.' ),
		122 => $film( 'Winter Road &#8211; Again', 1954, '', 'They drive the same road with a better truck and less to say.' ),
		// A long name with a long line, no score, no year.
		123 => $film( 'The Unlikely Thunderstorms of a Lighthouse Keeper &#8211; A Lamp', 1939, 'Omar Reed', 'He keeps the lamp lit for ships that stopped coming, and the film keeps it lit for him; it is a "long" sentence, it knows that, and it takes its time – as he does.' ),
		124 => $film( 'Old Mill &#8211; A Wheel', 1938, 'Paul North', 'The wheel turns because nobody told it to stop.', array( '_lunara_score' => '' ) ),
		125 => $film( 'Open Water &#8211; A Swim', 0, 'Paul North', 'There is no land in this film, and no hope of any.' ),
	);
	foreach ( range( 126, 140 ) as $n => $id ) {
		$reviews[ $id ] = $film( array( 'Round', 'Silver', 'Tall', 'Velvet', 'Plain' )[ $n % 5 ] . ' ' . array( 'Arcade', 'Bridge', 'Canyon' )[ intdiv( $n, 5 ) ] . " &#8211; Take {$id}", 1940 + $n * 5, '', "Somebody counts to {$id}, and everybody else goes home." );
	}
	foreach ( $reviews as $id => $review ) {
		$reviews[ $id ]['fields'] += array(
			'_lunara_imdb_title_id'   => "tt1000{$id}",
			'_lunara_year'            => $review['year'] ? (string) $review['year'] : '',
			'_lunara_director'        => $review['director'],
			'_lunara_score'           => (string) ( 3 + $id % 5 / 2 ),
			'_lunara_tmdb_poster_url' => "https://image.tmdb.org/t/p/w780/poster-{$id}.jpg",
		);
	}
	return $reviews;
}

$fixture         = isset( $argv[1] ) && '--fixture' === $argv[1];
$GLOBALS['site'] = array(
	'reviews' => film_reviews(),
	'options' => array(),
	'busy'    => array(),
	'planned' => array(),
	'hooks'   => array(),
	'uploads' => $fixture ? $argv[2] : sys_get_temp_dir() . '/lunara-film-' . getmypid(),
	'today'   => '2027-03-10',
	'page'    => array( 'front' => false, 'canvas' => false, 'home' => '', 'post' => null, 'type' => '', 'archive' => null ),
	'assets'  => array(),
);

/* WordPress, as far as the section uses it. */
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['site']['hooks'][ $hook ][ $priority ][] = $callback; }
function add_filter( ...$hook ) { add_action( ...$hook ); }
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook ) {
	$callbacks = $GLOBALS['site']['hooks'][ $hook ] ?? array();
	ksort( $callbacks );
	array_map( 'call_user_func', array_merge( ...$callbacks ) );
}
function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['site']['options'][ $key ] = $value;
	do_action( 'update_option_' . $key );
}
function get_transient( $key ) { return $GLOBALS['site']['busy'][ $key ] ?? false; }
function set_transient( $key, $value, $seconds ) { $GLOBALS['site']['busy'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['site']['busy'][ $key ] ); }
function wp_next_scheduled( $event ) { return $GLOBALS['site']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['site']['planned'][ $event ] = $time; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['site']['uploads'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || ( ! is_file( $GLOBALS['site']['uploads'] ) && mkdir( $folder, 0777, true ) ); }
function wp_delete_file( $file ) { unlink( $file ); }
function wp_safe_remote_get( $url, $args ) { return array(); }
function wp_remote_retrieve_response_code( $answer ) { return 404; }
function wp_remote_retrieve_body( $answer ) { return ''; }
function set_url_scheme( $url ) { return $url; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function get_post( $id ) {
	$review = $GLOBALS['site']['reviews'][ $id ] ?? null;
	return $review ? new WP_Post( $id, $review['title'], $review['text'] ) : null;
}
function get_posts( $args ) { return array(); }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['site']['reviews'][ $id ]['fields'][ $key ] ?? ''; }
function get_the_title( $post ) { return $post->post_title; }
function get_permalink( $post ) { return is_object( $post ) ? home_url( "/reviews/film-{$post->ID}/" ) : home_url( '/games/' ); }
function get_queried_object() { return $GLOBALS['site']['page']['post']; }
function get_queried_object_id() { return $GLOBALS['site']['page']['post']->ID; }
function is_front_page() { return $GLOBALS['site']['page']['front']; }
function is_singular() { return $GLOBALS['site']['page']['post'] instanceof WP_Post; }
function is_post_type_archive( $type ) { return $type === $GLOBALS['site']['page']['type']; }
function is_admin() { return false; }
function has_block( $name, $post ) { return false !== strpos( is_object( $post ) ? $post->post_content : $GLOBALS['site']['page']['home'], "<!-- wp:{$name} " ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function wp_parse_args( $args, $defaults ) { return $args + $defaults; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_strip_all_tags( $text ) { return strip_tags( (string) $text ); }
function wpautop( $text ) { return '<p>' . str_replace( "\n\n", '</p><p>', trim( $text ) ) . '</p>'; }
function wptexturize( $text ) { return preg_replace( array( '/(^|\s)"/', '/"/', "/'/" ), array( '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
function remove_accents( $text ) { return $text; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function wp_unslash( $value ) { return $value; }
function wp_date( $format ) { return gmdate( $format, strtotime( $GLOBALS['site']['today'] . ' UTC' ) ); }
function wp_unique_id( $prefix ) { static $id = 0; return $prefix . ++$id; }
function get_theme_mod( $key, $default = '' ) { return array( 'lunara_home_section_order' => 'dispatch, featured', 'lunara_home_section_mobile_order' => 'dispatch, latest-reviews, featured' )[ $key ] ?? $default; }
function sanitize_title( $text ) { return $text; }
function absint( $number ) { return abs( (int) $number ); }
function __( $text ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', $url ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function wp_enqueue_style( $name ) { $GLOBALS['site']['assets'][] = "{$name} style"; }
function wp_enqueue_script( $name ) { $GLOBALS['site']['assets'][] = "{$name} script"; }
function wp_script_add_data() {}
function wp_style_is( $name ) { return false; }

/* The rest of the theme, as far as the section asks it. */
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['site']['assets'][] = "{$name} in the head"; }
function lunara_home_canvas_is_active() { return $GLOBALS['site']['page']['canvas']; }
function lunara_home_front_page_id() { return 1; }
function lunara_archive_canvas_post( $type ) { return $GLOBALS['site']['page']['archive']; }

/** Take one function out of a theme file. */
function film_borrow( string $file, string ...$names ): void {
	$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
	foreach ( $names as $name ) {
		$code  = '';
		$depth = 0;
		foreach ( array_slice( token_get_all( '<?php ' . substr( $source, strpos( $source, 'function ' . $name . '(' ) ) ), 1 ) as $token ) {
			$text   = is_array( $token ) ? $token[1] : $token;
			$code  .= $text;
			$depth += '{' === $text || '${' === $text ? 1 : ( '}' === $text ? -1 : 0 );
			if ( '}' === $text && 0 === $depth ) {
				break;
			}
		}
		eval( $code );
	}
}
film_borrow( 'inc/setup.php', 'lunara_resize_tmdb_image_url', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url' );
film_borrow( 'inc/review-rendering.php', 'lunara_is_full_spoiler_review' );
film_borrow( 'inc/page-sections.php', 'lunara_section_text' );
foreach ( array( 'helpers', 'review-display-meta', 'home-running-order', 'review-wall', 'connect-films', 'draw-line', 'name-film' ) as $file ) {
	require dirname( __DIR__ ) . "/inc/{$file}.php";
}

/** The film map, as far as this section reads it: these pairs of films have a link. */
function film_map( array ...$pairs ): void {
	$folder = $GLOBALS['site']['uploads'] . '/lunara-connect';
	wp_mkdir_p( $folder );
	$films = array_values( array_unique( array_merge( ...$pairs ) ) );
	file_put_contents( $folder . '/films-000000000001.json', json_encode( array(
		'films' => array_map( static fn( $id ) => array( "Film {$id}", 0, "tt1000{$id}" ), $films ),
		'links' => array_map( static fn( $pair ) => array( array_search( $pair[0], $films, true ), array_search( $pair[1], $films, true ) ), $pairs ),
		'pairs' => array( 1 ),
	) ) );
	update_option( LUNARA_CONNECT_FILMS_OPTION, array( 'format' => LUNARA_CONNECT_FILMS_FORMAT, 'list' => 'films-000000000001.json' ) );
}
/** Runs a planned event. */
function film_run( string $event ): void {
	unset( $GLOBALS['site']['planned'][ $event ] );
	do_action( $event );
}
/** @return int|false Seconds until the planned build. */
function film_planned() {
	return isset( $GLOBALS['site']['planned'][ LUNARA_NAME_FILM_EVENT ] ) ? $GLOBALS['site']['planned'][ LUNARA_NAME_FILM_EVENT ] - time() : false;
}
/** The page that a visitor is on. */
function film_page( array $page = array(), array $address = array() ): void {
	static $plain;
	$plain                     = $plain ?? $GLOBALS['site']['page'];
	$GLOBALS['site']['page']   = $page + $plain;
	$GLOBALS['site']['assets'] = array();
	$_GET                      = $address;
}
/** @return array<string,array<int,mixed>> The films of the list, by the number of their review. */
function film_rows(): array {
	$rows = array();
	foreach ( lunara_name_film_data()['films'] as $film ) {
		$rows[ (int) preg_replace( '/\D/', '', $film[4] ) ] = $film;
	}
	return $rows;
}
/** @return int[] The reviews of the films that stand beside this one. */
function film_beside( int $id ): array {
	$films = lunara_name_film_data()['films'];
	$found = array_map( static fn( $at ) => (int) preg_replace( '/\D/', '', $films[ $at ][4] ), film_rows()[ $id ][9] );
	sort( $found );
	return $found;
}
/** @return int[] The review of each day, from a date on. */
function film_days( string $from, int $count ): array {
	$data = lunara_name_film_data();
	return array_map( static fn( $at ) => (int) preg_replace( '/\D/', '', $data['films'][ $at ][4] ), array_slice( $data['days'], lunara_name_film_day( $data['start'], $from ), $count ) );
}
/** The film that a printed section asks for: the number of its review, its day, its line, and the reviews of the four posters. */
function film_asks( string $html ): array {
	preg_match( '/data-day="([^"]*)" data-puzzle="([^"]*)"/', $html, $found );
	preg_match( '/<span class="lunara-name-film-words">(.*?)<\/span>\s*<\/p>/s', $html, $line );
	preg_match_all( '/<li style="--n:\d">\s*<a href="\/reviews\/film-(\d+)\/">/', $html, $links );
	$puzzle = json_decode( html_entity_decode( $found[2] ?? '[]', ENT_QUOTES ), true );
	return array( (int) preg_replace( '/\D/', '', $puzzle['film'][4] ?? '' ), $found[1] ?? '', trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( $line[1] ?? '' ), ENT_QUOTES ) ) ), array_map( 'intval', $links[1] ) );
}

film_map( array( 104, 116 ), array( 133, 134 ) );

if ( $fixture ) {
	do_action( LUNARA_REVIEW_WALL_EVENT );
	do_action( LUNARA_NAME_FILM_EVENT );
	film_page( array( 'front' => true ) );
	$today                    = lunara_render_home_name_film();
	$GLOBALS['site']['today'] = '2027-03-09';
	$old                      = lunara_render_home_name_film();
	$GLOBALS['site']['today'] = '2027-03-10';
	$sent                     = array();
	foreach ( array( 104, 123, 124, 125, film_days( '2027-03-10', 1 )[0] ) as $id ) {
		$_GET['name-the-film']       = film_rows()[ $id ][5];
		$sent[ film_rows()[ $id ][5] ] = lunara_render_home_name_film();
	}
	echo json_encode( array( 'today' => $today, 'old' => $old, 'sent' => $sent, 'list' => lunara_name_film_state()['list'], 'day' => $GLOBALS['site']['today'] ) );
	exit;
}

$checks = 0;
function same( $actual, $expected, string $message ): void {
	if ( $actual !== $expected ) {
		throw new RuntimeException( $message . "\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) );
	}
	++$GLOBALS['checks'];
}
function yes( bool $value, string $message ): void { same( $value, true, $message ); }

// 1. The first words: whole sentences, as many as a line can hold.
foreach ( array(
	'Four words are few.'                                               => '',
	'Now there are five words.'                                         => 'Now there are five words.',
	'Yes. The next sentence makes a line of it.'                        => 'Yes. The next sentence makes a line of it.',
	str_repeat( 'one two three four ', 8 ) . 'end. This one is too much.' => str_repeat( 'one two three four ', 8 ) . 'end.',
	str_repeat( 'word ', 37 ) . 'end.'                                  => '',
	'He says "no." Then he says it to the sea.'                         => 'He says "no." Then he says it to the sea.',
	'The last stair knows it all. MILD SPOILERS ahead of this.'         => 'The last stair knows it all.',
	'A film that spoilers can not hurt, not even these.'                => 'A film that spoilers can not hurt, not even these.',
) as $paragraph => $line ) {
	same( lunara_name_film_line( $paragraph ), $line, "The line of \"{$paragraph}\"" );
}

// 2. The name: all of it, a part of it, or the one word that tells.
foreach ( array(
	array( 'Amber Harbor', 'Nobody in Amber Harbor asks. It is a harbor.', 'Nobody in |Amber Harbor| asks. It is a |harbor|.' ),
	array( 'The Friends of Otto Vale', 'Otto Vale has friends, and Otto Vale\'s wife has more.', '|Otto Vale| has |friends|, and |Otto Vale|\'s wife has more.' ),
	array( 'Lantern Story', 'Every lantern tells a story.', 'Every |lantern| tells a story.' ),
	array( 'Mara’s Winter', "Mara's winter starts in June.", "|Mara|'s |winter| starts in June." ),
	array( 'Mission: Impossible', 'This mission is impossible to leave.', 'This |mission| is |impossible| to leave.' ),
	array( 'Up', 'What goes up in Up must come down.', 'What goes up in |Up| must come down.' ),
	array( '1926', 'In 1926 a letter crosses the 1926th field.', 'In |1926| a letter crosses the 1926th field.' ),
	array( 'E.T. the Traveler', 'E.T. is no traveler by choice.', '|E.T|. is no |traveler| by choice.' ),
	array( 'The Last One of the Season', 'The last one of us leaves the place at the end of a season.', 'The last one of us leaves the place at the end of a |season|.' ),
) as list( $film, $line, $hidden ) ) {
	same( lunara_name_film_hide( $line, $film ), $hidden, "The name \"{$film}\" is hidden" );
}

// 3. The first build comes by itself, and later ones after the others.
same( film_planned(), 60, 'A new film map plans a build, a minute later' );
$GLOBALS['site']['planned'] = array();
do_action( 'init' );
same( film_planned(), 0, 'Without a list, the first build comes at once' );
same( array( lunara_render_name_film(), lunara_section_name_film(), lunara_name_film_is_on_page() ), array( '', '', false ), 'Until then there is no section' );
$GLOBALS['site']['planned'] = array();
film_run( LUNARA_REVIEW_WALL_EVENT );
yes( (bool) lunara_review_wall_state(), 'The Wall is built' );
same( film_planned(), 60, 'A build of the Wall plans this one' );
film_run( LUNARA_NAME_FILM_EVENT );
same( film_planned(), false, 'The build plans no other one' );
do_action( 'init' );
same( film_planned(), false, 'With a list, a visit plans nothing' );
$first = lunara_name_film_state()['list'];
yes( is_file( $GLOBALS['site']['uploads'] . '/lunara-film/' . $first ), 'The list is a file in the uploads folder' );

// 4. Which films it has.
$rows = film_rows();
same( count( $rows ), 36, 'Of 40 reviews, one line is too short, one is too long, one has no poster, and one film has two reviews' );
same( array_intersect( array( 107, 108, 109, 111 ), array_keys( $rows ) ), array(), 'The review that tells the ending is not the one that asks' );
same( $rows[104], array( 'Amber Harbor', 1984, 'Ada Coal', 5, '/reviews/film-104/', 'tt1000104', '/poster-104.jpg', 'A Tide', 'The tide comes in twice, and only one man counts it. Nobody in |Amber Harbor| asks him why.', $rows[104][9] ), 'What the list says about a film' );
same( $rows[112][8], 'The house keeps its one secret until the last stair.', 'A warning is not a part of the line' );
yes( false !== strpos( $rows[123][8], 'it is a “long” sentence' ), 'The line has the quotation marks of the review' );
same( array( $rows[124][3], $rows[125][1] ), array( 0, 0 ), 'No score and no year' );
yes( lunara_connect_films_words( "Vale's" ) === 'Vale’s' && 0 === strpos( $rows[105][8], '|Otto Vale| owes' ), 'The name is hidden before the quotation marks change' );

// 5. The three beside it.
foreach ( $rows as $id => $film ) {
	$four = film_beside( $id );
	$text = array_map( static fn( $other ) => $rows[ $other ][0], $four );
	yes( 4 === count( array_unique( $text ) ) && in_array( $id, $four, true ), "Film {$id} stands among four films with four names" );
}
same( film_beside( 113 ), array( 104, 113, 114, 115 ), 'When the line names the director, all four are by the same one' );
same( film_beside( 117 ), array( 117, 118, 119, 120 ), 'A film of one world stands among films of that world' );
same( array_filter( array_keys( $rows ), static fn( $id ) => $id < 117 || $id > 120 ? array_intersect( array( 117, 118, 119, 120 ), film_beside( $id ) ) : false ), array(), 'And no other film stands among those' );
yes( in_array( 133, film_beside( 134 ), true ) && in_array( 134, film_beside( 133 ), true ), 'Two films that a review links stand together' );
yes( ! in_array( 104, film_beside( 116 ), true ) && in_array( 116, film_beside( 104 ), true ), 'A film that the line names can not be a choice' );
$places = array_map( static fn( $film ) => array_search( $film, array_map( static fn( $at ) => lunara_name_film_data()['films'][ $at ], $film[9] ), true ), array_values( $rows ) );
same( count( array_unique( $places ) ), 4, 'The right poster stands in each of the four places' );
yes( max( array_count_values( $places ) ) < 18, 'And in no place most of the time' );

// 6. The days.
$today = $GLOBALS['site']['today'];
$days  = film_days( $today, 36 );
same( array_slice( $days, 0, 3 ), array( 102, 103, 101 ), 'The films that were chosen for the first weeks come first, in their order' );
same( count( array_unique( $days ) ), 36, 'Every film has its day' );
$newest = array_slice( array_keys( $rows ), 0, LUNARA_NAME_FILM_WAIT );
same( array_intersect( array_slice( $days, 0, LUNARA_NAME_FILM_WAIT ), $newest ), array(), 'The newest reviews wait two weeks, because Home shows their first words' );

$GLOBALS['site']['today']         = '2027-03-15';
$GLOBALS['site']['reviews'][141] = array( 'title' => 'New Moon &#8211; A Night', 'text' => 'The moon is new, and so is the man who watches it.', 'fields' => array( '_lunara_imdb_title_id' => 'tt1000141', '_lunara_year' => '2027', '_lunara_score' => '4', '_lunara_tmdb_poster_url' => 'https://image.tmdb.org/t/p/w780/poster-141.jpg' ) );
film_run( LUNARA_REVIEW_WALL_EVENT );
film_run( LUNARA_NAME_FILM_EVENT );
same( film_days( '2027-03-14', 3 ), array_slice( $days, 4, 3 ), 'After a new review, yesterday, today and tomorrow keep their films' );
same( count( film_rows() ), 37, 'The new film is in the list' );
yes( ! in_array( 141, film_days( '2027-03-15', LUNARA_NAME_FILM_WAIT ), true ) && in_array( 141, film_days( '2027-03-15', 60 ), true ), 'And its day comes, but not before two weeks are over' );
yes( $first !== lunara_name_film_state()['list'], 'A new list has a new name' );
yes( is_file( $GLOBALS['site']['uploads'] . '/lunara-film/' . $first ), 'A page in a cache still finds the old one' );

// A year of days: a new review each week, and one film that goes.
$plan   = $GLOBALS['site']['options'][ LUNARA_NAME_FILM_DAYS ];
$keys   = array_map( static fn( $film ) => $film[5], lunara_name_film_data()['films'] );
$shown  = array();
$start  = strtotime( '2027-03-15 UTC' );
$early  = 0;
$change = 0;
$next   = null;
for ( $n = 0; $n < 365; ++$n ) {
	$date = gmdate( 'Y-m-d', $start + $n * DAY_IN_SECONDS );
	if ( 0 === $n % 7 ) {
		array_unshift( $keys, "new{$n}" );
	}
	if ( 100 === $n ) {
		$keys = array_values( array_diff( $keys, array( 'tt1000121' ) ) );
	}
	$plan                                              = lunara_name_film_days( $keys, $date );
	$GLOBALS['site']['options'][ LUNARA_NAME_FILM_DAYS ] = $plan;
	$at      = lunara_name_film_day( $plan['start'], $date );
	$film    = $plan['order'][ $at ];
	$change += null !== $next && $next !== $film && 'tt1000121' !== $next ? 1 : 0;
	$next    = $plan['order'][ $at + 1 ];
	$early  += in_array( $film, array_slice( $shown, 10 - count( $keys ) ), true ) ? 1 : 0;
	$shown[] = $film;
}
same( array( $change, $early ), array( 0, 0 ), 'In a year with a build on each day, the film of tomorrow never changes, and no film comes back before all others had their day, but for the new ones that wait' );
same( array_filter( range( 0, 300, 7 ), static fn( $n ) => ! in_array( "new{$n}", $shown, true ) ), array(), 'Each new film had its day' );
film_run( LUNARA_NAME_FILM_EVENT );

// 7. A build that fails changes nothing for a visitor.
$GLOBALS['site']['today'] = '2027-03-10';
unset( $GLOBALS['site']['options'][ LUNARA_NAME_FILM_DAYS ], $GLOBALS['site']['reviews'][141] );
film_run( LUNARA_REVIEW_WALL_EVENT );
film_run( LUNARA_NAME_FILM_EVENT );
$state                      = lunara_name_film_state();
$folder                     = $GLOBALS['site']['uploads'];
$GLOBALS['site']['uploads'] = __FILE__;
film_run( LUNARA_NAME_FILM_EVENT );
same( array( lunara_name_film_state(), film_planned() ), array( $state, DAY_IN_SECONDS ), 'The last list stays, and the next try is tomorrow' );
unset( $GLOBALS['site']['options'][ LUNARA_NAME_FILM_OPTION ] );
film_run( LUNARA_NAME_FILM_EVENT );
do_action( 'init' );
same( array( lunara_name_film_state(), film_planned() ), array( array(), false ), 'A first build that fails is not tried with each visit' );
$GLOBALS['site']['options'][ LUNARA_NAME_FILM_OPTION ]['failed'] -= 2 * DAY_IN_SECONDS;
do_action( 'init' );
same( film_planned(), 0, 'It is tried again a day later' );
$GLOBALS['site']['uploads'] = $folder;
foreach ( array( $first, $state['list'] ) as $file ) {
	touch( "{$folder}/lunara-film/{$file}", time() - 2 * WEEK_IN_SECONDS );
}
$GLOBALS['site']['options'][ LUNARA_NAME_FILM_OPTION ] = $state;
$GLOBALS['site']['reviews'][140]['title']              = 'Plain Canyon &#8211; Another take';
film_run( LUNARA_NAME_FILM_EVENT );
same( array( is_file( "{$folder}/lunara-film/{$state['list']}" ), glob( "{$folder}/lunara-film/*.part" ) ), array( true, array() ), 'The list before this one stays for a week' );
yes( ! array_diff( array( $state['list'], lunara_name_film_state()['list'] ), array_map( 'basename', glob( "{$folder}/lunara-film/films-*.json" ) ) ), 'Both lists are there' );

// 8. What the section prints.
$html = lunara_render_name_film();
$row  = film_rows()[102];
same( film_asks( $html ), array( 102, '2027-03-10', 'Three people stay for the winter, and the school learns more than they do.', array_map( static fn( $at ) => (int) preg_replace( '/\D/', '', lunara_name_film_data()['films'][ $at ][4] ), $row[9] ) ), 'The film of the day, its line and its four posters as links' );
yes( false !== strpos( $html, 'data-lunara-name-film="https://example.test/wp-content/uploads/lunara-film/' . lunara_name_film_state()['list'] . '"' ), 'It names the list' );
yes( false !== strpos( $html, 'src="https://image.tmdb.org/t/p/w342/poster-102.jpg"' ), 'A poster has its own address' );
same( array( substr_count( $html, '>Name the film</h2>' ), substr_count( $html, 'The first words of a review. Which film is it?' ), substr_count( $html, 'order' ) ), array( 1, 1, 0 ), 'It has its own words, and no place in an order' );
preg_match( '/data-puzzle="([^"]*)"/', $html, $puzzle );
$puzzle = json_decode( html_entity_decode( $puzzle[1], ENT_QUOTES ), true );
same( array( $puzzle['film'], array_map( 'array_keys', $puzzle['four'] ) ), array( $row, array_fill( 0, 4, array( 0, 5, 6 ) ) ), 'The script gets all facts of the film, and of the others only the name, the key and the poster' );
same( $GLOBALS['site']['assets'], array( 'lunara-name-film style', 'lunara-name-film script' ), 'It brings its stylesheet and its script' );
$GLOBALS['site']['today'] = '2027-03-11';
same( array_slice( film_asks( lunara_render_name_film() ), 0, 2 ), array( 103, '2027-03-11' ), 'The next day has the next film' );
$GLOBALS['site']['today'] = gmdate( 'Y-m-d', strtotime( '2027-03-10 UTC' ) + 36 * DAY_IN_SECONDS );
same( film_asks( lunara_render_name_film() )[0], 102, 'A site that builds nothing for weeks starts again with the first one' );
$GLOBALS['site']['today'] = '2027-03-10';

film_page( array(), array( 'name-the-film' => 'tt1000104' ) );
$sent = lunara_render_name_film( array( 'title' => 'Mine & yours', 'copy' => 'Two words' ) );
same( array_slice( film_asks( $sent ), 0, 3 ), array( 104, '', 'The tide comes in twice, and only one man counts it. Nobody in the film asks him why.' ), 'A link brings the film of a friend, which is not the film of the day, and the page does not say its name' );
yes( false !== strpos( $sent, '>Mine &amp; yours</h2>' ) && false !== strpos( $sent, '>Two words</p>' ), 'The words of a block are its own' );
film_page( array(), array( 'name-the-film' => 'tt14849194' ) );
same( array_slice( film_asks( lunara_render_name_film() ), 0, 2 ), array( 102, '2027-03-10' ), 'A friend can send the film of the day' );
foreach ( array( 'tt999', '', array( 'x' ) ) as $address ) {
	film_page( array(), array( 'name-the-film' => $address ) );
	same( film_asks( lunara_render_name_film() )[0], 102, 'Any other address brings the film of the day' );
}
film_page();
preg_match_all( '/ id="(lunara-name-film-\d+)"/', lunara_render_name_film() . lunara_render_name_film(), $ids );
same( count( array_unique( $ids[1] ) ), 2, 'Two sections on a page have two headings' );

// 9. Where it stands.
$block   = '<!-- wp:lunara/name-the-film /-->';
$canvas  = new WP_Post( 7, 'Reviews', $block, 'lunara_canvas' );
$visited = array(
	'Home'                               => array( array( 'front' => true ), array( true, true ) ),
	'Home in blocks, without the block'  => array( array( 'front' => true, 'canvas' => true ), array( false, false ) ),
	'Home in blocks, with the block'     => array( array( 'front' => true, 'canvas' => true, 'post' => new WP_Post( 1, 'Home', $block, 'page' ) ), array( false, true ) ),
	'Home with the block above the Wall' => array( array( 'front' => true, 'home' => $block, 'post' => new WP_Post( 1, 'Home', $block, 'page' ) ), array( false, true ) ),
	'a page with the block'              => array( array( 'post' => new WP_Post( 8, 'Games', $block, 'page' ) ), array( false, true ) ),
	'a page without it'                  => array( array( 'post' => new WP_Post( 8, 'Games', 'Hello', 'page' ) ), array( false, false ) ),
	'the Reviews page with the block'    => array( array( 'type' => 'review', 'archive' => $canvas ), array( false, true ) ),
	'the Reviews page without a layout'  => array( array( 'type' => 'review' ), array( false, false ) ),
	'a review'                           => array( array( 'post' => new WP_Post( 104, 'Amber Harbor' ) ), array( false, false ) ),
);
foreach ( $visited as $name => list( $page, $expected ) ) {
	film_page( $page );
	lunara_name_film_head();
	$head = $GLOBALS['site']['assets'];
	same( array( '' !== lunara_render_home_name_film(), array( 'lunara-name-film in the head' ) === $head ), $expected, "{$name}: the section under the Wall, and the stylesheet in the head" );
}
film_page( array( 'front' => true ) );
yes( false !== strpos( lunara_render_home_name_film(), ' style="--film-order:2;--film-order-phone:4"' ), 'On Home it takes the place of the Wall, on a computer and on a phone' );
yes( false !== strpos( lunara_section_name_film( array( 'title' => 'My own', 'copy' => '' ) ), '>My own</h2>' ), 'The block prints its title' );

// 10. The preview of a link that a reader sends.
$tags = array( 'og:title' => 'LUNARA FILM', 'og:url' => 'https://example.test/' );
film_page( array( 'front' => true ), array( 'name-the-film' => 'tt1000104' ) );
same( lunara_name_film_share_tags( $tags ), array( 'og:title' => 'Which film is it?', 'og:url' => 'https://example.test/?name-the-film=tt1000104', 'og:description' => '“The tide comes in twice, and only one man counts it. Nobody in ▇▇▇▇ asks him why.”' ), 'It asks the question, and hides the name' );
film_page( array( 'post' => new WP_Post( 8, 'Games', $block, 'page' ) ), array( 'name-the-film' => 'tt1000104' ) );
same( lunara_name_film_share_tags( $tags )['og:url'], 'https://example.test/games/?name-the-film=tt1000104', 'On any page with the block' );
foreach ( array( 'an unknown film' => array( array( 'front' => true ), array( 'name-the-film' => 'tt999' ) ), 'no film' => array( array( 'front' => true ), array() ), 'a page without the section' => array( array(), array( 'name-the-film' => 'tt1000104' ) ) ) as $name => list( $page, $address ) ) {
	film_page( $page, $address );
	same( lunara_name_film_share_tags( $tags ), $tags, "The preview stays as it is with {$name}" );
}

shell_exec( 'rm -rf ' . escapeshellarg( $folder ) );
echo "Name the film: {$checks} checks passed.\n";
