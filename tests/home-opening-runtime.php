<?php
/**
 * The opening of Home (inc/home-opening.php): where a story keeps the position
 * of its image, what counts as a choice, and what the editor can save.
 *
 * Run: php tests/home-opening-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_meta']    = array();
$GLOBALS['t_mods']    = array();
$GLOBALS['t_filters'] = array();
$GLOBALS['t_allowed'] = true;

function __( $text ) { return $text; }
function add_filter( $hook, $callback ) { $GLOBALS['t_filters'][ $hook ][] = $callback; }
function add_action( $hook, $callback ) { add_filter( $hook, $callback ); }
function do_action() {}
function apply_filters( $hook, $value, ...$rest ) {
	foreach ( $GLOBALS['t_filters'][ $hook ] ?? array() as $callback ) {
		$value = $callback( $value, ...$rest );
	}
	return $value;
}
function absint( $value ) { return abs( (int) $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function get_post_meta( $id, $key ) { return $GLOBALS['t_meta'][ $id ][ $key ] ?? ''; }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['t_meta'][ $id ][ $key ] ); }
function update_post_meta( $id, $key, $value ) { $GLOBALS['t_meta'][ $id ][ $key ] = $value; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['t_meta'][ $id ][ $key ] ); }
function get_theme_mod( $key, $default ) { return $GLOBALS['t_mods'][ $key ] ?? $default; }
function set_theme_mod( $key, $value ) { $GLOBALS['t_mods'][ $key ] = $value; }
function get_post( $id ) { return $id < 900 ? (object) array( 'ID' => $id ) : null; }
function current_user_can() { return $GLOBALS['t_allowed']; }
function clean_post_cache() {}
function get_option() { return 4; }
function is_front_page() { return true; }
function lunara_get_home_front_door_lead() { return array( 'post_id' => 7, 'title' => 'Gran Torino' ); }
function lunara_home_front_door_lead_image() { return '<img class="lead" src="https://example.test/crop.jpg?a=1&#038;b=2">'; }

require dirname( __DIR__ ) . '/inc/image-framing.php';
require dirname( __DIR__ ) . '/inc/home-opening.php';

$checks = 0;
$same   = static function ( $expected, $actual, string $message ) use ( &$checks ) {
	++$checks;
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\n" . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
};
$css    = static function () {
	ob_start();
	lunara_home_opening_css();
	return (string) ob_get_clean();
};

// What counts as a choice.
$same( null, lunara_home_opening_chosen_focus( 7 ), 'A story that nobody placed has no choice.' );
$GLOBALS['t_meta'][7] = array( '_lunara_focal_x' => 50, '_lunara_focal_y' => 30 );
$same( null, lunara_home_opening_chosen_focus( 7 ), 'The untouched default that each save of a review stores is not a choice.' );
$GLOBALS['t_meta'][7]['_lunara_focal_y'] = 62;
$same( array( 'x' => 50, 'y' => 62 ), lunara_home_opening_chosen_focus( 7 ), 'A position from the Studio is a choice.' );
$GLOBALS['t_meta'][7] = array( '_lunara_image_framing_slots' => array( 'hero_banner' => array( 'focal_x' => 50, 'focal_y' => 30 ) ) );
$same( array( 'x' => 50, 'y' => 30 ), lunara_home_opening_chosen_focus( 7 ), 'The same numbers count when someone placed the hero itself.' );

// Save from the editor: only the hero's position changes.
$GLOBALS['t_meta'][7] = array(
	'_lunara_image_framing_slots' => array(
		'card'        => array( 'focal_x' => 10, 'focal_y' => 20 ),
		'hero_banner' => array( 'zoom' => 120, 'crop_url' => 'https://example.test/crop.jpg' ),
	),
);
$write = static fn( $value ) => apply_filters( 'rest_pre_update_setting', false, 'lunara_home_opening', $value, array() );
$read  = static fn() => apply_filters( 'rest_pre_get_setting', null, 'lunara_home_opening', array() );
$value = $read();
$same( 'https://example.test/crop.jpg?a=1&b=2', $value['focus']['image'], 'The editor gets the picture that Home shows.' );
$value['focus']     = array_merge( $value['focus'], array( 'x' => 64.6, 'y' => 180, 'chosen' => true ) );
$value['hero_gap']  = 30;
$value['hero_height'] = 4000;
$same( true, $write( $value ), 'The site entity hands the group over.' );
$same(
	array(
		'card'        => array( 'focal_x' => 10, 'focal_y' => 20 ),
		'hero_banner' => array( 'zoom' => 120, 'crop_url' => 'https://example.test/crop.jpg', 'focal_x' => 65, 'focal_y' => 100 ),
	),
	$GLOBALS['t_meta'][7]['_lunara_image_framing_slots'],
	'The position goes to the story, and its crop and its other placements stay.'
);
$same( 30, $read()['hero_gap'], 'A size is saved.' );
$same( 95, $read()['hero_height'], 'A size stays inside its range.' );
$same( true, false !== strpos( $css(), '--lunara-hero-gap:30px' ) && false !== strpos( $css(), '--lunara-hero-focus:65% 100%' ), 'Home prints the saved values.' );

// Back to the default.
$value                    = $read();
$value['focus']['chosen'] = false;
$write( $value );
$same( array( 'zoom' => 120, 'crop_url' => 'https://example.test/crop.jpg' ), $GLOBALS['t_meta'][7]['_lunara_image_framing_slots']['hero_banner'], 'The default takes the position away and nothing else.' );
$same( false, $read()['focus']['chosen'], 'The story uses the default again.' );

// Who may, and what else passes.
$GLOBALS['t_allowed'] = false;
$same( false, lunara_home_opening_save_focus( 7, array( 'x' => 1, 'y' => 1 ) ), 'A person who may not edit the story cannot place its image.' );
$GLOBALS['t_allowed'] = true;
$same( false, lunara_home_opening_save_focus( 901, array( 'x' => 1, 'y' => 1 ) ), 'A story that is gone takes nothing.' );
$same( false, apply_filters( 'rest_pre_update_setting', false, 'blogname', 'x', array() ), 'Other settings pass.' );

// The Customizer's text for a position.
$same( '7:65,12', lunara_home_opening_focus_text( '7:65,12' ), 'A position.' );
$same( '7:', lunara_home_opening_focus_text( '7:' ), 'The default.' );
$same( '', lunara_home_opening_focus_text( '7:165,12;x' ), 'Anything else is dropped.' );
$same( array( 7, array( 'x' => 65, 'y' => 12 ) ), lunara_home_opening_parse_focus( '7:65,12' ), 'The text reads back.' );
$same( array( 7, null ), lunara_home_opening_parse_focus( '7:' ), 'So does the default.' );

echo "Home opening: {$checks} checks passed.\n";
