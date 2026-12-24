<?php
/**
 * Behavior contract for the row of reviews below a Debrief (inc/more-reviews.php):
 * why each review stands in the row, what its card says, and which picture it has.
 * Run with `--fixture` to print rows for tests/more-reviews-browser-runtime.js.
 */

declare( strict_types=1 );

require __DIR__ . '/debrief-stage-fixture.php';

function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function wp_kses_post( $html ) { return $html; }
/** A review with a picture of its own for cards. The framing of a picture asks for the current post, so the test keeps which one it was. */
function lunara_get_review_card_image_data( $id, $size, $attrs ) {
	$own = get_post_meta( $id, '_lunara_review_card_image', true );
	$GLOBALS['framed'][] = array( $id, $GLOBALS['post']->ID ?? 0 );
	return array( 'html' => '' === $own ? '' : picture( $own, $attrs['class'] ) );
}
function lunara_get_review_remote_image_markup( $url, $attrs, $profile ) { return array( 'html' => picture( $url, $attrs['class'] ) ); }
function picture( string $url, string $class ): string { return '<img class="' . $class . '" src="' . esc_url( $url ) . '" sizes="' . esc_attr( lunara_image_sizes_for( 'related-grid' ) ) . '" alt="">'; }
function lunara_get_review_image_profile( $classes ) { return array(); }
stage_borrow( 'inc/review-rendering.php', 'lunara_is_full_spoiler_review' );
stage_borrow( 'inc/setup.php', 'lunara_image_sizes_for' );
stage_borrow( 'inc/debrief.php', 'lunara_render_stars' );
require dirname( __DIR__ ) . '/inc/more-reviews.php';

const TMDB = 'https://image.tmdb.org/t/p/w500/';

/** One review of the site. */
function review( string $title, string $director = '', string $year = '', string $score = '', array $fields = array() ): array {
	return array( 'type' => 'review', 'title' => $title, 'fields' => array_filter( array( '_lunara_director' => $director, '_lunara_year' => $year, '_lunara_score' => $score ) ) + $fields );
}

$GLOBALS['stage']['posts'] = array(
	1 => review( 'Men &#8211; One Face, Every Man', 'Alex Garland', '2022', '4.5' ),
	2 => review( 'Annihilation – What Walks Back Out', 'Alex Garland', '2018', '5', array( '_lunara_tmdb_poster_url' => TMDB . 'annihilation.jpg' ) ),
	3 => review( 'Babylon — The Movies Were Never Respectable', 'Damien Chazelle', '2022', '3.5', array( '_lunara_tmdb_poster_url' => TMDB . 'babylon.jpg', '_lunara_review_card_image' => 'https://example.test/uploads/babylon-card.jpg' ) ),
	4 => review( 'Men &#8211; A Second Look', 'Alex Garland', '2022', '4' ),
	5 => review( 'Men – Everything That Happens', 'Alex Garland', '2022', '4', array( '_lunara_review_spoiler_mode' => 'full_spoiler' ) ),
	6 => review( 'Tom &amp; "Jerry" <b>', 'Somebody Else', '1992' ),
	7 => review( 'A Film Without Facts' ),
	8 => review( 'Three Billboards Outside Ebbing, Missouri – A Very Long Line About What the Billboards Say to Everyone in Town', 'Daniel Scheinert, Daniel Kwan and Martin McDonagh', '2017', '2.5', array( '_lunara_tmdb_poster_url' => TMDB . 'three.jpg' ) ),
	9 => review( 'Swiss Army Man – The Body Knows', 'Daniel Scheinert, Daniel Kwan and Martin McDonagh', '2016', '4', array( '_lunara_tmdb_poster_url' => TMDB . 'swiss.jpg' ) ),
);
foreach ( array( 10 => 'Ex Machina – The Test Was for You', 11 => 'Decision to Leave – Surveillance Is the Love Language', 12 => 'Black Panther: Wakanda Forever – Stronger as Eulogy Than Entertainment' ) as $id => $title ) {
	$GLOBALS['stage']['posts'][ $id ] = review( $title, '', '2022', '5', array( '_lunara_tmdb_poster_url' => TMDB . $id . '.jpg' ) );
}

/** The row below a review. */
function row( int $above, array $ids, array $args = array() ): string {
	return lunara_render_more_reviews( array_map( 'get_post', $ids ), $above, $args );
}

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	echo json_encode( array(
		'five'  => row( 1, array( 2, 10, 11, 12, 3 ), array( 'kicker' => 'Keep going' ) ),
		'three' => row( 9, array( 8, 3, 7 ) ),
		'one'   => row( 1, array( 2 ) ),
	) );
	exit;
}

