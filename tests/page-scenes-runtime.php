<?php
/**
 * Behavior contract for the scenes of a page (inc/page-scenes*.php): About, the editorial policy, Contact, and the
 * scale of the scores.
 *
 * The real templates print the 3 pages of a small site with made-up films. `--fixture` prints them for the browser
 * test, and `--read` answers what the page makes of each text that the window of the editor wrote. `--early` prints the
 * pages of a site whose list of films is not written yet: that list is read one time in a request.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'LUNARA_REVIEW_WALL_EVENT', 'lunara_review_wall_build' );
$mode = $argv[1] ?? '';

/* --------------------------------------------------------------- The site ---- */

/** The text of a mark for a film: its number, its still, the point that stays in view, its year and its title. */
function ps_film( $number, $film, $year, $point = '50,40' ) {
	return "tt100000{$number} /still-{$number}.jpg 1920x1080 {$point} {$year} {$film}";
}

/** Words that an editor marked. */
function ps_mark( $words, $text ) {
	return '<span class="lunara-scene" data-scene="' . esc_attr( $text ) . '">' . $words . '</span>';
}

$GLOBALS['site'] = array(
	'page'    => 1,
	'folder'  => sys_get_temp_dir() . '/lunara-page-scenes-' . getmypid(),
	'options' => array(),
	'mods'    => array(),
	'uploads' => array( 12 => array( 'own.jpg', 2000, 1000 ), 70 => array( 'harbor.jpg', 2400, 1350 ), 71 => array( 'desk.jpg', 1600, 900 ) ),
	'hooks'   => array(),
	'posts'   => array(
		1  => array( 'type' => 'page', 'title' => 'About', 'slug' => 'about', 'text' => implode( "\n\n", array(
			'<p><em>' . ps_mark( 'Films first, and then the argument', ps_film( 1, 'Harbor Light', 2025, '70,40' ) ) . '.</em></p>',
			'<p>The site is a shelf and a table. ' . ps_mark( 'The shelf', ps_film( 2, 'Salt Road', 1974 ) ) . ' holds every film that somebody argued about here, from the first night to the last one, and none of them ever leaves it. The table is where the argument stays open.</p>',
			'<p>I grew up with three of them: ' . ps_mark( 'a ship that never lands', ps_film( 3, 'The Long Ferry', 1988 ) ) . ' in <em>The Long Ferry</em>, ' . ps_mark( 'a house without doors', ps_film( 4, 'Glass Orchard', 2001 ) ) . ' in <em>Glass Orchard</em>, and ' . ps_mark( 'a dog that counts', ps_film( 5, 'Seven Bells & One', 1999, '30,60' ) ) . ' in <em>Seven Bells &amp; One</em>. That was the whole school.</p>',
			'<h3>' . ps_mark( 'The desk', '- #71 1600x900 50,50 -' ) . '</h3>',
			'<p>One person writes here, and <a href="/editorial-policy/">the rules</a> are public. Nothing is for sale, and nobody reads a text before you do.</p>',
			'<p>' . ps_mark( 'Every review ends', 'debrief' ) . ' with 3 films to watch next. You always know what to do with the evening.</p>',
		) ) ),
		2  => array( 'type' => 'page', 'title' => 'Editorial Policy', 'slug' => 'editorial-policy', 'text' => implode( "\n\n", array(
			'<p><em>' . ps_mark( 'Four rules', ps_film( 6, 'The Stone Clerk', 1956 ) ) . '. No fifth one.</em></p>',
			'<h3>' . ps_mark( 'I saw the film', ps_film( 7, 'Night Usher', 1968 ) ) . '</h3>',
			'<p>From the first picture to the last one, and most of the time on two evenings. A film that I left early has no review.</p>',
			'<h3>' . ps_mark( 'The number is mine', ps_film( 8, 'Counting House', 2011 ) ) . '</h3>',
			'<p>No table and no average gives it to me. A score that stands far from all others says why.</p>',
		) ) ),
		3  => array( 'type' => 'page', 'title' => 'Contact', 'slug' => 'contact', 'text' => implode( "\n\n", array(
			'<p><em>' . ps_mark( 'Write to the desk', ps_film( 1, 'Harbor Light', 2025, '70,40' ) ) . '.</em></p>',
			'<p>' . ps_mark( '<a href="mailto:desk@example.test?subject=Mistake">A mistake</a>', ps_film( 2, 'Salt Road', 1974 ) ) . ', ' . ps_mark( '<a href="mailto:desk@example.test?subject=Screening">a screening</a>', ps_film( 3, 'The Long Ferry', 1988 ) ) . ', or ' . ps_mark( '<a href="mailto:desk@example.test?subject=Score">a score that you want to fight about</a>', ps_film( 4, 'Glass Orchard', 2001 ) ) . ':</p>',
			'<p><strong>' . ps_mark( 'Email:', ps_film( 1, 'Harbor Light', 2025, '70,40' ) ) . '</strong> <a href="mailto:desk@example.test">desk@example.test</a></p>',
			'<p>Give it one day.</p>',
		) ) ),
		4  => array( 'type' => 'page', 'title' => 'Privacy', 'slug' => 'privacy', 'text' => '<p>Plain words.</p>' ),
		// The newest review comes first in each list.
		10 => array( 'type' => 'review', 'title' => 'Harbor Light: The Lamp Stays On', 'film' => 'Harbor Light', 'year' => 2025, 'tt' => 'tt1000001', 'score' => 4.5, 'still' => 'still-1.jpg' ),
		11 => array( 'type' => 'review', 'title' => 'The Long Ferry, to the End', 'ending' => true, 'film' => 'The Long Ferry', 'year' => 1988, 'tt' => 'tt1000003', 'score' => 5, 'still' => 'still-3.jpg' ),
		12 => array( 'type' => 'review', 'title' => 'The Long Ferry', 'film' => 'The Long Ferry', 'year' => 1988, 'tt' => 'tt1000003', 'score' => 5, 'still' => 'still-3.jpg' ),
		13 => array( 'type' => 'review', 'title' => 'Glass Orchard, Again', 'film' => 'Glass Orchard', 'year' => 2001, 'tt' => 'tt1000004', 'score' => 1.5, 'still' => 'still-4.jpg', 'ending' => true ),
		14 => array( 'type' => 'review', 'title' => 'Glass Orchard', 'film' => 'Glass Orchard', 'year' => 2001, 'tt' => 'tt1000004', 'score' => 2, 'still' => 'still-4.jpg' ),
		15 => array( 'type' => 'review', 'title' => 'A Film Without a Score', 'film' => 'No Number', 'year' => 1931, 'tt' => 'tt1000009', 'score' => 0 ),
		16 => array( 'type' => 'review', 'title' => 'Paper Tide', 'film' => 'Paper Tide', 'year' => 0, 'tt' => '', 'score' => 1.5 ),
	),
);
// The same pages, after an editor saved them as blocks.
$ps_block = static fn( $name, $inside, $attrs = '' ) => "<!-- wp:{$name} {$attrs}-->{$inside}<!-- /wp:{$name} -->";
$GLOBALS['site']['posts'][5] = array( 'canvas' => true, 'text' => '<!-- wp:lunara/about-hero /--><!-- wp:lunara/critic-card /-->' . $ps_block( 'group', '<section class="wp-block-group lunara-about-words"><p class="lunara-scenes-kicker">In Their Words</p><div class="wp-block-group lunara-about-words-body">' . $GLOBALS['site']['posts'][1]['text'] . '</div></section>', '{"className":"lunara-about-words"} ' ) ) + $GLOBALS['site']['posts'][1];
$GLOBALS['site']['posts'][6] = array( 'canvas' => true, 'text' => '<!-- wp:lunara/page-title /-->' . preg_replace( '#<p>.*?</p>#s', '<!-- wp:paragraph -->$0<!-- /wp:paragraph -->', $GLOBALS['site']['posts'][3]['text'] ) ) + $GLOBALS['site']['posts'][3];
foreach ( range( 1, 24 ) as $number ) { // A score with so many films that their row goes over the edge of the screen.
	$GLOBALS['site']['posts'][ 20 + $number ] = array( 'type' => 'review', 'title' => "Reel {$number}", 'film' => "Reel {$number}", 'year' => 1950 + $number, 'tt' => 'tt20000' . ( 10 + $number ), 'score' => 5, 'still' => 'still-' . ( $number % 8 + 1 ) . '.jpg' );
}

