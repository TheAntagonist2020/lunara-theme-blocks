<?php
/**
 * Home front desk (3.2.119): the masthead as a printed program.
 *
 * The dateline and wordmark introduce Now Showing. Its lead review and
 * landscape still sit above the Reviews, Journal, and Oscars doors. Review
 * headlines split into the film and the take, as on the Review page.
 * Site Studio and Customizer settings keep their meaning:
 * logo sizes, masthead padding and gap, density and route-door prominence and
 * height. The former live signal bar and the Journal/Ledger signal cards are
 * retired; Journal and the Ledger keep their doors and their own sections.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lunara_home_front_door_excerpt( $text, $words = 24 ) {
	$text = trim( wp_strip_all_tags( (string) $text ) );

	if ( '' === $text ) {
		return '';
	}

	return wp_trim_words( $text, max( 8, absint( $words ) ), '...' );
}

function lunara_get_home_front_door_lead() {
	$latest_review    = function_exists( 'lunara_get_latest_review_post' ) ? lunara_get_latest_review_post() : null;
	$latest_review_id = ( $latest_review instanceof WP_Post ) ? absint( $latest_review->ID ) : 0;

	if ( function_exists( 'lunara_get_cinematic_hero_slides' ) ) {
		$slides = lunara_get_cinematic_hero_slides( 1 );
		if ( ! empty( $slides[0] ) && is_array( $slides[0] ) ) {
			$slide   = $slides[0];
			$post_id = absint( $slide['post_id'] ?? ( $slide['id'] ?? $latest_review_id ) );

			return array(
				'post_id' => $post_id,
				'kicker'  => trim( (string) ( $slide['kicker'] ?? __( 'Lead Editorial', 'lunara-film' ) ) ),
				'title'   => trim( (string) ( $slide['title'] ?? get_bloginfo( 'name' ) ) ),
				'excerpt' => lunara_home_front_door_excerpt( $slide['excerpt'] ?? '', 30 ),
				'url'     => trim( (string) ( $slide['url'] ?? home_url( '/' ) ) ),
				'cta'     => trim( (string) ( $slide['cta'] ?? __( 'Read the file', 'lunara-film' ) ) ),
				'image'   => trim( (string) ( $slide['image'] ?? '' ) ),
			);
		}
	}

	if ( $latest_review instanceof WP_Post ) {
		return array(
			'post_id' => $latest_review_id,
			'kicker'  => __( 'Latest Review', 'lunara-film' ),
			'title'   => get_the_title( $latest_review ),
			'excerpt' => lunara_home_front_door_excerpt( get_the_excerpt( $latest_review ), 30 ),
			'url'     => get_permalink( $latest_review ),
			'cta'     => __( 'Read the review', 'lunara-film' ),
			'image'   => lunara_home_front_door_review_still_url( $latest_review->ID ),
		);
	}

	return array(
		'post_id' => 0,
		'kicker'  => __( 'Lunara Film', 'lunara-film' ),
		'title'   => __( 'Film criticism, Journal files, and a living Oscar Ledger.', 'lunara-film' ),
		'excerpt' => __( 'The front door follows the work moving now: reviews, desk entries, and the archive record behind them.', 'lunara-film' ),
		'url'     => home_url( '/reviews/' ),
		'cta'     => __( 'Start with reviews', 'lunara-film' ),
		'image'   => '',
	);
}

/**
 * A review's landscape still, right-sized, or '' when it has none.
 *
 * @param int $review_id Review post ID.
 * @return string
 */
function lunara_home_front_door_review_still_url( $review_id ) {
	$image = function_exists( 'lunara_get_review_hero_image_url' )
		? trim( (string) lunara_get_review_hero_image_url( $review_id ) )
		: '';

	if ( '' !== $image && function_exists( 'lunara_rightsize_backdrop_url' ) ) {
		$image = lunara_rightsize_backdrop_url( $image );
	}

	return $image;
}

/**
 * Render a front-desk still with priority reserved for the lead.
 *
 * @param string $image_url Image URL.
 * @param bool   $is_lead   Whether this is the lead still.
 * @param int    $post_id   Optional owning post ID for focal-point framing.
 * @param string $slot      Optional framing slot slug.
 * @return string
 */
function lunara_home_front_door_still( $image_url, $is_lead, $post_id = 0, $slot = 'hero_banner' ) {
	$image_url = trim( (string) $image_url );
	if ( '' === $image_url ) {
		return '';
	}

	$post_id = absint( $post_id );
	$class   = $is_lead ? 'lunara-home-front-desk-lead-media skip-lazy no-lazy' : 'lunara-home-front-desk-companion-media';
	// 3.2.154: a companion is full width to 820px, 328-440px in the two-up
	// to 1100px and 300-417px beside the lead above; it is not the lead's width.
	$sizes = $is_lead
		? ( function_exists( 'lunara_image_sizes_for' ) ? lunara_image_sizes_for( 'front-desk-lead' ) : '(max-width: 820px) calc(100vw - 36px - max(32px, 8vw)), min(calc(93.2vw - clamp(32px, 8vw, 96px)), 1320px)' )
		: ( function_exists( 'lunara_image_sizes_for' ) ? lunara_image_sizes_for( 'front-desk-companion' ) : '(max-width: 820px) calc(100vw - 64px), (max-width: 1100px) 440px, (max-width: 1280px) 340px, 420px' );
	$attrs = array(
		'class'    => $class,
		'alt'      => '',
		'loading'  => $is_lead ? 'eager' : 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
	);
	if ( $is_lead ) {
		$attrs['fetchpriority'] = 'high';
	}

	$attachment_id = function_exists( 'attachment_url_to_postid' )
		? absint( function_exists( 'lunara_attachment_id_for_url' ) ? lunara_attachment_id_for_url( (string) preg_replace( '/\?.*$/', '', $image_url ) ) : attachment_url_to_postid( (string) preg_replace( '/\?.*$/', '', $image_url ) ) )
		: 0;

	if ( $attachment_id ) {
		$image_html = wp_get_attachment_image( $attachment_id, 'lunara-hero-spotlight', false, $attrs );
		if ( '' !== trim( (string) $image_html ) ) {
			if ( $post_id > 0 && function_exists( 'lunara_apply_post_image_framing' ) ) {
				$image_html = lunara_apply_post_image_framing( (string) $image_html, $post_id, $slot, $attachment_id );
			}
			return (string) $image_html;
		}
	}

	// 3.2.152: a companion frame is 358px wide on a phone and 420px on desktop,
	// but its only source was the 1600px crop. The candidates are CDN crops to
	// the same 16:9 frame. The Reviews door can reuse the remote lead's
	// single source.
	$still_set = ! $is_lead && function_exists( 'lunara_image_cdn_crop_srcset' )
		? lunara_image_cdn_crop_srcset( $image_url, 16, 9, array( 420, 640, 840, 1200, 1600 ), 1600 )
		: array( 'src' => '', 'srcset' => '' );

	$html = sprintf(
		'<img class="%1$s" src="%2$s" alt="" width="1920" height="1080" loading="%3$s" decoding="async"%4$s sizes="%5$s"%6$s>',
		esc_attr( $class ),
		esc_url( '' !== $still_set['src'] ? $still_set['src'] : $image_url ),
		$is_lead ? 'eager' : 'lazy',
		$is_lead ? ' fetchpriority="high"' : '',
		esc_attr( $sizes ),
		'' !== $still_set['srcset'] ? ' srcset="' . esc_attr( $still_set['srcset'] ) . '"' : ''
	);

	if ( $post_id > 0 && function_exists( 'lunara_apply_post_image_framing' ) ) {
		$html = lunara_apply_post_image_framing( $html, $post_id, $slot, 0 );
	}

	return $html;
}

