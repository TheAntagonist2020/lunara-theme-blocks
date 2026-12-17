<?php
/**
 * Theme public focal-point framing consumption test (3.3.0).
 *
 * Run: php tests/image-framing-theme-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_meta']    = array();
$GLOBALS['t_post_id'] = 77;
$GLOBALS['t_admin']   = false;

function add_filter( $h, $cb, $p = 10, $a = 1 ) {}
function is_admin() { return (bool) $GLOBALS['t_admin']; }
function absint( $v ) { return abs( (int) $v ); }
function get_the_ID() { return $GLOBALS['t_post_id']; }
function get_post_meta( $id, $k = '', $single = false ) { return $GLOBALS['t_meta'][ (int) $id ][ $k ] ?? ''; }

require dirname( __DIR__ ) . '/inc/image-framing.php';

$checks = 0;
$assert = static function ( $cond, string $msg ) use ( &$checks ) {
	++$checks;
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
};

// Default post has no custom style.
$assert( '' === lunara_post_image_framing_style( 77 ), 'Post without saved framing emits no inline style.' );

// Saved focal point + zoom merges onto review/journal image classes only.
$GLOBALS['t_meta'][77] = array(
	'_lunara_focal_x'    => 68,
	'_lunara_focal_y'    => 24,
	'_lunara_image_zoom' => 115,
	'_lunara_image_fit'  => 'cover',
);
$style = lunara_post_image_framing_style( 77 );
$assert( false !== strpos( $style, 'object-position:68% 24%' ) && false !== strpos( $style, 'transform:scale(1.15)' ), 'Saved framing builds exact object-position and scale declarations.' );

$hero_attrs = lunara_apply_post_image_framing_attrs( array( 'class' => 'lunara-review-visual-image', 'style' => 'opacity:1' ) );
$assert( false !== strpos( $hero_attrs['style'], 'opacity:1;object-position:68% 24%' ), 'Hero image merges focal-point style with existing inline style.' );

$other_attrs = lunara_apply_post_image_framing_attrs( array( 'class' => 'unrelated-icon' ) );
$assert( ! isset( $other_attrs['style'] ), 'Unrelated image classes are untouched.' );

$GLOBALS['t_meta'][77]['_lunara_image_fit'] = 'contain';
$contain_style = lunara_post_image_framing_style( 77 );
$assert( false !== strpos( $contain_style, 'object-fit:contain' ) && false === strpos( $contain_style, 'transform:scale' ), 'Full Frame (contain) omits zoom scaling.' );

echo "Theme image framing runtime passed: {$checks} checks.\n";
