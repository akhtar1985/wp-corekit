<?php
/**
 * Bootstrap: activation, module loading, admin loading.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin bootstrap and module loader.
 *
 * @package WPCK
 */
final class WPCK_Plugin {

	/**
	 * Activation: store defaults once. Never overwrites existing settings.
	 * No cron events, no network calls. The activity log module creates one table
	 * of its own on demand and drops it on uninstall.
	 *
	 * @return void
	 */
	public static function activate() {
		require_once WPCK_DIR . 'includes/class-wpck-snippets.php';
		require_once WPCK_DIR . 'includes/class-wpck-pages.php';
		WPCK_Snippets::init();
		WPCK_Snippets::migrate();

		if ( false === get_option( WPCK_Settings::OPTION, false ) ) {
			add_option( WPCK_Settings::OPTION, WPCK_Settings::defaults(), '', 'yes' );
		}
	}

	/**
	 * Load only the enabled modules, and the admin screen only in wp-admin.
	 *
	 * @return void
	 */
	public static function boot() {
		require_once WPCK_DIR . 'includes/class-wpck-snippets.php';
		require_once WPCK_DIR . 'includes/class-wpck-pages.php';
		WPCK_Snippets::init();

		$settings = WPCK_Settings::get();

		if ( ! empty( $settings['enable_duplicate_post'] ) || ! empty( $settings['enable_post_manager'] ) || ! empty( $settings['enable_page_manager'] ) ) {
			require_once WPCK_DIR . 'includes/class-wpck-duplicator.php';
		}

		$content_types = array();
		if ( ! empty( $settings['enable_post_manager'] ) ) {
			$content_types[] = 'post';
		}
		if ( ! empty( $settings['enable_page_manager'] ) ) {
			$content_types[] = 'page';
		}
		if ( ! empty( $content_types ) ) {
			require_once WPCK_DIR . 'includes/class-wpck-content-manager.php';
			require_once WPCK_DIR . 'includes/class-wpck-editor-panel.php';
		}

		foreach ( WPCK_Registry::all() as $id => $module ) {
			if ( empty( $settings[ 'enable_' . $id ] ) ) {
				continue;
			}
			// A module may keep its rules in a shared file. `require_once` is
			// idempotent per path, so several modules can name the same one.
			// Paths come only from WPCK_Registry, never from request data.
			if ( ! empty( $module['shared'] ) ) {
				require_once WPCK_DIR . $module['shared'];
			}
			// Paths and class names come only from WPCK_Registry, never from request data.
			require_once WPCK_DIR . $module['file'];
			$class = $module['class'];
			$class::boot( $settings );
		}

		if ( ! empty( $content_types ) ) {
			WPCK_Content_Manager::boot( $content_types );
			WPCK_Editor_Panel::boot( $content_types );
		}

		if ( is_admin() ) {
			add_action( 'admin_init', array( 'WPCK_Snippets', 'migrate' ), 1 );
			add_action( 'admin_init', array( 'WPCK_Settings', 'maybe_repair_legacy_defaults' ), 2 );
			require_once WPCK_DIR . 'includes/class-wpck-admin.php';
			WPCK_Admin::init();
		}
	}
}
