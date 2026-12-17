<?php
/**
 * Public Image Framing & Focal-Point Consumption (3.3.0).
 *
 * Applies editor-saved focal-point coordinates (_lunara_focal_x, _lunara_focal_y,
 * _lunara_image_zoom, _lunara_image_fit) from Lunara_Image_Framing (or direct
 * post meta when Core is inactive) onto public featured images and hero stills
 * so subjects are never cropped off-center on desktop or mobile.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_get_post_image_framing' ) ) {
	/**
	 * Read validated focal-point framing metadata for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array{focal_x:int,focal_y:int,zoom:int,fit:string,object_position:string,has_custom:bool}
	 */
	function lunara_get_post_image_framing( $post_id ) {
		$post_id = absint( $post_id );
		if ( $post_id > 0 && class_exists( 'Lunara_Image_Framing' ) && method_exists( 'Lunara_Image_Framing', 'get_framing' ) ) {
			return Lunara_Image_Framing::get_framing( $post_id );
		}

		$default = array(
			'focal_x'         => 50,
			'focal_y'         => 30,
			'zoom'            => 100,
			'fit'             => 'cover',
			'object_position' => '50% 30%',
			'has_custom'      => false,
		);
		if ( $post_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return $default;
		}

		$raw_x    = get_post_meta( $post_id, '_lunara_focal_x', true );
		$raw_y    = get_post_meta( $post_id, '_lunara_focal_y', true );
		$raw_zoom = get_post_meta( $post_id, '_lunara_image_zoom', true );
		$raw_fit  = get_post_meta( $post_id, '_lunara_image_fit', true );

		$has_custom = ( '' !== $raw_x && null !== $raw_x )
			|| ( '' !== $raw_y && null !== $raw_y )
			|| ( '' !== $raw_zoom && null !== $raw_zoom )
			|| ( '' !== $raw_fit && null !== $raw_fit );
		if ( ! $has_custom ) {
			return $default;
		}

		$x    = ( is_scalar( $raw_x ) && is_numeric( $raw_x ) ) ? max( 0, min( 100, (int) round( (float) $raw_x ) ) ) : 50;
		$y    = ( is_scalar( $raw_y ) && is_numeric( $raw_y ) ) ? max( 0, min( 100, (int) round( (float) $raw_y ) ) ) : 30;
		$zoom = ( is_scalar( $raw_zoom ) && is_numeric( $raw_zoom ) ) ? max( 100, min( 160, (int) round( (float) $raw_zoom ) ) ) : 100;
		$fit  = ( is_scalar( $raw_fit ) && in_array( strtolower( trim( (string) $raw_fit ) ), array( 'contain', 'full' ), true ) ) ? 'contain' : 'cover';

		return array(
			'focal_x'         => $x,
			'focal_y'         => $y,
			'zoom'            => $zoom,
			'fit'             => $fit,
			'object_position' => $x . '% ' . $y . '%',
			'has_custom'      => true,
		);
	}
}

if ( ! function_exists( 'lunara_post_image_framing_style' ) ) {
	/**
	 * Build inline CSS declarations for an <img> from saved post framing.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	function lunara_post_image_framing_style( $post_id ) {
		$f = lunara_get_post_image_framing( $post_id );
		if ( empty( $f['has_custom'] ) ) {
			return '';
		}
		$parts = array(
			'object-position:' . (int) $f['focal_x'] . '% ' . (int) $f['focal_y'] . '%',
			'object-fit:' . ( 'contain' === $f['fit'] ? 'contain' : 'cover' ),
		);
		if ( 'cover' === $f['fit'] && (int) $f['zoom'] > 100 ) {
			$scale   = number_format( (int) $f['zoom'] / 100, 2, '.', '' );
			$parts[] = 'transform-origin:' . (int) $f['focal_x'] . '% ' . (int) $f['focal_y'] . '%';
			$parts[] = 'transform:scale(' . $scale . ')';
		}
		return implode( ';', $parts ) . ';';
	}
}

if ( ! function_exists( 'lunara_apply_post_image_framing_attrs' ) ) {
	/**
	 * Merge saved focal-point styling onto featured images rendered via WordPress.
	 *
	 * @param array<string,string> $attr       Image attributes.
	 * @param WP_Post              $attachment Attachment post.
	 * @return array<string,string>
	 */
	function lunara_apply_post_image_framing_attrs( $attr, $attachment = null ) {
		if ( is_admin() || ! is_array( $attr ) ) {
			return $attr;
		}
		$post_id = function_exists( 'get_the_ID' ) ? absint( get_the_ID() ) : 0;
		if ( $post_id <= 0 ) {
			return $attr;
		}
		$class = (string) ( $attr['class'] ?? '' );
		if (
			false === strpos( $class, 'lunara-review-visual-image' )
			&& false === strpos( $class, 'lunara-journal-home-card-image' )
			&& false === strpos( $class, 'lunara-journal-cinematic-hero-img' )
			&& false === strpos( $class, 'lunara-home-front-desk-lead-media' )
			&& false === strpos( $class, 'lunara-review-grid-poster' )
		) {
			return $attr;
		}

		$framing_style = lunara_post_image_framing_style( $post_id );
		if ( '' === $framing_style ) {
			return $attr;
		}

		$existing      = trim( (string) ( $attr['style'] ?? '' ) );
		$attr['style'] = '' !== $existing ? rtrim( $existing, ';' ) . ';' . $framing_style : $framing_style;
		return $attr;
	}
	add_filter( 'wp_get_attachment_image_attributes', 'lunara_apply_post_image_framing_attrs', 20, 2 );
}
