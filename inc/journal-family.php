<?php
/**
 * Journal public data and route adapters.
 *
 * Keeps canonical Foundation fields and taxonomies compatible with historical
 * Theme metadata without coupling presentation/query behavior to CPT ownership.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lunara_journal_field_has_value( $value ) {
	if ( null === $value || false === $value || '' === $value ) {
		return false;
	}

	return ! is_array( $value ) || ! empty( $value );
}

/**
 * The seven sub-fields of one Journal source row.
 *
 * @return string[]
 */
function lunara_journal_source_row_keys() {
	return array(
		'source_headline',
		'source_publication',
		'source_author',
		'source_url',
		'source_published_at',
		'source_reliability',
		'source_excerpt',
	);
}

/**
 * Shape a stored source value into a list of rows.
 *
 * Every row carries the seven sub-field keys. A row with no value is dropped.
 * One row stored on its own, without a wrapping list, counts as one row.
 *
 * @param mixed $stored Stored source value.
 * @return array<int,array<string,string>>
 */
function lunara_journal_normalize_source_rows( $stored ) {
	if ( ! is_array( $stored ) || empty( $stored ) ) {
		return array();
	}

	$keys = lunara_journal_source_row_keys();
	if ( array_intersect( $keys, array_keys( $stored ) ) ) {
		$stored = array( $stored );
	}

	$rows = array();
	foreach ( $stored as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$row       = array();
		$has_value = false;
		foreach ( $keys as $key ) {
			$value       = isset( $item[ $key ] ) && is_scalar( $item[ $key ] ) ? trim( (string) $item[ $key ] ) : '';
			$row[ $key ] = $value;
			if ( '' !== $value ) {
				$has_value = true;
			}
		}

		if ( $has_value ) {
			$rows[] = $row;
		}
	}

	return $rows;
}

/**
 * Source rows for a Journal entry, read from post meta only.
 *
 * Journal Foundation answers when it is active. Without it the theme reads
 * both stored shapes itself. A newer entry holds one array in
 * journal_source_items. An older entry holds a row count there, and one meta
 * row per sub-field named journal_source_items_{i}_{sub}.
 *
 * @param int $post_id Journal post ID.
 * @return array<int,array<string,string>>
 */
function lunara_get_journal_source_rows( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return array();
	}

	if ( class_exists( 'Lunara_Journal_Fields' ) && is_callable( array( 'Lunara_Journal_Fields', 'get' ) ) ) {
		return lunara_journal_normalize_source_rows( Lunara_Journal_Fields::get( $post_id, 'journal_source_items' ) );
	}

	$stored = get_post_meta( $post_id, 'journal_source_items', true );
	if ( is_array( $stored ) ) {
		return lunara_journal_normalize_source_rows( $stored );
	}

	if ( ! is_scalar( $stored ) || 1 !== preg_match( '/^\d+$/', (string) $stored ) ) {
		return array();
	}

	// Older shape: the parent key holds the row count.
	$count = min( (int) $stored, 50 );
	$rows  = array();
	for ( $index = 0; $index < $count; $index++ ) {
		$row = array();
		foreach ( lunara_journal_source_row_keys() as $key ) {
			$row[ $key ] = get_post_meta( $post_id, 'journal_source_items_' . $index . '_' . $key, true );
		}
		$rows[] = $row;
	}

	return lunara_journal_normalize_source_rows( $rows );
}

/**
 * Read one Journal field. Canonical Foundation key first, then legacy keys.
 *
 * Every value comes from post meta. Journal Foundation reads it when its field
 * class is loaded. The theme reads it directly otherwise. No field plugin is
 * called on either path.
 *
 * @param int             $post_id       Journal post ID.
 * @param string          $canonical_key Canonical field name, or '' for legacy keys only.
 * @param string|string[] $legacy_keys   Historical meta keys, tried in order.
 * @param mixed           $default       Returned when nothing holds a value.
 * @return mixed
 */
