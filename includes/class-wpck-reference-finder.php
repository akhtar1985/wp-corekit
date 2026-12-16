<?php
/**
 * Class: read-only lookups behind the "Where is this used" screen.
 *
 * Answers these questions with capped, prepared reads and no writes:
 *
 * 1. Which navigation menus use this page, post or category, and in which
 *    theme locations those menus sit.
 * 2. Which posts link to an item, mention a field name, or hold a value in an
 *    ACF field.
 *
 * Security:
 * - Every input is cast or sanitised by the caller; free-text searches use
 *   `$wpdb->esc_like()` inside a prepared statement and never become a pattern.
 * - Every read is a SELECT with a fixed row cap. Nothing here writes.
 * - Menu reads go through `wp_get_nav_menu_items()`, the call core's own menu
 *   screen uses, so what is reported is what core would build.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reference lookups.
 *
 * @package WPCK
 */
final class WPCK_Reference_Finder {

	/** Rows one lookup returns at most. */
	const LIMIT = 50;

	/** Post types a reference search reads by default. */
	const SEARCH_TYPES = array( 'post', 'page' );

	/**
	 * Every nav menu, with its items indexed by object id and by address.
	 *
	 * @param bool $refresh Read again instead of the request cache.
	 * @return array<int, array<string, mixed>> Rows: menu, menu_id, location (labels), items_by_object_id, items_by_url, item_count.
	 */
	public static function menus( $refresh = false ) {
		static $cache = null;
		if ( $refresh ) {
			$cache = null;
		}
		if ( is_array( $cache ) ) {
			return $cache;
		}
		$cache = array();

		$menus      = wp_get_nav_menus( array( 'hide_empty' => false ) );
		$menus      = is_array( $menus ) ? $menus : array();
		// `get_nav_menu_locations()` is core's reader (theme.php). The name with a
		// `wp_` prefix does not exist in WordPress 7.x and fatals the screen.
		$locations  = function_exists( 'get_nav_menu_locations' ) ? get_nav_menu_locations() : array();
		$locations  = is_array( $locations ) ? $locations : array();
		$registered = function_exists( 'get_registered_nav_menus' ) ? get_registered_nav_menus() : array();
		$registered = is_array( $registered ) ? $registered : array();

		foreach ( $menus as $menu ) {
			if ( ! $menu instanceof WP_Term ) {
				continue;
			}
			$items = wp_get_nav_menu_items( $menu->term_id );
			$items = is_array( $items ) ? $items : array();

			$by_object = array();
			$by_url    = array();
			$by_path   = array();
			foreach ( $items as $item ) {
				if ( ! $item instanceof WP_Post ) {
					continue;
				}
				$object_id = (int) $item->object_id;
				if ( $object_id > 0 ) {
					$by_object[ $object_id ][] = $item;
				}
				$url = self::normalise_url( (string) $item->url );
				if ( '' !== $url ) {
					$by_url[ $url ][] = $item;
				}
				// A stored link is usually absolute while a typed one is relative,
				// so the same item is also indexed by the path it points at.
				$path = self::path_of( (string) $item->url );
				if ( '' !== $path && '/' !== $path ) {
					$by_path[ $path ][] = $item;
				}
			}

			$in = array();
			foreach ( $locations as $slot => $menu_id ) {
				if ( (int) $menu_id === (int) $menu->term_id ) {
					$in[] = isset( $registered[ $slot ] ) ? (string) $registered[ $slot ] : (string) $slot;
				}
			}

			$cache[] = array(
				'menu'               => $menu,
				'menu_id'            => (int) $menu->term_id,
				'location'           => $in,
				'items_by_object_id' => $by_object,
				'items_by_url'       => $by_url,
				'items_by_path'      => $by_path,
				'item_count'         => count( $items ),
			);
		}

		return $cache;
	}

