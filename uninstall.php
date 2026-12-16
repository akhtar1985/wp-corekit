<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Removes only data the plugin wrote: its options, its drag-order term meta, its
 * lockout transients and every user's saved list views. Posts, terms, comments and
 * users are never touched, and neither is any other user meta.
 *
 * @package WPCK
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
        exit;
}

require_once plugin_dir_path( __FILE__ ) . 'modules/class-wpck-module-audit-log.php';

/**
 * Delete the drag-order term meta of the current site.
 *
 * It is ordering data the plugin wrote for taxonomy terms, not user content, so it
 * goes with the plugin. Terms themselves are never touched.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_term_meta() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->termmeta} WHERE meta_key = %s",
                        'wpck_order'
                )
        );
}

/**
 * Delete the login lockout transients of the current site.
 *
 * They are ordinary option rows that expire, so a site with no traffic keeps them
 * forever. With a persistent object cache they live in the cache and expire on their own.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_lockouts() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                        $wpdb->esc_like( '_transient_wpck_lockout_' ) . '%',
                        $wpdb->esc_like( '_transient_timeout_wpck_lockout_' ) . '%'
                )
        );
}

/**
 * Delete every user's saved list views of the current site.
 *
 * `wpck_views` holds screen settings the plugin wrote for each user, not user
 * content, so it goes with the plugin. It is removed by exact key only.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_list_views() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s",
                        'wpck_views'
                )
        );
}

/**
 * Delete the per-post role-restriction meta of the current site.
 *
 * `_wpck_restrict_roles` and `_wpck_restrict_mode` are the access rules the
 * content_restrict module wrote onto individual posts and pages. They are
 * plugin-owned configuration, not content, so they go with the plugin. The
 * posts themselves are never touched.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_restrict_meta() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s OR meta_key = %s",
                        '_wpck_restrict_roles',
                        '_wpck_restrict_mode'
                )
        );
}

/**
 * Delete the term-fields meta and the content-transfer marker.
 *
 * `wpck_term_image`, `wpck_term_colour` and `wpck_term_icon` are the
 * image/colour/icon values the term-fields module wrote onto terms.
 * `_wpck_content_import` is the marker the content-transfer module writes
 * onto a draft it created from an import, so undo can find it. Both are
 * plugin-owned data, not content, so they go with the plugin.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_plugin_meta() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->termmeta} WHERE meta_key = %s OR meta_key = %s OR meta_key = %s",
                        'wpck_term_image',
                        'wpck_term_colour',
                        'wpck_term_icon'
                )
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s",
                        '_wpck_content_import'
                )
        );
}

/**
 * Delete the import/transfer/menu transient families.
 *
 * The settings export/import, the menu transfer and the content transfer
 * modules each store a per-user preview and undo transient in the options
 * table. They have TTLs (1h / 6h) so they expire on a busy site, but a
 * no-traffic site keeps them; this removes every plugin-owned transient
 * row on uninstall.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @return void
 */
function wpck_uninstall_delete_import_transients() {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
        $wpdb->query(
                $wpdb->prepare(
                        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                        $wpdb->esc_like( '_transient_wpck_import_' ) . '%',
                        $wpdb->esc_like( '_transient_timeout_wpck_import_' ) . '%',
                        $wpdb->esc_like( '_transient_wpck_menu_' ) . '%',
                        $wpdb->esc_like( '_transient_timeout_wpck_menu_' ) . '%',
                        $wpdb->esc_like( '_transient_wpck_content_' ) . '%',
                        $wpdb->esc_like( '_transient_timeout_wpck_content_' ) . '%'
                )
        );
}

if ( is_multisite() ) {
        $wpck_site_ids = get_sites(
                array(
                        'fields' => 'ids',
                        'number' => 0,
                )
        );
        foreach ( $wpck_site_ids as $wpck_site_id ) {
                switch_to_blog( (int) $wpck_site_id );
                delete_option( 'wpck_settings' );
                delete_option( 'wpck_snippets' );
                delete_option( 'wpck_snippets_migrated' );
                WPCK_Module_Audit_Log::drop_table();
                wpck_uninstall_delete_term_meta();
                wpck_uninstall_delete_lockouts();
                wpck_uninstall_delete_list_views();
                wpck_uninstall_delete_restrict_meta();
                wpck_uninstall_delete_plugin_meta();
                wpck_uninstall_delete_import_transients();
                restore_current_blog();
        }
} else {
        delete_option( 'wpck_settings' );
        delete_option( 'wpck_snippets' );
        delete_option( 'wpck_snippets_migrated' );
        WPCK_Module_Audit_Log::drop_table();
        wpck_uninstall_delete_term_meta();
        wpck_uninstall_delete_lockouts();
        wpck_uninstall_delete_list_views();
        wpck_uninstall_delete_restrict_meta();
        wpck_uninstall_delete_plugin_meta();
        wpck_uninstall_delete_import_transients();
}
