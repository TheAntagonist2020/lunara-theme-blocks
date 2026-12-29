<?php
/**
 * Entity Surfaces — Phase 2B of the Lunara knowledge graph.
 *
 * The public faces of the movie / person entities built by the Entity
 * Graph Builder: data helpers, card renderers, archive query shaping, and
 * the Movie / Person JSON-LD emitters. The templates themselves live at
 * single-movie.php, single-person.php, archive-movie.php, archive-person.php.
 *
 * Query discipline: the Oscars Ledger answers the award record of a page, one
 * query finds the pages it links to, relationship lookups use the standard
 * serialized-ID LIKE pattern, imagery is local-only.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ---------------------------------------------------------------------------
 * Data helpers
 * ------------------------------------------------------------------------ */

/**
 * The Oscar record of a film or a person, oldest ceremony first.
 *
 * The Oscars Ledger answers by the IMDb number of the post, so this page and
 * the Oscars page of the same film or person tell the same record. The
 * ledger_entry posts are a copy from the last import: they know no later
 * correction and only the first nominee of an award, so no page reads them.
 *
 * @param int    $post_id Film or talent record.
 * @param string $entity  What the plugin calls it: 'title' or 'name'.
 * @return array<int,array{category:string,ceremony:int,year:string,won:bool,official:bool,links:string[]}>
 *         `links`: the IMDb numbers of the nominees of a film, or of the films of a person.
 */
function lunara_entity_oscar_record( $post_id, $entity ) {
    $reader = function_exists( 'lunara_oscars_reader' ) ? lunara_oscars_reader() : null;
    if ( ! $reader || ! method_exists( $reader, 'get_entity_rows' ) ) {
        return array();
    }
    $id     = strtolower( trim( (string) get_post_meta( $post_id, '_lunara_entity_id', true ) ) );
    $names  = is_callable( array( 'AAT_Read_API', 'category_name' ) );
    $counts = is_callable( array( 'AAT_Read_API', 'is_nomination' ) );
    $record = array();
    foreach ( (array) $reader->get_entity_rows( $entity, $id ) as $row ) {
        $ceremony = (int) ( $row['ceremony'] ?? 0 );
        $category = (string) ( $row['canonical_category'] ?? '' );
        preg_match_all( 'title' === $entity ? '/\bnm\d+/' : '/\btt\d+/', strtolower( (string) ( $row[ 'title' === $entity ? 'nominee_ids' : 'film_id' ] ?? '' ) ), $links );
        $record[] = array(
            'category' => $names ? AAT_Read_API::category_name( $category, $ceremony ) : $category,
            'ceremony' => $ceremony,
            'year'     => (string) ( $row['year'] ?? '' ),
            'won'      => ! empty( $row['winner'] ),
            'official' => ! $counts || AAT_Read_API::is_nomination( $row ),
            'links'    => array_values( array_unique( $links[0] ) ),
        );
    }
    usort(
        $record,
        static function ( $a, $b ) {
            return array( $a['ceremony'], $a['won'], $a['category'] ) <=> array( $b['ceremony'], $b['won'], $b['category'] );
        }
    );
    return $record;
}

/**
 * All awards of a film, oldest ceremony first.
 */
function lunara_entity_movie_awards( $movie_id ) {
    return lunara_entity_oscar_record( $movie_id, 'title' );
}

/**
 * All awards of a person, oldest first.
 */
function lunara_entity_person_awards( $person_id ) {
    return lunara_entity_oscar_record( $person_id, 'name' );
}

/**
 * The published film or talent records with these IMDb numbers, in one query.
 *
 * @param string[] $ids       IMDb numbers.
 * @param string   $post_type 'movie' or 'person'.
 * @return array<string,int> IMDb number => post ID.
 */
function lunara_entity_posts_by_ledger_id( $ids, $post_type ) {
    global $wpdb;
    $ids = array_values( array_unique( (array) $ids ) );
    if ( empty( $ids ) ) {
        return array();
    }
    $found = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT pm.meta_value AS ledger_id, p.ID AS post_id
             FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = '_lunara_entity_id' AND pm.meta_value IN (" . implode( ',', array_fill( 0, count( $ids ), '%s' ) ) . ")
               AND p.post_type = %s AND p.post_status = 'publish'
             ORDER BY p.ID DESC",
            array_merge( $ids, array( $post_type ) )
        ),
        ARRAY_A
    );
    $posts = array_map( 'intval', array_column( (array) $found, 'post_id', 'ledger_id' ) );
    if ( $posts && function_exists( '_prime_post_caches' ) ) {
        _prime_post_caches( array_values( $posts ), false, false );
    }
    return $posts;
}

