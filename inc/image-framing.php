<?php
/**
 * Public Image Framing, Per-Slot Focal-Point & Cropped Derivative Consumption (3.3.0).
 *
 * Applies editor-saved focal-point coordinates (_lunara_focal_x, _lunara_focal_y,
 * _lunara_image_zoom, _lunara_image_fit, _lunara_image_framing_slots) and non-upscaled
 * baked crop derivatives (_lunara_image_crops) from Lunara_Image_Framing (or direct
 * post/attachment meta when Core is inactive) across all public slots (hero stills,
 * Journal broadsheet/archive/single, review cards, Running Order, and Debrief).
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_normalize_image_framing_slot' ) ) {
	/**
	 * Normalize a public framing slot slug.
	 *
	 * @param mixed $slot Raw slot name.
	 * @return string Canonical slot slug or ''.
	 */
	function lunara_normalize_image_framing_slot( $slot ) {
		if ( ! is_scalar( $slot ) ) {
			return '';
		}
		if ( class_exists( 'Lunara_Image_Framing' ) && method_exists( 'Lunara_Image_Framing', 'sanitize_slot' ) ) {
			return (string) Lunara_Image_Framing::sanitize_slot( $slot );
		}
		$key = strtolower( trim( (string) $slot ) );
		$key = preg_replace( '/[^a-z0-9_\-]/', '', $key );
		$key = str_replace( '-', '_', (string) $key );
		if ( '' === $key ) {
			return '';
		}
		$aliases = array(
			'hero'           => 'hero_banner',
			'backdrop'       => 'hero_banner',
			'front_desk_lead'=> 'hero_banner',
			'stills'         => 'hero_banner',
			'poster'         => 'card',
			'posters'        => 'card',
			'archive'        => 'card',
			'journal_card'   => 'card',
			'journal'        => 'journal_hero',
			'broadsheet'     => 'journal_hero',
			'mobile'         => 'featured',
			'portrait'       => 'featured',
		);
		if ( isset( $aliases[ $key ] ) ) {
			$key = $aliases[ $key ];
		}
		$canonical = array( 'hero_banner', 'card', 'journal_hero', 'context_shot', 'visual_evidence', 'thematic_echo', 'featured' );
		return in_array( $key, $canonical, true ) ? $key : '';
	}
}

if ( ! function_exists( 'lunara_infer_image_framing_slot_from_class' ) ) {
	/**
	 * Infer canonical framing slot from an <img> class attribute.
	 *
	 * @param string $class Image class list.
	 * @return string Canonical slot slug or ''.
	 */
	function lunara_infer_image_framing_slot_from_class( $class ) {
		$class = (string) $class;
		if ( false !== strpos( $class, 'lunara-journal-cinematic-hero-image' ) || false !== strpos( $class, 'lunara-journal-cinematic-hero-img' ) ) {
			return 'journal_hero';
		}
		if (
			false !== strpos( $class, 'lunara-review-visual-image' )
			|| false !== strpos( $class, 'lunara-home-front-desk-lead-media' )
			|| false !== strpos( $class, 'lunara-home-front-desk-companion-media' )
		) {
			return 'hero_banner';
		}
		if (
			false !== strpos( $class, 'lunara-review-grid-poster' )
			|| false !== strpos( $class, 'lunara-review-feature-image' )
			|| false !== strpos( $class, 'lunara-journal-home-card-image' )
			|| false !== strpos( $class, 'lunara-journal-archive-card-image' )
			|| false !== strpos( $class, 'lunara-home-running-order-poster' )
			|| false !== strpos( $class, 'lunara-home-door-media' )
			|| false !== strpos( $class, 'lunara-home-stills-media' )
		) {
			return 'card';
		}
		return '';
	}
}

