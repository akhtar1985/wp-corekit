<?php
/**
 * Module: duplicate a category.
 *
 * Adds a "Duplicate" row action on the category list. The copy is created with
 * the same parent, description, colour, icon and image as the source, and every
 * post filed under the source is filed under the copy as well; the source is
 * never changed.
 *
 * Security:
 * - Shown only to users who can create terms in the taxonomy.
 * - The link carries a nonce bound to the source ID, and the action is a POST
 *   form with a submit button, so a page crawler cannot copy every term.
 * - Only one integer is read from the request, cast with absint(), and the row
 *   is re-read and re-checked before anything is written.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Category duplicate module.
 *
 * @package WPCK
 */
final class WPCK_Module_Term_Duplicate {

        const ACTION = 'wpck_duplicate_term';

        /**
         * Term-meta keys copied from the source term to the duplicate.
         *
         * These mirror the keys the term-fields module writes
         * (WPCK_Module_Term_Fields::META_IMAGE, META_COLOUR, META_ICON).
         * Earlier builds listed fictitious keys ('term_color', 'term_image',
         * 'term_image_alt') that no module writes, so image/colour/icon were
         * silently dropped on every duplicate.
         */
        const META_KEYS = array(
                'wpck_term_image',
                'wpck_term_colour',
                'wpck_term_icon',
        );

        /**
         * Suffix for the copy's name, in the site's language.
         */
        const COPY_SUFFIX = ' (Copy)';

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

                add_action( 'admin_action_' . self::ACTION, array( __CLASS__, 'handle' ) );
                add_action( 'admin_notices', array( __CLASS__, 'notice' ) );

                foreach ( self::taxonomies() as $taxonomy ) {
                        add_filter( $taxonomy . '_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
                }
        }

        /**
         * Taxonomies a copy can run on.
         *
         * @return string[]
         */
        public static function taxonomies() {
                return WPCK_Term_Tools::taxonomies( 'term_duplicate' );
        }

        /**
         * Adds the duplicate action to a row.
         *
         * @param array<string, string>    $actions Existing row actions.
         * @param WP_Term|string|int|mixed $term    Term of the row.
         * @return array<string, string>
         */
        public static function row_action( $actions, $term = null ) {
                if ( ! is_array( $actions ) || ! $term instanceof WP_Term ) {
                        return $actions;
                }

                $reason = self::blocked_reason( (int) $term->term_id );
                if ( '' !== $reason ) {
                        return $actions;
                }

                $actions[ self::ACTION ] = '<a href="' . esc_url( wp_nonce_url( self::handler_url( (int) $term->term_id ), WPCK_Term_Tools::nonce_action( 'term_duplicate', 'copy', (int) $term->term_id ) ) ) . '">' . esc_html__( 'Duplicate', 'wp-corekit' ) . '</a>';

                return $actions;
        }

        /**
         * Why a term cannot be duplicated. An empty string means it can.
         *
         * @param int $term_id Term ID.
         * @return string Untranslated reason slug.
         * @internal
         */
        public static function blocked_reason( $term_id ) {
                $term_id = (int) $term_id;
                if ( $term_id <= 0 ) {
                        return 'invalid';
                }

                $term = WPCK_Term_Tools::row( $term_id );
                if ( ! $term instanceof WP_Term ) {
                        return 'invalid';
                }

                $tax = get_taxonomy( $term->taxonomy );
                if ( ! $tax ) {
                        return 'invalid';
                }
                // The list reads the panel's map, so the action has to come from it.
                if ( ! in_array( $term->taxonomy, self::taxonomies(), true ) ) {
                        return 'invalid';
                }
                if ( ! current_user_can( $tax->cap->edit_terms ) ) {
                        return 'capability';
                }
                if ( WPCK_Term_Tools::is_default( $term ) ) {
                        return 'default';
                }

                return '';
        }

