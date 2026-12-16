<?php
/**
 * Module: Dashboard widgets and notices per role.
 *
 * Hides chosen WordPress dashboard widgets for the chosen roles. Widgets are
 * removed for display only; capabilities are not changed and direct URLs still
 * enforce core capabilities.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard widget visibility module.
 *
 * @package WPCK
 */
final class WPCK_Module_Dashboard {

	/**
	 * Dashboard widget IDs that may be removed per role.
	 *
	 * @var array<string, string> Widget ID => Widget title.
	 */
	const WIDGETS = array(
		'dashboard_quick_press' => 'Quick Draft',
		'dashboard_primary'     => 'WordPress Events and News',
		'dashboard_site_health' => 'Site Health',
	);

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		$roles = isset( $settings['dashboard_widgets_roles'] ) && is_array( $settings['dashboard_widgets_roles'] )
			? array_map( 'strval', $settings['dashboard_widgets_roles'] )
			: array();

		if ( empty( $roles ) ) {
			return;
		}

		self::set_roles( $roles );

		add_action( 'wp_dashboard_setup', array( __CLASS__, 'remove_widgets' ), 999 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'add_notice_drawer' ), 100 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_notice_drawer' ) );
	}

	/**
	 * Remove chosen dashboard widgets for the chosen roles.
	 *
	 * @return void
	 */
	public static function remove_widgets() {
		if ( ! self::in_chosen_role() ) {
			return;
		}

		foreach ( self::WIDGETS as $widget_id => $title ) {
			remove_meta_box( $widget_id, 'dashboard', 'normal' );
			remove_meta_box( $widget_id, 'dashboard', 'side' );
		}
	}

	/**
	 * Add the notice drawer node to the admin bar for chosen roles.
	 *
	 * @param WP_Admin_Bar $bar Admin bar instance.
	 * @return void
	 */
	public static function add_notice_drawer( $bar ) {
		if ( ! is_admin() || ! is_admin_bar_showing() || ! self::in_chosen_role() || ! is_object( $bar ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'     => 'wpck-notice-drawer',
				'parent' => 'top-secondary',
				'title'  => '<span class="ab-icon dashicons dashicons-bell" aria-hidden="true"></span><span class="wpck-notice-count">0</span><span class="screen-reader-text">' . esc_html__( 'Admin notices', 'wp-corekit' ) . '</span>',
				'href'   => '#wpck-notice-drawer',
				'meta'   => array(
					'class' => 'wpck-notice-drawer-toggle',
					'title' => __( 'Admin notices', 'wp-corekit' ),
				),
			)
		);
	}

	/**
	 * Load drawer assets only when the current user has the node.
	 *
	 * @return void
	 */
	public static function enqueue_notice_drawer() {
		if ( ! self::in_chosen_role() ) {
			return;
		}

		wp_enqueue_style( 'wpck-notice-drawer', WPCK_URL . 'assets/css/notice-drawer.css', array( 'dashicons' ), WPCK_VERSION );
		wp_enqueue_script( 'wpck-notice-drawer', WPCK_URL . 'assets/js/notice-drawer.js', array(), WPCK_VERSION, true );
	}

	/**
	 * Check whether the current user belongs to one of the chosen roles.
	 *
	 * @return bool
	 */
	private static function in_chosen_role() {
		if ( empty( self::$roles ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user instanceof WP_User ) {
			return false;
		}

		foreach ( self::$roles as $role ) {
			if ( in_array( $role, (array) $user->roles, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Roles excluded from dashboard widget changes.
	 *
	 * @var string[] Roles chosen in settings.
	 */
	private static $roles = array();

	/**
	 * Set the chosen roles from settings so remove_widgets() and remove_menus()
	 * can use them without re-reading the option.
	 *
	 * @param string[] $roles Chosen roles.
	 * @return void
	 */
	public static function set_roles( array $roles ) {
		self::$roles = array_map( 'strval', $roles );
	}
}
