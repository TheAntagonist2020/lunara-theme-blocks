<?php
/**
 * Behavior contract for the edition router, the detach step, the asset gate
 * and the body class (inc/edition.php).
 *
 * - With the switch on classic nothing changes: the template, the hooks, the
 *   stylesheets and the body classes stay as they are.
 * - A theme template with an edition file renders that file. The classic
 *   design is detached, and the kept callbacks stay.
 * - A filter that runs after the router sees the edition file. WordPress then
 *   includes a loader. When the edition file throws, the loader renders the
 *   classic template, and no cache may keep that response.
 * - A theme template without an edition file stays classic as a whole.
 * - A veto keeps one request classic. A page with Oscars Ledger content stays
 *   classic until the plugin can print the edition.
 * - Each template can have a helper file, a stylesheet and a body class of
 *   its own.
 * - A plugin template uses the edition shell only when the plugin says yes.
 * - Feeds, embeds, REST, admin, AJAX and the Customizer preview never route.
 * - A Site Studio preview renders the saved edition.
 * - /search/ gets its edition file through its own filter, with the cache
 *   lifetime header.
 * - A classic-only early hook does not fire for a request that an edition
 *   template renders.
 * - An edition route loads the edition sheets and no parent theme asset.
 *
 * Run: php tests/edition-router-runtime.php
 */

declare( strict_types=1 );

// One preview case runs without the Site Studio header helper.
if ( isset( $argv[1] ) && 'no-studio-helper' === $argv[1] ) {
	define( 'EDITION_TEST_WITHOUT_STUDIO_HELPER', true );
}

require __DIR__ . '/edition-fixture.php';

// The fail-open writes to the error log. The log goes to a file that the test reads.
$edition_router_log = (string) tempnam( sys_get_temp_dir(), 'lunara-edition-log' );
ini_set( 'error_log', $edition_router_log );
register_shutdown_function(
	static function () use ( $edition_router_log ) {
		// A step that is registered at shutdown runs last. One child process reads the log at shutdown.
		register_shutdown_function(
			static function () use ( $edition_router_log ) {
				if ( is_file( $edition_router_log ) ) {
					unlink( $edition_router_log );
				}
			}
		);
	}
);

/** What WordPress prints when it includes the template that the filters returned. */
function edition_router_render( $template ): string {
	ob_start();
	include $template;

	return (string) ob_get_clean();
}

// The preview without the Site Studio helper: the edition code sends its own private headers.
if ( isset( $argv[1] ) && 'no-studio-helper' === $argv[1] ) {
	edition_test_load();
	do_action( 'after_setup_theme' );
	$GLOBALS['edition_test']['logged_in'] = true;
	$GLOBALS['edition_test']['caps']      = array( 'manage_options' );
	$_GET = array( lunara_edition_query_arg() => lunara_edition_names()[1] );
	do_action( 'template_redirect' );
	$lines   = strtolower( implode( "\n", lunara_edition_private_headers() ) );
	$private = false !== strpos( $lines, 'cache-control:' ) && false !== strpos( $lines, 'private' ) && false !== strpos( $lines, 'no-store' ) && false !== strpos( $lines, 'noindex' ) && false !== strpos( $lines, 'no-referrer' );
	exit( ! function_exists( 'lunara_site_studio_send_private_no_store' ) && 1 === $GLOBALS['edition_test']['no_store'] && defined( 'DONOTCACHEPAGE' ) && $private ? 0 : 1 );
}

// REST needs a constant, so it runs in a process of its own.
if ( isset( $argv[1] ) && 'rest' === $argv[1] ) {
	define( 'REST_REQUEST', true );
	edition_test_load();
	$name  = lunara_edition_names()[1];
	$theme = edition_test_make_dir(
		array(
			'page.php'                         => '<?php',
			'edition-' . $name . '/header.php' => '<?php',
			'edition-' . $name . '/footer.php' => '<?php',
			'edition-' . $name . '/page.php'   => '<?php',
		)
	);
	$GLOBALS['edition_test']['theme_dir']              = $theme;
	$GLOBALS['edition_test']['mods']['lunara_edition'] = $name;
	$template = $theme . '/page.php';
	exit( $template === apply_filters( 'template_include', $template ) && ! lunara_edition_route_active() ? 0 : 1 );
}

