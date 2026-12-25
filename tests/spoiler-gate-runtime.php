<?php
/**
 * The notice before a full spoiler review, and the way to it below the review without spoilers.
 * The functions are the real ones of inc/review-rendering.php.
 *
 * php tests/spoiler-gate-runtime.php
 */

define( 'ABSPATH', __DIR__ . '/' );

// 7 and 9 are full spoiler reviews of tt1. 8 is the review of tt1 without spoilers. 10 has no number of a film.
$meta  = array(
	7  => array( '_lunara_review_spoiler_mode' => 'full_spoiler', 'tt' => 'tt1' ),
	8  => array( 'tt' => 'tt1' ),
	9  => array( '_lunara_review_spoiler_mode' => 'full_spoiler', 'tt' => 'tt1' ),
	10 => array( '_lunara_review_spoiler_mode' => 'full_spoiler' ),
	11 => array( '_lunara_spoiler_review_url' => 'https://example.test/full/?a=1&b=2', '_lunara_spoiler_review_label' => 'Read <all> of it' ),
	12 => array(),
);
$asked = array();
function __( $text ) { return $text; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function esc_url_raw( $value ) { return (string) $value; }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function get_permalink( $id ) { return 'https://example.test/reviews/' . $id . '/'; }
function get_the_title( $id ) { return 'Review ' . $id; }
function get_post_meta( $id, $key ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function lunara_get_review_imdb_title_id( $id ) { return $GLOBALS['meta'][ $id ]['tt'] ?? ''; }
function lunara_get_spoiler_review_category_ids() { return array(); }
function get_posts( $args ) {
	$GLOBALS['asked'][] = $args;
	$found = array();
	foreach ( $GLOBALS['meta'] as $id => $values ) {
		if ( in_array( $id, $args['post__not_in'], true ) ) { continue; }
		foreach ( $args['meta_query'] as $query ) {
			if ( ! is_array( $query ) ) { continue; }
			$value = '_lunara_imdb_title_id' === $query['key'] ? ( $values['tt'] ?? '' ) : ( $values[ $query['key'] ] ?? '' );
			if ( $value !== $query['value'] ) { continue 2; }
		}
		$found[] = $id;
	}
	return $found;
}

$source = file_get_contents( dirname( __DIR__ ) . '/inc/review-rendering.php' );
foreach ( array( 'lunara_is_full_spoiler_review', 'lunara_get_linked_spoiler_review', 'lunara_get_spoiler_free_review', 'lunara_render_full_spoiler_review_warning', 'lunara_render_spoiler_review_bridge' ) as $name ) {
	if ( ! preg_match( '/^([ \t]*)function ' . $name . '\(.*?^\1}$/ms', $source, $found ) ) {
		fwrite( STDERR, "No function $name\n" );
		exit( 1 );
	}
	eval( $found[0] );
}

$checks = 0;
function same( $seen, $wanted, $message ) {
	++$GLOBALS['checks'];
	if ( $seen !== $wanted ) {
		fwrite( STDERR, $message . "\nseen:   " . var_export( $seen, true ) . "\nwanted: " . var_export( $wanted, true ) . "\n" );
		exit( 1 );
	}
}
function read( $html ) {
	$page = new DOMDocument();
	libxml_use_internal_errors( true );
	$page->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>' );
	return new DOMXPath( $page );
}

same( array( lunara_render_full_spoiler_review_warning( 8 ), lunara_render_full_spoiler_review_warning( 0 ) ), array( '', '' ), 'A review without spoilers has no notice.' );
same( count( $asked ), 0, 'A review without spoilers asks the database nothing for it.' );

$gate = read( lunara_render_full_spoiler_review_warning( 7 ) );
same( $gate->evaluate( 'string(//aside[@id="lunara-spoiler-gate"]//a/@href)' ), 'https://example.test/reviews/8/', 'The link leads to the review of the same film without spoilers, never to another full spoiler review.' );
same( array( $gate->evaluate( 'count(//button[@hidden and @type="button"])' ), $gate->evaluate( 'string(//button/@aria-controls)' ) ), array( 1.0, 'lunara-review-text' ), 'Without a script no button shows, because it could do nothing.' );
same( array( $gate->evaluate( 'name(//aside/following-sibling::*[1])' ), $gate->evaluate( 'name(//aside/following-sibling::*[2])' ), $gate->evaluate( 'count(//aside/following-sibling::*)' ) ), array( 'style', 'script', 2.0 ), 'The rule and the script stand directly after the notice, before the text.' );
same( $gate->evaluate( 'count(//script[@data-jetpack-boost="ignore"])' ), 1.0, 'No optimizer moves the script to the end of the page.' );

$asked = array();
same( read( lunara_render_full_spoiler_review_warning( 10 ) )->evaluate( 'count(//a)' ), 0.0, 'Without the number of the film there is no link, because it would lead to another film.' );
same( count( $asked ), 0, 'Then the database is not asked either.' );

same( lunara_render_spoiler_review_bridge( 7 ), '', 'A full spoiler review does not lead to itself.' );
same( lunara_render_spoiler_review_bridge( 12 ), '', 'A review without a companion has no way to one.' );
same( read( lunara_render_spoiler_review_bridge( 8 ) )->evaluate( 'string(//a/@href)' ), 'https://example.test/reviews/7/', 'The review without spoilers leads to its companion.' );
$own = read( lunara_render_spoiler_review_bridge( 11 ) );
same( array( $own->evaluate( 'string(//a/@href)' ), trim( $own->evaluate( 'string(//a)' ) ), $own->evaluate( 'count(//all)' ) ), array( 'https://example.test/full/?a=1&b=2', 'Read <all> of it', 0.0 ), 'The address and the words that the desk typed win, as text.' );

echo "Spoiler gate: $checks checks passed.\n";
