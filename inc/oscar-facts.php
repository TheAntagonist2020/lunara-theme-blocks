<?php
/**
 * The Oscar facts: one fact beside one large still, then all of them as pictures, and one of them each day on the
 * front page of the Oscars.
 *
 * inc/frames.php writes them into a file with their colors. The scenes were chosen by eye
 * (inc/oscar-facts-scenes.php). A newer fact shows its own picture, or a still of the film that it is about.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_FACTS_TYPE = 'oscar_fact';
const LUNARA_FACTS_KIND = 'oscar_fact_category';

/** A longer fact shows its first sentence in large letters, and the others below it in small ones. */
const LUNARA_FACTS_LONG = 230;

/* ------------------------------------------------------------- What the list holds ---- */

/** @return array<int,array<string,mixed>> Every published fact, the newest first, by post ID. */
function lunara_oscar_facts_rows() {
	$posts = get_posts(
		array(
			'post_type'    => LUNARA_FACTS_TYPE,
			'post_status'  => 'publish',
			'numberposts'  => -1,
			'has_password' => false,
			'orderby'      => 'date',
			'order'        => 'DESC',
		)
	);
	return array_column( array_map( 'lunara_oscar_fact_row', $posts ), null, 'id' );
}

/**
 * One fact.
 *
 * @param WP_Post $post Fact.
 * @return array{id:int,url:string,title:string,text:string,more:string[],mark:string,hook:string,cuts:array<int,array<string,mixed>>}
 *         `title` for the tab, `text` in large letters, `mark` the words of it that shine, `hook` its short name on the
 *         wall of all facts.
 */
function lunara_oscar_fact_row( $post ) {
	$scenes = lunara_oscar_fact_scenes( $post );
	$more   = array_map( static function ( $text ) { return trim( str_replace( '*', '', $text ) ); }, lunara_connect_films_paragraphs( $post ) );
	$text   = (string) array_shift( $more );
	if ( $more || mb_strlen( $text ) > LUNARA_FACTS_LONG ) {
		$parts = preg_split( '/(?<=[.!?])\s+(?=\p{Lu})/u', $text, 2 );
		$text  = $parts[0];
		$more  = array_merge( array_slice( $parts, 1 ), $more );
	}
	$title = lunara_oscar_fact_plain_title( $post );
	$text  = '' !== $text ? $text : $title;
	return array(
		'id'    => $post->ID,
		'url'   => wp_make_link_relative( get_permalink( $post ) ),
		'title' => '…' === mb_substr( $title, -1 ) ? $text : $title, // The titles of the first facts were cut.
		'text'  => $text,
		'more'  => $more,
		'mark'  => '' !== $scenes['mark'] && false !== strpos( $text, $scenes['mark'] ) ? $scenes['mark'] : '',
		'hook'  => '' !== $scenes['hook'] ? $scenes['hook'] : wp_trim_words( $title, 8, '…' ),
		'cuts'  => $scenes['cuts'],
	);
}

