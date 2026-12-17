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
