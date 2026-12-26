<?php
/**
 * Behavior tests for the Press Credibility Pack (Theme 3.2.166):
 * - 0–5 half-star scoring scale & rubric (11 rungs, 0.0 through 5.0)
 * - Critic profile resolution (Letterboxd, social links, affiliations, sameAs)
 * - Enriched Review JSON-LD (author.url, author.sameAs, wordCount, 0–5 Rating)
 * - Journal NewsArticle + BreadcrumbList JSON-LD
 * - Separated Reviews and Journal RSS auto-discovery links
 * - About page Unison fixes (img backdrop instead of inline background-image,
 *   full Debrief role titles, critic dossier rendered)
 *
 * Run: php tests/press-credibility-runtime.php
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['mods'] = array(
	'lunara_press_critic_name'     => 'Dalton',
	'lunara_press_critic_role'     => 'Editor & Film Critic',
	'lunara_press_critic_headshot' => 'https://lunarafilm.com/wp-content/uploads/dalton.jpg',
	'lunara_press_critic_bio'      => 'North Texas film critic covering cinema and Academy Awards history.',
	'lunara_press_affiliations'    => "North Texas Film Critics Association (Applicant)\nDallas-Fort Worth Film Critics",
	'lunara_press_contact_email'   => 'press@lunarafilm.com',
	'lunara_press_letterboxd_url'  => 'https://letterboxd.com/lunarafilm/',
	'lunara_press_social_urls'     => "https://x.com/lunarafilm\nhttps://instagram.com/lunarafilm\nhttps://bsky.app/profile/lunarafilm.com",
);
$GLOBALS['singular_type'] = '';
$GLOBALS['post_id']       = 101;
$GLOBALS['post_meta']     = array(
	101 => array(
		'_lunara_year'          => '2026',
		'_lunara_score'         => '3.5',
		'_lunara_director'      => 'Paul Thomas Anderson',
		'_lunara_imdb_title_id' => 'tt30144839',
	),
	202 => array(
		'_lunara_journal_seo_description' => 'Cannes unveils its official competition lineup for 2027.',
	),
);
$GLOBALS['post_content']  = array(
	101 => '<p>' . implode( ' ', array_fill( 0, 320, 'cinema' ) ) . '</p>',
	202 => '<p>' . implode( ' ', array_fill( 0, 180, 'festival' ) ) . '</p>',
);
$GLOBALS['post_titles']   = array(
	101 => 'One Battle After Another (2026)',
	202 => 'Cannes Announces 2027 Competition Slate',
);

function add_action( $hook, $cb, $prio = 10, $args = 1 ) {}
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {}
function add_shortcode( $tag, $cb ) {}
function apply_filters( $hook, $val ) { return $val; }
function __( $text, $domain = '' ) { return $text; }
function _n( $s, $p, $n, $d = '' ) { return 1 === (int) $n ? $s : $p; }
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $v, $d = '' ) { return esc_attr( $v ); }
function esc_html_e( $v, $d = '' ) { echo esc_html( $v ); }
function esc_attr_e( $v, $d = '' ) { echo esc_attr( $v ); }
function esc_url( $v ) { return filter_var( (string) $v, FILTER_VALIDATE_URL ) ? (string) $v : ''; }
function esc_url_raw( $v ) { return esc_url( $v ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_textarea_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_email( $v ) { return filter_var( (string) $v, FILTER_VALIDATE_EMAIL ) ? (string) $v : ''; }
function absint( $v ) { return abs( (int) $v ); }
function tag_escape( $t ) { return preg_replace( '/[^a-z0-9]/i', '', (string) $t ); }
function number_format_i18n( $n ) { return number_format( (float) $n ); }
function wp_strip_all_tags( $v ) { return trim( strip_tags( (string) $v ) ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function wp_json_encode( $v, $flags = 0 ) { return json_encode( $v, $flags ); }
function trailingslashit( $s ) { return rtrim( (string) $s, '/' ) . '/'; }
function home_url( $path = '/' ) { return 'https://lunarafilm.com' . ( '/' === substr( (string) $path, 0, 1 ) ? $path : '/' . $path ); }
function get_stylesheet_directory() { return dirname( __DIR__ ); }
function get_bloginfo( $key ) { return 'language' === $key ? 'en-US' : 'Lunara Film'; }
function get_site_icon_url( $size = 512 ) { return 'https://lunarafilm.com/wp-content/uploads/lunara-icon.png'; }
function get_theme_mod( $key, $default = '' ) { return array_key_exists( $key, $GLOBALS['mods'] ) ? $GLOBALS['mods'][ $key ] : $default; }
function get_the_author_meta( $field, $author_id = 0 ) {
	if ( 'display_name' === $field ) { return 'Dalton'; }
	return '';
}
function get_author_posts_url( $author_id ) { return 'https://lunarafilm.com/author/dalton/'; }
function get_post_type_archive_link( $pt ) { return 'review' === $pt ? 'https://lunarafilm.com/reviews/' : 'https://lunarafilm.com/journal/'; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_singular( $type = '' ) { return $GLOBALS['singular_type'] === $type; }
function get_queried_object_id() { return $GLOBALS['post_id']; }
function get_the_title( $id = 0 ) { return $GLOBALS['post_titles'][ $id ?: $GLOBALS['post_id'] ] ?? 'Title'; }
function get_permalink( $id = 0 ) { $id = $id ?: $GLOBALS['post_id']; return 101 === $id ? 'https://lunarafilm.com/reviews/one-battle/' : 'https://lunarafilm.com/journal/cannes-2027/'; }
function get_the_date( $fmt = '', $id = 0 ) { return '2026-12-15T12:00:00+00:00'; }
function get_the_modified_date( $fmt = '', $id = 0 ) { return '2026-12-15T14:00:00+00:00'; }
function get_post_field( $field, $id = 0 ) {
	$id = $id ?: $GLOBALS['post_id'];
	if ( 'post_author' === $field ) { return 7; }
	if ( 'post_content' === $field ) { return $GLOBALS['post_content'][ $id ] ?? ''; }
	return '';
}
function get_post_meta( $id, $key, $single = true ) { return $GLOBALS['post_meta'][ $id ][ $key ] ?? ''; }
function has_post_thumbnail( $id = 0 ) { return ! in_array( $id, array( 203, 204 ), true ); }
function lunara_stories_picture( $id ) { return 204 === $id ? array() : array( 'src' => "https://lunarafilm.com/wp-content/uploads/page-of-{$id}.jpg" ); }
function get_the_post_thumbnail_url( $id = 0, $size = 'full' ) { return 'https://lunarafilm.com/wp-content/uploads/still.jpg'; }
function get_the_excerpt( $id = 0 ) { return 'Film excerpt.'; }
function lunara_get_review_seo_summary( $id ) { return 'A sharp, sweeping review.'; }
function lunara_get_review_social_image_url( $id ) { return 'https://lunarafilm.com/wp-content/uploads/still.jpg'; }
function wp_count_posts( $pt ) { return (object) array( 'publish' => 'review' === $pt ? 260 : 340 ); }

require dirname( __DIR__ ) . '/inc/press-profile.php';
require dirname( __DIR__ ) . '/inc/debrief.php';
require dirname( __DIR__ ) . '/inc/frontend.php';

$checks = 0;
$assert = static function ( $cond, $msg ) use ( &$checks ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
	$checks++;
};

// 1. 0–5 half-star rating renderer and scoring rubric.
$rubric = lunara_get_scoring_rubric();
$assert( 11 === count( $rubric ), '0–5 half-star rubric has 11 rungs (5.0 down to 0.0)' );
$assert( '5.0 / 5' === $rubric[0]['score'] && '0.0 / 5' === $rubric[10]['score'], 'rubric spans 5.0 / 5 down to 0.0 / 5' );
$zero = lunara_render_stars( '0' );
$assert( false !== strpos( $zero, '0 / 5' ) && false !== strpos( $zero, '0 out of 5 stars' ), '0 out of 5 score renders visibly with accessible label' );
$half = lunara_render_stars( '3.5' );
$assert( false !== strpos( $half, '★★★½' ) && false !== strpos( $half, '3.5 out of 5 stars' ), '3.5 half-star score renders stars and half glyph' );
$assert( '' === lunara_render_stars( '' ), 'blank score renders empty string' );

// 2. Press profile & social/Letterboxd resolution.
$profile = lunara_get_press_profile( 7 );
$assert( 'Dalton' === $profile['name'], 'critic profile resolves name' );
$assert( 2 === count( $profile['affiliations'] ), 'critic profile splits multiline affiliations' );
$assert( 4 === count( $profile['social_links'] ) && 'Letterboxd' === $profile['social_links'][0]['label'], 'Letterboxd leads social profile list' );
$assert( 'X' === $profile['social_links'][1]['label'] && 'Instagram' === $profile['social_links'][2]['label'] && 'Bluesky' === $profile['social_links'][3]['label'], 'social platform labels resolve cleanly' );

// 3. Critic dossier markup contains archive proof, Letterboxd, policy link, and Reviews RSS.
$card = lunara_render_press_critic_card( 7 );
$assert( false !== strpos( $card, '260' ) && false !== strpos( $card, '/editorial-policy/' ) && false !== strpos( $card, '/reviews/feed/' ), 'critic card renders archive count, policy link, and Reviews RSS feed' );
$assert( false !== strpos( $card, 'letterboxd.com/lunarafilm/' ) && false !== strpos( $card, 'mailto:press@lunarafilm.com' ), 'critic card renders Letterboxd and screening inquiry email' );

// 4. Separated RSS discovery tags.
ob_start();
lunara_output_press_rss_discovery();
$rss_head = (string) ob_get_clean();
$assert( false !== strpos( $rss_head, 'Lunara Film Reviews RSS Feed' ) && false !== strpos( $rss_head, '/reviews/feed/' ), 'wp_head advertises dedicated Reviews RSS feed' );
$assert( false !== strpos( $rss_head, 'Lunara Film Journal RSS Feed' ) && false !== strpos( $rss_head, '/journal/feed/' ), 'wp_head advertises dedicated Journal RSS feed' );

// 5. Enriched Review JSON-LD (author url, sameAs, wordCount, publisher logo, 0–5 rating).
$GLOBALS['singular_type'] = 'review';
$GLOBALS['post_id']       = 101;
ob_start();
lunara_output_review_seo_meta();
$review_head = (string) ob_get_clean();
preg_match( '/<script type="application\/ld\+json">(.+?)<\/script>/s', $review_head, $m );
$review_graph = isset( $m[1] ) ? json_decode( $m[1], true ) : null;
$assert( is_array( $review_graph ) && isset( $review_graph['@graph'][0] ), 'review emits valid consolidated JSON-LD graph' );
$review_node = $review_graph['@graph'][0];
$assert( 'Review' === $review_node['@type'], 'review node has Review type' );
$assert( 'https://lunarafilm.com/author/dalton/' === ( $review_node['author']['url'] ?? '' ), 'review schema includes critic archive URL' );
$assert( 4 === count( $review_node['author']['sameAs'] ?? array() ), 'review schema includes critic sameAs social + Letterboxd URLs' );
$assert( 320 === ( $review_node['wordCount'] ?? 0 ), 'review schema reports wordCount' );
$assert( 3.5 === ( $review_node['reviewRating']['ratingValue'] ?? null ) && 5 === ( $review_node['reviewRating']['bestRating'] ?? null ) && 0 === ( $review_node['reviewRating']['worstRating'] ?? null ), 'review schema uses 0–5 half-star rating scale' );
$assert( 'https://lunarafilm.com/wp-content/uploads/lunara-icon.png' === ( $review_node['publisher']['logo']['url'] ?? '' ), 'review publisher includes logo' );

// 6. Journal NewsArticle JSON-LD.
$GLOBALS['singular_type'] = 'journal';
$GLOBALS['post_id']       = 202;
ob_start();
lunara_output_journal_seo_meta();
$journal_head = (string) ob_get_clean();
preg_match( '/<script type="application\/ld\+json">(.+?)<\/script>/s', $journal_head, $jm );
$journal_graph = isset( $jm[1] ) ? json_decode( $jm[1], true ) : null;
$assert( is_array( $journal_graph ) && isset( $journal_graph['@graph'][0] ), 'journal emits valid consolidated JSON-LD graph' );
$news_node = $journal_graph['@graph'][0];
$assert( 'NewsArticle' === $news_node['@type'], 'journal node has NewsArticle type' );
$assert( 180 === ( $news_node['wordCount'] ?? 0 ), 'journal NewsArticle reports wordCount' );
$assert( 'BreadcrumbList' === ( $journal_graph['@graph'][1]['@type'] ?? '' ), 'journal emits BreadcrumbList' );
$images = array();
foreach ( array( 202, 203, 204 ) as $GLOBALS['post_id'] ) {
	ob_start();
	lunara_output_journal_seo_meta();
	preg_match( '/<script type="application\/ld\+json">(.+?)<\/script>/s', (string) ob_get_clean(), $jm );
	$images[] = json_decode( $jm[1], true )['@graph'][0]['image'] ?? null;
}
$assert( array( array( 'https://lunarafilm.com/wp-content/uploads/still.jpg' ), array( 'https://lunarafilm.com/wp-content/uploads/page-of-203.jpg' ), null ) === $images, 'journal NewsArticle has its own picture, else the one of its page, and never an invented one' );

// 7. Page About template avoids inline background-image and uses full Debrief role names.
$about_src = (string) file_get_contents( dirname( __DIR__ ) . '/page-about.php' ) . file_get_contents( dirname( __DIR__ ) . '/inc/page-sections.php' );
$assert( false === strpos( $about_src, 'background-image:' ), 'page-about.php has no inline background-image' );
$assert( false !== strpos( $about_src, 'Theme Echo, Counter Program, and Career Context' ), 'page-about.php uses full Debrief role names' );

echo "Press credibility runtime passed: {$checks} checks.\n";