function lunara_get_journal_field_value( $post_id, $canonical_key, $legacy_keys = array(), $default = '' ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return $default;
	}

	$canonical_key = sanitize_key( (string) $canonical_key );
	if ( '' !== $canonical_key ) {
		if ( 'journal_source_items' === $canonical_key ) {
			$value = lunara_get_journal_source_rows( $post_id );
		} elseif ( class_exists( 'Lunara_Journal_Fields' ) && is_callable( array( 'Lunara_Journal_Fields', 'get' ) ) ) {
			$value = Lunara_Journal_Fields::get( $post_id, $canonical_key );
		} else {
			$value = get_post_meta( $post_id, $canonical_key, true );
		}

		if ( lunara_journal_field_has_value( $value ) ) {
			return $value;
		}
	}

	foreach ( (array) $legacy_keys as $legacy_key ) {
		$value = get_post_meta( $post_id, (string) $legacy_key, true );
		if ( lunara_journal_field_has_value( $value ) ) {
			return $value;
		}
	}

	return $default;
}

/**
 * Public image/source labels are opt-in, separate from private provenance.
 * An exact Exclusive kicker marks a Journal file; a typed required-credit
 * flag preserves an explicit attribution obligation on a post or attachment.
 * No ambient loop post or source/body keyword can opt a file in.
 */
function lunara_journal_should_show_public_credit( $post_id = 0, $attachment_id = 0 ) {
	$post_id       = absint( $post_id );
	$attachment_id = absint( $attachment_id );
	if ( $post_id && 'journal' !== get_post_type( $post_id ) ) {
		return false;
	}
	foreach ( array_filter( array( $post_id, $attachment_id ) ) as $object_id ) {
		if ( in_array( get_post_meta( $object_id, '_lunara_journal_public_credit_required', true ), array( true, 1, '1' ), true ) ) {
			return true;
		}
	}
	if ( ! $post_id ) {
		return false;
	}
	$kicker = lunara_get_journal_field_value( $post_id, 'journal_kicker', array( '_lunara_journal_kicker' ) );
	return is_scalar( $kicker ) && 'exclusive' === strtolower( trim( (string) $kicker ) );
}

function lunara_get_journal_source_items( $post_id ) {
	$items = lunara_get_journal_field_value( $post_id, 'journal_source_items', array(), array() );
	$out   = array();

	if ( is_array( $items ) ) {
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$normalized = array(
				'headline'    => sanitize_text_field( isset( $item['source_headline'] ) ? $item['source_headline'] : '' ),
				'publication' => sanitize_text_field( isset( $item['source_publication'] ) ? $item['source_publication'] : '' ),
				'author'      => sanitize_text_field( isset( $item['source_author'] ) ? $item['source_author'] : '' ),
				'url'         => esc_url_raw( isset( $item['source_url'] ) ? $item['source_url'] : '' ),
			);

			if ( array_filter( $normalized ) ) {
				$out[] = $normalized;
			}
		}
	}

	if ( ! empty( $out ) ) {
		return $out;
	}

	$legacy_name = lunara_get_journal_field_value(
		$post_id,
		'',
		array( '_lunara_journal_source_name', '_lunara_source_name', '_lunara_dispatch_source_label' )
	);
	$legacy_url  = lunara_get_journal_field_value(
		$post_id,
		'',
		array( '_lunara_journal_source_url', '_lunara_source_url', '_lunara_dispatch_source_url' )
	);

	if ( lunara_journal_field_has_value( $legacy_name ) || lunara_journal_field_has_value( $legacy_url ) ) {
		$out[] = array(
			'headline'    => '',
			'publication' => sanitize_text_field( (string) $legacy_name ),
			'author'      => '',
			'url'         => esc_url_raw( (string) $legacy_url ),
		);
	}

	return $out;
}

/**
 * Resolve an image-specific source name/URL pair without borrowing editorial
 * article provenance. Canonical URLs derive their own display host because
 * Foundation deliberately stores the image URL and credit, not an outlet name.
 *
 * @param int $post_id       Journal post ID.
 * @param int $attachment_id Featured image attachment ID.
 * @return array{name:string,url:string}
 */
