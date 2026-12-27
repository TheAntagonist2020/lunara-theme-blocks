<?php
/**
 * Behavior contract for "Live names" (inc/live-names.php).
 *
 * A small site of made-up reviews and articles goes through the real build in a
 * temporary uploads folder, together with a small Oscars record in the shape of
 * the plugin's file. Its texts hold one case of every rule: a last name alone, a
 * name that two people of the record share, a word that is also a name, a title
 * that begins another title. Run with `--fixture <folder>` to build into a
 * folder and print the pages for tests/live-names-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
define( 'MB_IN_BYTES', 1048576 );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

class WP_Post {
	public $ID, $post_type, $post_status = 'publish', $post_title, $post_content, $post_date;
	public function __construct( int $id, array $piece ) {
		list( $this->ID, $this->post_type, $this->post_title, $this->post_content, $this->post_date ) = array( $id, $piece['type'], $piece['title'], $piece['text'], $piece['date'] . ' 09:00:00' );
	}
}

/** Pieces leave newest first. */
class WP_Query {
	public $posts = array();
	public function __construct( array $args ) {
		foreach ( $GLOBALS['town']['pieces'] as $id => $piece ) {
			if ( in_array( $piece['type'], (array) $args['post_type'], true ) ) {
				$this->posts[] = get_post( $id );
			}
		}
		usort( $this->posts, static fn( $a, $b ) => strcmp( $b->post_date, $a->post_date ) );
	}
}

/** The Oscars record and its portraits, as far as the names read them. */
final class AAT_Atlas {
	const FACES_MAX = 2;
	public static $asked = array();
	public static function data() { return $GLOBALS['town']['record']; }
	public static function faces( $ids ) {
		self::$asked[] = count( $ids );
		$faces = array_intersect_key( $GLOBALS['town']['faces'], array_flip( $ids ) );
		return array( 'faces' => $faces, 'sets' => array_map( static fn( $url ) => $url . ' 200w', $faces ) );
	}
}

/** @return string A few sentences that name nobody, so that a text is long enough to scroll. */
function town_quiet( int $times ): string {
	return str_repeat( ' The light moves over the wall, and the water keeps its own time.', $times );
}

