<?php
/**
 * Essay modules render from stored post meta, with no field plugin.
 *
 * Run: php tests/essay-modules-runtime.php
 *
 * The real inc/essay-builder.php is loaded. The stored data is the
 * flexible-content shape already in the database: essay_modules holds the
 * ordered layout names, and each value sits in essay_modules_{i}_{sub}, beside
 * a "_name" => "field_..." reference row. The expected markup for each layout
 * is written out in full, so a change to any tag or class fails here.
 *
 * The video layout is also checked for outbound work. A provider answer is
 * kept, so a second render asks no provider. A failed lookup is retried only
 * after a short wait.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

$GLOBALS['essay_oembed_calls'] = array();
$GLOBALS['essay_state']        = array( 'singular' => true, 'in_loop' => true, 'main' => true, 'post_id' => 1 );

define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );

// Transients with a clock the test can move.
$GLOBALS['essay_now']        = 1000000;
$GLOBALS['essay_transients'] = array();
function get_transient( $key ) {
	if ( ! isset( $GLOBALS['essay_transients'][ $key ] ) || $GLOBALS['essay_transients'][ $key ]['until'] <= $GLOBALS['essay_now'] ) {
		return false;
	}
	return $GLOBALS['essay_transients'][ $key ]['value'];
}
function set_transient( $key, $value, $expiration = 0 ) {
	$GLOBALS['essay_transients'][ $key ] = array( 'value' => $value, 'until' => $GLOBALS['essay_now'] + (int) $expiration );
	return true;
}

function add_filter() {}
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function esc_url_raw( $url, $protocols = null ) {
	$url = trim( (string) $url );
	return preg_match( '#^https?://[^\s<>"\']+$#i', $url ) ? $url : '';
}
function wp_kses_post( $html ) { return preg_replace( '#<script\b[^>]*>.*?</script>#is', '', (string) $html ); }
// Content formatting, reduced to effects the assertions can see.
function wptexturize( $text ) { return str_replace( "'", '&#8217;', $text ); }
function wpautop( $text ) {
	$paragraphs = array_filter( array_map( 'trim', preg_split( '/\n\s*\n/', trim( $text ) ) ), 'strlen' );
	return implode( "\n", array_map( static function ( $paragraph ) { return '<p>' . $paragraph . '</p>'; }, $paragraphs ) ) . "\n";
}
function shortcode_unautop( $text ) { return $text; }
function wp_filter_content_tags( $text ) { return $text; }
function capital_P_dangit( $text ) { return $text; }
function do_shortcode( $text ) { return str_replace( '[year]', '2026', $text ); }
function convert_smilies( $text ) { return $text; }
function wp_oembed_get( $url, $args = array() ) {
	$GLOBALS['essay_oembed_calls'][] = array( $url, $args );
	if ( false !== strpos( $url, 'youtube.example' ) && empty( $GLOBALS['essay_provider_down'] ) ) {
		return '<iframe title="Trailer" width="' . (int) $args['width'] . '" height="' . (int) $args['height'] . '" src="https://www.youtube.example/embed/abc"></iframe>';
	}
	return false;
}
function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	if ( 404 === (int) $id ) {
		return '';
	}
	return '<img src="image-' . (int) $id . '-' . $size . '.jpg" loading="' . $attr['loading'] . '" decoding="' . $attr['decoding'] . '" sizes="' . $attr['sizes'] . '">';
}
function is_singular( $types = array() ) { return $GLOBALS['essay_state']['singular']; }
function in_the_loop() { return $GLOBALS['essay_state']['in_loop']; }
function is_main_query() { return $GLOBALS['essay_state']['main']; }
function get_the_ID() { return $GLOBALS['essay_state']['post_id']; }

require dirname( __DIR__ ) . '/inc/essay-builder.php';

// No stored modules: nothing is printed.
fpf_check( '' === lunara_render_essay_modules( 1 ), 'A post with no stored modules prints nothing.' );
fpf_check( '' === lunara_render_essay_modules( 0 ), 'No post ID prints nothing.' );
$GLOBALS['fpf_meta'][2] = array( 'essay_modules' => '' );
fpf_check( '' === lunara_render_essay_modules( 2 ), 'An empty stored value prints nothing.' );
$GLOBALS['fpf_meta'][2] = array( 'essay_modules' => 'field_lunara_essay_modules' );
fpf_check( '' === lunara_render_essay_modules( 2 ), 'A stray reference string prints nothing.' );

// Post 1: all five layouts in the stored flexible-content shape.
$GLOBALS['fpf_meta'][1] = array(
	'essay_modules'                => array( 'prose', 'pullquote', 'inset_frame', 'video_spread', 'cinema_banner' ),
	'_essay_modules'               => 'field_lunara_essay_modules',
	'essay_modules_0_text'         => "It's the first passage of [year].\n\nSecond paragraph.<script>alert(1)</script>",
	'_essay_modules_0_text'        => 'field_lunara_essay_prose_text',
	'essay_modules_1_quote'        => 'Cinema is <truth> at 24 frames.',
	'essay_modules_1_attribution'  => 'Godard & friends',
	'essay_modules_2_image'        => '51',
	'_essay_modules_2_image'       => 'field_lunara_essay_inset_image',
	'essay_modules_2_caption'      => 'On set, 1975',
	'essay_modules_2_side'         => 'left',
	'essay_modules_3_video'        => 'https://www.youtube.example/watch?v=abc',
	'essay_modules_3_note'         => 'The teaser',
	'essay_modules_4_image'        => 52,
	'essay_modules_4_kicker'       => 'Retrospective',
	'essay_modules_4_title'        => 'Fifty Years of Jaws',
);

$rows = lunara_get_essay_module_rows( 1 );
fpf_check( array( 'prose', 'pullquote', 'inset_frame', 'video_spread', 'cinema_banner' ) === array_column( $rows, 'layout' ), 'Rows come back in stored order with their layout names.' );
fpf_check( 'left' === $rows[2]['side'] && '51' === $rows[2]['image'] && 'The teaser' === $rows[3]['note'], 'Each row carries its own sub-field values.' );

$expected  = '<section class="lunara-essay-modules" aria-label="Essay">';
$expected .= '<div class="lunara-essay-module lunara-essay-prose"><p>It&#8217;s the first passage of 2026.</p>' . "\n" . '<p>Second paragraph.</p></div>';
$expected .= '<figure class="lunara-essay-module lunara-essay-pullquote"><blockquote>Cinema is &lt;truth&gt; at 24 frames.</blockquote><figcaption>Godard &amp; friends</figcaption></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-inset is-left"><span class="lunara-essay-media-guard"><img src="image-51-large.jpg" loading="lazy" decoding="async" sizes="(max-width: 760px) 100vw, 340px"></span><figcaption>On set, 1975</figcaption></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-video"><div class="lunara-essay-video-frame lunara-essay-media-guard"><iframe title="Trailer" width="640" height="390" src="https://www.youtube.example/embed/abc"></iframe></div><figcaption>The teaser</figcaption></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-banner"><div class="lunara-essay-banner-media"><img src="image-52-full.jpg" loading="lazy" decoding="async" sizes="100vw"></div><figcaption class="lunara-essay-banner-copy"><span class="lunara-essay-banner-kicker">Retrospective</span><span class="lunara-essay-banner-title">Fifty Years of Jaws</span></figcaption></figure>';
$expected .= '</section>';

$html = lunara_render_essay_modules( 1 );
fpf_check( $expected === $html, "The five layouts print the established markup.\n--- expected\n" . $expected . "\n--- actual\n" . $html );
fpf_check( array( array( 'https://www.youtube.example/watch?v=abc', array( 'width' => 640, 'height' => 390, 'discover' => false ) ) ) === $GLOBALS['essay_oembed_calls'], 'The stored video address is resolved once through wp_oembed_get, with no fetch of the address itself.' );

// A second render of the same post asks no provider and prints the same markup.
fpf_check( $expected === lunara_render_essay_modules( 1 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'A second render reuses the provider answer and makes no new lookup.' );
$GLOBALS['essay_now'] += 6 * DAY_IN_SECONDS;
fpf_check( $expected === lunara_render_essay_modules( 1 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'The provider answer is still reused six days later.' );
$GLOBALS['essay_now'] += 2 * DAY_IN_SECONDS;
fpf_check( $expected === lunara_render_essay_modules( 1 ) && 2 === count( $GLOBALS['essay_oembed_calls'] ), 'After its keep time the provider is asked again, once.' );

// Post 3: optional parts absent, defaults applied, unusable modules skipped.
$GLOBALS['fpf_meta'][3] = array(
	'essay_modules'           => array( 'pullquote', 'inset_frame', 'cinema_banner', 'unknown_layout', 'prose', 'pullquote', 'inset_frame', 'inset_frame', 'video_spread', 'video_spread', 'video_spread' ),
	'essay_modules_0_quote'   => 'No attribution here.',
	'essay_modules_1_image'   => '61',
	'essay_modules_1_side'    => 'anything',
	'essay_modules_2_image'   => '62',
	'essay_modules_3_text'    => 'Belongs to an unknown layout.',
	'essay_modules_4_text'    => '   ',
	'essay_modules_5_quote'   => '',
	'essay_modules_6_image'   => '0',
	'essay_modules_7_image'   => '404',
	'essay_modules_8_video'   => '',
	'essay_modules_9_video'   => '<iframe src="https://evil.example/x"></iframe>',
	'essay_modules_10_video'  => 'https://unknown-host.example/clip',
);
$expected  = '<section class="lunara-essay-modules" aria-label="Essay">';
$expected .= '<figure class="lunara-essay-module lunara-essay-pullquote"><blockquote>No attribution here.</blockquote></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-inset is-right"><span class="lunara-essay-media-guard"><img src="image-61-large.jpg" loading="lazy" decoding="async" sizes="(max-width: 760px) 100vw, 340px"></span></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-banner"><div class="lunara-essay-banner-media"><img src="image-62-full.jpg" loading="lazy" decoding="async" sizes="100vw"></div></figure>';
$expected .= '</section>';
$GLOBALS['essay_oembed_calls'] = array();
$html                          = lunara_render_essay_modules( 3 );
fpf_check( $expected === $html, "Optional parts are omitted and unusable modules are skipped.\n--- expected\n" . $expected . "\n--- actual\n" . $html );
fpf_check( array( 'https://unknown-host.example/clip' ) === array_column( $GLOBALS['essay_oembed_calls'], 0 ), 'Only a real web address reaches wp_oembed_get; stored markup never does.' );
fpf_check( false === strpos( $html, 'evil.example' ), 'Stored markup in a video field is never printed.' );

// A lookup that fails is not repeated on every render.
fpf_check( $expected === lunara_render_essay_modules( 3 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'A failed lookup is not repeated on the next render.' );

// Post 6: the provider is down, then comes back.
$GLOBALS['fpf_meta'][6]          = array( 'essay_modules' => array( 'video_spread' ), 'essay_modules_0_video' => 'https://www.youtube.example/watch?v=down' );
$GLOBALS['essay_oembed_calls']   = array();
$GLOBALS['essay_provider_down']  = true;
fpf_check( '' === lunara_render_essay_modules( 6 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'With the provider down the video is left out after one attempt.' );
fpf_check( '' === lunara_render_essay_modules( 6 ) && '' === lunara_render_essay_modules( 6 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'Later renders in the short wait make no new attempt.' );
$GLOBALS['essay_provider_down'] = false;
$GLOBALS['essay_now']          += 9 * MINUTE_IN_SECONDS;
fpf_check( '' === lunara_render_essay_modules( 6 ) && 1 === count( $GLOBALS['essay_oembed_calls'] ), 'Nine minutes later the failed lookup is still not repeated.' );
$GLOBALS['essay_now'] += 2 * MINUTE_IN_SECONDS;
$video                 = '<section class="lunara-essay-modules" aria-label="Essay"><figure class="lunara-essay-module lunara-essay-video"><div class="lunara-essay-video-frame lunara-essay-media-guard"><iframe title="Trailer" width="640" height="390" src="https://www.youtube.example/embed/abc"></iframe></div></figure></section>';
fpf_check( $video === lunara_render_essay_modules( 6 ) && 2 === count( $GLOBALS['essay_oembed_calls'] ), 'After the short wait the provider is asked again and the video returns.' );
fpf_check( $video === lunara_render_essay_modules( 6 ) && 2 === count( $GLOBALS['essay_oembed_calls'] ), 'A failure is never kept in place of a later provider answer.' );

// Post 7: an address no provider answers goes to the WordPress embed handler.
// The handler keeps its own answers, so it is asked on each render, and the
// provider lookup is still not repeated.
class Essay_Test_Embed {
	public $calls = array();
	public function run_shortcode( $text ) { return $text; }
	public function autoembed( $text ) { return $text; }
	public function shortcode( $attr, $url = '' ) {
		$this->calls[] = array( $attr, $url );
		return ' <a href="' . esc_attr( $url ) . '">' . esc_html( $url ) . '</a> ';
	}
}
$GLOBALS['wp_embed']           = new Essay_Test_Embed();
$GLOBALS['fpf_meta'][7]        = array( 'essay_modules' => array( 'video_spread', 'video_spread' ), 'essay_modules_0_video' => 'https://handler.example/clip', 'essay_modules_0_note' => 'Handled', 'essay_modules_1_video' => 'https://www.youtube.example/watch?v=known' );
$GLOBALS['essay_oembed_calls'] = array();
$handled                       = '<section class="lunara-essay-modules" aria-label="Essay"><figure class="lunara-essay-module lunara-essay-video"><div class="lunara-essay-video-frame lunara-essay-media-guard"><a href="https://handler.example/clip">https://handler.example/clip</a></div><figcaption>Handled</figcaption></figure>';
$handled                      .= '<figure class="lunara-essay-module lunara-essay-video"><div class="lunara-essay-video-frame lunara-essay-media-guard"><iframe title="Trailer" width="640" height="390" src="https://www.youtube.example/embed/abc"></iframe></div></figure></section>';
fpf_check( $handled === lunara_render_essay_modules( 7 ), 'An address no provider answers prints what the WordPress embed handler returns.' );
fpf_check( $handled === lunara_render_essay_modules( 7 ), 'A second render prints the same markup.' );
fpf_check( array( 'https://handler.example/clip', 'https://www.youtube.example/watch?v=known' ) === array_column( $GLOBALS['essay_oembed_calls'], 0 ), 'Across both renders each address had one provider lookup.' );
fpf_check(
	array( array( array( 'width' => 640, 'height' => 390 ), 'https://handler.example/clip' ), array( array( 'width' => 640, 'height' => 390 ), 'https://handler.example/clip' ) ) === $GLOBALS['wp_embed']->calls,
	'The embed handler is asked only for the address the providers did not answer.'
);
unset( $GLOBALS['wp_embed'] );

// Post 4: every module unusable.
$GLOBALS['fpf_meta'][4] = array( 'essay_modules' => array( 'prose', 'inset_frame' ), 'essay_modules_0_text' => '', 'essay_modules_1_image' => '' );
fpf_check( '' === lunara_render_essay_modules( 4 ), 'A stack with no printable module prints no wrapper.' );

// Post 5: a list of full rows reads the same way.
$GLOBALS['fpf_meta'][5] = array(
	'essay_modules' => array(
		array( 'acf_fc_layout' => 'pullquote', 'quote' => 'Inline row.', 'attribution' => 'Someone' ),
		array( 'layout' => 'cinema_banner', 'image' => 71, 'title' => 'Inline banner' ),
		array( 'quote' => 'No layout name.' ),
	),
);
$expected  = '<section class="lunara-essay-modules" aria-label="Essay">';
$expected .= '<figure class="lunara-essay-module lunara-essay-pullquote"><blockquote>Inline row.</blockquote><figcaption>Someone</figcaption></figure>';
$expected .= '<figure class="lunara-essay-module lunara-essay-banner"><div class="lunara-essay-banner-media"><img src="image-71-full.jpg" loading="lazy" decoding="async" sizes="100vw"></div><figcaption class="lunara-essay-banner-copy"><span class="lunara-essay-banner-title">Inline banner</span></figcaption></figure>';
$expected .= '</section>';
fpf_check( $expected === lunara_render_essay_modules( 5 ), 'A list of full rows prints the same markup.' );

// The content filter appends the stack once, on the main singular loop only.
$GLOBALS['essay_state']['post_id'] = 5;
$GLOBALS['essay_state']['in_loop'] = false;
fpf_check( '<p>Body.</p>' === lunara_essay_append_modules( '<p>Body.</p>' ), 'Outside the loop the content is untouched.' );
$GLOBALS['essay_state']['in_loop'] = true;
fpf_check( '<p>Body.</p>' . $expected === lunara_essay_append_modules( '<p>Body.</p>' ), 'On the main singular loop the stack follows the content.' );
fpf_check( '<p>Body.</p>' === lunara_essay_append_modules( '<p>Body.</p>' ), 'A second pass for the same post does not print the stack twice.' );
$GLOBALS['essay_state']['post_id'] = 2;
fpf_check( '<p>Body.</p>' === lunara_essay_append_modules( '<p>Body.</p>' ), 'A post with no modules keeps its content unchanged.' );

fpf_summary( 'Essay modules without a field plugin' );
fpf_rerun_with_traps( __FILE__ );
