<?php
/**
 * The film and talent records (/film/, /talent/ and their dossiers) print
 * pictures sized to their frames (3.2.156), and a large still stands at the top
 * of a dossier (5.17.1). `--fixture` prints the real templates for the test in
 * a browser (entity-still-browser-runtime.js).
 *
 * Run: php tests/entity-surfaces-posters-runtime.php
 *
 * Measured on live 3.2.154 at 390px (2x): ten 170px index posters fetched
 * 683-768px crops (666 KB) because the cards carried WordPress's default
 * sizes; uploads with no intermediate sizes printed no candidates at all;
 * the dossier poster fetched a 780px file for a 218px frame. On December 26,
 * 2026, 5,152 of 5,269 film pages and every talent page had an empty box at
 * the top, while the library held 1,176 stills. Real functions are extracted from the theme; WordPress is
 * stubbed to WordPress's own behaviour (srcset of the registered sizes,
 * "auto, " in front of a lazy image's sizes).
 */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$checks = 0;
function entity_assert( $condition, $message ) { global $checks; ++$checks; if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); } }

function esc_url( $url ) { return str_replace( '&', '&#038;', (string) $url ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function absint( $value ) { return abs( (int) $value ); }
function __( $text, $domain = '' ) { return $text; }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function home_url( $path = '' ) { return 'https://lunarafilm.com/' . ltrim( (string) $path, '/' ); }
function remove_query_arg( $keys, $url ) {
	$parts = parse_url( $url ); parse_str( $parts['query'] ?? '', $query );
	foreach ( (array) $keys as $key ) { unset( $query[ $key ] ); }
	return strtok( $url, '?' ) . ( $query ? '?' . http_build_query( $query ) : '' );
}
function add_query_arg( $args, $value = null, $url = null ) {
	if ( ! is_array( $args ) ) { $args = array( $args => $value ); } else { $url = $value; }
	$parts = parse_url( $url ); parse_str( $parts['query'] ?? '', $query );
	return strtok( $url, '?' ) . '?' . http_build_query( array_merge( $query, $args ) );
}
function maybe_unserialize( $value ) { return $value; }
function get_permalink( $id ) { return 'https://lunarafilm.com/film/record-' . (int) $id . '/'; }
function get_the_title( $id ) { return 'Record ' . (int) $id; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['entity_meta'][ (int) $id ][ $key ] ?? ''; }
function has_post_thumbnail( $id = null ) { return ! empty( $GLOBALS['entity_thumbs'][ (int) $id ] ); }
function get_post_thumbnail_id( $id = null ) { return (int) ( $GLOBALS['entity_thumbs'][ (int) $id ] ?? 0 ); }
function lunara_attachment_id_for_url( $url ) { return 0; }
// Attachments: a 2000x3000 poster, a 500x750 upload, a 683x1024 portrait, and one without measurements.
$GLOBALS['entity_attachments'] = array(
	101 => array( 'width' => 2000, 'height' => 3000, 'file' => '2026/03/tt0000001-poster.jpg' ),
	102 => array( 'width' => 500, 'height' => 750, 'file' => '2026/07/tt0000002-poster.jpg' ),
	103 => array( 'width' => 683, 'height' => 1024, 'file' => '2026/06/nm0000003-profile.jpg' ),
	104 => array( 'file' => '2026/07/unmeasured.jpg' ),
	105 => array( 'width' => 1280, 'height' => 720, 'file' => '2026/03/tt0000005-backdrop.jpg' ),
	106 => array( 'width' => 2400, 'height' => 1350, 'file' => '2026/08/chosen.jpg' ),
);
function wp_get_attachment_metadata( $id ) { return $GLOBALS['entity_attachments'][ (int) $id ] ?? false; }
function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( ! $meta ) { return false; }
	if ( empty( $meta['width'] ) ) { return 'https://i0.wp.com/lunarafilm.com/wp-content/uploads/' . $meta['file'] . '?quality=82&ssl=1'; } // an unmeasured upload carries no fit= on the CDN
	$box = array( 'full' => array( $meta['width'], $meta['height'] ), 'large' => array( 683, 1024 ), 'medium_large' => array( 768, 1152 ), 'medium' => array( 200, 300 ) )[ $size ] ?? array( 768, 1152 );
	return 'https://i0.wp.com/lunarafilm.com/wp-content/uploads/' . $meta['file'] . '?fit=' . $box[0] . '%2C' . $box[1] . '&quality=82&ssl=1';
}
// wp_get_attachment_image as WordPress builds it: width/height for the size, a srcset of the registered
// sizes narrower than the original plus the original, a caller's src and srcset win, and "auto, " goes
// in front of a lazy image's sizes.
function wp_get_attachment_image( $id, $size = 'thumbnail', $icon = false, $attr = array() ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( ! $meta ) { return ''; }
	$box  = array( 'large' => array( 683, 1024 ), 'medium_large' => array( 768, 1152 ) )[ $size ] ?? array( 768, 1152 );
	$attr = array_merge( array( 'src' => wp_get_attachment_image_url( $id, $size ), 'class' => 'attachment-' . $size . ' size-' . $size . ' wp-post-image', 'alt' => '', 'decoding' => 'async' ), (array) $attr );
	if ( empty( $attr['srcset'] ) && ! empty( $meta['width'] ) ) {
		$widths = array_unique( array_merge( array_filter( array( 200, 683, 768 ), function ( $w ) use ( $meta ) { return $w < (int) $meta['width']; } ), array( (int) $meta['width'] ) ) );
		$attr['srcset'] = implode( ', ', array_map( function ( $w ) use ( $meta ) { return 'https://i0.wp.com/lunarafilm.com/wp-content/uploads/' . $meta['file'] . '?w=' . $w . '&ssl=1 ' . $w . 'w'; }, $widths ) );
	}
	if ( empty( $attr['srcset'] ) ) { unset( $attr['sizes'] ); }
	if ( ( $attr['loading'] ?? '' ) === 'lazy' && ! empty( $attr['sizes'] ) && 0 !== strpos( $attr['sizes'], 'auto' ) ) { $attr['sizes'] = 'auto, ' . $attr['sizes']; }
	$html = '<img width="' . $box[0] . '" height="' . $box[1] . '"';
	foreach ( $attr as $key => $value ) { $html .= ' ' . $key . '="' . esc_attr( $value ) . '"'; }
	return $html . ' />';
}
function get_the_post_thumbnail( $id, $size = 'post-thumbnail', $attr = array() ) { return wp_get_attachment_image( get_post_thumbnail_id( $id ), $size, false, $attr ); }

function entity_extract( $file, $name ) {
	$tokens = token_get_all( file_get_contents( dirname( __DIR__ ) . '/' . $file ) );
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || T_FUNCTION !== $token[0] ) { continue; }
		$j = $i + 1; while ( isset( $tokens[ $j ] ) && ( ! is_array( $tokens[ $j ] ) || T_STRING !== $tokens[ $j ][0] ) ) { ++$j; }
		if ( ( $tokens[ $j ][1] ?? '' ) !== $name ) { continue; }
		$code = ''; $depth = 0; $opened = false;
		for ( $k = $i; $k < count( $tokens ); ++$k ) {
			$part = is_array( $tokens[ $k ] ) ? $tokens[ $k ][1] : $tokens[ $k ]; $code .= $part;
			if ( '{' === $part || ( is_array( $tokens[ $k ] ) && in_array( $tokens[ $k ][0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) { ++$depth; $opened = true; }
			elseif ( '}' === $part && 0 === --$depth && $opened ) { eval( $code ); return; }
		}
	}
	throw new RuntimeException( 'Missing function ' . $name );
}
foreach ( array( 'lunara_resize_wpcom_image_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_upload_size', 'lunara_image_cdn_crop_limit', 'lunara_image_cdn_crop_srcset', 'lunara_image_cdn_width_srcset', 'lunara_image_sizes_for', 'lunara_first_view_picture' ) as $name ) { entity_extract( 'inc/setup.php', $name ); }
entity_extract( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
foreach ( array( 'lunara_entity_poster_img', 'lunara_entity_still', 'lunara_film_scene', 'lunara_film_still', 'lunara_card_still', 'lunara_entity_still_frame', 'lunara_entity_light', 'lunara_entity_person_film', 'lunara_entity_film_nominee', 'lunara_entity_render_card', 'lunara_entity_render_film_card', 'lunara_entity_render_person_card', 'lunara_entity_render_grid' ) as $name ) { entity_extract( 'inc/entity-surfaces.php', $name ); }

function attr( $html, $name ) { return preg_match( '/\s' . $name . '="([^"]*)"/', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES ) : null; }
function widths( $html ) { preg_match_all( '/\s(\d+)w(?:,|$)/', attr( $html, 'srcset' ) ?? '', $m ); $w = array_map( 'intval', $m[1] ); sort( $w ); return $w; }

$GLOBALS['entity_meta']   = array( 1 => array( 'release_year' => '2026' ), 3 => array( 'roles' => array( 'director' ) ), 6 => array( 'roles' => array( 'writer' ), '_lunara_entity_id' => 'nm0000006' ), 7 => array( '_lunara_entity_id' => 'nm0000007' ) );
$GLOBALS['entity_thumbs'] = array( 1 => 101, 2 => 102, 3 => 103, 4 => 104, 5 => 0 );
$card_widths = array( 170, 200, 256, 340, 400, 512, 680 );
$hero_widths = array( 160, 220, 250, 320, 440, 500 );

// ---- A film card: 2:3 crops at the frame's widths, lazy with auto in front of the measured sizes ----
$card = lunara_entity_render_film_card( 1 );
entity_assert( false !== strpos( $card, 'lunara-entity-card--film' ) && false !== strpos( $card, 'Record 1' ) && false !== strpos( $card, '2026' ), 'The film card keeps its title, year and link.' );
entity_assert( attr( $card, 'loading' ) === 'lazy' && attr( $card, 'decoding' ) === 'async', 'An index poster is lazy.' );
entity_assert( attr( $card, 'sizes' ) === 'auto, ' . lunara_image_sizes_for( 'entity-card' ), 'A lazy index poster keeps auto in front of the measured card sizes (got "' . attr( $card, 'sizes' ) . '").' );
entity_assert( widths( $card ) === $card_widths, 'A 2000px poster offers every 2:3 crop width from 170 to 680 (got ' . implode( '/', widths( $card ) ) . ').' );
entity_assert( false !== strpos( attr( $card, 'srcset' ), 'resize=170%2C255' ) && false !== strpos( attr( $card, 'srcset' ), 'resize=680%2C1020' ), 'Each candidate is a crop of the original at the frame ratio.' );
entity_assert( false !== strpos( attr( $card, 'src' ), 'resize=340%2C510' ), 'The src falls back to the 340px crop.' );
entity_assert( false === strpos( $card, 'background-image' ), 'A card paints no inline background.' );

// ---- The cap: a 500px upload stops at its own width; an unmeasured one keeps WordPress's srcset ----
$small = lunara_entity_render_film_card( 2 );
entity_assert( widths( $small ) === array( 170, 200, 256, 340, 400, 500 ), 'A 500x750 upload offers crops to 400w and its own 500px crop, never a 512 or 680px upscale (got ' . implode( '/', widths( $small ) ) . ').' );
$unmeasured = lunara_entity_render_film_card( 4 );
entity_assert( attr( $unmeasured, 'sizes' ) === null && widths( $unmeasured ) === array(), 'An upload without measurements offers no candidates rather than crops the CDN would scale up, and carries no sizes for them.' );
entity_assert( '' === lunara_entity_render_film_card( 5 ), 'A record with no poster is no card, because an empty frame looks like a picture that did not load.' );

// ---- A talent card: the portrait takes the same 2:3 crops ----
$person = lunara_entity_render_person_card( 3 );
entity_assert( false !== strpos( $person, 'is-portrait' ) && widths( $person ) === array( 170, 200, 256, 340, 400, 512, 680 ), 'A 683x1024 portrait in the 2:3 card offers crops to 680px (683 wide, 1024 x 2/3 = 682 tall), none wider (got ' . implode( '/', widths( $person ) ) . ').' );
entity_assert( attr( $person, 'sizes' ) === 'auto, ' . lunara_image_sizes_for( 'entity-card' ), 'The talent card says the same card sizes.' );

// ---- A person without a portrait: the poster of a film, and the card names that film ----
entity_assert( '' === lunara_entity_render_person_card( 6 ), 'Without the Oscars Ledger nobody knows a film.' );
if ( ! class_exists( 'AAT_Ledger_Media' ) ) { // From here on the ledger knows a film of person 6 only. It counts the questions.
	class AAT_Ledger_Media {
		public static $asked = array();
		public static function stand_ins( $ids ) { self::$asked[] = array_values( $ids ); return array(); }
		public static function stand_in( $id ) { return 'nm0000006' === $id ? array( 'attachment' => 101, 'film' => 'tt0000001' ) : array(); }
		public static function nominee( $id ) { return 'tt0000018' === $id ? array( 'attachment' => 103, 'person' => 'nm0000003' ) : array(); }
	}
	class Academy_Awards_Table {
		public static function get_instance() { return new self(); }
		public function lookup_title_label( $id ) { return 'Film ' . $id; }
		public function get_entity_display_name( $kind, $id ) { return 'Person ' . $id; }
	}
}
$film_of = lunara_entity_render_person_card( 6 );
entity_assert( false !== strpos( $film_of, 'tt0000001-poster.jpg' ) && 'Poster of Film tt0000001' === attr( $film_of, 'alt' ), 'A person without a portrait has the poster of a film, and the picture says so.' );
entity_assert( false !== strpos( $film_of, '>Writer · Film tt0000001<' ) && false === strpos( $film_of, 'is-portrait' ), 'The card names the film, so nobody takes the poster for a portrait.' );
entity_assert( false === strpos( $person, 'Film tt' ), 'A person with a portrait has no film beside it.' );

// ---- A grid: pictures first, and who has none stands below as a name ----
$grid = lunara_entity_render_grid( array( 7, 3, 6 ), 'lunara_entity_render_person_card', 'is-people' );
entity_assert( 2 === substr_count( $grid, '<article' ) && 2 === substr_count( $grid, '<img' ), 'Every card of a grid has a picture.' );
entity_assert( false !== strpos( $grid, '<ul class="lunara-entity-names"><li><a href="https://lunarafilm.com/film/record-7/">Record 7</a></li></ul>' ), 'A person without any picture keeps a link below the grid.' );
entity_assert( array( array( 'nm0000007', 'nm0000006' ) ) === AAT_Ledger_Media::$asked, 'One question for everybody without a portrait.' );
entity_assert( false === strpos( lunara_entity_render_grid( array( 1, 2 ), 'lunara_entity_render_film_card' ), '<ul' ) && false === strpos( lunara_entity_render_grid( array( 5 ), 'lunara_entity_render_film_card' ), '<div' ), 'There is no empty list, and no empty grid.' );

// ---- The grid of an archive opens the page (5.20.1): 2 rows of a phone load at once, from the server of the page ----
$GLOBALS['entity_thumbs'] += array( 31 => 101, 32 => 102, 33 => 103, 34 => 101, 35 => 102, 36 => 103 );
foreach ( array( 'film', 'person' ) as $kind ) {
	foreach ( array( 'is-archive' => array( 'eager', 'eager', 'eager', 'eager', 'lazy', 'lazy' ), 'is-people' => array_fill( 0, 6, 'lazy' ) ) as $class => $expected ) {
		preg_match_all( '#<img[^>]+>#', lunara_entity_render_grid( range( 31, 36 ), "lunara_entity_render_{$kind}_card", $class ), $pictures );
		entity_assert( $expected === array_map( static fn( $picture ) => attr( $picture, 'loading' ), $pictures[0] ), "The {$class} grid of {$kind} cards loads the right pictures first." );
		foreach ( $pictures[0] as $picture ) {
			$first = 'eager' === attr( $picture, 'loading' );
			entity_assert( $first === ( false === strpos( $picture, 'i0.wp.com' ) ) && $first === ( 0 !== strpos( attr( $picture, 'sizes' ), 'auto' ) ), 'A picture of the first view comes from the server of the page, and a browser knows its width at once: ' . $picture );
		}
	}
}

// ---- The dossier hero: eager, no auto, the hero sizes ----
$hero = lunara_entity_poster_img( 1, 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high' ), 'entity-hero', $hero_widths, 250 );
entity_assert( attr( $hero, 'loading' ) === 'eager' && attr( $hero, 'fetchpriority' ) === 'high', 'The hero poster is eager with high priority.' );
entity_assert( false === strpos( $hero, 'i0.wp.com' ) && false !== strpos( attr( $hero, 'src' ), 'https://lunarafilm.com/wp-content/uploads/' ), 'The hero comes from the server of the page.' );
entity_assert( attr( $hero, 'sizes' ) === lunara_image_sizes_for( 'entity-hero' ) && 0 !== strpos( (string) attr( $hero, 'sizes' ), 'auto' ), 'An eager hero carries the measured hero sizes with no auto (got "' . attr( $hero, 'sizes' ) . '").' );
entity_assert( widths( $hero ) === $hero_widths && false !== strpos( attr( $hero, 'src' ), 'resize=250%2C375' ), 'The hero offers crops from 160 to 500px and falls back to the 250px crop.' );
entity_assert( '' === lunara_entity_poster_img( 5, 'large', array(), 'entity-hero', $hero_widths, 250 ), 'A record with no poster prints no hero picture.' );

// ---- The still at the top: what an editor uploaded, then the scene that was chosen by eye, then what a program brought, then the Oscars Ledger ----
foreach ( array( 'lunara_calls_upload', 'lunara_calls_art', 'lunara_calls_image' ) as $name ) { entity_extract( 'inc/oscar-calls.php', $name ); }
entity_extract( 'inc/ballot.php', 'lunara_ballot_path' );
function lunara_calls_focus( $src, $id = 0 ) { return 106 === $id ? array( .7, .4 ) : array( .5, .3 ); } // An editor placed the point of picture 106.
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $field, $id ) { return 'post_author' === $field && 106 === $id ? '7' : '0'; } } // A person uploaded picture 106. A program brought all others.
function wp_get_attachment_url( $id ) { return 'https://lunarafilm.com/wp-content/uploads/' . wp_get_attachment_metadata( $id )['file']; }
$at_tmdb = 'https://image.tmdb.org/t/p/original/abc123.jpg';
$GLOBALS['entity_meta'] += array(
	11 => array( '_lunara_entity_id' => 'tt0000011', 'backdrop_image' => 106, 'tmdb_backdrop_url' => $at_tmdb ),
	12 => array( '_lunara_entity_id' => 'tt0000012', 'tmdb_backdrop_url' => 'https://image.tmdb.org/t/p/w1280/abc123.jpg' ),
	13 => array( '_lunara_entity_id' => 'tt0000013', 'release_year' => '2004' ),
	14 => array( '_lunara_entity_id' => 'tt0000014' ),
	15 => array( '_lunara_entity_id' => 'nm0000015' ),
	16 => array( '_lunara_entity_id' => 'nm0000016' ),
	17 => array( '_lunara_entity_id' => 'nm0000006' ),
	18 => array( '_lunara_entity_id' => 'tt0000018' ),
	19 => array( '_lunara_entity_id' => 'tt0000019' ),
	20 => array( '_lunara_entity_id' => 'tt0000020', 'backdrop_image' => 105, 'tmdb_backdrop_url' => $at_tmdb ),
	21 => array( '_lunara_entity_id' => 'tt0000021', 'backdrop_image' => 105, 'tmdb_backdrop_url' => $at_tmdb ),
	22 => array( '_lunara_entity_id' => 'tt0000022', 'backdrop_image' => 105, 'tmdb_backdrop_url' => $at_tmdb ),
	23 => array( '_lunara_entity_id' => 'tt0000022', 'backdrop_image' => 106 ),
	24 => array( '_lunara_entity_id' => 'tt0000024', 'backdrop_image' => 105, 'tmdb_backdrop_url' => $at_tmdb ),
	25 => array( '_lunara_entity_id' => 'tt0000024', 'backdrop_image' => 106 ),
);
$GLOBALS['entity_thumbs'] += array( 11 => 101, 13 => 101, 14 => 101, 15 => 103 );
entity_assert( array() === lunara_entity_still( 13 ) && '' === lunara_entity_still_frame( array() ), 'Without the Oscars Ledger nobody knows a still, and no frame stands there.' );
if ( ! class_exists( 'AAT_Film_Stills' ) ) { // From here on the ledger knows some.
	class AAT_Film_Stills {
		public static function of( $id ) {
			return array(
				'tt0000011' => array( 'film' => 'tt0000011', 'attachment' => 105, 'url' => '', 'width' => 0, 'height' => 0 ),
				'tt0000013' => array( 'film' => 'tt0000013', 'attachment' => 105, 'url' => '', 'width' => 0, 'height' => 0 ),
				'nm0000015' => array( 'film' => 'tt0000001', 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/original/won.jpg', 'width' => 3840, 'height' => 2160 ),
				'nm0000016' => array( 'film' => 'tt0000001', 'attachment' => 105, 'url' => '', 'width' => 0, 'height' => 0 ),
			)[ $id ] ?? array();
		}
		public static function chosen( $id, $photo = false ) {
			$path = in_array( $id, array( 'tt0000011', 'tt0000020' ), true ) ? 'scene' : ( $photo && 'tt0000024' === $id ? 'on-the-set' : '' ); // Of film 24 TMDB has only photos of the set.
			return $path ? array( 'film' => $id, 'attachment' => 0, 'url' => 'https://image.tmdb.org/t/p/original/' . $path . '.jpg', 'width' => 3840, 'height' => 2160 ) : array();
		}
		public static function none( $id ) { return 'tt0000022' === $id; } // TMDB has only the art of its poster.
	}
}
$chosen = lunara_entity_still_frame( lunara_entity_still( 11 ) );
entity_assert( false !== strpos( attr( $chosen, 'src' ), 'chosen.jpg' ) && false !== strpos( attr( $chosen, 'style' ), '--x:0.7;--y:0.4' ), 'The Backdrop Image that an editor uploaded comes first, also before a chosen scene, around the point that they placed.' );
entity_assert( widths( $chosen ) === array( 640, 960, 1280, 1600, 1920 ) && attr( $chosen, 'sizes' ) === lunara_image_sizes_for( 'entity-still' ), 'The still offers 640 to 1920 pixels for its frame.' );
entity_assert( attr( $chosen, 'loading' ) === 'eager' && attr( $chosen, 'fetchpriority' ) === 'high' && attr( $chosen, 'alt' ) === '', 'It loads first, and the words beside it say what it is.' );
entity_assert( false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 20 ) ), 'src' ), 'original/scene.jpg' ), 'The scene that was chosen by eye takes the place of a picture that a program brought.' );
entity_assert( false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 21 ) ), 'src' ), 'tt0000005-backdrop.jpg' ), 'Without a chosen scene the picture of the program stays.' );
entity_assert( false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 24 ) ), 'src' ), 'original/on-the-set.jpg' ) && array() === lunara_film_scene( 'tt0000024' ), 'So does a photo of the set that was chosen by eye, but only on the page of that film: it is no scene.' );
entity_assert( false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 25 ) ), 'src' ), 'chosen.jpg' ), 'What an editor uploaded comes before it.' );
entity_assert( array() === lunara_entity_still( 22 ) && false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 23 ) ), 'src' ), 'chosen.jpg' ), 'A film of which nobody knows a good still shows none, unless an editor uploads one.' );
entity_assert( false !== strpos( attr( lunara_entity_still_frame( lunara_entity_still( 12 ) ), 'src' ), 'i0.wp.com/image.tmdb.org/t/p/original/abc123.jpg' ), 'The address of an older import comes next, from its original through the CDN.' );
$library = lunara_entity_still_frame( lunara_entity_still( 13 ) );
entity_assert( false !== strpos( attr( $library, 'src' ), 'tt0000005-backdrop.jpg' ) && widths( $library ) === array( 640, 960, 1280 ), 'Then the still of the library, never wider than its file (got ' . implode( '/', widths( $library ) ) . ').' );

