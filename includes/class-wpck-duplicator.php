<?php
/**
 * Shared post duplication service.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Creates draft copies for any editable, UI-visible post type.
 *
 * @package WPCK
 */
final class WPCK_Duplicator {

        /** Meta keys that belong to the original's edit state and must not be copied. */
        const SKIP_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time' );

        /**
         * Checks whether the current user may duplicate a post.
         *
         * @param WP_Post $post Source post.
         * @return bool
         */
        public static function can_duplicate( WP_Post $post ) {
                if ( 'attachment' === $post->post_type || 'revision' === $post->post_type ) {
                        return false;
                }
                $type = get_post_type_object( $post->post_type );
                if ( ! $type || ! $type->show_ui ) {
                        return false;
                }
                return current_user_can( 'edit_post', $post->ID ) && current_user_can( $type->cap->create_posts );
        }

        /**
         * Creates a draft copy.
         *
         * @param WP_Post $post Source post.
         * @return int New post ID, or 0 on failure.
         */
        public static function duplicate( WP_Post $post ) {
                $new_id = wp_insert_post(
                        array(
                                'post_type'      => $post->post_type,
                                'post_status'    => 'draft',
                                'post_title'     => $post->post_title . ' ' . __( '(Copy)', 'wp-corekit' ),
                                'post_content'   => $post->post_content,
                                'post_excerpt'   => $post->post_excerpt,
                                'post_parent'    => $post->post_parent,
                                'menu_order'     => $post->menu_order,
                                'comment_status' => $post->comment_status,
                                'ping_status'    => $post->ping_status,
                                'post_author'    => get_current_user_id(),
                        ),
                        true
                );

                if ( is_wp_error( $new_id ) || ! $new_id ) {
                        return 0;
                }

                foreach ( get_post_meta( $post->ID ) as $key => $values ) {
                        if ( in_array( $key, self::SKIP_META, true ) ) {
                                continue;
                        }
                        foreach ( $values as $value ) {
                                // get_post_meta() already returns deserialized values — WordPress
                                // core calls maybe_unserialize() internally when reading the meta
                                // row. Calling it again here was redundant and opened an unnecessary
                                // PHP object-injection surface if the database were ever poisoned.
                                // The value is passed straight through now.
                                add_post_meta( $new_id, $key, $value );
                        }
                }

                foreach ( get_object_taxonomies( $post->post_type, 'names' ) as $taxonomy ) {
                        $term_ids = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
                        if ( ! is_wp_error( $term_ids ) && ! empty( $term_ids ) ) {
                                wp_set_object_terms( $new_id, array_map( 'intval', $term_ids ), $taxonomy );
                        }
                }

                return (int) $new_id;
        }
}
