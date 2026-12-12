<?php
/**
 * The loader of an edition template.
 *
 * WordPress includes this file in place of the edition template. The router
 * in inc/edition.php hands it over (template_include, last). The /search/
 * handler gets it through the filter "lunara_search_command_template".
 *
 * The edition template runs inside a try block. When the edition header
 * throws, or the template throws before its header, the loader discards the
 * page, puts the classic design back and includes the classic template. The
 * visitor gets a classic page. When the template throws after the header, the
 * page keeps what it printed and the edition footer closes it. The body of a
 * page never runs two times. Each of these responses is not cacheable, and
 * one line goes to the error log.
 *
 * Both templates run in the scope of this file. That is the scope WordPress
 * gives a template, so every global is in reach without a "global" statement.
 * The file keeps one variable of its own.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_edition_loader_begin' ) || empty( $GLOBALS['lunara_edition_template']['edition'] ) ) {
	return;
}

try {
	include lunara_edition_loader_begin();
	lunara_edition_loader_end();
} catch ( Throwable $lunara_edition_thrown ) {
	$lunara_edition_thrown = lunara_edition_loader_fail( $lunara_edition_thrown );
	if ( '' !== $lunara_edition_thrown ) {
		include $lunara_edition_thrown;
	}
}
