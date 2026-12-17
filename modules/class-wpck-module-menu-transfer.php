<?php
/**
 * Module: export and import navigation menus.
 *
 * Export writes the selected menu, its items and their order to a JSON file.
 * Import builds a new menu from such a file in two steps: the file is read and
 * described first, and nothing is created until the name is confirmed. The
 * menu an import created can be deleted again with one click for a few hours.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Navigation menu export and import module.
 *
 * @package WPCK
 */
final class WPCK_Module_Menu_Transfer {

        /** Export request action. */
        const EXPORT_ACTION = 'wpck_export_menu';

        /** Import request action. */
        const IMPORT_ACTION = 'wpck_import_menu';

        /** How long a previewed file waits for confirmation. */
        const PREVIEW_TTL = HOUR_IN_SECONDS;

        /** How long an imported menu can be removed again. */
        const UNDO_TTL = 6 * HOUR_IN_SECONDS;

        /** Transient name prefix for the file waiting for this user's confirmation. */
        const PREVIEW_KEY = 'wpck_menu_pending_';

        /** Transient name prefix for the menu an import last created. */
        const UNDO_KEY = 'wpck_menu_undo_';

        /** Capability every action needs. Menus are a theme option. */
        const CAPABILITY = 'edit_theme_options';

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings (unused).
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );
                if ( ! class_exists( 'WPCK_Menu_Export' ) ) {
                        require_once WPCK_DIR . 'includes/class-wpck-menu-export.php';
                }
                // Only wp-admin needs this module. is_admin() is checked when the hooks
                // fire rather than here, so a command-line run can exercise them too.
                add_action( 'admin_action_' . self::EXPORT_ACTION, array( __CLASS__, 'handle_export' ) );
                add_action( 'admin_action_' . self::IMPORT_ACTION, array( __CLASS__, 'handle_import' ) );
                add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
                add_action( 'admin_print_scripts-nav-menus.php', array( __CLASS__, 'inject_links' ) );
                // WordPress refuses nav-menus.php outright when the theme says it has no
                // menus, and a site without menus is the one that needs an import most,
                // so the box also prints in the admin footer - on the Dashboard only,
                // the one screen every admin sees, never on every screen.
                add_action( 'admin_print_footer_scripts', array( __CLASS__, 'inject_links' ) );
        }

        /**
         * Adds the Export link and the Import box to the menu management screens.
         *
         * On nav-menus.php the Export link script is printed in the page head; it
         * places the Export link next to core's delete control, the same place the
         * duplicate module puts its button. The admin footer hook prints the import
         * box once: on the menu management screen itself, and - when the theme
         * registers no menu locations and WordPress refuses nav-menus.php - on the
         * Dashboard, the one screen every admin opens. No other admin screen prints
         * anything: showing the box at the bottom of every page read as broken
         * output rather than a fallback.
         *
         * @return void
         */
        public static function inject_links() {
                if ( ! is_admin() || ! current_user_can( self::CAPABILITY ) ) {
                        return;
                }

                // Suppress the import box on the plugin's own settings page: the
                // Export / Import tab there renders the settings export/import panel,
                // and this menu-transfer box would overlap it with unscoped styling.
                $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
                if ( $screen && 'settings_page_wp-corekit' === $screen->id ) {
                        return;
                }

                if ( 'admin_print_scripts-nav-menus.php' === current_filter() ) {
                        self::print_export_link_script();
                        return;
                }

                // admin_print_footer_scripts: the import box, once. The menu screen
                // always gets it; the Dashboard gets it only as the fallback entry
                // point when the theme registers no menu locations and WordPress
                // refuses the menu screen outright.
                $is_nav_menus = $screen && 'nav-menus' === $screen->id;
                $is_fallback  = $screen && 'dashboard' === $screen->id && ! current_theme_supports( 'menus' );
                if ( ! $is_nav_menus && ! $is_fallback ) {
                        return;
                }
                self::render_import_box();
        }

        /**
         * Prints the inline script that places the Export link next to core's
         * delete control on the menu management screen.
         *
         * @return void
         */
        private static function print_export_link_script() {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen parameter; no state is changed here.
                $menu_id = isset( $_GET['menu'] ) ? absint( wp_unslash( $_GET['menu'] ) ) : 0;
                $export  = '';
                if ( $menu_id && wp_get_nav_menu_object( $menu_id ) instanceof WP_Term ) {
                        $export = wp_nonce_url(
                                add_query_arg(
                                        array(
                                                'action' => self::EXPORT_ACTION,
                                                'menu'   => $menu_id,
                                        ),
                                        admin_url( 'admin.php' )
                                ),
                                self::export_nonce( $menu_id )
                        );
                }
                ?>
                <script>
                (function () {
                        var exportUrl = '<?php echo esc_js( $export ); ?>';
                        var exportText = '<?php echo esc_js( __( 'Export Menu', 'wp-corekit' ) ); ?>';
                        document.addEventListener('DOMContentLoaded', function () {
                                if (!exportUrl) { return; }
                                var del = document.querySelector('.menu-delete');
                                if (!del || !del.parentNode) { return; }
                                var link = document.createElement('a');
                                link.href = exportUrl;
                                link.className = 'submitdelete deletion';
                                link.style.marginLeft = '15px';
                                link.textContent = exportText;
                                del.parentNode.insertBefore(link, del.nextSibling);
                        });
                }());
                </script>
                <?php
        }

        /**
         * Prints the Import box under the menus list.
         *
         * @return void
         */
        private static function render_import_box() {
                $pending = self::pending();
                $undo    = self::undoable();
                ?>
                <div class="wpck-menu-transfer" style="margin:24px 0;max-width:820px">
                        <h2><?php esc_html_e( 'Export and import a menu', 'wp-corekit' ); ?></h2>
                        <p><?php esc_html_e( 'Export writes one menu, its items, their order and their children to a JSON file. Import builds a new menu from such a file. It never edits or deletes a menu that is already here, and it does not assign the new menu to a theme location.', 'wp-corekit' ); ?></p>
                        <?php if ( ! current_theme_supports( 'menus' ) ) : ?>
                                <p><em><?php esc_html_e( 'This theme does not register menu locations, so WordPress does not open its menu screens here. An imported menu is still built, and it appears once a theme that uses menus is active.', 'wp-corekit' ); ?></em></p>
                        <?php endif; ?>
                <?php if ( $pending ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?action=' . self::IMPORT_ACTION ) ); ?>">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_menu_import' ); ?>
                                <input type="hidden" name="wpck_step" value="apply">
                                <input type="hidden" name="wpck_token" value="<?php echo esc_attr( (string) $pending['token'] ); ?>">
                                <p><strong><?php esc_html_e( 'The file is ready. Nothing has been created yet.', 'wp-corekit' ); ?></strong></p>
                                <ul style="list-style:disc;margin-left:24px">
                                        <li>
                                                <?php
                                                echo esc_html(
                                                        sprintf(
                                                                /* translators: 1: number of items in the file, 2: menu name in the file. */
                                                                _n( 'The file holds %1$s item from the menu "%2$s".', 'The file holds %1$s items from the menu "%2$s".', (int) $pending['count'], 'wp-corekit' ),
                                                                number_format_i18n( (int) $pending['count'] ),
                                                                (string) $pending['name']
                                                        )
                                                );
                                                ?>
                                        </li>
                                        <li><?php echo esc_html( sprintf( /* translators: %s: file name. */ __( 'File: %s', 'wp-corekit' ), (string) $pending['file'] ) ); ?></li>
                                        <li>
                                                <?php
                                                echo esc_html(
                                                        sprintf(
                                                                /* translators: %s: menu name that will be created. */
                                                                __( 'The new menu will be named "%s". Existing menus are not touched.', 'wp-corekit' ),
                                                                (string) $pending['new_name']
                                                        )
                                                );
                                                ?>
                                        </li>
                                        <?php if ( ! empty( $pending['skipped_text'] ) ) : ?>
                                                <li class="wpck-menu-skipped"><?php echo esc_html( (string) $pending['skipped_text'] ); ?></li>
                                        <?php endif; ?>
                                </ul>
                                <p>
                                        <button type="submit" class="button button-primary"><?php esc_html_e( 'Create the menu', 'wp-corekit' ); ?></button>
                                        <button type="submit" class="button" name="wpck_cancel" value="1"><?php esc_html_e( 'Cancel', 'wp-corekit' ); ?></button>
                                </p>
                        </form>
                <?php else : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?action=' . self::IMPORT_ACTION ) ); ?>" enctype="multipart/form-data">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_menu_import' ); ?>
                                <input type="hidden" name="wpck_step" value="preview">
                                <p>
                                        <label for="wpck_menu_import_file"><?php esc_html_e( 'Menu file to import', 'wp-corekit' ); ?></label>
                                        <input type="file" name="wpck_menu_import_file" id="wpck_menu_import_file" accept=".json,application/json" required>
                                </p>
                                <p><button type="submit" class="button button-secondary"><?php esc_html_e( 'Read the file and show what would be created', 'wp-corekit' ); ?></button></p>
                        </form>
                <?php endif; ?>
                <?php if ( $undo ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?action=' . self::IMPORT_ACTION ) ); ?>">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_menu_import' ); ?>
                                <input type="hidden" name="wpck_step" value="undo">
                                <p>
                                        <?php
                                        echo esc_html(
                                                sprintf(
                                                        /* translators: 1: menu name, 2: date and time of the import. */
                                                        __( 'An import created "%1$s" on %2$s. Deleting it removes that menu and its items only.', 'wp-corekit' ),
                                                        (string) $undo['name'],
                                                        date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $undo['time'] )
                                                )
                                        );
                                        ?>
                                </p>
                                <p><button type="submit" class="button"><?php esc_html_e( 'Delete the imported menu', 'wp-corekit' ); ?></button></p>
                        </form>
                <?php endif; ?>
                </div>
                <?php
        }

        /**
         * Sends the selected menu as a JSON download.
         *
         * @return void
         */
        public static function handle_export() {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is checked on the next line.
                $menu_id = isset( $_GET['menu'] ) ? absint( wp_unslash( $_GET['menu'] ) ) : 0;
                check_admin_referer( self::export_nonce( $menu_id ) );

                if ( ! current_user_can( self::CAPABILITY ) ) {
                        wp_die( esc_html__( 'You are not allowed to export navigation menus.', 'wp-corekit' ), 403 );
                }

                $menu = wp_get_nav_menu_object( $menu_id );
                if ( ! $menu instanceof WP_Term ) {
                        wp_die( esc_html__( 'The requested menu does not exist.', 'wp-corekit' ), 404 );
                }

                $payload = WPCK_Menu_Export::payload( $menu );
                $json    = wp_json_encode( $payload, JSON_PRETTY_PRINT );

                nocache_headers();
                header( 'Content-Type: application/json; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=' . WPCK_Menu_Export::file_name( $menu ) );
                // The body is this plugin's own JSON envelope, written here and not printed
                // on a page, so it is sent as it stands.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- application/json attachment, not a page.
                echo '' === $json ? '{}' : $json;
                exit;
        }

        /**
         * Routes an import request to its step.
         *
         * @return void
         */
        public static function handle_import() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_menu_import' );

                if ( ! current_user_can( self::CAPABILITY ) ) {
                        self::fail( __( 'You are not allowed to import navigation menus.', 'wp-corekit' ), 403 );
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is checked above.
                if ( isset( $_POST['wpck_cancel'] ) ) {
                        self::forget_preview();
                        self::redirect( 'wpck_menu_cancelled=1' );
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is checked above.
                $step = isset( $_POST['wpck_step'] ) ? sanitize_key( wp_unslash( $_POST['wpck_step'] ) ) : 'preview';

                if ( 'apply' === $step ) {
                        self::handle_apply();
                        return;
                }

                if ( 'undo' === $step ) {
                        self::handle_undo();
                        return;
                }

                self::handle_preview();
        }

        /**
         * Reads an uploaded file and stores it for confirmation.
         *
         * @return void
         */
        private static function handle_preview() {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- handle_import() checked the nonce first; the upload fields are validated below, and tmp_name must be used verbatim to pass is_uploaded_file().
                $file = isset( $_FILES['wpck_menu_import_file'] ) && is_array( $_FILES['wpck_menu_import_file'] ) ? $_FILES['wpck_menu_import_file'] : array();
                if ( empty( $file['tmp_name'] ) || ! isset( $file['error'] ) ) {
                        self::fail( __( 'No menu file was uploaded.', 'wp-corekit' ), 400 );
                }

                if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
                        self::fail( __( 'The upload did not complete. Try again with a smaller JSON file.', 'wp-corekit' ), 400 );
                }

                // The PHP-provided temporary path is used as-is: sanitize_text_field() strips
                // Windows backslashes and turns C:\Windows\Temp\file.tmp into C:WindowsTempfile.tmp.
                $file_path = (string) $file['tmp_name'];
                if ( '' === $file_path || ! is_uploaded_file( $file_path ) ) {
                        self::fail( __( 'No menu file was uploaded.', 'wp-corekit' ), 400 );
                }

                $file_name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
                if ( 'json' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
                        self::fail( __( 'Import a .json file exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $data = WPCK_Menu_Export::read_upload( $file_path );
                if ( is_wp_error( $data ) ) {
                        $status = 'wpck_menu_too_large' === $data->get_error_code() ? 413 : 400;
                        self::fail( $data->get_error_message(), $status );
                }

                if ( ! WPCK_Menu_Export::looks_like_json( $file_path, $file_name, $data ) ) {
                        self::fail( __( 'The file does not look like JSON exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $parsed = WPCK_Menu_Export::parse( json_decode( $data, true ) );
                if ( is_wp_error( $parsed ) ) {
                        self::fail( $parsed->get_error_message(), 400 );
                }

                self::store_preview( $parsed, $file_name );
                self::redirect( 'wpck_menu_preview=1' );
        }

        /**
         * Creates the menu from the previewed file.
         *
         * @return void
         */
        private static function handle_apply() {
                $pending = self::pending();
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- handle_import() checked the nonce first; the token is only compared with hash_equals() and never stored.
                $token = isset( $_POST['wpck_token'] ) ? (string) wp_unslash( $_POST['wpck_token'] ) : '';

                if ( empty( $pending ) || ! hash_equals( (string) $pending['token'], $token ) ) {
                        self::fail( __( 'This preview has expired. Upload the file again.', 'wp-corekit' ), 400 );
                }

                $result = WPCK_Menu_Export::import( $pending['parsed'], (string) $pending['suffix'] );
                if ( is_wp_error( $result ) ) {
                        self::fail( $result->get_error_message(), 400 );
                }

                set_transient(
                        self::UNDO_KEY . get_current_user_id(),
                        array(
                                'menu_id' => (int) $result['menu_id'],
                                'name'    => (string) $result['name'],
                                'time'    => time(),
                        ),
                        self::UNDO_TTL
                );
                self::forget_preview();

                wp_safe_redirect(
                        add_query_arg(
                                array(
                                        'action'  => 'edit',
                                        'menu'    => (int) $result['menu_id'],
                                        'wpck_menu_imported' => 1,
                                        'wpck_menu_created'  => (int) $result['created'],
                                        'wpck_menu_attempted' => (int) $result['attempted'],
                                ),
                                admin_url( 'nav-menus.php' )
                        )
                );
                exit;
        }

        /**
         * Deletes the menu the last import created.
         *
         * @return void
         */
        private static function handle_undo() {
                $undo = self::undoable();
                if ( empty( $undo ) ) {
                        self::fail( __( 'There is no recent import to undo.', 'wp-corekit' ), 400 );
                }

                $removed = WPCK_Menu_Export::rollback( (int) $undo['menu_id'] );
                delete_transient( self::UNDO_KEY . get_current_user_id() );
                self::redirect( $removed ? 'wpck_menu_undone=1' : 'wpck_menu_gone=1' );
        }

        /**
         * Shows the result of the last step.
         *
         * @return void
         */
        public static function admin_notice() {
                $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
                if ( ! $screen || 'nav-menus' !== $screen->id ) {
                        return;
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flags; no state is changed.
                $args = wp_unslash( $_GET );
                if ( isset( $args['wpck_menu_imported'] ) ) {
                        $created   = isset( $args['wpck_menu_created'] ) ? absint( $args['wpck_menu_created'] ) : 0;
                        $attempted = isset( $args['wpck_menu_attempted'] ) ? absint( $args['wpck_menu_attempted'] ) : 0;
                        $message   = sprintf(
                                /* translators: 1: number of items created, 2: number of items in the file. */
                                __( 'Menu imported: %1$s of %2$s items created.', 'wp-corekit' ),
                                number_format_i18n( $created ),
                                number_format_i18n( $attempted )
                        );
                        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
                        return;
                }

                if ( isset( $args['wpck_menu_undone'] ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The imported menu was deleted.', 'wp-corekit' ) . '</p></div>';
                        return;
                }

                if ( isset( $args['wpck_menu_gone'] ) ) {
                        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'That menu no longer exists, so there was nothing to delete.', 'wp-corekit' ) . '</p></div>';
                        return;
                }

                if ( isset( $args['wpck_menu_cancelled'] ) ) {
                        echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'The import was cancelled and nothing was created.', 'wp-corekit' ) . '</p></div>';
                        return;
                }

                if ( isset( $args['wpck_menu_preview'] ) ) {
                        echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'The file was read. Check the details below and confirm to create the menu.', 'wp-corekit' ) . '</p></div>';
                }
        }

        /**
         * The file waiting for this user's confirmation.
         *
         * @return array<string, mixed>|null
         */
        private static function pending() {
                $data = get_transient( self::PREVIEW_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || empty( $data['token'] ) || ! isset( $data['parsed'] ) || ! is_array( $data['parsed'] ) ) {
                        return null;
                }
                $data['file']         = isset( $data['file'] ) ? (string) $data['file'] : '';
                $data['name']         = isset( $data['parsed']['name'] ) ? (string) $data['parsed']['name'] : '';
                $data['count']        = isset( $data['parsed']['items'] ) && is_array( $data['parsed']['items'] ) ? count( $data['parsed']['items'] ) : 0;
                $data['skipped_text'] = isset( $data['parsed']['skipped_text'] ) ? (string) $data['parsed']['skipped_text'] : '';
                $data['suffix']       = isset( $data['suffix'] ) ? (string) $data['suffix'] : '';
                $data['new_name']     = WPCK_Menu_Export::unique_name( $data['name'], $data['suffix'] );
                return $data;
        }

        /**
         * Keeps the validated file for the confirmation step.
         *
         * @param array<string, mixed> $parsed    Result of WPCK_Menu_Export::parse().
         * @param string               $file_name Uploaded file name, for display.
         * @return void
         */
        private static function store_preview( array $parsed, $file_name ) {
                $parsed['skipped_text'] = WPCK_Menu_Export::skipped_text( isset( $parsed['skipped'] ) ? (array) $parsed['skipped'] : array() );

                set_transient(
                        self::PREVIEW_KEY . get_current_user_id(),
                        array(
                                'token'  => wp_generate_password( 16, false, false ),
                                'file'   => (string) $file_name,
                                'suffix' => date_i18n( 'Y-m-d' ),
                                'parsed' => $parsed,
                        ),
                        self::PREVIEW_TTL
                );
        }

        /**
         * Drops the stored preview.
         *
         * @return void
         */
        private static function forget_preview() {
                delete_transient( self::PREVIEW_KEY . get_current_user_id() );
        }

        /**
         * The menu the last import created, while it can still be deleted.
         *
         * @return array<string, mixed>|null
         */
        private static function undoable() {
                $data = get_transient( self::UNDO_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || empty( $data['menu_id'] ) ) {
                        return null;
                }
                if ( ! wp_get_nav_menu_object( (int) $data['menu_id'] ) instanceof WP_Term ) {
                        return null;
                }
                $data['time'] = isset( $data['time'] ) ? (int) $data['time'] : time();
                $data['name'] = isset( $data['name'] ) ? (string) $data['name'] : '';
                return $data;
        }

        /**
         * Nonce action for exporting one menu.
         *
         * @param int $menu_id Menu term ID.
         * @return string
         */
        private static function export_nonce( $menu_id ) {
                return self::EXPORT_ACTION . '_' . (int) $menu_id;
        }

        /**
         * Returns to the menus screen with a status flag.
         *
         * @param string $query Query string built from known literals.
         * @return void
         */
        private static function redirect( $query ) {
                wp_safe_redirect( admin_url( 'nav-menus.php?' . $query ) );
                exit;
        }

        /**
         * Ends the request with a message and a status code.
         *
         * @param string $message Message to show.
         * @param int    $status  HTTP status code.
         * @return void
         */
        private static function fail( $message, $status ) {
                wp_die(
                        esc_html( $message ),
                        esc_html__( 'Menu import failed', 'wp-corekit' ),
                        array( 'response' => (int) $status )
                );
        }
}