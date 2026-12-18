<?php
/**
 * Behavior contract for the edition shell (edition-2027/header.php and
 * footer.php, lunara_edition_shell() in inc/edition.php) and for the two
 * edition templates of the foundation (page.php and index.php).
 *
 * The first part renders the real files the way WordPress does: the router
 * picks the edition template, the loader includes it, the template calls
 * get_header() and get_footer(), and the classic root files hand over to the
 * edition files.
 *
 * - The document has one main landmark with the id "main", one skip link to
 *   it, one header, one footer, one h1.
 * - wp_head(), wp_body_open() and wp_footer() run once, in the right place.
 *   The document closes once.
 * - The footer carries the Site Studio marker and the saved footer data.
 * - Labels and URLs are escaped.
 * - The shell still prints when the classic data helpers are missing.
 *
 * The second part breaks the shell on purpose.
 *
 * - A theme template: when the edition header or footer is missing, empty or
 *   throws, the loader discards the page and renders the classic template.
 * - A plugin template: a failed header puts the classic design back, and the
 *   classic header prints. A failed footer closes the document.
 * - Each failure writes one line to the error log, and no cache may keep the
 *   response.
 *
 * Run: php tests/edition-shell-runtime.php
 */

declare( strict_types=1 );

// This test sends the error log to a file. An uncaught error still shows on the screen.
ini_set( 'display_errors', 'stderr' );

require __DIR__ . '/edition-shell-fixture.php';

$bare  = isset( $argv[1] ) && 'bare' === $argv[1];
$theme = dirname( __DIR__ );

if ( ! $bare ) {
	// The data helpers of the classic header and footer (inc/header-command.php, inc/site-studio-*.php).
	function lunara_header_nav_links() {
		return array(
			array( 'label' => 'Fallback Reviews', 'url' => home_url( '/reviews/' ) ),
			array( 'label' => 'Fallback Journal', 'url' => home_url( '/journal/' ) ),
		);
	}
	function lunara_header_is_search_link( $url ) {
		return rtrim( (string) $url, '/' ) === home_url( '/search' );
	}
	function lunara_header_link_current( $url ) {
		return home_url( '/journal/' ) === $url ? 'page' : '';
	}
	function lunara_header_brand_markup() {
		return '<img class="logo" src="https://example.test/logo.png" alt="Lunara Film logo" width="420" height="124">';
	}
	function lunara_search_command_url() {
		return home_url( '/search/' );
	}
	function lunara_site_studio_footer_navigation_resolved_columns() {
		return $GLOBALS['edition_shell_footer_columns'];
	}
	function lunara_site_studio_footer_spec() {
		return array(
			'columns'   => array(
				'editorial' => array( 'mod' => 'lunara_footer_col1_heading', 'default' => '' ),
				'oscars'    => array( 'mod' => 'lunara_footer_col2_heading', 'default' => '' ),
				'utility'   => array( 'mod' => 'lunara_footer_col3_heading', 'default' => '' ),
			),
			'copyright' => array(
				'name' => array( 'mod' => 'lunara_footer_copyright', 'default' => 'Lunara Film' ),
			),
		);
	}
}

$GLOBALS['edition_shell_footer_columns'] = array(
	'editorial' => array(
		array( 'label' => 'Reviews', 'url' => home_url( '/reviews/' ) ),
		array( 'label' => 'Journal', 'url' => home_url( '/journal/' ) ),
	),
	'oscars'    => array(),
	'utility'   => array(
		array( 'label' => 'Contact', 'url' => home_url( '/contact/' ) ),
	),
);

$GLOBALS['edition_test']['theme_dir']  = $theme;
$GLOBALS['edition_test']['parent_dir'] = edition_test_make_dir( array( 'index.php' => '<?php' ) );
edition_test_load();
$edition = lunara_edition_names()[1];

if ( $bare ) {
	// A child process: no classic data helper is defined.
	echo edition_shell_render( $theme, $edition );
	exit( 0 );
}

function edition_shell_xpath( string $html ): DOMXPath {
	$dom      = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="UTF-8">' . $html );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	return new DOMXPath( $dom );
}

/**
 * The landmark contract. It holds for every render of the shell.
 *
 * @param string $name The edition template that rendered the page, without ".php".
 */
