<?php
/**
 * Modular Essay Builder — front-end renderer (Design Spec §12 / §19A).
 *
 * Renders the essay modules stored on journal entries, posts and reviews after
 * the main content: prose passages, pull-quotes, inset frames, widescreen
 * video spreads, and full-bleed cinematic banners. The modules are plain post
 * meta. This file reads them directly and calls no field plugin. Every media
 * module carries the spec's media guards — hairline borders and soft drops —
 * via the scoped CSS in style.css. Per the spec's Preview Rule, nothing renders
 * in the editor.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_essay_module_sub_fields' ) ) {
	/**
	 * The sub-fields each essay layout stores.
	 *
	 * @return array<string,string[]> Layout name => sub-field names.
	 */
	function lunara_essay_module_sub_fields() {
		return array(
			'prose'         => array( 'text' ),
			'pullquote'     => array( 'quote', 'attribution' ),
			'inset_frame'   => array( 'image', 'caption', 'side' ),
			'video_spread'  => array( 'video', 'note' ),
			'cinema_banner' => array( 'image', 'kicker', 'title' ),
		);
	}
}

if ( ! function_exists( 'lunara_get_essay_module_rows' ) ) {
	/**
	 * Read the stored essay modules of a post, in order.
	 *
	 * The stored shape is the flexible-content one. The essay_modules key holds
	 * the ordered layout names. Each value sits in its own meta row named
	 * essay_modules_{i}_{sub}. A list of full rows, each with a layout name and
	 * its values, is read as well.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int,array<string,mixed>> Rows with a 'layout' key plus the sub-field values.
	 */
	function lunara_get_essay_module_rows( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return array();
		}

		if ( function_exists( 'lunara_get_essay_modules' ) ) {
			return lunara_get_essay_modules( $post_id );
		}

		$stored = get_post_meta( $post_id, 'essay_modules', true );
		if ( ! is_array( $stored ) || empty( $stored ) ) {
			return array();
		}

		$sub_fields = lunara_essay_module_sub_fields();
		$rows       = array();

		foreach ( array_values( $stored ) as $index => $entry ) {
			$inline = is_array( $entry ) ? $entry : array();
			if ( is_array( $entry ) ) {
				$entry = isset( $entry['acf_fc_layout'] ) ? $entry['acf_fc_layout'] : ( isset( $entry['layout'] ) ? $entry['layout'] : '' );
			}

			$layout = is_scalar( $entry ) ? (string) $entry : '';
			if ( ! isset( $sub_fields[ $layout ] ) ) {
				continue;
			}

			$row = array( 'layout' => $layout );
			foreach ( $sub_fields[ $layout ] as $sub_field ) {
				$value = array_key_exists( $sub_field, $inline )
					? $inline[ $sub_field ]
					: get_post_meta( $post_id, 'essay_modules_' . $index . '_' . $sub_field, true );

				$row[ $sub_field ] = is_scalar( $value ) ? $value : '';
			}

			$rows[] = $row;
		}

		return $rows;
	}
}

if ( ! function_exists( 'lunara_essay_format_prose' ) ) {
	/**
	 * Format a stored prose passage the way post content is formatted.
	 *
	 * The passage is stored as editor text. Embeds, typography, paragraphs,
	 * image tags and shortcodes are applied here, in the order WordPress uses
	 * for post content.
	 *
	 * @param string $text Stored editor text.
	 * @return string
	 */
	function lunara_essay_format_prose( $text ) {
		$text = (string) $text;
		if ( '' === trim( $text ) ) {
			return '';
		}

		if ( isset( $GLOBALS['wp_embed'] ) && is_object( $GLOBALS['wp_embed'] ) ) {
			$text = $GLOBALS['wp_embed']->run_shortcode( $text );
			$text = $GLOBALS['wp_embed']->autoembed( $text );
		}

		$text = wptexturize( $text );
		$text = wpautop( $text );
		$text = shortcode_unautop( $text );
		$text = wp_filter_content_tags( $text );
		$text = capital_P_dangit( $text );
		$text = do_shortcode( $text );

		return convert_smilies( $text );
	}
}

