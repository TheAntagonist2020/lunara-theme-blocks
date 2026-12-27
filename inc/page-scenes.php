<?php
/**
 * Scenes: the words of a page beside one large film still, and the still changes with the words.
 *
 * About, Contact and the scoring policy are written like this. Nobody has to place a picture: a film title in italics
 * brings its own scene, and so do words that an editor marked with a film. The words stay as they were written. A
 * paragraph that names 3 films only gets 3 lines, one for each scene.
 *
 * Everything is in the page: the words, the links and the stills. The script (assets/js/lunara-scenes.js) only says which
 * words the reader looks at. Without it the first still stays, and all words are bright.
 *
 * A picture is a `$film`: lunara_calls_art(), and `film` (its title), `year`, and `url` when this site has a page about it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The class of the words that an editor marked. `data-scene` says which film. */
const LUNARA_SCENES_MARK = 'lunara-scene';

/* ------------------------------------------------------------- The words ---- */

/**
 * Split the words of a page where a new scene starts.
 *
 * Words that somebody marked start their scene exactly there. A film title in italics starts it with its part of the
 * sentence ("Tim Burton's Planet of the Apes"), and the first title of a paragraph with the paragraph. All that has no
 * film of its own stays with the scene before it.
 *
 * @param string                 $html   The words, as the page prints them.
 * @param array<string,string[]> $titles Film titles in small letters => the scenes they bring, one key each.
 * @param string                 $first  The scene of the first words, when they have none.
 * @return array{html:string,scenes:string[]} The same words, each part with the number of its scene, and the scenes in their order.
 */
function lunara_scenes_split( $html, $titles, $first = '' ) {
	$page   = new DOMDocument();
	$before = libxml_use_internal_errors( true );
	$page->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING );
	libxml_clear_errors();
	libxml_use_internal_errors( $before );

	$body   = $page->getElementsByTagName( 'body' )->item( 0 );
	$scenes = '' !== $first ? array( $first ) : array();
	$out    = '';
	foreach ( $body ? iterator_to_array( $body->childNodes ) : array() as $block ) {
		if ( ! $block instanceof DOMElement ) {
			continue;
		}
		$starts = lunara_scenes_starts( $block, $titles, $scenes ? end( $scenes ) : '' );
		if ( isset( $starts[0] ) && null === $starts[0]['node']->previousSibling ) { // The first words of the block bring its scene.
			$scenes[] = $starts[0]['scene'];
			array_shift( $starts );
		}
		lunara_scenes_class( $block, 'lunara-scenes-part' );
		if ( ! $starts ) {
			$block->setAttribute( 'data-scene', (string) max( 0, count( $scenes ) - 1 ) );
			lunara_scenes_statement( $block );
			$out .= $page->saveHTML( $block );
			continue;
		}
		// Several scenes: each one gets a line of its own.
		$block->setAttribute( 'class', trim( str_replace( 'lunara-scenes-part', 'lunara-scenes-verse', $block->getAttribute( 'class' ) ) ) );
		$part = null;
		foreach ( iterator_to_array( $block->childNodes ) as $node ) {
			$start = array_values( array_filter( $starts, static fn( $one ) => $one['node'] === $node ) )[0]['scene'] ?? '';
			if ( null === $part || '' !== $start ) {
				if ( '' !== $start ) {
					$scenes[] = $start;
				}
				$part = $page->createElement( 'span' );
				$part->setAttribute( 'class', 'lunara-scenes-part' );
				$part->setAttribute( 'data-scene', (string) max( 0, count( $scenes ) - 1 ) );
				$block->insertBefore( $part, $node );
			}
			$part->appendChild( $node );
		}
		$out .= $page->saveHTML( $block );
	}
	return array( 'html' => $out, 'scenes' => $scenes );
}

/** Add a class to an element. */
function lunara_scenes_class( $node, $name ) {
	$node->setAttribute( 'class', trim( $node->getAttribute( 'class' ) . ' ' . $name ) );
}

/** A paragraph that is one line in italics says what the page is. It stands in large letters. */
function lunara_scenes_statement( $block ) {
	$inner = array_values( array_filter( iterator_to_array( $block->childNodes ), static fn( $node ) => '' !== trim( $node->textContent ) ) );
	if ( 'p' === $block->nodeName && 1 === count( $inner ) && in_array( $inner[0]->nodeName, array( 'em', 'i' ), true ) ) {
		lunara_scenes_class( $block, 'is-statement' );
	}
}

/**
 * Where new scenes start inside one paragraph or heading.
 *
 * @param DOMElement             $block  The paragraph. A text that a scene starts in is cut in 2 there.
 * @param array<string,string[]> $titles As lunara_scenes_split().
 * @param string                 $now    The scene before this paragraph.
 * @return array<int,array{node:DOMNode,scene:string}> Children of the block, in their order.
 */
