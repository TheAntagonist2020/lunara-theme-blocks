<?php
/**
 * Behavior contract for the owner switch (inc/edition-admin.php).
 *
 * The owner turns the 2027 edition on and off on one screen. These checks hold
 * the promises that make that safe:
 *
 * - only lunara_edition_set() writes the switch, and only a known value;
 * - it fires "lunara_edition_switched" with the old and the new value, once
 *   for each real change, and it clears no cache;
 * - the last change (time, user, from, to) is kept in one option that is not
 *   autoloaded;
 * - a request without the capability or without the nonce changes nothing;
 * - an unknown value changes nothing;
 * - the edition cannot go live while a required template, its stylesheet or
 *   the shell is missing, and the refusal names the missing part;
 * - the way back to classic is open in every state;
 * - the forms that the screen prints are the forms that the server accepts;
 * - the screen escapes every value that it prints.
 *
 * Run: php tests/edition-admin-runtime.php
 */

declare( strict_types=1 );

require __DIR__ . '/edition-fixture.php';

/* ---- WordPress functions that the owner switch calls --------------------- */

$GLOBALS['edition_admin'] = array(
	'options'     => array(),
	'autoload'    => array(),
	'mod_writes'  => array(),
	'cache_calls' => array(),
	'switched'    => array(),
	'pages'       => array(),
	'user_id'     => 7,
	'user_name'   => 'Owner',
);

function set_theme_mod( $name, $value ) {
	$GLOBALS['edition_test']['mods'][ $name ] = $value;
	$GLOBALS['edition_admin']['mod_writes'][] = 'set ' . $name . '=' . $value;

	return true;
}

function remove_theme_mod( $name ) {
	unset( $GLOBALS['edition_test']['mods'][ $name ] );
	$GLOBALS['edition_admin']['mod_writes'][] = 'remove ' . $name;
}

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['edition_admin']['options'] ) ? $GLOBALS['edition_admin']['options'][ $name ] : $default;
}

function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['edition_admin']['options'][ $name ]  = $value;
	$GLOBALS['edition_admin']['autoload'][ $name ] = $autoload;

	return true;
}

function get_current_user_id() {
	return is_user_logged_in() ? $GLOBALS['edition_admin']['user_id'] : 0;
}

function get_userdata( $user_id ) {
	return (object) array(
		'ID'           => (int) $user_id,
		'display_name' => $GLOBALS['edition_admin']['user_name'],
	);
}

function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
}

function home_url( $path = '' ) {
	return 'https://example.test' . (string) $path;
}

function wp_date( $format, $time = null ) {
	return gmdate( (string) $format, (int) $time );
}

function wp_timezone_string() {
	return 'UTC';
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function _n( $single, $plural, $number, $domain = 'default' ) {
	return 1 === (int) $number ? $single : $plural;
}

function add_theme_page( $page_title, $menu_title, $capability, $slug, $callback = '' ) {
	$GLOBALS['edition_admin']['pages'][ $slug ] = array(
		'capability' => $capability,
		'callback'   => $callback,
	);

	return 'appearance_page_' . $slug;
}

/** The request ended, as wp_die() ends it. */
class Edition_Admin_Test_Died extends RuntimeException {}

function wp_die( $message = '', $title = '', $args = array() ) {
	throw new Edition_Admin_Test_Died( (string) $message, is_array( $args ) && isset( $args['response'] ) ? (int) $args['response'] : 500 );
}

/** A nonce belongs to one action. The stand-in derives it from the action name. */
function edition_admin_test_nonce( $action ): string {
	return 'nonce-' . md5( 'test-salt|' . $action );
}

function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
	echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( edition_admin_test_nonce( $action ) ) . '">';
}

function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) {
	$sent = isset( $_REQUEST[ $query_arg ] ) && is_string( $_REQUEST[ $query_arg ] ) ? $_REQUEST[ $query_arg ] : '';
	if ( ! hash_equals( edition_admin_test_nonce( $action ), $sent ) ) {
		wp_die( 'The link expired.', '', array( 'response' => 403 ) );
	}

	return 1;
}

