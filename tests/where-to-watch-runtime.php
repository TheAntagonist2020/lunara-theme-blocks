<?php
/**
 * The Film Dossier prints "Where to Watch" from post meta, with no field plugin.
 *
 * Run: php tests/where-to-watch-runtime.php
 *
 * The real single-movie.php is rendered. The reader comes from the real
 * inc/entity-surfaces.php. Stored rows use the shape already in the database:
 * a row count in where_to_watch and one meta row per value, beside
 * "_name" => "field_..." reference rows. A plain array is read as well. The
 * second half defines Lunara Core's entity meta reader and proves the dossier
 * asks it instead.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

$GLOBALS['wtw_movie_id'] = 1;
$GLOBALS['wtw_loop']     = 0;

function __( $text ) { return $text; }
function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( $url ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function wp_kses_post( $html ) { return (string) $html; }
function absint( $value ) { return abs( (int) $value ); }
function is_wp_error( $value = null ) { return false; }
function maybe_unserialize( $value ) { return $value; }
function get_post_type() { return 'movie'; }
function get_header() {}
function get_footer() {}
function have_posts() { return 0 === $GLOBALS['wtw_loop']++; }
function the_post() {}
function get_the_ID() { return $GLOBALS['wtw_movie_id']; }
function get_the_terms() { return false; }
function has_post_thumbnail() { return false; }
function get_post_thumbnail_id() { return 0; }
function the_title() { echo 'Fixture Film'; }
function get_the_content() { return ''; }
function lunara_entity_still() { return array(); }
function lunara_entity_film_nominee() { return array(); }
function lunara_entity_still_frame() { return ''; }
function lunara_entity_light() { return ''; }

fpf_extract( 'inc/entity-surfaces.php', 'lunara_entity_normalize_where_to_watch_rows' );
fpf_extract( 'inc/entity-surfaces.php', 'lunara_entity_where_to_watch_rows' );

function wtw_render( $movie_id ) {
	$GLOBALS['wtw_movie_id'] = $movie_id;
	$GLOBALS['wtw_loop']     = 0;
	ob_start();
	include dirname( __DIR__ ) . '/single-movie.php';
	return ob_get_clean();
}
function wtw_section( $html ) {
	return preg_match( '#<section class="lunara-entity-section" aria-label="Where to watch">.*?</section>#s', $html, $match ) ? preg_replace( '/>\s+</', '><', $match[0] ) : '';
}

/* ---------------------------------------------------------------------------
 * Lunara Core's reader absent: the theme reads post meta itself.
 * ------------------------------------------------------------------------ */

fpf_check( ! class_exists( 'Lunara_Entity_Meta' ), 'The first half runs without the Core entity meta reader.' );

// Movie 1: three rows in the stored row shape.
$GLOBALS['fpf_meta'][1] = array(
	'release_year'                    => '1975',
	'where_to_watch'                  => '3',
	'_where_to_watch'                 => 'field_lunara_movie_where_to_watch',
	'where_to_watch_0_provider_name'  => 'Criterion Channel',
	'_where_to_watch_0_provider_name' => 'field_lunara_movie_wtw_provider',
	'where_to_watch_0_access_type'    => 'stream',
	'where_to_watch_0_url'            => 'https://criterion.example/jaws?a=1&b=2',
	'where_to_watch_1_provider_name'  => 'Apple TV <Store>',
	'where_to_watch_1_access_type'    => 'rent',
	'where_to_watch_1_url'            => '',
	'where_to_watch_2_provider_name'  => '  ',
	'where_to_watch_2_access_type'    => 'buy',
	'where_to_watch_2_url'            => 'https://nameless.example/',
);

$rows = lunara_entity_where_to_watch_rows( 1 );
fpf_check( 3 === count( $rows ) && array( 'provider_name', 'access_type', 'url' ) === array_keys( $rows[0] ), 'The row shape yields one row per stored index, with the three keys.' );
fpf_check( 'Criterion Channel' === $rows[0]['provider_name'] && 'rent' === $rows[1]['access_type'] && '' === $rows[1]['url'], 'Row values come from the per-row meta keys.' );

$expected  = '<section class="lunara-entity-section" aria-label="Where to watch">';
$expected .= '<p class="lunara-home-section-kicker">Where to Watch</p>';
$expected .= '<div class="lunara-entity-wtw">';
$expected .= '<a class="lunara-entity-wtw-chip" href="https://criterion.example/jaws?a=1&amp;b=2" target="_blank" rel="noopener nofollow">Criterion Channel <em>Stream</em></a>';
$expected .= '<span class="lunara-entity-wtw-chip">Apple TV &lt;Store&gt; <em>Rent</em></span>';
$expected .= '</div></section>';
$section   = wtw_section( wtw_render( 1 ) );
fpf_check( $expected === $section, "The dossier prints a linked chip, a plain chip, and skips a row with no provider.\n--- expected\n" . $expected . "\n--- actual\n" . $section );

