<?php
/**
 * Module: Export and import settings (JSON).
 *
 * The export carries a small header so an import can tell where the file came
 * from and which layout it uses. The import runs in two steps: the file is read
 * and compared against the current settings first, and nothing is written until
 * the change is confirmed. The settings in place before the import are kept for
 * a few hours so the import can be undone with one click.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Settings export and import module.
 *
 * @package WPCK
 */
final class WPCK_Module_Export_Import {

        /** Export request action. */
        const EXPORT_ACTION = 'wpck_export_settings';

        /** Import request action. */
        const IMPORT_ACTION = 'wpck_import_settings';

        /** Largest accepted import file, in bytes. */
        const MAX_IMPORT_SIZE = 1048576;

        /** Name written into every exported file. */
        const EXPORTER = 'wp-corekit';

        /** File layout version. A file that claims a higher number is refused. */
        const SCHEMA_VERSION = 1;

        /** How long a previewed file waits for confirmation. */
        const PREVIEW_TTL = HOUR_IN_SECONDS;

        /** How long the settings in place before an import can be restored. */
        const BACKUP_TTL = 6 * HOUR_IN_SECONDS;

        /** Transient prefix for the file waiting for this user's confirmation. */
        const PREVIEW_KEY = 'wpck_import_pending_';

        /** Transient prefix for the settings in place before the last import. */
        const BACKUP_KEY = 'wpck_import_backup_';

