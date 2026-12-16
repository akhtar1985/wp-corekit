<?php
/**
 * Module: Limit post revisions for future saves.
 *
 * Uses the wp_revisions_to_keep filter. Existing revisions are not purged.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Revision limit module.
 *
 * @package WPCK
 */
final class WPCK_Module_Revisions {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		$limit = max( 0, min( 50, (int) $settings['revisions_limit'] ) );

		add_filter(
			'wp_revisions_to_keep',
			static function () use ( $limit ) {
				return $limit;
			}
		);
	}
}
