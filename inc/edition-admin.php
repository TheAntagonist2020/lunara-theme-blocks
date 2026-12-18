<?php
/**
 * Lunara Film: the owner switch for editions.
 *
 * Screen: Appearance > Edition (capability "manage_options"). The owner sees
 * which design is live, which page types have a 2027 template, a preview
 * link, and two buttons: "Make the 2027 edition live" and "Back to classic".
 *
 * The saved switch is the theme mod "lunara_edition" (see inc/edition.php).
 * Only lunara_edition_set() writes it. That function fires the action
 * "lunara_edition_switched" with the old and the new value. It clears no
 * cache: stored pages expire on their own (see docs/EDITION-2027.md,
 * "Cache behaviour").
 *
 * This file prints nothing on a public page. It adds hooks for the admin
 * screen, for the POST action and for the admin bar only.
 *
 * Full guide: docs/EDITION-2027.md, "The owner switch".
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 1. The one writer
 * ---------------------------------------------------------------------- */

/**
 * Save the edition switch. The only function that writes it.
 *
 * It checks the value against lunara_edition_names(), writes the theme mod
 * (it removes the mod for "classic"), and fires "lunara_edition_switched"
 * with the old and the new value when the value changed.
 *
 * It does not check a capability or a readiness rule: the caller does that
 * (see lunara_edition_admin_process_switch()). It never clears a cache.
 *
 * @param mixed $edition "classic" or "2027".
 * @return bool False for an unknown value. Nothing is written then.
 */
function lunara_edition_set( $edition ) {
	$edition = is_scalar( $edition ) ? (string) $edition : '';
	if ( ! in_array( $edition, lunara_edition_names(), true ) ) {
		return false;
	}

	$old = lunara_edition_saved();

	if ( 'classic' === $edition ) {
		remove_theme_mod( 'lunara_edition' );
	} else {
		set_theme_mod( 'lunara_edition', $edition );
	}

	if ( $old !== $edition ) {
		/**
		 * The saved edition changed.
		 *
		 * @param string $old The edition before the change.
		 * @param string $new The edition after the change.
		 */
		do_action( 'lunara_edition_switched', $old, $edition );
	}

	return true;
}

/**
 * Keep the time and the user of the last change, in one option.
 *
 * The option is not autoloaded: only the Edition screen reads it.
 *
 * @param string $old The edition before the change.
 * @param string $new The edition after the change.
 */
function lunara_edition_record_flip( $old, $new ) {
	update_option(
		'lunara_edition_last_flip',
		array(
			'time' => time(),
			'user' => (int) get_current_user_id(),
			'from' => (string) $old,
			'to'   => (string) $new,
		),
		false
	);
}
add_action( 'lunara_edition_switched', 'lunara_edition_record_flip', 10, 2 );

/**
 * The record of the last change.
 *
 * @return array{time:int,user:int,from:string,to:string}|array{} Empty when the switch never changed.
 */
function lunara_edition_last_flip() {
	$record = get_option( 'lunara_edition_last_flip', array() );
	if ( ! is_array( $record ) || empty( $record['time'] ) || ! isset( $record['from'], $record['to'] ) ) {
		return array();
	}

	return array(
		'time' => (int) $record['time'],
		'user' => isset( $record['user'] ) ? (int) $record['user'] : 0,
		'from' => (string) $record['from'],
		'to'   => (string) $record['to'],
	);
}

/* -------------------------------------------------------------------------
 * 2. Readiness
 * ---------------------------------------------------------------------- */

/**
 * The templates that need an edition file before the edition can go live.
 *
 * The default is every template of the route table. The filter
 * "lunara_edition_required_templates" can shorten the list. An answer that is
 * not a list keeps the full list.
 *
 * @param string $edition The edition.
 * @return array<int,string> Template names, such as "single-review.php".
 */
function lunara_edition_required_templates( $edition = '2027' ) {
	$all      = array_map( 'basename', array_map( 'strval', array_keys( lunara_edition_route_table() ) ) );
	$filtered = apply_filters( 'lunara_edition_required_templates', $all, (string) $edition );
	if ( ! is_array( $filtered ) ) {
		return $all;
	}

	$required = array();
	foreach ( $filtered as $name ) {
		$name = is_scalar( $name ) ? basename( (string) $name ) : '';
		if ( '' !== $name && ! in_array( $name, $required, true ) ) {
			$required[] = $name;
		}
	}

	return $required;
}

/** True when the stylesheet assets/css/lunara-edition-<sheet>.css exists. */
function lunara_edition_admin_sheet_exists( $sheet ) {
	return is_file( rtrim( get_stylesheet_directory(), '/\\' ) . '/assets/css/lunara-edition-' . sanitize_key( (string) $sheet ) . '.css' );
}

