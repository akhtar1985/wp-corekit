<?php
/**
 * Shared content manager service.
 *
 * Provides read-only ACF field discovery and core list-table columns for the
 * post types that the content managers support. The core list screens are the
 * only list implementation; the old custom tables have been retired.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Content manager service.
 *
 * @package WPCK
 */
final class WPCK_Content_Manager {

        /**
         * ACF columns a user sees without opening Screen Options.
         */
        const MAX_ACF_COLUMNS = 4;

        /**
         * Upper bound for registered columns and for the `wpck_acf_columns` filter.
         */
        const MAX_ACF_COLUMNS_LIMIT = 10;

        /**
         * Column key prefix.
         */
        const COLUMN_PREFIX = 'wpck_acf_';

        /**
         * Maximum number of ACF fields that become list filters.
         */
        const MAX_ACF_FILTERS = 3;

        /**
         * Query argument prefix for one ACF filter.
         */
        const FILTER_PREFIX = 'wpck_acf_filter_';

        /**
         * Character budget for one text cell, including any count suffix.
         */
        const CELL_LENGTH = 60;

        /**
         * Post types registered for this request.
         *
         * @var array<string, bool>
         */
        private static $types = array();

        /**
         * Cached field definitions, keyed by post type.
         *
         * @var array<string, array<string, array<string, mixed>>>
         */
        private static $fields = array();

        /**
         * Field names Screen Options hides by default, keyed by post type.
         *
         * @var array<string, string[]>
         */
        private static $default_hidden = array();

        /**
         * Cached completion results, keyed by post ID.
         *
         * @var array<int, array<string, mixed>>
         */
        private static $completion = array();

        /**
         * Whether the list screen caches have already been primed for this request.
         *
         * @var bool
         */
        private static $primed = false;