/*
 * Cache calls. The owner switch must make none of them. A call to a cache
 * function that is not in this list is a fatal error, so it cannot pass.
 */
foreach ( array( 'wp_cache_flush', 'wp_cache_flush_group', 'wp_cache_flush_runtime', 'wp_cache_delete', 'delete_transient', 'delete_site_transient', 'delete_option', 'clean_post_cache', 'rocket_clean_domain', 'rocket_clean_files', 'wp_cache_clear_cache', 'w3tc_flush_all', 'batcache_clear_url' ) as $edition_admin_cache_function ) {
	eval( 'function ' . $edition_admin_cache_function . '( ...$arguments ) { $GLOBALS["edition_admin"]["cache_calls"][] = "' . $edition_admin_cache_function . '"; return true; }' );
}

/* ---- Helpers -------------------------------------------------------------- */

/** Start a request. The saved switch and the options stay, as in a database. */
function edition_admin_request( string $who, array $get = array() ): void {
	$mods = $GLOBALS['edition_test']['mods'];
	edition_test_reset_state();
	$GLOBALS['edition_test']['mods']     = $mods;
	$GLOBALS['edition_test']['is_admin'] = true;
	if ( 'administrator' === $who ) {
		$GLOBALS['edition_test']['logged_in'] = true;
		$GLOBALS['edition_test']['caps']      = array( 'manage_options', 'edit_posts', 'edit_theme_options' );
	} elseif ( 'editor' === $who ) {
		$GLOBALS['edition_test']['logged_in'] = true;
		$GLOBALS['edition_test']['caps']      = array( 'edit_posts', 'edit_others_posts' );
	}
	$_GET     = $get;
	$_POST    = array();
	$_REQUEST = $get;
}

/** Send a switch request. Returns the redirect address, or "died <code>". */
function edition_admin_post( string $who, array $fields ): string {
	edition_admin_request( $who );
	$_POST    = $fields;
	$_REQUEST = $fields;
	try {
		return lunara_edition_admin_process_switch( $fields );
	} catch ( Edition_Admin_Test_Died $died ) {
		return 'died ' . $died->getCode();
	}
}

/** Render the screen. Returns the HTML, or "died <code>". */
function edition_admin_screen( string $who, array $get = array() ): string {
	edition_admin_request( $who, $get );
	ob_start();
	try {
		lunara_edition_admin_render();
	} catch ( Edition_Admin_Test_Died $died ) {
		ob_end_clean();

		return 'died ' . $died->getCode();
	}

	return (string) ob_get_clean();
}

/** The POST forms of a screen: for each one, its field values by name. */
function edition_admin_forms( string $html ): array {
	$document = new DOMDocument();
	libxml_use_internal_errors( true );
	$document->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>' );
	libxml_clear_errors();

	$forms = array();
	foreach ( $document->getElementsByTagName( 'form' ) as $form ) {
		if ( 'post' !== strtolower( $form->getAttribute( 'method' ) ) ) {
			continue;
		}
		$fields = array();
		foreach ( $form->getElementsByTagName( 'input' ) as $input ) {
			$fields[ $input->getAttribute( 'name' ) ] = $input->getAttribute( 'value' );
		}
		$forms[] = array(
			'action' => $form->getAttribute( 'action' ),
			'fields' => $fields,
		);
	}

	return $forms;
}

/** The form of a screen that asks for one edition, or an empty array. */
function edition_admin_form_for( string $html, string $edition ): array {
	foreach ( edition_admin_forms( $html ) as $form ) {
		if ( isset( $form['fields']['lunara_edition_to'] ) && $edition === $form['fields']['lunara_edition_to'] ) {
			return $form;
		}
	}

	return array();
}

/** The query values of a redirect address. */
function edition_admin_query( string $url ): array {
	$query = array();
	parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );

	return $query;
}

function edition_admin_saved_raw() {
	return array_key_exists( 'lunara_edition', $GLOBALS['edition_test']['mods'] ) ? $GLOBALS['edition_test']['mods']['lunara_edition'] : null;
}

