<?php
/**
 * The field `_lunara_modified_gmt` gives a review the date of its last change back after a small correction
 * (lunara_set_review_modified_date() in inc/review-rendering.php).
 *
 * Run: php tests/review-modified-date-runtime.php
 */

$checks = 0;
function same( $actual, $wanted, $message ) {
	++$GLOBALS['checks'];
	if ( $actual !== $wanted ) {
		fwrite( STDERR, "FAIL: $message\n  wanted " . json_encode( $wanted ) . "\n  got    " . json_encode( $actual ) . "\n" );
		exit( 1 );
	}
}
$source = file_get_contents( dirname( __DIR__ ) . '/inc/review-rendering.php' );
preg_match( '/^function lunara_set_review_modified_date\(.*?^}/ms', $source, $found );
eval( $found[0] );

$posts = array(
	7 => (object) array( 'ID' => 7, 'post_type' => 'review', 'post_date_gmt' => '2026-07-18 12:32:12' ),
	8 => (object) array( 'ID' => 8, 'post_type' => 'page', 'post_date_gmt' => '2026-07-18 12:32:12' ),
);
$gone  = array();
$fresh = array();
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function delete_metadata_by_mid( $type, $id ) { $GLOBALS['gone'][] = "$type $id"; }
function clean_post_cache( $id ) { $GLOBALS['fresh'][] = $id; }
function get_date_from_gmt( $time ) { return ( new DateTime( $time, new DateTimeZone( 'UTC' ) ) )->setTimezone( new DateTimeZone( 'America/Chicago' ) )->format( 'Y-m-d H:i:s' ); }
$wpdb = new class() {
	public $posts = 'wp_posts';
	public $rows  = array();
	public function update( $table, $data, $where ) { $this->rows[] = array( $table, $data, $where ); }
};
$set = static function ( $post_id, $value, $key = '_lunara_modified_gmt' ) {
	list( $GLOBALS['wpdb']->rows, $GLOBALS['gone'], $GLOBALS['fresh'] ) = array( array(), array(), array() );
	lunara_set_review_modified_date( 99, $post_id, $key, $value );
	return $GLOBALS['wpdb']->rows;
};

same( $set( 7, '2026-09-23 20:51:22' ), array( array( 'wp_posts', array( 'post_modified' => '2026-09-23 15:51:22', 'post_modified_gmt' => '2026-09-23 20:51:22' ), array( 'ID' => 7 ) ) ), 'The review gets the date, in the time of the site and in UTC' );
same( array( $gone, $fresh ), array( array( 'post 99' ), array( 7 ) ), 'The field goes away, so that the same date can be set again, and the review is read again' );
same( count( $set( 7, '2026-07-18 12:32:12' ) ), 1, 'The date of publication is allowed: then the card shows no line' );

foreach ( array( '2026-07-18 12:32:11', gmdate( 'Y-m-d H:i:s', time() + 90 ), '2026-09-31 10:00:00', '2026-09-23', '', array( '2026-09-23 20:51:22' ) ) as $wrong ) {
	same( array( $set( 7, $wrong ), $gone ), array( array(), array( 'post 99' ) ), 'No date before the publication, in the future or that does not exist: ' . json_encode( $wrong ) );
}
same( $set( 8, '2026-09-23 20:51:22' ), array(), 'Only a review' );
same( array( $set( 7, '2026-09-23 20:51:22', '_lunara_year' ), $gone ), array( array(), array() ), 'Another field stays as it is' );

echo "review-modified-date-runtime: $checks checks passed\n";