/** The plain name of a page type (a sheet slug of the route table). */
function lunara_edition_admin_group_label( $slug ) {
	$labels = array(
		'home'    => __( 'Home', 'lunara-film' ),
		'reviews' => __( 'Reviews lists', 'lunara-film' ),
		'review'  => __( 'One review', 'lunara-film' ),
		'journal' => __( 'Journal lists', 'lunara-film' ),
		'article' => __( 'Journal stories and posts', 'lunara-film' ),
		'oscars'  => __( 'Oscars portal', 'lunara-film' ),
		'utility' => __( 'Search, pages and other views', 'lunara-film' ),
	);

	return isset( $labels[ $slug ] ) ? $labels[ $slug ] : (string) $slug;
}

/** The plain name of one template. An unknown template shows its file name. */
function lunara_edition_admin_template_label( $name ) {
	$labels = array(
		'front-page.php'               => __( 'Home page', 'lunara-film' ),
		'home.php'                     => __( 'Posts list', 'lunara-film' ),
		'archive-review.php'           => __( 'Reviews list', 'lunara-film' ),
		'page-reviews.php'             => __( 'Reviews page', 'lunara-film' ),
		'taxonomy-lunara_director.php' => __( 'Reviews of one director', 'lunara-film' ),
		'single-review.php'            => __( 'A review', 'lunara-film' ),
		'archive-journal.php'          => __( 'Journal front page', 'lunara-film' ),
		'taxonomy-journal_section.php' => __( 'Journal section', 'lunara-film' ),
		'taxonomy-journal_topic.php'   => __( 'Journal topic', 'lunara-film' ),
		'taxonomy-journal_type.php'    => __( 'Journal story type', 'lunara-film' ),
		'page-news.php'                => __( 'News page (old address)', 'lunara-film' ),
		'single-journal.php'           => __( 'A Journal story', 'lunara-film' ),
		'single.php'                   => __( 'A post', 'lunara-film' ),
		'page-oscars.php'              => __( 'Oscars portal', 'lunara-film' ),
		'search.php'                   => __( 'Search results', 'lunara-film' ),
		'404.php'                      => __( 'Page not found', 'lunara-film' ),
		'page.php'                     => __( 'A page', 'lunara-film' ),
		'index.php'                    => __( 'Fallback view', 'lunara-film' ),
		'archive.php'                  => __( 'Date and author lists', 'lunara-film' ),
		'category.php'                 => __( 'Category list', 'lunara-film' ),
		'page-debrief.php'             => __( 'The Debrief page', 'lunara-film' ),
		'page-about.php'               => __( 'About page', 'lunara-film' ),
		'archive-movie.php'            => __( 'Film index', 'lunara-film' ),
		'single-movie.php'             => __( 'A film page', 'lunara-film' ),
		'archive-person.php'           => __( 'Talent index', 'lunara-film' ),
		'single-person.php'            => __( 'A talent page', 'lunara-film' ),
		'template-lunara-hub.php'      => __( 'Hub page template', 'lunara-film' ),
	);

	return isset( $labels[ $name ] ) ? $labels[ $name ] : (string) $name;
}

/** The plain name of an edition, for a sentence. */
function lunara_edition_admin_edition_label( $edition ) {
	return 'classic' === $edition
		? __( 'classic design', 'lunara-film' )
		/* translators: %s: the edition name, such as 2027. */
		: sprintf( __( '%s edition', 'lunara-film' ), (string) $edition );
}

/**
 * Two facts about the Oscars Ledger plugin.
 *
 * "answers": the plugin answers the filter "lunara_edition_plugin_template"
 * for one of its own page templates (the sample is its entity page).
 * "styles": the plugin reports stylesheets for the edition.
 *
 * @param string $edition The edition.
 * @return array{active:bool,answers:bool,styles:bool}
 */
function lunara_edition_admin_ledger_facts( $edition = '2027' ) {
	$has_dir = defined( 'AAT_PLUGIN_DIR' );
	$sample  = $has_dir ? rtrim( (string) constant( 'AAT_PLUGIN_DIR' ), '/\\' ) . '/templates/entity-page.php' : '';
	$answer  = '' !== $sample ? apply_filters( 'lunara_edition_plugin_template', false, $sample, (string) $edition ) : false;

	return array(
		'active'  => $has_dir || class_exists( 'Academy_Awards_Table', false ),
		'answers' => true === $answer || ( is_string( $answer ) && '' !== sanitize_key( $answer ) ),
		'styles'  => lunara_edition_ledger_ready( (string) $edition ),
	);
}

