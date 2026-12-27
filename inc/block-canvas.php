<?php
/**
 * Interactive Block Canvas — per-block surface, color, and spacing controls
 * shared by every Lunara Film block in both the Block Editor preview and the
 * live frontend.
 *
 * Unmodified blocks (all canvas attributes at default) render byte-for-byte
 * identically to their native PHP output with zero inline styles added.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_canvas_blocks' ) ) {
	/**
	 * Block names that expose Lunara Film interactive canvas controls.
	 *
	 * @return string[]
	 */
	function lunara_canvas_blocks() {
		$blocks = array(
			'lunara/cinematic-hero',
			'lunara/journal-lane',
			'lunara/latest-reviews',
			'lunara/running-order',
			'lunara/ledger-band',
			'lunara/pairing-desk',
			'lunara/oscar-picks',
			'lunara/oscar-facts',
			'lunara/debrief',
			'lunara/pair-it-with',
			'lunara/reviews',
			'lunara/posts',
		);

		// 5.0.0: inc/page-blocks.php adds the page blocks.
		return function_exists( 'apply_filters' ) ? (array) apply_filters( 'lunara_canvas_blocks', $blocks ) : $blocks;
	}
}

if ( ! function_exists( 'lunara_canvas_attribute_schema' ) ) {
	/**
	 * Shared REST-safe attribute schema attached to every canvas block.
	 *
	 * @return array<string,array<string,string>>
	 */
	function lunara_canvas_attribute_schema() {
		return array(
			'canvasSurface'     => array( 'type' => 'string', 'default' => 'default' ),
			'canvasBg'          => array( 'type' => 'string', 'default' => '' ),
			'canvasHeading'     => array( 'type' => 'string', 'default' => '' ),
			'canvasBody'        => array( 'type' => 'string', 'default' => '' ),
			'canvasAccent'      => array( 'type' => 'string', 'default' => '' ),
			'canvasPadding'     => array( 'type' => 'string', 'default' => 'default' ),
			'canvasPreviewMode' => array( 'type' => 'string', 'default' => 'live' ),
		);
	}
}

if ( ! function_exists( 'lunara_canvas_register_block_attributes' ) ) {
	/**
	 * Attach shared canvas attributes during block registration so REST /
	 * ServerSideRender accepts them cleanly.
	 *
	 * @param array  $args       Block registration arguments.
	 * @param string $block_name Block name.
	 * @return array
	 */
	function lunara_canvas_register_block_attributes( $args, $block_name ) {
		if ( ! in_array( (string) $block_name, lunara_canvas_blocks(), true ) ) {
			return $args;
		}
		if ( ! isset( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			$args['attributes'] = array();
		}
		foreach ( lunara_canvas_attribute_schema() as $key => $schema ) {
			if ( ! isset( $args['attributes'][ $key ] ) ) {
				$args['attributes'][ $key ] = $schema;
			}
		}
		return $args;
	}
	add_filter( 'register_block_type_args', 'lunara_canvas_register_block_attributes', 20, 2 );
}

if ( ! function_exists( 'lunara_canvas_sanitize_hex' ) ) {
	/**
	 * Strict hex color sanitizer (works both inside WP and in standalone tests).
	 *
	 * @param mixed $value Candidate hex color.
	 * @return string Empty string when invalid.
	 */
	function lunara_canvas_sanitize_hex( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( function_exists( 'sanitize_hex_color' ) ) {
			$clean = sanitize_hex_color( $value );
			return is_string( $clean ) ? strtolower( $clean ) : '';
		}
		if ( preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $value ) ) {
			return strtolower( $value );
		}
		return '';
	}
}

