<?php
/**
 * Behavior contract for the ballot (inc/ballot.php) and its night
 * (inc/ballot-night.php).
 *
 * Every question runs in a process of its own, as a request to WordPress does.
 * The made-up site that it leaves is the site of the next one. The checks are
 * about the names and the calls in each race, what a page prints, where the
 * section stands, the pictures of the films, and the winners that an editor
 * sets. Run with `--fixture` to print sections for
 * tests/ballot-browser-runtime.js.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

/* ------------------------------------------------------------- One request ---- */

if ( '--request' === ( $argv[1] ?? '' ) ) {
	list( $question, $with, $site ) = json_decode( stream_get_contents( STDIN ), true );
	$GLOBALS['site']   = $site;
	$GLOBALS['hooks']  = array();
	$GLOBALS['assets'] = array();
	$GLOBALS['routes'] = array();
	$GLOBALS['menu']   = array();
	$_GET              = $site['address'];

	class WP_Post {
		public $ID, $post_type, $post_content, $post_date, $post_status = 'publish', $menu_order;
		public function __construct( int $id, string $content, string $type = 'lunara_oscar_pick' ) {
			list( $this->ID, $this->post_content, $this->post_type, $this->post_date, $this->menu_order ) = array( $id, $content, $type, $GLOBALS['site']['date'] ?? gmdate( 'Y-m-d H:i:s', 1785900000 + $id ), $GLOBALS['site']['picks'][ $id ]['turn'] ?? 0 );
		}
	}
	/** The calls of a year leave newest first, which is the highest ID here. */
	class WP_Query {
		public static $asked = 0;
		public $posts;
		public function __construct( array $args ) {
			++self::$asked;
			$picks = $GLOBALS['site']['picks'];
			krsort( $picks );
			foreach ( $args['meta_query'] as $rule ) {
				$picks = array_filter( $picks, static fn( $pick ) => (string) $rule['value'] === (string) ( $pick['meta'][ $rule['key'] ] ?? '' ) );
			}
			$this->posts = array_map( static fn( $id ) => new WP_Post( (int) $id, $picks[ $id ]['text'] ), array_keys( $picks ) );
		}
	}
	class WP_Error {
		public $code, $message, $data;
		public function __construct( $code, $message, $data ) {
			list( $this->code, $this->message, $this->data ) = array( $code, $message, $data );
		}
	}
	class WP_REST_Response {
		public $data, $headers = array();
		public function __construct( $data ) { $this->data = $data; }
		public function header( $name, $value ) { $this->headers[ $name ] = $value; }
	}

	/* WordPress, as far as the ballot uses it. */
	function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][ $priority ][] = $callback; }
	function add_filter( ...$hook ) { add_action( ...$hook ); }
	function do_action( $hook, ...$with ) {
		$callbacks = $GLOBALS['hooks'][ $hook ] ?? array();
		ksort( $callbacks );
		foreach ( array_merge( ...$callbacks ) as $callback ) {
			$callback( ...$with );
		}
	}
	/** The names of the year: those of the site here, and nominations and a show that are so many seconds from now. */
	function apply_filters( $hook, $value ) {
		$own = 'lunara_ballot_file' === $hook ? $GLOBALS['site']['file'] : array();
		if ( isset( $own['opens'] ) ) {
			$own['opens'] = gmdate( 'Y-m-d H:i:s', time() + $own['opens'] );
		}
		if ( isset( $own['named'] ) ) {
			$own['named'] = gmdate( 'Y-m-d', time() + $own['named'] );
		}
		return $own ? $own + $value : $value;
	}
	function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
	function update_option( $key, $value, $autoload = null ) { $GLOBALS['site']['options'][ $key ] = json_decode( (string) json_encode( $value ), true ); }
	function wp_next_scheduled( $event ) { return $GLOBALS['site']['planned'][ $event ] ?? false; }
	function wp_schedule_single_event( $time, $event ) { $GLOBALS['site']['planned'][ $event ] = $time - time(); }
	function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['site']['picks'][ $id ]['meta'][ $key ] ?? ''; }
	function update_post_meta( $id, $key, $value ) { $GLOBALS['site']['picks'][ $id ]['meta'][ $key ] = $value; }
	function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['site']['picks'][ $id ]['meta'][ $key ] ); }
	function add_post_meta( $id, $key, $value, $unique ) { return ! ( $unique && metadata_exists( 'post', $id, $key ) ) && update_post_meta( $id, $key, $value ); }
	function delete_post_meta( $id, $key ) { unset( $GLOBALS['site']['picks'][ $id ]['meta'][ $key ] ); }
	function get_the_terms( $id, $taxonomy ) {
		$race = $GLOBALS['site']['picks'][ $id ]['race'];
		return $race ? array( (object) array( 'name' => $race, 'slug' => sanitize_title( $race ) ) ) : false;
	}
	function get_term_by( $field, $slug, $taxonomy ) { return 'best-original-song' === $slug ? (object) array( 'name' => 'Best Original Song' ) : false; }
	function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' ); }
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
	function remove_accents( $text ) { return strtr( $text, array( 'á' => 'a', 'ã' => 'a', 'é' => 'e', 'è' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n' ) ); }
	function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
	function wp_strip_all_tags( $text ) { return trim( strip_tags( $text ) ); }
	function wptexturize( $text ) { return preg_replace( array( '/ -- /', '/(^|\s)"/', '/"/', "/'/" ), array( ' &#8212; ', '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
	function wp_json_encode( $value ) { return json_encode( $value ); }
	function wp_parse_args( $args, $defaults ) { return $args + $defaults; }
	function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
	function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
	function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
	function wp_date( $format, $time ) { return ( new DateTimeImmutable( '@' . $time ) )->setTimezone( new DateTimeZone( 'America/Chicago' ) )->format( $format ); }
	function wp_unique_id( $prefix ) { static $id = 0; return $prefix . ++$id; }
	function absint( $number ) { return abs( (int) $number ); }
	function __return_true() { return true; }
	function __( $text ) { return $text; }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
	function esc_attr( $text ) { return esc_html( $text ); }
	function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( $url ) ); }
	function esc_html_e( $text ) { echo esc_html( $text ); }
	function esc_html__( $text ) { return esc_html( $text ); }
	function home_url( $path = '' ) { return 'https://example.test' . $path; }
	function rest_url( $path ) { return home_url( '/wp-json/' . $path ); }
	function admin_url( $path ) { return home_url( '/wp-admin/' . $path ); }
	function current_user_can( $what ) { return in_array( $what, $GLOBALS['site']['can'], true ); }
	function is_admin() { return false; }
	function is_front_page() { return 'home' === $GLOBALS['site']['page']; }
	function is_singular() { return is_array( $GLOBALS['site']['page'] ); }
	function is_post_type_archive( $type ) { return "{$type} archive" === $GLOBALS['site']['page']; }
	function get_queried_object() { return new WP_Post( 8, $GLOBALS['site']['page'][0], 'page' ); }
	function has_block( $name, $post ) { return false !== strpos( is_object( $post ) ? $post->post_content : $GLOBALS['site']['home'], "<!-- wp:{$name} " ); }
	function wp_style_is( $name ) { return false; }
	function wp_enqueue_style( $name ) { $GLOBALS['assets'][] = "{$name} style"; }
	function wp_enqueue_script( $name, $uri, $needs ) { $GLOBALS['assets'][] = "{$name} script after " . implode( ', ', $needs ); }
	function wp_script_add_data() {}
	function register_rest_route( $space, $route, $methods ) { $GLOBALS['routes'][ "/{$space}{$route}" ] = array_column( $methods, null, 'methods' ); }
	function rest_ensure_response( $data ) { return new WP_REST_Response( $data ); }
	function add_submenu_page( $parent, $title, $label, $can, $slug, $callback ) {
		$GLOBALS['menu'][] = array( $parent, $label, $can, $slug );
		return 'the-screen';
	}

	/* The rest of the theme and the Oscars plugin, as far as the ballot asks them. */
	function lunara_resolve_theme_asset( $file ) { return array( 'path' => $file, 'uri' => home_url( '/theme/' . $file ) ); }
	function lunara_theme_asset_version( $path ) { return '1'; }
	function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['assets'][] = "{$name} in the head"; }
	function lunara_home_canvas_is_active() { return $GLOBALS['site']['canvas']; }
	function lunara_home_front_page_id() { return 1; }
	function lunara_get_home_section_order_map() { return array( 'dispatch' => 1, 'featured' => 2 ); }
	function lunara_get_home_section_mobile_order_map() { return array( 'dispatch' => 1, 'featured' => 4 ); }
	function lunara_archive_canvas_post( $type ) { return $GLOBALS['site']['archive'] ? new WP_Post( 7, $GLOBALS['site']['archive'], 'lunara_canvas' ) : null; }
	function lunara_is_oscars_portal_route() { return 'oscars' === $GLOBALS['site']['page']; }
	function lunara_oscars_portal_live_ready() { return $GLOBALS['site']['ledger']; }
	function lunara_oscars_portal_live_shows( $part ) { return 'board' === $part && $GLOBALS['site']['board']; }
	function lunara_get_title_poster_url_from_site( $tt ) { return $GLOBALS['site']['reviews'][ $tt ] ?? ''; }
	function lunara_image_upload_size( $url ) {
		$size = explode( 'x', (string) ( $GLOBALS['site']['uploads'][ basename( explode( '?', $url )[0] ) ] ?? '' ) );
		return 2 === count( $size ) ? array( 'width' => (int) $size[0], 'height' => (int) $size[1] ) : array();
	}
	function lunara_oscars_pick_visuals( $rows ) { return array_intersect_key( $GLOBALS['site']['pictures'], array_column( $rows, null, 'id' ) ); }
	function lunara_get_oscars_plugin() {
		return $GLOBALS['site']['ledger'] ? new class() {
			public function get_title_visual_package( $tt, $size, $remote ) {
				$GLOBALS['site']['asked'][] = $tt;
				return $GLOBALS['site']['tmdb'][ $tt ] ?? array();
			}
		} : null;
	}

	/** Take functions out of a theme file. */
	( static function ( string $file, string ...$names ): void {
		$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
		foreach ( $names as $name ) {
			$code  = '';
			$depth = 0;
			foreach ( array_slice( token_get_all( '<?php ' . substr( $source, strpos( $source, 'function ' . $name . '(' ) ) ), 1 ) as $token ) {
				$text   = is_array( $token ) ? $token[1] : $token;
				$code  .= $text;
				$depth += '{' === $text || '${' === $text ? 1 : ( '}' === $text ? -1 : 0 );
				if ( '}' === $text && 0 === $depth ) {
					break;
				}
			}
			eval( $code );
		}
	} )( 'inc/setup.php', 'lunara_image_cdn_crop_limit', 'lunara_image_cdn_crop_srcset', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_resize_wpcom_image_url' );
	function lunara_section_text( $attrs, $key ) { return trim( (string) ( $attrs[ $key ] ?? '' ) ); }
	require dirname( __DIR__ ) . '/inc/oscar-picks.php';
	$GLOBALS['hooks'] = array(); // Only what the ballot plans.
	require dirname( __DIR__ ) . '/inc/ballot.php';
	require dirname( __DIR__ ) . '/inc/ballot-night.php';

	/** Print something, and take the words. */
	$print   = static function ( callable $callback ): string {
		ob_start();
		$callback();
		return (string) ob_get_clean();
	};
	$answers = array(
		'races'  => static fn() => lunara_ballot_races(),
		'places' => static fn( $calls, $names ) => array_map( static fn( $call ) => lunara_ballot_place( $call, $names ), $calls ),
		'note'   => static fn( $text ) => lunara_ballot_note( $text ),
		'calls'  => static fn() => array_map( static fn( $race ) => array_column( $race, 'id' ), lunara_ballot_calls() ),
		'sizes'  => static fn( $races ) => array_map( static fn( $n ) => lunara_ballot_tile_size( $n, $races ), range( 0, $races - 1 ) ),
		'render' => static fn( $args = array() ) => array( lunara_render_ballot( $args ), $GLOBALS['assets'] ),
		'block'  => static fn( $attrs ) => lunara_section_ballot( $attrs ),
		'home'   => static fn() => lunara_render_home_ballot(),
		'head'   => static function () {
			lunara_ballot_head();
			return $GLOBALS['assets'];
		},
		'cost'   => static function () {
			lunara_ballot_head();
			return WP_Query::$asked;
		},
		'share'  => static fn( $tags ) => lunara_ballot_share_tags( $tags ),
		'visit'  => static function () {
			do_action( 'init' );
			return $GLOBALS['site']['planned'][ LUNARA_BALLOT_EVENT ] ?? null;
		},
		'look'   => static function () {
			unset( $GLOBALS['site']['planned'][ LUNARA_BALLOT_EVENT ] );
			do_action( LUNARA_BALLOT_EVENT );
			return array_intersect_key( $GLOBALS['site']['options'][ LUNARA_BALLOT_STILLS ], array( 'stills' => 1, 'posters' => 1 ) );
		},
		'happen' => static function ( ...$what ) {
			do_action( ...$what );
			return $GLOBALS['site']['planned'][ LUNARA_BALLOT_EVENT ] ?? null;
		},
		'rest'   => static function ( $method, $request = array() ) {
			do_action( 'rest_api_init' );
			$route = $GLOBALS['routes']['/lunara/v1/ballot'][ $method ];
			if ( ! call_user_func( $route['permission_callback'] ) ) {
				return array( 'status' => 403 );
			}
			$answer = call_user_func( $route['callback'], $request );
			return is_wp_error( $answer ) ? array( 'status' => $answer->data['status'], 'words' => $answer->message ) : array( 'status' => 200, 'winners' => (array) $answer->data['winners'], 'cache' => $answer->headers['Cache-Control'] ?? '' );
		},
		'menu'   => static function () {
			do_action( 'admin_menu' );
			do_action( 'load-the-screen' );
			do_action( 'admin_enqueue_scripts' );
			return array( $GLOBALS['menu'], $GLOBALS['assets'] );
		},
		'screen' => static fn() => $print( 'lunara_ballot_screen' ),
	);
	$answer  = $answers[ $question ]( ...$with );
	echo json_encode( array( $answer, $GLOBALS['site'] ) );
	exit;
}

/* --------------------------------------------------------------- The site ---- */

/** A call of Lunara Film. */
function pick( string $race, string $film, string $person = '', string $status = 'contender', array $more = array() ): array {
	return array(
		'race' => $race,
		'text' => $more['text'] ?? "<!-- wp:paragraph -->\n<p>{$film} is the call of the desk &#8211; today.</p>\n<!-- /wp:paragraph -->",
		'meta' => array_diff_key( $more, array( 'text' => 1 ) ) + array(
			'_lunara_pick_ceremony_year' => '2027',
			'_lunara_pick_film'          => $film,
			'_lunara_pick_person'        => $person,
			'_lunara_pick_status'        => $status,
		),
	);
}

$GLOBALS['site'] = array(
	'file'     => array(
		'opens'    => 80 * DAY_IN_SECONDS,
		'named'    => 28 * DAY_IN_SECONDS,
		'nominees' => false,
		'films'    => array(
			'harbor'  => array( 'Amber Harbor', 'tt1000001', '/harbor-poster.jpg' ),
			'orchard' => array( 'Glass Orchard', 'tt1000002', '/orchard-poster.jpg' ),
			'lantern' => array( 'Lantern Story', 'tt1000003' ),
			'station' => array( 'Birch Station', 'tt1000004' ),
			'candle'  => array( 'Low Candle', '' ),
		),
		'races'    => array(
			'best-picture'       => array( 'harbor', 'orchard', 'lantern', 'station', 'candle' ),
			'best-director'      => array( array( 'harbor', 'Ada Coal' ), array( 'orchard', 'Lena Holm' ), array( 'lantern', 'Iris Vale and Omar Reed' ) ),
			'best-original-song' => array( array( 'harbor', '“The Tide”' ), array( 'orchard', '“Glass”' ), array( 'lantern', '“Oil”' ) ),
			'best-actor'         => array( array( 'harbor', 'Björn Ek' ), array( 'harbor', 'Paul North' ), array( 'station', 'Otto Vale' ) ),
			'best-casting'       => array( array( 'orchard', 'Eva Lund' ), array( 'candle', 'Rosa Pike' ), array( 'station', 'Sam Birch' ) ),
			'best-editing'       => array( array( 'harbor', 'Mia Snow' ), array( 'orchard', 'Tom Frost' ) ),
			'best-sound'         => array( 'harbor', 'lantern', 'station' ),
		),
	),
	'picks'    => array(
		11 => pick( 'Best Picture', 'Amber Harbor', '', 'contender', array( '_lunara_pick_imdb_id' => 'tt1000001' ) ),
		12 => pick( 'Best Picture', 'Glass Orchard', '', 'front_runner', array( '_lunara_pick_imdb_id' => 'tt1000002' ) ),
		13 => pick( 'Best Picture', 'Birch Station', '', 'contender' ),
		14 => pick( 'Best Director', 'Lantern Story', 'Omar Reed', 'predicted' ),
		15 => pick( 'Best Actor', 'Amber Harbor', 'Bjorn Ek', 'watchlist', array( '_lunara_pick_imdb_id' => 'tt1000001' ) ),
		16 => pick( 'Best Sound', 'Low Candle', 'Nora Bell', 'contender' ),
		17 => pick( '', 'Amber Harbor' ),
		10 => pick( 'Best Casting', 'Birch Station', 'Sam Birch' ),
		18 => pick( 'Best Picture', 'Old Film', '', 'front_runner', array( '_lunara_pick_ceremony_year' => '2026' ) ),
	),
	'options'  => array(),
	'planned'  => array(),
	'pictures' => array(
		12 => array( 'src' => 'https://i0.wp.com/example.test/wp-content/uploads/orchard.jpg', 'width' => 2400, 'height' => 1600 ),
		14 => array( 'src' => 'https://i0.wp.com/example.test/wp-content/uploads/lantern.jpg', 'width' => 800, 'height' => 1200 ),
	),
	'tmdb'     => array(),
	'asked'    => array(),
	'reviews'  => array(),
	'uploads'  => array(),
	'can'      => array(),
	'page'     => '',
	'home'     => '',
	'archive'  => '',
	'canvas'   => false,
	'ledger'   => true,
	'board'    => true,
	'address'  => array(),
);

/**
 * Send a request, and keep the site as it leaves it.
 *
 * @return mixed What the question answers.
 */
function ask( string $question, ...$with ) {
	$pipes   = array();
	$process = proc_open( array( PHP_BINARY, __FILE__, '--request' ), array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) ), $pipes );
	fwrite( $pipes[0], (string) json_encode( array( $question, $with, $GLOBALS['site'] ) ) );
	fclose( $pipes[0] );
	$said   = (string) stream_get_contents( $pipes[1] );
	$faults = (string) stream_get_contents( $pipes[2] );
	proc_close( $process );
	$answer = json_decode( $said, true );
	if ( ! is_array( $answer ) || '' !== $faults ) {
		throw new RuntimeException( "The request \"{$question}\" failed: " . substr( $faults . $said, 0, 1500 ) );
	}
	$GLOBALS['site'] = $answer[1];
	return $answer[0];
}

/** The same request on a site with changes, which it forgets after it. */
function ask_with( array $changes, string $question, ...$with ) {
	$site            = $GLOBALS['site'];
	$GLOBALS['site'] = array_replace( $site, $changes );
	$answer          = ask( $question, ...$with );
	$GLOBALS['site'] = $site;
	return $answer;
}

/** The names of this year, with other facts. */
function file_with( array $facts ): array {
	return array( 'file' => $facts + $GLOBALS['site']['file'] );
}

/* -------------------------------------------------------- For the browser ---- */

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	$real   = array_intersect_key( require dirname( __DIR__ ) . '/inc/ballot-2027.php', array( 'films' => 1, 'races' => 1, 'nominees' => 1 ) );
	$calls  = array();
	$photos = array();
	foreach ( array_keys( $real['races'] ) as $n => $slug ) {
		$name                 = (array) $real['races'][ $slug ][ $n % count( $real['races'][ $slug ] ) ];
		$film                 = $real['films'][ $name[0] ];
		$calls[ 100 + $n ]    = pick( ucwords( str_replace( '-', ' ', $slug ) ), $film[0], $name[1] ?? '', 'contender', array( '_lunara_pick_imdb_id' => $film[1], 'text' => '<p>The desk has 2 or 3 sentences on every call, so this one is as long as the longest of them. It says what the film does, who does it, and why the branch that votes on it could agree.</p>' ) );
		$photos[ 100 + $n ]   = array( 'src' => "https://i0.wp.com/example.test/wp-content/uploads/call-{$n}.jpg", 'width' => 1500, 'height' => $n % 5 ? 1000 : 2000 );
	}
	$GLOBALS['site']['picks'] += array(
		19 => pick( 'Best Editing', 'Lantern Story', 'Ida North' ),
		20 => pick( 'Best Original Song', 'Amber Harbor', '“The Tide”' ),
	);
	// One film stands in 13 races, and the desk calls it in all of them.
	$terms  = array_slice( array_keys( $real['races'] ), 0, 13 );
	$record = array(
		'file'  => array( 'races' => array_fill_keys( $terms, array( 'harbor', 'orchard', 'lantern' ) ) ) + $GLOBALS['site']['file'],
		'picks' => array_map( static fn( $slug ) => pick( ucwords( str_replace( '-', ' ', $slug ) ), 'Amber Harbor' ), $terms ),
	);
	$GLOBALS['site']['options']['lunara_ballot_stills'] = array( 'films' => '', 'seen' => time(), 'stills' => array( 'tt1000001' => '/harbor.jpg', 'tt1000002' => '/orchard.jpg', 'tt1000003' => '/lantern.jpg' ), 'posters' => array( 'tt1000004' => '/station.jpg' ) );
	$home = array( 'page' => 'home' );
	echo json_encode(
		array(
			'home'     => ask_with( $home, 'home' ),
			'page'     => ask( 'render', array( 'anchor' => 'oscars-board' ) )[0],
			'nominees' => ask_with( file_with( array( 'nominees' => true, 'letter' => 'b' ) ) + array( 'picks' => $GLOBALS['site']['picks'] + array( 21 => pick( 'Best Sound', 'Amber Harbor' ) ) ), 'render' )[0],
			'real'     => ask_with( array( 'file' => $real + array( 'opens' => 80 * DAY_IN_SECONDS ), 'picks' => $calls, 'pictures' => $photos ), 'render' )[0],
			'record'   => ask_with( $record, 'render' )[0],
			'screen'   => ask_with( array( 'can' => array( 'publish_posts' ) ), 'screen' ),
		)
	);
	exit;
}

