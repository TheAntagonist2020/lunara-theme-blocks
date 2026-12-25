<?php
/**
 * One Oscar prediction, with its picture over the whole screen (inc/oscar-calls.php).
 */

get_header();
while ( have_posts() ) {
	the_post();
	echo lunara_render_call_in_loop(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
}
get_footer();
