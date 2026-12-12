<?php
/**
 * Template tags for the edition tests that render a real shell file.
 *
 * It adds the WordPress functions that header.php, footer.php and the edition
 * templates call. wp_head() and wp_footer() fire their actions and print the
 * queued stylesheets and scripts, so a test can read the result as HTML.
 *
 * A test for a new edition template adds the template tags that its template
 * calls to this file, and renders the template with edition_shell_render().
 *
 * This file is a helper. The test runner skips files that end in -fixture.php.
 */

declare( strict_types=1 );

require_once __DIR__ . '/edition-fixture.php';

$GLOBALS['edition_shell'] = array(
	'wp_head'       => 0,
	'wp_footer'     => 0,
	'body_classes'  => array( 'page', 'wp-custom-logo' ),
	'menu'          => array(),
	'title'         => 'Contact the desk',
	'content'       => '<p>Write to the editor.</p>',
	'posts'         => 1,
	'posts_left'    => 1,
	'archive'       => false,
	'archive_title' => '',
	'privacy_url'   => '',
	'lang'          => 'en-US',
	'loaded'        => array(),
);

function language_attributes() {
	echo 'lang="' . esc_attr( $GLOBALS['edition_shell']['lang'] ) . '"';
}

function bloginfo( $show = '' ) {
	echo esc_html( get_bloginfo( $show ) );
}