/* ---------------------------------------------------------------- Checks ---- */

$checks = 0;
function same( $actual, $expected, string $message ): void {
	if ( $actual !== $expected ) {
		throw new RuntimeException( $message . "\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) );
	}
	++$GLOBALS['checks'];
}
function yes( bool $value, string $message ): void { same( $value, true, $message ); }

/** Text or attributes for an XPath. */
function find( string $html, string $path ): array {
	$document = new DOMDocument();
	@$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- HTML5 tags are unknown to libxml.
	$found = array();
	foreach ( ( new DOMXPath( $document ) )->query( $path ) as $node ) {
		$found[] = trim( (string) preg_replace( '/\s+/', ' ', $node->nodeValue ) );
	}
	return $found;
}

// 1. The names of this year.
$year = require dirname( __DIR__ ) . '/inc/ballot-2027.php';
preg_match_all( "/'(Best [^']+)'/", file_get_contents( dirname( __DIR__ ) . '/inc/oscar-picks.php' ), $terms );
$terms = array_map( static fn( $term ) => trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $term ) ), '-' ), $terms[1] );
same( array_diff( array_keys( $year['races'] ), $terms ), array(), 'Each race is a category that Oscar Picks has' );
$used = array();
foreach ( $year['races'] as $race => $names ) {
	yes( count( $names ) >= 5 && count( $names ) <= 10, "{$race} has 5 to 10 names" );
	same( count( array_unique( array_map( 'serialize', $names ) ) ), count( $names ), "{$race} has no name twice" );
	$used = array_merge( $used, array_map( static fn( $name ) => ( (array) $name )[0], $names ) );
}
same( array( array_diff( $used, array_keys( $year['films'] ) ), array_diff( array_keys( $year['films'] ), $used ) ), array( array(), array() ), 'Each name has its film, and each film a race' );
$numbers = array_column( $year['films'], 1 );
same( array( count( array_unique( $numbers ) ), preg_grep( '/^tt\d{7,8}$/', $numbers, PREG_GREP_INVERT ) ), array( count( $numbers ), array() ), 'Each film has an IMDb number of its own' );
$posters = array_column( $year['films'], 2 );
same( array( count( array_unique( $posters ) ), preg_grep( '#^/[A-Za-z0-9]{20,}\.jpg$#', $posters, PREG_GREP_INVERT ) ), array( count( $year['films'] ), array() ), 'And a poster of its own' );
yes( 2027 === $year['year'] && '2027' === substr( $year['opens'], 0, 4 ) && $year['named'] < $year['opens'] && 1 === preg_match( '/^[a-z]$/', $year['letter'] ), 'The nominations come before the show, and the letter is one letter' );

