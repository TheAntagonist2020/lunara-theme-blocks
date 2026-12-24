<?php
/**
 * The night of the Oscars (5.8.0): Lunara Film taps the winners, and every
 * ballot scores.
 *
 * The screen stands under Oscar Picks and is made for a phone: a race opens on
 * its names, and one tap sets the winner. Another name replaces it, and a tie
 * has a button of its own. Until the show begins the screen is for practice, and
 * the server takes no winner.
 *
 * Readers' pages ask for the winners every 20 seconds while the show runs. A
 * winner also turns the calls of its race into "won" or "missed", and taking it
 * back gives them what they had.
 *
 * @package Lunara_Film
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LUNARA_BALLOT_WINNERS = 'lunara_ballot_winners';
const LUNARA_BALLOT_ROUTE   = 'lunara/v1/ballot';
const LUNARA_BALLOT_SCREEN  = 'lunara-oscar-night';

/** Who can set a winner. */
const LUNARA_BALLOT_CAN = 'publish_posts';

/** @return array<string,array<int,string>> Race => the keys of its winners. */
function lunara_ballot_winners() {
	$winners = get_option( LUNARA_BALLOT_WINNERS );
	return is_array( $winners ) && LUNARA_BALLOT_YEAR === ( $winners['year'] ?? 0 ) ? $winners['races'] : array();
}

/**
 * Set the winners of a race.
 *
 * @param string            $race A race of the ballot.
 * @param array<int,string> $keys Keys of its names; empty takes the winner back.
 */
function lunara_ballot_decide( $race, $keys ) {
	$winners          = lunara_ballot_winners();
	$winners[ $race ] = $keys;
	update_option(
		LUNARA_BALLOT_WINNERS,
		array(
			'year'  => LUNARA_BALLOT_YEAR,
			'races' => array_filter( $winners ),
		),
		true
	);

	$names = lunara_ballot_races()[ $race ]['names'];
	foreach ( lunara_ballot_calls()[ $race ] as $call ) {
		$id   = $call['id'];
		$kept = metadata_exists( 'post', $id, '_lunara_pick_status_before' ); // It can be empty: a call does not need a state.
		if ( ! $keys ) {
			if ( $kept ) {
				update_post_meta( $id, '_lunara_pick_status', get_post_meta( $id, '_lunara_pick_status_before', true ) );
				delete_post_meta( $id, '_lunara_pick_status_before' );
			}
			continue;
		}
		if ( ! $kept ) {
			add_post_meta( $id, '_lunara_pick_status_before', (string) get_post_meta( $id, '_lunara_pick_status', true ), true );
		}
		$at = lunara_ballot_place( $call, $names );
		update_post_meta( $id, '_lunara_pick_status', $at >= 0 && in_array( $names[ $at ]['key'], $keys, true ) ? 'won' : 'lost' );
	}
}

/* ------------------------------------------------------------- The answers ---- */

/** @return WP_REST_Response The winners, for the pages of the readers. No cache keeps it. */
function lunara_ballot_rest_read() {
	$answer = rest_ensure_response( array( 'winners' => (object) lunara_ballot_winners() ) );
	$answer->header( 'Cache-Control', 'no-store, max-age=0' );
	return $answer;
}

/**
 * Take a winner from the screen.
 *
 * @param WP_REST_Request $request `race`, and `keys` of its winners.
 * @return WP_REST_Response|WP_Error
 */
function lunara_ballot_rest_write( $request ) {
	$races = lunara_ballot_races();
	$race  = (string) $request['race'];
	$keys  = array_values( array_unique( array_map( 'strval', (array) $request['keys'] ) ) );
	if ( ! isset( $races[ $race ] ) || array_diff( $keys, array_column( $races[ $race ]['names'], 'key' ) ) ) {
		return new WP_Error( 'lunara_ballot_unknown', __( 'This name is not on the ballot.', 'lunara-film' ), array( 'status' => 400 ) );
	}
	if ( time() < lunara_ballot_opens() ) {
		return new WP_Error( 'lunara_ballot_early', __( 'The show did not begin yet.', 'lunara-film' ), array( 'status' => 409 ) );
	}
	lunara_ballot_decide( $race, $keys );
	return lunara_ballot_rest_read();
}

