<?php
/**
 * A page without a picture of its own has a film in a message, not the logo of the site
 * (inc/share-picture.php). The functions of the Theme are the real ones; the Oscars Ledger,
 * the calls and the Journal are stand-ins.
 *
 * Run: php tests/share-picture-runtime.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'LUNARA_CALLS_TYPE', 'lunara_oscar_pick' );

$checks = 0;
function same( $actual, $wanted, $message ) {
	global $checks;
	++$checks;
	if ( $actual !== $wanted ) {
		fwrite( STDERR, "FAIL: {$message}\n  wanted " . json_encode( $wanted, JSON_UNESCAPED_SLASHES ) . "\n  got    " . json_encode( $actual, JSON_UNESCAPED_SLASHES ) . "\n" );
		exit( 1 );
	}
}

/* ---- WordPress: one open page, a few posts and the media library ---- */

class WP_Post {
	public $ID, $post_type, $picture, $post_content = '';
	public function __construct( $id, $type, $picture = '' ) { $this->ID = $id; $this->post_type = $type; $this->picture = $picture; }
}
$posts = array();
foreach ( array( array( 1, 'review', 'newest.jpg' ), array( 2, 'review', '' ), array( 3, 'review', 'poster.jpg' ), array( 4, 'review', 'older.jpg' ), array( 10, 'movie', '' ), array( 11, 'person', '' ), array( 12, 'person', '' ), array( 20, 'page', '' ), array( 21, 'page', 'own.jpg' ), array( 30, 'journal', '' ) ) as $post ) {
	$posts[ $post[0] ] = new WP_Post( ...$post );
}
$files = array( 'newest.jpg' => array( 1920, 1080 ), 'poster.jpg' => array( 1000, 1500 ), 'older.jpg' => array( 3840, 2160 ), 'own.jpg' => array( 1600, 900 ) );
$open  = array();
function add_filter( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][ $priority ][] = $callback; }
function get_queried_object() { return $GLOBALS['posts'][ $GLOBALS['open']['id'] ?? 0 ] ?? null; }
function get_queried_object_id() { return $GLOBALS['open']['id'] ?? 0; }
function get_query_var( $name ) { return 'aat_entity_id' === $name ? ( $GLOBALS['open']['entity'] ?? '' ) : ''; }
function is_404() { return ! empty( $GLOBALS['open']['lost'] ); }
function is_front_page() { return ! empty( $GLOBALS['open']['front'] ); }
function is_singular( $types = array() ) { $post = get_queried_object(); return $post && ( ! $types || in_array( $post->post_type, (array) $types, true ) ); }
function is_page( $slug = '' ) { return is_singular( 'page' ) && ( '' === $slug || $slug === ( $GLOBALS['open']['slug'] ?? '' ) ); }
function is_post_type_archive( $types ) { return in_array( $GLOBALS['open']['archive'] ?? '', (array) $types, true ); }
function lunara_is_oscars_portal_route() { return is_page( 'oscars' ); }
function has_post_thumbnail( $post = null ) { $post = is_object( $post ) ? $post : ( $GLOBALS['posts'][ $post ?? get_queried_object_id() ] ?? null ); return $post && '' !== $post->picture && 'review' !== $post->post_type; }
function get_post_thumbnail_id( $id ) { return 0; }
function get_post_meta( $id, $key, $single = false ) {
	return array( '_lunara_review_hero_banner' => $GLOBALS['posts'][ $id ]->picture ? 'https://lunarafilm.com/wp-content/uploads/' . $GLOBALS['posts'][ $id ]->picture : '', '_lunara_entity_id' => 'id' . $id, '_lunara_imdb_title_id' => 'tt000000' . $id )[ $key ] ?? '';
}
function get_the_title( $post ) { return 'Title of <em>' . ( is_object( $post ) ? $post->ID : $post ) . '</em>'; }
function get_posts( $args ) { return array_slice( array_values( array_filter( $GLOBALS['posts'], static fn( $post ) => $args['post_type'] === $post->post_type ) ), 0, $args['numberposts'] ); }
function lunara_attachment_id_for_url( $url ) { return (int) array_search( basename( $url ), array_keys( $GLOBALS['files'] ), true ) + 100; }
function wp_get_attachment_metadata( $id ) { $size = array_values( $GLOBALS['files'] )[ $id - 100 ]; return array( 'width' => $size[0], 'height' => $size[1] ); }
function wp_get_attachment_image_url( $id, $size ) { return 'https://i0.wp.com/lunarafilm.com/wp-content/uploads/' . array_keys( $GLOBALS['files'] )[ $id - 100 ] . '?fit=1024%2C576&ssl=1'; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function esc_url_raw( $url ) { return $url; }
function esc_url( $url ) { return str_replace( '&', '&#038;', $url ); }
function absint( $value ) { return abs( (int) $value ); }
function __( $text, $domain = '' ) { return $text; }
function home_url( $path = '' ) { return 'https://lunarafilm.com' . $path; }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function remove_query_arg( $keys, $url ) { parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query ); $query = array_diff_key( $query, array_flip( (array) $keys ) ); return strtok( $url, '?' ) . ( $query ? '?' . http_build_query( $query ) : '' ); }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) ? '&' : '?' ) . http_build_query( $args ); }

