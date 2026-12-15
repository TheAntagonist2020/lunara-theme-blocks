<?php
/**
 * Press Credibility & Accreditation Profile — Lunara Film.
 *
 * Centralizes critic masthead metadata (name, role, headshot, bio, press
 * affiliations, screening contact, Letterboxd and social profiles), the house
 * 0–5 half-star scoring rubric, verified archive proof counters, separated
 * Reviews/Journal RSS discovery, and shared critic dossier markup for /about/
 * and author archives.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'lunara_press_register_customizer' ) ) {
	/**
	 * Register Press & Accreditation fields in the WordPress Customizer.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 */
	function lunara_press_register_customizer( $wp_customize ) {
		if ( ! is_object( $wp_customize ) || ! method_exists( $wp_customize, 'add_section' ) ) {
			return;
		}

		$wp_customize->add_section(
			'lunara_press_credibility',
			array(
				'title'       => __( 'Press & Accreditation', 'lunara-film' ),
				'description' => __( 'Critic masthead details shown on About, Critic Byline archives, Editorial Policy, and review schema.', 'lunara-film' ),
				'priority'    => 145,
			)
		);

		$fields = array(
			'lunara_press_critic_name'     => array(
				'label'    => __( 'Critic Full Name', 'lunara-film' ),
				'type'     => 'text',
				'default'  => '',
				'sanitize' => 'sanitize_text_field',
			),
			'lunara_press_critic_role'     => array(
				'label'    => __( 'Editorial Title', 'lunara-film' ),
				'type'     => 'text',
				'default'  => 'Editor & Film Critic',
				'sanitize' => 'sanitize_text_field',
			),
			'lunara_press_critic_headshot' => array(
				'label'    => __( 'Critic Headshot URL', 'lunara-film' ),
				'type'     => 'url',
				'default'  => '',
				'sanitize' => 'esc_url_raw',
			),
			'lunara_press_critic_bio'      => array(
				'label'    => __( 'Critic Bio', 'lunara-film' ),
				'type'     => 'textarea',
				'default'  => '',
				'sanitize' => 'sanitize_textarea_field',
			),
			'lunara_press_affiliations'    => array(
				'label'       => __( 'Critics Associations & Affiliations (one per line)', 'lunara-film' ),
				'type'        => 'textarea',
				'default'     => '',
				'sanitize'    => 'sanitize_textarea_field',
			),
			'lunara_press_contact_email'   => array(
				'label'    => __( 'Press & Screening Contact Email', 'lunara-film' ),
				'type'     => 'email',
				'default'  => '',
				'sanitize' => 'sanitize_email',
			),
			'lunara_press_letterboxd_url'  => array(
				'label'    => __( 'Letterboxd Profile URL', 'lunara-film' ),
				'type'     => 'url',
				'default'  => '',
				'sanitize' => 'esc_url_raw',
			),
			'lunara_press_social_urls'     => array(
				'label'       => __( 'Social Media Profile URLs (one per line)', 'lunara-film' ),
				'type'        => 'textarea',
				'default'     => '',
				'sanitize'    => 'sanitize_textarea_field',
			),
		);

		foreach ( $fields as $setting_id => $spec ) {
			$wp_customize->add_setting(
				$setting_id,
				array(
					'default'           => $spec['default'],
					'sanitize_callback' => $spec['sanitize'],
				)
			);
			$wp_customize->add_control(
				$setting_id,
				array(
					'label'   => $spec['label'],
					'section' => 'lunara_press_credibility',
					'type'    => $spec['type'],
				)
			);
		}
	}
	add_action( 'customize_register', 'lunara_press_register_customizer', 30 );
}

if ( ! function_exists( 'lunara_press_label_for_url' ) ) {
	/**
	 * Map a social or profile URL to a clean human-readable platform label.
	 *
	 * @param string $url Profile URL.
	 * @return string
	 */
	function lunara_press_label_for_url( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$host = preg_replace( '/^www\./', '', $host );
		$map  = array(
			'letterboxd.com' => 'Letterboxd',
			'x.com'          => 'X',
			'twitter.com'    => 'X',
			'instagram.com'  => 'Instagram',
			'bsky.app'       => 'Bluesky',
			'facebook.com'   => 'Facebook',
			'youtube.com'    => 'YouTube',
			'youtu.be'       => 'YouTube',
			'tiktok.com'     => 'TikTok',
			'threads.net'    => 'Threads',
			'threads.com'    => 'Threads',
			'imdb.com'       => 'IMDb',
		);
		foreach ( $map as $domain => $label ) {
			if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				return $label;
			}
		}
		return '' !== $host ? $host : __( 'Profile', 'lunara-film' );
	}
}

