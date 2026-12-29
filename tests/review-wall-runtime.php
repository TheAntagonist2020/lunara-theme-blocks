<?php
/**
 * Behavior contract for the Review Wall (inc/review-wall.php).
 *
 * Forty reviews go through the real build in a temporary uploads folder. The
 * checks are about what the two files say, what a page prints before and after
 * the build, what plans a new build, and what stays when a build can not
 * finish. Run with `--fixture <folder>` to build into a folder and print the
 * markup and the poster colours for tests/review-wall-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

class WP_Post {
	public $ID, $post_type, $post_status, $post_title;
	public function __construct( int $id, string $title, string $type = 'review', string $status = 'publish' ) {
		list( $this->ID, $this->post_title, $this->post_type, $this->post_status ) = array( $id, $title, $type, $status );
	}
}

/** Reviews leave newest first, which is the highest ID here. */
class WP_Query {
	public $posts;
	public function __construct( array $args ) {
		krsort( $GLOBALS['wall']['reviews'] );
		$posts       = array_map( static fn( $id, $row ) => new WP_Post( $id, $row['title'] ), array_keys( $GLOBALS['wall']['reviews'] ), $GLOBALS['wall']['reviews'] );
		$this->posts = $args['posts_per_page'] < 0 ? $posts : array_slice( $posts, 0, $args['posts_per_page'] );
	}
}

/** @return array<int,array<string,string>> Forty made-up reviews, by ID. */
function wall_reviews(): array {
	$scores    = array( '5', '4.5', '4', '4', '3.5', '3', '2.5', '5', '1', '2' );
	$years     = array( 2026, 2026, 2025, 2025, 2024, 2022, 2016, 2011, 2004, 1997, 1984, 1958 );
	$directors = array( 'Ada Coal, Ben Coal' => 5, 'Iris Vale' => 4, 'Lena de la Cruz' => 4, 'Omar Reed' => 3, 'Paul North' => 3, 'Tom Vale' => 1 );
	$by        = array();
	foreach ( $directors as $name => $films ) {
		array_push( $by, ...array_fill( 0, $films, $name ) );
	}

	$reviews = array();
	foreach ( range( 101, 140 ) as $n => $id ) {
		$reviews[ $id ] = array(
			'title'    => "Film {$id} – Take {$id}",
			'score'    => $scores[ $n % 10 ],
			'year'     => (string) $years[ $n % 12 ],
			'director' => $by[ $n ] ?? "Director {$id}",
			'imdb'     => 'tt' . ( 1000000 + $id ),
			'poster'   => "https://image.tmdb.org/t/p/w780/poster-{$id}.jpg",
		);
	}
	$reviews[139]['title']  = 'The &#8220;Quiet&#8221; Harbor &#038; Co &#8211; A <b>Loud</b> Ending';
	$reviews[138]['title']  = 'Film Without a Take';
	$reviews[137]['poster'] = '';
	$reviews[136]['score']  = '';
	$reviews[135]['year']   = '';
	$reviews[134]['imdb']   = $reviews[104]['imdb'];
	$reviews[133]['imdb']   = '';
	$reviews[132]['poster'] = 'https://example.test/wp-content/uploads/2026/10/still-132.jpg';
	$reviews[131]['director'] = 'Director 131 | Writer: Someone Else (from a novel)';
	return $reviews;
}

/** @return int[] The one colour of a poster, far from every other one and from the colours of the Wall. */
function wall_colour( int $id ): array {
	$n = $id - 101;
	return array( 70 + 60 * ( $n % 4 ), 70 + 60 * ( intdiv( $n, 4 ) % 4 ), 60 + 80 * intdiv( $n, 16 ) );
}

$GLOBALS['wall'] = array(
	'reviews'  => wall_reviews(),
	'options'  => array(),
	'busy'     => array(),
	'planned'  => array(),
	'uploads'  => sys_get_temp_dir() . '/lunara-wall-' . getmypid(),
	'fetched'  => array(),
	'refuse'   => 0,
	'seconds'  => 20,
	'assets'   => array(),
	'page'     => array( 'gallery' => true, 'sort' => 'release_desc', 'year' => '', 'canvas' => null ),
	'actions'  => array(),
);

