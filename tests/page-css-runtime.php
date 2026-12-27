<?php
/**
 * Theme 5.19.0: which stylesheets a page loads (inc/css-delivery.php). A page has its own small files only when
 * all that it prints is known. In every other case it keeps the wide files, so no rule can be missing there.
 * The real functions run; WordPress is stubbed. What the files hold: tests/page-css.test.cjs.
 *
 * Run: php tests/page-css-runtime.php
 */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_PLUGIN_DIR', sys_get_temp_dir() . '/lunara-page-css-' . getmypid() );

$checks = 0;
function page_css_assert( $condition, $message ) { global $checks; ++$checks; if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); } }

/* ---------------------------------------------------------------- WordPress ---- */

$state          = array();
$page_css_id    = 0;
$page_css_theme = '';
function page_css_is( $key ) { return ! empty( $GLOBALS['state'][ $key ] ); }
class WP_Post { public $ID = 5; public $post_content = ''; public function __construct( $text ) { $this->post_content = $text; } }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_admin() { return page_css_is( 'admin' ); }
function is_feed() { return false; }
function is_preview() { return page_css_is( 'preview' ); }
function is_customize_preview() { return page_css_is( 'customizer' ); }
function is_front_page() { return 'home' === ( $GLOBALS['state']['bucket'] ?? '' ); }
function is_singular( $types = '' ) { return isset( $GLOBALS['state']['text'] ) && ( '' === $types || in_array( $GLOBALS['state']['kind'] ?? 'page', (array) $types, true ) ); }
function is_post_type_archive( $type ) { return $type === ( $GLOBALS['state']['archive'] ?? '' ); }
function is_tax( $names ) { return false; }
function is_page_template( $names ) { return false; }
function get_queried_object() { return isset( $GLOBALS['state']['text'] ) ? new WP_Post( $GLOBALS['state']['text'] ) : null; }
function get_queried_object_id() { return $GLOBALS['page_css_id']; }
function get_query_var( $name ) { return $GLOBALS['state']['query'][ $name ] ?? ''; }
function shortcode_exists( $name ) { return in_array( $name, array( 'gallery', 'academy_awards', 'lunara_card', 'contact-form' ), true ); }
function get_stylesheet_uri() { return 'https://lunara.test/wp-content/themes/lunara/style.css'; }
function get_stylesheet_directory() { return $GLOBALS['page_css_theme'] ? $GLOBALS['page_css_theme'] : dirname( __DIR__ ); }
function get_stylesheet_directory_uri() { return 'https://lunara.test/wp-content/themes/lunara'; }
function plugins_url( $path ) { return 'https://lunara.test/wp-content/plugins/' . $path; }
function wp_normalize_path( $path ) { return str_replace( '\\', '/', $path ); }
function trailingslashit( $path ) { return rtrim( $path, '/' ) . '/'; }
function wp_get_theme() { return new class { public function get( $key ) { return '1'; } }; }
$page_css_styles = null;
function page_css_reset() { $GLOBALS['page_css_styles'] = (object) array( 'queue' => array(), 'registered' => array() ); $GLOBALS['page_css_scripts'] = array(); }
function wp_styles() { return $GLOBALS['page_css_styles']; }
function wp_register_style( $handle, $src, $deps = array(), $version = null ) { wp_styles()->registered[ $handle ] = (object) array( 'src' => $src, 'deps' => $deps, 'extra' => array() ); }
function wp_enqueue_style( $handle, $src = '', $deps = array(), $version = null ) {
	if ( $src ) { wp_register_style( $handle, $src, $deps ); }
	if ( isset( wp_styles()->registered[ $handle ] ) ) { wp_styles()->queue[] = $handle; }
}
function wp_add_inline_style( $handle, $text ) { if ( isset( wp_styles()->registered[ $handle ] ) ) { wp_styles()->registered[ $handle ]->extra['after'] = $text; } }
function wp_print_styles( $handle ) {
	$style = wp_styles()->registered[ $handle ];
	echo $style->src ? "<link href='{$style->src}'>" : '<style>' . ( $style->extra['after'] ?? '' ) . '</style>';
}
function wp_style_add_data( $handle, $key, $value ) { wp_styles()->registered[ $handle ]->extra[ $key ] = $value; }
function wp_enqueue_script( $handle, ...$args ) { $GLOBALS['page_css_scripts'][ $handle ] = array(); }
function wp_script_add_data( $handle, $key, $value ) { $GLOBALS['page_css_scripts'][ $handle ][ $key ] = $value; }
function wp_localize_script( ...$args ) {}
function get_posts( $args ) { return array(); }
function __( $text ) { return $text; }
function apply_filters( $hook, $value ) { return $value; }
function rest_url( $path ) { return 'https://lunara.test/wp-json/' . $path; }
function esc_url_raw( $url ) { return $url; }

