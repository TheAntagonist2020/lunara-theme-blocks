<?php
/**
 * Behavior contract for Draw your line (inc/draw-line.php).
 *
 * The films come from a real build of the Review Wall: forty made-up reviews
 * (tests/review-wall-runtime.php --fixture). The checks are about which films
 * make a line, what the section prints, and where it stands. Run with
 * `--fixture <folder>` to print the markup for tests/draw-line-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

class WP_Post {
	public $ID, $post_type = 'review', $post_status = 'publish', $post_title, $post_content = '';
	public function __construct( int $id, string $title, string $content = '' ) {
		list( $this->ID, $this->post_title, $this->post_content ) = array( $id, $title, $content );
	}
}
class WP_Term {
	public $name, $slug, $taxonomy = 'lunara_director';
	public function __construct( string $name ) {
		// WordPress keeps the name of a term with its entities.
		list( $this->name, $this->slug ) = array( htmlspecialchars( $name ), sanitize_title( $name ) );
	}
}

$fixture = isset( $argv[1] ) && '--fixture' === $argv[1];
$folder  = $fixture ? $argv[2] : sys_get_temp_dir() . '/lunara-line-' . getmypid();
$wall    = json_decode( (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/review-wall-runtime.php' ) . ' --fixture ' . escapeshellarg( $folder ) ), true );
$lists   = glob( $folder . '/lunara-wall/reviews-*.json' );

$GLOBALS['line'] = array(
	'folder' => $folder,
	'state'  => array( 'format' => 1, 'list' => basename( (string) end( $lists ) ), 'reviews' => 40 ),
	'terms'  => array( 'Ada Coal, Ben Coal', 'Iris Vale', 'Lena de la Cruz', 'Omar Reed', 'Paul North', 'Tom Vale' ),
	'page'   => array( 'term' => null, 'paged' => false, 'sort' => 'release_desc', 'post' => null, 'type' => '', 'canvas' => null, 'front' => false, 'title' => 'Films <em>at</em> Sea', 'editor' => false ),
	'assets' => array(),
	'metas'  => array(),
);
foreach ( $wall['reviews'] as $review ) {
	$GLOBALS['line']['metas'][ $review['id'] ] = $review;
}

/* WordPress, as far as the line uses it. */
function add_action( ...$ignored ) {}
function add_filter( ...$ignored ) {}
function apply_filters( $hook, $value ) { return $value; }
function get_option( $key, $default = false ) { return 'lunara_review_wall' === $key ? $GLOBALS['line']['state'] : $default; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['line']['folder'], 'baseurl' => 'https://example.test/wp-content/uploads', 'error' => false ); }
function set_url_scheme( $url ) { return $url; }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function get_permalink( $post = 0 ) { return $post ? home_url( '/reviews/film-' . ( $post->ID ?? $post ) . '/' ) : home_url( '/at-sea/' ); }
function get_post( $id ) { return new WP_Post( $id, "Film {$id} – Take {$id}" ); }
function get_post_meta( $id, $key, $single = false ) {
	$fields = array( '_lunara_score' => 'score', '_lunara_year' => 'year', '_lunara_director' => 'director' );
	return isset( $fields[ $key ] ) ? $GLOBALS['line']['metas'][ $id ][ $fields[ $key ] ] : '';
}
function get_the_title( $post = null ) { return $post ? $post->post_title : $GLOBALS['line']['page']['title']; }
function get_terms( $args ) {
	$GLOBALS['line']['asked'][] = $args['name'];
	return array_map( static fn( $name ) => new WP_Term( $name ), array_values( array_intersect( $GLOBALS['line']['terms'], $args['name'] ) ) );
}
function get_term_link( $term ) { return home_url( "/director/{$term->slug}/" ); }
function is_tax( $taxonomy ) { return 'lunara_director' === $taxonomy && $GLOBALS['line']['page']['term']; }
function is_paged() { return $GLOBALS['line']['page']['paged']; }
function is_singular() { return $GLOBALS['line']['page']['post'] instanceof WP_Post; }
function is_front_page() { return $GLOBALS['line']['page']['front']; }
function is_post_type_archive( $type ) { return $type === $GLOBALS['line']['page']['type']; }
function get_queried_object() { return $GLOBALS['line']['page']['term'] ?? $GLOBALS['line']['page']['post']; }
function has_block( $name, $post ) { return false !== strpos( $post->post_content, "<!-- wp:{$name} " ); }
function current_user_can( $what ) { return 'edit_posts' === $what && $GLOBALS['line']['page']['editor']; }
function sanitize_title( $text ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $text ) ) ), '-' ); }
function remove_accents( $text ) { return strtr( $text, array( 'é' => 'e', 'É' => 'E' ) ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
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
function wp_kses_post( $html ) { return $html; }
function get_header() {}
function get_footer() {}
function term_description() { return $GLOBALS['line']['page']['description'] ?? ''; }
function wp_enqueue_style( $name ) { $GLOBALS['line']['assets'][] = "{$name} style"; }
function wp_enqueue_script( $name ) { $GLOBALS['line']['assets'][] = "{$name} script"; }
function wp_script_add_data() {}
function wp_style_is( $name ) { return false; }

/* The rest of the theme, as far as the line asks it. */
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['line']['assets'][] = "{$name} in the head"; }
function lunara_get_review_archive_sort() { return $GLOBALS['line']['page']['sort']; }
function lunara_get_loop_posts() { return array(); }
function lunara_render_review_archive_shell( $args ) { $GLOBALS['line']['shell'] = $args; return ''; }
function lunara_archive_canvas_post( $type ) { return $GLOBALS['line']['page']['canvas']; }

/** Take one function out of a theme file. */
function line_borrow( string $file, string $name ): void {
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
	line_borrow( 'inc/setup.php', $name );
}
line_borrow( 'inc/debrief.php', 'lunara_render_stars' );
line_borrow( 'inc/page-sections.php', 'lunara_section_text' );
require dirname( __DIR__ ) . '/inc/helpers.php';
require dirname( __DIR__ ) . '/inc/review-display-meta.php';
require dirname( __DIR__ ) . '/inc/home-running-order.php';
require dirname( __DIR__ ) . '/inc/review-wall.php';
require dirname( __DIR__ ) . '/inc/draw-line.php';

/** The page that a visitor is on. */
function line_page( array $page = array() ): void {
	static $plain;
	$plain                     = $plain ?? $GLOBALS['line']['page'];
	$GLOBALS['line']['page']   = $page + $plain;
	$GLOBALS['line']['assets'] = array();
}
/** What a section says about its films, from left to right. */
function line_films( string $html, string $what = 'film' ): array {
	preg_match_all( '/<li data-film="[^>]*\sdata-' . $what . '="([^"]*)"|<li data-film="([^"]*)"/', $html, $found );
	return 'film' === $what ? $found[2] : $found[1];
}
function line_section( string $html ): array {
	preg_match( '/data-lunara-draw-line="([^"]*)" data-name="([^"]*)" data-page="([^"]*)"/', $html, $found );
	return array_slice( $found, 1 );
}
function line_text( string $html, string $part ): string {
	preg_match( '/lunara-draw-line-' . $part . '"[^>]*>(.*?)<\/(?:h2|p|ul)>/s', $html, $found );
	return trim( html_entity_decode( strip_tags( $found[1] ?? '' ), ENT_QUOTES ) );
}

if ( $fixture ) {
	$names = implode( "\n", array_map( static fn( $id ) => "Film {$id}", array( 101, 102, 103, 105, 106, 107, 108, 109, 110, 111, 112, 113 ) ) );
	line_page( array( 'term' => new WP_Term( 'Iris Vale' ) ) );
	$director = lunara_render_director_line( 2 );
	line_page();
	echo json_encode(
		array(
			'director' => $director,
			'block'    => lunara_section_draw_line( array( 'films' => $names, 'title' => 'Draw the year' ) ),
			'many'     => lunara_section_draw_line( array( 'films' => 'Film', 'title' => 'Draw them all' ) ),
			'three'    => lunara_section_draw_line( array( 'whose' => 'Omar Reed' ) ),
			'door'     => lunara_render_draw_line_door( 107 ),
			'reviews'  => $wall['reviews'],
		)
	);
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

// 1. The films: each one that has a review with a score and a year.
$films = lunara_draw_line_films();
same( count( $films ), 37, 'Of 40 reviews, one has no score, one has no year, and one film has two reviews' );
same( array( $films['tt1000104']['url'], $films['tt1000104']['score'], $films['tt1000104']['year'] ), array( '/reviews/film-134/', 4, 1997 ), 'The newest review of a film speaks for it' );
same( array_keys( lunara_draw_line_directors() ), array( 'Paul North', 'Omar Reed', 'Lena de la Cruz', 'Iris Vale', 'Ada Coal, Ben Coal' ), 'Three films make a line, and the director of the newest review comes first' );
same( array_map( 'count', array_values( lunara_draw_line_directors() ) ), array( 3, 3, 4, 4, 4 ), 'Each director has the films of their reviews' );
same( array_map( 'lunara_draw_line_name', array( 'Iris Vale', 'Ada Coal, Ben Coal', 'Ann, Bo, Cy' ) ), array( 'Iris Vale', 'Ada Coal and Ben Coal', 'Ann, Bo and Cy' ), 'Two names read as two names' );

// 2. Films by name.
$named = static function ( string $lines ): array {
	list( $films, $missing ) = lunara_draw_line_named( $lines );
	return array( array_values( array_map( static fn( $film ) => $film['film'], $films ) ), $missing );
};
same( $named( "Film 118\r\n  film 109 \n\nFILM 101" ), array( array( 'Film 118', 'Film 109', 'Film 101' ), array() ), 'One name on each line, in any case and with any space' );
same( count( $named( 'Film' )[0] ), 36, 'One word stands for every film whose title starts with it' );
same( $named( "Fil\nFilm 1" ), array( array(), array( 'Fil', 'Film 1' ) ), 'A name stands for whole words' );
same( $named( "Film 109 (2004)\nFilm 108 (1999)" ), array( array( 'Film 109' ), array( 'Film 108 (1999)' ) ), 'With a year, it is the film of that year' );
same( $named( 'quiet harbor & co' )[0], array( 'The “Quiet” Harbor & Co' ), 'Quotation marks, signs and a first "The" do not matter' );
same( $named( "Film 101\nFilm\nFilm 101" )[1], array(), 'A film that two lines name is one film' );
yes( ! array_diff( array( 'Iron Man', 'Thor', 'Avengers' ), explode( "\n", lunara_draw_line_sets()['marvel'][1] ) ), 'Marvel is ready to choose' );

// 3. The section.
$html = lunara_section_draw_line( array( 'whose' => 'Iris Vale' ) );
same( line_films( $html ), array( 'tt1000109', 'tt1000108', 'tt1000107', 'tt1000106' ), 'The films stand from the oldest to the newest' );
same( array( line_films( $html, 'year' ), line_films( $html, 'score' ) ), array( array( '2004', '2011', '2016', '2022' ), array( '1', '5', '2.5', '3' ) ), 'Each film has its year and its score' );
same( line_films( $html, 'age' ), array( '3', '2', '1', '0' ), 'A shared line counts the films from the oldest review to the newest' );
same( line_section( $html ), array( 'iris-vale', 'Iris Vale', 'https://example.test/director/iris-vale/' ), 'A line of a director belongs to the page of that director, on every page' );
same( array( line_text( $html, 'title' ), line_text( $html, 'copy' ) ), array( 'Draw your line', 'Score 4 films by Iris Vale in one go. Then see the line of Lunara Film.' ), 'The section says what to do' );
yes( false !== strpos( $html, 'href="/reviews/film-108/"' ) && false !== strpos( $html, 'data-take="Take 108"' ) && false !== strpos( $html, 'style="--score:2.5"' ), 'A film leads to its review, and stands on its score without JavaScript' );
yes( false !== strpos( $html, 'src="https://image.tmdb.org/t/p/w185/poster-108.jpg"' ) && false !== strpos( $html, 'data-poster="/poster-108.jpg"' ), 'A poster comes at the size of the chart' );
same( lunara_draw_line_poster( 'https://i0.wp.com/a.test/b.jpg?quality=86&ssl=1&resize=342%2C513', 92 ), 'https://i0.wp.com/a.test/b.jpg?quality=86&ssl=1&resize=92%2C138', 'An upload comes from the image CDN, at that size too' );
$films_of = lunara_section_draw_line( array( 'films' => "The “Quiet” Harbor & Co\nFilm 137\nFilm 138\nFilm Without" ) );
yes( false !== strpos( $films_of, '<span class="lunara-draw-line-name">The “Quiet” Harbor &amp; Co</span>' ) && false === strpos( $films_of, '<b>' ), 'A title is text and never markup' );
same( substr_count( $films_of, '<img' ), 2, 'A film without a poster has no picture' );
same( line_text( lunara_section_draw_line( array( 'whose' => 'Ada Coal, Ben Coal' ) ), 'copy' ), 'Score 4 films by Ada Coal and Ben Coal in one go. Then see the line of Lunara Film.', 'Two directors have one line' );

// 4. The other lines, those with the most films first.
preg_match_all( '/data-line="([^"]*)">\s*<span>([^<]*)<\/span>\s*<small>([^<]*)</', $html, $more );
same( array( $more[1], $more[2], $more[3] ), array( array( 'lena-de-la-cruz', 'ada-coal-ben-coal', 'paul-north', 'omar-reed' ), array( 'Lena de la Cruz', 'Ada Coal and Ben Coal', 'Paul North', 'Omar Reed' ), array( '4 films', '4 films', '3 films', '3 films' ) ), 'A line leads to the lines of the other directors' );
yes( false !== strpos( $html, 'href="https://example.test/director/omar-reed/#draw-your-line"' ), 'And to the place on their pages' );
$GLOBALS['line']['terms'] = array( 'Iris Vale', 'Omar Reed' );
preg_match_all( '/data-line="([^"]*)"/', lunara_section_draw_line( array( 'whose' => 'Iris Vale' ) ), $more );
same( $more[1], array( 'omar-reed' ), 'A director without a page is not in the list' );
$GLOBALS['line']['terms'] = array( 'Ada Coal, Ben Coal', 'Iris Vale', 'Lena de la Cruz', 'Omar Reed', 'Paul North', 'Tom Vale' );

// 5. The block.
same( line_section( lunara_section_draw_line() )[0], 'lena-de-la-cruz', 'Without a choice it is the director of the newest review who has more than 3 films' );
same( line_section( lunara_section_draw_line( array( 'whose' => 'Someone Who Left' ) ) )[0], 'lena-de-la-cruz', 'The same when the chosen director has no line any more' );
$html = lunara_section_draw_line( array( 'films' => "Film 101\nFilm 109\nFilm 118", 'whose' => 'Iris Vale', 'title' => 'At <sea>', 'copy' => 'Mine.' ) );
same( array( line_section( $html ), line_films( $html ) ), array( array( 'films-at-sea', 'Films at Sea', 'https://example.test/at-sea/' ), array( 'tt1000109', 'tt1000118', 'tt1000101' ) ), 'Named films come before the choice, and take the name of their page' );
same( array( line_text( $html, 'title' ), line_text( $html, 'copy' ) ), array( 'At <sea>', 'Mine.' ), 'The block takes its own words' );
line_page( array( 'front' => true, 'title' => 'Home' ) );
same( line_section( lunara_section_draw_line( array( 'films' => "Film 101\nFilm 109\nFilm 118" ) ) )[1], '', 'On Home the films have no name' );
line_page();
same( array( lunara_section_draw_line( array( 'films' => "Film 101\nFilm 109" ) ), lunara_section_draw_line( array( 'whose' => 'marvel' ) ) ), array( '', '' ), 'Fewer than 3 films make no line' );
same( lunara_draw_line_choices(), array( '' => 'The director of your newest review', 'Ada Coal, Ben Coal' => 'Ada Coal and Ben Coal (4 films)', 'Iris Vale' => 'Iris Vale (4 films)', 'Lena de la Cruz' => 'Lena de la Cruz (4 films)', 'marvel' => 'Marvel (0 films)', 'Omar Reed' => 'Omar Reed (3 films)', 'Paul North' => 'Paul North (3 films)' ), 'The editor offers every line by name' );

define( 'REST_REQUEST', true );
$wrong = array( 'films' => "Film 101\nFilm 109\nFilm 118\nNo Such Film" );
yes( false === strpos( lunara_section_draw_line( $wrong ), 'No Such Film' ), 'A visitor never reads a note to the editor' );
line_page( array( 'editor' => true ) );
same( line_text( lunara_section_draw_line( $wrong ), 'missing' ), 'Only you see this: No review with a score starts with No Such Film.', 'The editor says which name finds no film' );
same( line_text( lunara_section_draw_line( array( 'films' => 'Film 101' ) ), 'missing' ), 'Only you see this: A line needs 3 films that have a review with a score.', 'And why there is no line' );

// 6. The page of a director.
$iris = new WP_Term( 'Iris Vale' );
line_page( array( 'term' => $iris ) );
$html = lunara_render_director_line( 7 );
yes( false !== strpos( $html, 'lunara-draw-line lunara-review-archive-slot-line" id="draw-your-line" style="order:7 !important;"' ), 'The line opens the page of a director' );
same( $GLOBALS['line']['assets'], array( 'lunara-draw-line style', 'lunara-draw-line script' ), 'And brings its files' );
same( lunara_draw_line_share_tags( array( 'og:title' => 'x', 'og:image' => 'y' ) ), array( 'og:title' => 'Draw your line: Iris Vale', 'og:image' => 'y', 'og:description' => 'Score 4 films in one go. Then see how close you are to Lunara Film.' ), 'A link to it asks for a line' );
foreach ( array( 'Page 2' => array( 'term' => $iris, 'paged' => true ), 'Another order' => array( 'term' => $iris, 'sort' => 'release_asc' ), 'A director with one film' => array( 'term' => new WP_Term( 'Tom Vale' ) ), 'Another page' => array() ) as $name => $page ) {
	line_page( $page );
	same( array( lunara_render_director_line( 7 ), lunara_draw_line_share_tags( array( 'og:title' => 'x' ) ) ), array( '', array( 'og:title' => 'x' ) ), "{$name} has no line" );
}
$copy = static function ( string $name, string $description = '' ): string {
	line_page( array( 'term' => new WP_Term( $name ), 'description' => $description ) );
	require dirname( __DIR__ ) . '/taxonomy-lunara_director.php';
	return $GLOBALS['line']['shell']['copy'];
};
same( array( $copy( 'Iris Vale' ), $copy( 'Iris Vale', '<p>My own words.</p>' ) ), array( '', 'My own words.' ), 'Over the line, the page says only what its editor wrote' );
yes( false !== strpos( $copy( 'Tom Vale' ), 'currently filed under Tom Vale' ), 'Without a line it says what it holds' );

// 7. The stylesheet stands in the head of each page with a line, and of no other.
$block = '<!-- wp:lunara/draw-your-line {"whose":"Iris Vale"} /-->';
foreach ( array(
	'a page with the block'           => array( array( 'post' => new WP_Post( 5, 'Page', $block ) ), true ),
	'a page without it'               => array( array( 'post' => new WP_Post( 5, 'Page', '<p>draw-your-line</p>' ) ), false ),
	'the Reviews page with the block' => array( array( 'type' => 'review', 'canvas' => new WP_Post( 6, 'Reviews', $block ) ), true ),
	'the Reviews page without it'     => array( array( 'type' => 'review' ), false ),
	'the page of a director'          => array( array( 'term' => $iris ), true ),
	'a director with one film'        => array( array( 'term' => new WP_Term( 'Tom Vale' ) ), false ),
) as $name => list( $page, $printed ) ) {
	line_page( $page );
	lunara_draw_line_head();
	same( $GLOBALS['line']['assets'], $printed ? array( 'lunara-draw-line in the head' ) : array(), "The stylesheet for {$name}" );
}

// 8. The end of a review.
line_page();
$GLOBALS['line']['asked'] = array();
$door = lunara_render_draw_line_door( 107 );
yes( false !== strpos( $door, 'href="https://example.test/director/iris-vale/#draw-your-line"' ) && false !== strpos( $door, 'Score 4 films by Iris Vale in one go. Then see the line of Lunara Film.' ), 'A review leads to the line of its director' );
same( $GLOBALS['line']['asked'], array( array( 'Iris Vale' ) ), 'With one question to the database' );
same( array( lunara_render_draw_line_door( 120 ), lunara_render_draw_line_door( 140 ) ), array( '', '' ), 'A director with fewer films has no line to lead to' );

// 9. Before the first build of the Wall there are no lines.
$GLOBALS['line']['state'] = false;
same( array( lunara_draw_line_films(), lunara_section_draw_line(), lunara_section_draw_line( array( 'films' => 'Film' ) ), lunara_render_draw_line_door( 107 ) ), array( array(), '', '', '' ), 'Without the list of the Wall nothing shows' );

shell_exec( 'rm -rf ' . escapeshellarg( $folder ) );
echo "Draw your line: {$checks} checks passed.\n";
