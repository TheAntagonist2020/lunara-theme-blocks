<?php
/**
 * A made-up WordPress for the pages that show films as stills. inc/frames-colors.php, inc/frames.php,
 * inc/oscar-facts.php and inc/frames-pages.php run for real, with the real helpers that they ask.
 *
 * tests/frames-runtime.php checks the build and the pages. With `--pages <folder>` this file builds into a
 * folder and prints the pages for tests/frames-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'ARRAY_A', 'ARRAY_A' );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

/* --------------------------------------------------------------- The site ---- */

/** The films in the order of their reviews. Number 101 is the oldest review. */
const FRAMES_FILMS = array(
	'The Amber Harbor', 'Paper Street', 'Sonny', 'Nine Quiet Rooms', 'A Field in Winter', 'Copper Moon', 'Last Ferry to Oslo', 'The Glass Orchard', 'Kitchen Light',
	'Dust and Velvet', 'Marigold', 'Marigold', 'The Long Corridor', 'Salt', 'Two Weeks in June', 'Violet Hour', 'The Clockmaker', 'Northbound', 'Blue Lantern',
	'Silver Tongue', 'Harvest Road', 'Mother of Pearl', 'Small Thunder', 'The Night Baker', 'Winter Palace Blues', 'Red Umbrella', 'Tin Soldiers', 'House Without Doors',
	'Lemon Grove', 'The Cartographer', 'Slow Water', 'Nobody Waltzes', 'Iron Garden', 'The Visitor at Noon', 'Cinder', 'Ten Thousand Postcards', 'Under the Viaduct',
	'Swan Street', 'Arcade', 'Fever Season', 'An Honest Burglar', 'Do Not Wake the Lighthouse Keeper Before the Last Boat Is Home', 'Rainmaker', 'Second Sun',
);
const FRAMES_SCORES    = array( '5', '4.5', '4', '4', '3.5', '3', '2.5', '5', '1', '2', '4.5' );
const FRAMES_YEARS     = array( 2026, 2025, 2025, 2025, 2024, 2021, 2016, 2016, 2004, 1997, 1984, 1958 );
const FRAMES_DIRECTORS = array( 'Ada Coal' => 6, 'Ben Holm, Cora Holm' => 3, 'Iris Vale' => 4 );

/** @return array<int,array<string,mixed>> The reviews, by number. */
function frames_reviews(): array {
	$chosen = require dirname( __DIR__ ) . '/inc/frames-chosen.php';
	$tour   = $chosen['tours']['score'];
	$points = $chosen['points'];
	$by     = array();
	foreach ( FRAMES_DIRECTORS as $name => $films ) {
		array_push( $by, ...array_fill( 0, $films, $name ) );
	}
	$posts = array();
	foreach ( FRAMES_FILMS as $n => $film ) {
		$id           = 101 + $n;
		$posts[ $id ] = array(
			'type'   => 'review',
			'title'  => "{$film} &#8211; Line {$n}",
			'text'   => "<p>The first line about {$film}.</p><p>And a second one.</p>",
			'author' => 1,
			'still'  => array( 'src' => "https://image.tmdb.org/t/p/w1280/still-{$id}.jpg", 'width' => 1920, 'height' => 1080 ),
			'meta'   => array( '_lunara_score' => FRAMES_SCORES[ $n % 11 ], '_lunara_year' => (string) FRAMES_YEARS[ $n % 12 ], '_lunara_director' => $by[ $n ] ?? "Director {$id}", '_lunara_imdb_title_id' => $tour[ $n < 6 ? $n : -1 ] ?? 'tt' . ( 9000000 + $id ) ),
		);
	}
	$posts[107]['still']                          = array();
	$posts[108]['still']                          = array( 'src' => 'https://example.test/wp-content/uploads/wide-108.jpg', 'width' => 2400, 'height' => 800 );
	$posts[109]['meta']['_lunara_score']          = '';
	$posts[110]['meta']['_lunara_year']           = '';
	$posts[112]['meta']['_lunara_imdb_title_id']  = $posts[111]['meta']['_lunara_imdb_title_id'];
	foreach ( array( 121 => array( 0, 1 ), 124 => array( 0, -1 ), 127 => array( 1, 1 ), 130 => array( 1, -1 ) ) as $id => list( $axis, $way ) ) { // Real stills: the one with its main point farthest to the left, to the right, up and down.
		uasort( $points, static fn( $one, $two ) => $way * ( $one[ $axis ] <=> $two[ $axis ] ) );
		$posts[ $id ]['still']['src'] = 'https://image.tmdb.org/t/p/w1280/' . array_key_first( $points ) . '.jpg';
		array_shift( $points );
	}
	$posts[113]['title']                          = 'The &#8220;Long&#8221; Corridor &#038; Co &#8211; A <b>Loud</b> Line';
	$posts[113]['text']                           = '<p>' . str_repeat( 'A first line that goes on and on. ', 9 ) . '</p>';
	$posts[114]['author']                         = 2;
	$posts[115]['author']                         = 2;
	return $posts;
}

