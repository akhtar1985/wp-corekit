<?php
/**
 * Single-content export and import.
 *
 * One post or page leaves the site as one JSON file — its fields, the custom
 * fields a policy allows, and the terms it sits under — and comes back as a
 * draft. Nothing existing is edited or deleted by an import: it always creates a
 * new row, and the row it created can be thrown away again for a few hours.
 *
 * The file is untrusted input, so this class is where every rule lives:
 * no value is ever unserialised, no meta key starting with an underscore is
 * read or written, a term that is not on the site is counted and skipped rather
 * than created, and the post type must be one the importer may write to.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * Content transfer service.
 *
 * @package WPCK
 */
final class WPCK_Content_Transfer {

        /** Name written into every exported file. */
        const EXPORTER = 'wp-corekit-content';

        /** File layout version. A file claiming a higher number is refused. */
        const SCHEMA_VERSION = 1;

        /** Largest accepted import file, in bytes. */
        const MAX_IMPORT_SIZE = 1048576;

        /** Custom fields read from one post, and written back. */
        const MAX_META = 100;

        /** Longest single meta value carried, in characters. */
        const MAX_VALUE = 60000;

        /** Entries in one meta array value. */
        const MAX_ARRAY = 50;

        /** Terms listed per taxonomy in one file. */
        const MAX_TERMS = 100;

        /** How long a previewed file waits for confirmation. */
        const PREVIEW_TTL = HOUR_IN_SECONDS;

        /** How long the row an import created can be thrown away again. */
        const UNDO_TTL = 6 * HOUR_IN_SECONDS;

        /** Transient prefix for the file waiting for this user's confirmation. */
        const PREVIEW_KEY = 'wpck_content_preview_';

        /** Transient prefix for the row the last import created. */
        const UNDO_KEY = 'wpck_content_imported_';

        /** Meta key marking a row this plugin created. Underscored, so it never travels in a file. */
        const MARKER = '_wpck_content_import';

        /** Post fields a file may carry, and the shape each must have. */
        const FIELDS = array(
                'post_type'      => 'key',
                'post_title'     => 'text',
                'post_content'   => 'content',
                'post_excerpt'   => 'text',
                'post_name'      => 'slug',
                'comment_status' => 'open',
                'ping_status'    => 'open',
                'menu_order'     => 'int',
                '_wp_page_template' => 'template',
        );

        /**
         * Whether this post may leave the site.
         *
         * @param WP_Post|int $post Post or its ID.
         * @return bool
         */
        public static function can_export( $post ) {
                $post = is_int( $post ) ? get_post( $post ) : $post;

                if ( ! $post instanceof WP_Post ) {
                        return false;
                }

                $type = get_post_type_object( $post->post_type );
                if ( ! $type || ! $type->show_ui || ! $type->public ) {
                        return false;
                }

                if ( in_array( $post->post_type, array( 'revision', 'nav_menu_item', 'attachment' ), true ) ) {
                        return false;
                }

                return current_user_can( 'edit_post', (int) $post->ID );
        }

        /**
         * Post types an import may write, as keys with their labels.
         *
         * @return array<string, string>
         */
        public static function import_types() {
                $out = array();

                foreach ( get_post_types( array( 'public' => true, 'show_ui' => true ), 'objects' ) as $type ) {
                        if ( in_array( $type->name, array( 'revision', 'nav_menu_item', 'attachment' ), true ) ) {
                                continue;
                        }
                        if ( ! current_user_can( $type->cap->edit_posts ) ) {
                                continue;
                        }
                        $out[ $type->name ] = (string) $type->labels->name;
                }

                return $out;
        }