if ( ! function_exists( 'lunara_essay_video_embed_html' ) ) {
	/**
	 * Embed markup for a stored video address.
	 *
	 * The stored value is the address the editor pasted. WordPress resolves it
	 * through its own oEmbed providers. Anything that is not a web address is
	 * ignored.
	 *
	 * The provider answer is kept for seven days, so a page render makes no
	 * outbound request for a video it already knows. A failed lookup is kept
	 * for ten minutes only. A provider that is down slows one render in that
	 * window, not every render, and the video returns soon after the provider
	 * does. This step asks the providers WordPress already trusts and never
	 * fetches the stored address itself.
	 *
	 * An address no provider answers goes to the WordPress embed handler, as
	 * before. That handler keeps its own answer with the post, so its result
	 * is not stored a second time here.
	 *
	 * @param string $url Stored video address.
	 * @return string
	 */
	function lunara_essay_video_embed_html( $url ) {
		$url = trim( (string) $url );
		if ( 1 !== preg_match( '#^https?://#i', $url ) ) {
			return '';
		}

		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( '' === $url ) {
			return '';
		}

		$size      = array(
			'width'  => 640,
			'height' => 390,
		);
		$cache_key = 'lunara_essay_embed_v1_' . md5( $url . '|' . $size['width'] . 'x' . $size['height'] );
		$cached    = get_transient( $cache_key );
		$embed     = is_array( $cached ) && isset( $cached['html'] ) && is_string( $cached['html'] ) ? $cached['html'] : null;

		if ( null === $embed ) {
			$embed = wp_oembed_get( $url, array_merge( $size, array( 'discover' => false ) ) );
			$embed = is_string( $embed ) ? trim( $embed ) : '';

			set_transient( $cache_key, array( 'html' => $embed ), '' !== $embed ? 7 * DAY_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
		}

		if ( '' === $embed && isset( $GLOBALS['wp_embed'] ) && is_object( $GLOBALS['wp_embed'] ) ) {
			$embed = $GLOBALS['wp_embed']->shortcode( $size, $url );
			$embed = is_string( $embed ) ? trim( $embed ) : '';
		}

		return $embed;
	}
}

if ( ! function_exists( 'lunara_render_essay_modules' ) ) {
	/**
	 * Build the full module stack for a post. '' when the post stores no
	 * modules — the essay then reads exactly as before.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	function lunara_render_essay_modules( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return '';
		}

		$modules = array();

		foreach ( lunara_get_essay_module_rows( $post_id ) as $row ) {
			switch ( $row['layout'] ) {
				case 'prose':
					$text = trim( lunara_essay_format_prose( $row['text'] ) );
					if ( '' !== $text ) {
						$modules[] = '<div class="lunara-essay-module lunara-essay-prose">' . wp_kses_post( $text ) . '</div>';
					}
					break;

				case 'pullquote':
					$quote = trim( (string) $row['quote'] );
					if ( '' === $quote ) {
						break;
					}
					$attribution = trim( (string) $row['attribution'] );
					$html        = '<figure class="lunara-essay-module lunara-essay-pullquote">';
					$html       .= '<blockquote>' . esc_html( $quote ) . '</blockquote>';
					if ( '' !== $attribution ) {
						$html .= '<figcaption>' . esc_html( $attribution ) . '</figcaption>';
					}
					$html     .= '</figure>';
					$modules[] = $html;
					break;

				case 'inset_frame':
					$image_id = (int) $row['image'];
					if ( $image_id <= 0 ) {
						break;
					}
					$caption = trim( (string) $row['caption'] );
					$side    = 'left' === $row['side'] ? 'left' : 'right';
					$img     = wp_get_attachment_image(
						$image_id,
						'large',
						false,
						array(
							'loading'  => 'lazy',
							'decoding' => 'async',
							'sizes'    => '(max-width: 760px) 100vw, 340px',
						)
					);
					if ( '' === $img ) {
						break;
					}
					$html  = '<figure class="lunara-essay-module lunara-essay-inset is-' . esc_attr( $side ) . '">';
					$html .= '<span class="lunara-essay-media-guard">' . $img . '</span>';
					if ( '' !== $caption ) {
						$html .= '<figcaption>' . esc_html( $caption ) . '</figcaption>';
					}
					$html     .= '</figure>';
					$modules[] = $html;
					break;

				case 'video_spread':
					$embed = lunara_essay_video_embed_html( $row['video'] );
					if ( '' === $embed ) {
						break;
					}
					$note  = trim( (string) $row['note'] );
					$html  = '<figure class="lunara-essay-module lunara-essay-video">';
					$html .= '<div class="lunara-essay-video-frame lunara-essay-media-guard">' . $embed . '</div>'; // oEmbed HTML from WordPress, provider-sanitized.
					if ( '' !== $note ) {
						$html .= '<figcaption>' . esc_html( $note ) . '</figcaption>';
					}
					$html     .= '</figure>';
					$modules[] = $html;
					break;

				case 'cinema_banner':
					$image_id = (int) $row['image'];
					if ( $image_id <= 0 ) {
						break;
					}
					$kicker = trim( (string) $row['kicker'] );
					$title  = trim( (string) $row['title'] );
					$img    = wp_get_attachment_image(
						$image_id,
						'full',
						false,
						array(
							'loading'  => 'lazy',
							'decoding' => 'async',
							'sizes'    => '100vw',
						)
					);
					if ( '' === $img ) {
						break;
					}
					$html  = '<figure class="lunara-essay-module lunara-essay-banner">';
					$html .= '<div class="lunara-essay-banner-media">' . $img . '</div>';
					if ( '' !== $kicker || '' !== $title ) {
						$html .= '<figcaption class="lunara-essay-banner-copy">';
						if ( '' !== $kicker ) {
							$html .= '<span class="lunara-essay-banner-kicker">' . esc_html( $kicker ) . '</span>';
						}
						if ( '' !== $title ) {
							$html .= '<span class="lunara-essay-banner-title">' . esc_html( $title ) . '</span>';
						}
						$html .= '</figcaption>';
					}
					$html     .= '</figure>';
					$modules[] = $html;
					break;
			}
		}

		if ( empty( $modules ) ) {
			return '';
		}

		return '<section class="lunara-essay-modules" aria-label="' . esc_attr__( 'Essay', 'lunara-film' ) . '">' . implode( '', $modules ) . '</section>';
	}
}

if ( ! function_exists( 'lunara_essay_append_modules' ) ) {
	/**
	 * Append the module stack after the main content on singular journal
	 * entries and posts. Runs once per post per request.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	function lunara_essay_append_modules( $content ) {
		static $rendered = array();

		if ( ! is_singular( array( 'journal', 'post', 'review' ) ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 || isset( $rendered[ $post_id ] ) ) {
			return $content;
		}
		$rendered[ $post_id ] = true;

		$modules = lunara_render_essay_modules( $post_id );
		if ( '' === $modules ) {
			return $content;
		}

		return $content . $modules;
	}
	add_filter( 'the_content', 'lunara_essay_append_modules', 20 );
}
