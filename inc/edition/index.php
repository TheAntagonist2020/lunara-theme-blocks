<?php
/**
 * Edition route helpers live in this folder.
 *
 * The router in inc/edition.php loads three files on an edition route, when
 * they exist: shared.php, then <slug>.php, then template-<name>.php. The slug
 * comes from lunara_edition_route_table(). The name is the edition template
 * name without ".php". No file here loads on a classic route.
 *
 * loader.php runs an edition template inside a try block. The names "base",
 * "index", "loader" and "shared" are reserved: no sheet slug can take them.
 *
 * This file is a guard. It prints nothing.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
