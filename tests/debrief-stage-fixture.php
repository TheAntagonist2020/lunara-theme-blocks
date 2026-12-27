<?php
/**
 * A made-up WordPress for the Debrief on its stage: inc/film-facts.php and
 * inc/debrief-stage.php run for real, with the real helpers that they ask.
 *
 * tests/debrief-stage-runtime.php checks the answers and the markup, and prints
 * pages for tests/debrief-stage-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

/**
 * The site. A post is its type, its title and its fields. `answers` is what TMDB
 * says, by path: an array, a status, or null when it does not answer. `asked`
 * lists the questions.
 */
$GLOBALS['stage'] = array(
	'posts'   => array(),
	'options' => array(),
	'planned' => array(),
	'mods'    => array(),
	'hooks'   => array(),
	'assets'  => array(),
	'oscars'  => array(),
	'sizes'   => array(),
	'posters' => array(),
	'answers' => array(),
	'asked'   => array(),
	'key'     => 'a key',
	'seconds' => 20,
	'page'    => 0,
	'kept'    => array(),
);

class WP_Post {
	public $ID, $post_type, $post_title, $post_content = '', $post_status = 'publish';
	public function __construct( int $id ) {
		$post = $GLOBALS['stage']['posts'][ $id ];
		list( $this->ID, $this->post_type, $this->post_title, $this->post_content ) = array( $id, $post['type'], $post['title'], $post['content'] ?? '' );
	}
}

/** The key of TMDB belongs to the Oscars plugin. */
final class Stage_Oscars {
	public function get_tmdb_api_key() { return $GLOBALS['stage']['key']; }
}