// The real /search/ handler includes its template and exits, so it runs in a process of its own.
if ( isset( $argv[1] ) && in_array( $argv[1], array( 'search', 'search-classic', 'search-broken' ), true ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
	function esc_url_raw( $url ) {
		return (string) $url;
	}
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
	function set_query_var( $key, $value ) {}
	function status_header( $code ) {}
	function locate_template( $name ) {
		$file = get_stylesheet_directory() . '/' . $name;
		return is_file( $file ) ? $file : '';
	}

	edition_test_load();
	$name  = lunara_edition_names()[1];
	$theme = edition_test_make_dir(
		array(
			'search.php'                       => 'CLASSIC-SEARCH',
			'edition-' . $name . '/header.php' => '<?php',
			'edition-' . $name . '/footer.php' => '<?php',
			'edition-' . $name . '/search.php' => 'search-broken' === $argv[1]
				? '<?php echo "EDITION-SEARCH-PART"; throw new RuntimeException( "the edition search broke" );'
				: '<?php echo "EDITION-SEARCH slug=" . lunara_edition_route_slug() . " cache-header=" . $GLOBALS["edition_test"]["cache_sent"];',
		)
	);
	$GLOBALS['edition_test']['theme_dir'] = $theme;
	if ( 'search-classic' !== $argv[1] ) {
		$GLOBALS['edition_test']['mods']['lunara_edition'] = $name;
	}
	if ( 'search-broken' === $argv[1] ) {
		// The handler exits, so the result prints at shutdown.
		register_shutdown_function(
			static function () use ( $edition_router_log ) {
				echo ' route=' . ( lunara_edition_route_active() ? 'edition' : 'classic' )
					. ' no-cache=' . ( defined( 'DONOTCACHEPAGE' ) ? 'yes' : 'no' )
					. ' log-lines=' . count( file( $edition_router_log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) );
			}
		);
	}
	$_SERVER['REQUEST_URI'] = '/search/?q=dune';
	$_GET                   = array( 'q' => 'dune' );

	require dirname( __DIR__ ) . '/inc/live-search.php';
	do_action( 'after_setup_theme' );
	do_action( 'template_redirect' );
	echo 'THE-SEARCH-HANDLER-DID-NOT-RUN';
	exit( 1 );
}

edition_test_load();

$other = lunara_edition_names()[1];
$ed    = 'edition-' . $other . '/';

$theme = edition_test_make_dir(
	array(
		// Classic root templates.
		'front-page.php'                 => 'CLASSIC-HOME',
		'page.php'                       => 'CLASSIC-PAGE',
		'single-review.php'              => 'CLASSIC-REVIEW',
		'archive-journal.php'            => 'CLASSIC-JOURNAL',
		'taxonomy-journal_topic.php'     => 'CLASSIC-JOURNAL-TOPIC',
		'search.php'                     => 'CLASSIC-SEARCH',
		'404.php'                        => 'CLASSIC-404',
		// The edition has a shell, and files for some of the templates.
		$ed . 'header.php'               => '<?php',
		$ed . 'footer.php'               => '<?php',
		$ed . 'page.php'                 => 'EDITION-PAGE',
		$ed . 'archive-journal.php'      => 'EDITION-JOURNAL',
		$ed . 'front-page.php'           => 'EDITION-HOME',
		$ed . 'search.php'               => 'EDITION-SEARCH',
		// This edition template is broken. It prints a part of the page first.
		$ed . '404.php'                  => '<?php echo "EDITION-404-PART"; edition_router_seed_assets(); do_action( "wp_enqueue_scripts" ); do_action( "wp_print_styles" ); $GLOBALS["edition_test_mid_page"] = array( wp_styles()->queue, blocksy_manager()->dynamic_styles_descriptor ); ob_start(); echo "OPEN-BUFFER"; throw new RuntimeException( "the edition 404 broke" );',
		// Route helpers. The shared one changes one manifest decision.
		'inc/edition/shared.php'         => '<?php $GLOBALS["edition_test_helpers"][] = "shared:" . lunara_edition_route_slug() . ":" . ( empty( $GLOBALS["lunara_edition_detach_done"] ) ? "before-detach" : "after-detach" ); add_filter( "lunara_edition_manifest", static function ( $manifest ) { $manifest["edition_test_route_extra"] = array( "wp_head", 55, "drop" ); return $manifest; } );',
		'inc/edition/utility.php'        => '<?php $GLOBALS["edition_test_helpers"][] = "utility";',
		'inc/edition/journal.php'        => '<?php $GLOBALS["edition_test_helpers"][] = "journal";',
		// Helpers of one template each.
		'inc/edition/template-page.php'            => '<?php $GLOBALS["edition_test_helpers"][] = "template-page:" . lunara_edition_route_template();',
		'inc/edition/template-archive-journal.php' => '<?php $GLOBALS["edition_test_helpers"][] = "template-archive-journal";',
		// A file with a reserved name is not a route helper.
		'inc/edition/base.php'           => '<?php $GLOBALS["edition_test_helpers"][] = "base";',
		// Assets: the base sheet, one route sheet, one template sheet and the script.
		'assets/css/lunara-edition-base.css'          => 'body{}',
		'assets/css/lunara-edition-utility.css'       => 'body{}',
		'assets/css/lunara-edition-template-page.css' => 'body{}',
		'assets/js/lunara-edition.js'                 => '',
	)
);
$parent = edition_test_make_dir(
	array(
		'hooks.php' => '<?php add_action( "wp_body_open", function () { echo "parent-skip-link"; }, 50 ); add_action( "wp_footer", function () { echo "parent-canvas"; }, 10 );',
	)
);
$plugin = edition_test_make_dir( array( 'templates/ceremony.php' => '<?php' ) );

$GLOBALS['edition_test']['theme_dir']  = $theme;
$GLOBALS['edition_test']['parent_dir'] = $parent;

// The theme hooks a Site Studio handler at template_redirect -1 when its files load.
$GLOBALS['edition_test_order'] = array();
function edition_test_studio_handler() {
	$GLOBALS['edition_test_order'][] = 'studio:no-store=' . $GLOBALS['edition_test']['no_store'];
}
add_action( 'template_redirect', 'edition_test_studio_handler', -1 );
do_action( 'after_setup_theme' );

// Callbacks of core, of a plugin and of the theme that the router must handle.
function wp_enqueue_global_styles() {}
function edition_test_plugin_body_open() {}
function edition_test_route_extra() {}
function edition_test_unlisted_callback() {}

/** The parent theme keeps the descriptor of its dynamic CSS on a manager object. */
class Edition_Test_Parent_Manager {
	public $dynamic_styles_descriptor = array( 'styles' => array( 'desktop' => 'a{}' ) );
}

function blocksy_manager() {
	if ( ! isset( $GLOBALS['edition_test_parent_manager'] ) ) {
		$GLOBALS['edition_test_parent_manager'] = new Edition_Test_Parent_Manager();
	}

	return $GLOBALS['edition_test_parent_manager'];
}

/** Start one request: fresh state, every classic callback hooked. */
function edition_router_request( array $state = array() ): void {
	global $wp_filter;
	edition_test_reset_state();
	foreach ( $state as $key => $value ) {
		$GLOBALS['edition_test'][ $key ] = $value;
	}
	unset( $wp_filter['wp_body_open'], $wp_filter['wp_footer'], $GLOBALS['edition_test_parent_manager'] );
	$GLOBALS['edition_test_helpers'] = array();
	file_put_contents( (string) ini_get( 'error_log' ), '' );
	add_action( 'wp_footer', 'lunara_edition_print_preview_script', 98 );
	require $GLOBALS['edition_test']['parent_dir'] . '/hooks.php';
	add_action( 'wp_body_open', 'edition_test_plugin_body_open', 20 );
	// A closure of a plugin. Only closures of the parent theme go.
	add_action( 'wp_footer', static function () {}, 33 );
	add_action( 'wp_head', 'edition_test_route_extra', 55 );
	add_action( 'wp_head', 'edition_test_unlisted_callback', 12 );
	add_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles', 10 );
	add_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	edition_test_seed_manifest_hooks();
}

function edition_router_snapshot(): string {
	global $wp_filter;
	$out = array();
	foreach ( $wp_filter as $hook => $object ) {
		// The reload action of a failed loader is not part of the classic hooks. edition_test_reload_hooks() reads it.
		$names = edition_test_hook_names( $hook );
		$kept  = array_values(
			array_filter(
				$names,
				static function ( $name ) {
					return false === strpos( $name, 'lunara_edition_reload_part' );
				}
			)
		);
		if ( $kept || $kept === $names ) {
			$out[ $hook ] = $kept;
		}
	}
	ksort( $out );

	return serialize( array( $out, wp_styles()->queue, wp_scripts()->queue, blocksy_manager()->dynamic_styles_descriptor ) );
}

function edition_router_log_lines(): array {
	return file( (string) ini_get( 'error_log' ), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
}

function edition_router_seed_assets(): void {
	$parent_uri = get_template_directory_uri();
	wp_enqueue_style( 'parent-main', $parent_uri . '/static/bundle/main.min.css' );
	wp_enqueue_style( 'parent-conditional', $parent_uri . '/static/bundle/page-title.min.css', array( 'parent-main' ) );
	wp_enqueue_style( 'blocksy-dynamic-global', 'https://example.test/wp-content/uploads/blocksy/css/global.css' );
	wp_enqueue_style( 'companion-sheet', 'https://example.test/wp-content/plugins/companion/a.css', array( 'parent-main' ) );
	wp_enqueue_style( 'wp-block-library', '/wp-includes/css/dist/block-library/style.css' );
	wp_enqueue_style( 'global-styles', false );
	wp_enqueue_style( 'plugin-own-sheet', 'https://example.test/wp-content/plugins/ledger/a.css' );
	wp_enqueue_script( 'parent-main-script', $parent_uri . '/static/bundle/main.js' );
	wp_enqueue_script( 'companion-script', 'https://example.test/wp-content/plugins/companion/a.js', array( 'parent-main-script' ) );
	wp_enqueue_script( 'live-search', get_stylesheet_directory_uri() . '/assets/js/lunara-live-search.js' );
}

$drop_rows = array_values( array_filter( lunara_edition_manifest_rows(), static function ( $row ) { return 'drop' === $row['decision']; } ) );
$keep_rows = array_values( array_filter( lunara_edition_manifest_rows(), static function ( $row ) { return 'keep' === $row['decision']; } ) );
edition_assert( count( $drop_rows ) > 0 && count( $keep_rows ) > 0, 'the manifest has decisions of both kinds' );

// ---------------------------------------------------------------------------
// 1. Classic: nothing changes.
// ---------------------------------------------------------------------------
edition_router_request();
edition_router_seed_assets();
$before = edition_router_snapshot();
foreach ( array( 'page.php', 'front-page.php', 'single-review.php', 'search.php' ) as $name ) {
	edition_assert( $theme . '/' . $name === apply_filters( 'template_include', $theme . '/' . $name ), "classic keeps {$name}" );
}
edition_assert( $plugin . '/templates/ceremony.php' === apply_filters( 'template_include', $plugin . '/templates/ceremony.php' ), 'classic keeps a plugin template' );
edition_assert( $theme . '/search.php' === apply_filters( 'lunara_search_command_template', $theme . '/search.php' ), 'classic keeps the search template' );
edition_assert( 'CLASSIC-PAGE' === edition_router_render( apply_filters( 'template_include', $theme . '/page.php' ) ), 'classic prints the classic template' );
do_action( 'template_redirect' );
do_action( 'wp_enqueue_scripts' );
do_action( 'wp_print_styles' );
edition_assert( array( 'page', 'custom' ) === apply_filters( 'body_class', array( 'page', 'custom' ) ), 'classic adds no body class' );
edition_assert( ! lunara_edition_route_active() && '' === lunara_edition_route_template(), 'classic sets no route flag' );
edition_assert( $before === edition_router_snapshot(), 'classic removes no hook and changes no stylesheet, script or parent theme CSS' );
edition_assert( 0 === $GLOBALS['edition_test']['no_store'] && 0 === $GLOBALS['edition_test']['cache_sent'], 'classic sends no extra header' );
edition_assert( empty( $GLOBALS['edition_test_helpers'] ), 'classic loads no edition helper file' );
edition_assert( ! defined( 'DONOTCACHEPAGE' ) && empty( $GLOBALS['lunara_edition_snapshot'] ), 'classic marks nothing and remembers nothing' );

// ---------------------------------------------------------------------------
// 2. A theme template with an edition file.
// ---------------------------------------------------------------------------
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
// A filter after the router (the parent theme records the template at a late priority).
$late_seen = array();
$recorder  = static function ( $template ) use ( &$late_seen ) {
	$late_seen[] = $template;
	return $template;
};
add_filter( 'template_include', $recorder, 100 );
$routed = apply_filters( 'template_include', $theme . '/page.php' );
remove_filter( 'template_include', $recorder, 100 );
edition_assert( 1 === count( $late_seen ) && realpath( $theme . '/' . $ed . 'page.php' ) === realpath( (string) $late_seen[0] ), 'a filter after the router sees the edition file' );
edition_assert( 'EDITION-PAGE' === edition_router_render( $routed ), 'WordPress prints the edition template in place of the classic one' );
edition_assert( lunara_edition_route_active() && 'utility' === lunara_edition_route_slug(), 'the route flag carries the sheet slug of the template' );
edition_assert( $other === lunara_edition_route_edition(), 'the route flag carries the edition' );
edition_assert( 'page' === lunara_edition_route_template(), 'the route knows the name of its edition template' );
edition_assert( array( 'shared:utility:before-detach', 'utility', 'template-page:page' ) === $GLOBALS['edition_test_helpers'], 'the shared helper loads first, then the helper of the slug, then the helper of the template, with the flag set and before the detach' );
edition_assert( array() === edition_router_log_lines() && ! defined( 'DONOTCACHEPAGE' ), 'a healthy edition route writes no log line and stays cacheable' );

foreach ( $drop_rows as $row ) {
	edition_assert( ! edition_test_is_hooked( $row['hook'], $row['callback'], $row['priority'] ), "a dropped callback is gone: {$row['callback']} on {$row['hook']}" );
}
foreach ( $keep_rows as $row ) {
	edition_assert( edition_test_is_hooked( $row['hook'], $row['callback'], $row['priority'] ), "a kept callback stays: {$row['callback']} on {$row['hook']}" );
}
edition_assert( ! edition_test_is_hooked( 'wp_head', 'edition_test_route_extra', 55 ), 'a route helper can add a decision through the manifest filter' );
edition_assert( edition_test_is_hooked( 'wp_head', 'edition_test_unlisted_callback', 12 ), 'a callback without a row stays' );
edition_assert( edition_test_is_hooked( 'wp_body_open', 'edition_test_plugin_body_open', 20 ), 'a plugin callback on wp_body_open stays' );
edition_assert( ! in_array( '50:closure', edition_test_hook_names( 'wp_body_open' ), true ), 'the parent theme skip link closure is gone' );
edition_assert( ! in_array( '10:closure', edition_test_hook_names( 'wp_footer' ), true ), 'the parent theme footer closure is gone' );
edition_assert( in_array( '33:closure', edition_test_hook_names( 'wp_footer' ), true ), 'a closure from outside the parent theme stays' );
edition_assert( edition_test_is_hooked( 'wp_enqueue_scripts', 'wp_enqueue_global_styles', 10 ), 'a content route keeps the global styles' );

$classes = apply_filters( 'body_class', array( 'page', 'custom' ) );
edition_assert( array( 'page', 'custom' ) === array_slice( $classes, 0, 2 ), 'the body keeps every class it had' );
edition_assert( in_array( 'lunara-edition', $classes, true ) && in_array( 'lunara-edition-' . $other, $classes, true ) && in_array( 'lunara-edition-route-utility', $classes, true ), 'the body gets the edition classes' );
edition_assert( in_array( 'lunara-edition-template-page', $classes, true ), 'the body gets a class for the edition template' );

// The asset gate on a content route.
edition_router_seed_assets();
do_action( 'wp_enqueue_scripts' );
$queue = wp_styles()->queue;
foreach ( array( 'parent-main', 'parent-conditional', 'blocksy-dynamic-global', 'companion-sheet' ) as $handle ) {
	edition_assert( ! in_array( $handle, $queue, true ), "the edition route does not load {$handle}" );
}
foreach ( array( 'wp-block-library', 'global-styles', 'plugin-own-sheet' ) as $handle ) {
	edition_assert( in_array( $handle, $queue, true ), "a content route keeps {$handle}" );
}
$base  = array_search( 'lunara-edition-base', $queue, true );
$route = array_search( 'lunara-edition-utility', $queue, true );
$own   = array_search( 'lunara-edition-template-page', $queue, true );
edition_assert( false !== $base && false !== $route && false !== $own && $base < $route && $route < $own, 'the base sheet loads, then the route sheet, then the template sheet' );
edition_assert( in_array( 'lunara-edition-base', wp_styles()->registered['lunara-edition-utility']->deps, true ), 'the route sheet depends on the base sheet' );
edition_assert( in_array( 'lunara-edition-utility', wp_styles()->registered['lunara-edition-template-page']->deps, true ), 'the template sheet depends on the route sheet' );
edition_assert( null === blocksy_manager()->dynamic_styles_descriptor, 'the edition route prints no dynamic CSS of the parent theme' );
edition_assert( (string) filemtime( $theme . '/assets/js/lunara-edition.js' ) === (string) wp_scripts()->registered['lunara-edition']->ver, 'the script version follows the file' );
edition_assert( 0 === strpos( (string) wp_styles()->registered['lunara-edition-base']->src, get_stylesheet_directory_uri() ), 'the base sheet comes from the theme' );
edition_assert( (string) filemtime( $theme . '/assets/css/lunara-edition-base.css' ) === (string) wp_styles()->registered['lunara-edition-base']->ver, 'the sheet version follows the file' );
edition_assert( array( 'live-search', 'lunara-edition' ) === wp_scripts()->queue, 'the parent scripts and their dependents go, live search stays, the edition script loads' );
edition_assert( 'defer' === wp_scripts()->data['lunara-edition']['strategy'] && true === wp_scripts()->data['lunara-edition']['in_footer'], 'the edition script is deferred in the footer' );

// A sheet that a plugin enqueues after the gate is caught before the styles print.
wp_enqueue_style( 'parent-late', get_template_directory_uri() . '/static/bundle/late.css' );
do_action( 'wp_print_styles' );
edition_assert( ! in_array( 'parent-late', wp_styles()->queue, true ), 'a late parent sheet is removed before the styles print' );

// ---------------------------------------------------------------------------
// 2b. The edition template breaks: the classic template renders.
// ---------------------------------------------------------------------------
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
wp_enqueue_style( 'plugin-early-sheet', 'https://example.test/wp-content/plugins/ledger/early.css' );
$fail_open_calls = array();
$on_fail_open    = static function ( $reason ) use ( &$fail_open_calls ) {
	$fail_open_calls[] = $reason;
};
add_action( 'lunara_edition_fail_open', $on_fail_open );
$start  = edition_router_snapshot();
$level  = ob_get_level();
$routed = apply_filters( 'template_include', $theme . '/404.php' );
edition_assert( lunara_edition_route_active() && $start !== edition_router_snapshot(), 'the broken template starts as an edition route' );
$html = edition_router_render( $routed );
edition_assert( 'CLASSIC-404' === $html, 'a broken edition template gives the classic template, and no part of the edition page' );
edition_assert( in_array( 'lunara-edition-base', $GLOBALS['edition_test_mid_page'][0], true ) && ! in_array( 'parent-main', $GLOBALS['edition_test_mid_page'][0], true ) && null === $GLOBALS['edition_test_mid_page'][1], 'before it broke, the page had the edition sheets and no parent theme CSS' );
edition_assert( $level === ob_get_level(), 'the loader closes every output buffer that the broken template opened' );
edition_assert( ! lunara_edition_route_active() && '' === lunara_edition_route_template(), 'the request is a classic request after the failure' );
edition_assert( $start === edition_router_snapshot(), 'after the failure every hook, stylesheet, script and the parent theme CSS are as they were before the router' );
edition_assert( array( 'get_footer', 'get_header', 'get_sidebar' ) === edition_test_reload_hooks() && edition_test_is_hooked( 'get_header', 'lunara_edition_reload_part', PHP_INT_MAX ), 'after the failure the loader waits, last, on the three actions that load a file one time' );
edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), 'a plugin prints classic after the failure' );
edition_assert( array() === array_intersect( array( 'lunara-edition', 'lunara-edition-' . $other ), (array) apply_filters( 'body_class', array() ) ), 'the body gets no edition class after the failure' );
$log = edition_router_log_lines();
edition_assert( 1 === count( $log ) && false !== strpos( $log[0], 'the edition 404 broke' ) && false !== strpos( $log[0], '404.php' ), 'the failure writes one log line with the cause and the file' );
edition_assert( 1 === count( $fail_open_calls ) && false !== strpos( $fail_open_calls[0], 'the edition 404 broke' ), 'the action lunara_edition_fail_open fires once, with the reason' );
edition_assert( defined( 'DONOTCACHEPAGE' ) && ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, 'no cache may keep the response of a failure' );
$degraded = strtolower( implode( "\n", lunara_edition_degraded_headers() ) );
edition_assert( false !== strpos( $degraded, 'cache-control:' ) && false !== strpos( $degraded, 'no-store' ), 'the header of a failure response forbids a stored copy' );
edition_assert( $theme . '/404.php' === apply_filters( 'template_include', $theme . '/404.php' ) && ! lunara_edition_route_active(), 'the router does not try the edition again in the same request' );
remove_action( 'lunara_edition_fail_open', $on_fail_open );

