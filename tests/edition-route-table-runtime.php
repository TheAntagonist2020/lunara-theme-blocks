<?php
/**
 * Completeness contract for the edition route table (inc/edition.php).
 *
 * A route engineer adds an edition template and a stylesheet, and changes no
 * shared file. That works only when the table is complete and true:
 *
 * - every root template of the theme has a row, so a new template cannot be
 *   forgotten;
 * - no row and no alias names a template that does not exist;
 * - every sheet slug is a clean key, and none takes a reserved name;
 * - a template for one entry keeps the block CSS;
 * - an alias and its target share one slug;
 * - every file in an edition folder is one the router can reach;
 * - every helper file and stylesheet of one template has its edition template;
 * - every edition folder has both shell files.
 *
 * Run: php tests/edition-route-table-runtime.php
 */

declare( strict_types=1 );

require __DIR__ . '/edition-fixture.php';

$theme = dirname( __DIR__ );
$GLOBALS['edition_test']['theme_dir'] = $theme;
edition_test_load();

/**
 * Root PHP files that WordPress never selects as the template of a request:
 * the shell parts, the standard template parts and the theme bootstrap with
 * the root files that it requires.
 */
function edition_test_is_template( string $name, string $bootstrap_source ): bool {
	if ( preg_match( '/^(header|footer|sidebar)(-[a-z0-9_-]+)?\.php$/', $name ) ) {
		return false;
	}
	if ( in_array( $name, array( 'functions.php', 'comments.php', 'searchform.php' ), true ) ) {
		return false;
	}

	// A root file that the bootstrap loads with require or include is not a template.
	return 1 !== preg_match( '/\b(require|include)(_once)?\b[^;]*[\'"]\/' . preg_quote( $name, '/' ) . '[\'"]/', $bootstrap_source );
}

$bootstrap = (string) file_get_contents( $theme . '/functions.php' );
$templates = array();
foreach ( glob( $theme . '/*.php' ) as $file ) {
	if ( edition_test_is_template( basename( $file ), $bootstrap ) ) {
		$templates[] = basename( $file );
	}
}
edition_assert( count( $templates ) > 10, 'the theme root templates were found' );
edition_assert( in_array( 'index.php', $templates, true ) && ! in_array( 'header.php', $templates, true ) && ! in_array( 'functions-loader.php', $templates, true ), 'templates are told apart from the shell and the bootstrap' );

$table = lunara_edition_route_table();

// Every root template has a row.
$missing = array_values( array_diff( $templates, array_keys( $table ) ) );
edition_assert( array() === $missing, 'every root template has a row in lunara_edition_route_table(). Missing: ' . implode( ', ', $missing ) );

// No row names a template that does not exist.
$stale = array_values( array_diff( array_keys( $table ), $templates ) );
edition_assert( array() === $stale, 'every row names a root template. Stale: ' . implode( ', ', $stale ) );

// Every slug is a clean key, and the lookup agrees with the table.
foreach ( $table as $name => $slug ) {
	edition_assert( is_string( $slug ) && 1 === preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ), "the slug of {$name} is a clean key" );
	edition_assert( $slug === lunara_edition_slug_for_template( $name ), "the slug lookup agrees with the table for {$name}" );
	edition_assert( $slug === lunara_edition_slug_for_template( $theme . '/' . $name ), "the slug lookup takes a full path for {$name}" );
	edition_assert( ! lunara_edition_slug_is_reserved( $slug ), "the slug of {$name} is not a reserved name" );
}
edition_assert( '' !== lunara_edition_slug_for_template( 'a-template-of-the-future.php' ), 'a template without a row still gets a slug' );

// The slugs of routes without post content exist in the table.
foreach ( lunara_edition_slugs_without_content() as $slug ) {
	edition_assert( in_array( $slug, $table, true ), "the slug without post content is a real slug: {$slug}" );
}

// A template for one entry prints post content, so its slug keeps the block CSS.
foreach ( $templates as $name ) {
	if ( 1 === preg_match( '/^(single(-[a-z0-9_]+)?|page|index)\.php$/', $name ) ) {
		edition_assert( ! in_array( $table[ $name ], lunara_edition_slugs_without_content(), true ), "a template for one entry keeps the block CSS: {$name}" );
	}
}