/* ------------------------------ WordPress, as far as these pages use it ---- */

class WP_Post {
	public $ID, $post_type, $post_title, $post_name, $post_content, $post_author = 9;
	public function __construct( $id ) {
		$post               = $GLOBALS['site']['posts'][ $id ];
		$this->ID           = $id;
		$this->post_type    = $post['type'];
		$this->post_title   = $post['title'];
		$this->post_name    = $post['slug'] ?? '';
		$this->post_content = $post['text'] ?? '';
	}
}
class WP_Error {
	public $code, $data;
	public function __construct( $code, $message, $data ) { list( $this->code, $this->data ) = array( $code, $data ); }
}
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['site']['hooks'][ $hook ][] = $callback; }
function add_filter( ...$hook ) { add_action( ...$hook ); }
function apply_filters( $hook, $value ) { return $value; }
function get_post( $id = 0 ) { return $id instanceof WP_Post ? $id : new WP_Post( $id ? $id : $GLOBALS['site']['page'] ); }
function get_posts( $args ) {
	$found = array_keys( array_filter( $GLOBALS['site']['posts'], static fn( $post ) => $post['type'] === $args['post_type'] ) );
	$found = array_slice( $found, $args['offset'] ?? 0, $args['numberposts'] );
	return 'ids' === ( $args['fields'] ?? '' ) ? $found : array_map( 'get_post', $found );
}
function get_the_ID() { return $GLOBALS['site']['page']; }
function get_queried_object_id() { return $GLOBALS['site']['page']; }
function get_queried_object() { return get_post(); }
function is_page() { return 'page' === get_post()->post_type; }
function get_the_title( $post = 0 ) { return get_post( $post )->post_title; }
function the_title() { echo get_the_title(); }
function get_the_content() { return get_post()->post_content; }
function the_content() { echo get_the_content(); }
function get_post_field( $field, $id ) { return get_post( $id )->$field; }
function have_posts() { return empty( $GLOBALS['site']['read'] ); }
function the_post() { $GLOBALS['site']['read'] = true; }
function post_class( $class ) { echo 'class="' . $class . '"'; }
function get_post_ancestors() { return array(); }
function get_post_meta( $id, $key ) { return $GLOBALS['site']['posts'][ $id ]['canvas'] ?? ''; }
function get_page_template_slug() { return ''; }
function locate_template( $file ) { return is_file( dirname( __DIR__ ) . '/' . $file ) ? $file : ''; }
function is_preview() { return false; }
function post_password_required( $post = 0 ) { return ! empty( $GLOBALS['site']['locked'] ); }
function get_the_password_form() { return '<form>Password</form>'; }
function do_shortcode( $text ) { return $text; }
function shortcode_unautop( $text ) { return $text; }
function convert_smilies( $text ) { return $text; }
function wptexturize( $text ) { return $text; }
function wp_filter_content_tags( $text ) { return $text; }
/** Blocks that stand at the top of a page. */
function parse_blocks( $text ) {
	preg_match_all( '#<!-- wp:([a-z/-]+) (\{.*?\} )?(?:/-->|-->(.*?)<!-- /wp:\1 -->)#s', $text, $found, PREG_SET_ORDER );
	return array_map( static fn( $block ) => array( 'blockName' => strpos( $block[1], '/' ) ? $block[1] : 'core/' . $block[1], 'attrs' => (array) json_decode( $block[2] ?? '', true ), 'innerHTML' => $block[3] ?? '' ), $found );
}
function render_block( $block ) {
	if ( 0 === strpos( $block['blockName'], 'lunara/' ) ) {
		return ( 'lunara_section_' . strtr( substr( $block['blockName'], 7 ), '-', '_' ) )( $block['attrs'] );
	}
	return 'core/group' === $block['blockName'] ? lunara_scenes_group( $block['innerHTML'], $block ) : $block['innerHTML'];
}
function get_header() {}
function get_footer() {}
function get_permalink( $post ) { return home_url( '/reviews/review-' . get_post( $post )->ID . '/' ); }
function home_url( $path ) { return 'https://example.test' . $path; }
function wp_count_posts( $type ) { return (object) array( 'publish' => count( get_posts( array( 'post_type' => $type, 'numberposts' => 99 ) ) ) ); }
function get_post_thumbnail_id( $id ) { return $GLOBALS['site']['posts'][ $id ]['picture'] ?? 0; }
function wp_get_attachment_url( $id ) { return home_url( '/wp-content/uploads/' . $GLOBALS['site']['uploads'][ $id ][0] ); }
function wp_get_attachment_metadata( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['site']['uploads'][ $id ][1], 'height' => $GLOBALS['site']['uploads'][ $id ][2] ) : false; }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['site']['folder'], 'baseurl' => home_url( '/wp-content/uploads' ) ); }
function wp_mkdir_p( $folder ) { return is_dir( $folder ) || mkdir( $folder, 0777, true ); }
function wp_delete_file( $file ) { unlink( $file ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function set_url_scheme( $url ) { return $url; }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( ...$with ) { return end( $with ) . '?' . http_build_query( is_array( $with[0] ) ? $with[0] : array( $with[0] => $with[1] ) ); }
function esc_url_raw( $url ) { return $url; }
function untrailingslashit( $text ) { return rtrim( $text, '/' ); }
function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ][0] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['site']['options'][ $key ] = array( $value, $autoload ); }
function get_transient( $key ) { return get_option( $key ); }
function set_transient( $key, $value ) { update_option( $key, $value ); }
function get_theme_mod( $key, $default = false ) { return $GLOBALS['site']['mods'][ $key ] ?? $default; }
function wp_style_is() { return false; }
function wp_enqueue_style( $name ) { $GLOBALS['site']['asked'][ $name . ' style' ] = true; }
function wp_enqueue_script( $name ) { $GLOBALS['site']['asked'][ $name . ' script' ] = true; }
function wp_script_add_data() {}
function register_rest_route( $space, $path, $route ) { $GLOBALS['site']['routes'][ $path ] = $route; }
function current_user_can( $what ) { return $what === ( $GLOBALS['site']['may'] ?? '' ); }
function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
function absint( $number ) { return abs( (int) $number ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function __( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( (string) $url ) ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_html( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_html( $text ); }

/* ------------------------ The rest of the theme, as far as they ask it ---- */

function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/' . $file ) ); }
function lunara_theme_asset_version() { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['site']['asked'][ $name . ' in the head' ] = true; }
function lunara_get_post_image_framing() { return array(); }
function lunara_image_upload_size() { return array(); }
function lunara_is_full_spoiler_review( $id ) { return ! empty( $GLOBALS['site']['posts'][ $id ]['ending'] ); }
function lunara_headline_still( $id ) {
	$still = $GLOBALS['site']['posts'][ $id ]['still'] ?? '';
	return $still ? lunara_calls_art( '/' . $still, 1280, 720 ) : array();
}
function lunara_review_wall_row( $post ) {
	$review = $GLOBALS['site']['posts'][ $post->ID ];
	$tt     = $review['tt'];
	return array( 'id' => $post->ID, 'key' => '' !== $tt ? $tt : 'title:' . $review['film'], 'film' => $review['film'], 'year' => $review['year'], 'score' => $review['score'], 'url' => '/reviews/review-' . $post->ID . '/', 'poster' => '' !== $tt ? "https://image.tmdb.org/t/p/w500/poster-{$post->ID}.jpg" : '' );
}
function lunara_review_wall_rows() { return array_map( 'lunara_review_wall_row', get_posts( array( 'post_type' => 'review', 'numberposts' => 99 ) ) ); }
function lunara_review_wall_schedule( $delay ) { $GLOBALS['site']['planned'][] = $delay; }
function lunara_film_facts_get( $path, $with ) { return $GLOBALS['site']['tmdb'][ $path ] ?? null; }
function lunara_get_oscar_ledger_counts( $tt ) { return array( 'noms' => in_array( $tt, array( 'tt1000003', 'tt1000007' ), true ) ? 2 : 0, 'wins' => 0 ); }
function lunara_get_press_profile() { return $GLOBALS['site']['critic'] ?? array( 'name' => 'Ada Coal', 'role' => 'Lead Critic', 'bio' => 'She writes at night. She sees each film two times! Does she ever stop?', 'contact_email' => 'desk@example.test', 'affiliations' => array(), 'social_links' => array( array( 'url' => 'https://social.example/ada', 'label' => 'Social' ) ) ); }
function lunara_get_press_archive_stats() { return array( 'review_count' => 31, 'reviews_last_90' => 4, 'first_review_year' => '2024', 'journal_count' => 2, 'policy_url' => home_url( '/editorial-policy/' ), 'reviews_url' => home_url( '/reviews/' ), 'reviews_feed_url' => home_url( '/reviews/feed/' ) ); }
function lunara_get_review_imdb_title_id( $id ) { return $GLOBALS['site']['posts'][ $id ]['tt']; }
function lunara_debrief_method_roles() { return array( 'theme' => array( 'label' => 'Theme Echo' ), 'counter' => array( 'label' => 'Counter Program' ), 'career' => array( 'label' => 'Career Context' ) ); }
/** The film of a review, and its 3 companions. A program found a still for each one. The newest review has another third film than the others. */
function lunara_debrief_stage_films( $id ) {
	$films = array( 'own' => array( 'tt' => 'tt1000001', 'film' => 'The film itself' ) );
	foreach ( array( 5 => array( 'Seven Bells & One', 1999, 'Theme Echo' ), 6 => array( 'The Stone Clerk', 1956, 'Counter Program' ), ( 10 === $id ? 8 : 7 ) => array( 10 === $id ? 'Counting House' : 'Night Usher', 1968, 'Career Context' ) ) as $number => list( $film, $year, $role ) ) {
		$films[ $role ] = array( 'tt' => "tt100000{$number}", 'film' => $film, 'year' => $year, 'role' => $role, 'still' => array( 'src' => "/poster-art-{$number}.jpg", 'width' => 1920, 'height' => 1080 ), 'href' => 5 === $number ? array( '', home_url( '/film/seven-bells/' ), false ) : array( 'IMDb', 'https://www.imdb.com/title/tt100000' . $number . '/', true ) );
	}
	return $films;
}
/** The Oscars Ledger: the film that won Best Picture last, and the stills of films. of() also gives what a program found; chosen() only what somebody chose. */
class AAT_Read_API { public static $film = ''; public static function lead_film( $kind, $slug ) { return 'category best-picture' === "{$kind} {$slug}" ? self::$film : 'tt0000000'; } }
class AAT_Film_Stills {
	public static $chosen = array();
	public static function of( $tt ) { return array( 'attachment' => 0, 'url' => '/poster-art.jpg', 'width' => 1920, 'height' => 1080 ); }
	public static function chosen( $tt ) { return in_array( $tt, self::$chosen, true ) ? array( 'attachment' => 0, 'url' => '/still-' . substr( $tt, -1 ) . '.jpg', 'width' => 1920, 'height' => 1080 ) : array(); }
}

/** Take functions out of a theme file. */
function ps_take( $file, ...$names ) {
	$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
	foreach ( $names as $name ) {
		$code  = '';
		$depth = 0;
		foreach ( array_slice( token_get_all( '<?php ' . substr( $source, strpos( $source, 'function ' . $name . '(' ) ) ), 1 ) as $token ) {
			$text   = is_array( $token ) ? $token[1] : $token;
			$code  .= $text;
			$depth += in_array( $text, array( '{', '${' ), true ) ? 1 : ( '}' === $text ? -1 : 0 );
			if ( '}' === $text && 0 === $depth ) {
				break;
			}
		}
		eval( str_replace( '__DIR__', var_export( dirname( __DIR__ ) . '/' . dirname( $file ), true ), $code ) );
	}
}
ps_take( 'inc/setup.php', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_resize_wpcom_image_url', 'lunara_resize_tmdb_image_url' );
ps_take( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
ps_take( 'inc/ballot.php', 'lunara_ballot_path' );
ps_take( 'inc/oscar-calls.php', 'lunara_calls_art', 'lunara_calls_upload', 'lunara_calls_focus', 'lunara_calls_image' );
ps_take( 'inc/entity-surfaces.php', 'lunara_film_scene' );
ps_take( 'inc/review-wall.php', 'lunara_review_wall_write', 'lunara_review_wall_poster' );
ps_take( 'inc/press-profile.php', 'lunara_get_scoring_rubric' );
ps_take( 'inc/page-blocks.php', 'lunara_section_page_title' );
foreach ( array( 'page-canvas', 'page-sections', 'page-scenes', 'page-scenes-films', 'page-scenes-scale', 'page-scenes-editor' ) as $file ) {
	require dirname( __DIR__ ) . "/inc/{$file}.php";
}

/** The page that a template prints. */
function ps_page( $id, $template ) {
	$GLOBALS['site']['page'] = $id;
	$GLOBALS['site']['read'] = false;
	ob_start();
	require dirname( __DIR__ ) . '/' . $template;
	return trim( ob_get_clean() );
}
register_shutdown_function(
	static function () {
		array_map( 'unlink', glob( $GLOBALS['site']['folder'] . '/*/*' ) );
		array_map( 'rmdir', array_merge( glob( $GLOBALS['site']['folder'] . '/*' ), glob( $GLOBALS['site']['folder'] ) ) );
	}
);

if ( '--read' === $mode ) {
	echo json_encode( array_map( static fn( $scene ) => array( basename( $scene['src'] ), $scene['x'], $scene['y'], $scene['year'], $scene['film'] ), array_map( 'lunara_scene', json_decode( stream_get_contents( STDIN ), true ) ) ) );
	exit;
}
$early = '--early' === $mode;
if ( ! $early ) {
	lunara_scale_build();
}
if ( $early || '--fixture' === $mode ) {
	$pages = array( '/about/' => ps_page( 1, 'page-about.php' ), '/editorial-policy/' => ps_page( 2, 'page-editorial-policy.php' ), '/contact/' => ps_page( 3, 'page.php' ), '/about-in-blocks/' => ps_page( 5, 'page-about.php' ), '/contact-in-blocks/' => ps_page( 6, 'page.php' ) );
	echo json_encode( array( 'pages' => $pages, 'list' => $early ? null : array( parse_url( lunara_scale_url(), PHP_URL_PATH ), json_decode( file_get_contents( lunara_scale_folder()[0] . '/' . lunara_scale_file() ), true ) ) ), JSON_UNESCAPED_SLASHES );
	exit;
}

/* -------------------------------------------------------------- The checks ---- */

$checks = 0;
$wrong  = array();
/** One run names everything that is wrong. */
function ps_same( $actual, $expected, $message ) {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		$GLOBALS['wrong'][] = $message . "\n    is      " . json_encode( $actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n    must be " . json_encode( $expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}
}
/** Every element of a page that a path finds. */
function ps_find( $html, $path ) {
	$page = new DOMDocument();
	$page->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
	return iterator_to_array( ( new DOMXPath( $page ) )->query( $path ) );
}
/** The path of the elements with a class. */
function ps_class( $name, $element = '*' ) { return "//{$element}[contains(concat(' ',normalize-space(@class),' '),' {$name} ')]"; }
/** The words of some elements, as a reader reads them. */
function ps_words( $nodes ) { return array_map( static fn( $node ) => trim( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) ), $nodes ); }
/** Each part of the words with the number of its scene. */
function ps_parts( $html ) { return array_map( static fn( $node, $words ) => $node->getAttribute( 'data-scene' ) . ' ' . $words, ps_find( $html, ps_class( 'lunara-scenes-part' ) ), ps_words( ps_find( $html, ps_class( 'lunara-scenes-part' ) ) ) ); }
/** The files of the pictures in a page, in their order. */
function ps_files( $html, $inside = 'lunara-scenes-picture' ) { return array_map( static fn( $node ) => basename( (string) parse_url( $node->getAttribute( 'src' ), PHP_URL_PATH ) ), ps_find( $html, ps_class( $inside ) . '//img' ) ); }
/** The text of an editor with short marks: `[film|words]`. */
function ps_scenes( $text ) {
	$films = array( 'a' => ps_film( 1, 'Harbor Light', 2025 ), 'b' => ps_film( 2, 'Salt Road', 1974 ), 'c' => ps_film( 3, 'The Long Ferry', 1988 ), 'gone' => 'tt1000001 /../x.jpg 1x1 1,1 2000 X' );
	return lunara_render_scene_words( preg_replace_callback( '/\[(\w+)\|(.*?)\]/s', static fn( $found ) => ps_mark( $found[2], $films[ $found[1] ] ), $text ) );
}

// The words of a page stay as they were written. Only their place on the page is new.
$about   = ps_page( 1, 'page-about.php' );
$policy  = ps_page( 2, 'page-editorial-policy.php' );
$contact = ps_page( 3, 'page.php' );
foreach ( array( array( 1, $about, 'is-prose', 'In Their Words ' ), array( 2, $policy, 'is-rules', '' ), array( 3, $contact, 'is-contact', 'Contact ' ) ) as list( $id, $html, $class, $above ) ) {
	$text  = implode( ' ', ps_words( ps_find( get_post( $id )->post_content, '//p | //h3' ) ) );
	$shown = implode( ' ', ps_words( ps_find( $html, ps_class( $class ) . ps_class( 'lunara-scenes-words' ) . '/*' ) ) );
	ps_same( $shown, $above . $text, get_the_title( $id ) . ': each word of the text stands on the page, in its order' );
	ps_same( count( ps_find( $html, '//h1' ) ), 1, get_the_title( $id ) . ' has one heading 1' );
	ps_same( ps_find( $html, ps_class( LUNARA_SCENES_MARK ) ), array(), get_the_title( $id ) . ': the marks of the editor do not reach a reader' );
}

// A scene starts at its mark, and stays until the next one.
ps_same( ps_parts( ps_scenes( '<p>Before. [a|One] two.</p><h3>[b|Three]</h3><p>Four.</p><ul><li>Five.</li><li>[c|Six]</li></ul>' ) ), array( '0 Before. One two.', '1 Three', '1 Four.', '1 Five.', '2 Six' ), 'words before the first mark have the first film, and a list changes with its items' );
ps_same( ps_parts( ps_scenes( '<p>[a|One] and [b|two], <em>[c|three]</em>.</p>' ) ), array( '0 One and', '1 two,', '2 three.' ), 'a paragraph with 3 films has 3 lines' );
ps_same( ps_parts( ps_scenes( '<p>[a|One.] [a|Again.] [gone|Lost.]</p><p>[a|Still.]</p><p>[b|New.]</p>' ) ), array( '0 One. Again. Lost.', '0 Still.', '1 New.' ), 'the same film stays, and a mark without a picture changes nothing' );
ps_same( ps_parts( ps_scenes( 'Loose words.<div class="wp-block-group is-layout-flow"><div class="wp-block-group"><p>[a|Deep.]</p></div></div>' ) ), array( '0 Loose words.', '0 Deep.' ), 'words without a paragraph and words in a group take part' );
ps_same( ps_parts( ps_scenes( '<p>[a|<a href="/x/">One</a>] &amp; “zwei” — <strong>[b|drei]</strong></p>' ) ), array( '0 One & “zwei” —', '1 drei' ), 'links, bold words and signs stay' );
ps_same( array( ps_files( ps_scenes( '<p>No film.</p>' ) ), count( ps_find( ps_scenes( '<p>No film.</p>' ), ps_class( 'is-words' ) ) ), ps_find( ps_scenes( '<p>No film.</p>' ), ps_class( 'lunara-scenes-screen' ) ) ), array( array(), 1, array() ), 'without a film the words stand alone, with no empty place beside them' );

// What a mark says.
$film = lunara_scene( ps_film( 3, 'The Long Ferry', 1988, '70,35' ) );
ps_same( array( $film['src'], $film['x'], $film['y'], $film['film'], $film['year'], $film['url'], $film['ratio'] ), array( 'https://image.tmdb.org/t/p/original/still-3.jpg', .7, .35, 'The Long Ferry', 1988, '/reviews/review-12/', 1.778 ), 'a mark names the still, its point of view, the film, and this site knows its review: the one that keeps the end to itself' );
ps_same( array( lunara_scene( ps_film( 2, 'Salt Road', 1974 ) )['url'], lunara_scene( ps_film( 4, 'Glass Orchard', 2001 ) )['url'] ), array( '', '/reviews/review-13/' ), 'a film without a review leads nowhere, and one with 2 scores leads to the newest review' );
ps_same( array( lunara_scene( ps_film( 7, 'Night Usher', 1968 ) )['url'], lunara_scene( '- /still-7.jpg 1920x1080 50,40 1968 Night Usher' )['url'] ), array( home_url( '/oscars/title/tt1000007/' ), '' ), 'a film without a review leads to its Oscars, when it has some and its number is known' );
$own = lunara_scene( '- #70 2400x1350 20,130 -' );
ps_same( array( basename( $own['src'] ), $own['width'], $own['y'], $own['film'] ), array( 'harbor.jpg', 2400, 1, '' ), 'an own picture of the library needs no film, and its point never leaves the picture' );
ps_same( ps_find( ps_scenes( '<p>x</p>' ) . lunara_scenes_picture( $own, 0 ), ps_class( 'lunara-scenes-film' ) ), array(), 'and it says no name of a film' );
foreach ( array( '', 'tt1000001', '- #99 100x100 50,50 -', 'tt1000001 https://bad.example/x.jpg 1920x1080 50,40 2025 X', 'tt1000001 /still-1.jpg 1920x1080 50 2025 X' ) as $text ) {
	ps_same( lunara_scene( $text ), array(), "'{$text}' is no scene" );
}
ps_same( array_column( lunara_scene( 'debrief' )['films'], 'role', 'film' ), array( 'Lawrence of Arabia' => 'Theme Echo', 'Star Wars' => 'Counter Program', 'Sicario' => 'Career Context' ), 'a Debrief stands ready while nobody chose a still for the films of a new one' );
ps_same( ps_files( $about, 'is-row' ), ps_files( lunara_scenes_picture( lunara_scene( 'debrief' ), 0 ) ), 'its 3 films stand side by side on the page' );
AAT_Film_Stills::$chosen = array( 'tt1000005', 'tt1000006', 'tt1000007' );
ps_same( array_map( static fn( $film ) => array( $film['role'], $film['film'], $film['url'], basename( $film['src'] ) ), lunara_scene( 'debrief' )['films'] ), array( array( 'Theme Echo', 'Seven Bells & One', 'https://example.test/film/seven-bells/', 'still-5.jpg' ), array( 'Counter Program', 'The Stone Clerk', '', 'still-6.jpg' ), array( 'Career Context', 'Night Usher', '', 'still-7.jpg' ) ), 'then it is the newest review with a chosen still for all 3 films, and not a newer one with 2 of them. None leads away from this site' );
AAT_Film_Stills::$chosen = array();

// The pictures.
$images = ps_find( $about, ps_class( 'lunara-scenes-picture' ) . '//img' );
foreach ( array( $images, ps_find( $contact, ps_class( 'lunara-scenes-picture' ) . '//img' ) ) as $all ) {
	ps_same( array_count_values( array_map( static fn( $image ) => $image->getAttribute( 'loading' ) . ' ' . $image->getAttribute( 'alt' ), $all ) ), array( 'eager ' => 1, 'lazy ' => count( $all ) - 1 ), 'only the first picture of a page loads at once, and a screen reader hears the name of the film and no picture' );
}
ps_same( array_filter( $images, static fn( $image ) => ! preg_match( '/^\d+$/', $image->getAttribute( 'width' ) ) || ! preg_match( '/--r:[\d.]+;--x:[\d.]+;--y:[\d.]+/', $image->getAttribute( 'style' ) ) || '' === $image->getAttribute( 'srcset' ) ), array(), 'each picture says its size and its point of view, and offers more than one width' );
ps_same( array_slice( ps_words( ps_find( $about, ps_class( 'is-prose' ) . ps_class( 'lunara-scenes-film' ) ) ), 0, 3 ), array( 'Harbor Light 2025', 'Salt Road 1974', 'The Long Ferry 1988' ), 'a scene says which film it is' );

// About.
ps_same( array_map( static fn( $node ) => $node->getAttribute( 'class' ), ps_find( $about, '//section' ) ), array( 'lunara-scenes is-opening', 'lunara-scenes is-critic', 'lunara-doors', 'lunara-scenes is-prose', 'lunara-scenes is-desk', 'lunara-scenes is-credits is-words' ), 'About keeps the order of its parts' );
ps_same( ps_parts( lunara_section_critic_card() ), array( '0 She writes at night.', '1 She sees each film two times!', '2 Does she ever stop?' ), 'each sentence about the critic has a film' );
ps_same( array( count( ps_files( lunara_section_critic_card() ) ), ps_find( $about, ps_class( 'lunara-scenes-face' ) ) ), array( 3, array() ), 'and without a photo in the settings there is none, and no robot of an empty account' );
$GLOBALS['site']['critic'] = array( 'bio' => 'One sentence.', 'contact_email' => '', 'affiliations' => array( 'Guild of Critics' ), 'social_links' => array() ) + lunara_get_press_profile();
$GLOBALS['site']['mods']   = array( 'lunara_press_critic_headshot' => 'https://example.test/ada.jpg' );
$card                      = lunara_section_critic_card( array( 'film1' => ps_film( 8, 'Counting House', 2011 ) ) );
ps_same( array( ps_files( $card ), ps_find( $card, ps_class( 'lunara-scenes-face' ) )[0]->getAttribute( 'alt' ), ps_words( ps_find( $card, ps_class( 'lunara-scenes-members' ) . '/li' ) ), ps_find( $card, '//a[starts-with(@href,"mailto:")]' ) ), array( array( 'still-8.jpg' ), 'Ada Coal', array( 'Guild of Critics' ), array() ), 'one sentence has one film, the one that the editor chose, and the photo of the settings shows' );
$GLOBALS['site']['critic'] = array( 'bio' => 'One. Two. Three. Four. Five.' ) + lunara_get_press_profile();
ps_same( ps_parts( lunara_section_critic_card() ), array( '0 One.', '1 Two.', '2 Three. Four. Five.' ), 'a longer text about the critic is complete' );
$GLOBALS['site']['critic'] = null;
$GLOBALS['site']['mods']   = array();

$ready = ps_files( $about, 'lunara-doors-door' );
ps_same( array( count( $ready ), preg_grep( '/^(?:poster-art|still-)/', $ready ) ), array( 3, array() ), 'each door has a picture that stands ready, and none that a program found' );
AAT_Film_Stills::$chosen = array( 'tt1000001', 'tt1000004', 'tt1000006' );
ps_same( ps_files( lunara_section_about_pillars(), 'lunara-doors-door' ), array( 'still-4.jpg', $ready[1], $ready[2] ), 'the first door shows the newest review with a chosen still, but not the newest one of all: that one stands at the end of the page' );
AAT_Film_Stills::$chosen = array( 'tt1000001', 'tt1000006' );
foreach ( array( '' => $ready[2], 'tt1000006' => 'still-6.jpg', 'tt1000008' => $ready[2] ) as $winner => $file ) {
	AAT_Read_API::$film = (string) $winner;
	ps_same( ps_files( lunara_section_about_pillars(), 'lunara-doors-door' ), array( $ready[0], $ready[1], $file ), "the last door shows the film that won Best Picture last, when it has a chosen still ('{$winner}')" );
}
AAT_Film_Stills::$chosen = array( 'tt1000004' );
ps_same( array_slice( ps_files( lunara_section_about_pillars( array( 'film1' => ps_film( 5, 'Seven Bells & One', 1999 ), 'film2' => ps_film( 2, 'Salt Road', 1974 ) ) ), 'lunara-doors-door' ), 0, 2 ), array( 'still-5.jpg', 'still-2.jpg' ), 'and what an editor chose for a door comes before all of them' );
AAT_Film_Stills::$chosen = array();
ps_same( ps_files( lunara_section_about_pillars( array( 'film3' => ps_film( 7, 'Night Usher', 1968 ) ) ), 'lunara-doors-door' )[2], 'still-7.jpg', 'an editor chooses another film for a door' );
ps_same( array_map( static fn( $door ) => $door->getAttribute( 'href' ), ps_find( $about, ps_class( 'lunara-doors-door', 'a' ) ) ), array( 'https://example.test/reviews/', 'https://example.test/journal/', 'https://example.test/oscars/' ), 'each door leads to its part of the site' );

$newest = ps_find( $about, ps_class( 'lunara-scenes-newest', 'a' ) )[0];
$desk   = lunara_section_about_method();
ps_same( array( $newest->getAttribute( 'href' ), ps_files( $desk )[ (int) $newest->getAttribute( 'data-scene' ) ], count( ps_files( $desk ) ) ), array( 'https://example.test/reviews/review-10/', 'still-1.jpg', 4 ), 'the page ends with the newest review, and its film stands behind it' );

ps_same( ps_files( lunara_section_about_hero() ), array( 'i8RUxA5AxeoKmKjhk2LsEk1bzoy.jpg' ), 'the opening has a still of its own' );
$GLOBALS['site']['page']                    = 1;
$GLOBALS['site']['posts'][1]['picture']     = 70;
ps_same( ps_files( lunara_section_about_hero() ), array( 'harbor.jpg' ), 'the featured image of the page comes before it' );
ps_same( ps_files( lunara_section_about_hero( array( 'film1' => ps_film( 2, 'Salt Road', 1974 ) ) ) ), array( 'still-2.jpg' ), 'and the film that an editor chose comes before that' );
unset( $GLOBALS['site']['posts'][1]['picture'] );

// Contact is one screen around the address, and a page without a film stays as it was.
ps_same( ps_words( ps_find( $contact, ps_class( 'lunara-scenes-mail' ) . '//a' ) ), array( 'desk@example.test' ), 'the address stands alone in large letters' );
ps_same( ps_parts( $contact ), array( '0 Write to the desk.', '1 A mistake,', '2 a screening, or', '3 a score that you want to fight about:', '4 Email: desk@example.test', '4 Give it one day.' ), 'each reason to write has its film, and the last words have the first one again' );
$plain = ps_page( 4, 'page.php' );
ps_same( array( ps_find( $plain, ps_class( 'lunara-scenes' ) ), ps_words( ps_find( $plain, '//h1' ) ), ps_words( ps_find( $plain, ps_class( 'entry-content' ) ) ) ), array( array(), array( 'Privacy' ), array( 'Plain words.' ) ), 'a page without marks has its plain layout' );
foreach ( array( 1 => true, 2 => true, 3 => true, 4 => false, 10 => false ) as $id => $has ) {
	$GLOBALS['site']['page']  = $id;
	$GLOBALS['site']['asked'] = array();
	lunara_scenes_head();
	ps_same( isset( $GLOBALS['site']['asked']['lunara-scenes in the head'] ), $has, get_the_title() . ( $has ? ' gets the styles before its first words' : ' does not load them' ) );
}

// The same pages as blocks.
$about_blocks   = ps_page( 5, 'page-about.php' );
$contact_blocks = ps_page( 6, 'page.php' );
$scenes_of      = static fn( $html, $class ) => array( ps_parts( implode( '', array_map( static fn( $node ) => $node->ownerDocument->saveHTML( $node ), ps_find( $html, ps_class( $class ) ) ) ) ), ps_files( $html ) );
ps_same( $scenes_of( $contact_blocks, 'is-contact' ), $scenes_of( $contact, 'is-contact' ), 'Contact as blocks is the same one screen' );
ps_same( $scenes_of( $about_blocks, 'is-prose' )[0], array_merge( array( '0 In Their Words' ), $scenes_of( $about, 'is-prose' )[0] ), 'the words of About have the same films as blocks' );
ps_same( array( count( ps_find( $contact_blocks, '//h1' ) ), count( ps_find( $about_blocks, '//h1' ) ) ), array( 1, 1 ), 'and each page has one heading 1' );
ps_same( ps_words( ps_find( implode( '', array_column( lunara_page_canvas_sections( '<!-- wp:lunara/page-title {"copy":"A lead."} /--><!-- wp:paragraph --><p>' . ps_mark( 'Here', ps_film( 1, 'Harbor Light', 2025 ) ) . '</p><!-- /wp:paragraph -->' ), 'html' ) ), '//h1 | //p' ) ), array( 'Contact', 'A lead.', 'Here' ), 'a title with a text of its own stays as an editor wrote it, above the scenes' );
$GLOBALS['site']['locked'] = true;
ps_same( ps_words( ps_find( ps_page( 6, 'page.php' ), ps_class( 'lunara-canvas-copy' ) ) ), array( 'Password' ), 'a page behind a password shows none of its words' );
$GLOBALS['site']['locked'] = false;

// A group of blocks.
$group = static fn( $class, $text ) => lunara_scenes_group( '<div class="wp-block-group ' . $class . '">' . $text . '</div>', array( 'attrs' => array( 'className' => $class ) ) );
$words = '<p>' . ps_mark( 'Here', ps_film( 1, 'Harbor Light', 2025 ) ) . '</p>';
ps_same( array_map( static fn( $class ) => ps_files( $group( $class, $words ) ), array( 'lunara-about-words', 'lunara-policy-prose', 'is-style-lunara-scenes alignwide', 'my-own' ) ), array( array( 'still-1.jpg' ), array( 'still-1.jpg' ), array( 'still-1.jpg' ), array() ), 'the words of About and of the policy show their films as blocks too, and any group with the style' );

// The scale.
$rows = ps_find( $policy, ps_class( 'lunara-scale-row' ) );
ps_same( array_map( static fn( $row ) => $row->getAttribute( 'data-score' ), $rows ), array( '5.0', '4.5', '4.0', '3.5', '3.0', '2.5', '2.0', '1.5', '1.0', '0.5', '0.0' ), 'the scale has each half star, the best one first' );
ps_same( array_combine( array_map( static fn( $row ) => $row->getAttribute( 'data-score' ), $rows ), ps_words( ps_find( $policy, ps_class( 'lunara-scale-count' ) ) ) ), array( '5.0' => '25 films', '4.5' => '1 film', '4.0' => 'No film yet', '3.5' => 'No film yet', '3.0' => 'No film yet', '2.5' => 'No film yet', '2.0' => '1 film', '1.5' => '2 films', '1.0' => 'No film yet', '0.5' => 'No film yet', '0.0' => 'No film yet' ), 'each score counts its films: 2 reviews of one film with one score count one time, and a review without a score does not count' );
ps_same( ps_words( ps_find( $policy, '//li[@data-score="5.0"]' . ps_class( 'lunara-scale-names' ) . '//a' ) ), array( 'The Long Ferry', 'Reel 1', 'Reel 2', 'Reel 3', 'Reel 4', 'Reel 5' ), 'and names the newest 6 of them' );
ps_same( array_map( 'lunara_scale_id', array( '4.5', 5, '3.7/5', '0', 9 ) ), array( 'score-4-5', 'score-5-0', 'score-3-5', 'score-0-0', 'score-5-0' ), 'each score of a review leads to a row of the scale' );
ps_same( array_map( static fn( $row ) => $row->getAttribute( 'id' ), $rows ), array_map( static fn( $row ) => lunara_scale_id( $row->getAttribute( 'data-score' ) ), $rows ), 'and each row has that address' );

// The list of the films.
$list  = lunara_scale_list();
$glass = array_values( array_filter( $list, static fn( $film ) => 'Glass Orchard' === $film['film'] ) );
ps_same( array_map( static fn( $film ) => array( $film['score'], $film['url'] ), $glass ), array( array( 1.5, '/reviews/review-13/' ), array( 2, '/reviews/review-14/' ) ), 'a film with 2 scores stands at both of them' );
ps_same( array_column( $list, 'url', 'film' )['The Long Ferry'], '/reviews/review-12/', 'of 2 reviews with one score, the one that keeps the end to itself stands there' );
ps_same( array_intersect_key( array_column( $list, null, 'film' )['Paper Tide'], array_flip( array( 'poster', 'still', 'year' ) ) ), array( 'year' => 0, 'poster' => '' ), 'a film without a poster and without a still says so' );
ps_same( array( strpos( $list[0]['still'], 'w=1080' ) > 0, $list[0]['wide'], strpos( $list[0]['poster'], 'w342' ) > 0 ), array( true, 1280, true ), 'a still says how wide it can be, and a poster comes small' );
$wide = static function ( $top, $chosen ) {
	$GLOBALS['site']['posts'][10]['still'] = $top;
	AAT_Film_Stills::$chosen               = $chosen;
	return array( lunara_scale_film( lunara_review_wall_row( (object) array( 'ID' => 10 ) ) )['wide'], lunara_scene_newest_review()['film']['width'] );
};
ps_same( array( $wide( 'still-9.jpg', array( 'tt1000001' ) ), $wide( 'still-1.jpg', array( 'tt1000001' ) ), $wide( 'still-1.jpg', array() ) ), array( array( 1280, 1280 ), array( 1920, 1920 ), array( 1280, 1280 ) ), 'the frame that somebody chose for a film comes in its full size, and another picture of the review in the size that the Debrief knows' );
list( $file, $autoload ) = $GLOBALS['site']['options'][ LUNARA_SCALE_OPTION ];
$folder                  = lunara_scale_folder()[0];
ps_same( array( json_decode( file_get_contents( "{$folder}/{$file}" ), true )['films'] === $list, $autoload ), array( true, false ), 'the file holds that list, and not every page of the site loads its name' );
touch( "{$folder}/{$file}", time() - 2 * WEEK_IN_SECONDS );
file_put_contents( "{$folder}/old.json", '{}' );
touch( "{$folder}/old.json", time() - 2 * WEEK_IN_SECONDS );
$GLOBALS['site']['posts'][15]['score'] = 3;
lunara_scale_build();
clearstatcache();
ps_same( array( get_option( LUNARA_SCALE_OPTION ) === $file, filemtime( "{$folder}/{$file}" ) > time() - HOUR_IN_SECONDS, is_file( "{$folder}/old.json" ) ), array( false, true, false ), 'a new score writes a new file. The one before it stays one more week for a page in a cache, and older ones go' );
$now = get_option( LUNARA_SCALE_OPTION );
$all = $GLOBALS['site']['posts'];
$GLOBALS['site']['posts'] = array( 1 => $all[1] );
lunara_scale_build();
ps_same( get_option( LUNARA_SCALE_OPTION ), $now, 'a build without any film keeps the last file' );
$GLOBALS['site']['posts'] = $all;

// Before the first list, no score says that it has no film.
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' --early', $answer );
$early = json_decode( implode( '', $answer ), true )['pages'];
ps_same( array( count( ps_find( $early['/editorial-policy/'], ps_class( 'lunara-scale-row' ) ) ), ps_find( $early['/editorial-policy/'], ps_class( 'lunara-scale-films' ) ), ps_find( $early['/editorial-policy/'], ps_class( 'lunara-scale' ) )[0]->getAttribute( 'data-lunara-scale' ) ), array( 11, array(), '' ), 'before the list is written, the scale has its words only' );
ps_same( ps_parts( $early['/contact/'] ), ps_parts( $contact ), 'and the scenes need no list' );
update_option( LUNARA_SCALE_OPTION, 'films0-old.json' );
lunara_scale_ensure();
lunara_scale_ensure();
ps_same( $GLOBALS['site']['planned'] ?? array(), array( 0 ), 'a file in an old shape plans one new build' );

// The window of the editor asks TMDB.
lunara_scenes_routes();
$ask = static fn( $path, $with ) => $GLOBALS['site']['routes'][ $path ]['callback']( $with );
$may = static function ( $what ) { $GLOBALS['site']['may'] = $what; return array_unique( array_map( static fn( $route ) => $route['permission_callback'](), array_values( $GLOBALS['site']['routes'] ) ) ); };
ps_same( array( $may( 'read' ), $may( 'edit_pages' ) ), array( array( false ), array( true ) ), 'only somebody who can change pages may ask' );
ps_same( array_map( static fn( $answer ) => array( $answer instanceof WP_Error, $answer->data ?? null ), array( $ask( '/scene-films', array( 'search' => 'x' ) ), $ask( '/scene-films/(?P<film>(?:movie|tv)/\d+)', array( 'film' => 'movie/1' ) ) ) ), array_fill( 0, 2, array( true, array( 'status' => 502 ) ) ), 'when TMDB does not answer, the window can say so' );
$hit = static fn( $type, $id, $more ) => $more + array( 'media_type' => $type, 'id' => $id, 'backdrop_path' => '/b.jpg', 'poster_path' => '/p.jpg' );
$GLOBALS['site']['tmdb'] = array(
	'search/multi' => array( 'results' => array_merge( array( $hit( 'person', 1, array( 'name' => 'Salt' ) ), $hit( 'movie', 2, array( 'title' => 'Salt Road', 'release_date' => '1974-05-01' ) ), $hit( 'movie', 3, array( 'title' => 'No Still', 'backdrop_path' => null ) ), $hit( 'tv', 4, array( 'name' => 'Salt, the Series', 'first_air_date' => '' ) ) ), array_map( static fn( $id ) => $hit( 'movie', $id, array( 'title' => 'More' ) ), range( 5, 20 ) ) ) ),
	'movie/2'      => array( 'title' => 'Salt Road', 'release_date' => '1974-05-01', 'external_ids' => array( 'imdb_id' => 'tt1000002' ), 'images' => array( 'backdrops' => array( array( 'file_path' => '/small.jpg', 'width' => 1000, 'height' => 563 ), array( 'file_path' => '/still-2.jpg', 'width' => 1920, 'height' => 1080 ), array( 'file_path' => 'bad path.jpg', 'width' => 1920, 'height' => 1080 ) ) ) ),
	'tv/4'         => array( 'name' => 'Salt, the Series' ),
);
$found = $ask( '/scene-films', array( 'search' => 'salt' ) );
ps_same( array( array_slice( $found, 0, 2 ), count( $found ) ), array( array( array( 'id' => 'movie/2', 'poster' => '/p.jpg', 'film' => 'Salt Road', 'year' => 1974 ), array( 'id' => 'tv/4', 'poster' => '/p.jpg', 'film' => 'Salt, the Series', 'year' => 0 ) ), 10 ), 'a search finds films and series with a still, 10 at most, and no person' );
ps_same( array( $ask( '/scene-films/(?P<film>(?:movie|tv)/\d+)', array( 'film' => 'movie/2' ) ), $ask( '/scene-films/(?P<film>(?:movie|tv)/\d+)', array( 'film' => 'tv/4' ) ) ), array( array( 'tt' => 'tt1000002', 'stills' => array( array( '/still-2.jpg', 1920, 1080 ) ), 'film' => 'Salt Road', 'year' => 1974 ), array( 'tt' => '-', 'stills' => array(), 'film' => 'Salt, the Series', 'year' => 0 ) ), 'the window gets the large stills of a film and its number' );

if ( $wrong ) {
	fwrite( STDERR, count( $wrong ) . " of {$checks} checks are wrong:\n- " . implode( "\n- ", $wrong ) . "\n" );
	exit( 1 );
}
echo "The scenes of a page: {$checks} checks passed.\n";
