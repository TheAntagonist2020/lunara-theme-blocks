<?php
/**
 * The design settings in the block editor and the Site Editor (5.9.0).
 *
 * The Customizer callbacks stay the one description of each setting: its
 * label, control, range, choices, default and sanitizer. This file reads that
 * description without a Customizer, shows the settings that change the site in
 * one sidebar of both editors, and stores them in the same theme mods.
 *
 * - They travel as one property of the site (`lunara_design`), so they join
 *   the editor's normal Save and Undo.
 * - A draft of the values can dress a public page before it is saved. It is
 *   behind a random address that lives for ten minutes.
 * - The Customizer keeps what is global (logo, header, menus, colors, fonts).
 *   What belongs to a page moves here (lunara_editor_settings_retire_customizer()).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How long a draft stays readable. */
const LUNARA_EDITOR_SETTINGS_DRAFT_TTL = 600;

/**
 * The groups of the sidebar.
 *
 * `on` names the pages where the group stands first and open: a page kind of
 * inc/page-canvas.php or a template of inc/site-editor.php. `blocks` puts the
 * group in the sidebar of those blocks too.
 *
 * @return array<string,array{title:string,on?:string[],blocks?:string[],settings:string[],global?:bool}>
 */
function lunara_editor_settings_groups() {
	return array(
		'hero' => array(
			'title'    => __( 'Homepage: top image', 'lunara-film' ),
			'on'       => array( 'home' ),
			'blocks'   => array( 'lunara/home-masthead' ),
			'settings' => array(
				'lunara_home_show_hero_logo',
				'lunara_home_show_cover_switcher',
				'lunara_home_show_section_doors',
				'lunara_spotlight_enabled',
				'lunara_spotlight_post_id',
				'lunara_spotlight_label',
			),
		),
		'journal-lane' => array(
			'title'    => __( 'Homepage: Journal', 'lunara-film' ),
			'on'       => array( 'home' ),
			'blocks'   => array( 'lunara/journal-lane' ),
			'settings' => array(
				'lunara_home_dispatch_kicker',
				'lunara_home_dispatch_heading',
				'lunara_home_dispatch_button_label',
				'lunara_home_dispatch_button_url',
				'lunara_home_journal_lead_post_id',
				'lunara_home_dispatch_post_ids',
			),
		),
		'stories' => array(
			'title'    => __( 'Homepage: Reviews', 'lunara-film' ),
			'on'       => array( 'home' ),
			'blocks'   => array( 'lunara/latest-reviews' ),
			'settings' => array(
				'lunara_home_latest_review_ids',
				'lunara_home_featured_review_ids',
			),
		),
		'reviews' => array(
			'title'    => __( 'Reviews archive', 'lunara-film' ),
			'on'       => array( 'review', 'archive-review' ),
			'settings' => array(
				'lunara_reviews_archive_kicker',
				'lunara_reviews_archive_title',
				'lunara_reviews_archive_copy',
				'lunara_archive_review_empty_text',
				'lunara_show_pillar_desk',
			),
		),
		'journal' => array(
			'title'    => __( 'Journal archive', 'lunara-film' ),
			'on'       => array( 'journal', 'archive-journal' ),
			'settings' => array(
				'lunara_journal_archive_kicker',
				'lunara_journal_archive_title',
				'lunara_journal_archive_copy',
				'lunara_show_pillar_desk',
			),
		),
		'single-review' => array(
			'title'    => __( 'Review page', 'lunara-film' ),
			'on'       => array( 'single-review' ),
			'settings' => array(
				'lunara_review_default_label',
				'lunara_review_show_standfirst_default',
				'lunara_review_show_where_card_default',
				'lunara_review_where_kicker',
				'lunara_review_show_details_card_default',
				'lunara_review_details_kicker',
				'lunara_debrief_kicker_text',
				'lunara_review_debrief_width',
				'lunara_review_debrief_poster_max',
				'lunara_review_debrief_signature_offset',
				'lunara_review_related_kicker',
				'lunara_review_related_title',
				'lunara_review_related_count',
				'lunara_article_column_align',
			),
		),
		'single-journal' => array(
			'title'    => __( 'Journal article', 'lunara-film' ),
			'on'       => array( 'single-journal' ),
			'settings' => array(
				'lunara_journal_show_byline',
				'lunara_journal_show_date',
				'lunara_journal_show_reading_time',
				'lunara_post_signal_kicker_default',
				'lunara_home_side_padding',
				'lunara_article_column_align',
			),
		),
		'single' => array(
			'title'    => __( 'Standard post', 'lunara-film' ),
			'on'       => array( 'single' ),
			'settings' => array(
				'lunara_post_details_kicker_default',
				'lunara_post_related_kicker_default',
				'lunara_post_related_heading_default',
				'lunara_post_related_button_default',
				'lunara_post_related_count',
				'lunara_post_reading_wpm',
				'lunara_post_signal_news',
				'lunara_post_signal_reaction',
				'lunara_post_signal_essay',
				'lunara_post_signal_dispatch',
			),
		),
		'archives' => array(
			'title'    => __( 'Other archives', 'lunara-film' ),
			'on'       => array( 'archive', 'category', 'tag', 'author', 'date' ),
			'settings' => array(
				'lunara_archive_category_kicker',
				'lunara_archive_tag_kicker',
				'lunara_archive_author_kicker',
				'lunara_archive_date_kicker',
			),
		),
		'press' => array(
			'title'    => __( 'Critic and press details', 'lunara-film' ),
			'on'       => array( 'about' ),
			'settings' => array(
				'lunara_press_critic_name',
				'lunara_press_critic_role',
				'lunara_press_critic_headshot',
				'lunara_press_critic_bio',
				'lunara_press_affiliations',
				'lunara_press_contact_email',
				'lunara_press_letterboxd_url',
				'lunara_press_social_urls',
			),
		),
		'newsletter' => array(
			'title'    => __( 'Newsletter and QR code', 'lunara-film' ),
			'settings' => array(
				'lunara_newsletter_enabled',
				'lunara_mailchimp_action_url',
				'lunara_newsletter_heading',
				'lunara_newsletter_blurb',
				'lunara_festival_qr_target_url',
			),
		),
		'header' => array(
			'title'    => __( 'Header', 'lunara-film' ),
			'global'   => true,
			'blocks'   => array( 'lunara/site-header', 'lunara/header-brand', 'lunara/header-nav' ),
			'settings' => array(
				'lunara_header_logo_mode',
				'lunara_header_show_logo_on_home',
				'lunara_header_height',
				'lunara_logo_size',
				'lunara_nav_font_size',
				'lunara_nav_gap',
			),
		),
		'colors' => array(
			'title'    => __( 'Colors', 'lunara-film' ),
			'global'   => true,
			'settings' => array(
				'lunara_bg_primary',
				'lunara_bg_secondary',
				'lunara_bg_card',
				'lunara_accent_color',
				'lunara_accent_soft_color',
				'lunara_text_color',
				'lunara_muted_text_color',
				'lunara_border_color',
			),
		),
		'type' => array(
			'title'    => __( 'Text sizes', 'lunara-film' ),
			'global'   => true,
			'settings' => array(
				'lunara_headline_size',
				'lunara_headline_line_height',
				'lunara_headline_letter_spacing',
				'lunara_body_font_size',
				'lunara_body_size',
				'lunara_body_line_height',
				'lunara_ui_font_size',
				'lunara_ui_letter_spacing',
			),
		),
		'sizes' => array(
			'title'    => __( 'Widths and spacing', 'lunara-film' ),
			'global'   => true,
			'settings' => array(
				'lunara_shell_content_width',
				'lunara_shell_side_padding',
				'lunara_content_max_width',
				'lunara_vertical_spacing',
			),
		),
	);
}