function get_bloginfo( $show = '' ) {
	return 'charset' === $show ? 'UTF-8' : 'Lunara Film';
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function esc_attr_e( $text, $domain = 'default' ) {
	echo esc_attr( $text );
}

function absint( $value ) {
	return abs( (int) $value );
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function home_url( $path = '' ) {
	return 'https://example.test' . $path;
}

function wp_date( $format ) {
	return gmdate( $format );
}

function get_privacy_policy_url() {
	return (string) $GLOBALS['edition_shell']['privacy_url'];
}

/** Print the queue the way WordPress prints it in the head. */
function edition_shell_print_styles(): void {
	do_action( 'wp_print_styles' );
	foreach ( wp_styles()->queue as $handle ) {
		if ( in_array( $handle, wp_styles()->done, true ) ) {
			continue;
		}
		wp_styles()->done[] = $handle;
		$src = isset( wp_styles()->registered[ $handle ] ) ? (string) wp_styles()->registered[ $handle ]->src : '';
		echo '<link rel="stylesheet" id="' . esc_attr( $handle ) . '-css" href="' . esc_attr( $src ) . '">' . "\n";
	}
}

function wp_head() {
	++$GLOBALS['edition_shell']['wp_head'];
	do_action( 'wp_enqueue_scripts' );
	edition_shell_print_styles();
	do_action( 'wp_head' );
	echo '<meta name="edition-test-wp-head" content="' . (int) $GLOBALS['edition_shell']['wp_head'] . '">' . "\n";
}

function wp_footer() {
	++$GLOBALS['edition_shell']['wp_footer'];
	do_action( 'wp_footer' );
	foreach ( wp_scripts()->queue as $handle ) {
		if ( ! empty( wp_scripts()->registered[ $handle ]->extra['data'] ) ) {
			echo '<script id="' . esc_attr( $handle ) . '-js-extra">' . wp_scripts()->registered[ $handle ]->extra['data'] . '</script>' . "\n";
		}
		echo '<script id="' . esc_attr( $handle ) . '-js" src="' . esc_attr( (string) wp_scripts()->registered[ $handle ]->src ) . '?ver=' . esc_attr( (string) wp_scripts()->registered[ $handle ]->ver ) . '"></script>' . "\n";
	}
	echo '<span data-edition-test="wp-footer"></span>' . "\n";
}

/** Core adds each call to the data of the registered script. Two calls print two lines. */
function wp_localize_script( $handle, $name, $data ) {
	if ( ! isset( wp_scripts()->registered[ $handle ] ) ) {
		return false;
	}
	$item     = wp_scripts()->registered[ $handle ];
	$line     = 'var ' . $name . ' = ' . json_encode( $data ) . ';';
	$existing = isset( $item->extra['data'] ) ? $item->extra['data'] . "\n" : '';
	$item->extra['data'] = $existing . $line;

	return true;
}

function body_class( $class = '' ) {
	echo 'class="' . esc_attr( implode( ' ', (array) apply_filters( 'body_class', $GLOBALS['edition_shell']['body_classes'] ) ) ) . '"';
}

function wp_body_open() {
	do_action( 'wp_body_open' );
}

/* ---- Menu data, as the classic header reads it --------------------------- */

function get_nav_menu_locations() {
	return $GLOBALS['edition_shell']['menu'] ? array( 'lunara-header' => 7 ) : array();
}

function has_nav_menu( $location ) {
	return 'lunara-header' === $location && (bool) $GLOBALS['edition_shell']['menu'];
}

function wp_get_nav_menu_items( $menu ) {
	$items = array();
	foreach ( $GLOBALS['edition_shell']['menu'] as $row ) {
		$items[] = (object) array(
			'title'            => $row[0],
			'url'              => $row[1],
			'menu_item_parent' => isset( $row[2] ) ? $row[2] : 0,
		);
	}

	return $items;
}

/* ---- The loop ------------------------------------------------------------ */

function have_posts() {
	return $GLOBALS['edition_shell']['posts_left'] > 0;
}

function the_post() {
	--$GLOBALS['edition_shell']['posts_left'];
}

function rewind_posts() {
	$GLOBALS['edition_shell']['posts_left'] = $GLOBALS['edition_shell']['posts'];
}

function wp_reset_query() {}

function is_archive() {
	return (bool) $GLOBALS['edition_shell']['archive'];
}

function get_the_archive_title() {
	return (string) $GLOBALS['edition_shell']['archive_title'];
}

/** The entry that the loop is on: 1 for the first. */
function edition_shell_entry_number(): int {
	return (int) $GLOBALS['edition_shell']['posts'] - (int) $GLOBALS['edition_shell']['posts_left'];
}

function the_permalink() {
	echo esc_attr( home_url( '/entry-' . edition_shell_entry_number() . '/' ) );
}

function the_excerpt() {
	echo '<p>Excerpt ' . edition_shell_entry_number() . '.</p>';
}

function the_posts_pagination() {
	echo '<nav class="edition-test-pagination" aria-label="Posts"></nav>';
}

function post_class( $class = '' ) {
	echo 'class="' . esc_attr( trim( $class . ' type-page' ) ) . '"';
}

function the_title() {
	echo esc_html( $GLOBALS['edition_shell']['title'] );
}

function the_content() {
	echo $GLOBALS['edition_shell']['content'];
}

/*
 * ---- header.php and footer.php, loaded as WordPress loads them ------------
 *
 * WordPress loads the root header.php and footer.php with require_once. Each
 * file runs one time in a request, and a second get_header() prints nothing.
 * One PHP process renders many requests here, so a list stands for
 * require_once. edition_shell_render() empties the list for each request.
 */

function load_template( $_template_file, $load_once = true, $args = array() ) {
	do_action( 'wp_before_load_template', $_template_file, $load_once, $args );

	$loaded = (string) realpath( (string) $_template_file );
	if ( ! $load_once || empty( $GLOBALS['edition_shell']['loaded'][ $loaded ] ) ) {
		$GLOBALS['edition_shell']['loaded'][ $loaded ] = true;
		require $_template_file;
	}

	do_action( 'wp_after_load_template', $_template_file, $load_once, $args );
}

function locate_template( $template_names, $load = false, $load_once = true, $args = array() ) {
	$located = '';
	foreach ( (array) $template_names as $template_name ) {
		if ( '' !== (string) $template_name && is_file( dirname( __DIR__ ) . '/' . $template_name ) ) {
			$located = dirname( __DIR__ ) . '/' . $template_name;
			break;
		}
	}
	if ( $load && '' !== $located ) {
		load_template( $located, $load_once, $args );
	}

	return $located;
}

function get_header( $name = null, $args = array() ) {
	do_action( 'get_header', $name, $args );
	locate_template( array( 'header.php' ), true, true, $args );
}

function get_footer( $name = null, $args = array() ) {
	do_action( 'get_footer', $name, $args );
	locate_template( array( 'footer.php' ), true, true, $args );
}

/* ---- A whole page --------------------------------------------------------- */

/** A plugin prints this first inside the body. It proves that wp_body_open() ran. */
function edition_shell_body_open_probe() {
	echo '<span data-edition-test="wp-body-open"></span>';
}

/**
 * Render one request of the real theme the way WordPress does, with the
 * switch on the given edition: the template filters run, and the result is
 * included.
 *
 * @param string $template A root template name of the theme, for example "page.php".
 * @param array  $state    Request state: "mods" (theme mods), "posts" (how many
 *                         entries the loop has), "singular", and every other
 *                         key of $GLOBALS['edition_test'].
 */
function edition_shell_render( string $theme, string $edition, string $template = 'page.php', array $state = array() ): string {
	edition_test_reset_state();
	$mods  = isset( $state['mods'] ) ? (array) $state['mods'] : array();
	$posts = isset( $state['posts'] ) ? (int) $state['posts'] : 1;
	unset( $state['mods'], $state['posts'] );
	foreach ( $state as $key => $value ) {
		$GLOBALS['edition_test'][ $key ] = $value;
	}
	$GLOBALS['edition_test']['mods']        = array_merge( array( 'lunara_edition' => $edition ), $mods );
	$GLOBALS['edition_shell']['wp_head']    = 0;
	$GLOBALS['edition_shell']['wp_footer']  = 0;
	$GLOBALS['edition_shell']['posts']      = $posts;
	$GLOBALS['edition_shell']['posts_left'] = $posts;
	$GLOBALS['edition_shell']['loaded']     = array();
	edition_test_seed_manifest_hooks();
	add_action( 'wp_body_open', 'edition_shell_body_open_probe', 1 );
	wp_enqueue_style( 'parent-main', get_template_directory_uri() . '/static/bundle/main.min.css' );

	$resolved = apply_filters( 'template_include', $theme . '/' . $template );
	ob_start();
	include $resolved;

	return (string) ob_get_clean();
}