// ---------------------------------------------------------------------------
// 2c. A veto keeps one request classic.
// ---------------------------------------------------------------------------
$tracker = (object) array( 'post_content' => "<p>Intro.</p>\n<!-- wp:academy-awards/tracker-v2 /-->" );

// A Page with an Oscars Ledger block, and the plugin cannot print the edition.
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => true, 'queried' => $tracker ) );
$before = edition_router_snapshot();
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ), 'a Page with Oscars Ledger content stays classic while the plugin has no edition styles' );
edition_assert( ! lunara_edition_route_active() && $before === edition_router_snapshot(), 'the veto leaves every hook and asset as it was' );
edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), 'a plugin prints classic on a route with a veto' );

// The same Page with a shortcode of the plugin.
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => true, 'queried' => (object) array( 'post_content' => 'Before [lunara_awards_tracker_v2 year="2027"] after' ) ) );
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active(), 'a Page with an Oscars Ledger shortcode stays classic as well' );

// The plugin says that it can print the edition.
$ready_for = array();
$ready     = static function ( $answer, $edition ) use ( &$ready_for ) {
	$ready_for[] = array( $answer, $edition );
	return true;
};
add_filter( 'lunara_edition_ledger_ready', $ready, 10, 2 );
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => true, 'queried' => $tracker ) );
edition_assert( 'EDITION-PAGE' === edition_router_render( apply_filters( 'template_include', $theme . '/page.php' ) ), 'the same Page renders the edition when the plugin has edition styles' );
edition_assert( array( array( false, $other ) ) === $ready_for, 'the readiness filter gets the answer of the plugin and the edition' );
remove_filter( 'lunara_edition_ledger_ready', $ready, 10 );

