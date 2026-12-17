<?php
/**
 * Module: Disable XML-RPC and pingbacks/trackbacks.
 *
 * Since WordPress 3.5, the xmlrpc_enabled filter only blocks methods that need
 * a login. The endpoint itself still answers, so this module also returns 403
 * for every request to xmlrpc.php, before WordPress parses the request.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * XML-RPC disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_XMLRPC {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'pings_open', '__return_false', 20 );
		add_filter( 'get_default_comment_status', array( __CLASS__, 'default_ping_status' ), 20, 3 );
		add_filter( 'wp_headers', array( __CLASS__, 'remove_pingback_header' ) );

		self::block_endpoint();
	}

	/**
	 * New posts get pingbacks and trackbacks closed by default.
	 *
	 * The 'pings_open' filter already stops pings on every request, but a new
	 * post would still be stored with ping_status 'open' and the editor would
	 * show pingbacks as allowed. Existing posts keep their own setting,
	 * because the stored value is used instead of this default.
	 *
	 * @param string $status       Default status, 'open' or 'closed'.
	 * @param string $post_type    Post type the default is for.
	 * @param string $comment_type Comment type, 'comment', 'pingback' or 'trackback'.
	 * @return string
	 */
	public static function default_ping_status( $status, $post_type, $comment_type ) {
		if ( 'pingback' === $comment_type || 'trackback' === $comment_type ) {
			return 'closed';
		}
		return $status;
	}

	/**
	 * Answer 403 and stop, for requests to xmlrpc.php only.
	 *
	 * @return void
	 */
	public static function block_endpoint() {
		$script = isset( $_SERVER['SCRIPT_FILENAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_FILENAME'] ) ) ) : '';
		if ( 'xmlrpc.php' !== $script ) {
			return;
		}

		status_header( 403 );
		header( 'Content-Type: text/plain; charset=UTF-8' );
		echo 'XML-RPC services are disabled on this site.';
		exit;
	}

	/**
	 * Remove the X-Pingback header that advertises the XML-RPC endpoint.
	 *
	 * @param array<string, string> $headers Response headers.
	 * @return array<string, string>
	 */
	public static function remove_pingback_header( $headers ) {
		if ( is_array( $headers ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}
}
