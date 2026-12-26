<?php
/**
 * Dedicated Oscars landing page.
 */

get_header();

the_post();

$aat                = function_exists( 'lunara_oscars_reader' ) ? lunara_oscars_reader() : null;
$snapshot           = function_exists( 'lunara_get_home_oscars_snapshot' ) ? lunara_get_home_oscars_snapshot() : array();
$database_spotlight = function_exists( 'lunara_get_home_database_spotlight' ) ? lunara_get_home_database_spotlight() : array();
$deep_cuts          = function_exists( 'lunara_get_home_deep_cuts' ) ? lunara_get_home_deep_cuts() : array();

/*
 * Oscars Portal Studio composer state. The existing owners stay canonical:
 * copy resolves from the lunara_oscars_portal_* text mods and visibility from
 * the lunara_oscars_show_* mods, re-read through the resolved Studio config so
 * an unsaved site renders today's output byte-for-byte while a private preview
 * token can override the whole map. Only the slot order and geometry live in
 * the Studio option.
 */
$oscars_studio_config     = function_exists( 'lunara_oscars_portal_studio_get_public_config' ) ? lunara_oscars_portal_studio_get_public_config() : array();
$oscars_portal_identity   = isset( $oscars_studio_config['identity'] ) && is_array( $oscars_studio_config['identity'] ) ? $oscars_studio_config['identity'] : array();
$oscars_portal_buttons = isset( $oscars_studio_config['buttons'] ) ? $oscars_studio_config['buttons'] : array(
    'ceremony' => get_theme_mod( 'lunara_oscars_ceremony_btn', 'Latest Ceremony' ),
    'ledger' => get_theme_mod( 'lunara_oscars_ledger_btn', 'Open Full Ledger' ),
    'categories' => get_theme_mod( 'lunara_oscars_categories_btn', 'Browse Categories' ),
);
$oscars_quick_start = isset( $oscars_studio_config['quick_start'] ) ? $oscars_studio_config['quick_start'] : array();
$oscars_rotating_winners = isset( $oscars_studio_config['rotating_winners'] ) ? $oscars_studio_config['rotating_winners'] : array();
$oscars_winner_text = static function ( $family, $field, $setting, $default ) use ( $oscars_studio_config ) {
    if ( isset( $oscars_studio_config[$family][$field] ) && is_scalar( $oscars_studio_config[$family][$field] ) && '' !== trim( (string) $oscars_studio_config[$family][$field] ) ) {
        return trim( (string) $oscars_studio_config[$family][$field] );
    }
    return function_exists( 'lunara_theme_mod_text' ) ? lunara_theme_mod_text( $setting, $default ) : $default;
};
$oscars_portal_visibility = isset( $oscars_studio_config['section_visibility'] ) && is_array( $oscars_studio_config['section_visibility'] ) ? $oscars_studio_config['section_visibility'] : array();
$oscars_portal_order      = isset( $oscars_studio_config['section_order'] ) && is_array( $oscars_studio_config['section_order'] ) && ! empty( $oscars_studio_config['section_order'] )
    ? array_values( $oscars_studio_config['section_order'] )
    : array( 'hero', 'navigator', 'board', 'doors', 'spotlights', 'titles', 'research', 'linked-reviews', 'winners', 'deep-cuts', 'rotating-winners' );
$oscars_portal_text       = static function ( $field, $setting, $default ) use ( $oscars_portal_identity ) {
    if ( isset( $oscars_portal_identity[ $field ] ) && is_scalar( $oscars_portal_identity[ $field ] ) && '' !== trim( (string) $oscars_portal_identity[ $field ] ) ) {
        return trim( (string) $oscars_portal_identity[ $field ] );
    }
    return function_exists( 'lunara_theme_mod_text' ) ? lunara_theme_mod_text( $setting, $default ) : $default;
};
$oscars_portal_show       = static function ( $slot, $setting, $default ) use ( $oscars_portal_visibility ) {
    if ( array_key_exists( $slot, $oscars_portal_visibility ) && is_scalar( $oscars_portal_visibility[ $slot ] ) ) {
        return (bool) $oscars_portal_visibility[ $slot ];
    }
    return (bool) get_theme_mod( $setting, $default );
};

// Geometry custom properties are provenance-gated: they stamp the portal root
// only after an explicit Studio save (or inside a private preview), so an
// unsaved site keeps its shipped markup untouched.
// One emitter, two consumers: the route seed wraps these declarations in its
// own selector and this template stamps the identical string onto the root.
// They used to carry separate copies of the property list and gating rules,
// so a new control had to be added twice and a divergence would be silent.
$oscars_portal_geometry_style = function_exists( 'lunara_oscars_portal_variable_declarations' )
    ? lunara_oscars_portal_variable_declarations( $oscars_studio_config )
    : '';

// Typography is Design Tokens state, not Studio state: the route stylesheet's
// Tiempos label rules engage only through this resolver-driven root marker.
$oscars_portal_label_font_class = function_exists( 'lunara_oscars_portal_uses_tiempos_label_face' ) && lunara_oscars_portal_uses_tiempos_label_face()
    ? ' is-label-font-tiempos'
    : '';

$hero_kicker       = $oscars_portal_text( 'kicker', 'lunara_oscars_portal_kicker', 'The Lunara Film Oscar Ledger' );
$hero_title        = $oscars_portal_text( 'title', 'lunara_oscars_portal_title', 'Academy Awards history, treated like a living editorial system.' );
$hero_copy         = '';
$explore_kicker    = $oscars_portal_text( 'explore_kicker', 'lunara_oscars_portal_explore_kicker', 'Explore the Portal' );
$explore_heading   = $oscars_portal_text( 'explore_heading', 'lunara_oscars_portal_explore_heading', 'Start anywhere in the ledger.' );
$reviews_heading   = $oscars_portal_text( 'reviews_heading', 'lunara_oscars_portal_reviews_heading', 'Reviews Inside the Ledger' );
$deep_cuts_heading = $oscars_portal_text( 'deep_cuts_heading', 'lunara_oscars_portal_deep_cuts_heading', 'Oscar Deep Cuts' );
$spotlights_heading = $oscars_portal_text( 'spotlights_heading', 'lunara_oscars_portal_spotlights_heading', 'Latest Ceremony, category by category.' );
$titles_kicker     = $oscars_portal_text( 'titles_kicker', 'lunara_oscars_portal_titles_kicker', 'Poster-Led Entry Points' );
$titles_heading    = $oscars_portal_text( 'titles_heading', 'lunara_oscars_portal_titles_heading', 'Open the ledger through the films themselves.' );
$research_kicker   = $oscars_portal_text( 'research_kicker', 'lunara_oscars_portal_research_kicker', 'Research Mode' );
$research_heading  = $oscars_portal_text( 'research_heading', 'lunara_oscars_portal_research_heading', 'Open the ledger without leaving the portal.' );
$research_copy     = '';
$latest_winners_heading = $oscars_winner_text( 'winners', 'fallback_heading', 'lunara_oscars_latest_winners_heading', 'Latest Ceremony Winners' );
$latest_winners_link_label = $oscars_winner_text( 'winners', 'link_label', 'lunara_oscars_latest_winners_link_label', 'Full Ceremony' );
$rotating_kicker   = $oscars_winner_text( 'rotating_winners', 'kicker', 'lunara_oscars_rotating_winners_kicker', 'Oscars Deep Dive' );
$rotating_heading  = $oscars_winner_text( 'rotating_winners', 'heading', 'lunara_oscars_rotating_winners_heading', 'Ceremony Winners in Rotation' );
$rotating_link_label = $oscars_winner_text( 'rotating_winners', 'link_label', 'lunara_oscars_rotating_winners_link_label', 'Open This Ceremony' );

