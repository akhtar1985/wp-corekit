<?php
/**
 * Which pages a snippet loads on.
 *
 * A rule list is stored as plain lines so the settings screen needs no new field
 * type. A line is one of:
 *
 *   id:12                one item, by ID
 *   slug:contact         one item, by its own slug
 *   type:page            every item of a post type
 *   taxonomy:category    the archive of a taxonomy
 *   term:category/books  one term of a taxonomy
 *
 * The list is an allowlist: empty means every page, so an untouched install
 * behaves exactly as it did before the rule list existed.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page rule list: reading, cleaning and matching.
 *
 * @package WPCK
 */
final class WPCK_Pages {

	/**
	 * Most rules one list may hold.
	 */
	const MAX_RULES = 50;

	/**
	 * Longest rule line kept, in bytes.
	 */
	const MAX_LENGTH = 120;

	/**
	 * Rule kinds, in the order they are reported.
	 *
	 * @return string[]
	 */
	public static function kinds() {
		return array( 'id', 'slug', 'type', 'taxonomy', 'term' );
	}

	/**
	 * Turns typed text into the stored rule list.
	 *
	 * Malformed lines are dropped, not kept for later, so the stored list always
	 * reads back as the same text it was saved as.
	 *
	 * @param string $text Raw textarea value.
	 * @return string
	 */
	public static function clean( $text ) {
		$text  = wp_check_invalid_utf8( (string) $text, true );
		$lines = preg_split( '/\r\n|\r|\n/', $text );
		if ( ! is_array( $lines ) ) {
			return '';
		}

		$clean = array();
		$seen  = array();
		foreach ( array_slice( $lines, 0, 200 ) as $line ) {
			$rule = self::clean_rule( $line );
			if ( '' === $rule || isset( $seen[ $rule ] ) ) {
				continue;
			}
			$seen[ $rule ] = true;
			$clean[]       = $rule;
			if ( count( $clean ) >= self::MAX_RULES ) {
				break;
			}
		}

		return implode( "\n", $clean );
	}

	/**
	 * One rule line, cleaned, or an empty string when it is not a rule.
	 *
	 * @param mixed $line Raw line.
	 * @return string
	 */
	public static function clean_rule( $line ) {
		if ( ! is_scalar( $line ) ) {
			return '';
		}
		$line = strtolower( trim( wp_strip_all_tags( (string) $line ) ) );
		if ( '' === $line || strlen( $line ) > self::MAX_LENGTH ) {
			return '';
		}
		if ( ! preg_match( '/^(id|slug|type|taxonomy|term):(.+)$/', $line, $parts ) ) {
			return '';
		}
		$kind = $parts[1];
		$rest = trim( $parts[2] );

		if ( 'id' === $kind ) {
			return ctype_digit( $rest ) && (int) $rest > 0 ? 'id:' . (int) $rest : '';
		}

		if ( 'term' === $kind ) {
			$pair = explode( '/', $rest, 2 );
			if ( 2 !== count( $pair ) || ! self::is_slug( $pair[0] ) || ! self::is_slug( $pair[1] ) ) {
				return '';
			}
			return 'term:' . $pair[0] . '/' . $pair[1];
		}

		return self::is_slug( $rest ) ? $kind . ':' . $rest : '';
	}

	/**
	 * Whether a taxonomies rule names a built-in taxonomy.
	 *
	 * Every post ID is also a category archive's tag, so the six core taxonomy
	 * archives can never be named one by one; they are decided by the kind only.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return bool
	 */
	public static function is_core_taxonomy( $taxonomy ) {
		return in_array( (string) $taxonomy, array( 'category', 'post_tag', 'post_format', 'nav_menu', 'link_category', 'wp_theme' ), true );
	}

	/**
	 * Whether a slug has the shape a post type, taxonomy or term slug can have.
	 *
	 * @param string $slug Candidate.
	 * @return bool
	 */
	public static function is_slug( $slug ) {
		return is_string( $slug ) && strlen( $slug ) <= 64 && (bool) preg_match( '/^[a-z0-9_\-]+$/', $slug );
	}

	/**
	 * The stored rules as an array of clean lines.
	 *
	 * @param mixed $stored Stored textarea value.
	 * @return string[]
	 */
	public static function parse( $stored ) {
		$clean = self::clean( is_scalar( $stored ) ? (string) $stored : '' );
		if ( '' === $clean ) {
			return array();
		}
		return explode( "\n", $clean );
	}

	/**
	 * Whether the current request matches the rule list.
	 *
	 * An empty list matches everything. The answer is a filterable yes or no, so
	 * a theme can overrule it either way; see WPCK_Snippets::matches().
	 *
	 * @param mixed $stored Stored textarea value.
	 * @return bool
	 */
	public static function matches( $stored ) {
		$rules = self::parse( $stored );
		if ( empty( $rules ) ) {
			return true;
		}
		return self::any_rule_matches( self::request(), $rules );
	}

