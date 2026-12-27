<?php
/**
 * Page canvas (Theme 5.0.0): the block editor owns the layout of a page.
 *
 * A Lunara page has two states. In the classic state its template prints the
 * fixed sections, with the editor's content in one seat. In the canvas state
 * the page prints its blocks and nothing else: block order is page order, and
 * a deleted block is gone. No Customizer or Site Studio order applies.
 *
 * The state is the page's own `_lunara_canvas` meta. It is revisioned, so
 * WordPress Revisions restore the layout and the state together, and turning
 * it off returns the classic page at once. A page that never had the canvas
 * opens in the editor with its current layout already in blocks (5.9.0);
 * nothing changes on the site until the page is saved.
 *
 * The Reviews and Journal archives are not Pages in WordPress. Each gets one
 * private layout post (type `lunara_canvas`, no public URL) that holds the
 * blocks printed around the archive.
 *
 * The Oscars pages take no part in this.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_PAGE_CANVAS_META      = '_lunara_canvas';
const LUNARA_ARCHIVE_CANVAS_OPTION = 'lunara_archive_canvas';

/* ---------------------------------------------------------------- State ---- */

/** Register the page state and the archive layout type. */
function lunara_page_canvas_register() {
	register_post_meta(
		'page',
		LUNARA_PAGE_CANVAS_META,
		array(
			'type'              => 'boolean',
			'single'            => true,
			'default'           => false,
			'show_in_rest'      => true,
			'revisions_enabled' => true,
			'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);

	register_post_type(
		'lunara_canvas',
		array(
			'labels'              => array(
				'name'          => __( 'Reviews & Journal Layouts', 'lunara-film' ),
				'singular_name' => __( 'Page Layout', 'lunara-film' ),
				'edit_item'     => __( 'Edit Page Layout', 'lunara-film' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=page',
			'show_in_rest'        => true,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title', 'editor', 'revisions' ),
			'capability_type'     => 'page',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'lunara_page_canvas_register', 20 );

/**
 * Which canvas a post belongs to.
 *
 * @param int $post_id Post ID.
 * @return string home, about, debrief, policy, page, review, journal, or ''
 *                for a post the canvas leaves alone.
 */
function lunara_page_canvas_kind( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	if ( 'lunara_canvas' === $post->post_type ) {
		$type = array_search( (int) $post->ID, array_map( 'intval', (array) get_option( LUNARA_ARCHIVE_CANVAS_OPTION, array() ) ), true );
		return in_array( $type, array( 'review', 'journal' ), true ) ? $type : '';
	}

	if ( 'page' !== $post->post_type || (int) get_option( 'page_for_posts' ) === (int) $post->ID ) {
		return '';
	}

	if ( function_exists( 'lunara_home_front_page_id' ) && lunara_home_front_page_id() === (int) $post->ID ) {
		return 'home';
	}

	// Oscars pages, at any depth, stay on their own system; so does Search.
	if ( in_array( $post->post_name, array( 'awards-tracker', 'search' ), true ) ) {
		return '';
	}
	foreach ( array_merge( array( $post->ID ), get_post_ancestors( $post ) ) as $page_id ) {
		if ( 'oscars' === get_post_field( 'post_name', $page_id ) ) {
			return '';
		}
	}

	$template = (string) get_page_template_slug( $post );
	if ( '' === $template || 'default' === $template ) {
		// WordPress picks page-{slug}.php by itself; so does this.
		$candidate = 'page-' . $post->post_name . '.php';
		$template  = '' !== $post->post_name && '' !== locate_template( $candidate ) ? $candidate : 'page.php';
	}

	$kinds = array(
		'page-about.php'            => 'about',
		'page-debrief.php'          => 'debrief',
		'page-editorial-policy.php' => 'policy',
		'page.php'                  => 'page',
	);
	return isset( $kinds[ $template ] ) ? $kinds[ $template ] : '';
}

/**
 * The content to render. A preview renders the draft the editor holds.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function lunara_page_canvas_content( $post_id ) {
	$post_id = (int) $post_id;
	$current = is_preview() ? get_post() : null;
	if ( $current instanceof WP_Post && (int) $current->ID === $post_id ) {
		return (string) $current->post_content;
	}
	return function_exists( 'lunara_home_front_page_id' ) && lunara_home_front_page_id() === $post_id
		? lunara_home_front_page_content( $post_id )
		: (string) get_post_field( 'post_content', $post_id );
}

/**
 * Whether the page's blocks are its layout. An empty page never is, so a page
 * can not go blank by accident.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function lunara_page_canvas_is_active( $post_id ) {
	$post_id = (int) $post_id;
	return $post_id > 0
		&& (bool) get_post_meta( $post_id, LUNARA_PAGE_CANVAS_META, true )
		&& '' !== lunara_page_canvas_kind( $post_id )
		&& '' !== trim( lunara_page_canvas_content( $post_id ) );
}

/** @return bool Whether the Home page's blocks are its layout. */
function lunara_home_canvas_is_active() {
	return function_exists( 'lunara_home_front_page_id' ) && lunara_page_canvas_is_active( lunara_home_front_page_id() );
}

/* ------------------------------------------------------------ Rendering ---- */

/**
 * Whether a top-level block stands alone at the full width of the page. Every
 * other block joins its neighbours in a readable column.
 *
 * @param array $block Parsed block.
 * @return bool
 */
function lunara_page_canvas_block_stands_alone( $block ) {
	$name  = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	return 0 === strpos( $name, 'lunara/' )
		|| 0 === strpos( $name, 'lunara-dispatch/' )
		|| 'full' === ( $attrs['align'] ?? '' )
		|| (bool) preg_match( '/(?:^|\s)lunara-/', (string) ( $attrs['className'] ?? '' ) );
}

/**
 * Render content as page sections, in block order. Text goes through the same
 * steps WordPress gives a block template, so embeds, shortcodes and responsive
 * images work, and nothing a plugin appends to the_content() leaks in.
 *
 * @param string $content Block content.
 * @return array[] array( 'slug' => string, 'html' => string ) per section. The
 *                 slug is the Home section slug, or ''.
 */
function lunara_page_canvas_sections( $content ) {
	global $wp_embed;

	$content = (string) $content;
	if ( $wp_embed instanceof WP_Embed ) {
		$content = $wp_embed->autoembed( $wp_embed->run_shortcode( $content ) );
	}
	$content = do_shortcode( shortcode_unautop( $content ) );

	$slugs = function_exists( 'lunara_home_section_block_map' ) ? array_flip( lunara_home_section_block_map() ) : array();
	$slugs['lunara/home-masthead'] = 'hero';

	$finish = static function ( $html ) {
		return wp_filter_content_tags( convert_smilies( wptexturize( $html ) ), 'the_content' );
	};

	$sections = array();
	$copy     = '';
	$title    = '';
	$flush    = static function () use ( &$sections, &$copy, &$title, $finish ) {
		if ( lunara_scenes_are_marked( $copy ) ) { // Words with films stand beside their stills, together with the title of the page.
			$sections   = '' === $title ? $sections : array_slice( $sections, 0, -1 );
			$sections[] = array(
				'slug' => '',
				'html' => '' === $title ? lunara_render_scene_words( $finish( $copy ), array( 'class' => 'is-prose' ) ) : lunara_render_scene_page( $title, $finish( $copy ) ),
			);
		} elseif ( '' !== trim( $copy ) ) {
			$sections[] = array(
				'slug' => '',
				'html' => '<div class="lunara-canvas-copy entry-content">' . $finish( $copy ) . '</div>',
			);
		}
		$copy  = '';
		$title = '';
	};

	foreach ( parse_blocks( $content ) as $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( '' === $name ) {
			$copy .= '' !== trim( (string) $block['innerHTML'] ) ? wpautop( $block['innerHTML'] ) : '';
			continue;
		}

		$html = (string) render_block( $block );
		if ( ! lunara_page_canvas_block_stands_alone( $block ) ) {
			$copy .= $html;
			continue;
		}

		$flush();
		if ( 0 !== strpos( $name, 'lunara' ) ) {
			$html = $finish( $html );
		}
		if ( '' !== trim( $html ) ) {
			$sections[] = array(
				'slug' => isset( $slugs[ $name ] ) ? (string) $slugs[ $name ] : '',
				'html' => $html,
			);
			$title      = 'lunara/page-title' === $name && '' === lunara_section_text( $block['attrs'], 'copy' ) ? lunara_section_text( $block['attrs'], 'title', get_the_title() ) : '';
		}
	}
	$flush();

	return $sections;
}

/**
 * Give a page one H1 when its blocks have none.
 *
 * @param string $html  Rendered page.
 * @param string $title Title for a screen reader.
 * @return string The heading, or ''.
 */
function lunara_page_canvas_missing_h1( $html, $title ) {
	return preg_match( '/<h1(?:\s|>)/i', $html ) || '' === trim( (string) $title )
		? ''
		: '<h1 class="screen-reader-text lunara-screen-reader-text">' . esc_html( $title ) . '</h1>';
}

/**
 * A whole page from its blocks.
 *
 * @param int    $post_id Page ID.
 * @param string $class   The page's own layout class.
 * @param string $after   Markup of the page itself that stands after its blocks, in the same layout. No editor can move or delete it.
 * @return string
 */
function lunara_render_page_canvas( $post_id, $class, $after = '' ) {
	if ( post_password_required( $post_id ) ) {
		$html = '<div class="lunara-canvas-copy entry-content">' . get_the_password_form( $post_id ) . '</div>';
	} else {
		$html = implode( '', array_column( lunara_page_canvas_sections( lunara_page_canvas_content( $post_id ) ), 'html' ) );
	}

	return '<div class="' . esc_attr( trim( $class . ' lunara-page-canvas' ) ) . '">'
		. lunara_page_canvas_missing_h1( $html, get_the_title( $post_id ) ) . $html . $after . '</div>';
}

/* --------------------------------------------- Reviews and Journal archives ---- */

/**
 * The layout post of an archive.
 *
 * @param string $type review or journal.
 * @return WP_Post|null
 */
function lunara_archive_canvas_post( $type ) {
	$ids  = (array) get_option( LUNARA_ARCHIVE_CANVAS_OPTION, array() );
	$post = ! empty( $ids[ $type ] ) ? get_post( (int) $ids[ $type ] ) : null;
	return $post instanceof WP_Post && 'lunara_canvas' === $post->post_type && 'publish' === $post->post_status ? $post : null;
}

/**
 * The attributes of the first block with this name, at any depth.
 *
 * @param array[] $blocks Parsed blocks.
 * @param string  $name   Block name.
 * @return array|null Null when the block is absent.
 */
function lunara_page_canvas_find_block( $blocks, $name ) {
	foreach ( $blocks as $block ) {
		if ( $name === $block['blockName'] ) {
			return (array) $block['attrs'];
		}
		$inner = empty( $block['innerBlocks'] ) ? null : lunara_page_canvas_find_block( $block['innerBlocks'], $name );
		if ( null !== $inner ) {
			return $inner;
		}
	}
	return null;
}

/**
 * Print an archive inside its layout. The blocks around the archive show on
 * its first page only; later pages keep the archive block's own settings. A
 * layout without the archive block still ends with the archive, so the reviews
 * can not disappear.
 *
 * @param string   $type    review or journal.
 * @param callable $archive Renders the archive body from the block attributes.
 * @return string
 */
function lunara_render_archive_canvas( $type, $archive ) {
	$post = is_post_type_archive( $type ) ? lunara_archive_canvas_post( $type ) : null;
	if ( ! $post || '' === trim( $post->post_content ) ) {
		return (string) $archive( array() );
	}

	$name  = 'review' === $type ? 'lunara/reviews-archive' : 'lunara/journal-archive';
	$attrs = lunara_page_canvas_find_block( parse_blocks( $post->post_content ), $name );
	if ( is_paged() ) {
		return (string) $archive( (array) $attrs );
	}

	$GLOBALS['lunara_archive_body'] = array( $type => $archive );
	$html = implode( '', array_column( lunara_page_canvas_sections( $post->post_content ), 'html' ) );
	unset( $GLOBALS['lunara_archive_body'] );
	if ( null === $attrs ) {
		$html .= (string) $archive( array() );
	}

	return '<div class="lunara-page-canvas lunara-page-canvas--archive">' . $html . '</div>';
}

/**
 * The archive block. On the archive route the template has the body ready. In
 * the editor there is no archive query, so the template runs against its own.
 *
 * @param string $type  review or journal.
 * @param array  $attrs Block attributes.
 * @return string
 */
function lunara_section_archive( $type, $attrs ) {
	if ( isset( $GLOBALS['lunara_archive_body'][ $type ] ) ) {
		return (string) call_user_func( $GLOBALS['lunara_archive_body'][ $type ], $attrs );
	}
	if ( ! empty( $GLOBALS['lunara_archive_body_only'] ) ) {
		return '';
	}

	global $wp_query;
	$original = $wp_query;
	$wp_query = new WP_Query( // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below.
		array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) get_option( 'posts_per_page', 9 ) ),
		)
	);
	$GLOBALS['lunara_archive_body_only'] = array( 'attrs' => $attrs );
	ob_start();
	try {
		include get_theme_file_path( 'archive-' . $type . '.php' );
	} finally {
		$html = (string) ob_get_clean();
		unset( $GLOBALS['lunara_archive_body_only'] );
		$wp_query = $original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		wp_reset_postdata();
	}
	return $html;
}

/** @param array $attrs Block attributes. */
function lunara_section_reviews_archive( $attrs = array() ) {
	return lunara_section_archive( 'review', $attrs );
}

/** @param array $attrs Block attributes. */
function lunara_section_journal_archive( $attrs = array() ) {
	return lunara_section_archive( 'journal', $attrs );
}

/* --------------------------------------------------------- "Edit Page" links ---- */

/**
 * The link that opens an archive's layout in the block editor.
 *
 * @param string $type review or journal.
 * @return string
 */
function lunara_archive_canvas_edit_url( $type ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=lunara_edit_archive&type=' . rawurlencode( $type ) ), 'lunara_edit_archive_' . $type );
}

/** Open an archive's layout, and create it on the first visit. */
function lunara_archive_canvas_open() {
	$type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	if ( ! in_array( $type, array( 'review', 'journal' ), true ) || ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You can not edit this page.', 'lunara-film' ), 403 );
	}
	check_admin_referer( 'lunara_edit_archive_' . $type );

	$post = lunara_archive_canvas_post( $type );
	$id   = $post ? $post->ID : wp_insert_post(
		array(
			'post_type'    => 'lunara_canvas',
			'post_status'  => 'publish',
			'post_title'   => 'review' === $type ? __( 'Reviews page', 'lunara-film' ) : __( 'Journal page', 'lunara-film' ),
			'post_content' => 'review' === $type ? '<!-- wp:lunara/reviews-archive {"lock":{"remove":true}} /-->' : '<!-- wp:lunara/journal-archive {"lock":{"remove":true}} /-->',
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	if ( ! $post ) {
		$ids          = (array) get_option( LUNARA_ARCHIVE_CANVAS_OPTION, array() );
		$ids[ $type ] = (int) $id;
		update_option( LUNARA_ARCHIVE_CANVAS_OPTION, $ids, false );
	}

	wp_safe_redirect( admin_url( 'post.php?post=' . (int) $id . '&action=edit' ) );
	exit;
}
add_action( 'admin_post_lunara_edit_archive', 'lunara_archive_canvas_open' );

/**
 * "Edit Page" in the admin bar on /reviews/ and /journal/, where WordPress has
 * no link of its own.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function lunara_archive_canvas_admin_bar( $bar ) {
	if ( is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$bar->add_node(
				array(
					'id'    => 'edit',
					'title' => __( 'Edit Page', 'lunara-film' ),
					'href'  => lunara_archive_canvas_edit_url( $type ),
				)
			);
		}
	}
}
add_action( 'admin_bar_menu', 'lunara_archive_canvas_admin_bar', 81 );

/**
 * Pages > Reviews and Pages > Journal hold two old Pages that visitors never
 * see, because the archives answer at the same address. Editing one of them
 * opens the layout that visitors do see.
 */
function lunara_archive_canvas_redirect_shadowed_page() {
	$post_id = isset( $_GET['post'], $_GET['action'] ) && 'edit' === $_GET['action'] ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only redirect.
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$path = static function ( $url ) {
		return trim( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), '/' );
	};
	foreach ( array( 'review', 'journal' ) as $type ) {
		$archive = $path( get_post_type_archive_link( $type ) );
		if ( '' !== $archive && $archive === $path( get_permalink( $post_id ) ) ) {
			wp_safe_redirect( html_entity_decode( lunara_archive_canvas_edit_url( $type ) ) );
			exit;
		}
	}
}
add_action( 'load-post.php', 'lunara_archive_canvas_redirect_shadowed_page' );

/* ----------------------------------------------------------------- Editor ---- */

/**
 * Canvas pages open in the block editor even while the Classic Editor plugin
 * is active. The site keeps that plugin for reviews and Journal entries. A
 * direct "classic-editor" link still opens the classic editor.
 *
 * @param bool    $use_block_editor Whether the block editor opens.
 * @param WP_Post $post             The post to edit.
 * @return bool
 */
function lunara_page_canvas_use_block_editor( $use_block_editor, $post ) {
	if ( $use_block_editor || isset( $_GET['classic-editor'] ) || ! $post instanceof WP_Post ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $use_block_editor;
	}
	return '' !== lunara_page_canvas_kind( $post->ID );
}
add_filter( 'use_block_editor_for_post', 'lunara_page_canvas_use_block_editor', 1000, 2 );

/**
 * What the editor needs to load the current layout into blocks.
 *
 * `before` and `after` are block names around the page's saved content;
 * `words` wraps that content in the seat the classic template gives it.
 * Home sends the visible order of its sections instead.
 *
 * @param int $post_id Post ID.
 * @return array<string,mixed> Empty for a post without a canvas.
 */
function lunara_page_canvas_editor_config( $post_id ) {
	$kind = lunara_page_canvas_kind( $post_id );
	if ( '' === $kind ) {
		return array();
	}

	$is_archive = in_array( $kind, array( 'review', 'journal' ), true );
	$classes    = array(
		'home'    => 'site-main lunara-front-page',
		'about'   => 'lunara-about-page lunara-scenes-page',
		'debrief' => 'lunara-debrief-page',
		'policy'  => 'lunara-policy-page lunara-scenes-page',
		'page'    => 'site-main lunara-archive-page',
	);
	$config     = array(
		'kind'      => $kind,
		'meta'      => LUNARA_PAGE_CANVAS_META,
		// The editor reads the public page's styles from here, so the blocks
		// look the same in both places.
		'viewUrl'   => $is_archive ? (string) get_post_type_archive_link( $kind ) : (string) get_permalink( $post_id ),
		'rootClass' => isset( $classes[ $kind ] ) ? $classes[ $kind ] : 'lunara-page-canvas--archive',
		'before'    => array(),
		'after'     => array(),
		'words'     => null,
	);

	$config['opens'] = lunara_page_canvas_opens_as_blocks( $post_id );

	if ( 'home' === $kind ) {
		$map   = lunara_home_section_block_map();
		$order = function_exists( 'lunara_get_home_section_order_map' ) ? lunara_get_home_section_order_map() : array();
		unset( $map['hero'] ); // The masthead is the hero.
		uksort(
			$map,
			static function ( $a, $b ) use ( $order ) {
				return ( $order[ $a ] ?? 99 ) <=> ( $order[ $b ] ?? 99 );
			}
		);
		$config['before']   = array( 'lunara/home-masthead' );
		$config['order']    = array_values( $map );
		$config['replaced'] = array( 'lunara/cinematic-hero' );
		// With no section blocks saved, Home still runs from the Customizer.
		$config['sections'] = array_values(
			array_filter(
				$map,
				static function ( $slug ) {
					return ! function_exists( 'lunara_home_section_is_enabled' ) || lunara_home_section_is_enabled( $slug );
				},
				ARRAY_FILTER_USE_KEY
			)
		);
		// The Review Wall brings Name the film and the ballot along, until they are blocks of their own.
		$config['brings'][ $map['featured'] ] = array_keys(
			array_filter(
				array(
					LUNARA_NAME_FILM_BLOCK => (bool) lunara_name_film_state(),
					LUNARA_BALLOT_BLOCK    => lunara_ballot_is_open(),
				),
				static function ( $stands, $block ) use ( $post_id ) {
					return $stands && ! has_block( $block, $post_id );
				},
				ARRAY_FILTER_USE_BOTH
			)
		);
		return $config;
	}

	// The map of all films takes the place of the constellation and the list of recent Debriefs.
	$connect = (bool) lunara_connect_films_state();
	$layouts = array(
		'page'    => array( array( 'lunara/page-title' ), array(), null ),
		'about'   => array(
			array( 'lunara/about-hero', 'lunara/critic-card', 'lunara/about-pillars' ),
			array( 'lunara/about-method' ),
			array(
				'section'     => 'lunara-about-words',
				'kickerClass' => 'lunara-scenes-kicker',
				'kicker'      => __( 'In Their Words', 'lunara-film' ),
				'body'        => 'lunara-about-words-body',
			),
		),
		'debrief' => array(
			array( 'lunara/debrief-hero', $connect ? 'lunara/connect-films' : 'lunara/debrief-constellation', 'lunara/debrief-moves', 'lunara/debrief-why' ),
			$connect ? array( 'lunara/debrief-next' ) : array( 'lunara/debrief-recent', 'lunara/debrief-next' ),
			array(
				'section'     => 'lunara-debrief-words',
				'kickerClass' => 'lunara-debrief-kicker',
				'kicker'      => '',
				'body'        => 'lunara-debrief-words-body',
			),
		),
		'policy'  => array(
			array( 'lunara/policy-header' ),
			array( 'lunara/policy-scoring', 'lunara/policy-standards' ),
			array(
				'section'     => 'lunara-policy-prose',
				'kickerClass' => '',
				'kicker'      => '',
				'body'        => '',
			),
		),
	);
	if ( isset( $layouts[ $kind ] ) ) {
		list( $config['before'], $config['after'], $config['words'] ) = $layouts[ $kind ];
		if ( 'debrief' === $kind ) {
			$settings                  = lunara_debrief_method_settings();
			$config['words']['kicker'] = (string) $settings['desk']['kicker'];
		}
	}
	return $config;
}

/* --------------------------------------------- A page opens as its blocks ---- */

/**
 * Whether the page opens in the editor with its fixed layout already in
 * blocks. A page whose canvas someone turned off keeps its fixed layout: its
 * meta exists and says so.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function lunara_page_canvas_opens_as_blocks( $post_id ) {
	return in_array( lunara_page_canvas_kind( $post_id ), array( 'home', 'about', 'debrief', 'policy' ), true )
		&& ! metadata_exists( 'post', $post_id, LUNARA_PAGE_CANVAS_META );
}

/** One parsed block without content of its own. */
function lunara_page_canvas_make_block( $name ) {
	return array(
		'blockName'    => $name,
		'attrs'        => array(),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	);
}

/**
 * A group around blocks, in the markup the group block saves.
 *
 * @param array   $attrs  Attributes; className is required.
 * @param array[] $blocks Inner blocks.
 * @return array Parsed block.
 */
function lunara_page_canvas_make_group( $attrs, $blocks ) {
	$tag    = isset( $attrs['tagName'] ) ? $attrs['tagName'] : 'div';
	$before = '<' . $tag . ' class="wp-block-group ' . esc_attr( $attrs['className'] ) . '">';
	$after  = '</' . $tag . '>';
	return array(
		'blockName'    => 'core/group',
		'attrs'        => $attrs,
		'innerBlocks'  => $blocks,
		'innerHTML'    => $before . $after,
		'innerContent' => array_merge( array( $before ), array_fill( 0, count( $blocks ), null ), array( $after ) ),
	);
}

/**
 * The page as it looks now, as block content. The same rules as "Load this
 * page into blocks" in assets/js/lunara-page-blocks.js: blocks the page
 * already placed keep their settings, and its words keep their seat.
 *
 * @param int $post_id Page ID.
 * @return string
 */
function lunara_page_canvas_layout_content( $post_id ) {
	$config = lunara_page_canvas_editor_config( $post_id );
	$own    = array();
	foreach ( lunara_page_block_specs() as $name => $spec ) {
		if ( 'any' !== $spec['group'] ) {
			$own[] = $name;
		}
	}

	$placed = array();
	$rest   = array();
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) as $block ) {
		$name = (string) $block['blockName'];
		$text = trim( wp_strip_all_tags( (string) $block['innerHTML'] ) );
		if ( ( '' === $name && '' === trim( (string) $block['innerHTML'] ) )
			|| ( 'core/paragraph' === $name && '' === $text && false === strpos( (string) $block['innerHTML'], '<img' ) )
			|| in_array( $name, isset( $config['replaced'] ) ? $config['replaced'] : array(), true ) ) {
			continue;
		}
		if ( '' === $name ) {
			// Words from the classic editor stay one block, also inside a group.
			$block = array_merge( lunara_page_canvas_make_block( 'core/freeform' ), array( 'innerHTML' => $block['innerHTML'], 'innerContent' => array( $block['innerHTML'] ) ) );
		}
		if ( in_array( $name, $own, true ) && ! isset( $placed[ $name ] ) ) {
			$placed[ $name ] = $block;
		} else {
			$rest[] = $block;
		}
	}
	$place = static function ( $name ) use ( $placed ) {
		return isset( $placed[ $name ] ) ? $placed[ $name ] : lunara_page_canvas_make_block( $name );
	};

	$blocks = array_map( $place, $config['before'] );
	if ( 'home' === $config['kind'] ) {
		$order    = array_flip( $config['order'] );
		$sections = array();
		foreach ( $rest as $block ) {
			if ( isset( $order[ $block['blockName'] ] ) ) {
				$sections[] = $block;
			} else {
				$blocks[] = $block;
			}
		}
		usort(
			$sections,
			static function ( $a, $b ) use ( $order ) {
				return $order[ $a['blockName'] ] <=> $order[ $b['blockName'] ];
			}
		);
		foreach ( $sections ? $sections : array_map( 'lunara_page_canvas_make_block', $config['sections'] ) as $section ) {
			$blocks[] = $section;
			// Some sections print another one under them; as blocks they are two.
			foreach ( (array) ( $config['brings'][ $section['blockName'] ] ?? array() ) as $name ) {
				$blocks[] = lunara_page_canvas_make_block( $name );
			}
		}
	} else {
		$words = $config['words'];
		if ( $rest && $words ) {
			$rest = '' !== $words['body'] ? array( lunara_page_canvas_make_group( array( 'className' => $words['body'] ), $rest ) ) : $rest;
			if ( '' !== $words['kicker'] ) {
				$html = '<p class="' . esc_attr( $words['kickerClass'] ) . '">' . esc_html( $words['kicker'] ) . '</p>';
				array_unshift( $rest, array_merge( lunara_page_canvas_make_block( 'core/paragraph' ), array( 'attrs' => array( 'className' => $words['kickerClass'] ), 'innerHTML' => $html, 'innerContent' => array( $html ) ) ) );
			}
			$rest = array( lunara_page_canvas_make_group( array( 'tagName' => 'section', 'className' => $words['section'] ), $rest ) );
		}
		$blocks = array_merge( $blocks, $rest, array_map( $place, $config['after'] ) );
	}

	return implode( "\n\n", array_map( 'serialize_block', $blocks ) );
}

/**
 * Open the page with its layout in blocks. Only the copy that the edit screen
 * loads is changed; the stored page and every other REST answer stay as they
 * are.
 *
 * @param WP_REST_Response $response Response.
 * @param WP_Post          $post     Page.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function lunara_page_canvas_open_as_blocks( $response, $post, $request ) {
	if ( ! is_admin() || 'edit' !== $request['context'] || ! isset( $_GET['post'] ) || (int) $_GET['post'] !== (int) $post->ID || ! lunara_page_canvas_opens_as_blocks( $post->ID ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only view.
		return $response;
	}
	$data = $response->get_data();
	if ( isset( $data['content']['raw'], $data['meta'] ) ) {
		$data['content']['raw']                  = lunara_page_canvas_layout_content( $post->ID );
		$data['meta'][ LUNARA_PAGE_CANVAS_META ] = true;
		$response->set_data( $data );
	}
	return $response;
}
add_filter( 'rest_prepare_page', 'lunara_page_canvas_open_as_blocks', 10, 3 );

/**
 * Store "off" when someone turns the canvas off before the first save. The
 * REST API skips a value that equals the default, and then nothing says that
 * the fixed layout is a choice.
 *
 * @param WP_Post         $post    Page.
 * @param WP_REST_Request $request Request.
 */
function lunara_page_canvas_keep_off( $post, $request ) {
	if ( isset( $request['meta'][ LUNARA_PAGE_CANVAS_META ] ) && ! $request['meta'][ LUNARA_PAGE_CANVAS_META ] && ! metadata_exists( 'post', $post->ID, LUNARA_PAGE_CANVAS_META ) ) {
		add_post_meta( $post->ID, LUNARA_PAGE_CANVAS_META, false, true );
	}
}
add_action( 'rest_after_insert_page', 'lunara_page_canvas_keep_off', 10, 2 );

/** Hand the block registry and the page's layout to the editor script. */
function lunara_page_canvas_enqueue_editor() {
	if ( ! wp_script_is( 'lunara-page-blocks', 'registered' ) ) {
		return;
	}

	$post   = get_post();
	$blocks = array();
	foreach ( lunara_page_block_specs() as $name => $spec ) {
		foreach ( $spec['fields'] as $key => $field ) {
			if ( 'select' === $field[1] ) {
				$spec['fields'][ $key ][2] = call_user_func( $field[2] );
			}
		}
		$blocks[ $name ]           = array_intersect_key( $spec, array_flip( array( 'title', 'description', 'icon', 'group', 'home', 'panel' ) ) );
		$blocks[ $name ]['fields'] = (object) $spec['fields'];
	}

	wp_enqueue_script( 'lunara-page-blocks' );
	wp_localize_script(
		'lunara-page-blocks',
		'LunaraPageBlocks',
		array(
			'blocks' => $blocks,
			'canvas' => (object) ( $post instanceof WP_Post ? lunara_page_canvas_editor_config( $post->ID ) : array() ),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'lunara_page_canvas_enqueue_editor', 25 );

/** The page canvas stylesheet, on the pages that use it. */
function lunara_page_canvas_enqueue_styles() {
	$active = ( is_singular( 'page' ) && lunara_page_canvas_is_active( get_queried_object_id() ) )
		|| ( is_front_page() && lunara_home_canvas_is_active() )
		|| ( is_post_type_archive( 'review' ) && lunara_archive_canvas_post( 'review' ) )
		|| ( is_post_type_archive( 'journal' ) && lunara_archive_canvas_post( 'journal' ) );
	if ( $active ) {
		lunara_page_canvas_enqueue_stylesheet();
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_page_canvas_enqueue_styles', 115 );

/** Print the stylesheet after the theme's own. */
function lunara_page_canvas_enqueue_stylesheet() {
	$asset = lunara_resolve_theme_asset( 'assets/css/lunara-page-canvas.css' );
	if ( ! empty( $asset['uri'] ) ) {
		wp_enqueue_style( 'lunara-page-canvas', $asset['uri'], array( 'lunara-style' ), lunara_theme_asset_version( $asset['path'] ) );
	}
}

/** The same rules in the editor canvas. */
function lunara_page_canvas_enqueue_editor_style() {
	$asset = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-page-canvas.css' ) : array();
	if ( ! empty( $asset['uri'] ) ) {
		wp_enqueue_style( 'lunara-page-canvas', $asset['uri'], array(), lunara_theme_asset_version( $asset['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_page_canvas_enqueue_editor_style', 40 );

/** Wide and full width, for the blocks between the Lunara sections. */
function lunara_page_canvas_theme_support() {
	add_theme_support( 'align-wide' );
}
add_action( 'after_setup_theme', 'lunara_page_canvas_theme_support', 20 );