/**
 * Wins / nominations tally out of an Oscar record. A name that was never an
 * official nominee stands in the record, and no number holds it.
 */
function lunara_entity_award_tally( $rows ) {
    $rows = array_filter(
        (array) $rows,
        static function ( $row ) {
            return $row['official'] ?? true;
        }
    );
    return array(
        'wins'        => count( array_filter( array_column( $rows, 'won' ) ) ),
        'nominations' => count( $rows ),
    );
}

/**
 * The Lunara review covering this movie, matched through the IMDb bridge id.
 */
function lunara_entity_review_for_movie( $movie_id ) {
    $tt = strtolower( trim( (string) get_post_meta( $movie_id, 'imdb_title_id', true ) ) );
    if ( '' === $tt ) {
        $tt = strtolower( trim( (string) get_post_meta( $movie_id, '_lunara_entity_id', true ) ) );
    }
    if ( ! preg_match( '/^tt\d{6,9}$/', $tt ) ) {
        return null;
    }
    global $wpdb;
    $review_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_lunara_imdb_title_id'
             WHERE p.post_type = 'review' AND p.post_status = 'publish' AND pm.meta_value LIKE %s
             ORDER BY p.post_date DESC LIMIT 1",
            '%' . $wpdb->esc_like( $tt ) . '%'
        )
    );
    return $review_id ? (int) $review_id : null;
}

/**
 * The movie entity covering this review — the reverse of
 * lunara_entity_review_for_movie, matched through the same IMDb bridge id.
 * Per-request cached: the single-review rail and JSON-LD both ask.
 */
function lunara_entity_movie_for_review( $review_id ) {
    static $cache = array();

    $review_id = (int) $review_id;
    if ( $review_id <= 0 ) {
        return 0;
    }
    if ( isset( $cache[ $review_id ] ) ) {
        return $cache[ $review_id ];
    }

    $cache[ $review_id ] = 0;

    if ( ! post_type_exists( 'movie' ) || ! function_exists( 'lunara_get_review_imdb_title_id' ) ) {
        return 0;
    }

    $tt = lunara_get_review_imdb_title_id( $review_id );
    if ( '' === $tt ) {
        return 0;
    }

    $movie_ids = get_posts(
        array(
            'post_type'      => 'movie',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_key'       => 'imdb_title_id',
            'meta_value'     => $tt,
        )
    );

    $cache[ $review_id ] = ! empty( $movie_ids ) ? (int) $movie_ids[0] : 0;
    return $cache[ $review_id ];
}

/**
 * Filmography lanes for a person from the relationship graph.
 * ACF relationship fields store serialized ID arrays — the LIKE '"id"'
 * pattern is the standard containment test.
 */
function lunara_entity_filmography( $person_id ) {
    $lanes = array( 'directed' => array(), 'performed' => array() );
    foreach ( array( 'directed' => 'directors', 'performed' => 'principal_cast' ) as $lane => $field ) {
        $lanes[ $lane ] = get_posts(
            array(
                'post_type'      => 'movie',
                'post_status'    => 'publish',
                'posts_per_page' => 60,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_key'       => 'release_year',
                'orderby'        => 'meta_value_num',
                'order'          => 'DESC',
                'meta_query'     => array(
                    array(
                        'key'     => $field,
                        'value'   => '"' . (int) $person_id . '"',
                        'compare' => 'LIKE',
                    ),
                ),
            )
        );
    }
    return $lanes;
}

/**
 * Shape stored "Where to Watch" rows into the three keys the dossier prints.
 *
 * @param mixed $stored Stored rows.
 * @return array<int,array{provider_name:string,access_type:string,url:string}>
 */
function lunara_entity_normalize_where_to_watch_rows( $stored ) {
    if ( ! is_array( $stored ) || empty( $stored ) ) {
        return array();
    }

    $keys = array( 'provider_name', 'access_type', 'url' );
    if ( array_intersect( $keys, array_keys( $stored ) ) ) {
        $stored = array( $stored ); // One row stored on its own.
    }

    $rows = array();
    foreach ( $stored as $item ) {
        if ( ! is_array( $item ) ) {
            continue;
        }

        $row = array();
        foreach ( $keys as $key ) {
            $row[ $key ] = isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ? (string) $item[ $key ] : '';
        }
        $rows[] = $row;
    }

    return $rows;
}

/**
 * "Where to Watch" rows for a film, read from post meta only.
 *
 * Lunara Core answers when its entity meta reader is loaded. Without it the
 * theme reads both stored shapes itself. A newer film holds one array in
 * where_to_watch. An older film holds a row count there, and one meta row per
 * value named where_to_watch_{i}_provider_name, _access_type and _url.
 *
 * @param int $movie_id Movie post ID.
 * @return array<int,array{provider_name:string,access_type:string,url:string}>
 */
