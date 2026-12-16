<?php
/**
 * Module: REST API restriction for logged-out visitors.
 *
 * Keeps the public read routes that embeds, themes and blocks use and refuses the
 * rest. The list is fixed in code: a free-text allowlist in the database would let
 * one mistaken entry open a write route to the public, so it is a filter for code
 * that needs more, not a setting.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API restriction module.
 *
 * @package WPCK
 */
final class WPCK_Module_Rest_Api {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings.
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'restrict_rest_api' ) );
	}

	/**
	 * Routes a logged-out visitor may still read.
	 *
	 * All of them are public read endpoints: oEmbed needs to answer embeds, and the
	 * rest are what core blocks, the block editor's front-end previews and themes
	 * use to read content. The root `/` is deliberately absent - it returns the
	 * route index, which is a map for the next request.
	 *
	 * @return string[]
	 */
	public static function default_routes() {
		return array(
			'/oembed/',
			'/wp/v2/posts',
			'/wp/v2/pages',
			'/wp/v2/media',
			'/wp/v2/search',
			'/wp/v2/types',
			'/wp/v2/taxonomies',
			'/wp/v2/categories',
			'/wp/v2/tags',
			'/wp/v2/block-types',
		);
	}

	/**
	 * The allowlist after the filter.
	 *
	 * `wpck_public_rest_routes` receives the default list and returns the list to
	 * use. A prefix matches itself and anything below it: `/wp/v2/posts` also covers
	 * `/wp/v2/posts/12`, and a sibling such as `/wp/v2/postsfoo` does not match.
	 *
	 * @return string[]
	 */
	public static function allowed_routes() {
		return (array) apply_filters( 'wpck_public_rest_routes', self::default_routes() );
	}

	/**
	 * Restricts REST API for unauthenticated requests.
	 *
	 * @param mixed $result Current authentication error or null.
	 * @return mixed
	 */
	public static function restrict_rest_api( $result ) {
		// Another authentication handler already decided; never overwrite its error.
		if ( ! empty( $result ) ) {
			return $result;
		}

		if ( is_user_logged_in() ) {
			return $result;
		}

		if ( self::is_allowed( self::current_route(), self::allowed_routes() ) ) {
			return $result;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'REST API access is restricted to authenticated users.', 'wp-corekit' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * The route being served, as a path starting with a slash.
	 *
	 * The query var is set for both permalink styles by the time this filter runs.
	 * The request URI is only a fallback for a server that rewrites the REST path
	 * before WordPress parses it.
	 *
	 * @return string
	 */
	private static function current_route() {
		$route = '';
		if ( isset( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			$route = (string) $GLOBALS['wp']->query_vars['rest_route'];
		}

		if ( '' === $route && isset( $_SERVER['REQUEST_URI'] ) ) {
			$request = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			$prefix  = '/' . trim( (string) rest_get_url_prefix(), '/' ) . '/';
			$at      = strpos( $request, $prefix );
			if ( false !== $at ) {
				$route = (string) strtok( substr( $request, $at + strlen( $prefix ) ), '?' );
			}
		}

		return '/' . ltrim( $route, '/' );
	}

	/**
	 * Whether a route is on the allowlist.
	 *
	 * @param string   $route   Route path, with a leading slash.
	 * @param string[] $allowed Allowed prefixes.
	 * @return bool
	 */
	private static function is_allowed( $route, array $allowed ) {
		foreach ( $allowed as $pattern ) {
			$prefix = rtrim( '/' . ltrim( (string) $pattern, '/' ), '/' );
			if ( '' === $prefix ) {
				continue;
			}

			$length = strlen( $prefix );
			if ( 0 === strpos( $route, $prefix ) && ( strlen( $route ) === $length || '/' === $route[ $length ] ) ) {
				return true;
			}
		}

		return false;
	}
}
