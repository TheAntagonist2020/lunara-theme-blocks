<?php
/**
 * Home — Intermission: The Oscar Ledger (Direction D, 3.2.121).
 *
 * The full-bleed band between the review sections: "Walk 98 ceremonies
 * through their posters", a strip of Best Picture posters from the newest
 * ceremonies and the door to /oscars/. Rendered into the `ledger` homepage
 * slot (front-page.php). Owns its own stylesheet
 * (assets/css/lunara-home-ledger-band.css), printed on wp_head at 46.
 *
 * Data comes from the real Oscars builders, never from copy typed here: the
 * ceremony count, the latest Best Picture and the portal URL from
 * lunara_get_home_oscars_snapshot(); the record totals from the Ledger
 * plugin's get_hub_page_stats() through lunara_oscars_reader(); the earlier
 * ceremonies' Best Pictures from get_ceremony_rollup() and their posters from
 * get_title_visual_package(), the same resolution the portal uses. The band
 * caches its assembled payload for fifteen minutes under the dataset stamp
 * and clears it on the plugin's import and swap actions.
 *
 * Contract: lunara_render_home_ledger_band() returns a self-contained
 * <section class="lunara-home-section lunara-home-slot-ledger …"> or '' when
 * the Oscars data has no ceremonies. One poster per ceremony, newest first; a
 * ceremony whose Best Picture has no poster is skipped, never an empty
 * frame; fewer than three posters and the band renders without the strip.
 * Square corners, gold rules top and bottom, no ordinal numerals.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many posters the strip holds, and how many ceremonies it may walk to
 * fill them before giving up on a posterless run.
 */
if ( ! defined( 'LUNARA_HOME_LEDGER_BAND_POSTERS' ) ) {
	define( 'LUNARA_HOME_LEDGER_BAND_POSTERS', 5 );
}
if ( ! defined( 'LUNARA_HOME_LEDGER_BAND_MIN_POSTERS' ) ) {
	define( 'LUNARA_HOME_LEDGER_BAND_MIN_POSTERS', 3 );
}
if ( ! defined( 'LUNARA_HOME_LEDGER_BAND_CEREMONY_WALK' ) ) {
	define( 'LUNARA_HOME_LEDGER_BAND_CEREMONY_WALK', 10 );
}

/**
 * A poster URL sized for the strip, or '' when the visual package has none.
 *
 * Reads poster_url first, then the src of the plugin's poster_html (an
 * uploaded poster), as the portal does. TMDB posters are requested at w342,
 * the width above the widest slot the strip renders; wp.com-hosted uploads go
 * through the shared card right-sizer.
 *
 * @param mixed $visual A get_title_visual_package() payload.
 * @return string
 */
function lunara_home_ledger_band_poster_src( $visual ) {
	if ( ! is_array( $visual ) ) {
		return '';
	}

	$url = isset( $visual['poster_url'] ) && is_scalar( $visual['poster_url'] ) ? trim( (string) $visual['poster_url'] ) : '';
	if ( '' === $url && ! empty( $visual['poster_html'] ) && is_scalar( $visual['poster_html'] ) && preg_match( '/\ssrc="([^"]+)"/i', (string) $visual['poster_html'], $m ) ) {
		$url = trim( html_entity_decode( (string) $m[1], ENT_QUOTES, 'UTF-8' ) );
	}

	if ( '' === $url ) {
		return '';
	}

	if ( preg_match( '#^https://image\.tmdb\.org/t/p/#i', $url ) ) {
		return function_exists( 'lunara_resize_tmdb_image_url' ) ? (string) lunara_resize_tmdb_image_url( $url, 'w342' ) : $url;
	}

	return function_exists( 'lunara_rightsize_oscars_card_image_url' ) ? (string) lunara_rightsize_oscars_card_image_url( $url, 342, 513 ) : $url;
}

/**
 * Responsive candidates for a TMDB poster at the strip's widths, or ''.
 *
 * @param string $url Poster URL as returned by lunara_home_ledger_band_poster_src().
 * @return string
 */
