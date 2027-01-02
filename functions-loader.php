<?php
/**
 * Lunara Film Premium — Child Theme Functions (Loader)
 *
 * Split from monolithic functions.php into 12 include files on 2026-04-05.
 * Load order respects cross-file dependencies.
 *
 * @package Lunara_Film
 * @version 3.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$lunara_inc = get_stylesheet_directory() . '/inc/';

// First, so its first mark is the moment the theme starts to load (3.2.141).
// It records nothing unless an admin asks for ?lunara-timing.
require_once $lunara_inc . 'render-timing.php';

// Layer 0 — Foundation (no dependencies).
require_once $lunara_inc . 'setup.php';
require_once $lunara_inc . 'css-delivery.php'; // 5.19.0: the CSS of each type of page, and small copies of the stylesheets.
require_once $lunara_inc . 'helpers.php';
require_once $lunara_inc . 'archive-urls.php'; // 3.2.143: archive sort and filter base URLs.
require_once $lunara_inc . 'attachment-lookups.php'; // 3.2.143: attachment IDs without the slow scan.
require_once $lunara_inc . 'navigation-runtime.php'; // Audited public assets and page lifecycle.
require_once $lunara_inc . 'analytics-off.php'; // 3.2.97: dormant Google Analytics outputs stay off.
require_once $lunara_inc . 'fonts.php';         // 3.2.101: the theme is the only front-end source of @font-face.

// Layer 1 — Independent modules.
require_once $lunara_inc . 'customizer.php';
require_once $lunara_inc . 'press-profile.php'; // Press credibility, 0–5 rubric, critic dossier, and RSS discovery.
require_once $lunara_inc . 'reviews-cpt.php';
require_once $lunara_inc . 'oscar-taxonomy-rewrites.php';
require_once $lunara_inc . 'journal-cpt.php';    // Journal CPT + journal_type taxonomy + per-post meta
require_once $lunara_inc . 'journal-family.php'; // Canonical fields, taxonomy routes, and legacy presentation adapters
require_once $lunara_inc . 'journal-archive-studio.php'; // Focused revisionable Journal archive curation + preview.
require_once $lunara_inc . 'reviews-archive-studio.php'; // Focused revisionable Reviews archive curation + preview.
require_once $lunara_inc . 'oscars-family.php';         // Oscars route-family detectors + the plugin read-path boundary.
require_once $lunara_inc . 'oscars-portal-studio.php';  // Focused revisionable Oscars portal composition + preview.
require_once $lunara_inc . 'editorial-meta.php';
require_once $lunara_inc . 'trailers.php';
require_once $lunara_inc . 'publish-guards.php';
require_once $lunara_inc . 'carousel.php';
require_once $lunara_inc . 'control-desk.php';
if ( is_admin() ) {
    require_once $lunara_inc . 'control-desk-automation.php';
}
// Legacy homepage shortcodes are intentionally not booted from inc/ anymore.
// The monolithic fallback in functions.php still covers older page content while
// the canonical live homepage path remains the section-based front-page template.

// Layer 2 — Shared hub (Debrief data adapters and legacy renderer).
require_once $lunara_inc . 'debrief-resolver.php';
require_once $lunara_inc . 'debrief.php';
require_once $lunara_inc . 'pairing-review-editor.php';
require_once $lunara_inc . 'debrief-public.php';
require_once $lunara_inc . 'debrief-method.php'; // The Debrief Method explainer page + live pairing index.
require_once $lunara_inc . 'shot-reel.php';   // The Still Gallery — [lunara_shot_reel] screening-room shot essays

// Layer 3 — Card rendering (depends on debrief).
require_once $lunara_inc . 'review-rendering.php';

// Layer 4 — Query layer (depends on card builders + debrief).
require_once $lunara_inc . 'queries.php';

// Layer 5 — Oscars data layer, then the homepage sections (depend on all above).
require_once $lunara_inc . 'oscars-data.php'; // Snapshot, winner cards, showcase, spotlight, deep cuts.
require_once $lunara_inc . 'home-sections.php';

// Layer 6 — Oscars portal (depends on home-sections + card builders).
require_once $lunara_inc . 'oscars-portal.php';
require_once $lunara_inc . 'oscars-hero-preload.php'; // 3.2.102: hero backdrop preload, portal poster sizes.
require_once $lunara_inc . 'oscars-portal-live.php';  // 5.2.0: the Wall, the previews and the closed sections on /oscars/.

// Layer 7 — Frontend output (footer, nav, search, content filters, animations).
require_once $lunara_inc . 'blocks.php';
require_once $lunara_inc . 'block-migration.php';
require_once $lunara_inc . 'public-geometry.php'; // Publication-wide block and saved-content geometry.
require_once $lunara_inc . 'review-archive-critical.php';
require_once $lunara_inc . 'journal-archive-critical.php';
require_once $lunara_inc . 'oscars-portal-critical.php';
require_once $lunara_inc . 'oscars-ledger-critical.php'; // Ledger route seed + Dossier variable assembly + label-face marker.
require_once $lunara_inc . 'frontend.php';
require_once $lunara_inc . 'pillar-desk.php'; // Journal, Reviews, and the Oscars as one living desk.
require_once $lunara_inc . 'home-front-desk.php'; // The Home masthead as a printed program (3.2.119).
// Direction D Home sections (3.2.120): each owns one homepage slot, its own
// renderer and its own stylesheet. front-page.php wires slot => renderer.
require_once $lunara_inc . 'home-running-order.php';
require_once $lunara_inc . 'review-wall.php'; // 5.3.0: every review as a poster, by score, by year or newest first.
require_once $lunara_inc . 'connect-films.php'; // 5.4.0: the thread that the Debriefs make between any two films.
require_once $lunara_inc . 'live-names.php'; // 5.5.0: the people and the films that a text names, and what the site holds about them.
require_once $lunara_inc . 'draw-line.php'; // 5.6.0: a reader draws scores through the films of a director, and then sees the line of the site.
require_once $lunara_inc . 'name-film.php'; // 5.7.0: the first words of a review, and the reader names its film. One film each day.
require_once $lunara_inc . 'ballot.php'; // 5.8.0: a reader marks the winners of the next Oscars, beside the calls of the site.
if ( is_readable( $lunara_inc . 'ballot-nominees.php' ) ) { // 5.23.0: the nominees of the Oscars plugin take the place of the first names. The file is new: while a release copies the files, a request can come before it is there.
	require_once $lunara_inc . 'ballot-nominees.php';
}
require_once $lunara_inc . 'ballot-night.php'; // 5.8.0: the winners of that night, and the screen where an editor taps them.
require_once $lunara_inc . 'film-facts.php'; // 5.12.0: where each film of a Debrief plays now, and a still of it, asked in the background.
require_once $lunara_inc . 'debrief-stage.php'; // 5.12.0: the Debrief on one stage, where each companion comes to the reviewed film in its own way.
require_once $lunara_inc . 'debrief-walk.php'; // 5.20.13: the Debrief on the homepage, one scene where a reader walks from film to film.
require_once $lunara_inc . 'more-reviews.php'; // 5.13.1: the posters below the Debrief of a review.
require_once $lunara_inc . 'review-scenes.php'; // 5.20.0: scenes of the film in the text of its review.
require_once $lunara_inc . 'oscar-calls.php'; // 5.13.0: every Oscar prediction on one wall of pictures, and a page for each one.
if ( is_readable( $lunara_inc . 'oscar-desk.php' ) ) { // 5.23.0: the screen where an editor makes and changes all of them. The file is new: while a release copies the files, a request can come before it is there.
	require_once $lunara_inc . 'oscar-desk.php';
}
require_once $lunara_inc . 'journal-headlines.php'; // 5.14.0: the Journal as large headlines, with one picture that follows the reader.
require_once $lunara_inc . 'journal-stories.php'; // 5.14.0: the articles that follow one person or one film, and the page of such a story.
require_once $lunara_inc . 'journal-article.php'; // 5.14.0: the opening picture of an article, and the films and people that it names.
require_once $lunara_inc . 'page-scenes.php'; // 5.21.0: the words of a page beside a film still that changes with them.
require_once $lunara_inc . 'page-scenes-films.php'; // 5.21.0: the films of those scenes.
require_once $lunara_inc . 'page-scenes-scale.php'; // 5.21.0: the films of each score, for the scale.
require_once $lunara_inc . 'page-scenes-editor.php'; // 5.21.0: where an editor chooses those films and their stills.
require_once $lunara_inc . 'share-picture.php'; // 5.15.0: a film in place of the logo, when somebody shares a page without a picture.
require_once $lunara_inc . 'lost-pictures.php'; // 5.16.0: a picture whose file is gone leaves the text.
require_once $lunara_inc . 'frames-colors.php'; // The colors of a film still.
require_once $lunara_inc . 'frames.php'; // The stills of the reviews, the Oscar facts and the Oscar films, ready for a page.
require_once $lunara_inc . 'oscar-facts.php'; // One Oscar fact beside one large still, and one of them each day.
require_once $lunara_inc . 'frames-pages.php'; // The byline, the years, the archives, and a search that finds nothing, as film stills.
require_once $lunara_inc . 'home-stills-that-rhyme.php';
require_once $lunara_inc . 'home-ledger-band.php';
require_once $lunara_inc . 'home-panels.php'; // 3.2.136: which sections sit on the Ledger navy.
require_once $lunara_inc . 'cinematic-home.php';

// Layer 8 — Admin tools (admin-only; no front-end dependencies).
require_once $lunara_inc . 'portrait-organizer.php';

// Layer 9 — Entity surfaces (Phase 2B): movie/person dossiers, archives,
// and their JSON-LD. Depends only on the Lunara Core entity models.
require_once $lunara_inc . 'entity-surfaces.php';
require_once $lunara_inc . 'search-pictures.php'; // 5.17.0: a picture for each result of the search.

// Layer 10 — Hero Command: curated hero deck + overlay intensity. Front-end
// feed override plus the Control Desk studio and its save/search handlers.
require_once $lunara_inc . 'hero-command.php';
require_once $lunara_inc . 'home-carousel-settings.php';
require_once $lunara_inc . 'home-carousels.php';
// Layer 10b — responsive native hero image + preload parity. This module owns
// only image delivery; Hero Command remains the editorial deck source.
require_once $lunara_inc . 'hero-delivery.php';

// Layer 10c — Journal archive cards use uncropped native candidates and a
// bounded WordPress.com Image CDN fallback when attachment metadata has no
// compatible responsive set.
require_once $lunara_inc . 'journal-archive-media.php';
require_once $lunara_inc . 'image-framing.php';
require_once $lunara_inc . 'home-opening.php'; // Home: the position of the lead image, the hero's height, the space between sections (5.7.1).

// Layer 11 — Modular Essay Builder (Design Spec §12): renders the essay
// modules stored in post meta after essay content. It calls no field plugin.
require_once $lunara_inc . 'essay-builder.php';

// Layer 12 — Live Global Search (Design Spec §6): REST endpoint + overlay
// command palette. The branded surface is /search/?q=; /?s= remains legacy-safe.
require_once $lunara_inc . 'live-search.php';

// Layer 13 — Hybrid homepage composition: the Home page's blocks render the
// homepage when present; Homepage Studio saves write through to the blocks.
require_once $lunara_inc . 'home-blocks.php';
// 5.0.0: the fixed page sections as blocks, and the pages composed from them.
require_once $lunara_inc . 'page-sections.php';
require_once $lunara_inc . 'page-blocks.php';
require_once $lunara_inc . 'page-canvas.php';
require_once $lunara_inc . 'html-slices.php'; // Splits rendered HTML into sections.
require_once $lunara_inc . 'site-editor.php'; // Appearance > Editor: header, footer and templates (5.1.0).
require_once $lunara_inc . 'editor-settings.php'; // The design settings in both editors, and what the Customizer keeps (5.9.0).
require_once $lunara_inc . 'editor-stories.php'; // The stories of the homepage, chosen beside their block (5.11.0).
// 3.2.142: a Home section block does not render for an asset scan (GutenKit
// renders the whole page twice in the head to find its own blocks).
require_once $lunara_inc . 'block-scan-guard.php';

// Layer 13b — Curated Grids: fully customizable, per-instance Reviews Grid
// and Journal Grid blocks (hand-picked slots, auto-fill, layout + display
// dials). Depends on card helpers (review-rendering) and CPTs.
require_once $lunara_inc . 'curated-grids.php';

// Layer 13c — Curated Media: one fully customizable image block that renders
// as a gallery, slider, or carousel from a hand-picked, reorderable set of
// media-library images. Loads after curated-grids so it can reuse the shared
// section-header helper; the carousel display reuses lunara-carousel.js.
require_once $lunara_inc . 'curated-media.php';

// Layer 13d — Pairing Showcase: the signature Pair It With as a fully editable,
// per-instance block. Depends on the debrief pair-card helpers (value parser,
// Oscar-ledger pill, where-to-watch) defined in Layer 2's debrief.php.
require_once $lunara_inc . 'pairing-showcase.php';

// Layer 13e — Lunara Studio: editor-only block hub plus starter patterns for
// the flagship blocks and homepage section kit.
require_once $lunara_inc . 'blocks-hub.php';

// Layer 14 — GEO (Design Spec §16): serves /llms.txt, the retrieval-model
// map of the site's authoritative surfaces.
require_once $lunara_inc . 'geo.php';

// Layer 15 — Header Command (Design Spec §9): the Lunara header bar and
// off-canvas navigation behind the Control Desk takeover switch — the
// staged parent-theme exit. Default OFF; zero output while off.
require_once $lunara_inc . 'header-command.php';

// Layer 16 — Design Tokens: dial-level palette/voice overrides from the
// Control Desk, printed as a :root layer over the shipped tokens.
require_once $lunara_inc . 'design-tokens.php';

// Layer 17 — Site Studio foundation. Registry, canonical adapters/services,
// and REST routes must be available outside wp-admin so private front-end
// previews and authenticated API requests do not depend on the admin router.
require_once $lunara_inc . 'site-studio-registry.php';
require_once $lunara_inc . 'site-studio-method.php';
require_once $lunara_inc . 'site-studio-adapters.php';
require_once $lunara_inc . 'site-studio-footer-navigation.php';
require_once $lunara_inc . 'site-studio-utility-recovery.php';
require_once $lunara_inc . 'site-studio-journal-single.php';
require_once $lunara_inc . 'site-studio-debrief-method.php'; // Debrief page words, sections and counts.
require_once $lunara_inc . 'site-studio-oscars-ledger.php';
require_once $lunara_inc . 'site-studio-carousels.php';
require_once $lunara_inc . 'site-studio-home-oscars.php';
require_once $lunara_inc . 'site-studio-rest.php';
require_once $lunara_inc . 'site-studio-archive-media.php';
require_once $lunara_inc . 'site-studio-preview.php';
require_once $lunara_inc . 'editorial-surfaces-customizer.php';
if ( is_admin() ) {
    require_once $lunara_inc . 'site-studio.php';
}

// Signal that every modular include completed. The monolithic fallback uses
// this theme-owned sentinel; LUNARA_CORE_VERSION remains owned by Lunara Core.
if ( ! defined( 'LUNARA_SPLIT_LOADER_ACTIVE' ) ) {
    define( 'LUNARA_SPLIT_LOADER_ACTIVE', true );
}

lunara_render_timing_mark( 'theme_loaded' );
