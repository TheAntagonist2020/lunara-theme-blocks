<?php
/**
 * The CSS that a visitor's page loads (5.19.0).
 *
 * The shared stylesheets hold the rules of every page of the site. `node tests/tools/build-route-css.cjs` makes
 * a small set of files for each type of page: a rule goes only when the code of that page cannot print a name in
 * its selector. A page gets its small files only when all that it prints is known here. Every other page (a
 * preview, a layout from the Site Editor, a text with a block of the site) keeps the wide files of inc/setup.php.
 *
 * The same build writes a copy of each public stylesheet without comments and spaces: the same rules in the
 * same order.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The types of page that have their own CSS, and the templates of each one. The build reads this list: run it
 * after a change here.
 *
 * @return array<string,string[]> Type => templates of the theme. Those of `ledger` stand in the Oscars Ledger plugin.
 */
function lunara_css_page_types() {
	return array(
		'home'    => array( 'front-page.php' ),
		'review'  => array( 'single-review.php' ),
		'reviews' => array( 'archive-review.php', 'page-debrief.php' ),
		'journal' => array( 'single-journal.php', 'archive-journal.php', 'taxonomy-journal_section.php', 'taxonomy-journal_topic.php', 'taxonomy-journal_type.php' ),
		'oscars'  => array( 'page-oscars.php' ),
		'films'   => array( 'single-movie.php', 'archive-movie.php', 'single-person.php', 'archive-person.php', 'single-lunara_oscar_pick.php', 'archive-lunara_oscar_pick.php', 'taxonomy-oscar_pick_category.php' ),
		'pages'   => array( 'page.php', 'page-about.php', 'page-editorial-policy.php', 'search.php', '404.php', 'taxonomy-lunara_director.php' ),
		'ledger'  => array(
			'templates/entity-page.php', 'templates/hub-page.php', 'templates/ceremony-page.php', 'templates/live-page.php', 'templates/explorer-page.php',
			// From Oscars Ledger 2.18.0 (the list of ceremonies, the about page) and 2.19.0 (one race, all races).
			'templates/ceremonies-page.php', 'templates/about-page.php', 'templates/category-page.php', 'templates/races-page.php',
		),
	);
}

/**
 * The type of this page, or '' when it keeps the wide files.
 *
 * @return string
 */
function lunara_css_page_type() {
	static $known = array();
	$template = isset( $GLOBALS['template'] ) && is_string( $GLOBALS['template'] ) ? wp_normalize_path( $GLOBALS['template'] ) : '';
	if ( '' === $template || '' === lunara_css_route_bucket() ) {
		return '';
	}
	$key = $template . ' ' . get_queried_object_id();
	if ( ! isset( $known[ $key ] ) ) {
		$known[ $key ] = lunara_css_find_page_type( $template );
	}
	return $known[ $key ];
}

/**
 * @param string $template Path of the template that WordPress loads.
 * @return string
 */
function lunara_css_find_page_type( $template ) {
	$theme = wp_normalize_path( get_stylesheet_directory() ) . '/';
	$name  = 0 === strpos( $template, $theme ) ? substr( $template, strlen( $theme ) ) : basename( dirname( $template ) ) . '/' . basename( $template );
	$type  = '';
	foreach ( lunara_css_page_types() as $candidate => $templates ) {
		$type = in_array( $name, $templates, true ) ? $candidate : $type;
	}
	if ( '' === $type || ! is_file( $theme . 'assets/css/generated/page-' . $type . '-core.css' ) ) {
		return '';
	}
	// A page can come into the document of another page, or its header and footer come from the Site Editor.
	if ( ( function_exists( 'lunara_navigation_enabled' ) && lunara_navigation_enabled() )
		|| ( function_exists( 'lunara_site_editor_layout_decides' ) && lunara_site_editor_layout_decides() )
		|| ( isset( $GLOBALS['lunara_site_editor_parts'] ) && array_filter( (array) $GLOBALS['lunara_site_editor_parts'] ) )
		|| ( 'home' === $type && function_exists( 'lunara_home_canvas_is_active' ) && lunara_home_canvas_is_active() ) ) {
		return '';
	}
	return lunara_css_text_is_plain( lunara_css_page_text( $type ) ) ? $type : '';
}