/* ---- A theme folder with a complete edition ------------------------------- */

$GLOBALS['edition_test']['theme_dir'] = edition_test_make_dir( array( 'index.php' => '<?php' ) );
edition_test_load();
require dirname( __DIR__ ) . '/inc/edition-admin.php';

add_action(
	'lunara_edition_switched',
	static function ( $old, $new ) {
		$GLOBALS['edition_admin']['switched'][] = $old . '>' . $new;
	},
	10,
	2
);

$names = lunara_edition_names();
$other = $names[1];
$table = lunara_edition_route_table();
edition_assert( count( $table ) > 5, 'the route table holds the public templates' );

$files = array(
	'index.php'                         => '<?php',
	'edition-' . $other . '/header.php' => '<?php',
	'edition-' . $other . '/footer.php' => '<?php',
	'assets/css/lunara-edition-base.css' => 'body{}',
);
$aliases = lunara_edition_template_aliases();
foreach ( $table as $template => $slug ) {
	$target = isset( $aliases[ $template ] ) ? $aliases[ $template ] : $template;
	$files[ 'edition-' . $other . '/' . $target ]            = '<?php';
	$files[ 'assets/css/lunara-edition-' . $slug . '.css' ] = 'body{}';
}
$complete = edition_test_make_dir( $files );

// One template without an edition file. It is not the target of an alias.
$missing = '';
foreach ( array_keys( $table ) as $template ) {
	if ( ! isset( $aliases[ $template ] ) && ! in_array( $template, $aliases, true ) && 'index.php' !== $template ) {
		$missing = $template;
		break;
	}
}
edition_assert( '' !== $missing, 'the route table has a template with an edition file of its own' );
$partial_files = $files;
unset( $partial_files[ 'edition-' . $other . '/' . $missing ] );
$partial = edition_test_make_dir( $partial_files );

// The stylesheet of one page type is missing.
$sheet_slug  = lunara_edition_slug_for_template( $missing );
$sheet_files = $files;
unset( $sheet_files[ 'assets/css/lunara-edition-' . $sheet_slug . '.css' ] );
$without_sheet = edition_test_make_dir( $sheet_files );

// The shell is missing.
$shell_files = $files;
unset( $shell_files[ 'edition-' . $other . '/footer.php' ] );
$without_shell = edition_test_make_dir( $shell_files );

/* ---- 1. The one writer ---------------------------------------------------- */

$GLOBALS['edition_test']['theme_dir'] = $complete;
edition_admin_request( 'administrator' );

edition_assert( 'classic' === lunara_edition_saved(), 'a new site shows the classic design' );

foreach ( array( 'gold', '', '2028', ' 2027', 'CLASSIC', array( '2027' ), null, true ) as $bad ) {
	edition_assert( false === lunara_edition_set( $bad ), 'an unknown value is refused: ' . var_export( $bad, true ) );
}
edition_assert( array() === $GLOBALS['edition_admin']['mod_writes'], 'a refused value writes nothing' );
edition_assert( array() === $GLOBALS['edition_admin']['switched'], 'a refused value fires no action' );
edition_assert( 'classic' === lunara_edition_saved(), 'a refused value keeps the saved edition' );

$actions_before = $GLOBALS['wp_actions'];
$time_before    = time();
edition_assert( true === lunara_edition_set( $other ), 'a known edition is saved' );
edition_assert( $other === lunara_edition_saved(), 'the resolver reads the new saved edition' );
edition_assert( array( 'classic>' . $other ) === $GLOBALS['edition_admin']['switched'], 'the action carries the old and the new value' );

$record = $GLOBALS['edition_admin']['options']['lunara_edition_last_flip'] ?? null;
edition_assert( is_array( $record ) && 'classic' === $record['from'] && $other === $record['to'], 'the last change is recorded with its two values' );
edition_assert( 7 === $record['user'] && $record['time'] >= $time_before && $record['time'] <= time(), 'the record holds the user and the time' );
edition_assert( false === $GLOBALS['edition_admin']['autoload']['lunara_edition_last_flip'], 'the record is not autoloaded' );
edition_assert( 1 === count( $GLOBALS['edition_admin']['options'] ), 'one option holds the record' );
edition_assert( lunara_edition_last_flip() === $record, 'the reader returns the record' );

