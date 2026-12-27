<?php
/**
 * Behavior contract for the pages that show films as stills: the build of their files (inc/frames.php), the
 * colors (inc/frames-colors.php), the Oscar facts (inc/oscar-facts.php), and what each page prints
 * (inc/frames-pages.php). The site is tests/frames-fixture.php.
 */

declare( strict_types=1 );

require __DIR__ . '/frames-fixture.php';

$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL: {$message}\n  got:      " . json_encode( $actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n  expected: " . json_encode( $expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
		exit( 1 );
	}
}
function yes( $value, string $message ): void { same( (bool) $value, true, $message ); }

/** Text or attributes for an XPath. */
function find( string $html, string $path ): array {
	$document = new DOMDocument();
	@$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- HTML5 tags are unknown to libxml.
	$found = array();
	foreach ( ( new DOMXPath( $document ) )->query( $path ) as $node ) {
		$found[] = trim( (string) preg_replace( '/\s+/', ' ', $node->nodeValue ) );
	}
	return $found;
}
/** An element with a class of these pages, for find(). */
function part( string $name ): string { return "//*[contains(concat(' ', normalize-space(@class), ' '), ' lunara-frames-{$name} ')]"; }

function files(): array {
	$names = array_map( 'basename', array_filter( (array) glob( $GLOBALS['site']['folder'] . '/lunara-frames/*' ), 'is_file' ) );
	return array_values( array_diff( $names, array( 'colors.json' ) ) );
}
function listed( string $what ): array { return json_decode( file_get_contents( $GLOBALS['site']['folder'] . '/lunara-frames/' . lunara_frames_state()[ $what ] ), true ); }
/** @return int|false Seconds until the planned build. */
function planned() { return isset( $GLOBALS['site']['planned'][ LUNARA_FRAMES_EVENT ] ) ? $GLOBALS['site']['planned'][ LUNARA_FRAMES_EVENT ] - time() : false; }
function forget(): void { $GLOBALS['site']['planned'] = array(); }

register_shutdown_function(
	static function () {
		$folder = sys_get_temp_dir() . '/lunara-frames-' . getmypid();
		foreach ( is_dir( $folder ) ? new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) : array() as $file ) {
			$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
		}
		is_dir( $folder ) && rmdir( $folder );
	}
);
$fresh = $GLOBALS['site'];

// 1. The colors of a still.
$plain = static function ( array $color, int $bar = 0 ) {
	$image = imagecreatetruecolor( 300, 169 );
	imagefill( $image, 0, 0, imagecolorallocate( $image, ...$color ) );
	if ( $bar ) {
		imagefilledrectangle( $image, 0, 0, 299, $bar - 1, 0 );
		imagefilledrectangle( $image, 0, 169 - $bar, 299, 168, 0 );
	}
	return $image;
};
$near = static fn( string $hex, array $color ) => max( array_map( static fn( $one, $two ) => abs( hexdec( $one ) - $two ), str_split( $hex, 2 ), $color ) ) < 5;
$red  = lunara_still_colors( $plain( array( 200, 40, 30 ) ) );
yes( array( 1, 100 ) === array( count( $red['colors'] ), $red['shares'][0] ) && $near( $red['colors'][0], array( 200, 40, 30 ) ) && $near( $red['key'], array( 200, 40, 30 ) ), 'A still of one color has that color' );
same( array_diff_key( lunara_still_colors( $plain( array( 200, 40, 30 ), 24 ) ), array( 'light' => 0 ) ), array_diff_key( $red, array( 'light' => 0 ) ), 'The black bars of a wide film are not a color of it' );
same( lunara_still_without_bars( $plain( array( 200, 40, 30 ), 24 ) ), array( 0, 24, 300, 121 ), 'They end where the picture begins' );
$kinds = array_map( static fn( $color ) => lunara_still_colors( $plain( $color ) )['kind'], array( array( 200, 40, 30 ), array( 236, 236, 236 ), array( 120, 121, 120 ), array( 8, 9, 10 ) ) );
same( $kinds, array( 'hue', 'white', 'grey', 'night' ), 'A still without a color is white, grey or dark' );
$two = $plain( array( 30, 60, 160 ) );
imagefilledrectangle( $two, 0, 0, 99, 168, imagecolorallocate( $two, 230, 180, 40 ) );
$two = lunara_still_colors( $two );
yes( array( 67, 33 ) === $two['shares'] && $near( $two['colors'][0], array( 30, 60, 160 ) ) && $near( $two['colors'][1], array( 230, 180, 40 ) ), 'The colors go from dark to light, each with its share' );

$hues  = array();
$tones = array();
for ( $hue = 0; $hue < 360; $hue += 12 ) {
	$of                        = static fn( $turn ) => (int) round( 255 * ( .1 + .8 * max( 0, min( 1, abs( fmod( $hue / 60 + $turn, 6 ) - 3 ) - 1 ) ) ) );
	$hues[ "hue {$hue}" ]      = lunara_still_colors( $plain( array( $of( 0 ), $of( 4 ), $of( 2 ) ) ) );
	$tones[ "hue {$hue}" ]     = lunara_still_tone( $hues[ "hue {$hue}" ]['key'] );
}
$order = lunara_stills_by_color( array( 'dark' => lunara_still_colors( $plain( array( 8, 9, 10 ) ) ), 'grey' => lunara_still_colors( $plain( array( 120, 120, 120 ) ) ), 'white' => lunara_still_colors( $plain( array( 236, 236, 236 ) ) ) ) + $hues, 1 );
same( array_slice( $order, -3 ), array( 'white', 'grey', 'dark' ), 'After the hues come the white, the grey and the dark stills' );
$turns = array_map( static fn( $name ) => (int) substr( $name, 4 ), array_slice( $order, 0, 30 ) );
$steps = array_map( static fn( $one, $two ) => ( $two - $one + 360 ) % 360, array_slice( $turns, 0, -1 ), array_slice( $turns, 1 ) );
same( array_unique( $steps ), array( 12 ), 'The hues go once around the circle' );

/** How well words can be read on a ground. */
$contrast = static function ( string $one, string $two ): float {
	$shine = array_map( static fn( $hex ) => .05 + array_sum( array_map( static fn( $part, $weight ) => $weight * ( ( hexdec( $part ) / 255 <= .04045 ) ? hexdec( $part ) / 255 / 12.92 : ( ( hexdec( $part ) / 255 + .055 ) / 1.055 ) ** 2.4 ), str_split( $hex, 2 ), array( .2126, .7152, .0722 ) ) ), array( $one, $two ) );
	return max( $shine ) / min( $shine );
};
foreach ( $tones + array( 'grey' => lunara_still_tone( '7a7a7a' ) ) as $name => $tone ) {
	$words = $tone['bright'] ? '050b12' : 'f4efe3';
	yes( $contrast( $words, $tone['tone'] ) >= 4.5 && $contrast( $tone['soft'], $tone['tone'] ) >= 4.5, "{$name}: the words beside the still can be read, the quiet ones too" );
}
$bright = array_keys( array_filter( array_column( $tones, 'bright' ) ) );
yes( $bright && count( $bright ) < 8 && range( $bright[0], end( $bright ) ) === $bright && in_array( 5, $bright, true ), 'Yellow stays bright, and the words on it are dark' );
same( lunara_still_tone( '7a7a7a' )['tone'], '0f1d2e', 'A still without a color stands beside the navy of the site' );

