<?php
/** Actual Search, 404 and Footer markup, with only WordPress data/transport seams. */
define( 'LUNARA_METHOD_BOOTSTRAP_ONLY', true );
$fixture = file_get_contents( __DIR__ . '/site-studio-utility-recovery-fixture.php' );
$fixture = str_replace( "return 'Fixture story '.\$post->ID;", "return \$GLOBALS['layout_titles'][\$post->ID] ?? ('Fixture story '.\$post->ID);", $fixture );
$fixture = str_replace( "echo \$match[0].'</body></html>';", "echo \$match[0]; lunara_render_custom_footer(); echo '</body></html>';", $fixture );
eval( '?>' . $fixture );
function bloginfo( $field ) { echo esc_html( get_bloginfo( $field ) ); }
function is_feed() { return false; }
function is_search() { return ! empty( $GLOBALS['wp_query']->is_search ); }
function wp_get_attachment_image() { return '<img alt="Lunara logo">'; }
utility_load_functions( dirname(__DIR__).'/inc/frontend.php', array(
    'lunara_home_brand_number_setting', 'lunara_home_select_setting',
    'lunara_render_footer_link_list', 'lunara_render_custom_footer',
    'lunara_get_utility_search_preview_preset_values', 'lunara_get_utility_search_studio_select_value',
    'lunara_get_utility_search_studio_number_value', 'lunara_output_utility_search_studio_css',
) );
utility_load_functions( dirname(__DIR__).'/inc/setup.php', array( 'lunara_image_sizes_for', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_cdn_source', 'lunara_image_source_size_from_url', 'lunara_image_upload_size' ) );
utility_load_functions( dirname(__DIR__).'/inc/oscar-calls.php', array( 'lunara_calls_image' ) );
utility_load_functions( dirname(__DIR__).'/inc/search-pictures.php', array( 'lunara_search_picture_markup' ) );
/** A still or a poster for some results of one scenario; the others have none. */
function lunara_search_picture( $key ) {
    $shape = $GLOBALS['layout_pictures'][ $key ] ?? '';
    return '' === $shape ? array() : array( 'src' => 'https://image.tmdb.org/t/p/original/x.jpg', 'width' => 'still' === $shape ? 1920 : 1000, 'height' => 'still' === $shape ? 1080 : 1500, 'ratio' => 'still' === $shape ? 1.778 : .667, 'x' => .4, 'y' => .3, 'shape' => $shape, 'film' => 'post:405' === $key ? 'The Film on This Poster' : '' );
}
utility_load_functions( dirname(__DIR__).'/inc/entity-surfaces.php', array( 'lunara_entity_still_frame', 'lunara_card_still' ) );
utility_load_functions( dirname(__DIR__).'/inc/pillar-desk.php', array( 'lunara_pillar_desk_fresh_label', 'lunara_pillar_desk_movement', 'lunara_pillar_desk_url', 'lunara_pillar_desk_items', 'lunara_pillar_desk_picture', 'lunara_render_pillar_desk' ) );
/** The newest article with an upright portrait, the newest review without a still, and the last Best Picture. */
class Lunara_Layout_Post extends WP_Post { public $post_date = '2026-12-01 09:00:00'; }
function lunara_pillar_desk_latest( $type ) { return empty( $GLOBALS['layout_still'] ) ? null : new Lunara_Layout_Post( 'journal' === $type ? 403 : 402, $type, 'publish' ); }
function lunara_headline_art( $id ) { return array( 'src' => 'https://image.tmdb.org/t/p/original/portrait.jpg', 'width' => 1000, 'height' => 1500, 'ratio' => .667, 'x' => .5, 'y' => .3 ); }
function lunara_headline_still( $id ) { return array(); }
class AAT_Read_API { public static function lead_film( $by, $key ) { return 'tt0000001'; } }
/** The still of the day for one scenario; the others show what a site without the ledger shows. */
function lunara_film_still( $id ) {
    return empty( $GLOBALS['layout_still'] ) ? array() : array( 'src' => 'https://image.tmdb.org/t/p/original/' . $id . '.jpg', 'width' => 1920, 'height' => 1080, 'ratio' => 1.778, 'x' => .5, 'y' => .3, 'film' => 'A Film With a Rather Long English Title' );
}

$fixtures = array();
$long_title = 'The extraordinary, unfinished conversation between a filmmaker, a city, and everyone who still believes that cinema can change how we see the world';
foreach ( array( 'search-blank', 'search-query', 'search-pictures', 'search-no-results', '404', '404-long', '404-still', 'footer-standard', 'footer-brand', 'footer-zero', 'footer-one', 'footer-flat', 'footer-custom12' ) as $scenario ) {
    utility_reset();
    $GLOBALS['wp_query'] = new WP_Query();
    $footer_only = str_starts_with( $scenario, 'footer-' );
    $missing = str_starts_with( $scenario, '404' );
    $GLOBALS['wp_query']->is_search = ! $footer_only && ! $missing;
    $GLOBALS['wp_query']->is_404 = $missing;
    $_GET = array(); $_SERVER['REQUEST_URI'] = $missing ? '/definitely-not-a-real-lunara-route/' : '/search/';
    $GLOBALS['utility_results'] = $GLOBALS['layout_pictures'] = array();
    $GLOBALS['layout_still'] = '404-still' === $scenario;
    $GLOBALS['layout_titles'] = array( 401 => $long_title, 402 => 'CinemaWithoutBorders'.str_repeat( 'AndBeyond', 12 ), 403 => 'A Journal dispatch about the enduring pleasure of finding a film that surprises you' );
    if ( 'search-query' === $scenario ) {
        $_GET['q'] = 'Lunara';
        $GLOBALS['utility_results'] = array( new WP_Post(401,'review','publish'), new WP_Post(402,'review','publish'), new WP_Post(403,'journal','publish') );
        $GLOBALS['lunara_pilot_theme_mods']['lunara_search_excerpt_words'] = 50;
    } elseif ( 'search-pictures' === $scenario ) {
        $_GET['q'] = 'Lunara';
        $GLOBALS['utility_results'] = array( new WP_Post(401,'review','publish'), new WP_Post(402,'review','publish'), new WP_Post(403,'journal','publish'), new WP_Post(404,'movie','publish'), new WP_Post(405,'person','publish'), new WP_Post(406,'page','publish') );
        $GLOBALS['layout_pictures'] = array( 'post:401' => 'still', 'post:402' => 'still', 'post:403' => 'still', 'post:404' => 'poster', 'post:405' => 'poster' );
    } elseif ( 'search-no-results' === $scenario ) {
        $_GET['q'] = 'An extraordinarily specific film title with no matching entry';
    }
    if ( '404-long' === $scenario ) {
        $GLOBALS['lunara_pilot_theme_mods']['lunara_404_title'] = $long_title;
        $GLOBALS['lunara_pilot_theme_mods']['lunara_404_explanation'] = 'This page has moved, but the conversation continues. Return to the latest criticism, explore the Journal, or find a film, filmmaker, or Academy Awards record using the search below.';
        $GLOBALS['lunara_pilot_theme_mods']['lunara_404_reset_label'] = 'Start with the newest review';
        $GLOBALS['lunara_pilot_theme_mods']['lunara_404_hubs_desc'] = 'A note without a label, which an editor wrote for readers who arrive from an old link.';
        $GLOBALS['lunara_pilot_theme_mods']['lunara_404_reentry_title'] = 'Choose the next story, rediscover a favorite filmmaker, or start a completely unexpected journey through the archive.';
    }
    $expected_lists = array(5);
    $footer_labels = array( 'Reviews', 'Journal', 'Oscars', 'Debrief', 'Contact' );
    $custom_footer = $footer_only && ! in_array( $scenario, array( 'footer-standard', 'footer-brand' ), true );
    if ( 'footer-brand' === $scenario ) {
        $GLOBALS['lunara_pilot_theme_mods']['lunara_footer_show_logo'] = true;
        $GLOBALS['lunara_pilot_theme_mods']['lunara_footer_tagline'] = 'A deliberately chosen closing line that remains editable in Site Studio.';
    }
    if ( $custom_footer ) {
        $columns = array('editorial'=>array(),'oscars'=>array(),'utility'=>array());
        $count = 'footer-zero' === $scenario ? 0 : ( in_array( $scenario, array( 'footer-one', 'footer-flat' ), true ) ? 1 : 12 );
        foreach ( $columns as $key => &$rows ) {
            for ( $i=0; $i<$count; ++$i ) {
                $label = $i===0 ? 'An exceptionally long footer destination for the complete film criticism archive' : ( $i===1 ? str_repeat('LongFilm',10) : ucfirst($key).' destination '.($i+1) );
                $rows[] = array('id'=>$key.'-'.$i,'enabled'=>true,'label'=>$label,'destination'=>'custom','url'=>'/collection/'.$key.'/'.$i.'/?year=2026#films');
            }
        }
        unset($rows);
        $navigation = array('mode'=>'custom','columns'=>$columns);
        $validated = lunara_site_studio_footer_navigation_validate($navigation);
        if(is_wp_error($validated)){throw new RuntimeException('Invalid layout fixture navigation');}
        $GLOBALS['lunara_pilot_theme_mods']['lunara_footer_navigation'] = lunara_site_studio_footer_navigation_serialize($validated);
        $expected_lists = 0 === $count ? array() : ( 'footer-flat' === $scenario ? array(3) : array($count,$count,$count) );
        $footer_labels = array_merge(...array_map(static function($rows){return array_column($rows,'label');},array_values($columns)));
        if ( 'footer-flat' !== $scenario ) { $GLOBALS['lunara_pilot_theme_mods']['lunara_footer_col1_heading'] = 'Editorial coverage from across the international film scene'; }
    }
    ob_start(); lunara_output_utility_search_studio_css(); $authority = ob_get_clean();
    if ( $footer_only ) { ob_start(); get_header(); get_footer(); $html=ob_get_clean(); }
    else { $html=utility_render($missing ? '404.php' : 'search.php'); }
    $fixtures[$scenario] = array(
        'html'=>$html,'authority'=>$authority,'body_class'=>$missing?'error404':($footer_only?'home':'search search-results'),
        'footer_only'=>$footer_only,'expected_lists'=>$expected_lists,'compact_default'=>!$custom_footer && 'footer-brand'!==$scenario,
        'titles'=>'search-query'===$scenario?array_values($GLOBALS['layout_titles']):array(),
        'footer_labels'=>$footer_labels,
        'saved_copy'=>'404-long'===$scenario?array($long_title,$GLOBALS['lunara_pilot_theme_mods']['lunara_404_explanation'],$GLOBALS['lunara_pilot_theme_mods']['lunara_404_reset_label'],$GLOBALS['lunara_pilot_theme_mods']['lunara_404_hubs_desc'],$GLOBALS['lunara_pilot_theme_mods']['lunara_404_reentry_title']):array(),
    );
}
echo json_encode($fixtures, JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
