<?php
/**
 * Header Command — the Lunara header and §9 off-canvas navigation.
 *
 * The staged Blocksy exit: when the takeover switch is ON, the parent
 * theme's header is hidden and Lunara's own header bar mounts — brand,
 * primary routes, an ordinary search trigger, and an off-canvas
 * navigation panel with deep blur
 * gradients and soft gold hairlines, fully keyboard-accessible.
 *
 * The switch (option: lunara_header_takeover) defaults OFF so a deploy
 * never changes the served header sight-unseen; it is flipped from the
 * Control Desk. Once the takeover has been inspected live and approved,
 * the parent-theme Template flip becomes a one-line follow-up.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_header_takeover_enabled' ) ) {
	function lunara_header_takeover_enabled() {
		// Standalone theme (no Blocksy parent): the Lunara header IS the
		// header — there is nothing to fall back to, so the switch is moot.
		if ( ! wp_get_theme()->parent() ) {
			return true;
		}
		return (bool) apply_filters( 'lunara_header_takeover_enabled', (bool) get_option( 'lunara_header_takeover', true ) );
	}
}

if ( ! function_exists( 'lunara_header_command_rocket_exclusions' ) ) {
	/**
	 * Keep WP Rocket's unused-CSS pass away from the header/off-canvas CSS.
	 * Without this, the hide-Blocksy rule and the (crawl-time hidden)
	 * off-canvas styles get stripped — the "floating header" seen on Edge.
	 */
	function lunara_header_command_rocket_exclusions( $exclusions ) {
		$exclusions = is_array( $exclusions ) ? $exclusions : array();
		$exclusions[] = 'lunara-header-command';
		return $exclusions;
	}
	add_filter( 'rocket_rucss_inline_content_exclusions', 'lunara_header_command_rocket_exclusions' );
	add_filter( 'rocket_rucss_inline_atts_exclusions', 'lunara_header_command_rocket_exclusions' );
}

