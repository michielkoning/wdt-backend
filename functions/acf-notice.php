<?php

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
		<p><?php esc_html_e( 'Het WDT-thema heeft Advanced Custom Fields PRO nodig voor de speeldata van voorstellingen. Installeer en activeer de PRO-versie van de plugin.', 'wdt' ); ?></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'wdt_acf_pro_notice' );