// 2. The build.
same( array( lunara_frames_state(), lunara_frames_ready(), lunara_frames_file( 'films' ), lunara_frames_list( 'films' ), lunara_render_oscar_fact_of_day() ), array( array(), false, '', array(), '' ), 'Before the first build nothing is there' );
$state = frames_build();
$films = listed( 'films' );
$list  = array_column( $films['list'], null, 'id' );
same( array( $state['format'], $state['count'], $state['told'], $state['rows'] ), array( LUNARA_FRAMES_FORMAT, 44, 9, 3 ), 'It counts the films, the facts and the rows of the sheet' );
same( files(), array_map( static fn( $what ) => $state[ $what ], array( 'facts', 'films', 'others', 'soft', 'sheet', 'fine' ) ), 'Its files are the ones that it names' );
same( planned(), false, 'Everything is there, so no other build is planned' );
same( array( count( $GLOBALS['site']['fetched'] ), array_unique( $GLOBALS['site']['fetched'] ) ), array( count( lunara_frames_known( $fresh['folder'] . '/lunara-frames' ) ), $GLOBALS['site']['fetched'] ), 'Each still was fetched one time' );
yes( ! preg_grep( '#^https://(?:image\.tmdb\.org/t/p/w300/|i0\.wp\.com/example\.test/.*w=300|example\.test/wp-content/uploads/.*w=300)#', $GLOBALS['site']['fetched'], PREG_GREP_INVERT ), 'As a small copy' );

$row = $list[103];
same( array_intersect_key( $row, array_flip( array( 'id', 'who', 'film', 'take', 'year', 'by', 'score', 'url', 'line' ) ) ), array( 'id' => 103, 'who' => 1, 'film' => 'Sonny', 'take' => 'Line 2', 'year' => 2025, 'by' => 'Ada Coal', 'score' => 4, 'url' => '/reviews/entry-103/', 'line' => 'The first line about Sonny.' ), 'A film has its words' );
same( array( $list[107]['by'], $list[109]['score'], $list[110]['year'], $list[113]['film'], $list[113]['take'], $list[113]['line'], $list[114]['who'] ), array( 'Ben Holm and Cora Holm', 0, 0, 'The “Long” Corridor & Co', 'A Loud Line', '', 2 ), 'Two directors have an "and" between them, what a review does not say is empty, signs of HTML are words, and a long first paragraph stays in the review' );
$chosen = lunara_frames_chosen();
$first  = $chosen['tours']['score'][0];
foreach ( array( 121, 124, 127, 130 ) as $id ) {
	$point = $chosen['points'][ pathinfo( $list[ $id ]['still'], PATHINFO_FILENAME ) ];
	same( array( $list[ $id ]['x'], $list[ $id ]['y'] ), array_map( static fn( $part ) => round( $part, 2 ), $point ), "The point of still {$id} that has to stay in view" );
}
same( array( $list[120]['still'], $list[120]['x'], $list[120]['y'] ), array( '/still-120.jpg', .5, .3 ), 'Another one is seen a little above its middle' );
$shown = static fn( $id ) => basename( lunara_frames_scene( $id, $list[120]['tt'] )['src'] );
$GLOBALS['site']['scenes'][ $list[120]['tt'] ] = '/scene.jpg';
same( $shown( 120 ), 'scene.jpg', 'The scene that was chosen for a film goes before an address in its review' );
$GLOBALS['site']['banners'][120] = 501;
same( $shown( 120 ), 'still-120.jpg', 'What the review holds as an upload stays' );
foreach ( $chosen['second'] as $id => $still ) {
	same( array( $shown( $id ), isset( $chosen['points'][ basename( $still, '.jpg' ) ] ) ), array( basename( $still ), true ), "Review {$id} has another scene on a wall than at its top, with a main point" );
}
$GLOBALS['site']['scenes']  = $fresh['scenes'];
$GLOBALS['site']['banners'] = array();
yes( false !== strpos( $list[108]['still'], 'example.test/wp-content/uploads/wide-108.jpg' ) && false !== strpos( $list[108]['still'], '{width}' ), 'An upload has its address, open for any width' );
same( array( $list[107]['still'], $list[107]['cell'], $list[107]['k'] ), array( '', -1, '0f1d2e' ), 'A review without a still has no window, and the navy of the site' );

$scores = array_column( $films['list'], 'score' );
$sorted = $scores;
rsort( $sorted );
same( $scores, $sorted, 'The best score comes first' );
$known = lunara_frames_known( $fresh['folder'] . '/lunara-frames' );
$fours = array_filter( $films['list'], static fn( $film ) => 4 === $film['score'] );
same( array_column( $fours, 'id' ), lunara_stills_by_color( array_map( static fn( $film ) => $known[ $film['still'] ], array_column( $fours, null, 'id' ) ), 5 ), 'Films with one score stand in the order of their colors' );
$places = array_column( $films['list'], 'o' );
sort( $places );
same( $places, range( 0, 43 ), 'Each film also has its place when all of them go by color' );
$windows = array_filter( array_column( $films['list'], 'cell' ), static fn( $cell ) => $cell >= 0 );
same( array_values( $windows ), array_values( array_diff( range( 0, 43 ), array( array_search( 107, array_column( $films['list'], 'id' ), true ) ) ) ), 'The windows go in the order of the list' );
same( $films['years'], array( 1958 => '/review-year/1958/', 1984 => '/review-year/1984/', 1997 => '/review-year/1997/', 2004 => '/review-year/2004/', 2016 => '/review-year/2016/', 2021 => '/review-year/2021/', 2024 => '/review-year/2024/', 2025 => '/review-year/2025/', 2026 => '/review-year/2026/' ), 'Each year with a film has its page, the oldest first' );
foreach ( array( 'sheet' => 1, 'fine' => 2 ) as $what => $size ) {
	$sheet                            = imagecreatefromstring( file_get_contents( $fresh['folder'] . '/lunara-frames/' . $state[ $what ] ) );
	list( $width, $height, $columns ) = $films['cell'];
	same( array( imagesx( $sheet ), imagesy( $sheet ) ), array( $size * $width * $columns, $size * $height * $films['rows'] ), "{$what}: all windows are on it" );
	foreach ( array( 103, 108, 120, 144 ) as $id ) {
		$cell   = $list[ $id ]['cell'];
		$middle = imagecolorat( $sheet, (int) ( $size * $width * ( $cell % $columns + ( 108 === $id ? .85 : .5 ) ) ), (int) ( $size * $height * ( intdiv( $cell, $columns ) + .3 ) ) );
		$is     = frames_color( basename( parse_url( $list[ $id ]['still'], PHP_URL_PATH ) ) );
		yes( max( abs( ( $middle >> 16 & 255 ) - $is[0] ), abs( ( $middle >> 8 & 255 ) - $is[1] ), abs( ( $middle & 255 ) - $is[2] ) ) < 34, "{$what}: the window of film {$id} shows its still" );
	}
}
$soft = lunara_frames_list( 'soft' );
$need = array_unique( array_filter( array_merge( array_column( $films['list'], 'still' ), array_column( array_merge( ...array_column( listed( 'facts' )['list'], 'cuts' ) ), 'still' ) ) ) );
same( array( array_diff( $need, array_keys( $soft ) ), array_diff( array_keys( $soft ), $need ) ), array( array(), array() ), 'Each still of a film and of a fact also is there as a very small picture, for the page itself' );
yes( max( array_map( 'strlen', $soft ) ) < 1000, 'It adds less than 1 KB to a page' );
foreach ( array( 103, 120, 144 ) as $id ) {
	$tiny   = imagecreatefromstring( base64_decode( explode( ',', $soft[ $list[ $id ]['still'] ] )[1] ) );
	$middle = imagecolorat( $tiny, 24, 8 );
	$is     = frames_color( basename( $list[ $id ]['still'] ) );
	same( array( imagesx( $tiny ), imagesy( $tiny ) ), array( 48, 27 ), "The very small picture of film {$id} has the shape of its still" );
	yes( max( abs( ( $middle >> 16 & 255 ) - $is[0] ), abs( ( $middle >> 8 & 255 ) - $is[1] ), abs( ( $middle & 255 ) - $is[2] ) ) < 34, "And its color, film {$id}" );
}
$others = listed( 'others' )['list'];
same( array_map( static fn( $film ) => array( $film['tt'], $film['film'], $film['year'], $film['noms'], $film['wins'], $film['still'] ), $others ), array( array( 'tt9900001', 'Harbor of Kings', 1959, 11, 7, '/kings.jpg' ), array( 'tt9900002', 'A Bell for "Rosa"', 1987, 5, 0, '/rosa.jpg' ), array( 'tt9900003', 'A Film Without a Scene', 1932, 4, 2, '/tt9900003-poster.jpg' ) ), 'A film of the ledger is there when it has a scene or a poster, and no review' );
same( array_map( static fn( $film ) => $film['whole'] ?? 0, $others ), array( 0, 0, 1 ), 'A poster stands whole. The picture that nobody chose is not there: it can be a photo from the set' );

