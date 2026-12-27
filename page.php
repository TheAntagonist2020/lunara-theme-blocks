<?php
/**
 * Lunara Film — Generic Page Template
 *
 * @package Lunara_Film
 * @version 3.0.0
 */

get_header();

// 5.0.0: the page's own blocks are its layout (inc/page-canvas.php).
if ( function_exists( 'lunara_page_canvas_is_active' ) && lunara_page_canvas_is_active( get_queried_object_id() ) ) {
    the_post();
    echo '<div id="primary" class="site-main ' . ( lunara_scenes_are_marked( lunara_page_canvas_content( get_the_ID() ) ) ? 'lunara-scenes-page' : 'lunara-archive-page' ) . '">' . lunara_render_page_canvas( get_the_ID(), 'lunara-page-single' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
    get_footer();
    return;
}

// 5.20.0: words that an editor marked with films stand beside their stills (inc/page-scenes-films.php).
if ( lunara_scenes_are_marked( get_post_field( 'post_content', get_queried_object_id() ) ) ) {
    the_post();
    echo '<div id="primary" class="site-main lunara-scenes-page">' . lunara_render_scene_page( get_the_title(), (string) apply_filters( 'the_content', get_the_content() ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- editor content through the_content filters, and a title that is escaped.
    get_footer();
    return;
}
?>

<div id="primary" class="site-main lunara-archive-page">
    <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class( 'lunara-page-single' ); ?>>
            <section class="lunara-home-section lunara-archive-hero">
                <div class="lunara-container">
                    <h1 class="lunara-archive-hero-title"><?php the_title(); ?></h1>
                </div>
            </section>
            <section class="lunara-home-section lunara-page-content">
                <div class="lunara-container">
                    <div class="entry-content">
                        <?php the_content(); ?>
                    </div>
                </div>
            </section>
        </article>
    <?php endwhile; ?>
</div>

<?php
get_footer();