        /**
         * Registers native list columns for the given post types.
         *
         * @param string[] $post_types Post type names.
         * @return void
         */
        public static function boot( array $post_types ) {
                if ( ! is_admin() ) {
                        return;
                }

                foreach ( $post_types as $post_type ) {
                        $post_type = sanitize_key( (string) $post_type );
                        if ( '' === $post_type ) {
                                continue;
                        }
                        self::$types[ $post_type ] = true;
                        add_filter( 'manage_' . $post_type . '_posts_columns', array( __CLASS__, 'add_columns' ) );
                        add_action( 'manage_' . $post_type . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
                }

                if ( ! empty( self::$types ) ) {
                        add_filter( 'default_hidden_columns', array( __CLASS__, 'add_default_hidden' ), 10, 2 );
                        add_action( 'restrict_manage_posts', array( __CLASS__, 'render_filters' ), 10, 2 );
                        add_action( 'pre_get_posts', array( __CLASS__, 'filter_posts' ) );
                }

                add_filter( 'the_posts', array( __CLASS__, 'prime_cache' ), 10, 2 );
        }

        /**
         * Loads every value the page will show in one pass.
         *
         * Rows are rendered one cell at a time, so without this each cell would ask
         * the database again: a relationship cell for one query, a taxonomy cell for
         * another, and so on down the list. This runs once on the list screen's main
         * query and warms the post, term and user caches for the whole page, so the
         * renderers that follow read from memory. Four queries per screen whatever
         * the row count.
         *
         * @param array<int, mixed> $posts Query results.
         * @param WP_Query          $query The query those results belong to.
         * @return array<int, mixed>
         */
        public static function prime_cache( $posts, $query ) {
                if ( self::$primed || ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
                        return $posts;
                }

                if ( ! function_exists( 'get_field' ) || ! is_array( $posts ) || empty( $posts ) ) {
                        return $posts;
                }

                $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
                if ( ! $screen || 'edit' !== $screen->base ) {
                        return $posts;
                }

                $post_type = isset( $query->query_vars['post_type'] ) ? $query->query_vars['post_type'] : 'post';
                $post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
                $post_type = '' !== $post_type ? $post_type : 'post';
                if ( ! isset( self::$types[ $post_type ] ) ) {
                        return $posts;
                }

                $selected = self::selected_fields( $post_type );
                if ( empty( $selected ) ) {
                        return $posts;
                }

                self::$primed = true;

                $row_ids = array();
                foreach ( $posts as $post ) {
                        if ( $post instanceof WP_Post ) {
                                $row_ids[] = (int) $post->ID;
                        }
                }
                if ( empty( $row_ids ) ) {
                        return $posts;
                }

                update_meta_cache( 'post', $row_ids );

                $post_ids       = array();
                $term_ids       = array();
                $user_ids       = array();
                $attachment_ids = array();
                $subtypes       = array();

                foreach ( $row_ids as $post_id ) {
                        foreach ( $selected as $name => $field ) {
                                $value = get_field( $name, $post_id, false );
                                if ( ! self::is_present( $value ) ) {
                                        continue;
                                }

                                $type = (string) $field['type'];
                                if ( 'taxonomy' === $type && '' !== $field['taxonomy'] ) {
                                        $subtypes[ $field['taxonomy'] ] = true;
                                }

                                if ( 'user' === $type ) {
                                        foreach ( (array) $value as $item ) {
                                                if ( is_numeric( $item ) ) {
                                                        $user_ids[] = (int) $item;
                                                }
                                        }
                                        continue;
                                }

                                if ( 'image' === $type || 'file' === $type || 'gallery' === $type ) {
                                        foreach ( (array) $value as $item ) {
                                                if ( is_numeric( $item ) ) {
                                                        $attachment_ids[] = (int) $item;
                                                }
                                        }
                                        continue;
                                }

                                foreach ( (array) $value as $item ) {
                                        if ( ! is_numeric( $item ) ) {
                                                continue;
                                        }
                                        if ( 'taxonomy' === $type ) {
                                                $term_ids[] = (int) $item;
                                        } elseif ( 'post_object' === $type || 'page_link' === $type || 'relationship' === $type ) {
                                                $post_ids[] = (int) $item;
                                        }
                                }
                        }
                }

                $post_ids       = array_values( array_unique( array_filter( $post_ids ) ) );
                $term_ids       = array_values( array_unique( array_filter( $term_ids ) ) );
                $user_ids       = array_values( array_unique( array_filter( $user_ids ) ) );
                $attachment_ids = array_values( array_unique( array_filter( $attachment_ids ) ) );

                if ( ! empty( $post_ids ) ) {
                        get_posts(
                                array(
                                        'post__in'               => $post_ids,
                                        'post_type'              => 'any',
                                        'post_status'            => 'any',
                                        'posts_per_page'         => count( $post_ids ),
                                        'orderby'                => 'post__in',
                                        'no_found_rows'          => true,
                                        'update_post_term_cache' => false,
                                )
                        );
                }

                if ( ! empty( $attachment_ids ) ) {
                        // Attachments are not matched by `post_type => 'any'`, so a gallery
                        // needs its own warm-up or every thumbnail would query again.
                        update_meta_cache( 'post', $attachment_ids );
                        get_posts(
                                array(
                                        'post__in'               => $attachment_ids,
                                        'post_type'              => 'attachment',
                                        'post_status'            => 'inherit',
                                        'posts_per_page'         => count( $attachment_ids ),
                                        'orderby'                => 'post__in',
                                        'no_found_rows'          => true,
                                        'update_post_term_cache' => false,
                                )
                        );
                }

                if ( ! empty( $user_ids ) && function_exists( 'cache_users' ) ) {
                        cache_users( $user_ids );
                }

                if ( ! empty( $term_ids ) ) {
                        foreach ( array_keys( $subtypes ) as $taxonomy ) {
                                get_terms(
                                        array(
                                                'taxonomy'   => $taxonomy,
                                                'include'    => $term_ids,
                                                'hide_empty' => false,
                                        )
                                );
                        }
                }

                return $posts;
        }

        /**
         * Adds the configured ACF fields after the title column.
         *
         * @param array<string, string> $columns Existing columns.
         * @return array<string, string>
         */
        public static function add_columns( $columns ) {
                $post_type = self::current_post_type();
                if ( '' === $post_type || ! isset( self::$types[ $post_type ] ) ) {
                        return $columns;
                }

                $selected = self::selected_fields( $post_type );
                if ( empty( $selected ) ) {
                        return $columns;
                }

                $new = array();
                foreach ( $columns as $key => $label ) {
                        $new[ $key ] = $label;
                        if ( 'title' !== $key ) {
                                continue;
                        }
                        foreach ( $selected as $name => $field ) {
                                $new[ self::COLUMN_PREFIX . $name ] = $field['label'];
                        }
                }

                return $new;
        }

        /**
         * Renders one ACF list column.
         *
         * Values are read unformatted, so the cell never depends on a field's
         * return format and never contains ACF markup. Output is escaped once, at
         * the end, with `wp_kses_post()`.
         *
         * @param string $column  Column key.
         * @param int    $post_id Post ID.
         * @return void
         */
        public static function render_column( $column, $post_id ) {
                $cell = self::cell_html( (string) $column, (int) $post_id );
                if ( '' === $cell ) {
                        return;
                }

                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_kses_post().
                echo wp_kses_post( $cell );
        }

        /**
         * Returns the unfiltered markup for one column cell.
         *
         * @param string $column  Column key.
         * @param int    $post_id Post ID.
         * @return string
         */
        private static function cell_html( $column, $post_id ) {
                $post_type = get_post_type( $post_id );
                if ( ! is_string( $post_type ) || ! isset( self::$types[ $post_type ] ) ) {
                        return '';
                }

                $selected = self::selected_fields( $post_type );
                $name     = substr( (string) $column, strlen( self::COLUMN_PREFIX ) );
                if ( ! isset( $selected[ $name ] ) ) {
                        return '';
                }

                return self::render_cell( $name, $selected[ $name ], $post_id );
        }

        /**
         * Returns the ACF fields registered as list columns, in display order.
         *
         * Every eligible field is registered, up to `MAX_ACF_COLUMNS_LIMIT`, so a
         * user can reveal any of them from Screen Options. Only the first
         * `wpck_acf_columns_limit` (default `MAX_ACF_COLUMNS`) are visible without
         * that choice; the rest are hidden by default in `add_default_hidden()`.
         * The `wpck_acf_columns` filter takes a comma-separated field name list, or
         * an empty string to turn the columns off; a list it names is shown whole.
         *
         * @param string $post_type Post type.
         * @return array<string, array<string, mixed>>
         */
        public static function selected_fields( $post_type ) {
                $post_type = sanitize_key( (string) $post_type );

                $available = self::acf_fields( $post_type );
                if ( empty( $available ) ) {
                        self::$default_hidden[ $post_type ] = array();
                        return array();
                }

                $visible = (int) apply_filters( 'wpck_acf_columns_limit', self::MAX_ACF_COLUMNS, $post_type );
                $visible = max( 1, min( self::MAX_ACF_COLUMNS_LIMIT, $visible ) );

                /**
                 * Filters which ACF fields become list columns.
                 *
                 * Return an array of field names in the order they should appear, or a
                 * comma-separated string. Return an empty value to show no ACF columns.
                 *
                 * @param string[]|string|null $selection Field names, or null for the default.
                 * @param string               $post_type Post type.
                 */
                $selection = apply_filters( 'wpck_acf_columns', null, $post_type );

                if ( null === $selection ) {
                        // Register the rest too, hidden, so Screen Options can reveal them.
                        self::$default_hidden[ $post_type ] = array_keys( array_slice( $available, $visible, null, true ) );
                        return array_slice( $available, 0, self::MAX_ACF_COLUMNS_LIMIT, true );
                }

                // An explicit selection is the site owner's decision: show all of it.
                self::$default_hidden[ $post_type ] = array();

                if ( is_string( $selection ) ) {
                        $selection = '' === trim( $selection ) ? array() : explode( ',', $selection );
                }
                if ( ! is_array( $selection ) ) {
                        $selection = array();
                }

                $selected = array();
                foreach ( $selection as $name ) {
                        // Field names come from ACF, so allow hyphens as well as underscores.
                        $name = preg_replace( '/[^A-Za-z0-9_-]/', '', trim( (string) $name ) );
                        if ( '' === $name || ! isset( $available[ $name ] ) || isset( $selected[ $name ] ) ) {
                                continue;
                        }
                        $selected[ $name ] = $available[ $name ];
                        if ( count( $selected ) >= self::MAX_ACF_COLUMNS_LIMIT ) {
                                break;
                        }
                }

                return $selected;
        }

        /**
         * Returns the column keys Screen Options hides by default for a post type.
         *
         * @param string $post_type Post type.
         * @return string[] Prefixed column keys.
         */
        public static function default_hidden_columns( $post_type ) {
                $post_type = sanitize_key( (string) $post_type );
                self::selected_fields( $post_type );

                $keys = array();
                foreach ( (array) ( self::$default_hidden[ $post_type ] ?? array() ) as $name ) {
                        $keys[] = self::COLUMN_PREFIX . $name;
                }

                return $keys;
        }

        /**
         * Hides the surplus ACF columns until a user asks for them.
         *
         * Core stores the answer per user in the `manage{screen}columnshidden` user
         * option, so `default_hidden_columns` only seeds the first visit: anyone who
         * ticks a field in Screen Options keeps it ticked, and the four columns that
         * were visible before this filter existed never move.
         *
         * @param string[]  $hidden Hidden column keys.
         * @param WP_Screen $screen Screen object.
         * @return string[]
         */
        public static function add_default_hidden( $hidden, $screen ) {
                if ( ! is_array( $hidden ) || ! $screen instanceof WP_Screen ) {
                        return $hidden;
                }

                $post_type = sanitize_key( (string) $screen->post_type );
                if ( '' === $post_type || ! isset( self::$types[ $post_type ] ) ) {
                        return $hidden;
                }

                foreach ( self::default_hidden_columns( $post_type ) as $key ) {
                        $hidden[] = $key;
                }

                return $hidden;
        }
        /**
         * Renders one dropdown per filterable ACF field above the list table.
         *
         * Runs on `restrict_manage_posts`, the hook core uses for its own category,
         * date and author filters, so the controls sit in the native filter bar and
         * inherit the screen's layout, styling and reset behaviour.
         *
         * @param string $post_type Post type of the current list screen.
         * @param string $which     `top` or `bottom`: the two filter bars.
         * @return void
         */
        public static function render_filters( $post_type = '', $which = 'top' ) {
                if ( 'top' !== $which ) {
                        return;
                }

                $post_type = sanitize_key( (string) $post_type );
                if ( '' === $post_type || ! isset( self::$types[ $post_type ] ) ) {
                        return;
                }

                $fields = self::filter_fields( $post_type );
                if ( empty( $fields ) ) {
                        return;
                }

                $active = self::active_filters( $post_type );

                foreach ( $fields as $name => $field ) {
                        $id      = 'wpck-acf-filter-' . str_replace( '_', '-', $name );
                        $current = isset( $active[ $name ] ) ? $active[ $name ] : '';

                        printf(
                                '<label class="screen-reader-text" for="%1$s">%2$s</label><select name="%3$s" id="%1$s" class="wpck-acf-filter">',
                                esc_attr( $id ),
                                esc_html( $field['label'] ),
                                esc_attr( self::FILTER_PREFIX . $name )
                        );
                        printf(
                                '<option value="">%s</option>',
                                esc_html(
                                        sprintf(
                                                /* translators: %s: ACF field label. */
                                                __( 'All %s', 'wp-corekit' ),
                                                $field['label']
                                        )
                                )
                        );

                        foreach ( $field['options'] as $value => $label ) {
                                $selected = selected( $current, (string) $value, false );
                                printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $value ), $selected, esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() emits a fixed attribute string.
                        }

                        echo '</select>';
                }
        }

