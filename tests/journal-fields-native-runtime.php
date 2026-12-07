<?php
/**
 * Journal fields are read from post meta alone.
 *
 * Run: php tests/journal-fields-native-runtime.php
 *
 * The real inc/journal-cpt.php and inc/journal-family.php are loaded. No field
 * plugin function is defined. The stored data mirrors the live site: scalar
 * fields as plain meta, source items as one array on newer entries and as a
 * row count plus one meta row per value on older entries, and the leftover
 * "_name" => "field_..." reference rows beside both.
 *
 * The first half runs with Journal Foundation absent. The second half defines
 * its field class and proves the theme asks it instead.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

class WP_Error {
	public $code;
	public function __construct( $code = '' ) {
		$this->code = $code;
	}
}
class WP_Term {
	public $term_id;
	public $name;
	public $slug;
	public $taxonomy;
	public function __construct( $term_id, $name, $slug, $taxonomy ) {
		$this->term_id  = $term_id;
		$this->name     = $name;
		$this->slug     = $slug;
		$this->taxonomy = $taxonomy;
	}
}

$GLOBALS['jf_taxonomies']   = array( 'journal_type' => true, 'post_tag' => true );
$GLOBALS['jf_post_terms']   = array();
$GLOBALS['jf_terms_by_id']  = array();
$GLOBALS['jf_filter_terms'] = array();
$GLOBALS['jf_post_types']   = array();
$GLOBALS['jf_registered']   = array();
$GLOBALS['jf_thumbnails']   = array();
$GLOBALS['jf_titles']       = array();
$GLOBALS['jf_mods']         = array();

function add_action() {}
function add_filter() {}
function __( $text ) { return $text; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function esc_url_raw( $value ) { return trim( (string) $value ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
function absint( $value ) { return abs( (int) $value ); }
function is_wp_error( $value = null ) { return $value instanceof WP_Error; }
function get_theme_mod( $key, $default = '' ) { return isset( $GLOBALS['jf_mods'][ $key ] ) ? $GLOBALS['jf_mods'][ $key ] : $default; }
function get_the_ID() { return 1; }
function get_post_type( $post_id = 0 ) { return $post_id >= 100 ? 'attachment' : 'journal'; }
function get_post_thumbnail_id( $post_id ) { return isset( $GLOBALS['jf_thumbnails'][ $post_id ] ) ? $GLOBALS['jf_thumbnails'][ $post_id ] : 0; }
function wp_get_attachment_caption( $attachment_id ) { return ''; }
function get_the_title( $post_id ) { return isset( $GLOBALS['jf_titles'][ $post_id ] ) ? $GLOBALS['jf_titles'][ $post_id ] : ''; }
function taxonomy_exists( $taxonomy = '' ) { return isset( $GLOBALS['jf_taxonomies'][ $taxonomy ] ); }
function post_type_exists( $post_type = '' ) { return isset( $GLOBALS['jf_post_types'][ $post_type ] ); }
// WordPress answers a lookup in an unregistered taxonomy with an error object.
function get_the_terms( $post_id, $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return new WP_Error( 'invalid_taxonomy' );
	}
	return isset( $GLOBALS['jf_post_terms'][ $post_id ][ $taxonomy ] ) ? $GLOBALS['jf_post_terms'][ $post_id ][ $taxonomy ] : false;
}
function get_term( $term_id, $taxonomy = '' ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return new WP_Error( 'invalid_taxonomy' );
	}
	return isset( $GLOBALS['jf_terms_by_id'][ $taxonomy ][ $term_id ] ) ? $GLOBALS['jf_terms_by_id'][ $taxonomy ][ $term_id ] : null;
}
function get_terms( $args ) {
	$terms = isset( $GLOBALS['jf_filter_terms'][ $args['taxonomy'] ] ) ? $GLOBALS['jf_filter_terms'][ $args['taxonomy'] ] : array();
	return isset( $args['number'] ) ? array_slice( $terms, 0, (int) $args['number'] ) : $terms;
}
function wp_list_pluck( $items, $field ) {
	return array_map(
		static function ( $item ) use ( $field ) {
			return $item->{$field};
		},
		$items
	);
}
function register_post_type( $post_type, $args ) {
	$GLOBALS['jf_post_types'][ $post_type ]              = $args;
	$GLOBALS['jf_registered']['post_type'][ $post_type ] = $args;
}
function register_taxonomy( $taxonomy, $object_type, $args ) {
	$GLOBALS['jf_taxonomies'][ $taxonomy ]             = true;
	$GLOBALS['jf_registered']['taxonomy'][ $taxonomy ] = compact( 'object_type', 'args' );
}
function register_taxonomy_for_object_type( $taxonomy, $post_type ) {
	$GLOBALS['jf_registered']['attached'][ $post_type ][ $taxonomy ] = true;
	return true;
}

require dirname( __DIR__ ) . '/inc/journal-cpt.php';
require dirname( __DIR__ ) . '/inc/journal-family.php';

$source_keys = array( 'source_headline', 'source_publication', 'source_author', 'source_url', 'source_published_at', 'source_reliability', 'source_excerpt' );

/* ---------------------------------------------------------------------------
 * Journal Foundation absent: the theme reads post meta itself.
 * ------------------------------------------------------------------------ */

