<?php
/**
 * Module: CSS and JS Snippets.
 *
 * Allows inserting custom CSS and JavaScript snippets stored in an option,
 * outputting them where configured. PHP snippets are strictly excluded per design D2.
 * Includes a safe mode via wp-config.php constant (WPCK_DISABLE_SNIPPETS) to turn all snippets off.
 *
 * Each body has its own placement and both share one page rule list, so a
 * snippet can load on the head, the body or the footer of the pages it names.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CSS and JavaScript snippet module.
 *
 * @package WPCK
 */
final class WPCK_Module_Snippets {

	/**
	 * Current settings for this request.
	 *
	 * @var array<string, mixed>
	 */
	private static $settings = array();

	/**
	 * The page match is decided once per request, not once per hook.
	 *
	 * @var bool|null
	 */
	private static $matched = null;

	/**
	 * Placements already printed in this request, so a body never prints twice.
	 *
	 * @var array<string, bool>
	 */
	private static $printed = array();

	/**
	 * Boots the module.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		self::reset();
		self::$settings = $settings;

		// The plugin only boots an enabled module; the guard is here as well so a
		// direct boot, as the harness does, cannot print with the module off.
		if ( empty( $settings['enable_snippets'] ) ) {
			self::unhook();
			return;
		}

		// One set of hooks for the whole request, whatever the settings say: the
		// guards run at print time, so a second boot (the harness seeds one per
		// scenario) replaces the settings instead of adding a second printer.
		self::unhook();
		add_action( 'wp_head', array( __CLASS__, 'output_css_snippet' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'output_css_snippet' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'output_js_snippet' ), 99 );
		add_action( 'wp_body_open', array( __CLASS__, 'output_js_snippet' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'output_js_snippet' ), 99 );
		add_action( 'admin_head', array( __CLASS__, 'output_css_snippet' ), 99 );
		add_action( 'admin_footer', array( __CLASS__, 'output_js_snippet' ), 99 );
	}

	/**
	 * Removes every hook this module adds, so boot() can be called again.
	 *
	 * @return void
	 */
	public static function unhook() {
		foreach ( array( 'wp_head', 'wp_body_open', 'wp_footer', 'admin_head', 'admin_footer' ) as $hook ) {
			remove_action( $hook, array( __CLASS__, 'output_css_snippet' ), 99 );
			remove_action( $hook, array( __CLASS__, 'output_js_snippet' ), 99 );
		}
	}

	/**
	 * Forgets the settings and the page match.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$settings = array();
		self::$matched  = null;
		self::$printed  = array();
	}

	/**
	 * Whether the wp-config.php constant turns every snippet off.
	 *
	 * @return bool
	 */
	public static function kill_switch() {
		return defined( 'WPCK_DISABLE_SNIPPETS' ) && WPCK_DISABLE_SNIPPETS;
	}

	/**
	 * The stored output location.
	 *
	 * @return string
	 */
	public static function location() {
		$location = isset( self::$settings['snippets_location'] ) ? (string) self::$settings['snippets_location'] : 'front';
		return in_array( $location, array( 'front', 'admin', 'both' ), true ) ? $location : 'front';
	}

	/**
	 * Where the CSS body goes: head or footer.
	 *
	 * @return string
	 */
	public static function css_placement() {
		$placement = isset( self::$settings['snippets_css_placement'] ) ? (string) self::$settings['snippets_css_placement'] : 'head';
		return in_array( $placement, array( 'head', 'footer' ), true ) ? $placement : 'head';
	}

	/**
	 * Where the JavaScript body goes: head, body or footer.
	 *
	 * @return string
	 */
	public static function js_placement() {
		$placement = isset( self::$settings['snippets_js_placement'] ) ? (string) self::$settings['snippets_js_placement'] : 'footer';
		return in_array( $placement, array( 'head', 'body', 'footer' ), true ) ? $placement : 'footer';
	}

	/**
	 * The stored page rule list.
	 *
	 * @return string
	 */
	public static function rules() {
		$stored = isset( self::$settings['snippets_pages'] ) && is_scalar( self::$settings['snippets_pages'] ) ? (string) self::$settings['snippets_pages'] : '';
		return $stored;
	}

	/**
	 * The page rule list as clean lines.
	 *
	 * @return string[]
	 */
	public static function rule_list() {
		return class_exists( 'WPCK_Pages' ) ? WPCK_Pages::parse( self::rules() ) : array();
	}

	/**
	 * The raw match, before the filter.
	 *
	 * @return bool
	 */
	private static function match_raw() {
		if ( ! class_exists( 'WPCK_Pages' ) ) {
			return true;
		}
		return WPCK_Pages::matches( self::rules() );
	}

	/**
	 * Whether this request may carry the snippets.
	 *
	 * An empty rule list matches every page, so the default is unchanged. The
	 * answer is filterable either way through `wpck_snippets_matches`.
	 *
	 * @return bool
	 */
	public static function matches() {
		if ( null === self::$matched ) {
			self::$matched = self::match_raw();
		}
		$match = apply_filters( 'wpck_snippets_matches', self::$matched, self::rule_list() );
		return (bool) $match;
	}

