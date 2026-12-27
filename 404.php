<?php
/**
 * 404 template.
 *
 * @package Lunara_Film
 */

get_header();

if ( ! function_exists( 'lunara_404_select_theme_value' ) ) {
    function lunara_404_select_theme_value( $key, $default, $allowed ) {
        $preview_values = function_exists( 'lunara_get_utility_search_preview_preset_values' ) ? lunara_get_utility_search_preview_preset_values() : array();

        if ( isset( $preview_values[ $key ] ) ) {
            $preview_value = sanitize_key( (string) $preview_values[ $key ] );
            if ( in_array( $preview_value, $allowed, true ) ) {
                return $preview_value;
            }
        }

        $value = sanitize_key( (string) get_theme_mod( $key, $default ) );

        return in_array( $value, $allowed, true ) ? $value : $default;
    }
}

if ( ! function_exists( 'lunara_404_order_reentry_actions' ) ) {
    function lunara_404_order_reentry_actions( $actions, $primary ) {
        if ( empty( $actions ) || ! is_array( $actions ) ) {
            return array();
        }

        $indexed = array();
        foreach ( $actions as $index => $action ) {
            $indexed[] = array(
                'action' => $action,
                'index'  => $index,
            );
        }

        usort(
            $indexed,
            static function ( $left, $right ) use ( $primary ) {
                $left_key  = isset( $left['action']['key'] ) ? (string) $left['action']['key'] : '';
                $right_key = isset( $right['action']['key'] ) ? (string) $right['action']['key'] : '';
                $left_rank = $left_key === $primary ? 0 : 1;
                $right_rank = $right_key === $primary ? 0 : 1;

                if ( $left_rank === $right_rank ) {
                    return $left['index'] <=> $right['index'];
                }

                return $left_rank <=> $right_rank;
            }
        );

        return array_values(
            array_map(
                static function ( $item ) {
                    return $item['action'];
                },
                $indexed
            )
        );
    }
}

$reentry_primary = lunara_404_select_theme_value( 'lunara_utility_reentry_primary', 'home', array( 'home', 'reviews', 'journal', 'oscars', 'search' ) );
$reentry_actions = lunara_404_order_reentry_actions(
    array(
        array(
            'key'   => 'home',
            'label' => __( 'Go Home', 'lunara-film' ),
            'url'   => home_url( '/' ),
        ),
        array(
            'key'   => 'reviews',
            'label' => __( 'Open Reviews', 'lunara-film' ),
            'url'   => get_post_type_archive_link( 'review' ) ?: home_url( '/reviews/' ),
        ),
        array(
            'key'   => 'journal',
            'label' => __( 'Open Journal', 'lunara-film' ),
            'url'   => get_post_type_archive_link( 'journal' ) ?: home_url( '/journal/' ),
        ),
        array(
            'key'   => 'oscars',
            'label' => __( 'Open The Ledger', 'lunara-film' ),
            'url'   => home_url( '/oscars/' ),
        ),
        array(
            'key'   => 'search',
            'label' => __( 'Search', 'lunara-film' ),
            'url'   => function_exists( 'lunara_search_command_url' ) ? lunara_search_command_url() : home_url( '/?s=' ),
        ),
    ),
    $reentry_primary
);

// 5.18.0: a film about somebody who is lost, another one each day. Each still was chosen by eye.
$lost_films = array(
    'tt0120382', // The Truman Show
    'tt0454876', // Life of Pi
    'tt1454468', // Gravity
    'tt0032138', // The Wizard of Oz
    'tt3659388', // The Martian
    'tt0816692', // Interstellar
    'tt9770150', // Nomadland
);
$lost_film  = $lost_films[ (int) gmdate( 'z' ) % count( $lost_films ) ];
$lost_still = function_exists( 'lunara_film_still' ) ? lunara_film_still( $lost_film ) : array();