function lunara_home_ledger_band_poster_srcset( $url ) {
	if ( ! preg_match( '#^(https://image\.tmdb\.org/t/p/)(?:w\d+|original)(/[^\s?\#"\'<>]+)$#i', trim( (string) $url ), $parts ) ) {
		return '';
	}

	$candidates = array();
	foreach ( array( 185, 342, 500 ) as $width ) {
		$candidates[] = $parts[1] . 'w' . $width . $parts[2] . ' ' . $width . 'w';
	}

	return implode( ', ', $candidates );
}

/**
 * The band's cache key, stamped with the live dataset when the plugin has one.
 *
 * @return string
 */
function lunara_home_ledger_band_cache_key() {
	$key = 'lunara_home_ledger_band_v2';

	return function_exists( 'lunara_oscars_dataset_cache_key' ) ? (string) lunara_oscars_dataset_cache_key( $key ) : $key;
}

/**
 * Drop the band's payload (and retired v1 key) when the Ledger data changes.
 */
function lunara_flush_home_ledger_band_cache() {
	if ( ! function_exists( 'delete_transient' ) ) {
		return;
	}

	delete_transient( 'lunara_home_ledger_band_v1' );
	if ( function_exists( 'lunara_oscars_dataset_cache_key' ) ) {
		delete_transient( (string) lunara_oscars_dataset_cache_key( 'lunara_home_ledger_band_v1' ) );
	}
	delete_transient( 'lunara_home_ledger_band_v2' );
	delete_transient( lunara_home_ledger_band_cache_key() );
}
add_action( 'aat_after_data_import', 'lunara_flush_home_ledger_band_cache' );
add_action( 'aat_ledger_swapped', 'lunara_flush_home_ledger_band_cache' );

/**
 * Default milestone preset tiles when AAT_Read_API::homepage_showcase_data() is absent.
 *
 * @param string $explore_url Canonical /oscars/explore/ URL.
 * @return array<int,array{slug:string,label:string,url:string,count:int}>
 */
function lunara_home_ledger_band_default_presets( $explore_url ) {
	$base = rtrim( (string) $explore_url, '/' ) . '/';
	$defs = array(
		'most-wins-film'           => __( 'Most-Awarded Films', 'lunara-film' ),
		'most-nominated-people'    => __( 'Most-Nominated People', 'lunara-film' ),
		'big-five'                 => __( 'Big Five Winners', 'lunara-film' ),
		'acting-sweeps'            => __( 'Acting Sweeps', 'lunara-film' ),
		'international-milestones' => __( 'International Milestones', 'lunara-film' ),
		'unwon'                    => __( 'Most-Nominated, Zero Wins', 'lunara-film' ),
	);
	$out = array();
	foreach ( $defs as $slug => $label ) {
		$out[] = array(
			'slug'  => $slug,
			'label' => $label,
			'url'   => $base . '?preset=' . rawurlencode( $slug ),
			'count' => 0,
		);
	}
	return $out;
}

/**
 * The two IMDb numbers of a pair, or an empty list when it does not have two.
 * The Oscars plugin gives each entry as a card with an `id`. Its comparison
 * takes only the numbers and refuses a single one, so such a pair has no tab.
 *
 * @param mixed $entities The `entities` of a pair.
 * @return array<int,string>
 */
