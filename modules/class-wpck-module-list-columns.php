<?php
/**
 * Module: List table columns and quick edit.
 *
 * Adds helpful columns (featured image, template, ID, word count, last
 * modified, menu order) to selected public post type list tables and an
 * inline Order field.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * List table column module.
 *
 * @package WPCK
 */
final class WPCK_Module_List_Columns {

        /**
         * Post types with list columns enabled for this request.
         *
         * @var string[]
         */
        private static $types = array();

        /**
         * Prevent a recursive save while updating menu_order from quick edit.
         *
         * @var bool
         */
        private static $saving = false;

        /**
         * Boots the module.
         *
         * @param array<string, mixed> $settings Current settings.
         * @return void
         */
        public static function boot( array $settings ) {
                if ( ! is_admin() ) {
                        return;
                }

                self::$types = self::resolve_types( $settings );

                if ( empty( self::$types ) ) {
                        return;
                }

                add_action( 'quick_edit_custom_box', array( __CLASS__, 'quick_edit_box' ), 10, 2 );

                foreach ( self::$types as $post_type ) {
                        add_filter( 'manage_' . $post_type . '_posts_columns', array( __CLASS__, 'add_columns' ) );
                        add_action( 'manage_' . $post_type . '_posts_custom_column', array( __CLASS__, 'render_columns' ), 10, 2 );
                        add_filter( 'manage_edit-' . $post_type . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
                        add_action( 'save_post_' . $post_type, array( __CLASS__, 'save_quick_edit' ), 10, 3 );
                }

                add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
        }

        /**
         * Post types with columns enabled, from the stored settings and a filter.
         *
         * The settings screen stores one key per post type (`list_columns_post`,
         * `list_columns_page`). Looping every public post type and reading those keys
         * could never match a custom type, so the stored keys are read here and a site
         * that wants a custom post type adds it through `wpck_list_columns_types`,
         * which receives the full map and decides both the type and its value.
         *
         * @return string[]
         */
        public static function types() {
                return self::resolve_types( WPCK_Settings::get() );
        }

        /**
         * Reads the enabled types from a settings array.
         *
         * @param array<string, mixed> $settings Settings to read.
         * @return string[]
         */
        private static function resolve_types( array $settings ) {
                $types = array();
                foreach ( array_keys( WPCK_Settings::schema() ) as $key ) {
                        if ( 0 !== strpos( (string) $key, 'list_columns_' ) ) {
                                continue;
                        }
                        $types[ substr( (string) $key, strlen( 'list_columns_' ) ) ] = ! empty( $settings[ $key ] );
                }

                /**
                 * Filters the post types that get the extra list columns.
                 *
                 * @param array<string, bool> $types Type slug mapped to whether it is on.
                 */
                $types = (array) apply_filters( 'wpck_list_columns_types', $types );

                $out = array();
                foreach ( $types as $type => $on ) {
                        $type = (string) $type;
                        if ( ! empty( $on ) && post_type_exists( $type ) ) {
                                $out[] = $type;
                        }
                }

                return array_values( array_unique( $out ) );
        }

        /**
         * Add columns to the post list table.
         *
         * The Template column is added only for post types that support
         * `page-attributes` (pages and page-like custom types), because page
         * templates do not apply to other types; a featured image applies to all.
         *
         * @param array<string, string> $columns   Existing columns.
         * @param string                $post_type Current post type, when known.
         * @return array<string, string>
         */
        public static function add_columns( $columns, $post_type = '' ) {
                if ( '' === $post_type ) {
                        $screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
                        $post_type = $screen instanceof WP_Screen ? (string) $screen->post_type : '';
                }

                $new = array();
                foreach ( $columns as $key => $title ) {
                        $new[ $key ] = $title;
                        if ( 'title' === $key ) {
                                $new['wpck_featured'] = __( 'Featured image', 'wp-corekit' );
                                if ( '' === $post_type || post_type_supports( $post_type, 'page-attributes' ) ) {
                                        $new['wpck_template'] = __( 'Template', 'wp-corekit' );
                                }
                                $new['wpck_id']         = __( 'ID', 'wp-corekit' );
                                $new['wpck_word_count'] = __( 'Words', 'wp-corekit' );
                                $new['wpck_modified']   = __( 'Modified', 'wp-corekit' );
                                $new['wpck_menu_order'] = __( 'Order', 'wp-corekit' );
                        }
                }
                return $new;
        }

        /**
         * Allow the menu order column to be sorted.
         *
         * @param array<string, string> $columns Sortable columns.
         * @return array<string, string>
         */
        public static function sortable_columns( $columns ) {
                $columns['wpck_menu_order'] = 'menu_order';
                return $columns;
        }

        /**
         * Render custom column content.
         *
         * @param string $column_name Column slug.
         * @param int    $post_id     Post ID.
         * @return void
         */
        public static function render_columns( $column_name, $post_id ) {
                $post = get_post( $post_id );
                if ( ! $post instanceof WP_Post ) {
                        return;
                }

                if ( 'wpck_featured' === $column_name ) {
                        $thumb = get_the_post_thumbnail(
                                $post,
                                array( 48, 48 ),
                                array(
                                        'alt'   => '',
                                        'class' => 'wpck-list-thumb',
                                )
                        );
                        if ( '' === $thumb ) {
                                echo '&mdash;';
                        } else {
                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-built attachment markup.
                                echo $thumb;
                        }
                } elseif ( 'wpck_template' === $column_name ) {
                        echo esc_html( self::template_label( $post ) );
                } elseif ( 'wpck_id' === $column_name ) {
                        echo (int) $post->ID;
                } elseif ( 'wpck_word_count' === $column_name ) {
                        echo (int) str_word_count( wp_strip_all_tags( $post->post_content ) );
                } elseif ( 'wpck_modified' === $column_name ) {
                        echo esc_html( get_the_modified_date( 'Y/m/d g:i a', $post ) );
                } elseif ( 'wpck_menu_order' === $column_name ) {
                        echo '<span class="wpck-menu-order-value">' . (int) $post->menu_order . '</span>';
                }
        }

        /**
         * Human label for a post's page template.
         *
         * Uses the theme's registered template name when the slug matches one and
         * falls back to the raw slug for a template file that is no longer
         * registered, so a stale slug is still visible instead of reading
         * "Default". Escaping happens at output.
         *
         * @param WP_Post $post Post object.
         * @return string
         */
        private static function template_label( $post ) {
                $slug = get_page_template_slug( $post );
                if ( ! is_string( $slug ) || '' === $slug ) {
                        return __( 'Default', 'wp-corekit' );
                }

                $templates = wp_get_theme()->get_page_templates( $post );
                if ( isset( $templates[ $slug ] ) && is_string( $templates[ $slug ] ) && '' !== $templates[ $slug ] ) {
                        return $templates[ $slug ];
                }

                return $slug;
        }

        /**
         * Add the Order field to the quick edit form.
         *
         * @param string $column_name Column being rendered.
         * @param string $post_type   Current post type.
         * @return void
         */
        public static function quick_edit_box( $column_name, $post_type ) {
                if ( 'wpck_menu_order' !== $column_name || ! in_array( $post_type, self::$types, true ) ) {
                        return;
                }
                ?>
                <fieldset class="inline-edit-col-right">
                        <div class="inline-edit-col">
                                <label>
                                        <span class="title"><?php esc_html_e( 'Order', 'wp-corekit' ); ?></span>
                                        <span class="input-text-wrap">
                                                <?php // Only assets/js/quick-edit.js sets this to 1, after it has filled the field from the row. Without it the form submits the initial 0 and the order would be reset by an ordinary Quick Edit. ?>
                                                <input type="hidden" name="wpck_order_edited" value="0">
                                                <input type="number" name="wpck_menu_order" class="wpck-menu-order-input" value="0" min="0" max="9999" step="1">
                                        </span>
                                </label>
                                <p class="description"><?php esc_html_e( 'Lower numbers appear first. Drag handles are available on the Sort Order screen.', 'wp-corekit' ); ?></p>
                        </div>
                </fieldset>
                <?php
        }

        /**
         * Save the quick edit Order field.
         *
         * Core verifies the inline edit nonce before save_post fires; this method
         * verifies it again and requires edit_post for the specific item.
         *
         * @param int     $post_id Post ID.
         * @param WP_Post $post    Post object.
         * @param bool    $update  Whether this is an update.
         * @return void
         */
        public static function save_quick_edit( $post_id, $post, $update ) {
                if ( self::$saving || ! $update || ! defined( 'DOING_AJAX' ) || ! DOING_AJAX ) {
                        return;
                }
                if ( ! isset( $_POST['action'] ) || 'inline-save' !== sanitize_key( wp_unslash( $_POST['action'] ) ) ) {
                        return;
                }
                if ( ! isset( $_POST['_inline_edit'], $_POST['wpck_menu_order'] ) ) {
                        return;
                }
                if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_inline_edit'] ) ), 'inlineeditnonce' ) ) {
                        return;
                }
                if ( ! isset( $_POST['wpck_order_edited'] ) || '1' !== sanitize_key( wp_unslash( $_POST['wpck_order_edited'] ) ) ) {
                        return;
                }
                if ( ! current_user_can( 'edit_post', $post_id ) ) {
                        return;
                }

                $order        = max( 0, min( 9999, absint( wp_unslash( $_POST['wpck_menu_order'] ) ) ) );
                self::$saving = true;
                wp_update_post(
                        array(
                                'ID'         => (int) $post_id,
                                'menu_order' => $order,
                        ),
                        false,
                        true
                );
                self::$saving = false;
        }

        /**
         * Load quick edit glue on enabled list screens only.
         *
         * @param string $hook Current admin page hook.
         * @return void
         */
        public static function enqueue( $hook ) {
                if ( 'edit.php' !== $hook || empty( self::$types ) ) {
                        return;
                }
                $screen = get_current_screen();
                if ( ! $screen || ! in_array( $screen->post_type, self::$types, true ) ) {
                        return;
                }

                wp_enqueue_script( 'wpck-quick-edit', WPCK_URL . 'assets/js/quick-edit.js', array(), WPCK_VERSION, true );
        }
}
