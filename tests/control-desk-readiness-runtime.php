<?php
/** Run: php tests/control-desk-readiness-runtime.php */
define( 'ABSPATH', __DIR__ . '/' );

function readiness_assert( $condition, $message ) {
    if ( ! $condition ) {
        throw new RuntimeException( "Control Desk readiness: $message" );
    }
}

function add_action() {}
function __( $text ) { return $text; }
function trailingslashit( $path ) { return rtrim( $path, '/\\' ) . '/'; }
function sanitize_text_field( $value ) { return $value; }
function get_option( $name, $default = false ) {
    return array(
        'lunara_journal_foundation_deploy_commit' => 'aaa1111',
        'lunara_dispatch_deploy_commit'           => 'bbb2222',
    )[ $name ] ?? $default;
}
function get_stylesheet_directory() { return dirname( __DIR__ ); }
function get_file_data() { return array( 'Version' => 'installed-but-inactive' ); }
function wp_get_theme() {
    return new class {
        public function get( $key ) { return 'test'; }
        public function parent() { return null; }
    };
}
function get_stylesheet() { return 'test-theme'; }
function get_template() { return 'test-parent'; }
function is_plugin_active() { return false; }
function post_type_exists() { return false; }
function taxonomy_exists() { return false; }
function wp_using_ext_object_cache() { return false; }

require dirname( __DIR__ ) . '/inc/control-desk.php';

$mode = $argv[1] ?? '';
if ( '' === $mode ) {
    // WordPress defines immutable constants during plugin loading. Isolate each request.
    foreach ( array( 'inactive', 'standalone', 'legacy', 'coexist', 'bundled' ) as $case ) {
        passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' ' . $case, $status );
        if ( 0 !== $status ) {
            exit( $status );
        }
    }
    echo "Control Desk readiness passed in five plugin configurations.\n";
    return;
}

$dir = sys_get_temp_dir() . '/lunara-readiness-' . bin2hex( random_bytes( 8 ) );
define( 'WP_PLUGIN_DIR', $dir );
mkdir( $dir . '/lunara-dispatch', 0777, true );
$installed_file = $dir . '/lunara-dispatch/lunara-dispatch.php';
$journal_file   = $dir . '/journal-copy.php';
$dispatch_file  = $dir . '/active-separate-copy.php';
register_shutdown_function( static function () use ( $dir, $installed_file, $journal_file, $dispatch_file ) {
    foreach ( array( $installed_file, $journal_file, $dispatch_file ) as $file ) {
        if ( is_file( $file ) ) {
            unlink( $file );
        }
    }
    rmdir( $dir . '/lunara-dispatch' );
    rmdir( $dir );
} );
// A stale standalone copy and its deploy record exist even when nothing is active.
file_put_contents( $installed_file, 'unused copy at the old location' );
file_put_contents( $journal_file, 'active journal entry' );
file_put_contents( $dispatch_file, 'active standalone dispatch entry' );

$bundled = 'bundled' === $mode;
$journal = in_array( $mode, array( 'legacy', 'coexist', 'bundled' ), true );
$dispatch = in_array( $mode, array( 'legacy', 'coexist', 'standalone' ), true );
if ( $journal ) {
    define( 'LUNARA_JOURNAL_FOUNDATION_FILE', $journal_file );
    define( 'LUNARA_JOURNAL_FOUNDATION_VERSION', 'journal-test' );
}
if ( $dispatch || $bundled ) {
    define( 'LUNARA_DISPATCH_FILE', $bundled ? $journal_file : $dispatch_file );
    define( 'LUNARA_DISPATCH_VERSION', $bundled ? LUNARA_JOURNAL_FOUNDATION_VERSION : 'dispatch-test' );
}
if ( $bundled || 'coexist' === $mode ) {
    define( 'LUNARA_JOURNAL_BUNDLED_DISPATCH', $bundled );
}