// 2. The races: those that the desk calls.
$races = ask( 'races' );
same( array_keys( $races ), array( 'best-picture', 'best-director', 'best-actor', 'best-casting', 'best-sound' ), 'In the order of the file, without a race that has no call' );
same( array_column( $races, 'place' ), array( 0, 1, 3, 4, 6 ), 'A race keeps its place in the file, so a link stays right when a race joins' );
same( array_map( static fn( $race ) => array( $race['pick']['id'], $race['call'] ), array_values( $races ) ), array( array( 12, 1 ), array( 14, 2 ), array( 15, 0 ), array( 10, 2 ), array( 16, 3 ) ), 'The strongest call stands for a race, and it is one of the names' );
same( array( $races['best-picture']['name'], $races['best-picture']['short'] ), array( 'Best Picture', 'Picture' ), 'A tile has the short name' );
same( array_column( $races['best-picture']['names'], 'key' ), array( 'tt1000001', 'tt1000002', 'tt1000003', 'tt1000004', 'low-candle' ), 'A film has its IMDb number as a key, or its name' );
same( $races['best-director']['names'][2], array( 'film' => 'Lantern Story', 'tt' => 'tt1000003', 'person' => 'Iris Vale and Omar Reed', 'id' => 'tt1000003', 'key' => 'tt1000003:iris-vale-and-omar-reed' ), 'Two people stand for one film' );
same( array( count( $races['best-sound']['names'] ), end( $races['best-sound']['names'] )['key'] ), array( 4, 'low-candle:nora-bell' ), 'Before the nominations a call joins its race' );
same( $races['best-sound']['pick']['note'], 'Low Candle is the call of the desk – today.', 'The words of the call, without its markup' );
foreach ( array( 'The film\'s "quiet" rooms -- and its sea.', 'The film&#039;s &quot;quiet&quot; rooms &#8212; and its sea.', 'The film&rsquo;s “quiet” rooms &mdash; and its sea.' ) as $words ) {
	same( ask( 'note', "<p>{$words}</p>" ), 'The film’s “quiet” rooms — and its sea.', 'Its marks are those of a book, however the text keeps them: ' . $words );
}
same( ask( 'note', '<p>Black &amp; white, 4 &lt; 5.</p>' ), 'Black & white, 4 < 5.', 'A sign that is no mark stays as it is' );
same( array( ask( 'calls' )['best-picture'], ask_with( array( 'date' => '2026-08-05 20:17:18' ), 'calls' )['best-picture'] ), array( array( 12, 13, 11 ), array( 12, 11, 13 ) ), 'Of equal calls the newest is first, and calls of one moment stand as they were written' );
same( ask_with( array( 'picks' => array_replace_recursive( $GLOBALS['site']['picks'], array( 13 => array( 'turn' => 1 ), 11 => array( 'turn' => 2 ) ) ) ), 'calls' )['best-picture'], array( 13, 11, 12 ), 'The Oscar Desk sets the order. A call that it did not place comes last, also a strong one' );
$whole = 'The first sentence of this call says why the film is the one to beat this year. The second one has a number in it, 1.5, and it ends with a word in quotes, “home.”';
$one   = 'J. J. Vale made a film of one sentence that goes on and on, ' . str_repeat( 'and on, ', 20 ) . 'until it ends.';
same(
	array( ask( 'note', "<p>{$whole}</p>" ), ask( 'note', "<p>{$whole}</p>\n<p>" . str_repeat( 'More words follow here. ', 40 ) . '</p>' ), ask( 'note', $one ) ),
	array( $whole, $whole, substr( $one, 0, 178 ) . '…' ),
	'A long text gives its first sentences, or as many whole words as there is room for'
);

