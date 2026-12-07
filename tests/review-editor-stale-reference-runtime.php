<?php
/**
 * The Review Controls box never shows or stores a stale field reference.
 *
 * Run: php tests/review-editor-stale-reference-runtime.php
 *
 * A field plugin once wrote "field_lunara_review_hero_banner" into the row
 * the theme uses for the Hero Banner address. The real box and the real save
 * handler from inc/editorial-meta.php run here. Each save posts the form the
 * box printed, read back from its HTML, so an untouched save is a real one.
 * The first half runs with no Core class. The second half defines the Core
 * reader and checks that a stale row is resolved through it.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

function add_action() {}
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_textarea( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( $url ); }
// WordPress adds "http://" to an address with no scheme unless it is relative.
function esc_url_raw( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || preg_match( '#^(?:[a-z][a-z0-9+.-]*:|/|\#|\?)#i', $url ) ) {
		return $url;
	}
	return 'http://' . $url;
}
function sanitize_text_field( $value ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $value ) ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
function wp_nonce_field( $action, $name ) { echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="nonce-ok">'; }
function wp_verify_nonce( $nonce ) { return 'nonce-ok' === $nonce; }
function current_user_can() { return true; }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . $path; }
function checked( $value, $current = true ) {
	if ( (string) $value === (string) $current ) {
		echo ' checked="checked"';
	}
}
function selected( $value, $current = true ) {
	if ( (string) $value === (string) $current ) {
		echo ' selected="selected"';
	}
}

require dirname( __DIR__ ) . '/inc/editorial-meta.php';

function stale_box_html( $post_id ) {
	ob_start();
	lunara_review_editorial_meta_callback( (object) array( 'ID' => $post_id ) );
	return (string) ob_get_clean();
}

/** The values a browser posts for the box: every text control, and each ticked checkbox. */
function stale_box_form( $post_id ) {
	$dom = new DOMDocument();
	@$dom->loadHTML( '<?xml encoding="UTF-8"><form>' . stale_box_html( $post_id ) . '</form>' );
	$form = array();
	foreach ( $dom->getElementsByTagName( 'input' ) as $input ) {
		$name = $input->getAttribute( 'name' );
		if ( '' === $name || ( 'checkbox' === $input->getAttribute( 'type' ) && ! $input->hasAttribute( 'checked' ) ) ) {
			continue;
		}
		$form[ $name ] = $input->getAttribute( 'value' );
	}
	foreach ( $dom->getElementsByTagName( 'textarea' ) as $textarea ) {
		$form[ $textarea->getAttribute( 'name' ) ] = $textarea->textContent;
	}
	return $form;
}

function stale_save( $post_id, $changes = array() ) {
	$_POST = array_merge( stale_box_form( $post_id ), $changes );
	lunara_save_review_editorial_meta( $post_id );
	$_POST = array();
}

function stale_rows_with_reference( $post_id ) {
	$found = array();
	foreach ( $GLOBALS['fpf_meta'][ $post_id ] as $key => $value ) {
		if ( is_string( $value ) && lunara_review_meta_is_field_reference( $value ) ) {
			$found[] = $key;
		}
	}
	return $found;
}

$hero = '_lunara_review_hero_banner';
$ref  = 'field_lunara_review_hero_banner';

// What counts as a reference.
foreach ( array( $ref, 'http://' . $ref, 'https://' . $ref . '/', ' ' . $ref . ' ', 'field_abc123' ) as $value ) {
	fpf_check( lunara_review_meta_is_field_reference( $value ), 'A reference or an address made from one is recognised: ' . $value );
}
foreach ( array( '', 'https://example.com/field_notes.jpg', 'The label ' . $ref . ' appears in the scene.', 'field notes', array( $ref ), null, '0' ) as $value ) {
	fpf_check( ! lunara_review_meta_is_field_reference( $value ), 'Ordinary content is not a reference.' );
}

