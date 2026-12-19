<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the show post type and its director and author taxonomies for REST access.
 *
 * @return void
 */
function wdt_register_show(): void {
	register_post_type(
		'show',
		array(
			'labels'        => array(
				'name'               => __( 'Shows', 'wdt' ),
				'singular_name'      => __( 'Show', 'wdt' ),
				'add_new'            => __( 'Add New', 'wdt' ),
				'add_new_item'       => __( 'Add New Show', 'wdt' ),
				'edit_item'          => __( 'Edit Show', 'wdt' ),
				'new_item'           => __( 'New Show', 'wdt' ),
				'view_item'          => __( 'View Show', 'wdt' ),
				'search_items'       => __( 'Search Shows', 'wdt' ),
				'not_found'          => __( 'No shows found.', 'wdt' ),
				'not_found_in_trash' => __( 'No shows found in Trash.', 'wdt' ),
				'parent_item_colon'  => __( 'Parent Show:', 'wdt' ),
			),
			'menu_icon'     => 'dashicons-tickets-alt',
			'description'   => __( 'Shows', 'wdt' ),
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields' ),
			'public'        => true,
			'menu_position' => 15,
			'has_archive'   => true,
			'rewrite'       => array( 'slug' => 'voorstellingen' ),
			'show_in_rest'  => true,
			'rest_base'     => 'shows',
		)
	);

	// Directors.
	register_taxonomy(
		'director',
		'show',
		array(
			'labels'            => array(
				'name'              => __( 'Directors', 'wdt' ),
				'singular_name'     => __( 'Director', 'wdt' ),
				'search_items'      => __( 'Search Directors', 'wdt' ),
				'all_items'         => __( 'All Directors', 'wdt' ),
				'parent_item'       => __( 'Parent Director', 'wdt' ),
				'parent_item_colon' => __( 'Parent Director:', 'wdt' ),
				'edit_item'         => __( 'Edit Director', 'wdt' ),
				'update_item'       => __( 'Update Director', 'wdt' ),
				'add_new_item'      => __( 'Add New Director', 'wdt' ),
				'new_item_name'     => __( 'New Director Name', 'wdt' ),
			),
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'regisseur' ),
			'show_in_rest'      => true,
			'rest_base'         => 'directors',
		)
	);

	// Authors.
	register_taxonomy(
		'author',
		'show',
		array(
			'labels'            => array(
				'name'              => __( 'Authors', 'wdt' ),
				'singular_name'     => __( 'Author', 'wdt' ),
				'search_items'      => __( 'Search Authors', 'wdt' ),
				'all_items'         => __( 'All Authors', 'wdt' ),
				'parent_item'       => __( 'Parent Author', 'wdt' ),
				'parent_item_colon' => __( 'Parent Author:', 'wdt' ),
				'edit_item'         => __( 'Edit Author', 'wdt' ),
				'update_item'       => __( 'Update Author', 'wdt' ),
				'add_new_item'      => __( 'Add New Author', 'wdt' ),
				'new_item_name'     => __( 'New Author Name', 'wdt' ),
			),
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'auteur' ),
			'show_in_rest'      => true,
			'rest_base'         => 'authors',
		)
	);
}
add_action( 'init', 'wdt_register_show', 0 );

/**
 * Stores the earliest performance date as a Unix timestamp for sorting.
 *
 * Uses the parent post for revisions and removes the première date when
 * no performance dates remain.
 *
 * @param int|string $post_id Object identifier supplied by ACF on save.
 * @return void
 */
function wdt_set_premiere_date( int|string $post_id ): void {
	// If this is a revision, get real post ID.
	$parent_id = wp_is_post_revision( $post_id );

	if ( false !== $parent_id ) {
		$post_id = $parent_id;
	}

	$rows = get_field( 'dates', $post_id );
	if ( $rows ) {
		$dates = array_column( $rows, 'date' );
		sort( $dates );
		update_post_meta( $post_id, 'premiere_date', strtotime( $dates[0] ) );
	} else {
		delete_post_meta( $post_id, 'premiere_date' );
	}
}
add_action( 'acf/save_post', 'wdt_set_premiere_date' );

/**
 * Store the latest valid performance as a Unix timestamp after ACF or REST saves.
 *
 * @param int|string|WP_Post $post ACF object identifier or REST post.
 */