$rotating_enabled  = $oscars_portal_show( 'rotating-winners', 'lunara_oscars_rotating_winners_enabled', true );
$rotating_count    = max( 4, min( 16, absint( isset( $oscars_rotating_winners['count'] ) ? $oscars_rotating_winners['count'] : get_theme_mod( 'lunara_oscars_rotating_winners_count', 10 ) ) ) );
$rotating_autoplay = max( 0, min( 12000, absint( isset( $oscars_rotating_winners['autoplay_ms'] ) ? $oscars_rotating_winners['autoplay_ms'] : get_theme_mod( 'lunara_oscars_rotating_winners_autoplay', 7200 ) ) ) );
if ( function_exists( 'lunara_slider_interval' ) ) { $rotating_autoplay = lunara_slider_interval( $rotating_autoplay ); }
$show_hero           = $oscars_portal_show( 'hero', 'lunara_oscars_show_hero', true );
$show_portal_links   = $oscars_portal_show( 'doors', 'lunara_oscars_show_portal_links', true );
$show_spotlights     = $oscars_portal_show( 'spotlights', 'lunara_oscars_show_spotlights', true );
$show_title_cards    = $oscars_portal_show( 'titles', 'lunara_oscars_show_title_cards', true );
$show_research       = $oscars_portal_show( 'research', 'lunara_oscars_show_research', true );
$show_latest_winners = $oscars_portal_show( 'winners', 'lunara_oscars_show_latest_winners', true );
$show_deep_cuts      = $oscars_portal_show( 'deep-cuts', 'lunara_oscars_show_deep_cuts', true );
$show_linked_reviews = $oscars_portal_show( 'linked-reviews', 'lunara_oscars_show_linked_reviews', false );
$rotating_showcase = ( $rotating_enabled && function_exists( 'lunara_get_rotating_oscars_ceremony_showcase' ) )
    ? lunara_get_rotating_oscars_ceremony_showcase( $rotating_count )
    : array();
$rotating_cards    = is_array( $rotating_showcase['winner_cards'] ?? null ) ? $rotating_showcase['winner_cards'] : array();

$best_picture      = is_array( $snapshot['best_picture'] ?? null ) ? $snapshot['best_picture'] : array();
$best_visual       = is_array( $best_picture['visual'] ?? null ) ? $best_picture['visual'] : array();
$spotlights        = array_slice( (array) ( $snapshot['spotlights'] ?? array() ), 0, 6 );
$title_cards       = array_slice( (array) ( $database_spotlight['cards'] ?? array() ), 0, 5 );

/**
 * Latest Ceremony Winners data.
 * Uses the shared Oscars winner-card builder so the section stays aligned
 * with the Academy Awards plugin data layer. Resolved here rather than at the
 * point of render because the navigator — emitted well above the section —
 * must know whether the section will actually exist before it links to it.
 * @since 2026-04-20
 */
$aat_instance       = function_exists( 'lunara_oscars_reader' ) ? lunara_oscars_reader() : null;
$ceremony_label_str = ! empty( $snapshot['ceremony_label'] ) ? $snapshot['ceremony_label'] : '';
$ceremony_url_str   = ! empty( $snapshot['ceremony_url'] ) ? $snapshot['ceremony_url'] : home_url( '/oscars/' );
$winner_cards       = array();

/*
 * The snapshot carries winner_map from v7 on. Older cached payloads (v6 and
 * any object cache that outlives a deploy) do not, so the map is rebuilt from
 * the rollup those payloads DO carry rather than letting the section go dark
 * for the life of the stale entry — which is exactly how this section spent
 * its entire existence unrendered.
 */
$winner_map = (array) ( $snapshot['winner_map'] ?? array() );
if ( empty( $winner_map ) && function_exists( 'lunara_build_oscars_winner_map' ) ) {
    $winner_map = lunara_build_oscars_winner_map( $snapshot['rollup']['winner_rows'] ?? array() );
}

if ( function_exists( 'lunara_build_oscars_ceremony_winner_cards' ) ) {
    $winner_cards = lunara_build_oscars_ceremony_winner_cards(
        $winner_map,
        $aat_instance,
        12,
        array(
            'use_curated_photos'   => false,
            'prefer_backdrop'      => false,
            'prefer_person_visuals' => true,
            'title_visual_size'    => 'medium_large',
            'person_visual_size'   => 'medium_large',
        )
    );
}

if ( function_exists( 'lunara_normalize_visual_package_image_sizes' ) ) {
    $best_visual = lunara_normalize_visual_package_image_sizes( $best_visual, 'w500', 'w780' );

    foreach ( $spotlights as $spotlight_index => $spotlight ) {
        if ( ! empty( $spotlight['visual'] ) && is_array( $spotlight['visual'] ) ) {
            $spotlights[ $spotlight_index ]['visual'] = lunara_normalize_visual_package_image_sizes( $spotlight['visual'], 'w500', 'w780' );
        }
    }

    foreach ( $title_cards as $card_index => $card ) {
        if ( ! empty( $card['visual'] ) && is_array( $card['visual'] ) ) {
            $title_cards[ $card_index ]['visual'] = lunara_normalize_visual_package_image_sizes( $card['visual'], 'w500', 'w780' );
        }
    }

    foreach ( $rotating_cards as $card_index => $card ) {
        if ( ! empty( $card['_visual'] ) && is_array( $card['_visual'] ) ) {
            $rotating_cards[ $card_index ]['_visual'] = lunara_normalize_visual_package_image_sizes( $card['_visual'], 'w500', 'w780' );
        }
    }

    foreach ( $winner_cards as $card_index => $winner_card ) {
        if ( ! empty( $winner_card['_visual'] ) && is_array( $winner_card['_visual'] ) ) {
            $winner_cards[ $card_index ]['_visual'] = lunara_normalize_visual_package_image_sizes( $winner_card['_visual'], 'w500', 'w780' );
        }
    }
}

// The Winners section renders only when there is ceremony data to show, so the
// navigator link is bound to the same condition — a link is never emitted for a
// section that will not exist.
$has_latest_winners = ( $show_latest_winners && ! empty( $winner_cards ) );

$database_url      = trim( (string) ( $snapshot['database_url'] ?? ( $database_spotlight['database_url'] ?? home_url( '/oscars/' ) ) ) );
$categories_url    = trim( (string) ( $snapshot['categories_url'] ?? ( $database_spotlight['categories_url'] ?? home_url( '/oscars/categories/' ) ) ) );
$ceremony_url      = trim( (string) ( $snapshot['ceremony_url'] ?? home_url( '/oscars/ceremony/' ) ) );
$ceremony_label    = trim( (string) ( $snapshot['ceremony_label'] ?? 'Latest Ceremony' ) );
$year_label        = trim( (string) ( $snapshot['year_label'] ?? '' ) );
$research_anchor   = '#oscars-research';
$database_landing_url = remove_query_arg( 'view', $database_url );
$database_table_url   = add_query_arg( 'view', 'table', $database_url );
$database_landing_url = $database_landing_url . $research_anchor;
$database_table_url   = $database_table_url . $research_anchor;
// "Full Ledger" opens the Oscar Ledger Explorer when the plugin serves it; the
// in-page research table stays the fallback and keeps its own Data Explorer card.
$ledger_url           = function_exists( 'lunara_oscars_explorer_url' ) ? lunara_oscars_explorer_url() : '';
$ledger_url           = '' !== $ledger_url ? $ledger_url : $database_table_url;
$table_view_requested = isset( $_GET['view'] ) && 'table' === sanitize_key( wp_unslash( $_GET['view'] ) );
$about_url         = ( $aat && method_exists( $aat, 'get_about_url' ) ) ? $aat->get_about_url() : home_url( '/oscars/about/' );
$ceremonies_url    = ( $aat && method_exists( $aat, 'get_ceremonies_index_url' ) ) ? $aat->get_ceremonies_index_url() : home_url( '/oscars/ceremonies/' );
// 3.2.102: one resolver for the backdrop, shared with the <head> preload (inc/oscars-hero-preload.php).
$hero_backdrop_url = function_exists( 'lunara_oscars_hero_backdrop_url' )
    ? lunara_oscars_hero_backdrop_url()
    : trim( (string) ( $best_visual['backdrop_url'] ?? '' ) );
