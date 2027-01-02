<?php
/**
 * The colors of a film still: the 6 that carry it, the one that holds the most color, and its place
 * in an order by color. inc/frames.php asks for them one time for each still, in the background.
 *
 * All of it counts in OKLab, where an equal step looks equal.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The still is read at this size: enough for its colors, and little work. */
const LUNARA_STILL_COLORS_SIZE = array( 72, 40 );

/** @return float[] Lightness, green to red, blue to yellow. */
function lunara_oklab( $red, $green, $blue ) {
	static $linear = array();
	if ( ! $linear ) {
		for ( $n = 0; $n < 256; $n++ ) {
			$v            = $n / 255;
			$linear[ $n ] = $v <= .04045 ? $v / 12.92 : ( ( $v + .055 ) / 1.055 ) ** 2.4;
		}
	}
	$r = $linear[ $red ];
	$g = $linear[ $green ];
	$b = $linear[ $blue ];
	$l = ( .4122214708 * $r + .5363325363 * $g + .0514459929 * $b ) ** ( 1 / 3 );
	$m = ( .2119034982 * $r + .6806995451 * $g + .1073969566 * $b ) ** ( 1 / 3 );
	$s = ( .0883024619 * $r + .2817188376 * $g + .6299787005 * $b ) ** ( 1 / 3 );
	return array( .2104542553 * $l + .793617785 * $m - .0040720468 * $s, 1.9779984951 * $l - 2.428592205 * $m + .4505937099 * $s, .0259040371 * $l + .7827717662 * $m - .808675766 * $s );
}

/** @return string An OKLab color as `rrggbb`. */
function lunara_oklab_hex( $color ) {
	list( $light, $a, $b ) = $color;

	$l   = ( $light + .3963377774 * $a + .2158037573 * $b ) ** 3;
	$m   = ( $light - .1055613458 * $a - .0638541728 * $b ) ** 3;
	$s   = ( $light - .0894841775 * $a - 1.291485548 * $b ) ** 3;
	$hex = '';
	foreach ( array( 4.0767416621 * $l - 3.3077115913 * $m + .2309699292 * $s, -1.2684380046 * $l + 2.6097574011 * $m - .3413193965 * $s, -.0041960863 * $l - .7034186147 * $m + 1.707614701 * $s ) as $v ) {
		$v    = min( 1, max( 0, $v ) );
		$hex .= sprintf( '%02x', round( 255 * ( $v <= .0031308 ? $v * 12.92 : 1.055 * $v ** ( 1 / 2.4 ) - .055 ) ) );
	}
	return $hex;
}

/**
 * The part of a still without the black (or white) bars at its edges.
 *
 * @param GdImage $image Still.
 * @return int[] Left, top, width and height of that part.
 */
function lunara_still_without_bars( $image ) {
	$width  = imagesx( $image );
	$height = imagesy( $image );
	$plain  = static function ( $points ) { // Nearly every point of a line is black, or white.
		$black = 0;
		$white = 0;
		foreach ( $points as $color ) {
			$high   = max( ( $color >> 16 ) & 255, ( $color >> 8 ) & 255, $color & 255 );
			$black += $high < 26 ? 1 : 0;
			$white += min( ( $color >> 16 ) & 255, ( $color >> 8 ) & 255, $color & 255 ) > 247 ? 1 : 0;
		}
		return max( $black, $white ) >= .97 * count( $points );
	};
	$row    = static function ( $y ) use ( $image, $width ) {
		return array_map( static fn( $x ) => imagecolorat( $image, $x, $y ), range( 0, $width - 1, 2 ) );
	};
	$column = static function ( $x ) use ( $image, $height ) {
		return array_map( static fn( $y ) => imagecolorat( $image, $x, $y ), range( 0, $height - 1, 2 ) );
	};
	$edges  = static function ( $line, $size ) use ( $plain ) {
		$from = 0;
		$to   = $size;
		while ( $from < .3 * $size && $plain( $line( $from ) ) ) {
			++$from;
		}
		while ( $to > .7 * $size && $plain( $line( $to - 1 ) ) ) {
			--$to;
		}
		return array( $from, $to - $from );
	};
	list( $top, $high )  = $edges( $row, $height );
	list( $left, $wide ) = $edges( $column, $width );
	return $high > .3 * $height && $wide > .3 * $width ? array( $left, $top, $wide, $high ) : array( 0, 0, $width, $height );
}

/**
 * The colors of a still.
 *
 * @param GdImage $image Still.
 * @return array{colors:string[],shares:int[],key:string,kind:string,hue:float,light:float,strength:float} `colors` from dark to
 *         light, `shares` in percent, `key` the color that holds the most of it. `kind` is `hue`, `white`, `grey` or `night`.
 */
