<?php
/**
 * The page of one Journal article (5.14.0): its picture opens the page, and its story and
 * the next headlines end it (inc/journal-stories.php).
 *
 * The picture has the same place as in the list of headlines, so it stays there when a
 * reader opens the article. An article without a picture opens with its words, and so does
 * one whose picture stands in its text.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The picture that opens an article. Its own point of view counts first, then the one of
 * Site Studio, which can also ask for the whole picture.
 *
 * @param int $id Article.
 * @return array<string,mixed> lunara_headline_art(), empty without a picture.
 */
function lunara_article_art( $id ) {
	$art = lunara_headline_art( $id );
	if ( 'text' === ( $art['from'] ?? '' ) ) {
		return array();
	}
	if ( $art && 'contain' === get_theme_mod( 'lunara_journal_single_image_fit', 'cover' ) ) {
		$art['whole'] = true;
	}
	$all = array( absint( get_theme_mod( 'lunara_journal_single_image_position_x', 50 ) ), absint( get_theme_mod( 'lunara_journal_single_image_position_y', 50 ) ) );
	if ( $art && array( .5, .3 ) === array( $art['x'], $art['y'] ) && array( 50, 50 ) !== $all ) {
		$art['x'] = min( 100, $all[0] ) / 100;
		$art['y'] = min( 100, $all[1] ) / 100;
	}
	return $art;
}

/**
 * The lines under the title of an article, as its editor wrote them.
 *
 * @param int $id Article.
 * @return string '' without them, and when they are only the start of the text, because a reader reads that next.
 */
function lunara_article_deck( $id ) {
	$note = lunara_get_journal_signal_note( $id );
	$deck = lunara_headline_lines( $note, mb_strlen( $note ) );
	return '' === $deck || 0 === mb_stripos( lunara_headline_text( get_post( $id ) ), $deck ) ? '' : $deck;
}

/**
 * The subjects of an article as one line of links.
 *
 * @param int $id Article.
 * @return string '' without one.
 */
function lunara_article_subjects( $id ) {
	$links = array();
	foreach ( array( lunara_get_journal_primary_classification_terms( $id ), get_the_terms( $id, 'journal_topic' ), get_the_tags( $id ) ) as $terms ) {
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				$links[ $term->name ] = '<li><a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a></li>';
			}
		}
	}
	return $links ? '<nav class="lunara-journal-subjects" aria-label="' . esc_attr__( 'Subjects of this article', 'lunara-film' ) . '"><ul role="list">' . implode( '', $links ) . '</ul></nav>' : '';
}
