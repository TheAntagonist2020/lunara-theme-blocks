<?php
/**
 * Talent Page — single template for person entities (Phase 2B).
 */

if ( 'person' !== get_post_type() ) {
    $fallback = locate_template( array( 'singular.php', 'index.php' ), false, false );
    if ( $fallback ) {
        include $fallback;
        return;
    }
}

get_header();

while ( have_posts() ) :
    the_post();
    $person_id = get_the_ID();
    $awards    = function_exists( 'lunara_entity_person_awards' ) ? lunara_entity_person_awards( $person_id ) : array();
    $lanes     = function_exists( 'lunara_entity_filmography' ) ? lunara_entity_filmography( $person_id ) : array( 'directed' => array(), 'performed' => array() );
    $ledgerurl = function_exists( 'lunara_entity_ledger_url' ) ? lunara_entity_ledger_url( $person_id ) : '';
    $roles     = get_post_meta( $person_id, 'roles', true );
    $roles     = array_filter( array_map( 'strval', is_array( $roles ) ? $roles : (array) maybe_unserialize( $roles ) ) );
    $still     = lunara_entity_still( $person_id );
    $film      = $still || has_post_thumbnail() ? array() : lunara_entity_person_film( $person_id );
    $light     = $still ? '' : lunara_entity_light( (int) ( $film['attachment'] ?? get_post_thumbnail_id() ) );
    /* translators: %s: film title. */
    $hero_alt  = $film ? array( 'alt' => sprintf( __( 'Poster of %s', 'lunara-film' ), $film['film'] ) ) : array();
    ?>
    <div id="primary" class="site-main lunara-entity-page lunara-talent-page<?php echo $still ? ' has-still' : ( '' !== $light ? ' has-light' : '' ); ?>">
        <header class="lunara-entity-hero">
            <?php echo $still ? lunara_entity_still_frame( $still ) : $light; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <div class="lunara-entity-hero-inner">
                <?php if ( $film || has_post_thumbnail() ) : ?>
                    <div class="lunara-entity-hero-poster<?php echo $film ? '' : ' is-portrait'; ?>"><?php echo lunara_entity_poster_img( $person_id, 'large', array( 'loading' => 'eager', 'fetchpriority' => $still ? 'auto' : 'high' ) + $hero_alt, $still ? 'entity-beside' : 'entity-hero', array( 160, 220, 250, 320, 440, 500, 640 ), 250, $film['attachment'] ?? 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                <?php endif; ?>
                <div class="lunara-entity-hero-copy">
                    <h1 class="lunara-entity-title"><?php the_title(); ?></h1>
                    <p class="lunara-home-section-kicker"><?php esc_html_e( 'Talent File', 'lunara-film' ); ?></p>
                    <?php if ( ! empty( $roles ) ) : ?>
                        <p class="lunara-entity-meta"><span><?php echo esc_html( implode( ' · ', array_map( 'ucfirst', $roles ) ) ); ?></span></p>
                    <?php endif; ?>
                    <?php if ( $film ) : ?>
                        <?php /* translators: %s: film title. */ ?>
                        <p class="lunara-entity-meta"><span><?php echo esc_html( sprintf( __( 'On the poster: %s', 'lunara-film' ), $film['film'] ) ); ?></span></p>
                    <?php endif; ?>
                    <?php if ( ! empty( $still['film'] ) ) : ?>
                        <?php /* translators: %s: film title. */ ?>
                        <p class="lunara-entity-meta"><span><?php echo esc_html( sprintf( __( 'The still: %s', 'lunara-film' ), $still['film'] ) ); ?></span></p>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="lunara-entity-body">
            <?php
            if ( '' !== trim( (string) get_the_content() ) ) {
                echo '<div class="lunara-entity-notes">';
                the_content();
                echo '</div>';
            }

            if ( function_exists( 'lunara_entity_render_award_history' ) ) {
                echo lunara_entity_render_award_history( $awards, 'person' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }

            foreach ( array(
                'directed'  => __( 'Directed', 'lunara-film' ),
                'performed' => __( 'Performances', 'lunara-film' ),
            ) as $lane => $label ) :
                if ( empty( $lanes[ $lane ] ) ) {
                    continue;
                }
                ?>
                <section class="lunara-entity-section" aria-label="<?php echo esc_attr( $label ); ?>">
                    <p class="lunara-home-section-kicker"><?php echo esc_html( $label ); ?></p>
                    <?php echo lunara_entity_render_grid( $lanes[ $lane ], 'lunara_entity_render_film_card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </section>
            <?php endforeach; ?>

            <?php if ( '' !== $ledgerurl && ! empty( $awards ) ) : ?>
                <p class="lunara-entity-ledger-link"><a href="<?php echo esc_url( $ledgerurl ); ?>"><?php esc_html_e( 'Open the full record in the Oscars Ledger', 'lunara-film' ); ?> <span aria-hidden="true">&rarr;</span></a></p>
            <?php endif; ?>
        </div>
    </div>
    <?php
endwhile;

get_footer();