// Aliases.
$aliases = lunara_edition_template_aliases();
foreach ( $aliases as $from => $to ) {
	edition_assert( in_array( $from, $templates, true ), "the alias source is a root template: {$from}" );
	edition_assert( in_array( $to, $templates, true ), "the alias target is a root template: {$to}" );
	edition_assert( ! isset( $aliases[ $to ] ), "the alias target is not an alias itself: {$to}" );
	edition_assert( $table[ $from ] === $table[ $to ], "an alias and its target share one slug: {$from}" );
	$source = (string) file_get_contents( $theme . '/' . $from );
	edition_assert( false !== strpos( $source, $to ), "the classic alias source really loads its target: {$from}" );
}

// Templates that stay classic for good.
foreach ( lunara_edition_stays_classic() as $name ) {
	edition_assert( in_array( $name, $templates, true ), "a template that stays classic is a root template: {$name}" );
}

// Every edition folder: both shell files, and only files that the router can reach.
$editions = array_values( array_diff( lunara_edition_names(), array( 'classic' ) ) );
edition_assert( array() !== $editions, 'one edition besides classic exists' );
foreach ( $editions as $edition ) {
	$dir = lunara_edition_dir( $edition );
	edition_assert( is_dir( $dir ), "the edition folder exists: {$edition}" );
	edition_assert( lunara_edition_has_shell( $edition ), "the edition has its header and footer files: {$edition}" );
	foreach ( glob( $dir . '*.php' ) as $file ) {
		$name = basename( $file );
		if ( in_array( $name, array( 'header.php', 'footer.php' ), true ) ) {
			continue;
		}
		edition_assert( in_array( $name, $templates, true ), "the edition file matches a root template: {$name}" );
		edition_assert( ! isset( $aliases[ $name ] ), "the edition file is not shadowed by an alias: {$name}" );
		edition_assert( realpath( $file ) === realpath( lunara_edition_template_file( $name, $edition ) ), "the router reaches the edition file: {$name}" );
	}
	// A template without an edition file stays classic.
	foreach ( $templates as $name ) {
		$target = isset( $aliases[ $name ] ) ? $aliases[ $name ] : $name;
		if ( ! is_file( $dir . $target ) ) {
			edition_assert( '' === lunara_edition_template_file( $name, $edition ), "no edition file means classic: {$name}" );
		}
	}
}

// The helper folder exists, so a route engineer only adds a file.
edition_assert( is_dir( $theme . '/inc/edition' ), 'the folder for route helpers exists' );
edition_assert( is_file( lunara_edition_loader_path() ), 'the loader file exists' );

// A helper file or a stylesheet of one template loads only with its edition template.
$edition_templates = array();
foreach ( $editions as $edition ) {
	foreach ( glob( lunara_edition_dir( $edition ) . '*.php' ) as $file ) {
		$edition_templates[ sanitize_key( basename( $file, '.php' ) ) ] = true;
	}
}
unset( $edition_templates['header'], $edition_templates['footer'] );
$own_files = array_merge( (array) glob( $theme . '/inc/edition/template-*.php' ), (array) glob( $theme . '/assets/css/lunara-edition-template-*.css' ) );
foreach ( $own_files as $file ) {
	$name = preg_replace( '/^(lunara-edition-)?template-|\.(php|css)$/', '', basename( $file ) );
	edition_assert( isset( $edition_templates[ $name ] ), 'a file for one template has its edition template: ' . basename( $file ) );
}
// A browser can ask for a helper file by its URL. The file then runs alone, and must print nothing.
foreach ( (array) glob( $theme . '/inc/edition/*.php' ) as $file ) {
	$lines = array();
	$exit  = 1;
	exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $file ) . ' 2>&1', $lines, $exit );
	edition_assert( 0 === $exit && array() === $lines, 'a helper file prints nothing on a direct request: ' . basename( $file ) );
}

edition_done( 'Edition route table' );
