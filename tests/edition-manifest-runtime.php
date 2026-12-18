<?php
/**
 * Completeness contract for the edition detach manifest (inc/edition.php).
 *
 * An edition route removes the classic presentation through one manifest. A
 * classic callback without a row would keep printing on an edition page. This
 * test loads the real theme files over stubs and compares the hooks that they
 * register with the manifest:
 *
 * - every callback that the theme hooks on wp_head, wp_footer, wp_body_open,
 *   wp_enqueue_scripts, body_class, template_redirect, wp_print_styles,
 *   wp_print_scripts or wp_print_footer_scripts has a row with the same hook
 *   and priority;
 * - every callback name that the theme source hooks there has a row, also when
 *   the hook is added inside a function or behind a condition;
 * - every row names a callback that is really hooked there;
 * - every decision is "keep" or "drop";
 * - a "drop" before the router names the route that it belongs to;
 * - the detach step removes exactly the "drop" rows, and the fail-open puts
 *   every callback back in its place;
 * - after the detach step the real enqueue callbacks queue only edition
 *   stylesheets;
 * - the decisions that a house rule fixes are as the rule says.
 *
 * To fix a failure: add a row for the new callback to lunara_edition_manifest()
 * and decide "keep" or "drop".
 *
 * Run: php tests/edition-manifest-runtime.php
 */

declare( strict_types=1 );

// This test sends the error log to a file. An uncaught error still shows on the screen.
ini_set( 'display_errors', 'stderr' );

define( 'EDITION_TEST_REAL_THEME', true );
require __DIR__ . '/edition-fixture.php';

$theme = dirname( __DIR__ );
$GLOBALS['edition_test']['theme_dir'] = $theme;

/*
 * The theme files call many WordPress functions. Only a few run while the
 * files load. Every function that the theme calls, and that neither PHP, this
 * test nor the theme defines, gets an empty stand-in.
 */
$theme_files = array_merge(
	array( $theme . '/functions.php', $theme . '/functions-loader.php' ),
	glob( $theme . '/inc/*.php' ),
	glob( $theme . '/inc/*/*.php' )
);
$called  = array();
$defined = array();
foreach ( $theme_files as $file ) {
	$tokens = token_get_all( (string) file_get_contents( $file ) );
	$count  = count( $tokens );
	for ( $i = 0; $i < $count; $i++ ) {
		if ( ! is_array( $tokens[ $i ] ) ) {
			continue;
		}
		if ( T_FUNCTION === $tokens[ $i ][0] ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$next = $tokens[ $j ];
				if ( ( is_array( $next ) && T_WHITESPACE === $next[0] ) || '&' === $next || ( is_array( $next ) && '&' === $next[1] ) ) {
					continue;
				}
				if ( is_array( $next ) && T_STRING === $next[0] ) {
					$defined[ strtolower( $next[1] ) ] = true;
				}
				break;
			}
			continue;
		}
		if ( T_STRING !== $tokens[ $i ][0] && T_NAME_FULLY_QUALIFIED !== $tokens[ $i ][0] ) {
			continue;
		}
		$after = $i + 1;
		while ( $after < $count && is_array( $tokens[ $after ] ) && T_WHITESPACE === $tokens[ $after ][0] ) {
			++$after;
		}
		if ( $after >= $count || '(' !== $tokens[ $after ] ) {
			continue;
		}
		$before = $i - 1;
		while ( $before >= 0 && is_array( $tokens[ $before ] ) && T_WHITESPACE === $tokens[ $before ][0] ) {
			--$before;
		}
		if ( $before >= 0 && is_array( $tokens[ $before ] ) && in_array( $tokens[ $before ][0], array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW ), true ) ) {
			continue;
		}
		$called[ strtolower( ltrim( $tokens[ $i ][1], '\\' ) ) ] = true;
	}
}
foreach ( array_keys( $called ) as $name ) {
	if ( isset( $defined[ $name ] ) || function_exists( $name ) || 1 !== preg_match( '/^[a-z_][a-z0-9_]*$/', $name ) ) {
		continue;
	}
	eval( 'function ' . $name . '( ...$arguments ) { return null; }' );
}

