<?php
/**
 * The page that tests/edition-shell-browser-runtime.js opens in a browser.
 *
 * It renders a generic Page with the real edition shell, the way WordPress
 * does, and prints the result as JSON: the document, and the script that
 * keeps an administrator inside the edition preview.
 *
 * This file is a helper. The test runner skips files that end in -fixture.php.
 */

declare( strict_types=1 );

require __DIR__ . '/edition-shell-fixture.php';

// The data helpers of the classic header and footer, with the menu of the live site.
function lunara_header_nav_links() {
	return array(
		array( 'label' => 'Reviews', 'url' => home_url( '/reviews/' ) ),
		array( 'label' => 'Journal', 'url' => home_url( '/journal/' ) ),
		array( 'label' => 'Oscars', 'url' => home_url( '/oscars/' ) ),
		array( 'label' => 'The Debrief', 'url' => home_url( '/debrief/' ) ),
		array( 'label' => 'About', 'url' => home_url( '/about/' ) ),
	);
}
function lunara_header_link_current( $url ) {
	return home_url( '/journal/' ) === $url ? 'page' : '';
}
function lunara_search_command_url() {
	return home_url( '/search/' );
}
function lunara_site_studio_footer_navigation_resolved_columns() {
	return array(
		'editorial' => array(
			array( 'label' => 'Reviews', 'url' => home_url( '/reviews/' ) ),
			array( 'label' => 'Journal', 'url' => home_url( '/journal/' ) ),
		),
		'oscars'    => array(
			array( 'label' => 'Oscars portal', 'url' => home_url( '/oscars/' ) ),
		),
		'utility'   => array(
			array( 'label' => 'Contact', 'url' => home_url( '/contact/' ) ),
			array( 'label' => 'Editorial policy', 'url' => home_url( '/editorial-policy/' ) ),
		),
	);
}
function lunara_site_studio_footer_spec() {
	return array(
		'columns' => array(
			'editorial' => array( 'mod' => 'lunara_footer_col1_heading', 'default' => '' ),
			'oscars'    => array( 'mod' => 'lunara_footer_col2_heading', 'default' => '' ),
			'utility'   => array( 'mod' => 'lunara_footer_col3_heading', 'default' => '' ),
		),
	);
}

$theme = dirname( __DIR__ );
$GLOBALS['edition_test']['theme_dir']  = $theme;
$GLOBALS['edition_test']['parent_dir'] = edition_test_make_dir( array( 'index.php' => '<?php' ) );
edition_test_load();
$edition = lunara_edition_names()[1];

$GLOBALS['edition_shell']['privacy_url'] = home_url( '/privacy/' );
$GLOBALS['edition_shell']['content']     = '<p>Write to the editor. <a href="' . home_url( '/editorial-policy/' ) . '">Read the editorial policy</a> first.</p>' . str_repeat( '<p>The desk reads every letter.</p>', 40 );
$html = edition_shell_render(
	$theme,
	$edition,
	'page.php',
	array(
		'mods' => array(
			'lunara_footer_col1_heading' => 'Editorial',
			'lunara_footer_col2_heading' => 'Awards',
			'lunara_footer_col3_heading' => 'Desk',
		),
	)
);

// The preview script, as an administrator gets it in the footer of a preview.
edition_test_reset_state();
$GLOBALS['edition_test']['logged_in'] = true;
$GLOBALS['edition_test']['caps']      = array( 'manage_options' );
$_GET = array( lunara_edition_query_arg() => $edition );
lunara_edition();
ob_start();
lunara_edition_print_preview_script();
$preview_script = (string) ob_get_clean();

echo json_encode(
	array(
		'html'           => $html,
		'preview_script' => $preview_script,
		'preview_key'    => lunara_edition_query_arg(),
		'preview_value'  => $edition,
		'theme_uri'      => get_stylesheet_directory_uri(),
		'home'           => home_url( '/' ),
	)
);
