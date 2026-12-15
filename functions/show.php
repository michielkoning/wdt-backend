<?php

/**
 * Registers the show post type and its director and author taxonomies for REST access.
 *
 * @return void
 */
function wdt_register_show(): void
{
	$labels_shows = array(
		'name' => 'Voorstellingen',
		'singular_name' => 'Voorstelling',
		'add_new' => 'Nieuwe voorstelling',
		'add_new_item' => 'Nieuwe voorstelling toevoegen',
		'edit_item' => 'Voorstelling bewerken',
		'new_item' => 'Nieuwe voorstelling',
		'view_item' => 'Voorstelling bekijken',
		'search_items' => 'Zoeken in voorstellingen',
		'not_found' => 'Geen voorstelling gevonden',
		'not_found_in_trash' => 'Geen voorstellingen gevonden in de prullenbak',
		'parent_item_colon' => 'Bovenliggende voorstelling:',
		'menu_name' => 'Voorstellingen',
	);

	register_post_type('show', array(
		'labels' => $labels_shows,
		'menu_icon' => 'dashicons-tickets-alt',
		'hierarchical' => false,
		'description' => 'Voorstellingen',
		'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields'),
		'public' => true,
		'show_ui' => true,
		'show_in_nav_menus' => true,
		'show_in_menu' => true,
		'menu_position' => 15,
		'publicly_queryable' => true,
		'exclude_from_search' => false,
		'has_archive' => true,
		'query_var' => true,
		'can_export' => true,
		'rewrite' => array('slug' => 'voorstellingen'),
		'capability_type' => 'post',
		'show_in_rest' => true,
		'rest_base' => 'shows',
	));

	// Directors.
	$labels_director = array(
		'name' => 'Regisseurs',
		'singular_name' => 'Regisseur',
		'search_items' => 'Zoek in regisseurs',
		'all_items' => 'Alle regisseurs',
		'parent_item' => 'Hoofd regisseur',
		'parent_item_colon' => 'Hoofd regisseur:',
		'edit_item' => 'Regisseur bewerken',
		'update_item' => 'Regisseur bijwerken',
		'add_new_item' => 'Regisseur toevoegen',
		'new_item_name' => 'Nieuwe regisseur',
		'menu_name' => 'Regisseurs',
	);

	register_taxonomy('director', 'show', array(
		'labels' => $labels_director,
		'label' => 'Regisseurs',
		'show_admin_column' => true,
		'rewrite' => array('slug' => 'regisseur'),
		'show_ui' => true,
		'show_in_rest' => true,
		'rest_base' => 'directors',
	));

	// Authors.
	$labels_authors = array(
		'name' => 'Auteurs',
		'singular_name' => 'Auteur',
		'search_items' => 'Zoek in auteurs',
		'all_items' => 'Alle auteurs',
		'parent_item' => 'Hoofd auteur',
		'parent_item_colon' => 'Hoofd auteur:',
		'edit_item' => 'Auteur bewerken',
		'update_item' => 'Auteur bijwerken',
		'add_new_item' => 'Auteur toevoegen',
		'new_item_name' => 'Nieuwe auteur',
		'menu_name' => 'Auteurs',
	);

	register_taxonomy('author', 'show', array(
		'labels' => $labels_authors,
		'label' => 'Auteurs',
		'show_admin_column' => true,
		'rewrite' => array('slug' => 'auteur'),
		'show_ui' => true,
		'show_in_rest' => true,
		'rest_base' => 'authors',
	));
}
add_action('init', 'wdt_register_show', 0);

/**
 * Stores the earliest performance date as a Unix timestamp for sorting.
 *
 * Uses the parent post for revisions and removes the première date when
 * no performance dates remain.
 *
 * @param int|string $post_id Object identifier supplied by ACF on save.
 * @return void
 */
function wdt_set_premiere_date(int|string $post_id): void
{
	// If this is a revision, get real post ID.
	$parent_id = wp_is_post_revision($post_id);

	if (false !== $parent_id) {
		$post_id = $parent_id;
	}

	$rows = get_field('dates', $post_id);
	if ($rows) {
		$dates = array_column($rows, 'date');
		sort($dates);
		update_post_meta($post_id, 'premiere_date', strtotime($dates[0]));
	} else {
		delete_post_meta($post_id, 'premiere_date');
	}
}
add_action('acf/save_post', 'wdt_set_premiere_date');

/**
 * Prints the localized première date in the admin show list when available.
 *
 * @param string $column_key Identifier of the column being rendered.
 * @param int    $post_id    Show post ID.
 * @return void
 */
function wdt_show_premiere_column(string $column_key, int $post_id): void
{
	if ($column_key !== 'premiere_date') {
		return;
	}

	$date = get_post_meta($post_id, 'premiere_date', true);
	if ($date) {
		echo esc_html(date_i18n('j F Y', $date));
	}
}
add_action('manage_show_posts_custom_column', 'wdt_show_premiere_column', 10, 2);

/**
 * Adds the Première column to the admin show list.
 *
 * @param string[] $columns Column labels keyed by column identifier.
 * @return string[] Column labels including Première.
 */
