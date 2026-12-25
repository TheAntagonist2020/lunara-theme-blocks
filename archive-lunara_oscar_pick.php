<?php
/**
 * All Oscar predictions, as one wall of pictures (inc/oscar-calls.php).
 */

get_header();
echo lunara_render_calls_archive(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
get_footer();
