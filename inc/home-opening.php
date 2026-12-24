<?php
/**
 * The opening of Home: the position of the lead image, the height of the hero,
 * and the space between the sections (5.7.1).
 *
 * The block editor reads and writes them through the core site entity
 * (`lunara_home_opening`), so a change joins the page's normal Save and Undo.
 *
 * - The sizes are theme mods.
 * - The image position belongs to the story, not to Home: it is the
 *   `hero_banner` position that the Image Framing Studio of Lunara Core
 *   already stores with a review. When Home features another story, that
 *   story brings its own position.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The position of a lead image that nobody placed. A still is wider than
 * tall and the hero shows only part of its height, so the cut has to fall at
 * the bottom: heads stand near the top edge.
 */
const LUNARA_HOME_OPENING_FOCUS = array( 'x' => 50, 'y' => 4 );

/**
 * The sizes: theme mod, label, help, range, default and unit.
 *
 * @return array<string,array<string,mixed>>
 */
function lunara_home_opening_sizes() {
	return array(
		'hero_height'   => array(
			'mod'     => 'lunara_home_hero_height',
			'label'   => __( 'Hero height (%)', 'lunara-film' ),
			'help'    => __( 'Share of the screen. A taller hero shows more of the image.', 'lunara-film' ),
			'min'     => 40,
			'max'     => 95,
			'default' => 66,
		),
		'hero_gap'      => array(
			'mod'     => 'lunara_home_hero_gap',
			'label'   => __( 'Space under the hero (px)', 'lunara-film' ),
			'help'    => __( '0 puts the next section directly under the image.', 'lunara-film' ),
			'min'     => 0,
			'max'     => 120,
			'default' => 0,
		),
		'panel_space'   => array(
			'mod'     => 'lunara_home_panel_space',
			'label'   => __( 'Space inside a section, top and bottom (px)', 'lunara-film' ),
			'help'    => __( 'The empty area above and below the content of a colored section.', 'lunara-film' ),
			'min'     => 16,
			'max'     => 120,
			'default' => 36,
		),
		'section_space' => array(
			'mod'     => 'lunara_home_section_space',
			'label'   => __( 'Space between sections (px)', 'lunara-film' ),
			'help'    => __( 'A phone uses less of it.', 'lunara-film' ),
			'min'     => 0,
			'max'     => 120,
			'default' => 40,
		),
	);
}

/**
 * One size, inside its range.
 *
 * @param string $key   Key of lunara_home_opening_sizes().
 * @param mixed  $value A value to check, or null for the saved one.
 * @return int
 */
function lunara_home_opening_size( $key, $value = null ) {
	$size  = lunara_home_opening_sizes()[ $key ];
	$value = null === $value ? get_theme_mod( $size['mod'], $size['default'] ) : $value;
	if ( ! is_numeric( $value ) ) {
		return $size['default'];
	}
	return max( $size['min'], min( $size['max'], (int) round( (float) $value ) ) );
}

/**
 * The position that someone gave a story's lead image.
 *
 * Saving a review in the editor stores the Studio's untouched default
 * (50% 30%) with it, so that value alone is not a choice.
 *
 * @param int $post_id The story.
 * @return array{x:int,y:int}|null Null when nobody placed the image.
 */
function lunara_home_opening_chosen_focus( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || ! function_exists( 'lunara_get_post_image_framing' ) ) {
		return null;
	}
	$framing = lunara_get_post_image_framing( $post_id, 'hero_banner' );
	$slots   = lunara_home_opening_slots( $post_id );
	$placed  = isset( $slots['hero_banner']['focal_x'] ) || isset( $slots['hero_banner']['focal_y'] );
	if ( ! $placed && 50 === (int) $framing['focal_x'] && 30 === (int) $framing['focal_y'] ) {
		return null;
	}
	return array( 'x' => (int) $framing['focal_x'], 'y' => (int) $framing['focal_y'] );
}

/**
 * The saved position of each placement of a story.
 *
 * @param int $post_id The story.
 * @return array
 */
