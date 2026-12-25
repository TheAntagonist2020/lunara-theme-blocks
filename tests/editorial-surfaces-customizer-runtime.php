<?php
/**
 * Behavior tests for Theme 3.4.4 Editorial Paper, UI Typography & Per-Lane
 * Surface Customizer controls.
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

$GLOBALS['mock_mods'] = array();
function __( $text, $domain = 'default' ) { return $text; }
function get_theme_mod( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['mock_mods'] ) ? $GLOBALS['mock_mods'][ $name ] : $default;
}
function sanitize_hex_color( $color ) {
	return preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $color ) ? strtolower( (string) $color ) : '';
}
function add_action( $hook, $cb, $prio = 10 ) {}
function add_filter( $hook, $cb, $prio = 10 ) {}
function is_front_page() { return true; }
function is_home() { return true; }
function is_admin() { return false; }

class MockCustomize {
	public $sections = array();
	public $settings = array();
	public $controls = array();
	public function add_section( $id, $args ) { $this->sections[ $id ] = $args; }
	public function add_setting( $id, $args ) { $this->settings[ $id ] = $args; }
	public function add_control( $id_or_obj, $args = array() ) {
		$id = is_object( $id_or_obj ) ? $id_or_obj->id : $id_or_obj;
		$this->controls[ $id ] = is_object( $id_or_obj ) ? $id_or_obj->args : $args;
	}
}
class WP_Customize_Color_Control {
	public $id;
	public $args;
	public function __construct( $mgr, $id, $args ) { $this->id = $id; $this->args = $args; }
}

require_once dirname( __DIR__ ) . '/inc/editorial-surfaces-customizer.php';

$checks = 0;
function ok( $cond, $msg ) {
	$GLOBALS['checks']++;
	if ( ! $cond ) {
		throw new RuntimeException( 'FAIL: ' . $msg );
	}
}

$customizer = new MockCustomize();
lunara_register_editorial_surface_customizer( $customizer );
ok( isset( $customizer->sections['lunara_editorial_surface_options'] ), 'Customizer section registered' );
ok( isset( $customizer->settings['lunara_ivory_paper_color'] ), 'Ivory paper picker registered' );
ok( isset( $customizer->settings['lunara_ivory_ink_color'] ), 'Ivory ink picker registered' );
ok( isset( $customizer->settings['lunara_ivory_gold_color'] ), 'Ivory gold picker registered' );
ok( isset( $customizer->settings['lunara_ui_font_family'] ), 'UI font picker registered' );
ok( count( lunara_editorial_surface_lanes() ) === 7, 'All 7 active homepage lane toggles registered' );

// Defaults produce expected CSS vars without redundant lane overrides
$default_css = lunara_build_editorial_surface_css();
ok( str_contains( $default_css, '--lunara-ivory-paper:#f3ede2' ), 'Default ivory paper variable emitted' );
ok( str_contains( $default_css, '--lunara-font-ui:"Inter"' ), 'Default Inter UI font emitted' );
ok( ! str_contains( $default_css, 'lunara-home-slot-dispatch' ), 'No redundant override when lane matches default' );

// Custom values sanitize and emit dynamic lane overrides
$GLOBALS['mock_mods'] = array(
	'lunara_ivory_paper_color'     => '#ebe4d6',
	'lunara_ivory_ink_color'       => '#101418',
	'lunara_ivory_gold_color'      => '#6e561e',
	'lunara_ui_font_family'        => 'system',
	'lunara_home_surface_latest_reviews'    => 'dark',
	'lunara_home_surface_journal_headlines' => 'ivory',
	'lunara_home_surface_ledger'            => 'ivory',
);
$custom_css = lunara_build_editorial_surface_css();
ok( str_contains( $custom_css, '--lunara-ivory-paper:#ebe4d6' ), 'Custom ivory paper variable applied' );
ok( str_contains( $custom_css, '--lunara-ivory-ink:#101418' ), 'Custom ivory ink variable applied' );
ok( str_contains( $custom_css, '--lunara-ivory-gold:#6e561e' ), 'Custom ivory gold variable applied' );
ok( str_contains( $custom_css, '-apple-system' ), 'System Sans UI font stack applied' );
ok( str_contains( $custom_css, '.lunara-home-slot-latest-reviews.is-home-panel{background:#0a1520' ), 'Latest Reviews switches to dark and clears border-image when toggled' );
ok( str_contains( $custom_css, '.lunara-home-slot-ledger.is-home-panel{background:var(--lunara-ivory-paper)' ), 'Ledger switches to ivory and clears border-image when toggled' );
ok( isset( $customizer->settings['lunara_ivory_muted_color'] ), 'Ivory muted text picker registered' );
ok( isset( $customizer->settings['lunara_dark_text_color'] ), 'Dark primary text picker registered' );
ok( isset( $customizer->settings['lunara_dark_muted_color'] ), 'Dark muted text picker registered' );

$classes = lunara_editorial_surface_body_classes( array() );
ok( in_array( 'lunara-lane-latest-reviews-dark', $classes, true ), 'Body class reflects dark reviews lane' );
ok( in_array( 'lunara-lane-ledger-ivory', $classes, true ), 'Body class reflects ivory ledger lane' );

// Invalid values fall back safely
ok( lunara_sanitize_editorial_surface( 'purple' ) === 'dark', 'Invalid surface falls back safely' );
ok( lunara_sanitize_editorial_ui_font( 'comic-sans' ) === 'inter', 'Invalid font falls back to inter' );

// The headlines of the Journal are dark until paper is chosen for them. A ground that was saved for the cards before them does not count.
$journal              = '.lunara-home-slot-dispatch.is-home-panel{background:var(--lunara-ivory-paper)';
$GLOBALS['mock_mods'] = array( 'lunara_home_surface_dispatch' => 'ivory' );
ok( ! str_contains( lunara_build_editorial_surface_css(), 'lunara-home-slot-dispatch' ), 'The headlines stay dark after the ground of the old cards was saved' );
ok( in_array( 'lunara-lane-dispatch-dark', lunara_editorial_surface_body_classes( array() ), true ), 'And the page says so' );
ok( str_contains( $custom_css, $journal ), 'With paper chosen, they stand on paper' );
ok( isset( $customizer->settings['lunara_home_surface_journal_headlines'] ) && ! isset( $customizer->settings['lunara_home_surface_dispatch'] ), 'The Customizer has the one setting that counts' );

// The posters of The Running Order stand on paper; the Review Wall that replaces them is dark until paper is chosen for it.
$GLOBALS['mock_mods'] = array();
$featured             = 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-featured';
ok( 'ivory' === lunara_editorial_surface_lanes()['featured']['default'], 'Without the Wall, the posters stand on paper' );
eval( 'function lunara_review_wall_state() { return array( "count" => 269 ); }' );
ok( in_array( 'lunara-lane-featured-dark', lunara_editorial_surface_body_classes( array() ), true ), 'With the Wall, its lane is dark' );
ok( ! str_contains( lunara_build_editorial_surface_css(), $featured ), 'The Wall needs no rule to be dark' );
$GLOBALS['mock_mods']['lunara_home_surface_featured'] = 'ivory';
preg_match( '/' . preg_quote( $featured, '/' ) . '\.is-home-panel\{([^}]+)\}/', lunara_build_editorial_surface_css(), $paper );
preg_match( '/' . preg_quote( str_replace( 'featured', 'dispatch', $featured ), '/' ) . '\.is-home-panel\{([^}]+)\}/', $custom_css, $page );
foreach ( array( 'bg' => 'paper', 'heading' => 'ink', 'body' => 'muted', 'accent' => 'gold' ) as $canvas => $ivory ) {
	ok( str_contains( $page[1] ?? '', "--lunara-canvas-{$canvas}:var(--lunara-ivory-{$ivory})" ), "On paper, the headlines take their {$canvas} colour from the ivory settings" );
	ok( str_contains( $paper[1] ?? '', "--lunara-canvas-{$canvas}:var(--lunara-ivory-{$ivory})" ), "On paper, the Wall takes its {$canvas} colour from the ivory settings" );
}

echo "Editorial surfaces customizer runtime passed: {$checks} checks.\n";
