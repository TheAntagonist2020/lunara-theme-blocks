<?php
/**
 * The featured image publish guard reports every revert, with or without a user.
 *
 * Run: php tests/publish-guard-reporting-runtime.php
 *
 * The real inc/publish-guards.php is loaded, with the real Journal source
 * readers from inc/journal-family.php. Each case saves a post through the real
 * wp_insert_post_data callback and compares the outcome with
 * lunara_featured_image_guard_reason(). No user is logged in unless a case
 * says so, which is how a cron or worker publish runs.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

define( 'MINUTE_IN_SECONDS', 60 );

class WP_Post {
	public $ID            = 0;
	public $post_type     = 'post';
	public $post_status   = 'draft';
	public $post_title    = '';
	public $post_excerpt  = '';
	public $post_content  = '';
	public $guid          = '';
	public function __construct( $values ) {
		foreach ( $values as $key => $value ) {
			$this->$key = $value;
		}
	}
}

$GLOBALS['guard_posts']      = array();
$GLOBALS['guard_files']      = array();
$GLOBALS['guard_thumbnails'] = array();
$GLOBALS['guard_actions']    = array();
$GLOBALS['guard_transients'] = array();
$GLOBALS['guard_user']       = 0;

function add_action() {}
function add_filter() {}
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook, ...$args ) { $GLOBALS['guard_actions'][] = array_merge( array( $hook ), $args ); }
function __( $text ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function esc_url_raw( $value ) { return trim( (string) $value ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function wp_slash( $value ) { return is_array( $value ) ? array_map( 'wp_slash', $value ) : ( is_string( $value ) ? addslashes( $value ) : $value ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function wp_trim_words( $text, $limit = 55, $more = '' ) { return implode( ' ', array_slice( preg_split( '/\s+/', trim( (string) $text ) ), 0, $limit ) ) . $more; }
function wp_basename( $path ) { return basename( (string) $path ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function get_bloginfo( $field = '' ) { return 'UTF-8'; }
function get_post( $post_id ) { return isset( $GLOBALS['guard_posts'][ (int) $post_id ] ) ? $GLOBALS['guard_posts'][ (int) $post_id ] : null; }
function get_post_type( $post_id ) { $post = get_post( $post_id ); return $post ? $post->post_type : false; }
function get_post_thumbnail_id( $post_id ) { return isset( $GLOBALS['guard_thumbnails'][ (int) $post_id ] ) ? $GLOBALS['guard_thumbnails'][ (int) $post_id ] : 0; }
function wp_attachment_is_image( $post_id ) { $post = get_post( $post_id ); return $post && 'attachment' === $post->post_type; }
function get_attached_file( $post_id ) { return isset( $GLOBALS['guard_files'][ (int) $post_id ] ) ? '/srv/uploads/2026/11/' . $GLOBALS['guard_files'][ (int) $post_id ] : ''; }
function wp_get_attachment_url( $post_id ) { return isset( $GLOBALS['guard_files'][ (int) $post_id ] ) ? 'https://lunarafilm.example/wp-content/uploads/2026/11/' . $GLOBALS['guard_files'][ (int) $post_id ] : ''; }
function wp_get_attachment_metadata( $post_id ) { return array(); }
function get_current_user_id() { return $GLOBALS['guard_user']; }
function set_transient( $key, $value, $ttl = 0 ) { $GLOBALS['guard_transients'][ $key ] = $value; return true; }

foreach ( array( 'lunara_journal_field_has_value', 'lunara_journal_source_row_keys', 'lunara_journal_normalize_source_rows', 'lunara_get_journal_source_rows', 'lunara_get_journal_field_value', 'lunara_get_journal_source_items' ) as $guard_function ) {
	fpf_extract( 'inc/journal-family.php', $guard_function );
}
require dirname( __DIR__ ) . '/inc/publish-guards.php';

/**
 * Save a post through the real filter, as wp_update_post() would.
 *
 * @return string The status WordPress would store.
 */
