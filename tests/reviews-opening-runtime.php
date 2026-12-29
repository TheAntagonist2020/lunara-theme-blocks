<?php
/**
 * Actual Reviews shell regression. Reuses the provider's isolated WordPress
 * harness, then renders the production shell and production film cards.
 * Run: php tests/reviews-opening-runtime.php [--fixtures]
 */
require __DIR__ . '/reviews-archive-studio-runtime.php';

// Additional core doubles are installed AFTER the provider suite so they
// cannot change the behavior of its existing function_exists branches.
if ( ! function_exists( 'paginate_links' ) ) { function paginate_links() { return ''; } }
if ( ! function_exists( 'number_format_i18n' ) ) { function number_format_i18n( $value ) { return number_format( $value ); } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id ) { return get_post( $id )->post_type; } }
if ( ! function_exists( 'get_the_terms' ) ) { function get_the_terms() { return false; } }
if ( ! function_exists( 'sanitize_html_class' ) ) { function sanitize_html_class( $value ) { return preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ); } }
if ( ! function_exists( 'get_pagenum_link' ) ) { function get_pagenum_link( $page ) { return home_url( '/reviews/' ); } }
if ( ! function_exists( 'remove_query_arg' ) ) { function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); } }
if ( ! function_exists( 'add_query_arg' ) ) { function add_query_arg( $key, $value, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( $value ); } }
if ( ! function_exists( 'wp_trim_words' ) ) { function wp_trim_words( $text, $count = 55, $more = '…' ) { $words = preg_split( '/\s+/', trim( strip_tags( $text ) ) ); return implode( ' ', array_slice( $words, 0, $count ) ) . ( count( $words ) > $count ? $more : '' ); } }
if ( ! function_exists( 'wp_kses_post' ) ) { function wp_kses_post( $text ) { return $text; } }
if ( ! function_exists( 'strip_shortcodes' ) ) { function strip_shortcodes( $text ) { return $text; } }
if ( ! function_exists( 'get_bloginfo' ) ) { function get_bloginfo() { return 'UTF-8'; } }
if ( ! function_exists( 'get_post_timestamp' ) ) { function get_post_timestamp( $id, $field = 'date' ) { return strtotime( get_post( $id )->post_date ); } }
if ( ! function_exists( 'has_excerpt' ) ) { function has_excerpt( $id ) { return false; } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $key, $id ) { return 'A close reading of the film and the details that stay with us.'; } }
if ( ! function_exists( 'wp_get_theme' ) ) { function wp_get_theme() { return new class { public function get( $key ) { preg_match( '/^Version:\s*(.+)$/m', file_get_contents( dirname( __DIR__ ) . '/style.css' ), $match ); return trim( $match[1] ); } }; } }

