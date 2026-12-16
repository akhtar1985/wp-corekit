<?php
/**
 * Module: Restrict a post or page by role.
 *
 * N-15. Each post or page can be limited to one or more roles. A visitor
 * who holds none of those roles sees the excerpt (or is sent to the login
 * screen); the admin always sees everything. REST responses and feeds are
 * filtered too, so a restricted item does not leak through a different
 * surface.
 *
 * The restriction is display-only access control, not encryption: a theme
 * or plugin that calls get_post() directly still reads the row. The module
 * filters the main query, REST single and collection preparation, feeds and
 * the single template. A filter `wpck_content_restrict_post_types` lets a
 * site narrow which public types carry the meta box.
 *
 * Per-post configuration lives in protected post meta (`_wpck_restrict_roles`,
 * `_wpck_restrict_mode`), set from a meta box on the edit screen behind a
 * nonce and the type's `edit_post` capability. No second option row, no
 * custom table, no cron.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Per-post role restriction.
 *
 * @package WPCK
 */
final class WPCK_Module_Content_Restrict {

        /** Meta key: array of role slugs that may view the item. */
        const META_ROLES = '_wpck_restrict_roles';

        /** Meta key: 'excerpt' (show the excerpt) or 'login' (send to login). */
        const META_MODE = '_wpck_restrict_mode';

        /** Meta-box nonce action. */
        const NONCE = 'wpck_content_restrict_nonce';

        /** Meta-box nonce field name. */
        const NONCE_FIELD = 'wpck_content_restrict_nonce';

        /**
         * Boots the module.
         *
         * @param array<string, mixed> $settings Current settings.
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );

                // The meta box is admin-only; the front-end filters run everywhere.
                if ( is_admin() ) {
                        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
                        add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
                        return;
                }

                // Filter the already-fetched posts array. Covers the main query, feeds
                // and REST collections that go through WP_Query. Pagination counts
                // include restricted posts, so a page may show one fewer item; that is
                // documented and preferable to a meta_query that scans every request.
                add_filter( 'the_posts', array( __CLASS__, 'filter_posts' ), 10, 2 );

                // Single template: show the excerpt or send to login.
                add_action( 'template_redirect', array( __CLASS__, 'gate_single' ) );

                // REST single: refuse a restricted item the caller may not view.
                // post and page are hooked explicitly; every other public type with a
                // REST controller is hooked by slug so a restricted custom post type's
                // direct GET /wp/v2/{cpt}/{id} is refused too (the card promises this).
                add_filter( 'rest_prepare_post', array( __CLASS__, 'rest_prepare' ), 10, 3 );
                add_filter( 'rest_prepare_page', array( __CLASS__, 'rest_prepare' ), 10, 3 );
                foreach ( self::post_types() as $name => $obj ) {
                        if ( in_array( $name, array( 'post', 'page' ), true ) ) {
                                continue;
                        }
                        if ( ! empty( $obj->show_in_rest ) ) {
                                add_filter( 'rest_prepare_' . $name, array( __CLASS__, 'rest_prepare' ), 10, 3 );
                        }
                }
        }

        /**
         * The public post types that carry the meta box.
         *
         * @return array<string, WP_Post_Type>
         */
        public static function post_types() {
                $types = get_post_types(
                        array(
                                'public'  => true,
                                'show_ui' => true,
                        ),
                        'objects'
                );
                unset( $types['attachment'] );

                /**
                 * Narrow the types that carry the restrict meta box.
                 *
                 * @param string[] $type_names Slugs of public, show_ui types minus attachment.
                 */
                $names = (array) apply_filters( 'wpck_content_restrict_post_types', array_keys( $types ) );

                $kept = array();
                foreach ( $types as $name => $obj ) {
                        if ( in_array( $name, $names, true ) ) {
                                $kept[ $name ] = $obj;
                        }
                }
                return $kept;
        }

        /**
         * Adds the meta box to each eligible type.
         *
         * @return void
         */
        public static function add_meta_box() {
                foreach ( self::post_types() as $name => $obj ) {
                        add_meta_box(
                                'wpck_content_restrict',
                                __( 'Access by role', 'wp-corekit' ),
                                array( __CLASS__, 'render_meta_box' ),
                                $name,
                                'side',
                                'default'
                        );
                }
        }