function guard_save( $post_id, $status ) {
	$post = get_post( $post_id );
	$data = array(
		'post_type'   => $post ? $post->post_type : 'journal',
		'post_status' => $status,
		'post_title'  => $post ? $post->post_title : '',
	);
	$out  = lunara_featured_image_guard_filter_post_data( $data, array( 'ID' => $post_id ) );
	return $out['post_status'];
}
function guard_reset_log() {
	$GLOBALS['guard_actions']    = array();
	$GLOBALS['guard_transients'] = array();
	$GLOBALS['fpf_meta_writes']  = array();
}
function guard_blocked_actions() {
	return array_values(
		array_filter(
			$GLOBALS['guard_actions'],
			static function ( $action ) {
				return 'lunara_featured_image_guard_blocked' === $action[0];
			}
		)
	);
}

// Attachments.
$GLOBALS['guard_posts'][201] = new WP_Post( array( 'ID' => 201, 'post_type' => 'attachment', 'post_title' => 'Gremlins 3 teaser still' ) );
$GLOBALS['guard_files'][201] = 'gremlins-teaser.jpg';
$GLOBALS['guard_posts'][202] = new WP_Post( array( 'ID' => 202, 'post_type' => 'attachment', 'post_title' => 'favicon' ) );
$GLOBALS['guard_files'][202] = 'favicon-2.png';
$GLOBALS['guard_posts'][203] = new WP_Post( array( 'ID' => 203, 'post_type' => 'attachment', 'post_title' => 'Stanley Tucci heist portrait' ) );
$GLOBALS['guard_files'][203] = 'tucci-heist.jpg';
$GLOBALS['fpf_meta'][203]    = array( '_lunara_dispatch_image_url' => 'https://cdn.example/tucci-heist.jpg' );
$GLOBALS['guard_posts'][204] = new WP_Post( array( 'ID' => 204, 'post_type' => 'attachment', 'post_title' => 'Still', 'post_content' => 'Via World of Reel' ) );
$GLOBALS['guard_files'][204] = 'still.jpg';

// Journal 10: an editor's own image that passes.
$GLOBALS['guard_posts'][10]      = new WP_Post( array( 'ID' => 10, 'post_type' => 'journal', 'post_title' => 'Gremlins 3 Slides to 2028', 'post_content' => 'Chris Columbus wrote the first one.' ) );
$GLOBALS['guard_thumbnails'][10] = 201;

guard_reset_log();
fpf_check( 0 === get_current_user_id(), 'The cases run with no logged-in user, as a cron publish does.' );
fpf_check( '' === lunara_featured_image_guard_reason( 10 ), 'A passing featured image reports no reason.' );
fpf_check( 'publish' === guard_save( 10, 'publish' ), 'A passing featured image publishes.' );
fpf_check( array() === guard_blocked_actions() && ! metadata_exists( 'post', 10, '_lunara_publish_guard_reason' ), 'A passing publish records nothing.' );

// Journal 11: a placeholder filename.
$GLOBALS['guard_posts'][11]      = new WP_Post( array( 'ID' => 11, 'post_type' => 'journal', 'post_title' => 'Placeholder story' ) );
$GLOBALS['guard_thumbnails'][11] = 202;

guard_reset_log();
$reason = lunara_featured_image_guard_reason( 11 );
fpf_check( 'Blocked placeholder filename: favicon-2.png' === $reason, 'A placeholder filename reports its reason before any save.' );
fpf_check( array() === guard_blocked_actions() && ! metadata_exists( 'post', 11, '_lunara_publish_guard_reason' ), 'Asking for the reason records nothing and fires nothing.' );
fpf_check( 'draft' === guard_save( 11, 'publish' ), 'A placeholder filename keeps a cron publish as a draft.' );
$stored = get_post_meta( 11, '_lunara_publish_guard_reason', true );
fpf_check( is_array( $stored ) && array( 'reason', 'attachment_id', 'at' ) === array_keys( $stored ), 'The revert is stored on the post with reason, attachment and time.' );
fpf_check( $reason === $stored['reason'] && 202 === $stored['attachment_id'], 'The stored reason is the one the reason function reports.' );
fpf_check( 1 === preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $stored['at'] ) && abs( time() - strtotime( $stored['at'] ) ) < 120, 'The stored time is a current GMT ISO 8601 string.' );
fpf_check( array( array( 'lunara_featured_image_guard_blocked', 11, 202, $reason ) ) === guard_blocked_actions(), 'The revert fires the action once with post, attachment and reason.' );
fpf_check( array() === $GLOBALS['guard_transients'], 'With no user there is no per-user notice, and the record does not depend on one.' );