// The parts of the site that can change what a page prints.
function lunara_is_oscars_portal_route() { return 'portal' === ( $GLOBALS['state']['bucket'] ?? '' ); }
function lunara_navigation_enabled() { return page_css_is( 'navigation' ); }
function lunara_site_editor_layout_decides() { return page_css_is( 'site_editor_layout' ); }
function lunara_home_canvas_is_active() { return page_css_is( 'home_canvas' ); }
function lunara_home_plugin_hero_is_allowed() { return page_css_is( 'slider' ); }
function lunara_home_plugin_hero_shortcode() { return '[lunara_card id="4"]'; }
function lunara_archive_canvas_post( $type ) { return isset( $GLOBALS['state']['layout'] ) ? new WP_Post( $GLOBALS['state']['layout'] ) : null; }
function lunara_get_essay_module_rows( $id ) { return $GLOBALS['state']['essay'] ?? array(); }
function lunara_header_takeover_enabled() { return true; }
function lunara_oscars_reader() { return new class { public function get_hub_page_post( $hub ) { return 'ceremonies' === $hub ? new WP_Post( $GLOBALS['state']['hub'] ?? '' ) : null; } }; }

/** Loads one function of the theme from its file. */
function page_css_load( $file, $name ) {
	$tokens = token_get_all( file_get_contents( dirname( __DIR__ ) . '/' . $file ) );
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || T_FUNCTION !== $token[0] || $name !== ( $tokens[ $i + 2 ][1] ?? '' ) ) { continue; }
		$code = ''; $depth = 0;
		for ( $k = $i; $k < count( $tokens ); ++$k ) {
			$part = is_array( $tokens[ $k ] ) ? $tokens[ $k ][1] : $tokens[ $k ]; $code .= $part;
			$depth += '{' === $part || ( is_array( $tokens[ $k ] ) && T_CURLY_OPEN === $tokens[ $k ][0] ) ? 1 : 0;
			if ( '}' === $part && 0 === --$depth ) { eval( $code ); return; }
		}
	}
	throw new RuntimeException( 'Missing function ' . $name );
}
foreach ( array(
	'inc/setup.php'          => array( 'lunara_css_route_bucket', 'lunara_enqueue_wide_styles', 'lunara_enqueue_styles', 'lunara_shell_uses_non_portal_variant', 'lunara_enqueue_shell_styles', 'lunara_enqueue_editorial_dynamics', 'lunara_print_cacheable_stylesheet', 'lunara_print_public_guardrail_styles', 'lunara_print_editorial_cinema_styles', 'lunara_resolve_theme_asset', 'lunara_theme_asset_version' ),
	'inc/block-canvas.php'   => array( 'lunara_enqueue_block_canvas_styles' ),
	'inc/header-command.php' => array( 'lunara_header_command_assets' ),
	'inc/live-search.php'    => array( 'lunara_live_search_enqueue' ),
	'inc/home-blocks.php'    => array( 'lunara_home_section_block_map' ),
) as $file => $names ) {
	foreach ( $names as $name ) { page_css_load( $file, $name ); }
}
require dirname( __DIR__ ) . '/inc/css-delivery.php';