// 1. A stale reference in the Hero Banner row, with no Core.
$GLOBALS['fpf_meta'][10] = array( $hero => $ref, 'lunara_review_hero_banner' => '' );
$html                    = stale_box_html( 10 );
$form                    = stale_box_form( 10 );
fpf_check( false === strpos( $html, 'field_lunara' ), 'The box prints no reference string.' );
fpf_check( '' === $form['lunara_review_hero_banner'], 'The Hero Banner control is empty.' );
fpf_check( 2 === substr_count( $html, 'class="lunara-media-preview is-empty"' ) && 2 === substr_count( $html, '<img src="" alt="">' ), 'Both image previews are in the empty state.' );
stale_save( 10 );
fpf_check( '' === $GLOBALS['fpf_meta'][10][ $hero ], 'An untouched save leaves the row empty, not "http://field_...".' );
fpf_check( array() === stale_rows_with_reference( 10 ), 'No row of the Review holds a reference after the save.' );

// 2. A row an older save already turned into an address.
$GLOBALS['fpf_meta'][11] = array( $hero => 'http://' . $ref );
fpf_check( '' === stale_box_form( 11 )['lunara_review_hero_banner'], 'An address made from a reference prints as empty.' );
stale_save( 11 );
fpf_check( '' === $GLOBALS['fpf_meta'][11][ $hero ], 'An untouched save clears that address.' );

// 3. A stale tab, or a request made by hand, posts the reference itself.
$GLOBALS['fpf_meta'][12] = array( $hero => 'https://example.com/still.jpg', '_lunara_review_standfirst' => 'Kept standfirst.' );
stale_save( 12, array( 'lunara_review_hero_banner' => $ref, 'lunara_review_card_image' => 'http://field_lunara_review_card_image', 'lunara_review_standfirst' => 'field_lunara_review_standfirst' ) );
fpf_check( 'https://example.com/still.jpg' === $GLOBALS['fpf_meta'][12][ $hero ], 'A posted reference is not stored over the image.' );
fpf_check( 'Kept standfirst.' === $GLOBALS['fpf_meta'][12]['_lunara_review_standfirst'], 'A posted reference is not stored over text.' );
fpf_check( array() === stale_rows_with_reference( 12 ), 'No posted reference reached any row.' );

// 4. Every text, address and number control in the box.
$GLOBALS['fpf_meta'][13] = array(
	'_lunara_review_lane_label_override'    => 'field_lunara_review_lane_label_override',
	'_lunara_review_standfirst'             => 'field_lunara_review_standfirst',
	'_lunara_pull_quote'                    => 'field_lunara_pull_quote',
	'_lunara_review_pull_quote'             => 'field_lunara_review_pull_quote',
	'_lunara_review_card_image'             => 'field_lunara_review_card_image',
	$hero                                   => $ref,
	'_lunara_review_archive_url_override'   => 'http://field_lunara_review_archive_url_override',
	'_lunara_review_home_hero_priority'     => 'field_lunara_review_home_hero_priority',
	'_lunara_review_home_featured_priority' => 'field_lunara_review_home_featured_priority',
	'_lunara_home_feature_order'            => 'field_lunara_home_feature_order',
);
$html                    = stale_box_html( 13 );
$form                    = stale_box_form( 13 );
fpf_check( false === strpos( $html, 'field_lunara' ), 'No control of the box prints a reference.' );
fpf_check( '10' === $form['lunara_review_home_hero_priority'] && '10' === $form['lunara_review_home_featured_priority'] && '0' === $form['lunara_home_feature_order'], 'A number control shows its default instead of a reference.' );
stale_save( 13 );
unset( $GLOBALS['fpf_meta'][13]['_lunara_review_pull_quote'] ); // The legacy quote row is read, never written.
fpf_check( array() === stale_rows_with_reference( 13 ), 'An untouched save leaves no reference in a row the box writes.' );