function edition_shell_assert_landmarks( string $html, string $edition, string $label, string $name = 'page' ): DOMXPath {
	$xpath = edition_shell_xpath( $html );
	edition_assert( 0 === stripos( ltrim( $html ), '<!doctype html>' ), "{$label}: the document starts with the doctype" );
	edition_assert( 1 === preg_match( '#</body>\s*</html>\s*$#', $html ), "{$label}: the document is closed" );
	edition_assert( 1 === substr_count( $html, '</html>' ) && 1 === substr_count( $html, '</body>' ) && 1 === substr_count( $html, '</main>' ), "{$label}: the document, the body and the main landmark close once" );
	edition_assert( 1 === substr_count( $html, '<body' ) && 1 === substr_count( $html, '<head>' ), "{$label}: one head and one body" );
	edition_assert( '' !== (string) $xpath->query( '/html' )->item( 0 )->getAttribute( 'lang' ), "{$label}: the document names its language" );
	edition_assert( 1 === $xpath->query( '//main' )->length, "{$label}: one main landmark" );
	edition_assert( 1 === $xpath->query( '/html/body/main[@id="main"]' )->length, "{$label}: the main landmark has the id main and is a child of the body" );
	edition_assert( 1 === $xpath->query( '//a[@href="#main"]' )->length, "{$label}: one skip link to the main landmark" );
	edition_assert( '#main' === $xpath->query( '(/html/body//a[@href])[1]' )->item( 0 )->getAttribute( 'href' ), "{$label}: the skip link is the first link of the page" );
	edition_assert( '' !== trim( $xpath->query( '//a[@href="#main"]' )->item( 0 )->textContent ), "{$label}: the skip link has a name" );
	edition_assert( 1 === $xpath->query( '//*[@data-edition-test="wp-body-open"]' )->length && 1 === $xpath->query( '/html/body/*[1][@data-edition-test="wp-body-open"]' )->length, "{$label}: wp_body_open runs once, first inside the body" );
	edition_assert( 1 === $xpath->query( '/html/body/header' )->length, "{$label}: one site header, outside the main landmark" );
	edition_assert( 1 === $xpath->query( '/html/body/footer' )->length, "{$label}: one site footer, outside the main landmark" );
	edition_assert( 1 === $xpath->query( '//*[@data-lunara-site-studio-section="footer"]' )->length, "{$label}: one Site Studio footer marker" );
	edition_assert( 1 === $xpath->query( '/html/body/footer[@data-lunara-site-studio-section="footer"]' )->length, "{$label}: the marker is on the footer" );
	edition_assert( 1 === $GLOBALS['edition_shell']['wp_head'] || 'child' === $label, "{$label}: wp_head ran once" );
	edition_assert( 1 === $GLOBALS['edition_shell']['wp_footer'] || 'child' === $label, "{$label}: wp_footer ran once" );
	edition_assert( 1 === $xpath->query( '/html/head/meta[@name="edition-test-wp-head"]' )->length, "{$label}: wp_head printed once, inside the head" );
	edition_assert( 1 === substr_count( $html, 'data-edition-test="wp-footer"' ) && 1 === $xpath->query( '/html/body/*[@data-edition-test="wp-footer"]' )->length, "{$label}: wp_footer printed once, inside the body" );
	edition_assert( 1 === $xpath->query( '/html/body/footer/following-sibling::*[@data-edition-test="wp-footer"]' )->length, "{$label}: wp_footer runs after the footer" );
	edition_assert( 1 === $xpath->query( '/html/head/meta[@charset]' )->length && 1 === $xpath->query( '/html/head/meta[@name="viewport"]' )->length && 1 === $xpath->query( '/html/head/meta[@name="theme-color"]' )->length, "{$label}: one charset, one viewport and one theme colour" );
	edition_assert( 1 === $xpath->query( '/html/body/header//nav[@aria-label]' )->length, "{$label}: the header has one named navigation" );
	edition_assert( $xpath->query( '/html/body/header//*[@data-lunara-search-open]' )->length >= 1, "{$label}: the header has a search control for the live search" );
	$body_class = ' ' . $xpath->query( '/html/body' )->item( 0 )->getAttribute( 'class' ) . ' ';
	edition_assert( false !== strpos( $body_class, ' lunara-edition-' . $edition . ' ' ) && false !== strpos( $body_class, ' lunara-edition-route-utility ' ), "{$label}: the body has the edition classes" );
	edition_assert( false !== strpos( $body_class, ' lunara-edition-template-' . $name . ' ' ), "{$label}: the body names the edition template" );
	edition_assert( false !== strpos( $body_class, ' page ' ), "{$label}: the body keeps its own classes" );
	edition_assert( 1 === $xpath->query( '//h1' )->length && 1 === $xpath->query( '/html/body/main//h1' )->length, "{$label}: one h1, inside the main landmark" );
	edition_assert( 0 === $xpath->query( '//*[@id="main-container"]' )->length && false === strpos( $html, 'lunara-critical-shell-repair' ), "{$label}: the classic shell did not print" );
	edition_assert( 0 === $xpath->query( '//link[@id="parent-main-css"]' )->length, "{$label}: no parent theme stylesheet" );

	return $xpath;
}

// ---------------------------------------------------------------------------
// 1. The real files, with a menu assigned to the header location.
// ---------------------------------------------------------------------------
$special_url = 'https://example.test/q-and-a/?a=1&b=2\'x';
$GLOBALS['edition_shell']['menu'] = array(
	array( 'Reviews', home_url( '/reviews/' ) ),
	array( 'Journal <em>desk</em>', home_url( '/journal/' ) ),
	array( 'Q&A "desk"', $special_url ),
	array( 'Nested item', home_url( '/nested/' ), 12 ),
	array( 'Search', home_url( '/search/' ) ),
);
$GLOBALS['edition_shell_footer_columns']['utility'][] = array( 'label' => 'Terms & "Conditions"', 'url' => $special_url );
$GLOBALS['edition_shell']['lang']        = 'fr-CA';
$GLOBALS['edition_shell']['privacy_url'] = home_url( '/privacy/' );
$html  = edition_shell_render(
	$theme,
	$edition,
	'page.php',
	array(
		'mods' => array(
			'lunara_footer_col1_heading' => 'Editorial "desk" & co',
			'lunara_footer_copyright'    => 'The <Test> Masthead',
		),
	)
);
$xpath = edition_shell_assert_landmarks( $html, $edition, 'menu' );
edition_assert( 1 === $xpath->query( '/html/body/main//div[contains(concat(" ", @class, " "), " ed-prose ")]/p' )->length, 'the content is inside .ed-prose, inside the main landmark' );
edition_assert( 'fr-CA' === $xpath->query( '/html' )->item( 0 )->getAttribute( 'lang' ), 'the document language comes from WordPress' );

$nav_links = array();
foreach ( $xpath->query( '/html/body/header//nav//a[not(@data-lunara-search-open)]' ) as $link ) {
	$nav_links[ trim( $link->textContent ) ] = $link->getAttribute( 'href' );
}
edition_assert( array( 'Reviews' => home_url( '/reviews/' ), 'Journal desk' => home_url( '/journal/' ), 'Q&A "desk"' => $special_url ) === $nav_links, 'the header prints the top-level items of the assigned menu, without the search item and without markup in a label' );
edition_assert( false === strpos( $html, 'Q&A "desk"' ) && false === strpos( $html, $special_url ), 'the header escapes a menu label and a menu URL' );
edition_assert( 1 === $xpath->query( '/html/body/header//nav//a[@aria-current="page"]' )->length, 'the current menu link is marked' );
edition_assert( 'Lunara Film' === $xpath->query( '/html/body/header//a[@href="' . home_url( '/' ) . '"]' )->item( 0 )->getAttribute( 'aria-label' ), 'the brand link is named after the site' );
edition_assert( 1 === $xpath->query( '/html/body/header//a[@href="' . home_url( '/' ) . '"]/img[@alt]' )->length, 'the brand link prints the logo' );
edition_assert( 1 === $xpath->query( '/html/body/header/preceding-sibling::a[@href="#main"]' )->length, 'the skip link comes before the header' );
edition_assert( 'Contact the desk' === trim( $xpath->query( '//h1' )->item( 0 )->textContent ), 'the h1 is the page title' );
foreach ( $xpath->query( '/html/body/header//*[@data-lunara-search-open]' ) as $opener ) {
	edition_assert( '' !== trim( $opener->textContent ) || '' !== trim( (string) $opener->getAttribute( 'aria-label' ) ), 'a search control has a name' );
	edition_assert( home_url( '/search/' ) === $opener->getAttribute( 'href' ), 'a search control is a link to the search page, so it works without JavaScript' );
}

