<?php
/**
 * Behavior contract for "Connect two films" (inc/connect-films.php).
 *
 * Forty made-up reviews go through the real build in a temporary uploads
 * folder. Fourteen of them form a web by hand, with one step of every kind, so
 * the checks can say which thread runs between two films and with which words.
 * The others hang on that web by one note. Run with `--fixture <folder>` to
 * build into a folder and print the section, the end of a review and every
 * thread for tests/connect-films-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
define( 'MB_IN_BYTES', 1048576 );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

class WP_Post {
	public $ID, $post_type, $post_status, $post_title, $post_content;
	public function __construct( int $id, string $title, string $content = '', string $type = 'review' ) {
		list( $this->ID, $this->post_title, $this->post_content, $this->post_type, $this->post_status ) = array( $id, $title, $content, $type, 'publish' );
	}
}

/** Reviews leave newest first, which is the highest ID here. */
class WP_Query {
	public $posts;
	public function __construct( array $args ) {
		krsort( $GLOBALS['web']['reviews'] );
		$this->posts = array_map( 'get_post', array_keys( $GLOBALS['web']['reviews'] ) );
	}
}

/** The Oscars record, as far as the web reads it. */
final class AAT_Atlas {
	public static function data() {
		return array( 'names' => array( 'names' => 'Paul North|North Pictures|Cher', 'ids' => 'cqpf|c.2|a3' ) );
	}
}

/** @return array<int,array<string,mixed>> Forty made-up reviews, by ID. */
function web_reviews(): array {
	$film = static function ( string $title, int $year, string $director = '', string $text = '', array $fields = array() ) {
		return array( 'title' => $title, 'year' => $year ? (string) $year : '', 'director' => $director, 'text' => $text, 'fields' => $fields );
	};
	$reviews = array(
		101 => $film( 'Amber Harbor &#8211; A Tide', 1984, 'Ada Coal', '', array(
			'_lunara_theme_echo'      => 'Birch Station (1991) tt1000102 — The same tide, "later".',
			'_lunara_counter_program' => 'Copper Field (2003) — The land answers. | tt1000103',
			'_lunara_career_context'  => 'Old Mill (Studio, 1959) tt2000001 — Where it began.',
		) ),
		102 => $film( 'Birch Station &#8211; A Stop', 1991, '', '', array(
			'_lunara_theme_echo'      => 'Old Mill (1959) tt2000001 — An older wheel.',
			'_lunara_counter_program' => 'Lone Tower (1970) tt2000002 — Named by nobody else.',
		) ),
		103 => $film( 'Copper Field &#8211; A Row', 2003, 'Ben Coal', "The road is long. It leads to Dune Crossing, and Dr. Vale knows it. Then it ends.\n\nA second look at Dune Crossing." ),
		104 => $film( 'Dune Crossing &#8211; A Line', 2011, 'Iris Vale', 'Iron Man would hate the sand.' ),
		105 => $film( 'Elm Quarter &#8211; A Street', 2018, 'Iris Vale, Omar Stone', "FULL SPOILERS from here.\n\nAmber Harbor does this better.", array( '_lunara_theme_echo' => 'Fog Meridian (2020) tt1000106 — She dies & nobody asks.' ) ),
		106 => $film( 'Fog Meridian &#8211; A Cloud', 2020, '', 'Paul North carries it. North Pictures paid.' ),
		107 => $film( 'Glass Orchard &#8211; A Tree', 2021, '', "This is Paul North's film. North Pictures paid again." ),
		108 => $film( 'Hollow Coast &#8211; A Beach', 2021 ),
		109 => $film( 'Juniper Gate &#8211; A Lock', 1977, '', '', array(
			'theme_echo_movie'      => 901, 'theme_echo_note'      => 'Both wait for a ship.',
			'counter_program_movie' => 902, 'counter_program_note' => 'One of them lets go.',
			'career_context_movie'  => 903, 'career_context_note'  => 'The first gate.',
			'_lunara_theme_echo'    => 'Hollow Coast (2021) tt1000108 — An old text that the review no longer prints.',
		) ),
		110 => $film( 'Amber Harbor &#8211; The Ending', 1984, 'Ada Coal', '', array( '_lunara_review_spoiler_mode' => 'full_spoiler', '_lunara_theme_echo' => 'Juniper Gate (1977) tt1000109 — The gate never opens.' ) ),
		111 => $film( 'Lost &#038; Found &#8211; A <b>Drawer</b>', 0 ),
		112 => $film( 'Kite Quarter &#8211; A Wind', 1941, '', 'Ben Coal saw it first. Amber Harbor Nights is a cousin of this film.' ),
		113 => $film( 'Amber Harbor Nights &#8211; A Return', 1966, '', 'Amber Harbor came first.' ),
		114 => $film( 'Iron Man &#8211; A Suit', 2008 ),
	);
	$first  = array( 'Pale', 'Quiet', 'Round', 'Silver', 'Tall', 'Velvet', 'Winter' );
	$second = array( 'Arcade', 'Bridge', 'Canyon', 'Door' );
	foreach ( range( 115, 140 ) as $n => $id ) {
		$reviews[ $id ] = $film( $first[ $n % 7 ] . ' ' . $second[ intdiv( $n, 7 ) ] . ' &#8211; Take ' . $id, 1930 + $n );
	}
	foreach ( range( 115, 140 ) as $n => $id ) {
		$fields = array();
		foreach ( array( '_lunara_theme_echo' => 1, '_lunara_counter_program' => 7, '_lunara_career_context' => 11 ) as $field => $step ) {
			$other            = 115 + ( $n * 3 + $step ) % 26;
			$fields[ $field ] = explode( ' &#8211;', $reviews[ $other ]['title'] )[0] . ' (' . $reviews[ $other ]['year'] . ") tt1000{$other} — Note {$id} on {$other}.";
		}
		$reviews[ $id ]['fields'] = $fields;
	}
	// The one note between the two parts, and two films without a review that hold others together.
	$reviews[115]['fields']['_lunara_theme_echo'] = 'Birch Station (1991) tt1000102 — The bridge.';
	foreach ( array( 118 => 'Open Water (1948) tt2000003', 125 => 'Open Water (1948) tt2000003', 121 => 'Plain Air (1939) tt2000004', 133 => 'Plain Air (1939) tt2000004' ) as $id => $name ) {
		$reviews[ $id ]['fields']['_lunara_career_context'] = "{$name} — Note {$id} on a film without a review.";
	}
	foreach ( $reviews as $id => $review ) {
		$reviews[ $id ]['fields'] += array(
			'_lunara_imdb_title_id'   => 'tt1000' . ( 110 === $id ? 101 : $id ),
			'_lunara_year'            => $review['year'],
			'_lunara_director'        => $review['director'],
			'_lunara_score'           => (string) ( 3 + $id % 5 / 2 ),
			'_lunara_tmdb_poster_url' => "https://image.tmdb.org/t/p/w780/poster-{$id}.jpg",
		);
	}
	return $reviews;
}