// 3. Another build, and what it does again.
$before = $GLOBALS['site']['stored'];
same( array_diff_key( frames_build(), array( 'time' => 0 ) ), array_diff_key( $state, array( 'time' => 0 ) ), 'Without a change the files stay' );
same( $GLOBALS['site']['fetched'], array(), 'And no still is fetched again' );
$old = glob( $fresh['folder'] . '/lunara-frames/thumbs/' . md5( '/still-120.jpg' ) );
$GLOBALS['site']['posts'][120]['still']['src'] = 'https://image.tmdb.org/t/p/w1280/new-120.jpg';
$new = frames_build();
same( $GLOBALS['site']['fetched'], array( 'https://image.tmdb.org/t/p/w300/new-120.jpg' ), 'A review with a new still needs one picture' );
same( array( count( $old ), is_file( $old[0] ) ), array( 1, false ), 'The small copy of the old one goes' );
yes( $new['films'] !== $state['films'] && $new['sheet'] !== $state['sheet'] && $new['facts'] === $state['facts'], 'A file with other content has another name, so no cache shows an old one' );
yes( in_array( $state['films'], files(), true ), 'The old file stays for a page that a cache still has' );
touch( $fresh['folder'] . '/lunara-frames/' . $state['films'], time() - 8 * DAY_IN_SECONDS );
$GLOBALS['site']['posts'][120]['title'] = 'Silver Tongue &#8211; Another line';
frames_build();
yes( ! in_array( $state['films'], files(), true ), 'After a week it goes' );
$GLOBALS['site']['posts'] = $fresh['posts'];
$state                    = frames_build();
$known                    = lunara_frames_known( $fresh['folder'] . '/lunara-frames' );
unset( $known['/still-120.jpg']['soft'] );
lunara_frames_known( $fresh['folder'] . '/lunara-frames', $known );
$state = frames_build();
same( array( isset( lunara_frames_list( 'soft' )['/still-120.jpg'] ), $GLOBALS['site']['fetched'] ), array( true, array() ), 'A still whose very small picture is lost gets it again, from its small copy' );

// 4. A build that can not come to its end.
$again = static function ( array $changes ) use ( $fresh ): array {
	foreach ( glob( $fresh['folder'] . '/lunara-frames/thumbs/*' ) as $file ) {
		unlink( $file );
	}
	unlink( $fresh['folder'] . '/lunara-frames/colors.json' );
	$GLOBALS['site']['options'] = $fresh['options'];
	$GLOBALS['site']            = array_merge( $GLOBALS['site'], $changes );
	return frames_build();
};
same( array_keys( $again( array( 'seconds' => 0 ) ) ), array( 'format', 'time', 'versions' ), 'When the time is over, a page keeps what it had' );
yes( planned() > 0 && planned() <= 60, 'And the build goes on a minute later' );
$GLOBALS['site']['seconds'] = 60;
same( array_diff_key( frames_build(), array( 'time' => 0 ) ), array_diff_key( $state, array( 'time' => 0 ) ), 'It ends with the same files' );
$lost = $again( array( 'refuse' => 3 ) );
yes( isset( $lost['films'], $lost['facts'] ) && planned() > DAY_IN_SECONDS - 60, 'Stills that did not come do not stop the others, and are asked for again a day later' );
$again( array( 'refuse' => 1000 ) );
same( count( $GLOBALS['site']['fetched'] ), 5 + 5 + 3, 'A server that says no 5 times in a row is left in peace: for the facts, for the films, and for the 3 of the ledger' );
same( array_unique( array_column( listed( 'films' )['list'], 'cell' ) ), array( -1 ), 'Then the films have no windows' );
$GLOBALS['site']['refuse'] = 0;
set_transient( 'lunara_frames_busy', 1, 300 );
frames_build();
same( array( $GLOBALS['site']['fetched'], planned() ), array( array(), 60 ), 'Two builds never run at the same time' );
delete_transient( 'lunara_frames_busy' );
$state = $again( array() );

// 5. When a build is planned.
$plans = static function ( callable $change ) {
	forget();
	$change();
	return planned();
};
$post = static fn( $id ) => get_post( $id );
same( array( $plans( static fn() => lunara_frames_on_status( 'publish', 'draft', $post( 101 ) ) ), $plans( static fn() => lunara_frames_on_status( 'trash', 'publish', $post( 31361 ) ) ), $plans( static fn() => lunara_frames_on_delete( 101, $post( 101 ) ) ) ), array( 60, 60, 60 ), 'A review or a fact that is published, changed or taken down brings a new build' );
same( array( $plans( static fn() => lunara_frames_on_status( 'draft', 'auto-draft', $post( 101 ) ) ), $plans( static fn() => lunara_frames_on_status( 'publish', 'draft', $post( 301 ) ) ), $plans( static fn() => lunara_frames_on_delete( 301, $post( 301 ) ) ) ), array( false, false, false ), 'A draft or an article does not' );
$meta = static fn( $key, $id = 101 ) => $plans( static fn() => lunara_frames_on_meta( 1, $id, $key ) );
same( array_map( $meta, array( '_lunara_score', '_lunara_tmdb_backdrop_url', '_thumbnail_id', '_lunara_fact_image_id', '_edit_lock', '_lunara_word_count' ) ), array( 60, 60, 60, 60, false, false ), 'So does a field that the files hold' );
same( $meta( '_lunara_score', 301 ), false, 'Of a review or a fact only' );
same( $plans( 'lunara_frames_ensure' ), false, 'A build of today is enough' );
$GLOBALS['site']['version'] = '5.21.0';
same( $plans( 'lunara_frames_ensure' ), 0, 'A new version can bring other stills' );
$GLOBALS['site']['version'] = '5.20.0';
$GLOBALS['site']['options'][ LUNARA_FRAMES_OPTION ]['time'] = time() - DAY_IN_SECONDS - 5;
same( $plans( 'lunara_frames_ensure' ), 0, 'A day later there is another one' );
$GLOBALS['site']['options'][ LUNARA_FRAMES_OPTION ] = array( 'format' => 0 ) + $state;
same( array( lunara_frames_state(), $plans( 'lunara_frames_ensure' ) ), array( array(), 0 ), 'Files of an older form do not count' );
$GLOBALS['site']['options'][ LUNARA_FRAMES_OPTION ] = $state;
$GLOBALS['site']['planned'][ LUNARA_FRAMES_EVENT ]  = time() + DAY_IN_SECONDS;
lunara_frames_schedule();
same( planned(), 60, 'A change does not wait for the next try of a still' );

