<?php
/**
 * Exercise the shows REST collection in the disposable site from wp-env-smoke.php.
 *
 * @package WDT
 */

defined( 'WP_CLI' ) && defined( 'WDT_WP_ENV' ) && WDT_WP_ENV || exit;

$original_post = $_POST;
$ids           = array();
$terms         = array();
$timezone      = static fn() => 'Europe/Amsterdam';
$past          = '2020-01-15 20:00:00';
$future        = '2099-07-15 20:00:00';
$fixtures      = array(
	'mixed'       => array( $future, $past ),
	'future'      => array( $future ),
	'past'        => array( $past ),
	'missing'     => array(),
	'no-director' => array( $future ),
	'no-author'   => array( $future ),
	'other'       => array( $future ),
);

$collection = static function ( array $params, int $status = 200 ) use ( &$ids ): WP_REST_Response {
	$request = new WP_REST_Request( 'GET', '/wp/v2/shows' );
	$request->set_query_params(
		$params + array(
			'include' => array_values( $ids ),
			'orderby' => 'id',
			'order'   => 'asc',
		)
	);
	$response = rest_do_request( $request );
	if ( $status !== $response->get_status() ) {
		throw new RuntimeException( 'Unexpected shows response for ' . wp_json_encode( $params ) . ': ' . $response->get_status() );
	}
	return $response;
};

add_filter( 'pre_option_timezone_string', $timezone );
try {
	foreach ( array( 'director', 'author' ) as $taxonomy ) {
		$term = wp_insert_term( 'WDT test ' . wp_generate_uuid4(), $taxonomy );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$terms[ $taxonomy ] = $term['term_id'];
	}

	foreach ( $fixtures as $name => $dates ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'show',
				'post_status' => 'publish',
				'post_title'  => 'other' === $name ? 'Unrelated' : 'WDTconcert ' . $name,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$ids[ $name ] = $id;
		foreach ( $terms as $taxonomy => $term_id ) {
			if ( 'no-' . $taxonomy !== $name ) {
				$result = wp_set_object_terms( $id, array( $term_id ), $taxonomy );
				if ( is_wp_error( $result ) ) {
					throw new RuntimeException( $result->get_error_message() );
				}
			}
		}
		if ( $dates ) {
			$rows = array_map( static fn( $date ) => array( 'field_69999bdf4fc1a' => $date ), $dates );
			acf_save_post( $id, array( 'field_69999b9e4fc19' => $rows ) );
		}
	}

	$all = $collection( array() )->get_data();
	if ( array_values( $ids ) !== array_column( $all, 'id' ) || $all !== $collection( array( 'upcoming' => 'false' ) )->get_data() ) {
		throw new RuntimeException( 'Omitted and false must both return all shows.' );
	}
	$collection( array( 'upcoming' => 'invalid' ), 400 );

	$upcoming = array( 'upcoming' => 'true' );
	$matches  = $collection( $upcoming )->get_data();
	$excluded = array( $ids['past'], $ids['missing'] );
	$expected = array_values( array_filter( $all, static fn( $show ) => ! in_array( $show['id'], $excluded, true ) ) );
	if ( $expected !== $matches || 2 !== count( $matches[0]['acf']['dates'] ) ) {
		throw new RuntimeException( 'Expected each upcoming show once with its full response and all dates.' );
	}
	if ( strtotime( '2099-07-15 18:00:00 UTC' ) !== (int) get_post_meta( $ids['mixed'], 'last_performance_date', true ) ) {
		throw new RuntimeException( 'Expected Amsterdam summer time.' );
	}

	$filters = $upcoming + array(
		'search'    => 'WDTconcert',
		'directors' => array( $terms['director'] ),
		'authors'   => array( $terms['author'] ),
		'per_page'  => 1,
	);
	foreach ( array(
		1 => 'mixed',
		2 => 'future',
	) as $page => $name ) {
		$response = $collection( $filters + array( 'page' => $page ) );
		$headers  = $response->get_headers();
		if ( array( $ids[ $name ] ) !== array_column( $response->get_data(), 'id' ) ||
			2 !== (int) $headers['X-WP-Total'] || 2 !== (int) $headers['X-WP-TotalPages'] ) {
			throw new RuntimeException( "Incorrect combined filters or pagination on page $page." );
		}
	}

	// Test equality at the database filter, retrying only if the clock ticks during the request.
	$boundary = $ids['past'];
	for ( $attempt = 0; $attempt < 3; ++$attempt ) {
		$now = time();
		update_post_meta( $boundary, 'last_performance_date', $now );
		$at_start = $collection( $upcoming + array( 'include' => array( $boundary ) ) )->get_data();
		if ( time() === $now ) {
			break;
		}
	}
	if ( 3 === $attempt || array() !== $at_start ) {
		throw new RuntimeException( 'A performance starting exactly now must be excluded.' );
	}
	WP_CLI::success( 'Upcoming REST filtering, time boundary, response preservation and pagination verified.' );
} finally {
	$_POST = $original_post;
	remove_filter( 'pre_option_timezone_string', $timezone );
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $terms as $taxonomy => $term_id ) {
		wp_delete_term( $term_id, $taxonomy );
	}
}
