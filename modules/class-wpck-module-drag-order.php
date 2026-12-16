<?php
/**
 * Module: Drag-and-drop ordering.
 *
 * Adds an opt-in Sort Order screen for selected post types and taxonomies,
 * writes menu_order / term meta through an authenticated AJAX endpoint and
 * applies the saved order to front-end listings that did not ask for an order
 * of their own.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ordering and drag-and-drop module.
 *
 * @package WPCK
 */
final class WPCK_Module_Drag_Order {

	const NONCE = 'wpck_save_order';
	const PAGE  = 'wpck-sort-order';

	/**
	 * Post statuses the Sort Order screen lists and the writer counts.
	 */
	const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * Most items one list on the Sort Order screen draws.
	 */
	const MAX_ITEMS = 500;

	/**
	 * Whether this module has been booted (enabled in settings).
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Boots the module.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		self::$active = true;
		add_filter( 'pre_get_posts', array( __CLASS__, 'front_order' ) );
		add_filter( 'terms_clauses', array( __CLASS__, 'term_order' ), 10, 3 );

		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_wpck_save_order', array( __CLASS__, 'save_order' ) );
	}

	/**
	 * Post types enabled for ordering.
	 *
	 * @return string[]
	 */
	public static function enabled_post_types() {
		if ( ! self::$active ) {
			return array();
		}

		$settings = WPCK_Settings::get();
		$types    = isset( $settings['drag_order_post_types'] ) && is_array( $settings['drag_order_post_types'] ) ? $settings['drag_order_post_types'] : array();
		$types    = apply_filters( 'wpck_drag_order_post_types', $types );
		$types    = is_array( $types ) ? array_map( 'strval', $types ) : array();
		$known    = array_keys( get_post_types( array( 'public' => true ), 'names' ) );

		return array_values( array_intersect( $types, $known ) );
	}

	/**
	 * Taxonomies enabled for ordering.
	 *
	 * @return string[]
	 */
	public static function enabled_taxonomies() {
		if ( ! self::$active ) {
			return array();
		}

		$settings   = WPCK_Settings::get();
		$taxonomies = isset( $settings['drag_order_taxonomies'] ) && is_array( $settings['drag_order_taxonomies'] ) ? $settings['drag_order_taxonomies'] : array();
		$taxonomies = apply_filters( 'wpck_drag_order_taxonomies', $taxonomies );
		$taxonomies = is_array( $taxonomies ) ? array_map( 'strval', $taxonomies ) : array();
		$known      = array_keys( get_taxonomies( array( 'public' => true ), 'names' ) );

		return array_values( array_intersect( $taxonomies, $known ) );
	}

	/**
	 * Is a post type enabled?
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public static function is_type_enabled( $post_type ) {
		return in_array( (string) $post_type, self::enabled_post_types(), true );
	}

	/**
	 * Sort front-end main queries for enabled post types.
	 *
	 * The saved order is only applied to a listing that has not asked for an
	 * order of its own. A theme that sets `orderby` to anything other than
	 * WordPress's own default keeps it, a curated `post__in` set keeps its
	 * sequence, and `wpck_drag_order_front_query` can veto the override for a
	 * single query. `wpck_drag_order_front_orderby` and
	 * `wpck_drag_order_front_order` replace the clause itself.
	 *
	 * @param WP_Query $query Query object.
	 * @return void
	 */
	public static function front_order( $query ) {
		if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		$types = array_map( 'strval', (array) $query->get( 'post_type' ) );
		if ( empty( $types ) ) {
			if ( $query->is_home() ) {
				$types = array( 'post' );
			} else {
				return;
			}
		}

		if ( ! array_intersect( $types, self::enabled_post_types() ) ) {
			return;
		}

		if ( ! self::may_reorder( $query ) ) {
			return;
		}

		/**
		 * Filters whether the saved order replaces this query's order.
		 *
		 * @param bool     $apply Whether to apply the saved order.
		 * @param WP_Query $query The main query being filtered.
		 * @param string[] $types Post types the query is listing.
		 */
		if ( ! apply_filters( 'wpck_drag_order_front_query', true, $query, $types ) ) {
			return;
		}

		/**
		 * Filters the orderby clause used for a reordered front-end query.
		 *
		 * @param string   $orderby Clause, `menu_order title` by default.
		 * @param WP_Query $query   The main query being filtered.
		 */
		$orderby = (string) apply_filters( 'wpck_drag_order_front_orderby', 'menu_order title', $query );

		/**
		 * Filters the direction used for a reordered front-end query.
		 *
		 * @param string   $order Direction, `ASC` by default.
		 * @param WP_Query $query   The main query being filtered.
		 */
		$order = (string) apply_filters( 'wpck_drag_order_front_order', 'ASC', $query );

		$query->set( 'orderby', $orderby );
		$query->set( 'order', 'DESC' === strtoupper( $order ) ? 'DESC' : 'ASC' );
	}