function lunara_scenes_starts( $block, $titles, $now ) {
	$starts = array();
	$last   = $now;
	$opens  = true; // No film stands in the paragraph until now.
	foreach ( iterator_to_array( $block->getElementsByTagName( '*' ) ) as $node ) {
		$marked = in_array( LUNARA_SCENES_MARK, explode( ' ', $node->getAttribute( 'class' ) ), true ) ? $node->getAttribute( 'data-scene' ) : '';
		$scene  = $marked;
		if ( '' === $scene && in_array( $node->nodeName, array( 'em', 'i' ), true ) ) {
			$scene = $titles[ lunara_scenes_key( $node->textContent ) ] ?? '';
		}
		if ( '' === $scene ) {
			continue;
		}
		$first = $opens;
		$opens = false;
		if ( $scene === $last ) { // The film that stands there already stays.
			continue;
		}
		$last  = $scene;
		$child = $node;
		while ( $child->parentNode !== $block ) {
			$child = $child->parentNode;
		}
		if ( '' === $marked ) {
			$child = $first ? $block->firstChild : lunara_scenes_clause( $child ); // The first film of a paragraph also has the words before it.
		}
		$starts[] = array( 'node' => $child, 'scene' => $scene );
	}
	return $starts;
}

/**
 * The start of the part of the sentence that a film title stands in.
 *
 * @param DOMNode $title The title, or what is around it.
 * @return DOMNode The text from there on, or the title when nothing stands before it.
 */
function lunara_scenes_clause( $title ) {
	$text = $title->previousSibling;
	if ( ! $text instanceof DOMText || ! preg_match( '/^(.*(?:[.!?;:,]["”’)]*|—)\s+)(\S.*)$/su', $text->data, $cut ) ) {
		return $title;
	}
	return $text->splitText( mb_strlen( $cut[1], 'UTF-8' ) );
}

/** @return string A film title without its letters' case, quotes and dots, to find it in the list. */
function lunara_scenes_key( $title ) {
	return trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', mb_strtolower( (string) $title, 'UTF-8' ) ) );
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

/** @return string The name of the film, with the way to its review or to its page. A role of the Debrief stands before it. */
function lunara_scenes_caption( $film ) {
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
	$html = '<section class="lunara-doors" aria-label="' . esc_attr( $label ) . '">';
	foreach ( $doors as $door ) {
		$picture = $door['film'] ? '<span class="lunara-doors-still"><img alt=""' . lunara_calls_image( $door['film'], '(min-aspect-ratio: 11/10) 62vw, 100vw', array( 480, 768, 1080, 1440, 1920 ) ) . ' loading="lazy"></span>' : '';
		$html   .= '<a class="lunara-doors-door" href="' . esc_url( $door['url'] ) . '">' . $picture . '<span class="lunara-doors-words"><span class="lunara-doors-label">' . esc_html( $door['label'] ) . '</span>'
			. ' <strong>' . esc_html( $door['heading'] ) . '</strong> <span class="lunara-doors-copy">' . esc_html( $door['copy'] ) . '</span></span></a>';
	}
	return $html . '</section>';
}

/* ------------------------------------------------------------- The scale ---- */

/** @return string The address of one score on the page: `score-4-5`. */
function lunara_scale_id( $score ) {
	return 'score-' . str_replace( '.', '-', number_format( (float) $score, 1, '.', '' ) );
}

/**
 * The scale of the scores: 5 large stars that a reader slides over. Each score says what it means, and shows the films
 * that got it. Without the script it is the list of all scores, one under the other.
 *
 * @param array<int,array<string,string>> $rubric lunara_get_scoring_rubric().
 * @param array<string,array<int,array<string,mixed>>> $films Score => its films, newest first: `film`, `year`, `url`, `poster`, `still`.
 * @param array<string,string>            $args   `title`, `copy`, `kicker`, `list` (address of all films), `all` and `all_label`.
 * @return string
 */
function lunara_render_scale( $rubric, $films, $args ) {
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
						<div class="lunara-scale-films">
							<p class="lunara-scale-count"><?php echo esc_html( $own ? sprintf( /* translators: %s: number of films. */ _n( '%s film', '%s films', count( $own ), 'lunara-film' ), number_format_i18n( count( $own ) ) ) : __( 'No film yet', 'lunara-film' ) ); ?></p>
							<ul class="lunara-scale-names" role="list">
								<?php foreach ( array_slice( $own, 0, 6 ) as $film ) : ?>
									<li><a href="<?php echo esc_url( $film['url'] ); ?>"><?php echo esc_html( $film['film'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="lunara-scale-all"><a href="<?php echo esc_url( $args['all'] ); ?>"><?php echo esc_html( $args['all_label'] ); ?></a></p>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}
