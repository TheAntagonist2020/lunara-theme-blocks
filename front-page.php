<?php
/**
 * Front Page — Customizer-driven homepage sections.
 *
 * The homepage is composed from the Lunara "Homepage Sections" Customizer
 * controls: each section renders in the configured Section Order and only when
 * its "Show X" toggle is on. The Customizer is the single source of truth —
 * flip a toggle and the section appears or hides; no block content or code
 * snippets required.
 *
 * Only registry slugs that have a real homepage renderer are wired here. The
 * data-only slugs (oscar-spotlight, database, deep-cuts) are intentionally
 * skipped until renderers exist, so their toggles stay inert
 * rather than fataling.
 *
 * History: replaced the 2026-05-10 "Path B" template, which rendered frozen
 * Gutenberg block content from the Home page and ignored these Customizer
 * controls entirely (so "Show Hero" did nothing).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 3.2.141: admin render timing (inc/render-timing.php). Each span is a no-op
// unless an admin asked for ?lunara-timing.
$lunara_time = function_exists( 'lunara_render_timing_span' ) ? 'lunara_render_timing_span' : static function ( $label, $edge ) {};

$lunara_time( 'header', 'begin' );
get_header();
$lunara_time( 'header', 'end' );

// 5.0.0: once the Home page's layout is in blocks (inc/page-canvas.php), the
// blocks are the whole page: the masthead is one of them, their order is
// the page order, and no saved Section Order applies.
$lunara_home_canvas = function_exists( 'lunara_home_canvas_is_active' ) && lunara_home_canvas_is_active();
?>

<div id="primary" class="site-main lunara-front-page<?php echo $lunara_home_canvas ? ' lunara-page-canvas' : ''; ?>">
	<?php
	$lunara_front_door = '';
	if ( ! $lunara_home_canvas && function_exists( 'lunara_render_home_front_door' ) ) {
		$lunara_time( 'front-door', 'begin' );
		$lunara_front_door = (string) lunara_render_home_front_door();
		$lunara_time( 'front-door', 'end' );
	}
	$lunara_front_door_has_canonical_hero = '' !== $lunara_front_door && false !== strpos( $lunara_front_door, 'data-lunara-home-hero-source=' );

	$lunara_uses_block_composition = function_exists( 'lunara_home_uses_block_composition' ) && lunara_home_uses_block_composition();
	// Any rendered front door is the Home hero (the carousel wrapper or, since
	// 3.2.120, the program masthead), so the hero block never renders beneath
	// it. Keyed off the carousel marker alone, the masthead got a second hero.
	$lunara_block_excluded = '' !== $lunara_front_door ? array( 'lunara/cinematic-hero' ) : array();
	// The blocks render once, one at a time (3.2.137), so the alternating
	// panels can be marked on them below; joined, they are the composition.
	$lunara_block_sections = array();
	if ( $lunara_home_canvas ) {
		$lunara_time( 'sections', 'begin' );
		$lunara_block_sections = lunara_page_canvas_sections( lunara_page_canvas_content( lunara_home_front_page_id() ) );
		$lunara_time( 'sections', 'end' );
		$lunara_block_composition = implode( '', array_column( $lunara_block_sections, 'html' ) );
	} elseif ( $lunara_uses_block_composition && function_exists( 'lunara_home_block_composition_sections' ) ) {
		$lunara_time( 'sections', 'begin' );
		$lunara_block_sections = lunara_home_block_composition_sections( $lunara_block_excluded );
		$lunara_time( 'sections', 'end' );
		// 3.2.138: the blocks print in the saved Section Order, the order the
		// header's inline order rules show, so the reading order, the visible
		// order and the panels agree whatever order the stored blocks hold.
		if ( function_exists( 'lunara_home_sort_block_sections' ) && function_exists( 'lunara_get_home_section_order_map' ) ) {
			$lunara_block_sections = lunara_home_sort_block_sections( $lunara_block_sections, lunara_get_home_section_order_map() );
		}
		// 5.20.13: in the season the ballot ends the page.
		$lunara_block_sections[] = array( 'slug' => 'ballot', 'html' => lunara_render_home_ballot() );
		$lunara_block_composition = implode( '', array_column( $lunara_block_sections, 'html' ) );
	} else {
		$lunara_block_composition = $lunara_uses_block_composition && function_exists( 'lunara_render_home_block_composition' )
			? (string) lunara_render_home_block_composition( $lunara_block_excluded )
			: '';
	}

	// Keep Home from shipping without a semantic H1, independent of whichever
	// editable front-door renderer or block composition is active. Existing
	// authored H1s remain authoritative; otherwise this screen-reader heading
	// adds semantics without moving layout. The structured parser avoids false
	// matches in scripts or comments; the regex is only for WordPress versions
	// predating that parser.
	$lunara_home_has_h1  = false;
	$lunara_heading_parts = array( $lunara_front_door, $lunara_block_composition );
	foreach ( $lunara_heading_parts as $lunara_heading_part ) {
		if ( '' === $lunara_heading_part ) {
			continue;
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$lunara_heading_processor = new WP_HTML_Tag_Processor( $lunara_heading_part );
			$lunara_home_has_h1       = $lunara_heading_processor->next_tag( array( 'tag_name' => 'H1' ) );
		} else {
			$lunara_home_has_h1 = (bool) preg_match( '/<h1(?:\s|>)/i', $lunara_heading_part );
		}

		if ( $lunara_home_has_h1 ) {
			break;
		}
	}

	if ( ! $lunara_home_has_h1 ) {
		?>
		<h1 class="screen-reader-text lunara-screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : __( 'Lunara Film', 'lunara-film' ) ); ?></h1>
		<?php
	}

	if ( '' !== $lunara_front_door ) {
		echo $lunara_front_door; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/*
	 * Hybrid composition (3.1.50): when the Home page carries Lunara section
	 * blocks, the blocks ARE the homepage — order is block order, presence is
	 * visibility, and compact editor cards link back to the public result. With no
	 * section blocks present, the Customizer registry below renders exactly
	 * as before (which is also the rollback: remove the blocks, this resumes).
	 */
	if ( $lunara_uses_block_composition ) {
		// The live Home is in block mode, so the alternating panels (3.2.137,
		// inc/home-panels.php) are marked on the blocks exactly as they are on
		// the registry's sections below.
		echo ( $lunara_block_sections && function_exists( 'lunara_home_mark_panels' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			? implode( '', lunara_home_mark_panels( $lunara_block_sections ) )
			: $lunara_block_composition;
		wp_reset_postdata();
		?>
</div>

<?php
		$lunara_time( 'footer', 'begin' );
		get_footer();
		$lunara_time( 'footer', 'end' );
		return;
	}

	/*
	 * Homepage section slug => render callback. Each callback returns a
	 * self-contained <section class="lunara-home-section lunara-home-slot-{slug}">
	 * (its own escaping). Only slugs with a genuine renderer are listed.
	 */
	$lunara_section_renderers = array(
		'hero'           => 'lunara_render_cinematic_hero_carousel',
		'featured'       => 'lunara_render_home_running_order',
		'latest-reviews' => 'lunara_render_homepage_latest_reviews',
		'pairing-desk'   => 'lunara_render_home_stills_that_rhyme',
		'ledger'         => 'lunara_render_home_ledger_band',
		'dispatch'       => 'lunara_render_homepage_journal_lane',
		'oscar-picks'    => 'lunara_render_oscar_picks_carousel',
		'oscar-facts'    => 'lunara_render_oscar_facts_carousel',
	);

	// Any rendered front door is the canonical Home hero: the cinematic wrapper
	// carries the carousel, and the program masthead (3.2.120) carries the lead
	// story. Rendering the legacy Customizer hero beneath either repeats the
	// lead, so the hero slot only renders when there is no front door at all.
	if ( '' !== $lunara_front_door ) {
		unset( $lunara_section_renderers['hero'] );
	}

	// Order the renderable sections by the Customizer "Section Order" setting.
	$lunara_order_map    = function_exists( 'lunara_get_home_section_order_map' ) ? lunara_get_home_section_order_map() : array();
	$lunara_render_slugs = array_keys( $lunara_section_renderers );
	usort(
		$lunara_render_slugs,
		static function ( $a, $b ) use ( $lunara_order_map ) {
			$order_a = isset( $lunara_order_map[ $a ] ) ? (int) $lunara_order_map[ $a ] : 99;
			$order_b = isset( $lunara_order_map[ $b ] ) ? (int) $lunara_order_map[ $b ] : 99;
			return $order_a <=> $order_b;
		}
	);

	// Render each enabled section in order; an off toggle hides it.
	$lunara_rendered_sections = array();
	foreach ( $lunara_render_slugs as $lunara_slug ) {
		$lunara_enabled = function_exists( 'lunara_home_section_is_enabled' ) ? lunara_home_section_is_enabled( $lunara_slug ) : true;
		if ( ! $lunara_enabled ) {
			continue;
		}

		$lunara_callback = $lunara_section_renderers[ $lunara_slug ];
		if ( function_exists( $lunara_callback ) ) {
			$lunara_time( 'section:' . $lunara_slug, 'begin' );
			$lunara_rendered_sections[] = array(
				'slug' => $lunara_slug,
				'html' => (string) ( 'hero' === $lunara_slug
					? call_user_func( $lunara_callback, array( 'first_image_is_lcp' => false ) )
					: call_user_func( $lunara_callback ) ),
			);
			$lunara_time( 'section:' . $lunara_slug, 'end' );
		}
	}

	$lunara_rendered_sections[] = array( 'slug' => 'ballot', 'html' => lunara_render_home_ballot() ); // 5.20.13: in the season it ends the page.

	// Alternating panels (3.2.136, inc/home-panels.php): the sections that
	// render alternate between the ground and the Ledger band's navy.
	$lunara_section_markup = function_exists( 'lunara_home_mark_panels' )
		? lunara_home_mark_panels( $lunara_rendered_sections )
		: array_column( $lunara_rendered_sections, 'html' );
	foreach ( $lunara_section_markup as $lunara_markup ) {
		echo $lunara_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	wp_reset_postdata();
	?>
</div>

<?php
$lunara_time( 'footer', 'begin' );
get_footer();
$lunara_time( 'footer', 'end' );