// Load the theme the way WordPress does: the entry file requires the loader, the loader requires inc/.
require $theme . '/functions.php';
edition_assert( function_exists( 'lunara_edition_manifest' ) && function_exists( 'lunara_edition_shell' ), 'the theme loader loads inc/edition.php' );
edition_assert( function_exists( 'lunara_enqueue_styles' ) && function_exists( 'lunara_render_header_command' ), 'the real theme files are loaded' );

// The theme registers this step at after_setup_theme, after every file loaded.
lunara_edition_register_early();

$hooks = array( 'wp_head', 'wp_footer', 'wp_body_open', 'wp_enqueue_scripts', 'body_class', 'template_redirect', 'wp_print_styles', 'wp_print_scripts', 'wp_print_footer_scripts' );

// What the theme really hooks.
$registered = array();
$anonymous  = array();
foreach ( $hooks as $hook ) {
	if ( ! isset( $GLOBALS['wp_filter'][ $hook ] ) ) {
		continue;
	}
	foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $entry ) {
			if ( is_string( $entry['function'] ) ) {
				$registered[] = $hook . ' ' . $priority . ' ' . $entry['function'];
			} else {
				$anonymous[] = $hook . ' ' . $priority;
			}
		}
	}
}
edition_assert( count( $registered ) > 40, 'the real hooks were collected' );
edition_assert( array() === $anonymous, 'the theme hooks only named callbacks here, so the manifest can decide each one. Anonymous: ' . implode( ', ', $anonymous ) );

// What the manifest says.
$manifest = lunara_edition_manifest();
$rows     = lunara_edition_manifest_rows();
$listed   = array();
foreach ( $rows as $row ) {
	edition_assert( in_array( $row['hook'], $hooks, true ), "the row is on a hook that this contract covers: {$row['callback']} on {$row['hook']}" );
	$listed[] = $row['hook'] . ' ' . $row['priority'] . ' ' . $row['callback'];
}
edition_assert( count( $listed ) === count( array_unique( $listed ) ), 'no callback has two rows for one hook and priority' );

$without_row = array_values( array_diff( $registered, $listed ) );
edition_assert( array() === $without_row, "every hooked callback has a manifest row (hook priority callback). Missing:\n  " . implode( "\n  ", $without_row ) );

$stale = array_values( array_diff( $listed, $registered ) );
edition_assert( array() === $stale, "every manifest row names a callback that is hooked there (hook priority callback). Stale:\n  " . implode( "\n  ", $stale ) );

/*
 * The comparison above sees a hook only when its add_action() ran while the
 * files loaded. A hook that is added inside a function, or only when a plugin
 * constant exists, did not run here. So the source is read as well: every
 * add_action() or add_filter() call that names one of the hooks and a callback
 * as plain strings needs a row for that callback on that hook.
 */