function lunara_home_ledger_pair_ids( $entities ) {
	$ids = array();
	foreach ( is_array( $entities ) ? $entities : array() as $entity ) {
		$id = is_array( $entity ) ? ( $entity['id'] ?? '' ) : $entity;
		if ( is_string( $id ) && preg_match( '/^(?:tt|nm|co)\d{6,10}$/', $id ) && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}

	return 2 === count( $ids ) ? $ids : array();
}

/**
 * Everything the band prints, assembled from the Oscars data layer.
 *
 * @return array<string,mixed>
 */
function lunara_get_home_ledger_band_data() {
	if ( ! function_exists( 'lunara_get_home_oscars_snapshot' ) ) {
		return array();
	}

	$cache_key = lunara_home_ledger_band_cache_key();
	$cached    = function_exists( 'get_transient' ) ? get_transient( $cache_key ) : false;
	if ( is_array( $cached ) && ! empty( $cached['ceremonies'] ) ) {
		return $cached;
	}

	$snapshot   = lunara_get_home_oscars_snapshot();
	$ceremonies = is_array( $snapshot ) ? absint( $snapshot['ceremony'] ?? 0 ) : 0;
	if ( $ceremonies <= 0 ) {
		return array();
	}

	$reader     = function_exists( 'lunara_oscars_reader' ) ? lunara_oscars_reader() : null;
	$portal_url = isset( $snapshot['database_url'] ) && is_scalar( $snapshot['database_url'] ) ? trim( (string) $snapshot['database_url'] ) : '';
	if ( '' === $portal_url ) {
		$portal_url = home_url( '/oscars/' );
	}

	// The record: whole-ledger totals from the plugin's hub accessor; without
	// it, the latest ceremony's own counts, which the snapshot always carries.
	$record = array(
		'scope'       => 'ledger',
		'categories'  => 0,
		'nominations' => 0,
		'winners'     => 0,
	);
	if ( $reader && method_exists( $reader, 'get_hub_page_stats' ) ) {
		$stats = $reader->get_hub_page_stats();
		if ( is_array( $stats ) ) {
			$record['categories']  = absint( $stats['total_categories'] ?? 0 );
			$record['nominations'] = absint( $stats['total_nominations'] ?? ( $stats['total_records'] ?? 0 ) ); // Records also hold names that were no official nominee.
			$record['winners']     = absint( $stats['total_winners'] ?? 0 );
		}
	}
	if ( 0 === $record['categories'] && 0 === $record['nominations'] && 0 === $record['winners'] ) {
		$record = array(
			'scope'       => 'latest',
			'categories'  => absint( $snapshot['categories_total'] ?? 0 ),
			'nominations' => 0,
			'winners'     => absint( $snapshot['winner_rows_total'] ?? 0 ),
		);
	}

	// One Best Picture poster per ceremony, newest first. The latest ceremony
	// comes from the snapshot, which already resolved its visual; earlier
	// ceremonies come from the plugin's rollup and title visual package.
	$posters = array();
	$walked  = 0;
	for ( $n = $ceremonies; $n >= 1 && count( $posters ) < LUNARA_HOME_LEDGER_BAND_POSTERS && $walked < LUNARA_HOME_LEDGER_BAND_CEREMONY_WALK; $n--, $walked++ ) {
		if ( $n === $ceremonies ) {
			$best         = is_array( $snapshot['best_picture'] ?? null ) ? $snapshot['best_picture'] : array();
			$ceremony_url = isset( $snapshot['ceremony_url'] ) && is_scalar( $snapshot['ceremony_url'] ) ? trim( (string) $snapshot['ceremony_url'] ) : '';
		} else {
			if ( ! $reader || ! method_exists( $reader, 'get_ceremony_rollup' ) ) {
				break;
			}
			$rollup = $reader->get_ceremony_rollup( $n );
			$best   = is_array( $rollup ) && is_array( $rollup['best_picture'] ?? null ) ? $rollup['best_picture'] : array();
			if ( ! empty( $best['film_id'] ) && method_exists( $reader, 'get_title_visual_package' ) ) {
				$best['visual'] = $reader->get_title_visual_package( (string) $best['film_id'], 'medium' );
			}
			$ceremony_url = method_exists( $reader, 'get_ceremony_url' ) ? trim( (string) $reader->get_ceremony_url( $n ) ) : '';
		}

		$src = lunara_home_ledger_band_poster_src( $best['visual'] ?? null );
		if ( '' === $src ) {
			continue;
		}

		$url = $ceremony_url;
		if ( '' === $url && ! empty( $best['film_url'] ) && is_scalar( $best['film_url'] ) ) {
			$url = trim( (string) $best['film_url'] );
		}

		$posters[] = array(
			'ceremony' => $n,
			'title'    => isset( $best['film'] ) && is_scalar( $best['film'] ) ? trim( (string) $best['film'] ) : '',
			'src'      => $src,
			'srcset'   => lunara_home_ledger_band_poster_srcset( $src ),
			'url'      => '' !== $url ? $url : $portal_url,
		);
	}

	if ( count( $posters ) < LUNARA_HOME_LEDGER_BAND_MIN_POSTERS ) {
		$posters = array();
	}

	$explore_url = rtrim( $portal_url, '/' ) . '/explore/';
	$presets     = lunara_home_ledger_band_default_presets( $explore_url );
	$matchups    = array();
	$initial_h2h = array();

	if ( class_exists( 'AAT_Read_API' ) && method_exists( 'AAT_Read_API', 'homepage_showcase_data' ) ) {
		$api_showcase = AAT_Read_API::homepage_showcase_data( 8 );
		if ( is_array( $api_showcase ) ) {
			if ( ! empty( $api_showcase['urls']['explore'] ) && is_scalar( $api_showcase['urls']['explore'] ) ) {
				$explore_url = trim( (string) $api_showcase['urls']['explore'] );
			}
			if ( ! empty( $api_showcase['presets'] ) && is_array( $api_showcase['presets'] ) ) {
				$clean_presets = array();
				foreach ( $api_showcase['presets'] as $p ) {
					if ( is_array( $p ) && ! empty( $p['label'] ) && ! empty( $p['url'] ) ) {
						$clean_presets[] = array(
							'slug'  => sanitize_key( (string) ( $p['slug'] ?? '' ) ),
							'label' => trim( (string) $p['label'] ),
							'url'   => trim( (string) $p['url'] ),
							'count' => absint( $p['count'] ?? 0 ),
						);
					}
				}
				if ( ! empty( $clean_presets ) ) {
					$presets = $clean_presets;
				}
			}
			if ( ! empty( $api_showcase['matchups'] ) && is_array( $api_showcase['matchups'] ) ) {
				// Only the pairs that can be compared: the band opens with the first one, and its tab is the current one.
				$matchups = array_values(
					array_filter(
						$api_showcase['matchups'],
						static function ( $matchup ) {
							return array() !== lunara_home_ledger_pair_ids( $matchup['entities'] ?? null );
						}
					)
				);
				if ( ! empty( $matchups ) && method_exists( 'AAT_Read_API', 'head_to_head_data' ) ) {
					$h2h = AAT_Read_API::head_to_head_data( lunara_home_ledger_pair_ids( $matchups[0]['entities'] ) );
					if ( is_array( $h2h ) && ! empty( $h2h['left'] ) && ! empty( $h2h['right'] ) ) {
						$initial_h2h = $h2h;
					}
				}
			}
		}
	}

	$data = array(
		'ceremonies'  => $ceremonies,
		'portal_url'  => $portal_url,
		'explore_url' => $explore_url,
		'record'      => $record,
		'posters'     => $posters,
		'presets'     => $presets,
		'matchups'    => $matchups,
		'initial_h2h' => $initial_h2h,
	);

	if ( function_exists( 'set_transient' ) ) {
		set_transient( $cache_key, $data, 15 * ( defined( 'MINUTE_IN_SECONDS' ) ? MINUTE_IN_SECONDS : 60 ) );
	}

	return $data;
}

/**
 * The one-line record under the headline, or '' when there is nothing to say.
 *
 * @param array $record The band data's record block.
 * @return string
 */
function lunara_home_ledger_band_record_line( $record ) {
	$categories  = absint( $record['categories'] ?? 0 );
	$nominations = absint( $record['nominations'] ?? 0 );
	$winners     = absint( $record['winners'] ?? 0 );

	$bits = array();
	if ( $categories > 0 ) {
		/* translators: %s: number of award categories. */
		$bits[] = sprintf( _n( '%s category', '%s categories', $categories, 'lunara-film' ), number_format_i18n( $categories ) );
	}
	if ( $nominations > 0 ) {
		/* translators: %s: number of nominations. */
		$bits[] = sprintf( _n( '%s nomination', '%s nominations', $nominations, 'lunara-film' ), number_format_i18n( $nominations ) );
	}
	if ( $winners > 0 ) {
		/* translators: %s: number of winners. */
		$bits[] = sprintf( _n( '%s winner', '%s winners', $winners, 'lunara-film' ), number_format_i18n( $winners ) );
	}

	if ( empty( $bits ) ) {
		return '';
	}

	$last = array_pop( $bits );
	$list = empty( $bits ) ? $last : sprintf(
		/* translators: 1: comma-separated counts, 2: the final count. */
		__( '%1$s and %2$s', 'lunara-film' ),
		implode( ', ', $bits ),
		$last
	);

	if ( 'latest' === ( $record['scope'] ?? '' ) ) {
		/* translators: %s: the latest ceremony's counts. */
		return sprintf( __( 'The latest ceremony: %s.', 'lunara-film' ), $list );
	}

	/* translators: %s: the whole ledger's counts. */
	return sprintf( __( '%s on the record.', 'lunara-film' ), $list );
}

/**
 * Render the Oscar Ledger band.
 *
 * @return string
 */
function lunara_render_home_ledger_band() {
	$data = lunara_get_home_ledger_band_data();
	if ( empty( $data ) || empty( $data['ceremonies'] ) ) {
		return '';
	}

	$ceremonies = absint( $data['ceremonies'] );
	$headline   = sprintf(
		/* translators: %s: number of ceremonies in the Ledger. */
		_n( 'Walk %s ceremony through its posters.', 'Walk %s ceremonies through their posters.', $ceremonies, 'lunara-film' ),
		number_format_i18n( $ceremonies )
	);
	$record_arr   = is_array( $data['record'] ?? null ) ? $data['record'] : array();
	$record       = lunara_home_ledger_band_record_line( $record_arr );
	$posters      = is_array( $data['posters'] ?? null ) ? $data['posters'] : array();
	$explore_url  = ! empty( $data['explore_url'] ) ? (string) $data['explore_url'] : rtrim( (string) $data['portal_url'], '/' ) . '/explore/';
	$presets      = is_array( $data['presets'] ?? null ) ? $data['presets'] : array();
	$matchups     = is_array( $data['matchups'] ?? null ) ? $data['matchups'] : array();
	$initial_h2h  = is_array( $data['initial_h2h'] ?? null ) ? $data['initial_h2h'] : array();
	$sizes        = '(max-width: 759px) 112px, 120px';
	$rest_search  = function_exists( 'rest_url' ) ? (string) rest_url( 'lunara-ledger/v1/search' ) : home_url( '/wp-json/lunara-ledger/v1/search' );
	$rest_compare = function_exists( 'rest_url' ) ? (string) rest_url( 'lunara-ledger/v1/compare' ) : home_url( '/wp-json/lunara-ledger/v1/compare' );

	$stat_items = array(
		array(
			'label' => __( 'Ceremonies', 'lunara-film' ),
			'count' => $ceremonies,
		),
		array(
			'label' => __( 'Nominations', 'lunara-film' ),
			'count' => absint( $record_arr['nominations'] ?? 0 ),
		),
		array(
			'label' => __( 'Winners', 'lunara-film' ),
			'count' => absint( $record_arr['winners'] ?? 0 ),
		),
		array(
			'label' => __( 'Categories', 'lunara-film' ),
			'count' => absint( $record_arr['categories'] ?? 0 ),
		),
	);
	$stat_items = array_values(
		array_filter(
			$stat_items,
			static function ( $item ) {
				return $item['count'] > 0;
			}
		)
	);

	if ( empty( $initial_h2h ) && ! empty( $matchups[0] ) && is_array( $matchups[0] ) ) {
		$m0 = $matchups[0];
		if ( ! empty( $m0['left'] ) && ! empty( $m0['right'] ) ) {
			$initial_h2h = $m0;
		}
	}

	ob_start();
	?>
	<section class="lunara-home-section lunara-home-slot-ledger lunara-home-ledger-band<?php echo empty( $posters ) ? ' has-no-strip' : ''; ?>" data-lunara-site-studio-section="ledger" aria-label="<?php esc_attr_e( 'The Oscar Ledger', 'lunara-film' ); ?>">
		<div class="lunara-home-ledger-band-inner">
			<div class="lunara-home-ledger-band-copy">
				<p class="lunara-home-ledger-band-kicker"><?php esc_html_e( 'Intermission · The Oscar Ledger', 'lunara-film' ); ?></p>
				<h2 class="lunara-home-ledger-band-title"><?php echo esc_html( $headline ); ?></h2>
				<?php if ( '' !== $record ) : ?>
					<p class="lunara-home-ledger-band-record"><?php echo esc_html( $record ); ?></p>
				<?php endif; ?>
				<a class="lunara-home-ledger-band-link" href="<?php echo esc_url( $data['portal_url'] ); ?>"><?php esc_html_e( 'Open the Ledger', 'lunara-film' ); ?> <span aria-hidden="true">&rarr;</span></a>
			</div>
			<?php if ( ! empty( $posters ) ) : ?>
				<div class="lunara-home-ledger-band-strip">
					<?php foreach ( $posters as $poster ) : ?>
						<a class="lunara-home-ledger-band-poster" href="<?php echo esc_url( $poster['url'] ); ?>">
							<span class="lunara-home-ledger-band-frame"><img class="lunara-home-ledger-band-poster-media" src="<?php echo esc_url( $poster['src'] ); ?>"<?php if ( '' !== $poster['srcset'] ) : ?> srcset="<?php echo esc_attr( $poster['srcset'] ); ?>" sizes="<?php echo esc_attr( $sizes ); ?>"<?php endif; ?> alt="" width="342" height="513" loading="lazy" decoding="async"></span>
							<?php if ( '' !== $poster['title'] ) : ?>
								<span class="lunara-home-ledger-band-caption"><?php echo esc_html( $poster['title'] ); ?></span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="lunara-home-ledger-showcase" data-lunara-ledger-showcase data-compare-endpoint="<?php echo esc_url( $rest_compare ); ?>">
			<?php if ( ! empty( $stat_items ) ) : ?>
				<div class="lunara-home-ledger-stats" aria-label="<?php esc_attr_e( 'Oscar Ledger totals', 'lunara-film' ); ?>">
					<?php foreach ( $stat_items as $stat ) : ?>
						<div class="lunara-home-ledger-stat">
							<strong class="lunara-home-ledger-stat-num" data-lunara-count-to="<?php echo esc_attr( $stat['count'] ); ?>"><?php echo esc_html( number_format_i18n( $stat['count'] ) ); ?></strong>
							<span class="lunara-home-ledger-stat-label"><?php echo esc_html( $stat['label'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="lunara-home-ledger-controls">
				<form class="lunara-home-ledger-search" action="<?php echo esc_url( $explore_url ); ?>" method="get" role="search" aria-label="<?php esc_attr_e( 'Search the Oscar Ledger', 'lunara-film' ); ?>" data-lunara-ledger-search data-search-endpoint="<?php echo esc_url( $rest_search ); ?>">
					<label class="screen-reader-text lunara-screen-reader-text" for="lunara-home-ledger-q"><?php esc_html_e( 'Search films, people, ceremonies, or categories', 'lunara-film' ); ?></label>
					<input id="lunara-home-ledger-q" class="lunara-home-ledger-search-input" type="search" name="q" placeholder="<?php esc_attr_e( 'Search films, people, ceremonies, or categories…', 'lunara-film' ); ?>" autocomplete="off">
					<button class="lunara-home-ledger-search-btn" type="submit"><?php esc_html_e( 'Search Ledger', 'lunara-film' ); ?></button>
					<div class="lunara-home-ledger-suggest" data-lunara-ledger-suggest hidden></div>
				</form>

				<?php if ( ! empty( $presets ) ) : ?>
					<div class="lunara-home-ledger-presets" role="list" aria-label="<?php esc_attr_e( 'Oscar Ledger milestone presets', 'lunara-film' ); ?>">
						<?php foreach ( $presets as $preset ) : ?>
							<a class="lunara-home-ledger-preset" role="listitem" href="<?php echo esc_url( $preset['url'] ); ?>">
								<span class="lunara-home-ledger-preset-label"><?php echo esc_html( $preset['label'] ); ?></span>
								<?php if ( ! empty( $preset['count'] ) ) : ?>
									<span class="lunara-home-ledger-preset-count"><?php echo esc_html( number_format_i18n( $preset['count'] ) ); ?></span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $matchups ) && ! empty( $initial_h2h['left'] ) && ! empty( $initial_h2h['right'] ) ) : ?>
				<?php
				$h_left      = $initial_h2h['left'];
				$h_right     = $initial_h2h['right'];
				$left_wins   = absint( $h_left['wins'] ?? 0 );
				$right_wins  = absint( $h_right['wins'] ?? 0 );
				$left_noms   = absint( $h_left['nominations'] ?? 0 );
				$right_noms  = absint( $h_right['nominations'] ?? 0 );
				$max_noms    = max( 1, $left_noms, $right_noms );
				$h_url       = ! empty( $initial_h2h['explore_url'] ) ? (string) $initial_h2h['explore_url'] : $explore_url;
				?>
				<div class="lunara-home-ledger-matchup" data-lunara-ledger-matchup>
					<div class="lunara-home-ledger-matchup-head">
						<span class="lunara-home-ledger-matchup-kicker"><?php esc_html_e( 'Head-to-Head Oscar Matchup', 'lunara-film' ); ?></span>
						<?php if ( count( $matchups ) > 1 ) : ?>
							<div class="lunara-home-ledger-matchup-tabs" role="group" aria-label="<?php esc_attr_e( 'Choose an Oscar matchup', 'lunara-film' ); ?>">
								<?php foreach ( $matchups as $m_idx => $m ) : ?>
									<?php
									$m_entities = implode( ',', lunara_home_ledger_pair_ids( $m['entities'] ?? null ) );
									$m_label    = trim( (string) ( $m['label'] ?? '' ) );
									$m_url      = trim( (string) ( $m['explore_url'] ?? $explore_url ) );
									if ( '' === $m_entities || '' === $m_label ) {
										continue;
									}
									?>
									<a class="lunara-home-ledger-matchup-tab<?php echo 0 === $m_idx ? ' is-active' : ''; ?>" href="<?php echo esc_url( $m_url ); ?>" data-lunara-matchup-entities="<?php echo esc_attr( $m_entities ); ?>"<?php echo 0 === $m_idx ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $m_label ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
					<div class="lunara-home-ledger-matchup-stage" data-lunara-matchup-stage>
						<div class="lunara-home-ledger-contender is-left" data-contender="left">
							<strong class="lunara-home-ledger-contender-name" data-contender-name><?php echo esc_html( (string) ( $h_left['name'] ?? '' ) ); ?></strong>
							<span class="lunara-home-ledger-contender-stats" data-contender-stats><?php echo esc_html( sprintf( __( '%1$s wins · %2$s nominations', 'lunara-film' ), number_format_i18n( $left_wins ), number_format_i18n( $left_noms ) ) ); ?></span>
							<span class="lunara-home-ledger-contender-track" aria-hidden="true"><span class="lunara-home-ledger-contender-bar" data-contender-bar style="transform:scaleX(<?php echo esc_attr( number_format( min( 1, $left_noms / $max_noms ), 3, '.', '' ) ); ?>);"></span></span>
						</div>
						<div class="lunara-home-ledger-contender is-right" data-contender="right">
							<strong class="lunara-home-ledger-contender-name" data-contender-name><?php echo esc_html( (string) ( $h_right['name'] ?? '' ) ); ?></strong>
							<span class="lunara-home-ledger-contender-stats" data-contender-stats><?php echo esc_html( sprintf( __( '%1$s wins · %2$s nominations', 'lunara-film' ), number_format_i18n( $right_wins ), number_format_i18n( $right_noms ) ) ); ?></span>
							<span class="lunara-home-ledger-contender-track" aria-hidden="true"><span class="lunara-home-ledger-contender-bar" data-contender-bar style="transform:scaleX(<?php echo esc_attr( number_format( min( 1, $right_noms / $max_noms ), 3, '.', '' ) ); ?>);"></span></span>
						</div>
					</div>
					<div class="lunara-home-ledger-matchup-foot">
						<a class="lunara-home-ledger-matchup-cta" href="<?php echo esc_url( $h_url ); ?>" data-lunara-matchup-link><?php esc_html_e( 'Compare full record in Explorer', 'lunara-film' ); ?> <span aria-hidden="true">&rarr;</span></a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php

	return (string) ob_get_clean();
}

/**
 * The band's stylesheet, at the cascade point after the home modules (44) and
 * the masthead variables (45).
 */
function lunara_home_ledger_band_styles() {
	if ( ! is_front_page() || ! function_exists( 'lunara_print_cacheable_stylesheet' ) ) {
		return;
	}

	lunara_print_cacheable_stylesheet( 'lunara-home-ledger-band', 'assets/css/lunara-home-ledger-band.css' );
}
add_action( 'wp_head', 'lunara_home_ledger_band_styles', 46 );