$editing = $GLOBALS['site']['picks'] + array( 19 => pick( 'Best Editing', 'Lantern Story', 'Ida North' ) );
same( count( ask_with( array( 'picks' => $editing ), 'races' )['best-editing']['names'] ), 3, 'With its call, a race of 2 names is long enough' );
same( array_keys( ask_with( array( 'picks' => $editing ) + file_with( array( 'nominees' => true ) ), 'races' ) ), array( 'best-picture', 'best-director', 'best-actor', 'best-casting' ), 'After the nominations only a nominee can win, and a race without a call waits for one' );
$gone                          = $GLOBALS['site']['file'];
$gone['races']['best-picture'] = array( 'harbor', 'lantern', 'station' );
same( ask_with( array( 'file' => array( 'nominees' => true ) + $gone ), 'races' )['best-picture']['pick']['id'], 13, 'When the strongest call is not nominated, the newest of the others stands' );
$won                                         = $GLOBALS['site']['picks'];
$won[12]['meta']['_lunara_pick_status']        = 'lost';
$won[12]['meta']['_lunara_pick_status_before'] = 'front_runner';
same( ask_with( array( 'picks' => $won ), 'races' )['best-picture']['pick']['id'], 12, 'A call that missed stays the call of its race' );

$call  = static fn( string $film, string $person = '', string $tt = '' ) => compact( 'film', 'person', 'tt' );
$names = array(
	array( 'film' => 'Amber Harbor', 'tt' => 'tt1000001', 'person' => 'Björn Ek' ),
	array( 'film' => 'Amber Harbor', 'tt' => 'tt1000001', 'person' => 'Paul North' ),
	array( 'film' => 'Lantern Story', 'tt' => 'tt1000003', 'person' => '' ),
	array( 'film' => 'Low Candle', 'tt' => '', 'person' => 'Iris Vale and Omar Reed' ),
);
same(
	ask( 'places', array( $call( 'Amber Harbor', 'P. North' ), $call( 'AMBER HARBOR!', 'Bjorn Ek' ), $call( 'Another title', 'Paul North', 'tt1000001' ), $call( 'Lantern Story', 'Nora Bell' ), $call( 'Low Candle', 'Iris Vale', 'tt9' ), $call( 'Low Candle', 'Omar Reed' ), $call( 'Amber Harbor', 'Otto Vale' ), $call( 'Amber Harbor', '', 'tt1000009' ), $call( 'Amber Harbor' ) ), $names ),
	array( 1, 0, 1, 2, 3, 3, -1, -1, 0 ),
	'A call finds its name by the film and the last name, with other signs and accents too'
);

