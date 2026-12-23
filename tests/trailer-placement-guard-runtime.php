<?php
/**
 * A program cannot put the retired default placement on a new draft.
 *
 * Run: php tests/trailer-placement-guard-runtime.php
 *
 * The real guard and the real Trailer box save handler from inc/trailers.php
 * run against a small meta store that calls the metadata filters in the same
 * place as WordPress does.
 */
define( 'ABSPATH', __DIR__ );

$GLOBALS['tpg_types']   = array( 1 => 'journal', 2 => 'review', 3 => 'journal', 4 => 'page', 5 => 'journal', 6 => 'journal' );
$GLOBALS['tpg_meta']    = array();
$GLOBALS['tpg_filters'] = array();
$GLOBALS['tpg_failed']  = 0;

function add_action() {}
function add_shortcode() {}
function add_filter( $hook, $callback ) { $GLOBALS['tpg_filters'][ $hook ][] = $callback; }
function __( $text ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function esc_url_raw( $url ) { return trim( (string) $url ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return sanitize_text_field( $value ); }
function wp_unslash( $value ) { return $value; }
function wp_verify_nonce( $nonce ) { return 'nonce-ok' === $nonce; }
function current_user_can() { return true; }
function get_post_type( $post_id ) { return $GLOBALS['tpg_types'][ $post_id ]; }
function get_post_meta( $post_id, $key ) { return $GLOBALS['tpg_meta'][ $post_id ][ $key ] ?? ''; }
function metadata_exists( $type, $post_id, $key ) { return isset( $GLOBALS['tpg_meta'][ $post_id ][ $key ] ); }

function tpg_filter( $hook, $post_id, $key, $value ) {
	$check = null;
	foreach ( $GLOBALS['tpg_filters'][ $hook ] ?? array() as $callback ) {
		$check = $callback( $check, $post_id, $key, $value );
	}
	return $check;
}
function add_post_meta( $post_id, $key, $value ) {
	$check = tpg_filter( 'add_post_metadata', $post_id, $key, $value );
	if ( null !== $check ) {
		return $check;
	}
	$GLOBALS['tpg_meta'][ $post_id ][ $key ] = $value;
	return 1;
}
function update_post_meta( $post_id, $key, $value ) {
	$check = tpg_filter( 'update_post_metadata', $post_id, $key, $value );
	if ( null !== $check ) {
		return (bool) $check;
	}
	if ( ! metadata_exists( 'post', $post_id, $key ) ) {
		return add_post_meta( $post_id, $key, $value );
	}
	if ( get_post_meta( $post_id, $key ) === $value ) {
		return false;
	}
	$GLOBALS['tpg_meta'][ $post_id ][ $key ] = $value;
	return true;
}
function lunara_update_post_meta_unless_default( $post_id, $key, $value, $default = '' ) {
	return ( $value === $default && ! metadata_exists( 'post', $post_id, $key ) ) ? false : update_post_meta( $post_id, $key, $value );
}
function tpg_check( $ok, $label ) {
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	$GLOBALS['tpg_failed'] += $ok ? 0 : 1;
}

require dirname( __DIR__ ) . '/inc/trailers.php';

$key = '_lunara_trailer_placement';

tpg_check( false !== update_post_meta( 1, $key, 'after_first_paragraph' ) && 'end' === get_post_meta( 1, $key ), 'A program that sends the retired default to a new Journal draft stores end.' );
tpg_check( true === update_post_meta( 1, $key, 'after_first_paragraph' ) && 'end' === get_post_meta( 1, $key ), 'A repeated write reports success and keeps end.' );
add_post_meta( 2, $key, 'after_first_paragraph' );
tpg_check( 'end' === get_post_meta( 2, $key ), 'The same is true for a Review and for an added row.' );

foreach ( array( 'replace_hero', 'after_second_paragraph', 'after_hero', 'manual', 'end' ) as $placement ) {
	update_post_meta( 3, $key, $placement );
	tpg_check( $placement === get_post_meta( 3, $key ), "A program can store $placement." );
}

update_post_meta( 4, $key, 'after_first_paragraph' );
tpg_check( 'after_first_paragraph' === get_post_meta( 4, $key ), 'Other post types are left alone.' );

$_POST = array(
	'lunara_trailer_meta_nonce' => 'nonce-ok',
	'lunara_trailer_placement'  => 'after_first_paragraph',
);
lunara_trailer_meta_box_save( 5 );
$_POST = array();
tpg_check( 'after_first_paragraph' === get_post_meta( 5, $key ), 'The Trailer box stores the placement that the editor chose.' );
update_post_meta( 5, $key, 'after_first_paragraph' );
tpg_check( 'after_first_paragraph' === get_post_meta( 5, $key ), 'A later program write does not remove that choice.' );
update_post_meta( 6, $key, 'after_first_paragraph' );
tpg_check( 'end' === get_post_meta( 6, $key ), 'The guard is active again after the box saved.' );

exit( $GLOBALS['tpg_failed'] ? 1 : 0 );
