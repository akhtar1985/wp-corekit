<?php
/**
 * Snippet bodies: a separate option that is not autoloaded.
 *
 * The settings option holds one row with every key and is autoloaded, so a long
 * stylesheet or script made every request pay for it. The bodies now live in
 * `wpck_snippets` with autoload off; the settings option keeps the flags and the
 * location, and WPCK_Settings::get() still returns the bodies so nothing that
 * reads them had to change.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Snippet body storage.
 *
 * @package WPCK
 */
final class WPCK_Snippets {

	/**
	 * Option that holds the bodies, not autoloaded.
	 */
	const OPTION = 'wpck_snippets';

	/**
	 * Flag set once the bodies have been moved out of the settings option.
	 */
	const VERSION_OPTION = 'wpck_snippets_migrated';

	/**
	 * The settings keys that hold a body.
	 *
	 * @return string[]
	 */
	public static function keys() {
		return array( 'snippets_css', 'snippets_js' );
	}

	/**
	 * Registers the filter that keeps bodies out of the settings option.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'pre_update_option_' . WPCK_Settings::OPTION, array( __CLASS__, 'split_on_write' ), 10, 2 );
	}

	/**
	 * One stored body.
	 *
	 * @param string $key Settings key, `snippets_css` or `snippets_js`.
	 * @return string
	 */
	public static function get( $key ) {
		if ( ! in_array( $key, self::keys(), true ) ) {
			return '';
		}

		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) || ! isset( $stored[ $key ] ) || ! is_string( $stored[ $key ] ) ) {
			return '';
		}

		return $stored[ $key ];
	}

	/**
	 * Both bodies.
	 *
	 * @return array<string, string>
	 */
	public static function all() {
		$out = array();
		foreach ( self::keys() as $key ) {
			$out[ $key ] = self::get( $key );
		}
		return $out;
	}

	/**
	 * Moves bodies out of a settings write and blanks the keys.
	 *
	 * Registered on `pre_update_option_wpck_settings`, so every path that writes
	 * the settings - the settings screen, an import, the legacy repair - stores the
	 * bodies in the separate option without each caller having to know.
	 *
	 * @param mixed $value New option value.
	 * @param mixed $old   Previous option value.
	 * @return mixed
	 */
	public static function split_on_write( $value, $old ) {
		unset( $old );

		if ( ! is_array( $value ) ) {
			return $value;
		}

		$bodies = array();
		$seen   = false;

		foreach ( self::keys() as $key ) {
			if ( ! array_key_exists( $key, $value ) ) {
				continue;
			}
			$seen = true;
			$body = is_string( $value[ $key ] ) ? $value[ $key ] : '';
			if ( '' !== $body ) {
				$bodies[ $key ] = $body;
			}
			$value[ $key ] = '';
		}

		if ( $seen ) {
			self::write( $bodies );
		}

		return $value;
	}

	/**
	 * Replaces the stored bodies.
	 *
	 * @param array<string, string> $bodies Absolute set; keys that are absent are removed.
	 * @return void
	 */
	public static function restore( array $bodies ) {
		self::write( $bodies );
	}

	/**
	 * Writes the bodies, without autoload.
	 *
	 * @param array<string, string> $bodies Bodies to store.
	 * @return void
	 */
	private static function write( array $bodies ) {
		$clean = array();
		foreach ( self::keys() as $key ) {
			if ( isset( $bodies[ $key ] ) && is_string( $bodies[ $key ] ) && '' !== $bodies[ $key ] ) {
				$clean[ $key ] = $bodies[ $key ];
			}
		}

		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();
		if ( $current === $clean ) {
			return;
		}

		if ( empty( $clean ) ) {
			delete_option( self::OPTION );
			return;
		}

		update_option( self::OPTION, $clean, false );
	}

	/**
	 * Moves any bodies still in the settings option to the separate option once.
	 *
	 * @return bool True when this call did the move.
	 */
	public static function migrate() {
		if ( '1' === (string) get_option( self::VERSION_OPTION, '' ) ) {
			return false;
		}

		$raw    = get_option( WPCK_Settings::OPTION, array() );
		$raw    = is_array( $raw ) ? $raw : array();
		$bodies = array();

		foreach ( self::keys() as $key ) {
			if ( isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) && '' !== $raw[ $key ] ) {
				$bodies[ $key ] = $raw[ $key ];
			}
			if ( array_key_exists( $key, $raw ) ) {
				$raw[ $key ] = '';
			}
		}

		if ( ! empty( $bodies ) ) {
			self::write( $bodies );
		}

		// Write the blanked row directly, without the splitter, so this cannot loop.
		remove_filter( 'pre_update_option_' . WPCK_Settings::OPTION, array( __CLASS__, 'split_on_write' ), 10 );
		update_option( WPCK_Settings::OPTION, $raw );
		add_filter( 'pre_update_option_' . WPCK_Settings::OPTION, array( __CLASS__, 'split_on_write' ), 10, 2 );

		update_option( self::VERSION_OPTION, '1' );
		WPCK_Settings::flush();

		return true;
	}
}
