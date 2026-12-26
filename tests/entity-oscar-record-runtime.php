<?php
/**
 * The Oscar record on the film pages (/film/) and talent pages (/talent/).
 *
 * Run: php tests/entity-oscar-record-runtime.php
 *
 * Both pages read the Oscars Ledger, so they tell the same record as the
 * Oscars page of the film or person: a name that was never an official nominee
 * stands there with a mark and no number holds it, every nominee of an award
 * has it on their own page, and a correction of the Ledger shows at once.
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'ARRAY_A', 'ARRAY_A' );

$checks = 0;
function check( $condition, $message ) { global $checks; ++$checks; if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); } }

function add_action() {}
function add_filter() {}
function __( $text ) { return $text; }
function _n( $single, $plural, $number ) { return 1 === (int) $number ? $single : $plural; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( $url ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function number_format_i18n( $number ) { return number_format( $number ); }
function home_url( $path = '/' ) { return 'https://example.test' . $path; }
function maybe_unserialize( $value ) { return $value; }
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function get_post_type_archive_link( $type ) { return home_url( '/' . $type . '/' ); }
function get_permalink( $id ) { return home_url( '/' . $GLOBALS['town'][ $id ][0] . '/' . $id . '/' ); }
function get_the_title( $id ) { return $GLOBALS['town'][ $id ][2]; }
function get_post_meta( $id, $key, $single = false ) { return '_lunara_entity_id' === $key ? $GLOBALS['town'][ $id ][1] : ''; }
function get_the_ID() { return $GLOBALS['page']; }
function is_singular( $type ) { return $type === $GLOBALS['town'][ $GLOBALS['page'] ][0]; }
function has_post_thumbnail( $id = null ) { return false; }
function _prime_post_caches( $ids ) { $GLOBALS['primed'][] = $ids; }

// Post ID => type, IMDb number, title, status.
$GLOBALS['town'] = array(
	11 => array( 'movie', 'tt0000011', 'The Lamp', 'publish' ),
	12 => array( 'movie', 'tt0000012', 'Harbor', 'draft' ),
	13 => array( 'movie', 'tt0000013', 'Not in the Ledger', 'publish' ),
	21 => array( 'person', 'nm0000021', 'Ada Villiers', 'publish' ),
	22 => array( 'person', 'NM0000022 ', 'Omar Reyes', 'publish' ),
	23 => array( 'person', 'nm0000023', 'Nina Holt', 'publish' ),
	24 => array( 'person', 'nm0000021', 'Ada Villiers, a second post', 'publish' ),
	25 => array( 'person', 'co0000025', 'A studio', 'publish' ),
);

/** The query that finds the pages for the names of a record. */
$GLOBALS['wpdb'] = new class() {
	public $posts    = 'wp_posts';
	public $postmeta = 'wp_postmeta';
	public $asked    = 0;
	public function prepare( $sql, $values ) { return array( $sql, $values ); }
	public function get_results( $query, $output ) {
		++$this->asked;
		list( $sql, $values ) = $query;
		check( substr_count( $sql, '%s' ) === count( $values ), 'Each value of the query has its place.' );
		$type  = array_pop( $values );
		$found = array();
		foreach ( $GLOBALS['town'] as $id => $post ) {
			if ( $type === $post[0] && 'publish' === $post[3] && in_array( strtolower( trim( $post[1] ) ), $values, true ) ) {
				$found[] = array( 'ledger_id' => strtolower( trim( $post[1] ) ), 'post_id' => (string) $id );
			}
		}
		return array_reverse( $found ); // ORDER BY p.ID DESC
	}
};

/** One rule says what counts, and one function names a category for its year. */
final class AAT_Read_API {
	public static function is_nomination( $row ) { return ! empty( $row['winner'] ) || false === strpos( $row['note'], 'NOT AN OFFICIAL' ); }
	public static function category_name( $category, $ceremony = 0 ) { return 'ART DIRECTION' === $category && $ceremony < 85 ? 'Art Direction' : ucwords( strtolower( 'ART DIRECTION' === $category ? 'PRODUCTION DESIGN' : $category ) ); }
}

