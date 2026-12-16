<?php
/**
 * Module: change the post type of a post or page.
 *
 * Adds a "Change type" row action and one bulk action per target type on
 * every public list screen. The post is moved with wp_update_post(), so it
 * keeps its ID, content, meta, author and comments and changes list screen
 * instead of being copied. Terms filed under a taxonomy the target type does
 * not have are removed from the post afterwards, and the number of removed
 * terms is reported.
 *
 * Security:
 * - Shown only to users who can edit the post and create posts of the target.
 * - The row link carries a nonce bound to the post ID, and the action is a
 *   confirmation screen with a submit button, so a crawler changes nothing.
 * - The bulk path runs inside core's own bulk screen, which core protects
 *   with its 'bulk-posts' nonce; every post is re-checked one by one.
 * - Only the post ID and one post type name are read from the request.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post type change module.
 *
 * @package WPCK
 */
final class WPCK_Module_Change_Post_Type {

	const ACTION = 'wpck_change_post_type';

	const BULK_PREFIX = 'wpck_change_to_';

	/**
	 * Post types that currently have the row action and bulk actions.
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
		self::register_for_types( self::supported_types() );

		// Also cover custom post types that are registered after this module.
		add_action( 'admin_init', array( __CLASS__, 'register_bulk_actions' ), 99 );
		add_action( 'current_screen', array( __CLASS__, 'register_bulk_actions' ) );
	}

	/**
	 * Registers the row and bulk actions for specific list screens.
	 *
	 * Idempotent, so the module can be asked to cover a type twice.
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
	 * Registers hooks shared by every list screen.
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
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Register the bulk actions again, for types registered late.
	 *
	 * @return void
	 */
	public static function register_bulk_actions() {
		self::register_for_types( self::supported_types() );
	}

	/**
	 * Post types whose list screen gets the actions.
	 *
	 * @return string[]
	 */
	public static function supported_types() {
		$types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $name => $type ) {
			if ( 'attachment' === $name || 'revision' === $name || 'nav_menu_item' === $name ) {
				continue;
			}
			if ( ! empty( $type->_builtin ) && ! $type->public ) {
				continue;
			}
			$types[] = $name;
		}

