<?php
/**
 * Run with wp eval-file tests/premiere-column.php while WDT is active.
 *
 * @package WDT
 */

defined( 'ABSPATH' ) || exit;

$columns = [
	'cb'       => 'Select',
	'title'    => 'Title',
	'custom'   => 'Custom',
	'comments' => 'Comments',
	'date'     => 'Date',
];
$result  = wdt_add_premiere_column( $columns );

if ( [ 'cb', 'title', 'premiere_date', 'custom', 'comments', 'date' ] !== array_keys( $result ) ) {
	WP_CLI::error( 'Expected Première immediately after Title.' );
}

$repeated = wdt_add_premiere_column( $result );
if ( $result !== $repeated ) {
	WP_CLI::error( 'Applying the filter again must preserve the complete column list.' );
}

unset( $result['premiere_date'] );
if ( $columns !== $result ) {
	WP_CLI::error( 'The other columns must retain their labels and order.' );
}

unset( $columns['title'] );
if ( [ 'cb', 'custom', 'comments', 'date', 'premiere_date' ] !== array_keys( wdt_add_premiere_column( $columns ) ) ) {
	WP_CLI::error( 'Expected Première at the end when Title is absent.' );
}

WP_CLI::success( 'Première column placement verified.' );