if ( ! function_exists( 'lunara_header_nav_links' ) ) {
	/**
	 * Primary routes. A menu assigned to the 'lunara-header' location wins;
	 * otherwise this curated map (gated on what actually exists) is used.
	 */
	function lunara_header_nav_links() {
		$links = array(
			array( 'label' => __( 'Home', 'lunara-film' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Reviews', 'lunara-film' ), 'url' => home_url( '/reviews/' ) ),
			array( 'label' => __( 'Journal', 'lunara-film' ), 'url' => home_url( '/journal/' ) ),
			array( 'label' => __( 'Debrief', 'lunara-film' ), 'url' => home_url( '/debrief/' ) ),
			array( 'label' => __( 'Oscars', 'lunara-film' ), 'url' => home_url( '/oscars/' ) ),
		);

		if ( post_type_exists( 'movie' ) ) {
			$links[] = array( 'label' => __( 'Film Index', 'lunara-film' ), 'url' => home_url( '/film/' ) );
		}
		if ( post_type_exists( 'person' ) ) {
			$links[] = array( 'label' => __( 'Talent', 'lunara-film' ), 'url' => home_url( '/talent/' ) );
		}

		$links[] = array( 'label' => __( 'About', 'lunara-film' ), 'url' => home_url( '/about/' ) );

		return (array) apply_filters( 'lunara_header_nav_links', $links );
	}
}

if ( ! function_exists( 'lunara_header_register_menu_location' ) ) {
	function lunara_header_register_menu_location() {
		register_nav_menus( array( 'lunara-header' => __( 'Lunara Film Header', 'lunara-film' ) ) );
	}
	add_action( 'after_setup_theme', 'lunara_header_register_menu_location', 20 );
}

if ( ! function_exists( 'lunara_header_is_cover' ) ) {
	/**
	 * On the Home cover (3.2.130) the program masthead carries the only
	 * wordmark, so the header drops its brand and slims to search + menu.
	 */
	function lunara_header_is_cover() {
		return function_exists( 'lunara_home_is_cover_request' ) && lunara_home_is_cover_request();
	}
}

if ( ! function_exists( 'lunara_header_body_class' ) ) {
	function lunara_header_body_class( $classes ) {
		if ( lunara_header_takeover_enabled() ) {
			$classes[] = 'lunara-header-takeover';

			if ( lunara_header_is_cover() ) {
				$classes[] = 'lunara-header-cover';
			}
		}
		return $classes;
	}
	add_filter( 'body_class', 'lunara_header_body_class' );
}

if ( ! function_exists( 'lunara_header_is_search_link' ) ) {
	/** The dedicated search action replaces only the canonical search destination. */
	function lunara_header_is_search_link( $url ) {
		return untrailingslashit( (string) $url ) === untrailingslashit( home_url( '/search/' ) );
	}
}

if ( ! function_exists( 'lunara_header_filter_menu_items' ) ) {
	function lunara_header_filter_menu_items( $items, $args ) {
		if ( empty( $args->theme_location ) || 'lunara-header' !== $args->theme_location ) {
			return $items;
		}
		return array_values( array_filter( $items, static function ( $item ) {
			return ! lunara_header_is_search_link( isset( $item->url ) ? $item->url : '' );
		} ) );
	}
	add_filter( 'wp_nav_menu_objects', 'lunara_header_filter_menu_items', 20, 2 );
}

if ( ! function_exists( 'lunara_header_link_current' ) ) {
	/** Mark both exact pages and their section ancestors without matching sibling prefixes. */
	function lunara_header_link_current( $url ) {
		$home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$link_host = wp_parse_url( (string) $url, PHP_URL_HOST );
		if ( $link_host && strtolower( $link_host ) !== strtolower( (string) $home_host ) ) {
			return '';
		}
		if ( wp_parse_url( (string) $url, PHP_URL_QUERY ) || wp_parse_url( (string) $url, PHP_URL_FRAGMENT ) ) {
			return '';
		}
		$current = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$path = wp_parse_url( (string) $url, PHP_URL_PATH );
		if ( ! is_string( $current ) || ! is_string( $path ) || '' === $current || '' === $path ) {
			return '';
		}
		$current = untrailingslashit( $current );
		$path = untrailingslashit( $path );
		if ( $current === $path ) {
			return 'page';
		}
		$home_path = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
		return $path !== $home_path && 0 === strpos( $current, $path . '/' ) ? 'location' : '';
	}
}

if ( ! function_exists( 'lunara_header_menu_link_attributes' ) ) {
	function lunara_header_menu_link_attributes( $attributes, $item, $args ) {
		if ( empty( $args->theme_location ) || 'lunara-header' !== $args->theme_location ) {
			return $attributes;
		}
		$current = lunara_header_link_current( isset( $item->url ) ? $item->url : '' );
		if ( '' !== $current ) {
			$attributes['aria-current'] = $current;
		}
		return $attributes;
	}
	add_filter( 'nav_menu_link_attributes', 'lunara_header_menu_link_attributes', 20, 3 );
}

if ( ! function_exists( 'lunara_header_nav_markup' ) ) {
	function lunara_header_nav_markup( $context ) {
		// Written in full: the build of the page CSS reads the names from here.
		$link_class = 'offcanvas' === $context ? 'lunara-offcanvas-link' : 'lunara-header-nav-link';
		// 5.1.0: links set in the Site Editor answer first, in the header and the phone menu.
		$site_editor_links = function_exists( 'lunara_site_editor_header_links' ) ? lunara_site_editor_header_links() : array();
		if ( ! $site_editor_links && has_nav_menu( 'lunara-header' ) ) {
			$menu_html = (string) wp_nav_menu(
				array(
					'theme_location' => 'lunara-header',
					'container'      => false,
					'items_wrap'     => '%3$s',
					'depth'          => 1,
					'echo'           => false,
					'fallback_cb'    => false,
				)
			);

			$always_accessible = array(
				'/debrief/' => __( 'Debrief', 'lunara-film' ),
				'/about/'   => __( 'About', 'lunara-film' ),
			);
			$extra             = '';
			foreach ( $always_accessible as $path => $label ) {
				if ( stripos( $menu_html, $path ) !== false ) {
					continue;
				}
				$url    = home_url( $path );
				$extra .= sprintf(
					'<a class="%s" href="%s"%s>%s</a>',
					esc_attr( $link_class ),
					esc_url( $url ),
					lunara_header_link_current( $url ) ? ' aria-current="' . esc_attr( lunara_header_link_current( $url ) ) . '"' : '',
					esc_html( $label )
				);
			}

			return $menu_html . $extra;
		}

		$out = '';
		foreach ( $site_editor_links ? $site_editor_links : lunara_header_nav_links() as $link ) {
			if ( empty( $link['label'] ) || empty( $link['url'] ) || lunara_header_is_search_link( $link['url'] ) ) {
				continue;
			}
			$out .= sprintf(
				'<a class="%s" href="%s"%s>%s</a>',
				esc_attr( $link_class ),
				esc_url( $link['url'] ),
				lunara_header_link_current( $link['url'] ) ? ' aria-current="' . esc_attr( lunara_header_link_current( $link['url'] ) ) . '"' : '',
				esc_html( $link['label'] )
			);
		}
		return $out;
	}
}

if ( ! function_exists( 'lunara_theme_brand_image_uri' ) ) {
	/**
	 * Resolve a bundled brand asset URI under assets/images/ with a safe fallback for minimal test harnesses.
	 *
	 * @param string $filename Asset filename inside assets/images/.
	 * @return string
	 */
	function lunara_theme_brand_image_uri( $filename ) {
		$clean = ltrim( (string) $filename, '/' );
		$base  = function_exists( 'get_stylesheet_directory_uri' )
			? rtrim( (string) get_stylesheet_directory_uri(), '/' )
			: rtrim( (string) home_url( '/wp-content/themes/lunara-theme-blocks' ), '/' );
		return $base . '/assets/images/' . $clean;
	}
}

if ( ! function_exists( 'lunara_aperture_icon_img_markup' ) ) {
	/**
	 * Render the authentic sculpted brushed-gold 5-blade Lunara Film crescent-aperture icon (160w / 320w Retina).
	 *
	 * @param string $class         Primary image class (e.g. lunara-header-logo or lunara-home-masthead-logo).
	 * @param string $sizes         Measured CSS sizes attribute matching the painted icon slot.
	 * @param string $loading       eager or lazy.
	 * @param string $fetchpriority high, low, or auto.
	 * @return string
	 */
	function lunara_aperture_icon_img_markup( $class, $sizes, $loading = 'eager', $fetchpriority = 'auto' ) {
		$icon_160 = lunara_theme_brand_image_uri( 'lunara-film-icon-160.png' );
		$icon_320 = lunara_theme_brand_image_uri( 'lunara-film-icon-320.png' );
		$priority = '' !== $fetchpriority ? ' fetchpriority="' . esc_attr( $fetchpriority ) . '"' : '';
		return sprintf(
			'<img class="%1$s lunara-brand-aperture-img skip-lazy no-lazy" src="%2$s" srcset="%2$s 160w, %3$s 320w" sizes="%4$s" width="160" height="160" alt="" loading="%5$s" decoding="async"%6$s data-no-lazy="1" data-skip-lazy="1">',
			esc_attr( trim( $class ) ),
			esc_url( $icon_160 ),
			esc_url( $icon_320 ),
			esc_attr( $sizes ),
			esc_attr( $loading ),
			$priority // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}
}

if ( ! function_exists( 'lunara_header_brand_markup' ) ) {
	function lunara_header_brand_markup() {
		$logo_id       = (int) get_theme_mod( 'custom_logo' );
		$wordmark      = '<span class="lunara-brand-wordmark"><span class="lunara-header-brand-word">LUNARA</span> <span class="lunara-header-brand-sub">FILM</span></span>';
		$fetchpriority = function_exists( 'lunara_custom_logo_fetch_priority' )
			? lunara_custom_logo_fetch_priority()
			: ( is_front_page() ? 'auto' : 'high' );
		if ( function_exists( 'lunara_header_is_cover' ) && lunara_header_is_cover() ) {
			$fetchpriority = 'low';
		}

		if ( $logo_id > 0 ) {
			$source    = (string) wp_get_attachment_image_url( $logo_id, 'full' );
			$dims      = function_exists( 'wp_get_attachment_image_src' ) ? wp_get_attachment_image_src( $logo_id, 'full' ) : null;
			$src_w     = is_array( $dims ) && ! empty( $dims[1] ) ? (int) $dims[1] : 0;
			$src_h     = is_array( $dims ) && ! empty( $dims[2] ) ? (int) $dims[2] : 0;
			$ratio     = ( $src_w > 0 && $src_h > 0 ) ? ( (float) $src_h / (float) $src_w ) : 0.0;
			$logo_mode = function_exists( 'get_theme_mod' ) ? (string) get_theme_mod( 'lunara_header_logo_mode', 'aperture' ) : 'aperture';

			// When the owner explicitly selects "Uploaded Site Identity logo", honor
			// any shape (square icon OR wide horizontal wordmark) across every page.
			if ( 'uploaded' === $logo_mode && '' !== $source ) {
				// The upload can be many times wider than the bar shows it: offer smaller copies.
				$copies = $ratio > 0 && function_exists( 'lunara_image_cdn_width_srcset' ) && ! preg_match( '/\.svg(?:$|\?)/i', $source )
					? lunara_image_cdn_width_srcset( $source, array( 240, 360, 480, 720, 960 ), 360, array( 'width' => $src_w, 'height' => $src_h ) )
					: array( 'src' => '', 'srcset' => '' );
				$srcset = '';
				if ( '' !== $copies['srcset'] ) {
					// The height and the widest width of lunara-granular-tokens.css, which always loads with this logo.
					$height = max( 40, (int) get_theme_mod( 'lunara_logo_size', 40 ) );
					$srcset = sprintf( ' srcset="%s" sizes="%dpx"', esc_attr( $copies['srcset'] ), min( 260, (int) ceil( $height / $ratio ) ) );
				}
				$logo = sprintf(
					'<img class="lunara-header-logo lunara-header-logo-uploaded skip-lazy no-lazy" src="%1$s"%6$s width="%2$d" height="%3$d" alt="%4$s" loading="eager" decoding="async" fetchpriority="%5$s" data-no-lazy="1" data-skip-lazy="1">',
					esc_url( '' !== $srcset ? $copies['src'] : $source ),
					$src_w > 0 ? $src_w : 240,
					$src_h > 0 ? $src_h : 64,
					esc_attr( get_bloginfo( 'name' ) ),
					esc_attr( $fetchpriority ),
					$srcset // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				);
				return lunara_first_view_picture( $logo );
			}

			// Honor an intentional square/icon custom_logo upload (0.72..1.35 aspect) with
			// proportional non-upscaled CDN candidates; retire legacy wide horizontal lockups
			// (e.g. 1663x490) in favor of the bundled authentic transparent aperture master.
			if ( '' !== $source && $ratio >= 0.72 && $ratio <= 1.35 ) {
				$w160     = $src_w > 0 ? min( 160, $src_w ) : 160;
				$h160     = max( 1, (int) round( $w160 * $ratio ) );
				$logo_160 = function_exists( 'lunara_resize_wpcom_image_url' )
					? lunara_resize_wpcom_image_url( $source, $w160, $h160 )
					: $source;
				$srcset   = '';
				if ( $src_w >= 320 && function_exists( 'lunara_resize_wpcom_image_url' ) ) {
					$h320     = max( 1, (int) round( 320 * $ratio ) );
					$logo_320 = lunara_resize_wpcom_image_url( $source, 320, $h320 );
					if ( '' !== $logo_320 && $logo_320 !== $logo_160 ) {
						$srcset = sprintf( ' srcset="%s %dw, %s 320w"', esc_url( $logo_160 ), $w160, esc_url( $logo_320 ) );
					}
				}

				$img = sprintf(
					'<img class="lunara-header-logo lunara-brand-aperture-img skip-lazy no-lazy" src="%1$s"%2$s sizes="(max-width: 1020px) 30px, 40px" width="%3$d" height="%4$d" alt="" loading="eager" decoding="async" fetchpriority="%5$s" data-no-lazy="1" data-skip-lazy="1">',
					esc_url( $logo_160 ),
					$srcset, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					$w160,
					$h160,
					esc_attr( $fetchpriority )
				);

				return '<span class="lunara-brand-ring-crop is-icon-mark" aria-hidden="true">' . lunara_first_view_picture( $img ) . '</span>' . $wordmark;
			}
		}

		return '<span class="lunara-brand-ring-crop is-icon-mark" aria-hidden="true">'
			. lunara_aperture_icon_img_markup( 'lunara-header-logo', '(max-width: 1020px) 30px, 40px', 'eager', $fetchpriority )
			. '</span>' . $wordmark;
	}
}

if ( ! function_exists( 'lunara_render_header_command' ) ) {
	function lunara_render_header_command() {
		if ( ! lunara_header_takeover_enabled() || is_admin() ) {
			return;
		}
		// 5.1.0: the Site Editor may hold its own header (inc/site-editor.php).
		$site_editor_header = function_exists( 'lunara_site_editor_part' ) ? lunara_site_editor_part( 'header' ) : null;
		if ( null !== $site_editor_header ) {
			echo $site_editor_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
			return;
		}
		$cover            = lunara_header_is_cover();
		$always_show_logo = function_exists( 'get_theme_mod' ) ? (bool) get_theme_mod( 'lunara_header_show_logo_on_home', true ) : true;
		?>
		<header class="lunara-header<?php echo $cover ? ' is-cover' : ''; ?>" data-lunara-header>
			<div class="lunara-header-inner">
				<?php // On the cover the brand waits, hidden, until the masthead's wordmark scrolls under the bar unless always-show is enabled. ?>
				<a class="lunara-header-brand<?php echo $cover ? ' is-cover-brand' : ''; ?><?php echo ( $cover && $always_show_logo ) ? ' is-always-visible' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<?php echo lunara_header_brand_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<nav class="lunara-header-nav" aria-label="<?php esc_attr_e( 'Primary', 'lunara-film' ); ?>">
					<?php echo lunara_header_nav_markup( 'header-nav' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</nav>
				<div class="lunara-header-actions">
					<a class="lunara-header-search" href="<?php echo esc_url( function_exists( 'lunara_search_command_url' ) ? lunara_search_command_url() : home_url( '/search/' ) ); ?>" data-lunara-search-open aria-label="<?php esc_attr_e( 'Search', 'lunara-film' ); ?>" title="<?php esc_attr_e( 'Search', 'lunara-film' ); ?>">
						<svg class="lunara-header-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<circle cx="11" cy="11" r="8"></circle>
							<path d="m21 21-4.3-4.3"></path>
						</svg>
					</a>
					<button type="button" class="lunara-header-burger" data-lunara-nav-open aria-expanded="false" aria-controls="lunara-offcanvas" aria-label="<?php esc_attr_e( 'Open navigation', 'lunara-film' ); ?>">
						<span aria-hidden="true"></span>
					</button>
				</div>
			</div>
		</header>
		<noscript><style>
			body.lunara-header-takeover { padding-top: 0 !important; }
			.lunara-header { position: static !important; }
			.lunara-header-inner { height: auto !important; min-height: 68px; padding-top: 12px; padding-bottom: 12px; }
			.lunara-header-nav { display: flex !important; grid-column: 1 / -1; grid-row: 2; justify-content: center; flex-wrap: wrap; gap: 8px 20px; margin-left: 0; }
			.lunara-header-burger { display: none !important; }
		</style></noscript>
		<?php
	}
	add_action( 'wp_body_open', 'lunara_render_header_command', 5 );
}

if ( ! function_exists( 'lunara_render_offcanvas_nav' ) ) {
	function lunara_render_offcanvas_nav() {
		if ( ! lunara_header_takeover_enabled() || is_admin() ) {
			return;
		}
		?>
		<div class="lunara-offcanvas" id="lunara-offcanvas" hidden>
			<div class="lunara-offcanvas-veil" data-lunara-nav-close aria-hidden="true"></div>
			<aside class="lunara-offcanvas-panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Site navigation', 'lunara-film' ); ?>">
				<button type="button" class="lunara-offcanvas-close" data-lunara-nav-close aria-label="<?php esc_attr_e( 'Close navigation', 'lunara-film' ); ?>">&times;</button>
				<p class="lunara-offcanvas-kicker"><?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></p>
				<nav class="lunara-offcanvas-nav" aria-label="<?php esc_attr_e( 'Site navigation', 'lunara-film' ); ?>">
					<?php echo lunara_header_nav_markup( 'offcanvas' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</nav>
				<p class="lunara-offcanvas-foot"><?php esc_html_e( 'Reviews, Journal files, and the Oscar Ledger — one publication in motion.', 'lunara-film' ); ?></p>
			</aside>
		</div>
		<?php
	}
	add_action( 'wp_footer', 'lunara_render_offcanvas_nav', 42 );
}

if ( ! function_exists( 'lunara_header_command_assets' ) ) {
	function lunara_header_command_assets() {
		if ( ! lunara_header_takeover_enabled() || is_admin() ) {
			return;
		}

		$path = get_stylesheet_directory() . '/assets/js/lunara-header.js';
		wp_enqueue_script(
			'lunara-header',
			get_stylesheet_directory_uri() . '/assets/js/lunara-header.js',
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);
		wp_script_add_data( 'lunara-header', 'strategy', 'defer' );
	}
	add_action( 'wp_enqueue_scripts', 'lunara_header_command_assets', 20 );
}

if ( ! function_exists( 'lunara_header_command_css' ) ) {
	/**
	 * Header + off-canvas CSS, printed only when the takeover is live so
	 * the OFF state ships zero bytes of difference.
	 */
	function lunara_header_command_css() {
		if ( ! lunara_header_takeover_enabled() || is_admin() ) {
			return;
		}
		?>
		<?php // Tint the phone browser bar to the page navy (was unset, so Safari/Chrome guessed). ?>
		<meta name="theme-color" content="#0a1520">
		<style id="lunara-header-command-css">/*lunara-header-command*/
		body.lunara-header-takeover header.ct-header,
		body.lunara-header-takeover [data-header],
		body.lunara-header-takeover #header.ct-header { display: none !important; }
		/* Kill the zombie Blocksy drawer some plugin still prints after the
		   parent-theme exit (inert #offcanvas.ct-panel + its canvas). This
		   block is Rocket-excluded, so the kill survives unused-CSS passes. */
		body.lunara-header-takeover .ct-drawer-canvas,
		body.lunara-header-takeover #offcanvas.ct-panel,
		body.lunara-header-takeover #search-modal { display: none !important; visibility: hidden !important; }
		body.lunara-header-takeover { padding-top: 88px; }
		/* For a person who is logged in, WordPress has its own bar on top: 32px, and 46px on a small screen. */
		body.lunara-header-takeover.admin-bar .lunara-header { top: var(--wp-admin--admin-bar--height, 32px); }
		.lunara-header {
			position: fixed; top: 0; left: 0; right: 0; z-index: 980;
			background: linear-gradient(180deg, rgba(10,21,32,.94), rgba(10,21,32,.82));
			-webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px);
			border-bottom: 1px solid rgba(201,169,97,.24);
		}
		.lunara-header-inner {
			display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 26px;
			max-width: var(--lunara-shell-max, 1360px); height: 88px;
			margin: 0 auto; padding: 0 max(var(--lunara-shell-pad, 28px), env(safe-area-inset-left), env(safe-area-inset-right)); /* A phone on its side has its camera there. */
		}
		.lunara-header-brand {
			--lunara-header-ring-h: 40px;
			display: inline-flex; align-items: center; gap: 11px;
			justify-self: start; grid-column: 1; grid-row: 1; min-width: 0; max-width: 100%;
			overflow: hidden; text-decoration: none !important;
		}
		.lunara-header-logo {
			display: block; width: auto; height: 48px;
			max-width: clamp(180px, 15vw, 232px); object-fit: contain; object-position: left center;
		}
		.lunara-brand-ring-crop {
			display: inline-flex; align-items: center; justify-content: center;
			height: var(--lunara-header-ring-h, 40px); flex: 0 0 auto; overflow: hidden; line-height: 0;
		}
		.lunara-brand-ring-crop.is-wide-lockup {
			width: calc(var(--lunara-header-ring-h, 40px) * 0.92);
		}
		.lunara-brand-ring-crop.is-icon-mark,
		.lunara-brand-ring-crop.is-svg-ring {
			width: var(--lunara-header-ring-h, 40px);
		}
		.lunara-brand-ring-crop .lunara-header-logo {
			height: 100% !important; width: auto !important; max-width: none !important;
			object-fit: contain; object-position: left center;
		}
		.lunara-brand-ring-crop.is-icon-mark .lunara-header-logo {
			width: 100% !important; height: 100% !important; object-position: center;
		}
		.lunara-brand-ring-svg {
			display: block; width: 100%; height: 100%;
		}
		.lunara-brand-wordmark {
			display: inline-flex; flex-direction: column; justify-content: center;
			gap: 2px; line-height: 1; min-width: 0;
		}
		.lunara-header-brand-word {
			color: #fafbfc;
			font-family: var(--lunara-font-display, "Tiempos Headline", Georgia, serif);
			font-size: 1.38rem; font-weight: 500; letter-spacing: .12em; line-height: 1;
			text-transform: uppercase; white-space: nowrap;
		}
		.lunara-header-brand-sub {
			color: var(--lunara-gold-light, #e0c481);
			font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			font-size: .8125rem; font-weight: 600; letter-spacing: .34em; line-height: 1;
			text-transform: uppercase; white-space: nowrap;
		}
		.lunara-header-nav { display: flex; align-items: center; justify-content: center; gap: 22px; grid-column: 2; grid-row: 1; }
		.lunara-header-nav ul, .lunara-header-nav li,
		.lunara-offcanvas-nav ul, .lunara-offcanvas-nav li {
			list-style: none; margin: 0; padding: 0; display: block;
		}
		.lunara-header-nav li { display: inline-flex; }
		.lunara-offcanvas-nav a { display: block; }
		.lunara-header-nav a, .lunara-header-nav-link {
			color: rgba(244,239,227,.86); text-decoration: none;
			font-family: var(--lunara-font-label, sans-serif);
			font-size: .8125rem; letter-spacing: .14em; text-transform: uppercase; /* 3.2.153: the 13px floor */
			padding: 8px 2px; min-height: 44px; display: inline-flex; align-items: center; border-bottom: 1px solid transparent;
			transition: color .18s ease, border-color .18s ease;
		}
		.lunara-header-nav a:hover, .lunara-header-nav a:focus-visible {
			color: #fafbfc; border-bottom-color: var(--lunara-gold-light, #e0c481);
		}
		.lunara-header-nav a[aria-current], .lunara-offcanvas-nav a[aria-current] {
			color: var(--lunara-gold-light, #e0c481); text-decoration: underline; text-underline-offset: .35em;
		}
		.lunara-header-actions { display: flex; align-items: center; gap: 12px; justify-self: end; grid-column: 3; grid-row: 1; }
		.lunara-header-search {
			display: inline-grid; place-items: center; flex: 0 0 44px;
			width: 44px; height: 44px; padding: 0; cursor: pointer; text-decoration: none;
			border: 1px solid rgba(201,169,97,.32); border-radius: 0;
			background: rgba(7,15,24,.58); color: rgba(224,196,129,.92);
			box-shadow: inset 0 0 0 1px rgba(255,255,255,.015);
			transition: color .18s ease, border-color .18s ease, background-color .18s ease, transform .18s ease, box-shadow .18s ease;
		}
		.lunara-header-search:hover {
			color: #fafbfc;
			border-color: rgba(224,196,129,.72);
			background: rgba(201,169,97,.12);
			box-shadow: 0 8px 24px rgba(0,0,0,.2);
			transform: translateY(-1px);
		}
		.lunara-header-search:focus-visible {
			outline: 2px solid var(--lunara-gold-light, #e0c481);
			outline-offset: 3px;
		}
		.lunara-header-search-icon {
			display: block; width: 18px; height: 18px;
			fill: none; stroke: currentColor; stroke-width: 1.75;
			stroke-linecap: round; stroke-linejoin: round;
		}
		.lunara-header-burger {
			position: relative; width: 44px; height: 44px; cursor: pointer;
			border: 1px solid rgba(201,169,97,.3); border-radius: 0;
			background: rgba(244,239,227,.05);
		}
		.lunara-header-burger span, .lunara-header-burger span::before, .lunara-header-burger span::after {
			content: ""; position: absolute; left: 12px; right: 12px; height: 1.5px;
			background: rgba(224,196,129,.92); transition: transform .2s ease;
		}
		.lunara-header-burger span { top: 50%; transform: translateY(-4px); }
		.lunara-header-burger span::before { left: 0; right: 0; transform: translateY(7px); }
		.lunara-header-burger span::after { display: none; }
		/* The Home cover (3.2.130): the masthead carries the only wordmark, so
		   the header above it is a slim bar, search and the menu, and the page
		   starts that much higher. */
		body.lunara-header-cover.lunara-header-takeover { padding-top: 64px; }
		.lunara-header.is-cover .lunara-header-inner { height: 64px; }
		/* 3.2.131: the cover header's brand is hidden while the masthead's
		   wordmark is on screen, and returns, smaller, once it scrolls under
		   the bar (assets/js/lunara-header.js sets is-brand-revealed). Desktop
		   only: on phones the header scrolls away with the page. */
		.lunara-header.is-cover .lunara-header-brand {
			--lunara-header-ring-h: 34px;
			visibility: hidden; opacity: 0; transform: translateY(-4px);
			transition: opacity .22s ease, transform .22s ease, visibility 0s linear .22s;
		}
		.lunara-header.is-cover.is-brand-revealed .lunara-header-brand,
		.lunara-header.is-cover .lunara-header-brand.is-always-visible {
			visibility: visible; opacity: 1; transform: none;
			transition: opacity .22s ease, transform .22s ease, visibility 0s;
		}
		.lunara-header.is-cover .lunara-header-logo { height: 36px; }
		.lunara-header.is-cover .lunara-header-brand-word { font-size: 1.28rem; }
		@media (max-width: 1020px) {
			.lunara-header-nav { display: none; }
			body.lunara-header-takeover { padding-top: 68px; }
			.lunara-header-inner { grid-template-columns: 44px minmax(0, 1fr) 44px; height: 68px; gap: 10px; }
			.lunara-header-brand { --lunara-header-ring-h: 30px; gap: 8px; grid-column: 2; justify-self: center; }
			.lunara-header-brand-word { font-size: 1.24rem; letter-spacing: .15em; }
			.lunara-header-brand-sub { font-size: .8125rem; letter-spacing: .28em; }
			.lunara-header-actions { display: contents; }
			.lunara-header-search { grid-column: 1; grid-row: 1; }
			.lunara-header-burger { grid-column: 3; grid-row: 1; }
			.lunara-header-logo { width: auto; max-width: 134px; height: 42px; }
			body.lunara-header-cover.lunara-header-takeover { padding-top: 56px; }
			.lunara-header.is-cover .lunara-header-inner { height: 56px; }
			.lunara-header.is-cover.is-brand-revealed .lunara-header-brand:not(.is-always-visible) { visibility: hidden; opacity: 0; }

			/* --- Mobile fix (2026-10): plain header + no colour bleed ------
			   1. HEADER. On phones the header was position:fixed with an
			      82-94% see-through background and a blur, so page text
			      ghosted through it and it looked like a floating pane
			      detached from the page. On phones it is now a normal
			      header: it sits at the top of the page, scrolls away with
			      the content, and has a solid background. Page padding-top
			      (68px, above) is unchanged, so nothing shifts.
			      To bring a sticky bar back later, set position:fixed here
			      and keep the background solid.
			   2. HOME GAP. A leftover 13px margin above <main> (from the old
			      Blocksy header) left a strip of page background between the
			      header and the hero; removed so the header is flush.
			   3. COLOUR BLEED. The page background is a gold + grey glow on
			      background-attachment:fixed (iOS Safari ignores "fixed" and
			      smears the glow down the whole page), and the Blocksy
			      parent theme adds its own blue-to-purple mobile background
			      underneath (max-width:999.98px). On phones, use one solid
			      navy for the page and canvas so nothing else can show. */
			.lunara-header {
				position: absolute;
				background: #0a1520;
				-webkit-backdrop-filter: none; backdrop-filter: none;
			}
			html { background-color: #0a1520; color-scheme: dark; }
			html body.lunara-header-takeover {
				background-color: #0a1520 !important;
				background-image: none !important;
				background-attachment: scroll !important;
			}
			html body.home.lunara-header-takeover #main-container > main#main { margin-top: 0 !important; }
		}
		/* --- §9 off-canvas panel ------------------------------------ */
		.lunara-offcanvas { position: fixed; inset: 0; z-index: 990; }
		.lunara-offcanvas-veil {
			position: absolute; inset: 0; background: rgba(4,10,18,.6);
			-webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px);
			opacity: 0; transition: opacity .24s ease;
		}
		.lunara-offcanvas-panel {
			position: absolute; top: 0; right: 0; bottom: 0;
			width: min(420px, 92vw); padding: 84px 40px 40px;
			display: flex; flex-direction: column; text-align: center;
			background:

				linear-gradient(200deg, rgba(15,29,46,.97), rgba(6,13,21,.99));
			-webkit-backdrop-filter: blur(18px); backdrop-filter: blur(18px);
			border-left: 1px solid rgba(201,169,97,.3);
			box-shadow: -40px 0 90px rgba(0,0,0,.5);
			transform: translateX(100%); transition: transform .3s cubic-bezier(.2,.8,.2,1);
		}
		.lunara-offcanvas.is-open .lunara-offcanvas-veil { opacity: 1; }
		.lunara-offcanvas.is-open .lunara-offcanvas-panel { transform: none; }
		.lunara-offcanvas-close {
			position: absolute; top: 22px; right: max(26px, env(safe-area-inset-right)); width: 44px; height: 44px;
			cursor: pointer; border: 1px solid rgba(201,169,97,.32); border-radius: 0;
			background: transparent; color: rgba(224,196,129,.92); font-size: 1.3rem; line-height: 1;
		}
		.lunara-offcanvas-kicker {
			margin: 0 0 18px; color: var(--lunara-gold, #c9a961);
			font-family: var(--lunara-font-label, sans-serif);
			font-size: .875rem; letter-spacing: 0; text-transform: none;
		}
		.lunara-offcanvas-nav { display: flex; flex-direction: column; }
		.lunara-offcanvas-nav a, .lunara-offcanvas-link {
			padding: 15px 0; text-decoration: none;
			color: rgba(244,239,227,.9);
			font-family: var(--lunara-font-display, Georgia, serif);
			font-size: clamp(1.5rem, 4.4vw, 1.9rem); line-height: 1.15;
			border-bottom: 1px solid rgba(201,169,97,.18);
			transition: color .18s ease;
		}
		.lunara-offcanvas-nav a:hover, .lunara-offcanvas-nav a:focus-visible {
			color: var(--lunara-gold-light, #e0c481); text-decoration: underline; text-underline-offset: .2em;
		}
		.lunara-offcanvas-foot {
			margin: auto 0 0; padding-top: 26px;
			color: rgba(244,239,227,.5);
			font-family: var(--lunara-font-body, Georgia, serif);
			font-size: .88rem; line-height: 1.55; font-style: italic;
		}
		@media (prefers-reduced-motion: reduce) {
			.lunara-offcanvas-veil, .lunara-offcanvas-panel,
			.lunara-offcanvas-nav a, .lunara-header-nav a,
			.lunara-header.is-cover .lunara-header-brand,
			.lunara-header.is-cover.is-brand-revealed .lunara-header-brand { transition: none; }
		}
		</style>
		<?php
	}
	add_action( 'wp_head', 'lunara_header_command_css', 48 );
}

if ( ! function_exists( 'lunara_header_takeover_toggle_handler' ) ) {
	/**
	 * Control Desk switch: flip the takeover on or off.
	 */
	function lunara_header_takeover_toggle_handler() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'lunara_header_takeover_toggle' ) ) {
			wp_die( esc_html__( 'Header takeover toggle rejected.', 'lunara-film' ) );
		}
		update_option( 'lunara_header_takeover', empty( get_option( 'lunara_header_takeover' ) ) ? 1 : 0, true );
		$target = function_exists( 'lunara_control_desk_admin_url' )
			? lunara_control_desk_admin_url( array( 'tab' => 'system-status' ) )
			: admin_url( 'admin.php?page=lunara-control-desk' );
		wp_safe_redirect( $target );
		exit;
	}
	add_action( 'admin_post_lunara_header_takeover_toggle', 'lunara_header_takeover_toggle_handler' );
}

if ( ! function_exists( 'lunara_header_takeover_render_switch_panel' ) ) {
	/**
	 * The Control Desk panel (rendered from the System Status tab).
	 */
	function lunara_header_takeover_render_switch_panel() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$on = lunara_header_takeover_enabled();
		?>
		<section class="lunara-control-desk-panel">
			<div class="lunara-control-desk-panel-header">
				<p class="lunara-control-desk-kicker"><?php esc_html_e( 'Header Command', 'lunara-film' ); ?></p>
				<h2><?php esc_html_e( 'The Lunara Film header and off-canvas navigation', 'lunara-film' ); ?></h2>
				<p class="lunara-control-desk-intro"><?php esc_html_e( 'The staged parent-theme exit. When on, the Blocksy header is replaced by the Lunara Film header bar and the deep-blur off-canvas navigation. Flip it, inspect the live site, and the Template flip becomes the approved follow-up.', 'lunara-film' ); ?></p>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="lunara_header_takeover_toggle" />
				<?php wp_nonce_field( 'lunara_header_takeover_toggle' ); ?>
				<button type="submit" class="button <?php echo $on ? '' : 'button-primary'; ?>">
					<?php $on ? esc_html_e( 'Takeover is ON — switch back to the Blocksy header', 'lunara-film' ) : esc_html_e( 'Enable the Lunara Film header takeover', 'lunara-film' ); ?>
				</button>
			</form>
		</section>
		<?php
	}
}