fpf_check( ! class_exists( 'Lunara_Journal_Fields' ) && ! lunara_journal_foundation_is_active(), 'The first half runs without Journal Foundation.' );

// Post 1: a Dispatch-filed entry as the live database holds it. Scalar fields,
// source items in the older row shape, and the reference rows left beside them.
$GLOBALS['fpf_meta'][1] = array(
	'journal_kicker'                             => 'Trailer Watch',
	'_journal_kicker'                            => 'field_lunara_journal_kicker',
	'journal_deck'                               => 'Gremlins 3 moves to 2028.',
	'_journal_deck'                              => 'field_lunara_journal_deck',
	'journal_priority'                           => 'high',
	'journal_primary_section'                    => '76612390',
	'_journal_primary_section'                   => 'field_lunara_journal_primary_section',
	'journal_image_alt'                          => 'Gizmo in a paper bag',
	'journal_image_credit'                       => 'Warner Bros.',
	'journal_image_source_url'                   => 'https://images.example.com/gizmo.jpg',
	'journal_source_items'                       => '2',
	'_journal_source_items'                      => 'field_lunara_journal_source_items',
	'journal_source_items_0_source_headline'     => 'Gremlins 3 Dated for 2028',
	'_journal_source_items_0_source_headline'    => 'field_lunara_journal_source_headline',
	'journal_source_items_0_source_publication'  => 'Deadline',
	'journal_source_items_0_source_author'       => 'A. Reporter',
	'journal_source_items_0_source_url'          => 'https://deadline.example/gremlins-3',
	'journal_source_items_0_source_published_at' => '2026-10-05 18:00:00',
	'journal_source_items_0_source_reliability'  => 'trade',
	'journal_source_items_0_source_excerpt'      => 'Chris Columbus returns.',
	'journal_source_items_1_source_headline'     => 'Second look',
	'journal_source_items_1_source_publication'  => 'Variety',
	'journal_source_items_1_source_url'          => 'https://variety.example/gremlins',
	'_lunara_journal_kicker'                     => 'Legacy Kicker',
	'_lunara_journal_signal_note'                => 'Legacy note.',
	'_lunara_journal_source_name'                => 'Legacy Trade',
);
$GLOBALS['jf_post_terms'][1]['journal_type'] = array( new WP_Term( 7, 'Signal', 'signal', 'journal_type' ) );

fpf_check( 'Trailer Watch' === lunara_get_journal_field_value( 1, 'journal_kicker', '_lunara_journal_kicker' ), 'A canonical text field is read from its plain meta row.' );
fpf_check( 'Trailer Watch' === lunara_get_journal_kicker( 1 ), 'The kicker prefers the canonical field over the legacy key.' );
fpf_check( 'Gremlins 3 moves to 2028.' === lunara_get_journal_signal_note( 1 ), 'The deck is the signal note.' );
fpf_check( lunara_journal_is_featured( 1 ), 'A high priority entry is featured.' );
fpf_check( 'Gizmo in a paper bag' === lunara_get_journal_hero_alt( 1 ), 'The canonical image alt is read from meta.' );
$pair = lunara_get_journal_image_source_pair( 1, 0 );
fpf_check( 'images.example.com' === $pair['name'] && 'https://images.example.com/gizmo.jpg' === $pair['url'], 'The canonical image source URL names its own host.' );