/**
 * Render a lazy door image. The covering frame changes shape at breakpoints,
 * so the responsive sources are uncropped. The Reviews door uses the
 * lead's single URL and can reuse its download.
 *
 * @param string $image_url Image URL.
 * @param int    $image_id  Attachment ID when the picture is an upload, else 0.
 * @param bool   $shared    Whether the door uses the lead still's single URL.
 * @param int    $post_id   Optional owning post ID for focal-point framing.
 * @param string $slot      Optional framing slot slug.
 * @return string
 */
function lunara_home_front_door_door_still( $image_url, $image_id = 0, $shared = false, $post_id = 0, $slot = 'card' ) {
	$image_url = trim( (string) $image_url );
	if ( '' === $image_url ) {
		return '';
	}

	$post_id = absint( $post_id );
	$sizes   = function_exists( 'lunara_image_sizes_for' )
		? lunara_image_sizes_for( 'front-door' )
		: '(max-width: 640px) max(calc(100vw - 36px - max(32px, 8vw)), 365px), (max-width: 820px) 410px, clamp(409px, 37.33vw, 498px)';
	$attrs = array(
		'class'    => 'lunara-home-door-media',
		'alt'      => '',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
	);

	if ( ! $shared ) {
		$image_id = absint( $image_id );
		if ( ! $image_id && function_exists( 'attachment_url_to_postid' ) ) {
			$clean    = (string) preg_replace( '/\?.*$/', '', $image_url );
			$image_id = absint( function_exists( 'lunara_attachment_id_for_url' ) ? lunara_attachment_id_for_url( $clean ) : attachment_url_to_postid( $clean ) );
		}
		if ( $image_id && function_exists( 'wp_get_attachment_image' ) ) {
			// 'full' with its sizes: WordPress lists the same-ratio renditions.
			$image_html = wp_get_attachment_image( $image_id, 'full', false, $attrs );
			if ( '' !== trim( (string) $image_html ) ) {
				if ( $post_id > 0 && function_exists( 'lunara_apply_post_image_framing' ) ) {
					$image_html = lunara_apply_post_image_framing( (string) $image_html, $post_id, $slot, $image_id );
				}
				return (string) $image_html;
			}
		}
	}

	$still_set = ! $shared && function_exists( 'lunara_image_cdn_width_srcset' )
		? lunara_image_cdn_width_srcset( $image_url, array( 420, 640, 840, 1200, 1600 ), 1600 )
		: array( 'src' => '', 'srcset' => '' );

	$html = sprintf(
		'<img class="%1$s" src="%2$s" alt="" width="1920" height="1080" loading="lazy" decoding="async" sizes="%3$s"%4$s>',
		esc_attr( $attrs['class'] ),
		esc_url( '' !== $still_set['src'] ? $still_set['src'] : $image_url ),
		esc_attr( $sizes ),
		'' !== $still_set['srcset'] ? ' srcset="' . esc_attr( $still_set['srcset'] ) . '"' : ''
	);

	if ( $post_id > 0 && function_exists( 'lunara_apply_post_image_framing' ) ) {
		$html = lunara_apply_post_image_framing( $html, $post_id, $slot, absint( $image_id ) );
	}

	return $html;
}

/**
 * The film name alone from a review headline ("Film – Take" gives "Film").
 *
 * @param string $title Plain-text headline.
 * @return string
 */
function lunara_home_front_door_film_name( $title ) {
	$parts = function_exists( 'lunara_split_review_headline' ) ? lunara_split_review_headline( $title ) : array( (string) $title );

	return trim( (string) ( $parts[0] ?? $title ) );
}

/**
 * Recent Journal wire headlines + timestamps for the cover's Live Journal Wire strip.
 *
 * Runs before lunara_get_home_front_door_journal() so the single-entry door query
 * contract remains untouched.
 *
 * @param int $limit Max wire entries.
 * @return array<int,array{post_id:int,title:string,url:string,time:string,image:string}>
 */
