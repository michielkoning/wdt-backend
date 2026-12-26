<?php
/**
 * Exercise the theme and ACF in the disposable wp-env site.
 *
 * @package WDT
 */

defined( 'WP_CLI' ) || exit;

if ( ! defined( 'WDT_WP_ENV' ) || ! WDT_WP_ENV || 'local' !== wp_get_environment_type() || 'localhost' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
	WP_CLI::error( 'Run only in the isolated WDT environment.' );
}

if ( 'wdt' !== get_stylesheet() || ! function_exists( 'acf_get_field_type' ) || ! acf_get_field_type( 'repeater' ) ) {
	WP_CLI::error( 'Expected the WDT theme and ACF PRO repeater.' );
}

if ( ! post_type_exists( 'show' ) || ! acf_get_field_groups( array( 'post_type' => 'show' ) ) ) {
	WP_CLI::error( 'Expected shows and their ACF field groups.' );
}

WP_CLI::success( 'WDT, shows and ACF PRO are active.' );

$show_id = wp_insert_post(
	array(
		'post_type'   => 'show',
		'post_title'  => 'WDT integration check',
		'post_status' => 'publish',
	),
	true
);
if ( is_wp_error( $show_id ) ) {
	WP_CLI::error( $show_id->get_error_message() );
}

$original_post = $_POST;
$original_user = get_current_user_id();
try {
	$response = rest_do_request( '/wp/v2/shows/' . $show_id );
	$data     = $response->get_data();
	$other_id = wp_insert_post(
		array(
			'post_type'   => 'show',
			'post_title'  => 'WDT sort reference',
			'post_status' => 'publish',
		)
	);
	if ( ! $other_id ) {
		throw new RuntimeException( 'Cannot create sort reference.' );
	}

	// Supply a fixed non-European site timezone without changing the saved option.
	$timezone = static fn() => 'Asia/Kathmandu';
	add_filter( 'pre_option_timezone_string', $timezone );
	wp_set_current_user( get_user_by( 'login', 'admin' )->ID );
	$middle = strtotime( '2027-01-15 14:15:00 UTC' );
	update_post_meta( $other_id, 'premiere_date', $middle );
	update_post_meta( $show_id, 'wdt_unrelated', 'keep' );

	$early   = '2027-01-10 00:30:00';
	$late    = '2027-01-20 20:00:00';
	$changes = array(
		array( $late, $early ),
		array( $late, '2027-01-18 20:00:00' ),
		array( $late ),
		array(),
	);
	foreach ( array( 'editor', 'REST' ) as $workflow ) {
		foreach ( $changes as $dates ) {
			if ( 'editor' === $workflow ) {
				// Exercise the editor's save_post handler, including ACF nonce verification.
				$_POST['post_ID']    = $show_id;
				$_POST['_acf_nonce'] = wp_create_nonce( 'post' );
				$_POST['acf']        = array(
					'field_69999b9e4fc19' => array_map( static fn( $date ) => array( 'field_69999bdf4fc1a' => $date ), $dates ),
				);
				$result              = wp_update_post( array( 'ID' => $show_id ), true );
				$_POST               = $original_post;
				if ( is_wp_error( $result ) ) {
					throw new RuntimeException( $result->get_error_message() );
				}
			} else {
				$request = new WP_REST_Request( 'POST', '/wp/v2/shows/' . $show_id );
				$request->set_param( 'acf', array( 'dates' => array_map( static fn( $date ) => array( 'date' => $date ), $dates ) ) );
				$save = rest_do_request( $request );
				if ( 200 !== $save->get_status() ) {
					throw new RuntimeException( wp_json_encode( $save->get_data() ) );
				}
			}

			$first = $dates ? strtotime( min( $dates ) . ' +0545' ) : null;
			$last  = $dates ? strtotime( $late . ' +0545' ) : null;
			foreach ( array(
				'premiere_date'         => $first,
				'last_performance_date' => $last,
			) as $key => $expected ) {
				$actual = get_post_meta( $show_id, $key, false );
				if ( ( null === $expected ? array() : array( (string) $expected ) ) !== $actual ) {
					throw new RuntimeException( "$workflow $key mismatch for " . wp_json_encode( $dates ) . ': ' . wp_json_encode( $actual ) );
				}
			}

			ob_start();
			do_action( 'manage_show_posts_custom_column', 'premiere_date', $show_id );
			$column = ob_get_clean();
			if ( ( $first ? wp_date( 'j F Y', $first ) : '' ) !== $column ) {
				throw new RuntimeException( "$workflow admin column mismatch." );
			}

			$ids          = get_posts(
				array(
					'post_type' => 'show',
					'post__in'  => array( $show_id, $other_id ),
					'fields'    => 'ids',
					'orderby'   => 'premiere_date',
					'order'     => 'ASC',
				)
			);
			$expected_ids = $first > $middle ? array( $other_id, $show_id ) : array( $show_id, $other_id );
			if ( $expected_ids !== $ids ) {
				throw new RuntimeException( "$workflow sort order mismatch." );
			}
			$reference = (int) get_post_meta( $other_id, 'premiere_date', true );
			if ( 'keep' !== get_post_meta( $show_id, 'wdt_unrelated', true ) || $middle !== $reference ) {
				throw new RuntimeException( "$workflow changed unrelated data." );
			}
		}
		WP_CLI::success( "$workflow date saves, admin column and sorting verified." );
	}
} finally {
	$_POST = $original_post;
	wp_set_current_user( $original_user );
	if ( isset( $timezone ) ) {
		remove_filter( 'pre_option_timezone_string', $timezone );
	}
	if ( ! empty( $other_id ) ) {
		wp_delete_post( $other_id, true );
	}
	wp_delete_post( $show_id, true );
}

if ( 200 !== $response->get_status() || ( $data['id'] ?? null ) !== $show_id || ! isset( $data['acf'] ) ) {
	WP_CLI::error( 'Expected the temporary show and its ACF data in REST.' );
}
WP_CLI::success( 'Temporary shows verified and removed.' );

require WP_CONTENT_DIR . '/wdt-tests/wp-env-upcoming.php';