// 6. The Oscar facts.
$facts = listed( 'facts' )['list'];
$fact  = array_column( $facts, null, 'id' );
same( array_column( $facts, 'id' ), array( 40003, 40002, 40001, 31361, 31356, 31340, 31338, 31311, 31310 ), 'The newest one comes first' );
same( array_map( static fn( $id ) => array( $fact[ $id ]['mark'], $fact[ $id ]['hook'], count( $fact[ $id ]['cuts'] ) ), array( 31361, 31356, 31338, 31310 ) ), array( array( 'the first superhero film', 'The first superhero film', 1 ), array( 'Only two sequels', 'Only two sequels', 2 ), array( '11 Oscars each', '11 Oscars each', 3 ), array( 'playing the same character', 'Same character, two Oscars', 6 ) ), 'A fact has its short name, the words that shine, and its scenes' );
same( array( $fact[31311]['text'], $fact[31311]['mark'] ), array( 'Barry Fitzgerald is the only actor who was nominated in two categories for the exact same role.', 'the exact same role' ), 'The stars around a word are not part of it' );
same( array( $fact[31311]['title'], $fact[31340]['title'] ), array( $fact[31311]['text'], 'The shortest winner' ), 'A title that was cut makes room for the whole fact' );
same( array( $fact[31356]['text'], count( $fact[31356]['more'] ), $fact[31340]['more'] ), array( 'Only two sequels have won Best Picture so far, and both of them belong to a series of three films that came out within a few years of each other.', 1, array( 'The film is Network.' ) ), 'A long fact shows its first sentence in large letters, and the others below it' );
same( array( count( $fact[40001]['cuts'] ), $fact[40001]['cuts'][0]['x'], $fact[40001]['cuts'][0]['y'], $fact[40001]['cuts'][0]['film'] ), array( 1, .2, .6, '' ), 'A new fact shows the picture that an editor gave it' );
yes( false !== strpos( $fact[40001]['cuts'][0]['still'], 'own-fact.jpg' ), 'From the library' );
same( array( count( $fact[31311]['cuts'] ), $fact[31311]['cuts'][0]['whole'], $fact[31311]['cuts'][0]['film'], $fact[31311]['cuts'][0]['year'], basename( strtok( $fact[31311]['cuts'][0]['still'], '?' ) ) ), array( 1, 1, 'Going My Way', 1944, 'tt0036872-poster.jpg' ), 'A film without a real scene shows its poster in a fact, and the poster stands whole' );
same( array( $fact[40002]['cuts'][0]['still'], $fact[40002]['cuts'][0]['film'], $fact[40002]['cuts'][0]['year'], $fact[40002]['cuts'][0]['tt'] ), array( '/kings.jpg', 'Harbor of Kings', 1959, 'tt9900001' ), 'Or a still of the film that it is about' );
$GLOBALS['site']['posts'][40001]['own']['image_id'] = 502;
same( lunara_oscar_fact_row( get_post( 40001 ) )['cuts'], array(), 'An upright picture is not a scene' );
$GLOBALS['site']['posts'][40002]['ledger'] = 'https://example.test/oscars/title/tt9900003/';
$poster = lunara_oscar_fact_row( get_post( 40002 ) )['cuts'];
same( array( $poster[0]['still'], $poster[0]['whole'], $poster[0]['film'], $poster[0]['tt'] ), array( '/tt9900003-poster.jpg', 1, 'A Film Without a Scene', 'tt9900003' ), 'A new fact about a film without a scene shows the poster of the film' );
$GLOBALS['site']['faces'] = array();
same( array( lunara_oscar_fact_row( get_post( 40002 ) )['cuts'], lunara_oscar_fact_row( get_post( 31311 ) )['cuts'] ), array( array(), array() ), 'Without a poster in the library the words stand alone' );
$GLOBALS['site']['faces'] = $fresh['faces'];
$GLOBALS['site']['posts'] = $fresh['posts'];
same( array( $fact[40003]['cuts'], $fact[40003]['hook'], $fact[40003]['k'] ), array( array(), 'Without any picture, and with a title that…', '0f1d2e' ), 'Without both, the words stand alone' );
$days = array();
foreach ( range( 0, 8 ) as $day ) {
	$GLOBALS['site']['options']['gmt_offset'] = (string) ( 24 * $day );
	$days[]                                   = lunara_oscar_fact_of_day()['id'];
}
sort( $days );
$all = array_column( $facts, 'id' );
sort( $all );
same( $days, $all, 'Each day has another fact, until all of them had their day' );
$GLOBALS['site']['options']['gmt_offset'] = '-6';
$slow = microtime( true );
$bare = array();
foreach ( array( 2, 3, 4, 6 ) as $columns ) {
	for ( $count = 1; $count < 90; $count++ ) {
		$sizes = lunara_oscar_facts_sizes( $count, $columns );
		same( count( $sizes ), $count, 'Each fact has a size' );
		if ( ! lunara_oscar_facts_is_full( $sizes, $columns ) ) {
			$bare[] = "{$count} in {$columns}";
			same( array_filter( $sizes ), array(), 'Where no wall is full, all of them have one size' );
		}
	}
}
yes( count( $bare ) < 12 && ! preg_grep( '/^(?:\d\d|[89]) /', $bare ), 'From 8 facts on, the wall of facts has no hole, on every width: ' . implode( ', ', $bare ) );
yes( microtime( true ) - $slow < 3, 'And it is found fast' );