if ( ! function_exists( 'lunara_canvas_resolve_style_attrs' ) ) {
	/**
	 * Resolve validated canvas overrides into data attributes and CSS vars.
	 *
	 * @param array $attrs Raw block attributes.
	 * @return array{surface:string,padding:string,vars:array<string,string>,has_override:bool}
	 */
	function lunara_canvas_resolve_style_attrs( $attrs ) {
		$attrs = is_array( $attrs ) ? $attrs : array();

		$surface = isset( $attrs['canvasSurface'] ) ? strtolower( trim( (string) $attrs['canvasSurface'] ) ) : 'default';
		if ( ! in_array( $surface, array( 'default', 'dark', 'ivory', 'custom' ), true ) ) {
			$surface = 'default';
		}

		$padding = isset( $attrs['canvasPadding'] ) ? strtolower( trim( (string) $attrs['canvasPadding'] ) ) : 'default';
		if ( ! in_array( $padding, array( 'default', 'compact', 'spacious' ), true ) ) {
			$padding = 'default';
		}

		$presets = array(
			'dark'  => array(
				'--lunara-canvas-bg'      => '#0a1520',
				'--lunara-canvas-heading' => '#fafbfc',
				'--lunara-canvas-body'    => '#cbd5e1',
				'--lunara-canvas-accent'  => '#c9a961',
			),
			'ivory' => array(
				'--lunara-canvas-bg'      => '#f3ede2',
				'--lunara-canvas-heading' => '#111827',
				'--lunara-canvas-body'    => '#1f2937',
				'--lunara-canvas-accent'  => '#7c5d23',
			),
		);

		$vars = isset( $presets[ $surface ] ) ? $presets[ $surface ] : array();

		$map = array(
			'canvasBg'      => '--lunara-canvas-bg',
			'canvasHeading' => '--lunara-canvas-heading',
			'canvasBody'    => '--lunara-canvas-body',
			'canvasAccent'  => '--lunara-canvas-accent',
		);

		foreach ( $map as $attr_key => $css_var ) {
			$hex = isset( $attrs[ $attr_key ] ) ? lunara_canvas_sanitize_hex( $attrs[ $attr_key ] ) : '';
			if ( '' !== $hex ) {
				$vars[ $css_var ] = $hex;
			}
		}

		$has_override = ( 'default' !== $surface ) || ( 'default' !== $padding ) || ! empty( $vars );

		return array(
			'surface'      => $surface,
			'padding'      => $padding,
			'vars'         => $vars,
			'has_override' => $has_override,
		);
	}
}

if ( ! function_exists( 'lunara_apply_block_canvas_style' ) ) {
	/**
	 * Apply per-block canvas overrides to rendered Lunara Film block markup.
	 * Leaves unmodified blocks completely untouched.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block array.
	 * @return string
	 */
	function lunara_apply_block_canvas_style( $block_content, $block ) {
		if ( ! is_string( $block_content ) || '' === trim( $block_content ) || ! is_array( $block ) ) {
			return $block_content;
		}
		$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( ! in_array( $block_name, lunara_canvas_blocks(), true ) ) {
			return $block_content;
		}

		$attrs    = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$resolved = lunara_canvas_resolve_style_attrs( $attrs );
		if ( ! $resolved['has_override'] ) {
			return $block_content;
		}

		$data_attrs = array();
		if ( 'default' !== $resolved['surface'] ) {
			$data_attrs[] = 'data-lunara-canvas-surface="' . esc_attr( $resolved['surface'] ) . '"';
		} elseif ( ! empty( $resolved['vars'] ) ) {
			$data_attrs[] = 'data-lunara-canvas-surface="custom"';
		}
		if ( 'default' !== $resolved['padding'] ) {
			$data_attrs[] = 'data-lunara-canvas-padding="' . esc_attr( $resolved['padding'] ) . '"';
		}

		$style_pairs = array();
		foreach ( $resolved['vars'] as $css_var => $hex ) {
			$style_pairs[] = $css_var . ':' . $hex;
		}
		$style_value = implode( ';', $style_pairs );

		if ( '' !== $style_value ) {
			$data_attrs[] = 'style="' . esc_attr( $style_value ) . '"';
		}

		$attr_string = implode( ' ', $data_attrs );

		return '<div class="lunara-canvas-block" ' . $attr_string . '>' . $block_content . '</div>';
	}
	add_filter( 'render_block', 'lunara_apply_block_canvas_style', 20, 2 );
}

if ( ! function_exists( 'lunara_enqueue_block_canvas_styles' ) ) {
	/**
	 * Enqueue the tiny block-canvas stylesheet for customized blocks on the
	 * frontend and inside the Block Editor preview iframe.
	 *
	 * @return void
	 */
	function lunara_enqueue_block_canvas_styles() {
		if ( ! function_exists( 'lunara_resolve_theme_asset' ) ) {
			return;
		}
		// A page with files of its own (inc/css-delivery.php) has these rules in them when it can hold such a block.
		if ( function_exists( 'lunara_css_page_type' ) && '' !== lunara_css_page_type() ) {
			return;
		}
		$style = lunara_resolve_theme_asset( 'assets/css/lunara-block-canvas.css' );
		if ( ! empty( $style['path'] ) && ! empty( $style['uri'] ) ) {
			wp_enqueue_style(
				'lunara-block-canvas',
				$style['uri'],
				array(),
				function_exists( 'lunara_theme_asset_version' ) ? lunara_theme_asset_version( $style['path'] ) : null
			);
		}
	}
	add_action( 'wp_enqueue_scripts', 'lunara_enqueue_block_canvas_styles', 30 );
	add_action( 'enqueue_block_assets', 'lunara_enqueue_block_canvas_styles', 30 );
}