$hero_style        = '';

if ( '' !== $hero_backdrop_url ) {
    // 3.2.100: the backdrop URL also rides on a custom property so the phone
    // rules in lunara-oscars-portal.css can re-lay it as a band without
    // repeating the URL (an inline style can only be overridden with !important).
    $hero_style = "--lunara-oscars-hero-backdrop: url('" . esc_url( $hero_backdrop_url ) . "'); background-image: linear-gradient(112deg, rgba(7,16,27,.9) 0%, rgba(7,16,27,.66) 34%, rgba(7,16,27,.34) 58%, rgba(7,16,27,.9) 100%), var(--lunara-oscars-hero-backdrop); background-size: cover; background-position: center;";
}

$hero_title_card = array();
if ( ! empty( $best_picture ) ) {
    $hero_title_card = array(
        'title'     => trim( (string) ( $best_picture['film'] ?? '' ) ),
        'url'       => trim( (string) ( $best_picture['film_url'] ?? $ceremony_url ) ),
        'visual'    => $best_visual,
        'eyebrow'   => 'Latest Best Picture',
        'meta_line' => trim( (string) $ceremony_label . ( $year_label !== '' ? ' / ' . $year_label : '' ) ),
        'body'      => trim( (string) ( $snapshot['summary'] ?? $snapshot['winner_record'] ?? '' ) ),
    );
} elseif ( ! empty( $title_cards[0] ) ) {
    $hero_title_card = array(
        'title'     => trim( (string) ( $title_cards[0]['title'] ?? '' ) ),
        'url'       => trim( (string) ( $title_cards[0]['url'] ?? $database_url ) ),
        'visual'    => is_array( $title_cards[0]['visual'] ?? null ) ? $title_cards[0]['visual'] : array(),
        'eyebrow'   => 'Featured Portal Entry',
        'meta_line' => trim( (string) ( $title_cards[0]['categories_line'] ?? '' ) ),
        'body'      => '',
    );
}

$portal_stats = array(
    array(
        'label' => 'Ceremony',
        'value' => $ceremony_label,
    ),
    array(
        'label' => 'Year',
        'value' => $year_label !== '' ? $year_label : 'Live',
    ),
    array(
        'label' => 'Rows',
        'value' => number_format_i18n( intval( $database_spotlight['records_total'] ?? 0 ) ),
        'count' => max( 0, intval( $database_spotlight['records_total'] ?? 0 ) ),
    ),
    array(
        'label' => 'Categories',
        'value' => number_format_i18n( intval( $database_spotlight['categories_total'] ?? 0 ) ),
        'count' => max( 0, intval( $database_spotlight['categories_total'] ?? 0 ) ),
    ),
);

// Backdrop images keyed by portal card to keep the top-level gateway visual.
// One map: the daily visual warmer (inc/oscars-portal.php) warms these same films.
$portal_backdrop_map = function_exists( 'lunara_oscars_portal_door_backdrop_map' ) ? lunara_oscars_portal_door_backdrop_map() : array();
$portal_backdrops = array();

if ( $aat && method_exists( $aat, 'get_title_visual_package' ) ) {
    foreach ( $portal_backdrop_map as $key => $imdb_id ) {
        $visual   = $aat->get_title_visual_package( $imdb_id, 'large' );
        $backdrop = trim( (string) ( $visual['backdrop_url'] ?? '' ) );

        $portal_backdrops[ $key ] = function_exists( 'lunara_resize_tmdb_image_url' ) ? lunara_resize_tmdb_image_url( $backdrop, 'w780' ) : $backdrop;
    }
}

$portal_link_defaults = array(
    1 => array(
        'kicker'   => 'Ceremonies',
        'title'    => 'Ceremony Archive',
        'copy'     => '',
        'url'      => $ceremonies_url,
        'backdrop' => $portal_backdrops['Ceremonies'] ?? '',
    ),
    2 => array(
        'kicker'   => 'Categories',
        'title'    => 'Category History',
        'copy'     => '',
        'url'      => $categories_url,
        'backdrop' => $portal_backdrops['Categories'] ?? '',
    ),
    3 => array(
        'kicker'   => 'Ledger',
        'title'    => 'Full Ledger',
        'copy'     => '',
        'url'      => $ledger_url,
        'backdrop' => $portal_backdrops['Ledger'] ?? '',
    ),
    4 => array(
        'kicker'   => 'About',
        'title'    => 'Ledger Method',
        'copy'     => '',
        'url'      => $about_url,
        'backdrop' => $portal_backdrops['About'] ?? '',
    ),
);
$portal_links = array();

foreach ( $portal_link_defaults as $slot => $defaults ) {
    $card_key = array( 1 => 'ceremonies', 2 => 'categories', 3 => 'ledger', 4 => 'method' )[$slot];
    $card = isset( $oscars_quick_start[$card_key] ) ? $oscars_quick_start[$card_key] : array();
    if ( ! ( array_key_exists( 'enabled', $card ) ? $card['enabled'] : get_theme_mod( 'lunara_oscars_portal_card_' . $slot . '_enabled', true ) ) ) {
        continue;
    }

    $card_url = trim( (string) ( isset( $card['url'] ) ? $card['url'] : get_theme_mod( 'lunara_oscars_portal_card_' . $slot . '_url', $defaults['url'] ) ) );
    if ( '' === $card_url ) {
        $card_url = $defaults['url'];
    }

    if ( 3 === $slot ) {
        // A saved copy of the old ledger link (the base, the table view or its
        // #oscars-research anchor) follows the Full Ledger default.
        $normalized_card_url = untrailingslashit( remove_query_arg( 'view', explode( '#', $card_url, 2 )[0] ) );
        $normalized_base_url = untrailingslashit( remove_query_arg( 'view', explode( '#', $database_url, 2 )[0] ) );

        if ( $normalized_card_url === $normalized_base_url ) {
            $card_url = $ledger_url;
        }
    }

    $portal_links[] = array(
        'kicker'   => isset( $card['kicker'] ) ? $card['kicker'] : ( function_exists( 'lunara_theme_mod_text' ) ? lunara_theme_mod_text( 'lunara_oscars_portal_card_' . $slot . '_kicker', $defaults['kicker'] ) : $defaults['kicker'] ),
        'title'    => isset( $card['title'] ) ? $card['title'] : ( function_exists( 'lunara_theme_mod_text' ) ? lunara_theme_mod_text( 'lunara_oscars_portal_card_' . $slot . '_title', $defaults['title'] ) : $defaults['title'] ),
        'copy'     => isset( $card['copy'] ) ? $card['copy'] : ( function_exists( 'lunara_theme_mod_text' ) ? lunara_theme_mod_text( 'lunara_oscars_portal_card_' . $slot . '_copy', $defaults['copy'] ) : $defaults['copy'] ),
        'url'      => $card_url,
        'backdrop' => $defaults['backdrop'],
    );
}

$research_cards = array(
    array(
        'kicker'   => 'Data Explorer',
        'title'    => 'Open the full research table.',
        'copy'     => '',
        'url'      => $database_table_url,
        'backdrop' => $portal_backdrops['Ledger'] ?? '',
    ),
    array(
        'kicker'   => 'Poster View',
        'title'    => 'Return to the faster poster-led front door.',
        'copy'     => '',
        'url'      => $database_landing_url,
        'backdrop' => $portal_backdrops['About'] ?? '',
    ),
    array(
        'kicker'   => 'Latest Ceremony',
        'title'    => 'Open the newest Oscar race as a full ceremony page.',
        'copy'     => '',
        'url'      => $ceremony_url,
        'backdrop' => $portal_backdrops['Ceremonies'] ?? '',
    ),
    array(
        'kicker'   => 'Categories',
        'title'    => 'Pivot into category history immediately.',
        'copy'     => '',
        'url'      => $categories_url,
        'backdrop' => $portal_backdrops['Categories'] ?? '',
    ),
);