// 7. Which page is one of these.
$is = static function ( ...$page ) {
	frames_visit( ...$page );
	return array( lunara_frames_page(), basename( lunara_frames_template( '/old/index.php' ) ) );
};
same( array( $is( 'author', 1 ), $is( 'year', 2025 ), $is( 'category', 'A' ), $is( 'tag', 'A' ), $is( 'date', 'May' ), $is( 'facts' ), $is( 'fact', 31361 ), $is( 'kind', 'Firsts' ) ), array( array( 'byline', 'frames.php' ), array( 'years', 'frames.php' ), array( 'archive', 'frames.php' ), array( 'archive', 'frames.php' ), array( 'archive', 'frames.php' ), array( 'facts', 'frames.php' ), array( 'facts', 'frames.php' ), array( 'facts', 'frames.php' ) ), 'A byline, a year, a category, a tag, a date and the Oscar facts' );
same( array( $is( 'home' ), $is( 'page', 'about' ), $is( 'page', 'oscars' ), $is( 'author', 1, array( 'feed' => true ) ), $is( 'fact', 31361, array( 'embed' => true ) ) ), array( array( '', 'index.php' ), array( '', 'index.php' ), array( 'day', 'index.php' ), array( '', 'index.php' ), array( '', 'index.php' ) ), 'The Oscars page keeps its template, and a feed is a feed' );
same( $is( 'fact', 101 ), array( '', 'index.php' ), 'A fact that is newer than the last build has its old page' );
$GLOBALS['site']['options'][ LUNARA_FRAMES_OPTION ] = array();
same( array( $is( 'author', 1 ), $is( 'facts' ), $is( 'page', 'oscars' ) ), array_fill( 0, 3, array( '', 'index.php' ) ), 'Before the first build all pages are the old ones' );
$GLOBALS['site']['options'][ LUNARA_FRAMES_OPTION ] = $state;
$asks = static function ( ...$page ) {
	frames_visit( ...$page );
	$query = new WP_Query();
	do_action( 'pre_get_posts', $query );
	return $query->set;
};
same( array( $asks( 'year', 2025 ), $asks( 'facts' ), $asks( 'kind', 'Firsts' ) ), array_fill( 0, 3, array( 'nopaging' => true ) ), 'All films of a year and all facts stand on one page' );
same( array( $asks( 'author', 1 ), $asks( 'category', 'A' ), $asks( 'year', 2025, array( 'admin' => true ) ), $asks( 'year', 2025, array( 'query' => array( 'feed' => true ) ) ), $asks( 'year', 2025, array( 'query' => array( 'main' => false ) ) ) ), array_fill( 0, 5, array() ), 'Other lists keep their pages' );
$order = static function ( $by, ...$page ) {
	frames_visit( ...$page );
	$query      = new WP_Query();
	$query->set = array( 'orderby' => $by, 'order' => 'DESC' );
	do_action( 'pre_get_posts', $query );
	return $query->set['orderby'];
};
same( array( $order( 'date', 'author', 1 ), $order( 'modified', 'category', 'A' ), $order( 'date', 'tag', 'A' ), $order( 'title', 'date', 'May' ), $order( 'date', 'home' ) ), array( array( 'date' => 'DESC', 'ID' => 'DESC' ), array( 'modified' => 'DESC', 'ID' => 'DESC' ), array( 'date' => 'DESC', 'ID' => 'DESC' ), 'title', 'date' ), 'Reviews with the same second in their date have one order, so that none stands on 2 pages of a list' );
$sent = static function ( ...$page ) {
	frames_visit( ...$page );
	lunara_frames_one_page();
	return $GLOBALS['site']['redirect'];
};
same( array( $sent( 'year', 2025, array( 'paged' => 2 ) ), $sent( 'facts', 0, array( 'paged' => 3 ) ), $sent( 'year', 2025 ), $sent( 'author', 1, array( 'paged' => 2 ) ) ), array( '301 https://example.test/review-year/2025/', '301 https://example.test/oscar-facts/', '', '' ), 'The second page of such a list leads to its one page' );

// 8. An image.
$image = lunara_frames_image( array( 'still' => '/a.jpg', 'x' => .4, 'y' => .25 ), '50vw', 'A "film"' );
same( array( find( $image, '//img/@alt' ), find( $image, '//img/@sizes' ), find( $image, '//img/@style' ), find( $image, '//img/@loading' ) ), array( array( 'A "film"' ), array( '50vw' ), array( '--x:0.4;--y:0.25' ), array( 'lazy' ) ), 'An image has its words, its width on the page and the point that stays in view' );
same( array_map( static fn( $part ) => explode( ' ', trim( $part ) )[1], explode( ', ', find( $image, '//img/@srcset' )[0] ) ), array( '480w', '768w', '1200w', '1600w', '2048w' ), 'And 5 widths to choose from' );
yes( ! preg_grep( '#^https://i0\.wp\.com/image\.tmdb\.org/t/p/original/a\.jpg\?w=\d+&#', array_map( 'trim', explode( ', ', find( $image, '//img/@srcset' )[0] ) ), PREG_GREP_INVERT ), 'Each one from the image server' );
same( find( lunara_frames_image( array( 'still' => '/a.jpg', 'x' => 0, 'y' => 0 ), '50vw', '', true ), '//img/@fetchpriority' ), array( 'high' ), 'The first one of a page comes first' );
same( lunara_frames_image( array( 'still' => '' ), '50vw' ), '', 'Without a still there is no image' );
$behind = static fn( $still, $first ) => false !== strpos( lunara_frames_image( $still + array( 'x' => .5, 'y' => .5 ), '50vw', '', $first ), 'data:image' );
same( array( $behind( array( 'still' => '/still-103.jpg' ), true ), $behind( array( 'still' => '/still-103.jpg' ), false ), $behind( array( 'still' => '/still-103.jpg', 'whole' => 1 ), true ), $behind( array( 'still' => '/a.jpg' ), true ) ), array( true, false, false, false ), 'A still on the first screen has its very small picture behind it. One below it, a poster, and a still without such a picture have none' );
same( array( find( lunara_frames_stars( 4.5 ), '//span/@aria-label' ), count( find( lunara_frames_stars( 4.5 ), '//svg' ) ), count( find( lunara_frames_stars( 4.5 ), "//path[@style]" ) ), lunara_frames_stars( 0 ) ), array( array( '4.5 of 5 stars' ), 5, 1, '' ), 'A score has 5 stars, half ones too' );

// 9. The byline.
frames_visit( 'author', 1 );
$page = frames_page();
$data = static fn( $html, $name ) => find( $html, "//div[@id='primary']/@data-{$name}" )[0] ?? null;
same( array( find( $page, '//h1' ), $data( $page, 'lunara-frames' ), $data( $page, 'who' ) ), array( array( 'Dana Reed' ), 'byline', '1' ), 'It has the name of the critic' );
same( array( $data( $page, 'films' ), $data( $page, 'sheet' ), $data( $page, 'fine' ) ), array_map( static fn( $what ) => 'https://example.test/wp-content/uploads/lunara-frames/' . $state[ $what ], array( 'films', 'sheet', 'fine' ) ), 'Its script knows where the films and their windows are' );
$tours = json_decode( $data( $page, 'tours' ), true );
same( array_map( static fn( $id ) => $list[ $id ]['tt'], $tours['score'] ), array_slice( $chosen['tours']['score'], 0, 6 ), 'The tour goes to the films that somebody chose, in that order' );
yes( $tours['director'] && ! array_diff( $tours['director'], array_keys( $list ) ), 'Another order has films too' );
same( array( find( $page, part( 'sky' ) . '//img/@alt' ), find( $page, part( 'sky' ) . '//img/@fetchpriority' ), find( $page, part( 'sight' ) . '//b' ), find( $page, part( 'sight' ) . '/@href' ) ), array( array( 'The Amber Harbor, 2026' ), array( 'high' ), array( 'The Amber Harbor' ), array( '/reviews/entry-101/' ) ), 'The first film of the tour stands in the sky, with its name and a link to its review' );
same( array_map( static fn( $style ) => false !== strpos( $style, 'background:url(' . $soft[ $list[101]['still'] ] . ') center/cover' ), preg_grep( '/data:image/', find( $page, '//img/@style' ) ) ), array( true ), 'The first scene has its colors behind it, until its own picture is here' );
same( array( find( $page, part( 'ways' ) . '/button' ), find( $page, part( 'ways' ) . '/button/@aria-pressed' ) ), array( array( 'Score', 'Year', 'Director', 'Color' ), array( 'true', 'false', 'false', 'false' ) ), 'The films can stand in 4 orders' );
same( find( $page, part( 'item' ) . '//b' ), array_map( static fn( $post ) => $list[ $post->ID ]['film'], lunara_get_loop_posts() ), 'Below it is each review, also without JavaScript' );
same( count( find( $page, part( 'item' ) . '//img' ) ), 41, 'With its still, where it has one' );
same( find( $page, part( 'ties' ) . '/a/@href' ), array( 'https://example.test/editorial-policy/', 'https://example.test/reviews/feed/', 'mailto:dana@example.test', 'https://social.test/dana' ), 'The critic has ways to the scores, the feed, a mail and other places' );
same( array( find( $page, part( 'bio' ) . '/p' )[0], find( $page, part( 'ties' ) . '/span' ) ), array( 'Dana writes about films & the sea.', array( 'Critic, A Guild' ) ), 'And some words' );
same( array( find( $page, part( 'door' ) . '/@href' ), find( $page, part( 'door' ) . '//b' ) ), array( array( 'https://example.test/journal/' ), array( 'Journal' ) ), 'At the end is the way to the Journal' );
$small = static function ( ...$with ) use ( $data ) {
	frames_visit( ...$with );
	$html = frames_page();
	return array( $data( $html, 'lunara-frames' ), count( find( $html, part( 'city' ) ) ), count( find( $html, part( 'item' ) ) ) );
};
same( array( $small( 'author', 2 ), $small( 'author', 1, array( 'paged' => 2, 'pages' => 4 ) ), $small( 'author', 1, array( 'sort' => 'title_asc' ) ) ), array( array( null, 0, 2 ), array( null, 0, 42 ), array( null, 0, 42 ) ), 'A critic with 2 reviews has no city, page 2 and another order have none either. Their films are there' );
frames_visit( 'author', 1, array( 'paged' => 2, 'pages' => 4 ) );
$page = frames_page();
same( array( find( $page, part( 'pages' ) . '//a' ), count( find( $page, '//p[.="Dana writes about films & the sea."]' ) ), find( $page, "(//img)[1]/@fetchpriority" ) ), array( array( '2', 'Older' ), 0, array( 'high' ) ), 'Page 2 has the way to the others, and its first still comes first' );

