<?php
/**
 * Module: Disable internal self-pingbacks.
 *
 * Prevents WordPress from sending pingbacks when linking to your own posts.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Self-pingback disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_Self_Pings {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_action( 'pre_ping', array( __CLASS__, 'disable_self_pingbacks' ) );
	}

	/**
	 * Filter out self-URLs from the ping list.
	 *
	 * @param array<int, string> $links Array of URLs to ping.
	 * @return void
	 */
	public static function disable_self_pingbacks( &$links ) {
		$home = home_url();
		foreach ( $links as $l => $link ) {
			if ( 0 === strpos( $link, $home ) ) {
				unset( $links[ $l ] );
			}
		}
	}
}
