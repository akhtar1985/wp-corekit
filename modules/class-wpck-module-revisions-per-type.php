<?php
/**
 * Module: Revision limit per post type.
 *
 * Extends the global revisions limit by allowing limits to be set per post type,
 * or disabling revisions entirely for chosen post types. Uses wp_revisions_to_keep
 * with the post object passed in.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Per-post-type revision limit module.
 *
 * @package WPCK
 */
final class WPCK_Module_Revisions_Per_Type {

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings.
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );
                add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'filter_revisions_to_keep' ), 20, 2 );
        }

        /**
         * Revision limits per post type.
         *
         * The settings screen stores one key per post type (`revisions_limit_post`,
         * `revisions_limit_page`). A site that wants a custom post type adds its limit
         * through `wpck_revisions_types`; a type that is absent from the map keeps the
         * limit WordPress or another plugin already decided.
         *
         * @return array<string, int>
         */
        public static function limits() {
                $settings = WPCK_Settings::get();
                $limits   = array();

                foreach ( array_keys( WPCK_Settings::schema() ) as $key ) {
                        if ( 0 !== strpos( (string) $key, 'revisions_limit_' ) ) {
                                continue;
                        }
                        $type            = substr( (string) $key, strlen( 'revisions_limit_' ) );
                        $limits[ $type ] = max( 0, min( 50, (int) $settings[ $key ] ) );
                }

                /**
                 * Filters the per-type revision limits.
                 *
                 * The map is built from the two settings keys (`revisions_limit_post`,
                 * `revisions_limit_page`); this filter lets a site add a limit for a
                 * custom post type without a setting of its own. A value of 0 disables
                 * revisions for that type.
                 *
                 * @param array<string, int> $limits Map of post type slug => revision limit.
                 */
                return (array) apply_filters( 'wpck_revisions_types', $limits );
        }

        /**
         * Filter revisions to keep based on post type settings.
         *
         * @param int         $num  Number of revisions to keep.
         * @param WP_Post|int $post Post object or ID.
         * @return int
         */
        public static function filter_revisions_to_keep( $num, $post ) {
                $post = get_post( $post );
                if ( ! $post instanceof WP_Post ) {
                        return $num;
                }

                $limits = self::limits();
                if ( ! array_key_exists( $post->post_type, $limits ) ) {
                        return $num;
                }

                return max( 0, min( 50, (int) $limits[ $post->post_type ] ) );
        }
}