$best_picture_category_url = home_url( '/oscars/category/best-picture/' );
$profile_file_url          = trim( (string) ( $hero_title_card['url'] ?? '' ) );

if ( '' === $profile_file_url ) {
    $profile_file_url = $database_landing_url;
}

$command_cards = array(
    array(
        'kicker' => 'Premium Category',
        'title'  => 'Best Picture Dossier',
        'meta'   => 'Winners, nominees, eras',
        'url'    => $best_picture_category_url,
    ),
    array(
        'kicker' => 'Current Race',
        'title'  => $ceremony_label,
        'meta'   => '' !== $year_label ? $year_label : 'Latest ceremony',
        'url'    => $ceremony_url,
    ),
    array(
        'kicker' => 'Profile File',
        'title'  => ! empty( $hero_title_card['title'] ) ? $hero_title_card['title'] : 'Featured Title',
        'meta'   => 'Film ledger profile',
        'url'    => $profile_file_url,
    ),
    array(
        'kicker' => 'Research Table',
        'title'  => 'Full Ledger',
        'meta'   => number_format_i18n( intval( $database_spotlight['records_total'] ?? 0 ) ) . ' rows',
        'url'    => $ledger_url,
    ),
);
?>
<div id="primary" class="site-main lunara-oscars-portal<?php echo esc_attr( $oscars_portal_label_font_class ); ?>" data-lunara-theme-version="<?php echo esc_attr( (string) wp_get_theme()->get( 'Version' ) ); ?>"<?php if ( '' !== $oscars_portal_geometry_style ) : ?> style="<?php echo esc_attr( $oscars_portal_geometry_style ); ?>"<?php endif; ?>>
    <?php if ( empty( $snapshot ) && empty( $database_spotlight ) ) : ?>
        <section class="lunara-home-section lunara-archive-hero">
            <p class="lunara-archive-hero-kicker"><?php echo esc_html( $hero_kicker ); ?></p>
            <h1 class="lunara-archive-hero-title"><?php echo esc_html( get_the_title() ); ?></h1>
        </section>
        <section class="lunara-home-section">
            <div class="lunara-journal-single-content">
                <?php the_content(); ?>
            </div>
        </section>
    <?php else : ?>