/** @return array<int,array<string,mixed>> The Oscar facts. The first ones have the numbers of real facts, so they have the scenes that somebody chose for them. */
function frames_facts(): array {
	$long  = 'Only two sequels have won Best Picture so far, and both of them belong to a series of three films that came out within a few years of each other. Each one is longer than three hours, and each one won more Oscars than the film before it did. No other sequel came near.';
	$facts = array(
		31310 => array( '3 films, 6 actors', 'Three pairs of actors have won an Oscar for playing the same character.' ),
		31311 => array( 'An actor was nominated two times&hellip;', 'Barry Fitzgerald is the only actor who was nominated in two categories for *the exact same role*.' ),
		31340 => array( 'The shortest winner', 'Beatrice Straight won for 5 minutes and 2 seconds on the screen.' ),
		31338 => array( 'Eleven', 'Three films have won 11 Oscars each.' ),
		31356 => array( 'Two sequels', $long ),
		31361 => array( 'A first', 'Black Panther was the first superhero film with a nomination for Best Picture.' ),
		40001 => array( 'With its own picture', 'An editor gave this fact a picture of its own.' ),
		40002 => array( 'About a film of the ledger', 'This fact is about a film that the ledger knows, and nobody chose a scene for it.' ),
		40003 => array( 'Without any picture, and with a title that has far more than eight words in it', 'This fact has only words.' ),
	);
	$posts = array();
	foreach ( array_keys( $facts ) as $n => $id ) {
		$posts[ $id ] = array( 'type' => 'oscar_fact', 'title' => $facts[ $id ][0], 'text' => $facts[ $id ][1] . ( 31340 === $id ? "\n\nThe film is Network." : '' ), 'date' => gmdate( 'Y-m-d', 1760000000 + 86400 * $n ) );
	}
	$posts[40001]['own']    = array( 'has_image' => true, 'image_id' => 501, 'focal_x' => 20, 'focal_y' => 60 );
	$posts[40002]['ledger'] = 'https://example.test/oscars/title/tt9900001/';
	return $posts;
}

