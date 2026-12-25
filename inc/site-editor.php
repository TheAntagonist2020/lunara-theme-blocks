<?php
/**
 * The Site Editor (Theme 5.1.0): Appearance > Editor changes the header, the
 * footer and the layout of every template by drag and drop.
 *
 * How it works. templates/*.html and parts/*.html describe the site as it is.
 * While nobody has changed one, visitors get the PHP template and the same HTML
 * as before. When a template is saved in the Site Editor, its PHP template still
 * renders, and the saved blocks decide which of its sections print, in what
 * order, and what stands between them. "Reset" in the Site Editor deletes the
 * saved copy, which brings the shipped layout back at once.
 *
 * WordPress sees a block theme in wp-admin and the REST API, where the Site
 * Editor lives. For visitors the theme stays a classic theme, so stylesheets
 * and scripts load in the same place and order as before.
 *
 * The Oscars pages share the header and footer. Their own layout takes no part.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_SITE_EDITOR_OPTION = 'lunara_site_editor_saved';

/* ------------------------------------------------------------ Block theme ---- */

/** @return bool Whether this request belongs to wp-admin or the REST API. */
function lunara_site_editor_is_admin_side() {
	if ( is_admin() || isset( $_GET['rest_route'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( (string) wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	return false !== strpos( $path . '/', '/' . rest_get_url_prefix() . '/' );
}

/**
 * WordPress calls a theme a block theme when templates/index.html exists. For
 * a visitor's request the file is reported as absent.
 *
 * @param string $path Resolved path.
 * @param string $file Requested file.
 * @return string
 */
function lunara_site_editor_hide_index( $path, $file ) {
	return 'templates/index.html' === ltrim( (string) $file, '/' ) ? $path . '.hidden' : $path;
}

if ( ! lunara_site_editor_is_admin_side() ) {
	add_filter( 'theme_file_path', 'lunara_site_editor_hide_index', 10, 2 );
	wp_get_theme()->cache_delete(); // A plugin may have asked before this file loaded.
	add_action(
		'after_setup_theme',
		static function () {
			remove_theme_support( 'block-templates' ); // lunara_site_editor_template() decides.
		},
		20
	);
}

/** A page opens on its own blocks, not inside the template that surrounds it. */
function lunara_site_editor_page_mode() {
	add_post_type_support( 'page', 'editor' );
}
add_action( 'init', 'lunara_site_editor_page_mode', 200 );

/* --------------------------------------------------------------- Templates ---- */

/**
 * The templates the theme ships and the sections each one is made of.
 *
 * `root` finds the element whose children are the sections; `sections` names a
 * class on each child. A template without `root` has one section, `content`:
 * everything the page prints. `required` always prints.
 *
 * @return array<string,array<string,mixed>>
 */
function lunara_site_editor_templates() {
	$content = array( 'content' => array( '', __( 'Page content', 'lunara-film' ) ) );
	$whole   = array(
		'sections' => $content,
		'required' => 'content',
	);

	return array(
		'single-review'   => array(
			'root'     => '<article\b[^>]*\blunara-review-single\b[^>]*>',
			'required' => 'body',
			'sections' => array(
				'hero'    => array( 'lunara-review-single-hero', __( 'Review: Title and credits', 'lunara-film' ) ),
				'still'   => array( 'lunara-review-single-still', __( 'Review: Film still', 'lunara-film' ) ),
				'body'    => array( 'lunara-review-single-body', __( 'Review: The criticism', 'lunara-film' ) ),
				'debrief' => array( 'lunara-review-part-debrief', __( 'Review: The Debrief', 'lunara-film' ) ), // The stage, or the older layout.
				'related' => array( 'lunara-review-related', __( 'Review: More reviews', 'lunara-film' ) ),
			),
		),
		'single-journal'  => array(
			'root'     => '<article\b[^>]*\blunara-journal-single\b[^>]*>',
			'required' => 'body',
			'sections' => array(
				'hero'     => array( 'lunara-journal-single-hero', __( 'Journal: Title and picture', 'lunara-film' ) ),
				'body'     => array( 'lunara-journal-single-body', __( 'Journal: The article', 'lunara-film' ) ),
				'adjacent' => array( 'lunara-journal-adjacent', __( 'Journal: Older and newer', 'lunara-film' ) ),
				'related'  => array( 'lunara-journal-single-related', __( 'Journal: More articles', 'lunara-film' ) ),
			),
		),
		'archive-review'  => array(
			'root'     => '<div\b[^>]*\blunara-review-archive-page\b[^>]*>',
			'required' => 'grid',
			'sections' => array(
				'hero'       => array( 'lunara-review-archive-hero', __( 'Reviews: Title and desk', 'lunara-film' ) ),
				'wall'       => array( 'lunara-review-wall', __( 'Reviews: The Wall', 'lunara-film' ) ),
				'utility'    => array( 'lunara-review-archive-utility', __( 'Reviews: Sort bar', 'lunara-film' ) ),
				'grid'       => array( 'lunara-review-archive-shell', __( 'Reviews: The reviews', 'lunara-film' ) ),
				'pagination' => array( 'lunara-archive-pagination', __( 'Reviews: Page numbers', 'lunara-film' ) ),
				'pairing'    => array( 'lunara-review-archive-slot-pairing-desk', __( 'Reviews: The Debrief', 'lunara-film' ) ),
			),
		),
		'archive-journal' => array(
			'root'     => '<div\b[^>]*\blunara-journal-archive-page\b[^>]*>',
			'required' => 'grid',
			'sections' => array(
				'hero'       => array( 'lunara-journal-archive-hero', __( 'Journal: Title and desk', 'lunara-film' ) ),
				'deskbar'    => array( 'lunara-journal-archive-deskbar', __( 'Journal: Desk facts', 'lunara-film' ) ),
				'toolbar'    => array( 'lunara-journal-archive-toolbar', __( 'Journal: Sort bar', 'lunara-film' ) ),
				'grid'       => array( 'lunara-journal-archive-grid', __( 'Journal: The articles', 'lunara-film' ) ),
				'retention'  => array( 'lunara-journal-archive-retention', __( 'Journal: Keep reading', 'lunara-film' ) ),
				'pagination' => array( 'lunara-archive-pagination', __( 'Journal: Page numbers', 'lunara-film' ) ),
			),
		),
		'front-page'      => $whole,
		'page'            => $whole,
		'single'          => $whole,
		'single-movie'    => $whole,
		'single-person'   => $whole,
		'archive-movie'   => $whole,
		'archive-person'  => $whole,
		'single-lunara_oscar_pick'     => $whole,
		'archive-lunara_oscar_pick'    => $whole,
		'taxonomy-oscar_pick_category' => $whole,
		'archive'         => $whole,
		'search'          => $whole,
		'404'             => $whole,
		'index'           => $whole,
	);
}

/** The header and footer pieces: class on the piece => block. */
function lunara_site_editor_pieces() {
	return array(
		'header' => array(
			'root'     => '<div class="lunara-header-inner">',
			'required' => 'actions',
			'sections' => array(
				'brand'   => 'lunara-header-brand',
				'nav'     => 'lunara-header-nav',
				'actions' => 'lunara-header-actions',
			),
		),
		'footer' => array(
			'root'     => '<div class="lunara-footer-inner">',
			'required' => '',
			'sections' => array(
				'brand' => 'lunara-footer-brand',
				'nav'   => 'lunara-footer-nav-grid',
				'legal' => 'lunara-footer-utility',
			),
		),
	);
}

/** Names for the Site Editor's template list. */
function lunara_site_editor_template_names( $types ) {
	$names = array(
		'single-review'   => array( __( 'Review', 'lunara-film' ), __( 'One review: its title, still, criticism and Debrief.', 'lunara-film' ) ),
		'single-journal'  => array( __( 'Journal article', 'lunara-film' ), __( 'One Journal article.', 'lunara-film' ) ),
		'single-movie'    => array( __( 'Film dossier', 'lunara-film' ), __( 'One film in the Film Index.', 'lunara-film' ) ),
		'single-person'   => array( __( 'Talent page', 'lunara-film' ), __( 'One person in Talent.', 'lunara-film' ) ),
		'archive-review'  => array( __( 'Reviews page', 'lunara-film' ), __( 'The list of all reviews.', 'lunara-film' ) ),
		'archive-journal' => array( __( 'Journal page', 'lunara-film' ), __( 'The list of all Journal articles.', 'lunara-film' ) ),
		'archive-movie'   => array( __( 'Film Index', 'lunara-film' ), __( 'The list of all films.', 'lunara-film' ) ),
		'archive-person'  => array( __( 'Talent list', 'lunara-film' ), __( 'The list of all people.', 'lunara-film' ) ),
		'single-lunara_oscar_pick'     => array( __( 'Oscar prediction', 'lunara-film' ), __( 'One Oscar prediction, with its picture over the whole screen.', 'lunara-film' ) ),
		'archive-lunara_oscar_pick'    => array( __( 'Oscar predictions', 'lunara-film' ), __( 'The wall of all Oscar predictions.', 'lunara-film' ) ),
		'taxonomy-oscar_pick_category' => array( __( 'Oscar predictions of a race', 'lunara-film' ), __( 'The same wall for one race.', 'lunara-film' ) ),
	);
	foreach ( $names as $slug => $name ) {
		$types[ $slug ] = array(
			'title'       => $name[0],
			'description' => $name[1],
		);
	}
	return $types;
}
add_filter( 'default_template_types', 'lunara_site_editor_template_names' );

/* ------------------------------------------------------------ Saved copies ---- */

/**
 * The templates and parts that were changed in the Site Editor. The list lives
 * in one autoloaded option, so an unchanged site pays nothing for it.
 *
 * @return array<string,int> 'wp_template:slug' or 'wp_template_part:slug' => post ID.
 */
function lunara_site_editor_saved() {
	$saved = get_option( LUNARA_SITE_EDITOR_OPTION );
	if ( is_array( $saved ) && isset( $saved['theme'] ) && get_stylesheet() === $saved['theme'] ) {
		return $saved['posts'];
	}

	$posts = array();
	foreach ( array( 'wp_template', 'wp_template_part' ) as $type ) {
		if ( ! post_type_exists( $type ) ) {
			return array();
		}
		$query = new WP_Query(
			array(
				'post_type'              => $type,
				'post_status'            => 'publish',
				'posts_per_page'         => 100,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- once per save.
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => get_stylesheet(),
					),
				),
			)
		);
		foreach ( $query->posts as $post ) {
			$posts[ $type . ':' . $post->post_name ] = (int) $post->ID;
		}
	}
	update_option(
		LUNARA_SITE_EDITOR_OPTION,
		array(
			'theme' => get_stylesheet(),
			'posts' => $posts,
		),
		true
	);
	return $posts;
}

/** Forget the list when a template or part is saved, reset or trashed. */
function lunara_site_editor_forget_saved( $post_id, $post = null ) {
	$type = $post instanceof WP_Post ? $post->post_type : get_post_type( $post_id );
	if ( in_array( $type, array( 'wp_template', 'wp_template_part' ), true ) ) {
		delete_option( LUNARA_SITE_EDITOR_OPTION );
	}
}
add_action( 'wp_after_insert_post', 'lunara_site_editor_forget_saved', 10, 2 );
add_action( 'deleted_post', 'lunara_site_editor_forget_saved', 10, 2 );
add_action( 'trashed_post', 'lunara_site_editor_forget_saved' );

/**
 * The saved blocks of a template or part.
 *
 * @param string $type wp_template or wp_template_part.
 * @param string $slug Slug.
 * @return string|null Null when nobody changed it.
 */
function lunara_site_editor_saved_content( $type, $slug ) {
	$saved = lunara_site_editor_saved();
	$key   = $type . ':' . $slug;
	$post  = isset( $saved[ $key ] ) ? get_post( $saved[ $key ] ) : null;
	return $post instanceof WP_Post && 'publish' === $post->post_status ? (string) $post->post_content : null;
}

/** @return bool Whether the request asks for the shipped layout: the Site Editor reads its sections from there. */
function lunara_site_editor_wants_shipped() {
	return isset( $_GET['lunara-layout'] ) && 'shipped' === $_GET['lunara-layout']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only view.
}

/**
 * The Customizer switch of a section, for the sections that have one.
 *
 * @return array<string,array<string,string>> Template slug => section => theme mod.
 */
function lunara_site_editor_switches() {
	return array(
		'archive-review'  => array(
			'hero'       => 'lunara_reviews_archive_show_hero',
			'pagination' => 'lunara_reviews_archive_show_pagination',
			'pairing'    => 'lunara_reviews_archive_show_pairing_desk',
		),
		'archive-journal' => array(
			'hero'       => 'lunara_journal_archive_show_hero',
			'deskbar'    => 'lunara_journal_archive_show_deskbar',
			'toolbar'    => 'lunara_journal_archive_show_toolbar',
			'retention'  => 'lunara_journal_archive_show_retention',
			'pagination' => 'lunara_journal_archive_show_pagination',
		),
	);
}

/**
 * Whether the blocks alone decide which sections print. Then the Customizer
 * switches have no say: a section is there because its block is there. The
 * shipped view answers the same, so the editor can show a section that a
 * switch hides from visitors.
 *
 * @return bool
 */
function lunara_site_editor_layout_decides() {
	return isset( $GLOBALS['lunara_site_editor_page'] ) || lunara_site_editor_wants_shipped();
}

/**
 * A template that nobody changed opens in the editor as visitors see it: a
 * section that a switch hides has no block. It can be added from the inserter.
 *
 * @param WP_Block_Template|null $template Template.
 * @return WP_Block_Template|null
 */
function lunara_site_editor_without_hidden( $template ) {
	$switches = $template instanceof WP_Block_Template && 'theme' === $template->source && 'wp_template' === $template->type ? lunara_site_editor_switches() : array();
	foreach ( isset( $switches[ $template->slug ?? '' ] ) ? $switches[ $template->slug ] : array() as $section => $mod ) {
		if ( ! get_theme_mod( $mod, true ) ) {
			$template->content = preg_replace( '~<!-- wp:lunara/template-section \{"section":"' . $section . '"[^>]*/-->\s*~', '', $template->content );
		}
	}
	return $template;
}
add_filter( 'get_block_file_template', 'lunara_site_editor_without_hidden' );
add_filter(
	'get_block_templates',
	static function ( $templates ) {
		return array_map( 'lunara_site_editor_without_hidden', $templates );
	}
);

const LUNARA_SITE_EDITOR_KNOWN = '_lunara_known_sections';

/**
 * Remember which sections the theme had when a template was saved. A section
 * that a later release adds is then new, not deleted.
 *
 * @param int     $post_id Template post.
 * @param WP_Post $post    Template post.
 */
function lunara_site_editor_remember_sections( $post_id, $post ) {
	$templates = lunara_site_editor_templates();
	if ( 'wp_template' === $post->post_type && isset( $templates[ $post->post_name ]['root'] ) ) {
		update_post_meta( $post_id, LUNARA_SITE_EDITOR_KNOWN, array_keys( $templates[ $post->post_name ]['sections'] ) );
	}
}
add_action( 'wp_after_insert_post', 'lunara_site_editor_remember_sections', 11, 2 );

/**
 * Give each new section its shipped place: after the section that stands
 * before it in the theme, or first.
 *
 * @param string   $body  Saved blocks, with a mark for each section.
 * @param string[] $names Sections of the template, in the shipped order.
 * @param mixed    $known Sections the theme had when the template was saved.
 * @return string
 */
function lunara_site_editor_add_new_sections( $body, $names, $known ) {
	if ( ! is_array( $known ) || ! $known ) {
		return $body;
	}
	foreach ( $names as $i => $name ) {
		$mark = lunara_site_editor_mark( $name );
		if ( in_array( $name, $known, true ) || false !== strpos( $body, $mark ) ) {
			continue;
		}
		$at = 0;
		for ( $before = $i - 1; $before >= 0; $before-- ) {
			$found = strpos( $body, lunara_site_editor_mark( $names[ $before ] ) );
			if ( false !== $found ) {
				$at = $found + strlen( lunara_site_editor_mark( $names[ $before ] ) );
				break;
			}
		}
		$body = substr_replace( $body, $mark, $at, 0 );
	}
	return $body;
}

/* ------------------------------------------------------------- Which template ---- */

/** Record the names WordPress looks for; the last list belongs to the page. */
function lunara_site_editor_record_hierarchy( $templates ) {
	$GLOBALS['lunara_site_editor_hierarchy'] = (array) $templates;
	return $templates;
}
foreach ( array( '404', 'search', 'frontpage', 'home', 'privacypolicy', 'archive', 'taxonomy', 'attachment', 'single', 'page', 'singular', 'category', 'tag', 'author', 'date', 'index' ) as $lunara_type ) {
	add_filter( $lunara_type . '_template_hierarchy', 'lunara_site_editor_record_hierarchy', 99 );
}
unset( $lunara_type );

/**
 * The template that lays out this request.
 *
 * @param string $php Path of the PHP template WordPress chose.
 * @return array{0:string,1:string|null} The shipped template's slug ('' when the
 *         Site Editor has no say) and the saved blocks (null when unchanged).
 */
function lunara_site_editor_resolve( $php ) {
	$dir       = wp_normalize_path( get_stylesheet_directory() ) . '/';
	$php       = wp_normalize_path( (string) $php );
	$hierarchy = isset( $GLOBALS['lunara_site_editor_hierarchy'] ) ? $GLOBALS['lunara_site_editor_hierarchy'] : array();
	// A plugin's own template, and the Oscars pages, keep their layout.
	if ( 0 !== strpos( $php, $dir ) || ! in_array( substr( $php, strlen( $dir ) ), $hierarchy, true ) ) {
		return array( '', null );
	}
	if ( is_page() && ! is_front_page() && '' === lunara_page_canvas_kind( get_queried_object_id() ) ) {
		return array( '', null );
	}

	$shipped = lunara_site_editor_templates();
	$content = null;
	foreach ( $hierarchy as $name ) {
		$slug    = preg_replace( '~\.php$~', '', (string) $name );
		$content = null === $content ? lunara_site_editor_saved_content( 'wp_template', $slug ) : $content;
		if ( isset( $shipped[ $slug ] ) ) {
			return array( $slug, $content );
		}
	}
	return array( '', null );
}

/**
 * Choose the page: the PHP template alone, or the PHP template arranged by the
 * saved blocks.
 *
 * @param string $php Template path.
 * @return string
 */
function lunara_site_editor_template( $php ) {
	if ( is_embed() || lunara_site_editor_wants_shipped() ) {
		return $php;
	}

	list( $slug, $content ) = lunara_site_editor_resolve( $php );
	if ( '' !== $slug ) {
		$GLOBALS['lunara_site_editor_slug'] = $slug;
	}

	$parts = array(
		'header' => 'header',
		'footer' => 'footer',
	);
	if ( null !== $content && '' !== trim( $content ) ) {
		$blocks = parse_blocks( $content );
		$parts  = lunara_site_editor_template_parts( $blocks );
		// The blocks render before the page's head, so their styles are in it.
		$GLOBALS['lunara_site_editor_page'] = array(
			'php'      => $php,
			'slug'     => $slug,
			'known'    => get_post_meta( lunara_site_editor_saved()[ 'wp_template:' . $slug ] ?? 0, LUNARA_SITE_EDITOR_KNOWN, true ),
			'sections' => lunara_page_canvas_sections( serialize_blocks( lunara_site_editor_without_parts( $blocks ) ) ),
		);
		$php = get_theme_file_path( 'inc/site-editor-page.php' );
	}
	foreach ( $parts as $area => $part ) {
		$GLOBALS['lunara_site_editor_parts'][ $area ] = '' === $part ? '' : lunara_site_editor_render_part( $area, $part );
	}
	return $php;
}
add_filter( 'template_include', 'lunara_site_editor_template', 1000 );

/**
 * The header and the footer a template names. '' means the template has none.
 *
 * @param array[] $blocks Top-level blocks.
 * @return array{header:string,footer:string}
 */
function lunara_site_editor_template_parts( $blocks ) {
	$parts = array(
		'header' => '',
		'footer' => '',
	);
	foreach ( $blocks as $block ) {
		$area = lunara_site_editor_part_area( $block );
		if ( isset( $parts[ $area ] ) && '' === $parts[ $area ] ) {
			$parts[ $area ] = (string) $block['attrs']['slug'];
		}
	}
	return $parts;
}

/** The area of a template-part block: header, footer or ''. */
function lunara_site_editor_part_area( $block ) {
	if ( 'core/template-part' !== $block['blockName'] || empty( $block['attrs']['slug'] ) ) {
		return '';
	}
	$slug = (string) $block['attrs']['slug'];
	$area = (string) ( $block['attrs']['area'] ?? $block['attrs']['tagName'] ?? '' );
	foreach ( array( 'header', 'footer' ) as $name ) {
		if ( $name === $area || 0 === strpos( $slug, $name ) ) {
			return $name;
		}
	}
	return '';
}

/** Header and footer print in their own place, outside the page's content. */
function lunara_site_editor_without_parts( $blocks ) {
	return array_values(
		array_filter(
			$blocks,
			static function ( $block ) {
				return '' === lunara_site_editor_part_area( $block );
			}
		)
	);
}

/** The styles for blocks between the sections, and for a header in a new order. */
function lunara_site_editor_styles() {
	$parts = isset( $GLOBALS['lunara_site_editor_parts'] ) ? array_filter( $GLOBALS['lunara_site_editor_parts'] ) : array();
	if ( $parts || isset( $GLOBALS['lunara_site_editor_page'] ) ) {
		lunara_page_canvas_enqueue_stylesheet();
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_site_editor_styles', 116 );

/** The admin bar opens the template of the page on screen. */
function lunara_site_editor_admin_bar( $bar ) {
	if ( is_admin() || empty( $GLOBALS['lunara_site_editor_slug'] ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'lunara-edit-layout',
			'title' => __( 'Edit layout', 'lunara-film' ),
			'href'  => add_query_arg(
				array(
					'p'      => rawurlencode( '/wp_template/' . get_stylesheet() . '//' . $GLOBALS['lunara_site_editor_slug'] ),
					'canvas' => 'edit',
				),
				admin_url( 'site-editor.php' )
			),
		)
	);
}
add_action( 'admin_bar_menu', 'lunara_site_editor_admin_bar', 81 );

/* --------------------------------------------------------------- The page ---- */

/** The mark a section block leaves until the PHP template has rendered. */
function lunara_site_editor_mark( $section ) {
	return '<!--lunara-section:' . sanitize_key( $section ) . '-->';
}

/**
 * Arrange a page: the PHP template's HTML, with its sections where the saved
 * blocks put them.
 *
 * @param string  $html     The page the PHP template printed.
 * @param string  $slug     Template slug.
 * @param array[] $sections lunara_page_canvas_sections() of the saved blocks.
 * @param mixed   $known    Sections the theme had when the blocks were saved.
 * @return string The arranged page, or $html unchanged when its sections can not be found.
 */
function lunara_site_editor_arrange( $html, $slug, $sections, $known = null ) {
	$templates = lunara_site_editor_templates();
	$spec      = $templates[ $slug ];
	$slices    = lunara_html_children( $html, isset( $spec['root'] ) ? $spec['root'] : '<main\b[^>]*\sid="main"[^>]*>' );
	if ( null === $slices ) {
		return $html;
	}

	$parts = isset( $spec['root'] )
		? lunara_html_sections( $slices['children'], array_map( 'current', $spec['sections'] ) )
		: array( 'content' => implode( '', $slices['children'] ) );
	if ( ! isset( $parts[ $spec['required'] ] ) ) {
		return $html;
	}

	$body = implode( '', array_column( $sections, 'html' ) );
	if ( false === strpos( $body, lunara_site_editor_mark( $spec['required'] ) ) ) {
		$body .= lunara_site_editor_mark( $spec['required'] );
	}
	$body = lunara_site_editor_add_new_sections( $body, array_keys( $spec['sections'] ), $known );
	foreach ( array_keys( $spec['sections'] ) as $name ) {
		$mark = lunara_site_editor_mark( $name );
		$at   = strpos( $body, $mark );
		if ( false !== $at ) {
			// One section prints once.
			$body = substr( $body, 0, $at ) . ( isset( $parts[ $name ] ) ? $parts[ $name ] : '' ) . str_replace( $mark, '', substr( $body, $at + strlen( $mark ) ) );
		}
	}
	return $slices['before'] . $slices['open'] . $body . $slices['close'] . $slices['after'];
}

/* -------------------------------------------------------- Header and footer ---- */

/**
 * What the Site Editor says about the header or footer of this page.
 *
 * @param string $area header or footer.
 * @return string|null HTML, '' for none, or null to print the theme's own.
 */
function lunara_site_editor_part( $area ) {
	return isset( $GLOBALS['lunara_site_editor_parts'][ $area ] ) ? $GLOBALS['lunara_site_editor_parts'][ $area ] : null;
}

/**
 * Render a saved header or footer.
 *
 * @param string $area header or footer.
 * @param string $slug Template part slug.
 * @return string|null Null when nobody changed it.
 */
function lunara_site_editor_render_part( $area, $slug ) {
	$content = lunara_site_editor_saved_content( 'wp_template_part', $slug );
	if ( null === $content || '' === trim( $content ) ) {
		return null;
	}
	if ( 'header' === $area ) {
		$GLOBALS['lunara_site_editor_header_links'] = lunara_site_editor_links( parse_blocks( $content ), 'lunara/header-nav' );
	}
	$html = '';
	foreach ( lunara_page_canvas_sections( $content ) as $section ) {
		$html .= $section['html'];
	}
	return $html;
}

/**
 * The links inside a navigation block.
 *
 * @param array[] $blocks Parsed blocks.
 * @param string  $name   lunara/header-nav or lunara/footer-nav.
 * @return array[] array( 'label', 'url' ) per link. Empty when the block holds none.
 */
function lunara_site_editor_links( $blocks, $name ) {
	foreach ( $blocks as $block ) {
		if ( $name === $block['blockName'] ) {
			$links = array();
			foreach ( $block['innerBlocks'] as $link ) {
				if ( 'lunara/nav-link' === $link['blockName'] && ! empty( $link['attrs']['label'] ) && ! empty( $link['attrs']['url'] ) ) {
					$links[] = array(
						'label' => (string) $link['attrs']['label'],
						'url'   => (string) $link['attrs']['url'],
					);
				}
			}
			return $links;
		}
		$links = empty( $block['innerBlocks'] ) ? array() : lunara_site_editor_links( $block['innerBlocks'], $name );
		if ( $links ) {
			return $links;
		}
	}
	return array();
}

/** @return array[] The header links set in the Site Editor; the phone menu shows the same ones. */
function lunara_site_editor_header_links() {
	return isset( $GLOBALS['lunara_site_editor_header_links'] ) ? $GLOBALS['lunara_site_editor_header_links'] : array();
}

/**
 * The theme's own header or footer, split into its pieces.
 *
 * @param string $area header or footer.
 * @return array|null lunara_html_children() plus 'pieces'.
 */
function lunara_site_editor_shell( $area ) {
	$specs = lunara_site_editor_pieces();
	$parts = isset( $GLOBALS['lunara_site_editor_parts'] ) ? $GLOBALS['lunara_site_editor_parts'] : array();
	unset( $GLOBALS['lunara_site_editor_parts'] ); // The theme's own, not the saved one.
	ob_start();
	if ( 'header' === $area ) {
		lunara_render_header_command();
	} else {
		lunara_render_custom_footer();
	}
	$html = (string) ob_get_clean();
	$GLOBALS['lunara_site_editor_parts'] = $parts;

	$slices = lunara_html_children( $html, $specs[ $area ]['root'] );
	if ( null !== $slices ) {
		$slices['pieces'] = lunara_html_sections( $slices['children'], $specs[ $area ]['sections'] );
	}
	return $slices;
}

/** The header or footer frame around its blocks. */
function lunara_site_editor_render_shell( $area, $content ) {
	$specs  = lunara_site_editor_pieces();
	$slices = lunara_site_editor_shell( $area );
	if ( null === $slices ) {
		return '';
	}
	$required = $specs[ $area ]['required'];
	if ( '' !== $required && false === strpos( $content, $specs[ $area ]['sections'][ $required ] ) && isset( $slices['pieces'][ $required ] ) ) {
		$content .= $slices['pieces'][ $required ]; // A phone has no other menu.
	}
	return str_replace( 'class="lunara-' . $area, 'class="is-arranged lunara-' . $area, $slices['before'] )
		. $slices['open'] . $content . $slices['close'] . $slices['after'];
}

/**
 * One piece of the header or footer, with the settings of its block.
 *
 * @param string $area  header or footer.
 * @param string $piece Piece name.
 * @param array  $mods  Theme settings the block replaces, for this piece only.
 * @return string
 */
function lunara_site_editor_render_piece( $area, $piece, $mods = array() ) {
	$undo = array();
	foreach ( $mods as $mod => $value ) {
		$filter = static function () use ( $value ) {
			return $value;
		};
		add_filter( 'theme_mod_' . $mod, $filter, 999 );
		$undo[ $mod ] = $filter;
	}
	$slices = lunara_site_editor_shell( $area );
	foreach ( $undo as $mod => $filter ) {
		remove_filter( 'theme_mod_' . $mod, $filter, 999 );
	}
	return isset( $slices['pieces'][ $piece ] ) ? $slices['pieces'][ $piece ] : '';
}

/* ------------------------------------------------------------------ Blocks ---- */

/** The Site Editor blocks. */
function lunara_site_editor_register_blocks() {
	$asset = lunara_resolve_theme_asset( 'assets/js/lunara-site-editor.js' );
	if ( ! empty( $asset['path'] ) ) {
		wp_register_script(
			'lunara-site-editor',
			$asset['uri'],
			array( 'lunara-page-blocks', 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-dom-ready', 'wp-element', 'wp-i18n' ),
			lunara_theme_asset_version( $asset['path'] ),
			true
		);
	}

	$text = array(
		'type'    => 'string',
		'default' => '',
	);
	$on   = array(
		'type'    => 'boolean',
		'default' => true,
	);

	$blocks = array(
		'lunara/template-section' => array(
			__( 'Page section', 'lunara-film' ),
			array( 'section' => array( 'type' => 'string', 'default' => 'content' ) ),
			static function ( $attrs ) {
				return lunara_site_editor_mark( $attrs['section'] );
			},
		),
		'lunara/site-header'      => array(
			__( 'Site header', 'lunara-film' ),
			array(),
			static function ( $attrs, $content ) {
				return lunara_site_editor_render_shell( 'header', (string) $content );
			},
		),
		'lunara/header-brand'     => array(
			__( 'Header: Logo', 'lunara-film' ),
			array(
				'logoId'  => array( 'type' => 'integer', 'default' => 0 ),
				'logoUrl' => $text,
			),
			static function ( $attrs ) {
				$mods = $attrs['logoId'] > 0 ? array(
					'custom_logo'             => (int) $attrs['logoId'],
					'lunara_header_logo_mode' => 'uploaded',
				) : array();
				return lunara_site_editor_render_piece( 'header', 'brand', $mods );
			},
		),
		'lunara/header-nav'       => array(
			__( 'Header: Links', 'lunara-film' ),
			array(),
			static function () {
				return lunara_site_editor_render_piece( 'header', 'nav' );
			},
		),
		'lunara/header-actions'   => array(
			__( 'Header: Search and menu', 'lunara-film' ),
			array( 'search' => $on ),
			static function ( $attrs ) {
				$html = lunara_site_editor_render_piece( 'header', 'actions' );
				return $attrs['search'] ? $html : preg_replace( '~<a class="lunara-header-search".*?</a>~s', '', $html );
			},
		),
		'lunara/site-footer'      => array(
			__( 'Site footer', 'lunara-film' ),
			array(),
			static function ( $attrs, $content ) {
				return lunara_site_editor_render_shell( 'footer', (string) $content );
			},
		),
		'lunara/footer-brand'     => array(
			__( 'Footer: Logo and tagline', 'lunara-film' ),
			array( 'tagline' => $text ),
			static function ( $attrs ) {
				$spec = lunara_site_studio_footer_spec();
				$mods = array( $spec['brand']['show_logo']['mod'] => true );
				if ( '' !== $attrs['tagline'] ) {
					$mods[ $spec['brand']['tagline']['mod'] ] = $attrs['tagline'];
				}
				return lunara_site_editor_render_piece( 'footer', 'brand', $mods );
			},
		),
		'lunara/footer-nav'       => array(
			__( 'Footer: Links', 'lunara-film' ),
			array(),
			static function ( $attrs, $content, $block ) {
				$links = lunara_site_editor_links( array( $block->parsed_block ), 'lunara/footer-nav' );
				if ( ! $links ) {
					return lunara_site_editor_render_piece( 'footer', 'nav' );
				}
				ob_start();
				lunara_render_footer_link_list( $links );
				return '<nav class="lunara-footer-nav-grid" aria-label="' . esc_attr__( 'Footer navigation', 'lunara-film' ) . '">' . ob_get_clean() . '</nav>';
			},
		),
		'lunara/footer-legal'     => array(
			__( 'Footer: Copyright', 'lunara-film' ),
			array( 'name' => $text ),
			static function ( $attrs ) {
				$spec = lunara_site_studio_footer_spec();
				return lunara_site_editor_render_piece( 'footer', 'legal', '' !== $attrs['name'] ? array( $spec['copyright']['name']['mod'] => $attrs['name'] ) : array() );
			},
		),
		'lunara/nav-link'         => array(
			__( 'Link', 'lunara-film' ),
			array(
				'label' => $text,
				'url'   => $text,
			),
			'__return_empty_string',
		),
	);

	foreach ( $blocks as $name => $block ) {
		register_block_type(
			$name,
			array(
				'api_version'     => 3,
				'title'           => $block[0],
				'category'        => 'lunara',
				'attributes'      => $block[1],
				'editor_script'   => 'lunara-site-editor',
				'supports'        => array( 'html' => false, 'reusable' => false ),
				'render_callback' => $block[2],
			)
		);
	}
}
add_action( 'init', 'lunara_site_editor_register_blocks', 103 );

/* ------------------------------------------------------------------ Editor ---- */

/** The page a template shows in the Site Editor. */
function lunara_site_editor_sample_url( $slug ) {
	$slug  = (string) $slug; // PHP turns the array key '404' into a number.
	$parts = explode( '-', $slug, 2 );
	$type  = isset( $parts[1] ) ? $parts[1] : 'post';
	$url   = '';
	if ( 'single' === $parts[0] || 'page' === $slug ) {
		$posts = get_posts(
			array(
				'post_type'   => 'page' === $slug ? 'page' : $type,
				'post_status' => 'publish',
				'numberposts' => 10,
				'fields'      => 'ids',
			)
		);
		$archives = array( get_post_type_archive_link( 'review' ), get_post_type_archive_link( 'journal' ) );
		foreach ( $posts as $id ) {
			// An archive answers at the address of the Pages named Reviews and Journal.
			$link = (string) get_permalink( $id );
			if ( 'page' !== $slug || ( 'page' === lunara_page_canvas_kind( $id ) && ! in_array( $link, $archives, true ) ) ) {
				$url = $link;
				break;
			}
		}
	} elseif ( 'archive' === $parts[0] && isset( $parts[1] ) ) {
		$url = (string) get_post_type_archive_link( $type );
	} elseif ( 'taxonomy' === $parts[0] && isset( $parts[1] ) ) {
		$terms = get_terms( array( 'taxonomy' => $type, 'number' => 1 ) );
		$link  = is_array( $terms ) && $terms ? get_term_link( reset( $terms ) ) : '';
		$url   = is_string( $link ) ? $link : '';
	} elseif ( 'search' === $slug ) {
		$url = add_query_arg( 's', 'film', home_url( '/' ) );
	} elseif ( '404' === $slug ) {
		$url = home_url( '/not-found-preview/' );
	}
	return add_query_arg( 'lunara-layout', 'shipped', '' !== $url ? $url : home_url( '/' ) );
}

/** Hand the templates, their sections and their sample pages to the editor. */
function lunara_site_editor_enqueue() {
	if ( ! wp_script_is( 'lunara-site-editor', 'registered' ) ) {
		return;
	}
	$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$templates = array();
	if ( $screen && 'site-editor' === $screen->id ) {
		foreach ( lunara_site_editor_templates() as $slug => $spec ) {
			$templates[ $slug ] = array(
				'url'      => lunara_site_editor_sample_url( $slug ),
				'required' => $spec['required'],
				'sections' => $spec['sections'],
			);
		}
	}

	wp_enqueue_script( 'lunara-site-editor' );
	wp_localize_script(
		'lunara-site-editor',
		'LunaraSiteEditor',
		array(
			'home'      => add_query_arg( 'lunara-layout', 'shipped', home_url( '/' ) ),
			'templates' => (object) $templates,
			'pieces'    => lunara_site_editor_pieces(),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'lunara_site_editor_enqueue', 26 );
