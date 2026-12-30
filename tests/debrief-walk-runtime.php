<?php
/**
 * Behavior contract for the Debrief scene of the homepage (inc/debrief-walk.php).
 *
 * Made-up reviews go through the real build, in a temporary uploads folder. The
 * checks are about which films the list holds, what each one says and where it
 * leads, when a build runs, what the page prints, and where the section stands.
 * Run with `--fixture <folder>` to build into a folder and print the section for
 * tests/debrief-walk-browser-runtime.js.
 */

declare( strict_types=1 );

require __DIR__ . '/debrief-stage-fixture.php';

const AAT_VERSION = '9.9.0';
const OBJECT      = 'OBJECT';
const TMDB        = 'https://image.tmdb.org/t/p/';

$fixture = '--fixture' === ( $argv[1] ?? '' );
$folder  = $fixture ? $argv[2] : sys_get_temp_dir() . '/lunara-walk-' . getmypid();

/* WordPress, as far as the build asks it beyond the stage. */
final class WP_Query {
	public $posts;
	public function __construct( $args ) { $this->posts = get_posts( $args ); }
}
final class Walk_Theme {
	public function get( $name ) { return $GLOBALS['stage']['version'] ?? '5.20.15'; }
}
function wp_get_theme() { return new Walk_Theme(); }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['folder'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_mkdir_p( $path ) { return is_dir( $path ) || ( ! is_file( $GLOBALS['folder'] ) && mkdir( $path, 0777, true ) ); }
function wp_delete_file( $file ) { unlink( $file ); }
function set_url_scheme( $url ) { return $url; }
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function wp_unique_id( $prefix ) { static $last = 0; return $prefix . ++$last; }
function wpautop( $text ) { return '<p>' . str_replace( "\n\n", '</p><p>', $text ) . '</p>'; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $key ) ); }
function get_page_by_path( $path ) { return get_post( 50 ); }
function lunara_home_canvas_is_active() { return ! empty( $GLOBALS['stage']['canvas home'] ); }
function lunara_home_front_page_id() { return get_post( 51 ); }
function lunara_is_full_spoiler_review( $id ) { return '1' === get_post_meta( $id, '_lunara_full_spoilers' ); }

require dirname( __DIR__ ) . '/inc/debrief-walk.php';
unset( $GLOBALS['stage']['hooks'][ LUNARA_CONNECT_FILMS_EVENT ][10] ); // The film map itself has its own test.

$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		throw new RuntimeException( "{$message}\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) );
	}
}
function yes( $value, string $message ): void { same( (bool) $value, true, $message ); }

/** A review with its three companions: film, number and note of each one. */
function walk_review( string $title, string $tt, array $three, array $fields = array() ): array {
	$notes = array();
	foreach ( array( '_lunara_theme_echo', '_lunara_counter_program', '_lunara_career_context' ) as $part => $field ) {
		list( $film, $number, $note ) = $three[ $part ] ?? array( '', '', '' );
		$notes[ $field ]              = '' === $film ? '' : "{$film} | https://www.imdb.com/title/{$number}/ — {$note}";
	}
	return array(
		'type'    => 'review',
		'title'   => $title,
		'content' => $fields['content'] ?? 'A film.',
		'fields'  => $fields + $notes + array(
			'_lunara_imdb_title_id'      => $tt,
			'_lunara_year'               => '2020',
			'_lunara_score'              => '4.5',
			'_lunara_tmdb_poster_url'    => TMDB . "w500/{$tt}.jpg",
			'_lunara_review_hero_banner' => TMDB . "original/{$tt}-wide.jpg",
		),
	);
}

/**
 * Five reviews. Low Candle leads to The Long Echo, which has a review. Bright Room
 * has none, and three reviews name it. Harbor names films with a page of the site.
 */