/**
 * The readiness of an edition: every template of the route table, by page type.
 *
 * A template is "ready" when the router finds an edition file for it (the
 * same test as the router: lunara_edition_has_template()). A template that is
 * not ready shows the classic design.
 *
 * @param string $edition The edition.
 * @return array{
 *     shell:bool,
 *     base_sheet:bool,
 *     total:int,
 *     ready:int,
 *     groups:array<string,array{label:string,sheet:bool,templates:array<string,array{label:string,ready:bool,required:bool}>}>,
 *     ledger:array{active:bool,answers:bool,styles:bool}
 * }
 */
function lunara_edition_readiness( $edition = '2027' ) {
	$edition  = (string) $edition;
	$required = lunara_edition_required_templates( $edition );
	$groups   = array();
	$total    = 0;
	$ready    = 0;

	foreach ( array_keys( lunara_edition_route_table() ) as $name ) {
		$name = basename( (string) $name );
		$slug = lunara_edition_slug_for_template( $name );
		if ( ! isset( $groups[ $slug ] ) ) {
			$groups[ $slug ] = array(
				'label'     => lunara_edition_admin_group_label( $slug ),
				'sheet'     => lunara_edition_admin_sheet_exists( $slug ),
				'templates' => array(),
			);
		}

		$is_ready = lunara_edition_has_template( $name, $edition );
		++$total;
		if ( $is_ready ) {
			++$ready;
		}

		$groups[ $slug ]['templates'][ $name ] = array(
			'label'    => lunara_edition_admin_template_label( $name ),
			'ready'    => $is_ready,
			'required' => in_array( $name, $required, true ),
		);
	}

	return array(
		'shell'      => lunara_edition_has_shell( $edition ),
		'base_sheet' => lunara_edition_admin_sheet_exists( 'base' ),
		'total'      => $total,
		'ready'      => $ready,
		'groups'     => $groups,
		'ledger'     => lunara_edition_admin_ledger_facts( $edition ),
	);
}

/**
 * The reasons why an edition cannot go live now. Empty when it can.
 *
 * - The header or the footer file of the edition is missing.
 * - The base stylesheet is missing.
 * - A required template has no edition file.
 * - The stylesheet of a page type with a required template is missing.
 * - The Oscars Ledger plugin is active, but cannot print the edition. Its
 *   pages would keep the classic design next to the new one. The plugin
 *   release comes first (see docs/EDITION-2027.md, "Release checklist").
 *
 * "classic" never has a reason: the way back is always open.
 *
 * @param string $edition The edition.
 * @return array<int,array{kind:string,item:string,text:string}>
 */
function lunara_edition_flip_blockers( $edition = '2027' ) {
	$edition = (string) $edition;
	if ( 'classic' === $edition ) {
		return array();
	}

	$state    = lunara_edition_readiness( $edition );
	$blockers = array();

	if ( ! $state['shell'] ) {
		$blockers[] = array(
			'kind' => 'shell',
			'item' => 'header.php',
			'text' => __( 'The header or the footer of the edition is missing.', 'lunara-film' ),
		);
	}
	if ( ! $state['base_sheet'] ) {
		$blockers[] = array(
			'kind' => 'sheet',
			'item' => 'base',
			'text' => __( 'The base stylesheet of the edition is missing.', 'lunara-film' ),
		);
	}

	$found = array();
	foreach ( $state['groups'] as $slug => $group ) {
		$needs_sheet = false;
		foreach ( $group['templates'] as $name => $row ) {
			if ( ! $row['required'] ) {
				continue;
			}
			$found[]     = $name;
			$needs_sheet = true;
			if ( ! $row['ready'] ) {
				$blockers[] = array(
					'kind' => 'template',
					'item' => $name,
					/* translators: 1: plain page name, 2: template file name. */
					'text' => sprintf( __( '%1$s (%2$s) has no template in the edition.', 'lunara-film' ), $row['label'], $name ),
				);
			}
		}
		if ( $needs_sheet && ! $group['sheet'] ) {
			$blockers[] = array(
				'kind' => 'sheet',
				'item' => (string) $slug,
				/* translators: 1: plain page type, 2: stylesheet file name. */
				'text' => sprintf( __( '%1$s: the stylesheet %2$s is missing.', 'lunara-film' ), $group['label'], 'lunara-edition-' . $slug . '.css' ),
			);
		}
	}

	// A required name that the route table does not hold can never be ready.
	foreach ( array_diff( lunara_edition_required_templates( $edition ), $found ) as $name ) {
		$blockers[] = array(
			'kind' => 'template',
			'item' => (string) $name,
			/* translators: %s: template file name. */
			'text' => sprintf( __( '%s is required, but the route table does not know it.', 'lunara-film' ), (string) $name ),
		);
	}

	if ( $state['ledger']['active'] && ( ! $state['ledger']['answers'] || ! $state['ledger']['styles'] ) ) {
		$blockers[] = array(
			'kind' => 'ledger',
			'item' => 'oscars-ledger',
			'text' => __( 'The Oscars Ledger plugin cannot show the edition yet. Install the new plugin version first.', 'lunara-film' ),
		);
	}

	return $blockers;
}