function lunara_get_journal_image_source_pair( $post_id, $attachment_id ) {
	$post_id       = absint( $post_id );
	$attachment_id = absint( $attachment_id );
	$source_name   = '';
	$source_url    = trim( (string) lunara_get_journal_field_value( $post_id, 'journal_image_source_url' ) );

	if ( '' === $source_url ) {
		$image_source_pairs = array(
			array( $post_id, '_lunara_featured_image_source_name', '_lunara_featured_image_source_url' ),
			array( $post_id, '_lunara_image_source_name', '_lunara_image_source_url' ),
			array( $attachment_id, '_lunara_image_source_name', '_lunara_image_source_url' ),
			array( $attachment_id, '_lunara_dispatch_source_label', '_lunara_dispatch_source_url' ),
		);

		foreach ( $image_source_pairs as $image_source_pair ) {
			$pair_name = trim( (string) get_post_meta( $image_source_pair[0], $image_source_pair[1], true ) );
			$pair_url  = trim( (string) get_post_meta( $image_source_pair[0], $image_source_pair[2], true ) );

			if ( '' === $pair_name && '' === $pair_url ) {
				continue;
			}

			$source_name = $pair_name;
			$source_url  = $pair_url;
			break;
		}
	}

	if ( '' === $source_name && '' !== $source_url ) {
		$source_host = wp_parse_url( $source_url, PHP_URL_HOST );
		$source_name = $source_host
			? preg_replace( '/^www\./i', '', (string) $source_host )
			: __( 'Image source', 'lunara-film' );
	}

	return array(
		'name' => sanitize_text_field( (string) $source_name ),
		'url'  => esc_url_raw( (string) $source_url ),
	);
}

/**
 * Alt text for a Journal entry's lead image. The lead image is never shipped
 * as decorative: the canonical Foundation alt wins, then the attachment's own
 * alt, then its caption, and finally the entry it leads.
 *
 * @param int $post_id Journal post ID.
 * @return string
 */
function lunara_get_journal_hero_alt( $post_id ) {
	$post_id       = absint( $post_id );
	$attachment_id = absint( get_post_thumbnail_id( $post_id ) );
	$alt           = trim( (string) lunara_get_journal_field_value( $post_id, 'journal_image_alt' ) );

	if ( '' === $alt && $attachment_id ) {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
	}
	if ( '' === $alt && $attachment_id ) {
		$alt = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $attachment_id ) ) );
	}
	if ( '' === $alt ) {
		/* translators: %s: Journal entry title. */
		$alt = sprintf( __( 'Lead image for %s', 'lunara-film' ), html_entity_decode( wp_strip_all_tags( (string) get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	return $alt;
}

function lunara_get_journal_section_label( $post_id ) {
	$primary = lunara_get_journal_field_value( $post_id, 'journal_primary_section' );
	$term    = null;

	if ( $primary instanceof WP_Term ) {
		$term = $primary;
	} elseif ( is_array( $primary ) && isset( $primary['name'] ) ) {
		return sanitize_text_field( $primary['name'] );
	} elseif ( is_numeric( $primary ) ) {
		$term = get_term( absint( $primary ), 'journal_section' );
	}

	if ( $term instanceof WP_Term ) {
		return sanitize_text_field( $term->name );
	}

	$terms = get_the_terms( $post_id, 'journal_section' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return sanitize_text_field( $terms[0]->name );
	}

	$terms = get_the_terms( $post_id, 'journal_type' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return sanitize_text_field( $terms[0]->name );
	}

	return '';
}

function lunara_get_journal_primary_classification_terms( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id ) {
		return array();
	}

	$terms = get_the_terms( $post_id, 'journal_section' );
	if ( is_array( $terms ) && ! empty( $terms ) ) {
		return array_values( array_filter( $terms, static function ( $term ) {
			return $term instanceof WP_Term;
		} ) );
	}

	$terms = get_the_terms( $post_id, 'journal_type' );
	return is_array( $terms )
		? array_values( array_filter( $terms, static function ( $term ) {
			return $term instanceof WP_Term;
		} ) )
		: array();
}

function lunara_get_journal_related_tax_query( $post_id ) {
	$post_id           = absint( $post_id );
	$canonical_clauses = array();

	foreach ( array( 'journal_section', 'journal_topic' ) as $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) || empty( $terms ) ) {
			continue;
		}

		$term_ids = array_values( array_filter( array_map( 'absint', wp_list_pluck( $terms, 'term_id' ) ) ) );
		if ( empty( $term_ids ) ) {
			continue;
		}

		$canonical_clauses[] = array(
			'taxonomy' => $taxonomy,
			'field'    => 'term_id',
			'terms'    => $term_ids,
		);
	}

	if ( ! empty( $canonical_clauses ) ) {
		if ( count( $canonical_clauses ) > 1 ) {
			$canonical_clauses['relation'] = 'OR';
		}

		return $canonical_clauses;
	}

	$legacy_terms = get_the_terms( $post_id, 'journal_type' );
	if ( ! is_array( $legacy_terms ) || empty( $legacy_terms ) ) {
		return array();
	}

	$legacy_ids = array_values( array_filter( array_map( 'absint', wp_list_pluck( $legacy_terms, 'term_id' ) ) ) );
	if ( empty( $legacy_ids ) ) {
		return array();
	}

	return array(
		array(
			'taxonomy' => 'journal_type',
			'field'    => 'term_id',
			'terms'    => $legacy_ids,
		),
	);
}

