<?php
/**
 * Critic Byline Archive — Lunara Film.
 *
 * Dedicated author template pairing the critic's masthead, headshot, bio,
 * affiliations, Letterboxd/social profiles, and verified archive totals with
 * a chronological index of published reviews and articles.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$author_obj  = get_queried_object();
$author_id   = ( is_object( $author_obj ) && isset( $author_obj->ID ) ) ? (int) $author_obj->ID : (int) get_query_var( 'author' );
$author_name = $author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
if ( '' === $author_name ) {
	$author_name = trim( wp_strip_all_tags( get_the_archive_title() ) );
}
if ( '' === $author_name ) {
	$author_name = __( 'Lunara Film Critic Archive', 'lunara-film' );
}

$editorial_sort = function_exists( 'lunara_get_editorial_archive_sort' ) ? lunara_get_editorial_archive_sort() : 'date_desc';
$pagination     = paginate_links(
	array(
		'add_args' => 'date_desc' === $editorial_sort ? false : array( 'sort' => $editorial_sort ),
	)
);
?>

<div class="lunara-author-profile-wrap">
	<?php
	if ( function_exists( 'lunara_render_press_critic_card' ) ) {
		echo lunara_render_press_critic_card(
			$author_id,
			array(
				'kicker'          => __( 'Critic Byline Archive', 'lunara-film' ),
				'is_page_heading' => true,
			)
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
	}
	?>
</div>

<?php
if ( function_exists( 'lunara_render_editorial_archive_shell' ) ) {
	echo lunara_render_editorial_archive_shell(
		array(
			'classes'          => 'lunara-editorial-archive-page lunara-author-archive-page',
			'kicker'           => __( 'Published Criticism & Reporting', 'lunara-film' ),
			'title'            => $author_name,
			'copy'             => '',
			'posts'            => function_exists( 'lunara_get_loop_posts' ) ? lunara_get_loop_posts() : array(),
			'current_sort'     => $editorial_sort,
			'pagination'       => $pagination,
			'source_label'     => __( 'Byline archive', 'lunara-film' ),
			'lead_rail_title'  => __( 'Recent Byline Entries', 'lunara-film' ),
			'lead_rail_copy'   => '',
			'run_title'        => __( 'Complete Byline Index', 'lunara-film' ),
			'run_copy'         => '',
			'empty_note_title' => __( 'Every review and dispatch filed under this byline appears here.', 'lunara-film' ),
			'empty_note_copy'  => '',
			'empty_title'      => __( 'No published entries are filed under this byline yet.', 'lunara-film' ),
		)
	); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside renderer.
}

get_footer();
