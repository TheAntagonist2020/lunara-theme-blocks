<?php
/**
 * A small WordPress stand-in for the edition tests.
 *
 * It loads the real inc/edition.php over a hook registry that runs callbacks
 * the way WordPress core does, and over a temporary theme folder. Each test
 * sets the request state in $GLOBALS['edition_test'] and reads the result.
 *
 * This file is a helper. The test runner skips files that end in -fixture.php.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$GLOBALS['edition_checks'] = 0;

function edition_assert( $condition, string $message ): void {
	++$GLOBALS['edition_checks'];
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

function edition_done( string $label ): void {
	echo $label . ': ' . $GLOBALS['edition_checks'] . " checks passed.\n";
}

/* ---- Request state ------------------------------------------------------ */

function edition_test_reset_state(): void {
	$GLOBALS['edition_test'] = array(
		'mods'        => array(),
		'logged_in'   => false,
		'caps'        => array(),
		'is_admin'    => false,
		'ajax'        => false,
		'feed'        => false,
		'embed'       => false,
		'robots'      => false,
		'trackback'   => false,
		'customize'   => false,
		'front_page'  => false,
		'singular'    => false,
		'queried'     => null,
		'theme_dir'   => isset( $GLOBALS['edition_test']['theme_dir'] ) ? $GLOBALS['edition_test']['theme_dir'] : '',
		'parent_dir'  => isset( $GLOBALS['edition_test']['parent_dir'] ) ? $GLOBALS['edition_test']['parent_dir'] : '',
		'no_store'    => 0,
		'cache_sent'  => 0,
	);
	// WordPress counts each action in $wp_actions and names the running hooks in $wp_current_filter.
	$GLOBALS['wp_actions']        = array( 'init' => 1 );
	$GLOBALS['wp_current_filter'] = array();
	$_GET                   = array();
	$_SERVER['QUERY_STRING'] = '';
	foreach ( array( 'lunara_edition_route', 'lunara_edition_route_edition', 'lunara_edition_routed', 'lunara_edition_is_preview', 'lunara_edition_detached', 'lunara_edition_detach_done', 'lunara_edition_failed', 'lunara_edition_template', 'lunara_edition_snapshot', 'lunara_edition_loader', 'lunara_edition_parent_descriptor', 'lunara_edition_degraded', 'lunara_edition_reload', 'lunara_edition_shell_done', 'lunara_site_studio_preview_context' ) as $key ) {
		unset( $GLOBALS[ $key ] );
	}
	// A failed loader hooks these three actions for the rest of its request. A new request starts without them.
	foreach ( array( 'get_header', 'get_footer', 'get_sidebar' ) as $hook ) {
		remove_filter( $hook, 'lunara_edition_reload_part', PHP_INT_MAX );
	}
	$GLOBALS['edition_styles']  = new Edition_Test_Dependencies();
	$GLOBALS['edition_scripts'] = new Edition_Test_Dependencies();
}

/* ---- Hooks, with the iteration rules of WP_Hook -------------------------- */

class Edition_Test_Hook {
	public $callbacks = array();
}