        /**
         * Applies the chosen ACF filters to the list screen's main query.
         *
         * Only values that exist in the field's own choice list are applied, so a
         * hand-edited URL cannot filter on an arbitrary string: an unknown value is
         * ignored and the list stays unfiltered instead of going blank.
         *
         * @param WP_Query $query Query being prepared.
         * @return void
         */
        public static function filter_posts( $query ) {
                if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
                        return;
                }

                $post_type = $query->get( 'post_type' );
                $post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
                $post_type = '' !== $post_type ? sanitize_key( $post_type ) : 'post';

                if ( ! isset( self::$types[ $post_type ] ) ) {
                        return;
                }

                $active = self::active_filters( $post_type );
                if ( empty( $active ) ) {
                        return;
                }

                if ( $query->get( 'wpck_acf_filtered' ) ) {
                        return;
                }
                $query->set( 'wpck_acf_filtered', true );

                /*
                 * `meta_query` defaults to an empty string, so a plain cast would leave an
                 * empty element in front of the clauses; build the list explicitly.
                 */
                $meta_query = $query->get( 'meta_query' );
                if ( is_array( $meta_query ) ) {
                        $clauses = $meta_query;
                } elseif ( is_string( $meta_query ) && '' === trim( $meta_query ) ) {
                        $clauses = array();
                } else {
                        $clauses = empty( $meta_query ) ? array() : array( $meta_query );
                }

