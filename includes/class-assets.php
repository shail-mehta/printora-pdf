<?php
/**
 * Assets.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Assets
 */
class PRINTORA_Assets {

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) );
	}

	/**
	 * Front CSS.
	 */
	public function frontend() {
		if ( ! PRINTORA_Settings::is_enabled() ) {
			return;
		}

		wp_register_style(
			'printora-frontend',
			PRINTORA_URL . 'assets/css/frontend.css',
			array(),
			PRINTORA_VERSION
		);
		wp_enqueue_style( 'printora-frontend' );
	}

	/**
	 * Admin CSS/JS on settings page.
	 *
	 * @param string $hook Hook.
	 */
	public function admin( $hook ) {
		if ( 'settings_page_printora-pdf' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'printora-admin',
			PRINTORA_URL . 'assets/css/admin.css',
			array(),
			PRINTORA_VERSION
		);

		wp_enqueue_script(
			'printora-admin',
			PRINTORA_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			PRINTORA_VERSION,
			true
		);
	}
}
