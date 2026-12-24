<?php
/**
 * The stories of the homepage, chosen beside their block (5.11.0).
 *
 * The top image and the Journal section of Home take their stories from the
 * homepage carousels (inc/home-carousel-settings.php). Site Studio was the
 * only place to choose them. The sidebar of the block editor reads and writes
 * the same stored settings through the core site entity
 * (`lunara_home_stories`), so a choice joins the page's normal Save and Undo.
 *
 * Only the choice, its order and the heading are here. The words and the
 * framing that Site Studio stores with a story stay with it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The carousels that the editor offers, with the group that shows each.
 *
 * The Latest Reviews section has its own two fields until somebody applies its
 * carousel in Site Studio; from then on it reads the carousel.
 *
 * @return array<string,string> Carousel => group of lunara_editor_settings_groups().
 */
function lunara_editor_stories_kinds() {
	if ( ! function_exists( 'lunara_home_carousel_settings' ) ) {
		return array();
	}
	$kinds = array(
		'hero'    => 'hero',
		'journal' => 'journal-lane',
	);
	if ( lunara_home_carousel_settings( 'reviews' )['adopted'] ) {
		$kinds['reviews'] = 'stories';
	}
	return $kinds;
}

/**
 * The present choice of each carousel.
 *
 * @return array<string,array{manual:bool,ids:int[],heading:string}>
 */
function lunara_editor_stories_values() {
	$values = array();
	foreach ( array_keys( lunara_editor_stories_kinds() ) as $kind ) {
		$state           = lunara_home_carousel_settings( $kind );
		$values[ $kind ] = array(
			'manual'  => 'manual' === $state['mode'],
			'ids'     => array_map( 'absint', array_column( $state['slides'], 'post_id' ) ),
			'heading' => lunara_editor_stories_heading( $kind, $state ),
		);
	}
	return $values;
}

/** The heading that the page prints: an unused carousel leaves it to the theme mod. */
function lunara_editor_stories_heading( $kind, $state ) {
	if ( 'journal' === $kind && ! $state['adopted'] ) {
		return (string) get_theme_mod( 'lunara_home_dispatch_heading', 'Fresh movement from the Lunara Film Journal' );
	}
	return (string) $state['heading'];
}

/**
 * The complete settings of the carousels that a set of choices changes.
 *
 * @param mixed $values Choices as lunara_editor_stories_values() gives them.
 * @return array<string,array>
 */
function lunara_editor_stories_changes( $values ) {
	$changes = array();
	foreach ( lunara_editor_stories_values() as $kind => $now ) {
		$value = is_array( $values ) && isset( $values[ $kind ] ) && is_array( $values[ $kind ] ) ? array_merge( $now, array_intersect_key( $values[ $kind ], $now ) ) : $now;
		$ids   = array_values( array_unique( array_filter( array_map( 'absint', (array) $value['ids'] ) ) ) );
		$next  = array(
			// An empty selection would take the section off the page.
			'manual'  => ! empty( $value['manual'] ) && $ids,
			'ids'     => $ids,
			'heading' => sanitize_text_field( (string) $value['heading'] ),
		);
		if ( $next === $now ) {
			continue;
		}
		$state  = lunara_home_carousel_settings( $kind );
		$slides = array_column( $state['slides'], null, 'post_id' );
		$state  = array_merge(
			$state,
			array(
				'adopted' => true,
				'mode'    => $next['manual'] ? 'manual' : 'auto',
				'heading' => $next['heading'],
				'slides'  => array_map(
					static function ( $id ) use ( $slides ) {
						return $slides[ $id ] ?? array( 'post_id' => $id );
					},
					$ids
				),
			)
		);

		$changes[ $kind ] = lunara_home_carousel_sanitize( $state, $kind );
	}
	return $changes;
}

/** The choices as one property of the site, in the REST settings. */
function lunara_editor_stories_register() {
	$kinds = lunara_editor_stories_kinds();
	if ( ! $kinds ) {
		return;
	}
	register_setting(
		'lunara_design',
		'lunara_home_stories',
		array(
			'type'         => 'object',
			'label'        => __( 'Homepage stories', 'lunara-film' ),
			'show_in_rest' => array(
				'schema' => array(
					'type'       => 'object',
					'properties' => array_fill_keys(
						array_keys( $kinds ),
						array(
							'type'       => 'object',
							'properties' => array(
								'manual'  => array( 'type' => 'boolean' ),
								'ids'     => array(
									'type'     => 'array',
									'items'    => array( 'type' => 'integer' ),
									'maxItems' => 48,
								),
								'heading' => array( 'type' => 'string' ),
							),
						)
					),
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'lunara_editor_stories_register' );

/** Answer with the carousels; no option of this name exists. */
function lunara_editor_stories_read( $result, $name ) {
	return 'lunara_home_stories' === $name ? lunara_editor_stories_values() : $result;
}
add_filter( 'rest_pre_get_setting', 'lunara_editor_stories_read', 10, 2 );

/** Save through Site Studio, which keeps the previous choice as a revision. */
function lunara_editor_stories_write( $updated, $name, $value ) {
	if ( 'lunara_home_stories' !== $name ) {
		return $updated;
	}
	foreach ( lunara_editor_stories_changes( $value ) as $kind => $state ) {
		lunara_site_studio_carousel_save( $state, $kind );
	}
	$front = absint( get_option( 'page_on_front' ) );
	if ( $front ) {
		clean_post_cache( $front );
	}
	return true;
}
add_filter( 'rest_pre_update_setting', 'lunara_editor_stories_write', 10, 3 );

/** Show a draft of the choices for this one request. */
function lunara_editor_stories_preview( $changes ) {
	foreach ( $changes as $kind => $state ) {
		$GLOBALS['lunara_home_carousel_preview'][ $kind ] = $state;
	}
}
