<?php
/**
 * Module: merge one category into another.
 *
 * Adds a "Merge into..." row action on the category list. The merge previews
 * which posts will move, then a second, nonce-protected request moves every
 * relationship to the target category and deletes the now-empty source.
 *
 * Security:
 * - Shown only to users who can manage the taxonomy.
 * - The preview link carries a nonce bound to the source and target IDs. The
 *   commit link carries its own nonce for the same pair.
 * - Only three integers are read from the request, each cast with absint().
 * - The source, the target and the direction are re-checked on the commit
 *   request; a stale preview cannot merge something else.
 * - Nothing is deleted before the commit request, and the commit request is a
 *   POST form with a submit button, so a plain link cannot trigger it.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Category merge module.
 *
 * @package WPCK
 */
final class WPCK_Module_Term_Merge {

	const ACTION = 'wpck_merge_term';

	/**
	 * Posts moved per batch in the commit request.
	 */
	const BATCH_SIZE = 50;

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

		add_action( 'admin_action_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );

		foreach ( self::taxonomies() as $taxonomy ) {
			add_filter( $taxonomy . '_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		}
	}

	/**
	 * Taxonomies a merge can run on.
	 *
	 * @return string[]
	 */
	public static function taxonomies() {
		return WPCK_Term_Tools::taxonomies( 'term_merge' );
	}

	/**
	 * Adds the merge action to a row.
	 *
	 * @param array<string, string>    $actions Existing row actions.
	 * @param WP_Term|string|int|mixed $term    Term of the row.
	 * @return array<string, string>
	 */
	public static function row_action( $actions, $term = null ) {
		if ( ! is_array( $actions ) || ! $term instanceof WP_Term ) {
			return $actions;
		}

		$tax = get_taxonomy( $term->taxonomy );
		if ( ! $tax || ! current_user_can( $tax->cap->manage_terms ) ) {
			return $actions;
		}

		$targets = self::mergeable_targets( (int) $term->term_id );
		if ( empty( $targets ) ) {
			return $actions;
		}

		$actions[ self::ACTION ] = '<a href="' . esc_url( self::preview_url( (int) $term->term_id, (int) $targets[0]->term_id ) ) . '">' . esc_html__( 'Merge into...', 'wp-corekit' ) . '</a>';

		return $actions;
	}

	/**
	 * Categories that the given term can be merged into.
	 *
	 * @param int $source Source term ID.
	 * @return WP_Term[]
	 */
	public static function mergeable_targets( $source ) {
		$source = WPCK_Term_Tools::row( $source );
		if ( ! $source instanceof WP_Term || ! in_array( $source->taxonomy, self::taxonomies(), true ) ) {
			return array();
		}

		// Rows, not a term query: the same table read the verdict leans on, so
		// no filter or cache can offer a target that the merge then refuses.
		$ids = $GLOBALS['wpdb']->get_col(
			$GLOBALS['wpdb']->prepare(
				"SELECT term_id FROM {$GLOBALS['wpdb']->term_taxonomy} WHERE taxonomy = %s AND term_id <> %d ORDER BY term_id ASC",
				$source->taxonomy,
				(int) $source->term_id
			)
		);

		$out = array();
		foreach ( (array) $ids as $term_id ) {
			$reason = self::blocked_reason( (int) $source->term_id, (int) $term_id );
			if ( '' !== $reason ) {
				continue;
			}
			$term = WPCK_Term_Tools::row( (int) $term_id );
			if ( $term instanceof WP_Term ) {
				$out[] = $term;
			}
		}

		return $out;
	}

	/**
	 * Why a pair cannot be merged. An empty string means it can.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return string Untranslated reason slug.
	 */
	public static function blocked_reason( $source, $target ) {
		$source = (int) $source;
		$target = (int) $target;

		if ( $source <= 0 || $target <= 0 ) {
			return 'invalid';
		}
		if ( $source === $target ) {
			return 'self';
		}

		// The rows are read straight from the table: a term moved to another
		// taxonomy still has to be told apart from a missing one, and core's own
		// lookups go missing for the moved row.
		$source_term = WPCK_Term_Tools::row( $source );
		$target_term = WPCK_Term_Tools::row( $target );
		if ( ! $source_term instanceof WP_Term || ! $target_term instanceof WP_Term ) {
			return 'invalid';
		}
		if ( $source_term->taxonomy !== $target_term->taxonomy ) {
			return 'taxonomy';
		}

		$tax = get_taxonomy( $source_term->taxonomy );
		if ( ! $tax ) {
			return 'invalid';
		}
		if ( ! current_user_can( $tax->cap->manage_terms ) ) {
			return 'capability';
		}

		if ( WPCK_Term_Tools::is_default( $source_term ) || WPCK_Term_Tools::is_default( $target_term ) ) {
			return 'default';
		}

		$children = $GLOBALS['wpdb']->get_col(
			$GLOBALS['wpdb']->prepare(
				"SELECT term_id FROM {$GLOBALS['wpdb']->term_taxonomy} WHERE taxonomy = %s AND parent = %d",
				$source_term->taxonomy,
				$source
			)
		);
		if ( ! empty( $children ) ) {
			return 'children';
		}

		// A lone term has no other row to be merged into, so the action is dead.
		// Read straight from the table, like the other guards in this method: a
		// term query filtered elsewhere must not change a merge verdict.
		$siblings = (int) $GLOBALS['wpdb']->get_var(
			$GLOBALS['wpdb']->prepare(
				"SELECT COUNT(*) FROM {$GLOBALS['wpdb']->term_taxonomy} WHERE taxonomy = %s AND term_id <> %d",
				$source_term->taxonomy,
				$source
			)
		);
		if ( $siblings < 1 ) {
			return 'last';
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
			case 'self':
				return __( 'A category cannot be merged into itself.', 'wp-corekit' );
			case 'capability':
				return __( 'You are not allowed to merge these categories.', 'wp-corekit' );
			case 'taxonomy':
				return __( 'These two terms are not in the same taxonomy.', 'wp-corekit' );
			case 'default':
				return __( 'The default category cannot be merged into another one or be the target of a merge.', 'wp-corekit' );
			case 'children':
				return __( 'This category still has child categories. Move or delete them first, then merge again.', 'wp-corekit' );
			case 'last':
				return __( 'This is the last category in this taxonomy, so nothing can be merged into it.', 'wp-corekit' );
			default:
				return __( 'This merge cannot be done.', 'wp-corekit' );
		}
	}

	/**
	 * Handles both steps: the preview (GET) and the commit (POST).
	 *
	 * @return void
	 */
	public static function handle() {
		$source = isset( $_GET['source'] ) ? absint( wp_unslash( $_GET['source'] ) ) : 0;
		$target = isset( $_GET['target'] ) ? absint( wp_unslash( $_GET['target'] ) ) : 0;

		check_admin_referer( self::nonce_action( $source, $target ) );

		$source_term = WPCK_Term_Tools::row( $source );
		if ( ! $source_term instanceof WP_Term ) {
			wp_die( esc_html__( 'The category to merge does not exist.', 'wp-corekit' ), 404 );
		}

		$reason = self::blocked_reason( $source, $target );
		if ( '' !== $reason ) {
			wp_die( esc_html( self::reason_message( $reason ) ), 'self' === $reason ? 400 : 403 );
		}

		if ( ! WPCK_Term_Tools::is_post() ) {
			self::render_preview( $source, $target );

			return;
		}

		self::commit( $source, $target );
	}

	/**
	 * Moves the posts and deletes the source category.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return void
	 */
	private static function commit( $source, $target ) {
		$source_term = WPCK_Term_Tools::row( $source );
		if ( ! $source_term instanceof WP_Term || ! in_array( $source_term->taxonomy, self::taxonomies(), true ) ) {
			wp_die( esc_html__( 'The category to merge does not exist.', 'wp-corekit' ), 404 );
		}

		$moved      = 0;
		$failed     = 0;
		$object_ids = get_objects_in_term( $source, $source_term->taxonomy );
		$object_ids = is_wp_error( $object_ids ) ? array() : array_unique( array_map( 'intval', (array) $object_ids ) );

		foreach ( array_chunk( $object_ids, self::BATCH_SIZE ) as $batch ) {
			foreach ( $batch as $object_id ) {
				$result = wp_set_object_terms( $object_id, array( $target ), $source_term->taxonomy, true );
				if ( is_wp_error( $result ) ) {
					++$failed;
					continue;
				}
				// Append alone keeps the old relationship, so remove the source explicitly.
				wp_remove_object_terms( $object_id, array( $source ), $source_term->taxonomy );
				++$moved;
			}
		}

		// A failed move leaves the source in place: deleting it would drop those relationships.
		$deleted = ( 0 === $failed ) ? wp_delete_term( $source, $source_term->taxonomy ) : new WP_Error( 'wpck_merge_unfinished' );

		$redirect = add_query_arg(
			array(
				'wpck_merged'     => $moved,
				'wpck_merge_fail' => $failed,
				'wpck_merge_gone' => ( true === $deleted ) ? 1 : 0,
			),
			admin_url( 'edit-tags.php?taxonomy=' . rawurlencode( $source_term->taxonomy ) )
		);

		$redirect = add_query_arg( 'merged_into', $target, $redirect );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Prints the confirmation screen.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return void
	 */
	private static function render_preview( $source, $target ) {
		$source_term = WPCK_Term_Tools::row( $source );
		$target_term = WPCK_Term_Tools::row( $target );
		if ( ! $source_term instanceof WP_Term || ! $target_term instanceof WP_Term ) {
			wp_die( esc_html__( 'That merge cannot be done.', 'wp-corekit' ), 404 );
		}

		$ids   = get_objects_in_term( $source, $source_term->taxonomy );
		$count = is_wp_error( $ids ) ? 0 : count( array_unique( array_map( 'intval', (array) $ids ) ) );
		$tax   = get_taxonomy( $source_term->taxonomy );
		$label = $tax ? $tax->labels->singular_name : $source_term->taxonomy;

		$title = sprintf(
			/* translators: %s: taxonomy singular label, e.g. Category. */
			__( 'Merge %s', 'wp-corekit' ),
			$label
		);

		require_once ABSPATH . 'wp-admin/admin-header.php';

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: source term name, 2: number of posts, 3: target term name. */
				_n(
					'Every item in "%1$s" will be moved to "%3$s" and then "%1$s" will be deleted. This affects %2$d item.',
					'Every item in "%1$s" will be moved to "%3$s" and then "%1$s" will be deleted. This affects %2$d items.',
					$count,
					'wp-corekit'
				),
				$source_term->name,
				$count,
				$target_term->name
			)
		) . '</p>';
		echo '<p>' . esc_html__( 'Items already in the target keep their place. The source category is only deleted after every item has moved; if any move fails, the source stays and the report says how many failed.', 'wp-corekit' ) . '</p>';

		echo '<form method="post" action="' . esc_url( self::handler_url( $source, $target ) ) . '">';
		wp_nonce_field( self::nonce_action( $source, $target ) );
		submit_button( __( 'Merge and delete', 'wp-corekit' ), 'primary', 'submit', false );
		echo ' <a class="button" href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . rawurlencode( $source_term->taxonomy ) ) ) . '">' . esc_html__( 'Cancel', 'wp-corekit' ) . '</a>';
		echo '</form>';
		echo '</div>';

		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * Shows the result notice on the list screen.
	 *
	 * @return void
	 */
	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		if ( ! isset( $_GET['wpck_merged'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$moved = absint( wp_unslash( $_GET['wpck_merged'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$failed = isset( $_GET['wpck_merge_fail'] ) ? absint( wp_unslash( $_GET['wpck_merge_fail'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$gone = isset( $_GET['wpck_merge_gone'] ) ? (bool) absint( wp_unslash( $_GET['wpck_merge_gone'] ) ) : false;

		$message = $gone
			? sprintf(
				/* translators: %d: number of items moved. */
				_n( '%d item moved and the merged category deleted.', '%d items moved and the merged category deleted.', $moved, 'wp-corekit' ),
				$moved
			)
			: __( 'The items moved, but the merged category could not be deleted.', 'wp-corekit' );

		$class = $gone ? 'notice-success' : 'notice-warning';
		printf( '<div class="notice %s is-dismissible"><p>%s</p></div>', esc_attr( $class ), esc_html( $message ) );

		if ( $failed > 0 ) {
			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of items that could not be moved. */
						_n( '%d item could not be moved and keeps its old category.', '%d items could not be moved and keep their old category.', $failed, 'wp-corekit' ),
						$failed
					)
				)
			);
		}
	}

	/**
	 * Builds the nonce action for a pair.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return string
	 */
	public static function nonce_action( $source, $target ) {
		return self::ACTION . '_' . (int) $source . '_' . (int) $target;
	}

	/**
	 * Builds the preview link.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return string
	 */
	public static function preview_url( $source, $target ) {
		return wp_nonce_url( self::handler_url( $source, $target ), self::nonce_action( $source, $target ) );
	}

	/**
	 * Builds the admin action URL for a pair.
	 *
	 * @param int $source Source term ID.
	 * @param int $target Target term ID.
	 * @return string
	 */
	private static function handler_url( $source, $target ) {
		return add_query_arg(
			array(
				'action' => self::ACTION,
				'source' => (int) $source,
				'target' => (int) $target,
			),
			admin_url( 'admin.php' )
		);
	}
}
