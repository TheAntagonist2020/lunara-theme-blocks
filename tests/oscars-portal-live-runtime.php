<?php
/**
 * Theme 5.2.0: the live Oscars front page (inc/oscars-portal-live.php).
 *
 * Run: php tests/oscars-portal-live-runtime.php
 *
 * The first part renders the real page-oscars.php (tests/fixtures/oscars-front-page.php):
 * the Wall leads, the long sections close to one line, and the Studio still owns
 * order, visibility and copy. An older plugin or an empty ledger keeps the page
 * as it was. The second part calls the composer for the cases that a public
 * request cannot reach.
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

function lunara_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "Assertion failed: {$message}\n" );
		exit( 1 );
	}
}

/** The page for one case, as a document. */
function lunara_test_page( $case = array() ) {
	$html = (string) shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/fixtures/oscars-front-page.php' ) . ' ' . escapeshellarg( (string) json_encode( $case, JSON_FORCE_OBJECT ) ) . ' 2>&1' );
	lunara_test_assert( false !== strpos( $html, 'id="primary"' ) && false === strpos( $html, 'Fatal error' ) && false === strpos( $html, 'Warning:' ), 'The template renders: ' . substr( $html, 0, 400 ) );
	return $html;
}

/** Text or attributes for an XPath. */
function lunara_test_find( $html, $path ) {
	$document = new DOMDocument();
	@$document->loadHTML( '<?xml encoding="utf-8"?>' . $html ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- HTML5 tags are unknown to libxml.
	$found = array();
	foreach ( ( new DOMXPath( $document ) )->query( $path ) as $node ) {
		$found[] = trim( (string) preg_replace( '/\s+/', ' ', $node->nodeValue ) );
	}
	return $found;
}

$lunara_folds  = '//details/@data-lunara-oscars-fold';
$lunara_opened = '//details[@open]/@data-lunara-oscars-fold';
$lunara_parts  = '//*[@id="primary"]//@data-lunara-site-studio-section';

// 1. The page as it is saved today.
$page = lunara_test_page( array( 'mods' => array( 'lunara_oscars_portal_title' => 'Every nominee & winner.' ) ) );
lunara_test_assert( array( 'Every nominee & winner.' ) === lunara_test_find( $page, '//h1' ), 'The Wall carries the saved title, once, as the only h1.' );
lunara_test_assert( array( 'hero', 'navigator', 'board', 'doors', 'spotlights', 'titles', 'research', 'winners', 'deep-cuts', 'rotating-winners' ) === lunara_test_find( $page, $lunara_parts ), 'Every shown section is on the page once, in the saved order: ' . implode( ', ', lunara_test_find( $page, $lunara_parts ) ) );
lunara_test_assert( array( 'spotlights', 'titles', 'research', 'winners', 'deep-cuts', 'rotating-winners' ) === lunara_test_find( $page, $lunara_folds ), 'The six long sections are closed lines.' );
lunara_test_assert( array( 'spotlights' ) === lunara_test_find( $page, $lunara_opened ), 'Only the first one stands open.' );
$headings = lunara_test_find( $page, '//h2' );
lunara_test_assert( $headings === array_unique( $headings ) && 10 === count( $headings ), 'Every section has one heading: ' . implode( ' | ', $headings ) );
lunara_test_assert( array( '98th Academy Awards', '5 films', '12,056 nominations', '12 winners', '4 records', '36th Academy Awards / 1963' ) === lunara_test_find( $page, '//summary/span' ), 'Every closed line says what is inside.' );
lunara_test_assert( array( 'Latest Ceremony', 'Open Full Ledger', 'Browse Categories' ) === lunara_test_find( $page, '//*[@data-lunara-site-studio-section="hero"]//a' ), 'The three saved buttons stay under the Wall.' );
lunara_test_assert( 1 === count( lunara_test_find( $page, '//*[@data-ledger-wall]' ) ) && 1 === count( lunara_test_find( $page, '//*[@data-ledger-doors]' ) ), 'The Wall and the previews are there once.' );
lunara_test_assert( array( 'Full Ceremony' ) === lunara_test_find( $page, '//details[@data-lunara-oscars-fold="winners"]//*[contains(@class,"lunara-section-link")]' ), 'A section keeps the link of its header.' );
lunara_test_assert( 1 === preg_match( '~<nav class="lunara-pillar-desk">.*?</nav>\s*</div>\s*$~s', $page ), 'The way to Journal and Reviews closes the page.' );
$doors = lunara_test_find( $page, '//a[contains(@class,"lunara-oscars-portal-link-card")]' );
$scene = lunara_test_find( $page, '//a[contains(@class,"lunara-oscars-portal-link-card")]/*[1][@class="lunara-card-still"][.//img[contains(@sizes,"vw")]]' );
lunara_test_assert( 4 === count( $doors ) && 4 === count( array_unique( $scene ) ), 'Each link card opens with a film still of its own: ' . implode( ', ', $scene ) );
lunara_test_assert( 1 === count( lunara_test_find( $page, '//nav[@class="lunara-pillar-desk"]//*[@class="lunara-card-still"]' ) ), 'The way on has its pictures here.' );
$around = array( '(//*[contains(@class,"lunara-frames-day")]/preceding::*/@data-lunara-site-studio-section)[last()]', '(//*[contains(@class,"lunara-frames-day")]/following::*/@data-lunara-site-studio-section)[1]' );
lunara_test_assert( array( array( 'doors' ), array( 'spotlights' ) ) === array( lunara_test_find( $page, $around[0] ), lunara_test_find( $page, $around[1] ) ), 'The fact of the day stands between the link cards and the first closed line.' );
lunara_test_assert( 37 === count( lunara_test_find( $page, '//img[@sizes="auto, (max-width: 600px) 96px, 240px"]' ) ), 'The posters in the rows declare the width that they have there.' );

// The records of the plugin take turns: 4 each day, and the first follows the last.
$records = static function ( $day ) {
	$page = lunara_test_page( array( 'day' => $day ) );
	return array( lunara_test_find( $page, '//*[contains(@class,"lunara-oscars-portal-fact-card")]' ), lunara_test_find( $page, '//*[contains(@class,"lunara-oscars-portal-fact-card")]/@href' ) );
};
lunara_test_assert( array( array( 'Record 9 9 wins Film 9 & others', 'Record 10 10 wins Film 10 & others', 'Record 1 1 wins Film 1 & others', 'Record 2 2 wins Film 2 & others' ), array( 'https://example.test/oscars/record-9/', 'https://example.test/oscars/record-10/', 'https://example.test/oscars/record-1/', 'https://example.test/oscars/record-2/' ) ) === $records( 358 ), 'Each record says the words of the plugin and opens its page: ' . json_encode( $records( 358 ) ) );
lunara_test_assert( 'Record 10 10 wins Film 10 & others' === $records( 359 )[0][0], 'The next day starts with the next record.' );

// Without them (Oscars Ledger 2.13 or older) the page counts what it knows.
$page = lunara_test_page( array( 'counts' => false ) );
lunara_test_assert( array( 'spotlights', 'titles', 'research', 'winners', 'rotating-winners' ) === lunara_test_find( $page, $lunara_folds ) && array( '12,138 nominations' ) === lunara_test_find( $page, '//details[@data-lunara-oscars-fold="research"]/summary/span' ), 'No records means no section, and the total is the number of rows.' );

// 2. The Studio stays the owner of order and visibility.
$page = lunara_test_page( array( 'mods' => array( 'lunara_oscars_show_spotlights' => false, 'lunara_oscars_show_portal_links' => false ), 'options' => array( 'lunara_oscars_portal_studio' => array( 'section_order' => array( 'winners', 'hero', 'titles', 'board', 'research' ) ) ) ) );
lunara_test_assert( array( 'winners', 'hero', 'titles', 'board', 'research', 'deep-cuts', 'rotating-winners' ) === lunara_test_find( $page, $lunara_parts ), 'A saved order and hidden sections stand: ' . implode( ', ', lunara_test_find( $page, $lunara_parts ) ) );
lunara_test_assert( array( 'winners' ) === lunara_test_find( $page, $lunara_opened ), 'The first section that shows stands open.' );
$lists = array();
foreach ( array( 1, 2, 3 ) as $n ) {
	$lists[] = count( lunara_test_find( $page, '(//*[@class="lunara-oscars-folds"])[' . $n . ']/details' ) );
}
lunara_test_assert( array( 1, 1, 3 ) === $lists, 'Only neighbours share a list.' );
lunara_test_assert( array() === lunara_test_find( $page, '//*[@data-ledger-doors]' ), 'The previews go with the Quick Start section, like the navigator before them.' );

// 3. The address of the research table opens the research section.
lunara_test_assert( array( 'research' ) === lunara_test_find( lunara_test_page( array( 'query' => array( 'view' => 'table' ) ) ), $lunara_opened ), 'The table view opens its section, and only that one.' );
lunara_test_assert( array( 'spotlights' ) === lunara_test_find( lunara_test_page( array( 'query' => array( 'view' => 'table' ), 'mods' => array( 'lunara_oscars_show_research' => false ) ) ), $lunara_opened ), 'A hidden section cannot be the open one.' );

// 4. In the season the board is a ballot, in the same place and with the same name.
$page = lunara_test_page( array( 'ballot' => true ) );
lunara_test_assert( array( 'hero', 'navigator', 'board', 'doors', 'spotlights', 'titles', 'research', 'winners', 'deep-cuts', 'rotating-winners' ) === lunara_test_find( $page, $lunara_parts ), 'The Studio still owns the place.' );
lunara_test_assert( array( 'Your Oscar ballot' ) === lunara_test_find( $page, '//*[@data-lunara-site-studio-section="board"]//h2' ) && 1 === substr_count( $page, 'id="oscars-board"' ) && false === strpos( $page, 'lunara-oscars-board-row' ), 'The ballot stands there alone, and the links to the board find it.' );

// 5. Without the live views the page is what it was.
$old = lunara_test_page( array( 'live' => false ) );
lunara_test_assert( $old === lunara_test_page( array( 'empty' => true ) ), 'An empty ledger gets the same page as an older plugin.' );
lunara_test_assert( 4 === count( lunara_test_find( $old, '//a[contains(@class,"lunara-oscars-portal-link-card")]' ) ) && array() === lunara_test_find( $old, '//*[@class="lunara-card-still"]' ), 'Without stills the four link cards keep their words and get no empty frame.' );
lunara_test_assert( array() === lunara_test_find( $old, '//details' ) && 1 === count( lunara_test_find( $old, '//section[contains(@class,"lunara-oscars-portal-hero")]' ) ) && 1 === count( lunara_test_find( $old, '//nav[contains(@class,"lunara-oscars-navigator")]' ) ) && false === strpos( $old, 'is-rail' ) && false === strpos( $old, ' 240px' ), 'An older plugin keeps the old hero, the navigator, the open sections and their poster widths.' );

// ---------------------------------------------------------------------------
// The composer and its files alone.
// ---------------------------------------------------------------------------
$GLOBALS['t'] = array( 'portal' => true, 'visible' => array(), 'views' => array() );
function add_action() {}
function apply_filters( $hook, $value ) { return $value; }
function is_admin() { return false; }
function is_feed() { return false; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function lunara_is_oscars_portal_route() { return $GLOBALS['t']['portal']; }
function lunara_oscars_portal_studio_get_public_config() { return array( 'section_visibility' => $GLOBALS['t']['visible'] ); }
function lunara_render_pillar_desk() { return '[desk]'; }
class AAT_Ledger_Live {
	public static function wall( $args = array() ) { return '<h1>' . esc_html( $args['heading'] ?? 'Own title' ) . '</h1>'; }
	public static function doors() { return '[doors]'; }
	public static function enqueue_view( $view ) { $GLOBALS['t']['views'][] = $view; }
}
require ABSPATH . 'inc/oscars-portal-live.php';

$section = static function ( $title ) {
	return '<section class="lunara-home-section"><div class="lunara-home-section-header"> <div> <p class="lunara-home-section-kicker">K</p> <h2 class="lunara-home-section-title">' . $title . '</h2> </div> </div><p>' . $title . ' body</p></section>';
};
$markup = array( 'hero' => '<section>old hero</section>', 'titles' => $section( 'One' ), 'winners' => $section( 'Two' ), 'deep-cuts' => '<section><h2>No shared header</h2></section>' );

// 6. A private preview shows everything: the Studio's preview script stops every click.
$live = implode( '', lunara_oscars_portal_live_compose( $markup, array( 'preview' => true ) ) );
lunara_test_assert( 2 === substr_count( $live, ' open>' ) && 2 === substr_count( $live, '<details' ), 'A private preview opens every section.' );
lunara_test_assert( 1 === substr_count( $live, '<h2>No shared header</h2>' ), 'A section without the shared header stays as it is.' );
lunara_test_assert( false === strpos( $live, 'lunara-home-section-kicker' ), 'The small line above a heading goes away with it.' );
lunara_test_assert( false === strpos( $live, 'lunara-home-section-header' ), 'An empty header leaves no box.' );

// 7. Copy is escaped, and an empty title leaves the Wall its own.
$live = implode( '', lunara_oscars_portal_live_compose( $markup, array( 'title' => '<b>T</b>', 'kicker' => '"K" & <i>', 'lines' => array( 'titles' => '<u>5</u>' ) ) ) );
lunara_test_assert( false === strpos( $live, '<b>' ) && false === strpos( $live, '<i>' ) && false === strpos( $live, '<u>' ) && false !== strpos( $live, '&lt;b&gt;T' ) && false !== strpos( $live, '&lt;u&gt;5' ), 'The saved words are text, never markup.' );
lunara_test_assert( false !== strpos( implode( '', lunara_oscars_portal_live_compose( $markup, array() ) ), '<h1>Own title</h1>' ), 'Without a saved title the Wall uses its own.' );

// 8. The desk moved out of the old hero, so it goes with the hero.
unset( $markup['hero'] );
lunara_test_assert( false === strpos( implode( '', lunara_oscars_portal_live_compose( $markup, array() ) ), '[desk]' ), 'A page without the hero has no desk either.' );

// 9. The files load for what shows, on the portal only.
lunara_oscars_portal_live_assets();
lunara_test_assert( array( 'wall', 'doors' ) === $GLOBALS['t']['views'], 'The Wall and the previews load their files.' );
$GLOBALS['t']['views'] = array(); $GLOBALS['t']['visible'] = array( 'hero' => false, 'navigator' => true );
lunara_oscars_portal_live_assets();
lunara_test_assert( array( 'doors' ) === $GLOBALS['t']['views'], 'A hidden Wall loads nothing.' );
$GLOBALS['t']['views'] = array(); $GLOBALS['t']['portal'] = false;
lunara_oscars_portal_live_assets();
lunara_test_assert( array() === $GLOBALS['t']['views'], 'Other pages load nothing.' );

echo "oscars-portal-live-runtime: all assertions passed.\n";