// 10. The tiles.
$rows = static function ( int $count ) {
	$tiles = lunara_frames_tiles( array_fill( 0, $count, array( 'still' => '', 'k' => '000000', 'score' => 0, 'url' => '/', 'film' => 'A', 'take' => 'B' ) ) );
	$names = find( $tiles, '//li/@class' );
	$full  = 0;
	while ( $names ) {
		$size               = (int) preg_replace( '/^.* is-(\d).*$/', '$1', $names[0] );
		$want               = array_fill( 0, $size, "lunara-frames-item is-{$size}" );
		$want[0]           .= ' is-first';
		$want[ $size - 1 ] .= ' is-last';
		if ( array_splice( $names, 0, $size ) !== $want ) {
			return 'a gap';
		}
		$full += $size;
	}
	return $full;
};
same( array_map( $rows, range( 1, 24 ) ), range( 1, 24 ), 'No row of films has a gap, and each one knows its first and its last film' );
same( lunara_frames_tiles( array() ), '', 'No films, no list' );

// 11. A year.
frames_visit( 'year', 2025 );
$page = frames_page();
$loop = array_column( lunara_get_loop_posts(), 'ID' );
same( array( find( $page, '//h1' ), find( $page, part( 'year-count' ) ), $data( $page, 'lunara-frames' ), $data( $page, 'year' ) ), array( array( 'Reviews of films from 2025' ), array( count( $loop ) . ' films' ), 'years', '2025' ), 'It says which year and how many films' );
same( array( find( $page, part( 'year-line' ) . '/a' ), find( $page, part( 'year-line' ) . '/a[@aria-current="page"]/@href' ) ), array( array( '1958', '1984', '1997', '2004', '2016', '2021', '2024', '2025', '2026' ), array( '/review-year/2025/' ) ), 'It has the way to every other year' );
$color = array_values( array_filter( lunara_frames_by_color( array_values( $list ) ), static fn( $film ) => in_array( $film['id'], $loop, true ) ) );
same( find( $page, part( 'item' ) . '//b' ), array_column( $color, 'film' ), 'Its films go by color' );
$best = array_values( array_filter( $color, static fn( $film ) => '' !== $film['still'] && max( array_column( $color, 'score' ) ) === $film['score'] ) );
same( find( $page, part( 'cap' ) . '//b' ), array( $best[ intdiv( count( $best ), 2 ) ]['film'] ), 'The film in the middle of the best ones is open' );
same( array( find( $page, part( 'year-door' ) . '//b' ), count( find( $page, part( 'year-door' ) . '//img' ) ) ), array( array( '2024', '2026' ), 2 ), 'At the end stand the year before and the year after, each with a still' );
frames_visit( 'year', 2026 );
same( find( frames_page(), part( 'year-door' ) . '//b' ), array( '2025' ), 'The last year has one neighbor' );
$GLOBALS['site']['years'][] = 1999;
frames_visit( 'year', 1999 );
same( array( find( frames_page(), part( 'year-count' ) ), find( frames_page(), part( 'strips' ) ) ), array( array( '0 films' ), array() ), 'A year without a film does not break' );
$GLOBALS['site']['years'] = $fresh['years'];

// 12. A category, a tag and a date.
frames_visit( 'category', 'Reviews & More', array( 'loop' => array( 301, 140, 139, 302, 138, 107, 137 ), 'pages' => 3 ) );
$page = frames_page();
same( array( find( $page, '//h1' ), find( $page, '//header/p' ), $data( $page, 'lunara-frames' ), find( $page, part( 'pages' ) . '//a' ) ), array( array( 'Reviews & More' ), array( 'Page 1 of 3' ), 'archive', array( '2', 'Older' ) ), 'It has its name and its pages' );
same( array( count( find( $page, part( 'item' ) ) ), count( find( $page, part( 'item' ) . '//img' ) ), find( $page, part( 'cap' ) . '//b' ) ), array( 7, 5, array( $list[139]['film'] ) ), 'Every entry is there, with a still where it has one, and the one in the middle is open' );
same( array( find( $page, '(' . part( 'item' ) . ')[1]//b' ), find( $page, '(' . part( 'item' ) . ')[1]//i' ), find( $page, '(' . part( 'item' ) . ')[1]//a/@href' ) ), array( array( 'A Boat for “Sonny”' ), array( 'August 6, 2026' ), array( '/journal/entry-301/' ) ), 'An article of the Journal has its title and its day' );
same( array_column( $GLOBALS['site']['scripts'], 0 ), array( 'frames', 'years' ), 'Its strips need the scripts' );
frames_visit( 'tag', 'Two', array( 'loop' => array( 140, 301 ) ) );
$page = frames_page();
same( array( $data( $page, 'lunara-frames' ), count( find( $page, part( 'strips' ) ) ), count( find( $page, part( 'item' ) ) ), $GLOBALS['site']['scripts'] ), array( null, 0, 2, array() ), 'Two entries make no strips, and need no script' );
frames_visit( 'date', 'May 2026', array( 'loop' => array() ) );
$page = frames_page();
same( array( find( $page, '//h1' ), find( $page, part( 'none' ) ), find( $page, part( 'door' ) . '//b' ), count( find( $page, part( 'door' ) . '//img' ) ) ), array( array( 'Month: May 2026' ), array( 'Nothing is here yet.' ), array( 'Journal', 'Reviews', 'Oscars' ), 2 ), 'An empty one says so, and has the ways on' );

