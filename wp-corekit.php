<?php
/**
 * Plugin Name:       WP CoreKit
 * Description:       Optional, lightweight WordPress utilities. Every feature is OFF by default.
 * Version:           3.6.6
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Akhtar Ali Shekh
 * Author URI:        https://github.com/akhtar1985
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-corekit
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

define( 'WPCK_VERSION', '3.6.6' );
define( 'WPCK_FILE', __FILE__ );
define( 'WPCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPCK_BASENAME', plugin_basename( __FILE__ ) );
define( 'WPCK_URL', plugin_dir_url( __FILE__ ) );

/**
 * Refuse to run on PHP versions below the declared minimum.
 * Shows a notice instead of fatal errors on old shared hosts.
 */
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
        add_action(
                'admin_notices',
                static function () {
                        echo '<div class="notice notice-error"><p>'
                                . esc_html( 'WP CoreKit requires PHP 7.4 or newer. The plugin has been disabled.' )
                                . '</p></div>';
                }
        );
        return;
}

require_once WPCK_DIR . 'includes/class-wpck-registry.php';
require_once WPCK_DIR . 'includes/class-wpck-settings.php';
require_once WPCK_DIR . 'includes/class-wpck-snippets.php';
require_once WPCK_DIR . 'includes/class-wpck-plugin.php';

register_activation_hook( __FILE__, array( 'WPCK_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'WPCK_Plugin', 'boot' ) );
