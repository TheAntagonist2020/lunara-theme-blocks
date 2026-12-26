<?php
/**
 * The headlines of the Journal (5.14.0): articles as large headlines, and beside them
 * one picture that follows the reader.
 *
 * The Journal page opens with its newest articles this way. Below them stands every
 * headline of the Journal, by month, with a search. Home shows the same headlines in the
 * place of its Journal list, and a block puts them on any page.
 *
 * Everything is in the page: the words, the links and the pictures. The script
 * (assets/js/lunara-headlines.js) only says which headline the reader looks at. Without
 * it the first picture stays, and every headline is there. A second one
 * (assets/js/lunara-headlines-change.js) keeps the picture while the article opens.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_HEADLINES_BLOCK = 'lunara/journal-headlines';

/** How many letters the lines under a headline can have. */
const LUNARA_HEADLINES_DECK = 230;

/** The most headlines that open the Journal page. Site Studio says how many. */
const LUNARA_HEADLINES_MOST = 12;

/* ----------------------------------------------------------- One article ---- */

/**
 * What a list says about one article, or about a review that belongs to its story.
 *
 * @param WP_Post $post Article or review.
 * @return array<string,mixed> Plain text, except `stars`, which is HTML. lunara_headline_art() for the picture.
 */
function lunara_headline( $post ) {
	$id   = (int) $post->ID;
	$line = array(
		'id'    => $id,
		'title' => lunara_headline_words( get_the_title( $post ) ),
		'url'   => (string) get_permalink( $post ),
		'date'  => (string) get_the_date( lunara_headline_year( $post, 'F j', 'F j, Y' ), $post ),
		'day'   => (string) get_the_date( 'Y-m-d', $post ),
	);
	if ( 'review' === $post->post_type ) {
		$score = lunara_get_review_display_meta( $id, '_lunara_score' );
		return $line + array(
			'notes' => array( __( 'Review', 'lunara-film' ) ),
			'stars' => is_numeric( $score ) && $score > 0 ? wp_kses_post( lunara_render_stars( $score ) ) : '',
			'deck'  => '',
			'art'   => lunara_headline_still( $id ),
		);
	}
	return $line + array(
		'notes' => lunara_headline_notes( $id ),
		'stars' => '',
		'deck'  => lunara_headline_deck( $post ),
		'art'   => lunara_headline_art( $id ),
	);
}

/** @return string One of 2 formats of a date: with its year when that is not the year we have now. */
function lunara_headline_year( $post, $now, $other ) {
	return wp_date( 'Y' ) === get_the_date( 'Y', $post ) ? $now : $other;
}

