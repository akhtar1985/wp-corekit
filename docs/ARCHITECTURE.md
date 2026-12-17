# WP CoreKit: Architecture

Version 3.2.0. The rebuilt plugin, from scratch, for shared hosting. Current defect/priority list: [`GAP-SHORTLIST.md`](GAP-SHORTLIST.md).

## Goals, in priority order

1. **Safe.** Least privilege; request data is read only in capability- and nonce-protected handlers; no hidden behaviour.
2. **Light.** Disabled modules cost nothing. No front-end assets. No cron. The activity log owns the only custom table, created only while that module is on.
3. **Simple.** One registry, one settings schema, one module pattern. No framework, no build step.
4. **Honest.** Every feature states its effect and its limits in the admin screen.

## Requirements

| Item | Minimum | Notes |
|---|---|---|
| PHP | 7.4 | Code avoids 8.0+ syntax. PHPCompatibilityWP is clean for 7.4 to 8.3; the live matrix ran on 8.2.29. |
| WordPress | 6.2 | Uses only stable APIs: Settings API, `wp_revisions_to_keep`, `heartbeat_settings`, `show_admin_bar`. The matrix ran on 7.1.5. |
| Database | Any version WP supports | One option row. |
| Server | Shared hosting | No Composer, no Node, no shell access, no cron. |

## File layout

```
wp-corekit/
  wp-corekit.php                 Bootstrap: constants, PHP check, hooks
  uninstall.php                  Removes the plugin's own data only (see the uninstall note below)
  readme.txt                     WordPress.org format
  includes/
    class-wpck-registry.php      Single source of truth for modules and fields
    class-wpck-settings.php      Schema, defaults, sanitize, cast, cache
    class-wpck-duplicator.php    Shared capability-checked post/page/CPT copy service
    class-wpck-content-manager.php Native list columns and ACF completion data
    class-wpck-editor-panel.php  Block/classic editor publishing checklist
    class-wpck-plugin.php        Activation and conditional module loading
    class-wpck-snippets.php      Snippet body storage in its own option
    class-wpck-pages.php         Page rule list: syntax, cleaning and request matching
    class-wpck-menu-export.php   Menu envelope: export, validation, import and rollback
    class-wpck-admin.php         Settings screen (wp-admin only)
  assets/css/admin.css           Settings-screen styles (admin only)
  assets/css/order.css           Sort Order drag and up/down controls (admin only)
  assets/css/notice-drawer.css   Admin-bar notice drawer styles (admin only)
  assets/css/editor-panel.css    Editor checklist styles (admin only)
  assets/js/admin.js             Settings-screen anchors, search and switch state (admin only)
  assets/js/order.js             Drag/up-down ordering and queued AJAX saves (admin only)
  assets/js/quick-edit.js        Populates the Order field in core Quick Edit (admin only)
  assets/js/notice-drawer.js     Moves notices into the admin-bar drawer (admin only)
  assets/js/editor-panel.js      Block-editor checklist panel, no build step (admin only)
  assets/js/term-editor.js       Removes core's plain description row on term screens (admin only)
  modules/
    class-wpck-module-*.php           38 modules. Static boot() only.
  docs/                          This folder
```

## Request flow

1. `wp-corekit.php` checks the PHP version, defines constants and loads three classes.
2. `plugins_loaded` calls `WPCK_Plugin::boot()`.
3. `boot()` reads settings once with `WPCK_Settings::get()`.
4. For each module with `enable_{id}` set to 1, `boot()` requires its file from the registry path and calls its static `boot( $settings )`.
5. In wp-admin only, `WPCK_Admin::init()` adds the settings page.
6. When the Post Manager or Page Manager module is on, `boot()` also loads `WPCK_Content_Manager` for native list columns and `WPCK_Editor_Panel` for the editor checklist. They add no new setting or module; turning both managers off disables both surfaces. The guard hook is registered before the admin-only return, so a REST publish is checked too, while the panel's assets and meta box stay in wp-admin.

A disabled module adds no hooks and loads no file.

## Settings model

