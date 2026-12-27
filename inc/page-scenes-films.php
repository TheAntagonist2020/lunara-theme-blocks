<?php
/**
 * The films of the scenes: what a mark in the words says, what a block says, and what the site knows by itself.
 *
 * inc/page-scenes.php draws them. inc/page-scenes-editor.php is where an editor chooses them.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stills of the fixed sections, until an editor chooses others: one text for lunara_scene() for each place. All were
 * chosen by eye for the words that stand beside them, and all are frames of the film itself: no poster art, no publicity
 * photo, no photo from the set. The door to the reviews, the door to the Oscars and the Debrief show a newer film as soon
 * as somebody chose a still for it too: lunara_scene_chosen().
 */
const LUNARA_SCENES_OWN = array(
	'about'   => array( 'tt14208870 /uScUPEqwPqXzccoFTvMUelhDiTR.jpg 3840x2160 45,35 2022 The Fabelmans' ),
	'critic'  => array(
		'tt0056663 /68NGFE8zD2gaQVH6MqJeKzojFJM.jpg 3840x2160 60,35 1962 Vivre sa vie',
		'tt0089853 /kD7RXSydtM0HMuydoHim3LkZiwq.jpg 2560x1440 45,40 1985 The Purple Rose of Cairo',
		'tt0109707 /sst16nELYaKk0efjORm9bM27JbM.jpg 2542x1430 28,35 1994 Ed Wood',
	),
	'doors'   => array(
		'tt10640346 /9vWDIjkVL9Jds0tFWHoYYYja6z8.jpg 1920x1080 53,38 2022 Babylon',
		'tt0140352 /3FCJR18HhrjBaK6PhHuOJ8QHlhz.jpg 1988x1118 65,45 1999 The Insider',
		'tt30144839 /hwSNOOACfmHQNVoTOVTY1JKt00V.jpg 3840x2160 56,40 2025 One Battle After Another',
	),
	'debrief' => array( // Of the review of Dune: Theme Echo, Counter Program, Career Context.
		'tt0056172 /dvpI6tpJXvYuLyWIzjHZYUU3co2.jpg 3840x2160 27,80 1962 Lawrence of Arabia',
		'tt0076759 /4qCqAdHcNKeAHcK8tJ8wNJZa9cx.jpg 2048x1152 72,45 1977 Star Wars',
		'tt3397884 /urSCOo8DxjOmIBJj1haYoxrAmWs.jpg 2844x1600 60,48 2015 Sicario',
	),
	'desk'    => array(
		'tt7131622 /p9V8ygnaFlNVnlfJh2oOvdYfTBF.jpg 3840x2160 50,45 2019 Once Upon a Time... in Hollywood',
		'tt1285016 /m3dn1R0feE2ISIRnVUdCQSK3en3.jpg 1420x799 52,35 2010 The Social Network',
		'tt0133093 /8K9qHeM6G6QjQN0C5XKFGvK5lzM.jpg 1920x1080 50,40 1999 The Matrix',
	),
	'policy'  => array( 'tt0382932 /OViX90CVJ0XKDQuQFq4wbAxP8t.jpg 1780x1000 47,45 2007 Ratatouille' ),
);

/**
 * Read the text that stands for a scene.
 *
 * `tt0018578 /u90ajspDd9911ISbx74rtofQZfO.jpg 1920x1080 50,40 1927 Wings` is the number of the film at IMDb, its still at
 * TMDB, the size of that still, the point that stays in view in percent, the year, and the title. A picture of the media
 * library is `#` and its number. A `-` stands for a number or a year that nobody knows. `debrief` is the 3 films of a
 * Debrief.
 *
 * @param string $text What the editor saved.
 * @return array<string,mixed> A `$film` for lunara_scenes_picture(), or an empty array without a picture.
 */
function lunara_scene( $text ) {
	$text = trim( (string) $text );
	if ( 'debrief' === $text ) {
		return lunara_scene_debrief();
	}
	if ( ! preg_match( '~^(tt\d{6,10}|-) (/[\w-]+\.\w+|#\d+) (\d+)x(\d+) (\d+),(\d+) (\d{4}|-)(?: (.+))?$~u', $text, $says ) ) {
		return array();
	}
	$art = '#' === $says[2][0] ? lunara_calls_upload( substr( $says[2], 1 ) ) : lunara_calls_art( $says[2], (int) $says[3], (int) $says[4] );
	return $art ? array_merge(
		$art,
		array(
			'x'    => min( 100, (int) $says[5] ) / 100,
			'y'    => min( 100, (int) $says[6] ) / 100,
			'film' => $says[8] ?? '',
			'year' => (int) $says[7],
			'url'  => lunara_scene_address( $says[1] ),
		)
	) : array();
}

