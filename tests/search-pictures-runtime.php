<?php
/**
 * Each result of the search has a picture (inc/search-pictures.php), on the search page and in the
 * quick search. The functions of the Theme are the real ones; WordPress and the Oscars Ledger are
 * stand-ins.
 *
 * Run: php tests/search-pictures-runtime.php
 */

define( 'ABSPATH', __DIR__ . '/' );

$checks = 0;
function same( $actual, $wanted, $message ) {
	global $checks;
	++$checks;
	if ( $actual !== $wanted ) {
		fwrite( STDERR, "FAIL: {$message}\n  wanted " . json_encode( $wanted, JSON_UNESCAPED_SLASHES ) . "\n  got    " . json_encode( $actual, JSON_UNESCAPED_SLASHES ) . "\n" );
		exit( 1 );
	}
}

/* ---- WordPress: a few posts and the media library ---- */

class WP_Post {
	public $ID, $post_type;
	public function __construct( $id ) { $this->ID = $id; $this->post_type = $GLOBALS['posts'][ $id ][0]; }
}
$posts   = array( // Type, upload, IMDb number.
	1  => array( 'review', 0, 'tt0000001' ),
	2  => array( 'journal', 0, '' ),
	3  => array( 'journal', 0, '' ),
	10 => array( 'movie', 0, 'tt0000010' ),
	11 => array( 'person', 0, 'nm0000011' ),
	12 => array( 'person', 501, 'nm0000012' ),
	20 => array( 'page', 501, '' ),
);
$uploads = array( 501 => array( 'nm0000012-profile.jpg', 600, 900 ), 502 => array( 'nm0000013-profile.jpg', 800, 1200 ) );
$home    = 'https://lunarafilm.com';
function get_post_type( $id ) { return $GLOBALS['posts'][ $id ][0] ?? false; }
function get_post_thumbnail_id( $id ) { return $GLOBALS['posts'][ $id ][1]; }
function get_post_meta( $id, $key, $single = false ) { return '_lunara_entity_id' === $key ? $GLOBALS['posts'][ $id ][2] : ''; }
function get_permalink( $post ) { return $GLOBALS['home'] . '/' . $post->post_type . '/' . $post->ID . '/'; }
function get_the_title( $post ) { return 'Title ' . $post->ID; }
function get_the_excerpt( $post ) { return 'Some words.'; }
function get_theme_mod( $key, $default = '' ) { return $default; }
function get_post_type_object( $type ) { return null; }
function is_search() { return $GLOBALS['searches']; }
function wp_get_attachment_url( $id ) { return $GLOBALS['home'] . '/wp-content/uploads/' . $GLOBALS['uploads'][ $id ][0]; }
function wp_trim_words( $text ) { return $text; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function sanitize_html_class( $name ) { return $name; }
function absint( $number ) { return abs( (int) $number ); }
function home_url( $path = '' ) { return $GLOBALS['home'] . $path; }
function apply_filters( $hook, $value ) { return $value; }
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][ $priority ] = $callback; }
function is_admin() { return false; }
function esc_url_raw( $url ) { return $url; }
function add_query_arg( $args, $url ) { return $url . ( strpos( $url, '?' ) ? '&' : '?' ) . http_build_query( $args ); }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function __( $text ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( (string) $url ) ); }

/* ---- The other parts of the site ---- */