        /** Rows shown in the comparison table before it is shortened. */
        const MAX_DIFF_ROWS = 200;

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings (unused).
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );
                if ( ! is_admin() ) {
                        return;
                }

                add_action( 'admin_action_' . self::EXPORT_ACTION, array( __CLASS__, 'handle_export' ) );
                add_action( 'admin_action_' . self::IMPORT_ACTION, array( __CLASS__, 'handle_import' ) );
                add_action( 'admin_init', array( __CLASS__, 'register_settings_section' ) );
        }

        /**
         * Adds the Export/Import box to the settings screen.
         *
         * @return void
         */
        public static function register_settings_section() {
                add_action( 'wpck_after_settings_form', array( __CLASS__, 'render_export_import_box' ) );
        }

        /**
         * Renders the Export / Import panel as a 2-column card grid.
         *
         * This is the modern shell version: the left card is Export with a
         * module multi-select (ZidanSelect), the right card is Import with
         * the file upload, preview and undo. Called directly by WPCK_Admin
         * so the panel is always available regardless of the module toggle.
         *
         * @return void
         */
        public static function render_export_import_panel() {
                if ( ! current_user_can( 'manage_options' ) ) {
                        return;
                }

                $export_url = admin_url( 'admin.php?action=' . self::EXPORT_ACTION );
                $import_url = admin_url( 'admin.php?action=' . self::IMPORT_ACTION );
                $pending    = self::pending_preview();
                $backup     = self::stored_backup();
                $modules    = WPCK_Registry::all();
                $copy       = '';
                if ( class_exists( 'WPCK_Admin' ) ) {
                        $m = new ReflectionMethod( 'WPCK_Admin', 'copy' );
                        $m->setAccessible( true );
                        $copy = $m->invoke( null );
                }
                ?>
                <div class="wpck-export-import-grid">

                        <!-- Card 1: Export -->
                        <div class="wpck-ei-card">
                                <h3><?php esc_html_e( 'Export Settings', 'wp-corekit' ); ?></h3>
                                <p class="wpck-ei-sub"><?php esc_html_e( 'Download a JSON copy of your settings. Leave the list empty to export everything, or pick specific modules to export only their keys.', 'wp-corekit' ); ?></p>

                                <form method="post" action="<?php echo esc_url( $export_url ); ?>" class="wpck-export-form">
                                        <?php wp_nonce_field( self::EXPORT_ACTION ); ?>
                                        <div class="wpck-ei-field">
                                                <label for="wpck-export-modules"><?php esc_html_e( 'Modules to export', 'wp-corekit' ); ?></label>
                                                <select id="wpck-export-modules" name="wpck_export_modules[]" class="wpck-select" multiple data-zidan-select data-variant="tags" data-zidan-placeholder="<?php esc_attr_e( 'All modules (leave empty for full export)', 'wp-corekit' ); ?>">
                                                        <?php
                                                        $labels = array();
                                                        foreach ( $modules as $id => $module ) :
                                                                $title = isset( $copy[ $id ]['title'] ) ? $copy[ $id ]['title'] : $id;
                                                                $labels[ $id ] = $title;
                                                        endforeach;
                                                        asort( $labels );
                                                        foreach ( $labels as $id => $title ) :
                                                                ?>
                                                                <option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></option>
                                                        <?php endforeach; ?>
                                                </select>
                                                <p class="wpck-field-hint"><?php esc_html_e( 'The custom login slug is never exported, whichever modules you pick.', 'wp-corekit' ); ?></p>
                                        </div>
                                        <div class="wpck-ei-actions">
                                                <button type="submit" class="wpck-btn wpck-btn-primary"><?php esc_html_e( 'Export JSON', 'wp-corekit' ); ?></button>
                                        </div>
                                </form>
                        </div>

                        <!-- Card 2: Import -->
                        <div class="wpck-ei-card">
                                <h3><?php esc_html_e( 'Import Settings', 'wp-corekit' ); ?></h3>
                                <p class="wpck-ei-sub"><?php esc_html_e( 'Upload a JSON file exported from this plugin. Nothing changes until you confirm on the next step.', 'wp-corekit' ); ?></p>

                                <?php if ( $pending ) : ?>
                                        <?php self::render_preview( $pending, $import_url ); ?>
                                <?php else : ?>
                                        <form method="post" action="<?php echo esc_url( $import_url ); ?>" enctype="multipart/form-data" class="wpck-import-form">
                                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_import' ); ?>
                                                <input type="hidden" name="wpck_step" value="preview">
                                                <div class="wpck-ei-field">
                                                        <label for="wpck_import_file"><?php esc_html_e( 'Settings file', 'wp-corekit' ); ?></label>
                                                        <input type="file" name="wpck_import_file" id="wpck_import_file" accept=".json,application/json" required data-zidan-file data-variant="dropzone" data-zidan-max-size="<?php echo esc_attr( (string) self::MAX_IMPORT_SIZE ); ?>" data-zidan-text-drop="<?php esc_attr_e( 'Drop a .json export here, or click to choose one', 'wp-corekit' ); ?>" data-zidan-text-hint="<?php esc_attr_e( 'Up to 1 MB. The file is read once for a preview and nothing is written until you confirm.', 'wp-corekit' ); ?>">
                                                </div>
                                                <div class="wpck-ei-actions">
                                                        <button type="submit" class="wpck-btn"><?php esc_html_e( 'Read file', 'wp-corekit' ); ?></button>
                                                </div>
                                        </form>
                                <?php endif; ?>

                                <?php if ( $backup ) : ?>
                                        <form method="post" action="<?php echo esc_url( $import_url ); ?>" class="wpck-undo-form" style="margin-top:20px;">
                                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_import' ); ?>
                                                <input type="hidden" name="wpck_step" value="undo">
                                                <p class="wpck-field-hint">
                                                        <?php
                                                        echo esc_html(
                                                                sprintf(
                                                                        /* translators: %s: date and time of the import. */
                                                                        __( 'An import was applied on %s. Undo puts back the settings that were in place before it.', 'wp-corekit' ),
                                                                        date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $backup['time'] )
                                                                )
                                                        );
                                                        ?>
                                                </p>
                                                <div class="wpck-ei-actions">
                                                        <button type="submit" class="wpck-btn"><?php esc_html_e( 'Undo import', 'wp-corekit' ); ?></button>
                                                </div>
                                        </form>
                                <?php endif; ?>
                        </div>

                </div>
                <?php
        }

        /**
         * Renders the Export / Import box (legacy, kept for backward compat).
         *
         * Three states share the box: the plain form, the comparison waiting for a
         * decision, and the undo link after an import has been applied.
         *
         * @return void
         */
        public static function render_export_import_box() {
                if ( ! current_user_can( 'manage_options' ) ) {
                        return;
                }

                $export_url = wp_nonce_url( admin_url( 'admin.php?action=' . self::EXPORT_ACTION ), self::EXPORT_ACTION );
                $import_url = admin_url( 'admin.php?action=' . self::IMPORT_ACTION );
                $pending    = self::pending_preview();
                $backup     = self::stored_backup();
                ?>
                <div class="wpck-tools">
                <p class="wpck-tools-file"><?php esc_html_e( 'The file holds every setting except the custom login slug, which is never written to it. Nothing changes until you confirm on the next step.', 'wp-corekit' ); ?></p>
                <p><a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary"><?php esc_html_e( 'Export settings (JSON)', 'wp-corekit' ); ?></a></p>
                <?php if ( $pending ) : ?>
                        <?php self::render_preview( $pending, $import_url ); ?>
                <?php else : ?>
                        <form method="post" action="<?php echo esc_url( $import_url ); ?>" enctype="multipart/form-data" class="wpck-import-form">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_import' ); ?>
                                <input type="hidden" name="wpck_step" value="preview">
                                <p>
                                        <label for="wpck_import_file"><?php esc_html_e( 'Import settings file', 'wp-corekit' ); ?></label>
                                        <input type="file" name="wpck_import_file" id="wpck_import_file" accept=".json,application/json" required>
                                </p>
                                <p><button type="submit" class="button button-secondary"><?php esc_html_e( 'Read the file and show what changes', 'wp-corekit' ); ?></button></p>
                        </form>
                <?php endif; ?>
                <?php if ( $backup ) : ?>
                        <form method="post" action="<?php echo esc_url( $import_url ); ?>" class="wpck-undo-form">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_import' ); ?>
                                <input type="hidden" name="wpck_step" value="undo">
                                <p class="wpck-tools-file">
                                        <?php
                                        echo esc_html(
                                                sprintf(
                                                        /* translators: %s: date and time of the import. */
                                                        __( 'An import was applied on %s. Undo puts back the settings that were in place before it.', 'wp-corekit' ),
                                                        date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $backup['time'] )
                                                )
                                        );
                                        ?>
                                </p>
                                <p><button type="submit" class="button"><?php esc_html_e( 'Undo the last import', 'wp-corekit' ); ?></button></p>
                        </form>
                <?php endif; ?>
                </div>
                <?php
        }

        /**
         * Renders the comparison for the file waiting for confirmation.
         *
         * @param array<string, mixed> $pending    Stored preview.
         * @param string               $import_url Import handler URL.
         * @return void
         */
        private static function render_preview( array $pending, $import_url ) {
                $rows   = self::diff_rows( $pending['incoming'] );
                $resets = self::reset_rows( $pending['incoming'] );
                $same   = count( $pending['incoming'] ) - count( $rows );
                $shown  = array_slice( $rows, 0, self::MAX_DIFF_ROWS );

                if ( empty( $resets ) ) {
                        $resets_text = __( 'Nothing else: every setting the file does not mention already has its default value.', 'wp-corekit' );
                } else {
                        $resets_text = sprintf(
                                /* translators: %s: number of settings that would go back to their default. */
                                _n( 'Put the %s setting that is not in the file back to its default.', 'Put the %s settings that are not in the file back to their defaults.', count( $resets ), 'wp-corekit' ),
                                number_format_i18n( count( $resets ) )
                        );
                        $resets_text .= ' ' . self::list_labels( $resets, 5 );
                }
                ?>
                <div class="wpck-import-preview">
                <p class="wpck-tools-file">
                        <?php
                        echo esc_html(
                                sprintf(
                                        /* translators: 1: number of settings that change, 2: number of settings in the file that stay the same, 3: file name. */
                                        _n( '%1$s of the %2$s settings in %3$s changes.', '%1$s of the %2$s settings in %3$s change.', count( $rows ), 'wp-corekit' ),
                                        number_format_i18n( count( $rows ) ),
                                        number_format_i18n( count( $pending['incoming'] ) ),
                                        $pending['file']
                                )
                        );
                        ?>
                </p>
                <?php if ( $pending['legacy'] ) : ?>
                        <p class="wpck-tools-file"><?php esc_html_e( 'This file has no header, so it was made by an older version of the plugin. Its settings are read the same way.', 'wp-corekit' ); ?></p>
                <?php endif; ?>
                <?php if ( $pending['unknown'] > 0 ) : ?>
                        <p class="wpck-tools-file">
                                <?php
                                echo esc_html(
                                        sprintf(
                                                /* translators: %s: number of keys in the file that are not settings. */
                                                _n( '%s entry in the file is not a setting and is ignored.', '%s entries in the file are not settings and are ignored.', (int) $pending['unknown'], 'wp-corekit' ),
                                                number_format_i18n( (int) $pending['unknown'] )
                                        )
                                );
                                ?>
                        </p>
                <?php endif; ?>
                <?php if ( empty( $rows ) ) : ?>
                        <p><strong><?php esc_html_e( 'Nothing would change.', 'wp-corekit' ); ?></strong> <?php echo esc_html( sprintf( /* translators: %s: number of settings in the file. */ __( 'All %s settings in the file already have these values.', 'wp-corekit' ), number_format_i18n( count( $pending['incoming'] ) ) ) ); ?></p>
                <?php else : ?>
                        <table class="widefat striped wpck-diff-table">
                                <thead><tr>
                                        <th scope="col"><?php esc_html_e( 'Setting', 'wp-corekit' ); ?></th>
                                        <th scope="col"><?php esc_html_e( 'Now', 'wp-corekit' ); ?></th>
                                        <th scope="col"><?php esc_html_e( 'After import', 'wp-corekit' ); ?></th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ( $shown as $row ) : ?>
                                        <tr>
                                                <td><span class="wpck-diff-label"><?php echo esc_html( $row['label'] ); ?></span> <code><?php echo esc_html( $row['key'] ); ?></code></td>
                                                <td><?php echo esc_html( $row['now'] ); ?></td>
                                                <td><strong><?php echo esc_html( $row['next'] ); ?></strong></td>
                                        </tr>
                                <?php endforeach; ?>
                                </tbody>
                        </table>
                        <?php if ( count( $rows ) > count( $shown ) ) : ?>
                                <p class="wpck-tools-file"><?php echo esc_html( sprintf( /* translators: %s: number of settings not shown. */ __( '%s more settings change and are not listed here.', 'wp-corekit' ), number_format_i18n( count( $rows ) - count( $shown ) ) ) ); ?></p>
                        <?php endif; ?>
                        <?php if ( $same > 0 ) : ?>
                                <p class="wpck-tools-file"><?php echo esc_html( sprintf( /* translators: %s: number of settings that stay the same. */ __( '%s settings in the file already have these values and are not listed.', 'wp-corekit' ), number_format_i18n( $same ) ) ); ?></p>
                        <?php endif; ?>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url( $import_url ); ?>" class="wpck-import-apply">
                        <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_import' ); ?>
                        <input type="hidden" name="wpck_step" value="apply">
                        <input type="hidden" name="wpck_token" value="<?php echo esc_attr( $pending['token'] ); ?>">
                        <fieldset class="wpck-import-modes">
                                <legend><?php esc_html_e( 'What else should happen?', 'wp-corekit' ); ?></legend>
                                <label><input type="radio" name="wpck_mode" value="merge" checked> <?php esc_html_e( 'Leave every setting the file does not mention as it is.', 'wp-corekit' ); ?></label>
                                <label><input type="radio" name="wpck_mode" value="replace"> <?php echo esc_html( $resets_text ); ?></label>
                        </fieldset>
                        <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Apply these changes', 'wp-corekit' ); ?></button> <button type="submit" class="button" name="wpck_cancel" value="1"><?php esc_html_e( 'Cancel', 'wp-corekit' ); ?></button></p>
                </form>
                </div>
                <?php
        }

        /**
         * Builds the exported file contents.
         *
         * @param array<int, string> $modules Optional module IDs to include.
         *                                     Empty = all modules.
         * @return array<string, mixed>
         */
        public static function export_payload( array $modules = array() ) {
                $settings = WPCK_Settings::get();

                // The login slug points at the custom login screen, so never export it by default.
                $secrets  = (array) apply_filters( 'wpck_export_exclude_keys', array() );
                $secrets  = array_unique( array_merge( array( 'login_slug' ), array_map( 'sanitize_key', $secrets ) ) );
                $excluded = array();
                foreach ( $secrets as $key ) {
                        if ( array_key_exists( $key, $settings ) ) {
                                unset( $settings[ $key ] );
                                $excluded[] = $key;
                        }
                }

                // Module filter: when a list is given, keep only the keys that
                // belong to those modules (the enable switch + each field).
                if ( ! empty( $modules ) ) {
                        $registry = WPCK_Registry::all();
                        $keep     = array();
                        foreach ( $modules as $id ) {
                                $id = sanitize_key( $id );
                                if ( isset( $registry[ $id ] ) ) {
                                        $keep[ 'enable_' . $id ] = true;
                                        foreach ( $registry[ $id ]['fields'] as $key => $field ) {
                                                $keep[ $key ] = true;
                                        }
                                }
                        }
                        $filtered = array();
                        foreach ( $settings as $key => $value ) {
                                if ( isset( $keep[ $key ] ) ) {
                                        $filtered[ $key ] = $value;
                                }
                        }
                        $settings = $filtered;
                }

                return array(
                        'plugin'         => self::EXPORTER,
                        'plugin_version' => WPCK_VERSION,
                        'schema_version' => self::SCHEMA_VERSION,
                        'exported_at'    => gmdate( 'c' ),
                        'excluded'       => $excluded,
                        'modules'        => empty( $modules ) ? 'all' : array_map( 'sanitize_key', $modules ),
                        'settings'       => $settings,
                );
        }

        /**
         * Handles the export request and sends the JSON file.
         *
         * @return void
         */
        public static function handle_export() {
                check_admin_referer( self::EXPORT_ACTION );

                if ( ! current_user_can( 'manage_options' ) ) {
                        wp_die( esc_html__( 'You are not allowed to export settings.', 'wp-corekit' ), 403 );
                }

                // Read the optional module filter from the POST form.
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked above.
                $modules = isset( $_POST['wpck_export_modules'] ) ? (array) wp_unslash( $_POST['wpck_export_modules'] ) : array();
                $modules = array_filter( array_map( 'sanitize_key', $modules ) );

                $filename = 'wp-corekit-settings-' . gmdate( 'Y-m-d' ) . '.json';

                nocache_headers();
                header( 'Content-Type: application/json; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=' . $filename );
                echo wp_json_encode( self::export_payload( $modules ), JSON_PRETTY_PRINT );
                exit;
        }

        /**
         * Routes an import request to its step.
         *
         * @return void
         */
        public static function handle_import() {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each step checks its own nonce before touching anything.
                if ( isset( $_POST['wpck_cancel'] ) ) {
                        self::handle_cancel();
                        return;
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each step checks its own nonce before touching anything.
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
         * The file is parsed and validated here, but no setting is written: the
         * comparison is what the user sees next, and applying is a separate request.
         *
         * @return void
         */
        private static function handle_preview() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_import' );

                if ( ! current_user_can( 'manage_options' ) ) {
                        self::fail( __( 'You are not allowed to import settings.', 'wp-corekit' ), 403 );
                }

                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload fields are validated below; tmp_name must be used verbatim and is checked with is_uploaded_file().
                $file = isset( $_FILES['wpck_import_file'] ) && is_array( $_FILES['wpck_import_file'] ) ? $_FILES['wpck_import_file'] : array();
                if ( empty( $file['tmp_name'] ) || ! isset( $file['error'] ) ) {
                        self::fail( __( 'No import file was uploaded.', 'wp-corekit' ), 400 );
                }

                if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
                        self::fail( __( 'The upload did not complete. Try again with a smaller JSON file.', 'wp-corekit' ), 400 );
                }

                // Use the PHP-provided temporary path as-is: sanitize_text_field() strips Windows
                // backslashes and turns C:\Windows\Temp\file.tmp into C:WindowsTempfile.tmp.
                $file_path = (string) $file['tmp_name'];
                if ( '' === $file_path || ! is_uploaded_file( $file_path ) ) {
                        self::fail( __( 'No import file was uploaded.', 'wp-corekit' ), 400 );
                }

                $file_name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
                if ( 'json' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
                        self::fail( __( 'Import a .json file exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $json_data = self::read_uploaded_file( $file_path );
                if ( is_wp_error( $json_data ) ) {
                        $status = 'wpck_import_too_large' === $json_data->get_error_code() ? 413 : 400;
                        self::fail( $json_data->get_error_message(), $status );
                }

                if ( ! self::looks_like_json( $file_path, $file_name, $json_data ) ) {
                        self::fail( __( 'The import file does not look like JSON exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $parsed = self::parse_import( json_decode( $json_data, true ) );
                if ( is_wp_error( $parsed ) ) {
                        self::fail( $parsed->get_error_message(), 400 );
                }

                self::store_preview( $parsed, $file_name );
                self::redirect( 'wpck_import_preview=1' );
        }

        /**
         * Applies the previewed file and keeps the previous settings.
         *
         * @return void
         */
        private static function handle_apply() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_import' );

                if ( ! current_user_can( 'manage_options' ) ) {
                        self::fail( __( 'You are not allowed to import settings.', 'wp-corekit' ), 403 );
                }

                $pending = self::pending_preview();
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared with the stored token using hash_equals(); the value is never stored.
                $token = isset( $_POST['wpck_token'] ) ? (string) wp_unslash( $_POST['wpck_token'] ) : '';
                if ( empty( $pending ) || ! hash_equals( (string) $pending['token'], $token ) ) {
                        self::fail( __( 'This comparison has expired. Upload the file again.', 'wp-corekit' ), 400 );
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is checked above.
                $mode = isset( $_POST['wpck_mode'] ) ? sanitize_key( wp_unslash( $_POST['wpck_mode'] ) ) : 'merge';
                $mode = ( 'replace' === $mode ) ? 'replace' : 'merge';

                // Read the bodies before the write: the settings write empties those keys.
                $snippets_before = class_exists( 'WPCK_Snippets' ) ? WPCK_Snippets::all() : array();
                $result          = self::apply_import( $pending['incoming'], $mode );

                self::store_backup( $result['before'], $snippets_before );
                delete_transient( self::PREVIEW_KEY . get_current_user_id() );
                self::redirect( 'wpck_imported=1' );
        }

        /**
         * Drops a preview without changing any setting.
         *
         * @return void
         */
        private static function handle_cancel() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_import' );

                if ( ! current_user_can( 'manage_options' ) ) {
                        self::fail( __( 'You are not allowed to import settings.', 'wp-corekit' ), 403 );
                }

                delete_transient( self::PREVIEW_KEY . get_current_user_id() );
                self::redirect( 'wpck_import_cancelled=1' );
        }

        /**
         * Puts back the settings that were in place before the last import.
         *
         * @return void
         */
        private static function handle_undo() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_import' );

                if ( ! current_user_can( 'manage_options' ) ) {
                        self::fail( __( 'You are not allowed to import settings.', 'wp-corekit' ), 403 );
                }

                if ( ! self::restore_backup() ) {
                        self::fail( __( 'There is nothing to undo: the copy is gone or has expired.', 'wp-corekit' ), 400 );
                }

                self::redirect( 'wpck_import_undone=1' );
        }

        /**
         * Validates a decoded file and returns the settings it may change.
         *
         * Envelope files are checked for the plugin name, the layout version and a
         * settings object. A bare object is still accepted because files exported
         * before the header existed have that shape.
         *
         * @param mixed $data Decoded JSON.
         * @return array<string, mixed>|WP_Error
         */
        public static function parse_import( $data ) {
                if ( ! is_array( $data ) ) {
                        return new WP_Error( 'wpck_import_format', __( 'This file does not contain a settings object.', 'wp-corekit' ) );
                }

                $legacy      = true;
                $schema      = 0;
                $version     = '';
                $exported_at = '';
                $settings    = $data;

                if ( isset( $data['settings'] ) ) {
                        $legacy = false;

                        if ( ! isset( $data['plugin'] ) || self::EXPORTER !== $data['plugin'] ) {
                                return new WP_Error( 'wpck_import_plugin', __( 'This file was not exported by WP CoreKit.', 'wp-corekit' ) );
                        }

                        $schema = isset( $data['schema_version'] ) ? absint( $data['schema_version'] ) : 0;
                        if ( $schema > self::SCHEMA_VERSION ) {
                                return new WP_Error(
                                        'wpck_import_schema',
                                        sprintf(
                                                /* translators: 1: layout version of the file, 2: layout version this site understands. */
                                                __( 'This file uses layout %1$s, which is newer than the layout this version of the plugin understands (%2$s). Update WP CoreKit first.', 'wp-corekit' ),
                                                number_format_i18n( $schema ),
                                                number_format_i18n( self::SCHEMA_VERSION )
                                        )
                                );
                        }

                        if ( ! is_array( $data['settings'] ) ) {
                                return new WP_Error( 'wpck_import_format', __( 'The settings part of this file is not an object.', 'wp-corekit' ) );
                        }

                        $settings    = $data['settings'];
                        $version     = isset( $data['plugin_version'] ) ? (string) $data['plugin_version'] : '';
                        $exported_at = isset( $data['exported_at'] ) ? (string) $data['exported_at'] : '';
                }

                $known   = array_intersect_key( $settings, WPCK_Settings::schema() );
                $unknown = count( $settings ) - count( $known );
                if ( empty( $known ) ) {
                        return new WP_Error( 'wpck_import_empty', __( 'None of the keys in this file belong to WP CoreKit settings.', 'wp-corekit' ) );
                }

                // Validate each supplied value the same way the settings screen does, so the
                // comparison shows the value that would actually be stored.
                $clean    = WPCK_Settings::sanitize( array_merge( WPCK_Settings::defaults(), $known ) );
                $incoming = array_intersect_key( $clean, $known );

                return array(
                        'incoming'       => $incoming,
                        'unknown'        => $unknown,
                        'legacy'         => $legacy,
                        'schema_version' => $schema,
                        'plugin_version' => $version,
                        'exported_at'    => $exported_at,
                );
        }

        /**
         * Lists the settings a file would change.
         *
         * @param array<string, mixed> $incoming Validated values from the file.
         * @return array<int, array<string, string>>
         */
        public static function diff_rows( array $incoming ) {
                $current = WPCK_Settings::get();
                $labels  = self::labels();
                $rows    = array();

                foreach ( $incoming as $key => $next ) {
                        $now = array_key_exists( $key, $current ) ? $current[ $key ] : null;
                        if ( $now === $next ) {
                                continue;
                        }
                        $rows[] = array(
                                'key'   => (string) $key,
                                'label' => isset( $labels[ $key ] ) ? (string) $labels[ $key ] : (string) $key,
                                'now'   => self::format_value( $key, $now ),
                                'next'  => self::format_value( $key, $next ),
                        );
                }

                return $rows;
        }

        /**
         * Lists the settings the reset mode would change without the file mentioning them.
         *
         * @param array<string, mixed> $incoming Validated values from the file.
         * @return array<int, array<string, string>>
         */
        public static function reset_rows( array $incoming ) {
                $current  = WPCK_Settings::get();
                $defaults = WPCK_Settings::defaults();
                $labels   = self::labels();
                $rows     = array();

                foreach ( $defaults as $key => $default ) {
                        if ( array_key_exists( $key, $incoming ) || ! array_key_exists( $key, $current ) ) {
                                continue;
                        }
                        if ( $current[ $key ] === $default ) {
                                continue;
                        }
                        $rows[] = array(
                                'key'   => (string) $key,
                                'label' => isset( $labels[ $key ] ) ? (string) $labels[ $key ] : (string) $key,
                                'now'   => self::format_value( $key, $current[ $key ] ),
                                'next'  => self::format_value( $key, $default ),
                        );
                }

                return $rows;
        }

        /**
         * Joins a few row labels for the reset option.
         *
         * @param array<int, array<string, string>> $rows  Rows from reset_rows().
         * @param int                               $limit How many labels to name.
         * @return string
         */
        private static function list_labels( array $rows, $limit ) {
                if ( empty( $rows ) ) {
                        return '';
                }

                $names = array();
                foreach ( array_slice( $rows, 0, $limit ) as $row ) {
                        $names[] = $row['label'];
                }

                $rest = count( $rows ) - count( $names );
                if ( $rest > 0 ) {
                        $names[] = sprintf(
                                /* translators: %s: number of settings that are not named. */
                                _n( '%s other', '%s others', $rest, 'wp-corekit' ),
                                number_format_i18n( $rest )
                        );
                }

                return implode( ', ', $names );
        }

        /**
         * Writes the file's settings over the current ones.
         *
         * @param array<string, mixed> $incoming Validated values from the file.
         * @param string               $mode     'merge' keeps settings the file does not mention, 'replace' resets them to their defaults.
         * @return array{before: array<string, mixed>, after: array<string, mixed>}
         */
        public static function apply_import( array $incoming, $mode ) {
                $before = get_option( WPCK_Settings::OPTION, array() );
                $before = is_array( $before ) ? $before : array();
                $base   = ( 'replace' === $mode ) ? WPCK_Settings::defaults() : WPCK_Settings::get();
                $clean  = WPCK_Settings::sanitize( array_merge( $base, $incoming ) );

                update_option( WPCK_Settings::OPTION, $clean );

                return array(
                        'before' => $before,
                        'after'  => $clean,
                );
        }

        /**
         * Restores the settings stored before the last import.
         *
         * @return bool True when a copy was found and restored.
         */
        public static function restore_backup() {
                $backup = self::stored_backup();
                if ( empty( $backup ) ) {
                        return false;
                }

                update_option( WPCK_Settings::OPTION, $backup['settings'] );

                // The snippet bodies live in their own option, so the undo has to put them
                // back too, and after the settings write, which blanks those keys.
                if ( class_exists( 'WPCK_Snippets' ) ) {
                        WPCK_Snippets::restore( $backup['snippets'] );
                }

                delete_transient( self::BACKUP_KEY . get_current_user_id() );

                return true;
        }

        /**
         * Reads the preview waiting for this user.
         *
         * @return array<string, mixed>|null
         */
        private static function pending_preview() {
                $data = get_transient( self::PREVIEW_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || empty( $data['token'] ) || empty( $data['incoming'] ) || ! is_array( $data['incoming'] ) ) {
                        return null;
                }

                $data['unknown'] = isset( $data['unknown'] ) ? (int) $data['unknown'] : 0;
                $data['legacy']  = ! empty( $data['legacy'] );
                $data['file']    = isset( $data['file'] ) ? (string) $data['file'] : '';

                return $data;
        }

        /**
         * Stores the validated file for the confirmation step.
         *
         * @param array<string, mixed> $parsed    Result of parse_import().
         * @param string               $file_name Uploaded file name, for display.
         * @return string The token the confirmation form must send back.
         */
        private static function store_preview( array $parsed, $file_name ) {
                $token = wp_generate_password( 16, false, false );
                set_transient(
                        self::PREVIEW_KEY . get_current_user_id(),
                        array(
                                'token'    => $token,
                                'file'     => (string) $file_name,
                                'incoming' => $parsed['incoming'],
                                'unknown'  => (int) $parsed['unknown'],
                                'legacy'   => (bool) $parsed['legacy'],
                        ),
                        self::PREVIEW_TTL
                );

                return $token;
        }

        /**
         * Reads the settings copy kept for the undo step.
         *
         * @return array<string, mixed>|null
         */
        private static function stored_backup() {
                $data = get_transient( self::BACKUP_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
                        return null;
                }

                $data['time']     = isset( $data['time'] ) ? (int) $data['time'] : time();
                $data['snippets'] = isset( $data['snippets'] ) && is_array( $data['snippets'] ) ? $data['snippets'] : array();

                return $data;
        }

        /**
         * Keeps the settings that were in place before an import.
         *
         * @param array<string, mixed>  $before   The raw option value.
         * @param array<string, string> $snippets The bodies as they were before the write.
         * @return void
         */
        private static function store_backup( array $before, array $snippets = array() ) {
                set_transient(
                        self::BACKUP_KEY . get_current_user_id(),
                        array(
                                'time'     => time(),
                                'settings' => $before,
                                'snippets' => $snippets,
                        ),
                        self::BACKUP_TTL
                );
        }

        /**
         * Returns to the settings screen with a status flag.
         *
         * @param string $query Query string, already built from known literals.
         * @return void
         */
        private static function redirect( $query ) {
                wp_safe_redirect( admin_url( 'options-general.php?page=' . WPCK_Admin::PAGE . '&' . $query ) );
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
                        esc_html__( 'Import failed', 'wp-corekit' ),
                        array( 'response' => (int) $status )
                );
        }

        /**
         * Labels the settings screen uses, when it is loaded.
         *
         * @return array<string, string>
         */
        private static function labels() {
                if ( class_exists( 'WPCK_Admin' ) && method_exists( 'WPCK_Admin', 'field_labels' ) ) {
                        return (array) WPCK_Admin::field_labels();
                }

                return array();
        }

        /**
         * Shortens a stored value for the comparison table.
         *
         * @param string $key   Setting key, used to read switches as On/Off.
         * @param mixed  $value Stored or incoming value.
         * @return string
         */
        private static function format_value( $key, $value ) {
                if ( 0 === strpos( (string) $key, 'enable_' ) ) {
                        return ! empty( $value ) ? __( 'On', 'wp-corekit' ) : __( 'Off', 'wp-corekit' );
                }

                if ( is_bool( $value ) ) {
                        return $value ? __( 'On', 'wp-corekit' ) : __( 'Off', 'wp-corekit' );
                }

                if ( is_array( $value ) ) {
                        $value = implode( ', ', array_map( 'strval', $value ) );
                }

                $text = is_scalar( $value ) ? (string) $value : '';
                $text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
                if ( '' === $text ) {
                        return '—';
                }

                if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 70 ) {
                        return mb_substr( $text, 0, 67 ) . '...';
                }
                if ( ! function_exists( 'mb_strlen' ) && strlen( $text ) > 70 ) {
                        return substr( $text, 0, 67 ) . '...';
                }

                return $text;
        }

        /**
         * Reads an uploaded settings file, bounded by the import limit.
         *
         * The read asks for one byte more than the limit. That is how a file which grew
         * between the size check and the read is still caught, and it caps memory at the
         * limit either way instead of trusting a number read earlier.
         *
         * @param string $file_path Local upload path.
         * @return string|WP_Error File contents, or an error carrying a message for the user.
         */
        private static function read_uploaded_file( $file_path ) {
                $size = filesize( $file_path );
                if ( false === $size || 0 === $size ) {
                        return new WP_Error( 'wpck_import_empty_file', __( 'The import file is empty.', 'wp-corekit' ) );
                }

                if ( $size > self::MAX_IMPORT_SIZE ) {
                        return new WP_Error( 'wpck_import_too_large', __( 'The import file is larger than the 1 MB limit.', 'wp-corekit' ) );
                }

                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a validated local upload temporary file; no remote URL is involved.
                $json_data = file_get_contents( $file_path, false, null, 0, self::MAX_IMPORT_SIZE + 1 );
                if ( false === $json_data ) {
                        return new WP_Error( 'wpck_import_unreadable', __( 'The import file could not be read.', 'wp-corekit' ) );
                }

                if ( strlen( $json_data ) > self::MAX_IMPORT_SIZE ) {
                        return new WP_Error( 'wpck_import_too_large', __( 'The import file is larger than the 1 MB limit.', 'wp-corekit' ) );
                }

                return $json_data;
        }

        /**
         * Whether an uploaded file is JSON.
         *
         * WordPress's own check settles it when it recognises the pair as JSON, which also
         * covers a UTF-8 byte order mark. Otherwise the first meaningful byte decides: a
         * .json name and a .json extension are not evidence, and a rename must not get a
         * binary file as far as the parser. Servers label real JSON as text/plain or
         * application/octet-stream often enough that the detected type alone is not enough.
         *
         * @param string $file_path Local upload path.
         * @param string $file_name Original file name from the upload.
         * @param string $data      File contents already read.
         * @return bool
         */
        private static function looks_like_json( $file_path, $file_name, $data ) {
                if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
                        $checked = wp_check_filetype_and_ext( $file_path, $file_name, array( 'json' => 'application/json' ) );
                        if ( is_array( $checked ) && isset( $checked['ext'] ) && 'json' === $checked['ext'] ) {
                                return true;
                        }
                }

                $head = ltrim( (string) $data, " \t\n\r\0\x0B\xEF\xBB\xBF" );

                return '' !== $head && ( '{' === $head[0] || '[' === $head[0] );
        }
}