function lunara_get_home_front_door_wire_items( $limit = 3 ) {
	$limit = max( 1, min( 4, absint( $limit ) ) );
	$items = array();

	if ( class_exists( 'Lunara_Journal_Publishing' ) && method_exists( 'Lunara_Journal_Publishing', 'status' ) ) {
		$status = Lunara_Journal_Publishing::status();
		$recent = is_array( $status['recent_published'] ?? null ) ? $status['recent_published'] : array();
		foreach ( array_slice( $recent, 0, $limit ) as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$title = trim( wp_strip_all_tags( (string) ( $entry['title'] ?? '' ) ) );
			$url   = trim( (string) ( $entry['url'] ?? ( $entry['permalink'] ?? '' ) ) );
			if ( '' === $title || '' === $url ) {
				continue;
			}
			$ts   = trim( (string) ( $entry['published_at'] ?? ( $entry['date'] ?? '' ) ) );
			$time = '';
			if ( '' !== $ts ) {
				$unix = strtotime( $ts );
				if ( false !== $unix ) {
					$time = function_exists( 'wp_date' ) ? (string) wp_date( 'M j · g:i A', $unix ) : gmdate( 'M j · g:i A', $unix );
				}
			}
			$items[] = array(
				'post_id' => absint( $entry['id'] ?? ( $entry['post_id'] ?? 0 ) ),
				'title'   => $title,
				'url'     => $url,
				'time'    => $time,
				'image'   => trim( (string) ( $entry['image_url'] ?? ( $entry['thumbnail'] ?? '' ) ) ),
			);
		}
		if ( ! empty( $items ) ) {
			return $items;
		}
	}

	if ( ! class_exists( 'WP_Query' ) ) {
		return array();
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'journal',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);
	if ( empty( $query->posts ) || ! is_array( $query->posts ) ) {
		return array();
	}

	foreach ( array_slice( $query->posts, 0, $limit ) as $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			continue;
		}
		$title = trim( wp_strip_all_tags( (string) get_the_title( $post ) ) );
		$url   = trim( (string) get_permalink( $post ) );
		if ( '' === $title || '' === $url ) {
			continue;
		}
		$time = '';
		if ( ! empty( $post->post_date ) ) {
			$unix = strtotime( (string) $post->post_date );
			if ( false !== $unix ) {
				$time = function_exists( 'wp_date' ) ? (string) wp_date( 'M j · g:i A', $unix ) : gmdate( 'M j · g:i A', $unix );
			}
		} elseif ( function_exists( 'get_the_date' ) ) {
			$time = trim( (string) get_the_date( 'M j', $post ) );
		}
		$img_id = function_exists( 'get_post_thumbnail_id' ) ? absint( get_post_thumbnail_id( $post->ID ) ) : 0;
		if ( ! $img_id && function_exists( 'lunara_get_journal_visual_context' ) ) {
			$jctx   = lunara_get_journal_visual_context( $post->ID );
			$img_id = absint( $jctx['attachment_id'] ?? 0 );
		}
		$img = ( $img_id && function_exists( 'wp_get_attachment_image_url' ) ) ? trim( (string) wp_get_attachment_image_url( $img_id, 'full' ) ) : '';

		$items[] = array(
			'post_id' => absint( $post->ID ),
			'title'   => $title,
			'url'     => $url,
			'time'    => $time,
			'image'   => $img,
		);
	}

	return $items;
}

/**
 * The newest published Journal entry, for the Journal door (3.2.161).
 *
 * @return array{post_id:int,title:string,url:string,image:string,image_id:int}
 */
function lunara_get_home_front_door_journal() {
	$empty = array(
		'post_id'  => 0,
		'title'    => '',
		'url'      => '',
		'image'    => '',
		'image_id' => 0,
	);
	if ( ! class_exists( 'WP_Query' ) ) {
		return $empty;
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'journal',
			'post_status'         => 'publish',
			'posts_per_page'      => 1,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);
	$post  = $query->posts[0] ?? null;
	if ( ! $post instanceof WP_Post ) {
		return $empty;
	}

	$image_id = function_exists( 'get_post_thumbnail_id' ) ? absint( get_post_thumbnail_id( $post->ID ) ) : 0;
	if ( ! $image_id && function_exists( 'lunara_get_journal_visual_context' ) ) {
		$jctx     = lunara_get_journal_visual_context( $post->ID );
		$image_id = absint( $jctx['attachment_id'] ?? 0 );
	}
	$image = $image_id && function_exists( 'wp_get_attachment_image_url' ) ? trim( (string) wp_get_attachment_image_url( $image_id, 'full' ) ) : '';

	return array(
		'post_id'  => absint( $post->ID ),
		'title'    => trim( wp_strip_all_tags( (string) get_the_title( $post ) ) ),
		'url'      => (string) get_permalink( $post ),
		'image'    => $image,
		'image_id' => $image_id,
	);
}

/**
 * What the Oscars door says and shows (3.2.161): the Ledger's ceremony and
 * nomination counts from the band's cached data, and the Sweep Watch film from
 * the first Oscar pick with its artwork. Without a pick the door is
 * typographic: the band's posters are 342px renditions, and a door never
 * upscales a picture.
 *
 * @return array{line:string,image:string,image_id:int,ceremonies:int,nominations:int,sweep:string}
 */
