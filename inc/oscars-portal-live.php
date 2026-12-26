<?php
/**
 * The live Oscars front page (5.2.0).
 *
 * Oscars Ledger 2.12.0 offers the Wall and three live previews. With it,
 * /oscars/ opens on the Wall, the previews follow, the prediction board runs as
 * a rail, and the longer sections close to one line each. Before this the page
 * was 15,040px tall at 1440px and named the same winners in five sections.
 *
 * page-oscars.php still captures every section. This file only sets the captured
 * sections, so the Studio stays the owner of order, visibility and copy. An older
 * plugin or an empty ledger gets the sections back untouched.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the plugin offers the live views.
 *
 * @return bool
 */
function lunara_oscars_portal_live_ready() {
	$ready = class_exists( 'AAT_Ledger_Live' )
		&& method_exists( 'AAT_Ledger_Live', 'wall' )
		&& method_exists( 'AAT_Ledger_Live', 'doors' )
		&& method_exists( 'AAT_Ledger_Live', 'enqueue_view' );
	return $ready && (bool) apply_filters( 'lunara_oscars_portal_live', true );
}

/**
 * Whether a section shows, from the same resolved Studio config as the template.
 *
 * @param string $slot Portal slot.
 * @return bool
 */
function lunara_oscars_portal_live_shows( $slot ) {
	$config = function_exists( 'lunara_oscars_portal_studio_get_public_config' ) ? lunara_oscars_portal_studio_get_public_config() : array();
	return ! isset( $config['section_visibility'][ $slot ] ) || (bool) $config['section_visibility'][ $slot ];
}

/**
 * The live views' files, on the portal route only.
 */