// ---- The same still on a card of another page ----
$card = lunara_card_still( lunara_film_still( 'tt0000013' ), 'oscars-door' );
entity_assert( false !== strpos( attr( $card, 'src' ), 'tt0000005-backdrop.jpg' ) && attr( $card, 'sizes' ) === lunara_image_sizes_for( 'oscars-door' ) && '' !== attr( $card, 'sizes' ) && attr( $card, 'loading' ) === 'lazy', 'A card has the still of a film, in the size of its own frame, and loads it late.' );
entity_assert( false !== strpos( $card, '<span>Film tt0000013</span></span>' ) && 1 === substr_count( $card, 'aria-hidden="true"' ) && attr( $card, 'alt' ) === '', 'The name of the film stands on it. For a screen reader the words of the card are enough.' );
entity_assert( '' === lunara_card_still( lunara_film_still( 'tt0000014' ), 'oscars-door' ), 'A film without a still gives no empty frame.' );
$whole = lunara_card_still( array( 'whole' => true ) + lunara_calls_upload( 105 ), 'oscars-way-on' );
entity_assert( false !== strpos( $whole, 'class="lunara-card-still is-whole"' ) && false === strpos( $whole, '<span>' ), 'A picture that must not be cut stays whole, and one without a film says nothing.' );