$checks = 0;
function same( $actual, $expected, string $name ): void {
	global $checks;
	if ( $actual !== $expected ) {
		fwrite( STDERR, "{$name}\n  expected " . json_encode( $expected ) . "\n  got      " . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
	++$checks;
}

/** What a reader and a machine find in the row. */
function read( string $html ): array {
	$page = new DOMDocument();
	$page->loadHTML( '<meta charset="utf-8">' . $html, LIBXML_NOERROR );
	$path  = new DOMXPath( $page );
	$cards = array();
	foreach ( $path->query( '//li' ) as $card ) {
		$words = static fn( string $part ) => trim( (string) $path->evaluate( "string(.//*[contains(concat(' ',@class,' '),' {$part} ')])", $card ) );
		$cards[] = array( $words( 'lunara-more-reviews-reason' ), $words( 'lunara-more-reviews-film' ), $words( 'lunara-more-reviews-take' ), $words( 'lunara-stars' ), (string) $path->evaluate( 'string(.//a/@href)', $card ), (string) $path->evaluate( 'string(.//img/@src)', $card ) );
	}
	return array( 'cards' => $cards, 'path' => $path );
}

// Why a review stands here.
$row = read( row( 1, array( 2, 3, 4, 5, 6 ) ) );
same( array_column( $row['cards'], 0 ), array( 'Also by Alex Garland', 'Also from 2022', 'The same film', 'Full spoiler review', 'New on Lunara Film' ), 'Each review says why it is in the row.' );
same( array_column( $row['cards'], 1 ), array( 'Annihilation', 'Babylon', 'Men', 'Men', 'Tom & "Jerry"' ), 'A card names the film of the review, with its own signs.' );
same( array_column( $row['cards'], 2 ), array( 'What Walks Back Out', 'The Movies Were Never Respectable', 'A Second Look', 'Everything That Happens', '' ), 'The rest of the headline is the second line. A headline without one has no empty line.' );
same( array_column( $row['cards'], 3 ), array( '★★★★★', '★★★½', '★★★★', '★★★★', '' ), 'A review without a score shows no stars.' );
same( $row['cards'][0][4], get_permalink( get_post( 2 ) ), 'The entire card leads to the review.' );
same( array_map( 'basename', array_column( $row['cards'], 5 ) ), array( 'annihilation.jpg', 'babylon-card.jpg', '', '', '' ), 'The picture that the desk chose for cards comes first, then the poster of the film.' );

// The crop, the zoom and the point that an editor saved belong to one review.
$GLOBALS['post']   = get_post( 1 );
$GLOBALS['framed'] = array();
row( 1, array( 2, 3 ) );
same( array( array_unique( array_column( $GLOBALS['framed'], 0 ) ), array_filter( $GLOBALS['framed'], static fn( $one ) => $one[0] !== $one[1] ), $GLOBALS['post']->ID ), array( array( 0 => 1, 1 => 2, 3 => 3 ), array(), 1 ), 'Each picture gets the framing of its own review, and the review above stays the current one.' );
same( read( row( 1, array( 2, 7 ) ) )['path']->evaluate( 'count(//span[@class="lunara-more-reviews-poster"])' ), 1.0, 'A review without a picture has no empty frame.' );

// A review above that has no facts gives no reason that it cannot know.
same( array_column( read( row( 7, array( 6, 1 ) ) )['cards'], 0 ), array( 'New on Lunara Film', 'New on Lunara Film' ), 'Two reviews without a director or without a year have nothing in common.' );
same( array_column( read( row( 9, array( 8, 3 ) ) )['cards'], 0 ), array( 'Also by Daniel Scheinert, Daniel Kwan and Martin McDonagh', 'New on Lunara Film' ), 'Directors who work together stand together.' );

// The words above the row, and the way to all reviews.
$path = read( row( 1, array( 2 ), array( 'title' => 'More & more', 'kicker' => '<i>Next</i>', 'url' => 'https://example.test/reviews/?a=1&b=2' ) ) )['path'];
same( $path->evaluate( 'string(//section/@aria-labelledby)' ), $path->evaluate( 'string(//h2/@id)' ), 'The title names the section for a screen reader.' );
same( $path->evaluate( 'string(//h2)' ), 'More & more', 'The desk writes the title.' );
same( $path->evaluate( 'string(//p[@class="lunara-more-reviews-kicker"])' ), '<i>Next</i>', 'The small line is text, never markup.' );
same( array( $path->evaluate( 'count(//a[@class="lunara-more-reviews-all"])' ), $path->evaluate( 'string(//a[@class="lunara-more-reviews-all"]/@href)' ), $path->evaluate( 'string(//a[@class="lunara-more-reviews-all"])' ) ), array( 1.0, 'https://example.test/reviews/?a=1&b=2', 'Open Reviews' ), 'One link leads to all reviews.' );
same( read( row( 1, array( 2 ) ) )['path']->evaluate( 'count(//p)' ), 0.0, 'Without a small line there is no empty one.' );
same( $path->evaluate( 'string(//span[@class="lunara-more-reviews-poster"]/@aria-hidden)' ), 'true', 'A screen reader hears the words of the card, not the poster too.' );

// A full spoiler review holds the row back until the reader agrees.
same( array( $path->evaluate( 'count(//section[@data-lunara-spoiler-protected])' ), read( row( 5, array( 2 ), array( 'spoiler' => true ) ) )['path']->evaluate( 'string(//section[@data-lunara-spoiler-protected and contains(@class,"lunara-spoiler-protected-content--module")]/@data-lunara-spoiler-post)' ) ), array( 0.0, '5' ), 'Only a full spoiler review protects the row.' );

same( array( row( 1, array() ), row( 999, array( 2 ) ) ), array( '', '' ), 'Without a review there is no row.' );

echo "More reviews: {$checks} checks passed.\n";