function lunara_entity_where_to_watch_rows( $movie_id ) {
    $movie_id = absint( $movie_id );
    if ( ! $movie_id ) {
        return array();
    }

    if ( class_exists( 'Lunara_Entity_Meta' ) && is_callable( array( 'Lunara_Entity_Meta', 'get_rows' ) ) ) {
        return lunara_entity_normalize_where_to_watch_rows( Lunara_Entity_Meta::get_rows( $movie_id, 'where_to_watch' ) );
    }

    $stored = get_post_meta( $movie_id, 'where_to_watch', true );
    if ( is_array( $stored ) ) {
        return lunara_entity_normalize_where_to_watch_rows( $stored );
    }

    if ( ! is_scalar( $stored ) || 1 !== preg_match( '/^\d+$/', (string) $stored ) ) {
        return array();
    }

    // Older shape: the parent key holds the row count.
    $count = min( (int) $stored, 50 );
    $rows  = array();
    for ( $index = 0; $index < $count; $index++ ) {
        $row = array();
        foreach ( array( 'provider_name', 'access_type', 'url' ) as $key ) {
            $row[ $key ] = get_post_meta( $movie_id, 'where_to_watch_' . $index . '_' . $key, true );
        }
        $rows[] = $row;
    }

    return lunara_entity_normalize_where_to_watch_rows( $rows );
}

/**
 * Oscars Ledger deep link for an entity (the plugin's own routes).
 */
function lunara_entity_ledger_url( $post_id ) {
    $id = strtolower( trim( (string) get_post_meta( $post_id, '_lunara_entity_id', true ) ) );
    if ( preg_match( '/^tt\d+$/', $id ) ) {
        return home_url( '/oscars/title/' . $id . '/' );
    }
    if ( preg_match( '/^nm\d+$/', $id ) ) {
        return home_url( '/oscars/name/' . $id . '/' );
    }
    return '';
}

/* ---------------------------------------------------------------------------
 * Renderers
 * ------------------------------------------------------------------------ */

/**
 * Award history block: ledger pills grouped by ceremony, winners lit gold.
 */