// Movie 2: a plain array of rows.
$GLOBALS['fpf_meta'][2] = array(
	'where_to_watch' => array(
		array( 'provider_name' => 'MUBI', 'access_type' => 'stream', 'url' => 'https://mubi.example/film' ),
		array( 'provider_name' => 'Kanopy', 'access_type' => '', 'url' => '' ),
		'not a row',
	),
);
$expected  = '<section class="lunara-entity-section" aria-label="Where to watch">';
$expected .= '<p class="lunara-home-section-kicker">Where to Watch</p>';
$expected .= '<div class="lunara-entity-wtw">';
$expected .= '<a class="lunara-entity-wtw-chip" href="https://mubi.example/film" target="_blank" rel="noopener nofollow">MUBI <em>Stream</em></a>';
$expected .= '<span class="lunara-entity-wtw-chip">Kanopy</span>';
$expected .= '</div></section>';
$section   = wtw_section( wtw_render( 2 ) );
fpf_check( $expected === $section, "The array shape prints the same chips.\n--- expected\n" . $expected . "\n--- actual\n" . $section );

// Movies with nothing to print.
$GLOBALS['fpf_meta'][3] = array( 'release_year' => '1999' );
fpf_check( array() === lunara_entity_where_to_watch_rows( 3 ) && '' === wtw_section( wtw_render( 3 ) ), 'A film with no stored rows prints no section.' );
foreach ( array( '0', '', 'field_lunara_movie_where_to_watch', '-2', array() ) as $bad ) {
	$GLOBALS['fpf_meta'][4] = array( 'where_to_watch' => $bad );
	fpf_check( array() === lunara_entity_where_to_watch_rows( 4 ) && '' === wtw_section( wtw_render( 4 ) ), 'A stored value that is neither rows nor a positive count prints no section: ' . var_export( $bad, true ) );
}
$GLOBALS['fpf_meta'][5] = array( 'where_to_watch' => '9000', 'where_to_watch_0_provider_name' => 'Bounded' );
fpf_check( 50 === count( lunara_entity_where_to_watch_rows( 5 ) ), 'A runaway count is bounded.' );
fpf_check( 1 === substr_count( wtw_section( wtw_render( 5 ) ), 'lunara-entity-wtw-chip' ), 'Only rows that name a provider print a chip.' );
fpf_check( array() === lunara_entity_where_to_watch_rows( 0 ), 'No film ID yields no rows.' );

/* ---------------------------------------------------------------------------
 * Lunara Core's reader present: the dossier asks it.
 * ------------------------------------------------------------------------ */

// Declared inside a function so the class does not exist during the first half.
function wtw_load_core_reader() {
	final class Lunara_Entity_Meta {
		public static $rows  = array();
		public static $calls = array();
		public static function get_rows( $post_id, $name ) {
			self::$calls[] = array( (int) $post_id, (string) $name );
			return isset( self::$rows[ (int) $post_id ] ) ? self::$rows[ (int) $post_id ] : array();
		}
	}
}
wtw_load_core_reader();

Lunara_Entity_Meta::$rows[1] = array( array( 'provider_name' => 'Core Provider', 'access_type' => 'buy', 'url' => 'https://core.example/buy' ) );
$expected  = '<section class="lunara-entity-section" aria-label="Where to watch">';
$expected .= '<p class="lunara-home-section-kicker">Where to Watch</p>';
$expected .= '<div class="lunara-entity-wtw">';
$expected .= '<a class="lunara-entity-wtw-chip" href="https://core.example/buy" target="_blank" rel="noopener nofollow">Core Provider <em>Buy</em></a>';
$expected .= '</div></section>';
$section   = wtw_section( wtw_render( 1 ) );
fpf_check( $expected === $section, "With the Core reader loaded, its rows are printed.\n--- expected\n" . $expected . "\n--- actual\n" . $section );
fpf_check( in_array( array( 1, 'where_to_watch' ), Lunara_Entity_Meta::$calls, true ), 'The Core reader was asked by film ID and field name.' );
fpf_check( '' === wtw_section( wtw_render( 2 ) ), 'When the Core reader returns no rows, no section is printed.' );
Lunara_Entity_Meta::$rows[2] = 'not rows';
fpf_check( '' === wtw_section( wtw_render( 2 ) ), 'A non-list answer from the Core reader prints no section.' );

fpf_summary( 'Where to Watch without a field plugin' );
fpf_rerun_with_traps( __FILE__ );
