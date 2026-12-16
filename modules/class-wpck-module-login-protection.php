<?php
/**
 * Module: Custom login slug and login protection.
 *
 * Provides an optional custom login slug while keeping wp-login.php protected or redirected.
 * Includes a documented wp-config.php constant override for recovery if locked out.
 * Includes a failed-login lockout counted per client address and attempted account, plus a
 * shorter address-wide backoff for spraying, using WordPress transients only.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom login slug and login protection module.
 *
 * @package WPCK
 */
final class WPCK_Module_Login_Protection {

	/**
	 * Transient prefix for one client address and one account.
	 */
	const PAIR_PREFIX = 'wpck_lockout_';

	/**
	 * Transient prefix for one client address across accounts.
	 */
	const IP_PREFIX = 'wpck_lockout_ip_';

	/**
	 * Error code returned while a client is locked out.
	 */
	const ERROR_CODE = 'wpck_locked_out';

	/**
	 * Login slug used by this request.
	 *
	 * @var string
	 */
	private static $slug = 'secure-login';

	/**
	 * Module settings as read at boot.
	 *
	 * @var array<string, mixed>
	 */
	private static $settings = array();

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		self::$settings = $settings;

		// Recovery constant check: if WPCK_RECOVER_LOGIN is defined and true, bypass custom slug protection.
		if ( defined( 'WPCK_RECOVER_LOGIN' ) && WPCK_RECOVER_LOGIN ) {
			return;
		}

		self::$slug = isset( $settings['login_slug'] ) && is_scalar( $settings['login_slug'] ) ? (string) $settings['login_slug'] : 'secure-login';
		self::$slug = (string) apply_filters( 'wpck_login_slug', self::$slug );
		if ( '' === self::$slug ) {
			self::$slug = 'secure-login';
		}

		add_action( 'init', array( __CLASS__, 'intercept_login_request' ), 1 );
		add_filter( 'login_url', array( __CLASS__, 'filter_login_url' ), 10, 3 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failed_login' ), 10, 2 );
		add_action( 'wp_login', array( __CLASS__, 'clear_failed_logins' ), 10, 2 );
		// Priority 30 runs after core has checked the password (priority 20). Returning a WP_Error there replaces
		// core's answer, so a locked client is refused whatever the password was and learns nothing about the account.
		add_filter( 'authenticate', array( __CLASS__, 'check_lockout' ), 30, 3 );
	}

	/**
	 * Intercept requests to wp-login.php or custom login slug.
	 *
	 * @return void
	 */
	public static function intercept_login_request() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$custom_slug = self::$slug;