	/**
	 * Normalises an address for comparison.
	 *
	 * Lowercases the host, drops the scheme and a trailing slash, so
	 * "https://Example.com/page/" and "https://example.com/page" match. The
	 * path and the query are kept as they are. A relative address is returned
	 * with its leading slash only.
	 *
	 * @param string $url Raw address.
	 * @return string Host, path and query, or an empty string.
	 */
	public static function normalise_url( $url ) {
		$url = trim( wp_strip_all_tags( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$path  = isset( $parts['path'] ) && is_string( $parts['path'] ) ? $parts['path'] : '';
		$path  = '/' === $path ? '' : rtrim( $path, '/' );
		$query = isset( $parts['query'] ) && is_string( $parts['query'] ) && '' !== $parts['query'] ? '?' . $parts['query'] : '';
		$host  = isset( $parts['host'] ) && is_string( $parts['host'] ) ? strtolower( $parts['host'] ) : '';

		if ( '' === $host ) {
			return '' === $path ? '' : $path . $query;
		}

		return $host . $path . $query;
	}

	/**
	 * The path of an address, without host, query or trailing slash.
	 *
	 * @param string $url Raw address.
	 * @return string
	 */
	public static function path_of( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || ! isset( $parts['path'] ) || ! is_string( $parts['path'] ) ) {
			return '';
		}

		return rtrim( $parts['path'], '/' );
	}

	/**
	 * The menus that use one post, page or public custom post type item.
	 *
	 * A menu item uses an item by naming it (its object id) or by carrying its
	 * address, which is how a custom link to the same page looks. Both count.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array<string, mixed>> Rows: menu, menu_id, location, items.
	 */
	public static function menus_for_post( $post_id ) {
		$post_id = (int) $post_id;
		$post    = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post ) {
			return array();
		}

		$urls = array_filter(
			array(
				self::normalise_url( (string) get_permalink( $post ) ),
				self::normalise_url( (string) home_url( '/' ) . ltrim( (string) $post->post_name, '/' ) . '/' ),
			)
		);

		$out = array();
		foreach ( self::menus() as $row ) {
			$items = isset( $row['items_by_object_id'][ $post_id ] ) ? $row['items_by_object_id'][ $post_id ] : array();
			foreach ( $urls as $url ) {
				if ( isset( $row['items_by_url'][ $url ] ) ) {
					$items = array_merge( $items, $row['items_by_url'][ $url ] );
				}
			}
			$items = self::unique_items( $items );
			if ( empty( $items ) ) {
				continue;
			}
			$out[] = array(
				'menu'     => $row['menu'],
				'menu_id'  => $row['menu_id'],
				'location' => $row['location'],
				'items'    => $items,
			);
		}

		return $out;
	}

	/**
	 * The menus that use one address, as a custom link or a named object.
	 *
	 * @param string $url Address.
	 * @return array<int, array<string, mixed>>
	 */
	public static function menus_for_url( $url ) {
		$url = self::normalise_url( $url );
		if ( '' === $url ) {
			return array();
		}

		$out   = array();
		$path  = self::path_of( 'http://x.local' . $url );
		$slash = strpos( $url, '/' );
		if ( '' === $path && false !== $slash ) {
			$path = rtrim( substr( $url, $slash ), '/' );
		}
		foreach ( self::menus() as $row ) {
			$items = isset( $row['items_by_url'][ $url ] ) ? $row['items_by_url'][ $url ] : array();
			if ( '' !== $path && isset( $row['items_by_path'][ $path ] ) ) {
				$items = array_merge( $items, $row['items_by_path'][ $path ] );
			}
			$items = self::unique_items( $items );
			if ( empty( $items ) ) {
				continue;
			}
			$out[] = array(
				'menu'     => $row['menu'],
				'menu_id'  => $row['menu_id'],
				'location' => $row['location'],
				'items'    => $items,
			);
		}

		return $out;
	}

	/**
	 * The menus that use one category, tag or custom taxonomy term.
	 *
	 * A taxonomy menu item names the term; a custom link carries its archive
	 * address. Both count, and the address is compared by path, because a
	 * stored link may name the site with or without its scheme.
	 *
	 * @param WP_Term $term Term.
	 * @return array<int, array<string, mixed>>
	 */
	public static function menus_for_term( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return array();
		}

		$link = get_term_link( $term );
		if ( ! is_string( $link ) || '' === $link ) {
			return array();
		}
		$path = self::path_of( $link );
		if ( '' === $path ) {
			return array();
		}

		$out = array();
		foreach ( self::menus() as $row ) {
			$items = array();
			foreach ( $row['items_by_url'] as $key => $list ) {
				$first = isset( $list[0] ) ? $list[0] : null;
				$named = $first instanceof WP_Post && 'taxonomy' === $first->type && (int) $first->object_id === (int) $term->term_id;
				// The key is host + path (or a path alone), so its path is the
				// part after the first slash, without a trailing one.
				$key   = (string) $key;
				$slash = strpos( $key, '/' );
				$key_path = false === $slash ? '' : rtrim( substr( $key, $slash ), '/' );
				if ( $named || ( '' !== $key_path && $key_path === $path ) ) {
					$items = array_merge( $items, $list );
				}
			}
			$items = self::unique_items( $items );
			if ( empty( $items ) ) {
				continue;
			}
			$out[] = array(
				'menu'     => $row['menu'],
				'menu_id'  => $row['menu_id'],
				'location' => $row['location'],
				'items'    => $items,
			);
		}

