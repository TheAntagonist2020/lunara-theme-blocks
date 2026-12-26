<?php
/**
 * Behavior contract for the pictures of a text whose file is gone (inc/lost-pictures.php).
 *
 * Run: php tests/lost-pictures-runtime.php
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );

$folder = sys_get_temp_dir() . '/lunara-lost-' . getmypid();
mkdir( $folder . '/2026/07', 0777, true );
foreach ( array( 'here.jpg', '2026/07/still.jpg', '2026/07/a name.webp' ) as $file ) {
	touch( "{$folder}/{$file}" );
}
register_shutdown_function(
	static function () use ( $folder ) {
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $file ) {
			$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
		}
		rmdir( $folder );
	}
);

$filters = array();
function add_filter( $hook, $callback, $priority = 10 ) { $GLOBALS['filters'][ $hook ] = array( $callback, $priority ); }
function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['where'] ?? $GLOBALS['folder'], 'baseurl' => 'https://example.test/wp-content/uploads' ); }

require dirname( __DIR__ ) . '/inc/attachment-lookups.php';
require dirname( __DIR__ ) . '/inc/lost-pictures.php';

$checks = 0;
function same( $actual, $expected, string $message ): void {
	++$GLOBALS['checks'];
	if ( $actual !== $expected ) {
		fwrite( STDERR, "{$message}\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$read = static fn( string $html ): string => $filters['the_content'][0]( $html );
$up   = 'https://example.test/wp-content/uploads/';
$img  = static fn( string $src ): string => '<img class="wide" src="' . $src . '" alt="" width="900" height="600" />';

// Which address is lost.
$lost = static fn( string ...$from ): array => array_map( 'lunara_picture_is_lost', $from );
same( $lost( $up . 'gone.jpg', $up . '2026/07/gone.webp?w=900', '//example.test/wp-content/uploads/gone.jpg', 'https://i0.wp.com/example.test/wp-content/uploads/gone.jpg?resize=1024%2C597&#038;ssl=1' ), array_fill( 0, 4, true ), 'A file that is not in the folder, also through the image CDN' );
same( $lost( $up . 'here.jpg', $up . '2026/07/still.jpg?w=900', $up . '2026/07/a%20name.webp', 'https://i2.wp.com/example.test/wp-content/uploads/here.jpg?ssl=1' ), array_fill( 0, 4, false ), 'A file that is there' );
same( $lost( $up . '2026/07/still-1024x576.jpg', $up . '2026/07/gone-1024x576.jpg' ), array( false, true ), 'The host makes a size when its original is there' );
same( $lost( 'https://image.tmdb.org/t/p/original/gone.jpg', 'https://other.test/wp-content/uploads/gone.jpg', 'https://example.test/wp-content/themes/gone.jpg', '' ), array_fill( 0, 4, false ), 'Nobody can say it of a picture that stands elsewhere' );
same( $lost( $up . '2020/01/gone.jpg' ), array( false ), 'Nor when its folder is out of reach' );
$where = '/nowhere';
same( $lost( $up . 'here.jpg' ), array( false ), 'So a wrong folder takes no good picture away' );
unset( $where );

// What a reader sees.
same( $read( '<p>' . $img( $up . 'gone.jpg' ) . "</p>\n<p>It rained.</p>" ), '<p>It rained.</p>', 'The paragraph of a lost picture goes with it' );
same( $read( '<p><strong><a href="' . $up . 'gone.jpg">' . $img( $up . 'gone.jpg' ) . '</a>Ada Coal</strong> said no.</p>' ), '<p><strong>Ada Coal</strong> said no.</p>', 'So does its link, and the words beside it stay' );
same( $read( '<p><a href="#">' . $img( $up . 'here.jpg' ) . '</a>' . $img( $up . 'gone.jpg' ) . '</p>' ), '<p><a href="#">' . $img( $up . 'here.jpg' ) . '</a></p>', 'A good picture beside it stays' );
same( $read( '<p>' . $img( $up . 'gone.jpg' ) . "<br />\nIt rained.</p>" ), "<p>\nIt rained.</p>", 'No empty line stays above the words' );
same( $read( '<figure class="wp-block-image">' . $img( $up . 'gone.jpg' ) . '<figcaption>The sea</figcaption></figure><p>It rained.</p>' ), '<p>It rained.</p>', 'A caption without its picture says nothing' );
$gallery = static fn( string $second ): string => '<figure class="wp-block-gallery"><figure>' . $img( $up . 'here.jpg' ) . '</figure>' . $second . '</figure>';
same( $read( $gallery( '<figure>' . $img( $up . 'gone.jpg' ) . '</figure>' ) ), $gallery( '' ), 'The others of a gallery stay' );
$fine = '<p>&nbsp;</p><p>' . $img( $up . 'here.jpg' ) . '</p><p></p><p>' . $img( 'https://image.tmdb.org/t/p/w500/gone.jpg' ) . '</p>';
same( $read( $fine ), $fine, 'A text without a lost picture stays exactly as it is' );
same( $read( str_repeat( '<p>It rained, and nobody came to the sea.</p>', 20000 ) . '<figure>' . $img( $up . 'gone.jpg' ) . '</figure>' ), str_repeat( '<p>It rained, and nobody came to the sea.</p>', 20000 ), 'A very long text comes back whole' );
same( $filters['the_content'][1] > 12, true, 'It reads the finished paragraphs' );

echo "lost-pictures-runtime: {$checks} checks passed\n";