$seam  = LUNARA_OSCARS_LEDGER_SEAM;
$parts = array_map( 'intval', explode( '.', $seam ) );
$below = implode( '.', array( $parts[0], $parts[1], max( 0, $parts[2] - 1 ) ) );
if ( $below === $seam ) { $below = implode( '.', array( $parts[0], max( 0, $parts[1] - 1 ), 99 ) ); }
$patch_above = implode( '.', array( $parts[0], $parts[1], $parts[2] + 28 ) );
$minor_above = implode( '.', array( $parts[0], $parts[1] + 1, 0 ) );
$major_above = implode( '.', array( $parts[0] + 1, 0, 0 ) );
readiness_assert( 'needs' === lunara_control_desk_oscars_plugin_state( '' ), 'no plugin reads needs' );
readiness_assert( 'needs' === lunara_control_desk_oscars_plugin_state( null ), 'a null version reads needs' );
readiness_assert( 'weak' === lunara_control_desk_oscars_plugin_state( $below ), "a build below the seam ($below) reads weak" );
readiness_assert( 'ready' === lunara_control_desk_oscars_plugin_state( $seam ), "the seam itself ($seam) reads ready" );
readiness_assert( 'ready' === lunara_control_desk_oscars_plugin_state( $patch_above ), "a patch release above the seam ($patch_above) reads ready" );
readiness_assert( 'ready' === lunara_control_desk_oscars_plugin_state( $minor_above ), "a minor release above the seam ($minor_above) reads ready" );
readiness_assert( 'ready' === lunara_control_desk_oscars_plugin_state( $major_above ), "a major release above the seam ($major_above) reads ready" );
readiness_assert( 'ready' === lunara_control_desk_oscars_plugin_state( " $seam " ), 'whitespace around the version is ignored' );

$system = array_column( lunara_control_desk_get_system_status(), null, 'label' );
readiness_assert( 'needs' === $system['Academy Awards plugin']['state'], 'an absent Oscars plugin needs attention' );
define( 'AAT_VERSION', $minor_above );
$system = array_column( lunara_control_desk_get_system_status(), null, 'label' );
readiness_assert( 'ready' === $system['Academy Awards plugin']['state'], 'a newer active Oscars plugin is ready' );

$owner         = 'TheAntagonist2020/';
$journal_repo  = $owner . 'lunara-plugin-journal-foundation';
$dispatch_repo = $owner . 'lunara-plugin-dispatch';
$map = array_column( lunara_control_desk_get_source_status(), 'value' );
$expected = array( 'lunara-theme-blocks', 'lunara-plugin-core', 'lunara-plugin-oscars-ledger',
    'lunara-plugin-ai-assistant-classic', 'lunara-plugin-imdb-guard', 'lunara-plugin-journal-foundation' );
if ( ! $bundled ) {
    $expected[] = 'lunara-plugin-dispatch';
}
$expected = array_map( static function ( $name ) use ( $owner ) { return $owner . $name; }, $expected );
sort( $expected );
sort( $map );
readiness_assert( $map === $expected, "$mode source map lists each repository once" );

$cards = array_column( lunara_control_desk_get_source_control_status(), null, 'label' );
$label = $bundled ? 'Live Journal (includes Dispatch)' : 'Live Journal';
readiness_assert( isset( $cards[ $label ] ), "$mode identifies the Journal runtime" );
readiness_assert( isset( $cards['Live Standalone Dispatch'] ) === ! $bundled, "$mode lists standalone Dispatch only when separate" );

function check_readiness_card( $card, $repo, $active, $version, $file, $commit ) {
    readiness_assert( false !== strpos( $card['note'], $repo ), "$repo on its own live card" );
    if ( ! $active ) {
        readiness_assert( 'weak' === $card['state'] && 'Not active' === $card['value'], "$repo ignores installed files and stale commits" );
        return;
    }
    $hash = substr( hash_file( 'sha256', $file ), 0, 12 );
    readiness_assert( 'ready' === $card['state'], "$repo active and readable" );
    readiness_assert( "version $version · commit $commit · SHA256 $hash" === $card['value'], "$repo uses its loaded version, commit and entry file" );
}
check_readiness_card( $cards[ $label ], $journal_repo, $journal, 'journal-test', $journal_file, 'aaa1111' );
if ( ! $bundled ) {
    check_readiness_card( $cards['Live Standalone Dispatch'], $dispatch_repo, $dispatch, 'dispatch-test', $dispatch_file, 'bbb2222' );
}
echo "Passed $mode.\n";
