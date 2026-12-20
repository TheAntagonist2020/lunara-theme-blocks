<?php
/**
 * Behavior tests for Lunara Film Interactive Block Canvas (inc/block-canvas.php).
 *
 * @package Lunara_Film
 */

define( 'ABSPATH', __DIR__ . '/' );

$lunara_canvas_filters = array();
$lunara_canvas_actions = array();

function add_filter( $hook, $cb, $priority = 10, $args = 1 ) {
	global $lunara_canvas_filters;
	$lunara_canvas_filters[ $hook ][] = $cb;
}
function add_action( $hook, $cb, $priority = 10, $args = 1 ) {
	global $lunara_canvas_actions;
	$lunara_canvas_actions[ $hook ][] = $cb;
}
function esc_attr( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function assert_canvas( $cond, $msg ) {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/inc/block-canvas.php';

$sample_html = '<section class="lunara-home-section"><h2>Journal</h2><p>Body copy</p></section>';

// 1. Default unmodified block returns exact original HTML untouched.
$unchanged = lunara_apply_block_canvas_style(
	$sample_html,
	array(
		'blockName' => 'lunara/journal-lane',
		'attrs'     => array(),
	)
);
assert_canvas( $unchanged === $sample_html, 'Unmodified block must return original HTML untouched.' );

// 2. Non-Lunara core block is never wrapped even if attributes exist.
$core = lunara_apply_block_canvas_style(
	'<p>Hello</p>',
	array(
		'blockName' => 'core/paragraph',
		'attrs'     => array( 'canvasSurface' => 'ivory' ),
	)
);
assert_canvas( '<p>Hello</p>' === $core, 'Non-Lunara core blocks must not be wrapped.' );

// 3. Ivory surface preset emits data attribute and exact ivory tokens.
$ivory = lunara_apply_block_canvas_style(
	$sample_html,
	array(
		'blockName' => 'lunara/journal-lane',
		'attrs'     => array( 'canvasSurface' => 'ivory' ),
	)
);
assert_canvas( false !== strpos( $ivory, 'data-lunara-canvas-surface="ivory"' ), 'Ivory preset sets data-lunara-canvas-surface="ivory".' );
assert_canvas( false !== strpos( $ivory, '--lunara-canvas-bg:#f3ede2' ), 'Ivory preset sets warm ivory background token.' );
assert_canvas( false !== strpos( $ivory, '--lunara-canvas-body:#1f2937' ), 'Ivory preset sets AAA+ charcoal body text token.' );

// 4. Custom hex overrides sanitize invalid input and keep valid colors.
$custom = lunara_apply_block_canvas_style(
	$sample_html,
	array(
		'blockName' => 'lunara/running-order',
		'attrs'     => array(
			'canvasSurface' => 'custom',
			'canvasBg'      => '#102030',
			'canvasHeading' => 'javascript:alert(1)',
			'canvasBody'    => '#e5e7eb',
			'canvasAccent'  => 'red;display:none',
			'canvasPadding' => 'spacious',
		),
	)
);
assert_canvas( false !== strpos( $custom, 'data-lunara-canvas-surface="custom"' ), 'Custom surface sets attribute.' );
assert_canvas( false !== strpos( $custom, 'data-lunara-canvas-padding="spacious"' ), 'Spacious padding sets data attribute.' );
assert_canvas( false !== strpos( $custom, '--lunara-canvas-bg:#102030' ), 'Valid background hex preserved.' );
assert_canvas( false !== strpos( $custom, '--lunara-canvas-body:#e5e7eb' ), 'Valid body hex preserved.' );
assert_canvas( false === strpos( $custom, 'javascript:' ), 'Invalid heading value stripped.' );
assert_canvas( false === strpos( $custom, 'display:none' ), 'Invalid accent value stripped.' );

// 5. register_block_type_args attaches shared attributes to every canvas block.
foreach ( lunara_canvas_blocks() as $block_name ) {
	$args = lunara_canvas_register_block_attributes( array(), $block_name );
	assert_canvas( isset( $args['attributes']['canvasSurface'] ), "canvasSurface registered for {$block_name}." );
	assert_canvas( isset( $args['attributes']['canvasBg'] ), "canvasBg registered for {$block_name}." );
	assert_canvas( isset( $args['attributes']['canvasHeading'] ), "canvasHeading registered for {$block_name}." );
	assert_canvas( isset( $args['attributes']['canvasBody'] ), "canvasBody registered for {$block_name}." );
	assert_canvas( isset( $args['attributes']['canvasAccent'] ), "canvasAccent registered for {$block_name}." );
	assert_canvas( isset( $args['attributes']['canvasPadding'] ), "canvasPadding registered for {$block_name}." );
}

// 6. Dark preset works and unknown surface falls back safely.
$dark = lunara_apply_block_canvas_style(
	$sample_html,
	array(
		'blockName' => 'lunara/ledger-band',
		'attrs'     => array( 'canvasSurface' => 'dark', 'canvasPadding' => 'compact' ),
	)
);
assert_canvas( false !== strpos( $dark, 'data-lunara-canvas-surface="dark"' ), 'Dark preset sets attribute.' );
assert_canvas( false !== strpos( $dark, 'data-lunara-canvas-padding="compact"' ), 'Compact padding sets attribute.' );
assert_canvas( false !== strpos( $dark, '--lunara-canvas-bg:#0a1520' ), 'Dark preset sets deep navy background.' );

$unknown = lunara_apply_block_canvas_style(
	$sample_html,
	array(
		'blockName' => 'lunara/ledger-band',
		'attrs'     => array( 'canvasSurface' => 'neon-sparkle' ),
	)
);
assert_canvas( $unknown === $sample_html, 'Unknown surface falls back to untouched default.' );

echo "PASS: block-canvas-runtime (all checks passed)\n";