/* ---- The other parts of the site ---- */

function lunara_calls_share_picture() { return $GLOBALS['open']['call'] ?? array(); }
function lunara_stories_share_picture() { return $GLOBALS['open']['story'] ?? array(); }
function lunara_get_journal_social_image_url( $id ) { return ''; }
function lunara_get_review_seo_summary( $id ) { return 'Words of ' . $id; }
function lunara_get_review_visual_slot_data( $id, $slot ) { return array( 'url' => get_post_meta( $id, '_lunara_review_' . $slot, true ) ); }
function lunara_film_picture( $tt, $kind ) { return $GLOBALS['tmdb'][ $tt . ' ' . $kind ] ?? ''; }
function lunara_home_stills_that_rhyme_ledger_backdrop( $tt ) { return ''; }
function lunara_ballot_path( $url ) { return basename( $url ) === $url ? '' : '/' . basename( $url ); }
function lunara_calls_focus( $src, $id ) { return array( .5, .4 ); }
function lunara_scene_address( $tt ) { return ''; }
function lunara_scene_debrief() { return array( 'films' => array( 1, 2, 3 ) ); }
function lunara_page_canvas_kind( $id ) { return $GLOBALS['open']['kind'] ?? ''; }
const LUNARA_SCENES_OWN = array( 'about' => array( 'tt0000007 /opening.jpg 3840x2160 50,40 2022 The Opening' ), 'desk' => array( 'tt0000006 /desk.jpg 1920x1080 50,40 1999 The Desk' ) );
function lunara_film_scene( $tt ) { return isset( $GLOBALS['scenes'][ $tt ] ) ? array( 'src' => $GLOBALS['scenes'][ $tt ] ) : array(); }

