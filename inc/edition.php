<?php
/**
 * Editions: a switchable public design.
 *
 * An edition is a second set of templates and stylesheets over the same data.
 * The classic design is the default. Edition "2027" lives in /edition-2027/.
 * With the switch on "classic" this file prints nothing and removes nothing.
 *
 * The switch is the theme mod "lunara_edition". Read it only through
 * lunara_edition(). An administrator can preview with ?lunara-edition=2027.
 * An anonymous request never reads that parameter.
 *
 * One request has one decision. The router sets
 * $GLOBALS['lunara_edition_route'] to the sheet slug of the route. Read it
 * through lunara_edition_route_active() and lunara_edition_route_slug().
 *
 * An edition template runs inside a loader (inc/edition/loader.php). When the
 * edition header throws, or the template throws before its header, the loader
 * puts the classic design back and renders the classic template. A failure
 * after the header keeps the edition page, because the body of a page runs
 * one time only. Each of these responses is not cacheable.
 *
 * Contract with plugins (two filters):
 *
 * 1. aat_public_edition. A plugin asks the theme which edition it must print:
 *    apply_filters( 'aat_public_edition', 'classic' ). The answer is "classic"
 *    or "2027". Before the router runs, the answer is the resolved edition.
 *    After the router runs, the answer is "2027" only when this response uses
 *    the edition shell. The shell and the plugin styles then always agree.
 *
 * 2. lunara_edition_plugin_template. For a template outside the theme the
 *    router asks apply_filters( 'lunara_edition_plugin_template', false,
 *    $template, $edition ). A plugin answers true when it has edition styles
 *    for that template. It can answer a slug (for example "ledger") instead.
 *    The theme then prints the edition shell and the base sheet, and detaches
 *    the classic design. The plugin template runs unchanged. The plugin prints
 *    its own edition CSS with handles that start with "aat-edition-".
 *    No answer means the whole request stays classic.
 *
 * Full guide: docs/EDITION-2027.md.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 1. Resolver
 * ---------------------------------------------------------------------- */

/** The editions this theme can render. "classic" is always the first. */
function lunara_edition_names() {
	return array( 'classic', '2027' );
}

/** The name of the administrator preview parameter. */
function lunara_edition_query_arg() {
	return 'lunara-edition';
}

/** The saved switch. An unknown value reads as "classic". */
function lunara_edition_saved() {
	$saved = get_theme_mod( 'lunara_edition', 'classic' );
	$saved = is_scalar( $saved ) ? (string) $saved : '';

	return in_array( $saved, lunara_edition_names(), true ) ? $saved : 'classic';
}

/**
 * True for a Site Studio private preview.
 *
 * A Studio preview accepts an exact query string. It always renders the saved
 * edition, so the edition preview parameter has no effect on it.
 */
