<?php
/**
 * Module: Maintenance and coming-soon mode.
 *
 * Shows a 503 page with a Retry-After header to visitors who are not allowed
 * through, and leaves the sign-in screen, wp-admin, REST, cron, the XML-RPC
 * health check and the customizer alone. Nothing is enqueued: the page is
 * plain markup built here.
 *
 * A WPCK_DISABLE_MAINTENANCE constant in wp-config.php switches it off even
 * when the setting is on, so a mistake in the bypass roles cannot lock the
 * site's own administrator out.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Maintenance and coming-soon mode.
 *
 * @package WPCK
 */
final class WPCK_Module_Maintenance {

        /**
         * How long the 503 tells crawlers and clients to wait, in seconds.
         */
        const RETRY_AFTER = 3600;

        /**
         * Current settings for this request.
         *
         * @var array<string, mixed>
         */
        private static $settings = array();

        /**
         * Boots the module.
         *
         * @param array<string, mixed> $settings Current settings.
         * @return void
         */
        public static function boot( $settings ) {
                self::$settings = is_array( $settings ) ? $settings : array();

                // The constant switches the page off; the class stays usable so the
                // settings screen and the harness can still read its helpers.
                if ( self::kill_switch() ) {
                        return;
                }

                // Both fire on the front end only: template_redirect for the page itself and
                // the set_status_header filter for a theme that sends a status earlier.
                add_action( 'template_redirect', array( __CLASS__, 'maybe_show' ), 0 );
                add_filter( 'set_status_header', array( __CLASS__, 'filter_status' ), 10, 2 );
        }

        /**
         * Drops the request cache. Used by the harness, which reseeds settings per scenario.
         *
         * @return void
         */
        public static function reset() {
                self::$settings = array();
        }

        /**
         * Whether the wp-config.php constant switches the module off.
         *
         * @return bool
         */
        public static function kill_switch() {
                return defined( 'WPCK_DISABLE_MAINTENANCE' ) && WPCK_DISABLE_MAINTENANCE;
        }