function lunara_entity_render_award_history( $rows, $context = 'movie' ) {
    if ( empty( $rows ) ) {
        return '';
    }
    $tally = lunara_entity_award_tally( $rows );
    $pages = lunara_entity_posts_by_ledger_id( array_merge( array(), ...array_column( $rows, 'links' ) ), 'movie' === $context ? 'person' : 'movie' );
    ob_start();
    ?>
    <section class="lunara-entity-awards" aria-label="<?php esc_attr_e( 'Academy Award record', 'lunara-film' ); ?>">
        <div class="lunara-entity-awards-head">
            <p class="lunara-home-section-kicker"><?php esc_html_e( 'The Oscar Record', 'lunara-film' ); ?></p>
            <p class="lunara-entity-awards-tally">
                <span><?php echo esc_html( sprintf( _n( '%s nomination', '%s nominations', $tally['nominations'], 'lunara-film' ), number_format_i18n( $tally['nominations'] ) ) ); ?></span>
                <span aria-hidden="true">·</span>
                <span class="lunara-entity-tally-wins"><?php echo esc_html( sprintf( _n( '%s win', '%s wins', $tally['wins'], 'lunara-film' ), number_format_i18n( $tally['wins'] ) ) ); ?></span>
            </p>
        </div>
        <ul class="lunara-entity-award-list">
            <?php foreach ( $rows as $row ) :
                $won   = ! empty( $row['won'] );
                // The Academy's own year label, verbatim: a split season such
                // as 1932/33 is never flattened to its start year.
                $year  = trim( (string) ( $row['year'] ?? '' ) );
                $state = $won ? __( 'WINNER', 'lunara-film' ) : ( $row['official'] ?? true ? __( 'Nominee', 'lunara-film' ) : __( 'Not official', 'lunara-film' ) );
                $links = array_filter( array_map( static fn( $id ) => $pages[ $id ] ?? 0, $row['links'] ?? array() ) );
                ?>
                <li class="lunara-entity-award<?php echo $won ? ' is-win' : ''; ?>">
                    <span class="lunara-entity-award-year"><?php echo preg_match( '/^\d{4}(\/\d{2})?$/', $year ) ? esc_html( $year ) : '&mdash;'; ?></span>
                    <span class="lunara-entity-award-cat"><?php echo esc_html( (string) $row['category'] ); ?></span>
                    <?php foreach ( $links as $page ) : ?>
                        <a class="lunara-entity-award-link" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></a>
                    <?php endforeach; ?>
                    <span class="lunara-entity-award-state"><?php echo esc_html( $state ); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * 3.2.156: the poster or portrait of a film or talent record, sized to its
 * frame. The 2:3 frames (index cards, the dossier hero) get CDN crops at the
 * frame's 1x and 2x widths, capped by the attachment's measured size (the
 * CDN scales a `resize` up past the source), and the slot's measured sizes;
 * WordPress's default sizes ("100vw, 768px") made a phone fetch 683-768px
 * files for a 170px column. An eager hero keeps its sizes without "auto, ";
 * a lazy card keeps WordPress's "auto, " in front of them.
 *
 * @param int    $post_id  Film or talent record.
 * @param string $size     Registered size for the tag's width/height and fallback src.
 * @param array  $attrs    Attributes (loading, fetchpriority, class, ...).
 * @param string $slot     Slot in lunara_image_sizes_for().
 * @param int[]  $widths   Crop widths, 1x and 2x of the measured frame.
 * @param int    $fallback Crop width the src falls back to.
 * @return string
 */
function lunara_entity_poster_img( $post_id, $size, $attrs, $slot, $widths, $fallback, $attachment_id = 0 ) {
    $attachment_id = (int) ( $attachment_id ? $attachment_id : get_post_thumbnail_id( $post_id ) );
    if ( $attachment_id < 1 ) {
        return '';
    }
    $attrs = array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), (array) $attrs );
    $sizes = function_exists( 'lunara_image_sizes_for' ) ? (string) lunara_image_sizes_for( $slot ) : '';
    if ( '' !== $sizes ) {
        $attrs['sizes'] = $sizes;
    }
    $full   = (string) wp_get_attachment_image_url( $attachment_id, 'full' );
    $source = function_exists( 'lunara_oscars_attachment_size' ) ? lunara_oscars_attachment_size( $attachment_id ) : array();
    // Crops only for a measured upload: the CDN scales a crop up past an
    // unmeasured source, so that picture keeps WordPress's own candidates.
    if ( '' !== $full && '' !== $sizes && ! empty( $source ) && function_exists( 'lunara_image_cdn_crop_srcset' ) ) {
        $set = lunara_image_cdn_crop_srcset( $full, 2, 3, $widths, $fallback, $source );
        if ( '' !== $set['srcset'] ) {
            $attrs['srcset'] = $set['srcset'];
            $attrs['src']    = $set['src'];
        }
    }
    $html = (string) wp_get_attachment_image( $attachment_id, $size, false, $attrs );
    return 'eager' === $attrs['loading'] ? lunara_first_view_picture( $html ) : $html;
}

/**
 * 5.17.1: the wide picture at the top of a film page or a talent page. The Backdrop Image that an
 * editor uploaded comes first, then the scene that was chosen by eye for the film, then what an older
 * import left, then the still that the Oscars Ledger knows. An import leaves the author of its
 * uploads empty. A person stands beside a film that won for them, and the page names it.
 *
 * 5.20.4: for some films TMDB has nothing but the art of the poster, and somebody has said so in the
 * Oscars Ledger. Their page has no still: the poster stands there whole, in its own light.
 *
 * 5.20.5: for others it has only photos of the set. The one that was chosen by eye comes before an import, too.
 *
 * @param int $post_id Film or talent page.
 * @return array<string,mixed> As lunara_calls_art(), for a person with the title of the film under `film`. Empty without a still.
 */
function lunara_entity_still( $post_id ) {
    $id     = strtolower( trim( (string) get_post_meta( $post_id, '_lunara_entity_id', true ) ) );
    $upload = absint( get_post_meta( $post_id, 'backdrop_image', true ) );
    $still  = $upload && get_post_field( 'post_author', $upload ) ? lunara_calls_upload( $upload ) : lunara_film_scene( $id, true );
    if ( ! $still && is_callable( array( 'AAT_Film_Stills', 'none' ) ) && AAT_Film_Stills::none( $id ) ) {
        return array();
    }
    $still  = $still ? $still : lunara_calls_upload( $upload );
    $still  = $still ? $still : lunara_calls_art( trim( (string) get_post_meta( $post_id, 'tmdb_backdrop_url', true ) ) );
    if ( $still ) {
        return $still;
    }
    $still = lunara_film_still( $id );
    if ( 0 === strpos( $id, 'tt' ) ) {
        unset( $still['film'] ); // The page of a film says its title itself.
    }
    return $still;
}