if ( ! function_exists( 'lunara_read_raw_framing_axes_fallback' ) ) {
	/**
	 * Read stored scalar framing axes directly from post/attachment meta (fallback when Core is inactive).
	 *
	 * @param int $object_id Post or attachment ID.
	 * @return array<string,mixed>
	 */
	function lunara_read_raw_framing_axes_fallback( $object_id ) {
		$object_id = absint( $object_id );
		if ( $object_id <= 0 || ! function_exists( 'get_post_meta' ) ) {
			return array();
		}
		$has_key = static function ( $id, $key ) {
			if ( function_exists( 'metadata_exists' ) ) {
				return (bool) metadata_exists( 'post', $id, $key );
			}
			$v = get_post_meta( $id, $key, true );
			return '' !== $v && null !== $v && array() !== $v;
		};

		$axes = array();
		if ( $has_key( $object_id, '_lunara_focal_x' ) ) {
			$raw = get_post_meta( $object_id, '_lunara_focal_x', true );
			if ( is_scalar( $raw ) && '' !== trim( (string) $raw ) && is_numeric( $raw ) ) {
				$axes['focal_x'] = max( 0, min( 100, (int) round( (float) $raw ) ) );
			}
		}
		if ( $has_key( $object_id, '_lunara_focal_y' ) ) {
			$raw = get_post_meta( $object_id, '_lunara_focal_y', true );
			if ( is_scalar( $raw ) && '' !== trim( (string) $raw ) && is_numeric( $raw ) ) {
				$axes['focal_y'] = max( 0, min( 100, (int) round( (float) $raw ) ) );
			}
		}
		if ( $has_key( $object_id, '_lunara_image_zoom' ) ) {
			$raw = get_post_meta( $object_id, '_lunara_image_zoom', true );
			if ( is_scalar( $raw ) && '' !== trim( (string) $raw ) && is_numeric( $raw ) ) {
				$axes['zoom'] = max( 100, min( 160, (int) round( (float) $raw ) ) );
			}
		}
		if ( $has_key( $object_id, '_lunara_image_fit' ) ) {
			$raw = get_post_meta( $object_id, '_lunara_image_fit', true );
			if ( is_scalar( $raw ) && '' !== trim( (string) $raw ) ) {
				$axes['fit'] = in_array( strtolower( trim( (string) $raw ) ), array( 'contain', 'full' ), true ) ? 'contain' : 'cover';
			}
		}
		return $axes;
	}
}