                foreach ( $active as $name => $value ) {
                        $clauses[] = array(
                                'key'     => $name,
                                'value'   => $value,
                                'compare' => '=',
                        );
                }

                if ( count( $active ) > 1 && ! isset( $clauses['relation'] ) ) {
                        $clauses['relation'] = 'AND';
                }

                $query->set( 'meta_query', $clauses );
        }

        /**
         * Reads the ACF filters from the request, keeping only valid choices.
         *
         * @param string $post_type Post type.
         * @return array<string, string> Field name to stored value.
         */
        public static function active_filters( $post_type ) {
                $post_type = sanitize_key( (string) $post_type );
                $active    = array();

                foreach ( self::filter_fields( $post_type ) as $name => $field ) {
                        $key = self::FILTER_PREFIX . $name;
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter; nothing is written.
                        if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
                                continue;
                        }
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter; nothing is written.
                        $value = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
                        if ( '' === $value || ! array_key_exists( $value, $field['options'] ) ) {
                                continue;
                        }
                        $active[ $name ] = $value;
                }

                return $active;
        }

        /**
         * Returns the ACF fields that become list filters.
         *
         * A filter needs a closed list of values, so only the choice types qualify:
         * select, radio, button group and the two-state true/false. A select that
         * allows several values is skipped, because one dropdown cannot express it.
         * The set is capped by `MAX_ACF_FILTERS` and filterable through
         * `wpck_acf_filter_fields`.
         *
         * @param string $post_type Post type.
         * @return array<string, array<string, mixed>>
         */
        public static function filter_fields( $post_type ) {
                $post_type = sanitize_key( (string) $post_type );
                $fields    = self::acf_fields( $post_type );
                $filters   = array();

                foreach ( $fields as $name => $field ) {
                        $options = self::filter_options( $field );
                        if ( count( $options ) < 2 ) {
                                continue;
                        }
                        $filters[ $name ] = array(
                                'label'   => $field['label'],
                                'type'    => $field['type'],
                                'options' => $options,
                        );
                        if ( count( $filters ) >= self::MAX_ACF_FILTERS ) {
                                break;
                        }
                }

                /**
                 * Filters which ACF fields become list filters.
                 *
                 * @param array<string, array<string, mixed>> $filters   Field name to label, type and options.
                 * @param string                              $post_type Post type.
                 * @param array<string, array<string, mixed>> $fields    Every eligible ACF field.
                 */
                return (array) apply_filters( 'wpck_acf_filter_fields', $filters, $post_type, $fields );
        }

        /**
         * Returns the value list one field can filter on.
         *
         * @param array<string, mixed> $field Normalised field.
         * @return array<string, string> Stored value to label.
         */
        private static function filter_options( $field ) {
                $type = isset( $field['type'] ) ? (string) $field['type'] : '';

                if ( 'true_false' === $type ) {
                        return array(
                                '1' => __( 'Yes', 'wp-corekit' ),
                                '0' => __( 'No', 'wp-corekit' ),
                        );
                }

                if ( ! in_array( $type, array( 'select', 'radio', 'button_group' ), true ) || ! empty( $field['multiple'] ) ) {
                        return array();
                }

                $options = array();
                foreach ( (array) ( isset( $field['choices'] ) ? $field['choices'] : array() ) as $value => $label ) {
                        $label = trim( (string) $label );
                        if ( '' === $label ) {
                                continue;
                        }
                        $options[ (string) $value ] = $label;
                }

                return $options;
        }
        /**
         * Returns every ACF field that can be shown as a list column.
         *
         * Display-only field types (tab, message, accordion, separator) carry no
         * value, and the structural types (group, clone, repeater, flexible
n         * content) have no single readable value for one table cell. Both sets are
         * excluded, as are the types ACF free does not ship.
         *
         * @param string $post_type Post type.
         * @return array<string, array<string, mixed>>
         */
        public static function acf_fields( $post_type ) {
                $post_type = sanitize_key( (string) $post_type );
                if ( isset( self::$fields[ $post_type ] ) ) {
                        return self::$fields[ $post_type ];
                }

                self::$fields[ $post_type ] = array();
                foreach ( self::all_acf_fields( $post_type ) as $name => $field ) {
                        if ( ! self::is_column_field( $field['type'] ) ) {
                                continue;
                        }
                        self::$fields[ $post_type ][ $name ] = $field;
                }

                return self::$fields[ $post_type ];
        }

        /**
         * Returns all named ACF fields for a post type.
         *
         * `acf_get_field_groups()` filters by location rule, not by a post property:
         * it delegates to `acf_get_field_group_visibility()`, which matches the group's
         * rules against the screen args given here. Passing only `post_type` therefore
         * picks up groups attached to that post type and correctly ignores groups
         * attached to another one.
         *
         * The consequence is deliberate but worth knowing: a group whose rules need
         * more than `post_type` — a category, a page template, a parent page — is
         * excluded, because visibility is per post while a column is per screen. Such
         * fields can still be shown by naming them in the `wpck_acf_columns` filter.
         *
         * @param string $post_type Post type.
         * @return array<string, array<string, mixed>>
         */
        private static function all_acf_fields( $post_type ) {
                if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
                        return array();
                }

                $groups = acf_get_field_groups( array( 'post_type' => $post_type ) );
                if ( ! is_array( $groups ) ) {
                        return array();
                }

                $fields = array();
                foreach ( $groups as $group ) {
                        if ( ! is_array( $group ) ) {
                                continue;
                        }
                        // The group is passed whole because a group registered in PHP has
                        // ID 0; acf_get_fields() resolves its key, so local groups count too.
                        $group_fields = acf_get_fields( $group );
                        if ( ! is_array( $group_fields ) ) {
                                continue;
                        }
                        foreach ( $group_fields as $field ) {
                                if ( empty( $field['name'] ) || empty( $field['label'] ) ) {
                                        continue;
                                }
                                $name = (string) $field['name'];
                                if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $name ) ) {
                                        continue;
                                }
                                $choices = array();
                                if ( isset( $field['choices'] ) && is_array( $field['choices'] ) ) {
                                        foreach ( $field['choices'] as $choice_value => $choice_label ) {
                                                if ( is_scalar( $choice_label ) ) {
                                                        $choices[ (string) $choice_value ] = (string) $choice_label;
                                                }
                                        }
                                }

                                $fields[ $name ] = array(
                                        'name'     => $name,
                                        'label'    => (string) $field['label'],
                                        'type'     => isset( $field['type'] ) ? (string) $field['type'] : '',
                                        'required' => ! empty( $field['required'] ),
                                        'taxonomy' => isset( $field['taxonomy'] ) && is_string( $field['taxonomy'] ) ? $field['taxonomy'] : '',
                                        'choices'  => $choices,
                                        'multiple' => ! empty( $field['multiple'] ),
                                );
                        }
                }

                return $fields;
        }

        /**
         * Lists the required ACF fields for a post and whether each one is filled.
         *
         * The order follows the field group, so the editor checklist reads in the
         * same order as the fields it is asking about. Empty strings, null, false
         * and empty arrays are incomplete; numeric zero is complete, as ACF does.
         *
         * @param int $post_id Post ID.
         * @return array<int, array<string, mixed>>
         */
        public static function acf_required_fields( $post_id ) {
                $post_id   = (int) $post_id;
                $post_type = get_post_type( $post_id );
                if ( ! function_exists( 'get_field' ) || ! is_string( $post_type ) ) {
                        return array();
                }

                $rows = array();
                foreach ( self::all_acf_fields( $post_type ) as $name => $field ) {
                        if ( empty( $field['required'] ) ) {
                                continue;
                        }
                        $rows[] = array(
                                'name'  => $name,
                                'label' => $field['label'],
                                'done'  => ! self::is_empty( get_field( $name, $post_id ) ),
                        );
                }

                return $rows;
        }

        /**
         * Counts required ACF fields and the ones completed for a post.
         *
         * The per-field detail lives in acf_required_fields(); this is the summary
         * the editor panel and the checklist meta box have always used.
         *
         * @param int $post_id Post ID.
         * @return array<string, mixed>
         */
        public static function acf_completion( $post_id ) {
                $post_id = (int) $post_id;
                if ( isset( self::$completion[ $post_id ] ) ) {
                        return self::$completion[ $post_id ];
                }

                $result = array(
                        'active'   => function_exists( 'get_field' ),
                        'required' => 0,
                        'filled'   => 0,
                        'missing'  => array(),
                );

                foreach ( self::acf_required_fields( $post_id ) as $row ) {
                        ++$result['required'];
                        if ( ! $row['done'] ) {
                                $result['missing'][] = $row['label'];
                                continue;
                        }
                        ++$result['filled'];
                }

                self::$completion[ $post_id ] = $result;
                return $result;
        }

        /**
         * Whether a value counts as incomplete for a required field.
         *
         * @param mixed $value Field value.
         * @return bool
         */
        private static function is_empty( $value ) {
                if ( is_array( $value ) ) {
                        return empty( $value );
                }
                return null === $value || '' === $value || false === $value;
        }

        /**
         * Builds the escaped HTML for one list cell.
         *
         * Values are read unformatted with get_field( $name, $post_id, false ), so
         * the cell never depends on the field's return_format and never receives
         * ACF markup. Text is escaped, and links are only emitted for http(s) URLs.
         *
         * @param string               $name    Field name.
         * @param array<string, mixed> $field   Field definition.
         * @param int                  $post_id Post ID.
         * @return string
         */
        private static function render_cell( $name, array $field, $post_id ) {
                if ( ! function_exists( 'get_field' ) ) {
                        return '—';
                }

                $value = get_field( $name, $post_id, false );
                $type  = (string) $field['type'];

                if ( self::is_present( $value ) ) {
                        return self::render_present( $value, $type, $field );
                }

                if ( 'link' === $type && is_array( $value ) && isset( $value['url'] ) && '' !== (string) $value['url'] ) {
                        return self::render_link( $value );
                }

                // A stored "0" is a real answer for true/false and checkbox, not an empty value.
                if ( ( 'true_false' === $type || 'checkbox' === $type ) && '0' === (string) $value ) {
                        return esc_html__( 'No', 'wp-corekit' );
                }

                return '—';
        }

        /**
         * Renders a non-empty value by field type.
         *
         * @param mixed                $value Raw value.
         * @param string               $type  ACF field type.
         * @param array<string, mixed> $field Field definition.
         * @return string
         */
        private static function render_present( $value, $type, array $field ) {
                if ( 'true_false' === $type ) {
                        return esc_html__( 'Yes', 'wp-corekit' );
                }

                if ( 'checkbox' === $type ) {
                        $values = is_array( $value ) ? $value : array( $value );
                        return self::render_text_list( $values );
                }

                if ( 'color_picker' === $type ) {
                        $hex = sanitize_hex_color( (string) $value );
                        if ( null === $hex ) {
                                return esc_html( self::excerpt( (string) $value ) );
                        }
                        return '<span class="wpck-color-dot" style="background-color:' . esc_attr( $hex ) . ';"></span> ' . esc_html( strtoupper( ltrim( $hex, '#' ) ) );
                }

                if ( 'image' === $type || 'file' === $type || 'gallery' === $type ) {
                        return self::render_attachment( $value, 'file' !== $type );
                }

                if ( 'repeater' === $type || 'flexible_content' === $type ) {
                        return self::render_rows( $value, $type );
                }

                if ( 'link' === $type ) {
                        return self::render_link( $value );
                }

                if ( 'post_object' === $type || 'page_link' === $type || 'relationship' === $type || 'user' === $type ) {
                        $values = is_array( $value ) ? array_values( $value ) : array( $value );
                        return self::render_object_list( $values, 'user' !== $type );
                }

                if ( 'taxonomy' === $type ) {
                        return self::render_terms( $value, $field );
                }

                return self::render_text_list( is_array( $value ) ? $value : array( $value ) );
        }

        /**
         * Output for image and file fields.
         *
         * @param mixed $value     Raw attachment ID, or an array of IDs for a gallery.
         * @param bool  $thumbnail Whether to show a thumbnail.
         * @return string
         */
        private static function render_attachment( $value, $thumbnail ) {
                $ids = is_array( $value ) ? $value : array( $value );
                $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
                if ( empty( $ids ) ) {
                        return '—';
                }

                $attachment_id = $ids[0];

                // The ID can outlive the media row (deleted attachment, imported export).
                if ( ! get_post( $attachment_id ) instanceof WP_Post ) {
                        return '—';
                }

                $title = get_the_title( $attachment_id );
                $name  = is_string( $title ) && '' !== $title ? $title : wp_basename( (string) get_attached_file( $attachment_id ) );

                $output = '';
                if ( $thumbnail ) {
                        $image = wp_get_attachment_image( $attachment_id, array( 32, 32 ), false, array( 'class' => 'wpck-list-thumb' ) );
                        if ( is_string( $image ) && '' !== $image ) {
                                $output .= $image;
                        }
                }

                $output .= '<span class="wpck-list-text">' . esc_html( self::excerpt( $name ) ) . '</span>';

                if ( count( $ids ) > 1 ) {
                        $output .= ' <span class="wpck-list-count">' . esc_html( self::more_label( count( $ids ) - 1 ) ) . '</span>';
                }

                return '<span class="wpck-list-cell">' . $output . '</span>';
        }

        /**
         * Output for repeater, flexible content and other row-based values.
         *
         * A repeater row is a nested array, and a flexible-content row is a nested
         * array tagged with its layout name. Neither fits one table cell, so the
         * cell reports how many rows exist and, when a layout name is available,
         * the first layout.
         *
         * @param mixed  $value Raw rows.
         * @param string $type  ACF field type.
         * @return string
         */
        private static function render_rows( $value, $type ) {
                $rows = is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
                if ( empty( $rows ) ) {
                        return '—';
                }

                $count = count( $rows );

                if ( 'flexible_content' === $type ) {
                        $label = sprintf(
                                /* translators: %d: number of flexible content layouts. */
                                _n( '%d layout', '%d layouts', $count, 'wp-corekit' ),
                                $count
                        );
                } else {
                        $label = sprintf(
                                /* translators: %d: number of repeater rows. */
                                _n( '%d row', '%d rows', $count, 'wp-corekit' ),
                                $count
                        );
                }

                return '<span class="wpck-list-text">' . esc_html( $label ) . '</span>';
        }

        /**
         * Output for a link field.
         *
         * @param mixed $value Raw link array, URL string or attachment ID.
         * @return string
         */
        private static function render_link( $value ) {
                $link  = is_array( $value ) ? $value : array( 'url' => $value );
                $url   = isset( $link['url'] ) ? (string) $link['url'] : '';
                $label = isset( $link['title'] ) && '' !== (string) $link['title'] ? (string) $link['title'] : $url;
                $label = self::excerpt( $label );
                $safe  = esc_url_raw( $url, array( 'http', 'https' ) );

                if ( '' === $safe ) {
                        return esc_html( $label );
                }

                return '<a href="' . esc_url( $safe ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
        }

        /**
         * Output for post, page, relationship and user fields.
         *
         * @param array<int, mixed> $values  Raw IDs.
         * @param bool              $is_post Whether the IDs are posts rather than users.
         * @return string
         */
        private static function render_object_list( array $values, $is_post ) {
                $ids = array_values( array_filter( array_map( 'intval', $values ) ) );
                if ( empty( $ids ) ) {
                        return '—';
                }

                $shown  = array_slice( $ids, 0, 3 );
                $labels = array();

                if ( $is_post ) {
                        // Reading the object cache keeps the stored order and costs no query
                        // once `prime_cache()` has loaded the related posts for the page.
                        foreach ( $shown as $post_id ) {
                                $post = get_post( $post_id );
                                if ( ! $post instanceof WP_Post ) {
                                        continue;
                                }
                                $title = get_the_title( $post );
                                $title = '' !== $title ? $title : __( '(no title)', 'wp-corekit' );
                                $edit  = (string) get_edit_post_link( $post->ID, 'raw' );
                                if ( '' === $edit ) {
                                        $labels[] = esc_html( self::excerpt( $title ) );
                                        continue;
                                }
                                $labels[] = '<a href="' . esc_url( $edit ) . '">' . esc_html( self::excerpt( $title ) ) . '</a>';
                        }
                } else {
                        foreach ( $shown as $user_id ) {
                                $user = get_userdata( $user_id );
                                if ( ! $user ) {
                                        continue;
                                }
                                $labels[] = esc_html( self::excerpt( (string) $user->display_name ) );
                        }
                }

                if ( empty( $labels ) ) {
                        return '—';
                }

                $output = implode( ', ', $labels );
                if ( count( $ids ) > count( $labels ) ) {
                        $output .= ' <span class="wpck-list-count">' . esc_html( self::more_label( count( $ids ) - count( $labels ) ) ) . '</span>';
                }

                return $output;
        }

        /**
         * Output for a taxonomy field.
         *
         * @param mixed                $value Raw term IDs or slugs.
         * @param array<string, mixed> $field Field definition.
         * @return string
         */
        private static function render_terms( $value, array $field ) {
                $taxonomy = isset( $field['taxonomy'] ) && is_string( $field['taxonomy'] ) ? $field['taxonomy'] : '';
                if ( '' === $taxonomy ) {
                        return '—';
                }

                $raw = is_array( $value ) ? array_values( $value ) : array( $value );
                $ids = array_map( 'intval', $raw );
                $ids = array_values( array_filter( $ids ) );

                $labels = array();
                foreach ( array_slice( $ids, 0, 3 ) as $term_id ) {
                        $term = get_term( $term_id, $taxonomy );
                        if ( $term instanceof WP_Term ) {
                                $labels[] = esc_html( self::excerpt( $term->name ) );
                        }
                }

                if ( empty( $labels ) ) {
                        return '—';
                }

                $output = implode( ', ', $labels );
                if ( count( $ids ) > count( $labels ) ) {
                        $output .= ' <span class="wpck-list-count">' . esc_html( self::more_label( count( $ids ) - count( $labels ) ) ) . '</span>';
                }

                return $output;
        }

        /**
         * Output for plain text and scalar list values.
         *
         * @param array<int, mixed> $values Raw values.
         * @return string
         */
        private static function render_text_list( array $values ) {
                $values = array_values( array_filter( $values, array( __CLASS__, 'is_present' ) ) );
                if ( empty( $values ) ) {
                        return '—';
                }

                $total = count( $values );
                $parts = array();
                foreach ( array_slice( $values, 0, 3 ) as $value ) {
                        if ( ! is_scalar( $value ) ) {
                                continue;
                        }
                        $text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $value ) ) );
                        if ( '' !== $text ) {
                                $parts[] = $text;
                        }
                }

                if ( empty( $parts ) ) {
                        return '—';
                }

                $text = implode( ', ', $parts );
                if ( $total > count( $parts ) ) {
                        $text .= ' ' . self::more_label( $total - count( $parts ) );
                }

                return esc_html( self::excerpt( $text ) );
        }

        /**
         * Shortens text to the cell budget.
         *
         * @param string $text Text.
         * @return string
         */
        private static function excerpt( $text ) {
                $text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
                if ( '' === $text ) {
                        return '—';
                }
                return wp_html_excerpt( $text, self::CELL_LENGTH, '…' );
        }

        /**
         * Builds a "+N more" label.
         *
         * @param int $count Number of hidden values.
         * @return string
         */
        private static function more_label( $count ) {
                return sprintf(
                        /* translators: %d: number of additional values. */
                        __( '+%d more', 'wp-corekit' ),
                        (int) $count
                );
        }

        /**
         * Whether a value is present rather than empty.
         *
         * @param mixed $value Value.
         * @return bool
         */
        public static function is_present( $value ) {
                if ( is_array( $value ) ) {
                        return ! empty( $value );
                }
                // A numeric 0 is a real value; only empty strings, null and false are absent.
                return null !== $value && '' !== $value && false !== $value;
        }

        /**
         * Whether an ACF field type can be shown as a list column.
         *
         * @param string $type ACF field type.
         * @return bool
         */
        private static function is_column_field( $type ) {
                $types = array(
                        'text',
                        'textarea',
                        'number',
                        'range',
                        'email',
                        'url',
                        'password',
                        'oembed',
                        'select',
                        'radio',
                        'checkbox',
                        'true_false',
                        'date_picker',
                        'date_time_picker',
                        'time_picker',
                        'color_picker',
                        'wysiwyg',
                        'image',
                        'file',
                        'link',
                        'post_object',
                        'page_link',
                        'relationship',
                        'user',
                        'taxonomy',
                        // ACF Pro types. Absent from free, so these entries are inert unless a
                        // pro install provides the field.
                        'gallery',
                        'repeater',
                        'flexible_content',
                );

                /**
                 * Filters which ACF field types can appear as a list column.
                 *
                 * @param string[] $types Allowed ACF field types.
                 */
                $types = (array) apply_filters( 'wpck_acf_column_types', $types );

                return in_array( (string) $type, array_map( 'strval', $types ), true );
        }

        /**
         * Current list-screen post type.
         *
         * @return string
         */
        private static function current_post_type() {
                if ( ! function_exists( 'get_current_screen' ) ) {
                        return '';
                }
                $screen = get_current_screen();
                if ( ! $screen || empty( $screen->post_type ) ) {
                        return '';
                }
                return sanitize_key( (string) $screen->post_type );
        }

        /**
         * Duplicate URL for a post, or an empty string when not allowed.
         *
         * @param int $post_id Post ID.
         * @return string
         */
        public static function duplicate_url( $post_id ) {
                $post_id = (int) $post_id;
                $post    = get_post( $post_id );
                if ( ! $post instanceof WP_Post || ! class_exists( 'WPCK_Duplicator' ) || ! WPCK_Duplicator::can_duplicate( $post ) ) {
                        return '';
                }

                return wp_nonce_url(
                        add_query_arg(
                                array(
                                        'action' => 'wpck_duplicate_post',
                                        'post'   => $post_id,
                                ),
                                admin_url( 'admin.php' )
                        ),
                        'wpck_duplicate_post_' . $post_id
                );
        }
}