/** @return array<int,array<string,mixed>> Reviews and articles, by ID. */
function town_pieces(): array {
	$review  = static function ( string $title, int $year, string $director, float $score, string $text, array $fields = array() ) {
		return array( 'type' => 'review', 'title' => $title, 'text' => $text, 'date' => ( $year + 5 ) . '-03-01', 'fields' => $fields + array( '_lunara_year' => $year ? (string) $year : '', '_lunara_director' => $director, '_lunara_score' => (string) $score ) );
	};
	$article = static function ( string $title, string $date, string $text ) {
		return array( 'type' => 'journal', 'title' => $title, 'text' => $text, 'date' => $date, 'fields' => array() );
	};
	$pieces  = array(
		101 => $review( 'Night Harbor &#8211; A Light', 2010, 'Ada Villiers', 4.5, "Ruth Calder plays the pilot as a woman who counts every wave before she speaks.\n\nAda Villiers holds the shot until the harbor goes quiet, and then a little longer. Night Harbor never hurries." ),
		102 => $review( 'Tide &#8211; A Clock', 2015, 'Ada Villiers', 3, "The tide is the plot. Villiers lets it in slowly, and <em>Night Harbor</em> lends it a lamp." ),
		103 => $review( 'The Long Field &#8211; A Walk', 2020, 'Ada Villiers', 4, "Ada Winter wrote the letters that hold this film together, line by careful line.\n\nRuth Calder reads them." ),
		104 => $review( 'Copper Moon &#8211; A Debt', 2001, 'Omar Reyes', 5, "Tom Birch gives the script a second ending that nobody asked for." . town_quiet( 12 ) . "\n\nRuth Calder waits for it at the edge of every frame, and \"never\" blinks." . town_quiet( 12 ) . "\n\nChris Hale stands behind her in almost every scene." . town_quiet( 6 ) . "\n\nPeter O&#8217;Dell pays for the coffee." . town_quiet( 24 ) ),
		105 => $review( 'Glass Orchard &#8211; A Call', 1998, 'Omar Reyes and Ana Flores', 2.5, "Jonathan Villiers has no part in this. Ana Flores has, as a voice on the telephone that never rings twice." ),
		106 => $review( 'Red Door &#8211; A House', 1977, 'Iris Stone', 3.5, "Iris Stone builds a house of stone and then forgets the door. Stone by stone it falls down." ),
		107 => $review( 'Harbor Lights: Homecoming &#8211; A Return', 2004, 'Élodie Marchand', 3, 'Nobody comes home in this one, and that is the joke.' ),
		108 => $review( 'Last Winter &#8211; The Ending', 2012, '', 4, "Ruth Calder dies in the last scene, and the film knows it from the start." . town_quiet( 20 ), array( '_lunara_review_spoiler_mode' => 'full_spoiler' ) ),
		201 => $article(
			'The Harbor Calls Again',
			'2026-04-05',
			'<!-- wp:paragraph --><p>This began with one lamp on a wet wall.' . town_quiet( 5 ) . '</p><!-- /wp:paragraph -->'
			. '<h2>Night Harbor and Ruth Calder</h2>'
			. '<p><em>Night Harbor</em> comes back to the cinemas this spring.' . town_quiet( 5 ) . '</p>'
			. '<p>Ruth Calder has not seen it since the first night.' . town_quiet( 5 ) . '</p>'
			. '<p>Ada Villiers has. Villiers keeps a print at home, and Ada Villiers runs it once a year.' . town_quiet( 5 ) . '</p>'
			. '<p>Omar Reyes lent her the projector.' . town_quiet( 5 ) . '</p>'
			. '<p>Ruth Calder laughs about that projector.' . town_quiet( 5 ) . '</p>'
			. '<figure style="height:700px;margin:40px 0"></figure>'
			. '<p>Ada Winter will write the new scenes.' . town_quiet( 6 ) . '</p>'
			. '<p>Zendaya said no, and Chris Hale said it twice.' . town_quiet( 6 ) . '</p>'
			. '<p><em>Silent Ferry</em> sails in the autumn.' . town_quiet( 6 ) . '</p>'
			. '<p>Omar Reyes will be there with the projector.' . town_quiet( 9 ) . '</p>'
		),
		202 => $article( 'A Ferry Without a Captain', '2026-02-10', '<p><em>Silent Ferry</em> has no captain yet. <em>Variety</em> reports that Chris Hale read the script twice.</p>' ),
		203 => $article( 'Winter Is a "Person"', '2026-03-20', '<p>Ada Winter will write <em>Silent Ferry</em>, and <em>Paper Boats</em> after it. Zendaya said no. Tom Birch, who won for <em>Copper Moon</em>, said yes.</p>' ),
		204 => $article( 'Small Print', '2026-01-15', '<p>Will Reyes ever answer? The street is Ada Street, and Ada Street is quiet. Élodie Marchand lives there. Sam Cole Jr. sings, and the band is from <em>Old Mill</em>. Rosa del Mar, Kwon Min-seo and Ida Birch wait outside.</p>' ),
		205 => $article( 'Smaller Print', '2026-01-16', '<p>Will Reyes ever answer the phone? Nobody on Ada Street knows. Elodie Marchand calls again, and Sam Cole Jr. sings as in <em>Old Mill</em>. Will he stay?</p>' ),
		206 => $article( 'One Line', '2026-01-17', '<p>Ruth Calder has a new coat.</p>' ),
	);
	foreach ( $pieces as $id => $piece ) {
		if ( 'review' === $piece['type'] ) {
			$pieces[ $id ]['fields'] += array( '_lunara_imdb_title_id' => 'tt1000' . $id, '_lunara_tmdb_poster_url' => "https://image.tmdb.org/t/p/w780/poster-{$id}.jpg" );
		}
	}
	return $pieces;
}

/**
 * The record in the shape of the plugin's file: the films and the people stand
 * in the order in which the credits meet them for the first time.
 *
 * @param array<int,array{0:int,1:string,2:string,3:bool,4:array<string,string>}> $nominations Year, race, film with its number, whether it won, IMDb ID => name.
 * @param int[]                                                                   $unofficial  The rows of which the Academy says that they are no nomination.
 */
function town_record( array $nominations, array $unofficial ): array {
	$races = array( 'sound' => 'Sound', 'effects' => 'Visual Effects', 'writing' => 'Original Writing', 'actor' => 'Actor', 'actress' => 'Actress', 'supporting-actress' => 'Supporting Actress', 'directing' => 'Directing', 'picture' => 'Best Picture', 'international' => 'International', 'honorary' => 'Honorary' );
	$keys  = array_keys( $races );
	$list  = array( 'films' => array(), 'names' => array() );
	$token = static function ( string $kind, string $id, string $name ) use ( &$list ) {
		$at = array_search( $id, array_keys( $list[ $kind ] ), true );
		if ( false === $at ) {
			$list[ $kind ][ $id ] = $name;
			return '*';
		}
		return base_convert( (string) $at, 10, 36 );
	};
	$years = array();
	$race  = '';
	$won   = '';
	$rows  = array();
	foreach ( $nominations as list( $year, $group, $film, $winner, $people ) ) {
		$years[ $year ] = ( $years[ $year ] ?? 0 ) + 1;
		$race          .= chr( 35 + (int) array_search( $group, $keys, true ) );
		$won           .= $winner ? '1' : '0';
		$row            = array( '' === $film ? '' : $token( 'films', ...explode( ' ', $film, 2 ) ) );
		foreach ( $people as $id => $name ) {
			$row[] = $token( 'names', $id, $name );
		}
		$rows[] = implode( ',', $row );
	}
	$pack = static fn( $names ) => array(
		'names' => implode( '|', $names ),
		'ids'   => implode( '|', array_map( static fn( $id ) => 0 === strpos( $id, 'co' ) ? 'c.' . substr( $id, 2 ) : base_convert( substr( $id, 2 ), 10, 36 ), array_keys( $names ) ) ),
	);
	return array(
		'ceremonies' => array_map( static fn( $year, $count ) => array( $year - 1928, $year, '', $count ), array_keys( $years ), $years ),
		'groups'     => array_map( static fn( $key, $label ) => array( $key, $label ), $keys, $races ),
		'races'      => array_map( static fn( $n ) => array( $keys[ $n ], $races[ $keys[ $n ] ], $n ), array_keys( $keys ) ),
		'race'       => $race,
		'won'        => $won,
		'unofficial' => $unofficial,
		'credits'    => implode( ';', $rows ),
		'films'      => $pack( $list['films'] ),
		'names'      => $pack( $list['names'] ),
	);
}

