<?php
/**
 * Release gate: the edition is complete.
 *
 * The edition can go live only as a whole. A page type without an edition
 * template keeps the classic design, and the site then shows two designs.
 * This gate reads the real theme folder and fails when:
 *
 * - a shell file or the base stylesheet of an edition is missing;
 * - a required template has no edition file (the required set is
 *   lunara_edition_required_templates(): every template of the route table);
 * - the stylesheet of a page type that the route table names is missing;
 * - an edition folder holds a template file that the route table does not
 *   reach.
 *
 * It uses the same rule as the owner screen (lunara_edition_flip_blockers()),
 * so the gate and the "Make the edition live" button agree.
 *
 * The file name ends in -cases.php while the route engineers still add
 * templates: the test runner skips it. Rename it to
 * tests/edition-gate-complete-runtime.php when every template exists. From
 * then on the runner holds the edition complete.
 *
 * Run: php tests/edition-gate-complete-cases.php
 */

declare( strict_types=1 );

require __DIR__ . '/edition-fixture.php';

$theme = dirname( __DIR__ );
$GLOBALS['edition_test']['theme_dir'] = $theme;
edition_test_load();
require $theme . '/inc/edition-admin.php';

$failures = array();
$checks   = 0;

$editions = array_values( array_diff( lunara_edition_names(), array( 'classic' ) ) );
edition_assert( array() !== $editions, 'one edition besides classic exists' );

foreach ( $editions as $edition ) {
	$required = lunara_edition_required_templates( $edition );
	$table    = lunara_edition_route_table();
	edition_assert( array_keys( $table ) === $required, 'the required set is every template of the route table' );

	// The same rule as the owner screen. The plugin fact belongs to the site, not to the theme folder.
	foreach ( lunara_edition_flip_blockers( $edition ) as $blocker ) {
		if ( 'ledger' !== $blocker['kind'] ) {
			$failures[] = "edition {$edition}: " . $blocker['text'];
		}
	}
	$checks += 2 + count( $required ) + count( array_unique( array_values( $table ) ) );

	// Each required template resolves to a file inside the edition folder.
	$reached = array();
	foreach ( $required as $name ) {
		$file = lunara_edition_template_file( $name, $edition );
		if ( '' !== $file ) {
			$reached[ realpath( $file ) ] = true;
		}
	}

	// No edition file is out of reach of the route table.
	foreach ( (array) glob( lunara_edition_dir( $edition ) . '*.php' ) as $file ) {
		++$checks;
		$name = basename( (string) $file );
		if ( in_array( $name, array( 'header.php', 'footer.php' ), true ) ) {
			continue;
		}
		if ( ! isset( $reached[ realpath( (string) $file ) ] ) ) {
			$failures[] = "edition {$edition}: the file edition-{$edition}/{$name} exists, but no row of the route table reaches it.";
		}
	}
}

if ( array() !== $failures ) {
	foreach ( $failures as $failure ) {
		fwrite( STDERR, "FAIL: {$failure}\n" );
	}
	fwrite( STDERR, 'Edition completeness: ' . count( $failures ) . ( 1 === count( $failures ) ? " part is not ready.\n" : " parts are not ready.\n" ) );
	exit( 1 );
}

$GLOBALS['edition_checks'] += $checks;
edition_done( 'Edition completeness' );