function lunara_still_colors( $image ) {
	list( $width, $height )                 = LUNARA_STILL_COLORS_SIZE;
	list( $left, $top, $wide, $high )       = lunara_still_without_bars( $image );
	$small                                  = imagecreatetruecolor( $width, $height );
	imagecopyresampled( $small, $image, 0, 0, $left, $top, $width, $height, $wide, $high );

	$points = array(); // [lightness, a, b, chroma, weight, and the same point in the space of the groups]
	$sum    = array( 0, 0, 0, 0 );
	for ( $y = 0; $y < $height; $y++ ) {
		for ( $x = 0; $x < $width; $x++ ) {
			$color             = imagecolorat( $small, $x, $y );
			list( $l, $a, $b ) = lunara_oklab( ( $color >> 16 ) & 255, ( $color >> 8 ) & 255, $color & 255 );
			$chroma            = sqrt( $a * $a + $b * $b );
			$weight            = .35 + min( $chroma, .2 ) * 9;
			$points[]          = array( $l, $a, $b, $chroma, $weight, $l * .75, $a * 1.6, $b * 1.6 );
			$sum[0]           += $l * .75 * $weight;
			$sum[1]           += $a * 1.6 * $weight;
			$sum[2]           += $b * 1.6 * $weight;
			$sum[3]           += $weight;
		}
	}
	return lunara_still_palette( $points, array( $sum[0] / $sum[3], $sum[1] / $sum[3], $sum[2] / $sum[3] ) ) + lunara_still_key( $points );
}

/**
 * The groups of points with nearly one color.
 *
 * @param array<int,float[]> $points As lunara_still_colors() makes them.
 * @param float[]            $middle Their middle.
 * @return array{colors:string[],shares:int[]}
 */
function lunara_still_palette( $points, $middle ) {
	$count = count( $points );
	$near  = array_fill( 0, $count, INF );
	$far   = static function ( $point, $center ) {
		$x = $point[5] - $center[0];
		$y = $point[6] - $center[1];
		$z = $point[7] - $center[2];
		return $x * $x + $y * $y + $z * $z;
	};
	// 9 starts: the point in the middle, and then each time the one that is farthest from all others.
	$centers = array();
	$best    = 0;
	$least   = INF;
	foreach ( $points as $n => $point ) {
		$d = $far( $point, $middle );
		if ( $d < $least ) {
			$least = $d;
			$best  = $n;
		}
	}
	for ( $k = 0; $k < 9; $k++ ) {
		$centers[] = array_slice( $points[ $best ], 5 );
		$most      = -1;
		$next      = 0;
		foreach ( $points as $n => $point ) {
			$near[ $n ] = min( $near[ $n ], $far( $point, $centers[ $k ] ) );
			$d          = $near[ $n ] * sqrt( $point[4] );
			if ( $d > $most ) {
				$most = $d;
				$next = $n;
			}
		}
		$best = $next;
	}

	$of = array();
	for ( $round = 0; $round < 10; $round++ ) {
		$sums = array_fill( 0, 9, array( 0, 0, 0, 0 ) );
		foreach ( $points as $n => $point ) {
			$least = INF;
			foreach ( $centers as $k => $center ) {
				$x = $point[5] - $center[0];
				$y = $point[6] - $center[1];
				$z = $point[7] - $center[2];
				$d = $x * $x + $y * $y + $z * $z;
				if ( $d < $least ) {
					$least    = $d;
					$of[ $n ] = $k;
				}
			}
			$k              = $of[ $n ];
			$sums[ $k ][0] += $point[5] * $point[4];
			$sums[ $k ][1] += $point[6] * $point[4];
			$sums[ $k ][2] += $point[7] * $point[4];
			$sums[ $k ][3] += $point[4];
		}
		foreach ( $round < 9 ? $sums : array() as $k => $total ) {
			if ( $total[3] ) {
				$centers[ $k ] = array( $total[0] / $total[3], $total[1] / $total[3], $total[2] / $total[3] );
			}
		}
	}

	// A group speaks with its stronger points: the pale ones between two colors belong to neither.
	$groups = array_fill( 0, 9, array() );
	foreach ( $of as $n => $k ) {
		$groups[ $k ][] = $points[ $n ];
	}
	$groups = array_filter( $groups, static fn( $group ) => count( $group ) >= $count * .006 );
	usort( $groups, static fn( $one, $two ) => count( $two ) <=> count( $one ) );
	$colors = array(); // [share, color]
	foreach ( $groups as $group ) {
		$share = count( $group ) / $count;
		usort( $group, static fn( $one, $two ) => $two[3] <=> $one[3] );
		$group = array_slice( $group, 0, max( 4, (int) ( count( $group ) * .6 ) ) );
		$color = array();
		foreach ( array( 0, 1, 2 ) as $part ) {
			$color[] = array_sum( array_column( $group, $part ) ) / count( $group );
		}
		foreach ( $colors as $k => $known ) {
			if ( sqrt( ( ( $known[1][0] - $color[0] ) * .8 ) ** 2 + ( ( $known[1][1] - $color[1] ) * 1.7 ) ** 2 + ( ( $known[1][2] - $color[2] ) * 1.7 ) ** 2 ) < .085 ) {
				foreach ( array( 0, 1, 2 ) as $part ) {
					$colors[ $k ][1][ $part ] = ( $known[1][ $part ] * $known[0] + $color[ $part ] * $share ) / ( $known[0] + $share );
				}
				$colors[ $k ][0] += $share;
				continue 2;
			}
		}
		$colors[] = array( $share, $color );
	}

	// The 6 that say the most: large ones, and small ones with a strong color. The largest is always there.
	$largest = array_search( max( array_column( $colors, 0 ) ), array_column( $colors, 0 ), true );
	$says    = array_map( static fn( $color ) => $color[0] ** .55 * ( .25 + min( .22, hypot( $color[1][1], $color[1][2] ) ) * 7 ), $colors );
	arsort( $says );
	$chosen = array_slice( array_keys( $says ), 0, 6 );
	if ( ! in_array( $largest, $chosen, true ) ) {
		$chosen[ count( $chosen ) - 1 ] = $largest;
	}
	$colors = array_intersect_key( $colors, array_flip( $chosen ) );
	usort( $colors, static fn( $one, $two ) => $one[1][0] <=> $two[1][0] );
	return array(
		'colors' => array_map( static fn( $color ) => lunara_oklab_hex( $color[1] ), $colors ),
		'shares' => array_map( static fn( $color ) => max( 1, (int) round( 100 * $color[0] ) ), $colors ),
	);
}