        /**
         * One sentence for a blocked reason.
         *
         * @param string $reason Reason slug.
         * @return string
         */
        public static function reason_message( $reason ) {
                switch ( $reason ) {
                        case 'capability':
                                return __( 'You are not allowed to duplicate this term.', 'wp-corekit' );
                        case 'default':
                                return __( 'The default category cannot be duplicated, because a copy would file the new posts.', 'wp-corekit' );
                        default:
                                return __( 'This term cannot be duplicated.', 'wp-corekit' );
                }
        }

        /**
         * Handles both steps: the confirmation (GET) and the copy (POST).
         *
         * @return void
         */
        public static function handle() {
                $term_id = isset( $_GET['term'] ) ? absint( wp_unslash( $_GET['term'] ) ) : 0;

                check_admin_referer( WPCK_Term_Tools::nonce_action( 'term_duplicate', 'copy', $term_id ) );

                $reason = self::blocked_reason( $term_id );
                if ( '' !== $reason ) {
                        wp_die( esc_html( self::reason_message( $reason ) ), 'capability' === $reason ? 403 : 400 );
                }

                $term = WPCK_Term_Tools::row( $term_id );
                if ( ! $term instanceof WP_Term ) {
                        wp_die( esc_html__( 'The term to duplicate does not exist.', 'wp-corekit' ), 404 );
                }

                // Reading the preview is a GET; the copy itself is only made by the POST.
                if ( ! WPCK_Term_Tools::is_post() ) {
                        self::render_confirm( $term );
                } else {
                        self::copy( $term );
                }

                exit;
        }

        /**
         * Prints the confirmation screen.
         *
         * @param WP_Term $term Source term.
         * @return void
         */
        private static function render_confirm( $term ) {
                $tax   = get_taxonomy( $term->taxonomy );
                $label = $tax ? $tax->labels->singular_name : $term->taxonomy;
                $count = (int) $term->count;

                $title = sprintf(
                        /* translators: 1: taxonomy singular label, e.g. Category, 2: term name. */
                        __( 'Duplicate %1$s: %2$s', 'wp-corekit' ),
                        $label,
                        $term->name
                );

                require_once ABSPATH . 'wp-admin/admin-header.php';

                echo '<div class="wrap">';
                echo '<h1>' . esc_html( $title ) . '</h1>';
                echo '<p>' . esc_html(
                        sprintf(
                                /* translators: 1: source term name, 2: the copy's name, 3: number of items. */
                                _n(
                                        '"%1$s" stays as it is. A new term called "%2$s" is created with the same parent, description, colour, icon and image, and the %3$d item filed here is filed under the copy as well.',
                                        '"%1$s" stays as it is. A new term called "%2$s" is created with the same parent, description, colour, icon and image, and the %3$d items filed here are filed under the copy as well.',
                                        $count,
                                        'wp-corekit'
                                ),
                                $term->name,
                                self::copy_name( $term->name ),
                                $count
                        )
                ) . '</p>';

                echo '<form method="post" action="' . esc_url( self::handler_url( (int) $term->term_id ) ) . '">';
                wp_nonce_field( WPCK_Term_Tools::nonce_action( 'term_duplicate', 'copy', (int) $term->term_id ) );
                submit_button( __( 'Create the copy', 'wp-corekit' ), 'primary', 'submit', false );
                echo ' <a class="button" href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . rawurlencode( $term->taxonomy ) ) ) . '">' . esc_html__( 'Cancel', 'wp-corekit' ) . '</a>';
                echo '</form>';
                echo '</div>';

                require_once ABSPATH . 'wp-admin/admin-footer.php';
                exit;
        }

