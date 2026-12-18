<?php
/**
 * Behavior contract: the edition code does not change the classic page.
 *
 * The classic header.php and footer.php each start with one guard line. This
 * test renders one request in separate processes, the way WordPress does: the
 * template filters run, the result is included, and the template calls
 * get_header() and get_footer(), which load the two real files. It compares
 * the output byte for byte:
 *
 * - "absent": inc/edition.php is not loaded at all. This is the theme of
 *   yesterday, and it proves that the guard works without the function.
 * - "classic": the edition code is loaded and the switch is on classic.
 * - "unrouted": the switch is on the new edition, and the route has no
 *   edition file, so the router kept the request classic.
 * - Four failures of an edition route before the page body runs. The edition
 *   template throws before its header. The edition header throws before or
 *   after wp_head(). The edition header throws under a plugin template.
 *
 * Each of these modes must print the same classic page: the same stylesheets
 * and scripts in the same order, each inline block once, and no edition
 * markup.
 *
 * - Two failures after the edition header printed. The edition template
 *   throws in its body. The edition footer throws inside wp_footer(). The
 *   body of a page runs one time only, so these pages stay edition pages. The
 *   test proves that the body ran once and that the document is whole.
 *
 * Run: php tests/edition-classic-untouched-runtime.php
 */

declare( strict_types=1 );

ini_set( 'display_errors', 'stderr' );

require __DIR__ . '/edition-shell-fixture.php';

$mode = isset( $argv[1] ) ? (string) $argv[1] : '';

// Classic presentation, as the theme files, the parent theme, core and a plugin hook it.
function edition_test_classic_enqueue() {
	wp_enqueue_style( 'classic-style', get_stylesheet_directory_uri() . '/assets/css/classic.css' );
	wp_enqueue_script( 'classic-script', get_stylesheet_directory_uri() . '/assets/js/classic.js' );
}
/**
 * The parent theme, as Blocksy works. Its manager enqueues the stylesheets and
 * scripts one time in a request, and keeps a private mark of that. The parent
 * theme loads after the child theme, so its callback of the same priority runs
 * second.
 */
class Edition_Test_Parent_Manager {
	public $dynamic_styles_descriptor = null;

	private $scripts_enqueued = null;

	public function enqueue_scripts() {
		if ( $this->scripts_enqueued ) {
			return;
		}
		$this->scripts_enqueued = true;

		wp_enqueue_style( 'parent-main', get_template_directory_uri() . '/static/bundle/main.min.css' );
		wp_enqueue_script( 'parent-script', get_template_directory_uri() . '/static/bundle/main.js' );
	}
}

function blocksy_manager() {
	static $manager = null;
	if ( null === $manager ) {
		$manager = new Edition_Test_Parent_Manager();
	}

	return $manager;
}
/**
 * A kept callback. Its script is registered before the page starts. Each run
 * adds one line of data to the script, as wp_localize_script() does.
 */
function edition_test_kept_enqueue() {
	wp_localize_script( 'kept-script', 'KEPT_CONFIG', array( 'endpoint' => '/search' ) );
}
function edition_test_classic_head_css() {
	echo '<style id="classic-inline">body{color:gold}</style>' . "\n";
}
/** A kept callback. It also prints how many times WordPress says the head ran. */
function edition_test_classic_head_tokens() {
	echo '<style id="classic-kept-tokens" data-head-runs="' . (int) did_action( 'wp_head' ) . '">:root{--token:1}</style>' . "\n";
}
/** Core prints the oEmbed links once, and removes its own hook. */
function edition_test_core_once_links() {
	echo '<link rel="alternate" id="core-once-link" href="https://example.test/oembed">' . "\n";
	remove_action( 'wp_head', 'edition_test_core_once_links', 10 );
}
function edition_test_classic_header() {
	echo '<header class="classic-header">Classic header</header>' . "\n";
}
function edition_test_classic_footer() {
	echo '<footer class="classic-footer">Classic footer</footer>' . "\n";
}
function edition_test_classic_body_class( $classes ) {
	$classes[] = 'classic-takeover';
	return $classes;
}