/** @return string The title of a fact as plain text. */
function lunara_oscar_fact_plain_title( $post ) {
	return trim( str_replace( '*', '', html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

/**
 * The scenes of a fact.
 *
 * @param WP_Post $post Fact.
 * @return array{hook:string,mark:string,cuts:array<int,array{still:string,x:float,y:float,tt:string,year:int,film:string}>}
 */
function lunara_oscar_fact_scenes( $post ) {
	static $chosen = null;
	$chosen = $chosen ?? require __DIR__ . '/oscar-facts-scenes.php';
	$row    = $chosen[ $post->ID ] ?? array();
	$cuts   = array();
	foreach ( array_slice( $row, 2 ) as $scene ) {
		list( $tt, $still, $x, $y, $year, $film ) = explode( ' ', $scene, 6 );
		$still = 'poster' === $still ? lunara_frames_poster( $tt ) : array( 'still' => $still, 'x' => (float) $x, 'y' => (float) $y );
		if ( $still ) {
			$cuts[] = $still + array( 'tt' => $tt, 'year' => (int) $year, 'film' => $film );
		}
	}
	return array( 'hook' => $row[0] ?? '', 'mark' => $row[1] ?? '', 'cuts' => $cuts ? $cuts : lunara_oscar_fact_own_scene( $post ) );
}

/**
 * The picture of a fact that nobody chose scenes for: its own one when an editor approved it, else the scene or the
 * poster of the film that the fact is about. For a person it is the film that the ledger shows for them.
 *
 * @param WP_Post $post Fact.
 * @return array<int,array<string,mixed>> One scene, or none.
 */
function lunara_oscar_fact_own_scene( $post ) {
	$own   = lunara_home_oscar_artwork( 'facts', $post->ID );
	$still = array();
	$tt    = '';
	$film  = '';
	$year  = 0;
	if ( $own['has_image'] ) {
		$art   = lunara_calls_upload( $own['image_id'] );
		$still = $art && $art['ratio'] >= 1.2 && $art['width'] >= 1000 ? lunara_frames_still( array( 'x' => $own['focal_x'] / 100, 'y' => $own['focal_y'] / 100 ) + $art ) : array();
	}
	if ( ! $still && class_exists( 'AAT_Film_Stills' ) && preg_match( '#/oscars/[a-z-]+/((?:tt|nm|co)\d+)/?#', lunara_resolve_oscar_fact_ledger_url( $post->ID ), $id ) ) {
		$tt    = AAT_Film_Stills::of( $id[1] )['film'] ?? ( 'tt' === substr( $id[1], 0, 2 ) ? $id[1] : '' );
		$still = '' !== $tt ? lunara_frames_film_still( $tt ) : array();
		global $wpdb;
		$stats = '' !== $tt ? $wpdb->get_row( $wpdb->prepare( "SELECT label, first_ceremony FROM {$wpdb->prefix}aat_entity_stats WHERE entity_id = %s", $tt ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB -- a table of the ledger, one time in a build.
		$film  = $stats ? html_entity_decode( $stats['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '';
		$year  = $stats ? 1927 + (int) $stats['first_ceremony'] : 0;
	}
	return $still ? array( $still + array( 'tt' => $tt, 'year' => $year, 'film' => $film ) ) : array();
}

/**
 * The colors of a fact: the ground from the scene with the most color, and some colors of each scene.
 *
 * @param array<int,array<string,mixed>>    $cuts  Its scenes.
 * @param array<string,array<string,mixed>> $known Still => lunara_still_colors().
 * @return array<string,mixed> lunara_frames_look() without the shares.
 */
function lunara_oscar_fact_look( $cuts, $known ) {
	$looks = array_values( array_intersect_key( $known, array_flip( array_column( $cuts, 'still' ) ) ) );
	$best  = array();
	$some  = array();
	foreach ( $looks as $colors ) {
		$best = ! $best || $colors['strength'] > $best['strength'] ? $colors : $best;
		arsort( $colors['shares'] );
		foreach ( array_slice( array_keys( $colors['shares'] ), 0, max( 1, intdiv( 6, count( $looks ) ) ) ) as $n ) {
			$some[] = $colors['colors'][ $n ];
		}
	}
	$look = lunara_frames_look( $best );
	if ( count( $looks ) > 1 ) {
		$look['c'] = array_slice( $some, 0, 6 );
	}
	unset( $look['p'] );
	return $look;
}

/* ------------------------------------------------------------- The pages ---- */

/** @return array<string,mixed> The fact of today, by the clock of the site. Each day has another one. */
function lunara_oscar_fact_of_day() {
	$facts = array_values( lunara_frames_list( 'facts' ) );
	$count = count( $facts );
	$day   = (int) floor( ( time() + (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) / DAY_IN_SECONDS );
	return $count ? $facts[ $day * ( $count % 17 ? 17 : 13 ) % $count ] : array(); // The step leads through all of them. assets/js/lunara-facts.js counts the same way.
}

/** @return string A fact with its words that shine. */
function lunara_oscar_fact_words( $fact ) {
	$at = '' !== $fact['mark'] ? strpos( $fact['text'], $fact['mark'] ) : false;
	if ( false === $at ) {
		return '<em>' . esc_html( $fact['text'] ) . '</em>';
	}
	return '<span>' . esc_html( substr( $fact['text'], 0, $at ) ) . '</span><em>' . esc_html( $fact['mark'] ) . '</em><span>' . esc_html( substr( $fact['text'], $at + strlen( $fact['mark'] ) ) ) . '</span>';
}

/** @return string The class that a fact with many words needs: its letters are smaller. As in assets/js/lunara-facts.js. */
function lunara_oscar_fact_size( $fact ) {
	$long = mb_strlen( $fact['text'] );
	return $long > 175 ? ' is-long' : ( $long > 118 ? ' is-middle' : '' );
}

/** @return string The films of a fact, each with the way to its page in the ledger. */
function lunara_oscar_fact_films( $fact ) {
	$html = '';
	foreach ( array_column( array_filter( $fact['cuts'], static function ( $cut ) { return '' !== $cut['tt']; } ), 'film', 'tt' ) as $tt => $film ) {
		$html .= '<a href="' . esc_url( home_url( '/oscars/title/' . $tt . '/' ) ) . '">' . esc_html( $film ) . '</a>';
	}
	return $html;
}

/** @return string What a fact shows, as words for a reader who does not see it. */
function lunara_oscar_fact_alt( $fact ) {
	return implode( ', ', array_unique( array_filter( array_column( $fact['cuts'], 'film' ) ) ) );
}

/**
 * One fact on its large still, and all facts as pictures below it.
 *
 * @return string
 */
function lunara_render_oscar_facts() {
	$all    = lunara_frames_list( 'facts' );
	$single = is_singular( LUNARA_FACTS_TYPE );
	$kind   = is_tax( LUNARA_FACTS_KIND ) ? get_queried_object() : null;
	$list   = $kind ? array_intersect_key( $all, array_flip( wp_list_pluck( lunara_get_loop_posts(), 'ID' ) ) ) : $all;
	$fact   = $single ? $all[ get_queried_object_id() ] : ( $kind ? reset( $list ) : lunara_oscar_fact_of_day() );
	$home   = (string) get_post_type_archive_link( LUNARA_FACTS_TYPE );
	if ( ! $fact ) {
		return '';
	}
	$ids   = array_keys( $list );
	$count = count( $ids );
	$at    = array_search( $fact['id'], $ids, true );
	$tag   = $single ? 'h1' : 'p';
	$steps = array( array( 'prev', __( 'The fact before', 'lunara-film' ), 'M15 4.5 7.5 12l7.5 7.5', $at - 1 ), array( 'next', __( 'The next fact', 'lunara-film' ), 'M9 4.5 16.5 12 9 19.5', $at + 1 ) );

	ob_start();
	?>
	<div id="primary" class="lunara-frames lunara-frames-facts"<?php echo lunara_frames_data( 'facts', array( 'facts' => lunara_frames_file( 'facts' ), 'at' => (string) $fact['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<section class="lunara-frames-fact-stage<?php echo $fact['bright'] ? ' is-bright' : ''; ?>" style="<?php echo esc_attr( lunara_frames_tone( $fact ) ); ?>">
			<div class="lunara-frames-scene"><?php echo lunara_frames_face( $fact['cuts'], count( $fact['cuts'] ) > 3 ? '(min-width: 1000px) 75vh, 60vw' : '(min-width: 1000px) max(62vw, 150vh), 100vw', lunara_oscar_fact_alt( $fact ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></div>
			<div class="lunara-frames-fact-words">
				<?php if ( $single ) : ?>
					<p class="lunara-frames-fact-head"><a href="<?php echo esc_url( $home ); ?>"><?php esc_html_e( 'Oscar facts', 'lunara-film' ); ?></a></p>
				<?php else : ?>
					<h1 class="lunara-frames-fact-head"><?php echo esc_html( $kind ? $kind->name : __( 'Oscar facts', 'lunara-film' ) ); ?></h1>
				<?php endif; ?>
				<<?php echo esc_html( $tag ); ?> class="lunara-frames-fact-text<?php echo esc_attr( lunara_oscar_fact_size( $fact ) ); ?>"><?php echo lunara_oscar_fact_words( $fact ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></<?php echo esc_html( $tag ); ?>>
				<div class="lunara-frames-fact-more"<?php echo $fact['more'] ? '' : ' hidden'; ?>><p><?php echo implode( '</p><p>', array_map( 'esc_html', $fact['more'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each one is escaped. ?></p></div>
				<p class="lunara-frames-fact-links"><?php echo lunara_oscar_fact_films( $fact ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></p>
				<?php if ( $count > 1 ) : ?>
					<nav class="lunara-frames-fact-foot" aria-label="<?php esc_attr_e( 'Other facts', 'lunara-film' ); ?>">
						<?php foreach ( $steps as $step ) : ?>
							<a href="<?php echo esc_url( $list[ $ids[ ( $step[3] + $count ) % $count ] ]['url'] ); ?>" rel="<?php echo esc_attr( $step[0] ); ?>" aria-label="<?php echo esc_attr( $step[1] ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="is-line" d="<?php echo esc_attr( $step[2] ); ?>"/></svg></a>
						<?php endforeach; ?>
						<?php /* translators: 1: place of a fact, 2: number of facts. */ ?>
						<span class="lunara-frames-fact-count"><?php echo esc_html( sprintf( __( '%1$s of %2$s', 'lunara-film' ), number_format_i18n( $at + 1 ), number_format_i18n( $count ) ) ); ?></span>
					</nav>
				<?php endif; ?>
			</div>
		</section>
		<h2 class="lunara-frames-unseen"><?php echo esc_html( $kind ? $kind->name : __( 'All facts', 'lunara-film' ) ); ?></h2>
		<?php echo lunara_oscar_facts_cards( $list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
		<?php if ( $kind ) : ?>
			<?php /* translators: %s: number of facts. */ ?>
			<p class="lunara-frames-fact-all"><a href="<?php echo esc_url( $home ); ?>"><?php echo esc_html( sprintf( __( 'All %s facts', 'lunara-film' ), number_format_i18n( count( $all ) ) ) ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Facts as pictures with their short names. Some pictures are larger, and no row has a gap.
 *
 * @param array<int,array<string,mixed>> $facts Facts.
 * @return string
 */
function lunara_oscar_facts_cards( $facts ) {
	$sizes = array();
	foreach ( array( 2, 3, 4, 6 ) as $columns ) { // On a phone, a tablet, a computer and a large screen.
		$sizes[ $columns ] = lunara_oscar_facts_sizes( count( $facts ), $columns );
	}
	$html = '';
	foreach ( array_values( $facts ) as $n => $fact ) {
		$class = $fact['bright'] ? ' is-bright' : '';
		$wide  = array();
		foreach ( $sizes as $columns => $kinds ) {
			$class           .= '' !== $kinds[ $n ] ? ' is-' . $columns . '-' . $kinds[ $n ] : '';
			$wide[ $columns ] = (int) ceil( 100 / $columns * ( 'big' === $kinds[ $n ] ? 2.3 : ( 'wide' === $kinds[ $n ] ? 2 : 1 ) ) ); // The picture of a big card is higher than 16:9.
		}
		$wide[2] = '' !== $sizes[2][ $n ] ? 59 : 37; // A phone has 3 points for each one of these, and 2 are enough for a card.
		$html   .= sprintf(
			'<a class="lunara-frames-fact-card%s" href="%s" data-fact="%d" style="%s"><span class="lunara-frames-fact-picture">%s</span><span class="lunara-frames-fact-hook">%s</span></a>',
			esc_attr( $class ),
			esc_url( $fact['url'] ),
			$fact['id'],
			esc_attr( lunara_frames_tone( $fact ) ),
			$fact['cuts'] ? lunara_frames_face( $fact['cuts'], vsprintf( '(min-width: 1700px) %4$dvw, (min-width: 1100px) %3$dvw, (min-width: 700px) %2$dvw, %1$dvw', $wide ), '', false ) : '',
			esc_html( $fact['hook'] )
		);
	}
	return '<div class="lunara-frames-fact-index">' . $html . '</div>';
}

/**
 * Which pictures of a grid are larger, so that its last row is full.
 *
 * @param int $count   Pictures.
 * @param int $columns Columns.
 * @return string[] For each one 'big' (2 columns and 2 rows), 'wide' (2 columns), or ''.
 */
function lunara_oscar_facts_sizes( $count, $columns ) {
	$most  = max( 1, (int) round( $count / 8 ) );
	$tries = array();
	for ( $big = 0; $big <= ( $columns > 2 ? $most + 1 : 0 ); $big++ ) {
		for ( $wide = 0; $wide <= $most + 2; $wide++ ) {
			if ( 0 === ( $count + 3 * $big + $wide ) % $columns ) {
				$tries[] = array( $columns > 2 ? 2 * abs( $big - $most ) + $wide : abs( $wide - $most ), $big, $wide );
			}
		}
	}
	usort( $tries, static function ( $one, $two ) { return $one[0] <=> $two[0]; } );
	foreach ( $tries as list( , $big, $wide ) ) {
		for ( $late = 0; $late < 3; $late++ ) { // The larger ones stand far from each other. A little later is a second try.
			$kinds = array_fill( 0, $count, '' );
			$sum   = $big + $wide;
			$beat  = (int) ceil( $sum / max( 1, $wide ) );
			for ( $n = 0; $n < $sum; $n++ ) {
				$kinds[ min( $count - 1, (int) floor( ( $n + .3 * $late ) * $count / $sum ) ) ] = $n % $beat === 1 % $beat && count( array_keys( $kinds, 'wide', true ) ) < $wide ? 'wide' : 'big';
			}
			$sum_of = static function ( $kind ) use ( &$kinds ) { return count( array_keys( $kinds, $kind, true ) ); };
			while ( $sum_of( 'big' ) > $big ) {
				$kinds[ max( array_keys( $kinds, 'big', true ) ) ] = $sum_of( 'wide' ) < $wide ? 'wide' : '';
			}
			if ( $big === $sum_of( 'big' ) && $wide === $sum_of( 'wide' ) && lunara_oscar_facts_is_full( $kinds, $columns ) ) {
				return $kinds;
			}
		}
	}
	return array_fill( 0, $count, '' );
}

/** @return bool Whether a grid of these sizes has no hole. It places them as `grid-auto-flow: dense` does. */
function lunara_oscar_facts_is_full( $kinds, $columns ) {
	$used = array();
	$last = 0;
	foreach ( $kinds as $kind ) {
		$fields = array( 0 );
		if ( '' !== $kind ) {
			$fields = 'big' === $kind ? array( 0, 1, $columns, $columns + 1 ) : array( 0, 1 );
		}
		for ( $at = 0; ; $at++ ) {
			$own = array_flip( array_map( static function ( $field ) use ( $at ) { return $at + $field; }, $fields ) );
			if ( ( '' === $kind || $at % $columns < $columns - 1 ) && ! array_intersect_key( $own, $used ) ) {
				break;
			}
		}
		$used += $own;
		$last  = max( $last, max( array_keys( $own ) ) );
	}
	return count( $used ) === $columns * ( intdiv( $last, $columns ) + 1 );
}

/**
 * The fact of the day, as a band for the front page of the Oscars.
 *
 * @return string '' before the first build.
 */
function lunara_render_oscar_fact_of_day() {
	$fact = lunara_oscar_fact_of_day();
	if ( ! $fact ) {
		return '';
	}
	ob_start();
	?>
	<section class="lunara-frames lunara-frames-day<?php echo $fact['bright'] ? ' is-bright' : ''; ?>" aria-labelledby="lunara-frames-day"<?php echo lunara_frames_data( 'day', array( 'facts' => lunara_frames_file( 'facts' ), 'at' => (string) $fact['id'], 'clock' => (string) get_option( 'gmt_offset' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> style="<?php echo esc_attr( lunara_frames_tone( $fact ) ); ?>">
		<div class="lunara-frames-day-words">
			<h2 id="lunara-frames-day"><?php esc_html_e( 'Fact of the day', 'lunara-film' ); ?></h2>
			<p class="lunara-frames-day-text<?php echo esc_attr( lunara_oscar_fact_size( $fact ) ); ?>"><?php echo lunara_oscar_fact_words( $fact ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></p>
			<p class="lunara-frames-day-foot">
				<button type="button" hidden><?php esc_html_e( 'Another fact', 'lunara-film' ); ?></button>
				<?php /* translators: %s: number of facts. */ ?>
				<a href="<?php echo esc_url( (string) get_post_type_archive_link( LUNARA_FACTS_TYPE ) ); ?>"><?php echo esc_html( sprintf( __( 'All %s facts', 'lunara-film' ), number_format_i18n( count( lunara_frames_list( 'facts' ) ) ) ) ); ?></a>
			</p>
		</div>
		<div class="lunara-frames-scene"><?php echo lunara_frames_face( $fact['cuts'], count( $fact['cuts'] ) > 3 ? '(min-width: 1000px) 420px, 60vw' : '(min-width: 1000px) min(64vw, 860px), 100vw', lunara_oscar_fact_alt( $fact ), false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></div>
	</section>
	<?php
	return (string) ob_get_clean();
}