$GLOBALS['stage']['posts'] = array(
	20 => walk_review( 'Low Candle &#8211; The House That "Listens"', 'tt1000001', array( array( 'The Long Echo (1999)', 'tt1000002', 'Two sisters hear the same house.' ), array( 'Bright Room (2015)', 'tt1000003', 'The same night with every lamp on, and nobody in the film sees more for it.' ), array( 'First Match (2009)', 'tt1000004', 'The short film where the director learned to wait.' ) ), array( '_lunara_year' => '2026', '_lunara_score' => '3.5' ) ),
	19 => walk_review( 'The Long Echo &#8211; Two Rooms', 'tt1000002', array( array( 'Bright Room (2015)', 'tt1000003', 'A second look at the lamp.' ), array( 'Rope (1948)', 'tt1000007', 'One room is enough.' ), array( 'A Film Without a Number (1970)', '', '' ) ), array( '_lunara_year' => '1999', '_lunara_career_context' => 'A Film Without a Number (1970) — Nobody can look this one up.', '_lunara_review_hero_banner' => 'https://example.test/wp-content/uploads/echo-wide.jpg' ) ),
	// Its three films are pages of the site, and WordPress makes the marks of a title round.
	17 => walk_review( 'Harbor &#8211; The Tide Keeps Time', 'tt1000006', array(), array( 'theme_echo_movie' => '30', 'theme_echo_note' => "Winter's Rope (1948) tt1000007. Salt, rope and patience.", 'counter_program_movie' => '31', 'counter_program_note' => 'A city that never waits.', 'career_context_movie' => '32', 'career_context_note' => 'Her first boat.' ) ),
	// The newer of two reviews of one film tells its ending, so the older one speaks.
	16 => walk_review( 'Last Door &#8211; Again', 'tt1000010', array( array( 'Low Candle (2026)', 'tt1000001', 'The one who opens it is gone.' ), array( 'Harbor (2020)', 'tt1000006', 'The boat sinks.' ), array( 'Bright Room (2015)', 'tt1000003', 'She did it.' ) ), array( '_lunara_full_spoilers' => '1' ) ),
	15 => walk_review( 'Last Door &#8211; A Handle', 'tt1000010', array( array( 'Low Candle (2026)', 'tt1000001', 'Somebody listens at each door.' ), array( 'Harbor (2020)', 'tt1000006', 'Open air in place of a hall.' ), array( 'Bright Room (2015)', 'tt1000003', 'The light below the door comes from this room.' ) ) ),
	14 => walk_review( 'The Secret &#8211; It Was the Butler', 'tt1000011', array( array( 'Low Candle (2026)', 'tt1000001', 'He did it.' ), array( 'Harbor (2020)', 'tt1000006', 'They all did it.' ), array( 'Bright Room (2015)', 'tt1000003', 'Nobody did it.' ) ), array( 'content' => 'A full spoiler review.' ) ),
	13 => walk_review( 'Alone &#8211; No Company', 'tt1000005', array() ),
	30 => array( 'type' => 'movie', 'title' => 'Winter&#8217;s Rope', 'fields' => array( 'imdb_title_id' => 'tt1000007', 'release_year' => '1948' ) ),
	31 => array( 'type' => 'movie', 'title' => 'Metro', 'fields' => array( 'imdb_title_id' => 'tt1000012', 'release_year' => '2003' ) ),
	32 => array( 'type' => 'movie', 'title' => 'Dinghy', 'fields' => array( 'imdb_title_id' => 'tt1000008', 'release_year' => '1996' ) ),
	50 => array( 'type' => 'page', 'title' => 'The Debrief' ),
	51 => array( 'type' => 'page', 'title' => 'Home' ),
);
$GLOBALS['stage']['oscars']  = array( 'tt1000003' => array( 'noms' => 3, 'wins' => 1 ) );
$GLOBALS['stage']['scenes']  = array( 'tt1000003' => TMDB . 'original/room-wide.jpg', 'tt1000007' => TMDB . 'original/rope-wide.jpg', 'tt1000008' => TMDB . 'original/dinghy-wide.jpg', 'tt1000012' => TMDB . 'original/metro-wide.jpg' );
$GLOBALS['stage']['posters'] = array( 'tt1000004' => TMDB . 'w500/match.jpg' );
$GLOBALS['stage']['points']  = array( 'room-wide.jpg' => array( .7, .4, true ), 'tt1000001-wide.jpg' => array( .35, .45 ) );

