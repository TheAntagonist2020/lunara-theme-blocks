<?php
/**
 * The stories of the homepage in the editor (inc/editor-stories.php): what the
 * sidebar reads, what a save hands to the carousels, and what a draft shows.
 *
 * Run: php tests/editor-stories-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_options'] = array();
$GLOBALS['t_filters'] = array();
$GLOBALS['t_saves']   = array();

function __( $text ) { return $text; }
function add_filter( $hook, $callback ) { $GLOBALS['t_filters'][ $hook ][] = $callback; }
function add_action( $hook, $callback ) { add_filter( $hook, $callback ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function get_option( $name, $default = false ) { return $GLOBALS['t_options'][ $name ] ?? $default; }
function get_theme_mod( $name, $default = false ) { return 'lunara_home_dispatch_heading' === $name ? 'Words of the Customizer' : $default; }

require dirname( __DIR__ ) . '/inc/home-carousel-settings.php';
require dirname( __DIR__ ) . '/inc/editor-stories.php';

/** Site Studio's own save has its own tests. */
function lunara_site_studio_carousel_save( $state, $kind ) {
	$GLOBALS['t_saves'][]                                       = $kind;
	$GLOBALS['t_options'][ lunara_home_carousel_option( $kind ) ] = 'hero' === $kind ? array( 'carousel' => $state ) : $state;
}

$checks = 0;
$same   = static function ( $expected, $actual, string $message ) use ( &$checks ) {
	++$checks;
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\n" . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
};
$read   = static function () { return lunara_editor_stories_read( null, 'lunara_home_stories' ); };
$save   = static function ( $values ) {
	$GLOBALS['t_saves'] = array();
	lunara_editor_stories_write( false, 'lunara_home_stories', $values );
	return $GLOBALS['t_saves'];
};

// A site that never used the carousels.
$same( array( 'manual' => false, 'ids' => array(), 'heading' => 'Words of the Customizer' ), $read()['journal'], 'The editor shows the heading that the page prints.' );
$same( false, isset( $read()['reviews'] ), 'Latest Reviews keeps its own fields until its carousel is in use.' );
$same( array(), $save( $read() ), 'Values that did not change use no carousel.' );
$same( array(), $save( array( 'journal' => array( 'manual' => true, 'ids' => array() ) ) ), 'An empty selection does not take the section off the page.' );

$same( array( 'journal' ), $save( array( 'journal' => array( 'manual' => true, 'ids' => array( 7, 5, 7, 0 ) ) ) ), 'Only the carousel that changed is saved.' );
$same( array( 'manual' => true, 'ids' => array( 7, 5 ), 'heading' => 'Words of the Customizer' ), $read()['journal'], 'The order stays, a story stands once, and the heading on the page stays.' );
$same( true, lunara_home_carousel_settings( 'journal' )['adopted'], 'The page uses the choice.' );

// What Site Studio stored with a story.
$GLOBALS['t_options']['lunara_hero_command'] = array( 'carousel' => array( 'adopted' => true, 'mode' => 'manual', 'overlay' => 35, 'slides' => array( array( 'post_id' => 1, 'headline' => 'Own words', 'fit' => 'full' ), array( 'post_id' => 2 ) ) ) );
$save( array( 'hero' => array( 'manual' => true, 'ids' => array( 3, 2, 1 ) ) ) );
$hero = lunara_home_carousel_settings( 'hero' );
$same( array( 3, 2, 1 ), array_column( $hero['slides'], 'post_id' ), 'The new order is stored.' );
$same( array( 'Own words', 'full', 35 ), array( $hero['slides'][2]['headline'], $hero['slides'][2]['fit'], $hero['overlay'] ), 'The words and the framing of a story move with it.' );
$save( array( 'hero' => array( 'manual' => false ) ) );
$same( array( 'manual' => false, 'ids' => array( 3, 2, 1 ), 'heading' => '' ), $read()['hero'], 'The newest stories can come back, and the selection is kept.' );

// Input that no editor sends.
$same( array(), $save( 'x' ), 'Words in place of choices change nothing.' );
$same( array(), $save( array( 'other' => array( 'ids' => array( 1 ) ), 'hero' => 'x' ) ), 'An unknown carousel changes nothing.' );
$save( array( 'journal' => array( 'heading' => '<b>New</b> words' ) ) );
$same( 'New words', $read()['journal']['heading'], 'A heading is plain text.' );
$same( 'kept', lunara_editor_stories_write( 'kept', 'blogname', 'x' ), 'Other settings pass.' );

// A draft.
$stored  = $GLOBALS['t_options'];
$changes = lunara_editor_stories_changes( array( 'journal' => array( 'ids' => array( 9 ) ) ) );
$same( $stored, $GLOBALS['t_options'], 'A draft saves nothing.' );
lunara_editor_stories_preview( $changes );
$same( array( 9 ), array_column( lunara_home_carousel_settings( 'journal' )['slides'], 'post_id' ), 'A draft shows its choice for this request.' );

echo "Editor stories: {$checks} checks passed.\n";
