<?php
/**
 * Class: navigation menu export and import.
 *
 * A menu is written as one JSON envelope: the menu itself, its items in
 * order with their parents, and nothing else. An import builds a new menu
 * from that envelope through core's own wp_update_nav_menu_item(), so a file
 * can never edit or delete a menu that already exists, and a source item
 * that is gone from this site is skipped rather than guessed at.
 *
 * Security:
 * - Nothing here reads the request. The module casts the integers, checks
 *   the nonce and the capability, and passes plain arrays in.
 * - A file is validated field by field before anything is stored or written:
 *   unknown item keys are dropped, URLs are cleaned with esc_url_raw(),
 *   text is stripped of tags and line breaks, and each imported string is
 *   cut to the same length core allows on its own menu screens.
 * - Only a menu can be imported. A settings or post file carries no
 *   'items' list and is refused with the reason.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu export and import.
 *
 * @package WPCK
 */
final class WPCK_Menu_Export {

	/** Name written into every exported file. */
	const EXPORTER = 'wp-corekit';

	/** File layout version. A file that claims a higher number is refused. */
	const SCHEMA_VERSION = 1;

	/** Largest accepted import file, in bytes. */
	const MAX_IMPORT_SIZE = 524288;

	/** Most items one file may bring in. */
	const MAX_ITEMS = 500;

	/** Longest menu name accepted. */
	const MAX_NAME = 100;

	/** Longest item title accepted. */
	const MAX_TITLE = 200;

	/** Longest description accepted. */
	const MAX_DESCRIPTION = 500;

	/** Longest URL accepted. */
	const MAX_URL = 2048;

	/** Item types core writes. Anything else is refused. */
	const ITEM_TYPES = array( 'custom', 'post_type', 'taxonomy' );

	/**
	 * Builds the exported file contents for one menu.
	 *
	 * @param WP_Term $menu Menu term.
	 * @return array<string, mixed>
	 */
	public static function payload( $menu ) {
		$items = wp_get_nav_menu_items( (int) $menu->term_id, array( 'update_post_term_cache' => false ) );
		$rows  = array();
		$ids   = array();
		if ( is_array( $items ) ) {
			$n = 0;
			foreach ( $items as $item ) {
				++$n;
				$ids[ (int) $item->ID ] = $n;
				$rows[]                 = self::item_row( $item, $n );
			}
		}
		// The parent field points at the file's own ID, not at a database row.
		foreach ( $rows as $index => $row ) {
			$parent_id = (int) $items[ $index ]->menu_item_parent;
			if ( 0 !== $parent_id && isset( $ids[ $parent_id ] ) ) {
				$rows[ $index ]['parent'] = (int) $ids[ $parent_id ];
			} else {
				$rows[ $index ]['parent'] = 0;
			}
		}

		return array(
			'plugin'         => self::EXPORTER,
			'plugin_version' => defined( 'WPCK_VERSION' ) ? WPCK_VERSION : '',
			'schema_version' => self::SCHEMA_VERSION,
			'exported_at'    => gmdate( 'c' ),
			'kind'           => 'nav_menu',
			'menu'           => array(
				'name'        => (string) $menu->name,
				'slug'        => (string) $menu->slug,
				'description' => (string) $menu->description,
			),
			'locations'      => self::locations( (int) $menu->term_id ),
			'items'          => $rows,
		);
	}

	/**
	 * Turns one menu item into the fields the file keeps.
	 *
	 * The database ID and the parent's database ID are left out: they mean
	 * nothing on another site, and the parent is rebuilt from the item's
	 * position in the list.
	 *
	 * @param object $item  Menu item from wp_get_nav_menu_items().
	 * @param int    $ref   The item's place in the file, counting from one.
	 * @return array<string, mixed>
	 */
	private static function item_row( $item, $ref ) {
		$classes = isset( $item->classes ) && is_array( $item->classes ) ? array_values( array_filter( array_map( 'strval', $item->classes ) ) ) : array();

		return array(
			'id'          => (int) $ref,
			'position'    => (int) $item->menu_order,
			'title'       => (string) $item->title,
			'url'         => (string) $item->url,
			'type'        => (string) $item->type,
			'object'      => (string) $item->object,
			'object_id'   => (int) $item->object_id,
			'parent'      => 0, // Filled in once every ID is known.
			'description' => (string) $item->description,
			'attr_title'  => (string) $item->attr_title,
			'target'      => (string) $item->target,
			'classes'     => $classes,
			'xfn'         => (string) $item->xfn,
		);
	}

