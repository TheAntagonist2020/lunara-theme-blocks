<?php
/**
 * Behavior contract for the edition resolver (inc/edition.php).
 *
 * The saved switch decides what visitors see. An administrator can preview the
 * other edition with a URL parameter. These checks hold the promises that make
 * the switch safe:
 *
 * - no saved switch, or an unknown saved value, means the classic design;
 * - an anonymous request never reads the preview parameter;
 * - only a logged-in administrator can preview, and only with a known value;
 * - nothing is decided before WordPress knows the user;
 * - the answer is not frozen: a later change of the saved value is seen;
 * - a Site Studio private preview always renders the saved edition;
 * - a plugin gets the edition that the page really uses.
 *
 * Run: php tests/edition-resolver-runtime.php
 */

declare( strict_types=1 );

require __DIR__ . '/edition-fixture.php';

/** Counts each read of the request parameters. */
class Edition_Test_Query_Spy implements ArrayAccess {
	public $reads = 0;
	private $values;

	public function __construct( array $values ) {
		$this->values = $values;
	}

	public function offsetExists( $offset ): bool {
		++$this->reads;
		return isset( $this->values[ $offset ] );
	}

	#[\ReturnTypeWillChange]
	public function offsetGet( $offset ) {
		++$this->reads;
		return $this->values[ $offset ];
	}

	public function offsetSet( $offset, $value ): void {
		$this->values[ $offset ] = $value;
	}

	public function offsetUnset( $offset ): void {
		unset( $this->values[ $offset ] );
	}
}

$GLOBALS['edition_test']['theme_dir'] = edition_test_make_dir( array( 'index.php' => '<?php' ) );
edition_test_load();

$names = lunara_edition_names();
$arg   = lunara_edition_query_arg();
edition_assert( 'classic' === $names[0] && count( $names ) > 1, 'the classic design is the first edition, and one more edition exists' );
$other = $names[1];

// --- The saved switch.
edition_test_reset_state();
edition_assert( 'classic' === lunara_edition(), 'no saved switch means classic' );
edition_assert( ! lunara_edition_is_preview(), 'a plain request is not a preview' );

$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
edition_assert( $other === lunara_edition(), 'the saved switch selects the edition' );
edition_assert( ! lunara_edition_is_preview(), 'the saved switch is not a preview' );

foreach ( array( 'nonsense', '', array( $other ), null, 2027.5, true ) as $bad ) {
	$GLOBALS['edition_test']['mods']['lunara_edition'] = $bad;
	edition_assert( 'classic' === lunara_edition(), 'an unknown saved value means classic: ' . var_export( $bad, true ) );
}

// --- An anonymous request never reads the parameter.
edition_test_reset_state();
$spy  = new Edition_Test_Query_Spy( array( $arg => $other ) );
$_GET = $spy;
edition_assert( 'classic' === lunara_edition(), 'an anonymous request with the parameter stays classic' );
edition_assert( 0 === $spy->reads, 'an anonymous request does not read the parameter' );
edition_assert( ! lunara_edition_is_preview(), 'an anonymous request is never a preview' );

// --- A logged-in user without the capability is treated the same way.
$GLOBALS['edition_test']['logged_in'] = true;
$GLOBALS['edition_test']['caps']      = array( 'edit_posts' );
edition_assert( 'classic' === lunara_edition(), 'an editor cannot preview' );
edition_assert( 0 === $spy->reads, 'the parameter is not read for a user who cannot preview' );

// --- An administrator previews.
$GLOBALS['edition_test']['caps'] = array( 'manage_options' );
edition_assert( $other === lunara_edition(), 'an administrator previews the other edition' );
edition_assert( $spy->reads > 0, 'the parameter is read for an administrator' );
edition_assert( lunara_edition_is_preview(), 'the parameter decided, so the request is a preview' );

// The other direction: the saved switch is the new edition, the administrator looks at classic.
$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
$_GET = array( $arg => 'classic' );
edition_assert( 'classic' === lunara_edition(), 'an administrator can look back at classic' );
edition_assert( lunara_edition_is_preview(), 'looking back at classic is a preview too' );

// Unknown values and wrong types change nothing.
foreach ( array( 'nonsense', '', array( $other ), '2027<script>' ) as $bad ) {
	$_GET = array( $arg => $bad );
	edition_assert( $other === lunara_edition(), 'an unknown parameter value keeps the saved edition' );
	edition_assert( ! lunara_edition_is_preview(), 'an unknown parameter value is not a preview' );
}

