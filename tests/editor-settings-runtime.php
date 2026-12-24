<?php
/**
 * The design settings in the editors (inc/editor-settings.php): what the
 * sidebar offers, what a save stores, what a draft shows, and what the
 * Customizer keeps.
 *
 * Run: php tests/editor-settings-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'WPINC', 'no-such-folder' );

$GLOBALS['t_mods']       = array();
$GLOBALS['t_filters']    = array();
$GLOBALS['t_transients'] = array();
$GLOBALS['t_routes']     = array();
$GLOBALS['t_allowed']    = true;

function __( $text ) { return $text; }
function add_filter( $hook, $callback ) { $GLOBALS['t_filters'][ $hook ][] = $callback; }
function add_action( $hook, $callback ) { add_filter( $hook, $callback ); }
function apply_filters( $hook, $value, ...$rest ) {
	foreach ( $GLOBALS['t_filters'][ $hook ] ?? array() as $callback ) {
		$value = $callback( $value, ...$rest );
	}
	return $value;
}
function get_theme_mod( $key, $default = false ) { return apply_filters( 'theme_mod_' . $key, $GLOBALS['t_mods'][ $key ] ?? $default ); }
function set_theme_mod( $key, $value ) { $GLOBALS['t_mods'][ $key ] = $value; }
function remove_theme_mod( $key ) { unset( $GLOBALS['t_mods'][ $key ] ); }
function rest_sanitize_boolean( $value ) { return in_array( $value, array( 'false', '0', '' ), true ) ? false : (bool) $value; }
function wp_validate_boolean( $value ) { return rest_sanitize_boolean( $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( (string) $value ); }
function sanitize_hex_color( $value ) { return preg_match( '/^#[0-9a-f]{6}$/i', (string) $value ) ? $value : null; }
function is_wp_error() { return false; }
function absint( $value ) { return abs( (int) $value ); }
function get_option() { return 0; }
function wp_unslash( $value ) { return $value; }
function current_user_can() { return $GLOBALS['t_allowed']; }
function register_rest_route( $space, $route, $args ) { $GLOBALS['t_routes'][ $route ] = $args; }
function wp_generate_password( $length ) { return str_repeat( 'k', $length ); }
function set_transient( $key, $value ) { $GLOBALS['t_transients'][ $key ] = $value; }
function get_transient( $key ) { return $GLOBALS['t_transients'][ $key ] ?? false; }

/** A control object, as WordPress builds one for a color. */
class T_Color_Control {
	public $type = 'color';
	public $label = 'Background';
	public $description = '';
	public $choices = array();
	public $input_attrs = array();
	public $id;
	public function __construct( $manager, $id ) {
		$this->id = $manager->get_setting( $id )->id;
	}
}