// ---- The real templates ----
function get_post_type() { return $GLOBALS['entity_page'][1]; }
function get_header() {}
function get_footer() {}
function have_posts() { return ! $GLOBALS['entity_done']; }
function the_post() { $GLOBALS['entity_done'] = true; }
function get_the_ID() { return $GLOBALS['entity_page'][0]; }
function the_title() { echo esc_html( $GLOBALS['entity_page'][2] ); }
function get_the_content() { return ''; }
function get_the_terms() { return false; }
function is_wp_error() { return false; }
function esc_html_e( $text ) { echo esc_html( $text ); }
function entity_page( $id, $type, $title ) {
	$GLOBALS['entity_page'] = array( $id, $type, $title );
	$GLOBALS['entity_done'] = false;
	$GLOBALS['entity_thumbs'][0] = $GLOBALS['entity_thumbs'][ $id ] ?? 0; // has_post_thumbnail() without a number means the open page.
	ob_start();
	include dirname( __DIR__ ) . '/single-' . $type . '.php';
	return ob_get_clean();
}
$pages = array(
	'film'   => entity_page( 13, 'movie', 'The Lord of the Rings: The Return of the King' ),
	'bare'   => entity_page( 14, 'movie', 'An Officer and a Gentleman' ),
	'person' => entity_page( 15, 'person', 'Philip Seymour Hoffman' ),
	'alone'  => entity_page( 16, 'person', 'A Technician of the First Years' ),
	'poster' => entity_page( 17, 'person', 'A Person With a Poster' ),
	'short'  => entity_page( 18, 'movie', 'A Short Without a Poster' ),
	'words'  => entity_page( 19, 'movie', 'A Short Without Anything' ),
);
$count = static function ( $page, $what ) use ( $pages ) { return substr_count( $pages[ $page ], $what ); };
entity_assert( array( 1, 1, 1 ) === array( $count( 'film', 'class="lunara-entity-still"' ), $count( 'film', ' has-still"' ), $count( 'film', '<div class="lunara-entity-hero-poster">' ) ), 'A film page: the still, and the poster beside it.' );
entity_assert( 1 === $count( 'film', 'fetchpriority="high"' ) && 1 === $count( 'bare', 'fetchpriority="high"' ), 'One picture comes first: the still, and the poster where there is no still.' );
entity_assert( 0 === $count( 'bare', 'lunara-entity-still' ) + $count( 'bare', 'has-still' ), 'A film without a still has no frame for one.' );
$light = static function ( $page ) use ( $pages ) { return preg_match( '~ has-light".*<div class="lunara-entity-light" aria-hidden="true"><img src="([^"]+)" width="80" height="120" alt=""~s', $pages[ $page ], $found ) ? html_entity_decode( $found[1] ) : ''; };
entity_assert( false !== strpos( $light( 'bare' ), 'tt0000001-poster.jpg' ) && false !== strpos( rawurldecode( $light( 'bare' ) ), 'resize=80,120' ), 'It stands in the light of its own poster, from a tiny copy (got ' . $light( 'bare' ) . ').' );
entity_assert( '' !== $light( 'poster' ) && '' !== $light( 'short' ) && $light( 'poster' ) !== $light( 'short' ), 'A person has the light of the poster beside them, and a film with a portrait the light of the portrait.' );
entity_assert( array( '', '', '' ) === array( $light( 'film' ), $light( 'person' ), $light( 'words' ) ), 'A page with a still, or without any picture, has no other light.' );
entity_assert( 1 === $count( 'short', 'lunara-entity-hero-poster is-portrait' ) && 1 === $count( 'short', 'alt="Person nm0000003"' ) && 1 === $count( 'short', 'In the picture: <a href="https://lunarafilm.com/oscars/name/nm0000003/">Person nm0000003</a>' ), 'A film without a poster has the portrait of a nominee, and the page names that person.' );
entity_assert( 0 === $count( 'words', '<img' ) + $count( 'words', 'lunara-entity-hero-poster' ) + $count( 'words', 'In the picture' ), 'Without any picture the words stand alone.' );
entity_assert( 1 === $count( 'person', 'The still: Film tt0000001' ) && 1 === $count( 'person', 'is-portrait' ) && 0 === $count( 'film', 'The still:' ), 'A person stands beside the still of a film, and the page names that film.' );
entity_assert( 1 === $count( 'alone', 'lunara-entity-still"' ) && 0 === $count( 'alone', 'lunara-entity-hero-poster' ) && 0 === $count( 'alone', 'On the poster' ), 'A person without a portrait needs no poster of a film beside its still.' );
entity_assert( 1 === $count( 'poster', 'On the poster: Film tt0000001' ) && 0 === $count( 'poster', 'has-still' ), 'Without a still the poster of a film stands there, as before.' );
if ( in_array( '--fixture', $argv ?? array(), true ) ) { echo json_encode( $pages ); exit; }

// ---- Source facts: the templates print no inline backgrounds ----
foreach ( array( 'single-movie.php', 'single-person.php', 'inc/entity-surfaces.php' ) as $file ) {
	entity_assert( false === strpos( (string) file_get_contents( dirname( __DIR__ ) . '/' . $file ), 'background-image' ), $file . ' prints no inline background-image.' );
}

echo "entity-surfaces-posters-runtime: {$checks} checks passed.\n";
