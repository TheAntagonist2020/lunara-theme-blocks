<?php
/**
 * Scenes: the words of a page beside one large film still, and the still changes with the words.
 *
 * About, the editorial policy and Contact are written like this. An editor marks the first words that a film belongs to
 * (the button "Film scene", inc/page-scenes-editor.php), and its still stays until the next mark. The words stay as they
 * were written. Only a paragraph that names 3 films has 3 lines, one for each scene.
 *
 * Everything is in the page: the words, the links and the stills. The script (assets/js/lunara-scenes.js) only says which
 * words the reader looks at. Without it the first still stays, and all words are bright.
 *
 * This file only draws. inc/page-scenes-films.php knows the films. A `$film` is lunara_calls_art(), and `film`
 * (its title), `year`, and `url` when this site has a page about it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The class of the words that an editor marked. Their `data-scene` is a text for lunara_scene(). */
const LUNARA_SCENES_MARK = 'lunara-scene';

/* ------------------------------------------------------------- The words ---- */

/**
 * Split the words of a page where a new scene starts.
 *
 * @param string   $html The words, as the page prints them.
 * @param callable $read A `data-scene` => its scene, or an empty array when it has no picture. Then no scene starts there.
 * @return array{html:string,scenes:array<int,array<string,mixed>>} The same words, each part with the number of its scene. Words before the first mark have the first scene.
 */
function lunara_scenes_split( $html, $read ) {
	$page   = new DOMDocument();
	$before = libxml_use_internal_errors( true );
	$page->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $before );

	$scenes = array();
	$now    = '';
	$out    = '';
	foreach ( lunara_scenes_blocks( $page->getElementsByTagName( 'body' )->item( 0 ) ) as $block ) {
		$lines = in_array( $block->nodeName, array( 'ul', 'ol' ), true ) ? iterator_to_array( $block->childNodes ) : array( $block );
		foreach ( $lines as $line ) {
			if ( $line instanceof DOMElement ) {
				lunara_scenes_number( $line, lunara_scenes_starts( $line, $read, $scenes, $now ), count( $scenes ) );
			}
		}
		$out .= $page->saveHTML( $block );
	}
	return array( 'html' => $out, 'scenes' => $scenes );
}

/**
 * The paragraphs, headings and lists of a text. The groups around them only held them together.
 *
 * @param DOMNode|null $parent The text.
 * @return DOMElement[]
 */
function lunara_scenes_blocks( $parent ) {
	$blocks = array();
	foreach ( $parent ? iterator_to_array( $parent->childNodes ) : array() as $node ) {
		if ( $node instanceof DOMText && '' !== trim( $node->data ) ) { // Words without a paragraph.
			$node = $parent->insertBefore( $node->ownerDocument->createElement( 'p' ), $node );
			$node->appendChild( $node->nextSibling );
		}
		if ( $node instanceof DOMElement ) {
			$blocks = array_merge( $blocks, lunara_scenes_has( $node, 'wp-block-group' ) ? lunara_scenes_blocks( $node ) : array( $node ) );
		}
	}
	return $blocks;
}

/** @return bool Whether an element has a class. */
function lunara_scenes_has( $node, $name ) {
	return in_array( $name, explode( ' ', $node->getAttribute( 'class' ) ), true );
}

/** Add a class to an element. */
function lunara_scenes_class( $node, $name ) {
	$node->setAttribute( 'class', trim( $node->getAttribute( 'class' ) . ' ' . $name ) );
}

/**
 * Where new scenes start in one line of the text. The marks leave the page here: a reader does not need them.
 *
 * @param DOMElement                     $line   Paragraph, heading or item of a list.
 * @param callable                       $read   As lunara_scenes_split().
 * @param array<int,array<string,mixed>> $scenes All scenes until now. New ones join.
 * @param string                         $now    What the last mark said.
 * @return DOMNode[] Children of the line, in their order. One for each new scene.
 */
