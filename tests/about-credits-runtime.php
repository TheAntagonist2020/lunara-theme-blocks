<?php
/**
 * The About page names the sources of the film data of the site.
 *
 * Run: php tests/about-credits-runtime.php
 *
 * The real page-about.php is rendered in both of its layouts: the classic
 * order of its sections, and a page whose blocks are its layout. The credits
 * come from the real inc/page-sections.php, and the page of blocks from the
 * real lunara_render_page_canvas() of inc/page-canvas.php. The other sections
 * are markers, so the test reads the order of the page and nothing else.
 */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

$GLOBALS['ac_checks'] = 0;
$GLOBALS['ac']        = array(
	'canvas'   => false,
	'content'  => '<p>His own words.</p>',
	'sections' => array(),
	'locked'   => false,
);

function ac_check( $ok, $message ) {
	++$GLOBALS['ac_checks'];
	if ( ! $ok ) {
		fwrite( STDERR, 'FAIL: ' . $message . "\n" );
		exit( 1 );
	}
}

/** Define one real theme function from its source file. */
function ac_extract( $file, $name ) {
	$tokens = token_get_all( file_get_contents( dirname( __DIR__ ) . '/' . $file ) );
	$total  = count( $tokens );
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || T_FUNCTION !== $token[0] ) {
			continue;
		}
		$j = $i + 1;
		while ( isset( $tokens[ $j ] ) && ( ! is_array( $tokens[ $j ] ) || T_STRING !== $tokens[ $j ][0] ) ) {
			++$j;
		}
		if ( ! isset( $tokens[ $j ][1] ) || $tokens[ $j ][1] !== $name ) {
			continue;
		}
		$code   = '';
		$depth  = 0;
		$opened = false;
		for ( $k = $i; $k < $total; ++$k ) {
			$part  = is_array( $tokens[ $k ] ) ? $tokens[ $k ][1] : $tokens[ $k ];
			$code .= $part;
			if ( '{' === $part || ( is_array( $tokens[ $k ] ) && in_array( $tokens[ $k ][0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
				++$depth;
				$opened = true;
			} elseif ( '}' === $part && 0 === --$depth && $opened ) {
				eval( $code );
				return;
			}
		}
	}
	fwrite( STDERR, 'FAIL: missing function ' . $name . ' in ' . $file . "\n" );
	exit( 1 );
}

// WordPress, as far as the page needs it.
function __( $text ) { return $text; }
function esc_html__( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $text ) { return esc_html__( $text ); }
function esc_html( $text ) { return esc_html__( $text ); }
function esc_attr( $text ) { return esc_html__( $text ); }
function esc_url( $url ) { return esc_html__( $url ); }
function esc_html_e( $text ) { echo esc_html__( $text ); }
function apply_filters( $hook, $value ) { return $value; }
function get_header() { echo '<header>'; }
function get_footer() { echo '<footer>'; }
function the_post() {}
function get_the_ID() { return 7; }
function get_the_title() { return 'About'; }
function get_the_content() { return $GLOBALS['ac']['content']; }
function post_password_required() { return $GLOBALS['ac']['locked']; }
function get_the_password_form() { return '<form class="post-password-form"></form>'; }

// The page of blocks: the test names the sections that an editor kept.
function lunara_page_canvas_is_active( $post_id ) { return 7 === (int) $post_id && $GLOBALS['ac']['canvas']; }
function lunara_page_canvas_content( $post_id ) { return 'blocks'; }
function lunara_page_canvas_sections( $content ) { return $GLOBALS['ac']['sections']; }
function lunara_page_canvas_missing_h1( $html, $title ) { return false === strpos( $html, '<h1' ) ? '<h1>' . $title . '</h1>' : ''; }

// The other sections of the classic page, as markers.
function lunara_section_about_hero() { return '<section data-s="hero"><h1>About</h1></section>'; }
function lunara_section_critic_card() { return '<section data-s="card"></section>'; }
function lunara_section_about_pillars() { return '<section data-s="pillars"></section>'; }
function lunara_section_about_method() { return '<section data-s="method"></section>'; }

function lunara_scenes_assets() {}
require dirname( __DIR__ ) . '/inc/page-scenes.php';
function lunara_render_scene_words( $words ) { return '<section data-s="words">' . $words . '</section>'; }
ac_extract( 'inc/page-sections.php', 'lunara_section_about_credits' );
ac_extract( 'inc/page-canvas.php', 'lunara_render_page_canvas' );

function ac_render() {
	ob_start();
	include dirname( __DIR__ ) . '/page-about.php';
	return (string) preg_replace( '/>\s+</', '><', (string) ob_get_clean() );
}

/** @return int[] The place of each part in the page, in the order given; -1 for a part that is absent. */
function ac_places( $html, $parts ) {
	return array_map(
		static function ( $part ) use ( $html ) {
			$at = strpos( $html, $part );
			return false === $at ? -1 : $at;
		},
		$parts
	);
}

function ac_in_order( $places ) {
	$sorted = $places;
	sort( $sorted );
	return ! in_array( -1, $places, true ) && $sorted === $places;
}

/* ---------------------------------------------------------------------------
 * The credits themselves.
 * ------------------------------------------------------------------------ */

$credits = lunara_section_about_credits();

ac_check( 1 === preg_match( '#^<section [^>]*aria-label="Data credits"[^>]*>.*</section>$#s', $credits ) && 1 === substr_count( $credits, '<section' ), 'The credits are one labelled section.' );
ac_check( 1 === preg_match( '#<p [^>]*>Data Credits</p>#', $credits ), 'The section says what it is.' );

preg_match_all( '#<a href="([^"]+)" target="_blank" rel="noopener noreferrer">([^<]+)</a>#', $credits, $links, PREG_SET_ORDER );
ac_check( 2 === count( $links ) && 2 === substr_count( $credits, '<a ' ), 'The credits hold two links, and each opens in a new tab without a way back to this page.' );
ac_check( 'JustWatch' === $links[0][2] && 'justwatch.com' === preg_replace( '#^www\.#', '', (string) parse_url( $links[0][1], PHP_URL_HOST ) ), 'The first link names JustWatch and goes to JustWatch.' );
ac_check( 'TMDB' === $links[1][2] && 'themoviedb.org' === preg_replace( '#^www\.#', '', (string) parse_url( $links[1][1], PHP_URL_HOST ) ), 'The second link names TMDB and goes to TMDB.' );

$words = trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) preg_replace( '#<p [^>]*>Data Credits</p>#', '', $credits ) ) ) );
ac_check( 0 === strpos( $words, 'Streaming, rental and purchase listings on this site come from JustWatch, through TMDB.' ), 'A reader learns that the services come from JustWatch: ' . $words );
ac_check( 'This product uses the TMDB API but is not endorsed or certified by TMDB.' === substr( $words, -72 ), 'The sentence that the terms of TMDB give stands there word for word: ' . $words );

