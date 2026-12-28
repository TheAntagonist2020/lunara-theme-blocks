<?php
/**
 * Behavior contract for the headlines of the Journal (inc/journal-headlines.php).
 *
 * Every question runs in a process of its own, as a request to WordPress does. Run with
 * `--request` to ask one question about any site: `[question, with, site]` as JSON on
 * STDIN. A preview with real articles uses that too.
 */

declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
foreach ( array( 'MINUTE' => 60, 'HOUR' => 3600, 'DAY' => 86400, 'WEEK' => 604800 ) as $unit => $seconds ) {
	define( $unit . '_IN_SECONDS', $seconds );
}

/* ------------------------------------------------------------- One request ---- */

if ( '--request' === ( $argv[1] ?? '' ) ) {
	list( $question, $with, $site ) = json_decode( stream_get_contents( STDIN ), true );
	$GLOBALS['site']   = $site;
	$GLOBALS['hooks']  = array();
	$GLOBALS['assets'] = array();

	class WP_Post {
		public $ID, $post_type, $post_title, $post_content, $post_excerpt, $post_date, $post_name, $post_password = '', $post_status = 'publish';
		public function __construct( int $id ) {
			$post               = $GLOBALS['site']['posts'][ $id ];
			$this->ID           = $id;
			$this->post_type    = $post['type'] ?? 'journal';
			$this->post_title   = $post['title'] ?? '';
			$this->post_content = $post['text'] ?? '';
			$this->post_excerpt = $post['excerpt'] ?? '';
			$this->post_date    = $post['date'] ?? '2026-08-06 02:34:45';
			$this->post_name    = $post['slug'] ?? 'article-' . $id;
			$this->post_status  = $post['status'] ?? 'publish';

			$this->post_password = $post['password'] ?? '';
		}
	}
	class WP_Term {
		public $term_id, $name, $slug, $taxonomy, $count;
		public function __construct( $taxonomy, $name ) { list( $this->taxonomy, $this->name, $this->slug ) = array( $taxonomy, $name, sanitize_title( $name ) ); }
	}

	/* WordPress, as far as the headlines use it. */
	function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][ $priority ][] = $callback; }
	function add_filter( ...$hook ) { add_action( ...$hook ); }
	function do_action( $hook, ...$with ) {
		$callbacks = $GLOBALS['hooks'][ $hook ] ?? array();
		ksort( $callbacks );
		foreach ( array_merge( array(), ...$callbacks ) as $callback ) {
			$callback( ...$with );
		}
	}
	function apply_filters( $hook, $value ) { return $value; }
	/** Published posts of a type, newest first, as far as the theme asks for them. */
	function get_posts( $args ) {
		$found = array_filter( $GLOBALS['site']['posts'], static fn( $post ) => ( $post['type'] ?? 'journal' ) === $args['post_type'] && in_array( $args['post_status'] ?? 'publish', array( 'any', $post['status'] ?? 'publish' ), true ) && ( ! isset( $args['has_password'] ) || $args['has_password'] === isset( $post['password'] ) ) );
		uasort( $found, static fn( $a, $b ) => $b['date'] <=> $a['date'] );
		$count = (int) ( $args['numberposts'] ?? $args['posts_per_page'] ?? 5 );
		$found = array_slice( array_keys( $found ), 0, $count < 0 ? null : $count );
		return 'ids' === ( $args['fields'] ?? '' ) ? $found : array_map( static fn( $id ) => new WP_Post( (int) $id ), $found );
	}
	function get_post( $id ) { return $id instanceof WP_Post ? $id : ( isset( $GLOBALS['site']['posts'][ $id ] ) ? new WP_Post( (int) $id ) : null ); }
	function get_post_type( $id ) { return get_post( $id )->post_type ?? false; }
	function get_post_meta( $id, $key = '', $single = false ) { return $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ?? $GLOBALS['site']['uploads'][ $id ][3][ $key ] ?? ''; }
	function metadata_exists( $type, $id, $key ) { return isset( $GLOBALS['site']['posts'][ $id ]['meta'][ $key ] ) || isset( $GLOBALS['site']['uploads'][ $id ][3][ $key ] ); }
	function get_the_terms( $id, $taxonomy ) {
		$names = $GLOBALS['site']['posts'][ $id ]['terms'][ $taxonomy ] ?? array();
		return $names ? array_map( static fn( $name ) => new WP_Term( $taxonomy, $name ), $names ) : false;
	}
	function get_term( $id ) { return null; }
	function get_the_title( $post ) { return get_post( $post )->post_title; }
	function get_permalink( $post ) {
		$post  = get_post( $post );
		$bases = array( 'journal' => 'journal', 'review' => 'reviews' );
		return home_url( '/' . $bases[ $post->post_type ] . '/' . $post->post_name . '/' );
	}
	function wp_date( $format ) { return date( $format, strtotime( $GLOBALS['site']['today'] ?? '2026-12-25' ) ); }
	function get_the_date( $format, $post ) { return date( $format, strtotime( get_post( $post )->post_date ) ); }
	function get_the_ID() { return (int) $GLOBALS['site']['page']; }
	function get_post_thumbnail_id( $post ) {
		$post = get_post( $post );
		return array_reduce( array_merge( array(), ...( $GLOBALS['hooks']['post_thumbnail_id'] ?? array() ) ), static fn( $upload, $filter ) => $filter( $upload, $post ), $GLOBALS['site']['posts'][ $post->ID ]['picture'] ?? 0 );
	}
	function wp_get_attachment_url( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? home_url( '/wp-content/uploads/' . $GLOBALS['site']['uploads'][ $id ][0] ) : false; }
	function wp_get_attachment_image_url( $id ) { return wp_get_attachment_url( $id ); }
	function wp_get_attachment_metadata( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['site']['uploads'][ $id ][1], 'height' => $GLOBALS['site']['uploads'][ $id ][2] ) : false; }
	function wp_get_attachment_caption( $id ) { return ''; }
	function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['site']['folder'] ?? '/nowhere', 'baseurl' => home_url( '/wp-content/uploads' ) ); }
	function wp_mkdir_p( $folder ) { return is_dir( $folder ) || ( basename( $folder ) !== ( $GLOBALS['site']['closed'] ?? '' ) && mkdir( $folder, 0777, true ) ); }
	function wp_delete_file( $file ) { unlink( $file ); }
	function set_url_scheme( $url ) { return $url; }
	function wp_schedule_single_event( $time, $hook ) { $GLOBALS['site']['planned'][] = $hook; }
	function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
	function update_option( $key, $value, $autoload = null ) {
		$GLOBALS['site']['options'][ $key ]  = $value;
		$GLOBALS['site']['stored'][ $key ][] = array( $value, $autoload );
	}
	function get_theme_mod( $key, $default = false ) { return $GLOBALS['site']['mods'][ $key ] ?? $default; }
	function get_post_type_archive_link( $type ) { return home_url( 'review' === $type ? '/reviews/' : '/journal/' ); }
	function get_queried_object() { return get_post( $GLOBALS['site']['page'] ); }
	function is_post_type_archive( $type ) { return "{$type} archive" === $GLOBALS['site']['page']; }
	function is_tax( $taxonomy = '' ) { return false; }
	function is_paged() { return ( $GLOBALS['site']['paged'] ?? 1 ) > 1; }
	function is_singular( $type = '' ) { return is_int( $GLOBALS['site']['page'] ) && in_array( $type, array( '', get_post_type( $GLOBALS['site']['page'] ) ), true ); }
	function is_front_page() { return 'home' === $GLOBALS['site']['page']; }
	function has_post_thumbnail( $id ) { return get_post_thumbnail_id( $id ) > 0; }
	function get_queried_object_id() { return (int) $GLOBALS['site']['page']; }
	function is_admin() { return ! empty( $GLOBALS['site']['admin'] ); }
	function is_feed() { return false; }
	function sanitize_hex_color( $color ) { return preg_match( '/^#([0-9a-f]{3}){1,2}$/i', $color ) ? $color : null; }
	function has_block( $name, $post ) { return false !== strpos( get_post( $post )->post_content, "<!-- wp:{$name} " ); }
	function wp_unique_id( $prefix ) { static $count = 0; return $prefix . ++$count; }
	function wp_style_is( $name ) { return false; }
	function wp_enqueue_style( $name ) { $GLOBALS['assets'][] = "{$name} style"; }
	function wp_enqueue_script( $name, $uri, $needs ) { $GLOBALS['assets'][] = "{$name} script after " . implode( ', ', $needs ); }
	function wp_script_add_data( $name, $key, $value ) { $GLOBALS['assets'][] = "{$name} {$key} {$value}"; }
	function wp_next_scheduled( $hook ) { return in_array( $hook, $GLOBALS['site']['planned'] ?? array(), true ); }
	function wp_list_pluck( $list, $field ) { return array_column( $list, $field ); }
	function wp_kses_post( $html ) { return $html; }
	function sanitize_title( $text ) { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' ); }
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
	function sanitize_text_field( $text ) { return trim( strip_tags( (string) $text ) ); }
	class WP_Error {}
	function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
	function strip_shortcodes( $text ) { return preg_replace( '/\[[a-z_]+[^\]]*\]/', '', $text ); }
	function wp_strip_all_tags( $text ) { return trim( strip_tags( (string) $text ) ); }
	function wpautop( $text ) { return '<p>' . implode( '</p><p>', preg_split( '/\n\s*\n/', trim( $text ) ) ) . '</p>'; }
	function wptexturize( $text ) { return preg_replace( array( '/ -- /', '/(^|\s|[(\[])"/', '/"/', "/(^|\s)'/", "/'/" ), array( ' &#8212; ', '$1&#8220;', '&#8221;', '$1&#8216;', '&#8217;' ), $text ); }
	function wp_parse_args( $args, $defaults ) { return $args + $defaults; }
	function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
	function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
	function wp_unslash( $value ) { return $value; }
	function esc_url_raw( $url ) { return $url; }
	function remove_query_arg( $keys, $url ) { return strtok( $url, '?' ); }
	function add_query_arg( ...$with ) { return end( $with ) . '?' . http_build_query( is_array( $with[0] ) ? $with[0] : array( $with[0] => $with[1] ) ); }
	function number_format_i18n( $number ) { return number_format( $number ); }
	function absint( $number ) { return abs( (int) $number ); }
	function __( $text ) { return $text; }
	function _n( $one, $many, $count ) { return 1 === $count ? $one : $many; }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
	function esc_attr( $text ) { return esc_html( $text ); }
	function esc_url( $url ) { return str_replace( '&', '&#038;', html_entity_decode( (string) $url ) ); }
	function esc_html_e( $text ) { echo esc_html( $text ); }
	function esc_attr_e( $text ) { echo esc_html( $text ); }
	function esc_html__( $text ) { return esc_html( $text ); }
	function esc_attr__( $text ) { return esc_html( $text ); }
	function home_url( $path = '' ) { return $GLOBALS['site']['home'] . $path; }
	function _prime_post_caches( $ids ) {}
	function untrailingslashit( $text ) { return rtrim( $text, '/' ); }
	function remove_accents( $text ) { return strtr( $text, array( 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ï' => 'i', 'ł' => 'l', 'ñ' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ø' => 'o', 'ú' => 'u', 'ü' => 'u', 'Ö' => 'O', 'É' => 'E', 'Á' => 'A' ) ); }

	/* The page of one article. */
	function have_posts() { return empty( $GLOBALS['site']['read'] ); }
	function the_post() { $GLOBALS['site']['read'] = true; }
	function get_header() {}
	function get_footer() {}
	function wp_get_theme() { return new class { public function get() { return '1'; } }; }
	function term_description() { return ''; }
	function the_title() { echo get_post( get_the_ID() )->post_title; }
	function get_the_content() { return get_post( get_the_ID() )->post_content; }
	function get_post_field( $field, $id ) { return get_post( $id )->$field ?? ''; }
	function get_the_author_meta() { return $GLOBALS['site']['author'] ?? 'Dalton Johnson'; }
	function post_class( $class ) { echo 'class="' . $class . '"'; }
	function has_shortcode( $text, $name ) { return false !== strpos( $text, '[' . $name ); }
	function add_shortcode() {}
	function wp_print_inline_script_tag( $code, $with ) { echo '<script ' . key( $with ) . '="' . current( $with ) . '">' . strlen( $code ) . '</script>'; }
	function wp_link_pages( $args ) { echo ( $GLOBALS['site']['pages'] ?? '' ) ? $args['before'] . $GLOBALS['site']['pages'] . $args['after'] : ''; }
	function get_the_tags( $id ) { return get_the_terms( $id, 'post_tag' ); }
	function get_term_link( $term ) { return 'gone' === $term->slug ? new WP_Error() : home_url( "/{$term->taxonomy}/{$term->slug}/" ); }

	/* The rest of the theme, as far as the headlines ask it. */
	function lunara_get_trailer_placement( $id ) { return get_post_meta( $id, '_lunara_trailer_placement' ) ?: 'end'; }
	function lunara_render_trailer_module( $id ) { return '<div class="lunara-trailer-module"></div>'; }
	function lunara_journal_should_show_public_credit() { return ! empty( $GLOBALS['site']['credit'] ); }
	function lunara_get_post_reading_time() { return '3 min read'; }
	function lunara_home_section_is_enabled( $slug, $default = true ) { return $GLOBALS['site']['sections'][ $slug ] ?? $default; }
	function lunara_home_uses_block_composition() { return ! empty( $GLOBALS['site']['home blocks'] ); }
	function lunara_journal_archive_uses_tiempos_label_face() { return true; }
	function lunara_resolve_theme_asset( $file ) { return array( 'path' => dirname( __DIR__ ) . '/' . $file, 'uri' => home_url( '/wp-content/themes/lunara/' . $file ) ); }
	function lunara_theme_asset_version( $path ) { return '1'; }
	function lunara_print_cacheable_stylesheet( $name ) { $GLOBALS['assets'][] = "{$name} in the head"; }
	function lunara_journal_archive_studio_is_gallery_request() { return is_post_type_archive( 'journal' ) && ! is_paged(); }
	function lunara_journal_archive_studio_get_public_config() { return $GLOBALS['site']['archive'] ?? array(); }
	function lunara_journal_archive_studio_render_gallery() { return $GLOBALS['site']['gallery'] ?? ''; }
	function lunara_get_editorial_archive_sort() { return $GLOBALS['site']['sort'] ?? 'date_desc'; }
	function lunara_archive_canvas_post( $type ) { return get_post( $GLOBALS['site']['canvas'][ $type ] ?? 0 ); }
	function lunara_post_has_trailer( $id ) { return '' !== get_post_meta( $id, '_lunara_trailer_url' ); }
	function lunara_section_text( $attrs, $key, $default = '' ) { return trim( (string) ( $attrs[ $key ] ?? '' ) ) ?: $default; }
	function lunara_image_upload_size( $url ) {
		$size = $GLOBALS['site']['sizes'][ basename( strtok( $url, '?' ) ) ] ?? array();
		return $size ? array_combine( array( 'width', 'height' ), $size ) : array();
	}
	function lunara_get_review_display_meta( $id, $key ) { return get_post_meta( $id, $key ); }
	function lunara_get_review_imdb_title_id( $id ) { return get_post_meta( $id, '_lunara_imdb_title_id' ); }
	function lunara_debrief_stage_still( $tt, $id ) { return $GLOBALS['site']['stills'][ $id ] ?? array(); }
	function lunara_get_review_visual_slot_data( $id, $slot ) { return array(); } // Only a review has an Image Studio.
	function lunara_theme_mod_text( $key, $default = '' ) { return trim( (string) get_theme_mod( $key, '' ) ) ?: $default; }
	function lunara_home_dispatch_archive_url() { return home_url( '/journal/' ); }
	function lunara_home_masthead_story_id() { return $GLOBALS['site']['top'] ?? 0; }
	function lunara_home_carousel_settings() { return $GLOBALS['site']['studio'] ?? array( 'adopted' => false, 'mode' => 'auto', 'heading' => '', 'slides' => array() ); }
	function lunara_home_carousel_slides() {
		$studio = lunara_home_carousel_settings();
		return 'manual' === $studio['mode'] ? $studio['slides'] : array_map( static fn( $post ) => array( 'post_id' => $post->ID ), lunara_headlines_newest( 6 ) );
	}
	function lunara_home_dispatches_query( $count ) { return (object) array( 'posts' => lunara_headlines_newest( $count ) ); }

	/** The rows of the Review Wall, as far as the stories read them. */
	function lunara_review_wall_rows() {
		return array_map( static fn( $post ) => array( 'id' => $post->ID, 'url' => wp_parse_url( get_permalink( $post ), PHP_URL_PATH ) ), get_posts( array( 'post_type' => 'review', 'numberposts' => -1 ) ) );
	}

	/** Take functions out of a theme file. */
	$take = static function ( string $file, string ...$names ): void {
		$source = file_get_contents( dirname( __DIR__ ) . '/' . $file );
		foreach ( $names as $name ) {
			$code  = '';
			$depth = 0;
			foreach ( array_slice( token_get_all( '<?php ' . substr( $source, strpos( $source, 'function ' . $name . '(' ) ) ), 1 ) as $token ) {
				$text   = is_array( $token ) ? $token[1] : $token;
				$code  .= $text;
				$depth += '{' === $text || '${' === $text ? 1 : ( '}' === $text ? -1 : 0 );
				if ( '}' === $text && 0 === $depth ) {
					break;
				}
			}
			eval( str_replace( '__DIR__', var_export( dirname( __DIR__ ) . '/' . dirname( $file ), true ), $code ) );
		}
	};
	$take( 'inc/setup.php', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source', 'lunara_image_cdn_crop_url', 'lunara_resize_wpcom_image_url' );
	$take( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
	$take( 'inc/ballot.php', 'lunara_ballot_path' );
	$take( 'inc/oscar-calls.php', 'lunara_calls_art', 'lunara_calls_upload', 'lunara_calls_focus', 'lunara_calls_image' );
	$take( 'functions.php', 'lunara_get_journal_first_meta_value', 'lunara_get_journal_visual_context', 'lunara_get_journal_card_image_url' );
	$take( 'inc/journal-family.php', 'lunara_journal_field_has_value', 'lunara_get_journal_field_value', 'lunara_get_journal_hero_alt', 'lunara_get_journal_section_label', 'lunara_get_journal_kicker', 'lunara_get_journal_signal_note', 'lunara_get_journal_primary_classification_terms' );
	$take( 'inc/review-rendering.php', 'lunara_get_dispatch_type_label' );
	$take( 'inc/connect-films.php', 'lunara_connect_films_plain' );
	$take( 'inc/live-search.php', 'lunara_search_command_url' );
	$take( 'inc/frontend.php', 'lunara_should_use_brand_social_image_fallback', 'lunara_get_journal_social_image_url' );
	$take( 'inc/live-names.php', 'lunara_live_names_key', 'lunara_live_names_last_of', 'lunara_live_names_state', 'lunara_live_names_folder', 'lunara_live_names_write' );
	$take( 'inc/review-wall.php', 'lunara_review_wall_folder', 'lunara_review_wall_write', 'lunara_review_wall_retire' );
	$take( 'inc/debrief.php', 'lunara_render_stars' );
	$take( 'inc/attachment-lookups.php', 'lunara_url_is_local_upload' );
	$take( 'inc/journal-archive-studio.php', 'lunara_journal_archive_studio_defaults', 'lunara_journal_archive_studio_compose_retention_lane', 'lunara_journal_archive_studio_render_sections' );
	require dirname( __DIR__ ) . '/inc/image-framing.php';
	$GLOBALS['hooks'] = array(); // Only what the headlines plan.
	define( 'LUNARA_LIVE_NAMES_OPTION', 'lunara_live_names' );
	define( 'LUNARA_LIVE_NAMES_EVENT', 'lunara_live_names_build' );
	define( 'LUNARA_LIVE_NAMES_FORMAT', 1 );
	preg_match( '/^const LUNARA_LIVE_NAMES_STARTS = (array\(.*?\));/m', file_get_contents( dirname( __DIR__ ) . '/inc/live-names.php' ), $starts );
	define( 'LUNARA_LIVE_NAMES_STARTS', eval( "return {$starts[1]};" ) );
	require dirname( __DIR__ ) . '/inc/journal-headlines.php';
	require dirname( __DIR__ ) . '/inc/journal-stories.php';
	require dirname( __DIR__ ) . '/inc/journal-article.php';
	require dirname( __DIR__ ) . '/inc/review-scenes.php'; // tests/review-scenes-browser-runtime.js looks at the scenes in an article.
	require dirname( __DIR__ ) . '/inc/lost-pictures.php';

	/** Build the stories first, as the scheduled event does, unless the site has its own. */
	$built = static function ( $answer ) {
		return static function ( ...$with ) use ( $answer ) {
			$folder = $GLOBALS['site']['folder'];
			if ( isset( $GLOBALS['site']['options'][ LUNARA_STORIES_OPTION ] ) && empty( $GLOBALS['site']['again'] ) ) {
				return $answer( ...$with );
			}
			wp_mkdir_p( $folder . '/lunara-names' );
			file_put_contents( $folder . '/lunara-names/names-1.json', json_encode( $GLOBALS['site']['names'] ) );
			update_option( LUNARA_LIVE_NAMES_OPTION, array( 'format' => LUNARA_LIVE_NAMES_FORMAT, 'list' => 'names-1.json' ) );
			lunara_stories_build();
			return $answer( ...$with );
		};
	};
	$answers = array(
		'headline'  => static fn( $id ) => lunara_headline( get_post( $id ) ),
		'headlines' => static fn( $args, $count = 8 ) => lunara_render_headlines( $args + array( 'groups' => array( array( 'posts' => lunara_headlines_newest( $count ) ) ) ) ),
		'home'      => static fn() => lunara_render_homepage_journal_lane(),
		'stories'   => static fn() => lunara_stories_find( lunara_headlines_newest( -1 ), lunara_review_wall_rows(), $GLOBALS['site']['names'] ),
		'index'     => $built( static fn( $story = '' ) => lunara_render_headlines_index( $story ) ),
		'parts'     => $built( static fn( $slug, $here = 0 ) => lunara_stories_parts( $slug, $here ) ),
		'story'     => $built(
			static function ( $slug ) {
				$_GET['story'] = $slug;
				return explode( '<section class="lunara-headlines is-index', lunara_render_journal_page( array() ) )[0];
			}
		),
		'article'   => $built(
			static function () {
				ob_start();
				require dirname( __DIR__ ) . '/single-journal.php';
				return ob_get_clean();
			}
		),
		'archive'   => $built(
			static function ( $story = '' ) {
				$_GET['story']       = $story;
				$GLOBALS['wp_query'] = (object) array( 'posts' => lunara_headlines_newest( $GLOBALS['site']['asked'] ?? 8 ) );
				ob_start();
				require dirname( __DIR__ ) . '/archive-journal.php';
				return ob_get_clean();
			}
		),
		'end'       => $built( static fn( $id ) => lunara_render_journal_end( get_post( $id ) ) ),
		'block'     => $built( static fn( $attrs ) => lunara_section_journal_headlines( $attrs ) ),
		'choices'   => $built( static fn() => lunara_headlines_choices() ),
		'left'      => static fn() => LUNARA_STORIES_LEFT_UPLOADS,
		'card'      => $built( static fn( ...$ids ) => array_map( 'lunara_get_journal_card_image_url', $ids ) ),
		// What the browser, a search engine and a shared link say.
		'title'     => $built(
			static function ( $story ) {
				$_GET['story']       = $story;
				$GLOBALS['wp_query'] = (object) array( 'posts' => lunara_headlines_newest( 8 ) );
				$address             = 'https://example.test/journal/';
				$jetpack             = static function ( $hook, $value ) {
					ksort( $GLOBALS['hooks'][ $hook ] );
					return array_reduce( array_merge( ...$GLOBALS['hooks'][ $hook ] ), static fn( $value, $filter ) => $filter( $value ), $value );
				};
				$tags                = array( 'og:url' => $address, 'og:description' => 'The Journal' ) + ( $GLOBALS['site']['jetpack'] ?? array( 'og:image' => 'logo.png' ) );
				return array( lunara_stories_document_title( array( 'title' => 'Journal' ) )['title'], $jetpack( 'jetpack_canonical_url', $address ), $jetpack( 'jetpack_open_graph_tags', $tags ), lunara_should_use_brand_social_image_fallback() );
			}
		),
		// What a build stores, what stands in its file, which files are there after it, and each step on the way.
		'build'     => $built(
			static function () {
				$state = lunara_stories_state();
				$files = array_map( 'basename', glob( lunara_stories_folder()[0] . '/*' ) );
				$inside = lunara_stories_folder()[0] . '/' . $state['list'];
				return array( $state, is_file( $inside ) ? json_decode( file_get_contents( $inside ), true ) : null, $files, $GLOBALS['site']['stored'] );
			}
		),
		'opens'     => static fn() => lunara_headlines_open_archive(),
		'tone'      => static function () { // The colors of the sections of Home, as the Customizer saves them.
			require dirname( __DIR__ ) . '/inc/editorial-surfaces-customizer.php';
			return lunara_build_editorial_surface_css();
		},
		'plans'     => static function ( ...$hooks ) {
			foreach ( $hooks as $hook ) {
				do_action( $hook );
			}
			return $GLOBALS['site']['planned'] ?? array();
		},
		'head'      => static function () {
			ob_start();
			do_action( 'wp_head' );
			return array( $GLOBALS['assets'], ob_get_clean() );
		},
		// The font of the small labels, which the browser gets before it needs it.
		'font'      => static function () {
			preg_match( '/^function lunara_preload_journal_archive_label_font\(.*?^}/ms', file_get_contents( dirname( __DIR__ ) . '/inc/frontend.php' ), $code );
			eval( $code[0] ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- one function of a large file.
			ob_start();
			lunara_preload_journal_archive_label_font();
			return find( ob_get_clean(), '//link[@rel="preload"]/@as' );
		},
		'editor'    => static function () {
			do_action( 'enqueue_block_assets' );
			return $GLOBALS['assets'];
		},
		'assets'    => static function () {
			lunara_render_headlines( array( 'groups' => array( array( 'posts' => lunara_headlines_newest( 2 ) ) ) ) );
			return $GLOBALS['assets'];
		},
	);
	echo json_encode( $answers[ $question ]( ...$with ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

/* --------------------------------------------------------------- The site ---- */

/** An article of the Journal, as the editor and the database keep it. */
function article( string $day, string $title, string $text, array $more = array() ): array {
	return array( 'date' => $day . ' 09:30:00', 'title' => $title, 'text' => $text ) + $more;
}

/** The list of Live names (inc/live-names.php) for the articles and the reviews of the site. */
function names( array $people, array $films, array $faces ): array {
	$of = static function ( string $type ): array {
		$posts = array_filter( $GLOBALS['site']['posts'], static fn( $post ) => ( $post['type'] ?? 'journal' ) === $type && ! isset( $post['status'], $post['password'] ) );
		uasort( $posts, static fn( $a, $b ) => $b['date'] <=> $a['date'] );
		return $posts;
	};
	list( $articles, $reviews ) = array( $of( 'journal' ), $of( 'review' ) );
	$at   = static fn( array $ids, array $posts ) => array_values( array_filter( array_map( static fn( $id ) => array_search( $id, array_keys( $posts ), true ), $ids ), 'is_int' ) );
	$list = array( 'reviews' => array(), 'articles' => array(), 'people' => array(), 'films' => array(), 'faces' => $faces );
	foreach ( $articles as $id => $post ) {
		$list['articles'][] = array( $post['title'], '/journal/article-' . $id . '/', substr( $post['date'], 0, 10 ) );
	}
	foreach ( $reviews as $id => $post ) {
		$list['reviews'][] = array( $post['film'], $post['year'], 4, '/reviews/' . $post['slug'] . '/', '', '', '', $post['meta']['_lunara_imdb_title_id'] );
	}
	foreach ( $people as $name => list( $made, $told, $number ) ) {
		$list['people'][ $name ] = array( $at( $made, $reviews ), array(), $at( $told, $articles ), '', $number, array() );
	}
	foreach ( $films as $number => list( $seen, $told, $title ) ) {
		$list['films'][ $number ] = array( $at( $seen, $reviews ), array(), $at( $told, $articles ), array() ) + ( $title ? array( 4 => $title ) : array() );
	}
	return $list;
}

$folder          = sys_get_temp_dir() . '/lunara-headlines-' . getmypid();
$GLOBALS['site'] = array(
	'home'    => 'https://example.test',
	'page'    => 'journal archive',
	'today'   => '2026-12-25',
	'folder'  => $folder,
	'posts'   => array(
		120 => article( '2026-12-20', 'Ada Coal Builds a "Harbor" in a Studio', '<p>The first tank of Ada Coal is full.</p>', array( 'picture' => 501, 'meta' => array( 'journal_deck' => 'She had 3 tanks, "no sea" and a plan. Nobody gets wet.' ), 'excerpt' => 'Another text.' ) ),
		121 => article( '2026-12-10', "Coal's Next Film Has a Name", '<p>Ada Coal has a new film. It is a film about J. R. Holm and the sea.</p><p>It has no date.</p>' ),
		122 => article( '2026-11-30', 'The Trailer for Amber Harbor Is Here', '<p>Two minutes of Amber Harbor, and no sea.</p>', array( 'excerpt' => 'Two minutes, and no sea.', 'meta' => array( '_lunara_trailer_url' => 'https://example.test/trailer' ), 'terms' => array( 'journal_topic' => array( 'Trailers' ), 'post_tag' => array( 'The sea' ) ) ) ),
		123 => article( '2026-10-01', 'Björn Ek Says No to a Sequel', '<p>Björn Ek said no. He said it 2 times.</p>' ),
		124 => article( '2026-09-03', 'A Quiet Week', '<p>Nobody came.</p>', array( 'excerpt' => 'The cinemas were empty. Nobody came to the sea and&hellip;' ) ),
		125 => article( '2026-08-20', 'Coal Pictures Opens an Office', '<p>The company has nothing to do with Ada Coal.</p>' ),
		126 => article( '2025-11-05', 'Old News From a Festival', '<p>It rained.</p>', array( 'picture' => 502 ) ),
		127 => article( '2026-12-24', 'Ada Coal Writes a Draft', '<p>Ada Coal.</p>', array( 'status' => 'draft' ) ),
		128 => article( '2026-12-23', 'Ada Coal Has a Secret', '<p>Ada Coal.</p>', array( 'password' => 'x' ) ),
		130 => article( '2026-07-02', 'Sonny Vale Buys a Cinema', '<p>Sonny Vale buys it for his town.</p>' ),
		131 => article( '2026-07-01', 'Sonny Finds a Home', '<p>The film Sonny has one. It opens in May.</p><p><img src="https://example.test/wp-content/uploads/icon.png"><img src="https://i0.wp.com/example.test/wp-content/uploads/sonny-inside.jpg?w=900"></p>' ),
		201 => array( 'type' => 'review', 'film' => 'The Amber Harbor', 'year' => 2026, 'title' => 'The Amber Harbor &#8211; Salt', 'slug' => 'amber-harbor', 'date' => '2026-12-12 10:00:00', 'meta' => array( '_lunara_imdb_title_id' => 'tt1000001', '_lunara_score' => '4.5' ) ),
		202 => array( 'type' => 'review', 'film' => 'Paper Street', 'year' => 2019, 'title' => 'Paper Street &#8211; Folds', 'slug' => 'paper-street', 'date' => '2026-06-01 10:00:00', 'meta' => array( '_lunara_imdb_title_id' => 'tt1000002', '_lunara_score' => '3' ) ),
		203 => array( 'type' => 'review', 'film' => 'Sonny', 'year' => 2026, 'title' => 'Sonny &#8211; Alone', 'slug' => 'sonny', 'date' => '2026-07-20 10:00:00', 'meta' => array( '_lunara_imdb_title_id' => 'tt1000003', '_lunara_score' => '' ) ),
	),
	'uploads' => array( // File, width, height, fields.
		501 => array( 'tank-wide.jpg', 2400, 1350, array( '_wp_attachment_image_alt' => 'A large tank in a studio' ) ),
		502 => array( 'rain-tall.jpg', 1200, 1800 ),
		503 => array( 'poster-small.jpg', 600, 900 ),
	),
	'stills'  => array( 201 => array( 'src' => 'https://image.tmdb.org/t/p/w1280/harbor-still.jpg', 'width' => 1920, 'height' => 1080 ) ),
	'sizes'   => array( 'ada.jpg' => array( 800, 1200 ), 'bjorn.jpg' => array( 300, 450 ), 'icon.png' => array( 64, 64 ), 'sonny-inside.jpg' => array( 1600, 900 ) ),
);
$GLOBALS['site']['names'] = names(
	array(
		'Ada Coal' => array( array( 201, 202 ), array( 120, 121, 125 ), 'nm1' ),
		'Björn Ek' => array( array(), array( 123 ), 'nm2' ),
	),
	array(
		'tt1000001' => array( array( 201 ), array( 122 ), '' ),
		'tt1000002' => array( array( 202 ), array(), '' ),
		'tt1000003' => array( array( 203 ), array(), '' ),
		'tt1000004' => array( array(), array( 123 ), 'A Sequel' ),
	),
	array( 'nm1' => 'https://i0.wp.com/example.test/wp-content/uploads/ada.jpg?fit=200%2C300&ssl=1', 'nm2' => 'https://example.test/wp-content/uploads/bjorn.jpg' )
);

/**
 * Send a request.
 *
 * @return mixed What the question answers.
 */
function ask( string $question, ...$with ) {
	$pipes   = array();
	$process = proc_open( array( PHP_BINARY, __FILE__, '--request' ), array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) ), $pipes );
	fwrite( $pipes[0], (string) json_encode( array( $question, $with, $GLOBALS['site'] ) ) );
	fclose( $pipes[0] );
	$said   = (string) stream_get_contents( $pipes[1] );
	$faults = (string) stream_get_contents( $pipes[2] );
	proc_close( $process );
	$answer = json_decode( $said, true );
	if ( JSON_ERROR_NONE !== json_last_error() || '' !== $faults ) {
		throw new RuntimeException( "{$question}: {$faults}{$said}" );
	}
	return $answer;
}

/** Ask with a change of the site that lasts for one question. */
function ask_with( array $changes, string $question, ...$with ) {
	$kept            = $GLOBALS['site'];
	$GLOBALS['site'] = array_replace_recursive( $kept, $changes );
	try {
		return ask( $question, ...$with );
	} finally {
		$GLOBALS['site'] = $kept;
	}
}

register_shutdown_function(
	static function () use ( $folder ) {
		foreach ( is_dir( $folder ) ? new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) : array() as $file ) {
			$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
		}
		is_dir( $folder ) && rmdir( $folder );
	}
);

if ( '--fixture' === ( $argv[1] ?? '' ) ) {
	// Pages for a browser: more articles, long titles, long words, and a picture of each kind.
	$paragraph = '<p>' . str_repeat( 'The film holds its quiet rooms for a long time, and nobody in them says why. ', 5 ) . '</p>';
	$titles    = array( 'A Director Nobody Expected Takes the One Franchise That Everybody Said Was Finished for Good', 'Antidisestablishmentarianism Gets a Sequel', '3 Films, 2 Cities, 1 Very Long Night', 'What Would Make You Show Up for a Film in September?', 'No' );
	$pictures  = array( 504, 0, 505, 506, 507, 503, 0 );
	foreach ( array( 120, 121, 122, 123, 124, 126, 131 ) as $id ) {
		$GLOBALS['site']['posts'][ $id ]['text'] .= str_repeat( $paragraph, 5 );
	}
	for ( $n = 0; $n < 42; $n++ ) {
		$GLOBALS['site']['posts'][ 140 + $n ] = article( gmdate( 'Y-m-d', strtotime( '2026-11-29' ) - 5 * DAY_IN_SECONDS * $n ), $titles[ $n % 5 ] . ( $n < 5 ? '' : ' ' . $n ), $paragraph, array( 'picture' => $pictures[ $n % 7 ] ) );
	}
	$GLOBALS['site']['posts'][142]['meta'] = array( '_lunara_trailer_url' => 'https://example.test/trailer', '_lunara_trailer_placement' => 'replace_hero' );
	$GLOBALS['site']['posts'][145]['meta'] = array( '_lunara_image_credit' => 'Harbor Pictures' );
	$GLOBALS['site']['posts'][145]['text'] .= '<section class="lunara-trailer-module" style="text-align:center"><h2 class="lunara-trailer-title">Trailer</h2></section>';

	$GLOBALS['site']['uploads'] += array( 504 => array( 'boat-wide.jpg', 3000, 1600 ), 505 => array( 'street-wide.jpg', 3840, 2160 ), 506 => array( 'field-strip.jpg', 2400, 800 ), 507 => array( 'tower-tall.jpg', 1400, 2100 ) );
	$points = array( 501 => array( .5, .3 ), 502 => array( .5, .3 ), 503 => array( .5, .3 ), 504 => array( .35, .5 ), 505 => array( .9, .4 ), 506 => array( .5, .5 ), 507 => array( .5, .8 ) );
	foreach ( $GLOBALS['site']['posts'] as $id => $post ) {
		if ( ! empty( $post['picture'] ) ) {
			$GLOBALS['site']['posts'][ $id ]['meta'] = array( '_lunara_focal_x' => (string) ( 100 * $points[ $post['picture'] ][0] ), '_lunara_focal_y' => (string) ( 100 * $points[ $post['picture'] ][1] ) ) + ( $post['meta'] ?? array() );
		}
	}
	list( $state, $looks )            = ask( 'build' );
	$GLOBALS['site']['options']       = array( 'lunara_journal_stories' => $state );
	$GLOBALS['site']['archive']       = array( 'section_visibility' => array( 'hero' => false ) ); // As on the live site.
	$GLOBALS['site']['posts'][201]    = array( 'text' => str_repeat( $paragraph, 5 ) ) + $GLOBALS['site']['posts'][201];
	$blank                            = '<div class="around">' . str_repeat( $paragraph, 5 ) . '</div>';
	$pages                            = array(
		'/'                        => array( 'home page', '<div id="primary" class="site-main lunara-front-page"><section class="lunara-home-section around">' . str_repeat( $paragraph, 5 ) . '</section>' . ask( 'home' ) . '<section class="lunara-home-section around">' . str_repeat( $paragraph, 5 ) . '</section></div>' ),
		'/journal/'                => array( 'archive post-type-archive post-type-archive-journal', ask( 'archive' ) ),
		'/journal/?story=ada-coal' => array( 'archive post-type-archive post-type-archive-journal', ask( 'archive', 'ada-coal' ) ),
		'/a-home/'                 => array( 'home page', '<div id="primary" class="site-main lunara-front-page"><div class="lunara-canvas-block" data-lunara-canvas-surface="ivory" data-lunara-canvas-padding="spacious" style="--lunara-canvas-bg:#f3ede2;--lunara-canvas-heading:#111827;--lunara-canvas-body:#1f2937;--lunara-canvas-accent:#7c6122">' . ask( 'home' ) . '</div></div>' ),
		'/a-page/'                 => array( 'wp-singular page', '<div id="primary" class="entry-content">' . $blank . ask( 'block', array( 'story' => 'ada-coal' ) ) . $blank . '</div>' ),
		'/reviews/amber-harbor/'   => array( 'wp-singular single single-review', '<div id="primary"><h1>The Amber Harbor</h1>' . $blank . '</div>' ),
	);
	foreach ( array( 120, 121, 122, 124, 126, 131, 140, 142, 145 ) as $id ) {
		$pages[ "/journal/article-{$id}/" ] = array( 'wp-singular single single-journal', ask_with( array( 'page' => $id, 'credit' => 145 === $id ), 'article' ) );
	}
	$tones = array_map( static fn( $tone ) => ask_with( array( 'mods' => array( 'lunara_home_surface_journal_headlines' => $tone ) ), 'tone' ), array( 'dark' => 'dark', 'ivory' => 'ivory' ) );
	$named = array();
	foreach ( $GLOBALS['site']['uploads'] as $id => $upload ) {
		$named[ $upload[0] ] = array( $upload[1], $upload[2], $points[ $id ][0], $points[ $id ][1] );
	}
	echo json_encode( array( 'pages' => $pages, 'pictures' => $named + array( 'ada.jpg' => array( 800, 1200, .5, .36 ), 'harbor-still.jpg' => array( 1920, 1080, .5, .3 ), 'sonny-inside.jpg' => array( 1600, 900, .5, .3 ) ), 'looks' => array( '/wp-content/uploads/lunara-journal/' . $state['list'], $looks ), 'tones' => $tones ) );
	exit;
}

/* ---------------------------------------------------------------- Checks ---- */

$checks = 0;
function same( $actual, $expected, string $message ): void {
	if ( $actual !== $expected ) {
		throw new RuntimeException( $message . "\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) );
	}
	++$GLOBALS['checks'];
}
function yes( bool $value, string $message ): void { same( $value, true, $message ); }

/** Text or attributes for an XPath. */
function find( string $html, string $path ): array {
	$document = new DOMDocument();
	@$document->loadHTML( '<?xml encoding="utf-8"?><body>' . $html ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- HTML5 tags are unknown to libxml.
	$found = array();
	foreach ( ( new DOMXPath( $document ) )->query( $path ) as $node ) {
		$found[] = trim( (string) preg_replace( '/\s+/', ' ', $node->nodeValue ) );
	}
	return $found;
}
/** @return string A class that an element has, for find(). */
function has( string $class ): string { return "contains(concat(' ', @class, ' '), ' {$class} ')"; }

$at = static fn( string $class ) => '//*[' . has( $class ) . ']';

// 1. What a headline says.
$line = static fn( $id, $part, $changes = array() ) => ask_with( $changes, 'headline', $id )[ $part ];
$text = static fn( $meta, $excerpt, $body ) => $line( 124, 'deck', array( 'posts' => array( 124 => array( 'text' => $body, 'excerpt' => $excerpt, 'meta' => array( 'journal_deck' => $meta ) ) ) ) );
same( array( $line( 120, 'title' ), $line( 121, 'title' ) ), array( 'Ada Coal Builds a “Harbor” in a Studio', 'Coal’s Next Film Has a Name' ), 'Its marks are those of a book' );
same( array( $line( 120, 'date' ), $line( 126, 'date' ) ), array( 'December 20', 'November 5, 2025' ), 'Its date has the year only when that is another year' );
same( $line( 120, 'date', array( 'today' => '2027-01-02' ) ), 'December 20, 2026', 'After New Year the articles of December have their year' );
same( array( $line( 122, 'notes' ), $line( 124, 'notes' ), $line( 201, 'notes' ) ), array( array( 'Trailer' ), array(), array( 'Review' ) ), 'It says what waits behind it: a trailer, or a review' );
same( find( $line( 201, 'stars' ), '//span/@aria-label' ), array( '4.5 out of 5 stars' ), 'A review has its stars' );
same( $line( 203, 'stars' ), '', 'A review without stars has none' );
same( $line( 120, 'deck' ), 'She had 3 tanks, “no sea” and a plan. Nobody gets wet.', 'Below it stand the lines that the article has under its title' );
same( $line( 122, 'deck' ), 'Two minutes, and no sea.', 'Without them, its excerpt' );
same( $line( 121, 'deck' ), 'Ada Coal has a new film. It is a film about J. R. Holm and the sea. It has no date.', 'Without both, the start of its text' );
same( $line( 124, 'deck' ), 'The cinemas were empty.', 'Words that a program cut end with their last whole sentence' );
$long = str_repeat( 'The film holds its quiet rooms for a long time. ', 6 );
same( $text( $long, '', '' ), trim( str_repeat( 'The film holds its quiet rooms for a long time. ', 4 ) ), 'Lines that are too long for the place end with a whole sentence' );
same( $text( 'A line that a program cut in its first sentence...', 'Mr. Vale met Dr. J. Holm at No. 5 St. James. “Good.” (Really.) 3 films…', '' ), 'Mr. Vale met Dr. J. Holm at No. 5 St. James. “Good.” (Really.)', 'A short form of a word does not end a sentence. Lines without one whole sentence make place for the next ones' );
same( $text( '', '', '<p>It rained. Mr. ' . str_repeat( 'Vale and Mr. ', 40 ) . 'Holm stood there.</p>' ), 'It rained.', 'So the lines never stop at one' );
same( $text( '', '', '<p>https://example.test/video</p><p>[lunara_trailer]</p><h2>Not this</h2><p>But <em>this</em>.</p>' ), 'But this.', 'An address, a short code and a heading are not its text' );
same( $text( '', '', "First line.\n\nSecond line." ), 'First line. Second line.', 'A text without tags has its paragraphs too' );
same( $text( '', '', '' ), '', 'An article without a word says nothing' );

// 2. The picture that an editor gave it.
$art    = static fn( $id, $changes = array() ) => array_intersect_key( $line( $id, 'art', $changes ), array_flip( array( 'src', 'x', 'y', 'zoom', 'whole' ) ) );
$fields = static fn( $meta ) => array( 'posts' => array( 120 => array( 'meta' => $meta ) ) );
$wide   = array( 'src' => 'https://example.test/wp-content/uploads/tank-wide.jpg', 'x' => .5, 'y' => .3, 'whole' => false, 'zoom' => 1 );
same( $art( 120 ), $wide, 'It comes in its full size' );
same( $art( 120, $fields( array( '_lunara_focal_x' => '50', '_lunara_focal_y' => '30' ) ) ), $wide, 'The middle that each save stores is not a choice' );
same( $art( 120, $fields( array( '_lunara_focal_x' => '20', '_lunara_focal_y' => '70', '_lunara_image_zoom' => '150' ) ) ), array( 'src' => $wide['src'], 'x' => .2, 'y' => .7, 'whole' => false, 'zoom' => 1.5 ), 'The point and the size that an editor chose count' );
$crop = array( 'src' => 'https://example.test/wp-content/uploads/tank-crop.jpg', 'x' => .5, 'y' => .3, 'whole' => false );
same( $art( 120, $fields( array( '_lunara_image_framing_slots' => array( 'journal_hero' => array( 'crop_url' => $crop['src'], 'crop_width' => 1600, 'crop_height' => 900 ) ) ) ) ), $crop, 'A part that an editor cut out is the picture' );
yes( $art( 120, $fields( array( '_lunara_image_fit' => 'contain' ) ) )['whole'], 'A picture that must not be cut stays whole' );

// 3. A picture for an article that has none.
list( $state, $looks, $files ) = ask( 'build' );
same(
	$state['pictures'],
	array(
		121 => array( 'https://example.test/wp-content/uploads/ada.jpg', 800, 1200, 'Ada Coal', 'face' ),
		122 => array( 'https://image.tmdb.org/t/p/w1280/harbor-still.jpg', 1920, 1080, 'The Amber Harbor', 'film' ),
		131 => array( 'https://example.test/wp-content/uploads/sonny-inside.jpg', 1600, 900, '', 'text' ),
	),
	'A headline that names a person has the portrait, one that names a film has its still, and a large picture in the text goes before both. A small portrait, a company and a first name bring nothing, and a picture of an editor stays'
);
same( array( $files, array_keys( $looks ) ), array( array( $state['list'] ), array( 120, 121, 122, 123, 124, 125, 130, 131, 126, 201, 203 ) ), 'One file has the picture of each article and of each review in a story, and nothing of a draft or of an article with a password' );
yes( ! array_diff_key( $state, array_flip( array( 'format', 'stories', 'of', 'pictures', 'list' ) ) ), 'Only numbers and pictures are stored, so a new headline shows at once' );
$known = array( 'options' => array( 'lunara_journal_stories' => $state ) );
$last  = array( 'again' => true, 'posts' => array( 124 => array( 'excerpt' => 'Everybody came.' ) ) ) + $known;
touch( "{$folder}/lunara-journal/headlines-000000000000.json", time() - 8 * DAY_IN_SECONDS );
$files = ask_with( $last, 'build' )[2];
same( array( count( $files ), in_array( $state['list'], $files, true ) ), array( 2, true ), 'After a change the file of before stays for the pages in a cache, and one of last week goes' );

/** Put a new article on the site, whose text has the whole names, for one question: what the stories are, and what its picture shows. */
$new = static function ( string $title, array $people, array $more = array() ): array {
	$kept                         = $GLOBALS['site'];
	$GLOBALS['site']['posts']     = array_replace( $kept['posts'], array( 150 => article( '2026-12-22', $title, '<p>With ' . implode( ' and ', array_keys( $people ) ) . '.</p>' ) ), $more['posts'] ?? array() );
	$GLOBALS['site']['sizes']    += array( 'cora.jpg' => array( 900, 1300 ) );
	$GLOBALS['site']['names']     = names(
		array_map( static fn( $number ) => array( $more['made'] ?? array(), array_keys( array_filter( $GLOBALS['site']['posts'], static fn( $post ) => 'journal' === ( $post['type'] ?? 'journal' ) ) ), $number ), $people ),
		( $more['films'] ?? array() ) + array( 'tt1000001' => array( array( 201 ), array( 122, 150 ), '' ) ),
		$kept['names']['faces'] + array( 'nm3' => 'https://example.test/wp-content/uploads/cora.jpg' )
	);
	$state                        = ask( 'build' )[0];
	$GLOBALS['site']              = $kept;
	return array( $state['pictures'][150][3] ?? '', array_map( static fn( $story ) => array_merge( $story[1], $story[2] ), $state['stories'] ), $state['of'][150] ?? '', array_column( $state['stories'], 3, 0 ) );
};
$both = array( 'Ada Coal' => 'nm1', 'Cora Lind' => 'nm3' );
same(
	array_map( static fn( $title ) => $new( $title, $both )[0], array( 'Lind and Coal Make a Film', 'A Studio and Coal Make a Film', 'What a Year: If Coal Says No, Lind Goes', 'The Studio Wants Ada Coal', 'Vera Holm Doesn’t Owe Coal a Thing', 'Ada Coal Shows Amber Harbor', 'Nobody Is Here' ) ),
	array( 'Cora Lind', 'Ada Coal', 'Ada Coal', 'Ada Coal', '', 'The Amber Harbor', '' ),
	'The person whom a headline names first is on the picture. A last name alone in its middle brings nobody, because the article is about somebody else. And a still of the film goes before a portrait'
);
foreach ( array( 'Animation', 'Company', 'Entertainment', 'Pictures', 'Studio', 'Studios' ) as $word ) {
	same( $new( "Coal {$word} Opens", $both )[0], '', "{$word}: a company is not the person with that name" );
}
yes( in_array( 150, $new( 'The Studio Pays Coal', $both )[1]['ada-coal'], true ), 'A last name in the middle still counts for the story' );
list( $shown, $stories ) = $new( 'Jonas Coal Is Not Finished', array( 'Ada Coal' => 'nm1', 'Jonas Coal' => '' ) );
same( array( $shown, in_array( 150, $stories['ada-coal'], true ) ), array( '', false ), 'Somebody else with the same last name has another story and no portrait of hers' );

// The part whose picture stands for a story.
same( array( $state['stories']['ada-coal'][3], $state['stories']['sonny'][3] ), array( 120, 131 ), 'It is the newest one with a picture' );
/** The same for 3 new headlines without a picture of an editor: the newest (150), and the ones of articles 120 and 121. */
$stands = static function ( array $titles, array $people, array $more = array() ) use ( $new ): array {
	$text  = '<p>Ada Coal, Cora Lind and Vera Holm.</p>';
	$posts = array( 120 => article( '2026-12-20', $titles[1], $text ), 121 => article( '2026-12-10', $titles[2], $text ) );
	return $new( $titles[0], $people, array( 'posts' => ( $more['posts'] ?? array() ) + $posts ) + $more )[3];
};
$three = array( 'Lind and Coal Make a Film', 'Ada Coal Builds a Harbor', 'Cora Lind Buys a Boat' );
$bare  = array( 'Ada Coal' => 'nm9' ) + $both; // Without a portrait of her.
same( $stands( $three, $both )['Ada Coal'], 120, 'A person never has the portrait of somebody else, whom a newer headline names first' );
same( $stands( $three, $both )['Cora Lind'], 150, 'For that person it is the right one' );
same( $stands( $three, $both, array( 'posts' => array( 150 => article( '2026-12-22', $three[0], '<p>Ada Coal and Cora Lind.</p><p><img src="https://example.test/wp-content/uploads/sonny-inside.jpg"></p>' ) ) ) )['Ada Coal'], 150, 'A picture in the text of an article is a choice, so it stands for everybody in the headline' );
same( $stands( array( 'The Studio Pays Coal', $three[1], $three[2] ), $both )['Ada Coal'], 120, 'A part with a picture goes before a newer one without' );
same( $stands( array( $three[0], $three[1], 'Ada Coal Buys a Boat' ), $bare )['Ada Coal'], 120, 'Without any picture the words of the newest part are there' );
$posts = $GLOBALS['site']['posts'];
same( $stands( $three, $bare, array( 'made' => array( 201 ), 'posts' => array( 122 => array( 'status' => 'draft' ) + $posts[122], 201 => array( 'picture' => 501 ) + $posts[201] ) ) )['Ada Coal'], 201, 'A review has a picture too' );
same( $stands( array( $three[0], 'Holm Calls Ada Coal', $three[2] ), $both + array( 'Vera Holm' => 'nm3' ) )['Ada Coal'], 0, 'When each part shows somebody else, no part stands for the story' );
$three[0] = 'Ada Coal Shows Amber Harbor';
same( array( $stands( $three, $both )['Ada Coal'], $stands( $three, $both, array( 'made' => array( 201 ) ) )['Ada Coal'] ), array( 120, 150 ), 'A still of a film stands for a person who made that film' );
$three[0] = 'Lind Joins Amber Harbor';
same( $stands( $three, $both, array( 'films' => array( 'tt1000001' => array( array(), array( 122, 150 ), 'The Amber Harbor' ) ) ) )['The Amber Harbor'], 150, 'A film has no face, so the portrait of somebody in its news stands for it' );

// A picture that somebody chose for an older article (inc/journal-pictures.php).
$chosen = require dirname( __DIR__ ) . '/inc/journal-pictures.php';
$listed = array_map( static fn( $id ) => article( '2026-05-20', "Older News {$id}", '<p>It rained.</p>' ), array_combine( array_keys( $chosen ), array_keys( $chosen ) ) );
$frames = array_intersect_key( ask_with( array( 'posts' => $listed ), 'build' )[1], $chosen );
$shapes = array( 'film' => array( 'is-wide', 'is-tall' ), 'other' => array( 'is-wide', 'is-tall' ), 'face' => array( 'is-face' ) );
$source = static fn( $one ) => '/' === $one[0][0] ? '/t/p/original' . $one[0] : (string) parse_url( $one[0], PHP_URL_PATH ); // A picture of TMDB, or a file of the site.
$wrong  = array_filter( $chosen, static fn( $one, $id ) => ! in_array( str_replace( 'lunara-headlines-picture ', '', find( $frames[ $id ], '//figure/@class' )[0] ), $shapes[ $one[4] ], true ) || false === strpos( $frames[ $id ], $source( $one ) ) || array_filter( $one[5], static fn( $part ) => $part < 0 || $part > 1 ) || '' === $one[3], ARRAY_FILTER_USE_BOTH );
same( array( $wrong, count( array_unique( array_column( $chosen, 0 ) ) ) ), array( array(), count( $chosen ) ), 'Every one of them fills the screen or is a portrait, has a name, and stands on one article only' );
$first = static fn( string $kind ): int => (int) array_key_first( array_filter( $chosen, static fn( $one ) => $kind === $one[4] ) );
list( $film, $other, $face ) = array_map( $first, array( 'film', 'other', 'face' ) );
$older = array( 'posts' => array( $film => article( '2026-05-20', 'Ada Coal Shows Amber Harbor', '<p>Ada Coal and Amber Harbor.</p>' ), $face => article( '2026-05-19', 'A Portrait', '<p>It rained.</p>' ) ) );
$older['options'] = array( 'lunara_journal_stories' => ask_with( $older, 'build' )[0] );
same( array_intersect_key( $older['options']['lunara_journal_stories']['pictures'], array( $film => 0 ) ), array( $film => $chosen[ $film ] ), 'It goes before the still of the film that the headline names' );
same( ask_with( array( 'posts' => array( $film => array( 'picture' => 501 ) + $older['posts'][ $film ] ) ), 'build' )[0]['pictures'][ $film ] ?? null, null, 'The picture that an editor gave the article goes before it' );
same( array_values( array_intersect_key( ask_with( $older, 'headline', $film )['art'], array_flip( array( 'x', 'y' ) ) ) ), $chosen[ $film ][5], 'It stands around the point that somebody chose' );
same( find( ask_with( array( 'page' => $film ) + $older, 'article' ), '(//img)[1]/@alt' ), array( $chosen[ $film ][3] ), 'The page of the article says what it shows' );

// An upload that shows another film or person: the chosen picture stands in its place.
$left  = ask_with( array(), 'left' );
$other_than = static function ( array $given, callable $right ): array {
	$posts  = array_map( static fn( $upload ) => article( '2026-05-20', 'Older News', '<p>It rained.</p>', array( 'picture' => $upload ) ), $given );
	$frames = ask_with( array( 'posts' => $posts, 'uploads' => array_fill_keys( $given, array( 'given.jpg', 1600, 900 ) ) ), 'build' )[1];
	return array_filter( $given, static fn( $upload, $id ) => false === strpos( $frames[ $id ], $right( $id ) ), ARRAY_FILTER_USE_BOTH );
};
same( $other_than( $left, static fn( $id ) => $source( $chosen[ $id ] ) ), array(), 'Nobody sees such an upload, and each of these articles has a chosen picture' );
same( $other_than( array_map( static fn() => 508, $left ) + array( 120 => current( $left ) ), static fn() => 'given.jpg' ), array(), 'A new upload of an editor is there again, and the same file is right on another article' );
$first_left = array_key_first( $left );
$page       = ask_with( array( 'page' => $first_left, 'posts' => array( $first_left => article( '2026-05-20', 'Older News', '<p>It rained.</p>', array( 'picture' => $left[ $first_left ] ) ) ), 'uploads' => array( $left[ $first_left ] => array( 'given.jpg', 1600, 900 ) ) ), 'article' );
same( array( find( $page, '(//img)[1]/@alt' ), strpos( $page, 'given.jpg' ) ), array( array( $chosen[ $first_left ][3] ), false ), 'The page of the article opens with the chosen picture too' );
$talks = static fn( int $id, string $who = 'Ada Coal' ) => array( 'posts' => array( $id => article( '2026-12-23', "{$who} Talks to Ada Coal", "<p>{$who} and Ada Coal.</p>" ) ) );
$three = array( 'Lind and Coal Make a Film', 'Ada Coal Builds a Harbor', 'Cora Lind Buys a Boat' );
same( array( $stands( $three, $both, $talks( $film ) )['Ada Coal'], $stands( $three, $both, $talks( $other ) )['Ada Coal'] ), array( $film, 120 ), 'A still of her film stands for a person, and one of a film that is not hers does not' );
$who   = $chosen[ $face ][3];
$stood = $stands( array( $three[0], $three[1], "{$who} Buys a Boat" ), array( $who => 'nm8' ) + $both, $talks( $face, $who ) );
same( array( $stood[ $who ], $stood['Ada Coal'] ), array( $face, 120 ), 'A portrait stands for the person on it, and for nobody else' );

// The rows and the door of Home, and each older card.
same( ask_with( $known, 'card', 120, 121, 122, 124 ), array( 'https://example.test/wp-content/uploads/tank-wide.jpg', '', 'https://image.tmdb.org/t/p/original/harbor-still.jpg', '' ), 'A wide card shows the upload of an article, else its film still, and never a portrait' );

// 4. How a picture stands beside the words.
$shape = static fn( $id, $changes = array() ) => find( ask_with( $changes + $known, 'headlines', array(), 9 ), '(//*[' . has( 'lunara-headlines-picture' ) . '])[' . ( 1 + array_search( $id, array( 120, 121, 122, 123, 124, 125, 130, 131, 126 ), true ) ) . ']/@class' )[0];
same( $shape( 120 ), 'lunara-headlines-picture is-wide is-on is-near', 'A large wide picture fills the screen. The first one is there when the page opens' );
same( array_map( $shape, array( 126, 121, 123 ) ), array( 'lunara-headlines-picture is-tall', 'lunara-headlines-picture is-face', 'lunara-headlines-picture is-words' ), 'An upright one is as high as the screen, a portrait of a list stands alone, and without a picture the words are there' );
yes( false !== strpos( find( ask_with( $known, 'headlines', array(), 2 ), '(//img)[2]/@style' )[0], '--y:0.36' ), 'In a portrait the eyes stay in view' );
same( $shape( 126, array( 'posts' => array( 126 => array( 'picture' => 503 ) ) ) ), 'lunara-headlines-picture is-print', 'A small one keeps its size' );
same( $shape( 120, $fields( array( '_lunara_image_fit' => 'contain' ) ) ), 'lunara-headlines-picture is-print is-on is-near', 'One that must stay whole is not cut' );
same( $shape( 126, array( 'posts' => array( 126 => array( 'meta' => array( '_lunara_image_fit' => 'contain' ) ) ) ) ), 'lunara-headlines-picture is-print', 'And no upright one either' );

// 5. A list of headlines.
$page   = ask_with( $known, 'headlines', array( 'first' => true, 'class' => 'is-page', 'slot' => 'grid' ), 9 );
$images = $at( 'lunara-headlines-screen' ) . '/*[' . has( 'lunara-headlines-picture' ) . ']';
$words  = $at( 'lunara-headlines-words' );
same( find( $page, $words ), array( 'Ada Coal Builds a “Harbor” in a Studio', 'Coal’s Next Film Has a Name', 'The Trailer for Amber Harbor Is Here', 'Björn Ek Says No to a Sequel', 'A Quiet Week', 'Coal Pictures Opens an Office', 'Sonny Vale Buys a Cinema', 'Sonny Finds a Home', 'Old News From a Festival' ), 'Every headline is complete, and the newest is first' );
same( array( count( find( $page, $images ) ), count( find( $page, '//ol/li[a]' ) ) ), array( 9, 9 ), 'Each has one link and one picture' );
same( find( $page, '//li[' . has( 'is-on' ) . ']//h2' ), array( 'Ada Coal Builds a “Harbor” in a Studio' ), 'It opens on the first' );
same( array( find( $page, '//img/@loading' ), find( $page, '//img/@fetchpriority' ), find( $page, '//img/@decoding' ) ), array( array( 'eager', 'lazy', 'lazy', 'lazy', 'lazy' ), array( 'high' ), array( 'sync', 'async', 'async', 'async', 'async' ) ), 'Only the first picture of a page comes at once, together with its words' );
same( array_unique( find( $page, '//img/@alt' ) ), array( '' ), 'A picture says nothing more than the headline beside it' );
same( array( find( $page, '(' . $images . ')[4]' ), count( find( $page, '(//li)[4]' . $at( 'lunara-headlines-deck' ) ) ) ), array( array( 'Björn Ek said no. He said it 2 times.' ), 0 ), 'Without a picture its first sentences stand in that place, and only there' );
same( find( $page, '//section/@aria-label' ), array( 'Newest articles' ), 'A list without a heading has a name' );
$named = ask_with( $known, 'headlines', array( 'groups' => array( array( 'title' => '', 'posts' => array() ) ) ) );
same( $named, '', 'A list without an article is not there' );
same( find( ask_with( $known, 'headlines', array(), 2 ), '//img/@loading' ), array( 'lazy', 'lazy' ), 'Further down on a page no picture comes at once' );

// 6. The stories.
same(
	array( $state['stories'], $state['of'] ),
	array(
		array(
			'ada-coal' => array( 'Ada Coal', array( 120, 121, 122 ), array( 201 ), 120 ),
			'sonny'    => array( 'Sonny', array( 131 ), array( 203 ), 131 ),
		),
		array( 120 => 'ada-coal', 121 => 'ada-coal', 122 => 'ada-coal', 131 => 'sonny' ),
	),
	'A story has the articles whose headline names the person, the articles about the film, and its review. Not in it: a company with that name, a review of an older film, somebody whose first name is a film. One article alone is no story, and no story is there twice'
);
$found = static function ( array $people, array $films, array $posts = array() ): array {
	$kept                     = $GLOBALS['site'];
	$GLOBALS['site']['posts'] = array_replace_recursive( $kept['posts'], $posts );
	$GLOBALS['site']['names'] = names( $people, $films, array() );
	$stories                  = ask( 'stories' )['stories'];
	$GLOBALS['site']          = $kept;
	return array_map( static fn( $story ) => array_merge( $story[1], $story[2] ), $stories );
};
$harbor = array( 'tt1000001' => array( array( 201 ), array( 122 ), '' ) );
same( $found( array( 'Ada Coal' => array( array( 201 ), array( 120 ), 'nm1' ) ), $harbor ), array( 'ada-coal' => array( 120, 122, 201 ) ), 'A last name alone counts only when the article has the whole name' );
same( $found( array(), $harbor ), array( 'the-amber-harbor' => array( 122, 201 ) ), 'A film has its own story when nobody knows who made it' );
$sonny = static fn( $body ) => $found( array(), array( 'tt1000003' => array( array( 203 ), array(), '' ) ), array( 131 => array( 'text' => $body ) ) );
same( array( $sonny( '<p>Sonny opens in May. Sonny has no star.</p>' ), $sonny( '<p>Sonny opens in May. Sonny is what a sonny is.</p>' ), $sonny( '<p>Sonny Vale is there. Sonny Vale is not.</p>' ) ), array( array( 'sonny' => array( 131, 203 ) ), array(), array() ), 'A title of one word counts when the text has it alone and never without its capital' );

$no = array( 123 => array( 'title' => 'A Quiet Week for No' ), 124 => array( 'title' => 'No Quiet Week' ), 130 => array( 'title' => 'No Sale' ) );
same( $found( array(), array( 'tt1000009' => array( array(), array( 123, 124, 130 ), 'No' ), 'tt1000004' => array( array(), array( 123, 124 ), 'Quiet Week' ) ), $no ), array( 'quiet-week' => array( 123, 124 ) ), 'A title of 2 letters stands in too many headlines' );
same( $found( array(), array( 'tt1000001' => array( array( 201, 202 ), array( 126 ), '' ) ), array( 122 => array( 'title' => 'A Trailer' ), 126 => array( 'title' => 'Amber Harbor Begins' ) ) ), array( 'the-amber-harbor' => array( 126, 201 ) ), 'A film that came out after its first article is in it, an older one is not' );
$train = static fn( $body ) => $new( 'Night Train Leaves', array(), array(
	'posts' => array( 151 => article( '2026-12-21', 'The Crew of Night Train', "<p>{$body}</p>" ), 204 => array( 'film' => 'Big City: Night Train and Snow', 'title' => 'Big City: Night Train and Snow', 'slug' => 'big-city', 'date' => '2026-12-23 10:00:00', 'meta' => array( '_lunara_imdb_title_id' => 'tt1000006' ) ) + $GLOBALS['site']['posts'][203] ),
	'films' => array( 'tt1000005' => array( array(), array( 150, 151 ), 'Night Train' ) ),
) )[1]['night-train'];
same( array( $train( 'It is on the way to Night Train and Snow.' ), $train( 'It snows.' ) ), array( array( 150, 151, 204 ), array( 150, 151 ) ), 'A review with a longer title belongs to it when an article has that title' );
$twice = article( '2026-12-21', 'Ada Coal Says It Again', '<p>Ada Coal.</p>' );
same( $new( 'Ada Coal Says It Again', array( 'Ada Coal' => 'nm1' ), array( 'posts' => array( 151 => $twice, 121 => $twice ) ) )[1]['ada-coal'], array( 150, 120 ), 'The same headline comes once, the newest' );
same( array_keys( $new( 'Lind and Coal Meet', $both, array( 'posts' => array( 120 => article( '2026-12-20', 'Lind and Coal Again', '' ), 121 => article( '2026-12-10', 'A Name', '' ), 122 => article( '2026-11-30', 'A Week', '' ), 125 => article( '2026-08-20', 'A Day', '' ) ) ) )[1] ), array( 'cora-lind' ), 'The same articles are one story, with the name that the newest headline has first' );
$pair = static fn( $people ) => $new( 'Lind and Coal Meet', $people, array( 'posts' => array( 120 => article( '2026-12-20', 'Coal Alone', '' ), 121 => article( '2026-12-10', 'Lind Alone', '' ), 122 => article( '2026-11-30', 'A Week', '' ), 125 => article( '2026-08-20', 'A Day', '' ) ) ) )[2];
same( array( $pair( array( 'Ada Coal' => '', 'Cora Lind' => 'nm3' ) ), $pair( array( 'Ada Coal' => 'nm1', 'Cora Lind' => '' ) ) ), array( 'cora-lind', 'ada-coal' ), 'After an article about 2 people comes the story of the one who has a portrait' );
same( $new( 'Ada Coal Sails Into Amber Harbor', array( 'Ada Coal' => 'nm1' ), array( 'posts' => array( 202 => array( 'type' => 'page' ) ) ) )[2], 'the-amber-harbor', 'After one about a film and its director comes the story of the film' );

// 7. The parts of a story on a page.
$parts = static fn( $changes, ...$with ) => array_column( ask_with( $changes + $known, 'parts', ...$with ), 'ID' );
same( $parts( array(), 'ada-coal' ), array( 122, 121, 201, 120 ), 'They stand in the order of time' );
same( $parts( array( 'posts' => array( 121 => array( 'status' => 'draft' ), 201 => array( 'password' => 'x' ) ) ), 'ada-coal' ), array( 122, 120 ), 'A part that went offline is not there, also before the next build' );
same( $parts( array( 'posts' => array( 131 => array( 'status' => 'draft' ) ) ), 'sonny' ), array(), 'A story with one part left is not there' );
$many = array();
for ( $n = 0; $n < 12; $n++ ) {
	$many[ 300 + $n ] = article( sprintf( '2026-05-%02d', 28 - $n ), "Part {$n}", '' );
}
$saga = array_replace_recursive( $known, array( 'posts' => $many, 'options' => array( 'lunara_journal_stories' => array( 'stories' => array( 'saga' => array( 'Saga', array_keys( $many ), array(), 300 ) ) ) ) ) );
same( array_column( ask_with( $saga, 'parts', 'saga' ), 'ID' ), array( 307, 306, 305, 304, 303, 302, 301, 300 ), 'A long story has its 8 newest parts' );
same( array_column( ask_with( $saga, 'parts', 'saga', 311 ), 'ID' ), array( 311, 306, 305, 304, 303, 302, 301, 300 ), 'The article that is open is always one of them' );

// 8. Every headline.
$index = ask_with( $known, 'index' );
same( find( $index, '//details/summary' ), array( 'December2', 'November1', 'October1', 'September1', 'August1', 'July2', 'November 20251' ), 'They stand by month, with the year when that is another one' );
same( array( find( $index, '(//h2)[2]' ), count( find( $index, '//details//li/a[@href]' ) ), count( find( $index, '//details[@open]' ) ) ), array( array( 'All 9 headlines' ), 9, 7 ), 'All are there, and the newest 20 are open' );
same( array( find( $index, '(//h2)[1]' ), find( $index, '//ul/li/a' ), find( $index, '//ul/li/a/@href' ), find( $index, '//ul/li/a/@data-look' ) ), array( array( 'Follow a story' ), array( 'Ada Coal 4' ), array( 'https://example.test/journal/?story=ada-coal' ), array( '120' ) ), 'A story with 3 parts or more has its name there, with an address and a picture' );
same( array( find( $index, '//section/@data-looks' ), find( $index, '//form/@action' ), find( $index, '//form//input/@name' ), find( $index, '//form//input[@type="hidden"]/@value' ) ), array( array( 'https://example.test/wp-content/uploads/lunara-journal/' . $state['list'] ), array( 'https://example.test/search/' ), array( 'q' ), array() ), 'It knows its pictures, and its search is the one of the site for a reader without the script' );
same( find( ask_with( $known, 'index', 'ada-coal' ), '//h2' ), array( 'All 9 headlines' ), 'The page of a story does not offer that story' );
same( find( ask_with( array_replace_recursive( $known, array( 'options' => array( 'lunara_journal_stories' => array( 'stories' => array( 1917 => array( '1917', array( 120, 121, 122 ), array(), 120 ) ) ) ) ) ), 'index', '1917' ), '//ul/li/a/text()' ), array( 'Ada Coal' ), 'Also when its name is a number' );
same( find( ask_with( array_replace_recursive( $known, array( 'options' => array( 'lunara_journal_stories' => array( 'format' => 0 ) ) ) ), 'index' ), '//h2' ), array( 'All 9 headlines' ), 'Before the first build, and with the stories of an older form, the headlines stand alone' );
$long = $known;
for ( $n = 0; $n < 20; $n++ ) {
	$long['posts'][ 400 + $n ] = article( sprintf( '2026-%02d-10', 1 + $n % 6 ), "More {$n}", '' );

	$long['options']['lunara_journal_stories']['stories'][ "name-{$n}" ] = array( "Name {$n}", array( 120, 121, 122 ), array(), 120 );
}
$index = ask_with( $long, 'index' );
same( array( count( find( $index, '//ul[1][not(ancestor::details)]/li' ) ), count( find( $index, '//details[summary="Older stories"]//li' ) ) ), array( 12, 9 ), 'After 12 names the older ones wait for a tap' );
same( find( $index, '//details[' . has( 'lunara-index-month' ) . '][not(@open)]/summary/h3' ), array( 'February', 'January', 'November 2025' ), 'A month after the first 20 headlines waits for a tap' );

// 9. The page of the Journal.
$page = ask_with( $known, 'archive' );
same( array( count( find( $page, '//h1' ) ), find( $page, '//section/@class' ) ), array( 1, array( 'lunara-headlines is-page lunara-journal-list', 'lunara-headlines is-index is-page' ) ), 'It has one title, the newest headlines, and every headline' );
same( find( ask_with( $known + array( 'archive' => array( 'section_visibility' => array( 'hero' => false ) ) ), 'archive' ), '//h1/@class' ), array( 'screen-reader-text' ), 'When Site Studio hides the title, a screen reader still has it' );
$story = ask_with( $known, 'archive', 'ada-coal' );
same( array( find( $story, '//h1' ), find( $story, $at( 'lunara-headlines-note' ) ), find( $story, '//ol[' . has( 'is-thread' ) . ']/li//time' ), find( $story, '(//li)[3]' . $at( 'lunara-headlines-facts' ) ) ), array( array( 'Ada Coal' ), array( 'From November 30 to December 20' ), array( 'November 30', 'December 10', 'December 12', 'December 20' ), array( 'December 12Review★★★★½' ) ), 'A story has its page: a name, its days, and its parts from the first to the last' );
same( ask_with( $known, 'archive', 'nobody' ), $page, 'An address with another word is the Journal page' );
yes( false !== strpos( ask_with( $known + array( 'gallery' => '<p>The gallery</p>' ), 'archive' ), '<p>The gallery</p>' ), 'The gallery of Site Studio stands on it' );
$says = static fn( $story, $changes = array() ) => array_slice( ask_with( $changes + $known, 'title', $story ), 0, 2 );
$none = array( 'Journal', 'https://example.test/journal/' );
same( array( $says( 'ada-coal' ), $says( '' ), $says( 'nobody' ), $says( array( 'x' ) ) ), array( array( 'Ada Coal – Journal', 'https://example.test/journal/?story=ada-coal' ), $none, $none, $none ), 'The browser shows the name of the story, and a search engine finds it at its own address' );
same( array( $says( 'ada-coal', array( 'sort' => 'date_asc' ) ), $says( 'ada-coal', array( 'paged' => 2 ) ), $says( 'ada-coal', array( 'page' => 120 ) ) ), array( $none, $none, $none ), 'Not on a page that shows another list' );
$gone = array( 'posts' => array( 131 => array( 'status' => 'trash' ) ) );
same( array( $says( 'sonny', $gone ), find( ask_with( $gone + $known, 'archive', 'sonny' ), '//h1' ) ), array( $none, find( $page, '//h1' ) ), 'A story with one part left is the Journal page, also before the next build' );
$sent  = static fn( $story, $changes = array() ) => ask_with( $changes + $known, 'title', $story )[2];
$brand = static fn( $story, $changes = array() ) => ask_with( $changes + $known, 'title', $story )[3];
$look  = static fn( $tags ) => array( $tags['og:image'], $tags['og:image:alt'] ?? '' );
$with  = static fn( $file, $alt, $way = 'resize' ) => array( 'og:image' => "https://{$file}?{$way}=1200%2C630&#038;quality=86&#038;ssl=1", 'og:image:width' => 1200, 'og:image:height' => 630, 'og:image:alt' => $alt, 'twitter:card' => 'summary_large_image', 'twitter:image' => "https://{$file}?{$way}=1200%2C630&#038;quality=86&#038;ssl=1", 'twitter:image:alt' => $alt );
$tank  = $with( 'example.test/wp-content/uploads/tank-wide.jpg', 'Ada Coal Builds a “Harbor” in a Studio' );
$still = $look( $with( 'i0.wp.com/image.tmdb.org/t/p/original/harbor-still.jpg', 'The Trailer for Amber Harbor Is Here' ) );
$plain = array( 'og:url' => $none[1], 'og:description' => 'The Journal', 'og:image' => 'logo.png' );
same( $sent( 'ada-coal' ), array( 'og:url' => 'https://example.test/journal/?story=ada-coal', 'og:description' => '4 parts, the newest on December 20: Ada Coal Builds a “Harbor” in a Studio' ) + $tank, 'A shared story leads to its address, says what is new in it, and has the wide picture of its newest part' );
same( array( $sent( '' ), $look( $sent( 'sonny' ) ) ), array( array_merge( $plain, $tank ), $look( $with( 'example.test/wp-content/uploads/sonny-inside.jpg', 'Sonny Finds a Home' ) ) ), 'The Journal page has the one of the newest article, and each story has its own' );
$from  = static fn( $picture, $pictures = null ) => array( 'posts' => array( 120 => array( 'picture' => $picture ) ), 'uploads' => array( 504 => array( 'small.jpg', 640, 360 ) ), 'options' => array( 'lunara_journal_stories' => array( 'pictures' => $pictures ?? $state['pictures'] ) + $state ) );
$whole = static fn( $file, $alt ) => $with( "example.test/wp-content/uploads/{$file}", $alt, 'lb' );
same( array( $look( $sent( '', $from( 502 ) ) ), $look( $sent( '', $from( 504 ) ) ) ), array( $still, $still ), 'An upright or a small one makes room for the wide one of the next article' );
same( $look( $sent( '', $from( 502, array( 122 => array( 1 => 0, 2 => 0 ) + $state['pictures'][122] ) ) ) ), $still, 'A still of a film without a known size is wide' );
same( $sent( '', $from( 502, array( 121 => $state['pictures'][121] ) ) ), array_merge( $plain, $whole( 'rain-tall.jpg', $tank['og:image:alt'] ) ), 'Without a wide one, the newest upright one stands whole on black' );
same( array( $sent( '', $from( 504, array() ) ), $sent( 'ada-coal', array( 'paged' => 2 ) ) ), array( $plain, $plain ), 'Without a picture, and on another list of the Journal, the one of the site stays' );
$stand = static fn( $id ) => array( 'options' => array( 'lunara_journal_stories' => array_replace_recursive( $state, array( 'stories' => array( 'ada-coal' => array( 3 => $id ) ) ) ) ) );
same( array( $look( $sent( 'ada-coal', $stand( 121 ) ) ), $sent( 'ada-coal', $stand( 0 ) )['og:image'] ), array( $look( $whole( 'ada.jpg', 'Coal’s Next Film Has a Name' ) ), 'logo.png' ), 'A story has the picture that stands for it, or none' );
same( array( find( ask_with( $stand( 121 ), 'index' ), '//ul/li/a/@data-look' ), find( ask_with( $stand( 0 ), 'index' ), '//ul/li/a/@data-look' ) ), array( array( '121' ), array() ), 'So has its name on the Journal page' );
$one   = static fn( $id ) => array( 'page' => $id );
same( array( $sent( '', $one( 122 ) ), $sent( '', $one( 121 ) ) ), array( array_merge( $plain, $with( 'i0.wp.com/image.tmdb.org/t/p/original/harbor-still.jpg', 'The Trailer for Amber Harbor Is Here' ) ), array_merge( $plain, $whole( 'ada.jpg', 'Coal’s Next Film Has a Name' ) ) ), 'An article without a picture of its own has the still or the portrait of its page' );
same( array( $sent( '', $one( 120 ) ), $sent( '', $one( 125 ) ) ), array( $plain, $plain ), 'One with its own has a rule of its own, and one that shows no picture sends none' );
same( $sent( '', $one( $face ) + $older ), array_merge( $plain, $with( 'i0.wp.com/image.tmdb.org/t/p/original' . $chosen[ $face ][0], 'A Portrait', 'lb' ) ), 'A portrait that is as high as the message stands whole in it' );
// Jetpack names the first picture of a text, 2 times and with its size, also when the file is gone.
$names = static fn( $src ) => array( 'jetpack' => array( 'og:image' => $src, 'og:image:secure_url' => $src . '?quality=80', 'og:image:width' => 1000, 'og:image:height' => 392, 'og:image:alt' => 'A still', 'twitter:card' => 'summary', 'twitter:image' => $src . '?w=1200', 'twitter:image:alt' => 'A still' ) );
$gone  = 'https://example.test/wp-content/uploads/gone.webp';
touch( "{$folder}/icon.png" );
$as    = static function ( $tags ) { ksort( $tags ); return $tags; };
same( array( $as( $sent( '', $one( 121 ) + $names( $gone ) ) ), $as( $sent( '', $one( 131 ) + $names( 'https://example.test/wp-content/uploads/sonny-inside.jpg' ) ) ) ), array( $as( $sent( '', $one( 121 ) ) ), $as( $sent( '', $one( 131 ) ) ) ), 'Beside the picture of the page there is no other one' );
same( array( $sent( '', $one( 125 ) + $names( $gone ) ), $sent( '', $one( 125 ) + $names( str_replace( '//', '//i0.wp.com/', $gone ) ) ) ), array_fill( 0, 2, array_diff_key( $plain, array( 'og:image' => 0 ) ) + array( 'twitter:card' => 'summary' ) ), 'A message does not ask for a picture whose file is gone' );
$stays = static fn( $changes, $src ) => $sent( '', $changes + $names( $src ) ) === array_diff_key( $plain, array( 'og:image' => 0 ) ) + $names( $src )['jetpack'];
same( array( $stays( $one( 125 ), 'https://example.test/wp-content/uploads/icon.png' ), $stays( $one( 125 ), 'https://other.test/wp-content/uploads/gone.webp' ), $stays( $one( 120 ), $gone ), $stays( array( 'paged' => 2 ), $gone ) ), array_fill( 0, 4, true ), 'A small one, one of another site, the own one of an article, and those of other pages stay' );
same( $sent( '', $one( 125 ) + array( 'jetpack' => array( 'og:image' => array( $gone, $gone ) ) ) )['og:image'], array( $gone, $gone ), 'So do 2 pictures of a gallery' );
same( array_map( $brand, array( 'ada-coal', '', '', '', '', '', '' ), array( array(), array(), $one( 120 ), $one( 121 ), $from( 504, array() ), array( 'paged' => 2 ), $one( 125 ) ) ), array( false, false, false, false, true, true, true ), 'The logo is not a second picture beside it' );
same( count( find( ask_with( array( 'asked' => 20, 'posts' => array_replace( $many, array( 312 => article( '2026-05-01', 'One More', '' ) ) ) ) + $known, 'archive' ), '(//section)[1]//li' ) ), 12, 'It opens with 12 headlines at most' );
same(
	array( ask( 'opens' ), ask_with( array( 'paged' => 2 ), 'opens' ), ask_with( array( 'sort' => 'date_asc' ), 'opens' ), ask_with( array( 'page' => 'review archive' ), 'opens' ), ask_with( array( 'canvas' => array( 'journal' => 900 ), 'posts' => array( 900 => article( '2026-01-01', '', '<!-- wp:lunara/journal-headlines /-->' ) + array( 'type' => 'page' ) ) ), 'opens' ) ),
	array( true, false, false, false, false ),
	'Page 2, another order and other archives keep their cards. Headlines that an editor put on the page do not come twice'
);

// 10. The list on Home.
$home = ask_with( $known, 'home' );
same( array( find( $home, '//h2' ), count( find( $home, '//h3' ) ), find( $home, $at( 'lunara-headlines-more' ) ), find( $home, $at( 'lunara-headlines-more' ) . '/a/@href' ) ), array( array( 'Fresh movement from the Lunara Film Journal' ), 5, array( 'Open the Journal' ), array( 'https://example.test/journal/' ) ), 'It has a title, 5 headlines, and the way to the Journal' );
same( find( $home, '//section/@class' ), array( 'lunara-headlines is-home lunara-home-section lunara-home-slot-dispatch' ), 'It stands in the place that the order of Home knows' );
$title = static fn( $words ) => find( ask_with( $known + array( 'mods' => array( 'lunara_home_dispatch_heading' => $words ) ), 'home' ), '//h2' )[0];
same( array( $title( 'From the desk' ), $title( 'News, Reactions, and the Lunara Journal' ) ), array( 'From the desk', 'Fresh movement from the Lunara Film Journal' ), 'An editor can give it another title. The first default of that setting has an old name' );
$studio = static fn( $more ) => ask_with( $known + array( 'top' => 120, 'studio' => $more + array( 'adopted' => true, 'mode' => 'auto', 'heading' => '', 'slides' => array() ) ), 'home' );
same( find( $studio( array() ), '//h3' ), array_slice( array( 'Coal’s Next Film Has a Name', 'The Trailer for Amber Harbor Is Here', 'Björn Ek Says No to a Sequel', 'A Quiet Week', 'Coal Pictures Opens an Office' ), 0, 5 ), 'The article at the top of Home is not in the list again' );
$only = array_fill_keys( array( 121, 122, 123, 124, 125, 126, 130, 131 ), array( 'status' => 'draft' ) );
same( count( find( ask_with( $known + array( 'top' => 120, 'posts' => $only, 'studio' => array( 'adopted' => true, 'mode' => 'auto', 'heading' => '', 'slides' => array() ) ), 'home' ), '//li' ) ), 1, 'Only when there are others' );
$slide = array( 'post_id' => 124, 'headline' => 'A week, "quiet"', 'kicker' => 'Essay', 'excerpt' => '', 'image_id' => 501, 'focal_x' => 20, 'focal_y' => 70, 'zoom' => 150, 'fit' => 'cover' );
$own   = $studio( array( 'mode' => 'manual', 'heading' => 'Chosen', 'slides' => array( $slide, array( 'post_id' => 120, 'headline' => '', 'kicker' => '', 'image_id' => 0 ) + $slide ) ) );
same( array( find( $own, '//h2' ), find( $own, '//h3' ), find( $own, '(//li)[1]' . $at( 'lunara-headlines-facts' ) ), find( $own, '(//li)[1]/a/@href' ) ), array( array( 'Chosen' ), array( 'A week, “quiet”', 'Ada Coal Builds a “Harbor” in a Studio' ), array( 'September 3Essay' ), array( 'https://example.test/journal/article-124/' ) ), 'In Carousel Studio an editor chooses the articles, their order and their words' );
yes( 2 === substr_count( $own, '--x:0.2;--y:0.7;--zoom:1.5;transform-origin:20% 70%' ), 'And the point of view and the size of their pictures' );
same( count( find( $studio( array( 'mode' => 'manual', 'slides' => array_map( static fn( $id ) => array( 'post_id' => $id ) + $slide, array( 120, 121, 122, 123, 124, 125, 126 ) ) ) ), '//li' ) ), 5, 'And 5 of them at most' );

// 11. The page of an article.
$read = static fn( $id, $changes = array() ) => ask_with( array( 'page' => $id ) + $changes + $known, 'article' );
$open = '//section[' . has( 'lunara-journal-opening' ) . ']';
$page = $read( 122 );
same( array( find( $page, '//h1' ), find( $page, $open . '//img/@alt' ), find( $page, $open . '//img/@fetchpriority' ), find( $page, $open . '/@class' ) ), array( array( 'The Trailer for Amber Harbor Is Here' ), array( 'The Amber Harbor' ), array( 'high' ), array( 'lunara-headlines lunara-journal-opening is-wide' ) ), 'It opens with its picture, and says what that shows' );
same( find( $page, $open . '//img/@srcset' ), find( ask_with( $known, 'headlines', array(), 3 ), '(//img)[3]/@srcset' ), 'That is the picture of its headline' );
same( find( $read( 120 ), $open . '//img/@alt' ), array( 'A large tank in a studio' ), 'The picture of an editor has the words of the library' );
$signal = $open . $at( 'lunara-journal-single-signal' );
same( array( find( $read( 120 ), $signal ), find( $read( 124, array( 'posts' => array( 124 => array( 'meta' => array( 'journal_deck' => 'Nobody came.' ) ) ) ) ), $signal ) ), array( array( 'She had 3 tanks, “no sea” and a plan. Nobody gets wet.' ), array() ), 'Its lines stand under the title, unless they are only the start of the text' );
same( array( find( $read( 131 ), $open . '/@class' ), count( find( $read( 131 ), $open . '//img' ) ) ), array( array( 'lunara-headlines lunara-journal-opening is-words' ), 0 ), 'A picture that stands in the text does not come twice' );
same( find( $read( 120, array( 'pages' => '1 2' ) ), $at( 'lunara-journal-single-pages' ) ), array( 'Pages:1 2' ), 'A long article has the links to its pages' );
$trailer = $read( 122, array( 'posts' => array( 122 => array( 'meta' => array( '_lunara_trailer_placement' => 'replace_hero' ) ) ) ) );
same( array( find( $trailer, $open . '/@class' ), count( find( $trailer, $open . '//img' ) ), count( find( $trailer, $open . $at( 'lunara-trailer-module' ) ) ) ), array( array( 'lunara-headlines lunara-journal-opening is-trailer' ), 0, 1 ), 'A trailer that an editor put at the top stands in the place of the picture' );
same( find( $page, '//nav//a/@href' ), array( 'https://example.test/journal_topic/trailers/', 'https://example.test/post_tag/the-sea/' ), 'Its subjects are links' );
same( find( $read( 122, array( 'posts' => array( 122 => array( 'terms' => array( 'journal_topic' => array( 'Gone' ) ) ) ) ) ), '//nav//a' ), array( 'The sea' ), 'One without a page is not' );
$chosen = static fn( $mods, $id = 122 ) => find( $read( $id, array( 'mods' => $mods ) ), $open . '//figure/@class | ' . $open . '//img/@style' );
yes( false !== strpos( $chosen( array( 'lunara_journal_single_image_fit' => 'contain' ) )[0], 'is-print' ), 'Site Studio can show every picture whole' );
yes( false !== strpos( $chosen( array( 'lunara_journal_single_image_position_x' => 20, 'lunara_journal_single_image_position_y' => 80 ) )[1], '--x:0.2;--y:0.8' ), 'And it can move the point of view' );
yes( false !== strpos( find( $read( 120, array_replace_recursive( $fields( array( '_lunara_focal_x' => '10', '_lunara_focal_y' => '60' ) ), array( 'mods' => array( 'lunara_journal_single_image_position_x' => 20 ) ) ) ), $open . '//img/@style' )[0], '--x:0.1;--y:0.6' ), 'The point of the article itself wins' );

// 12. The end of an article.
$end = ask_with( $known, 'end', 122 );
same( array( find( $end, '//h2' ), find( $end, '//ol[1]/li//h3' ), find( $end, '//ol[2]/li//h3' ) ), array( array( 'The story so far', 'Keep reading' ), array( 'The Trailer for Amber Harbor Is Here', 'Coal’s Next Film Has a Name', 'The Amber Harbor – Salt', 'Ada Coal Builds a “Harbor” in a Studio' ), array( 'Björn Ek Says No to a Sequel', 'A Quiet Week', 'Coal Pictures Opens an Office' ) ), 'It has the story, and then the 3 articles before this one that are not in it' );
same( array( find( $end, '//*[@aria-current="page"]//h3' ), count( find( $end, '//ol[1]//a' ) ), find( $end, '//*[@aria-current="page"]/*[' . has( 'lunara-headlines-facts' ) . ']/span' ) ), array( array( 'The Trailer for Amber Harbor Is Here' ), 3, array( 'You are here' ) ), 'In the story the reader sees where this article stands' );
same( find( ask_with( $known, 'end', 120 ), '//ol[2]/li//h3' ), array( 'Björn Ek Says No to a Sequel', 'A Quiet Week', 'Coal Pictures Opens an Office' ), 'What the story has does not come again' );
same( array( find( ask_with( $known, 'end', 126 ), '//h2' ), find( ask_with( $known, 'end', 126 ), '//h3' ) ), array( array( 'Keep reading' ), array( 'Ada Coal Builds a “Harbor” in a Studio', 'Coal’s Next Film Has a Name', 'The Trailer for Amber Harbor Is Here' ) ), 'After the oldest article the newest ones follow' );

// 13. The block.
$block = static fn( $attrs ) => ask_with( $known, 'block', $attrs );
same( array( find( $block( array() ), '//h2' ), count( find( $block( array() ), '//li' ) ) ), array( array( 'New in the Journal' ), 5 ), 'It shows the newest articles' );
same( array( find( $block( array( 'story' => 'ada-coal' ) ), '//h2' ), count( find( $block( array( 'story' => 'ada-coal' ) ), '//ol[' . has( 'is-thread' ) . ']/li' ) ), find( $block( array( 'story' => 'ada-coal', 'title' => 'The harbor' ) ), '//h2' ) ), array( array( 'Ada Coal' ), 4, array( 'The harbor' ) ), 'Or one story, with a title of its own' );
same( array( find( $block( array( 'story' => 'nobody', 'title' => 'All about Nobody' ) ), '//h2' ), find( $block( array( 'title' => 'From <b>the</b> desk' ) ), '//h2' ) ), array( array( 'New in the Journal' ), array( 'From <b>the</b> desk' ) ), 'A story that is not there any more makes place for the newest articles, and its title goes too' );
same( ask_with( $known, 'choices' ), array( '' => 'The newest articles', 'ada-coal' => 'Ada Coal (4 parts)', 'sonny' => 'Sonny (2 parts)' ), 'An editor chooses it by name' );

// 14. Signs of HTML in the words of an editor stay words.
$signs = 'A &lt;b&gt;bold&lt;/b&gt; move &amp; more';
$shown = 'A <b>bold</b> move & more';
$typed = array_replace_recursive( $known, array(
	'posts'   => array( 120 => array( 'title' => $signs, 'meta' => array( 'journal_deck' => $signs ), 'terms' => array( 'journal_topic' => array( 'The <b>sea</b>' ) ) ) ),
	'uploads' => array( 501 => array( 3 => array( '_wp_attachment_image_alt' => 'A "large" <b>tank</b>' ) ) ),
	'options' => array( 'lunara_journal_stories' => array( 'stories' => array( 'ada-coal' => array( 'Ada <b>Coal</b>' ) ) ) ),
) );
$lines = ask_with( $typed, 'headlines', array(), 1 );
$index = ask_with( $typed, 'index' );
$page  = ask_with( array( 'page' => 120 ) + $typed, 'article' );
same( array( find( $lines, '//h2' ), find( $lines, $at( 'lunara-headlines-deck' ) ), find( $index, '(//details//li/a/span)[1]' ), find( $index, '//ul/li/a/text()' ), find( ask_with( $typed, 'story', 'ada-coal' ), '//h1' ) ), array( array( $shown ), array( $shown ), array( $shown ), array( 'Ada <b>Coal</b>' ), array( 'Ada <b>Coal</b>' ) ), 'In a list' );
same( array( find( $page, '//h1' ), find( $page, '//section[' . has( 'lunara-journal-opening' ) . ']//img/@alt' ), find( $page, '//nav//a' ) ), array( array( $shown ), array( 'A "large" <b>tank</b>' ), array( 'The <b>sea</b>' ) ), 'And on the page of an article' );

// 15. Its files on a page, and the time of a build.
$head = static fn( $changes ) => ask_with( $changes, 'head' );
$with = static fn( $changes ) => array( $head( $changes )[0], count( find( $head( $changes )[1], '//script[@data-jetpack-boost="ignore"]' ) ), find( $head( $changes )[1], '//link[@rel="expect"]/@href' ) );
same( array( $with( array() ), $with( array( 'page' => 'home' ) ), $with( array( 'page' => 122 ) ) ), array( array( array( 'lunara-headlines in the head' ), 1, array( '#lunara-journal-opening' ) ), array( array( 'lunara-headlines in the head' ), 1, array() ), array( array( 'lunara-headlines in the head' ), 1, array( '#lunara-journal-opening' ) ) ), 'The Journal, Home and an article have the styles in the head. The Journal and an article show when their first words are there' );
same( array_map( static fn( $html ) => count( find( $html, '//div[' . has( 'lunara-headlines-lists' ) . '][@id="lunara-journal-opening"]' ) ), array( ask( 'archive' ), ask( 'archive', 'ada-coal' ), ask_with( array( 'page' => 122 ), 'article' ), ask( 'home' ) ) ), array( 1, 1, 1, 0 ), 'And these words have the name that the head waits for' );
$empty = array( array(), 0, array() );
same( array( $with( array( 'paged' => 2 ) ), $with( array( 'page' => 201 ) ), $with( array( 'page' => 'home', 'sections' => array( 'dispatch' => false ) ) ) ), array( $empty, $empty, $empty ), 'A page without headlines has nothing of them, also not Home when its Journal section is off' );
same( $with( array( 'page' => 'home', 'sections' => array( 'dispatch' => false ), 'home blocks' => true ) )[0], array( 'lunara-headlines in the head' ), 'Home in blocks has them' );
$font = static fn( $changes ) => ask_with( $changes, 'font' );
same( array( $font( array() ), $font( array( 'paged' => 2 ) ), $font( array( 'archive' => array( 'gallery' => array( 'items' => array( array( 'id' => 9 ) ) ) ) ) ) ), array( array(), array( 'font' ), array( 'font' ) ), 'The browser gets the font of the labels only for a page with such labels' );
same( $with( array( 'page' => 201, 'posts' => array( 201 => array( 'text' => '<!-- wp:lunara/journal-headlines {"story":"ada-coal"} /-->' ) ) ) )[0], array( 'lunara-headlines in the head' ), 'A page with the block has them' );
same( array( ask_with( array( 'admin' => true ), 'editor' ), ask( 'editor' ) ), array( array( 'lunara-headlines style' ), array() ), 'The editor shows them with their styles' );
same( ask( 'assets' ), array( 'lunara-headlines style', 'lunara-headlines script after lunara-page-lifecycle', 'lunara-headlines strategy defer' ), 'The script comes when headlines are printed' );
$names = array( 'options' => array( 'lunara_live_names' => array( 'format' => 1, 'list' => 'names-gone.json' ) ) );
$build = array( 'lunara_journal_stories_build' );
$plans = static fn( $built, ...$hooks ) => ask_with( array_replace_recursive( $names, array( 'options' => array( 'lunara_journal_stories_built' => $built ) ) ), 'plans', ...$hooks );
same( array( ask( 'plans', 'lunara_live_names_build' ), ask_with( $names, 'plans', 'init', 'init' ), ask( 'plans', 'init' ) ), array( $build, $build, array() ), 'The stories are found again after each new list of names, and once when there are none yet' );
same( array( $plans( array( $state['format'], 0 ), 'init' ), $plans( array( $state['format'] - 1, 0 ), 'init' ), $plans( array( 0, time() - 2 * DAY_IN_SECONDS ), 'init' ) ), array( array(), $build, $build ), 'Not when they are there. Again when they have another form, or a day after a build that did not come to its end' );
same( ask_with( $names, 'plans', 'lunara_journal_stories_build', 'init' ), array(), 'A list of names that is gone does not plan a build with each request' );
$steps = ask( 'build' )[3];
same( array( array_column( $steps['lunara_journal_stories'], 1 ), array_column( $steps['lunara_journal_stories_built'], 1 ), end( $steps['lunara_journal_stories_built'] )[0] ), array( array( false, false ), array( true, true ), array( $state['format'], 0 ) ), 'Every page loads only the small note about the last build' );
same( array_map( static fn( $story ) => $story[3] ?? null, $steps['lunara_journal_stories'][0][0]['stories'] ), array( 'ada-coal' => 120, 'sonny' => 131 ), 'While a build looks for the pictures, a page has complete stories' );
same( ask_with( array( 'folder' => "{$folder}/full", 'closed' => 'lunara-journal' ) + $last, 'build' )[0]['list'], $state['list'], 'When a file cannot be written, the last one stays' );

echo "journal-headlines-runtime: {$checks} checks passed.\n";
