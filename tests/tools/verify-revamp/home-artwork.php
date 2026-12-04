<?php
// Run in the disposable combined installation, after the theme has booted.
if ( PHP_SAPI !== 'cli' || ! defined( 'LUNARA_SMOKE_DB' ) || 'combined' !== LUNARA_SMOKE_DB || ! function_exists( 'smoke_check' ) ) {
    exit( 1 );
}
$attachment = wp_insert_attachment( array(
    'post_title'     => 'Archive door still',
    'post_status'    => 'inherit',
    'post_mime_type' => 'image/jpeg',
) );
smoke_check( 0 < $attachment, 'Local attachment created' );
$base = '2026/12/door-still.jpg';
update_post_meta( $attachment, '_wp_attached_file', $base );
wp_update_attachment_metadata( $attachment, array(
    'width'  => 1600,
    'height' => 900,
    'file'   => $base,
    'sizes'  => array(
        'small'  => array( 'file' => 'door-still-320x180.jpg', 'width' => 320, 'height' => 180, 'mime-type' => 'image/jpeg' ),
        'medium' => array( 'file' => 'door-still-480x270.jpg', 'width' => 480, 'height' => 270, 'mime-type' => 'image/jpeg' ),
    ),
) );
$src = wp_get_attachment_url( $attachment );
$native_html = lunara_home_front_door_door_still( $src, $attachment );
$native_tag = new WP_HTML_Tag_Processor( $native_html );
smoke_check( $native_tag->next_tag( 'img' ) && 'lazy' === $native_tag->get_attribute( 'loading' ), 'Native cover still remains lazy' );
smoke_check( false !== strpos( (string) $native_tag->get_attribute( 'srcset' ), '480w' ), 'WordPress emits registered attachment sizes' );
smoke_check( lunara_image_sizes_for( 'front-door' ) === $native_tag->get_attribute( 'sizes' ), 'Native cover attachment uses its measured crop width' );
$other_html = wp_get_attachment_image( $attachment, 'full', false, array( 'loading' => 'lazy', 'sizes' => '252px' ) );
$other_tag = new WP_HTML_Tag_Processor( $other_html );
smoke_check( $other_tag->next_tag( 'img' ) && 'auto, 252px' === $other_tag->get_attribute( 'sizes' ), 'Other lazy attachments keep WordPress auto-sizing' );
