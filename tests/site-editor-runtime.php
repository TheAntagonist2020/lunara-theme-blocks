<?php
/**
 * The Site Editor (inc/site-editor.php, inc/html-slices.php): saved blocks move
 * the sections a PHP template prints, and nothing a reader needs gets lost.
 */

define( 'ABSPATH', __DIR__ );

$GLOBALS['se'] = array( 'admin' => false, 'filters' => array() );

function add_action() {}
function add_filter( $hook, $callback ) { $GLOBALS['se']['filters'][ $hook ] = $callback; }
function __( $text ) { return $text; }
function is_admin() { return $GLOBALS['se']['admin']; }
function wp_unslash( $value ) { return $value; }
function wp_parse_url( $url, $part ) { return parse_url( $url, $part ); }
function rest_get_url_prefix() { return 'wp-json'; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $key ) ); }
function wp_get_theme() { return new class() { public function cache_delete() {} }; }

$_SERVER['REQUEST_URI'] = '/reviews/';
$theme = dirname( __DIR__ );
require $theme . '/inc/html-slices.php';
require $theme . '/inc/site-editor.php';

$checks = 0;
function se_assert( $condition, $message ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

/** The saved blocks, as lunara_page_canvas_sections() returns them. */
function se_saved( ...$html ) {
	return array_map( static function ( $one ) { return array( 'slug' => '', 'html' => $one ); }, $html );
}

// Slices put back together are the same HTML, whatever the article holds.
$article = '<article id="p" class="x lunara-review-single y">' .
	"\n <!-- a </div> in a comment --><header class=\"lunara-review-single-hero\"><h1>T</h1></header>" .
	'<figure class="lunara-review-single-still"><img alt="a > b"></figure>' .
	'<div class="lunara-review-single-body"><p>One<p>Two <br><script>if (a<b) document.write("</div>")</script><div>in</div></div>' .
	'<aside class="ad">Unnamed</aside>' .
	'<section class="lunara-review-related">More</section> </article>';
$page   = '<header>H</header><main id="main">' . $article . '</main><footer>F</footer>';
$root   = lunara_site_editor_templates()['single-review']['root'];
$slices = lunara_html_children( $page, $root );
se_assert( $slices['before'] . $slices['open'] . implode( '', $slices['children'] ) . $slices['close'] . $slices['after'] === $page, 'Slices joined in order are the page, byte for byte.' );
se_assert( 5 === count( $slices['children'] ), 'Scripts, comments and unclosed paragraphs do not break the count.' );
se_assert( null === lunara_html_children( '<main id="main"><div><section></div></section></main>', '<main[^>]*>' ), 'Broken markup gives no answer.' );

$mark = 'lunara_site_editor_mark';

// The shipped order, saved unchanged, prints the page unchanged.
$same = lunara_site_editor_arrange( $page, 'single-review', se_saved( $mark( 'hero' ), $mark( 'still' ), $mark( 'body' ), $mark( 'debrief' ), $mark( 'related' ) ) );
se_assert( str_replace( ' </article>', '</article>', $same ) === str_replace( ' </article>', '</article>', $page ), 'The shipped order prints the shipped page.' );

// Moved, added and removed.
$out = lunara_site_editor_arrange( $page, 'single-review', se_saved( $mark( 'related' ), '<h2>Mine</h2>', $mark( 'hero' ), $mark( 'body' ) ) );
$at  = array_map( static function ( $text ) use ( $out ) { return strpos( $out, $text ); }, array( '<header>H', 'More</section>', '<h2>Mine', '<h1>T', 'One<p>Two', 'Unnamed', '<footer>F' ) );
$sorted = $at;
sort( $sorted );
se_assert( ! in_array( false, $at, true ) && $at === $sorted, 'Sections and added blocks print in the order of the blocks; an unnamed child stays with its neighbour.' );
se_assert( false === strpos( $out, 'review-single-still' ), 'A removed section does not print.' );
se_assert( false === strpos( $out, 'lunara-section:' ), 'No mark reaches the reader.' );

// A real review page: the Site Editor finds the Debrief in both of its forms, moves it, and takes it off the page.
foreach ( array( 'stage' => 'lunara-debrief-stage-section', 'layout' => 'lunara-review-single-debrief-section' ) as $form => $class ) {
	putenv( 'LUNARA_TEST_DEBRIEF=' . $form );
	$review = json_decode( (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/article-layout-runtime.php' ) ), true )['review-normal']['html'];
	$body   = 'class="lunara-review-single-body"';
	se_assert( strpos( $review, $body ) < strpos( $review, $class ), "The {$form} stands below the criticism." );
	$out = lunara_site_editor_arrange( $review, 'single-review', se_saved( $mark( 'hero' ), $mark( 'debrief' ), $mark( 'body' ) ) );
	se_assert( 1 === substr_count( $out, $class ) && strpos( $out, $class ) < strpos( $out, $body ), "The {$form} moves above the criticism." );
	$out = lunara_site_editor_arrange( $review, 'single-review', se_saved( $mark( 'hero' ), $mark( 'body' ) ) );
	se_assert( false === strpos( $out, $class ) && false !== strpos( $out, $body ), "The {$form} can leave the page." );
}

// The criticism can not get lost, and prints once.
$out = lunara_site_editor_arrange( $page, 'single-review', se_saved( $mark( 'hero' ), $mark( 'hero' ) ) );
se_assert( 1 === substr_count( $out, 'One<p>Two' ), 'A template without the criticism still prints it.' );
se_assert( 1 === substr_count( $out, '<h1>T' ), 'A section placed twice prints once.' );

// Text that holds a mark or a pattern is text.
$odd = str_replace( 'One', 'Costs $1 \\0 One', $page );
se_assert( false !== strpos( lunara_site_editor_arrange( $odd, 'single-review', se_saved( $mark( 'body' ) ) ), 'Costs $1 \\0 One' ), 'An article prints exactly as written.' );

// When the sections can not be found, the page stays as it was.
$plain = '<main id="main"><p>No article</p></main>';
se_assert( lunara_site_editor_arrange( $plain, 'single-review', se_saved( $mark( 'body' ) ) ) === $plain, 'An unknown page prints unchanged.' );

// A template with one section holds everything the page prints.
$out = lunara_site_editor_arrange( '<main id="main" class="m"><div>A</div><div>B</div></main>', 'front-page', se_saved( '<h2>Top</h2>', $mark( 'content' ), '<h2>End</h2>' ) );
se_assert( '<main id="main" class="m"><h2>Top</h2><div>A</div><div>B</div><h2>End</h2></main>' === $out, 'Blocks stand above and below the page content.' );

// Header and footer.
$parts = lunara_site_editor_template_parts( array(
	array( 'blockName' => 'core/template-part', 'attrs' => array( 'slug' => 'header-slim' ) ),
	array( 'blockName' => 'core/paragraph', 'attrs' => array() ),
) );
se_assert( array( 'header' => 'header-slim', 'footer' => '' ) === $parts, 'A template names its header; without a footer it has none.' );

$link  = static function ( $label, $url ) { return array( 'blockName' => 'lunara/nav-link', 'attrs' => array( 'label' => $label, 'url' => $url ), 'innerBlocks' => array() ); };
$tree  = array( array( 'blockName' => 'lunara/site-header', 'attrs' => array(), 'innerBlocks' => array(
	array( 'blockName' => 'lunara/header-nav', 'attrs' => array(), 'innerBlocks' => array( $link( 'Reviews', '/reviews/' ), $link( '', '/x/' ), $link( 'Oscars', '/oscars/' ) ) ),
) ) );
se_assert( array( 'Reviews', 'Oscars' ) === array_column( lunara_site_editor_links( $tree, 'lunara/header-nav' ), 'label' ), 'The links come from the blocks, without the unfinished one.' );
se_assert( array() === lunara_site_editor_links( $tree, 'lunara/footer-nav' ), 'The footer does not take the header links.' );

// Visitors get the classic theme; wp-admin and the REST API get the block theme.
se_assert( ! file_exists( $GLOBALS['se']['filters']['theme_file_path']( $theme . '/templates/index.html', 'templates/index.html' ) ), 'A visitor does not see a block theme.' );
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/templates';
se_assert( lunara_site_editor_is_admin_side(), 'The REST API sees the block theme.' );
$_SERVER['REQUEST_URI'] = '/wp-json-news/';
se_assert( ! lunara_site_editor_is_admin_side(), 'An address that only looks like the REST API does not.' );

// Every shipped template file holds each of its sections once, and only those.
foreach ( lunara_site_editor_templates() as $slug => $spec ) {
	$file = $theme . '/templates/' . $slug . '.html';
	se_assert( is_file( $file ), "templates/{$slug}.html exists." );
	preg_match_all( '~wp:lunara/template-section(?: (\{.*?\}))? /-->~', file_get_contents( $file ), $found );
	$names = array_map( static function ( $json ) { return json_decode( $json ?: '{}', true )['section'] ?? 'content'; }, $found[1] );
	sort( $names );
	$expected = array_keys( $spec['sections'] );
	sort( $expected );
	se_assert( $names === $expected, "templates/{$slug}.html holds the sections of its page." );
	se_assert( isset( $spec['sections'][ $spec['required'] ] ), "{$slug} names a section that always prints." );
}

// A section that a later release adds is new, not deleted: it prints in its shipped place.
$body = lunara_site_editor_add_new_sections( $mark( 'grid' ) . $mark( 'hero' ), array( 'hero', 'wall', 'grid', 'extra' ), array( 'hero', 'grid' ) );
se_assert( $mark( 'grid' ) . $mark( 'extra' ) . $mark( 'hero' ) . $mark( 'wall' ) === $body, 'Each new section follows the section that stands before it in the theme.' );
se_assert( $mark( 'grid' ) === lunara_site_editor_add_new_sections( $mark( 'grid' ), array( 'hero', 'grid' ), array( 'hero', 'grid' ) ), 'A section that someone deleted stays away.' );

// Blocks decide what a saved layout prints; a switch decides only for a layout that nobody saved.
class WP_Block_Template { public $source = 'theme'; public $type = 'wp_template'; public $slug = 'archive-journal'; public $content; }
function get_theme_mod( $name, $default ) { return $GLOBALS['se']['mods'][ $name ] ?? $default; }
$GLOBALS['se']['mods'] = array( 'lunara_journal_archive_show_deskbar' => false );
$template              = new WP_Block_Template();
$template->content     = file_get_contents( $theme . '/templates/archive-journal.html' );
$content               = lunara_site_editor_without_hidden( $template )->content;
se_assert( false === strpos( $content, '"deskbar"' ) && false !== strpos( $content, '"toolbar"' ) && false !== strpos( $content, '"grid"' ), 'The editor opens the Journal without the section that a switch hides.' );
se_assert( ! lunara_site_editor_layout_decides(), 'Without a saved layout the switches decide.' );
$GLOBALS['lunara_site_editor_page'] = array();
se_assert( lunara_site_editor_layout_decides(), 'With a saved layout the blocks decide.' );

// Each template shows a page that it is for.
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value; }
function get_post_type_archive_link( $type ) { return home_url( "/{$type}/" ); }
function get_terms( $args ) { return $GLOBALS['se']['terms'][ $args['taxonomy'] ] ?? array(); }
function get_term_link( $term ) { return home_url( "/{$term->slug}/" ); }
$GLOBALS['se']['terms'] = array( 'oscar_pick_category' => array( (object) array( 'slug' => 'best-actor' ) ) );
$shown                  = array_map( 'lunara_site_editor_sample_url', array( 'archive-journal', 'taxonomy-oscar_pick_category', 'taxonomy-empty', 'search' ) );
se_assert( array( 'https://example.test/journal/?lunara-layout=shipped', 'https://example.test/best-actor/?lunara-layout=shipped', 'https://example.test/?lunara-layout=shipped', 'https://example.test/?s=film&lunara-layout=shipped' ) === $shown, 'The template of a race shows the page of a race, and one without a page shows the homepage.' );

echo "site-editor-runtime: {$checks} checks passed\n";
