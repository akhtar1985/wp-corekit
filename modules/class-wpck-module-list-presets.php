<?php
/**
 * Module: saved list filters and columns, per user.
 *
 * Prints a "Saved views" bar above the Posts, Pages and custom post type
 * lists. Saving records the current filters, search words and visible columns
 * as one view in the user's own account; applying a view opens the list with
 * that address again. Views can be renamed over, set as the one this user
 * opens by default, and deleted.
 *
 * Security:
 * - Reads the request only in `handle()`, after `check_admin_referer()` and a
 *   capability check, and in a read-only `print_media_templates` that checks
 *   the same capability first.
 * - Writes go to user meta of the current user only; no other user's row is
 *   ever touched and `wpck_settings` is never written.
 * - Applies a view as query arguments read from its own stored address, with a
 *   hand-edited address cleaned by `WPCK_List_Presets::clean_args()`.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Saved list views module.
 *
 * @package WPCK
 */
final class WPCK_Module_List_Presets {

	/** Name of the admin form action for every write. */
	const FORM_ACTION = 'wpck_list_presets';

	/** Request key that names the command. */
	const CMD = 'wpck_cmd';

	/** Request key that names the view. */
	const KEY = 'wpck_view';

	/** Request key that marks "a saved view was just applied". */
	const APPLIED = 'wpck_applied';

	/** Request key that carries the new name on the save form. */
	const NAME = 'wpck_view_name';

	/** Request key that carries the columns on the save form. */
	const COLUMNS = 'wpck_view_columns';

	/** Request key that carries the restore address on a saved view. */
	const RESTORE = 'wpck_return';

	/** Request key that carries the search words on the save form. */
	const SEARCH = 'wpck_view_search';

	/** Form action that saves the current view. */
	const SAVE_ACTION = 'wpck_save_view';

	/** Post meta a filter would apply. */
	const SAVE_QUERY_ARG = 'wpck_save_query';

	/** Form action that sets this user's default view. */
	const DEFAULT_ACTION = 'wpck_default_view';

	/** Form action that deletes a view. */
	const DELETE_ACTION = 'wpck_delete_view';

	/** Form action that renames over a view. */
	const OVERWRITE_ACTION = 'wpck_overwrite_view';

