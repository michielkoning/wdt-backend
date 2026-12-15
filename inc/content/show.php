<?php

/**
 * Registers the show post type and its director and author taxonomies for REST access.
 *
 * @return void
 */
function wdt_register_show(): void {
	register_post_type(
		'show',
		[
			'labels'        => [
				'name'               => 'Voorstellingen',
				'singular_name'      => 'Voorstelling',
				'add_new'            => 'Nieuwe voorstelling',
				'add_new_item'       => 'Nieuwe voorstelling toevoegen',
				'edit_item'          => 'Voorstelling bewerken',
				'new_item'           => 'Nieuwe voorstelling',
				'view_item'          => 'Voorstelling bekijken',
				'search_items'       => 'Zoeken in voorstellingen',
				'not_found'          => 'Geen voorstelling gevonden',
				'not_found_in_trash' => 'Geen voorstellingen gevonden in de prullenbak',
				'parent_item_colon'  => 'Bovenliggende voorstelling:',
			],
			'menu_icon'     => 'dashicons-tickets-alt',
			'description'   => 'Voorstellingen',
			'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields' ],
			'public'        => true,
			'menu_position' => 15,
			'has_archive'   => true,
			'rewrite'       => [ 'slug' => 'voorstellingen' ],
			'show_in_rest'  => true,
			'rest_base'     => 'shows',
		]
	);

	// Directors.
	register_taxonomy(
		'director',
		'show',
		[
			'labels'            => [
				'name'              => 'Regisseurs',
				'singular_name'     => 'Regisseur',
				'search_items'      => 'Zoek in regisseurs',
				'all_items'         => 'Alle regisseurs',
				'parent_item'       => 'Hoofd regisseur',
				'parent_item_colon' => 'Hoofd regisseur:',
				'edit_item'         => 'Regisseur bewerken',
				'update_item'       => 'Regisseur bijwerken',
				'add_new_item'      => 'Regisseur toevoegen',
				'new_item_name'     => 'Nieuwe regisseur',
			],
			'show_admin_column' => true,
			'rewrite'           => [ 'slug' => 'regisseur' ],
			'show_in_rest'      => true,
			'rest_base'         => 'directors',
		]
	);

	// Authors.
	register_taxonomy(
		'author',
		'show',
		[
			'labels'            => [
				'name'              => 'Auteurs',
				'singular_name'     => 'Auteur',
				'search_items'      => 'Zoek in auteurs',
				'all_items'         => 'Alle auteurs',
				'parent_item'       => 'Hoofd auteur',
				'parent_item_colon' => 'Hoofd auteur:',
				'edit_item'         => 'Auteur bewerken',
				'update_item'       => 'Auteur bijwerken',
				'add_new_item'      => 'Auteur toevoegen',
				'new_item_name'     => 'Nieuwe auteur',
			],
			'show_admin_column' => true,
			'rewrite'           => [ 'slug' => 'auteur' ],
			'show_in_rest'      => true,
			'rest_base'         => 'authors',
		]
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
	if ( $date ) {
		echo esc_html( date_i18n( 'j F Y', $date ) );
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
	$columns['premiere_date'] = 'Première';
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

	if ( is_main_query() ) {
		$query->set( 'order', 'DESC' );
	}

	if ( $query->get( 'orderby' ) === 'premiere_date' || is_main_query() ) {
		// Include shows that have no performance dates yet.
		$query->set( 'orderby', 'meta_value_num' );
		$query->set(
			'meta_query',
			[
				'relation' => 'OR',
				[
					'key'     => 'premiere_date',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => 'premiere_date',
					'compare' => 'EXISTS',
				],
			]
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
		[
			'key'          => 'group_69addc2d986b9',
			'title'        => 'Banner',
			'fields'       => [
				[
					'key'               => 'field_69addc2d92623',
					'label'             => 'Banner',
					'name'              => 'banner',
					'type'              => 'image',
					'allow_in_bindings' => 0,
				],
			],
			'location'     => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					],
				],
			],
			'show_in_rest' => 1,
		]
	);

	acf_add_local_field_group(
		[
			'key'          => 'group_69999d9260cc6',
			'title'        => 'Gallerij',
			'fields'       => [
				[
					'key'   => 'field_69999d9260509',
					'label' => 'Gallerij',
					'name'  => 'gallery',
					'type'  => 'gallery',
				],
			],
			'location'     => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					],
				],
			],
			'show_in_rest' => 1,
		]
	);

	acf_add_local_field_group(
		[
			'key'          => 'group_69a73268619c0',
			'title'        => 'Ik ben aanwezig',
			'fields'       => [
				[
					'key'               => 'field_69a73268a1adc',
					'label'             => 'Link voor ikbenaanwezig',
					'name'              => 'tickets_url',
					'type'              => 'url',
					'allow_in_bindings' => 0,
				],
			],
			'location'     => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					],
				],
			],
			'position'     => 'side',
			'style'        => 'seamless',
			'show_in_rest' => 1,
		]
	);

	acf_add_local_field_group(
		[
			'key'          => 'group_69999b9dd54d5',
			'title'        => 'Speeldata',
			'fields'       => [
				[
					'key'          => 'field_69999b9e4fc19',
					'label'        => 'Speeldata',
					'name'         => 'dates',
					'type'         => 'repeater',
					'button_label' => 'Nieuwe rij',
					'sub_fields'   => [
						[
							'key'               => 'field_69999bdf4fc1a',
							'label'             => 'Datum',
							'name'              => 'date',
							'type'              => 'date_time_picker',
							'required'          => 1,
							'display_format'    => 'j F Y, H:i',
							'return_format'     => 'c',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_69999b9e4fc19',
						],
					],
				],
			],
			'location'     => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					],
				],
			],
			'position'     => 'side',
			'show_in_rest' => 1,
		]
	);

	acf_add_local_field_group(
		[
			'key'          => 'group_6ae8fe436755c',
			'title'        => 'Stukken',
			'fields'       => [
				[
					'key'          => 'field_6ae8fe43ae4d2',
					'label'        => 'Aktes',
					'name'         => 'acts',
					'type'         => 'repeater',
					'layout'       => 'row',
					'button_label' => 'Add Row',
					'sub_fields'   => [
						[
							'key'               => 'field_6ae90036f2f21',
							'label'             => 'Titel',
							'name'              => 'title',
							'type'              => 'text',
							'required'          => 1,
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						],
						[
							'key'               => 'field_6ae8fe8bae4d3',
							'label'             => 'Authors',
							'name'              => 'authors',
							'type'              => 'taxonomy',
							'taxonomy'          => 'author',
							'return_format'     => 'object',
							'field_type'        => 'multi_select',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						],
						[
							'key'               => 'field_6ae8febbae4d4',
							'label'             => 'Beschrijving',
							'name'              => 'content',
							'type'              => 'textarea',
							'allow_in_bindings' => 0,
							'parent_repeater'   => 'field_6ae8fe43ae4d2',
						],
					],
				],
			],
			'location'     => [
				[
					[
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'show',
					],
				],
			],
			'show_in_rest' => 1,
		]
	);
}
add_action( 'acf/include_fields', 'wdt_register_show_fields' );