/* WordPress, as far as the stage uses it. */
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['stage']['hooks'][ $hook ][ $priority ][] = $callback; }
function add_filter( ...$hook ) { add_action( ...$hook ); }
function do_action( $hook ) {
	$callbacks = $GLOBALS['stage']['hooks'][ $hook ] ?? array();
	ksort( $callbacks );
	array_map( 'call_user_func', array_merge( ...$callbacks ) );
}
function apply_filters( $hook, $value ) { return 'lunara_film_facts_seconds' === $hook ? $GLOBALS['stage']['seconds'] : $value; }
function get_option( $key, $default = false ) { return $GLOBALS['stage']['options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['stage']['options'][ $key ] = $value; $GLOBALS['stage']['autoload'][ $key ] = $autoload; }
function get_theme_mod( $key, $default = '' ) { return $GLOBALS['stage']['mods'][ $key ] ?? $default; }
function wp_next_scheduled( $event ) { return $GLOBALS['stage']['planned'][ $event ] ?? false; }
function wp_schedule_single_event( $time, $event ) { $GLOBALS['stage']['planned'][ $event ] = $time - time(); }
function wp_clear_scheduled_hook( $event ) { unset( $GLOBALS['stage']['planned'][ $event ] ); }
function update_meta_cache( $type, $ids ) {}
function get_post( $id ) { return isset( $GLOBALS['stage']['posts'][ $id ] ) ? new WP_Post( (int) $id ) : null; }
/** Newest first, which is the highest number here. */
function get_posts( $args ) {
	$ids = array_keys( array_filter( $GLOBALS['stage']['posts'], static fn( $post ) => $args['post_type'] === $post['type'] ) );
	rsort( $ids );
	return 'ids' === ( $args['fields'] ?? '' ) ? $ids : array_map( 'get_post', $ids );
}
/** A post is from now, or it says how many days old it is. */
function get_post_time( $format, $gmt, $id ) { return time() - 86400 * ( $GLOBALS['stage']['posts'][ $id ]['days'] ?? 0 ); }
function get_post_type( $id ) { return $GLOBALS['stage']['posts'][ $id ]['type'] ?? false; }
function get_post_status( $id ) { return isset( $GLOBALS['stage']['posts'][ $id ] ) ? $GLOBALS['stage']['posts'][ $id ]['status'] ?? 'publish' : false; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['stage']['posts'][ $id ]['fields'][ $key ] ?? ''; }
function get_the_title( $post ) { return $GLOBALS['stage']['posts'][ is_object( $post ) ? $post->ID : $post ]['title']; }
function get_permalink( $post ) {
	$id = is_object( $post ) ? $post->ID : (int) $post;
	return home_url( ( 'review' === get_post_type( $id ) ? '/reviews/film-' : '/movies/film-' ) . $id . '/' );
}
function url_to_postid( $url ) { return (int) preg_replace( '/\D/', '', $url ); }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
/* The page of the reader: the number of a post, or 'front', 'debrief' and 'review archive'. */
function get_queried_object_id() { return (int) $GLOBALS['stage']['page']; }
function get_queried_object() { return get_post( get_queried_object_id() ); }
function is_singular( $type = '' ) { return get_queried_object_id() && in_array( $type, array( '', get_post_type( get_queried_object_id() ) ), true ); }
function is_admin() { return false; }
function is_front_page() { return 'front' === $GLOBALS['stage']['page']; }
function is_page( $name = '' ) { return $name === $GLOBALS['stage']['page']; }
function is_page_template() { return false; }
function is_post_type_archive( $type ) { return "{$type} archive" === $GLOBALS['stage']['page']; }
function has_block( $name, $post ) { return false !== strpos( $post->post_content, "<!-- wp:{$name} " ); }
function get_transient( $key ) { return $GLOBALS['stage']['kept'][ $key ] ?? false; }
function set_transient( $key, $value ) { $GLOBALS['stage']['kept'][ $key ] = $value; }
function sanitize_text_field( $text ) { return trim( strip_tags( (string) $text ) ); }
function sanitize_textarea_field( $text ) { return sanitize_text_field( $text ); }
function wp_list_pluck( $list, $key ) { return array_column( $list, $key ); }
function wp_remote_get( $url, $args ) {
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
	$path                         = substr( (string) parse_url( $url, PHP_URL_PATH ), 3 );
	$GLOBALS['stage']['asked'][] = array( $path, $query );
	$answer                       = array_key_exists( $path, $GLOBALS['stage']['answers'] ) ? $GLOBALS['stage']['answers'][ $path ] : 404;
	return is_array( $answer ) ? array( 'code' => 200, 'body' => json_encode( $answer ) ) : ( null === $answer ? new WP_Error() : array( 'code' => $answer, 'body' => '' ) );
}
class WP_Error {}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function wp_remote_retrieve_response_code( $answer ) { return $answer['code']; }
function wp_remote_retrieve_body( $answer ) { return $answer['body']; }
function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function wp_make_link_relative( $url ) { return str_replace( home_url(), '', $url ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function wptexturize( $text ) { return preg_replace( array( '/ -- /', '/(^|\s)"/', '/"/', "/'/" ), array( ' &#8212; ', '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
function wp_date( $format, $time = null, $zone = null ) { return ( new DateTimeImmutable( '@' . ( $time ?? time() ) ) )->setTimezone( $zone ?? new DateTimeZone( 'America/Chicago' ) )->format( $format ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function remove_accents( $text ) { return strtr( $text, array( 'é' => 'e', 'å' => 'a' ) ); }
function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' ); }
function absint( $number ) { return abs( (int) $number ); }
function __( $text ) { return $text; }
function _x( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( (string) $url ) ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function wp_style_is( $name ) { return in_array( "{$name} in the head", $GLOBALS['stage']['assets'], true ); }
function wp_enqueue_style( $name ) { $GLOBALS['stage']['assets'][] = "{$name} style"; }
function wp_enqueue_script( $name, $uri, $needs ) { $GLOBALS['stage']['assets'][] = "{$name} script after " . implode( ', ', $needs ); }
function wp_script_add_data() {}

/* The rest of the theme and the Oscars plugin, as far as the stage asks them. */
function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
function lunara_theme_asset_version( $path ) { return '1'; }
function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['stage']['assets'][] = "{$name} in the head"; }
function lunara_get_oscars_plugin() { return null !== $GLOBALS['stage']['key'] ? new Stage_Oscars() : null; }
function lunara_film_scene( $tt ) { return isset( $GLOBALS['stage']['scenes'][ $tt ] ) ? array( 'src' => $GLOBALS['stage']['scenes'][ $tt ] ) : array(); }
function lunara_get_oscar_ledger_counts( $tt ) { return $GLOBALS['stage']['oscars'][ $tt ] ?? array( 'noms' => 0, 'wins' => 0 ); }
function lunara_get_review_visual_slot_data( $id, $slot ) { return array_filter( array( 'url' => get_post_meta( $id, '_lunara_review_hero_banner' ) ) ); }
function lunara_home_stills_that_rhyme_ledger_backdrop( $tt ) { return ''; }
function lunara_get_title_poster_url_from_site( $tt ) { return $GLOBALS['stage']['posters'][ $tt ] ?? ''; }
function lunara_get_title_poster_html( $tt ) { return ''; }
function lunara_archive_canvas_post( $type ) { return get_post( $GLOBALS['stage']['canvas'] ?? 0 ); }
function lunara_render_pair_it_with_cards( $id ) { return '<p class="lunara-cards">Three cards</p>'; }
function lunara_method_backdrop_settings() { return array( 'fit' => 'cover' ); }
function lunara_method_backdrop_url() { return home_url( '/desk.jpg' ); }
function lunara_method_backdrop_style() { return ''; }
function lunara_calls_focus( $src ) { return $GLOBALS['stage']['points'][ basename( $src ) ] ?? array( .5, .3 ); } // Where the subject of a picture stands.
function lunara_image_upload_size( $url ) { return $GLOBALS['stage']['sizes'][ basename( $url ) ] ?? array(); }
function lunara_imdb_title_map() { return array(); }
function lunara_get_internal_title_reference_url() { return ''; }
function lunara_get_review_permalink_by_imdb_title_id( $tt, $besides ) {
	foreach ( get_posts( array( 'post_type' => 'review', 'fields' => 'ids' ) ) as $id ) {
		if ( $id !== $besides && $tt === get_post_meta( $id, '_lunara_imdb_title_id' ) ) {
			return get_permalink( $id );
		}
	}
	return '';
}

/** Take one function out of a theme file. */
function stage_borrow( string $file, string ...$names ): void {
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
stage_borrow( 'inc/setup.php', 'lunara_resize_tmdb_image_url', 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_crop_limit', 'lunara_image_cdn_crop_srcset', 'lunara_image_cdn_width_srcset' );
stage_borrow( 'inc/debrief.php', 'lunara_normalize_title_key', 'lunara_parse_pair_it_with_value' );
stage_borrow( 'inc/live-names.php', 'lunara_live_names_key' );
stage_borrow( 'inc/review-rendering.php', 'lunara_get_review_where_provider_catalog', 'lunara_split_review_where_entries', 'lunara_infer_review_where_label_from_url', 'lunara_normalize_review_where_entry', 'lunara_render_review_where_links' );
stage_borrow( 'inc/site-studio-method.php', 'lunara_method_review_available', 'lunara_method_automatic_review_id' );
stage_borrow( 'functions.php', 'lunara_get_pairing_desk_review_id', 'lunara_render_home_pairing_desk' );
foreach ( array( 'helpers', 'review-display-meta', 'home-running-order', 'review-wall', 'debrief-method', 'connect-films', 'film-facts', 'debrief-stage', 'page-sections' ) as $file ) {
	require dirname( __DIR__ ) . "/inc/{$file}.php";
}