// A Page with other content, and a list route, have no veto.
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => true, 'queried' => (object) array( 'post_content' => '<!-- wp:paragraph --><p>Contact.</p><!-- /wp:paragraph -->' ) ) );
apply_filters( 'template_include', $theme . '/page.php' );
edition_assert( lunara_edition_route_active(), 'a Page without Oscars Ledger content renders the edition' );
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => false, 'queried' => $tracker ) );
apply_filters( 'template_include', $theme . '/page.php' );
edition_assert( lunara_edition_route_active(), 'a request that is not for one entry has no veto' );
// A template that prints no post content does not print the block.
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ), 'singular' => true, 'queried' => $tracker, 'front_page' => true ) );
apply_filters( 'template_include', $theme . '/front-page.php' );
edition_assert( lunara_edition_route_active() && 'home' === lunara_edition_route_slug(), 'a template that prints no post content has no veto' );

// Any code can veto, and gets the template name, the edition and the template path.
$veto_args = array();
$veto      = static function ( $allowed, $name, $edition, $template ) use ( &$veto_args ) {
	$veto_args = array( $allowed, $name, $edition, $template );
	return false;
};
add_filter( 'lunara_edition_route_allowed', $veto, 20, 4 );
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$before = edition_router_snapshot();
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active() && $before === edition_router_snapshot(), 'the filter lunara_edition_route_allowed keeps a request classic' );
edition_assert( array( true, 'page.php', $other, $theme . '/page.php' ) === $veto_args, 'the veto filter gets true, the template name, the edition and the template path' );
remove_filter( 'lunara_edition_route_allowed', $veto, 20 );