function lunara_home_opening_slots( $post_id ) {
	$slots = get_post_meta( $post_id, '_lunara_image_framing_slots', true );
	if ( is_string( $slots ) ) {
		$slots = json_decode( $slots, true );
	}
	return is_array( $slots ) ? $slots : array();
}

/**
 * Place a story's lead image, or give it back to the default.
 *
 * Only the position changes: a crop, a zoom and the other placements that the
 * Studio saved stay as they are.
 *
 * @param int                    $post_id The story.
 * @param array{x:int,y:int}|null $focus   Null for the default position.
 * @return bool Whether the story took it.
 */
function lunara_home_opening_save_focus( $post_id, $focus ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || ! get_post( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	$slots = lunara_home_opening_slots( $post_id );
	$entry = isset( $slots['hero_banner'] ) && is_array( $slots['hero_banner'] ) ? $slots['hero_banner'] : array();
	unset( $entry['focal_x'], $entry['focal_y'] );
	if ( $focus ) {
		$entry['focal_x'] = $focus['x'];
		$entry['focal_y'] = $focus['y'];
	}
	$slots['hero_banner'] = $entry;
	$slots                = array_filter( $slots );
	if ( $slots ) {
		update_post_meta( $post_id, '_lunara_image_framing_slots', $slots );
	} else {
		delete_post_meta( $post_id, '_lunara_image_framing_slots' );
	}
	clean_post_cache( $post_id );
	do_action( 'lunara_image_framing_updated', $post_id, 0, 'hero_banner' );
	return true;
}

/**
 * A position inside the image.
 *
 * @param mixed $focus array( 'x' => %, 'y' => % ).
 * @return array{x:int,y:int}|null
 */
function lunara_home_opening_clean_focus( $focus ) {
	if ( ! is_array( $focus ) || ! isset( $focus['x'], $focus['y'] ) || ! is_numeric( $focus['x'] ) || ! is_numeric( $focus['y'] ) ) {
		return null;
	}
	return array(
		'x' => max( 0, min( 100, (int) round( (float) $focus['x'] ) ) ),
		'y' => max( 0, min( 100, (int) round( (float) $focus['y'] ) ) ),
	);
}

/**
 * The lead image as the editor needs it: the story, the picture that Home
 * shows, and its position.
 *
 * @return array{id:int,title:string,image:string,x:int,y:int,chosen:bool}
 */
function lunara_home_opening_focus() {
	$lead   = lunara_get_home_front_door_lead();
	$id     = absint( $lead['post_id'] ?? 0 );
	$image  = '';
	$markup = (string) lunara_home_front_door_lead_image( $lead );
	// The markup, not the address of the original: the Studio can put a crop there.
	if ( preg_match( '/\ssrc="([^"]+)"/', $markup, $match ) ) {
		$image = html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' );
	}
	$chosen = lunara_home_opening_chosen_focus( $id );
	return array_merge(
		array(
			'id'     => $id,
			'title'  => html_entity_decode( wp_strip_all_tags( (string) $lead['title'] ), ENT_QUOTES, 'UTF-8' ),
			'image'  => $image,
			'chosen' => (bool) $chosen,
		),
		$chosen ? $chosen : LUNARA_HOME_OPENING_FOCUS
	);
}

/**
 * Print the sizes. `.home.home` also matches the editor canvas, where a
 * wrapper stands in for the body.
 */
function lunara_home_opening_css() {
	if ( ! is_front_page() ) {
		return;
	}
	$focus = lunara_home_opening_chosen_focus( absint( lunara_get_home_front_door_lead()['post_id'] ?? 0 ) );
	$focus = $focus ? $focus : LUNARA_HOME_OPENING_FOCUS;
	printf(
		'<style id="lunara-home-opening">.home.home{--lunara-hero-screen:%1$d;--lunara-hero-gap:%2$dpx;--lunara-panel-space:%3$dpx;--lunara-section-space:%4$dpx;--lunara-hero-focus:%5$d%% %6$d%%}</style>' . "\n",
		(int) lunara_home_opening_size( 'hero_height' ),
		(int) lunara_home_opening_size( 'hero_gap' ),
		(int) lunara_home_opening_size( 'panel_space' ),
		(int) lunara_home_opening_size( 'section_space' ),
		(int) $focus['x'],
		(int) $focus['y']
	);
}
add_action( 'wp_head', 'lunara_home_opening_css', 46 );

/* ---------------------------------------------------- The block editor ---- */

/** The group as one property of the site, in the REST settings. */
function lunara_home_opening_register_setting() {
	$number     = array( 'type' => 'integer' );
	$properties = array(
		'focus' => array(
			'type'       => 'object',
			'properties' => array(
				'id'     => $number,
				'title'  => array( 'type' => 'string' ),
				'image'  => array( 'type' => 'string' ),
				'x'      => array( 'type' => 'number' ),
				'y'      => array( 'type' => 'number' ),
				'chosen' => array( 'type' => 'boolean' ),
			),
		),
	);
	foreach ( lunara_home_opening_sizes() as $key => $size ) {
		$properties[ $key ] = $number;
	}
	register_setting(
		'lunara_home_opening',
		'lunara_home_opening',
		array(
			'type'         => 'object',
			'label'        => __( 'Homepage: top image and spacing', 'lunara-film' ),
			'show_in_rest' => array(
				'schema' => array(
					'type'       => 'object',
					'properties' => $properties,
				),
			),
		)
	);
}
add_action( 'init', 'lunara_home_opening_register_setting' );

/** Answer with the theme mods and the lead story; no option of this name exists. */
function lunara_home_opening_read_setting( $result, $name ) {
	if ( 'lunara_home_opening' !== $name ) {
		return $result;
	}
	$values = array( 'focus' => lunara_home_opening_focus() );
	foreach ( array_keys( lunara_home_opening_sizes() ) as $key ) {
		$values[ $key ] = lunara_home_opening_size( $key );
	}
	return $values;
}
add_filter( 'rest_pre_get_setting', 'lunara_home_opening_read_setting', 10, 2 );

/** Save what the editor sends, each value where it belongs. */
function lunara_home_opening_write_setting( $updated, $name, $value ) {
	if ( 'lunara_home_opening' !== $name ) {
		return $updated;
	}
	$value = is_array( $value ) ? $value : array();
	foreach ( lunara_home_opening_sizes() as $key => $size ) {
		if ( isset( $value[ $key ] ) ) {
			set_theme_mod( $size['mod'], lunara_home_opening_size( $key, $value[ $key ] ) );
		}
	}
	if ( isset( $value['focus']['id'], $value['focus']['chosen'] ) ) {
		$id    = absint( $value['focus']['id'] );
		$focus = $value['focus']['chosen'] ? lunara_home_opening_clean_focus( $value['focus'] ) : null;
		if ( $focus !== lunara_home_opening_chosen_focus( $id ) ) {
			lunara_home_opening_save_focus( $id, $focus );
		}
	}
	$front = absint( get_option( 'page_on_front' ) );
	if ( $front ) {
		clean_post_cache( $front );
	}
	return true;
}
add_filter( 'rest_pre_update_setting', 'lunara_home_opening_write_setting', 10, 3 );

/** The controls, on the Home page only. */
function lunara_home_opening_enqueue_editor() {
	$post  = get_post();
	$asset = lunara_resolve_theme_asset( 'assets/js/lunara-home-opening.js' );
	if ( ! $post instanceof WP_Post || absint( get_option( 'page_on_front' ) ) !== $post->ID || empty( $asset['uri'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_script(
		'lunara-home-opening',
		$asset['uri'],
		array( 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins' ),
		lunara_theme_asset_version( $asset['path'] ),
		true
	);
	wp_localize_script(
		'lunara-home-opening',
		'LunaraHomeOpening',
		array(
			'sizes'        => lunara_home_opening_sizes(),
			'defaultFocus' => LUNARA_HOME_OPENING_FOCUS,
		)
	);
}
// Before the page blocks (25), so the masthead block registers with these controls.
add_action( 'enqueue_block_editor_assets', 'lunara_home_opening_enqueue_editor', 20 );