edition_assert( true === lunara_edition_set( $other ), 'the same edition again is accepted' );
edition_assert( 1 === count( $GLOBALS['edition_admin']['switched'] ), 'no action fires when nothing changed' );

edition_assert( true === lunara_edition_set( 'classic' ), 'classic is saved' );
edition_assert( null === edition_admin_saved_raw(), 'classic removes the stored value: the site is as it was before editions' );
edition_assert( array( 'classic>' . $other, $other . '>classic' ) === $GLOBALS['edition_admin']['switched'], 'the way back fires the action with the two values in the other order' );
edition_assert( $other === $GLOBALS['edition_admin']['options']['lunara_edition_last_flip']['from'], 'the record follows the last change' );

edition_assert( array() === $GLOBALS['edition_admin']['cache_calls'], 'a change of the switch clears no cache. Calls: ' . implode( ', ', $GLOBALS['edition_admin']['cache_calls'] ) );
$new_actions = array_keys( array_diff_key( $GLOBALS['wp_actions'], $actions_before ) );
edition_assert( array( 'lunara_edition_switched' ) === $new_actions, 'a change fires one action only. Fired: ' . implode( ', ', $new_actions ) );

// A stored value that no edition has reads as classic, and classic cleans it.
$GLOBALS['edition_test']['mods']['lunara_edition'] = 'broken';
edition_assert( 'classic' === lunara_edition_saved() && true === lunara_edition_set( 'classic' ) && null === edition_admin_saved_raw(), 'classic also removes a broken stored value' );
edition_assert( 2 === count( $GLOBALS['edition_admin']['switched'] ), 'the visible edition did not change, so no action fired' );

/* ---- 2. The required set -------------------------------------------------- */

edition_assert( array_keys( $table ) === lunara_edition_required_templates( $other ), 'every template of the route table is required' );
edition_assert( array() === lunara_edition_flip_blockers( $other ), 'a complete edition has no blocker' );
edition_assert( array() === lunara_edition_flip_blockers( 'classic' ), 'classic never has a blocker' );

$state = lunara_edition_readiness( $other );
edition_assert( count( $table ) === $state['total'] && $state['total'] === $state['ready'], 'every template of a complete edition is ready' );
$listed = array();
foreach ( $state['groups'] as $group ) {
	$listed = array_merge( $listed, array_keys( $group['templates'] ) );
}
sort( $listed );
$expected = array_keys( $table );
sort( $expected );
edition_assert( $listed === $expected, 'the readiness table lists every template of the route table, once' );

$GLOBALS['edition_test']['theme_dir'] = $partial;
$blockers                             = lunara_edition_flip_blockers( $other );
edition_assert( 1 === count( $blockers ) && 'template' === $blockers[0]['kind'] && $missing === $blockers[0]['item'], 'a missing template is the one blocker, by name' );
edition_assert( false !== strpos( $blockers[0]['text'], $missing ), 'the sentence of the blocker names the template' );
$state = lunara_edition_readiness( $other );
edition_assert( $state['total'] - 1 === $state['ready'], 'the readiness count follows the files' );
edition_assert( false === $state['groups'][ $sheet_slug ]['templates'][ $missing ]['ready'], 'the template without a file is not ready' );

$shorter = static function ( $templates ) use ( $missing ) {
	return array_values( array_diff( $templates, array( $missing ) ) );
};
add_filter( 'lunara_edition_required_templates', $shorter );
edition_assert( ! in_array( $missing, lunara_edition_required_templates( $other ), true ), 'the filter can shorten the required set' );
edition_assert( array() === lunara_edition_flip_blockers( $other ), 'a template that is not required does not block' );
edition_assert( false === lunara_edition_readiness( $other )['groups'][ $sheet_slug ]['templates'][ $missing ]['required'], 'the table marks it as not required' );
remove_filter( 'lunara_edition_required_templates', $shorter );