/** @return string The page of this site about a film: its newest review, or else its Oscars. '' without both. */
function lunara_scene_address( $tt ) {
	$review = (string) ( array_column( array_reverse( lunara_scale_list() ), 'url', 'tt' )[ $tt ] ?? '' ); // The newest one comes first in the list, so here it is the last one.
	return '' === $review && ! empty( lunara_get_oscar_ledger_counts( $tt )['noms'] ) ? home_url( '/oscars/title/' . $tt . '/' ) : $review;
}

/**
 * The films of a fixed section.
 *
 * @param array  $attrs   Block attributes: `film1`, `film2` and so on are what the editor chose.
 * @param string $section A key of LUNARA_SCENES_OWN.
 * @return array<int,array<string,mixed>> One `$film` for each place.
 */
function lunara_scene_section( $attrs, $section ) {
	$films = array();
	foreach ( LUNARA_SCENES_OWN[ $section ] as $place => $own ) {
		$chosen  = lunara_scene( lunara_section_text( $attrs, 'film' . ( $place + 1 ) ) );
		$films[] = $chosen ? $chosen : lunara_scene( $own );
	}
	return $films;
}

/* ---------------------------------------------- What the site knows ---- */

/**
 * The still of a film that somebody chose by eye (data/film-stills.php of the Oscars Ledger).
 *
 * A place that fills itself takes no other picture. Among those that a program found are poster art and photos from the set,
 * and nobody looks at the page on the day when such a picture comes to stand there.
 *
 * @param string $tt IMDb ID of the film, or ''.
 * @return array<string,mixed> As lunara_calls_art(). Empty when nobody chose one.
 */
function lunara_scene_chosen( $tt ) {
	$still = is_callable( array( 'AAT_Film_Stills', 'chosen' ) ) ? AAT_Film_Stills::chosen( $tt ) : array();
	return $still ? lunara_calls_art( $still['url'], $still['width'], $still['height'] ) : array();
}

/**
 * The 3 films of a Debrief as one scene: of the newest review whose 3 films all have a chosen still, among the last 5.
 * Without one it is the Debrief that stands ready.
 *
 * @return array<string,mixed>
 */
function lunara_scene_debrief() {
	$reviews = get_posts( array( 'post_type' => 'review', 'numberposts' => 5, 'has_password' => false, 'fields' => 'ids' ) );
	foreach ( $reviews as $id ) {
		$films = array();
		foreach ( array_slice( lunara_debrief_stage_films( $id ), 1 ) as $film ) {
			$still = lunara_scene_chosen( $film['tt'] );
			if ( $still ) {
				$films[] = $still + array(
					'film' => $film['film'],
					'year' => $film['year'],
					'role' => $film['role'],
					'url'  => empty( $film['href'][2] ) ? (string) ( $film['href'][1] ?? '' ) : '', // Its review or its page here, not IMDb.
				);
			}
		}
		if ( 3 === count( $films ) ) {
			return array( 'films' => $films );
		}
	}
	return array( 'films' => array_map( static fn( $own, $role ) => lunara_scene( $own ) + array( 'role' => $role['label'] ), LUNARA_SCENES_OWN['debrief'], lunara_debrief_method_roles() ) );
}

/** @return array<string,mixed> The newest review: `title`, `url`, `poster`, and its `$film` under `film`, empty without a still. */
function lunara_scene_newest_review() {
	$posts = get_posts( array( 'post_type' => 'review', 'numberposts' => 1, 'has_password' => false ) );
	if ( ! $posts ) {
		return array();
	}
	$row   = lunara_review_wall_row( $posts[0] );
	$still = lunara_headline_still( $row['id'] );
	$url   = (string) get_permalink( $posts[0] );
	return array(
		'title'  => get_the_title( $posts[0] ),
		'url'    => $url,
		'poster' => $row['poster'],
		'film'   => $still ? $still + array( 'film' => $row['film'], 'year' => $row['year'], 'url' => $url ) : array(),
	);
}

/** @return array<string,mixed> The still of a film with a new review, or the one that stands ready. Not of the newest review: its film stands at the end of About. */
function lunara_scene_new_review() {
	$films = array_map( static fn( $post ) => lunara_get_review_imdb_title_id( $post->ID ), get_posts( array( 'post_type' => 'review', 'numberposts' => 24, 'has_password' => false, 'update_post_term_cache' => false ) ) );
	foreach ( array_diff( $films, array_slice( $films, 0, 1 ) ) as $tt ) {
		$still = lunara_scene_chosen( $tt );
		if ( $still ) {
			return $still;
		}
	}
	return lunara_scene( LUNARA_SCENES_OWN['doors'][0] );
}

