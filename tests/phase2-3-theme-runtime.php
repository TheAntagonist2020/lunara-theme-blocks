<?php
/**
 * Phase 2/3 Theme runtime verification (F16, F17, F18, F19):
 *   - F16: widened tt\d{6,10} acceptance, AAT_Read_API::entity_summary delegation,
 *          Debrief resolver filter mapping
 *   - F17: Home composition revision >= 4, Journal-first editorial-default order
 *   - F18: Federated Live Search bounded per-pillar queries (no CPT starvation),
 *          Reviews -> Journal -> Oscar Ledger ordering, AAT_Read_API::search_data(),
 *          enriched review/journal metadata, lunara_ls_v2_ cache key
 *   - F19: lunara_css_route_bucket() classification + preview/admin canonical fallback
 *
 * Run: php tests/phase2-3-theme-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

$GLOBALS['t_transients'] = array();
$GLOBALS['t_queries']    = array();
$GLOBALS['t_flags']      = array(
	'is_admin'             => false,
	'is_feed'              => false,
	'is_preview'           => false,
	'is_customize_preview' => false,
	'is_front_page'        => false,
	'oscars_portal'        => false,
	'singular'             => array(),
	'archive'              => array(),
	'tax'                  => array(),
	'template'             => array(),
	'query_vars'           => array(),
);

function add_action( $h, $cb, $p = 10, $a = 1 ) {}
function add_filter( $h, $cb, $p = 10, $a = 1 ) {}
function apply_filters( $h, $v, ...$args ) {
	if ( 'lunara_debrief_oscars_summary' === $h && ! empty( $GLOBALS['t_oscars_filter'] ) ) {
		return ( $GLOBALS['t_oscars_filter'] )( $v, $args[0] ?? '' );
	}
	return $v;
}
function __( $t, $d = '' ) { return (string) $t; }
function _n( $s, $p, $n, $d = '' ) { return 1 === (int) $n ? $s : $p; }
function absint( $v ) { return abs( (int) $v ); }
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $v ) { return (string) $v; }
function home_url( $p = '' ) { return 'https://lunarafilm.com' . $p; }
function add_query_arg( $k, $v, $u ) { return $u . '?' . urlencode( (string) $k ) . '=' . urlencode( (string) $v ); }
function get_transient( $k ) { return $GLOBALS['t_transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl = 0 ) { $GLOBALS['t_transients'][ $k ] = $v; return true; }
function rest_ensure_response( $d ) { return $d; }
function post_type_exists( $pt ) { return in_array( $pt, array( 'review', 'journal', 'post', 'movie', 'person' ), true ); }
function is_admin() { return (bool) $GLOBALS['t_flags']['is_admin']; }
function is_feed() { return (bool) $GLOBALS['t_flags']['is_feed']; }
function is_preview() { return (bool) $GLOBALS['t_flags']['is_preview']; }
function is_customize_preview() { return (bool) $GLOBALS['t_flags']['is_customize_preview']; }
function is_front_page() { return (bool) $GLOBALS['t_flags']['is_front_page']; }
function lunara_is_oscars_portal_route() { return (bool) $GLOBALS['t_flags']['oscars_portal']; }
function is_singular( $t = '' ) {
	foreach ( (array) $t as $item ) {
		if ( in_array( $item, $GLOBALS['t_flags']['singular'], true ) ) { return true; }
	}
	return false;
}
function is_post_type_archive( $t = '' ) { return in_array( (string) $t, $GLOBALS['t_flags']['archive'], true ); }
function is_tax( $t = '' ) {
	foreach ( (array) $t as $item ) {
		if ( in_array( $item, $GLOBALS['t_flags']['tax'], true ) ) { return true; }
	}
	return false;
}
function is_page_template( $t = '' ) {
	foreach ( (array) $t as $item ) {
		if ( in_array( $item, $GLOBALS['t_flags']['template'], true ) ) { return true; }
	}
	return false;
}
function get_query_var( $k ) { return $GLOBALS['t_flags']['query_vars'][ $k ] ?? ''; }
function get_the_title( $p ) { return $p->post_title ?? ''; }
function get_permalink( $p ) { return 'https://lunarafilm.com/' . ( $p->post_type ?? 'post' ) . '/' . ( $p->ID ?? 0 ) . '/'; }
function get_the_date( $fmt, $p ) { return 'Y' === $fmt ? '2026' : 'Dec 15, 2026'; }
function get_post_meta( $id, $key = '', $single = false ) {
	$map = array(
		101 => array( '_lunara_score' => '4.5' ),
		201 => array(),
	);
	return $map[ (int) $id ][ $key ] ?? '';
}
function lunara_get_dispatch_type_label( $id ) { return 'Breaking'; }

class WP_REST_Request {
	private $params;
	public function __construct( array $params ) { $this->params = $params; }
	public function get_param( string $k ) { return $this->params[ $k ] ?? null; }
}

class WP_Query {
	public $posts = array();
	public function __construct( array $args ) {
		$GLOBALS['t_queries'][] = $args;
		$pt = (string) ( $args['post_type'] ?? '' );
		if ( 'review' === $pt ) {
			$this->posts = array( (object) array( 'ID' => 101, 'post_type' => 'review', 'post_title' => 'Titanic Review' ) );
		} elseif ( 'journal' === $pt ) {
			$this->posts = array( (object) array( 'ID' => 201, 'post_type' => 'journal', 'post_title' => 'Titanic Restoration News' ) );
		}
	}
}

class AAT_Read_API {
	public static function entity_summary( string $tt ): array {
		if ( 'tt1234567890' === $tt ) {
			return array( 'available' => true, 'nominations' => 12, 'wins' => 7, 'ceremonies' => 1, 'url' => 'https://lunarafilm.com/oscars/title/tt1234567890/' );
		}
		return array( 'available' => false, 'nominations' => 0, 'wins' => 0, 'ceremonies' => 0, 'url' => '' );
	}
	public static function search_data( string $q, int $limit = 6, bool $grouped = true ): array {
		return array(
			'groups' => array(
				'films' => array(
					array( 'type' => 'film', 'id' => 'tt0120338', 'name' => 'Titanic', 'nominations' => 14, 'wins' => 11, 'url' => 'https://lunarafilm.com/oscars/title/tt0120338/' ),
				),
				'ceremonies' => array(
					array( 'type' => 'ceremony', 'id' => '70', 'name' => '70th Academy Awards', 'nominations' => 120, 'wins' => 24, 'url' => 'https://lunarafilm.com/oscars/ceremony/70/' ),
				),
			),
		);
	}
}

function lunara_extract_fn( string $file, string $name ): string {
	$src = (string) file_get_contents( $file );
	if ( ! preg_match( '/function\s+' . preg_quote( $name, '/' ) . '\s*\(/', $src, $m, PREG_OFFSET_CAPTURE ) ) {
		throw new RuntimeException( "Function {$name} not found in {$file}" );
	}
	$start = $m[0][1];
	$depth = 0;
	$len   = strlen( $src );
	for ( $i = strpos( $src, '{', $start ); $i < $len; $i++ ) {
		if ( '{' === $src[ $i ] ) {
			++$depth;
		} elseif ( '}' === $src[ $i ] && 0 === --$depth ) {
			return substr( $src, $start, $i - $start + 1 );
		}
	}
	throw new RuntimeException( "Unclosed {$name}" );
}

$root = dirname( __DIR__ );
require $root . '/inc/live-search.php';
eval( lunara_extract_fn( $root . '/inc/debrief.php', 'lunara_get_oscar_ledger_counts' ) );
eval( lunara_extract_fn( $root . '/inc/debrief.php', 'lunara_render_oscar_ledger_pill' ) );
eval( lunara_extract_fn( $root . '/inc/home-blocks.php', 'lunara_home_composition_revision' ) );
eval( lunara_extract_fn( $root . '/inc/setup.php', 'lunara_css_route_bucket' ) );

$checks = 0;
$assert = static function ( $ok, string $msg ) use ( &$checks ) {
	++$checks;
	if ( ! $ok ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
};

// F16: 10-digit tt IDs + AAT_Read_API::entity_summary delegation
$counts10 = lunara_get_oscar_ledger_counts( 'tt1234567890' );
$assert( array( 'noms' => 12, 'wins' => 7 ) === $counts10, 'lunara_get_oscar_ledger_counts delegates 10-digit tt IDs to AAT_Read_API::entity_summary.' );
$pill10 = lunara_render_oscar_ledger_pill( 'tt1234567890', $counts10 );
$assert( false !== strpos( $pill10, '/oscars/title/tt1234567890/' ) && false !== strpos( $pill10, '12 nominations' ), 'Oscar Ledger pill accepts 10-digit tt IDs.' );

// F17: Home composition revision bumped to 4
$assert( lunara_home_composition_revision() >= 4, 'Home composition revision must be bumped to >= 4.' );

/** The pictures of the search (inc/search-pictures.php): for the review and for the film, not for the article or the ceremony. */
function lunara_search_thumb( $key ) {
	return in_array( $key, array( 'post:101', 'https://lunarafilm.com/oscars/title/tt0120338/' ), true ) ? array( 'src' => $key . '.jpg' ) : array();
}

