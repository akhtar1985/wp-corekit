<?php
/**
 * Module: Disable Gutenberg per Post Type.
 *
 * Forces the classic editor for selected post types by filtering
 * 'use_block_editor_for_post_type'.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Block editor disabling module.
 *
 * @package WPCK
 */
final class WPCK_Module_Disable_Gutenberg {

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings.
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );
                add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'filter_block_editor' ), 20, 2 );
        }

        /**
         * Post types with the block editor turned off.
         *
         * The settings screen stores one key per post type (`disable_gutenberg_post`,
         * `disable_gutenberg_page`), so those keys are read directly instead of looping
         * every public post type for a key that cannot exist. A site that wants a custom
         * post type adds it through `wpck_disable_gutenberg_types`.
         *
         * @return array<string, bool>
         */
        public static function types() {
                $settings = WPCK_Settings::get();
                $types    = array();

                foreach ( array_keys( WPCK_Settings::schema() ) as $key ) {
                        if ( 0 === strpos( (string) $key, 'disable_gutenberg_' ) ) {
                                $types[ substr( (string) $key, strlen( 'disable_gutenberg_' ) ) ] = ! empty( $settings[ $key ] );
                        }
                }

                /**
                 * Filters the post types that get the classic editor forced on when the
                 * module is enabled.
                 *
                 * The map is built from the two settings keys (`disable_gutenberg_post`,
                 * `disable_gutenberg_page`); this filter lets a site add or remove a
                 * custom post type without a setting of its own.
                 *
                 * @param array<string, bool> $types Map of post type slug => whether the
                 *                                    classic editor is forced for it.
                 */
                return (array) apply_filters( 'wpck_disable_gutenberg_types', $types );
        }

        /**
         * Disable block editor for configured post types.
         *
         * @param bool   $use_block_editor Whether to use block editor.
         * @param string $post_type Post type slug.
         * @return bool
         */
        public static function filter_block_editor( $use_block_editor, $post_type ) {
                $settings = WPCK_Settings::get();

                if ( empty( $settings['enable_disable_gutenberg'] ) ) {
                        return $use_block_editor;
                }

                $types = self::types();
                if ( ! empty( $types[ $post_type ] ) ) {
                        return false;
                }

                return $use_block_editor;
        }
}