if ( ! function_exists( 'lunara_get_post_image_framing' ) ) {
	/**
	 * Read validated focal-point framing metadata for a post, optional slot, and optional attachment.
	 *
	 * @param int    $post_id       Post ID.
	 * @param string $slot          Optional slot slug.
	 * @param int    $attachment_id Optional attachment ID.
	 * @return array<string,mixed>
	 */
	function lunara_get_post_image_framing( $post_id, $slot = '', $attachment_id = 0 ) {
		$post_id       = absint( $post_id );
		$attachment_id = absint( $attachment_id );
		$norm_slot     = lunara_normalize_image_framing_slot( $slot );

		if ( ( $post_id > 0 || $attachment_id > 0 ) && class_exists( 'Lunara_Image_Framing' ) && method_exists( 'Lunara_Image_Framing', 'get_framing' ) ) {
			$ref = new ReflectionMethod( 'Lunara_Image_Framing', 'get_framing' );
			if ( $ref->getNumberOfParameters() >= 3 ) {
				return Lunara_Image_Framing::get_framing( $post_id, $norm_slot, $attachment_id );
			}
			if ( $post_id > 0 ) {
				return Lunara_Image_Framing::get_framing( $post_id );
			}
		}

		$default = array(
			'focal_x'         => 50,
			'focal_y'         => 30,
			'zoom'            => 100,
			'fit'             => 'cover',
			'object_position' => '50% 30%',
			'has_custom'      => false,
			'has_crop'        => false,
			'crop_url'        => '',
			'crop_width'      => 0,
			'crop_height'     => 0,
		);
		if ( ( $post_id <= 0 && $attachment_id <= 0 ) || ! function_exists( 'get_post_meta' ) ) {
			return $default;
		}

		$post_axes = $post_id > 0 ? lunara_read_raw_framing_axes_fallback( $post_id ) : array();
		$att_axes  = ( $attachment_id > 0 && $attachment_id !== $post_id ) ? lunara_read_raw_framing_axes_fallback( $attachment_id ) : array();
		$slot_axes = array();
		$crop_url  = '';
		$crop_w    = 0;
		$crop_h    = 0;

		if ( $post_id > 0 && '' !== $norm_slot ) {
			$raw_slots = get_post_meta( $post_id, '_lunara_image_framing_slots', true );
			if ( is_string( $raw_slots ) ) {
				$decoded   = json_decode( $raw_slots, true );
				$raw_slots = is_array( $decoded ) ? $decoded : array();
			}
			if ( is_array( $raw_slots ) && isset( $raw_slots[ $norm_slot ] ) && is_array( $raw_slots[ $norm_slot ] ) ) {
				$entry = $raw_slots[ $norm_slot ];
				if ( isset( $entry['focal_x'] ) && is_scalar( $entry['focal_x'] ) && is_numeric( $entry['focal_x'] ) ) {
					$slot_axes['focal_x'] = max( 0, min( 100, (int) round( (float) $entry['focal_x'] ) ) );
				}
				if ( isset( $entry['focal_y'] ) && is_scalar( $entry['focal_y'] ) && is_numeric( $entry['focal_y'] ) ) {
					$slot_axes['focal_y'] = max( 0, min( 100, (int) round( (float) $entry['focal_y'] ) ) );
				}
				if ( isset( $entry['zoom'] ) && is_scalar( $entry['zoom'] ) && is_numeric( $entry['zoom'] ) ) {
					$slot_axes['zoom'] = max( 100, min( 160, (int) round( (float) $entry['zoom'] ) ) );
				}
				if ( isset( $entry['fit'] ) && is_scalar( $entry['fit'] ) && '' !== trim( (string) $entry['fit'] ) ) {
					$slot_axes['fit'] = in_array( strtolower( trim( (string) $entry['fit'] ) ), array( 'contain', 'full' ), true ) ? 'contain' : 'cover';
				}
				if ( ! empty( $entry['crop_url'] ) && is_scalar( $entry['crop_url'] ) && ! empty( $entry['crop_width'] ) && ! empty( $entry['crop_height'] ) ) {
					$crop_url = trim( (string) $entry['crop_url'] );
					$crop_w   = absint( $entry['crop_width'] );
					$crop_h   = absint( $entry['crop_height'] );
				}
			}
		}

		$merged     = ( '' !== $norm_slot || $attachment_id > 0 )
			? array_merge( $post_axes, $att_axes, $slot_axes )
			: $post_axes;
		$has_crop   = '' !== $crop_url && $crop_w > 0 && $crop_h > 0;
		$has_custom = ! empty( $merged ) || $has_crop;
		if ( ! $has_custom ) {
			return $default;
		}

		$x    = isset( $merged['focal_x'] ) ? (int) $merged['focal_x'] : 50;
		$y    = isset( $merged['focal_y'] ) ? (int) $merged['focal_y'] : 30;
		$zoom = isset( $merged['zoom'] ) ? (int) $merged['zoom'] : 100;
		$fit  = isset( $merged['fit'] ) ? (string) $merged['fit'] : 'cover';

		return array(
			'focal_x'         => $x,
			'focal_y'         => $y,
			'zoom'            => $zoom,
			'fit'             => $fit,
			'object_position' => $x . '% ' . $y . '%',
			'has_custom'      => true,
			'has_crop'        => $has_crop,
			'crop_url'        => $crop_url,
			'crop_width'      => $crop_w,
			'crop_height'     => $crop_h,
		);
	}
}

