<?php
/**
 * Live Global Search — REST handler + overlay panel (Design Spec §6 / §9).
 *
 * The REST API serves asynchronous lookups for the live search overlay,
 * bypassing legacy admin-ajax. One public endpoint (lunara/v1/search)
 * sweeps every public Lunara content type — reviews, journal entries,
 * stories, and (when the entity graph is live) films and talent — and
 * returns grouped, render-ready results. The overlay itself is an
 * off-canvas panel with deep blur gradients and soft gold lines, opened
 * from ordinary search controls and kept fully keyboard-navigable. The
 * branded search surface lives at /search/?q=,
 * while the legacy /?s= result path remains untouched.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_search_command_url' ) ) {
	/**
	 * Canonical public Search command URL.
	 *
	 * @param string $query Optional query text.
	 * @return string
	 */
	function lunara_search_command_url( $query = '' ) {
		$url   = home_url( '/search/' );
		$query = trim( (string) $query );

		if ( '' !== $query ) {
			$url = add_query_arg( 'q', $query, $url );
		}

		return $url;
	}
}

if ( ! function_exists( 'lunara_is_search_command_request' ) ) {
	/**
	 * Detect the pretty Search command route without relying on flushed rewrites.
	 *
	 * @return bool
	 */
	function lunara_is_search_command_request() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return false;
		}

		$request_path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		$home_path    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path    = trim( $home_path, '/' );
		$relative     = trim( $request_path, '/' );

		if ( '' !== $home_path && 0 === strpos( $relative, $home_path . '/' ) ) {
			$relative = substr( $relative, strlen( $home_path ) + 1 );
		}

		return 'search' === trim( $relative, '/' );
	}
}

if ( ! function_exists( 'lunara_search_command_template_redirect' ) ) {
	/**
	 * Render /search/ through search.php even if WordPress has no Search page.
	 *
	 * This deliberately avoids depending on a permalink flush, which makes the
	 * route resilient during theme deployments and prevents the current 410.
	 */
	function lunara_search_command_template_redirect() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( ! lunara_is_search_command_request() ) {
			return;
		}

		global $wp_query;

		$query_text = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		if ( '' !== $query_text && empty( $_GET['s'] ) ) {
			$_GET['s'] = $query_text;
			set_query_var( 's', $query_text );
			if ( $wp_query instanceof WP_Query ) {
				$wp_query->set( 's', $query_text );
			}
		}

		if ( $wp_query instanceof WP_Query ) {
			$wp_query->is_404    = false;
			$wp_query->is_search = true;
			$wp_query->is_home   = false;
		}

		status_header( 200 );

		$template = locate_template( 'search.php' );
		if ( $template ) {
			$GLOBALS['template'] = $template; // As WordPress does before it loads a template. inc/css-delivery.php reads it.
			include $template;
			exit;
		}
	}
	add_action( 'template_redirect', 'lunara_search_command_template_redirect', 0 );
}

if ( ! function_exists( 'lunara_live_search_post_types' ) ) {
	/**
	 * Content types the live search sweeps, keyed by group label. Entity
	 * types join automatically once Lunara Core registers them.
	 */
	function lunara_live_search_post_types() {
		$types = array(
			'review'  => __( 'Reviews', 'lunara-film' ),
			'journal' => __( 'Journal', 'lunara-film' ),
			'post'    => __( 'Stories', 'lunara-film' ),
			'movie'   => __( 'Films', 'lunara-film' ),
			'person'  => __( 'Talent', 'lunara-film' ),
		);

		foreach ( array_keys( $types ) as $type ) {
			if ( ! post_type_exists( $type ) ) {
				unset( $types[ $type ] );
			}
		}

		return (array) apply_filters( 'lunara_live_search_post_types', $types );
	}
}

if ( ! function_exists( 'lunara_live_search_register_route' ) ) {
	function lunara_live_search_register_route() {
		register_rest_route(
			'lunara/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // Public content only.
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => 'lunara_live_search_rest_callback',
			)
		);
	}
	add_action( 'rest_api_init', 'lunara_live_search_register_route' );
}

