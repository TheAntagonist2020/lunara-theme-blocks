<?php
/**
 * Behavior tests for Lunara Film Studio Granular Live Customizer (4.4.0).
 *
 * @package Lunara_Film
 */

define( 'ABSPATH', __DIR__ . '/' );

$lunara_test_mods = array();

function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_theme_mod( $key, $default = false ) {
	global $lunara_test_mods;
	return array_key_exists( $key, $lunara_test_mods ) ? $lunara_test_mods[ $key ] : $default;
}
function assert_gc( $cond, $msg ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/inc/granular-customizer.php';

// 1. Default unmodified state emits ZERO CSS for visitors (zero bloat).
assert_gc( false === lunara_granular_has_overrides(), 'Default state has no overrides.' );
assert_gc( '' === lunara_build_granular_customizer_css( false ), 'Default state emits empty CSS for visitors.' );

// 2. Preview mode emits full :root token map.
$preview_css = lunara_build_granular_customizer_css( true );
assert_gc( false !== strpos( $preview_css, '--lf-header-height:74px' ), 'Preview includes header height.' );
assert_gc( false !== strpos( $preview_css, '--lf-logo-size:38px' ), 'Preview includes logo size.' );
assert_gc( false !== strpos( $preview_css, '--lf-social-icon-size:20px' ), 'Preview includes social icon size.' );
assert_gc( false !== strpos( $preview_css, '--lf-content-max-width:1180px' ), 'Preview includes content max-width.' );

// 3. Sanitization clamps ranges and blocks invalid input.
assert_gc( 13 === lunara_granular_sanitize_setting( 'lunara_nav_font_size', 9 ), 'Nav font size enforces 13px floor.' );
assert_gc( 13 === lunara_granular_sanitize_setting( 'lunara_ui_font_size', 8 ), 'UI font size enforces 13px floor.' );
assert_gc( 1360 === lunara_granular_sanitize_setting( 'lunara_content_max_width', 9999 ), 'Content width clamped at 1360px.' );
assert_gc( 680 === lunara_granular_sanitize_setting( 'lunara_content_max_width', 120 ), 'Content width clamped at 680px.' );
assert_gc( '#c9a961' === lunara_granular_sanitize_setting( 'lunara_border_hairline_color', 'javascript:alert(1)' ), 'Invalid hex falls back safely.' );
assert_gc( 'standard' === lunara_granular_sanitize_setting( 'lunara_page_structure', 'chaos' ), 'Invalid structure falls back to standard.' );
assert_gc( 'face-safe' === lunara_granular_sanitize_setting( 'lunara_image_focal_preset', 'upside-down' ), 'Invalid focal preset falls back to face-safe.' );

// 4. Customized values emit ONLY changed CSS variables for visitors.
$lunara_test_mods = array(
	'lunara_header_height'     => 88,
	'lunara_logo_size'         => 46,
	'lunara_body_size'         => 20,
	'lunara_social_icon_color' => '#e0c481',
	'lunara_social_font_family' => 'tiempos-text',
);
assert_gc( true === lunara_granular_has_overrides(), 'Modified mods trigger has_overrides.' );
$visitor_css = lunara_build_granular_customizer_css( false );
assert_gc( false !== strpos( $visitor_css, '--lf-header-height:88px' ), 'Changed header height emitted.' );
assert_gc( false !== strpos( $visitor_css, '--lf-logo-size:46px' ), 'Changed logo size emitted.' );
assert_gc( false !== strpos( $visitor_css, '--lf-body-size:20px' ), 'Changed body size emitted.' );
assert_gc( false !== strpos( $visitor_css, '--lf-social-color:#e0c481' ), 'Changed social color emitted.' );
assert_gc( false !== strpos( $visitor_css, '--lf-social-font:"Tiempos Text", Georgia, serif' ), 'Changed social font emitted.' );
assert_gc( false === strpos( $visitor_css, '--lf-hero-height:' ), 'Unchanged hero height omitted for visitors.' );

// 5. Global header logo mode & always-show toggle sanitize cleanly.
assert_gc( 'uploaded' === lunara_granular_sanitize_setting( 'lunara_header_logo_mode', 'uploaded' ), 'Uploaded logo mode accepted.' );
assert_gc( 'aperture' === lunara_granular_sanitize_setting( 'lunara_header_logo_mode', 'invalid-mode' ), 'Invalid logo mode falls back to aperture.' );
assert_gc( true === lunara_granular_sanitize_setting( 'lunara_header_show_logo_on_home', 1 ), 'Always-show logo casts to bool true.' );
assert_gc( false === lunara_granular_sanitize_setting( 'lunara_header_show_logo_on_home', 0 ), 'Always-show logo casts to bool false.' );
assert_gc( true === lunara_granular_sanitize_setting( 'lunara_show_pillar_desk', 1 ), 'Pillar Desk toggle casts to bool true.' );
assert_gc( false === lunara_granular_sanitize_setting( 'lunara_show_pillar_desk', 0 ), 'Pillar Desk toggle casts to bool false.' );
assert_gc( false === lunara_granular_sanitize_setting( 'lunara_show_reading_progress', 0 ), 'Reading progress toggle casts to bool false.' );
assert_gc( true === lunara_granular_sanitize_setting( 'lunara_show_reading_progress', 1 ), 'Reading progress toggle casts to bool true.' );
assert_gc( 'center' === lunara_granular_sanitize_setting( 'lunara_article_column_align', 'center' ), 'Center alignment accepted.' );
assert_gc( 'right' === lunara_granular_sanitize_setting( 'lunara_article_column_align', 'right' ), 'Right alignment accepted.' );
assert_gc( 'left' === lunara_granular_sanitize_setting( 'lunara_article_column_align', 'diagonal' ), 'Invalid alignment falls back to left.' );

echo "PASS: granular-customizer-runtime (all checks passed)\n";