if ( ! function_exists( 'lunara_post_image_framing_style' ) ) {
	/**
	 * Build inline CSS declarations for an <img> from saved post/slot framing.
	 *
	 * @param int    $post_id       Post ID.
	 * @param string $slot          Optional slot slug.
	 * @param int    $attachment_id Optional attachment ID.
	 * @return string
	 */
	function lunara_post_image_framing_style( $post_id, $slot = '', $attachment_id = 0 ) {
		$f = lunara_get_post_image_framing( $post_id, $slot, $attachment_id );
		if ( empty( $f['has_custom'] ) && empty( $f['has_crop'] ) ) {
			return '';
		}
		$x        = max( 0, min( 100, (int) ( $f['focal_x'] ?? 50 ) ) );
		$y        = max( 0, min( 100, (int) ( $f['focal_y'] ?? 30 ) ) );
		$zoom     = max( 100, min( 160, (int) ( $f['zoom'] ?? 100 ) ) );
		$fit      = ( isset( $f['fit'] ) && in_array( (string) $f['fit'], array( 'contain', 'full' ), true ) ) ? 'contain' : 'cover';
		$has_crop = ! empty( $f['has_crop'] );
		$do_zoom  = ( ! $has_crop && 'cover' === $fit && $zoom > 100 );
		$scale    = $do_zoom ? number_format( $zoom / 100, 2, '.', '' ) : '1';

		$parts = array(
			'--lunara-focal-x:' . $x . '%',
			'--lunara-focal-y:' . $y . '%',
			'--lunara-image-zoom:' . $scale,
			'--lunara-image-fit:' . $fit,
			'object-position:' . $x . '% ' . $y . '%',
			'object-fit:' . $fit,
		);
		if ( $do_zoom ) {
			$parts[] = 'transform-origin:' . $x . '% ' . $y . '%';
			$parts[] = 'transform:scale(' . $scale . ')';
		}
		return implode( ';', $parts ) . ';';
	}
}

if ( ! function_exists( 'lunara_resolve_post_slot_crop' ) ) {
	/**
	 * Resolve a non-upscaled baked crop derivative for a post/slot when fit is cover.
	 *
	 * @param int    $post_id       Post ID.
	 * @param string $slot          Optional slot slug.
	 * @param int    $attachment_id Optional attachment ID.
	 * @param string $target_aspect Optional target aspect ratio (`16:9`, `4:3`, `2:3`, `3:4`).
	 * @return array{url:string,width:int,height:int}|array{}
	 */
	function lunara_resolve_post_slot_crop( $post_id, $slot = '', $attachment_id = 0, $target_aspect = '' ) {
		$post_id       = absint( $post_id );
		$attachment_id = absint( $attachment_id );
		$norm_slot     = lunara_normalize_image_framing_slot( $slot );

		$f = lunara_get_post_image_framing( $post_id, $norm_slot, $attachment_id );
		if ( isset( $f['fit'] ) && in_array( (string) $f['fit'], array( 'contain', 'full' ), true ) ) {
			return array();
		}

		if ( class_exists( 'Lunara_Image_Framing' ) && method_exists( 'Lunara_Image_Framing', 'resolve_slot_image_data' ) ) {
			$resolved = Lunara_Image_Framing::resolve_slot_image_data( $post_id, $norm_slot, $attachment_id, $target_aspect );
			if (
				is_array( $resolved )
				&& ! empty( $resolved['is_cropped'] )
				&& ! empty( $resolved['url'] )
				&& absint( $resolved['width'] ?? 0 ) > 0
				&& absint( $resolved['height'] ?? 0 ) > 0
			) {
				return array(
					'url'    => (string) $resolved['url'],
					'width'  => absint( $resolved['width'] ),
					'height' => absint( $resolved['height'] ),
				);
			}
		}

		if ( ! empty( $f['has_crop'] ) && ! empty( $f['crop_url'] ) && absint( $f['crop_width'] ?? 0 ) > 0 && absint( $f['crop_height'] ?? 0 ) > 0 ) {
			$src_ok = true;
			if ( $attachment_id > 0 && function_exists( 'wp_get_attachment_metadata' ) ) {
				$meta = wp_get_attachment_metadata( $attachment_id );
				if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
					if ( absint( $f['crop_width'] ) > (int) $meta['width'] || absint( $f['crop_height'] ) > (int) $meta['height'] ) {
						$src_ok = false;
					}
				}
			}
			if ( $src_ok ) {
				return array(
					'url'    => (string) $f['crop_url'],
					'width'  => absint( $f['crop_width'] ),
					'height' => absint( $f['crop_height'] ),
				);
			}
		}

		return array();
	}
}

