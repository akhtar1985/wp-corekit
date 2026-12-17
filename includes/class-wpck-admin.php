<?php
/**
 * Settings screen (Settings > WP CoreKit). Loaded only in wp-admin.
 *
 * Uses the WordPress Settings API, which handles the nonce and the
 * capability check on save. WPCK_Settings::sanitize() runs on every save.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Settings screen and admin UI.
 *
 * @package WPCK
 */
final class WPCK_Admin {

        const PAGE  = 'wp-corekit';
        const GROUP = 'wpck_settings_group';

        /**
         * Initializes the admin screen.
         *
         * @return void
         */
        public static function init() {
                add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
                add_action( 'admin_page_access_denied', array( __CLASS__, 'redirect_legacy_manager_urls' ), 1 );
                add_action( 'admin_init', array( __CLASS__, 'redirect_legacy_manager_urls' ), 1 );
                add_action( 'admin_init', array( __CLASS__, 'register' ) );
                add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
                add_filter( 'plugin_action_links_' . WPCK_BASENAME, array( __CLASS__, 'action_links' ) );
                add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
        }

        /**
         * Adds a body class on the plugin screen so the page background matches
         * the shell and the layout can use the full wp-admin content width.
         *
         * @param string $classes Existing body classes.
         * @return string
         */
        public static function body_class( $classes ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check; no state is changed.
                if ( isset( $_GET['page'] ) && self::PAGE === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
                        $classes .= ' wpck-admin-page';
                }
                return $classes;
        }