/**
 * 5.20.0: the scene that somebody chose by eye for a film (data/film-stills.php of the Oscars Ledger 2.21.0).
 *
 * @param string $id    IMDb ID of a film.
 * @param bool   $photo 5.20.5: true for the page of the film itself. Where TMDB has no frame, a photo of the set counts there, too (Oscars Ledger 2.21.2).
 * @return array<string,mixed> As lunara_calls_art(). Empty when nobody chose one.
 */
function lunara_film_scene( $id, $photo = false ) {
    $scene = is_callable( array( 'AAT_Film_Stills', 'chosen' ) ) ? AAT_Film_Stills::chosen( $id, $photo ) : array();
    return $scene ? lunara_calls_art( $scene['url'], $scene['width'], $scene['height'] ) : array();
}

/**
 * 5.18.0: the wide still that the Oscars Ledger knows for an IMDb ID.
 *
 * @param string $id A film, or a person: then a film of theirs.
 * @return array<string,mixed> As lunara_calls_art(), with the title of the film under `film`. Empty without a still.
 */
function lunara_film_still( $id ) {
    $found = is_callable( array( 'AAT_Film_Stills', 'of' ) ) ? AAT_Film_Stills::of( $id ) : array();
    if ( ! $found ) {
        return array();
    }
    $still = $found['attachment'] ? lunara_calls_upload( $found['attachment'] ) : lunara_calls_art( $found['url'], $found['width'], $found['height'] );
    return $still ? $still + array( 'film' => (string) Academy_Awards_Table::get_instance()->lookup_title_label( $found['film'] ) ) : array();
}

/**
 * 5.18.0: a still on a card. The words of the card stand below it, so somebody who hears the page misses nothing.
 *
 * @param array<string,mixed> $still As lunara_film_still(). Its film stands on the picture.
 * @param string              $slot  Its place in lunara_image_sizes_for().
 * @return string Empty without a still.
 */
function lunara_card_still( $still, $slot ) {
    if ( ! $still ) {
        return '';
    }
    return '<span class="lunara-card-still' . ( empty( $still['whole'] ) ? '' : ' is-whole' ) . '" aria-hidden="true"><img alt="" loading="lazy"'
        . lunara_calls_image( $still, lunara_image_sizes_for( $slot ), array( 240, 360, 480, 640, 840, 1080, 1440 ) ) . '>'
        . ( empty( $still['film'] ) ? '' : '<span>' . esc_html( $still['film'] ) . '</span>' ) . '</span>';
}

/**
 * That picture in its frame, the first one that the page loads. The words beside it say what it is.
 *
 * @param array<string,mixed> $still lunara_entity_still().
 * @return string
 */
function lunara_entity_still_frame( $still ) {
    return $still ? '<div class="lunara-entity-still" aria-hidden="true"><img' . lunara_calls_image( $still, lunara_image_sizes_for( 'entity-still' ), array( 640, 960, 1280, 1600, 1920 ) ) . ' alt="" loading="eager" fetchpriority="high" /></div>' : '';
}

/**
 * 5.20.4: the light in which a page without a still stands: the picture beside its words once more, so
 * far out of focus that only the colors are left. The browser makes it soft, so a tiny copy is enough.
 *
 * @param int $picture The poster or the portrait that the page shows.
 * @return string Empty without a picture.
 */
function lunara_entity_light( $picture ) {
    $src = $picture ? lunara_image_cdn_crop_url( (string) wp_get_attachment_image_url( $picture, 'full' ), 80, 120 ) : '';
    return '' === $src ? '' : '<div class="lunara-entity-light" aria-hidden="true"><img src="' . esc_url( $src ) . '" width="80" height="120" alt="" loading="eager" decoding="async" /></div>';
}

/**
 * 5.15.0: the film poster that stands for a person without a portrait. The Oscars Ledger picks
 * it, a film that won for this person first. The card and the page name the film beside it, so
 * nobody takes it for a portrait.
 *
 * @param int $person_id Talent page.
 * @return array{attachment:int,film:string}|array{} The poster and the title of its film.
 */
function lunara_entity_person_film( $person_id ) {
    $id    = strtolower( trim( (string) get_post_meta( $person_id, '_lunara_entity_id', true ) ) );
    $media = '' !== $id && is_callable( array( 'AAT_Ledger_Media', 'stand_in' ) ) ? AAT_Ledger_Media::stand_in( $id ) : array();
    if ( empty( $media['attachment'] ) || empty( $media['film'] ) ) {
        return array();
    }
    return array(
        'attachment' => (int) $media['attachment'],
        'film'       => (string) Academy_Awards_Table::get_instance()->lookup_title_label( $media['film'] ),
    );
}

