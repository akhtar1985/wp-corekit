<?php
/**
 * Editor publishing checklist.
 *
 * Adds a read-only checklist to the block editor and a matching classic
 * editor meta box, and can keep a new item as a draft while a required ACF
 * field is empty. The checklist itself never writes post or ACF values; the
 * guard only reverts the status, and ACF's own fields remain the editing
 * surface.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor checklist service.
 *
 * @package WPCK
 */
final class WPCK_Editor_Panel {

	/**
	 * Supported post types.
	 *
	 * @var array<string, bool>
	 */
	private static $types = array();

	/**
	 * Posts that just moved from an unpublished status to publish in this request.
	 *
	 * @var array<int, bool>
	 */
	private static $publishing = array();

	/**
	 * Whether the guard itself is reverting a status.
	 *
	 * @var bool
	 */
	private static $reverting = false;

	/**
	 * Registers the editor integrations.
	 *
	 * @param string[] $post_types Post type names.
	 * @return void
	 */
	public static function boot( array $post_types ) {
		foreach ( $post_types as $post_type ) {
			$post_type = sanitize_key( (string) $post_type );
			if ( '' !== $post_type ) {
				self::$types[ $post_type ] = true;
			}
		}

		if ( empty( self::$types ) ) {
			return;
		}

		// The guard has to run for REST saves too, where is_admin() is false,
		// so it is registered before the admin-only surfaces below.
		$settings = WPCK_Settings::get();
		if ( ! empty( $settings['enforce_required_fields'] ) ) {
			add_action( 'transition_post_status', array( __CLASS__, 'note_publish_transition' ), 10, 3 );
			add_action( 'save_post', array( __CLASS__, 'guard_publish' ), 100, 3 );
			add_action( 'admin_notices', array( __CLASS__, 'print_blocked_notice' ) );
		}

		if ( ! is_admin() ) {
			return;
		}

		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ), 10, 2 );

		// The panel's duplicate link needs the shared handler even when the
		// standalone Duplicate module is switched off.
		if ( ! has_action( 'admin_action_wpck_duplicate_post' ) ) {
			require_once WPCK_DIR . 'modules/class-wpck-module-duplicate-post.php';
			add_action( 'admin_action_wpck_duplicate_post', array( 'WPCK_Module_Duplicate_Post', 'handle' ) );
		}
	}

	/**
	 * Version string for one asset file.
	 *
	 * The plugin version moves on a release, but these files change between
	 * releases while a browser keeps the copy it already has. A file time makes
	 * the URL change when the file changes, so an edited panel is never tested
	 * through a stale script.
	 *
	 * @param string $relative Path relative to the plugin directory.
	 * @return string
	 */
	private static function asset_version( $relative ) {
		$path = WPCK_DIR . $relative;
		return file_exists( $path ) ? WPCK_VERSION . '.' . filemtime( $path ) : WPCK_VERSION;
	}

	/**
	 * Enqueues the block-editor panel only on supported edit screens.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$post = get_post();
		if ( ! $post instanceof WP_Post || ! isset( self::$types[ $post->post_type ] ) ) {
			return;
		}
		if ( ! use_block_editor_for_post_type( $post->post_type ) ) {
			return;
		}

		wp_enqueue_script(
			'wpck-editor-panel',
			WPCK_URL . 'assets/js/editor-panel.js',
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data' ),
			self::asset_version( 'assets/js/editor-panel.js' ),
			true
		);
		wp_localize_script( 'wpck-editor-panel', 'wpckEditor', self::script_data( $post ) );
	}

	/**
	 * Enqueues the small checklist stylesheet on the editor screens.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
			return;
		}
		if ( ! isset( self::$types[ $screen->post_type ] ) ) {
			return;
		}
		wp_enqueue_style( 'wpck-editor-panel', WPCK_URL . 'assets/css/editor-panel.css', array(), self::asset_version( 'assets/css/editor-panel.css' ) );
	}

	/**
	 * Adds the classic-editor fallback when the block editor is not used.
	 *
	 * @param string       $post_type Post type.
	 * @param WP_Post|null $post      Current post.
	 * @return void
	 */
	public static function add_meta_box( $post_type, $post ) {
		if ( ! $post instanceof WP_Post || ! isset( self::$types[ $post_type ] ) ) {
			return;
		}
		if ( use_block_editor_for_post_type( $post_type ) ) {
			return;
		}

		add_meta_box(
			'wpck-publishing-checklist',
			__( 'Publishing checklist', 'wp-corekit' ),
			array( __CLASS__, 'render_meta_box' ),
			$post_type,
			'side',
			'high'
		);
	}

	/**
	 * Renders the classic-editor checklist.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$rows      = self::rows( $post );
		$duplicate = WPCK_Content_Manager::duplicate_url( $post->ID );

		$modified = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post->post_modified );

		echo '<div class="wpck-editor-checklist wpck-editor-panel">';
		echo '<p class="wpck-meta">';
		printf(
			/* translators: %d: word count. */
			esc_html__( '%d words', 'wp-corekit' ),
			(int) self::word_count( $post->post_content )
		);
		if ( '' !== $modified ) {
			echo ' &middot; ' . esc_html__( 'Last saved', 'wp-corekit' ) . ' ' . esc_html( $modified );
		}
		echo '</p>';

		echo '<p class="wpck-summary">';
		printf(
			/* translators: 1: completed checks, 2: total checks. */
			esc_html__( '%1$d of %2$d checks complete', 'wp-corekit' ),
			(int) self::completed( $rows ),
			(int) count( $rows )
		);
		echo '</p>';

		self::print_rows( $rows );

		if ( ! function_exists( 'get_field' ) ) {
			echo '<p class="wpck-acf-status">' . esc_html__( 'ACF is not active.', 'wp-corekit' ) . '</p>';
		}

		if ( '' !== $duplicate ) {
			echo '<p><a class="button" href="' . esc_url( $duplicate ) . '">' . esc_html__( 'Duplicate this item', 'wp-corekit' ) . '</a></p>';
		}
		echo '</div>';
	}

	/**
	 * Builds the checklist for a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, array<string, mixed>>
	 */
	private static function checklist( $post ) {
		$items = array(
			'title'   => array(
				'label' => __( 'Title is present', 'wp-corekit' ),
				'done'  => '' !== trim( wp_strip_all_tags( $post->post_title ) ),
			),
			'content' => array(
				'label' => __( 'Content is not empty', 'wp-corekit' ),
				'done'  => '' !== trim( wp_strip_all_tags( $post->post_content ) ),
			),
		);

		if ( post_type_supports( $post->post_type, 'excerpt' ) ) {
			$items['excerpt'] = array(
				'label' => __( 'Excerpt is present', 'wp-corekit' ),
				'done'  => '' !== trim( wp_strip_all_tags( $post->post_excerpt ) ),
			);
		}

		if ( post_type_supports( $post->post_type, 'thumbnail' ) ) {
			$items['featured'] = array(
				'label' => __( 'Featured image is set', 'wp-corekit' ),
				'done'  => has_post_thumbnail( $post ),
			);
		}

		if ( is_object_in_taxonomy( $post->post_type, 'category' ) ) {
			$terms               = get_the_terms( $post->ID, 'category' );
			$items['categories'] = array(
				'label' => __( 'Category is assigned', 'wp-corekit' ),
				'done'  => is_array( $terms ) && ! empty( $terms ),
			);
		}

		if ( is_object_in_taxonomy( $post->post_type, 'post_tag' ) ) {
			$terms         = get_the_terms( $post->ID, 'post_tag' );
			$items['tags'] = array(
				'label' => __( 'Tag is assigned', 'wp-corekit' ),
				'done'  => is_array( $terms ) && ! empty( $terms ),
			);
		}

		return $items;
	}

	/**
	 * Counts the words in post content the way the panel script does.
	 *
	 * The str_word_count() function only knows ASCII words, so a Japanese or Arabic post read
	 * as zero words, and block comments counted as text. Stripping the markup
	 * and splitting on whitespace gives the same answer in PHP and in the
	 * browser, for every language.
	 *
	 * @param string $content Post content.
	 * @return int
	 */
	private static function word_count( $content ) {
		$content = (string) preg_replace( '/<!--.*?-->/s', '', (string) $content );
		$text    = trim( wp_strip_all_tags( $content ) );
		if ( '' === $text ) {
			return 0;
		}
		$parts = preg_split( '/\s+/u', $text );
		return is_array( $parts ) ? count( $parts ) : 0;
	}

	/**
	 * Builds every checklist row for a post.
	 *
	 * The core checks come first, then the required ACF fields, so a filled
	 * ACF field reads in the same list as a filled excerpt instead of in a
	 * separate counter underneath. ACF field rows carry an "acf:" key prefix
	 * because a field name may match a core check name.
	 *
	 * @param WP_Post $post Post.
	 * @return array<int, array<string, mixed>>
	 */
	private static function rows( $post ) {
		$rows = array();
		foreach ( self::checklist( $post ) as $key => $item ) {
			$rows[] = array(
				'key'   => (string) $key,
				'label' => (string) $item['label'],
				'done'  => ! empty( $item['done'] ),
			);
		}

		foreach ( WPCK_Content_Manager::acf_required_fields( $post->ID ) as $item ) {
			$rows[] = array(
				'key'   => 'acf:' . $item['name'],
				'label' => (string) $item['label'],
				'done'  => ! empty( $item['done'] ),
			);
		}

		return $rows;
	}

	/**
	 * Counts the completed rows.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return int
	 */
	private static function completed( array $rows ) {
		$done = 0;
		foreach ( $rows as $row ) {
			if ( ! empty( $row['done'] ) ) {
				++$done;
			}
		}
		return $done;
	}

	/**
	 * Renders checklist rows as one list.
	 *
	 * The glyph is decorative for sighted users and the state is spelled out
	 * for screen readers, so the check is never carried by colour alone.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return void
	 */
	private static function print_rows( array $rows ) {
		$complete   = __( 'Complete', 'wp-corekit' );
		$incomplete = __( 'Incomplete', 'wp-corekit' );

		echo '<ul class="wpck-checklist">';
		foreach ( $rows as $row ) {
			$done = ! empty( $row['done'] );
			echo '<li>';
			echo '<span class="wpck-check ' . ( $done ? 'is-complete' : 'is-incomplete' ) . '" aria-hidden="true">' . ( $done ? '✓' : '–' ) . '</span>';
			echo '<span class="screen-reader-text">' . esc_html( $done ? $complete : $incomplete ) . '</span> ';
			echo esc_html( (string) $row['label'] );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Data passed to the block-editor panel.
	 *
	 * Labels and sentences are translated here rather than in the script: the
	 * plugin ships no JavaScript translation file, so a string passed through
	 * wp.i18n from the script would always render in English.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string, mixed>
	 */
	private static function script_data( $post ) {
		$checks = array();
		foreach ( self::checklist( $post ) as $key => $item ) {
			$checks[ $key ] = (string) $item['label'];
		}

		$fields = array();
		foreach ( WPCK_Content_Manager::acf_required_fields( $post->ID ) as $row ) {
			$fields[] = array(
				'name'  => (string) $row['name'],
				'label' => (string) $row['label'],
				'done'  => ! empty( $row['done'] ),
			);
		}

		// Formatted here: a date built in the browser would follow the visitor's
		// locale and ignore the site's date and time settings.
		$saved = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post->post_modified );

		return array(
			'postType'     => $post->post_type,
			'title'        => __( 'Publishing checklist', 'wp-corekit' ),
			'checks'       => $checks,
			'acf'          => array(
				'active' => function_exists( 'get_field' ),
				'fields' => $fields,
			),
			'saved'        => (string) $saved,
			'duplicateUrl' => WPCK_Content_Manager::duplicate_url( $post->ID ),
			'strings'      => array(
				/* translators: %d: word count. */
				'words'      => __( '%d words', 'wp-corekit' ),
				/* translators: %s: date and time of the last save. */
				'lastSaved'  => __( 'Last saved %s', 'wp-corekit' ),
				/* translators: 1: completed checks, 2: total checks. */
				'summary'    => __( '%1$d of %2$d checks complete', 'wp-corekit' ),
				'complete'   => __( 'Complete', 'wp-corekit' ),
				'incomplete' => __( 'Incomplete', 'wp-corekit' ),
				'inactive'   => __( 'ACF is not active.', 'wp-corekit' ),
				'duplicate'  => __( 'Duplicate this item', 'wp-corekit' ),
			),
		);
	}
	/**
	 * Remembers an explicit move to publish.
	 *
	 * The guard only acts on a user's publish transition, never on a save of an
	 * already published item and never when core publishes a scheduled item.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 * @return void
	 */
	public static function note_publish_transition( $new_status, $old_status, $post ) {
		if ( ! $post instanceof WP_Post || 'publish' !== $new_status ) {
			return;
		}
		if ( ! in_array( $old_status, array( 'draft', 'auto-draft', 'pending', 'new' ), true ) ) {
			return;
		}
		self::$publishing[ (int) $post->ID ] = true;
	}

	/**
	 * Keeps a newly published item as a draft while a required field is empty.
	 *
	 * The fields are read directly instead of through the cached panel result, so
	 * a value saved by ACF in this request counts. If the revert itself fails, the
	 * item stays published rather than being lost.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 * @param bool    $update  Whether this is an update.
	 * @return void
	 */
	public static function guard_publish( $post_id, $post, $update ) {
		unset( $update );
		$post_id = (int) $post_id;
		if ( self::$reverting || empty( self::$publishing[ $post_id ] ) ) {
			return;
		}
		unset( self::$publishing[ $post_id ] );

		if ( ! $post instanceof WP_Post ) {
			$post = get_post( $post_id );
		}
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post->post_status ) {
			return;
		}

		$types = (array) apply_filters( 'wpck_enforce_required_fields_types', array_keys( self::$types ) );
		$types = array_filter( array_map( 'sanitize_key', array_map( 'strval', $types ) ) );
		if ( ! in_array( $post->post_type, $types, true ) ) {
			return;
		}

		$missing  = array();
		$required = 0;
		foreach ( WPCK_Content_Manager::acf_required_fields( $post_id ) as $row ) {
			++$required;
			if ( empty( $row['done'] ) ) {
				$missing[] = (string) $row['label'];
			}
		}
		if ( 0 === $required || empty( $missing ) ) {
			return;
		}

		self::$reverting = true;
		$reverted        = wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			),
			true
		);
		self::$reverting = false;

		if ( is_wp_error( $reverted ) ) {
			return;
		}

		set_transient(
			'wpck_publish_blocked_' . get_current_user_id(),
			array(
				'title'   => get_the_title( $post_id ),
				'missing' => $missing,
			),
			5 * MINUTE_IN_SECONDS
		);
		do_action( 'wpck_publish_blocked_by_required_fields', $post_id, $missing );
	}

	/**
	 * Tells the editor why the item stayed a draft.
	 *
	 * @return void
	 */
	public static function print_blocked_notice() {
		if ( ! is_admin() ) {
			return;
		}
		$user_id = get_current_user_id();
		if ( $user_id < 1 ) {
			return;
		}
		$data = get_transient( 'wpck_publish_blocked_' . $user_id );
		if ( ! is_array( $data ) || empty( $data['missing'] ) ) {
			return;
		}
		delete_transient( 'wpck_publish_blocked_' . $user_id );

		$title = isset( $data['title'] ) ? (string) $data['title'] : '';
		$html  = self::blocked_notice_html( $title, (array) $data['missing'] );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in blocked_notice_html().
	}

	/**
	 * Builds the escaped notice markup.
	 *
	 * @param string   $title   Item title.
	 * @param string[] $missing Missing field labels.
	 * @return string
	 */
	public static function blocked_notice_html( $title, array $missing ) {
		$labels = array();
		foreach ( $missing as $label ) {
			$labels[] = (string) $label;
		}

		return '<div class="notice notice-error is-dismissible"><p>' . esc_html(
			sprintf(
				/* translators: 1: item title, 2: comma-separated required field labels. */
				__( '%1$s was kept as a draft because these required fields are empty: %2$s.', 'wp-corekit' ),
				(string) $title,
				implode( ', ', $labels )
			)
		) . '</p></div>';
	}
}