/**
 * Names for settings whose own label names an older place.
 *
 * @return array<string,string>
 */
function lunara_editor_settings_labels() {
	return array(
		'lunara_home_side_padding'   => __( 'Space beside the article (px)', 'lunara-film' ),
		'lunara_body_size'           => __( 'Text size on plain pages (px)', 'lunara-film' ),
		'lunara_debrief_kicker_text' => __( 'Debrief kicker', 'lunara-film' ),
		'lunara_show_pillar_desk'    => __( 'Show the Pillar Desk banner (Reviews, Journal and Oscars)', 'lunara-film' ),
	);
}

/**
 * Settings that choose stories. A draft must not show them: the lists they
 * make are cached for every visitor.
 *
 * @return string[]
 */
function lunara_editor_settings_without_draft() {
	return array(
		'lunara_spotlight_enabled',
		'lunara_spotlight_post_id',
		'lunara_spotlight_label',
		'lunara_home_journal_lead_post_id',
		'lunara_home_dispatch_post_ids',
		'lunara_home_latest_review_ids',
		'lunara_home_featured_review_ids',
	);
}

/* ------------------------------------------------- The descriptions ---- */

/**
 * Stands in for the Customizer and writes down what the callbacks register.
 *
 * Building the real manager on an editor screen would also start its preview,
 * its menus and its widgets.
 */
