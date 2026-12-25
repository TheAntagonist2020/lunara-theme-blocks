<?php
/**
 * Homepage section utilities.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'lunara_update_post_meta_unless_default' ) ) {
    /**
     * Store an edit-screen value without creating a row for its default.
     *
     * An untouched save used to add a row for each control that sat at its
     * default ("0", "", "after_first_paragraph"). Every reader assumes that
     * default for a missing row, so a missing row stays missing until the
     * value differs. A row that exists is updated as before, default or not.
     *
     * @param int    $post_id Post ID.
     * @param string $key     Meta key.
     * @param string $value   Sanitized value.
     * @param string $default The value readers assume for a missing row.
     * @return bool Whether the row was written.
     */
    function lunara_update_post_meta_unless_default( $post_id, $key, $value, $default = '' ) {
        if ( (string) $value === (string) $default && ! metadata_exists( 'post', $post_id, $key ) ) {
            return false;
        }

        return false !== update_post_meta( $post_id, $key, $value );
    }
}

/**
 * Built-in homepage Lunara Film Debrief copy shared by admin and public renderers.
 *
 * @return array<string,string>
 */
/**
 * Split a review headline into the film name and the take.
 *
 * Headlines read "Film – The Take". The split happens at the first spaced
 * dash: en dash, em dash or a spaced hyphen, as a character or an HTML
 * entity. Returns three parts (film, separator, take) or one (the whole
 * title) when there is no take. Each part is plain, decoded text.
 *
 * @param string $title Review headline.
 * @return array<int,string>
 */