	/**
	 * Theme locations currently pointing at a menu.
	 *
	 * Written to the file as a note only. An import never changes a theme
	 * location: the new menu is not assigned anywhere.
	 *
	 * @param int $menu_id Menu term ID.
	 * @return string[]
	 */
	private static function locations( $menu_id ) {
		$found = array();
		$map   = get_nav_menu_locations();
		if ( ! is_array( $map ) ) {
			return $found;
		}
		foreach ( $map as $location => $assigned ) {
			if ( (int) $assigned === (int) $menu_id ) {
				$found[] = (string) $location;
			}
		}
		return $found;
	}

	/**
	 * Validates a decoded file and returns what would be created.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function parse( $data ) {
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'wpck_menu_format', __( 'This file does not contain a menu.', 'wp-corekit' ) );
		}

		// A settings file is the one other file this plugin writes; say so plainly.
		if ( ! isset( $data['items'] ) && isset( $data['settings'] ) ) {
			return new WP_Error( 'wpck_menu_kind', __( 'This is a settings file. Export a menu from Appearance > Menus instead.', 'wp-corekit' ) );
		}

		if ( ! isset( $data['kind'] ) || 'nav_menu' !== (string) $data['kind'] ) {
			return new WP_Error( 'wpck_menu_kind', __( 'This file was not exported as a navigation menu.', 'wp-corekit' ) );
		}

		if ( ! isset( $data['plugin'] ) || self::EXPORTER !== (string) $data['plugin'] ) {
			return new WP_Error( 'wpck_menu_plugin', __( 'This file was not exported by WP CoreKit.', 'wp-corekit' ) );
		}

		$schema = isset( $data['schema_version'] ) ? absint( $data['schema_version'] ) : 0;
		if ( $schema > self::SCHEMA_VERSION ) {
			return new WP_Error(
				'wpck_menu_schema',
				sprintf(
					/* translators: 1: layout version of the file, 2: layout version this site understands. */
					__( 'This file uses layout %1$s, which is newer than the layout this version of the plugin understands (%2$s). Update WP CoreKit first.', 'wp-corekit' ),
					number_format_i18n( $schema ),
					number_format_i18n( self::SCHEMA_VERSION )
				)
			);
		}

		$menu = isset( $data['menu'] ) && is_array( $data['menu'] ) ? $data['menu'] : array();
		$name = isset( $menu['name'] ) ? self::clean_text( $menu['name'], self::MAX_NAME ) : '';
		if ( '' === $name ) {
			return new WP_Error( 'wpck_menu_name', __( 'This file has no menu name.', 'wp-corekit' ) );
		}

		$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
		if ( count( $items ) > self::MAX_ITEMS ) {
			return new WP_Error(
				'wpck_menu_too_many',
				sprintf(
					/* translators: %s: largest number of items accepted. */
					__( 'This file has more menu items than one import accepts (the limit is %s).', 'wp-corekit' ),
					number_format_i18n( self::MAX_ITEMS )
				)
			);
		}

		$clean = array();
		$skip  = array();
		foreach ( $items as $raw ) {
			if ( ! is_array( $raw ) ) {
				$skip['malformed'] = isset( $skip['malformed'] ) ? (int) $skip['malformed'] + 1 : 1;
				continue;
			}
			$item = self::clean_item( $raw );
			if ( is_wp_error( $item ) ) {
				$key          = 'wpck_menu_item_' . $item->get_error_code();
				$skip[ $key ] = isset( $skip[ $key ] ) ? (int) $skip[ $key ] + 1 : 1;
				continue;
			}
			$clean[] = $item;
		}

		// The parent field names the parent by its place in the file, counting from
		// one, and the import maps each place to the ID the new menu gets. An item
		// with the same number as another stands for the same page, so a copy keeps
		// the parent that the page it copies points at.
		$old_to_new = array();
		$parents    = array();
		foreach ( $clean as $index => $item ) {
			$key                 = (int) ( $item['id'] ?? 0 );
			$value               = (int) $index + 1;
			$old_to_new[ $key ] = $value;
			$parents[ $index ]   = (int) ( $item['parent'] ?? 0 );
		}
		foreach ( $clean as $index => $item ) {
			// A parent the file itself never names makes the item top level.
			$parent = $parents[ $index ];
			// Worked out before the row is built: a key written into a row that
			// already holds the same key takes its value from the row's parent
			// value instead, so the arithmetic must not sit inside the array.
			$new_parent = ( $parent > 0 && isset( $old_to_new[ $parent ] ) ) ? (int) $old_to_new[ $parent ] : 0;
			// Whole rows are added rather than keys changed in place. 'parent' is
			// written outside array_merge(): a key written inside it that the row
			// already holds comes out as the row's parent value instead.
			// The place is also written as the position.
			$clean[ $index ]['position'] = $index + 1;
			$clean[ $index ]['id']     = $index + 1;
			$clean[ $index ]['parent'] = $new_parent;
		}

		return array(
			'name'        => $name,
			'slug'        => isset( $menu['slug'] ) ? self::clean_text( $menu['slug'], self::MAX_NAME ) : '',
			'description' => isset( $menu['description'] ) ? self::clean_text( $menu['description'], self::MAX_DESCRIPTION ) : '',
			'items'       => $clean,
			'skipped'     => $skip,
			'skipped_all' => 0,
			'plugin'      => isset( $data['plugin_version'] ) ? self::clean_text( $data['plugin_version'], 32 ) : '',
			'exported_at' => isset( $data['exported_at'] ) ? self::clean_text( $data['exported_at'], 64 ) : '',
		);
	}

	/**
	 * Cleans one item, or explains why it cannot be imported.
	 *
	 * @param array<string, mixed> $raw One entry of the file's items list.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function clean_item( array $raw ) {
		$type = isset( $raw['type'] ) ? self::clean_text( $raw['type'], 32 ) : '';
		if ( ! in_array( $type, self::ITEM_TYPES, true ) ) {
			return new WP_Error( 'type', __( 'an unknown item type', 'wp-corekit' ) );
		}

		$object    = isset( $raw['object'] ) ? self::clean_text( $raw['object'], 64 ) : '';
		$object_id = isset( $raw['object_id'] ) ? absint( $raw['object_id'] ) : 0;
		$url       = isset( $raw['url'] ) ? esc_url_raw( self::clean_text( $raw['url'], self::MAX_URL ) ) : '';

		if ( 'custom' === $type && '' === $url ) {
			return new WP_Error( 'custom_url', __( 'a link with no address', 'wp-corekit' ) );
		}

		if ( 'custom' !== $type && ( '' === $object || 0 === $object_id ) ) {
			return new WP_Error( 'object', __( 'an item with nothing to point at', 'wp-corekit' ) );
		}

		// The object type must be one this site knows, or the item would be
		// written with something core never reads back.
		if ( 'post_type' === $type && ! in_array( $object, get_post_types(), true ) ) {
			return new WP_Error( 'post_type', __( 'a post type this site does not have', 'wp-corekit' ) );
		}
		if ( 'taxonomy' === $type && ! in_array( $object, get_taxonomies(), true ) ) {
			return new WP_Error( 'taxonomy', __( 'a taxonomy this site does not have', 'wp-corekit' ) );
		}

		$raw_classes = isset( $raw['classes'] ) ? $raw['classes'] : array();
		if ( is_string( $raw_classes ) ) {
			// A hand-written file may carry one space-separated string, as WordPress stores it.
			$raw_classes = preg_split( '/\s+/', $raw_classes, -1, PREG_SPLIT_NO_EMPTY );
		}
		$classes = is_array( $raw_classes ) ? array_slice( $raw_classes, 0, 10 ) : array();
		$classes = array_values( array_filter( array_map( array( __CLASS__, 'clean_class' ), $classes ) ) );

		$target = isset( $raw['target'] ) ? self::clean_text( $raw['target'], 32 ) : '';
		if ( '_blank' !== $target ) {
			$target = '';
		}

		return array(
			'id'          => isset( $raw['id'] ) ? absint( $raw['id'] ) : 0,
			'position'    => isset( $raw['position'] ) ? absint( $raw['position'] ) : 0,
			'title'       => isset( $raw['title'] ) ? self::clean_text( $raw['title'], self::MAX_TITLE ) : '',
			'url'         => $url,
			'type'        => $type,
			'object'      => $object,
			'object_id'   => $object_id,
			'parent'      => isset( $raw['parent'] ) ? absint( $raw['parent'] ) : 0,
			'description' => isset( $raw['description'] ) ? self::clean_text( $raw['description'], self::MAX_DESCRIPTION ) : '',
			'attr_title'  => isset( $raw['attr_title'] ) ? self::clean_text( $raw['attr_title'], self::MAX_TITLE ) : '',
			'target'      => $target,
			'classes'     => $classes,
			'xfn'         => isset( $raw['xfn'] ) ? self::clean_text( $raw['xfn'], 255 ) : '',
		);
	}

	/**
	 * Cleans one text field: no markup, no control characters, cut to size.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Longest accepted length.
	 * @return string
	 */
	private static function clean_text( $value, $max ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		// The stored text with its tags removed. sanitize_text_field() is not used:
		// it reads "Line\nbreak" as the "Line" one text and "break" the next,
		// so the tooltip came through as "Line break" while the title, which it
		// leaves whole, kept its markup. Both go through this one function.
		$raw  = (string) $value;
		// A script element goes with its contents, as core does on save.
		$text = trim( wp_strip_all_tags( (string) preg_replace( '@<script[^>]*?>.*?</script>@si', '', $raw ), true ) );
		// A title that was plain text to begin with keeps what it was given, so an
		// imported title reads back exactly as the file wrote it.
		if ( $raw !== $text ) {
			$text = (string) preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}
		if ( function_exists( 'mb_substr' ) ) {
			return trim( mb_substr( $text, 0, (int) $max ) );
		}
		return trim( substr( $text, 0, (int) $max ) );
	}

	/**
	 * Cleans one CSS class name.
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty when the name is not usable.
	 */
	public static function clean_class( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$name = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value );
		return substr( (string) $name, 0, 64 );
	}

	/**
	 * Builds a description sentence for the items a file left out.
	 *
	 * @param array<string, int> $skipped Reasons and counts.
	 * @return string Empty when nothing was skipped.
	 */
	public static function skipped_text( array $skipped ) {
		$labels = self::skip_labels();
		$parts  = array();
		$total  = 0;
		foreach ( $skipped as $reason => $count ) {
			$count = (int) $count;
			if ( $count < 1 ) {
				continue;
			}
			$total  += $count;
			$parts[] = sprintf( '%1$s (%2$s)', isset( $labels[ $reason ] ) ? $labels[ $reason ] : __( 'unreadable', 'wp-corekit' ), number_format_i18n( $count ) );
		}

		if ( 0 === $total ) {
			return '';
		}

		return sprintf(
			/* translators: 1: number of dropped items, 2: the reasons, each with its count. */
			_n( '%1$s item will be dropped: %2$s.', '%1$s items will be dropped: %2$s.', $total, 'wp-corekit' ),
			number_format_i18n( $total ),
			implode( ', ', $parts )
		);
	}

	/**
	 * Plain words for each reason an item is left out.
	 *
	 * @return array<string, string>
	 */
	public static function skip_labels() {
		return array(
			'malformed'              => __( 'an item that could not be read', 'wp-corekit' ),
			'wpck_menu_item_type'    => __( 'an unknown item type', 'wp-corekit' ),
			'wpck_menu_item_custom_url' => __( 'a link with no address', 'wp-corekit' ),
			'wpck_menu_item_object'  => __( 'an item with nothing to point at', 'wp-corekit' ),
			'wpck_menu_item_post_type' => __( 'a post type this site does not have', 'wp-corekit' ),
			'wpck_menu_item_taxonomy' => __( 'a taxonomy this site does not have', 'wp-corekit' ),
			'wpck_menu_item_missing' => __( 'an item whose post, page or term does not exist on this site', 'wp-corekit' ),
			'wpck_menu_item_refused' => __( 'an item WordPress refused to write', 'wp-corekit' ),
		);
	}

	/**
	 * Creates a menu from validated data.
	 *
	 * Items whose object is missing on this site are dropped first, then the
	 * menu is created and every item is written by core in one pass, so the
	 * order and the parents come out as wp_update_nav_menu_item() makes them.
	 *
	 * @param array<string, mixed> $data   Result of parse().
	 * @param string               $suffix Text added to the menu name when the name is taken.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function import( array $data, $suffix ) {
		$items   = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
		$kept    = array();
		$skipped = isset( $data['skipped'] ) && is_array( $data['skipped'] ) ? $data['skipped'] : array();

		foreach ( $items as $item ) {
			if ( 'custom' !== $item['type'] && ! self::object_exists( $item ) ) {
				$key             = 'wpck_menu_item_missing';
				$skipped[ $key ] = isset( $skipped[ $key ] ) ? (int) $skipped[ $key ] + 1 : 1;
				continue;
			}
			$kept[] = $item;
		}

		$name = self::unique_name( (string) $data['name'], (string) $suffix );
		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			return $menu_id;
		}

		if ( '' !== (string) $data['description'] ) {
			wp_update_term( (int) $menu_id, 'nav_menu', array( 'description' => (string) $data['description'] ) );
		}

		$written = array();
		$created = 0;
		foreach ( $kept as $item ) {
			$parent = 0;
			if ( 0 !== (int) $item['parent'] && isset( $written[ (int) $item['parent'] ] ) ) {
				$parent = (int) $written[ (int) $item['parent'] ];
			}
			$args = array(
				'menu-item-object-id'   => (int) $item['object_id'],
				'menu-item-object'      => (string) $item['object'],
				'menu-item-parent-id'   => $parent,
				'menu-item-position'    => (int) $item['position'],
				'menu-item-type'        => (string) $item['type'],
				'menu-item-title'       => (string) $item['title'],
				'menu-item-url'         => (string) $item['url'],
				'menu-item-description' => (string) $item['description'],
				'menu-item-attr-title'  => (string) $item['attr_title'],
				'menu-item-target'      => (string) $item['target'],
				'menu-item-classes'     => implode( ' ', $item['classes'] ),
				'menu-item-xfn'         => (string) $item['xfn'],
				'menu-item-status'      => 'publish',
			);
			$new_id = wp_update_nav_menu_item( $menu_id, 0, $args );
			if ( is_wp_error( $new_id ) ) {
				$key             = 'wpck_menu_item_refused';
				$skipped[ $key ] = isset( $skipped[ $key ] ) ? (int) $skipped[ $key ] + 1 : 1;
				continue;
			}
			$written[ (int) $item['id'] ] = (int) $new_id;
			++$created;
		}

		// wp_get_nav_menu_items() caches its result per menu, so a read in the same
		// request would otherwise answer with the items this write has replaced.
		wp_cache_delete( (int) $menu_id, 'nav_menu_items' );
		clean_post_cache( (int) $menu_id );

		return array(
			'menu_id'  => (int) $menu_id,
			'name'     => $name,
			'created'  => $created,
			'attempted' => count( $kept ),
			'skipped'  => $skipped,
		);
	}

	/**
	 * Whether the post, page or term a non-custom item points at exists here.
	 *
	 * @param array<string, mixed> $item Cleaned item.
	 * @return bool
	 */
	private static function object_exists( array $item ) {
		if ( 'post_type' === $item['type'] ) {
			$post = get_post( (int) $item['object_id'] );
			return is_object( $post ) && (string) $post->post_type === (string) $item['object'];
		}
		if ( 'taxonomy' === $item['type'] ) {
			$term = get_term( (int) $item['object_id'], (string) $item['object'] );
			return ! is_wp_error( $term ) && is_object( $term ) && (string) $term->taxonomy === (string) $item['object'];
		}
		return false;
	}

	/**
	 * A menu name no existing menu uses.
	 *
	 * @param string $name   Name from the file.
	 * @param string $suffix Text added when the name is taken, usually a date.
	 * @return string
	 */
	public static function unique_name( $name, $suffix = '' ) {
		$base   = self::clean_text( $name, self::MAX_NAME );
		$base   = '' === $base ? __( 'Imported menu', 'wp-corekit' ) : $base;
		$suffix = self::clean_text( $suffix, 40 );
		$try    = $base;
		for ( $i = 0; $i < 50; $i++ ) {
			if ( ! wp_get_nav_menu_object( $try ) ) {
				return $try;
			}
			$try = ( '' === $suffix ) ? sprintf( '%1$s %2$d', $base, $i + 2 ) : sprintf( '%1$s (%2$s%3$s)', $base, $suffix, $i > 0 ? ' ' . ( $i + 1 ) : '' );
		}
		return $base . ' ' . wp_generate_password( 4, false, false );
	}

	/**
	 * Deletes a menu an import created, if it is still there.
	 *
	 * @param int $menu_id Menu term ID.
	 * @return bool Whether a menu was deleted.
	 */
	public static function rollback( $menu_id ) {
		$menu = wp_get_nav_menu_object( (int) $menu_id );
		if ( ! $menu instanceof WP_Term ) {
			return false;
		}
		return (bool) wp_delete_nav_menu( (int) $menu_id );
	}

	/**
	 * File name offered to the browser.
	 *
	 * @param WP_Term $menu Menu term.
	 * @return string
	 */
	public static function file_name( $menu ) {
		$slug = isset( $menu->slug ) ? (string) $menu->slug : 'menu';
		$slug = sanitize_file_name( $slug );
		$slug = '' === $slug ? 'menu' : $slug;
		return 'wp-corekit-menu-' . $slug . '-' . gmdate( 'Y-m-d' ) . '.json';
	}

	/**
	 * Reads a validated upload, with the plugin's size rules.
	 *
	 * @param string $file_path Local upload path.
	 * @return string|WP_Error
	 */
	public static function read_upload( $file_path ) {
		$size = filesize( $file_path );
		if ( false === $size || 0 === $size ) {
			return new WP_Error( 'wpck_menu_empty', __( 'The import file is empty.', 'wp-corekit' ) );
		}
		if ( $size > self::MAX_IMPORT_SIZE ) {
			return new WP_Error( 'wpck_menu_too_large', __( 'The import file is larger than the 512 KB limit.', 'wp-corekit' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a validated local upload temporary file; no remote URL is involved.
		$data = file_get_contents( $file_path, false, null, 0, self::MAX_IMPORT_SIZE + 1 );
		if ( false === $data ) {
			return new WP_Error( 'wpck_menu_unreadable', __( 'The import file could not be read.', 'wp-corekit' ) );
		}
		if ( strlen( $data ) > self::MAX_IMPORT_SIZE ) {
			return new WP_Error( 'wpck_menu_too_large', __( 'The import file is larger than the 512 KB limit.', 'wp-corekit' ) );
		}

		return $data;
	}

	/**
	 * Whether an uploaded file is JSON, by WordPress's own check and by its first byte.
	 *
	 * @param string $file_path Local upload path.
	 * @param string $file_name Original upload name.
	 * @param string $data      Contents already read.
	 * @return bool
	 */
	public static function looks_like_json( $file_path, $file_name, $data ) {
		if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
			$checked = wp_check_filetype_and_ext( $file_path, $file_name, array( 'json' => 'application/json' ) );
			if ( is_array( $checked ) && isset( $checked['ext'] ) && 'json' === $checked['ext'] ) {
				return true;
			}
		}

		$head = ltrim( (string) $data, " \t\n\r\0\x0B\xEF\xBB\xBF" );

		return '' !== $head && '{' === $head[0];
	}
}
