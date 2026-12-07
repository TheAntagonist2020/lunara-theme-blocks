<?php
/**
 * Shared seams for tests that prove a reader works from post meta alone.
 *
 * A test that requires this file defines no field plugin function. It then
 * runs itself a second time with --field-plugin-traps. In that run the field
 * plugin functions exist, and each one fails the test when it is called. So a
 * reader passes only when it never calls them, whether they exist or not.
 */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

$GLOBALS['fpf_meta']   = array();
$GLOBALS['fpf_checks'] = 0;

function fpf_check( $ok, $message ) {
	++$GLOBALS['fpf_checks'];
	if ( ! $ok ) {
		fwrite( STDERR, 'FAIL: ' . $message . "\n" );
		exit( 1 );
	}
}

function fpf_trap_mode() {
	return in_array( '--field-plugin-traps', isset( $GLOBALS['argv'] ) ? (array) $GLOBALS['argv'] : array(), true );
}

function fpf_field_plugin_functions() {
	return array( 'get_field', 'the_field', 'update_field', 'have_rows', 'the_row', 'get_row_layout', 'get_sub_field', 'acf_add_local_field_group', 'acf_get_field' );
}

if ( fpf_trap_mode() ) {
	foreach ( fpf_field_plugin_functions() as $fpf_name ) {
		eval( 'function ' . $fpf_name . '() { fwrite( STDERR, "FAIL: ' . $fpf_name . '() was called.\n" ); exit( 1 ); }' );
	}
	unset( $fpf_name );
}

/**
 * Run the calling test again with the field plugin functions defined as traps.
 *
 * @param string $file The test file.
 */
function fpf_rerun_with_traps( $file ) {
	if ( fpf_trap_mode() ) {
		return;
	}

	foreach ( fpf_field_plugin_functions() as $name ) {
		fpf_check( ! function_exists( $name ), 'The first run defines no ' . $name . '().' );
	}

	$code = 0;
	passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $file ) . ' --field-plugin-traps', $code );
	if ( 0 !== $code ) {
		fwrite( STDERR, "FAIL: the run with field plugin traps failed.\n" );
		exit( 1 );
	}
}

function fpf_summary( $label ) {
	echo $label . ( fpf_trap_mode() ? ' (field plugin functions present as traps)' : '' ) . ': ' . $GLOBALS['fpf_checks'] . " checks passed.\n";
}

// Post meta, with WordPress's read contract: '' for a missing single value.
function get_post_meta( $post_id, $key = '', $single = false ) {
	$post_id = (int) $post_id;
	if ( '' === $key ) {
		return isset( $GLOBALS['fpf_meta'][ $post_id ] ) ? $GLOBALS['fpf_meta'][ $post_id ] : array();
	}
	return isset( $GLOBALS['fpf_meta'][ $post_id ][ $key ] ) ? $GLOBALS['fpf_meta'][ $post_id ][ $key ] : '';
}
function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['fpf_meta'][ (int) $post_id ][ $key ] = $value;
	$GLOBALS['fpf_meta_writes'][]                 = array( (int) $post_id, $key, $value );
	return true;
}
function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['fpf_meta'][ (int) $post_id ][ $key ] );
	return true;
}
function metadata_exists( $type, $object_id, $key ) {
	return 'post' === $type && isset( $GLOBALS['fpf_meta'][ (int) $object_id ][ $key ] );
}

/**
 * Define one real theme function from its source file.
 *
 * @param string $file Path relative to the theme root.
 * @param string $name Function name.
 */
function fpf_extract( $file, $name ) {
	$tokens = token_get_all( file_get_contents( dirname( __DIR__ ) . '/' . $file ) );
	$total  = count( $tokens );
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || T_FUNCTION !== $token[0] ) {
			continue;
		}
		$j = $i + 1;
		while ( isset( $tokens[ $j ] ) && ( ! is_array( $tokens[ $j ] ) || T_STRING !== $tokens[ $j ][0] ) ) {
			++$j;
		}
		if ( ! isset( $tokens[ $j ][1] ) || $tokens[ $j ][1] !== $name ) {
			continue;
		}
		$code   = '';
		$depth  = 0;
		$opened = false;
		for ( $k = $i; $k < $total; ++$k ) {
			$part  = is_array( $tokens[ $k ] ) ? $tokens[ $k ][1] : $tokens[ $k ];
			$code .= $part;
			if ( '{' === $part || ( is_array( $tokens[ $k ] ) && in_array( $tokens[ $k ][0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
				++$depth;
				$opened = true;
			} elseif ( '}' === $part && 0 === --$depth && $opened ) {
				eval( $code );
				return;
			}
		}
	}
	fwrite( STDERR, 'FAIL: missing function ' . $name . ' in ' . $file . "\n" );
	exit( 1 );
}