class Lunara_Editor_Settings_Recorder {

	/** @var array<string,array> */
	public $settings = array();

	/** @var array<string,array> */
	public $controls = array();

	/** The groups of the sidebar take the place of the sections. */
	public function add_section( $id, $args = array() ) {
		return null;
	}

	/** Note a setting. */
	public function add_setting( $id, $args = array() ) {
		$this->settings[ $id ] = (array) $args;
		return (object) array( 'id' => $id );
	}

	/** Note a control, given as an id or as one of the control objects. */
	public function add_control( $id, $args = array() ) {
		if ( is_object( $id ) ) {
			$args = array_filter(
				array(
					'type'        => $id->type,
					'label'       => $id->label,
					'description' => $id->description,
					'choices'     => $id->choices,
					'input_attrs' => $id->input_attrs,
				)
			);
			$id   = $id->id;
		}
		$this->controls[ $id ] = (array) $args;
		return null;
	}

	/** The controls, in the shape that the retiring callbacks walk through. */
	public function controls() {
		return $this->controls;
	}

	/** A callback takes a setting back. */
	public function remove_setting( $id ) {
		unset( $this->settings[ $id ] );
	}

	/** A callback takes a control back. */
	public function remove_control( $id ) {
		unset( $this->controls[ $id ] );
	}

	/** The control objects ask for the setting that they belong to. */
	public function get_setting( $id ) {
		return isset( $this->settings[ $id ] ) ? (object) array( 'id' => $id ) : null;
	}

	/** Everything else the callbacks may call has nothing to answer here. */
	public function __call( $name, $args ) {
		return null;
	}
}

/**
 * The settings that the Customizer callbacks describe.
 *
 * @return array<string,array<string,mixed>> Theme mod to its description.
 */
