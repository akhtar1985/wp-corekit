<?php
/**
 * Settings storage: one option row, whitelisted keys, strict casting.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings storage, defaults and sanitization.
 *
 * @package WPCK
 */
final class WPCK_Settings {

	const OPTION = 'wpck_settings';

	/**
	 * Slugs WordPress already uses, which a custom login slug may not take.
	 *
	 * Shared with the settings screen so the inline check and the sanitizer
	 * cannot disagree.
	 *
	 * @var array<int, string>
	 */
	public const RESERVED_SLUGS = array( 'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-json', 'xmlrpc', 'feed', 'comments', 'search', 'trackback', 'author', 'login', 'admin', 'dashboard', 'wp-signup', 'wp-activate' );

	/**
	 * Cached settings values.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $values = null;

	/**
	 * Cached settings schema.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $schema = null;

	/**
	 * Schema: every key that may be stored. Anything else is dropped.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function schema() {
		if ( null === self::$schema ) {
			self::$schema = array();
			foreach ( WPCK_Registry::all() as $id => $module ) {
				self::$schema[ 'enable_' . $id ] = array(
					'type'    => 'bool',
					'default' => 0,
				);
				foreach ( $module['fields'] as $key => $field ) {
					self::$schema[ $key ] = $field;
				}
			}
		}
		return self::$schema;
	}

	/**
	 * Default values for every key.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $key => $field ) {
			$out[ $key ] = self::cast( $field['default'], $field );
		}
		return $out;
	}

	/**
	 * Current settings for this request. Loaded once and cached.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		if ( null === self::$values ) {
			$raw     = get_option( self::OPTION, array() );
			$raw     = is_array( $raw ) ? $raw : array();
			$repairs = self::legacy_default_repairs( $raw );

			$out = array();
			foreach ( self::schema() as $key => $field ) {
				$value       = array_key_exists( $key, $raw ) ? $raw[ $key ] : $field['default'];
				$out[ $key ] = self::cast( $value, $field );
			}

			if ( ! empty( $repairs ) ) {
				$fixed = self::defaults();
				foreach ( $repairs as $key ) {
					$out[ $key ] = $fixed[ $key ];
				}
			}

			// The snippet bodies are stored apart from this option. They are read here
			// only when something will use them: an admin screen renders them, and the
			// front end needs them only while the snippets module is on.
			if ( class_exists( 'WPCK_Snippets' ) && ( is_admin() || ! empty( $out['enable_snippets'] ) ) ) {
				foreach ( WPCK_Snippets::keys() as $key ) {
					$out[ $key ] = WPCK_Snippets::get( $key );
				}
			}

			self::$values = $out;
		}
		return self::$values;
	}

	/**
	 * Drops the request cache, so the next get() reads the option again.
	 *
	 * @return void
	 */
	public static function flush() {
		self::$values = null;
	}

	/**
	 * Sanitise the array posted from the settings screen.
	 * Registered as the sanitize_callback for the option.
	 *
	 * @param mixed $input Raw input from options.php.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::get();
		}

		$input = is_array( $input ) ? $input : array();
		$clean = array();

		foreach ( self::schema() as $key => $field ) {
			if ( 'bool' === $field['type'] ) {
				// Unchecked checkboxes are not sent, so a missing key means 0.
				$clean[ $key ] = isset( $input[ $key ] ) ? self::cast( $input[ $key ], $field ) : 0;
			} else {
				$clean[ $key ] = isset( $input[ $key ] ) ? self::cast( $input[ $key ], $field ) : self::cast( $field['default'], $field );
			}
		}

		self::$values = null;
		return $clean;
	}

	/**
	 * Persist the narrow legacy-default repair once on an admin request.
	 *
	 * Only the exact four-key signature written by the old defaults() is
	 * changed. The other settings and unknown keys are left untouched.
	 *
	 * @return void
	 */
	public static function maybe_repair_legacy_defaults() {
		$raw = get_option( self::OPTION, array() );
		if ( ! is_array( $raw ) ) {
			return;
		}

		$repairs = self::legacy_default_repairs( $raw );
		if ( empty( $repairs ) ) {
			return;
		}

		$fixed = self::defaults();
		foreach ( $repairs as $key ) {
			$raw[ $key ] = $fixed[ $key ];
		}

		update_option( self::OPTION, $raw );
		self::$values = null;
	}

