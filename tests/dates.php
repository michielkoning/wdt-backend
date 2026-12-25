<?php
/**
 * Run the theme's date callbacks in isolation with in-memory WordPress and ACF data.
 *
 * @package WDT
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

function add_action() {}
function add_filter() {}

require __DIR__ . '/class-wp-rest-request.php';

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'America/New_York' );
}

function wp_is_post_revision( $id ) {
	return 42 === $id ? 7 : false;
}

function get_post_type( $id ) {
	return 7 === $id ? 'show' : 'post';
}

function get_field( $name, $id, $format ) {
	global $rows;
	wdt_expect( array( 'dates', 7, false ), array( $name, $id, $format ), 'Read raw show dates' );
	return $rows;
}

function update_post_meta( $id, $key, $value ) {
	global $metadata;
	$metadata[ $id ][ $key ] = $value;
}

function delete_post_meta( $id, $key ) {
	global $metadata;
	unset( $metadata[ $id ][ $key ] );
}

function wdt_expect( mixed $expected, mixed $actual, string $label ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $label . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}

require ABSPATH . 'inc/content/show.php';
require ABSPATH . 'inc/content/activity.php';

$metadata = array();
$rows     = array(
	array( 'field_69999bdf4fc1a' => '2025-07-12 20:00:00' ),
	array( 'field_69999bdf4fc1a' => '2025-01-03 20:00:00' ),
	array( 'field_69999bdf4fc1a' => '2025-04-04 20:00:00' ),
);
wdt_set_premiere_date( 42 );
$winter = strtotime( '2025-01-04 01:00:00 UTC' );
$summer = strtotime( '2025-07-13 00:00:00 UTC' );
wdt_expect( $winter, $metadata[7]['premiere_date'], 'Earliest performance on revision parent' );
wdt_expect( $summer, $metadata[7]['last_performance_date'], 'Latest performance in summer time' );

$rows = array( $rows[0] );
wdt_set_premiere_date( '7' );
wdt_expect( $summer, $metadata[7]['premiere_date'], 'Rescheduled premiere' );
wdt_expect( $summer, $metadata[7]['last_performance_date'], 'Single performance' );

$rows = false;
wdt_set_premiere_date( 7 );
wdt_expect( array(), $metadata[7], 'Removing all dates clears both timestamps' );

// Recreate stale metadata before replacing every performance with invalid rows.
$rows = array( array( 'field_69999bdf4fc1a' => '2025-01-03 20:00:00' ) );
wdt_set_premiere_date( 7 );
$rows = array(
	array( 'field_69999bdf4fc1a' => '2025-02-30 20:00:00' ),
	array( 'field_69999bdf4fc1a' => '2025-03-09 02:30:00' ),
	array( 'field_69999bdf4fc1a' => "2025-01-03 20:00:00\0" ),
	array(),
);
wdt_set_premiere_date( 7 );
wdt_expect( array(), $metadata[7], 'Ignore invalid dates and the New York DST gap' );

$args   = array( 'paged' => 2 );
$after  = array( 'date_after' => '20250101' );
$before = array( 'date_before' => '20250131' );
$dated  = $args + array( 'meta_key' => 'date' );
foreach ( array(
	array( array(), $args ),
	array(
		$after,
		$dated + array(
			'meta_compare' => '>',
			'meta_value'   => '20250101',
		),
	),
	array(
		$before,
		$dated + array(
			'meta_compare' => '<',
			'meta_value'   => '20250131',
		),
	),
	array(
		$after + $before,
		$dated + array(
			'meta_compare' => 'BETWEEN',
			'meta_value'   => array( '20250101', '20250131' ),
		),
	),
) as list( $params, $expected ) ) {
	$request = new WP_REST_Request( $params );
	wdt_expect( $expected, wdt_query_by_date( $args, $request ), 'Post and activity date bounds' );
}

$request = new WP_REST_Request( array( 'upcoming' => false ) );
wdt_expect( $args, wdt_filter_upcoming_shows( $args, $request ), 'Unfiltered shows' );
$request['upcoming'] = true;
$start               = time();
$filtered            = wdt_filter_upcoming_shows( $args, $request );
$filter              = $filtered['meta_query'][0];
wdt_expect( 'last_performance_date', $filter['key'], 'Include ongoing runs' );
wdt_expect( '>', $filter['compare'], 'Exclude finished shows' );
wdt_expect( 'NUMERIC', $filter['type'], 'Compare numeric timestamps' );
wdt_expect( true, $start <= $filter['value'] && $filter['value'] <= time(), 'Use the current time' );

echo "Show and REST date tests passed.\n";
