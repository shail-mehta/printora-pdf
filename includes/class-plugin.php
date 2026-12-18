<?php
/**
 * Core plugin loader.
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PRINTORA_Plugin
 */
class PRINTORA_Plugin {

	/**
	 * Singleton.
	 *
	 * @var PRINTORA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return PRINTORA_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		new PRINTORA_Settings();
		new PRINTORA_Meta();
		new PRINTORA_Frontend();
		new PRINTORA_Shortcode();
		new PRINTORA_Assets();
		new PRINTORA_Generator();

		add_filter( 'plugin_action_links_' . PRINTORA_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_notices', array( $this, 'maybe_missing_dompdf_notice' ) );
	}

	/**
	 * Settings link.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=printora-pdf' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'printora-pdf' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Admin notice if Dompdf is missing.
	 */
	public function maybe_missing_dompdf_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( class_exists( '\Dompdf\Dompdf' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ( 'plugins' !== $screen->id && 'settings_page_printora-pdf' !== $screen->id ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Printora PDF requires Dompdf. In the plugin folder run: composer install', 'printora-pdf' );
		echo '</p></div>';
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		if ( false === get_option( 'printora_settings', false ) ) {
			add_option( 'printora_settings', PRINTORA_Settings::defaults(), '', false );
		}
		flush_rewrite_rules();
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
