<?php
/**
 * Uninstall cleanup.
 *
 * @package Printora_PDF
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'printora_settings' );

$printora_meta_keys = array(
	'_printora_enabled',
);

foreach ( $printora_meta_keys as $printora_meta_key ) {
	delete_post_meta_by_key( $printora_meta_key );
}