if ( ! function_exists( 'lunara_live_search_rest_callback' ) ) {
	/**
	 * Sweep all public types in one query and bucket the results by type.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	function lunara_live_search_rest_callback( $request ) {
		$q      = trim( (string) $request->get_param( 'q' ) );
		$groups = array();

		if ( mb_strlen( $q ) < 2 ) {
			return rest_ensure_response( array( 'q' => $q, 'groups' => array() ) );
		}

		// Hot-query cache (v2): bumped when query strategy and group schema
		// changed to bounded per-pillar queries and AAT_Read_API::search_data().
		$has_read_api  = class_exists( 'AAT_Read_API' ) && method_exists( 'AAT_Read_API', 'search_data' );
		$ledger_on     = $has_read_api || function_exists( 'aat_search_entities' );
		$dataset_stamp = function_exists( 'lunara_oscars_dataset_stamp' ) ? lunara_oscars_dataset_stamp() : '';
		$cache_key     = 'lunara_ls_v2_' . md5( mb_strtolower( $q ) . '|' . ( $ledger_on ? '1' : '0' ) . ( '' !== $dataset_stamp ? '|' . $dataset_stamp : '' ) );
		$cached        = get_transient( $cache_key );
		if ( is_array( $cached ) && isset( $cached['groups'] ) ) {
			$cached['q']        = $q;
			$cached['more_url'] = lunara_search_command_url( $q );
			return rest_ensure_response( $cached );
		}

		$types         = lunara_live_search_post_types();
		$per_group_cap = max( 1, (int) apply_filters( 'lunara_live_search_per_group', 5 ) );

		$with_picture  = static function ( $item, $key ) {
			$image = function_exists( 'lunara_search_thumb' ) ? lunara_search_thumb( $key ) : array();
			return $image ? $item + array( 'image' => $image ) : $item;
		};

		$append_post_group = static function ( $type ) use ( $types, $q, $per_group_cap, $with_picture, &$groups ) {
			if ( ! isset( $types[ $type ] ) ) {
				return;
			}
			$query = new WP_Query(
				array(
					's'                      => $q,
					'post_type'              => $type,
					'post_status'            => 'publish',
					'posts_per_page'         => $per_group_cap,
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				)
			);
			$posts = is_array( $query->posts ?? null ) ? $query->posts : array();
			if ( empty( $posts ) ) {
				return;
			}
			$items = array();
			foreach ( $posts as $post ) {
				if ( count( $items ) >= $per_group_cap ) {
					break;
				}
				$pid  = (int) $post->ID;
				$meta = '';
				if ( 'review' === $type ) {
					$score = function_exists( 'lunara_get_review_score_label' )
						? trim( (string) lunara_get_review_score_label( $pid ) )
						: '';
					if ( '' === $score ) {
						$raw_score = trim( (string) get_post_meta( $pid, '_lunara_score', true ) );
						if ( '' !== $raw_score && is_numeric( $raw_score ) ) {
							$score = ( function_exists( 'lunara_format_review_score' ) ? lunara_format_review_score( $raw_score ) : rtrim( rtrim( number_format( (float) $raw_score, 1, '.', '' ), '0' ), '.' ) ) . ' / 5';
						}
					}
					$year  = (string) get_the_date( 'Y', $post );
					$parts = array_filter( array( $score, $year ) );
					$meta  = implode( ' · ', $parts );
				} elseif ( 'journal' === $type ) {
					$dtype = function_exists( 'lunara_get_dispatch_type_label' )
						? trim( (string) lunara_get_dispatch_type_label( $pid ) )
						: '';
					$date  = (string) get_the_date( 'M j, Y', $post );
					$meta  = implode( ' · ', array_filter( array( $dtype, $date ) ) );
				} elseif ( 'movie' === $type ) {
					$meta = trim( (string) get_post_meta( $pid, 'release_year', true ) );
				} elseif ( 'person' !== $type ) {
					$meta = (string) get_the_date( 'Y', $post );
				}

				$items[] = $with_picture(
					array(
						'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
						'url'   => (string) get_permalink( $post ),
						'meta'  => $meta,
					),
					"post:{$pid}"
				);
			}
			if ( ! empty( $items ) ) {
				$groups[ $type ] = array(
					'label' => (string) $types[ $type ],
					'items' => $items,
				);
			}
		};

		// Bounded per-pillar ordering: Reviews -> Journal -> Oscar Ledger -> rest.
		$append_post_group( 'review' );
		$append_post_group( 'journal' );

		if ( $ledger_on ) {
			$ledger_items = array();
			if ( $has_read_api ) {
				$search_payload = AAT_Read_API::search_data( $q, 6, true );
				$flat           = array();
				if ( is_array( $search_payload ) && ! empty( $search_payload['groups'] ) && is_array( $search_payload['groups'] ) ) {
					foreach ( array( 'films', 'people', 'categories', 'ceremonies', 'studios' ) as $bucket ) {
						foreach ( (array) ( $search_payload['groups'][ $bucket ] ?? array() ) as $row ) {
							if ( is_array( $row ) ) {
								$flat[] = $row;
							}
						}
					}
				} elseif ( is_array( $search_payload ) && ! empty( $search_payload['results'] ) ) {
					$flat = (array) $search_payload['results'];
				}
				foreach ( array_slice( $flat, 0, $per_group_cap ) as $row ) {
					$bits = array();
					$noms = (int) ( $row['nominations'] ?? 0 );
					$wins = (int) ( $row['wins'] ?? 0 );
					if ( $wins > 0 ) {
						/* translators: %d: win count */
						$bits[] = sprintf( _n( '%d win', '%d wins', $wins, 'lunara-film' ), $wins );
					}
					if ( $noms > 0 ) {
						/* translators: %d: nomination count */
						$bits[] = sprintf( _n( '%d nomination', '%d nominations', $noms, 'lunara-film' ), $noms );
					}
					$ledger_items[] = array(
						'title' => (string) ( $row['name'] ?? ( $row['label'] ?? '' ) ),
						'url'   => (string) ( $row['url'] ?? '' ),
						'meta'  => implode( ' · ', $bits ),
					);
				}
			} elseif ( function_exists( 'aat_search_entities' ) ) {
				foreach ( aat_search_entities( $q, $per_group_cap ) as $row ) {
					$bits = array();
					if ( (int) ( $row['wins'] ?? 0 ) > 0 ) {
						/* translators: %d: win count */
						$bits[] = sprintf( _n( '%d win', '%d wins', (int) $row['wins'], 'lunara-film' ), (int) $row['wins'] );
					}
					if ( (int) ( $row['nominations'] ?? 0 ) > 0 ) {
						/* translators: %d: nomination count */
						$bits[] = sprintf( _n( '%d nomination', '%d nominations', (int) $row['nominations'], 'lunara-film' ), (int) $row['nominations'] );
					}
					$ledger_items[] = array(
						'title' => (string) ( $row['label'] ?? '' ),
						'url'   => (string) ( $row['url'] ?? '' ),
						'meta'  => implode( ' · ', $bits ),
					);
				}
			}
			$ledger_items = array_values(
				array_filter(
					$ledger_items,
					static function ( $item ) {
						return '' !== trim( (string) ( $item['title'] ?? '' ) ) && '' !== trim( (string) ( $item['url'] ?? '' ) );
					}
				)
			);
			if ( $ledger_items ) {
				$groups['aat_ledger'] = array(
					'label' => __( 'Oscar Ledger', 'lunara-film' ),
					'items' => array_map( $with_picture, $ledger_items, array_column( $ledger_items, 'url' ) ),
				);
			}
		}

		foreach ( array_keys( $types ) as $type ) {
			if ( 'review' !== $type && 'journal' !== $type ) {
				$append_post_group( $type );
			}
		}

		if ( empty( $groups ) && empty( $types ) && ! $ledger_on ) {
			return rest_ensure_response( array( 'q' => $q, 'groups' => array() ) );
		}

		$payload = array(
			'q'        => $q,
			'groups'   => array_values( $groups ),
			'more_url' => lunara_search_command_url( $q ),
		);
		set_transient( $cache_key, $payload, 10 * MINUTE_IN_SECONDS );

		return rest_ensure_response( $payload );
	}
}