/** The part of the theme's own description that this test needs. */
function lunara_customize_register( $customizer ) {
	$customizer->add_panel( 'panel', array() );
	$customizer->add_section( 'section', array() );
	$add = static function ( $id, $default, $sanitize, $control ) use ( $customizer ) {
		$customizer->add_setting( $id, array( 'default' => $default, 'sanitize_callback' => $sanitize ) );
		$customizer->add_control( $id, $control );
	};
	$add( 'lunara_reviews_archive_title', 'Reviews', 'sanitize_text_field', array( 'type' => 'text', 'label' => 'Title' ) );
	$add( 'lunara_header_logo_mode', 'aperture', 'sanitize_text_field', array( 'type' => 'select', 'choices' => array( 'aperture' => 'A', 'uploaded' => 'U' ) ) );
	$add( 'lunara_logo_size', 40, 'absint', array( 'type' => 'range', 'input_attrs' => array( 'min' => 24, 'max' => 72, 'step' => 1 ) ) );
	$add( 'lunara_headline_line_height', 1.1, null, array( 'type' => 'range', 'input_attrs' => array( 'min' => 1, 'max' => 1.45, 'step' => 0.05 ) ) );
	$add( 'lunara_show_pillar_desk', true, 'wp_validate_boolean', array( 'type' => 'checkbox' ) );
	$add( 'lunara_spotlight_post_id', 0, 'absint', array( 'type' => 'number' ) );
	$add( 'lunara_dropdown_width', 220, 'absint', array( 'type' => 'range' ) );
	$add( 'lunara_oscars_note', '', 'sanitize_text_field', array( 'type' => 'text' ) );
	$customizer->add_setting( 'lunara_bg_primary', array( 'default' => '#0a1520', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$customizer->add_control( new T_Color_Control( $customizer, 'lunara_bg_primary' ) );
}

/** The stories have a test of their own (editor-stories-runtime.php). */
function lunara_editor_stories_changes( $values ) { return $values; }
function lunara_editor_stories_preview( $changes ) { $GLOBALS['t_stories'] = $changes; }

require dirname( __DIR__ ) . '/inc/editor-settings.php';

$checks = 0;
$same   = static function ( $expected, $actual, string $message ) use ( &$checks ) {
	++$checks;
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\n" . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
};
$write  = static function ( array $values ) {
	return apply_filters( 'rest_pre_update_setting', false, 'lunara_design', $values, array() );
};

// What the sidebar offers.
$fields = lunara_editor_settings_fields();
$same( 'color', $fields['lunara_bg_primary']['type'], 'A control object is read like any other control.' );
$same( 72.0, $fields['lunara_logo_size']['max'], 'A range keeps its limits.' );
$same( false, isset( $fields['lunara_dropdown_width'] ), 'A setting that changes no page is not offered.' );
$values = apply_filters( 'rest_pre_get_setting', null, 'lunara_design' );
$same( array( 'Reviews', 40, true ), array( $values['lunara_reviews_archive_title'], $values['lunara_logo_size'], $values['lunara_show_pillar_desk'] ), 'With nothing stored, the editor shows the defaults.' );
$same( null, apply_filters( 'rest_pre_get_setting', null, 'blogname' ), 'Other settings pass.' );

$types = lunara_editor_settings_schema();
$same( array( 'number', 'boolean', 'string' ), array( $types['lunara_logo_size']['type'], $types['lunara_show_pillar_desk']['type'], $types['lunara_header_logo_mode']['type'] ), 'Each value has one type: a 1 is a number, not "yes".' );

// What a save stores.
$write( $values );
$same( array(), $GLOBALS['t_mods'], 'Unchanged values store nothing.' );
$write( array_merge( $values, array( 'lunara_logo_size' => 500, 'lunara_headline_line_height' => 1.25, 'lunara_show_pillar_desk' => false, 'lunara_reviews_archive_title' => '<b>All reviews</b>' ) ) );
$same( 72, $GLOBALS['t_mods']['lunara_logo_size'], 'A number stays in its range.' );
$same( 1.25, $GLOBALS['t_mods']['lunara_headline_line_height'], 'A decimal stays a decimal.' );
$same( false, $GLOBALS['t_mods']['lunara_show_pillar_desk'], 'Off is stored.' );
$same( 'All reviews', $GLOBALS['t_mods']['lunara_reviews_archive_title'], 'Words pass the sanitizer of their setting.' );
$write( array( 'lunara_bg_primary' => 'red;}', 'lunara_header_logo_mode' => 'other', 'siteurl' => 'x', 'lunara_dropdown_width' => 300 ) );
$same( array( 'lunara_headline_line_height', 'lunara_logo_size', 'lunara_reviews_archive_title', 'lunara_show_pillar_desk' ), ( static function () {
	$keys = array_keys( $GLOBALS['t_mods'] );
	sort( $keys );
	return $keys;
} )(), 'A wrong color, an unknown choice and an unknown name store nothing.' );
$write( array( 'lunara_logo_size' => 40 ) );
$same( false, isset( $GLOBALS['t_mods']['lunara_logo_size'] ), 'The default leaves no stored value behind.' );
$same( 'All reviews', $GLOBALS['t_mods']['lunara_reviews_archive_title'], 'Values that are not sent stay.' );

// A draft.
lunara_editor_settings_register_draft_route();
$route = $GLOBALS['t_routes']['/design-draft'];
$GLOBALS['t_allowed'] = false;
$same( false, $route['permission_callback'](), 'A visitor cannot make a draft.' );
$GLOBALS['t_allowed'] = true;
$answer = $route['callback']( array( 'values' => array( 'lunara_logo_size' => 60, 'lunara_spotlight_post_id' => 9 ), 'stories' => array() ) );
$same( array( 'values' => array( 'lunara_logo_size' => 60 ), 'stories' => array() ), get_transient( 'lunara_design_draft_' . $answer['key'] ), 'A draft holds the changes, without the choice of stories.' );
$same( false, isset( $GLOBALS['t_mods']['lunara_logo_size'] ), 'A draft saves nothing.' );
$same( '', $route['callback']( array( 'values' => array( 'lunara_logo_size' => 40 ), 'stories' => array() ) )['key'], 'No change, no draft.' );
foreach ( array( array( 'k' ), '../x', str_repeat( 'z', 32 ) ) as $wrong ) {
	$_GET['lunara-design'] = $wrong;
	lunara_editor_settings_apply_draft();
	$same( 40, get_theme_mod( 'lunara_logo_size', 40 ), 'A wrong key shows the site as it is.' );
}
$_GET['lunara-design'] = $answer['key'];
lunara_editor_settings_apply_draft();
$same( 60, get_theme_mod( 'lunara_logo_size', 40 ), 'The key dresses the page in the draft.' );
$answer = $route['callback']( array( 'values' => array(), 'stories' => array( 'hero' => array( 'mode' => 'manual' ) ) ) );
$_GET['lunara-design'] = $answer['key'];
lunara_editor_settings_apply_draft();
$same( array( 'hero' => array( 'mode' => 'manual' ) ), $GLOBALS['t_stories'], 'A draft can hold a choice of stories alone.' );

// The Customizer.
$customizer = new Lunara_Editor_Settings_Recorder();
lunara_customize_register( $customizer );
$customizer->add_control( 'blogname', array() );
lunara_editor_settings_retire_customizer( $customizer );
$same( array( 'lunara_header_logo_mode', 'lunara_logo_size', 'lunara_headline_line_height', 'lunara_oscars_note', 'lunara_bg_primary', 'blogname' ), array_keys( $customizer->controls ), 'The global settings, the Oscars tools and WordPress keep their controls.' );

echo "Editor settings: {$checks} checks passed.\n";
