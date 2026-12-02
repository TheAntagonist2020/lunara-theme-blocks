<?php
/**
 * The Journal content model is the same whoever registers it.
 *
 * Run: php tests/journal-content-model-parity-runtime.php
 *
 * The real inc/journal-cpt.php is loaded and its init callbacks run in
 * priority order. In the first run the theme owns the post type. In the second
 * run a plugin registers it first on init 5, as Journal Foundation does, with
 * a taxonomy list that leaves out post_tag. Both runs must end with the same
 * public model: slug, archive, feeds, supports, and tags attached.
 */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$checks = 0;
function parity_check( $ok, $message ) {
	global $checks;
	++$checks;
	if ( ! $ok ) {
		fwrite( STDERR, 'FAIL: ' . $message . "\n" );
		exit( 1 );
	}
}

$GLOBALS['parity_hooks']      = array();
$GLOBALS['parity_post_types'] = array();
$GLOBALS['parity_taxonomies'] = array();

function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['parity_hooks'][ $hook ][ $priority ][] = $callback; }
function add_filter( $hook, $callback, $priority = 10 ) {}
function __( $text ) { return $text; }
function post_type_exists( $post_type ) { return isset( $GLOBALS['parity_post_types'][ $post_type ] ); }
function taxonomy_exists( $taxonomy ) { return isset( $GLOBALS['parity_taxonomies'][ $taxonomy ] ); }
function register_post_meta() {}
// Registration follows WordPress: the type's own taxonomy list is attached at registration.
function register_post_type( $post_type, $args ) {
	$GLOBALS['parity_post_types'][ $post_type ] = $args;
	foreach ( isset( $args['taxonomies'] ) ? $args['taxonomies'] : array() as $taxonomy ) {
		register_taxonomy_for_object_type( $taxonomy, $post_type );
	}
}
function register_taxonomy( $taxonomy, $object_types, $args = array() ) {
	$GLOBALS['parity_taxonomies'][ $taxonomy ] = array( 'args' => $args, 'object_types' => array() );
	foreach ( (array) $object_types as $object_type ) {
		register_taxonomy_for_object_type( $taxonomy, $object_type );
	}
}
function register_taxonomy_for_object_type( $taxonomy, $object_type ) {
	if ( ! isset( $GLOBALS['parity_taxonomies'][ $taxonomy ] ) ) {
		$GLOBALS['parity_pending'][ $object_type ][] = $taxonomy; // Attached once the taxonomy exists, as core does on init.
		return false;
	}
	if ( ! in_array( $object_type, $GLOBALS['parity_taxonomies'][ $taxonomy ]['object_types'], true ) ) {
		$GLOBALS['parity_taxonomies'][ $taxonomy ]['object_types'][] = $object_type;
	}
	return true;
}
function parity_object_taxonomies( $post_type ) {
	$attached = array();
	foreach ( $GLOBALS['parity_taxonomies'] as $taxonomy => $record ) {
		if ( in_array( $post_type, $record['object_types'], true ) ) {
			$attached[] = $taxonomy;
		}
	}
	sort( $attached );
	return $attached;
}
function parity_run_init( array $plugin_callbacks = array() ) {
	$GLOBALS['parity_post_types'] = array();
	$GLOBALS['parity_pending']    = array();
	$GLOBALS['parity_taxonomies'] = array( 'post_tag' => array( 'args' => array(), 'object_types' => array( 'post' ) ) ); // Core registers tags on init 0.

	$queue = $GLOBALS['parity_hooks']['init'];
	foreach ( $plugin_callbacks as $priority => $callback ) {
		$queue[ $priority ][] = $callback;
	}
	ksort( $queue );
	foreach ( $queue as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			call_user_func( $callback );
		}
	}
}
/** The parts of a registration a visitor or a feed reader can see. */
function parity_public_model() {
	$args     = $GLOBALS['parity_post_types']['journal'];
	$supports = $args['supports'];
	sort( $supports );
	return array(
		'slug'        => $args['rewrite']['slug'],
		'with_front'  => $args['rewrite']['with_front'],
		'feeds'       => $args['rewrite']['feeds'],
		'pages'       => $args['rewrite']['pages'],
		'has_archive' => $args['has_archive'],
		'public'      => $args['public'],
		'rest'        => $args['show_in_rest'],
		'supports'    => $supports,
	);
}

require dirname( __DIR__ ) . '/inc/journal-cpt.php';

$expected = array(
	'slug'        => 'journal',
	'with_front'  => false,
	'feeds'       => true,
	'pages'       => true,
	'has_archive' => 'journal',
	'public'      => true,
	'rest'        => true,
	'supports'    => array( 'author', 'comments', 'editor', 'excerpt', 'revisions', 'thumbnail', 'title' ),
);

// Run 1: no plugin registers the type. The theme owns it.
parity_run_init();
parity_check( post_type_exists( 'journal' ), 'The theme registers the Journal when nothing else has.' );
parity_check( $expected === parity_public_model(), 'The theme registration carries the public model: ' . json_encode( parity_public_model() ) );
parity_check( array( 'journal_type', 'post_tag' ) === parity_object_taxonomies( 'journal' ), 'Under the theme, Journal entries carry types and tags.' );
parity_check( 'journal-type' === $GLOBALS['parity_taxonomies']['journal_type']['args']['rewrite']['slug'], 'The theme registers the type taxonomy at /journal-type/.' );

// Run 2: a plugin registers first, on init 5, without post_tag in its list.
$plugin_args = array(
	'public'       => true,
	'show_in_rest' => true,
	'has_archive'  => 'journal',
	'rewrite'      => array( 'slug' => 'journal', 'with_front' => false, 'feeds' => true, 'pages' => true ),
	'supports'     => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments', 'revisions' ),
	'taxonomies'   => array( 'journal_section', 'journal_topic', 'journal_type' ),
	'description'  => 'Registered by the plugin.',
);
parity_run_init(
	array(
		5 => static function () use ( $plugin_args ) {
			foreach ( array( 'journal_section' => 'journal-section', 'journal_topic' => 'journal-topic', 'journal_type' => 'journal-type' ) as $taxonomy => $slug ) {
				register_taxonomy( $taxonomy, array(), array( 'rewrite' => array( 'slug' => $slug ) ) );
			}
			register_post_type( 'journal', $plugin_args );
		},
	)
);
parity_check( $plugin_args === $GLOBALS['parity_post_types']['journal'], 'The theme yields to a plugin that registered the Journal first, and leaves its arguments alone.' );
parity_check( $expected === parity_public_model(), 'With matching plugin arguments a visitor sees the same public model under either owner.' );
parity_check( array( 'journal_section', 'journal_topic', 'journal_type', 'post_tag' ) === parity_object_taxonomies( 'journal' ), 'Under the plugin, Journal entries keep tags and gain sections and topics.' );
parity_check( in_array( 'post', $GLOBALS['parity_taxonomies']['post_tag']['object_types'], true ), 'Attaching tags to the Journal leaves them on posts.' );

echo 'Journal content model parity: ' . $checks . " checks passed.\n";