// 5. Real values print and save as before.
$real = array(
	$hero                                 => 'https://example.com/wide.jpg',
	'_lunara_review_card_image'           => '/wp-content/uploads/card.jpg',
	'_lunara_review_standfirst'           => 'The label ' . $ref . ' appears in the scene.',
	'_lunara_pull_quote'                  => 'A quote.',
	'_lunara_review_lane_label_override'  => 'Festival Review',
	'_lunara_review_archive_url_override' => 'https://example.com/reviews/',
);
$GLOBALS['fpf_meta'][14] = $real;
$form                    = stale_box_form( 14 );
fpf_check( 'https://example.com/wide.jpg' === $form['lunara_review_hero_banner'] && '/wp-content/uploads/card.jpg' === $form['lunara_review_card_image'], 'A stored address prints as it is stored.' );
fpf_check( $real['_lunara_review_standfirst'] === $form['lunara_review_standfirst'], 'Text that mentions a reference is content.' );
fpf_check( 0 === substr_count( stale_box_html( 14 ), 'lunara-media-preview is-empty' ), 'Both image previews show.' );
stale_save( 14 );
fpf_check( $real === array_intersect_key( $GLOBALS['fpf_meta'][14], $real ), 'An untouched save keeps every real value.' );
stale_save( 14, array( 'lunara_review_hero_banner' => 'https://example.com/new.jpg', 'lunara_review_standfirst' => 'New standfirst.' ) );
fpf_check( 'https://example.com/new.jpg' === $GLOBALS['fpf_meta'][14][ $hero ] && 'New standfirst.' === $GLOBALS['fpf_meta'][14]['_lunara_review_standfirst'], 'An edit is stored.' );
stale_save( 14, array( 'lunara_review_hero_banner' => '' ) );
fpf_check( '' === $GLOBALS['fpf_meta'][14][ $hero ], 'A cleared control is stored as empty.' );

// 6. With Core loaded, its reader resolves the stale row.
class Lunara_Review_Metadata {
	public static $reads = array();
	public static function read( $post_id, $key ) {
		self::$reads[] = array( (int) $post_id, $key );
		$value         = get_post_meta( $post_id, $key, true );
		if ( 'field_' . ltrim( $key, '_' ) === $value ) {
			$value = get_post_meta( $post_id, ltrim( $key, '_' ), true );
		}
		if ( is_numeric( $value ) ) {
			return 'https://example.com/attachment-' . (int) $value . '.jpg';
		}
		return is_string( $value ) && 0 === strpos( $value, 'https://' ) ? $value : '';
	}
}

$GLOBALS['fpf_meta'][20] = array( $hero => $ref, 'lunara_review_hero_banner' => 734 );
$form                    = stale_box_form( 20 );
fpf_check( in_array( array( 20, $hero ), Lunara_Review_Metadata::$reads, true ), 'A stale row is read through Core.' );
fpf_check( 'https://example.com/attachment-734.jpg' === $form['lunara_review_hero_banner'], 'The box shows the address Core resolved.' );
stale_save( 20 );
fpf_check( 'https://example.com/attachment-734.jpg' === $GLOBALS['fpf_meta'][20][ $hero ], 'An untouched save stores the resolved address.' );

$GLOBALS['fpf_meta'][21] = array( $hero => $ref, 'lunara_review_hero_banner' => $ref );
fpf_check( '' === stale_box_form( 21 )['lunara_review_hero_banner'], 'A row Core cannot resolve prints as empty.' );
stale_save( 21 );
fpf_check( '' === $GLOBALS['fpf_meta'][21][ $hero ], 'Its untouched save leaves the row empty.' );

$GLOBALS['fpf_meta'][22]      = array( $hero => '/wp-content/uploads/relative.jpg' );
Lunara_Review_Metadata::$reads = array();
fpf_check( '/wp-content/uploads/relative.jpg' === stale_box_form( 22 )['lunara_review_hero_banner'], 'A stored value that is not a reference prints as stored with Core loaded.' );
stale_save( 22 );
fpf_check( '/wp-content/uploads/relative.jpg' === $GLOBALS['fpf_meta'][22][ $hero ], 'Its untouched save does not change it.' );

fpf_rerun_with_traps( __FILE__ );
fpf_summary( 'Review editor stale reference' );