/** Runs a planned event. */
function walk_run(): void {
	unset( $GLOBALS['stage']['planned'][ LUNARA_DEBRIEF_WALK_EVENT ] );
	do_action( LUNARA_DEBRIEF_WALK_EVENT );
}
function walk_planned() { return $GLOBALS['stage']['planned'][ LUNARA_DEBRIEF_WALK_EVENT ] ?? null; }
/** The page that a visitor is on, and what it asks for in its head. */
function walk_head( $page, string $content = '', bool $canvas = false ): array {
	$GLOBALS['stage']['page']                   = $page;
	$GLOBALS['stage']['canvas home']            = $canvas;
	$GLOBALS['stage']['posts'][50]['content']   = $content;
	$GLOBALS['stage']['posts'][51]['content']   = $content;
	$GLOBALS['stage']['assets']                 = array();
	lunara_debrief_walk_head();
	return $GLOBALS['stage']['assets'];
}

if ( $fixture ) {
	$GLOBALS['stage']['now'] = strtotime( '2026-12-31 18:00 UTC' ); // Another day opens with another film.
	walk_run();
	$GLOBALS['stage']['page'] = 'front';
	echo json_encode( array( 'home' => lunara_render_home_debrief_walk(), 'list' => lunara_debrief_walk_state()['list'] ) );
	exit;
}

// 1. Before the first build.
same( array( lunara_render_debrief_walk(), walk_head( 'front' ) ), array( '', array() ), 'Before the first build the page has no section and no stylesheet' );
do_action( 'init' );
same( walk_planned(), 0, 'The first visit plans a build at once' );
walk_run();
$state = lunara_debrief_walk_state();
yes( $state && is_file( "{$folder}/lunara-walk/{$state['list']}" ), 'The build writes the list' );
$data  = lunara_debrief_walk_data();
$films = $data['films'];

// 2. The films.
$speaks = array_keys( array_filter( $films, static fn( $film ) => isset( $film['k'] ) ) );
sort( $speaks );
same( $speaks, array( 'tt1000001', 'tt1000002', 'tt1000006', 'tt1000010' ), 'A review speaks when it has three companions and does not tell the ending' );
same( array_column( $films['tt1000001']['k'], 0 ), array( 'tt1000002', 'tt1000003', 'tt1000004' ), 'The companions stand in the order of their parts' );
same( array( $films['tt1000001']['t'], $films['tt1000001']['y'], $films['tt1000001']['s'], $films['tt1000001']['h'], $films['tt1000001']['u'] ), array( 'Low Candle', 2026, 3.5, 'The House That “Listens”', '/reviews/film-20/' ), 'A review has its film, year, score, headline and address' );
same( array( $films['tt1000010']['h'], $films['tt1000010']['u'], $films['tt1000010']['k'][0][1] ), array( 'A Handle', '/reviews/film-15/', 'Somebody listens at each door.' ), 'Of two reviews the one speaks that keeps the ending to itself' );
yes( isset( $films['tt1000011'] ) && ! array_filter( $films, static fn( $film ) => false !== strpos( json_encode( $film ), 'did it' ) ), 'No note tells an ending' );
same( array_slice( $films['tt1000006']['k'][0], 0, 2 ), array( 'tt1000007', 'Salt, rope and patience.' ), 'A note does not begin with the title that stands above it, also when the marks of the title are round' );
same( array( $films['tt1000002']['k'][2][1], $films[ $films['tt1000002']['k'][2][0] ] ), array( 'Nobody can look this one up.', array( 't' => 'A Film Without a Number', 'y' => 1970, 'u' => '', 'm' => 0 ) ), 'A film without a number has its name and no link' );

// 3. Where a companion leads.
same( array( $films['tt1000002']['u'], isset( $films['tt1000002']['m'] ) ), array( '/reviews/film-19/', false ), 'A companion with a review leads to it' );
same( array( $films['tt1000003']['u'], $films['tt1000003']['m'] ), array( '/oscars/title/tt1000003/', 1 ), 'One with Oscar nominations leads to its page there' );
same( array( $films['tt1000007']['u'], $films['tt1000007']['m'] ), array( '/movies/film-30/', 1 ), 'One that a review links to a film page leads there, also when another review does not link it' );
same( array( $films['tt1000004']['u'], $films['tt1000004']['m'] ), array( 'https://www.imdb.com/title/tt1000004/', 2 ), 'All others lead to IMDb' );

