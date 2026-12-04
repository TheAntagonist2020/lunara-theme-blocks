<?php
// Each invocation boots WordPress in a new process, as a separate request would.
if ( PHP_SAPI !== 'cli' || count( $argv ) !== 4 ) { exit(1); }
list( , $site, $case, $stage ) = $argv;
if ( ! in_array( $case, array( 'combined', 'standalone-first', 'journal-first', 'separate-drafts' ), true ) ) { exit(1); }
define( 'LUNARA_SMOKE_DB', $case );
if ( 'install' === $stage ) { define( 'WP_INSTALLING', true ); }
$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
require $site . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
function smoke_check( $ok, $label ) {
    if ( ! $ok ) { throw new RuntimeException( $label ); }
    $GLOBALS['smoke_checks'] = 1 + ( $GLOBALS['smoke_checks'] ?? 0 );
}
$core = 'lunara-core/lunara-core.php';
$journal = 'lunara-journal/lunara-journal-foundation.php';
$legacy = ( 'standalone-first' === $case ? 'aaa-dispatch' : 'zzz-dispatch' ) . '/lunara-dispatch.php';
if ( 'separate-drafts' === $case ) {
    $journal = 'separate-foundation/lunara-journal-foundation.php';
    $legacy = 'separate-dispatch/lunara-dispatch.php';
}
if ( 'install' === $stage ) {
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    smoke_check( ! is_blog_installed(), 'Expected a fresh WordPress database' );
    $installed = wp_install( 'Local LUNARA verification', 'test-admin', 'test@example.invalid', false, '', wp_generate_password( 32 ) );
    smoke_check( ! empty( $installed['user_id'] ), 'WordPress install' );
    switch_theme( 'lunara-theme-blocks' );
    exit(0);
}
if ( 'activate' === $stage ) {
    // An existing standalone is active when the combined Journal is introduced.
    $files = ( 'combined' === $case ) ? array( $core, $journal ) : array( $core, $legacy, $journal );
    foreach ( $files as $file ) {
        $result = activate_plugin( $file );
        smoke_check( ! is_wp_error( $result ), 'Activation of ' . $file . ( is_wp_error( $result ) ? ' — ' . $result->get_error_message() : '' ) );
    }
    exit(0);
}
if ( 'deactivate-legacy' === $stage ) {
    smoke_check( ! LUNARA_JOURNAL_BUNDLED_DISPATCH && false !== wp_next_scheduled( 'lunara_dispatch_scheduled' ), 'Standalone initially owns the schedule' );
    update_option( 'lunara_dispatch_pitch_mode', '1' );
    deactivate_plugins( $legacy );
    smoke_check( ! is_plugin_active( $legacy ) && false === wp_next_scheduled( 'lunara_dispatch_scheduled' ), 'Standalone relinquished its schedule' );
    exit(0);
}
if ( 'verify-handoff' === $stage ) {
    smoke_check( LUNARA_JOURNAL_BUNDLED_DISPATCH && plugin_basename( LUNARA_DISPATCH_FILE ) === $journal, 'Journal takes over the worker' );
    $events = 0;
    foreach ( _get_cron_array() as $timestamp => $hooks ) {
        $events += count( $hooks['lunara_dispatch_scheduled'] ?? array() );
    }
    smoke_check( $events === 1 && false !== wp_next_scheduled( 'lunara_dispatch_scheduled' ), 'Exactly one scheduled event after handoff' );
    smoke_check( '1' === get_option( 'lunara_dispatch_pitch_mode' ), 'Saved Dispatch setting preserved' );
    smoke_check( count( lunara_control_desk_journal_plugins() ) === 1, 'Control Desk reports the handoff' );
    echo "$case: next-request handoff passed\n";
    exit(0);
}
if ( 'verify' !== $stage ) { exit(1); }
$combined = 'combined' === $case;
if ( $combined ) {
    require __DIR__ . '/home-artwork.php';
}

