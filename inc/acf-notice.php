<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Warns users who can activate plugins when ACF PRO is missing or inactive.
 *
 * @return void
 */
function wdt_acf_pro_notice(): void {
	if ( defined( 'ACF_PRO' ) && ACF_PRO ) {
		return;
	}

	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p><?php esc_html_e( 'The WDT theme requires Advanced Custom Fields PRO for show dates. Install and activate the PRO version of the plugin.', 'wdt' ); ?></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'wdt_acf_pro_notice' );