function edition_test_callback_id( $callback ): string {
	if ( is_string( $callback ) ) {
		return $callback;
	}
	if ( is_array( $callback ) ) {
		return ( is_object( $callback[0] ) ? spl_object_hash( $callback[0] ) : $callback[0] ) . '::' . $callback[1];
	}

	return spl_object_hash( $callback );
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	global $wp_filter;
	if ( ! isset( $wp_filter[ $hook ] ) ) {
		$wp_filter[ $hook ] = new Edition_Test_Hook();
	}
	$wp_filter[ $hook ]->callbacks[ $priority ][ edition_test_callback_id( $callback ) ] = array(
		'function'      => $callback,
		'accepted_args' => $accepted_args,
	);
	ksort( $wp_filter[ $hook ]->callbacks, SORT_NUMERIC );

	return true;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function remove_filter( $hook, $callback, $priority = 10 ) {
	global $wp_filter;
	$id = edition_test_callback_id( $callback );
	if ( ! isset( $wp_filter[ $hook ]->callbacks[ $priority ][ $id ] ) ) {
		return false;
	}
	unset( $wp_filter[ $hook ]->callbacks[ $priority ][ $id ] );
	if ( ! $wp_filter[ $hook ]->callbacks[ $priority ] ) {
		unset( $wp_filter[ $hook ]->callbacks[ $priority ] );
	}

	return true;
}

function remove_action( $hook, $callback, $priority = 10 ) {
	return remove_filter( $hook, $callback, $priority );
}

function has_filter( $hook, $callback = false ) {
	global $wp_filter;
	if ( empty( $wp_filter[ $hook ]->callbacks ) ) {
		return false;
	}
	if ( false === $callback ) {
		return true;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
		if ( isset( $callbacks[ edition_test_callback_id( $callback ) ] ) ) {
			return $priority;
		}
	}

	return false;
}

function has_action( $hook, $callback = false ) {
	return has_filter( $hook, $callback );
}

/**
 * Core reads the list of priorities live, and reads the callbacks of one
 * priority when it reaches that priority. A callback can remove a later
 * priority. It cannot remove a callback of its own priority.
 *
 * Core names the running hook in $wp_current_filter and removes the name after
 * the last callback. It has no "finally": a callback that throws leaves the
 * name behind. This runner does the same. It keeps the hook object that the
 * run started with, as core does, so a callback can replace $wp_filter.
 */
function edition_test_run_hook( string $hook, array $args, bool $is_filter ) {
	global $wp_filter, $wp_current_filter;
	$value = $is_filter ? $args[0] : null;
	$last  = null;
	if ( ! isset( $wp_filter[ $hook ] ) ) {
		return $value;
	}
	$object              = $wp_filter[ $hook ];
	$wp_current_filter[] = $hook;
	while ( true ) {
		$next = null;
		foreach ( array_keys( $object->callbacks ) as $priority ) {
			if ( null === $last || $priority > $last ) {
				$next = $priority;
				break;
			}
		}
		if ( null === $next ) {
			break;
		}
		$last = $next;
		foreach ( $object->callbacks[ $next ] as $id => $entry ) {
			if ( isset( $GLOBALS['edition_test_seeded'][ $hook ][ $id ] ) ) {
				continue; // A seeded name of a classic callback. Its code does not run here.
			}
			if ( $is_filter ) {
				$args[0] = $value;
			}
			$result = call_user_func_array( $entry['function'], array_slice( $args, 0, (int) $entry['accepted_args'] ) );
			if ( $is_filter ) {
				$value = $result;
			}
		}
	}
	array_pop( $wp_current_filter );

	return $value;
}

function apply_filters( $hook, $value, ...$args ) {
	return edition_test_run_hook( (string) $hook, array_merge( array( $value ), $args ), true );
}

function do_action( $hook, ...$args ) {
	$GLOBALS['wp_actions'][ $hook ] = did_action( $hook ) + 1;
	edition_test_run_hook( (string) $hook, $args ? $args : array( '' ), false );
}

function did_action( $hook ) {
	return isset( $GLOBALS['wp_actions'][ $hook ] ) ? (int) $GLOBALS['wp_actions'][ $hook ] : 0;
}

/** The name of the hook that runs now, as core answers it. */
function current_filter() {
	global $wp_current_filter;

	return is_array( $wp_current_filter ) && $wp_current_filter ? end( $wp_current_filter ) : false;
}

/** The callbacks of one hook as "priority:name" strings, for comparisons. */
function edition_test_hook_names( string $hook ): array {
	global $wp_filter;
	$names = array();
	if ( isset( $wp_filter[ $hook ] ) ) {
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $id => $entry ) {
				$names[] = $priority . ':' . ( is_string( $entry['function'] ) ? $entry['function'] : 'closure' );
			}
		}
	}

	return $names;
}

/* ---- Styles and scripts -------------------------------------------------- */

class Edition_Test_Dependencies {
	public $queue      = array();
	public $registered = array();
	public $done       = array();
	public $data       = array();
}

function wp_styles() {
	return $GLOBALS['edition_styles'];
}

function wp_scripts() {
	return $GLOBALS['edition_scripts'];
}

function edition_test_register( Edition_Test_Dependencies $set, $handle, $src, $deps, $ver ): void {
	if ( false !== $src || ! isset( $set->registered[ $handle ] ) ) {
		// Core keeps the extra data of a handle (inline data, for example) on the item itself.
		$set->registered[ $handle ] = (object) array(
			'handle' => $handle,
			'src'    => $src,
			'deps'   => (array) $deps,
			'ver'    => $ver,
			'extra'  => array(),
		);
	}
	if ( ! in_array( $handle, $set->queue, true ) ) {
		$set->queue[] = $handle;
	}
}