if ( '' !== $mode ) {
	$edition_dir = 'edition-2027/';
	// Each run of a template body adds one to this count. The body of a page must run one time.
	$GLOBALS['edition_test_body_runs'] = 0;
	$body        = '<?php get_header(); while ( have_posts() ) { the_post(); ++$GLOBALS["edition_test_body_runs"]; echo "\n<!-- the template body -->\n"; } get_footer();';
	$parent      = edition_test_make_dir(
		array(
			'hooks.php' => '<?php add_action( "wp_body_open", function () { echo "<a class=\"parent-skip\" href=\"#main\">Skip</a>\n"; }, 50 ); add_action( "wp_footer", function () { echo "<div class=\"parent-canvas-end\"></div>\n"; }, 10 );',
		)
	);
	// A plugin template prints the same body as the theme template.
	$plugin      = edition_test_make_dir( array( 'templates/ledger.php' => $body ) );

	if ( 'absent' !== $mode ) {
		edition_test_load();
		do_action( 'after_setup_theme' );
		$edition_dir = 'edition-' . lunara_edition_names()[1] . '/';
		// The manifest decides the classic callbacks of this test: two kept, the others dropped.
		add_filter(
			'lunara_edition_manifest',
			static function ( $manifest ) {
				return array(
					'edition_test_classic_enqueue'     => array( 'wp_enqueue_scripts', 10, 'drop' ),
					'edition_test_kept_enqueue'        => array( 'wp_enqueue_scripts', 20, 'keep' ),
					'edition_test_classic_head_css'    => array( 'wp_head', 44, 'drop' ),
					'edition_test_classic_head_tokens' => array( 'wp_head', 44, 'keep' ),
					'edition_test_classic_header'      => array( 'wp_body_open', 5, 'drop' ),
					'edition_test_classic_footer'      => array( 'wp_footer', 1, 'drop' ),
					'edition_test_classic_body_class'  => array( 'body_class', 10, 'drop' ),
				) + $manifest;
			}
		);
	}

	// A healthy edition shell that fires every hook of a page.
	$good_header = '<?php echo "<!doctype html><html><head>EDITION-HEADER"; wp_head(); echo "</head><body "; body_class(); echo ">"; wp_body_open(); echo "<main id=\"main\">";';
	$good_footer = '<?php echo "</main>EDITION-FOOTER"; wp_footer(); echo "</body></html>";';
	$throw       = 'throw new RuntimeException( "broken on purpose" );';
	$files       = array(
		// Classic templates. The second one has no edition file.
		'page.php'                              => $body,
		'single-review.php'                     => $body,
		// The edition: a shell, one template and its assets.
		$edition_dir . 'header.php'             => $good_header,
		$edition_dir . 'footer.php'             => $good_footer,
		$edition_dir . 'page.php'               => '<?php get_header(); while ( have_posts() ) { the_post(); ++$GLOBALS["edition_test_body_runs"]; echo "EDITION-BODY"; } get_footer();',
		'assets/css/lunara-edition-base.css'    => 'body{}',
		'assets/css/lunara-edition-utility.css' => 'body{}',
		'assets/css/lunara-edition-plugin.css'  => 'body{}',
		'assets/js/lunara-edition.js'           => '',
	);
	$broken = array(
		'template-early' => array( $edition_dir . 'page.php' => '<?php echo "EDITION-BODY"; ' . $throw ),
		'template-late'  => array( $edition_dir . 'page.php' => '<?php get_header(); while ( have_posts() ) { the_post(); ++$GLOBALS["edition_test_body_runs"]; echo "EDITION-BODY"; } ' . $throw ),
		'header-early'   => array( $edition_dir . 'header.php' => '<?php echo "EDITION-HEADER"; ' . $throw ),
		'header-late'    => array( $edition_dir . 'header.php' => $good_header . ' ' . $throw ),
		'footer-late'    => array( $edition_dir . 'footer.php' => '<?php add_action( "wp_footer", function () { ' . $throw . ' }, 500 ); echo "</main>EDITION-FOOTER"; wp_footer();' ),
		'plugin-header'  => array( $edition_dir . 'header.php' => $good_header . ' ' . $throw ),
	);
	$is_failure = isset( $broken[ $mode ] );
	$theme_dir  = edition_test_make_dir( $is_failure ? array_merge( $files, $broken[ $mode ] ) : $files );

	$GLOBALS['edition_test']['theme_dir']  = $theme_dir;
	$GLOBALS['edition_test']['parent_dir'] = $parent;

	$log = (string) tempnam( sys_get_temp_dir(), 'lunara-edition-log' );
	ini_set( 'error_log', $log );
	register_shutdown_function(
		static function () use ( $log ) {
			if ( is_file( $log ) ) {
				unlink( $log );
			}
		}
	);

	// The child theme hooks first, then the parent theme.
	add_action( 'wp_enqueue_scripts', 'edition_test_classic_enqueue', 10 );
	add_action( 'wp_enqueue_scripts', array( blocksy_manager(), 'enqueue_scripts' ), 10 );
	add_action( 'wp_enqueue_scripts', 'edition_test_kept_enqueue', 20 );
	add_action( 'wp_head', 'edition_test_core_once_links', 10 );
	add_action( 'wp_head', 'edition_test_classic_head_css', 44 );
	add_action( 'wp_head', 'edition_test_classic_head_tokens', 44 );
	add_action( 'wp_body_open', 'edition_test_classic_header', 5 );
	add_action( 'wp_footer', 'edition_test_classic_footer', 1 );
	add_filter( 'body_class', 'edition_test_classic_body_class', 10 );
	require $parent . '/hooks.php';
	// These are queued before the page starts.
	wp_enqueue_style( 'plugin-sheet', 'https://example.test/wp-content/plugins/a-plugin/style.css' );
	wp_enqueue_script( 'plugin-script', 'https://example.test/wp-content/plugins/a-plugin/script.js' );
	wp_enqueue_script( 'kept-script', get_stylesheet_directory_uri() . '/assets/js/kept.js' );

	$request = $theme_dir . '/page.php';
	if ( 'unrouted' === $mode || $is_failure ) {
		$GLOBALS['edition_test']['mods']['lunara_edition'] = lunara_edition_names()[1];
	}
	if ( 'unrouted' === $mode ) {
		$request = $theme_dir . '/single-review.php';
	}
	if ( 'plugin-header' === $mode ) {
		$request = $plugin . '/templates/ledger.php';
		add_filter(
			'lunara_edition_plugin_template',
			static function () {
				return true;
			}
		);
	}

	do_action( 'template_redirect' );
	$template = apply_filters( 'template_include', $request );
	$routed   = function_exists( 'lunara_edition_route_active' ) && lunara_edition_route_active();

	// WordPress includes the template that the filters returned.
	ob_start();
	include $template;
	$html = (string) ob_get_clean();

	echo json_encode(
		array(
			'html'         => $html,
			'edition_code' => function_exists( 'lunara_edition_shell' ),
			'was_routed'   => $routed,
			'route_active' => function_exists( 'lunara_edition_route_active' ) && lunara_edition_route_active(),
			'wp_head_runs' => $GLOBALS['edition_shell']['wp_head'],
			'body_runs'    => $GLOBALS['edition_test_body_runs'],
			'wp_footer_runs' => $GLOBALS['edition_shell']['wp_footer'],
			'log'          => implode( "\n", file( $log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) ),
			'log_lines'    => count( file( $log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) ),
			'no_cache'     => defined( 'DONOTCACHEPAGE' ),
			'buffers'      => ob_get_level(),
		)
	);
	exit( 0 );
}

