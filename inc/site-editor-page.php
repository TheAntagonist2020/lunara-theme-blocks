<?php
/**
 * A page whose template was changed in the Site Editor (inc/site-editor.php):
 * its PHP template renders, then the saved blocks arrange it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

ob_start();
include $GLOBALS['lunara_site_editor_page']['php'];
echo lunara_site_editor_arrange( (string) ob_get_clean(), $GLOBALS['lunara_site_editor_page']['slug'], $GLOBALS['lunara_site_editor_page']['sections'], $GLOBALS['lunara_site_editor_page']['known'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the template's own output and rendered blocks.
