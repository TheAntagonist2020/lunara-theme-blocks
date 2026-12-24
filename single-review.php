<?php
/**
 * Single review template for Lunara criticism.
 */

if ( 'review' !== get_post_type() ) {
    $fallback = locate_template(
        array(
            'single-' . get_post_type() . '.php',
            'singular.php',
            'index.php',
        ),
        false,
        false
    );

    if ( $fallback ) {
        include $fallback;
        return;
    }
}

if ( function_exists( 'lunara_prepend_review_metadata' ) ) {
    remove_filter( 'the_content', 'lunara_prepend_review_metadata', 5 );
}

get_header();

if ( have_posts() ) :
    while ( have_posts() ) :
        the_post();

        $post_id          = get_the_ID();
        $score            = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_score' ) );
        $year             = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_year' ) );
        $director         = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_director' ) );
        $runtime          = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_runtime' ) );
        $studio           = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_studio' ) );
        $where            = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_where' ) );
        $is_full_spoiler  = function_exists( 'lunara_is_full_spoiler_review' ) && lunara_is_full_spoiler_review( $post_id );
        $review_meta_line = lunara_get_review_card_meta( $post_id );
        $review_label     = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_review_lane_label_override' ) );
        $standfirst       = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_review_standfirst' ) );
        $hide_standfirst  = '1' === get_post_meta( $post_id, '_lunara_review_hide_standfirst', true );
        $archive_url_meta = trim( (string) lunara_get_review_display_meta( $post_id, '_lunara_review_archive_url_override' ) );
        $hide_where_card  = '1' === get_post_meta( $post_id, '_lunara_review_hide_where_card', true );
        $hide_detail_card = '1' === get_post_meta( $post_id, '_lunara_review_hide_details_card', true );
        $default_label    = trim( (string) get_theme_mod( 'lunara_review_default_label', 'Lunara Film Review' ) );
        $show_standfirst_default = (bool) get_theme_mod( 'lunara_review_show_standfirst_default', true );
        $show_where_default      = (bool) get_theme_mod( 'lunara_review_show_where_card_default', true );
        $show_details_default    = (bool) get_theme_mod( 'lunara_review_show_details_card_default', true );
        $excerpt          = '';
        if ( ! $hide_standfirst ) {
            if ( '' !== $standfirst ) {
                $excerpt = $standfirst;
            } elseif ( $show_standfirst_default ) {
                $excerpt = has_excerpt( $post_id ) ? get_the_excerpt() : lunara_card_excerpt( $post_id, 42 );
            }
        }
        $review_tt        = function_exists( 'lunara_get_review_imdb_title_id' ) ? lunara_get_review_imdb_title_id( $post_id ) : '';
        $ledger_counts    = '' !== $review_tt ? lunara_get_oscar_ledger_counts( $review_tt ) : array();
        $oscar_named      = (int) ( $ledger_counts['noms'] ?? 0 );
        $oscar_won        = (int) ( $ledger_counts['wins'] ?? 0 );
        $dossier_movie_id = function_exists( 'lunara_entity_movie_for_review' ) ? lunara_entity_movie_for_review( $post_id ) : 0;
        // 5.12.0: a Debrief that names films stands on its stage. Without a
        // pairing it keeps the layout below.
        $debrief_stage    = lunara_render_debrief_stage( $post_id, array( 'way' => 'scroll' ) );
        $debrief_render   = '' === $debrief_stage && function_exists( 'lunara_get_review_debrief_render_parts' )
            ? lunara_get_review_debrief_render_parts( $post_id )
            : array(
                'has_content'    => false,
                'signature_html' => '',
                'media_html'     => '',
                'pairings_html'  => '',
            );
        $pairings_markup  = isset( $debrief_render['pairings_html'] ) ? (string) $debrief_render['pairings_html'] : '';
        if ( '' !== trim( $pairings_markup ) ) {
            if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
                $pairings_processor = new WP_HTML_Tag_Processor( $pairings_markup );
                if ( $pairings_processor->next_tag() ) {
                    $pairings_processor->set_attribute( 'data-lunara-site-studio-section', 'pair-it-with' );
                    $pairings_markup = $pairings_processor->get_updated_html();
                }
            } else {
                $pairings_markup = preg_replace(
                    '/\A(\s*<(?:div|section))(?=\s|>)/i',
                    '$1 data-lunara-site-studio-section="pair-it-with"',
                    $pairings_markup,
                    1
                );
            }
        }
        $hero_visual      = function_exists( 'lunara_render_review_visual_slot' )
            ? lunara_render_review_visual_slot(
                $post_id,
                'hero_banner',
                array(
                    'context' => 'hero',
                    'loading' => 'eager',
                )
            )
            : '';
        $hero_image_mode  = class_exists( 'Lunara_Review_Image_Studio' )
            ? Lunara_Review_Image_Studio::get_mode( $post_id, 'hero_banner' )
            : '';
        if ( '' === trim( $hero_visual ) && 'off' !== $hero_image_mode && has_post_thumbnail( $post_id ) ) {
            $hero_attachment_id = get_post_thumbnail_id( $post_id );
            $hero_full_image    = $hero_attachment_id ? wp_get_attachment_image_src( $hero_attachment_id, 'full' ) : false;
            $is_poster_hero     = (
                is_array( $hero_full_image ) &&
                ! empty( $hero_full_image[1] ) &&
                ! empty( $hero_full_image[2] ) &&
                (int) $hero_full_image[2] > (int) $hero_full_image[1] * 1.2
            );
            $hero_profile = function_exists( 'lunara_get_review_image_profile' )
                ? lunara_get_review_image_profile( $is_poster_hero ? 'lunara-review-visual-image lunara-review-visual--poster-hero' : 'lunara-review-visual-image' )
                : ( $is_poster_hero ? array(
                    'size'   => 'lunara-poster-library',
                    'width'  => 1000,
                    'height' => 1500,
                    'sizes'  => '(max-width: 900px) min(78vw, 420px), 460px',
                ) : array(
                    'size'   => 'lunara-hero-spotlight',
                    'width'  => 960,
                    'height' => 540,
                    'sizes'  => '(max-width: 900px) 100vw, 960px',
                ) );
            $hero_source  = (string) get_the_post_thumbnail_url( $post_id, 'full' );
            $hero_image   = get_the_post_thumbnail(
                $post_id,
                'full',
                array(
                    'class'    => 'lunara-review-visual-image',
                    'loading'  => 'eager',
                    'decoding' => 'async',
                    'width'    => isset( $hero_profile['width'] ) ? absint( $hero_profile['width'] ) : 960,
                    'height'   => isset( $hero_profile['height'] ) ? absint( $hero_profile['height'] ) : 540,
                    'sizes'    => isset( $hero_profile['sizes'] ) ? (string) $hero_profile['sizes'] : '(max-width: 900px) 100vw, 960px',
                    'data-no-lazy'   => '1',
                    'data-skip-lazy' => '1',
                )
            );

            if ( function_exists( 'lunara_lock_review_image_markup' ) ) {
                $hero_image = lunara_lock_review_image_markup( $hero_image, $hero_source, $hero_profile );
            }

            $hero_visual = sprintf(
                '<figure class="lunara-review-visual lunara-review-visual--featured lunara-review-visual--hero%2$s"><div class="lunara-review-visual-frame">%1$s</div></figure>',
                $hero_image,
                $is_poster_hero ? ' lunara-review-visual--poster-hero' : ''
            );
        }
        $related_query    = function_exists( 'lunara_get_related_review_posts' ) ? lunara_get_related_review_posts( $post_id, absint( get_theme_mod( 'lunara_review_related_count', 4 ) ) ) : null;
        $archive_url      = '' !== $archive_url_meta ? $archive_url_meta : get_post_type_archive_link( 'review' );
        $archive_url      = is_string( $archive_url ) && '' !== $archive_url ? $archive_url : home_url( '/reviews/' );
        $director_url     = '';
        $tmdb_providers     = '';
        $tmdb_provider_text = wp_strip_all_tags( $tmdb_providers );
        $watch_url          = '';

        // PRESERVED FROM REGRESSED LIVE 20260510 — defensive filter so TMDB
        // outages don't render their error page inside the Where to Watch card.
        if (
            false !== stripos( $tmdb_provider_text, 'This site is temporarily unavailable' ) ||
            false !== stripos( $tmdb_provider_text, 'critical error' ) ||
            false !== stripos( $tmdb_provider_text, 'site owner has been notified' )
        ) {
            $tmdb_providers = '';
        }

        if ( '' !== trim( $tmdb_providers ) && preg_match( '~https://www\.themoviedb\.org/[^"\']+/watch\?locale=[A-Z]{2}~', $tmdb_providers, $watch_match ) ) {
            $watch_url = $watch_match[0];
        }

        $has_where = ( '' !== $where );

        if ( '' !== $director ) {
            $director_term = get_term_by( 'name', $director, 'lunara_director' );
            if ( $director_term instanceof WP_Term ) {
                $term_link = get_term_link( $director_term );
                if ( ! is_wp_error( $term_link ) && is_string( $term_link ) && '' !== $term_link ) {
                    $director_url = $term_link;
                }
            }
        }

        $detail_items = array_filter(
            array(
                'Year'      => $year,
                'Director'  => $director,
                'Runtime'   => $runtime,
                'Studio'    => $studio,
                'Published' => get_the_date( 'F j, Y', $post_id ),
            ),
            static function( $value ) {
                return '' !== trim( (string) $value );
            }
        );
        $show_where_card = $has_where && ! $hide_where_card && $show_where_default;
        $show_detail_card = ! empty( $detail_items ) && ! $hide_detail_card && $show_details_default;
        $show_ledger_card = $oscar_named > 0;
        $display_label    = '' !== $review_label ? $review_label : $default_label;
        // Direction D (3.2.118): the headline reads "Film – The take". The film
        // name carries the display face and the take sits beneath it; the
        // separator stays in the heading for assistive technology, so the h1
        // text is unchanged.
        $title_html  = get_the_title( $post_id );
        $title_parts = function_exists( 'lunara_split_review_headline' ) ? lunara_split_review_headline( $title_html ) : array( html_entity_decode( $title_html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
        // Artwork follows the title group. Landscape stills use the wider hero
        // frame; posters keep their place inside the reading column.
        $has_landscape_hero = '' !== trim( $hero_visual ) && false === strpos( $hero_visual, 'lunara-review-visual--poster-hero' );
        $still_caption = implode(
            '. ',
            array_filter(
                array(
                    trim( wp_strip_all_tags( $title_parts[0] ) ) . ( '' !== $year ? ', ' . $year : '' ),
                    $studio,
                ),
                'strlen'
            )
        );
        if ( $is_full_spoiler && '' === $review_label ) {
            $display_label = __( 'Full Spoiler Review', 'lunara-film' );
        }
        ?>
        <div id="primary" class="site-main lunara-archive-page lunara-review-single-page<?php echo $is_full_spoiler ? ' lunara-review-single-page--full-spoiler' : ''; ?>">
            <article <?php post_class( 'lunara-journal-single lunara-review-single' . ( $is_full_spoiler ? ' lunara-review-single--full-spoiler' : '' ) ); ?>>
                <section class="lunara-review-single-hero" data-lunara-site-studio-section="hero">
                    <div class="lunara-review-single-hero-inner">
                        <h1 class="lunara-review-single-title"><?php
                        // No whitespace inside the heading: its text is exactly the title.
                        if ( 3 === count( $title_parts ) ) {
                            echo '<span class="lunara-review-single-title-film">' . esc_html( $title_parts[0] ) . '</span><span class="lunara-screen-reader-text">' . esc_html( $title_parts[1] ) . '</span><span class="lunara-review-single-title-take">' . esc_html( $title_parts[2] ) . '</span>';
                        } else {
                            echo '<span class="lunara-review-single-title-film">' . esc_html( $title_parts[0] ) . '</span>';
                        }
                        ?></h1>
                        <p class="lunara-archive-hero-kicker"><?php echo esc_html( $display_label ); ?></p>

                        <?php if ( '' !== trim( $excerpt ) ) : ?>
                            <p class="lunara-review-single-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                        <?php endif; ?>

                        <div class="lunara-review-single-meta">
                            <?php // The credits have two parts: the film, and who wrote about it. ?>
                            <span class="lunara-review-single-credits">
                            <?php if ( '' !== $review_meta_line ) : ?>
                                <span class="lunara-review-single-credits-part">
                                <?php
                                // The director's name is the review's one route to the director archive.
                                $review_meta_year = $year;
                                ?>
                                <?php if ( '' !== $director ) : ?>
                                    <span class="lunara-review-single-credit"><?php esc_html_e( 'Directed by', 'lunara-film' ); ?>&nbsp;<?php if ( '' !== $director_url ) : ?><a class="lunara-review-single-director-link" href="<?php echo esc_url( $director_url ); ?>"><?php echo esc_html( $director ); ?></a><?php else : ?><?php echo esc_html( $director ); ?><?php endif; ?></span>
                                    <?php if ( '' !== $review_meta_year ) : ?>
                                        <span><?php echo esc_html( $review_meta_year ); ?></span>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span><?php echo esc_html( $review_meta_line ); ?></span>
                                <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <span class="lunara-review-single-credits-part">
                            <?php
                            $review_author_id   = (int) get_post_field( 'post_author', $post_id );
                            $review_author_name = $review_author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $review_author_id ) ) : '';
                            $review_author_url  = ( $review_author_id > 0 && function_exists( 'get_author_posts_url' ) ) ? (string) get_author_posts_url( $review_author_id ) : '';
                            if ( '' !== $review_author_name ) :
                                ?>
                                <span class="lunara-review-single-byline"><?php esc_html_e( 'By', 'lunara-film' ); ?>&nbsp;<?php if ( '' !== $review_author_url ) : ?><a class="lunara-review-single-author-link" href="<?php echo esc_url( $review_author_url ); ?>"><?php echo esc_html( $review_author_name ); ?></a><?php else : ?><?php echo esc_html( $review_author_name ); ?><?php endif; ?></span>
                            <?php endif; ?>
                            <span><?php echo esc_html( get_the_date( 'F j, Y', $post_id ) ); ?></span>
                            </span>
                            </span>
                            <?php if ( '' !== $score ) : ?>
                                <span class="lunara-review-single-score-wrap"><?php echo wp_kses_post( lunara_render_stars( $score ) ); ?> <a class="lunara-review-single-rubric-link" href="<?php echo esc_url( home_url( '/editorial-policy/#scoring' ) ); ?>"><?php esc_html_e( 'Scoring scale', 'lunara-film' ); ?></a></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <?php if ( $has_landscape_hero ) : ?>
                <section class="lunara-review-single-still">
                    <div class="lunara-review-single-cinematic-hero">
                        <?php echo $hero_visual; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                    <?php if ( '' !== $still_caption ) : ?>
                        <p class="lunara-review-single-still-caption"><?php echo esc_html( $still_caption ); ?></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <section class="lunara-review-single-body" data-lunara-site-studio-section="criticism">
                    <div class="lunara-review-single-body-grid">
                        <div class="lunara-review-single-content">
                            <?php if ( '' !== trim( $hero_visual ) && ! $has_landscape_hero ) : ?>
                                <div class="lunara-review-single-cinematic-hero">
                                    <?php echo $hero_visual; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </div>
                            <?php endif; ?>
                            <?php
                            $screening_note = trim( (string) get_post_meta( $post_id, '_lunara_screening_note', true ) );
                            if ( '' !== $screening_note ) :
                                ?>
                                <p class="lunara-review-single-disclosure"><?php echo esc_html( $screening_note ); ?></p>
                            <?php endif; ?>
                            <?php
                            if ( function_exists( 'lunara_render_full_spoiler_review_warning' ) ) {
                                echo lunara_render_full_spoiler_review_warning( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }

                            if ( $is_full_spoiler ) :
                                ?>
                                <div
                                    id="lunara-spoiler-protected-<?php echo esc_attr( $post_id ); ?>"
                                    class="lunara-spoiler-protected-content lunara-spoiler-protected-content--body"
                                    data-lunara-spoiler-protected
                                    data-lunara-spoiler-post="<?php echo esc_attr( $post_id ); ?>"
                                >
                                <?php
                            endif;

                            $review_raw_content = get_the_content();

                            if (
                                function_exists( 'lunara_render_trailer_module' ) &&
                                function_exists( 'lunara_get_trailer_placement' ) &&
                                'after_hero' === lunara_get_trailer_placement( $post_id ) &&
                                ! has_shortcode( $review_raw_content, 'lunara_trailer' )
                            ) {
                                echo lunara_render_trailer_module( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }

                            $review_content_html = apply_filters( 'the_content', $review_raw_content );
                            if ( function_exists( 'lunara_insert_trailer_into_content_html' ) && ! has_shortcode( $review_raw_content, 'lunara_trailer' ) ) {
                                $review_content_html = lunara_insert_trailer_into_content_html( $review_content_html, $post_id );
                            }
                            echo $review_content_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            if ( function_exists( 'lunara_render_spoiler_review_bridge' ) ) {
                                echo lunara_render_spoiler_review_bridge( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }

                            if ( $is_full_spoiler ) :
                                ?>
                                </div>
                                <?php
                            endif;
                            ?>
                        </div>

                        <?php
                        // Where to Watch and Review Details are hidden on single reviews by
                        // lunara-review-single.css, so only the Ledger and Dossier cards can
                        // show. Without either, the rail would be an empty box in the grid.
                        if ( $show_ledger_card || $dossier_movie_id > 0 ) :
                        ?>
                        <aside class="lunara-review-single-rail" aria-label="<?php esc_attr_e( 'Review details', 'lunara-film' ); ?>">
                            <div class="lunara-review-single-rail-sticky<?php echo $show_ledger_card && $dossier_movie_id > 0 ? ' has-two-records' : ''; ?>">
                                <?php if ( $show_ledger_card ) : ?>
                                    <div class="lunara-journal-rail-card lunara-review-single-ledger-card">
                                        <p class="lunara-home-section-kicker"><?php esc_html_e( 'Oscar Ledger', 'lunara-film' ); ?></p>
                                        <a class="lunara-review-dossier-link" href="<?php echo esc_url( home_url( '/oscars/title/' . $review_tt . '/' ) ); ?>">
                                            <span class="lunara-review-dossier-copy">
                                                <strong>
                                                    <?php
                                                    /* translators: %s: number of nominations. */
                                                    echo esc_html( sprintf( _n( '%s nomination', '%s nominations', $oscar_named, 'lunara-film' ), number_format_i18n( $oscar_named ) ) . ', ' );
                                                    /* translators: %s: number of Oscars. */
                                                    echo esc_html( $oscar_won ? sprintf( _n( '%s Oscar', '%s Oscars', $oscar_won, 'lunara-film' ), number_format_i18n( $oscar_won ) ) : __( 'no Oscar', 'lunara-film' ) );
                                                    ?>
                                                </strong>
                                                <span><?php esc_html_e( 'The races, and who won them', 'lunara-film' ); ?> &rarr;</span>
                                            </span>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <?php if ( $dossier_movie_id > 0 ) : ?>
                                    <div class="lunara-journal-rail-card lunara-review-single-dossier-card">
                                        <p class="lunara-home-section-kicker"><?php esc_html_e( 'Film Dossier', 'lunara-film' ); ?></p>
                                        <a class="lunara-review-dossier-link" href="<?php echo esc_url( get_permalink( $dossier_movie_id ) ); ?>">
                                            <?php if ( has_post_thumbnail( $dossier_movie_id ) ) : ?>
                                                <span class="lunara-review-dossier-poster">
                                                    <?php
                                                    echo get_the_post_thumbnail(
                                                        $dossier_movie_id,
                                                        'thumbnail',
                                                        array(
                                                            'loading'  => 'lazy',
                                                            'decoding' => 'async',
                                                            'alt'      => '',
                                                        )
                                                    );
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="lunara-review-dossier-copy">
                                                <strong>
                                                    <?php
                                                    echo esc_html( get_the_title( $dossier_movie_id ) );
                                                    $dossier_year = trim( (string) get_post_meta( $dossier_movie_id, 'release_year', true ) );
                                                    if ( '' !== $dossier_year ) {
                                                        echo ' <em>(' . esc_html( $dossier_year ) . ')</em>';
                                                    }
                                                    ?>
                                                </strong>
                                                <span><?php esc_html_e( 'Awards record, cast, and the wider graph', 'lunara-film' ); ?> &rarr;</span>
                                            </span>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <?php if ( $show_where_card ) : ?>
                                    <div class="lunara-journal-rail-card lunara-review-single-where-card">
                                        <p class="lunara-home-section-kicker"><?php echo esc_html( get_theme_mod( 'lunara_review_where_kicker', __( 'Where to Watch', 'lunara-film' ) ) ); ?></p>
                                        <?php if ( '' !== $where ) : ?>
                                            <div class="lunara-review-single-where-value">
                                                <?php echo wp_kses_post( lunara_render_review_where_links( $where, get_the_title( $post_id ), $watch_url ) ); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ( $show_detail_card ) : ?>
                                    <div class="lunara-journal-rail-card lunara-review-single-details">
                                        <p class="lunara-home-section-kicker"><?php echo esc_html( get_theme_mod( 'lunara_review_details_kicker', __( 'Review Details', 'lunara-film' ) ) ); ?></p>
                                        <ul class="lunara-review-single-detail-list">
                                            <?php foreach ( $detail_items as $label => $value ) : ?>
                                                <li>
                                                    <strong><?php echo esc_html( $label ); ?></strong>
                                                    <span><?php echo esc_html( $value ); ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </aside>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ( '' !== $debrief_stage ) : ?>
                <section class="lunara-debrief-stage-section lunara-review-part-debrief<?php echo $is_full_spoiler ? ' lunara-spoiler-protected-content lunara-spoiler-protected-content--module' : ''; ?>" aria-label="<?php esc_attr_e( 'Lunara Film Debrief', 'lunara-film' ); ?>" data-lunara-site-studio-section="debrief"<?php echo $is_full_spoiler ? ' data-lunara-spoiler-protected data-lunara-spoiler-post="' . esc_attr( $post_id ) . '"' : ''; ?>>
                    <?php echo $debrief_stage; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <div class="lunara-debrief-stage-after">
                        <?php echo lunara_render_connect_films_ends( $post_id ) . lunara_render_draw_line_door( $post_id ) . lunara_debrief_stage_end( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                </section>
                <?php elseif ( ! empty( $debrief_render['has_content'] ) ) : ?>
                <?php
                // 3.2.148: the Debrief sits on a band of the review's own
                // imagery: the hero still, or the reviewed poster when there
                // is no still. Without either the band stays flat.
                $debrief_backdrop = '';
                $debrief_hero     = function_exists( 'lunara_get_review_visual_slot_data' ) ? lunara_get_review_visual_slot_data( $post_id, 'hero_banner' ) : array();
                if ( ! empty( $debrief_hero['url'] ) ) {
                    $debrief_backdrop = (string) $debrief_hero['url'];
                } elseif ( ! empty( $debrief_render['media_html'] ) && preg_match( '/\ssrc="([^"]+)"/i', (string) $debrief_render['media_html'], $debrief_poster_match ) ) {
                    $debrief_backdrop = html_entity_decode( (string) $debrief_poster_match[1], ENT_QUOTES, 'UTF-8' );
                }
                // 3.2.152: the band blurs its image by 20px, so a 320px source
                // is all it can show; the full still stays with the hero.
                if ( '' !== $debrief_backdrop && function_exists( 'lunara_image_blur_backdrop_url' ) ) {
                    $debrief_backdrop = lunara_image_blur_backdrop_url( $debrief_backdrop );
                }
                ?>
                <section class="lunara-review-single-debrief-section lunara-review-part-debrief lunara-review-single-debrief-shell<?php echo '' !== $debrief_backdrop ? ' has-backdrop' : ''; ?><?php echo $is_full_spoiler ? ' lunara-spoiler-protected-content lunara-spoiler-protected-content--module' : ''; ?>" data-lunara-site-studio-section="debrief"<?php echo $is_full_spoiler ? ' data-lunara-spoiler-protected data-lunara-spoiler-post="' . esc_attr( $post_id ) . '"' : ''; ?>>
                    <?php if ( '' !== $debrief_backdrop ) : ?>
                        <img class="lunara-review-debrief-backdrop" src="<?php echo esc_url( $debrief_backdrop ); ?>" alt="" aria-hidden="true" loading="lazy" decoding="async" width="320" height="180">
                    <?php endif; ?>
                    <div class="lunara-review-single-debrief-wrap<?php echo ! empty( $debrief_render['media_html'] ) ? ' has-signature-media' : ''; ?>">
                        <?php if ( ! empty( $debrief_render['media_html'] ) ) : ?>
                            <?php echo $debrief_render['media_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php endif; ?>
                        <div class="lunara-review-single-debrief">
                            <?php echo $debrief_render['signature_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                    </div>
                    <?php if ( '' !== trim( $pairings_markup ) ) : ?>
                        <?php echo $pairings_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                    <?php echo lunara_render_connect_films_ends( $post_id ) . lunara_render_draw_line_door( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </section>
            <?php endif; ?>

                <?php
                if ( $related_query instanceof WP_Query ) {
                    $related_kicker = trim( (string) get_theme_mod( 'lunara_review_related_kicker', '' ) );
                    echo lunara_render_more_reviews( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        $related_query->posts,
                        $post_id,
                        array(
                            'title'   => get_theme_mod( 'lunara_review_related_title', __( 'More Lunara Film Criticism', 'lunara-film' ) ),
                            // The two old defaults say what the title says.
                            'kicker'  => in_array( $related_kicker, array( 'Further Reading', 'Continue Watching' ), true ) ? '' : $related_kicker,
                            'url'     => $archive_url,
                            'spoiler' => $is_full_spoiler,
                        )
                    );
                }
                ?>
            </article>
            <?php
            if ( function_exists( 'lunara_render_newsletter_signup' ) ) {
                echo lunara_render_newsletter_signup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            ?>
        </div>
        <?php
    endwhile;
endif;

get_footer();
