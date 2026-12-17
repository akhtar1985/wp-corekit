<?php
/**
 * Module: move one post or page between sites as a JSON file.
 *
 * Adds an "Export (JSON)" row action to every list the user may edit, and a
 * screen under Tools that exports a chosen item and reads a file back. An import
 * never touches an existing row: it runs in two steps, creates a draft, and the
 * draft it created can be thrown away again for six hours.
 *
 * The rules of the file itself live in `WPCK_Content_Transfer`. This class only
 * moves a request through them: nonce, capability, preview, confirm.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Content transfer module.
 *
 * @package WPCK
 */
final class WPCK_Module_Content_Transfer {

        /** Export request action. */
        const EXPORT_ACTION = 'wpck_export_content';

        /** Import request action. */
        const IMPORT_ACTION = 'wpck_import_content';

        /** Screen under Tools. */
        const PAGE = 'wpck-content-transfer';

        /** Posts offered by the picker on that screen. */
        const PICKER_LIMIT = 200;

        /** Tools screen hook, for the scoped stylesheet. */
        const HOOK = 'tools_page_wpck-content-transfer';

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings (unused: the switch already gated the boot).
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );

                if ( ! class_exists( 'WPCK_Content_Transfer' ) ) {
                        require_once WPCK_DIR . 'includes/class-wpck-content-transfer.php';
                }

                if ( ! is_admin() ) {
                        return;
                }

                // The links below point at admin.php?action=…, which fires admin_action_<action>.
                add_action( 'admin_action_' . self::EXPORT_ACTION, array( __CLASS__, 'handle_export' ) );
                add_action( 'admin_action_' . self::IMPORT_ACTION, array( __CLASS__, 'handle_import' ) );
                add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
                add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
                add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 10, 1 );

                foreach ( array_keys( get_post_types( array( 'public' => true, 'show_ui' => true ), 'objects' ) ) as $type ) {
                        if ( in_array( $type, array( 'revision', 'nav_menu_item', 'attachment' ), true ) ) {
                                continue;
                        }
                        add_filter( $type . '_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
                }
        }

        /**
         * Loads the Settings stylesheet on this screen only.
         *
         * The layout rules the form needs live in admin.css, which is otherwise tied
         * to the Settings page. The handle is registered without printing it, so a
         * screen that already loaded it is not loaded twice.
         *
         * @param string $hook Current admin page hook.
         * @return void
         */
        public static function enqueue( $hook ) {
                if ( self::HOOK !== $hook ) {
                        return;
                }

                if ( ! wp_style_is( 'wpck-admin', 'registered' ) ) {
                        wp_register_style( 'wpck-admin', WPCK_URL . 'assets/css/admin.css', array( 'dashicons' ), WPCK_VERSION . '.6' );
                }

                wp_enqueue_style( 'wpck-admin' );

                // Vendored ZidanForm: the import box uses a dropzone file input.
                // The bootstrap scopes init to .wpck-content-transfer.
                if ( class_exists( 'WPCK_Admin' ) && method_exists( 'WPCK_Admin', 'enqueue_zidan' ) ) {
                        WPCK_Admin::enqueue_zidan();
                }

                wp_enqueue_style(
                        'wpck-zidan-bridge',
                        WPCK_URL . 'assets/css/zidan-bridge.css',
                        array( 'wpck-admin', 'wpck-zidan-theme' ),
                        WPCK_VERSION
                );

                if ( ! wp_script_is( 'wpck-zidan-bootstrap', 'registered' ) ) {
                        wp_register_script(
                                'wpck-zidan-bootstrap',
                                WPCK_URL . 'assets/js/zidan-bootstrap.js',
                                array( 'wpck-zidan-form' ),
                                WPCK_VERSION,
                                true
                        );
                }
                wp_enqueue_script( 'wpck-zidan-bootstrap' );
        }

        /**
         * Adds the Tools screen.
         *
         * @return void
         */
        public static function menu() {
                if ( ! class_exists( 'WPCK_Content_Transfer' ) ) {
                        require_once WPCK_DIR . 'includes/class-wpck-content-transfer.php';
                }

                add_management_page(
                        __( 'Move content', 'wp-corekit' ),
                        __( 'Move content', 'wp-corekit' ),
                        'edit_posts',
                        self::PAGE,
                        array( __CLASS__, 'render_page' )
                );
        }

        /**
         * The address one export uses.
         *
         * The nonce covers the event, not the item: the capability check in
         * can_export() is what decides whether this particular post may leave.
         *
         * @param int $post_id Post ID.
         * @return string
         */
        public static function export_url( $post_id ) {
                return wp_nonce_url(
                        add_query_arg(
                                array(
                                        'action' => self::EXPORT_ACTION,
                                        'post'   => (int) $post_id,
                                ),
                                admin_url( 'admin.php' )
                        ),
                        self::EXPORT_ACTION
                );
        }

        /**
         * Adds "Export (JSON)" to a row the user may edit.
         *
         * @param array<string, string> $actions Row actions.
         * @param WP_Post               $post    Row.
         * @return array<string, string>
         */
        public static function row_action( $actions, $post ) {
                if ( ! is_array( $actions ) || ! $post instanceof WP_Post || ! WPCK_Content_Transfer::can_export( $post ) ) {
                        return $actions;
                }

                $actions[ self::EXPORT_ACTION ] = '<a href="' . esc_url( self::export_url( (int) $post->ID ) ) . '">' . esc_html__( 'Export (JSON)', 'wp-corekit' ) . '</a>';

                return $actions;
        }

        /**
         * Sends one post out as a JSON file.
         *
         * @return void
         */
        public static function handle_export() {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked against the post ID below before anything is read.
                $post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;

                check_admin_referer( self::EXPORT_ACTION );

                $post = get_post( $post_id );
                if ( ! $post instanceof WP_Post ) {
                        wp_die( esc_html__( 'That item is not here any more.', 'wp-corekit' ), 404 );
                }

                if ( ! WPCK_Content_Transfer::can_export( $post ) ) {
                        wp_die( esc_html__( 'You are not allowed to export this item.', 'wp-corekit' ), 403 );
                }

                nocache_headers();
                header( 'Content-Type: application/json; charset=utf-8' );
                header( 'Content-Disposition: attachment; filename=' . WPCK_Content_Transfer::file_name( $post ) );
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() escapes for a download, not for a page; nothing is printed to the document.
                echo wp_json_encode( WPCK_Content_Transfer::payload( $post ), JSON_PRETTY_PRINT );
                exit;
        }

        /**
         * Routes an import request to its step.
         *
         * @return void
         */
        public static function handle_import() {
                check_admin_referer( self::IMPORT_ACTION, '_wpnonce_wpck_content' );

                if ( ! self::may_import() ) {
                        wp_die( esc_html__( 'You are not allowed to import content.', 'wp-corekit' ), 403 );
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce was checked above; this only chooses the step.
                $step = isset( $_POST['wpck_step'] ) ? sanitize_key( wp_unslash( $_POST['wpck_step'] ) ) : 'preview';

                if ( 'cancel' === $step ) {
                        WPCK_Content_Transfer::clear_preview();
                        self::back( 'wpck_content_cancelled=1' );
                }

                if ( 'apply' === $step ) {
                        self::handle_apply();
                }

                if ( 'undo' === $step ) {
                        self::handle_undo();
                }

                self::handle_preview();
        }

        /**
         * Reads the uploaded file and stores it for confirmation.
         *
         * @return void
         */
        private static function handle_preview() {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload fields are validated below; tmp_name must be used verbatim and is checked with is_uploaded_file().
                $file = isset( $_FILES['wpck_content_file'] ) && is_array( $_FILES['wpck_content_file'] ) ? $_FILES['wpck_content_file'] : array();

                if ( empty( $file['tmp_name'] ) || ! isset( $file['error'] ) ) {
                        self::fail( __( 'No import file was chosen.', 'wp-corekit' ), 400 );
                }

                if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
                        self::fail( __( 'The upload did not complete. Try again with a smaller JSON file.', 'wp-corekit' ), 400 );
                }

                // The PHP-provided path is used as-is: sanitising it strips Windows backslashes.
                $path = (string) $file['tmp_name'];
                if ( '' === $path || ! is_uploaded_file( $path ) ) {
                        self::fail( __( 'No import file was chosen.', 'wp-corekit' ), 400 );
                }

                $name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
                if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
                        self::fail( __( 'Import a .json file exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $contents = WPCK_Content_Transfer::read_file( $path );
                if ( is_wp_error( $contents ) ) {
                        $status = 'wpck_content_too_large' === $contents->get_error_code() ? 413 : 400;
                        self::fail( $contents->get_error_message(), $status );
                }

                if ( ! WPCK_Content_Transfer::looks_like_json( $path, $name, $contents ) ) {
                        self::fail( __( 'The import file does not look like content exported from WP CoreKit.', 'wp-corekit' ), 415 );
                }

                $parsed = WPCK_Content_Transfer::parse( json_decode( $contents, true ) );
                if ( is_wp_error( $parsed ) ) {
                        self::fail( $parsed->get_error_message(), 400 );
                }

                WPCK_Content_Transfer::store_preview( $parsed, $name );
                self::back( 'wpck_content_preview=1' );
        }

        /**
         * Creates the draft the previewed file describes.
         *
         * @return void
         */
        private static function handle_apply() {
                $pending = WPCK_Content_Transfer::pending_preview();
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared with the stored token using hash_equals(); never stored.
                $token = isset( $_POST['wpck_token'] ) ? (string) wp_unslash( $_POST['wpck_token'] ) : '';

                if ( empty( $pending ) || ! hash_equals( (string) $pending['token'], $token ) ) {
                        self::fail( __( 'This comparison has expired. Choose the file again.', 'wp-corekit' ), 400 );
                }

                $created = WPCK_Content_Transfer::import( $pending['parsed'] );
                if ( is_wp_error( $created ) ) {
                        self::fail( $created->get_error_message(), 400 );
                }

                WPCK_Content_Transfer::clear_preview();
                self::back( 'wpck_content_imported=1&post=' . (int) $created );
        }

        /**
         * Throws away the draft the last import created.
         *
         * @return void
         */
        private static function handle_undo() {
                if ( ! WPCK_Content_Transfer::undo() ) {
                        self::fail( __( 'There is nothing to undo: the draft is gone, or the copy has expired.', 'wp-corekit' ), 400 );
                }

                self::back( 'wpck_content_undone=1' );
        }

        /**
         * Whether this user may import at all.
         *
         * @return bool
         */
        public static function may_import() {
                return '' !== (string) get_current_user_id() && count( WPCK_Content_Transfer::import_types() ) > 0;
        }

        /**
         * Renders the Tools screen.
         *
         * @return void
         */
        public static function render_page() {
                if ( ! self::may_import() ) {
                        wp_die( esc_html__( 'Sorry, you are not allowed to move content.', 'wp-corekit' ) );
                }

                $pending = WPCK_Content_Transfer::pending_preview();
                $last    = WPCK_Content_Transfer::last_import();
                $action  = admin_url( 'admin.php?action=' . self::IMPORT_ACTION );
                $picker  = self::picker_posts();
                ?>
                <div class="wrap wpck-admin-shell wpck-content-transfer">
                        <h1><?php esc_html_e( 'Move content', 'wp-corekit' ); ?></h1>
                        <p><?php esc_html_e( 'One post or page leaves as a JSON file and arrives here as a draft. An import never edits or deletes an item that is already on the site.', 'wp-corekit' ); ?></p>

                        <?php if ( ! empty( $_GET['wpck_content_imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: chooses a notice for the screen the redirect landed on. ?>
                                <div class="notice notice-success"><p><?php esc_html_e( 'The draft was created. Edit it before you publish: the author, the date, the featured image and any comments stayed on the site it came from.', 'wp-corekit' ); ?></p></div>
                        <?php endif; ?>
                        <?php if ( ! empty( $_GET['wpck_content_undone'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: chooses a notice. ?>
                                <div class="notice notice-success"><p><?php esc_html_e( 'The draft was removed. Nothing else on the site was touched.', 'wp-corekit' ); ?></p></div>
                        <?php endif; ?>
                        <?php if ( ! empty( $_GET['wpck_content_cancelled'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: chooses a notice. ?>
                                <div class="notice notice-info"><p><?php esc_html_e( 'Cancelled. Nothing was created.', 'wp-corekit' ); ?></p></div>
                        <?php endif; ?>

                        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="wpck-inline-form">
                                <input type="hidden" name="action" value="<?php echo esc_attr( self::EXPORT_ACTION ); ?>">
                                <input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( self::EXPORT_ACTION ) ); ?>">
                                <fieldset class="wpck-tools-card">
                                        <legend><?php esc_html_e( 'Export an item', 'wp-corekit' ); ?></legend>
                                        <div class="wpck-export-row">
                                                <select name="post" id="wpck-export-post" data-zidan-select data-zidan-placeholder="<?php esc_attr_e( 'Choose a post or page…', 'wp-corekit' ); ?>">
                                                        <option value=""><?php esc_html_e( 'Choose a post or page…', 'wp-corekit' ); ?></option>
                                                        <?php foreach ( $picker as $item ) : ?>
                                                                <option value="<?php echo esc_attr( (string) $item->ID ); ?>"><?php echo esc_html( self::picker_label( $item ) ); ?></option>
                                                        <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="wpck-btn"><?php esc_html_e( 'Download as JSON', 'wp-corekit' ); ?></button>
                                        </div>
                                        <p class="description"><?php esc_html_e( 'The row action on each list does the same for the item you are looking at.', 'wp-corekit' ); ?></p>
                                </fieldset>
                        </form>

                        <?php if ( $pending ) : ?>
                                <?php self::render_preview( $pending, $action ); ?>
                        <?php else : ?>
                                <form method="post" action="<?php echo esc_url( $action ); ?>" enctype="multipart/form-data" class="wpck-import-form">
                                        <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_content' ); ?>
                                        <input type="hidden" name="wpck_step" value="preview">
                                        <fieldset class="wpck-tools-card">
                                                <legend><?php esc_html_e( 'Import a file', 'wp-corekit' ); ?></legend>
                                                <input type="file" name="wpck_content_file" id="wpck_content_file" accept=".json" required data-zidan-file data-variant="dropzone" data-zidan-max-size="1048576" data-zidan-title="<?php esc_attr_e( 'Choose a file', 'wp-corekit' ); ?>" data-zidan-drop-hint="<?php esc_attr_e( 'or drop it here', 'wp-corekit' ); ?>">
                                                <p><button type="submit" class="wpck-btn wpck-btn-primary"><?php esc_html_e( 'Read the file and show what would be created', 'wp-corekit' ); ?></button></p>
                                        </fieldset>
                                </form>
                        <?php endif; ?>

                        <?php if ( $last ) : ?>
                                <form method="post" action="<?php echo esc_url( $action ); ?>" class="wpck-undo-form wpck-tools-card">
                                        <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_content' ); ?>
                                        <input type="hidden" name="wpck_step" value="undo">
                                        <p class="description">
                                                <?php
                                                echo esc_html(
                                                        sprintf(
                                                                /* translators: 1: draft title, 2: date and time. */
                                                                __( 'The last import created "%1$s" on %2$s. Undo deletes that draft and nothing else.', 'wp-corekit' ),
                                                                '' !== $last['title'] ? $last['title'] : '#' . $last['post_id'],
                                                                date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] )
                                                        )
                                                );
                                                ?>
                                        </p>
                                        <p class="wpck-form-actions"><button type="submit" class="wpck-btn"><?php esc_html_e( 'Delete the draft this import created', 'wp-corekit' ); ?></button> <a href="<?php echo esc_url( get_edit_post_link( (int) $last['post_id'] ) ); ?>"><?php esc_html_e( 'Edit it', 'wp-corekit' ); ?></a></p>
                                </form>
                        <?php endif; ?>
                </div>
                <?php
        }

        /**
         * Shows what the previewed file would create.
         *
         * @param array<string, mixed> $pending Stored preview.
         * @param string               $action  Handler URL.
         * @return void
         */
        private static function render_preview( array $pending, $action ) {
                $parsed = $pending['parsed'];
                $fields = $parsed['fields'];
                $types  = WPCK_Content_Transfer::import_types();
                ?>
                <div class="wpck-import-preview wpck-tools-card">
                        <h2><?php esc_html_e( 'What this file holds', 'wp-corekit' ); ?></h2>
                        <div class="wpck-table-scroll">
                        <table class="widefat striped wpck-data-table">
                                <tbody>
                                        <tr><th scope="row"><?php esc_html_e( 'From', 'wp-corekit' ); ?></th><td><code><?php echo esc_html( $pending['file'] ); ?></code><?php echo ! empty( $parsed['plugin_version'] ) ? ' <span class="description">(WP CoreKit ' . esc_html( $parsed['plugin_version'] ) . ')</span>' : ''; ?></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Kind', 'wp-corekit' ); ?></th><td><strong><?php echo esc_html( isset( $types[ $fields['post_type'] ] ) ? $types[ $fields['post_type'] ] : $fields['post_type'] ); ?></strong></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Title', 'wp-corekit' ); ?></th><td><?php echo '' !== trim( $fields['post_title'] ) ? esc_html( $fields['post_title'] ) : '<em>' . esc_html__( 'no title', 'wp-corekit' ) . '</em>'; ?></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Content', 'wp-corekit' ); ?></th><td><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $fields['post_content'] ), 40 ) ); ?></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Custom fields', 'wp-corekit' ); ?></th><td><?php echo esc_html( self::key_list( array_keys( $parsed['meta'] ) ) ); ?></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Terms found here', 'wp-corekit' ); ?></th><td><?php echo esc_html( self::term_list( $parsed['terms'] ) ); ?></td></tr>
                                        <tr><th scope="row"><?php esc_html_e( 'Becomes', 'wp-corekit' ); ?></th><td><?php esc_html_e( 'A new draft, written by you.', 'wp-corekit' ); ?></td></tr>
                                </tbody>
                        </table>
                        </div>

                        <?php if ( $parsed['meta_refused'] > 0 ) : ?>
                                <p class="description"><?php echo esc_html( sprintf( /* translators: %s: number of fields. */ _n( '%s custom field in the file is not allowed here and will be left out.', '%s custom fields in the file are not allowed here and will be left out.', (int) $parsed['meta_refused'], 'wp-corekit' ), number_format_i18n( (int) $parsed['meta_refused'] ) ) ); ?></p>
                        <?php endif; ?>
                        <?php if ( $parsed['terms_refused'] > 0 ) : ?>
                                <p class="description"><?php echo esc_html( sprintf( /* translators: %s: number of terms. */ _n( '%s term in the file does not exist on this site, so it will be skipped.', '%s terms in the file do not exist on this site, so they will be skipped.', (int) $parsed['terms_refused'], 'wp-corekit' ), number_format_i18n( (int) $parsed['terms_refused'] ) ) ); ?></p>
                        <?php endif; ?>
                        <p class="description"><?php esc_html_e( 'The author, the published date, the featured image and the comments stay on the site the file came from.', 'wp-corekit' ); ?></p>

                        <form method="post" action="<?php echo esc_url( $action ); ?>" class="wpck-import-apply">
                                <?php wp_nonce_field( self::IMPORT_ACTION, '_wpnonce_wpck_content' ); ?>
                                <input type="hidden" name="wpck_step" value="apply">
                                <input type="hidden" name="wpck_token" value="<?php echo esc_attr( $pending['token'] ); ?>">
                                <p class="wpck-form-actions"><button type="submit" class="wpck-btn wpck-btn-primary"><?php esc_html_e( 'Create the draft', 'wp-corekit' ); ?></button> <button type="submit" name="wpck_step" value="cancel" class="wpck-btn"><?php esc_html_e( 'Cancel', 'wp-corekit' ); ?></button></p>
                        </form>
                </div>
                <?php
        }

        /**
         * Posts this user may export, newest first.
         *
         * @return array<int, WP_Post>
         */
        private static function picker_posts() {
                $types = array_keys( WPCK_Content_Transfer::import_types() );

                return get_posts(
                        array(
                                'post_type'        => $types,
                                'post_status'      => 'any',
                                'posts_per_page'   => self::PICKER_LIMIT,
                                'orderby'          => 'post_modified',
                                'order'            => 'DESC',
                                'suppress_filters' => false,
                        )
                );
        }

        /**
         * One option label.
         *
         * @param WP_Post $post Row.
         * @return string
         */
        private static function picker_label( WP_Post $post ) {
                return trim( wp_strip_all_tags( get_the_title( $post ) ) ) . ' (' . $post->post_type . ' #' . (int) $post->ID . ')';
        }

        /**
         * Names a few keys, then counts the rest.
         *
         * @param array<int, string> $keys Key names.
         * @return string
         */
        private static function key_list( array $keys ) {
                if ( empty( $keys ) ) {
                        return __( 'none', 'wp-corekit' );
                }

                $shown = array_slice( $keys, 0, 8 );
                $text  = implode( ', ', $shown );

                if ( count( $keys ) > count( $shown ) ) {
                        $text .= ' ' . sprintf( /* translators: %s: number of keys. */ _n( 'and %s other', 'and %s others', count( $keys ) - count( $shown ), 'wp-corekit' ), number_format_i18n( count( $keys ) - count( $shown ) ) );
                }

                return $text;
        }

        /**
         * Names the taxonomies that matched terms here.
         *
         * @param array<string, array<int, int>> $terms Taxonomy to term IDs.
         * @return string
         */
        private static function term_list( array $terms ) {
                if ( empty( $terms ) ) {
                        return __( 'none', 'wp-corekit' );
                }

                $parts = array();
                foreach ( $terms as $taxonomy => $ids ) {
                        $tax = get_taxonomy( $taxonomy );
                        $parts[] = ( $tax instanceof WP_Taxonomy ? $tax->labels->name : $taxonomy ) . ' (' . count( $ids ) . ')';
                }

                return implode( ', ', $parts );
        }

        /**
         * Shows a status line on the lists this module touches.
         *
         * @return void
         */
        public static function notice() {
                // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: a flag the redirect put on the address of this screen.
                $imported = isset( $_GET['wpck_content_imported'] );
                $undone   = isset( $_GET['wpck_content_undone'] );
                // phpcs:enable

                if ( ! $imported && ! $undone ) {
                        return;
                }

                echo '<div class="notice notice-success is-dismissible"><p>';
                echo $imported ? esc_html__( 'The import created a draft. It is listed where that kind of item is listed.', 'wp-corekit' ) : esc_html__( 'The draft this import created was deleted.', 'wp-corekit' );
                echo '</p></div>';
        }

        /**
         * Returns to the screen with a status flag.
         *
         * @param string $query Query string built from known literals.
         * @return void
         */
        private static function back( $query ) {
                wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . '&' . $query ) );
                exit;
        }

        /**
         * Ends the request with a message and a status code.
         *
         * @param string $message Message.
         * @param int    $status  HTTP status.
         * @return void
         */
        private static function fail( $message, $status ) {
                wp_die( esc_html( $message ), esc_html__( 'Import failed', 'wp-corekit' ), array( 'response' => (int) $status ) );
        }
}
