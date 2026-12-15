<?php

add_filter( 'allowed_block_types_all', 'wdt_allowed_block_types_all_users', 10, 2 );

/**
 * Sets the same list of allowed blocks for all users and editor contexts.
 *
 * @param bool|string[]           $allowed_blocks       Previous block list or global allow flag.
 * @param WP_Block_Editor_Context $block_editor_context Current editor context.
 * @return string[] Block type names allowed by the theme.
 */
function wdt_allowed_block_types_all_users( bool|array $allowed_blocks, WP_Block_Editor_Context $block_editor_context ): array {
	return array(
		'core/paragraph',
		'core/heading',
		'core/image',
		'core/cover',
		'core/list',
		'core/list-item',
		'core/quote',
		'core/button',
		'core/pullquote',
		'core/verse',
		'core/gallery',
		'core/image',
	);
}
add_post_type_support( 'page', 'excerpt' );
