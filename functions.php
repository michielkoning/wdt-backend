<?php
/**
 * WDT headless theme setup and module loading.
 *
 * @package WDT
 */

/**
 * Enables featured images and excerpts on pages.
 *
 * @return void
 */
function wdt_setup(): void {
	add_theme_support( 'post-thumbnails' );
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'after_setup_theme', 'wdt_setup' );

require_once get_parent_theme_file_path( 'inc/acf-notice.php' );
require_once get_parent_theme_file_path( 'inc/content/activity.php' );
require_once get_parent_theme_file_path( 'inc/content/show.php' );
require_once get_parent_theme_file_path( 'inc/editor.php' );
require_once get_parent_theme_file_path( 'inc/images.php' );