        /**
         * Creates the copy and files the source's items under it.
         *
         * @param WP_Term $term Source term.
         * @return void
         */
        private static function copy( $term ) {
                $args = array(
                        'description' => (string) $term->description,
                        'parent'      => (int) $term->parent,
                );

                $copy = wp_insert_term( self::copy_name( $term->name ), $term->taxonomy, $args );
                $base = admin_url( 'edit-tags.php?taxonomy=' . rawurlencode( $term->taxonomy ) );

                if ( is_wp_error( $copy ) ) {
                        $redirect = add_query_arg(
                                array(
                                        'wpck_copied'        => 0,
                                        'wpck_copy_existing' => 'term_exists' === $copy->get_error_code() ? 1 : 0,
                                ),
                                $base
                        );
                } else {
                        $copy_id = (int) $copy['term_id'];
                        self::copy_meta( (int) $term->term_id, $copy_id );
                        $added    = self::share_items( (int) $term->term_id, $copy_id, $term->taxonomy );
                        $redirect = add_query_arg(
                                array(
                                        'wpck_copied'     => $copy_id,
                                        'wpck_copy_of'    => (int) $term->term_id,
                                        'wpck_copy_items' => $added,
                                ),
                                $base
                        );
                }

                wp_safe_redirect( $redirect );
                exit;
        }

        /**
         * The name for the copy: the source's name plus the suffix.
         *
         * @param string $name Source name.
         * @return string
         */
        public static function copy_name( $name ) {
                return (string) $name . self::COPY_SUFFIX;
        }

        /**
         * Copies the term meta the term editor owns.
         *
         * The keys are an explicit list, so no unrelated row of the source is copied.
         *
         * @param int $source Source term ID.
         * @param int $target Target term ID.
         * @return void
         */
        private static function copy_meta( $source, $target ) {
                foreach ( self::META_KEYS as $key ) {
                        $value = get_term_meta( (int) $source, $key, true );
                        if ( '' === $value || null === $value || array() === $value ) {
                                continue;
                        }
                        update_term_meta( (int) $target, $key, $value );
                }
        }

        /**
         * Files every item of the source under the copy as well.
         *
         * The source keeps its own relationship: a copy is a second place to file
         * the same thing, not a move.
         *
         * @param int    $source   Source term ID.
         * @param int    $target   Copy term ID.
         * @param string $taxonomy Taxonomy both rows live in.
         * @return int Items added.
         */
        private static function share_items( $source, $target, $taxonomy ) {
                $object_ids = get_objects_in_term( (int) $source, $taxonomy );
                $object_ids = is_wp_error( $object_ids ) ? array() : array_unique( array_map( 'intval', (array) $object_ids ) );

                $added = 0;
                foreach ( array_chunk( $object_ids, 50 ) as $batch ) {
                        foreach ( $batch as $object_id ) {
                                if ( ! is_wp_error( wp_set_object_terms( $object_id, array( (int) $target ), $taxonomy, true ) ) ) {
                                        ++$added;
                                }
                        }
                }

                return $added;
        }

        /**
         * Shows the result notice on the list screen.
         *
         * @return void
         */
        public static function notice() {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
                if ( ! isset( $_GET['wpck_copied'] ) ) {
                        return;
                }

                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
                $copied = absint( wp_unslash( $_GET['wpck_copied'] ) );
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
                $items = isset( $_GET['wpck_copy_items'] ) ? absint( wp_unslash( $_GET['wpck_copy_items'] ) ) : 0;
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table or notice parameter; no state is changed.
                $exists = isset( $_GET['wpck_copy_existing'] ) ? (bool) absint( wp_unslash( $_GET['wpck_copy_existing'] ) ) : false;

                if ( $copied < 1 ) {
                        $message = $exists
                                ? __( 'A term with that name already exists, so no copy was made. Rename one of them and try again.', 'wp-corekit' )
                                : __( 'The copy could not be created.', 'wp-corekit' );
                        printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $message ) );

                        return;
                }

                $message = sprintf(
                        /* translators: %d: number of items filed under the copy. */
                        _n( 'The copy was created, and %d item is filed under it as well.', 'The copy was created, and %d items are filed under it as well.', $items, 'wp-corekit' ),
                        $items
                );

                printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $message ) );
        }

        /**
         * Builds the admin action URL for a term.
         *
         * @param int $term_id Term ID.
         * @return string
         */
        private static function handler_url( $term_id ) {
                return add_query_arg(
                        array(
                                'action' => self::ACTION,
                                'term'   => (int) $term_id,
                        ),
                        admin_url( 'admin.php' )
                );
        }
}