/** The shared stylesheets of a page, in the order in which it loads them. */
function page_css_files( $case ) {
	$GLOBALS['state']    = $case;
	$template            = $case['template'] ?? 'page.php';
	$GLOBALS['template'] = false === strpos( $template, '/' ) ? dirname( __DIR__ ) . '/' . $template : $template;
	$GLOBALS['lunara_site_editor_parts'] = $case['parts'] ?? array();
	++$GLOBALS['page_css_id']; // Each case is another page.
	page_css_reset();
	ob_start();
	lunara_enqueue_block_canvas_styles();
	lunara_enqueue_styles();
	lunara_enqueue_shell_styles();
	lunara_print_public_guardrail_styles();
	lunara_print_editorial_cinema_styles();
	ob_end_clean();
	return array_map( static function ( $handle ) { return str_replace( get_stylesheet_directory_uri() . '/', '', wp_styles()->registered[ $handle ]->src ); }, wp_styles()->queue );
}
$plugin = '/srv/wp-content/plugins/lunara-plugin-oscars-ledger/templates/';
$own    = static function ( $type, $parts = array( 'core', 'shell', 'late' ) ) {
	return array_map( static function ( $part ) use ( $type ) { return "assets/css/generated/page-{$type}-{$part}.css"; }, $parts );
};
$wide = static function ( $bucket ) {
	return array(
		'assets/css/lunara-block-canvas.css', 'assets/css/lunara-base.css', "assets/css/generated/style-{$bucket}.css",
		'oscars' === $bucket && 'portal' === ( $GLOBALS['state']['bucket'] ?? '' ) ? 'assets/css/lunara-shell.css' : 'assets/css/lunara-shell-non-portal.css',
		"assets/css/generated/guardrails-{$bucket}.css", 'assets/css/lunara-editorial-cinema.css',
	);
};

/* ----------------------------------------------- A page whose content is known ---- */

$plain = "<!-- wp:paragraph --><p>The lunara-card of lunarafilm.com is a word here. [sic]</p><!-- /wp:paragraph -->\n"
	. '<!-- wp:image {"id":7,"className":"is-style-default"} --><figure class="wp-block-image"><a href="https://lunarafilm.com/about/"><img src="https://lunarafilm.com/a.webp" alt=""/></a></figure><!-- /wp:image --> [gallery ids="1,2"]';
$hero  = '<!-- wp:lunara/cinematic-hero {"title":"One"} /--><!-- wp:lunara/journal-lane /-->';
foreach ( array(
	'Home'                           => array( 'home', array( 'template' => 'front-page.php', 'bucket' => 'home', 'text' => $hero ) ),
	'a journal article'              => array( 'journal', array( 'template' => 'single-journal.php', 'kind' => 'journal', 'text' => $plain ) ),
	'the Journal'                    => array( 'journal', array( 'template' => 'archive-journal.php', 'archive' => 'journal' ) ),
	'the Reviews with a plain layout' => array( 'reviews', array( 'template' => 'archive-review.php', 'archive' => 'review', 'layout' => $plain . '<!-- wp:lunara/reviews-archive /-->' ) ),
	'a page of WordPress'            => array( 'pages', array( 'text' => $plain ) ),
	'the search'                     => array( 'pages', array( 'template' => 'search.php' ) ),
	'a film'                         => array( 'films', array( 'template' => 'single-movie.php', 'kind' => 'movie', 'text' => $plain ) ),
	'the portal'                     => array( 'oscars', array( 'template' => 'page-oscars.php', 'bucket' => 'portal', 'text' => 'Words [academy_awards] <!-- wp:academy-awards/hub {"a":1} /-->' ) ),
	'an index of the Ledger'         => array( 'ledger', array( 'template' => $plugin . 'hub-page.php', 'query' => array( 'aat_hub' => 'ceremonies' ), 'hub' => $plain . '<!-- wp:aat/ceremonies {"columns":3} /-->' ) ),
	'the list of ceremonies'         => array( 'ledger', array( 'template' => $plugin . 'ceremonies-page.php', 'query' => array( 'aat_hub' => 'ceremonies' ) ) ),
	'the about page of the Ledger'   => array( 'ledger', array( 'template' => $plugin . 'about-page.php', 'query' => array( 'aat_hub' => 'about' ) ) ),
	'one race of the Ledger'         => array( 'ledger', array( 'template' => $plugin . 'category-page.php', 'query' => array( 'aat_hub' => 'category' ) ) ),
	'all races of the Ledger'        => array( 'ledger', array( 'template' => $plugin . 'races-page.php', 'query' => array( 'aat_hub' => 'categories' ) ) ),
) as $label => list( $type, $case ) ) {
	$files = page_css_files( $case );
	page_css_assert( $own( $type ) === $files, "{$label} loads the files of its type, each one time (got " . implode( ' ', $files ) . ').' );
	page_css_assert( isset( wp_styles()->registered['lunara-base'] ), "{$label}: a stylesheet that depends on the base reset still finds its name." );
}
$files = page_css_files( array( 'template' => 'single-review.php', 'kind' => 'review', 'text' => $plain ) );
page_css_assert( $own( 'review', array( 'core', 'shell', 'late', 'last' ) ) === $files, 'A review keeps its last stylesheet after the choices of its editor (got ' . implode( ' ', $files ) . ').' );