		return $out;
	}

	/**
	 * Drops duplicate item rows, keeping the first.
	 *
	 * @param array<int, WP_Post> $items Menu items.
	 * @return array<int, WP_Post>
	 */
	private static function unique_items( array $items ) {
		$seen = array();
		$out  = array();
		foreach ( $items as $item ) {
			if ( ! $item instanceof WP_Post || isset( $seen[ (int) $item->ID ] ) ) {
				continue;
			}
			$seen[ (int) $item->ID ] = true;
			$out[]                   = $item;
		}

		return $out;
	}

	/**
	 * Whether a string is a single word a column, meta key or field name can be.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_name( $text ) {
		return (bool) preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', (string) $text );
	}

	/**
	 * Whether a string is a safe post meta key.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function is_meta_key( $key ) {
		return (bool) preg_match( '/^[A-Za-z0-9_\-]{1,191}$/', (string) $key );
	}

	/**
	 * Whether a search string is an address, so a content hit is a link.
	 *
	 * @param string $pattern Search string.
	 * @return bool
	 */
	public static function looks_like_url( $pattern ) {
		return (bool) preg_match( '#^(https?://|/)[^\s]*[^\s/]#i', (string) $pattern );
	}

	/**
	 * Whether ACF is active, detected by its own functions. Never required.
	 *
	 * @return bool
	 */
	public static function acf_active() {
		return function_exists( 'acf_get_field' ) && function_exists( 'get_field' );
	}

	/**
	 * The post types a reference search reads.
	 *
	 * The core two plus every public, admin-visible custom post type, which is
	 * what `ROADMAP.md` approved for this module. `attachment`, `nav_menu_item`
	 * and the editor's internal types are not `public`, so they stay out.
	 *
	 * @return string[]
	 */
	public static function search_types() {
		// The core two, plus every non-builtin type that is public and has an
		// admin screen. Asking for non-builtin types keeps attachment,
		// nav_menu_item, revision and the editor's internal types out.
		$extra   = array_values( get_post_types( array( 'public' => true, 'show_ui' => true, '_builtin' => false ), 'names' ) );
		$default = array_merge( self::SEARCH_TYPES, $extra );

		/**
		 * Filters the post types whose content and fields a reference search reads.
		 *
		 * @param string[] $types Post type slugs.
		 */
		$types = apply_filters( 'wpck_reference_finder_types', array_values( array_unique( $default ) ) );
		$out   = array();
		foreach ( (array) $types as $type ) {
			$type = sanitize_key( (string) $type );
			if ( '' !== $type && post_type_exists( $type ) ) {
				$out[] = $type;
			}
		}

		return array_values( array_unique( $out ) );
	}

	/**
	 * The post types a SQL read may list, as prepared placeholders.
	 *
	 * @return array{0: string, 1: string[]} Placeholder list and its types.
	 */
	private static function type_placeholders() {
		$types = self::search_types();

		return array( implode( ',', array_fill( 0, count( $types ), '%s' ) ), $types );
	}

	/**
	 * Posts whose content holds a text, or whose fields hold it in a value or a key.
	 *
	 * One prepared read over the content and the post meta table with a fixed
	 * row cap. The search text is escaped with `esc_like()`, so a typed `%` or
	 * `_` matches itself and never widens the pattern.
	 *
	 * @param string $pattern Text to look for.
	 * @param bool   $owned   Only posts the current user may edit.
	 * @return array<int, array<string, mixed>> Rows: post, reasons (link, content, field).
	 */
	public static function posts( $pattern, $owned = false ) {
		global $wpdb;

		$pattern = trim( wp_strip_all_tags( (string) $pattern ) );
		if ( '' === $pattern || strlen( $pattern ) > 300 ) {
			return array();
		}

		list( $place, $types ) = self::type_placeholders();
		if ( '' === $place ) {
			return array();
		}

		$like = '%' . $wpdb->esc_like( $pattern ) . '%';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Read-only; type list and row cap are fixed, values are prepared.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID AS id, p.post_type AS post_type,
					( p.post_content LIKE %s ) AS in_content,
					( EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND ( m.meta_value LIKE %s OR m.meta_key LIKE %s ) ) ) AS in_meta
				FROM {$wpdb->posts} p
				WHERE p.post_type IN ( {$place} )
				AND p.post_status NOT IN ( 'auto-draft', 'trash', 'revision', 'inherit' )
				AND ( p.post_content LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND ( m.meta_value LIKE %s OR m.meta_key LIKE %s ) ) )
				ORDER BY p.post_modified DESC
				LIMIT " . (int) self::LIMIT,
				array_merge( array( $like, $like, $like ), $types, array( $like, $like, $like ) )
			)
		);
		// phpcs:enable

		$out = array();
		foreach ( (array) $rows as $row ) {
			$post = get_post( (int) $row->id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			if ( $owned && ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}

			$reasons = array();
			if ( ! empty( $row->in_content ) ) {
				$reasons[] = self::looks_like_url( $pattern ) ? 'link' : 'content';
			}
			if ( ! empty( $row->in_meta ) ) {
				$reasons[] = 'field';
			}
			$out[] = array(
				'post'    => $post,
				'reasons' => $reasons,
			);
		}

		return $out;
	}

	/**
	 * How many posts hold a value in one ACF field, and which posts hold one value.
	 *
	 * Only when ACF is active. The field is read from ACF's own definitions;
	 * its value lives in post meta under the field name, and for a field whose
	 * key differs from its name, under the key as well.
	 *
	 * @param string $field_name ACF field name.
	 * @param string $value      Optional exact value to list.
	 * @return array{available: bool, field: array<string, mixed>|null, count: int, types: array<string, int>, rows: WP_Post[]}
	 */
	public static function field_usage( $field_name, $value = '' ) {
		global $wpdb;

		$out = array(
			'available' => self::acf_active(),
			'field'     => null,
			'count'     => 0,
			'types'     => array(),
			'rows'      => array(),
		);

		$field_name = str_replace( '-', '_', trim( (string) $field_name ) );
		if ( ! $out['available'] || ! self::is_name( $field_name ) ) {
			return $out;
		}

		$field = acf_get_field( $field_name ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- ACF's own function, called only when the filter above found ACF active.
		$out['field'] = is_array( $field ) ? array(
			'name'  => isset( $field['name'] ) ? (string) $field['name'] : $field_name,
			'label' => isset( $field['label'] ) ? (string) $field['label'] : $field_name,
			'type'  => isset( $field['type'] ) ? (string) $field['type'] : '',
			'key'   => isset( $field['key'] ) ? (string) $field['key'] : '',
		) : null;

		list( $place, $types ) = self::type_placeholders();
		if ( '' === $place ) {
			return $out;
		}

		$keys = array( $field_name );
		if ( is_array( $field ) && isset( $field['key'] ) && self::is_meta_key( (string) $field['key'] ) && (string) $field['key'] !== $field_name ) {
			$keys[] = (string) $field['key'];
		}
		$key_place = implode( ',', array_fill( 0, count( $keys ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Read-only; type and key lists and the row cap are fixed, values are prepared.
		$out['count'] = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT( DISTINCT p.ID )
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
				WHERE p.post_type IN ( {$place} )
				AND p.post_status NOT IN ( 'auto-draft', 'trash', 'revision', 'inherit' )
				AND m.meta_key IN ( {$key_place} )
				AND m.meta_value <> %s",
				array_merge( $types, $keys, array( '' ) )
			)
		);

		$by_type = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.post_type AS post_type, COUNT( DISTINCT p.ID ) AS total
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
				WHERE p.post_type IN ( {$place} )
				AND p.post_status NOT IN ( 'auto-draft', 'trash', 'revision', 'inherit' )
				AND m.meta_key IN ( {$key_place} )
				AND m.meta_value <> %s
				GROUP BY p.post_type",
				array_merge( $types, $keys, array( '' ) )
			)
		);
		foreach ( (array) $by_type as $row ) {
			$out['types'][ (string) $row->post_type ] = (int) $row->total;
		}

		$value = trim( (string) $value );
		if ( '' === $value ) {
			return $out;
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT p.ID AS id
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID
				WHERE p.post_type IN ( {$place} )
				AND p.post_status NOT IN ( 'auto-draft', 'trash', 'revision', 'inherit' )
				AND m.meta_key IN ( {$key_place} )
				AND m.meta_value = %s
				ORDER BY p.post_modified DESC
				LIMIT " . (int) self::LIMIT,
				array_merge( $types, $keys, array( $value ) )
			)
		);
		// phpcs:enable

		foreach ( (array) $rows as $row ) {
			$post = get_post( (int) $row->id );
			if ( $post instanceof WP_Post ) {
				$out['rows'][] = $post;
			}
		}

		return $out;
	}
}
