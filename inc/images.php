<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Requests AVIF output when WordPress processes HEIC and JPEG images.
 *
 * @param array<string, string> $formats Source MIME types mapped to output MIME types.
 * @return array<string, string> Updated MIME type mappings.
 */
function wdt_filter_image_editor_output_format( array $formats ): array {
	$formats['image/heic'] = 'image/avif';
	$formats['image/jpeg'] = 'image/avif';
	return $formats;
}
add_filter( 'image_editor_output_format', 'wdt_filter_image_editor_output_format' );