function wdt_add_premiere_column(array $columns): array
{
	$columns['premiere_date'] = 'Première';
	return $columns;
}
add_filter('manage_show_posts_columns', 'wdt_add_premiere_column');

/**
 * Enables sorting by the Première column in the admin show list.
 *
 * @param array $columns Sort definitions keyed by column identifier.
 * @return array Sort definitions including the premiere_date query key.
 */
function wdt_sortable_premiere_column(array $columns): array
{
	$columns['premiere_date'] = 'premiere_date';
	return $columns;
}
add_filter('manage_edit-show_sortable_columns', 'wdt_sortable_premiere_column');

/**
 * Applies première date sorting to show queries while retaining undated shows.
 *
 * The main query defaults to descending order. Other show queries can
 * request this sort by setting orderby to premiere_date.
 *
 * @param WP_Query $query WordPress query modified in place.
 * @return void
 */
function wdt_sort_by_premiere_date(WP_Query $query): void
{
	if ($query->get('post_type') !== 'show') {
		return;
	}

	if (is_main_query()) {
		$query->set('order', 'DESC');
	}

	if ($query->get('orderby') === 'premiere_date' || is_main_query()) {
		// Include shows that have no performance dates yet.
		$query->set('orderby', 'meta_value_num');
		$query->set('meta_query', array(
			'relation' => 'OR',
			array('key' => 'premiere_date', 'compare' => 'NOT EXISTS'),
			array('key' => 'premiere_date', 'compare' => 'EXISTS'),
		));
	}
}
add_action('pre_get_posts', 'wdt_sort_by_premiere_date');

/**
 * Registers the five ACF field groups exposed on shows through the REST API.
 *
 * @return void
 */
