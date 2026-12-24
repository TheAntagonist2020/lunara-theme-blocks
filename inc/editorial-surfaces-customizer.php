<?php
/**
 * Editorial Paper, UI Typography & Per-Lane Surface Customizer Controls (3.4.4).
 *
 * Exposes the Theme 3.4.3 warm ivory palette, UI font stack, and per-lane
 * Dark/Ivory surface toggles directly in Appearance → Customize so Dalton can
 * tune homepage contrast and typography live without editing CSS.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_editorial_surface_lanes' ) ) {
	/**
	 * Homepage lanes supporting live Dark / Ivory surface switching.
	 *
	 * @return array<string, array{label:string, default:string}>
	 */
	function lunara_editorial_surface_lanes() {
		return array(
			'dispatch'       => array( 'label' => __( 'Journal Desk surface', 'lunara-film' ), 'default' => 'ivory' ),
			'latest-reviews' => array( 'label' => __( 'Latest Reviews surface', 'lunara-film' ), 'default' => 'ivory' ),
			// The Review Wall is dark by itself; the posters it replaces (inc/home-running-order.php) stand on paper.
			'featured'       => array( 'label' => __( 'The Review Wall surface', 'lunara-film' ), 'default' => function_exists( 'lunara_review_wall_state' ) && lunara_review_wall_state() ? 'dark' : 'ivory' ),
			'pairing-desk'   => array( 'label' => __( 'Debrief / Stills that Rhyme surface', 'lunara-film' ), 'default' => 'dark' ),
			'ledger'         => array( 'label' => __( 'Oscars Command Stage surface', 'lunara-film' ), 'default' => 'dark' ),
			'oscar-picks'    => array( 'label' => __( 'Oscar Picks surface', 'lunara-film' ), 'default' => 'dark' ),
			'oscar-facts'    => array( 'label' => __( 'Oscar Facts surface', 'lunara-film' ), 'default' => 'dark' ),
		);
	}
}

if ( ! function_exists( 'lunara_editorial_ui_font_choices' ) ) {
	/**
	 * Allowed UI font stack choices for navigation, labels, and metadata.
	 *
	 * @return array<string, array{label:string, stack:string}>
	 */
	function lunara_editorial_ui_font_choices() {
		return array(
			'inter'        => array(
				'label' => __( 'Inter (recommended)', 'lunara-film' ),
				'stack' => '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
			),
			'system'       => array(
				'label' => __( 'System Sans', 'lunara-film' ),
				'stack' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
			),
			'tiempos-text' => array(
				'label' => __( 'Tiempos Text', 'lunara-film' ),
				'stack' => 'var(--lunara-font-body, "Tiempos Text", Georgia, serif)',
			),
		);
	}
}

if ( ! function_exists( 'lunara_sanitize_editorial_surface' ) ) {
	function lunara_sanitize_editorial_surface( $value ) {
		return in_array( $value, array( 'ivory', 'dark' ), true ) ? $value : 'dark';
	}
}

if ( ! function_exists( 'lunara_sanitize_editorial_ui_font' ) ) {
	function lunara_sanitize_editorial_ui_font( $value ) {
		$choices = lunara_editorial_ui_font_choices();
		$key     = is_string( $value ) ? $value : '';
		return isset( $choices[ $key ] ) ? $key : 'inter';
	}
}