/* ---------------------------------------------------------------------------
 * The classic page: the credits are its last section.
 * ------------------------------------------------------------------------ */

$GLOBALS['ac']['canvas'] = false;
$page                    = ac_render();
$order                   = array( '<header>', 'data-s="hero"', 'data-s="card"', 'data-s="pillars"', 'data-s="words"', 'data-s="method"', $credits, '<footer>' );

ac_check( ac_in_order( ac_places( $page, $order ) ), 'The classic page prints its sections in their order, and the credits after the last of them.' );
ac_check( 1 === substr_count( $page, 'Data Credits' ), 'The classic page prints the credits once.' );
ac_check( false !== strpos( $page, $credits . '</div><footer>' ), 'The credits stand inside the layout of the page, as its last part.' );
ac_check( 1 === preg_match_all( '#<div class="lunara-about-page[ "]#', $page ), 'The classic page keeps its one layout.' );

$GLOBALS['ac']['content'] = '';
$page                     = ac_render();
ac_check( false === strpos( $page, 'data-s="words"' ) && false !== strpos( $page, $credits . '</div><footer>' ), 'A page without words of its own still ends with the credits.' );
$GLOBALS['ac']['content'] = '<p>His own words.</p>';

/* ---------------------------------------------------------------------------
 * The page of blocks: the credits stay, whatever the editor kept.
 * ------------------------------------------------------------------------ */

$GLOBALS['ac']['canvas']   = true;
$GLOBALS['ac']['sections'] = array(
	array( 'html' => '<section data-b="hero"><h1>About</h1></section>' ),
	array( 'html' => '<div class="lunara-canvas-copy"><p>Mine</p></div>' ),
);
$page                      = ac_render();

ac_check( ac_in_order( ac_places( $page, array( '<header>', 'data-b="hero"', 'lunara-canvas-copy', $credits, '<footer>' ) ) ), 'The page of blocks prints its blocks, and then the credits.' );
ac_check( 1 === substr_count( $page, 'Data Credits' ), 'The page of blocks prints the credits once.' );
ac_check( 1 === preg_match( '#<div class="lunara-about-page [^"]*"><section data-b="hero">#', $page ) && false !== strpos( $page, '</div>' . $credits . '</div><footer>' ), 'The credits stand inside the layout of the blocks, after the last block.' );
ac_check( false === strpos( $page, 'data-s="' ), 'The page of blocks prints no section of the classic page.' );

// An editor deleted every section but one paragraph: the credits are not among the things that can go.
$GLOBALS['ac']['sections'] = array( array( 'html' => '<div class="lunara-canvas-copy"><p>Only this</p></div>' ) );
$page                      = ac_render();
ac_check( false !== strpos( $page, '<h1>About</h1><div class="lunara-canvas-copy"><p>Only this</p></div>' . $credits . '</div><footer>' ), 'A page with one block left keeps its heading and its credits.' );

// A page behind a password shows its form, and the credits: they are no secret.
$GLOBALS['ac']['locked'] = true;
$page                    = ac_render();
ac_check( false !== strpos( $page, 'post-password-form' ) && false === strpos( $page, 'Only this' ) && false !== strpos( $page, $credits . '</div><footer>' ), 'A locked page hides its blocks and keeps the credits.' );
$GLOBALS['ac']['locked'] = false;

/* ---------------------------------------------------------------------------
 * Every other page of blocks is as it was.
 * ------------------------------------------------------------------------ */

$plain = lunara_render_page_canvas( 7, 'lunara-generic-page' );
ac_check( '<div class="lunara-generic-page lunara-page-canvas"><h1>About</h1><div class="lunara-canvas-copy"><p>Only this</p></div></div>' === $plain, 'A page that passes nothing of its own ends with its last block: ' . $plain );

echo 'About credits: ' . $GLOBALS['ac_checks'] . " checks passed.\n";
