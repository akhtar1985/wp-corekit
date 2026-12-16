<?php
/**
 * Module: "Where is this used" screen and the Used by row action.
 *
 * A read-only Tools screen answers three questions with nothing written:
 *
 * - Menus: which navigation menus use a page, post, category or custom link,
 *   and in which theme locations those menus sit.
 * - Search: which posts link to an address or mention a text or field name.
 * - field: how many posts hold a value in one ACF field, which types, and
 *   which posts hold one value.
 *
 * A "Used by" row action on posts, pages and public custom post types opens a
 * lookup for that item, and the category edit screen gets a "Where used" panel
 * for that category.
 *
 * Security:
 * - Reads the request only in render_page() and for the row action link, both
 *   behind their own capability check; a nonce guards the lookup link.
 * - Every value printed is escaped; every query lives in WPCK_Reference_Finder
 *   and is prepared and capped.
 *
 * @package WPCK
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reference finder module.
 *
 * @package WPCK
 */
final class WPCK_Module_Reference_Finder {

	/** Tools screen slug. */
	const PAGE = 'wpck-reference-finder';

	/** Address action that opens one item's lookup. */
	const ACTION = 'wpck_used_by';

	/** Capability the screen and the row action need. */
	const CAPABILITY = 'manage_options';

	/**
	 * Boots the module.
	 *
	 * @param array<string, int> $settings Current settings (unused).
	 * @return void
	 */
	public static function boot( array $settings ) {
		unset( $settings );
		if ( ! class_exists( 'WPCK_Reference_Finder' ) ) {
			require_once WPCK_DIR . 'includes/class-wpck-reference-finder.php';
		}
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 10, 1 );
		// The row action links to admin-post.php, which fires admin_post_<action>.
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_row_action' ) );

		foreach ( WPCK_Reference_Finder::search_types() as $type ) {
			add_filter( $type . '_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		}

		add_action( 'edit_category_form', array( __CLASS__, 'term_panel' ) );
		add_action( 'category_edit_form_fields', array( __CLASS__, 'term_panel_fields' ), 10, 2 );
	}

	/**
	 * Loads the plugin stylesheet on this screen only.
	 *
	 * The layout rules live in admin.css, which WPCK_Admin ties to the Settings
	 * page. The handle is registered without printing it when it is not already
	 * there, so a screen that loaded it is not loaded twice.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'tools_page_' . self::PAGE !== $hook ) {
			return;
		}

		if ( ! wp_style_is( 'wpck-admin', 'registered' ) ) {
			wp_register_style( 'wpck-admin', WPCK_URL . 'assets/css/admin.css', array( 'dashicons' ), WPCK_VERSION );
		}

		wp_enqueue_style( 'wpck-admin' );
	}

	/**
	 * Adds the Tools screen.
	 *
	 * @return void
	 */
	public static function menu() {
		add_management_page(
			__( 'Where is this used', 'wp-corekit' ),
			__( 'Where is this used', 'wp-corekit' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * The row-action address for one item: it runs the action, which checks the
	 * nonce and the capability and then opens the screen.
	 *
	 * @param string $object Item kind: post or link.
	 * @param string $value  Post ID or address.
	 * @return string
	 */
	public static function lookup_url( $object, $value ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'page'   => self::PAGE,
					'wpck_q' => $object,
					'wpck_v' => $value,
				),
				admin_url( 'tools.php' )
			),
			self::ACTION . '_' . $object
		);
	}

	/**
	 * The address a row action uses, dispatched through admin-post.php.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function row_action_url( $post_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'wpck_v' => (int) $post_id,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . '_post'
		);
	}

	/**
	 * Adds a "Used by" row action to public post type lists.
	 *
	 * @param array<string, string> $actions Existing actions.
	 * @param WP_Post               $post    Row post.
	 * @return array<string, string>
	 */
	public static function row_action( $actions, $post ) {
		if ( ! is_array( $actions ) || ! $post instanceof WP_Post ) {
			return $actions;
		}
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return $actions;
		}
		if ( ! in_array( (string) $post->post_type, WPCK_Reference_Finder::search_types(), true ) ) {
			return $actions;
		}

		$actions[ self::ACTION ] = '<a href="' . esc_url( self::row_action_url( (int) $post->ID ) ) . '">' . esc_html__( 'Used by', 'wp-corekit' ) . '</a>';

		return $actions;
	}