$GLOBALS['town'] = array(
	'pieces'  => town_pieces(),
	'record'  => town_record(
		array(
			array( 1950, 'sound', 'tt3000001 Far Bell', false, array( 'nm0000031' => 'Tom Birch' ) ),
			array( 1962, 'sound', 'tt3000004 Slow Rain', false, array( 'nm0000033' => 'Will Marsh', 'nm0000034' => 'Ida Birch' ) ),
			array( 1988, 'effects', 'tt3000002 Storm Glass', false, array( 'nm0000041' => 'Chris Hale' ) ),
			array( 2001, 'writing', 'tt1000104 Copper Moon', true, array( 'nm0000032' => 'Tom Birch' ) ),
			array( 2001, 'actress', 'tt1000104 Copper Moon', false, array( 'nm0000051' => 'Ruth Calder' ) ),
			array( 2001, 'actor', 'tt1000104 Copper Moon', false, array( 'nm0000071' => "Peter O'Dell" ) ),
			array( 2010, 'actress', 'tt1000101 Night Harbor', false, array( 'nm0000051' => 'Ruth Calder' ) ),
			array( 2010, 'supporting-actress', 'tt1000101 Night Harbor', true, array( 'nm0000051' => 'Ruth Calder' ) ),
			array( 2010, 'directing', 'tt1000101 Night Harbor', true, array( 'nm0000061' => 'Ada Villiers' ) ),
			array( 2010, 'picture', 'tt1000101 Night Harbor', false, array( 'co2' => 'Harbor Pictures', 'nm0000061' => 'Ada Villiers' ) ),
			array( 2012, 'sound', 'tt3000003 Low Song', false, array( 'nm0000081' => 'Sam Cole Jr.' ) ),
			array( 2020, 'directing', 'tt1000103 The Long Field', false, array( 'nm0000061' => 'Ada Villiers' ) ),
			array( 2020, 'international', 'tt3000005 Two Rivers', false, array( 'nm0000091' => 'Ada Street' ) ),
			array( 2020, 'actress', 'tt3000006 High Water', false, array( 'nm0000092' => 'Rosa Del Mar', 'nm0000093' => 'Kwon Min Seo' ) ),
			array( 2020, 'honorary', '', true, array( 'nm0000051' => 'Ruth Calder' ) ),
		),
		array( 6 )
	),
	'faces'   => array( 'nm0000051' => 'https://i0.wp.com/example.test/wp-content/uploads/ruth.jpg?fit=600%2C900&amp;ssl=1', 'nm0000061' => 'https://example.test/wp-content/uploads/ada.jpg' ),
	'options' => array(),
	'busy'    => array(),
	'planned' => array(),
	'uploads' => sys_get_temp_dir() . '/lunara-names-' . getmypid(),
	'assets'  => array(),
	'filters' => array(),
	'page'    => array( 'id' => 201 ),
);