function wp_enqueue_style( $handle, $src = false, $deps = array(), $ver = false ) {
	edition_test_register( wp_styles(), $handle, $src, $deps, $ver );
}

function wp_enqueue_script( $handle, $src = false, $deps = array(), $ver = false, $in_footer = false ) {
	edition_test_register( wp_scripts(), $handle, $src, $deps, $ver );
	wp_scripts()->data[ $handle ]['in_footer'] = (bool) $in_footer;
}

function wp_dequeue_style( $handle ) {
	wp_styles()->queue = array_values( array_diff( wp_styles()->queue, array( $handle ) ) );
}

function wp_dequeue_script( $handle ) {
	wp_scripts()->queue = array_values( array_diff( wp_scripts()->queue, array( $handle ) ) );
}

function wp_style_is( $handle, $status = 'enqueued' ) {
	return in_array( $handle, wp_styles()->queue, true );
}

function wp_script_add_data( $handle, $key, $value ) {
	wp_scripts()->data[ $handle ][ $key ] = $value;
}

/* ---- WordPress functions that inc/edition.php calls ---------------------- */

function get_theme_mod( $name, $default = false ) {
	$mods  = $GLOBALS['edition_test']['mods'];
	$value = array_key_exists( $name, $mods ) ? $mods[ $name ] : $default;

	return apply_filters( 'theme_mod_' . $name, $value );
}

function is_user_logged_in() {
	return (bool) $GLOBALS['edition_test']['logged_in'];
}

function current_user_can( $capability ) {
	return is_user_logged_in() && in_array( $capability, $GLOBALS['edition_test']['caps'], true );
}

function is_admin() {
	return (bool) $GLOBALS['edition_test']['is_admin'];
}

function wp_doing_ajax() {
	return (bool) $GLOBALS['edition_test']['ajax'];
}

function is_feed() {
	return (bool) $GLOBALS['edition_test']['feed'];
}

function is_embed() {
	return (bool) $GLOBALS['edition_test']['embed'];
}

function is_robots() {
	return (bool) $GLOBALS['edition_test']['robots'];
}

function is_trackback() {
	return (bool) $GLOBALS['edition_test']['trackback'];
}

function is_customize_preview() {
	return (bool) $GLOBALS['edition_test']['customize'];
}

function is_front_page() {
	return (bool) $GLOBALS['edition_test']['front_page'];
}

function is_singular() {
	return (bool) $GLOBALS['edition_test']['singular'];
}

function get_queried_object() {
	return $GLOBALS['edition_test']['queried'];
}

function get_stylesheet_directory() {
	return $GLOBALS['edition_test']['theme_dir'];
}

function get_template_directory() {
	return '' !== $GLOBALS['edition_test']['parent_dir'] ? $GLOBALS['edition_test']['parent_dir'] : $GLOBALS['edition_test']['theme_dir'];
}

function get_stylesheet_directory_uri() {
	return 'https://example.test/wp-content/themes/child';
}

function get_template_directory_uri() {
	return 'https://example.test/wp-content/themes/parent';
}

function trailingslashit( $value ) {
	return rtrim( (string) $value, '/\\' ) . '/';
}

function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function sanitize_html_class( $class ) {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $class );
}

function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function wp_json_encode( $value, $flags = 0 ) {
	return json_encode( $value, $flags );
}

/** Core removes the characters that a URL cannot hold, then encodes "&" and "'" for HTML. */
function esc_url( $url ) {
	$url = (string) preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\x80-\xff]|i', '', (string) $url );

	return str_replace( array( '&', "'" ), array( '&#038;', '&#039;' ), $url );
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function add_query_arg( $key, $value ) {
	return '/current/?' . $key . '=' . $value;
}

function remove_query_arg( $key ) {
	return '/current/';
}

function nocache_headers() {
	++$GLOBALS['edition_test']['no_store'];
}

/*
 * Theme functions that inc/edition.php calls. A test that loads the real theme
 * files defines EDITION_TEST_REAL_THEME first, and gets the real ones.
 */