        /**
         * Renders the meta box.
         *
         * @param WP_Post $post The post being edited.
         * @return void
         */
        public static function render_meta_box( $post ) {
                if ( ! $post instanceof WP_Post ) {
                        return;
                }

                wp_nonce_field( self::NONCE, self::NONCE_FIELD );

                $roles = self::restricted_roles( $post->ID );
                $mode  = self::restrict_mode( $post->ID );
                $names = function_exists( 'wp_roles' ) ? wp_roles()->get_names() : array();

                echo '<p class="wpck-restrict-hint">' . esc_html__( 'Choose the roles that may view this item. A visitor who holds none of them sees the excerpt or is sent to the login screen. Administrators always see everything. The restriction is display-only: it is not encryption.', 'wp-corekit' ) . '</p>';

                if ( empty( $names ) ) {
                        echo '<p class="wpck-restrict-hint">' . esc_html__( 'No roles are registered.', 'wp-corekit' ) . '</p>';
                        return;
                }

                echo '<fieldset class="wpck-restrict-roles">';
                echo '<legend class="screen-reader-text">' . esc_html__( 'Allowed roles', 'wp-corekit' ) . '</legend>';
                echo '<div class="wpck-chips">';
                foreach ( $names as $slug => $label ) {
                        $checked = in_array( (string) $slug, $roles, true );
                        echo '<label class="wpck-chip' . ( $checked ? ' is-checked' : '' ) . '">';
                        echo '<input type="checkbox" name="wpck_restrict_roles[]" value="' . esc_attr( $slug ) . '"' . checked( true, $checked, false ) . ' data-zidan-checkbox data-variant="button">';
                        echo '<span>' . esc_html( $label ) . '</span>';
                        echo '</label>';
                }
                echo '</div>';
                echo '</fieldset>';

                echo '<p class="wpck-restrict-mode">';
                echo '<label for="wpck-restrict-mode-' . esc_attr( (string) $post->ID ) . '">' . esc_html__( 'Other visitors see', 'wp-corekit' ) . '</label>';
                echo '<select id="wpck-restrict-mode-' . esc_attr( (string) $post->ID ) . '" name="wpck_restrict_mode" data-zidan-select>';
                echo '<option value="excerpt"' . selected( 'excerpt', $mode, false ) . '>' . esc_html__( 'The excerpt', 'wp-corekit' ) . '</option>';
                echo '<option value="login"' . selected( 'login', $mode, false ) . '>' . esc_html__( 'The login screen', 'wp-corekit' ) . '</option>';
                echo '</select>';
                echo '</p>';
        }

        /**
         * Saves the meta box values.
         *
         * @param int     $post_id Post ID.
         * @param WP_Post $post    Post object.
         * @return void
         */
        public static function save( $post_id, $post ) {
                if ( ! $post instanceof WP_Post ) {
                        return;
                }

                // Autosave and revisions do not carry the form.
                if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                        return;
                }
                if ( 'revision' === $post->post_type ) {
                        return;
                }

                // The meta box is only on eligible public types.
                $types = self::post_types();
                if ( ! isset( $types[ $post->post_type ] ) ) {
                        return;
                }