function take( $file, ...$names ) {
	$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
	foreach ( $names as $name ) {
		$code = '';
		$deep = 0;
		foreach ( array_slice( token_get_all( '<?php ' . substr( $source, strpos( $source, 'function ' . $name . '(' ) ) ), 1 ) as $token ) {
			$text  = is_array( $token ) ? $token[1] : $token;
			$code .= $text;
			$deep += '{' === $text ? 1 : ( '}' === $text ? -1 : 0 );
			if ( '}' === $text && 0 === $deep ) {
				break;
			}
		}
		eval( $code );
	}
}
take( 'inc/setup.php', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_image_upload_size' );
take( 'inc/frontend.php', 'lunara_front_page_document_title', 'lunara_get_review_social_image_url', 'lunara_should_use_brand_social_image_fallback', 'lunara_filter_review_jetpack_open_graph_tags' );
take( 'inc/debrief-stage.php', 'lunara_debrief_stage_still' );
take( 'inc/review-wall.php', 'lunara_review_wall_key' );
take( 'inc/oscar-calls.php', 'lunara_calls_art' );
take( 'inc/page-scenes-films.php', 'lunara_scene' );
require dirname( __DIR__ ) . '/inc/share-picture.php';
add_filter( 'jetpack_open_graph_tags', 'lunara_filter_review_jetpack_open_graph_tags', 20 );

/** The picture of a page in a message, how it is cut, its words, and whether the logo still stands there. */
function shared( $page, $listed = array() ) {
	$GLOBALS['open']     = $page;
	$GLOBALS['wp_query'] = (object) array( 'posts' => array_map( static fn( $id ) => $GLOBALS['posts'][ $id ], $listed ) );
	$tags                = array( 'og:title' => 'Old', 'og:image' => 'logo.png', 'og:image:secure_url' => 'logo.png', 'twitter:image' => 'logo.png' );
	foreach ( array_merge( ...$GLOBALS['hooks']['jetpack_open_graph_tags'] ) as $filter ) {
		$tags = $filter( $tags );
	}
	same( $tags['twitter:image'], $tags['og:image'], 'Both kinds of tags name one picture' );
	same( isset( $tags['og:image:secure_url'] ), 'logo.png' === $tags['og:image'], 'The logo leaves every place' );
	$cut = preg_match( '/[?&;](resize|lb)=1200(?:%2C|,)630/', $tags['og:image'], $found ) ? $found[1] : '';
	return array( basename( strtok( $tags['og:image'], '?' ) ), $cut, $tags['og:image:alt'] ?? '', lunara_should_use_brand_social_image_fallback() );
}
$newest = array( 'newest.jpg', 'resize', 'Title of 1', false );
$logo   = array( 'logo.png', '', '', true );

/* ---- Without the Oscars Ledger ---- */

same( shared( array( 'front' => true, 'id' => 20 ) ), $newest, 'Home shows the newest review' );
same( lunara_share_tags( array( 'og:title' => 'https://lunarafilm.com/home' ) )['og:title'], 'Lunara Film - Film Criticism and a Living Oscar Ledger', 'Home has its title in a message' );
same( shared( array( 'id' => 20 ) ), $newest, 'So does a page without a picture' );
same( lunara_share_tags( array( 'og:title' => 'About' ) )['og:title'], 'About', 'Another page keeps its title' );
$posts[20]->post_content = '<p><span class="lunara-scene" data-scene="debrief">Three films</span> and <span data-scene="tt0000009 /bridge.jpg 3840x2160 50,35 1957 Bridge &amp; Tunnel" class="lunara-scene">a bridge</span>.</p>';
same( shared( array( 'id' => 20 ) ), array( 'bridge.jpg', 'resize', 'Bridge & Tunnel', false ), 'A page with film scenes shows its first still' );
same( shared( array( 'id' => 20, 'kind' => 'about' ) ), array( 'opening.jpg', 'resize', 'The Opening', false ), 'About shows the still beside its title' );
$posts[20]->post_content = '<!-- wp:lunara/about-hero {"title":"About","film1":"tt0000008 /chosen.jpg 3840x2160 50,40 1994 Chosen \\u0026 Kept"} /--> <!-- wp:lunara/critic-card {"film1":"tt0000005 /critic.jpg 1920x1080 50,40 1962 Critic"} /-->' . $posts[20]->post_content;
same( shared( array( 'id' => 20, 'kind' => 'about' ) ), array( 'chosen.jpg', 'resize', 'Chosen & Kept', false ), 'And another one, when an editor chose it' );
$posts[20]->post_content = '';
same( shared( array( 'id' => 21 ) ), array( 'logo.png', '', '', false ), 'A page with its own picture keeps what Jetpack says' );
same( shared( array( 'archive' => 'review' ), array( 2, 3, 4 ) ), array( 'older.jpg', 'resize', 'Title of 4', false ), 'A list of reviews has the first wide still in it' );
same( shared( array( 'archive' => 'review' ), array( 2, 3 ) ), array( 'poster.jpg', 'lb', 'Title of 3', false ), 'A poster stands whole on black' );
$scenes = array( 'tt0000003' => 'https://image.tmdb.org/t/p/original/scene.jpg' );
same( shared( array( 'archive' => 'review' ), array( 2, 3, 4 ) ), array( 'scene.jpg', 'resize', 'Title of 3', false ), 'A review with an upright poster has the frame that was chosen for its film' );
$scenes = array();
same( shared( array( 'archive' => 'person' ), array( 11, 12 ) ), $newest, 'A list of people without the ledger has the newest review' );
same( shared( array( 'id' => 11 ) ), $logo, 'No other film stands for a person without a picture' );
same( shared( array( 'id' => 30 ) ), $logo, 'Nor for an article' );
same( shared( array( 'lost' => true ) ), $logo, 'Nor for a page that does not exist' );
same( shared( array( 'id' => 1 ) ), $newest, 'A review has the scene from the top of its page' );
same( shared( array( 'id' => 3 ) ), array( 'poster.jpg', 'lb', 'Title of 3', false ), 'One with only an upright poster shows it whole' );
same( shared( array( 'id' => 2 ) ), array( 'logo.png', '', '', false ), 'No other film stands for one without a picture' );
same( shared( array( 'archive' => 'journal', 'story' => array( 'src' => 'x' ) ), array( 30 ) ), array( 'logo.png', '', '', false ), 'So does the Journal' );
same( shared( array( 'archive' => 'lunara_oscar_pick', 'call' => array( 'src' => 'x' ) ) ), array( 'logo.png', '', '', false ), 'And the wall of the predictions' );

/* ---- With the Oscars Ledger ---- */

if ( ! class_exists( 'AAT_Share' ) ) {
	class AAT_Share {
		public static function card( $id ) { return 'id11' === $id || 'id10' === $id ? array( 'src' => "https://cdn.test/{$id}.jpg?lb=1200,630", 'alt' => $id ) : array(); }
		public static function latest() { return array( 'src' => 'https://cdn.test/winner.jpg?lb=1200,630', 'alt' => 'The winner' ); }
		public static function picture() { return $GLOBALS['open']['ledger'] ?? array(); }
	}
}
same( shared( array( 'id' => 11 ) ), array( 'id11.jpg', 'lb', 'id11', false ), 'A person has the picture of the ledger' );
same( shared( array( 'id' => 12 ) ), $logo, 'One whom nobody has a picture of keeps the logo' );
same( shared( array( 'archive' => 'person' ), array( 12, 11 ) ), array( 'id11.jpg', 'lb', 'id11', false ), 'The list of people has its first picture' );
same( shared( array( 'archive' => 'movie' ), array( 10 ) ), array( 'id10.jpg', 'lb', 'id10', false ), 'So has the list of films' );
same( shared( array( 'id' => 20, 'slug' => 'oscars' ) ), array( 'winner.jpg', 'lb', 'The winner', false ), 'The Oscars page has the last Best Picture' );
same( shared( array( 'ledger' => array( 'src' => 'https://cdn.test/page.jpg?lb=1200,630', 'alt' => 'Its film' ) ) ), array( 'page.jpg', 'lb', 'Its film', false ), 'A page of the ledger has its own' );
same( shared( array( 'entity' => 'tt0000012' ) ), $logo, 'A film of the ledger that nobody has a picture of keeps the logo: no other film stands for it' );
same( shared( array( 'front' => true, 'id' => 20 ) ), $newest, 'Home still shows the newest review' );

echo "share-picture-runtime: {$checks} checks passed\n";