$songs = array_map( static fn( $song ) => array( 'film' => 'Amber Harbor', 'tt' => 'tt1000001', 'person' => $song ), array( '“I Sang to You”', '“Waiting for You”' ) );
same( ask( 'places', array( $call( 'Amber Harbor', '“Waiting for You”', 'tt1000001' ), $call( 'Amber Harbor', '“I Sang to You”', 'tt1000001' ) ), $songs ), array( 1, 0 ), 'Of 2 songs that end with the same word, the call finds its own' );

// 3. The sheet has no gap, when a browser puts one tile after the other in its rows.
foreach ( range( 5, 24 ) as $count ) {
	$sizes = ask( 'sizes', $count );
	foreach ( array( 2, 3, 6 ) as $columns ) {
		$taken = array();
		$at    = 0;
		foreach ( $sizes as $size ) {
			$large = false !== strpos( $size, 'is-large' );
			$wide  = $large || preg_match( "/ is-wide-{$columns}\b/", $size ) ? 2 : 1;
			while ( $at % $columns + $wide > $columns || array_intersect( range( $at, $at + $wide - 1 ), $taken ) ) {
				++$at;
			}
			foreach ( $large ? array( $at, $at + $columns ) : array( $at ) as $from ) {
				array_push( $taken, ...range( $from, $from + $wide - 1 ) );
			}
			$at += $wide;
		}
		sort( $taken );
		same( array( $taken, count( $taken ) % $columns ), array( range( 0, count( $taken ) - 1 ), 0 ), "{$count} tiles fill all rows of {$columns} columns" );
	}
}

// 4. What a page prints.
list( $html, $assets ) = ask( 'render' );
$facts                 = json_decode( find( $html, '//section/@data-lunara-ballot' )[0], true );
yes( abs( $facts['opens'] - time() - 80 * DAY_IN_SECONDS ) < 30, 'The script knows when the show begins' );
unset( $facts['opens'] );
same( $facts, array( 'year' => 2027, 'letter' => 'a', 'nominees' => false, 'winners' => array(), 'results' => 'https://example.test/wp-json/lunara/v1/ballot', 'send' => 'https://example.test/oscars/', 'stills' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => $GLOBALS['site']['pictures'][12]['src'], 'tt1000003' => $GLOBALS['site']['pictures'][14]['src'] ), 'tall' => array( 'tt1000001', 'tt1000003' ), 'posters' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => '/orchard-poster.jpg' ) ), 'And the rest of the facts' );
yes( false !== strpos( $html, '&quot;winners&quot;:{}' ), 'No winners are an object, as later' );
same( find( $html, '//h2' ), array( 'Your Oscar ballot' ), 'It has one heading' );
same( find( $html, '//*[@class="lunara-ballot-copy"]' ), array( 'Mark 5 winners. Compare with Lunara Film.' ), 'The introduction counts the races' );
same( find( $html, '//section/@aria-labelledby' ), find( $html, '//h2/@id' ), 'The heading names the section' );
same( find( $html, '//*[@role="heading"]' ), array( 'Best Picture', 'Best Director', 'Best Actor', 'Best Casting', 'Best Sound' ), 'Each race has a heading' );
same( array( find( $html, '//*[@data-place]/@data-place' ), find( $html, '//*[@data-place]/@data-call' ) ), array( array( '0', '1', '3', '4', '6' ), array( '1', '2', '0', '2', '3' ) ), 'The script finds the place of a race and its call' );
same( find( $html, '//*[@data-race="best-actor"]//button' ), array( 'Björn Ek Amber Harbor', 'Paul North Amber Harbor', 'Otto Vale Birch Station' ), 'A person stands with the film' );
same( array_unique( find( $html, '//button/@aria-pressed' ) ), array( 'false' ), 'No name has a mark' );
same( array( count( find( $html, '//li[contains(@class,"tile")]' ) ), find( $html, '//li[contains(@class,"tile")]/p[contains(@class,"name")]' ) ), array( 5, array( 'Glass Orchard', 'Omar Reed', 'Bjorn Ek', 'Sam Birch', 'Nora Bell' ) ), 'The sheet has all calls, with the person that the desk named' );
same( find( $html, '//li[@data-race="best-director"]/p' ), array( 'Director', 'Omar Reed', 'Lantern Story', 'Lantern Story is the call of the desk – today.' ), 'A tile has the race, the call, the film and the words' );
same( array( find( $html, '//li/img/@alt' ), array_unique( find( $html, '//li/img/@loading' ) ), find( $html, '//li/img/@class' ) ), array( array( '', '', '' ), array( 'lazy' ), array( 'is-tall', 'is-tall' ) ), 'Three calls have a picture, and two of them are taller than wide' );
same( array( find( $html, '//*[@data-race="best-actor"]//*[contains(@class,"names")]/@class' ), find( $html, '//*[@data-race="best-actor"]//*[contains(@class,"names")]/@style' ), array_map( 'count', array( find( $html, '//*[@data-race="best-picture"]//*[@class="lunara-ballot-pair"]' ), find( $html, '//*[@data-race="best-picture"]//*[@class="lunara-ballot-pair"][1]//button' ) ) ) ), array( array( 'lunara-ballot-names' ), array( '--all:3;--word:5' ), array( 3, 2 ) ), 'The names stand in pairs, and the page knows how many there are and how long the longest word is' );
yes( false !== strpos( find( $html, '//li/img/@srcset' )[0], '420w' ) && false !== strpos( find( $html, '//li/img/@srcset' )[0], '2400w' ) && false !== strpos( find( $html, '//li/img/@sizes' )[0], '34vw' ), 'The picture has sizes for a phone and for a large screen' );
$source = static function ( array $facts ) {
	return find( ask_with( file_with( $facts ), 'render' )[0], '//*[@class="lunara-ballot-source"]/text()[1]' )[0];
};
$from = 'names from the Critics Choice Awards, the Golden Globes and Lunara Film.';
same( $source( array() ), 'Until ' . gmdate( 'F j', time() + 28 * DAY_IN_SECONDS ) . ': ' . $from, 'It says where the names come from' );
same( $source( array( 'named' => 0 ) ), 'Until ' . gmdate( 'F j' ) . ': ' . $from, 'Also on the day of the nominations' );
same( $source( array( 'named' => -DAY_IN_SECONDS ) ), ucfirst( $from ), 'Without the nominees it names no day that is past' );
same( find( $html, '//*[@class="lunara-ballot-source"]/a/@href' ), array( 'https://example.test/oscar-picks/' ), 'A reader finds all calls' );
same( array( false === strpos( $html, 'data-home' ), false === strpos( $html, '--ballot-order' ), find( $html, '//section/span/@id' ) ), array( true, true, array() ), 'It has no place in an order, and no second name' );
same( $assets, array( 'lunara-ballot style', 'lunara-ballot script after lunara-page-lifecycle' ), 'It brings its stylesheet and its script' );
yes( false !== strpos( $html, '<noscript><style>' ), 'Without scripts a browser shows the sheet' );