	/**
	 * Whether a body may print at this moment.
	 *
	 * @param string $kind  `css` or `js`.
	 * @param string $place `head`, `body` or `footer`.
	 * @return bool
	 */
	private static function should_print( $kind, $place ) {
		if ( self::kill_switch() ) {
			return false;
		}
		if ( isset( self::$printed[ $kind . ':' . $place ] ) ) {
			return false;
		}
		$location = self::location();
		$where    = is_admin() ? array( 'admin', 'both' ) : array( 'front', 'both' );
		if ( ! in_array( $location, $where, true ) ) {
			return false;
		}
		// An admin place answers for itself and is never narrowed by the page
		// list: the list describes front-end pages only.
		if ( 0 === strpos( $place, 'admin-' ) ) {
			return true;
		}
		if ( ! self::matches() ) {
			return false;
		}
		if ( 'css' === $kind ) {
			return self::css_placement() === $place;
		}
		return self::js_placement() === $place;
	}

	/**
	 * The place a hook stands for, or '' for a hook that is not one of ours.
	 *
	 * @param string $hook Hook name.
	 * @return string
	 */
	private static function place_for( $hook ) {
		if ( 'wp_head' === $hook ) {
			return 'head';
		}
		if ( 'wp_body_open' === $hook ) {
			return 'body';
		}
		if ( 'wp_footer' === $hook ) {
			return 'footer';
		}
		// An admin screen has no placement to choose from: the CSS body goes in
		// the admin head and the JS body in the admin footer.
		if ( 'admin_head' === $hook ) {
			return 'admin-head';
		}
		if ( 'admin_footer' === $hook ) {
			return 'admin-footer';
		}
		return '';
	}


	/**
	 * Output the custom CSS body where its placement says.
	 *
	 * @return void
	 */
	public static function output_css_snippet() {
		self::print_body( 'css', self::place_for( (string) current_filter() ) );
	}

	/**
	 * Output the custom JavaScript body where its placement says.
	 *
	 * @return void
	 */
	public static function output_js_snippet() {
		self::print_body( 'js', self::place_for( (string) current_filter() ) );
	}

	/**
	 * Prints one body at one place, if every guard allows it.
	 *
	 * @param string $kind  `css` or `js`.
	 * @param string $place `head`, `body`, `footer`, or '' for a hook that is not ours.
	 * @return void
	 */
	private static function print_body( $kind, $place ) {
		if ( '' === $place || ! self::should_print( $kind, $place ) ) {
			return;
		}

		// Recorded before the body is read, so a printer that runs twice in one
		// request prints once; should_print() refuses the second run.
		self::$printed[ $kind . ':' . $place ] = true;

		if ( 'css' === $kind ) {
			$css = self::get_css();
			if ( '' === $css ) {
				return;
			}
			echo '<style id="wpck-custom-css">' . wp_strip_all_tags( $css ) . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS is stripped of every tag and cannot be HTML-escaped without breaking the styles.
			return;
		}

		$js = self::get_js();
		if ( '' === $js ) {
			return;
		}

		if ( function_exists( 'wp_get_inline_script_tag' ) ) {
			// Echoed rather than printed, so it lands in the buffer the caller is filling.
			echo wp_get_inline_script_tag( $js, array( 'id' => 'wpck-custom-js' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The core builder escapes attributes and keeps the script body intact.
			return;
		}

		// Escape any literal </script> in the body so it cannot break out of the
		// script tag and inject HTML. The primary path above uses wp_get_inline_script_tag()
		// (WP 6.2+) which handles this in core; this fallback hardens the dead-code path.
		$js_safe = str_replace( '</script>', '<\\/script>', wp_check_invalid_utf8( $js, true ) );
		echo '<script id="wpck-custom-js">' . $js_safe . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Script body with </script> escaped above; cannot be HTML-escaped without breaking JS.
	}

	/**
	 * Where the bodies are kept right now.
	 *
	 * The bodies are stored apart from the settings row, so a second boot in the
	 * same request would otherwise print the row it booted with rather than the
	 * row as it stands. The settings row is the fallback for a site where the
	 * separate row has not been written yet.
	 *
	 * @return array<string, mixed>
	 */
	private static function body_row() {
		if ( class_exists( 'WPCK_Snippets' ) ) {
			return WPCK_Snippets::all();
		}
		return is_array( self::$settings ) ? self::$settings : array();
	}

	/**
	 * Stored CSS plus the legacy filter.
	 *
	 * @return string
	 */
	private static function get_css() {
		$row    = self::body_row();
		$stored = isset( $row['snippets_css'] ) && is_scalar( $row['snippets_css'] ) ? (string) $row['snippets_css'] : '';
		$css    = apply_filters( 'wpck_custom_css_snippet', $stored );
		return is_string( $css ) ? trim( $css ) : '';
	}

	/**
	 * Stored JavaScript plus the legacy filter.
	 *
	 * @return string
	 */
	private static function get_js() {
		$row    = self::body_row();
		$stored = isset( $row['snippets_js'] ) && is_scalar( $row['snippets_js'] ) ? (string) $row['snippets_js'] : '';
		$js     = apply_filters( 'wpck_custom_js_snippet', $stored );
		return is_string( $js ) ? trim( $js ) : '';
	}
}