function lunara_journal_has_section( $post_id ) {
	if ( lunara_journal_field_has_value( lunara_get_journal_field_value( $post_id, 'journal_primary_section' ) ) ) {
		return true;
	}

	$terms = get_the_terms( $post_id, 'journal_section' );
	if ( is_array( $terms ) && ! empty( $terms ) ) {
		return true;
	}

	$terms = get_the_terms( $post_id, 'journal_type' );
	return is_array( $terms ) && ! empty( $terms );
}

function lunara_journal_is_featured( $post_id ) {
	$priority = lunara_get_journal_field_value( $post_id, 'journal_priority' );
	if ( lunara_journal_field_has_value( $priority ) ) {
		return in_array( sanitize_key( (string) $priority ), array( 'high', 'breaking' ), true );
	}

	return '1' === (string) get_post_meta( $post_id, '_lunara_journal_featured', true );
}

function lunara_get_journal_kicker( $post_id = 0 ) {
	if ( ! $post_id ) {
		$post_id = get_the_ID();
	}

	$normalize_kicker = static function ( $label ) {
		$label = trim( (string) $label );
		if ( in_array( $label, array( 'News', 'Dispatch', 'Dispatches', 'Dispatches & Audio' ), true ) ) {
			return __( 'Journal', 'lunara-film' );
		}

		return $label;
	};

	$override = trim( (string) lunara_get_journal_field_value( $post_id, 'journal_kicker', '_lunara_journal_kicker' ) );
	if ( '' !== $override ) {
		return $normalize_kicker( $override );
	}

	$section_label = lunara_get_journal_section_label( $post_id );
	if ( '' !== $section_label ) {
		return $normalize_kicker( $section_label );
	}

	$customizer_default = trim( (string) get_theme_mod( 'lunara_post_signal_kicker_default', '' ) );
	if ( '' !== $customizer_default ) {
		return $normalize_kicker( $customizer_default );
	}

	return __( 'Journal', 'lunara-film' );
}

function lunara_get_journal_signal_note( $post_id = 0 ) {
	if ( ! $post_id ) {
		$post_id = get_the_ID();
	}

	$override = trim( (string) lunara_get_journal_field_value( $post_id, 'journal_deck', '_lunara_journal_signal_note' ) );
	if ( '' !== $override ) {
		return $override;
	}

	$terms = lunara_get_journal_primary_classification_terms( $post_id );
	if ( ! empty( $terms ) ) {
		$term_slug       = $terms[0]->slug;
		$mod_key         = 'lunara_post_signal_' . str_replace( '-', '_', $term_slug );
		$customizer_note = trim( (string) get_theme_mod( $mod_key, '' ) );
		if ( '' !== $customizer_note ) {
			return $customizer_note;
		}
	}

	return '';
}