// ---------------------------------------------------------------------------
// 3. A route without post content, through an alias.
// ---------------------------------------------------------------------------
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$routed = apply_filters( 'template_include', $theme . '/taxonomy-journal_topic.php' );
edition_assert( 'EDITION-JOURNAL' === edition_router_render( $routed ), 'a Journal taxonomy template renders the edition Journal archive' );
edition_assert( 'journal' === lunara_edition_route_slug(), 'the alias keeps the Journal sheet slug' );
edition_assert( 'archive-journal' === lunara_edition_route_template(), 'the alias carries the name of the edition file' );
edition_assert( array( 'journal', 'template-archive-journal' ) === $GLOBALS['edition_test_helpers'], 'the helper of the slug and the helper of the edition file load, and the shared helper loads only once' );
edition_assert( in_array( 'lunara-edition-template-archive-journal', apply_filters( 'body_class', array() ), true ), 'the body class names the edition file of the alias' );
edition_assert( ! edition_test_is_hooked( 'wp_enqueue_scripts', 'wp_enqueue_global_styles', 10 ) && ! edition_test_is_hooked( 'wp_footer', 'wp_enqueue_global_styles', 1 ), 'a route without post content drops the global styles' );
edition_router_seed_assets();
do_action( 'wp_enqueue_scripts' );
edition_assert( ! in_array( 'wp-block-library', wp_styles()->queue, true ) && ! in_array( 'global-styles', wp_styles()->queue, true ), 'a route without post content loads no block CSS' );
edition_assert( in_array( 'lunara-edition-base', wp_styles()->queue, true ), 'the base sheet loads on every edition route' );
edition_assert( ! in_array( 'lunara-edition-journal', wp_styles()->queue, true ) && ! in_array( 'lunara-edition-template-archive-journal', wp_styles()->queue, true ), 'a sheet that does not exist is not loaded' );