$footer_links = array();
foreach ( $xpath->query( '/html/body/footer//nav//a' ) as $link ) {
	$footer_links[ trim( $link->textContent ) ] = $link->getAttribute( 'href' );
}
edition_assert( array( 'Reviews' => home_url( '/reviews/' ), 'Journal' => home_url( '/journal/' ), 'Contact' => home_url( '/contact/' ), 'Terms & "Conditions"' => $special_url ) === $footer_links, 'the footer prints the resolved Site Studio columns, and skips an empty column' );
edition_assert( false === strpos( $html, 'Terms & "Conditions"' ), 'the footer escapes a link label' );
edition_assert( 1 === $xpath->query( '/html/body/footer//h2' )->length && 'Editorial "desk" & co' === trim( $xpath->query( '/html/body/footer//h2' )->item( 0 )->textContent ), 'a column prints its saved heading, and a column without one prints none' );
edition_assert( false === strpos( $html, 'Editorial "desk" & co' ), 'the footer escapes a heading' );
edition_assert( false !== strpos( $xpath->query( '/html/body/footer' )->item( 0 )->textContent, 'The <Test> Masthead' ) && false === strpos( $html, 'The <Test> Masthead' ), 'the footer prints the saved copyright name, escaped' );
edition_assert( 1 === $xpath->query( '/html/body/footer//a[@href="' . home_url( '/privacy/' ) . '"]' )->length, 'the footer links to the privacy policy' );

$base_sheet = is_file( $theme . '/assets/css/lunara-edition-base.css' );
edition_assert( ( $base_sheet ? 1 : 0 ) === $xpath->query( '/html/head/link[@id="lunara-edition-base-css"]' )->length, 'the base sheet is linked when its file exists, and only then' );
if ( is_file( $theme . '/assets/js/lunara-edition.js' ) ) {
	$script = $xpath->query( '//script[@id="lunara-edition-js"]' );
	edition_assert( 1 === $script->length && '?ver=' . filemtime( $theme . '/assets/js/lunara-edition.js' ) === (string) strrchr( $script->item( 0 )->getAttribute( 'src' ), '?' ), 'the edition script loads once, and its version follows the file' );
}

// A footer column that already has the privacy link: the link prints once.
$GLOBALS['edition_shell_footer_columns']['utility'][] = array( 'label' => 'Privacy notice', 'url' => home_url( '/privacy' ) );
$html  = edition_shell_render( $theme, $edition );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'privacy' );
edition_assert( 1 === $xpath->query( '/html/body/footer//a[starts-with(@href, "' . home_url( '/privacy' ) . '")]' )->length, 'the privacy link prints once when a column already has it' );
array_pop( $GLOBALS['edition_shell_footer_columns']['utility'] );
array_pop( $GLOBALS['edition_shell_footer_columns']['utility'] );
$GLOBALS['edition_shell']['privacy_url'] = '';
$GLOBALS['edition_shell']['lang']        = 'en-US';

// ---------------------------------------------------------------------------
// 2. The real files, without a menu: the curated map is the fallback.
// ---------------------------------------------------------------------------
$GLOBALS['edition_shell']['menu'] = array();
$html  = edition_shell_render( $theme, $edition, 'page.php', array( 'mods' => array( 'lunara_footer_copyright' => '' ) ) );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'fallback' );
edition_assert( 2 === $xpath->query( '/html/body/header//nav//a[starts-with(normalize-space(), "Fallback")]' )->length, 'without a menu the header prints the curated links' );
edition_assert( false === strpos( $xpath->query( '/html/body/footer' )->item( 0 )->textContent, 'Lunara Film' ), 'a saved blank copyright name stays blank' );
edition_assert( 0 === $xpath->query( '/html/body/footer//a[contains(@href, "privacy")]' )->length, 'without a privacy page the footer prints no privacy link' );

// ---------------------------------------------------------------------------
// 3. The real files in a process without the classic data helpers.
// ---------------------------------------------------------------------------
$child = array();
$exit  = 1;
exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' bare', $child, $exit );
edition_assert( 0 === $exit, 'the shell renders without the classic data helpers' );
$xpath = edition_shell_assert_landmarks( implode( "\n", $child ), $edition, 'child' );
edition_assert( 'Lunara Film' === trim( $xpath->query( '/html/body/header//a[@href="' . home_url( '/' ) . '"]' )->item( 0 )->textContent ), 'without a logo the brand link prints the site name' );

// ---------------------------------------------------------------------------
// 4. The last fallback template: index.php.
// ---------------------------------------------------------------------------
// One entry.
$html  = edition_shell_render( $theme, $edition, 'index.php', array( 'singular' => true ) );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'index entry', 'index' );
edition_assert( 'Contact the desk' === trim( $xpath->query( '//h1' )->item( 0 )->textContent ), 'index, one entry: the h1 is the entry title' );
edition_assert( 1 === $xpath->query( '/html/body/main//div[contains(concat(" ", @class, " "), " ed-prose ")]/p' )->length, 'index, one entry: the content is inside .ed-prose' );

