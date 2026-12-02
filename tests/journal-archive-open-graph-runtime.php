<?php
/**
 * A shared Journal archive link carries the archive's own address.
 *
 * Run: php tests/journal-archive-open-graph-runtime.php
 *
 * Measured on live 3.2.164: /journal/ printed og:url as the newest entry's
 * permalink. The parent theme's companion prints og:url from get_permalink()
 * with no post, which is the first post of the loop on an archive. The real
 * inc/journal-family.php is loaded here against a small hook registry that
 * keeps WordPress's shape (priority, then callbacks in order). A stand-in for
 * the companion's printer uses the same class name, method and priority.
 */
namespace Blocksy {
	class OpenGraphMetaData {
		public $fail = false;
		public function output_meta_tags() {
			if ( $this->fail ) {
				throw new \RuntimeException( 'printer failed' );
			}
			echo '<meta property="og:type" content="' . ( \is_singular() ? 'article' : 'object' ) . '">' . "\n";
			echo '<meta property="og:url" content="' . \get_permalink() . '">' . "\n";
		}
	}
}

namespace {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );

	$checks = 0;
	function og_check( $ok, $message ) {
		global $checks;
		++$checks;
		if ( ! $ok ) {
			fwrite( STDERR, 'FAIL: ' . $message . "\n" );
			exit( 1 );
		}
	}

	class WP_Term {
		public $slug     = 'trailer';
		public $taxonomy = 'journal_type';
	}
	class Og_Hook {
		public $callbacks = array();
	}

	$GLOBALS['wp_filter']  = array();
	$GLOBALS['og_request'] = array();

	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		global $wp_filter;
		if ( ! isset( $wp_filter[ $hook ] ) ) {
			$wp_filter[ $hook ] = new Og_Hook();
		}
		$id = is_string( $callback ) ? $callback : spl_object_hash( is_array( $callback ) ? $callback[0] : $callback ) . ( is_array( $callback ) ? $callback[1] : '' );
		$wp_filter[ $hook ]->callbacks[ $priority ][ $id ] = array( 'function' => $callback, 'accepted_args' => $accepted_args );
		ksort( $wp_filter[ $hook ]->callbacks );
		return true;
	}
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { return add_filter( $hook, $callback, $priority, $accepted_args ); }
	function remove_filter( $hook, $callback, $priority = 10 ) {
		global $wp_filter;
		$id = is_string( $callback ) ? $callback : spl_object_hash( is_array( $callback ) ? $callback[0] : $callback ) . ( is_array( $callback ) ? $callback[1] : '' );
		if ( ! isset( $wp_filter[ $hook ]->callbacks[ $priority ][ $id ] ) ) {
			return false;
		}
		unset( $wp_filter[ $hook ]->callbacks[ $priority ][ $id ] );
		if ( empty( $wp_filter[ $hook ]->callbacks[ $priority ] ) ) {
			unset( $wp_filter[ $hook ]->callbacks[ $priority ] );
		}
		return true;
	}
	function apply_filters( $hook, $value, ...$args ) {
		global $wp_filter;
		if ( empty( $wp_filter[ $hook ]->callbacks ) ) {
			return $value;
		}
		foreach ( array_keys( $wp_filter[ $hook ]->callbacks ) as $priority ) {
			// Read each priority when it is reached, as WordPress does.
			foreach ( isset( $wp_filter[ $hook ]->callbacks[ $priority ] ) ? $wp_filter[ $hook ]->callbacks[ $priority ] : array() as $registered ) {
				$value = call_user_func( $registered['function'], $value, ...$args );
			}
		}
		return $value;
	}
	function do_action( $hook ) {
		global $wp_filter;
		if ( empty( $wp_filter[ $hook ]->callbacks ) ) {
			return;
		}
		foreach ( array_keys( $wp_filter[ $hook ]->callbacks ) as $priority ) {
			foreach ( isset( $wp_filter[ $hook ]->callbacks[ $priority ] ) ? $wp_filter[ $hook ]->callbacks[ $priority ] : array() as $registered ) {
				call_user_func( $registered['function'] );
			}
		}
	}

	function absint( $value ) { return abs( (int) $value ); }
	function is_singular() { return 'single' === $GLOBALS['og_request']['kind']; }
	function is_post_type_archive( $type = '' ) { return 'archive' === $GLOBALS['og_request']['kind'] && $type === $GLOBALS['og_request']['type']; }
	function is_tax( $taxonomies = array() ) { return 'tax' === $GLOBALS['og_request']['kind'] && in_array( $GLOBALS['og_request']['taxonomy'], (array) $taxonomies, true ); }
	function get_queried_object() { return 'tax' === $GLOBALS['og_request']['kind'] ? new WP_Term() : null; }
	function get_query_var( $name ) { return 'paged' === $name ? $GLOBALS['og_request']['paged'] : ''; }
	function get_post_type_archive_link( $type ) { return 'https://lunarafilm.example/' . ( 'review' === $type ? 'reviews' : $type ) . '/'; }
	function get_term_link( $term ) { return 'https://lunarafilm.example/journal-type/' . $term->slug . '/'; }
	function get_pagenum_link( $page = 1, $escape = true ) { return 'https://lunarafilm.example' . $GLOBALS['og_request']['path'] . '?sort=date_asc'; }
	// The first post of the loop is the newest Journal entry. Its permalink is filtered like any custom post type link.
	function get_permalink() { return apply_filters( 'post_type_link', 'https://lunarafilm.example/journal/gremlins-3-slides-to-2028/' ); }

	require dirname( __DIR__ ) . '/inc/journal-family.php';
	$og_theme_hooks = $GLOBALS['wp_filter'];

	/**
	 * Print the head of one request.
	 *
	 * @param array $request Request description.
	 * @param bool  $printer Whether the companion printer is registered.
	 * @param bool  $fail    Whether the printer throws.
	 * @return string
	 */
	function og_head( array $request, $printer = true, $fail = false ) {
		global $og_theme_hooks;
		$GLOBALS['og_request'] = array_merge( array( 'kind' => 'archive', 'type' => 'journal', 'taxonomy' => '', 'paged' => 0, 'path' => '/journal/' ), $request );
		$GLOBALS['wp_filter']  = array();
		foreach ( $og_theme_hooks as $hook => $registered ) {
			$GLOBALS['wp_filter'][ $hook ] = clone $registered;
		}

		add_action( 'wp_head', static function () { echo "<title>Journal</title>\n"; }, 1 );
		if ( $printer ) {
			$companion       = new \Blocksy\OpenGraphMetaData();
			$companion->fail = $fail;
			add_action( 'wp_head', array( $companion, 'output_meta_tags' ), 1 );
		}
		add_action( 'wp_head', static function () { echo '<link rel="lunara-first-entry" href="' . get_permalink() . '">' . "\n"; }, 1 );
		add_action( 'wp_head', static function () { echo '<link rel="lunara-late" href="' . get_permalink() . '">' . "\n"; }, 10 );

		ob_start();
		try {
			do_action( 'wp_head' );
		} catch ( \RuntimeException $error ) {
			echo 'printer-error';
		}
		return ob_get_clean();
	}
	function og_url( $head ) {
		return preg_match( '#<meta property="og:url" content="([^"]*)">#', $head, $match ) ? $match[1] : '';
	}

	$entry = 'https://lunarafilm.example/journal/gremlins-3-slides-to-2028/';

	// The Journal archive.
	$head = og_head( array() );
	og_check( 'https://lunarafilm.example/journal/' === og_url( $head ), 'The Journal archive prints its own address as og:url, not the newest entry: ' . og_url( $head ) );
	og_check( false !== strpos( $head, '<meta property="og:type" content="object">' ), 'The printer still runs and prints its other tags.' );
	og_check( false !== strpos( $head, '<link rel="lunara-first-entry" href="' . $entry . '">' ) && false !== strpos( $head, '<link rel="lunara-late" href="' . $entry . '">' ), 'Every other permalink lookup in the head still gets the entry address.' );
	og_check( strpos( $head, '<title>' ) < strpos( $head, 'og:url' ) && strpos( $head, 'og:url' ) < strpos( $head, 'lunara-first-entry' ), 'The printer keeps its place in the head.' );
	og_check( $entry === get_permalink() && empty( $GLOBALS['wp_filter']['post_type_link']->callbacks ), 'After the head, entry permalinks are untouched and no filter is left behind.' );

	// Later pages and Journal taxonomy archives.
	og_check( 'https://lunarafilm.example/journal/page/3/' === og_url( og_head( array( 'paged' => 3, 'path' => '/journal/page/3/' ) ) ), 'A later archive page prints its own page address, without the query string.' );
	og_check( 'https://lunarafilm.example/journal-type/trailer/' === og_url( og_head( array( 'kind' => 'tax', 'taxonomy' => 'journal_type', 'path' => '/journal-type/trailer/' ) ) ), 'A Journal type archive prints the term address.' );

	// Requests the fix does not touch.
	og_check( $entry === og_url( og_head( array( 'kind' => 'single', 'path' => '/journal/gremlins-3-slides-to-2028/' ) ) ), 'A single entry keeps its own permalink as og:url.' );
	og_check( '' === lunara_journal_archive_open_graph_url(), 'A single entry is not a Journal archive.' );
	og_check( $entry === og_url( og_head( array( 'kind' => 'archive', 'type' => 'review', 'path' => '/reviews/' ) ) ), 'Another archive is left to the printer as before.' );

	// No printer, and a printer that fails.
	$head = og_head( array(), false );
	og_check( '' === og_url( $head ) && false !== strpos( $head, 'lunara-late' ), 'Without the companion printer the head prints as before.' );
	$head = og_head( array(), true, true );
	og_check( false !== strpos( $head, 'printer-error' ) && $entry === get_permalink() && empty( $GLOBALS['wp_filter']['post_type_link']->callbacks ), 'A printer that fails leaves no filter behind.' );

	echo 'Journal archive open graph address: ' . $checks . " checks passed.\n";
}