	/**
	 * Lists the keys that still contain the old corrupted default values.
	 *
	 * A zero login slug or zero snippets location is always invalid, so both
	 * are repaired independently. The two snippet bodies are repaired only
	 * alongside a zero login slug, because a literal 0 is otherwise a valid
	 * stylesheet or script body.
	 *
	 * @param array<string, mixed> $raw Stored option.
	 * @return array<int, string>
	 */
	private static function legacy_default_repairs( array $raw ) {
		$login_zero = array_key_exists( 'login_slug', $raw ) && '0' === (string) $raw['login_slug'];
		$repairs    = array();

		if ( $login_zero ) {
			$repairs[] = 'login_slug';
		}
		if ( array_key_exists( 'snippets_location', $raw ) && '0' === (string) $raw['snippets_location'] ) {
			$repairs[] = 'snippets_location';
		}
		if ( $login_zero ) {
			foreach ( array( 'snippets_css', 'snippets_js' ) as $key ) {
				if ( array_key_exists( $key, $raw ) && '0' === (string) $raw[ $key ] ) {
					$repairs[] = $key;
				}
			}
		}

		return $repairs;
	}

	/**
	 * The declared default of one key, cast the way get() casts it.
	 *
	 * Used by the activity log to tell a schema addition apart from a change the
	 * user made. Returns null when the key is unknown.
	 *
	 * @param array<string, mixed> $field Schema entry.
	 * @return mixed
	 */
	public static function cast_for_compare( array $field ) {
		return isset( $field['default'] ) ? self::cast( $field['default'], $field ) : null;
	}

	/**
	 * Coerce one value to the declared type and range.
	 *
	 * @param mixed                $value Raw value.
	 * @param array<string, mixed> $field Schema entry.
	 * @return mixed
	 */
	private static function cast( $value, array $field ) {
		if ( 'select' === $field['type'] ) {
			// A choice is a slug in the schema, so "body" and "BODY" are the same choice.
			$options = isset( $field['options'] ) && is_array( $field['options'] ) ? array_map( 'strval', $field['options'] ) : array();
			$chosen  = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
			return in_array( $chosen, $options, true ) ? $chosen : (string) $field['default'];
		}

		if ( 'bool' === $field['type'] ) {
			// Only a scalar '1', 1 or true counts as checked. Arrays and objects are never checked.
			return ( is_scalar( $value ) && ( '1' === (string) $value || 1 === $value || true === $value ) ) ? 1 : 0;
		}

		if ( 'textarea' === $field['type'] ) {
			$text = is_scalar( $value ) ? (string) $value : (string) $field['default'];
			if ( isset( $field['sanitize'] ) && 'css' === $field['sanitize'] ) {
				$text = wp_strip_all_tags( $text );
			}
			if ( isset( $field['sanitize'] ) && 'js' === $field['sanitize'] ) {
				$text = wp_check_invalid_utf8( $text, true );
			}
			// Kept HTML for the one field that prints it, the maintenance page.
			if ( isset( $field['sanitize'] ) && 'kses' === $field['sanitize'] ) {
				// wp_kses is loaded with the pluggable format library, not wp-load.
				if ( ! function_exists( 'wp_kses_post' ) ) {
					// kses ships with wp-includes and is not loaded by wp-load.php alone.
					if ( defined( 'WPINC' ) ) {
						require_once ABSPATH . WPINC . '/kses.php';
					}
				}
				if ( ! function_exists( 'wp_kses_post' ) ) {
					// A harness that stubs ABSPATH gets the text back as typed.
					return substr( trim( $text ), 0, 5000 );
				}
				return substr( trim( (string) wp_kses_post( $text ) ), 0, 5000 );
			}
			if ( isset( $field['sanitize'] ) && 'menu_renames' === $field['sanitize'] ) {
				return self::sanitize_menu_renames( $text );
			}
			if ( isset( $field['sanitize'] ) && 'menu_order' === $field['sanitize'] ) {
				return self::sanitize_menu_order( $text );
			}
			if ( isset( $field['sanitize'] ) && 'page_rules' === $field['sanitize'] ) {
				return class_exists( 'WPCK_Pages' ) ? WPCK_Pages::clean( $text ) : '';
			}
			return substr( $text, 0, 200000 );
		}

		if ( 'text' === $field['type'] ) {
			$text = is_scalar( $value ) ? (string) $value : (string) $field['default'];
			if ( isset( $field['sanitize'] ) && 'slug' === $field['sanitize'] ) {
				$text     = sanitize_title( $text );
				$text     = substr( $text, 0, 50 );
				$reserved = self::RESERVED_SLUGS;
				if ( '' === $text || '0' === $text || in_array( $text, $reserved, true ) ) {
					$text = (string) $field['default'];
				}
			}
			return $text;
		}

		if ( 'roles' === $field['type'] ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			// Whitelist against actual registered WordPress roles.
			$valid_roles = function_exists( 'wp_roles' ) ? array_keys( wp_roles()->get_names() ) : array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );
			$clean_roles = array();
			foreach ( $value as $role ) {
				if ( is_scalar( $role ) && in_array( (string) $role, $valid_roles, true ) ) {
					$clean_roles[] = (string) $role;
				}
			}
			return array_values( array_unique( $clean_roles ) );
		}