function lunara_scenes_starts( $line, $read, &$scenes, &$now ) {
	$starts = array();
	foreach ( iterator_to_array( $line->getElementsByTagName( 'span' ) ) as $mark ) {
		if ( ! lunara_scenes_has( $mark, LUNARA_SCENES_MARK ) ) {
			continue;
		}
		$says  = trim( $mark->getAttribute( 'data-scene' ) );
		$child = $mark->firstChild;
		while ( $mark->firstChild ) {
			$mark->parentNode->insertBefore( $mark->firstChild, $mark );
		}
		$mark->parentNode->removeChild( $mark );
		while ( $child && $child->parentNode !== $line ) {
			$child = $child->parentNode;
		}
		if ( ! $child || $says === $now || in_array( $child, $starts, true ) ) { // The film that stands there already stays.
			continue;
		}
		$scene = $read( $says );
		if ( $scene ) {
			$scenes[] = $scene;
			$starts[] = $child;
			$now      = $says;
		}
	}
	return $starts;
}

/**
 * Give a line the number of its scene. When scenes start inside it, each one has a line of its own.
 *
 * @param DOMElement $line   Paragraph, heading or item of a list.
 * @param DOMNode[]  $starts lunara_scenes_starts().
 * @param int        $count  How many scenes the page has until here.
 */
function lunara_scenes_number( $line, $starts, $count ) {
	$number = $count - count( $starts );
	$first  = $starts ? $starts[0]->previousSibling : null;
	if ( $starts && ( ! $number || ! $first || ( ! $first->previousSibling && '' === trim( $first->textContent ) ) ) ) { // The first words of the line bring its scene, and so does the first mark of the page.
		array_shift( $starts );
		++$number;
	}
	if ( ! $starts ) {
		lunara_scenes_class( $line, trim( 'lunara-scenes-part ' . lunara_scenes_kind( $line ) ) );
		$line->setAttribute( 'data-scene', (string) max( 0, $number - 1 ) );
		return;
	}
	lunara_scenes_class( $line, 'lunara-scenes-verse' );
	$part = null;
	foreach ( iterator_to_array( $line->childNodes ) as $node ) {
		$is_start = in_array( $node, $starts, true );
		if ( ! $part || $is_start ) {
			$number += (int) $is_start;
			$part    = $line->ownerDocument->createElement( 'span' );
			$part->setAttribute( 'class', 'lunara-scenes-part' );
			$part->setAttribute( 'data-scene', (string) max( 0, $number - 1 ) );
			$line->insertBefore( $part, $node );
		}
		$part->appendChild( $node );
	}
}

/** @return string A paragraph that is one line in italics says what the page is, and one that is a mail address is there to be used. Both stand in large letters. */
function lunara_scenes_kind( $line ) {
	$inner = array_values( array_filter( iterator_to_array( $line->childNodes ), static fn( $node ) => '' !== trim( $node->textContent ) ) );
	if ( 'p' !== $line->nodeName || ! $inner ) {
		return '';
	}
	if ( 1 === count( $inner ) && in_array( $inner[0]->nodeName, array( 'em', 'i' ), true ) ) {
		return 'is-statement';
	}
	$links = $line->getElementsByTagName( 'a' );
	$mail  = 1 === $links->length && 0 === strpos( $links->item( 0 )->getAttribute( 'href' ), 'mailto:' ) ? $links->item( 0 )->textContent : '';
	return strpos( $mail, '@' ) && str_word_count( str_replace( $mail, '', $line->textContent ) ) < 3 ? 'lunara-scenes-mail' : '';
}

/* ---------------------------------------------------------- The pictures ---- */

/**
 * The still of one scene.
 *
 * @param array<string,mixed> $scene A `$film`, or 3 of them under `films`: they share the place.
 * @param int                 $place Its number.
 * @param bool                $first Whether it opens the page.
 * @return string
 */