/** Both answers have one address. */
function lunara_ballot_rest_routes() {
	register_rest_route(
		'lunara/v1',
		'/ballot',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'lunara_ballot_rest_read',
				'permission_callback' => '__return_true', // Everybody can know who won.
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'lunara_ballot_rest_write',
				'permission_callback' => static function () { return current_user_can( LUNARA_BALLOT_CAN ); },
				'args'                => array(
					'race' => array(
						'type'     => 'string',
						'required' => true,
					),
					'keys' => array(
						'type'     => 'array',
						'items'    => array( 'type' => 'string' ),
						'required' => true,
					),
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'lunara_ballot_rest_routes' );

/* -------------------------------------------------------------- The screen ---- */

/** The screen under Oscar Picks, until the season is over. */
function lunara_ballot_screen_menu() {
	if ( lunara_ballot_is_over() ) {
		return;
	}
	$screen = add_submenu_page( 'edit.php?post_type=lunara_oscar_pick', __( 'Oscar night', 'lunara-film' ), __( 'Oscar night', 'lunara-film' ), LUNARA_BALLOT_CAN, LUNARA_BALLOT_SCREEN, 'lunara_ballot_screen' );
	add_action( 'load-' . $screen, static function () { add_action( 'admin_enqueue_scripts', 'lunara_ballot_screen_assets' ); } );
}
add_action( 'admin_menu', 'lunara_ballot_screen_menu' );

/** The files of the screen. */
function lunara_ballot_screen_assets() {
	$style  = lunara_resolve_theme_asset( 'assets/css/lunara-oscar-night.css' );
	$script = lunara_resolve_theme_asset( 'assets/js/lunara-oscar-night.js' );
	wp_enqueue_style( 'lunara-oscar-night', $style['uri'], array(), lunara_theme_asset_version( $style['path'] ) );
	wp_enqueue_script( 'lunara-oscar-night', $script['uri'], array( 'wp-api-fetch' ), lunara_theme_asset_version( $script['path'] ), true );
}

/** Each race is a row that opens on its names. */
function lunara_ballot_screen() {
	$races   = lunara_ballot_races();
	$winners = lunara_ballot_winners();
	$opens   = lunara_ballot_opens();
	$waiting = array_map(
		static function ( $slug ) {
			$race = get_term_by( 'slug', $slug, 'oscar_pick_category' );
			return $race ? $race->name : ucwords( str_replace( '-', ' ', $slug ) );
		},
		array_values( array_diff( array_keys( lunara_ballot_file()['races'] ), array_keys( $races ) ) )
	);
	?>
	<div class="wrap lunara-oscar-night" data-opens="<?php echo (int) $opens; ?>">
		<hr class="wp-header-end">
		<header>
			<h1><?php esc_html_e( 'Oscar night', 'lunara-film' ); ?></h1>
			<p class="lunara-oscar-night-score"></p>
			<p class="lunara-oscar-night-state">
				<?php
				/* translators: %s: day and time */
				printf( esc_html__( 'The show begins on %s.', 'lunara-film' ), esc_html( wp_date( 'F j, g:i A', $opens ) ) );
				?>
			</p>
		</header>
		<div class="lunara-oscar-night-races">
			<?php foreach ( $races as $slug => $race ) : ?>
				<details name="lunara-oscar-night" data-race="<?php echo esc_attr( $slug ); ?>">
					<summary><span><?php echo esc_html( $race['name'] ); ?></span> <b></b></summary>
					<div>
						<?php foreach ( $race['names'] as $n => $name ) : ?>
							<button type="button" data-key="<?php echo esc_attr( $name['key'] ); ?>" aria-pressed="<?php echo in_array( $name['key'], $winners[ $slug ] ?? array(), true ) ? 'true' : 'false'; ?>"<?php echo $n === $race['call'] ? ' class="is-call"' : ''; ?>>
								<b><?php echo esc_html( '' !== $name['person'] ? $name['person'] : $name['film'] ); ?></b>
								<?php echo '' !== $name['person'] ? '<span>' . esc_html( $name['film'] ) . '</span>' : ''; ?>
								<?php echo $n === $race['call'] ? '<em>' . esc_html__( 'Your call', 'lunara-film' ) . '</em>' : ''; ?>
							</button>
						<?php endforeach; ?>
						<p>
							<button type="button" data-do="tie"><?php esc_html_e( 'It is a tie', 'lunara-film' ); ?></button>
							<button type="button" data-do="clear"><?php esc_html_e( 'Take it back', 'lunara-film' ); ?></button>
						</p>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
		<?php if ( $waiting ) : ?>
			<p>
				<?php
				/* translators: %s: names of races */
				printf( esc_html__( 'These races join the ballot when you make a call: %s.', 'lunara-film' ), esc_html( implode( ', ', $waiting ) ) );
				?>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=lunara_oscar_pick' ) ); ?>"><?php esc_html_e( 'Add an Oscar Pick', 'lunara-film' ); ?></a>
			</p>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( home_url( '/oscars/#ballot' ) ); ?>"><?php esc_html_e( 'See what readers see', 'lunara-film' ); ?></a></p>
		<p class="lunara-oscar-night-word" role="status"></p>
	</div>
	<?php
}