<?php // Route slot composer: every top-level portal section — and the structural whitespace around it — is captured into $oscars_slot_markup and re-emitted through lunara_oscars_portal_render_sections below. Visibility stays enforced inside each capture by the same theme-mod-backed booleans the template always used (preview-aware through the resolved Studio config), so a hidden section keeps leaving exactly the residue it left before and the default order reproduces today's byte stream. ?>
<?php $oscars_slot_markup = array(); ob_start(); ?>
        <?php if ( $show_hero ) : ?>
        <section class="lunara-home-section lunara-oscars-portal-hero lunara-oscars-portal-slot-hero<?php echo '' !== $hero_style ? ' has-backdrop' : ''; ?>" data-lunara-site-studio-section="hero"<?php if ( '' !== $hero_style ) : ?> style="<?php echo esc_attr( $hero_style ); ?>"<?php endif; ?>>
            <?php if ( '' !== $hero_style ) : // 3.2.100: on phones the backdrop is painted by this band (see lunara-oscars-portal.css), not by the section; hidden on desktop. ?>
            <div class="lunara-oscars-hero-band" aria-hidden="true"></div>
            <?php endif; ?>
            <div class="lunara-oscars-portal-hero-grid">
                <div class="lunara-oscars-portal-copy">
                    <p class="lunara-home-section-kicker"><?php echo esc_html( $hero_kicker ); ?></p>
                    <h1 class="lunara-home-hero-title"><?php echo esc_html( $hero_title ); ?></h1>
                    <?php if ( '' !== trim( (string) $hero_copy ) ) : ?>
                        <p class="lunara-home-hero-copy"><?php echo esc_html( $hero_copy ); ?></p>
                    <?php endif; ?>
                    <?php if ( function_exists( 'lunara_render_pillar_desk' ) ) { echo lunara_render_pillar_desk( 'oscars' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                    <div class="lunara-oscars-portal-actions">
                        <a class="lunara-button lunara-button-primary" href="<?php echo esc_url( $ceremony_url ); ?>"><?php echo esc_html( $oscars_portal_buttons['ceremony'] ); ?></a>
                        <a class="lunara-button lunara-button-secondary" href="<?php echo esc_url( $ledger_url ); ?>"><?php echo esc_html( $oscars_portal_buttons['ledger'] ); ?></a>
                        <a class="lunara-button-ghost" href="<?php echo esc_url( $categories_url ); ?>"><?php echo esc_html( $oscars_portal_buttons['categories'] ); ?></a>
                    </div>

                    <div class="lunara-oscars-portal-stat-grid">
                        <?php foreach ( $portal_stats as $stat ) : ?>
                            <div class="lunara-oscars-portal-stat">
                                <span class="lunara-oscars-portal-stat-label"><?php echo esc_html( $stat['label'] ); ?></span>
                                <strong class="lunara-oscars-portal-stat-value"<?php echo ! empty( $stat['count'] ) ? ' data-lunara-count-to="' . esc_attr( (string) (int) $stat['count'] ) . '"' : ''; ?>><?php echo esc_html( $stat['value'] ); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ( ! empty( $hero_title_card ) ) : ?>
                    <a class="lunara-oscars-portal-feature-card" href="<?php echo esc_url( $hero_title_card['url'] ?? $database_url ); ?>">
                        <?php
                        $hero_feature_poster_url  = trim( (string) ( $hero_title_card['visual']['poster_url'] ?? '' ) );
                        $hero_feature_poster_html = ! empty( $hero_title_card['visual']['poster_html'] )
                            ? (string) $hero_title_card['visual']['poster_html']
                            : '';

                        if ( '' !== $hero_feature_poster_html ) {
                            $hero_feature_poster_html = str_replace( 'loading="lazy"', 'loading="eager" fetchpriority="high"', $hero_feature_poster_html );
                            if ( function_exists( 'lunara_oscars_poster_sizes' ) ) {
                                $hero_feature_poster_html = lunara_oscars_poster_sizes( $hero_feature_poster_html, lunara_oscars_poster_sizes_for( 'hero' ) );
                            }
                            // 3.2.102: the <img> covers the card; an inline background-image behind it is a second download of the same poster.
                            $hero_feature_poster_url = '';
                        }
                        ?>
                        <div class="lunara-oscars-portal-feature-poster<?php echo '' !== $hero_feature_poster_url ? ' has-poster-bg' : ''; ?>"><?php // 3.2.154: no inline background; the deferred stylesheet hides it, but the download had started. ?>
                            <?php if ( ! empty( $hero_title_card['visual']['poster_html'] ) ) : ?>
                                <?php echo $hero_feature_poster_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php elseif ( ! empty( $hero_title_card['visual']['poster_url'] ) ) : ?>
                                <img src="<?php echo esc_url( $hero_title_card['visual']['poster_url'] ); ?>" alt="<?php echo esc_attr( $hero_title_card['title'] ); ?>" loading="eager" fetchpriority="high" decoding="async" />
                            <?php elseif ( ! empty( $hero_title_card['visual']['card_fallback_html'] ) ) : ?>
                                <?php echo $hero_title_card['visual']['card_fallback_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php else : ?>
                                <div class="aat-filmography-poster-placeholder"><div class="aat-fallback-inner"><div class="aat-fallback-kicker">Oscar Portal</div><div class="aat-fallback-title small"><?php echo esc_html( $hero_title_card['title'] ); ?></div></div></div>
                            <?php endif; ?>
                        </div>
                        <div class="lunara-oscars-portal-feature-copy">
                            <p class="lunara-oscars-portal-feature-kicker"><?php echo esc_html( $hero_title_card['eyebrow'] ); ?></p>
                            <h2><?php echo esc_html( $hero_title_card['title'] ); ?></h2>
                            <?php if ( '' !== trim( (string) $hero_title_card['meta_line'] ) ) : ?>
                                <p class="lunara-oscars-portal-feature-meta"><?php echo esc_html( $hero_title_card['meta_line'] ); ?></p>
                            <?php endif; ?>
                            <?php if ( '' !== trim( (string) $hero_title_card['body'] ) ) : ?>
                                <p class="lunara-oscars-portal-feature-body"><?php echo esc_html( $hero_title_card['body'] ); ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endif; ?>

                <nav class="lunara-oscars-command-rail" aria-label="<?php esc_attr_e( 'Oscar Ledger command routes', 'lunara-film' ); ?>">
                    <?php foreach ( $command_cards as $command_card ) : ?>
                        <a class="lunara-oscars-command-card" href="<?php echo esc_url( $command_card['url'] ); ?>">
                            <span class="lunara-oscars-command-kicker"><?php echo esc_html( $command_card['kicker'] ); ?></span>
                            <strong><?php echo esc_html( $command_card['title'] ); ?></strong>
                            <span class="lunara-oscars-command-meta"><?php echo esc_html( $command_card['meta'] ); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </section>
        <?php endif; ?>
<?php $oscars_slot_markup['hero'] = ob_get_clean(); ob_start(); ?>

        <?php $lunara_board_html = function_exists( 'lunara_render_oscars_prediction_board' ) ? lunara_render_oscars_prediction_board() : ''; ?>

        <?php if ( $show_portal_links && ! empty( $portal_links ) ) : ?>
        <nav class="lunara-oscars-navigator" data-lunara-site-studio-section="navigator" aria-label="<?php esc_attr_e( 'Ledger navigator', 'lunara-film' ); ?>">
            <span class="lunara-oscars-navigator-label"><?php esc_html_e( 'Ledger', 'lunara-film' ); ?></span>
            <?php if ( '' !== $lunara_board_html ) : ?><a href="#oscars-board"><?php esc_html_e( 'The Board', 'lunara-film' ); ?></a><?php endif; ?>
            <a href="#oscars-doors"><?php esc_html_e( 'Quick Start', 'lunara-film' ); ?></a>
            <?php if ( $show_spotlights ) : ?><a href="#oscars-spotlights"><?php esc_html_e( 'Spotlights', 'lunara-film' ); ?></a><?php endif; ?>
            <?php if ( $show_title_cards ) : ?><a href="#oscars-titles"><?php esc_html_e( 'Titles', 'lunara-film' ); ?></a><?php endif; ?>
            <?php if ( $show_research ) : ?><a href="#oscars-research"><?php esc_html_e( 'Research', 'lunara-film' ); ?></a><?php endif; ?>
            <?php if ( $show_linked_reviews ) : ?><a href="#oscars-reviews"><?php esc_html_e( 'Reviews', 'lunara-film' ); ?></a><?php endif; ?>
            <?php if ( $has_latest_winners ) : ?><a href="#oscars-winners"><?php esc_html_e( 'Winners', 'lunara-film' ); ?></a><?php endif; ?>
            <?php if ( $show_deep_cuts ) : ?><a href="#oscars-deep-cuts"><?php esc_html_e( 'Deep Cuts', 'lunara-film' ); ?></a><?php endif; ?>
        </nav>
        <?php endif; ?>
<?php $oscars_slot_markup['navigator'] = ob_get_clean(); ob_start(); ?>

        <?php echo preg_replace( '/(<section\b)/', '$1 data-lunara-site-studio-section="board"', $lunara_board_html, 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes internally. ?>
<?php $oscars_slot_markup['board'] = ob_get_clean(); ob_start(); ?>

        <?php if ( $show_portal_links && ! empty( $portal_links ) ) : ?>
        <section id="oscars-doors" class="lunara-home-section lunara-oscars-portal-links-section lunara-oscars-portal-slot-portal-links" data-lunara-site-studio-section="doors">
                <div class="lunara-home-section-header">
                    <div>
                    <p class="lunara-home-section-kicker"><?php echo esc_html( $explore_kicker ); ?></p>
                    <h2 class="lunara-home-section-title"><?php echo esc_html( $explore_heading ); ?></h2>
                </div>
            </div>

            <div class="lunara-oscars-portal-link-grid">
                <?php foreach ( $portal_links as $portal_link ) :
                    $backdrop_url = trim( (string) ( $portal_link['backdrop'] ?? '' ) );
                    // 3.2.157: the door keeps its backdrop class but prints no inline background (see inc/oscars-portal.php).
                    $backdrop_cls = '' !== $backdrop_url ? ' has-backdrop' : '';
                ?>
                    <a class="lunara-oscars-portal-link-card<?php echo esc_attr( $backdrop_cls ); ?>" href="<?php echo esc_url( $portal_link['url'] ); ?>">
                        <p class="lunara-oscars-portal-link-kicker"><?php echo esc_html( $portal_link['kicker'] ); ?></p>
                        <h3><?php echo esc_html( $portal_link['title'] ); ?></h3>
                        <?php if ( '' !== trim( (string) $portal_link['copy'] ) ) : ?>
                            <p><?php echo esc_html( $portal_link['copy'] ); ?></p>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
<?php $oscars_slot_markup['doors'] = ob_get_clean(); ob_start(); ?>

        <?php if ( $show_spotlights && ! empty( $spotlights ) ) : ?>
            <section id="oscars-spotlights" class="lunara-home-section lunara-oscars-portal-spotlights lunara-oscars-portal-slot-spotlights" data-lunara-site-studio-section="spotlights">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker"><?php echo esc_html( $ceremony_label ); ?></p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $spotlights_heading ); ?></h2>
                    </div>
                </div>

                <div class="lunara-oscars-portal-spotlight-grid">
                    <?php foreach ( $spotlights as $spotlight ) :
                        $sl_visual = is_array( $spotlight['visual'] ?? null ) ? $spotlight['visual'] : array();
                        $sl_winner = intval( $spotlight['winner'] ?? 0 );
                        $sl_poster_url = trim( (string) ( $sl_visual['poster_url'] ?? '' ) );
                    ?>
                        <article class="lunara-oscars-portal-spotlight-card<?php echo $sl_winner ? ' is-winner' : ''; ?>">
                            <?php $spotlight_primary_url = ! empty( $spotlight['primary_url'] ) ? $spotlight['primary_url'] : ( $spotlight['url'] ?? $database_url ); ?>
                            <?php if ( ! empty( $sl_visual['poster_html'] ) ) : ?>
                                <a class="lunara-oscars-spotlight-media-link" href="<?php echo esc_url( $spotlight_primary_url ); ?>">
                                    <div class="lunara-oscars-spotlight-poster<?php echo '' !== $sl_poster_url ? ' has-poster-bg' : ''; ?>"><?php // 3.2.154: no inline background (see the winner plates in inc/oscars-data.php). ?>
                                        <?php echo function_exists( 'lunara_oscars_poster_sizes' ) ? lunara_oscars_poster_sizes( $sl_visual['poster_html'], lunara_oscars_poster_sizes_for( 'grid' ) ) : $sl_visual['poster_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </div>
                                </a>
                            <?php elseif ( ! empty( $sl_visual['poster_url'] ) ) : ?>
                                <a class="lunara-oscars-spotlight-media-link" href="<?php echo esc_url( $spotlight_primary_url ); ?>">
                                    <div class="lunara-oscars-spotlight-poster has-poster-bg">
                                        <?php echo function_exists( 'lunara_oscars_winner_photo_img' ) ? lunara_oscars_winner_photo_img( $sl_visual['poster_url'], (string) ( $spotlight['primary_label'] ?? '' ), '', array( 2, 3 ) ) : '<img src="' . esc_url( $sl_visual['poster_url'] ) . '" alt="' . esc_attr( $spotlight['primary_label'] ?? '' ) . '" loading="lazy" decoding="async" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the builder. ?>
                                    </div>
                                </a>
                            <?php else : ?>
                                <a class="lunara-oscars-spotlight-media-link" href="<?php echo esc_url( $spotlight_primary_url ); ?>">
                                    <div class="lunara-oscars-spotlight-poster lunara-oscars-spotlight-poster--fallback">
                                        <span><?php echo esc_html( $spotlight['primary_label'] ?? '' ); ?></span>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <div class="lunara-oscars-spotlight-card-copy">
                                <?php if ( ! empty( $spotlight['category_url'] ) ) : ?>
                                    <p class="lunara-oscars-portal-spotlight-category"><a class="lunara-oscars-text-link lunara-oscars-text-link--meta" href="<?php echo esc_url( $spotlight['category_url'] ); ?>"><?php echo esc_html( $spotlight['category_label'] ?? 'Category' ); ?></a></p>
                                <?php else : ?>
                                    <p class="lunara-oscars-portal-spotlight-category"><?php echo esc_html( $spotlight['category_label'] ?? 'Category' ); ?></p>
                                <?php endif; ?>
                                <h3>
                                    <?php if ( ! empty( $spotlight_primary_url ) ) : ?>
                                        <a class="lunara-oscars-text-link" href="<?php echo esc_url( $spotlight_primary_url ); ?>"><?php echo esc_html( $spotlight['primary_label'] ?? $spotlight['film'] ?? '' ); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html( $spotlight['primary_label'] ?? $spotlight['film'] ?? '' ); ?>
                                    <?php endif; ?>
                                </h3>
                                <?php if ( ! empty( $spotlight['secondary_label'] ) ) : ?>
                                    <p class="lunara-oscars-portal-spotlight-secondary">
                                        <?php if ( ! empty( $spotlight['secondary_url'] ) ) : ?>
                                            <a class="lunara-oscars-text-link lunara-oscars-text-link--secondary" href="<?php echo esc_url( $spotlight['secondary_url'] ); ?>"><?php echo esc_html( $spotlight['secondary_label'] ); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html( $spotlight['secondary_label'] ); ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ( ! empty( $spotlight['year'] ) ) : ?>
                                    <p class="lunara-oscars-portal-spotlight-meta"><?php echo esc_html( $spotlight['year'] ); ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
<?php $oscars_slot_markup['spotlights'] = ob_get_clean(); ob_start(); ?>

        <?php if ( $show_title_cards && ! empty( $title_cards ) ) : ?>
            <section id="oscars-titles" class="lunara-home-section lunara-oscars-portal-titles lunara-oscars-portal-slot-titles" data-lunara-site-studio-section="titles">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker"><?php echo esc_html( $titles_kicker ); ?></p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $titles_heading ); ?></h2>
                    </div>
                </div>

                <div class="lunara-oscars-portal-title-grid">
                    <?php foreach ( $title_cards as $card ) : ?>
                        <?php
                        $card_visual     = is_array( $card['visual'] ?? null ) ? $card['visual'] : array();
                        $card_poster_url = trim( (string) ( $card_visual['poster_url'] ?? '' ) );
                        ?>
                        <a class="lunara-oscars-portal-title-card" href="<?php echo esc_url( $card['url'] ?? $database_url ); ?>">
                            <div class="lunara-oscars-portal-title-media<?php echo '' !== $card_poster_url ? ' has-poster-bg' : ''; ?>"><?php // 3.2.154: no inline background. ?>
                                <?php if ( ! empty( $card_visual['poster_html'] ) ) : ?>
                                    <?php echo function_exists( 'lunara_oscars_poster_sizes' ) ? lunara_oscars_poster_sizes( $card_visual['poster_html'], lunara_oscars_poster_sizes_for( 'grid' ) ) : $card_visual['poster_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php elseif ( ! empty( $card_visual['poster_url'] ) ) : ?>
                                    <?php echo function_exists( 'lunara_oscars_winner_photo_img' ) ? lunara_oscars_winner_photo_img( $card_visual['poster_url'], (string) ( $card['title'] ?? 'Oscar title' ), '', array( 2, 3 ) ) : '<img src="' . esc_url( $card_visual['poster_url'] ) . '" alt="' . esc_attr( $card['title'] ?? 'Oscar title' ) . '" loading="lazy" decoding="async" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the builder. ?>
                                <?php elseif ( ! empty( $card_visual['card_fallback_html'] ) ) : ?>
                                    <?php echo $card_visual['card_fallback_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php else : ?>
                                    <div class="aat-filmography-poster-placeholder"><div class="aat-fallback-inner"><div class="aat-fallback-kicker">Oscar Title</div><div class="aat-fallback-title small"><?php echo esc_html( $card['title'] ?? '' ); ?></div></div></div>
                                <?php endif; ?>
                            </div>
                            <div class="lunara-oscars-portal-title-copy">
                                <h3><?php echo esc_html( $card['title'] ?? '' ); ?></h3>
                                <?php if ( ! empty( $card['year'] ) ) : ?>
                                    <p class="lunara-oscars-portal-title-year"><?php echo esc_html( $card['year'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( ! empty( $card['categories_line'] ) ) : ?>
                                    <p class="lunara-oscars-portal-title-line"><?php echo esc_html( $card['categories_line'] ); ?></p>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
<?php $oscars_slot_markup['titles'] = ob_get_clean(); ob_start(); ?>

        <?php if ( $show_research && class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'academy-awards/database' ) ) : ?>
            <section id="oscars-research" class="lunara-home-section lunara-oscars-portal-research lunara-oscars-portal-slot-research" data-lunara-site-studio-section="research">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker"><?php echo esc_html( $research_kicker ); ?></p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $research_heading ); ?></h2>
                    </div>
                    <?php if ( '' !== trim( (string) $research_copy ) ) : ?>
                        <p class="lunara-home-section-summary"><?php echo esc_html( $research_copy ); ?></p>
                    <?php endif; ?>
                </div>

                <div class="lunara-oscars-research-card-grid">
                    <?php foreach ( $research_cards as $research_card ) :
                        // 3.2.157: the card keeps its backdrop class but prints no inline background (see inc/oscars-portal.php).
                        $backdrop_url = trim( (string) ( $research_card['backdrop'] ?? '' ) );
                        $backdrop_cls = '' !== $backdrop_url ? ' has-backdrop' : '';
                    ?>
                        <a class="lunara-oscars-research-card<?php echo esc_attr( $backdrop_cls ); ?>" href="<?php echo esc_url( $research_card['url'] ); ?>">
                            <p class="lunara-oscars-research-card-kicker"><?php echo esc_html( $research_card['kicker'] ); ?></p>
                            <h3><?php echo esc_html( $research_card['title'] ); ?></h3>
                            <?php if ( '' !== trim( (string) $research_card['copy'] ) ) : ?>
                                <p><?php echo esc_html( $research_card['copy'] ); ?></p>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="lunara-oscars-research-shell<?php echo $table_view_requested ? ' is-table-view' : ' is-landing-view'; ?>">
                    <?php echo do_blocks( '<!-- wp:academy-awards/database /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- server-rendered block, same renderer the shortcode wrapped. ?>
                </div>
            </section>
        <?php endif; ?>
<?php $oscars_slot_markup['research'] = ob_get_clean(); ob_start(); ?>

        <?php
        /*
         * "Reviews Inside the Ledger" is hidden by default (since 2026-04-20, per
         * Dalton) and shown through its Studio / lunara_oscars_show_linked_reviews
         * visibility. Its query runs only when the section will render.
         */
        $linked_reviews = ( $show_linked_reviews && function_exists( 'lunara_oscars_linked_reviews_query' ) ) ? lunara_oscars_linked_reviews_query( 4 ) : null;
        ?>
        <?php if ( $show_linked_reviews && $linked_reviews instanceof WP_Query && $linked_reviews->have_posts() ) : ?>
            <section id="oscars-reviews" class="lunara-home-section lunara-oscars-portal-reviews lunara-oscars-portal-slot-linked-reviews" data-lunara-site-studio-section="linked-reviews">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker">Criticism Meets the Ledger</p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $reviews_heading ); ?></h2>
                    </div>
                </div>

                <div class="lunara-review-grid lunara-review-archive-grid">
                    <?php while ( $linked_reviews->have_posts() ) : $linked_reviews->the_post(); ?>
                        <?php echo lunara_render_review_grid_card( get_the_ID() ); ?>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php wp_reset_postdata(); ?>
        <?php endif; ?>
<?php $oscars_slot_markup['linked-reviews'] = ob_get_clean(); ob_start(); ?>

        <?php // Latest Ceremony Winners grid. Its data — and the $has_latest_winners gate the navigator shares — is resolved in the data-prep block above. ?>
        <?php if ( $has_latest_winners ) : ?>
            <section id="oscars-winners" class="lunara-home-section lunara-oscars-portal-winners lunara-ceremony-winners-section lunara-oscars-portal-slot-latest-winners" data-lunara-site-studio-section="winners" aria-label="Ceremony Winners">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker">Oscar Ledger</p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $ceremony_label_str ?: $latest_winners_heading ); ?></h2>
                    </div>
                    <a class="lunara-section-link" href="<?php echo esc_url( $ceremony_url_str ); ?>"><?php echo esc_html( $latest_winners_link_label ); ?></a>
                </div>
                <div class="lunara-ceremony-winners-grid">
                    <?php foreach ( $winner_cards as $wcard ) :
                        $w_vis = is_array( $wcard['_visual'] ?? null ) ? $wcard['_visual'] : array();
                    ?>
                    <article class="lunara-ceremony-winner-card<?php echo ! empty( $w_vis['poster_url'] ) || ! empty( $w_vis['poster_html'] ) ? ' has-poster' : ''; ?>">
                        <?php $winner_primary_url = ! empty( $wcard['primary_url'] ) ? $wcard['primary_url'] : ( ! empty( $wcard['film_url'] ) ? $wcard['film_url'] : $ceremony_url_str ); ?>
                        <?php echo lunara_render_oscars_winner_media_link( $wcard, $ceremony_url_str ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes attributes and preserves trusted visual markup. ?>
                        <div class="lunara-ceremony-winner-copy">
                            <?php if ( ! empty( $wcard['category_url'] ) ) : ?>
                                <p class="lunara-ceremony-winner-category"><a class="lunara-oscars-text-link lunara-oscars-text-link--meta" href="<?php echo esc_url( $wcard['category_url'] ); ?>"><?php echo esc_html( $wcard['category_label'] ?? $wcard['canonical_category'] ?? '' ); ?></a></p>
                            <?php else : ?>
                                <p class="lunara-ceremony-winner-category"><?php echo esc_html( $wcard['category_label'] ?? $wcard['canonical_category'] ?? '' ); ?></p>
                            <?php endif; ?>
                            <h3 class="lunara-ceremony-winner-name">
                                <?php if ( ! empty( $winner_primary_url ) ) : ?>
                                    <a class="lunara-oscars-text-link" href="<?php echo esc_url( $winner_primary_url ); ?>"><?php echo esc_html( $wcard['primary_label'] ?? ( ! empty( $wcard['name'] ) ? $wcard['name'] : $wcard['film'] ) ); ?></a>
                                <?php else : ?>
                                    <?php echo esc_html( $wcard['primary_label'] ?? ( ! empty( $wcard['name'] ) ? $wcard['name'] : $wcard['film'] ) ); ?>
                                <?php endif; ?>
                            </h3>
                            <?php if ( ! empty( $wcard['secondary_label'] ) ) : ?>
                                <p class="lunara-ceremony-winner-film">
                                    <?php if ( ! empty( $wcard['secondary_url'] ) ) : ?>
                                        <a class="lunara-oscars-text-link lunara-oscars-text-link--secondary" href="<?php echo esc_url( $wcard['secondary_url'] ); ?>"><?php echo esc_html( $wcard['secondary_label'] ); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html( $wcard['secondary_label'] ); ?>
                                    <?php endif; ?>
                                </p>
                            <?php elseif ( ! empty( $wcard['name'] ) && ! empty( $wcard['film'] ) ) : ?>
                                <p class="lunara-ceremony-winner-film"><?php echo esc_html( $wcard['film'] ); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            </section>
        <?php endif; ?>
<?php $oscars_slot_markup['winners'] = ob_get_clean(); ob_start(); ?>

        <?php if ( $show_deep_cuts && ! empty( $deep_cuts ) ) : ?>
            <section id="oscars-deep-cuts" class="lunara-home-section lunara-oscars-portal-deep-cuts lunara-oscars-portal-slot-deep-cuts" data-lunara-site-studio-section="deep-cuts">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker">Rotating Stats</p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $deep_cuts_heading ); ?></h2>
                    </div>
                </div>

                <div class="lunara-oscars-portal-facts-grid">
                    <?php foreach ( $deep_cuts as $cut ) : ?>
                        <a class="lunara-oscars-portal-fact-card" href="<?php echo esc_url( $cut['url'] ?? $database_url ); ?>">
                            <p class="lunara-oscars-portal-fact-label"><?php echo esc_html( $cut['label'] ?? '' ); ?></p>
                            <strong class="lunara-oscars-portal-fact-value"><?php echo esc_html( $cut['value'] ?? '' ); ?></strong>
                            <?php if ( ! empty( $cut['context'] ) ) : ?>
                                <p class="lunara-oscars-portal-fact-context"><?php echo esc_html( $cut['context'] ); ?></p>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
<?php $oscars_slot_markup['deep-cuts'] = ob_get_clean(); ob_start(); ?>

        <?php if ( ! empty( $rotating_cards ) ) : ?>
            <?php
            $rotating_label = trim( (string) ( $rotating_showcase['ceremony_label'] ?? '' ) );
            $rotating_year  = trim( (string) ( $rotating_showcase['year_label'] ?? '' ) );
            $rotating_url   = trim( (string) ( $rotating_showcase['ceremony_url'] ?? $database_url ) );
            $rotating_copy  = trim( (string) ( $rotating_showcase['summary'] ?? '' ) );

            ?>
            <section class="lunara-home-section lunara-oscars-rotating-winners-section lunara-oscars-portal-slot-rotating-winners" data-lunara-site-studio-section="rotating-winners" data-lunara-carousel-label="Rotating ceremony winners" aria-label="Oscars Deep Dive" aria-roledescription="carousel"<?php if ( $rotating_autoplay > 0 ) : ?> data-lunara-carousel data-lunara-carousel-autoplay="<?php echo absint( $rotating_autoplay ); ?>"<?php else : ?> data-lunara-carousel<?php endif; ?>>
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker"><?php echo esc_html( $rotating_kicker ); ?></p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $rotating_heading ); ?></h2>
                    </div>
                    <div class="lunara-oscars-rotating-winners-actions">
                        <p class="lunara-oscars-rotating-winners-note"><?php echo esc_html( $rotating_label . ( '' !== $rotating_year ? ' / ' . $rotating_year : '' ) ); ?></p>
                        <div class="lunara-poster-carousel-controls">
                            <button type="button" class="lunara-poster-carousel-btn lunara-poster-carousel-prev" data-lunara-carousel-prev aria-label="Previous rotating ceremony winners">&#8592;</button>
                            <button type="button" class="lunara-poster-carousel-btn lunara-poster-carousel-next" data-lunara-carousel-next aria-label="Next rotating ceremony winners">&#8594;</button>
                            <?php if ( $rotating_autoplay > 0 && count( $rotating_cards ) > 1 ) : ?>
                                <button type="button" class="lunara-carousel-toggle lunara-oscars-carousel-toggle" data-lunara-carousel-toggle aria-label="Pause rotating ceremony winners rotation" aria-pressed="false">Pause</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if ( '' !== $rotating_copy ) : ?>
                    <p class="lunara-home-section-summary"><?php echo esc_html( $rotating_copy ); ?></p>
                <?php endif; ?>
                <div class="lunara-ledger-carousel-wrap">
                    <div class="lunara-ledger-carousel-track lunara-oscars-winner-carousel-track" data-lunara-carousel-track>
                        <?php foreach ( $rotating_cards as $wcard ) :
                            $w_vis = is_array( $wcard['_visual'] ?? null ) ? $wcard['_visual'] : array();
                            // Marquee backdrop (3.2.62): the film's backdrop when the
                            // ledger has one, otherwise the poster blurred behind the
                            // slide. Exposed as a custom property so the shell paints it.
                            $w_backdrop = trim( (string) ( $w_vis['backdrop_url'] ?? '' ) );
                            $w_poster   = trim( (string) ( $w_vis['poster_url'] ?? '' ) );
                            if ( '' === $w_poster && ! empty( $w_vis['poster_html'] ) && preg_match( '/\ssrc="([^"]+)"/i', (string) $w_vis['poster_html'], $w_src_match ) ) {
                                $w_poster = trim( (string) $w_src_match[1] );
                            }
                            $w_bg       = '' !== $w_backdrop ? $w_backdrop : $w_poster;
                            $w_bg_class = '' !== $w_backdrop ? ' has-backdrop' : ( '' !== $w_poster ? ' has-poster-backdrop' : '' );
                        ?>
                        <article class="lunara-ceremony-winner-card lunara-oscars-winner-carousel-card<?php echo ! empty( $w_vis['poster_url'] ) || ! empty( $w_vis['poster_html'] ) ? ' has-poster' : ''; ?><?php echo $w_bg_class; ?>"<?php if ( '' !== $w_bg ) : ?> style="--lunara-card-backdrop:url('<?php echo esc_url( $w_bg ); ?>')"<?php endif; ?>>
                            <?php $rotating_primary_url = ! empty( $wcard['primary_url'] ) ? $wcard['primary_url'] : ( ! empty( $wcard['film_url'] ) ? $wcard['film_url'] : $rotating_url ); ?>
                            <?php echo lunara_render_oscars_winner_media_link( $wcard, $rotating_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shared renderer escapes attributes and preserves trusted visual markup. ?>
                            <div class="lunara-ceremony-winner-copy">
                                <?php if ( ! empty( $wcard['category_url'] ) ) : ?>
                                    <p class="lunara-ceremony-winner-category"><a class="lunara-oscars-text-link lunara-oscars-text-link--meta" href="<?php echo esc_url( $wcard['category_url'] ); ?>"><?php echo esc_html( $wcard['category_label'] ?? $wcard['canonical_category'] ?? '' ); ?></a></p>
                                <?php else : ?>
                                    <p class="lunara-ceremony-winner-category"><?php echo esc_html( $wcard['category_label'] ?? $wcard['canonical_category'] ?? '' ); ?></p>
                                <?php endif; ?>
                                <h3 class="lunara-ceremony-winner-name">
                                    <?php if ( ! empty( $rotating_primary_url ) ) : ?>
                                        <a class="lunara-oscars-text-link" href="<?php echo esc_url( $rotating_primary_url ); ?>"><?php echo esc_html( $wcard['primary_label'] ?? ( ! empty( $wcard['name'] ) ? $wcard['name'] : $wcard['film'] ) ); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html( $wcard['primary_label'] ?? ( ! empty( $wcard['name'] ) ? $wcard['name'] : $wcard['film'] ) ); ?>
                                    <?php endif; ?>
                                </h3>
                                <?php if ( ! empty( $wcard['secondary_label'] ) ) : ?>
                                    <p class="lunara-ceremony-winner-film">
                                        <?php if ( ! empty( $wcard['secondary_url'] ) ) : ?>
                                            <a class="lunara-oscars-text-link lunara-oscars-text-link--secondary" href="<?php echo esc_url( $wcard['secondary_url'] ); ?>"><?php echo esc_html( $wcard['secondary_label'] ); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html( $wcard['secondary_label'] ); ?>
                                        <?php endif; ?>
                                    </p>
                                <?php elseif ( ! empty( $wcard['name'] ) && ! empty( $wcard['film'] ) ) : ?>
                                    <p class="lunara-ceremony-winner-film"><?php echo esc_html( $wcard['film'] ); ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
                <a class="lunara-section-link" href="<?php echo esc_url( $rotating_url ); ?>"><?php echo esc_html( $rotating_link_label ); ?></a>
            </section>
        <?php endif; ?>
<?php
$oscars_slot_markup['rotating-winners'] = ob_get_clean();
// 5.2.0: with the live ledger the Wall leads and the long sections close to one line (inc/oscars-portal-live.php).
if ( function_exists( 'lunara_oscars_portal_live_compose' ) ) {
    $ledger_totals      = $aat && method_exists( $aat, 'get_hub_page_stats' ) ? (array) $aat->get_hub_page_stats() : array();
    $oscars_slot_markup = lunara_oscars_portal_live_compose(
        $oscars_slot_markup,
        array(
            'order'   => $oscars_portal_order,
            'kicker'  => $hero_kicker,
            'title'   => $hero_title,
            'open'    => $table_view_requested ? 'research' : '',
            'preview' => ! empty( $oscars_studio_config['_preview'] ),
            'lines'   => array(
                'spotlights'       => $ceremony_label,
                /* translators: %s: number of films. */
                'titles'           => sprintf( _n( '%s film', '%s films', count( $title_cards ), 'lunara-film' ), number_format_i18n( count( $title_cards ) ) ),
                /* translators: %s: number of nominations. */
                'research'         => sprintf( __( '%s nominations', 'lunara-film' ), number_format_i18n( intval( $ledger_totals['total_nominations'] ?? ( $database_spotlight['records_total'] ?? 0 ) ) ) ),
                /* translators: %s: number of winners. */
                'winners'          => sprintf( _n( '%s winner', '%s winners', count( $winner_cards ), 'lunara-film' ), number_format_i18n( count( $winner_cards ) ) ),
                /* translators: %s: number of records. */
                'deep-cuts'        => sprintf( _n( '%s record', '%s records', count( $deep_cuts ), 'lunara-film' ), number_format_i18n( count( $deep_cuts ) ) ),
                'rotating-winners' => implode( ' / ', array_filter( array( trim( (string) ( $rotating_showcase['ceremony_label'] ?? '' ) ), trim( (string) ( $rotating_showcase['year_label'] ?? '' ) ) ) ) ),
            ),
        )
    );
}
/*
 * Chunk-level visibility is intentionally all-true: every captured chunk is
 * already gated by its own $show_* boolean (the same theme-mod owners the
 * template always read, preview-aware through the resolved Studio config),
 * and a hidden section must keep emitting the exact whitespace residue it
 * always left — dropping whole chunks here would change hidden-state bytes.
 * The composer's visibility contract is exercised by the runtime tests and
 * remains available to future consumers of saved maps.
 */
echo function_exists( 'lunara_oscars_portal_render_sections' )
    ? lunara_oscars_portal_render_sections( $oscars_slot_markup, $oscars_portal_order, array_fill_keys( array_keys( $oscars_slot_markup ), true ) )
    : implode( '', $oscars_slot_markup ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- slots are template-rendered markup captured above.
?>
    <?php endif; ?>
</div>
<?php
wp_reset_postdata();
get_footer();
