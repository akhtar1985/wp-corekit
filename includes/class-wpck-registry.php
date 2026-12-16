<?php
/**
 * Single source of truth for every module and its settings.
 *
 * Contains technical data only (paths, classes, types, defaults).
 * Translatable labels live in WPCK_Admin, which runs only in wp-admin.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Registry of available modules and their settings.
 *
 * @package WPCK
 */
final class WPCK_Registry {

        /**
         * All modules. Keys are module IDs. Each module is OFF until its enable_{id} setting is 1.
         *
         * Field types: 'bool' (checkbox, 0 or 1), 'int' (clamped to min..max), 'roles' (array of role slugs), and 'text' (optionally sanitised, e.g. a slug).
         *
         * A module that stores per-user data keeps it in user meta under a key named
         * after the module, with its own handler; it never adds that data here.
         *
         * A 'shared' file holds a class two or more modules use; the loader requires it
         * once before booting the first of them.
         *
         * @return array<string, array<string, mixed>>
         */
        public static function all() {
                return array(
                        'disable_comments'   => array(
                                'file'   => 'modules/class-wpck-module-disable-comments.php',
                                'class'  => 'WPCK_Module_Disable_Comments',
                                'fields' => array(),
                        ),
                        'revisions'          => array(
                                'file'   => 'modules/class-wpck-module-revisions.php',
                                'class'  => 'WPCK_Module_Revisions',
                                'fields' => array(
                                        'revisions_limit' => array(
                                                'type'    => 'int',
                                                'default' => 3,
                                                'min'     => 0,
                                                'max'     => 50,
                                        ),
                                ),
                        ),
                        'heartbeat'          => array(
                                'file'   => 'modules/class-wpck-module-heartbeat.php',
                                'class'  => 'WPCK_Module_Heartbeat',
                                'fields' => array(
                                        'heartbeat_interval'     => array(
                                                'type'    => 'int',
                                                'default' => 60,
                                                'min'     => 15,
                                                'max'     => 120,
                                        ),
                                        'heartbeat_frontend_off' => array(
                                                'type'    => 'bool',
                                                'default' => 1,
                                        ),
                                ),
                        ),
                        'emoji'              => array(
                                'file'   => 'modules/class-wpck-module-emoji.php',
                                'class'  => 'WPCK_Module_Emoji',
                                'fields' => array(),
                        ),
                        'admin_bar'          => array(
                                'file'   => 'modules/class-wpck-module-admin-bar.php',
                                'class'  => 'WPCK_Module_Admin_Bar',
                                'fields' => array(),
                        ),
                        'duplicate_post'     => array(
                                'file'   => 'modules/class-wpck-module-duplicate-post.php',
                                'class'  => 'WPCK_Module_Duplicate_Post',
                                'fields' => array(),
                        ),
                        'xmlrpc'             => array(
                                'file'   => 'modules/class-wpck-module-xmlrpc.php',
                                'class'  => 'WPCK_Module_XMLRPC',
                                'fields' => array(),
                        ),
                        'head_cleanup'       => array(
                                'file'   => 'modules/class-wpck-module-head-cleanup.php',
                                'class'  => 'WPCK_Module_Head_Cleanup',
                                'fields' => array(),
                        ),
                        'file_editor'        => array(
                                'file'   => 'modules/class-wpck-module-file-editor.php',
                                'class'  => 'WPCK_Module_File_Editor',
                                'fields' => array(),
                        ),
                        'external_links'     => array(
                                'file'   => 'modules/class-wpck-module-external-links.php',
                                'class'  => 'WPCK_Module_External_Links',
                                'fields' => array(),
                        ),
                        'revisions_per_type' => array(
                                'file'   => 'modules/class-wpck-module-revisions-per-type.php',
                                'class'  => 'WPCK_Module_Revisions_Per_Type',
                                'fields' => array(
                                        'revisions_limit_post' => array(
                                                'type'    => 'int',
                                                'default' => 5,
                                                'min'     => 0,
                                                'max'     => 50,
                                        ),
                                        'revisions_limit_page' => array(
                                                'type'    => 'int',
                                                'default' => 3,
                                                'min'     => 0,
                                                'max'     => 50,
                                        ),
                                ),
                        ),
                        'admin_menu'         => array(
                                'file'   => 'modules/class-wpck-module-admin-menu.php',
                                'class'  => 'WPCK_Module_Admin_Menu',
                                'fields' => array(
                                        'admin_menu_roles'   => array(
                                                'type'                => 'roles',
                                                'default'             => array(),
                                                'locked_roles'        => array( 'administrator' ),
                                                'locked_roles_filter' => 'wpck_restrict_admin_menu_for_admins',
                                        ),
                                        'admin_menu_items'   => array(
                                                'type'    => 'menus',
                                                'default' => array(),
                                        ),
                                        'admin_menu_renames' => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'menu_renames',
                                        ),
                                        'admin_menu_order'   => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'menu_order',
                                        ),
                                ),
                        ),
                        'duplicate_menu'     => array(
                                'file'   => 'modules/class-wpck-module-duplicate-menu.php',
                                'class'  => 'WPCK_Module_Duplicate_Menu',
                                'fields' => array(),
                        ),
                        'list_columns'       => array(
                                'file'   => 'modules/class-wpck-module-list-columns.php',
                                'class'  => 'WPCK_Module_List_Columns',
                                'fields' => array(
                                        'list_columns_post' => array(
                                                'type'    => 'bool',
                                                'default' => 0,
                                        ),
                                        'list_columns_page' => array(
                                                'type'    => 'bool',
                                                'default' => 0,
                                        ),
                                ),
                        ),
                        'menu_transfer'      => array(
                                'file'   => 'modules/class-wpck-module-menu-transfer.php',
                                'class'  => 'WPCK_Module_Menu_Transfer',
                                'fields' => array(),
                        ),
                        'export_import'      => array(
                                'file'   => 'modules/class-wpck-module-export-import.php',
                                'class'  => 'WPCK_Module_Export_Import',
                                'fields' => array(),
                        ),
                        'content_transfer'   => array(
                                'file'   => 'modules/class-wpck-module-content-transfer.php',
                                'shared' => 'includes/class-wpck-content-transfer.php',
                                'class'  => 'WPCK_Module_Content_Transfer',
                                'fields' => array(),
                        ),
                        'content_restrict'   => array(
                                'file'   => 'modules/class-wpck-module-content-restrict.php',
                                'class'  => 'WPCK_Module_Content_Restrict',
                                'fields' => array(),
                        ),
                        'login_protection'   => array(
                                'file'   => 'modules/class-wpck-module-login-protection.php',
                                'class'  => 'WPCK_Module_Login_Protection',
                                'fields' => array(
                                        'login_slug'                => array(
                                                'type'     => 'text',
                                                'default'  => 'secure-login',
                                                'sanitize' => 'slug',
                                        ),
                                        'login_lockout_attempts'    => array(
                                                'type'    => 'int',
                                                'default' => 5,
                                                'min'     => 1,
                                                'max'     => 20,
                                        ),
                                        'login_lockout_window'      => array(
                                                'type'    => 'int',
                                                'default' => 15,
                                                'min'     => 1,
                                                'max'     => 240,
                                        ),
                                        'login_ip_lockout_attempts' => array(
                                                'type'    => 'int',
                                                'default' => 20,
                                                'min'     => 5,
                                                'max'     => 100,
                                        ),
                                        'login_ip_lockout_window'   => array(
                                                'type'    => 'int',
                                                'default' => 5,
                                                'min'     => 1,
                                                'max'     => 60,
                                        ),
                                ),
                        ),
                        'disable_gutenberg'  => array(
                                'file'   => 'modules/class-wpck-module-disable-gutenberg.php',
                                'class'  => 'WPCK_Module_Disable_Gutenberg',
                                'fields' => array(
                                        'disable_gutenberg_post' => array(
                                                'type'    => 'bool',
                                                'default' => 0,
                                        ),
                                        'disable_gutenberg_page' => array(
                                                'type'    => 'bool',
                                                'default' => 0,
                                        ),
                                ),
                        ),
                        'snippets'           => array(
                                'file'   => 'modules/class-wpck-module-snippets.php',
                                'class'  => 'WPCK_Module_Snippets',
                                'fields' => array(
                                        'snippets_location'      => array(
                                                'type'    => 'select',
                                                'default' => 'front',
                                                'options' => array( 'front', 'admin', 'both' ),
                                        ),
                                        'snippets_css'           => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'css',
                                        ),
                                        'snippets_js'            => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'js',
                                        ),
                                        'snippets_css_placement' => array(
                                                'type'    => 'select',
                                                'default' => 'head',
                                                'options' => array( 'head', 'footer' ),
                                        ),
                                        'snippets_js_placement'  => array(
                                                'type'    => 'select',
                                                'default' => 'footer',
                                                'options' => array( 'head', 'body', 'footer' ),
                                        ),
                                        'snippets_pages'         => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'page_rules',
                                        ),
                                ),
                        ),
                        'drag_order'         => array(
                                'file'   => 'modules/class-wpck-module-drag-order.php',
                                'class'  => 'WPCK_Module_Drag_Order',
                                'fields' => array(
                                        'drag_order_post_types' => array(
                                                'type'    => 'post_types',
                                                'default' => array( 'post', 'page' ),
                                        ),
                                        'drag_order_taxonomies' => array(
                                                'type'    => 'taxonomies',
                                                'default' => array(),
                                        ),
                                ),
                        ),
                        'post_manager'       => array(
                                'file'   => 'modules/class-wpck-module-post-manager.php',
                                'class'  => 'WPCK_Module_Post_Manager',
                                'fields' => array(
                                        'enforce_required_fields' => array(
                                                'type'    => 'bool',
                                                'default' => 0,
                                        ),
                                ),
                        ),
                        'term_fields'        => array(
                                'file'   => 'modules/class-wpck-module-term-fields.php',
                                'class'  => 'WPCK_Module_Term_Fields',
                                'fields' => array(),
                        ),
                        'term_editor'        => array(
                                'file'   => 'modules/class-wpck-module-term-editor.php',
                                'class'  => 'WPCK_Module_Term_Editor',
                                'fields' => array(),
                        ),
                        'term_duplicate'     => array(
                                'file'   => 'modules/class-wpck-module-term-duplicate.php',
                                'shared' => 'includes/class-wpck-term-tools.php',
                                'class'  => 'WPCK_Module_Term_Duplicate',
                                'fields' => array(),
                        ),
                        'term_merge'         => array(
                                'file'   => 'modules/class-wpck-module-term-merge.php',
                                'shared' => 'includes/class-wpck-term-tools.php',
                                'class'  => 'WPCK_Module_Term_Merge',
                                'fields' => array(),
                        ),
                        'change_post_type'   => array(
                                'file'   => 'modules/class-wpck-module-change-post-type.php',
                                'class'  => 'WPCK_Module_Change_Post_Type',
                                'fields' => array(),
                        ),
                        'maintenance'        => array(
                                'file'   => 'modules/class-wpck-module-maintenance.php',
                                'class'  => 'WPCK_Module_Maintenance',
                                'fields' => array(
                                        'maintenance_mode'    => array(
                                                'type'    => 'select',
                                                'default' => 'maintenance',
                                                'options' => array( 'maintenance', 'coming_soon' ),
                                        ),
                                        'maintenance_title'   => array(
                                                'type'    => 'text',
                                                'default' => '',
                                        ),
                                        'maintenance_message' => array(
                                                'type'     => 'textarea',
                                                'default'  => '',
                                                'sanitize' => 'kses',
                                        ),
                                        'maintenance_roles'   => array(
                                                'type'         => 'roles',
                                                'default'      => array( 'editor' ),
                                                'locked_roles' => array( 'administrator' ),
                                        ),
                                ),
                        ),
                        'rest_api'           => array(
                                'file'   => 'modules/class-wpck-module-rest-api.php',
                                'class'  => 'WPCK_Module_Rest_Api',
                                'fields' => array(),
                        ),
                        'self_pings'         => array(
                                'file'   => 'modules/class-wpck-module-self-pings.php',
                                'class'  => 'WPCK_Module_Self_Pings',
                                'fields' => array(),
                        ),
                        'welcome_panel'      => array(
                                'file'   => 'modules/class-wpck-module-welcome-panel.php',
                                'class'  => 'WPCK_Module_Welcome_Panel',
                                'fields' => array(),
                        ),
                        'page_manager'       => array(
                                'file'   => 'modules/class-wpck-module-page-manager.php',
                                'class'  => 'WPCK_Module_Page_Manager',
                                'fields' => array(),
                        ),
                        'disable_feeds'      => array(
                                'file'   => 'modules/class-wpck-module-disable-feeds.php',
                                'class'  => 'WPCK_Module_Disable_Feeds',
                                'fields' => array(),
                        ),
                        'autosave'           => array(
                                'file'   => 'modules/class-wpck-module-autosave.php',
                                'class'  => 'WPCK_Module_Autosave',
                                'fields' => array(
                                        'autosave_interval' => array(
                                                'type'    => 'int',
                                                'default' => 120,
                                                'min'     => 30,
                                                'max'     => 600,
                                        ),
                                ),
                        ),
                        'audit_log'          => array(
                                'file'   => 'modules/class-wpck-module-audit-log.php',
                                'class'  => 'WPCK_Module_Audit_Log',
                                'fields' => array(
                                        'audit_log_retention' => array(
                                                'type'    => 'int',
                                                'default' => 30,
                                                'min'     => 1,
                                                'max'     => 365,
                                        ),
                                        'audit_log_max'       => array(
                                                'type'    => 'int',
                                                'default' => 1000,
                                                'min'     => 50,
                                                'max'     => 5000,
                                        ),
                                ),
                        ),
                        'dashboard'          => array(
                                'file'   => 'modules/class-wpck-module-dashboard.php',
                                'class'  => 'WPCK_Module_Dashboard',
                                'fields' => array(
                                        'dashboard_widgets_roles' => array(
                                                'type'    => 'roles',
                                                'default' => array(),
                                        ),
                                ),
                        ),
                        'list_presets'       => array(
                                'file'   => 'modules/class-wpck-module-list-presets.php',
                                'class'  => 'WPCK_Module_List_Presets',
                                'fields' => array(
                                        'list_presets_roles' => array(
                                                'type'         => 'roles',
                                                'default'      => array(),
                                                'locked_roles' => array( 'administrator' ),
                                        ),
                                ),
                        ),
                        'reference_finder'   => array(
                                'file'   => 'modules/class-wpck-module-reference-finder.php',
                                'class'  => 'WPCK_Module_Reference_Finder',
                                'fields' => array(),
                        ),
                );
        }
}