$rows = lunara_get_journal_field_value( 1, 'journal_source_items', array(), array() );
fpf_check( is_array( $rows ) && 2 === count( $rows ), 'The older row shape yields one row per stored index.' );
fpf_check( $source_keys === array_keys( $rows[0] ) && $source_keys === array_keys( $rows[1] ), 'Every row carries the seven sub-field keys.' );
fpf_check( 'Deadline' === $rows[0]['source_publication'] && 'trade' === $rows[0]['source_reliability'] && 'Chris Columbus returns.' === $rows[0]['source_excerpt'], 'Row values come from the per-row meta keys.' );
fpf_check( '' === $rows[1]['source_author'] && 'Variety' === $rows[1]['source_publication'], 'A missing sub-field reads as an empty string.' );
$items = lunara_get_journal_source_items( 1 );
fpf_check( 2 === count( $items ) && 'Gremlins 3 Dated for 2028' === $items[0]['headline'] && 'https://variety.example/gremlins' === $items[1]['url'], 'Public source items are built from the older row shape.' );
fpf_check( 'Legacy Trade' !== $items[0]['publication'], 'Stored rows win over the legacy single-source keys.' );

// Post 1 points at a section term, but nothing registers journal_section.
fpf_check( ! taxonomy_exists( 'journal_section' ), 'The section taxonomy is missing, as on the live site.' );
fpf_check( 'Signal' === lunara_get_journal_section_label( 1 ), 'A missing section taxonomy falls back to the type term.' );
fpf_check( 'journal_type' === lunara_get_journal_primary_classification_terms( 1 )[0]->taxonomy, 'Classification terms fall back to the type taxonomy.' );
$related = lunara_get_journal_related_tax_query( 1 );
fpf_check( 1 === count( $related ) && 'journal_type' === $related[0]['taxonomy'], 'The related query uses the type taxonomy when sections do not exist.' );
fpf_check( array() === lunara_get_journal_archive_filter_terms( 'journal_section', 8 ), 'A missing taxonomy offers no archive filter terms.' );
$GLOBALS['fpf_meta'][6] = array( 'journal_primary_section' => '76612390' );
$GLOBALS['jf_post_terms'][6]['journal_type'] = array( new WP_Term( 7, 'Signal', 'signal', 'journal_type' ) );
fpf_check( 'Signal' === lunara_get_journal_kicker( 6 ), 'With no kicker and no section taxonomy the kicker is the type term.' );
fpf_check( 'Journal' === lunara_get_journal_kicker( 60 ), 'An entry with no label at all reads Journal.' );

// Post 2: a newer entry. Source items are one array.
$GLOBALS['fpf_meta'][2] = array(
	'journal_source_items' => array(
		array(
			'source_headline'    => 'Eggers Sets Romeo and Juliet',
			'source_publication' => 'IndieWire',
			'source_author'      => 'B. Writer',
			'source_url'         => 'https://indiewire.example/eggers',
			'source_reliability' => 'trade',
		),
		array( 'source_headline' => '', 'source_publication' => '', 'source_url' => '' ),
		'not a row',
	),
);
$rows = lunara_get_journal_field_value( 2, 'journal_source_items', array(), array() );
fpf_check( 1 === count( $rows ) && $source_keys === array_keys( $rows[0] ), 'The array shape yields rows with the same seven keys; empty and malformed rows are dropped.' );
fpf_check( 'IndieWire' === $rows[0]['source_publication'] && '' === $rows[0]['source_published_at'], 'Array rows keep their values and fill missing keys.' );
$items = lunara_get_journal_source_items( 2 );
fpf_check( 1 === count( $items ) && 'B. Writer' === $items[0]['author'], 'Public source items are built from the array shape.' );

// Post 3: one row stored on its own, without a wrapping list.
$GLOBALS['fpf_meta'][3] = array( 'journal_source_items' => array( 'source_publication' => 'Single Trade', 'source_url' => 'https://single.example/a' ) );
$rows                   = lunara_get_journal_source_rows( 3 );
fpf_check( 1 === count( $rows ) && 'Single Trade' === $rows[0]['source_publication'], 'A single bare row counts as one row.' );