        /**
         * Builds the file contents for one post.
         *
         * @param WP_Post $post Source post.
         * @return array<string, mixed>
         */
        public static function payload( WP_Post $post ) {
                $meta  = self::read_meta( (int) $post->ID );
                $terms = self::read_terms( $post );

                return array(
                        'plugin'         => self::EXPORTER,
                        'plugin_version' => WPCK_VERSION,
                        'schema_version' => self::SCHEMA_VERSION,
                        'exported_at'    => gmdate( 'c' ),
                        'source'         => array(
                                'id'    => (int) $post->ID,
                                'type'  => (string) $post->post_type,
                                'status' => (string) $post->post_status,
                                'date'  => (string) $post->post_date_gmt,
                                'link'  => (string) get_permalink( $post ),
                        ),
                        'post'           => array(
                                'post_type'      => (string) $post->post_type,
                                'post_title'     => (string) $post->post_title,
                                'post_content'   => (string) $post->post_content,
                                'post_excerpt'   => (string) $post->post_excerpt,
                                'post_name'      => (string) $post->post_name,
                                'comment_status' => (string) $post->comment_status,
                                'ping_status'    => (string) $post->ping_status,
                                'menu_order'     => (int) $post->menu_order,
                                '_wp_page_template' => (string) get_post_meta( $post->ID, '_wp_page_template', true ),
                        ),
                        'meta'           => $meta['values'],
                        'terms'          => $terms['values'],
                        'left_out'       => array(
                                'meta'      => (int) $meta['skipped'],
                                'terms'     => (int) $terms['skipped'],
                                'author'    => true,
                                'date'      => true,
                                'image'     => has_post_thumbnail( $post ) ? true : false,
                                'comments'  => (int) get_comments_number( $post ),
                                'children'  => 'page' === $post->post_type ? (int) count( get_children( array( 'post_parent' => (int) $post->ID, 'post_status' => 'any' ) ) ) : 0,
                        ),
                );
        }

        /**
         * The custom fields a file may carry, and the count of what was left out.
         *
         * Only public keys are read: a key that begins with an underscore belongs to
         * the edit state of the row, to a plugin, or to the relationship between two
         * rows, and copying it to a new row is how a site gets corrupted.
         *
         * @param int $post_id Post ID.
         * @return array{values: array<string, mixed>, skipped: int}
         */
        public static function read_meta( $post_id ) {
                $values  = array();
                $skipped = 0;
                $all     = get_post_meta( (int) $post_id );

                foreach ( (array) $all as $key => $stored ) {
                        if ( ! self::may_carry_key( $key ) ) {
                                if ( ! in_array( $key, self::always_local(), true ) ) {
                                        ++$skipped;
                                }
                                continue;
                        }

                        $clean = self::clean_value( $stored );
                        if ( null === $clean ) {
                                ++$skipped;
                                continue;
                        }

                        if ( count( $values ) >= self::MAX_META ) {
                                ++$skipped;
                                continue;
                        }

                        $values[ (string) $key ] = $clean;
                }

                /**
                 * Keys a site wants carried that the policy refused, or refuses.
                 *
                 * @param array<string, mixed> $values  The keys chosen so far.
                 * @param int                  $post_id The post being read.
                 */
                $values = apply_filters( 'wpck_content_transfer_meta', $values, (int) $post_id );

                return array(
                        'values'  => is_array( $values ) ? $values : array(),
                        'skipped' => $skipped,
                );
        }

        /**
         * The terms a post sits under, as slugs per taxonomy.
         *
         * @param WP_Post $post Source post.
         * @return array{values: array<string, array<int, string>>, skipped: int}
         */
        public static function read_terms( WP_Post $post ) {
                $values  = array();
                $skipped = 0;

                foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
                        if ( ! $taxonomy->show_ui ) {
                                ++$skipped;
                                continue;
                        }

                        $terms = wp_get_object_terms( (int) $post->ID, $taxonomy->name, array( 'orderby' => 'term_order' ) );
                        if ( is_wp_error( $terms ) || empty( $terms ) ) {
                                continue;
                        }

                        $slugs = array();
                        foreach ( array_slice( $terms, 0, self::MAX_TERMS ) as $term ) {
                                $slugs[] = (string) $term->slug;
                        }
                        $skipped += max( 0, count( $terms ) - self::MAX_TERMS );

                        if ( ! empty( $slugs ) ) {
                                $values[ $taxonomy->name ] = $slugs;
                        }
                }