function lunara_editor_settings_fields() {
	static $fields = null;
	if ( null !== $fields ) {
		return $fields;
	}
	if ( ! class_exists( 'WP_Customize_Control' ) && file_exists( ABSPATH . WPINC . '/class-wp-customize-control.php' ) ) {
		require_once ABSPATH . WPINC . '/class-wp-customize-setting.php';
		require_once ABSPATH . WPINC . '/class-wp-customize-control.php';
	}
	$recorder = new Lunara_Editor_Settings_Recorder();
	foreach ( array( 'lunara_customize_register', 'lunara_register_journal_single_customizer', 'lunara_register_granular_customizer', 'lunara_press_register_customizer', 'lunara_home_carousel_retire_customizer_controls' ) as $register ) {
		if ( function_exists( $register ) ) {
			$register( $recorder );
		}
	}

	$fields = array();
	$labels = lunara_editor_settings_labels();
	foreach ( lunara_editor_settings_groups() as $group ) {
		foreach ( $group['settings'] as $mod ) {
			if ( isset( $fields[ $mod ] ) || ! isset( $recorder->settings[ $mod ], $recorder->controls[ $mod ] ) ) {
				continue;
			}
			$control = $recorder->controls[ $mod ];
			$setting = $recorder->settings[ $mod ];
			$field   = array(
				'type'     => (string) ( $control['type'] ?? 'text' ),
				'label'    => $labels[ $mod ] ?? (string) ( $control['label'] ?? $mod ),
				'help'     => wp_strip_all_tags( (string) ( $control['description'] ?? '' ) ),
				'default'  => $setting['default'] ?? '',
				'sanitize' => $setting['sanitize_callback'] ?? null,
			);
			if ( ! empty( $control['choices'] ) ) {
				$field['choices'] = $control['choices'];
			}
			foreach ( array( 'min', 'max', 'step' ) as $limit ) {
				if ( isset( $control['input_attrs'][ $limit ] ) ) {
					$field[ $limit ] = (float) $control['input_attrs'][ $limit ];
				}
			}
			$fields[ $mod ] = $field;
		}
	}
	return $fields;
}

/**
 * A value as the editor needs it: true or false, a number, or text.
 *
 * @param array $field A field of lunara_editor_settings_fields().
 * @param mixed $value Stored value.
 * @return bool|int|float|string
 */
function lunara_editor_settings_plain( $field, $value ) {
	if ( 'checkbox' === $field['type'] ) {
		return rest_sanitize_boolean( $value );
	}
	if ( 'range' === $field['type'] || 'number' === $field['type'] ) {
		return is_numeric( $value ) ? $value + 0 : ( is_numeric( $field['default'] ) ? $field['default'] + 0 : 0 );
	}
	return is_scalar( $value ) ? (string) $value : '';
}

/** What the site uses now: the stored values, or their defaults. */
function lunara_editor_settings_values() {
	$values = array();
	foreach ( lunara_editor_settings_fields() as $mod => $field ) {
		$values[ $mod ] = lunara_editor_settings_plain( $field, get_theme_mod( $mod, $field['default'] ) );
	}
	return $values;
}

/**
 * Of the values the editor sends, the ones that change something, checked by
 * the setting's own sanitizer.
 *
 * @param mixed $values Theme mod to value.
 * @return array<string,mixed>
 */
function lunara_editor_settings_changes( $values ) {
	$changes = array();
	$now     = lunara_editor_settings_values();
	foreach ( lunara_editor_settings_fields() as $mod => $field ) {
		if ( ! is_array( $values ) || ! isset( $values[ $mod ] ) || ! is_scalar( $values[ $mod ] ) ) {
			continue;
		}
		$value = lunara_editor_settings_plain( $field, $values[ $mod ] );
		if ( isset( $field['choices'] ) && ! isset( $field['choices'][ $value ] ) ) {
			continue;
		}
		if ( $value === $now[ $mod ] ) {
			continue;
		}
		if ( isset( $field['min'], $field['max'] ) ) {
			$value = max( $field['min'], min( $field['max'], $value ) );
			$value = floor( $value ) === (float) $value ? (int) $value : $value;
		}
		if ( is_callable( $field['sanitize'] ) ) {
			// Some sanitizers ask the setting for its choices; those are checked above.
			$value = 'lunara_sanitize_select' === $field['sanitize'] ? $value : call_user_func( $field['sanitize'], $value );
		}
		if ( null === $value || is_wp_error( $value ) || lunara_editor_settings_plain( $field, $value ) === $now[ $mod ] ) {
			continue;
		}
		$changes[ $mod ] = $value;
	}
	return $changes;
}

/* ---------------------------------------------------- Read and save ---- */