        /**
         * Whether the mode should apply to this request.
         *
         * Asked without arguments it answers for the current request; asked with
         * arguments it answers for a described one, which is what the tests drive.
         *
         * @param array<string, mixed> $context Optional. Keys: is_admin, login, rest, cron, xmlrpc, ajax,
         *                                    embed, robots, not_found, constant, enabled, roles, user_id.
         * @return bool
         */
        public static function applies( $context = array() ) {
                $context = is_array( $context ) ? $context : array();

                if ( self::flag( $context, 'constant', array( __CLASS__, 'kill_switch' ) ) ) {
                        return false;
                }

                if ( ! self::flag( $context, 'enabled', array( __CLASS__, 'enabled' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'is_admin', 'is_admin' ) ) {
                        return false;
                }

                if ( self::flag( $context, 'login', array( __CLASS__, 'is_login' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'rest', array( __CLASS__, 'is_rest' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'cron', array( __CLASS__, 'is_cron' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'xmlrpc', array( __CLASS__, 'is_xmlrpc' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'ajax', array( __CLASS__, 'is_ajax' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'embed', array( __CLASS__, 'is_embed' ) ) ) {
                        return false;
                }

                // A 404 keeps its 404: the mode is not a way to hide a missing page.
                if ( self::flag( $context, 'not_found', array( __CLASS__, 'is_not_found' ) ) ) {
                        return false;
                }

                if ( self::flag( $context, 'robots', array( __CLASS__, 'is_robots' ) ) ) {
                        return false;
                }

                return ! self::may_bypass( $context );
        }

        /**
         * Whether a signed-in visitor has one of the bypass roles.
         *
         * The administrator role is never asked: it bypasses whatever the stored
         * roles say.
         *
         * @param array<string, mixed> $context Optional. user_id, roles.
         * @return bool
         */
        public static function may_bypass( $context = array() ) {
                $context = is_array( $context ) ? $context : array();
                $user_id = array_key_exists( 'user_id', $context ) ? (int) $context['user_id'] : get_current_user_id();

                if ( $user_id <= 0 ) {
                        return false;
                }

                if ( user_can( $user_id, 'manage_options' ) ) {
                        return true;
                }

                $roles = array_key_exists( 'roles', $context ) ? $context['roles'] : self::bypass_roles();
                $roles = is_array( $roles ) ? $roles : array();
                if ( empty( $roles ) ) {
                        return false;
                }

                $user = get_userdata( $user_id );
                if ( ! $user ) {
                        return false;
                }

                return (bool) array_intersect( $roles, (array) $user->roles );
        }

        /**
         * The stored bypass roles, as slugs.
         *
         * @return string[]
         */
        public static function bypass_roles() {
                $roles = isset( self::$settings['maintenance_roles'] ) ? self::$settings['maintenance_roles'] : array();
                return is_array( $roles ) ? array_values( array_map( 'strval', $roles ) ) : array();
        }

        /**
         * Shows the page when the mode applies to this request.
         *
         * @return void
         */
        public static function maybe_show() {
                if ( ! self::applies() ) {
                        return;
                }

                self::render();
        }

        /**
         * Sends the 503 with its Retry-After and the stored message, then stops.
         *
         * @return void
         */
        public static function render() {
                if ( ! headers_sent() ) {
                        header( 'Retry-After: ' . self::RETRY_AFTER, true, 503 );
                }

                // wp_die() escapes both strings itself, title and message.
                // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
                wp_die(
                        self::message(),
                        self::title(),
                        array(
                                'response'  => 503,
                                // The code names this page; back_link stays false so no link to
                                // wp-admin is offered to a visitor who cannot sign in there.
                                'code'      => 'wpck_maintenance',
                                'back_link' => false,
                        )
                );
                // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
        }

        /**
         * Turns a status the theme sent into the maintenance status.
         *
         * @param int|string $code HTTP status code.
         * @param string     $description Status description. Unused.
         * @return int|string
         */
        public static function filter_status( $code, $description = '' ) {
                unset( $description );
                return self::applies() ? 503 : $code;
        }

        /**
         * The page heading.
         *
         * @return string
         */
        public static function title() {
                $stored = isset( self::$settings['maintenance_title'] ) && is_scalar( self::$settings['maintenance_title'] ) ? trim( (string) self::$settings['maintenance_title'] ) : '';

                if ( '' === $stored ) {
                        $coming = isset( self::$settings['maintenance_mode'] ) && 'coming_soon' === (string) self::$settings['maintenance_mode'];
                        $stored = $coming ? __( 'Coming soon', 'wp-corekit' ) : __( 'Down for maintenance', 'wp-corekit' );
                }

                $title = apply_filters( 'wpck_maintenance_title', $stored );
                return is_string( $title ) && '' !== trim( $title ) ? trim( $title ) : $stored;
        }

        /**
         * The page body: the stored message, or the fallback, with a line of HTML.
         *
         * @return string
         */
        public static function message() {
                $stored = isset( self::$settings['maintenance_message'] ) && is_scalar( self::$settings['maintenance_message'] ) ? (string) self::$settings['maintenance_message'] : '';
                $stored = trim( wp_kses_post( $stored ) );

                if ( '' === $stored ) {
                        $stored = '<p>' . esc_html__( 'We are making a few changes and will be back shortly.', 'wp-corekit' ) . '</p>';
                }

                // The wait line is plain text in its own paragraph; the stored part went
                // through wp_kses_post() on save as well as here.
                $message = $stored . '<p>' . esc_html( sprintf( /* translators: %d: minutes until the page is due to return. */ __( 'This page is due back in about %d minutes.', 'wp-corekit' ), (int) ( self::RETRY_AFTER / 60 ) ) ) . '</p>';
                $message = apply_filters( 'wpck_maintenance_message', $message );
                return is_string( $message ) ? $message : '';
        }

        /**
         * Whether the module is switched on.
         *
         * @return bool
         */
        public static function enabled() {
                return ! empty( self::$settings['enable_maintenance'] );
        }

        /**
         * Whether this is the sign-in screen, including its actions and the reset flow.
         *
         * @return bool
         */
        public static function is_login() {
                if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
                        return true;
                }

                $script = isset( $_SERVER['SCRIPT_NAME'] ) && is_string( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '';
                return 'wp-login.php' === basename( $script );
        }

        /**
         * Whether this is a REST request.
         *
         * @return bool
         */
        public static function is_rest() {
                if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'REST_API_REQUEST' ) && REST_API_REQUEST ) ) {
                        return true;
                }

                return isset( $GLOBALS['wp']->query_vars['rest_route'] );
        }

        /**
         * Whether this is a cron request.
         *
         * @return bool
         */
        public static function is_cron() {
                return ( defined( 'DOING_CRON' ) && DOING_CRON ) || isset( $_GET['doing_wp_cron'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only to skip cron requests; nothing is changed.
        }

        /**
         * Whether this is an XML-RPC request, including the health check that Jetpack polls.
         *
         * @return bool
         */
        public static function is_xmlrpc() {
                return ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_DOING_XMLRPC' ) && WP_DOING_XMLRPC );
        }

        /**
         * Whether this is an admin-ajax request.
         *
         * @return bool
         */
        public static function is_ajax() {
                return wp_doing_ajax() || ( defined( 'DOING_AJAX' ) && DOING_AJAX );
        }

        /**
         * Whether this is an embed request.
         *
         * @return bool
         */
        public static function is_embed() {
                return is_embed() || ( isset( $GLOBALS['wp']->query_vars['embed'] ) && $GLOBALS['wp']->query_vars['embed'] );
        }

        /**
         * Whether robots.txt is being served.
         *
         * The mode tells crawlers the site is down with a 503; robots.txt is how they
         * are told to wait, so it stays readable.
         *
         * @return bool
         */
        public static function is_robots() {
                return ( function_exists( 'is_robots' ) && is_robots() ) || ( isset( $GLOBALS['wp']->query_vars['robots'] ) && $GLOBALS['wp']->query_vars['robots'] );
        }

        /**
         * Whether the query so far is a 404.
         *
         * @return bool
         */
        public static function is_not_found() {
                return ( function_exists( 'is_404' ) && is_404() ) || ( isset( $GLOBALS['wp']->query_vars['error'] ) && '404' === (string) $GLOBALS['wp']->query_vars['error'] );
        }

        /**
         * Reads one flag from the context, or calls the live check when it is absent.
         *
         * @param array<string, mixed> $context Context array.
         * @param string               $key     Key to read.
         * @param callable             $live    Live check for the current request.
         * @return bool
         */
        private static function flag( array $context, $key, $live ) {
                if ( array_key_exists( $key, $context ) ) {
                        return (bool) $context[ $key ];
                }
                return (bool) call_user_func( $live );
        }
}
