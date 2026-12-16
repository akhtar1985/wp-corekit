<?php
/**
 * Module: Remove unneeded tags from the front-end <head> and feeds.
 *
 * Removes the WordPress version (generator), Windows Live Writer and RSD
 * discovery links, shortlinks and adjacent-post links. None of these affect
 * how the site displays or works.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Head cleanup module.
 *
 * @package WPCK
 */
final class WPCK_Module_Head_Cleanup {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );

		// Hide the version number in RSS and Atom feeds too.
		add_filter( 'the_generator', '__return_empty_string' );
	}
}