/**
 * What an editor wrote for this page or set for it, without the blocks that belong to its type.
 *
 * @param string $type Type of the page.
 * @return string
 */
function lunara_css_page_text( $type ) {
	$post = is_singular() ? get_queried_object() : null;
	$text = $post instanceof WP_Post ? (string) $post->post_content : '';
	$own  = '';
	if ( $post instanceof WP_Post && function_exists( 'lunara_get_essay_module_rows' ) ) {
		$text .= ' ' . implode( ' ', array_map( static function ( $row ) { return implode( ' ', array_filter( (array) $row, 'is_string' ) ); }, (array) lunara_get_essay_module_rows( $post->ID ) ) );
	}

	if ( 'home' === $type && function_exists( 'lunara_home_section_block_map' ) ) {
		$own = implode( '|', array_map( 'preg_quote', lunara_home_section_block_map() ) );
		// The opener can be the shortcode of a setting (inc/cinematic-home.php).
		$text .= function_exists( 'lunara_home_plugin_hero_is_allowed' ) && lunara_home_plugin_hero_is_allowed() ? ' ' . lunara_home_plugin_hero_shortcode() : '';
	} elseif ( 'reviews' === $type || 'journal' === $type ) {
		// The blocks around an archive are the text of a layout (inc/page-canvas.php).
		$archive = 'reviews' === $type ? 'review' : 'journal';
		$layout  = is_post_type_archive( $archive ) && function_exists( 'lunara_archive_canvas_post' ) ? lunara_archive_canvas_post( $archive ) : null;
		$text    = $layout instanceof WP_Post ? (string) $layout->post_content : $text;
		$own     = 'lunara/(?:reviews|journal)-archive';
	} elseif ( 'oscars' === $type || 'ledger' === $type ) {
		// The words above an index of the Ledger are the text of a page.
		$reader = 'ledger' === $type && function_exists( 'lunara_oscars_reader' ) ? lunara_oscars_reader() : null;
		$hub    = $reader && method_exists( $reader, 'get_hub_page_post' ) ? $reader->get_hub_page_post( (string) get_query_var( 'aat_hub' ) ) : null;
		$text   = $hub instanceof WP_Post ? (string) $hub->post_content : $text;
		$text   = (string) preg_replace( '/\[(?:academy_awards|lunara_awards_tracker|lunara_oscar_ballot)[^\]]*\]/', '', $text );
		$own    = '(?:academy-awards|aat)/[\w-]+';
	}
	return '' === $own ? $text : (string) preg_replace( '#<!--\s+/?wp:(?:' . $own . ')\s[^>]*-->#', '', $text );
}

/**
 * Whether a text can print only what WordPress prints. A block, a shortcode or a class of the site in it can
 * need any rule of the wide files.
 *
 * @param string $text Text as the editor saved it.
 * @return bool
 */
function lunara_css_text_is_plain( $text ) {
	$of_the_site = '(?<![\w-])(?:lunara(?!film)|academy-awards|aat|lle)[-_/A-Z]';
	if ( 0 !== preg_match( '#<!--\s+wp:(?:block|pattern|template-part)\s#', $text )
		|| 0 !== preg_match( '#<!--[^>]*(?:' . $of_the_site . ')#', $text )
		|| 0 !== preg_match( '#\s(?:class|id)\s*=\s*(?:"[^"]*|\'[^\']*|)' . $of_the_site . '#', $text ) ) {
		return false;
	}
	preg_match_all( '/\[([A-Za-z][\w-]*)/', $text, $shortcodes );
	foreach ( array_diff( array_unique( $shortcodes[1] ), array( 'audio', 'caption', 'embed', 'gallery', 'playlist', 'video', 'wp_caption' ) ) as $name ) {
		if ( shortcode_exists( $name ) ) {
			return false;
		}
	}
	return true;
}

