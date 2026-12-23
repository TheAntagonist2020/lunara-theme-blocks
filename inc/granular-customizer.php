<?php
/**
 * Lunara Film Studio — Granular Live Customizer (4.4.0).
 *
 * Exposes live postMessage range sliders, structure switches, typography
 * controls (headline, body, UI, social), social icon controls, header/logo
 * sizing, card hairline geometry, and default image framing inside
 * Appearance → Customize → Lunara Film Studio.
 *
 * Zero visitor bloat: when all controls remain at default values, no override
 * stylesheet is printed. Structural corners remain locked at 0px square.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_granular_customizer_schema' ) ) {
	/**
	 * Single source of truth for every granular live Customizer control.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	function lunara_granular_customizer_schema() {
		return array(
			// Header & Logo (global across every page)
			'lunara_header_logo_mode'       => array( 'type' => 'enum', 'choices' => array( 'aperture', 'uploaded' ), 'default' => 'aperture', 'var' => '', 'unit' => '' ),
			'lunara_header_show_logo_on_home' => array( 'type' => 'bool', 'default' => true, 'var' => '', 'unit' => '' ),
			'lunara_header_height'          => array( 'type' => 'int', 'min' => 56, 'max' => 112, 'default' => 74, 'var' => '--lf-header-height', 'unit' => 'px' ),
			'lunara_logo_size'              => array( 'type' => 'int', 'min' => 24, 'max' => 72, 'default' => 38, 'var' => '--lf-logo-size', 'unit' => 'px' ),
			'lunara_nav_font_size'          => array( 'type' => 'int', 'min' => 13, 'max' => 18, 'default' => 13, 'var' => '--lf-nav-font-size', 'unit' => 'px' ),
			'lunara_nav_gap'                => array( 'type' => 'int', 'min' => 10, 'max' => 40, 'default' => 22, 'var' => '--lf-nav-gap', 'unit' => 'px' ),

			// Typography (all levels)
			'lunara_headline_size'          => array( 'type' => 'int', 'min' => 28, 'max' => 68, 'default' => 44, 'var' => '--lf-headline-size', 'unit' => 'px' ),
			'lunara_headline_line_height'   => array( 'type' => 'float', 'min' => 0.95, 'max' => 1.45, 'default' => 1.10, 'var' => '--lf-headline-lh', 'unit' => '' ),
			'lunara_headline_letter_spacing' => array( 'type' => 'float', 'min' => -0.04, 'max' => 0.08, 'default' => -0.015, 'var' => '--lf-headline-ls', 'unit' => 'em' ),
			'lunara_body_size'              => array( 'type' => 'int', 'min' => 14, 'max' => 24, 'default' => 18, 'var' => '--lf-body-size', 'unit' => 'px' ),
			'lunara_body_line_height'       => array( 'type' => 'float', 'min' => 1.35, 'max' => 2.05, 'default' => 1.70, 'var' => '--lf-body-lh', 'unit' => '' ),
			'lunara_ui_font_size'           => array( 'type' => 'int', 'min' => 13, 'max' => 17, 'default' => 13, 'var' => '--lf-ui-size', 'unit' => 'px' ),
			'lunara_ui_letter_spacing'      => array( 'type' => 'float', 'min' => 0.0, 'max' => 0.18, 'default' => 0.08, 'var' => '--lf-ui-ls', 'unit' => 'em' ),

			// Social media font & icons
			'lunara_social_font_family'     => array( 'type' => 'enum', 'choices' => array( 'inter', 'tiempos-text', 'system' ), 'default' => 'inter', 'var' => '--lf-social-font', 'unit' => '' ),
			'lunara_social_font_size'       => array( 'type' => 'int', 'min' => 13, 'max' => 18, 'default' => 13, 'var' => '--lf-social-size', 'unit' => 'px' ),
			'lunara_social_icon_size'       => array( 'type' => 'int', 'min' => 16, 'max' => 36, 'default' => 20, 'var' => '--lf-social-icon-size', 'unit' => 'px' ),
			'lunara_social_icon_gap'        => array( 'type' => 'int', 'min' => 6, 'max' => 28, 'default' => 14, 'var' => '--lf-social-icon-gap', 'unit' => 'px' ),

			// Colors & hairlines
			'lunara_border_hairline_color'  => array( 'type' => 'hex', 'default' => '#c9a961', 'var' => '--lf-border-color', 'unit' => '' ),
			'lunara_social_icon_color'      => array( 'type' => 'hex', 'default' => '#cbd5e1', 'var' => '--lf-social-color', 'unit' => '' ),
			'lunara_social_icon_hover_color' => array( 'type' => 'hex', 'default' => '#e0c481', 'var' => '--lf-social-hover-color', 'unit' => '' ),

			// Layout, page sizing, card geometry & images
			'lunara_page_structure'         => array( 'type' => 'enum', 'choices' => array( 'standard', 'narrow', 'boxed', 'sidebar' ), 'default' => 'standard', 'var' => '', 'unit' => '' ),
			'lunara_content_max_width'      => array( 'type' => 'int', 'min' => 680, 'max' => 1360, 'default' => 1180, 'var' => '--lf-content-max-width', 'unit' => 'px' ),
			'lunara_vertical_spacing'       => array( 'type' => 'int', 'min' => 24, 'max' => 112, 'default' => 64, 'var' => '--lf-vertical-spacing', 'unit' => 'px' ),
			'lunara_hero_min_height'        => array( 'type' => 'int', 'min' => 280, 'max' => 760, 'default' => 460, 'var' => '--lf-hero-height', 'unit' => 'px' ),
			'lunara_card_padding'           => array( 'type' => 'int', 'min' => 12, 'max' => 48, 'default' => 24, 'var' => '--lf-card-padding', 'unit' => 'px' ),
			'lunara_border_width'           => array( 'type' => 'int', 'min' => 0, 'max' => 3, 'default' => 1, 'var' => '--lf-border-width', 'unit' => 'px' ),
			'lunara_image_focal_preset'     => array( 'type' => 'enum', 'choices' => array( 'face-safe', 'center', 'top' ), 'default' => 'face-safe', 'var' => '--lf-image-focal', 'unit' => '' ),
			'lunara_show_pillar_desk'       => array( 'type' => 'bool', 'default' => true, 'var' => '', 'unit' => '' ),
			'lunara_home_show_live_wire'    => array( 'type' => 'bool', 'default' => true, 'var' => '', 'unit' => '' ),
			'lunara_home_show_hero_logo'    => array( 'type' => 'bool', 'default' => false, 'var' => '', 'unit' => '' ),
			'lunara_home_show_cover_switcher' => array( 'type' => 'bool', 'default' => false, 'var' => '', 'unit' => '' ),
			'lunara_home_show_section_doors'  => array( 'type' => 'bool', 'default' => false, 'var' => '', 'unit' => '' ),
			'lunara_article_column_align'   => array( 'type' => 'enum', 'choices' => array( 'left', 'center', 'right' ), 'default' => 'left', 'var' => '', 'unit' => '' ),
			'lunara_show_spatial_guides'    => array( 'type' => 'bool', 'default' => true, 'var' => '', 'unit' => '' ),
		);
	}
}

if ( ! function_exists( 'lunara_granular_font_stack' ) ) {
	function lunara_granular_font_stack( $key ) {
		$stacks = array(
			'inter'        => '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
			'tiempos-text' => '"Tiempos Text", Georgia, serif',
			'system'       => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
		);
		return isset( $stacks[ $key ] ) ? $stacks[ $key ] : $stacks['inter'];
	}
}

if ( ! function_exists( 'lunara_granular_focal_value' ) ) {
	function lunara_granular_focal_value( $key ) {
		$map = array(
			'face-safe' => '50% 20%',
			'center'    => '50% 50%',
			'top'       => '50% 10%',
		);
		return isset( $map[ $key ] ) ? $map[ $key ] : $map['face-safe'];
	}
}

if ( ! function_exists( 'lunara_granular_sanitize_setting' ) ) {
	/**
	 * Strict sanitizer for any setting in lunara_granular_customizer_schema().
	 *
	 * @param string $setting_id Setting ID.
	 * @param mixed  $value      Candidate value.
	 * @return mixed
	 */
	function lunara_granular_sanitize_setting( $setting_id, $value ) {
		$schema = lunara_granular_customizer_schema();
		if ( ! isset( $schema[ $setting_id ] ) ) {
			return $value;
		}
		$meta = $schema[ $setting_id ];
		switch ( $meta['type'] ) {
			case 'int':
				$n = is_numeric( $value ) ? (int) round( (float) $value ) : (int) $meta['default'];
				return max( (int) $meta['min'], min( (int) $meta['max'], $n ) );
			case 'float':
				$n = is_numeric( $value ) ? (float) $value : (float) $meta['default'];
				return round( max( (float) $meta['min'], min( (float) $meta['max'], $n ) ), 3 );
			case 'enum':
				$v = is_string( $value ) ? strtolower( trim( $value ) ) : '';
				return in_array( $v, $meta['choices'], true ) ? $v : $meta['default'];
			case 'hex':
				$v = trim( (string) $value );
				if ( function_exists( 'sanitize_hex_color' ) ) {
					$clean = sanitize_hex_color( $v );
					return is_string( $clean ) ? strtolower( $clean ) : $meta['default'];
				}
				return preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $v ) ? strtolower( $v ) : $meta['default'];
			case 'bool':
				return (bool) $value;
			default:
				return $meta['default'];
		}
	}
}

