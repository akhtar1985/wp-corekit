<?php
/**
 * Module: Disable the theme and plugin file editors in wp-admin.
 *
 * Denies the edit_themes, edit_plugins and edit_files capabilities for every
 * user, and hides the editor menu links. Users can still install, update,
 * activate and delete plugins and themes; this module only stops editing
 * PHP files from the browser.
 *
 * For a stronger block, add define( 'DISALLOW_FILE_EDIT', true ); to wp-config.php.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File editor disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_File_Editor {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_meta_cap' ), 10, 2 );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'hide_editor_links' ), 999 );
		}
	}

	/**
	 * Blocks file editing through capability mapping.
	 *
	 * @param array<int, string> $caps Required primitive capabilities.
	 * @param string             $cap  Capability being checked.
	 * @return array<int, string>
	 */
	public static function map_meta_cap( $caps, $cap ) {
		if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	}

	/**
	 * Hides file editor links from the admin.
	 *
	 * @return void
	 */
	public static function hide_editor_links() {
		remove_submenu_page( 'themes.php', 'theme-editor.php' );
		remove_submenu_page( 'plugins.php', 'plugin-editor.php' );
	}
}
