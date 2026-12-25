<?php
/**
 * Read-only compatibility for Review metadata used by public renderers.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'lunara_get_review_display_meta' ) ) {
    /**
     * Read a scalar value without displaying an ACF field reference as content.
     *
     * Older Review fields share their underscored storage key with ACF's field
     * references. Only the exact reference for this field selects its actual,
     * nonunderscored ACF value. Ordinary legacy text remains authoritative.
     * Nothing is written back to either storage format.
     *
     * @param int    $post_id Review post ID.
     * @param string $key Underscored Review metadata key.
     * @return string
     */
    function lunara_get_review_display_meta( $post_id, $key ) {
        if ( class_exists( 'Lunara_Review_Metadata' ) ) {
            return Lunara_Review_Metadata::read( $post_id, $key );
        }

        $value = get_post_meta( $post_id, $key, true );
        if ( ! is_scalar( $value ) ) {
            return '';
        }

        $field_name = 0 === strpos( $key, '_lunara_' ) ? substr( $key, 1 ) : '';
        $reference  = 'field_' . $field_name;
        if ( '' !== $field_name && $reference === trim( (string) $value ) ) {
            $value = get_post_meta( $post_id, $field_name, true );
            if ( ! is_scalar( $value ) || $reference === trim( (string) $value ) ) {
                return '';
            }
        }

        return (string) $value;
    }
}

if ( ! function_exists( 'lunara_review_meta_is_field_reference' ) ) {
    /**
     * Whether a value is a field reference, or a web address made from one.
     *
     * The reference "field_lunara_review_hero_banner" is not content. A URL
     * sanitizer turns it into "http://field_lunara_review_hero_banner", which
     * is not content either. Text that only mentions a reference is content.
     *
     * @param mixed $value Stored or posted value.
     * @return bool
     */
    function lunara_review_meta_is_field_reference( $value ) {
        return is_scalar( $value ) && 1 === preg_match( '#^(?:https?://)?field_[a-z0-9_]+/?$#i', trim( (string) $value ) );
    }
}

if ( ! function_exists( 'lunara_get_review_editor_meta' ) ) {
    /**
     * Read a Review value for an edit-screen control. Never writes.
     *
     * A stored value that is not a field reference prints as it is stored.
     * A stale reference is resolved by Core's Lunara_Review_Metadata::read()
     * when Core is loaded, and is empty otherwise. The editor never sees a
     * reference as a value, so a save cannot store one.
     *
     * @param int    $post_id Review post ID.
     * @param string $key Underscored Review metadata key.
     * @return string
     */
    function lunara_get_review_editor_meta( $post_id, $key ) {
        $value = get_post_meta( $post_id, $key, true );
        if ( ! is_scalar( $value ) ) {
            return '';
        }
        if ( ! lunara_review_meta_is_field_reference( $value ) ) {
            return (string) $value;
        }

        $value = class_exists( 'Lunara_Review_Metadata' ) ? Lunara_Review_Metadata::read( $post_id, $key ) : '';

        return is_scalar( $value ) && ! lunara_review_meta_is_field_reference( $value ) ? (string) $value : '';
    }
}

if ( ! function_exists( 'lunara_career_context_field' ) ) {
    /**
     * The field that holds the newest third note of a Debrief.
     *
     * The rewrite of the reviews in September 2026 saved its third note only as
     * `_lunara_craft_mirror`. `_lunara_career_context` kept the note from before,
     * sometimes with the number of another film. The review from before the
     * rewrite is kept as well, with its Debrief at the end. A note that stands
     * in it is the older one. A note that an editor wrote later does not stand
     * in it, so it stays. Nothing is written back.
     *
     * @param int $post_id Review post ID.
     * @return string Metadata key.
     */
    function lunara_career_context_field( $post_id ) {
        $context = trim( lunara_get_review_display_meta( $post_id, '_lunara_career_context' ) );
        $mirror  = trim( lunara_get_review_display_meta( $post_id, '_lunara_craft_mirror' ) );
        if ( '' === $context ) {
            return '_lunara_craft_mirror';
        }
        if ( '' === $mirror || $mirror === $context ) {
            return '_lunara_career_context';
        }

        // Letters and digits only, because the older review has tags, entities and other quotation marks.
        $letters = static function ( $text ) {
            return is_string( $text ) ? (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
        };
        $context = $letters( $context );
        $before  = $letters( get_post_meta( $post_id, '_lunara_engine_prepush_backup', true ) );

        return '' !== $context && false !== strpos( $before, $context ) ? '_lunara_craft_mirror' : '_lunara_career_context';
    }
}
