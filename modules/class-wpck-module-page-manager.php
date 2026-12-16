<?php
/**
 * Module: native page list enhancements.
 *
 * The Pages screen is the core WordPress list. This module no longer renders a
 * separate query/table: it keeps the duplicate row and bulk actions available
 * for pages while the content manager adds ACF columns and the editor panel.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native page list module.
 *
 * @package WPCK
 */
final class WPCK_Module_Page_Manager {

	/**
	 * Boots the module.
	 *
	 * @param array<string, mixed> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! is_admin() || ! class_exists( 'WPCK_Duplicator' ) ) {
			return;
		}

		require_once WPCK_DIR . 'modules/class-wpck-module-duplicate-post.php';
		WPCK_Module_Duplicate_Post::register_for_types( array( 'page' ) );
	}
}