/* -------------------------------------------------------------------------
 * 3. The POST action
 * ---------------------------------------------------------------------- */

/**
 * The address of the Edition screen.
 *
 * @param array<string,string> $args Extra query values (step, lunara_edition_notice).
 * @return string
 */
function lunara_edition_admin_url( $args = array() ) {
	$query = array( 'page' => 'lunara-edition' );
	foreach ( (array) $args as $key => $value ) {
		$key = sanitize_key( (string) $key );
		if ( '' !== $key && 'page' !== $key && is_scalar( $value ) ) {
			$query[ $key ] = sanitize_key( (string) $value );
		}
	}

	return admin_url( 'themes.php?' . http_build_query( $query, '', '&' ) );
}

/**
 * Decide one switch request and make the change.
 *
 * Order: capability, nonce, known value, readiness, change. A request for
 * "classic" skips the readiness rule. The function returns the address for
 * the redirect. A refused capability or nonce ends the request (wp_die).
 *
 * @param array<string,mixed> $post The POST fields.
 * @return string The address of the Edition screen, with a notice code.
 */
function lunara_edition_admin_process_switch( $post ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die(
			esc_html__( 'You do not have permission to change the edition.', 'lunara-film' ),
			esc_html__( 'Not allowed', 'lunara-film' ),
			array( 'response' => 403 )
		);
		return '';
	}

	check_admin_referer( 'lunara_edition_switch' );

	$post = is_array( $post ) ? $post : array();
	$ask  = isset( $post['lunara_edition_to'] ) && is_string( $post['lunara_edition_to'] ) ? sanitize_key( wp_unslash( $post['lunara_edition_to'] ) ) : '';

	if ( ! in_array( $ask, lunara_edition_names(), true ) ) {
		return lunara_edition_admin_url( array( 'lunara_edition_notice' => 'unknown' ) );
	}

	if ( 'classic' !== $ask && array() !== lunara_edition_flip_blockers( $ask ) ) {
		return lunara_edition_admin_url(
			array(
				'step'                  => 'confirm',
				'lunara_edition_notice' => 'blocked',
			)
		);
	}

	$old = lunara_edition_saved();
	if ( ! lunara_edition_set( $ask ) ) {
		return lunara_edition_admin_url( array( 'lunara_edition_notice' => 'unknown' ) );
	}

	return lunara_edition_admin_url( array( 'lunara_edition_notice' => $old === $ask ? 'unchanged' : 'switched' ) );
}