// 4. The pictures.
same( array( $films['tt1000001']['p'], $films['tt1000001']['at'] ), array( '/tt1000001-wide.jpg', array( .35, .45 ) ), 'A frame at TMDB is its path, with the point that stays in view' );
same( $films['tt1000003']['at'], array( .7, .4 ), 'The point is two numbers' );
same( $films['tt1000002']['p'], 'https://example.test/wp-content/uploads/echo-wide.jpg?w=1280&quality=86&ssl=1', 'An upload has its address' );
same( array( $films['tt1000001']['c'], isset( $films['tt1000003']['c'] ) ), array( '/tt1000001.jpg', false ), 'A film has its poster too, when there is one' );
same( array( $films['tt1000004']['c'], isset( $films['tt1000004']['p'] ), isset( $films['tt1000004']['at'] ) ), array( '/match.jpg', false, false ), 'A film without a frame has only its poster' );
same( $data['picture'], 'https://i0.wp.com/image.tmdb.org/t/p/original%s?w=1280&quality=86&ssl=1', 'The list says how to ask for a picture' );
same( array( lunara_debrief_walk_address( $data, $films['tt1000001']['p'], 1920 ), lunara_debrief_walk_address( $data, $films['tt1000002']['p'], 2560 ) ), array( 'https://i0.wp.com/image.tmdb.org/t/p/original/tt1000001-wide.jpg?w=1920&quality=86&ssl=1', 'https://example.test/wp-content/uploads/echo-wide.jpg?w=2560&quality=86&ssl=1' ), 'Each picture comes in the width that the screen needs' );
same( $data['roles'], array( 'Theme Echo', 'Counter Program', 'Career Context' ), 'The three parts have their names' );
same( array( $data['first'], array_diff( $data['first'], $speaks ) ), array( lunara_debrief_walk_first( $films ), array() ), 'The list has the films that open the scene, and each one has a Debrief' );

// 5. The words on the gold lines.
same( array_map( static fn( $one ) => $one[2], $films['tt1000001']['k'] ), array( 'Same idea', 'The opposite', 'A close relative' ), 'Each line says in plain words why the film stands there' );
$why = static fn( $key, $other, $note, $people, $others = array() ) => lunara_debrief_walk_reason( $key, $other, $note, $people, $others );
same( $why( 'tt10640346', 'tt2582802', 'Any note.', array() ), array( 'Same director', 'Damien Chazelle' ), 'A pair that was read by eye has its reason and its person' );
same( $why( 'tt1', 'tt2', 'Any note.', array( 'Ana Lind', 'Bo Ek' ), array( 'Bo Ek' ) ), array( 'Same director', 'Bo Ek' ), 'A newer review: the two films have one director' );
same( $why( 'tt1', 'tt2', 'Any note.', array( 'Ana Lind', 'Bo Ek' ), array( 'Ana Lind', 'Bo Ek' ) ), array( 'Same directors', 'Ana Lind & Bo Ek' ), 'Or both of them' );
same( $why( 'tt1', 'tt2', 'Lind’s first film. It is short.', array( 'Ana Lind' ) ), array( 'Same filmmaker', 'Ana Lind' ), 'The note begins with the work of the director' );
same( $why( 'tt1', 'tt2', 'A film that Lind loves. Lind’s own came later.', array( 'Ana Lind' ) ), array( 'A close relative', '' ), 'Without a sure reason it claims no person' );

