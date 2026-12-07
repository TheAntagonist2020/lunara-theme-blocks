<?php
/**
 * The Control Desk pairing link stores the linked film and nothing else.
 *
 * Run: php tests/control-desk-trinity-link-runtime.php
 *
 * The real handler from inc/control-desk.php is run. It used to write a second
 * "_{relation}_movie" => "field_..." reference row for a field plugin's editor.
 * It no longer does. A reference row an older save left behind stays as it is.
 * The handler ends the request itself, so the last checks run at shutdown.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

class Trinity_Link_Rejected extends Exception {}

$GLOBALS['trinity_caps']     = true;
$GLOBALS['trinity_nonce']    = true;
$GLOBALS['trinity_redirect'] = null;
$GLOBALS['trinity_posts']    = array(
	30 => (object) array( 'ID' => 30, 'post_type' => 'review', 'post_status' => 'publish' ),
	40 => (object) array( 'ID' => 40, 'post_type' => 'movie', 'post_status' => 'publish' ),
	41 => (object) array( 'ID' => 41, 'post_type' => 'movie', 'post_status' => 'draft' ),
);

function esc_html__( $text ) { return $text; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function wp_unslash( $value ) { return $value; }
function current_user_can( $capability, $post_id = 0 ) { return $GLOBALS['trinity_caps']; }
function check_admin_referer( $action ) { return $GLOBALS['trinity_nonce'] && 0 === strpos( $action, 'lunara_trinity_link_30_' ); }
function get_post( $post_id ) { return isset( $GLOBALS['trinity_posts'][ $post_id ] ) ? $GLOBALS['trinity_posts'][ $post_id ] : null; }
function wp_die( $message = '' ) { throw new Trinity_Link_Rejected( $message ); }
function wp_safe_redirect( $url ) { $GLOBALS['trinity_redirect'] = $url; return true; }
function lunara_control_desk_admin_url( $args = array() ) { return 'https://example.test/wp-admin/admin.php?page=lunara-control-desk&tab=' . $args['tab']; }

fpf_extract( 'inc/control-desk.php', 'lunara_control_desk_handle_trinity_link' );

function trinity_rejected( array $post ) {
	$_POST                      = $post;
	$GLOBALS['fpf_meta_writes'] = array();
	try {
		lunara_control_desk_handle_trinity_link();
	} catch ( Trinity_Link_Rejected $rejected ) {
		return array() === $GLOBALS['fpf_meta_writes'];
	}
	return false;
}

// An older save left a reference row on this review.
$GLOBALS['fpf_meta'][30] = array(
	'counter_program_movie'  => 39,
	'_counter_program_movie' => 'field_lunara_review_counter_program_movie',
);

$valid = array( 'review_id' => '30', 'movie_id' => '40', 'relation' => 'theme_echo' );
fpf_check( trinity_rejected( array_merge( $valid, array( 'relation' => 'post_title' ) ) ), 'An unknown relation is rejected and writes nothing.' );
fpf_check( trinity_rejected( array_merge( $valid, array( 'movie_id' => '41' ) ) ), 'An unpublished film is rejected and writes nothing.' );
$GLOBALS['trinity_caps'] = false;
fpf_check( trinity_rejected( $valid ), 'A user who cannot edit the review is rejected and writes nothing.' );
$GLOBALS['trinity_caps']  = true;
$GLOBALS['trinity_nonce'] = false;
fpf_check( trinity_rejected( $valid ), 'A request without a valid nonce is rejected and writes nothing.' );
$GLOBALS['trinity_nonce'] = true;

register_shutdown_function(
	static function () {
		fpf_check( array( array( 30, 'theme_echo_movie', 40 ) ) === $GLOBALS['fpf_meta_writes'], 'A valid link writes the film ID to the relation key, and nothing else.' );
		fpf_check( ! isset( $GLOBALS['fpf_meta'][30]['_theme_echo_movie'] ), 'No field-key reference row is written.' );
		fpf_check( 'field_lunara_review_counter_program_movie' === $GLOBALS['fpf_meta'][30]['_counter_program_movie'] && 39 === $GLOBALS['fpf_meta'][30]['counter_program_movie'], 'A reference row from an older save is left as it is.' );
		fpf_check( 'https://example.test/wp-admin/admin.php?page=lunara-control-desk&tab=reviews' === $GLOBALS['trinity_redirect'], 'The handler returns to the Reviews tab.' );
		fpf_summary( 'Control Desk pairing link' );
	}
);

$_POST                      = $valid;
$GLOBALS['fpf_meta_writes'] = array();
lunara_control_desk_handle_trinity_link();

fwrite( STDERR, "FAIL: the handler did not end the request.\n" );
exit( 1 );
