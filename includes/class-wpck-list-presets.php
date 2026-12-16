<?php
/**
 * Class: saved list views, kept per user.
 *
 * A view is what a list is showing: the filters in the address bar, the search
 * words and the columns on screen. Nothing about it lives in `wpck_settings`;
 * each user's views are one row of their own user meta, so they follow the
 * account and are never shared with anyone else.
 *
 * Storage (user meta, key `wpck_views`):
 *
 *     array(
 *         'default' => 'php',
 *         'views'   => array(
 *             'php' => array(
 *                 'name'    => 'PHP pages',
 *                 'type'    => 'page',                     // post or page only.
 *                 'args'    => 's=getting+started&orderby=date', // the list filters, cleaned; empty means no filter.
 *                 's'       => 'getting started',          // the search words, kept apart from the filters.
 *                 'columns' => 'wpck-id,wpck-word-count',  // "show" keys of the screen, or '' for core's default.
 *                 'saved'   => 1765478400,
 *             ),
 *         ),
 *     )
 *
 * Security:
 * - Every value is read back through one sanitizer, so a hand-edited row can
 *   never put anything into a list address or a column name that is not one
 *   of a short list of shapes.
 * - The address is applied to the list query only, with `parse_str` turned
 *   into an explicit argument list, so this class never merges a request array
 *   into a query. The current user's own permissions still apply to anything
 *   the view asks for.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Saved list views.
 *
 * @package WPCK
 */
final class WPCK_List_Presets {

        /** The user-meta key that holds one user's views. */
        const META = 'wpck_views';

        /** How many views one user may keep. */
        const LIMIT = 10;

        /** Longest view name kept. */
        const NAME_LENGTH = 60;

        /** Post types whose lists offer views. Attachments are media, not content lists. */
        const TYPES = array( 'post', 'page' );

        /** Query arguments a saved address may set; anything else is dropped. */
        const PARAMETERS = array(
                'm'         => '/^\d{1,14}$/',
                'cat'       => '/^-?\d{1,10}$/',
                'author'    => '/^\d{1,10}$/',
                'orderby'   => '/^[a-z_]{1,32}$/',
                'order'     => '/^(asc|desc)$/i',
                'post_status' => '/^(all|[a-z\-]{1,20})$/',
                'wpck_featured' => '/^\d{1,10}$/',
        );

        /**
         * Whether a user may keep views.
         *
         * The stored roles govern it, and the administrator role is always
         * included: an administrator who could not save a view would lose the
         * control in front of them without being told.
         *
         * @param int $user_id User ID.
         * @return bool
         */
        public static function may_use( $user_id ) {
                $user_id = (int) $user_id;
                if ( $user_id <= 0 ) {
                        return false;
                }
                $user = get_userdata( $user_id );
                if ( ! $user ) {
                        return false;
                }

                $roles = isset( $user->roles ) && is_array( $user->roles ) ? array_map( 'strval', $user->roles ) : array();
                if ( in_array( 'administrator', $roles, true ) ) {
                        return true;
                }

                $settings = WPCK_Settings::get();
                $allowed  = isset( $settings['list_presets_roles'] ) && is_array( $settings['list_presets_roles'] ) ? array_map( 'strval', $settings['list_presets_roles'] ) : array();

                return ! empty( array_intersect( $roles, $allowed ) );
        }

        /**
         * Post types whose list screen offers views.
         *
         * @return string[]
         */
        public static function types() {
                /**
                 * Filters the post types whose list screens offer saved views.
                 *
                 * The default is post and page. A custom post type may be added by
                 * returning its slug here; the type must exist (`post_type_exists`)
                 * and have its own `edit.php` list screen for a saved view to replay.
                 *
                 * @param string[] $types Post type slugs.
                 */
                $types = apply_filters( 'wpck_list_presets_types', self::TYPES );

                $out = array();
                foreach ( (array) $types as $type ) {
                        $type = sanitize_key( (string) $type );
                        if ( post_type_exists( $type ) ) {
                                $out[] = $type;
                        }
                }

                return array_values( array_unique( $out ) );
        }

