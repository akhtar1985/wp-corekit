<?php
/**
 * Module: Open external links in a new tab.
 *
 * Adds target="_blank" and rel="noopener noreferrer" to links in post
 * content that point to another host. Uses WP_HTML_Tag_Processor (WordPress
 * 6.2+) so the markup is parsed as HTML, not with regular expressions.
 *
 * Links to the site's own host, relative links, mailto:, tel: and # links
 * are not changed. A subdomain counts as external (for example www.example.com
 * and example.com are different hosts).
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
        exit;
}

/**
 * External link handling module.
 *
 * @package WPCK
 */
final class WPCK_Module_External_Links {

        /**
         * Boots the module.
         *
         * @param array<string, int> $settings Current settings (unused).
         * @return void
         */
        public static function boot( array $settings ) {
                unset( $settings );
                if ( is_admin() ) {
                        return;
                }
                add_filter( 'the_content', array( __CLASS__, 'process' ), 20 );
                // Feeds: the_content_feed is the path WordPress takes when a feed renders
                // the full content (the_excerpt_rss is a separate path for excerpt feeds
                // and is left alone, since an excerpt is already a shortened form).
                add_filter( 'the_content_feed', array( __CLASS__, 'process' ), 20 );
        }

        /**
         * Rewrites external links in post content.
         *
         * @param mixed $html Post content.
         * @return mixed
         */
        public static function process( $html ) {
                if ( ! is_string( $html ) || '' === $html || false === strpos( $html, '<a' ) ) {
                        return $html;
                }
                if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
                        return $html;
                }

                $home_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
                $processor = new WP_HTML_Tag_Processor( $html );

                while ( $processor->next_tag( 'a' ) ) {
                        $href = $processor->get_attribute( 'href' );
                        if ( ! is_string( $href ) || ! self::is_external( $href, $home_host ) ) {
                                continue;
                        }

                        $processor->set_attribute( 'target', '_blank' );

                        $rel    = $processor->get_attribute( 'rel' );
                        $tokens = is_string( $rel ) ? preg_split( '/\s+/', strtolower( trim( $rel ) ), -1, PREG_SPLIT_NO_EMPTY ) : array();
                        $tokens = array_values( array_unique( array_merge( $tokens, array( 'noopener', 'noreferrer' ) ) ) );
                        $processor->set_attribute( 'rel', implode( ' ', $tokens ) );
                }

                return $processor->get_updated_html();
        }

        /**
         * True only for absolute http(s) links to a different host.
         *
         * @param string $href      Link target.
         * @param string $home_host Host of the site.
         * @return bool
         */
        private static function is_external( $href, $home_host ) {
                $parts = wp_parse_url( $href );
                if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
                        return false;
                }
                if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
                        return false;
                }
                return strtolower( $parts['host'] ) !== strtolower( $home_host );
        }
}
