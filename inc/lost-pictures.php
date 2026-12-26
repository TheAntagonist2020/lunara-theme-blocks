<?php
/**
 * 5.16.0: a picture in a text whose file is gone leaves the text.
 *
 * Some older articles name a file of the uploads folder that nobody has any more. A reader saw
 * a broken picture there. The text in the editor keeps its picture, so a new upload with the
 * same name brings it back.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether an address names a file of the uploads folder that is not there.
 *
 * The host makes a size such as "still-1024x576.jpg" when a browser asks for it, so its original counts too.
 *
 * @param string $src Address, also one of the image CDN.
 * @return bool False for every other address, and when the folder itself is out of reach.
 */
function lunara_picture_is_lost( $src ) {
	$src = html_entity_decode( trim( $src ), ENT_QUOTES, 'UTF-8' );
	$src = (string) preg_replace( array( '#^(?:https?:)?//i[0-3]\.wp\.com/#i', '/[?\#].*$/' ), array( 'https://', '' ), $src );
	if ( ! lunara_url_is_local_upload( $src ) ) {
		return false;
	}
	$uploads = wp_get_upload_dir();
	$bare    = static fn( $url ) => (string) preg_replace( '#^https?:#i', '', $url );
	$file    = $uploads['basedir'] . rawurldecode( substr( $bare( $src ), strlen( $bare( $uploads['baseurl'] ) ) ) );
	return is_dir( dirname( $file ) ) && ! is_file( $file ) && ! is_file( (string) preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $file ) );
}

/**
 * A text without its lost pictures: also without the link or the figure around one, and without the paragraph that held
 * nothing else.
 *
 * @param string $html Text of a page.
 * @return string
 */
function lunara_text_without_lost_pictures( $html ) {
	$html = (string) $html;
	if ( false === strpos( $html, '/uploads/' ) ) {
		return $html;
	}
	$gone   = '<!--lost-picture-->';
	$image  = '<img\b[^>]*?\ssrc=(["\'])(.*?)\1[^>]*>';
	$inside = '(?:(?!</?figure\b).)*?';
	$lost   = static fn( $match ) => 1 === substr_count( strtolower( $match[0] ), '<img' ) && lunara_picture_is_lost( $match[2] ) ? $gone : $match[0];
	foreach ( array( "#<figure\b[^>]*>{$inside}{$image}{$inside}</figure>#is", "#<a\b[^>]*>\s*{$image}\s*</a>#i", "#{$image}#i" ) as $around ) {
		$html = preg_replace_callback( $around, $lost, $html ) ?? $html; // Null after an error of the search: then the text stays as it is.
	}
	return preg_replace( "#<p\b[^>]*>\s*(?:{$gone}\s*)+</p>\s*|{$gone}(?:\s*<br\s*/?>)?#i", '', $html ) ?? $html;
}
add_filter( 'the_content', 'lunara_text_without_lost_pictures', 13 ); // After the paragraphs and the sizes, and before the image CDN.