                return array(
                        'values'  => $values,
                        'skipped' => $skipped,
                );
        }

        /**
         * Whether a meta key is allowed to travel in a file.
         *
         * @param string $key Meta key.
         * @return bool
         */
        public static function may_carry_key( $key ) {
                $key = (string) $key;

                if ( '' === $key || '_' === $key[0] ) {
                        return false;
                }

                if ( ! preg_match( '/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,127}$/', $key ) ) {
                        return false;
                }

                if ( in_array( $key, self::always_local(), true ) ) {
                        return false;
                }

                if ( class_exists( 'WPCK_Duplicator' ) && in_array( $key, WPCK_Duplicator::SKIP_META, true ) ) {
                        return false;
                }

                /**
                 * Blocks a public key from leaving or entering the site through a file.
                 *
                 * @param bool   $may  True when the key may travel.
                 * @param string $key  Meta key.
                 */
                return (bool) apply_filters( 'wpck_content_transfer_may_carry', true, $key );
        }

        /**
         * Keys that belong to the site rather than to the content.
         *
         * @return array<int, string>
         */
        private static function always_local() {
                return array( 'enclosure', '_wpck_content_import', 'wpck_order', '_wpck_term_colour', '_wpck_term_icon', '_wpck_term_image' );
        }

        /**
         * Brings stored meta rows down to a value a file may hold.
         *
         * `get_post_meta()` returns every row of the key as a list of raw strings.
         * Nothing here unserialises: a value that was stored as a serialized string
         * stays a string, and an object-shaped string is refused rather than run.
         *
         * @param array<int, mixed> $stored Rows for one key.
         * @return array<int, string|int|float|bool>|string|int|float|bool|null Null when refused.
         */
        private static function clean_value( $stored ) {
                if ( ! is_array( $stored ) ) {
                        return null;
                }

                $out = array();
                foreach ( array_slice( $stored, 0, self::MAX_ARRAY ) as $one ) {
                        if ( is_array( $one ) ) {
                                // Already-decoded arrays come from a few plugins; flatten to scalars only.
                                $flat = array();
                                foreach ( $one as $inner ) {
                                        if ( ! is_scalar( $inner ) ) {
                                                continue 2;
                                        }
                                        $flat[] = self::clean_scalar( $inner );
                                }
                                $out[] = $flat;
                                continue;
                        }

                        if ( ! is_scalar( $one ) ) {
                                return null;
                        }

                        $out[] = self::clean_scalar( $one );
                }

                if ( empty( $out ) ) {
                        return null;
                }

                return 1 === count( $out ) ? $out[0] : $out;
        }

        /**
         * Trims and caps one scalar.
         *
         * @param scalar $value Raw value.
         * @return string|int|float|bool
         */
        private static function clean_scalar( $value ) {
                if ( is_bool( $value ) ) {
                        return $value;
                }

                if ( is_int( $value ) || is_float( $value ) ) {
                        return $value;
                }

                $text = (string) $value;

                if ( strlen( $text ) > self::MAX_VALUE ) {
                        $text = substr( $text, 0, self::MAX_VALUE );
                }

                return wp_check_invalid_utf8( $text, true );
        }

        /**
         * Checks a decoded file and returns what an import would create.
         *
         * @param mixed $data Decoded JSON.
         * @return array<string, mixed>|WP_Error
         */
        public static function parse( $data ) {
                if ( ! is_array( $data ) ) {
                        return new WP_Error( 'wpck_content_format', __( 'This file does not contain a content object.', 'wp-corekit' ) );
                }

                if ( ! isset( $data['plugin'] ) || self::EXPORTER !== $data['plugin'] ) {
                        return new WP_Error( 'wpck_content_plugin', __( 'This file was not exported by WP CoreKit content transfer.', 'wp-corekit' ) );
                }

                $schema = isset( $data['schema_version'] ) ? absint( $data['schema_version'] ) : 0;
                if ( $schema > self::SCHEMA_VERSION ) {
                        return new WP_Error(
                                'wpck_content_schema',
                                sprintf(
                                        /* translators: 1: layout version of the file, 2: layout version this site understands. */
                                        __( 'This file uses layout %1$s, newer than this version of the plugin understands (%2$s). Update WP CoreKit first.', 'wp-corekit' ),
                                        number_format_i18n( $schema ),
                                        number_format_i18n( self::SCHEMA_VERSION )
                                )
                        );
                }

                if ( ! isset( $data['post'] ) || ! is_array( $data['post'] ) ) {
                        return new WP_Error( 'wpck_content_missing', __( 'The file has no post in it.', 'wp-corekit' ) );
                }

                $fields = self::clean_fields( $data['post'] );
                if ( is_wp_error( $fields ) ) {
                        return $fields;
                }

                $meta  = self::clean_meta( isset( $data['meta'] ) ? $data['meta'] : array() );
                $terms = self::clean_terms( isset( $data['terms'] ) ? $data['terms'] : array(), $fields['post_type'] );

                return array(
                        'plugin_version' => isset( $data['plugin_version'] ) ? (string) $data['plugin_version'] : '',
                        'exported_at'    => isset( $data['exported_at'] ) ? (string) $data['exported_at'] : '',
                        'source'         => isset( $data['source'] ) && is_array( $data['source'] ) ? $data['source'] : array(),
                        'left_out'       => isset( $data['left_out'] ) && is_array( $data['left_out'] ) ? $data['left_out'] : array(),
                        'fields'         => $fields,
                        'meta'           => $meta['values'],
                        'meta_refused'   => (int) $meta['refused'],
                        'terms'          => $terms['values'],
                        'terms_refused'  => (int) $terms['refused'],
                );
        }

        /**
         * Brings the post part of a file down to fields this site will accept.
         *
         * @param array<string, mixed> $post Raw `post` object.
         * @return array<string, mixed>|WP_Error
         */
        private static function clean_fields( array $post ) {
                $types = self::import_types();
                $type  = isset( $post['post_type'] ) ? sanitize_key( (string) $post['post_type'] ) : '';

                if ( '' === $type ) {
                        return new WP_Error( 'wpck_content_type_missing', __( 'The file does not name a post type.', 'wp-corekit' ) );
                }

                if ( ! isset( $types[ $type ] ) ) {
                        return new WP_Error(
                                'wpck_content_type',
                                sprintf(
                                        /* translators: %s: post type name from the file. */
                                        __( 'This file holds a %s, which you cannot create here.', 'wp-corekit' ),
                                        '<code>' . esc_html( $type ) . '</code>'
                                )
                        );
                }

                $out = array(
                        'post_type'      => $type,
                        'post_title'     => '',
                        'post_content'   => '',
                        'post_excerpt'   => '',
                        'post_name'      => '',
                        'comment_status' => 'open',
                        'ping_status'    => 'closed',
                        'menu_order'     => 0,
                        'template'       => '',
                );

                foreach ( self::FIELDS as $key => $kind ) {
                        if ( ! isset( $post[ $key ] ) || ! is_scalar( $post[ $key ] ) ) {
                                continue;
                        }

                        $value = (string) $post[ $key ];

                        if ( 'key' === $kind ) {
                                continue;
                        }

                        if ( 'int' === $kind ) {
                                $out[ $key ] = absint( $value );
                                continue;
                        }

                        if ( 'open' === $kind ) {
                                $out[ $key ] = ( 'open' === $value ) ? 'open' : 'closed';
                                continue;
                        }

                        if ( 'template' === $kind ) {
                                $out['template'] = self::clean_template( $value, $type );
                                continue;
                        }

                        if ( 'content' === $kind ) {
                                $out['post_content'] = wp_kses_post( $value );
                                continue;
                        }

                        if ( 'slug' === $kind ) {
                                $out['post_name'] = sanitize_title( $value );
                                continue;
                        }

                        $out[ $key ] = sanitize_text_field( $value );
                }

                if ( '' === trim( $out['post_title'] ) && '' === trim( $out['post_content'] ) ) {
                        return new WP_Error( 'wpck_content_empty', __( 'The file holds a post with neither a title nor content.', 'wp-corekit' ) );
                }

                return $out;
        }

        /**
         * A page template, only when the theme actually offers it.
         *
         * @param string $value Raw value.
         * @param string $type  Post type.
         * @return string
         */
        private static function clean_template( $value, $type ) {
                $value = sanitize_text_field( $value );

                if ( '' === $value || 'default' === $value || 'page' !== $type ) {
                        return '';
                }

                return array_key_exists( $value, (array) wp_get_theme()->get_page_templates() ) ? $value : '';
        }

        /**
         * Reads the meta part of a file through the same policy as the export.
         *
         * @param mixed $meta Raw `meta` object.
         * @return array{values: array<string, mixed>, refused: int}
         */
        private static function clean_meta( $meta ) {
                $values  = array();
                $refused = 0;

                if ( ! is_array( $meta ) ) {
                        return array(
                                'values'  => array(),
                                'refused' => 1,
                        );
                }

                foreach ( $meta as $key => $value ) {
                        if ( ! is_string( $key ) || ! self::may_carry_key( $key ) ) {
                                ++$refused;
                                continue;
                        }

                        if ( is_array( $value ) ) {
                                $clean = array();
                                foreach ( array_slice( $value, 0, self::MAX_ARRAY ) as $one ) {
                                        if ( ! is_scalar( $one ) ) {
                                                continue;
                                        }
                                        $clean[] = self::clean_scalar( $one );
                                }
                                if ( empty( $clean ) ) {
                                        ++$refused;
                                        continue;
                                }
                                $values[ $key ] = $clean;
                                continue;
                        }

                        if ( ! is_scalar( $value ) ) {
                                ++$refused;
                                continue;
                        }

                        $values[ $key ] = self::clean_scalar( $value );

                        if ( count( $values ) >= self::MAX_META ) {
                                break;
                        }
                }

                return array(
                        'values'  => $values,
                        'refused' => $refused,
                );
        }

        /**
         * Keeps only taxonomies the target type uses, and slugs that exist here.
         *
         * A term is never created by an import. A file from another site names slugs
         * this site may not have, and inventing categories the owner did not ask for
         * is a worse surprise than reporting that they were skipped.
         *
         * @param mixed  $terms Raw `terms` object.
         * @param string $type  Post type the row will get.
         * @return array{values: array<string, array<int, int>>, refused: int}
         */
        private static function clean_terms( $terms, $type ) {
                $values  = array();
                $refused = 0;

                if ( ! is_array( $terms ) ) {
                        return array(
                                'values'  => array(),
                                'refused' => 1,
                        );
                }

                $allowed = get_object_taxonomies( $type );

                foreach ( $terms as $taxonomy => $slugs ) {
                        $taxonomy = sanitize_key( (string) $taxonomy );

                        if ( '' === $taxonomy || ! in_array( $taxonomy, $allowed, true ) || ! is_array( $slugs ) ) {
                                $refused += is_array( $slugs ) ? count( $slugs ) : 1;
                                continue;
                        }

                        $ids = array();
                        foreach ( array_slice( $slugs, 0, self::MAX_TERMS ) as $slug ) {
                                if ( ! is_scalar( $slug ) ) {
                                        ++$refused;
                                        continue;
                                }

                                $term = get_term_by( 'slug', sanitize_title( (string) $slug ), $taxonomy );
                                if ( ! $term instanceof WP_Term ) {
                                        ++$refused;
                                        continue;
                                }

                                $ids[] = (int) $term->term_id;
                        }

                        if ( ! empty( $ids ) ) {
                                $values[ $taxonomy ] = array_values( array_unique( $ids ) );
                        }
                }

                return array(
                        'values'  => $values,
                        'refused' => $refused,
                );
        }

        /**
         * Creates the draft a file describes.
         *
         * @param array<string, mixed> $parsed Result of parse().
         * @return int|WP_Error New post ID.
         */
        public static function import( array $parsed ) {
                $fields = $parsed['fields'];
                $type   = get_post_type_object( $fields['post_type'] );

                if ( ! $type instanceof WP_Post_Type || ! current_user_can( $type->cap->create_posts ) ) {
                        return new WP_Error( 'wpck_content_capability', __( 'You are not allowed to create that kind of item.', 'wp-corekit' ) );
                }

                $post_id = wp_insert_post(
                        array(
                                'post_type'      => $fields['post_type'],
                                'post_status'    => 'draft',
                                'post_title'     => $fields['post_title'],
                                'post_content'   => $fields['post_content'],
                                'post_excerpt'   => $fields['post_excerpt'],
                                'post_name'      => $fields['post_name'],
                                'comment_status' => $fields['comment_status'],
                                'ping_status'    => $fields['ping_status'],
                                'menu_order'     => (int) $fields['menu_order'],
                                'post_author'    => get_current_user_id(),
                        ),
                        true
                );

                if ( is_wp_error( $post_id ) || ! $post_id ) {
                        return is_wp_error( $post_id ) ? $post_id : new WP_Error( 'wpck_content_failed', __( 'The draft could not be created.', 'wp-corekit' ) );
                }

                if ( '' !== $fields['template'] ) {
                        update_post_meta( $post_id, '_wp_page_template', $fields['template'] );
                }

                foreach ( $parsed['meta'] as $key => $value ) {
                        add_post_meta( $post_id, $key, $value );
                }

                foreach ( $parsed['terms'] as $taxonomy => $term_ids ) {
                        wp_set_object_terms( $post_id, array_map( 'intval', $term_ids ), $taxonomy );
                }

                $token = wp_generate_password( 16, false, false );
                update_post_meta( $post_id, self::MARKER, $token );
                set_transient(
                        self::UNDO_KEY . get_current_user_id(),
                        array(
                                'post_id' => (int) $post_id,
                                'token'   => $token,
                                'time'    => time(),
                                'title'   => (string) $fields['post_title'],
                        ),
                        self::UNDO_TTL
                );

                return (int) $post_id;
        }

        /**
         * Deletes the row the last import created, and only that row.
         *
         * @return bool True when a row was removed.
         */
        public static function undo() {
                $stored = self::last_import();
                if ( empty( $stored ) ) {
                        return false;
                }

                $post = get_post( (int) $stored['post_id'] );
                delete_transient( self::UNDO_KEY . get_current_user_id() );

                if ( ! $post instanceof WP_Post ) {
                        return false;
                }

                // The marker has to agree: it is what proves this row came from this import.
                if ( (string) get_post_meta( $post->ID, self::MARKER, true ) !== (string) $stored['token'] ) {
                        return false;
                }

                if ( ! current_user_can( 'delete_post', $post->ID ) ) {
                        return false;
                }

                return (bool) wp_delete_post( $post->ID, true );
        }

        /**
         * The row the last import created for this user.
         *
         * @return array<string, mixed>|null
         */
        public static function last_import() {
                $data = get_transient( self::UNDO_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || empty( $data['post_id'] ) || empty( $data['token'] ) ) {
                        return null;
                }

                return array(
                        'post_id' => (int) $data['post_id'],
                        'token'   => (string) $data['token'],
                        'time'    => isset( $data['time'] ) ? (int) $data['time'] : time(),
                        'title'   => isset( $data['title'] ) ? (string) $data['title'] : '',
                );
        }

        /**
         * Stores a validated file for the confirmation step.
         *
         * @param array<string, mixed> $parsed    Result of parse().
         * @param string               $file_name Uploaded name, for display.
         * @return string Token the confirmation form must send back.
         */
        public static function store_preview( array $parsed, $file_name ) {
                $token = wp_generate_password( 16, false, false );
                set_transient(
                        self::PREVIEW_KEY . get_current_user_id(),
                        array(
                                'token'  => $token,
                                'file'   => (string) $file_name,
                                'parsed' => $parsed,
                        ),
                        self::PREVIEW_TTL
                );

                return $token;
        }

        /**
         * The validated file waiting for this user's confirmation.
         *
         * @return array<string, mixed>|null
         */
        public static function pending_preview() {
                $data = get_transient( self::PREVIEW_KEY . get_current_user_id() );
                if ( ! is_array( $data ) || empty( $data['token'] ) || empty( $data['parsed'] ) || ! is_array( $data['parsed'] ) ) {
                        return null;
                }

                $data['file'] = isset( $data['file'] ) ? (string) $data['file'] : '';

                return $data;
        }

        /**
         * Drops a stored preview.
         *
         * @return void
         */
        public static function clear_preview() {
                delete_transient( self::PREVIEW_KEY . get_current_user_id() );
        }

        /**
         * Reads an uploaded file, bounded by the import limit.
         *
         * Asks for one byte more than the cap, so a file that grew between the size
         * check and the read is still caught and memory is capped either way.
         *
         * @param string $file_path Temporary upload path.
         * @return string|WP_Error File contents.
         */
        public static function read_file( $file_path ) {
                $size = filesize( $file_path );
                if ( false === $size || 0 === $size ) {
                        return new WP_Error( 'wpck_content_empty_file', __( 'The import file is empty.', 'wp-corekit' ) );
                }

                if ( $size > self::MAX_IMPORT_SIZE ) {
                        return new WP_Error( 'wpck_content_too_large', __( 'The import file is larger than the 1 MB limit.', 'wp-corekit' ) );
                }

                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a validated local upload; no remote URL is involved.
                $data = file_get_contents( $file_path, false, null, 0, self::MAX_IMPORT_SIZE + 1 );
                if ( false === $data ) {
                        return new WP_Error( 'wpck_content_unreadable', __( 'The import file could not be read.', 'wp-corekit' ) );
                }

                if ( strlen( $data ) > self::MAX_IMPORT_SIZE ) {
                        return new WP_Error( 'wpck_content_too_large', __( 'The import file is larger than the 1 MB limit.', 'wp-corekit' ) );
                }

                return $data;
        }

        /**
         * Whether an uploaded file is JSON.
         *
         * @param string $file_path Temporary upload path.
         * @param string $file_name Original name.
         * @param string $data      Contents already read.
         * @return bool
         */
        public static function looks_like_json( $file_path, $file_name, $data ) {
                if ( function_exists( 'wp_check_filetype_and_ext' ) ) {
                        $checked = wp_check_filetype_and_ext( $file_path, $file_name, array( 'json' => 'application/json' ) );
                        if ( is_array( $checked ) && isset( $checked['ext'] ) && 'json' === $checked['ext'] ) {
                                return true;
                        }
                }

                $head = ltrim( (string) $data, " \t\n\r\0\x0B\xEF\xBB\xBF" );

                return '' !== $head && ( '{' === $head[0] || '[' === $head[0] );
        }

        /**
         * The file name one export produces.
         *
         * @param WP_Post $post Source post.
         * @return string
         */
        public static function file_name( WP_Post $post ) {
                $slug = $post->post_name ? $post->post_name : sanitize_title( $post->post_title ? $post->post_title : 'item' );

                return 'wp-corekit-' . sanitize_file_name( $post->post_type . '-' . $slug . '-' . gmdate( 'Y-m-d' ) ) . '.json';
        }
}