// --- Nothing is decided before WordPress knows the user, and nothing is frozen.
edition_test_reset_state();
$GLOBALS['edition_test']['logged_in'] = true;
$GLOBALS['edition_test']['caps']      = array( 'manage_options' );
$GLOBALS['wp_actions']                = array();
$_GET = array( $arg => $other );
edition_assert( 'classic' === lunara_edition(), 'before init the parameter has no effect' );
edition_assert( ! lunara_edition_is_preview(), 'before init no request is a preview' );
$GLOBALS['wp_actions']['init'] = 1;
edition_assert( $other === lunara_edition(), 'after init the same request previews: the early answer was not frozen' );

edition_test_reset_state();
edition_assert( 'classic' === lunara_edition(), 'first answer: classic' );
// A Site Studio preview installs its values late, through the theme-mod filter.
$late = static function () use ( $other ) {
	return $other;
};
add_filter( 'theme_mod_lunara_edition', $late );
edition_assert( $other === lunara_edition(), 'a value that arrives later is seen' );
remove_filter( 'theme_mod_lunara_edition', $late );

// --- A Site Studio private preview renders the saved edition.
edition_test_reset_state();
$GLOBALS['edition_test']['logged_in'] = true;
$GLOBALS['edition_test']['caps']      = array( 'manage_options' );
$_GET = array( $arg => $other );
$_SERVER['QUERY_STRING'] = 'lunara_site_studio_preview=abc&' . $arg . '=' . $other;
edition_assert( 'classic' === lunara_edition(), 'a Studio preview URL ignores the edition parameter' );
edition_assert( ! lunara_edition_is_preview(), 'a Studio preview is not an edition preview' );
$_SERVER['QUERY_STRING'] = '';
$GLOBALS['lunara_site_studio_preview_context'] = array( 'surface' => 'site-footer' );
edition_assert( 'classic' === lunara_edition(), 'an active Studio preview ignores the edition parameter' );
$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
edition_assert( $other === lunara_edition(), 'a Studio preview renders the saved edition' );

// --- The filter is the last step. A wrong answer is ignored.
edition_test_reset_state();
$force = static function () use ( $other ) {
	return $other;
};
add_filter( 'lunara_edition', $force );
edition_assert( $other === lunara_edition(), 'the filter can select an edition' );
remove_filter( 'lunara_edition', $force );
$wrong = static function () {
	return array( 'not', 'a', 'name' );
};
add_filter( 'lunara_edition', $wrong );
edition_assert( 'classic' === lunara_edition(), 'a filter answer that is not an edition name is ignored' );
remove_filter( 'lunara_edition', $wrong );

// --- The route flag.
edition_test_reset_state();
edition_assert( ! lunara_edition_route_active(), 'no route is active at the start' );
edition_assert( '' === lunara_edition_route_slug() && '' === lunara_edition_route_edition(), 'an inactive route has no slug and no edition' );
$GLOBALS['lunara_edition_route']         = 'review';
$GLOBALS['lunara_edition_route_edition'] = $other;
edition_assert( lunara_edition_route_active(), 'the route flag marks an edition page' );
edition_assert( 'review' === lunara_edition_route_slug() && $other === lunara_edition_route_edition(), 'the flag carries the slug and the edition' );

// --- The plugin bridge: a plugin prints the edition that the page really uses.
edition_test_reset_state();
$GLOBALS['edition_test']['mods']['lunara_edition'] = $other;
edition_assert( $other === apply_filters( 'aat_public_edition', 'classic' ), 'before the router runs, a plugin gets the resolved edition' );
$GLOBALS['lunara_edition_routed'] = true;
edition_assert( 'classic' === apply_filters( 'aat_public_edition', 'classic' ), 'after the router kept the request classic, a plugin gets classic' );
$GLOBALS['lunara_edition_route']         = 'ledger';
$GLOBALS['lunara_edition_route_edition'] = $other;
edition_assert( $other === apply_filters( 'aat_public_edition', 'classic' ), 'on an edition route a plugin gets the edition' );
edition_test_reset_state();
edition_assert( 'classic' === apply_filters( 'aat_public_edition', $other ), 'with the switch on classic a plugin gets classic, whatever its default is' );

edition_done( 'Edition resolver' );
