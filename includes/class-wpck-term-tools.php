<?php
/**
 * Class: shared term tools for the merge and duplicate modules.
 *
 * Both modules print a row or bulk action on the term lists and both answer
 * with the same verdicts, so the rows, the refusals and the nonce shape live
 * here once.
 *
 * Security:
 * - Nothing here reads the request. The callers cast their own integers and
 *   check their own nonces and capabilities before calling in.
 * - Every row is read straight from the tables, so a term query filtered
 *   elsewhere can never talk a handler into touching the wrong row.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Term tools shared by the term modules.
 *
 * @package WPCK
 */
final class WPCK_Term_Tools {

	/**
	 * Core keeps its default category under this slug; it never changes.
	 */
	const PROTECTED_SLUGS = array( 'uncategorized' );

	/**
	 * Filter that lets a site narrow the taxonomies these modules act on.
	 */
	const TAXONOMY_FILTER = 'wpck_term_merge_taxonomies';

	/**
	 * Taxonomies whose rows a site may act on.
	 *
	 * Categories and the public hierarchical custom taxonomies only. Post tags
	 * are flat, so a copy or a merge of one has no owner-facing meaning there.
	 *
	 * @param string $module Module ID, for the filter argument.
	 * @return string[]
	 */
	public static function taxonomies( $module ) {
		$taxonomies = apply_filters( self::TAXONOMY_FILTER, array( 'category' ), (string) $module );
		if ( ! is_array( $taxonomies ) ) {
			return array();
		}

		$out = array();
		foreach ( array_unique( array_map( 'strval', $taxonomies ) ) as $taxonomy ) {
			$tax = get_taxonomy( $taxonomy );
			if ( $tax && ! empty( $tax->public ) && ! empty( $tax->hierarchical ) ) {
				$out[] = $taxonomy;
			}
		}

		return $out;
	}

	/**
	 * One term row, read straight from the table.
	 *
	 * Read directly, because a cached lookup of a row that is being moved between
	 * taxonomies is not the same thing as the row itself.
	 *
	 * @param int $term_id Term ID.
	 * @return WP_Term|null
	 */
	public static function row( $term_id ) {
		$term_id = (int) $term_id;
		if ( $term_id <= 0 ) {
			return null;
		}

		$found = $GLOBALS['wpdb']->get_row(
			$GLOBALS['wpdb']->prepare(
				"SELECT t.term_id, t.name, t.slug, t.term_group, tt.term_taxonomy_id, tt.taxonomy, tt.description, tt.parent, tt.count FROM {$GLOBALS['wpdb']->terms} t INNER JOIN {$GLOBALS['wpdb']->term_taxonomy} tt ON tt.term_id = t.term_id WHERE t.term_id = %d LIMIT 1",
				$term_id
			)
		);

		return $found ? new WP_Term( $found ) : null;
	}

	/**
	 * Terms these modules must never touch, whatever the stored option says.
	 *
	 * Core deletes a term and then leaves a private, nameless copy of it behind,
	 * and repoints the default switch at one of those copies. Refusing every
	 * term with core's default slug keeps the switch usable.
	 *
	 * @return int[]
	 */
	private static function protected_terms() {
		$ids = array();
		foreach ( self::PROTECTED_SLUGS as $slug ) {
			// A raw row read: this decides what must never be merged, so it must not
			// depend on whatever get_terms_args filters are active.
			$found = $GLOBALS['wpdb']->get_var(
				$GLOBALS['wpdb']->prepare(
					"SELECT t.term_id FROM {$GLOBALS['wpdb']->terms} t INNER JOIN {$GLOBALS['wpdb']->term_taxonomy} tt ON tt.term_id = t.term_id WHERE t.slug = %s AND tt.taxonomy = 'category' LIMIT 1",
					$slug
				)
			);
			if ( $found ) {
				$ids[] = (int) $found;
			}
		}

		return $ids;
	}

	/**
	 * Whether a row is one this class may act on.
	 *
	 * @param int $term_id Term ID.
	 * @return bool
	 */
	public static function exists( $term_id ) {
		$row = self::row( $term_id );

		return $row instanceof WP_Term && in_array( $row->taxonomy, self::taxonomies( 'term' ), true );
	}

	/**
	 * Whether a term may be deleted at all.
	 *
	 * Core silently refuses to delete the default term, and deleting the last
	 * term of a taxonomy would leave that taxonomy with nowhere to file.
	 *
	 * @param int $term_id Term ID.
	 * @return string Untranslated reason slug, or an empty string.
	 */
	public static function undeletable( $term_id ) {
		$term_id = (int) $term_id;
		$term    = self::row( $term_id );
		if ( ! $term instanceof WP_Term ) {
			return 'invalid';
		}

		$tax = get_taxonomy( $term->taxonomy );
		if ( ! $tax ) {
			return 'invalid';
		}
		if ( ! current_user_can( $tax->cap->delete_terms ) ) {
			return 'capability';
		}
		if ( self::is_default( $term ) || in_array( $term_id, self::protected_terms(), true ) ) {
			return 'default';
		}

		$siblings = (int) $GLOBALS['wpdb']->get_var(
			$GLOBALS['wpdb']->prepare(
				"SELECT COUNT(*) FROM {$GLOBALS['wpdb']->term_taxonomy} WHERE taxonomy = %s AND term_id <> %d",
				$term->taxonomy,
				$term_id
			)
		);
		if ( $siblings < 1 ) {
			return 'last';
		}

		return '';
	}

	/**
	 * Whether a term is the default of its taxonomy, or protected like it.
	 *
	 * @param WP_Term $term Term row.
	 * @return bool
	 */
	public static function is_default( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return true;
		}

		$default = absint( (int) get_option( 'default_' . $term->taxonomy, 0 ) );

		return (int) $term->term_id === $default || in_array( (int) $term->term_id, self::protected_terms(), true );
	}

	/**
	 * Builds the nonce action for one term and one step.
	 *
	 * @param string $module Module ID.
	 * @param string $step   Step, e.g. copy or delete.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function nonce_action( $module, $step, $term_id ) {
		return 'wpck_' . (string) $module . '_' . (string) $step . '_' . (int) $term_id;
	}

	/**
	 * Whether the current request is the commit request.
	 *
	 * @return bool
	 */
	public static function is_post() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		return 'POST' === $method;
	}
}