/** @return array<string,array{type:string}> The type of each value, so that the REST API does not read a 1 as "yes". */
function lunara_editor_settings_schema() {
	$types = array(
		'checkbox' => 'boolean',
		'range'    => 'number',
		'number'   => 'number',
	);
	return array_map(
		static function ( $field ) use ( $types ) {
			return array( 'type' => $types[ $field['type'] ] ?? 'string' );
		},
		lunara_editor_settings_fields()
	);
}

/** The settings as one property of the site, in the REST settings. */
function lunara_editor_settings_register() {
	register_setting(
		'lunara_design',
		'lunara_design',
		array(
			'type'         => 'object',
			'label'        => __( 'Lunara Film design', 'lunara-film' ),
			'show_in_rest' => array(
				'schema' => array(
					'type'       => 'object',
					'properties' => lunara_editor_settings_schema(),
				),
			),
		)
	);
}
// Not on `init`: only the REST API needs the list of all settings.
add_action( 'rest_api_init', 'lunara_editor_settings_register' );

/** Answer with the theme mods; no option of this name exists. */
function lunara_editor_settings_read( $result, $name ) {
	return 'lunara_design' === $name ? lunara_editor_settings_values() : $result;
}
add_filter( 'rest_pre_get_setting', 'lunara_editor_settings_read', 10, 2 );

/** Save the changed values. A value at its default leaves no theme mod behind. */
function lunara_editor_settings_write( $updated, $name, $value ) {
	if ( 'lunara_design' !== $name ) {
		return $updated;
	}
	$fields = lunara_editor_settings_fields();
	foreach ( lunara_editor_settings_changes( $value ) as $mod => $next ) {
		if ( lunara_editor_settings_plain( $fields[ $mod ], $next ) === lunara_editor_settings_plain( $fields[ $mod ], $fields[ $mod ]['default'] ) ) {
			remove_theme_mod( $mod );
		} else {
			set_theme_mod( $mod, $next );
		}
	}
	$front = absint( get_option( 'page_on_front' ) );
	if ( $front ) {
		clean_post_cache( $front );
	}
	return true;
}
add_filter( 'rest_pre_update_setting', 'lunara_editor_settings_write', 10, 3 );

/* --------------------------------------------------------- A draft ---- */

/** Keep a draft for ten minutes and answer with its key. */
function lunara_editor_settings_register_draft_route() {
	register_rest_route(
		'lunara/v1',
		'/design-draft',
		array(
			'methods'             => 'POST',
			'permission_callback' => static function () {
				return current_user_can( 'edit_theme_options' );
			},
			'args'                => array(
				'values'  => array(
					'type'    => 'object',
					'default' => array(),
				),
				'stories' => array(
					'type'    => 'object',
					'default' => array(),
				),
			),
			'callback'            => static function ( $request ) {
				$changes = array_diff_key( lunara_editor_settings_changes( $request['values'] ), array_flip( lunara_editor_settings_without_draft() ) );
				$stories = lunara_editor_stories_changes( $request['stories'] );
				if ( ! $changes && ! $stories ) {
					return array( 'key' => '' );
				}
				$key = wp_generate_password( 32, false );
				set_transient( 'lunara_design_draft_' . $key, array( 'values' => $changes, 'stories' => $stories ), LUNARA_EDITOR_SETTINGS_DRAFT_TTL );
				return array( 'key' => $key );
			},
		)
	);
}
add_action( 'rest_api_init', 'lunara_editor_settings_register_draft_route' );