if ( ! function_exists( 'lunara_register_editorial_surface_customizer' ) ) {
	function lunara_register_editorial_surface_customizer( $wp_customize ) {
		$wp_customize->add_section(
			'lunara_editorial_surface_options',
			array(
				'title'       => __( 'Editorial Paper & UI Type', 'lunara-film' ),
				'description' => __( 'Tune warm ivory paper colors, the UI font stack (nav, kickers, metadata), and which homepage lanes render on Ivory paper vs. Dark cinema.', 'lunara-film' ),
				'priority'    => 36,
			)
		);

		$colors = array(
			'lunara_ivory_paper_color' => array(
				'label'   => __( 'Ivory Paper Background', 'lunara-film' ),
				'default' => '#f3ede2',
			),
			'lunara_ivory_ink_color'   => array(
				'label'   => __( 'Ivory Primary Text / Headlines', 'lunara-film' ),
				'default' => '#111827',
			),
			'lunara_ivory_muted_color' => array(
				'label'   => __( 'Ivory Body / Secondary Text', 'lunara-film' ),
				'default' => '#1f2937',
			),
			'lunara_ivory_gold_color'  => array(
				'label'   => __( 'Ivory Accent Gold', 'lunara-film' ),
				'default' => '#7c6122',
			),
			'lunara_dark_text_color'   => array(
				'label'   => __( 'Dark Stage Primary Text / Headlines', 'lunara-film' ),
				'default' => '#fafbfc',
			),
			'lunara_dark_muted_color'  => array(
				'label'   => __( 'Dark Stage Body / Secondary Text', 'lunara-film' ),
				'default' => '#cbd5e1',
			),
		);

		foreach ( $colors as $id => $meta ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $meta['default'],
					'sanitize_callback' => 'sanitize_hex_color',
					'transport'         => 'postMessage',
				)
			);
			$wp_customize->add_control(
				new WP_Customize_Color_Control(
					$wp_customize,
					$id,
					array(
						'label'   => $meta['label'],
						'section' => 'lunara_editorial_surface_options',
					)
				)
			);
		}

		$font_choices = array();
		foreach ( lunara_editorial_ui_font_choices() as $key => $spec ) {
			$font_choices[ $key ] = $spec['label'];
		}

		$wp_customize->add_setting(
			'lunara_ui_font_family',
			array(
				'default'           => 'inter',
				'sanitize_callback' => 'lunara_sanitize_editorial_ui_font',
				'transport'         => 'postMessage',
			)
		);
		$wp_customize->add_control(
			'lunara_ui_font_family',
			array(
				'label'   => __( 'UI Font (Navigation, Kickers, Metadata)', 'lunara-film' ),
				'section' => 'lunara_editorial_surface_options',
				'type'    => 'select',
				'choices' => $font_choices,
			)
		);

		foreach ( lunara_editorial_surface_lanes() as $slug => $meta ) {
			$setting_id = 'lunara_home_surface_' . str_replace( '-', '_', $slug );
			$wp_customize->add_setting(
				$setting_id,
				array(
					'default'           => $meta['default'],
					'sanitize_callback' => 'lunara_sanitize_editorial_surface',
					'transport'         => 'postMessage',
				)
			);
			$wp_customize->add_control(
				$setting_id,
				array(
					'label'   => $meta['label'],
					'section' => 'lunara_editorial_surface_options',
					'type'    => 'select',
					'choices' => array(
						'ivory' => __( 'Warm Ivory Paper', 'lunara-film' ),
						'dark'  => __( 'Dark Cinema Stage', 'lunara-film' ),
					),
				)
			);
		}
	}
	add_action( 'customize_register', 'lunara_register_editorial_surface_customizer', 40 );
}

if ( ! function_exists( 'lunara_editorial_surface_body_classes' ) ) {
	function lunara_editorial_surface_body_classes( $classes ) {
		if ( ! function_exists( 'is_front_page' ) || ( ! is_front_page() && ! is_home() ) ) {
			return $classes;
		}
		foreach ( lunara_editorial_surface_lanes() as $slug => $meta ) {
			$setting_id = 'lunara_home_surface_' . str_replace( '-', '_', $slug );
			$tone       = lunara_sanitize_editorial_surface( get_theme_mod( $setting_id, $meta['default'] ) );
			$classes[]  = 'lunara-lane-' . $slug . '-' . $tone;
		}
		return $classes;
	}
	add_filter( 'body_class', 'lunara_editorial_surface_body_classes', 30 );
}

