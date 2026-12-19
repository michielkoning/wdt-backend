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

if ( ! post_type_exists( 'show' ) || ! acf_get_field_groups( [ 'post_type' => 'show' ] ) ) {
	WP_CLI::error( 'Expected shows and their ACF field groups.' );
}

WP_CLI::success( 'WDT, shows and ACF PRO are active.' );

$show_id = wp_insert_post(
	[
		'post_type'   => 'show',
		'post_title'  => 'WDT integration check',
		'post_status' => 'publish',
	],
	true
);
if ( is_wp_error( $show_id ) ) {
	WP_CLI::error( $show_id->get_error_message() );
}

try {
	$response = rest_do_request( '/wp/v2/shows/' . $show_id );
	$data     = $response->get_data();
} finally {
	wp_delete_post( $show_id, true );
}

if ( 200 !== $response->get_status() || ( $data['id'] ?? null ) !== $show_id || ! isset( $data['acf'] ) ) {
	WP_CLI::error( 'Expected the temporary show and its ACF data in REST.' );
}
WP_CLI::success( 'Temporary show verified and removed.' );

$shows = array();
$terms = array();
$now   = new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Amsterdam' ) );
$past  = $now->modify( '-1 day' )->format( 'Y-m-d H:i:s' );
$next  = $now->modify( '+1 day' )->format( 'Y-m-d H:i:s' );
$later = $now->modify( '+2 days' )->setTime( 12, 0 )->format( 'Y-m-d H:i:s' );
$token = wp_generate_password( 12, false );

$get_shows = static function ( array $params ) use ( $token ): WP_REST_Response {
	$request = new WP_REST_Request( 'GET', '/wp/v2/shows' );
	$request->set_query_params( $params + array( 'search' => $token, 'orderby' => 'id', 'order' => 'asc' ) );
	return rest_do_request( $request );
};

try {
	foreach ( array(
		'mixed'   => array( $past, $next, $later ),
		'past'    => array( $past ),
		'missing' => array(),
		'invalid' => array( '2099-02-30 20:00:00' ),
		'future'  => array( $later ),
		'other'   => array( $next ),
		'outside' => array( $next ),
	) as $name => $dates ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'show',
				'post_status' => 'publish',
				'post_title'  => 'outside' === $name ? 'Unrelated' : "$token $name",
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$shows[ $name ] = $id;
		if ( $dates ) {
			update_field( 'field_69999b9e4fc19', array_map( static fn( $date ) => array( 'date' => $date ), $dates ), $id );
		}
	}
	update_post_meta( $shows['invalid'], 'dates_0_date', '2099-02-30 20:00:00' );

	$filter = array( 'upcoming' => 'true' );
	$all    = $get_shows( array() )->get_data();
	$active = $get_shows( $filter )->get_data();
	if ( 6 !== count( $all ) || $all !== $get_shows( array( 'upcoming' => 'false' ) )->get_data()
		|| array( $shows['mixed'], $shows['future'], $shows['other'] ) !== array_column( $active, 'id' )
		|| $active[0] !== $all[0] || 3 !== count( $active[0]['acf']['dates'] ) ) {
		throw new RuntimeException( 'Unexpected upcoming selection or changed show data.' );
	}
	if ( 400 !== $get_shows( array( 'upcoming' => 'maybe' ) )->get_status() ) {
		throw new RuntimeException( 'Invalid boolean accepted.' );
	}

	update_post_meta( $shows['past'], 'dates_0_date', $now->format( 'Y-m-d H:i:s' ) );
	if ( array() !== $get_shows( $filter + array( 'include' => array( $shows['past'] ) ) )->get_data() ) {
		throw new RuntimeException( 'A performance starting now should be excluded.' );
	}

	$cutoff = new DateTimeImmutable( $later, $now->getTimezone() );
	if ( in_array( $shows['future'], wdt_upcoming_show_ids( $cutoff ), true )
		|| ! in_array( $shows['future'], wdt_upcoming_show_ids( $cutoff->modify( '-1 second' ) ), true ) ) {
		throw new RuntimeException( 'Expected an exclusive Amsterdam cutoff.' );
	}

	foreach ( array( 'director' => 'other', 'author' => 'future' ) as $taxonomy => $extra ) {
		$term = wp_insert_term( $token, $taxonomy );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$terms[ $taxonomy ]        = $term['term_id'];
		$filter[ $taxonomy . 's' ] = array( $term['term_id'] );
		foreach ( array( 'mixed', 'past', 'outside', $extra ) as $name ) {
			wp_set_object_terms( $shows[ $name ], $term['term_id'], $taxonomy );
		}
	}
	if ( array( $shows['mixed'] ) !== array_column( $get_shows( $filter )->get_data(), 'id' ) ) {
		throw new RuntimeException( 'Combined show filters failed.' );
	}
	$page    = $get_shows( array( 'upcoming' => 'true', 'per_page' => 2, 'page' => 2 ) );
	$headers = $page->get_headers();
	if ( array( $shows['other'] ) !== array_column( $page->get_data(), 'id' )
		|| 3 !== (int) $headers['X-WP-Total'] || 2 !== (int) $headers['X-WP-TotalPages'] ) {
		throw new RuntimeException( 'Unexpected upcoming page or totals.' );
	}
} finally {
	foreach ( $shows as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $terms as $taxonomy => $id ) {
		wp_delete_term( $id, $taxonomy );
	}
}
WP_CLI::success( 'Upcoming shows, cutoff, filters and pagination verified.' );
