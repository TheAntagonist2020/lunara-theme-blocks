<?php
/**
 * Behavior contract for the pages of the Oscar predictions (inc/oscar-calls.php).
 *
 * Every question runs in a process of its own, as a request to WordPress does. The
 * checks are about which calls stand on the wall and in which order, how the rows
 * fill, which picture fills the screen, and what the page of a call prints. Run
 * with `--fixture` to print pages for tests/oscar-calls-browser-runtime.js.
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
	$GLOBALS['sent']   = array();

	class WP_Post {
		public $ID, $post_type, $post_title, $post_content, $post_date, $post_status = 'publish', $menu_order;
		public function __construct( int $id ) {
			$post = $GLOBALS['site']['posts'][ $id ];
			list( $this->ID, $this->post_type, $this->post_title, $this->post_content, $this->post_date ) = array( $id, $post['type'] ?? 'lunara_oscar_pick', $post['title'] ?? '', $post['text'] ?? '', $post['date'] ?? '2026-08-06 02:34:45' );
			$this->menu_order = $post['turn'] ?? 0;
		}
	}
	/** Posts of a type, newest first, as far as the theme asks for them. Posts of one moment can leave a database in any order: here the last one is first. */
	class WP_Query {
		public $posts, $main = true, $set = array();
		public function __construct( array $args = array() ) {
			$found = array_filter(
				$GLOBALS['site']['posts'],
				static function ( $post ) use ( $args ) {
					$rules = $args['meta_query'] ?? array();
					if ( isset( $args['meta_key'] ) ) {
						$rules[] = array( 'key' => $args['meta_key'], 'value' => $args['meta_value'] ?? null );
					}
					foreach ( $rules as $rule ) {
						if ( ! isset( $post['meta'][ $rule['key'] ] ) || ( isset( $rule['value'] ) && (string) $rule['value'] !== (string) $post['meta'][ $rule['key'] ] ) ) {
							return false;
						}
					}
					return ( $post['type'] ?? 'lunara_oscar_pick' ) === ( $args['post_type'] ?? '' ) && 'publish' === ( $post['status'] ?? 'publish' ) && ( ! isset( $args['has_password'] ) || $args['has_password'] === isset( $post['password'] ) ) && ( ! isset( $args['title'] ) || $args['title'] === $post['title'] );
				}
			);
			krsort( $found );
			uasort( $found, static fn( $a, $b ) => ( $b['date'] ?? '' ) <=> ( $a['date'] ?? '' ) );
			$found       = array_slice( array_keys( $found ), 0, $args['numberposts'] ?? $args['posts_per_page'] ?? 100 );
			$this->posts = 'ids' === ( $args['fields'] ?? '' ) ? $found : array_map( static fn( $id ) => new WP_Post( (int) $id ), $found );
		}
		public function is_main_query() { return $this->main; }
		public function is_feed() { return false; }
		public function is_post_type_archive( $type ) { return is_post_type_archive( $type ); }
		public function is_tax( $taxonomy ) { return is_tax( $taxonomy ); }
		public function set( $key, $value ) { $this->set[ $key ] = $value; }
	}

	/* WordPress, as far as the pages use it. */
	function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][ $priority ][] = $callback; }
	function add_filter( ...$hook ) { add_action( ...$hook ); }
	function do_action( $hook, ...$with ) {
		$callbacks = $GLOBALS['hooks'][ $hook ] ?? array();
		ksort( $callbacks );
		foreach ( array_merge( ...$callbacks ) as $callback ) {
			$callback( ...$with );
		}
	}
	function apply_filters( $hook, $value ) { return 'lunara_ballot_file' === $hook && $GLOBALS['site']['file'] ? $GLOBALS['site']['file'] + $value : $value; }
	function get_posts( $args ) { return ( new WP_Query( $args ) )->posts; }
	function get_post( $id ) { return $id instanceof WP_Post ? $id : ( isset( $GLOBALS['site']['posts'][ $id ] ) ? new WP_Post( (int) $id ) : null ); }
	function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ?? ''; }
	function get_the_terms( $id, $taxonomy ) {
		$race = $GLOBALS['site']['posts'][ $id ]['race'] ?? '';
		return $race ? array( (object) array( 'name' => $race, 'slug' => sanitize_title( $race ) ) ) : false;
	}
	function get_the_title( $post ) { return $GLOBALS['site']['posts'][ get_post( $post )->ID ]['title'] ?? ''; }
	function get_permalink( $post ) {
		$post  = get_post( $post );
		$bases = array( 'lunara_oscar_pick' => 'oscar-picks', 'review' => 'reviews', 'movie' => 'film' );
		return home_url( '/' . $bases[ $post->post_type ] . '/' . ( $GLOBALS['site']['posts'][ $post->ID ]['slug'] ?? $post->ID ) . '/' );
	}
	function get_post_time( $format, $gmt, $post ) { return date( $format, strtotime( get_post( $post )->post_date ) ); }
	function get_post_thumbnail_id( $post ) { return $GLOBALS['site']['posts'][ get_post( $post )->ID ]['picture'] ?? 0; }
	function wp_get_attachment_url( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? home_url( '/wp-content/uploads/' . $GLOBALS['site']['uploads'][ $id ][0] ) : false; }
	function wp_get_attachment_metadata( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['site']['uploads'][ $id ][1], 'height' => $GLOBALS['site']['uploads'][ $id ][2] ) : false; }
	function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
	function get_theme_mod( $key, $default = false ) { return $default; }
	function get_query_var( $key ) { return 'paged' === $key ? $GLOBALS['site']['paged'] : ''; }
	function get_post_type_archive_link( $type ) { return home_url( '/oscar-picks/' ); }
	function get_term_link( $term ) { return home_url( '/oscar-picks/category/' . $term->slug . '/' ); }
	function get_queried_object() { return is_tax( '' ) ? (object) array( 'slug' => $GLOBALS['site']['page'] ) : get_post( $GLOBALS['site']['page'] ); }
	function get_queried_object_id() { return (int) $GLOBALS['site']['page']; }
	function is_post_type_archive( $type ) { return "{$type} archive" === $GLOBALS['site']['page']; }
	function is_tax( $taxonomy = '' ) { return is_string( $GLOBALS['site']['page'] ) && 0 === strpos( $GLOBALS['site']['page'], 'best-' ); }
	function is_singular( $type = '' ) { return is_int( $GLOBALS['site']['page'] ) && in_array( $type, array( '', get_post( $GLOBALS['site']['page'] )->post_type ), true ); }
	function has_post_thumbnail( $id ) { return (bool) get_post_thumbnail_id( $id ); }
	function is_admin() { return false; }
	function is_feed() { return false; }
	function is_front_page() { return false; }
	function post_type_exists( $type ) { return true; }
	function wp_safe_redirect( $to, $status ) { $GLOBALS['sent'] = array( $to, $status ); return false; }
	function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' ); }
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
	function remove_accents( $text ) { return strtr( $text, array( 'á' => 'a', 'é' => 'e', 'ö' => 'o', 'ü' => 'u' ) ); }
	function is_wp_error( $thing ) { return false; }
	function wp_strip_all_tags( $text ) { return trim( strip_tags( $text ) ); }
	function wptexturize( $text ) { return preg_replace( array( '/ -- /', '/(^|\s)"/', '/"/', "/'/" ), array( ' &#8212; ', '$1&#8220;', '&#8221;', '&#8217;' ), $text ); }
	function wp_json_encode( $value ) { return json_encode( $value ); }
	function wp_parse_args( $args, $defaults ) { return $args + $defaults; }
	function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
	function wp_list_pluck( $list, $key ) { return array_map( static fn( $item ) => $item[ $key ], $list ); }
	function get_the_ID() { return get_queried_object_id(); }
	function get_the_content() { return $GLOBALS['site']['posts'][ get_the_ID() ]['text']; }
	function post_password_required( $post = null ) { return isset( $GLOBALS['site']['posts'][ get_post( $post ?? get_the_ID() )->ID ]['password'] ); }
	function get_the_password_form() { return '<form class="post-password-form"><input type="password"></form>'; }
	function get_term_by( $field, $slug, $taxonomy ) {
		$races = array_merge( array_column( $GLOBALS['site']['posts'], 'race' ), $GLOBALS['site']['races'] );
		$found = array_filter( $races, static fn( $race ) => sanitize_title( $race ) === $slug );
		return $found ? (object) array( 'name' => reset( $found ), 'slug' => $slug ) : false;
	}
	/* The form of a call. */
	function wp_verify_nonce( $nonce ) { return 'good' === $nonce; }
	function current_user_can() { return true; }
	function wp_unslash( $value ) { return $value; }
	function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
	function esc_url_raw( $url ) { return $url; }
	function update_post_meta( $id, $key, $value ) { $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] = $value; }
	function delete_post_meta( $id, $key ) { unset( $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ); }
	function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
	function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
	function wp_date( $format, $time = null, $zone = null ) { return ( new DateTimeImmutable( '@' . ( $time ?? time() ) ) )->setTimezone( $zone ?? new DateTimeZone( 'America/Chicago' ) )->format( $format ); }
	function wp_next_scheduled() { return true; }
	function absint( $number ) { return abs( (int) $number ); }
	function __( $text ) { return $text; }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
	function esc_attr( $text ) { return esc_html( $text ); }
	function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( $url ) ); }
	function esc_html_e( $text ) { echo esc_html( $text ); }
	function esc_attr_e( $text ) { echo esc_html( $text ); }
	function esc_html__( $text ) { return esc_html( $text ); }
	function esc_attr__( $text ) { return esc_html( $text ); }
	function home_url( $path = '' ) { return $GLOBALS['site']['home'] . $path; }
	function wp_enqueue_script( $name, $uri, $needs ) { $GLOBALS['assets'][] = "{$name} script after " . implode( ', ', $needs ); }
	function wp_script_add_data( $name, $key, $value ) { $GLOBALS['assets'][] = "{$name} {$key} {$value}"; }
	function wp_print_inline_script_tag( $code, $with = array() ) { echo '<script' . ( isset( $with['data-jetpack-boost'] ) ? ' data-jetpack-boost="' . $with['data-jetpack-boost'] . '"' : '' ) . ">{$code}</script>\n"; }
	function _prime_post_caches( $ids ) {}

	/* The rest of the theme and the Oscars plugin, as far as the pages ask them. */
	function lunara_resolve_theme_asset( $file ) { return array( 'path' => dirname( __DIR__ ) . '/' . $file, 'uri' => home_url( '/theme/' . $file ) ); }
	function lunara_theme_asset_version( $path ) { return '1'; }
	function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['assets'][] = "{$name} in the head"; }
	function lunara_get_title_poster_url_from_site( $tt ) { return $GLOBALS['site']['posters'][ $tt ] ?? ''; }
	function lunara_image_upload_size( $url ) {
		foreach ( $GLOBALS['site']['uploads'] as list( $file, $width, $height ) ) {
			if ( basename( $url ) === $file ) {
				return compact( 'width', 'height' );
			}
		}
		return array();
	}
	function lunara_oscars_portal_live_ready() { return true; }
	function lunara_oscars_portal_live_shows( $slot ) { return ! in_array( $slot, $GLOBALS['site']['hidden'], true ); }
	function lunara_oscars_pick_id_from_text( $text, $prefix ) { return preg_match( "/\b{$prefix}\d+\b/", (string) $text, $m ) ? $m[0] : ''; }
	function lunara_get_oscars_plugin() {
		return $GLOBALS['site']['tmdb'] ? new class() {
			public function get_title_visual_package( $tt ) { return $GLOBALS['site']['tmdb'][ $tt ] ?? array(); }
		} : null;
	}

	/** Take functions out of a theme file. */
	$take = static function ( string $file, string ...$names ): void {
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
	};
	$take( 'inc/setup.php', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_resize_wpcom_image_url' );
	$take( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
	$take( 'inc/oscars-portal.php', 'lunara_oscars_find_post_for_film' );
	$take( 'inc/entity-surfaces.php', 'lunara_entity_ledger_url' );
	$take( 'inc/debrief.php', 'lunara_render_stars' );
	$take( 'inc/frontend.php', 'lunara_should_use_brand_social_image_fallback' );
	require dirname( __DIR__ ) . '/inc/image-framing.php';
	require dirname( __DIR__ ) . '/inc/oscar-picks.php';
	require dirname( __DIR__ ) . '/inc/ballot.php';
	$GLOBALS['hooks'] = array(); // Only what these pages plan.
	require dirname( __DIR__ ) . '/inc/oscar-calls.php';

	$text    = static fn( $id ) => $GLOBALS['site']['posts'][ $id ]['text'] ?? '';
	$answers = array(
		'calls'    => static fn() => array_values( lunara_calls() ),
		'rows'     => static fn( $count, $most ) => lunara_calls_rows( $count, $most ),
		'sizes'    => static fn( $count ) => lunara_calls_sizes( $count ),
		'pictures' => static fn( $id ) => lunara_call_pictures( lunara_call( $id ) ),
		'archive'  => static fn( $race = '' ) => lunara_render_calls_archive( $race ),
		'call'     => static fn( $id ) => lunara_render_call( lunara_call( $id ), $text( $id ) ),
		'text'     => static fn( $html ) => lunara_call_text( $html ),
		'line'     => static fn( $year, $calls ) => lunara_calls_line( $year, $calls ),
		'visit'    => static function () {
			$query = new WP_Query();
			ob_start();
			foreach ( array( 'pre_get_posts', 'template_redirect', 'wp_enqueue_scripts', 'wp_head' ) as $hook ) {
				do_action( $hook, $query );
			}
			return array( 'query' => $query->set, 'sent' => $GLOBALS['sent'], 'assets' => $GLOBALS['assets'], 'head' => ob_get_clean() );
		},
		'pages'    => static function () {
			$pages = array();
			$add   = static function ( $address, $page, $html ) use ( &$pages ) {
				$GLOBALS['site']['page'] = $page;
				ob_start();
				do_action( 'wp_head' );
				$pages[ $address ] = array( 'head' => ob_get_clean(), 'main' => $html );
			};
			$add( '/oscar-picks/', LUNARA_CALLS_TYPE . ' archive', lunara_render_calls_archive() );
			foreach ( lunara_calls() as $id => $call ) {
				$add( wp_parse_url( $call['url'], PHP_URL_PATH ), $id, lunara_render_call( $call, $call['text'] ) );
				$add( "/oscar-picks/category/{$call['slug']}/", $call['slug'], lunara_render_calls_archive( $call['slug'] ) );
			}
			return $pages;
		},
		'points'   => static fn() => array_map( static fn( $upload ) => lunara_calls_focus( $upload[0] ), array_column( $GLOBALS['site']['uploads'], null, 0 ) ),
		'loop'     => static fn() => lunara_render_call_in_loop(),
		'save'     => static function ( $id, $form ) {
			$_POST = $form + array( 'lunara_oscar_pick_nonce' => 'good' );
			lunara_oscar_pick_save_meta( $id );
			return lunara_call( $id )['year'] . ', ' . get_post_meta( $id, '_lunara_pick_ceremony_year', true );
		},
		'names'    => static fn() => array( lunara_calls_document_title( array( 'title' => 'Old', 'site' => 'Lunara Film' ) ), lunara_calls_share_tags( array( 'og:title' => 'Old', 'og:image' => 'old.jpg' ) ), lunara_should_use_brand_social_image_fallback() ),
	);
	echo json_encode( $answers[ $question ]( ...$with ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

/* --------------------------------------------------------------- The site ---- */

/** A call of Lunara Film. */
function call( string $race, string $film, string $person = '', string $status = 'contender', array $more = array() ): array {
	$short = "<p>{$film} is the call of the desk for this race today.</p>";
	return array(
		'race'    => $race,
		'title'   => $race . ' &#8212; ' . ( $person ? $person : $film ),
		'text'    => $more['text'] ?? $short,
		'picture' => $more['picture'] ?? 0,
		'meta'    => array(
			'_lunara_pick_ceremony_year'    => $more['year'] ?? '2027',
			'_lunara_pick_film'             => $film,
			'_lunara_pick_person'           => $person,
			'_lunara_pick_status'           => $status,
			'_lunara_pick_imdb_id'          => $more['tt'] ?? '',
			'_lunara_pick_oscar_entity_url' => $more['record'] ?? '',
		),
	) + array_diff_key( $more, array_flip( array( 'text', 'picture', 'year', 'tt', 'record' ) ) );
}

$paragraph = '<p>' . str_repeat( 'The film holds its quiet rooms for a long time. ', 4 ) . '</p>';

$GLOBALS['site'] = array(
	'home'    => 'https://example.test',
	'page'    => '',
	'paged'   => 0,
	'races'   => array( 'Best Song' ), // It has no call.
	'hidden'  => array(),
	'file'    => array(
		'opens'    => gmdate( 'Y-m-d H:i:s', time() + 80 * DAY_IN_SECONDS ),
		'nominees' => false,
		'films'    => array(
			'harbor'  => array( 'Amber Harbor', 'tt1000001', '/harbor-poster.jpg' ),
			'orchard' => array( 'Glass Orchard', 'tt1000002', '/orchard-poster.jpg' ),
			'candle'  => array( 'Low Candle', '' ),
		),
		'races'    => array_fill_keys( array( 'best-picture', 'best-director', 'best-actor', 'best-actress', 'best-sound' ), array( 'harbor', 'orchard', 'candle', array( 'harbor', 'A Name' ), array( 'orchard', 'B Name' ) ) ),
	),
	'posts'   => array(
		11 => call( 'Best Picture', 'Glass Orchard', '', 'contender', array( 'picture' => 502, 'date' => '2026-08-09 10:00:00' ) ),
		12 => call( 'Best Picture', 'Amber Harbor', '', 'front_runner', array( 'picture' => 501 ) ),
		13 => call( 'Best Director', 'Glass Orchard', 'Lena Holm', 'predicted', array( 'picture' => 503 ) ),
		14 => call( 'Best Actor', 'Amber Harbor', 'Björn Ek', 'watchlist' ),
		15 => call( 'Best Actor', 'Amber Harbor', 'Paul North', 'front_runner', array( 'picture' => 504 ) ),
		16 => call( 'Best Actress', 'Amber Harbor', 'Ada Coal', 'contender', array( 'picture' => 505, 'record' => 'https://example.test/oscars/name/nm1000005/' ) ),
		17 => call( 'Best Sound', 'Amber Harbor' ),
		18 => call( 'Best Stunt Design', 'Glass Orchard', 'Tom Frost' ),
		19 => call( 'Best Picture', 'Low Candle', '', 'watchlist' ),
		21 => call( 'Best Picture', 'Old Harbor', 'Mia Snow, Otto Vale and Sam Birch', 'won', array( 'year' => '', 'date' => '2026-03-20 10:00:00', 'picture' => 506, 'text' => $paragraph . '<h3 class="big" style="color:#111"><b>' . strip_tags( $paragraph ) . '</b></h3><h3>What stays</h3>' . $paragraph ) ),
		22 => call( 'Best Actress', 'Old Harbor', 'Rosa Pike', 'won', array( 'year' => '2026', 'picture' => 507, 'record' => 'https://example.test/oscars/name/nm1000007/' ) ),
		23 => call( 'Best Actor', 'Old Harbor', 'Sam Birch', 'lost', array( 'year' => '2025' ) ),
		24 => call( 'Best Sound', 'Old Harbor', '', 'won', array( 'year' => '2025' ) ),
		25 => call( 'Best Director', 'Glass Orchard', 'Ida North', 'contender', array( 'status' => 'draft' ) ),
		26 => call( 'Best Picture', 'Secret Film', '', 'contender', array( 'password' => 'x' ) ),
		31 => array( 'type' => 'movie', 'title' => 'Amber Harbor', 'meta' => array( 'imdb_title_id' => 'tt1000001', 'backdrop_image' => 510, 'tmdb_backdrop_url' => 'https://image.tmdb.org/t/p/w1280/harbor-other.jpg', '_lunara_entity_id' => 'tt1000001' ) ),
		32 => array( 'type' => 'movie', 'title' => 'Old Harbor', 'meta' => array( 'imdb_title_id' => 'tt2000001', 'tmdb_backdrop_url' => 'https://image.tmdb.org/t/p/w1280/old-still.jpg', '_lunara_entity_id' => 'tt2000001' ) ),
		41 => array( 'type' => 'review', 'title' => 'Amber Harbor', 'slug' => 'amber-harbor', 'meta' => array( '_lunara_imdb_title_id' => 'tt1000001', '_lunara_score' => '4.5' ) ),
		// What Lunara Core keeps for a picture: the point that an editor chose.
		505 => array( 'type' => 'attachment', 'meta' => array( '_lunara_focal_x' => '20', '_lunara_focal_y' => '70' ) ),
	),
	'uploads' => array( // File, width, height.
		501 => array( 'harbor-wide.jpg', 2400, 1350 ),
		502 => array( 'orchard-tall.jpg', 2000, 3000 ),
		503 => array( 'lena-small.jpg', 640, 385 ),
		504 => array( 'paul-strip.jpg', 1210, 435 ),
		505 => array( 'ada-wide.jpg', 3000, 1600 ),
		506 => array( 'producers.jpg', 909, 576 ),
		507 => array( 'rosa-tall.jpg', 526, 701 ),
		510 => array( 'harbor-film.jpg', 3840, 2160 ),
	),
	'posters' => array( 'tt1000001' => 'https://image.tmdb.org/t/p/w500/harbor-own.jpg' ),
	'tmdb'    => array( 'tt1000002' => array( 'backdrop_url' => 'https://image.tmdb.org/t/p/w1280/orchard-plugin.jpg' ) ),
	'options' => array( 'lunara_ballot_stills' => array( 'films' => '', 'seen' => 0, 'stills' => array( 'tt1000002' => '/orchard-still.jpg' ), 'posters' => array() ) ),
);

/**
 * Send a request.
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
	if ( JSON_ERROR_NONE !== json_last_error() || '' !== $faults ) {
		throw new RuntimeException( "{$question}: {$faults}{$said}" );
	}
	return $answer;
}

/** Ask with a change of the site that lasts for one question. */
function ask_with( array $changes, string $question, ...$with ) {
	$kept            = $GLOBALS['site'];
	$GLOBALS['site'] = array_replace_recursive( $kept, $changes );
	try {
		return ask( $question, ...$with );
	} finally {
		$GLOBALS['site'] = $kept;
	}
}

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	// Enough calls that every row of the wall is there.
	foreach ( array( 'Editing', 'Casting', 'Costume Design', 'Original Score', 'Cinematography', 'Makeup and Hairstyling' ) as $n => $race ) {
		$GLOBALS['site']['posts'][ 60 + $n ] = call( 'Best ' . $race, $n % 2 ? 'Glass Orchard' : 'Amber Harbor', $n % 3 ? 'Bernadette Longfellow-Achterberg' : 'Eva Lund', 'contender', array( 'picture' => array( 508, 503, 509 )[ $n % 3 ] ) );
	}
	// 2 pictures whose point is near an edge. The words of a call cover the lower part of its picture, so a subject that stands there is not for this wall.
	$known = array_filter( require dirname( __DIR__ ) . '/inc/oscar-calls-focus.php', static fn( $at ) => $at[1] <= .35 );
	uasort( $known, static fn( $a, $b ) => $a[0] <=> $b[0] );
	$GLOBALS['site']['uploads'] += array( 508 => array( array_key_first( $known ) . '.jpg', 2400, 1350 ), 509 => array( array_key_last( $known ) . '.jpg', 2000, 1333 ) );
	echo json_encode( array( 'pages' => ask( 'pages' ), 'uploads' => array_values( $GLOBALS['site']['uploads'] ), 'points' => ask( 'points' ) ) );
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
/** @return string A class that an element has, for find(). */
function has( string $class ): string { return "contains(concat(' ', @class, ' '), ' {$class} ')"; }

// 1. The order of the calls, and what each one says.
$calls = ask( 'calls' );
$ids   = array_column( $calls, 'id' );
same( $ids, array( 12, 11, 19, 13, 15, 14, 16, 17, 18, 21, 22, 23, 24 ), 'The newest show is first. Its races stand in the order of the ballot, the strongest call first, and a race that the ballot does not have is last' );
$call = array_combine( $ids, $calls );
$twins = static fn( $day ) => array_slice( array_column( ask_with( array( 'posts' => array( 27 => call( 'Best Picture', 'Low Candle', '', 'contender', array( 'date' => $day ) ), 28 => call( 'Best Picture', 'Quiet Pier', '', 'contender', array( 'date' => '2026-08-09 10:00:00' ) ) ) ), 'calls' ), 'id' ), 0, 4 );
same( array( $twins( '2026-08-09 10:00:00' ), $twins( '2026-09-01 10:00:00' ) ), array( array( 12, 11, 27, 28 ), array( 12, 27, 11, 28 ) ), 'Of equal calls the newest is first, and calls of one moment stand as they were written' );
$placed = array( 'posts' => array( 19 => array( 'turn' => 1 ), 12 => array( 'turn' => 2 ), 21 => array( 'turn' => 2 ) ) );
same( array_slice( array_column( ask_with( $placed, 'calls' ), 'id' ), 0, 3 ), array( 19, 12, 11 ), 'In a race the order of the Oscar Desk counts, and a call that it did not place comes last' );
$placed['posts'][12]['meta'] = array( '_lunara_pick_status' => 'won' );
$placed['posts'][19]['meta'] = array( '_lunara_pick_status' => 'lost' );
same( array_column( ask_with( $placed, 'calls' ), 'id' )[0], 12, 'After the show the call that won is first' );
$year = static fn( $status, $date ) => ask_with( array( 'posts' => array( 21 => array( 'date' => $date, 'meta' => array( '_lunara_pick_status' => $status ) ) ) ), 'pictures', 21 ) ? array_column( ask_with( array( 'posts' => array( 21 => array( 'date' => $date, 'meta' => array( '_lunara_pick_status' => $status ) ) ) ), 'calls' ), 'year', 'id' )[21] : 0;
same( array( $year( 'won', '2026-03-20 10:00:00' ), $year( 'won', '2026-08-06 10:00:00' ), $year( 'lost', '2027-02-01 10:00:00' ), $year( 'contender', '2026-02-01 10:00:00' ), $year( 'contender', '2026-08-06 10:00:00' ) ), array( 2026, 2027, 2027, 2026, 2027 ), 'A call without a year belongs to the show that its date is about, before the show and after it' );
$empty = array( 'posts' => array( 14 => array( 'meta' => array( '_lunara_pick_ceremony_year' => '' ) ) ) );
same( array( ask_with( $empty, 'save', 14, array( 'lunara_pick_status' => 'contender' ) ), ask( 'save', 14, array( 'lunara_pick_status' => 'won', 'lunara_pick_ceremony_year' => '2028' ) ) ), array( '2027, 2027', '2028, 2028' ), 'When it is saved, the year is written down, so it stays in its show on the day it is decided' );
same( array( $call[12]['name'], $call[12]['with'] ), array( 'Amber Harbor', '' ), 'Best Picture has the name of the film' );
same( array( $call[21]['name'], $call[21]['with'] ), array( 'Old Harbor', 'Mia Snow, Otto Vale and Sam Birch' ), 'Its producers stand under it' );
same( array( $call[14]['name'], $call[14]['with'] ), array( 'Björn Ek', 'Amber Harbor' ), 'Another race has the name of the person, and the film under it' );
same( array( $call[17]['name'], $call[17]['with'] ), array( 'Amber Harbor', '' ), 'A race without a person has the name of the film' );

// 2. Each row of the wall is full, for every number of calls.
$places = static function ( array $sizes, int $columns, array $parts ): bool {
	$taken = array();
	$row   = 0;
	$at    = 0;
	foreach ( $sizes as $classes ) {
		$size = array( 0, 1 );
		foreach ( explode( ' ', $classes ) as $class ) {
			$size = $parts[ $class ] ?? $size;
		}
		$wide = $size[0] ? $size[0] : $parts[''][0];
		while ( $at + $wide > $columns || array_filter( range( $at, $at + $wide - 1 ), static fn( $n ) => isset( $taken[ "$row:$n" ] ) ) ) {
			++$at;
			if ( $at + $wide > $columns ) {
				$at = 0;
				++$row;
			}
		}
		for ( $n = 0; $n < $wide * $size[1]; $n++ ) {
			$taken[ ( $row + intdiv( $n, $wide ) ) . ':' . ( $at + $n % $wide ) ] = true;
		}
	}
	return count( $taken ) === $columns * ( 1 + max( array_map( 'intval', array_keys( $taken ) ) ) );
};
$gaps = array();
for ( $count = 1; $count <= 30; $count++ ) {
	$sizes = ask( 'sizes', $count );
	foreach (
		array(
			'a phone'        => array( 2, array( '' => array( 1, 1 ), 'one-wide' => array( 2, 1 ) ) ),
			'a tablet'       => array( 2, array( '' => array( 1, 1 ), 'two-wide' => array( 2, 1 ) ) ),
			'a computer'     => array( 12, array( '' => array( 1, 1 ), 'mid-lead-2' => array( 8, 2 ), 'mid-by-2' => array( 4, 1 ), 'mid-3' => array( 4, 1 ), 'mid-2' => array( 6, 1 ), 'mid-1' => array( 12, 1 ) ) ),
			'a large screen' => array( 12, array( '' => array( 1, 1 ), 'big-lead-4' => array( 6, 2 ), 'big-by-4' => array( 3, 1 ), 'big-lead-2' => array( 8, 2 ), 'big-by-2' => array( 4, 1 ), 'big-4' => array( 3, 1 ), 'big-3' => array( 4, 1 ), 'big-2' => array( 6, 1 ), 'big-1' => array( 12, 1 ) ) ),
		) as $screen => $rule
	) {
		if ( ! $places( $sizes, ...$rule ) ) {
			$gaps[] = "{$count} calls on {$screen}: " . implode( ' | ', $sizes );
		}
	}
}
same( $gaps, array(), 'From 1 to 30 calls, no row has a gap' );
yes( ! array_filter( array( 3, 4, 6, 7, 8, 9, 10, 11, 17, 24 ), static fn( $count ) => in_array( 1, array_merge( ask( 'rows', $count, 3 ), ask( 'rows', $count, 4 ) ), true ) ), 'No call stands alone in a row when it can have others beside it' );

// 3. The picture of each call.
$art = static fn( $picture ) => $picture ? basename( $picture['src'] ) : '';
$of  = static fn( $id ) => array_map( $art, array_diff_key( ask( 'pictures', $id ), array( 'soft' => 1 ) ) );
same( $of( 12 ), array( 'tile' => 'harbor-wide.jpg', 'screen' => 'harbor-wide.jpg', 'photo' => '', 'poster' => 'harbor-own.jpg' ), 'A large picture fills the wall and the page. The poster of the review wins over the one of the ballot' );
same( $of( 11 ), array( 'tile' => 'orchard-still.jpg', 'screen' => 'orchard-still.jpg', 'photo' => '', 'poster' => 'orchard-tall.jpg' ), 'A film whose call has its poster shows that poster, and the wide picture of the film' );
same( $of( 13 ), array( 'tile' => 'lena-small.jpg', 'screen' => 'orchard-still.jpg', 'photo' => 'lena-small.jpg', 'poster' => 'orchard-poster.jpg' ), 'A small picture never fills a screen: it stands on the picture of its film' );
same( $of( 14 ), array( 'tile' => 'harbor-film.jpg', 'screen' => 'harbor-film.jpg', 'photo' => '', 'poster' => 'harbor-own.jpg' ), 'A call without a picture has the one of its film. An upload wins over TMDB' );
same( $of( 15 ), array( 'tile' => 'harbor-film.jpg', 'screen' => 'harbor-film.jpg', 'photo' => '', 'poster' => 'harbor-own.jpg' ), 'The wide picture of the film stands in for a narrow strip' );
same( $of( 22 ), array( 'tile' => 'rosa-tall.jpg', 'screen' => 'old-still.jpg', 'photo' => 'rosa-tall.jpg', 'poster' => '' ), 'A film that only this site knows by its title has its picture too' );
same( $of( 19 ), array( 'tile' => '', 'screen' => '', 'photo' => '', 'poster' => '' ), 'A film that nobody has a picture of has none' );
same( ask( 'pictures', 22 )['screen']['src'], 'https://image.tmdb.org/t/p/original/old-still.jpg', 'A picture of TMDB comes in its full size' );
$bare = array( 'posts' => array( 32 => array( 'meta' => array( 'tmdb_backdrop_url' => '' ) ) ) );
$soft = ask_with( $bare, 'pictures', 22 );
same( array( $soft['soft'], $art( $soft['screen'] ), $art( $soft['photo'] ) ), array( true, 'rosa-tall.jpg', 'rosa-tall.jpg' ), 'With only a small picture, its colors fill the page and it stands beside the words' );
$only = ask_with( array( 'options' => array( 'lunara_ballot_stills' => array( 'posters' => array( 'tt2000001' => '/old-poster.jpg' ) ) ) ) + $bare, 'pictures', 23 );
same( array( $only['soft'], $art( $only['tile'] ), $art( $only['screen'] ), $art( $only['poster'] ) ), array( true, 'old-poster.jpg', 'old-poster.jpg', 'old-poster.jpg' ), 'With only a poster, the poster is there' );
$big = ask_with( array( 'posters' => array( 'tt1000001' => 'https://example.test/wp-content/uploads/harbor-poster-big.jpg' ), 'uploads' => array( 511 => array( 'harbor-poster-big.jpg', 1000, 1500 ) ) ), 'pictures', 12 )['poster'];
same( array( $big['src'], $big['width'] ), array( 'https://example.test/wp-content/uploads/harbor-poster-big.jpg', 1000 ), 'A poster that was uploaded comes in its full size' );
$twice = array( 'posts' => array( 27 => call( 'Best Sound', 'Quiet Field', '', 'contender', array( 'date' => '2026-08-01 00:00:00' ) ), 28 => call( 'Best Actor', 'Quiet Field', 'Eva Lund', 'contender', array( 'tt' => 'tt2000001', 'date' => '2026-07-01 00:00:00' ) ) ) );
same( find( ask_with( $twice, 'archive' ), '//a[@data-call="28"]//img/@width' ), array( '960' ), 'When only one of 2 calls knows the number of the film, that call has the picture of the film' );
$plugin = $GLOBALS['site'];
unset( $plugin['options']['lunara_ballot_stills'] );
$kept            = $GLOBALS['site'];
$GLOBALS['site'] = $plugin;
same( $of( 13 )['screen'], 'orchard-plugin.jpg', 'Before the ballot looked for pictures, the Oscars plugin has one' );
$GLOBALS['site'] = $kept;

// 4. The point that stays in view.
$point = static fn( $picture ) => array( $picture['x'], $picture['y'] );
same( $point( ask( 'pictures', 16 )['tile'] ), array( .2, .7 ), 'The point that an editor chose for a picture wins' );
same( $point( ask( 'pictures', 12 )['tile'] ), array( .5, .3 ), 'A picture that nobody looked at has its middle, near the top' );
$known = require dirname( __DIR__ ) . '/inc/oscar-calls-focus.php';
yes( ! array_filter( $known, static fn( $at ) => min( $at[0], $at[1] ) < 0 || max( $at[0], $at[1] ) > 1 || ! in_array( array_slice( $at, 2 ), array( array(), array( true ) ), true ) ), 'Each point that was measured lies in its picture' );
$name = array_key_first( $known );
foreach ( array( '.jpg', '-scaled.jpg', '-1024x576.jpg' ) as $end ) {
	same( $point( ask_with( array( 'uploads' => array( 501 => array( $name . $end ) ) ), 'pictures', 12 )['tile'] ), array_map( 'floatval', $known[ $name ] ), "It counts for {$name}{$end}" );
}
foreach ( array( 'A picture fills the page' => false, 'A face that fills its picture stands beside the words, on the picture of the film' => true ) as $what => $near ) {
	$file = array_key_first( array_filter( $known, static fn( $at ) => isset( $at[2] ) === $near ) );
	if ( null !== $file ) {
		$seen = ask_with( array( 'uploads' => array( 501 => array( $file . '.jpg', 1800, 1200 ) ) ), 'pictures', 12 );
		same( array( $art( $seen['tile'] ), $art( $seen['screen'] ), $art( $seen['photo'] ) ), array( $file . '.jpg', $near ? 'harbor-film.jpg' : $file . '.jpg', $near ? $file . '.jpg' : '' ), $what );
	}
}

$saved = array( 'uploads' => array( 505 => array( $name . '.jpg' ) ), 'posts' => array( 505 => array( 'meta' => array( '_lunara_focal_x' => '50', '_lunara_focal_y' => '30' ) ) ) );
same( $point( ask_with( $saved, 'pictures', 16 )['tile'] ), array_map( 'floatval', $known[ $name ] ), 'The middle that each save of a picture stores is not the choice of an editor' );

// 5. The page of all calls.
$page  = ask( 'archive' );
$tiles = '//ul/li/a[' . has( 'lunara-calls-tile' ) . ']';
same( find( $page, '//h1' ), array( 'Oscar predictions' ), 'It has a name' );
same( find( $page, '//h2' ), array( '99th Academy Awards', '98th Academy Awards', '97th Academy Awards' ), 'Each show has its part' );
same( find( $page, '//section/header/p' ), array( date_create( '@' . ( time() + 80 * DAY_IN_SECONDS ) )->setTimezone( new DateTimeZone( 'America/Los_Angeles' ) )->format( 'F j, Y' ), 'The winners', '1 of 2 races called right' ), 'A show says its day, or how the calls did' );
$night = array( 'posts' => array_map( static fn( $status ) => array( 'meta' => array( '_lunara_pick_status' => $status ) ), array( 12 => 'won', 11 => 'lost', 19 => 'lost', 13 => 'won', 15 => 'lost', 14 => 'won', 16 => 'lost', 17 => 'won', 18 => 'won' ) ) );
same( find( ask_with( $night, 'archive' ), '//section/header/p' )[0], '5 of 6 races called right', 'After the show the races count: one with 3 calls has only one winner' );
same( array_map( 'intval', find( $page, $tiles . '/@data-call' ) ), $ids, 'Every call is on this one page' );
same( find( $page, '//header/p/a' ), array( '99th', '98th', '97th', 'Mark your ballot' ), 'It leads to each show and to the ballot' );
$first = '(' . $tiles . ')[4]';
same( array( find( $page, $first . '/@href' )[0], find( $page, $first . '//*[' . has( 'lunara-calls-race' ) . ']' )[0], find( $page, $first . '//b' )[0], find( $page, $first . '//*[' . has( 'lunara-calls-film' ) . ']' )[0], find( $page, $first . '//*[' . has( 'lunara-calls-status' ) . ']' )[0] ), array( 'https://example.test/oscar-picks/13/', 'Best Director', 'Lena Holm', 'Glass Orchard', 'Predicted' ), 'A tile has the race, the name, the film and the state, and leads to its page' );
$note = static fn( $text ) => find( ask_with( array( 'posts' => array( 13 => array( 'text' => $text ) ) ), 'archive' ), $first . '//*[' . has( 'lunara-calls-note' ) . ']' )[0];
yes( false !== strpos( find( $page, $first . '//*[' . has( 'lunara-calls-note' ) . ']' )[0], 'Glass Orchard is the call of the desk' ), 'Its sentence waits in it' );
$typed = ask_with( array( 'posts' => array( 12 => array( 'text' => '<p>The film\'s "quiet" rooms.</p>' ), 13 => array( 'text' => '<p>The film&#039;s &quot;quiet&quot; rooms.</p>' ) ) ), 'archive' );
same( array_map( static fn( $id ) => find( $typed, '//a[@data-call="' . $id . '"]//*[' . has( 'lunara-calls-note' ) . ']' )[0], array( 12, 13 ) ), array( 'The film’s “quiet” rooms.', 'The film’s “quiet” rooms.' ), 'Its marks are those of a book, also when the text keeps others, as a letter or as code' );
same( array( $note( "<h2>Lena Holm as herself</h2>\n<p>There is a moment.</p>" ), $note( '<h3>Only this.</h3>' ) ), array( 'There is a moment.', 'Only this.' ), 'A heading does not run into it, but it is there when the text has nothing else' );
same( count( find( $page, $tiles . '//img[@alt=""]' ) ), count( $ids ) - 1, 'Each call with a picture shows it, and the words beside it are enough for a reader who hears the page' );
same( array( count( find( $page, $tiles . '//img[not(@loading)]' ) ), count( find( $page, $tiles . '//img[@fetchpriority="high"]' ) ) ), array( 2, 1 ), 'Only the first pictures load at once' );
foreach ( find( $page, $tiles . '//img[contains(@src, "lena-small")]/@srcset' ) as $set ) {
	preg_match_all( '/ (\d+)w/', $set, $widths );
	yes( max( array_map( 'intval', $widths[1] ) ) <= 640, 'No copy of a picture is larger than the picture' );
}
same( ask_with( array( 'file' => array( 'opens' => '2026-01-01 00:00:00' ) ), 'archive' ) === $page, false, 'After the show, the page is another one' );
foreach ( array( 'closed' => array( 'file' => array( 'opens' => '2026-01-01 00:00:00' ) ), 'hidden on the page of the Oscars' => array( 'hidden' => array( 'board' ) ) ) as $how => $change ) {
	same( find( ask_with( $change, 'archive' ), '//a[contains(@href, "#ballot")]' ), array(), "A ballot that is {$how} has no link" );
}

$race = ask( 'archive', 'best-picture' );
same( array( find( $race, '//h1' ), array_map( 'intval', find( $race, $tiles . '/@data-call' ) ), find( $race, '//header/p/a[1]/@href' ) ), array( array( 'Best Picture' ), array( 12, 11, 19, 21 ), array( 'https://example.test/oscar-picks/' ) ), 'The page of a race has only its calls, and leads to all' );
$none = ask( 'archive', 'best-song' );
same( array( find( $none, '//h1' ), find( $none, '//ul' ), count( find( $none, '//p[' . has( 'lunara-calls-none' ) . ']' ) ) ), array( array( 'Best Song' ), array(), 1 ), 'A race without a call has its name, and says so' );
same( array( $art( ask( 'pictures', 13 )['tile'] ), strpos( find( ask( 'archive', 'best-director' ), $tiles . '//img/@src' )[0], 'orchard-still.jpg' ) > 0 ), array( 'lena-small.jpg', true ), 'A call that fills the whole width shows the large picture of its film, not a small one that is blown up' );

// 6. The page of one call.
$page  = ask( 'call', 13 );
$front = '//div[' . has( 'lunara-call-front' ) . ']';
same( find( $page, '//h1//span' ), array( 'Best Director', 'Lena Holm' ), 'It says the race and the name' );
same( find( $page, $front . '//p[' . has( 'lunara-call-under' ) . ']/span' ), array( 'Glass Orchard', 'Predicted' ), 'Under it are the film and the state' );
same( find( $page, $front . '//div[' . has( 'lunara-call-note' ) . ']' ), array( 'Glass Orchard is the call of the desk for this race today.' ), 'A short text stands on the picture' );
same( array( find( $page, $front . '/img[' . has( 'lunara-call-poster' ) . ']/@alt' ), find( $page, $front . '/img[' . has( 'lunara-call-photo' ) . ']/@alt' ) ), array( array( 'Poster of Glass Orchard' ), array( 'Lena Holm' ) ), 'The poster and the small picture have a name for a reader who hears the page' );
same( array( find( $page, '//picture/source/@media' ), strpos( find( $page, '//picture/source/@srcset' )[0], 'lena-small.jpg' ) > 0, strpos( find( $page, '//picture//img/@srcset' )[0], 'orchard-still.jpg' ) > 0 ), array( array( '(max-width: 899px)' ), true, true ), 'A phone has the picture of the call at the top, a wider screen the picture of the film' );
same( array( find( $page, '//nav/a[@rel="prev"]/b' ), find( $page, '//nav/a[@rel="next"]/b' ) ), array( array( 'Low Candle' ), array( 'Paul North' ) ), 'It leads to the call before it and to the one after it' );
same( find( $page, '//section//a[@data-call="13"]' ), array(), 'The other calls of the show follow, without this one' );
same( count( find( $page, '//section' . $tiles ) ), 8, 'And those are all of them' );
same( find( $page, $front . '//p[' . has( 'lunara-call-links' ) . ']/a' ), array( 'Mark your ballot' ), 'Without a review and before the show, only the ballot is there' );
same( array( find( ask( 'call', 12 ), '//nav/a[@rel="prev"]/b' ), find( ask( 'call', 18 ), '//nav/a[@rel="next"]/b' ) ), array( array( 'Tom Frost' ), array( 'Amber Harbor' ) ), 'After the last call comes the first' );

$new = ask( 'call', 25 );
same( array( find( $new, '//nav/a[@rel="prev"]/b' ), find( $new, '//nav/a[@rel="next"]/b' ) ), array( array( 'Tom Frost' ), array( 'Amber Harbor' ) ), 'A call that is not published yet leads to the last one and to the first one' );
preg_match_all( '/ (\d+)w/', find( ask( 'call', 12 ), '//picture/source/@srcset' )[0], $phone );
preg_match_all( '/ (\d+)w/', find( ask( 'call', 14 ), '//picture//img/@srcset' )[0], $wide );
same( array( max( array_map( 'intval', $phone[1] ) ), max( array_map( 'intval', $wide[1] ) ) ), array( 2400, 3200 ), 'A phone does not load the picture of a large screen' );

$page = ask( 'call', 16 );
same( find( $page, $front . '//p[' . has( 'lunara-call-links' ) . ']/a[1]' ), array( 'Read the review ★★★★½' ), 'A film with a review leads to it, with its stars' );
same( find( $page, $front . '//a[contains(., "Oscar record")]' ), array(), 'A call for the next show has no record yet' );

$page = ask( 'call', 21 );
yes( 1 === preg_match( '/lunara-calls lunara-call is-long has-photo/', $page ), 'A long text is known as one' );
same( array( find( $page, $front . '//div[' . has( 'lunara-call-note' ) . ']' ), count( find( $page, '//div[' . has( 'lunara-call-text' ) . ']/p' ) ), find( $page, '//div[' . has( 'lunara-call-text' ) . ']/h2' ) ), array( array(), 3, array( 'What stays' ) ), 'It stands under the picture. A whole text that was pasted as a heading is a paragraph, and a heading stays one' );
same( find( $page, '//div[' . has( 'lunara-call-text' ) . ']//*[@style or @class]' ), array(), 'The colors of another page do not come along' );
same( find( $page, $front . '//p[' . has( 'lunara-call-links' ) . ']/a/@href' ), array( 'https://example.test/oscars/title/tt2000001/' ), 'A decided call leads to the record of its film, and no longer to the ballot' );
same( find( ask( 'call', 22 ), $front . '//p[' . has( 'lunara-call-links' ) . ']/a/@href' ), array( 'https://example.test/oscars/name/nm1000007/' ), 'Or to the record that the call names' );
same( array( find( ask( 'call', 25 ), '//h1//span' ), find( ask( 'call', 19 ), '//picture' ) ), array( array( 'Best Director', 'Ida North' ), array() ), 'An editor sees a call before it is published, and a call without a picture has a page' );
$frame = '<figure class="wp-block-embed"><iframe src="https://example.test/film" style="width:100%"></iframe></figure>';
same( ask( 'text', '<p style="color:red" class="x">One<br>two</p><p>&nbsp;</p>' . $frame ), '<p>One<br>two</p>' . $frame, 'A film in a text keeps its frame, and an empty line goes' );
foreach ( array( $frame, '<p>One sentence.</p>' . $frame ) as $text ) {
	$page = ask_with( array( 'posts' => array( 13 => array( 'text' => $text ) ) ), 'call', 13 );
	same( array( find( $page, '//div[' . has( 'lunara-call-text' ) . ']//iframe/@src' ), find( $page, $front . '//iframe' ) ), array( array( 'https://example.test/film' ), array() ), 'It plays under the picture, also when the text is short or has only the film' );
}

// 7. In WordPress.
$visit = static fn( $page, $paged = 0 ) => ask_with( array( 'page' => $page, 'paged' => $paged ), 'visit' );
$all   = $visit( 'lunara_oscar_pick archive' );
same( array( $all['query'], $all['sent'], $all['assets'] ), array( array( 'nopaging' => true ), array(), array( 'lunara-calls in the head' ) ), 'The page of all calls has no second page' );
same( $visit( 'lunara_oscar_pick archive', 2 )['sent'], array( 'https://example.test/oscar-picks/', 301 ), 'The second page of the old list leads to it' );
same( array( $visit( 'best-actor' )['query'], $visit( 'best-actor', 3 )['sent'] ), array( array( 'nopaging' => true ), array( 'https://example.test/oscar-picks/category/best-actor/', 301 ) ), 'The same for a race' );
$one = $visit( 13 );
same( array( $one['query'], $one['assets'] ), array( array(), array( 'lunara-calls script after lunara-page-lifecycle', 'lunara-calls strategy defer', 'lunara-calls in the head' ) ), 'The page of a call has its script' );
same( find( $one['head'], '//link[@rel="prev" or @rel="next"]/@href' ), array( 'https://example.test/oscar-picks/19/', 'https://example.test/oscar-picks/15/' ), 'A browser knows the calls beside it' );
$locked = ask_with( array( 'page' => 26 ), 'loop' );
same( array( count( find( $locked, '//form//input' ) ), false !== strpos( $locked, 'Secret Film' ), find( $visit( 26 )['head'], '//link[@rel="next"]' ) ), array( 1, false, array() ), 'A call with a password shows only the form for it' );
same( ask_with( array( 'page' => 13 ), 'loop' ), ask( 'call', 13 ), 'Each other call shows its page' );
foreach ( array( array( $one['head'], ask( 'call', 13 ) ), array( $all['head'], ask( 'archive' ) ), array( $visit( 'best-song' )['head'], $none ), array( $visit( 26 )['head'], $locked ) ) as list( $head, $html ) ) {
	$until = ltrim( find( $head, '//link[@rel="expect"]/@href' )[0], '#' );
	same( array( count( find( $html, "//*[@id='{$until}']" ) ), find( $head, '//script/@data-jetpack-boost' ) ), array( 1, array( 'ignore' ) ), 'The page waits only for a part that it has, and no optimizer moves the script that must be first' );
}
$other = $visit( 41 );
same( array( $other['query'], $other['sent'], $other['assets'], $other['head'] ), array( array(), array(), array(), '' ), 'No other page is touched' );

// 8. The name of a page, and what a friend sees.
$told = static fn( $page ) => ask_with( array( 'page' => $page ), 'names' );
same( array_map( static fn( $page ) => $told( $page )[0]['title'], array( 13, 12, 'lunara_oscar_pick archive', 41 ) ), array( 'Best Director: Lena Holm, Glass Orchard', 'Best Picture: Amber Harbor', 'Oscar predictions', 'Old' ), 'The name says the race, the person and the film' );
$share = $told( 13 )[1];
same( array( $share['og:title'], strpos( $share['og:image'], 'orchard-still.jpg' ) > 0, $share['og:image:width'], $share['og:image:height'] ), array( 'Best Director: Lena Holm, Glass Orchard', true, 1200, 630 ), 'A shared call has the wide picture of its page' );
same( array( $share['twitter:image'], $share['twitter:text:title'] ), array( $share['og:image'], $share['og:title'] ), 'It is the same on X' );
same( $told( 41 )[1], array( 'og:title' => 'Old', 'og:image' => 'old.jpg' ), 'Another page keeps its own' );
$wall = static fn( $page ) => array( basename( strtok( $told( $page )[1]['og:image'], '?' ) ), $told( $page )[1]['og:image:alt'] ?? '', $told( $page )[1]['og:title'], $told( $page )[2] );
same( array( $wall( 'lunara_oscar_pick archive' ), $wall( 'best-director' ) ), array( array( 'harbor-wide.jpg', 'Best Picture: Amber Harbor', 'Old', false ), array( 'orchard-still.jpg', 'Best Director: Lena Holm, Glass Orchard', 'Old', false ) ), 'A shared wall has the wide picture of its first call, and no icon of the site beside it' );
same( array( $wall( 'best-song' ), $told( 26 )[2], $told( 13 )[2] ), array( array( 'old.jpg', '', 'Old', true ), true, false ), 'A race without a call, and a call with a password, keep the icon' );
same( array( $told( 26 )[0]['title'], $told( 26 )[1]['og:title'] ), array( 'Old', 'Old' ), 'A call with a password tells nothing about itself' );

echo "Oscar calls: {$checks} checks passed.\n";