if ( ! function_exists( 'lunara_live_search_enqueue' ) ) {
	function lunara_live_search_enqueue() {
		if ( is_admin() ) {
			return;
		}

		$handle = 'lunara-live-search';
		$path   = get_stylesheet_directory() . '/assets/js/lunara-live-search.js';

		wp_enqueue_script(
			$handle,
			get_stylesheet_directory_uri() . '/assets/js/lunara-live-search.js',
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);
		wp_script_add_data( $handle, 'strategy', 'defer' );

		$suggestions   = array();
		$latest_review = get_posts(
			array(
				'post_type'      => 'review',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( $latest_review ) {
			$suggestions[] = html_entity_decode( get_the_title( $latest_review[0] ), ENT_QUOTES, 'UTF-8' );
		}
		$suggestions[] = __( 'Best Picture', 'lunara-film' );
		$suggestions[] = __( 'Best Director', 'lunara-film' );
		$suggestions[] = __( 'Best Actress', 'lunara-film' );

		wp_localize_script(
			$handle,
			'LUNARA_LIVE_SEARCH',
			array(
				'endpoint'     => esc_url_raw( rest_url( 'lunara/v1/search' ) ),
				'placeholder'  => __( 'Search films, reviews, talent, the journal…', 'lunara-film' ),
				'empty'        => __( 'Nothing in the archive matches that — yet.', 'lunara-film' ),
				'more'         => __( 'See every result', 'lunara-film' ),
				'hint'         => __( 'Esc to close · ↑↓ to move · Enter to open', 'lunara-film' ),
				'all'          => __( 'All', 'lunara-film' ),
				'tryLabel'     => __( 'Try the desk', 'lunara-film' ),
				'suggestions'  => (array) apply_filters( 'lunara_live_search_suggestions', $suggestions ),
			)
		);
	}
	add_action( 'wp_enqueue_scripts', 'lunara_live_search_enqueue', 20 );
}

if ( ! function_exists( 'lunara_live_search_render_overlay' ) ) {
	/**
	 * The overlay shell, printed once in the footer. Hidden until armed by
	 * the script; the inner form posts to the branded /search/ command route.
	 */
	function lunara_live_search_render_overlay() {
		if ( is_admin() ) {
			return;
		}
		?>
		<div class="lunara-search-overlay" id="lunara-search-overlay" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Site search', 'lunara-film' ); ?>">
			<div class="lunara-search-overlay-veil" data-lunara-search-close aria-hidden="true"></div>
			<div class="lunara-search-overlay-panel">
				<form class="lunara-search-overlay-form" action="<?php echo esc_url( lunara_search_command_url() ); ?>" method="get" role="search">
					<input
						type="search"
						name="q"
						id="lunara-search-overlay-input"
						class="lunara-search-overlay-input"
						placeholder="<?php esc_attr_e( 'Search films, reviews, talent, the journal…', 'lunara-film' ); ?>"
						autocomplete="off"
						aria-label="<?php esc_attr_e( 'Search', 'lunara-film' ); ?>"
					/>
					<button type="button" class="lunara-search-overlay-close" data-lunara-search-close aria-label="<?php esc_attr_e( 'Close search', 'lunara-film' ); ?>">&times;</button>
				</form>
				<div class="lunara-search-overlay-results" id="lunara-search-overlay-results" aria-live="polite"></div>
				<p class="lunara-search-overlay-hint"><?php esc_html_e( 'Esc to close · ↑↓ to move · Enter to open', 'lunara-film' ); ?></p>
			</div>
		</div>
		<?php
	}
	add_action( 'wp_footer', 'lunara_live_search_render_overlay', 40 );
}