/**
 * The color that holds the most of a still, and what kind of still it is.
 *
 * @param array<int,float[]> $points As lunara_still_colors() makes them.
 * @return array{key:string,kind:string,hue:float,light:float,strength:float}
 */
function lunara_still_key( $points ) {
	$count = count( $points );
	$hues  = array_fill( 0, 72, 0 );
	$gains = array();
	foreach ( $points as $n => $point ) {
		$hue          = fmod( rad2deg( atan2( $point[2], $point[1] ) ) + 360, 360 );
		$gain         = $point[0] > .13 && $point[0] < .985 ? max( $point[3] - .012, 0 ) ** 1.35 : 0;
		$gains[ $n ]  = array( $hue, $gain );
		$hues[ (int) ( $hue / 5 ) % 72 ] += $gain;
	}
	$most = -1;
	$peak = 0;
	foreach ( $hues as $k => $unused ) {
		$total = 0;
		for ( $by = -6; $by < 7; $by++ ) {
			$total += $hues[ ( $k + $by + 72 ) % 72 ] * exp( -.5 * ( $by / 2.6 ) ** 2 );
		}
		if ( $total > $most ) {
			$most = $total;
			$peak = $k * 5 + 2.5;
		}
	}
	$key    = array( 0, 0, 0 );
	$total  = 0;
	$turn   = 0;
	$near   = 0;
	$strong = 0;
	$light  = 0;
	foreach ( $points as $n => $point ) {
		list( $hue, $gain ) = $gains[ $n ];
		$light             += $point[0];
		$away               = fmod( $hue - $peak + 540, 360 ) - 180;
		if ( abs( $away ) >= 27 ) {
			continue;
		}
		foreach ( array( 0, 1, 2 ) as $part ) {
			$key[ $part ] += $point[ $part ] * $gain;
		}
		$total += $gain;
		$turn  += $away * $gain;
		if ( $point[3] > .035 && $point[0] > .13 && $point[0] < .985 ) {
			++$near;
			$strong += $point[3];
		}
	}
	$total  = max( $total, 1e-9 );
	$chroma = array_column( $points, 3 );
	$mean   = array_sum( $chroma ) / $count;
	sort( $chroma );
	$light /= $count;
	$strong = $near ? $strong / $near : 0;
	$kind   = 'hue';
	if ( ( $mean < .03 && $chroma[ (int) ( .95 * ( $count - 1 ) ) ] < .075 ) || $strong < .03 ) {
		$kind = $light < .24 ? 'night' : ( $light < .62 ? 'grey' : 'white' );
	} elseif ( $light < .17 && $near / $count < .1 ) {
		$kind = 'night';
	}
	return array(
		'key'      => lunara_oklab_hex( array( $key[0] / $total, $key[1] / $total, $key[2] / $total ) ),
		'kind'     => $kind,
		'hue'      => round( fmod( $peak + $turn / $total + 360, 360 ), 1 ),
		'light'    => round( $light, 3 ),
		'strength' => round( $mean, 4 ),
	);
}