		if ( in_array( $field['type'], array( 'post_types', 'taxonomies' ), true ) ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			$clean_keys = array();
			foreach ( $value as $item ) {
				if ( ! is_scalar( $item ) ) {
					continue;
				}
				$item = strtolower( trim( (string) $item ) );
				if ( '' === $item || ! preg_match( '/^[a-z0-9_\-]+$/', $item ) ) {
					continue;
				}
				$clean_keys[] = $item;
			}
			return array_values( array_unique( $clean_keys ) );
		}

		if ( 'menus' === $field['type'] ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			$clean_menus = array();
			foreach ( $value as $item ) {
				if ( ! is_scalar( $item ) ) {
					continue;
				}
				$item = trim( (string) $item );
				if ( strlen( $item ) > 200 || ! preg_match( '/^[A-Za-z0-9_.\-?=&%]+(\|[A-Za-z0-9_.\-?=&%]+)?$/', $item ) ) {
					continue;
				}
				$clean_menus[] = $item;
			}
			return array_values( array_unique( $clean_menus ) );
		}

		$number = is_scalar( $value ) ? (int) $value : (int) $field['default'];
		return max( (int) $field['min'], min( (int) $field['max'], $number ) );
	}
	/**
	 * Normalises the menu rename lines.
	 *
	 * Stored as slug|label lines so the settings screen needs no new field type.
	 * Unknown or malformed lines are dropped rather than stored for later.
	 *
	 * @param string $text Raw textarea value.
	 * @return string
	 */
	private static function sanitize_menu_renames( $text ) {
		$text  = wp_check_invalid_utf8( (string) $text, true );
		$lines = preg_split( '/\r\n|\r|\n/', $text );
		$clean = array();
		if ( ! is_array( $lines ) ) {
			return '';
		}
		foreach ( array_slice( $lines, 0, 60 ) as $line ) {
			$parts = explode( '|', (string) $line, 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$slug = trim( $parts[0] );
			if ( ! preg_match( '/^[A-Za-z0-9_.\-]+$/', $slug ) ) {
				continue;
			}
			$label = trim( wp_strip_all_tags( $parts[1] ) );
			$label = substr( $label, 0, 80 );
			if ( '' === $label ) {
				continue;
			}
			$clean[ $slug ] = $label;
		}
		$out = array();
		foreach ( $clean as $slug => $label ) {
			$out[] = $slug . '|' . $label;
		}
		return implode( "\n", $out );
	}

	/**
	 * Normalises the top-level menu order lines.
	 *
	 * @param string $text Raw textarea value.
	 * @return string
	 */
	private static function sanitize_menu_order( $text ) {
		$text  = wp_check_invalid_utf8( (string) $text, true );
		$lines = preg_split( '/\r\n|\r|\n/', $text );
		$clean = array();
		if ( ! is_array( $lines ) ) {
			return '';
		}
		foreach ( array_slice( $lines, 0, 60 ) as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line || ! preg_match( '/^[A-Za-z0-9_.\-]+$/', $line ) ) {
				continue;
			}
			$clean[ $line ] = true;
		}
		return implode( "\n", array_keys( $clean ) );
	}
}