$broken_answer = static function () {
	return 'everything';
};
add_filter( 'lunara_edition_required_templates', $broken_answer );
edition_assert( array_keys( $table ) === lunara_edition_required_templates( $other ), 'an answer that is not a list keeps the full required set' );
remove_filter( 'lunara_edition_required_templates', $broken_answer );

$unknown_name = static function ( $templates ) {
	$templates[] = 'not-a-template.php';
	return $templates;
};
add_filter( 'lunara_edition_required_templates', $unknown_name );
$GLOBALS['edition_test']['theme_dir'] = $complete;
$kinds                                = array_column( lunara_edition_flip_blockers( $other ), 'item' );
edition_assert( array( 'not-a-template.php' ) === $kinds, 'a required name that the route table does not hold blocks' );
remove_filter( 'lunara_edition_required_templates', $unknown_name );

$GLOBALS['edition_test']['theme_dir'] = $without_sheet;
$blockers                             = lunara_edition_flip_blockers( $other );
edition_assert( 1 === count( $blockers ) && 'sheet' === $blockers[0]['kind'] && $sheet_slug === $blockers[0]['item'], 'a missing route stylesheet blocks, by name' );

$GLOBALS['edition_test']['theme_dir'] = $without_shell;
$blockers                             = lunara_edition_flip_blockers( $other );
edition_assert( in_array( 'shell', array_column( $blockers, 'kind' ), true ), 'a missing shell file blocks' );

/* ---- 3. The switch request ------------------------------------------------ */

$GLOBALS['edition_test']['theme_dir'] = $complete;
$GLOBALS['edition_admin']['mod_writes'] = array();
$GLOBALS['edition_admin']['switched']   = array();

$good = array(
	'lunara_edition_to' => $other,
	'_wpnonce'          => edition_admin_test_nonce( 'lunara_edition_switch' ),
);

edition_assert( 'died 403' === edition_admin_post( 'editor', $good ), 'a signed-in user without the capability is refused' );
edition_assert( 'died 403' === edition_admin_post( 'anonymous', $good ), 'an anonymous request is refused' );
edition_assert( 'died 403' === edition_admin_post( 'administrator', array( 'lunara_edition_to' => $other ) ), 'a request without a nonce is refused' );
edition_assert( 'died 403' === edition_admin_post( 'administrator', array( 'lunara_edition_to' => $other, '_wpnonce' => edition_admin_test_nonce( 'another_action' ) ) ), 'the nonce of another action is refused' );
edition_assert( 'died 403' === edition_admin_post( 'administrator', array( 'lunara_edition_to' => 'classic' ) ), 'the way back needs the nonce too' );
edition_assert( array() === $GLOBALS['edition_admin']['mod_writes'] && 'classic' === lunara_edition_saved(), 'a refused request writes nothing' );

foreach ( array( 'gold', '', array( $other ) ) as $bad ) {
	$url = edition_admin_post( 'administrator', array( 'lunara_edition_to' => $bad, '_wpnonce' => $good['_wpnonce'] ) );
	edition_assert( 'unknown' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ), 'an unknown value gets the "unknown" answer: ' . var_export( $bad, true ) );
}
$url = edition_admin_post( 'administrator', array( '_wpnonce' => $good['_wpnonce'] ) );
edition_assert( 'unknown' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ), 'a request without a value gets the "unknown" answer' );
edition_assert( array() === $GLOBALS['edition_admin']['mod_writes'] && array() === $GLOBALS['edition_admin']['switched'], 'an unknown value writes nothing' );

// Not ready: refused, and the screen says which template.
$GLOBALS['edition_test']['theme_dir'] = $partial;
$url   = edition_admin_post( 'administrator', $good );
$query = edition_admin_query( $url );
edition_assert( 'blocked' === ( $query['lunara_edition_notice'] ?? '' ) && 'confirm' === ( $query['step'] ?? '' ), 'the edition is refused while a required template is missing' );
edition_assert( array() === $GLOBALS['edition_admin']['mod_writes'] && 'classic' === lunara_edition_saved(), 'the refusal writes nothing' );
edition_assert( 'lunara-edition' === ( $query['page'] ?? '' ) && 0 === strpos( $url, admin_url( 'themes.php' ) ), 'the answer returns to the Edition screen' );