// A list of two entries, on an archive.
$GLOBALS['edition_shell']['archive']       = true;
$GLOBALS['edition_shell']['archive_title'] = 'Archive: <em>Noir</em>';
$html  = edition_shell_render( $theme, $edition, 'index.php', array( 'posts' => 2 ) );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'index list', 'index' );
edition_assert( 'Archive: Noir' === trim( $xpath->query( '//h1' )->item( 0 )->textContent ), 'index, a list: the h1 is the list title, as text' );
$entry_links = array();
foreach ( $xpath->query( '/html/body/main//article//h2/a' ) as $link ) {
	$entry_links[] = $link->getAttribute( 'href' );
}
edition_assert( array( home_url( '/entry-1/' ), home_url( '/entry-2/' ) ) === $entry_links, 'index, a list: each entry has one linked h2' );
edition_assert( 2 === $xpath->query( '/html/body/main//article' )->length && 2 === $xpath->query( '/html/body/main//p' )->length, 'index, a list: each entry prints its excerpt, and no empty message prints' );
edition_assert( 1 === $xpath->query( '/html/body/main//nav[contains(@class, "edition-test-pagination")]' )->length, 'index, a list: the pagination prints inside the main landmark' );

// A list without an archive title takes the site name.
$GLOBALS['edition_shell']['archive'] = false;
$html  = edition_shell_render( $theme, $edition, 'index.php', array( 'posts' => 1 ) );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'index blog', 'index' );
edition_assert( 'Lunara Film' === trim( $xpath->query( '//h1' )->item( 0 )->textContent ), 'index, a list that is not an archive: the h1 is the site name' );

// An empty list.
$html  = edition_shell_render( $theme, $edition, 'index.php', array( 'posts' => 0 ) );
$xpath = edition_shell_assert_landmarks( $html, $edition, 'index empty', 'index' );
edition_assert( 0 === $xpath->query( '/html/body/main//article' )->length && 0 === $xpath->query( '/html/body/main//h2' )->length, 'index, an empty list: no entry prints' );
edition_assert( 1 === $xpath->query( '/html/body/main//p' )->length && '' !== trim( $xpath->query( '/html/body/main//p' )->item( 0 )->textContent ), 'index, an empty list: one message says so' );
edition_assert( 0 === $xpath->query( '/html/body/main//nav' )->length, 'index, an empty list: no pagination' );
$GLOBALS['edition_shell']['archive_title'] = '';

// ---------------------------------------------------------------------------
// 5. The shell on purpose broken.
// ---------------------------------------------------------------------------
$log = (string) tempnam( sys_get_temp_dir(), 'lunara-edition-log' );
ini_set( 'error_log', $log );
register_shutdown_function(
	static function () use ( $log ) {
		if ( is_file( $log ) ) {
			unlink( $log );
		}
	}
);
$ed = 'edition-' . $edition . '/';

function edition_shell_log_lines(): array {
	return file( (string) ini_get( 'error_log' ), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
}

function edition_shell_snapshot(): string {
	$out = array();
	foreach ( array_keys( $GLOBALS['wp_filter'] ) as $hook ) {
		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $entry ) {
				if ( 'lunara_edition_reload_part' === $entry['function'] ) {
					continue; // Not a classic hook. edition_test_reload_hooks() reads it.
				}
				$out[ $hook ][] = $priority . ':' . ( is_string( $entry['function'] ) ? $entry['function'] : 'closure' ) . ':' . $entry['accepted_args'];
			}
		}
	}
	ksort( $out );

	return serialize( array( $out, wp_styles()->queue, wp_styles()->done, wp_scripts()->queue, $GLOBALS['wp_current_filter'] ) );
}

// Two classic callbacks that the manifest of this test drops. One takes two arguments.
function edition_shell_classic_class( $classes, $extra = array() ) {
	return $classes;
}
function edition_shell_classic_head() {
	echo '<style id="edition-shell-classic-head"></style>';
}
add_filter(
	'lunara_edition_manifest',
	static function ( $manifest ) {
		$manifest['edition_shell_classic_class'] = array( 'body_class', 10, 'drop' );
		$manifest['edition_shell_classic_head']  = array( 'wp_head', 44, 'drop' );

		return $manifest;
	}
);

$GLOBALS['edition_shell_fail_open'] = array();
add_action(
	'lunara_edition_fail_open',
	static function ( $reason ) {
		$GLOBALS['edition_shell_fail_open'][] = $reason;
	}
);

/** Start one request on a temporary theme, with classic callbacks and assets in place. */
function edition_shell_broken_start( array $files, string $edition ): string {
	$dir = edition_test_make_dir( array_merge( array( 'page.php' => 'CLASSIC-TEMPLATE' ), $files ) );
	edition_test_reset_state();
	$GLOBALS['edition_test']['theme_dir']              = $dir;
	$GLOBALS['edition_test']['mods']['lunara_edition'] = $edition;
	$GLOBALS['edition_shell']['wp_head']               = 0;
	$GLOBALS['edition_shell']['wp_footer']             = 0;
	$GLOBALS['edition_shell']['loaded']                = array();
	$GLOBALS['edition_shell_fail_open']                = array();
	file_put_contents( (string) ini_get( 'error_log' ), '' );
	edition_test_seed_manifest_hooks();
	add_filter( 'body_class', 'edition_shell_classic_class', 10, 2 );
	add_action( 'wp_head', 'edition_shell_classic_head', 44 );
	wp_enqueue_style( 'parent-main', get_template_directory_uri() . '/static/bundle/main.min.css' );
	wp_enqueue_script( 'parent-script', get_template_directory_uri() . '/static/bundle/main.js' );

	return $dir;
}

/**
 * A theme template. WordPress includes what the template filters return, so
 * the loader runs the edition template.
 */
function edition_shell_broken_theme( array $files, string $edition, ?callable $after_route = null ): array {
	$dir     = edition_shell_broken_start( $files, $edition );
	$classic = edition_shell_snapshot();

	$template = apply_filters( 'template_include', $dir . '/page.php' );
	$routed   = lunara_edition_route_active();
	if ( $after_route ) {
		$after_route( $dir );
	}

	$level = ob_get_level();
	ob_start();
	include $template;
	$output = (string) ob_get_clean();

	return array(
		'routed'  => $routed,
		'output'  => $output,
		'classic' => $classic,
		'now'     => edition_shell_snapshot(),
		'level'   => ob_get_level() - $level,
		'log'     => edition_shell_log_lines(),
		'dir'     => $dir,
	);
}

