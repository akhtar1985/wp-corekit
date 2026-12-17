<?php
/**
 * Module: Activity log.
 *
 * Records a short, capped trail of administrative events in one table the
 * module owns. Nothing is written while the module is off.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activity log module.
 *
 * @package WPCK
 */
final class WPCK_Module_Audit_Log {

	/**
	 * Tools screen slug.
	 */
	const PAGE = 'wpck-activity-log';

	/**
	 * Clear-log nonce action.
	 */
	const NONCE = 'wpck_activity_log_clear';

	/**
	 * Option holding the installed table version.
	 */
	const OPTION_DB = 'wpck_log_db';

	/**
	 * Table schema version. Bump it when the columns change.
	 */
	const DB_VERSION = '1';

	/**
	 * Rows shown per screen. The table itself can hold more.
	 */
	const SHOW = 200;

	/**
	 * Recorded actions and their labels.
	 *
	 * @return array<string, string>
	 */
	public static function actions() {
		return array(
			'settings'           => __( 'Settings saved', 'wp-corekit' ),
			'login'              => __( 'Signed in', 'wp-corekit' ),
			'login_failed'       => __( 'Failed sign-in', 'wp-corekit' ),
			'post_trashed'       => __( 'Moved to trash', 'wp-corekit' ),
			'post_deleted'       => __( 'Deleted content', 'wp-corekit' ),
			'plugin_activated'   => __( 'Activated plugin', 'wp-corekit' ),
			'plugin_deactivated' => __( 'Deactivated plugin', 'wp-corekit' ),
			'user_created'       => __( 'Created user', 'wp-corekit' ),
			'user_deleted'       => __( 'Deleted user', 'wp-corekit' ),
			'log_cleared'        => __( 'Cleared the log', 'wp-corekit' ),
		);
	}

	/**
	 * Table name for the current site.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wpck_log';
	}

	/**
	 * Boots the module.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );

		self::install();

		add_action( 'wp_login', array( __CLASS__, 'log_login' ), 10, 2 );
		add_action( 'wp_login_failed', array( __CLASS__, 'log_login_failed' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'log_post_status' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'log_post_deleted' ) );
		add_action( 'activated_plugin', array( __CLASS__, 'log_plugin_activated' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'log_plugin_deactivated' ) );
		add_action( 'user_register', array( __CLASS__, 'log_user_created' ) );
		add_action( 'delete_user', array( __CLASS__, 'log_user_deleted' ) );
		add_action( 'update_option_' . WPCK_Settings::OPTION, array( __CLASS__, 'log_settings' ), 10, 2 );

		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 10, 1 );
			add_action( 'admin_post_wpck_clear_log', array( __CLASS__, 'handle_clear' ) );
			add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		}
	}

	/**
	 * Loads the shared admin stylesheet on the log screen only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'tools_page_' . self::PAGE !== $hook ) {
			return;
		}

		if ( ! wp_style_is( 'wpck-admin', 'registered' ) ) {
			wp_register_style( 'wpck-admin', WPCK_URL . 'assets/css/admin.css', array( 'dashicons' ), WPCK_VERSION . '.6' );
		}

		wp_enqueue_style( 'wpck-admin' );
	}

	/**
	 * Creates the table once per schema version.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 * @return void
	 */
	public static function install() {
		if ( self::DB_VERSION === get_option( self::OPTION_DB ) ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_login varchar(60) NOT NULL DEFAULT '',
			action varchar(40) NOT NULL DEFAULT '',
			object_type varchar(40) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			summary varchar(255) NOT NULL DEFAULT '',
			ip varchar(45) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY action (action)
		) {$charset};";

		dbDelta( $sql );

		// Only mark the schema as installed when the table really exists.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One schema check while the module first boots.
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( $table === $exists ) {
			update_option( self::OPTION_DB, self::DB_VERSION, false );
		}
	}