// ---------------------------------------------------------------------------
// 4. No edition file: the whole request stays classic.
// ---------------------------------------------------------------------------
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
edition_router_seed_assets();
$before = edition_router_snapshot();
edition_assert( $theme . '/single-review.php' === apply_filters( 'template_include', $theme . '/single-review.php' ), 'a template without an edition file stays classic' );
do_action( 'wp_enqueue_scripts' );
edition_assert( ! lunara_edition_route_active(), 'no route flag without an edition file' );
edition_assert( $before === edition_router_snapshot(), 'a classic route in the new edition keeps every hook and asset' );
edition_assert( array( 'page' ) === apply_filters( 'body_class', array( 'page' ) ), 'a classic route in the new edition gets no edition body class' );
edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), 'a plugin prints classic on a route that stayed classic' );

// The shell files are not routes.
edition_assert( $theme . '/header.php' === apply_filters( 'template_include', $theme . '/header.php' ), 'the shell file is never a route' );

// ---------------------------------------------------------------------------
// 5. A plugin template.
// ---------------------------------------------------------------------------
$plugin_template = $plugin . '/templates/ceremony.php';
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$before = edition_router_snapshot();
edition_assert( $plugin_template === apply_filters( 'template_include', $plugin_template ), 'a plugin template is returned unchanged' );
edition_assert( ! lunara_edition_route_active() && $before === edition_router_snapshot(), 'a plugin without an answer stays classic' );

// A plugin replaces a theme template before the router runs. The router must see the plugin template.
$replace = static function () use ( $plugin_template ) {
	return $plugin_template;
};
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
add_filter( 'template_include', $replace, 20 );
$before = edition_router_snapshot();
edition_assert( $plugin_template === apply_filters( 'template_include', $theme . '/page.php' ), 'the router runs after a plugin that replaces the template' );
edition_assert( ! lunara_edition_route_active() && $before === edition_router_snapshot(), 'a theme template that a plugin replaced does not start an edition route' );
remove_filter( 'template_include', $replace, 20 );

// A filter after the router replaces the edition file. Its template wins, without the loader.
$override = static function () use ( $plugin_template ) {
	return $plugin_template;
};
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
add_filter( 'template_include', $override, 500 );
edition_assert( $plugin_template === apply_filters( 'template_include', $theme . '/page.php' ), 'a late filter that replaces the edition file keeps its own template' );
remove_filter( 'template_include', $override, 500 );

$seen = array();
$yes  = static function ( $answer, $template, $edition ) use ( &$seen ) {
	$seen = array( $answer, $template, $edition );
	return true;
};
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
add_filter( 'lunara_edition_plugin_template', $yes, 10, 3 );
edition_assert( $plugin_template === apply_filters( 'template_include', $plugin_template ), 'a plugin that says yes keeps its own template' );
edition_assert( array( false, $plugin_template, $other ) === $seen, 'the plugin filter gets false, the template and the edition' );
edition_assert( lunara_edition_route_active() && 'plugin' === lunara_edition_route_slug(), 'a yes turns the edition shell on' );
edition_assert( '' === lunara_edition_route_template() && array() === preg_grep( '/^lunara-edition-template-/', (array) apply_filters( 'body_class', array() ) ), 'a plugin route has no edition template of the theme' );
edition_assert( ! edition_test_is_hooked( $drop_rows[0]['hook'], $drop_rows[0]['callback'], $drop_rows[0]['priority'] ), 'a yes detaches the classic design' );
edition_assert( $other === apply_filters( 'aat_public_edition', 'classic' ), 'the plugin then prints the edition' );
remove_filter( 'lunara_edition_plugin_template', $yes, 10 );

$slug = static function () {
	return 'ledger';
};
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
add_filter( 'lunara_edition_plugin_template', $slug );
apply_filters( 'template_include', $plugin_template );
edition_assert( 'ledger' === lunara_edition_route_slug(), 'a plugin can name its own sheet slug' );
remove_filter( 'lunara_edition_plugin_template', $slug );

// A slug cannot take a name that the edition files use.
$reserved = static function () {
	return 'base';
};
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
add_filter( 'lunara_edition_plugin_template', $reserved );
apply_filters( 'template_include', $plugin_template );
edition_assert( 'plugin' === lunara_edition_route_slug(), 'a plugin cannot take a reserved name as its slug' );
remove_filter( 'lunara_edition_plugin_template', $reserved );
$reserved_row = static function ( $table ) {
	$table['page.php'] = 'base';
	return $table;
};
add_filter( 'lunara_edition_route_table', $reserved_row );
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
apply_filters( 'template_include', $theme . '/page.php' );
edition_assert( 'utility' === lunara_edition_route_slug() && ! in_array( 'base', $GLOBALS['edition_test_helpers'], true ), 'a table row with a reserved name falls back to the utility slug, and loads no file of that name' );
do_action( 'wp_enqueue_scripts' );
edition_assert( 1 === count( array_keys( wp_styles()->queue, 'lunara-edition-base', true ) ), 'the base sheet loads once' );
remove_filter( 'lunara_edition_route_table', $reserved_row );
foreach ( array( 'base', 'index', 'loader', 'shared', 'template-page' ) as $name ) {
	edition_assert( lunara_edition_slug_is_reserved( $name ), "a slug cannot be: {$name}" );
}
foreach ( array( 'home', 'utility', 'plugin', 'ledger' ) as $name ) {
	edition_assert( ! lunara_edition_slug_is_reserved( $name ), "a slug can be: {$name}" );
}

