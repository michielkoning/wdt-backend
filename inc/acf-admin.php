<?php
/**
 * ACF administration settings.
 *
 * @package WDT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hides the ACF administration menu because WDT maintains field groups in code.
 *
 * @return bool Whether to show the ACF administration menu.
 */
function wdt_show_acf_admin(): bool {
	return false;
}
add_filter( 'acf/settings/show_admin', 'wdt_show_acf_admin', 10, 0 );
