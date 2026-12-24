<?php
/**
 * A changed poster reaches the page (5.4.1).
 *
 * The site's own poster for an IMDb id is remembered in the object cache. It
 * was remembered without an end time, and a new poster on a review did not
 * remove it, so the Debrief kept the old one. The real inc/debrief.php runs
 * here, with its hooks, on a store that calls them in the order WordPress does.
 *
 * Run: php tests/title-poster-cache-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['hooks']   = array();
$GLOBALS['cache']   = array();
$GLOBALS['posts']   = array();
$GLOBALS['lookups'] = 0;

function add_action( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = array( $callback, $args ); }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {}
function add_shortcode( $tag, $callback ) {}
function do_action( $hook, ...$values ) {
	foreach ( $GLOBALS['hooks'][ $hook ] ?? array() as $entry ) {
		if ( is_string( $entry[0] ) && 0 === strpos( $entry[0], 'lunara_title_poster_site_' ) ) {
			$entry[0]( ...array_slice( $values, 0, $entry[1] ) );
		}
	}
}
function __( $text, $domain = null ) { return $text; }

function wp_cache_get( $key, $group = '', $force = false, &$found = null ) {
	$found = isset( $GLOBALS['cache'][ $group ][ $key ] );
	return $found ? $GLOBALS['cache'][ $group ][ $key ]['value'] : false;
}
function wp_cache_set( $key, $value, $group = '', $expire = 0 ) { $GLOBALS['cache'][ $group ][ $key ] = array( 'value' => $value, 'expire' => $expire ); return true; }
function wp_cache_delete( $key, $group = '' ) { unset( $GLOBALS['cache'][ $group ][ $key ] ); return true; }

function post_type_exists( $type ) { return in_array( $type, array( 'review', 'movie', 'journal' ), true ); }
function get_post_type( $id = null ) { return $GLOBALS['posts'][ $id ]['type'] ?? false; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['posts'][ $id ]['meta'][ $key ] ?? ''; }
function get_the_post_thumbnail_url( $id, $size = '' ) { return $GLOBALS['posts'][ $id ]['meta']['_thumbnail_id'] ?? ''; }
function get_posts( $args ) {
	++$GLOBALS['lookups'];
	foreach ( $GLOBALS['posts'] as $id => $post ) {
		if ( $args['post_type'] === $post['type'] && 'publish' === $post['status'] && $args['meta_value'] === ( $post['meta'][ $args['meta_key'] ] ?? null ) ) {
			return array( $id );
		}
	}
	return array();
}

// The order of WordPress: one hook before the write, one after it.
function test_write_meta( $id, $key, $value ) {
	$new = ! isset( $GLOBALS['posts'][ $id ]['meta'][ $key ] );
	if ( ! $new ) { do_action( 'update_post_meta', 1, $id, $key, $value ); }
	$GLOBALS['posts'][ $id ]['meta'][ $key ] = $value;
	do_action( $new ? 'added_post_meta' : 'updated_post_meta', 1, $id, $key, $value );
}
function test_remove_meta( $id, $key ) {
	$value = $GLOBALS['posts'][ $id ]['meta'][ $key ] ?? '';
	do_action( 'delete_post_meta', array( 1 ), $id, $key, $value );
	unset( $GLOBALS['posts'][ $id ]['meta'][ $key ] );
	do_action( 'deleted_post_meta', array( 1 ), $id, $key, $value );
}
function test_status( $id, $status ) {
	$old = $GLOBALS['posts'][ $id ]['status'];
	$GLOBALS['posts'][ $id ]['status'] = $status;
	do_action( 'transition_post_status', $status, $old, (object) array( 'ID' => $id, 'post_type' => $GLOBALS['posts'][ $id ]['type'] ) );
}
function test_delete( $id ) {
	do_action( 'before_delete_post', $id, (object) array( 'ID' => $id ) );
	unset( $GLOBALS['posts'][ $id ] );
}

require dirname( __DIR__ ) . '/inc/debrief.php';

$checks = 0;
$assert = static function ( $condition, $message ) use ( &$checks ) {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	++$checks;
};
$poster = static function ( $tt = 'tt21285562' ) { return lunara_get_title_poster_url_from_site( $tt ); };
$tmdb   = 'https://image.tmdb.org/t/p/original/';

$GLOBALS['posts'][10] = array( 'type' => 'review', 'status' => 'publish', 'meta' => array( '_lunara_imdb_title_id' => 'tt21285562', '_lunara_tmdb_poster_url' => $tmdb . 'spanish.jpg' ) );
$GLOBALS['posts'][11] = array( 'type' => 'review', 'status' => 'publish', 'meta' => array( '_lunara_imdb_title_id' => 'tt0477348', '_lunara_tmdb_poster_url' => $tmdb . 'other.jpg' ) );

// What an older theme stored, without an end time, is not read again.
$GLOBALS['cache']['lunara_title_poster_site']['tt21285562'] = array( 'value' => $tmdb . 'stored-before.jpg', 'expire' => 0 );
$assert( $tmdb . 'spanish.jpg' === $poster(), 'an answer of an older theme is left behind' );

// The answer is still remembered, and for a limited time.
$assert( $tmdb . 'other.jpg' === $poster( 'tt0477348' ), 'the second film has its own poster' );
$before = $GLOBALS['lookups'];
$assert( $tmdb . 'spanish.jpg' === $poster() && $before === $GLOBALS['lookups'], 'a second request asks the cache, not the database' );
$ends = array_column( $GLOBALS['cache'][ LUNARA_TITLE_POSTER_SITE_CACHE ], 'expire' );
$assert( 2 === count( $ends ) && min( $ends ) > 0 && max( $ends ) <= DAY_IN_SECONDS, 'each answer ends in a day or less' );

// A new poster, written with no save of the review, is on the page at once.
test_write_meta( 10, '_lunara_tmdb_poster_url', $tmdb . 'us.jpg' );
$assert( $tmdb . 'us.jpg' === $poster(), 'a new poster replaces the remembered one' );
$assert( ! isset( $GLOBALS['cache']['lunara_title_poster_site']['tt21285562'] ), 'the old answer is removed too, for a theme that goes back a version' );
$before = $GLOBALS['lookups'];
$assert( $tmdb . 'other.jpg' === $poster( 'tt0477348' ) && $before === $GLOBALS['lookups'], 'the other films stay remembered' );
test_write_meta( 10, '_lunara_score', '2' );
$assert( $tmdb . 'us.jpg' === $poster() && $before === $GLOBALS['lookups'], 'a score does not cost a new lookup' );

// Without a poster address, the featured image answers, and follows its own changes.
test_remove_meta( 10, '_lunara_tmdb_poster_url' );
$assert( '' === $poster(), 'a removed poster is gone' );
test_write_meta( 10, '_thumbnail_id', 'https://lunara.test/first.jpg' );
$assert( 'https://lunara.test/first.jpg' === $poster(), 'a new featured image answers' );
test_write_meta( 10, '_thumbnail_id', 'https://lunara.test/second.jpg' );
$assert( 'https://lunara.test/second.jpg' === $poster(), 'a changed featured image answers' );

// A corrected IMDb id frees both films.
$assert( '' === $poster( 'tt0000042' ), 'no film has the new id yet' );
test_write_meta( 10, '_lunara_imdb_title_id', 'tt0000042' );
$assert( '' === $poster() && 'https://lunara.test/second.jpg' === $poster( 'tt0000042' ), 'the poster moves with the IMDb id' );
test_write_meta( 10, '_lunara_imdb_title_id', 'tt21285562' );

// Only published posts answer: a draft that goes live, and one that goes away.
$GLOBALS['posts'][12] = array( 'type' => 'movie', 'status' => 'draft', 'meta' => array( 'imdb_title_id' => 'TT0000099', 'tmdb_poster_url' => $tmdb . 'film.jpg' ) );
$GLOBALS['posts'][13] = array( 'type' => 'movie', 'status' => 'publish', 'meta' => array( 'imdb_title_id' => 'tt0000099', 'tmdb_poster_url' => $tmdb . 'film-page.jpg' ) );
$GLOBALS['posts'][14] = array( 'type' => 'review', 'status' => 'draft', 'meta' => array( '_lunara_imdb_title_id' => 'tt0000099', '_lunara_tmdb_poster_url' => $tmdb . 'review.jpg' ) );
$assert( $tmdb . 'film-page.jpg' === $poster( 'tt0000099' ), 'the film page answers while the review is a draft' );
test_write_meta( 13, 'tmdb_poster_url', $tmdb . 'film-page-2.jpg' );
$assert( $tmdb . 'film-page-2.jpg' === $poster( 'tt0000099' ), 'a new poster on a film page answers' );
test_status( 14, 'publish' );
$assert( $tmdb . 'review.jpg' === $poster( 'tt0000099' ), 'the review answers as soon as it is published' );
test_status( 14, 'trash' );
$assert( $tmdb . 'film-page-2.jpg' === $poster( 'tt0000099' ), 'the film page answers again when the review is gone' );
test_delete( 13 );
$assert( '' === $poster( 'tt0000099' ), 'a deleted film page does not answer' );

// Other content and writes without a post do nothing.
$GLOBALS['posts'][15] = array( 'type' => 'journal', 'status' => 'publish', 'meta' => array( '_lunara_imdb_title_id' => 'tt0477348' ) );
$before = $GLOBALS['lookups'];
test_write_meta( 15, '_thumbnail_id', '5' );
do_action( 'deleted_post_meta', array( 1 ), null, '_thumbnail_id', '5' );
$assert( $tmdb . 'other.jpg' === $poster( 'tt0477348' ) && $before === $GLOBALS['lookups'], 'an article does not touch the poster of a film' );

fwrite( STDOUT, "Title poster cache: {$checks} checks, a changed poster reaches the page.\n" );
