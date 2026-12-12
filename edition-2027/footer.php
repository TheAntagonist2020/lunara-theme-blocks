<?php
/**
 * Edition 2027: the site footer and the end of the document.
 *
 * TEMPORARY SHELL: replaced by Foundation Part B.
 *
 * The classic footer.php hands over to this file on an edition route. The
 * footer reads the same Site Studio data as the classic footer: the three
 * link columns, their headings and the copyright name.
 *
 * The final footer must keep these parts: the closing </main>, the marker
 * data-lunara-site-studio-section="footer", and wp_footer().
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ed_columns = function_exists( 'lunara_site_studio_footer_navigation_resolved_columns' ) ? (array) lunara_site_studio_footer_navigation_resolved_columns() : array();

// The saved text prints as it is. A saved blank stays blank, as in the classic footer.
$ed_headings  = array();
$ed_copyright = get_theme_mod( 'lunara_footer_copyright', 'Lunara Film' );
$ed_copyright = is_scalar( $ed_copyright ) ? trim( (string) $ed_copyright ) : 'Lunara Film';
if ( function_exists( 'lunara_site_studio_footer_spec' ) ) {
	$ed_spec = lunara_site_studio_footer_spec();
	foreach ( isset( $ed_spec['columns'] ) ? (array) $ed_spec['columns'] : array() as $ed_key => $ed_field ) {
		$ed_raw                 = get_theme_mod( $ed_field['mod'], $ed_field['default'] );
		$ed_headings[ $ed_key ] = is_scalar( $ed_raw ) ? trim( (string) $ed_raw ) : '';
	}
}

// The Privacy link prints once. A column that already has it wins.
$ed_privacy_url = (string) get_privacy_policy_url();
foreach ( $ed_columns as $ed_items ) {
	foreach ( (array) $ed_items as $ed_item ) {
		if ( '' !== $ed_privacy_url && isset( $ed_item['url'] ) && rtrim( (string) $ed_item['url'], '/' ) === rtrim( $ed_privacy_url, '/' ) ) {
			$ed_privacy_url = '';
		}
	}
}

?>
</main>
<?php // TEMPORARY SHELL: replaced by Foundation Part B. ?>
<footer class="ed-footer ed-footer--temporary" data-lunara-site-studio-section="footer">
	<div class="ed-wrap">
		<?php if ( array_filter( $ed_columns ) ) : ?>
		<nav class="ed-footer__cols" aria-label="<?php esc_attr_e( 'Footer navigation', 'lunara-film' ); ?>">
			<?php foreach ( $ed_columns as $ed_key => $ed_items ) : ?>
				<?php
				if ( ! $ed_items ) {
					continue;
				}
				?>
				<div class="ed-footer__col">
					<?php if ( ! empty( $ed_headings[ $ed_key ] ) ) : ?>
						<h2 class="ed-label"><?php echo esc_html( $ed_headings[ $ed_key ] ); ?></h2>
					<?php endif; ?>
					<ul>
						<?php foreach ( (array) $ed_items as $ed_item ) : ?>
							<?php if ( ! empty( $ed_item['label'] ) && ! empty( $ed_item['url'] ) ) : ?>
								<li><a href="<?php echo esc_url( $ed_item['url'] ); ?>"><?php echo esc_html( $ed_item['label'] ); ?></a></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>
		<div class="ed-footer__legal">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $ed_copyright ); ?></p>
			<?php if ( '' !== $ed_privacy_url ) : ?>
				<ul>
					<li><a href="<?php echo esc_url( $ed_privacy_url ); ?>"><?php esc_html_e( 'Privacy', 'lunara-film' ); ?></a></li>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
