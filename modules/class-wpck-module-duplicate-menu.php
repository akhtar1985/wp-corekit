<?php
/**
 * Module: Duplicate navigation menus and items.
 *
 * Copies a navigation menu and all its items recursively, preserving order
 * and parent-child hierarchy.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Navigation menu duplication module.
 *
 * @package WPCK
 */
final class WPCK_Module_Duplicate_Menu {

	const ACTION = 'wpck_duplicate_menu';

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

		add_filter( 'admin_action_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
		add_action( 'admin_print_scripts-nav-menus.php', array( __CLASS__, 'inject_duplicate_link' ) );
	}

	/**
	 * Inject a Duplicate button into the menu management screen.
	 *
	 * @return void
	 */
	public static function inject_duplicate_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$nav_menu_selected_id = isset( $_GET['menu'] ) ? absint( wp_unslash( $_GET['menu'] ) ) : 0;
		if ( ! $nav_menu_selected_id ) {
			return;
		}

		$nonce_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'menu'   => $nav_menu_selected_id,
				),
				admin_url( 'admin.php' )
			),
			self::nonce_action( $nav_menu_selected_id )
		);

		// Print a small inline script to add the duplicate button next to delete/save.
		?>
		<script>
		document.addEventListener('DOMContentLoaded', function() {
			const del = document.querySelector('.menu-delete');
			if (del) {
				const dup = document.createElement('a');
				dup.href = '<?php echo esc_url_raw( $nonce_url ); ?>';
				dup.className = 'submitdelete deletion';
				dup.style.marginLeft = '15px';
				dup.textContent = '<?php echo esc_js( __( 'Duplicate Menu', 'wp-corekit' ) ); ?>';
				del.parentNode.insertBefore(dup, del.nextSibling);
			}
		});
		</script>
		<?php
	}

	/**
	 * Handle the duplicate menu request.
	 *
	 * @return void
	 */
	public static function handle() {
		$menu_id = isset( $_GET['menu'] ) ? absint( wp_unslash( $_GET['menu'] ) ) : 0;
		check_admin_referer( self::nonce_action( $menu_id ) );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate navigation menus.', 'wp-corekit' ), 403 );
		}

		$menu = wp_get_nav_menu_object( $menu_id );
		if ( ! $menu instanceof WP_Term ) {
			wp_die( esc_html__( 'The requested menu does not exist.', 'wp-corekit' ), 404 );
		}

		$new_menu_name = $menu->name . ' ' . __( '(Copy)', 'wp-corekit' );
		$new_menu_id   = wp_create_nav_menu( $new_menu_name );

		if ( is_wp_error( $new_menu_id ) ) {
			wp_die( esc_html( $new_menu_id->get_error_message() ) );
		}

		// Copy menu items in order, maintaining hierarchy.
		$items  = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
		$id_map = array(); // Old item ID => New item ID.

		if ( ! empty( $items ) ) {
			foreach ( $items as $item ) {
				$old_id     = (int) $item->ID;
				$parent_old = (int) $item->menu_item_parent;
				$parent_new = isset( $id_map[ $parent_old ] ) ? $id_map[ $parent_old ] : 0;

				$args = array(
					'menu-item-object-id'   => $item->object_id,
					'menu-item-object'      => $item->object,
					'menu-item-parent-id'   => $parent_new,
					'menu-item-position'    => $item->menu_order,
					'menu-item-type'        => $item->type,
					'menu-item-title'       => $item->title,
					'menu-item-url'         => $item->url,
					'menu-item-description' => $item->description,
					'menu-item-attr-title'  => $item->attr_title,
					'menu-item-target'      => $item->target,
					'menu-item-classes'     => implode( ' ', $item->classes ),
					'menu-item-xfn'         => $item->xfn,
					'menu-item-status'      => $item->post_status,
				);

				$new_id = wp_update_nav_menu_item( $new_menu_id, 0, $args );
				if ( ! is_wp_error( $new_id ) ) {
					$id_map[ $old_id ] = (int) $new_id;
				}
			}
		}

		wp_safe_redirect( admin_url( 'nav-menus.php?action=edit&menu=' . (int) $new_menu_id . '&wpck_duplicated=1' ) );
		exit;
	}

	/**
	 * Shows the duplicate menu admin notice.
	 *
	 * @return void
	 */
	public static function admin_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		if ( ! isset( $_GET['wpck_duplicated'] ) ) {
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>'
			. esc_html__( 'Navigation menu duplicated successfully as a copy.', 'wp-corekit' )
			. '</p></div>';
	}

	/**
	 * Builds the duplicate nonce action.
	 *
	 * @param int $menu_id Menu ID.
	 * @return string
	 */
	private static function nonce_action( $menu_id ) {
		return self::ACTION . '_' . (int) $menu_id;
	}
}
