<?php
/**
 * The page canvas (inc/page-canvas.php): the blocks are the page, in block
 * order, and an archive can never lose its entries.
 */

define( 'ABSPATH', __DIR__ );

class WP_Post {
	public $ID, $post_type, $post_status = 'publish', $post_name, $post_content, $post_parent = 0;
	public function __construct( $id, $type, $name, $content = '', $parent = 0 ) {
		$this->ID = $id; $this->post_type = $type; $this->post_name = $name; $this->post_content = $content; $this->post_parent = $parent;
	}
}
class WP_Embed {}

$GLOBALS['pc'] = array( 'posts' => array(), 'meta' => array(), 'options' => array(), 'archive' => '', 'paged' => false );

function add_action() {}
function add_filter() {}
function __( $text ) { return $text; }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES ); }
function get_post( $id = 0 ) { return $GLOBALS['pc']['posts'][ (int) $id ] ?? null; }
function get_post_field( $field, $id ) { $post = get_post( $id ); return $post ? $post->$field : ''; }
function get_post_ancestors( $post ) { $ids = array(); while ( $post && $post->post_parent ) { $ids[] = $post->post_parent; $post = get_post( $post->post_parent ); } return $ids; }
function get_post_meta( $id, $key ) { return $GLOBALS['pc']['meta'][ $id ][ $key ] ?? ''; }
function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['pc']['meta'][ $id ][ $key ] ); }
function get_option( $key, $default = false ) { return $GLOBALS['pc']['options'][ $key ] ?? $default; }
function get_page_template_slug() { return ''; }
function locate_template( $file ) { return is_file( dirname( __DIR__ ) . '/' . $file ) ? $file : ''; }
function is_preview() { return false; }
function is_paged() { return $GLOBALS['pc']['paged']; }
function is_post_type_archive( $type ) { return $type === $GLOBALS['pc']['archive']; }
function post_password_required() { return false; }
function get_the_title( $id ) { return 'Title ' . $id; }
function do_shortcode( $text ) { return $text; }
function shortcode_unautop( $text ) { return $text; }
function convert_smilies( $text ) { return $text; }
function wptexturize( $text ) { return $text; }
function wp_filter_content_tags( $text ) { return $text; }
function wpautop( $text ) { return '<p>' . trim( $text ) . '</p>'; }
function lunara_home_front_page_id() { return 1; }
function lunara_home_front_page_content( $id ) { return get_post( $id )->post_content; }
function lunara_home_section_block_map() { return array( 'dispatch' => 'lunara/journal-lane', 'featured' => 'lunara/running-order' ); }

/** Top-level blocks are enough here: `<!-- wp:name {"a":1} /-->` or `<!-- wp:name -->html<!-- /wp:name -->`. */
function parse_blocks( $content ) {
	$blocks = array();
	preg_match_all( '#<!-- wp:([a-z/-]+)( \{.*?\})? (?:/-->|-->(.*?)<!-- /wp:\1 -->)#s', $content, $found, PREG_SET_ORDER );
	foreach ( $found as $match ) {
		$blocks[] = array(
			'blockName'   => false === strpos( $match[1], '/' ) ? 'core/' . $match[1] : $match[1],
			'attrs'       => (array) json_decode( trim( $match[2] ?? '' ) ?: '{}', true ),
			'innerHTML'   => $match[3] ?? '',
			'innerBlocks' => array(),
			'innerContent' => isset( $match[3] ) ? array( $match[3] ) : array(),
			'innerBlocks' => array(),
		);
	}
	return $blocks;
}
function render_block( $block ) {
	if ( 'lunara/reviews-archive' === $block['blockName'] ) {
		return lunara_section_reviews_archive( $block['attrs'] );
	}
	return 0 === strpos( $block['blockName'], 'lunara/' ) ? '<section>' . $block['blockName'] . '</section>' : $block['innerHTML'];
}

require dirname( __DIR__ ) . '/inc/page-scenes.php';
require dirname( __DIR__ ) . '/inc/page-scenes-films.php';
require dirname( __DIR__ ) . '/inc/page-canvas.php';

