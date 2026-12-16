<?php
/**
 * Module: Autosave Interval Control.
 *
 * Allows adjusting the WordPress post autosave interval (in seconds) to reduce database writes
 * on shared hosting.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autosave interval module.
 *
 * @package WPCK
 */
final class WPCK_Module_Autosave {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		$interval = isset( $settings['autosave_interval'] ) ? max( 30, min( 600, (int) $settings['autosave_interval'] ) ) : 60;

		if ( ! defined( 'AUTOSAVE_INTERVAL' ) ) {
			define( 'AUTOSAVE_INTERVAL', $interval );
		}
	}
}