if ( ! function_exists( 'lunara_granular_has_overrides' ) ) {
	/**
	 * True when at least one visual granular setting differs from its default.
	 *
	 * @return bool
	 */
	function lunara_granular_has_overrides() {
		$schema = lunara_granular_customizer_schema();
		$non_css_keys = array(
			'lunara_show_spatial_guides',
			'lunara_home_show_live_wire',
			'lunara_home_show_hero_logo',
			'lunara_home_show_cover_switcher',
			'lunara_home_show_section_doors',
		);
		foreach ( $schema as $id => $meta ) {
			if ( in_array( $id, $non_css_keys, true ) ) {
				continue;
			}
			$raw   = function_exists( 'get_theme_mod' ) ? get_theme_mod( $id, $meta['default'] ) : $meta['default'];
			$clean = lunara_granular_sanitize_setting( $id, $raw );
			if ( (string) $clean !== (string) $meta['default'] ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'lunara_build_granular_customizer_css' ) ) {
	/**
	 * Build minimal :root CSS custom properties string.
	 *
	 * @param bool $include_defaults True inside Customizer preview so sliders start cleanly.
	 * @return string
	 */
	function lunara_build_granular_customizer_css( $include_defaults = false ) {
		$schema = lunara_granular_customizer_schema();
		$decls  = array();

		foreach ( $schema as $id => $meta ) {
			if ( '' === $meta['var'] ) {
				continue;
			}
			$raw   = function_exists( 'get_theme_mod' ) ? get_theme_mod( $id, $meta['default'] ) : $meta['default'];
			$clean = lunara_granular_sanitize_setting( $id, $raw );

			if ( ! $include_defaults && (string) $clean === (string) $meta['default'] ) {
				continue;
			}

			if ( 'lunara_social_font_family' === $id ) {
				$css_val = lunara_granular_font_stack( $clean );
			} elseif ( 'lunara_image_focal_preset' === $id ) {
				$css_val = lunara_granular_focal_value( $clean );
			} else {
				$css_val = $clean . $meta['unit'];
			}
			$decls[] = $meta['var'] . ':' . $css_val;
		}

		if ( empty( $decls ) ) {
			return '';
		}
		return ':root{' . implode( ';', $decls ) . ';}';
	}
}

if ( ! function_exists( 'lunara_register_granular_customizer' ) ) {
	function lunara_register_granular_customizer( $wp_customize ) {
		$wp_customize->add_panel(
			'lunara_studio_panel',
			array(
				'title'       => __( 'Lunara Film Studio', 'lunara-film' ),
				'description' => __( 'Live plug-and-play controls for Header & Logo, Typography (every level), Colors & Social, and Page Sizing. Structural corners stay locked at 0px square.', 'lunara-film' ),
				'priority'    => 35,
			)
		);

		$wp_customize->add_section( 'lunara_studio_header', array( 'title' => __( 'Header & Logo', 'lunara-film' ), 'panel' => 'lunara_studio_panel', 'priority' => 10 ) );
		$wp_customize->add_section( 'lunara_studio_typography', array( 'title' => __( 'Typography (All Levels)', 'lunara-film' ), 'panel' => 'lunara_studio_panel', 'priority' => 20 ) );
		$wp_customize->add_section( 'lunara_studio_colors', array( 'title' => __( 'Colors & Social Icons', 'lunara-film' ), 'panel' => 'lunara_studio_panel', 'priority' => 30 ) );
		$wp_customize->add_section( 'lunara_studio_layout', array( 'title' => __( 'Layout, Sizing & Images', 'lunara-film' ), 'panel' => 'lunara_studio_panel', 'priority' => 40 ) );

		$add_range = static function ( $id, $section, $label, $step = 1 ) use ( $wp_customize ) {
			$meta = lunara_granular_customizer_schema()[ $id ];
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $meta['default'],
					'transport'         => 'postMessage',
					'sanitize_callback' => static function ( $value ) use ( $id ) {
						return lunara_granular_sanitize_setting( $id, $value );
					},
				)
			);
			$wp_customize->add_control(
				$id,
				array(
					'type'        => 'range',
					'section'     => $section,
					'label'       => $label,
					'input_attrs' => array(
						'min'  => $meta['min'],
						'max'  => $meta['max'],
						'step' => $step,
					),
				)
			);
		};

		// Header & Logo (global across every page)
		$wp_customize->add_setting(
			'lunara_header_logo_mode',
			array(
				'default'           => 'aperture',
				'transport'         => 'refresh',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_header_logo_mode', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_header_logo_mode',
			array(
				'type'        => 'select',
				'section'     => 'lunara_studio_header',
				'label'       => __( 'Global header logo mode', 'lunara-film' ),
				'description' => __( 'Choose "Uploaded Site Identity logo" to display ANY logo uploaded in Site Identity (square OR wide horizontal wordmark) in the header on every page.', 'lunara-film' ),
				'choices'     => array(
					'aperture' => __( 'Aperture icon + LUNARA FILM wordmark', 'lunara-film' ),
					'uploaded' => __( 'Uploaded Site Identity logo (any shape)', 'lunara-film' ),
				),
			)
		);
		$wp_customize->add_setting(
			'lunara_header_show_logo_on_home',
			array(
				'default'           => true,
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_header_show_logo_on_home', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_header_show_logo_on_home',
			array(
				'type'    => 'checkbox',
				'section' => 'lunara_studio_header',
				'label'   => __( 'Show header logo at top of Homepage too (not just after scroll)', 'lunara-film' ),
			)
		);
		$add_range( 'lunara_header_height', 'lunara_studio_header', __( 'Header height (px)', 'lunara-film' ), 2 );
		$add_range( 'lunara_logo_size', 'lunara_studio_header', __( 'Logo height (px)', 'lunara-film' ), 2 );
		$add_range( 'lunara_nav_font_size', 'lunara_studio_header', __( 'Navigation font size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_nav_gap', 'lunara_studio_header', __( 'Navigation link spacing (px)', 'lunara-film' ), 2 );

		// Typography
		$add_range( 'lunara_headline_size', 'lunara_studio_typography', __( 'Headline size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_headline_line_height', 'lunara_studio_typography', __( 'Headline line height', 'lunara-film' ), 0.05 );
		$add_range( 'lunara_headline_letter_spacing', 'lunara_studio_typography', __( 'Headline letter spacing (em)', 'lunara-film' ), 0.005 );
		$add_range( 'lunara_body_size', 'lunara_studio_typography', __( 'Body text size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_body_line_height', 'lunara_studio_typography', __( 'Body line height', 'lunara-film' ), 0.05 );
		$add_range( 'lunara_ui_font_size', 'lunara_studio_typography', __( 'UI / Label font size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_ui_letter_spacing', 'lunara_studio_typography', __( 'UI / Label tracking (em)', 'lunara-film' ), 0.01 );

		$wp_customize->add_setting(
			'lunara_social_font_family',
			array(
				'default'           => 'inter',
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_social_font_family', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_social_font_family',
			array(
				'type'    => 'select',
				'section' => 'lunara_studio_typography',
				'label'   => __( 'Social media text font', 'lunara-film' ),
				'choices' => array(
					'inter'        => __( 'Inter (recommended)', 'lunara-film' ),
					'tiempos-text' => __( 'Tiempos Text', 'lunara-film' ),
					'system'       => __( 'System Sans', 'lunara-film' ),
				),
			)
		);
		$add_range( 'lunara_social_font_size', 'lunara_studio_typography', __( 'Social media text size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_social_icon_size', 'lunara_studio_typography', __( 'Social icon size (px)', 'lunara-film' ), 1 );
		$add_range( 'lunara_social_icon_gap', 'lunara_studio_typography', __( 'Social icon spacing (px)', 'lunara-film' ), 2 );

		// Colors & Social
		$color_controls = array(
			'lunara_border_hairline_color'   => __( 'Gold Frame Hairline color', 'lunara-film' ),
			'lunara_social_icon_color'       => __( 'Social icon & link color', 'lunara-film' ),
			'lunara_social_icon_hover_color' => __( 'Social icon hover color', 'lunara-film' ),
		);
		foreach ( $color_controls as $id => $label ) {
			$meta = lunara_granular_customizer_schema()[ $id ];
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $meta['default'],
					'transport'         => 'postMessage',
					'sanitize_callback' => static function ( $value ) use ( $id ) {
						return lunara_granular_sanitize_setting( $id, $value );
					},
				)
			);
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, array( 'label' => $label, 'section' => 'lunara_studio_colors' ) ) );
		}

		// Layout, Sizing & Images
		$wp_customize->add_setting(
			'lunara_page_structure',
			array(
				'default'           => 'standard',
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_page_structure', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_page_structure',
			array(
				'type'    => 'select',
				'section' => 'lunara_studio_layout',
				'label'   => __( 'Page structure', 'lunara-film' ),
				'choices' => array(
					'standard' => __( 'Standard', 'lunara-film' ),
					'narrow'   => __( 'Narrow reading column', 'lunara-film' ),
					'boxed'    => __( 'Boxed editorial sheet', 'lunara-film' ),
					'sidebar'  => __( 'Two-column with sidebar', 'lunara-film' ),
				),
			)
		);
		$add_range( 'lunara_content_max_width', 'lunara_studio_layout', __( 'Content max-width (px)', 'lunara-film' ), 20 );
		$add_range( 'lunara_vertical_spacing', 'lunara_studio_layout', __( 'Section vertical spacing (px)', 'lunara-film' ), 4 );
		$add_range( 'lunara_hero_min_height', 'lunara_studio_layout', __( 'Hero min-height (px)', 'lunara-film' ), 10 );
		$add_range( 'lunara_card_padding', 'lunara_studio_layout', __( 'Card inner padding (px)', 'lunara-film' ), 2 );
		$add_range( 'lunara_border_width', 'lunara_studio_layout', __( 'Gold frame hairline (px)', 'lunara-film' ), 1 );

		$wp_customize->add_setting(
			'lunara_image_focal_preset',
			array(
				'default'           => 'face-safe',
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_image_focal_preset', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_image_focal_preset',
			array(
				'type'    => 'select',
				'section' => 'lunara_studio_layout',
				'label'   => __( 'Default image framing', 'lunara-film' ),
				'choices' => array(
					'face-safe' => __( 'Face-safe portrait (50% 20%)', 'lunara-film' ),
					'center'    => __( 'Centered (50% 50%)', 'lunara-film' ),
					'top'       => __( 'Top anchored (50% 10%)', 'lunara-film' ),
				),
			)
		);

		$wp_customize->add_setting(
			'lunara_show_pillar_desk',
			array(
				'default'           => true,
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_show_pillar_desk', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_show_pillar_desk',
			array(
				'type'    => 'checkbox',
				'section' => 'lunara_studio_layout',
				'label'   => __( 'Show Pillar Desk banner (Reviews, Journal & Oscars)', 'lunara-film' ),
			)
		);

		$home_masthead_toggles = array(
			'lunara_home_show_live_wire'      => array(
				'default' => true,
				'label'   => __( 'Show single-line Live Wire bar at top of Homepage', 'lunara-film' ),
			),
			'lunara_home_show_hero_logo'      => array(
				'default' => false,
				'label'   => __( 'Show secondary LUNARA FILM logo inside Homepage Hero', 'lunara-film' ),
			),
			'lunara_home_show_cover_switcher' => array(
				'default' => false,
				'label'   => __( 'Show 3-tab Hero Story Switcher (01 / 02 / 03)', 'lunara-film' ),
			),
			'lunara_home_show_section_doors'  => array(
				'default' => false,
				'label'   => __( 'Show 3-panel Section Doors banner under Homepage Hero', 'lunara-film' ),
			),
		);
		foreach ( $home_masthead_toggles as $toggle_id => $toggle_meta ) {
			$wp_customize->add_setting(
				$toggle_id,
				array(
					'default'           => $toggle_meta['default'],
					'transport'         => 'refresh',
					'sanitize_callback' => static function ( $value ) use ( $toggle_id ) {
						return lunara_granular_sanitize_setting( $toggle_id, $value );
					},
				)
			);
			$wp_customize->add_control(
				$toggle_id,
				array(
					'type'    => 'checkbox',
					'section' => 'lunara_studio_layout',
					'label'   => $toggle_meta['label'],
				)
			);
		}

		$wp_customize->add_setting(
			'lunara_article_column_align',
			array(
				'default'           => 'left',
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_article_column_align', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_article_column_align',
			array(
				'type'    => 'select',
				'section' => 'lunara_studio_layout',
				'label'   => __( 'Article column alignment (Reviews & Journal)', 'lunara-film' ),
				'choices' => array(
					'left'   => __( 'Left', 'lunara-film' ),
					'center' => __( 'Center', 'lunara-film' ),
					'right'  => __( 'Right', 'lunara-film' ),
				),
			)
		);

		$wp_customize->add_setting(
			'lunara_show_spatial_guides',
			array(
				'default'           => true,
				'transport'         => 'postMessage',
				'sanitize_callback' => static function ( $value ) {
					return lunara_granular_sanitize_setting( 'lunara_show_spatial_guides', $value );
				},
			)
		);
		$wp_customize->add_control(
			'lunara_show_spatial_guides',
			array(
				'type'    => 'checkbox',
				'section' => 'lunara_studio_layout',
				'label'   => __( 'Show live dashed gold guides while dragging sliders', 'lunara-film' ),
			)
		);
	}
	add_action( 'customize_register', 'lunara_register_granular_customizer', 25 );
}

if ( ! function_exists( 'lunara_granular_body_classes' ) ) {
	function lunara_granular_body_classes( $classes ) {
		if ( is_customize_preview() || lunara_granular_has_overrides() ) {
			$classes[] = 'lunara-has-granular-tokens';
		}
		if ( ! get_theme_mod( 'lunara_show_pillar_desk', true ) ) {
			$classes[] = 'lunara-hide-pillar-desk';
		}
		$align = lunara_granular_sanitize_setting( 'lunara_article_column_align', get_theme_mod( 'lunara_article_column_align', 'left' ) );
		if ( 'left' !== $align ) {
			$classes[] = 'lunara-article-align-' . $align;
		}
		return $classes;
	}
	add_filter( 'body_class', 'lunara_granular_body_classes' );
}

if ( ! function_exists( 'lunara_output_granular_customizer_css' ) ) {
	function lunara_output_granular_customizer_css() {
		if ( is_admin() ) {
			return;
		}
		$css = lunara_build_granular_customizer_css( is_customize_preview() );
		if ( '' === $css ) {
			return;
		}
		echo "\n<style id=\"lunara-granular-tokens\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- strictly sanitized numeric/hex/allowlisted values.
	}
	add_action( 'wp_head', 'lunara_output_granular_customizer_css', 100 );
}

if ( ! function_exists( 'lunara_enqueue_granular_tokens_css' ) ) {
	function lunara_enqueue_granular_tokens_css() {
		if ( is_admin() || ( ! is_customize_preview() && ! lunara_granular_has_overrides() ) ) {
			return;
		}
		$path = get_stylesheet_directory() . '/assets/css/lunara-granular-tokens.css';
		if ( ! file_exists( $path ) ) {
			return;
		}
		wp_enqueue_style(
			'lunara-granular-tokens',
			get_stylesheet_directory_uri() . '/assets/css/lunara-granular-tokens.css',
			array(),
			(string) filemtime( $path )
		);
	}
	add_action( 'wp_enqueue_scripts', 'lunara_enqueue_granular_tokens_css', 40 );
}
