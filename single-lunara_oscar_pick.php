<?php
/**
 * One Oscar prediction, with its picture over the whole screen (inc/oscar-calls.php).
 */

get_header();
while ( have_posts() ) {
	the_post();
	echo lunara_render_call( lunara_call( get_the_ID() ), (string) apply_filters( 'the_content', get_the_content() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
}
get_footer();