/* ------------------------------------ A page that can hold more keeps the wide files ---- */

$review = array( 'template' => 'single-review.php', 'kind' => 'review', 'text' => $plain );
$page   = array( 'text' => $plain );
$home   = array( 'template' => 'front-page.php', 'bucket' => 'home', 'text' => $hero );
foreach ( array(
	'a text with a block of the site'          => array( 'utility', array( 'text' => $plain . '<!-- wp:lunara/film-card {"id":1} /-->' ) ),
	'a text with a pattern'                    => array( 'utility', array( 'text' => $plain . '<!-- wp:block {"ref":12} /-->' ) ),
	'a block with a style of the site'         => array( 'utility', array( 'text' => '<!-- wp:group {"lunaraCanvasTone":"gold"} --><div></div><!-- /wp:group -->' ) ),
	'a text with a class of the site'          => array( 'utility', array( 'text' => $plain . '<p class="big lunara-kicker">A</p>' ) ),
	'a text with an id of the site'            => array( 'utility', array( 'text' => $plain . "<p id='lunara-top'>A</p>" ) ),
	'a text with a shortcode'                  => array( 'utility', array( 'text' => $plain . '[lunara_card id="1"]' ) ),
	'a text with a shortcode of a plugin'      => array( 'utility', array( 'text' => $plain . '[contact-form]' ) ),
	'a page with a block of Home'              => array( 'utility', array( 'text' => $hero ) ),
	'a page with a block of the Ledger'        => array( 'utility', array( 'text' => '<!-- wp:academy-awards/hub /-->' ) ),
	'an essay row with a class of the site'    => array( 'reviews', array( 'essay' => array( array( 'text' => '<b class="lunara-x">A</b>' ) ) ) + $review ),
	'a layout around the Reviews'              => array( 'reviews', array( 'template' => 'archive-review.php', 'archive' => 'review', 'layout' => '<!-- wp:lunara/film-card /--><!-- wp:lunara/reviews-archive /-->' ) ),
	'words above an index of the Ledger'       => array( 'oscars', array( 'template' => $plugin . 'hub-page.php', 'query' => array( 'aat_hub' => 'ceremonies' ), 'hub' => '<p class="lunara-note">A</p>' ) ),
	'a header from the Site Editor'            => array( 'reviews', array( 'parts' => array( 'header' => '<header></header>' ) ) + $review ),
	'a layout from the Site Editor'            => array( 'utility', array( 'site_editor_layout' => true ) + $page ),
	'Home made in the editor'                  => array( 'home', array( 'home_canvas' => true ) + $home ),
	'Home that opens with a slider'            => array( 'home', array( 'slider' => true ) + $home ),
	'a page that other pages come into'        => array( 'utility', array( 'navigation' => true ) + $page ),
	'a template that has no type'              => array( 'utility', array( 'template' => 'index.php' ) ),
	'a template of another plugin'             => array( 'utility', array( 'template' => '/srv/wp-content/plugins/other/page.php' ) ),
) as $label => list( $bucket, $case ) ) {
	$files = page_css_files( $case );
	page_css_assert( $wide( $bucket ) === $files, "The wide files stay for {$label} (got " . implode( ' ', $files ) . ').' );
}
foreach ( array( 'preview', 'customizer' ) as $view ) {
	$files = page_css_files( array( $view => true ) + $review );
	page_css_assert( array( 'assets/css/lunara-block-canvas.css', 'assets/css/lunara-base.css', 'style.css', 'assets/css/lunara-shell.css', 'assets/css/lunara-public-guardrails.css', 'assets/css/lunara-editorial-cinema.css' ) === $files, "A {$view} gets the sources (got " . implode( ' ', $files ) . ').' );
}

/* ---------------------------------------------- Small copies, and files in the page ---- */

