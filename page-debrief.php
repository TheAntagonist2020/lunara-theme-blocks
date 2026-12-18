<?php
/**
 * Template Name: Lunara Film Debrief Method
 * Template Post Type: page
 *
 * The explainer for the signature that closes every review: three films in
 * conversation with the one just reviewed. Auto-applies to the page with slug
 * "debrief"; assignable to any page via the template picker.
 *
 * Every word, section and count is a setting (inc/debrief-method.php), edited
 * in Site Studio → Reviews → Debrief page with a private preview. The page's
 * own block content renders in the "From the Desk" seat. Everything else is
 * live: the totals, the animated constellation of Debriefs, and the recent
 * Debriefs are drawn from the reviews themselves. The Debrief Canon is private
 * (a dashboard widget, inc/debrief-method.php) and never renders here.
 *
 * @package Lunara_Film
 */

get_header();

the_post();

$debrief_page_id  = get_the_ID();
$debrief_settings = lunara_debrief_method_settings();
$debrief_roles    = lunara_debrief_method_display_roles( $debrief_settings );
$debrief_index    = lunara_debrief_method_index();

$debrief_title = trim( (string) $debrief_settings['hero']['title'] );
if ( '' === $debrief_title ) {
	$debrief_title = trim( wp_strip_all_tags( (string) get_the_title() ) );
}
if ( '' === $debrief_title || 'debrief' === strtolower( $debrief_title ) ) {
	$debrief_title = __( 'The Debrief Method', 'lunara-film' );
}
$debrief_content = trim( (string) apply_filters( 'the_content', get_the_content() ) );
$debrief_hero    = has_post_thumbnail( $debrief_page_id ) ? (string) get_the_post_thumbnail_url( $debrief_page_id, 'full' ) : '';
$debrief_thesis  = (string) apply_filters( 'lunara_debrief_method_thesis', $debrief_settings['hero']['thesis'] );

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
?>

<div class="lunara-debrief-page">

	<section class="lunara-debrief-hero<?php echo '' !== $debrief_hero ? ' has-backdrop' : ''; ?>" data-lunara-site-studio-section="hero">
		<?php if ( '' !== $debrief_hero ) : ?>
			<img class="lunara-debrief-hero-backdrop" src="<?php echo esc_url( $debrief_hero ); ?>" alt="" aria-hidden="true" loading="eager" decoding="async" fetchpriority="high" />
		<?php endif; ?>
		<div class="lunara-debrief-hero-overlay" aria-hidden="true"></div>
		<div class="lunara-debrief-hero-inner">
			<h1 class="lunara-debrief-title"><?php echo esc_html( $debrief_title ); ?></h1>
			<?php if ( '' !== $debrief_settings['hero']['kicker'] && 'A Lunara Film Signature' !== $debrief_settings['hero']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['hero']['kicker'] ); ?></p>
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

	<?php if ( '' !== $debrief_orbit_html ) : ?>
		<section class="lunara-debrief-specimen" id="lunara-debrief-constellation" aria-labelledby="lunara-debrief-specimen-title" data-lunara-site-studio-section="specimen">
			<h2 id="lunara-debrief-specimen-title" class="lunara-debrief-section-title">
				<?php if ( '' !== $debrief_settings['specimen']['lead'] ) : ?>
					<?php echo esc_html( $debrief_settings['specimen']['lead'] ); ?>
				<?php endif; ?>
				<a data-orbit-caption href="<?php echo esc_url( (string) get_permalink( $debrief_orbit[0]['review_id'] ) ); ?>"><?php echo esc_html( wp_strip_all_tags( (string) get_the_title( $debrief_orbit[0]['review_id'] ) ) ); ?></a>
			</h2>
			<?php if ( '' !== $debrief_settings['specimen']['kicker'] && 'A Debrief in the Wild' !== $debrief_settings['specimen']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['specimen']['kicker'] ); ?></p>
			<?php endif; ?>
			<?php echo $debrief_orbit_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- renderer escapes every value. ?>
		</section>
	<?php endif; ?>

	<section class="lunara-debrief-moves" aria-labelledby="lunara-debrief-moves-title" data-lunara-site-studio-section="moves">
		<h2 id="lunara-debrief-moves-title" class="lunara-debrief-section-title"><?php echo esc_html( '' !== $debrief_settings['moves']['title'] ? $debrief_settings['moves']['title'] : __( 'The Three Moves', 'lunara-film' ) ); ?></h2>
		<?php if ( '' !== $debrief_settings['moves']['kicker'] && 'The Three Moves' !== $debrief_settings['moves']['kicker'] ) : ?>
			<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['moves']['kicker'] ); ?></p>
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
	</section>

	<?php $debrief_why_paragraphs = lunara_debrief_method_paragraphs( $debrief_settings['why']['body'] ); ?>
	<?php if ( $debrief_settings['why']['show'] && ( $debrief_why_paragraphs || '' !== $debrief_settings['why']['title'] ) ) : ?>
		<section class="lunara-debrief-why"<?php echo '' !== $debrief_settings['why']['title'] ? ' aria-labelledby="lunara-debrief-why-title"' : ''; ?> data-lunara-site-studio-section="why">
			<?php if ( '' !== $debrief_settings['why']['title'] ) : ?>
				<h2 id="lunara-debrief-why-title" class="lunara-debrief-section-title"><?php echo esc_html( $debrief_settings['why']['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $debrief_settings['why']['kicker'] && 'Why Three' !== $debrief_settings['why']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['why']['kicker'] ); ?></p>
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

	<?php if ( '' !== $debrief_content ) : ?>
		<section class="lunara-debrief-words" data-lunara-site-studio-section="desk">
			<?php if ( '' !== $debrief_settings['desk']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['desk']['kicker'] ); ?></p>
			<?php endif; ?>
			<div class="lunara-debrief-words-body">
				<?php echo $debrief_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor content through the_content filters. ?>
			</div>
		</section>
	<?php endif; ?>


	<?php if ( ! empty( $debrief_recent ) ) : ?>
		<section class="lunara-debrief-recent" aria-labelledby="lunara-debrief-recent-title" data-lunara-site-studio-section="recent">
			<h2 id="lunara-debrief-recent-title" class="lunara-debrief-section-title"><?php echo esc_html( '' !== $debrief_settings['recent']['title'] ? $debrief_settings['recent']['title'] : __( 'Recent Debriefs', 'lunara-film' ) ); ?></h2>
			<?php if ( '' !== $debrief_settings['recent']['kicker'] && 'Recent Debriefs' !== $debrief_settings['recent']['kicker'] ) : ?>
				<p class="lunara-debrief-kicker"><?php echo esc_html( $debrief_settings['recent']['kicker'] ); ?></p>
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

</div>

<?php
get_footer();