function lunara_scenes_picture( $scene, $place, $first = false ) {
	$films = $scene['films'] ?? array( $scene );
	$some  = count( $films ) > 1;
	$html  = '';
	foreach ( $films as $film ) {
		$load  = $first && ! $place ? ' loading="eager" fetchpriority="high" class="skip-lazy no-lazy"' : ' loading="lazy"';
		$image = lunara_calls_image( $film, $some ? '(min-aspect-ratio: 11/10) 52vw, 60vw' : '(min-aspect-ratio: 11/10) 76vw, 100vw', array( 480, 768, 1080, 1440, 1920, 2560, 3200 ) );
		$html .= '<figure class="lunara-scenes-frame"><span class="lunara-scenes-still"><img alt=""' . $image . $load . '></span>' . lunara_scenes_caption( $film ) . '</figure>';
	}
	return '<div class="lunara-scenes-picture' . ( $some ? ' is-row' : '' ) . ( $place ? '' : ' is-on is-near' ) . '">' . $html . '</div>';
}

/** @return string The name of the film, with the way to its review. A role of the Debrief stands before it. '' for a picture that is no film. */
function lunara_scenes_caption( $film ) {
	if ( empty( $film['film'] ) ) {
		return '';
	}
	$name = esc_html( $film['film'] ) . ( ! empty( $film['year'] ) ? ' <span>' . (int) $film['year'] . '</span>' : '' );
	return '<figcaption class="lunara-scenes-film">' . ( ! empty( $film['role'] ) ? '<small>' . esc_html( $film['role'] ) . '</small> ' : '' )
		. ( ! empty( $film['url'] ) ? '<a href="' . esc_url( $film['url'] ) . '">' . $name . '</a>' : '<b>' . $name . '</b>' ) . '</figcaption>';
}

/**
 * A part of a page: words, and the scenes behind them.
 *
 * @param string                         $words The words, each part with the number of its scene.
 * @param array<int,array<string,mixed>> $films The scenes, in their order.
 * @param array<string,mixed>            $args  `class`, `id`, `label` or `labelledby`, and `first` when it opens the page.
 * @return string
 */
function lunara_render_scenes( $words, $films, $args = array() ) {
	lunara_scenes_assets();
	$name = ! empty( $args['label'] ) ? ' aria-label="' . esc_attr( $args['label'] ) . '"' : ( ! empty( $args['labelledby'] ) ? ' aria-labelledby="' . esc_attr( $args['labelledby'] ) . '"' : '' );
	$html = '<section class="lunara-scenes' . ( ! empty( $args['class'] ) ? ' ' . esc_attr( $args['class'] ) : '' ) . ( $films ? '' : ' is-words' ) . '"' . ( ! empty( $args['id'] ) ? ' id="' . esc_attr( $args['id'] ) . '"' : '' ) . $name . ' data-lunara-scenes>';
	if ( $films ) {
		$html .= '<div class="lunara-scenes-screen">';
		foreach ( array_values( $films ) as $place => $film ) {
			$html .= lunara_scenes_picture( $film, $place, ! empty( $args['first'] ) );
		}
		$html .= '</div>';
	}
	return $html . '<div class="lunara-scenes-words">' . $words . '</div></section>';
}

/* ------------------------------------------------------------- The doors ---- */

/**
 * Large pictures side by side, and each one leads to a part of the site.
 *
 * @param array<int,array<string,mixed>> $doors `url`, `label`, `heading`, `copy`, and a `$film` under `film`.
 * @param string                         $label What they are, for a screen reader.
 * @return string
 */
function lunara_render_doors( $doors, $label ) {
	lunara_scenes_assets();
	$html = '<section class="lunara-doors" aria-label="' . esc_attr( $label ) . '">';
	foreach ( $doors as $door ) {
		$picture = $door['film'] ? '<span class="lunara-doors-still"><img alt=""' . lunara_calls_image( $door['film'], '(min-aspect-ratio: 11/10) 62vw, 100vw', array( 480, 768, 1080, 1440, 1920 ) ) . ' loading="lazy"></span>' : '';
		$html   .= '<a class="lunara-doors-door" href="' . esc_url( $door['url'] ) . '">' . $picture . '<span class="lunara-doors-words"><span class="lunara-doors-label">' . esc_html( $door['label'] ) . '</span>'
			. ' <strong>' . esc_html( $door['heading'] ) . '</strong> <span class="lunara-doors-copy">' . esc_html( $door['copy'] ) . '</span></span></a>';
	}
	return $html . '</section>';
}