/* WordPress, as far as the Wall uses it. */
function add_action( $hook, $callback, $priority = 10, $count = 1 ) { $GLOBALS['wall']['actions'][ $hook ][] = $callback; }
function add_filter( ...$ignored ) {}
function apply_filters( $hook, $value ) { return 'lunara_review_wall_seconds' === $hook ? $GLOBALS['wall']['seconds'] : $value; }
function get_option( $key, $default = false ) { return $GLOBALS['wall']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['wall']['options'][ $key ] = $value; }
function get_transient( $key ) { return $GLOBALS['wall']['busy'][ $key ] ?? false; }
function set_transient( $key, $value, $seconds ) { $GLOBALS['wall']['busy'][ $key ] = $value; }
function delete_transient( $key ) { unset( $GLOBALS['wall']['busy'][ $key ] ); }
function wp_next_scheduled( $event ) { return $GLOBALS['wall']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['wall']['planned'][ $event ] = $time; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['wall']['uploads'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || ( ! is_file( $GLOBALS['wall']['uploads'] ) && mkdir( $folder, 0777, true ) ); }
function wp_delete_file( $file ) { unlink( $file ); }
function set_url_scheme( $url ) { return $url; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function get_post_type_archive_link( $type ) { return home_url( "/{$type}s/" ); }
function get_permalink( $post ) { return home_url( '/reviews/film-' . ( $post->ID ?? $post ) . '/' ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( $args, $url ) { return strtok( $url, '?' ) . '?' . http_build_query( $args ); }
function untrailingslashit( $text ) { return rtrim( $text, '/' ); }
function get_the_title( $post ) { return $post->post_title; }
function get_post_type( $id ) { return $id < 900 ? 'review' : 'journal'; }
function get_post_status( $id ) { return 'publish'; }
function get_post_meta( $id, $key, $single = false ) {
	$fields = array( '_lunara_score' => 'score', '_lunara_year' => 'year', '_lunara_director' => 'director', '_lunara_imdb_title_id' => 'imdb', '_lunara_tmdb_poster_url' => 'poster' );
	return isset( $fields[ $key ] ) ? $GLOBALS['wall']['reviews'][ $id ][ $fields[ $key ] ] : '';
}
function wp_safe_remote_get( $url, $args ) {
	$GLOBALS['wall']['fetched'][] = $url;
	return $GLOBALS['wall']['refuse']-- > 0 ? array( 'code' => 429, 'body' => 'Slow down' ) : array( 'code' => 200, 'body' => wall_poster( (int) preg_replace( '/^.*-(\d+)\.jpg.*$/', '$1', $url ) ) );
}
function wp_remote_retrieve_response_code( $answer ) { return $answer['code']; }
function wp_remote_retrieve_body( $answer ) { return $answer['body']; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function absint( $number ) { return abs( (int) $number ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function wp_unique_id( $prefix ) { static $id = 0; return $prefix . ++$id; }
function __( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', $url ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function wp_kses_post( $html ) { return $html; }
function wp_enqueue_style( $name ) { $GLOBALS['wall']['assets'][] = "{$name} style"; }
function wp_enqueue_script( $name ) { $GLOBALS['wall']['assets'][] = "{$name} script"; }
function wp_script_add_data() {}
function wp_style_is( $name ) { return false; }
function has_block( $name, $post ) { return false !== strpos( $post->post_title, "<!-- wp:{$name} " ); }
function wp_count_posts() { return (object) array( 'publish' => count( $GLOBALS['wall']['reviews'] ) ); }

/* The rest of the theme, as far as the Wall asks it. */
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_reviews_archive_studio_is_gallery_request() { return $GLOBALS['wall']['page']['gallery']; }
function lunara_get_review_archive_sort() { return $GLOBALS['wall']['page']['sort']; }
function lunara_get_review_archive_year() { return $GLOBALS['wall']['page']['year']; }
function lunara_archive_canvas_post( $type ) { return $GLOBALS['wall']['page']['canvas']; }
function lunara_render_home_name_film() { return '<!-- Name the film -->'; }
function lunara_render_home_ballot() { return '<!-- The ballot -->'; }

/** Take one function out of a theme file. */
function wall_borrow( string $file, string $name ): void {
	$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
	$code   = '';
	$depth  = 0;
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
foreach ( array( 'lunara_resize_tmdb_image_url', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url' ) as $name ) {
	wall_borrow( 'inc/setup.php', $name );
}
wall_borrow( 'inc/debrief.php', 'lunara_render_stars' );
wall_borrow( 'inc/page-sections.php', 'lunara_section_text' );
require dirname( __DIR__ ) . '/inc/helpers.php';
require dirname( __DIR__ ) . '/inc/review-display-meta.php';
require dirname( __DIR__ ) . '/inc/home-running-order.php';
require dirname( __DIR__ ) . '/inc/review-wall.php';

/** A poster of one colour. An upload is a wide still with its colour in the middle, and red at both sides. */
function wall_poster( int $id ): string {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return (string) base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
	}
	$wide    = 132 === $id;
	$picture = imagecreatetruecolor( $wide ? 300 : 92, 138 );
	imagefill( $picture, 0, 0, imagecolorallocate( $picture, 255, 0, 0 ) );
	imagefilledrectangle( $picture, $wide ? 100 : 0, 0, $wide ? 200 : 92, 138, imagecolorallocate( $picture, ...wall_colour( $id ) ) );
	ob_start();
	imagepng( $picture );
	return (string) ob_get_clean();
}

function wall_files( string $kind = '' ): array {
	return array_map( 'basename', (array) glob( $GLOBALS['wall']['uploads'] . "/lunara-wall/{$kind}*" ) );
}
function wall_list(): array {
	return json_decode( file_get_contents( $GLOBALS['wall']['uploads'] . '/lunara-wall/' . lunara_review_wall_state()['list'] ), true );
}
/** The row of one review in the list, by its name on the site. */
function wall_row( int $id ): array {
	foreach ( wall_list()['reviews'] as $row ) {
		if ( "/reviews/film-{$id}/" === $row[5] ) {
			return $row;
		}
	}
	throw new RuntimeException( "No row for {$id}" );
}
/** Runs the planned build, and says how many pictures it asked for. */
function wall_build(): int {
	$GLOBALS['wall']['planned'] = array();
	$GLOBALS['wall']['fetched'] = array();
	lunara_review_wall_build();
	return count( $GLOBALS['wall']['fetched'] );
}
/** @return int|false Seconds until the planned build. */
function wall_planned() {
	return isset( $GLOBALS['wall']['planned'][ LUNARA_REVIEW_WALL_EVENT ] ) ? $GLOBALS['wall']['planned'][ LUNARA_REVIEW_WALL_EVENT ] - time() : false;
}
function wall_empty(): void {
	foreach ( array( '/lunara-wall/thumbs/*', '/lunara-wall/*', '/lunara-wall', '' ) as $what ) {
		foreach ( (array) glob( $GLOBALS['wall']['uploads'] . $what ) as $path ) {
			is_dir( $path ) ? @rmdir( $path ) : unlink( $path );
		}
	}
}

if ( isset( $argv[1] ) && '--fixture' === $argv[1] ) {
	$GLOBALS['wall']['uploads'] = $argv[2];
	lunara_review_wall_build();
	// The copy with half the width that the server of the site makes for a phone.
	imagepng( imagescale( imagecreatefromstring( file_get_contents( $argv[2] . '/lunara-wall/' . lunara_review_wall_state()['sheet'] ) ), LUNARA_REVIEW_WALL_CELL[0] * LUNARA_REVIEW_WALL_CELL[2] / 2 ), $argv[2] . '/lunara-wall/half.png' );
	echo json_encode(
		array(
			'home'    => lunara_render_home_running_order(),
			'archive' => lunara_render_archive_review_wall( 2 ),
			'block'   => lunara_section_review_wall( array( 'title' => 'Ein Titel', 'newest' => false ) ),
			'reviews' => array_map( static fn( $id, $row ) => $row + array( 'id' => $id, 'colour' => wall_colour( $id ) ), array_keys( $GLOBALS['wall']['reviews'] ), $GLOBALS['wall']['reviews'] ),
			'sheet'   => lunara_review_wall_state()['sheet'],
		)
	);
	exit( 0 );
}

register_shutdown_function( 'wall_empty' );
$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL: {$message}\n  got:      " . json_encode( $actual ) . "\n  expected: " . json_encode( $expected ) . "\n" );
		exit( 1 );
	}
}
function yes( $value, string $message ): void { same( (bool) $value, true, $message ); }

// 1. Before the first build: the pages are as they were, and one build is planned.
$before = lunara_render_home_running_order();
yes( false !== strpos( $before, 'lunara-home-running-order-grid' ), 'Home shows the posters of The Running Order' );
same( array( lunara_section_review_wall(), lunara_render_archive_review_wall( 2 ) ), array( '', '' ), 'The block and the Reviews page print nothing' );
lunara_review_wall_ensure();
same( wall_planned(), 0, 'The first build is planned for now' );

// 2. The build.
same( wall_build(), 39, 'Each poster is fetched once; the review without one asks for none' );
$list = wall_list();
same( count( $list['reviews'] ), 40, 'Every review is in the list' );
same( array_slice( array_column( $list['reviews'], 5 ), 0, 3 ), array( '/reviews/film-140/', '/reviews/film-139/', '/reviews/film-138/' ), 'The newest review comes first' );
same( array_slice( wall_row( 101 ), 0, 8 ), array( 'Film 101', 'Take 101', 2026, 'Ada Coal, Ben Coal', 5, '/reviews/film-101/', 'tt1000101', '/poster-101.jpg' ), 'A row holds the film, the take, the year, the director, the score, the address, the film number and the poster' );
same( array_slice( wall_row( 139 ), 0, 2 ), array( 'The “Quiet” Harbor & Co', 'A Loud Ending' ), 'A title is plain text' );
same( wall_row( 138 )[1], '', 'A title without a dash has no take' );
same( array( wall_row( 136 )[4], wall_row( 135 )[2] ), array( 0, 0 ), 'No score and no year are 0' );
same( wall_row( 134 )[6], wall_row( 104 )[6], 'Two reviews of one film are one film' );
same( wall_row( 133 )[6], 'r133', 'A review without a film number has its own' );
yes( false !== strpos( wall_row( 132 )[7], '/still-132.jpg?resize=342%2C513' ), 'An upload is cropped to the shape of a poster' );
same( wall_row( 131 )[3], 'Director 131', 'A writer who is named beside the director is left out' );
same( lunara_review_wall_state()['names'], array( array( 'Coal', 'Coal' ), array( 'de la Cruz', 'de la Cruz' ), array( 'Iris Vale', 'Iris Vale' ), array( 'North', 'North' ) ), 'The four directors with the most reviews, and the newest review wins a tie. Two people who always work together are one name; a name that two people have is full' );

$drawn = function_exists( 'imagecreatetruecolor' );
if ( $drawn ) {
	same( wall_row( 137 )[8], -1, 'A review without a poster has no place' );
	same( $list['fine'], lunara_review_wall_state()['fine'], 'The list names the large sheet for the script' );
	foreach ( array( 'sheet' => 1, 'fine' => 2 ) as $name => $scale ) {
		list( $width, $height, $columns ) = array( LUNARA_REVIEW_WALL_CELL[0] * $scale, LUNARA_REVIEW_WALL_CELL[1] * $scale, LUNARA_REVIEW_WALL_CELL[2] );
		$sheet = imagecreatefromstring( file_get_contents( $GLOBALS['wall']['uploads'] . '/lunara-wall/' . lunara_review_wall_state()[ $name ] ) );
		same( array( imagesx( $sheet ), imagesy( $sheet ) ), array( $width * $columns, $height * 2 ), "The {$name} has a place for each of 39 posters" );
		foreach ( array( 101, 120, 132, 140 ) as $id ) {
			$place = wall_row( $id )[8];
			foreach ( array( 4, $width - 5 ) as $x ) {
				$pixel = imagecolorsforindex( $sheet, imagecolorat( $sheet, $place % $columns * $width + $x, intdiv( $place, $columns ) * $height + 40 ) );
				$far   = max( array_map( static fn( $a, $b ) => abs( $a - $b ), array_slice( array_values( $pixel ), 0, 3 ), wall_colour( $id ) ) );
				yes( $far < 40, "Poster {$id} stands in place {$place} of the {$name}, from edge to edge (the colour is {$far} off)" );
			}
		}
	}
} else {
	echo "PHP has no GD here: the sheets of posters are not checked.\n";
}

// 3. What the pages print.
$home = lunara_render_home_running_order();
same( array( substr_count( $home, '<section' ), substr_count( $home, 'data-lunara-site-studio-section="featured"' ), substr_count( $home, 'lunara-home-running-order' ) ), array( 1, 1, 0 ), 'On Home the Wall takes the place of The Running Order' );
same( array_map( static fn( $html ) => substr_count( $html, '<!-- Name the film --><!-- The ballot -->' ), array( $home, strstr( $home, '</section>' ), $before ) ), array( 1, 1, 0 ), 'Name the film and the ballot stand under the Wall, and wait for it' );
preg_match_all( '#<a [^>]*href="([^"]+)"#', $home, $links );
same( $links[1], array( '/reviews/film-140/', '/reviews/film-139/', '/reviews/film-138/', '/reviews/film-137/', 'https://example.test/reviews/' ), 'The newest review is on the card, the next three are links, and the last link is the Reviews page' );
yes( false !== strpos( $home, 'All 40 reviews.' ), 'The introduction counts the reviews' );
yes( false !== strpos( $home, 'The “Quiet” Harbor &amp; Co' ), 'Titles are escaped' );
foreach ( array( lunara_review_wall_state()['list'] => 'data-lunara-review-wall="', lunara_review_wall_state()['sheet'] => 'src="' ) as $file => $before ) {
	yes( '' === $file || false !== strpos( $home, $before . 'https://example.test/wp-content/uploads/lunara-wall/' . $file . '"' ), "The page names the file {$file}" );
}
same( array_values( array_unique( $GLOBALS['wall']['assets'] ) ), array( 'lunara-review-wall style', 'lunara-review-wall script' ), 'The Wall brings its stylesheet and its script' );
$block = lunara_section_review_wall( array( 'title' => 'Mine & yours', 'copy' => 'Two words', 'newest' => false ) );
yes( false !== strpos( $block, '>Mine &amp; yours</h2>' ) && false !== strpos( $block, '>Two words</p>' ), 'The block prints its own words' );
same( array( substr_count( $block, '<li>' ), substr_count( $block, 'Go to the Reviews page' ) ), array( 0, 0 ), 'The block leaves the newest reviews out when asked' );
preg_match_all( '# id="([^"]+)"#', $home . $block, $names );
same( count( $names[1] ), count( array_unique( $names[1] ) ), 'Two Walls on one page have two names' );

// 4. The Reviews page: the Wall opens the first page in its own order, and no other.
yes( false !== strpos( lunara_render_archive_review_wall( 7 ), 'style="order:7 !important;"' ), 'The Wall takes its place in the order of the page' );
$page = $GLOBALS['wall']['page'];
foreach ( array( 'page 2' => array( 'gallery' => false ), 'another order' => array( 'sort' => 'rating_desc' ), 'one year' => array( 'year' => '2026' ), 'a Wall that already stands there as a block' => array( 'canvas' => new WP_Post( 7, '<!-- wp:lunara/review-wall /-->', 'lunara_canvas' ) ) ) as $what => $change ) {
	$GLOBALS['wall']['page'] = array_merge( $page, $change );
	same( lunara_render_archive_review_wall( 2 ), '', "The Reviews page has no second Wall for {$what}" );
}
$GLOBALS['wall']['page'] = array_merge( $page, array( 'canvas' => new WP_Post( 7, '<!-- wp:paragraph -->Hello', 'lunara_canvas' ) ) );
yes( lunara_render_archive_review_wall( 2 ), 'Other blocks on the page do not take the Wall away' );
$GLOBALS['wall']['page'] = $page;

// 5. A change plans one build, a minute later, and a build does only the new work.
$review  = new WP_Post( 101, 'Film 101' );
$journal = new WP_Post( 901, 'News', 'journal' );
$plan    = static function ( callable $change ) {
	$GLOBALS['wall']['planned'] = array();
	$change();
	return wall_planned();
};
same( $plan( static fn() => lunara_review_wall_on_status( 'publish', 'draft', $review ) ), 60, 'A new review' );
same( $plan( static fn() => lunara_review_wall_on_status( 'trash', 'publish', $review ) ), 60, 'A review that goes to the trash' );
same( $plan( static fn() => lunara_review_wall_on_delete( 101, $review ) ), 60, 'A review that is deleted' );
same( $plan( static fn() => lunara_review_wall_on_meta( 1, 101, '_lunara_score' ) ), 60, 'A new score' );
same( $plan( static fn() => lunara_review_wall_on_status( 'draft', 'draft', $review ) ), false, 'A draft plans nothing' );
same( $plan( static fn() => lunara_review_wall_on_status( 'publish', 'draft', $journal ) ), false, 'An article plans nothing' );
same( $plan( static fn() => lunara_review_wall_on_meta( 1, 901, '_thumbnail_id' ) ), false, 'A picture of an article plans nothing' );
same( $plan( static fn() => lunara_review_wall_on_meta( 1, 101, '_edit_lock' ) ), false, 'An open editor plans nothing' );
same( $plan( 'lunara_review_wall_ensure' ), false, 'A finished Wall plans nothing' );

$first = lunara_review_wall_state();
same( array( wall_build(), lunara_review_wall_state() ), array( 0, $first ), 'Without a change, a build fetches nothing and the files keep their names' );
$GLOBALS['wall']['reviews'][101]['score'] = '1.5';
same( wall_build(), 0, 'A new score fetches nothing' );
$second = lunara_review_wall_state();
same( array( wall_row( 101 )[4], $second['list'] === $first['list'], $second['sheet'] === $first['sheet'] ), array( 1.5, false, true ), 'A new score makes a new list and keeps the sheet' );
yes( in_array( $first['list'], wall_files(), true ), 'A page in a cache still finds the list it was printed with' );
foreach ( array( 'list', 'sheet', 'fine' ) as $name ) {
	if ( '' !== $first[ $name ] ) {
		touch( $GLOBALS['wall']['uploads'] . '/lunara-wall/' . $first[ $name ], time() - 8 * DAY_IN_SECONDS );
	}
}
$places = array_column( wall_list()['reviews'], 8, 5 );
$GLOBALS['wall']['reviews'][141] = array( 'title' => 'Film 141 – Take 141' ) + $GLOBALS['wall']['reviews'][140];
$GLOBALS['wall']['reviews'][141]['poster'] = 'https://image.tmdb.org/t/p/w780/poster-141.jpg';
same( wall_build(), 1, 'A new review fetches its own poster' );
same( in_array( $first['list'], wall_files(), true ), false, 'After a week the old list leaves' );
if ( $drawn ) {
	same( array_values( array_diff( array( $first['sheet'], $first['fine'] ), wall_files() ) ), array(), 'The two sheets stay for a week after they are replaced' );
	foreach ( array( 'sheet', 'fine' ) as $name ) {
		touch( $GLOBALS['wall']['uploads'] . '/lunara-wall/' . $first[ $name ], time() - 8 * DAY_IN_SECONDS );
	}
}
if ( $drawn ) {
	same( array_diff_assoc( array_column( wall_list()['reviews'], 8, 5 ), $places ), array( '/reviews/film-141/' => 39 ), 'The new poster stands at the end of the sheet, and no other poster moves' );
}
$GLOBALS['wall']['reviews'][101]['score'] = '2';
wall_build();
same( array_intersect( array( $first['sheet'], $first['fine'] ), wall_files() ), array(), 'Then they leave too' );
unset( $GLOBALS['wall']['reviews'][141] );
wall_build();
same( count( glob( $GLOBALS['wall']['uploads'] . '/lunara-wall/thumbs/*' ) ), 39, 'The poster of a review that is gone leaves too' );

// 6. A build that can not finish leaves what is there.
$last = lunara_review_wall_state();
foreach ( glob( $GLOBALS['wall']['uploads'] . '/lunara-wall/thumbs/*' ) as $file ) {
	unlink( $file );
}
$GLOBALS['wall']['seconds'] = 0;
same( array( wall_build(), lunara_review_wall_state(), wall_planned() ), array( 0, $last, 60 ), 'When the time ends, the Wall stays as it is and the work goes on a minute later' );
$GLOBALS['wall']['seconds'] = 20;
$GLOBALS['wall']['refuse']  = 100;
same( array( wall_build(), wall_planned() ), array( 5, DAY_IN_SECONDS ), 'A server that refuses 5 posters in a row gets no more questions until the next day' );
same( count( wall_list()['reviews'] ), 40, 'The Wall then shows letters in place of the posters' );
$GLOBALS['wall']['refuse'] = 0;
same( array( wall_build(), lunara_review_wall_state() ), array( 39, $last ), 'The next build brings the posters back' );
$GLOBALS['wall']['busy']['lunara_review_wall_busy'] = 1;
same( array( wall_build(), wall_planned() ), array( 0, 60 ), 'Two builds never run at the same time' );
$GLOBALS['wall']['busy'] = array();

wall_empty();
file_put_contents( $GLOBALS['wall']['uploads'], 'no folder can be made here' );
wall_build();
same( array( lunara_review_wall_state(), wall_planned() ), array( $last, DAY_IN_SECONDS ), 'When nothing can be written, the last build stays' );
$GLOBALS['wall']['options'] = array();
wall_build();
same( array( lunara_review_wall_state(), $plan( 'lunara_review_wall_ensure' ) ), array( array(), false ), 'A server that can not write has no Wall, and visitors do not plan a build again and again' );
yes( false !== strpos( lunara_render_home_running_order(), 'lunara-home-running-order-grid' ), 'Home then shows The Running Order' );

echo "Review Wall: {$checks} checks passed.\n";
