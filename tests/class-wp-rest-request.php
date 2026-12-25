<?php
/**
 * Mimic WordPress returning null for missing request parameters.
 *
 * @package WDT
 */

defined( 'ABSPATH' ) || exit;

class WP_REST_Request extends ArrayObject {
	public function offsetGet( mixed $key ): mixed {
		return $this->offsetExists( $key ) ? parent::offsetGet( $key ) : null;
	}
}