$in_source = array();
$scanned   = 0;
foreach ( $theme_files as $file ) {
	$tokens = array_values(
		array_filter(
			token_get_all( (string) file_get_contents( $file ) ),
			static function ( $token ) {
				return ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true );
			}
		)
	);
	$count  = count( $tokens );
	for ( $i = 0; $i + 4 < $count; $i++ ) {
		if ( ! is_array( $tokens[ $i ] ) || T_STRING !== $tokens[ $i ][0] || ! in_array( strtolower( $tokens[ $i ][1] ), array( 'add_action', 'add_filter' ), true ) || '(' !== $tokens[ $i + 1 ] ) {
			continue;
		}
		if ( ! is_array( $tokens[ $i + 2 ] ) || T_CONSTANT_ENCAPSED_STRING !== $tokens[ $i + 2 ][0] || ',' !== $tokens[ $i + 3 ] ) {
			continue;
		}
		$hook = trim( $tokens[ $i + 2 ][1], '\'"' );
		if ( ! in_array( $hook, $hooks, true ) ) {
			continue;
		}
		++$scanned;
		if ( is_array( $tokens[ $i + 4 ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $i + 4 ][0] ) {
			$in_source[ $hook . ' ' . trim( $tokens[ $i + 4 ][1], '\'"' ) ] = basename( $file );
		}
	}
}
edition_assert( $scanned > 40 && count( $in_source ) > 40, 'the hook calls in the theme source were collected' );
$listed_names = array();
foreach ( $rows as $row ) {
	$listed_names[ $row['hook'] . ' ' . $row['callback'] ] = true;
}
// Site Studio adds this hook inside a private preview only. It queues the preview bridge script.
$only_in_private_preview = array( 'wp_enqueue_scripts lunara_site_studio_enqueue_preview_bridge' => true );
$source_without_row      = array();
foreach ( $in_source as $key => $file ) {
	if ( ! isset( $listed_names[ $key ] ) && ! isset( $only_in_private_preview[ $key ] ) ) {
		$source_without_row[] = $key . ' (' . $file . ')';
	}
}
edition_assert( array() === $source_without_row, "every callback that the theme source hooks has a manifest row (hook callback). Missing:\n  " . implode( "\n  ", $source_without_row ) );
foreach ( array_keys( $only_in_private_preview ) as $key ) {
	edition_assert( isset( $in_source[ $key ] ), "the exception is still in the theme source: {$key}" );
}

// Every decision is one of the two words.
foreach ( $manifest as $callback => $entry ) {
	foreach ( ( isset( $entry[0] ) && is_array( $entry[0] ) ) ? $entry : array( $entry ) as $row ) {
		edition_assert( isset( $row[2] ) && in_array( $row[2], array( 'keep', 'drop' ), true ), "the decision is keep or drop: {$callback}" );
	}
}

// The edition code never drops its own callbacks.
foreach ( $rows as $row ) {
	if ( 0 === strpos( $row['callback'], 'lunara_edition_' ) ) {
		edition_assert( 'keep' === $row['decision'], "the edition keeps its own callback: {$row['callback']}" );
	}
}

// A drop on template_redirect runs before the router. It must name its route.
foreach ( $rows as $row ) {
	if ( 'template_redirect' !== $row['hook'] || 'drop' !== $row['decision'] ) {
		continue;
	}
	edition_assert( '' !== $row['when'] && 1 === preg_match( '/^is_[a-z_]+$/', $row['when'] ), "an early drop names a conditional tag: {$row['callback']}" );
	edition_assert( '' !== $row['template'] && is_file( $theme . '/' . $row['template'] ), "an early drop names a root template: {$row['callback']}" );
	edition_assert( isset( lunara_edition_route_table()[ $row['template'] ] ), "the template of an early drop is in the route table: {$row['callback']}" );
}

// The detach step on the real hooks: exactly the drop rows go.
function edition_manifest_snapshot( array $hooks ): array {
	$out = array();
	foreach ( $hooks as $hook ) {
		if ( ! isset( $GLOBALS['wp_filter'][ $hook ] ) ) {
			continue;
		}
		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $entry ) {
				$out[] = $hook . ' ' . $priority . ' ' . ( is_string( $entry['function'] ) ? $entry['function'] : 'closure' ) . ' args=' . $entry['accepted_args'];
			}
		}
	}

	return $out;
}

$log = (string) tempnam( sys_get_temp_dir(), 'lunara-edition-log' );
ini_set( 'error_log', $log );
register_shutdown_function(
	static function () use ( $log ) {
		if ( is_file( $log ) ) {
			unlink( $log );
		}
	}
);

$before = edition_manifest_snapshot( $hooks );
$GLOBALS['lunara_edition_route']         = 'utility';
$GLOBALS['lunara_edition_route_edition'] = lunara_edition_names()[1];
lunara_edition_detach_classic();