// Post 4: a count with no row values, and legacy single-source keys.
$GLOBALS['fpf_meta'][4] = array(
	'journal_source_items'        => '1',
	'_lunara_journal_source_name' => 'Legacy Trade',
	'_lunara_journal_source_url'  => 'https://legacy.example/source',
	'_lunara_journal_kicker'      => 'Legacy Only',
	'_lunara_journal_signal_note' => 'Legacy only note.',
	'_lunara_journal_featured'    => '1',
);
fpf_check( array() === lunara_get_journal_source_rows( 4 ), 'A count with no stored values yields no rows.' );
$items = lunara_get_journal_source_items( 4 );
fpf_check( 1 === count( $items ) && 'Legacy Trade' === $items[0]['publication'] && 'https://legacy.example/source' === $items[0]['url'], 'With no rows, the legacy single-source keys answer.' );
fpf_check( 'Legacy Only' === lunara_get_journal_kicker( 4 ) && 'Legacy only note.' === lunara_get_journal_signal_note( 4 ), 'Legacy kicker and note keys still read.' );
fpf_check( lunara_journal_is_featured( 4 ), 'The legacy featured flag still reads.' );

// Post 5: values that are not source lists.
foreach ( array( 'field_lunara_journal_source_items', '-1', '1.5', '', 'abc' ) as $bad ) {
	$GLOBALS['fpf_meta'][5] = array( 'journal_source_items' => $bad );
	fpf_check( array() === lunara_get_journal_source_rows( 5 ), 'A stored value that is neither a list nor a count yields no rows: ' . var_export( $bad, true ) );
}
$GLOBALS['fpf_meta'][5] = array( 'journal_source_items' => '5000', 'journal_source_items_0_source_url' => 'https://bounded.example/a' );
fpf_check( 1 === count( lunara_get_journal_source_rows( 5 ) ), 'A runaway count is bounded and still reads the rows that exist.' );
fpf_check( 'fallback' === lunara_get_journal_field_value( 0, 'journal_kicker', array(), 'fallback' ), 'No post ID returns the default.' );
fpf_check( array() === lunara_get_journal_source_rows( 0 ), 'No post ID yields no rows.' );

// Priority 'normal' overrides the legacy featured flag.
$GLOBALS['fpf_meta'][7] = array( 'journal_priority' => 'normal', '_lunara_journal_featured' => '1' );
fpf_check( ! lunara_journal_is_featured( 7 ), 'A canonical normal priority overrides the legacy featured flag.' );

// The hero alt chain without a canonical value.
$GLOBALS['jf_thumbnails'][8] = 108;
$GLOBALS['jf_titles'][8]     = 'Peele&#8217;s Next Film Stalls';
$GLOBALS['fpf_meta'][108]    = array( '_wp_attachment_image_alt' => 'Jordan Peele on set' );
fpf_check( 'Jordan Peele on set' === lunara_get_journal_hero_alt( 8 ), 'With no canonical alt the attachment alt answers.' );
unset( $GLOBALS['fpf_meta'][108] );
fpf_check( "Lead image for Peele\u{2019}s Next Film Stalls" === lunara_get_journal_hero_alt( 8 ), 'With no alt at all the entry title answers.' );

// A registered section taxonomy: the canonical section wins.
$GLOBALS['jf_taxonomies']['journal_section']        = true;
$GLOBALS['jf_taxonomies']['journal_topic']          = true;
$GLOBALS['jf_terms_by_id']['journal_section'][91]   = new WP_Term( 91, 'Awards Season', 'awards-season', 'journal_section' );
$GLOBALS['fpf_meta'][9]                             = array( 'journal_primary_section' => '91' );
$GLOBALS['jf_post_terms'][9]['journal_section']     = array( new WP_Term( 91, 'Awards Season', 'awards-season', 'journal_section' ) );
$GLOBALS['jf_post_terms'][9]['journal_topic']       = array( new WP_Term( 92, 'Best Picture', 'best-picture', 'journal_topic' ) );
$GLOBALS['jf_post_terms'][9]['journal_type']        = array( new WP_Term( 7, 'Signal', 'signal', 'journal_type' ) );
fpf_check( 'Awards Season' === lunara_get_journal_section_label( 9 ), 'A stored section term ID resolves to its name.' );
fpf_check( 'journal_section' === lunara_get_journal_primary_classification_terms( 9 )[0]->taxonomy, 'A registered section taxonomy is the primary classification.' );
$related = lunara_get_journal_related_tax_query( 9 );
fpf_check( 'journal_section' === $related[0]['taxonomy'] && 'journal_topic' === $related[1]['taxonomy'] && 'OR' === $related['relation'], 'The related query joins section and topic.' );
for ( $index = 1; $index <= 12; $index++ ) {
	$GLOBALS['jf_filter_terms']['journal_section'][] = new WP_Term( $index, 'Section ' . $index, 'section-' . $index, 'journal_section' );
}
$current = new WP_Term( 99, 'Current Section', 'current-section', 'journal_section' );
fpf_check( 8 === count( lunara_get_journal_archive_filter_terms( 'journal_section', 8 ) ), 'The archive filter lane is bounded.' );
$active = lunara_get_journal_archive_filter_terms( 'journal_section', 8, $current );
fpf_check( 9 === count( $active ) && in_array( 99, array_map( 'absint', wp_list_pluck( $active, 'term_id' ) ), true ), 'The active term is kept when it falls outside the bound.' );
unset( $GLOBALS['jf_taxonomies']['journal_section'], $GLOBALS['jf_taxonomies']['journal_topic'] );