        /**
         * A user's stored views, cleaned.
         *
         * @param int $user_id User ID.
         * @return array{default: string, views: array<string, array<string, mixed>>}
         */
        public static function read( $user_id ) {
                $user_id = (int) $user_id;
                $raw     = $user_id > 0 ? get_user_meta( $user_id, self::META, true ) : array();

                return self::clean( $raw );
        }

        /**
         * Saves a user's views.
         *
         * @param int                          $user_id User ID.
         * @param array<string, mixed>         $data    Views, in the stored shape.
         * @return bool
         */
        public static function save( $user_id, array $data ) {
                $user_id = (int) $user_id;
                if ( $user_id <= 0 ) {
                        return false;
                }

                $clean = self::clean( $data );
                if ( empty( $clean['views'] ) ) {
                        delete_user_meta( $user_id, self::META );
                        return true;
                }

                update_user_meta( $user_id, self::META, $clean );

                return true;
        }

        /**
         * Deletes every user's stored views from the site.
         *
         * Used by uninstall only.
         *
         * @return void
         */
        public static function delete_all() {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup while the plugin is deleted; there is no cache to invalidate.
                $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s", self::META ) );
        }

        /**
         * Cleans a stored or submitted views row into the stored shape.
         *
         * @param mixed $raw Value from user meta or from this class.
         * @return array{default: string, views: array<string, array<string, mixed>>}
         */
        public static function clean( $raw ) {
                $out = array(
                        'default' => '',
                        'views'   => array(),
                );

                if ( ! is_array( $raw ) ) {
                        return $out;
                }
                $views = isset( $raw['views'] ) && is_array( $raw['views'] ) ? $raw['views'] : array();

                foreach ( $views as $key => $view ) {
                        if ( count( $out['views'] ) >= self::LIMIT ) {
                                break;
                        }
                        $key = sanitize_key( (string) $key );
                        if ( '' === $key || isset( $out['views'][ $key ] ) ) {
                                continue;
                        }
                        $clean = self::clean_view( $view );
                        if ( null !== $clean ) {
                                $out['views'][ $key ] = $clean;
                        }
                }

                $default = isset( $raw['default'] ) ? sanitize_key( (string) $raw['default'] ) : '';
                if ( isset( $out['views'][ $default ] ) ) {
                        $out['default'] = $default;
                }

                return $out;
        }

        /**
         * Cleans one view. Returns null for a row that cannot be replayed.
         *
         * @param mixed $view One view.
         * @return array<string, mixed>|null
         */
        private static function clean_view( $view ) {
                if ( ! is_array( $view ) ) {
                        return null;
                }

                $type = isset( $view['type'] ) ? sanitize_key( (string) $view['type'] ) : '';
                if ( ! in_array( $type, self::types(), true ) ) {
                        return null;
                }

                $name = isset( $view['name'] ) ? wp_strip_all_tags( (string) $view['name'] ) : '';
                $name = substr( trim( $name ), 0, self::NAME_LENGTH );
                if ( '' === $name ) {
                        return null;
                }

                return array(
                        'name'    => $name,
                        'type'    => $type,
                        'args'    => self::clean_args( isset( $view['args'] ) ? (string) $view['args'] : '' ),
                        's'       => self::clean_search( isset( $view['s'] ) ? $view['s'] : '' ),
                        'columns' => self::clean_columns( isset( $view['columns'] ) ? (string) $view['columns'] : '' ),
                        'saved'   => isset( $view['saved'] ) ? absint( $view['saved'] ) : 0,
                );
        }