// F18: Bounded per-pillar federated Live Search + Reviews -> Journal -> Oscar Ledger order + lunara_ls_v2_ key
$res = lunara_live_search_rest_callback( new WP_REST_Request( array( 'q' => 'Titanic' ) ) );
$labels = array_column( $res['groups'], 'label' );
$assert( array( 'Reviews', 'Journal', 'Oscar Ledger' ) === array_slice( $labels, 0, 3 ), 'Federated Live Search orders Reviews -> Journal -> Oscar Ledger; got ' . json_encode( $labels ) );
$assert( false !== strpos( $res['groups'][0]['items'][0]['meta'], '4.5 / 5' ), 'Review search hit includes formatted score in meta.' );
$assert( false !== strpos( $res['groups'][1]['items'][0]['meta'], 'Breaking' ), 'Journal search hit includes dispatch type in meta.' );
$assert( count( $res['groups'][2]['items'] ) === 2 && '70th Academy Awards' === $res['groups'][2]['items'][1]['title'], 'Oscar Ledger search group uses AAT_Read_API::search_data() grouped results.' );
$pictures = array_map( static fn( $group ) => array_map( static fn( $item ) => $item['image']['src'] ?? ( array_key_exists( 'image', $item ) ? 'empty' : '' ), $group['items'] ), array_slice( $res['groups'], 0, 3 ) );
$assert( array( array( 'post:101.jpg' ), array( '' ), array( 'https://lunarafilm.com/oscars/title/tt0120338/.jpg', '' ) ) === $pictures, 'Each hit with a picture brings it, and the others say nothing about one; got ' . json_encode( $pictures ) );
$v2_keys = array_filter( array_keys( $GLOBALS['t_transients'] ), static function ( $k ) { return 0 === strpos( $k, 'lunara_ls_v2_' ); } );
$assert( count( $v2_keys ) === 1, 'Live Search stores payload under bumped lunara_ls_v2_ cache prefix.' );
$assert( count( $GLOBALS['t_queries'] ) >= 2 && 'review' === $GLOBALS['t_queries'][0]['post_type'] && 'journal' === $GLOBALS['t_queries'][1]['post_type'], 'Each pillar runs its own bounded WP_Query to prevent starvation.' );