// 13. The facts.
frames_visit( 'facts' );
$page = frames_page();
$day  = lunara_oscar_fact_of_day();
same( array( find( $page, '//h1' ), find( $page, part( 'fact-text' ) ), $data( $page, 'at' ), $data( $page, 'facts' ) ), array( array( 'Oscar facts' ), array( $day['text'] ), (string) $day['id'], lunara_frames_file( 'facts' ) ), 'The page of all facts opens with the fact of the day' );
same( array( find( $page, part( 'fact-card' ) . '/@href' ), find( $page, part( 'fact-hook' ) ) ), array( array_map( static fn( $one ) => $one['url'], $facts ), array_column( $facts, 'hook' ) ), 'Below it stand all of them with their short names' );
frames_visit( 'fact', 31356 );
$page = frames_page();
same( array( find( $page, '//h1' ), find( $page, '//h1/em' ), find( $page, part( 'fact-more' ) . '/p' ), find( $page, part( 'fact-head' ) . '/a/@href' ) ), array( array( $fact[31356]['text'] ), array( 'Only two sequels' ), $fact[31356]['more'], array( 'https://example.test/oscar-facts/' ) ), 'A fact has its own page: all its words, and the way to the others' );
same( array( find( $page, part( 'fact-foot' ) . '/a/@href' ), find( $page, part( 'fact-foot' ) . '/a/@aria-label' ), find( $page, part( 'fact-count' ) ) ), array( array( '/oscar-facts/entry-31361/', '/oscar-facts/entry-31340/' ), array( 'The fact before', 'The next fact' ), array( '5 of 9' ) ), 'It says where it stands, with a way to both sides' );
same( find( $page, part( 'fact-links' ) . '/a/@href' ), array( 'https://example.test/oscars/title/tt0071562/', 'https://example.test/oscars/title/tt0167260/' ), 'Its films lead to their Oscar pages' );
same( array( count( find( $page, part( 'fact-stage' ) . part( 'cut' ) ) ), array_values( array_filter( find( $page, part( 'fact-stage' ) . '//img/@alt' ) ) ) ), array( 2, array( 'The Godfather Part II, The Lord of the Rings: The Return of the King' ) ), 'Its scenes have the names of the films, one time' );
frames_visit( 'fact', 40003 );
$page = frames_page();
same( array( count( find( $page, part( 'fact-stage' ) . '//img' ) ), find( $page, part( 'fact-foot' ) . '/a/@href' )[0], count( find( $page, part( 'fact-more' ) . '[@hidden]' ) ) ), array( 0, '/oscar-facts/entry-31310/', 1 ), 'The first one leads to the last one, and a fact without a scene has its words' );
frames_visit( 'kind', 'Firsts', array( 'loop' => array( 31361, 31340 ) ) );
$page = frames_page();
same( array( find( $page, '//h1' ), count( find( $page, part( 'fact-card' ) ) ), find( $page, part( 'fact-count' ) ), find( $page, part( 'fact-all' ) ) ), array( array( 'Firsts' ), 2, array( '1 of 2' ), array( 'All 9 facts' ) ), 'A category has its own facts, and the way to all' );
$band = lunara_render_oscar_fact_of_day();
same( array( find( $band, '//h2' ), find( $band, part( 'day-text' ) ), find( $band, '//section/@data-clock' ), find( $band, '//a' ), count( find( $band, '//button[@hidden]' ) ), find( $band, '//img/@loading' ) ), array( array( 'Fact of the day' ), array( $day['text'] ), array( '-6' ), array( 'All 9 facts' ), 1, array( 'lazy' ) ), 'The Oscars page has the fact of the day' );

// 14. A search that finds nothing.
frames_visit( 'search' );
$page = lunara_render_frames_search( 'A "b" <i>', '<article>Close</article>' );
same( array( find( $page, '//input/@value' ), find( $page, '//input/@name' ), find( $page, '//form/@action' ), find( $page, part( 'ask-say' ) ) ), array( array( 'A "b" <i>' ), array( 'q' ), array( 'https://example.test/search/' ), array( 'Nothing for “A "b" <i>”.' ) ), 'The words of the reader stay in the field' );
same( array( find( $page, '//article' ), find( $page, part( 'door' ) . '//b' ), $data( $page, 'lunara-frames' ), $data( $page, 'others' ) ), array( array( 'Close' ), array( 'Journal', 'Reviews', 'Oscars' ), 'search', lunara_frames_file( 'others' ) ), 'Below it are close names and the ways on, and the script knows the films of the ledger' );
same( array_column( $GLOBALS['site']['scripts'], 1, 0 ), array( 'frames' => 'lunara-page-lifecycle', 'frames-wall' => 'lunara-frames', 'years' => 'lunara-frames-wall', 'search-near' => 'lunara-years' ), 'Its scripts come one after the other' );
same( array( find( lunara_render_frames_search( '' ), part( 'ask-say' ) ), find( lunara_render_frames_search( '' ), part( 'ask-near' ) ) ), array( array( '' ), array() ), 'Before a search it says nothing' );
same( array( $data( $page, 'words' ), find( $page, part( 'ask-found' ) ), find( $page, part( 'ask-stage' ) . '/@hidden' ) ), array( 'A "b" <i>', array(), array() ), 'The script knows the words that the site has answered' );

// 15. A search with results: the stills as strips, then each result, and one entry for each film and person.
$found = frames_found( array( 'review' => array( 105, 101, 107, 103, 104 ), 'journal' => array( 301, 302 ), 'person' => array( 401, 403 ), 'movie' => array( 402 ), 'page' => array( 404 ) ), array( 'name:nm9900401' => 'Ada Coal', 'name:nm9900405' => 'Coalman' ), 140 );
$page  = lunara_render_frames_search( 'c<o>al', '', $found );
same( array( find( $page, '//h1' ), find( $page, part( 'ask-say' ) ), find( $page, part( 'ask-also' ) ) ), array( array( 'Search Results' ), array( 'The first 11 of 140 results for “c<o>al”.' ), array( 'Reviews', 'Journal', 'Films and people', 'Site Pages', 'Elsewhere on Lunara Film' ) ), 'The page says how many results it has, and of which kinds' );
same( array( find( $page, part( 'ask-found' ) . '[@data-lunara-frames="archive"]/@data-at' ), count( find( $page, part( 'strips' ) ) ), count( find( $page, part( 'ask-one' ) ) ), find( $page, part( 'cap' ) . '//b' ) ), array( array( '0' ), 1, 0, array( 'A Field in Winter' ) ), 'The strips start with the best result' );
same( find( $page, part( 'item' ) . '//a/@href' ), array_map( static fn( $id ) => wp_make_link_relative( get_permalink( $id ) ), array( 105, 101, 107, 103, 104, 301, 302 ) ), 'Each review and each article is on the page, also without a still' );
same( array( find( $page, '//div[@hidden]' . part( 'item' ) . '//a/@href' ), find( $page, part( 'cap' ) . '/@href' ) ), array_fill( 0, 2, array( '/reviews/entry-105/' ) ), 'The first one is large at the top, so its tile stays away' );
same( array( find( $page, part( 'name' ) . '//b' ), find( $page, part( 'name' ) . '/a[1]/@href' ) ), array( array( 'Ada Coal', 'Coalman', 'Harbor of Kings', 'Coal "Dust" Miller', 'About the Coal House' ), array( 'https://example.test/talent/entry-401/', 'https://example.test/oscars/name/nm9900405/', 'https://example.test/film/entry-402/', 'https://example.test/talent/entry-403/', 'https://example.test/entry-404/' ) ), 'A person with 2 pages is there one time, and the page of the site comes first' );
same( array( find( $page, part( 'name-way' ) ), find( $page, part( 'name-way' ) . '/@href' ), find( $page, part( 'name-way' ) . '/@aria-label' ) ), array( array( 'Talent page', 'Oscars' ), array( 'https://example.test/talent/entry-401/', 'https://example.test/oscars/name/nm9900401/' ), array( 'Ada Coal, Talent page', 'Ada Coal, Oscars' ) ), 'Only somebody with 2 pages has 2 ways' );
same( find( $page, part( 'name' ) . '//i' ), array( 'On the poster: The <i>Only</i> Film', 'Oscars', 'Film page', 'Talent page' ), 'The others say where the way goes, and which film is on a poster that stands for somebody' );
same( array( count( find( $page, part( 'name-picture' ) . '/img' ) ), count( find( $page, part( 'name' ) . '[contains(@class, "is-plain")]' ) ), array_unique( find( $page, part( 'name-picture' ) . '/img/@alt' ) ) ), array( 3, 2, array( '' ) ), 'A name without a picture has no empty box' );
same( array( find( $page, part( 'ask-stage' ) . '/@hidden' ), find( $page, part( 'door' ) . '//b' ), find( $page, part( 'ask-near' ) ) ), array( array( '' ), array( 'Journal', 'Reviews', 'Oscars' ), array() ), 'The nearest film stays away until the reader writes other words' );
same( array_filter( array( 'search-command', 'result-run', 'direct-matches', 'recovery' ), static fn( $name ) => ! find( $page, "//*[@data-lunara-site-studio-section='{$name}']" ) ), array(), 'The page studio finds its 4 parts' );