function wdt_set_last_performance_date( int|string|WP_Post $post ): void {
	$post_id = $post instanceof WP_Post ? $post->ID : $post;
	if ( ! is_numeric( $post_id ) || ! function_exists( 'get_field' ) ) {
		return;
	}

	$parent_id = wp_is_post_revision( $post_id );
	$post_id   = $parent_id ? $parent_id : (int) $post_id;
	if ( 'show' !== get_post_type( $post_id ) ) {
		return;
	}

	// Unformatted repeater rows use field keys and preserve the original local time.
	$rows     = get_field( 'dates', $post_id, false );
	$timezone = new DateTimeZone( 'Europe/Amsterdam' );
	$latest   = null;
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$value = $row['field_69999bdf4fc1a'] ?? null;
		if ( ! is_string( $value ) || str_contains( $value, "\0" ) ) {
			continue;
		}

		// Reject dates PHP would normalize, including skipped spring-forward times.
		$start = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $value, $timezone );
		if ( $start && $start->format( 'Y-m-d H:i:s' ) === $value && ( ! $latest || $start > $latest ) ) {
			$latest = $start;
		}
	}

	if ( $latest ) {
		update_post_meta( $post_id, 'last_performance_date', $latest->getTimestamp() );
	} else {
		delete_post_meta( $post_id, 'last_performance_date' );
	}
}
add_action( 'acf/save_post', 'wdt_set_last_performance_date', 20 );
add_action( 'rest_after_insert_show', 'wdt_set_last_performance_date' );

/**
 * Populate existing shows once after deployment, when ACF fields are available.
 */
function wdt_backfill_last_performance_dates(): void {
	if ( get_option( 'wdt_last_performance_dates_ready' ) || ! function_exists( 'get_field' ) ) {
		return;
	}

	$shows = get_posts(
		array(
			'post_type'      => 'show',
			'post_status'    => 'any',
			'posts_per_page' => -1,
		)
	);
	foreach ( $shows as $show ) {
		wdt_set_last_performance_date( $show );
	}
	update_option( 'wdt_last_performance_dates_ready', true );
}
add_action( 'init', 'wdt_backfill_last_performance_dates', 20 );

/**
 * Prints the localized première date in the admin show list when available.
 *
 * @param string $column_key Identifier of the column being rendered.
 * @param int    $post_id    Show post ID.
 * @return void
 */
function wdt_show_premiere_column( string $column_key, int $post_id ): void {
	if ( 'premiere_date' !== $column_key ) {
		return;
	}

	$date = get_post_meta( $post_id, 'premiere_date', true );
	if ( is_numeric( $date ) ) {
		// ACF supplies an offset, so the stored Unix timestamp needs the site timezone only on display.
		echo esc_html( wp_date( 'j F Y', (int) $date, wp_timezone() ) );
	}
}
add_action( 'manage_show_posts_custom_column', 'wdt_show_premiere_column', 10, 2 );

/**
 * Adds the Première column to the admin show list.
 *
 * @param string[] $columns Column labels keyed by column identifier.
 * @return string[] Column labels including Première.
 */
function wdt_add_premiere_column( array $columns ): array {
	$columns['premiere_date'] = __( 'Premiere', 'wdt' );
	return $columns;
}
add_filter( 'manage_show_posts_columns', 'wdt_add_premiere_column' );

/**
 * Enables sorting by the Première column in the admin show list.
 *
 * @param array $columns Sort definitions keyed by column identifier.
 * @return array Sort definitions including the premiere_date query key.
 */
function wdt_sortable_premiere_column( array $columns ): array {
	$columns['premiere_date'] = 'premiere_date';
	return $columns;
}
add_filter( 'manage_edit-show_sortable_columns', 'wdt_sortable_premiere_column' );

/**
 * Applies première date sorting to show queries while retaining undated shows.
 *
 * The main query defaults to descending order. Other show queries can
 * request this sort by setting orderby to premiere_date.
 *
 * @param WP_Query $query WordPress query modified in place.
 * @return void
 */
function wdt_sort_by_premiere_date( WP_Query $query ): void {
	if ( $query->get( 'post_type' ) !== 'show' ) {
		return;
	}

	$orderby = $query->get( 'orderby' );

	// Respect the selected column and let WordPress default to descending order.
	if ( 'premiere_date' === $orderby || ( $query->is_main_query() && '' === $orderby ) ) {
		// Include shows that have no performance dates yet.
		$query->set( 'orderby', 'meta_value_num' );
		$query->set(
			'meta_query',
			array(
				'relation' => 'OR',
				array(
					'key'     => 'premiere_date',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => 'premiere_date',
					'compare' => 'EXISTS',
				),
			)
		);
	}
}
add_action( 'pre_get_posts', 'wdt_sort_by_premiere_date' );

/**
 * Registers the five ACF field groups exposed on shows through the REST API.
 *
 * @return void
 */