same( find( ask_with( array( 'can' => array( 'publish_posts' ) ), 'render' )[0], '//*[@class="lunara-ballot-source"]/a[2]/@href' ), array( 'https://example.test/wp-admin/edit.php?post_type=lunara_oscar_pick&page=lunara-oscar-night' ), 'An editor finds the screen for the night' );
$nominees = file_with( array( 'nominees' => true ) ) + array( 'picks' => $GLOBALS['site']['picks'] + array( 21 => pick( 'Best Sound', 'Amber Harbor' ) ) );
same( find( ask_with( $nominees, 'render' )[0], '//*[@class="lunara-ballot-source"]/text()[1]' ), array( 'The nominees of the 99th Academy Awards.' ), 'After the nominations the names are the nominees' );
same( find( ask( 'render', array( 'anchor' => 'oscars-board' ) )[0], '//section/span/@id' ), array( 'oscars-board' ), 'The links to the board find it' );
same( find( ask( 'block', array( 'title' => 'Mine & yours', 'copy' => ' <b>Two</b> words ' ) ), '//h2 | //*[@class="lunara-ballot-copy"]' ), array( 'Mine & yours', '<b>Two</b> words' ), 'The words of a block are its own, and they are only words' );

foreach ( array(
	'no calls'                      => array( 'picks' => array() ),
	'calls for 4 races'             => array( 'picks' => array_diff_key( $GLOBALS['site']['picks'], array( 16 => 1 ) ) ),
	'a season that is over'         => file_with( array( 'opens' => -8 * DAY_IN_SECONDS - 60 ) ),
) as $name => $changes ) {
	same( array( ask_with( $changes, 'render' ), ask_with( $changes + array( 'page' => 'home' ), 'home' ), ask_with( $changes + array( 'page' => 'home' ), 'head' ) ), array( array( '', array() ), '', array() ), "With {$name} there is no ballot, and no stylesheet for it" );
}
yes( '' !== ask_with( file_with( array( 'opens' => -8 * DAY_IN_SECONDS + 600 ) ), 'render' )[0], 'The score stays for 8 days' );

// 5. Where it stands.
$block = '<!-- wp:lunara/oscar-ballot /-->';
foreach ( array(
	'Home'                              => array( array( 'page' => 'home' ), array( true, true ) ),
	'Home in blocks, without the block' => array( array( 'page' => 'home', 'canvas' => true ), array( false, false ) ),
	'Home with the block'               => array( array( 'page' => 'home', 'home' => $block ), array( false, false ) ),
	'a page with the block'             => array( array( 'page' => array( $block ) ), array( false, true ) ),
	'a page without it'                 => array( array( 'page' => array( 'Hello' ) ), array( false, false ) ),
	'the Reviews page with the block'   => array( array( 'page' => 'review archive', 'archive' => $block ), array( false, true ) ),
	'the Journal page without a layout' => array( array( 'page' => 'journal archive' ), array( false, false ) ),
	'the front page of the Oscars'      => array( array( 'page' => 'oscars' ), array( false, true ) ),
	'the same, without the board'       => array( array( 'page' => 'oscars', 'board' => false ), array( false, false ) ),
	'the same, with an older plugin'    => array( array( 'page' => 'oscars', 'ledger' => false ), array( false, false ) ),
) as $name => list( $changes, $expected ) ) {
	same( array( '' !== ask_with( $changes, 'home' ), array( 'lunara-ballot in the head' ) === ask_with( $changes, 'head' ) ), $expected, "{$name}: the section by itself, and the stylesheet in the head" );
}
same( array( ask_with( array( 'page' => array( 'Hello' ) ), 'cost' ), ask_with( array( 'page' => 'home' ), 'cost' ) ), array( 0, 1 ), 'A page without the ballot does not ask for the calls' );
$home = ask_with( array( 'page' => 'home' ), 'home' );
same( array( find( $home, '//section/@style' ), 1 === substr_count( $home, ' data-home' ) ), array( array( '--ballot-order:99;--ballot-order-phone:99' ), true ), 'On Home it is the last section, on a computer and on a phone' );

// 6. The preview of a link that a reader sends.
$tags = array( 'og:title' => 'LUNARA FILM', 'og:url' => 'https://example.test/oscars/' );
same( ask_with( array( 'page' => 'oscars', 'address' => array( 'ballot' => 'a-1' ) ), 'share', $tags ), array( 'og:title' => 'My 2027 Oscar ballot', 'og:url' => 'https://example.test/oscars/', 'og:description' => 'I marked my winners in 5 races. Mark yours, and see where we agree.' ), 'It says what the link is' );
same( ask_with( file_with( array( 'opens' => -60 ) ) + array( 'page' => 'oscars', 'address' => array( 'ballot' => 'a-1' ) ), 'share', $tags )['og:description'], 'I marked my winners in 5 races. See how my ballot does against Lunara Film.', 'After the start nobody can mark, so it does not ask for that' );
foreach ( array( 'no ballot in the address' => array( 'page' => 'oscars' ), 'a page without the section' => array( 'page' => '', 'address' => array( 'ballot' => 'a-1' ) ) ) as $name => $changes ) {
	same( ask_with( $changes, 'share', $tags ), $tags, "The preview stays as it is with {$name}" );
}

