<?php
/**
 * Module: rich-text term description.
 *
 * Swaps the plain Description textarea on term edit screens for the standard
 * WordPress editor. The value is still saved in the term description column,
 * so themes read it with the same functions they used before.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Term editor module.
 *
 * @package WPCK
 */
final class WPCK_Module_Term_Editor {

	/**
	 * ID of the field the editor attaches to.
	 */
	const EDITOR_ID = 'wpck_term_description';

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! is_admin() ) {
			return;
		}

		$taxonomies = self::taxonomies();
		if ( empty( $taxonomies ) ) {
			return;
		}

		foreach ( $taxonomies as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'render_editor' ), 20, 2 );
		}

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_head', array( __CLASS__, 'hide_core_row' ) );
	}

	/**
	 * Public taxonomy slugs the editor is offered on, after the filter.
	 *
	 * @return string[]
	 */
	private static function taxonomies() {
		$taxonomies = apply_filters( 'wpck_term_editor_taxonomies', array_keys( get_taxonomies( array( 'public' => true ) ) ) );
		if ( ! is_array( $taxonomies ) ) {
			return array();
		}

		$out = array();
		foreach ( array_unique( array_map( 'strval', $taxonomies ) ) as $taxonomy ) {
			$tax = get_taxonomy( $taxonomy );
			if ( $tax && ! empty( $tax->public ) ) {
				$out[] = $taxonomy;
			}
		}
		return $out;
	}

	/**
	 * Whether the current screen is a term edit screen this module applies to.
	 *
	 * @return bool
	 */
	public static function on_term_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'term' === $screen->base && in_array( (string) $screen->taxonomy, self::taxonomies(), true );
	}

	/**
	 * Whether core would print a visual editor for the current user.
	 *
	 * Core reads the rich_editing profile option and the visitor's browser, so
	 * this is the same gate wp_editor() itself uses. A user who turned the visual
	 * editor off keeps core's plain box.
	 *
	 * @return bool
	 */
	private static function rich_editor_available() {
		return function_exists( 'user_can_richedit' ) && user_can_richedit();
	}

	/**
	 * Turns on the editor's scripts and the row remover for the page.
	 *
	 * The wp_editor() call registers the editor scripts only once it runs, which
	 * is too late for this page. Without this the visual tab never initialises.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( ! self::on_term_edit_screen() || ! self::rich_editor_available() ) {
			return;
		}

		wp_enqueue_editor();
		wp_enqueue_script( 'wpck-term-editor', WPCK_URL . 'assets/js/term-editor.js', array(), WPCK_VERSION, true );
	}

	/**
	 * Hides core's Description row until the script removes it.
	 *
	 * Core prints the row before any hook this module can use, so it cannot be
	 * dropped while the page is built. The script removes it from the document;
	 * if scripts do not run, the editor row is still the last description field
	 * and its value is the one saved.
	 *
	 * @return void
	 */
	public static function hide_core_row() {
		if ( ! self::on_term_edit_screen() || ! self::rich_editor_available() ) {
			return;
		}

		echo '<style id="wpck-term-editor-css">.form-table tr.term-description-wrap:not(.wpck-term-editor-row){display:none}</style>';
	}

	/**
	 * Prints the editor in place of the removed textarea.
	 *
	 * @param WP_Term $term     Term being edited.
	 * @param string  $taxonomy Taxonomy slug.
	 * @return void
	 */
	public static function render_editor( $term, $taxonomy = '' ) {
		$tax = get_taxonomy( (string) $taxonomy );
		if ( ! $tax || empty( $tax->public ) || ! in_array( (string) $taxonomy, self::taxonomies(), true ) ) {
			return;
		}
		if ( ! current_user_can( $tax->cap->manage_terms ) ) {
			return;
		}
		if ( ! self::rich_editor_available() ) {
			return;
		}

		$value = $term instanceof WP_Term ? self::stored_description( (int) $term->term_id ) : '';

		echo '<tr class="form-field term-description-wrap wpck-term-editor-row"><th scope="row"><label for="' . esc_attr( self::EDITOR_ID ) . '">' . esc_html__( 'Description', 'wp-corekit' ) . '</label></th><td>';

		wp_editor( $value, self::EDITOR_ID, self::editor_settings( $tax ) );

		echo '<p class="description">' . esc_html__( 'Bold, links and other inline tags are kept. Paragraphs, lists and quotes are removed when the term is saved, because core then filters a term description more strictly than post content.', 'wp-corekit' ) . '</p>';
		echo '</td></tr>';
	}

	/**
	 * Reads the description as stored, without the display escaping.
	 *
	 * Core fetches the term being edited with the edit context, which returns a
	 * description already escaped for HTML. Handing that to wp_editor() escapes
	 * it a second time, so a term with bold text or a link reopened showing the
	 * tags as text instead of the formatting they came from.
	 *
	 * @param int $term_id Term being edited.
	 * @return string
	 */
	private static function stored_description( $term_id ) {
		$term = get_term( $term_id, '', OBJECT, 'raw' );
		if ( $term instanceof WP_Term ) {
			return (string) $term->description;
		}

		$term = get_term( $term_id );
		return $term instanceof WP_Term ? (string) $term->description : '';
	}

	/**
	 * Builds the wp_editor() settings for a taxonomy.
	 *
	 * @param WP_Taxonomy $tax Taxonomy object.
	 * @return array<string, mixed>
	 */
	public static function editor_settings( $tax ) {
		$settings = array(
			'textarea_name' => 'description',
			'textarea_rows' => 8,
			'media_buttons' => true,
			'teeny'         => false,
			'quicktags'     => true,
			'tinymce'       => array(
				'wpautop' => false,
				'height'  => 200,
			),
		);

		if ( $tax instanceof WP_Taxonomy ) {
			/**
			 * Filters the editor settings used for a term description.
			 *
			 * @param array<string, mixed> $settings Settings passed to wp_editor().
			 * @param WP_Taxonomy          $tax      Taxonomy being edited.
			 */
			$settings = apply_filters( 'wpck_term_editor_settings', $settings, $tax );
		}

		return is_array( $settings ) ? $settings : array();
	}
}