// 6. When a build runs.
do_action( 'init' );
same( walk_planned(), null, 'A site with a list plans nothing' );
do_action( LUNARA_CONNECT_FILMS_EVENT );
same( walk_planned(), 60, 'The build of the film map, which follows each change of a review or a note, plans one' );
unset( $GLOBALS['stage']['planned'][ LUNARA_DEBRIEF_WALK_EVENT ] );
lunara_debrief_walk_on_meta( 1, 20, '_lunara_score' );
lunara_debrief_walk_on_meta( 1, 50, '_lunara_review_hero_banner' );
same( walk_planned(), null, 'Another field, or the field of another kind of page, does not' );
lunara_debrief_walk_on_meta( 1, 20, '_lunara_review_hero_banner' );
same( walk_planned(), 60, 'A new picture at the top of a review does' );
walk_run();
same( lunara_debrief_walk_state(), $state, 'The same reviews make the same list' );
$GLOBALS['stage']['version'] = '5.21.0';
do_action( 'init' );
same( array( walk_planned(), '' !== lunara_render_debrief_walk() ), array( 0, true ), 'A release can bring better pictures, so it plans a build, and the page keeps its section until then' );
$GLOBALS['stage']['posts'][20]['title'] = 'Low Candle &#8211; Another Take';
walk_run();
$next = lunara_debrief_walk_state();
yes( $next['list'] !== $state['list'] && is_file( "{$folder}/lunara-walk/{$state['list']}" ), 'A page in a cache still finds the list before this one' );
same( lunara_debrief_walk_data()['films']['tt1000001']['h'], 'Another Take', 'The new list has the new words' );
$written = $folder;
$folder  = __FILE__; // Nothing can be written into a file.
walk_run();
same( array( lunara_debrief_walk_state(), walk_planned() ), array( $next, DAY_IN_SECONDS ), 'A build that cannot write keeps the last list, and tries again a day later' );
$folder = $written;

// 7. The films that open the scene.
$all   = array_fill_keys( LUNARA_DEBRIEF_WALK_FIRST, array( 'k' => array(), 'p' => '/a.jpg' ) );
$first = lunara_debrief_walk_first( $all );
$row   = array_map( static fn( $day ) => lunara_debrief_walk_today( $first, gmdate( 'Y-m-d', strtotime( LUNARA_DEBRIEF_WALK_BEGIN . ' UTC' ) + $day * DAY_IN_SECONDS ) ), range( 0, 36 ) );
same( array( $row[0][0], count( array_unique( array_column( $row, 0 ) ) ), $row[36] ), array( 'tt10640346', 36, $row[0] ), 'Babylon begins, each day has another film, and after 36 days they begin again' );
same( array( count( array_unique( $row[30] ) ), $row[30][1] ), array( LUNARA_DEBRIEF_WALK_ROW, $row[31][0] ), 'The films of the next days stand in the row, also at the end of the list' );
same( lunara_debrief_walk_today( $first, '2020-01-01' ), array_slice( array_merge( $first, $first ), array_search( lunara_debrief_walk_today( $first, '2020-01-01' )[0], $first, true ), LUNARA_DEBRIEF_WALK_ROW ), 'A clock that is wrong still finds a film' );
unset( $all['tt10640346']['p'], $all['tt0477348']['k'] );
same( array_slice( lunara_debrief_walk_first( $all ), 0, 1 ), array( 'tt0118694' ), 'A film that lost its frame or its Debrief does not open the scene' );
same( lunara_debrief_walk_today( lunara_debrief_walk_first( array( 'tt1' => array( 'p' => '/a.jpg' ) ) ), '2027-01-01' ), array(), 'Without a review no film opens it' );
same( lunara_debrief_walk_first( $films ), array_values( array_filter( array_keys( $films ), static fn( $key ) => isset( $films[ $key ]['k'], $films[ $key ]['p'] ) ) ), 'When all chosen films are gone, the other reviews open it' );

