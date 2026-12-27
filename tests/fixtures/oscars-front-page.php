<?php
/**
 * The real /oscars/ template with a small ledger, for the front page tests.
 *
 *     php tests/fixtures/oscars-front-page.php '{"live":true,"query":{"view":"table"}}'
 *
 * page-oscars.php, the Portal Studio, the board, the poster sizes, the records of
 * the day and the live composer are the shipped files. WordPress, the ledger data
 * and what the plugin offers are stand-ins. Options:
 *   live     the plugin offers the live views (false: an older plugin)
 *   counts   it also offers its records and the number of official nominations
 *   day      the day of the year, from 0
 *   empty    the plugin offers them, but its ledger has no rows
 *   ballot   readers can have a ballot (true: the season is open)
 *   options  saved options, mods saved theme mods, query the address
 */

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/' );
$lunara_case = json_decode( $argv[1] ?? '{}', true );
$lunara_case = array_merge( array( 'live' => true, 'counts' => true, 'day' => 0, 'empty' => false, 'ballot' => false, 'options' => array(), 'mods' => array(), 'query' => array() ), is_array( $lunara_case ) ? $lunara_case : array() );
$_GET        = $lunara_case['query'];

// WordPress.
class WP_Error {
	private $error;
	public function __construct( $code = '', $message = '', $data = null ) { $this->error = array( $code, $message, $data ); }
	public function get_error_code() { return $this->error[0]; }
	public function get_error_message() { return $this->error[1]; }
	public function get_error_data() { return $this->error[2]; }
}
class WP_Post { public $ID; public function __construct( $id ) { $this->ID = (int) $id; } }
class WP_Query { public $posts = array(); public function __construct( $posts = array() ) { $this->posts = $posts; } public function have_posts() { return false; } }
class WP_Block_Type_Registry { public static function get_instance() { return new self(); } public function is_registered( $name ) { return true; } }
function add_action() {}
function add_filter() {}
function do_action() {}
function apply_filters( $hook, $value ) { return $value; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_page() { return true; }
function is_page_template() { return true; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_header() {}
function get_footer() {}
function the_post() {}
function wp_reset_postdata() {}
function get_option( $key, $default = false ) { global $lunara_case; return $lunara_case['options'][ $key ] ?? $default; }
function get_theme_mod( $key, $default = false ) { global $lunara_case; return $lunara_case['mods'][ $key ] ?? $default; }
function get_post_field() { return '2026-12-01 00:00:00'; }
// The board keeps its pictures in a transient: every pick has one.
function get_transient( $key ) { return 0 === strpos( $key, 'lunara_oscars_board_art_' ) ? array_fill( 1, 14, array( 'src' => 'https://example.test/board.jpg', 'kind' => 'poster' ) ) : false; }
function lunara_image_cdn_crop_srcset( $url ) { return array( 'src' => $url, 'srcset' => $url . ' 352w, ' . $url . '?w=512 512w' ); }
function wp_next_scheduled() { return true; }
function wp_date( $format ) { return 'z' === $format ? (string) $GLOBALS['lunara_case']['day'] : gmdate( $format ); }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function wp_unslash( $value ) { return $value; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return sanitize_text_field( $value ); }
function wp_http_validate_url( $url ) { return $url; }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function absint( $value ) { return abs( (int) $value ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return str_replace( '&', '&#038;', (string) $value ); }
function esc_url_raw( $value ) { return (string) $value; }
function __( $value ) { return $value; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html__( $value ) { return esc_html( $value ); }
function esc_attr__( $value ) { return esc_attr( $value ); }
function esc_html_e( $value ) { echo esc_html( $value ); }
function esc_attr_e( $value ) { echo esc_attr( $value ); }
function number_format_i18n( $value ) { return number_format( (float) $value ); }
function untrailingslashit( $value ) { return rtrim( (string) $value, '/' ); }
function remove_query_arg( $key, $url ) { return preg_replace( '/([?&])' . preg_quote( $key, '/' ) . '=[^&#]*/', '', (string) $url ); }
function add_query_arg( $key, $value, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value; }
function wp_get_theme() { return new class() { public function get() { return 'test'; } }; }
function current_user_can() { return false; }
function get_current_user_id() { return 0; }
function get_the_title( $id = 0 ) { return 'Pick ' . $id; }
function get_the_terms( $id ) { return array( (object) array( 'name' => 'Best ' . chr( 64 + $id ) ) ); }
function get_post_meta( $id, $key ) {
	$meta = array( '_lunara_pick_film' => 'Film ' . $id, '_lunara_pick_status' => $id % 3 ? 'contender' : 'watchlist', '_lunara_pick_ceremony_year' => 2027 );
	return $meta[ $key ] ?? '';
}
function do_blocks() {
	return '<div class="aat-container aat-database-landing-shell"><p>The research block.</p></div>';
}

// A small ledger behind the theme's own readers.
function lunara_test_poster( $title ) {
	return '<img src="https://example.test/p-200.jpg" srcset="https://example.test/p-200.jpg 200w, https://example.test/p-780.jpg 780w" sizes="auto, (max-width: 820px) 180px, 340px" alt="' . esc_attr( $title ) . '" loading="lazy" width="200" height="300" />';
}
function lunara_test_winners( $count, $prefix ) {
	$cards = array();
	for ( $i = 1; $i <= $count; $i++ ) {
		$cards[] = array( 'canonical_category' => 'C' . $i, 'category_label' => 'Best ' . chr( 64 + $i ), 'name' => $prefix . ' ' . $i, 'film' => 'Film ' . $i, 'film_url' => 'https://example.test/oscars/title/tt' . $i . '/', '_visual' => array( 'poster_html' => lunara_test_poster( $prefix . ' ' . $i ) ) );
	}
	return $cards;
}
function lunara_get_home_oscars_snapshot() {
	$spotlights = array();
	foreach ( array( 'Best Picture', 'Best Director', 'Best Actor', 'Best Actress', 'Best Supporting Actor', 'Best Supporting Actress' ) as $i => $label ) {
		$spotlights[] = array( 'category_label' => $label, 'primary_label' => 'Winner ' . ( $i + 1 ), 'primary_url' => 'https://example.test/oscars/title/tt' . $i . '/', 'winner' => 1, 'year' => '2025', 'visual' => array( 'poster_html' => lunara_test_poster( $label ) ) );
	}
	return array( 'ceremony_label' => '98th Academy Awards', 'year_label' => '2025', 'ceremony_url' => 'https://example.test/oscars/ceremony/98/', 'database_url' => 'https://example.test/oscars/', 'spotlights' => $spotlights, 'winner_map' => array( 'x' => 1 ), 'best_picture' => array( 'film' => 'Film 1', 'film_url' => 'https://example.test/oscars/title/tt1/', 'visual' => array( 'backdrop_url' => 'https://image.tmdb.org/t/p/w780/b.jpg', 'poster_html' => lunara_test_poster( 'Film 1' ) ) ) );
}
function lunara_get_home_database_spotlight() {
	$cards = array();
	for ( $i = 1; $i <= 5; $i++ ) {
		$cards[] = array( 'title' => 'Film ' . $i, 'url' => 'https://example.test/oscars/title/tt' . $i . '/', 'visual' => array( 'poster_html' => lunara_test_poster( 'Film ' . $i ) ) );
	}
	return array( 'cards' => $cards, 'records_total' => 12138, 'categories_total' => 66 );
}
function lunara_build_oscars_ceremony_winner_cards() { return lunara_test_winners( 12, 'Name' ); }
function lunara_get_rotating_oscars_ceremony_showcase() { return array( 'ceremony_label' => '36th Academy Awards', 'year_label' => '1963', 'ceremony_url' => 'https://example.test/oscars/ceremony/36/', 'summary' => 'Best Picture went to Film 1.', 'winner_cards' => lunara_test_winners( 6, 'Rotating' ) ); }
function lunara_render_oscars_winner_media_link( $card ) { return '<a class="lunara-ceremony-winner-media" href="' . esc_url( $card['film_url'] ) . '">' . lunara_oscars_poster_sizes( $card['_visual']['poster_html'], lunara_oscars_poster_sizes_for( 'grid' ) ) . '</a>'; }
function lunara_get_oscar_picks() { return new WP_Query( array_map( static function ( $id ) { return new WP_Post( $id ); }, range( 1, 14 ) ) ); }
function lunara_render_ballot( $args ) { return $GLOBALS['lunara_case']['ballot'] ? '<section class="lunara-ballot"><span id="' . esc_attr( $args['anchor'] ) . '"></span><h2>Your Oscar ballot</h2></section>' : ''; }
function lunara_render_pillar_desk( $current, $slot = '' ) { return '<nav class="lunara-pillar-desk"><a class="lunara-pillar-desk-link" href="/journal/">' . ( '' !== $slot ? lunara_card_still( array( 'film' => 'The newest article' ), $slot ) : '' ) . 'Journal</a><a class="lunara-pillar-desk-link is-current" href="/oscars/">Oscars</a></nav>'; }
// The stills of the ledger (Oscars Ledger 2.15.3), and what draws one (inc/entity-surfaces.php).
function lunara_film_still( $id ) { return $GLOBALS['lunara_case']['live'] && ! $GLOBALS['lunara_case']['empty'] ? array( 'film' => 'Film ' . $id ) : array(); }
function lunara_card_still( $still, $slot ) { return '<span class="lunara-card-still" aria-hidden="true"><img alt="" src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22/%3E" sizes="' . esc_attr( lunara_image_sizes_for( $slot ) ) . '" width="1280" height="720"><span>' . esc_html( $still['film'] ) . '</span></span>'; }
function lunara_render_oscar_fact_of_day() { return '<section class="lunara-frames lunara-frames-day"><h2>Fact of the day</h2></section>'; }

// The plugin's two live blocks (Oscars Ledger 2.12.0).
if ( $lunara_case['live'] ) {
	class AAT_Ledger_Live {
		public static function wall( $args = array() ) {
			return $GLOBALS['lunara_case']['empty'] ? '' : '<section class="llv llv-wall" data-ledger-wall><h1 class="llv-title">' . esc_html( $args['heading'] ?? 'Every Oscar nomination' ) . '</h1></section>';
		}
		public static function doors() {
			return $GLOBALS['lunara_case']['empty'] ? '' : '<section class="llv llv-doors" data-ledger-doors><h2 class="llv-subtitle">Play with 98 years of Oscars</h2></section>';
		}
		public static function enqueue_view() {}
	}
	function lunara_oscars_reader() {
		return new class() {
			public function get_hub_page_stats() { return array( 'total_records' => 12138 ) + ( $GLOBALS['lunara_case']['counts'] ? array( 'total_nominations' => 12056 ) : array() ); }
		};
	}
}

// Its records (Oscars Ledger 2.14.0).
if ( $lunara_case['live'] && $lunara_case['counts'] ) {
	class AAT_Read_API {
		public static function record_facts() {
			$record = static function ( $n ) { return array( 'label' => 'Record ' . $n, 'value' => $n . ' wins', 'context' => 'Film ' . $n . ' & others', 'url' => 'https://example.test/oscars/record-' . $n . '/' ); };
			return $GLOBALS['lunara_case']['empty'] ? array() : array_map( $record, range( 1, 10 ) );
		}
	}
}

// The slot widths and the records of the day, from the files that own them.
foreach ( array( 'inc/setup.php' => array( 'lunara_image_sizes_for', "\n    }\n" ), 'inc/oscars-data.php' => array( 'lunara_get_home_deep_cuts', "\n}\n" ) ) as $lunara_file => list( $lunara_name, $lunara_end ) ) {
	$lunara_source = file_get_contents( ABSPATH . $lunara_file );
	$lunara_start  = strpos( $lunara_source, 'function ' . $lunara_name . '(' );
	eval( substr( $lunara_source, $lunara_start, strpos( $lunara_source, $lunara_end, $lunara_start ) + strlen( $lunara_end ) - $lunara_start ) );
}

require ABSPATH . 'inc/oscars-portal.php';
require ABSPATH . 'inc/oscars-portal-studio.php';
require ABSPATH . 'inc/oscars-hero-preload.php';
require ABSPATH . 'inc/oscars-portal-live.php';
require ABSPATH . 'page-oscars.php';
