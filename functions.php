<?php
/**
 * WDT headless theme setup and module loading.
 *
 * @package WDT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads translations and enables featured images and excerpts on pages.
 *
 * @return void
 */
function wdt_setup(): void {
	load_theme_textdomain( 'wdt', get_template_directory() . '/languages' );

	add_theme_support( 'post-thumbnails' );
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'after_setup_theme', 'wdt_setup' );

/**
 * Hides the ACF administration menu because WDT maintains field groups in code.
 *
 * @return bool Whether to show the ACF administration menu.
 */
function wdt_show_acf_admin(): bool {
	return false;
}
add_filter( 'acf/settings/show_admin', 'wdt_show_acf_admin', 10, 0 );

require_once get_parent_theme_file_path( 'inc/acf-notice.php' );
require_once get_parent_theme_file_path( 'inc/content/activity.php' );
require_once get_parent_theme_file_path( 'inc/content/show.php' );
require_once get_parent_theme_file_path( 'inc/editor.php' );