foreach ( array( 'lunara_image_cdn_source', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_upload_size', 'lunara_image_cdn_width_srcset', 'lunara_image_sizes_for', 'lunara_first_view_picture' ) as $name ) {
	preg_match( '/^ {4}function ' . $name . '\(.*?^ {4}}$/ms', file_get_contents( dirname( __DIR__ ) . '/inc/setup.php' ), $match );
	eval( $match[0] );
}

$opening_checks = 0;
$opening_assert = static function ( $condition, $message ) use ( &$opening_checks ) { ++$opening_checks; lunara_test_assert( $condition, $message ); };
$assert_archive_landmark = static function ( $html, $label ) use ( $opening_assert ) {
	$source = file_get_contents( dirname( __DIR__ ) . '/header.php' );
	$opening_assert( 1 === preg_match( '/<main\b[^>]*>/s', $source, $match ), 'Use the actual shared header landmark.' );
	ob_start(); eval( '?>' . $match[0] ); $opening = ob_get_clean();
	$closing = file_get_contents( dirname( __DIR__ ) . '/footer.php' );
	$opening_assert( 1 === preg_match( '/<\/main>/', $closing, $end ), 'Use the actual shared footer landmark.' );
	$document = $opening . $html . $end[0];
	$opening_assert( 1 === preg_match_all( '/<main\b/i', $document ) && 1 === substr_count( $document, '</main>' ), $label . ': one server-rendered main pair.' );
	$dom = new DOMDocument(); $previous = libxml_use_internal_errors( true ); $dom->loadHTML( $document ); libxml_clear_errors(); libxml_use_internal_errors( $previous );
	$xpath = new DOMXPath( $dom );
	$opening_assert( 1 === $xpath->query( '//main' )->length && 1 === $xpath->query( '//main/div[@id="primary"]' )->length, $label . ': the route is a neutral child of the only main landmark.' );
	$opening_assert( 1 === $xpath->query( '//main//h1' )->length, $label . ': the archive heading remains inside main.' );
};
$opening_fixtures = array();
$frontend_source = file_get_contents( dirname( __DIR__ ) . '/inc/frontend.php' );
$authority_start = strpos( $frontend_source, 'function lunara_output_review_archive_authority_css()' );
$authority_end = strpos( $frontend_source, "add_action( 'wp_head', 'lunara_output_review_archive_authority_css'", $authority_start );
$opening_assert( false !== $authority_start && false !== $authority_end, 'The actual dynamic authority CSS emitter is present.' );
eval( substr( $frontend_source, $authority_start, $authority_end - $authority_start ) );
$opening_defaults = lunara_reviews_archive_studio_defaults();
$retired_labels = array( 'debrief_kicker', 'debrief_depth', 'debrief_visible', 'debrief_latest', 'debrief_order', 'hero_action_run', 'hero_action_oscars', 'hero_action_journal', 'support_title', 'support_kicker', 'run_kicker' );
foreach ( $retired_labels as $key ) { $opening_defaults['labels'][ $key ] = 'Retired saved ' . $key; }
$_GET = array();
$lunara_test_is_review_route = true;
$lunara_test_is_reviews_page = false;
$lunara_test_is_reviews_template = false;
$lunara_test_is_director_tax = false;
$lunara_test_is_paged = false;
$lunara_test_paged_var = 0;
Lunara_Review_Image_Studio::$mode = 'custom';
$lunara_test_year_terms = array(
	(object) array( 'slug' => '2026', 'name' => '2026' ),
	(object) array( 'slug' => '2025', 'name' => '2025' ),
);

foreach ( array( 'normal', 'empty', 'director', 'hero-off', 'long-copy' ) as $scenario ) {
	$lunara_test_is_director_tax = 'director' === $scenario;
	$lunara_test_is_review_route = ! $lunara_test_is_director_tax;
	$config = $opening_defaults;
	$config['section_visibility']['hero'] = 'hero-off' !== $scenario;
	$config['section_visibility']['pairing-desk'] = false;
	if ( 'long-copy' === $scenario ) {
		$config['title'] = 'The films that stay with us after the credits and the conversations that make us look again';
		$config['deck'] = 'A saved introduction with a difficult token ' . str_repeat( 'Cinema', 18 ) . ' and a generous amount of readable copy about contemporary film, festival discoveries, familiar classics, and the questions that follow us out of the theater.';
	}
	lunara_reviews_archive_studio_apply_config( $config );
	$public = lunara_reviews_archive_studio_get_public_config( false );
	$before = array( $lunara_test_options, $lunara_test_theme_mods, $lunara_test_pinned_id );
	$posts = 'empty' === $scenario ? array() : array( new WP_Post( get_post( 12 ) ), new WP_Post( get_post( 11 ) ) );
	$args = array(
		'classes' => 'lunara-review-archive-page' . ( 'director' === $scenario ? ' lunara-director-archive-page' : '' ),
		'kicker' => $public['kicker'],
		'title' => $public['title'],
		'copy' => $public['deck'],
		'posts' => $posts,
		'pagination' => '<a href="?paged=2">Next reviews</a>',
	);
	$html = lunara_render_review_archive_shell( $args );
	$assert_archive_landmark( $html, 'Reviews ' . $scenario );
    $merged_dom = new DOMDocument(); $previous = libxml_use_internal_errors( true ); $merged_dom->loadHTML( $html ); libxml_clear_errors(); libxml_use_internal_errors( $previous );
    $merged_xpath = new DOMXPath( $merged_dom );
    $opening_assert( 0 === $merged_xpath->query( '//*[@data-lunara-review-dynamic-rail]' )->length, $scenario . ': the retired companion carousel is absent.' );
    $opening_assert( ( 'empty' === $scenario ? 0 : count( $posts ) - 1 ) === $merged_xpath->query( '//*[@id="lunara-review-archive-run"]//*[contains(concat(" ",normalize-space(@class)," ")," lunara-review-grid-card ")]' )->length, $scenario . ': every non-lead review appears exactly once in the single archive.' );
	$opening_assert( ( 'director' !== $scenario ) === ( false !== strpos( $html, 'lunara-review-archive-year-filter' ) ), $scenario . ': published years provide a usable filter outside director routes.' );
	$opening_assert( 1 === preg_match_all( '/<h1\b/i', $html ), $scenario . ': exactly one H1 survives.' );
	foreach ( array( 'Reviews Command', 'Archive Depth', 'Visible File', 'Latest Update', 'Current Order', 'lunara-review-archive-debrief', 'lunara-review-archive-hero-actions' ) as $removed ) {
		$opening_assert( false === strpos( $html, $removed ), $scenario . ': no public statistics/action panel: ' . $removed );
	}
	$opening_assert( false === strpos( $html, 'Retired saved' ), $scenario . ': custom legacy labels cannot revive the removed panel.' );
	$opening_assert( $before === array( $lunara_test_options, $lunara_test_theme_mods, $lunara_test_pinned_id ), $scenario . ': rendering never changes canonical selection or settings.' );
	$opening_assert( false === strpos( $html, '<script' ), $scenario . ': content is server-rendered without inline scripts.' );
	if ( 'empty' === $scenario ) {
		$opening_assert( false !== strpos( $html, 'No reviews yet.' ) && false === strpos( $html, 'lunara-review-feature-card' ), 'Empty archive has a readable empty state and no invented lead.' );
	} else {
		preg_match( '/<a class="lunara-review-feature-title-link"[^>]*>(.*?)<\/a>/s', $html, $lead );
		$opening_assert( isset( $lead[1] ) && esc_html( get_the_title( 12 ) ) === $lead[1], $scenario . ': first queried film remains the lead even when an eligible newer film follows it.' );
		$opening_assert( false !== strpos( $html, get_the_title( 11 ) ), $scenario . ': the remaining archive film remains browsable.' );
		$opening_assert( false !== strpos( $html, 'Next reviews' ), $scenario . ': archive pagination survives.' );
	}
	$opening_assert( ( 'hero-off' === $scenario ) === ( false !== strpos( $html, 'lunara-review-archive-fallback-title' ) ), $scenario . ': hidden intro alone uses the accessible fallback H1.' );
	ob_start(); lunara_output_review_archive_authority_css(); $authority_markup = ob_get_clean();
	preg_match( '/<style[^>]*>(.*?)<\/style>/s', $authority_markup, $authority_css );
	$opening_assert( ! empty( $authority_css[1] ), $scenario . ': actual saved geometry variables accompany renderer markup.' );
	$opening_fixtures[ $scenario ] = array( 'html' => $html, 'authorityCss' => $authority_css[1], 'bodyClass' => 'director' === $scenario ? 'tax-lunara_director' : 'post-type-archive-review' );
}

// Cross the former four-companion boundary and verify the actual renderer's
// record membership and order, not just its section labels.
$merge_posts = array( new WP_Post( get_post( 12 ) ) );
for ( $id = 201; $id <= 209; ++$id ) {
    $lunara_test_posts[ $id ] = clone $lunara_test_posts[11];
    $lunara_test_posts[ $id ]->ID = $id;
    $lunara_test_posts[ $id ]->post_title = 'Archive film ' . $id;
    $merge_posts[] = new WP_Post( $lunara_test_posts[ $id ] );
}
$merge_html = lunara_render_review_archive_shell( array( 'posts' => $merge_posts ) );
$merge_dom = new DOMDocument(); $previous = libxml_use_internal_errors( true ); $merge_dom->loadHTML( $merge_html ); libxml_clear_errors(); libxml_use_internal_errors( $previous );
$merge_xpath = new DOMXPath( $merge_dom );
$merge_titles = array();
foreach ( $merge_xpath->query( '//*[@id="lunara-review-archive-run"]//*[contains(concat(" ",normalize-space(@class)," ")," lunara-review-grid-title ")]' ) as $title ) {
    $merge_titles[] = trim( $title->textContent );
}
$opening_assert( array_map( static function ( $id ) { return 'Archive film ' . $id; }, range(201,209) ) === $merge_titles, 'All nine non-lead films remain once, in order, across the retired companion boundary.' );
foreach ( range(201,209) as $id ) { unset( $lunara_test_posts[ $id ] ); }

// The Review Wall (inc/review-wall.php) opens the page: it stands above the sort
// bar, and the picture of the lead, which was the first one, then waits.
$config = $opening_defaults;
$config['section_visibility']['hero'] = false;
lunara_reviews_archive_studio_apply_config( $config );
$render_opening = static function ( $classes = '' ) {
	$html = lunara_render_review_archive_shell( array( 'classes' => $classes, 'posts' => array( new WP_Post( get_post( 12 ) ), new WP_Post( get_post( 11 ) ) ) ) );
	preg_match( '/lunara-review-feature-card.*?<img\b[^>]*>/s', $html, $lead );
	return array( $html, $lead[0] ?? '' );
};
list( , $lead_picture ) = $render_opening();
$opening_assert( str_contains( $lead_picture, 'fetchpriority="high"' ), 'Without the introduction and the Wall, the picture of the lead loads first.' );
eval( 'function lunara_render_archive_review_wall( $order ) { return "<section id=\"wall\" style=\"order:{$order}\"></section>"; }' );
list( $wall_html, $lead_picture ) = $render_opening();
$opening_assert( str_contains( $lead_picture, 'loading="lazy"' ) && ! str_contains( $lead_picture, 'fetchpriority="high"' ), 'Under the Wall, the picture of the lead waits.' );
preg_match( '/id="wall" style="order:(\d+)".*?lunara-review-archive-utility[^>]*style="order:(\d+)/s', $wall_html, $wall_place );
$opening_assert( isset( $wall_place[2] ) && $wall_place[1] === $wall_place[2], 'The Wall stands directly above the sort bar, wherever the Studio puts that bar.' );
$opening_assert( ! str_contains( $render_opening( 'lunara-director-archive-page' )[0], 'id="wall"' ), 'The page of a director has no Wall of all reviews.' );

// The page of a director with 3 films or more opens with the line that a reader
// draws (inc/draw-line.php). It has every film in order, so the page needs no sort links.
$line_on = false;
eval( 'function lunara_render_director_line( $order ) { return $GLOBALS["line_on"] ? "<section id=\"line\" style=\"order:{$order}\"></section>" : ""; }' );
$director_opening = static function () use ( $render_opening ) {
	$html = $render_opening( 'lunara-director-archive-page' )[0];
	preg_match( '/id="line" style="order:(\d+)"|lunara-review-archive-utility[^>]*style="order:(\d+)/', $html, $place );
	return array( end( $place ), str_contains( $html, 'id="line"' ), str_contains( $html, 'lunara-review-archive-sort-link' ), str_contains( $html, 'More reviews' ) );
};
$without_line = $director_opening();
$opening_assert( array( false, true, false ) === array_slice( $without_line, 1 ), 'A director with fewer films keeps the sort links and the title of the archive.' );
$line_on = true;
$opening_assert( array( $without_line[0], true, false, true ) === $director_opening(), 'The line takes the place of the sort links, and the other reviews follow it.' );
$opening_assert( ! str_contains( $render_opening()[0], 'id="line"' ), 'The Reviews page has no line.' );

// Execute the actual Classic labels loop, then submit only the labels it
// exposes. Omitted retired keys must retain fresh canonical values, not reset.
$config = $opening_defaults;
$classic_source = file_get_contents( dirname( __DIR__ ) . '/inc/reviews-archive-studio.php' );
preg_match( '/<div class="lunara-reviews-archive-label-grid">(.*?)<\/div>/s', $classic_source, $classic_loop );
$opening_assert( ! empty( $classic_loop[1] ), 'The Classic labels form loop is located in its actual renderer.' );
ob_start(); eval( '?>' . $classic_loop[1] ); $classic_html = ob_get_clean();
foreach ( $config['labels'] as $key => $value ) {
	$opening_assert( in_array( $key, $retired_labels, true ) === ( false === strpos( $classic_html, 'name="lunara_reviews_archive_labels[' . $key . ']"' ) ), 'Classic shows exactly the still-active label controls: ' . $key );
}
lunara_reviews_archive_studio_apply_config( $config );
$classic_request = array(
	'lunara_reviews_archive_identity' => array_intersect_key( $config, array_flip( array( 'kicker', 'title', 'deck', 'supporting_copy' ) ) ),
	'lunara_reviews_archive_labels' => array( 'toolbar_title' => 'Choose the films you want to explore' ),
	'lunara_reviews_archive_section_visibility' => $config['section_visibility'],
	'lunara_reviews_archive_section_positions' => array_combine( $config['section_order'], range( 1, count( $config['section_order'] ) ) ),
);
$candidate = lunara_reviews_archive_studio_config_from_request( $classic_request );
$saved = lunara_reviews_archive_studio_promote_config_transaction( $candidate );
$opening_assert( ! is_wp_error( $saved ), 'Classic save succeeds while omitting all retired label fields.' );
foreach ( $retired_labels as $key ) { $opening_assert( $config['labels'][ $key ] === $saved['state']['labels'][ $key ], 'Classic omission preserves saved ' . $key ); }
$opening_assert( 'Choose the films you want to explore' === $saved['state']['labels']['toolbar_title'], 'Remaining visible Classic labels still save.' );
$legacy_snapshot = $config; unset( $legacy_snapshot['selection_version'] );
$legacy_revision = lunara_reviews_archive_studio_push_revision( $legacy_snapshot );
$restored = lunara_reviews_archive_studio_restore_revision_transaction( $legacy_revision );
$opening_assert( ! is_wp_error( $restored ) && $config['labels'] === $restored['state']['labels'], 'An old revision restores retained labels without migration loss.' );

// Neither post has its own photo. The Journal knows a still for the older one only.
eval( 'function lunara_search_picture( $row ) { return "post:11" === $row ? array( "src" => "https://image.tmdb.org/t/p/original/still.jpg" ) : array(); }' );
eval( 'function lunara_calls_image( $art, $sizes, $widths ) { return " src=\\"{$art["src"]}\\" sizes=\\"{$sizes}\\""; }' );
foreach ( array( 'populated', 'empty' ) as $scenario ) {
	$html = lunara_render_editorial_archive_shell( array(
		'title' => 'Journal archive',
		'posts' => 'empty' === $scenario ? array() : array( new WP_Post( get_post( 12 ) ), new WP_Post( get_post( 11 ) ) ),
		'pagination' => '<a href="?paged=2">Next page</a>',
	) );
	$assert_archive_landmark( $html, 'Editorial ' . $scenario );
	if ( 'populated' === $scenario ) {
		$opening_assert( 1 === substr_count( $html, '<img ' ) && 1 === preg_match( '#<div class="lunara-dispatch-archive-thumb-wrap"><img class="lunara-dispatch-archive-thumb" alt="" loading="lazy" src="https://image.tmdb.org/t/p/original/still.jpg" sizes="' . preg_quote( lunara_image_sizes_for( 'archive-card' ), '#' ) . '"></div>#', $html ), 'An article without its own photo shows its film still.' );
		$opening_assert( str_contains( $html, 'lunara-dispatch-lead-copy' ) && ! str_contains( $html, 'lunara-dispatch-lead-media' ), 'An article without any picture shows its words without a box.' );
	}
}
fwrite( STDOUT, 'reviews-opening-runtime: ' . $opening_checks . " assertions passed.\n" );
if ( in_array( '--fixtures', $argv, true ) ) { echo "LUNARA_OPENING_FIXTURES\n" . json_encode( $opening_fixtures ); }
