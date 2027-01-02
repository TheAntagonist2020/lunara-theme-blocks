<?php
/**
 * Page blocks (Theme 5.0.0): every fixed section of a Lunara page as a
 * draggable block.
 *
 * One registry describes the blocks: the title in the inserter, the section
 * function that prints the block (inc/page-sections.php), and the text fields
 * the editor sidebar offers. The server registration and the editor script
 * (assets/js/lunara-page-blocks.js) both read it, so a new block is one entry
 * here. The Home sections keep their own blocks (inc/home-blocks.php).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page blocks.
 *
 * `fields` lists the sidebar controls: key => array( label, type ), with type
 * text, textarea, toggle, select or film. An empty text field prints the section's own
 * words, unless a third entry says what an empty one means. The third entry of a
 * select is the function that returns its choices, which only the editor calls. A
 * film is a still that the editor chooses (inc/page-scenes-editor.php), and its
 * third entry says which one stands there without a choice.
 * `group` is the page a section belongs to; `any` is for every page but Home,
 * whose sections have their own blocks. `home` offers such a block there too.
 *
 * @return array<string,array<string,mixed>>
 */
function lunara_page_block_specs() {
	$title   = array( __( 'Heading', 'lunara-film' ), 'text' );
	$kicker  = array( __( 'Small line above or below the heading', 'lunara-film' ), 'text' );
	$doors   = static function ( $names ) {
		$fields = array();
		foreach ( array_values( $names ) as $index => $name ) {
			$number = $index + 1;
			/* translators: %s: the name of a card on the page. */
			$fields[ 'label' . $number ] = array( sprintf( __( '%s: label', 'lunara-film' ), $name ), 'text' );
			/* translators: %s: the name of a card on the page. */
			$fields[ 'copy' . $number ] = array( sprintf( __( '%s: text', 'lunara-film' ), $name ), 'textarea' );
		}
		return $fields;
	};
	$films   = static function ( $names, $empty = '' ) {
		$fields = array();
		foreach ( array_values( $names ) as $index => $name ) {
			$empty_one = is_array( $empty ) ? $empty[ $index ] : $empty;
			/* translators: %s: a part of the page. */
			$fields[ 'film' . ( $index + 1 ) ] = array( sprintf( __( '%s: picture', 'lunara-film' ), $name ), 'film', '' !== $empty_one ? $empty_one : __( 'The still that Lunara Film chose', 'lunara-film' ) );
		}
		return $fields;
	};
	$archive = array( 'showHeader' => array( __( 'Show the page title and introduction', 'lunara-film' ), 'toggle' ) );

	return array(
		'lunara/review-wall'            => array(
			'title'       => __( 'The Review Wall', 'lunara-film' ),
			'description' => __( 'All reviews as small posters: by score, by year or newest first, with a search.', 'lunara-film' ),
			'icon'        => 'grid-view',
			'render'      => 'lunara_section_review_wall',
			'group'       => 'any',
			'fields'      => array(
				'title'  => $title,
				'copy'   => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
				'newest' => array( __( 'Show links to the newest reviews', 'lunara-film' ), 'toggle' ),
			),
		),
		'lunara/connect-films'          => array(
			'title'       => __( 'Connect Two Films', 'lunara-film' ),
			'description' => __( 'A map of all films. A reader chooses two, and follows the thread that your Debriefs make between them.', 'lunara-film' ),
			'icon'        => 'share-alt',
			'render'      => 'lunara_section_connect_films',
			'group'       => 'any',
			'fields'      => array(
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/draw-your-line'         => array(
			'title'       => __( 'Draw Your Line', 'lunara-film' ),
			'description' => __( 'A reader scores films with one movement of the hand, and then sees your scores on the same chart.', 'lunara-film' ),
			'icon'        => 'chart-line',
			'render'      => 'lunara_section_draw_line',
			'group'       => 'any',
			'home'        => true,
			'panel'       => __( 'Films and words', 'lunara-film' ),
			'fields'      => array(
				'whose' => array( __( 'Which films', 'lunara-film' ), 'select', 'lunara_draw_line_choices' ),
				'films' => array( __( 'Or name the films, one on each line', 'lunara-film' ), 'textarea', __( '“Thor” is every film whose title starts with Thor. “Thor (2011)” is one film.', 'lunara-film' ) ),
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/name-the-film'          => array(
			'title'       => __( 'Name the Film', 'lunara-film' ),
			'description' => __( 'The first words of a review come one after the other, and a reader names the film from four posters. A new film each day.', 'lunara-film' ),
			'icon'        => 'format-quote',
			'render'      => 'lunara_section_name_film',
			'group'       => 'any',
			'home'        => true,
			'fields'      => array(
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/debrief-walk'           => array(
			'title'       => __( 'The Debrief, Film by Film', 'lunara-film' ),
			'description' => __( 'A film that the visitor saw, and a gold line from it to each of the three films of its Debrief, with the reason in plain words. Another film opens it each day, and a visitor can pick any reviewed film.', 'lunara-film' ),
			'icon'        => 'format-gallery',
			'render'      => 'lunara_section_debrief_walk',
			'group'       => 'any',
			'home'        => true,
			'fields'      => array(
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/debrief-stage'          => array(
			'title'       => __( 'The Debrief', 'lunara-film' ),
			'description' => __( 'The Debrief of one review on a stage: the verdict, where the film plays now, and the three films that speak with it.', 'lunara-film' ),
			'icon'        => 'format-video',
			'render'      => 'lunara_section_debrief_stage',
			'group'       => 'any',
			'home'        => true,
			'panel'       => __( 'Review and words', 'lunara-film' ),
			'fields'      => array(
				'review' => array( __( 'Which review', 'lunara-film' ), 'select', 'lunara_debrief_stage_choices' ),
				'title'  => $title,
				'copy'   => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/oscar-ballot'           => array(
			'title'       => __( 'Oscar Ballot', 'lunara-film' ),
			'description' => __( 'A reader marks a winner in each race that you called, and sees your call after each mark. On the night of the show, both ballots score.', 'lunara-film' ),
			'icon'        => 'awards',
			'render'      => 'lunara_section_ballot',
			'group'       => 'any',
			'home'        => true,
			'fields'      => array(
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/journal-headlines'      => array(
			'title'       => __( 'Journal Headlines', 'lunara-film' ),
			'description' => __( 'Articles as large headlines, with one picture that follows the reader: the newest ones, or a story from its first article to its last.', 'lunara-film' ),
			'icon'        => 'text-page',
			'render'      => 'lunara_section_journal_headlines',
			'group'       => 'any',
			'home'        => true,
			'panel'       => __( 'Articles and heading', 'lunara-film' ),
			'fields'      => array(
				'story' => array( __( 'Which articles', 'lunara-film' ), 'select', 'lunara_headlines_choices' ),
				'title' => $title,
			),
		),
		'lunara/home-masthead'          => array(
			'title'       => __( 'Home: Masthead', 'lunara-film' ),
			'description' => __( 'The top of the Home page: the lead story.', 'lunara-film' ),
			'icon'        => 'cover-image',
			'render'      => 'lunara_section_home_masthead',
			'group'       => 'home',
			'fields'      => array(),
		),
		'lunara/page-title'             => array(
			'title'       => __( 'Page: Title', 'lunara-film' ),
			'description' => __( 'The page title as a large heading, with an optional introduction.', 'lunara-film' ),
			'icon'        => 'heading',
			'render'      => 'lunara_section_page_title',
			'group'       => 'page',
			'fields'      => array(
				'title' => $title,
				'copy'  => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/about-hero'             => array(
			'title'       => __( 'About: Opening', 'lunara-film' ),
			'description' => __( 'The title and thesis beside a large film still.', 'lunara-film' ),
			'icon'        => 'cover-image',
			'render'      => 'lunara_section_about_hero',
			'group'       => 'about',
			'fields'      => array(
				'title'  => $title,
				'thesis' => array( __( 'Thesis', 'lunara-film' ), 'textarea' ),
			) + $films( array( __( 'Opening', 'lunara-film' ) ), __( 'The featured image of the page, or the still that Lunara Film chose', 'lunara-film' ) ),
		),
		'lunara/critic-card'            => array(
			'title'       => __( 'About: Critic Card', 'lunara-film' ),
			'description' => __( 'The page author: name, role, totals, and the biography with a film for each sentence.', 'lunara-film' ),
			'icon'        => 'id',
			'render'      => 'lunara_section_critic_card',
			'group'       => 'about',
			'fields'      => $films( array( __( 'Sentence 1', 'lunara-film' ), __( 'Sentence 2', 'lunara-film' ), __( 'Sentence 3', 'lunara-film' ) ) ),
		),
		'lunara/about-pillars'          => array(
			'title'       => __( 'About: Three Doors', 'lunara-film' ),
			'description' => __( 'Links to Criticism, the Journal and the Oscar Ledger, with live totals.', 'lunara-film' ),
			'icon'        => 'columns',
			'render'      => 'lunara_section_about_pillars',
			'group'       => 'about',
			'fields'      => $doors( array( __( 'Criticism', 'lunara-film' ), __( 'Journal', 'lunara-film' ), __( 'Oscars', 'lunara-film' ) ) )
				+ array( 'heading3' => array( __( 'Oscars: heading', 'lunara-film' ), 'text' ) )
				+ $films( array( __( 'Criticism', 'lunara-film' ), __( 'Journal', 'lunara-film' ), __( 'Oscars', 'lunara-film' ) ), array( __( 'The film of a new review', 'lunara-film' ), '', __( 'The film that won Best Picture last', 'lunara-film' ) ) ),
		),
		'lunara/about-method'           => array(
			'title'       => __( 'About: How the Desk Works', 'lunara-film' ),
			'description' => __( 'Watch, Argue, Record, and a link to the newest review.', 'lunara-film' ),
			'icon'        => 'editor-ol',
			'render'      => 'lunara_section_about_method',
			'group'       => 'about',
			'fields'      => array( 'kicker' => $title )
				+ $doors( array( __( 'Step 1', 'lunara-film' ), __( 'Step 2', 'lunara-film' ), __( 'Step 3', 'lunara-film' ) ) )
				+ $films( array( __( 'Step 1', 'lunara-film' ), __( 'Step 2', 'lunara-film' ), __( 'Step 3', 'lunara-film' ) ) ),
		),
		'lunara/debrief-hero'           => array(
			'title'       => __( 'Debrief: Opening', 'lunara-film' ),
			'description' => __( 'The title, the thesis and the live totals.', 'lunara-film' ),
			'icon'        => 'cover-image',
			'render'      => 'lunara_section_debrief_hero',
			'group'       => 'debrief',
			'fields'      => array(
				'title'  => $title,
				'kicker' => $kicker,
				'thesis' => array( __( 'Thesis', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/debrief-constellation'  => array(
			'title'       => __( 'Debrief: Constellation', 'lunara-film' ),
			'description' => __( 'The animated Debriefs, drawn from the reviews.', 'lunara-film' ),
			'icon'        => 'networking',
			'render'      => 'lunara_section_debrief_constellation',
			'group'       => 'debrief',
			'fields'      => array(
				'title'  => array( __( 'Words before the film title', 'lunara-film' ), 'text' ),
				'kicker' => $kicker,
			),
		),
		'lunara/debrief-moves'          => array(
			'title'       => __( 'Debrief: The Three Moves', 'lunara-film' ),
			'description' => __( 'Theme Echo, Counter Program and Career Context.', 'lunara-film' ),
			'icon'        => 'editor-ol',
			'render'      => 'lunara_section_debrief_moves',
			'group'       => 'debrief',
			'fields'      => array(
				'title'  => $title,
				'kicker' => $kicker,
			),
		),
		'lunara/debrief-why'            => array(
			'title'       => __( 'Debrief: Why Three', 'lunara-film' ),
			'description' => __( 'The argument for three films.', 'lunara-film' ),
			'icon'        => 'editor-help',
			'render'      => 'lunara_section_debrief_why',
			'group'       => 'debrief',
			'fields'      => array(
				'title'  => $title,
				'kicker' => $kicker,
				'body'   => array( __( 'Text', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/debrief-recent'         => array(
			'title'       => __( 'Debrief: Recent Debriefs', 'lunara-film' ),
			'description' => __( 'The newest Debriefs, with their three films.', 'lunara-film' ),
			'icon'        => 'list-view',
			'render'      => 'lunara_section_debrief_recent',
			'group'       => 'debrief',
			'fields'      => array(
				'title'  => $title,
				'kicker' => $kicker,
			),
		),
		'lunara/debrief-next'           => array(
			'title'       => __( 'Debrief: Next Doors', 'lunara-film' ),
			'description' => __( 'Links to Reviews and the Oscars.', 'lunara-film' ),
			'icon'        => 'arrow-right-alt',
			'render'      => 'lunara_section_debrief_next',
			'group'       => 'debrief',
			'fields'      => array(),
		),
		'lunara/policy-header'          => array(
			'title'       => __( 'Policy: Opening', 'lunara-film' ),
			'description' => __( 'The title and the promise of the Editorial Policy, beside a large film still.', 'lunara-film' ),
			'icon'        => 'heading',
			'render'      => 'lunara_section_policy_header',
			'group'       => 'policy',
			'fields'      => array(
				'title'  => $title,
				'kicker' => $kicker,
				'lead'   => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			) + $films( array( __( 'Opening', 'lunara-film' ) ) ),
		),
		'lunara/policy-scoring'         => array(
			'title'       => __( 'Policy: Scoring Scale', 'lunara-film' ),
			'description' => __( 'The 0–5 half-star scale. A reader slides over the stars and sees the films of each score.', 'lunara-film' ),
			'icon'        => 'star-half',
			'render'      => 'lunara_section_policy_scoring',
			'group'       => 'policy',
			'fields'      => array(
				'heading' => $title,
				'kicker'  => $kicker,
				'copy'    => array( __( 'Introduction', 'lunara-film' ), 'textarea' ),
			),
		),
		'lunara/policy-standards'       => array(
			'title'       => __( 'Policy: Standards', 'lunara-film' ),
			'description' => __( 'Three notes on authorship, embargoes, spoilers and corrections.', 'lunara-film' ),
			'icon'        => 'shield',
			'render'      => 'lunara_section_policy_standards',
			'group'       => 'policy',
			'fields'      => array(
				'heading' => $title,
				'kicker'  => $kicker,
			) + $doors( array( __( 'Card 1', 'lunara-film' ), __( 'Card 2', 'lunara-film' ), __( 'Card 3', 'lunara-film' ) ) ),
		),
		'lunara/reviews-archive'        => array(
			'title'       => __( 'Reviews: The Archive', 'lunara-film' ),
			'description' => __( 'Every review, with sorting, the year filter and page numbers.', 'lunara-film' ),
			'icon'        => 'star-filled',
			'render'      => 'lunara_section_reviews_archive',
			'group'       => 'review',
			'fields'      => $archive,
		),
		'lunara/journal-archive'        => array(
			'title'       => __( 'Journal: The Archive', 'lunara-film' ),
			'description' => __( 'The newest headlines, the stories and every Journal article. Its other lists have filters, sorting and page numbers.', 'lunara-film' ),
			'icon'        => 'editor-ul',
			'render'      => 'lunara_section_journal_archive',
			'group'       => 'journal',
			'fields'      => $archive,
		),
	);
}

/**
 * @return string[] The page block names.
 */
function lunara_page_block_names() {
	return array_keys( lunara_page_block_specs() );
}

/** Home: the masthead, exactly as front-page.php prints it. */
function lunara_section_home_masthead() {
	return function_exists( 'lunara_render_home_front_door' ) ? (string) lunara_render_home_front_door() : '';
}

/**
 * Any page: the title section page.php prints.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_page_title( $attrs = array() ) {
	$title = lunara_section_text( $attrs, 'title', get_the_title() );
	$copy  = lunara_section_text( $attrs, 'copy' );

	return '<section class="lunara-home-section lunara-archive-hero"><div class="lunara-container">'
		. '<h1 class="lunara-archive-hero-title">' . esc_html( $title ) . '</h1>'
		. ( '' !== $copy ? '<p class="lunara-archive-hero-copy">' . esc_html( $copy ) . '</p>' : '' )
		. '</div></section>';
}

/** Register the page blocks. */
function lunara_register_page_blocks() {
	$asset = lunara_resolve_theme_asset( 'assets/js/lunara-page-blocks.js' );
	if ( ! empty( $asset['path'] ) ) {
		wp_register_script(
			'lunara-page-blocks',
			$asset['uri'],
			array( 'lunara-blocks', 'lunara-scenes-editor', 'wp-api-fetch', 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-dom-ready', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-notices', 'wp-plugins', 'wp-server-side-render' ),
			lunara_theme_asset_version( $asset['path'] ),
			true
		);
	}

	foreach ( lunara_page_block_specs() as $name => $spec ) {
		$attributes = array();
		foreach ( $spec['fields'] as $key => $field ) {
			$attributes[ $key ] = 'toggle' === $field[1]
				? array( 'type' => 'boolean', 'default' => true )
				: array( 'type' => 'string', 'default' => '' );
		}

		$render = $spec['render'];
		register_block_type(
			$name,
			array(
				'api_version'     => 3,
				'title'           => $spec['title'],
				'description'     => $spec['description'],
				'icon'            => $spec['icon'],
				'category'        => 'lunara',
				'attributes'      => $attributes,
				'editor_script'   => 'lunara-page-blocks',
				'supports'        => array( 'html' => false, 'reusable' => false, 'multiple' => false ),
				'render_callback' => static function ( $attrs ) use ( $render ) {
					return (string) call_user_func( $render, (array) $attrs );
				},
			)
		);
	}
}
add_action( 'init', 'lunara_register_page_blocks', 102 );

/** The page blocks take the same surface, colour and spacing controls as the Home sections. */
function lunara_page_blocks_join_canvas( $names ) {
	return array_values( array_unique( array_merge( (array) $names, lunara_page_block_names() ) ) );
}
add_filter( 'lunara_canvas_blocks', 'lunara_page_blocks_join_canvas' );
