<?php
/**
 * Module: native post list enhancements.
 *
 * The Posts screen is the core WordPress list. This module no longer renders a
 * separate query/table: it keeps the duplicate row and bulk actions available
 * for posts while the content manager adds ACF columns and the editor panel.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native post list module.
 *
 * @package WPCK
 */
final class WPCK_Module_Post_Manager {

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
		WPCK_Module_Duplicate_Post::register_for_types( array( 'post' ) );
	}
}