$checks = 0;
function pc_assert( $condition, $message ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$home = '<!-- wp:lunara/journal-lane /--><!-- wp:heading --><h2>Mine</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Words</p><!-- /wp:paragraph --><!-- wp:lunara/home-masthead /-->';
foreach ( array(
	new WP_Post( 1, 'page', 'home', $home ),
	new WP_Post( 2, 'page', 'about', '<!-- wp:lunara/about-hero /-->' ),
	new WP_Post( 3, 'page', 'contact', '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->' ),
	new WP_Post( 4, 'page', 'oscars', 'x' ),
	new WP_Post( 5, 'page', 'guide', 'x', 4 ),
	new WP_Post( 6, 'page', 'deeper', 'x', 5 ),
	new WP_Post( 7, 'page', 'awards-tracker', 'x' ),
	new WP_Post( 8, 'review', 'a-review', 'x' ),
	new WP_Post( 9, 'lunara_canvas', 'reviews', '' ),
) as $post ) {
	$GLOBALS['pc']['posts'][ $post->ID ]                              = $post;
	$GLOBALS['pc']['meta'][ $post->ID ][ LUNARA_PAGE_CANVAS_META ] = true;
}

// Which pages take part.
pc_assert( array( 'home', 'about', 'page' ) === array_map( 'lunara_page_canvas_kind', array( 1, 2, 3 ) ), 'Home, About and a plain page each have a canvas.' );
foreach ( array( 4, 5, 6, 7, 8, 404 ) as $id ) {
	pc_assert( '' === lunara_page_canvas_kind( $id ) && ! lunara_page_canvas_is_active( $id ), "Post {$id} keeps its own system, at any depth, even with the flag set." );
}

// The switch.
pc_assert( lunara_home_canvas_is_active(), 'A page with blocks and the flag is a canvas.' );
$GLOBALS['pc']['meta'][1][ LUNARA_PAGE_CANVAS_META ] = false;
pc_assert( ! lunara_home_canvas_is_active(), 'Turning the flag off returns the fixed layout while the blocks stay.' );
$GLOBALS['pc']['meta'][1][ LUNARA_PAGE_CANVAS_META ] = true;
$GLOBALS['pc']['posts'][3]->post_content = "\n ";
pc_assert( ! lunara_page_canvas_is_active( 3 ), 'An empty page never blanks the public page.' );

// Block order is page order.
$sections = lunara_page_canvas_sections( $home );
pc_assert( array( 'dispatch', '', 'hero' ) === array_column( $sections, 'slug' ), 'Sections print in block order, with the masthead wherever it was dragged.' );
pc_assert( '<div class="lunara-canvas-copy entry-content"><h2>Mine</h2><p>Words</p></div>' === $sections[1]['html'], 'WordPress blocks between two sections share one column.' );
$wide = lunara_page_canvas_sections( '<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --><!-- wp:cover {"align":"full"} --><div>b</div><!-- /wp:cover --><!-- wp:group {"className":"lunara-about-words"} --><div>c</div><!-- /wp:group -->' );
pc_assert( 3 === count( $wide ) && '<div>b</div>' === $wide[1]['html'] && '<div>c</div>' === $wide[2]['html'], 'A full-width block, and a Lunara seat, stand outside the column.' );

// One H1.
$page = lunara_render_page_canvas( 2, 'lunara-about-page' );
pc_assert( 1 === substr_count( $page, '<h1' ) && false !== strpos( $page, 'Title 2' ), 'A page without a heading 1 gets one for screen readers.' );
pc_assert( '' === lunara_page_canvas_missing_h1( '<h1 class="x">Mine</h1>', 'Title' ), 'The page\'s own heading 1 stands alone.' );

// Archives.
$archive = static function ( $attrs ) { return '<main data-attrs="' . esc_attr( json_encode( $attrs ) ) . '">reviews</main>'; };
$layout  = $GLOBALS['pc']['posts'][9];
$GLOBALS['pc']['archive'] = 'review';
pc_assert( $archive( array() ) === lunara_render_archive_canvas( 'review', $archive ), 'An archive without a layout is unchanged.' );
$GLOBALS['pc']['options'][ LUNARA_ARCHIVE_CANVAS_OPTION ] = array( 'review' => 9 );
pc_assert( 'review' === lunara_page_canvas_kind( 9 ), 'The layout post edits its archive.' );
$layout->post_content = '<!-- wp:heading --><h2>Above</h2><!-- /wp:heading --><!-- wp:lunara/reviews-archive {"title":"T"} /--><!-- wp:paragraph --><p>Below</p><!-- /wp:paragraph -->';
$html = lunara_render_archive_canvas( 'review', $archive );
pc_assert( strpos( $html, 'Above' ) < strpos( $html, 'reviews</main>' ) && strpos( $html, 'reviews</main>' ) < strpos( $html, 'Below' ) && 1 === substr_count( $html, 'reviews</main>' ), 'Blocks stand above and below one archive.' );
$GLOBALS['pc']['paged'] = true;
$html = lunara_render_archive_canvas( 'review', $archive );
pc_assert( $archive( array( 'title' => 'T' ) ) === $html, 'Later pages show the archive alone, with its own words.' );
$GLOBALS['pc']['paged'] = false;
$layout->post_content = '<!-- wp:paragraph --><p>Only words</p><!-- /wp:paragraph -->';
$html = lunara_render_archive_canvas( 'review', $archive );
pc_assert( 1 === substr_count( $html, 'reviews</main>' ), 'A layout that lost its archive block still ends with the archive.' );
$GLOBALS['pc']['archive'] = 'journal';
pc_assert( $archive( array() ) === lunara_render_archive_canvas( 'journal', $archive ), 'The Reviews layout never reaches the Journal.' );

// The editor opens on canvas pages only.
pc_assert( lunara_page_canvas_use_block_editor( false, get_post( 1 ) ) && ! lunara_page_canvas_use_block_editor( false, get_post( 8 ) ), 'Canvas pages open the block editor beside the Classic Editor plugin; reviews keep theirs.' );

// The Debrief page opens there as its template prints it, before and after the site has its map of films.
function get_permalink( $id ) { return 'https://example.test/debrief/'; }
function lunara_debrief_method_settings() { return array( 'desk' => array( 'kicker' => 'Dalton Writes' ) ); }
function lunara_connect_films_state() { return $GLOBALS['pc']['map'] ?? array(); }
$GLOBALS['pc']['posts'][20] = new WP_Post( 20, 'page', 'debrief' );
$debrief = lunara_page_canvas_editor_config( 20 );
pc_assert( array( 'lunara/debrief-hero', 'lunara/debrief-constellation', 'lunara/debrief-moves', 'lunara/debrief-why' ) === $debrief['before'] && array( 'lunara/debrief-recent', 'lunara/debrief-next' ) === $debrief['after'] && 'Dalton Writes' === $debrief['words']['kicker'], 'Without the map, the Debrief page has its constellation and its recent Debriefs.' );
$GLOBALS['pc']['map'] = array( 'list' => 'films.json' );
$debrief = lunara_page_canvas_editor_config( 20 );
pc_assert( array( 'lunara/debrief-hero', 'lunara/connect-films', 'lunara/debrief-moves', 'lunara/debrief-why' ) === $debrief['before'] && array( 'lunara/debrief-next' ) === $debrief['after'], 'The map takes the place of both.' );

// On Home the Review Wall prints the Debrief under it, and the ballot ends the page, so the blocks bring both along; but not twice.
const LUNARA_DEBRIEF_WALK_BLOCK = 'lunara/debrief-walk';
const LUNARA_BALLOT_BLOCK       = 'lunara/oscar-ballot';
function lunara_debrief_walk_state() { return $GLOBALS['pc']['walk'] ?? array(); }
function lunara_ballot_is_open() { return $GLOBALS['pc']['ballot'] ?? false; }
function has_block( $name, $id ) { return false !== strpos( get_post( $id )->post_content, "<!-- wp:{$name} " ); }
/** The blocks that the Review Wall brings along, and those at the end of the page. */
function pc_brings() { $config = lunara_page_canvas_editor_config( 1 ); return array( $config['brings']['lunara/running-order'], $config['after'] ); }
pc_assert( array( array(), array() ) === pc_brings(), 'Before the first build and outside the season, the Review Wall stands alone.' );
$GLOBALS['pc']['walk'] = array( 'list' => 'debriefs.json' );
pc_assert( array( array( 'lunara/debrief-walk' ), array() ) === pc_brings(), 'The Review Wall brings the Debrief along.' );
$GLOBALS['pc']['ballot'] = true;
pc_assert( array( array( 'lunara/debrief-walk' ), array( 'lunara/oscar-ballot' ) ) === pc_brings(), 'In the season the ballot ends the page.' );
$GLOBALS['pc']['posts'][1]->post_content .= '<!-- wp:lunara/debrief-walk /--><!-- wp:lunara/oscar-ballot /-->';
pc_assert( array( array(), array() ) === pc_brings(), 'A Home page that holds a block already gets no second one.' );

// The editor gets each block with its fields, and a list to choose from with its choices.
function wp_script_is() { return true; }
function wp_enqueue_script() {}
function wp_localize_script( $handle, $name, $data ) { $GLOBALS['pc']['editor'] = json_decode( json_encode( $data ), true ); }
function lunara_draw_line_choices() { return array( '' => 'The newest', 'Iris Vale' => 'Iris Vale (4 films)' ); }
function lunara_debrief_stage_choices() { return array( '' => 'The newest', '110' => 'Harbor Light' ); }
function lunara_headlines_choices() { return array( '' => 'The newest articles', 'ada-coal' => 'Ada Coal (4)' ); }
require dirname( __DIR__ ) . '/inc/page-blocks.php';
lunara_page_canvas_enqueue_editor();
$line = $GLOBALS['pc']['editor']['blocks']['lunara/draw-your-line'];
pc_assert( array( '' => 'The newest', 'Iris Vale' => 'Iris Vale (4 films)' ) === $line['fields']['whose'][2] && true === $line['home'] && '' !== $line['panel'], 'Draw Your Line offers the directors of the site, also on Home.' );
pc_assert( ! isset( $line['render'] ) && array( 'title', 'description', 'icon', 'group', 'fields' ) === array_keys( $GLOBALS['pc']['editor']['blocks']['lunara/review-wall'] ), 'The editor gets only what it uses.' );

// A page that never had a canvas opens in the editor as the blocks it already shows; the stored page does not change.
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function serialize_block( $block ) {
	$inner = '';
	$next  = 0;
	foreach ( $block['innerContent'] as $piece ) {
		$inner .= null === $piece ? serialize_block( $block['innerBlocks'][ $next++ ] ) : $piece;
	}
	$name = str_replace( 'core/', '', $block['blockName'] ) . ( $block['attrs'] ? ' ' . json_encode( $block['attrs'] ) : '' );
	return '' === $inner ? "<!-- wp:{$name} /-->" : "<!-- wp:{$name} -->{$inner}<!-- /wp:" . strtok( $name, ' ' ) . ' -->';
}
function is_admin() { return $GLOBALS['pc']['admin']; }
function add_post_meta( $id, $key, $value ) { $GLOBALS['pc']['meta'][ $id ][ $key ] = $value; }
class PC_Response {
	public $data;
	public function get_data() { return $this->data; }
	public function set_data( $data ) { $this->data = $data; }
}
$GLOBALS['pc']['posts'][21] = new WP_Post( 21, 'page', 'about', '<!-- wp:paragraph --><p>Mine</p><!-- /wp:paragraph -->' );
$GLOBALS['pc']['posts'][1]  = new WP_Post( 1, 'page', 'home', '<!-- wp:lunara/cinematic-hero /--><!-- wp:lunara/running-order {"surface":"dark"} /--><!-- wp:heading --><h2>Mine</h2><!-- /wp:heading --><!-- wp:lunara/journal-lane /-->' );
unset( $GLOBALS['pc']['meta'][1], $GLOBALS['pc']['film'] );
$open = static function ( $id, $context = 'edit' ) {
	$response       = new PC_Response();
	$response->data = array( 'content' => array( 'raw' => 'stored' ), 'meta' => array( LUNARA_PAGE_CANVAS_META => false ) );
	return lunara_page_canvas_open_as_blocks( $response, get_post( $id ), array( 'context' => $context ) )->data;
};
$GLOBALS['pc']['admin'] = true;
$_GET['post']           = '21';
$about = $open( 21 );
pc_assert( true === $about['meta'][ LUNARA_PAGE_CANVAS_META ], 'The editor sees a page whose blocks are its layout.' );
$order = array_map( static function ( $text ) use ( $about ) { return strpos( $about['content']['raw'], $text ); }, array( 'lunara/about-hero', 'lunara/about-pillars', '<section class="wp-block-group lunara-about-words"><!-- wp:paragraph', 'In Their Words', '<div class="wp-block-group lunara-about-words-body">', '<p>Mine</p>', 'lunara/about-method' ) );
$sorted = $order;
sort( $sorted );
pc_assert( ! in_array( false, $order, true ) && $order === $sorted, 'The sections stand in the order of the page, with the page\'s words in their seat.' );
$_GET['post'] = '1';
$content      = $open( 1 )['content']['raw'];
pc_assert( 0 === strpos( $content, '<!-- wp:lunara/home-masthead /-->' ) && false === strpos( $content, 'cinematic-hero' ) && false !== strpos( $content, '{"surface":"dark"}' ) && 1 === substr_count( $content, 'lunara/journal-lane' ), 'Home opens with its masthead and its own sections, with their settings.' );
pc_assert( 'stored' === $open( 1, 'view' )['content']['raw'] && 'stored' === $open( 21 )['content']['raw'], 'Only the page on the edit screen, in its edit view, is changed.' );
$GLOBALS['pc']['admin'] = false;
pc_assert( 'stored' === $open( 1 )['content']['raw'], 'The REST API tells other programs what is stored.' );
$GLOBALS['pc']['admin'] = true;
lunara_page_canvas_keep_off( get_post( 1 ), array( 'meta' => array( LUNARA_PAGE_CANVAS_META => false ) ) );
pc_assert( 'stored' === $open( 1 )['content']['raw'], 'A page whose blocks were turned off keeps its fixed layout.' );

echo "Page canvas runtime passed: {$checks} checks.\n";