if ( ! function_exists( 'lunara_apply_post_image_framing' ) ) {
	/**
	 * Apply explicit post/slot/attachment focal-point framing and optional baked crop
	 * derivative onto rendered <img> HTML (works for both WP attachments and raw TMDB <img> tags).
	 *
	 * @param string $html          Rendered HTML containing an <img> tag.
	 * @param int    $post_id       Owning post ID.
	 * @param string $slot          Optional slot slug (`hero_banner`, `card`, `journal_hero`, etc.).
	 * @param int    $attachment_id Optional attachment ID.
	 * @param string $target_aspect Optional target aspect ratio (`16:9`, `4:3`, `2:3`, `3:4`).
	 * @return string
	 */
	function lunara_apply_post_image_framing( $html, $post_id, $slot = '', $attachment_id = 0, $target_aspect = '' ) {
		$html = (string) $html;
		if ( '' === trim( $html ) || false === stripos( $html, '<img' ) ) {
			return $html;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $html;
		}

		$post_id       = absint( $post_id );
		$attachment_id = absint( $attachment_id );
		if ( $post_id <= 0 && $attachment_id <= 0 ) {
			return $html;
		}

		$norm_slot     = lunara_normalize_image_framing_slot( $slot );
		$crop          = lunara_resolve_post_slot_crop( $post_id, $norm_slot, $attachment_id, $target_aspect );
		$framing_style = lunara_post_image_framing_style( $post_id, $norm_slot, $attachment_id );

		if ( '' === $framing_style && empty( $crop ) ) {
			return $html;
		}

		if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$processor = new WP_HTML_Tag_Processor( $html );
			if ( $processor->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
				if ( ! empty( $crop['url'] ) ) {
					$processor->set_attribute( 'src', $crop['url'] );
					$processor->set_attribute( 'width', (string) $crop['width'] );
					$processor->set_attribute( 'height', (string) $crop['height'] );
					$processor->remove_attribute( 'srcset' );
				}
				if ( '' !== $framing_style ) {
					$existing = trim( (string) $processor->get_attribute( 'style' ) );
					// Strip any earlier auto-injected framing vars from get_the_ID() filter when explicit $post_id overrides it.
					if ( '' !== $existing && '1' === (string) $processor->get_attribute( 'data-lunara-framed' ) ) {
						$existing = trim( (string) preg_replace( '/(?:--lunara-(?:focal-x|focal-y|image-zoom|image-fit)|object-position|object-fit|transform-origin|transform)\s*:[^;]+;?/i', '', $existing ) );
					}
					$merged = '' !== $existing ? rtrim( $existing, ';' ) . ';' . $framing_style : $framing_style;
					$processor->set_attribute( 'style', $merged );
					$processor->set_attribute( 'data-lunara-framed', '1' );
				}
				return $processor->get_updated_html();
			}
		}

		// Regex fallback when WP_HTML_Tag_Processor is absent (portable CLI test harnesses).
		return (string) preg_replace_callback(
			'/<img\b([^>]*)>/i',
			static function ( $matches ) use ( $crop, $framing_style ) {
				$attrs = $matches[1];
				if ( ! empty( $crop['url'] ) ) {
					$esc_url = function_exists( 'esc_url' ) ? esc_url( $crop['url'] ) : htmlspecialchars( $crop['url'], ENT_QUOTES, 'UTF-8' );
					if ( preg_match( '/\bsrc="[^"]*"/i', $attrs ) ) {
						$attrs = (string) preg_replace( '/\bsrc="[^"]*"/i', 'src="' . $esc_url . '"', $attrs, 1 );
					} else {
						$attrs .= ' src="' . $esc_url . '"';
					}
					if ( preg_match( '/\bwidth="[^"]*"/i', $attrs ) ) {
						$attrs = (string) preg_replace( '/\bwidth="[^"]*"/i', 'width="' . (int) $crop['width'] . '"', $attrs, 1 );
					} else {
						$attrs .= ' width="' . (int) $crop['width'] . '"';
					}
					if ( preg_match( '/\bheight="[^"]*"/i', $attrs ) ) {
						$attrs = (string) preg_replace( '/\bheight="[^"]*"/i', 'height="' . (int) $crop['height'] . '"', $attrs, 1 );
					} else {
						$attrs .= ' height="' . (int) $crop['height'] . '"';
					}
					$attrs = (string) preg_replace( '/\s+srcset="[^"]*"/i', '', $attrs );
				}

				if ( '' !== $framing_style ) {
					$esc_style = function_exists( 'esc_attr' ) ? esc_attr( $framing_style ) : htmlspecialchars( $framing_style, ENT_QUOTES, 'UTF-8' );
					if ( preg_match( '/\bstyle="([^"]*)"/i', $attrs, $sm ) ) {
						$existing = trim( $sm[1] );
						if ( false !== strpos( $attrs, 'data-lunara-framed="1"' ) ) {
							$existing = trim( (string) preg_replace( '/(?:--lunara-(?:focal-x|focal-y|image-zoom|image-fit)|object-position|object-fit|transform-origin|transform)\s*:[^;]+;?/i', '', $existing ) );
						}
						$merged = '' !== $existing ? rtrim( $existing, ';' ) . ';' . $esc_style : $esc_style;
						$attrs  = (string) preg_replace( '/\bstyle="[^"]*"/i', 'style="' . $merged . '"', $attrs, 1 );
					} else {
						$attrs .= ' style="' . $esc_style . '"';
					}
					if ( false === stripos( $attrs, 'data-lunara-framed=' ) ) {
						$attrs .= ' data-lunara-framed="1"';
					}
				}
				return '<img' . $attrs . '>';
			},
			$html,
			1
		);
	}
}

