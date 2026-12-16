<?php
/**
 * Module: Disable comments and pingbacks.
 *
 * Stored comments are never deleted. Only the open/closed state, the admin
 * screens and the front-end display change.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Comment and pingback disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_Disable_Comments {

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused, kept for a uniform signature).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		add_action( 'init', array( __CLASS__, 'remove_post_type_support' ), 100 );
		add_filter( 'comments_open', '__return_false', 20 );
		add_filter( 'pings_open', '__return_false', 20 );
		// Classic themes read comments through comments_template(), which applies
		// 'comments_array'. Block themes render the core/comments block, which
		// queries WP_Comment_Query directly and applies 'the_comments'. Both
		// filters are needed so comments are hidden on either kind of theme.
		add_filter( 'comments_array', array( __CLASS__, 'empty_comments' ), 20 );
		add_filter( 'the_comments', array( __CLASS__, 'empty_comments' ), 20 );

		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'hide_menu' ) );
			add_action( 'admin_init', array( __CLASS__, 'block_comment_screens' ) );
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'remove_dashboard_widget' ), 20 );
			add_action( 'admin_bar_menu', array( __CLASS__, 'remove_admin_bar_node' ), 999 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'hide_activity_comments' ) );
		}
	}

	/**
	 * Removes comment support from post types.
	 *
	 * @return void
	 */
	public static function remove_post_type_support() {
		foreach ( get_post_types( array(), 'names' ) as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
			}
			if ( post_type_supports( $post_type, 'trackbacks' ) ) {
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}

	/**
	 * Return no comments to the front end.
	 *
	 * Only the public site is affected. The admin screens still need the
	 * real comment list, so the filter is skipped when the request is an
	 * admin request.
	 *
	 * @param array<int, mixed> $comments Comments found for the post.
	 * @return array<int, mixed>
	 */
	public static function empty_comments( $comments ) {
		if ( is_admin() ) {
			return $comments;
		}
		return array();
	}

	/**
	 * Hides the Comments admin menu.
	 *
	 * @return void
	 */
	public static function hide_menu() {
		remove_menu_page( 'edit-comments.php' );
	}

	/**
	 * Send direct visits to the comment screens back to the dashboard.
	 *
	 * @return void
	 */
	public static function block_comment_screens() {
		global $pagenow;
		if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php' ), true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Removes the comments dashboard widget.
	 *
	 * @return void
	 */
	public static function remove_dashboard_widget() {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	/**
	 * Hides the comments half of the Dashboard Activity widget.
	 *
	 * The Activity widget runs its own comment query inside a widget the module
	 * does not own, so the comment list is hidden rather than removed: post
	 * activity stays, the query and every other comment reader stay untouched,
	 * and nothing here depends on the widget's inner markup staying the same
	 * beyond the block id WordPress has used since 3.8.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public static function hide_activity_comments( $hook ) {
		if ( 'index.php' !== $hook ) {
			return;
		}

		wp_register_style( 'wpck-dashboard-activity', false, array(), WPCK_VERSION );
		wp_enqueue_style( 'wpck-dashboard-activity' );
		wp_add_inline_style( 'wpck-dashboard-activity', '#dashboard_activity #latest-comments{display:none}#dashboard_right_now .main li.comment-count,#dashboard_right_now .main li.comment-mod-count{display:none}' );
	}

	/**
	 * Removes the comments admin bar node.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public static function remove_admin_bar_node( $wp_admin_bar ) {
		$wp_admin_bar->remove_node( 'comments' );
	}
}