$theme  = get_stylesheet_directory_uri() . '/assets/css/';
$state  = array();
$copied = lunara_css_send_small_copy( $theme . 'oscars.css?ver=9' );
page_css_assert( $theme . 'generated/oscars.css?ver=' . filemtime( dirname( __DIR__ ) . '/assets/css/generated/oscars.css' ) === $copied, 'The Ledger asks for oscars.css and gets the small copy, with the version of the copy (got ' . $copied . ').' );
foreach ( array( $theme . 'lunara-shell.css?ver=9', $theme . 'generated/page-home-core.css?ver=9', $theme . 'none.css', 'https://lunara.test/wp-content/plugins/x/oscars.css', '' ) as $src ) {
	page_css_assert( $src === lunara_css_send_small_copy( $src ), 'An address without a small copy stays: ' . $src );
}
$state = array( 'admin' => true );
page_css_assert( $theme . 'oscars.css' === lunara_css_send_small_copy( $theme . 'oscars.css' ), 'The admin gets the source.' );

// A theme and a plugin with files of a known size.
$addon          = WP_PLUGIN_DIR . '/gutenkit-blocks-addon/build/frontend-common.css';
$page_css_theme = WP_PLUGIN_DIR . '/theme';
$small          = $page_css_theme . '/assets/css/generated/small.css';
$written        = array(
	$addon                                                 => '.gkit{color:red}',
	$small                                                 => '.a{color:red}',
	$page_css_theme . '/assets/css/generated/named.css'    => '.a{background:url(../a.webp)}',
	$page_css_theme . '/assets/css/generated/large.css'    => str_repeat( '.a{color:red}', 999 ),
	$page_css_theme . '/assets/css/small.css'              => '.a { color: red; }',
	$page_css_theme . '/assets/css/named.css'              => '.a { background: url(a.webp); }',
	$page_css_theme . '/assets/css/large.css'              => str_repeat( '.a { color: red; }', 999 ),
);
foreach ( $written as $file => $rules ) {
	is_dir( dirname( $file ) ) || mkdir( dirname( $file ), 0777, true );
	file_put_contents( $file, $rules );
}
foreach ( array( 'visitor' => array(), 'preview' => array( 'preview' => true ) ) as $who => $state ) {
	page_css_reset();
	wp_enqueue_style( 'small', $theme . 'small.css?ver=1' );
	wp_enqueue_style( 'gutenkit', plugins_url( 'gutenkit-blocks-addon/build/frontend-common.css?ver=2' ) );
	wp_enqueue_style( 'large', $theme . 'large.css' );
	wp_enqueue_style( 'other', plugins_url( 'other/a.css' ) );
	wp_register_style( 'own-text', false );
	wp_enqueue_style( 'own-text' );
	lunara_css_print_very_small_files();
	$printed = array_filter( array_map( static function ( $style ) { return $style->extra['path'] ?? ''; }, wp_styles()->registered ) );
	page_css_assert( ( 'visitor' === $who ? array( 'small' => $small, 'gutenkit' => $addon ) : array() ) === $printed, "Only very small files are printed in the page of a visitor ({$who}: " . implode( ' ', $printed ) . ').' );
	// The theme prints some stylesheets later, when WordPress has put its small files in the page.
	foreach ( array( 'small' => 'visitor' === $who, 'named' => false, 'large' => false ) as $name => $in_page ) {
		ob_start();
		lunara_print_cacheable_stylesheet( 'late', "assets/css/{$name}.css" );
		$tag = ob_get_clean();
		page_css_assert( ( $in_page ? '<style>.a{color:red}</style>' : "<link href='{$theme}{$name}.css'>" ) === $tag, "Printed late for a {$who}, {$name}.css is " . ( $in_page ? 'a text in the page' : 'a file' ) . ' (got ' . substr( $tag, 0, 90 ) . ').' );
	}
}
$page_css_theme = '';
array_map( 'unlink', array_keys( $written ) );
foreach ( array( '/gutenkit-blocks-addon/build', '/gutenkit-blocks-addon', '/theme/assets/css/generated', '/theme/assets/css', '/theme/assets', '/theme', '' ) as $folder ) { rmdir( WP_PLUGIN_DIR . $folder ); }

/* ------------------------------------------------------------------- Scripts ---- */

$state = array();
page_css_reset();
lunara_enqueue_editorial_dynamics();
lunara_header_command_assets();
lunara_live_search_enqueue();
page_css_assert( array_fill_keys( array( 'lunara-editorial-dynamics', 'lunara-header', 'lunara-live-search' ), array( 'strategy' => 'defer' ) ) === $page_css_scripts, 'No script of the header or the search holds the page (got ' . json_encode( $page_css_scripts ) . ').' );

echo "Page CSS: {$checks} checks passed.\n";
