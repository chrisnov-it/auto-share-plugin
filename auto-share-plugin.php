<?php
/**
 * Plugin Name:       Auto Share Plugin
 * Plugin URI:        https://chrisnov.com/plugins/auto-share-plugin/
 * Description:       Automatically shares an article to social media platforms via external webhooks upon publishing.
 * Version:           1.1.0
 * Author:            Reynov Christian
 * Author URI:        https://chrisnov.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       auto-share-plugin
 *
 * @package AutoSharePlugin
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Include the main plugin class.
require_once plugin_dir_path( __FILE__ ) . 'src/AutoSharePlugin.php';

/**
 * Initialize the plugin.
 */
function run_auto_share_plugin() {
	$plugin = new AutoSharePlugin();
	$plugin->run();
}
add_action( 'plugins_loaded', 'run_auto_share_plugin' );