/** admin-post.php?action=lunara_edition_switch. Signed-in users only. */
function lunara_edition_admin_handle_switch() {
	// The capability and the nonce are checked in lunara_edition_admin_process_switch().
	$url = lunara_edition_admin_process_switch( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	wp_safe_redirect( '' !== $url ? $url : lunara_edition_admin_url() );
	exit;
}
add_action( 'admin_post_lunara_edition_switch', 'lunara_edition_admin_handle_switch' );

/* -------------------------------------------------------------------------
 * 4. The screen
 * ---------------------------------------------------------------------- */

/** Appearance > Edition. */
function lunara_edition_admin_menu() {
	add_theme_page(
		__( 'Lunara Film edition', 'lunara-film' ),
		__( 'Edition', 'lunara-film' ),
		'manage_options',
		'lunara-edition',
		'lunara_edition_admin_render'
	);
}
add_action( 'admin_menu', 'lunara_edition_admin_menu' );

/**
 * The stylesheet of the screen. No other admin page loads it.
 *
 * @param string $hook The page hook of the current admin page.
 */
function lunara_edition_admin_enqueue( $hook ) {
	if ( 'appearance_page_lunara-edition' !== $hook || ! function_exists( 'lunara_resolve_theme_asset' ) ) {
		return;
	}

	$style = lunara_resolve_theme_asset( 'assets/css/lunara-edition-admin.css' );
	if ( ! empty( $style['uri'] ) ) {
		wp_enqueue_style( 'lunara-edition-admin', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	}
}
add_action( 'admin_enqueue_scripts', 'lunara_edition_admin_enqueue' );

/** The address of the Jetpack Boost screen, or '' when Jetpack Boost is not active. */
function lunara_edition_admin_boost_url() {
	return defined( 'JETPACK_BOOST_VERSION' ) ? admin_url( 'admin.php?page=jetpack-boost' ) : '';
}

/** Print the sentence that tells the owner where to regenerate the critical CSS. */
function lunara_edition_admin_print_boost_step() {
	$boost = lunara_edition_admin_boost_url();

	echo esc_html__( 'Regenerate the Jetpack Boost critical CSS. Jetpack Boost made it from the other design. In wp-admin, open Jetpack > Boost. In the part "Critical CSS", select "Regenerate".', 'lunara-film' );
	if ( '' !== $boost ) {
		echo ' <a href="' . esc_url( $boost ) . '">' . esc_html__( 'Open Jetpack Boost', 'lunara-film' ) . '</a>';
	} else {
		echo ' ' . esc_html__( 'Jetpack Boost is not active on this site, so this step does not apply here.', 'lunara-film' );
	}
}

/**
 * Print one form that asks for an edition. It holds the nonce.
 *
 * @param string $edition The edition to ask for.
 * @param string $label   The button text.
 * @param string $class   The button classes.
 */
function lunara_edition_admin_print_switch_form( $edition, $label, $class = 'button' ) {
	echo '<form class="lunara-edition-admin__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="lunara_edition_switch">';
	echo '<input type="hidden" name="lunara_edition_to" value="' . esc_attr( $edition ) . '">';
	wp_nonce_field( 'lunara_edition_switch' );
	echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button>';
	echo '</form>';
}

/**
 * The time of a change in the site's own format and time zone.
 *
 * @param int $time Unix time.
 * @return string
 */
function lunara_edition_admin_time( $time ) {
	$format = trim( (string) get_option( 'date_format', 'j F Y' ) ) . ', ' . trim( (string) get_option( 'time_format', 'H:i' ) );
	$text   = (string) wp_date( $format, (int) $time );
	$zone   = function_exists( 'wp_timezone_string' ) ? (string) wp_timezone_string() : '';

	return '' !== $zone ? $text . ' (' . $zone . ')' : $text;
}

/** Print the steps that follow a change. */
function lunara_edition_admin_print_follow_up( $to ) {
	echo '<ol class="lunara-edition-admin__steps">';
	if ( 'classic' === $to ) {
		echo '<li>' . esc_html__( 'Wait 5 minutes. Stored pages expire on their own. Then every visitor sees the classic design. Do not clear a cache.', 'lunara-film' ) . '</li>';
	} else {
		echo '<li>' . esc_html__( 'Wait 5 minutes. Stored pages expire on their own. Then every visitor sees the new design. Do not clear a cache.', 'lunara-film' ) . '</li>';
	}
	echo '<li>';
	lunara_edition_admin_print_boost_step();
	echo '</li>';
	echo '<li>' . esc_html__( 'Open the site in a private browser window. Look at Home, the Reviews list, one review, the Journal and the Oscars pages.', 'lunara-film' ) . '</li>';
	if ( 'classic' !== $to ) {
		echo '<li>' . esc_html__( 'To go back, select "Back to classic" on this screen. The classic design returns within 5 minutes. Then regenerate the critical CSS again.', 'lunara-film' ) . '</li>';
	}
	echo '</ol>';
}

/**
 * Print the notice for the result of the last request.
 *
 * The code comes from the address. It only chooses a sentence; every fact in
 * the sentence comes from the saved state.
 *
 * @param string $code  switched, unchanged, unknown or blocked.
 * @param string $saved The saved edition.
 */
function lunara_edition_admin_print_notice( $code, $saved ) {
	$flip = lunara_edition_last_flip();

	if ( 'switched' === $code && array() !== $flip && $flip['to'] === $saved ) {
		echo '<div class="notice notice-success"><p><strong>';
		if ( 'classic' === $saved ) {
			echo esc_html__( 'The classic design is live again.', 'lunara-film' );
		} else {
			/* translators: %s: the edition name in a sentence, such as "2027 edition". */
			echo esc_html( sprintf( __( 'The %s is live.', 'lunara-film' ), lunara_edition_admin_edition_label( $saved ) ) );
		}
		echo '</strong> ';
		/* translators: %s: date and time. */
		echo esc_html( sprintf( __( 'Time of the change: %s.', 'lunara-film' ), lunara_edition_admin_time( $flip['time'] ) ) );
		echo ' ' . esc_html__( 'Do the steps under "After the last change" now.', 'lunara-film' );
		echo '</p></div>';
	} elseif ( 'unchanged' === $code ) {
		echo '<div class="notice notice-info"><p>';
		/* translators: %s: the edition name in a sentence. */
		echo esc_html( sprintf( __( 'Nothing changed. The %s was live already.', 'lunara-film' ), lunara_edition_admin_edition_label( $saved ) ) );
		echo '</p></div>';
	} elseif ( 'unknown' === $code ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'The request named an edition that does not exist. Nothing changed.', 'lunara-film' ) . '</p></div>';
	}
}

/** The Edition screen. */
function lunara_edition_admin_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to open this screen.', 'lunara-film' ) );
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These two values only choose what the screen shows.
	$step = isset( $_GET['step'] ) && is_string( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
	$code = isset( $_GET['lunara_edition_notice'] ) && is_string( $_GET['lunara_edition_notice'] ) ? sanitize_key( wp_unslash( $_GET['lunara_edition_notice'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$target   = '2027';
	$saved    = lunara_edition_saved();
	$state    = lunara_edition_readiness( $target );
	$blockers = lunara_edition_flip_blockers( $target );

	echo '<div class="wrap lunara-edition-admin">';
	echo '<div class="lunara-edition-admin__band"><span class="lunara-edition-admin__name">LUNARA FILM</span><h1>' . esc_html__( 'Edition', 'lunara-film' ) . '</h1></div>';
	echo '<hr class="wp-header-end">';

	if ( 'confirm' === $step && $target !== $saved ) {
		lunara_edition_admin_render_confirm( $target, $saved, $blockers, 'blocked' === $code );
		echo '</div>';
		return;
	}

	lunara_edition_admin_print_notice( $code, $saved );
	lunara_edition_admin_render_main( $target, $saved, $state, $blockers );
	echo '</div>';
}

/**
 * The confirmation step, or the refusal when the edition is not ready.
 *
 * @param string $target   The edition that would go live.
 * @param string $saved    The saved edition.
 * @param array  $blockers See lunara_edition_flip_blockers().
 * @param bool   $refused  True when the server refused a request just now.
 */
function lunara_edition_admin_render_confirm( $target, $saved, $blockers, $refused ) {
	$name = lunara_edition_admin_edition_label( $target );

	if ( array() !== $blockers ) {
		echo '<div class="notice notice-error inline"><p><strong>';
		/* translators: %s: the edition name in a sentence. */
		echo esc_html( sprintf( $refused ? __( 'The change was refused. The %s cannot go live yet.', 'lunara-film' ) : __( 'The %s cannot go live yet.', 'lunara-film' ), $name ) );
		echo '</strong> ';
		/* translators: %s: the edition name in a sentence. */
		echo esc_html( sprintf( __( 'Nothing changed. Visitors see the %s.', 'lunara-film' ), lunara_edition_admin_edition_label( $saved ) ) );
		echo '</p></div>';

		echo '<h2>' . esc_html__( 'What is not ready', 'lunara-film' ) . '</h2>';
		echo '<ul class="lunara-edition-admin__list">';
		foreach ( $blockers as $blocker ) {
			echo '<li>' . esc_html( $blocker['text'] ) . '</li>';
		}
		echo '</ul>';
		echo '<p>' . esc_html__( 'A page without a template in the edition would keep the classic design. The site would then show two designs at the same time. For that reason the change stays closed until each part is ready.', 'lunara-film' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( lunara_edition_admin_url() ) . '">' . esc_html__( 'Back to the Edition screen', 'lunara-film' ) . '</a></p>';

		return;
	}

	/* translators: %s: the edition name in a sentence. */
	echo '<h2>' . esc_html( sprintf( __( 'Make the %s live?', 'lunara-film' ), $name ) ) . '</h2>';
	echo '<p>' . esc_html__( 'Read these 4 points first.', 'lunara-film' ) . '</p>';
	echo '<ol class="lunara-edition-admin__steps">';
	echo '<li>' . esc_html__( 'Every visitor gets the new design within 5 minutes.', 'lunara-film' ) . '</li>';
	echo '<li>' . esc_html__( 'Stored pages expire on their own. You do not clear a cache.', 'lunara-film' ) . '</li>';
	echo '<li>';
	echo esc_html__( 'After the change, do this one task:', 'lunara-film' ) . ' ';
	lunara_edition_admin_print_boost_step();
	echo '</li>';
	echo '<li>' . esc_html__( 'To go back, open Appearance > Edition and select "Back to classic". The classic design returns within 5 minutes. No file changes and no content changes.', 'lunara-film' ) . '</li>';
	echo '</ol>';

	echo '<div class="lunara-edition-admin__actions">';
	/* translators: %s: the edition name in a sentence. */
	lunara_edition_admin_print_switch_form( $target, sprintf( __( 'Yes, make the %s live', 'lunara-film' ), $name ), 'button button-primary' );
	echo '<a class="button" href="' . esc_url( lunara_edition_admin_url() ) . '">' . esc_html__( 'Cancel', 'lunara-film' ) . '</a>';
	echo '</div>';
}

/**
 * The main view: the live design, the actions and the readiness table.
 *
 * @param string $target   The edition that can go live.
 * @param string $saved    The saved edition.
 * @param array  $state    See lunara_edition_readiness().
 * @param array  $blockers See lunara_edition_flip_blockers().
 */
function lunara_edition_admin_render_main( $target, $saved, $state, $blockers ) {
	$name    = lunara_edition_admin_edition_label( $target );
	$flip    = lunara_edition_last_flip();
	$classic = $state['total'] - $state['ready'];

	// What is live.
	echo '<h2>' . esc_html__( 'What visitors see now', 'lunara-film' ) . '</h2>';
	echo '<p class="lunara-edition-admin__live">';
	/* translators: %s: the edition name in a sentence, in bold. */
	printf( esc_html__( 'Visitors see the %s.', 'lunara-film' ), '<strong>' . esc_html( lunara_edition_admin_edition_label( $saved ) ) . '</strong>' );
	echo '</p>';

	if ( 'classic' !== $saved && $classic > 0 ) {
		echo '<div class="notice notice-warning inline"><p>';
		/* translators: %d: a number of page templates. */
		echo esc_html( sprintf( _n( '%d page template has no version in the edition. That page shows the classic design.', '%d page templates have no version in the edition. Those pages show the classic design.', $classic, 'lunara-film' ), $classic ) );
		echo '</p></div>';
	}

	if ( array() !== $flip ) {
		$user = $flip['user'] > 0 ? get_userdata( $flip['user'] ) : false;
		echo '<p>';
		echo esc_html(
			sprintf(
				/* translators: 1: date and time, 2: user name, 3: edition before, 4: edition after. */
				__( 'Last change: %1$s, by %2$s. Before: %3$s. After: %4$s.', 'lunara-film' ),
				lunara_edition_admin_time( $flip['time'] ),
				$user && isset( $user->display_name ) ? (string) $user->display_name : __( 'an unknown user', 'lunara-film' ),
				lunara_edition_admin_edition_label( $flip['from'] ),
				lunara_edition_admin_edition_label( $flip['to'] )
			)
		);
		echo '</p>';
	} else {
		echo '<p>' . esc_html__( 'The switch has not changed yet.', 'lunara-film' ) . '</p>';
	}

	// Actions.
	echo '<h2>' . esc_html__( 'Actions', 'lunara-film' ) . '</h2>';
	echo '<div class="lunara-edition-admin__actions">';
	echo '<a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( add_query_arg( lunara_edition_query_arg(), $target, home_url( '/' ) ) ) . '">';
	/* translators: %s: the edition name in a sentence. */
	echo esc_html( sprintf( __( 'Preview the %s', 'lunara-film' ), $name ) );
	echo '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'lunara-film' ) . '</span></a>';
	if ( $target !== $saved ) {
		echo '<a class="button button-primary" href="' . esc_url( lunara_edition_admin_url( array( 'step' => 'confirm' ) ) ) . '">';
		/* translators: %s: the edition name in a sentence. */
		echo esc_html( sprintf( __( 'Make the %s live', 'lunara-film' ), $name ) );
		echo '</a>';
	}
	lunara_edition_admin_print_switch_form( 'classic', __( 'Back to classic', 'lunara-film' ), 'classic' === $saved ? 'button' : 'button button-primary' );
	echo '</div>';
	echo '<ul class="lunara-edition-admin__list">';
	echo '<li>' . esc_html__( 'The preview opens in a new tab. Only a signed-in administrator sees it. Visitors see no change.', 'lunara-film' ) . '</li>';
	if ( $target !== $saved ) {
		echo '<li>' . esc_html__( '"Make the 2027 edition live" first shows what happens. Nothing changes until you confirm.', 'lunara-film' ) . '</li>';
	}
	echo '<li>' . esc_html__( '"Back to classic" works at each moment. It changes one setting. It deletes nothing.', 'lunara-film' ) . '</li>';
	echo '</ul>';

	if ( array() !== $flip ) {
		echo '<h2>' . esc_html__( 'After the last change', 'lunara-film' ) . '</h2>';
		lunara_edition_admin_print_follow_up( $flip['to'] );
	}

	// Readiness.
	/* translators: %s: the edition name in a sentence. */
	echo '<h2>' . esc_html( sprintf( __( 'Is the %s ready?', 'lunara-film' ), $name ) ) . '</h2>';
	echo '<p>';
	/* translators: 1: number of ready templates, 2: number of all templates. */
	echo esc_html( sprintf( __( '%1$d of %2$d page templates are ready.', 'lunara-film' ), $state['ready'], $state['total'] ) );
	echo ' ';
	if ( array() === $blockers ) {
		echo esc_html__( 'The edition can go live.', 'lunara-film' );
	} else {
		/* translators: %d: a number of parts. */
		echo esc_html( sprintf( _n( 'The edition cannot go live yet: %d part is not ready.', 'The edition cannot go live yet: %d parts are not ready.', count( $blockers ), 'lunara-film' ), count( $blockers ) ) );
	}
	echo '</p>';
	echo '<p>' . esc_html__( '"Ready" means that the page has a template in the edition. "Classic" means that the page still shows the classic design, also in the preview.', 'lunara-film' ) . '</p>';

	echo '<table class="widefat striped lunara-edition-admin__table">';
	echo '<thead><tr>';
	echo '<th scope="col">' . esc_html__( 'Page', 'lunara-film' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Template file', 'lunara-film' ) . '</th>';
	echo '<th scope="col">' . esc_html__( 'Status', 'lunara-film' ) . '</th>';
	echo '</tr></thead><tbody>';
	foreach ( $state['groups'] as $slug => $group ) {
		echo '<tr class="lunara-edition-admin__group"><th scope="colgroup" colspan="3">' . esc_html( $group['label'] );
		echo ' <span class="lunara-edition-admin__sheet">';
		/* translators: %s: stylesheet file name. */
		echo esc_html( sprintf( $group['sheet'] ? __( 'Stylesheet %s: present', 'lunara-film' ) : __( 'Stylesheet %s: missing', 'lunara-film' ), 'lunara-edition-' . $slug . '.css' ) );
		echo '</span></th></tr>';
		foreach ( $group['templates'] as $file => $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( $row['label'] ) . '</td>';
			echo '<td><code>' . esc_html( $file ) . '</code></td>';
			echo '<td class="' . esc_attr( $row['ready'] ? 'lunara-edition-admin__ready' : 'lunara-edition-admin__classic' ) . '">';
			echo esc_html( $row['ready'] ? __( 'Ready', 'lunara-film' ) : __( 'Classic', 'lunara-film' ) );
			if ( ! $row['required'] ) {
				echo ' <span class="lunara-edition-admin__note">' . esc_html__( '(not required to go live)', 'lunara-film' ) . '</span>';
			}
			echo '</td>';
			echo '</tr>';
		}
	}
	echo '</tbody></table>';

	// The plugin.
	echo '<h3>' . esc_html__( 'Oscars Ledger plugin', 'lunara-film' ) . '</h3>';
	if ( ! $state['ledger']['active'] ) {
		echo '<p>' . esc_html__( 'The Oscars Ledger plugin is not active on this site.', 'lunara-film' ) . '</p>';
	} else {
		echo '<p>' . esc_html__( 'The plugin prints the film, person, category and ceremony pages of the Oscars Ledger. It must know the edition before the edition goes live.', 'lunara-film' ) . '</p>';
		echo '<table class="widefat striped lunara-edition-admin__table">';
		echo '<thead><tr><th scope="col">' . esc_html__( 'Check', 'lunara-film' ) . '</th><th scope="col">' . esc_html__( 'Answer', 'lunara-film' ) . '</th></tr></thead><tbody>';
		$facts = array(
			array( __( 'The plugin tells the theme that its pages can use the edition', 'lunara-film' ), $state['ledger']['answers'] ),
			array( __( 'The plugin has its stylesheets for the edition', 'lunara-film' ), $state['ledger']['styles'] ),
		);
		foreach ( $facts as $fact ) {
			echo '<tr><td>' . esc_html( $fact[0] ) . '</td>';
			echo '<td class="' . esc_attr( $fact[1] ? 'lunara-edition-admin__ready' : 'lunara-edition-admin__classic' ) . '">' . esc_html( $fact[1] ? __( 'Yes', 'lunara-film' ) : __( 'No', 'lunara-film' ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/* -------------------------------------------------------------------------
 * 5. The admin bar
 * ---------------------------------------------------------------------- */

/**
 * Add a link to the Edition screen under the admin-bar item of the edition
 * layer (lunara_edition_admin_bar_node(), admin_bar_menu 90).
 *
 * @param WP_Admin_Bar $admin_bar The admin bar.
 */
function lunara_edition_admin_bar_screen_link( $admin_bar ) {
	if ( ! is_object( $admin_bar ) || ! method_exists( $admin_bar, 'get_node' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! $admin_bar->get_node( 'lunara-edition' ) ) {
		return;
	}

	$admin_bar->add_node(
		array(
			'parent' => 'lunara-edition',
			'id'     => 'lunara-edition-screen',
			'title'  => __( 'Edition screen: make live or go back', 'lunara-film' ),
			'href'   => esc_url( lunara_edition_admin_url() ),
		)
	);
}
add_action( 'admin_bar_menu', 'lunara_edition_admin_bar_screen_link', 91 );