/**
 * 5.18.0: the portrait that stands for a film without a poster: somebody nominated for it. The
 * Oscars Ledger picks the person, and the page names them beside it.
 *
 * @param int $movie_id Film page.
 * @return array{attachment:int,person:string,url:string}|array{} The portrait, the name, and the Oscars page of that person.
 */
function lunara_entity_film_nominee( $movie_id ) {
    $id    = (string) get_post_meta( $movie_id, '_lunara_entity_id', true );
    $media = is_callable( array( 'AAT_Ledger_Media', 'nominee' ) ) ? AAT_Ledger_Media::nominee( trim( $id ) ) : array();
    if ( empty( $media['attachment'] ) ) {
        return array();
    }
    return array(
        'attachment' => (int) $media['attachment'],
        'person'     => (string) Academy_Awards_Table::get_instance()->get_entity_display_name( 'name', $media['person'] ),
        'url'        => home_url( '/oscars/name/' . $media['person'] . '/' ),
    );
}

/**
 * The card of a film or a person in a grid, or '' without a picture.
 *
 * @param int    $post_id Film or talent page.
 * @param string $kind    `film` or `person`.
 * @param string $meta    The line below the name.
 * @param array  $film    What lunara_entity_person_film() says, for a person without a portrait.
 * @param bool   $first   Whether the card is in the first view.
 * @return string
 */
function lunara_entity_render_card( $post_id, $kind, $meta, $film = array(), $first = false ) {
    $attrs = array( 'loading' => $first ? 'eager' : 'lazy' );
    if ( $film ) {
        /* translators: %s: film title. */
        $attrs['alt'] = sprintf( __( 'Poster of %s', 'lunara-film' ), $film['film'] );
    }
    $picture = lunara_entity_poster_img( $post_id, 'medium_large', $attrs, 'entity-card', array( 170, 200, 256, 340, 400, 512, 680 ), 340, $film['attachment'] ?? 0 );
    if ( '' === $picture ) {
        return '';
    }
    ob_start();
    ?>
    <article class="lunara-entity-card lunara-entity-card--<?php echo esc_attr( $kind ); ?>">
        <a class="lunara-entity-card-link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
            <div class="lunara-entity-card-poster<?php echo 'person' === $kind && ! $film ? ' is-portrait' : ''; ?>"><?php echo $picture; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            <h3 class="lunara-entity-card-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
            <?php if ( '' !== $meta ) : ?><p class="lunara-entity-card-meta"><?php echo esc_html( $meta ); ?></p><?php endif; ?>
        </a>
    </article>
    <?php
    return ob_get_clean();
}

/**
 * Poster card for archive grids and filmography lanes.
 */
function lunara_entity_render_film_card( $movie_id, $first = false ) {
    return lunara_entity_render_card( $movie_id, 'film', (string) get_post_meta( $movie_id, 'release_year', true ), array(), $first );
}

/**
 * Portrait card for the talent archive. Beside a film poster stands the title of that film.
 */
function lunara_entity_render_person_card( $person_id, $first = false ) {
    $film  = has_post_thumbnail( $person_id ) ? array() : lunara_entity_person_film( $person_id );
    $roles = get_post_meta( $person_id, 'roles', true );
    $roles = is_array( $roles ) ? $roles : ( is_string( $roles ) ? (array) maybe_unserialize( $roles ) : array() );
    $roles = array_map( 'ucfirst', array_filter( array_map( 'strval', $roles ) ) );
    return lunara_entity_render_card( $person_id, 'person', implode( ' · ', array_filter( array_merge( $roles, array( $film['film'] ?? '' ) ) ) ), $film, $first );
}

/**
 * A grid of films or people. One without any picture stands below the grid as a plain name,
 * because an empty frame looks like a picture that did not load. The grid of an archive opens the
 * page, so its first 4 pictures, 2 rows of a phone, do not wait until the browser knows their place (5.20.1).
 *
 * @param int[]    $ids   Film or talent pages.
 * @param callable $card  What draws one of them. It gets the page, and whether the card is in the first view.
 * @param string   $class More classes of the grid.
 * @return string
 */
function lunara_entity_render_grid( $ids, $card, $class = '' ) {
    if ( 'lunara_entity_render_person_card' === $card && is_callable( array( 'AAT_Ledger_Media', 'stand_ins' ) ) ) {
        // One question for the films of everybody who has no portrait.
        AAT_Ledger_Media::stand_ins( array_filter( array_map( static fn( $id ) => has_post_thumbnail( $id ) ? '' : (string) get_post_meta( $id, '_lunara_entity_id', true ), $ids ) ) );
    }
    $cards = $names = '';
    $first = false !== strpos( $class, 'is-archive' ) ? array_slice( $ids, 0, 4 ) : array();
    foreach ( $ids as $id ) {
        $html   = $card( $id, in_array( $id, $first, true ) );
        $cards .= $html;
        $names .= '' === $html ? '<li><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>' : '';
    }
    return ( '' === $cards ? '' : '<div class="' . esc_attr( trim( 'lunara-entity-grid ' . $class ) ) . '">' . $cards . '</div>' )
        . ( '' === $names ? '' : '<ul class="lunara-entity-names">' . $names . '</ul>' );
}