smoke_check( get_stylesheet() === 'lunara-theme-blocks' && is_plugin_active( $core ) && is_plugin_active( $journal ), 'Theme and plugin drafts active' );
smoke_check( ! function_exists( 'get_field' ) && ! defined( 'ACF_VERSION' ), 'ACF absent' );
smoke_check( post_type_exists( 'journal' ), 'Journal post type registered' );
$bundled = defined( 'LUNARA_JOURNAL_BUNDLED_DISPATCH' ) && LUNARA_JOURNAL_BUNDLED_DISPATCH;
smoke_check( $bundled === $combined && class_exists( 'Lunara_Dispatch_Plugin', false ), 'Dispatch provider selected' );
smoke_check( plugin_basename( LUNARA_DISPATCH_FILE ) === ( $combined ? $journal : $legacy ), 'Dispatch provider is the expected real plugin entry point' );
$cards = lunara_control_desk_journal_plugins();
smoke_check( count( $cards ) === ( $combined ? 1 : 2 ), 'Control Desk repository count' );
smoke_check( $cards[0]['file'] === LUNARA_JOURNAL_FOUNDATION_FILE && ( $combined || $cards[1]['file'] === LUNARA_DISPATCH_FILE ), 'Control Desk identifies each active entry file' );
$row = array( 'provider_name' => 'Local Cinema', 'access_type' => 'rent', 'url' => 'https://example.org/watch' );
$id = wp_insert_post( array( 'post_title' => 'Local film fixture', 'post_type' => 'movie', 'post_status' => 'draft' ), true );
smoke_check( ! is_wp_error( $id ) && $id > 0, 'Film fixture' );
Lunara_Entity_Meta::set_rows( $id, 'where_to_watch', array( $row ) );
smoke_check( lunara_entity_where_to_watch_rows( $id ) === array( $row ), 'Core write to theme Where to Watch read' );
$entry = wp_insert_post( array( 'post_title' => 'Local Journal fixture', 'post_type' => 'journal', 'post_status' => 'draft' ), true );
smoke_check( ! is_wp_error( $entry ) && $entry > 0, 'Journal fixture' );
update_post_meta( $entry, 'journal_source_items', '1' );
update_post_meta( $entry, 'journal_source_items_0_source_url', 'https://example.org/old' );
smoke_check( ( lunara_get_journal_source_rows( $entry )[0]['source_url'] ?? '' ) === 'https://example.org/old', 'Legacy Journal source read' );
Lunara_Journal_Fields::set( $entry, 'journal_source_items', array( array( 'source_url' => 'https://example.org/new', 'source_publication' => 'Local News' ) ) );
smoke_check( ( lunara_get_journal_source_rows( $entry )[0]['source_url'] ?? '' ) === 'https://example.org/new', 'Native Journal save to theme source read' );
$response = rest_do_request( new WP_REST_Request( 'GET', '/lunara/v1/journal/pulse' ) );
$pulse = $response->get_data();
smoke_check( $response->get_status() === 200 && true === ( $pulse['fields_native'] ?? null ) && false === ( $pulse['acf_loaded'] ?? null ), 'Public Journal pulse with native fields' );
smoke_check( ( $pulse['autopublish_mode'] ?? null ) === 'dry-run' && get_post_status( $entry ) === 'draft', 'Publishing defaults preserved' );
if ( $combined || 'separate-drafts' === $case ) {
    smoke_check( ! empty( $pulse['dispatch'] ), 'Dispatch contributes to the public pulse' );
}
if ( $combined ) {
    $refused = activate_plugin( $legacy );
    smoke_check( is_wp_error( $refused ) && 'lunara_journal_dispatch_already_bundled' === $refused->get_error_code() && ! is_plugin_active( $legacy ), 'Redundant standalone activation is refused before it can cause a fatal' );
}
echo "$case: " . $GLOBALS['smoke_checks'] . " WordPress checks passed\n";