$GLOBALS['site'] = array(
	'posts'    => frames_reviews() + frames_facts() + array(
		301 => array( 'type' => 'journal', 'title' => 'A Boat for "Sonny"', 'text' => '', 'art' => 'https://image.tmdb.org/t/p/w1280/boat.jpg' ),
		302 => array( 'type' => 'journal', 'title' => 'Nobody Came', 'text' => '', 'art' => '' ),
		401 => array( 'type' => 'person', 'title' => 'Ada Coal', 'text' => '', 'meta' => array( '_lunara_entity_id' => 'NM9900401' ) ),
		402 => array( 'type' => 'movie', 'title' => 'Harbor of Kings', 'text' => '', 'meta' => array( '_lunara_entity_id' => 'tt9900001' ) ),
		403 => array( 'type' => 'person', 'title' => 'Coal "Dust" Miller', 'text' => '' ),
		404 => array( 'type' => 'page', 'title' => 'About the Coal House', 'text' => '' ),
	),
	'faces'    => array( // The picture of a name, and the film on the poster that stands for somebody.
		'post:401'        => array( 'https://image.tmdb.org/t/p/w780/face-401.jpg', '' ),
		'post:402'        => array( 'https://image.tmdb.org/t/p/w780/poster-402.jpg', '' ),
		'name:nm9900405'  => array( 'https://image.tmdb.org/t/p/w780/poster-405.jpg', 'The <i>Only</i> Film' ),
		'title:tt9900001' => array( 'https://example.test/wp-content/uploads/tt9900001-poster.jpg', '' ),
		'title:tt9900003' => array( 'https://image.tmdb.org/t/p/w780/tt9900003-poster.jpg', '' ),
		'title:tt0036872' => array( 'https://example.test/wp-content/uploads/tt0036872-poster.jpg', '' ), // Of the fact 31311.
	),
	'uploads'  => array( 501 => array( 'own-fact.jpg', 1800, 1000 ), 502 => array( 'own-tall.jpg', 800, 1200 ) ),
	'scenes'   => array( 'tt9900001' => '/kings.jpg', 'tt9900002' => '/rosa.jpg' ), // Number => the still that somebody chose for the film.
	'banners'  => array(), // Review => the upload at its top.
	'ledger'   => array( // Number, film, nominations, wins, first ceremony, its still.
		array( 'tt9900001', 'Harbor of Kings', 11, 7, 32, 'https://image.tmdb.org/t/p/w1280/kings.jpg' ),
		array( 'tt9900002', 'A Bell for &quot;Rosa&quot;', 5, 0, 60, 'https://image.tmdb.org/t/p/w1280/rosa.jpg' ),
		array( 'tt9900003', 'A Film Without a Scene', 4, 2, 5, 'https://image.tmdb.org/t/p/w1280/photo.jpg' ), // Its picture is a photo from the set.
		array( 'tt9900004', 'A Film Without a Picture', 4, 1, 6, '' ),
		array( 'tt9000120', 'Silver Tongue', 6, 1, 96, 'https://image.tmdb.org/t/p/w1280/silver.jpg' ),
	),
	'years'    => array_unique( FRAMES_YEARS ),
	'options'  => array( 'gmt_offset' => '-6' ),
	'version'  => '5.20.0',
	'stored'   => 0,
	'busy'     => array(),
	'planned'  => array(),
	'folder'   => sys_get_temp_dir() . '/lunara-frames-' . getmypid(),
	'fetched'  => array(),
	'refuse'   => 0,
	'seconds'  => 60,
	'hooks'    => array(),
	'scripts'  => array(),
	'page'     => array( 'kind' => 'home', 'id' => 0, 'loop' => array(), 'paged' => 1, 'pages' => 1, 'sort' => 'date_desc', 'query' => array() ),
	'profile'  => array( 'name' => 'Dana Reed', 'role' => 'Critic', 'bio' => 'Dana writes about films & the sea.', 'affiliations' => array( 'A Guild' ), 'contact_email' => 'dana@example.test', 'social_links' => array( array( 'url' => 'https://social.test/dana', 'label' => 'Social' ) ) ),
	'redirect' => '',
);

class WP_Post {
	public $ID, $post_type, $post_title, $post_content, $post_author, $post_date, $post_status, $post_password = '';
	public function __construct( int $id ) {
		$post               = $GLOBALS['site']['posts'][ $id ];
		$this->ID           = $id;
		$this->post_type    = $post['type'];
		$this->post_title   = $post['title'];
		$this->post_content = $post['text'];
		$this->post_author  = $post['author'] ?? 1;
		$this->post_date    = $post['date'] ?? '2026-08-06';
		$this->post_status  = $post['status'] ?? 'publish';
	}
}
class WP_Term {
	public $name, $slug, $taxonomy;
	public function __construct( string $taxonomy, string $name ) { list( $this->taxonomy, $this->name, $this->slug ) = array( $taxonomy, $name, strtolower( $name ) ); }
}
/** Newest first, which is the highest number here. */
class WP_Query {
	public $posts, $max_num_pages = 1, $set = array();
	public function __construct( array $args = array() ) {
		$ids = array_keys( array_filter( $GLOBALS['site']['posts'], static fn( $post ) => ( $args['post_type'] ?? '' ) === $post['type'] && 'publish' === ( $post['status'] ?? 'publish' ) ) );
		rsort( $ids );
		$this->posts = array_map( 'get_post', $ids );
	}
	public function is_main_query() { return $GLOBALS['site']['page']['query']['main'] ?? true; }
	public function is_feed() { return $GLOBALS['site']['page']['query']['feed'] ?? false; }
	public function is_tax( $taxonomy ) { return is_tax( $taxonomy ); }
	public function is_post_type_archive( $type ) { return is_post_type_archive( $type ); }
	public function is_author() { return is_author(); }
	public function is_category() { return is_category(); }
	public function is_tag() { return is_tag(); }
	public function is_date() { return is_date(); }
	public function get( $key ) { return $this->set[ $key ] ?? ''; }
	public function set( $key, $value ) { $this->set[ $key ] = $value; }
}
/** The Oscars plugin knows a large still for some films. */
final class AAT_Film_Stills {
	public static function of( $id ) {
		foreach ( $GLOBALS['site']['ledger'] as $film ) {
			if ( $film[0] === $id && '' !== $film[5] ) {
				return array( 'attachment' => 0, 'url' => $film[5], 'width' => 1920, 'height' => 1080, 'film' => $id );
			}
		}
		return array();
	}
	public static function chosen( $id ) { return isset( $GLOBALS['site']['scenes'][ $id ] ) ? array( 'url' => 'https://image.tmdb.org/t/p/original' . $GLOBALS['site']['scenes'][ $id ], 'width' => 3840, 'height' => 2160 ) : array(); }
}
final class Lunara_Review_Image_Studio {
	public static function resolve_slot( $id, $slot ) { return array( 'attachment_id' => $GLOBALS['site']['banners'][ $id ] ?? 0 ); }
}
$GLOBALS['wpdb'] = new class() {
	public $prefix = 'wp_';
	private static function row( $film ) { return array_combine( array( 'entity_id', 'label', 'nominations', 'wins', 'first_ceremony' ), array_slice( $film, 0, 5 ) ); }
	public function get_results( $sql ) { return array_map( array( self::class, 'row' ), $GLOBALS['site']['ledger'] ); }
	public function prepare( $sql, $id ) { return $id; }
	public function get_row( $id ) { return self::row( current( array_filter( $GLOBALS['site']['ledger'], static fn( $film ) => $film[0] === $id ) ) ); }
};