if ( ! defined( 'EDITION_TEST_REAL_THEME' ) ) {
	if ( ! defined( 'EDITION_TEST_WITHOUT_STUDIO_HELPER' ) ) {
		/** The real one lives in inc/site-studio-adapters.php. */
		function lunara_site_studio_send_private_no_store() {
			++$GLOBALS['edition_test']['no_store'];
		}
	}

	/** The real one lives in inc/site-studio-preview.php. It knows the preview query keys. */
	function lunara_site_studio_preview_key_shape( $query ) {
		return false !== strpos( (string) $query, 'lunara_site_studio_preview=' );
	}

	/** The real one lives in inc/frontend.php. */
	function lunara_public_page_cache_lifetime_header() {
		++$GLOBALS['edition_test']['cache_sent'];
	}

	/** The real ones live in inc/setup.php. */
	function lunara_resolve_theme_asset( $preferred, $fallbacks = array() ) {
		$relative = ltrim( (string) $preferred, '/' );
		$path     = trailingslashit( get_stylesheet_directory() ) . $relative;
		if ( file_exists( $path ) ) {
			return array(
				'path' => $path,
				'uri'  => trailingslashit( get_stylesheet_directory_uri() ) . $relative,
			);
		}

		return array(
			'path' => '',
			'uri'  => '',
		);
	}

	function lunara_theme_asset_version( $path ) {
		return $path && file_exists( $path ) ? (string) filemtime( $path ) : '0';
	}
}

/* ---- A temporary theme ---------------------------------------------------- */

/**
 * Write a temporary folder from a map of relative path => contents.
 * The folder goes away when the test ends.
 */
function edition_test_make_dir( array $files ): string {
	$root = rtrim( sys_get_temp_dir(), '/\\' ) . '/lunara-edition-test-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
	foreach ( $files as $relative => $contents ) {
		$path = $root . '/' . $relative;
		if ( ! is_dir( dirname( $path ) ) ) {
			mkdir( dirname( $path ), 0777, true );
		}
		file_put_contents( $path, $contents );
	}
	if ( ! is_dir( $root ) ) {
		mkdir( $root, 0777, true );
	}
	register_shutdown_function(
		static function () use ( $root ) {
			$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
			foreach ( $items as $item ) {
				$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
			}
			rmdir( $root );
		}
	);

	return realpath( $root );
}

/**
 * Load the real edition code. The theme registers one step at
 * after_setup_theme: a test that needs it fires that action.
 */
function edition_test_load(): void {
	require_once dirname( __DIR__ ) . '/inc/edition.php';
}

/**
 * Hook every manifest callback that is not hooked now, as the theme files do.
 *
 * A seeded callback is a name only. The hook runner never calls it. A callback
 * of a test (edition_test_*) is not seeded: the test hooks it for real.
 */
function edition_test_seed_manifest_hooks(): void {
	foreach ( lunara_edition_manifest_rows() as $row ) {
		if ( 0 === strpos( $row['callback'], 'edition_test_' ) || false !== has_filter( $row['hook'], $row['callback'] ) ) {
			continue;
		}
		add_filter( $row['hook'], $row['callback'], $row['priority'] );
		$GLOBALS['edition_test_seeded'][ $row['hook'] ][ $row['callback'] ] = true;
	}
}

/**
 * The hooks that hold the reload action of a failed loader, in name order.
 *
 * A failed loader adds lunara_edition_reload_part() to get_header, get_footer
 * and get_sidebar. It is the one difference between the hooks of that request
 * and the hooks of a classic request.
 */
function edition_test_reload_hooks(): array {
	global $wp_filter;
	$hooks = array();
	foreach ( (array) $wp_filter as $hook => $object ) {
		foreach ( $object->callbacks as $callbacks ) {
			foreach ( $callbacks as $entry ) {
				if ( 'lunara_edition_reload_part' === $entry['function'] ) {
					$hooks[] = (string) $hook;
				}
			}
		}
	}
	sort( $hooks );

	return $hooks;
}

/** True when the callback is hooked at that priority. */
function edition_test_is_hooked( string $hook, $callback, int $priority ): bool {
	global $wp_filter;

	return isset( $wp_filter[ $hook ]->callbacks[ $priority ][ edition_test_callback_id( $callback ) ] );
}

edition_test_reset_state();