/** @return int[] The one colour of a poster, far from every other one and from the colours of the section. */
function web_colour( int $id ): array {
	$n = $id - 101;
	return array( 70 + 60 * ( $n % 4 ), 70 + 60 * ( intdiv( $n, 4 ) % 4 ), 60 + 80 * intdiv( $n, 16 ) );
}

$GLOBALS['web'] = array(
	'reviews' => web_reviews(),
	'movies'  => array( 901 => array( 'Amber Harbor', 'tt1000101', '1984' ), 902 => array( 'Kite Quarter', 'tt1000112', '1941' ), 903 => array( 'Old Mill', 'tt2000001', '1959' ) ),
	'posters' => array( 'tt2000001' => 141, 'tt2000003' => 144, 'tt2000004' => 0 ),
	'options' => array(),
	'busy'    => array(),
	'planned' => array(),
	'uploads' => sys_get_temp_dir() . '/lunara-connect-' . getmypid(),
	'fetched' => array(),
	'asked'   => 0,
	'seconds' => 20,
	'assets'  => array(),
	'day'     => 0,
	'page'    => array( 'kind' => 'debrief', 'canvas' => false, 'content' => '' ),
	'filters' => array(),
);

/* WordPress, as far as the section uses it. */
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['web']['filters'][ $hook ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10 ) { $GLOBALS['web']['filters'][ $hook ][] = $callback; }
function apply_filters( $hook, $value ) { return in_array( $hook, array( 'lunara_review_wall_seconds', 'lunara_connect_films_seconds' ), true ) ? $GLOBALS['web']['seconds'] : $value; }
function get_option( $key, $default = false ) { return $GLOBALS['web']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['web']['options'][ $key ] = $value; }
function get_transient( $key ) { return $GLOBALS['web']['busy'][ $key ] ?? false; }
function set_transient( $key, $value, $seconds ) { $GLOBALS['web']['busy'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['web']['busy'][ $key ] ); }
function wp_next_scheduled( $event ) { return $GLOBALS['web']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['web']['planned'][ $event ] = $time; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['web']['uploads'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || ( ! is_file( $GLOBALS['web']['uploads'] ) && mkdir( $folder, 0777, true ) ); }
function wp_delete_file( $file ) { unlink( $file ); }
function set_url_scheme( $url ) { return $url; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function get_post( $id ) {
	$review = $GLOBALS['web']['reviews'][ $id ] ?? null;
	return $review ? new WP_Post( $id, $review['title'], $review['text'] ) : null;
}
function get_posts( $args ) { return array(); }
function get_page_by_path( $path ) { return new WP_Post( 7, 'Debrief', $GLOBALS['web']['page']['content'], 'page' ); }
function get_queried_object() { return get_page_by_path( 'debrief' ); }
function is_singular() { return true; }
function is_admin() { return false; }
function get_permalink( $post ) { return is_object( $post ) && 'page' === $post->post_type ? home_url( '/debrief/' ) : home_url( '/reviews/film-' . ( $post->ID ?? $post ) . '/' ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( $args, $value, $url = null ) {
	list( $args, $url ) = is_array( $args ) ? array( $args, $value ) : array( array( $args => $value ), $url );
	return strtok( $url, '?' ) . '?' . http_build_query( $args );
}
function untrailingslashit( $text ) { return rtrim( $text, '/' ); }
function get_the_title( $post ) { return is_object( $post ) ? $post->post_title : $GLOBALS['web']['movies'][ $post ][0]; }
function get_post_type( $id ) { return isset( $GLOBALS['web']['movies'][ $id ] ) ? 'movie' : ( isset( $GLOBALS['web']['reviews'][ $id ] ) ? 'review' : 'journal' ); }
function get_post_status( $id ) { return 'publish'; }
function get_post_meta( $id, $key, $single = false ) {
	if ( isset( $GLOBALS['web']['movies'][ $id ] ) ) {
		return $GLOBALS['web']['movies'][ $id ][ 'imdb_title_id' === $key ? 1 : 2 ];
	}
	return $GLOBALS['web']['reviews'][ $id ]['fields'][ $key ] ?? '';
}
function wp_safe_remote_get( $url, $args ) {
	$GLOBALS['web']['fetched'][] = $url;
	return array( 'code' => 200, 'body' => web_poster( (int) preg_replace( '/^.*-(\d+)\.jpg.*$/', '$1', $url ) ) );
}
function wp_remote_retrieve_response_code( $answer ) { return $answer['code']; }
function wp_remote_retrieve_body( $answer ) { return $answer['body']; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_strip_all_tags( $text ) { return strip_tags( (string) $text ); }
function wpautop( $text ) { return '<p>' . str_replace( "\n\n", '</p><p>', trim( $text ) ) . '</p>'; }
function wptexturize( $text ) { return preg_replace( array( '/(^|\s)"/', '/"/', "/'/" ), array( '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
function wp_sprintf( $format, $names ) { return implode( ' and ', $names ); }
function wp_list_pluck( $list, $key ) { return array_map( static fn( $row ) => $row[ $key ], $list ); }
function remove_accents( $text ) { return $text; }
function absint( $number ) { return abs( (int) $number ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function wp_unslash( $value ) { return $value; }
function wp_date( $format ) { return 'z' === $format ? (string) $GLOBALS['web']['day'] : gmdate( $format ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function __( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', $url ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function wp_enqueue_style( $name ) { $GLOBALS['web']['assets'][] = "{$name} style"; }
function wp_enqueue_script( $name ) { $GLOBALS['web']['assets'][] = "{$name} script"; }
function wp_script_add_data() {}
function wp_style_is( $name ) { return false; }
function has_block( $name, $post ) { return false !== strpos( $post->post_content, "<!-- wp:{$name} " ); }

/* The rest of the theme, as far as the section asks it. */
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['web']['assets'][] = "{$name} head"; }
function lunara_page_canvas_kind( $id ) { return $GLOBALS['web']['page']['kind']; }
function lunara_page_canvas_is_active( $id ) { return $GLOBALS['web']['page']['canvas']; }
function lunara_debrief_method_page_url() { return home_url( '/debrief/' ); }
function lunara_imdb_title_map() { return array(); }
function lunara_get_internal_title_reference_url( $key ) { ++$GLOBALS['web']['asked']; return 'tt2000001' === $key ? home_url( '/oscars/title/tt2000001/' ) : ''; }
function lunara_get_title_poster_html( $key ) {
	$id = $GLOBALS['web']['posters'][ $key ];
	return $id ? '<img alt="" src="https://image.tmdb.org/t/p/w500/poster-' . $id . '.jpg">' : '';
}

/** Take one function out of a theme file. */
function web_borrow( string $file, string ...$names ): void {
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
web_borrow( 'inc/setup.php', 'lunara_resize_tmdb_image_url', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url' );
web_borrow( 'inc/debrief.php', 'lunara_normalize_title_key', 'lunara_split_pairing_text', 'lunara_parse_pair_it_with_value' );
web_borrow( 'inc/debrief-method.php', 'lunara_debrief_method_roles', 'lunara_debrief_method_split_title_year', 'lunara_debrief_method_title_key', 'lunara_debrief_method_pairing_meta_keys' );
web_borrow( 'inc/review-rendering.php', 'lunara_is_full_spoiler_review' );
web_borrow( 'inc/page-sections.php', 'lunara_section_text' );
require dirname( __DIR__ ) . '/inc/helpers.php';
require dirname( __DIR__ ) . '/inc/review-display-meta.php';
require dirname( __DIR__ ) . '/inc/home-running-order.php';
require dirname( __DIR__ ) . '/inc/review-wall.php';
require dirname( __DIR__ ) . '/inc/connect-films.php';

/** A poster of one colour. */
function web_poster( int $id ): string {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return (string) base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
	}
	$picture = imagecreatetruecolor( 92, 138 );
	imagefill( $picture, 0, 0, imagecolorallocate( $picture, ...web_colour( $id ) ) );
	ob_start();
	imagepng( $picture );
	return (string) ob_get_clean();
}
/** Runs the planned build, and says how many pictures it asked for. */
function web_build(): int {
	$GLOBALS['web']['planned'] = array();
	$GLOBALS['web']['fetched'] = array();
	lunara_connect_films_build();
	return count( $GLOBALS['web']['fetched'] );
}
/** @return int|false Seconds until the planned build. */
function web_planned() {
	return isset( $GLOBALS['web']['planned'][ LUNARA_CONNECT_FILMS_EVENT ] ) ? $GLOBALS['web']['planned'][ LUNARA_CONNECT_FILMS_EVENT ] - time() : false;
}
function web_files( string $kind = '' ): array {
	return array_map( 'basename', (array) glob( $GLOBALS['web']['uploads'] . "/lunara-connect/{$kind}*" ) );
}
function web_empty(): void {
	foreach ( array( '/lunara-connect/thumbs/*', '/lunara-connect/*', '/lunara-connect', '' ) as $what ) {
		foreach ( (array) glob( $GLOBALS['web']['uploads'] . $what ) as $path ) {
			is_dir( $path ) ? @rmdir( $path ) : unlink( $path );
		}
	}
}
/** The place of a film in the list, by its name. */
function web_film( string $name ): int {
	$film = array_search( $name, array_column( lunara_connect_films_data()['films'], 0 ), true );
	if ( false === $film ) {
		throw new RuntimeException( "No film {$name}" );
	}
	return $film;
}
/** @return array<int,array{0:int,1:int,2:int,3:int}> The steps between two films, by their names. */
function web_steps( string $from, string $to ): array {
	$data = lunara_connect_films_data();
	return lunara_connect_films_thread( lunara_connect_films_tree( lunara_connect_films_graph( $data ), web_film( $from ) ), web_film( $from ), web_film( $to ), $data );
}
/** A thread as text: "Amber Harbor -0- Birch Station". */
function web_thread( string $from, string $to ): string {
	$text = $from;
	foreach ( web_steps( $from, $to ) as $step ) {
		$text .= " -{$step[2]}- " . lunara_connect_films_data()['films'][ $step[1] ][0];
	}
	return $text;
}
/** What the first step between two films says. */
function web_words( string $from, string $to ): array {
	return lunara_connect_films_say( web_steps( $from, $to )[0], lunara_connect_films_data() );
}
/** The section for an address. */
function web_section( array $address = array(), array $attrs = array() ): string {
	$_GET = $address;
	return lunara_section_connect_films( $attrs );
}
/** The names on the printed thread. */
function web_printed( string $html ): array {
	preg_match_all( '#<h3 class="lunara-connect-films-film"><a href="[^"]+"><span>([^<]*)</span>#', $html, $names );
	return $names[1];
}

if ( isset( $argv[1] ) && '--fixture' === $argv[1] ) {
	$GLOBALS['web']['uploads'] = $argv[2];
	lunara_connect_films_build();
	$data    = lunara_connect_films_data();
	$graph   = lunara_connect_films_graph( $data );
	$threads = array();
	foreach ( $data['films'] as $from => $film ) {
		$tree = lunara_connect_films_tree( $graph, $from );
		foreach ( $data['films'] as $to => $other ) {
			if ( $to !== $from ) {
				$threads[ $film[0] ][ $other[0] ] = array_map( static fn( $step ) => array( $step[2], $data['films'][ $step[1] ][0], lunara_connect_films_say( $step, $data )[2] ), lunara_connect_films_thread( $tree, $from, $to, $data ) );
			}
		}
	}
	$amber = array( 'from' => 'tt1000101' );
	echo json_encode(
		array(
			'section' => web_section( $amber + array( 'to' => 'tt1000108' ) ),
			'ends'    => lunara_render_connect_films_ends( 101 ),
			'threads' => $threads,
			'pairs'   => array_map( static fn( $pair ) => array( $data['films'][ $pair[0] ][0], $data['films'][ $pair[1] ][0] ), $data['pairs'] ),
			'films'   => array_map(
				static function ( $film ) {
					$id = preg_match( '/-(\d+)\.jpg$/', $film[4], $found ) ? (int) $found[1] : 0;
					return array( 'name' => $film[0], 'key' => $film[2], 'url' => $film[3], 'x' => $film[6], 'y' => $film[7], 'colour' => $id ? web_colour( $id ) : null );
				},
				$data['films']
			),
		)
	);
	exit( 0 );
}

register_shutdown_function( 'web_empty' );
$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL: {$message}\n  got:      " . json_encode( $actual, JSON_UNESCAPED_UNICODE ) . "\n  expected: " . json_encode( $expected, JSON_UNESCAPED_UNICODE ) . "\n" );
		exit( 1 );
	}
}
function yes( $value, string $message ): void { same( (bool) $value, true, $message ); }

// 1. Before the first build: nothing on the pages, and one build is planned.
same( array( web_section(), lunara_render_connect_films_ends( 101 ), lunara_connect_films_on( get_page_by_path( 'debrief' ) ) ), array( '', '', false ), 'The section and the end of a review print nothing' );
lunara_connect_films_ensure();
same( web_planned(), 0, 'The first build is planned for now' );

// 2. The web of the reviews.
same( web_build(), 41, 'Each poster is fetched once; the film without one asks for none' );
$data  = lunara_connect_films_data();
$names = array_column( $data['films'], 0 );
same( array( $data['reviewed'], count( $data['films'] ) ), array( 39, 42 ), 'Two reviews of one film are one film, and a film without a review is there when two reviews name it' );
same( array_values( array_intersect( array( 'Old Mill', 'Open Water', 'Plain Air', 'Lone Tower' ), $names ) ), array( 'Old Mill', 'Open Water', 'Plain Air' ), 'A film that only one review names is left out' );
$amber = $data['films'][ web_film( 'Amber Harbor' ) ];
same( array_slice( $amber, 0, 5 ), array( 'Amber Harbor', 1984, 'tt1000101', '/reviews/film-101/', '/poster-101.jpg' ), 'A film with two reviews leads to the one that does not tell the ending' );
same( array_slice( $data['films'][ web_film( 'Old Mill' ) ], 1, 3 ), array( 1959, 'tt2000001', '/oscars/title/tt2000001/' ), 'A film without a review leads to its page in the Oscars record' );
same( array_slice( $data['films'][ web_film( 'Open Water' ) ], 1, 3 ), array( 1948, 'tt2000003', 'https://www.imdb.com/title/tt2000003/' ), 'Without such a page it leads to IMDb' );
yes( in_array( 'Lost & Found', $names, true ), 'A name is plain text' );

// 3. The map: no poster covers another one.
$close = array();
foreach ( $data['films'] as $a => $film ) {
	foreach ( array_slice( $data['films'], $a + 1, null, true ) as $b => $other ) {
		$room = ( ( $a < 39 ? 100 : 62 ) + ( $b < 39 ? 100 : 62 ) ) / 2;
		if ( abs( $film[6] - $other[6] ) < $room && abs( $film[7] - $other[7] ) < $room * 1.5 ) {
			$close[] = "{$film[0]} and {$other[0]}";
		}
	}
}
same( $close, array(), 'Every film has a place of its own' );
$drawn = function_exists( 'imagecreatetruecolor' );
if ( $drawn ) {
	$sheet = imagecreatefromstring( file_get_contents( $GLOBALS['web']['uploads'] . '/lunara-connect/' . lunara_connect_films_state()['sheet'] ) );
	list( $cell_width, $cell_height, $columns ) = $data['cell'];
	foreach ( array( 'Amber Harbor' => 101, 'Old Mill' => 141, 'Winter Canyon' => 135 ) as $name => $id ) {
		$place = $data['films'][ web_film( $name ) ][5];
		$pixel = array_values( imagecolorsforindex( $sheet, imagecolorat( $sheet, $place % $columns * $cell_width + 30, intdiv( $place, $columns ) * $cell_height + 40 ) ) );
		yes( max( array_map( static fn( $a, $b ) => abs( $a - $b ), array_slice( $pixel, 0, 3 ), web_colour( $id ) ) ) < 40, "The poster of {$name} stands in its place on the sheet" );
	}
	same( $data['films'][ web_film( 'Plain Air' ) ][5], -1, 'A film without a poster has no place on the sheet' );
} else {
	echo "PHP has no GD here: the sheet of posters is not checked.\n";
}

// 4. The threads, one step of every kind.
same( web_words( 'Amber Harbor', 'Birch Station' ), array( 'Theme Echo', 'from the review of Amber Harbor', 'The same tide, “later”.' ), 'A step says the note as it was published, and whose review it is from' );
same( web_words( 'Birch Station', 'Amber Harbor' ), array( 'Theme Echo', 'from the review of Amber Harbor', 'The same tide, “later”.' ), 'The same note leads back' );
same( web_words( 'Amber Harbor', 'Copper Field' )[2], 'The land answers.', 'A film number after the note is not part of it' );
same( web_words( 'Copper Field', 'Dune Crossing' ), array( 'A sentence', 'from the review of Copper Field', 'It leads to Dune Crossing, and Dr. Vale knows it.' ), 'A review that names another film leads there by the whole sentence' );
same( web_words( 'Dune Crossing', 'Elm Quarter' ), array( 'Same director', '', 'Iris Vale directed both films.' ), 'One director leads to the other film' );
same( web_words( 'Fog Meridian', 'Glass Orchard' ), array( 'Same name', '', 'Both reviews name Paul North.' ), 'Two reviews that name one person lead to each other; a company does not count' );
same( web_words( 'Glass Orchard', 'Hollow Coast' ), array( 'Same year', '', 'Both films came out in 2021.' ), 'The year is the last way' );
same( web_words( 'Kite Quarter', 'Copper Field' )[2], 'Ben Coal directed Copper Field. The review of Kite Quarter names Ben Coal.', 'A review that names a director leads to the film of that director' );
same( web_words( 'Juniper Gate', 'Amber Harbor' ), array( 'Theme Echo', 'from the review of Juniper Gate', 'Both wait for a ship.' ), 'Three linked films with notes come before the text fields, and a note that tells an ending comes last' );
same( web_thread( 'Amber Harbor', 'Hollow Coast' ), 'Amber Harbor -1- Copper Field -3- Dune Crossing -4- Elm Quarter -0- Fog Meridian -5- Glass Orchard -6- Hollow Coast', 'The thread uses the critic’s words first, then people, then years' );
same( array( web_words( 'Kite Quarter', 'Tall Bridge' )[0], count( web_steps( 'Kite Quarter', 'Tall Bridge' ) ), count( array_unique( array( $data['films'][ web_film( 'Kite Quarter' ) ][1], $data['films'][ web_film( 'Tall Bridge' ) ][1] ) ) ) ), array( 'Counter Program', 5, 1 ), 'Five notes are a better way than the year that both films have' );
same( web_thread( 'Kite Quarter', 'Amber Harbor Nights' ), 'Kite Quarter -3- Amber Harbor Nights', 'A longer title is not the shorter one that it begins with' );
same( web_thread( 'Amber Harbor Nights', 'Amber Harbor' ), 'Amber Harbor Nights -3- Kite Quarter -1- Juniper Gate -0- Amber Harbor', 'A review that names the start of its own title leads nowhere' );
same( array( web_steps( 'Iron Man', 'Dune Crossing' ), web_steps( 'Lost & Found', 'Amber Harbor' ) ), array( array(), array() ), 'A title that is also a character does not count, and a film that nothing names has no thread' );

// 5. What the page prints.
same( count( web_printed( web_section() ) ), count( web_steps( ...array_map( static fn( $film ) => $names[ $film ], $data['pairs'][0] ) ) ) + 1, 'Without an address, the page shows the pair of the day' );
$days = array();
foreach ( range( 0, 6 ) as $GLOBALS['web']['day'] ) {
	$days[] = implode( ' to ', array( web_printed( web_section() )[0], array_slice( web_printed( web_section() ), -1 )[0] ) );
}
yes( count( array_unique( $days ) ) > 5, 'Each day has another pair' );
foreach ( $data['pairs'] as $pair ) {
	$steps = web_steps( $names[ $pair[0] ], $names[ $pair[1] ] );
	if ( count( $steps ) < 3 || count( $steps ) > 6 || max( array_column( $steps, 2 ) ) > 3 || array_filter( $steps, static fn( $step ) => isset( $data['links'][ $step[3] ][4] ) ) ) {
		same( web_thread( $names[ $pair[0] ], $names[ $pair[1] ] ), '', 'A pair of the day has 3 to 6 steps, all in the critic’s words, and none that tells an ending' );
	}
}
$long = web_section( array( 'from' => 'tt1000101', 'to' => 'tt1000108' ) );
same( web_printed( $long ), array( 'Amber Harbor', 'Copper Field', 'Dune Crossing', 'Elm Quarter', 'Fog Meridian', 'Glass Orchard', 'Hollow Coast' ), 'A shared address prints its thread' );
yes( false !== strpos( $long, '<b>6 steps</b> <span>from Amber Harbor to Hollow Coast</span>' ), 'The page says how many steps it is' );
yes( preg_match( '#<details class="lunara-connect-films-secret">\s*<summary>This note can give away the ending of Elm Quarter. Read it</summary>\s*<p class="lunara-connect-films-words">She dies &amp; nobody asks.</p>#', $long ), 'A note that can tell an ending waits for a tap' );
same( substr_count( $long, '<details' ), 1, 'Other notes are open' );
$lone = web_printed( web_section( array( 'from' => 'tt1000112' ) ) );
same( array( $lone[0], end( $lone ) ), array( 'Kite Quarter', lunara_connect_films_data()['films'][ array_search( get_option( LUNARA_CONNECT_FILMS_ENDS )['tt1000112'][0][0], array_column( $data['films'], 2 ), true ) ][0] ), 'One film in the address leads to the first film at the end of its review' );
same( web_printed( web_section( array( 'from' => 'tt1000112', 'to' => 'tt1000112' ) ) ), $lone, 'The same film twice counts once' );
foreach ( array( array( 'from' => 'tt9999999', 'to' => '"><script>' ), array( 'from' => array( 'tt1000101' ) ) ) as $address ) {
	same( web_printed( web_section( $address ) ), web_printed( web_section() ), 'An address that names no film shows the pair of the day' );
}
$none = web_section( array( 'from' => 'tt1000111', 'to' => 'tt1000101' ) );
yes( false !== strpos( $none, '<b></b> <span>No thread runs from Lost &amp; Found to Amber Harbor yet.</span>' ), 'Two films without a thread say so, and names are escaped' );
same( web_printed( $none ), array( 'Amber Harbor' ), 'The last film is still a link' );
$block = web_section( array(), array( 'title' => 'Mine & yours', 'copy' => 'Two words' ) );
yes( false !== strpos( $block, '>Mine &amp; yours</h2>' ) && false !== strpos( $block, '>Two words</p>' ), 'The block prints its own words' );
preg_match_all( '# id="([^"]+)"#', $long . $block, $ids );
same( count( $ids[1] ), count( array_unique( $ids[1] ) ), 'Two sections on one page have two names' );
yes( false !== strpos( $long, 'data-lunara-connect-films="https://example.test/wp-content/uploads/lunara-connect/' . lunara_connect_films_state()['list'] . '"' ), 'The section names its list' );
same( array_values( array_unique( $GLOBALS['web']['assets'] ) ), array( 'lunara-connect-films style', 'lunara-connect-films script' ), 'The section brings its stylesheet and its script' );

// 6. Where it stands: the Debrief page in its own layout, or any page with the block.
foreach ( array(
	'The Debrief page'                       => array( array(), true ),
	'The Debrief page in blocks, without it' => array( array( 'canvas' => true ), false ),
	'The Debrief page in blocks, with it'    => array( array( 'canvas' => true, 'content' => '<!-- wp:lunara/connect-films /-->' ), true ),
	'Another page'                           => array( array( 'kind' => 'page' ), false ),
	'Another page with the block'            => array( array( 'kind' => 'page', 'content' => '<!-- wp:lunara/connect-films /-->' ), true ),
) as $what => list( $page, $on ) ) {
	$GLOBALS['web']['page']   = $page + array( 'kind' => 'debrief', 'canvas' => false, 'content' => '' );
	$GLOBALS['web']['assets'] = array();
	lunara_connect_films_head();
	same( $GLOBALS['web']['assets'], $on ? array( 'lunara-connect-films head' ) : array(), "{$what}: the stylesheet stands in the head when the section is on the page" );
	same( '' !== lunara_render_connect_films_ends( 101 ), $on, "{$what}: a review ends with three films when the Debrief page can show their threads" );
}
$GLOBALS['web']['page'] = array( 'kind' => 'debrief', 'canvas' => false, 'content' => '' );

// 7. The end of a review.
$ends = lunara_render_connect_films_ends( 101 );
preg_match_all( '#href="([^"]+)"#', $ends, $links );
same( count( $links[1] ), 4, 'Three films, and a link to choose any film' );
$starts = array();
foreach ( array_slice( $links[1], 0, 3 ) as $link ) {
	parse_str( (string) parse_url( html_entity_decode( $link ), PHP_URL_QUERY ), $address );
	$printed  = web_section( $address );
	$starts[] = web_printed( $printed )[1];
	yes( 'tt1000101' === $address['from'] && '#connect-films' === strrchr( $link, '#' ), 'The link opens the section with this film first' );
	preg_match_all( '# data-kind="(\d)"#', $printed, $kinds );
	yes( false !== strpos( $ends, '<i data-kind="' . implode( '"></i><i data-kind="', $kinds[1] ) . '"></i>' ), 'The line at the end of the review has the steps of the thread that opens' );
}
same( count( array_unique( $starts ) ), 3, 'The three threads start in three directions' );
same( lunara_render_connect_films_ends( 111 ), '', 'A film without a thread has no such end' );
same( web_printed( web_section( array( 'from' => 'tt1000101' ) ) )[0], 'Amber Harbor', 'The link to any film starts at this film' );

// 8. A shared link says its thread.
$_GET = array( 'from' => 'tt1000101', 'to' => 'tt1000108' );
same( lunara_connect_films_share_tags( array( 'og:title' => 'Debrief', 'og:image' => 'x' ) ), array( 'og:title' => 'Amber Harbor to Hollow Coast in 6 steps', 'og:image' => 'x', 'og:url' => 'https://example.test/debrief/?from=tt1000101&to=tt1000108' ), 'The preview of a shared thread names its two films' );
$_GET = array();
same( lunara_connect_films_share_tags( array( 'og:title' => 'Debrief' ) ), array( 'og:title' => 'Debrief' ), 'The preview of the page stays as it is' );

// 9. What plans a new build.
$plan = static function ( callable $change ) {
	$GLOBALS['web']['planned'] = array();
	$change();
	return web_planned();
};
same( $plan( static function () { foreach ( $GLOBALS['web']['filters'][ LUNARA_REVIEW_WALL_EVENT ] as $callback ) { if ( 'lunara_connect_films_after_wall' === $callback ) { $callback(); } } } ), 60, 'The build of the Wall plans this one' );
same( $plan( static fn() => lunara_connect_films_on_meta( 1, 101, '_lunara_counter_program' ) ), 60, 'A new pairing' );
same( $plan( static fn() => lunara_connect_films_on_meta( 1, 101, 'theme_echo_note' ) ), 60, 'A new note' );
same( $plan( static fn() => lunara_connect_films_on_meta( 1, 101, '_edit_lock' ) ), false, 'An open editor plans nothing' );
same( $plan( static fn() => lunara_connect_films_on_meta( 1, 5000, '_lunara_theme_echo' ) ), false, 'An article plans nothing' );
same( $plan( 'lunara_connect_films_ensure' ), false, 'A finished map plans nothing' );
$GLOBALS['web']['options'][ LUNARA_CONNECT_FILMS_OPTION ]['format'] = LUNARA_CONNECT_FILMS_READS;
same( array( (bool) lunara_connect_films_state(), $plan( 'lunara_connect_films_ensure' ) ), array( true, 0 ), 'The map of the last release stays on the page while a new one is planned' );
$GLOBALS['web']['options'][ LUNARA_CONNECT_FILMS_OPTION ]['format'] = LUNARA_CONNECT_FILMS_FORMAT;

// A note does not say its film a second time.
foreach ( array( 'Fargo (1996) tt0116282. Snow &amp; blood.', 'Fargo | IMDB: tt0116282 — Snow &amp; blood.', 'fargo (Coen, 1996), tt0116282: Snow &amp; blood.', 'Snow &amp; blood.' ) as $note ) {
	same( lunara_connect_films_note( $note, 'Fargo' ), 'Snow &amp; blood.', 'The note alone: ' . $note );
}
same( lunara_connect_films_note( 'Fargo (1996). Snow and blood.', 'Fargo' ), 'Snow and blood.', 'Without an IMDb number too' );
foreach ( array( array( "Winter's Bone (2010) tt1399683. ", 'Winter’s Bone' ), array( 'When Harry Met Sally... (1989) tt0098635. ', 'When Harry Met Sally&#8230;' ), array( 'Dog-Day "Heat" (1975) | tt0072890 | ', 'Dog&#8211;Day &#8220;Heat&#8221;' ) ) as list( $start, $title ) ) {
	same( lunara_connect_films_note( $start . 'The same year.', $title ), 'The same year.', 'The marks of a title that WordPress made round: ' . $title );
}
same( lunara_connect_films_note( 'Fargo (1996) is colder. See tt0116282.', 'Fargo' ), 'Fargo (1996) is colder. See tt0116282.', 'A sentence about the film stays complete' );

// 10. A build does only the new work, and the map keeps its shape.
$first = lunara_connect_films_state();
same( array( web_build(), lunara_connect_films_state() ), array( 0, $first ), 'Without a change, a build fetches nothing and the files keep their names' );
$GLOBALS['web']['reviews'][141] = array( 'title' => 'Zinc Alley &#8211; A New One', 'text' => 'Copper Field is close.' ) + $GLOBALS['web']['reviews'][108];
$GLOBALS['web']['reviews'][141]['fields'] = array( '_lunara_imdb_title_id' => 'tt1000141', '_lunara_year' => '2026', '_lunara_theme_echo' => 'Amber Harbor (1984) tt1000101 — New.', '_lunara_tmdb_poster_url' => 'https://image.tmdb.org/t/p/w780/poster-143.jpg' );
same( web_build(), 1, 'A new review fetches its own poster' );
$second = lunara_connect_films_data();
same( web_thread( 'Zinc Alley', 'Birch Station' ), 'Zinc Alley -0- Amber Harbor -0- Birch Station', 'The new review is on the thread' );
$moved = array();
foreach ( $data['films'] as $film ) {
	$now     = $second['films'][ web_film( $film[0] ) ];
	$moved[] = hypot( $now[6] - $film[6], $now[7] - $film[7] );
}
sort( $moved );
yes( $moved[20] < 60, 'After a new review, most films stay near their place (' . round( $moved[20] ) . ' of 100)' );
yes( in_array( $first['list'], web_files(), true ), 'A page in a cache still finds the list it was printed with' );
foreach ( array_filter( array( $first['list'], $first['sheet'], $first['fine'] ) ) as $file ) {
	touch( $GLOBALS['web']['uploads'] . '/lunara-connect/' . $file, time() - 8 * DAY_IN_SECONDS );
}
unset( $GLOBALS['web']['reviews'][141] );
$GLOBALS['web']['reviews'][108]['title'] = 'Hollow Coast II &#8211; A Beach';
web_build();
same( in_array( $first['list'], web_files(), true ), false, 'After a week the old list leaves' );

// 11. A build that can not finish leaves what is there.
$last                      = lunara_connect_films_state();
$GLOBALS['web']['seconds'] = 0;
$GLOBALS['web']['reviews'][107]['title'] = 'Glass Orchard Two &#8211; A Tree';
web_build();
same( array( lunara_connect_films_state(), web_planned() ), array( $last, 60 ), 'When the time ends, the section stays as it is and the work goes on a minute later' );
$GLOBALS['web']['seconds']                           = 20;
$GLOBALS['web']['busy']['lunara_connect_films_busy'] = 1;
web_build();
same( array( lunara_connect_films_state(), web_planned() ), array( $last, 60 ), 'Two builds never run at the same time' );
$GLOBALS['web']['busy'] = array();
web_build();
yes( lunara_connect_films_state() !== $last, 'The next build brings the change' );
$last = lunara_connect_films_state();
web_empty();
file_put_contents( $GLOBALS['web']['uploads'], 'no folder can be made here' );
web_build();
same( array( lunara_connect_films_state(), web_planned() ), array( $last, DAY_IN_SECONDS ), 'When nothing can be written, the last build stays' );
$GLOBALS['web']['options'] = array();
web_build();
same( array( lunara_connect_films_state(), $plan( 'lunara_connect_films_ensure' ), web_section() ), array( array(), false, '' ), 'A server that can not write has no section, and visitors do not plan a build again and again' );

echo "Connect two films: {$checks} checks passed.\n";