$refusal = edition_admin_screen( 'administrator', $query );
edition_assert( false !== strpos( $refusal, esc_html( $missing ) ), 'the refusal names the missing template' );
edition_assert( array() === edition_admin_form_for( $refusal, $other ), 'the refusal offers no form that asks for the edition' );

foreach ( array( $without_sheet, $without_shell ) as $dir ) {
	$GLOBALS['edition_test']['theme_dir'] = $dir;
	$url                                  = edition_admin_post( 'administrator', $good );
	edition_assert( 'blocked' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && 'classic' === lunara_edition_saved(), 'the edition is refused while a stylesheet or the shell is missing' );
}

// Ready: the forms of the screen are the forms the server accepts.
$GLOBALS['edition_test']['theme_dir'] = $complete;
$main = edition_admin_screen( 'administrator' );
edition_assert( array() === edition_admin_form_for( $main, $other ), 'the main view has no one-click form for the edition: the confirmation comes first' );
$confirm = edition_admin_screen( 'administrator', array( 'page' => 'lunara-edition', 'step' => 'confirm' ) );
$form    = edition_admin_form_for( $confirm, $other );
edition_assert( array() !== $form, 'the confirmation step holds the form that asks for the edition' );
edition_assert( 0 === strpos( $form['action'], admin_url( 'admin-post.php' ) ) && 'lunara_edition_switch' === ( $form['fields']['action'] ?? '' ), 'the form goes to the POST action of the switch' );
edition_assert( false !== has_action( 'admin_post_lunara_edition_switch', 'lunara_edition_admin_handle_switch' ), 'the POST action has its handler' );
edition_assert( false === has_action( 'admin_post_nopriv_lunara_edition_switch' ), 'no handler exists for a visitor who is not signed in' );

$url = edition_admin_post( 'administrator', $form['fields'] );
edition_assert( 'switched' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && $other === lunara_edition_saved(), 'the confirmed form makes the edition live' );
edition_assert( array( 'classic>' . $other ) === $GLOBALS['edition_admin']['switched'], 'the request fires the action with the old and the new value' );

$url = edition_admin_post( 'administrator', $form['fields'] );
edition_assert( 'unchanged' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && 1 === count( $GLOBALS['edition_admin']['switched'] ), 'the same request again changes nothing' );

// The way back is open in every state, also when the edition is no longer complete.
foreach ( array( $partial, $without_sheet, $without_shell, $complete ) as $dir ) {
	$GLOBALS['edition_test']['theme_dir']              = $dir;
	$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
	$back = edition_admin_form_for( edition_admin_screen( 'administrator' ), 'classic' );
	edition_assert( array() !== $back, 'the main view always holds the form that asks for classic' );
	$url = edition_admin_post( 'administrator', $back['fields'] );
	edition_assert( 'switched' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && 'classic' === lunara_edition_saved() && null === edition_admin_saved_raw(), 'classic is always allowed' );
}
$GLOBALS['edition_test']['theme_dir'] = $partial;
$back = edition_admin_form_for( edition_admin_screen( 'administrator' ), 'classic' );
edition_assert( array() !== $back, 'the form for classic is there while classic is live' );
$url = edition_admin_post( 'administrator', $back['fields'] );
edition_assert( 'unchanged' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ), 'classic over classic changes nothing and is not an error' );

edition_assert( array() === $GLOBALS['edition_admin']['cache_calls'], 'no request clears a cache. Calls: ' . implode( ', ', $GLOBALS['edition_admin']['cache_calls'] ) );

/* ---- 4. The screen -------------------------------------------------------- */

do_action( 'admin_menu' );
$page = $GLOBALS['edition_admin']['pages']['lunara-edition'] ?? array();
edition_assert( 'manage_options' === ( $page['capability'] ?? '' ) && is_callable( $page['callback'] ?? null ), 'the screen needs the capability manage_options' );
edition_assert( 'died 500' === edition_admin_screen( 'editor' ), 'the screen itself refuses a user without the capability' );