if ( ! function_exists( 'lunara_output_editorial_surface_css' ) ) {
	/**
	 * Output live Customizer CSS variables and per-lane Dark/Ivory overrides.
	 *
	 * @return string
	 */
	function lunara_build_editorial_surface_css() {
		$paper        = sanitize_hex_color( (string) get_theme_mod( 'lunara_ivory_paper_color', '#f3ede2' ) ) ?: '#f3ede2';
		$ink          = sanitize_hex_color( (string) get_theme_mod( 'lunara_ivory_ink_color', '#111827' ) ) ?: '#111827';
		$muted        = sanitize_hex_color( (string) get_theme_mod( 'lunara_ivory_muted_color', '#1f2937' ) ) ?: '#1f2937';
		$gold         = sanitize_hex_color( (string) get_theme_mod( 'lunara_ivory_gold_color', '#7c6122' ) ) ?: '#7c6122';
		$dark_text    = sanitize_hex_color( (string) get_theme_mod( 'lunara_dark_text_color', '#fafbfc' ) ) ?: '#fafbfc';
		$dark_muted   = sanitize_hex_color( (string) get_theme_mod( 'lunara_dark_muted_color', '#cbd5e1' ) ) ?: '#cbd5e1';
		$font_choices = lunara_editorial_ui_font_choices();
		$font_key     = lunara_sanitize_editorial_ui_font( get_theme_mod( 'lunara_ui_font_family', 'inter' ) );
		$ui_stack     = $font_choices[ $font_key ]['stack'];

		$css = sprintf(
			':root{--lunara-ivory-paper:%1$s;--lunara-ivory-ink:%2$s;--lunara-ivory-muted:%3$s;--lunara-ivory-gold:%4$s;--lunara-dark-text:%5$s;--lunara-dark-muted:%6$s;--lunara-font-ui:%7$s;}',
			$paper,
			$ink,
			$muted,
			$gold,
			$dark_text,
			$dark_muted,
			$ui_stack
		);

		foreach ( lunara_editorial_surface_lanes() as $slug => $meta ) {
			$setting_id = 'lunara_home_surface_' . str_replace( '-', '_', $slug );
			$tone       = lunara_sanitize_editorial_surface( get_theme_mod( $setting_id, $meta['default'] ) );
			if ( $tone === $meta['default'] ) {
				continue;
			}
			if ( 'dark' === $tone ) {
				$css .= sprintf(
					'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s,html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s.is-home-panel{background:#0a1520!important;background-color:#0a1520!important;border-image:none!important;box-shadow:none!important;color:var(--lunara-dark-text)!important;}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film,.lunara-journal-home-card-title){color:var(--lunara-dark-text)!important;}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker):not(.lunara-journal-home-card-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take,.lunara-journal-home-card-excerpt,.lunara-journal-home-card-meta){color:var(--lunara-dark-muted)!important;}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-journal-home-card-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all,.lunara-journal-home-card-cta){color:#e0c481!important;}',
					$slug
				);
			} else {
				$css .= sprintf(
					'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s,html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s.is-home-panel{background:var(--lunara-ivory-paper)!important;background-color:var(--lunara-ivory-paper)!important;border-image:none!important;color:var(--lunara-ivory-ink)!important;--lunara-canvas-bg:var(--lunara-ivory-paper);--lunara-canvas-heading:var(--lunara-ivory-ink);--lunara-canvas-body:var(--lunara-ivory-muted);--lunara-canvas-accent:var(--lunara-ivory-gold);}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-home-card-title){color:var(--lunara-ivory-ink)!important;}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(p:not(.lunara-home-section-kicker),.lunara-home-section-summary,.lunara-journal-home-card-excerpt){color:var(--lunara-ivory-muted)!important;}'
					. 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-%1$s :is(.lunara-home-section-kicker,a.lunara-section-link){color:var(--lunara-ivory-gold)!important;}',
					$slug
				);
			}
		}

		return $css;
	}

	function lunara_output_editorial_surface_css() {
		if ( is_admin() ) {
			return;
		}
		echo "\n<style id=\"lunara-editorial-surface-customizer\">" . lunara_build_editorial_surface_css() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized hex/allowlisted values only.
	}
	add_action( 'wp_head', 'lunara_output_editorial_surface_css', 99 );

	function lunara_enqueue_editorial_surface_preview() {
		$path = get_stylesheet_directory() . '/assets/js/lunara-customizer-preview.js';
		if ( ! file_exists( $path ) ) {
			return;
		}
		wp_enqueue_script(
			'lunara-customizer-preview',
			get_stylesheet_directory_uri() . '/assets/js/lunara-customizer-preview.js',
			array( 'customize-preview', 'jquery' ),
			(string) filemtime( $path ),
			true
		);
	}
	add_action( 'customize_preview_init', 'lunara_enqueue_editorial_surface_preview' );
}

require_once __DIR__ . '/granular-customizer.php';