/** Render one mode in a process of its own. */
function edition_untouched_render( string $mode ): array {
	$lines = array();
	$exit  = 1;
	exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . escapeshellarg( $mode ), $lines, $exit );
	$result = json_decode( implode( "\n", $lines ), true );
	edition_assert( 0 === $exit && is_array( $result ) && isset( $result['html'] ), "the mode renders: {$mode}" );

	return $result;
}

/** The wp_head stand-in prints how many times it ran. That number is not part of the page. */
function edition_untouched_normal( string $html ): string {
	return (string) preg_replace( '/(<meta name="edition-test-wp-head" content=")\d+(">)/', '$1N$2', $html );
}

$absent = edition_untouched_render( 'absent' );
edition_assert( false === $absent['edition_code'], 'the baseline render runs without the edition code' );
$html = $absent['html'];
edition_assert( 0 === stripos( ltrim( $html ), '<!doctype html>' ) && 1 === preg_match( '#</body>\s*</html>\s*$#', $html ), 'the classic page is a whole document' );
edition_assert( 1 === substr_count( $html, '<main ' ) && 1 === substr_count( $html, '</main>' ) && false !== strpos( $html, 'id="main-container"' ), 'the classic page has its container and one main landmark' );
foreach ( array( 'classic-header', 'classic-footer', 'classic-inline', 'classic-kept-tokens', 'classic-takeover', 'parent-skip', 'parent-canvas-end', 'id="parent-main-css"', 'id="classic-style-css"', 'id="classic-script-js"', 'id="parent-script-js"', 'id="plugin-sheet-css"', 'id="plugin-script-js"', 'id="kept-script-js"', 'var KEPT_CONFIG', 'id="core-once-link"', '<!-- the template body -->' ) as $needle ) {
	edition_assert( 1 === substr_count( $html, $needle ), "the classic page prints once: {$needle}" );
}
edition_assert( strpos( $html, 'id="classic-style-css"' ) < strpos( $html, 'id="parent-main-css"' ), 'the child theme stylesheet comes before the parent theme stylesheet' );
edition_assert( false === strpos( $html, 'lunara-edition' ) && false === strpos( $html, 'EDITION-' ), 'the classic page has no edition markup' );