// The preview link asks for the edition with the administrator parameter, in a new tab.
$GLOBALS['edition_test']['theme_dir'] = $complete;
$main     = edition_admin_screen( 'administrator' );
$document = new DOMDocument();
libxml_use_internal_errors( true );
$document->loadHTML( '<?xml encoding="UTF-8"><body>' . $main . '</body>' );
libxml_clear_errors();
$preview = 0;
foreach ( $document->getElementsByTagName( 'a' ) as $link ) {
	if ( false !== strpos( $link->getAttribute( 'href' ), lunara_edition_query_arg() . '=' . $other ) && '_blank' === $link->getAttribute( 'target' ) && false !== strpos( $link->getAttribute( 'rel' ), 'noopener' ) ) {
		++$preview;
	}
}
edition_assert( 1 === $preview, 'the screen has one preview link with the administrator parameter, in a new tab' );

// The screen reports the live edition from the saved switch.
$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
$live = edition_admin_screen( 'administrator' );
edition_assert( $main !== $live, 'the screen changes with the saved edition' );
edition_assert( array() === edition_admin_form_for( edition_admin_screen( 'administrator', array( 'step' => 'confirm' ) ), $other ), 'no confirmation form while the edition is live already' );
unset( $GLOBALS['edition_test']['mods']['lunara_edition'] );

// Every printed value is escaped.
$hostile = 'x"><img src=x onerror=alert(1)>.php';
$with_hostile = static function ( $table ) use ( $hostile ) {
	$table[ $hostile ] = 'utility';
	return $table;
};
add_filter( 'lunara_edition_route_table', $with_hostile );
$GLOBALS['edition_admin']['user_name'] = '<script>alert(2)</script>';
$GLOBALS['edition_admin']['options']['lunara_edition_last_flip'] = array(
	'time' => 1797000000,
	'user' => 7,
	'from' => '"><b>',
	'to'   => $other,
);
foreach ( array( array(), array( 'step' => 'confirm' ), array( 'step' => 'confirm', 'lunara_edition_notice' => 'blocked' ), array( 'lunara_edition_notice' => 'switched' ), array( 'lunara_edition_notice' => '<script>' ), array( 'step' => '"><script>' ) ) as $get ) {
	$html = edition_admin_screen( 'administrator', $get );
	edition_assert( '' !== $html && 0 !== strpos( $html, 'died' ), 'the screen renders for ' . wp_json_encode( $get ) );
	edition_assert( false === stripos( $html, '<img' ) && false === stripos( $html, '<script' ) && false === strpos( $html, '"><b>' ), 'no value reaches the screen as markup for ' . wp_json_encode( $get ) );
}
remove_filter( 'lunara_edition_route_table', $with_hostile );
$GLOBALS['edition_admin']['user_name'] = 'Owner';
unset( $GLOBALS['edition_admin']['options']['lunara_edition_last_flip'] );

/* ---- 5. The admin bar ------------------------------------------------------ */

/** The part of WP_Admin_Bar that the link uses. */
class Edition_Admin_Test_Bar {
	public $nodes = array();

	public function add_node( $node ) {
		$this->nodes[ $node['id'] ] = $node;
	}

	public function get_node( $id ) {
		return isset( $this->nodes[ $id ] ) ? (object) $this->nodes[ $id ] : null;
	}
}

edition_admin_request( 'administrator' );
$bar = new Edition_Admin_Test_Bar();
lunara_edition_admin_bar_screen_link( $bar );
edition_assert( array() === $bar->nodes, 'no link is added when the edition item is not in the admin bar' );

$bar->add_node( array( 'id' => 'lunara-edition', 'title' => 'Edition' ) );
do_action( 'admin_bar_menu', $bar );
$children = array_filter(
	$bar->nodes,
	static function ( $node ) {
		return isset( $node['parent'] ) && 'lunara-edition' === $node['parent'];
	}
);
edition_assert( 1 === count( $children ), 'the edition item of the admin bar gets one link below it' );
$child = array_values( $children )[0];
edition_assert( edition_admin_query( html_entity_decode( $child['href'] ) ) === edition_admin_query( lunara_edition_admin_url() ), 'the link opens the Edition screen' );