                if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE ) ) {
                        return;
                }

                if ( ! current_user_can( 'edit_post', $post_id ) ) {
                        return;
                }

                // Roles: whitelist against real roles, same rule as the settings roles field.
                $raw      = isset( $_POST['wpck_restrict_roles'] ) ? (array) wp_unslash( $_POST['wpck_restrict_roles'] ) : array();
                $valid    = function_exists( 'wp_roles' ) ? array_keys( wp_roles()->get_names() ) : array();
                $chosen   = array();
                foreach ( $raw as $slug ) {
                        if ( is_scalar( $slug ) && in_array( (string) $slug, $valid, true ) ) {
                                $chosen[] = (string) $slug;
                        }
                }
                $chosen = array_values( array_unique( $chosen ) );

                // Mode: whitelist to the two known values.
                $mode_raw = isset( $_POST['wpck_restrict_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['wpck_restrict_mode'] ) ) : 'excerpt';
                $mode     = in_array( $mode_raw, array( 'excerpt', 'login' ), true ) ? $mode_raw : 'excerpt';

                if ( empty( $chosen ) ) {
                        // No roles chosen = no restriction. Clear the meta so the post is public again.
                        delete_post_meta( $post_id, self::META_ROLES );
                        delete_post_meta( $post_id, self::META_MODE );
                        return;
                }

                update_post_meta( $post_id, self::META_ROLES, $chosen );
                update_post_meta( $post_id, self::META_MODE, $mode );
        }

        /**
         * The roles that may view the item, or an empty array when it is public.
         *
         * @param int $post_id Post ID.
         * @return array<int, string>
         */
        public static function restricted_roles( $post_id ) {
                $meta = get_post_meta( (int) $post_id, self::META_ROLES, true );
                if ( ! is_array( $meta ) ) {
                        return array();
                }
                $clean = array();
                foreach ( $meta as $slug ) {
                        if ( is_scalar( $slug ) ) {
                                $clean[] = (string) $slug;
                        }
                }
                return array_values( array_unique( $clean ) );
        }

        /**
         * The mode for an item the viewer may not see.
         *
         * @param int $post_id Post ID.
         * @return string 'excerpt' or 'login'.
         */
        public static function restrict_mode( $post_id ) {
                $mode = get_post_meta( (int) $post_id, self::META_MODE, true );
                return in_array( $mode, array( 'excerpt', 'login' ), true ) ? $mode : 'excerpt';
        }

        /**
         * True when the current user may view the item.
         *
         * Administrators always pass. A post with no restricted roles is public.
         * A logged-out visitor fails any restricted post. A logged-in visitor
         * passes when one of their roles is on the list.
         *
         * @param WP_Post $post Post.
         * @return bool
         */
        public static function can_view( $post ) {
                if ( ! $post instanceof WP_Post ) {
                        return true;
                }

                $roles = self::restricted_roles( $post->ID );
                if ( empty( $roles ) ) {
                        return true;
                }

                // Administrators always see everything, even on the front end.
                if ( current_user_can( 'manage_options' ) ) {
                        return true;
                }

                $user = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
                if ( ! $user || ! $user->exists() ) {
                        return false;
                }

                $user_roles = is_array( $user->roles ) ? array_map( 'strval', $user->roles ) : array();
                foreach ( $roles as $need ) {
                        if ( in_array( (string) $need, $user_roles, true ) ) {
                                return true;
                        }
                }
                return false;
        }

        /**
         * Removes restricted posts the current viewer may not see.
         *
         * Runs on `the_posts`, so it covers the main query, feeds and REST
         * collections that go through WP_Query. Pagination counts include the
         * filtered rows, so a page may show one fewer item than its per-page
         * setting; that is documented in the card.
         *
         * @param array<int, WP_Post> $posts Posts fetched by WP_Query.
         * @param WP_Query            $query  The query.
         * @return array<int, WP_Post>
         */
        public static function filter_posts( $posts, $query ) {
                unset( $query ); // The query object is not used; filtering is by viewer + post meta.

                if ( ! is_array( $posts ) || empty( $posts ) ) {
                        return $posts;
                }

                // Admin queries in wp-admin are left alone so the editor sees every post.
                if ( is_admin() ) {
                        return $posts;
                }

                $kept = array();
                foreach ( $posts as $post ) {
                        if ( self::can_view( $post ) ) {
                                $kept[] = $post;
                        }
                }
                return $kept;
        }

        /**
         * On a single restricted post, show the excerpt or redirect to login.
         *
         * @return void
         */
        public static function gate_single() {
                if ( ! ( is_single() || is_page() ) ) {
                        return;
                }

                $post = get_post();
                if ( ! $post instanceof WP_Post ) {
                        return;
                }

                if ( self::can_view( $post ) ) {
                        return;
                }

                $mode = self::restrict_mode( $post->ID );

                if ( 'login' === $mode ) {
                        $redirect = (string) ( function_exists( 'wp_get_raw_referer' ) ? wp_get_raw_referer() : '' );
                        if ( '' === $redirect ) {
                                // No referer: fall back to the current request path so login returns here.
                                $uri      = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
                                $redirect = (string) home_url( $uri );
                        }
                        wp_safe_redirect( wp_login_url( esc_url_raw( $redirect ) ), 302 );
                        exit;
                }

                // Excerpt mode: replace the content with the excerpt and a notice.
                add_filter( 'the_content', array( __CLASS__, 'excerpt_body' ), 20 );
        }

        /**
         * Replaces the content with the excerpt and a notice for a restricted viewer.
         *
         * @param string $content Post content.
         * @return string
         */
        public static function excerpt_body( $content ) {
                $post = get_post();
                if ( ! $post instanceof WP_Post || self::can_view( $post ) ) {
                        return $content;
                }

                $excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( (string) $post->post_content, 55, '&hellip;' );
                $notice  = __( 'You do not have a role that may read the full text. The excerpt is shown below; the rest is restricted.', 'wp-corekit' );

                return '<div class="wpck-restricted-excerpt"><p>' . esc_html( $notice ) . '</p>' . wpautop( esc_html( $excerpt ) ) . '</div>';
        }

        /**
         * Refuses a single restricted post on REST to an unauthorized caller.
         *
         * Collections are filtered by `the_posts`; this covers a direct GET
         * /wp/v2/posts/123 that would otherwise bypass the query filter.
         *
         * @param WP_REST_Response $response The response.
         * @param WP_Post          $post     The post.
         * @param WP_REST_Request  $request  The request.
         * @return WP_REST_Response
         */
        public static function rest_prepare( $response, $post, $request ) {
                if ( ! $post instanceof WP_Post ) {
                        return $response;
                }

                // A caller who can edit the post (its author or an editor) can read it.
                if ( self::can_view( $post ) || current_user_can( 'edit_post', $post->ID ) ) {
                        return $response;
                }

                // Single requests get a 403; collection items are dropped by the_posts.
                if ( 'GET' === strtoupper( (string) $request->get_method() ) ) {
                        $response->set_status( 403 );
                        $response->set_data(
                                array(
                                        'code'    => 'wpck_content_restricted',
                                        'message' => __( 'You do not have a role that may view this item.', 'wp-corekit' ),
                                        'data'    => array( 'status' => 403 ),
                                )
                        );
                }

                return $response;
        }
}