/**
 * Return a bounded archive filter lane while preserving the active term even
 * when it falls outside the highest-count slice.
 *
 * @param string       $taxonomy    Journal taxonomy name.
 * @param int          $limit       Maximum ranked terms to request.
 * @param WP_Term|null $current_term Active taxonomy term, when applicable.
 * @return WP_Term[]
 */
function lunara_get_journal_archive_filter_terms( $taxonomy, $limit, $current_term = null ) {
	$taxonomy = sanitize_key( (string) $taxonomy );
	$limit    = max( 1, absint( $limit ) );

	if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $limit,
		)
	);

	if ( ! is_array( $terms ) || is_wp_error( $terms ) ) {
		$terms = array();
	} else {
		$terms = array_values( array_filter( $terms, static function ( $term ) {
			return $term instanceof WP_Term;
		} ) );
	}

	if ( $current_term instanceof WP_Term && $taxonomy === $current_term->taxonomy ) {
		$term_ids = array_map( 'absint', wp_list_pluck( $terms, 'term_id' ) );
		if ( ! in_array( absint( $current_term->term_id ), $term_ids, true ) ) {
			$terms[] = $current_term;
		}
	}

	return $terms;
}

function lunara_is_journal_archive_family() {
	return is_post_type_archive( 'journal' )
		|| is_tax( array( 'journal_section', 'journal_topic', 'journal_type' ) );
}

function lunara_journal_archive_family_body_classes( $classes ) {
	if ( is_tax( array( 'journal_section', 'journal_topic', 'journal_type' ) ) ) {
		$classes[] = 'post-type-archive-journal';
		$classes[] = 'lunara-journal-taxonomy-archive';
	}

	return array_values( array_unique( $classes ) );
}
add_filter( 'body_class', 'lunara_journal_archive_family_body_classes' );

/**
 * The address of the Journal archive being viewed.
 *
 * @return string The archive address, or '' when the request is not a Journal archive.
 */
function lunara_journal_archive_open_graph_url() {
	if ( is_post_type_archive( 'journal' ) ) {
		$url = get_post_type_archive_link( 'journal' );
	} elseif ( is_tax( array( 'journal_section', 'journal_topic', 'journal_type' ) ) ) {
		$url = get_term_link( get_queried_object() );
	} else {
		return '';
	}

	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	$paged = absint( get_query_var( 'paged' ) );
	if ( $paged > 1 ) {
		$url = get_pagenum_link( $paged, false );
		$url = is_string( $url ) ? strtok( $url, '?#' ) : '';
	}

	return (string) $url;
}

/**
 * Print the Open Graph tags of a Journal archive with the archive's own address.
 *
 * The parent theme's companion prints og:url from the first post of the loop.
 * On a Journal archive that is the newest entry, so a shared archive link
 * pointed at one entry. This wraps that one printer in place: while it runs,
 * an entry address resolves to the archive address. The printer keeps its
 * position in the head, and every other address lookup on the page is
 * untouched.
 */
function lunara_journal_archive_scope_open_graph_url() {
	global $wp_filter;

	$archive_url = lunara_journal_archive_open_graph_url();
	if ( '' === $archive_url || empty( $wp_filter['wp_head']->callbacks[1] ) ) {
		return;
	}

	foreach ( $wp_filter['wp_head']->callbacks[1] as $key => $registered ) {
		$printer = isset( $registered['function'] ) ? $registered['function'] : null;
		if (
			! is_array( $printer )
			|| ! isset( $printer[0], $printer[1] )
			|| ! is_object( $printer[0] )
			|| 'output_meta_tags' !== $printer[1]
			|| 'Blocksy\\OpenGraphMetaData' !== get_class( $printer[0] )
		) {
			continue;
		}

		$wp_filter['wp_head']->callbacks[1][ $key ]['function'] = static function () use ( $printer, $archive_url ) {
			$as_archive = static function () use ( $archive_url ) {
				return $archive_url;
			};

			add_filter( 'post_type_link', $as_archive, PHP_INT_MAX );
			try {
				call_user_func( $printer );
			} finally {
				remove_filter( 'post_type_link', $as_archive, PHP_INT_MAX );
			}
		};
	}
}
add_action( 'wp_head', 'lunara_journal_archive_scope_open_graph_url', 0 );