/* ---------------------------------------------------------------------------
 * Archive query shaping
 * ------------------------------------------------------------------------ */

function lunara_entity_shape_archive_queries( $query ) {
    if ( is_admin() || ! $query->is_main_query() ) {
        return;
    }
    if ( $query->is_post_type_archive( 'movie' ) ) {
        $query->set( 'posts_per_page', 24 );
        $query->set( 'posts_per_archive_page', 24 );
        $sort = isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'year';
        if ( 'az' === $sort ) {
            $query->set( 'orderby', 'title' );
            $query->set( 'order', 'ASC' );
        } else {
            $query->set( 'meta_key', 'release_year' );
            $query->set( 'orderby', 'meta_value_num' );
            $query->set( 'order', 'DESC' );
        }
    }
    if ( $query->is_post_type_archive( 'person' ) ) {
        $query->set( 'posts_per_page', 36 );
        $query->set( 'posts_per_archive_page', 36 );
        $query->set( 'orderby', 'title' );
        $query->set( 'order', 'ASC' );
        $role = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
        if ( in_array( $role, array( 'director', 'actor', 'writer', 'craft' ), true ) ) {
            $query->set(
                'meta_query',
                array(
                    array(
                        'key'     => 'roles',
                        'value'   => '"' . $role . '"',
                        'compare' => 'LIKE',
                    ),
                )
            );
        }
    }
}
// PHP_INT_MAX: live testing showed the ordering applied at priority 99 but
// posts_per_page still came back 10 — something in the stack (Jetpack's
// archive modules are the usual suspect) re-caps it after us. The entity
// indexes' page size is not negotiable, so this runs dead last.
add_action( 'pre_get_posts', 'lunara_entity_shape_archive_queries', PHP_INT_MAX );

/* ---------------------------------------------------------------------------
 * JSON-LD (Design Spec 2.0 §11 / §15)
 * ------------------------------------------------------------------------ */

/**
 * The canonical schema @id for an entity page. Reviews reference the SAME
 * node via itemReviewed, welding the review and dossier into one graph.
 */
function lunara_entity_schema_id( $post_id, $fragment ) {
    return get_permalink( $post_id ) . '#' . $fragment;
}

/**
 * Machine-readable award record (Design Spec §16 GEO): one plain string per
 * official ledger row — "Won — Best Picture (93rd Academy Awards, 2021)" — so AI
 * retrieval and rich results can quote the record without parsing HTML.
 *
 * @param array $rows Award rows (category / ceremony / year / won).
 * @return string[]
 */
function lunara_entity_award_schema_strings( $rows ) {
    $strings = array();
    foreach ( (array) $rows as $row ) {
        $category = trim( (string) ( $row['category'] ?? '' ) );
        if ( '' === $category || ! ( $row['official'] ?? true ) ) {
            continue;
        }
        $ceremony = (int) ( $row['ceremony'] ?? 0 );
        $year     = trim( (string) ( $row['year'] ?? '' ) );
        $won      = ! empty( $row['won'] ) && '0' !== (string) $row['won'];

        $where = array();
        if ( $ceremony > 0 ) {
            $mod100 = $ceremony % 100;
            $suffix = ( $mod100 >= 11 && $mod100 <= 13 )
                ? 'th'
                : array( 1 => 'st', 2 => 'nd', 3 => 'rd' )[ $ceremony % 10 ] ?? 'th';
            $where[] = sprintf( '%d%s Academy Awards', $ceremony, $suffix );
        }
        if ( '' !== $year ) {
            $where[] = $year;
        }

        $strings[] = ( $won ? 'Won' : 'Nominated' ) . ' — ' . $category
            . ( $where ? ' (' . implode( ', ', $where ) . ')' : '' );
    }
    return $strings;
}

/**
 * Breadcrumb node for an entity page: Home → index archive → title.
 */
function lunara_entity_schema_breadcrumb( $post_id, $index_label, $index_url ) {
    return array(
        '@type'           => 'BreadcrumbList',
        'itemListElement' => array(
            array(
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => __( 'Home', 'lunara-film' ),
                'item'     => home_url( '/' ),
            ),
            array(
                '@type'    => 'ListItem',
                'position' => 2,
                'name'     => $index_label,
                'item'     => $index_url,
            ),
            array(
                '@type'    => 'ListItem',
                'position' => 3,
                'name'     => get_the_title( $post_id ),
                'item'     => get_permalink( $post_id ),
            ),
        ),
    );
}

