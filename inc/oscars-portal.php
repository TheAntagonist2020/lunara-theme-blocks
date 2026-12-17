<?php
/**
 * Oscars Portal — dedicated /oscars/ front-door rendering.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * True when rendering the dedicated Oscars portal front door.
 */
function lunara_is_oscars_portal_page() {
    return ! is_admin() && is_page( 'oscars' );
}

/**
 * Build the dedicated Oscars portal markup for the /oscars/ page.
 */
function lunara_render_oscars_portal_markup() {
    $aat                = function_exists( 'lunara_get_oscars_plugin' ) ? lunara_get_oscars_plugin() : null;
    $snapshot           = function_exists( 'lunara_get_home_oscars_snapshot' ) ? lunara_get_home_oscars_snapshot() : array();
    $database_spotlight = function_exists( 'lunara_get_home_database_spotlight' ) ? lunara_get_home_database_spotlight() : array();
    $deep_cuts          = function_exists( 'lunara_get_home_deep_cuts' ) ? lunara_get_home_deep_cuts() : array();
    $linked_reviews     = function_exists( 'lunara_oscars_linked_reviews_query' ) ? lunara_oscars_linked_reviews_query( 4 ) : new WP_Query();

    $hero_kicker       = lunara_theme_mod_text( 'lunara_oscars_portal_kicker', 'The Lunara Film Oscar Ledger' );
    $hero_title        = lunara_theme_mod_text( 'lunara_oscars_portal_title', 'Academy Awards history, treated like a living editorial system.' );
    $hero_copy         = '';
    $explore_heading   = lunara_theme_mod_text( 'lunara_oscars_portal_explore_heading', 'Start anywhere in the ledger.' );
    $reviews_heading   = lunara_theme_mod_text( 'lunara_oscars_portal_reviews_heading', 'Reviews Inside the Ledger' );
    $deep_cuts_heading = lunara_theme_mod_text( 'lunara_oscars_portal_deep_cuts_heading', 'Oscar Deep Cuts' );

    $best_picture      = is_array( $snapshot['best_picture'] ?? null ) ? $snapshot['best_picture'] : array();
    $best_visual       = is_array( $best_picture['visual'] ?? null ) ? $best_picture['visual'] : array();
    $spotlights        = array_slice( (array) ( $snapshot['spotlights'] ?? array() ), 0, 6 );
    $title_cards       = array_slice( (array) ( $database_spotlight['cards'] ?? array() ), 0, 5 );

    $database_url      = ( $aat && method_exists( $aat, 'get_database_url' ) ) ? $aat->get_database_url() : trim( (string) ( $snapshot['database_url'] ?? ( $database_spotlight['database_url'] ?? home_url( '/oscars/' ) ) ) );
    $categories_url    = ( $aat && method_exists( $aat, 'get_categories_index_url' ) ) ? $aat->get_categories_index_url() : trim( (string) ( $snapshot['categories_url'] ?? ( $database_spotlight['categories_url'] ?? home_url( '/oscars/categories/' ) ) ) );
    $ceremony_url      = ( $aat && method_exists( $aat, 'get_ceremony_url' ) && ! empty( $snapshot['ceremony'] ) ) ? $aat->get_ceremony_url( intval( $snapshot['ceremony'] ) ) : trim( (string) ( $snapshot['ceremony_url'] ?? home_url( '/oscars/ceremony/' ) ) );
    $ceremony_label    = trim( (string) ( $snapshot['ceremony_label'] ?? 'Latest Ceremony' ) );
    $year_label        = trim( (string) ( $snapshot['year_label'] ?? '' ) );
    $about_url         = ( $aat && method_exists( $aat, 'get_about_url' ) ) ? $aat->get_about_url() : home_url( '/oscars/about/' );
    $ceremonies_url    = ( $aat && method_exists( $aat, 'get_ceremonies_index_url' ) ) ? $aat->get_ceremonies_index_url() : home_url( '/oscars/ceremonies/' );
    $hero_backdrop_url = trim( (string) ( $best_visual['backdrop_url'] ?? '' ) );
    $hero_style        = '';

    if ( '' !== $hero_backdrop_url ) {
        // 3.2.62: the backdrop is meant to be seen. Dark enough on the left for
        // the copy, open in the middle, dark again under the poster card.
        $hero_style = "background-image: linear-gradient(112deg, rgba(7,16,27,.9) 0%, rgba(7,16,27,.66) 34%, rgba(7,16,27,.34) 58%, rgba(7,16,27,.9) 100%), url('" . esc_url( $hero_backdrop_url ) . "'); background-size: cover; background-position: center;";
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
            'body'      => 'Open a poster-led entry point into the ledger and move outward into categories, ceremonies, and related people pages.',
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

    // Backdrop images keyed by portal card — iconic Oscar titles.
    $portal_backdrop_map = function_exists( 'lunara_oscars_portal_door_backdrop_map' ) ? lunara_oscars_portal_door_backdrop_map() : array();
    $portal_backdrops = array();
    if ( class_exists( 'Academy_Awards_Table' ) ) {
        $aat_inst = Academy_Awards_Table::get_instance();
        if ( $aat_inst && method_exists( $aat_inst, 'get_title_visual_package' ) ) {
            foreach ( $portal_backdrop_map as $key => $imdb ) {
                $vis = $aat_inst->get_title_visual_package( $imdb, 'large' );
                $portal_backdrops[ $key ] = $vis['backdrop_url'] ?? '';
            }
        }
    }

    $portal_links = array(
        array(
            'kicker'   => 'Ceremonies',
            'title'    => 'Ceremony Archive',
            'copy'     => '',
            'url'      => $ceremonies_url,
            'backdrop' => $portal_backdrops['Ceremonies'] ?? '',
        ),
        array(
            'kicker'   => 'Categories',
            'title'    => 'Category History',
            'copy'     => '',
            'url'      => $categories_url,
            'backdrop' => $portal_backdrops['Categories'] ?? '',
        ),
        array(
            'kicker'   => 'Ledger',
            'title'    => 'Full Ledger',
            'copy'     => '',
            'url'      => $database_url,
            'backdrop' => $portal_backdrops['Ledger'] ?? '',
        ),
        array(
            'kicker'   => 'About',
            'title'    => 'Ledger Method',
            'copy'     => '',
            'url'      => $about_url,
            'backdrop' => $portal_backdrops['About'] ?? '',
        ),
    );

    ob_start();
    ?>
    <main id="primary" class="site-main lunara-oscars-portal">
        <?php if ( empty( $snapshot ) && empty( $database_spotlight ) ) : ?>
            <section class="lunara-home-section lunara-archive-hero">
                <p class="lunara-archive-hero-kicker"><?php echo esc_html( $hero_kicker ); ?></p>
                <h1 class="lunara-archive-hero-title"><?php echo esc_html( get_the_title() ); ?></h1>
            </section>
        <?php else : ?>
            <section class="lunara-home-section lunara-oscars-portal-hero<?php echo '' !== $hero_style ? ' has-backdrop' : ''; ?>"<?php if ( '' !== $hero_style ) : ?> style="<?php echo esc_attr( $hero_style ); ?>"<?php endif; ?>>
                <div class="lunara-oscars-portal-hero-grid">
                    <div class="lunara-oscars-portal-copy">
                        <p class="lunara-home-section-kicker"><?php echo esc_html( $hero_kicker ); ?></p>
                        <h1 class="lunara-home-hero-title"><?php echo esc_html( $hero_title ); ?></h1>
                        <?php if ( '' !== trim( (string) $hero_copy ) ) : ?>
                            <p class="lunara-home-hero-copy"><?php echo esc_html( $hero_copy ); ?></p>
                        <?php endif; ?>

                        <div class="lunara-oscars-portal-actions">
                            <a class="lunara-button lunara-button-primary" href="<?php echo esc_url( $ceremony_url ); ?>">Latest Ceremony</a>
                            <a class="lunara-button lunara-button-secondary" href="<?php echo esc_url( $database_url ); ?>">Open Full Ledger</a>
                            <a class="lunara-button-ghost" href="<?php echo esc_url( $categories_url ); ?>">Browse Categories</a>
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
                            <div class="lunara-oscars-portal-feature-poster">
                                <?php if ( ! empty( $hero_title_card['visual']['poster_html'] ) ) : ?>
                                    <?php echo $hero_title_card['visual']['poster_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <?php elseif ( ! empty( $hero_title_card['visual']['poster_url'] ) ) : ?>
                                    <img src="<?php echo esc_url( $hero_title_card['visual']['poster_url'] ); ?>" alt="<?php echo esc_attr( $hero_title_card['title'] ); ?>" loading="lazy" decoding="async" />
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
                </div>
            </section>

            <section class="lunara-home-section lunara-oscars-portal-links-section">
                <div class="lunara-home-section-header">
                    <div>
                        <p class="lunara-home-section-kicker">Explore the Portal</p>
                        <h2 class="lunara-home-section-title"><?php echo esc_html( $explore_heading ); ?></h2>
                    </div>
                </div>

                <div class="lunara-oscars-portal-link-grid">
                    <?php foreach ( $portal_links as $portal_link ) :
                        // 3.2.157: the door keeps its backdrop class (the shell sizes a backdrop door) but prints no
                        // inline background: lunara-shell.css blanks every portal card's background at every width,
                        // so the still never painted and only downloaded (118 KB per load for the four cards).
                        $bd_url   = trim( (string) ( $portal_link['backdrop'] ?? '' ) );
                        $bd_class = '' !== $bd_url ? ' has-backdrop' : '';
                    ?>
                        <a class="lunara-oscars-portal-link-card<?php echo $bd_class; ?>" href="<?php echo esc_url( $portal_link['url'] ); ?>">
                            <p class="lunara-oscars-portal-link-kicker"><?php echo esc_html( $portal_link['kicker'] ); ?></p>
                            <h3><?php echo esc_html( $portal_link['title'] ); ?></h3>
                            <?php if ( '' !== trim( (string) $portal_link['copy'] ) ) : ?>
                                <p><?php echo esc_html( $portal_link['copy'] ); ?></p>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if ( ! empty( $spotlights ) ) : ?>
                <section class="lunara-home-section lunara-oscars-portal-spotlights">
                    <div class="lunara-home-section-header">
                        <div>
                            <p class="lunara-home-section-kicker"><?php echo esc_html( $ceremony_label ); ?></p>
                            <h2 class="lunara-home-section-title">Latest Ceremony, category by category.</h2>
                        </div>
                    </div>

                    <div class="lunara-oscars-portal-spotlight-grid">
                        <?php foreach ( $spotlights as $spotlight ) :
                            $sl_visual = is_array( $spotlight['visual'] ?? null ) ? $spotlight['visual'] : array();
                            $sl_winner = intval( $spotlight['winner'] ?? 0 );
                        ?>
                            <a class="lunara-oscars-portal-spotlight-card<?php echo $sl_winner ? ' is-winner' : ''; ?>" href="<?php echo esc_url( $spotlight['url'] ?? $database_url ); ?>">
                                <?php if ( ! empty( $sl_visual['poster_html'] ) ) : ?>
                                    <div class="lunara-oscars-spotlight-poster">
                                        <?php echo $sl_visual['poster_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </div>
                                <?php elseif ( ! empty( $sl_visual['poster_url'] ) ) : ?>
                                    <div class="lunara-oscars-spotlight-poster">
                                        <img src="<?php echo esc_url( $sl_visual['poster_url'] ); ?>" alt="<?php echo esc_attr( $spotlight['primary_label'] ?? '' ); ?>" loading="lazy" decoding="async" />
                                    </div>
                                <?php else : ?>
                                    <div class="lunara-oscars-spotlight-poster lunara-oscars-spotlight-poster--fallback">
                                        <span><?php echo esc_html( $spotlight['primary_label'] ?? '' ); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="lunara-oscars-spotlight-card-copy">
                                    <p class="lunara-oscars-portal-spotlight-category"><?php echo esc_html( $spotlight['category_label'] ?? 'Category' ); ?></p>
                                    <h3><?php echo esc_html( $spotlight['primary_label'] ?? $spotlight['film'] ?? '' ); ?></h3>
                                    <?php if ( ! empty( $spotlight['secondary_label'] ) ) : ?>
                                        <p class="lunara-oscars-portal-spotlight-secondary"><?php echo esc_html( $spotlight['secondary_label'] ); ?></p>
                                    <?php endif; ?>
                                    <?php if ( ! empty( $spotlight['year'] ) ) : ?>
                                        <p class="lunara-oscars-portal-spotlight-meta"><?php echo esc_html( $spotlight['year'] ); ?></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ( ! empty( $title_cards ) ) : ?>
                <section class="lunara-home-section lunara-oscars-portal-titles">
                    <div class="lunara-home-section-header">
                        <div>
                            <p class="lunara-home-section-kicker">Poster-Led Entry Points</p>
                            <h2 class="lunara-home-section-title">Open the ledger through the films themselves.</h2>
                        </div>
                    </div>

                    <div class="lunara-oscars-portal-title-grid">
                        <?php foreach ( $title_cards as $card ) : ?>
                            <?php $card_visual = is_array( $card['visual'] ?? null ) ? $card['visual'] : array(); ?>
                            <a class="lunara-oscars-portal-title-card" href="<?php echo esc_url( $card['url'] ?? $database_url ); ?>">
                                <div class="lunara-oscars-portal-title-media">
                                    <?php if ( ! empty( $card_visual['poster_html'] ) ) : ?>
                                        <?php echo $card_visual['poster_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    <?php elseif ( ! empty( $card_visual['poster_url'] ) ) : ?>
                                        <img src="<?php echo esc_url( $card_visual['poster_url'] ); ?>" alt="<?php echo esc_attr( $card['title'] ?? 'Oscar title' ); ?>" loading="lazy" decoding="async" />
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

            <?php if ( $linked_reviews instanceof WP_Query && $linked_reviews->have_posts() ) : ?>
                <section class="lunara-home-section lunara-oscars-portal-reviews">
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

            <?php if ( ! empty( $deep_cuts ) ) : ?>
                <section class="lunara-home-section lunara-oscars-portal-deep-cuts">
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
        <?php endif; ?>
    </main>
    <?php

    return trim( (string) ob_get_clean() );
}

/**
 * Replace the default page content with the custom Oscars portal.
 */
function lunara_replace_oscars_portal_content( $content ) {
    if ( ! lunara_is_oscars_portal_page() || ! in_the_loop() || ! is_main_query() ) {
        return $content;
    }

    return lunara_render_oscars_portal_markup();
}
// The dedicated page-oscars.php template is now the source of truth for /oscars/.
// Keep the helper available, but do not hijack the page content at runtime.

/**
 * Force the Oscars portal to render through a dedicated shell.
 *
 * Some theme/plugin combinations can bypass the normal singular content flow
 * and surface archive-style shells on the /oscars/ page. Rendering directly
 * here keeps the front door stable without touching the database layer.
 */
function lunara_render_oscars_portal_direct() {
    if ( ! lunara_is_oscars_portal_page() || is_admin() || is_feed() || is_embed() || is_preview() ) {
        return;
    }

    get_header();
    ?>
    <main id="main" class="site-main">
        <?php echo lunara_render_oscars_portal_markup(); ?>
    </main>
    <?php
    get_footer();
    exit;
}
// The dedicated page-oscars.php template is now the source of truth for /oscars/.
// Keep the helper available, but do not short-circuit normal template loading.

/**
 * Add a body class so the portal can be styled without relying on generic page shells.
 *
 * Gate parity: the route seed and stylesheet enqueue on the whole portal
 * family (lunara_is_oscars_portal_route — the resolved /oscars/ page OR any
 * page assigned page-oscars.php), so the class-scoped styling owner must
 * stamp on the same family or a template-assigned page renders half-styled
 * (seed only, no body.lunara-oscars-portal-page rules). The narrow
 * is_page('oscars') detector remains the fallback when the family module
 * is not loaded.
 */
function lunara_oscars_portal_body_class( $classes ) {
    $is_portal_route = function_exists( 'lunara_is_oscars_portal_route' )
        ? ( ! is_admin() && lunara_is_oscars_portal_route() )
        : lunara_is_oscars_portal_page();

    if ( $is_portal_route ) {
        $classes[] = 'lunara-oscars-portal-page';
    }

    return $classes;
}
add_filter( 'body_class', 'lunara_oscars_portal_body_class' );

if ( ! function_exists( 'lunara_render_oscars_prediction_board' ) ) {
	/**
	 * The Board — the desk's predictions for the upcoming ceremony, as a
	 * dense ranked ledger (category → call → status), not another card
	 * grid. Powered by the same lunara_oscar_pick posts that feed the
	 * homepage carousel; publishing a pick updates both surfaces. Empty
	 * board renders nothing, so the portal degrades cleanly off-season.
	 */
	function lunara_render_oscars_prediction_board() {
		if ( ! function_exists( 'lunara_get_oscar_picks' ) ) {
			return '';
		}

		$picks = lunara_get_oscar_picks( array( 'posts_per_page' => 30 ) );
		$posts = ( $picks instanceof WP_Query ) ? $picks->posts : (array) $picks;
		if ( empty( $posts ) ) {
			return '';
		}

		$ceremony_year = 0;
		$rows          = array();
		foreach ( $posts as $pick ) {
			$pick_id  = $pick instanceof WP_Post ? $pick->ID : absint( $pick );
			$terms    = get_the_terms( $pick_id, 'oscar_pick_category' );
			$category = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
			$film     = trim( (string) get_post_meta( $pick_id, '_lunara_pick_film', true ) );
			$person   = trim( (string) get_post_meta( $pick_id, '_lunara_pick_person', true ) );
			$status   = sanitize_key( (string) get_post_meta( $pick_id, '_lunara_pick_status', true ) );
			$url      = trim( (string) get_post_meta( $pick_id, '_lunara_pick_oscar_entity_url', true ) );
			$year     = absint( get_post_meta( $pick_id, '_lunara_pick_ceremony_year', true ) );
			$imdb_id  = strtolower( trim( (string) get_post_meta( $pick_id, '_lunara_pick_imdb_id', true ) ) );
			$nm_id    = strtolower( trim( (string) get_post_meta( $pick_id, '_lunara_pick_person_id', true ) ) );
			if ( $year > $ceremony_year ) {
				$ceremony_year = $year;
			}
			$call = '' !== $person ? $person : $film;
			if ( '' === $call ) {
				$call = html_entity_decode( get_the_title( $pick_id ), ENT_QUOTES, 'UTF-8' );
			}
			$rows[] = array(
				'id'        => $pick_id,
				'category'  => $category,
				'call'      => $call,
				'film'      => ( '' !== $person && '' !== $film ) ? $film : '',
				'film_raw'  => $film,
				'person'    => $person,
				'status'    => $status,
				'url'       => $url,
				'imdb_id'   => $imdb_id,
				'person_id' => $nm_id,
			);
		}

		if ( empty( $rows ) ) {
			return '';
		}

		// 3.2.62: the poster wall. Art per pick (the pick's own image, then a
		// headshot, then the film's poster) is resolved and cached outside the
		// renderer so this stays anonymous-cacheable and harness-extractable.
		$visuals = function_exists( 'lunara_oscars_pick_visuals' ) ? (array) lunara_oscars_pick_visuals( $rows ) : array();

		$heading = $ceremony_year
			? sprintf( /* translators: %d: ceremony year */ __( 'The desk calls the %d ceremony, category by category.', 'lunara-film' ), $ceremony_year )
			: __( 'The desk calls the next ceremony, category by category.', 'lunara-film' );

		ob_start();
		?>
		<section id="oscars-board" class="lunara-home-section lunara-oscars-board lunara-oscars-portal-slot-board" aria-label="<?php esc_attr_e( 'Prediction board', 'lunara-film' ); ?>">
			<div class="lunara-home-section-header">
				<div>
					<p class="lunara-home-section-kicker"><?php esc_html_e( 'The Board', 'lunara-film' ); ?></p>
					<h2 class="lunara-oscars-board-title"><?php echo esc_html( $heading ); ?></h2>
				</div>
			</div>
			<ol class="lunara-oscars-board-list">
				<?php foreach ( $rows as $row ) :
					$art       = isset( $visuals[ $row['id'] ] ) && is_array( $visuals[ $row['id'] ] ) ? $visuals[ $row['id'] ] : array();
					$art_src   = trim( (string) ( $art['src'] ?? '' ) );
					$art_kind  = preg_replace( '/[^a-z]/', '', strtolower( (string) ( $art['kind'] ?? '' ) ) );
					$row_class = 'lunara-oscars-board-row' . ( '' !== $row['status'] ? ' is-status-' . esc_attr( $row['status'] ) : '' ) . ( '' !== $art_src ? ' has-art' . ( '' !== $art_kind ? ' has-art-' . $art_kind : '' ) : '' );
				?>
					<li class="<?php echo esc_attr( $row_class ); ?>">
						<?php if ( '' !== $art_src ) :
							// 3.2.152: the art fills a 2:3 frame (96px on phones, up to ~340px). Each
							// candidate is a CDN crop to that frame, so a phone no longer fetches a
							// 768px landscape still for a 96px slot. 3.2.155: the list stops at 512px;
							// a 704px crop weighed more than the landscape file it replaced on 2x tablets.
							$art_set = function_exists( 'lunara_image_cdn_crop_srcset' )
								? lunara_image_cdn_crop_srcset( $art_src, 2, 3, array( 96, 192, 256, 352, 512 ), 352, array( 'width' => (int) ( $art['width'] ?? 0 ), 'height' => (int) ( $art['height'] ?? 0 ) ) )
								: array( 'src' => '', 'srcset' => '' );
							$art_attr = '' !== $art_set['srcset']
								? ' srcset="' . esc_attr( $art_set['srcset'] ) . '" sizes="' . esc_attr( 'auto, ' . lunara_image_sizes_for( 'oscars-board' ) ) . '"'
								: '';
						?>
							<span class="lunara-oscars-board-art" aria-hidden="true"><img src="<?php echo esc_url( '' !== $art_set['src'] ? $art_set['src'] : $art_src ); ?>"<?php echo $art_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> alt="" loading="lazy" decoding="async" /></span>
						<?php endif; ?>
						<span class="lunara-oscars-board-category"><?php echo esc_html( $row['category'] ); ?></span>
						<span class="lunara-oscars-board-call">
							<?php if ( '' !== $row['url'] ) : ?>
								<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['call'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $row['call'] ); ?>
							<?php endif; ?>
							<?php if ( '' !== $row['film'] ) : ?>
								<em><?php echo esc_html( $row['film'] ); ?></em>
							<?php endif; ?>
						</span>
						<?php if ( '' !== $row['status'] ) : ?>
							<span class="lunara-oscars-board-status"><?php echo esc_html( strtoupper( str_replace( '_', ' ', $row['status'] ) ) ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="lunara-oscars-board-note"><?php esc_html_e( 'Calls move as the season moves — argued by the desk, revised in the open, settled on ceremony night.', 'lunara-film' ); ?></p>
		</section>
		<?php
		return trim( ob_get_clean() );
	}
}

if ( ! function_exists( 'lunara_oscars_portal_landing_sections' ) ) {
	/**
	 * One owner per block on the portal page (Theme 3.2.58).
	 *
	 * The Academy Awards plugin's landing hub renders inside the portal's
	 * research shell. Two of its blocks restate what the portal already
	 * shows above it: the Latest Ceremony marquee (the portal's spotlights
	 * and latest-winners sections) and the Latest Winner Circle (the
	 * ceremony winners grid). Drop those two here, on the portal page only,
	 * through the plugin's `aat_landing_route_sections` composer. Every
	 * other landing block (header, metrics, poster highlights, footer) is
	 * untouched, and the hub is byte-identical everywhere else.
	 *
	 * @param array<string,string> $sections Landing sections keyed by slug.
	 * @return array<string,string>
	 */
	function lunara_oscars_portal_landing_sections( $sections ) {
		if ( ! is_array( $sections ) || ! function_exists( 'lunara_is_oscars_portal_page' ) || ! lunara_is_oscars_portal_page() ) {
			return $sections;
		}

		unset( $sections['ceremony-marquee'], $sections['winner-circle'] );

		return $sections;
	}
	add_filter( 'aat_landing_route_sections', 'lunara_oscars_portal_landing_sections' );
}

/* ---------------------------------------------------------------------------
 * Oscars portal, Theme 3.2.62: the poster wall's art and the backdrop warmer.
 *
 * Picks store a film title and a person's name, not ids, so the board could
 * never show a picture. Each pick's art is now resolved in this order:
 *   1. the pick's own featured image (the CPT was built for those);
 *   2. the person's ledger headshot, by pinned nm id, by an nm id in the
 *      ledger URL, or by matching the name against recent ceremony ballots;
 *   3. the film's poster, by pinned tt id, by a tt id in the ledger URL, or by
 *      matching the title against movie and review posts on this site.
 * Every lookup here is local; nothing on the anonymous render path calls out.
 * TMDB backdrops (hero, doors, rotation) only exist in the plugin's cache
 * when something fetched them, so a daily cron warms them off-request.
 * ------------------------------------------------------------------------ */

if ( ! function_exists( 'lunara_oscars_portal_door_backdrop_map' ) ) {
	function lunara_oscars_portal_door_backdrop_map() {
		return array(
			'Ceremonies' => 'tt7286456',  // Joker
			'Categories' => 'tt1375666',  // Inception
			'Ledger'     => 'tt0111161',  // The Shawshank Redemption
			'About'      => 'tt0068646',  // The Godfather
		);
	}
}

if ( ! function_exists( 'lunara_oscars_pick_id_from_text' ) ) {
	function lunara_oscars_pick_id_from_text( $text, $prefix = 'tt' ) {
		$prefix = 'nm' === $prefix ? 'nm' : 'tt';
		if ( ! is_scalar( $text ) ) {
			return '';
		}
		if ( preg_match( '/\b(' . $prefix . '\d{5,9})\b/i', (string) $text, $m ) ) {
			return strtolower( $m[1] );
		}
		return '';
	}
}

if ( ! function_exists( 'lunara_oscars_person_key' ) ) {
	function lunara_oscars_person_key( $name ) {
		$name = (string) $name;
		if ( function_exists( 'remove_accents' ) ) {
			$name = remove_accents( $name );
		}
		$name = strtolower( trim( $name ) );
		$name = preg_replace( '/[^a-z0-9]+/', ' ', $name );
		return trim( (string) $name );
	}
}

if ( ! function_exists( 'lunara_oscars_person_index_absorb' ) ) {
	function lunara_oscars_person_index_absorb( &$index, $row ) {
		if ( ! is_array( $row ) ) {
			return;
		}
		$names = array_values( array_filter( array_map( 'trim', explode( '|', (string) ( $row['nominees'] ?? '' ) ) ), 'strlen' ) );
		$ids   = array_values( array_filter( array_map( 'trim', explode( '|', (string) ( $row['nominee_ids'] ?? '' ) ) ), 'strlen' ) );
		// A pair the plugin's legacy link guard rejects (a known-wrong legacy
		// pairing or a never-link ID) lends no portrait.
		$guarded = static function ( $nm, $label ) {
			return function_exists( 'lunara_oscars_pair_is_guarded' ) && lunara_oscars_pair_is_guarded( $nm, $label );
		};
		if ( ! empty( $names ) && count( $names ) === count( $ids ) ) {
			foreach ( $names as $i => $name ) {
				$nm  = lunara_oscars_pick_id_from_text( $ids[ $i ], 'nm' );
				$key = lunara_oscars_person_key( $name );
				if ( '' !== $nm && '' !== $key && ! isset( $index[ $key ] ) && ! $guarded( $nm, $name ) ) {
					$index[ $key ] = $nm;
				}
			}
		}
		// The whole Name string maps to the one ID only when the row credits at
		// most one name: one ID beside several names cannot say whose it is.
		$winner = trim( (string) ( $row['name'] ?? '' ) );
		if ( '' !== $winner && 1 === count( $ids ) && count( $names ) <= 1 ) {
			$nm  = lunara_oscars_pick_id_from_text( $ids[0], 'nm' );
			$key = lunara_oscars_person_key( $winner );
			if ( '' !== $nm && '' !== $key && ! isset( $index[ $key ] ) && ! $guarded( $nm, $winner ) && ! $guarded( $nm, (string) ( $names[0] ?? '' ) ) ) {
				$index[ $key ] = $nm;
			}
		}
	}
}

if ( ! function_exists( 'lunara_oscars_person_name_index' ) ) {
	/**
	 * name-key => nm id for everyone on the last eight ceremony ballots.
	 * Built only when $build is true (the warmer); the render path reads the
	 * cached index or gets an empty array and falls back to the film poster.
	 */
	function lunara_oscars_person_name_index( $build = false ) {
		$key    = 'lunara_oscars_person_index_v1';
		$key    = lunara_oscars_dataset_cache_key( $key );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( ! $build ) {
			return array();
		}
		$index = array();
		$aat   = function_exists( 'lunara_get_oscars_plugin' ) ? lunara_get_oscars_plugin() : null;
		if ( $aat && method_exists( $aat, 'get_max_ceremony' ) ) {
			$max = (int) $aat->get_max_ceremony();
			for ( $c = $max; $c > $max - 8 && $c > 0; $c-- ) {
				$rows = array();
				if ( method_exists( $aat, 'get_ceremony_rollup' ) ) {
					$rollup = $aat->get_ceremony_rollup( $c );
					$rows   = array_merge( $rows, is_array( $rollup['winner_rows'] ?? null ) ? $rollup['winner_rows'] : array() );
				}
				if ( method_exists( $aat, 'get_ceremony_ballot_ledger' ) ) {
					$ledger = $aat->get_ceremony_ballot_ledger( $c );
					foreach ( is_array( $ledger['categories'] ?? null ) ? $ledger['categories'] : array() as $group ) {
						$rows = array_merge( $rows, is_array( $group['rows'] ?? null ) ? $group['rows'] : array() );
					}
				}
				foreach ( $rows as $row ) {
					lunara_oscars_person_index_absorb( $index, $row );
				}
			}
		}
		set_transient( $key, $index, 12 * HOUR_IN_SECONDS );
		return $index;
	}
}

if ( ! function_exists( 'lunara_oscars_find_post_for_film' ) ) {
	/**
	 * Exact-title match against movie posts (imdb_title_id) then reviews
	 * (_lunara_imdb_title_id). Returns the tt id when the post carries one and
	 * the post id either way, so its featured image can stand in for a poster.
	 */
	function lunara_oscars_find_post_for_film( $film ) {
		$empty = array( 'tt' => '', 'post_id' => 0 );
		$film  = trim( (string) $film );
		if ( '' === $film || ! class_exists( 'WP_Query' ) ) {
			return $empty;
		}
		foreach ( array( array( 'movie', 'imdb_title_id' ), array( 'review', '_lunara_imdb_title_id' ) ) as $target ) {
			if ( function_exists( 'post_type_exists' ) && ! post_type_exists( $target[0] ) ) {
				continue;
			}
			$query = new WP_Query(
				array(
					'post_type'              => $target[0],
					'post_status'            => 'publish',
					'title'                  => $film,
					'fields'                 => 'ids',
					'posts_per_page'         => 1,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_term_cache' => false,
				)
			);
			foreach ( (array) $query->posts as $post_id ) {
				$post_id = (int) $post_id;
				if ( $post_id <= 0 ) {
					continue;
				}
				return array(
					'tt'      => lunara_oscars_pick_id_from_text( get_post_meta( $post_id, $target[1], true ), 'tt' ),
					'post_id' => $post_id,
				);
			}
		}
		return $empty;
	}
}

if ( ! function_exists( 'lunara_oscars_board_visuals_stamp' ) ) {
	function lunara_oscars_board_visuals_stamp() {
		return (string) get_option( 'lunara_oscars_board_visuals_stamp', '0' );
	}
}

if ( ! function_exists( 'lunara_oscars_board_art_invalidate' ) ) {
	function lunara_oscars_board_art_invalidate() {
		update_option( 'lunara_oscars_board_visuals_stamp', (string) time(), false );
	}
}

if ( ! function_exists( 'lunara_oscars_pick_visuals' ) ) {
	/**
	 * pick id => array( 'src' => url, 'kind' => photo|portrait|poster ).
	 * Cached for twelve hours against the picks' modified stamps and the
	 * invalidation stamp, so a saved pick or a warm run rebuilds it.
	 */
	function lunara_oscars_pick_visuals( $rows ) {
		if ( ! function_exists( 'get_transient' ) || ! is_array( $rows ) ) {
			return array();
		}
		$stamp_parts = array();
		foreach ( $rows as $row ) {
			$id = (int) ( $row['id'] ?? 0 );
			if ( $id > 0 ) {
				$stamp_parts[] = $id . ':' . (string) get_post_field( 'post_modified_gmt', $id );
			}
		}
		if ( empty( $stamp_parts ) ) {
			return array();
		}
		// 3.2.154: the map carries the source's size, so the key moved (v2).
		$key    = 'lunara_oscars_board_art_' . md5( implode( '|', $stamp_parts ) . '|' . lunara_oscars_board_visuals_stamp() . '|v2' );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$aat   = function_exists( 'lunara_get_oscars_plugin' ) ? lunara_get_oscars_plugin() : null;
		$index = lunara_oscars_person_name_index( false );
		$map   = array();

		foreach ( $rows as $row ) {
			$id = (int) ( $row['id'] ?? 0 );
			if ( $id <= 0 ) {
				continue;
			}
			$src    = '';
			$kind   = '';
			$size   = array();
			$person = trim( (string) ( $row['person'] ?? '' ) );
			$url    = (string) ( $row['url'] ?? '' );

			$thumb = get_the_post_thumbnail_url( $id, 'medium_large' );
			if ( is_string( $thumb ) && '' !== $thumb ) {
				$src  = $thumb;
				$kind = 'photo';
				$size = function_exists( 'lunara_oscars_attachment_size' ) ? lunara_oscars_attachment_size( get_post_thumbnail_id( $id ) ) : array();
			}

			if ( '' === $src && '' !== $person && $aat && method_exists( $aat, 'get_person_visual_package' ) ) {
				$nm = lunara_oscars_pick_id_from_text( (string) ( $row['person_id'] ?? '' ), 'nm' );
				if ( '' === $nm ) {
					$nm = lunara_oscars_pick_id_from_text( $url, 'nm' );
				}
				if ( '' === $nm ) {
					$pkey = lunara_oscars_person_key( $person );
					$nm   = ( '' !== $pkey && isset( $index[ $pkey ] ) ) ? (string) $index[ $pkey ] : '';
				}
				if ( '' !== $nm ) {
					$pv       = $aat->get_person_visual_package( $nm, 'medium_large' );
					$portrait = is_array( $pv ) ? trim( (string) ( $pv['portrait_url'] ?? '' ) ) : '';
					if ( '' !== $portrait ) {
						$src  = $portrait;
						$kind = 'portrait';
					}
				}
			}

			if ( '' === $src ) {
				$film = trim( (string) ( $row['film_raw'] ?? '' ) );
				if ( '' === $film && '' === $person ) {
					$film = trim( (string) ( $row['call'] ?? '' ) );
				}
				$tt      = lunara_oscars_pick_id_from_text( (string) ( $row['imdb_id'] ?? '' ), 'tt' );
				$post_id = 0;
				if ( '' === $tt ) {
					$tt = lunara_oscars_pick_id_from_text( $url, 'tt' );
				}
				if ( '' === $tt && '' !== $film ) {
					$found   = lunara_oscars_find_post_for_film( $film );
					$tt      = (string) $found['tt'];
					$post_id = (int) $found['post_id'];
				}
				if ( '' !== $tt && $aat && method_exists( $aat, 'get_title_visual_package' ) ) {
					$tv     = $aat->get_title_visual_package( $tt, 'medium_large' );
					$poster = is_array( $tv ) ? trim( (string) ( $tv['poster_url'] ?? '' ) ) : '';
					if ( '' === $poster && is_array( $tv ) && ! empty( $tv['poster_html'] ) && preg_match( '/\ssrc="([^"]+)"/i', (string) $tv['poster_html'], $m ) ) {
						$poster = trim( (string) $m[1] );
					}
					if ( '' !== $poster ) {
						$src  = $poster;
						$kind = 'poster';
					}
				}
				if ( '' === $src && $post_id > 0 ) {
					$thumb = get_the_post_thumbnail_url( $post_id, 'medium_large' );
					if ( is_string( $thumb ) && '' !== $thumb ) {
						$src  = $thumb;
						$kind = 'poster';
						$size = function_exists( 'lunara_oscars_attachment_size' ) ? lunara_oscars_attachment_size( get_post_thumbnail_id( $post_id ) ) : array();
					}
				}
			}

			if ( '' !== $src ) {
				// 3.2.154: the source's size travels with the art, so no crop candidate asks the CDN to scale up.
				$map[ $id ] = array( 'src' => $src, 'kind' => $kind, 'width' => (int) ( $size['width'] ?? 0 ), 'height' => (int) ( $size['height'] ?? 0 ) );
			}
		}

		set_transient( $key, $map, 12 * HOUR_IN_SECONDS );
		return $map;
	}
}

if ( ! function_exists( 'lunara_oscars_portal_collect_title_ids' ) ) {
	/**
	 * Every tt id the portal paints a backdrop or poster for: the door films,
	 * the latest ceremony's best picture and spotlights, the board's picks and
	 * the rotation's winners. Bounded so a warm run stays short.
	 */
	function lunara_oscars_portal_collect_title_ids() {
		$ids = array();
		foreach ( lunara_oscars_portal_door_backdrop_map() as $tt ) {
			$ids[ $tt ] = true;
		}
		if ( function_exists( 'lunara_get_home_oscars_snapshot' ) ) {
			$snapshot = lunara_get_home_oscars_snapshot();
			$bp       = lunara_oscars_pick_id_from_text( (string) ( $snapshot['best_picture']['film_id'] ?? '' ), 'tt' );
			if ( '' !== $bp ) {
				$ids[ $bp ] = true;
			}
			foreach ( is_array( $snapshot['spotlights'] ?? null ) ? $snapshot['spotlights'] : array() as $spot ) {
				$tt = lunara_oscars_pick_id_from_text( (string) ( $spot['film_id'] ?? '' ), 'tt' );
				if ( '' !== $tt ) {
					$ids[ $tt ] = true;
				}
			}
			foreach ( is_array( $snapshot['rollup']['winner_rows'] ?? null ) ? $snapshot['rollup']['winner_rows'] : array() as $wrow ) {
				$tt = lunara_oscars_pick_id_from_text( (string) ( $wrow['film_id'] ?? '' ), 'tt' );
				if ( '' !== $tt ) {
					$ids[ $tt ] = true;
				}
			}
		}
		if ( function_exists( 'lunara_get_rotating_oscars_ceremony_showcase' ) ) {
			$showcase = lunara_get_rotating_oscars_ceremony_showcase( 10 );
			foreach ( is_array( $showcase['winner_cards'] ?? null ) ? $showcase['winner_cards'] : array() as $card ) {
				$tt = lunara_oscars_pick_id_from_text( (string) ( $card['film_id'] ?? '' ), 'tt' );
				if ( '' !== $tt ) {
					$ids[ $tt ] = true;
				}
			}
		}
		if ( function_exists( 'lunara_get_oscar_picks' ) ) {
			$picks = lunara_get_oscar_picks( array( 'posts_per_page' => 30 ) );
			$posts = ( $picks instanceof WP_Query ) ? $picks->posts : (array) $picks;
			foreach ( $posts as $pick ) {
				$pick_id = $pick instanceof WP_Post ? $pick->ID : absint( $pick );
				$tt      = lunara_oscars_pick_id_from_text( get_post_meta( $pick_id, '_lunara_pick_imdb_id', true ), 'tt' );
				if ( '' === $tt ) {
					$tt = lunara_oscars_pick_id_from_text( get_post_meta( $pick_id, '_lunara_pick_oscar_entity_url', true ), 'tt' );
				}
				if ( '' === $tt ) {
					$found = lunara_oscars_find_post_for_film( get_post_meta( $pick_id, '_lunara_pick_film', true ) );
					$tt    = (string) $found['tt'];
				}
				if ( '' !== $tt ) {
					$ids[ $tt ] = true;
				}
			}
		}
		return array_slice( array_keys( $ids ), 0, 60 );
	}
}

if ( ! function_exists( 'lunara_oscars_portal_warm_visuals' ) ) {
	/**
	 * Daily, off the request path: fetch and cache TMDB packages for the
	 * portal's films (the plugin caches them seven days), rebuild the person
	 * index, and stamp the board art so the next render picks it all up.
	 */
	function lunara_oscars_portal_warm_visuals() {
		$aat = function_exists( 'lunara_get_oscars_plugin' ) ? lunara_get_oscars_plugin() : null;
		if ( ! $aat || ! method_exists( $aat, 'get_title_visual_package' ) ) {
			return;
		}
		delete_transient( 'lunara_oscars_person_index_v1' );
		delete_transient( lunara_oscars_dataset_cache_key( 'lunara_oscars_person_index_v1' ) );
		lunara_oscars_person_name_index( true );
		foreach ( lunara_oscars_portal_collect_title_ids() as $tt ) {
			$aat->get_title_visual_package( $tt, 'large', true );
		}
		lunara_oscars_board_art_invalidate();
		if ( function_exists( 'lunara_flush_oscars_home_transients' ) ) {
			lunara_flush_oscars_home_transients();
		}
	}
	add_action( 'lunara_oscars_portal_warm_visuals', 'lunara_oscars_portal_warm_visuals' );
	add_action( 'lunara_oscars_portal_warm_visuals_now', 'lunara_oscars_portal_warm_visuals' );
}

if ( ! function_exists( 'lunara_oscars_portal_schedule_warm' ) ) {
	function lunara_oscars_portal_schedule_warm() {
		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( 'lunara_oscars_portal_warm_visuals' ) ) {
			wp_schedule_event( time() + 120, 'daily', 'lunara_oscars_portal_warm_visuals' );
		}
	}
	add_action( 'init', 'lunara_oscars_portal_schedule_warm' );
}

if ( ! function_exists( 'lunara_oscars_pick_after_save' ) ) {
	function lunara_oscars_pick_after_save( $post_id ) {
		lunara_oscars_board_art_invalidate();
		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( 'lunara_oscars_portal_warm_visuals_now' ) ) {
			wp_schedule_single_event( time() + 30, 'lunara_oscars_portal_warm_visuals_now' );
		}
	}
	add_action( 'aat_after_data_import', 'lunara_oscars_board_art_invalidate' );
}

