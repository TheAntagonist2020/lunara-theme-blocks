<?php
/**
 * The short text of a review for search results and shared links (lunara_get_review_seo_summary() in
 * inc/frontend.php): it never stops inside a sentence that would fit, and never inside a word.
 *
 * Run: php tests/review-descriptions-runtime.php
 */

$checks = 0;
function same( $actual, $wanted, $message ) {
	++$GLOBALS['checks'];
	if ( $actual !== $wanted ) {
		fwrite( STDERR, "FAIL: $message\n  wanted " . json_encode( $wanted ) . "\n  got    " . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
}
/** One function of a large file, without the rest of the file. */
function take( $file, $name ) {
	$source = file_get_contents( dirname( __DIR__ ) . $file );
	$start  = strpos( $source, "function $name(" );
	$depth  = 0;
	for ( $at = strpos( $source, '{', $start ); $at < strlen( $source ); ++$at ) {
		$depth += '{' === $source[ $at ] ? 1 : ( '}' === $source[ $at ] ? -1 : 0 );
		if ( 0 === $depth ) {
			break;
		}
	}
	eval( substr( $source, $start, $at - $start + 1 ) );
}
function strip_shortcodes( $text ) { return $text; }
function get_bloginfo( $name ) { return 'UTF-8'; }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
$quote = '';
function lunara_get_review_card_pull_quote( $id, $words ) { return $GLOBALS['quote']; }
take( '/inc/frontend.php', 'lunara_whole_words' );
take( '/inc/frontend.php', 'lunara_get_review_seo_summary' );
$say = static function ( $text ) { $GLOBALS['quote'] = $text; return lunara_get_review_seo_summary( 7 ); };

$whole = 'A man ends a friendship for no reason he can defend, and Martin McDonagh builds a civil war out of it.';
same( $say( $whole ), $whole, 'A text that fits stays as it is' );
$line = str_repeat( 'é', 189 ) . '.';
same( $say( $line ), $line, 'Letters count, not bytes' );

$two = 'Spielberg made a movie about the disclosure of alien life that spends two and a half hours refusing to give you the alien.';
same( $say( "$two That isn’t the failure some in my theater laughed at, and it is the most personal thing he ever did." ), $two, 'A text that is too long ends with its last whole sentence' );
same( $say( "$two “It stays with you.” " . str_repeat( 'Then it goes on. ', 8 ) ), "$two “It stays with you.” Then it goes on. Then it goes on.", 'The mark at the end of a quote belongs to its sentence' );

$end = $say( 'Hamlet exists. ' . str_repeat( 'The film says that a play and a child are one grief, ', 6 ) );
same( array( mb_strlen( $end ) <= 190, preg_match( '/ [a-z]+…$/', $end ), strpos( $end, ',…' ) ), array( true, 1, false ), 'After a very short sentence it goes on, and ends with a whole word without its comma' );
same( strpos( 'Hamlet exists. ' . str_repeat( 'The film says that a play and a child are one grief, ', 6 ), rtrim( $end, '…' ) . ' ' ) === 0 || strpos( 'Hamlet exists. ' . str_repeat( 'The film says that a play and a child are one grief, ', 6 ), rtrim( $end, '…' ) . ',' ) === 0, true, 'No word is cut' );
same( $say( str_repeat( 'Ö', 300 ) ), str_repeat( 'Ö', 189 ) . '…', 'One endless word still fits, with every letter whole' );

echo "review-descriptions-runtime: $checks checks passed\n";