        /**
         * Redirects the retired manager screens to the core list screens.
         *
         * The custom tables were replaced by the native Posts and Pages lists. This
         * keeps old bookmarks working without registering a second admin page or a
         * second query.
         *
         * @return void
         */
        public static function redirect_legacy_manager_urls() {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy URL redirect; no state is changed.
                if ( ! isset( $_GET['page'] ) ) {
                        return;
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy URL redirect; no state is changed.
                $legacy_page = sanitize_key( wp_unslash( $_GET['page'] ) );
                $types       = array(
                        'wpck-post-manager' => 'post',
                        'wpck-page-manager' => 'page',
                );

                if ( ! isset( $types[ $legacy_page ] ) ) {
                        return;
                }

                $post_type  = $types[ $legacy_page ];
                $capability = 'page' === $post_type ? 'edit_pages' : 'edit_posts';
                if ( ! current_user_can( $capability ) ) {
                        wp_die( esc_html__( 'You are not allowed to access this page.', 'wp-corekit' ), 403 );
                }

                $args = array();
                if ( 'page' === $post_type ) {
                        $args['post_type'] = 'page';
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy URL redirect; no state is changed.
                $status = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';
                if ( in_array( $status, array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ), true ) ) {
                        $args['post_status'] = $status;
                }

                if ( 'post' === $post_type ) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy URL redirect; no state is changed.
                        $category = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;
                        if ( $category > 0 ) {
                                $args['cat'] = $category;
                        }
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy URL redirect; no state is changed.
                $paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
                if ( $paged > 1 ) {
                        $args['paged'] = $paged;
                }

                wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ), 302 );
                exit;
        }

        /**
         * Registers the settings page.
         *
         * @return void
         */
        public static function menu() {
                add_options_page(
                        __( 'WP CoreKit', 'wp-corekit' ),
                        __( 'WP CoreKit', 'wp-corekit' ),
                        'manage_options',
                        self::PAGE,
                        array( __CLASS__, 'render' )
                );
        }

        /**
         * Registers the settings option.
         *
         * @return void
         */
        public static function register() {
                register_setting(
                        self::GROUP,
                        WPCK_Settings::OPTION,
                        array(
                                'type'              => 'array',
                                'sanitize_callback' => array( 'WPCK_Settings', 'sanitize' ),
                                'default'           => WPCK_Settings::defaults(),
                        )
                );
        }

        /**
         * Load the settings screen assets only on this screen.
         *
         * @param string $hook Current admin page hook suffix.
         * @return void
         */
        public static function enqueue( $hook ) {
                if ( 'settings_page_' . self::PAGE !== $hook ) {
                        return;
                }

                self::enqueue_zidan();

                $asset_version = WPCK_VERSION . '.6';

                wp_enqueue_style(
                        'wpck-admin',
                        WPCK_URL . 'assets/css/admin.css',
                        array( 'dashicons', 'wpck-zidan-theme' ),
                        $asset_version
                );
                wp_enqueue_style(
                        'wpck-zidan-bridge',
                        WPCK_URL . 'assets/css/zidan-bridge.css',
                        array( 'wpck-admin', 'wpck-zidan-theme' ),
                        $asset_version
                );
                wp_enqueue_script(
                        'wpck-admin',
                        WPCK_URL . 'assets/js/admin.js',
                        array( 'wpck-zidan-form' ),
                        $asset_version,
                        true
                );
                wp_enqueue_script(
                        'wpck-zidan-bootstrap',
                        WPCK_URL . 'assets/js/zidan-bootstrap.js',
                        array( 'wpck-zidan-form' ),
                        $asset_version,
                        true
                );
        }

        /**
         * Registers the vendored ZidanForm assets.
         *
         * ZidanForm is a zero-dependency form enhancement library vendored at
         * assets/vendor/zidan/ (see NOTICE.md there). It is registered here so
         * every admin screen that uses it shares one versioned handle, and so
         * the bridge stylesheet can declare it as a dependency. Registration is
         * idempotent; enqueue is left to the caller.
         *
         * The files are local: no outbound HTTP, no CDN, in keeping with the
         * project rule "no external requests, no tracking".
         *
         * @return void
         */
        public static function enqueue_zidan() {
                wp_register_style(
                        'wpck-zidan-core',
                        WPCK_URL . 'assets/vendor/zidan-select/plugin-core.css',
                        array(),
                        WPCK_VERSION
                );
                wp_register_style(
                        'wpck-zidan-theme',
                        WPCK_URL . 'assets/vendor/zidan-select/plugin-theme.css',
                        array( 'wpck-zidan-core' ),
                        WPCK_VERSION
                );
                wp_register_script(
                        'wpck-zidan-form',
                        WPCK_URL . 'assets/vendor/zidan-select/zidan-form.js',
                        array(),
                        WPCK_VERSION,
                        true
                );

                // Inject the form-wide config BEFORE the library script runs, so its
                // DOMContentLoaded auto-init reads the scoped root and theme. The README
                // requires this to be set before the library parses, not after.
                $config = array(
                        'theme'    => 'default',
                        'layout'   => 'stacked',
                        'autoInit' => true,
                        // Scope auto-init so controls on other admin screens are untouched.
                        'root'     => '#plugin-modern-ui, .wpck-content-transfer',
                );
                wp_add_inline_script(
                        'wpck-zidan-form',
                        'window.ZIDAN_FORM_CONFIG = ' . (string) wp_json_encode( $config ) . ';',
                        'before'
                );

                wp_enqueue_style( 'wpck-zidan-core' );
                wp_enqueue_style( 'wpck-zidan-theme' );
                wp_enqueue_script( 'wpck-zidan-form' );
        }

        /**
         * Adds a Settings link on the Plugins screen.
         *
         * @param array<int, string> $links Existing plugin action links.
         * @return array<int, string>
         */
        public static function action_links( $links ) {
                $url = admin_url( 'options-general.php?page=' . self::PAGE );
                array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wp-corekit' ) . '</a>' );
                return $links;
        }

        /**
         * Groups used by the settings navigation.
         *
         * @return array<string, array<string, string>>
         */
        private static function groups() {
                return array(
                        'content'     => array(
                                'label' => __( 'Content & Taxonomies', 'wp-corekit' ),
                                'desc'  => __( 'Publishing workflows, reader-facing output, term tools and feeds.', 'wp-corekit' ),
                        ),
                        'performance' => array(
                                'label' => __( 'Performance & Cleanup', 'wp-corekit' ),
                                'desc'  => __( 'Fewer requests, writes, background processes and front-end noise.', 'wp-corekit' ),
                        ),
                        'admin'       => array(
                                'label' => __( 'Admin & Editor Tweaks', 'wp-corekit' ),
                                'desc'  => __( 'A cleaner editing, menu, dashboard and list-table experience.', 'wp-corekit' ),
                        ),
                        'security'    => array(
                                'label' => __( 'Security & Access', 'wp-corekit' ),
                                'desc'  => __( 'Reduce the attack surface, lock down access and restrict content by role.', 'wp-corekit' ),
                        ),
                        'tools'       => array(
                                'label' => __( 'Import / Export & Logs', 'wp-corekit' ),
                                'desc'  => __( 'Move settings, content and menus between sites; read the activity log and find references.', 'wp-corekit' ),
                        ),
                );
        }

        /**
         * Translatable labels. Kept here because this class runs only in wp-admin.
         *
         * Each module carries title, description, group and icon, plus the two
         * practical facts shown on the card: what it touches and how to undo it. A
         * risk entry adds a warning above those facts for modules that can lock
         * someone out or break output.
         *
         * @return array<string, array<string, mixed>>
         */
        private static function copy() {
                return array(
                        'disable_comments'          => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-admin-comments',
                                'title'    => __( 'Disable comments', 'wp-corekit' ),
                                'desc'     => __( 'Closes comments and pingbacks on all post types, hides the Comments menu and the admin-bar comment icon, and hides existing comments on the front end. Stored comments are not deleted.', 'wp-corekit' ),
                                'affects'  => __( 'Comment forms, the Comments menu, dashboard activity and the admin-bar comment icon. Stored comments are untouched.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and comment forms, the menu and existing comments come back as they were.', 'wp-corekit' ),
                        ),
                        'revisions'                 => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-backup',
                                'title'    => __( 'Limit post revisions', 'wp-corekit' ),
                                'desc'     => __( 'Sets how many revisions WordPress keeps for each post. Existing revisions are not deleted.', 'wp-corekit' ),
                                'affects'  => __( 'Revision rows written on every post save, through wp_revisions_to_keep.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and WordPress uses its own limit again; revisions already stored stay.', 'wp-corekit' ),
                        ),
                        'heartbeat'                 => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-heart',
                                'title'    => __( 'Heartbeat control', 'wp-corekit' ),
                                'desc'     => __( 'Sets the Heartbeat interval in wp-admin. Heartbeat is not turned off in wp-admin, because that would break post autosave and edit locking.', 'wp-corekit' ),
                                'affects'  => __( 'Admin Heartbeat calls behind autosave and post locking, plus Heartbeat on the front end.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and Heartbeat returns to the WordPress default frequency.', 'wp-corekit' ),
                        ),
                        'emoji'                     => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-smiley',
                                'title'    => __( 'Remove emoji scripts', 'wp-corekit' ),
                                'desc'     => __( 'Removes the emoji detection script and styles that WordPress loads on the front end and in wp-admin.', 'wp-corekit' ),
                                'affects'  => __( 'The emoji detection script and emoji styles on front-end and admin pages.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the script loads again; nothing was stored.', 'wp-corekit' ),
                        ),
                        'admin_bar'                 => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-admin-appearance',
                                'title'    => __( 'Hide admin bar on the front end', 'wp-corekit' ),
                                'desc'     => __( 'Hides the admin bar on the public site for all users. The admin bar still appears in wp-admin.', 'wp-corekit' ),
                                'affects'  => __( 'The admin bar on the public site for signed-in users.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the bar reappears on the front end immediately.', 'wp-corekit' ),
                        ),
                        'duplicate_post'            => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-admin-page',
                                'title'    => __( 'Duplicate posts and pages', 'wp-corekit' ),
                                'desc'     => __( 'Adds Duplicate to row actions, bulk actions and the classic editor Publish box for posts, pages and public custom post types. Copies are saved as drafts with their meta, terms and featured image.', 'wp-corekit' ),
                                'affects'  => __( 'Row actions, bulk actions and the Publish box for posts, pages and public post types.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the buttons disappear; copies already made stay as drafts.', 'wp-corekit' ),
                        ),
                        'xmlrpc'                    => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-admin-network',
                                'title'    => __( 'Disable XML-RPC and pingbacks', 'wp-corekit' ),
                                'desc'     => __( 'Blocks xmlrpc.php and stops new pingbacks and trackbacks. Mobile and desktop blog apps that use XML-RPC will stop working.', 'wp-corekit' ),
                                'affects'  => __( 'xmlrpc.php, pingback and trackback acceptance, and the X-Pingback header.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and XML-RPC and pingbacks are accepted again.', 'wp-corekit' ),
                        ),
                        'head_cleanup'              => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-editor-code',
                                'title'    => __( 'Clean up the front-end head', 'wp-corekit' ),
                                'desc'     => __( 'Removes the WordPress version tag, Windows Live Writer and RSD links, shortlinks and adjacent-post links. Also hides the version in feeds.', 'wp-corekit' ),
                                'affects'  => __( 'The head of every front-end page: generator, RSD, Windows Live Writer, shortlink and adjacent-post links.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the removed tags return.', 'wp-corekit' ),
                        ),
                        'file_editor'               => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-editor-code',
                                'title'    => __( 'Disable the theme and plugin file editors', 'wp-corekit' ),
                                'desc'     => __( 'Stops editing PHP files from the browser for all users. Installing, updating and activating plugins still works. For a stronger block, set DISALLOW_FILE_EDIT in wp-config.php.', 'wp-corekit' ),
                                'affects'  => __( 'Appearance > Theme File Editor and Plugins > Plugin File Editor.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and editing theme and plugin files from wp-admin is possible again.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'caution',
                                        'text'  => __( 'Editing theme and plugin files from wp-admin stops working for everyone, administrators included. Use SFTP or WP-CLI instead.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/advanced-administration/security/hardening/',
                                        'label' => __( 'Hardening WordPress', 'wp-corekit' ),
                                ),
                        ),
                        'external_links'            => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-external',
                                'title'    => __( 'Open external links in a new tab', 'wp-corekit' ),
                                'desc'     => __( 'In post content, links to other sites open in a new tab with rel="noopener noreferrer". Subdomains count as external.', 'wp-corekit' ),
                                'affects'  => __( 'Links in post content rendered by the_content, on the front end and in feeds.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and links keep the target and rel they were written with.', 'wp-corekit' ),
                        ),
                        'revisions_per_type'        => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-editor-break',
                                'title'    => __( 'Revision limit per post type', 'wp-corekit' ),
                                'desc'     => __( 'Sets custom revision limits for posts and pages individually.', 'wp-corekit' ),
                                'affects'  => __( 'Revision rows for posts and pages separately, on every save.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the single revision limit applies to both again.', 'wp-corekit' ),
                        ),
                        'admin_menu'                => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-menu-alt',
                                'title'    => __( 'Admin menu per role', 'wp-corekit' ),
                                'desc'     => __( 'Hides chosen top-level admin menus and submenu items, renames top-level items and moves them to the top, for the selected roles. Changes are display only and last for the current request; direct URLs still check their normal capabilities.', 'wp-corekit' ),
                                'affects'  => __( 'The wp-admin menu shown to the selected roles. Capabilities are not changed.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the hidden menus reappear for those roles.', 'wp-corekit' ),
                        ),
                        'duplicate_menu'            => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-menu',
                                'title'    => __( 'Duplicate navigation menus', 'wp-corekit' ),
                                'desc'     => __( 'Adds a "Duplicate Menu" button to the Appearance > Menus screen to copy a menu and its items in order.', 'wp-corekit' ),
                                'affects'  => __( 'The Appearance > Menus screen.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the button disappears; menus already copied stay.', 'wp-corekit' ),
                        ),
                        'list_columns'              => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-editor-table',
                                'title'    => __( 'List table columns', 'wp-corekit' ),
                                'desc'     => __( 'Adds featured image, ID, word count, last modified and order columns to post and page list tables, a template column on pages, and an inline Order field in quick edit.', 'wp-corekit' ),
                                'affects'  => __( 'The Posts and Pages list tables: Featured image, ID, Words, Modified, Order, and a Template column on pages, plus an inline Order field.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the standard columns return; saved menu_order values stay.', 'wp-corekit' ),
                        ),
                        'menu_transfer'             => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-randomize',
                                'title'    => __( 'Export and import navigation menus', 'wp-corekit' ),
                                'desc'     => __( 'Adds an Export Menu link on Appearance > Menus and an Import box under the menu list. An exported file holds one menu, its items, their order and their children.', 'wp-corekit' ),
                                'affects'  => __( 'The Appearance > Menus screen. Import only creates a new menu; existing menus are never edited or deleted.', 'wp-corekit' ),
                                'recovery' => __( 'An imported menu can be deleted again from the same screen for six hours after it was created. Turn the module off and the link and the box disappear; menus already imported stay.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'caution',
                                        'text'  => __( 'A menu item that points at a post, page or term which does not exist on this site is skipped and listed before anything is created. The new menu is not assigned to a theme location, so the site looks the same until you assign it.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/themes/classic-themes/navigation-menus/',
                                        'label' => __( 'Navigation menus', 'wp-corekit' ),
                                ),
                        ),
                        'export_import'             => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-download',
                                'title'    => __( 'Export and import settings', 'wp-corekit' ),
                                'desc'     => __( 'Allows exporting settings to a JSON file and importing settings securely.', 'wp-corekit' ),
                                'affects'  => __( 'This settings screen only: a panel below the modules.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the panel is hidden; settings already imported stay.', 'wp-corekit' ),
                        ),
                        'login_protection'          => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-lock',
                                'title'    => __( 'Login protection and slug', 'wp-corekit' ),
                                'desc'     => __( 'Optionally redirects direct wp-login.php GET requests to a custom slug, and refuses a client that keeps failing on the same account. A sign-in that succeeds clears the count. POST requests are still accepted for core form compatibility, so use hosting rate limiting against brute force.', 'wp-corekit' ),
                                'affects'  => __( 'wp-login.php, the login URL shown on every screen, and failed logins counted per address and account, and per address across accounts, using the limits set below.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the custom slug stops applying, so /wp-login.php works again.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'danger',
                                        'text'  => __( 'You will sign in at the slug on this card. Keep it written down: if you lose it, set WPCK_RECOVER_LOGIN to true in wp-config.php to reach wp-login.php while the module stays on.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/advanced-administration/security/brute-force/',
                                        'label' => __( 'Brute force attacks', 'wp-corekit' ),
                                ),
                        ),
                        'disable_gutenberg'         => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-edit-page',
                                'title'    => __( 'Disable Block Editor per Post Type', 'wp-corekit' ),
                                'desc'     => __( 'Force the classic editor for selected post types.', 'wp-corekit' ),
                                'affects'  => __( 'The editor used for the selected post types. Existing content is not rewritten.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the block editor returns for those post types.', 'wp-corekit' ),
                        ),
                        'snippets'                  => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-editor-code',
                                'title'    => __( 'CSS and JS snippets', 'wp-corekit' ),
                                'desc'     => __( 'Outputs custom CSS and JavaScript at a placement you choose: the head, the body or the footer. A page rule list narrows both bodies to the pages you name. PHP snippets are excluded for security.', 'wp-corekit' ),
                                'affects'  => __( 'wp_head, wp_body_open and wp_footer on the front end, or admin_head and admin_footer in wp-admin, depending on the location setting.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off or empty the boxes and the output stops immediately.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'danger',
                                        'text'  => __( 'CSS and JavaScript are printed on every page the location and page rules cover; with no page rule, that is every page. A syntax error can break the front end, or this screen when admin output is on.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/reference/hooks/wp_head/',
                                        'label' => __( 'Where the output goes', 'wp-corekit' ),
                                ),
                        ),
                        'audit_log'                 => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-list-view',
                                'title'    => __( 'Activity log', 'wp-corekit' ),
                                'desc'     => __( 'Records sign-ins, failed sign-ins, settings saves, trashed or deleted content, plugin activations and user changes in one capped table, readable at Tools > Activity log. Settings values are never stored, only the names of the keys that changed.', 'wp-corekit' ),
                                'affects'  => __( 'One table of its own and a read-only screen under Tools; nothing on the front end.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and logging stops; the stored entries stay until you clear them or delete the plugin.', 'wp-corekit' ),
                        ),
                        'drag_order'                => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-move',
                                'title'    => __( 'Menu order sorting', 'wp-corekit' ),
                                'desc'     => __( 'Adds a Sort Order screen with drag handles and up/down buttons for selected post types and taxonomies. Saves menu_order or term order through a nonce-protected AJAX request and applies the saved order to front-end main queries.', 'wp-corekit' ),
                                'affects'  => __( 'Sort Order screens for the chosen post types and taxonomies, and the front-end order of terms.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and drag handles disappear; menu_order and wpck_order values stay.', 'wp-corekit' ),
                        ),
                        'post_manager'              => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-admin-post',
                                'title'    => __( 'Native post list, ACF columns and checklist', 'wp-corekit' ),
                                'desc'     => __( 'Uses the standard Posts screen with search, filters, screen options and bulk actions. Adds read-only ACF columns after the title - four visible by default, the rest available from Screen Options - turns ACF choice fields into filters above the list, and adds a publishing checklist in the post editor plus duplicate actions. The separate Shopify-style screen has been retired. The checklist can also keep a new item as a draft while a required ACF field is empty.', 'wp-corekit' ),
                                'affects'  => __( 'The Posts list: ACF columns, ACF filters, the editor checklist panel, and duplicate actions.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the Posts list returns to core columns; copies already made stay.', 'wp-corekit' ),
                        ),
                        'term_fields'               => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-tag',
                                'title'    => __( 'Term image, colour and icon', 'wp-corekit' ),
                                'desc'     => __( 'Adds an image, a hex colour and a Dashicon picker to the add and edit forms of public taxonomies, stored as term meta. The front end is unchanged: a theme reads the three meta values with get_term_meta() when it wants to show them. The image uses the core media library, the colour uses a colour input, and the icon is a fixed allowlist.', 'wp-corekit' ),
                                'affects'  => __( 'The add and edit forms for categories, tags and public custom taxonomies, plus three term-meta keys.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the three fields stop rendering and saving; the stored term meta stays.', 'wp-corekit' ),
                        ),
                        'term_editor'               => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-editor-paragraph',
                                'title'    => __( 'Rich-text term description', 'wp-corekit' ),
                                'desc'     => __( 'Replaces the plain Description box on the edit screen of categories, tags and public custom taxonomies with the standard WordPress editor. Core saves a term description with a stricter filter than post content: bold, links and inline tags are kept, but paragraphs, lists and quotes are removed before they are stored. The value is still saved in the term description column, so themes and their existing templates keep working. A user who turned off the visual editor in their profile still gets the plain box.', 'wp-corekit' ),
                                'affects'  => __( 'The Description box on Edit Category, Edit Tag and public custom taxonomy edit screens, and the HTML stored in each term description.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the plain Description box comes back; any HTML already stored is kept and shown as text in the box.', 'wp-corekit' ),
                        ),
                        'term_duplicate'            => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-admin-page',
                                'title'    => __( 'Duplicate categories', 'wp-corekit' ),
                                'desc'     => __( 'Adds a "Duplicate" row action on the category list. It creates a copy with the same parent, description, colour, icon and image and files every post of the original under the copy as well, so a renamed subtree can be built before the old one is merged away. The original is never changed, and the default category is refused because a copy would file the new posts.', 'wp-corekit' ),
                                'affects'  => __( 'The Categories list: one extra row action per category, plus the term rows and post relationships it creates when you confirm.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the row action disappears. Copies already made stay; delete them on the Categories screen.', 'wp-corekit' ),
                        ),
                        'term_merge'                => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-networking',
                                'title'    => __( 'Merge categories', 'wp-corekit' ),
                                'desc'     => __( 'Adds a "Merge into..." row action on the category list. It moves every post from the category you click into the one you pick, then deletes the now-empty category; nothing is deleted until you confirm, and the row action shows both names and the post count so the direction is never a guess. The default category, a category that still has child categories and the last remaining category are refused. The menu entry and every other category stay as they are.', 'wp-corekit' ),
                                'affects'  => __( 'The Categories list: one extra row action per category, and the terms and post relationships it changes when you confirm.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the row action disappears. Categories merged while it was on stay merged: turn it off before you need it and no post is moved.', 'wp-corekit' ),
                        ),
                        'change_post_type'          => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-controls-repeat',
                                'title'    => __( 'Change post type', 'wp-corekit' ),
                                'desc'     => __( 'Adds a "Change type" row action and one bulk action per target type on the list of posts, pages and public custom post types. The item keeps its ID, content, fields, author and comments and is listed under the new type from the next screen; nothing is copied and nothing is deleted. A confirmation screen names the item and shows, per target, the terms that would be removed because the new type does not have that taxonomy.', 'wp-corekit' ),
                                'affects'  => __( 'The row actions and bulk actions of the post, page and public custom post type lists, and the post type column of the items you change.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and both actions disappear; items changed while it was on keep their new type and can be moved back with the same action once it is on again.', 'wp-corekit' ),
                        ),
                        'maintenance'               => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-hammer',
                                'title'    => __( 'Maintenance and coming-soon mode', 'wp-corekit' ),
                                'desc'     => __( 'Shows a "down for maintenance" or "coming soon" page with a 503 status and a Retry-After header to everyone who is not allowed through. Nothing is enqueued: the page is plain markup. The sign-in screen, wp-admin, REST, admin-ajax, cron, XML-RPC and the customizer keep working.', 'wp-corekit' ),
                                'affects'  => __( 'Every front-end page except a 404, robots.txt and an embed request, and the status code sent with it.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off, or add define( \"WPCK_DISABLE_MAINTENANCE\", true ); to wp-config.php, and the site is public again on the next request. Administrators always pass through.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'danger',
                                        'text'  => __( 'While this is on, visitors and search engines see the maintenance page instead of the site. A signed-in user in one of the roles above gets through, and so does any administrator.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/advanced-administration/wordpress/constants/',
                                        'label' => __( 'Why a 503 with Retry-After', 'wp-corekit' ),
                                ),
                        ),
                        'rest_api'                  => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-cloud',
                                'title'    => __( 'REST API restriction', 'wp-corekit' ),
                                'desc'     => __( 'Refuses REST requests from logged-out visitors, with one exception list: oEmbed, and the core reads for posts, pages, media, search, types, taxonomies, categories, tags and block types. The route index itself is refused. Code that needs another public route adds it with the wpck_public_rest_routes filter; there is no text box for it on purpose, because one wrong entry would open a write route to everyone.', 'wp-corekit' ),
                                'affects'  => __( 'Unauthenticated requests to /wp-json/ paths outside that list.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and public REST access is allowed again.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'caution',
                                        'text'  => __( 'Logged-out requests to /wp-json/ are refused unless the path is on the public read list. Anything that reads an endpoint outside it stops working, including some embeds and third-party integrations. Add the route you need with the wpck_public_rest_routes filter.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/',
                                        'label' => __( 'REST authentication', 'wp-corekit' ),
                                ),
                        ),
                        'self_pings'                => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-admin-links',
                                'title'    => __( 'Disable self-pingbacks', 'wp-corekit' ),
                                'desc'     => __( 'Prevents outbound internal self-pingbacks when linking to your own posts.', 'wp-corekit' ),
                                'affects'  => __( 'Pingbacks a post sends to other posts on the same site.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and self-pingbacks are sent again.', 'wp-corekit' ),
                        ),
                        'welcome_panel'             => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-welcome-view-site',
                                'title'    => __( 'Remove dashboard welcome panel', 'wp-corekit' ),
                                'desc'     => __( 'Removes the welcome banner from the top of the WordPress dashboard.', 'wp-corekit' ),
                                'affects'  => __( 'The welcome panel at the top of the Dashboard.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the panel returns.', 'wp-corekit' ),
                        ),
                        'page_manager'              => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-admin-page',
                                'title'    => __( 'Native page list, ACF columns and checklist', 'wp-corekit' ),
                                'desc'     => __( 'Uses the standard Pages hierarchy with search, filters, screen options, Quick Edit and bulk actions. Adds read-only ACF columns after the title - four visible by default, the rest available from Screen Options - turns ACF choice fields into filters above the list, and adds a publishing checklist in the page editor plus duplicate actions. The separate Shopify-style screen has been retired.', 'wp-corekit' ),
                                'affects'  => __( 'The Pages list: ACF columns, ACF filters, the editor checklist panel, and duplicate actions.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the Pages list returns to core columns; copies already made stay.', 'wp-corekit' ),
                        ),
                        'disable_feeds'             => array(
                                'group'    => 'content',
                                'icon'     => 'dashicons-rss',
                                'title'    => __( 'Disable RSS and Atom feeds', 'wp-corekit' ),
                                'desc'     => __( 'Disables all site RSS, Atom, and comment feeds with a 404 response and removes feed links from the head.', 'wp-corekit' ),
                                'affects'  => __( 'RSS and Atom feeds, comment feeds, and the feed links in the page head.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and feeds return at their usual URLs.', 'wp-corekit' ),
                        ),
                        'autosave'                  => array(
                                'group'    => 'performance',
                                'icon'     => 'dashicons-update',
                                'title'    => __( 'Autosave interval control', 'wp-corekit' ),
                                'desc'     => __( 'Adjusts how frequently WordPress automatically saves posts in the admin editor, reducing database writes.', 'wp-corekit' ),
                                'affects'  => __( 'The editor autosave interval, through the AUTOSAVE_INTERVAL constant.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and WordPress saves every 60 seconds again.', 'wp-corekit' ),
                        ),
                        'dashboard'                 => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-dashboard',
                                'title'    => __( 'Dashboard widgets per role', 'wp-corekit' ),
                                'desc'     => __( 'Hides Quick Draft, WordPress Events and News, and Site Health on the dashboard for the chosen roles, and adds a notice drawer to the admin bar for those roles.', 'wp-corekit' ),
                                'affects'  => __( 'Quick Draft, Events and News, and Site Health on the Dashboard for the selected roles.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the widgets come back for those roles.', 'wp-corekit' ),
                        ),
                        'list_presets'              => array(
                                'group'    => 'admin',
                                'icon'     => 'dashicons-filter',
                                'title'    => __( 'Saved list filters and columns', 'wp-corekit' ),
                                'desc'     => __( 'Adds a "Save this view" bar above the Posts, Pages and custom post type lists. It records the filters, search words and visible columns of the list as you see it, up to 10 named views, kept per user in the account so they follow you and are never shared. Choosing a saved view applies the same address again; one view is marked as yours to open by default.', 'wp-corekit' ),
                                'affects'  => __( 'The list screens of post, page and public custom post types, and one user-meta key on the account that saved a view. Nothing on the front end.', 'wp-corekit' ),
                                'recovery' => __( 'Delete a view in the bar, or turn the module off: views stay in the account and nothing else changes. Uninstall removes them with the rest of the plugin data.', 'wp-corekit' ),
                        ),
                        'reference_finder'          => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-search',
                                'title'    => __( 'Where is this used', 'wp-corekit' ),
                                'desc'     => __( 'Adds a read-only screen under Tools that answers three questions: which navigation menus use a page, post or custom link; which posts link to an item or mention a field name; and how many posts hold a value in an ACF field. It also puts a "Used by" row action on posts, pages and public custom post types that lists the menus the item sits in. Every read is a capped, prepared query with no writes.', 'wp-corekit' ),
                                'affects'  => __( 'One read-only screen under Tools, one extra row action on public post type lists, and four queries per lookup.', 'wp-corekit' ),
                                'recovery' => __( 'Turn it off and the screen, the row action and the queries are gone; it stores nothing to remove.', 'wp-corekit' ),
                        ),
                        'content_transfer'            => array(
                                'group'    => 'tools',
                                'icon'     => 'dashicons-migrate',
                                'title'    => __( 'Move one post or page as a file', 'wp-corekit' ),
                                'desc'     => __( 'Adds an "Export (JSON)" action to the post, page and public type rows you can edit, and a screen under Tools that exports a chosen item and reads a file back. The file carries the title, content, excerpt, slug, discussion settings, the custom fields a policy allows and the terms that exist on the receiving site. An import never edits or deletes anything that is already here: it shows what the file holds, then creates a draft you publish yourself.', 'wp-corekit' ),
                                'affects'  => __( 'The row actions of editable post types, one screen under Tools, one draft per import and one user transient while a file waits for confirmation.', 'wp-corekit' ),
                                'recovery' => __( 'Undo on the Move content screen deletes the draft the last import created, for six hours. An export writes nothing at all. Turning the module off removes the screen and the row actions.', 'wp-corekit' ),
                        ),
                        'content_restrict'            => array(
                                'group'    => 'security',
                                'icon'     => 'dashicons-lock',
                                'title'    => __( 'Restrict a post or page by role', 'wp-corekit' ),
                                'desc'     => __( 'Adds an "Access by role" box to the edit screen of posts, pages and public custom post types. Pick the roles that may view an item; a visitor who holds none of them sees the excerpt or is sent to the login screen. Administrators always see everything. REST responses and feeds are filtered too, so a restricted item does not leak through a different surface.', 'wp-corekit' ),
                                'affects'  => __( 'The front-end main query, REST single and collection responses, feeds and the single template for items that carry an access rule. The edit screen gains a side meta box.', 'wp-corekit' ),
                                'recovery' => __( 'Clear the roles in the meta box and the item is public again. Turning the module off removes the meta box and stops every front-end filter; the stored role lists stay on the posts until you clear them or delete the plugin. Deleting the plugin removes every access rule it wrote.', 'wp-corekit' ),
                                'risk'     => array(
                                        'level' => 'caution',
                                        'text'  => __( 'The restriction is display-only access control, not encryption. A theme or plugin that calls get_post() directly still reads the row. A page protected by this rule stays visible to search engines and to internal links unless you also hide them yourself.', 'wp-corekit' ),
                                        'url'   => 'https://developer.wordpress.org/advanced-administration/security/hardening/',
                                        'label' => __( 'Hardening WordPress', 'wp-corekit' ),
                                ),
                        ),
                        'enable'                    => __( 'Enable this module', 'wp-corekit' ),
                        'login_slug'                => __( 'Custom login slug', 'wp-corekit' ),
                        'login_lockout_attempts'    => __( 'Failed attempts allowed per address and account', 'wp-corekit' ),
                        'login_lockout_window'      => __( 'Lockout length per address and account (minutes)', 'wp-corekit' ),
                        'login_ip_lockout_attempts' => __( 'Failed attempts allowed per address', 'wp-corekit' ),
                        'login_ip_lockout_window'   => __( 'Backoff length per address (minutes)', 'wp-corekit' ),
                        'maintenance_mode'             => __( 'What visitors see', 'wp-corekit' ),
                        'maintenance_mode_maintenance' => __( 'Down for maintenance', 'wp-corekit' ),
                        'maintenance_mode_coming_soon' => __( 'Coming soon', 'wp-corekit' ),
                        'maintenance_title'            => __( 'Page heading', 'wp-corekit' ),
                        'maintenance_message'          => __( 'Page message', 'wp-corekit' ),
                        'maintenance_roles'            => __( 'Roles that can still see the site', 'wp-corekit' ),
                        // A field label and its hint are read from the top of this map: render_field()
                        // looks up $copy[ $key ] and $copy[ $key . '_hint' ]. Nested copies are ignored.
                        'list_presets_roles'           => __( 'Roles that can keep views', 'wp-corekit' ),
                        'list_presets_roles_hint'      => __( 'Administrators can always keep views; add the other roles here. If no role is selected, only administrators keep views.', 'wp-corekit' ),
                        'maintenance_mode_hint'        => __( 'Both pages send the same 503 status and Retry-After header; only the copy differs. Signing in always works, so you can get in without changing the setting.', 'wp-corekit' ),
                        'snippets_location'         => __( 'Output location', 'wp-corekit' ),
                        'snippets_css'              => __( 'CSS snippet', 'wp-corekit' ),
                        'snippets_js'               => __( 'JavaScript snippet', 'wp-corekit' ),
                        'snippets_css_placement'    => __( 'CSS placement', 'wp-corekit' ),
                        'snippets_js_placement'     => __( 'JavaScript placement', 'wp-corekit' ),
                        'snippets_pages'            => __( 'Load only on these pages', 'wp-corekit' ),
                        'snippets_css_placement_head'   => __( 'In the head (wp_head)', 'wp-corekit' ),
                        'snippets_css_placement_footer' => __( 'Just before the closing body tag (wp_footer)', 'wp-corekit' ),
                        'snippets_js_placement_head'    => __( 'In the head (wp_head)', 'wp-corekit' ),
                        'snippets_js_placement_body'    => __( 'At the start of the body (wp_body_open)', 'wp-corekit' ),
                        'snippets_js_placement_footer'  => __( 'Just before the closing body tag (wp_footer)', 'wp-corekit' ),
                        'snippets_css_placement_hint'   => __( 'The head is the usual place for styles. A theme that loads its stylesheet in the footer takes late styles better there.', 'wp-corekit' ),
                        'snippets_js_placement_hint'    => __( 'The footer is the safe default: the rest of the page has loaded, so a slow script does not hold up the first paint. Scripts in the head block rendering.', 'wp-corekit' ),
                        'snippets_location_front'   => __( 'Front end only', 'wp-corekit' ),
                        'snippets_location_admin'   => __( 'Admin only', 'wp-corekit' ),
                        'snippets_location_both'    => __( 'Front end and admin', 'wp-corekit' ),
                        'revisions_limit'           => __( 'Revisions to keep', 'wp-corekit' ),
                        'heartbeat_interval'        => __( 'Interval (seconds)', 'wp-corekit' ),
                        'heartbeat_frontend_off'    => __( 'Turn off Heartbeat on the front end', 'wp-corekit' ),
                        'revisions_limit_post'      => __( 'Post revisions limit', 'wp-corekit' ),
                        'revisions_limit_page'      => __( 'Page revisions limit', 'wp-corekit' ),
                        'admin_menu_roles'          => __( 'Roles to hide menus for', 'wp-corekit' ),
                        'admin_menu_items'          => __( 'Admin menus to hide', 'wp-corekit' ),
                        'admin_menu_renames'        => __( 'Rename top-level menus', 'wp-corekit' ),
                        'admin_menu_order'          => __( 'Put top-level menus first', 'wp-corekit' ),
                        'drag_order_post_types'     => __( 'Post types to sort', 'wp-corekit' ),
                        'drag_order_taxonomies'     => __( 'Taxonomies to sort', 'wp-corekit' ),
                        'list_columns_post'         => __( 'Add columns to posts list', 'wp-corekit' ),
                        'list_columns_page'         => __( 'Add columns to pages list', 'wp-corekit' ),
                        'autosave_interval'         => __( 'Autosave interval (seconds)', 'wp-corekit' ),
                        'disable_gutenberg_post'    => __( 'Disable block editor for Posts', 'wp-corekit' ),
                        'disable_gutenberg_page'    => __( 'Disable block editor for Pages', 'wp-corekit' ),
                        'dashboard_widgets_roles'   => __( 'Roles to hide widgets for', 'wp-corekit' ),                 'enforce_required_fields'   => __( 'Keep new items as drafts while a required ACF field is empty', 'wp-corekit' ),
                        'audit_log_retention'       => __( 'Keep entries for (days)', 'wp-corekit' ),
                        'audit_log_max'             => __( 'Maximum entries', 'wp-corekit' ),
                );
        }

        /**
         * Admin menus and submenus visible to the current user, grouped by parent.
         *
         * @return array<string, array<string, mixed>>
         */
        private static function menu_choices() {
                $groups = array();

                if ( empty( $GLOBALS['menu'] ) || ! is_array( $GLOBALS['menu'] ) ) {
                        return $groups;
                }

                foreach ( $GLOBALS['menu'] as $item ) {
                        if ( ! is_array( $item ) || empty( $item[2] ) || 'wp-menu-separator' === $item[2] ) {
                                continue;
                        }
                        $slug  = (string) $item[2];
                        $label = trim( wp_strip_all_tags( (string) $item[0] ) );
                        if ( '' === $label || 0 === strpos( $slug, 'separator' ) ) {
                                continue;
                        }
                        $groups[ $slug ] = array(
                                'label'    => $label,
                                'children' => array(),
                        );
                }

                if ( empty( $GLOBALS['submenu'] ) || ! is_array( $GLOBALS['submenu'] ) ) {
                        return $groups;
                }

                foreach ( $GLOBALS['submenu'] as $parent_slug => $children ) {
                        if ( ! isset( $groups[ $parent_slug ] ) || ! is_array( $children ) ) {
                                continue;
                        }
                        foreach ( $children as $child ) {
                                if ( ! is_array( $child ) || empty( $child[2] ) || 'wp-menu-separator' === $child[2] ) {
                                        continue;
                                }
                                $child_slug  = (string) $child[2];
                                $child_label = trim( wp_strip_all_tags( (string) $child[0] ) );
                                if ( '' === $child_label || $child_slug === $parent_slug || 0 === strpos( $child_slug, 'separator' ) ) {
                                        continue;
                                }
                                $groups[ $parent_slug ]['children'][ $child_slug ] = $child_label;
                        }
                }

                return $groups;
        }

        /**
         * Render the settings screen.
         *
         * @return void
         */
        public static function render() {
                if ( ! current_user_can( 'manage_options' ) ) {
                        wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wp-corekit' ), 403 );
                }

                $values  = WPCK_Settings::get();
                $copy    = self::copy();
                $groups  = self::groups();
                $modules = WPCK_Registry::all();

                $active = 0;
                foreach ( $modules as $id => $module ) {
                        if ( ! empty( $values[ 'enable_' . $id ] ) ) {
                                ++$active;
                        }
                }

                $by_group = array();
                foreach ( $modules as $id => $module ) {
                        $meta                      = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                        $group                     = isset( $meta['group'] ) && isset( $groups[ $meta['group'] ] ) ? $meta['group'] : 'tools';
                        $by_group[ $group ][ $id ] = $module;
                }

                $active_by_group = array();
                foreach ( $by_group as $group_key => $group_modules ) {
                        $active_by_group[ $group_key ] = 0;
                        foreach ( $group_modules as $id => $module ) {
                                if ( ! empty( $values[ 'enable_' . $id ] ) ) {
                                        ++$active_by_group[ $group_key ];
                                }
                        }
                }

                // Capture optional panels appended by modules (legacy hook, kept for
                // backward compat; the export/import panel now renders in its own tab).
                ob_start();
                do_action( 'wpck_after_settings_form' );
                $extra = trim( ob_get_clean() );
                unset( $extra );

                $acf_version = function_exists( 'acf_get_setting' ) ? (string) acf_get_setting( 'version' ) : '';
                $acf_status  = '';
                if ( '' !== $acf_version ) {
                        /* translators: %s: Advanced Custom Fields version number. */
                        $acf_status = sprintf( __( 'ACF %s detected', 'wp-corekit' ), $acf_version );
                } elseif ( ! empty( $values['enable_post_manager'] ) || ! empty( $values['enable_page_manager'] ) ) {
                        $acf_status = __( 'ACF not active', 'wp-corekit' );
                }

                $group_icons = array(
                        'content'     => 'dashicons-edit-large',
                        'performance' => 'dashicons-performance',
                        'admin'       => 'dashicons-admin-generic',
                        'security'    => 'dashicons-shield',
                        'tools'       => 'dashicons-admin-tools',
                );

                echo '<div id="plugin-modern-ui" class="wrap wpck-admin-shell" data-on="' . esc_attr__( 'On', 'wp-corekit' ) . '" data-off="' . esc_attr__( 'Off', 'wp-corekit' ) . '">';

                // --- Top bar ---
                echo '<header class="wpck-shell-header">';
                echo '<div class="wpck-shell-brand">';
                echo '<span class="wpck-shell-icon dashicons dashicons-admin-generic" aria-hidden="true"></span>';
                echo '<div class="wpck-shell-brand-text"><h1>' . esc_html__( 'WP CoreKit', 'wp-corekit' ) . '</h1><span class="wpck-version-pill">v' . esc_html( WPCK_VERSION ) . '</span></div>';
                echo '</div>';
                echo '<nav class="wpck-shell-nav" aria-label="' . esc_attr__( 'Plugin tabs', 'wp-corekit' ) . '">';
                echo '<a class="wpck-nav-pill is-active" href="#tab-settings"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>' . esc_html__( 'Settings', 'wp-corekit' ) . '</a>';
                echo '<a class="wpck-nav-pill" href="#tab-export-import"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Export / Import', 'wp-corekit' ) . '</a>';
                echo '<a class="wpck-nav-pill" href="#tab-info"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span>' . esc_html__( 'Info & Guide', 'wp-corekit' ) . '</a>';
                echo '</nav>';
                echo '<div class="wpck-shell-actions">';
                echo '<span class="wpck-active-chip"><span class="wpck-status-dot' . ( $active > 0 ? ' is-on' : '' ) . '" aria-hidden="true"></span><strong id="wpck-active-count">' . (int) $active . '</strong>';
                /* translators: %d: total number of modules in the plugin. */
                echo esc_html( sprintf( __( ' of %d active', 'wp-corekit' ), count( $modules ) ) ) . '</span>';
                echo '<button type="submit" form="wpck-settings-form" class="wpck-save-cta">' . esc_html__( 'Save changes', 'wp-corekit' ) . '<span class="wpck-unsaved-dot" aria-hidden="true"></span></button>';
                echo '</div>';
                echo '</header>';

                // Standard WordPress marker: core moves settings notices here instead of inside the hero.
                echo '<hr class="wp-header-end">';

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
                if ( isset( $_GET['wpck_imported'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['wpck_imported'] ) ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings imported successfully.', 'wp-corekit' ) . '</p></div>';
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice parameter; no state is changed.
                if ( isset( $_GET['wpck_import_undone'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['wpck_import_undone'] ) ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The import was undone and the previous settings are back.', 'wp-corekit' ) . '</p></div>';
                }

                echo '<main class="wpck-shell-main">';

                /* translators: 1: number of modules matching the search, 2: total number of modules. */
                $results_label = __( '%1$s of %2$s modules', 'wp-corekit' );
                /* translators: %s: the text typed into the search field. */
                $no_match_label = __( 'No module matches "%s".', 'wp-corekit' );

                // --- Tab 1: Settings ---
                echo '<section id="tab-settings" class="wpck-tab-panel is-active">';

                // Jump links live inside the tab so they work with the form below.
                echo '<div class="wpck-layout">';

                echo '<aside class="wpck-side" aria-label="' . esc_attr__( 'Module groups', 'wp-corekit' ) . '">';
                echo '<div class="wpck-side-card">';
                echo '<p class="wpck-side-title">' . esc_html__( 'Module groups', 'wp-corekit' ) . '</p>';
                echo '<nav class="wpck-side-nav">';
                foreach ( $groups as $group_key => $group ) {
                        if ( empty( $by_group[ $group_key ] ) ) {
                                continue;
                        }
                        $g_total  = count( $by_group[ $group_key ] );
                        $g_active = $active_by_group[ $group_key ];
                        echo '<a class="wpck-side-link" href="#wpck-group-' . esc_attr( $group_key ) . '" data-group-link="' . esc_attr( $group_key ) . '">';
                        echo '<span class="dashicons ' . esc_attr( isset( $group_icons[ $group_key ] ) ? $group_icons[ $group_key ] : 'dashicons-category' ) . '" aria-hidden="true"></span>';
                        echo '<span class="wpck-side-label">' . esc_html( $group['label'] ) . '</span>';
                        echo '<span class="wpck-side-count" title="' . esc_attr( sprintf( /* translators: 1: active modules, 2: total modules in the group. */ __( '%1$d of %2$d active', 'wp-corekit' ), $g_active, $g_total ) ) . '">' . (int) $g_active . '/' . (int) $g_total . '</span>';
                        echo '</a>';
                }
                echo '</nav>';
                echo '<div class="wpck-side-tools">';
                echo '<button type="button" class="wpck-mini-btn wpck-expand-all">' . esc_html__( 'Expand all', 'wp-corekit' ) . '</button>';
                echo '<button type="button" class="wpck-mini-btn wpck-collapse-all">' . esc_html__( 'Collapse all', 'wp-corekit' ) . '</button>';
                echo '</div>';
                echo '<p class="wpck-side-note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span>' . esc_html__( 'Every module is OFF by default. Turn on only what you need.', 'wp-corekit' ) . '</p>';
                echo '</div>';
                echo '</aside>';

                echo '<div class="wpck-content">';

                echo '<form id="wpck-settings-form" method="post" action="options.php">';
                settings_fields( self::GROUP );

                echo '<div class="wpck-toolbar">';
                echo '<div class="wpck-filter-bar" role="group" aria-label="' . esc_attr__( 'Filter modules by state', 'wp-corekit' ) . '">';
                echo '<button type="button" class="wpck-filter-pill is-active" data-filter="all">' . esc_html__( 'All', 'wp-corekit' ) . ' <span class="wpck-filter-count" id="wpck-count-all">' . (int) count( $modules ) . '</span></button>';
                echo '<button type="button" class="wpck-filter-pill" data-filter="on">' . esc_html__( 'Active', 'wp-corekit' ) . ' <span class="wpck-filter-count" id="wpck-count-on">' . (int) $active . '</span></button>';
                echo '<button type="button" class="wpck-filter-pill" data-filter="off">' . esc_html__( 'Inactive', 'wp-corekit' ) . ' <span class="wpck-filter-count" id="wpck-count-off">' . (int) ( count( $modules ) - $active ) . '</span></button>';
                echo '</div>';
                echo '<div class="wpck-search-wrap">';
                echo '<span class="dashicons dashicons-search" aria-hidden="true"></span>';
                echo '<label for="wpck-search" class="screen-reader-text">' . esc_html__( 'Search modules', 'wp-corekit' ) . '</label>';
                echo '<input type="search" id="wpck-search" class="wpck-search" placeholder="' . esc_attr__( 'Search modules…', 'wp-corekit' ) . '" autocomplete="off">';
                echo '</div>';
                echo '<p class="wpck-search-status" role="status" aria-live="polite" data-results="' . esc_attr( $results_label ) . '"></p>';
                echo '</div>';

                echo '<p class="wpck-empty" hidden role="status"><span class="wpck-empty-text" data-no-match="' . esc_attr( $no_match_label ) . '">' . esc_html__( 'No modules match your search.', 'wp-corekit' ) . '</span> <button type="button" class="wpck-btn wpck-clear-search">' . esc_html__( 'Clear search', 'wp-corekit' ) . '</button></p>';

                echo '<div>';
                foreach ( $groups as $group_key => $group ) {
                        if ( empty( $by_group[ $group_key ] ) ) {
                                continue;
                        }

                        echo '<section class="wpck-group" data-group="' . esc_attr( $group_key ) . '" id="wpck-group-' . esc_attr( $group_key ) . '">';
                        echo '<div class="wpck-group-head">';
                        echo '<div class="wpck-group-heading">';
                        echo '<span class="wpck-group-icon dashicons ' . esc_attr( isset( $group_icons[ $group_key ] ) ? $group_icons[ $group_key ] : 'dashicons-category' ) . '" aria-hidden="true"></span>';
                        echo '<div><h2>' . esc_html( $group['label'] ) . ' <span class="wpck-group-count">' . (int) count( $by_group[ $group_key ] ) . '</span></h2>';
                        echo '<p>' . esc_html( $group['desc'] ) . '</p></div>';
                        echo '</div>';
                        echo '</div>';
                        echo '<div class="wpck-rows">';

                        foreach ( $by_group[ $group_key ] as $id => $module ) {
                                self::render_card( $id, $module, $copy, $values );
                        }

                        echo '</div></section>';
                }
                echo '</div>';

                // Sticky save bar inside the form.
                echo '<div class="wpck-savebar">';
                echo '<p class="wpck-save-status"><span class="wpck-save-dot" aria-hidden="true"></span><span class="wpck-save-text" aria-live="polite" data-saved="' . esc_attr__( 'All changes saved', 'wp-corekit' ) . '" data-dirty="' . esc_attr__( 'You have unsaved changes', 'wp-corekit' ) . '" data-saving="' . esc_attr__( 'Saving…', 'wp-corekit' ) . '">' . esc_html__( 'All changes saved', 'wp-corekit' ) . '</span></p>';
                echo '<div class="wpck-save-actions"><button type="button" class="wpck-btn wpck-discard">' . esc_html__( 'Discard changes', 'wp-corekit' ) . '</button><button type="submit" class="wpck-btn wpck-btn-primary">' . esc_html__( 'Save changes', 'wp-corekit' ) . '</button></div>';
                echo '</div>';

                echo '</form>';
                echo '</div>'; // .wpck-content
                echo '</div>'; // .wpck-layout
                echo '</section>';

                // --- Tab 2: Export / Import ---
                echo '<section id="tab-export-import" class="wpck-tab-panel">';
                if ( ! class_exists( 'WPCK_Module_Export_Import' ) ) {
                        require_once WPCK_DIR . 'modules/class-wpck-module-export-import.php';
                }
                WPCK_Module_Export_Import::render_export_import_panel();
                echo '</section>';

                // --- Tab 3: Info & Guide ---
                echo '<section id="tab-info" class="wpck-tab-panel">';
                self::render_info_panel( $modules, $active, $acf_status, $values, $copy );
                echo '</section>';

                echo '</main>';
                echo '</div>';
        }

        /**
         * Renders the Plugin Info & Guide tab.
         *
         * A summary hero with live counts, quick-start cards, tools and hooks,
         * then the feature catalog and the stored-options catalog. Both catalogs
         * are built from the registry, so they never drift from the Settings tab.
         *
         * @param array<string, mixed> $modules All modules.
         * @param int                  $active  Active count.
         * @param string               $acf     ACF status text.
         * @param array<string, mixed> $values  Current settings.
         * @param array<string, mixed> $copy    Labels and metadata.
         * @return void
         */
        private static function render_info_panel( $modules, $active, $acf, $values, $copy ) {
                $groups   = self::groups();
                $total    = count( $modules );
                $inactive = $total - (int) $active;

                $options_total = 0;
                foreach ( $modules as $module ) {
                        $options_total += isset( $module['fields'] ) ? count( $module['fields'] ) : 0;
                }

                // --- Hero ---
                echo '<div class="wpck-info-hero">';
                echo '<div>';
                echo '<span class="wpck-info-badge"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>' . esc_html__( 'Plugin guide', 'wp-corekit' ) . '</span>';
                echo '<h2>' . esc_html__( 'WP CoreKit', 'wp-corekit' ) . '</h2>';
                echo '<p class="wpck-info-lead">' . esc_html__( 'A switchboard of optional WordPress utilities. Every module is OFF by default, so activating the plugin changes nothing until you switch something on.', 'wp-corekit' ) . '</p>';
                echo '<div class="wpck-info-chips">';
                echo '<span class="wpck-info-chip"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html__( 'OFF by default', 'wp-corekit' ) . '</span>';
                echo '<span class="wpck-info-chip"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html__( 'No cron jobs', 'wp-corekit' ) . '</span>';
                echo '<span class="wpck-info-chip"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html__( 'No outbound HTTP', 'wp-corekit' ) . '</span>';
                echo '<span class="wpck-info-chip"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html__( 'No tracking', 'wp-corekit' ) . '</span>';
                echo '</div>';
                echo '</div>';
                echo '<div class="wpck-info-hero-badge"><span>v' . esc_html( WPCK_VERSION ) . '</span><small>' . esc_html__( 'installed version', 'wp-corekit' ) . '</small></div>';
                echo '</div>';

                // --- Live stat tiles ---
                echo '<div class="wpck-stat-grid">';
                echo '<div class="wpck-stat-card wpck-stat-accent"><span class="dashicons dashicons-controls-play" aria-hidden="true"></span><strong>' . (int) $active . '</strong><span>' . esc_html__( 'Active modules', 'wp-corekit' ) . '</span></div>';
                echo '<div class="wpck-stat-card"><span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span><strong>' . (int) $total . '</strong><span>' . esc_html__( 'Available modules', 'wp-corekit' ) . '</span></div>';
                echo '<div class="wpck-stat-card"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><strong>' . (int) $options_total . '</strong><span>' . esc_html__( 'Stored options', 'wp-corekit' ) . '</span></div>';
                echo '<div class="wpck-stat-card wpck-stat-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><strong>' . (int) $inactive . '</strong><span>' . esc_html__( 'Inactive modules', 'wp-corekit' ) . '</span></div>';
                echo '</div>';

                // --- Overview cards ---
                echo '<div class="wpck-card-grid">';

                echo '<div class="wpck-card">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-info-outline" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'About this plugin', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html__( 'What WP CoreKit is and what is on right now.', 'wp-corekit' ) . '</p></div></div>';
                echo '<p class="wpck-card-desc">' . esc_html( sprintf( /* translators: 1: active count, 2: total count, 3: version */ __( '%1$d of %2$d modules are active on version %3$s.', 'wp-corekit' ), (int) $active, (int) $total, WPCK_VERSION ) ) . '</p>';
                if ( '' !== $acf ) {
                        echo '<p class="wpck-card-desc">' . esc_html( ucfirst( ltrim( $acf, ' ·' ) ) ) . '.</p>';
                }
                echo '<div class="wpck-quickstart">';
                echo '<p class="wpck-quickstart-title">' . esc_html__( 'Quick start', 'wp-corekit' ) . '</p>';
                echo '<ol class="wpck-steps">';
                echo '<li><span class="wpck-step-num">1</span><div><strong>' . esc_html__( 'Open Settings', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Pick a group in the sidebar and turn on the module you need.', 'wp-corekit' ) . '</p></div></li>';
                echo '<li><span class="wpck-step-num">2</span><div><strong>' . esc_html__( 'Open Details & options', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Read what the module affects, how to undo it, and adjust its options.', 'wp-corekit' ) . '</p></div></li>';
                echo '<li><span class="wpck-step-num">3</span><div><strong>' . esc_html__( 'Save changes', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Use the Save button. Each change also shows the before-enable warning first.', 'wp-corekit' ) . '</p></div></li>';
                echo '</ol>';
                echo '</div>';
                echo '</div>';

                echo '<div class="wpck-card">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-shield" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'Build rules', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html__( 'The promises this plugin keeps on your site.', 'wp-corekit' ) . '</p></div></div>';
                echo '<ul class="wpck-rule-list">';
                echo '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><div><strong>' . esc_html__( 'Everything off by default', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Activating the plugin adds no front-end output and changes no behaviour.', 'wp-corekit' ) . '</p></div></li>';
                echo '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><div><strong>' . esc_html__( 'One settings option', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Settings live in wpck_settings. Snippet bodies live in wpck_snippets with autoload off.', 'wp-corekit' ) . '</p></div></li>';
                echo '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><div><strong>' . esc_html__( 'One optional table', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Only the Activity log module creates a database table, and only while it is on.', 'wp-corekit' ) . '</p></div></li>';
                echo '<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><div><strong>' . esc_html__( 'Clean uninstall', 'wp-corekit' ) . '</strong><p>' . esc_html__( 'Options, meta, transients and the log table are removed on delete.', 'wp-corekit' ) . '</p></div></li>';
                echo '</ul>';
                echo '</div>';

                echo '<div class="wpck-card">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-admin-tools" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'Tools screens', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html__( 'Extra screens this plugin adds under Tools.', 'wp-corekit' ) . '</p></div></div>';
                echo '<ul class="wpck-tool-list">';
                $tools = array(
                        array( 'dashicons-list-view', __( 'Tools > Activity log', 'wp-corekit' ), __( 'Readable and clearable log with ten event types, retention, row cap, privacy exporter and eraser.', 'wp-corekit' ) ),
                        array( 'dashicons-migrate', __( 'Tools > Move content', 'wp-corekit' ), __( 'Move one post or page between sites as a JSON file. Import creates a draft and can be undone for six hours.', 'wp-corekit' ) ),
                        array( 'dashicons-editor-ol', __( 'Tools > Sort Order', 'wp-corekit' ), __( 'Drag-and-drop ordering for pages, custom post types and taxonomies.', 'wp-corekit' ) ),
                        array( 'dashicons-search', __( 'Tools > Where is this used', 'wp-corekit' ), __( 'Answers which menus, posts and ACF fields use an item.', 'wp-corekit' ) ),
                );
                foreach ( $tools as $tool ) {
                        echo '<li><span class="wpck-tool-icon dashicons ' . esc_attr( $tool[0] ) . '" aria-hidden="true"></span><div><strong>' . esc_html( $tool[1] ) . '</strong><p>' . esc_html( $tool[2] ) . '</p></div></li>';
                }
                echo '</ul>';
                echo '</div>';

                echo '<div class="wpck-card">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-editor-code" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'Filters & constants', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html__( 'Code hooks for developers.', 'wp-corekit' ) . '</p></div></div>';
                echo '<ul class="wpck-hook-list">';
                echo '<li><code>WPCK_DISABLE_SNIPPETS</code><span>' . esc_html__( 'Turns all CSS/JS snippets off in wp-config.php.', 'wp-corekit' ) . '</span></li>';
                echo '<li><code>WPCK_RECOVER_LOGIN</code><span>' . esc_html__( 'Restores wp-login.php if the custom login slug is lost.', 'wp-corekit' ) . '</span></li>';
                echo '<li><code>WPCK_DISABLE_MAINTENANCE</code><span>' . esc_html__( 'Makes the site public again while maintenance mode stays on.', 'wp-corekit' ) . '</span></li>';
                echo '<li><code>wpck_public_rest_routes</code><span>' . esc_html__( 'Add a public REST route in a small plugin.', 'wp-corekit' ) . '</span></li>';
                echo '</ul>';
                echo '</div>';

                echo '</div>'; // .wpck-card-grid

                // --- Feature catalog: every module, grouped like the Settings tab. ---
                $features_by_group = array();
                foreach ( $modules as $id => $module ) {
                        $meta  = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                        $group = isset( $meta['group'] ) && isset( $groups[ $meta['group'] ] ) ? $meta['group'] : 'tools';
                        $features_by_group[ $group ][ $id ] = $module;
                }

                echo '<div class="wpck-card wpck-card-wide">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-grid-view" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'All features', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html( sprintf( /* translators: 1: active count, 2: total module count. */ __( 'Every module in this version, grouped as on the Settings tab. %1$d of %2$d are on right now.', 'wp-corekit' ), (int) $active, (int) $total ) ) . '</p></div></div>';

                foreach ( $groups as $group_key => $group ) {
                        if ( empty( $features_by_group[ $group_key ] ) ) {
                                continue;
                        }

                        echo '<div class="wpck-catalog-group">';
                        echo '<div class="wpck-catalog-head"><h4>' . esc_html( $group['label'] ) . '</h4><span class="wpck-group-count">' . (int) count( $features_by_group[ $group_key ] ) . '</span></div>';
                        echo '<div class="wpck-feature-grid">';

                        foreach ( $features_by_group[ $group_key ] as $id => $module ) {
                                $meta  = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                                $title = isset( $meta['title'] ) ? $meta['title'] : $id;
                                $desc  = isset( $meta['desc'] ) ? $meta['desc'] : '';
                                $icon  = isset( $meta['icon'] ) ? $meta['icon'] : 'dashicons-admin-generic';
                                $on    = ! empty( $values[ 'enable_' . $id ] );
                                $count = count( $module['fields'] );

                                echo '<article class="wpck-feature-card' . ( $on ? ' is-on' : '' ) . '">';
                                echo '<div class="wpck-feature-top">';
                                echo '<span class="wpck-feature-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
                                echo '<strong class="wpck-feature-name">' . esc_html( $title ) . '</strong>';
                                echo '<span class="wpck-feature-state' . ( $on ? ' is-on' : '' ) . '"><span class="wpck-status-dot' . ( $on ? ' is-on' : '' ) . '" aria-hidden="true"></span>' . ( $on ? esc_html__( 'On', 'wp-corekit' ) : esc_html__( 'Off', 'wp-corekit' ) ) . '</span>';
                                echo '</div>';
                                echo '<p class="wpck-feature-desc">' . esc_html( $desc ) . '</p>';
                                if ( $count > 0 ) {
                                        echo '<span class="wpck-feature-count">' . esc_html( sprintf( /* translators: %d: number of stored options. */ _n( '%d option', '%d options', $count, 'wp-corekit' ), $count ) ) . '</span>';
                                }
                                echo '</article>';
                        }

                        echo '</div></div>';
                }

                echo '</div>';

                // --- Options catalog: every stored setting with its live value. ---
                $options_by_group = array();
                foreach ( $modules as $id => $module ) {
                        if ( empty( $module['fields'] ) ) {
                                continue;
                        }
                        $meta  = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                        $group = isset( $meta['group'] ) && isset( $groups[ $meta['group'] ] ) ? $meta['group'] : 'tools';
                        $options_by_group[ $group ][ $id ] = $module;
                }

                $modules_with_options = 0;
                foreach ( $options_by_group as $group_modules ) {
                        $modules_with_options += count( $group_modules );
                }

                echo '<div class="wpck-card wpck-card-wide">';
                echo '<div class="wpck-card-header"><span class="wpck-card-icon dashicons dashicons-list-view" aria-hidden="true"></span><div><h3 class="wpck-card-title">' . esc_html__( 'Options & settings', 'wp-corekit' ) . '</h3><p class="wpck-card-desc">' . esc_html( sprintf( /* translators: 1: option count, 2: module count. */ __( '%1$d stored options across %2$d modules, each with the value saved right now. Modules without their own options are single toggles and are listed under All features.', 'wp-corekit' ), (int) $options_total, (int) $modules_with_options ) ) . '</p></div></div>';

                foreach ( $groups as $group_key => $group ) {
                        if ( empty( $options_by_group[ $group_key ] ) ) {
                                continue;
                        }

                        $group_options = 0;
                        foreach ( $options_by_group[ $group_key ] as $module ) {
                                $group_options += count( $module['fields'] );
                        }

                        echo '<details class="wpck-accordion"><summary>' . esc_html( $group['label'] ) . '<span class="wpck-filter-count">' . (int) $group_options . '</span></summary><div class="wpck-accordion-body">';

                        foreach ( $options_by_group[ $group_key ] as $id => $module ) {
                                $meta  = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                                $title = isset( $meta['title'] ) ? $meta['title'] : $id;
                                $on    = ! empty( $values[ 'enable_' . $id ] );

                                echo '<div class="wpck-opt-module">';
                                echo '<p class="wpck-opt-module-name"><span class="wpck-status-dot' . ( $on ? ' is-on' : '' ) . '" aria-hidden="true"></span>' . esc_html( $title ) . '</p>';
                                echo '<ul class="wpck-opt-list">';

                                foreach ( $module['fields'] as $key => $field ) {
                                        $label = isset( $copy[ $key ] ) ? $copy[ $key ] : $key;
                                        $value = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $field['default'] ) ? $field['default'] : '' );
                                        $type  = isset( $field['type'] ) ? (string) $field['type'] : '';

                                        echo '<li>';
                                        echo '<span class="wpck-opt-label">' . esc_html( $label ) . '</span>';
                                        echo '<span class="wpck-opt-type">' . esc_html( self::option_type_label( $type ) ) . '</span>';
                                        echo '<span class="wpck-opt-value">' . self::option_value_html( $key, $field, $value, $copy ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in option_value_html().
                                        echo '</li>';
                                }

                                echo '</ul></div>';
                        }

                        echo '</div></details>';
                }

                echo '</div>';

                // --- Developer card. ---
                echo '<div class="wpck-card wpck-card-wide wpck-dev-card">';
                echo '<div class="wpck-dev-info">';
                echo '<div class="wpck-dev-avatar" aria-hidden="true">AS</div>';
                echo '<div><h3 class="wpck-card-title">Akhtar Ali Shekh</h3><p class="wpck-card-desc">' . esc_html__( 'Plugin author and support contact.', 'wp-corekit' ) . '</p></div>';
                echo '</div>';
                echo '<div class="wpck-dev-links">';
                echo '<a class="wpck-dev-link" href="mailto:web.aliakhtar@gmail.com"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span>web.aliakhtar@gmail.com</a>';
                echo '<a class="wpck-dev-link" href="https://github.com/akhtar1985" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>github.com/akhtar1985<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wp-corekit' ) . '</span></a>';
                echo '</div>';
                echo '</div>';
        }

        /**
         * Human label for a setting field type, used in the options catalog.
         *
         * @param string $type Field type from the registry.
         * @return string
         */
        private static function option_type_label( $type ) {
                $map = array(
                        'bool'       => __( 'Toggle', 'wp-corekit' ),
                        'int'        => __( 'Number', 'wp-corekit' ),
                        'text'       => __( 'Text', 'wp-corekit' ),
                        'select'     => __( 'Dropdown', 'wp-corekit' ),
                        'textarea'   => __( 'Text area', 'wp-corekit' ),
                        'roles'      => __( 'Role chips', 'wp-corekit' ),
                        'menus'      => __( 'Menu picker', 'wp-corekit' ),
                        'post_types' => __( 'Post type chips', 'wp-corekit' ),
                        'taxonomies' => __( 'Taxonomy chips', 'wp-corekit' ),
                );

                return isset( $map[ $type ] ) ? $map[ $type ] : __( 'Mixed', 'wp-corekit' );
        }

        /**
         * Builds the escaped value cell for one option row in the options catalog.
         *
         * Booleans render as On/Off pills, arrays as comma lists, select values
         * use their human label when one exists, and long text is truncated.
         *
         * @param string               $key   Field key.
         * @param array<string, mixed> $field Field schema.
         * @param mixed                $value Current or default value.
         * @param array<string, mixed> $copy  Labels.
         * @return string Escaped HTML.
         */
        private static function option_value_html( $key, array $field, $value, array $copy ) {
                $type = isset( $field['type'] ) ? (string) $field['type'] : '';

                if ( 'bool' === $type ) {
                        $on = ! empty( $value );
                        return '<span class="wpck-feature-state' . ( $on ? ' is-on' : '' ) . '">' . esc_html( $on ? __( 'On', 'wp-corekit' ) : __( 'Off', 'wp-corekit' ) ) . '</span>';
                }

                if ( is_array( $value ) ) {
                        $value = implode( ', ', array_map( 'strval', $value ) );
                }

                $value = (string) $value;

                if ( 'select' === $type && '' !== $value ) {
                        $label_key = $key . '_' . $value;
                        if ( isset( $copy[ $label_key ] ) && is_string( $copy[ $label_key ] ) && '' !== $copy[ $label_key ] ) {
                                $value = $copy[ $label_key ];
                        } else {
                                $value = ucfirst( str_replace( '_', ' ', $value ) );
                        }
                }

                if ( '' === $value ) {
                        return '<span class="wpck-opt-empty">' . esc_html__( 'Default (empty)', 'wp-corekit' ) . '</span>';
                }

                if ( function_exists( 'mb_strlen' ) ) {
                        $value = mb_strlen( $value ) > 60 ? mb_substr( $value, 0, 60 ) . '…' : $value;
                } elseif ( strlen( $value ) > 60 ) {
                        $value = substr( $value, 0, 60 ) . '…';
                }

                return '<code>' . esc_html( $value ) . '</code>';
        }

        /**
         * Human labels for setting keys, for screens that list stored values.
         *
         * @return array<string, string>
         */
        public static function field_labels() {
                $out = array();
                foreach ( self::copy() as $key => $value ) {
                        if ( is_string( $value ) && 'enable' !== $key ) {
                                $out[ $key ] = $value;
                        }
                }
                return $out;
        }

        /**
         * Render one module card.
         *
         * @param string               $id     Module ID.

        /**
         * Render one module card.
         *
         * @param string               $id     Module ID.
         * @param array<string, mixed> $module Module registry entry.
         * @param array<string, mixed> $copy   Labels and metadata.
         * @param array<string, mixed> $values Current settings.
         * @return void
         */
        private static function render_card( $id, array $module, array $copy, array $values ) {
                $meta  = isset( $copy[ $id ] ) ? $copy[ $id ] : array();
                $title = isset( $meta['title'] ) ? $meta['title'] : $id;
                $desc  = isset( $meta['desc'] ) ? $meta['desc'] : '';
                $group = isset( $meta['group'] ) ? $meta['group'] : 'tools';
                $icon  = isset( $meta['icon'] ) ? (string) $meta['icon'] : 'dashicons-admin-generic';
                $on    = ! empty( $values[ 'enable_' . $id ] );

                $affects  = isset( $meta['affects'] ) ? (string) $meta['affects'] : '';
                $recovery = isset( $meta['recovery'] ) ? (string) $meta['recovery'] : '';

                $search_parts = array( $title, $desc, $affects, $recovery, $id );
                foreach ( $module['fields'] as $key => $field ) {
                        $search_parts[] = isset( $copy[ $key ] ) ? $copy[ $key ] : $key;
                }
                $search = strtolower( implode( ' ', $search_parts ) );

                $has_fields = ! empty( $module['fields'] );
                $field_count = $has_fields ? count( $module['fields'] ) : 0;

                echo '<article class="wpck-module-card' . ( $on ? ' is-on' : '' ) . '" data-wpck-item data-group="' . esc_attr( $group ) . '" data-search="' . esc_attr( $search ) . '">';
                echo '<div class="wpck-module-head">';
                echo '<span class="wpck-module-icon dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>';
                echo '<div class="wpck-module-heading">';
                echo '<h3 class="wpck-module-title" id="wpck-title-' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h3>';
                echo '<p class="wpck-module-desc">' . esc_html( $desc ) . '</p>';
                echo '</div>';
                echo '<div class="wpck-module-control">';
                echo '<span class="wpck-state-pill"><span class="wpck-status-dot' . ( $on ? ' is-on' : '' ) . '" aria-hidden="true"></span><span class="wpck-toggle-state">' . ( $on ? esc_html__( 'On', 'wp-corekit' ) : esc_html__( 'Off', 'wp-corekit' ) ) . '</span></span>';
                echo '<label class="wpck-toggle">';
                echo '<input type="checkbox" class="wpck-toggle-input wpck-module-toggle" name="' . esc_attr( WPCK_Settings::OPTION . '[enable_' . $id . ']' ) . '" value="1"' . checked( 1, (int) $values[ 'enable_' . $id ], false ) . ' aria-label="' . esc_attr( sprintf( /* translators: %s: module name */ __( 'Enable %s', 'wp-corekit' ), $title ) ) . '">';
                echo '<span class="wpck-toggle-track" aria-hidden="true"></span>';
                echo '</label>';
                echo '</div>';
                echo '</div>';

                echo '<div class="wpck-module-body">';

                if ( ! empty( $meta['risk']['text'] ) ) {
                        $level = ( isset( $meta['risk']['level'] ) && 'danger' === $meta['risk']['level'] ) ? 'danger' : 'caution';
                        echo '<div class="wpck-risk wpck-risk-' . esc_attr( $level ) . '">';
                        echo '<span class="dashicons dashicons-warning" aria-hidden="true"></span>';
                        echo '<p class="wpck-risk-text"><strong class="wpck-risk-label">' . esc_html__( 'Before you enable:', 'wp-corekit' ) . '</strong> ' . esc_html( (string) $meta['risk']['text'] );
                        if ( ! empty( $meta['risk']['url'] ) ) {
                                echo ' <a class="wpck-risk-link" href="' . esc_url( (string) $meta['risk']['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) $meta['risk']['label'] ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wp-corekit' ) . '</span></a>';
                        }
                        echo '</p></div>';
                }

                $facts = self::facts_html( $affects, $recovery );

                if ( ! $has_fields ) {
                        if ( '' !== $facts ) {
                                echo $facts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in facts_html().
                        }
                } else {
                        // Native disclosure: keyboard and screen-reader support without JavaScript.
                        echo '<details class="wpck-accordion"' . ( $on ? ' open' : '' ) . '>';
                        echo '<summary>' . esc_html__( 'Details & options', 'wp-corekit' ) . '<span class="wpck-filter-count">' . (int) $field_count . '</span></summary>';
                        echo '<div class="wpck-accordion-body">';
                        if ( '' !== $facts ) {
                                echo $facts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in facts_html().
                        }
                        echo '<div class="wpck-row-body"><div class="wpck-fields">';
                        foreach ( $module['fields'] as $key => $field ) {
                                self::render_field( $key, $field, $copy, $values );
                        }
                        echo '</div></div>';
                        echo '</div>';
                        echo '</details>';
                }

                echo '</div>';
                echo '</article>';
        }

        /**
         * Builds the Affects and Recovery list for a module row.
         *
         * @param string $affects  What the module touches.
         * @param string $recovery How to undo it.
         * @return string Escaped HTML, or an empty string when neither is known.
         */
        private static function facts_html( $affects, $recovery ) {
                if ( '' === $affects && '' === $recovery ) {
                        return '';
                }

                $html = '<dl class="wpck-facts">';
                if ( '' !== $affects ) {
                        $html .= '<div class="wpck-fact"><dt><span class="dashicons dashicons-visibility" aria-hidden="true"></span>' . esc_html__( 'Affects', 'wp-corekit' ) . '</dt><dd>' . esc_html( $affects ) . '</dd></div>';
                }
                if ( '' !== $recovery ) {
                        $html .= '<div class="wpck-fact wpck-fact-recovery"><dt><span class="dashicons dashicons-undo" aria-hidden="true"></span>' . esc_html__( 'Recovery', 'wp-corekit' ) . '</dt><dd>' . esc_html( $recovery ) . '</dd></div>';
                }

                return $html . '</dl>';
        }

        /**
         * Render a module option field.
         *
         * @param string               $key    Field key.
         * @param array<string, mixed> $field  Schema field.
         * @param array<string, mixed> $copy   Labels.
         * @param array<string, mixed> $values Values.
         * @return void
         */
        private static function render_field( $key, array $field, array $copy, array $values ) {
                $label = isset( $copy[ $key ] ) ? $copy[ $key ] : $key;
                $value = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $field['default'] ) ? $field['default'] : '' );

                if ( 'bool' === $field['type'] ) {
                        echo '<div class="wpck-field wpck-field-bool">';
                        echo '<label class="wpck-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
                        echo '<div class="wpck-field-control"><label class="wpck-switch">';
                        // data-zidan-switch hands the toggle to ZidanForm when JS runs; the
                        // .wpck-switch-track span stays as the no-JS fallback. The .wpck-state
                        // span (rendered below the toggle) keeps the ON/OFF text in both modes.
                        echo '<input type="checkbox" class="wpck-switch-input" id="' . esc_attr( $key ) . '" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . ']' ) . '" value="1"' . checked( 1, (int) $value, false ) . ' data-zidan-switch data-variant="ios">';
                        echo '<span class="wpck-switch-track" aria-hidden="true"></span>';
                        echo '</label></div>';
                        echo '</div>';
                        return;
                }

                if ( 'text' === $field['type'] ) {
                        $is_slug  = isset( $field['sanitize'] ) && 'slug' === $field['sanitize'];
                        $hint_id  = $key . '-hint';
                        $error_id = $key . '-error';

                        echo '<div class="wpck-field">';
                        echo '<label class="wpck-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';

                        // data-zidan-input hands the field to ZidanForm for a consistent text
                        // input chrome and an optional clear button. The native input stays in
                        // the DOM, so the existing slug validator in admin.js keeps working.
                        $attributes = ' id="' . esc_attr( $key ) . '" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . ']' ) . '" value="' . esc_attr( (string) $value ) . '" maxlength="50" autocomplete="off" spellcheck="false" data-zidan-input data-zidan-clear="true"';
                        if ( $is_slug ) {
                                $default  = isset( $field['default'] ) ? (string) $field['default'] : '';
                                $messages = array(
                                        'empty'    => sprintf( /* translators: %s: reserved default slug. */ __( 'Enter a slug. Saving keeps %s.', 'wp-corekit' ), $default ),
                                        'reserved' => sprintf( /* translators: %s: reserved default slug. */ __( 'That name is reserved by WordPress. Saving keeps %s.', 'wp-corekit' ), $default ),
                                        'chars'    => __( 'Only lowercase letters, numbers, hyphens and underscores are kept. Saving cleans this up.', 'wp-corekit' ),
                                );
                                // No pattern attribute: it would let the browser block a save the sanitizer would have fixed, with a bubble that explains less than the message below.
                                $attributes .= ' aria-describedby="' . esc_attr( $error_id . ' ' . $hint_id ) . '" data-wpck-slug="1"';
                                $attributes .= ' data-reserved="' . esc_attr( implode( ',', WPCK_Settings::RESERVED_SLUGS ) ) . '"';
                                $attributes .= ' data-slug-messages="' . esc_attr( (string) wp_json_encode( $messages ) ) . '"';
                        }
                        echo '<div class="wpck-field-control">';
                        echo '<input type="text" class="regular-text"' . $attributes . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every part of $attributes is escaped above.

                        if ( $is_slug ) {
                                echo '<p class="wpck-field-error" id="' . esc_attr( $error_id ) . '" role="status" aria-live="polite" hidden></p>';
                                echo '<p class="wpck-hint" id="' . esc_attr( $hint_id ) . '">' . esc_html( sprintf( /* translators: %s: default login slug. */ __( 'Lowercase letters, numbers, hyphens and underscores. Leave the default to keep /%s.', 'wp-corekit' ), isset( $field['default'] ) ? (string) $field['default'] : '' ) ) . '</p>';
                        } else {
                                echo '<p class="wpck-hint" id="' . esc_attr( $hint_id ) . '">' . esc_html__( 'Lowercase letters, numbers and hyphens only.', 'wp-corekit' ) . '</p>';
                        }
                        echo '</div>';
                        echo '</div>';
                        return;
                }

                if ( 'select' === $field['type'] ) {
                        $options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
                        echo '<div class="wpck-field">';
                        echo '<label class="wpck-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
                        // data-zidan-select upgrades the native dropdown to a searchable listbox;
                        // the native <select> and its <option> values stay, so the Settings API
                        // read on save is unchanged.
                        echo '<div class="wpck-field-control">';
                        echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . ']' ) . '" data-zidan-select>';
                        foreach ( $options as $option ) {
                                $option       = (string) $option;
                                // A choice's label is <field key>_<value>, e.g. snippets_location_admin.
                                $option_copy  = $key . '_' . $option;
                                $option_label = isset( $copy[ $option_copy ] ) ? $copy[ $option_copy ] : ucfirst( str_replace( '_', ' ', $option ) );
                                echo '<option value="' . esc_attr( $option ) . '"' . selected( $option, (string) $value, false ) . '>' . esc_html( $option_label ) . '</option>';
                        }
                        echo '</select>';
                        $hint = isset( $copy[ $key . '_hint' ] ) ? $copy[ $key . '_hint' ] : __( 'Choose where the snippets load. Admin snippets also load on this screen.', 'wp-corekit' );
                        echo '<p class="wpck-hint">' . esc_html( $hint ) . '</p>';
                        echo '</div>';
                        echo '</div>';
                        return;
                }

                if ( 'textarea' === $field['type'] ) {
                        $is_js = isset( $field['sanitize'] ) && 'js' === $field['sanitize'];
                        echo '<div class="wpck-field">';
                        echo '<label class="wpck-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
                        // data-zidan-textarea adds autogrow; the native textarea keeps its name
                        // and value, so the existing kses/js/slug sanitisers are unchanged.
                        echo '<div class="wpck-field-control">';
                        echo '<textarea class="large-text code" id="' . esc_attr( $key ) . '" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . ']' ) . '" rows="6" spellcheck="false" data-zidan-textarea data-zidan-autogrow="true">' . esc_textarea( (string) $value ) . '</textarea>';
                        if ( isset( $field['sanitize'] ) && 'menu_renames' === $field['sanitize'] ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'One menu per line as slug|New label, for example tools.php|Site tools. Only the roles above are affected. Unknown slugs are ignored.', 'wp-corekit' ) . '</p>';
                        } elseif ( isset( $field['sanitize'] ) && 'menu_order' === $field['sanitize'] ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'One menu slug per line, for example index.php. Listed menus move to the top in this order; the rest keep their normal order. Unknown slugs are ignored.', 'wp-corekit' ) . '</p>';
                        } elseif ( isset( $field['sanitize'] ) && 'page_rules' === $field['sanitize'] ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'One rule per line: id:12, slug:contact, type:page, taxonomy:category or term:category/news. Leave it empty to load on every page. Malformed lines are dropped when saved.', 'wp-corekit' ) . '</p>';
                        } elseif ( isset( $field['sanitize'] ) && 'kses' === $field['sanitize'] ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'Printed on the maintenance page. Basic HTML is kept and anything else is removed when saved. Leave it empty for the default sentence.', 'wp-corekit' ) . '</p>';
                        } elseif ( $is_js ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'Printed in a script tag. Use valid JavaScript only; PHP is not allowed.', 'wp-corekit' ) . '</p>';
                        } else {
                                echo '<p class="wpck-hint">' . esc_html__( 'Printed inside a style tag. All HTML tags are stripped when saved.', 'wp-corekit' ) . '</p>';
                        }
                        echo '</div>';
                        echo '</div>';
                        return;
                }

                if ( 'post_types' === $field['type'] ) {
                        $chosen = is_array( $value ) ? array_map( 'strval', $value ) : array();
                        $types  = get_post_types(
                                array(
                                        'public'  => true,
                                        'show_ui' => true,
                                ),
                                'objects'
                        );
                        unset( $types['attachment'] );
                        echo '<fieldset class="wpck-field">';
                        echo '<legend class="wpck-field-label">' . esc_html( $label ) . '</legend>';
                        echo '<div class="wpck-field-control"><div class="wpck-chips">';
                        foreach ( $types as $type ) {
                                $checked = in_array( (string) $type->name, $chosen, true );
                                echo '<label class="wpck-chip' . ( $checked ? ' is-checked' : '' ) . '">';
                                // data-variant="button": the chip renders as a pill button. The
                                // .wpck-chip wrapper and the is-checked class drive admin.js state.
                                echo '<input type="checkbox" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $type->name ) . '"' . checked( true, $checked, false ) . '>';
                                echo '<span>' . esc_html( $type->labels->name ) . '</span>';
                                echo '</label>';
                        }
                        echo '</div>';
                        echo '<p class="wpck-hint">' . esc_html__( 'Choose post types that can be reordered. Only public types with a list screen are shown. Attachments are excluded.', 'wp-corekit' ) . '</p></div>';
                        echo '</fieldset>';
                        return;
                }

                if ( 'taxonomies' === $field['type'] ) {
                        $chosen     = is_array( $value ) ? array_map( 'strval', $value ) : array();
                        $taxonomies = get_taxonomies(
                                array(
                                        'public'  => true,
                                        'show_ui' => true,
                                ),
                                'objects'
                        );
                        echo '<fieldset class="wpck-field">';
                        echo '<legend class="wpck-field-label">' . esc_html( $label ) . '</legend>';
                        echo '<div class="wpck-field-control">';
                        if ( empty( $taxonomies ) ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'No public taxonomies are registered.', 'wp-corekit' ) . '</p>';
                        } else {
                                echo '<div class="wpck-chips">';
                                foreach ( $taxonomies as $taxonomy ) {
                                        $checked = in_array( (string) $taxonomy->name, $chosen, true );
                                        echo '<label class="wpck-chip' . ( $checked ? ' is-checked' : '' ) . '">';
                                        echo '<input type="checkbox" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $taxonomy->name ) . '"' . checked( true, $checked, false ) . '>';
                                        echo '<span>' . esc_html( $taxonomy->labels->name ) . '</span>';
                                        echo '</label>';
                                }
                                echo '</div>';
                                echo '<p class="wpck-hint">' . esc_html__( 'Terms in chosen taxonomies can be reordered. Front-end term queries use the saved order.', 'wp-corekit' ) . '</p>';
                        }
                        echo '</div>';
                        echo '</fieldset>';
                        return;
                }

                if ( 'menus' === $field['type'] ) {
                        $chosen = is_array( $value ) ? array_map( 'strval', $value ) : array();
                        $groups = self::menu_choices();
                        echo '<fieldset class="wpck-field">';
                        echo '<legend class="wpck-field-label">' . esc_html( $label ) . '</legend>';
                        echo '<div class="wpck-field-control">';
                        if ( empty( $groups ) ) {
                                echo '<p class="wpck-hint">' . esc_html__( 'No admin menus were detected for the current user.', 'wp-corekit' ) . '</p>';
                        } else {
                                echo '<div class="wpck-menu-picker">';
                                foreach ( $groups as $parent_slug => $group ) {
                                        $parent_checked = in_array( (string) $parent_slug, $chosen, true );
                                        echo '<details class="wpck-menu-group">';
                                        echo '<summary>' . esc_html( $group['label'] ) . '</summary>';
                                        echo '<div class="wpck-chips">';
                                        echo '<label class="wpck-chip' . ( $parent_checked ? ' is-checked' : '' ) . '">';
                                        echo '<input type="checkbox" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $parent_slug ) . '"' . checked( true, $parent_checked, false ) . '>';
                                        echo '<span>' . esc_html__( 'Entire menu', 'wp-corekit' ) . '</span>';
                                        echo '</label>';
                                        foreach ( $group['children'] as $child_slug => $child_label ) {
                                                $value_key = $parent_slug . '|' . $child_slug;
                                                $checked   = in_array( $value_key, $chosen, true );
                                                echo '<label class="wpck-chip' . ( $checked ? ' is-checked' : '' ) . '">';
                                                echo '<input type="checkbox" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $value_key ) . '"' . checked( true, $checked, false ) . '>';
                                                echo '<span>' . esc_html( $child_label ) . '</span>';
                                                echo '</label>';
                                        }
                                        echo '</div>';
                                        echo '</details>';
                                }
                                echo '</div>';
                                echo '<p class="wpck-hint">' . esc_html__( 'Choose menus to hide for the selected roles. Menus are hidden for display only; direct URLs still require their normal capabilities. The list reflects menus available to your own account.', 'wp-corekit' ) . '</p>';
                        }
                        echo '</div>';
                        echo '</fieldset>';
                        return;
                }

                if ( 'roles' === $field['type'] ) {
                        $chosen = is_array( $value ) ? array_map( 'strval', $value ) : array();
                        $locked = isset( $field['locked_roles'] ) && is_array( $field['locked_roles'] ) ? array_map( 'strval', $field['locked_roles'] ) : array();
                        $filter = isset( $field['locked_roles_filter'] ) ? (string) $field['locked_roles_filter'] : '';

                        // A locked role is one the module refuses to act on unless its documented filter opts in.
                        if ( ! empty( $locked ) && '' !== $filter && apply_filters( $filter, false ) ) {
                                $locked = array();
                        }

                        echo '<fieldset class="wpck-field">';
                        echo '<legend class="wpck-field-label">' . esc_html( $label ) . '</legend>';
                        echo '<div class="wpck-field-control"><div class="wpck-chips">';
                        $locked_names = array();
                        foreach ( wp_roles()->get_names() as $role_slug => $role_name ) {
                                $checked   = in_array( $role_slug, $chosen, true );
                                $is_locked = in_array( (string) $role_slug, $locked, true );
                                if ( $is_locked ) {
                                        $locked_names[] = $role_name;
                                }
                                echo '<label class="wpck-chip' . ( $checked ? ' is-checked' : '' ) . ( $is_locked ? ' is-locked' : '' ) . '">';
                                echo '<input type="checkbox" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $role_slug ) . '"' . checked( true, $checked, false ) . ( $is_locked ? ' disabled' : '' ) . '>';
                                echo '<span>' . esc_html( $role_name ) . '</span>';
                                echo '</label>';

                                // A disabled box is not submitted, so keep an earlier choice instead of dropping it on save.
                                if ( $is_locked && $checked ) {
                                        echo '<input type="hidden" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . '][]' ) . '" value="' . esc_attr( $role_slug ) . '">';
                                }
                        }
                        echo '</div>';
                        if ( isset( $copy[ $key . '_hint' ] ) ) {
                                echo '<p class="wpck-hint">' . esc_html( (string) $copy[ $key . '_hint' ] ) . '</p>';
                        } else {
                                echo '<p class="wpck-hint">' . esc_html__( 'Select the roles this rule applies to. If none are selected, the rule does not run.', 'wp-corekit' ) . '</p>';
                        }

                        if ( ! empty( $locked_names ) ) {
                                echo '<p class="wpck-hint">' . esc_html( sprintf( /* translators: 1: role names, 2: filter name */ __( '%1$s is left out on purpose: hiding menus from that role can lock you out of your own site. To include it, return true from the %2$s filter.', 'wp-corekit' ), implode( ', ', $locked_names ), $filter ) ) . '</p>';
                        }

                        echo '</div>';
                        echo '</fieldset>';
                        return;
                }

                $min = isset( $field['min'] ) ? (int) $field['min'] : 0;
                $max = isset( $field['max'] ) ? (int) $field['max'] : 100;
                echo '<div class="wpck-field">';
                echo '<label class="wpck-field-label" for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
                echo '<div class="wpck-field-control">';
                echo '<input type="number" class="wpck-number" id="' . esc_attr( $key ) . '" name="' . esc_attr( WPCK_Settings::OPTION . '[' . $key . ']' ) . '" value="' . esc_attr( (string) (int) $value ) . '" min="' . esc_attr( (string) $min ) . '" max="' . esc_attr( (string) $max ) . '" step="1" inputmode="numeric" data-zidan-input data-zidan-stepper="true">';
                echo '<p class="wpck-hint">' . esc_html( sprintf( /* translators: 1: minimum, 2: maximum */ __( 'Allowed range: %1$d to %2$d.', 'wp-corekit' ), $min, $max ) ) . '</p>';
                echo '</div>';
                echo '</div>';
        }
}