/* ------------------------------------------------------------- The scale ---- */

/** @return string The address of one score on the page: `score-4-5`. The scale has half steps, as the Review Wall. */
function lunara_scale_id( $score ) {
	return 'score-' . str_replace( '.', '-', number_format( round( max( 0, min( 5, (float) $score ) ) * 2 ) / 2, 1, '.', '' ) );
}

/**
 * The scale of the scores: 5 large stars that a reader slides over. Each score says what it means, and shows the films
 * that got it. Without the script it is the list of all scores, one under the other.
 *
 * @param array<int,array<string,string>> $rubric lunara_get_scoring_rubric().
 * @param array<string,array<int,array<string,mixed>>> $films Score => its films, newest first: `film` and `url`. Empty while the list of the films is not written: then no score says how many it has.
 * @param array<string,string>            $args   `title`, `copy`, `kicker`, `list` (address of all films), `all` and `all_label`.
 * @return string
 */
function lunara_render_scale( $rubric, $films, $args ) {
	lunara_scenes_assets();
	ob_start();
	?>
	<section class="lunara-scale" id="scoring" aria-labelledby="lunara-scale-title" data-lunara-scale="<?php echo esc_url( $args['list'] ); ?>" data-back="<?php esc_attr_e( 'Films before', 'lunara-film' ); ?>" data-on="<?php esc_attr_e( 'More films', 'lunara-film' ); ?>">
		<div class="lunara-scale-screen" aria-hidden="true"></div>
		<div class="lunara-scale-inner">
			<header class="lunara-scale-head">
				<?php if ( ! empty( $args['kicker'] ) ) : ?>
					<p class="lunara-scale-kicker"><?php echo esc_html( $args['kicker'] ); ?></p>
				<?php endif; ?>
				<h2 id="lunara-scale-title"><?php echo esc_html( $args['title'] ); ?></h2>
				<p class="lunara-scale-copy"><?php echo esc_html( $args['copy'] ); ?></p>
			</header>
			<ol class="lunara-scale-list" role="list">
				<?php foreach ( $rubric as $row ) : ?>
					<?php
					$score = number_format( (float) $row['score'], 1, '.', '' );
					$own   = $films[ $score ] ?? array();
					?>
					<li class="lunara-scale-row" id="<?php echo esc_attr( lunara_scale_id( $score ) ); ?>" data-score="<?php echo esc_attr( $score ); ?>">
						<div class="lunara-scale-says">
							<span class="lunara-scale-stars" style="--score:<?php echo esc_attr( (string) (float) $score ); ?>" role="img" aria-label="<?php /* translators: %s: score. */ echo esc_attr( sprintf( __( '%s out of 5 stars', 'lunara-film' ), $score ) ); ?>"></span>
							<h3><span class="lunara-scale-number"><?php echo esc_html( $score ); ?></span> <?php echo esc_html( $row['label'] ); ?></h3>
							<p><?php echo esc_html( $row['summary'] ); ?></p>
						</div>
						<?php if ( $films ) : ?>
						<div class="lunara-scale-films">
							<p class="lunara-scale-count"><?php echo esc_html( $own ? sprintf( /* translators: %s: number of films. */ _n( '%s film', '%s films', count( $own ), 'lunara-film' ), number_format_i18n( count( $own ) ) ) : __( 'No film yet', 'lunara-film' ) ); ?></p>
							<ul class="lunara-scale-names" role="list">
								<?php foreach ( array_slice( $own, 0, 6 ) as $film ) : ?>
									<li><a href="<?php echo esc_url( $film['url'] ); ?>"><?php echo esc_html( $film['film'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="lunara-scale-all"><a href="<?php echo esc_url( $args['all'] ); ?>"><?php echo esc_html( $args['all_label'] ); ?></a></p>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