if ( ! function_exists( 'lunara_get_press_profile' ) ) {
	/**
	 * Return normalized critic masthead and press accreditation data.
	 *
	 * @param int $author_id Optional WordPress user ID.
	 * @return array<string,mixed>
	 */
	function lunara_get_press_profile( $author_id = 0 ) {
		$author_id = absint( $author_id );
		$name      = trim( (string) get_theme_mod( 'lunara_press_critic_name', '' ) );
		$bio       = trim( (string) get_theme_mod( 'lunara_press_critic_bio', '' ) );
		$author_url = '';

		if ( $author_id > 0 ) {
			$wp_name = trim( (string) get_the_author_meta( 'display_name', $author_id ) );
			if ( '' !== $wp_name && '' === $name ) {
				$name = $wp_name;
			}
			$wp_bio = trim( (string) get_the_author_meta( 'description', $author_id ) );
			if ( '' !== $wp_bio && '' === $bio ) {
				$bio = $wp_bio;
			}
			if ( function_exists( 'get_author_posts_url' ) ) {
				$author_url = (string) get_author_posts_url( $author_id );
			}
		}

		if ( '' === $name ) {
			$name = __( 'Lunara Film Editorial Desk', 'lunara-film' );
		}

		$role = trim( (string) get_theme_mod( 'lunara_press_critic_role', 'Editor & Film Critic' ) );
		if ( '' === $role ) {
			$role = __( 'Editor & Film Critic', 'lunara-film' );
		}

		$headshot = esc_url_raw( trim( (string) get_theme_mod( 'lunara_press_critic_headshot', '' ) ) );
		if ( '' === $headshot && $author_id > 0 && function_exists( 'get_avatar_url' ) ) {
			$avatar = (string) get_avatar_url( $author_id, array( 'size' => 240 ) );
			if ( '' !== $avatar && false === strpos( $avatar, 'd=blank' ) ) {
				$headshot = esc_url_raw( $avatar );
			}
		}

		$raw_affiliations = (string) get_theme_mod( 'lunara_press_affiliations', '' );
		$affiliations     = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw_affiliations ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$affiliations[] = $line;
			}
		}

		$contact_email  = sanitize_email( trim( (string) get_theme_mod( 'lunara_press_contact_email', '' ) ) );
		$letterboxd_url = esc_url_raw( trim( (string) get_theme_mod( 'lunara_press_letterboxd_url', '' ) ) );

		$social_links = array();
		$same_as      = array();
		if ( '' !== $letterboxd_url ) {
			$social_links[] = array(
				'label' => 'Letterboxd',
				'url'   => $letterboxd_url,
			);
			$same_as[] = $letterboxd_url;
		}

		$raw_socials = (string) get_theme_mod( 'lunara_press_social_urls', '' );
		foreach ( preg_split( '/\r\n|\r|\n/', $raw_socials ) as $line ) {
			$clean = esc_url_raw( trim( $line ) );
			if ( '' !== $clean && ! in_array( $clean, $same_as, true ) ) {
				$social_links[] = array(
					'label' => lunara_press_label_for_url( $clean ),
					'url'   => $clean,
				);
				$same_as[] = $clean;
			}
		}

		return array(
			'name'           => $name,
			'role'           => $role,
			'headshot'       => $headshot,
			'bio'            => $bio,
			'affiliations'   => $affiliations,
			'contact_email'  => $contact_email,
			'letterboxd_url' => $letterboxd_url,
			'social_links'   => $social_links,
			'same_as'        => $same_as,
			'author_url'     => $author_url,
		);
	}
}

