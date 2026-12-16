<?php
/**
 * Module: Admin menu visibility per role.
 *
 * Hides, renames and reorders top-level items and hides submenu items in wp-admin
 * for chosen user roles. Capabilities are not removed; direct URLs to hidden
 * screens still check capabilities. Every change is applied to the live menu for
 * this request only, so turning the module off brings the core menu back.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu visibility module.
 *
 * @package WPCK
 */
final class WPCK_Module_Admin_Menu {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		$roles = isset( $settings['admin_menu_roles'] ) && is_array( $settings['admin_menu_roles'] )
			? array_map( 'strval', $settings['admin_menu_roles'] )
			: array();

		if ( empty( $roles ) ) {
			return;
		}

		// The administrator exclusion is decided when the menu is built, not here: a site
		// that opts in with wpck_restrict_admin_menu_for_admins may register that filter
		// after this module boots, and this request must still honour it.

		self::$roles = $roles;
		add_action( 'admin_menu', array( __CLASS__, 'remove_menu_items' ), 999 );
	}

	/**
	 * Remove restricted menu items for the chosen roles.
	 *
	 * @return void
	 */
	public static function remove_menu_items() {
		if ( ! self::in_chosen_role() ) {
			return;
		}

		$settings = WPCK_Settings::get();
		$items    = isset( $settings['admin_menu_items'] ) && is_array( $settings['admin_menu_items'] )
			? array_map( 'strval', $settings['admin_menu_items'] )
			: array();
		$items    = apply_filters( 'wpck_hidden_admin_menus', $items );

		if ( ! is_array( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			$item = trim( (string) $item );
			if ( '' === $item ) {
				continue;
			}

			$parts = explode( '|', $item, 2 );
			if ( 2 === count( $parts ) && '' !== $parts[0] && '' !== $parts[1] ) {
				remove_submenu_page( $parts[0], $parts[1] );
			} else {
				remove_menu_page( $item );
			}
		}

		self::apply_renames( self::parse_renames( isset( $settings['admin_menu_renames'] ) ? $settings['admin_menu_renames'] : '' ) );
		self::apply_order( self::parse_order( isset( $settings['admin_menu_order'] ) ? $settings['admin_menu_order'] : '' ) );
	}

	/**
	 * Parses the stored rename lines into a slug to label map.
	 *
	 * @param mixed $value Stored textarea value.
	 * @return array<string, string>
	 */
	private static function parse_renames( $value ) {
		$map = array();
		if ( ! is_scalar( $value ) ) {
			return $map;
		}
		$lines = preg_split( '/\r\n|\r|\n/', (string) $value );
		if ( ! is_array( $lines ) ) {
			return $map;
		}
		foreach ( array_slice( $lines, 0, 60 ) as $line ) {
			$parts = explode( '|', (string) $line, 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$slug  = trim( $parts[0] );
			$label = wp_strip_all_tags( trim( $parts[1] ) );
			if ( '' === $slug || '' === $label ) {
				continue;
			}
			$map[ $slug ] = $label;
		}
		return $map;
	}

	/**
	 * Parses the stored order lines into a slug list.
	 *
	 * @param mixed $value Stored textarea value.
	 * @return string[]
	 */
	private static function parse_order( $value ) {
		$order = array();
		if ( ! is_scalar( $value ) ) {
			return $order;
		}
		$lines = preg_split( '/\r\n|\r|\n/', (string) $value );
		if ( ! is_array( $lines ) ) {
			return $order;
		}
		foreach ( array_slice( $lines, 0, 60 ) as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line || in_array( $line, $order, true ) ) {
				continue;
			}
			$order[] = $line;
		}
		return $order;
	}

	/**
	 * Renames matching top-level menu items.
	 *
	 * The update/count bubble that core appends to some labels is kept, so a
	 * renamed Comments or Updates item still shows its number.
	 *
	 * @param array<string, string> $renames Slug to label.
	 * @return void
	 */
	private static function apply_renames( array $renames ) {
		$renames = apply_filters( 'wpck_admin_menu_renames', $renames );
		if ( empty( $renames ) || ! is_array( $renames ) || empty( $GLOBALS['menu'] ) || ! is_array( $GLOBALS['menu'] ) ) {
			return;
		}

		foreach ( $GLOBALS['menu'] as $index => $item ) {
			if ( ! is_array( $item ) || empty( $item[2] ) || ! isset( $renames[ $item[2] ] ) ) {
				continue;
			}
			$badge = '';
			if ( preg_match( '/(<span[^>]*class="[^"]*(?:update-plugins|awaiting-mod)[^"]*".*)$/s', (string) $item[0], $match ) ) {
				$badge = $match[1];
			}
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- changing the admin menu is what this module does.
			$GLOBALS['menu'][ $index ][0] = esc_html( wp_strip_all_tags( (string) $renames[ $item[2] ] ) ) . $badge;
		}
	}

	/**
	 * Moves listed top-level items to the front in the stored order.
	 *
	 * Unlisted items keep their relative core order after the listed ones, and
	 * separators are not moved.
	 *
	 * @param string[] $order Slugs in the wanted order.
	 * @return void
	 */
	private static function apply_order( array $order ) {
		$order = apply_filters( 'wpck_admin_menu_order', $order );
		if ( empty( $order ) || ! is_array( $order ) || empty( $GLOBALS['menu'] ) || ! is_array( $GLOBALS['menu'] ) ) {
			return;
		}

		$remaining = $GLOBALS['menu'];
		$moved     = array();
		foreach ( $order as $slug ) {
			foreach ( $remaining as $index => $item ) {
				if ( is_array( $item ) && isset( $item[2] ) && $item[2] === $slug ) {
					$moved[] = $item;
					unset( $remaining[ $index ] );
					break;
				}
			}
		}

		if ( empty( $moved ) ) {
			return;
		}
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- changing the admin menu is what this module does.
		$GLOBALS['menu'] = array_values( array_merge( $moved, $remaining ) );
	}

	/**
	 * Check whether the current user belongs to one of the chosen roles.
	 *
	 * @return bool
	 */
	private static function in_chosen_role() {
		$user = wp_get_current_user();
		if ( ! $user instanceof WP_User || 0 === $user->ID ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) && ! apply_filters( 'wpck_restrict_admin_menu_for_admins', false ) ) {
			// Never lock out administrators by default unless explicitly filtered.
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
	 * Roles excluded from menu changes.
	 *
	 * @var string[] Roles chosen in settings.
	 */
	private static $roles = array();
}