/** Dress this one request in a draft. */
function lunara_editor_settings_apply_draft() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the random key is the permission; nothing is stored.
	$key = isset( $_GET['lunara-design'] ) && is_string( $_GET['lunara-design'] ) ? sanitize_text_field( wp_unslash( $_GET['lunara-design'] ) ) : '';
	if ( ! preg_match( '/^[A-Za-z0-9]{32}$/', $key ) ) {
		return;
	}
	$draft = get_transient( 'lunara_design_draft_' . $key );
	$draft = is_array( $draft ) ? $draft : array();
	lunara_editor_stories_preview( $draft['stories'] ?? array() );
	foreach ( $draft['values'] ?? array() as $mod => $value ) {
		add_filter(
			'theme_mod_' . $mod,
			static function () use ( $value ) {
				return $value;
			},
			99
		);
	}
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	add_action( 'send_headers', 'nocache_headers' );
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
}
add_action( 'init', 'lunara_editor_settings_apply_draft', 1 );

/* ------------------------------------------------------ The editors ---- */

/** The sidebar, in the page editor and in the Site Editor. */
function lunara_editor_settings_enqueue() {
	$asset  = lunara_resolve_theme_asset( 'assets/js/lunara-editor-settings.js' );
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( empty( $asset['uri'] ) || ! $screen || ! in_array( $screen->id, array( 'page', 'site-editor' ), true ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$post   = 'page' === $screen->id ? get_post() : null;
	$fields = array();
	foreach ( lunara_editor_settings_fields() as $mod => $field ) {
		unset( $field['sanitize'] );
		$field['default'] = lunara_editor_settings_plain( $field, $field['default'] );
		$fields[ $mod ]   = $field;
	}
	$groups = array();
	foreach ( lunara_editor_settings_groups() as $name => $group ) {
		$group['settings'] = array_values( array_filter( $group['settings'], static function ( $mod ) use ( $fields ) {
			return isset( $fields[ $mod ] );
		} ) );
		$groups[ $name ]   = $group;
	}
	wp_enqueue_script(
		'lunara-editor-settings',
		$asset['uri'],
		array( 'wp-api-fetch', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins' ),
		lunara_theme_asset_version( $asset['path'] ),
		true
	);
	wp_localize_script(
		'lunara-editor-settings',
		'LunaraEditorSettings',
		array(
			'fields'  => $fields,
			'groups'  => $groups,
			'page'    => $post instanceof WP_Post ? (string) lunara_page_canvas_kind( $post ) : '',
			// Group => carousel.
			'stories' => array_flip( lunara_editor_stories_kinds() ),
			// The Journal heading is a plain setting until its carousel is in use.
			'headed'  => array_values(
				array_filter(
					array_diff( array_keys( lunara_editor_stories_kinds() ), array( 'hero' ) ),
					static function ( $kind ) {
						return lunara_home_carousel_settings( $kind )['adopted'];
					}
				)
			),
		)
	);
}
// Before the blocks register, so that they get these controls.
add_action( 'enqueue_block_editor_assets', 'lunara_editor_settings_enqueue', 19 );

/* --------------------------------------------------- The Customizer ---- */

/**
 * The Customizer keeps the global settings only: the logo, the menus, the
 * colors, the text sizes, and the Oscars tools.
 *
 * Each theme setting that leaves is in the editor's sidebar, is a section that
 * the page or the template now places itself, or changes no page any more. No
 * stored value is deleted.
 *
 * @param WP_Customize_Manager $customizer The manager.
 */
function lunara_editor_settings_retire_customizer( $customizer ) {
	if ( ! is_object( $customizer ) || ! method_exists( $customizer, 'controls' ) ) {
		return;
	}
	$keep = array( 'lunara_show_spatial_guides' );
	foreach ( lunara_editor_settings_groups() as $group ) {
		$keep = empty( $group['global'] ) ? $keep : array_merge( $keep, $group['settings'] );
	}
	foreach ( array_keys( $customizer->controls() ) as $id ) {
		if ( 0 === strpos( $id, 'lunara_' ) && 0 !== strpos( $id, 'lunara_oscars_' ) && ! in_array( $id, $keep, true ) ) {
			$customizer->remove_control( $id );
			$customizer->remove_setting( $id );
		}
	}
}
add_action( 'customize_register', 'lunara_editor_settings_retire_customizer', 200 );