/* ---------------------------------------------------------------------------
 * Journal Foundation present: its field class answers every canonical read.
 * ------------------------------------------------------------------------ */

// Declared inside a function so the class does not exist during the first half.
function jf_load_foundation_field_class() {
	final class Lunara_Journal_Fields {
		public static $values = array();
		public static $calls  = array();
		public static function get( $post_id, $name ) {
			self::$calls[] = array( (int) $post_id, (string) $name );
			if ( isset( self::$values[ (int) $post_id ][ $name ] ) ) {
				return self::$values[ (int) $post_id ][ $name ];
			}
			return 'journal_source_items' === $name ? array() : '';
		}
	}
}
jf_load_foundation_field_class();

// The class holds different values from raw meta, so the answer shows who was asked.
Lunara_Journal_Fields::$values[1] = array(
	'journal_kicker'       => 'Foundation Kicker',
	'journal_deck'         => 'Foundation deck.',
	'journal_priority'     => 'normal',
	'journal_image_alt'    => 'Foundation alt',
	'journal_source_items' => array(
		array(
			'source_headline'     => 'Foundation headline',
			'source_publication'  => 'Foundation Trade',
			'source_author'       => '',
			'source_url'          => 'https://foundation.example/a',
			'source_published_at' => '',
			'source_reliability'  => 'primary',
			'source_excerpt'      => '',
		),
		array(
			'source_headline'     => '',
			'source_publication'  => '',
			'source_author'       => '',
			'source_url'          => '',
			'source_published_at' => '',
			'source_reliability'  => '',
			'source_excerpt'      => '',
		),
	),
);

fpf_check( 'Foundation Kicker' === lunara_get_journal_kicker( 1 ), 'With the field class loaded, the kicker comes from Journal Foundation.' );
fpf_check( 'Foundation deck.' === lunara_get_journal_signal_note( 1 ), 'With the field class loaded, the deck comes from Journal Foundation.' );
fpf_check( ! lunara_journal_is_featured( 1 ), 'With the field class loaded, the priority comes from Journal Foundation.' );
fpf_check( 'Foundation alt' === lunara_get_journal_hero_alt( 1 ), 'With the field class loaded, the image alt comes from Journal Foundation.' );
$rows = lunara_get_journal_field_value( 1, 'journal_source_items', array(), array() );
fpf_check( 1 === count( $rows ) && 'Foundation Trade' === $rows[0]['source_publication'] && $source_keys === array_keys( $rows[0] ), 'Source rows come from Journal Foundation, and an all-empty row is dropped.' );
$items = lunara_get_journal_source_items( 1 );
fpf_check( 1 === count( $items ) && 'https://foundation.example/a' === $items[0]['url'], 'Public source items are built from the rows Journal Foundation returns.' );
fpf_check( in_array( array( 1, 'journal_source_items' ), Lunara_Journal_Fields::$calls, true ) && in_array( array( 1, 'journal_kicker' ), Lunara_Journal_Fields::$calls, true ), 'The field class was asked by post ID and field name.' );

// An empty canonical answer still falls back to the legacy keys.
fpf_check( 'Legacy Only' === lunara_get_journal_kicker( 4 ), 'An empty answer from Journal Foundation falls back to the legacy kicker.' );
$items = lunara_get_journal_source_items( 4 );
fpf_check( 1 === count( $items ) && 'Legacy Trade' === $items[0]['publication'], 'No rows from Journal Foundation falls back to the legacy single-source keys.' );

// A misbehaving answer cannot break the page.
Lunara_Journal_Fields::$values[5]['journal_source_items'] = 'not a list';
fpf_check( array() === lunara_get_journal_source_rows( 5 ), 'A non-list answer for source items yields no rows.' );

fpf_summary( 'Journal fields without a field plugin' );
fpf_rerun_with_traps( __FILE__ );
