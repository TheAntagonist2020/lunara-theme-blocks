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
		$found = array_filter( $GLOBALS['site']['posts'], static fn( $post ) => ( $post['type'] ?? 'journal' ) === $args['post_type'] && 'publish' === ( $post['status'] ?? 'publish' ) && ( ! isset( $args['has_password'] ) || $args['has_password'] === isset( $post['password'] ) ) );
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
	function get_post_thumbnail_id( $post ) { return $GLOBALS['site']['posts'][ get_post( $post )->ID ]['picture'] ?? 0; }
	function wp_get_attachment_url( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? home_url( '/wp-content/uploads/' . $GLOBALS['site']['uploads'][ $id ][0] ) : false; }
	function wp_get_attachment_metadata( $id ) { return isset( $GLOBALS['site']['uploads'][ $id ] ) ? array( 'width' => $GLOBALS['site']['uploads'][ $id ][1], 'height' => $GLOBALS['site']['uploads'][ $id ][2] ) : false; }
	function wp_get_attachment_caption( $id ) { return ''; }
	function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['site']['folder'] ?? '/nowhere', 'baseurl' => home_url( '/wp-content/uploads' ) ); }
	function wp_mkdir_p( $folder ) { return is_dir( $folder ) || mkdir( $folder, 0777, true ); }
	function set_url_scheme( $url ) { return $url; }
	function wp_schedule_single_event( $time, $hook ) { $GLOBALS['site']['planned'][] = $hook; }
	function get_option( $key, $default = false ) { return $GLOBALS['site']['options'][ $key ] ?? $default; }
	function update_option( $key, $value ) { $GLOBALS['site']['options'][ $key ] = $value; }
	function get_theme_mod( $key, $default = false ) { return $GLOBALS['site']['mods'][ $key ] ?? $default; }
	function get_post_type_archive_link( $type ) { return home_url( 'review' === $type ? '/reviews/' : '/journal/' ); }
	function get_queried_object() { return get_post( $GLOBALS['site']['page'] ); }
	function is_post_type_archive( $type ) { return "{$type} archive" === $GLOBALS['site']['page']; }
	function is_tax( $taxonomy = '' ) { return false; }
	function is_paged() { return ( $GLOBALS['site']['paged'] ?? 1 ) > 1; }
	function is_singular( $type = '' ) { return is_int( $GLOBALS['site']['page'] ) && in_array( $type, array( '', get_post_type( $GLOBALS['site']['page'] ) ), true ); }
	function is_front_page() { return 'home' === $GLOBALS['site']['page']; }
	function is_admin() { return ! empty( $GLOBALS['site']['admin'] ); }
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
	function is_wp_error( $thing ) { return false; }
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
	function wp_link_pages() {}
	function get_the_tags( $id ) { return get_the_terms( $id, 'post_tag' ); }
	function get_term_link( $term ) { return home_url( "/{$term->taxonomy}/{$term->slug}/" ); }

	/* The rest of the theme, as far as the headlines ask it. */
	function lunara_get_trailer_placement( $id ) { return get_post_meta( $id, '_lunara_trailer_placement' ) ?: 'end'; }
	function lunara_render_trailer_module( $id ) { return '<div class="lunara-trailer-module"></div>'; }
	function lunara_journal_should_show_public_credit() { return false; }
	function lunara_get_post_reading_time() { return '3 min read'; }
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
	function lunara_image_upload_size( $url ) { return array_combine( array( 'width', 'height' ), $GLOBALS['site']['sizes'][ basename( strtok( $url, '?' ) ) ] ?? array( 0, 0 ) ); }
	function lunara_get_review_display_meta( $id, $key ) { return get_post_meta( $id, $key ); }
	function lunara_get_review_imdb_title_id( $id ) { return get_post_meta( $id, '_lunara_imdb_title_id' ); }
	function lunara_debrief_stage_still( $tt, $id ) { return $GLOBALS['site']['stills'][ $id ] ?? array(); }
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
	$take( 'inc/setup.php', 'lunara_image_cdn_width_srcset', 'lunara_image_cdn_width_url', 'lunara_image_source_size_from_url', 'lunara_image_cdn_source' );
	$take( 'inc/oscars-data.php', 'lunara_oscars_attachment_size' );
	$take( 'inc/ballot.php', 'lunara_ballot_path' );
	$take( 'inc/oscar-calls.php', 'lunara_calls_art', 'lunara_calls_upload', 'lunara_calls_focus', 'lunara_calls_image' );
	$take( 'functions.php', 'lunara_get_journal_first_meta_value', 'lunara_get_journal_visual_context' );
	$take( 'inc/journal-family.php', 'lunara_journal_field_has_value', 'lunara_get_journal_field_value', 'lunara_get_journal_hero_alt', 'lunara_get_journal_section_label', 'lunara_get_journal_kicker', 'lunara_get_journal_signal_note', 'lunara_get_journal_primary_classification_terms' );
	$take( 'inc/review-rendering.php', 'lunara_get_dispatch_type_label' );
	$take( 'inc/connect-films.php', 'lunara_connect_films_plain' );
	$take( 'inc/live-names.php', 'lunara_live_names_key', 'lunara_live_names_last_of', 'lunara_live_names_state', 'lunara_live_names_folder', 'lunara_live_names_write' );
	$take( 'inc/review-wall.php', 'lunara_review_wall_folder', 'lunara_review_wall_write', 'lunara_review_wall_retire' );
	$take( 'inc/debrief.php', 'lunara_render_stars' );
	$take( 'inc/journal-archive-studio.php', 'lunara_journal_archive_studio_defaults', 'lunara_journal_archive_studio_compose_retention_lane', 'lunara_journal_archive_studio_render_sections' );
	require dirname( __DIR__ ) . '/inc/image-framing.php';
	$GLOBALS['hooks'] = array(); // Only what the headlines plan.
	define( 'LUNARA_LIVE_NAMES_OPTION', 'lunara_live_names' );
	define( 'LUNARA_LIVE_NAMES_EVENT', 'lunara_live_names_build' );
	define( 'LUNARA_LIVE_NAMES_FORMAT', 1 );
	require dirname( __DIR__ ) . '/inc/journal-headlines.php';
	require dirname( __DIR__ ) . '/inc/journal-stories.php';
	require dirname( __DIR__ ) . '/inc/journal-article.php';

	/** Build the stories first, as the scheduled event does. */
	$built = static function ( $answer ) {
		return static function ( ...$with ) use ( $answer ) {
			$folder = $GLOBALS['site']['folder'];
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
				$_GET['story']            = $story;
				$GLOBALS['wp_query']      = (object) array( 'posts' => lunara_headlines_newest( 8 ) );
				ob_start();
				require dirname( __DIR__ ) . '/archive-journal.php';
				return ob_get_clean();
			}
		),
	);
	echo json_encode( $answers[ $question ]( ...$with ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}
