<?php
/**
 * Module: Remove Dashboard Welcome Panel.
 *
 * Cleans up the top banner on the WordPress dashboard.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Welcome panel removal module.
 *
 * @package WPCK
 */
final class WPCK_Module_Welcome_Panel {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'wp_dashboard_setup', array( __CLASS__, 'remove_welcome_panel' ), 999 );
	}

	/**
	 * Remove the welcome panel after core has registered it.
	 *
	 * Core adds the action in wp-admin/includes/admin-filters.php, which loads
	 * after plugins_loaded, so it must be removed on wp_dashboard_setup.
	 *
	 * @return void
	 */
	public static function remove_welcome_panel() {
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
	}
}