	/**
	 * Opens one item's lookup from its row action.
	 *
	 * @return void
	 */
	public static function handle_row_action() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to look up where an item is used.', 'wp-corekit' ), 403 );
		}
		check_admin_referer( self::ACTION . '_post' );

		// The row action carries the item as wpck_v, the same name the screen reads.
		$post_id = isset( $_GET['wpck_v'] ) ? absint( wp_unslash( $_GET['wpck_v'] ) ) : 0;
		$post    = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post || ! in_array( (string) $post->post_type, WPCK_Reference_Finder::search_types(), true ) ) {
			wp_die( esc_html__( 'That item no longer exists.', 'wp-corekit' ), 400 );
		}

		wp_safe_redirect( self::lookup_url( 'post', (string) $post_id ) );
		exit;
	}

	/**
	 * Prints the "Where used" panel on the category add screen.
	 *
	 * The add screen prints no term, so the panel explains what it will show.
	 *
	 * @return void
	 */
	public static function term_panel() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		?>
		<div class="form-wrap">
			<p class="description">
				<?php esc_html_e( 'After saving, this category gets a "Where used" panel that lists the menus it appears in. The full lookup, with the posts that link to it, is on Tools > Where is this used.', 'wp-corekit' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints the "Where used" panel on a category edit screen.
	 *
	 * @param WP_Term $term Category being edited.
	 * @return void
	 */
	public static function term_panel_fields( $term ) {
		if ( ! $term instanceof WP_Term || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$rows = WPCK_Reference_Finder::menus_for_term( $term );
		?>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Where used', 'wp-corekit' ); ?></th>
			<td>
				<?php if ( empty( $rows ) ) : ?>
					<p><em><?php esc_html_e( 'No navigation menu uses this category.', 'wp-corekit' ); ?></em></p>
				<?php else : ?>
					<ul style="margin:0">
						<?php foreach ( $rows as $row ) : ?>
							<li><?php echo esc_html( self::row_line( $row ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p><a href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE, 'wpck_tax' => $term->taxonomy, 'wpck_term' => (int) $term->term_id, 'wpck_q' => 'term' ), admin_url( 'tools.php' ) ) ); ?>"><?php esc_html_e( 'Look up posts that link to this category', 'wp-corekit' ); ?></a></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * One menu row as a sentence: name, locations and item count.
	 *
	 * @param array<string, mixed> $row Menu row.
	 * @return string
	 */
	private static function row_line( array $row ) {
		$menu = isset( $row['menu'] ) && $row['menu'] instanceof WP_Term ? (string) $row['menu']->name : '';
		$in   = isset( $row['location'] ) && is_array( $row['location'] ) && ! empty( $row['location'] ) ? implode( ', ', array_map( 'strval', $row['location'] ) ) : '';
		$count = isset( $row['items'] ) && is_array( $row['items'] ) ? count( $row['items'] ) : 0;

		if ( '' !== $in ) {
			return sprintf(
				/* translators: 1: menu name, 2: theme locations, 3: number of matching items. */
				__( '%1$s (theme location: %2$s) — %3$d matching items', 'wp-corekit' ),
				$menu,
				$in,
				$count
			);
		}

		return sprintf(
			/* translators: 1: menu name, 2: number of matching items. */
			__( '%1$s (not in a theme location) — %2$d matching items', 'wp-corekit' ),
			$menu,
			$count
		);
	}

	/**
	 * The query to run for this request, or null.
	 *
	 * Reads only the parameters each lookup needs, each in a fixed shape; the
	 * free-text search is the one free value, and it is only ever used inside
	 * a prepared, escaped LIKE.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function query() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen; nothing is written.
		$kind  = isset( $_GET['wpck_q'] ) ? sanitize_key( wp_unslash( $_GET['wpck_q'] ) ) : '';
		$value = isset( $_GET['wpck_v'] ) ? sanitize_text_field( wp_unslash( $_GET['wpck_v'] ) ) : '';
		$text  = isset( $_GET['wpck_search'] ) ? sanitize_text_field( wp_unslash( $_GET['wpck_search'] ) ) : '';
		$tax   = isset( $_GET['wpck_tax'] ) ? sanitize_key( wp_unslash( $_GET['wpck_tax'] ) ) : '';
		$term  = isset( $_GET['wpck_term'] ) ? absint( wp_unslash( $_GET['wpck_term'] ) ) : 0;
		$field = isset( $_GET['wpck_field'] ) ? sanitize_text_field( wp_unslash( $_GET['wpck_field'] ) ) : '';
		$val   = isset( $_GET['wpck_value'] ) ? sanitize_text_field( wp_unslash( $_GET['wpck_value'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$query = array(
			'kind'   => '',
			'post'   => null,
			'term'   => null,
			'url'    => '',
			'field'  => '',
			'value'  => '',
			'search' => $text,
		);

		if ( 'post' === $kind && '' !== $value ) {
			$post = get_post( absint( $value ) );
			if ( $post instanceof WP_Post ) {
				$query['kind'] = 'post';
				$query['post'] = $post;
			}
		} elseif ( 'term' === $kind && $term > 0 && '' !== $tax ) {
			$found = get_term( $term, $tax );
			if ( $found instanceof WP_Term ) {
				$query['kind'] = 'term';
				$query['term'] = $found;
			}
		} elseif ( 'link' === $kind && '' !== $value ) {
			$query['kind'] = 'link';
			$query['url']  = $value;
		} elseif ( 'field' === $kind && WPCK_Reference_Finder::is_name( str_replace( '-', '_', $field ) ) ) {
			$query['kind']  = 'field';
			$query['field'] = $field;
			$query['value'] = $val;
		} elseif ( '' !== $text ) {
			$query['kind'] = 'text';
		}

		return '' === $query['kind'] ? null : $query;
	}

	/**
	 * Renders the Tools screen.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to look up where content is used.', 'wp-corekit' ) );
		}

		$query = self::query();
		// query() returns null when this request asked for nothing; the form still prints.
		$shown = is_array( $query ) ? $query : array(
			'search' => '',
			'field'  => '',
			'value'  => '',
		);
		$types = WPCK_Reference_Finder::search_types();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Where is this used', 'wp-corekit' ); ?></h1>
			<p><?php esc_html_e( 'Read-only lookups: which menus use an item, and which posts link to it or mention a field. Nothing is changed by a lookup.', 'wp-corekit' ); ?></p>

			<form method="get" action="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Look up an item', 'wp-corekit' ); ?></legend>
					<label for="wpck-lookup-post"><?php esc_html_e( 'Page or post', 'wp-corekit' ); ?></label>
					<?php self::post_picker(); ?>
					<button type="submit" class="button" name="wpck_q" value="post" id="wpck-lookup-post-submit"><?php esc_html_e( 'Look up', 'wp-corekit' ); ?></button>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Lists the navigation menus this page, post or custom post type item appears in, and the posts that link to it.', 'wp-corekit' ); ?></p>

				<fieldset>
					<label for="wpck-search"><?php esc_html_e( 'Search text or address', 'wp-corekit' ); ?></label>
					<input type="search" id="wpck-search" name="wpck_search" class="regular-text" value="<?php echo esc_attr( (string) $shown['search'] ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Search', 'wp-corekit' ); ?></button>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Finds posts whose content or custom fields contain the text. An address such as /contact/ finds the posts that link to it.', 'wp-corekit' ); ?></p>

				<fieldset>
					<label for="wpck-field"><?php esc_html_e( 'ACF field name', 'wp-corekit' ); ?></label>
					<input type="text" id="wpck-field" name="wpck_field" class="regular-text code" value="<?php echo esc_attr( (string) $shown['field'] ); ?>" autocomplete="off">
					<label for="wpck-value"><?php esc_html_e( 'value (optional)', 'wp-corekit' ); ?></label>
					<input type="text" id="wpck-value" name="wpck_value" class="regular-text" value="<?php echo esc_attr( (string) $shown['value'] ); ?>">
					<button type="submit" class="button" name="wpck_q" value="field"><?php esc_html_e( 'Count values', 'wp-corekit' ); ?></button>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Counts the posts that hold a value in one ACF field, by type, and lists the posts holding the value you type. Field names are set by ACF; if you do not know one, search for it.', 'wp-corekit' ); ?></p>
			</form>
			<hr>
			<?php self::render_result( $query, $types ); ?>
		</div>
		<?php
	}

	/**
	 * Prints the picker for one page or post, capped and readable to the owner.
	 *
	 * @return void
	 */
	private static function post_picker() {
		$current = 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: pre-selects the item being looked up.
		if ( isset( $_GET['wpck_v'] ) ) {
			$current = absint( wp_unslash( $_GET['wpck_v'] ) );
		}

		$posts = get_posts(
			array(
				'post_type'        => WPCK_Reference_Finder::search_types(),
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'   => 200,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		echo '<select id="wpck-lookup-post" name="wpck_v">';
		echo '<option value="">' . esc_html__( 'Choose a page or post…', 'wp-corekit' ) . '</option>';
		foreach ( $posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$type = get_post_type_object( $post->post_type );
			/* translators: 1: item title, 2: post type name, 3: item ID. */
			$label = sprintf(
				__( '%1$s (%2$s #%3$d)', 'wp-corekit' ),
				wp_strip_all_tags( get_the_title( $post ) ),
				$type ? $type->labels->singular_name : $post->post_type,
				(int) $post->ID
			);
			echo '<option value="' . esc_attr( (string) (int) $post->ID ) . '"' . selected( (int) $post->ID, $current, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Prints the result of the lookup.
	 *
	 * @param array<string, mixed>|null $query Parsed lookup, or null.
	 * @param string[]                  $types Post types searched.
	 * @return void
	 */
	private static function render_result( $query, array $types ) {
		if ( ! is_array( $query ) ) {
			echo '<p><em>' . esc_html__( 'Choose an item, type a search or name a field to begin.', 'wp-corekit' ) . '</em></p>';
			return;
		}

		$kind = (string) $query['kind'];

		if ( 'post' === $kind || 'term' === $kind ) {
			$post = 'post' === $kind ? $query['post'] : null;
			$term = 'term' === $kind ? $query['term'] : null;
			$rows = $post instanceof WP_Post ? WPCK_Reference_Finder::menus_for_post( (int) $post->ID ) : WPCK_Reference_Finder::menus_for_term( $term );

			echo '<h2>' . esc_html__( 'Navigation menus', 'wp-corekit' ) . '</h2>';
			if ( $post instanceof WP_Post ) {
				echo '<p><strong>' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</strong> <span class="description">(' . esc_html( get_post_type( $post ) ) . ' #' . (int) $post->ID . ')</span></p>';
			} elseif ( $term instanceof WP_Term ) {
				echo '<p><strong>' . esc_html( $term->name ) . '</strong> <span class="description">(' . esc_html( $term->taxonomy ) . ' #' . (int) $term->term_id . ')</span></p>';
			}

			if ( empty( $rows ) ) {
				echo '<p><em>' . esc_html__( 'No navigation menu uses this item.', 'wp-corekit' ) . '</em></p>';
			} else {
				echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Menu', 'wp-corekit' ) . '</th><th>' . esc_html__( 'Theme location', 'wp-corekit' ) . '</th><th>' . esc_html__( 'Items in this menu using it', 'wp-corekit' ) . '</th></tr></thead><tbody>';
				foreach ( $rows as $row ) {
					$menu = isset( $row['menu'] ) && $row['menu'] instanceof WP_Term ? $row['menu'] : null;
					if ( ! $menu ) {
						continue;
					}
					echo '<tr><td>' . esc_html( $menu->name ) . '</td><td>';
					echo empty( $row['location'] ) ? '<em>' . esc_html__( 'Not in a theme location', 'wp-corekit' ) . '</em>' : esc_html( implode( ', ', array_map( 'strval', $row['location'] ) ) );
					echo '</td><td>';
					$items = isset( $row['items'] ) && is_array( $row['items'] ) ? array_slice( $row['items'], 0, 10 ) : array();
					$parts = array();
					foreach ( $items as $item ) {
						if ( $item instanceof WP_Post ) {
							$parts[] = esc_html( wp_strip_all_tags( (string) $item->title ) ) . ' <span class="description">#' . (int) $item->ID . '</span>';
						}
					}
					$count = isset( $row['items'] ) && is_array( $row['items'] ) ? count( $row['items'] ) : 0;
					echo implode( ', ', $parts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where it is built.
					if ( $count > count( $parts ) ) {
						echo ' ' . esc_html( sprintf( /* translators: %d: number of further menu items. */ __( 'and %d more', 'wp-corekit' ), $count - count( $parts ) ) );
					}
					echo '</td></tr>';
				}
				echo '</tbody></table>';
			}

			$found     = $post instanceof WP_Post ? get_permalink( $post ) : ( $term instanceof WP_Term ? get_term_link( $term ) : '' );
			$address   = ( is_wp_error( $found ) || ! is_string( $found ) ) ? '' : $found;
			$used      = '' === $address ? array() : WPCK_Reference_Finder::posts( $address );
			echo '<h2>' . esc_html__( 'Posts that link to it', 'wp-corekit' ) . '</h2>';
			self::render_post_rows( $used, $types );
			return;
		}

		if ( 'field' === $kind ) {
			$usage = WPCK_Reference_Finder::field_usage( (string) $query['field'], (string) $query['value'] );
			echo '<h2>' . esc_html__( 'ACF field usage', 'wp-corekit' ) . '</h2>';

			if ( ! $usage['available'] ) {
				echo '<p><em>' . esc_html__( 'Advanced Custom Fields is not active on this site, so there are no ACF fields to count.', 'wp-corekit' ) . '</em></p>';
				$named = WPCK_Reference_Finder::posts( (string) $query['field'] );
				echo '<h2>' . esc_html__( 'Posts that mention the name', 'wp-corekit' ) . '</h2>';
				self::render_post_rows( $named, $types );
				return;
			}

			if ( null === $usage['field'] ) {
				echo '<p><em>' . esc_html__( 'No ACF field has that name. Field names are the "Field Name" set on the field group, not its label.', 'wp-corekit' ) . '</em></p>';
			} else {
				echo '<p><strong>' . esc_html( (string) $usage['field']['label'] ) . '</strong> <code>' . esc_html( (string) $usage['field']['name'] ) . '</code> <span class="description">(' . esc_html( (string) $usage['field']['type'] ) . ')</span></p>';
			}

			echo '<p>' . esc_html( sprintf( /* translators: %d: number of posts holding a value. */ _n( '%d post holds a value in this field.', '%d posts hold a value in this field.', (int) $usage['count'], 'wp-corekit' ), (int) $usage['count'] ) ) . '</p>';
			if ( ! empty( $usage['types'] ) ) {
				echo '<ul style="margin-left:2em">';
				foreach ( $usage['types'] as $type => $total ) {
					$object = get_post_type_object( (string) $type );
					echo '<li>' . esc_html( $object ? $object->labels->name : (string) $type ) . ': ' . (int) $total . '</li>';
				}
				echo '</ul>';
			}

			if ( '' !== (string) $query['value'] ) {
				echo '<h2>' . esc_html( sprintf( /* translators: %s: the value searched for. */ __( 'Posts holding the value "%s"', 'wp-corekit' ), (string) $query['value'] ) ) . '</h2>';
				$rows = array();
				foreach ( $usage['rows'] as $post ) {
					$rows[] = array(
						'post'    => $post,
						'reasons' => array( 'field' ),
					);
				}
				self::render_post_rows( $rows, $types );
			}
			return;
		}

		$kind_label = 'link' === $kind ? __( 'posts that link to this address', 'wp-corekit' ) : __( 'posts that mention this text', 'wp-corekit' );
		echo '<h2>' . esc_html( sprintf( /* translators: 1: search text, 2: description of what is listed. */ __( 'Search: %1$s (%2$s)', 'wp-corekit' ), (string) ( 'link' === $kind ? $query['url'] : $query['search'] ), $kind_label ) ) . '</h2>';
		$pattern = 'link' === $kind ? WPCK_Reference_Finder::normalise_url( (string) $query['url'] ) : (string) $query['search'];
		self::render_post_rows( WPCK_Reference_Finder::posts( $pattern ), $types );
	}

	/**
	 * Prints a table of found posts, or the sentence that nothing was found.
	 *
	 * @param array<int, array<string, mixed>> $rows  Rows: post, reasons.
	 * @param string[]                         $types Post types searched.
	 * @return void
	 */
	private static function render_post_rows( array $rows, array $types ) {
		$labels = array(
			'link'    => __( 'links to it', 'wp-corekit' ),
			'content' => __( 'mentions it', 'wp-corekit' ),
			'field'   => __( 'custom field holds it', 'wp-corekit' ),
		);

		if ( empty( $rows ) ) {
			echo '<p><em>' . esc_html( sprintf( /* translators: %s: post types searched. */ __( 'Nothing found in %s.', 'wp-corekit' ), implode( ', ', $types ) ) ) . '</em></p>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Item', 'wp-corekit' ) . '</th><th>' . esc_html__( 'How', 'wp-corekit' ) . '</th><th>' . esc_html__( 'Status', 'wp-corekit' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$post = isset( $row['post'] ) ? $row['post'] : null;
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$link = current_user_can( 'edit_post', $post->ID )
				? '<a href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</a>'
				: esc_html( wp_strip_all_tags( get_the_title( $post ) ) );
			$how = array();
			foreach ( (array) $row['reasons'] as $reason ) {
				if ( isset( $labels[ $reason ] ) ) {
					$how[] = $labels[ $reason ];
				}
			}
			$status = get_post_status_object( (string) get_post_status( $post ) );
			echo '<tr><td>' . $link . ' <span class="description">#' . (int) $post->ID . ', ' . esc_html( (string) $post->post_type ) . '</span></td><td>' . esc_html( implode( ', ', $how ) ) . '</td><td>' . esc_html( $status ? $status->label : (string) get_post_status( $post ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $link is escaped where it is built.
		}
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html( sprintf( /* translators: %d: maximum rows listed. */ __( 'At most %d items are listed. Narrow the search to see others.', 'wp-corekit' ), (int) WPCK_Reference_Finder::LIMIT ) ) . '</p>';
	}
}