	/**
	 * Boots the module.
	 *
	 * @param array<string, mixed> $settings Current settings (unused: may_use reads them).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! class_exists( 'WPCK_List_Presets' ) ) {
			require_once WPCK_DIR . 'includes/class-wpck-list-presets.php';
		}
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_post_' . self::FORM_ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_bar' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'pre_get_posts', array( __CLASS__, 'apply_view_query' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	/**
	 * The list screen this request shows, or an empty string.
	 *
	 * @return string
	 */
	public static function current_type() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return '';
		}
		$screen = get_current_screen();
		if ( ! $screen instanceof WP_Screen || 'edit' !== $screen->base ) {
			return '';
		}
		$type = (string) $screen->post_type;

		return in_array( $type, WPCK_List_Presets::types(), true ) ? $type : '';
	}

	/**
	 * Whether this request's user can see and use the bar.
	 *
	 * @return bool
	 */
	public static function enabled_here() {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 || '' === self::current_type() ) {
			return false;
		}

		return WPCK_List_Presets::may_use( $user_id );
	}

	/**
	 * Loads the column script on offered list screens only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function maybe_enqueue( $hook ) {
		if ( 'edit.php' !== $hook ) {
			return;
		}
		$type = self::current_type();
		if ( '' === $type || ! WPCK_List_Presets::may_use( get_current_user_id() ) ) {
			return;
		}

		wp_enqueue_script( 'wpck-list-presets', WPCK_URL . 'assets/js/list-presets.js', array(), WPCK_VERSION, true );

		// The columns of the view being listed, so the script can show them in place.
		$view = self::applied_view();
		if ( null !== $view && '' !== (string) $view['columns'] ) {
			wp_add_inline_script(
				'wpck-list-presets',
				'window.wpListPresetsApply = ' . wp_json_encode( (string) $view['columns'] ) . ';',
				'before'
			);
		}
	}

	/**
	 * The view this request lists, or null.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function applied_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: chooses which saved address to list with; the list itself still enforces capabilities.
		$key = isset( $_GET[ self::APPLIED ] ) ? sanitize_key( wp_unslash( $_GET[ self::APPLIED ] ) ) : '';
		if ( '' === $key ) {
			return null;
		}

		$data = WPCK_List_Presets::read( get_current_user_id() );
		if ( ! isset( $data['views'][ $key ] ) || ! is_array( $data['views'][ $key ] ) ) {
			return null;
		}

		return $data['views'][ $key ];
	}

	/**
	 * The address a saved view needs, or null.
	 *
	 * @return string|null
	 */
	public static function applied_args() {
		$view = self::applied_view();

		return null === $view ? null : (string) $view['args'];
	}

	/**
	 * Applies an applied view's address to that list's main query only.
	 *
	 * @param WP_Query $query Query being prepared.
	 * @return void
	 */
	public static function apply_view_query( $query ) {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}
		$type = self::current_type();
		if ( '' === $type ) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;
		if ( $post_type !== $type ) {
			return;
		}

		$args = self::applied_args();
		if ( null === $args ) {
			return;
		}

		$pairs = array();
		parse_str( $args, $pairs );

		foreach ( $pairs as $name => $value ) {
			$name = (string) $name;
			if ( '' === $value || 'paged' === $name ) {
				continue;
			}
			if ( 0 === strpos( $name, 'wpck_acf_filter_' ) ) {
				// The manager module already reads these from the request.
				continue;
			}
			$query->set( $name, $value );
		}

		// The view's search words live in their own field, not the address.
		$view = self::applied_view();
		if ( null !== $view && '' !== (string) $view['s'] ) {
			$query->set( 's', (string) $view['s'] );
		}
	}

	/**
	 * Handles every write: save, overwrite, default, delete.
	 *
	 * @return void
	 */
	public static function handle() {
		check_admin_referer( self::FORM_ACTION );

		if ( ! WPCK_List_Presets::may_use( get_current_user_id() ) ) {
			wp_die( esc_html__( 'You are not allowed to keep saved views.', 'wp-corekit' ), 403 );
		}

		$cmd  = isset( $_POST[ self::CMD ] ) ? sanitize_key( wp_unslash( $_POST[ self::CMD ] ) ) : '';
		$type = isset( $_POST['wpck_type'] ) ? sanitize_key( wp_unslash( $_POST['wpck_type'] ) ) : '';
		if ( ! in_array( $type, WPCK_List_Presets::types(), true ) ) {
			wp_die( esc_html__( 'That list does not offer saved views.', 'wp-corekit' ), 400 );
		}
		$back = add_query_arg( 'post_type', $type, admin_url( 'edit.php' ) );

		$user_id = get_current_user_id();
		$data    = WPCK_List_Presets::read( $user_id );
		$key     = isset( $_POST[ self::KEY ] ) ? sanitize_key( wp_unslash( $_POST[ self::KEY ] ) ) : '';

		if ( 'save' === $cmd ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				wp_die( esc_html__( 'You are not allowed to edit content on this site.', 'wp-corekit' ), 403 );
			}
			$result = self::save_new( $data, $type );
		} elseif ( 'overwrite' === $cmd ) {
			$result = self::overwrite( $data, $type, $key );
		} elseif ( 'default' === $cmd ) {
			$result = self::set_default( $data, $key );
		} elseif ( 'delete' === $cmd ) {
			$result = self::delete( $data, $key );
		} else {
			$result = array( 'error', 'unknown' );
		}

		WPCK_List_Presets::save( $user_id, $data );

		$back = add_query_arg(
			array(
				'wpck_view_status' => $result[0],
				'wpck_view_reason' => $result[1],
			),
			$back
		);
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Saves the current view as a new one.
	 *
	 * @param array<string, mixed> $data Stored views, changed in place.
	 * @param string               $type Post type.
	 * @return array{0: string, 1: string} Status and reason.
	 */
	private static function save_new( array &$data, $type ) {
		$count = 0;
		foreach ( $data['views'] as $view ) {
			if ( (string) $view['type'] === (string) $type ) {
				++$count;
			}
		}
		if ( $count >= WPCK_List_Presets::LIMIT ) {
			return array( 'error', 'limit' );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- handle() checked the nonce before this runs.
		$name    = isset( $_POST[ self::NAME ] ) ? WPCK_List_Presets::clean_search( wp_unslash( $_POST[ self::NAME ] ) ) : '';
		$address = isset( $_POST[ self::SAVE_QUERY_ARG ] ) ? wp_unslash( $_POST[ self::SAVE_QUERY_ARG ] ) : '';
		$columns = isset( $_POST[ self::COLUMNS ] ) ? wp_unslash( $_POST[ self::COLUMNS ] ) : '';
		$search  = isset( $_POST[ self::SEARCH ] ) ? wp_unslash( $_POST[ self::SEARCH ] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$address = is_string( $address ) ? WPCK_List_Presets::clean_args( $address ) : '';
		$columns = is_string( $columns ) ? WPCK_List_Presets::clean_columns( $columns ) : '';

		if ( '' === trim( $name ) ) {
			$name = __( 'Saved view', 'wp-corekit' );
		}
		$name = WPCK_List_Presets::unique_name( $type, $name, $data['views'] );

		$key = self::new_key( $name, $data['views'] );

		$data['views'][ $key ] = array(
			'name'    => $name,
			'type'    => $type,
			'args'    => $address,
			's'       => WPCK_List_Presets::clean_search( $search ),
			'columns' => $columns,
			'saved'   => time(),
		);
		// A first view becomes the one this user opens by default, so saving is
		// never a write that changes nothing.
		if ( '' === $data['default'] && 1 === count( $data['views'] ) ) {
			$data['default'] = $key;
		}

		return array( 'saved', $name );
	}

	/**
	 * Names the current view over an existing one.
	 *
	 * @param array<string, mixed> $data Stored views, changed in place.
	 * @param string               $type Post type.
	 * @param string               $key  View key.
	 * @return array{0: string, 1: string} Status and reason.
	 */
	private static function overwrite( array &$data, $type, $key ) {
		if ( ! isset( $data['views'][ $key ] ) ) {
			return array( 'error', 'missing' );
		}
		if ( (string) $data['views'][ $key ]['type'] !== (string) $type ) {
			return array( 'error', 'missing' );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- handle() checked the nonce before this runs.
		$name    = isset( $_POST[ self::NAME ] ) ? WPCK_List_Presets::clean_search( wp_unslash( $_POST[ self::NAME ] ) ) : '';
		$address = isset( $_POST[ self::SAVE_QUERY_ARG ] ) ? wp_unslash( $_POST[ self::SAVE_QUERY_ARG ] ) : '';
		$columns = isset( $_POST[ self::COLUMNS ] ) ? wp_unslash( $_POST[ self::COLUMNS ] ) : '';
		$search  = isset( $_POST[ self::SEARCH ] ) ? wp_unslash( $_POST[ self::SEARCH ] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$name    = substr( trim( wp_strip_all_tags( $name ) ), 0, WPCK_List_Presets::NAME_LENGTH );
		$address = is_string( $address ) ? WPCK_List_Presets::clean_args( $address ) : '';
		$columns = is_string( $columns ) ? WPCK_List_Presets::clean_columns( $columns ) : '';

		$data['views'][ $key ]['args']    = $address;
		$data['views'][ $key ]['columns'] = $columns;
		$data['views'][ $key ]['s']       = WPCK_List_Presets::clean_search( $search );
		$data['views'][ $key ]['saved']   = time();
		if ( '' !== $name ) {
			$data['views'][ $key ]['name'] = $name;
		}

		return array( 'saved', $data['views'][ $key ]['name'] );
	}

	/**
	 * Marks one view as this user's default.
	 *
	 * @param array<string, mixed> $data Stored views, changed in place.
	 * @param string               $key  View key.
	 * @return array{0: string, 1: string} Status and reason.
	 */
	private static function set_default( array &$data, $key ) {
		if ( ! isset( $data['views'][ $key ] ) ) {
			return array( 'error', 'missing' );
		}
		$data['default'] = $key;

		return array( 'default', $data['views'][ $key ]['name'] );
	}

	/**
	 * Deletes one view.
	 *
	 * @param array<string, mixed> $data Stored views, changed in place.
	 * @param string               $key  View key.
	 * @return array{0: string, 1: string} Status and reason.
	 */
	private static function delete( array &$data, $key ) {
		if ( ! isset( $data['views'][ $key ] ) ) {
			return array( 'error', 'missing' );
		}
		$name = $data['views'][ $key ]['name'];
		unset( $data['views'][ $key ] );
		if ( $data['default'] === $key ) {
			$data['default'] = empty( $data['views'] ) ? '' : (string) array_key_first( $data['views'] );
		}

		return array( 'deleted', $name );
	}

	/**
	 * A key no stored view uses.
	 *
	 * @param string                          $name  View name.
	 * @param array<string, array<string,mixed>> $views Stored views.
	 * @return string
	 */
	private static function new_key( $name, array $views ) {
		$base = sanitize_key( remove_accents( $name ) );
		$base = '' === $base ? 'view' : substr( $base, 0, 40 );
		$key  = $base;
		$n    = 2;
		while ( isset( $views[ $key ] ) ) {
			$key = $base . '-' . $n;
			++$n;
		}

		return $key;
	}

	/**
	 * Prints the bar above the list table.
	 *
	 * Runs in the admin footer, the place this plugin already uses for a
		 * control that has to work on a screen whose markup it cannot change. The
		 * bar is built from escaped parts only and placed before the list table.
		 *
		 * @return void
		 */
	public static function print_bar() {
		$type = self::current_type();
		if ( '' === $type || ! WPCK_List_Presets::may_use( get_current_user_id() ) ) {
			return;
		}

		$user_id = get_current_user_id();
		$data    = WPCK_List_Presets::read( $user_id );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: the address of the screen being shown, echoed back into escaped form fields.
		$address = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['QUERY_STRING'] ) ) : '';
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$address = WPCK_List_Presets::clean_args( $address );

		$core_columns = function_exists( 'get_column_headers' ) ? get_column_headers( get_current_screen() ) : array();
		$core_columns = is_array( $core_columns ) || $core_columns instanceof ArrayAccess ? (array) $core_columns : array();
		$initial      = implode( ',', array_map( 'strval', array_keys( $core_columns ) ) );

		$own = array();
		foreach ( $data['views'] as $key => $view ) {
			if ( (string) $view['type'] === $type ) {
				$own[ $key ] = $view;
			}
		}

		$action_url = admin_url( 'admin-post.php' );
		$base       = self::base_fields( $action_url, $type );
		$count      = count( $own );

		// The restore address: this list as it stands, without the view marker.
		$clean_url = remove_query_arg( array( self::APPLIED, 'paged' ), add_query_arg( 'post_type', $type, admin_url( 'edit.php' ) ) );
		if ( '' !== $address ) {
			$clean_url = add_query_arg( $address, '', $clean_url );
		}
		if ( '' !== $search ) {
			$clean_url = add_query_arg( 's', $search, $clean_url );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: tells the bar whether a saved view is in effect.
		$in_effect = isset( $_GET[ self::APPLIED ] ) && isset( $own[ sanitize_key( wp_unslash( $_GET[ self::APPLIED ] ) ) ] );
		?>
		<div class="wpck-presets" id="wpck-presets" data-wpck-presets>
			<h2 class="wpck-presets-title"><?php esc_html_e( 'Saved views', 'wp-corekit' ); ?></h2>
			<?php if ( $in_effect ) : ?>
				<p class="wpck-presets-applied">
					<?php
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, escaped name of the view on screen.
					echo esc_html( sprintf( /* translators: %s: view name. */ __( 'Showing the saved view "%s".', 'wp-corekit' ), (string) $own[ sanitize_key( wp_unslash( $_GET[ self::APPLIED ] ) ) ]['name'] ) );
					?>
					<a href="<?php echo esc_url( $clean_url ); ?>"><?php esc_html_e( 'Clear it and show the list without this view', 'wp-corekit' ); ?></a>
				</p>
			<?php endif; ?>
			<p class="wpck-presets-intro">
				<?php
				printf(
					/* translators: 1: number of saved views, 2: maximum number of saved views. */
					esc_html__( 'A view keeps the filters, search words and columns this list shows. You have %1$d of %2$d saved.', 'wp-corekit' ),
					(int) $count,
					(int) WPCK_List_Presets::LIMIT
				);
				?>
			</p>
			<ul class="wpck-presets-list">
			<?php foreach ( $own as $key => $view ) : ?>
				<li class="wpck-preset">
					<strong><?php echo esc_html( (string) $view['name'] ); ?></strong>
					<?php if ( (string) $data['default'] === (string) $key ) : ?>
						<span class="wpck-preset-badge"><?php esc_html_e( 'Default', 'wp-corekit' ); ?></span>
					<?php endif; ?>
					<span class="wpck-preset-meta">
						<?php
						printf(
							/* translators: %s: date the view was saved. */
							esc_html__( 'saved %s', 'wp-corekit' ),
							esc_html( $view['saved'] > 0 ? wp_date( 'Y/m/d g:i a', (int) $view['saved'] ) : '—' )
						);
						?>
						<?php if ( '' !== (string) $view['columns'] ) : ?>
							· <?php echo esc_html( sprintf( /* translators: %d: number of visible columns. */ _n( '%d column', '%d columns', count( explode( ',', (string) $view['columns'] ) ), 'wp-corekit' ), count( explode( ',', (string) $view['columns'] ) ) ) ); ?>
						<?php endif; ?>
					</span>
					<span class="wpck-preset-actions">
						<a class="button button-small" href="<?php echo esc_url( add_query_arg( self::APPLIED, $key, add_query_arg( 'post_type', $type, admin_url( 'edit.php' ) ) ) ); ?>"><?php esc_html_e( 'Apply', 'wp-corekit' ); ?></a>
						<?php if ( (string) $data['default'] !== (string) $key ) : ?>
							<form method="post" action="<?php echo esc_url( $action_url ); ?>" style="display:inline">
								<?php echo $base; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in base_fields(). ?>
								<input type="hidden" name="<?php echo esc_attr( self::CMD ); ?>" value="default">
								<input type="hidden" name="<?php echo esc_attr( self::KEY ); ?>" value="<?php echo esc_attr( (string) $key ); ?>">
								<button type="submit" class="button button-small"><?php esc_html_e( 'Make default', 'wp-corekit' ); ?></button>
							</form>
						<?php endif; ?>
						<a class="button button-small wpck-preset-overwrite" href="#wpck-presets" data-wpck-target="wpck-presets-overwrite" data-wpck-key="<?php echo esc_attr( (string) $key ); ?>"><?php esc_html_e( 'Save over…', 'wp-corekit' ); ?></a>
						<form method="post" action="<?php echo esc_url( $action_url ); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js( sprintf( /* translators: %s: view name. */ __( 'Delete the view "%s"?', 'wp-corekit' ), (string) $view['name'] ) ); ?>');">
							<?php echo $base; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in base_fields(). ?>
							<input type="hidden" name="<?php echo esc_attr( self::CMD ); ?>" value="delete">
							<input type="hidden" name="<?php echo esc_attr( self::KEY ); ?>" value="<?php echo esc_attr( (string) $key ); ?>">
							<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'wp-corekit' ); ?></button>
						</form>
					</span>
				</li>
			<?php endforeach; ?>
			<?php if ( empty( $own ) ) : ?>
				<li class="wpck-preset is-empty"><?php esc_html_e( 'No views yet. Set the filters and columns you want, then save them below.', 'wp-corekit' ); ?></li>
			<?php endif; ?>
			</ul>

			<form method="post" action="<?php echo esc_url( $action_url ); ?>" id="wpck-presets-save" class="wpck-presets-save" data-live-columns="<?php echo '' !== $initial ? '1' : '0'; ?>">
				<?php echo $base; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in base_fields(). ?>
				<input type="hidden" name="<?php echo esc_attr( self::CMD ); ?>" value="save">
				<input type="hidden" name="<?php echo esc_attr( self::SAVE_QUERY_ARG ); ?>" value="<?php echo esc_attr( $address ); ?>">
				<input type="hidden" name="<?php echo esc_attr( self::SEARCH ); ?>" value="<?php echo esc_attr( $search ); ?>">
				<input type="hidden" name="<?php echo esc_attr( self::COLUMNS ); ?>" id="wpck-presets-columns" value="" data-initial="<?php echo esc_attr( $initial ); ?>">
				<label for="wpck-presets-name" class="screen-reader-text"><?php esc_html_e( 'Name of the new view', 'wp-corekit' ); ?></label>
				<input type="text" id="wpck-presets-name" name="<?php echo esc_attr( self::NAME ); ?>" class="regular-text" maxlength="<?php echo (int) WPCK_List_Presets::NAME_LENGTH; ?>" placeholder="<?php esc_attr_e( 'Name this view', 'wp-corekit' ); ?>" autocomplete="off">
				<button type="submit" class="button" id="wpck-presets-submit"<?php echo $count >= WPCK_List_Presets::LIMIT ? ' disabled' : ''; ?>><?php esc_html_e( 'Save this view', 'wp-corekit' ); ?></button>
				<?php if ( '' !== $search ) : ?>
					<p class="description"><?php echo esc_html( sprintf( /* translators: %s: the search words. */ __( 'The search words "%s" are saved with the view.', 'wp-corekit' ), $search ) ); ?></p>
				<?php endif; ?>
				<?php if ( $count >= WPCK_List_Presets::LIMIT ) : ?>
					<p class="description"><?php esc_html_e( 'You have reached the limit. Delete a view to save another.', 'wp-corekit' ); ?></p>
				<?php endif; ?>
			</form>

			<form method="post" action="<?php echo esc_url( $action_url ); ?>" id="wpck-presets-overwrite" class="wpck-presets-overwrite" hidden>
				<?php echo $base; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in base_fields(). ?>
				<input type="hidden" name="<?php echo esc_attr( self::CMD ); ?>" value="overwrite">
				<input type="hidden" name="<?php echo esc_attr( self::KEY ); ?>" id="wpck-presets-overwrite-key" value="">
				<input type="hidden" name="<?php echo esc_attr( self::SAVE_QUERY_ARG ); ?>" value="<?php echo esc_attr( $address ); ?>">
				<input type="hidden" name="<?php echo esc_attr( self::SEARCH ); ?>" value="<?php echo esc_attr( $search ); ?>">
				<input type="hidden" name="<?php echo esc_attr( self::COLUMNS ); ?>" id="wpck-presets-overwrite-columns" value="">
				<label for="wpck-presets-overwrite-name"><?php esc_html_e( 'Replace the saved view', 'wp-corekit' ); ?> <strong id="wpck-presets-overwrite-name-label"></strong></label>
				<input type="text" id="wpck-presets-overwrite-name" name="<?php echo esc_attr( self::NAME ); ?>" class="regular-text" maxlength="<?php echo (int) WPCK_List_Presets::NAME_LENGTH; ?>" autocomplete="off">
				<button type="submit" class="button"><?php esc_html_e( 'Save over this view', 'wp-corekit' ); ?></button>
				<button type="button" class="button-link" id="wpck-presets-overwrite-cancel"><?php esc_html_e( 'Cancel', 'wp-corekit' ); ?></button>
			</form>
		</div>
		<script>
		(function () {
			var names = <?php echo wp_json_encode( array_map( 'strval', array_map( static function ( $view ) { return (string) $view['name']; }, $own ) ) ); ?>;
			var bar = document.getElementById('wpck-presets');
			if (!bar) { return; }
			// Place the bar under the page title, above the filters and the table,
			// where its own CSS gives it a full row of the list layout.
			var wrap = document.querySelector('.wrap');
			var heading = wrap ? wrap.querySelector('h1') : null;
			if (heading && heading.parentNode === wrap) {
				wrap.insertBefore(bar, heading.nextSibling);
			} else if (wrap) {
				wrap.insertBefore(bar, wrap.firstChild);
			}
			var form = document.getElementById('wpck-presets-overwrite');
			var key = document.getElementById('wpck-presets-overwrite-key');
			var label = document.getElementById('wpck-presets-overwrite-name-label');
			var name = document.getElementById('wpck-presets-overwrite-name');
			var list = document.querySelectorAll('.wpck-preset-overwrite');
			Array.prototype.forEach.call(list, function (link) {
				link.addEventListener('click', function () {
					var k = link.getAttribute('data-wpck-key') || '';
					if (key) { key.value = k; }
					if (label) { label.textContent = names[k] || k; }
					if (name && names[k]) { name.value = names[k]; }
					if (form) { form.hidden = false; }
					if (name) { name.focus(); }
				});
			});
			var cancel = document.getElementById('wpck-presets-overwrite-cancel');
			if (cancel) {
				cancel.addEventListener('click', function () { if (form) { form.hidden = true; } });
			}
		}());
		</script>
		<?php
	}

	/**
	 * Hidden fields shared by every form in the bar.
	 *
	 * @param string $action_url Handler address.
	 * @param string $type       Post type.
	 * @return string Escaped HTML.
	 */
	private static function base_fields( $action_url, $type ) {
		unset( $action_url );
		return wp_nonce_field( self::FORM_ACTION, '_wpnonce', true, false )
			. '<input type="hidden" name="action" value="' . esc_attr( self::FORM_ACTION ) . '">'
			. '<input type="hidden" name="wpck_type" value="' . esc_attr( $type ) . '">';
	}

	/**
	 * One notice after a write.
	 *
	 * @return void
	 */
	public static function notice() {
		if ( '' === self::current_type() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status of the redirect that just finished.
		$status = isset( $_GET['wpck_view_status'] ) ? sanitize_key( wp_unslash( $_GET['wpck_view_status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status of the redirect that just finished.
		$reason = isset( $_GET['wpck_view_reason'] ) ? sanitize_text_field( wp_unslash( $_GET['wpck_view_reason'] ) ) : '';
		if ( '' === $status ) {
			return;
		}

		$class   = 'saved' === $status || 'default' === $status || 'deleted' === $status ? 'notice-success' : 'notice-error';
		$message = '';
		if ( 'saved' === $status ) {
			$message = sprintf( /* translators: %s: view name. */ __( 'View "%s" saved.', 'wp-corekit' ), $reason );
		} elseif ( 'default' === $status ) {
			$message = sprintf( /* translators: %s: view name. */ __( 'View "%s" is now your default.', 'wp-corekit' ), $reason );
		} elseif ( 'deleted' === $status ) {
			$message = sprintf( /* translators: %s: view name. */ __( 'View "%s" deleted.', 'wp-corekit' ), $reason );
		} elseif ( 'limit' === $reason ) {
			$message = __( 'You have reached the limit of saved views for this list. Delete one first.', 'wp-corekit' );
		} elseif ( 'missing' === $reason ) {
			$message = __( 'That view no longer exists.', 'wp-corekit' );
		} else {
			$message = __( 'The view could not be saved.', 'wp-corekit' );
		}

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
	}
}
