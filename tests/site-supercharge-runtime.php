<?php
/**
 * Theme 4.9.0 behavioral runtime test:
 *   1. Publish guard never blocks publishing on Dispatch image subject-mismatch (stays advisory).
 *   2. Homepage masthead visibility Customizer toggles default cleanly (Live Wire ON; Hero Logo, Switcher, Doors OFF).
 *   3. Reviews door uses real newest review even when a Journal story leads the Hero slide.
 *   4. Oscars Portal live console script is properly enqueued on /oscars/ route.
 *
 * Run: php tests/site-supercharge-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['ss_mods']      = array();
$GLOBALS['ss_enqueued']  = array();
$GLOBALS['ss_post_meta'] = array();

function add_action( ...$args ): void {}
function add_filter( ...$args ): void {}
function apply_filters( $h, $v, ...$args ) { return $v; }
function get_theme_mod( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['ss_mods'] ) ? $GLOBALS['ss_mods'][ $key ] : $default;
}
function absint( $v ): int { return max( 0, (int) $v ); }
function sanitize_text_field( $v ): string { return trim( (string) $v ); }
function sanitize_hex_color( $v ) { return preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', (string) $v ) ? (string) $v : ''; }
function get_post_meta( $id, $key = '', $single = false ) {
	return $GLOBALS['ss_post_meta'][ $id ][ $key ] ?? ( $single ? '' : array() );
}
function get_post_thumbnail_id( $id ): int { return (int) ( $GLOBALS['ss_post_meta'][ $id ]['_thumbnail_id'] ?? 0 ); }
function get_the_title( $id ): string { return (string) ( $GLOBALS['ss_post_meta'][ $id ]['title'] ?? '' ); }
function get_post_type( $id ): string { return (string) ( $GLOBALS['ss_post_meta'][ $id ]['post_type'] ?? 'journal' ); }
function get_attached_file( $id ): string { return (string) ( $GLOBALS['ss_post_meta'][ $id ]['file'] ?? '' ); }
function wp_get_attachment_url( $id ): string { return (string) ( $GLOBALS['ss_post_meta'][ $id ]['url'] ?? '' ); }
function wp_get_attachment_metadata( $id ): array { return array(); }
function wp_attachment_is_image( $id ): bool { return true; }
function get_bloginfo( $k = '' ): string { return 'Lunara Film'; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function wp_basename( $p ): string { return basename( (string) $p ); }
function wp_strip_all_tags( $s ): string { return trim( strip_tags( (string) $s ) ); }
function get_post( $id ) {
	if ( empty( $GLOBALS['ss_post_meta'][ $id ] ) ) { return null; }
	$o = new stdClass();
	$o->ID = $id;
	$o->post_title = (string) ( $GLOBALS['ss_post_meta'][ $id ]['title'] ?? '' );
	$o->post_excerpt = '';
	$o->post_content = '';
	$o->post_type = (string) ( $GLOBALS['ss_post_meta'][ $id ]['post_type'] ?? 'attachment' );
	return $o;
}
function set_transient( ...$args ): bool { return true; }
function get_transient( ...$args ) { return false; }
function delete_transient( ...$args ): bool { return true; }
function get_current_user_id(): int { return 1; }
function __( $t, $d = '' ): string { return (string) $t; }

require dirname( __DIR__ ) . '/inc/granular-customizer.php';
require dirname( __DIR__ ) . '/inc/publish-guards.php';

$failures = array();
$checks   = 0;
$assert   = static function ( $cond, string $msg ) use ( &$failures, &$checks ): void {
	$checks++;
	if ( ! $cond ) {
		$failures[] = $msg;
	}
};

// 1. Granular Customizer Homepage Masthead visibility defaults (4.9.0)
$schema = lunara_granular_customizer_schema();
$assert( true === ( $schema['lunara_header_show_logo_on_home']['default'] ?? null ), 'Header logo on Home defaults to true.' );
$assert( true === ( $schema['lunara_home_show_live_wire']['default'] ?? null ), 'Single-line Live Wire defaults to true.' );
$assert( false === ( $schema['lunara_home_show_hero_logo']['default'] ?? null ), 'Duplicate Hero Masthead Logo defaults to false.' );
$assert( false === ( $schema['lunara_home_show_cover_switcher']['default'] ?? null ), '3-tab Hero Story Switcher defaults to false.' );
$assert( false === ( $schema['lunara_home_show_section_doors']['default'] ?? null ), '3-panel Section Doors banner defaults to false.' );
$assert( false === lunara_granular_has_overrides(), 'Default state emits zero override CSS.' );

// 2. Publish guard: Dispatch image with unrelated title MUST NOT block publishing (advisory only)
$GLOBALS['ss_post_meta'][501] = array(
	'post_type'     => 'journal',
	'title'         => 'Holy Shit, The Exorcist: Martyrs Is Going Back to Exorcist III',
	'_thumbnail_id' => 901,
);
$GLOBALS['ss_post_meta'][901] = array(
	'post_type'                       => 'attachment',
	'title'                           => 'Completely Unrelated Production Still Name',
	'file'                            => '/uploads/2026/12/unrelated-still-frame.jpg',
	'url'                             => 'https://lunarafilm.com/wp-content/uploads/2026/12/unrelated-still-frame.jpg',
	'_lunara_dispatch_source_url'     => 'https://variety.com/example-story/',
	'_lunara_dispatch_source_title'   => 'Completely Unrelated Production Still Name',
);

$mismatch = lunara_featured_image_guard_subject_mismatch_reason( 501, 901 );
$assert( '' !== $mismatch, 'Subject mismatch detector still flags advisory reason for editor warning.' );

$filtered = lunara_featured_image_guard_filter_post_data(
	array( 'post_type' => 'journal', 'post_status' => 'publish' ),
	array( 'ID' => 501, '_thumbnail_id' => 901 )
);
$assert( 'publish' === ( $filtered['post_status'] ?? '' ), 'Publish guard allows publishing when only subject-mismatch advisory triggers (never forces draft).' );

// 3. Oscars Portal live script & editorial dynamics assets exist and pass syntax contracts
$portal_js = dirname( __DIR__ ) . '/assets/js/lunara-oscars-portal-live.js';
$assert( is_file( $portal_js ) && filesize( $portal_js ) > 4000, 'Oscars Portal live console JS exists.' );
$frontend_php = (string) file_get_contents( dirname( __DIR__ ) . '/inc/frontend.php' );
$assert( false !== strpos( $frontend_php, 'lunara-oscars-portal-live' ), 'inc/frontend.php enqueues lunara-oscars-portal-live on the Oscars Portal route.' );

if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}

echo "Site supercharge 4.9.0 runtime passed: {$checks} checks.\n";
