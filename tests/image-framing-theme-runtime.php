<?php
/**
 * Theme public focal-point, per-slot framing, and baked crop consumption test (3.3.0).
 *
 * Run: php tests/image-framing-theme-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['t_meta']     = array();
$GLOBALS['t_att_meta'] = array();
$GLOBALS['t_post_id']  = 999; // Simulate Homepage ID to verify explicit $post_id never leaks get_the_ID()!
$GLOBALS['t_admin']    = false;

function add_filter( $h, $cb, $p = 10, $a = 1 ) {}
function is_admin() { return (bool) $GLOBALS['t_admin']; }
function absint( $v ) { return abs( (int) $v ); }
function esc_attr( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function get_the_ID() { return $GLOBALS['t_post_id']; }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['t_meta'][ (int) $id ] ) && array_key_exists( $key, $GLOBALS['t_meta'][ (int) $id ] ); }
function get_post_meta( $id, $k = '', $single = false ) { return $GLOBALS['t_meta'][ (int) $id ][ $k ] ?? ''; }
function wp_get_attachment_metadata( $att_id ) { return $GLOBALS['t_att_meta'][ (int) $att_id ] ?? false; }

require dirname( __DIR__ ) . '/inc/image-framing.php';

$checks = 0;
$assert = static function ( $cond, string $msg ) use ( &$checks ) {
	++$checks;
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
};

// 1. Default post has no custom style and leaves markup untouched.
$assert( '' === lunara_post_image_framing_style( 77 ), 'Post without saved framing emits no inline style.' );
$raw_img = '<img class="lunara-review-visual-image" src="https://image.tmdb.org/t/p/w1280/still.jpg" alt="Still">';
$assert( $raw_img === lunara_apply_post_image_framing( $raw_img, 77, 'hero_banner' ), 'Unframed post leaves raw TMDB <img> untouched.' );

// 2. Single Journal hero class name fix (lunara-journal-cinematic-hero-image).
$GLOBALS['t_post_id']  = 77;
$GLOBALS['t_meta'][77] = array(
	'_lunara_focal_x'    => 72,
	'_lunara_focal_y'    => 22,
	'_lunara_image_zoom' => 120,
	'_lunara_image_fit'  => 'cover',
);
$journal_hero_attrs = lunara_apply_post_image_framing_attrs(
	array(
		'class' => 'lunara-journal-cinematic-hero-image skip-lazy',
		'style' => 'opacity:1',
	)
);
$assert(
	isset( $journal_hero_attrs['style'] )
	&& false !== strpos( $journal_hero_attrs['style'], 'opacity:1;--lunara-focal-x:72%;--lunara-focal-y:22%' )
	&& false !== strpos( $journal_hero_attrs['style'], 'object-position:72% 22%' )
	&& false !== strpos( $journal_hero_attrs['style'], 'transform:scale(1.20)' )
	&& '1' === ( $journal_hero_attrs['data-lunara-framed'] ?? '' ),
	'Single Journal hero class (lunara-journal-cinematic-hero-image) receives CSS vars, object-position, zoom scale, and data-lunara-framed=1.'
);

// 3. Unrelated image classes (logos, icons, avatars) are untouched.
$other_attrs = lunara_apply_post_image_framing_attrs( array( 'class' => 'lunara-home-masthead-logo' ) );
$assert( ! isset( $other_attrs['style'] ) && ! isset( $other_attrs['data-lunara-framed'] ), 'Unrelated image classes are untouched.' );

// 4. Multi-post Homepage isolation: global get_the_ID() = 999 (Home) must NEVER leak onto Review A (101) vs Review B (102)!
$GLOBALS['t_post_id']   = 999;
$GLOBALS['t_meta'][999] = array( '_lunara_focal_x' => 10, '_lunara_focal_y' => 10 );
$GLOBALS['t_meta'][101] = array(
	'_lunara_focal_x'             => 50,
	'_lunara_focal_y'             => 30,
	'_lunara_image_framing_slots' => array(
		'hero_banner' => array( 'focal_x' => 80, 'focal_y' => 18, 'zoom' => 125, 'fit' => 'cover' ),
		'card'        => array( 'focal_x' => 25, 'focal_y' => 75, 'zoom' => 100, 'fit' => 'cover' ),
	),
);
$GLOBALS['t_meta'][102] = array(
	'_lunara_focal_x' => 15,
	'_lunara_focal_y' => 85,
);

$framed_hero_a = lunara_apply_post_image_framing( $raw_img, 101, 'hero_banner' );
$framed_card_a = lunara_apply_post_image_framing( '<img class="lunara-review-grid-poster" src="https://image.tmdb.org/t/p/w500/poster-a.jpg">', 101, 'card' );
$framed_card_b = lunara_apply_post_image_framing( '<img class="lunara-review-grid-poster" src="https://image.tmdb.org/t/p/w500/poster-b.jpg">', 102, 'card' );

$assert( false !== strpos( $framed_hero_a, 'object-position:80% 18%' ) && false !== strpos( $framed_hero_a, 'transform:scale(1.25)' ), 'Review 101 hero_banner slot uses its slot-specific (80%, 18%, 1.25x) framing on raw TMDB <img>.' );
$assert( false !== strpos( $framed_card_a, 'object-position:25% 75%' ) && false === strpos( $framed_card_a, 'transform:scale' ), 'Review 101 card slot uses its distinct (25%, 75%, 1.0x) framing without leaking hero_banner or Home ID 999.' );
$assert( false !== strpos( $framed_card_b, 'object-position:15% 85%' ) && false === strpos( $framed_card_b, '10% 10%' ), 'Review 102 card falls back to its own post framing (15%, 85%) without leaking Home ID 999.' );

// 5. Full Frame ('contain' & 'full') parity omits zoom scaling.
$GLOBALS['t_meta'][103] = array(
	'_lunara_focal_x'    => 40,
	'_lunara_focal_y'    => 60,
	'_lunara_image_zoom' => 155,
	'_lunara_image_fit'  => 'full',
);
$full_style = lunara_post_image_framing_style( 103 );
$assert( false !== strpos( $full_style, '--lunara-image-fit:contain' ) && false !== strpos( $full_style, 'object-fit:contain' ) && false === strpos( $full_style, 'transform:scale' ), 'Full Frame ("full" / "contain") normalizes to contain and suppresses zoom scaling.' );

// 6. Out-of-bounds & malformed injection clamping.
$GLOBALS['t_meta'][104] = array(
	'_lunara_focal_x'    => -45,
	'_lunara_focal_y'    => 320,
	'_lunara_image_zoom' => 999,
	'_lunara_image_fit'  => 'cover;background:url(evil)',
);
$clamped = lunara_post_image_framing_style( 104 );
$assert( false !== strpos( $clamped, 'object-position:0% 100%' ) && false !== strpos( $clamped, 'transform:scale(1.60)' ) && false === strpos( $clamped, 'evil' ), 'Out-of-bounds coordinates and malformed fit values are strictly clamped and sanitized.' );

// 7. Non-upscaled baked crop derivative consumption & Unison #1 guard.
$GLOBALS['t_att_meta'][501] = array( 'width' => 1600, 'height' => 1066 );
$GLOBALS['t_meta'][105]     = array(
	'_lunara_image_framing_slots' => array(
		'hero_banner' => array(
			'focal_x'     => 50,
			'focal_y'     => 40,
			'zoom'        => 130,
			'fit'         => 'cover',
			'crop_url'    => 'https://example.test/wp-content/uploads/lunara-crops/still-16x9.jpg',
			'crop_width'  => 1600,
			'crop_height' => 900,
		),
	),
);
$cropped_html = lunara_apply_post_image_framing(
	'<img class="lunara-review-visual-image" src="https://example.test/wp-content/uploads/still.jpg" srcset="https://example.test/wp-content/uploads/still.jpg 1600w" width="1600" height="1066">',
	105,
	'hero_banner',
	501
);
$assert(
	false !== strpos( $cropped_html, 'src="https://example.test/wp-content/uploads/lunara-crops/still-16x9.jpg"' )
	&& false !== strpos( $cropped_html, 'width="1600"' )
	&& false !== strpos( $cropped_html, 'height="900"' )
	&& false === strpos( $cropped_html, 'srcset=' )
	&& false === strpos( $cropped_html, 'transform:scale' ),
	'Valid non-upscaled crop derivative replaces src/dimensions, drops stale uncropped srcset, and omits double-zoom transform.'
);

// Reject upscaled crop derivative (crop_width > source width violates Unison #1).
$GLOBALS['t_att_meta'][502] = array( 'width' => 800, 'height' => 600 );
$GLOBALS['t_meta'][106]     = array(
	'_lunara_image_framing_slots' => array(
		'hero_banner' => array(
			'fit'         => 'cover',
			'crop_url'    => 'https://example.test/wp-content/uploads/lunara-crops/upscaled.jpg',
			'crop_width'  => 1200,
			'crop_height' => 675,
		),
	),
);
$rejected_crop = lunara_apply_post_image_framing(
	'<img class="lunara-review-visual-image" src="https://example.test/wp-content/uploads/small.jpg" width="800" height="600">',
	106,
	'hero_banner',
	502
);
$assert( false === strpos( $rejected_crop, 'upscaled.jpg' ), 'Upscaled crop derivative exceeding attachment metadata is rejected (Unison #1).' );

// 8. Admin context skips public framing injection.
$GLOBALS['t_admin'] = true;
$assert( $raw_img === lunara_apply_post_image_framing( $raw_img, 101, 'hero_banner' ), 'Admin context skips public framing injection.' );

echo "Theme image framing runtime passed: {$checks} checks.\n";