// ---------------------------------------------------------------------------
// 6. Requests that never route.
// ---------------------------------------------------------------------------
foreach ( array( 'feed', 'embed', 'robots', 'trackback', 'is_admin', 'ajax', 'customize' ) as $context ) {
	// An administrator with the preview parameter: the strongest request for an edition.
	edition_router_request( array( 'logged_in' => true, 'caps' => array( 'manage_options' ), $context => true ) );
	$_GET = array( lunara_edition_query_arg() => $other );
	do_action( 'template_redirect' );
	edition_assert( 0 === $GLOBALS['edition_test']['no_store'], "no header work for: {$context}" );
	edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active(), "no edition route for: {$context}" );
	edition_assert( ! lunara_edition_is_preview(), "the early step and the router do not start a preview: {$context}" );
	// Other code can call the resolver at any time. Its answer does not bring the preview script.
	lunara_edition();
	ob_start();
	do_action( 'wp_footer' );
	edition_assert( false === strpos( (string) ob_get_clean(), '<script' ), "no preview script for: {$context}" );
}
$exit = 1;
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' rest', $unused, $exit );
edition_assert( 0 === $exit, 'no edition route for a REST request' );

// An edition without both shell files cannot render.
$broken = edition_test_make_dir(
	array(
		'page.php'       => '<?php',
		$ed . 'page.php' => '<?php',
		$ed . 'header.php' => '<?php',
	)
);
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$GLOBALS['edition_test']['theme_dir'] = $broken;
edition_assert( $broken . '/page.php' === apply_filters( 'template_include', $broken . '/page.php' ) && ! lunara_edition_route_active(), 'an edition without a footer file stays classic' );
$GLOBALS['edition_test']['theme_dir'] = $theme;

// ---------------------------------------------------------------------------
// 7. Administrator preview, and the Site Studio preview.
// ---------------------------------------------------------------------------
$arg = lunara_edition_query_arg();

edition_router_request( array( 'logged_in' => true, 'caps' => array( 'manage_options' ) ) );
$_GET = array( $arg => $other );
$GLOBALS['edition_test_order'] = array();
function edition_test_search_exit() {
	$GLOBALS['edition_test_order'][] = 'search:no-store=' . $GLOBALS['edition_test']['no_store'];
}
add_action( 'template_redirect', 'edition_test_search_exit', 0 );
do_action( 'template_redirect' );
edition_assert( array( 'studio:no-store=0', 'search:no-store=1' ) === $GLOBALS['edition_test_order'], 'the preview is marked private after the Studio handler and before a handler that exits at priority 0' );
edition_assert( defined( 'DONOTCACHEPAGE' ), 'a preview response is marked as not cacheable' );
$routed = apply_filters( 'template_include', $theme . '/page.php' );
edition_assert( lunara_edition_route_active() && 'EDITION-PAGE' === edition_router_render( $routed ), 'the administrator preview renders the edition file' );
ob_start();
do_action( 'wp_footer' );
$footer = (string) ob_get_clean();
edition_assert( false !== strpos( $footer, '<script' ) && false !== strpos( $footer, json_encode( $arg ) ) && false !== strpos( $footer, json_encode( $other ) ), 'the preview prints the link script with the parameter and its value' );
remove_action( 'template_redirect', 'edition_test_search_exit', 0 );

// An administrator looks back at classic while the saved switch is on the new edition.
edition_router_request( array( 'logged_in' => true, 'caps' => array( 'manage_options' ), 'mods' => array( 'lunara_edition' => $other ) ) );
$_GET = array( $arg => 'classic' );
do_action( 'template_redirect' );
edition_assert( 1 === $GLOBALS['edition_test']['no_store'], 'the look back at classic is private too' );
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active(), 'the look back renders the classic template' );
ob_start();
do_action( 'wp_footer' );
$footer = (string) ob_get_clean();
edition_assert( false !== strpos( $footer, '<script' ) && false !== strpos( $footer, json_encode( 'classic' ) ), 'the look back keeps its links on classic' );

// Without the Site Studio helper the edition code sends the private headers itself.
$exit = 1;
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' no-studio-helper', $unused, $exit );
edition_assert( 0 === $exit, 'the preview is private when the Site Studio header helper is missing' );

// The same URL for an anonymous visitor: classic, no header, no script.
edition_router_request();
$_GET = array( $arg => $other );
do_action( 'template_redirect' );
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active(), 'the preview URL is classic for an anonymous visitor' );
ob_start();
do_action( 'wp_footer' );
$footer = (string) ob_get_clean();
edition_assert( false === strpos( $footer, '<script' ), 'an anonymous visitor gets no preview script' );
edition_assert( 0 === $GLOBALS['edition_test']['no_store'], 'an anonymous visitor gets no private header from the edition code' );

// A Studio preview renders the saved edition, and ignores the parameter.
edition_router_request( array( 'logged_in' => true, 'caps' => array( 'manage_options' ) ) );
$_GET = array( $arg => $other );
$GLOBALS['lunara_site_studio_preview_context'] = array( 'surface' => 'site-footer' );
do_action( 'template_redirect' );
edition_assert( 0 === $GLOBALS['edition_test']['no_store'], 'the edition code sends no header in a Studio preview' );
edition_assert( $theme . '/page.php' === apply_filters( 'template_include', $theme . '/page.php' ) && ! lunara_edition_route_active(), 'a Studio preview with the switch on classic stays classic' );
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$GLOBALS['lunara_site_studio_preview_context'] = array( 'surface' => 'site-footer' );
apply_filters( 'template_include', $theme . '/page.php' );
edition_assert( lunara_edition_route_active(), 'a Studio preview with the switch on the new edition renders the edition' );

// The admin-bar switch.
class Edition_Test_Admin_Bar {
	public $nodes = array();
	public function add_node( $node ) {
		$this->nodes[] = $node;
	}
}
edition_router_request( array( 'logged_in' => true, 'caps' => array( 'manage_options' ) ) );
$bar = new Edition_Test_Admin_Bar();
do_action( 'admin_bar_menu', $bar );
edition_assert( 1 === count( $bar->nodes ) && false !== strpos( $bar->nodes[0]['href'], $arg . '=' . $other ), 'an administrator on classic gets a link to preview the edition' );
$_GET = array( $arg => $other );
$bar  = new Edition_Test_Admin_Bar();
do_action( 'admin_bar_menu', $bar );
edition_assert( 1 === count( $bar->nodes ) && false === strpos( $bar->nodes[0]['href'], $arg . '=' ), 'an administrator in the preview gets a link back without the parameter' );
foreach ( array( array(), array( 'logged_in' => true, 'caps' => array( 'edit_posts' ) ), array( 'logged_in' => true, 'caps' => array( 'manage_options' ), 'is_admin' => true ) ) as $state ) {
	edition_router_request( $state );
	$bar = new Edition_Test_Admin_Bar();
	do_action( 'admin_bar_menu', $bar );
	edition_assert( array() === $bar->nodes, 'no admin-bar switch for a visitor, an editor or the dashboard' );
}

