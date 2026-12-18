<?php
/**
 * Plugin Name:       9heaven-instagram feed
 * Plugin URI:        https://github.com/Mayank-Mittal123/Instagram-Feed-WordPress-Plugin
 * Description:       Integrate your Instagram account with WordPress and display Instagram Reels and Posts in responsive carousels with separate Reels-only and Posts-only options.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            9heaven
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       9heaven-instagram-feed
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Guard against duplicate plugin installations (e.g. old folder still active alongside v1.1.0).
if ( defined( 'NHIF_VERSION' ) || function_exists( 'nhif_init' ) ) {
	return;
}

define( 'NHIF_VERSION', '1.1.0' );
define( 'NHIF_PLUGIN_FILE', __FILE__ );
define( 'NHIF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NHIF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NHIF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
if ( ! defined( 'NHIF_DEFAULT_RELAY_URL' ) ) {
	define( 'NHIF_DEFAULT_RELAY_URL', 'https://nhif-instagram-oauth-relay.9heaven-auth.workers.dev' );
}

require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-settings.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-media-cache.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-api.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-renderer.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-shortcodes.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-blocks.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-elementor.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-admin.php';
require_once NHIF_PLUGIN_DIR . 'includes/class-nhif-plugin.php';

register_activation_hook( __FILE__, array( 'NHIF_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NHIF_Plugin', 'deactivate' ) );

/**
 * Initialize the plugin.
 *
 * @return NHIF_Plugin
 */
function nhif_init() {
	return NHIF_Plugin::instance();
}
add_action( 'plugins_loaded', 'nhif_init' );