function lunara_get_home_front_door_oscars() {
	$out = array(
		'line'        => '',
		'image'       => '',
		'image_id'    => 0,
		'ceremonies'  => 0,
		'nominations' => 0,
		'sweep'       => '',
	);

	if ( function_exists( 'lunara_get_home_ledger_band_data' ) ) {
		$band = lunara_get_home_ledger_band_data();
		if ( is_array( $band ) && ! empty( $band['ceremonies'] ) ) {
			$out['ceremonies']  = absint( $band['ceremonies'] );
			$out['nominations'] = absint( $band['record']['nominations'] ?? 0 );
		}
	}

	if ( function_exists( 'lunara_home_oscars_selection' ) && function_exists( 'lunara_site_studio_home_oscars_lineup' ) ) {
		$selection = lunara_home_oscars_selection( 'picks' );
		$lineup    = lunara_site_studio_home_oscars_lineup( 'picks', (string) ( $selection['mode'] ?? 'legacy' ), (array) ( $selection['ids'] ?? array() ), 1, 0 );
		$pick      = ! empty( $lineup[0] ) && function_exists( 'get_post' ) ? get_post( (int) $lineup[0] ) : null;
		if ( $pick instanceof WP_Post ) {
			$out['sweep'] = trim( wp_strip_all_tags( (string) get_the_title( $pick ) ) );
			if ( function_exists( 'lunara_home_oscar_artwork' ) ) {
				$artwork = lunara_home_oscar_artwork( 'picks', $pick->ID );
				if ( is_array( $artwork ) && ! empty( $artwork['has_image'] ) && ! empty( $artwork['url'] ) ) {
					$out['image']    = trim( (string) $artwork['url'] );
					$out['image_id'] = absint( $artwork['image_id'] ?? 0 );
				}
			}
		}
	}

	if ( $out['ceremonies'] > 0 && $out['nominations'] > 0 ) {
		$out['line'] = '' !== $out['sweep']
			? sprintf(
				/* translators: 1: number of ceremonies, 2: number of nominations, 3: the Sweep Watch film. */
				__( '%1$s ceremonies, %2$s nominations, and Sweep Watch: %3$s.', 'lunara-film' ),
				number_format_i18n( $out['ceremonies'] ),
				number_format_i18n( $out['nominations'] ),
				$out['sweep']
			)
			: sprintf(
				/* translators: 1: number of ceremonies, 2: number of nominations. */
				__( '%1$s ceremonies and %2$s nominations, every nominee on record.', 'lunara-film' ),
				number_format_i18n( $out['ceremonies'] ),
				number_format_i18n( $out['nominations'] )
			);
	} else {
		$out['line'] = '' !== $out['sweep']
			? sprintf(
				/* translators: %s: the Sweep Watch film. */
				__( 'Every ceremony, every nominee, and Sweep Watch: %s.', 'lunara-film' ),
				$out['sweep']
			)
			: __( 'Every ceremony, every nominee, and Sweep Watch.', 'lunara-film' );
	}

	return $out;
}

/**
 * Kept for callers of the 3.2.118 name; the lead still renderer.
 *
 * @param array $lead Front-door lead data.
 * @return string
 */
function lunara_home_front_door_lead_image( $lead ) {
	return lunara_home_front_door_still(
		(string) ( $lead['image'] ?? '' ),
		true,
		absint( $lead['post_id'] ?? 0 ),
		'hero_banner'
	);
}

/**
 * A headline as film and take, escaped for HTML.
 *
 * @param string $title Plain-text headline.
 * @param string $tag   Element for the film name.
 * @return string
 */
function lunara_home_front_door_headline_html( $title ) {
	$parts = function_exists( 'lunara_split_review_headline' ) ? lunara_split_review_headline( $title ) : array( (string) $title );
	if ( 3 === count( $parts ) ) {
		return '<span class="lunara-home-front-desk-film">' . esc_html( $parts[0] ) . '</span><span class="lunara-screen-reader-text">' . esc_html( $parts[1] ) . '</span><span class="lunara-home-front-desk-take">' . esc_html( $parts[2] ) . '</span>';
	}

	return '<span class="lunara-home-front-desk-film">' . esc_html( (string) $title ) . '</span>';
}

/**
 * Place, month, review count, and "Updated today" when the Journal or a
 * review moved on this local day. The helper is absent in older call sites,
 * so a missing freshness function leaves the dateline as it was.
 *
 * @param int $review_total Published review count.
 * @return string[]
 */
function lunara_home_front_door_dateline_items( $review_total ) {
	$items = array(
		__( 'Dallas', 'lunara-film' ),
		function_exists( 'wp_date' ) ? wp_date( 'F Y' ) : gmdate( 'F Y' ),
	);
	$review_total = absint( $review_total );
	if ( $review_total > 0 ) {
		$items[] = sprintf(
			/* translators: %s: number of published reviews. */
			_n( '%s review', '%s reviews', $review_total, 'lunara-film' ),
			number_format_i18n( $review_total )
		);
	}
	if ( function_exists( 'lunara_pillar_desk_dateline_freshness' ) ) {
		$fresh = trim( (string) lunara_pillar_desk_dateline_freshness() );
		if ( '' !== $fresh ) {
			$items[] = $fresh;
		}
	}
	return array_values(
		array_filter(
			$items,
			static function ( $item ) {
				return '' !== trim( (string) $item );
			}
		)
	);
}