	/**
	 * Whether a query is still free to be reordered.
	 *
	 * A query counts as taken when it asked for any order other than the one
	 * WordPress applies on its own, or when it named the exact posts to show.
	 *
	 * @param WP_Query $query Query object.
	 * @return bool
	 */
	public static function may_reorder( $query ) {
		if ( ! $query instanceof WP_Query ) {
			return false;
		}

		$orderby = strtolower( trim( (string) $query->get( 'orderby' ) ) );
		if ( '' !== $orderby && ! in_array( $orderby, array( 'date', 'date desc', 'date id' ), true ) ) {
			return false;
		}

		foreach ( array( 'post__in', 'post_name__in', 'p', 'page_id', 'name' ) as $curated ) {
			if ( ! empty( $query->get( $curated ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Sort front-end term queries for enabled taxonomies.
	 *
	 * @param array<string, string> $clauses    SQL clauses.
	 * @param array<string>         $taxonomies Taxonomies being queried.
	 * @param array<string, mixed>  $args       get_terms() arguments.
	 * @return array<string, string>
	 */
	public static function term_order( $clauses, $taxonomies, $args ) {
		if ( is_admin() || empty( $taxonomies ) || ! is_array( $clauses ) ) {
			return $clauses;
		}

		$taxonomies = array_map( 'strval', (array) $taxonomies );
		if ( ! array_intersect( $taxonomies, self::enabled_taxonomies() ) ) {
			return $clauses;
		}

		$orderby = isset( $args['orderby'] ) ? (string) $args['orderby'] : '';
		if ( '' !== $orderby && ! in_array( $orderby, array( 'name', 'term_id' ), true ) ) {
			return $clauses;
		}

		global $wpdb;
		$ordered            = $clauses;
		$ordered['join']   .= " LEFT JOIN {$wpdb->termmeta} AS wpck_tm ON t.term_id = wpck_tm.term_id AND wpck_tm.meta_key = 'wpck_order'";
		$ordered['orderby'] = 'ORDER BY CAST( COALESCE( wpck_tm.meta_value, 0 ) AS SIGNED ) ASC, t.name ASC';
		$ordered['order']   = '';

		/**
		 * Filters the finished term clauses, so a theme can restore its own order.
		 *
		 * @param array<string, string> $ordered    Clauses with the saved order applied.
		 * @param array<string, string> $clauses    Clauses from WordPress, before the change.
		 * @param string[]              $taxonomies Taxonomies being queried.
		 * @param array<string, mixed>  $args       get_terms() arguments.
		 */
		$filtered = apply_filters( 'wpck_drag_order_term_clauses', $ordered, $clauses, $taxonomies, $args );

		return is_array( $filtered ) ? $filtered : $clauses;
	}

	/**
	 * Add the Sort Order screen.
	 *
	 * @return void
	 */
	public static function menu() {
		add_management_page(
			__( 'Sort Order', 'wp-corekit' ),
			__( 'Sort Order', 'wp-corekit' ),
			'edit_posts',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Load assets on the Sort Order screen only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'tools_page_' . self::PAGE !== $hook ) {
			return;
		}

		wp_enqueue_style( 'wpck-order', WPCK_URL . 'assets/css/order.css', array( 'dashicons' ), WPCK_VERSION );
		wp_enqueue_script( 'wpck-order', WPCK_URL . 'assets/js/order.js', array(), WPCK_VERSION, true );
	}

	/**
	 * Render the Sort Order screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to reorder content.', 'wp-corekit' ) );
		}

		$post_types = self::enabled_post_types();
		$taxonomies = self::enabled_taxonomies();
		$nonce      = wp_create_nonce( self::NONCE );

		echo '<div class="wrap wpck-sort-order">';
		echo '<h1>' . esc_html__( 'Sort Order', 'wp-corekit' ) . '</h1>';
		echo '<p class="wpck-order-intro">' . esc_html__( 'Drag the handle to reorder items, or use the up and down buttons. Changes save automatically.', 'wp-corekit' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'This order applies to the archive and blog listings for the types below. A template that asks for its own order, such as newest first or a hand-picked list of posts, keeps it. Use the wpck_drag_order_front_query filter to stop the override for one query.', 'wp-corekit' ) . '</p>';

		if ( empty( $post_types ) && empty( $taxonomies ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'No post types or taxonomies have been selected. Enable them on the WP CoreKit settings screen first.', 'wp-corekit' ) . '</p></div>';
			echo '</div>';
			return;
		}

		foreach ( $post_types as $post_type ) {
			self::render_post_type( $post_type, $nonce );
		}
		foreach ( $taxonomies as $taxonomy ) {
			self::render_taxonomy( $taxonomy, $nonce );
		}

		echo '</div>';
	}

	/**
	 * Render one post type list.
	 *
	 * @param string $post_type Post type slug.
	 * @param string $nonce     Save nonce.
	 * @return void
	 */
	private static function render_post_type( $post_type, $nonce ) {
		$object = get_post_type_object( $post_type );
		if ( ! $object || ! current_user_can( $object->cap->edit_posts ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => self::STATUSES,
				// phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Admin-only reorder screen deliberately lists at most MAX_ITEMS items of one post type.
				'posts_per_page'   => self::MAX_ITEMS,
				'orderby'          => 'menu_order title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		echo '<section class="wpck-order-section" aria-labelledby="wpck-order-title-' . esc_attr( $post_type ) . '">';
		echo '<h2 id="wpck-order-title-' . esc_attr( $post_type ) . '">' . esc_html( $object->labels->name ) . '</h2>';
		echo '<p class="wpck-order-status" aria-live="polite"></p>';
		if ( empty( $posts ) ) {
			echo '<p>' . esc_html__( 'No items found.', 'wp-corekit' ) . '</p>';
			echo '</section>';
			return;
		}

		$counts = wp_count_posts( $post_type );
		$total  = 0;
		foreach ( self::STATUSES as $status ) {
			$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
		}
		if ( $total > count( $posts ) ) {
			echo '<p class="wpck-order-note">' . esc_html( sprintf( /* translators: %d: number of items shown */ __( 'Only the first %d items are shown. The rest keep their current position.', 'wp-corekit' ), count( $posts ) ) ) . '</p>';
		}

		echo '<ul class="wpck-order-list" data-wpck-order-type="' . esc_attr( $post_type ) . '" data-wpck-order-nonce="' . esc_attr( $nonce ) . '">';
		foreach ( $posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$status      = get_post_status_object( $post->post_status );
			$status_name = $status ? $status->label : $post->post_status;
			$title       = '' !== trim( (string) $post->post_title ) ? $post->post_title : __( '(no title)', 'wp-corekit' );
			echo '<li class="wpck-order-item" data-wpck-order-id="' . esc_attr( (string) $post->ID ) . '">';
			echo '<span class="wpck-drag-handle" draggable="true" aria-hidden="true"><span class="dashicons dashicons-menu"></span></span>';
			echo '<span class="wpck-order-title"><a href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html( $title ) . '</a> <span class="wpck-order-meta">' . esc_html( $status_name ) . '</span></span>';
			echo '<span class="wpck-order-buttons">';
			echo '<button type="button" class="button-link wpck-order-move" data-direction="up" aria-label="' . esc_attr__( 'Move up', 'wp-corekit' ) . '"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>';
			echo '<button type="button" class="button-link wpck-order-move" data-direction="down" aria-label="' . esc_attr__( 'Move down', 'wp-corekit' ) . '"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
			echo '</span>';
			echo '</li>';
		}
		echo '</ul>';
		echo '</section>';
	}

	/**
	 * Render one taxonomy list.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @param string $nonce    Save nonce.
	 * @return void
	 */
	private static function render_taxonomy( $taxonomy, $nonce ) {
		$object = get_taxonomy( $taxonomy );
		if ( ! $object || ! current_user_can( $object->cap->manage_terms ) ) {
			return;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => self::MAX_ITEMS,
			)
		);
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}

		usort(
			$terms,
			static function ( $a, $b ) {
				$order_a = (int) get_term_meta( $a->term_id, 'wpck_order', true );
				$order_b = (int) get_term_meta( $b->term_id, 'wpck_order', true );
				if ( $order_a === $order_b ) {
					return strcasecmp( $a->name, $b->name );
				}
				return $order_a <=> $order_b;
			}
		);

		echo '<section class="wpck-order-section" aria-labelledby="wpck-order-title-' . esc_attr( $taxonomy ) . '">';
		echo '<h2 id="wpck-order-title-' . esc_attr( $taxonomy ) . '">' . esc_html( $object->labels->name ) . '</h2>';
		echo '<p class="wpck-order-status" aria-live="polite"></p>';
		if ( empty( $terms ) ) {
			echo '<p>' . esc_html__( 'No items found.', 'wp-corekit' ) . '</p>';
			echo '</section>';
			return;
		}

		$total_terms = wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $total_terms ) && (int) $total_terms > count( $terms ) ) {
			echo '<p class="wpck-order-note">' . esc_html( sprintf( /* translators: %d: number of terms shown */ __( 'Only the first %d terms are shown. The rest keep their current position.', 'wp-corekit' ), count( $terms ) ) ) . '</p>';
		}

		echo '<ul class="wpck-order-list" data-wpck-order-type="taxonomy" data-wpck-order-taxonomy="' . esc_attr( $taxonomy ) . '" data-wpck-order-nonce="' . esc_attr( $nonce ) . '">';
		foreach ( $terms as $term ) {
			$edit = get_edit_term_link( $term, $taxonomy );
			echo '<li class="wpck-order-item" data-wpck-order-id="' . esc_attr( (string) $term->term_id ) . '">';
			echo '<span class="wpck-drag-handle" draggable="true" aria-hidden="true"><span class="dashicons dashicons-menu"></span></span>';
			echo '<span class="wpck-order-title">';
			if ( $edit ) {
				echo '<a href="' . esc_url( $edit ) . '">' . esc_html( $term->name ) . '</a>';
			} else {
				echo esc_html( $term->name );
			}
			echo ' <span class="wpck-order-meta">' . esc_html( (string) $term->count ) . '</span>';
			echo '</span>';
			echo '<span class="wpck-order-buttons">';
			echo '<button type="button" class="button-link wpck-order-move" data-direction="up" aria-label="' . esc_attr__( 'Move up', 'wp-corekit' ) . '"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>';
			echo '<button type="button" class="button-link wpck-order-move" data-direction="down" aria-label="' . esc_attr__( 'Move down', 'wp-corekit' ) . '"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
			echo '</span>';
			echo '</li>';
		}
		echo '</ul>';
		echo '</section>';
	}

	/**
	 * Persist an order from the Sort Order screen or Page Manager.
	 *
	 * @return void
	 */
	public static function save_order() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'The security check failed. Reload and try again.', 'wp-corekit' ) ), 403 );
		}

		$type     = isset( $_POST['order_type'] ) ? sanitize_key( wp_unslash( $_POST['order_type'] ) ) : '';
		$taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy'] ) ) : '';
		$ids      = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_map( 'absint', wp_unslash( $_POST['ids'] ) ) : array();
		$ids      = array_values( array_filter( array_unique( $ids ) ) );
		$saved    = 0;

		if ( empty( $ids ) || count( $ids ) > self::MAX_ITEMS ) {
			wp_send_json_error( array( 'message' => __( 'No items were sent.', 'wp-corekit' ) ), 400 );
		}

		if ( 'taxonomy' === $type ) {
			if ( ! $taxonomy || ! in_array( $taxonomy, self::enabled_taxonomies(), true ) || ! taxonomy_exists( $taxonomy ) ) {
				wp_send_json_error( array( 'message' => __( 'This taxonomy is not enabled for sorting.', 'wp-corekit' ) ), 403 );
			}
			$object = get_taxonomy( $taxonomy );
			if ( ! $object || ! current_user_can( $object->cap->manage_terms ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to reorder these terms.', 'wp-corekit' ) ), 403 );
			}
			$current = array();
			foreach ( $ids as $term_id ) {
				$term = get_term( $term_id, $taxonomy );
				if ( ! $term || is_wp_error( $term ) ) {
					continue;
				}
				$current[ (int) $term_id ] = (int) get_term_meta( (int) $term_id, 'wpck_order', true );
			}
			if ( empty( $current ) ) {
				wp_send_json_error( array( 'message' => __( 'No items could be updated.', 'wp-corekit' ) ), 400 );
			}

			$positions = self::positions( $current, self::orderable_term_ids( $taxonomy ) );
			if ( is_wp_error( $positions ) ) {
				wp_send_json_error( array( 'message' => $positions->get_error_message() ), 409 );
			}

			foreach ( $current as $term_id => $old ) {
				$position = (int) $positions[ $term_id ];
				if ( $old !== $position ) {
					update_term_meta( $term_id, 'wpck_order', $position );
				}
				++$saved;
			}
			clean_term_cache( array_keys( $current ), $taxonomy );
		} else {
			if ( ! in_array( $type, self::enabled_post_types(), true ) || ! post_type_exists( $type ) ) {
				wp_send_json_error( array( 'message' => __( 'This post type is not enabled for sorting.', 'wp-corekit' ) ), 403 );
			}
			$object = get_post_type_object( $type );
			if ( ! $object || ! current_user_can( $object->cap->edit_posts ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to reorder these items.', 'wp-corekit' ) ), 403 );
			}
			global $wpdb;

			$current = array();
			foreach ( $ids as $post_id ) {
				$post = get_post( $post_id );
				if ( ! $post || $post->post_type !== $type || ! current_user_can( 'edit_post', $post_id ) ) {
					continue;
				}
				$current[ (int) $post_id ] = (int) $post->menu_order;
			}
			if ( empty( $current ) ) {
				wp_send_json_error( array( 'message' => __( 'No items could be updated.', 'wp-corekit' ) ), 400 );
			}

			$positions = self::positions( $current, self::orderable_ids( $type ) );
			if ( is_wp_error( $positions ) ) {
				wp_send_json_error( array( 'message' => $positions->get_error_message() ), 409 );
			}

			foreach ( $current as $post_id => $old ) {
				$position = (int) $positions[ $post_id ];
				if ( $old === $position ) {
					++$saved;
					continue;
				}

				// Update menu_order only: wp_update_post() would also bump post_modified.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Direct menu_order update avoids bumping post_modified; the post cache is cleared below.
				$result = $wpdb->update(
					$wpdb->posts,
					array( 'menu_order' => $position ),
					array( 'ID' => (int) $post_id ),
					array( '%d' ),
					array( '%d' )
				);
				if ( false === $result ) {
					continue;
				}

				clean_post_cache( (int) $post_id );
				++$saved;
			}
		}

		if ( ! $saved ) {
			wp_send_json_error( array( 'message' => __( 'No items could be updated.', 'wp-corekit' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'message' => sprintf( /* translators: %d: number of items saved */ _n( '%d item saved.', '%d items saved.', $saved, 'wp-corekit' ), $saved ),
				'count'   => $saved,
			),
			200
		);
	}

	/**
	 * Work out the position to write for every item in a submission.
	 *
	 * The list on screen can be a subset of everything of that type: items the
	 * current user may not edit are left out, and a list longer than MAX_ITEMS is
	 * cut off. Numbering such a subset from 1 would write those numbers over
	 * positions that items outside the submission already hold, so a subset only
	 * reuses the positions its own items already occupy.
	 *
	 * @param array<int, int> $current Submitted ids in the new order, mapped to their current position.
	 * @param int[]           $all_ids Every id of this type, in its current order.
	 * @return int[]|WP_Error Position per submitted id, or an error when a subset cannot be expressed.
	 */
	private static function positions( array $current, array $all_ids ) {
		$ids = array_keys( $current );

		if ( count( $ids ) === count( $all_ids ) && array() === array_diff( $ids, $all_ids ) && array() === array_diff( $all_ids, $ids ) ) {
			return array_combine( $ids, range( 1, count( $ids ) ) );
		}

		$slots = array_values( $current );
		sort( $slots, SORT_NUMERIC );
		if ( count( array_unique( $slots ) ) !== count( $slots ) ) {
			return new WP_Error( 'wpck_order_subset', __( 'These items share a position with each other or with items outside this list, so this part cannot be saved on its own. Save the full list on the Sort Order screen, then reload this page.', 'wp-corekit' ) );
		}

		return array_combine( $ids, $slots );
	}

	/**
	 * Every id of a post type that the Sort Order screen lists.
	 *
	 * @param string $post_type Post type slug.
	 * @return int[]
	 */
	private static function orderable_ids( $post_type ) {
		$ids = get_posts(
			array(
				'post_type'        => $post_type,
				'post_status'      => self::STATUSES,
				// phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- The writer compares a submission with every item of the type to tell a partial list from a complete one.
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'orderby'          => 'menu_order title',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Every term id of one taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return int[]
	 */
	private static function orderable_term_ids( $taxonomy ) {
		$ids = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
				'number'     => 0,
			)
		);

		return is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
	}
}