		return $types;
	}

	/**
	 * The types a post of this type may move to, for this user.
	 *
	 * @param string $source Source post type name.
	 * @return array<string, WP_Post_Type>
	 */
	public static function targets( $source ) {
		$targets = array();

		foreach ( self::supported_types() as $name ) {
			$type = get_post_type_object( $name );
			if ( ! $type || $name === $source ) {
				continue;
			}
			if ( ! current_user_can( $type->cap->create_posts ) ) {
				continue;
			}
			$targets[ $name ] = $type;
		}

		return $targets;
	}

	/**
	 * Why a post cannot change type. An empty string means it can.
	 *
	 * @param int $post_id Post ID.
	 * @return string Untranslated reason slug.
	 * @internal
	 */
	public static function blocked_reason( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return 'invalid';
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, self::supported_types(), true ) ) {
			return 'invalid';
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return 'capability';
		}
		if ( array() === self::targets( $post->post_type ) ) {
			return 'no_target';
		}

		return '';
	}

	/**
	 * One sentence for a blocked reason.
	 *
	 * @param string $reason Reason slug.
	 * @return string
	 */
	public static function reason_message( $reason ) {
		switch ( $reason ) {
			case 'capability':
				return __( 'You are not allowed to change the type of this item.', 'wp-corekit' );
			case 'no_target':
				return __( 'There is no other post type you are allowed to create.', 'wp-corekit' );
			default:
				return __( 'This item cannot change its post type.', 'wp-corekit' );
		}
	}

	/**
	 * Adds the change action to a row.
	 *
	 * @param array<string, string> $actions Existing row actions.
	 * @param WP_Post|mixed         $post    Post of the row.
	 * @return array<string, string>
	 */
	public static function row_action( $actions, $post = null ) {
		if ( ! is_array( $actions ) || ! $post instanceof WP_Post ) {
			return $actions;
		}
		if ( '' !== self::blocked_reason( (int) $post->ID ) ) {
			return $actions;
		}

		$actions[ self::ACTION ] = '<a href="' . esc_url( wp_nonce_url( self::handler_url( (int) $post->ID ), self::nonce_action( (int) $post->ID ) ) ) . '">' . esc_html__( 'Change type', 'wp-corekit' ) . '</a>';

		return $actions;
	}

	/**
	 * Adds one bulk action per possible target type.
	 *
	 * @param array<string, string> $actions Existing bulk actions.
	 * @return array<string, string>
	 */
	public static function bulk_action( $actions ) {
		if ( ! is_array( $actions ) ) {
			return $actions;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$source = $screen && isset( $screen->post_type ) ? (string) $screen->post_type : '';
		if ( '' === $source ) {
			return $actions;
		}

		foreach ( self::targets( $source ) as $name => $type ) {
			$actions[ self::BULK_PREFIX . $name ] = sprintf(
				/* translators: %s: post type plural name, e.g. Pages. */
				__( 'Change type to %s', 'wp-corekit' ),
				$type->labels->name
			);
		}

		return $actions;
	}

	/**
	 * Handles the row action: the confirmation (GET) and the change (POST).
	 *
	 * @return void
	 */
	public static function handle() {
		$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

		check_admin_referer( self::nonce_action( $post_id ) );

		$reason = self::blocked_reason( $post_id );
		if ( '' !== $reason ) {
			wp_die( esc_html( self::reason_message( $reason ) ), 'capability' === $reason ? 403 : 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			wp_die( esc_html__( 'The item does not exist.', 'wp-corekit' ), 404 );
		}

		if ( ! self::is_post() ) {
			self::render_confirm( $post );
		} else {
			self::change_from_request( $post );
		}

		exit;
	}

	/**
	 * Whether the current request is a POST.
	 *
	 * @return bool
	 */
	public static function is_post() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) ) {
			return false;
		}

		return 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
	}

	/**
	 * Reads the chosen target and moves the post.
	 *
	 * @param WP_Post $post Post to move.
	 * @return void
	 */
	private static function change_from_request( WP_Post $post ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- handle() checks the nonce before this runs.
		$target = isset( $_POST['wpck_target'] ) ? sanitize_key( wp_unslash( $_POST['wpck_target'] ) ) : '';
		$result = self::move( $post, $target );

		if ( ! $result['changed'] ) {
			wp_die( esc_html( $result['message'] ), 403 );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'wpck_type_from'    => $post->post_type,
					'wpck_type_to'      => $target,
					'wpck_type_changed' => 1,
					'wpck_type_pruned'  => (int) $result['pruned'],
				),
				admin_url( 'edit.php?post_type=' . rawurlencode( $target ) )
			)
		);
		exit;
	}

	/**
	 * Moves one post to another post type.
	 *
	 * Core keeps the terms of a taxonomy the new type does not have, so they
	 * are removed here with wp_remove_object_terms() instead: the post keeps
	 * every term of every taxonomy both types share.
	 *
	 * @param WP_Post $post   Post to move.
	 * @param string  $target Target post type name.
	 * @return array{changed: bool, pruned: int, message: string}
	 */
	public static function move( WP_Post $post, $target ) {
		$target = sanitize_key( (string) $target );
		$types  = self::targets( $post->post_type );

		if ( ! isset( $types[ $target ] ) ) {
			return array(
				'changed' => false,
				'pruned'  => 0,
				'message' => __( 'That post type cannot be chosen for this item.', 'wp-corekit' ),
			);
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return array(
				'changed' => false,
				'pruned'  => 0,
				'message' => self::reason_message( 'capability' ),
			);
		}

		$prune = self::prunable( $post->ID, $target );
		$type  = $types[ $target ];

		$updated = wp_update_post(
			array(
				'ID'          => $post->ID,
				'post_type'   => $target,
				// A parent only means something on a hierarchical type.
				'post_parent' => $type->hierarchical ? (int) $post->post_parent : 0,
			),
			true
		);

		if ( is_wp_error( $updated ) || ! $updated ) {
			return array(
				'changed' => false,
				'pruned'  => 0,
				'message' => __( 'The item could not change its post type.', 'wp-corekit' ),
			);
		}

		$pruned = 0;
		foreach ( $prune as $orphan ) {
			$removed = wp_remove_object_terms( $post->ID, $orphan['ids'], $orphan['taxonomy'] );
			if ( true === $removed ) {
				$pruned += count( $orphan['ids'] );
			}
		}

		return array(
			'changed' => true,
			'pruned'  => $pruned,
			'message' => '',
		);
	}

	/**
	 * Terms that would be removed by a move, grouped by taxonomy.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $target  Target post type name.
	 * @return array<int, array{taxonomy: string, label: string, ids: int[], names: string[]}>
	 */
	public static function prunable( $post_id, $target ) {
		$post   = get_post( (int) $post_id );
		$orphan = array();
		if ( ! $post instanceof WP_Post ) {
			return $orphan;
		}

		$source_taxes = get_object_taxonomies( $post->post_type, 'names' );
		$target_taxes = get_object_taxonomies( sanitize_key( (string) $target ), 'names' );
		$lost         = array_diff( $source_taxes, $target_taxes );

		foreach ( $lost as $taxonomy ) {
			$terms = wp_get_object_terms( $post->ID, $taxonomy );
			if ( is_wp_error( $terms ) || array() === $terms ) {
				continue;
			}
			$tax   = get_taxonomy( $taxonomy );
			$ids   = array();
			$names = array();
			foreach ( $terms as $term ) {
				$ids[]   = (int) $term->term_id;
				$names[] = (string) $term->name;
			}
			$orphan[] = array(
				'taxonomy' => $taxonomy,
				'label'    => $tax ? $tax->labels->name : $taxonomy,
				'ids'      => $ids,
				'names'    => $names,
			);
		}

		return $orphan;
	}

	/**
	 * Prints the confirmation screen.
	 *
	 * @param WP_Post $post Post to move.
	 * @return void
	 */
	private static function render_confirm( WP_Post $post ) {
		$source = get_post_type_object( $post->post_type );
		$label  = $source ? $source->labels->singular_name : $post->post_type;
		$title  = sprintf(
			/* translators: 1: post type singular name, e.g. Post, 2: post title. */
			__( 'Change the type of %1$s: %2$s', 'wp-corekit' ),
			$label,
			$post->post_title
		);

		require_once ABSPATH . 'wp-admin/admin-header.php';

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<p>' . esc_html__( 'The item keeps its ID, content, fields, author and comments, and is listed under the new type from now on. Choose the type:', 'wp-corekit' ) . '</p>';

		echo '<form method="post" action="' . esc_url( self::handler_url( (int) $post->ID ) ) . '">';
		wp_nonce_field( self::nonce_action( (int) $post->ID ) );

		foreach ( self::targets( $post->post_type ) as $name => $type ) {
			$prune = self::prunable( (int) $post->ID, $name );

			echo '<p><label><input type="radio" name="wpck_target" value="' . esc_attr( $name ) . '" /> ' . esc_html( $type->labels->singular_name ) . '</label></p>';

			foreach ( $prune as $orphan ) {
				echo '<p class="description" style="margin-left:1.5em">' . esc_html(
					sprintf(
						/* translators: 1: taxonomy plural name, 2: comma separated term names. */
						__( 'A %1$s does not exist for this type, so these terms would be removed from the item: %2$s.', 'wp-corekit' ),
						$orphan['label'],
						implode( ', ', $orphan['names'] )
					)
				) . '</p>';
			}
		}

		submit_button( __( 'Change the type', 'wp-corekit' ), 'primary', 'submit', false );

		if ( $source && ! empty( $source->public ) ) {
			echo ' <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . rawurlencode( $post->post_type ) ) ) . '">' . esc_html__( 'Cancel', 'wp-corekit' ) . '</a>';
		}

		echo '</form>';
		echo '</div>';

		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * Handles the bulk action core handed over.
	 *
	 * Core checks its own bulk nonce before this filter runs; every post is
	 * still checked here for its own capability and its own source type.
	 *
	 * @param string $redirect Redirect URL core built.
	 * @param string $action   Action name.
	 * @param int[]  $post_ids Selected post IDs.
	 * @return string
	 */
	public static function handle_bulk( $redirect, $action, $post_ids ) {
		if ( ! is_string( $action ) || 0 !== strpos( $action, self::BULK_PREFIX ) ) {
			return $redirect;
		}

		$target = sanitize_key( substr( $action, strlen( self::BULK_PREFIX ) ) );
		$ids    = is_array( $post_ids ) ? array_map( 'absint', $post_ids ) : array();
		$source = '';
		$moved  = 0;
		$skip   = 0;
		$pruned = 0;

		foreach ( $ids as $post_id ) {
			$post = get_post( (int) $post_id );
			if ( ! $post instanceof WP_Post ) {
				++$skip;
				continue;
			}

			$result = self::move( $post, $target );
			if ( ! $result['changed'] ) {
				++$skip;
				continue;
			}

			$source = $post->post_type;
			++$moved;
			$pruned += (int) $result['pruned'];
		}

		return add_query_arg(
			array(
				'wpck_type_from'    => $source,
				'wpck_type_to'      => $target,
				'wpck_type_changed' => $moved,
				'wpck_type_skipped' => $skip,
				'wpck_type_pruned'  => $pruned,
			),
			$redirect
		);
	}

	/**
	 * URL of the row action handler for one post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function handler_url( $post_id ) {
		return admin_url( 'admin.php?action=' . self::ACTION . '&post=' . (int) $post_id );
	}

	/**
	 * Builds the nonce action for one post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function nonce_action( $post_id ) {
		return self::ACTION . '_' . (int) $post_id;
	}

	/**
	 * Prints the notice after a change, for both the row and the bulk path.
	 *
	 * @return void
	 */
	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice parameter; no state is changed.
		$to = isset( $_GET['wpck_type_to'] ) ? sanitize_key( wp_unslash( $_GET['wpck_type_to'] ) ) : '';
		if ( '' === $to ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice parameter; no state is changed.
		$changed = isset( $_GET['wpck_type_changed'] ) ? absint( wp_unslash( $_GET['wpck_type_changed'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice parameter; no state is changed.
		$skipped = isset( $_GET['wpck_type_skipped'] ) ? absint( wp_unslash( $_GET['wpck_type_skipped'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice parameter; no state is changed.
		$pruned = isset( $_GET['wpck_type_pruned'] ) ? absint( wp_unslash( $_GET['wpck_type_pruned'] ) ) : 0;
		$type   = get_post_type_object( $to );
		$label  = $type ? $type->labels->name : $to;

		if ( $changed > 0 ) {
			$message = sprintf(
				/* translators: 1: number of items, 2: post type plural name. */
				_n( '%1$d item now uses the %2$s post type.', '%1$d items now use the %2$s post type.', $changed, 'wp-corekit' ),
				$changed,
				$label
			);
			if ( $pruned > 0 ) {
				$message .= ' ' . sprintf(
					/* translators: %d: number of terms. */
					_n( '%d term that the new type does not have was removed.', '%d terms that the new type does not have were removed.', $pruned, 'wp-corekit' ),
					$pruned
				);
			}
		} else {
			$message = __( 'No item changed its post type.', 'wp-corekit' );
		}

		if ( $skipped > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of items. */
				_n( '%d item was skipped because you cannot change it.', '%d items were skipped because you cannot change them.', $skipped, 'wp-corekit' ),
				$skipped
			);
		}

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}