/**
 * A stylesheet of this page.
 *
 * @param string $part `core` has the reset and style.css, `shell` has the header and footer, `late` has the rules
 *                     that come after all others. `last` stands alone only where a page prints rules before it.
 * @return string Path in the theme, or '' when this page has no such file.
 */
function lunara_css_page_file( $part ) {
	$type = lunara_css_page_type();
	$file = 'assets/css/generated/page-' . $type . '-' . $part . '.css';
	return '' !== $type && is_file( get_stylesheet_directory() . '/' . $file ) ? $file : '';
}

/**
 * The small copy of a stylesheet of the theme.
 *
 * @param string $src Address of the stylesheet.
 * @return string Path of the copy, or '' when there is none, or when a developer asks for the sources.
 */
function lunara_css_small_copy( $src ) {
	$base = get_stylesheet_directory_uri() . '/assets/css/';
	if ( is_admin() || ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || 0 !== strpos( (string) $src, $base ) ) {
		return '';
	}
	$name = strtok( substr( $src, strlen( $base ) ), '?' );
	$copy = get_stylesheet_directory() . '/assets/css/generated/' . $name;
	return false !== $name && basename( $name ) === $name && is_file( $copy ) ? $copy : '';
}

/**
 * Send the small copy in place of the stylesheet, also when the Oscars Ledger asks for it.
 *
 * @param string $src Address of a stylesheet.
 * @return string
 */
function lunara_css_send_small_copy( $src ) {
	$copy = lunara_css_small_copy( $src );
	return '' === $copy ? $src : get_stylesheet_directory_uri() . '/assets/css/generated/' . basename( $copy ) . '?ver=' . filemtime( $copy );
}
add_filter( 'style_loader_src', 'lunara_css_send_small_copy' );

/** Up to this size in bytes a stylesheet stands in the page. A request for it holds the first paint longer than its text does. */
const LUNARA_CSS_VERY_SMALL = 6144;

/**
 * Let WordPress print a very small stylesheet in the page, at the same place in the order. GutenKit sends such a
 * file to every page, also without a block of it.
 */
function lunara_css_print_very_small_files() {
	if ( '' === lunara_css_route_bucket() ) {
		return;
	}
	$folders = array(
		get_stylesheet_directory_uri()         => get_stylesheet_directory(),
		plugins_url( 'gutenkit-blocks-addon' ) => WP_PLUGIN_DIR . '/gutenkit-blocks-addon',
	);
	$styles  = wp_styles();
	foreach ( $styles->queue as $handle ) {
		$src  = isset( $styles->registered[ $handle ] ) ? (string) $styles->registered[ $handle ]->src : '';
		$file = lunara_css_small_copy( $src );
		foreach ( $folders as $address => $folder ) {
			if ( '' === $file && 0 === strpos( $src, $address . '/' ) ) {
				$file = $folder . strtok( substr( $src, strlen( $address ) ), '?' );
			}
		}
		if ( '' !== $file && is_file( $file ) && filesize( $file ) <= LUNARA_CSS_VERY_SMALL ) {
			wp_style_add_data( $handle, 'path', $file );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_css_print_very_small_files', 1000 );

/**
 * The text of a very small stylesheet that the theme prints later than that (lunara_print_cacheable_stylesheet()).
 *
 * @param string $src Address of the stylesheet.
 * @return string '' when it stays a file. A file that names another file does: the address would not fit the page.
 */
function lunara_css_very_small_text( $src ) {
	$file = '' === lunara_css_route_bucket() ? '' : lunara_css_small_copy( $src );
	$text = '' !== $file && filesize( $file ) <= LUNARA_CSS_VERY_SMALL ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the theme.
	return false === stripos( $text, 'url(' ) ? $text : '';
}