if ( ! function_exists( 'lunara_apply_post_image_framing_attrs' ) ) {
	/**
	 * Merge saved focal-point styling onto featured images rendered via WordPress attachment helpers.
	 *
	 * Note: Multi-post surfaces (Homepage Cover, Running Order, Stills that Rhyme, Review/Journal grids)
	 * also call lunara_apply_post_image_framing() with explicit $post_id & $slot so global get_the_ID()
	 * never leaks across cards.
	 *
	 * @param array<string,string> $attr       Image attributes.
	 * @param WP_Post|null         $attachment Attachment post.
	 * @return array<string,string>
	 */
	function lunara_apply_post_image_framing_attrs( $attr, $attachment = null ) {
		if ( ( function_exists( 'is_admin' ) && is_admin() ) || ! is_array( $attr ) ) {
			return $attr;
		}
		$class = (string) ( $attr['class'] ?? '' );
		$slot  = lunara_infer_image_framing_slot_from_class( $class );
		if ( '' === $slot ) {
			return $attr;
		}

		$post_id       = function_exists( 'get_the_ID' ) ? absint( get_the_ID() ) : 0;
		$attachment_id = ( is_object( $attachment ) && isset( $attachment->ID ) ) ? absint( $attachment->ID ) : 0;
		if ( $post_id <= 0 && $attachment_id <= 0 ) {
			return $attr;
		}

		$crop = lunara_resolve_post_slot_crop( $post_id, $slot, $attachment_id );
		if ( ! empty( $crop['url'] ) ) {
			$attr['src']    = $crop['url'];
			$attr['width']  = (string) $crop['width'];
			$attr['height'] = (string) $crop['height'];
			unset( $attr['srcset'] );
		}

		$framing_style = lunara_post_image_framing_style( $post_id, $slot, $attachment_id );
		if ( '' === $framing_style ) {
			return $attr;
		}

		$existing                   = trim( (string) ( $attr['style'] ?? '' ) );
		$attr['style']              = '' !== $existing ? rtrim( $existing, ';' ) . ';' . $framing_style : $framing_style;
		$attr['data-lunara-framed'] = '1';
		return $attr;
	}
	add_filter( 'wp_get_attachment_image_attributes', 'lunara_apply_post_image_framing_attrs', 20, 2 );
}