/* WordPress, as far as these pages use it. */
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['site']['hooks'][ $hook ][ $priority ][] = $callback; }
function add_filter( ...$hook ) { add_action( ...$hook ); }
function frames_callbacks( string $hook ): array {
	$callbacks = $GLOBALS['site']['hooks'][ $hook ] ?? array();
	ksort( $callbacks );
	return array_merge( array(), ...$callbacks );
}
function do_action( $hook, ...$with ) {
	foreach ( frames_callbacks( $hook ) as $callback ) {
		$callback( ...$with );
	}
}
function apply_filters( $hook, $value ) { return 'lunara_frames_seconds' === $hook ? $GLOBALS['site']['seconds'] : array_reduce( frames_callbacks( $hook ), static fn( $value, $filter ) => $filter( $value ), $value ); }
function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['site']['options'][ $key ] = $value;
	++$GLOBALS['site']['stored'];
}
function get_transient( $key ) { return $GLOBALS['site']['busy'][ $key ] ?? false; }
function set_transient( $key, $value, $seconds = 0 ) { $GLOBALS['site']['busy'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['site']['busy'][ $key ] ); }
function wp_next_scheduled( $event ) { return $GLOBALS['site']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['site']['planned'][ $event ] = $time; }
function wp_clear_scheduled_hook( $event ) { unset( $GLOBALS['site']['planned'][ $event ] ); }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['site']['folder'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_get_theme() { return new class() { public function get( $what ) { return $GLOBALS['site']['version']; } }; }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || mkdir( $folder, 0777, true ); }
function wp_delete_file( $file ) { unlink( $file ); }
function wp_get_attachment_url( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? home_url( '/wp-content/uploads/' . $GLOBALS['site']['uploads'][ $id ][0] ) : false; }
function wp_get_attachment_metadata( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['site']['uploads'][ $id ][1], 'height' => $GLOBALS['site']['uploads'][ $id ][2] ) : false; }
function wp_safe_remote_get( $url, $args ) {
	$GLOBALS['site']['fetched'][] = $url;
	return $GLOBALS['site']['refuse']-- > 0 ? array( 'code' => 429, 'body' => 'Slow down' ) : array( 'code' => 200, 'body' => frames_drawing( basename( (string) parse_url( $url, PHP_URL_PATH ) ) ) );
}
function wp_remote_retrieve_response_code( $answer ) { return $answer['code']; }
function wp_remote_retrieve_body( $answer ) { return $answer['body']; }
function get_post( $id ) { return $id instanceof WP_Post ? $id : ( isset( $GLOBALS['site']['posts'][ $id ] ) ? new WP_Post( (int) $id ) : null ); }
function get_posts( $args ) { return ( new WP_Query( $args ) )->posts; }
function get_post_type( $id ) { return get_post( $id )->post_type ?? false; }
function get_post_status( $id ) { return get_post( $id )->post_status ?? false; }
function get_post_field( $field, $id ) { return get_post( $id )->$field; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ?? ''; }
function get_the_title( $post ) { return get_post( $post )->post_title; }
function get_the_date( $format, $post ) { return gmdate( 'F j, Y', strtotime( get_post( $post )->post_date ) ); }
function get_permalink( $post ) { return home_url( array( 'review' => '/reviews/', 'journal' => '/journal/', 'oscar_fact' => '/oscar-facts/', 'movie' => '/film/', 'person' => '/talent/', 'page' => '/' )[ get_post( $post )->post_type ] . 'entry-' . get_post( $post )->ID . '/' ); }
function get_post_type_archive_link( $type ) { return home_url( array( 'review' => '/reviews/', 'journal' => '/journal/', 'oscar_fact' => '/oscar-facts/' )[ $type ] ); }
function get_term_by( $field, $slug, $taxonomy ) { return in_array( (int) $slug, $GLOBALS['site']['years'], true ) ? new WP_Term( $taxonomy, (string) $slug ) : false; }
function get_term_link( $term ) { return home_url( 'lunara_review_year' === $term->taxonomy ? "/review-year/{$term->slug}/" : "/oscar-facts/category/{$term->slug}/" ); }
function get_queried_object() {
	list( $kind, $id ) = array( $GLOBALS['site']['page']['kind'], $GLOBALS['site']['page']['id'] );
	return in_array( $kind, array( 'year', 'kind' ), true ) ? new WP_Term( 'year' === $kind ? 'lunara_review_year' : 'oscar_fact_category', (string) $id ) : null;
}
function get_queried_object_id() { return (int) $GLOBALS['site']['page']['id']; }
function get_query_var( $name ) { return 'paged' === $name && $GLOBALS['site']['page']['paged'] > 1 ? $GLOBALS['site']['page']['paged'] : 0; }
function single_term_title( $before, $print ) { return esc_html( (string) $GLOBALS['site']['page']['id'] ); }
function get_the_archive_title() { return 'Month: <span>' . $GLOBALS['site']['page']['id'] . '</span>'; }
function is_admin() { return ! empty( $GLOBALS['site']['page']['admin'] ); }
function is_feed() { return ! empty( $GLOBALS['site']['page']['feed'] ); }
function is_embed() { return ! empty( $GLOBALS['site']['page']['embed'] ); }
function is_author() { return 'author' === $GLOBALS['site']['page']['kind']; }
function is_category() { return 'category' === $GLOBALS['site']['page']['kind']; }
function is_tag() { return 'tag' === $GLOBALS['site']['page']['kind']; }
function is_date() { return 'date' === $GLOBALS['site']['page']['kind']; }
function is_paged() { return $GLOBALS['site']['page']['paged'] > 1; }
function is_page( $slug ) { return 'page' === $GLOBALS['site']['page']['kind'] && $slug === $GLOBALS['site']['page']['id']; }
function is_singular( $type = '' ) { return 'fact' === $GLOBALS['site']['page']['kind'] && in_array( $type, array( '', 'oscar_fact' ), true ); }
function is_tax( $taxonomy = '' ) { return isset( array( 'year' => array( '' => 1, 'lunara_review_year' => 1 ), 'kind' => array( '' => 1, 'oscar_fact_category' => 1 ) )[ $GLOBALS['site']['page']['kind'] ][ $taxonomy ] ); }
function is_post_type_archive( $type ) { return 'facts' === $GLOBALS['site']['page']['kind'] && 'oscar_fact' === $type; }
function get_header() {}
function get_footer() {}
function get_theme_file_path( $file ) { return dirname( __DIR__ ) . '/' . $file; }
function wp_safe_redirect( $to, $status ) {
	$GLOBALS['site']['redirect'] = "{$status} {$to}";
	return false; // So that the test goes on.
}
function paginate_links( $args ) { return $GLOBALS['site']['page']['pages'] > 1 ? '<span class="page-numbers current">1</span><a class="page-numbers" href="https://example.test/page/2/">2</a><a class="next page-numbers" href="https://example.test/page/2/">' . $args['next_text'] . '</a>' : null; }
function wp_enqueue_script( $name, $uri, $needs ) { $GLOBALS['site']['scripts'][] = array( str_replace( 'lunara-', '', $name ), ...$needs ); }
function wp_script_add_data( $name, $key, $value ) { $GLOBALS['site']['scripts'][ count( $GLOBALS['site']['scripts'] ) - 1 ][] = "{$key} {$value}"; }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function set_url_scheme( $url ) { return $url; }
function trailingslashit( $url ) { return rtrim( $url, '/' ) . '/'; }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( ...$with ) { return end( $with ) . ( false === strpos( end( $with ), '?' ) ? '?' : '&' ) . http_build_query( is_array( $with[0] ) ? $with[0] : array( $with[0] => $with[1] ) ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function wp_trim_words( $text, $count, $more ) { return implode( ' ', array_slice( explode( ' ', $text ), 0, $count ) ) . ( count( explode( ' ', $text ) ) > $count ? $more : '' ); }
function wpautop( $text ) { return '<p>' . implode( '</p><p>', preg_split( '/\n\s*\n/', trim( $text ) ) ) . '</p>'; }
function wptexturize( $text ) { return preg_replace( array( '/(^|\s)"/', '/"/' ), array( '$1&#8220;', '&#8221;' ), $text ); }
function wp_list_pluck( $list, $field ) { return array_column( $list, $field ); }
function wp_kses_post( $html ) { return $html; }
function sanitize_hex_color_no_hash( $color ) { return preg_match( '/^([0-9a-f]{3}){1,2}$/i', $color ) ? $color : null; }
function absint( $number ) { return abs( (int) $number ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function __( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( (string) $url ) ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }

/* The rest of the theme, as far as these pages ask it. */
function lunara_get_review_imdb_title_id( $id ) { return get_post_meta( $id, '_lunara_imdb_title_id' ); }
function lunara_debrief_stage_still( $tt, $id ) { return $GLOBALS['site']['posts'][ $id ]['still'] ?? array(); }
function lunara_headline_art( $id ) { return lunara_calls_art( $GLOBALS['site']['posts'][ $id ]['art'] ?? '', 1920, 1080 ); }
function lunara_home_running_order_poster_url( $id ) { return ''; }
function lunara_search_picture( $key ) { return isset( $GLOBALS['site']['faces'][ $key ] ) ? lunara_calls_art( $GLOBALS['site']['faces'][ $key ][0], 780, 1170 ) + array( 'shape' => 'poster', 'film' => $GLOBALS['site']['faces'][ $key ][1] ) : array(); }
function lunara_get_post_image_framing() { return array(); }
function lunara_get_loop_posts() { return array_map( 'get_post', $GLOBALS['site']['page']['loop'] ); }
function lunara_get_editorial_archive_sort() { return $GLOBALS['site']['page']['sort']; }
function lunara_get_press_profile( $author ) { return $GLOBALS['site']['profile']; }
function lunara_home_oscar_artwork( $slot, $id ) { return ( $GLOBALS['site']['posts'][ $id ]['own'] ?? array() ) + array( 'has_image' => false ); }
function lunara_resolve_oscar_fact_ledger_url( $id ) { return $GLOBALS['site']['posts'][ $id ]['ledger'] ?? ''; }
function lunara_pillar_desk_items() { return array_map( static fn( $key ) => array( 'key' => $key, 'label' => ucfirst( $key ), 'url' => home_url( "/{$key}/" ), 'title' => 'The newest of ' . $key ), array( 'journal', 'reviews', 'oscars' ) ); }
function lunara_pillar_desk_picture( $item ) { return lunara_calls_art( 'oscars' === $item['key'] ? '' : "https://image.tmdb.org/t/p/w1280/door-{$item['key']}.jpg", 1920, 1080 ); }
function lunara_resolve_theme_asset( $file ) { return array( 'path' => dirname( __DIR__ ) . '/' . $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name, $file ) { echo '<link rel="stylesheet" id="' . $name . '-css" href="/theme/' . $file . '">'; }

/** Take functions out of a theme file. */
function frames_borrow( string $file, string ...$names ): void {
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
		eval( str_replace( '__DIR__', var_export( dirname( __DIR__ ) . '/' . dirname( $file ), true ), $code ) ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- single functions of large files.
	}
}
frames_borrow( 'inc/setup.php', 'lunara_image_cdn_source', 'lunara_image_cdn_width_url', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_crop_url', 'lunara_resize_wpcom_image_url' );
frames_borrow( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
frames_borrow( 'inc/ballot.php', 'lunara_ballot_path' );
frames_borrow( 'inc/oscar-calls.php', 'lunara_calls_art', 'lunara_calls_upload', 'lunara_calls_focus', 'lunara_calls_image', 'lunara_calls_rows' );
frames_borrow( 'inc/connect-films.php', 'lunara_connect_films_paragraphs', 'lunara_connect_films_plain' );
frames_borrow( 'inc/journal-headlines.php', 'lunara_headline_words', 'lunara_headline_still' );
frames_borrow( 'inc/live-search.php', 'lunara_search_command_url' );
frames_borrow( 'inc/review-wall.php', 'lunara_review_wall_rows', 'lunara_review_wall_row', 'lunara_review_wall_key', 'lunara_review_wall_fetch', 'lunara_review_wall_write', 'lunara_review_wall_retire' );
foreach ( array( 'helpers', 'review-display-meta', 'frames-colors', 'frames', 'oscar-facts', 'frames-pages' ) as $file ) {
	require dirname( __DIR__ ) . "/inc/{$file}.php";
}
$GLOBALS['wp_query'] = new WP_Query();

/* ---------------------------------------------------------- The made-up stills ---- */

/** @return int[] The color of a still: a strong hue made from its name. 3 of them have none. */
function frames_color( string $file ): array {
	$plain = array( 'still-116.jpg' => array( 150, 150, 150 ), 'still-117.jpg' => array( 11, 12, 14 ), 'still-118.jpg' => array( 236, 236, 236 ) );
	if ( isset( $plain[ $file ] ) ) {
		return $plain[ $file ];
	}
	$hue = ( crc32( $file ) % 360 ) / 60;
	$of  = static fn( $turn ) => (int) round( 255 * ( .18 + .54 * max( 0, min( 1, abs( fmod( $hue + $turn, 6 ) - 3 ) - 1 ) ) ) );
	return array( $of( 0 ), $of( 4 ), $of( 2 ) );
}

/** @return string A still as a file: its color, and the same color darker in the lower third. An upload has its color only at the right. */
function frames_drawing( string $file ): string {
	list( $red, $green, $blue ) = frames_color( $file );

	$image = imagecreatetruecolor( 300, 'wide-108.jpg' === $file ? 100 : 169 );
	$color = static fn( $part ) => imagecolorallocate( $image, (int) ( $red * $part ), (int) ( $green * $part ), (int) ( $blue * $part ) );
	imagefill( $image, 0, 0, $color( 1 ) );
	if ( 'wide-108.jpg' === $file ) {
		imagefilledrectangle( $image, 0, 0, 60, 100, imagecolorallocate( $image, 255, 255, 255 ) );
	} else {
		imagefilledrectangle( $image, 0, 113, 299, 168, $color( .45 ) );
	}
	if ( 'still-119.jpg' === $file ) { // A film that is wider than its still.
		imagefilledrectangle( $image, 0, 0, 299, 24, 0 );
		imagefilledrectangle( $image, 0, 144, 299, 168, 0 );
	}
	ob_start();
	imagejpeg( $image, null, 95 );
	return (string) ob_get_clean();
}

/* ----------------------------------------------------------------- A request ---- */

/** Run the planned build. */
function frames_build(): array {
	$GLOBALS['site']['planned'] = array();
	$GLOBALS['site']['fetched'] = array();
	lunara_frames_build();
	return lunara_frames_state();
}

/**
 * Go to a page.
 *
 * @param string     $kind `author`, `year`, `category`, `tag`, `date`, `facts`, `fact`, `kind`, `page` or `home`.
 * @param int|string $id   What is on it.
 * @param array      $more `loop`, `paged`, `pages`, `sort`, `feed`, …
 */
function frames_visit( string $kind, $id = 0, array $more = array() ): void {
	$ids  = static fn( $type, $test = null ) => array_column( array_filter( ( new WP_Query( array( 'post_type' => $type ) ) )->posts, $test ?? static fn() => true ), 'ID' );
	$loop = array(
		'author' => static fn() => $ids( 'review', static fn( $post ) => $id === $post->post_author ),
		'year'   => static fn() => $ids( 'review', static fn( $post ) => (string) $id === get_post_meta( $post->ID, '_lunara_year' ) ),
		'facts'  => static fn() => $ids( 'oscar_fact' ),
		'fact'   => static fn() => array( $id ),
	);

	$GLOBALS['site']['page'] = $more + array( 'kind' => $kind, 'id' => $id, 'loop' => isset( $loop[ $kind ] ) ? $loop[ $kind ]() : array(), 'paged' => 1, 'pages' => 1, 'sort' => 'date_desc', 'query' => array() );
	$GLOBALS['site']['scripts'] = array();
	$GLOBALS['site']['redirect'] = '';

	$GLOBALS['wp_query']->max_num_pages = $GLOBALS['site']['page']['pages'];
}

/**
 * What a search found, as search.php gives it: posts in their groups, and names of the Oscars Ledger.
 *
 * @param array<string,int[]> $posts   Type => numbers.
 * @param array<string,string> $matches Key => title.
 * @param int                  $total   How many posts the site found, 0 for the ones here.
 */
function frames_found( array $posts, array $matches = array(), int $total = 0, int $before = 0 ): array {
	$groups = array();
	foreach ( $posts as $type => $ids ) {
		$groups[ $type ] = array( 'label' => array( 'review' => 'Reviews', 'journal' => 'Journal', 'movie' => 'Film Dossiers', 'person' => 'Talent', 'page' => 'Site Pages' )[ $type ], 'posts' => array_map( 'get_post', $ids ) );
	}
	$names = array();
	foreach ( $matches as $key => $title ) {
		$names[] = array( 'title' => $title, 'key' => $key, 'url' => home_url( '/oscars/' . strtr( $key, ':', '/' ) . '/' ) );
	}
	return lunara_frames_results( $groups, $names, $total ? $total : array_sum( array_map( 'count', $posts ) ), $before );
}

/** @return string What a function or a template prints. */
function frames_print( callable $print ): string {
	ob_start();
	$print();
	return (string) ob_get_clean();
}

/** @return string The page that stills.php prints. */
function frames_page(): string {
	return frames_print( static function () { require dirname( __DIR__ ) . '/stills.php'; } );
}

if ( '--pages' === ( $argv[1] ?? '' ) && realpath( $argv[0] ) === __FILE__ ) {
	$GLOBALS['site']['folder'] = $argv[2];
	frames_build();
	$pages = array();
	$print = static function ( string $address, string $class, callable $html ) use ( &$pages ): void {
		do_action( 'wp_enqueue_scripts' );
		$head              = frames_print( static fn() => do_action( 'wp_head' ) );
		$html              = $html();
		$pages[ $address ] = array( 'class' => $class, 'head' => $head, 'html' => $html, 'scripts' => array_column( $GLOBALS['site']['scripts'], 0 ) );
	};
	frames_visit( 'author', 1 );
	$print( '/author/dana/', 'archive author', 'frames_page' );
	foreach ( $GLOBALS['site']['years'] as $year ) {
		frames_visit( 'year', $year );
		$print( "/review-year/{$year}/", 'archive tax-lunara_review_year', 'frames_page' );
	}
	frames_visit( 'category', 'Reviews', array( 'loop' => array( 301, 140, 139, 302, 138, 107, 137, 136, 142, 135, 134 ), 'pages' => 3 ) );
	$print( '/category/reviews/', 'archive category', 'frames_page' );
	frames_visit( 'tag', 'Two', array( 'loop' => array( 142, 301 ) ) );
	$print( '/tag/two/', 'archive tag', 'frames_page' );
	frames_visit( 'facts' );
	$print( '/oscar-facts/', 'archive post-type-archive post-type-archive-oscar_fact', 'frames_page' );
	foreach ( $GLOBALS['site']['page']['loop'] as $id ) {
		frames_visit( 'fact', $id );
		$print( "/oscar-facts/entry-{$id}/", 'wp-singular single single-oscar_fact', 'frames_page' );
	}
	frames_visit( 'page', 'oscars' );
	$print( '/oscars/', 'page lunara-oscars-family lunara-oscars-portal-page', 'lunara_render_oscar_fact_of_day' );
	foreach ( array( '' => '', 'ambr harbour' => '', 'zzxqw' => '' ) as $words => $near ) {
		frames_visit( 'search' );
		$print( '/search/?q=' . rawurlencode( $words ), 'search search-results page-template-default page', static fn() => lunara_render_frames_search( $words, $near ) );
	}
	$found = array(
		'coal'   => frames_found( array( 'review' => array( 105, 101, 102, 103, 104, 106 ), 'journal' => array( 301, 302 ), 'person' => array( 401, 403 ), 'movie' => array( 402 ), 'page' => array( 404 ) ), array( 'name:nm9900401' => 'Ada Coal', 'name:nm9900405' => 'Coalman Brothers and the Company of the Long Name' ), 140 ),
		'violet' => frames_found( array( 'review' => array( 116 ), 'journal' => array( 302 ), 'person' => array( 401 ) ) ),
	);
	foreach ( $found as $words => $results ) {
		frames_visit( 'search' );
		$print( "/search/?q={$words}", 'search search-results page-template-default page', static fn() => lunara_render_frames_search( $words, '', $results ) );
	}
	$known  = lunara_frames_known( lunara_frames_folder()[0] );
	$stills = array();
	foreach ( array_merge( ...array_map( static fn( $what ) => json_decode( file_get_contents( lunara_frames_folder()[0] . '/' . lunara_frames_state()[ $what ] ), true )['list'], array( 'films', 'others', 'facts' ) ) ) as $row ) {
		foreach ( $row['cuts'] ?? array( $row ) as $cut ) {
			$file            = basename( (string) parse_url( $cut['still'], PHP_URL_PATH ) );
			$stills[ $file ] = array( vsprintf( '#%02x%02x%02x', frames_color( $file ) ), $cut['x'], $cut['y'] );
		}
	}
	echo json_encode( array( 'pages' => $pages, 'stills' => $stills, 'day' => lunara_oscar_fact_of_day()['id'] ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
}