/** The newest ceremony first, as the plugin gives them. */
$GLOBALS['ledger'] = array(
	array( 'ceremony' => '90', 'year' => '2017', 'canonical_category' => 'ART DIRECTION', 'film_id' => 'tt0000012', 'nominee_ids' => 'nm0000021', 'winner' => '0', 'note' => '' ),
	array( 'ceremony' => '7', 'year' => '1934', 'canonical_category' => 'ACTRESS', 'film_id' => 'tt0000011', 'nominee_ids' => 'nm0000021', 'winner' => '0', 'note' => 'THIS IS NOT AN OFFICIAL NOMINATION.' ),
	array( 'ceremony' => '7', 'year' => '1934', 'canonical_category' => 'ART DIRECTION', 'film_id' => 'tt0000011', 'nominee_ids' => 'nm0000022|nm0000099|nm0000021', 'winner' => '1', 'note' => '' ),
	array( 'ceremony' => '7', 'year' => '1934', 'canonical_category' => 'SOUND', 'film_id' => 'tt0000011', 'nominee_ids' => 'co0000025', 'winner' => '0', 'note' => '' ),
	array( 'ceremony' => '6', 'year' => '1932/33', 'canonical_category' => 'DIRECTING', 'film_id' => 'tt0000011|tt0000012', 'nominee_ids' => 'nm0000022', 'winner' => '0', 'note' => '' ),
);
final class Town_Ledger {
	public function get_entity_rows( $entity, $id ) {
		list( $field, $kind ) = array( 'title' => array( 'film_id', 'tt' ), 'name' => array( 'nominee_ids', 'nm' ) )[ $entity ];
		return 0 !== strpos( $id, $kind ) ? array() : array_values( array_filter( $GLOBALS['ledger'], static fn( $row ) => in_array( $id, explode( '|', $row[ $field ] ), true ) ) );
	}
}
function lunara_oscars_reader() { return $GLOBALS['reader']; }
$GLOBALS['reader'] = new Town_Ledger();

require dirname( __DIR__ ) . '/inc/entity-surfaces.php';

/** @return string[] The lines of a record, as a reader sees them, and first its two numbers. */
function town_record( $id ) {
	$rows = 'movie' === $GLOBALS['town'][ $id ][0] ? lunara_entity_movie_awards( $id ) : lunara_entity_person_awards( $id );
	$html = lunara_entity_render_award_history( $rows, $GLOBALS['town'][ $id ][0] );
	preg_match_all( '#<p class="lunara-entity-awards-tally">.*?</p>|<li.*?</li>#s', $html, $parts );
	return array_map( static fn( $part ) => trim( preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( $part ) ) ) ), $parts[0] );
}

check(
	array(
		'3 nominations · 1 win',
		'1932/33 Directing Omar Reyes Nominee',
		'1934 Actress Ada Villiers Not official',
		'1934 Sound Nominee',
		'1934 Art Direction Omar Reyes Ada Villiers WINNER',
	) === town_record( 11 ),
	'A film: the oldest award first, only official nominations in the number, and every nominee with a page in the order of the credit. Got ' . json_encode( town_record( 11 ), JSON_UNESCAPED_UNICODE )
);
check(
	array( '2 nominations · 1 win', '1934 Actress The Lamp Not official', '1934 Art Direction The Lamp WINNER', '2017 Production Design Nominee' ) === town_record( 21 ),
	'A person who is the third name of an award has it too, and a film without a published page has no link. Got ' . json_encode( town_record( 21 ), JSON_UNESCAPED_UNICODE )
);
check( '2 nominations · 1 win' === town_record( 22 )[0], 'The number of a post is read in any case and without spaces.' );
foreach ( array( 13, 23, 25 ) as $id ) {
	check( array() === town_record( $id ), 'A film, a person or a studio that the Ledger does not know has no record: ' . $GLOBALS['town'][ $id ][2] );
}

$GLOBALS['wpdb']->asked = 0;
$GLOBALS['primed']      = array();
$html                   = lunara_entity_render_award_history( lunara_entity_movie_awards( 11 ), 'movie' );
check( 1 === $GLOBALS['wpdb']->asked && array( array( 21, 22 ) ) === array_map( static function ( $ids ) { sort( $ids ); return $ids; }, $GLOBALS['primed'] ), 'One question finds all pages of a record, and they are loaded together.' );
check( false !== strpos( $html, 'href="https://example.test/person/21/"' ) && false === strpos( $html, '/person/24/' ), 'With two posts of one person, the link leads to the first.' );

// What a search engine reads.
$GLOBALS['page'] = 11;
ob_start();
lunara_entity_output_schema();
preg_match( '#<script[^>]*>(.*)</script>#s', (string) ob_get_clean(), $found );
$award = json_decode( $found[1], true )['@graph'][0]['award'];
check(
	array( 'Nominated — Directing (6th Academy Awards, 1932/33)', 'Nominated — Sound (7th Academy Awards, 1934)', 'Won — Art Direction (7th Academy Awards, 1934)', '1 Academy Award wins, 3 nominations' ) === $award,
	'The data for search engines names no nomination that was never official. Got ' . json_encode( $award, JSON_UNESCAPED_UNICODE )
);

// A correction of the Ledger shows at once.
$GLOBALS['ledger'][2]['nominee_ids'] = 'nm0000022|nm0000099|nm0000023';
check( '1 nomination · 0 wins' === town_record( 21 )[0] && '1 nomination · 1 win' === town_record( 23 )[0], 'An award that moves to another person leaves the first page and stands on the second.' );

// Without the plugin, or with one that has no such answer, the pages show no record and ask for nothing.
$GLOBALS['wpdb']->asked = 0;
foreach ( array( null, new stdClass() ) as $reader ) {
	$GLOBALS['reader'] = $reader;
	check( array() === town_record( 11 ) && array() === town_record( 21 ), 'No Ledger, no record.' );
}
check( 0 === $GLOBALS['wpdb']->asked, 'No page is looked up without a record.' );

echo "entity-oscar-record-runtime: {$checks} checks passed\n";
