<?php
/**
 * HTML slices (Theme 5.1.0): find an element in rendered HTML and split it into
 * its direct children, byte for byte. The Site Editor templates use it to
 * place the sections a PHP template prints (inc/site-editor.php).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Split the first element whose opening tag matches into its direct children.
 *
 * Only elements that always have a closing tag are counted, so an unclosed
 * paragraph in an article does no harm. When the tags do not balance the answer
 * is null, and the caller keeps the HTML as it was.
 *
 * @param string $html HTML.
 * @param string $open Regular expression, without delimiters, for the opening tag.
 * @return array|null array( 'before', 'open', 'children' => string[], 'close', 'after' );
 *                    joined in order, the values are the HTML.
 */
function lunara_html_children( $html, $open ) {
	$html = (string) $html;
	if ( ! preg_match( '~' . $open . '~i', $html, $match, PREG_OFFSET_CAPTURE ) ) {
		return null;
	}
	$start  = $match[0][1];
	$inside = $start + strlen( $match[0][0] );

	$pattern = '~<!--.*?-->|<(script|style|svg|template|textarea|noscript|iframe)\b.*?</\1\s*>|<(/?)(div|section|article|aside|header|footer|nav|main|figure|form|ul|ol|a|span|button)\b(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>~is';
	if ( ! preg_match_all( $pattern, $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $inside ) ) {
		return null;
	}

	$stack    = array();
	$children = array();
	$from     = $inside; // Where the next child, with the space before it, begins.
	foreach ( $tags as $tag ) {
		if ( ! isset( $tag[3] ) || '' === $tag[3][0] ) {
			continue; // A comment, or an element whose insides are not markup.
		}
		$name = strtolower( $tag[3][0] );
		$end  = $tag[0][1] + strlen( $tag[0][0] );

		if ( '' === $tag[2][0] ) {
			$stack[] = $name;
			continue;
		}
		if ( ! $stack ) {
			// The element itself closes.
			return array(
				'before'   => substr( $html, 0, $start ),
				'open'     => $match[0][0],
				'children' => $children,
				'close'    => substr( $html, $from, $end - $from ),
				'after'    => substr( $html, $end ),
			);
		}
		if ( array_pop( $stack ) !== $name ) {
			return null;
		}
		if ( ! $stack ) {
			$children[] = substr( $html, $from, $end - $from );
			$from       = $end;
		}
	}
	return null;
}

/**
 * Give each child to the section it belongs to. A child that matches no section
 * stays with the section before it, or with the first one.
 *
 * @param string[] $children Children, in order.
 * @param string[] $sections Section name => class name on the child's own tag.
 * @return string[] Section name => HTML, in document order.
 */
function lunara_html_sections( $children, $sections ) {
	$found = array();
	$lead  = '';
	$now   = '';
	foreach ( $children as $child ) {
		$tag = preg_match( '~<[a-z][^>]*>~i', preg_replace( '~<!--.*?-->~s', '', $child ), $match ) ? $match[0] : '';
		foreach ( $sections as $name => $class ) {
			if ( ! isset( $found[ $name ] ) && preg_match( '~\sclass="[^"]*(?<![\w-])' . preg_quote( $class, '~' ) . '(?![\w-])~', $tag ) ) {
				$now            = $name;
				$found[ $name ] = $lead;
				$lead           = '';
				break;
			}
		}
		if ( '' === $now ) {
			$lead .= $child;
		} else {
			$found[ $now ] .= $child;
		}
	}
	return $found;
}
