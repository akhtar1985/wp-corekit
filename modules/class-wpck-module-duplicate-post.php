<?php
/**
 * Module: Duplicate posts and pages from the list screens.
 *
 * Security:
 * - Shown only to users who can edit the source and create posts of that type.
 * - Link carries a nonce bound to the post ID. The handler checks it.
 * - Only the post ID is read from the request, and it is cast to int.
 * - Copies are always saved as drafts with a new author.
 * - Meta keys used for locks and history are not copied.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post and page duplication module.
 *
 * @package WPCK
 */
final class WPCK_Module_Duplicate_Post {

	const ACTION      = 'wpck_duplicate_post';
	const BULK_ACTION = 'wpck_duplicate_post_bulk';

	/**
	 * Post types that currently have duplicate row and bulk actions.
	 *
	 * @var array<string, bool>
	 */
	private static $registered_types = array();

	/**
	 * Whether the shared hooks have been registered.
	 *
	 * @var bool
	 */
	private static $core_registered = false;

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! is_admin() ) {
			return;
		}

		self::register_core();
		self::register_for_types( self::supported_post_types() );

		// Bulk action on every public list screen, including CPTs registered on init.
		add_action( 'admin_init', array( __CLASS__, 'register_bulk_actions' ), 99 );
		add_action( 'current_screen', array( __CLASS__, 'register_bulk_actions' ) );
	}

	/**
	 * Registers duplicate actions for specific post types.
	 *
	 * The manager modules call this so their native list keeps the duplicate
	 * row and bulk actions even when the standalone Duplicate module is off.
	 * Calls are idempotent; the standalone module can still add every public
	 * post type without creating a second handler.
	 *
	 * @param string[] $post_types Post type names.
	 * @return void
	 */
	public static function register_for_types( array $post_types ) {
		self::register_core();

		foreach ( $post_types as $post_type ) {
			$post_type = sanitize_key( (string) $post_type );
			if ( '' === $post_type || isset( self::$registered_types[ $post_type ] ) ) {
				continue;
			}

			self::$registered_types[ $post_type ] = true;
			add_filter( 'bulk_actions-edit-' . $post_type, array( __CLASS__, 'bulk_action' ) );
			add_filter( 'handle_bulk_actions-edit-' . $post_type, array( __CLASS__, 'handle_bulk' ), 10, 3 );
		}
	}

	/**
	 * Registers hooks shared by every supported post type.
	 *
	 * @return void
	 */
	private static function register_core() {
		if ( self::$core_registered ) {
			return;
		}

		self::$core_registered = true;
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'admin_action_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );

		// Classic editor: a Duplicate link in the Publish box.
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'submitbox_link' ) );
	}

	/**
	 * Register the bulk action for every public list screen.
	 *
	 * Runs at boot for built-in types and again on admin_init/current_screen so
	 * custom post types registered on init are covered as well.
	 *
	 * @return void
	 */
	public static function register_bulk_actions() {
		self::register_for_types( self::supported_post_types() );
	}

	/**
	 * Public post types that have a standard list table and can be edited.
	 *
	 * @return string[]
	 */
	private static function supported_post_types() {
		$types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'names'
		);

		unset( $types['attachment'] );

		return array_values( array_map( 'strval', $types ) );
	}

	/**
	 * Adds the Duplicate row action.
	 *
	 * @param array<string, string> $actions Existing row actions.
	 * @param WP_Post               $post    Current row's post.
	 * @return array<string, string>
	 */
	public static function row_action( $actions, $post ) {
		if ( ! $post instanceof WP_Post || ! isset( self::$registered_types[ $post->post_type ] ) || ! WPCK_Duplicator::can_duplicate( $post ) ) {
			return $actions;
		}
		$actions[ self::ACTION ] = '<a href="' . esc_url( self::duplicate_url( $post->ID ) ) . '">' . esc_html__( 'Duplicate', 'wp-corekit' ) . '</a>';
		return $actions;
	}

	/**
	 * Adds the Duplicate bulk action.
	 *
	 * @param array<string, string> $actions Bulk actions.
	 * @return array<string, string>
	 */
	public static function bulk_action( $actions ) {
		$actions[ self::BULK_ACTION ] = __( 'Duplicate', 'wp-corekit' );
		return $actions;
	}

	/**
	 * Handle the bulk action. WordPress has already checked the bulk nonce.
	 * Each ID is cast to int and checked for capability.
	 *
	 * @param string       $redirect Redirect URL.
	 * @param string       $doaction Requested action.
	 * @param array<mixed> $post_ids Selected post IDs.
	 * @return string
	 */
	public static function handle_bulk( $redirect, $doaction, $post_ids ) {
		if ( self::BULK_ACTION !== $doaction || ! is_array( $post_ids ) ) {
			return $redirect;
		}

		$done = 0;
		foreach ( $post_ids as $id ) {
			$post = get_post( absint( $id ) );
			if ( $post instanceof WP_Post && WPCK_Duplicator::can_duplicate( $post ) && WPCK_Duplicator::duplicate( $post ) ) {
				++$done;
			}
		}

		return add_query_arg( 'wpck_duplicated', $done, $redirect );
	}

	/**
	 * Shows the bulk duplicate notice.
	 *
	 * @return void
	 */
	public static function bulk_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		if ( ! isset( $_GET['wpck_duplicated'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$count = absint( wp_unslash( $_GET['wpck_duplicated'] ) );
		echo '<div class="notice notice-success is-dismissible"><p>'
			. esc_html( sprintf( /* translators: %d: number of copies */ _n( '%d item duplicated as a draft.', '%d items duplicated as drafts.', $count, 'wp-corekit' ), $count ) )
			. '</p></div>';
	}

	/**
	 * Adds the Duplicate link to the Publish box.
	 *
	 * @return void
	 */
	public static function submitbox_link() {
		global $post;
		if ( ! $post instanceof WP_Post || ! isset( self::$registered_types[ $post->post_type ] ) || 'auto-draft' === $post->post_status || ! WPCK_Duplicator::can_duplicate( $post ) ) {
			return;
		}
		echo '<div class="misc-pub-section"><a href="' . esc_url( self::duplicate_url( $post->ID ) ) . '">'
			. esc_html__( 'Duplicate', 'wp-corekit' ) . '</a></div>';
	}

	/**
	 * Builds the duplicate URL for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private static function duplicate_url( $post_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => (int) $post_id,
				),
				admin_url( 'admin.php' )
			),
			self::nonce_action( $post_id )
		);
	}

	/**
	 * Handle the duplicate request.
	 *
	 * @return void
	 */
	public static function handle() {
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		check_admin_referer( self::nonce_action( $post_id ) );

		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post || ! WPCK_Duplicator::can_duplicate( $post ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this item.', 'wp-corekit' ), 403 );
		}

		$new_id = WPCK_Duplicator::duplicate( $post );
		if ( ! $new_id ) {
			wp_die( esc_html__( 'The item could not be duplicated.', 'wp-corekit' ) );
		}

		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . (int) $new_id ) );
		exit;
	}

	/**
	 * Builds the duplicate nonce action.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private static function nonce_action( $post_id ) {
		return self::ACTION . '_' . (int) $post_id;
	}
}