function lunara_entity_output_schema() {
    if ( is_singular( 'movie' ) ) {
        $post_id = get_the_ID();
        $tt      = strtolower( trim( (string) get_post_meta( $post_id, '_lunara_entity_id', true ) ) );
        $rows    = lunara_entity_movie_awards( $post_id );
        $tally   = lunara_entity_award_tally( $rows );
        $schema  = array(
            '@type' => 'Movie',
            '@id'   => lunara_entity_schema_id( $post_id, 'movie' ),
            'name'  => get_the_title( $post_id ),
            'url'   => get_permalink( $post_id ),
        );
        // datePublished only for a plain four-digit year, as that string. A
        // split label such as 1932/33 is not an ISO date, and flattening it
        // would publish a year the Academy never gave.
        $year = trim( (string) get_post_meta( $post_id, 'release_year', true ) );
        if ( preg_match( '/^\d{4}$/', $year ) ) {
            $schema['datePublished'] = $year;
        }
        if ( has_post_thumbnail( $post_id ) ) {
            $schema['image'] = get_the_post_thumbnail_url( $post_id, 'large' );
        }
        if ( preg_match( '/^tt\d+$/', $tt ) ) {
            $schema['sameAs'] = 'https://www.imdb.com/title/' . $tt . '/';
        }
        if ( $tally['nominations'] > 0 ) {
            // Per-row award strings first (GEO §16), the tally as the closer.
            $award_strings   = lunara_entity_award_schema_strings( $rows );
            $award_strings[] = sprintf( '%d Academy Award wins, %d nominations', $tally['wins'], $tally['nominations'] );
            $schema['award'] = count( $award_strings ) === 1 ? $award_strings[0] : $award_strings;
        }
        $directors = get_post_meta( $post_id, 'directors', true );
        $directors = is_array( $directors ) ? $directors : (array) maybe_unserialize( $directors );
        $director_nodes = array();
        foreach ( array_slice( array_filter( array_map( 'intval', $directors ) ), 0, 6 ) as $pid ) {
            if ( 'publish' === get_post_status( $pid ) ) {
                $director_nodes[] = array(
                    '@type' => 'Person',
                    '@id'   => lunara_entity_schema_id( $pid, 'person' ),
                    'name'  => get_the_title( $pid ),
                    'url'   => get_permalink( $pid ),
                );
            }
        }
        if ( $director_nodes ) {
            $schema['director'] = $director_nodes;
        }

        $index_url = get_post_type_archive_link( 'movie' );
        $graph     = array(
            '@context' => 'https://schema.org',
            '@graph'   => array(
                $schema,
                lunara_entity_schema_breadcrumb( $post_id, __( 'Film Index', 'lunara-film' ), $index_url ? $index_url : home_url( '/film/' ) ),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }

    if ( is_singular( 'person' ) ) {
        $post_id = get_the_ID();
        $nm      = strtolower( trim( (string) get_post_meta( $post_id, '_lunara_entity_id', true ) ) );
        $schema  = array(
            '@type' => 'Person',
            '@id'   => lunara_entity_schema_id( $post_id, 'person' ),
            'name'  => get_the_title( $post_id ),
            'url'   => get_permalink( $post_id ),
        );
        if ( has_post_thumbnail( $post_id ) ) {
            $schema['image'] = get_the_post_thumbnail_url( $post_id, 'large' );
        }
        if ( preg_match( '/^nm\d+$/', $nm ) ) {
            $schema['sameAs'] = 'https://www.imdb.com/name/' . $nm . '/';
        }
        $roles = get_post_meta( $post_id, 'roles', true );
        $roles = is_array( $roles ) ? $roles : (array) maybe_unserialize( $roles );
        if ( ! empty( $roles ) ) {
            $schema['jobTitle'] = implode( ', ', array_map( 'ucfirst', array_filter( array_map( 'strval', $roles ) ) ) );
        }

        $index_url = get_post_type_archive_link( 'person' );
        $graph     = array(
            '@context' => 'https://schema.org',
            '@graph'   => array(
                $schema,
                lunara_entity_schema_breadcrumb( $post_id, __( 'Talent Index', 'lunara-film' ), $index_url ? $index_url : home_url( '/talent/' ) ),
            ),
        );
        echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }
}
add_action( 'wp_head', 'lunara_entity_output_schema', 60 );
