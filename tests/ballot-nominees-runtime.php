<?php
/**
 * Behavior contract for inc/ballot-nominees.php: the nominees that the Oscars plugin holds
 * take the place of the names in the file of the year, and nothing changes without them.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
const LUNARA_BALLOT_YEAR = 2027;

/** The Oscars plugin, as far as the ballot asks it. */
class AAT_Nominees {
	public static $live = null;
	public static function live() { return self::$live; }
}
function add_filter( $hook, $callback ) { $GLOBALS['hooks'][ $hook ] = $callback; }
function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' ); }
function lunara_ballot_plain( $name ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', strtolower( (string) $name ) ) ); }
function wp_json_encode( $data ) { return json_encode( $data ); }
require dirname( __DIR__ ) . '/inc/ballot-nominees.php';

$checks = 0;
function same( $seen, $wanted, string $message ): void {
	++$GLOBALS['checks'];
	if ( $seen !== $wanted ) {
		fwrite( STDERR, "FAIL: {$message}\n seen:   " . var_export( $seen, true ) . "\n wanted: " . var_export( $wanted, true ) . "\n" );
		exit( 1 );
	}
}
/** One nomination, as AAT_Nominees::live() gives it. */
function row( string $film, string $tt, array $people = array(), string $song = '' ): array {
	return array( 'film' => $film, 'tt' => $tt, 'name' => implode( ', ', $people ), 'people' => $people, 'ids' => array(), 'song' => $song, 'role' => '', 'poster' => $tt ? "/{$tt}.jpg" : '' );
}
/** The races of a file, with the names that a reader sees. */
function seen( array $file ): array {
	return array_map( static function ( $rows ) use ( $file ) { return array_map( static function ( $row ) use ( $file ) { return trim( $file['films'][ ( (array) $row )[0] ][0] . ' ' . ( ( (array) $row )[1] ?? '' ) ); }, $rows ); }, $file['races'] );
}

$file = array(
	'year'     => 2027,
	'letter'   => 'a',
	'nominees' => false,
	'films'    => array( 'harbor' => array( 'Amber Harbor', 'tt1000001', '/harbor.jpg' ), 'orchard' => array( 'Glass Orchard', 'tt1000002', '/orchard.jpg' ) ),
	'races'    => array( 'best-picture' => array( 'harbor', 'orchard' ), 'best-director' => array( array( 'orchard', 'Ana Reyes' ) ), 'best-casting' => array( array( 'harbor', 'Lena Frost' ) ) ),
);
$with = $GLOBALS['hooks']['lunara_ballot_file'];

same( $with( $file ), $file, 'Before the day the file stays as it is' );

AAT_Nominees::$live = array(
	'ceremony' => 99,
	'year'     => 2026,
	'races'    => array( // The Academy has its own order of the races.
		'best-original-song' => array( row( 'New Pier', 'tt1000009', array( 'Kim Lund' ), 'The Long Tide' ) ),
		'best-director'      => array( row( 'Amber Harbor', 'tt1000001', array( 'Paul North' ) ), row( 'New Pier', 'tt1000009', array( 'Ida Holm', 'Tom Frost', 'Kim Lund' ) ), row( 'Lost Film', '', array( 'Otto Vale', 'Ana Reyes' ) ) ),
		'best-picture'       => array( row( 'Amber Harbor', 'tt1000001', array( 'Jo Lane', 'Max Lane' ) ), row( 'New Pier', 'tt1000009', array( 'Jo Lane' ) ) ),
		'best-sound'         => array( row( 'New Pier', 'tt1000009', array( 'Jo Lane' ) ) ),
	),
);
$new = $with( $file );
same( array( $new['nominees'], 1 === preg_match( '/^[b-z]$/', $new['letter'] ), $new['year'] ), array( true, true, 2027 ), 'The names are the nominees, and a ballot that a reader sent before cannot fill them' );
same( seen( $new ), array(
	'best-picture'       => array( 'Amber Harbor', 'New Pier' ),
	'best-director'      => array( 'Amber Harbor Paul North', 'New Pier Ida Holm, Tom Frost and Kim Lund', 'Lost Film Otto Vale and Ana Reyes' ),
	'best-original-song' => array( 'New Pier “The Long Tide”' ),
	'best-sound'         => array( 'New Pier' ),
), 'The races keep the order of the file and the new ones follow. A film stands alone where the film is nominated, and a race that the list does not have goes' );
same( $new['films']['harbor'], $file['films']['harbor'], 'A film that the file knows keeps its poster, which an eye chose' );
same( array( $new['films']['tt1000009'], $new['films']['film-lost-film'] ), array( array( 'New Pier', 'tt1000009', '/tt1000009.jpg' ), array( 'Lost Film', '', '' ) ), 'A new film comes with its number and its poster, and a film without a number still has its name' );

AAT_Nominees::$live['races']['best-director'][2]['tt'] = 'tt1000010';
same( $with( $file )['letter'], $new['letter'], 'A number that comes later moves no name, so a ballot that a reader sent stays right' );
$all = AAT_Nominees::$live['races'];
AAT_Nominees::$live['races']['best-picture'] = array_reverse( $all['best-picture'] );
same( $with( $file )['letter'] === $new['letter'], false, 'With other places, an old ballot cannot fill the names' );
AAT_Nominees::$live['races'] = $all;

AAT_Nominees::$live['year'] = 2025;
same( $with( $file ), $file, 'The nominees of another year do not come into this ballot' );

echo "Nominees of the plugin on the ballot: {$checks} checks passed.\n";
