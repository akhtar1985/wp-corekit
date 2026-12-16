<?php
/**
 * Module: Disable Feeds.
 *
 * Disables RSS, Atom, and RDF feeds completely, returning a 404 or redirecting
 * feed requests, and stripping feed link tags from the front-end head.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feed disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_Disable_Feeds {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_action( 'do_feed', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_rdf', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_rss', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_rss2', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_atom', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_rss2_comments', array( __CLASS__, 'block_feeds' ), 1 );
		add_action( 'do_feed_atom_comments', array( __CLASS__, 'block_feeds' ), 1 );

		add_action( 'wp_head', array( __CLASS__, 'remove_feed_links' ), 1 );
	}

	/**
	 * Block feed requests with a 404 error.
	 *
	 * @return void
	 */
	public static function block_feeds() {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		wp_die(
			esc_html__( 'Feeds are disabled on this site.', 'wp-corekit' ),
			esc_html__( 'Feeds Disabled', 'wp-corekit' ),
			array( 'response' => 404 )
		);
	}

	/**
	 * Remove feed link rel tags from wp_head.
	 *
	 * @return void
	 */
	public static function remove_feed_links() {
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
	}
}