function lunara_oscars_portal_live_assets() {
	if ( is_admin() || is_feed() || ! lunara_oscars_portal_live_ready() ) {
		return;
	}
	$is_portal = function_exists( 'lunara_is_oscars_portal_route' )
		? lunara_is_oscars_portal_route()
		: ( is_page( 'oscars' ) || is_page_template( 'page-oscars.php' ) );
	if ( ! $is_portal ) {
		return;
	}
	foreach ( array( 'hero' => 'wall', 'navigator' => 'doors' ) as $slot => $view ) {
		if ( lunara_oscars_portal_live_shows( $slot ) ) {
			AAT_Ledger_Live::enqueue_view( $view );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'lunara_oscars_portal_live_assets', 112 );

/**
 * One section as a closed line that opens. Its heading moves into the line, so
 * the section keeps one heading. Markup without the shared header stays as it is.
 *
 * @param string $slot    Portal slot.
 * @param string $section Captured section.
 * @param string $line    A few words about what is inside.
 * @param bool   $open    Whether it starts open.
 * @return string
 */
function lunara_oscars_portal_live_fold( $slot, $section, $line, $open ) {
	$heading = '';
	$section = preg_replace_callback(
		'~<div>\s*<p class="lunara-home-section-kicker">.*?</p>\s*<h2 class="lunara-home-section-title">(.*?)</h2>\s*</div>~s',
		static function ( $found ) use ( &$heading ) {
			$heading = trim( $found[1] );
			return '';
		},
		(string) $section,
		1
	);
	if ( '' === $heading ) {
		return $section;
	}
	$section = preg_replace( '~<div class="lunara-home-section-header">\s*</div>~', '', $section, 1 );
	return '<details class="lunara-oscars-fold" data-lunara-oscars-fold="' . esc_attr( $slot ) . '"' . ( $open ? ' open' : '' ) . '>'
		. '<summary class="lunara-oscars-fold__line"><h2 class="lunara-oscars-fold__title">' . $heading . '</h2>'
		. ( '' !== trim( (string) $line ) ? '<span class="lunara-oscars-fold__note">' . esc_html( $line ) . '</span>' : '' )
		. '</summary>' . $section . '</details>';
}

/**
 * Set the captured portal sections around the live views.
 *
 * @param array<string,string> $markup Captured sections by slot.
 * @param array<string,mixed>  $page   order, kicker, title, lines, open, preview.
 * @return array<string,string> The same slots.
 */
function lunara_oscars_portal_live_compose( $markup, $page ) {
	$shows = static function ( $slot ) use ( $markup ) {
		return isset( $markup[ $slot ] ) && '' !== trim( (string) $markup[ $slot ] );
	};
	if ( ! lunara_oscars_portal_live_ready() ) {
		return $markup;
	}
	$page  = array_merge( array( 'order' => array_keys( $markup ), 'kicker' => '', 'title' => '', 'lines' => array(), 'open' => '', 'preview' => false ), (array) $page );
	$doors = (string) AAT_Ledger_Live::doors();
	if ( '' === $doors ) {
		return $markup; // An empty ledger has no live view to show.
	}

	$live = $markup;
	if ( $shows( 'hero' ) ) {
		$words = '' !== trim( (string) $page['title'] ) ? array( 'heading' => (string) $page['title'] ) : array();
		$wall  = (string) AAT_Ledger_Live::wall( $words );
		if ( '' === $wall ) {
			return $markup;
		}
		// The three buttons keep the words the Studio saved for them.
		$buttons      = preg_match( '~<div class="lunara-oscars-portal-actions">.*?</div>~s', (string) $markup['hero'], $found ) ? $found[0] : '';
		$live['hero'] = '<div class="lunara-oscars-live lunara-oscars-portal-slot-hero" data-lunara-site-studio-section="hero">'
			. ( '' !== trim( (string) $page['kicker'] ) ? '<p class="lunara-oscars-live__name">' . esc_html( $page['kicker'] ) . '</p>' : '' )
			. $wall . $buttons . '</div>';
	}
	if ( $shows( 'navigator' ) ) {
		$live['navigator'] = '<div class="lunara-oscars-live lunara-oscars-portal-slot-navigator" data-lunara-site-studio-section="navigator">' . $doors . '</div>';
	}
	if ( $shows( 'doors' ) ) {
		$live['doors'] = str_replace( 'lunara-oscars-portal-links-section ', 'lunara-oscars-portal-links-section is-row ', $markup['doors'] );
	}

	// A poster in these rows is smaller than the same poster in the old grid.
	if ( function_exists( 'lunara_image_sizes_for' ) ) {
		foreach ( array( 'board', 'spotlights', 'titles', 'research', 'winners' ) as $slot ) {
			if ( $shows( $slot ) ) {
				$markup[ $slot ] = str_replace( lunara_image_sizes_for( 'oscars-grid' ), lunara_image_sizes_for( 'oscars-rail' ), $markup[ $slot ] );
			}
		}
	}

	if ( $shows( 'board' ) ) {
		// In the season the board is a ballot (5.8.0); its links and "The Board" still find it.
		$ballot        = lunara_render_ballot( array( 'anchor' => 'oscars-board' ) );
		$live['board'] = '' !== $ballot
			? '<div class="lunara-oscars-live lunara-oscars-portal-slot-board" data-lunara-site-studio-section="board">' . $ballot . '</div>'
			: str_replace( 'class="lunara-home-section lunara-oscars-board ', 'class="lunara-home-section lunara-oscars-board is-rail ', $markup['board'] );
	}

	// Neighbours in the saved order share one list. The first section stands open,
	// or the one the address asks for; a private preview opens all of them.
	$folds = array( 'spotlights', 'titles', 'research', 'linked-reviews', 'winners', 'deep-cuts', 'rotating-winners' );
	$open  = $shows( (string) $page['open'] ) ? (string) $page['open'] : '';
	$list  = '';
	foreach ( (array) $page['order'] as $slot ) {
		if ( ! $shows( $slot ) ) {
			continue;
		}
		if ( ! in_array( $slot, $folds, true ) ) {
			$list = '';
			continue;
		}
		$open          = '' === $open ? $slot : $open;
		$live[ $slot ] = '';
		$list          = '' === $list ? $slot : $list;
		$live[ $list ] .= lunara_oscars_portal_live_fold( $slot, trim( (string) $markup[ $slot ] ), $page['lines'][ $slot ] ?? '', $page['preview'] || $slot === $open );
	}
	foreach ( $folds as $slot ) {
		if ( ! empty( $live[ $slot ] ) && $shows( $slot ) ) {
			$live[ $slot ] = '<div class="lunara-oscars-folds">' . $live[ $slot ] . '</div>';
		}
	}

	// The way to Journal and Reviews stood in the old hero. It now closes the page.
	$last = '';
	foreach ( (array) $page['order'] as $slot ) {
		$last = $shows( $slot ) && '' !== trim( $live[ $slot ] ) ? $slot : $last;
	}
	if ( $shows( 'hero' ) && function_exists( 'lunara_render_pillar_desk' ) ) {
		$live[ $last ] .= (string) lunara_render_pillar_desk( 'oscars', 'oscars-way-on' );
	}
	return $live;
}
