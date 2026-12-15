<?php

/**
 * Registers the Activiteit ACF field group for activities and posts.
 *
 * @return void
 */
function wdt_register_activity_fields(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group( array(
		'key'    => 'group_699dca8dc2cd1',
		'title'  => 'Activiteit',
		'fields' => array(
			array(
				'key'               => 'field_699dca8d9ab08',
				'label'             => 'Datum',
				'name'              => 'date',
				'aria-label'        => '',
				'type'              => 'date_time_picker',
				'instructions'      => '',
				'required'          => 0,
				'conditional_logic' => 0,
				'wrapper'           => array(
					'width' => '',
					'class' => '',
					'id'    => '',
				),
				'display_format'          => 'j F Y, H:i',
				'return_format'           => 'c',
				'first_day'               => 1,
				'default_to_current_date' => 0,
				'allow_in_bindings'       => 0,
			),
		),
		'location' => array(
			array(
				array(
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'activity',
				),
			),
			array(
				array(
					'param'    => 'post_type',
					'operator' => '==',
					'value'    => 'post',
				),
			),
		),
		'menu_order'            => 0,
		'position'              => 'side',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen'        => '',
		'active'                => true,
		'description'           => '',
		'show_in_rest'          => 1,
		'display_title'         => '',
		'enable_acf_abilities'  => true,
		'ai_description'        => '',
	) );
}
add_action( 'acf/include_fields', 'wdt_register_activity_fields' );

/**
 * Filters REST queries for activities and posts by the ACF date field.
 *
 * A single date_after or date_before bound is exclusive. Supplying both
 * bounds selects an inclusive range.
 *
 * @param array<string, mixed> $args    Existing post query arguments.
 * @param WP_REST_Request      $request REST request containing the optional date bounds.
 * @return array<string, mixed> Query arguments with any requested date constraints.
 */
function wdt_query_by_date( array $args, WP_REST_Request $request ): array {
	$date_before = $request['date_before'];
	$date_after  = $request['date_after'];

	if ( isset( $date_before ) || isset( $date_after ) ) {
		$args['meta_key'] = 'date';
	}

	if ( isset( $date_before ) && isset( $date_after ) ) {
		$args['meta_compare'] = 'BETWEEN';
		$args['meta_value']   = array( $date_after, $date_before );
		return $args;
	}

	if ( isset( $date_before ) ) {
		$args['meta_compare'] = '<';
		$args['meta_value']   = $date_before;
		return $args;
	}

	if ( isset( $date_after ) ) {
		$args['meta_compare'] = '>';
		$args['meta_value']   = $date_after;
		return $args;
	}

	return $args;
}
add_filter( 'rest_activity_query', 'wdt_query_by_date', 99, 2 );
add_filter( 'rest_post_query', 'wdt_query_by_date', 99, 2 );
