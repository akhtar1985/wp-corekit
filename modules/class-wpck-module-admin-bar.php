<?php
/**
 * Module: Hide the admin bar on the public front end.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin bar visibility module.
 *
 * @package WPCK
 */
final class WPCK_Module_Admin_Bar {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_filter( 'show_admin_bar', array( __CLASS__, 'filter_show' ) );
	}

	/**
	 * Hide on the front end only. wp-admin keeps its bar.
	 *
	 * @param bool $show Current value.
	 * @return bool
	 */
	public static function filter_show( $show ) {
		return is_admin() ? (bool) $show : false;
	}
}
