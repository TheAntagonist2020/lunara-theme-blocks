<?php
/**
 * The pages that show films as stills: a byline, a year, a category, a tag, a date, and the Oscar facts.
 *
 * inc/frames-pages.php sends them here (lunara_frames_template()).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$lunara_frames_page = lunara_frames_page();
if ( 'byline' === $lunara_frames_page ) {
	echo lunara_render_frames_byline( (int) get_queried_object_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
} elseif ( 'years' === $lunara_frames_page ) {
	echo lunara_render_frames_year( get_queried_object() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
} elseif ( 'facts' === $lunara_frames_page ) {
	echo lunara_render_oscar_facts(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
} else {
	$lunara_frames_title = is_category() || is_tag() ? single_term_title( '', false ) : get_the_archive_title(); // Without "Category: ".
	echo lunara_render_frames_archive( trim( wp_strip_all_tags( html_entity_decode( $lunara_frames_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
}

get_footer();
