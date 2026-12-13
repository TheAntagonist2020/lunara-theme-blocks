<?php
/**
 * The Control Desk's Journal checks report an image subject mismatch.
 *
 * Run: php tests/control-desk-journal-subject-match-runtime.php
 *
 * The real lunara_control_desk_get_journal_growth_checks() runs. The publish
 * guard and the other Control Desk helpers are fixed at the harness boundary.
 * A PHP warning or notice fails the test: the function used to read a variable
 * it never set, so the check could not report a mismatch.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

set_error_handler(
	function ( $severity, $message, $file, $line ) {
		fwrite( STDERR, 'FAIL: PHP reported "' . $message . '" at line ' . $line . "\n" );
		exit( 1 );
	}
);

class WP_Post {
	public $ID           = 0;
	public $post_title   = 'Janus Reissues a Tokyo Jazz Documentary This Winter';
	public $post_excerpt = '';
	public $post_content = 'Body.';
}

$GLOBALS['subject_thumbnails'] = array( 1 => 0, 2 => 41, 3 => 42, 4 => 43 );
$GLOBALS['subject_reasons']    = array( 42 => 'Possible subject mismatch: review the featured image.' );
$GLOBALS['subject_blocks']     = array( 43 => 'placeholder file' );

function __( $text ) { return $text; }
function _n( $single, $plural, $count ) { return 1 === $count ? $single : $plural; }
function absint( $value ) { return abs( (int) $value ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function get_post( $post_id ) { $post = new WP_Post(); $post->ID = (int) $post_id; return isset( $GLOBALS['subject_thumbnails'][ (int) $post_id ] ) ? $post : null; }
function get_the_title( $post ) { return $post->post_title; }
function get_post_thumbnail_id( $post_id ) { return $GLOBALS['subject_thumbnails'][ (int) $post_id ]; }
function wp_get_attachment_metadata( $attachment_id ) { return array( 'width' => 1600, 'height' => 900 ); }

// The publish guard, fixed at its two public questions.
function lunara_featured_image_guard_block_reason( $attachment_id ) { return isset( $GLOBALS['subject_blocks'][ $attachment_id ] ) ? $GLOBALS['subject_blocks'][ $attachment_id ] : ''; }
function lunara_featured_image_guard_subject_mismatch_reason( $post_id, $attachment_id ) {
	$GLOBALS['subject_asked'][] = array( (int) $post_id, (int) $attachment_id );
	return isset( $GLOBALS['subject_reasons'][ $attachment_id ] ) ? $GLOBALS['subject_reasons'][ $attachment_id ] : '';
}
function lunara_featured_image_guard_visual_match_details( $post_id, $attachment_id ) { return array( 'shared' => 41 === $attachment_id ? array( 'janus', 'tokyo' ) : array(), 'score' => 41 === $attachment_id ? 2 : 0 ); }

// Other Control Desk helpers: every one answers "ready", so only the image decides.
function lunara_control_desk_get_journal_dek_text( $post ) { return str_repeat( 'A real reader promise. ', 5 ); }
function lunara_control_desk_get_journal_card_label_details( $post_id ) { return array( 'value' => 'News', 'state' => 'ready', 'signal' => '' ); }
function lunara_control_desk_get_journal_image_credit_summary( $post_id, $attachment_id ) { return 'Janus Films'; }
function lunara_control_desk_get_journal_visual_provenance_details( $post_id, $attachment_id ) { return array( 'credit' => 'Janus Films', 'source_name' => 'Janus Films', 'source_url' => 'https://example.com/', 'caption' => 'A still.', 'alt' => 'A still.' ); }
function lunara_control_desk_journal_has_originality_signal( $text ) { return true; }
function lunara_control_desk_journal_has_source_signal( $post_id, $text ) { return true; }
function lunara_control_desk_journal_source_summary( $post_id, $text ) { return 'Janus Films'; }
function lunara_control_desk_journal_source_risk_details( $post_id, $text ) { return array(); }
function lunara_control_desk_get_journal_carousel_ids( $post_id ) { return array(); }
function lunara_control_desk_get_journal_duplicate_risk( $post_id ) { return array(); }
function lunara_control_desk_get_ledger_opportunities( $post ) { return array( 'one' ); }
function lunara_control_desk_admin_url( $args ) { return 'admin.php?' . http_build_query( $args ); }

fpf_extract( 'inc/control-desk.php', 'lunara_control_desk_get_journal_growth_checks' );

function subject_checks( $post_id ) {
	$by_label = array();
	foreach ( lunara_control_desk_get_journal_growth_checks( $post_id ) as $check ) {
		$by_label[ $check['label'] ] = $check;
	}
	return $by_label;
}

// A matching image.
$checks = subject_checks( 2 );
fpf_check( in_array( array( 2, 41 ), $GLOBALS['subject_asked'], true ), 'The checks ask the publish guard about the entry and its image.' );
fpf_check( 'ready' === $checks['Image Safety']['state'] && '' === $checks['Image Safety']['signal'], 'A matching, credited image is safe.' );
fpf_check( 'ready' === $checks['Image Subject Match']['state'] && 'Shared: janus, tokyo' === $checks['Image Subject Match']['value'], 'Its subject match lists the shared terms.' );
fpf_check( 'Homepage lead-ready' === $checks['Curated Lead Judgment']['value'], 'It can lead the homepage lane.' );

// An image the guard says does not match the entry.
$checks = subject_checks( 3 );
fpf_check( 'needs' === $checks['Image Safety']['state'] && 'Blocked image' === $checks['Image Safety']['value'], 'A mismatched image reads as blocked.' );
fpf_check( $GLOBALS['subject_reasons'][42] === $checks['Image Safety']['note'] && 'Replace blocked featured image' === $checks['Image Safety']['signal'], 'The safety row carries the guard reason.' );
fpf_check( 'needs' === $checks['Image Subject Match']['state'] && 'Review required' === $checks['Image Subject Match']['value'], 'The subject match row asks for a review.' );
fpf_check( $GLOBALS['subject_reasons'][42] === $checks['Image Subject Match']['note'] && 'Verify image subject match' === $checks['Image Subject Match']['signal'], 'It carries the guard reason and a signal.' );
fpf_check( 'Review safe hero image' === $checks['Curated Lead Judgment']['value'] && 'weak' === $checks['Curated Lead Judgment']['state'], 'The entry is not lead-ready until the image is replaced.' );

// A blocked file still reads as blocked, with its own reason.
$checks = subject_checks( 4 );
fpf_check( 'needs' === $checks['Image Safety']['state'] && false !== strpos( $checks['Image Safety']['note'], 'placeholder file' ), 'A blocked file keeps its own reason.' );
fpf_check( 'ready' === $checks['Image Subject Match']['state'], 'A blocked file with no mismatch has no subject signal.' );

// No featured image: the guard is not asked, and the row asks for an image.
$GLOBALS['subject_asked'] = array();
$checks                   = subject_checks( 1 );
fpf_check( array() === $GLOBALS['subject_asked'], 'With no featured image the guard is not asked.' );
fpf_check( 'needs' === $checks['Image Safety']['state'] && ! isset( $checks['Image Subject Match'] ), 'The entry needs an image and has no subject row.' );

fpf_summary( 'Control Desk Journal subject match' );