/**
 * Stills in the order of their colors: from red over yellow, green and blue to pink, then the white ones, the grey
 * ones and the dark ones. Inside the hues, groups go from dark to light and from light to dark in turns, so that no
 * dark still stands alone between two light ones.
 *
 * @param array<int|string,array<string,mixed>> $stills Name => lunara_still_colors().
 * @param int                                   $size   How many stand in one group.
 * @return array<int,int|string> The names in their order.
 */
function lunara_stills_by_color( $stills, $size = 7 ) {
	$kinds = array( 'hue' => array(), 'white' => array(), 'grey' => array(), 'night' => array() );
	foreach ( $stills as $name => $still ) {
		$kinds[ $still['kind'] ][ $name ] = $still;
	}
	$light = static fn( $one, $two ) => $two['light'] <=> $one['light'];
	uasort( $kinds['hue'], static fn( $one, $two ) => fmod( $one['hue'] + 354, 360 ) <=> fmod( $two['hue'] + 354, 360 ) );
	$order = array();
	foreach ( array_chunk( $kinds['hue'], $size, true ) as $n => $group ) {
		uasort( $group, $light );
		$names = array_keys( $group );
		array_push( $order, ...( $n % 2 ? array_reverse( $names ) : $names ) );
	}
	foreach ( array( 'white', 'grey', 'night' ) as $kind ) {
		uasort( $kinds[ $kind ], $light );
		array_push( $order, ...array_keys( $kinds[ $kind ] ) );
	}
	return $order;
}

/** @return float How bright a color is for the eye, 0 to 1. */
function lunara_oklab_shine( $color ) {
	list( $r, $g, $b ) = array_map(
		static function ( $v ) {
			$v = hexdec( $v ) / 255;
			return $v <= .04045 ? $v / 12.92 : ( ( $v + .055 ) / 1.055 ) ** 2.4;
		},
		str_split( lunara_oklab_hex( $color ), 2 )
	);
	return .2126 * $r + .7152 * $g + .0722 * $b;
}

/**
 * The ground beside a still: its key color, made strong enough for words on it. A still without a color of its own
 * gets the navy of the site. A yellow one keeps its light, and the words on it are dark.
 *
 * @param string $key Key color of the still, `rrggbb`.
 * @return array{tone:string,soft:string,bright:int} The ground, the quieter words on it, and 1 when the words are dark.
 */
function lunara_still_tone( $key ) {
	$of       = static function ( $hex ) {
		return lunara_oklab( ...array_map( 'hexdec', str_split( $hex, 2 ) ) );
	};
	$contrast = static function ( $one, $two ) {
		$shine = array( lunara_oklab_shine( $one ) + .05, lunara_oklab_shine( $two ) + .05 );
		return max( $shine ) / min( $shine );
	};
	$color    = $of( $key );
	$ink      = $of( 'f4efe3' );
	$strength = hypot( $color[1], $color[2] );
	$hue      = fmod( rad2deg( atan2( $color[2], $color[1] ) ) + 360, 360 );
	$warm     = $hue > 42 && $hue < 118;
	$bright   = $warm && $strength > .1;
	if ( $strength < .034 ) {
		$ground = $of( '0f1d2e' );
	} else {
		$deep   = max( .07, min( .17, $strength * 1.3 ) );
		$light  = $bright ? ( $hue > 70 ? .79 : .72 ) : ( $warm ? .36 : ( $hue > 170 && $hue < 240 ? .5 : .46 ) );
		$ground = array( $light, cos( deg2rad( $hue ) ) * $deep, sin( deg2rad( $hue ) ) * $deep );
		while ( ! $bright && $contrast( $ground, $ink ) < 5.6 && $ground[0] > .2 ) {
			$ground[0] -= .01;
		}
	}
	$ink  = $bright ? $of( '050b12' ) : $ink;
	$part = .66;
	do {
		$part += .02;
		$soft  = array_map( static fn( $from, $to ) => $from + ( $to - $from ) * $part, $ground, $ink );
	} while ( $part < 1 && $contrast( $soft, $ground ) < 4.55 );
	return array( 'tone' => lunara_oklab_hex( $ground ), 'soft' => lunara_oklab_hex( $soft ), 'bright' => (int) $bright );
}