/**
 * A plugin template that said yes. No loader runs. The test calls the shell
 * function as the classic header.php and footer.php do.
 *
 * @param string[] $parts The shell parts to call, in order.
 */
function edition_shell_broken_plugin( array $files, string $edition, array $parts = array( 'header' ), ?callable $after_route = null ): array {
	$dir    = edition_shell_broken_start( $files, $edition );
	$plugin = edition_test_make_dir( array( 'templates/ledger.php' => '<?php' ) );
	$yes    = static function () {
		return true;
	};
	$classic = edition_shell_snapshot();
	add_filter( 'lunara_edition_plugin_template', $yes );
	$template = apply_filters( 'template_include', $plugin . '/templates/ledger.php' );
	remove_filter( 'lunara_edition_plugin_template', $yes );
	$routed = $template === $plugin . '/templates/ledger.php' && lunara_edition_route_active();
	if ( $after_route ) {
		$after_route( $dir );
	}

	$results = array();
	$outputs = array();
	foreach ( $parts as $part ) {
		ob_start();
		$level     = ob_get_level();
		$results[] = lunara_edition_shell( $part );
		while ( ob_get_level() > $level ) {
			ob_end_flush();
		}
		$outputs[] = (string) ob_get_clean();
	}

	return array(
		'routed'  => $routed,
		'result'  => $results,
		'output'  => $outputs,
		'classic' => $classic,
		'now'     => edition_shell_snapshot(),
		'log'     => edition_shell_log_lines(),
		'dir'     => $dir,
	);
}

$good_header = array( $ed . 'header.php' => '<?php echo "HEADER-OK|";' );
$good_footer = array( $ed . 'footer.php' => '<?php echo "|FOOTER-OK";' );
// An edition template that calls the shell as get_header() and get_footer() do.
$body = array( $ed . 'page.php' => '<?php if ( ! lunara_edition_shell( "header" ) ) { echo "CLASSIC-HEADER|"; } echo "EDITION-BODY"; if ( ! lunara_edition_shell( "footer" ) ) { echo "|CLASSIC-FOOTER"; }' );

// ---- 5a. A theme template ---------------------------------------------------

// A good shell prints, and the classic files stop.
$run = edition_shell_broken_theme( $body + $good_header + $good_footer, $edition );
edition_assert( $run['routed'] && 'HEADER-OK|EDITION-BODY|FOOTER-OK' === $run['output'], 'a good edition shell prints around the edition template, and the classic files stop' );
edition_assert( $run['classic'] !== $run['now'] && lunara_edition_route_active(), 'the classic design is detached on a good edition route' );
edition_assert( array() === $run['log'] && array() === $GLOBALS['edition_shell_fail_open'] && ! defined( 'DONOTCACHEPAGE' ) && 0 === $GLOBALS['edition_test']['no_store'], 'a good edition route writes no log line and stays cacheable' );

$broken_headers = array(
	'throws after it printed a part and ran wp_head' => '<?php echo "BROKEN-PART"; wp_head(); wp_body_open(); throw new RuntimeException( "broken header one" );',
	'calls a function that does not exist'           => '<?php echo "BROKEN-PART"; lunara_edition_test_function_that_does_not_exist();',
	'prints nothing'                                 => "<?php\n// Nothing.\n",
	'fails inside a callback of wp_head'             => '<?php add_action( "wp_head", function () { throw new LogicException( "broken callback" ); }, 3 ); echo "BROKEN-PART"; wp_head();',
);
foreach ( $broken_headers as $case => $source ) {
	$run = edition_shell_broken_theme( $body + array( $ed . 'header.php' => $source ) + $good_footer, $edition );
	edition_assert( $run['routed'] && 'CLASSIC-TEMPLATE' === $run['output'], "theme template, the header {$case}: the classic template renders, and nothing of the edition page is left" );
	edition_assert( ! lunara_edition_route_active() && $run['classic'] === $run['now'], "theme template, the header {$case}: every classic hook, stylesheet and script is back, and no hook is left in the running state" );
	edition_assert( array( 'get_footer', 'get_header', 'get_sidebar' ) === edition_test_reload_hooks(), "theme template, the header {$case}: the loader waits on the three actions that load a file one time" );
	edition_assert( 0 === $run['level'], "theme template, the header {$case}: every output buffer is closed" );
	edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'header.php' ), "theme template, the header {$case}: one log line names the file" );
	edition_assert( 1 === count( $GLOBALS['edition_shell_fail_open'] ) && false !== strpos( $run['log'][0], $GLOBALS['edition_shell_fail_open'][0] ), "theme template, the header {$case}: the action lunara_edition_fail_open fires once with the reason" );
	edition_assert( defined( 'DONOTCACHEPAGE' ) && ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, "theme template, the header {$case}: no cache may keep the response" );
	edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), "theme template, the header {$case}: a plugin prints classic" );
	edition_assert( false === lunara_edition_shell( 'header' ) && false === lunara_edition_shell( 'footer' ), "theme template, the header {$case}: the classic header and footer print" );
	edition_assert( array( 'page' ) === apply_filters( 'body_class', array( 'page' ) ), "theme template, the header {$case}: no edition body class" );
}
edition_assert( false !== strpos( implode( "\n", edition_shell_log_lines() ), 'broken callback' ), 'the log line carries the cause' );

// The header file goes away after the router ran.
$remove_header = static function ( $dir ) use ( $ed ) {
	unlink( $dir . '/' . $ed . 'header.php' );
};
$run = edition_shell_broken_theme( $body + $good_header + $good_footer, $edition, $remove_header );
edition_assert( 'CLASSIC-TEMPLATE' === $run['output'] && ! lunara_edition_route_active() && $run['classic'] === $run['now'] && 1 === count( $run['log'] ), 'theme template: a missing header file gives the classic template' );