$page = lunara_render_frames_search( 'violet', '', frames_found( array( 'review' => array( 116, 107 ), 'journal' => array( 301 ) ) ) );
same( array( find( $page, part( 'ask-say' ) ), find( $page, part( 'ask-one' ) . '//h2' ), find( $page, part( 'ask-one' ) . '//a' ), find( $page, part( 'ask-found' ) . '/@data-at' ) ), array( array( '3 results for “violet”.' ), array( 'Violet Hour' ), array( 'Read the review' ), array() ), 'With 3 stills or fewer, the first one is large' );
same( find( $page, part( 'item' ) . '//a/@href' ), array( '/reviews/entry-107/', '/journal/entry-301/' ), 'It does not come again below' );
$page = lunara_render_frames_search( 'boat', '', frames_found( array( 'journal' => array( 302, 301 ) ) ) );
same( array( find( $page, part( 'ask-one' ) . '//h2' ), find( $page, part( 'ask-one' ) . '//a' ), find( $page, part( 'ask-one' ) . part( 'stars' ) ), find( $page, part( 'item' ) . '//b' ) ), array( array( 'A Boat for “Sonny”' ), array( 'Read the article' ), array(), array( 'Nobody Came' ) ), 'An article can stand there too' );
$page = lunara_render_frames_search( 'nobody', '', frames_found( array( 'journal' => array( 302 ) ) ) );
same( array( find( $page, part( 'ask-say' ) ), count( find( $page, part( 'ask-one' ) ) ), find( $page, part( 'item' ) . '//b' ) ), array( array( '1 result for “nobody”.' ), 0, array( 'Nobody Came' ) ), 'Without any still, the words stand alone' );
$page = lunara_render_frames_search( 'coalman', '', frames_found( array(), array( 'name:nm9900405' => 'Coalman' ) ) );
same( array( find( $page, part( 'ask-say' ) ), find( $page, part( 'ask-also' ) ) ), array( array( '1 result for “coalman”.' ), array( 'Films and people', 'Elsewhere on Lunara Film' ) ), 'A name of the ledger alone is a result' );
same( lunara_frames_results( array(), array(), 0 ), array(), 'Nothing found is no result' );
$ways = part( 'pages' ) . '/a[contains(@class, "next")]';
frames_visit( 'search', '', array( 'pages' => 12, 'paged' => 3 ) );
$page = lunara_render_frames_search( 'coal', '', frames_found( array( 'review' => array( 105, 101 ) ), array(), 140, 24 ) );
same( array( find( $page, part( 'ask-say' ) ), find( $page, $ways ) ), array( array( 'Results 25 to 26 of 140 for “coal”.' ), array( 'Next' ) ), 'A later page says which results it has, and a search is not in the order of time' );
frames_visit( 'author', 1, array( 'pages' => 12, 'paged' => 3 ) );
same( find( frames_page(), $ways ), array( 'Older' ), 'A byline is' );

// 16. What the browser, a search engine and a shared link get.
$head = static function ( ...$page ) {
	frames_visit( ...$page );
	do_action( 'wp_enqueue_scripts' );
	$head = frames_print( static fn() => do_action( 'wp_head' ) );
	return array( find( $head, '//link[@rel="stylesheet"]/@id' ), find( $head, '//link[@rel="preload"]/@as' ), array_column( $GLOBALS['site']['scripts'], 0 ) );
};
same( $head( 'author', 1 ), array( array( 'lunara-frames-css', 'lunara-frames-wall-css' ), array( 'image', 'fetch' ), array( 'frames', 'frames-wall', 'byline' ) ), 'The byline has its styles, its scripts, and the files that they read first' );
same( $head( 'author', 1, array( 'paged' => 2 ) ), array( array( 'lunara-frames-css', 'lunara-frames-wall-css' ), array(), array() ), 'Its page 2 has only the styles' );
same( array( $head( 'facts' ), $head( 'page', 'oscars' ), $head( 'home' ) ), array( array( array( 'lunara-frames-css' ), array(), array( 'frames', 'facts' ) ), array( array( 'lunara-frames-css' ), array(), array( 'frames', 'facts' ) ), array( array(), array(), array() ) ), 'The facts need less, and other pages get nothing' );
same( $GLOBALS['site']['scripts'], array(), 'No script on Home' );
$tells = static function ( ...$page ) {
	frames_visit( ...$page );
	return array( apply_filters( 'document_title_parts', array( 'title' => 'As before' ) )['title'], apply_filters( 'jetpack_open_graph_tags', array( 'og:title' => 'As before', 'og:image' => 'logo.png' ) ) );
};
list( $title, $tags ) = $tells( 'year', 2025 );
same( array( $title, $tags['og:title'], $tags['og:image:alt'], $tags['og:image:width'], $tags['twitter:card'] ), array( 'Reviews of films from 2025', 'Reviews of films from 2025', $best[ intdiv( count( $best ), 2 ) ]['film'], 1200, 'summary_large_image' ), 'A year says what it is, and a shared link shows the open film' );
yes( preg_match( '#^https://i0\.wp\.com/image\.tmdb\.org/t/p/original/[\w-]+\.jpg\?resize=1200%2C630#', $tags['og:image'] ), 'In the shape of such a link' );
list( $title, $tags ) = $tells( 'fact', 31311 );
same( array( $title, $tags['og:title'], $tags['og:image:alt'] ), array( $fact[31311]['text'], $fact[31311]['text'], 'Going My Way' ), 'A fact has its whole words' );
yes( preg_match( '#/uploads/tt0036872-poster\.jpg\?lb=1200%2C630#', $tags['og:image'] ) && $tags['og:image'] === $tags['twitter:image'], 'And its poster stands whole in a shared link' );
same( array( $tells( 'author', 1 )[1]['og:image:alt'], $tells( 'author', 1 )[0] ), array( 'The Amber Harbor', 'As before' ), 'A byline shows the first film of its tour' );
yes( in_array( $tells( 'author', 2 )[1]['og:image:alt'], array( $list[114]['film'], $list[115]['film'] ), true ), 'And another critic shows a film of their own' );
same( $tells( 'category', 'A', array( 'loop' => array( 140 ) ) )[1]['og:image:alt'], $list[140]['film'], 'A category shows one of its films' );
same( array( $tells( 'fact', 40003 )[1]['og:image'], $tells( 'page', 'oscars' )[1]['og:image'], $tells( 'home' )[1]['og:image'] ), array_fill( 0, 3, 'logo.png' ), 'Without a still, and on other pages, the picture of the site stays' );

echo "frames-runtime: {$checks} checks passed.\n";