function lunara_render_home_front_door() {
	if ( function_exists( 'lunara_render_plugin_backed_home_hero' ) && function_exists( 'lunara_home_cinematic_front_door_is_enabled' ) && lunara_home_cinematic_front_door_is_enabled() ) {
		$cinematic_front_door = trim( (string) lunara_render_plugin_backed_home_hero() );

		if ( '' !== $cinematic_front_door ) {
			return $cinematic_front_door;
		}
	}

	$reviews_url  = get_post_type_archive_link( 'review' ) ?: home_url( '/reviews/' );
	$journal_url  = get_post_type_archive_link( 'journal' ) ?: home_url( '/journal/' );
	$logo_id      = lunara_get_home_identity_logo_id();
	$logo_html    = '';
	$density      = lunara_home_select_setting( 'lunara_home_front_door_density', 'editorial', array( 'compact', 'editorial', 'showcase' ) );
	$prominence   = lunara_home_select_setting( 'lunara_home_route_card_prominence', 'strong', array( 'quiet', 'standard', 'strong' ) );
	$lead         = lunara_get_home_front_door_lead();
	$lead_image   = lunara_home_front_door_lead_image( $lead );
	$wire_items   = lunara_get_home_front_door_wire_items( 3 );
	$journal      = lunara_get_home_front_door_journal();
	$oscars       = lunara_get_home_front_door_oscars();
	$counts       = function_exists( 'wp_count_posts' ) ? wp_count_posts( 'review' ) : null;
	$review_total = is_object( $counts ) && isset( $counts->publish ) ? absint( $counts->publish ) : 0;
	$latest_review_post = function_exists( 'lunara_get_latest_review_post' ) ? lunara_get_latest_review_post() : null;
	$latest_review_id   = ( $latest_review_post instanceof WP_Post ) ? absint( $latest_review_post->ID ) : 0;
	$latest_review_film = ( $latest_review_post instanceof WP_Post )
		? lunara_home_front_door_film_name( (string) get_the_title( $latest_review_post ) )
		: '';
	$latest_review_img  = $latest_review_id ? lunara_home_front_door_review_still_url( $latest_review_id ) : '';
	if ( '' === $latest_review_film ) {
		$latest_review_film = lunara_home_front_door_film_name( $lead['title'] );
	}
	if ( '' === $latest_review_img ) {
		$latest_review_img = (string) ( $lead['image'] ?? '' );
	}
	$lead_film = $latest_review_film;

	// Visibility toggles (4.9.0): keep Homepage lean and uncluttered by default,
	// while giving Dalton one-click Customizer checkboxes for every masthead band.
	$show_live_wire      = function_exists( 'get_theme_mod' ) ? (bool) get_theme_mod( 'lunara_home_show_live_wire', true ) : true;
	$show_hero_logo      = function_exists( 'get_theme_mod' ) ? (bool) get_theme_mod( 'lunara_home_show_hero_logo', false ) : false;
	$show_cover_switcher = function_exists( 'get_theme_mod' ) ? (bool) get_theme_mod( 'lunara_home_show_cover_switcher', false ) : false;
	$show_section_doors  = function_exists( 'get_theme_mod' ) ? (bool) get_theme_mod( 'lunara_home_show_section_doors', false ) : false;
	// The cover (3.2.130): the header above carries the brand and keeps the
	// search, so this masthead prints no second Search.
	$cover = ! function_exists( 'lunara_home_cover_is_enabled' ) || lunara_home_cover_is_enabled();

	$logo_is_square_icon = false;
	if ( $logo_id && function_exists( 'wp_get_attachment_image_src' ) ) {
		$logo_dims = wp_get_attachment_image_src( $logo_id, 'full' );
		if ( is_array( $logo_dims ) && ! empty( $logo_dims[1] ) && ! empty( $logo_dims[2] ) ) {
			$logo_ratio          = (float) $logo_dims[2] / (float) $logo_dims[1];
			$logo_is_square_icon = ( $logo_ratio >= 0.72 && $logo_ratio <= 1.35 );
		}
	}

	if ( $logo_id && $logo_is_square_icon ) {
		$logo_html = wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'class'         => 'lunara-home-masthead-logo lunara-brand-aperture-img skip-lazy no-lazy',
				'sizes'         => '(max-width: 820px) 54px, 70px',
				'loading'       => 'eager',
				'decoding'      => 'async',
				'fetchpriority' => 'auto',
				'alt'           => '',
			)
		);

		if ( is_string( $logo_html ) && '' !== $logo_html && class_exists( 'WP_HTML_Tag_Processor' ) ) {
			$logo_processor = new WP_HTML_Tag_Processor( $logo_html );
			if ( $logo_processor->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
				$logo_processor->set_attribute( 'sizes', '(max-width: 820px) 54px, 70px' );
				$logo_processor->set_attribute( 'loading', 'eager' );
				$logo_processor->set_attribute( 'fetchpriority', 'auto' );
				$logo_html = $logo_processor->get_updated_html();
			}
		}
	}

	if ( '' === $logo_html ) {
		if ( function_exists( 'lunara_aperture_icon_img_markup' ) ) {
			$logo_html = lunara_aperture_icon_img_markup( 'lunara-home-masthead-logo', '(max-width: 820px) 54px, 70px', 'eager', 'auto' );
		} else {
			$masthead_theme_base = function_exists( 'get_stylesheet_directory_uri' )
				? rtrim( (string) get_stylesheet_directory_uri(), '/' )
				: rtrim( (string) home_url( '/wp-content/themes/lunara-theme-blocks' ), '/' );
			$masthead_icon_160   = $masthead_theme_base . '/assets/images/lunara-film-icon-160.png';
			$masthead_icon_320   = $masthead_theme_base . '/assets/images/lunara-film-icon-320.png';
			$logo_html           = sprintf(
				'<img class="lunara-home-masthead-logo lunara-brand-aperture-img skip-lazy no-lazy" src="%1$s" srcset="%1$s 160w, %2$s 320w" sizes="(max-width: 820px) 54px, 70px" width="160" height="160" alt="" loading="eager" decoding="async" fetchpriority="auto" data-no-lazy="1" data-skip-lazy="1">',
				esc_url( $masthead_icon_160 ),
				esc_url( $masthead_icon_320 )
			);
		}
	}

	// The three doors: Reviews, Journal, Oscars (optional, off by default in 4.9.0).
	if ( $review_total > 0 && '' !== $lead_film ) {
		$reviews_line = sprintf(
			/* translators: 1: number of published reviews, 2: the newest review's film. */
			_n( '%1$s review. Newest: %2$s.', '%1$s reviews. Newest: %2$s.', $review_total, 'lunara-film' ),
			number_format_i18n( $review_total ),
			$lead_film
		);
	} elseif ( $review_total > 0 ) {
		$reviews_line = sprintf(
			/* translators: %s: number of published reviews. */
			_n( '%s review, argued and scored.', '%s reviews, argued and scored.', $review_total, 'lunara-film' ),
			number_format_i18n( $review_total )
		);
	} else {
		$reviews_line = __( 'Every film, argued and scored.', 'lunara-film' );
	}

	$routes = array(
		array(
			'index'   => '01',
			'key'     => 'reviews',
			'label'   => __( 'Reviews', 'lunara-film' ),
			'line'    => $reviews_line,
			'url'     => $reviews_url,
			'image'   => $latest_review_img,
			'id'      => 0,
			'post_id' => $latest_review_id ?: absint( $lead['post_id'] ?? 0 ),
			'shared'  => ( '' !== $latest_review_img && $latest_review_img === (string) ( $lead['image'] ?? '' ) ),
		),
		array(
			'index'   => '02',
			'key'     => 'journal',
			'label'   => __( 'Journal', 'lunara-film' ),
			'line'    => '' !== $journal['title']
				? sprintf(
					/* translators: %s: the newest Journal entry's title. */
					__( 'Film news. Latest: %s.', 'lunara-film' ),
					$journal['title']
				)
				: __( 'Film news, trailers, and quick reactions from the desk.', 'lunara-film' ),
			'url'     => $journal_url,
			'image'   => $journal['image'],
			'id'      => $journal['image_id'],
			'post_id' => absint( $journal['post_id'] ?? 0 ),
			'shared'  => false,
		),
		array(
			'index'   => '03',
			'key'     => 'oscars',
			'label'   => __( 'Oscars', 'lunara-film' ),
			'line'    => $oscars['line'],
			'url'     => home_url( '/oscars/' ),
			'image'   => $oscars['image'],
			'id'      => $oscars['image_id'],
			'post_id' => 0,
			'shared'  => false,
		),
	);

	$lead_kicker = trim( (string) ( $lead['kicker'] ?? '' ) );
	if ( '' === $lead_kicker || 'Lead Editorial' === $lead_kicker ) {
		$lead_is_journal = ( ! empty( $journal['post_id'] ) && absint( $lead['post_id'] ?? 0 ) === absint( $journal['post_id'] ) )
			|| ( '' !== $journal['url'] && $journal['url'] === (string) ( $lead['url'] ?? '' ) );
		$lead_kicker     = $lead_is_journal ? __( 'Lead Dispatch', 'lunara-film' ) : __( 'Now Showing', 'lunara-film' );
	}

	$cover_stories = array();
	if ( $show_cover_switcher && '' !== $lead['image'] ) {
		$lead_parts      = function_exists( 'lunara_split_review_headline' ) ? lunara_split_review_headline( $lead['title'] ) : array( (string) $lead['title'] );
		$cover_stories[] = array(
			'index'   => '01',
			'key'     => 'review',
			'tab'     => $lead_kicker,
			'sub'     => trim( (string) ( $lead_parts[0] ?? $lead['title'] ) ),
			'label'   => $lead_kicker,
			'film'    => trim( (string) ( $lead_parts[0] ?? $lead['title'] ) ),
			'take'    => 3 === count( $lead_parts ) ? trim( (string) $lead_parts[2] ) : '',
			'excerpt' => (string) ( $lead['excerpt'] ?? '' ),
			'url'     => (string) $lead['url'],
			'cta'     => (string) $lead['cta'],
			'image'   => (string) $lead['image'],
		);
		$journal_same_as_lead = ( ! empty( $journal['post_id'] ) && absint( $lead['post_id'] ?? 0 ) === absint( $journal['post_id'] ) )
			|| ( '' !== $journal['url'] && $journal['url'] === (string) ( $lead['url'] ?? '' ) );
		if ( ! $journal_same_as_lead && '' !== $journal['title'] && '' !== $journal['url'] ) {
			$journal_cover_img = '' !== $journal['image'] ? $journal['image'] : $lead['image'];
			if ( '' !== $journal['image'] && function_exists( 'lunara_rightsize_backdrop_url' ) ) {
				$journal_cover_img = lunara_rightsize_backdrop_url( $journal['image'] );
			}
			$cover_stories[] = array(
				'index'   => sprintf( '%02d', count( $cover_stories ) + 1 ),
				'key'     => 'journal',
				'tab'     => __( 'Journal Lead', 'lunara-film' ),
				'sub'     => $journal['title'],
				'label'   => __( 'Live from the Journal', 'lunara-film' ),
				'film'    => $journal['title'],
				'take'    => '',
				'excerpt' => __( 'Breaking dispatches, festival coverage, and cultural reporting from the Lunara Film desk.', 'lunara-film' ),
				'url'     => $journal['url'],
				'cta'     => __( 'Read Journal file', 'lunara-film' ),
				'image'   => $journal_cover_img,
			);
		} elseif ( $journal_same_as_lead && $latest_review_post instanceof WP_Post ) {
			$rev_title = trim( wp_strip_all_tags( (string) get_the_title( $latest_review_post ) ) );
			$rev_url   = (string) get_permalink( $latest_review_post );
			$rev_parts = function_exists( 'lunara_split_review_headline' ) ? lunara_split_review_headline( $rev_title ) : array( $rev_title );
			$cover_stories[] = array(
				'index'   => sprintf( '%02d', count( $cover_stories ) + 1 ),
				'key'     => 'latest-review',
				'tab'     => __( 'Latest Review', 'lunara-film' ),
				'sub'     => trim( (string) ( $rev_parts[0] ?? $rev_title ) ),
				'label'   => __( 'Latest Review', 'lunara-film' ),
				'film'    => trim( (string) ( $rev_parts[0] ?? $rev_title ) ),
				'take'    => 3 === count( $rev_parts ) ? trim( (string) $rev_parts[2] ) : '',
				'excerpt' => lunara_home_front_door_excerpt( get_the_excerpt( $latest_review_post ), 24 ),
				'url'     => $rev_url,
				'cta'     => __( 'Read the review', 'lunara-film' ),
				'image'   => '' !== $latest_review_img ? $latest_review_img : (string) $lead['image'],
			);
		}
		if ( '' !== $oscars['image'] || $oscars['ceremonies'] > 0 ) {
			$oscar_headline  = '' !== $oscars['sweep'] ? sprintf( __( 'Sweep Watch: %s', 'lunara-film' ), $oscars['sweep'] ) : __( 'Every Academy Award on Record', 'lunara-film' );
			$cover_stories[] = array(
				'index'   => sprintf( '%02d', count( $cover_stories ) + 1 ),
				'key'     => 'oscars',
				'tab'     => __( 'Oscar Record', 'lunara-film' ),
				'sub'     => $oscar_headline,
				'label'   => __( 'The Living Oscar Ledger', 'lunara-film' ),
				'film'    => $oscar_headline,
				'take'    => '',
				'excerpt' => $oscars['line'],
				'url'     => home_url( '/oscars/' ),
				'cta'     => __( 'Explore the Oscar Ledger', 'lunara-film' ),
				'image'   => '' !== $oscars['image'] ? $oscars['image'] : $lead['image'],
			);
		}
	}

	$dateline     = lunara_home_front_door_dateline_items( $review_total );
	$pillar_fresh = array();
	if ( function_exists( 'lunara_pillar_desk_items' ) ) {
		foreach ( lunara_pillar_desk_items() as $pillar_item ) {
			$pillar_fresh[ $pillar_item['key'] ] = $pillar_item;
		}
	}

	$json_encode = static function ( $value ) {
		return function_exists( 'wp_json_encode' ) ? (string) wp_json_encode( $value ) : (string) json_encode( $value );
	};

	$is_streamlined_stage = ! $show_hero_logo && count( $cover_stories ) <= 1;
	$section_classes      = 'lunara-home-masthead lunara-home-front-desk lunara-home-program lunara-home-doors'
		. ( $cover ? ' is-cover' : '' )
		. ' is-density-' . esc_attr( $density )
		. ' is-route-' . esc_attr( $prominence )
		. ' is-cinema-stage'
		. ( $show_section_doors ? '' : ' has-no-doors' )
		. ( $show_hero_logo ? '' : ' has-no-hero-logo' );

	ob_start();
	?>
	<section class="<?php echo $section_classes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" aria-labelledby="lunara-home-masthead-title">
		<div class="lunara-home-masthead-panel">
			<?php if ( $show_live_wire ) : ?>
			<div class="lunara-home-program-dateline lunara-home-live-wire-bar">
				<?php if ( ! empty( $wire_items ) ) : ?>
					<div class="lunara-home-cover-wire" aria-label="<?php esc_attr_e( 'Live from the Journal', 'lunara-film' ); ?>">
						<span class="lunara-home-cover-wire-kicker"><span class="lunara-home-cover-wire-dot" aria-hidden="true"></span><?php esc_html_e( 'Live Wire', 'lunara-film' ); ?></span>
						<ul class="lunara-home-cover-wire-list" role="list">
							<?php foreach ( $wire_items as $wire_item ) : ?>
								<li class="lunara-home-cover-wire-item">
									<a class="lunara-home-cover-wire-link" href="<?php echo esc_url( $wire_item['url'] ); ?>">
										<?php if ( '' !== $wire_item['time'] ) : ?>
											<span class="lunara-home-cover-wire-time"><?php echo esc_html( $wire_item['time'] ); ?></span>
										<?php endif; ?>
										<span class="lunara-home-cover-wire-headline"><?php echo esc_html( $wire_item['title'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<p class="lunara-home-program-dateline-items"><?php echo implode( '', array_map( static function ( $item ) { return '<span>' . esc_html( $item ) . '</span>'; }, $dateline ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php if ( ! $cover ) : ?>
				<button type="button" class="lunara-home-program-search" data-lunara-search-open><?php esc_html_e( 'Search', 'lunara-film' ); ?></button>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<div class="lunara-home-cinema-stage<?php echo $is_streamlined_stage ? ' is-streamlined-stage' : ''; ?>">
				<?php if ( $show_hero_logo ) : ?>
				<div class="lunara-home-masthead-identity">
					<h1 id="lunara-home-masthead-title" class="screen-reader-text lunara-screen-reader-text"><?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></h1>
					<div class="lunara-home-masthead-logo-frame" aria-hidden="true">
						<span class="lunara-masthead-lockup">
							<span class="lunara-masthead-ring-crop is-icon-mark"><?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<span class="lunara-masthead-wordmark"><span class="lunara-masthead-word-primary">LUNARA</span> <span class="lunara-masthead-word-secondary">FILM</span></span>
						</span>
					</div>
					<p class="lunara-home-masthead-dek"><?php esc_html_e( 'Reviews, news, and the Oscars. One film desk in Dallas.', 'lunara-film' ); ?></p>
				</div>
				<?php else : ?>
				<h1 id="lunara-home-masthead-title" class="screen-reader-text lunara-screen-reader-text"><?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></h1>
				<?php endif; ?>

				<div class="lunara-home-front-desk-grid has-no-companions">
					<article class="lunara-home-front-desk-lead<?php echo $lead_image ? ' has-image' : ' has-no-image'; ?>">
						<a class="lunara-home-front-desk-lead-link" href="<?php echo esc_url( $lead['url'] ); ?>">
							<?php if ( $lead_image ) : ?>
								<span class="lunara-home-front-desk-frame"><?php echo $lead_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<?php endif; ?>
							<div class="lunara-home-front-desk-text">
								<span class="lunara-home-front-desk-label"><?php echo esc_html( $lead_kicker ); ?></span>
								<h2 class="lunara-home-front-desk-title"><?php echo lunara_home_front_door_headline_html( $lead['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
								<?php if ( ! empty( $lead['excerpt'] ) ) : ?>
									<p class="lunara-home-front-desk-copy"><?php echo esc_html( $lead['excerpt'] ); ?></p>
								<?php endif; ?>
								<span class="lunara-home-front-desk-cta"><?php echo esc_html( $lead['cta'] ); ?> <span aria-hidden="true">&rarr;</span></span>
							</div>
						</a>
					</article>
				</div>

				<?php if ( $show_cover_switcher && count( $cover_stories ) > 1 ) : ?>
				<div class="lunara-home-cover-desk" data-lunara-cover-desk>
					<div class="lunara-home-cover-switcher" role="group" aria-label="<?php esc_attr_e( 'Cover screening room', 'lunara-film' ); ?>">
						<?php foreach ( $cover_stories as $story_idx => $story ) : ?>
							<a class="lunara-home-cover-tab<?php echo 0 === $story_idx ? ' is-active' : ''; ?>" href="<?php echo esc_url( $story['url'] ); ?>" data-lunara-cover-story="<?php echo esc_attr( $json_encode( $story ) ); ?>"<?php echo 0 === $story_idx ? ' aria-current="true"' : ''; ?>>
								<span class="lunara-home-cover-tab-top">
									<span class="lunara-home-cover-tab-num"><?php echo esc_html( $story['index'] ); ?></span>
									<span class="lunara-home-cover-tab-kicker"><?php echo esc_html( $story['tab'] ); ?></span>
								</span>
								<span class="lunara-home-cover-tab-sub"><?php echo esc_html( $story['sub'] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endif; ?>
			</div>

			<?php if ( $show_section_doors ) : ?>
			<nav class="lunara-home-masthead-routes" aria-label="<?php esc_attr_e( 'Lunara Film section doors', 'lunara-film' ); ?>">
				<?php foreach ( $routes as $route ) : ?>
					<?php $door_image = lunara_home_front_door_door_still( $route['image'], $route['id'], $route['shared'], $route['post_id'], 'card' ); ?>
					<a class="lunara-home-masthead-route lunara-home-door is-door-<?php echo esc_attr( $route['key'] ); ?><?php echo $door_image ? ' has-image' : ' has-no-image'; ?>" href="<?php echo esc_url( $route['url'] ); ?>">
						<?php if ( $door_image ) : ?>
							<span class="lunara-home-door-frame" aria-hidden="true"><?php echo $door_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<?php endif; ?>
						<span class="lunara-home-door-veil" aria-hidden="true"></span>
						<?php
						$pillar_state = $pillar_fresh[ $route['key'] ] ?? array();
						$pillar_label = trim( (string) ( $pillar_state['fresh'] ?? '' ) );
						$pillar_live  = ! empty( $pillar_state['live'] );
						?>
						<span class="lunara-home-door-status<?php echo $pillar_live ? ' is-live' : ''; ?>"><?php if ( '' !== $pillar_label ) : ?><span class="lunara-pillar-desk-mark" aria-hidden="true"></span><?php echo esc_html( $pillar_label ); ?><?php endif; ?></span>
						<span class="lunara-home-masthead-route-label"><?php echo esc_html( $route['label'] ); ?></span>
						<span class="lunara-home-door-line"><?php echo esc_html( $route['line'] ); ?></span>
						<span class="lunara-home-door-cta"><?php esc_html_e( 'Enter', 'lunara-film' ); ?> <span aria-hidden="true">&rarr;</span></span>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php endif; ?>
		</div>
	</section>
	<?php

	return (string) ob_get_clean();
}

function lunara_home_front_door_css() {
	if ( ! is_front_page() ) {
		return;
	}
	$desktop_logo_width   = lunara_home_brand_number_setting( 'lunara_home_logo_desktop_max_width', 1180, 520, 1600 );
	$desktop_logo_height  = lunara_home_brand_number_setting( 'lunara_home_logo_desktop_max_height', 312, 140, 420 );
	$tablet_logo_width    = min( $desktop_logo_width, 1040 );
	$mobile_logo_width    = lunara_home_brand_number_setting( 'lunara_home_logo_mobile_max_width', 720, 280, 920 );
	$mobile_logo_height   = lunara_home_brand_number_setting( 'lunara_home_logo_mobile_max_height', 148, 88, 240 );
	$identity_logo_gap    = lunara_home_brand_number_setting( 'lunara_home_logo_vertical_gap', 20, 8, 48 );
	$masthead_top_pad     = lunara_home_brand_number_setting( 'lunara_home_masthead_top_padding', 36, 16, 72 );
	$masthead_bottom_pad  = lunara_home_brand_number_setting( 'lunara_home_masthead_bottom_padding', 32, 12, 70 );
	$masthead_bottom_gap  = lunara_home_brand_number_setting( 'lunara_home_masthead_bottom_gap', 26, 10, 72 );
	$route_card_min       = lunara_home_brand_number_setting( 'lunara_home_route_card_min_height', 126, 88, 190 );
	$mobile_top_pad       = max( 18, min( 30, $masthead_top_pad ) );
	$mobile_bottom_pad    = max( 16, min( 28, $masthead_bottom_pad ) );
	?>
	<style id="lunara-home-front-door-vars">
	body.home .lunara-home-masthead {
		--lunara-home-masthead-top-pad-setting: <?php echo esc_html( $masthead_top_pad ); ?>px;
		--lunara-home-masthead-bottom-pad-setting: <?php echo esc_html( $masthead_bottom_pad ); ?>px;
		--lunara-home-masthead-gap-setting: <?php echo esc_html( $masthead_bottom_gap ); ?>px;
		--lunara-home-route-card-min-setting: <?php echo esc_html( $route_card_min ); ?>px;
		--lunara-home-logo-gap-setting: <?php echo esc_html( $identity_logo_gap ); ?>px;
		--lunara-home-logo-desktop-width-setting: <?php echo esc_html( $desktop_logo_width ); ?>px;
		--lunara-home-logo-desktop-height-setting: <?php echo esc_html( $desktop_logo_height ); ?>px;
		--lunara-home-logo-tablet-width-setting: <?php echo esc_html( $tablet_logo_width ); ?>px;
		--lunara-home-logo-mobile-width-setting: <?php echo esc_html( $mobile_logo_width ); ?>px;
		--lunara-home-logo-mobile-height-setting: <?php echo esc_html( $mobile_logo_height ); ?>px;
		--lunara-home-masthead-mobile-gap-setting: <?php echo esc_html( max( 16, min( 34, $masthead_bottom_gap ) ) ); ?>px;
		--lunara-home-masthead-mobile-top-setting: <?php echo esc_html( $mobile_top_pad ); ?>px;
		--lunara-home-masthead-mobile-bottom-setting: <?php echo esc_html( $mobile_bottom_pad ); ?>px;
	}
	</style>
	<?php
}
add_action( 'wp_head', 'lunara_home_front_door_css', 45 );