edition_admin_request( 'editor' );
$bar = new Edition_Admin_Test_Bar();
$bar->add_node( array( 'id' => 'lunara-edition', 'title' => 'Edition' ) );
lunara_edition_admin_bar_screen_link( $bar );
edition_assert( 1 === count( $bar->nodes ), 'a user without the capability gets no link' );

/* ---- 6. The Oscars Ledger plugin ------------------------------------------- */

$GLOBALS['edition_test']['theme_dir'] = $complete;
edition_admin_request( 'administrator' );
$facts = lunara_edition_admin_ledger_facts( $other );
edition_assert( false === $facts['active'] && false === $facts['answers'] && false === $facts['styles'], 'without the plugin, both plugin facts are "no"' );
edition_assert( array() === lunara_edition_flip_blockers( $other ), 'a site without the plugin is not blocked by it' );

// The plugin is active from here on (a constant cannot go away).
$plugin_dir = edition_test_make_dir( array( 'templates/entity-page.php' => '<?php' ) );
define( 'AAT_PLUGIN_DIR', $plugin_dir . '/' );

$facts = lunara_edition_admin_ledger_facts( $other );
edition_assert( true === $facts['active'] && false === $facts['answers'] && false === $facts['styles'], 'an old plugin is active, but knows no edition' );
$blockers = lunara_edition_flip_blockers( $other );
edition_assert( 1 === count( $blockers ) && 'ledger' === $blockers[0]['kind'], 'an active plugin that cannot print the edition blocks: the plugin release comes first' );
$url = edition_admin_post( 'administrator', $good );
edition_assert( 'blocked' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && 'classic' === lunara_edition_saved(), 'the server refuses the edition while the plugin is not ready' );

$asked = array();
$answer = static function ( $answer, $template, $edition ) use ( &$asked, $plugin_dir ) {
	$asked[] = array( $template, $edition );
	return realpath( (string) $template ) === realpath( $plugin_dir . '/templates/entity-page.php' ) ? 'ledger' : $answer;
};
add_filter( 'lunara_edition_plugin_template', $answer, 10, 3 );
$facts = lunara_edition_admin_ledger_facts( $other );
edition_assert( true === $facts['answers'] && false === $facts['styles'], 'the plugin answers for its own page template' );
edition_assert( array() !== $asked && $other === $asked[0][1], 'the question names the edition' );
edition_assert( 1 === count( lunara_edition_flip_blockers( $other ) ), 'an answer without stylesheets still blocks' );

$styles = static function ( $ready, $edition ) use ( $other ) {
	return $edition === $other;
};
add_filter( 'lunara_edition_ledger_ready', $styles, 10, 2 );
$facts = lunara_edition_admin_ledger_facts( $other );
edition_assert( true === $facts['answers'] && true === $facts['styles'], 'the plugin reports its edition stylesheets' );
edition_assert( array() === lunara_edition_flip_blockers( $other ), 'a ready plugin does not block' );
$url = edition_admin_post( 'administrator', $good );
edition_assert( 'switched' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && $other === lunara_edition_saved(), 'the edition goes live when the theme and the plugin are ready' );

remove_filter( 'lunara_edition_plugin_template', $answer, 10 );
edition_assert( 1 === count( lunara_edition_flip_blockers( $other ) ), 'stylesheets without an answer still block' );
$url = edition_admin_post( 'administrator', array( 'lunara_edition_to' => 'classic', '_wpnonce' => $good['_wpnonce'] ) );
edition_assert( 'switched' === ( edition_admin_query( $url )['lunara_edition_notice'] ?? '' ) && 'classic' === lunara_edition_saved(), 'classic is allowed while the plugin is not ready' );

edition_assert( array() === $GLOBALS['edition_admin']['cache_calls'], 'the whole run cleared no cache' );

edition_done( 'Edition owner switch' );
