<?php
/**
 * Behavior contract for the Oscar Desk (inc/oscar-desk.php): what the screen knows
 * about each race, the names that it finds, and what a save does to the picks.
 *
 * Every question runs in a process of its own, as a request to WordPress does, and the
 * made-up site that it leaves is the site of the next one. TMDB is made up too.
 * tests/oscar-desk-browser-runtime.js sends its requests through `--request`, so a
 * finger on the screen meets the same code.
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
	$GLOBALS['routes'] = array();
	$GLOBALS['inline'] = '';
	$_GET              = $site['address'] ?? array();
	if ( isset( $site['nominees'] ) ) {
		/** The Oscars plugin from 2.27.0 on, as far as the desk asks it. */
		class AAT_Nominees {
			public static function state() { return $GLOBALS['site']['nominees']; }
		}
	}

	class WP_Post {
		public $ID, $post_type, $post_title, $post_content, $post_date, $post_modified_gmt, $post_status, $menu_order;
		public function __construct( int $id ) {
			$post = $GLOBALS['site']['posts'][ $id ] + array( 'type' => 'lunara_oscar_pick', 'text' => '', 'date' => '2026-08-06 02:34:45', 'changed' => 0, 'status' => 'publish', 'turn' => 0 );
			list( $this->ID, $this->post_type, $this->post_title, $this->post_content, $this->post_date, $this->post_modified_gmt, $this->post_status, $this->menu_order ) = array( $id, $post['type'], $post['title'], $post['text'], $post['date'], (string) $post['changed'], $post['status'], $post['turn'] );
		}
	}
	class WP_Error {
		public $code, $message, $data;
		public function __construct( $code, $message, $data ) { list( $this->code, $this->message, $this->data ) = array( $code, $message, $data ); }
	}

	/* WordPress, as far as the desk uses it. */
	function add_action( $hook, $callback ) { $GLOBALS['hooks'][ $hook ][] = $callback; }
	function add_filter( ...$hook ) { add_action( ...$hook ); }
	function do_action( $hook, ...$with ) {
		foreach ( $GLOBALS['hooks'][ $hook ] ?? array() as $callback ) {
			$callback( ...$with );
		}
	}
	function apply_filters( $hook, $value ) { return 'lunara_ballot_file' === $hook ? array( 'opens' => gmdate( 'Y-m-d H:i:s', time() + $GLOBALS['site']['opens'] ) ) + $GLOBALS['site']['file'] + $value : $value; }
	function get_posts( $args ) {
		$found = array();
		foreach ( $GLOBALS['site']['posts'] as $id => $post ) {
			$post += array( 'type' => 'lunara_oscar_pick', 'status' => 'publish' );
			if ( $args['post_type'] === $post['type'] && in_array( $post['status'], (array) $args['post_status'], true ) && ( ! isset( $args['meta_key'] ) || (string) $args['meta_value'] === (string) ( $post['meta'][ $args['meta_key'] ] ?? '' ) ) ) {
				$found[] = 'ids' === ( $args['fields'] ?? '' ) ? (int) $id : new WP_Post( (int) $id );
			}
		}
		return array_reverse( $found ); // Newest first, as in WordPress.
	}
	function get_post( $id ) { return $id instanceof WP_Post ? $id : ( isset( $GLOBALS['site']['posts'][ $id ] ) ? new WP_Post( (int) $id ) : null ); }
	function get_post_type( $id ) { return get_post( $id )->post_type ?? false; }
	function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ?? ''; }
	function update_post_meta( $id, $key, $value ) { $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] = wp_unslash( $value ); }
	/** As in WordPress, a save wants its words with slashes, and the fields come before the hooks. */
	function wp_insert_post( $row, $fault = false ) {
		$id    = $row['ID'] ?? max( array_keys( $GLOBALS['site']['posts'] ) ) + 1;
		$post  = $GLOBALS['site']['posts'][ $id ] ?? array();
		$names = array( 'post_title' => 'title', 'post_content' => 'text', 'post_name' => 'slug', 'post_status' => 'status', 'menu_order' => 'turn' );
		foreach ( array_intersect_key( $names, $row ) as $from => $to ) {
			$post[ $to ] = wp_unslash( $row[ $from ] );
		}
		if ( isset( $row['tax_input'] ) ) {
			$post['race'] = array_search( $row['tax_input']['oscar_pick_category'][0], $GLOBALS['site']['terms'], true );
		}
		$post['changed']                 = ( $post['changed'] ?? 0 ) + 1;
		$GLOBALS['site']['posts'][ $id ] = $post;
		foreach ( $row['meta_input'] ?? array() as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		do_action( 'save_post_lunara_oscar_pick', $id );
		return $id;
	}
	function wp_update_post( $row, $fault = false ) { return wp_insert_post( $row, $fault ); }
	function get_the_terms( $id, $taxonomy ) {
		$race = $GLOBALS['site']['posts'][ $id ]['race'] ?? '';
		return $race ? array( (object) array( 'name' => $race, 'slug' => sanitize_title( $race ), 'term_id' => $GLOBALS['site']['terms'][ $race ] ) ) : false;
	}
	function get_term_by( $field, $slug ) {
		foreach ( $GLOBALS['site']['terms'] as $race => $id ) {
			if ( sanitize_title( $race ) === $slug ) {
				return (object) array( 'name' => $race, 'slug' => $slug, 'term_id' => $id );
			}
		}
		return false;
	}
	function wp_insert_term( $name ) { return array( 'term_id' => $GLOBALS['site']['terms'][ $name ] = 1 + max( $GLOBALS['site']['terms'] ) ); }
	function get_post_thumbnail_id( $post ) { return $GLOBALS['site']['posts'][ get_post( $post )->ID ]['picture'] ?? 0; }
	function set_post_thumbnail( $id, $picture ) { $GLOBALS['site']['posts'][ $id ]['picture'] = (int) $picture; return true; }
	function wp_get_attachment_image_url( $id, $size ) { return "https://example.test/wp-content/uploads/{$id}-{$size}.jpg"; }
	function get_the_title( $post ) { return get_post( $post )->post_title; }
	function get_permalink( $post ) { return home_url( '/oscar-picks/' . ( $GLOBALS['site']['posts'][ get_post( $post )->ID ]['slug'] ?? get_post( $post )->ID ) . '/' ); }
	function get_edit_post_link( $id ) { return admin_url( "post.php?post={$id}&action=edit" ); }
	function get_post_type_archive_link() { return home_url( '/oscar-picks/' ); }
	function get_post_time( $format, $gmt, $post ) { return gmdate( $format, strtotime( $post->post_date ) ); }
	function get_option( $key, $default = false ) { return $default; }
	function current_user_can( $what, $id = 0 ) { return in_array( $what, $GLOBALS['site']['can'], true ) && ! in_array( $id, $GLOBALS['site']['closed'], true ); }
	function wp_slash( $value ) { return addslashes( $value ); }
	function wp_unslash( $value ) { return is_string( $value ) ? stripslashes( $value ) : $value; }
	function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $text ) ) ), '-' ); }
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
	function sanitize_text_field( $text ) { return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) ); }
	function wp_check_invalid_utf8( $text ) { return $text; }
	function remove_accents( $text ) { return strtr( $text, array( 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ö' => 'o', 'ü' => 'u', 'ñ' => 'n' ) ); }
	function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
	function wp_strip_all_tags( $text ) { return trim( strip_tags( $text ) ); }
	function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
	function wp_parse_args( $args, $defaults ) { return $args + $defaults; }
	function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
	function wp_date( $format, $time, $zone = null ) { return ( new DateTimeImmutable( '@' . $time ) )->setTimezone( $zone ?? new DateTimeZone( 'America/Chicago' ) )->format( $format ); }
	function wp_schedule_single_event() {}
	function wp_next_scheduled() { return true; }
	function absint( $number ) { return abs( (int) $number ); }
	function __( $text ) { return $text; }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
	function esc_html_e( $text ) { echo esc_html( $text ); }
	function esc_url( $url ) { return esc_html( $url ); }
	function home_url( $path = '' ) { return 'https://example.test' . $path; }
	function admin_url( $path ) { return home_url( '/wp-admin/' . $path ); }
	function is_admin() { return true; }
	function post_type_exists() { return false; }
	function wp_create_nonce( $action ) { return "nonce of {$action}"; }
	function register_rest_route( $space, $route, $one ) { $GLOBALS['routes'][ $route ] = $one; }
	function add_submenu_page( $parent, $title, $label, $can, $slug ) { $GLOBALS['site']['menu'][] = array( $parent, $label, $can, $slug ); return $slug; }
	function wp_enqueue_media() {}
	function wp_enqueue_style() {}
	function wp_enqueue_script() {}
	function wp_add_inline_script( $name, $script ) { $GLOBALS['inline'] = $script; }

	/* The other parts of the Theme, as far as the desk asks them. */
	function lunara_get_title_poster_url_from_site( $tt ) { return ''; }
	function lunara_image_upload_size( $url ) { return array(); }
	function lunara_oscars_find_post_for_film( $film ) { return array( 'tt' => '' ); }
	function lunara_oscars_pick_after_save( $id ) { $GLOBALS['site']['after'][] = $id; }
	function lunara_get_oscars_plugin() { return null; }
	function lunara_get_post_image_framing() { return array(); }
	function lunara_film_scene( $tt ) { return 'tt1000002' === $tt ? array( 'src' => 'https://image.tmdb.org/t/p/original/by-eye.jpg' ) : array(); }
	function lunara_scenes_no_answer() { return new WP_Error( 'lunara_scenes_no_answer', 'The film database does not answer now. Try again in a minute.', array( 'status' => 502 ) ); }
	function lunara_film_facts_get( $path, $args = array() ) {
		$GLOBALS['site']['asked'][] = $path;
		$answer = $GLOBALS['site']['tmdb'][ $path . ( isset( $args['query'] ) ? '?' . strtolower( $args['query'] ) : '' ) ] ?? ( isset( $args['query'] ) ? array( 'results' => array() ) : array() );
		return 'off' === $GLOBALS['site']['tmdb'] ? null : $answer;
	}
	function lunara_sideload_image_to_post( $address, $id, $words ) {
		if ( strpos( $address, 'broken' ) ) {
			return false;
		}
		$own = max( array_keys( $GLOBALS['site']['posts'] ) ) + 1;
		$GLOBALS['site']['posts'][ $own ] = array( 'type' => 'attachment', 'status' => 'inherit', 'title' => $words, 'meta' => array( '_source_url' => $address ) );
		set_post_thumbnail( $id, $own );
		return $own;
	}
	function lunara_resolve_theme_asset( $path ) { return array( 'uri' => "/{$path}", 'path' => $path ); }
	function lunara_theme_asset_version() { return '1'; }

	foreach ( array( 'oscar-picks', 'ballot', 'ballot-night', 'oscar-calls', 'oscar-desk' ) as $part ) {
		require dirname( __DIR__ ) . "/inc/{$part}.php";
	}

	$answers = array(
		'state'  => static fn() => array_column( lunara_oscar_desk_state(), null, 'slug' ),
		'text'   => static fn( $content ) => lunara_oscar_desk_text( $content ),
		'blocks' => static fn( $text ) => lunara_oscar_desk_blocks( $text ),
		'rest'   => static function ( $route, $request ) {
			do_action( 'rest_api_init' );
			$one = $GLOBALS['routes'][ '/oscar-desk' . $route ];
			if ( ! call_user_func( $one['permission_callback'] ) ) {
				return array( 'status' => 403, 'body' => array( 'message' => 'No.' ) );
			}
			$answer = call_user_func( $one['callback'], $request );
			return is_wp_error( $answer ) ? array( 'status' => $answer->data['status'], 'body' => array( 'code' => $answer->code, 'message' => $answer->message, 'data' => $answer->data ) ) : array( 'status' => 200, 'body' => $answer );
		},
		'screen' => static function () {
			do_action( 'admin_menu' );
			do_action( 'load-lunara-oscar-desk' );
			do_action( 'admin_enqueue_scripts' );
			ob_start();
			lunara_oscar_desk_screen();
			return array( ob_get_clean(), $GLOBALS['inline'] );
		},
	);
	$answer = $answers[ $question ]( ...$with );
	echo json_encode( array( $answer, $GLOBALS['site'] ), JSON_THROW_ON_ERROR );
	exit;
}

/* --------------------------------------------------------------- The site ---- */

/** A pick of Lunara Film. */
function pick( string $race, string $film, string $person, string $sure, array $more = array() ): array {
	return array_replace_recursive(
		array(
			'title' => "{$race} — " . ( $person ? $person : $film ),
			'race'  => $race,
			'text'  => "<!-- wp:paragraph -->\n<p>{$film} isn&#039;t a guess.</p>\n<!-- /wp:paragraph -->",
			'meta'  => array( '_lunara_pick_ceremony_year' => 2027, '_lunara_pick_film' => $film, '_lunara_pick_person' => $person, '_lunara_pick_status' => $sure ),
		),
		$more
	);
}
$found = static fn( $id, $title, $day, $poster = '' ) => array( 'id' => $id, 'title' => $title, 'release_date' => $day, 'poster_path' => $poster, 'popularity' => 1 );

$GLOBALS['site'] = array(
	'opens'  => 80 * DAY_IN_SECONDS,
	'file'   => array(
		'nominees' => false,
		'named'    => '2027-01-21',
		'films'    => array(
			'harbor'  => array( 'Amber Harbor', 'tt1000001', '/harbor-poster.jpg' ),
			'orchard' => array( 'Glass Orchard', 'tt1000002', '/orchard-poster.jpg' ),
			'lantern' => array( 'Lantern Story', 'tt1000003', '/lantern-poster.jpg' ),
		),
		'races'    => array(
			'best-picture'       => array( 'harbor', 'orchard', 'lantern' ),
			'best-actor'         => array( array( 'harbor', 'Björn Ek' ), array( 'harbor', 'Paul North' ), array( 'lantern', 'Otto Vale' ) ),
			'best-original-song' => array( array( 'harbor', '“The Tide”' ), array( 'orchard', '“Glass”' ), array( 'lantern', '“Oil”' ) ),
		),
	),
	'terms'  => array( 'Best Picture' => 1, 'Best Actor' => 2, 'Best Director' => 3, 'Best Casting' => 4, 'Best Original Song' => 5 ),
	'posts'  => array(
		11 => pick( 'Best Picture', 'Amber Harbor', '', 'contender' ),
		12 => pick( 'Best Picture', 'Glass Orchard', '', 'front_runner', array( 'picture' => 31 ) ),
		13 => pick( 'Best Actor', 'Amber Harbor', 'Björn Ek', 'watchlist', array( 'picture' => 32, 'text' => '<p>Read <a href="/reviews/harbor/">the review</a>.</p>' ) ),
		14 => pick( 'Best Actor', 'Lantern Story', 'Otto Vale', 'front_runner', array( 'status' => 'draft' ) ),
		15 => pick( 'Best Picture', 'Old Harbor', '', 'won', array( 'meta' => array( '_lunara_pick_ceremony_year' => 2026 ) ) ),
		31 => array( 'type' => 'attachment', 'status' => 'inherit', 'title' => 'Orchard' ),
		32 => array( 'type' => 'attachment', 'status' => 'inherit', 'title' => 'Ek' ),
	),
	'can'    => array( 'publish_posts', 'edit_post' ),
	'closed' => array(),
	'asked'  => array(),
	'after'  => array(),
	'menu'   => array(),
	'tmdb'   => array(
		'find/tt1000002'                => array( 'movie_results' => array( array( 'id' => 502 ) ) ),
		'find/tt1000003'                => array( 'movie_results' => array( array( 'id' => 503 ) ) ),
		'movie/502'                     => array(
			'external_ids' => array( 'imdb_id' => 'tt1000002' ),
			'images'       => array( 'backdrops' => array( array( 'file_path' => '/small.jpg', 'width' => 1000 ), array( 'file_path' => '/wide.jpg', 'width' => 1920 ), array( 'file_path' => '/by-eye.jpg', 'width' => 1920 ) ) ),
			'credits'      => array(
				'cast' => array( array( 'id' => 71, 'name' => 'Mia Snow', 'gender' => 1, 'character' => 'Ann' ), array( 'id' => 72, 'name' => 'Tom Frost', 'gender' => 2, 'character' => 'Bo' ), array( 'id' => 73, 'name' => 'Sky Lund', 'gender' => 0 ) ),
				'crew' => array( array( 'id' => 74, 'name' => 'Lena Holm', 'job' => 'Director' ), array( 'id' => 75, 'name' => 'Eva Lund', 'job' => 'Casting' ), array( 'id' => 76, 'name' => 'Rosa Pike', 'job' => 'Casting' ), array( 'id' => 77, 'name' => 'Sam Birch', 'job' => 'Casting Associate' ) ),
			),
		),
		'movie/503'                     => array( 'images' => array( 'backdrops' => array( array( 'file_path' => '/story.jpg', 'width' => 2560 ) ) ) ),
		'movie/601'                     => array( 'external_ids' => array( 'imdb_id' => 'tt2000001' ), 'images' => array( 'backdrops' => array( array( 'file_path' => '/pier.jpg', 'width' => 3840 ) ) ), 'credits' => array( 'cast' => array( array( 'id' => 81, 'name' => 'Ivo Stern', 'gender' => 2, 'character' => 'The keeper' ), array( 'id' => 82, 'name' => 'Jon Reed', 'gender' => 2 ) ) ) ),
		'movie/601/external_ids'        => array( 'imdb_id' => 'tt2000001' ),
		'person/81/external_ids'        => array( 'imdb_id' => 'nm2000081' ),
		'person/72/external_ids'        => array( 'imdb_id' => 'nm1000072' ),
		'search/movie?pier'             => array( 'results' => array( $found( 601, 'Quiet Pier', '2026-10-09', '/pier-poster.jpg' ), $found( 602, 'The Pier', '1962-02-16' ) ) ),
		'search/movie?orchard'          => array( 'results' => array( $found( 502, 'Glass Orchard', '2026-09-01' ) ) ),
		'search/person?ivo stern'       => array( 'results' => array( array( 'id' => 81, 'name' => 'Ivo Stern' ) ) ),
		'person/81/movie_credits'       => array( 'cast' => array( $found( 601, 'Quiet Pier', '2026-10-09', '/pier-poster.jpg' ), $found( 603, 'Old Snow', '2019-01-01' ) ), 'crew' => array( $found( 604, 'Another Pier', '2026-05-01' ) + array( 'job' => 'Director' ) ) ),
	),
);

/**
 * Send a request. The site stays as it leaves it.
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
	$code   = proc_close( $process );
	$data   = json_decode( $said, true );
	if ( 0 !== $code || '' !== $faults || ! is_array( $data ) ) {
		throw new RuntimeException( $said . $faults );
	}
	$GLOBALS['site'] = $data[1];
	return $data[0];
}
/** The same on a site with some other facts, which stays as it was. */
function ask_with( array $facts, string $question, ...$with ) {
	$site            = $GLOBALS['site'];
	$GLOBALS['site'] = array_replace( $site, $facts );
	$answer          = ask( $question, ...$with );
	$GLOBALS['site'] = $site;
	return $answer;
}

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	echo json_encode( $GLOBALS['site'] );
	exit;
}

$checks = 0;
function same( $seen, $wanted, string $message ): void {
	++$GLOBALS['checks'];
	if ( $seen !== $wanted ) {
		throw new RuntimeException( $message . "\nSeen:   " . json_encode( $seen, JSON_UNESCAPED_UNICODE ) . "\nWanted: " . json_encode( $wanted, JSON_UNESCAPED_UNICODE ) );
	}
}
/** Save a race as the screen does: it knows the race as it is, and sends its calls back. */
function save( string $race, callable $change, array $facts = array() ) {
	$now  = ask( 'state' )[ $race ];
	$send = array( 'race' => $race, 'stamp' => $now['stamp'], 'calls' => $change( $now['calls'], $now ) );
	return $facts ? ask_with( $facts, 'rest', '', $send ) : ask( 'rest', '', $send );
}

/* -------------------------------------------------------------- The state ---- */

$state = ask( 'state' );
same( array( count( $state ), array_key_first( $state ), array_slice( array_keys( $state ), -3 ) ), array( 24, 'best-picture', array( 'best-animated-short', 'best-documentary-short', 'best-live-action-short' ) ), 'All 24 races stand on the desk, also those that the site has no term for' );
same( array_column( $state['best-picture']['calls'], 'film' ), array( 'Glass Orchard', 'Amber Harbor' ), 'A race has its picks of this year, the strongest first. Last year stays away' );
same( array_column( $state['best-picture']['names'], 'film' ), array( 'Amber Harbor', 'Glass Orchard', 'Lantern Story' ), 'It has the names of the ballot' );
same( array( $state['best-actor']['names'][0]['person'], $state['best-actor']['names'][0]['poster'] ), array( 'Björn Ek', 'https://image.tmdb.org/t/p/w342/harbor-poster.jpg' ), 'A name has its person and the poster of its film' );
$call = $state['best-picture']['calls'][0];
same( array( $call['tt'], $call['text'], $call['long'], $call['sure'], $call['nominated'] ), array( 'tt1000002', "Glass Orchard isn't a guess.", false, 'front_runner', null ), 'A pick without a number gets the one of its film, and its text is plain words' );
same( $call['picture'], array( 'id' => 31, 'src' => 'https://example.test/wp-content/uploads/31-medium_large.jpg' ), 'It has its own picture' );
same( array( $state['best-actor']['calls'][0]['long'], $state['best-actor']['calls'][0]['edit'] ), array( true, 'https://example.test/wp-admin/post.php?post=13&action=edit' ), 'A text with a link does not go into the plain field. The full editor opens it' );
same( array_column( $state['best-actor']['off'], 'id' ), array( 14 ), 'A pick that came off the wall waits' );
$named = array( 'file' => array( 'nominees' => true ) + $GLOBALS['site']['file'] );
$named['file']['races']['best-actor'] = array( array( 'harbor', 'Paul North' ), array( 'lantern', 'Otto Vale' ) );
$after = ask_with( $named, 'state' );
same( array( $after['best-actor']['nominees'], $after['best-actor']['calls'][0]['nominated'], $after['best-picture']['calls'][0]['nominated'] ), array( true, false, true ), 'With the nominees, each pick says whether it is one' );
same( $after['best-casting']['nominees'], false, 'A race whose nominees are not in the list stays open' );

same( ask( 'text', "<!-- wp:paragraph -->\n<p>One<br>two</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Three &amp; four</p>\n<!-- /wp:paragraph -->" ), "One\ntwo\n\nThree & four", 'Paragraphs and lines come out as plain text' );
same( ask( 'text', '<h2>A title</h2><p>Words</p>' ), null, 'A heading is not plain text' );
same( ask( 'blocks', "It's <b>5 < 6</b> & \"more\"\nline\n\n\nNext" ), "<!-- wp:paragraph -->\n<p>It's &lt;b&gt;5 &lt; 6&lt;/b&gt; &amp; \"more\"<br>line</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Next</p>\n<!-- /wp:paragraph -->", 'Plain text becomes paragraphs. Signs of HTML stay words, and an apostrophe stays a letter' );

/* ------------------------------------------------------- Films and people ---- */

$find  = static fn( $words, $race ) => array_map( static fn( $one ) => trim( $one['person'] . '|' . $one['film'], '|' ), ask( 'rest', '/find', array( 'words' => $words, 'race' => $race ) )['body'] );
same( $find( 'orchard', 'best-picture' ), array( 'Glass Orchard' ), 'A film of the ballot comes once, also when TMDB knows it too' );
same( $find( 'pier', 'best-picture' ), array( 'Quiet Pier' ), 'TMDB brings a new film. One that is too old for this show stays away' );
same( $find( 'bjorn', 'best-director' ), array( 'Björn Ek|Amber Harbor' ), 'A name of another race is found without its accents' );
same( $find( 'ivo stern', 'best-actor' ), array( 'Ivo Stern|Quiet Pier' ), 'A person comes with the film of this year, in the work of this race' );
same( $find( 'ivo stern', 'best-director' ), array( 'Ivo Stern|Another Pier' ), 'In the race for directors the same person comes with the film that they directed' );
$GLOBALS['site']['tmdb'] += array(
	'search/person?stern'    => array( 'results' => array( array( 'id' => 81, 'name' => 'Ivo Stern' ) ) ),
	'search/movie?stern'     => array( 'results' => array( $found( 605, 'Stern and Sea', '2026-03-01' ) ) ),
	'search/movie?ivo stern' => array( 'results' => array( $found( 606, 'The True Story of Ivo Stern', '2026-04-01' ) ) ),
);
same( $find( 'stern', 'best-actor' ), array( 'Ivo Stern|Quiet Pier', 'Stern and Sea' ), 'One word finds a person too. A film with this word stays, because nobody knows yet who is meant' );
same( $find( 'ivo stern', 'best-actor' ), array( 'Ivo Stern|Quiet Pier' ), 'After a complete name, a film about the person does not come' );
same( $find( 'stern', 'best-picture' ), array( 'Stern and Sea' ), 'In a race for films, no person comes' );
unset( $GLOBALS['site']['tmdb']['search/movie?ivo stern'] );
same( $find( 'ivo stern', 'best-editing' ), array(), 'In a race for a work that they did not do, they do not come' );
same( array( $find( 'tide', 'best-original-song' ), $find( 'tide', 'best-actor' ) ), array( array( '“The Tide”|Amber Harbor' ), array() ), 'A song is a name only in the race for songs' );
same( ask_with( array( 'tmdb' => 'off' ), 'rest', '/find', array( 'words' => 'pier', 'race' => 'best-picture' ) )['status'], 502, 'When TMDB does not answer, the screen hears it' );
same( count( ask_with( array( 'tmdb' => 'off' ), 'rest', '/find', array( 'words' => 'harbor', 'race' => 'best-picture' ) )['body'] ), 1, 'The ballot still answers then' );

$film = static fn( $film, $race ) => ask( 'rest', '/film', array( 'film' => $film, 'race' => $race ) )['body'];
same( array_column( $film( 'tt1000002', 'best-picture' )['stills'], 'path' ), array( '/by-eye.jpg', '/wide.jpg' ), 'The still that somebody chose by eye is first, and a small one stays away' );
same( array_column( $film( '502', 'best-actor' )['people'], 'person' ), array( 'Tom Frost', 'Sky Lund' ), 'The race for actors has the men of the cast, and those without a word about it' );
same( array_column( $film( '502', 'best-supporting-actress' )['people'], 'person' ), array( 'Mia Snow', 'Sky Lund' ), 'The race for actresses has the women' );
same( $film( '502', 'best-casting' )['people'], array( array( 'person' => 'Eva Lund and Rosa Pike', 'pid' => 0, 'role' => '' ) ), 'The people of a craft are one name' );
same( $film( '502', 'best-director' )['people'][0], array( 'person' => 'Lena Holm', 'pid' => 74, 'role' => '' ), 'One director has a number' );
same( $film( '502', 'best-original-song' )['people'], array(), 'For a song the editor types the name' );

/* ------------------------------------------------------------------- Save ---- */

$old = ask( 'state' )['best-picture'];
$new = save( 'best-picture', static fn( $calls ) => array_reverse( $calls ) );
same( array( $new['status'], $new['body']['word'], array_column( $new['body']['race']['calls'], 'id' ) ), array( 200, '', array( 11, 12 ) ), 'Trading places turns the order, and the answer is the race as it is now' );
same( array( $GLOBALS['site']['posts'][11]['text'], $GLOBALS['site']['posts'][11]['meta']['_lunara_pick_imdb_id'] ), array( "<!-- wp:paragraph -->\n<p>Amber Harbor isn&#039;t a guess.</p>\n<!-- /wp:paragraph -->", 'tt1000001' ), 'A text that nobody changed is not written again. The number of the film is stored' );
same( ask( 'rest', '', array( 'race' => 'best-picture', 'stamp' => $old['stamp'], 'calls' => $old['calls'] ) )['status'], 409, 'A screen that is older than the last change cannot write over it' );

// A new winner: the one before comes off the wall, and is kept.
$gosling = array( 'id' => 0, 'film' => 'Quiet Pier', 'tt' => '', 'tm' => 601, 'person' => 'Ivo Stern', 'pid' => 81, 'sure' => 'front_runner', 'text' => "He isn't loud.\n\nHe is \\ right.", 'picture' => array( 'id' => 0, 'path' => '/pier.jpg', 'src' => '' ) );
$new     = save( 'best-actor', static fn() => array( $gosling ) )['body']['race'];
$id      = $new['calls'][0]['id'];
$post    = $GLOBALS['site']['posts'][ $id ];
same( array( $post['title'], $post['slug'], $post['status'], $post['race'] ), array( 'Best Actor — Ivo Stern', '99th-best-actor-ivo-stern', 'publish', 'Best Actor' ), 'A new pick is a page with a title, an address of its year and its race' );
same( $post['meta'], array( '_lunara_pick_film' => 'Quiet Pier', '_lunara_pick_person' => 'Ivo Stern', '_lunara_pick_ceremony_year' => 2027, '_lunara_pick_imdb_id' => 'tt2000001', '_lunara_pick_person_id' => 'nm2000081', '_lunara_pick_status' => 'front_runner' ), 'The numbers of its film and its person come by themselves' );
same( $new['calls'][0]['text'], "He isn't loud.\n\nHe is \\ right.", 'The text comes back as it was typed' );
$own = $GLOBALS['site']['posts'][ $post['picture'] ];
same( array( $own['meta']['_source_url'], $own['meta']['_wp_attachment_image_alt'] ), array( 'https://image.tmdb.org/t/p/original/pier.jpg', 'Still from Quiet Pier' ), 'Its still is in the library, with words for somebody who does not see it' );
same( array( $GLOBALS['site']['posts'][13]['status'], $GLOBALS['site']['posts'][13]['text'] ), array( 'draft', '<p>Read <a href="/reviews/harbor/">the review</a>.</p>' ), 'The one before is a draft with its text' );
same( array_column( $new['off'], 'id' ), array( 14, 13 ), 'The screen can bring it back' );
same( array_values( array_unique( array_slice( $GLOBALS['site']['after'], -2 ) ) ), array( 13, $id ), 'Both tell the board of the Oscars pages' );

// A phone lost the answer of that save, and sends it again with the stamp from before.
$had  = count( $GLOBALS['site']['posts'] );
$sent = static fn( $call ) => array( 'race' => 'best-actor', 'stamp' => str_repeat( '0', 32 ), 'calls' => array( $call ) );
$back = ask( 'rest', '', $sent( $gosling ) );
same( array( $back['status'], array_column( $back['body']['race']['calls'], 'id' ), count( $GLOBALS['site']['posts'] ) ), array( 200, array( $id ), $had ), 'The same save again changes nothing, and makes no second pick' );
same( ask( 'rest', '', $sent( array( 'text' => 'Other words.' ) + $gosling ) )['status'], 409, 'With other words it is not the same save' );

// It comes back, and the other one becomes a contender. The same still is not loaded a second time.
$new = save( 'best-actor', static fn( $calls, $race ) => array( array_column( $race['off'], null, 'id' )[13], array( 'sure' => 'contender', 'picture' => array( 'path' => '/pier.jpg' ) ) + $calls[0] ) )['body']['race'];
same( array( array_column( $new['calls'], 'id' ), array_column( $new['calls'], 'sure' ), $new['calls'][0]['picture']['id'] ), array( array( 13, $id ), array( 'watchlist', 'contender' ), 32 ), 'A pick that comes back has its text, its picture and its word' );
same( $GLOBALS['site']['posts'][13]['text'], '<p>Read <a href="/reviews/harbor/">the review</a>.</p>', 'A long text survives each save' );
same( count( array_filter( $GLOBALS['site']['posts'], static fn( $one ) => 'attachment' === ( $one['type'] ?? '' ) ) ), 3, 'The library has the still once' );

// A race that the site never had.
$new = save( 'best-animated-short', static fn() => array( array( 'id' => 0, 'film' => 'Lantern Story', 'tt' => 'tt1000003', 'person' => '', 'sure' => 'nonsense', 'text' => '', 'picture' => array( 'path' => '/broken.jpg' ) ) ) )['body'];
same( array( $new['race']['calls'][0]['film'], $new['race']['calls'][0]['sure'], isset( $GLOBALS['site']['terms']['Best Animated Short'] ) ), array( 'Lantern Story', 'contender', true ), 'Its term comes with the first pick, and an unknown word counts as contender' );
same( $new['word'], 'The picture of Lantern Story did not load. Choose it again.', 'The pick is saved, and the screen says that its picture is not' );
same( save( 'best-animated-short', static fn() => array() )['body']['race']['calls'], array(), 'A race can lose all its picks' );
$new = save( 'best-animated-short', static fn( $calls, $race ) => array( array( 'picture' => array( 'id' => 32 ) ) + $race['off'][0] ) )['body']['race'];
same( $new['calls'][0]['picture']['id'], 32, 'A picture of the library hangs at once' );

// The words, as they were typed, and a pick without a state.
$words = "I <3 this one. \"Best\" of the year & more, in < 90 minutes.";
unset( $GLOBALS['site']['posts'][12]['meta']['_lunara_pick_status'] );
$new = save( 'best-picture', static fn( $calls ) => array( array( 'text' => $words ) + $calls[0], $calls[1] ) )['body']['race']['calls'];
same( array( $new[0]['text'], $GLOBALS['site']['posts'][11]['text'] ), array( $words, "<!-- wp:paragraph -->\n<p>I &lt;3 this one. \"Best\" of the year &amp; more, in &lt; 90 minutes.</p>\n<!-- /wp:paragraph -->" ), 'A sign is stored one time, and comes back as it was typed' );
same( array( $new[1]['sure'], $GLOBALS['site']['posts'][12]['meta']['_lunara_pick_status'] ?? 'none' ), array( '', 'none' ), 'A pick without a state stays without one: the wall calls it "Predicted"' );

// Somebody rewrites a draft in the full editor, and the desk is still open in another tab.
$old = ask( 'state' )['best-actor'];
$GLOBALS['site']['posts'][14]['changed'] = 99;
same( ask( 'rest', '', array( 'race' => 'best-actor', 'stamp' => $old['stamp'], 'calls' => array( $old['off'][0] ) ) )['status'], 409, 'The old tab cannot write over the new text of a draft' );

// What the desk refuses. Nothing changes then.
$before = $GLOBALS['site']['posts'];
same( save( 'best-picture', static fn( $calls ) => array( array( 'film' => '' ) + $calls[0] ) )['status'], 400, 'A pick needs a film' );
same( save( 'best-picture', static fn( $calls ) => array( array( 'id' => 13 ) + $calls[0] ) )['status'], 400, 'A pick of another race is refused' );
same( save( 'best-picture', static fn( $calls ) => array( $calls[0], $calls[0] ) )['status'], 400, 'One pick cannot stand in 2 places' );
same( save( 'best-picture', static fn( $calls ) => $calls, array( 'closed' => array( 12 ) ) )['status'], 400, 'Somebody who cannot change a pick cannot save its race' );
same( save( 'best-picture', static fn( $calls ) => $calls, array( 'can' => array() ) )['status'], 403, 'A visitor cannot save' );
same( save( 'best-picture', static fn( $calls ) => $calls, array( 'opens' => -60 ) )['body']['message'], 'The show has begun. Your picks stay as they are.', 'After the show began, a pick is no prediction any more' );
same( $GLOBALS['site']['posts'], $before, 'The picks are as before' );

/* ----------------------------------------------------------------- Screen ---- */

list( $html, $data ) = ask( 'screen' );
same( array_column( $GLOBALS['site']['menu'], 1 ), array( 'Oscar night', 'Oscar Desk' ), 'The desk and the night stand under Oscar Picks' );
same( array_map( static fn( $part ) => substr_count( $html, $part ), array( 'class="lunara-desk-races"', 'class="lunara-desk-panel"', 'class="lunara-desk-bar"', 'class="lunara-desk-count"', 'Nominations on January 21, show on' ) ), array( 1, 1, 1, 1, 1 ), 'The frame has each place that the script fills' );
$known = json_decode( substr( $data, strlen( 'window.LunaraOscarDesk = ' ), -1 ), true );
same( array( count( $known['state']['races'] ), $known['path'], $known['sure'] ), array( 24, '/lunara/v1/oscar-desk', array( 'front_runner' => 'Front-runner', 'contender' => 'Contender', 'watchlist' => 'Watchlist' ) ), 'The script starts with all races, and with the words of the wall' );

/* The part "Nominees" comes with the Oscars plugin. */
$parts = static fn( $html ) => preg_match_all( '~<a href="[^"]*?page=([^"]*)"( aria-current="page")?>([^<]*)</a>~', $html, $links, PREG_SET_ORDER ) ? array_map( static fn( $link ) => array( $link[3], html_entity_decode( $link[1] ), '' !== $link[2] ), $links ) : array();
$empty = array( 'list' => null, 'live' => false, 'ceremony' => 99 );
$boss  = array( 'nominees' => $empty, 'can' => array_merge( $GLOBALS['site']['can'], array( 'manage_options' ) ) );
$open  = array( 'address' => array( 'part' => 'nominees' ) );
same( $parts( $html ), array( array( 'My picks', 'lunara-oscar-desk', true ), array( 'Oscar night', 'lunara-oscar-night', false ) ), 'Without the plugin the desk has the picks and the night' );
same( $parts( ask_with( $boss, 'screen' )[0] ), array( array( 'My picks', 'lunara-oscar-desk', true ), array( 'Nominees', 'lunara-oscar-desk&part=nominees', false ), array( 'Oscar night', 'lunara-oscar-night', false ) ), 'With the plugin there is a part for the nominees' );
list( $html, $data ) = ask_with( $boss + $open, 'screen' );
same( array( $parts( $html )[1], substr_count( $html, 'class="lunara-desk-nominees"' ), substr_count( $html, 'class="lunara-desk-races"' ) ), array( array( 'Nominees', 'lunara-oscar-desk&part=nominees', true ), 1, 0 ), 'That part has its own place' );
$known = json_decode( substr( $data, strlen( 'window.LunaraOscarNominees = ' ), -1 ), true );
same( array( $known['state'], $known['path'], $known['import'] ), array( $empty, '/lunara-ledger/v1/nominees', array( 'url' => 'https://example.test/wp-admin/admin-ajax.php', 'action' => 'aat_import_bundled_data', 'nonce' => 'nonce of aat_admin_nonce' ) ), 'The script knows where it sends the list, and how it starts the import of the plugin' );
foreach ( array( 'Without the plugin' => $open, 'An editor who cannot change the database' => array( 'nominees' => $empty ) + $open, 'After the show' => array( 'opens' => -400 * DAY_IN_SECONDS ) + $boss + $open ) as $who => $facts ) {
	$html = ask_with( $facts, 'screen' )[0];
	same( array( substr_count( $html, 'class="lunara-desk-nominees"' ), substr_count( $html, 'class="lunara-desk-races"' ), strpos( $html, 'part=nominees' ) ), array( 0, 1, false ), $who . ' the address of that part opens the picks' );
}

echo "Oscar Desk: {$checks} checks passed.\n";