$after = array();
foreach ( edition_manifest_snapshot( $hooks ) as $line ) {
	$after[] = preg_replace( '/ args=\d+$/', '', $line );
}
$expected_gone = array();
$expected_kept = array();
foreach ( $rows as $row ) {
	$line = $row['hook'] . ' ' . $row['priority'] . ' ' . $row['callback'];
	if ( 'drop' === $row['decision'] ) {
		$expected_gone[] = $line;
	} else {
		$expected_kept[] = $line;
	}
}
edition_assert( array() === array_intersect( $expected_gone, $after ), 'the detach step removes every drop row' );
edition_assert( array() === array_diff( $expected_kept, $after ), 'the detach step leaves every keep row' );
edition_assert( count( $after ) === count( $expected_kept ), 'the detach step removes nothing else' );

// The kept enqueue callbacks run for real. No core, plugin or parent theme is loaded here,
// so every stylesheet in the queue comes from the theme. Only edition sheets may be there.
try {
	do_action( 'wp_enqueue_scripts' );
	do_action( 'wp_print_styles' );
} catch ( Throwable $thrown ) {
	edition_assert( false, 'the kept enqueue callbacks run on an edition route: ' . $thrown->getMessage() );
}
$classic_sheets = array_values(
	array_filter(
		wp_styles()->queue,
		static function ( $handle ) {
			return 0 !== strpos( (string) $handle, 'lunara-edition-' );
		}
	)
);
edition_assert( array() === $classic_sheets, 'an edition route queues no classic theme stylesheet. Queued: ' . implode( ', ', $classic_sheets ) );
edition_assert( ! is_file( $theme . '/assets/css/lunara-edition-base.css' ) || in_array( 'lunara-edition-base', wp_styles()->queue, true ), 'the base sheet of the edition is queued when its file exists' );

// Decisions that a house rule fixes. Each line names the rule.
$must = array(
	'keep' => array(
		'lunara_output_build_stamp'                 => 'release checks read the build stamp on every page',
		'lunara_public_page_cache_lifetime_header'  => 'every public route sends the same cache lifetime',
		'lunara_output_review_seo_meta'             => 'a redesign keeps the search engine data',
		'lunara_entity_output_schema'               => 'a redesign keeps the search engine data',
		'lunara_design_tokens_output_css'           => 'Site Studio colours and fonts reach every edition',
		'lunara_live_search_enqueue'                => 'live search works on every route',
		'lunara_live_search_render_overlay'         => 'live search works on every route',
		'lunara_site_studio_handle_private_preview' => 'Site Studio previews keep working',
		'lunara_search_command_template_redirect'   => '/search/ answers in every edition',
	),
	'drop' => array(
		'lunara_render_header_command' => 'one site header on an edition page',
		'lunara_render_custom_footer'  => 'one site footer on an edition page',
		'lunara_render_offcanvas_nav'  => 'one navigation shell on an edition page',
		'lunara_enqueue_styles'        => 'the classic root stylesheet does not load on an edition page',
		'lunara_enqueue_shell_styles'  => 'the classic shell stylesheet does not load on an edition page',
	),
);
foreach ( $rows as $row ) {
	foreach ( $must as $decision => $names ) {
		if ( isset( $names[ $row['callback'] ] ) ) {
			edition_assert( $decision === $row['decision'], "{$row['callback']} must {$decision}: {$names[ $row['callback'] ]}" );
			unset( $must[ $decision ][ $row['callback'] ] );
		}
	}
}
edition_assert( array() === $must['keep'] && array() === $must['drop'], 'every fixed decision names a callback of the manifest' );

// The fail-open puts every callback back: same hook, priority, arguments and order.
lunara_edition_fail_open( 'manifest test' );
edition_assert( $before === edition_manifest_snapshot( $hooks ), 'the fail-open restores every callback in its place' );
edition_assert( ! lunara_edition_route_active(), 'the fail-open clears the route flag' );
edition_assert( false !== strpos( (string) file_get_contents( $log ), 'manifest test' ), 'the fail-open writes its reason to the error log' );

edition_done( 'Edition manifest' );