function lunara_edition_is_site_studio_preview() {
	if ( ! empty( $GLOBALS['lunara_site_studio_preview_context'] ) ) {
		return true;
	}

	$raw_query = isset( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';

	return '' !== $raw_query
		&& function_exists( 'lunara_site_studio_preview_key_shape' )
		&& lunara_site_studio_preview_key_shape( $raw_query );
}

/**
 * The edition an administrator asks for with the preview parameter.
 *
 * @return string An edition name, or '' when nobody may ask or nobody asked.
 */
function lunara_edition_preview_request() {
	if ( ! did_action( 'init' ) ) {
		return ''; // The user is not known yet.
	}
	// The login check comes first. An anonymous request never reads the parameter.
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	if ( lunara_edition_is_site_studio_preview() ) {
		return '';
	}

	$arg = lunara_edition_query_arg();
	if ( ! isset( $_GET[ $arg ] ) || ! is_string( $_GET[ $arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch for administrators.
		return '';
	}

	$ask = sanitize_key( wp_unslash( $_GET[ $arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	return in_array( $ask, lunara_edition_names(), true ) ? $ask : '';
}

/**
 * The edition of this request: "classic" or "2027".
 *
 * Order: the saved switch, then the administrator preview parameter, then the
 * filter "lunara_edition". The function keeps no memo. A Site Studio preview
 * installs its theme-mod filters at template_redirect -1, and a memo would
 * freeze the value before that. The router stores the final decision.
 *
 * It sets $GLOBALS['lunara_edition_is_preview'] to true when the parameter
 * decides the edition. That is the case when an administrator sends a valid
 * value, also when the value equals the saved switch.
 */
function lunara_edition() {
	$saved   = lunara_edition_saved();
	$edition = $saved;

	if ( did_action( 'init' ) ) {
		$ask     = lunara_edition_preview_request();
		$decides = '' !== $ask;
		if ( $decides ) {
			$edition = $ask;
		}
		$GLOBALS['lunara_edition_is_preview'] = $decides;
	}

	$filtered = apply_filters( 'lunara_edition', $edition );

	return is_string( $filtered ) && in_array( $filtered, lunara_edition_names(), true ) ? $filtered : $edition;
}

/** True when the preview parameter decided the edition of this request. */
function lunara_edition_is_preview() {
	return ! empty( $GLOBALS['lunara_edition_is_preview'] );
}

/* -------------------------------------------------------------------------
 * 2. Route flag
 * ---------------------------------------------------------------------- */

/** True when this response is an edition page. */
function lunara_edition_route_active() {
	return ! empty( $GLOBALS['lunara_edition_route'] );
}

/** The sheet slug of the edition route, or ''. */
function lunara_edition_route_slug() {
	return lunara_edition_route_active() ? (string) $GLOBALS['lunara_edition_route'] : '';
}

/** The edition name of the edition route, or ''. */
function lunara_edition_route_edition() {
	if ( ! lunara_edition_route_active() ) {
		return '';
	}

	return isset( $GLOBALS['lunara_edition_route_edition'] ) ? (string) $GLOBALS['lunara_edition_route_edition'] : '';
}

/**
 * The name of the edition template that renders this route, without ".php".
 * It is '' on a classic route and on a plugin route.
 */
function lunara_edition_route_template() {
	if ( ! lunara_edition_route_active() || empty( $GLOBALS['lunara_edition_template']['name'] ) ) {
		return '';
	}

	return (string) $GLOBALS['lunara_edition_template']['name'];
}

/** The folder that holds the templates of one edition, with a closing slash. */
function lunara_edition_dir( $edition ) {
	return rtrim( get_stylesheet_directory(), '/\\' ) . '/edition-' . $edition . '/';
}

/* -------------------------------------------------------------------------
 * 3. Route table
 * ---------------------------------------------------------------------- */

/**
 * Theme template => sheet slug.
 *
 * The slug names the route stylesheet (assets/css/lunara-edition-<slug>.css),
 * the helper file (inc/edition/<slug>.php) and the body class
 * (lunara-edition-route-<slug>). Several templates share one slug. Each
 * template also has files of its own, named after the template (see
 * lunara_edition_begin_route()), so a route engineer adds files only.
 * tests/edition-route-table-runtime.php fails when a new root template has no
 * row.
 *
 * @return array<string,string>
 */
function lunara_edition_route_table() {
	$table = array(
		// Home.
		'front-page.php'               => 'home',
		'home.php'                     => 'home',
		// Reviews: the archive, the Page fallback and the director lists.
		'archive-review.php'           => 'reviews',
		'page-reviews.php'             => 'reviews',
		'taxonomy-lunara_director.php' => 'reviews',
		// One review.
		'single-review.php'            => 'review',
		// Journal: the archive, its three taxonomies and the old /news/ Page.
		'archive-journal.php'          => 'journal',
		'taxonomy-journal_section.php' => 'journal',
		'taxonomy-journal_topic.php'   => 'journal',
		'taxonomy-journal_type.php'    => 'journal',
		'page-news.php'                => 'journal',
		// One Journal article, and one ordinary post.
		'single-journal.php'           => 'article',
		'single.php'                   => 'article',
		// Oscars portal.
		'page-oscars.php'              => 'oscars',
		// Everything else.
		'search.php'                   => 'utility',
		'404.php'                      => 'utility',
		'page.php'                     => 'utility',
		'index.php'                    => 'utility',
		'archive.php'                  => 'utility',
		'category.php'                 => 'utility',
		'page-debrief.php'             => 'utility',
		'page-about.php'               => 'utility',
		'archive-movie.php'            => 'utility',
		'single-movie.php'             => 'utility',
		'archive-person.php'           => 'utility',
		'single-person.php'            => 'utility',
		'template-lunara-hub.php'      => 'utility',
	);

	return (array) apply_filters( 'lunara_edition_route_table', $table );
}

/**
 * Theme templates that share one edition file.
 *
 * The three Journal taxonomy templates only require the classic archive, so
 * the edition gives them the Journal archive file.
 *
 * @return array<string,string>
 */
function lunara_edition_template_aliases() {
	return (array) apply_filters(
		'lunara_edition_template_aliases',
		array(
			'taxonomy-journal_section.php' => 'archive-journal.php',
			'taxonomy-journal_topic.php'   => 'archive-journal.php',
			'taxonomy-journal_type.php'    => 'archive-journal.php',
		)
	);
}

/**
 * Root templates that never get an edition version.
 *
 * The list is empty. Add a template here, with the reason, only when it must
 * stay classic for good. The router then ignores an edition file of that name.
 *
 * @return array<int,string>
 */
function lunara_edition_stays_classic() {
	return array();
}

/** Sheet slugs whose templates print no post content. They load no block CSS. */
function lunara_edition_slugs_without_content() {
	return (array) apply_filters( 'lunara_edition_slugs_without_content', array( 'home', 'reviews', 'journal', 'oscars' ) );
}

/**
 * Names that a sheet slug cannot take.
 *
 * "base" is the base stylesheet. "index", "loader" and "shared" are files in
 * inc/edition/. A name that starts with "template-" belongs to one template.
 */
function lunara_edition_slug_is_reserved( $slug ) {
	$slug = (string) $slug;

	return in_array( $slug, array( 'base', 'index', 'loader', 'shared' ), true ) || 0 === strpos( $slug, 'template-' );
}

/* -------------------------------------------------------------------------
 * 4. Router
 * ---------------------------------------------------------------------- */

/**
 * False for requests that never get an edition page: admin, AJAX, REST,
 * feeds, embeds, robots.txt, trackbacks and the Customizer preview.
 *
 * A Site Studio private preview is a normal public route. It renders the saved
 * edition. Call this at template_redirect or later.
 */
function lunara_edition_request_is_routable() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	if ( is_feed() || is_embed() || is_robots() || is_trackback() ) {
		return false;
	}

	return ! is_customize_preview();
}

/** True when the edition has both shell files. */
function lunara_edition_has_shell( $edition ) {
	$dir = lunara_edition_dir( $edition );

	return is_file( $dir . 'header.php' ) && is_file( $dir . 'footer.php' );
}

/**
 * The edition file for a theme template name, or '' when the route stays classic.
 */
function lunara_edition_template_file( $name, $edition ) {
	$name = basename( (string) $name );
	if ( '' === $name || in_array( $name, lunara_edition_stays_classic(), true ) ) {
		return '';
	}

	$aliases = lunara_edition_template_aliases();
	$target  = isset( $aliases[ $name ] ) ? basename( (string) $aliases[ $name ] ) : $name;
	if ( in_array( $target, array( 'header.php', 'footer.php' ), true ) ) {
		return ''; // The shell files are not routes.
	}

	$file = lunara_edition_dir( $edition ) . $target;

	return is_file( $file ) ? $file : '';
}

/** The sheet slug for a theme template name. */
function lunara_edition_slug_for_template( $name ) {
	$name    = basename( (string) $name );
	$table   = lunara_edition_route_table();
	$aliases = lunara_edition_template_aliases();
	$slug    = '';

	if ( isset( $table[ $name ] ) ) {
		$slug = $table[ $name ];
	} elseif ( isset( $aliases[ $name ], $table[ $aliases[ $name ] ] ) ) {
		$slug = $table[ $aliases[ $name ] ];
	}
	$slug = sanitize_key( (string) $slug );

	return '' !== $slug && ! lunara_edition_slug_is_reserved( $slug ) ? $slug : 'utility';
}

/** True when the template is a root template of this theme. */
function lunara_edition_is_theme_template( $template ) {
	$folder = str_replace( '\\', '/', dirname( (string) $template ) );
	$theme  = rtrim( str_replace( '\\', '/', get_stylesheet_directory() ), '/' );

	return '' !== $theme && $folder === $theme;
}

/**
 * Mark this response as an edition page.
 *
 * Order matters. The flag comes first. Then the route helpers load, so they
 * can filter the manifest. Then the classic design is detached. All of this
 * happens before wp_head().
 *
 * The helpers load from inc/edition/, each only when its file exists:
 * shared.php (every edition route), <slug>.php (every template of the slug),
 * template-<name>.php (one template; <name> is the template name without
 * ".php"). The stylesheets follow the same three steps (see the asset gate).
 */
function lunara_edition_begin_route( $slug, $edition ) {
	$slug = sanitize_key( (string) $slug );
	$slug = '' !== $slug && ! lunara_edition_slug_is_reserved( $slug ) ? $slug : 'utility';

	$GLOBALS['lunara_edition_route']         = $slug;
	$GLOBALS['lunara_edition_route_edition'] = (string) $edition;

	$names = array( 'shared', $slug );
	if ( '' !== lunara_edition_route_template() ) {
		$names[] = 'template-' . lunara_edition_route_template();
	}
	$helpers = rtrim( get_stylesheet_directory(), '/\\' ) . '/inc/edition/';
	foreach ( $names as $helper ) {
		if ( is_file( $helpers . $helper . '.php' ) ) {
			require_once $helpers . $helper . '.php';
		}
	}

	lunara_edition_detach_classic();

	do_action( 'lunara_edition_route_started', $slug, (string) $edition );
}

/**
 * Text in post content that only the Oscars Ledger plugin can print: its
 * blocks and its shortcodes.
 */
function lunara_edition_ledger_content_markers() {
	return (array) apply_filters( 'lunara_edition_ledger_content_markers', array( '<!-- wp:academy-awards/', '[academy_awards', '[lunara_awards_tracker', '[lunara_oscar_ballot' ) );
}

/** True when the Oscars Ledger plugin has stylesheets for the edition. */
function lunara_edition_ledger_ready( $edition ) {
	$ready = class_exists( 'AAT_Edition', false ) && is_callable( array( 'AAT_Edition', 'has_styles' ) ) && AAT_Edition::has_styles( $edition );

	return (bool) apply_filters( 'lunara_edition_ledger_ready', $ready, $edition );
}

/**
 * Answer the filter "lunara_edition_route_allowed" for Oscars Ledger content.
 *
 * A theme template can print post content that holds an Oscars Ledger block
 * or shortcode (the Awards Tracker page). The plugin has no vote on a theme
 * template. Without its edition stylesheets the page would mix two designs,
 * so the route stays classic until the plugin can print the edition.
 *
 * @param bool   $allowed The current answer.
 * @param string $name    The classic template name.
 * @param string $edition The edition.
 * @return bool
 */
function lunara_edition_allow_ledger_content( $allowed, $name = '', $edition = '' ) {
	if ( ! $allowed || ! is_singular() || in_array( lunara_edition_slug_for_template( $name ), lunara_edition_slugs_without_content(), true ) ) {
		return $allowed;
	}

	$post    = get_queried_object();
	$content = is_object( $post ) && isset( $post->post_content ) ? (string) $post->post_content : '';
	foreach ( lunara_edition_ledger_content_markers() as $marker ) {
		if ( '' !== (string) $marker && false !== strpos( $content, (string) $marker ) ) {
			return lunara_edition_ledger_ready( $edition );
		}
	}

	return $allowed;
}
add_filter( 'lunara_edition_route_allowed', 'lunara_edition_allow_ledger_content', 10, 3 );

/**
 * Decide the template of this request.
 *
 * A theme template with an edition file becomes that file. A theme template
 * without one stays classic, and so does the whole request. The filter
 * "lunara_edition_route_allowed" can keep one request classic. A plugin
 * template stays as it is, and uses the edition shell only when the plugin
 * says yes.
 *
 * @param string $template The template WordPress or a plugin resolved.
 * @return string
 */
function lunara_edition_resolve_template( $template ) {
	if ( ! is_string( $template ) || '' === $template || lunara_edition_route_active() || ! empty( $GLOBALS['lunara_edition_failed'] ) ) {
		return $template;
	}
	// This check comes first. A request that never routes must not become a preview.
	if ( ! lunara_edition_request_is_routable() ) {
		return $template;
	}

	$edition = lunara_edition();
	if ( 'classic' === $edition || ! lunara_edition_has_shell( $edition ) ) {
		return $template;
	}

	if ( lunara_edition_is_theme_template( $template ) ) {
		$name = basename( $template );
		$file = lunara_edition_template_file( $name, $edition );
		if ( '' === $file ) {
			return $template; // No edition file: the whole request stays classic.
		}
		if ( ! apply_filters( 'lunara_edition_route_allowed', true, $name, $edition, $template ) ) {
			return $template; // A veto: the whole request stays classic.
		}

		$GLOBALS['lunara_edition_template'] = array(
			'edition' => $file,
			'classic' => $template,
			'name'    => sanitize_key( basename( $file, '.php' ) ),
		);
		lunara_edition_begin_route( lunara_edition_slug_for_template( $name ), $edition );

		return $file;
	}

	$answer = apply_filters( 'lunara_edition_plugin_template', false, $template, $edition );
	if ( true === $answer ) {
		lunara_edition_begin_route( 'plugin', $edition );
	} elseif ( is_string( $answer ) && '' !== sanitize_key( $answer ) ) {
		lunara_edition_begin_route( lunara_edition_slug_is_reserved( sanitize_key( $answer ) ) ? 'plugin' : $answer, $edition );
	}

	return $template;
}

/** The router. template_include 99: after the plugins, before the Blocksy recorder. */
function lunara_edition_route( $template ) {
	$template = lunara_edition_resolve_template( $template );

	$GLOBALS['lunara_edition_routed'] = true;

	return $template;
}
add_filter( 'template_include', 'lunara_edition_route', 99 );

/** The file that runs an edition template inside a try block. */
function lunara_edition_loader_path() {
	return __DIR__ . '/edition/loader.php';
}

/**
 * template_include, last: hand the edition template to the loader.
 *
 * Every filter between the router and this step sees the edition file. A
 * filter that replaced the file keeps its own template, without the loader.
 */
function lunara_edition_wrap_template( $template ) {
	if ( lunara_edition_route_active() && isset( $GLOBALS['lunara_edition_template']['edition'] ) && $template === $GLOBALS['lunara_edition_template']['edition'] ) {
		return lunara_edition_loader_path();
	}

	return $template;
}
add_filter( 'template_include', 'lunara_edition_wrap_template', PHP_INT_MAX );

/**
 * /search/ does not reach template_include. Its handler includes search.php
 * at template_redirect 0 and exits. This filter gives it the edition file,
 * inside the loader.
 *
 * The handler exits before the cache lifetime header at template_redirect
 * 1000, so the edition route sends that header here. The classic route is
 * left as it is.
 */
function lunara_edition_search_template( $template ) {
	$routed = lunara_edition_resolve_template( $template );

	$GLOBALS['lunara_edition_routed'] = true;

	if ( $routed === $template ) {
		return $template;
	}
	if ( function_exists( 'lunara_public_page_cache_lifetime_header' ) ) {
		lunara_public_page_cache_lifetime_header();
	}

	return lunara_edition_wrap_template( $routed );
}
add_filter( 'lunara_search_command_template', 'lunara_edition_search_template' );

/* -------------------------------------------------------------------------
 * 5. Detach manifest
 * ---------------------------------------------------------------------- */

/**
 * One decision for every classic callback: callback => array( hook, priority, decision ).
 *
 * "drop" removes the callback on an edition route. "keep" leaves it. A
 * callback on two hooks takes a list of rows. A row on template_redirect runs
 * before the router, so it also names a conditional tag and the classic
 * template it belongs to: array( hook, priority, 'drop', tag, template ).
 *
 * The manifest covers nine hooks: wp_head, wp_footer, wp_body_open,
 * wp_enqueue_scripts, body_class, template_redirect, wp_print_styles,
 * wp_print_scripts and wp_print_footer_scripts.
 * tests/edition-manifest-runtime.php loads the real theme files and fails when
 * a callback on one of them has no row, or when a row names a callback that
 * is not hooked there. A route helper can change a decision with the filter
 * "lunara_edition_manifest".
 *
 * @return array<string,array>
 */
function lunara_edition_manifest() {
	$manifest = array(
		// --- wp_head: kept. Build stamp, fonts, tokens, SEO and schema.
		'lunara_output_build_stamp'                         => array( 'wp_head', 2, 'keep' ),
		'lunara_preload_critical_fonts'                     => array( 'wp_head', 3, 'keep' ),
		// Label-face preloads. Flip one to "drop" when its edition route does not paint that face first.
		'lunara_preload_journal_archive_label_font'         => array( 'wp_head', 4, 'keep' ),
		'lunara_preload_reviews_archive_label_font'         => array( 'wp_head', 4, 'keep' ),
		'lunara_preload_oscars_portal_label_font'           => array( 'wp_head', 4, 'keep' ),
		'lunara_output_review_seo_meta'                     => array( 'wp_head', 7, 'keep' ),
		'lunara_design_tokens_output_css'                   => array( 'wp_head', 44, 'keep' ),
		'lunara_entity_output_schema'                       => array( 'wp_head', 60, 'keep' ),
		'lunara_output_brand_social_image_fallback_meta'    => array( 'wp_head', 99, 'keep' ),

		// --- wp_head: dropped. Classic image preloads, critical CSS, variables and inline styles.
		'lunara_preload_home_cinematic_hero_image'          => array( 'wp_head', 1, 'drop' ),
		'lunara_output_home_hero_geometry_css'              => array( 'wp_head', 2, 'drop' ),
		'lunara_output_entity_geometry_css'                 => array( 'wp_head', 2, 'drop' ),
		'lunara_oscars_hero_backdrop_preload'               => array( 'wp_head', 4, 'drop' ),
		'lunara_output_oscars_portal_studio_css'            => array( 'wp_head', 6, 'drop' ),
		'lunara_output_oscars_ledger_vars_css'              => array( 'wp_head', 6, 'drop' ),
		'lunara_output_journal_archive_studio_css'          => array( 'wp_head', 6, 'drop' ),
		'lunara_output_journal_archive_critical_css'        => array( 'wp_head', 7, 'drop' ),
		'lunara_output_oscars_portal_critical_css'          => array( 'wp_head', 7, 'drop' ),
		'lunara_output_oscars_ledger_critical_css'          => array( 'wp_head', 7, 'drop' ),
		'lunara_output_review_archive_authority_css'        => array( 'wp_head', 7, 'drop' ),
		'lunara_output_review_archive_critical_css'         => array( 'wp_head', 9, 'drop' ),
		'lunara_print_home_module_styles'                   => array( 'wp_head', 44, 'drop' ),
		'lunara_home_front_door_css'                        => array( 'wp_head', 45, 'drop' ),
		'lunara_home_running_order_styles'                  => array( 'wp_head', 46, 'drop' ),
		'lunara_home_stills_that_rhyme_styles'              => array( 'wp_head', 46, 'drop' ),
		'lunara_home_ledger_band_styles'                    => array( 'wp_head', 46, 'drop' ),
		// It also prints the theme-color meta. The edition header prints its own.
		'lunara_header_command_css'                         => array( 'wp_head', 48, 'drop' ),
		'lunara_output_runtime_customizer_css'              => array( 'wp_head', 99, 'drop' ),
		'lunara_output_journal_single_guardrail_css'        => array( 'wp_head', 101, 'drop' ),
		'lunara_output_review_watch_link_css'               => array( 'wp_head', 102, 'drop' ),
		'lunara_output_oscars_dossier_studio_css'           => array( 'wp_head', 1002, 'drop' ),
		'lunara_output_utility_search_studio_css'           => array( 'wp_head', 1003, 'drop' ),
		'lunara_print_public_guardrail_styles'              => array( 'wp_head', 1005, 'drop' ),
		'lunara_output_pair_it_with_cards_css'              => array( 'wp_head', 1006, 'drop' ),
		'lunara_output_review_single_studio_css'            => array( 'wp_head', 1008, 'drop' ),
		'lunara_output_review_card_image_focus_css'         => array( 'wp_head', 1009, 'drop' ),
		'lunara_output_review_pair_it_with_controls_css'    => array( 'wp_head', 1009, 'drop' ),
		// Live emitters that exist only in functions.php.
		'lunara_output_review_layout_guardrail_css'         => array( 'wp_head', 101, 'drop' ),
		'lunara_journal_inline_title_color_css'             => array( 'wp_head', 105, 'drop' ),
		'lunara_rail_card_stack_inline_css'                 => array( 'wp_head', 106, 'drop' ),

		// --- wp_body_open. The edition header file prints the header.
		'lunara_render_header_command'                      => array( 'wp_body_open', 5, 'drop' ),

		// --- wp_footer: kept. Search overlay, soft-navigation manifest, admin trace.
		'lunara_live_search_render_overlay'                 => array( 'wp_footer', 40, 'keep' ),
		'lunara_navigation_manifest'                        => array( 'wp_footer', 99, 'keep' ),
		'lunara_title_poster_trace_print'                   => array( 'wp_footer', 999, 'keep' ),
		'lunara_edition_print_preview_script'               => array( 'wp_footer', 98, 'keep' ),

		// --- wp_footer: dropped. Classic footer, off-canvas menu, inline scripts and late sheets.
		'lunara_render_custom_footer'                       => array( 'wp_footer', 1, 'drop' ),
		'lunara_output_journal_archive_media_guard_js'      => array( 'wp_footer', 7, 'drop' ),
		'lunara_render_offcanvas_nav'                       => array( 'wp_footer', 42, 'drop' ),
		'lunara_output_oscars_portal_motion_js'             => array( 'wp_footer', 60, 'drop' ),
		'lunara_output_sidebar_scroll_follow_js'            => array( 'wp_footer', 101, 'drop' ),
		// The script drives classic gallery markup inside Journal articles.
		'lunara_output_journal_image_carousel_js'           => array( 'wp_footer', 110, 'drop' ),
		'lunara_homepage_studio_signature_css'              => array( 'wp_footer', 130, 'drop' ),
		'lunara_print_late_oscars_guardrail_styles'         => array( 'wp_footer', 999, 'drop' ),

		// --- wp_enqueue_scripts: kept. Page lifecycle, live search and the edition asset gate.
		'lunara_navigation_enqueue'                         => array( 'wp_enqueue_scripts', 5, 'keep' ),
		'lunara_live_search_enqueue'                        => array( 'wp_enqueue_scripts', 20, 'keep' ),
		'lunara_edition_enqueue_assets'                     => array( 'wp_enqueue_scripts', 1000, 'keep' ),

		// --- wp_enqueue_scripts: dropped. Every classic stylesheet and script.
		'lunara_enqueue_styles'                             => array( 'wp_enqueue_scripts', 10, 'drop' ),
		'lunara_enqueue_review_archive_dynamic_rails'       => array( 'wp_enqueue_scripts', 10, 'drop' ),
		'lunara_enqueue_home_splide_pilot_assets'           => array( 'wp_enqueue_scripts', 20, 'drop' ),
		'lunara_enqueue_immersive_read_assets'              => array( 'wp_enqueue_scripts', 20, 'drop' ),
		'lunara_header_command_assets'                      => array( 'wp_enqueue_scripts', 20, 'drop' ),
		'lunara_enqueue_cinematic_home_assets'              => array( 'wp_enqueue_scripts', 25, 'drop' ),
		'lunara_enqueue_phase1c_delivery_assets'            => array( 'wp_enqueue_scripts', 30, 'drop' ),
		'lunara_enqueue_home_carousel_assets'               => array( 'wp_enqueue_scripts', 30, 'drop' ),
		'lunara_enqueue_shell_styles'                       => array( 'wp_enqueue_scripts', 100, 'drop' ),
		'lunara_debrief_method_enqueue_styles'              => array( 'wp_enqueue_scripts', 110, 'drop' ),
		'lunara_enqueue_pair_thread_script'                 => array( 'wp_enqueue_scripts', 110, 'drop' ),
		'lunara_enqueue_review_single_styles'               => array( 'wp_enqueue_scripts', 110, 'drop' ),
		'lunara_enqueue_review_archive_styles'              => array( 'wp_enqueue_scripts', 110, 'drop' ),
		'lunara_enqueue_journal_archive_styles'             => array( 'wp_enqueue_scripts', 111, 'drop' ),
		'lunara_enqueue_oscars_portal_styles'               => array( 'wp_enqueue_scripts', 111, 'drop' ),
		'lunara_enqueue_oscars_ledger_styles'               => array( 'wp_enqueue_scripts', 112, 'drop' ),
		// The edition asset gate owns the block CSS decision.
		'lunara_trim_unused_home_styles'                    => array( 'wp_enqueue_scripts', 999, 'drop' ),

		// --- wp_print_styles: kept. The late pass of the edition asset gate.
		'lunara_edition_dequeue_parent_assets'              => array( 'wp_print_styles', 0, 'keep' ),

		// --- body_class: kept. The edition classes.
		'lunara_edition_body_class'                         => array( 'body_class', 999, 'keep' ),

		// --- body_class: dropped. Classic style hooks. No plugin reads them.
		'lunara_journal_archive_family_body_classes'        => array( 'body_class', 10, 'drop' ),
		'lunara_oscars_family_body_classes'                 => array( 'body_class', 10, 'drop' ),
		'lunara_spotlight_body_class'                       => array( 'body_class', 10, 'drop' ),
		'lunara_oscars_portal_body_class'                   => array( 'body_class', 10, 'drop' ),
		'lunara_oscars_ledger_body_classes'                 => array( 'body_class', 10, 'drop' ),
		'lunara_cinematic_home_body_classes'                => array( 'body_class', 10, 'drop' ),
		'lunara_header_body_class'                          => array( 'body_class', 10, 'drop' ),

		// --- template_redirect: kept. Previews, redirects, search and the cache lifetime header.
		'lunara_site_studio_handle_private_preview'         => array( 'template_redirect', -1, 'keep' ),
		'lunara_edition_early'                              => array( 'template_redirect', -1, 'keep' ),
		'lunara_handle_festival_qr_redirect'                => array( 'template_redirect', 0, 'keep' ),
		'lunara_journal_archive_studio_guard_preview_request' => array( 'template_redirect', 0, 'keep' ),
		'lunara_reviews_archive_studio_guard_preview_request' => array( 'template_redirect', 0, 'keep' ),
		'lunara_oscars_portal_studio_guard_preview_request' => array( 'template_redirect', 0, 'keep' ),
		'lunara_search_command_template_redirect'           => array( 'template_redirect', 0, 'keep' ),
		'lunara_handle_legacy_news_redirect'                => array( 'template_redirect', 1, 'keep' ),
		'lunara_public_page_cache_lifetime_header'          => array( 'template_redirect', 1000, 'keep' ),

		// --- template_redirect: dropped early. It sends a Link preload header for the classic Home hero.
		'lunara_send_home_cinematic_hero_preload_header'    => array( 'template_redirect', 0, 'drop', 'is_front_page', 'front-page.php' ),
	);

	return (array) apply_filters( 'lunara_edition_manifest', $manifest );
}

/**
 * The manifest as flat rows.
 *
 * @return array<int,array{callback:string,hook:string,priority:int,decision:string,when:string,template:string}>
 */
function lunara_edition_manifest_rows() {
	$rows = array();

	foreach ( lunara_edition_manifest() as $callback => $entry ) {
		if ( ! is_string( $callback ) || ! is_array( $entry ) ) {
			continue;
		}
		$list = isset( $entry[0] ) && is_array( $entry[0] ) ? $entry : array( $entry );
		foreach ( $list as $row ) {
			if ( ! is_array( $row ) || ! isset( $row[0], $row[1], $row[2] ) ) {
				continue;
			}
			$rows[] = array(
				'callback' => $callback,
				'hook'     => (string) $row[0],
				'priority' => (int) $row[1],
				'decision' => 'drop' === $row[2] ? 'drop' : 'keep',
				'when'     => isset( $row[3] ) ? (string) $row[3] : '',
				'template' => isset( $row[4] ) ? (string) $row[4] : '',
			);
		}
	}

	return $rows;
}

/**
 * Remove one callback and remember it, so a fail-open can put it back.
 *
 * The record keeps the place of the callback among the callbacks of its
 * priority. Callbacks of one priority run in that order.
 *
 * @return bool True when the callback was hooked and is now removed.
 */
function lunara_edition_unhook( $hook, $callback, $priority ) {
	global $wp_filter;

	$accepted = 1;
	$position = 0;
	if ( isset( $wp_filter[ $hook ] ) && is_object( $wp_filter[ $hook ] ) && isset( $wp_filter[ $hook ]->callbacks[ $priority ] ) ) {
		$index = 0;
		foreach ( $wp_filter[ $hook ]->callbacks[ $priority ] as $registered ) {
			if ( isset( $registered['function'] ) && $registered['function'] === $callback ) {
				$accepted = isset( $registered['accepted_args'] ) ? (int) $registered['accepted_args'] : 1;
				$position = $index;
				break;
			}
			++$index;
		}
	}

	if ( ! remove_filter( $hook, $callback, $priority ) ) {
		return false;
	}

	if ( ! isset( $GLOBALS['lunara_edition_detached'] ) || ! is_array( $GLOBALS['lunara_edition_detached'] ) ) {
		$GLOBALS['lunara_edition_detached'] = array();
	}
	$GLOBALS['lunara_edition_detached'][] = array( $hook, $callback, $priority, $accepted, $position );

	return true;
}

/**
 * Put one removed callback back, at the place it had.
 *
 * @param array $row One record of lunara_edition_unhook().
 */
function lunara_edition_rehook( $row ) {
	global $wp_filter;

	list( $hook, $callback, $priority, $accepted, $position ) = $row;

	add_filter( $hook, $callback, $priority, $accepted );

	if ( ! isset( $wp_filter[ $hook ] ) || ! is_object( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks[ $priority ] ) ) {
		return;
	}

	// add_filter() put the callback at the end of its priority. Move it to its place.
	$list = $wp_filter[ $hook ]->callbacks[ $priority ];
	$key  = null;
	foreach ( $list as $candidate => $registered ) {
		if ( isset( $registered['function'] ) && $registered['function'] === $callback ) {
			$key = $candidate;
		}
	}
	if ( null === $key || $position >= count( $list ) - 1 ) {
		return;
	}

	$entry = $list[ $key ];
	unset( $list[ $key ] );
	$wp_filter[ $hook ]->callbacks[ $priority ] = array_slice( $list, 0, $position, true ) + array( $key => $entry ) + array_slice( $list, $position, null, true );
}

/**
 * Remove the parent theme closures that print classic shell markup.
 *
 * Blocksy prints a skip link and a drawer canvas at wp_body_open, and closes
 * the canvas at wp_footer. They are closures, so no name can remove them. The
 * edition header prints its own skip link.
 */
function lunara_edition_detach_parent_closures() {
	global $wp_filter;

	$parent = realpath( get_template_directory() );
	$child  = realpath( get_stylesheet_directory() );
	if ( false === $parent || $parent === $child ) {
		return;
	}
	$parent = rtrim( str_replace( '\\', '/', $parent ), '/' ) . '/';

	foreach ( array( 'wp_body_open', 'wp_footer' ) as $hook ) {
		if ( ! isset( $wp_filter[ $hook ] ) || ! is_object( $wp_filter[ $hook ] ) || empty( $wp_filter[ $hook ]->callbacks ) ) {
			continue;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $registered ) {
				$callback = isset( $registered['function'] ) ? $registered['function'] : null;
				if ( ! $callback instanceof Closure ) {
					continue;
				}
				$reflection = new ReflectionFunction( $callback );
				$file       = str_replace( '\\', '/', (string) $reflection->getFileName() );
				if ( 0 === strpos( $file, $parent ) ) {
					lunara_edition_unhook( $hook, $callback, $priority );
				}
			}
		}
	}
}

/**
 * Detach the classic presentation from this response.
 *
 * It runs once, from the router, before wp_head(). It removes every "drop"
 * row of the manifest, the parent theme shell closures and, on a route without
 * post content, the core global styles.
 */
function lunara_edition_detach_classic() {
	if ( ! lunara_edition_route_active() || ! empty( $GLOBALS['lunara_edition_detach_done'] ) ) {
		return;
	}
	$GLOBALS['lunara_edition_detach_done'] = true;

	foreach ( lunara_edition_manifest_rows() as $row ) {
		if ( 'drop' === $row['decision'] ) {
			lunara_edition_unhook( $row['hook'], $row['callback'], $row['priority'] );
		}
	}

	lunara_edition_detach_parent_closures();

	if ( in_array( lunara_edition_route_slug(), lunara_edition_slugs_without_content(), true ) ) {
		// Core prints the global stylesheet from two hooks. A dequeue alone leaves the inline block.
		lunara_edition_unhook( 'wp_enqueue_scripts', 'wp_enqueue_global_styles', 10 );
		lunara_edition_unhook( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	}
}

/** True when the edition has a file for this classic template name. */
function lunara_edition_has_template( $name, $edition ) {
	return lunara_edition_has_shell( $edition ) && '' !== lunara_edition_template_file( $name, $edition );
}

/**
 * Remove classic-only hooks that fire before the router.
 *
 * Such a row names a conditional tag and a template. The hook is removed when
 * the tag is true and the edition has that template.
 */
function lunara_edition_detach_early( $edition ) {
	foreach ( lunara_edition_manifest_rows() as $row ) {
		if ( 'drop' !== $row['decision'] || 'template_redirect' !== $row['hook'] || '' === $row['when'] || '' === $row['template'] ) {
			continue;
		}
		if ( ! is_callable( $row['when'] ) || ! call_user_func( $row['when'] ) ) {
			continue;
		}
		if ( lunara_edition_has_template( $row['template'], $edition ) ) {
			lunara_edition_unhook( $row['hook'], $row['callback'], $row['priority'] );
		}
	}
}

/* -------------------------------------------------------------------------
 * 6. Shell, loader and fail-open
 * ---------------------------------------------------------------------- */

/** The edition header failed while the loader runs the template. */
class Lunara_Edition_Shell_Error extends RuntimeException {}

/**
 * Read or write the mark that the parent theme keeps after it enqueued its
 * stylesheets and scripts.
 *
 * Blocksy enqueues them one time in a request, and remembers that in a private
 * property of its manager. A failure empties the queues, so the mark must go
 * back too. Without that the classic page has no parent stylesheet.
 *
 * Other code with a mark of this kind can put it back on the action
 * "lunara_edition_fail_open".
 *
 * @param mixed ...$set Give one value to write it.
 * @return mixed The mark, or null when the parent theme has none.
 */
function lunara_edition_parent_enqueue_mark( ...$set ) {
	$manager = function_exists( 'blocksy_manager' ) ? blocksy_manager() : null;
	if ( ! is_object( $manager ) || ! property_exists( $manager, 'scripts_enqueued' ) ) {
		return null;
	}

	try {
		$property = new ReflectionProperty( $manager, 'scripts_enqueued' );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}
		if ( $set ) {
			$property->setValue( $manager, $set[0] );
		}

		return $property->getValue( $manager );
	} catch ( Throwable $error ) {
		return null;
	}
}

/**
 * Remember the request state before the edition shell prints.
 *
 * The first call wins. The loader calls it before the edition template runs.
 * The shell function calls it for a plugin template, before the edition
 * header runs. The state holds every hook, the did_action() counts, the
 * public state of the stylesheet and script queues, and the enqueue mark of
 * the parent theme. A hook that runs at this moment is left out, because its
 * object is in use.
 */
function lunara_edition_snapshot() {
	global $wp_filter, $wp_actions, $wp_current_filter;

	if ( isset( $GLOBALS['lunara_edition_snapshot'] ) ) {
		return;
	}

	$running = is_array( $wp_current_filter ) ? $wp_current_filter : array();
	$hooks   = array();
	foreach ( (array) $wp_filter as $hook => $object ) {
		if ( ! in_array( $hook, $running, true ) ) {
			$hooks[ $hook ] = is_object( $object ) ? clone $object : $object;
		}
	}

	$assets = array();
	foreach ( array( 'styles' => wp_styles(), 'scripts' => wp_scripts() ) as $kind => $dependencies ) {
		$state = get_object_vars( $dependencies );
		if ( isset( $state['registered'] ) && is_array( $state['registered'] ) ) {
			foreach ( $state['registered'] as $handle => $item ) {
				$state['registered'][ $handle ] = is_object( $item ) ? clone $item : $item;
			}
		}
		$assets[ $kind ] = $state;
	}

	$GLOBALS['lunara_edition_snapshot'] = array(
		'hooks'   => $hooks,
		'running' => $running,
		'actions' => is_array( $wp_actions ) ? $wp_actions : null,
		'assets'  => $assets,
		'parent'  => lunara_edition_parent_enqueue_mark(),
	);
}

/**
 * Put the remembered request state back. It answers false without a snapshot.
 *
 * A callback that threw leaves its hook in the "running" state. The snapshot
 * also repairs that.
 */
function lunara_edition_restore_snapshot() {
	global $wp_filter, $wp_actions, $wp_current_filter;

	if ( ! isset( $GLOBALS['lunara_edition_snapshot'] ) || ! is_array( $GLOBALS['lunara_edition_snapshot'] ) ) {
		return false;
	}
	$snapshot = $GLOBALS['lunara_edition_snapshot'];
	unset( $GLOBALS['lunara_edition_snapshot'] );

	$wp_current_filter = $snapshot['running'];
	foreach ( array_keys( (array) $wp_filter ) as $hook ) {
		if ( ! isset( $snapshot['hooks'][ $hook ] ) && ! in_array( $hook, $snapshot['running'], true ) ) {
			unset( $wp_filter[ $hook ] ); // The hook got its first callback after the snapshot.
		}
	}
	foreach ( $snapshot['hooks'] as $hook => $object ) {
		$wp_filter[ $hook ] = $object;
	}
	if ( is_array( $snapshot['actions'] ) ) {
		$wp_actions = $snapshot['actions'];
	}

	foreach ( array( 'styles' => wp_styles(), 'scripts' => wp_scripts() ) as $kind => $dependencies ) {
		foreach ( $snapshot['assets'][ $kind ] as $property => $value ) {
			$dependencies->$property = $value;
		}
		// Core keeps a private cache of the queued dependencies. It must not outlive the queue.
		if ( property_exists( $dependencies, 'all_queued_deps' ) ) {
			$reset = function () {
				$this->all_queued_deps = null;
			};
			$reset = Closure::bind( $reset, $dependencies, 'WP_Dependencies' );
			if ( $reset ) {
				$reset();
			}
		}
	}

	// The queues are as they were, so the parent theme must enqueue again.
	lunara_edition_parent_enqueue_mark( $snapshot['parent'] );

	return true;
}

/** The headers of a response that no cache may keep. */
function lunara_edition_degraded_headers() {
	return array( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
}

/**
 * Mark this response as degraded: no cache may keep it.
 *
 * A broken edition file can be a short event. Without this mark a public
 * cache keeps the fallback page after the cause is gone.
 */
function lunara_edition_mark_degraded() {
	$GLOBALS['lunara_edition_degraded'] = true;

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( ! headers_sent() ) {
		nocache_headers();
		foreach ( lunara_edition_degraded_headers() as $line ) {
			header( $line, true );
		}
	}
}

/**
 * Put the classic design back. The request is a classic request from here.
 *
 * The hooks and the queues return to the state before the edition shell
 * printed. Then every detached callback returns to its place. The response is
 * marked as degraded, and one line goes to the error log.
 */
function lunara_edition_fail_open( $reason ) {
	$GLOBALS['lunara_edition_failed'] = (string) $reason;
	unset( $GLOBALS['lunara_edition_route'], $GLOBALS['lunara_edition_route_edition'], $GLOBALS['lunara_edition_template'] );

	lunara_edition_restore_snapshot();

	$detached = isset( $GLOBALS['lunara_edition_detached'] ) && is_array( $GLOBALS['lunara_edition_detached'] ) ? $GLOBALS['lunara_edition_detached'] : array();
	// Last removed, first restored: each callback returns to the place it had.
	foreach ( array_reverse( $detached ) as $row ) {
		lunara_edition_rehook( $row );
	}
	$GLOBALS['lunara_edition_detached'] = array();

	if ( isset( $GLOBALS['lunara_edition_parent_descriptor'] ) && function_exists( 'blocksy_manager' ) ) {
		blocksy_manager()->dynamic_styles_descriptor = $GLOBALS['lunara_edition_parent_descriptor'];
	}
	unset( $GLOBALS['lunara_edition_parent_descriptor'] );

	lunara_edition_mark_degraded();

	error_log( 'Lunara Film edition: classic design restored (' . (string) $reason . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- a rare failure the owner must be able to find.

	do_action( 'lunara_edition_fail_open', (string) $reason );
}

/** Close every output buffer above a level, and throw the output away. */
function lunara_edition_discard_output( $level ) {
	while ( ob_get_level() > $level ) {
		if ( ! @ob_end_clean() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a buffer that cannot close ends the loop.
			break;
		}
	}
}

/**
 * The loader calls this first. It answers the file to include.
 *
 * The page prints into a buffer, so a failure can discard all of it.
 */
function lunara_edition_loader_begin() {
	lunara_edition_snapshot();

	$GLOBALS['lunara_edition_loader'] = array(
		'level'   => ob_get_level(),
		'loaded'  => array(),
		'running' => isset( $GLOBALS['wp_current_filter'] ) && is_array( $GLOBALS['wp_current_filter'] ) ? $GLOBALS['wp_current_filter'] : array(),
	);
	// After the snapshot: a failure puts the hooks back, and this listener goes with them.
	add_action( 'wp_before_load_template', 'lunara_edition_loader_note_template', 10, 1 );
	ob_start();

	return (string) $GLOBALS['lunara_edition_template']['edition'];
}

/**
 * wp_before_load_template, while the loader runs: remember the file.
 *
 * WordPress loads header.php, footer.php and sidebar.php with require_once.
 * Each file runs one time in a request. The loader must know which of them
 * the edition template already loaded (see lunara_edition_reload_part()).
 */
function lunara_edition_loader_note_template( $file ) {
	if ( empty( $GLOBALS['lunara_edition_loader'] ) || ! is_string( $file ) || '' === $file ) {
		return;
	}

	$real = realpath( $file );
	$GLOBALS['lunara_edition_loader']['loaded'][ false !== $real ? $real : $file ] = true;
}

/**
 * get_header, get_footer and get_sidebar, after the loader failed: load the
 * file again.
 *
 * The edition template already loaded the classic header.php, so the
 * require_once of WordPress would skip it and the classic page would have no
 * header. This action loads the file a second time, with the globals and the
 * actions of load_template(). Each file gets one reload. WordPress then skips
 * its own require_once, as it must.
 *
 * @param string|null $name The name of a special part, as get_header() gets it.
 * @param array       $args The arguments of the part.
 */
function lunara_edition_reload_part( $name = null, $args = array() ) {
	$part = substr( (string) current_filter(), 4 );
	if ( empty( $GLOBALS['lunara_edition_reload'] ) || ! in_array( $part, array( 'header', 'footer', 'sidebar' ), true ) ) {
		return;
	}

	$templates = array();
	$name      = is_scalar( $name ) ? (string) $name : '';
	if ( '' !== $name ) {
		$templates[] = $part . '-' . $name . '.php';
	}
	$templates[] = $part . '.php';

	$file = (string) locate_template( $templates, false );
	$real = '' !== $file ? realpath( $file ) : false;
	$key  = false !== $real ? $real : $file;
	if ( '' === $file || ! isset( $GLOBALS['lunara_edition_reload'][ $key ] ) ) {
		return; // The edition template did not load this file. WordPress loads it now.
	}

	unset( $GLOBALS['lunara_edition_reload'][ $key ] );
	load_template( $file, false, is_array( $args ) ? $args : array() );
}

/** The loader calls this after the edition template: the page goes out. */
function lunara_edition_loader_end() {
	$level = isset( $GLOBALS['lunara_edition_loader']['level'] ) ? (int) $GLOBALS['lunara_edition_loader']['level'] : -1;
	unset( $GLOBALS['lunara_edition_loader'] );
	remove_action( 'wp_before_load_template', 'lunara_edition_loader_note_template', 10 );

	if ( ob_get_level() === $level + 1 ) {
		ob_end_flush();
	}
	// Otherwise a callback left its own buffer open above this one. PHP flushes both in order.
}

/**
 * The edition template threw after the edition header printed. Keep the page.
 *
 * The body of a page runs one time in a request. A second run can send a form
 * two times, and a plugin template that declares a function stops PHP on its
 * second include. So the classic template does not run here. The page keeps
 * what it printed, and the edition footer closes it when the footer did not
 * print yet. The response is marked as degraded, and one line goes to the
 * error log.
 *
 * @param int    $level   The output buffer level before the loader started.
 * @param string $reason  What failed.
 * @param array  $running The hooks that ran when the loader started.
 */
function lunara_edition_keep_page( $level, $reason, $running ) {
	global $wp_current_filter;

	// A callback that threw leaves its hook in the "running" state.
	$wp_current_filter = (array) $running;

	// A buffer that the broken code left open belongs to the page.
	while ( ob_get_level() > $level + 1 ) {
		if ( ! @ob_end_flush() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a buffer that cannot close ends the loop.
			break;
		}
	}

	lunara_edition_mark_degraded();
	error_log( 'Lunara Film edition: the page is not complete (' . (string) $reason . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- a rare failure the owner must be able to find.

	if ( empty( $GLOBALS['lunara_edition_shell_done']['footer'] ) ) {
		try {
			get_footer();
		} catch ( Throwable $error ) {
			echo "\n</main>\n</body>\n</html>\n";
		}
	}

	if ( ob_get_level() === $level + 1 ) {
		ob_end_flush();
	}
}

/**
 * The loader calls this when the edition template threw.
 *
 * Before the edition header printed, nothing of the body ran. The function
 * puts the classic design back and answers the classic template, and the
 * loader includes that file. After the edition header printed, the page stays
 * an edition page (see lunara_edition_keep_page()), and the answer is ''.
 *
 * @param Throwable $thrown What the edition template or the edition header threw.
 * @return string
 */
function lunara_edition_loader_fail( $thrown ) {
	global $wp_query;

	$state   = isset( $GLOBALS['lunara_edition_loader'] ) && is_array( $GLOBALS['lunara_edition_loader'] ) ? $GLOBALS['lunara_edition_loader'] : array();
	$level   = isset( $state['level'] ) ? (int) $state['level'] : ob_get_level();
	$loaded  = isset( $state['loaded'] ) ? (array) $state['loaded'] : array();
	$classic = isset( $GLOBALS['lunara_edition_template']['classic'] ) ? (string) $GLOBALS['lunara_edition_template']['classic'] : '';
	unset( $GLOBALS['lunara_edition_loader'] );

	$reason = $thrown instanceof Lunara_Edition_Shell_Error
		? $thrown->getMessage()
		: 'template failed: ' . $thrown->getMessage() . ' in ' . basename( (string) $thrown->getFile() ) . ':' . (int) $thrown->getLine();

	if ( ! empty( $GLOBALS['lunara_edition_shell_done']['header'] ) ) {
		lunara_edition_keep_page( $level, $reason, isset( $state['running'] ) ? (array) $state['running'] : array() );

		return '';
	}

	lunara_edition_discard_output( $level );
	lunara_edition_fail_open( $reason );

	// The classic template loads its header a second time in this request.
	$GLOBALS['lunara_edition_reload'] = $loaded;
	foreach ( array( 'get_header', 'get_footer', 'get_sidebar' ) as $hook ) {
		add_action( $hook, 'lunara_edition_reload_part', PHP_INT_MAX, 2 );
	}

	// The classic template starts the loop from the first post.
	if ( function_exists( 'wp_reset_query' ) ) {
		wp_reset_query();
	}
	if ( function_exists( 'rewind_posts' ) ) {
		rewind_posts();
	}
	if ( is_object( $wp_query ) && property_exists( $wp_query, 'in_the_loop' ) ) {
		$wp_query->in_the_loop = false;
	}
	if ( is_object( $wp_query ) && property_exists( $wp_query, 'before_loop' ) ) {
		$wp_query->before_loop = true;
	}

	return $classic;
}

/**
 * Load one edition shell file with the globals that a WordPress template has.
 *
 * The file runs in its own scope, so it cannot change a variable of the shell
 * function.
 */
function lunara_edition_load_shell_file( $lunara_edition_shell_file ) {
	global $posts, $post, $wp_did_header, $wp_query, $wp_rewrite, $wpdb, $wp_version, $wp, $id, $comment, $user_ID;

	require $lunara_edition_shell_file;
}

/**
 * Print one edition shell file. The classic header.php and footer.php call it.
 *
 * It returns true when the edition part printed, and the classic file then
 * stops. It returns false on a classic route.
 *
 * A shell file fails when it is missing, prints nothing or throws.
 *
 * - A failed header under the loader (a theme template): the function throws,
 *   and the loader renders the classic template from its first line.
 * - A failed header under a plugin template: the function puts the classic
 *   design back and returns false, so the classic header prints.
 * - A failed footer, under each kind of template: the function closes the
 *   document with the least possible markup and returns true. That page has
 *   the edition header, the body and no site footer. The body does not run a
 *   second time.
 *
 * In each case the response is marked as degraded.
 *
 * @param string $part 'header' or 'footer'.
 * @return bool
 */
function lunara_edition_shell( $part ) {
	if ( ! lunara_edition_route_active() ) {
		return false;
	}

	$part = 'footer' === $part ? 'footer' : 'header';
	if ( 'header' === $part ) {
		lunara_edition_snapshot();
	}

	$file    = lunara_edition_dir( lunara_edition_route_edition() ) . $part . '.php';
	$level   = ob_get_level();
	$error   = '';
	$thrown  = null;
	$partial = '';

	if ( ! is_file( $file ) ) {
		$error = $part . '.php is missing';
	} else {
		ob_start();
		try {
			lunara_edition_load_shell_file( $file );
		} catch ( Throwable $thrown ) {
			$error = $part . '.php failed: ' . $thrown->getMessage() . ' in ' . basename( (string) $thrown->getFile() ) . ':' . (int) $thrown->getLine();
		}

		if ( '' !== $error ) {
			// Keep what the file printed. A footer that failed inside wp_footer() is complete markup.
			while ( ob_get_level() > $level ) {
				$chunk = ob_get_clean();
				if ( false === $chunk ) {
					break;
				}
				$partial = $chunk . $partial;
			}
		} elseif ( ob_get_level() === $level + 1 ) {
			$html = (string) ob_get_clean();
			if ( '' === trim( $html ) ) {
				$error = $part . '.php printed nothing';
			} else {
				echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shell file escapes its own output.
			}
		}
		// Otherwise a callback left its own buffer open above this one. PHP flushes both in order.
	}

	if ( '' === $error ) {
		$GLOBALS['lunara_edition_shell_done'][ $part ] = true;

		return true;
	}

	if ( 'header' === $part ) {
		if ( ! empty( $GLOBALS['lunara_edition_loader'] ) ) {
			throw new Lunara_Edition_Shell_Error( $error, 0, $thrown );
		}
		lunara_edition_fail_open( $error );

		return false;
	}

	// The edition header and the body are on the page. The classic footer does not fit them.
	$GLOBALS['lunara_edition_shell_done']['footer'] = true; // The document ends here.
	lunara_edition_mark_degraded();
	error_log( 'Lunara Film edition: the page has no site footer (' . $error . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

	if ( did_action( 'wp_footer' ) ) {
		// The footer markup was complete when wp_footer() started. Keep it, with the scripts that printed.
		echo $partial; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the shell file escapes its own output.
	} else {
		echo "</main>\n";
		wp_footer();
	}
	echo "\n</body>\n</html>\n";

	return true;
}

/* -------------------------------------------------------------------------
 * 7. Asset gate
 * ---------------------------------------------------------------------- */

/**
 * Dequeue the parent theme stylesheets and scripts.
 *
 * A handle goes when its file is in the parent theme folder (ct-main-styles
 * and its conditional sheets, ct-scripts), when its name is on the filtered
 * list, or when it depends on a handle that went. The edition shell never
 * calls the Blocksy header, so nothing on the page needs them.
 */
function lunara_edition_dequeue_parent_assets() {
	if ( ! lunara_edition_route_active() ) {
		return;
	}

	$parent_url = get_template_directory() !== get_stylesheet_directory() ? trailingslashit( get_template_directory_uri() ) : '';
	$named      = array(
		'styles'  => (array) apply_filters( 'lunara_edition_dequeue_style_handles', array( 'ct-main-styles', 'blocksy-dynamic-global', 'blocksy-fonts-font-source-google' ) ),
		'scripts' => (array) apply_filters( 'lunara_edition_dequeue_script_handles', array( 'ct-scripts' ) ),
	);

	foreach ( array( 'styles' => wp_styles(), 'scripts' => wp_scripts() ) as $kind => $dependencies ) {
		$verdicts   = array();
		$is_classic = function ( $handle ) use ( &$is_classic, &$verdicts, $dependencies, $named, $kind, $parent_url ) {
			if ( isset( $verdicts[ $handle ] ) ) {
				return $verdicts[ $handle ];
			}
			$verdicts[ $handle ] = false; // This also stops a dependency loop.

			if ( in_array( $handle, $named[ $kind ], true ) ) {
				$verdicts[ $handle ] = true;
			} elseif ( isset( $dependencies->registered[ $handle ] ) ) {
				$registered = $dependencies->registered[ $handle ];
				$source     = is_string( $registered->src ) ? $registered->src : '';
				if ( '' !== $parent_url && '' !== $source && 0 === strpos( $source, $parent_url ) ) {
					$verdicts[ $handle ] = true;
				} else {
					// A queued handle pulls its dependencies back in, so it goes with them.
					foreach ( (array) $registered->deps as $dependency ) {
						if ( $is_classic( $dependency ) ) {
							$verdicts[ $handle ] = true;
							break;
						}
					}
				}
			}

			return $verdicts[ $handle ];
		};

		foreach ( array_filter( (array) $dependencies->queue, $is_classic ) as $handle ) {
			if ( 'styles' === $kind ) {
				wp_dequeue_style( $handle );
			} else {
				wp_dequeue_script( $handle );
			}
		}
	}

	// Blocksy prints its dynamic CSS and a noscript link from a closure at wp_head 10. No descriptor, no output.
	if ( function_exists( 'blocksy_manager' ) ) {
		$manager = blocksy_manager();
		if ( is_object( $manager ) && property_exists( $manager, 'dynamic_styles_descriptor' ) && null !== $manager->dynamic_styles_descriptor ) {
			// The fail-open puts the descriptor back.
			if ( ! isset( $GLOBALS['lunara_edition_parent_descriptor'] ) ) {
				$GLOBALS['lunara_edition_parent_descriptor'] = $manager->dynamic_styles_descriptor;
			}
			$manager->dynamic_styles_descriptor = null;
		}
	}
}
// A late pass for sheets that a plugin enqueues after the asset gate.
add_action( 'wp_print_styles', 'lunara_edition_dequeue_parent_assets', 0 );

/**
 * The asset gate. wp_enqueue_scripts 1000: after Blocksy (10) and after every
 * classic callback. It does nothing on a classic route.
 *
 * An edition route loads three stylesheets in this order, and the script
 * lunara-edition. Each loads only when its file exists:
 *
 * - lunara-edition-base: every edition route;
 * - lunara-edition-<slug>: every template of the sheet slug;
 * - lunara-edition-template-<name>: one template (<name> is the template
 *   name without ".php").
 *
 * A fail-open puts the queues back from the snapshot, so the gate keeps no
 * record of its own.
 */
function lunara_edition_enqueue_assets() {
	if ( ! lunara_edition_route_active() ) {
		return;
	}

	lunara_edition_dequeue_parent_assets();

	$slug = lunara_edition_route_slug();

	if ( in_array( $slug, lunara_edition_slugs_without_content(), true ) ) {
		$block_handles = (array) apply_filters(
			'lunara_edition_block_style_handles',
			array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'jetpack_likes', 'jetpack-global-styles-frontend-style', 'ai_summarization' )
		);
		foreach ( $block_handles as $handle ) {
			if ( wp_style_is( $handle, 'enqueued' ) ) {
				wp_dequeue_style( $handle );
			}
		}
	}

	// Each sheet depends on the sheet before it, so the order holds.
	$sheets = array( 'base', $slug );
	if ( '' !== lunara_edition_route_template() ) {
		$sheets[] = 'template-' . lunara_edition_route_template();
	}
	$before = array();
	foreach ( array_unique( $sheets ) as $sheet ) {
		$asset = lunara_resolve_theme_asset( 'assets/css/lunara-edition-' . $sheet . '.css' );
		if ( empty( $asset['uri'] ) ) {
			continue;
		}
		wp_enqueue_style( 'lunara-edition-' . $sheet, $asset['uri'], $before, lunara_theme_asset_version( $asset['path'] ) );
		$before = array( 'lunara-edition-' . $sheet );
	}

	$script = lunara_resolve_theme_asset( 'assets/js/lunara-edition.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-edition', $script['uri'], array(), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-edition', 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_edition_enqueue_assets', 1000 );

/**
 * Keep edition stylesheets direct and render-blocking.
 *
 * Jetpack Boost merges stylesheets into deferred aggregates. An edition sheet
 * owns layout, so it stays a separate blocking link. The same rule covers the
 * edition sheets of the Oscars Ledger plugin ("aat-edition-").
 *
 * @param bool   $value  The current decision of css_do_concat or jetpack_boost_async_style.
 * @param string $handle The stylesheet handle.
 * @return bool
 */
function lunara_edition_keep_css_direct( $value, $handle ) {
	$handle = (string) $handle;

	return ( 0 === strpos( $handle, 'lunara-edition-' ) || 0 === strpos( $handle, 'aat-edition-' ) ) ? false : $value;
}
add_filter( 'css_do_concat', 'lunara_edition_keep_css_direct', 10, 2 );
add_filter( 'jetpack_boost_async_style', 'lunara_edition_keep_css_direct', 10, 2 );

/* -------------------------------------------------------------------------
 * 8. Body class
 * ---------------------------------------------------------------------- */

/** body_class 999: the edition classes. It removes no class. */
function lunara_edition_body_class( $classes ) {
	if ( ! lunara_edition_route_active() ) {
		return $classes;
	}

	$classes   = is_array( $classes ) ? $classes : array();
	$classes[] = 'lunara-edition';
	$classes[] = 'lunara-edition-' . sanitize_html_class( lunara_edition_route_edition() );
	$classes[] = 'lunara-edition-route-' . sanitize_html_class( lunara_edition_route_slug() );
	if ( '' !== lunara_edition_route_template() ) {
		$classes[] = 'lunara-edition-template-' . sanitize_html_class( lunara_edition_route_template() );
	}

	return $classes;
}
add_filter( 'body_class', 'lunara_edition_body_class', 999 );

/* -------------------------------------------------------------------------
 * 9. Administrator preview
 * ---------------------------------------------------------------------- */

/** The headers of an administrator preview, when the Site Studio helper is missing. */
function lunara_edition_private_headers() {
	return array(
		'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0',
		'X-Robots-Tag: noindex, nofollow',
		'Referrer-Policy: no-referrer',
	);
}

/**
 * template_redirect -1, after the Site Studio preview handler.
 *
 * A preview response is private: it sends no-store before anything else can
 * exit (the /search/ handler exits at priority 0). Then the classic-only early
 * hooks are removed for a request that an edition template will render.
 */
function lunara_edition_early() {
	if ( ! lunara_edition_request_is_routable() ) {
		return;
	}

	$edition = lunara_edition();

	if ( lunara_edition_is_preview() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( function_exists( 'lunara_site_studio_send_private_no_store' ) ) {
			lunara_site_studio_send_private_no_store();
		} else {
			nocache_headers();
			if ( ! headers_sent() ) {
				foreach ( lunara_edition_private_headers() as $line ) {
					header( $line, true );
				}
			}
		}
	}

	if ( 'classic' !== $edition ) {
		lunara_edition_detach_early( $edition );
	}
}

/**
 * Hook the early step after every theme file loaded. The Site Studio handler
 * sits on the same priority and must run first, because it installs the
 * preview values that the resolver reads.
 */
function lunara_edition_register_early() {
	add_action( 'template_redirect', 'lunara_edition_early', -1 );
}
add_action( 'after_setup_theme', 'lunara_edition_register_early', 100 );

/**
 * wp_footer 98: keep the administrator inside the preview.
 *
 * The script adds the preview parameter to same-origin links. It skips the
 * admin bar, wp-admin, the REST API, the login page and Site Studio preview
 * links. The theme sets no cookie. A request that never routes (the
 * Customizer preview, for example) gets no script.
 */
function lunara_edition_print_preview_script() {
	if ( ! lunara_edition_is_preview() || ! lunara_edition_request_is_routable() || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$config = wp_json_encode(
		array(
			'key'   => lunara_edition_query_arg(),
			'value' => lunara_edition(),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);

	$script = '(function(c){function keep(a){try{var h=a.getAttribute("href")||"";if(!h||h.charAt(0)==="#"||a.closest("#wpadminbar")){return;}'
		. 'var u=new URL(a.href,location.href);if(u.origin!==location.origin||u.searchParams.has(c.key)){return;}'
		. 'if(/^\/wp-(admin|login|json)/.test(u.pathname)||/_preview=|lunara_site_studio_instance=/.test(u.search)){return;}'
		. 'u.searchParams.set(c.key,c.value);a.href=u.toString();}catch(e){}}'
		. 'function all(){Array.prototype.forEach.call(document.querySelectorAll("a[href]"),keep);}'
		. 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",all);}else{all();}'
		. 'document.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest("a[href]"):null;if(a){keep(a);}},true);'
		. '})(' . $config . ');';

	echo '<script id="lunara-edition-preview-links">' . $script . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static script with JSON-encoded values.
}
add_action( 'wp_footer', 'lunara_edition_print_preview_script', 98 );

/**
 * The admin-bar switch for administrators on the public site.
 *
 * @param WP_Admin_Bar $admin_bar The admin bar.
 */
function lunara_edition_admin_bar_node( $admin_bar ) {
	if ( is_admin() || ! is_object( $admin_bar ) || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( lunara_edition_is_site_studio_preview() || is_customize_preview() ) {
		return;
	}

	$saved   = lunara_edition_saved();
	$viewing = lunara_edition();
	$target  = 'classic' === $viewing ? '2027' : 'classic';
	$arg     = lunara_edition_query_arg();
	// The saved edition needs no parameter.
	$href    = $target === $saved ? remove_query_arg( $arg ) : add_query_arg( $arg, $target );

	$admin_bar->add_node(
		array(
			'id'    => 'lunara-edition',
			'title' => 'classic' === $target ? __( 'Edition: back to classic', 'lunara-film' ) : __( 'Edition: preview 2027', 'lunara-film' ),
			'href'  => esc_url( $href ),
			'meta'  => array( 'title' => __( 'Only administrators see this view. Visitors see the saved edition.', 'lunara-film' ) ),
		)
	);
}
add_action( 'admin_bar_menu', 'lunara_edition_admin_bar_node', 90 );

/* -------------------------------------------------------------------------
 * 10. Plugin bridge
 * ---------------------------------------------------------------------- */

/**
 * Answer the filter "aat_public_edition" (see the contract at the top).
 *
 * @param mixed $edition The plugin default. Not used.
 * @return string "classic" or "2027".
 */
function lunara_edition_for_plugins( $edition = 'classic' ) {
	if ( ! empty( $GLOBALS['lunara_edition_routed'] ) ) {
		return lunara_edition_route_active() ? lunara_edition_route_edition() : 'classic';
	}

	return lunara_edition();
}
add_filter( 'aat_public_edition', 'lunara_edition_for_plugins' );
