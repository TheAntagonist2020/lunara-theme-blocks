<?php
/**
 * A Journal trailer filed in the canonical field shows on the page.
 *
 * Run: php tests/trailer-url-fallback-runtime.php
 *
 * The real inc/trailers.php is loaded, with the real Journal field reader.
 * The edit-screen trailer field still wins. A Journal entry with no value
 * there falls back to journal_trailer_url. Reviews do not use that field.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

$GLOBALS['trailer_types'] = array( 1 => 'journal', 2 => 'journal', 3 => 'journal', 4 => 'review', 5 => 'journal', 6 => 'journal' );

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function __( $text ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( $url ); }
function esc_url_raw( $url ) { return trim( (string) $url ); }
function esc_html__( $text ) { return esc_html( $text ); }
function esc_attr__( $text ) { return esc_attr( $text ); }
function esc_html_e( $text ) { echo esc_html( $text ); }
function esc_attr_e( $text ) { echo esc_attr( $text ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function get_post_type( $post_id ) { return isset( $GLOBALS['trailer_types'][ $post_id ] ) ? $GLOBALS['trailer_types'][ $post_id ] : false; }
function has_post_thumbnail( $post_id ) { return false; }
function is_admin() { return false; }

foreach ( array( 'lunara_journal_field_has_value', 'lunara_get_journal_field_value' ) as $trailer_function ) {
	fpf_extract( 'inc/journal-family.php', $trailer_function );
}
require dirname( __DIR__ ) . '/inc/trailers.php';

function trailer_embed_id( $post_id ) {
	return preg_match( '#youtube\.com/embed/([A-Za-z0-9_-]+)#', lunara_render_trailer_module( $post_id ), $match ) ? $match[1] : '';
}

$GLOBALS['fpf_meta'][1] = array( '_lunara_trailer_url' => 'https://www.youtube.com/watch?v=EDITOR0001' );
$GLOBALS['fpf_meta'][2] = array( 'journal_trailer_url' => 'https://youtu.be/CANON00002', '_journal_trailer_url' => 'field_lunara_journal_trailer_url' );
$GLOBALS['fpf_meta'][3] = array( '_lunara_trailer_url' => 'https://www.youtube.com/watch?v=EDITOR0003', 'journal_trailer_url' => 'https://youtu.be/CANON00003' );
$GLOBALS['fpf_meta'][4] = array( 'journal_trailer_url' => 'https://youtu.be/CANON00004' );
$GLOBALS['fpf_meta'][5] = array( 'journal_trailer_url' => 'https://videos.example.com/not-supported' );
$GLOBALS['fpf_meta'][6] = array( '_lunara_trailer_url' => '   ', 'journal_trailer_url' => array( 'not', 'a', 'string' ) );

if ( in_array( '--fixture', $argv, true ) ) { // For tests/trailer-picture-browser-runtime.js.
	echo lunara_render_trailer_module( 1 );
	exit;
}

fpf_check( 'https://www.youtube.com/watch?v=EDITOR0001' === lunara_get_trailer_url( 1 ) && lunara_post_has_trailer( 1 ), 'The edit-screen trailer field reads as before.' );
fpf_check( 'EDITOR0001' === trailer_embed_id( 1 ), 'Its module embeds the stored video.' );

fpf_check( 'https://youtu.be/CANON00002' === lunara_get_trailer_url( 2 ), 'A Journal entry with only the canonical trailer field reads it.' );
fpf_check( lunara_post_has_trailer( 2 ), 'That entry counts as having a trailer.' );
fpf_check( false !== strpos( lunara_render_trailer_card_badge( 2, 'journal-card' ), 'lunara-trailer-card-badge is-journal-card' ), 'Its archive card shows the trailer badge.' );
$module = lunara_render_trailer_module( 2 );
fpf_check( false !== strpos( $module, '<section class="lunara-trailer-module"' ) && 'CANON00002' === trailer_embed_id( 2 ), 'Its module embeds the canonical video.' );
fpf_check( false !== strpos( $module, '<h2 class="lunara-trailer-title">Official Trailer</h2>' ), 'The module uses the default label.' );

fpf_check( 'https://www.youtube.com/watch?v=EDITOR0003' === lunara_get_trailer_url( 3 ) && 'EDITOR0003' === trailer_embed_id( 3 ), 'When both fields hold a value, the edit-screen field wins.' );
fpf_check( 'CANON00003' === preg_replace( '#.*/embed/([A-Za-z0-9_-]+).*#s', '$1', lunara_render_trailer_module( 3, array( 'url' => 'https://youtu.be/CANON00003' ) ) ), 'An explicit address passed to the module still wins over both.' );