// 7. The pictures of the films: a poster above each name, and a wide picture for the stage and the sheet.
$shown = static fn( array $changes = array() ) => array_intersect_key( json_decode( find( ask_with( $changes, 'render' )[0], '//section/@data-lunara-ballot' )[0], true ), array( 'stills' => 1, 'tall' => 1, 'posters' => 1 ) );
same( ask( 'visit' ), 0, 'The first visit plans a look at once' );
$tmdb                    = static fn( string $kind, string $file ) => "https://image.tmdb.org/t/p/{$kind}/{$file}";
$GLOBALS['site']['tmdb'] = array(
	'tt1000001' => array( 'title' => 'Amber Harbor', 'backdrop_url' => $tmdb( 'original', 'harbor.jpg' ), 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'harbor-other.jpg' ) ) ),
	'tt1000002' => array( 'title' => 'Another Film', 'backdrop_url' => $tmdb( 'w1280', 'wrong.jpg' ) ),
	'tt1000003' => array( 'title' => 'Historia de una linterna', 'tmdb' => array( 'title' => 'LANTERN STORY' ), 'backdrop_url' => $tmdb( 'w1280', 'lantern.jpg' ) ),
	'tt1000004' => array( 'title' => 'Birch Station', 'backdrop_url' => '', 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'station.jpg' ) ) ),
);
same( ask( 'look' ), array( 'stills' => array( 'tt1000001' => '/harbor.jpg', 'tt1000003' => '/lantern.jpg' ), 'posters' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => '/orchard-poster.jpg', 'tt1000004' => '/station.jpg' ) ), 'A look keeps the wide picture of a film, and the poster in the file or else the one at TMDB' );
same( $GLOBALS['site']['asked'], array( 'tt1000001', 'tt1000002', 'tt1000003', 'tt1000004' ), 'It asks once for each film that has a number' );
same( ask( 'visit' ), null, 'With fresh pictures a visit plans nothing' );
same(
	$shown(),
	array(
		'stills'  => array( 'tt1000001' => '/harbor.jpg', 'tt1000002' => $GLOBALS['site']['pictures'][12]['src'], 'tt1000003' => '/lantern.jpg', 'tt1000004' => '/station.jpg' ),
		'tall'    => array( 'tt1000004' ),
		'posters' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => '/orchard-poster.jpg', 'tt1000004' => '/station.jpg' ),
	),
	'The page tells them to the script. Without a wide picture, a film has the picture of its call, or else its poster'
);
$sheet = static fn( array $changes = array() ) => preg_replace( '#^https://(?:i0\.wp\.com/)?|\?.*$#', '', find( ask_with( $changes, 'render' )[0], '//li/img/@src' ) );
same( $sheet(), array( 'example.test/wp-content/uploads/orchard.jpg', 'example.test/wp-content/uploads/lantern.jpg', 'image.tmdb.org/t/p/original/harbor.jpg', 'image.tmdb.org/t/p/original/station.jpg' ), 'On the sheet a call has its own picture, or else the one of its film' );

$wrong = array( 'tt1000004' => array( 'title' => 'Another Film', 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'wrong.jpg' ) ) ) );
same( ask_with( array( 'options' => array(), 'tmdb' => $wrong ), 'look' ), array( 'stills' => array(), 'posters' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => '/orchard-poster.jpg' ) ), 'A picture of another film is worse than none' );
$GLOBALS['site']['tmdb'] = array( 'tt1000004' => array( 'title' => 'Birch Station', 'backdrop_url' => $tmdb( 'w1280', 'station.png' ) ), 'tt1000003' => array( 'title' => 'Lantern Story', 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'lantern-poster.jpg' ) ) ) );
$kept                    = array( 'stills' => array( 'tt1000004' => '/station.png', 'tt1000001' => '/harbor.jpg', 'tt1000003' => '/lantern.jpg' ), 'posters' => array( 'tt1000001' => '/harbor-poster.jpg', 'tt1000002' => '/orchard-poster.jpg', 'tt1000003' => '/lantern-poster.jpg', 'tt1000004' => '/station.jpg' ) );
same( ask( 'look' ), $kept, 'New pictures come, and a film that does not answer keeps its last ones' );

// A review on this site says which poster a film has.
$uploads = 'https://i0.wp.com/example.test/wp-content/uploads/';
$own     = array(
	'reviews' => array( 'tt1000001' => $tmdb( 'w500', 'harbor-review.jpg' ), 'tt1000002' => "{$uploads}orchard-tall.jpg?resize=683%2C1024&ssl=1", 'tt1000003' => "{$uploads}lantern-wide.jpg?ssl=1", 'tt1000004' => 'https://elsewhere.test/station.jpg' ),
	'uploads' => array( 'orchard-tall.jpg' => '1000x1500', 'lantern-wide.jpg' => '1600x900' ),
);
$found   = ask_with( $own, 'look' )['posters'];
same( array( $found['tt1000001'], $found['tt1000003'], $found['tt1000004'] ), array( '/harbor-review.jpg', '/lantern-poster.jpg', '/station.jpg' ), 'The poster of a review comes first, but not a wide picture, and not one without a known size' );
same( preg_match_all( '#orchard-tall\.jpg\?w=(\d+)[^ ]* \1w#', $found['tt1000002'][1], $sizes ), 4, 'An upload has 4 sizes' );
same( array( $sizes[1], 1 === substr_count( $found['tt1000002'][0], 'w=342&' ) ), array( array( '185', '342', '500', '780' ), true ), 'From a small phone to a large screen' );
same( array( ask_with( array(), 'happen', 'lunara_title_poster_changed', 'tt1000002' ), ask_with( array(), 'happen', 'lunara_title_poster_changed', 'tt1000009' ) ), array( MINUTE_IN_SECONDS, null ), 'When it changes, the ballot looks again, but only for a film that it has' );

// A nominee can come without a poster. The look finds it later.
$films               = $GLOBALS['site']['file']['films'];
$films['lantern'][2] = '';
$found               = ask_with( file_with( compact( 'films' ) ) + array( 'tmdb' => array( $films['lantern'][1] => array( 'title' => $films['lantern'][0], 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'lantern-new.jpg' ) ) ) ) ), 'look' );
same( $found['posters'][ $films['lantern'][1] ], '/lantern-new.jpg', 'A film whose poster is not known in the list gets the one that TMDB has' );

// A call can bring a film that the file does not have.
$new = array( 'picks' => $GLOBALS['site']['picks'] + array( 22 => pick( 'Best Director', 'Quiet Meadow', 'Ines Roth', 'watchlist', array( '_lunara_pick_imdb_id' => 'tt1000009' ) ) ) );
same( ask_with( $new, 'happen', 'save_post_lunara_oscar_pick', 22 ), MINUTE_IN_SECONDS, 'A call that comes or changes plans a look' );
$found = ask_with( $new + array( 'tmdb' => array( 'tt1000009' => array( 'title' => 'Quiet Meadow', 'backdrop_url' => $tmdb( 'w1280', 'meadow.jpg' ), 'tmdb' => array( 'poster_full' => $tmdb( 'original', 'meadow-poster.jpg' ) ) ) ) ), 'look' );
same( array( $found['stills']['tt1000009'] ?? '', $found['posters']['tt1000009'] ?? '' ), array( '/meadow.jpg', '/meadow-poster.jpg' ), 'And that look finds its pictures' );

