<?php
/**
 * Plugin Name:       Printora PDF
 * Plugin URI:        https://wordpress.org/plugins/printora-pdf/
 * Description:       Download posts, pages, and custom post types as PDF. Global and per-entry enable/disable controls.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Shail Mehta
 * Author URI:        https://profiles.wordpress.org/shailu25/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       printora-pdf
 *
 * @package Printora_PDF
 */

defined( 'ABSPATH' ) || exit;

define( 'PRINTORA_VERSION', '1.0.0' );
define( 'PRINTORA_FILE', __FILE__ );
define( 'PRINTORA_PATH', plugin_dir_path( __FILE__ ) );
define( 'PRINTORA_URL', plugin_dir_url( __FILE__ ) );
define( 'PRINTORA_BASENAME', plugin_basename( __FILE__ ) );

$printora_autoload = PRINTORA_PATH . 'vendor/autoload.php';
if ( file_exists( $printora_autoload ) ) {
	require_once $printora_autoload;
}

require_once PRINTORA_PATH . 'includes/class-settings.php';
require_once PRINTORA_PATH . 'includes/class-meta.php';
require_once PRINTORA_PATH . 'includes/class-content.php';
require_once PRINTORA_PATH . 'includes/class-generator.php';
require_once PRINTORA_PATH . 'includes/class-frontend.php';
require_once PRINTORA_PATH . 'includes/class-shortcode.php';
require_once PRINTORA_PATH . 'includes/class-assets.php';
require_once PRINTORA_PATH . 'includes/class-plugin.php';

/**
 * Main instance.
 *
 * @return PRINTORA_Plugin
 */
function printora_pdf() {
	return PRINTORA_Plugin::instance();
}

printora_pdf();

register_activation_hook( __FILE__, array( 'PRINTORA_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PRINTORA_Plugin', 'deactivate' ) );
