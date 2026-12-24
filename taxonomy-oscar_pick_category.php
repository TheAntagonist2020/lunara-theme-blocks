<?php
/**
 * The Oscar predictions of one race, on the same wall (inc/oscar-calls.php).
 */

get_header();
echo lunara_render_calls_archive( get_queried_object()->slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
get_footer();
