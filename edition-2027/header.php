<?php
/**
 * Edition 2027: the document head and the site header.
 *
 * TEMPORARY SHELL: replaced by Foundation Part B.
 *
 * The classic header.php hands over to this file on an edition route. The file
 * runs inside lunara_edition_shell() (inc/edition.php). When this file throws
 * or prints nothing, the visitor gets the classic page.
 *
 * The final header must keep these parts: one skip link to #main, wp_head(),
 * body_class(), wp_body_open(), and the open <main id="main"> as the last
 * line. footer.php closes that element. It must also keep one search control
 * with data-lunara-search-open that a visitor can see and touch at every
 * width. The control is a link to the search page, so it works without
 * JavaScript. tests/edition-shell-browser-runtime.js measures it.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The menu of the location "lunara-header" wins. The curated map is the fallback.
$ed_links     = array();
$ed_locations = get_nav_menu_locations();
if ( has_nav_menu( 'lunara-header' ) && ! empty( $ed_locations['lunara-header'] ) ) {
	foreach ( (array) wp_get_nav_menu_items( (int) $ed_locations['lunara-header'] ) as $ed_item ) {
		if ( is_object( $ed_item ) && 0 === (int) $ed_item->menu_item_parent ) {
			$ed_links[] = array(
				'label' => (string) $ed_item->title,
				'url'   => (string) $ed_item->url,
			);
		}
	}
}
if ( ! $ed_links && function_exists( 'lunara_header_nav_links' ) ) {
	$ed_links = lunara_header_nav_links();
}

$ed_search_url = function_exists( 'lunara_search_command_url' ) ? lunara_search_command_url() : home_url( '/search/' );
$ed_site_name  = trim( (string) get_bloginfo( 'name' ) );
$ed_site_name  = '' !== $ed_site_name ? $ed_site_name : 'Lunara Film';

// The logo markup comes from the classic header. Without a logo the site name prints.
$ed_brand = function_exists( 'lunara_header_brand_markup' ) ? (string) lunara_header_brand_markup() : '';
if ( false === strpos( $ed_brand, '<img' ) ) {
	$ed_brand = esc_html( $ed_site_name );
}

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0a1520">
<?php wp_head(); ?>
<?php // TEMPORARY SHELL: this header has no menu button. Every link stays on the page, and a long row wraps. ?>
<style id="lunara-edition-temporary-shell">
.ed-header--temporary .ed-nav ul{flex-wrap:wrap}
.ed-header--temporary .ed-nav a{min-height:44px;min-width:44px}
.ed-footer--temporary .ed-footer__legal a{display:inline-flex;align-items:center;min-height:44px;min-width:44px}
@media (max-width:899.98px){.ed-header--temporary{position:static}}
</style>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ed-skip" href="#main"><?php esc_html_e( 'Skip to content', 'lunara-film' ); ?></a>
<?php // TEMPORARY SHELL: replaced by Foundation Part B. ?>
<header class="ed-header ed-header--temporary">
	<div class="ed-header__bar">
		<a class="ed-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $ed_site_name ); ?>">
			<?php echo $ed_brand; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
		</a>
		<nav class="ed-nav" id="ed-nav" aria-label="<?php esc_attr_e( 'Primary', 'lunara-film' ); ?>">
			<ul class="ed-nav__list">
				<?php foreach ( $ed_links as $ed_link ) : ?>
					<?php
					$ed_label = isset( $ed_link['label'] ) ? trim( wp_strip_all_tags( (string) $ed_link['label'] ) ) : '';
					$ed_url   = isset( $ed_link['url'] ) ? (string) $ed_link['url'] : '';
					if ( '' === $ed_label || '' === $ed_url ) {
						continue;
					}
					// The search control below replaces a menu link to the search page.
					if ( function_exists( 'lunara_header_is_search_link' ) && lunara_header_is_search_link( $ed_url ) ) {
						continue;
					}
					$ed_current = function_exists( 'lunara_header_link_current' ) ? (string) lunara_header_link_current( $ed_url ) : '';
					?>
					<li class="ed-nav__item"><a class="ed-nav__link" href="<?php echo esc_url( $ed_url ); ?>"<?php echo '' !== $ed_current ? ' aria-current="' . esc_attr( $ed_current ) . '"' : ''; ?>><?php echo esc_html( $ed_label ); ?></a></li>
				<?php endforeach; ?>
				<li class="ed-nav__item ed-nav__item--search"><a class="ed-nav__link ed-nav__link--search" href="<?php echo esc_url( $ed_search_url ); ?>" data-lunara-search-open><?php esc_html_e( 'Search', 'lunara-film' ); ?></a></li>
			</ul>
		</nav>
	</div>
</header>
<main id="main" class="ed-main">