// 8. What the page prints.
$html = lunara_render_debrief_walk();
preg_match( '/ data-start="([^"]+)"/', $html, $start );
$film = lunara_debrief_walk_data()['films'][ $start[1] ];
yes( false !== strpos( $html, 'data-lunara-debrief-walk="https://example.test/wp-content/uploads/lunara-walk/' . $next['list'] . '"' ), 'It names the list' );
yes( false !== strpos( $html, '<span>Seen ' . $film['t'] . '?</span> <span>Watch these 3 next.</span></h2>' ), 'Its title says at once what it is for' );
same( array( lunara_debrief_walk_asks( 'Babylon' ), lunara_debrief_walk_asks( 'O Brother, Where Art Thou?' ) ), array( 'Seen Babylon?', 'Seen O Brother, Where Art Thou?' ), 'A title that is a question has one mark' );
$scene = strstr( strstr( $html, 'lunara-debrief-walk-stage' ), '<noscript>', true );
yes( false !== strpos( $scene, 'href="' . $film['u'] . '">Read the review</a>' ) && false !== strpos( $scene, 'src="' . esc_url( lunara_debrief_walk_address( $data, $film['p'], 1280 ) ) . '"' ) && false !== strpos( $scene, 'src="' . esc_url( lunara_debrief_walk_address( $data, $film['c'], 480 ) ) . '"' ), 'The first film is there with its scene, its poster and the way to its review' );
yes( false !== strpos( $scene, 'aria-label="' . $film['s'] . ' out of 5 stars"' ) && false !== strpos( $scene, '</span> from Lunara Film</p>' ), 'The stars say whose score they are' );
$listed = lunara_debrief_walk_data()['films'];
preg_match_all( '/<li><a href="([^"]+)" data-film="([^"]+)">/', $html, $offers, PREG_SET_ORDER );
same( array( array_column( $offers, 2 )[0], array_filter( $offers, static fn( $one ) => $one[1] !== $listed[ $one[2] ]['u'] ), count( $offers ) ), array( $start[1], array(), count( $data['first'] ) ), 'Without a script each film of the row leads to its review' );
$plain = html_entity_decode( strip_tags( strstr( strstr( $html, '<noscript>' ), '</noscript>', true ) ), ENT_QUOTES );
same( count( array_filter( $film['k'], static fn( $pair ) => false !== strpos( $plain, $pair[1] ) ) ), 3, 'A reader without a script has the three notes' );
yes( false !== strpos( $html, '>How the Debrief works</a>' ), 'It leads to the page about the Debrief' );
yes( false === strpos( $html, '--walk-order' ), 'It has no place in an order' );
$own = lunara_section_debrief_walk( array( 'title' => 'Mine & yours', 'copy' => 'Two words' ) );
yes( false !== strpos( $own, '<p><b>Mine &amp; yours</b> Two words</p>' ), 'The words of a block are its own' );
$GLOBALS['stage']['page'] = 'debrief';
yes( false === strpos( lunara_render_debrief_walk(), 'How the Debrief works' ), 'The page about the Debrief has no link to itself' );

// 9. Where it stands.
$block = '<!-- wp:lunara/debrief-walk /-->';
foreach ( array(
	'Home'                                => array( 'front', '', false, true, true ),
	'Home in blocks, without the block'   => array( 'front', '', true, false, false ),
	'Home that holds the block'           => array( 'front', $block, false, false, false ),
	'a page with the block'               => array( 50, $block, false, false, true ),
	'a page without it'                   => array( 50, 'Hello', false, false, false ),
	'a review'                            => array( 20, '', false, false, false ),
) as $name => list( $page, $content, $canvas, $itself, $head ) ) {
	$asked = walk_head( $page, $content, $canvas );
	same( array( '' !== lunara_render_home_debrief_walk(), array( 'lunara-debrief-walk in the head' ) === $asked ), array( $itself, $head ), "{$name}: the section by itself, and the stylesheet in the head" );
}
walk_head( 'front' );
$GLOBALS['stage']['mods']['lunara_home_section_order'] = 'hero,dispatch,featured';
yes( preg_match( '/ style="--walk-order:(\d+);--walk-order-phone:\d+"/', lunara_render_home_debrief_walk(), $place ) && lunara_get_home_section_order_map()['featured'] === (int) $place[1], 'On Home it takes the place of the reviews' );
same( array_slice( $GLOBALS['stage']['assets'], -1 ), array( 'lunara-debrief-walk script after lunara-page-lifecycle' ), 'It brings its script' );

array_map( 'unlink', glob( "{$folder}/lunara-walk/*" ) );
rmdir( "{$folder}/lunara-walk" );
rmdir( $folder );
echo "Debrief walk: {$checks} checks passed.\n";