/** @return array<string,mixed> The film that won Best Picture last. Its own still stands ready; after the next ceremony the Oscars Ledger brings the new one. */
function lunara_scene_best_picture() {
	$own = LUNARA_SCENES_OWN['doors'][2];
	$tt  = is_callable( array( 'AAT_Read_API', 'lead_film' ) ) ? (string) AAT_Read_API::lead_film( 'category', 'best-picture' ) : '';
	$new = 0 === strpos( $own, $tt . ' ' ) ? array() : lunara_scene_chosen( $tt );
	return $new ? $new : lunara_scene( $own );
}

/* ----------------------------------------------------- Words of a page ---- */

/**
 * The words of a page with the scenes that its editor marked.
 *
 * @param string              $html The words, as the page prints them.
 * @param array<string,mixed> $args lunara_render_scenes(), and `before`: HTML that stands above the words.
 * @return string
 */
function lunara_render_scene_words( $html, $args = array() ) {
	$cut = lunara_scenes_split( $html, 'lunara_scene' );
	return lunara_render_scenes( ( $args['before'] ?? '' ) . $cut['html'], $cut['scenes'], $args );
}

/**
 * A whole page of words with scenes: its title, and its words. When a mail address stands among them, as on Contact, that
 * address is what the page is for, and it is large.
 *
 * @param string $title Title of the page.
 * @param string $html  The words, as the page prints them.
 * @return string
 */
function lunara_render_scene_page( $title, $html ) {
	$cut = lunara_scenes_split( $html, 'lunara_scene' );
	return lunara_render_scenes( '<h1>' . esc_html( $title ) . '</h1>' . $cut['html'], $cut['scenes'], array( 'class' => false !== strpos( $cut['html'], 'lunara-scenes-mail' ) ? 'is-contact' : 'is-prose', 'first' => true ) );
}

/** @return bool Whether an editor marked words in this text. */
function lunara_scenes_are_marked( $text ) {
	return (bool) preg_match( '/<span\b[^>]*\bclass="(?:[^"]* )?' . LUNARA_SCENES_MARK . '[ "]/', (string) $text );
}

/**
 * A group of blocks that holds the words of About or of the policy, or has the style "Film scenes", shows them as scenes.
 *
 * @param string $html  The group, as WordPress prints it.
 * @param array  $block The block.
 * @return string
 */
function lunara_scenes_group( $html, $block ) {
	$classes = explode( ' ', (string) ( $block['attrs']['className'] ?? '' ) );
	if ( ! array_intersect( array( 'lunara-about-words', 'lunara-policy-prose', 'is-style-lunara-scenes' ), $classes ) || ! preg_match( '#^\s*<(\w+)\b[^>]*>(.*)</\1>\s*$#s', $html, $inner ) ) {
		return $html;
	}
	return lunara_render_scene_words( $inner[2], array( 'class' => in_array( 'lunara-policy-prose', $classes, true ) ? 'is-prose is-rules' : 'is-prose' ) );
}
add_filter( 'render_block_core/group', 'lunara_scenes_group', 10, 2 );

/** Any group on any page can have the style. */
function lunara_scenes_style() {
	register_block_style( 'core/group', array( 'name' => 'lunara-scenes', 'label' => __( 'Film scenes', 'lunara-film' ) ) );
}
add_action( 'init', 'lunara_scenes_style', 102 );

/* ---------------------------------------------- The style and the script ---- */

/** @return bool Whether the page that starts now has scenes, so that their stylesheet is in the head. */
function lunara_scenes_are_on_page() {
	$post = is_page() ? get_queried_object() : null;
	return $post instanceof WP_Post
		&& ( in_array( lunara_page_canvas_kind( $post->ID ), array( 'about', 'policy' ), true ) || lunara_scenes_are_marked( $post->post_content ) || false !== strpos( $post->post_content, 'is-style-lunara-scenes' ) );
}

/** Print the stylesheet after the theme's own rules for headings and links. */
function lunara_scenes_head() {
	if ( lunara_scenes_are_on_page() ) {
		lunara_print_cacheable_stylesheet( 'lunara-scenes', 'assets/css/lunara-scenes.css' );
	}
}
add_action( 'wp_head', 'lunara_scenes_head', 1011 );

/** The stylesheet and the script. Each part of a page asks for them when it prints. */
function lunara_scenes_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-scenes.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-scenes', 'done' ) ) {
		wp_enqueue_style( 'lunara-scenes', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-scenes.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-scenes', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-scenes', 'strategy', 'defer' );
	}
}