function wdt_register_show_fields(): void
{
	if (!function_exists('acf_add_local_field_group')) {
		return;
	}

	acf_add_local_field_group(array(
		'key' => 'group_69addc2d986b9',
		'title' => 'Banner',
		'fields' => array(
			array(
				'key' => 'field_69addc2d92623',
				'label' => 'Banner',
				'name' => 'banner',
				'aria-label' => '',
				'type' => 'image',
				'instructions' => '',
				'required' => 0,
				'conditional_logic' => 0,
				'wrapper' => array(
					'width' => '',
					'class' => '',
					'id' => '',
				),
				'return_format' => 'array',
				'library' => 'all',
				'min_width' => '',
				'min_height' => '',
				'min_size' => '',
				'max_width' => '',
				'max_height' => '',
				'max_size' => '',
				'mime_types' => '',
				'allow_in_bindings' => 0,
				'preview_size' => 'medium',
			),
		),
		'location' => array(
			array(
				array(
					'param' => 'post_type',
					'operator' => '==',
					'value' => 'show',
				),
			),
		),
		'menu_order' => 0,
		'position' => 'normal',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => '',
		'active' => true,
		'description' => '',
		'show_in_rest' => 1,
		'display_title' => '',
		'enable_acf_abilities' => true,
		'ai_description' => '',
	));

	acf_add_local_field_group(array(
		'key' => 'group_69999d9260cc6',
		'title' => 'Gallerij',
		'fields' => array(
			array(
				'key' => 'field_69999d9260509',
				'label' => 'Gallerij',
				'name' => 'gallery',
				'aria-label' => '',
				'type' => 'gallery',
				'instructions' => '',
				'required' => 0,
				'conditional_logic' => 0,
				'wrapper' => array(
					'width' => '',
					'class' => '',
					'id' => '',
				),
				'return_format' => 'array',
				'library' => 'all',
				'min' => '',
				'max' => '',
				'min_width' => '',
				'min_height' => '',
				'min_size' => '',
				'max_width' => '',
				'max_height' => '',
				'max_size' => '',
				'mime_types' => '',
				'insert' => 'append',
				'preview_size' => 'medium',
			),
		),
		'location' => array(
			array(
				array(
					'param' => 'post_type',
					'operator' => '==',
					'value' => 'show',
				),
			),
		),
		'menu_order' => 0,
		'position' => 'normal',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => '',
		'active' => true,
		'description' => '',
		'show_in_rest' => 1,
		'display_title' => '',
		'enable_acf_abilities' => true,
		'ai_description' => '',
	));

	acf_add_local_field_group(array(
		'key' => 'group_69a73268619c0',
		'title' => 'Ik ben aanwezig',
		'fields' => array(
			array(
				'key' => 'field_69a73268a1adc',
				'label' => 'Link voor ikbenaanwezig',
				'name' => 'tickets_url',
				'aria-label' => '',
				'type' => 'url',
				'instructions' => '',
				'required' => 0,
				'conditional_logic' => 0,
				'wrapper' => array(
					'width' => '',
					'class' => '',
					'id' => '',
				),
				'default_value' => '',
				'allow_in_bindings' => 0,
				'placeholder' => '',
			),
		),
		'location' => array(
			array(
				array(
					'param' => 'post_type',
					'operator' => '==',
					'value' => 'show',
				),
			),
		),
		'menu_order' => 0,
		'position' => 'side',
		'style' => 'seamless',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => '',
		'active' => true,
		'description' => '',
		'show_in_rest' => 1,
		'display_title' => '',
		'enable_acf_abilities' => true,
		'ai_description' => '',
	));

	acf_add_local_field_group(array(
		'key' => 'group_69999b9dd54d5',
		'title' => 'Speeldata',
		'fields' => array(
			array(
				'key' => 'field_69999b9e4fc19',
				'label' => 'Speeldata',
				'name' => 'dates',
				'aria-label' => '',
				'type' => 'repeater',
				'instructions' => '',
				'required' => 0,
				'conditional_logic' => 0,
				'wrapper' => array(
					'width' => '',
					'class' => '',
					'id' => '',
				),
				'layout' => 'table',
				'pagination' => 0,
				'min' => 0,
				'max' => 0,
				'collapsed' => '',
				'button_label' => 'Nieuwe rij',
				'rows_per_page' => 20,
				'sub_fields' => array(
					array(
						'key' => 'field_69999bdf4fc1a',
						'label' => 'Datum',
						'name' => 'date',
						'aria-label' => '',
						'type' => 'date_time_picker',
						'instructions' => '',
						'required' => 1,
						'conditional_logic' => 0,
						'wrapper' => array(
							'width' => '',
							'class' => '',
							'id' => '',
						),
						'display_format' => 'j F Y, H:i',
						'return_format' => 'c',
						'first_day' => 1,
						'default_to_current_date' => 0,
						'allow_in_bindings' => 0,
						'parent_repeater' => 'field_69999b9e4fc19',
					),
				),
			),
		),
		'location' => array(
			array(
				array(
					'param' => 'post_type',
					'operator' => '==',
					'value' => 'show',
				),
			),
		),
		'menu_order' => 0,
		'position' => 'side',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => '',
		'active' => true,
		'description' => '',
		'show_in_rest' => 1,
		'display_title' => '',
		'enable_acf_abilities' => true,
		'ai_description' => '',
	));

	acf_add_local_field_group(array(
		'key' => 'group_6ae8fe436755c',
		'title' => 'Stukken',
		'fields' => array(
			array(
				'key' => 'field_6ae8fe43ae4d2',
				'label' => 'Aktes',
				'name' => 'acts',
				'aria-label' => '',
				'type' => 'repeater',
				'instructions' => '',
				'required' => 0,
				'conditional_logic' => 0,
				'wrapper' => array(
					'width' => '',
					'class' => '',
					'id' => '',
				),
				'layout' => 'row',
				'pagination' => 0,
				'min' => 0,
				'max' => 0,
				'collapsed' => '',
				'button_label' => 'Add Row',
				'rows_per_page' => 20,
				'sub_fields' => array(
					array(
						'key' => 'field_6ae90036f2f21',
						'label' => 'Titel',
						'name' => 'title',
						'aria-label' => '',
						'type' => 'text',
						'instructions' => '',
						'required' => 1,
						'conditional_logic' => 0,
						'wrapper' => array(
							'width' => '',
							'class' => '',
							'id' => '',
						),
						'default_value' => '',
						'maxlength' => '',
						'allow_in_bindings' => 0,
						'placeholder' => '',
						'prepend' => '',
						'append' => '',
						'parent_repeater' => 'field_6ae8fe43ae4d2',
					),
					array(
						'key' => 'field_6ae8fe8bae4d3',
						'label' => 'Authors',
						'name' => 'authors',
						'aria-label' => '',
						'type' => 'taxonomy',
						'instructions' => '',
						'required' => 0,
						'conditional_logic' => 0,
						'wrapper' => array(
							'width' => '',
							'class' => '',
							'id' => '',
						),
						'taxonomy' => 'author',
						'add_term' => 1,
						'save_terms' => 0,
						'load_terms' => 0,
						'return_format' => 'object',
						'field_type' => 'multi_select',
						'allow_null' => 0,
						'allow_in_bindings' => 0,
						'bidirectional' => 0,
						'multiple' => 0,
						'bidirectional_target' => array(
						),
						'parent_repeater' => 'field_6ae8fe43ae4d2',
					),
					array(
						'key' => 'field_6ae8febbae4d4',
						'label' => 'Beschrijving',
						'name' => 'content',
						'aria-label' => '',
						'type' => 'textarea',
						'instructions' => '',
						'required' => 0,
						'conditional_logic' => 0,
						'wrapper' => array(
							'width' => '',
							'class' => '',
							'id' => '',
						),
						'default_value' => '',
						'maxlength' => '',
						'allow_in_bindings' => 0,
						'rows' => '',
						'placeholder' => '',
						'new_lines' => '',
						'parent_repeater' => 'field_6ae8fe43ae4d2',
					),
				),
			),
		),
		'location' => array(
			array(
				array(
					'param' => 'post_type',
					'operator' => '==',
					'value' => 'show',
				),
			),
		),
		'menu_order' => 0,
		'position' => 'normal',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => '',
		'active' => true,
		'description' => '',
		'show_in_rest' => 1,
		'display_title' => '',
		'enable_acf_abilities' => 1,
		'ai_description' => '',
	));
}
add_action('acf/include_fields', 'wdt_register_show_fields');
