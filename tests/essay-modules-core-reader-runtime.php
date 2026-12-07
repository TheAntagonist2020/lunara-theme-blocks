<?php
/**
 * Essay modules print the same markup whether the theme or Core reads them.
 *
 * Run: php tests/essay-modules-core-reader-runtime.php
 *
 * The real inc/essay-builder.php is loaded. Core 0.9.0 owns the Essay Builder
 * and offers lunara_get_essay_modules(). When that function exists the theme
 * asks it for the rows and does not read the essay rows itself. The test runs
 * twice. The first run has no Core reader, so the theme reads post meta. The
 * second run, with --core-reader, defines a reader with Core's contract: every
 * value is a string, and a sub-field with no row is ''. Both runs must print
 * the markup written out below from the same stored rows.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

$GLOBALS['essay_core_reader'] = in_array( '--core-reader', (array) $GLOBALS['argv'], true );
$GLOBALS['essay_core_calls']  = array();
$GLOBALS['essay_core_rows']   = array();

function add_filter() {}
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	return '<img src="image-' . (int) $id . '-' . $size . '.jpg" loading="' . $attr['loading'] . '" decoding="' . $attr['decoding'] . '" sizes="' . $attr['sizes'] . '">';
}

if ( $GLOBALS['essay_core_reader'] ) {
	/** Core's reader: rows in stored order, every value a string. */
	function lunara_get_essay_modules( $post_id ) {
		$GLOBALS['essay_core_calls'][] = $post_id;
		return isset( $GLOBALS['essay_core_rows'][ $post_id ] ) ? $GLOBALS['essay_core_rows'][ $post_id ] : array();
	}
}

require dirname( __DIR__ ) . '/inc/essay-builder.php';

// Post 1: three layouts in the stored flexible-content shape.
$GLOBALS['fpf_meta'][1] = array(
	'essay_modules'               => array( 'pullquote', 'inset_frame', 'cinema_banner' ),
	'_essay_modules'              => 'field_lunara_essay_modules',
	'essay_modules_0_quote'       => 'Cinema is <truth> at 24 frames.',
	'essay_modules_0_attribution' => 'Godard & friends',
	'essay_modules_1_image'       => 51,
	'essay_modules_2_image'       => '52',
	'essay_modules_2_title'       => 'Fifty Years of Jaws',
);
// What Core returns for those rows.
$GLOBALS['essay_core_rows'][1] = array(
	array( 'layout' => 'pullquote', 'quote' => 'Cinema is <truth> at 24 frames.', 'attribution' => 'Godard & friends' ),
	array( 'layout' => 'inset_frame', 'image' => '51', 'caption' => '', 'side' => '' ),
	array( 'layout' => 'cinema_banner', 'image' => '52', 'kicker' => '', 'title' => 'Fifty Years of Jaws' ),
);

$expected  = '<section class="lunara-essay-modules" aria-label="Essay">';
$expected .= '<figure class="lunara-essay-module lunara-essay-pullquote"><blockquote>Cinema is &lt;truth&gt; at 24 frames.</blockquote><figcaption>Godard &amp; friends</figcaption></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-inset is-right"><span class="lunara-essay-media-guard"><img src="image-51-large.jpg" loading="lazy" decoding="async" sizes="(max-width: 760px) 100vw, 340px"></span></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-banner"><div class="lunara-essay-banner-media"><img src="image-52-full.jpg" loading="lazy" decoding="async" sizes="100vw"></div><figcaption class="lunara-essay-banner-copy"><span class="lunara-essay-banner-title">Fifty Years of Jaws</span></figcaption></figure>';
$expected .= '</section>';

$html = lunara_render_essay_modules( 1 );
fpf_check( $expected === $html, "The stored modules print the established markup.\n--- expected\n" . $expected . "\n--- actual\n" . $html );
fpf_check( array( 'pullquote', 'inset_frame', 'cinema_banner' ) === array_column( lunara_get_essay_module_rows( 1 ), 'layout' ), 'The rows come back in stored order.' );

if ( $GLOBALS['essay_core_reader'] ) {
	fpf_check( array( 1, 1 ) === $GLOBALS['essay_core_calls'], 'Each read asks the Core reader once, with the post ID.' );

	// Post 2: the theme prints what Core returns, not what it would read itself.
	$GLOBALS['fpf_meta'][2]        = array( 'essay_modules' => array( 'pullquote' ), 'essay_modules_0_quote' => 'A row only the theme reader would find.' );
	$GLOBALS['essay_core_rows'][2] = array( array( 'layout' => 'pullquote', 'quote' => 'The row Core returned.', 'attribution' => '' ) );
	fpf_check(
		'<section class="lunara-essay-modules" aria-label="Essay"><figure class="lunara-essay-module lunara-essay-pullquote"><blockquote>The row Core returned.</blockquote></figure></section>' === lunara_render_essay_modules( 2 ),
		'With the Core reader present, its rows are the ones printed.'
	);

	// Post 3: Core returns no rows, so nothing prints.
	$GLOBALS['fpf_meta'][3] = array( 'essay_modules' => array( 'pullquote' ), 'essay_modules_0_quote' => 'Stored.' );
	fpf_check( '' === lunara_render_essay_modules( 3 ), 'No rows from Core prints no wrapper.' );

	$GLOBALS['essay_core_calls'] = array();
	fpf_check( array() === lunara_get_essay_module_rows( 0 ) && array() === $GLOBALS['essay_core_calls'], 'No post ID gives no rows and does not ask Core.' );

	fpf_summary( 'Essay modules read by Core' );
	exit( 0 );
}

fpf_check( ! function_exists( 'lunara_get_essay_modules' ), 'The first run has no Core reader.' );
fpf_summary( 'Essay modules read by the theme' );

$code = 0;
passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' --core-reader', $code );
if ( 0 !== $code ) {
	fwrite( STDERR, "FAIL: the run with the Core reader failed.\n" );
	exit( 1 );
}