function lunara_oscars_attachment_size( $id ) { return isset( $GLOBALS['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['uploads'][ $id ][1], 'height' => $GLOBALS['uploads'][ $id ][2] ) : array(); }
function lunara_get_post_image_framing() { return array(); }
function lunara_attachment_id_for_url( $url ) { return 0; }
function lunara_get_review_imdb_title_id( $id ) { return $GLOBALS['posts'][ $id ][2]; }
function lunara_debrief_stage_still( $tt, $id ) { return 'tt0000001' === $tt ? array( 'src' => 'https://image.tmdb.org/t/p/w1280/review.jpg', 'width' => 3840, 'height' => 2160 ) : array(); }
function lunara_headline_art( $id ) { return 2 === $id ? array( 'x' => .36, 'y' => .4 ) + lunara_calls_art( '/article.jpg', 1920, 1080 ) : array(); }
function lunara_print_cacheable_stylesheet( $name, $file ) { $GLOBALS['printed'][] = is_file( dirname( __DIR__ ) . '/' . $file ) ? $name : ''; }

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
		eval( str_replace( '__DIR__', var_export( dirname( __DIR__ ) . '/' . dirname( $file ), true ), $code ) );
	}
}
take( 'inc/setup.php', 'lunara_image_upload_size', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source', 'lunara_image_sizes_for' );
take( 'inc/ballot.php', 'lunara_ballot_path' );
take( 'inc/oscar-calls.php', 'lunara_calls_art', 'lunara_calls_upload', 'lunara_calls_focus', 'lunara_calls_image' );
take( 'inc/journal-headlines.php', 'lunara_headline_still' );
take( 'search.php', 'lunara_search_group_label', 'lunara_search_render_card', 'lunara_search_render_post_result_card', 'lunara_search_render_match_card' );
require dirname( __DIR__ ) . '/inc/search-pictures.php';

/** What a reader sees of a card: the file in its frame, its shape, and the words about the picture. */
function seen( $html ) {
	$page = new DOMDocument();
	$page->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NOERROR );
	$path  = new DOMXPath( $page );
	$one   = static fn( $query ) => trim( (string) ( $path->query( $query )[0]->nodeValue ?? '' ) );
	$image = $path->query( '//a//img' );
	same( $image->length < 2 && ( ! $image->length || ( $image[0]->hasAttribute( 'alt' ) && '' === $image[0]->getAttribute( 'alt' ) && 'lazy' === $image[0]->getAttribute( 'loading' ) ) ), true, 'A card has one picture at most. It comes late and says nothing more than the title' );
	return array( basename( strtok( $one( '//img/@src' ), '?' ) ), preg_match( '/ has-(\w+)/', $one( '//a/@class' ), $found ) ? $found[1] : '', $one( '//*[@class="lunara-search-film"]' ) );
}
function post_card( $id ) { ob_start(); lunara_search_render_post_result_card( new WP_Post( $id ) ); return ob_get_clean(); }
function match_card( $key ) { ob_start(); lunara_search_render_match_card( array( 'url' => 'https://lunarafilm.com/x/', 'title' => 'A Match', 'kicker' => 'Kind' ) + ( null === $key ? array() : array( 'key' => $key ) ) ); return ob_get_clean(); }
$none = array( '', '', '' );

/* ---- Without the Oscars Ledger ---- */

same( seen( post_card( 1 ) ), array( 'review.jpg', 'still', '' ), 'A review shows a still of its film' );
same( seen( post_card( 2 ) ), array( 'article.jpg', 'still', '' ), 'An article shows its picture' );
same( seen( post_card( 3 ) ), $none, 'Without a picture there is no empty frame' );
same( seen( post_card( 20 ) ), $none, 'A page of the site has only words' );
same( seen( post_card( 12 ) ), array( 'nm0000012-profile.jpg', 'poster', '' ), 'A person shows the own upload of the page' );
same( seen( post_card( 11 ) ), $none, 'Without the plugin nobody knows another picture' );
same( seen( match_card( 'title:tt0000010' ) ), $none, 'And a match of the ledger has only words' );

/* ---- With the Oscars Ledger ---- */

if ( ! class_exists( 'AAT_Ledger_Media' ) ) {
	class AAT_Ledger_Media {
		public static function shown( $id ) {
			return array(
				'tt0000010' => array( 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/w500/film.jpg' ),
				'nm0000013' => array( 'attachment' => 502, 'url' => '' ),
				'nm0000011' => array( 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/w500/film.jpg', 'film' => 'tt0000010' ),
				'co0000014' => array( 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/w500/film.jpg', 'film' => 'tt0000010' ),
			)[ $id ] ?? array();
		}
	}
	class Academy_Awards_Table {
		public static function get_instance() { return new self(); }
		public function lookup_title_label( $id ) { return 'tt0000010' === $id ? 'Salt & Harbor' : ''; }
	}
}
same( seen( match_card( 'title:tt0000010' ) ), array( 'film.jpg', 'poster', '' ), 'A film shows its poster' );
same( seen( match_card( 'name:nm0000013' ) ), array( 'nm0000013-profile.jpg', 'poster', '' ), 'A person shows the portrait' );
same( seen( match_card( 'name:nm0000011' ) ), array( 'film.jpg', 'poster', 'On the poster: Salt & Harbor' ), 'A person without a portrait shows a film, and the card names that film' );
same( seen( match_card( 'company:co0000014' ) ), array( 'film.jpg', 'poster', 'On the poster: Salt & Harbor' ), 'So does a company' );
same( seen( post_card( 10 ) ), array( 'film.jpg', 'poster', '' ), 'The page of a film without an upload shows the poster of the ledger' );
same( seen( post_card( 11 ) ), array( 'film.jpg', 'poster', 'On the poster: Salt & Harbor' ), 'The page of a person too' );
same( seen( post_card( 12 ) ), array( 'nm0000012-profile.jpg', 'poster', '' ), 'An upload goes before the ledger' );
same( seen( match_card( 'title:tt9999999' ) ), $none, 'A film without a poster has only words' );
same( array( seen( match_card( 'post:2' ) )[0], seen( match_card( null ) ), seen( match_card( 'category:sound' ) ) ), array( 'article.jpg', $none, $none ), 'A match can be an article, and one of another kind has only words' );

/* ---- One line of the quick search ---- */

$thumb = static fn( $key ) => ( $one = lunara_search_thumb( $key ) ) ? array( basename( strtok( $one['src'], '?' ) ), preg_match( '/[?&]w=(\d+)/', $one['src'], $width ) ? (int) $width[1] : 0, $one['shape'], $one['at'] ) : array();
same( $thumb( 'post:2' ), array( 'article.jpg', 240, 'still', '36% 40%' ), 'It has the same picture, small, around the same point' );
same( $thumb( 'https://lunarafilm.com/oscars/title/tt0000010/' ), array( 'film.jpg', 120, 'poster', '50% 30%' ), 'The address of the page says whose picture it is' );
same( $thumb( 'https://lunarafilm.com/oscars/name/nm0000013/?x=1' ), array( 'nm0000013-profile.jpg', 120, 'poster', '50% 30%' ), 'For a person too' );
same( array( $thumb( 'https://lunarafilm.com/oscars/name/nm0000011/' ), $thumb( 'https://lunarafilm.com/oscars/company/co0000014/' ) ), array( array(), array() ), 'No room says which film is on a poster, so no film stands for a person or a company' );
same( array( $thumb( 'https://lunarafilm.com/oscars/category/sound/' ), $thumb( '' ), $thumb( 'post:20' ) ), array( array(), array(), array() ), 'Another page has no picture' );
same( strpos( lunara_search_thumb( 'post:2' )['src'], '&#' ), false, 'The address is for a script, so it is not escaped' );

/* ---- The styles ---- */

$printed = array();
foreach ( array( false, true ) as $searches ) {
	$hooks['wp_head'][1011]();
}
same( $printed, array( 'lunara-search-pictures' ), 'Only the search page loads the styles of these pictures' );

echo "search-pictures-runtime: {$checks} checks passed\n";
