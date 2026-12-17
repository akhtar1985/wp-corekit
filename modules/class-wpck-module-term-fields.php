<?php
/**
 * Module: term image, colour and icon fields.
 *
 * Adds three optional fields to the add and edit forms of public taxonomies and
 * stores them as term meta. The front end is not changed: a theme reads the meta
 * with get_term_meta() when it wants to render it.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Term fields module.
 *
 * @package WPCK
 */
final class WPCK_Module_Term_Fields {

	/**
	 * Meta keys owned by this module.
	 */
	const META_IMAGE  = 'wpck_term_image';
	const META_COLOUR = 'wpck_term_colour';
	const META_ICON   = 'wpck_term_icon';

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

		$taxonomies = apply_filters( 'wpck_term_fields_taxonomies', array_keys( get_taxonomies( array( 'public' => true ) ) ) );
		if ( ! is_array( $taxonomies ) ) {
			return;
		}

		foreach ( array_unique( array_map( 'strval', $taxonomies ) ) as $taxonomy ) {
			$tax = get_taxonomy( $taxonomy );
			if ( ! $tax || empty( $tax->public ) ) {
				continue;
			}
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'render_add_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'render_edit_fields' ), 10, 2 );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save_fields' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_fields' ) );
		}

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Loads the media frame and the small picker script on term screens only.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, array( 'edit-tags', 'term' ), true ) ) {
			return;
		}
		$tax = get_taxonomy( (string) $screen->taxonomy );
		if ( ! $tax || empty( $tax->public ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'wpck-term-fields', WPCK_URL . 'assets/js/term-fields.js', array( 'jquery' ), WPCK_VERSION, true );
		wp_localize_script(
			'wpck-term-fields',
			'wpckTermFields',
			array(
				'title'  => __( 'Select a term image', 'wp-corekit' ),
				'button' => __( 'Use this image', 'wp-corekit' ),
			)
		);
	}

	/**
	 * Renders the fields on the add form.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	public static function render_add_fields( $taxonomy = '' ) {
		self::render_fields( null, (string) $taxonomy, false );
	}

	/**
	 * Renders the fields on the edit form.
	 *
	 * @param WP_Term $term     Term being edited.
	 * @param string  $taxonomy Taxonomy slug.
	 * @return void
	 */
	public static function render_edit_fields( $term, $taxonomy = '' ) {
		self::render_fields( $term instanceof WP_Term ? $term : null, (string) $taxonomy, true );
	}

	/**
	 * Prints the shared field markup in either a table row or a div.
	 *
	 * @param WP_Term|null $term     Term or null on the add form.
	 * @param string       $taxonomy Taxonomy slug.
	 * @param bool         $is_edit  Whether the edit form wraps fields in table rows.
	 * @return void
	 */
	private static function render_fields( $term, $taxonomy, $is_edit ) {
		$tax = get_taxonomy( $taxonomy );
		if ( ! $tax || empty( $tax->public ) ) {
			return;
		}
		if ( ! current_user_can( $tax->cap->manage_terms ) ) {
			return;
		}

		$term_id = $term instanceof WP_Term ? (int) $term->term_id : 0;
		$image   = $term_id ? (int) get_term_meta( $term_id, self::META_IMAGE, true ) : 0;
		$colour  = $term_id ? (string) get_term_meta( $term_id, self::META_COLOUR, true ) : '';
		$icon    = $term_id ? (string) get_term_meta( $term_id, self::META_ICON, true ) : '';
		$label   = isset( $tax->labels->singular_name ) ? (string) $tax->labels->singular_name : __( 'Term', 'wp-corekit' );

		wp_nonce_field( 'wpck_save_term', 'wpck_term_nonce' );

		if ( $is_edit ) {
			echo '<tr class="form-field wpck-term-field"><th scope="row"><label for="wpck_term_image">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s image', 'wp-corekit' ), $label ) ) . '</label></th><td>';
		} else {
			echo '<div class="form-field wpck-term-field"><label for="wpck_term_image">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s image', 'wp-corekit' ), $label ) ) . '</label>';
		}
		echo '<div class="wpck-term-image"><input type="hidden" id="wpck_term_image" name="wpck_term_image" value="' . esc_attr( (string) $image ) . '">';
		echo '<div class="wpck-term-image-preview">' . wp_kses_post( $image ? (string) wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) : '' ) . '</div>';
		echo '<p><button type="button" class="button wpck-term-image-select">' . esc_html__( 'Choose image', 'wp-corekit' ) . '</button> ';
		echo '<button type="button" class="button-link wpck-term-image-remove"' . ( $image ? '' : ' hidden' ) . '>' . esc_html__( 'Remove image', 'wp-corekit' ) . '</button></p></div>';
		echo '<p class="description">' . esc_html__( 'Stored as term meta; the theme decides where to show it.', 'wp-corekit' ) . '</p>';
		echo $is_edit ? '</td></tr>' : '</div>';

		if ( $is_edit ) {
			echo '<tr class="form-field wpck-term-field"><th scope="row"><label for="wpck_term_colour">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s colour', 'wp-corekit' ), $label ) ) . '</label></th><td>';
		} else {
			echo '<div class="form-field wpck-term-field"><label for="wpck_term_colour">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s colour', 'wp-corekit' ), $label ) ) . '</label>';
		}
		$safe_colour = $colour && sanitize_hex_color( $colour ) ? $colour : '#ffffff';
		echo '<input type="text" class="wpck-term-colour-text" id="wpck_term_colour" name="wpck_term_colour" value="' . esc_attr( $colour ) . '" placeholder="#rrggbb" maxlength="7" pattern="#[0-9a-fA-F]{6}"> ';
		echo '<input type="color" class="wpck-term-colour-picker" value="' . esc_attr( $safe_colour ) . '" aria-label="' . esc_attr__( 'Choose a colour', 'wp-corekit' ) . '">';
		echo '<p class="description">' . esc_html__( 'Use a six-digit hex colour. Leave the box empty for no colour.', 'wp-corekit' ) . '</p>';
		echo $is_edit ? '</td></tr>' : '</div>';

		if ( $is_edit ) {
			echo '<tr class="form-field wpck-term-field"><th scope="row"><label for="wpck_term_icon">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s icon', 'wp-corekit' ), $label ) ) . '</label></th><td>';
		} else {
			echo '<div class="form-field wpck-term-field"><label for="wpck_term_icon">' . esc_html( sprintf( /* translators: %s: taxonomy singular name. */ __( '%s icon', 'wp-corekit' ), $label ) ) . '</label>';
		}
		echo '<select id="wpck_term_icon" name="wpck_term_icon"><option value="">' . esc_html__( 'No icon', 'wp-corekit' ) . '</option>';
		foreach ( self::icons() as $slug => $name ) {
			echo '<option value="' . esc_attr( $slug ) . '"' . selected( $icon, $slug, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select>';
		if ( $icon && isset( self::icons()[ $icon ] ) ) {
			echo ' <span class="dashicons ' . esc_attr( 'dashicons-' . $icon ) . '" aria-hidden="true"></span>';
		}
		echo '<p class="description">' . esc_html__( 'A fixed set of Dashicons. No HTML is accepted.', 'wp-corekit' ) . '</p>';
		echo $is_edit ? '</td></tr>' : '</div>';
	}

	/**
	 * Saves the submitted meta after a term is created or edited.
	 *
	 * Missing fields are left alone, so a form without these inputs (Quick Edit)
	 * can never wipe them. A missing or invalid nonce is a silent no-op.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function save_fields( $term_id ) {
		$term_id = (int) $term_id;
		$term    = get_term( $term_id );
		if ( ! $term instanceof WP_Term || is_wp_error( $term ) ) {
			return;
		}
		$tax = get_taxonomy( $term->taxonomy );
		if ( ! $tax || empty( $tax->public ) || ! current_user_can( $tax->cap->manage_terms ) ) {
			return;
		}
		if ( ! isset( $_POST['wpck_term_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( (string) $_POST['wpck_term_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'wpck_save_term' ) ) {
			return;
		}

		if ( isset( $_POST['wpck_term_image'] ) ) {
			$image = absint( wp_unslash( $_POST['wpck_term_image'] ) );
			if ( $image && 'attachment' !== get_post_type( $image ) ) {
				$image = 0;
			}
			self::update_meta( $term_id, self::META_IMAGE, $image );
		}

		if ( isset( $_POST['wpck_term_colour'] ) ) {
			$colour = sanitize_hex_color( wp_unslash( (string) $_POST['wpck_term_colour'] ) );
			self::update_meta( $term_id, self::META_COLOUR, $colour ? $colour : '' );
		}

		if ( isset( $_POST['wpck_term_icon'] ) ) {
			$icon = sanitize_key( wp_unslash( (string) $_POST['wpck_term_icon'] ) );
			if ( ! isset( self::icons()[ $icon ] ) ) {
				$icon = '';
			}
			self::update_meta( $term_id, self::META_ICON, $icon );
		}
	}

	/**
	 * Updates one meta key, deleting it when the new value is empty.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key.
	 * @param mixed  $value   New value.
	 * @return void
	 */
	private static function update_meta( $term_id, $key, $value ) {
		if ( '' === $value || 0 === $value || null === $value ) {
			delete_term_meta( $term_id, $key );
			return;
		}
		update_term_meta( $term_id, $key, $value );
	}

	/**
	 * The fixed Dashicons allowlist. Value is the slug without the prefix.
	 *
	 * @return array<string, string>
	 */
	public static function icons() {
		return array(
			'admin-appearance' => __( 'Appearance', 'wp-corekit' ),
			'admin-comments'   => __( 'Comments', 'wp-corekit' ),
			'admin-links'      => __( 'Links', 'wp-corekit' ),
			'admin-media'      => __( 'Media', 'wp-corekit' ),
			'admin-page'       => __( 'Page', 'wp-corekit' ),
			'admin-plugins'    => __( 'Plugins', 'wp-corekit' ),
			'admin-post'       => __( 'Post', 'wp-corekit' ),
			'admin-settings'   => __( 'Settings', 'wp-corekit' ),
			'admin-tools'      => __( 'Tools', 'wp-corekit' ),
			'admin-users'      => __( 'Users', 'wp-corekit' ),
			'building'         => __( 'Building', 'wp-corekit' ),
			'calendar'         => __( 'Calendar', 'wp-corekit' ),
			'cart'             => __( 'Cart', 'wp-corekit' ),
			'category'         => __( 'Category', 'wp-corekit' ),
			'email'            => __( 'Email', 'wp-corekit' ),
			'flag'             => __( 'Flag', 'wp-corekit' ),
			'heart'            => __( 'Heart', 'wp-corekit' ),
			'home'             => __( 'Home', 'wp-corekit' ),
			'lightbulb'        => __( 'Lightbulb', 'wp-corekit' ),
			'lock'             => __( 'Lock', 'wp-corekit' ),
			'phone'            => __( 'Phone', 'wp-corekit' ),
			'star-filled'      => __( 'Star', 'wp-corekit' ),
			'tag'              => __( 'Tag', 'wp-corekit' ),
			'visibility'       => __( 'Visibility', 'wp-corekit' ),
			'warning'          => __( 'Warning', 'wp-corekit' ),
		);
	}
}