	/**
	 * Drops the table. Called by uninstall.php, per site.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 * @return void
	 */
	public static function drop_table() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One-off removal of the plugin's own table while it is deleted; the name comes from $wpdb->prefix.
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
		delete_option( self::OPTION_DB );
	}

	/**
	 * Writes one entry, then trims the table.
	 *
	 * Unknown actions are ignored, so a typo cannot fill the table with rows the
	 * screen cannot label.
	 *
	 * @param string       $action      One of actions().
	 * @param string       $summary     Human-readable one-liner.
	 * @param string       $object_type Optional object type, for example 'post'.
	 * @param int          $object_id   Optional object ID.
	 * @param WP_User|null $user        User the event belongs to, when it is not the current one (sign-in fires before the current user is set).
	 * @return void
	 */
	public static function record( $action, $summary, $object_type = '', $object_id = 0, $user = null ) {
		$actions = self::actions();
		if ( ! isset( $actions[ $action ] ) ) {
			return;
		}

		global $wpdb;
		$current = $user instanceof WP_User ? $user : wp_get_current_user();
		$login   = $current && $current->exists() ? (string) $current->user_login : '';
		$id      = $current && $current->exists() ? (int) $current->ID : 0;
		$ip_raw  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- The module's own table, written once per event.
		$wpdb->insert(
			self::table(),
			array(
				'created_at'  => current_time( 'mysql', true ),
				'user_id'     => $id,
				'user_login'  => substr( $login, 0, 60 ),
				'action'      => $action,
				'object_type' => substr( (string) $object_type, 0, 40 ),
				'object_id'   => max( 0, (int) $object_id ),
				'summary'     => substr( (string) $summary, 0, 255 ),
				'ip'          => substr( $ip_raw, 0, 45 ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		self::prune();
	}

	/**
	 * Removes entries past the age and row limits.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 * @return void
	 */
	public static function prune() {
		$settings = WPCK_Settings::get();
		$days     = isset( $settings['audit_log_retention'] ) ? (int) $settings['audit_log_retention'] : 30;
		$max      = isset( $settings['audit_log_max'] ) ? (int) $settings['audit_log_max'] : 1000;
		$days     = max( 1, min( 365, $days ) );
		$max      = max( 50, min( 5000, $max ) );
		$table    = self::table();
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the cutoff is prepared.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table with no dynamic input.
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > $max ) {
			$overflow = $count - $max;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the limit is prepared.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} ORDER BY id ASC LIMIT %d", $overflow ) );
		}
	}

	/**
	 * Logs a successful sign-in.
	 *
	 * @param string  $user_login The user's login name.
	 * @param WP_User $user       The signed-in user.
	 * @return void
	 */
	public static function log_login( $user_login, $user ) {
		unset( $user_login );
		self::record( 'login', sprintf( /* translators: %s: user login. */ __( '%s signed in', 'wp-corekit' ), (string) $user->user_login ), 'user', (int) $user->ID, $user );
	}

	/**
	 * Logs a failed sign-in attempt.
	 *
	 * @param string $username The submitted user name.
	 * @return void
	 */
	public static function log_login_failed( $username ) {
		self::record( 'login_failed', sprintf( /* translators: %s: submitted user name. */ __( 'Failed sign-in for %s', 'wp-corekit' ), (string) $username ) );
	}

	/**
	 * Logs a move to the trash.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Previous status.
	 * @param WP_Post $post       The post object.
	 * @return void
	 */
	public static function log_post_status( $new_status, $old_status, $post ) {
		if ( 'trash' !== $new_status || 'trash' === $old_status || ! $post instanceof WP_Post || 'revision' === $post->post_type ) {
			return;
		}

		self::record(
			'post_trashed',
			sprintf( /* translators: 1: post title, 2: post type. */ __( 'Trashed %1$s (%2$s)', 'wp-corekit' ), self::post_title( $post ), (string) $post->post_type ),
			'post',
			(int) $post->ID
		);
	}

	/**
	 * Logs a permanent deletion.
	 *
	 * @param int $post_id Post ID being deleted.
	 * @return void
	 */
	public static function log_post_deleted( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'revision' === $post->post_type ) {
			return;
		}

		self::record(
			'post_deleted',
			sprintf( /* translators: 1: post title, 2: post type. */ __( 'Deleted %1$s (%2$s)', 'wp-corekit' ), self::post_title( $post ), (string) $post->post_type ),
			'post',
			(int) $post->ID
		);
	}

	/**
	 * Logs a plugin activation.
	 *
	 * @param string $plugin Plugin file path.
	 * @return void
	 */
	public static function log_plugin_activated( $plugin ) {
		self::record( 'plugin_activated', sprintf( /* translators: %s: plugin file. */ __( 'Activated %s', 'wp-corekit' ), (string) $plugin ) );
	}

	/**
	 * Logs a plugin deactivation.
	 *
	 * @param string $plugin Plugin file path.
	 * @return void
	 */
	public static function log_plugin_deactivated( $plugin ) {
		self::record( 'plugin_deactivated', sprintf( /* translators: %s: plugin file. */ __( 'Deactivated %s', 'wp-corekit' ), (string) $plugin ) );
	}

	/**
	 * Logs a new user.
	 *
	 * @param int $user_id New user ID.
	 * @return void
	 */
	public static function log_user_created( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return;
		}
		self::record( 'user_created', sprintf( /* translators: %s: user login. */ __( 'Created user %s', 'wp-corekit' ), (string) $user->user_login ), 'user', (int) $user_id );
	}

	/**
	 * Logs a user deletion, before the row is gone.
	 *
	 * @param int $user_id User ID being deleted.
	 * @return void
	 */
	public static function log_user_deleted( $user_id ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return;
		}
		self::record( 'user_deleted', sprintf( /* translators: %s: user login. */ __( 'Deleted user %s', 'wp-corekit' ), (string) $user->user_login ), 'user', (int) $user_id );
	}

	/**
	 * Logs a settings save, naming the keys that changed and never their values.
	 *
	 * @param mixed $old Previous option value.
	 * @param mixed $after New option value.
	 * @return void
	 */
	public static function log_settings( $old, $after ) {
		$old   = is_array( $old ) ? $old : array();
		$after = is_array( $after ) ? $after : array();
		$keys  = array();

		$schema = WPCK_Settings::schema();

		foreach ( $after as $key => $value ) {
			if ( ! array_key_exists( $key, $old ) ) {
				// A key the old option never had, written with its own default, is a
				// schema addition, not something the user changed.
				if ( isset( $schema[ $key ] ) && WPCK_Settings::cast_for_compare( $schema[ $key ] ) === $value ) {
					continue;
				}
				$keys[] = (string) $key;
				continue;
			}
			if ( $old[ $key ] !== $value ) {
				$keys[] = (string) $key;
			}
		}
		foreach ( array_keys( $old ) as $key ) {
			if ( ! array_key_exists( $key, $after ) ) {
				$keys[] = (string) $key;
			}
		}

		if ( empty( $keys ) ) {
			return;
		}

		$keys = array_values( array_unique( $keys ) );
		sort( $keys );

		// The settings cache still holds the previous values, so drop it before the
		// trim reads the new retention.
		WPCK_Settings::flush();
		self::record(
			'settings',
			sprintf( /* translators: 1: number of settings, 2: setting keys. */ _n( '%1$d setting changed: %2$s', '%1$d settings changed: %2$s', count( $keys ), 'wp-corekit' ), count( $keys ), implode( ', ', $keys ) )
		);
	}

	/**
	 * Registers the personal-data exporter.
	 *
	 * @param array<string, array<string, mixed>> $exporters Registered exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_exporter( $exporters ) {
		$exporters['wp-corekit-activity-log'] = array(
			'exporter_friendly_name' => __( 'WP CoreKit activity log', 'wp-corekit' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Registers the personal-data eraser.
	 *
	 * @param array<string, array<string, mixed>> $erasers Registered erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_eraser( $erasers ) {
		$erasers['wp-corekit-activity-log'] = array(
			'eraser_friendly_name' => __( 'WP CoreKit activity log', 'wp-corekit' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Exports the rows written for one user login.
	 *
	 * @param string $email_address Address being exported.
	 * @param int    $page           Page number, unused: the rows are capped by the module itself.
	 * @return array<string, mixed>
	 */
	public static function export_personal_data( $email_address, $page = 1 ) {
		unset( $page );
		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the login is prepared.
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_login = %s ORDER BY id ASC LIMIT %d", (string) $user->user_login, self::SHOW ) );
		$labels = self::actions();
		$data   = array();

		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => 'wpck-activity-log',
				'group_label' => __( 'Activity log', 'wp-corekit' ),
				'item_id'     => 'wpck-log-' . (int) $row->id,
				'data'        => array(
					array(
						'name'  => __( 'When', 'wp-corekit' ),
						'value' => (string) get_date_from_gmt( (string) $row->created_at, 'Y-m-d H:i:s' ),
					),
					array(
						'name'  => __( 'Action', 'wp-corekit' ),
						'value' => isset( $labels[ $row->action ] ) ? $labels[ $row->action ] : (string) $row->action,
					),
					array(
						'name'  => __( 'Details', 'wp-corekit' ),
						'value' => (string) $row->summary,
					),
					array(
						'name'  => __( 'IP address', 'wp-corekit' ),
						'value' => (string) $row->ip,
					),
				),
			);
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases the rows written for one user login.
	 *
	 * @param string $email_address Address being erased.
	 * @param int    $page           Page number, unused.
	 * @return array<string, mixed>
	 */
	public static function erase_personal_data( $email_address, $page = 1 ) {
		unset( $page );
		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the login is prepared.
		$removed = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE user_login = %s", (string) $user->user_login ) );

		return array(
			'items_removed'  => (bool) $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggests privacy-policy text.
	 *
	 * @return void
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			'WP CoreKit',
			'<p>' . esc_html__( 'When the Activity log module is on, WP CoreKit stores the time, the acting user name, the action, a short description and the IP address of each recorded event. Entries are kept for the retention period set on the settings screen and are removed when the plugin is deleted. Failed sign-ins are recorded without a user name, so they cannot be exported or erased by email address.', 'wp-corekit' ) . '</p>'
		);
	}

	/**
	 * Short title for a post, or a placeholder.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	private static function post_title( $post ) {
		$title = trim( (string) $post->post_title );
		return '' !== $title ? $title : __( '(no title)', 'wp-corekit' );
	}

	/**
	 * Adds the Tools screen.
	 *
	 * @return void
	 */
	public static function menu() {
		add_management_page(
			__( 'Activity log', 'wp-corekit' ),
			__( 'Activity log', 'wp-corekit' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Empties the table and keeps a note that it was emptied.
	 *
	 * @return void
	 */
	public static function handle_clear() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to clear the activity log.', 'wp-corekit' ) );
		}
		check_admin_referer( self::NONCE );

		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; emptying it is the action.
		$wpdb->query( "TRUNCATE TABLE {$table}" );
		self::record( 'log_cleared', __( 'Cleared the activity log', 'wp-corekit' ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::PAGE,
					'cleared' => '1',
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Renders the Tools screen.
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to view the activity log.', 'wp-corekit' ) );
		}

		global $wpdb;
		$table    = self::table();
		$actions  = self::actions();
		$settings = WPCK_Settings::get();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter on a capability-checked screen; nothing is changed by this value.
		$chosen = isset( $_GET['wpck_action'] ) ? sanitize_key( wp_unslash( (string) $_GET['wpck_action'] ) ) : '';
		$chosen = isset( $actions[ $chosen ] ) ? $chosen : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table with no dynamic input.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

		if ( '' !== $chosen ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; action and limit are prepared.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE action = %s ORDER BY id DESC LIMIT %d", $chosen, self::SHOW ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; the limit is prepared.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", self::SHOW ) );
		}

		echo '<div class="wrap wpck-admin-shell wpck-activity-log">';
		echo '<h1>' . esc_html__( 'Activity log', 'wp-corekit' ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only notice flag; no state is changed here.
		if ( isset( $_GET['cleared'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The activity log was emptied.', 'wp-corekit' ) . '</p></div>';
		}

		echo '<p class="description">' . esc_html( sprintf( /* translators: 1: rows kept, 2: retention days. */ __( 'The last %1$d entries, kept for %2$d days. New events push older ones out; nothing is sent anywhere.', 'wp-corekit' ), (int) $settings['audit_log_max'], (int) $settings['audit_log_retention'] ) ) . '</p>';

		echo '<div class="wpck-tools-card">';
		echo '<form method="get" action="' . esc_url( admin_url( 'tools.php' ) ) . '" class="wpck-log-filter">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '" />';
		echo '<label for="wpck-log-action" class="screen-reader-text">' . esc_html__( 'Filter by action', 'wp-corekit' ) . '</label>';
		echo '<select id="wpck-log-action" name="wpck_action">';
		echo '<option value="">' . esc_html__( 'All actions', 'wp-corekit' ) . '</option>';
		foreach ( $actions as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $chosen, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> ';
		echo '<button type="submit" class="wpck-btn">' . esc_html__( 'Filter', 'wp-corekit' ) . '</button>';

		echo '</form>';

		echo '<p class="wpck-log-count">' . esc_html( sprintf( /* translators: 1: rows on this screen, 2: rows stored. */ __( 'Showing %1$d of %2$d stored entries.', 'wp-corekit' ), count( $rows ), $total ) ) . '</p>';

		if ( empty( $rows ) ) {
			echo '<p class="wpck-log-empty">' . esc_html__( 'No entries yet. Sign-ins, settings saves, trashed or deleted content and plugin or user changes will appear here.', 'wp-corekit' ) . '</p>';
		} else {
			echo '<div class="wpck-table-scroll">';
			echo '<table class="widefat striped wpck-data-table">';
			echo '<caption class="screen-reader-text">' . esc_html__( 'Activity log entries, newest first', 'wp-corekit' ) . '</caption>';
			echo '<thead><tr>';
			echo '<th scope="col">' . esc_html__( 'When', 'wp-corekit' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'User', 'wp-corekit' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Action', 'wp-corekit' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Details', 'wp-corekit' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'IP', 'wp-corekit' ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				$label = isset( $actions[ $row->action ] ) ? $actions[ $row->action ] : $row->action;
				$login = '' !== (string) $row->user_login ? (string) $row->user_login : '—';
				echo '<tr>';
				echo '<td>' . esc_html( (string) get_date_from_gmt( (string) $row->created_at, 'Y-m-d H:i:s' ) ) . '</td>';
				echo '<td>' . esc_html( $login ) . '</td>';
				echo '<td>' . esc_html( $label ) . '</td>';
				echo '<td>' . esc_html( (string) $row->summary ) . '</td>';
				echo '<td>' . esc_html( '' !== (string) $row->ip ? (string) $row->ip : '—' ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
			echo '</div>';
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wpck-log-clear">';
		echo '<input type="hidden" name="action" value="wpck_clear_log" />';
		wp_nonce_field( self::NONCE );
		echo '<button type="submit" class="wpck-btn wpck-btn-danger" id="wpck-clear-log" onclick="return confirm(\'' . esc_js( __( 'Delete every logged entry? This cannot be undone.', 'wp-corekit' ) ) . '\');">' . esc_html__( 'Clear the log', 'wp-corekit' ) . '</button>';
		echo '</form>';
		echo '</div>';

		echo '</div>';
	}
}