// F19: Route bucket classification and canonical fallback
$GLOBALS['t_flags']['is_front_page'] = true;
$assert( 'home' === lunara_css_route_bucket(), 'Front page resolves to home bucket.' );
$GLOBALS['t_flags']['is_preview'] = true;
$assert( '' === lunara_css_route_bucket(), 'Preview falls back to canonical CSS.' );
$GLOBALS['t_flags']['is_preview'] = false;
$GLOBALS['t_flags']['is_front_page'] = false;
$GLOBALS['t_flags']['singular'] = array( 'review' );
$assert( 'reviews' === lunara_css_route_bucket(), 'Single review resolves to reviews bucket.' );
$GLOBALS['t_flags']['singular'] = array( 'journal' );
$assert( 'journal' === lunara_css_route_bucket(), 'Single journal resolves to journal bucket.' );
$GLOBALS['t_flags']['singular'] = array();
$GLOBALS['t_flags']['oscars_portal'] = true;
$assert( 'oscars' === lunara_css_route_bucket(), 'Oscars portal resolves to oscars bucket.' );
$GLOBALS['t_flags']['oscars_portal'] = false;
$assert( 'utility' === lunara_css_route_bucket(), 'Other public routes resolve to utility bucket.' );

echo "Phase 2/3 Theme runtime passed: {$checks} checks.\n";
