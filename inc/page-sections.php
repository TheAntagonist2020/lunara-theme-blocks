<?php
/**
 * Page sections (Theme 5.0.0).
 *
 * The About, Debrief and Editorial Policy pages used to be printed by their
 * templates in one fixed piece. Each section is now a function: the template
 * prints them in the classic order, and the page blocks (inc/page-blocks.php)
 * print the same functions wherever the editor places them. There is one copy
 * of the markup, so the two can never drift apart.
 *
 * Every function takes the block's text attributes. An empty attribute means
 * "use the page's own words", so an untouched block prints what the template
 * printed before.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A block's text attribute, or the section's own words when it is empty.
 *
 * @param array  $attrs   Block attributes.
 * @param string $key     Attribute name.
 * @param string $default The section's own words.
 * @return string
 */
function lunara_section_text( $attrs, $key, $default = '' ) {
	$value = is_array( $attrs ) && isset( $attrs[ $key ] ) && is_scalar( $attrs[ $key ] ) ? trim( (string) $attrs[ $key ] ) : '';
	return '' !== $value ? $value : (string) $default;
}

/* ---- About ---- */

/**
 * About: the title and thesis over the page's featured image.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_about_hero( $attrs = array() ) {
	$about_id   = get_the_ID();
	$about_hero = has_post_thumbnail( $about_id ) ? (string) get_the_post_thumbnail_url( $about_id, 'full' ) : '';

	ob_start();
	?>
	<section class="lunara-about-hero<?php echo '' !== $about_hero ? ' has-backdrop' : ''; ?>">
		<?php if ( '' !== $about_hero ) : ?>
			<img class="lunara-about-hero-backdrop" src="<?php echo esc_url( $about_hero ); ?>" alt="" aria-hidden="true" loading="eager" decoding="async">
		<?php endif; ?>
		<div class="lunara-about-hero-overlay" aria-hidden="true"></div>
		<div class="lunara-about-hero-inner">
			<h1 class="lunara-about-title"><?php echo esc_html( lunara_section_text( $attrs, 'title', get_the_title( $about_id ) ) ); ?></h1>
			<p class="lunara-about-thesis"><?php echo esc_html( lunara_section_text( $attrs, 'thesis', apply_filters( 'lunara_about_thesis', __( 'Film criticism and the living record of the Oscars — one publication, argued by a critic, never served by an algorithm.', 'lunara-film' ) ) ) ); ?></p>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * About: the critic's press card, for the page's author.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_critic_card( $attrs = array() ) {
	return function_exists( 'lunara_render_press_critic_card' )
		? (string) lunara_render_press_critic_card( (int) get_post_field( 'post_author', get_the_ID() ) )
		: '';
}

/**
 * About: the three doors to Criticism, the Journal and the Oscar Ledger.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_about_pillars( $attrs = array() ) {
	$review_total  = wp_count_posts( 'review' );
	$review_total  = isset( $review_total->publish ) ? (int) $review_total->publish : 0;
	$journal_total = wp_count_posts( 'journal' );
	$journal_total = isset( $journal_total->publish ) ? (int) $journal_total->publish : 0;

	ob_start();
	?>
	<section class="lunara-about-pillars" aria-label="<?php esc_attr_e( 'What the desk publishes', 'lunara-film' ); ?>">
		<a class="lunara-about-pillar" href="<?php echo esc_url( home_url( '/reviews/' ) ); ?>">
			<span class="lunara-about-pillar-label"><?php echo esc_html( lunara_section_text( $attrs, 'label1', __( 'Criticism', 'lunara-film' ) ) ); ?></span>
			<strong><?php echo esc_html( sprintf( /* translators: %d: published review count */ _n( '%d review on file', '%d reviews on file', $review_total, 'lunara-film' ), $review_total ) ); ?></strong>
			<span class="lunara-about-pillar-copy"><?php echo esc_html( lunara_section_text( $attrs, 'copy1', __( 'Every review ends with three more films — Theme Echo, Counter Program, and Career Context.', 'lunara-film' ) ) ); ?></span>
		</a>
		<a class="lunara-about-pillar" href="<?php echo esc_url( home_url( '/journal/' ) ); ?>">
			<span class="lunara-about-pillar-label"><?php echo esc_html( lunara_section_text( $attrs, 'label2', __( 'The Journal', 'lunara-film' ) ) ); ?></span>
			<strong><?php echo esc_html( sprintf( /* translators: %d: published journal count */ _n( '%d file from the desk', '%d files from the desk', $journal_total, 'lunara-film' ), $journal_total ) ); ?></strong>
			<span class="lunara-about-pillar-copy"><?php echo esc_html( lunara_section_text( $attrs, 'copy2', __( 'News, trailers, and industry movement — opinion arrives fast, sources stay named.', 'lunara-film' ) ) ); ?></span>
		</a>
		<a class="lunara-about-pillar" href="<?php echo esc_url( home_url( '/oscars/' ) ); ?>">
			<span class="lunara-about-pillar-label"><?php echo esc_html( lunara_section_text( $attrs, 'label3', __( 'The Oscar Ledger', 'lunara-film' ) ) ); ?></span>
			<strong><?php echo esc_html( lunara_section_text( $attrs, 'heading3', __( 'Academy Awards history, complete', 'lunara-film' ) ) ); ?></strong>
			<span class="lunara-about-pillar-copy"><?php echo esc_html( lunara_section_text( $attrs, 'copy3', __( 'Every ceremony, category, film, and name — treated like a living editorial system.', 'lunara-film' ) ) ); ?></span>
		</a>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * About: how the desk works, and the newest review.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_about_method( $attrs = array() ) {
	$latest_review_id  = 0;
	$latest_review_ids = get_posts(
		array(
			'post_type'      => 'review',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	if ( $latest_review_ids ) {
		$latest_review_id = (int) $latest_review_ids[0];
	}

	ob_start();
	?>
	<section class="lunara-about-method" aria-label="<?php esc_attr_e( 'How the desk works', 'lunara-film' ); ?>">
		<p class="lunara-about-kicker"><?php echo esc_html( lunara_section_text( $attrs, 'kicker', __( 'How the Desk Works', 'lunara-film' ) ) ); ?></p>
		<ol class="lunara-about-method-list">
			<li><strong><?php echo esc_html( lunara_section_text( $attrs, 'label1', __( 'Watch', 'lunara-film' ) ) ); ?></strong><span><?php echo esc_html( lunara_section_text( $attrs, 'copy1', __( 'Every film gets the encounter — the room, the screen, the honest limit.', 'lunara-film' ) ) ); ?></span></li>
			<li><strong><?php echo esc_html( lunara_section_text( $attrs, 'label2', __( 'Argue', 'lunara-film' ) ) ); ?></strong><span><?php echo esc_html( lunara_section_text( $attrs, 'copy2', __( 'The review owes the reader a verdict, a reason, and the next three moves.', 'lunara-film' ) ) ); ?></span></li>
			<li><strong><?php echo esc_html( lunara_section_text( $attrs, 'label3', __( 'Record', 'lunara-film' ) ) ); ?></strong><span><?php echo esc_html( lunara_section_text( $attrs, 'copy3', __( 'Everything joins the graph — films, talent, and the ledger, cross-linked for keeps.', 'lunara-film' ) ) ); ?></span></li>
		</ol>
		<?php if ( $latest_review_id ) : ?>
			<a class="lunara-about-latest" href="<?php echo esc_url( (string) get_permalink( $latest_review_id ) ); ?>">
				<em><?php esc_html_e( 'Freshest from the desk', 'lunara-film' ); ?></em>
				<span><?php echo esc_html( get_the_title( $latest_review_id ) ); ?> &rarr;</span>
			</a>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * About: who the film data of the site comes from.
 *
 * The services under "Where to watch" come from JustWatch, through TMDB
 * (inc/film-facts.php). TMDB asks that JustWatch is named as the source, and
 * that its own sentence stands on the site. The page that introduces the site
 * is the place for both. This is no block: an editor can move and delete the
 * sections of this page, and a credit must not be one of them.
 *
 * @return string
 */
function lunara_section_about_credits() {
	$link = static function ( $url, $name ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $name ) . '</a>';
	};

	return '<section class="lunara-about-credits" aria-label="' . esc_attr__( 'Data credits', 'lunara-film' ) . '">'
		. '<p class="lunara-about-kicker">' . esc_html__( 'Data Credits', 'lunara-film' ) . '</p>'
		. '<p class="lunara-about-credits-copy">' . sprintf(
			/* translators: 1: JustWatch, with a link. 2: TMDB, with a link. */
			esc_html__( 'Streaming, rental and purchase listings on this site come from %1$s, through %2$s. This product uses the TMDB API but is not endorsed or certified by TMDB.', 'lunara-film' ),
			$link( 'https://www.justwatch.com/us', 'JustWatch' ),
			$link( 'https://www.themoviedb.org/', 'TMDB' )
		) . '</p></section>';
}

/* ---- Debrief ---- */

/**
 * What the Debrief sections share: the settings, the roles, the live index,
 * and the constellation with the recent list it answers to. Built once per
 * request, because the constellation and the recent list link to each other.
 *
 * @return array<string,mixed>
 */
function lunara_debrief_section_data() {
	static $data = null;
	static $made = '';

	$debrief_settings = lunara_debrief_method_settings();
	$debrief_index    = lunara_debrief_method_index();
	$source           = md5( serialize( array( $debrief_settings, $debrief_index ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a cache key.
	if ( $source === $made ) {
		return $data;
	}
	$made          = $source;
	$debrief_roles = lunara_debrief_method_display_roles( $debrief_settings );

	// The featured Debrief leads the constellation; all featured full-trio recent Debriefs follow.
	$debrief_specimen_id = 0;
	$debrief_orbit       = array();
	$debrief_orbit_html  = '';
	$debrief_orbit_limit = max( LUNARA_DEBRIEF_ORBIT_MAX_SLIDES, (int) $debrief_settings['recent']['count'] );
	if ( $debrief_settings['specimen']['show'] ) {
		$debrief_specimen_id = lunara_debrief_method_specimen_id( $debrief_index, $debrief_settings['specimen']['review_id'] );
		if ( $debrief_specimen_id ) {
			$debrief_orbit      = lunara_debrief_method_orbit_entries( $debrief_index, $debrief_specimen_id, $debrief_orbit_limit );
			$debrief_orbit_html = lunara_debrief_method_orbit_html( $debrief_orbit, $debrief_roles );
		}
	}

	$debrief_orbit_map = array();
	foreach ( $debrief_orbit as $debrief_orbit_idx => $debrief_orbit_entry ) {
		$debrief_orbit_map[ (int) $debrief_orbit_entry['review_id'] ] = (int) $debrief_orbit_idx;
	}

	$debrief_recent = $debrief_settings['recent']['show']
		? array_slice( (array) $debrief_index['recent'], 0, $debrief_settings['recent']['count'] )
		: array();

	// Warm the post cache for every review the constellation and recent list link to.
	$debrief_linked_reviews = array_merge( wp_list_pluck( $debrief_recent, 'review_id' ), wp_list_pluck( $debrief_orbit, 'review_id' ) );
	if ( $debrief_linked_reviews && function_exists( '_prime_post_caches' ) ) {
		_prime_post_caches( array_unique( array_map( 'intval', $debrief_linked_reviews ) ), false, false );
	}

	$data = array(
		'settings'   => $debrief_settings,
		'roles'      => $debrief_roles,
		'index'      => $debrief_index,
		'orbit'      => $debrief_orbit,
		'orbit_html' => $debrief_orbit_html,
		'orbit_map'  => $debrief_orbit_map,
		'recent'     => $debrief_recent,
	);
	return $data;
}

/**
 * Debrief: the title, the thesis and the live totals.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_hero( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];
	$debrief_index    = $debrief_data['index'];
	$debrief_page_id  = get_the_ID();

	$debrief_title = lunara_section_text( $attrs, 'title', trim( (string) $debrief_settings['hero']['title'] ) );
	if ( '' === $debrief_title ) {
		$debrief_title = trim( wp_strip_all_tags( (string) get_the_title() ) );
	}
	if ( '' === $debrief_title || 'debrief' === strtolower( $debrief_title ) ) {
		$debrief_title = __( 'The Debrief Method', 'lunara-film' );
	}
	$debrief_hero   = has_post_thumbnail( $debrief_page_id ) ? (string) get_the_post_thumbnail_url( $debrief_page_id, 'full' ) : '';
	$debrief_kicker = lunara_section_text( $attrs, 'kicker', $debrief_settings['hero']['kicker'] );
	$debrief_thesis = lunara_section_text( $attrs, 'thesis', (string) apply_filters( 'lunara_debrief_method_thesis', $debrief_settings['hero']['thesis'] ) );

	ob_start();
	?>
	<section class="lunara-debrief-hero<?php echo '' !== $debrief_hero ? ' has-backdrop' : ''; ?>" data-lunara-site-studio-section="hero">
		<?php if ( '' !== $debrief_hero ) : ?>
			<img class="lunara-debrief-hero-backdrop" src="<?php echo esc_url( $debrief_hero ); ?>" alt="" aria-hidden="true" loading="eager" decoding="async" fetchpriority="high" />
		<?php endif; ?>
		<div class="lunara-debrief-hero-overlay" aria-hidden="true"></div>
		<div class="lunara-debrief-hero-inner">
			<h1 class="lunara-debrief-title"><?php echo esc_html( $debrief_title ); ?></h1>
			<?php if ( '' !== $debrief_kicker && 'A Lunara Film Signature' !== $debrief_kicker ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_kicker ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== trim( $debrief_thesis ) ) : ?>
				<p class="lunara-debrief-thesis"><?php echo esc_html( $debrief_thesis ); ?></p>
			<?php endif; ?>

			<?php if ( $debrief_settings['hero']['show_stats'] && $debrief_index['reviews_debrief'] > 0 ) : ?>
				<dl class="lunara-debrief-stats">
					<div>
						<dt><?php esc_html_e( 'Reviews debriefed', 'lunara-film' ); ?></dt>
						<dd data-lunara-count-to="<?php echo esc_attr( (string) max( 0, (int) $debrief_index['reviews_debrief'] ) ); ?>"><?php echo esc_html( number_format_i18n( $debrief_index['reviews_debrief'] ) ); ?></dd>
					</div>
					<div>
						<dt><?php esc_html_e( 'Films prescribed', 'lunara-film' ); ?></dt>
						<dd data-lunara-count-to="<?php echo esc_attr( (string) max( 0, (int) $debrief_index['pairings_total'] ) ); ?>"><?php echo esc_html( number_format_i18n( $debrief_index['pairings_total'] ) ); ?></dd>
					</div>
				</dl>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Debrief: the animated constellation of Debriefs.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_constellation( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];
	$debrief_orbit      = $debrief_data['orbit'];
	$debrief_orbit_html = $debrief_data['orbit_html'];
	$debrief_lead       = lunara_section_text( $attrs, 'title', $debrief_settings['specimen']['lead'] );
	$debrief_kicker     = lunara_section_text( $attrs, 'kicker', $debrief_settings['specimen']['kicker'] );

	ob_start();
	?>
	<?php if ( '' !== $debrief_orbit_html ) : ?>
		<section class="lunara-debrief-specimen" id="lunara-debrief-constellation" aria-labelledby="lunara-debrief-specimen-title" data-lunara-site-studio-section="specimen">
			<h2 id="lunara-debrief-specimen-title" class="lunara-debrief-section-title">
				<?php if ( '' !== $debrief_lead ) : ?>
					<?php echo esc_html( $debrief_lead ); ?>
				<?php endif; ?>
				<a data-orbit-caption href="<?php echo esc_url( (string) get_permalink( $debrief_orbit[0]['review_id'] ) ); ?>"><?php echo esc_html( wp_strip_all_tags( (string) get_the_title( $debrief_orbit[0]['review_id'] ) ) ); ?></a>
			</h2>
			<?php if ( '' !== $debrief_kicker && 'A Debrief in the Wild' !== $debrief_kicker ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_kicker ); ?></p>
			<?php endif; ?>
			<?php echo $debrief_orbit_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes every value. ?>
		</section>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Debrief: the three moves.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_moves( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];
	$debrief_roles    = $debrief_data['roles'];
	$debrief_title  = lunara_section_text( $attrs, 'title', $debrief_settings['moves']['title'] );
	$debrief_kicker = lunara_section_text( $attrs, 'kicker', $debrief_settings['moves']['kicker'] );

	// 5.12.0: a real Debrief shows the three moves. Without one that has four stills they are three cards.
	$debrief_stage = lunara_render_debrief_stage(
		lunara_debrief_stage_example(),
		array(
			'way'    => 'scroll',
			'method' => array(
				'title'  => '' !== $debrief_title ? $debrief_title : __( 'The Three Moves', 'lunara-film' ),
				'kicker' => 'The Three Moves' !== $debrief_kicker ? $debrief_kicker : '',
				'id'     => 'lunara-debrief-moves-title',
				'roles'  => $debrief_roles,
			),
		)
	);
	ob_start();
	?>
	<section class="lunara-debrief-moves<?php echo '' !== $debrief_stage ? ' has-stage' : ''; ?>" aria-labelledby="lunara-debrief-moves-title" data-lunara-site-studio-section="moves">
		<?php if ( '' !== $debrief_stage ) : ?>
			<?php echo $debrief_stage; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes every value. ?>
		<?php else : ?>
			<h2 id="lunara-debrief-moves-title" class="lunara-debrief-section-title"><?php echo esc_html( '' !== $debrief_title ? $debrief_title : __( 'The Three Moves', 'lunara-film' ) ); ?></h2>
			<?php if ( '' !== $debrief_kicker && 'The Three Moves' !== $debrief_kicker ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_kicker ); ?></p>
			<?php endif; ?>
			<ol class="lunara-debrief-moves-list">
				<?php foreach ( $debrief_roles as $debrief_slug => $debrief_role ) : ?>
					<li class="lunara-debrief-move lunara-debrief-move--<?php echo esc_attr( $debrief_slug ); ?>">
						<h3 class="lunara-debrief-move-name"><?php echo esc_html( $debrief_role['label'] ); ?></h3>
						<?php foreach ( array( 'question', 'copy', 'not' ) as $debrief_part ) : ?>
							<?php if ( '' !== trim( $debrief_role[ $debrief_part ] ) ) : ?>
								<p class="lunara-debrief-move-<?php echo esc_attr( $debrief_part ); ?>"><?php echo esc_html( $debrief_role[ $debrief_part ] ); ?></p>
							<?php endif; ?>
						<?php endforeach; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Debrief: why three films.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_why( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];
	$debrief_title  = lunara_section_text( $attrs, 'title', $debrief_settings['why']['title'] );
	$debrief_kicker = lunara_section_text( $attrs, 'kicker', $debrief_settings['why']['kicker'] );

	ob_start();
	?>
	<?php $debrief_why_paragraphs = lunara_debrief_method_paragraphs( lunara_section_text( $attrs, 'body', $debrief_settings['why']['body'] ) ); ?>
	<?php if ( $debrief_settings['why']['show'] && ( $debrief_why_paragraphs || '' !== $debrief_title ) ) : ?>
		<section class="lunara-debrief-why"<?php echo '' !== $debrief_title ? ' aria-labelledby="lunara-debrief-why-title"' : ''; ?> data-lunara-site-studio-section="why">
			<?php if ( '' !== $debrief_title ) : ?>
				<h2 id="lunara-debrief-why-title" class="lunara-debrief-section-title"><?php echo esc_html( $debrief_title ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $debrief_kicker && 'Why Three' !== $debrief_kicker ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_kicker ); ?></p>
			<?php endif; ?>
			<?php if ( $debrief_why_paragraphs ) : ?>
				<div class="lunara-debrief-why-body">
					<?php foreach ( $debrief_why_paragraphs as $debrief_paragraph ) : ?>
						<p><?php echo esc_html( $debrief_paragraph ); ?></p>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Debrief: the recent Debriefs.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_recent( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];
	$debrief_roles      = $debrief_data['roles'];
	$debrief_orbit_html = $debrief_data['orbit_html'];
	$debrief_orbit_map  = $debrief_data['orbit_map'];
	$debrief_recent     = $debrief_data['recent'];
	$debrief_title  = lunara_section_text( $attrs, 'title', $debrief_settings['recent']['title'] );
	$debrief_kicker = lunara_section_text( $attrs, 'kicker', $debrief_settings['recent']['kicker'] );

	ob_start();
	?>
	<?php if ( ! empty( $debrief_recent ) ) : ?>
		<section class="lunara-debrief-recent" aria-labelledby="lunara-debrief-recent-title" data-lunara-site-studio-section="recent">
			<h2 id="lunara-debrief-recent-title" class="lunara-debrief-section-title"><?php echo esc_html( '' !== $debrief_title ? $debrief_title : __( 'Recent Debriefs', 'lunara-film' ) ); ?></h2>
			<?php if ( '' !== $debrief_kicker && 'Recent Debriefs' !== $debrief_kicker ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_kicker ); ?></p>
			<?php endif; ?>
			<ul class="lunara-debrief-recent-list">
				<?php foreach ( $debrief_recent as $debrief_entry ) :
					$debrief_entry_id  = (int) $debrief_entry['review_id'];
					$debrief_has_orbit = '' !== $debrief_orbit_html && array_key_exists( $debrief_entry_id, $debrief_orbit_map );
					$debrief_orbit_pos = $debrief_has_orbit ? (int) $debrief_orbit_map[ $debrief_entry_id ] : -1;
					?>
					<li class="lunara-debrief-recent-item"<?php echo $debrief_has_orbit ? ' data-orbit-recent="' . esc_attr( (string) $debrief_orbit_pos ) . '"' : ''; ?>>
						<div class="lunara-debrief-recent-head">
							<a class="lunara-debrief-recent-review" href="<?php echo esc_url( (string) get_permalink( $debrief_entry_id ) ); ?>"><?php echo esc_html( wp_strip_all_tags( (string) get_the_title( $debrief_entry_id ) ) ); ?></a>
							<?php if ( $debrief_has_orbit ) : ?>
								<button type="button" class="lunara-debrief-recent-project" data-orbit-select="<?php echo esc_attr( (string) $debrief_orbit_pos ); ?>" hidden>
									<span class="lunara-debrief-recent-project-idle"><?php esc_html_e( 'Project in Stage', 'lunara-film' ); ?> &uarr;</span>
									<span class="lunara-debrief-recent-project-active"><?php esc_html_e( 'Projecting Above', 'lunara-film' ); ?></span>
								</button>
							<?php endif; ?>
						</div>
						<ul class="lunara-debrief-recent-pairs">
							<?php foreach ( $debrief_entry['pairs'] as $debrief_pair ) : ?>
								<?php if ( ! isset( $debrief_roles[ $debrief_pair['role'] ] ) ) { continue; } ?>
								<li class="lunara-debrief-recent-pair lunara-debrief-recent-pair--<?php echo esc_attr( $debrief_pair['role'] ); ?>">
									<span class="lunara-debrief-recent-role"><?php echo esc_html( $debrief_roles[ $debrief_pair['role'] ]['label'] ); ?></span>
									<?php if ( '' !== $debrief_pair['href'] ) : ?>
										<a href="<?php echo esc_url( $debrief_pair['href'] ); ?>"><em><?php echo esc_html( $debrief_pair['title'] ); ?></em></a>
									<?php else : ?>
										<em><?php echo esc_html( $debrief_pair['title'] ); ?></em>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/**
 * Debrief: the doors to Reviews and the Oscars.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_debrief_next( $attrs = array() ) {
	$debrief_data     = lunara_debrief_section_data();
	$debrief_settings = $debrief_data['settings'];

	ob_start();
	?>
	<?php if ( $debrief_settings['next']['show'] ) : ?>
		<nav class="lunara-debrief-next" aria-label="<?php esc_attr_e( 'Keep going', 'lunara-film' ); ?>" data-lunara-site-studio-section="next">
			<?php
			$debrief_next_links = array(
				array( home_url( '/reviews/' ), $debrief_settings['next']['reviews_kicker'], $debrief_settings['next']['reviews_label'] ),
				array( home_url( '/oscars/' ), $debrief_settings['next']['oscars_kicker'], $debrief_settings['next']['oscars_label'] ),
			);
			?>
			<?php foreach ( $debrief_next_links as $debrief_next ) : ?>
				<?php if ( '' === $debrief_next[2] ) { continue; } ?>
				<a class="lunara-debrief-next-link" href="<?php echo esc_url( $debrief_next[0] ); ?>">
					<?php if ( '' !== $debrief_next[1] ) : ?>
						<em><?php echo esc_html( $debrief_next[1] ); ?></em>
					<?php endif; ?>
					<span><?php echo esc_html( $debrief_next[2] ); ?> &rarr;</span>
				</a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
	<?php
	return (string) ob_get_clean();
}

/* ---- Editorial Policy ---- */

/**
 * Editorial Policy: the title and the promise.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_policy_header( $attrs = array() ) {
	$policy_title = trim( (string) get_the_title() );

	ob_start();
	?>
	<header class="lunara-policy-header">
		<p class="lunara-about-kicker"><?php echo esc_html( lunara_section_text( $attrs, 'kicker', __( 'Standards & Ethics', 'lunara-film' ) ) ); ?></p>
		<h1 class="lunara-policy-title"><?php echo esc_html( lunara_section_text( $attrs, 'title', '' !== $policy_title ? $policy_title : __( 'Editorial Policy & Scoring Scale', 'lunara-film' ) ) ); ?></h1>
		<p class="lunara-policy-lead"><?php echo esc_html( lunara_section_text( $attrs, 'lead', __( 'How Lunara Film watches films, writes criticism, handles press embargoes, separates news reporting from reviews, and assigns every rating on our 0–5 half-star scale.', 'lunara-film' ) ) ); ?></p>
	</header>
	<?php
	return (string) ob_get_clean();
}

/**
 * Editorial Policy: the 0-5 half-star scale.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_policy_scoring( $attrs = array() ) {
	$rubric = function_exists( 'lunara_get_scoring_rubric' ) ? lunara_get_scoring_rubric() : array();

	ob_start();
	?>
	<section id="scoring" class="lunara-policy-section lunara-policy-scoring" aria-labelledby="lunara-scoring-heading">
		<p class="lunara-about-kicker"><?php echo esc_html( lunara_section_text( $attrs, 'kicker', __( 'Rating System', 'lunara-film' ) ) ); ?></p>
		<h2 id="lunara-scoring-heading" class="lunara-policy-heading"><?php echo esc_html( lunara_section_text( $attrs, 'heading', __( 'The 0–5 Half-Star Scoring Scale', 'lunara-film' ) ) ); ?></h2>
		<p class="lunara-policy-copy"><?php echo esc_html( lunara_section_text( $attrs, 'copy', __( 'Every Lunara Film review is rated on a consistent 0 to 5 star scale in half-star increments. Scores of 3.0 stars and above represent a positive recommendation; 2.5 stars and below indicate a mixed or negative verdict.', 'lunara-film' ) ) ); ?></p>

		<?php if ( ! empty( $rubric ) ) : ?>
			<div class="lunara-rubric-table-wrap">
				<table class="lunara-rubric-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Rating', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Stars', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Verdict', 'lunara-film' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Meaning', 'lunara-film' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rubric as $row ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $row['score'] ); ?></th>
								<td class="lunara-rubric-stars"><?php echo esc_html( $row['stars'] ); ?></td>
								<td class="lunara-rubric-label"><?php echo esc_html( $row['label'] ); ?></td>
								<td><?php echo esc_html( $row['summary'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Editorial Policy: authorship, embargoes, spoilers and corrections.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function lunara_section_policy_standards( $attrs = array() ) {
	$stats = function_exists( 'lunara_get_press_archive_stats' ) ? lunara_get_press_archive_stats() : array();

	ob_start();
	?>
	<section class="lunara-policy-section lunara-policy-standards" aria-labelledby="lunara-standards-heading">
		<p class="lunara-about-kicker"><?php echo esc_html( lunara_section_text( $attrs, 'kicker', __( 'Journalistic Standards', 'lunara-film' ) ) ); ?></p>
		<h2 id="lunara-standards-heading" class="lunara-policy-heading"><?php echo esc_html( lunara_section_text( $attrs, 'heading', __( 'Authorship, Embargoes, Spoilers & Corrections', 'lunara-film' ) ) ); ?></h2>
		<div class="lunara-policy-pillars">
			<article class="lunara-policy-card">
				<h3><?php echo esc_html( lunara_section_text( $attrs, 'label1', __( '100% Human Criticism', 'lunara-film' ) ) ); ?></h3>
				<p><?php echo esc_html( lunara_section_text( $attrs, 'copy1', __( 'Every Lunara Film review and every three-film Lunara Film Debrief pairing (Theme Echo, Counter Program, Career Context) is watched, argued, and written solely by a named critic after seeing the complete film.', 'lunara-film' ) ) ); ?></p>
			</article>
			<article class="lunara-policy-card">
				<h3><?php echo esc_html( lunara_section_text( $attrs, 'label2', __( 'Embargoes & Independence', 'lunara-film' ) ) ); ?></h3>
				<p><?php echo esc_html( lunara_section_text( $attrs, 'copy2', __( 'Lunara Film strictly honors studio and festival review embargoes, discloses press screenings when applicable, accepts no payment for coverage or scores, and keeps news dispatches strictly separated from criticism.', 'lunara-film' ) ) ); ?></p>
			</article>
			<article class="lunara-policy-card">
				<h3><?php echo esc_html( lunara_section_text( $attrs, 'label3', __( 'Spoilers & Corrections', 'lunara-film' ) ) ); ?></h3>
				<p><?php echo esc_html( lunara_section_text( $attrs, 'copy3', __( 'Standard reviews avoid major plot spoilers; full-spoiler discussions carry a prominent warning above the text. Factual errors in reporting or Academy Awards records are corrected promptly and transparently.', 'lunara-film' ) ) ); ?></p>
			</article>
		</div>

		<?php if ( ! empty( $stats['reviews_feed_url'] ) ) : ?>
			<div class="lunara-press-links">
				<a class="lunara-press-link" href="<?php echo esc_url( $stats['reviews_url'] ); ?>"><?php esc_html_e( 'Browse All Reviews', 'lunara-film' ); ?></a>
				<a class="lunara-press-link" href="<?php echo esc_url( $stats['reviews_feed_url'] ); ?>"><?php esc_html_e( 'Reviews RSS Feed', 'lunara-film' ); ?></a>
				<a class="lunara-press-link" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About & Masthead', 'lunara-film' ); ?></a>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}
