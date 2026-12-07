<?php
/**
 * An untouched Journal save adds no default rows.
 *
 * Run: php tests/editor-default-rows-runtime.php
 *
 * The real Journal save handler from inc/journal-cpt.php and the real trailer
 * save handler from inc/trailers.php run. Each used to write a row for every
 * control on each save, so an entry that was opened and saved gained seven
 * rows that hold only defaults. The readers assume those defaults for a
 * missing row, which the test checks through the real trailer readers.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

$GLOBALS['default_row_types'] = array( 1 => 'journal', 2 => 'journal', 3 => 'journal', 4 => 'review' );

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function __( $text ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function esc_url_raw( $url ) { return trim( (string) $url ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function wp_verify_nonce( $nonce ) { return 'nonce-ok' === $nonce; }
function current_user_can() { return true; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function get_post_type( $post_id ) { return isset( $GLOBALS['default_row_types'][ $post_id ] ) ? $GLOBALS['default_row_types'][ $post_id ] : false; }
function is_admin() { return true; }
// Journal Foundation owns the kicker, the signal note and the Journal flag, as on the live site.
function lunara_journal_foundation_is_active() { return true; }

fpf_extract( 'inc/helpers.php', 'lunara_update_post_meta_unless_default' );
fpf_extract( 'inc/journal-cpt.php', 'lunara_journal_meta_box_save' );
require dirname( __DIR__ ) . '/inc/trailers.php';

/** What the browser posts for the two boxes. An unticked checkbox posts nothing. */
function default_rows_save( $post_id, $fields = array() ) {
	$form = array(
		'lunara_journal_meta_nonce' => 'nonce-ok',
		'lunara_trailer_meta_nonce' => 'nonce-ok',
		'lunara_home_feature_order' => '0',
		'lunara_trailer_url'        => '',
		'lunara_trailer_placement'  => 'after_first_paragraph',
		'lunara_trailer_label'      => '',
		'lunara_trailer_credit'     => '',
		'lunara_trailer_note'       => '',
	);
	$_POST = array_merge( $form, $fields );
	if ( 'journal' === get_post_type( $post_id ) ) {
		lunara_journal_meta_box_save( $post_id );
	}
	lunara_trailer_meta_box_save( $post_id );
	$_POST = array();
}

function default_rows( $post_id ) {
	return isset( $GLOBALS['fpf_meta'][ $post_id ] ) ? $GLOBALS['fpf_meta'][ $post_id ] : array();
}

// 1. An entry with no rows, saved untouched.
$stored = array( 'journal_dek' => 'A stored dek.' );
$GLOBALS['fpf_meta'][1] = $stored;
default_rows_save( 1 );
fpf_check( $stored === default_rows( 1 ), 'An untouched save adds no row to the entry.' );
fpf_check( 'after_first_paragraph' === lunara_get_trailer_placement( 1 ) && '' === lunara_get_trailer_url( 1 ) && ! lunara_post_has_trailer( 1 ), 'The trailer readers give the defaults for the missing rows.' );
default_rows_save( 4 );
fpf_check( array() === default_rows( 4 ), 'An untouched save adds no trailer row to a Review.' );

// 2. An edit is stored, and a later clear is stored too.
default_rows_save( 1, array( 'lunara_home_featured' => '1', 'lunara_home_feature_order' => '3', 'lunara_trailer_url' => 'https://www.youtube.com/watch?v=EDITOR0001', 'lunara_trailer_placement' => 'end', 'lunara_trailer_label' => 'Teaser' ) );
$rows = default_rows( 1 );
fpf_check( '1' === $rows['_lunara_home_featured'] && '3' === $rows['_lunara_home_feature_order'], 'A pin and its order are stored.' );
fpf_check( 'https://www.youtube.com/watch?v=EDITOR0001' === $rows['_lunara_trailer_url'] && 'end' === $rows['_lunara_trailer_placement'] && 'Teaser' === $rows['_lunara_trailer_label'], 'A trailer, its placement and its label are stored.' );
fpf_check( ! isset( $rows['_lunara_trailer_credit'] ) && ! isset( $rows['_lunara_trailer_note'] ), 'The controls left at their default still have no row.' );
fpf_check( 'end' === lunara_get_trailer_placement( 1 ) && lunara_post_has_trailer( 1 ), 'The readers follow the stored values.' );

default_rows_save( 1 );
$rows = default_rows( 1 );
fpf_check( '0' === $rows['_lunara_home_featured'] && '0' === $rows['_lunara_home_feature_order'], 'Removing the pin is stored over the existing rows.' );
fpf_check( '' === $rows['_lunara_trailer_url'] && 'after_first_paragraph' === $rows['_lunara_trailer_placement'] && '' === $rows['_lunara_trailer_label'], 'Clearing the trailer is stored over the existing rows.' );
fpf_check( ! lunara_post_has_trailer( 1 ) && 'after_first_paragraph' === lunara_get_trailer_placement( 1 ), 'The readers follow the clear.' );

// 3. Rows an older save already wrote stay as they are.
$older = array( '_lunara_home_featured' => '0', '_lunara_home_feature_order' => '0', '_lunara_trailer_url' => '', '_lunara_trailer_label' => '', '_lunara_trailer_credit' => '', '_lunara_trailer_note' => '', '_lunara_trailer_placement' => 'after_first_paragraph' );
$GLOBALS['fpf_meta'][2] = $older;
default_rows_save( 2 );
fpf_check( $older === default_rows( 2 ), 'An entry that already holds default rows keeps them unchanged.' );

// 4. One value that differs writes one row.
default_rows_save( 3, array( 'lunara_trailer_placement' => 'after_hero' ) );
fpf_check( array( '_lunara_trailer_placement' => 'after_hero' ) === default_rows( 3 ), 'A changed placement writes its row and no other.' );
default_rows_save( 3, array( 'lunara_trailer_placement' => 'not-an-option' ) );
fpf_check( array( '_lunara_trailer_placement' => 'after_first_paragraph' ) === default_rows( 3 ), 'An unknown placement is stored as the default over the existing row.' );

fpf_summary( 'Editor default rows' );