	/**
	 * What the current request is, read once.
	 *
	 * @return array<string, mixed>
	 */
	public static function request() {
		$context = array(
			'id'         => 0,
			'slug'       => '',
			'type'       => '',
			'taxonomy'   => '',
			'term'       => '',
			'taxonomies' => array(),
			'home'       => false,
		);

		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			$context['home'] = true;
			$front           = get_option( 'show_on_front' );
			$page_id         = (int) get_option( 'page_on_front' );
			if ( 'page' === $front && $page_id > 0 ) {
				$context['id']   = $page_id;
				$context['type'] = 'page';
				$page            = get_post( $page_id );
				if ( $page instanceof WP_Post ) {
					$context['slug'] = (string) $page->post_name;
				}
			}
		} elseif ( function_exists( 'is_singular' ) && is_singular() ) {
			$object = get_queried_object();
			if ( $object instanceof WP_Post ) {
				$context['id']    = (int) $object->ID;
				$context['slug']  = (string) $object->post_name;
				$context['type']  = (string) $object->post_type;
				$context['terms'] = self::term_slugs( $object->ID );
			}
		} elseif ( function_exists( 'is_category' ) && ( is_category() || is_tag() || is_tax() ) ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$context['taxonomy'] = (string) $term->taxonomy;
				$context['term']     = (string) $term->slug;
			}
		} elseif ( function_exists( 'is_home' ) && is_home() ) {
			$context['home'] = true;
		} elseif ( function_exists( 'is_post_type_archive' ) && is_post_type_archive() ) {
			$queried = get_query_var( 'post_type' );
			if ( is_array( $queried ) ) {
				$queried = reset( $queried );
			}
			$context['type'] = is_string( $queried ) ? $queried : '';
		}

		if ( function_exists( 'get_post_taxonomies' ) && $context['id'] > 0 && empty( $context['terms'] ) ) {
			$context['terms'] = self::term_slugs( (int) $context['id'] );
		}

		return $context;
	}

	/**
	 * Every term slug an item is filed under, as taxonomy/slug pairs.
	 *
	 * @param int $post_id Item ID.
	 * @return string[]
	 */
	private static function term_slugs( $post_id ) {
		if ( ! function_exists( 'wp_get_object_terms' ) ) {
			return array();
		}
		$taxonomies = get_post_taxonomies( $post_id );
		if ( empty( $taxonomies ) ) {
			return array();
		}
		$terms = wp_get_object_terms( $post_id, $taxonomies, array( 'fields' => 'all' ) );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term ) {
				$out[] = $term->taxonomy . '/' . $term->slug;
			}
		}
		return $out;
	}

	/**
	 * Whether any rule in the list matches the described request.
	 *
	 * @param array<string, mixed> $context Described request.
	 * @param string[]             $rules   Clean rule lines.
	 * @return bool
	 */
	public static function any_rule_matches( array $context, array $rules ) {
		foreach ( $rules as $rule ) {
			if ( self::rule_matches( $context, $rule ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether one rule matches the described request.
	 *
	 * @param array<string, mixed> $context Described request.
	 * @param string               $rule    Clean rule line.
	 * @return bool
	 */
	public static function rule_matches( array $context, $rule ) {
		$parts = explode( ':', (string) $rule, 2 );
		if ( 2 !== count( $parts ) ) {
			return false;
		}
		$kind = $parts[0];
		$rest = $parts[1];
		$id   = isset( $context['id'] ) ? (int) $context['id'] : 0;
		$type = isset( $context['type'] ) ? (string) $context['type'] : '';
		$slug = isset( $context['slug'] ) ? (string) $context['slug'] : '';

		switch ( $kind ) {
			case 'id':
				return $id > 0 && (int) $rest === $id;
			case 'slug':
				// Unregistered types are covered by their type rule, not by a slug.
				return '' !== $slug && $slug === $rest && ! self::is_unregistered( $type );
			case 'type':
				return '' !== $type && $type === $rest;
			case 'taxonomy':
				$taxonomy = isset( $context['taxonomy'] ) ? (string) $context['taxonomy'] : '';
				if ( '' === $taxonomy ) {
					return self::is_core_taxonomy( $rest ) && ! empty( $context['home'] );
				}
				return $taxonomy === $rest;
			case 'term':
				return self::term_rule_matches( $context, $rest );
		}

		return false;
	}

	/**
	 * Whether a taxonomy/term pair covers the described request.
	 *
	 * On an item, the pair matches when the item is filed under that term. On a
	 * term archive, it matches that archive only, or the whole taxonomy when the
	 * rule names every core taxonomy and this is the posts index.
	 *
	 * @param array<string, mixed> $context Described request.
	 * @param string               $pair    taxonomy/term.
	 * @return bool
	 */
	private static function term_rule_matches( array $context, $pair ) {
		$parts     = explode( '/', $pair, 2 );
		$taxonomy  = isset( $parts[0] ) ? $parts[0] : '';
		$slug      = isset( $parts[1] ) ? $parts[1] : '';
		$current   = isset( $context['taxonomy'] ) ? (string) $context['taxonomy'] : '';
		$term      = isset( $context['term'] ) ? (string) $context['term'] : '';
		$rule_home = self::is_core_taxonomy( $taxonomy ) && ! empty( $context['home'] );

		if ( '' !== $current ) {
			return $current === $taxonomy && $term === $slug;
		}
		if ( $rule_home ) {
			return true;
		}
		$terms = isset( $context['terms'] ) && is_array( $context['terms'] ) ? $context['terms'] : array();
		return in_array( $taxonomy . '/' . $slug, $terms, true );
	}

	/**
	 * Whether a post type is not registered on this site.
	 *
	 * @param string $type Post type slug.
	 * @return bool
	 */
	private static function is_unregistered( $type ) {
		if ( '' === $type || ! function_exists( 'post_type_exists' ) ) {
			return false;
		}
		return ! post_type_exists( $type );
	}
}