/* WordPress, as far as the names use it. */
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['town']['filters'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10 ) { $GLOBALS['town']['filters'][ $hook ][] = $callback; }
function apply_filters( $hook, $value ) { return $value; }
function get_option( $key, $default = false ) { return $GLOBALS['town']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) {
	$hook = ( isset( $GLOBALS['town']['options'][ $key ] ) ? 'update' : 'add' ) . '_option_' . $key;
	$GLOBALS['town']['options'][ $key ] = $value;
	town_happens( $hook );
}
function town_happens( string $hook ): void { array_map( static fn( $callback ) => $callback(), $GLOBALS['town']['filters'][ $hook ] ?? array() ); }
function get_transient( $key ) { return $GLOBALS['town']['busy'][ $key ] ?? false; }
function set_transient( $key, $value, $seconds ) { $GLOBALS['town']['busy'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['town']['busy'][ $key ] ); }
function wp_next_scheduled( $event ) { return $GLOBALS['town']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['town']['planned'][ $event ] = $time; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['town']['uploads'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || ( ! is_file( $GLOBALS['town']['uploads'] ) && mkdir( $folder, 0777, true ) ); }
function wp_delete_file( $file ) { unlink( $file ); }
function set_url_scheme( $url ) { return $url; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function get_post( $id ) { return isset( $GLOBALS['town']['pieces'][ $id ] ) ? new WP_Post( $id, $GLOBALS['town']['pieces'][ $id ] ) : null; }
function get_the_title( $post ) { return $post->post_title; }
function get_the_ID() { return $GLOBALS['town']['page']['shown'] ?? get_queried_object_id(); }
function get_queried_object_id() { return $GLOBALS['town']['page']['id']; }
function get_queried_object() { return get_post( get_queried_object_id() ); }
function is_singular( $types ) { return in_array( $GLOBALS['town']['page']['type'] ?? get_queried_object()->post_type, $types, true ); }
function is_feed() { return $GLOBALS['town']['page']['feed'] ?? false; }
function in_the_loop() { return $GLOBALS['town']['page']['loop'] ?? true; }
function is_main_query() { return true; }
function post_password_required( $id ) { return $GLOBALS['town']['page']['locked'] ?? false; }
function get_permalink( $post ) { return home_url( ( 'review' === $post->post_type ? '/reviews/film-' : '/journal/story-' ) . $post->ID . '/' ); }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['town']['pieces'][ $id ]['fields'][ $key ] ?? ''; }
function taxonomy_exists( $name ) { return 'lunara_director' === $name; }
function get_terms( $args ) { return array( (object) array( 'name' => 'Omar Reyes and Ana Flores', 'slug' => 'reyes-flores' ), (object) array( 'name' => 'Omar Reyes', 'slug' => 'omar-reyes' ), (object) array( 'name' => 'Ada Villiers', 'slug' => 'ada-villiers' ) ); }
function get_term_link( $term ) { return home_url( '/director/' . $term->slug . '/' ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( $args, $url ) { return strtok( $url, '?' ) . '?' . http_build_query( $args ); }
function wp_html_split( $html ) { return preg_split( '/(<!--.*?-->|<[^>]*>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_strip_all_tags( $text ) { return strip_tags( (string) $text ); }
function wpautop( $text ) { return '<p>' . str_replace( "\n\n", '</p><p>', trim( $text ) ) . '</p>'; }
function wptexturize( $text ) { return preg_replace( array( '/(^|\s)"/', '/"/', "/'/" ), array( '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
function remove_accents( $text ) { return strtr( $text, array( 'É' => 'E', 'é' => 'e', 'ó' => 'o' ) ); }
function absint( $number ) { return abs( (int) $number ); }
function __( $text ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', $url ); }
function wp_enqueue_script( $name ) { $GLOBALS['town']['assets'][] = "{$name} script"; }
function wp_script_add_data() {}
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['town']['assets'][] = "{$name} head"; }

/** Take functions out of a theme file. */
function town_borrow( string $file, string ...$names ): void {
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
town_borrow( 'inc/setup.php', 'lunara_resize_tmdb_image_url', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_image_source_size_from_url' );
town_borrow( 'inc/review-rendering.php', 'lunara_is_full_spoiler_review' );
require dirname( __DIR__ ) . '/inc/helpers.php';
require dirname( __DIR__ ) . '/inc/review-display-meta.php';
require dirname( __DIR__ ) . '/inc/home-running-order.php';
require dirname( __DIR__ ) . '/inc/review-wall.php';
require dirname( __DIR__ ) . '/inc/connect-films.php';
require dirname( __DIR__ ) . '/inc/live-names.php';

/** The film map of the Debrief page (inc/connect-films.php) knows one film that no review is about. */
function town_map(): void {
	wp_mkdir_p( $GLOBALS['town']['uploads'] . '/lunara-connect' );
	file_put_contents( $GLOBALS['town']['uploads'] . '/lunara-connect/films.json', json_encode( array( 'reviewed' => 0, 'pairs' => array( array( 0, 0 ) ), 'films' => array( array( 'Old Mill', 1959, 'tt2000001', '/oscars/title/tt2000001/', '/old-mill.jpg', 0, 0, 0 ) ) ) ) );
	update_option( LUNARA_CONNECT_FILMS_OPTION, array( 'format' => LUNARA_CONNECT_FILMS_FORMAT, 'list' => 'films.json' ) );
}
function town_build(): void {
	$GLOBALS['town']['planned'] = array();
	lunara_live_names_build();
}
/** @return int|false Seconds until the planned build. */
function town_planned() {
	return isset( $GLOBALS['town']['planned'][ LUNARA_LIVE_NAMES_EVENT ] ) ? $GLOBALS['town']['planned'][ LUNARA_LIVE_NAMES_EVENT ] - time() : false;
}
/** What a build wrote: 'list' or 'fine'. */
function town_file( string $kind = 'list' ): array {
	return json_decode( (string) file_get_contents( $GLOBALS['town']['uploads'] . '/lunara-names/' . lunara_live_names_state()[ $kind ] ), true );
}
/** The text of a page, as a visitor gets it. */
function town_page( int $id, string $html = '', array $page = array() ): string {
	$GLOBALS['town']['page'] = array( 'id' => $id ) + $page;
	$text                    = '' === $html ? $GLOBALS['town']['pieces'][ $id ]['text'] : $html;
	return lunara_live_names_in_text( false === strpos( $text, '<p>' ) ? wpautop( $text ) : $text );
}
/** The marks on a page: "words > name", with a ' again' behind a later one. */
function town_marks( int $id, string $html = '', array $page = array() ): array {
	preg_match_all( '#<(a|span) class="lunara-name(-again)?"(?: href="([^"]*)")? data-lunara-name="([^"]*)">(.*?)</\1>#', town_page( $id, $html, $page ), $marks, PREG_SET_ORDER );
	return array_map( static fn( $mark ) => html_entity_decode( $mark[5] . ' > ' . $mark[4] . ( $mark[2] ? ' again' : '' ), ENT_QUOTES ), $marks );
}
/** What the list says about a person, in words. */
function town_person( string $name ): array {
	$list = town_file();
	$row  = $list['people'][ $name ];
	$film = static fn( $r ) => $list['reviews'][ $r ][0];
	return array( array_map( $film, $row[0] ), array_map( $film, $row[1] ), array_map( static fn( $a ) => $list['articles'][ $a ][0], $row[2] ), $row[3], $row[4], $row[5] );
}
function town_empty(): void {
	foreach ( array( '/*/*', '/*', '' ) as $what ) {
		foreach ( (array) glob( $GLOBALS['town']['uploads'] . $what ) as $path ) {
			is_dir( $path ) ? @rmdir( $path ) : unlink( $path );
		}
	}
}

if ( isset( $argv[1] ) && '--fixture' === $argv[1] ) {
	$GLOBALS['town']['uploads'] = $argv[2];
	town_map();
	town_build();
	$pages = array();
	foreach ( array( 104, 108, 201, 206 ) as $id ) {
		$post           = get_post( $id );
		$pages[ $id ] = array( 'type' => $post->post_type, 'url' => wp_make_link_relative( get_permalink( $post ) ), 'text' => town_page( $id ) );
	}
	echo json_encode( $pages );
	exit( 0 );
}

register_shutdown_function( 'town_empty' );
$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL: {$message}\n  got:      " . json_encode( $actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n  expected: " . json_encode( $expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
		exit( 1 );
	}
}
function yes( $value, string $message ): void { same( (bool) $value, true, $message ); }

// 1. Before the first build: the texts stay as they are, and one build is planned.
$text = $GLOBALS['town']['pieces'][201]['text'];
same( town_page( 201 ), $text, 'Before the first build a text stays as it is' );
lunara_live_names_script();
lunara_live_names_head();
same( $GLOBALS['town']['assets'], array(), 'And the page loads nothing for the names' );
lunara_live_names_ensure();
same( town_planned(), 0, 'The first build is planned for now' );
town_map();
town_build();
same( town_planned(), false, 'After it, no other build is planned' );

// 2. Who is in the list, and what it says.
$list = town_file();
$who  = array_keys( $list['people'] );
sort( $who );
same( $who, array( 'Ada Villiers', 'Ada Winter', 'Ana Flores', 'Chris Hale', 'Ida Birch', 'Iris Stone', 'Kwon Min-seo', 'Omar Reyes', "Peter O'Dell", 'Rosa del Mar', 'Ruth Calder', 'Sam Cole Jr.', 'Tom Birch', 'Zendaya', 'Élodie Marchand' ), 'Directors, the record, and names that two pieces write. No street, no "Will Reyes" from the start of a question, no "Jonathan Villiers" from one text' );
same( town_person( 'Ada Villiers' ), array( array( 'The Long Field', 'Tide', 'Night Harbor' ), array(), array( 'The Harbor Calls Again' ), '/director/ada-villiers/', 'nm0000061', array( 3, 1, array( array( '2010', 'Directing', 'Night Harbor', 1 ), array( '2020', 'Directing', 'The Long Field', 0 ), array( '2010', 'Best Picture', 'Night Harbor', 0 ) ) ) ), 'A director: the films by date, the articles, the archive, and the record with the win first' );
same( town_person( 'Ruth Calder' ), array( array(), array( 'The Long Field', 'Last Winter', 'Night Harbor', 'Copper Moon' ), array( 'The Harbor Calls Again', 'One Line' ), '/oscars/name/nm0000051/', 'nm0000051', array( 2, 1, array( array( '2010', 'Supporting Actress', 'Night Harbor', 1 ), array( '2001', 'Actress', 'Copper Moon', 0 ) ) ) ), 'An actor: the reviews that name them, newest first; an honorary award is no nomination' );
same( town_person( 'Tom Birch' )[4], 'nm0000032', 'Of two people with one name, the one who worked on the reviewed film' );
same( array_slice( town_person( 'Chris Hale' ), 1 ), array( array( 'Copper Moon' ), array( 'The Harbor Calls Again', 'A Ferry Without a Captain' ), '', '', array() ), 'One old nomination for effects is no proof that the texts mean that person' );
same( town_person( 'Omar Reyes' )[3], '/director/omar-reyes/', 'An archive of their own comes before one that they share' );
same( town_person( 'Ana Flores' )[3], '/director/reyes-flores/', 'The shared one is better than none' );
same( town_person( 'Élodie Marchand' )[2], array( 'Smaller Print', 'Small Print' ), 'A name without its accent is the same name, and the card writes the accent' );
same( array( town_person( 'Rosa del Mar' )[4], town_person( 'Kwon Min-seo' )[4] ), array( 'nm0000092', 'nm0000093' ), 'Where the record writes a name in another way, the card writes it as the texts do' );
same( $list['articles'][1], array( 'Winter Is a “Person”', '/journal/story-203/', '2026-03-20' ), 'An article has the title that readers see, its address and its day' );
same( $list['reviews'][ array_search( 'Night Harbor', array_column( $list['reviews'], 0 ), true ) ], array( 'Night Harbor', 2010, 4.5, '/reviews/film-101/', 'A Light', '/poster-101.jpg', 'Ada Villiers', 'tt1000101' ), 'A review: film, year, score, address, headline, poster, director and number' );
same( array( $list['films']['tt1000101'][1], $list['films']['tt1000101'][3] ), array( array( array_search( 'Tide', array_column( $list['reviews'], 0 ), true ) ), array( 3, 2, array( 'Supporting Actress', 'Directing' ) ) ), 'A film: the other reviews that name it, and its record' );
same( array( $list['films']['film:Silent Ferry'][2], $list['films']['film:Silent Ferry'][4] ), array( array( 0, 1, 2 ), 'Silent Ferry' ), 'A film without a review is a story of articles' );
same( array_slice( $list['films']['tt2000001'], 4 ), array( 'Old Mill', 1959, '/old-mill.jpg', '/oscars/title/tt2000001/' ), 'A film that the Debriefs name brings its year, its poster and its page' );
yes( ! isset( $list['films']['film:Paper Boats'] ) && ! isset( $list['films']['film:Variety'] ), 'One mention is no story, and a newspaper is no film' );
same( $list['faces'], array( 'nm0000061' => 'https://example.test/wp-content/uploads/ada.jpg', 'nm0000051' => 'https://i0.wp.com/example.test/wp-content/uploads/ruth.jpg?resize=300%2C450&quality=86&ssl=1' ), 'A large portrait arrives as a crop, a small one as it is' );
yes( max( AAT_Atlas::$asked ) <= AAT_Atlas::FACES_MAX, 'The portraits are asked for in the groups that the plugin allows' );

// 3. The critic's own sentences.
$place = static fn( string $film ) => array_search( $film, array_column( $list['reviews'], 0 ), true );
$lines = town_file( 'fine' );
same( $lines['Ruth Calder'][ $place( 'Night Harbor' ) ], '|Ruth Calder| plays the pilot as a woman who counts every wave before she speaks.', 'The first sentence with the name, which is marked' );
same( $lines['Ruth Calder'][ $place( 'Copper Moon' ) ], '|Ruth Calder| waits for it at the edge of every frame, and “never” blinks.', 'With the quotation marks of the page' );
same( $lines['Ada Villiers'][ $place( 'Tide' ) ], '|Villiers| lets it in slowly, and Night Harbor lends it a lamp.', 'A last name alone also counts, and italics leave no trace' );
yes( ! isset( $lines['Ruth Calder'][ $place( 'Last Winter' ) ] ), 'A review that tells the ending keeps its sentences' );
yes( ! isset( $lines['Ruth Calder'][ $place( 'The Long Field' ) ] ), 'A sentence of a few words says nothing' );

// 4. The marks on a page.
same(
	town_marks( 201 ),
	array( 'Night Harbor > tt1000101', 'Ruth Calder > Ruth Calder', 'Ada Villiers > Ada Villiers', 'Omar Reyes > Omar Reyes', 'Ruth Calder > Ruth Calder again', 'Ada Winter > Ada Winter', 'Zendaya > Zendaya', 'Chris Hale > Chris Hale', 'Silent Ferry > film:Silent Ferry', 'Omar Reyes > Omar Reyes again' ),
	'The first mention is a door, one in a later paragraph is marked, and one in the same paragraph or in a heading is not'
);
$page = town_page( 201 );
yes( false !== strpos( $page, '<em><a class="lunara-name" href="/reviews/film-101/" data-lunara-name="tt1000101">Night Harbor</a></em>' ), 'A reviewed film is a link to its review' );
yes( false !== strpos( $page, '<a class="lunara-name" href="/director/omar-reyes/" data-lunara-name="Omar Reyes">Omar Reyes</a> lent' ), 'A director is a link to the archive' );
yes( false !== strpos( $page, '<span class="lunara-name" data-lunara-name="Ada Winter">Ada Winter</span> will' ), 'A name without a page of its own is no link' );
same( preg_replace( '#</?(?:a|span)\b[^>]*>|<div hidden.*?</div>#', '', $page ), $text, 'The marks change no letter of the text' );
same( town_marks( 101 ), array( 'Ruth Calder > Ruth Calder', 'Ada Villiers > Ada Villiers' ), 'A review does not mark its own film' );
same( town_marks( 106 ), array(), 'A name that leads nowhere else is not marked' );
same( town_marks( 102 ), array( 'Villiers > Ada Villiers', 'Night Harbor > tt1000101' ), 'A last name alone is that director' );
same( town_marks( 105 ), array(), 'And not somebody else with the same last name' );
same( town_marks( 104, 'Peter O&#8217;Dell&#8217;s hat, and Ada Villiers’s.' ), array( 'Peter O’Dell > Peter O\'Dell', 'Ada Villiers > Ada Villiers' ), 'Typographic apostrophes, also behind a name' );
foreach ( array(
	'Night Harbor is back.'                          => array( 'Night Harbor > tt1000101' ),
	'<em>Night Harbor</em> (2010) is back.'          => array( 'Night Harbor > tt1000101' ),
	'<em>Night Harbor</em> (Ealing, 1955) was first.' => array(),
	'Night Harbor (1955) was first.'                 => array(),
	'Night Harbor: The Return is next.'              => array(),
	'Night Harbor Part II is next.'                  => array(),
	'<em>Tide</em> is short.'                        => array( 'Tide > tt1000102' ),
	'Tide is a word.'                                => array(),
	'They call it <em>Homecoming</em>.'              => array( 'Homecoming > tt1000107' ),
	'Stone is a word, and Reyes is a name.'          => array( 'Reyes > Omar Reyes' ),
	'Harbor Pictures paid.'                          => array(),
	'<a href="/x/">Ruth Calder</a> and <button>Ada Villiers</button>' => array(),
	'<figcaption>Ruth Calder</figcaption>'           => array(),
	'Ruth-Calder and Ruth Calderon'                  => array(),
	// After the full name, the last name alone is that person.
	'Ruth Calder waits.</p><p>Calder’s coat is red.' => array( 'Ruth Calder > Ruth Calder', 'Calder > Ruth Calder again' ),
	'Calder waits.</p><p>Ruth Calder is late.'       => array( 'Ruth Calder > Ruth Calder' ),
	'Ruth Calder waits.</p><p>Max Calder does not.'  => array( 'Ruth Calder > Ruth Calder' ),
	'Tom Birch waits.</p><p>Birch smiles.'           => array( 'Tom Birch > Tom Birch', 'Birch > Tom Birch again' ),
	'Tom Birch and Ida Birch.</p><p>Birch smiles.'   => array( 'Tom Birch > Tom Birch', 'Ida Birch > Ida Birch' ),
	'Sam Cole Jr. waits.</p><p>Cole sings.'          => array( 'Sam Cole Jr. > Sam Cole Jr.', 'Cole > Sam Cole Jr. again' ),
	'Rosa del Mar.</p><p>We hear del Mar.</p><p>Del Mar bows.' => array( 'Rosa del Mar > Rosa del Mar', 'del Mar > Rosa del Mar again', 'Del Mar > Rosa del Mar again' ),
	'Kwon Min-seo waits.</p><p>Kwon smiles.'         => array( 'Kwon Min-seo > Kwon Min-seo', 'Kwon > Kwon Min-seo again' ),
	'Iris Stone waits.</p><p>Stone by stone.</p><p>Then Stone leaves.' => array( 'Iris Stone > Iris Stone', 'Stone > Iris Stone again' ),
) as $html => $marks ) {
	same( town_marks( 201, "<p>{$html}</p>" ), $marks, "“{$html}”" );
}

// 5. What stands behind the text, and on which pages.
yes( 1 === substr_count( $page, 'data-lunara-live-names="https://example.test/wp-content/uploads/lunara-names/' . lunara_live_names_state()['list'] . '"' ) && false !== strpos( $page, ' data-lines="https://example.test/wp-content/uploads/lunara-names/' . lunara_live_names_state()['fine'] . '"' ), 'The page says where the list and the sentences are' );
preg_match( '# data-says="([^"]*)"#', $page, $says );
same( json_decode( html_entity_decode( $says[1], ENT_QUOTES ), true ), lunara_live_names_says(), 'And it brings the words for the card' );
yes( false === strpos( town_page( 106 ), 'data-lunara-live-names' ), 'A text without a name brings nothing' );
foreach ( array(
	'a feed'                         => array( 'feed' => true ),
	'a list of articles'             => array( 'type' => 'archive' ),
	'a text behind a password'       => array( 'locked' => true ),
	'another text on the same page'  => array( 'shown' => 202 ),
	'a text outside of the article'  => array( 'loop' => false ),
) as $what => $other ) {
	same( town_page( 201, '', $other ), $text, "No marks in {$what}" );
}
$GLOBALS['town']['page'] = array( 'id' => 201 );
lunara_live_names_script();
lunara_live_names_head();
same( $GLOBALS['town']['assets'], array( 'lunara-live-names script', 'lunara-live-names head' ), 'A page with a text brings the script, and its styles stand in the head' );

// 6. What plans a new build.
$plan   = static function ( callable $change ) {
	$GLOBALS['town']['planned'] = array();
	$change();
	return town_planned();
};
$status = static fn( $type, $new, $old ) => static fn() => lunara_live_names_on_status( $new, $old, (object) array( 'post_type' => $type, 'post_status' => $new ) );
same( $plan( $status( 'journal', 'publish', 'draft' ) ), 60, 'A new article' );
same( $plan( $status( 'review', 'publish', 'publish' ) ), 60, 'A changed review' );
same( $plan( $status( 'review', 'trash', 'publish' ) ), 60, 'A review that leaves' );
same( $plan( $status( 'journal', 'draft', 'auto-draft' ) ), false, 'A draft plans nothing' );
same( $plan( $status( 'page', 'publish', 'publish' ) ), false, 'A page plans nothing' );
same( $plan( static fn() => lunara_live_names_on_delete( 201, get_post( 201 ) ) ), 60, 'An article that is deleted at once' );
same( $plan( static function () { foreach ( $GLOBALS['town']['filters'][ LUNARA_REVIEW_WALL_EVENT ] as $callback ) { if ( 'lunara_live_names_after_others' === $callback ) { $callback(); } } } ), 60, 'The build of the Wall plans this one' );
same( $plan( static function () { foreach ( $GLOBALS['town']['filters']['aat_reporting_tables_rebuilt'] ?? array() as $callback ) { $callback(); } } ), 60, 'A new count of the Oscars plans this one, so no card keeps an old number' );
same( $plan( 'town_map' ), 60, 'A new film map plans it as well' );
unset( $GLOBALS['town']['options'][ LUNARA_CONNECT_FILMS_OPTION ] );
same( $plan( 'town_map' ), 60, 'And so does the first one' );
same( $plan( 'lunara_live_names_ensure' ), false, 'A finished list plans nothing' );

// 7. A new build changes only what is new.
$first = lunara_live_names_state();
town_build();
same( lunara_live_names_state(), $first, 'Without a change, the files keep their names' );
$GLOBALS['town']['pieces'][207] = array( 'type' => 'journal', 'title' => 'Boats', 'date' => '2026-05-01', 'fields' => array(), 'text' => '<p><em>Paper Boats</em> is next for Iris Stone.</p>' );
town_build();
same( town_marks( 207 ), array( 'Paper Boats > film:Paper Boats', 'Iris Stone > Iris Stone' ), 'A second mention makes two names live' );
same( town_marks( 106 ), array( 'Iris Stone > Iris Stone' ), 'Also on the page that named her first' );
yes( is_file( $GLOBALS['town']['uploads'] . '/lunara-names/' . $first['list'] ) && is_file( $GLOBALS['town']['uploads'] . '/lunara-names/' . $first['fine'] ), 'A page in a cache still finds the files it was printed with' );

// 8. A build that can not finish leaves what is there.
$last = lunara_live_names_state();
$GLOBALS['town']['busy']['lunara_live_names_busy'] = 1;
unset( $GLOBALS['town']['pieces'][207] );
town_build();
same( array( lunara_live_names_state(), town_planned() ), array( $last, 60 ), 'Two builds never run at the same time' );
$GLOBALS['town']['busy'] = array();
town_empty();
file_put_contents( $GLOBALS['town']['uploads'], 'no folder can be made here' );
town_build();
same( array( lunara_live_names_state(), town_planned() ), array( $last, DAY_IN_SECONDS ), 'When nothing can be written, the last build stays' );
$GLOBALS['town']['options'] = array();
town_build();
same( array( lunara_live_names_state(), $plan( 'lunara_live_names_ensure' ), town_page( 201 ) ), array( array(), false, $text ), 'A server that can not write has no live names, and visitors do not plan a build again and again' );

echo "Live names: {$checks} checks passed.\n";