// The footer fails. The edition header and the body are on the page, and the body must not run a second time.
$broken_footers = array(
	'throws after it printed a part' => '<?php echo "BROKEN-PART"; throw new RuntimeException( "broken footer one" );',
	'prints nothing'                 => '<?php',
);
foreach ( $broken_footers as $case => $source ) {
	$run = edition_shell_broken_theme( $body + $good_header + array( $ed . 'footer.php' => $source ), $edition );
	edition_assert( 0 === strpos( $run['output'], 'HEADER-OK|EDITION-BODY' ) && 1 === substr_count( $run['output'], 'EDITION-BODY' ) && false === strpos( $run['output'], 'CLASSIC-' ), "theme template, the footer {$case}: the edition header and the body stay, the body printed one time, and no classic part prints" );
	edition_assert( false === strpos( $run['output'], 'BROKEN-PART' ) && 1 === substr_count( $run['output'], '</main>' ) && 1 === substr_count( $run['output'], 'data-edition-test="wp-footer"' ) && 1 === preg_match( '#</body>\s*</html>\s*$#', $run['output'] ) && 1 === substr_count( $run['output'], '</html>' ), "theme template, the footer {$case}: the document closes once, with one wp_footer and no part of the broken footer" );
	edition_assert( lunara_edition_route_active() && $run['classic'] !== $run['now'] && 0 === $run['level'], "theme template, the footer {$case}: the page stays an edition page, and every output buffer is closed" );
	edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'footer.php' ) && false !== strpos( $run['log'][0], 'no site footer' ) && array() === $GLOBALS['edition_shell_fail_open'], "theme template, the footer {$case}: one log line names the file, and the classic design is not put back" );
	edition_assert( defined( 'DONOTCACHEPAGE' ) && ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, "theme template, the footer {$case}: no cache may keep the response" );
	edition_assert( array() === edition_test_reload_hooks(), "theme template, the footer {$case}: nothing waits to load a file again" );
}

// The footer fails after wp_footer() started. Its markup is complete, and the scripts printed.
// The page stays an edition page, so its hooks stay. The callback of this case throws in its own request only.
$run = edition_shell_broken_theme( $body + $good_header + array( $ed . 'footer.php' => '<?php add_action( "wp_footer", function () { static $ran = false; if ( $ran ) { return; } $ran = true; echo "<script>late()</script>"; throw new LogicException( "broken footer callback" ); }, 99 ); echo "</main><footer>WHOLE-FOOTER</footer>"; wp_footer(); echo "</body></html>";' ), $edition );
edition_assert( 0 === strpos( $run['output'], 'HEADER-OK|EDITION-BODY</main><footer>WHOLE-FOOTER</footer>' ) && false !== strpos( $run['output'], '<script>late()</script>' ), 'theme template, wp_footer fails late: the footer that already printed stays' );
edition_assert( 1 === substr_count( $run['output'], '</main>' ) && 1 === substr_count( $run['output'], '</html>' ) && 1 === $GLOBALS['edition_shell']['wp_footer'], 'theme template, wp_footer fails late: wp_footer does not run again, and the document closes once' );
edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'broken footer callback' ) && lunara_edition_route_active(), 'theme template, wp_footer fails late: one log line carries the cause, and the page stays an edition page' );

// The template throws in its body. The header is on the page, so the page keeps what it printed and the footer closes it.
$cut = array( $ed . 'page.php' => '<?php lunara_edition_shell( "header" ); echo "EDITION-BODY-PART"; ob_start(); echo "|IN-A-BUFFER"; throw new RuntimeException( "broken body" );' );
$run = edition_shell_broken_theme( $cut + $good_header + $good_footer, $edition );
edition_assert( 'HEADER-OK|EDITION-BODY-PART|IN-A-BUFFER|FOOTER-OK' === $run['output'], 'the template throws in its body: the page keeps what it printed, also the part in an open buffer, the edition footer closes it, and the classic template does not run' );
edition_assert( lunara_edition_route_active() && 0 === $run['level'] && array() === $GLOBALS['edition_shell_fail_open'], 'the template throws in its body: the page stays an edition page, and every output buffer is closed' );
edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'broken body' ) && false !== strpos( $run['log'][0], 'not complete' ) && false !== strpos( $run['log'][0], 'page.php' ), 'the template throws in its body: one log line carries the cause and the file' );
edition_assert( defined( 'DONOTCACHEPAGE' ) && ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, 'the template throws in its body: no cache may keep the response' );
edition_assert( array() === $GLOBALS['wp_current_filter'], 'the template throws in its body: no hook is left in the running state' );

// A callback of a content filter throws. The hook is not left in the running state for the footer.
$in_hook = array( $ed . 'page.php' => '<?php lunara_edition_shell( "header" ); add_filter( "edition_test_content", function () { throw new RuntimeException( "broken filter" ); } ); echo "BODY"; apply_filters( "edition_test_content", "" );' );
$seen    = array( $ed . 'footer.php' => '<?php echo "|FOOTER-SEES:" . json_encode( $GLOBALS["wp_current_filter"] );' );
$run     = edition_shell_broken_theme( $in_hook + $good_header + $seen, $edition );
edition_assert( 'HEADER-OK|BODY|FOOTER-SEES:[]' === $run['output'], 'a filter callback throws in the body: the footer runs with no content hook in the running state' );

// ---- 5a, continued. WordPress loads header.php and footer.php one time -------

/*
 * get_header() and get_footer() load the root files with require_once. The
 * edition template loads them first. After a failure the classic template
 * calls both functions again, and it must still get one header and one footer.
 * The classic template of this test calls each function two times: the second
 * call prints nothing, with and without a failure.
 */
$once_classic = array( 'page.php' => '<?php get_header(); get_header(); echo "CLASSIC-BODY"; get_footer(); get_footer();' );
$once_edition = array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; get_footer();' );
$once_normal  = static function ( string $html ): string {
	return (string) preg_replace( '/(<meta name="edition-test-wp-head" content=")\d+(">)/', '$1N$2', $html );
};

$run          = edition_shell_broken_theme( $once_classic + $once_edition + $good_header + $good_footer, 'classic' );
$once_page    = $once_normal( $run['output'] );
$once_doctype = stripos( $once_page, '<!doctype html' );
$once_body    = strpos( $once_page, 'CLASSIC-BODY' );
$once_end     = strpos( $once_page, '</html>' );
edition_assert( ! $run['routed'] && 1 === substr_count( strtolower( $once_page ), '<!doctype html' ) && 1 === substr_count( $once_page, '</html>' ) && 1 === substr_count( $once_page, 'CLASSIC-BODY' ), 'the classic page of this test has one header, one body and one footer' );
edition_assert( false !== $once_doctype && false !== $once_body && false !== $once_end && $once_doctype < $once_body && $once_body < $once_end, 'the classic page prints the header, then the body, then the footer' );

