<?php
/**
 * Scenes of the film in the text of its review (inc/review-scenes.php): each one stands beside the words
 * that speak of it, and the text itself stays as it is. The real list of scenes is measured, too.
 *
 * Run: php tests/review-scenes-runtime.php
 */

define( 'ABSPATH', __DIR__ . '/' );
$checks = 0;
function same( $actual, $wanted, $message ) {
	++$GLOBALS['checks'];
	if ( $actual !== $wanted ) {
		fwrite( STDERR, "FAIL: $message\n  wanted " . json_encode( $wanted ) . "\n  got    " . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
}
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( $text ) { return esc_attr( $text ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function remove_accents( $text ) { return strtr( $text, array( 'á' => 'a', 'é' => 'e', 'Ø' => 'O', 'ö' => 'o' ) ); }
function lunara_image_sizes_for( $slot ) { return $slot; }
function lunara_calls_art( $src, $width = 0, $height = 0 ) { return array( 'src' => $src, 'ratio' => $width ? round( $width / $height, 3 ) : 1.778 ); }
function lunara_calls_upload( $id ) { return 733 === $id ? array() : array( 'src' => "upload-$id.jpg", 'ratio' => 1.778 ); } // Nobody noted the size of 733.
function lunara_calls_image( $art, $sizes ) { return ' src="' . $art['src'] . '" sizes="' . $sizes . '"'; }
$own = array(); // What an editor chose in the Image Studio.
function lunara_get_review_visual_slot_data( $id, $slot ) { return $GLOBALS['own'][ $slot ] ?? array(); }

$root = dirname( __DIR__ );
require $root . '/inc/review-scenes.php';
$list = require $root . '/inc/review-scenes-list.php';

/** A text of short paragraphs, with some of them replaced. */
function text_of( $many, $lines = array() ) {
	$text = '';
	foreach ( range( 1, $many ) as $number ) {
		$text .= '<p>' . ( $lines[ $number ] ?? "Paragraph $number." ) . "</p>\n";
	}
	return $text . '<div hidden></div>';
}
/** Which paragraph each picture stands before. A picture after the last of 8 stands before 9. */
function places( $html ) {
	$found = array();
	preg_match_all( '~<p>|<img[^>]* src="([^"]+)"~', $html, $marks, PREG_SET_ORDER );
	$paragraph = 1;
	foreach ( $marks as $mark ) {
		if ( isset( $mark[1] ) ) { $found[ $mark[1] ] = $paragraph; } else { ++$paragraph; }
	}
	return $found;
}
$long = str_repeat( 'The words go on and on. ', 12 );

/* ---- Each scene beside its words ------------------------------------------- */

$id             = array_key_first( array_filter( $list, static function ( $rows ) { return count( $rows ) > 2; } ) );
$rows           = $list[ $id ];
$at_tmdb        = static function ( $row ) { return explode( ' ', $row[0] )[0]; };
$first          = $at_tmdb( $rows[0] );
$second         = $at_tmdb( $rows[1] );
$third          = $at_tmdb( $rows[2] );
$written        = static function ( $line ) { return str_replace( '’', '&#8217;', esc_html( $line ) ); }; // WordPress writes some signs so.
$text           = text_of( 9, array( 3 => $long . $written( $rows[1][1] ), 4 => $written( $rows[0][1] ) . ' ' . $long, 8 => $long . '<em>' . $written( $rows[2][1] ) . '</em>' ) );
$html           = lunara_place_review_scenes( $text, $id );
same( places( $html ), array( $second => 3, $first => 5, $third => 8 ), 'A line that opens a paragraph has its scene after it, and a line that closes one has it before: nobody reads the same words two times in a row' );
same( preg_replace( '~<figure.*?</figure>~s', '', $html ), $text, 'The text stays as it is, to the last sign' );
preg_match_all( '~<figcaption aria-hidden="true">(.*?)</figcaption>~', $html, $lines );
same( array( $lines[1][1], $lines[1][0], $lines[1][2] ), array_map( 'esc_html', array_column( $rows, 1 ) ), 'Its line stands below each scene, and who hears the page does not hear it twice' );
preg_match_all( '~ alt="([^"]+)"~', $html, $alts );
same( array( $alts[1][1], $alts[1][0], $alts[1][2] ), array_map( 'esc_attr', array_column( $rows, 2 ) ), 'Each picture says what it shows' );

$opens = '<figure><img src="https://image.tmdb.org/t/p/w1280' . $second . '"></figure>';
same( places( lunara_place_review_scenes( $text, $id, $opens ) ), array( $first => 5, $third => 8 ), 'The picture that the page opens with does not come a second time' );

foreach ( array( 7 => 4, 14 => 5 ) as $before => $place ) { // One third and two thirds of the way through the paragraph.
	$html = lunara_place_review_scenes( text_of( 8, array( 4 => str_repeat( 'The words go on and on. ', $before ) . $written( $rows[0][1] ) . str_repeat( ' The words go on and on.', 21 - $before ) ) ), $id );
	same( places( $html )[ $first ], $place, "The scene stands at the nearer end of its paragraph ($before)" );
}

$early = text_of( 8, array( 1 => $written( $rows[0][1] ) . $long ) );
same( places( lunara_place_review_scenes( $early, $id ) )[ $first ], 3, 'The review has just opened with a picture: the next one waits for the third paragraph' );

$late = text_of( 8, array( 8 => $long . $written( $rows[0][1] ) . $long ) );
same( places( lunara_place_review_scenes( $late, $id ) )[ $first ], 8, 'The Debrief below the text opens with a picture, too: the last paragraph stands between the two' );

$html = lunara_place_review_scenes( text_of( 8 ), $id );
same( places( $html ), array( $first => 3, $second => 5, $third => 7 ), 'Somebody wrote the text anew: the scenes keep their share of it' );
same( strpos( $html, '<figcaption' ), false, 'Then no scene says a line that the text does not have' );

$names = array_filter( $list, static function ( $rows ) { return remove_accents( $rows[0][1] ) !== $rows[0][1]; } );
$named = array_key_first( $names );
$row   = $names[ $named ][0];
foreach ( array( $row[1], remove_accents( $row[1] ) ) as $spelled ) {
	$html = lunara_place_review_scenes( text_of( 8, array( 5 => $written( $spelled ) . $long ) ), $named );
	same( array( places( $html )[ $at_tmdb( $row ) ], strpos( $html, '>' . esc_html( $row[1] ) . '</figcaption>' ) !== false ), array( 6, true ), "The review and the list can spell a name with and without its accent: $spelled" );
}

$near = text_of( 8, array( 4 => $written( $rows[0][1] ) . $long, 5 => $written( $rows[1][1] ) . $long ) );
same( array_key_exists( $second, places( lunara_place_review_scenes( $near, $id ) ) ), false, 'Two scenes never stand one paragraph apart' );

$quote = text_of( 5 ) . '<blockquote><p>' . $long . $written( $rows[0][1] ) . '</p></blockquote><p>The end.</p>';
$html  = lunara_place_review_scenes( $quote, $id );
same( array( strpos( $html, $first ) !== false, preg_match( '~<blockquote>(?:(?!</blockquote>).)*<figure~s', $html ) ), array( true, 0 ), 'No scene stands inside of a quote' );

/* ---- What an editor chose -------------------------------------------------- */

$own  = array(
	'context_shot'  => array( 'id' => 731, 'url' => 'https://lunarafilm.com/shot.jpg', 'alt' => 'A scene from the film', 'caption' => '' ),
	'thematic_echo' => array( 'id' => 0, 'url' => 'https://image.tmdb.org/t/p/original/echo.jpg', 'alt' => 'A boy & his bear', 'caption' => 'A boy & his bear' ),
);
$html = lunara_place_review_scenes( text_of( 10 ), 7 );
same( places( $html ), array( 'upload-731.jpg' => 4, 'https://image.tmdb.org/t/p/original/echo.jpg' => 9 ), 'The Context Shot stands near the first turn of the text, the Thematic Echo late in it' );
same( array( substr_count( $html, '<figcaption' ), strpos( $html, '<figcaption>A boy &amp; his bear</figcaption>' ) !== false ), array( 1, true ), 'The caption of an editor is new, so everybody hears it' );
$text = text_of( 10, array( 4 => $written( $rows[0][1] ) . $long, 6 => $long . $written( $rows[1][1] ) ) );
same( places( lunara_place_review_scenes( $text, $id ) ), array( 'upload-731.jpg' => 4, $second => 6, 'https://image.tmdb.org/t/p/original/echo.jpg' => 9 ), 'The choice of an editor comes before a scene of the list' );
$own += array( 'visual_evidence' => $own['thematic_echo'] );
$own['visual_evidence']['id'] = 732;
same( places( lunara_place_review_scenes( text_of( 4 ), 7 ) ), array( 'upload-731.jpg' => 3, 'upload-732.jpg' => 4, 'https://image.tmdb.org/t/p/original/echo.jpg' => 5 ), 'In a short text all 3 pictures of an editor have a place' );
same( lunara_place_review_scenes( text_of( 3 ), 7 ), text_of( 3 ), 'A text of 3 paragraphs stays alone' );
$own = array( 'context_shot' => array( 'id' => 733, 'url' => 'https://lunarafilm.com/a.jpg?w=2&amp;h=1' ) + $own['context_shot'] );
same( places( lunara_place_review_scenes( text_of( 8 ), 7 ) ), array( 'https://lunarafilm.com/a.jpg?w=2&h=1' => 3 ), 'An upload without a known size shows by its address' );
$own = array();
same( lunara_place_review_scenes( text_of( 8 ), 7 ), text_of( 8 ), 'A review without scenes stays as it is' );

/* ---- The list -------------------------------------------------------------- */

foreach ( $list as $review => $rows ) {
	foreach ( $rows as $row ) {
		$size = preg_match( '~^/\w+\.jpg (\d+) (\d+)$~', $row[0], $size ) ? array( (int) $size[1], (int) $size[2] ) : array( 0, 1 );
		$good = 3 === count( $row ) && $size[0] >= 1280 && $size[0] >= 1.3 * $size[1] && '' !== trim( $row[1] ) && mb_strlen( $row[1] ) <= 120 && '' !== trim( $row[2] );
		same( $good ? '' : "$review: " . implode( ' | ', $row ), '', 'A scene has a large picture, a line that fits below it, and words that say what it shows' );
	}
	same( count( array_unique( array_column( $rows, 0 ) ) ), count( $rows ), "Review $review shows each picture one time" );
}

echo "review-scenes-runtime: $checks checks passed\n";