		$basename = basename( wp_parse_url( $request_uri, PHP_URL_PATH ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		// Password reset, registration, logout and admin re-auth must keep working.
		$allowed_actions = array( 'logout', 'postpass', 'rp', 'resetpass', 'lostpassword', 'retrievepassword', 'register', 'confirmaction', 'interim-login' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
		$is_interim = isset( $_GET['interim-login'] ) || 'interim-login' === $action;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only routing decision; this branch only redirects GET requests and changes no state.
		if ( 'wp-login.php' === $basename && empty( $_POST ) && ! $is_interim && ! in_array( $action, $allowed_actions, true ) ) {
			// Redirect direct requests (including ?action=login) to the custom slug.
			$redirect_url = home_url( '/' . $custom_slug );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing parameter; no state is changed.
			$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
			if ( '' !== $redirect_to ) {
				$redirect_url = add_query_arg( 'redirect_to', $redirect_to, $redirect_url );
			}

			wp_safe_redirect( $redirect_url );
			exit;
		}

		$path = rtrim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );

		if ( self::is_login_path( $path ) ) {
			// Serve wp-login.php transparently.
			$_SERVER['SCRIPT_FILENAME'] = ABSPATH . 'wp-login.php';
			$_SERVER['PHP_SELF']        = '/wp-login.php';
			require ABSPATH . 'wp-login.php';
			exit;
		}
	}

	/**
	 * Path the custom login form is served at.
	 *
	 * Built with home_url() rather than from the slug alone, so a site in a
	 * subdirectory (or a multisite subdirectory site) is served at its own path.
	 *
	 * @return string
	 */
	public static function login_path() {
		return rtrim( (string) wp_parse_url( home_url( '/' . self::$slug ), PHP_URL_PATH ), '/' );
	}

	/**
	 * Whether a request path is exactly the login path.
	 *
	 * This used to be a suffix test, so `/foo/secure-login` served the login form and
	 * any real page with that nested slug was shadowed. Only the exact path counts.
	 *
	 * @param string $path Request path, without a query string.
	 * @return bool
	 */
	public static function is_login_path( $path ) {
		$expected = self::login_path();
		if ( '' === $expected ) {
			return false;
		}

		return rtrim( (string) $path, '/' ) === $expected;
	}

	/**
	 * Filter login URL to use the custom slug.
	 *
	 * @param string $login_url   Login URL.
	 * @param string $redirect    Redirect URL.
	 * @param bool   $force_reauth Whether to force reauth.
	 * @return string
	 */
	public static function filter_login_url( $login_url, $redirect, $force_reauth ) {
		unset( $force_reauth );
		$custom_slug = self::$slug;
		$url         = home_url( '/' . $custom_slug );
		if ( ! empty( $redirect ) ) {
			$url = add_query_arg( 'redirect_to', $redirect, $url );
		}
		return $url;
	}

	/**
	 * Count a failed login for the client address and the attempted account.
	 *
	 * @param mixed         $username Username or email that was submitted.
	 * @param WP_Error|null $error    Error the attempt ended with, when core passes one.
	 * @return void
	 */
	public static function record_failed_login( $username, $error = null ) {
		if ( $error instanceof WP_Error && self::ERROR_CODE === $error->get_error_code() ) {
			// A refused attempt must not extend the lockout that refused it.
			return;
		}

		$ip = self::get_client_ip();
		self::bump( self::IP_PREFIX . md5( $ip ), self::ip_window() );

		$account = self::attempt_key( $username );
		if ( '' !== $account ) {
			self::bump( self::PAIR_PREFIX . md5( $ip . '|' . $account ), self::pair_window() );
		}
	}

	/**
	 * Forget the failed logins of a client that has just signed in.
	 *
	 * Without this the count only ever grows: four failures one day plus one the next
	 * locked the account even though every login in between succeeded.
	 *
	 * @param string       $user_login Canonical login name.
	 * @param WP_User|null $user       Signed-in user, when core passes one.
	 * @return void
	 */
	public static function clear_failed_logins( $user_login, $user = null ) {
		$ip = self::get_client_ip();
		delete_transient( self::IP_PREFIX . md5( $ip ) );

		$account = self::attempt_key( $user instanceof WP_User ? $user->user_login : $user_login );
		if ( '' !== $account ) {
			delete_transient( self::PAIR_PREFIX . md5( $ip . '|' . $account ) );
		}
	}

	/**
	 * Refuse an attempt while the address, or the address and account together, is over its limit.
	 *
	 * Runs after core has checked the password, so a locked client is refused even when the
	 * password is right, and the lock message replaces core's answer, so the reply does not say
	 * whether the account exists.
	 *
	 * @param null|WP_User|WP_Error $user     User object or error.
	 * @param string                $username Username or email.
	 * @param string                $password Password.
	 * @return null|WP_User|WP_Error
	 */
	public static function check_lockout( $user, $username, $password ) {
		unset( $password );

		if ( ! is_string( $username ) || '' === $username ) {
			return $user;
		}

		$ip      = self::get_client_ip();
		$account = self::attempt_key( $username );
		$locked  = self::is_locked( self::IP_PREFIX . md5( $ip ), self::max_ip_attempts() );

		if ( ! $locked && '' !== $account ) {
			$locked = self::is_locked( self::PAIR_PREFIX . md5( $ip . '|' . $account ), self::max_attempts() );
		}

		if ( ! $locked ) {
			return $user;
		}

		return new WP_Error(
			self::ERROR_CODE,
			__( 'Too many failed login attempts. Please try again later.', 'wp-corekit' )
		);
	}

	/**
	 * Add one to a counter and restart its window.
	 *
	 * @param string $key Transient name.
	 * @param int    $ttl Seconds.
	 * @return void
	 */
	private static function bump( $key, $ttl ) {
		set_transient( $key, (int) get_transient( $key ) + 1, $ttl );
	}

	/**
	 * Whether a counter has reached its limit.
	 *
	 * @param string $key Transient name.
	 * @param int    $max Attempts allowed before the lock.
	 * @return bool
	 */
	private static function is_locked( $key, $max ) {
		return $max > 0 && (int) get_transient( $key ) >= $max;
	}

	/**
	 * Attempts allowed for one address and one account before it is locked.
	 *
	 * @return int
	 */
	private static function max_attempts() {
		return max( 1, (int) apply_filters( 'wpck_max_login_attempts', self::setting_int( 'login_lockout_attempts', 5, 1, 20 ) ) );
	}

	/**
	 * Attempts allowed for one address across all accounts before it is locked.
	 *
	 * @return int
	 */
	private static function max_ip_attempts() {
		return max( 1, (int) apply_filters( 'wpck_max_ip_login_attempts', self::setting_int( 'login_ip_lockout_attempts', 20, 5, 100 ) ) );
	}

	/**
	 * Window for one address and one account.
	 *
	 * @return int Seconds.
	 */
	private static function pair_window() {
		$minutes = self::setting_int( 'login_lockout_window', 15, 1, 240 );
		return max( MINUTE_IN_SECONDS, (int) apply_filters( 'wpck_lockout_window', $minutes * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Window for one address across all accounts.
	 *
	 * @return int Seconds.
	 */
	private static function ip_window() {
		$minutes = self::setting_int( 'login_ip_lockout_window', 5, 1, 60 );
		return max( MINUTE_IN_SECONDS, (int) apply_filters( 'wpck_ip_lockout_window', $minutes * MINUTE_IN_SECONDS ) );
	}

	/**
	 * Read one integer setting, clamped to the range the schema declares.
	 *
	 * The clamps repeat the schema's own range on purpose: a value written by an
	 * older version, an import or a direct database edit must not become a lockout
	 * of zero attempts or a window shorter than a minute.
	 *
	 * @param string $key   Setting name.
	 * @param int    $fallback Value when the setting is missing.
	 * @param int    $min   Lowest accepted value.
	 * @param int    $max   Highest accepted value.
	 * @return int
	 */
	private static function setting_int( $key, $fallback, $min, $max ) {
		$value = isset( self::$settings[ $key ] ) && is_scalar( self::$settings[ $key ] ) ? (int) self::$settings[ $key ] : $fallback;
		return max( $min, min( $max, $value ) );
	}

	/**
	 * Reduce a submitted username or email to the account it belongs to.
	 *
	 * An address that matches an account counts as that account, so submitting the
	 * email form does not open a second set of attempts on the same account.
	 *
	 * @param mixed $username Submitted username or email.
	 * @return string Empty when nothing usable was submitted.
	 */
	private static function attempt_key( $username ) {
		if ( ! is_scalar( $username ) ) {
			return '';
		}

		$name = strtolower( trim( (string) $username ) );
		if ( '' === $name ) {
			return '';
		}
		if ( strlen( $name ) > 100 ) {
			$name = substr( $name, 0, 100 );
		}

		if ( is_email( $name ) ) {
			$user = get_user_by( 'email', $name );
			if ( $user instanceof WP_User ) {
				return strtolower( $user->user_login );
			}
		}

		return $name;
	}

	/**
	 * Get client IP address securely.
	 *
	 * Only REMOTE_ADDR is trusted: a forwarded header can be set by anyone and would
	 * let an attacker choose a fresh counter for every attempt.
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		$ip = '127.0.0.1';
		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '127.0.0.1';
	}
}