$run = edition_shell_broken_theme( $once_classic + $once_edition + $good_header + $good_footer, $edition );
edition_assert( $run['routed'] && 'HEADER-OK|EDITION-BODY|FOOTER-OK' === $run['output'] && array() === $run['log'], 'a good edition template gets the edition header and footer through get_header() and get_footer()' );

$throw_once = 'throw new RuntimeException( "broken once" );';

// Before the body runs: the classic page, whole.
$once_cases = array(
	'the edition template throws before get_header()' => array( $ed . 'page.php' => '<?php ' . $throw_once ),
	'the edition header throws'                       => array( $ed . 'header.php' => '<?php echo "BROKEN-PART"; wp_head(); ' . $throw_once ),
);
foreach ( $once_cases as $case => $files ) {
	$run = edition_shell_broken_theme( $files + $once_classic + $once_edition + $good_header + $good_footer, $edition );
	edition_assert( $run['routed'] && ! lunara_edition_route_active() && 1 === count( $run['log'] ), "{$case}: the route started as an edition route and ended as a classic route, with one log line" );
	edition_assert( $once_page === $once_normal( $run['output'] ), "{$case}: the classic page prints whole, with its header and its footer one time each" );
	edition_assert( 0 === $run['level'], "{$case}: every output buffer is closed" );
}

// After the header: the edition page stays, and get_footer() closes it one time.
$kept_cases = array(
	'the edition template throws after get_header()' => array( array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; ' . $throw_once ), 'HEADER-OK|EDITION-BODY|FOOTER-OK', 'not complete' ),
	'the edition template throws after get_footer()' => array( array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; get_footer(); ' . $throw_once ), 'HEADER-OK|EDITION-BODY|FOOTER-OK', 'not complete' ),
);
foreach ( $kept_cases as $case => $row ) {
	list( $files, $page, $log_text ) = $row;
	$run = edition_shell_broken_theme( $files + $once_classic + $once_edition + $good_header + $good_footer, $edition );
	edition_assert( $run['routed'] && lunara_edition_route_active() && $page === $run['output'], "{$case}: the edition page stays whole, and its footer prints one time" );
	edition_assert( 1 === did_action( 'get_footer' ) && 1 === did_action( 'get_header' ), "{$case}: the actions get_header and get_footer fire one time each" );
	edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], $log_text ) && false !== strpos( $run['log'][0], 'broken once' ) && array() === $GLOBALS['edition_shell_fail_open'], "{$case}: one log line carries the cause, and the classic design is not put back" );
	edition_assert( 0 === $run['level'] && ! empty( $GLOBALS['lunara_edition_degraded'] ), "{$case}: every output buffer is closed, and no cache may keep the response" );
}

// The body throws, and then the footer fails too: the document still closes one time.
$run = edition_shell_broken_theme( array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; ' . $throw_once, $ed . 'footer.php' => '<?php echo "BROKEN-PART"; ' . $throw_once ) + $once_classic + $good_header, $edition );
edition_assert( 0 === strpos( $run['output'], 'HEADER-OK|EDITION-BODY' ) && false === strpos( $run['output'], 'BROKEN-PART' ) && 1 === substr_count( $run['output'], '</main>' ) && 1 === substr_count( $run['output'], '</html>' ) && 1 === substr_count( $run['output'], 'data-edition-test="wp-footer"' ), 'the body throws and the footer fails: the page keeps the header and the body, and the document closes once' );
edition_assert( 2 === count( $run['log'] ) && 0 === $run['level'] && lunara_edition_route_active(), 'the body throws and the footer fails: each failure has its log line, and every output buffer is closed' );

// The footer fails, and then the template throws: the closed document stays as it is.
$run = edition_shell_broken_theme( array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; get_footer(); ' . $throw_once, $ed . 'footer.php' => '<?php echo "BROKEN-PART"; ' . $throw_once ) + $once_classic + $good_header, $edition );
edition_assert( 1 === did_action( 'get_footer' ) && 1 === substr_count( $run['output'], '</html>' ) && 1 === substr_count( $run['output'], 'data-edition-test="wp-footer"' ) && 0 === $run['level'], 'the footer fails and then the template throws: the action get_footer fires one time, and the document closes once' );

// A callback of the action get_footer throws while the loader closes the page: the document still ends.
$listener = 'add_action( "get_footer", function () { static $ran = false; if ( $ran ) { return; } $ran = true; throw new RuntimeException( "broken listener" ); } );';
$run      = edition_shell_broken_theme( array( $ed . 'page.php' => '<?php get_header(); echo "EDITION-BODY"; ' . $listener . ' ' . $throw_once ) + $once_classic + $good_header + $good_footer, $edition );
edition_assert( 0 === strpos( $run['output'], 'HEADER-OK|EDITION-BODY' ) && 1 === preg_match( '#</main>\s*</body>\s*</html>\s*$#', $run['output'] ) && 0 === $run['level'], 'a callback of get_footer throws while the loader closes the page: the page keeps its header and body, and the document ends' );

// ---- 5b. A plugin template ---------------------------------------------------

$run = edition_shell_broken_plugin( $good_header + $good_footer, $edition, array( 'header', 'footer' ) );
edition_assert( $run['routed'] && array( true, true ) === $run['result'] && array( 'HEADER-OK|', '|FOOTER-OK' ) === $run['output'], 'plugin template: a good edition shell prints, and the classic files stop' );
edition_assert( $run['classic'] !== $run['now'] && array() === $run['log'], 'plugin template: the classic design is detached, and nothing is logged' );

foreach ( $broken_headers as $case => $source ) {
	$run = edition_shell_broken_plugin( array( $ed . 'header.php' => $source ) + $good_footer, $edition, array( 'header', 'footer' ) );
	edition_assert( $run['routed'] && array( false, false ) === $run['result'], "plugin template, the header {$case}: the function answers false, so the classic header and the classic footer print" );
	edition_assert( array( '', '' ) === $run['output'], "plugin template, the header {$case}: nothing of the broken header reaches the page" );
	edition_assert( ! lunara_edition_route_active() && $run['classic'] === $run['now'], "plugin template, the header {$case}: every classic hook, stylesheet and script is back, and the classic header can print the stylesheets again" );
	edition_assert( array() === edition_test_reload_hooks(), "plugin template, the header {$case}: the classic header prints in place, so nothing waits to load a file again" );
	edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'header.php' ) && 1 === count( $GLOBALS['edition_shell_fail_open'] ), "plugin template, the header {$case}: one log line, and the action fires once" );
	edition_assert( ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, "plugin template, the header {$case}: no cache may keep the response" );
	edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ) && array( 'page' ) === apply_filters( 'body_class', array( 'page' ) ), "plugin template, the header {$case}: a plugin prints classic, and the body gets no edition class" );
}
$run = edition_shell_broken_plugin( $good_header + $good_footer, $edition, array( 'header' ), $remove_header );
edition_assert( array( false ) === $run['result'] && array( '' ) === $run['output'] && ! lunara_edition_route_active() && $run['classic'] === $run['now'], 'plugin template: a missing header file falls back to classic' );