guard_reset_log();
fpf_check( 'draft' === guard_save( 11, 'future' ), 'A scheduled publish is held the same way.' );
fpf_check( 1 === count( guard_blocked_actions() ), 'A held scheduled publish is reported too.' );

guard_reset_log();
fpf_check( 'draft' === guard_save( 11, 'draft' ) && 'pending' === guard_save( 11, 'pending' ), 'A draft or pending save is left alone.' );
fpf_check( array() === guard_blocked_actions() && array() === $GLOBALS['fpf_meta_writes'], 'A save that does not publish records nothing.' );

// Replacing the image clears the old record on the next passing publish.
$GLOBALS['guard_thumbnails'][11] = 201;
guard_reset_log();
fpf_check( '' === lunara_featured_image_guard_reason( 11 ) && 'publish' === guard_save( 11, 'publish' ), 'After the image is replaced the publish passes.' );
fpf_check( ! metadata_exists( 'post', 11, '_lunara_publish_guard_reason' ) && array() === guard_blocked_actions(), 'A passing publish clears the record of the earlier revert.' );

// Journal 12: a Dispatch image whose metadata does not match the entry.
$GLOBALS['guard_posts'][12]      = new WP_Post( array( 'ID' => 12, 'post_type' => 'journal', 'post_title' => 'Clayface Looks Gnarly', 'post_content' => 'A body-horror picture about a Batman villain.' ) );
$GLOBALS['guard_thumbnails'][12] = 203;

guard_reset_log();
$reason = lunara_featured_image_guard_reason( 12 );
fpf_check( 0 === strpos( $reason, 'Possible subject mismatch' ), 'A Dispatch image with too little overlap reports a mismatch.' );
fpf_check( 'draft' === guard_save( 12, 'publish' ), 'The mismatch keeps the publish as a draft.' );
fpf_check( array( array( 'lunara_featured_image_guard_blocked', 12, 203, $reason ) ) === guard_blocked_actions(), 'The mismatch revert is reported with the same reason.' );

// Journal 13: the overlap comes only from source items stored in the older row shape.
$GLOBALS['guard_posts'][13]      = new WP_Post( array( 'ID' => 13, 'post_type' => 'journal', 'post_title' => 'A Thief Goes After the Mona Lisa', 'post_content' => 'Two strangers turn out to be his kids.' ) );
$GLOBALS['guard_thumbnails'][13] = 203;
guard_reset_log();
fpf_check( '' !== lunara_featured_image_guard_reason( 13 ) && 'draft' === guard_save( 13, 'publish' ), 'Without source items the entry and the image share too little.' );
$GLOBALS['fpf_meta'][13] = array_merge(
	isset( $GLOBALS['fpf_meta'][13] ) ? $GLOBALS['fpf_meta'][13] : array(),
	array(
		'journal_source_items'                      => '1',
		'_journal_source_items'                     => 'field_lunara_journal_source_items',
		'journal_source_items_0_source_headline'    => 'Stanley Tucci to Lead Heist Comedy',
		'journal_source_items_0_source_publication' => 'Deadline',
	)
);
guard_reset_log();
fpf_check( '' === lunara_featured_image_guard_reason( 13 ), 'Source items stored as rows count toward the match again.' );
fpf_check( 'publish' === guard_save( 13, 'publish' ), 'The entry now publishes.' );
fpf_check( ! metadata_exists( 'post', 13, '_lunara_publish_guard_reason' ), 'Its earlier revert record is cleared.' );