        /**
         * Cleans a stored list address.
         *
         * The address is a query string. Only the parameters in PARAMETERS are
         * kept, each in a fixed shape, the order is normalised, and paged and the
         * post type are dropped: they are the list's position and its screen, which
         * the view already names. The search words (`s`) are dropped here and kept
         * in the view's own field by `clean_search()`.
         *
         * @param string $query Query string.
         * @return string
         */
        public static function clean_args( $query ) {
                $query = ltrim( wp_check_invalid_utf8( (string) $query, true ), '?' );
                $query = substr( $query, 0, 2000 );
                if ( '' === $query ) {
                        return '';
                }

                $raw = array();
                parse_str( $query, $raw );

                $clean = array();
                foreach ( self::PARAMETERS as $name => $pattern ) {
                        if ( ! isset( $raw[ $name ] ) || ! is_scalar( $raw[ $name ] ) ) {
                                continue;
                        }
                        $value = trim( (string) $raw[ $name ] );
                        if ( preg_match( $pattern, $value ) ) {
                                $clean[ $name ] = $value;
                        }
                }

                // Everything that starts with wpck_acf_filter_ is one ACF choice filter.
                foreach ( $raw as $name => $value ) {
                        $name = (string) $name;
                        if ( 0 !== strpos( $name, 'wpck_acf_filter_' ) || ! is_scalar( $value ) ) {
                                continue;
                        }
                        $value = trim( (string) $value );
                        if ( preg_match( '/^[A-Za-z0-9_\-]{1,50}\|?[A-Za-z0-9_\-]{0,100}$/', $value ) && preg_match( '/^wpck_acf_filter_[A-Za-z0-9_\-]{1,64}$/', $name ) ) {
                                $clean[ $name ] = $value;
                        }
                }

                return http_build_query( $clean, '', '&' );
        }

        /**
         * Cleans the search words of a view.
         *
         * `sanitize_text_field()` is deliberately not used: it keeps the text inside
         * a tag (`<b>x</b>` becomes `x`). The words are never printed as HTML, only
         * escaped at output, and `WP_Query` receives them as its `s` argument, which
         * it prepares itself. What is kept out here is what has no place in a search
         * of a post list: markup, control characters and line breaks.
         *
         * @param mixed $search Raw search words.
         * @return string
         */
        public static function clean_search( $search ) {
                $search = is_scalar( $search ) ? wp_check_invalid_utf8( (string) $search, true ) : '';
                $search = preg_replace( '/[\x00-\x1F\x7F]/u', ' ', $search );
                $search = is_string( $search ) ? preg_replace( '/\s+/u', ' ', $search ) : '';
                $search = is_string( $search ) ? wp_strip_all_tags( $search ) : '';
                $search = is_string( $search ) ? preg_replace( '/\s+/u', ' ', $search ) : '';
                if ( ! is_string( $search ) ) {
                        $search = '';
                }

                return substr( trim( $search ), 0, 200 );
        }

        /**
         * Cleans a column list.
         *
         * Columns are stored as the Screen Options "show" keys, which are
         * lowercase words joined by hyphens. An empty value means "core's own
         * default", which is how Screen Options starts.
         *
         * @param string $columns Comma-separated column names.
         * @return string
         */
        public static function clean_columns( $columns ) {
                $columns = wp_check_invalid_utf8( (string) $columns, true );
                $clean   = array();
                foreach ( explode( ',', $columns ) as $column ) {
                        $column = strtolower( trim( $column ) );
                        if ( '' === $column ) {
                                continue;
                        }
                        if ( preg_match( '/^[a-z0-9_\-]{1,64}$/', $column ) ) {
                                $clean[] = $column;
                        }
                }

                return implode( ',', array_values( array_unique( $clean ) ) );
        }

        /**
         * A name that no stored view uses yet.
         *
         * @param string                          $type     Post type.
         * @param string                          $name     Wanted name.
         * @param array<string, array<string,mixed>> $views Stored views.
         * @return string
         */
        public static function unique_name( $type, $name, array $views ) {
                $name = substr( trim( wp_strip_all_tags( (string) $name ) ), 0, self::NAME_LENGTH );
                if ( '' === $name ) {
                        $name = 'View';
                }

                $taken = array();
                foreach ( $views as $view ) {
                        if ( isset( $view['type'], $view['name'] ) && (string) $view['type'] === (string) $type ) {
                                $taken[] = strtolower( (string) $view['name'] );
                        }
                }

                $candidate = $name;
                $n         = 2;
                while ( in_array( strtolower( $candidate ), $taken, true ) ) {
                        $candidate = substr( $name, 0, self::NAME_LENGTH - 6 ) . ' (' . $n . ')';
                        ++$n;
                        if ( $n > 50 ) {
                                break;
                        }
                }

                return $candidate;
        }
}