$GLOBALS['site']['options']['lunara_ballot_stills']['seen'] -= WEEK_IN_SECONDS;
same( ask_with( array(), 'visit' ), 0, 'A week later it looks again' );
same( ask_with( file_with( array( 'opens' => -9 * DAY_IN_SECONDS ) ), 'visit' ), null, 'But not when the season is over' );
$GLOBALS['site']['options']['lunara_ballot_stills']['seen'] += WEEK_IN_SECONDS;
$films                 = $GLOBALS['site']['file']['films'];
$films['lantern'][1]   = 'tt2000003';
same( ask_with( file_with( compact( 'films' ) ), 'visit' ), 0, 'And when the names change' );
$changed = $shown( file_with( compact( 'films' ) ) );
same( array( $changed['stills']['tt2000003'], isset( $changed['posters']['tt2000003'] ) ), array( $GLOBALS['site']['pictures'][14]['src'], false ), 'A film with another number has no picture of the old number, but it has the one of its call' );
same( ask_with( array( 'ledger' => false ), 'look' ), $kept, 'Without the Oscars plugin all stays as it is' );

// 8. The night: an editor sets the winners.
$won  = static fn( string $race, string ...$keys ) => array( 'race' => $race, 'keys' => $keys );
$told = static fn( int ...$ids ) => array_map( static fn( $id ) => $GLOBALS['site']['picks'][ $id ]['meta']['_lunara_pick_status'], $ids );
same( ask( 'rest', 'GET' ), array( 'status' => 200, 'winners' => array(), 'cache' => 'no-store, max-age=0' ), 'Everybody can ask for the winners, and no cache keeps the answer' );
same( ask( 'rest', 'POST', $won( 'best-picture', 'tt1000002' ) ), array( 'status' => 403 ), 'A reader can not set one' );
$GLOBALS['site']['can'] = array( 'publish_posts' );
same( ask( 'rest', 'POST', $won( 'best-picture', 'tt1000002' ) ), array( 'status' => 409, 'words' => 'The show did not begin yet.' ), 'Before the show nobody can' );
$GLOBALS['site']['file']['opens'] = -60;
foreach ( array( 'a race that is not on the ballot' => $won( 'best-editing', 'tt1000001:mia-snow' ), 'a name that is not in the race' => $won( 'best-picture', 'tt1000009' ), 'a name of another race' => $won( 'best-sound', 'tt1000002' ) ) as $name => $request ) {
	same( ask( 'rest', 'POST', $request )['status'], 400, "The site refuses {$name}" );
}
same( array( ask( 'rest', 'GET' )['winners'], $told( 11, 12, 13 ) ), array( array(), array( 'contender', 'front_runner', 'contender' ) ), 'A refused winner changes nothing' );
same( ask( 'rest', 'POST', $won( 'best-picture', 'tt1000002' ) )['winners'], array( 'best-picture' => array( 'tt1000002' ) ), 'A winner is set' );
same( array( $told( 11, 12, 13 ), $told( 14, 15, 16 ) ), array( array( 'lost', 'won', 'lost' ), array( 'predicted', 'watchlist', 'contender' ) ), 'The calls of this race are now right or wrong' );
same( ask( 'races' )['best-picture']['pick']['id'], 12, 'The call of the race stays the same' );
ask( 'rest', 'POST', $won( 'best-director', 'tt1000003:iris-vale-and-omar-reed', 'tt1000001:ada-coal', 'tt1000001:ada-coal' ) );
same( ask( 'rest', 'GET' )['winners'], array( 'best-picture' => array( 'tt1000002' ), 'best-director' => array( 'tt1000003:iris-vale-and-omar-reed', 'tt1000001:ada-coal' ) ), 'A tie has 2 winners' );
same( $told( 14 ), array( 'won' ), 'And one of them is enough for a call' );
ask( 'rest', 'POST', $won( 'best-picture', 'tt1000001' ) );
same( $told( 11, 12, 13 ), array( 'won', 'lost', 'lost' ), 'Another name replaces a winner' );
same( ask( 'rest', 'POST', $won( 'best-picture' ) )['winners'], array( 'best-director' => array( 'tt1000003:iris-vale-and-omar-reed', 'tt1000001:ada-coal' ) ), 'No name takes the winner back' );
same( array( $told( 11, 12, 13 ), $GLOBALS['site']['picks'][12]['meta']['_lunara_pick_status_before'] ?? '' ), array( array( 'contender', 'front_runner', 'contender' ), '' ), 'And each call is what it was' );
$GLOBALS['site']['picks'][13]['meta']['_lunara_pick_status'] = '';
ask( 'rest', 'POST', $won( 'best-picture', 'tt1000001' ) );
ask( 'rest', 'POST', $won( 'best-picture', 'tt1000002' ) );
same( $told( 11, 12, 13 ), array( 'lost', 'won', 'lost' ), 'A call without a state is right or wrong too' );
ask( 'rest', 'POST', $won( 'best-picture' ) );
same( $told( 11, 12, 13 ), array( 'contender', 'front_runner', '' ), 'And it has none again when the winner is taken back' );
ask( 'rest', 'POST', $won( 'best-sound', 'low-candle:nora-bell' ) );
same( array( $told( 16 ), json_decode( find( ask( 'render' )[0], '//section/@data-lunara-ballot' )[0], true )['winners']['best-sound'] ), array( array( 'won' ), array( 'low-candle:nora-bell' ) ), 'A page tells the winners to the script' );
same( ask_with( array( 'options' => array( 'lunara_ballot_winners' => array( 'year' => 2026, 'races' => array( 'best-picture' => array( 'tt1000002' ) ) ) ) ), 'rest', 'GET' )['winners'], array(), 'The winners of another year are not those of this one' );

// 9. The screen for the night.
same( ask( 'menu' ), array( array( array( 'edit.php?post_type=lunara_oscar_pick', 'Oscar night', 'publish_posts', 'lunara-oscar-night' ) ), array( 'lunara-oscar-night style', 'lunara-oscar-night script after wp-api-fetch' ) ), 'It stands under Oscar Picks, with its files' );
same( ask_with( file_with( array( 'opens' => -9 * DAY_IN_SECONDS ) ), 'menu' )[0], array(), 'When the season is over it goes' );
$screen = ask( 'screen' );
same( find( $screen, '//summary/span' ), array( 'Best Picture', 'Best Director', 'Best Actor', 'Best Casting', 'Best Sound' ), 'Each race is a row' );
same( find( $screen, '//button[@aria-pressed="true"]/@data-key' ), array( 'tt1000001:ada-coal', 'tt1000003:iris-vale-and-omar-reed', 'low-candle:nora-bell' ), 'It shows the winners that the site has' );
same( array( find( $screen, '//button[@class="is-call"]/b' ), find( $screen, '//button[@class="is-call"]/em' )[0] ), array( array( 'Glass Orchard', 'Iris Vale and Omar Reed', 'Björn Ek', 'Sam Birch', 'Nora Bell' ), 'Your call' ), 'It marks the calls' );
yes( false !== strpos( find( $screen, '//div/p[a]' )[0], 'These races join the ballot when you make a call: Best Original Song, Best Editing.' ), 'It names the races that wait for a call' );
same( substr_count( ask_with( array( 'picks' => array() ), 'screen' ), '<details' ), 0, 'Without calls it has no rows' );

echo "Ballot: {$checks} checks passed.\n";