// ---------------------------------------------------------------------------
// 8. /search/ does not reach template_include.
// ---------------------------------------------------------------------------
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$routed = apply_filters( 'lunara_search_command_template', $theme . '/search.php' );
edition_assert( 'EDITION-SEARCH' === edition_router_render( $routed ), 'the search handler gets the edition search file' );
edition_assert( lunara_edition_route_active() && 'utility' === lunara_edition_route_slug(), 'the search route is an edition route' );
edition_assert( 1 === $GLOBALS['edition_test']['cache_sent'], 'the edition search route sends the cache lifetime header' );
edition_assert( ! edition_test_is_hooked( $drop_rows[0]['hook'], $drop_rows[0]['callback'], $drop_rows[0]['priority'] ), 'the search route detaches the classic design' );

// The real handler in inc/live-search.php asks that filter.
$lines = array();
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' search', $lines, $exit );
edition_assert( 0 === $exit && 'EDITION-SEARCH slug=utility cache-header=1' === implode( "\n", $lines ), 'the real search handler renders the edition search file, with the cache lifetime header' );
$lines = array();
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' search-classic', $lines, $exit );
edition_assert( 0 === $exit && 'CLASSIC-SEARCH' === implode( "\n", $lines ), 'the real search handler renders the classic search file with the switch on classic' );
$lines = array();
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' search-broken', $lines, $exit );
edition_assert( 0 === $exit && 'CLASSIC-SEARCH route=classic no-cache=yes log-lines=1' === implode( "\n", $lines ), 'a broken edition search file gives the classic search page, one log line and no cached copy' );

// The edition has no search file (the state before the search route is built).
$without_search = edition_test_make_dir(
	array(
		'search.php'       => 'CLASSIC-SEARCH',
		$ed . 'header.php' => '<?php',
		$ed . 'footer.php' => '<?php',
	)
);
edition_router_request( array( 'mods' => array( 'lunara_edition' => $other ) ) );
$GLOBALS['edition_test']['theme_dir'] = $without_search;
$before = edition_router_snapshot();
edition_assert( $without_search . '/search.php' === apply_filters( 'lunara_search_command_template', $without_search . '/search.php' ), 'a search route without an edition file keeps the classic search template' );
edition_assert( ! lunara_edition_route_active() && $before === edition_router_snapshot() && 0 === $GLOBALS['edition_test']['cache_sent'], 'the classic search route keeps every hook, and the edition code sends no header for it' );
edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), 'a plugin prints classic on the classic search route' );
$GLOBALS['edition_test']['theme_dir'] = $theme;

// ---------------------------------------------------------------------------
// 9. A classic-only hook that fires before the router.
// ---------------------------------------------------------------------------
$GLOBALS['edition_test_early_fired'] = 0;
function edition_test_early_classic_header() {
	++$GLOBALS['edition_test_early_fired'];
}
$early_row = static function ( $manifest ) {
	$manifest['edition_test_early_classic_header'] = array( 'template_redirect', 0, 'drop', 'is_front_page', 'front-page.php' );
	return $manifest;
};
add_filter( 'lunara_edition_manifest', $early_row );

// Classic: the hook fires.
edition_router_request( array( 'front_page' => true ) );
add_action( 'template_redirect', 'edition_test_early_classic_header', 0 );
do_action( 'template_redirect' );
edition_assert( 1 === $GLOBALS['edition_test_early_fired'], 'the classic Home still fires its early hook' );

// The edition has the Home template: the hook does not fire.
edition_router_request( array( 'front_page' => true, 'mods' => array( 'lunara_edition' => $other ) ) );
add_action( 'template_redirect', 'edition_test_early_classic_header', 0 );
do_action( 'template_redirect' );
edition_assert( 1 === $GLOBALS['edition_test_early_fired'], 'the early hook does not fire when an edition template renders the Home' );

// Another route of the new edition: the conditional tag is false, the hook stays.
edition_router_request( array( 'front_page' => false, 'mods' => array( 'lunara_edition' => $other ) ) );
add_action( 'template_redirect', 'edition_test_early_classic_header', 0 );
do_action( 'template_redirect' );
edition_assert( 2 === $GLOBALS['edition_test_early_fired'], 'the early hook stays on a route that it does not belong to' );

// The edition has no file for that template: the hook stays.
$manifest_without_file = static function ( $manifest ) {
	$manifest['edition_test_early_classic_header'] = array( 'template_redirect', 0, 'drop', 'is_front_page', 'single-review.php' );
	return $manifest;
};
add_filter( 'lunara_edition_manifest', $manifest_without_file, 20 );
edition_router_request( array( 'front_page' => true, 'mods' => array( 'lunara_edition' => $other ) ) );
add_action( 'template_redirect', 'edition_test_early_classic_header', 0 );
do_action( 'template_redirect' );
edition_assert( 3 === $GLOBALS['edition_test_early_fired'], 'the early hook stays when the edition has no file for the template' );
remove_filter( 'lunara_edition_manifest', $manifest_without_file, 20 );
remove_filter( 'lunara_edition_manifest', $early_row );

// ---------------------------------------------------------------------------
// 10. Edition sheets stay direct and render-blocking.
// ---------------------------------------------------------------------------
foreach ( array( 'css_do_concat', 'jetpack_boost_async_style' ) as $filter ) {
	edition_assert( false === apply_filters( $filter, true, 'lunara-edition-base' ), "{$filter}: a theme edition sheet stays direct" );
	edition_assert( false === apply_filters( $filter, true, 'aat-edition-ledger' ), "{$filter}: a plugin edition sheet stays direct" );
	edition_assert( true === apply_filters( $filter, true, 'some-other-sheet' ), "{$filter}: another sheet keeps its decision" );
	edition_assert( false === apply_filters( $filter, false, 'some-other-sheet' ), "{$filter}: another sheet keeps a no as well" );
}

edition_done( 'Edition router' );