fpf_check( '' === lunara_get_trailer_url( 4 ) && ! lunara_post_has_trailer( 4 ) && '' === lunara_render_trailer_module( 4 ), 'A review does not read the Journal field.' );
fpf_check( ! lunara_post_has_trailer( 5 ) && '' === lunara_render_trailer_module( 5 ) && '' === lunara_render_trailer_card_badge( 5 ), 'An unsupported host in the canonical field prints nothing.' );
fpf_check( '' === lunara_get_trailer_url( 6 ) && ! lunara_post_has_trailer( 6 ), 'Blank and malformed values read as no trailer.' );
fpf_check( '' === lunara_get_trailer_url( 0 ) && ! lunara_post_has_trailer( 0 ), 'No post ID reads as no trailer.' );

// The edit-screen box says where a fallback trailer comes from.
function wp_nonce_field() {}
function selected( $selected, $current = true ) {
	if ( (string) $selected === (string) $current ) {
		echo ' selected="selected"';
	}
}
function esc_textarea( $text ) { return esc_html( $text ); }

function trailer_box_html( $post_id ) {
	ob_start();
	lunara_trailer_meta_box_render( (object) array( 'ID' => $post_id ) );
	return ob_get_clean();
}
function trailer_box_url_value( $html ) {
	return preg_match( '#name="lunara_trailer_url" value="([^"]*)"#', $html, $match ) ? $match[1] : null;
}
function trailer_box_fallback_note( $html ) {
	return preg_match( '#<p class="description lunara-trailer-meta-fallback">(.*?)</p>#s', $html, $match ) ? trim( preg_replace( '/\s+/', ' ', strip_tags( $match[1] ) ) ) : '';
}

$box = trailer_box_html( 2 );
fpf_check( '' === trailer_box_url_value( $box ), 'The box does not copy the Journal field into its own URL input.' );
fpf_check( false !== strpos( trailer_box_fallback_note( $box ), 'https://youtu.be/CANON00002' ) && false !== strpos( trailer_box_fallback_note( $box ), 'journal_trailer_url' ), 'With no URL of its own, the box names the Journal field and shows the address the page uses.' );

$box = trailer_box_html( 1 );
fpf_check( 'https://www.youtube.com/watch?v=EDITOR0001' === trailer_box_url_value( $box ) && '' === trailer_box_fallback_note( $box ), 'An entry with its own trailer URL shows no fallback note.' );
fpf_check( '' === trailer_box_fallback_note( trailer_box_html( 3 ) ), 'When both fields hold a value, the box shows no fallback note.' );
fpf_check( '' === trailer_box_fallback_note( trailer_box_html( 4 ) ), 'A review shows no fallback note.' );
fpf_check( '' === trailer_box_fallback_note( trailer_box_html( 6 ) ), 'A blank URL with no usable Journal address shows no fallback note.' );

$GLOBALS['fpf_meta'][7]      = array( '_lunara_trailer_url' => '', 'journal_trailer_url' => 'https://youtu.be/CANON00007?a=1&b="><script>x</script>' );
$GLOBALS['trailer_types'][7] = 'journal';
$box                         = trailer_box_html( 7 );
fpf_check( false === strpos( $box, '<script>x</script>' ) && false !== strpos( $box, '&lt;script&gt;x&lt;/script&gt;' ), 'The address in the note is escaped.' );
fpf_check( false !== strpos( trailer_box_fallback_note( $box ), 'CANON00007' ), 'After the editor saves an empty URL, the note still shows where the trailer comes from.' );

// Trailer placement defaults to end and skips auto-injection for replace_hero / manual.
fpf_check( 'end' === lunara_get_trailer_placement( 1 ), 'Unset trailer placement defaults to end of article.' );
$GLOBALS['fpf_meta'][8]      = array( '_lunara_trailer_url' => 'https://youtu.be/PLACE00008', '_lunara_trailer_placement' => 'replace_hero' );
$GLOBALS['trailer_types'][8] = 'journal';
fpf_check( '<p>Intro.</p><p>Body.</p>' === lunara_insert_trailer_into_content_html( '<p>Intro.</p><p>Body.</p>', 8 ), 'replace_hero does not duplicate the trailer inside article content.' );
$GLOBALS['fpf_meta'][9]      = array( '_lunara_trailer_url' => 'https://youtu.be/PLACE00009', '_lunara_trailer_placement' => 'manual' );
$GLOBALS['trailer_types'][9] = 'journal';
fpf_check( '<p>Intro.</p><p>Body.</p>' === lunara_insert_trailer_into_content_html( '<p>Intro.</p><p>Body.</p>', 9 ), 'manual placement does not auto-inject the trailer.' );
$GLOBALS['fpf_meta'][10]      = array( '_lunara_trailer_url' => 'https://youtu.be/PLACE00010', '_lunara_trailer_placement' => 'invalid-placement' );
$GLOBALS['trailer_types'][10] = 'journal';
fpf_check( 'end' === lunara_get_trailer_placement( 10 ), 'Invalid placement falls back to end.' );

fpf_summary( 'Trailer address fallback' );
fpf_rerun_with_traps( __FILE__ );