// Up to 3 notes of the editor (Site Studio). Without words there is no list.
$lost_notes = array();
foreach ( array( 'reset', 'fastest', 'hubs' ) as $note ) {
    $lost_notes[] = array( trim( (string) get_theme_mod( 'lunara_404_' . $note . '_label', '' ) ), trim( (string) get_theme_mod( 'lunara_404_' . $note . '_desc', '' ) ) );
}
$lost_notes = array_filter( $lost_notes, 'array_filter' );
?>
<div id="primary" class="site-main lunara-404-page lunara-404-page--primary-<?php echo esc_attr( $reentry_primary ); ?><?php echo $lost_still ? ' has-still' : ''; ?>">
    <section data-lunara-site-studio-section="search-command">
        <div class="lunara-entity-hero">
            <?php echo $lost_still ? lunara_entity_still_frame( $lost_still ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>
            <div class="lunara-entity-hero-inner">
                <div class="lunara-entity-hero-copy">
                    <h1 class="lunara-archive-hero-title"><?php echo esc_html( get_theme_mod( 'lunara_404_title', __( 'This page is not on the record.', 'lunara-film' ) ) ); ?></h1>
                    <?php $context_label = trim( (string) get_theme_mod( 'lunara_404_kicker', '' ) ); if ( '' !== $context_label && 'Lost Signal' !== $context_label ) : ?><p class="lunara-archive-hero-context"><?php echo esc_html( $context_label ); ?></p><?php endif; ?>
                    <p class="lunara-archive-hero-copy"><?php echo esc_html( get_theme_mod( 'lunara_404_explanation', __( 'Wrong turn. It happens in the best films.', 'lunara-film' ) ) ); ?></p>
                    <?php if ( $lost_still ) : ?>
                        <?php /* translators: %s: film title. */ ?>
                        <p class="lunara-404-film"><a href="<?php echo esc_url( home_url( '/oscars/title/' . $lost_film . '/' ) ); ?>"><?php echo esc_html( sprintf( __( 'The still: %s', 'lunara-film' ), $lost_still['film'] ) ); ?></a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if ( $lost_notes ) : ?>
        <aside class="lunara-editorial-archive-debrief" aria-label="<?php esc_attr_e( 'Recovery options', 'lunara-film' ); ?>">
            <ul class="lunara-editorial-archive-debrief-list">
                <?php foreach ( $lost_notes as $note ) : ?>
                <li>
                    <?php echo '' !== $note[0] ? '<strong>' . esc_html( $note[0] ) . '</strong>' : ''; ?>
                    <?php echo '' !== $note[1] ? '<span>' . esc_html( $note[1] ) . '</span>' : ''; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </aside>
        <?php endif; ?>
    </section>

    <?php echo function_exists( 'lunara_render_pillar_desk' ) ? lunara_render_pillar_desk( '', 'lost-way-on' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built. ?>

    <section class="lunara-home-section lunara-404-shell" data-lunara-site-studio-section="recovery">
        <div class="lunara-404-panel">
            <div class="lunara-home-section-head">
                <div>
                    <h2 class="lunara-section-title"><?php echo esc_html( get_theme_mod( 'lunara_404_reentry_title', __( 'Where to next?', 'lunara-film' ) ) ); ?></h2>
                </div>
            </div>

            <div class="lunara-404-actions">
                <?php foreach ( $reentry_actions as $action ) : ?>
                    <?php
                    $is_primary = isset( $action['key'] ) && $reentry_primary === $action['key'];
                    $classes    = 'lunara-btn lunara-404-action lunara-404-action--' . sanitize_html_class( $action['key'] ?? 'route' );
                    $classes   .= $is_primary ? ' lunara-btn-primary lunara-404-action--primary' : ' lunara-btn-secondary';
                    ?>
                    <a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a>
                <?php endforeach; ?>
            </div>

            <form role="search" method="get" class="lunara-search-form lunara-search-form-shell" action="<?php echo esc_url( function_exists( 'lunara_search_command_url' ) ? lunara_search_command_url() : home_url( '/' ) ); ?>">
                <label class="screen-reader-text" for="lunara-404-search-input"><?php esc_html_e( 'Search for:', 'lunara-film' ); ?></label>
                <input id="lunara-404-search-input" type="search" class="lunara-search-input" placeholder="<?php esc_attr_e( 'Search Lunara Film', 'lunara-film' ); ?>" value="" name="<?php echo esc_attr( function_exists( 'lunara_search_command_url' ) ? 'q' : 's' ); ?>" />
                <button type="submit" class="lunara-btn lunara-btn-primary"><?php esc_html_e( 'Search', 'lunara-film' ); ?></button>
            </form>
        </div>
    </section>
</div>
<?php
get_footer();