/** @return string Text without tags and entities, with the apostrophes and dashes of a book. */
function lunara_headline_words( $html ) {
	$read = static fn( $words ) => html_entity_decode( $words, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', $read( wptexturize( $read( wp_strip_all_tags( (string) $html, true ) ) ) ) ) );
}

/** @return string[] What a reader wants to know before a tap: the kind of article, and whether it has a trailer. */
function lunara_headline_notes( $id ) {
	$type  = trim( (string) lunara_get_dispatch_type_label( $id ) );
	$notes = in_array( $type, array( '', 'Journal', 'Dispatch', 'News' ), true ) ? array() : array( $type );
	if ( lunara_post_has_trailer( $id ) && 'Trailer' !== $type ) {
		$notes[] = __( 'Trailer', 'lunara-film' );
	}
	return $notes;
}

/**
 * The first whole sentences of a text.
 *
 * @param string $text Plain text.
 * @param int    $most The most letters.
 * @return string '' when not even the first sentence fits.
 */
function lunara_headline_sentences( $text, $most ) {
	// A sentence does not end after an initial or a short form of a word.
	$parts = preg_split( '/(?<!\b[A-Z]\.|\bMr\.|\bMs\.|\bMrs\.|\bDr\.|\bSt\.|\bJr\.|\bSr\.|\bvs\.|\bVol\.|\bNo\.)(?<=[.!?…]|[.!?…]["”’)\]])\s+(?=["“‘(\[]*[\p{Lu}\d$])/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$whole = '';
	foreach ( $parts ? $parts : array() as $part ) {
		$more = trim( $whole . ' ' . $part );
		if ( mb_strlen( $more ) > $most || ! preg_match( '/[.!?…]["”’)\]]*$/u', $part ) ) {
			break;
		}
		$whole = $more;
	}
	return $whole;
}

/**
 * The words that an author wrote for a place, or their first whole sentences when they are too long for it or when a
 * program cut them.
 *
 * @param string $html The words.
 * @param int    $most The most letters.
 * @return string
 */
function lunara_headline_lines( $html, $most ) {
	$words = lunara_headline_words( $html );
	$whole = (string) preg_replace( '/\s*(?:…|\.\.\.|\[…\])$/u', '', $words );
	return $whole === $words && mb_strlen( $words ) <= $most ? $words : lunara_headline_sentences( $whole, $most );
}

/**
 * The lines under a headline: the ones that also stand under the title of the article, the excerpt, or the start of the
 * text. They are always whole sentences.
 *
 * @param WP_Post $post Article.
 * @return string
 */
function lunara_headline_deck( $post ) {
	foreach ( array( lunara_get_journal_field_value( $post->ID, 'journal_deck', '_lunara_journal_signal_note' ), $post->post_excerpt, lunara_headline_text( $post ) ) as $words ) {
		$lines = lunara_headline_lines( $words, LUNARA_HEADLINES_DECK );
		if ( '' !== $lines ) {
			return $lines;
		}
	}
	return '';
}

/** @return string The paragraphs of an article as one plain text. */
function lunara_headline_text( $post ) {
	$html = strip_shortcodes( (string) $post->post_content );
	$html = false === stripos( $html, '<p' ) ? wpautop( $html ) : $html;
	preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $html, $found );
	$text = array_filter( array_map( 'lunara_headline_words', $found[1] ), static fn( $line ) => '' !== $line && ! preg_match( '#^https?://\S+$#', $line ) );
	return implode( ' ', $text );
}

/**
 * The picture of an article, around the point that its editor chose.
 *
 * @param int $id Article.
 * @return array<string,mixed> lunara_calls_art(), with `whole` for a picture that must not be cut. Empty without one.
 */
function lunara_headline_art( $id ) {
	$art = lunara_headline_upload( $id );
	return $art ? $art : lunara_stories_picture( $id );
}

/** @return array<string,mixed> The still of a reviewed film, as lunara_headline_art(). */
function lunara_headline_still( $review_id ) {
	$still = lunara_debrief_stage_still( lunara_get_review_imdb_title_id( $review_id ), $review_id );
	return $still ? lunara_calls_art( $still['src'], $still['width'] ?? 0, $still['height'] ?? 0 ) + array( 'whole' => false ) : array();
}

/** @return array<string,mixed> The picture that an editor gave the article, as lunara_headline_art(). */
function lunara_headline_upload( $id ) {
	$picture = (int) ( lunara_get_journal_visual_context( $id )['attachment_id'] ?? 0 );
	$art     = lunara_calls_upload( $picture );
	if ( ! $art ) {
		return array();
	}
	$framing = lunara_get_post_image_framing( $id, 'journal_hero', $picture );
	if ( ! empty( $framing['has_crop'] ) ) { // The part that an editor cut out. Its point of view is its middle.
		return lunara_calls_art( $framing['crop_url'], $framing['crop_width'], $framing['crop_height'] ) + array( 'whole' => false );
	}
	return lunara_headline_framed( $art, ! empty( $framing['has_custom'] ) ? $framing : array() );
}

/**
 * A picture with the point of view that an editor gave it.
 *
 * @param array<string,mixed> $art     lunara_calls_art().
 * @param array<string,mixed> $framing `focal_x` and `focal_y` from 0 to 100, `zoom` from 100, and `fit`.
 * @return array<string,mixed> $art with `whole` and `zoom`.
 */
function lunara_headline_framed( $art, $framing ) {
	$point = array( (int) ( $framing['focal_x'] ?? 50 ), (int) ( $framing['focal_y'] ?? 30 ) );
	if ( array( 50, 30 ) !== $point ) { // Each save stores these 2. They are nobody's choice.
		list( $art['x'], $art['y'] ) = array( $point[0] / 100, $point[1] / 100 );
	}
	$art['whole'] = ! empty( $art['whole'] ) || in_array( $framing['fit'] ?? '', array( 'contain', 'full' ), true );
	$art['zoom']  = max( 100, (int) ( $framing['zoom'] ?? 100 ) ) / 100;
	return $art;
}

/**
 * What an editor gave an article in Carousel Studio: other words, another picture, or another point of view.
 *
 * @param array<string,mixed> $slide One slide of lunara_home_carousel_settings().
 * @return array<string,mixed> A part of lunara_headline().
 */
function lunara_headline_own( $slide ) {
	$kicker = lunara_headline_words( $slide['kicker'] );
	$art    = $slide['image_id'] ? lunara_calls_upload( $slide['image_id'] ) : array();
	$art    = $art ? $art : lunara_headline_art( $slide['post_id'] );
	return array_filter(
		array(
			'title' => lunara_headline_words( $slide['headline'] ),
			'deck'  => lunara_headline_words( $slide['excerpt'] ),
			'notes' => '' !== $kicker ? array( $kicker ) : array(),
			'art'   => $art ? lunara_headline_framed( $art, $slide ) : array(),
		)
	);
}

/**
 * How a picture stands beside the headlines.
 *
 * @param array<string,mixed> $art lunara_headline_art().
 * @return string `wide` fills the screen, `tall` is upright and as high as the screen, `print` is whole, in its own
 *                size at most. A `face` is a `print` on a wide screen, and fills the narrow picture of a phone.
 */
function lunara_headline_shape( $art ) {
	if ( 'face' === ( $art['from'] ?? '' ) ) {
		return 'face';
	}
	if ( ! $art['whole'] && $art['ratio'] < 1.15 && $art['height'] >= 1000 ) {
		return 'tall';
	}
	return $art['whole'] || $art['ratio'] < 1.15 || $art['width'] < 1100 || $art['height'] < 480 ? 'print' : 'wide';
}

/* --------------------------------------------------------- The headlines ---- */

/**
 * Print headlines with their picture.
 *
 * @param array<string,mixed> $args {
 *     @type array  $groups Lists of headlines, one below the other. Each has `posts`, and it can have `title` for a
 *                          heading, `tag` for its kind and `note` for a line below it, `thread` for one story in the order
 *                          of time, `here` for the ID of the article that the reader has open, `own` with words and pictures for this place (ID => a part of
 *                          lunara_headline()), and `link` with the label and the address of a last line.
 *     @type string $name   What a screen reader calls the section when its first list has no heading.
 *     @type string $class  More classes for the section.
 *     @type string $slot   The Site Studio section it stands for.
 *     @type bool   $first  Whether the headlines open the page.
 * }
 * @return string '' without an article.
 */
function lunara_render_headlines( $args ) {
	$groups = array_values( array_filter( $args['groups'], static fn( $group ) => ! empty( $group['posts'] ) ) );
	if ( ! $groups ) {
		return '';
	}
	$first    = ! empty( $args['first'] );
	$id       = wp_unique_id( 'lunara-headlines-' );
	$titled   = '' !== trim( (string) ( $groups[0]['title'] ?? '' ) );
	$pictures = '';
	$lists    = '';
	$place    = 0;
	foreach ( $groups as $number => $group ) {
		$title  = trim( (string) ( $group['title'] ?? '' ) );
		$tag    = $group['tag'] ?? 'h2';
		$lists .= '' !== $title ? "<{$tag} class=\"lunara-headlines-title\"" . ( $number ? '' : ' id="' . esc_attr( $id ) . '"' ) . '>' . esc_html( $title ) . "</{$tag}>" : '';
		$lists .= empty( $group['note'] ) ? '' : '<p class="lunara-headlines-note">' . esc_html( $group['note'] ) . '</p>';
		$lists .= '<ol class="lunara-headlines-list' . ( empty( $group['thread'] ) ? '' : ' is-thread' ) . '" role="list">';
		foreach ( $group['posts'] as $post ) {
			$line      = array_merge( lunara_headline( $post ), $group['own'][ $post->ID ] ?? array() );
			$pictures .= lunara_headline_picture( $line, $place, $first );
			$lists    .= lunara_headline_line( $line, '' !== $title && 'h2' === $tag ? 'h3' : 'h2', ! $place, (int) ( $group['here'] ?? 0 ) === $line['id'] );
			++$place;
		}
		$lists .= '</ol>';
		if ( ! empty( $group['link'][1] ) ) {
			$lists .= '<p class="lunara-headlines-more"><a href="' . esc_url( $group['link'][1] ) . '">' . esc_html( $group['link'][0] ) . '</a></p>';
		}
	}
	lunara_headlines_assets();

	return '<section class="lunara-headlines' . ( empty( $args['class'] ) ? '' : ' ' . esc_attr( $args['class'] ) ) . '" data-lunara-headlines'
		. ( empty( $args['slot'] ) ? '' : ' data-lunara-site-studio-section="' . esc_attr( $args['slot'] ) . '"' )
		. ( $titled ? ' aria-labelledby="' . esc_attr( $id ) . '"' : ' aria-label="' . esc_attr( $args['name'] ?? __( 'Newest articles', 'lunara-film' ) ) . '"' )
		. '><div class="lunara-headlines-screen">' . $pictures . '</div><div class="lunara-headlines-lists"' . ( $first ? ' id="lunara-journal-opening"' : '' ) . '>' . $lists . '</div></section>';
}

/**
 * One headline of a list.
 *
 * @param array<string,mixed> $line lunara_headline().
 * @param string              $tag  Its heading: h2, or h3 under the heading of its list.
 * @param bool                $on   Whether the page opens on it.
 * @param bool                $here Whether the reader has this article open.
 * @return string
 */
function lunara_headline_line( $line, $tag, $on, $here ) {
	$facts = '<time datetime="' . esc_attr( $line['day'] ) . '">' . esc_html( $line['date'] ) . '</time>';
	foreach ( $here ? array( __( 'You are here', 'lunara-film' ) ) : $line['notes'] as $note ) {
		$facts .= '<span>' . esc_html( $note ) . '</span>';
	}
	$words = '<span class="lunara-headlines-facts">' . $facts . ( $here ? '' : $line['stars'] ) . '</span>'
		. "<{$tag} class=\"lunara-headlines-words\">" . esc_html( $line['title'] ) . "</{$tag}>"
		. ( '' !== $line['deck'] && $line['art'] ? '<span class="lunara-headlines-deck">' . esc_html( $line['deck'] ) . '</span>' : '' );

	return '<li class="lunara-headlines-line' . ( $on ? ' is-on' : '' ) . ( $here ? ' is-here"><div aria-current="page">' . $words . '</div>' : '"><a href="' . esc_url( $line['url'] ) . '">' . $words . '</a>' ) . '</li>';
}

/**
 * The picture of one headline. An article without a picture has its first sentences in
 * large letters in that place.
 *
 * @param array<string,mixed> $line  lunara_headline().
 * @param int                 $place Its place in the list, from 0.
 * @param bool                $first Whether the headlines open the page.
 * @param string              $alt   What the picture shows. Beside a headline it says nothing more than the headline.
 * @return string
 */
function lunara_headline_picture( $line, $place, $first, $alt = '' ) {
	$on = $place ? '' : ' is-on is-near';
	if ( ! $line['art'] ) {
		return '<div class="lunara-headlines-picture is-words' . $on . '" aria-hidden="true"><p>' . esc_html( $line['deck'] ) . '</p></div>';
	}
	$shape = lunara_headline_shape( $line['art'] );
	$sizes = array(
		'wide'  => '(min-aspect-ratio: 11/10) 76vw, 100vw',
		'tall'  => sprintf( '(min-aspect-ratio: 11/10) %dvh, 100vw', ceil( 100 * $line['art']['ratio'] ) ),
		'print' => '(min-aspect-ratio: 11/10) 40vw, 100vw',
		'face'  => sprintf( '(min-aspect-ratio: 11/10) %dvh, 100vw', ceil( 74 * $line['art']['ratio'] ) ),
	);
	$load  = $first && ! $place ? ' loading="eager" fetchpriority="high" class="lunara-headlines-image skip-lazy no-lazy"' : ' loading="lazy" class="lunara-headlines-image"';
	$image = lunara_calls_image( $line['art'], $sizes[ $shape ], array( 480, 768, 1080, 1440, 1920, 2560, 3200 ) );
	$image = $first && ! $place ? str_replace( ' decoding="async"', ' decoding="sync"', $image ) : $image; // It comes together with its words.
	return '<figure class="lunara-headlines-picture is-' . $shape . $on . '"><img alt="' . esc_attr( $alt ) . '"' . $image . $load . '></figure>';
}

/* ------------------------------------------------------- Every headline ---- */

/** How many headlines stand open at first. The months before them open with a tap. */
const LUNARA_HEADLINES_OPEN = 20;

/**
 * The names of the stories, and every headline of the Journal by month, with a search that
 * works while a reader types. Without the script it is the search of the site.
 *
 * @param string $story The story that this page shows, or ''.
 * @return string '' without an article.
 */
function lunara_render_headlines_index( $story = '' ) {
	$posts = lunara_headlines_newest( -1, true );
	if ( ! $posts ) {
		return '';
	}
	$looks  = (string) ( lunara_stories_state()['list'] ?? '' );
	$months = array();
	foreach ( $posts as $post ) {
		$months[ get_the_date( 'Y-m', $post ) ][] = $post;
	}
	$shown = 0;
	$lists = '';
	foreach ( $months as $of_month ) {
		$lists .= '<details class="lunara-index-month"' . ( $shown < LUNARA_HEADLINES_OPEN ? ' open' : '' ) . '><summary><h3>' . esc_html( get_the_date( lunara_headline_year( $of_month[0], 'F', 'F Y' ), $of_month[0] ) ) . '</h3><span>'
			. esc_html( number_format_i18n( count( $of_month ) ) ) . '</span></summary><ol role="list">';
		foreach ( $of_month as $post ) {
			$lists .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '" data-look="' . (int) $post->ID . '"><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( get_the_date( 'j', $post ) ) . '</time> <span>'
				. esc_html( lunara_headline_words( get_the_title( $post ) ) ) . '</span></a></li>';
		}
		$lists .= '</ol></details>';
		$shown += count( $of_month );
	}
	lunara_headlines_assets();
	$count = count( $posts );
	$field = wp_unique_id( 'lunara-index-' );

	return '<section class="lunara-headlines is-index is-page" data-lunara-index' . ( '' !== $looks ? ' data-looks="' . esc_url( lunara_stories_folder()[1] . '/' . $looks ) . '"' : '' ) . ' aria-labelledby="' . esc_attr( $field ) . '-title">'
		. '<div class="lunara-headlines-screen" aria-hidden="true"></div><div class="lunara-headlines-lists">'
		. lunara_stories_names( $story )
		/* translators: %s: number of articles. */
		. '<h2 class="lunara-headlines-title" id="' . esc_attr( $field ) . '-title">' . esc_html( sprintf( _n( '%s headline', 'All %s headlines', $count, 'lunara-film' ), number_format_i18n( $count ) ) ) . '</h2>'
		. '<form class="lunara-index-search" role="search" method="get" action="' . esc_url( lunara_search_command_url() ) . '"><label class="screen-reader-text" for="' . esc_attr( $field ) . '">' . esc_html__( 'Search the headlines', 'lunara-film' ) . '</label>'
		. '<input id="' . esc_attr( $field ) . '" type="search" name="q" placeholder="' . esc_attr__( 'Search the headlines', 'lunara-film' ) . '" autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="search">'
		. '<p class="lunara-index-found" hidden><span role="status" data-one="' . esc_attr__( '1 headline', 'lunara-film' ) . '" data-many="' . /* translators: %s: number of headlines. */ esc_attr__( '%s headlines', 'lunara-film' ) . '" data-none="' . esc_attr__( 'No headline has these words.', 'lunara-film' ) . '"></span> <button type="submit">'
		. esc_html__( 'Search the articles too', 'lunara-film' ) . '</button></p></form>'
		. $lists . '</div></section>';
}

/* ------------------------------------------------------- Where they stand ---- */

/** How many headlines Home shows. */
const LUNARA_HEADLINES_HOME = 5;

/**
 * The Journal list of Home, which is also the block lunara/journal-lane: the newest articles, or the ones that an
 * editor put there with Carousel Studio.
 *
 * @return string
 */
function lunara_render_homepage_journal_lane() {
	$studio = lunara_home_carousel_settings( 'journal' );
	$own    = array();
	$title  = '';
	if ( empty( $studio['adopted'] ) ) {
		$posts = lunara_home_dispatches_query( LUNARA_HEADLINES_HOME )->posts;
	} else {
		$title = trim( (string) $studio['heading'] );
		$posts = array_map( 'get_post', array_column( lunara_home_carousel_slides( 'journal' ), 'post_id' ) );
		if ( 'manual' === $studio['mode'] ) {
			$own = array_map( 'lunara_headline_own', array_column( $studio['slides'], null, 'post_id' ) );
		} elseif ( count( $posts ) > 1 ) {
			$top   = lunara_home_masthead_story_id(); // The top of the page shows this article already.
			$posts = array_filter( $posts, static fn( $post ) => $post->ID !== $top );
		}
	}
	$title = '' !== $title ? $title : lunara_theme_mod_text( 'lunara_home_dispatch_heading', 'Fresh movement from the Lunara Film Journal' );
	$title = 'News, Reactions, and the Lunara Journal' === $title ? 'Fresh movement from the Lunara Film Journal' : $title; // The first default of this setting can still be stored.
	return lunara_render_headlines(
		array(
			'class'  => 'is-home lunara-home-section lunara-home-slot-dispatch',
			'slot'   => 'dispatch',
			'groups' => array(
				array(
					'title' => $title,
					'posts' => array_slice( $posts, 0, LUNARA_HEADLINES_HOME ),
					'own'   => $own,
					'link'  => array( lunara_theme_mod_text( 'lunara_home_dispatch_button_label', __( 'Open the Journal', 'lunara-film' ) ), lunara_home_dispatch_archive_url() ),
				),
			),
		)
	);
}

/**
 * The headlines as a block, on any page: the newest articles, or one story.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_journal_headlines( $attrs = array() ) {
	$slug  = lunara_section_text( $attrs, 'story' );
	$parts = '' !== $slug ? lunara_stories_parts( $slug ) : array();
	$group = $parts ? array(
		'title'  => lunara_section_text( $attrs, 'title', lunara_stories_state()['stories'][ $slug ][0] ),
		'posts'  => $parts,
		'thread' => true,
	) : array(
		'title' => lunara_section_text( '' === $slug ? $attrs : array(), 'title', __( 'New in the Journal', 'lunara-film' ) ), // The title of a story that is gone does not stand over other articles.
		'posts' => lunara_headlines_newest( LUNARA_HEADLINES_HOME ),
	);
	return lunara_render_headlines(
		array(
			'class'  => 'is-block lunara-home-section',
			'groups' => array( $group + array( 'link' => array( __( 'Open the Journal', 'lunara-film' ), (string) get_post_type_archive_link( 'journal' ) ) ) ),
		)
	);
}

/** @return array<string,string> What the block can show, for the editor. */
function lunara_headlines_choices() {
	$choices = array( '' => __( 'The newest articles', 'lunara-film' ) );
	foreach ( lunara_stories_state()['stories'] ?? array() as $slug => list( $name, $articles, $reviews ) ) {
		/* translators: 1: a person or a film, 2: number of articles and reviews. */
		$choices[ $slug ] = sprintf( __( '%1$s (%2$s parts)', 'lunara-film' ), $name, number_format_i18n( min( LUNARA_STORIES_MOST, count( $articles ) + count( $reviews ) ) ) );
	}
	asort( $choices );
	return array( '' => $choices[''] ) + $choices;
}

/**
 * The newest articles.
 *
 * @param int  $count How many, or -1 for all.
 * @param bool $bare  Whether their titles, dates and addresses are enough.
 * @return WP_Post[]
 */
function lunara_headlines_newest( $count, $bare = false ) {
	return get_posts(
		array(
			'post_type'              => 'journal',
			'post_status'            => 'publish',
			'numberposts'            => $count,
			'has_password'           => false,
			'update_post_meta_cache' => ! $bare,
			'update_post_term_cache' => ! $bare,
		)
	);
}

/**
 * Whether the Journal page opens with its headlines: its first page, in its own order,
 * unless they already stand there as a block. Every other list keeps its cards.
 *
 * @return bool
 */
function lunara_headlines_open_archive() {
	if ( ! lunara_journal_archive_studio_is_gallery_request() || 'date_desc' !== lunara_get_editorial_archive_sort() ) {
		return false;
	}
	$canvas = lunara_archive_canvas_post( 'journal' );
	return ! ( $canvas && has_block( LUNARA_HEADLINES_BLOCK, $canvas ) );
}

/** @return bool Whether the page that starts now shows headlines, so that their stylesheet is in the head. */
function lunara_headlines_are_on_page() {
	if ( is_singular( 'journal' ) || lunara_headlines_open_archive() || ( is_front_page() && ( lunara_home_uses_block_composition() || lunara_home_section_is_enabled( 'dispatch' ) ) ) ) {
		return true;
	}
	$post = is_singular() ? get_queried_object() : null;
	foreach ( array( 'review', 'journal' ) as $type ) {
		if ( is_post_type_archive( $type ) ) {
			$post = lunara_archive_canvas_post( $type );
		}
	}
	return $post instanceof WP_Post && has_block( LUNARA_HEADLINES_BLOCK, $post );
}

/** The stylesheet and the script. Headlines in a template or a widget ask for them when they print. */
function lunara_headlines_assets() {
	$style = lunara_resolve_theme_asset( 'assets/css/lunara-headlines.css' );
	if ( ! empty( $style['uri'] ) && ! wp_style_is( 'lunara-headlines', 'done' ) ) {
		wp_enqueue_style( 'lunara-headlines', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-headlines.js' );
	if ( ! empty( $script['uri'] ) ) {
		wp_enqueue_script( 'lunara-headlines', $script['uri'], array( 'lunara-page-lifecycle' ), lunara_theme_asset_version( $script['path'] ), true );
		wp_script_add_data( 'lunara-headlines', 'strategy', 'defer' );
	}
}

/**
 * Print the stylesheet after the theme's own rules for sections, headings and links, and the script that has to be there
 * before the page shows: with it the picture of a headline stays while its article opens.
 */
function lunara_headlines_head() {
	if ( ! lunara_headlines_are_on_page() ) {
		return;
	}
	lunara_print_cacheable_stylesheet( 'lunara-headlines', 'assets/css/lunara-headlines.css' );
	if ( is_singular( 'journal' ) || lunara_headlines_open_archive() ) {
		echo '<link rel="expect" href="#lunara-journal-opening" blocking="render">' . "\n"; // The page shows when its first words are there, so a change from another page finds them.
	}
	$change = lunara_resolve_theme_asset( 'assets/js/lunara-headlines-change.js' );
	if ( ! empty( $change['path'] ) ) {
		wp_print_inline_script_tag( (string) file_get_contents( $change['path'] ), array( 'data-jetpack-boost' => 'ignore' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of the theme.
	}
}
add_action( 'wp_head', 'lunara_headlines_head', 1011 );

/** The same rules in the editor canvas, for a page that does not show the headlines yet. */
function lunara_headlines_editor_style() {
	$style = is_admin() ? lunara_resolve_theme_asset( 'assets/css/lunara-headlines.css' ) : array();
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-headlines', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'enqueue_block_assets', 'lunara_headlines_editor_style', 41 );
