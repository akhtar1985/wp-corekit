<?php
/**
 * Module: Heartbeat control.
 *
 * Changes the admin Heartbeat interval and can remove Heartbeat from the
 * public front end. It never disables Heartbeat in wp-admin, because that
 * would break autosave and post edit locking.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Heartbeat control module.
 *
 * @package WPCK
 */
final class WPCK_Module_Heartbeat {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		$interval = max( 15, min( 120, (int) $settings['heartbeat_interval'] ) );

		add_filter(
			'heartbeat_settings',
			static function ( $heartbeat ) use ( $interval ) {
				if ( is_array( $heartbeat ) ) {
					$heartbeat['interval'] = $interval;
				}
				return $heartbeat;
			}
		);

		if ( ! empty( $settings['heartbeat_frontend_off'] ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'remove_frontend' ), 100 );
		}
	}

	/**
	 * Removes Heartbeat from the front end.
	 *
	 * @return void
	 */
	public static function remove_frontend() {
		wp_deregister_script( 'heartbeat' );
	}
}
