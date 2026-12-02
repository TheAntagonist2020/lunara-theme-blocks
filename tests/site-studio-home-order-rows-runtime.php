<?php
/**
 * Every row of Site Studio's Homepage order has a name.
 *
 * Run: php tests/site-studio-home-order-rows-runtime.php
 *
 * The real row renderer from inc/site-studio.php runs with the real section
 * registry from inc/helpers.php and the real block map from
 * inc/home-blocks.php, which is where Site Studio takes its slugs. The block
 * map holds The Running Order and the Oscar Ledger band; the renderer used to
 * ask a list of six lanes for them, so PHP warned and the two rows printed
 * with no name. A PHP warning or notice fails the test.
 */
require __DIR__ . '/field-plugin-free-fixture.php';

set_error_handler(
	function ( $severity, $message, $file, $line ) {
		fwrite( STDERR, 'FAIL: PHP reported "' . $message . "\"\n" );
		exit( 1 );
	}
);

function __( $text ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_html__( $text ) { return esc_html( $text ); }
function lunara_site_studio_render_home_section_editor( $slug ) {}

fpf_extract( 'inc/helpers.php', 'lunara_get_home_section_registry' );
fpf_extract( 'inc/home-blocks.php', 'lunara_home_section_block_map' );
fpf_extract( 'inc/site-studio-adapters.php', 'lunara_site_studio_homepage_slugs' );
foreach ( array( 'lunara_site_studio_homepage_specs', 'lunara_site_studio_homepage_labels', 'lunara_site_studio_render_home_order' ) as $home_order_function ) {
	fpf_extract( 'inc/site-studio.php', $home_order_function );
}

$slugs    = lunara_site_studio_homepage_slugs();
$registry = lunara_get_home_section_registry();
$state    = array( 'desktop_order' => $slugs, 'visibility' => array_fill_keys( $slugs, true ) );
$state['visibility'][ $slugs[1] ] = false;

ob_start();
lunara_site_studio_render_home_order( $state );
$html = (string) ob_get_clean();

$dom = new DOMDocument();
@$dom->loadHTML( '<?xml encoding="UTF-8"><div>' . $html . '</div>' );
$xpath = new DOMXPath( $dom );
$rows  = $xpath->query( '//*[@data-home-row]' );

fpf_check( in_array( 'featured', $slugs, true ) && in_array( 'ledger', $slugs, true ), 'Site Studio orders The Running Order and the Oscar Ledger band.' );
fpf_check( count( $slugs ) === $rows->length, 'Each slug in the order prints one row.' );

foreach ( $rows as $index => $row ) {
	$slug   = $row->getAttribute( 'data-slug' );
	$name   = trim( $xpath->query( './/strong', $row )->item( 0 )->textContent );
	$toggle = $xpath->query( './/input[@type="checkbox"]', $row )->item( 0 );
	fpf_check( $slugs[ $index ] === $slug, 'Rows keep the order of the state: ' . $slug );
	fpf_check( '' !== $name && $registry[ $slug ]['label'] === $name, 'The row for ' . $slug . ' prints its registry name.' );
	fpf_check( false !== strpos( $toggle->parentNode->textContent, $registry[ $slug ]['toggle_label'] ), 'Its checkbox prints its registry label.' );
	fpf_check( $toggle->hasAttribute( 'checked' ) === $state['visibility'][ $slug ], 'Its checkbox follows the stored visibility.' );
	fpf_check( 'Move ' . $name . ' earlier' === $xpath->query( './/button[@data-move="earlier"]', $row )->item( 0 )->getAttribute( 'aria-label' ), 'Its move button names the row.' );
}

// A slug with no registry entry still gets a name, and the six managed lanes are unchanged.
ob_start();
lunara_site_studio_render_home_order( array( 'desktop_order' => array( 'hero', 'not-in-registry' ), 'visibility' => array() ) );
$html = (string) ob_get_clean();
fpf_check( false !== strpos( $html, '<strong>Not In Registry</strong>' ), 'An unknown slug prints a readable name.' );
fpf_check( array( 'hero', 'latest-reviews', 'pairing-desk', 'dispatch', 'oscar-picks', 'oscar-facts' ) === array_keys( lunara_site_studio_homepage_labels() ), 'The lanes the presets manage are the same six.' );

fpf_summary( 'Site Studio Homepage order rows' );