function wdt_register_show_fields(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'          => 'group_69addc2d986b9',
			'title'        => __( 'Banner', 'wdt' ),
			'fields'       => array(
				array(
					'key'               => 'field_69addc2d92623',
					'label'             => __( 'Banner', 'wdt' ),
					'name'              => 'banner',
					'type'              => 'image',
					'allow_in_bindings' => 0,
				),
			),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					),
				),
			),
			'show_in_rest' => 1,
		)
	);

	acf_add_local_field_group(
		array(
			'key'          => 'group_69999d9260cc6',
			'title'        => __( 'Gallery', 'wdt' ),
			'fields'       => array(
				array(
					'key'   => 'field_69999d9260509',
					'label' => __( 'Gallery', 'wdt' ),
					'name'  => 'gallery',
					'type'  => 'gallery',
				),
			),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					),
				),
			),
			'show_in_rest' => 1,
		)
	);

	acf_add_local_field_group(
		array(
			'key'          => 'group_69a73268619c0',
			'title'        => __( 'Ik ben aanwezig', 'wdt' ),
			'fields'       => array(
				array(
					'key'               => 'field_69a73268a1adc',
					'label'             => __( 'Ik ben aanwezig ticket link', 'wdt' ),
					'name'              => 'tickets_url',
					'type'              => 'url',
					'allow_in_bindings' => 0,
				),
			),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					),
				),
			),
			'position'     => 'side',
			'style'        => 'seamless',
			'show_in_rest' => 1,
		)
	);

	acf_add_local_field_group(
		array(
			'key'          => 'group_69999b9dd54d5',
			'title'        => __( 'Performance dates', 'wdt' ),
			'fields'       => array(
				array(
					'key'          => 'field_69999b9e4fc19',
					'label'        => __( 'Performance dates', 'wdt' ),
					'name'         => 'dates',
					'type'         => 'repeater',
					'button_label' => __( 'Add performance date', 'wdt' ),
					'sub_fields'   => array(
						array(
							'key'               => 'field_69999bdf4fc1a',
							'label'             => __( 'Date', 'wdt' ),
							'name'              => 'date',
							'type'              => 'date_time_picker',
							'required'          => 1,
							'display_format'    => 'j F Y, H:i',
							'return_format'     => 'c',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_69999b9e4fc19',
						),
					),
				),
			),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					),
				),
			),
			'position'     => 'side',
			'show_in_rest' => 1,
		)
	);

	acf_add_local_field_group(
		array(
			'key'          => 'group_6ae8fe436755c',
			'title'        => __( 'Plays', 'wdt' ),
			'fields'       => array(
				array(
					'key'          => 'field_6ae8fe43ae4d2',
					'label'        => __( 'Acts', 'wdt' ),
					'name'         => 'acts',
					'type'         => 'repeater',
					'layout'       => 'row',
					'button_label' => __( 'Add act', 'wdt' ),
					'sub_fields'   => array(
						array(
							'key'               => 'field_6ae90036f2f21',
							'label'             => __( 'Title', 'wdt' ),
							'name'              => 'title',
							'type'              => 'text',
							'required'          => 1,
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						),
						array(
							'key'               => 'field_6ae8fe8bae4d3',
							'label'             => __( 'Authors', 'wdt' ),
							'name'              => 'authors',
							'type'              => 'taxonomy',
							'taxonomy'          => 'author',
							'return_format'     => 'object',
							'field_type'        => 'multi_select',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						),
						array(
							'key'               => 'field_6ae8febbae4d4',
							'label'             => __( 'Description', 'wdt' ),
							'name'              => 'content',
							'type'              => 'textarea',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						),
					),
				),
			),
			'location'     => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					),
				),
			),
			'show_in_rest' => 1,
		)
	);
}
add_action( 'acf/include_fields', 'wdt_register_show_fields' );

/**
 * Register the optional shows collection filter.
 *
 * @param array $params REST collection parameters.
 * @return array Collection parameters including upcoming.
 */
function wdt_show_collection_params( array $params ): array {
	$params['upcoming'] = array( 'type' => 'boolean' );
	return $params;
}
add_filter( 'rest_show_collection_params', 'wdt_show_collection_params' );

/**
 * Restrict the REST query before WordPress calculates pagination totals.
 *
 * @param array           $args    Show query arguments.
 * @param WP_REST_Request $request Collection request.
 * @return array Filtered query arguments.
 */
function wdt_filter_upcoming_shows( array $args, WP_REST_Request $request ): array {
	if ( ! $request['upcoming'] ) {
		return $args;
	}

	$args['meta_query'][] = array(
		'key'     => 'last_performance_date',
		'value'   => time(),
		'compare' => '>',
		'type'    => 'NUMERIC',
	);
	return $args;
}
add_filter( 'rest_show_query', 'wdt_filter_upcoming_shows', 10, 2 );