// Review 14: a blocked source. The mismatch rule is for Journal entries only.
$GLOBALS['guard_posts'][14]      = new WP_Post( array( 'ID' => 14, 'post_type' => 'review', 'post_title' => 'Jaws' ) );
$GLOBALS['guard_thumbnails'][14] = 204;
guard_reset_log();
$reason = lunara_featured_image_guard_reason( 14 );
fpf_check( 0 === strpos( $reason, 'Blocked featured image source: World of Reel' ), 'A blocked source is reported for a review.' );
fpf_check( 'draft' === guard_save( 14, 'publish' ) && $reason === get_post_meta( 14, '_lunara_publish_guard_reason', true )['reason'], 'The blocked source keeps the review as a draft and stores the same reason.' );
$GLOBALS['guard_thumbnails'][14] = 203;
fpf_check( '' === lunara_featured_image_guard_reason( 14 ) && 'publish' === guard_save( 14, 'publish' ), 'A Dispatch image on a review is not scored for subject match.' );

// A post type outside the guard, and a post with no featured image.
$GLOBALS['guard_posts'][15]      = new WP_Post( array( 'ID' => 15, 'post_type' => 'movie', 'post_title' => 'Jaws' ) );
$GLOBALS['guard_thumbnails'][15] = 202;
$GLOBALS['guard_posts'][16]      = new WP_Post( array( 'ID' => 16, 'post_type' => 'journal', 'post_title' => 'No image' ) );
guard_reset_log();
fpf_check( '' === lunara_featured_image_guard_reason( 15 ) && 'publish' === guard_save( 15, 'publish' ), 'A post type outside the guard is never held.' );
fpf_check( '' === lunara_featured_image_guard_reason( 16 ) && 'publish' === guard_save( 16, 'publish' ), 'A post with no featured image is never held.' );
fpf_check( '' === lunara_featured_image_guard_reason( 0 ) && '' === lunara_featured_image_guard_reason( 999 ), 'An unknown post reports no reason.' );
fpf_check( array() === guard_blocked_actions(), 'None of those saves is reported as a revert.' );

// The reason function and the filter agree for every saved post.
$GLOBALS['guard_thumbnails'][11] = 202;
foreach ( array( 10, 11, 12, 13, 14, 15, 16 ) as $post_id ) {
	$reason = lunara_featured_image_guard_reason( $post_id );
	fpf_check( ( '' === $reason ) === ( 'publish' === guard_save( $post_id, 'publish' ) ), 'The reason function agrees with the filter for post ' . $post_id . '.' );
	fpf_check( $reason === lunara_featured_image_guard_decide( $post_id, get_post_type( $post_id ), 'publish', get_post_thumbnail_id( $post_id ) ), 'Both callers reach the one decision for post ' . $post_id . '.' );
}

// A logged-in editor still gets the notice, on top of the record.
$GLOBALS['guard_user'] = 7;
guard_reset_log();
fpf_check( 'draft' === guard_save( 11, 'publish' ), 'An editor publish with a blocked image is held.' );
fpf_check( isset( $GLOBALS['guard_transients']['lunara_featured_image_guard_notice_7'] ) && 202 === $GLOBALS['guard_transients']['lunara_featured_image_guard_notice_7']['attachment_id'], 'The editor still gets the notice.' );
fpf_check( 1 === count( guard_blocked_actions() ) && metadata_exists( 'post', 11, '_lunara_publish_guard_reason' ), 'The editor revert is recorded and reported as well.' );
$GLOBALS['guard_user'] = 0;

// A first save has no post ID yet. The form names the image.
$_POST['_thumbnail_id'] = '202';
guard_reset_log();
$out = lunara_featured_image_guard_filter_post_data( array( 'post_type' => 'post', 'post_status' => 'publish' ), array() );
fpf_check( 'draft' === $out['post_status'], 'A first save with a blocked image from the form is held.' );
$blocked = guard_blocked_actions();
fpf_check( 1 === count( $blocked ) && 0 === $blocked[0][1] && 202 === $blocked[0][2], 'It is reported with post ID 0.' );
fpf_check( array() === $GLOBALS['fpf_meta_writes'], 'Nothing is stored for a post that has no ID yet.' );
$_POST['_thumbnail_id'] = '-1';
fpf_check( 'publish' === guard_save( 11, 'publish' ), 'A form that removes the image wins over the saved one, as before.' );
unset( $_POST['_thumbnail_id'] );

fpf_summary( 'Publish guard reporting' );