function lunara_split_review_headline( $title ) {
	$title = html_entity_decode( (string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$parts = preg_split( '/(\s+[\x{2013}\x{2014}-]{1,2}\s+)/u', $title, 2, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) || 3 !== count( $parts ) || '' === trim( $parts[0] ) || '' === trim( $parts[2] ) ) {
		return array( $title );
	}

	return array( trim( $parts[0] ), $parts[1], trim( $parts[2] ) );
}

function lunara_home_pairing_desk_copy_defaults() {
    return array(
        'kicker' => __( 'The Lunara Film Debrief', 'lunara-film' ),
        'title'  => __( 'Every review ends with three more films.', 'lunara-film' ),
        'copy'   => __( 'Theme Echo, Counter Program, and Career Context close every Lunara Film review — the next three movies after the credits, each selected individually by me.', 'lunara-film' ),
    );
}

/**
 * Canonical homepage section registry used for labels, ordering, and visibility.
 */
function lunara_get_home_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show Hero', 'lunara-film' ),
            'setting'      => 'lunara_home_show_hero',
            'description'  => __( 'Lead atmosphere, title block, and top call-to-action.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'featured' => array(
            'label'        => __( 'The Review Wall', 'lunara-film' ),
            'toggle_label' => __( 'Show The Review Wall', 'lunara-film' ),
            'setting'      => 'lunara_home_show_featured',
            'description'  => __( 'All reviews as small posters, by score, by year or newest first, with links to the newest ones.', 'lunara-film' ),
            'aliases'      => array( 'featured-reviews', 'featured-review' ),
        ),
        'dispatch' => array(
            'label'        => __( 'Journal', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal', 'lunara-film' ),
            'setting'      => 'lunara_home_show_dispatch',
            'description'  => __( 'The mixed editorial lane for journal entries, essays, reactions, and audio.', 'lunara-film' ),
            'aliases'      => array( 'dispatches', 'journal' ),
        ),
        'oscar-picks' => array(
            'label'        => __( 'Oscar Picks', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscar Picks', 'lunara-film' ),
            'setting'      => 'lunara_home_show_oscar_picks',
            'description'  => __( 'The editorial Oscar picks carousel and awards-season prediction lane.', 'lunara-film' ),
            'aliases'      => array( 'oscar-pick', 'picks' ),
        ),
        'oscar-facts' => array(
            'label'        => __( 'Oscar Facts', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscar Facts', 'lunara-film' ),
            'setting'      => 'lunara_home_show_oscar_facts',
            'description'  => __( 'The rotating Oscar facts and film-history signature lane.', 'lunara-film' ),
            'aliases'      => array( 'oscar-fact', 'facts' ),
        ),
        'oscar-spotlight' => array(
            'label'        => __( 'Oscar Spotlight', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscar Spotlight', 'lunara-film' ),
            'setting'      => 'lunara_home_show_oscar_spotlight',
            'description'  => __( 'The rotating Oscars hero spotlight lane.', 'lunara-film' ),
            'aliases'      => array( 'oscar-spotlights', 'spotlight' ),
        ),
        'database' => array(
            'label'        => __( 'Oscar Ledger Intro', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscar Ledger Intro', 'lunara-film' ),
            'setting'      => 'lunara_home_show_database',
            'description'  => __( 'The structural introduction to the Lunara Film Oscar Ledger.', 'lunara-film' ),
            'aliases'      => array( 'database-spotlight' ),
        ),
        'ledger' => array(
            'label'        => __( 'The Oscar Ledger (Intermission)', 'lunara-film' ),
            'toggle_label' => __( 'Show the Oscar Ledger band', 'lunara-film' ),
            'setting'      => 'lunara_home_show_ledger',
            'description'  => __( 'The full-bleed Oscar Ledger band: the ceremony count and five Best Picture posters.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'deep-cuts' => array(
            'label'        => __( 'Oscar Facts Carousel', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscar Facts Carousel', 'lunara-film' ),
            'setting'      => 'lunara_home_show_deep_cuts',
            'description'  => __( 'The lore and trivia carousel seeded from Oscars data and curated title stories.', 'lunara-film' ),
            'aliases'      => array( 'deep-cut', 'deepcut' ),
        ),
        'latest-reviews' => array(
            'label'        => __( 'Latest Reviews Grid', 'lunara-film' ),
            'toggle_label' => __( 'Show Latest Reviews Grid', 'lunara-film' ),
            'setting'      => 'lunara_home_show_latest_reviews',
            'description'  => __( 'The broader review archive lane beneath the hero and featured areas.', 'lunara-film' ),
            'aliases'      => array( 'latest', 'reviews' ),
        ),
        'pairing-desk' => array(
            'label'        => __( 'Pairing Desk (Pair It With)', 'lunara-film' ),
            'toggle_label' => __( 'Show Pairing Desk', 'lunara-film' ),
            'setting'      => 'lunara_home_show_pairing_desk',
            'description'  => __( 'Showcases the signature Pair It With module: the three films paired with the latest reviewed title.', 'lunara-film' ),
            'aliases'      => array( 'pairing', 'pair-it-with', 'pairings' ),
        ),
    );
}

/**
 * Canonical homepage section slugs used for ordering and visibility.
 */
function lunara_get_home_section_slugs() {
    return array_keys( lunara_get_home_section_registry() );
}

/**
 * Normalize a homepage section slug so editorial controls can use friendly aliases.
 */
function lunara_normalize_home_section_slug( $slug ) {
    $slug     = sanitize_title( (string) $slug );
    $registry = lunara_get_home_section_registry();

    foreach ( $registry as $canonical => $section ) {
        if ( $slug === $canonical ) {
            return $canonical;
        }

        if ( ! empty( $section['aliases'] ) && in_array( $slug, (array) $section['aliases'], true ) ) {
            return $canonical;
        }
    }

    return $slug;
}

/**
 * Sanitize a comma-separated homepage section order list.
 */
function lunara_sanitize_home_section_order( $value ) {
    $recognized = lunara_get_home_section_slugs();
    $tokens     = preg_split( '/[\s,\r\n]+/', strtolower( (string) $value ) );
    $ordered    = array();

    if ( is_array( $tokens ) ) {
        foreach ( $tokens as $token ) {
            $token = lunara_normalize_home_section_slug( $token );
            if ( '' === $token || ! in_array( $token, $recognized, true ) || in_array( $token, $ordered, true ) ) {
                continue;
            }

            $ordered[] = $token;
        }
    }

    foreach ( $recognized as $slug ) {
        if ( ! in_array( $slug, $ordered, true ) ) {
            // The Pair It With showcase belongs right under Latest Reviews by
            // default (signature module, not a footer afterthought); every
            // other newly recognized slug keeps the safe append-to-end rule.
            if ( 'pairing-desk' === $slug ) {
                $latest_pos = array_search( 'latest-reviews', $ordered, true );
                if ( false !== $latest_pos ) {
                    array_splice( $ordered, $latest_pos + 1, 0, array( $slug ) );
                    continue;
                }
            }
            $ordered[] = $slug;
        }
    }

    return implode( ',', $ordered );
}

/**
 * Resolve homepage section order into a slug => order map.
 */
function lunara_get_home_section_order_map() {
    $defaults = lunara_get_home_section_slugs();
    $raw      = lunara_get_home_section_order_raw( 'desktop' );
    if ( '' === $raw ) {
        $raw = (string) get_theme_mod( 'lunara_home_section_order', implode( ',', $defaults ) );
    }
    $ordered  = explode( ',', lunara_sanitize_home_section_order( $raw ) );
    $map      = array();

    foreach ( $ordered as $index => $slug ) {
        $map[ $slug ] = $index + 1;
    }

    return $map;
}

/**
 * Resolve the phone section order into a slug => order map. header.php prints
 * it as the ≤820px order rules. A chosen preset decides here too (3.2.124);
 * before, phones kept the saved string from the old editorial default, so the
 * Running Order sat below Journal and Picks on a phone while desktop ran the
 * program's order. Without a preset the saved custom mobile order decides.
 */
function lunara_get_home_section_mobile_order_map() {
    $defaults = lunara_get_home_section_slugs();
    $fallback = array( 'hero', 'dispatch', 'latest-reviews', 'oscar-picks', 'oscar-facts', 'featured', 'oscar-spotlight', 'database', 'ledger', 'deep-cuts' );
    $raw      = lunara_get_home_section_order_raw( 'mobile' );
    if ( '' === $raw ) {
        $raw = (string) get_theme_mod( 'lunara_home_section_mobile_order', implode( ',', $fallback ) );
    }
    $ordered  = explode( ',', lunara_sanitize_home_section_order( $raw ) );

    foreach ( $defaults as $default_slug ) {
        if ( '' !== $default_slug && ! in_array( $default_slug, $ordered, true ) ) {
            $ordered[] = $default_slug;
        }
    }

    $map = array();
    foreach ( $ordered as $index => $slug ) {
        if ( '' === $slug ) {
            continue;
        }
        $map[ $slug ] = $index + 1;
    }

    return $map;
}

/**
 * The section order a chosen Homepage Studio preset dictates, as the preset is
 * defined in code today, or '' when no preset is chosen (a custom order) or
 * the preset code is not loaded.
 *
 * A preset is a named order, not a snapshot: when the code behind a preset
 * changes (3.2.121 made the editorial default the Direction D running order),
 * the public site follows without the preset being saved again. The stored
 * lunara_home_section_order string is the custom order and still decides when
 * no preset is chosen.
 *
 * @param string $context 'desktop' or 'mobile'.
 * @return string Comma-separated slugs, or ''.
 */
function lunara_get_home_section_order_raw( $context = 'desktop' ) {
    $preset = sanitize_key( (string) get_theme_mod( 'lunara_home_section_order_preset', '' ) );
    if ( '' === $preset || ! function_exists( 'lunara_control_desk_homepage_order_preset_specs' ) ) {
        return '';
    }

    $specs = lunara_control_desk_homepage_order_preset_specs();
    if ( ! isset( $specs[ $preset ] ) ) {
        return '';
    }

    $key   = ( 'mobile' === $context ? 'mobile' : 'desktop' ) . '_order';
    $order = isset( $specs[ $preset ][ $key ] ) ? (array) $specs[ $preset ][ $key ] : array();

    return implode( ',', array_map( 'strval', $order ) );
}

/**
 * Determine whether a homepage section should render.
 */
function lunara_home_section_is_enabled( $slug, $default = true ) {
    $slug     = lunara_normalize_home_section_slug( $slug );
    $registry = lunara_get_home_section_registry();

    if ( empty( $registry[ $slug ]['setting'] ) ) {
        return (bool) $default;
    }

    return (bool) get_theme_mod( $registry[ $slug ]['setting'], $default );
}

/**
 * Extract canonical slugs from a section registry.
 */
function lunara_get_registry_slugs( $registry ) {
    return array_keys( is_array( $registry ) ? $registry : array() );
}

/**
 * Normalize a section slug against a registry and its aliases.
 */
function lunara_normalize_registry_slug( $slug, $registry ) {
    $slug = sanitize_title( (string) $slug );

    foreach ( (array) $registry as $canonical => $section ) {
        if ( $slug === $canonical ) {
            return $canonical;
        }

        if ( ! empty( $section['aliases'] ) && in_array( $slug, (array) $section['aliases'], true ) ) {
            return $canonical;
        }
    }

    return $slug;
}

/**
 * Sanitize a comma-separated section order list from a specific registry.
 */
function lunara_sanitize_registry_section_order( $value, $registry ) {
    $recognized = lunara_get_registry_slugs( $registry );
    $tokens     = preg_split( '/[\s,\r\n]+/', strtolower( (string) $value ) );
    $ordered    = array();

    if ( is_array( $tokens ) ) {
        foreach ( $tokens as $token ) {
            $token = lunara_normalize_registry_slug( $token, $registry );
            if ( '' === $token || ! in_array( $token, $recognized, true ) || in_array( $token, $ordered, true ) ) {
                continue;
            }

            $ordered[] = $token;
        }
    }

    foreach ( $recognized as $slug ) {
        if ( ! in_array( $slug, $ordered, true ) ) {
            $ordered[] = $slug;
        }
    }

    return implode( ',', $ordered );
}

/**
 * Resolve a theme-mod section order setting into a slug => order map.
 */
function lunara_get_registry_section_order_map( $setting_name, $registry, $fallback = '' ) {
    $defaults = lunara_get_registry_slugs( $registry );
    $raw      = (string) get_theme_mod( $setting_name, '' !== $fallback ? $fallback : implode( ',', $defaults ) );
    $ordered  = explode( ',', lunara_sanitize_registry_section_order( $raw, $registry ) );
    $map      = array();

    foreach ( $ordered as $index => $slug ) {
        $map[ $slug ] = $index + 1;
    }

    return $map;
}

/**
 * Determine whether a registered section should render.
 */
function lunara_registry_section_is_enabled( $slug, $registry, $default = true ) {
    $slug = lunara_normalize_registry_slug( $slug, $registry );

    if ( empty( $registry[ $slug ]['setting'] ) ) {
        return (bool) $default;
    }

    return (bool) get_theme_mod( $registry[ $slug ]['setting'], $default );
}

/**
 * Canonical review archive section registry.
 */
function lunara_get_reviews_archive_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show Review Archive Hero', 'lunara-film' ),
            'setting'      => 'lunara_reviews_archive_show_hero',
            'description'  => __( 'Lead the review archive with its introduction and summary block.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'grid' => array(
            'label'        => __( 'Review Grid', 'lunara-film' ),
            'toggle_label' => __( 'Show Review Grid', 'lunara-film' ),
            'setting'      => 'lunara_reviews_archive_show_grid',
            'description'  => __( 'Render the main poster-led review grid.', 'lunara-film' ),
            'aliases'      => array( 'reviews', 'cards' ),
        ),
        'pagination' => array(
            'label'        => __( 'Pagination', 'lunara-film' ),
            'toggle_label' => __( 'Show Review Pagination', 'lunara-film' ),
            'setting'      => 'lunara_reviews_archive_show_pagination',
            'description'  => __( 'Keep the review archive paginated instead of hard-stopping after the visible grid.', 'lunara-film' ),
            'aliases'      => array( 'pager' ),
        ),
        'pairing-desk' => array(
            'label'        => __( 'Pairing Desk', 'lunara-film' ),
            'toggle_label' => __( 'Show Pairing Desk', 'lunara-film' ),
            'setting'      => 'lunara_reviews_archive_show_pairing_desk',
            'description'  => __( 'Close the archive with the signature Pair It With showcase from the Debrief.', 'lunara-film' ),
            'aliases'      => array( 'pairing', 'pair-it-with', 'debrief' ),
        ),
    );
}

/**
 * Canonical journal archive section registry.
 */
function lunara_get_journal_archive_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Archive Hero', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_hero',
            'description'  => __( 'Show the journal archive title block and intro copy.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'deskbar' => array(
            'label'        => __( 'Desk Status', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Desk Status', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_deskbar',
            'description'  => __( 'Show live published-file, latest-file, and taxonomy-lane counts above a list. The first page of /journal/ opens with its headlines and has no counts.', 'lunara-film' ),
            'aliases'      => array( 'desk-status', 'status' ),
        ),
        'filters' => array(
            'label'        => __( 'Type Filters', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Type Filters', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_filters',
            'description'  => __( 'Render the journal-type filter pills at the top of a list. The first page of /journal/ has a search and the names of the stories in their place.', 'lunara-film' ),
            'aliases'      => array( 'types', 'taxonomy' ),
        ),
        'toolbar' => array(
            'label'        => __( 'Sort Toolbar', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Sort Toolbar', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_toolbar',
            'description'  => __( 'Show the archive framing and newest, oldest, and recently updated choices above a list. The first page of /journal/ is always in the order of time.', 'lunara-film' ),
            'aliases'      => array( 'sort', 'desk-order' ),
        ),
        'grid' => array(
            'label'        => __( 'Journal Grid', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Grid', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_grid',
            'description'  => __( 'Show the headlines on the first page of /journal/, and the card grid on every other list.', 'lunara-film' ),
            'aliases'      => array( 'entries', 'cards' ),
        ),
        'retention' => array(
            'label'        => __( 'Retention Lane', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Retention Lane', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_retention',
            'description'  => __( 'Show the gallery on the first page of /journal/, and the three editable continuation cards after every other list.', 'lunara-film' ),
            'aliases'      => array( 'channels', 'continue-reading' ),
        ),
        'pagination' => array(
            'label'        => __( 'Pagination', 'lunara-film' ),
            'toggle_label' => __( 'Show Journal Pagination', 'lunara-film' ),
            'setting'      => 'lunara_journal_archive_show_pagination',
            'description'  => __( 'Keep a list paginated when there are more entries to browse. The first page of /journal/ has every headline, so it needs no page numbers.', 'lunara-film' ),
            'aliases'      => array( 'pager' ),
        ),
    );
}

/**
 * Canonical news archive live-state section registry.
 */
function lunara_get_news_archive_live_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show News Archive Hero', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_hero',
            'description'  => __( 'Show the news archive intro shell.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'spotlight' => array(
            'label'        => __( 'Spotlight', 'lunara-film' ),
            'toggle_label' => __( 'Show News Spotlight', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_spotlight',
            'description'  => __( 'Show the lead dispatch with the supporting rail beside it.', 'lunara-film' ),
            'aliases'      => array( 'lead' ),
        ),
        'run' => array(
            'label'        => __( 'Archive Run', 'lunara-film' ),
            'toggle_label' => __( 'Show News Archive Run', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_run',
            'description'  => __( 'Show the broader archive run beneath the live spotlight.', 'lunara-film' ),
            'aliases'      => array( 'grid', 'archive-run' ),
        ),
        'pagination' => array(
            'label'        => __( 'Pagination', 'lunara-film' ),
            'toggle_label' => __( 'Show News Pagination', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_pagination',
            'description'  => __( 'Keep the news archive paginated when more posts exist.', 'lunara-film' ),
            'aliases'      => array( 'pager' ),
        ),
    );
}

/**
 * Canonical news archive empty-state section registry.
 */
function lunara_get_news_archive_empty_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show News Archive Hero', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_hero',
            'description'  => __( 'Keep the archive title block visible even when the desk is on standby.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'intro' => array(
            'label'        => __( 'Standby Intro', 'lunara-film' ),
            'toggle_label' => __( 'Show News Standby Intro', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_intro',
            'description'  => __( 'Show the empty-state explanation when the live desk has no current items.', 'lunara-film' ),
            'aliases'      => array( 'empty', 'empty-note' ),
        ),
        'standby' => array(
            'label'        => __( 'Standby Cards', 'lunara-film' ),
            'toggle_label' => __( 'Show News Standby Cards', 'lunara-film' ),
            'setting'      => 'lunara_news_archive_show_standby',
            'description'  => __( 'Show the fallback route cards to reviews, the Oscars portal, and the homepage.', 'lunara-film' ),
            'aliases'      => array( 'routes', 'cards' ),
        ),
    );
}

/**
 * Canonical news archive standby-card registry.
 */
function lunara_get_news_archive_standby_card_registry() {
    return array(
        'reviews' => array(
            'label'   => __( 'Reviews', 'lunara-film' ),
            'aliases' => array( 'criticism' ),
        ),
        'ledger' => array(
            'label'   => __( 'Ledger', 'lunara-film' ),
            'aliases' => array( 'oscars' ),
        ),
        'home' => array(
            'label'   => __( 'Homepage', 'lunara-film' ),
            'aliases' => array( 'front-door' ),
        ),
    );
}

/**
 * Canonical Oscars portal section registry.
 */
function lunara_get_oscars_portal_section_registry() {
    return array(
        'hero' => array(
            'label'        => __( 'Hero', 'lunara-film' ),
            'toggle_label' => __( 'Show Oscars Hero', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_hero',
            'description'  => __( 'Lead the portal with the hero shell, current ceremony framing, and featured title card.', 'lunara-film' ),
            'aliases'      => array(),
        ),
        'portal-links' => array(
            'label'        => __( 'Portal Links', 'lunara-film' ),
            'toggle_label' => __( 'Show Portal Links', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_portal_links',
            'description'  => __( 'Show the gateway cards into ceremonies, categories, the ledger, and the about page.', 'lunara-film' ),
            'aliases'      => array( 'links', 'explore' ),
        ),
        'spotlights' => array(
            'label'        => __( 'Spotlights', 'lunara-film' ),
            'toggle_label' => __( 'Show Ceremony Spotlights', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_spotlights',
            'description'  => __( 'Show the latest ceremony winners category by category.', 'lunara-film' ),
            'aliases'      => array( 'spotlight', 'ceremony' ),
        ),
        'titles' => array(
            'label'        => __( 'Title Cards', 'lunara-film' ),
            'toggle_label' => __( 'Show Title Cards', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_title_cards',
            'description'  => __( 'Show the poster-led title entry points into the ledger.', 'lunara-film' ),
            'aliases'      => array( 'title-cards' ),
        ),
        'research' => array(
            'label'        => __( 'Research', 'lunara-film' ),
            'toggle_label' => __( 'Show Research Layer', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_research',
            'description'  => __( 'Embed the living ledger landing/table layer directly into the public Oscars portal.', 'lunara-film' ),
            'aliases'      => array( 'explorer', 'ledger', 'data-explorer' ),
        ),
        'latest-winners' => array(
            'label'        => __( 'Latest Winners', 'lunara-film' ),
            'toggle_label' => __( 'Show Latest Winners Grid', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_latest_winners',
            'description'  => __( 'Show the latest ceremony winner grid.', 'lunara-film' ),
            'aliases'      => array( 'winners' ),
        ),
        'deep-cuts' => array(
            'label'        => __( 'Deep Cuts', 'lunara-film' ),
            'toggle_label' => __( 'Show Deep Cuts', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_deep_cuts',
            'description'  => __( 'Show the Oscar facts and trivia lane.', 'lunara-film' ),
            'aliases'      => array( 'facts', 'trivia' ),
        ),
        'rotating-winners' => array(
            'label'        => __( 'Rotating Winners', 'lunara-film' ),
            'toggle_label' => __( 'Show Rotating Winners', 'lunara-film' ),
            'setting'      => 'lunara_oscars_rotating_winners_enabled',
            'description'  => __( 'Show the ceremony-winners carousel that rotates through different Oscar years.', 'lunara-film' ),
            'aliases'      => array( 'carousel', 'rotation' ),
        ),
        'linked-reviews' => array(
            'label'        => __( 'Linked Reviews', 'lunara-film' ),
            'toggle_label' => __( 'Show Linked Reviews', 'lunara-film' ),
            'setting'      => 'lunara_oscars_show_linked_reviews',
            'description'  => __( 'Show the review cards that connect Lunara Film criticism back into the Oscars title pages.', 'lunara-film' ),
            'aliases'      => array( 'reviews' ),
        ),
    );
}

function lunara_sanitize_reviews_archive_section_order( $value ) {
    return lunara_sanitize_registry_section_order( $value, lunara_get_reviews_archive_section_registry() );
}

function lunara_sanitize_journal_archive_section_order( $value ) {
    if ( function_exists( 'lunara_journal_archive_studio_expand_section_order' ) ) {
        return implode( ',', lunara_journal_archive_studio_expand_section_order( $value ) );
    }

    // Back-compat for the legacy four-lane Customizer control. The three new
    // lanes belong beside their semantic owners, not appended after pagination.
    $registry   = lunara_get_journal_archive_section_registry();
    $recognized = lunara_get_registry_slugs( $registry );
    $tokens     = preg_split( '/[\s,\r\n]+/', strtolower( (string) $value ) );
    $tokens     = is_array( $tokens ) ? $tokens : array();
    $requested  = array();
    foreach ( $tokens as $token ) {
        $token = lunara_normalize_registry_slug( $token, $registry );
        if ( '' !== $token && in_array( $token, $recognized, true ) && ! in_array( $token, $requested, true ) ) {
            $requested[] = $token;
        }
    }

    $ordered = array();
    foreach ( $requested as $slug ) {
        $ordered[] = $slug;
        if ( 'hero' === $slug && ! in_array( 'deskbar', $requested, true ) ) {
            $ordered[] = 'deskbar';
        }
        if ( 'filters' === $slug && ! in_array( 'toolbar', $requested, true ) ) {
            $ordered[] = 'toolbar';
        }
        if ( 'grid' === $slug && ! in_array( 'retention', $requested, true ) ) {
            $ordered[] = 'retention';
        }
    }
    foreach ( $recognized as $slug ) {
        if ( ! in_array( $slug, $ordered, true ) ) {
            $ordered[] = $slug;
        }
    }

    return implode( ',', $ordered );
}

function lunara_sanitize_news_archive_live_section_order( $value ) {
    return lunara_sanitize_registry_section_order( $value, lunara_get_news_archive_live_section_registry() );
}

function lunara_sanitize_news_archive_empty_section_order( $value ) {
    return lunara_sanitize_registry_section_order( $value, lunara_get_news_archive_empty_section_registry() );
}

function lunara_sanitize_news_archive_standby_card_order( $value ) {
    return lunara_sanitize_registry_section_order( $value, lunara_get_news_archive_standby_card_registry() );
}

function lunara_sanitize_oscars_portal_section_order( $value ) {
    return lunara_sanitize_registry_section_order( $value, lunara_get_oscars_portal_section_registry() );
}

function lunara_get_reviews_archive_section_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_reviews_archive_section_order',
        lunara_get_reviews_archive_section_registry()
    );
}

function lunara_get_journal_archive_section_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_journal_archive_section_order',
        lunara_get_journal_archive_section_registry()
    );
}

function lunara_get_news_archive_live_section_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_journal_archive_live_section_order',
        lunara_get_news_archive_live_section_registry()
    );
}

function lunara_get_news_archive_empty_section_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_journal_archive_empty_section_order',
        lunara_get_news_archive_empty_section_registry()
    );
}

function lunara_get_news_archive_standby_card_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_journal_archive_standby_card_order',
        lunara_get_news_archive_standby_card_registry()
    );
}

function lunara_get_oscars_portal_section_order_map() {
    return lunara_get_registry_section_order_map(
        'lunara_oscars_portal_section_order',
        lunara_get_oscars_portal_section_registry()
    );
}

function lunara_reviews_archive_section_is_enabled( $slug, $default = true ) {
    // A layout saved in the Site Editor shows a section because its block is there.
    if ( function_exists( 'lunara_site_editor_layout_decides' ) && lunara_site_editor_layout_decides() ) {
        return true;
    }

    return lunara_registry_section_is_enabled( $slug, lunara_get_reviews_archive_section_registry(), $default );
}

function lunara_journal_archive_section_is_enabled( $slug, $default = true ) {
    // A layout saved in the Site Editor shows a section because its block is there.
    if ( function_exists( 'lunara_site_editor_layout_decides' ) && lunara_site_editor_layout_decides() ) {
        return true;
    }

    return lunara_registry_section_is_enabled( $slug, lunara_get_journal_archive_section_registry(), $default );
}

function lunara_news_archive_live_section_is_enabled( $slug, $default = true ) {
    return lunara_registry_section_is_enabled( $slug, lunara_get_news_archive_live_section_registry(), $default );
}

function lunara_news_archive_empty_section_is_enabled( $slug, $default = true ) {
    return lunara_registry_section_is_enabled( $slug, lunara_get_news_archive_empty_section_registry(), $default );
}

function lunara_oscars_portal_section_is_enabled( $slug, $default = true ) {
    return lunara_registry_section_is_enabled( $slug, lunara_get_oscars_portal_section_registry(), $default );
}