if ( ! function_exists( 'lunara_get_press_archive_stats' ) ) {
	/**
	 * Compute verified public archive counts for accreditation mastheads.
	 *
	 * @param int $author_id Optional author ID filter.
	 * @return array<string,mixed>
	 */
	function lunara_get_press_archive_stats( $author_id = 0 ) {
		$author_id          = absint( $author_id );
		$review_count       = 0;
		$journal_count      = 0;
		$reviews_last_90    = 0;
		$first_review_year  = '';

		if ( $author_id > 0 && class_exists( 'WP_Query' ) ) {
			$author_reviews = new WP_Query(
				array(
					'post_type'      => 'review',
					'post_status'    => 'publish',
					'author'         => $author_id,
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			$review_count = (int) $author_reviews->found_posts;

			$author_journal = new WP_Query(
				array(
					'post_type'      => 'journal',
					'post_status'    => 'publish',
					'author'         => $author_id,
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			$journal_count = (int) $author_journal->found_posts;
		} else {
			if ( function_exists( 'wp_count_posts' ) ) {
				$rc           = wp_count_posts( 'review' );
				$review_count = isset( $rc->publish ) ? (int) $rc->publish : 0;
				$jc           = wp_count_posts( 'journal' );
				$journal_count = isset( $jc->publish ) ? (int) $jc->publish : 0;
			}
		}

		if ( class_exists( 'WP_Query' ) ) {
			$recent_args = array(
				'post_type'      => 'review',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'after' => '90 days ago',
					),
				),
			);
			if ( $author_id > 0 ) {
				$recent_args['author'] = $author_id;
			}
			$recent_q        = new WP_Query( $recent_args );
			$reviews_last_90 = (int) $recent_q->found_posts;

			$earliest_args = array(
				'post_type'      => 'review',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			);
			if ( $author_id > 0 ) {
				$earliest_args['author'] = $author_id;
			}
			$earliest_q = new WP_Query( $earliest_args );
			if ( ! empty( $earliest_q->posts[0] ) ) {
				$first_review_year = (string) get_the_date( 'Y', $earliest_q->posts[0] );
			}
		}

		$reviews_archive = function_exists( 'get_post_type_archive_link' ) ? (string) get_post_type_archive_link( 'review' ) : '';
		if ( '' === $reviews_archive ) {
			$reviews_archive = home_url( '/reviews/' );
		}
		$journal_archive = function_exists( 'get_post_type_archive_link' ) ? (string) get_post_type_archive_link( 'journal' ) : '';
		if ( '' === $journal_archive ) {
			$journal_archive = home_url( '/journal/' );
		}

		return array(
			'review_count'      => $review_count,
			'journal_count'     => $journal_count,
			'reviews_last_90'   => $reviews_last_90,
			'first_review_year' => $first_review_year,
			'reviews_url'       => $reviews_archive,
			'journal_url'       => $journal_archive,
			'reviews_feed_url'  => trailingslashit( $reviews_archive ) . 'feed/',
			'journal_feed_url'  => trailingslashit( $journal_archive ) . 'feed/',
			'policy_url'        => home_url( '/editorial-policy/' ),
			'scoring_url'       => home_url( '/editorial-policy/#scoring' ),
		);
	}
}

if ( ! function_exists( 'lunara_get_scoring_rubric' ) ) {
	/**
	 * Canonical Lunara Film 0–5 half-star rating scale.
	 *
	 * @return array<int,array{score:string,stars:string,label:string,summary:string}>
	 */
	function lunara_get_scoring_rubric() {
		return array(
			array(
				'score'   => '5.0 / 5',
				'stars'   => '★★★★★',
				'label'   => __( 'Essential Cinema', 'lunara-film' ),
				'summary' => __( 'A rare, fully realized achievement where craft, voice, and urgency align without compromise.', 'lunara-film' ),
			),
			array(
				'score'   => '4.5 / 5',
				'stars'   => '★★★★½',
				'label'   => __( 'Remarkable', 'lunara-film' ),
				'summary' => __( 'Commanding filmmaking with enduring power and only the slightest friction.', 'lunara-film' ),
			),
			array(
				'score'   => '4.0 / 5',
				'stars'   => '★★★★',
				'label'   => __( 'Strong Recommendation', 'lunara-film' ),
				'summary' => __( 'Confident, sharp, and deeply rewarding—well worth seeking out on the biggest screen available.', 'lunara-film' ),
			),
			array(
				'score'   => '3.5 / 5',
				'stars'   => '★★★½',
				'label'   => __( 'Good', 'lunara-film' ),
				'summary' => __( 'Clear positives outweigh the flaws; compelling craft, performances, or ideas that stick.', 'lunara-film' ),
			),
			array(
				'score'   => '3.0 / 5',
				'stars'   => '★★★',
				'label'   => __( 'Solid / Positive', 'lunara-film' ),
				'summary' => __( 'A worthwhile watch that delivers on its premise even if it plays within familiar bounds.', 'lunara-film' ),
			),
			array(
				'score'   => '2.5 / 5',
				'stars'   => '★★½',
				'label'   => __( 'Mixed', 'lunara-film' ),
				'summary' => __( 'Split down the middle—real ambition or standout moments undercut by uneven execution.', 'lunara-film' ),
			),
			array(
				'score'   => '2.0 / 5',
				'stars'   => '★★',
				'label'   => __( 'Flawed', 'lunara-film' ),
				'summary' => __( 'Occasional sparks of interest, but the whole fails to cohere or justify its runtime.', 'lunara-film' ),
			),
			array(
				'score'   => '1.5 / 5',
				'stars'   => '★½',
				'label'   => __( 'Weak', 'lunara-film' ),
				'summary' => __( 'Misjudged tone, thin writing, or flat craft with very little to recommend.', 'lunara-film' ),
			),
			array(
				'score'   => '1.0 / 5',
				'stars'   => '★',
				'label'   => __( 'Poor', 'lunara-film' ),
				'summary' => __( 'Fundamentally broken in concept and execution.', 'lunara-film' ),
			),
			array(
				'score'   => '0.5 / 5',
				'stars'   => '½',
				'label'   => __( 'Near-Total Miss', 'lunara-film' ),
				'summary' => __( 'Almost nothing works on any dramatic or technical level.', 'lunara-film' ),
			),
			array(
				'score'   => '0.0 / 5',
				'stars'   => '0 / 5',
				'label'   => __( 'Complete Failure', 'lunara-film' ),
				'summary' => __( 'Reserved for films with zero redeeming craft, integrity, or coherence.', 'lunara-film' ),
			),
		);
	}
}

if ( ! function_exists( 'lunara_render_press_critic_card' ) ) {
	/**
	 * Render the critic masthead and press accreditation dossier block.
	 *
	 * @param int                 $author_id Optional author ID.
	 * @param array<string,mixed> $args      Display options.
	 * @return string
	 */
	function lunara_render_press_critic_card( $author_id = 0, array $args = array() ) {
		$profile = lunara_get_press_profile( $author_id );
		$stats   = lunara_get_press_archive_stats( $author_id );
		$kicker  = isset( $args['kicker'] ) ? (string) $args['kicker'] : __( 'Critic & Masthead', 'lunara-film' );
		$heading_tag = ! empty( $args['is_page_heading'] ) ? 'h1' : 'h2';

		ob_start();
		?>
		<section class="lunara-press-dossier" aria-label="<?php esc_attr_e( 'Critic profile and press credentials', 'lunara-film' ); ?>">
			<p class="lunara-about-kicker"><?php echo esc_html( $kicker ); ?></p>
			<div class="lunara-press-dossier-grid">
				<?php if ( '' !== $profile['headshot'] ) : ?>
					<figure class="lunara-press-headshot">
						<img src="<?php echo esc_url( $profile['headshot'] ); ?>" alt="<?php echo esc_attr( $profile['name'] ); ?>" width="180" height="180" loading="eager" decoding="async">
					</figure>
				<?php endif; ?>
				<div class="lunara-press-identity">
					<<?php echo tag_escape( $heading_tag ); ?> class="lunara-press-name"><?php echo esc_html( $profile['name'] ); ?></<?php echo tag_escape( $heading_tag ); ?>>
					<p class="lunara-press-role"><?php echo esc_html( $profile['role'] ); ?> &middot; <?php esc_html_e( 'Lunara Film', 'lunara-film' ); ?></p>

					<?php if ( ! empty( $profile['affiliations'] ) ) : ?>
						<ul class="lunara-press-affiliations" aria-label="<?php esc_attr_e( 'Critics associations', 'lunara-film' ); ?>">
							<?php foreach ( $profile['affiliations'] as $org ) : ?>
								<li><?php echo esc_html( $org ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( '' !== $profile['bio'] ) : ?>
						<p class="lunara-press-bio"><?php echo esc_html( $profile['bio'] ); ?></p>
					<?php endif; ?>

					<dl class="lunara-press-stats" aria-label="<?php esc_attr_e( 'Archive record', 'lunara-film' ); ?>">
						<div>
							<dt><?php esc_html_e( 'Reviews Published', 'lunara-film' ); ?></dt>
							<dd><?php echo esc_html( number_format_i18n( $stats['review_count'] ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'Last 90 Days', 'lunara-film' ); ?></dt>
							<dd><?php echo esc_html( number_format_i18n( $stats['reviews_last_90'] ) ); ?></dd>
						</div>
						<?php if ( '' !== $stats['first_review_year'] ) : ?>
							<div>
								<dt><?php esc_html_e( 'Archive Since', 'lunara-film' ); ?></dt>
								<dd><?php echo esc_html( $stats['first_review_year'] ); ?></dd>
							</div>
						<?php endif; ?>
						<div>
							<dt><?php esc_html_e( 'Journal Reports', 'lunara-film' ); ?></dt>
							<dd><?php echo esc_html( number_format_i18n( $stats['journal_count'] ) ); ?></dd>
						</div>
					</dl>

					<div class="lunara-press-links">
						<a class="lunara-press-link" href="<?php echo esc_url( $stats['policy_url'] ); ?>"><?php esc_html_e( 'Editorial Policy & 0–5 Scoring Scale', 'lunara-film' ); ?></a>
						<a class="lunara-press-link" href="<?php echo esc_url( $stats['reviews_feed_url'] ); ?>"><?php esc_html_e( 'Reviews RSS Feed', 'lunara-film' ); ?></a>
						<?php if ( '' !== $profile['contact_email'] ) : ?>
							<a class="lunara-press-link" href="mailto:<?php echo esc_attr( $profile['contact_email'] ); ?>"><?php esc_html_e( 'Press & Screening Inquiries', 'lunara-film' ); ?></a>
						<?php endif; ?>
						<?php foreach ( $profile['social_links'] as $social ) : ?>
							<a class="lunara-press-link" href="<?php echo esc_url( $social['url'] ); ?>" rel="me noopener noreferrer" target="_blank"><?php echo esc_html( $social['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'lunara_output_press_rss_discovery' ) ) {
	/**
	 * Advertise clean, separated RSS feeds for Reviews and Journal in <head>
	 * so review aggregators and press tools discover the Reviews feed directly.
	 */
	function lunara_output_press_rss_discovery() {
		if ( is_admin() || is_feed() ) {
			return;
		}
		$reviews_url = function_exists( 'get_post_type_archive_link' ) ? (string) get_post_type_archive_link( 'review' ) : '';
		if ( '' === $reviews_url ) {
			$reviews_url = home_url( '/reviews/' );
		}
		$journal_url = function_exists( 'get_post_type_archive_link' ) ? (string) get_post_type_archive_link( 'journal' ) : '';
		if ( '' === $journal_url ) {
			$journal_url = home_url( '/journal/' );
		}
		echo '<link rel="alternate" type="application/rss+xml" title="' . esc_attr__( 'Lunara Film Reviews RSS Feed', 'lunara-film' ) . '" href="' . esc_url( trailingslashit( $reviews_url ) . 'feed/' ) . '">' . "\n";
		echo '<link rel="alternate" type="application/rss+xml" title="' . esc_attr__( 'Lunara Film Journal RSS Feed', 'lunara-film' ) . '" href="' . esc_url( trailingslashit( $journal_url ) . 'feed/' ) . '">' . "\n";
	}
	add_action( 'wp_head', 'lunara_output_press_rss_discovery', 4 );
}

if ( ! function_exists( 'lunara_editorial_policy_template_include' ) ) {
	/**
	 * Auto-apply page-editorial-policy.php to the "editorial-policy" page slug.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	function lunara_editorial_policy_template_include( $template ) {
		if ( function_exists( 'is_page' ) && is_page( 'editorial-policy' ) ) {
			$policy_template = get_stylesheet_directory() . '/page-editorial-policy.php';
			if ( file_exists( $policy_template ) ) {
				return $policy_template;
			}
		}
		return $template;
	}
	add_filter( 'template_include', 'lunara_editorial_policy_template_include', 25 );
}