- Two options: `wpck_settings`, autoloaded, and `wpck_snippets`, autoload off, which holds the CSS/JS bodies (B4). The autoloaded row stays small.
- Keys come from `WPCK_Registry::all()`. Each module contributes `enable_{id}` plus its own fields.
- **Field types:** `bool`, `int`, `roles`, `post_types`, `taxonomies`, `menus`, `text` (optional `slug` sanitizer), `select` (whitelisted options) and `textarea` (optional `css`, `js` or `kses` sanitizer).
- **Sanitise on save:** `WPCK_Settings::sanitize()` keeps only schema keys. Booleans become 0 or 1. Integers are clamped to their range. Roles, post types, taxonomies and menu targets are whitelisted against registered objects or a strict slug shape. Text is normalised. Selects fall back to the default. Missing checkboxes become 0.
- **Cast on read:** `WPCK_Settings::get()` applies the same rules, so a damaged option row still gives safe values.
- The schema has 74 keys (46 before the activity log added its toggle, retention and row cap, the login protection card added its four lockout limits, Post Manager added the publish guard's `enforce_required_fields`, Admin menu added its rename and order fields, Term fields added its enable key, the term editor added its own, the term merge added `enable_term_merge`, and the term duplicate and the change-type modules added `enable_term_duplicate` and `enable_change_post_type`, the maintenance module added its enable key, mode, title, message and role list, the per-page snippets work added `snippets_css_placement`, `snippets_js_placement` and `snippets_pages`, saved list views added `enable_list_presets` with the `list_presets_roles` picker, Where is this used added `enable_reference_finder`, and Move content added `enable_content_transfer`). A site that has not saved the screen since 3.1.0 still has the row it had before (74 keys on this site once the screen has been saved; a key the row lacks is simply not written until the next save). Defaults are **not** all 0: `login_slug` is `secure-login`, `snippets_location` is `front`, snippet bodies are empty strings, and several integer defaults are non-zero. `defaults()` and missing-field sanitising use the same field-aware `cast()`; the former unconditional `(int)` defect (B1) is fixed.

## Module contract

Each module:

- Lives in `modules/class-wpck-module-{id}.php` and has the class named in the registry.
- Exposes one `public static function boot( array $settings ): void`.
- Adds hooks only inside `boot()`.
- Uses `is_admin()` to split admin and front-end behaviour.
- Reads request data only in a protected handler, or read-only list/filter parameters that do not change state. Every state change uses a nonce and a capability check.
- Never writes to the options table directly. `WPCK_Settings` owns writes through the Settings API and the import handler.

See `ADDING-A-MODULE.md`.

## Settings screen

- `WPCK_Admin::render_page()` renders the module rows, the five group anchors, the search box and the save bar.
- `WPCK_Admin::render_card()` renders one module and delegates each field to `WPCK_Admin::render_field()`.
- `assets/js/admin.js` only enhances the screen. Without JavaScript the group anchors and the search field are hidden and every module row remains visible and saveable.
- The Sort Order screen loads its own admin-only `order.css` and `order.js`. Drag handles are HTML5 draggable elements; up/down buttons are the keyboard-accessible path. Saves are queued so a second drop during a request is not lost. The retired Post/Page Manager screens no longer load assets.
- Drag saves go through `wp_ajax_wpck_save_order`, which checks the nonce, the module whitelist, the post type or taxonomy object and the per-object capability. Post order uses `$wpdb->update()` on `menu_order` and `clean_post_cache()` so `post_modified` is not bumped. Term order uses `wpck_order` term meta.
- REST restriction answers on `rest_authentication_errors` at the default priority, so a handler that already returned an error keeps it, and a signed-in user is never touched. The allowlist is a fixed array in the class plus the `wpck_public_rest_routes` filter; the root route is not on it, because the index is a map of every route for the next request. Matching is prefix-on-a-boundary: `/wp/v2/posts` covers `/wp/v2/posts/12` and `/wp/v2/posts/`, not `/wp/v2/postsfoo`. The route comes from the REST query var, with the request URI only as a fallback for servers that rewrite before WordPress parses.
- The writer never assumes the request is the complete list. It builds the submitted items' current positions, compares the submitted set with every item of that type (`orderable_ids()` / `orderable_term_ids()`), and then: a complete set is numbered 1..N; a partial set reuses only the positions its own items already hold, because renumbering from 1 would overwrite positions held by items that are not in the request (B2); a partial set whose items share a position is refused with 409 and nothing is written. The screen lists at most `MAX_ITEMS` (500) and prints a line saying the rest keep their current position.
- The saved order is applied to the front end only where a listing has no order of its own. `WPCK_Module_Drag_Order::may_reorder()` accepts a main query whose `orderby` is empty, `date`, `date desc` or `date id`, and rejects one that names terms (`post__in`, `post_name__in`, `p`, `page_id`, `name`), so a theme query, a curated set or a single post keeps its own order; `wpck_drag_order_front_query` can veto or extend that decision, and `wpck_drag_order_term_clauses` runs on the finished term clauses.
- Quick Edit never writes the order on its own. The field is followed by a hidden marker that `assets/js/quick-edit.js` sets to `1` only after copying the row's real order into it, so a title-only Quick Edit, a request without scripts, or a stale form cannot reset `menu_order` to 0 (B3); `0` stays a valid deliberate value.
- Export and import live in `WPCK_Module_Export_Import` and are wired through `wpck_after_settings_form`, so the box renders outside the settings form. The file is an envelope (`plugin`, `plugin_version`, `schema_version`, `exported_at`, `excluded`, `settings`); import refuses another plugin's file and a newer layout, and reads the old bare object as a legacy file. Import is two requests: `handle_preview()` validates the upload and stores it in a per-user transient with a random token, `handle_apply()` checks that token and the nonce before writing, and `handle_undo()` restores the raw option bytes kept for six hours. `diff_rows()` and `reset_rows()` are pure functions over the stored values, so the table cannot disagree with what applying would do.
- Per-type modules read their keys from the schema, not from a post-type loop: `list_columns`, `disable_gutenberg` and `revisions_per_type` each build a map from the `*_post` and `*_page` keys that exist and expose it through `wpck_list_columns_types`, `wpck_disable_gutenberg_types` and `wpck_revisions_types`. A filter-added type joins the map; a type that is not in it is left untouched (no silent zero for revisions). The settings screen still stores only post and page.
- Snippet bodies live in `wpck_snippets` (autoload off), not in the settings option. `WPCK_Module_Snippets` registers two printers on `wp_head`/`wp_footer`/`wp_body_open` and two on `admin_head`/`admin_footer`, and each body has its own placement: CSS `head` or `footer`, JS `head`, `body` or `footer`. The admin hooks carry the CSS in the admin head and the JS in the admin footer whatever the front-end placement is.
- The page list is an allowlist cleaned by `WPCK_Pages::clean()` and answered by `WPCK_Pages::matches()`, which reads the request once (`WPCK_Pages::request()`: front page, blog index, search, 404, admin, login, REST, a queried object and its terms) and reports the kinds that apply. An empty list matches every page; a non-empty list that matches nothing prints nothing. Admin screens ignore the list.
- Snippet bodies live in `wpck_snippets` (autoload off), not in the settings option. `WPCK_Snippets::split_on_write()` runs on `pre_update_option_wpck_settings`, so every write path stores them the same way; `WPCK_Settings::get()` merges them back on an admin screen or while `enable_snippets` is on. The one-time move is `WPCK_Snippets::migrate()` (activation hook, and `admin_init` priority 1 for updates that never re-activate), recorded by `wpck_snippets_migrated`.
- `uninstall.php` deletes only what the plugin created: `wpck_settings`, `wpck_snippets`, the `wpck_order` term meta, the lockout transients, the migration flag and the per-user import backup transients. Posts, terms, users and comments are never touched; the residue checks are `TESTING.md` section 21.
- The login module keeps its slug routing separate from its lockout. The lockout keeps two transient counters: `wpck_lockout_<md5(address|account)>` (5 failures, 15 minutes) and `wpck_lockout_ip_<md5(address)>` (20 failures across accounts, 5 minutes, the spray backoff). `wp_login_failed` adds to both, `wp_login` deletes the ones for the client that just signed in, and a refused attempt is skipped so it cannot extend its own window. The check is an `authenticate` filter at priority 30, after core has verified the password: an earlier filter's `WP_Error` is overwritten by core's own callback (measured), so the lock has to be the last word. The address comes from `REMOTE_ADDR` only; a forwarded header is never trusted. `uninstall.php` deletes the `wpck_lockout_*` rows per site.
- Module labels, descriptions, group and icon metadata live in `WPCK_Admin::copy()`, never in the schema.
- The screen keeps the single `wpck_settings` option, the Settings API nonce and capability checks, and the `wpck_after_settings_form` hook. The captured output is rendered in `.wpck-extra-body` outside the main form, so the Export/Import panel is reachable (P0-3 fixed). Export omits `login_slug`; import merges over current settings unless the explicit reset mode is chosen, shows what changes before it writes, and can be undone (P1-4 fixed).
- Term fields adds an image, a hex colour and a Dashicon to the add and edit forms of public taxonomies. It saves on `created_{taxonomy}` / `edited_{taxonomy}` only when the `wpck_save_term` nonce and the taxonomy's `manage_terms` capability pass, validates an attachment ID, `sanitize_hex_color()` and a fixed icon allowlist, deletes a key when its input is empty, and writes only `wpck_term_image`, `wpck_term_colour` and `wpck_term_icon` term meta. Missing inputs leave the meta alone, so Quick Edit cannot wipe it. The front end prints nothing; the form scope is `wpck_term_fields_taxonomies`.
- The term editor puts `wp_editor()` in place of the plain Description box on `term.php` for public taxonomies, and still posts `name=description`, so the value stays in `term.description` and no theme changes. Core prints its own description row before the only hook on that page, so the module hides it with one inline style in `admin_head` and `assets/js/term-editor.js` removes the row once the document is ready. Nothing buffers the page. It reads the term back with the `raw` context, because core's `edit` context escapes the description for display and `wp_editor()` would escape it a second time. Core still filters the saved value with `wp_filter_kses`: inline tags stay, paragraphs, lists and quotes are dropped. Scope is `wpck_term_editor_taxonomies`, settings are `wpck_term_editor_settings`, and a user with `user_can_richedit()` false keeps the plain box.
- The term merge adds a `Merge into…` row action to the Categories list. The preview is a dry run; the confirm form carries a nonce for that exact pair, and `blocked_reason()` re-checks self, taxonomy, default, `uncategorized`, children and last-of-taxonomy both when the link is printed and again before anything is written. Posts move in batches of 50 through `wp_set_post_terms()`, and the source term is deleted only when every post moved.
- The Duplicate module calls `WPCK_Duplicator` instead of maintaining a separate copy loop. The Post/Page Manager toggles only register the duplicate row/bulk actions on the native lists; they do not run a second copy loop or list query. The service checks source `edit_post` and target `create_posts`, creates a draft, copies content, parent, menu order, terms and allowed meta, and skips edit/trash cache keys.

## Native content lists and editor surface

- The core Posts and Pages lists are the only list screens. Search, status views/counts, select-all, screen options, Quick Edit, page hierarchy, core row actions and bulk nonces come from WordPress, not a second query engine (P1-7).
- `WPCK_Admin` redirects the retired `wpck-post-manager` and `wpck-page-manager` URLs to `edit.php` with a `302`. It runs on `admin_page_access_denied` (before core blocks an unregistered page) and again on `admin_init`; only allowlisted `post_status`, `cat` and `paged` values are preserved.
- The enabled type (`edit.php` for Posts when Post Manager is on, Pages when Page Manager is on) receives typed ACF columns from `WPCK_Content_Manager`: every eligible field is registered (up to `MAX_ACF_COLUMNS_LIMIT`, 10), the first four in ACF group order are visible by default, and the rest are hidden by default so the native Screen Options panel is the field picker (`wpck_acf_columns` still sets an explicit list and order, and `wpck_acf_columns_limit` changes how many are visible without a choice). Columns are registered through `manage_{$post_type}_posts_columns` (a real filter, returns the column array) and `manage_{$post_type}_posts_custom_column`; there is no raw array/JSON output. Fields come from `acf_get_field_groups( array( 'post_type' => $pt ) )` → `acf_get_fields()`. That filter is a location-rule match, not a property lookup: a group attached to Pages is invisible while listing Posts, which is what we want. The cost is that a group needing more than `post_type` (category, template, parent page) is skipped, because visibility is per post and a column is per screen — `wpck_acf_columns` can still name those fields explicitly.
- ACF choice fields become list filters too. `WPCK_Content_Manager::render_filters()` runs on `restrict_manage_posts` (native filter bar, top bar only) and `filter_posts()` runs on `pre_get_posts`, adding one `meta_query` clause per active filter to the main query. The value list comes from the field's own `choices`, so only values that exist there are applied and anything else is ignored; `MAX_ACF_FILTERS` (3) caps the controls and `wpck_acf_filter_fields` overrides the set. A select that stores several values, and every type without a closed list, is skipped.
- `WPCK_Module_List_Columns` adds ID, Words, Modified, a sortable Order and a Featured image column to every enabled list, and a Template column only where `post_type_supports( $post_type, 'page-attributes' )` is true. The template label comes from `get_page_templates( $post )` (the theme's registered names), then `Default` for an empty slug, then the raw slug when the theme no longer registers it. The thumbnail is `get_the_post_thumbnail( $post, array( 48, 48 ) )` with an empty alt and a `wpck-list-thumb` class; the cell prints `&mdash;` when there is none. Neither column is sortable and neither reads a setting of its own.
- **The custom-column hook is an action, not a filter.** Core fires `manage_{$post_type}_posts_custom_column` with `do_action` from `WP_Posts_List_Table::column_default()`, so registering the renderer with `add_filter` silently produces empty cells, and the callback must `echo` rather than return. This is the single easiest way to break the list columns.
- Cells are escaped once at output with `wp_kses_post()` and truncated to 60 characters. Image and file fields show a thumbnail and title, link fields show a linked label, post object/relationship show linked titles, taxonomy shows term names, user shows display names, true/false shows Yes/No, colour shows a swatch and hex, and text-like fields show up to three values plus `+N more`. Repeater and flexible content (ACF Pro only) show `3 rows` / `2 layouts`; gallery shows the first thumbnail plus `+N more` and is primed like an image field. Group and clone stay excluded: they have no single readable value for a cell. Four visible columns is deliberate; it keeps 20-row lists readable, while the rest wait behind Screen Options. Registering them hidden costs CPU on each row (core still computes a registered column and hides it with a class) but no queries, because the list is primed once.
- `prime_cache()` runs once on the list screen's main query (`the_posts`) and warms the meta, post, term and user caches for every row, so the cells render from the object cache instead of one query per cell. Measured: 3 queries for 20 rows x 4 complex columns.
- `WPCK_Editor_Panel` adds a read-only “Publishing checklist” document panel in the block editor and a matching classic-editor meta box. Title/content/excerpt/featured image/category/tag state and every required ACF field form one list with one count, followed by the word count, the last-saved time and a duplicate link. It never writes post or ACF values; ACF's own fields remain the editor.
- The ACF rows are read from two places on purpose. `WPCK_Content_Manager::acf_required_fields()` decides which fields belong in the list and their state on the server, which is what the meta box prints; the panel script then re-reads the same fields through `acf.getFields()` after typing, so a row flips without a save or a reload. A field that is not in the DOM keeps the server value, because a collapsed sidebar would otherwise report every field as empty. The field *list* itself is still server-side: a field added in another tab shows up after the editor reloads.
- The block panel uses `wp.editor.PluginDocumentSettingPanel` with a `wp.editPost` fallback and no build step. It loads only on supported edit screens. The classic box is one `add_meta_box()` with no JavaScript duplicate.
- ACF is optional and detected by `function_exists()`. The code path reports an inactive ACF state and skips native columns when ACF is absent; there is no hard dependency. The checklist's inactive payload (`acf.active` false, no fields) was rendered in the browser harness and produced the six core rows plus the inactive note (TESTING section 14, E5), though not by removing ACF from this site.
- Every string the panel shows is localised in PHP and passed in the payload. The plugin ships no `.js` translation file, so `wp.i18n` in the browser would always render English. For the same reason the last-saved date is formatted in PHP: `toLocaleString()` follows the visitor's locale and would disagree with the site's date and time settings and with the meta box. The word count is the one derived value both sides compute, so both use one rule - strip block comments and markup, split on whitespace - instead of `str_word_count()`, which only knows ASCII words.

## Why these choices

- **Registry instead of scattered arrays.** Adding a module touches one list. The schema, the loader and the screen all come from it.
- **Settings API instead of custom forms.** WordPress checks the nonce and the capability on save. The plugin does not reimplement that.
- **One settings row.** A second table would add install and upgrade risk on shared hosts, so the only table in the plugin is the activity log's, and it is limited to events a reader asked for.
- **Labels only in the admin class.** Translation calls run at page load in wp-admin, so no translation call runs too early.
- **Admin-only assets by default.** The settings screen, Sort Order screen and editor checklist load their styles and scripts only on their own admin pages. Modules add no public assets except the opt-in CSS/JS snippets module and the opt-in external-links filter (which changes markup, not assets).

## Not in this version (deliberately)

- SMTP mailer and email log (owner declined 2026-12-06; the activity log itself ships and owns its table)
- PHP snippet execution
- Database cleanup and purge tools
- Cron management or user switching
- Standalone SVG upload
- Any element of the earlier roadmap marked removed

Each one needs an approved design before it is built. See `ROADMAP.md`.