// The footer fails on a plugin template. The edition header is on the page, so the classic footer does not fit.
$run = edition_shell_broken_plugin( $good_header + array( $ed . 'footer.php' => '<?php echo "</main><footer>BROKEN-PART"; throw new RuntimeException( "broken footer two" );' ), $edition, array( 'header', 'footer' ) );
edition_assert( array( true, true ) === $run['result'], 'plugin template, the footer throws: the function answers true, so the classic footer does not print' );
$close = $run['output'][1];
edition_assert( false === strpos( $close, 'BROKEN-PART' ) && 1 === substr_count( $close, '</main>' ) && 1 === substr_count( $close, 'data-edition-test="wp-footer"' ) && 1 === preg_match( '#</body>\s*</html>\s*$#', $close ) && 1 === substr_count( $close, '</html>' ), 'plugin template, the footer throws: the document closes once, with one wp_footer and no part of the broken footer' );
edition_assert( strpos( $close, '</main>' ) < strpos( $close, 'data-edition-test="wp-footer"' ), 'plugin template, the footer throws: the main landmark closes before wp_footer runs' );
edition_assert( lunara_edition_route_active() && $run['classic'] !== $run['now'], 'plugin template, the footer throws: the page stays an edition page, and the classic design stays detached' );
edition_assert( 1 === count( $run['log'] ) && false !== strpos( $run['log'][0], 'broken footer two' ) && false !== strpos( $run['log'][0], 'footer.php' ), 'plugin template, the footer throws: one log line carries the cause' );
edition_assert( array() === $GLOBALS['edition_shell_fail_open'], 'plugin template, the footer throws: the classic design is not put back' );
edition_assert( ! empty( $GLOBALS['lunara_edition_degraded'] ) && $GLOBALS['edition_test']['no_store'] > 0, 'plugin template, the footer throws: no cache may keep the response' );

// The footer fails after wp_footer() started. Its markup is complete, and the scripts printed.
$run = edition_shell_broken_plugin( $good_header + array( $ed . 'footer.php' => '<?php add_action( "wp_footer", function () { echo "<script>late()</script>"; throw new RuntimeException( "broken footer three" ); }, 99 ); echo "</main><footer>WHOLE-FOOTER</footer>"; wp_footer(); echo "</body></html>";' ), $edition, array( 'header', 'footer' ) );
$close = $run['output'][1];
edition_assert( array( true, true ) === $run['result'] && false !== strpos( $close, '<footer>WHOLE-FOOTER</footer>' ) && false !== strpos( $close, '<script>late()</script>' ), 'plugin template, wp_footer fails late: the footer that already printed stays' );
edition_assert( 1 === substr_count( $close, '</main>' ) && 1 === substr_count( $close, '</html>' ) && 1 === $GLOBALS['edition_shell']['wp_footer'], 'plugin template, wp_footer fails late: wp_footer does not run again, and the document closes once' );
edition_assert( 1 === count( $run['log'] ) && ! empty( $GLOBALS['lunara_edition_degraded'] ), 'plugin template, wp_footer fails late: one log line, and no cache may keep the response' );

// ---- 5c. What never changes ---------------------------------------------------

// A classic route never includes a shell file.
edition_test_reset_state();
$GLOBALS['edition_test']['theme_dir'] = $run['dir'];
ob_start();
$result = lunara_edition_shell( 'footer' ) || lunara_edition_shell( 'header' );
$output = (string) ob_get_clean();
edition_assert( false === $result && '' === $output && empty( $GLOBALS['lunara_edition_snapshot'] ), 'on a classic route the shell function answers false, prints nothing and remembers nothing' );

// A callback that leaves an output buffer open does not lose or reorder output.
$run = edition_shell_broken_plugin( array( $ed . 'header.php' => '<?php add_action( "wp_head", function () { ob_start(); } ); echo "FIRST|"; wp_head(); echo "|LAST";' ) + $good_footer, $edition );
edition_assert( array( true ) === $run['result'], 'an open output buffer of a callback is not a failure' );
edition_assert( 0 === strpos( $run['output'][0], 'FIRST|' ) && '|LAST' === substr( $run['output'][0], -5 ), 'the output keeps its order' );

// A shell file runs in its own scope, with the globals of a template.
$GLOBALS['post'] = (object) array( 'ID' => 5 );
$run = edition_shell_broken_plugin( array( $ed . 'header.php' => '<?php $part = "footer"; $file = "/nowhere"; $error = "boom"; $level = 99; $thrown = 1; $partial = "x"; echo "post:" . $post->ID;' ) + $good_footer, $edition );
edition_assert( array( true ) === $run['result'] && array( 'post:5' ) === $run['output'], 'a shell file sees the template globals and cannot disturb the shell function' );
unset( $GLOBALS['post'] );

edition_done( 'Edition shell' );