$classic = edition_untouched_render( 'classic' );
edition_assert( true === $classic['edition_code'] && false === $classic['was_routed'] && false === $classic['route_active'], 'the classic render runs with the edition code loaded and no edition route' );
edition_assert( $absent['html'] === $classic['html'], 'with the switch on classic the page is byte-identical to the page without the edition code' );
edition_assert( 0 === $classic['log_lines'] && false === $classic['no_cache'], 'with the switch on classic nothing is logged, and the page stays cacheable' );

$unrouted = edition_untouched_render( 'unrouted' );
edition_assert( true === $unrouted['edition_code'] && false === $unrouted['was_routed'] && false === $unrouted['route_active'], 'a route without an edition file is not an edition route' );
edition_assert( $absent['html'] === $unrouted['html'], 'a route without an edition file prints the same classic page with the switch on the new edition' );
edition_assert( 0 === $unrouted['log_lines'] && false === $unrouted['no_cache'], 'a route without an edition file logs nothing and stays cacheable' );

// A failure before the page body runs: the visitor gets the classic page.
$failures = array(
	'template-early' => array( 'the edition template throws before its header', 1 ),
	'header-early'   => array( 'the edition header throws before wp_head', 1 ),
	'header-late'    => array( 'the edition header throws after wp_head', 2 ),
	'plugin-header'  => array( 'the edition header throws under a plugin template', 2 ),
);
foreach ( $failures as $mode => $case ) {
	list( $label, $head_runs ) = $case;
	$run = edition_untouched_render( $mode );
	edition_assert( true === $run['was_routed'] && false === $run['route_active'], "{$label}: the edition route turned back into a classic route" );
	edition_assert( $head_runs === $run['wp_head_runs'], "{$label}: the failure came at the place that this case names" );
	edition_assert( false === strpos( $run['html'], 'EDITION-' ) && false === strpos( $run['html'], 'lunara-edition' ), "{$label}: nothing of the edition page is left" );
	edition_assert( edition_untouched_normal( $absent['html'] ) === edition_untouched_normal( $run['html'] ), "{$label}: the classic page prints byte-identical, with every stylesheet and script once and in its order" );
	edition_assert( 1 === $run['body_runs'], "{$label}: the page body ran one time" );
	edition_assert( 1 === $run['log_lines'] && false !== strpos( $run['log'], 'classic design restored' ), "{$label}: one line goes to the error log" );
	edition_assert( true === $run['no_cache'], "{$label}: no cache may keep the response" );
	edition_assert( 0 === $run['buffers'], "{$label}: every output buffer is closed" );
}

// A failure after the edition header printed: the body does not run a second time, so the page stays an edition page.
$kept = array(
	'template-late' => array( 'the edition template throws in its body', 'the page is not complete' ),
	'footer-late'   => array( 'the edition footer throws inside wp_footer', 'the page has no site footer' ),
);
foreach ( $kept as $mode => $case ) {
	list( $label, $log_text ) = $case;
	$run  = edition_untouched_render( $mode );
	$html = $run['html'];
	edition_assert( true === $run['was_routed'] && true === $run['route_active'], "{$label}: the page stays an edition page" );
	edition_assert( 1 === $run['body_runs'] && 1 === $run['wp_head_runs'], "{$label}: the page body and the head ran one time" );
	edition_assert( 1 === substr_count( $html, 'EDITION-HEADER' ) && 1 === substr_count( $html, 'EDITION-BODY' ) && false !== strpos( $html, 'EDITION-BODY</main>EDITION-FOOTER' ), "{$label}: the edition header and the body stay, and the footer follows the body" );
	edition_assert( 1 === substr_count( $html, '</main>' ) && 1 === substr_count( $html, '</body>' ) && 1 === preg_match( '#</body>\s*</html>\s*$#', $html ), "{$label}: the document is closed one time" );
	edition_assert( 1 === $run['wp_footer_runs'], "{$label}: wp_footer ran one time" );
	foreach ( array( 'classic-header', 'classic-footer', 'classic-inline', 'id="classic-style-css"', 'id="parent-main-css"', '<!-- the template body -->' ) as $needle ) {
		edition_assert( false === strpos( $html, $needle ), "{$label}: no classic part mixes into the edition page: {$needle}" );
	}
	edition_assert( 1 === $run['log_lines'] && false !== strpos( $run['log'], $log_text ) && false !== strpos( $run['log'], 'broken on purpose' ), "{$label}: one line goes to the error log, with the cause" );
	edition_assert( true === $run['no_cache'], "{$label}: no cache may keep the response" );
	edition_assert( 0 === $run['buffers'], "{$label}: every output buffer is closed" );
}

edition_done( 'Edition classic untouched' );
