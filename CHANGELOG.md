# Changelog

> **These entries are historical.** Each one records what was tested on its own date, including the limits of that day. Where an entry says something could not be tested because there was "no administrator login", later work superseded it; those lines now name the `docs/TESTING.md` section that replaced the limit. The current state of any item is in `docs/GAP-SHORTLIST.md`, and the current evidence is in `docs/TESTING.md`.

## 3.7.0 (2026-12-17)

Rebuilt the Settings and Info & Guide screens in a light, wp-admin-native style. No settings keys were added or removed; the schema is still 75 keys over 39 modules.

- New light theme that matches wp-admin, with page background and full-width layout on the plugin screen.
- Sticky group sidebar with active counts, Expand all / Collapse all, and a scroll highlight for the group in view.
- New module cards: icon tile, On/Off pill, right-aligned toggle, clear description, and a collapsible Details & options panel with Affects and Recovery rows.
- Field layout fixed so ZidanForm inputs, selects, steppers, switches and native chip pickers line up in one column.
- New Info & Guide page with hero, live stat tiles, quick start, build rules, tools screens, filters and constants, feature cards, options catalog and developer card.
- Export / Import tab and the live save bar restyled to the same theme.
- Fixed the unsaved-changes guard blocking the Save button: the form now clears the guard on submit, so saving completes and reloads with the WordPress "Settings saved" notice.
- Cleaned up the redesign: removed unused markup classes and CSS rules, rewrote the Zidan bridge to target the vendor's real `.zs-*` classes and `--zs-*` tokens, and simplified the admin JS (one count updater, one toggle sync, simpler discard reset).
- Desktop and mobile review pass on the Settings, Export / Import and Info & Guide tabs: the header Save button now hides on the Export / Import and Info & Guide tabs and on narrow screens, where the sticky save bar carries Save and Discard.
- Mobile tabs compacted to fit one row at 375px, and the Info & Guide stat tiles now use a 2×2 grid on small screens.
- Fixed the Import dropzone layout and labels: the vendor title and hint attributes are now used, the accept filter is `.json`, and the file label rule no longer overrides the dropzone.
- Replaced the missing `dashicons-import` icon with `dashicons-migrate` on the Move content card and the Info & Guide tools list.
- Restyled Tools > Move content and Tools > Activity log in the shared admin design: cards, plain fieldset labels, aligned form controls, 36px buttons, a capped import dropzone and a scrollable preview table. The activity log now loads the admin stylesheet, uses a card layout with a filter row, and scrolls its table inside the card on mobile instead of widening the page.
- Moved both Tools screens to the shared `.wpck-btn`, `.wpck-tools-card`, `.wpck-table-scroll` and `.wpck-data-table` classes and removed the old WordPress `.button` classes from their buttons. The shared `.wpck-btn` rule is unchanged, so the Settings screen buttons keep their size.
- Tested the Move content preview and undo cards with a real JSON file. Fixed the stacked action buttons in the preview card, which touched on mobile: the preview and undo card action rows now use `.wpck-form-actions` with an 8px gap. Raised the admin asset version to `3.7.0.6` so browsers load the new CSS.
- Tested on WordPress 7.2 with PHP 8.2.29 in a signed-in browser: toggle, Discard, Save, reload persistence and restore were driven through the real screen, and the counts, save bar and Save button state updated correctly. Re-checked the three tabs and both Tools screens at 1440×900 and 390×844 with no horizontal overflow and no console errors.

## 3.6.6 (2026-12-17)

Stops the menu transfer import box from printing at the bottom of every wp-admin screen — the owner's site showed the panel (and the no-menu-locations note) under every page.

### Menu transfer footer box — scoped

- The module hooked one renderer onto both `admin_print_scripts-nav-menus.php` and the generic `admin_print_footer_scripts`. The footer hook fired on every admin screen, so the import box (its heading, description and the "this theme does not register menu locations" note) appeared at the bottom of every page: Dashboard, Posts, Settings, everywhere. It also printed a second copy inside the page head on nav-menus.php, which browsers hoisted to the top of the body.
- `inject_links()` now branches on `current_filter()`: the head hook prints only the Export-link script; the footer hook prints the import box on the menu screen itself, and — when the theme registers no menu locations and WordPress refuses nav-menus.php — on the Dashboard, the one screen every admin opens. No other screen prints anything.
- The Export-link script moved into a private helper, `print_export_link_script()`; its body is unchanged. Both hooks are still registered, so the runtime-hook selfcheck is unaffected.
- The settings-page suppression from 3.6.1 (overlap with the Export / Import tab) is preserved.

### Versions

- `WPCK_VERSION` and the plugin header: 3.6.6. readme.txt stable tag: 3.6.6. No settings keys were added or removed; the schema is still 75 keys over 39 modules.

## 3.6.5 (2026-12-16)

Fills out the Plugin Info & Guide tab, adds the developer identity, and fixes accordion padding on the settings page.

### Plugin Info & Guide — full catalogs

- **All features card**: every module grouped into the same five groups as the Settings tab, each row showing a live status dot, an On/Off pill, the module description and its option count. Generated from `WPCK_Registry::all()` + `WPCK_Admin::copy()`, so the catalog can never drift from the Settings tab. Header states how many modules are on right now.
- **Options & settings card**: every stored option with its human label, a type badge (Toggle / Number / Text / Dropdown / Text area / Role chips / Menu picker / Post type chips / Taxonomy chips) and the value saved right now — booleans as On/Off pills, arrays as comma lists, selects as their human label, long text truncated at 60 characters, empty values as "Default (empty)". Grouped and counted the same way (36 options across 15 modules as of this version).
- **Developer card**: Akhtar Ali Shekh, web.aliakhtar@gmail.com (mailto) and github.com/akhtar1985 (opens in a new tab, `rel="noopener noreferrer"`).
- Two new helpers render the catalogs: `WPCK_Admin::option_type_label()` (type map) and `WPCK_Admin::option_value_html()` (escaping happens there; the call site is marked with a phpcs ignore as before).

### Developer identity

- Plugin header: `Author: Akhtar Ali Shekh` and `Author URI: https://github.com/akhtar1985`.
- readme.txt: contributors tag now `akhtar1985`.

### Accordion padding (settings page)

- `.wpck-accordion-body` gains top padding (was `0 16px 16px`, content touched the summary).
- `.wpck-row-body` — the wrapper for fields inside a module card's Details disclosure — had **no rule at all**; fields sat flush against the accordion border. Now `padding: 0 16px 16px`, matching the summary inset.
- `.wpck-facts-inner` gains the same 16px side padding.
- `.wpck-menu-group` (the nested accordion in the admin-menu item picker) had no styling; it now matches the shared accordion look (border, radius, chevron, hover) and pads its chip rows.

### Gradients — final sweep

- The one remaining gradient in rendered UI was the vendored ZidanForm "fancy" scrollbar thumb (`plugin-theme.css`, third-party). `zidan-bridge.css` now flattens it to a solid border-coloured bar inside both plugin screens. Zero gradients remain in any rendered surface.

### Versions

- `WPCK_VERSION` and the plugin header: 3.6.5. readme.txt stable tag: 3.6.5. The stale "36 registry modules" note in the selfcheck docblock is corrected to 39.

## 3.6.4 (2026-12-16)

Softens the admin palette and removes every gradient from the UI, per the owner's feedback that gradient colors made the design feel harsh. Also completes the code-quality, security and optimization review.

### UI — soft palette, no gradients

- **Shell icon**: the `linear-gradient(135deg, ...)` is replaced with a solid soft tint (`var(--wpck-accent-soft)`) and a thin border — a quiet badge instead of a glossy block.
- **Active module card header**: the `linear-gradient(90deg, ...)` is replaced with a solid `var(--wpck-accent-soft)`.
- **Palette softened**: accent `#89b4fa` → `#93b4e0` (muted periwinkle), hover `#74c7ec` → `#a8c3ea`, press `#b4befe` → `#b8cdef`, ok `#a6e3a1` → `#a3d9b1` (soft green), warn `#f38ba8` → `#e8a0a8` (soft rose). New `--wpck-ok-soft` and `--wpck-warn-soft` tint tokens. The softened palette is applied consistently across `admin.css`, `zidan-bridge.css` and `order.css`.
- **Zero gradients remain** anywhere in the plugin's CSS.

### Code quality / security / optimization review

The full review found the codebase in good shape; no further code changes were required:

- **Comparisons**: 320 strict (`===`), 0 loose (`==`).
- **Dead code**: 0 TODO/FIXME/XXX markers, no deprecated functions.
- **N+1 queries**: none — the duplicator's `get_post_meta( $post->ID )` fetches all meta in one call.
- **Settings caching**: `WPCK_Settings::get()` caches per request (`private static $values`); all 18 call sites share one cached read.
- **Queries**: all use `$wpdb->prepare()` or hardcoded table names; the `SELECT *` in the audit-log views is correct (the screens need every column and the queries are `LIMIT`ed).
- **Autoload**: `wpck_settings` (small, needed on every request) is autoloaded; `wpck_snippets` (bodies, potentially large) is autoload-off — both correct.
- **File reads**: every upload read is guarded by `is_uploaded_file()` with a hard size cap (`MAX_IMPORT_SIZE + 1`).
- **REST**: the public allowlist is fixed in code, not database-editable — a free-text allowlist would be a vulnerability.
- **Asset loading**: the 293 KB `zidan-form.js` is enqueued in the footer, strictly on the plugin's own admin screen hook, never globally.

## 3.6.3 (2026-12-16)

Security patch — two defense-in-depth fixes from the codebase audit. No backdoors, missing capability checks, or injection vulnerabilities were found; these two fixes close minor surfaces that should not exist even though neither was directly exploitable.

### Fixes

- **Removed redundant `maybe_unserialize()` in `WPCK_Duplicator::duplicate()`** (`includes/class-wpck-duplicator.php`). The duplicate routine read post meta with `get_post_meta()` and then called `maybe_unserialize()` on each value before writing it to the copy. WordPress core already deserializes meta values inside `get_post_meta()`, so the second call was a no-op in normal operation — but it was an unnecessary PHP object-deserialization surface if the database were ever poisoned by a second plugin's SQL injection. The value is now passed straight through to `add_post_meta()`. No behavior change: the copy still carries the same meta values as before.
- **Escaped `</script>` in the JS snippet fallback path** (`modules/class-wpck-module-snippets.php`). The snippets module prints a JS body inside a `<script>` tag. The primary path uses `wp_get_inline_script_tag()` (WordPress 6.2+, the declared minimum), which handles this safely in core. The fallback path (which only runs if that function does not exist) echoed the body with only `wp_check_invalid_utf8()` — a literal `</script>` in the body could break out of the tag and inject HTML. The fallback now runs `str_replace( '</script>', '<\\/script>', $js )` before echoing, so the closing tag cannot appear in the body. This path is dead code on WordPress 6.2+ but is hardened for defense-in-depth. The snippets module remains an intentional admin-only feature (`manage_options` required to edit snippet bodies).

### What was NOT changed

- All PHP hooks, AJAX/REST endpoints, nonces, capability checks, and module behaviors are unchanged.
- The snippets module (CSS/JS output) remains restricted to `manage_options` — it is an intentional admin-only feature, not a vulnerability.
- The file-editor module (which denies `edit_themes`/`edit_plugins`/`edit_files`) is a security hardening feature and is unchanged.
- No settings keys were added or removed. The schema is still 75 keys over 39 modules.

## 3.6.2 (2026-12-16)

Refines the admin hub for scannability and cohesion. The 39 modules are regrouped under clearer category names, a filter bar (All / Active / Inactive) sits alongside the search, each module card carries a status dot, and the contextual CSS files adopt the shared design tokens.

### Changes

- **Regrouped the 5 category labels** to match the plugin's actual scope: Content & Taxonomies, Performance & Cleanup, Admin & Editor Tweaks, Security & Access, Import / Export & Logs. The group keys are unchanged, so no module moves and no behavior changes.
- **Filter bar** (All / Active / Inactive) with live counts. Clicking a pill hides cards that don't match; the search and the filter apply together. Counts update live when a toggle changes, so the Active/Inactive numbers stay honest before you save. Keyboard: `/` focuses the search; `Escape` clears it.
- **Status dot** on each module card title — green when the module is on, muted when off — so the on/off state is visible at a glance without reading the toggle text.
- **Token system cleanup.** Removed the duplicate self-referencing token block at the end of admin.css (`--wpck-border: var(--wpck-border)` was a no-op). The token block at the top is the single source of truth.
- **order.css adopts the dark `--wpck-*` tokens.** The Sort Order screen (Tools > Sort Order) now defines the same dark palette on its `.wpck-sort-order` root, so it reads as part of the same design system instead of hardcoding light `#fff`/`#dcdcde` colors that clash with the dark shell.
- **editor-panel.css refined** with consistent spacing and structure. It keeps wp-admin-native colors (it renders in the block/classic editor, not the shell) but adopts the shared design language.

### Verification

- `node --check` passes on `assets/js/admin.js` and `assets/js/zidan-bootstrap.js`.
- PHP brace balance is perfect (diff 0) on `class-wpck-admin.php`.
- No banned markup (`form-table`, `do_settings_sections`, `nav-tab-wrapper` = 0).
- No settings keys added or removed. Schema still 75 keys / 39 modules.

## 3.6.1 (2026-12-16)

Fixes five visual defects found from screenshots of the 3.6.0 shell running on a dark wp-admin color scheme. The shell is now dark-themed by default, so text and controls are visible whether the user's wp-admin scheme is light or dark.

### Fixes

- **Dark theme.** The shell's palette is now dark (`--wpck-surface: #1e1e2e`, `--wpck-text: #cdd6f4`, `--wpck-accent: #89b4fa`) with `color-scheme: dark` set on the root container. Every surface, border, text color, input background, button, chip and shadow is retuned for dark backgrounds. The zidan-bridge tokens are retuned to match. Card headers, the Save Changes button, the sticky save bar and the nav pills all have proper contrast now.
- **Toggle state label no longer overlaps the module title.** The module-head grid's first column is widened from 56px to 120px, so the toggle track + the ON/OFF state label fit without colliding with the title in column 2.
- **Sticky save bar has a solid opaque background.** The savebar's `background` is explicitly set to the surface color with a strong shadow and `z-index: 90`, so card content no longer bleeds through.
- **Search icon no longer overlaps the placeholder.** The search input's `padding-left` is forced to `40px !important` so the magnifier icon never sits on top of the text.
- **Module cards have a visible header strip.** Each card now has a `.wpck-module-head` row with a distinct background (`--wpck-surface-2`) and a bottom border, so the toggle + title read as a header. The description, risk warning, facts and fields are wrapped in a `.wpck-module-body` div below the header. Active cards get an accent-gradient header.
- **Menu-transfer footer box suppressed on the settings page.** The menu-transfer module's `inject_links()` (which fires on `admin_print_footer_scripts` on every admin screen) now skips when the current screen is `settings_page_wp-corekit`, so its unscoped import box no longer overlaps the Export / Import tab's content.

### Verification

- `node --check` passes on `assets/js/admin.js` and `assets/js/zidan-bootstrap.js`.
- PHP brace balance is perfect (diff 0) on `class-wpck-admin.php` and `class-wpck-module-menu-transfer.php`.
- No settings keys were added or removed. The schema is still 75 keys over 39 modules.

## 3.6.0 (2026-12-16)

The admin UI is rebuilt as a standalone SaaS-style shell. Every plugin admin page now renders inside an isolated root container (`<div id="plugin-modern-ui" class="wpck-admin-shell">`) with a scoped CSS reset that overrides default wp-admin styles. No legacy WordPress markup is used: no `<table class="form-table">`, no `do_settings_sections()`, no `.postbox`, no `.nav-tab-wrapper`. The Settings API contract, the nonce flow and the registry/copy single-source-of-truth are unchanged. No settings keys were added; the schema stays at 75 keys over 39 modules.

### New admin shell

- **Isolated root container** `#plugin-modern-ui.wpck-admin-shell` with a scoped reset (box-sizing, typography, margins, input overrides) so core WordPress CSS cannot break spacing or borders inside the shell.
- **Sticky top header bar** on every plugin admin page: plugin icon + name + version pill badge, top-level navigation pills (**Settings**, **Export / Import**, **Plugin Info & Guide**), and a primary **Save Changes** CTA with an unsaved-changes dot indicator.
- **Pill-style tabs** with smooth Vanilla JS panel switching and URL hash persistence (`#tab-settings`, `#tab-export-import`, `#tab-info`). Back/forward navigation works.
- **Card grid**: responsive CSS Grid (`repeat(auto-fit, minmax(360px, 1fr))`) with white elevated cards (`border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.04)`).
- **Accordions**: `<details class="wpck-accordion">` with rotating chevron icons for advanced options and documentation sections.
- **Custom toggle switches**: every checkbox is a CSS pill toggle (44×24px) with label + helper subtext. The old `.wpck-switch` markup is replaced.
- **Unsaved-changes indicator**: the Save CTA starts disabled and wakes on the first change, with a yellow dot when dirty. A `beforeunload` guard warns before navigating away.

### Export / Import rebuild (2-column card grid)

- The Export/Import screen is now a tab panel with a responsive 2-column grid: **Card 1 (left) = Export**, **Card 2 (right) = Import**.
- **Export** gains a ZidanSelect multi-select (`<select class="wpck-select" multiple data-zidan-select data-variant="tags">`) listing all 39 modules. Leave it empty to export everything, or pick specific modules to export only their keys. The export handler reads `wpck_export_modules[]` from POST, filters the payload to the chosen modules' enable switches + fields, and adds a `modules` field to the JSON envelope (`'all'` or the array of slugs).
- **Import** keeps the two-step preview → apply flow and the 6h undo, now rendered as a ZidanSelect dropzone file input.
- The export/import panel is always available (no longer gated by the module toggle) — it is a core admin utility.

### ZidanSelect integration (mandatory)

- The vendored library is moved to `assets/vendor/zidan-select/` (from `assets/vendor/zidan/`).
- Enqueued strictly on the plugin's admin screen hook (`settings_page_wp-corekit`), never globally.
- Initialized on every `.wpck-select` element via Vanilla ES6+ JS (`initZidanForms`), with search, multi-select tags, and the dropzone file variant. Zero jQuery.
- The scoped config (`window.ZIDAN_FORM_CONFIG`) targets `#plugin-modern-ui, .wpck-content-transfer` so controls on other admin screens are untouched.

### Plugin Info & Guide tab

- A new third tab renders documentation as a card grid: About (active count + version + ACF status), Build rules (accordions explaining the no-cron/no-HTTP/no-tracking rules), Tools screens (links to the four Tools > sub-screens), and Filters & constants (the safe-mode `wp-config.php` constants and the REST filter).

### Verification

- `node --check` passes on `assets/js/admin.js`, `assets/js/zidan-bootstrap.js` and `assets/vendor/zidan-select/zidan-form.js`.
- PHP brace balance is perfect on `class-wpck-admin.php` (diff 0) and `class-wpck-module-export-import.php` (the diff=1 is a PHPDoc `{before:...}` type annotation, not code).
- No banned markup: `form-table`, `do_settings_sections`, `nav-tab-wrapper` and `postbox` all return 0 occurrences in the admin source.
- The new shell ID `plugin-modern-ui` is present; the zidan-select folder is referenced in the enqueue; `render_export_import_panel()` and the module-filtering `export_payload(array $modules)` exist.
- No settings keys were added or removed. The schema is still 75 keys over 39 modules. No existing value moves.
- A live WordPress-backed browser pass is pending on a host with PHP and WordPress.

## 3.5.1 (2026-12-15)

A gap audit of the existing 39 modules found eleven defects in code that was already shipped: a literal `\n` printed on the maintenance page, a term-duplicate copy that silently dropped image/colour/icon because it read the wrong meta keys, a REST leak where a restricted custom post type's single GET bypassed the filter, a feed-path gap in external-link processing, a saved-list-views filter that could never add a custom post type, four uninstall-cleanup gaps where plugin-written transients and term meta survived deletion, and two filter docblocks that pointed at the wrong file. All are fixed. No settings keys were added or removed; the schema stays at 75 keys over 39 modules.

### Fixes

- **Maintenance page printed a literal `\n`.** `WPCK_Module_Maintenance::message()` concatenated `$stored . '\n<p>'` in single quotes, so the two characters `\` and `n` appeared between the stored message and the "due back in N minutes" line. The `\n` is dropped; the wait line is now its own `<p>`.
- **Term duplicate dropped image, colour and icon.** `WPCK_Module_Term_Duplicate::META_KEYS` listed fictitious keys (`term_color`, `term_icon`, `term_image`, `term_image_alt`) that no module writes. The term-fields module writes `wpck_term_image`, `wpck_term_colour`, `wpck_term_icon`. The constant now mirrors those three keys, so a duplicate carries the image, colour and icon as the card claims. The same wrong-key list appeared in `WPCK_Content_Transfer::always_local()` (with `_`-prefixed mirrors); the fictitious `_wpck_term_image_alt` is dropped there too. The term-duplicate test harness was updated to set and read the correct keys.
- **Restricted custom post type leaked through REST.** The content_restrict module hooked `rest_prepare_post` and `rest_prepare_page` but not `rest_prepare_{cpt}`, so a direct `GET /wp/v2/{cpt}/{id}` for a restricted custom post type returned the full payload to an unauthorized caller (collections were filtered by `the_posts`, but a single GET was not). The module now loops every public type with `show_in_rest` and hooks `rest_prepare_{name}` for each, closing the leak the card already promised was closed. A source-level assertion was added to the content-restrict harness.
- **External links were not processed in full-content feeds.** Only `the_content` was hooked; WordPress feed rendering goes through `the_content_feed` for full-content feeds, so the "in feeds" part of the card was only true for excerpt feeds that happened to call `the_content`. The same callback is now hooked on `the_content_feed` at priority 20. Excerpt feeds (`the_excerpt_rss`) are left alone, since an excerpt is already a shortened form.
- **Saved-list-views filter could never add a custom post type.** `WPCK_List_Presets::types()` applied the `wpck_list_presets_types` filter, then re-checked every entry against the original `self::TYPES` constant (`post`, `page`), so a CPT the filter returned was silently dropped. The check now validates with `post_type_exists()` only, so a filter that returns a CPT slug works as the card and the docblock claim. The docblock was rewritten to match.
- **Uninstall left plugin-written data behind.** Four families of plugin-owned data survived deletion: the term-fields term meta (`wpck_term_image`, `wpck_term_colour`, `wpck_term_icon`), the content-transfer import marker (`_wpck_content_import` on imported drafts), and the per-user preview/undo transients of the settings export/import, menu transfer and content transfer modules. `uninstall.php` gains two new cleanup functions: `wpck_uninstall_delete_plugin_meta()` (term meta + the import marker) and `wpck_uninstall_delete_import_transients()` (the three transient families, by `LIKE` prefix). Both are wired into the multisite and single-site branches. The imported drafts themselves are never touched — only the plugin-owned marker.
- **Two filter docblocks pointed at the wrong file.** `wpck_disable_gutenberg_types` and `wpck_revisions_types` both carried `/** This filter is documented in modules/class-wpck-module-list-columns.php */`, but list-columns.php documents `wpck_list_columns_types` — a different filter. Each now has an inline docblock that names the filter, its parameters and its purpose.

### Verification

- `node --check` passes on all three JS files (unchanged from 3.5.0).
- PHP brace balance is perfect (diff 0) on every modified file: `class-wpck-module-maintenance.php`, `class-wpck-module-term-duplicate.php`, `class-wpck-module-content-restrict.php`, `class-wpck-module-external-links.php`, `class-wpck-module-disable-gutenberg.php`, `class-wpck-module-revisions-per-type.php`, `class-wpck-content-transfer.php`, `class-wpck-list-presets.php`, `uninstall.php`, and both updated test harnesses.
- The content-restrict harness gains two new source-level assertions (CPT REST hook coverage, open-redirect guard).
- The term-duplicate harness now sets and reads `wpck_term_colour`/`wpck_term_icon`/`wpck_term_image` instead of the fictitious keys.
- No settings keys were added or removed. The schema is still 75 keys over 39 modules. No existing value moves.

## 3.5.0 (2026-12-15)

Two things ship together: a new module (N-15, restrict a post or page by role) and a redesigned settings screen. The module is the thirty-ninth; the schema grows from 74 to 75 keys (the one module switch, and nothing else). No existing value moves.

### Restrict a post or page by role (`content_restrict`, N-15)

- New **Restrict a post or page by role** card, `content_restrict`, `enable_content_restrict`, off by default, 39th module. Lives in `modules/class-wpck-module-content-restrict.php` (no shared rules file, no settings fields beyond the switch).
- Adds an **Access by role** side meta box to the edit screen of posts, pages and public custom post types. Pick the roles that may view an item, and choose what others see: the excerpt, or the login screen. Per-post configuration lives in protected post meta (`_wpck_restrict_roles`, `_wpck_restrict_mode`) behind a nonce and the type's `edit_post` capability.
- On the front end, `the_posts` removes restricted items the current viewer may not see (covers the main query, feeds and REST collections that go through WP_Query); `template_redirect` shows the excerpt or sends to login on a single restricted post; `rest_prepare_post`/`rest_prepare_page` return a 403 for a single restricted item an unauthorized caller fetches directly.
- Administrators always see everything. A logged-out visitor fails any restricted post. The restriction is **display-only access control, not encryption** — the card's risk note says so, and the meta-box hint says so. A theme or plugin that calls `get_post()` directly still reads the row.
- The `wpck_content_restrict_post_types` filter narrows which public types carry the meta box. Turning the module off removes the meta box and stops every front-end filter; the stored role lists stay on the posts until cleared or the plugin is deleted. Uninstall drops both meta keys.
- Ships with the stub-based harness `tests/content-restrict-tests.php` (66 checks): the registry and schema, the `can_view` role check (public, logged-out, subscriber, editor, author, admin bypass, empty roles), `filter_posts` (drops restricted, keeps public, admin sees all, wp-admin no-op), the save path (nonce + capability + whitelist + empty-roles-clears + revision no-op + unknown-mode fallback), boot hooks (admin vs front-end), `gate_single` (excerpt adds `the_content` filter, login calls `wp_safe_redirect` + `exit`), `excerpt_body` (returns excerpt + notice, passes content through for public), and source-level safety (no `update_option`, no cron, no outbound HTTP, no `unserialize`, protected meta keys). The harness is auto-discovered by `tests/run-all.php`.

### Settings screen redesign

- The settings screen gets a fresh visual identity: a cooler, more modern palette (deeper accent `#1d4fc4`, softer surfaces, refined borders), a pill-style group nav, and active-module cards that carry a left accent stripe and a faint accent tint so the ON state is visible without reading the toggle text.
- Card hover lifts to the alt surface; the sticky save bar gains a shadow and a fade-in animation when something changes (suppressed under `prefers-reduced-motion`).
- The vendored ZidanForm controls (added in 3.4.0) keep working unchanged: the bridge stylesheet now reads the new `--wpck-accent-soft` and `--wpck-alt-2` tokens so checked chips and locked chips match the new palette.
- The Settings API contract, the nonce flow, the dirty-tracking in `admin.js` and the no-JS fallback are unchanged. No settings keys were added by the redesign.

### Verification

- `node --check` passes on `assets/js/admin.js`, `assets/js/zidan-bootstrap.js` and `assets/vendor/zidan/zidan-form.js`.
- PHP brace balance is perfect (diff 0) on every modified file: `wp-corekit.php`, `class-wpck-admin.php`, `class-wpck-registry.php`, `class-wpck-module-content-restrict.php`, `uninstall.php`, both test harnesses.
- The new module has zero references to `update_option`, `add_option`, `wp_schedule_event`, `wp_remote_*`, `curl_*` or `unserialize`.
- The settings-tests.php harness (stub-based, no WordPress needed) auto-covers the new module: it loops the registry and schema, so it asserts `content_restrict` is registered, `enable_content_restrict` is a bool off by default, the module file exists and declares its class, and the admin copy block carries title/desc/affects/recovery.
- A live WordPress-backed browser pass is pending on a host with PHP and WordPress (`docs/TESTING.md` row B10). The static checks are complete.

## 3.4.0 (2026-12-15)

The settings screen and the Tools > Move content screen get a redesigned control layer. The form's semantic HTML, the Settings API contract, the nonce flow and the dirty-tracking in `admin.js` are unchanged: every native `<input>`, `<select>` and `<textarea>` stays in the DOM, keeps its `name`, its value and its constraint validation, and the form still saves through `options.php`. A vendored, zero-dependency form library (ZidanForm 2.6.2, MIT) now enhances those controls in place, and a small bridge stylesheet maps the library's tokens onto the wp-admin palette so the result reads as native WordPress rather than a third-party skin. No settings keys were added: the schema stays at 74 keys and 38 modules, and no existing value moves.

### Redesigned admin controls

- **Select** fields (snippets location, the export picker on Tools > Move content) render as a searchable listbox with keyboard navigation and type-ahead. The native `<select>` and its `<option>` values stay, so the Settings API read on save is unchanged.
- **Switch** toggles (every module on/off) render as an iOS-style track through ZidanForm when JavaScript runs; the hand-built `.wpck-switch-track` span stays as the no-JS fallback. The `.wpck-state` ON/OFF text and the `is-on` card class still drive `admin.js`.
- **Checkbox chip groups** (post types, taxonomies, admin menu picker, role picker) render as pill buttons. The `is-checked` and `is-locked` state classes are preserved; the bridge stylesheet repaints locked chips with a dashed border and reduced opacity.
- **Text** fields (login slug) get a consistent input chrome and an optional clear button. The live slug validator in `admin.js` keeps running because the native input stays in the DOM.
- **Textarea** fields (CSS/JS snippet bodies, menu renames, page rules, maintenance message) get autogrow to their content. The native textarea keeps its name and value, so the existing kses/js/slug sanitisers are unchanged.
- **Number** fields (revision limit, Heartbeat interval, login lockout limits) get a − / + stepper. The native input keeps its `min`, `max`, `step` and `inputmode`; the Settings API integer cast is unchanged.
- **File upload** on Tools > Move content renders as a dropzone with a 1 MB guard and a hint line. The two-step import flow (preview via token, then `hash_equals` confirm) is unchanged: the dropzone is UI only, the file still POSTs to the existing `admin_post` handler, and nothing is written before the confirmation.

### Vendored assets

- `assets/vendor/zidan/plugin-core.css` (47 kB, structure), `plugin-theme.css` (55 kB, tokens/skins) and `zidan-form.js` (300 kB, full classic-script bundle) are vendored locally from `zidan-select@2.6.2` (MIT, https://github.com/akhtar1985/zidan-select). **No outbound HTTP, no CDN**: the files ship inside the plugin, in keeping with the project rule "no external requests, no tracking". See `assets/vendor/zidan/NOTICE.md` for the source, license and upgrade path.
- `assets/css/zidan-bridge.css` (new) loads after both vendored stylesheets and maps the library's `--zidan-*` tokens onto the screen's `--wpck-*` palette, constrains the dropdown panel `z-index`, preserves the `.is-locked` chip state, and honours `prefers-reduced-motion`.
- `assets/js/zidan-bootstrap.js` (new) sets `window.ZIDAN_FORM_CONFIG` defaults before the library's DOMContentLoaded auto-init, scopes init to `.wp-corekit-settings` and `.wpck-content-transfer`, and re-runs after a WP notice is inserted. Init is wrapped in a try/catch so a failure to enhance never breaks the form: native inputs still submit.
- The full bundle is used because the settings screen mixes control families (select, checkbox, switch, file, text, textarea, number). Loading a per-control subset alongside the full bundle is forbidden by the upstream README.

### What did NOT change

- No settings keys were added, removed or renamed. The schema is still 74 keys over 38 modules. No existing value moves.
- No module adds a hook until its `enable_{id}` is `1`. No cron, no outbound HTTP, no Composer/Node, no second custom table.
- The Settings API still owns the write path; modules never call `update_option()`. The redesign is presentational: it touches how controls render, not how they save.
- No AJAX save endpoint was added. The library's AJAX/remote-select support (`data-zidan-fetch-url`) and upload API (`data-zidan-upload-url`) are NOT wired, because a per-field AJAX save would violate the one-settings-row rule and the two-step import preview would be bypassed. The library's `simulateUpload` mode is used for the dropzone so the native form POST still carries the file.

### Verification

- `node --check` passes on `assets/js/admin.js`, `assets/js/zidan-bootstrap.js` and `assets/vendor/zidan/zidan-form.js`.
- The PHP changes are limited to `WPCK_Admin::enqueue()` (new `enqueue_zidan()` helper), `WPCK_Admin::render_field()` (data attributes on existing inputs), `WPCK_Module_Content_Transfer::enqueue()` (loads the vendored assets on the Tools screen) and the Move content import form (data attributes on the file input and the export select). No logic changed.
- A live WordPress-backed browser pass is pending on a host with PHP and WordPress (`docs/TESTING.md` row B10). The static checks (attribute presence, enqueue order, dependency graph, no outbound HTTP) are complete.

## 3.3.0 (2026-12-15)

One gap is closed: a single post or page can leave the site as a JSON file and arrive on another as a draft. The version moves to 3.3.0 and the schema from 73 to 74 keys: the one added switch aside unchanged. The module already shipped in the folder (its class, its module file and its test row); this release is the documentation, the version stamp and the count repair that had lagged behind the code.

### Move one post or page as a file (`content_transfer`, N-13)

- New **Move one post or page as a file** card, `content_transfer`, `enable_content_transfer`, off by default, 38th module. Its rules live in `includes/class-wpck-content-transfer.php` and its screen and handlers in `modules/class-wpck-module-content-transfer.php`.
- **Export** adds an "Export (JSON)" row action to every post, page and public custom post type row the user may edit, and a picker on the Tools > Move content screen. The download is `wp-corekit-<type>-<slug>-<date>.json`, a versioned envelope (`plugin`, `plugin_version`, `schema_version`, `exported_at`, `source`, `post`, `meta`, `terms`, `left_out`).
- The file carries the title, content, excerpt, slug, discussion settings, `menu_order` and the page template, plus the custom fields a policy allows and the terms the post sits under as slugs per taxonomy. What was left out is counted: the author, the date, the featured image and the comments always stay on the source site, so an import never impersonates the original author or re-publishes on the original date.
- **Import** is two steps: read the file and see what it holds, then confirm. Nothing is written before the confirmation, and the stored preview lasts an hour per user. The apply step compares its token with `hash_equals()`.
- An import never edits or deletes anything that is already here: it always creates a new draft through `wp_insert_post`, written by the importing user. The last import can be thrown away again for six hours from the Move content screen, and undo deletes only that one draft — proven by a `_wpck_content_import` marker the row carries, matched against the transient, never accepting a row whose mark does not agree.
- The meta policy mirrors `WPCK_Duplicator::SKIP_META`: a key beginning with an underscore never travels, the site-local keys (`enclosure`, `wpck_order`, the term-field keys and the import marker) stay local, a key is refused unless it matches `^[a-zA-Z0-9][a-zA-Z0-9_-]{0,127}$`, and a site can block one more key with the `wpck_content_transfer_may_carry` filter. Nothing is ever unserialised: a stored serialized blob travels as the string it is, and a nested object from a file is refused rather than run.
- A term is never created by an import. A file from another site names slugs this site may not have; the import reports how many were skipped instead of inventing categories the owner did not ask for. Only taxonomies the target type uses are read, and a taxonomy that is not `show_ui` is not offered.
- Uploads are refused above 1 MB, when the name does not end in `.json`, and when the body is not JSON after a byte order mark; `json_decode` is the test, not the name. The file is read with a one-byte overshoot so a file that grew between the size check and the read is still caught.
- Both actions check the nonce first and then the capability (`edit_post` to export, the type's `create_posts` to import, `delete_post` to undo); every output is escaped and every literal is translatable. The screen is not reachable without the import right.
- Unit harness `tests/content-transfer-tests.php` (152 checks) covers the registry entry and the schema shape, the boot guards (no admin hook off-wp-admin, no cron, no front-end asset), the meta policy and its filter, the export envelope and every field, every refusal path of `parse()` (non-array, list, wrong plugin, newer schema, missing post, missing type, private type, empty post, poisoned meta, unknown taxonomy, a term that is not here), the import itself (a draft by the importer, the original untouched, no underscore key written, the term that exists assigned, the hidden taxonomy not carried, no child row invented), the undo (matched mark deletes, mismatched mark refuses, no-mark refuses, source and term table left alone), the file reader and the JSON sniff, the addresses and hooks, the nonce and capability lines, the `hash_equals` token and the screen rendered without a fatal. It creates its own administrator, post, category and terms and deletes them, and it puts the settings row back.

### Also

- `WPCK_Admin::copy()` already held the card for this module; `docs/ROADMAP.md`, `docs/NEW-GAP-PLAN.md`, `README.md` and `readme.txt` now agree with the code at 38 modules and 74 keys (the files said 37 and 73, the test already asserted 38 and 74).
- The suite now counts 19 harnesses and 1155 checks (was 18 and 1003 at 3.2.0), the content-transfer harness being the addition with its 152 checks. The 3.2.0 pass of the 18 older harnesses was green; the new harness has been verified by source inspection, and its WordPress-backed run is pending on a host with PHP and WordPress (`docs/TESTING.md` row B10). PHPCS remains absent from this machine, so the standards rows in `docs/TESTING.md` section 66 stay BLOCKED rather than passed.

## 3.2.0 (2026-12-14)

Two gaps are closed and one that had been left half-built is finished. The version moves to 3.2.0 and the schema from 70 to 73 keys: the switches for the two modules and the role list saved views read. Everything here was driven in a signed-in browser on WordPress 7.2, which is what found three of the four defects below; the unit harnesses were green for all of them beforehand.

### Saved list views (`list_presets`, N-01 and N-02)

- New **Saved list filters and columns** card, `list_presets`, `enable_list_presets`, off by default, with `list_presets_roles` deciding who may keep views. An administrator can always keep views; if no role is chosen, only administrators can.
- A bar above the Posts, Pages and public custom post type lists saves the filters, the search words and the visible columns as the list currently shows them, up to 10 named views, in one user-meta key (`wpck_views`). Nothing is shared between authors and nothing is written on the front end.
- Apply reopens the same address; one view can be marked default; a view can be overwritten in place; deleting the view that was the default hands the default to the next view. Every write goes through one `admin_post` handler behind a nonce and `WPCK_List_Presets::may_use()`.
- **Defect found in the browser, then fixed:** the columns were always saved empty. The script read `window.hiddenColumns`, which WordPress 7.2 no longer defines, and looked for `#the-list-region`, which does not exist on the screen. `assets/js/list-presets.js` now reads the columns from the list table's header cells and the Screen Options panel, and keeps the older global in step when a site still has it.
- **Second defect found in the browser, then fixed:** applying a view restored its filters but never its columns, because nothing on the server ever passed them to the script. `maybe_enqueue()` now prints the applied view's columns with `wp_add_inline_script()`.
- **Third defect found in the browser, then fixed:** the settings screen printed the raw key `list_presets_roles` instead of a label. `render_field()` reads `$copy[ $key ]` at the top of the copy map; the label had been written inside the module's nested block, where nothing looks. It moved to the top level with its `_hint`, and `tests/settings-tests.php` now resolves the map instead of searching the file for a string, which is the check that had let this through.

### Where is this used (`reference_finder`, N-12)

- Finished a module that existed in code but had no test, no documentation and no version, and that **fatally errored** on WordPress 7.2: it called `wp_get_nav_menu_locations()`, a function that does not exist. It now uses core's `get_nav_menu_locations()` behind a `function_exists()` guard.
- Tools > Where is this used answers three questions: which menus use a page, post or custom link; which posts link to an item or mention a field name; how many posts hold a value in an ACF field. A "Used by" row action on public post type lists jumps straight to the first answer. Four prepared, capped reads, no writes, `manage_options`.
- Non-builtin public post types are now searchable, and a menu item is found whether the typed address is relative (`/contact/`) or absolute, by indexing the stored link under its path as well.
- **Fourth defect found in the browser, then fixed:** the row action linked to `admin-post.php` (which fires `admin_post_<action>`) while the handler was registered on `admin_action_<action>`, so every "Used by" click landed on a WordPress error page. The hook now matches the route, and `tests/reference-finder-tests.php` asserts that the route a link uses is the hook the module answers.
- `tests/reference-finder-tests.php` (94 checks) covers the menu reads, the capped content search, the ACF field usage, the row action, the screen and the promise that a lookup writes nothing.

### The test baseline, repaired

- `tests/list-columns-tests.php` and `tests/publish-guard-tests.php` reused an auto-draft that no longer exists on the site, so their fixture ID was null, the run fataled inside `array_diff_assoc()` and the baselines were never restored. Each now creates its own row and deletes it, and otherwise restores the row column for column.
- Site-state counts that had gone stale (a schema of 70 keys, 7 categories, 8 categories) are now snapshots taken by the run, not numbers in the file. `tests/term-merge-tests.php` no longer asserts a floor on the site's category total, because another plugin on the test site adds and removes categories while the suite runs; it asserts on the terms it created instead.
- `tests/change-post-type-tests.php` read the site's own `news` category and `tips` tag for its taxonomy-orphan checks. A demo seeder renamed them and three checks failed on a module that was working. The run now creates and deletes its own two terms.
- `tests/static-rules-tests.php` (16 checks) is new. PHPCS is not installed on this machine, and a missing binary must not mean no static gate: this file enforces the rules the project states in words (no outbound HTTP, no cron, one writer of the settings row, no `eval`/`unserialize`/`extract`/`@`, no request value on a query line, no PHP 8 syntax, nonce and capability in every file that writes content, text domain, registry/module-file parity).
- `tests/run-tests.ps1` is the single-command entry point (lint, `node --check`, every harness, PHPCS when present). PHP cannot spawn child PHP through a cmd shell on this Windows host, which is why the runner is PowerShell and not a PHP loop.
- **BLOCKED, not passed:** `phpcs` is absent from this machine (no binary, no composer, no cached phar), so the WPCS and PHPCompatibility rows in `docs/TESTING.md` section 66 are recorded BLOCKED with the command that restores them. They were PASS on earlier dates and that history is left in the older sections.

### Also

- `WPCK_Admin::copy()` gained the two labels above; `docs/ARCHITECTURE.md`, `docs/ROADMAP.md`, `docs/GAP-SHORTLIST.md`, `README.md` and `readme.txt` now agree with the code at 37 modules and 73 keys (the files said 35 and 70, and one said 33 and 61).
- `docs/TESTING.md` sections 64, 65 and 66 hold the browser evidence, the reference-finder record and the baseline repair. Section 63's release-package rows describe the 3.1.0 build and are superseded by this release for the version, module and key counts.


## 3.1.0 (2026-12-12)

A medium gap is closed: a navigation menu can leave the site as one JSON file and be built again from it, with its order and its children. The version moves to 3.1.0 and the schema from 69 to 70 keys, the one added switch aside unchanged.

### Menu export and import

- New **Menu export and import** card, `menu_transfer`, `enable_menu_transfer`, off by default, 35th module. Its file is `modules/class-wpck-module-menu-transfer.php`.
- The file is one envelope: `plugin`, `schema_version` (1), `kind` (`nav_menu`), `menu` (name, slug, description) and `items`. Each item carries its own place from 1, its parent's place, title, url, type (`post_type`, `taxonomy` or `custom`), object, object id, description, tooltip, target, classes and xfn. Nothing else is written.
- **Export** is a link next to core's Delete on the menus screen (`admin.php?action=wpck_export_menu&menu=<id>` with a nonce); the download is `wp-corekit-menu-<slug>-<date>.json` with `Cache-Control: no-store`.
- **Import** is a two-step box: read the file, see what would be created (items kept and dropped, the name the new menu gets), then confirm. Nothing is written before the confirmation, and the stored preview lasts an hour per user.
- An import never edits or deletes a menu that is already here: it always creates a new menu, dated when a name is taken, through core's own `wp_update_nav_menu_item()`. The last import can be deleted again for six hours.
- A menu item whose object is gone from this site is skipped and counted with a reason rather than pointed at a missing page, and the items under it move up one level instead of dangling.
- Validation is field by field: the `plugin` name, the schema version, the item type, a custom link's address, the post type and the taxonomy, the URL through `esc_url_raw()`, the text through `wp_strip_all_tags()` with the script bodies removed first, classes cut to 10, `target` kept only as `_blank`.
- Uploads are refused above 1 MB, when the name does not end in `.json`, and when the body is not JSON after a byte order mark; `json_decode` is the test, not the name.
- The box is printed in the admin footer of every admin screen, because WordPress refuses its own menus screen ("Your theme does not support navigation menus or widgets.") on a theme that registers no menu locations. The export link still sits next to core's Delete on `nav-menus.php` where that screen exists.
- Both actions check the nonce first and then `edit_theme_options`; the apply step compares its token with `hash_equals()`; every output is escaped and every literal is translatable.
- Unit harness `tests/menu-transfer-harness.php` has 91 checks: the registry and the schema, the hooks, the export shape, every refusal path, the text cleaning, the hierarchy rebuilt from places rather than ids, the missing-object skip, rollback, the two-step tokens and both timeouts. It deletes the menus it creates and puts the settings row back byte for byte.
- The other harnesses that asserted the settings row by a fixed key count and the `serialize()` md5 now compare the JSON form and the schema keys, because the row has grown by one switch per module since that count was written.
## 3.0.0 (2026-12-09)

A medium gap is closed: the two snippet bodies can go where the page needs them and can be limited to the pages that should carry them. The version moves to 3.0.0 because the stored shape of the module grows by three keys and the printing path changed; nothing existing is renamed.

### Per-page CSS and JavaScript

- The **CSS/JS snippets** card keeps its two bodies and gains three keys: `snippets_css_placement` (`head` or `footer`), `snippets_js_placement` (`head`, `body` or `footer`) and `snippets_pages` (the allowlist). The schema has 69 keys and 34 modules.
- Each body has its own placement, so the stylesheet can sit in the head while the script waits in the footer, and the other way round. Defaults are unchanged: CSS in the head, JS in the footer.
- `body` writes the script through `wp_body_open`, which a classic theme may never call; a block theme calls it from `template-canvas.php`. A body prints once per request, at the first place it is allowed, so a page that also loads the footer cannot receive a second copy.
- The page list is an allowlist of up to 50 rules, each at most 120 characters, cleaned by `WPCK_Pages::clean()`: `id:12`, `slug:contact`, `type:page`, `taxonomy:category`, `term:category/books`. An unknown line is dropped, `term:` needs a taxonomy that is registered or core, and a slug is checked against `sanitize_title()`. An empty list means every page, which is what the module did before.
- Matching uses the request, not a loop: `WPCK_Pages::request()` reads the queried object, the front page, the blog index, a search, a 404, the admin, `wp-login.php` and REST, and lists the kinds that apply, so a page and its category can both be named without a query per rule.
- The answer is filterable with `wpck_snippets_matches` (`bool` match, array of clean rules). The bodies are still filterable with `wpck_custom_css_snippet` and `wpck_custom_js_snippet`.
- Admin screens are their own place: the CSS prints in the admin head and the JS in the admin footer whatever the front-end placements say, and the page list never narrows them. The `snippets_location` choice still decides whether `front`, `admin` or `both` load anything.
- The bodies are read when they print, through `WPCK_Snippets::all()`, so a second boot in one request prints the bodies as they stand rather than the ones it booted with. `WPCK_Module_Snippets::boot()` also returns early when the module is off, so a direct boot cannot print.
- `define( 'WPCK_DISABLE_SNIPPETS', true );` in wp-config.php still turns every snippet off. The bodies still live in `wpck_snippets` with autoload off and still leave `wpck_settings` untouched when the split filter writes them.
- Unit harness `tests/snippets-tests.php` has 54 checks: registry and schema, the rule cleaners and their limits, the request kinds, every placement pair, the body copy printing once, the page gating in both directions, the match filter, the admin registrations, the sanitizers, and a raw restore that puts the row back byte for byte.
- Whole harness suite: 15 files, 712 checks, 0 failed; PHPCS clean with 0 errors in 50 PHP files (77 alignment warnings remain in `class-wpck-admin.php`); `php -l` clean in 50 plugin files.

### Fixed while building it

- A second boot in the same request printed the bodies of the first boot, because the getters read the settings array stored at boot. They now read the stored bodies.
- `boot()` trusted its caller to have checked the enable key. It now refuses to register anything when the module is off, which is what the plugin loader already did.
## 2.9.0 (2026-12-08)

A medium gap is closed: the site can show a short maintenance or coming-soon page to visitors while the people who work on it keep working. The version moves to 2.9.0 because a module and its enable key are added; the stored option stays the 46-key row of 2.1.0 and gains nothing, so an install that never turns the module on stores exactly what it stored before.

### Maintenance and coming-soon mode

- One **Maintenance and coming-soon mode** card (Tools group, risk level danger). It is off by default. Nothing is registered while it is off.
- When it is on and a visitor is not allowed through, `template_redirect` sends `Retry-After: 3600` and calls `wp_die()` with `response => 503`, `code => 'wpck_maintenance'` and `back_link => false`. The same test filters `set_status_header`, so a front-end status of 200 is answered 503 too and a crawler is not told the site is fine.
- The page is core's `wp_die()` markup: no stylesheet, no script, no image, no external request. The heading is the stored title (plain text) or, when it is empty, "Down for maintenance" in maintenance mode and "Coming soon" in coming-soon mode. The message is the stored kept HTML plus one sentence giving the retry window; with no stored message it is "We are making a few changes and will be back shortly."
- Settings: `maintenance_mode` (`maintenance` or `coming_soon`), `maintenance_title` (text, 120 characters), `maintenance_message` (textarea, `wp_kses_post`, 5,000 characters) and `maintenance_roles` (role checkboxes that default to Editor). The Administrator box is drawn ticked and disabled, and `may_bypass()` also answers yes for anyone holding `manage_options`, so the administrator role cannot be removed from the bypass list.
- A logged-out request to `wp-login.php` is a sign-in page, not a visitor, so it is left alone; so are `wp-admin/*`, REST (`wp_doing_ajax()` is true for the REST server, and no user is known at `template_redirect`), WP-Cron, XML-RPC, admin-ajax, embeds, `robots.txt` and 404 responses, which keep their own status.
- `define( 'WPCK_DISABLE_MAINTENANCE', true );` in wp-config.php switches the page off without touching the stored settings, and works even if an administrator has deleted themselves from every bypass role.
- Filters `wpck_maintenance_title` and `wpck_maintenance_message` are available for a theme that wants different words.
- `WPCK_Settings` gained one field sanitizer, `sanitize => 'kses'` on a textarea. It loads `wp-includes/kses.php` when `wp_kses_post()` is not yet defined and leaves the text as typed when WordPress has no such file, so a harness with a stub `ABSPATH` does not fatal.
- Unit harness `tests/maintenance-tests.php` adds 48 checks: registry and schema, the two mode values, the role whitelist, kept HTML in the message, the scope matrix (front end, admin, login, REST, cron, XML-RPC, admin-ajax, embed, robots, 404), the bypass rules, the constant, the status filter, the heading and message defaults, the retry window, the whole `wp_die()` call captured through a stub handler, and the close-down path that restores the stored row byte for byte.
- Whole harness suite: 14 files, 652 checks, 0 failed; PHPCS clean in 49 PHP files; `php -l` clean in 49 plugin files. The schema now has 66 keys and 34 modules.

## 2.8.0 (2026-12-08)

A medium gap is closed: an item can change its post type without being copied and re-uploaded. The version moves to 2.8.0 because a module and its enable key are added; the stored option stays the 46-key baseline, and no table or column is created.

### Change post type

- A **Change type** row action appears on the list of posts, pages and every public post type with a list screen, for a user who can edit that item and create posts in at least one other type. It links a confirmation screen with a nonce bound to that item; the screen names the item, lists the target types and, next to each, the terms that would be removed because the new type does not have that taxonomy.
- The change is a single `wp_update_post( array( 'ID' => …, 'post_type' => … ) )`: the item keeps its ID, content, fields, author, comments and permalink setup, and appears under the new type on the next screen. Nothing is copied and nothing is deleted.
- The bulk dropdown gets one action per target type ("Change type to Pages"), and it runs inside core's own bulk screen, so core's bulk nonce applies; every selected item is still checked one by one, and the ones that cannot change are counted as skipped.
- **Defect found in the plan and corrected in the code:** the plan assumed core prunes the terms of a taxonomy the new type does not have. It does not. A probe showed a moved page keeping its category and tag relationship rows. The module now removes exactly those relationships with `wp_remove_object_terms()` after the move and reports how many terms were removed; the confirm screen shows them before anything is written.
- A parent only means something on a hierarchical type, so a page moved to a post has its `post_parent` reset to 0 in the same update; a post moved to a page keeps its 0.
- The handler refuses a missing item, an item of a type with no list screen (an attachment, a revision, a menu item), a user without `edit_post`, and a target the user cannot create. The same checks run again at commit.

### Verification

- New harness `tests/change-post-type-tests.php`: 51 checks. It covers the registration and the 61-key schema, the typed lists, the subscriber path (no action, no target, no move), the row link and its nonce, the prune preview naming both taxonomies and their terms, the real post → page move (ID, content, status, meta kept; both terms pruned; no relationship row left), the refusals, the page → post parent reset, the bulk handler with a missing ID counted as skipped, the notice's counts and its plural, and the cleanup.
- Whole harness suite: 13 files, 617 checks, 0 failed; PHPCS clean in 48 PHP files; `php -l` clean in 48 plugin files and 14 test files.
- Live drive: the confirmation screen and the commit were driven one step per process against the development site. Evidence in `docs/TESTING.md` section 56.
## 2.7.0 (2026-12-08)

One small/medium gap is closed: a category or tag can be duplicated from its list screen. The version moves to 2.7.0 because a module and its enable key are added; the stored option stays the 46-key baseline until a real save, and no database column exists.

### Duplicate categories and tags

- A **Duplicate** row action appears on the list screen of every public, hierarchical taxonomy (categories, and a custom taxonomy that opts in); it links the confirmation page of that one term, with a nonce for that exact term.
- The confirmation page is a dry run: it names the source, the name of the copy and how many items would also be filed under it. Nothing changes until the confirm button is pressed, and the button carries the nonce.
- The copy is made with `wp_insert_term()`, so the slug is made unique by core rather than by hand; the name gets ` (Copy)` appended. The parent, the description and the term meta this plugin writes (`term_color`, `term_icon`, `term_image`, `term_image_alt`) are copied.
- The items filed under the source are filed under the copy **as well**, in batches of 50 through `wp_set_object_terms( ..., true )`; the source keeps all of its items. Duplicating is not moving.
- **Assigning them elsewhere and deleting the old ones is core's own bulk edit.** *Merge into…* from 2.6.0 moves them. This module adds nothing else to the flow, exactly as the gap asked.
- Refusals are explicit and are checked again at commit: a missing term, a term of another taxonomy or one without `edit_terms`, and the site's default category.
- The module is off by default, registers no front-end asset, and refuses every action without the capability and a valid nonce.

### Shared code instead of a copy

- The raw term read, the taxonomy scope, the protection list (`uncategorized`) and the nonce helper now live in one class, `WPCK_Term_Tools`, required once by the modules that name it through the registry's `shared` field. The merge module was rebuilt on it, so the two modules cannot drift apart.

### Verification

- New harness `tests/term-duplicate-tests.php`: 39 checks, all pass. The merge harness and the earlier ones were updated for the wider schema and still pass.
- The handler was also driven on the development site end to end: a request without a nonce died on "link expired", a GET only printed the form, and the POST created the copy with the same description, colour, parent and item, leaving the source in place. Only the rows that drive created were deleted afterwards.
- The schema now has 60 keys, 32 modules and 47 PHP files; PHPCS `WordPress` reports nothing in all 47.
## 2.6.0 (2026-12-07)

One medium gap is closed: two categories can now be merged, and every item filed under the source category ends up under the target. The version moves to 2.6.0 because a module and its enable key are added; the stored option stays the 46-key baseline until a real save, and no database column exists.

### Merge categories and move their posts

- A **Merge into…** row action appears on the Categories list for a reviewer who holds `manage_categories`; it links the first category the source may legally move into.
- The preview is a dry run: it names both terms, counts the posts that would move, and lists the first ten. Nothing changes until the confirm button is pressed, and the button carries a nonce for that exact pair.
- The move runs in batches of 50 through `wp_set_post_terms()`, so every moved post keeps its terms and its cache is updated by core rather than by hand.
- Refusals are explicit and are checked again at commit: a term cannot merge into itself, into a term of another taxonomy, into the site's default category or into `uncategorized`, and a term that still has children must be emptied first.
- The source term is deleted only when every post moved; if any post fails the tool says so and leaves the source in place. A term that is the last of its taxonomy is refused, because deleting it would erase the taxonomy and its posts.
- The module is off by default, registers no front-end asset, and refuses every action without the capability and a valid nonce.

### Verification

- New harness `tests/term-merge-tests.php`: 38 checks, all pass; the schema now has 59 keys, 31 modules and 45 PHP files, and PHPCS `WordPress` is clean in all 45.
- The development site was reduced by an over-broad harness cleanup during this work and repaired afterwards; the defect and its repair are written up in `docs/TESTING.md` (section 52).
## 2.5.0 (2026-12-07)

One small/medium gap is closed: the plain Description box on term edit screens can now hold rich text. The version moves to 2.5.0 because a module and its enable key are added; the stored option stays the 46-key baseline until a real save, and no new database column exists.

### Rich-text term description

The new opt-in `term_editor` module is the 30th module. It replaces the plain `description` textarea on the edit screen of every public taxonomy with the standard `wp_editor()`.

- **Same storage.** The editor's textarea is named `description`, so core saves it into the term description column exactly as before; no term meta and no extra table. Themes that already print `term_description()` keep working.
- **No double paragraphs.** `wpautop` is turned off for this editor. The stored value is handed to the editor exactly as it is stored, so what a writer sees is what the database holds.
- **Core's row is hidden, never buffered.** Core prints its Description row before the only hook on that page. The module hides it with one inline style and `assets/js/term-editor.js` removes the row once the document is ready. Nothing buffers the page: an earlier build that filtered the whole admin page in a buffer was dropped, because a fatal error during the request would have flushed the buffer early and skipped the filter.
- **The term is read in the raw context.** Core's edit screen fetches the term with the `edit` context, which escapes the description for display; passing that to `wp_editor()` escaped it a second time, so a term with bold text or a link reopened as visible tags and the next save stored the escaped text. The module reads `get_term( $id, '', OBJECT, 'raw' )` instead. This was found by the browser pass and is checked by the harness.
- **Editor assets** are switched on in `admin_enqueue_scripts`, so the media button, the Visual/Code tabs and the toolbar all work without a second editor instance.
- **A user without the visual editor** (`user_can_richedit()` false) or without the taxonomy's `manage_terms` capability gets core's plain box, and the script is not enqueued.
- **Scope** is filterable with `wpck_term_editor_taxonomies`, and the editor settings with `wpck_term_editor_settings`. The module is admin-only and prints nothing on the front end.

**Limits.** Core applies `wp_filter_kses` to a term description (measured on 7.1.5): inline tags such as `strong`, `em` and `a href` survive, while `p`, `ul`, `li` and `blockquote` are stripped and a raw `<script>` is removed. The editor hint says so, but the toolbar still offers list buttons. The **add** term form keeps core's plain textarea on purpose: its markup is printed before any hook this module can reach. There is no option to widen the kses filter, because that is a core policy change.


One medium gap is closed: categories, tags and public custom taxonomies can now carry an image, a hex colour and a Dashicon, edited on the normal add and edit forms. The version moves to 2.4.0 because a module and its enable key are added; the stored option stays the 46-key baseline until a real save.

### Term image, colour and icon

The new opt-in `term_fields` module is the 29th module. It adds three fields to the add and edit forms of every public taxonomy, stores them as term meta, and leaves the front end alone.

- **Image** uses the core media library (`wp.media`) with a thumbnail preview and a Remove button. The stored value is an attachment ID; a missing ID or a post that is not an attachment is refused.
- **Colour** offers a native colour input and a hex text box kept in sync, saved through `sanitize_hex_color()`. Invalid or empty input deletes the meta.
- **Icon** is a fixed allowlist of 25 Dashicons with a live preview. Raw HTML is never stored; an unknown slug deletes the meta.
- Saves run on `created_{taxonomy}` and `edited_{taxonomy}`, require the `wpck_save_term` nonce and the taxonomy's `manage_terms` capability, and only touch keys present in the request. Quick Edit and any form without the nonce leave the meta alone.
- The form scope is filterable with `wpck_term_fields_taxonomies`; the module is admin-only and prints no front-end markup. Turning it off removes the fields but keeps the term meta.

`tests/term-fields-tests.php` adds 17 checks: default off, schema switch, allowlist, add/edit markup, stored-value rendering, positive image/colour/icon saves, invalid-value deletion, missing-nonce no-op, subscriber refusal and an unchanged option row. The settings harness is now 160 checks and the hook guard 111; the schema has 57 keys. The browser pass is `docs/TESTING.md` section 48: the media modal opened with its localised title, the colour picker synced, the three values saved and survived a reload, and the fields disappeared when the module was turned off.

**Limits.** The browser media modal was opened but no image was selected from the library (the site has no attachments); the attachment ID path was exercised by setting the hidden input and by the harness. The add-form save was not submitted in the browser, only rendered and checked in the harness. Rich-text term descriptions (N-02) are not part of this release.
## 2.3.0 (2026-12-07)

Three admin-experience gaps are closed: the missing list columns, an optional publish guard for required ACF fields, and admin-menu renaming and ordering. The version moves to 2.3.0 because the schema gains three keys; the stored option stays the 46-key baseline until a real save.

### List columns: featured image and page template

The native Posts and Pages lists already had ID, Words, Modified and a sortable Order column. Two columns were missing from the owner's list, and both are now added by the existing module, so there is no new setting:

- **Featured image** on every enabled list. A 48px thumbnail via `get_the_post_thumbnail()` with an empty alt beside the linked title; `—` when the row has no thumbnail.
- **Template** on post types that support `page-attributes` (pages by default). It names the theme's registered template, says `Default` when none is set, and falls back to the raw slug when a saved template is no longer registered. Every value is escaped at output.

`tests/list-columns-tests.php` adds 22 checks, including a temporary 1px attachment to prove the positive thumbnail render and a `<script>` template value to prove the escaping. The browser pass on the real Pages and Posts screens is `docs/TESTING.md` section 44. The list is unchanged in every other way: Order is still the only sortable column, the settings row still has 46 keys at md5 `06b8809377db30e856ddc972bc460b30`, and nothing runs on the front end.

### Optional publish guard for required ACF fields

Post Manager's checklist already showed required ACF fields, but it only advised. One opt-in bool, `enforce_required_fields` (default 0), now keeps a newly published post as a draft while a required field is empty, and queues a notice naming the missing fields.

- Only an explicit publish transition is checked (`draft`, `auto-draft`, `pending` or `new` to `publish`); a save of an already published item and a scheduled item going live are left alone. Autosaves, revisions and autosaves are skipped.
- The guard runs on `save_post` at priority 100, after ACF has saved its values, and reads the required fields directly rather than through the panel's cache. It only calls `wp_update_post()` to change the status; content and ACF values are untouched. A failed revert leaves the item published rather than losing it.
- The check runs on REST saves as well, so the block editor's own publish request is covered; the panel itself stays advisory and does not disable Gutenberg's button. The type list is filterable with `wpck_enforce_required_fields_types`.
- The notice is per user and expires after five minutes; the action `wpck_publish_blocked_by_required_fields` receives the post ID and the missing labels.
- Testing found a real defect in the shared ACF reader: `all_acf_fields()` skipped every field group registered in PHP, because such a group has ID 0. It now passes the whole group to `acf_get_fields()`, so local groups are read for columns, filters and the checklist too.

`tests/publish-guard-tests.php` adds 20 checks; the settings harness is 152 and the hook guard 106. Browser evidence, including a real REST publish with the field empty and with it filled, is `docs/TESTING.md` section 45. The settings row stayed the 46-key baseline at md5 `06b8809377db30e856ddc972bc460b30`, and no post, revision or ID was left behind.

### Admin menu: rename and top-level order

The Admin menu module already hid chosen items for chosen roles. Two textarea fields now add the other two display changes the owner asked for: `admin_menu_renames` (`slug|New label` per line) and `admin_menu_order` (one top-level slug per line).

- The changes apply only to the roles already selected for hiding, at `admin_menu` priority 999, and only to the live `$menu` for that request. Nothing is written to the menu, so turning the module off or clearing a field restores exactly what core built.
- A rename keeps the update/count bubble core appended to a label. Unknown slugs are ignored; only top-level items are renamed or moved. Hiding remains the only removal path and capabilities are untouched.
- Listed items move to the front in the stored order; unlisted items keep their relative order. The maps are extendable with `wpck_admin_menu_renames` and `wpck_admin_menu_order`.
- Save-time sanitising accepts only `slug|label` lines and plain slugs, strips tags, caps a label at 80 characters and the list at 60 lines, drops malformed lines and keeps the last duplicate label. No new field type was needed.

`tests/admin-menu-tests.php` adds 14 checks and the settings harness is 157. Browser proof used a one-request `option_wpck_settings` filter, so no settings row changed: `Tools` became `Site tools` and `Settings` became `Config`, both moved to the top, the other items kept their order, and after deleting the fixture the menu was core order again. Evidence: `docs/TESTING.md` section 46.

### 2.3.0 packaged

The version moved from 2.2.0 to 2.3.0 in the plugin header, `WPCK_VERSION`, `Stable tag` and every doc that names the current version. A WordPress.org-style ZIP was built from the tree with one `wp-corekit/` root; every extracted file hashes the same as its source, and WordPress's `get_plugin_data()` reads it as WP CoreKit 2.3.0. The package checks are `docs/TESTING.md` section 47.

## 2.2.0 (2026-12-06)

This release added the activity log and made the four lockout limits settings. The SMTP mailer and email log were declined by the owner, so no code exists for them. The settings-row upgrade path was tested for the first time, and the last unperformed browser gesture, a pointer drag on Sort Order, was performed. The sections below are in the order they were recorded.

### Upgrade path tested

No test had ever asked what happens to a site that already carries the settings row this plugin wrote. The site's row has 46 keys because 2.1.0 wrote it; the current schema has 53 (the activity log's three and the login card's four). `tests/upgrade-tests.php` now proves the old row survives:

- Reading it returns 53 keys with the seven new ones on their schema defaults, every old value strictly unchanged, and nothing written.
- A real settings save rewrites it as 53 keys, all 46 old values unchanged, and saving again changes nothing.
- An export file that predates the new keys imports with the old values intact and the new keys defaulted, not zeroed.
- Upgrading creates no table; the activity log still creates its own only when the module is first booted.

Seventeen checks, all passing, with the 46-key baseline restored byte for byte at the end. This is the settings-row path only: the activation hook, the snippet migration and upgrades from versions before 2.1.0 are outside it.

### Lockout limits as settings

Roadmap item 11 is Done. The last open point was that the lockout's numbers could only be changed in code. They are now four schema keys on the Login protection card, with the values that were hard-coded as defaults:

- `login_lockout_attempts` (1-20, default 5) and `login_lockout_window` (1-240 minutes, default 15) for one address and one account.
- `login_ip_lockout_attempts` (5-100, default 20) and `login_ip_lockout_window` (1-60 minutes, default 5) for one address across accounts.

The module reads them once at boot and clamps them to the schema range itself, so a zero written by an older version or a direct database edit cannot disable the lockout. The four existing filters (`wpck_max_login_attempts`, `wpck_lockout_window`, `wpck_max_ip_login_attempts`, `wpck_ip_lockout_window`) still run last and win.

Testing found one thing worth naming: the settings screen's number inputs carry the schema's `min`/`max`, so a browser refuses an out-of-range value before it is posted. The server-side clamp was therefore proven by submitting again with the form's validation disabled - 99 became 20 and 999 became 240, both in the database and on the redrawn screen. The schema is now 53 keys; the stored option keeps its 46 until the next save, like the activity log's keys. `tests/login-lockout-tests.php` adds 16 checks and the settings harness is 151.

### Item 14 declined, and the last unmeasured drag

The owner declined the SMTP mailer and email log. Roadmap item 14 is now **Not planned**: no settings key, table column or `wp-config` constant was added, and decision D1's email half is unused. The activity log keeps the table to itself.

Roadmap item 2 had one gesture left unmeasured: section 34 drove Tools > Sort Order with its up/down buttons and the AJAX saves, and said the pointer drag itself had not been performed. The collaborative browser's drag primitive dispatches a trusted mouse sequence, so the gesture was run: the handle of post 1008 was dragged from position 6 to 8, the screen said `21 items saved.`, `wp_posts.menu_order` read 1..21 in list order, the order survived a reload, and a second drag restored it. Item 2 is Done and section 40 records the run.

One attempt is recorded as a failure rather than a pass. The Pages editor panel could not be read: with Page Manager on, the plugin's script loaded and `wpck-editor-panel` was registered, but the block editor never mounted in the headless browser (`.block-editor` measured 0px, the `requires JavaScript` notice stayed). The same failure occurred with this plugin's manager modules off, so it is the browser, not this plugin; NL9 and NL10 stay NOT TESTED.

### Activity log

Roadmap item 13 was blocked on where logs should live. Decision D1 is recorded in `ROADMAP.md`: one table the plugin owns, created on demand by the module that writes to it, capped by rows and by age, and trimmed on write instead of by cron.

New module `audit_log` (off by default, two settings: keep for 1 to 365 days, default 30; at most 50 to 5000 rows, default 1000). It records settings saves (the names of changed keys, never values), sign-ins, failed sign-ins, trashed and deleted content, plugin activation and deactivation, user creation and deletion, and the log being cleared. Tools > Activity log lists the last 200 with an action filter and a nonce-protected Clear button, both behind `manage_options`.

Because the table stores IP addresses, the module also registers a WordPress personal-data exporter, an eraser that removes one login's rows, and suggested privacy-policy text.

Two defects were found by testing and fixed: `wp_login` fires before the current user exists, so a successful sign-in was stored with no user; and the first save after the upgrade reported the two new schema defaults as user changes. Settings saves now name only keys whose values changed, and skip a newly added key written at its own default.

Limits: failed sign-ins carry no user name, so an erasure by email cannot find them (the policy text says so). `TRUNCATE` needs the `DROP` privilege; if it fails, the notice still appears. Pruning happens only on write. Multisite uses one table per site and was not tested on a network. Evidence: `docs/TESTING.md` section 39.

### 2.2.0 packaged

The version moved from 2.1.0 to 2.2.0 in the plugin header, `WPCK_VERSION`, `Stable tag` and every doc that names the current version. A WordPress.org-style ZIP was built from the tree: one `wp-corekit/` root, 61 files (42 PHP, 5 JS, 4 CSS, 9 Markdown, 1 `readme.txt`), no repository folders. Every extracted file hashes the same as its source; an archive hash is not quoted because the docs are inside the archive, so writing the hash of a build into the files it contains would make the next build different. WordPress's `get_plugin_data()` reads the packaged header as WP CoreKit 2.2.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`.

The live site was mirrored to the bumped files and re-ran every gate: 151/151 settings, 103/103 hook guard, 22/22 activity log, 16/16 lockout, 17/17 upgrade, lint 42/42, PHPCS 0. The settings row is still the 46-key baseline. The archive was not activated on a second site and WordPress.org's own submission checks were not run.

### The shipped readme audited against the code (2026-12-06)

The readme is what a reader sees first, so its claims were checked instead of trusted. Two were wrong: the FAQ said deleting the plugin removes only `wpck_settings` (it also removes `wpck_snippets`, the migration flag, the `wpck_order` term meta and the lockout transients, on every site of a multisite), and the changelog said "PHPCS ... in 40 files" and "the full module matrix has not been rerun" after both had moved on (41 files, 142 + 89 checks, every matrix row now closed).

A `== Privacy ==` section was added and then verified: no `wp_remote_`, `curl_init`, `fsockopen` or remote asset URL exists in 41 files, settings are three option rows and lockouts are transients.

Limits: `Requires at least: 6.2` rests on the newest API used (`WP_HTML_Tag_Processor`) and a scan for post-6.2 APIs, not on a 6.2 install. The contributor name is still the template placeholder and needs the owner's WordPress.org account. Evidence: `docs/TESTING.md` section 38.

### The dashboard stops showing comment leftovers (2026-12-06)

With Disable comments on, two places still showed comment data: the Activity widget's Recent Comments block and "41 Comments / 6 Comments in moderation" in At a Glance, both linking to screens the module blocks. They are now hidden, while the post half of Activity and the post and page counts in At a Glance stay.

The route is recorded as decision D4 in `ROADMAP.md`: an inline style on a registered empty handle, enqueued only on the dashboard and only while the module is on. Nothing is deleted and no comment query is filtered, so a plugin that reads comments is untouched.

Limits: the comment rows are hidden rather than removed, so the At a Glance counts are still queried, and the selectors depend on core markup that has been stable since WordPress 3.8. Evidence: `docs/TESTING.md` section 37.

### The edit lock and autosave measured with two sessions (2026-12-06)

M8 had been carried from 2026-12-04 because every run had one browser. A second session is possible with an incognito profile, so a temporary Editor account signed in while the administrator stayed signed in, and both opened post 1014. The administrator's heartbeat took the lock (`_edit_lock` = user 1); the Editor's screen reported "Someone else has taken over this post - admin now has editing control", naming the user. An autosave through core's REST endpoint stored a revision (`1014-autosave-v1`) and left the published post's title, status and modified date alone. Evidence: `docs/TESTING.md` section 36.

Limits written down rather than glossed: the lock came from calling core's heartbeat endpoint, not from waiting for the editor's own timer, and the autosave came from the endpoint a real save uses rather than from typing. The plugin's Heartbeat module stayed off, so this says the plugin leaves core's lock alone - not that the module itself was exercised.

The temporary account, the autosave rows and the probe `_edit_lock` are gone; the site is back to 4 users, 62 post rows, 21 revisions, max ID 2353, and only the baseline lock rows.

### The import form used for real (2026-12-06)

I20 asked for one thing: the form submitted over HTTP end to end. It now has been. A file with a single changed value was uploaded to the settings screen through the real form, the preview named exactly that one setting ("1 of the 45 settings ... change"), Apply wrote it and matched the stored option, and Undo restored the exact previous hash. Nothing was left behind - no import option, no transient. Evidence: `docs/TESTING.md` section 35.

Limits recorded there: the file was attached with `DataTransfer` rather than a native picker, and the buttons were submitted with `requestSubmit()` because the automation could not click them; the upload, nonce, redirect and undo backup were the real thing. A first preview built from a stale snapshot was cancelled with the screen's own Cancel button, which is what the two-change diff exposed.

### The Sort Order screen dragged for real (2026-12-06)

O9 was the last in-product row on the ordering module. With the module enabled for posts and pages, a drag on **Tools -> Sort Order** moved one post above another, the screen reported "21 items saved.", `menu_order` became 1 and 2, and the order was still there after a reload. A Quick Edit save on the same post left the position alone and created no revision. Evidence: `docs/TESTING.md` section 34.

Everything was restored: both `menu_order` values, the `post_modified` that the Quick Edit bumped, the settings hash (`06b8809377db30e856ddc972bc460b30`), and the 58 rows in the 2026-12-05 export match again. Two limits are recorded rather than smoothed over: the drag was the same event sequence a browser fires but not a physical pointer sweep, and the Quick Edit clicks were dispatched from the page after the automation could not click the off-screen row action.

### The ACF columns, filter bar and checklist clicked for the first time (2026-12-06)

A7, F8 and E11 were the last rows blocked on "no one has actually clicked this". They ran in a signed-in browser against a temporary ACF field group on posts, documented as `docs/TESTING.md` section 33.

- Columns: all seven fields register, four are painted, three sit behind Screen Options, and a real click on the "Extra one" checkbox went through core's `hidden-columns` AJAX and stayed hidden after a reload.
- Filter bar: choosing Beta and pressing Filter returned one row ("1 item"), choosing Gamma returned "No posts found." with "0 items", and the control kept the chosen value in the URL.
- Checklist: the panel showed "5 of 8 checks complete" in the real block editor with the two ACF rows Complete, and the classic fallback rendered the same snapshot.

**Defect found and fixed (P2-11).** Clearing a required ACF select left its checklist row at "✓Complete": `acfValue()` treated `null` as "field not on screen" and fell back to the PHP state, while ACF also answers `null` for an emptied select. The lookup now decides presence from `field.$el`/`field.$input`, so a cleared field reads Incomplete and a genuinely absent field still keeps the server state. Re-run in the same editor: 5 of 8 → 4 of 8 with "–Incomplete Grade" → 5 of 8 after restoring the value. `node --check` passes and the asset version moved with the file time.

Limit stated where it belongs: the classic meta box is server-rendered at load and does not follow typing, because the script is only enqueued on `enqueue_block_editor_assets`. That is the existing design and is now written down rather than implied.

Fixtures removed and asserted: the field group and its fields deleted, all probe meta gone, Screen Options preference cleared, settings back to `06b8809377db30e856ddc972bc460b30`, 21 published posts, 0 drafts, max ID 2353.

### The five milestone-1.1 modules finally measured (2026-12-06)

Rows X1 to X3, H1 to H2, F1 to F3, E1 to E4, D9 to D10 and R1 to R2 were carried as NOT TESTED since 2026-12-04, and the two `R` rows had never been attempted. They were run against the current build in one pass: 16 harness checks and 5 browser rows, all PASS, documented as `docs/TESTING.md` section 32.

Added or changed:

- XML-RPC: `POST /xmlrpc.php` answers 403 with the module's own body while the endpoint answers 405 without it, and a new post is stored with pings closed while an existing post keeps its own setting. No `X-Pingback` header reaches a response.
- Head cleanup: the cleaned head carries none of `generator`, `wlwmanifest`, `EditURI` or `shortlink`, and the feed carries no `<generator>`. On WordPress 7.1.5 only two of those four exist to remove (generator and EditURI), which is now written down instead of implied.
- File editor: no Theme Editor or Plugin Editor links remain, `theme-editor.php` is refused for the administrator, and deactivating and reactivating WP CoreKit through the Plugins screen still works.
- External links: `target="_blank"` plus `rel="noopener noreferrer"` on other hosts, nothing added to own-host, relative, `mailto:` or `#` links, and an existing `nofollow` merged once. The module registers no `the_content` filter in wp-admin.
- Classic editor: the Duplicate link in the Publish box opened `post.php?action=edit&post=2460` with the title `wpck-mb-classic (Copy)`; no such link appears on a new post.
- R1: with all 27 modules off the front page is byte-identical (87,221 bytes) to the page served with the plugin deactivated, and the plugin was reactivated with the settings hash intact.
- R2: with `WP_DEBUG` and `WP_DEBUG_LOG` enabled for the run, four front-end and three admin requests with every module on produced no log file at all. `wp-config.php` was restored by SHA-256 comparison and the log removed. R3 (multisite) is N/A on a single-site install.

Found on the way, and disclosed:

- `WP_HTML_Tag_Processor` places new attributes at the front of a tag, so the output reads `<a rel=... target=... href=...>`. Two early harness drafts matched on attribute order and reported a false failure; they were rewritten to parse attributes. No plugin code changed.
- The README content total said 36 items and named three auto-draft posts. The database also holds three auto-draft pages (2351 to 2353), so the figure is 39 items and 62 `wp_posts` rows. The matrix report's own `3 auto-draft` was correct for the post type it queried.
- One fixture drift during the run: a diagnostic script wrote `enable_external_links` back into the option snapshot and moved the hash to `4e601b7d…`. It was detected by the hash assertion and repaired to `06b8809377db30e856ddc972bc460b30` before further steps.

Remaining: F8, E11 (need a non-administrator who can edit posts), A7, O9, I20 (need a second session) and S1-14 (documentation URL) stay BLOCKED; the pointer drag gesture and the import preview-to-apply path stay NOT TESTED.

### The module matrix rerun against the current build (2026-12-06)

- **The M1 to M23 table was re-executed, not re-read.** Section 4 of `docs/TESTING.md` was last run on 2026-12-04, before the custom Post Manager and Page Manager screens were retired. All 23 rows were rerun today: 22 harness checks plus 12 browser rows, 34 of 34 PASS.
- **Four rows were restated before the rerun**, because they described screens that no longer exist: M15, M16, M22 and M23 now measure the native Posts and Pages lists through core's own views, category filter, bulk actions and 375px layout. M21's nonce half is core's `check_admin_referer()` on `bulk-posts`, since the plugin registers no bulk handler of its own.
- **The 2026-12-04 fatal is re-executed, not assumed fixed.** MT14 runs the same bulk-duplicate path that returned HTTP 500 then and now reports `wpck_duplicated=1`.
- **Two harness bugs were mine, and are named rather than smoothed over:** a comment-form check that matched class names inside an inlined block-editor stylesheet, and a duplicate check that assumed the duplicator returns a `WP_Post` when it returns an ID.
- **One test incident, disclosed:** a heartbeat toggle restored only the module flag and left `heartbeat_interval` at 45, so the live option diverged from the baseline hash. It was repaired by rewriting that single key and re-asserting the hash before any further measurement.
- **One display residue recorded, deliberately not patched:** with Disable comments on, the Dashboard Activity widget still lists recent comments. Hiding it means either replacing a core widget that also carries post activity or emptying comment queries in wp-admin, and neither is worth it; the behaviour is now documented in `GAP-SHORTLIST.md` as P2-10 instead of being left unstated.
- **Carried forward:** M8 (autosave and lock, needs a second session) and the Editor half of M11, both from 2026-12-04 on unchanged code.
- **Verified:** `docs/TESTING.md` section 31; baseline restored and asserted (`wpck_settings` md5 `06b8809377db30e856ddc972bc460b30`, 21 published posts, 0 drafts, 3 auto-drafts, 21 revisions, 47 comments, max ID 2353).
### Documentation checked against the code instead of the other way round (2026-12-06)

- **Fourteen stale claims corrected, one claim made true.** `README.md`, `ARCHITECTURE.md`, `ROADMAP.md` and `CHANGELOG.md` were each read against the code and the live site. The wrong ones included "the two custom manager screens still exist", `uninstall.php` "term meta/transients remain", snippet bodies living in the autoloaded option (in the same file that documents `wpck_snippets`), 40 PHP files, 49 files in total, max ID 2035, and item 21 "complex types remain open (P1-8)".
- **The PHPCS claim was made true rather than reworded.** A whole-plugin run found 0 errors and 109 auto-fixable alignment warnings in `includes/class-wpck-admin.php`; PHPCBF cleared them, and both WPCS and PHPCompatibilityWP then report nothing (exit 0) on 41 files. `php -l`, 142 settings checks, 17 structure checks, a page reload with 27 rows and the baseline hash were re-checked after the rewrite.
- **Check IDs are section-scoped from here on.** Older `TESTING.md` sections reuse prefixes (A, D, E, F, H, L, O, P, R, U), so "D7" has named two different checks; a legend now says so and lists the reuses. Every check added since 2026-12-06 uses a unique prefix: `ORD`, `ACT`, `BD`, `QE`, `UN`. The five harnesses were renamed and re-run (58 checks, 58 passed).
- **The P1-7 list claims were re-measured**, not carried forward from 2026-12-05: search, select-all, Screen Options, Quick Edit, status views and row actions on Posts; hierarchy and Quick Edit on Pages; both legacy URLs still redirect, and no second list implementation exists.
- **The changelog now says it is historical**, and the limits that later work lifted name the section that lifted them.
- **Verified:** `docs/TESTING.md` section 30 (DOC1 to DOC12, NLR1 to NLR7 and the five renamed harnesses); PHPCS and PHPCompatibilityWP clean on 41 files; 142 of 142 settings checks; 17 of 17 structure checks; source and live plugin identical across 60 files; the baseline hash unchanged.

### The gaps in the test matrix, closed where they could be (2026-12-06)

- **Fresh activation is now a tested path.** 10 checks: defaults written once and never overwritten, an autoloaded row, no cron event, no custom table, and a byte-for-byte restore afterwards.
- **Bulk duplicate is tested for partial failure and denial.** 10 checks, including a batch of one valid and three impossible items and a subscriber who gets nothing.
- **Quick Edit is tested without JavaScript**, which means testing the server half that JavaScript would have driven: the `DOING_AJAX` gate, the nonce, capability, the range clamp, and the unarmed-field guard that keeps an ordinary Quick Edit from resetting the order. 12 checks.
- **Uninstall asserts more residue:** no `wpck_` option, user meta or post meta survives. 13 checks.
- **The export screen was driven in a browser** and produced the documented envelope. **An ACF column was checked on a live list screen** with a real field group, then removed.
- **Still open:** the ACF filter end-to-end run and the editor-checklist run need a non-administrator who can edit posts; the import screen stays request-level only.

### The saved order no longer overrides a template (2026-12-06)

- **The front-end order now applies only where nothing else asked for one.** A main query that orders by anything other than WordPress's own default keeps its clause, and so does a curated list (`post__in`, `post_name__in`, `p`, `page_id`, `name`). Before this, enabling ordering for a post type rewrote `orderby` on its archive unconditionally.
- **New filters:** `wpck_drag_order_front_query` (veto one query), `wpck_drag_order_front_orderby` and `wpck_drag_order_front_order` (replace the clause and direction), `wpck_drag_order_term_clauses` (restore the theme's term order).
- **The Sort Order screen says what the order applies to** and names the filter to opt out.
- **Verified:** 13 checks in `docs/TESTING.md` section 28. Known limit: an explicit `orderby => date` is indistinguishable from the default, so that one case still takes the saved order; the filter is the documented way out.
### The settings screen, measured and tightened (2026-12-06)

- **Fewer blocks, shorter page.** A module that is off and has settings now keeps its Affects and Recovery facts behind its Details disclosure instead of above it. Modules with no settings keep them in view, because there they are the only content. At 375px the page fell from 9,406px to 8,701px and the median row from 291px to 272px.
- **Facts read properly on a phone.** Below 782px the 76px label column is gone; the label sits above its sentence, which used to wrap into three or four lines per fact.
- **Discard is disabled while the form matches what was saved**, and disables again after a discard or a save.
- **The screen is now measured, not just described:** rendered from its own HTML with the shipped CSS and JavaScript in a headless browser at 375px and 1280px - no horizontal overflow, 5.53:1 body text, no broken anchors, and the `beforeunload` guard proven by dispatching the event.
- **Verified:** 15 browser checks plus 17 structure checks. Details: `docs/TESTING.md` section 26.
- **Later lifted (2026-12-06):** the keyboard-only traversal and the in-product pass inside `wp-admin` needed an administrator login, which was not available on that date. Both were run once one was, and the run found five defects that are now fixed: `docs/TESTING.md` section 27.
### Import guards on the uploaded file (2026-12-06)

- **The read is bounded by the limit.** `file_get_contents()` is asked for one byte more than 1 MB, so a file that grew after the size check is still refused and memory cannot exceed the cap.
- **A binary renamed to `.json` is refused before parsing.** `wp_check_filetype_and_ext()` decides when it recognises the upload (this also covers a UTF-8 byte order mark); otherwise the first meaningful byte must be `{` or `[`. PNG, ZIP, executable and PHP payloads are rejected; JSON that a server labels `text/plain` or `application/octet-stream` still imports.
- **An empty file has its own message** instead of failing later in the parser.
- **The 1 MB boundary is inclusive** and was measured at exactly 1,048,576 bytes.
- **Verified:** 14 checks, including a real export round-trip byte for byte and the four binary refusals. Details: `docs/TESTING.md` section 25.
- **Limits:** exercised through the read and JSON-guard methods, not through a full upload request, because `is_uploaded_file()` is false for fixtures.
### The Admin Menu role picker stops offering a role it ignores (2026-12-06)

- **Administrator is shown as excluded, not silently skipped.** The chip is disabled and a hint says why and names the `wpck_restrict_admin_menu_for_admins` filter.
- **Saving no longer drops an old Administrator choice.** A disabled checkbox is not submitted, so the stored value is carried through a hidden field.
- **The filter now works whenever it is registered.** The administrator exclusion is decided when the menu is built instead of when the module boots; before, a late filter registration left the hook unregistered and the filter looked broken.
- **Schema-driven, not special-cased.** The picker reads `locked_roles` and `locked_roles_filter` from the field, so another field can opt in without touching the renderer.
- **Verified:** 11 checks, including the one that failed first (R9) and the hook-registration row that proves the timing fix. Details: `docs/TESTING.md` section 24.
### The dashboard module no longer claims a menu cleanup it never did (2026-12-06)

- **Dead code removed.** `remove_menus()` built `index.php?page=dashboard_quick_press` and two similar URLs and passed them to `remove_menu_page()`. Those are widget IDs, not admin pages, so nothing was removed. The method and its `admin_menu` hook are gone.
- **Widget hiding is unchanged and still works:** Quick Draft, Events and News and Site Health are hidden for the roles you choose, on `wp_dashboard_setup` after core registers them.
- **Verified:** 9 checks - a control run where the widgets stay, the chosen-role run where all three go while At a Glance and Activity remain, and structural checks for the removed method and hook. Details: `docs/TESTING.md` section 23.
- **Limits:** registry-level evidence, not a rendered dashboard page (no administrator login).
### Only the exact login path serves the login form (2026-12-06)

- **A nested path no longer hijacks the login form.** The module matched any path ending in the slug, so `/foo/secure-login` served the login form and any real page with that nested slug could not be reached. The check is now an exact comparison against the path built from `home_url()` plus the slug.
- **Subdirectory installs are handled deliberately:** the comparison uses the home path, so a site in `/blog/` is served at `/blog/secure-login` and not at `/secure-login`. A trailing slash is still accepted; a longer name such as `/secure-loginX` is not.
- **`wp-login.php` behaviour is unchanged:** direct GETs still redirect to the slug, and `login_url` still points there.
- **Verified:** 15 unit checks plus 5 live HTTP requests - exact route 200 with the form, nested route 404, `wp-login.php` 302, longer name 404, home page 200, and the site restored to its baseline settings. Details: `docs/TESTING.md` section 22.
- **Limits:** the multisite subdirectory path was simulated through the `home_url` filter, not run on a real network.
### Uninstall removes the plugin's own data (2026-12-06)

- **The drag-order term meta is deleted.** `wpck_order` term meta was written by the Sort Order screen and stayed in the database after the plugin was deleted.
- **The snippet option and its flag go too,** next to `wpck_settings` and the lockout transients that were already removed.
- **Nothing user-authored is touched.** Terms, posts, comments and users are never deleted; a term whose ordering meta is removed still exists.
- **Same scope on multisite:** every site is cleaned.
- **Verified:** 10 checks - options and term meta gone, seeded lockout transient gone, and post/page/comment/user/term counts identical before and after. Details: `docs/TESTING.md` section 21.
- **Limits:** tested by including `uninstall.php` directly with `WP_UNINSTALL_PLUGIN`, not through the Plugins screen; multisite branch read, not run.
### The REST allowlist is now a real, documented list (2026-12-06)

- **The route index is refused.** `/` used to be allowed, which handed logged-out visitors a map of every registered REST route. It is no longer on the list.
- **The public list is explicit.** oEmbed plus the core posts, pages, media, search, types, taxonomies, categories, tags and block-types reads. Every entry was checked against this site's route index, so none is dead.
- **Extending it is code, not a setting.** `wpck_public_rest_routes` takes the list and returns the list; the README shows the five lines. There is deliberately no text box, because one wrong entry there would open a write route to every visitor.
- **Matching has a boundary.** `/wp/v2/posts` covers `/wp/v2/posts`, `/wp/v2/posts/` and `/wp/v2/posts/12`; it does not cover `/wp/v2/postsfoo`.
- **Nothing else changes.** An authentication error from another handler is kept, a signed-in user is never restricted, and the module still answers at the default priority so a later handler can still win.
- **Verified:** 21 checks, including two real REST dispatches - `/wp/v2/users` refused logged out and `/wp/v2/posts` served. Details: `docs/TESTING.md` section 20.
- **Limits:** tested through the plugin's own dispatch path, not over HTTP (no administrator login); multisite untested.
### The snippet bodies leave the settings row (2026-12-06)

- **Snippets are stored apart from the settings.** The CSS and JS bodies moved to `wpck_snippets`, which is not autoloaded, so a long stylesheet or script is no longer loaded on every request. `wpck_settings` keeps the location and the two keys, emptied.
- **Nothing that read them had to change.** `WPCK_Settings::get()` still returns both bodies. It reads them from the new option only on an admin screen or while `enable_snippets` is on, so a front-end request with the module off does not touch the option at all.
- **Every write path agrees.** One filter, `pre_update_option_wpck_settings`, moves the bodies out when the settings row is written, so the settings screen, an import and the legacy defaults repair all store them in the same place.
- **The move is one-time and safe.** It runs on activation, and on the first admin request for sites that update without re-activating (`wpck_snippets_migrated` records it). Until then the module keeps working from the old row.
- **Export, import and undo follow.** The export still carries the bodies, an import writes them to the new option, and the undo copy is taken before the write so it restores them. `uninstall.php` deletes both options.
- **Verified:** 22 checks: the move runs once and empties the two keys, the new option is `autoload = off`, a save stores the body there and leaves a body the save does not mention alone, clearing removes it, the screen and export show it, an import writes and the undo restores it, and a front-end request with the module off neither reads it nor prints it. Details: `docs/TESTING.md` section 19.
- **Limits:** a real browser page render was not possible (no administrator login); the front-end rows were measured by firing `wp_head`/`wp_footer` directly.
### Custom post types are a choice, not a broken loop (2026-12-06)

- **The per-type settings now match the per-type keys.** The list-columns, block-editor and revision modules looped every public post type and read a setting that exists only for post and page, so a custom type silently got nothing. They now read the stored keys directly, and the stored set is the working set.
- **A custom post type joins through a filter.** `wpck_list_columns_types`, `wpck_disable_gutenberg_types` and `wpck_revisions_types` each receive the full map, so code can add a type or switch a stored one off. `WPCK_Module_List_Columns::types()`, `WPCK_Module_Disable_Gutenberg::types()` and `WPCK_Module_Revisions_Per_Type::limits()` return the resolved map for inspection.
- **A type that is not in the map is left alone.** This matters for revisions: a custom type keeps whatever limit WordPress or another plugin decided instead of being treated as zero.
- **Verified:** 24 checks: post and page each honour their own columns toggle and revision limit, a temporary custom type gets no hooks until the filter adds it, and the filter can also remove a stored type. No post was created and `wpck_settings` came back byte for byte (`md5 06b8809377db30e856ddc972bc460b30`). Details: `docs/TESTING.md` section 18.
- **Limits:** a custom type's list screen was not opened in a browser (no administrator login); the hooks were asserted directly.
### An import says where the file came from and what it will change (2026-12-06)

- **The export file names itself.** The downloaded JSON now carries `plugin`, `plugin_version`, `schema_version`, `exported_at` and the list of keys it left out, instead of being a bare settings object. The settings are under `settings`, and `login_slug` is still left out.
- **A file that does not fit is refused with a reason.** Another plugin's file, a file claiming a layout newer than this version understands, a settings part that is not an object, and a file whose keys are all unknown are each refused before anything is read. A file without a header - anything exported before this change - is still accepted and read with the current rules.
- **Reading a file no longer writes anything.** Import is now two requests: the upload is validated and kept for an hour under a random token, and the settings are written only by a second request that sends that token back. A preview that is never confirmed changes nothing.
- **You see the change before it happens.** The confirmation shows a table of the settings that change, with the value now and the value after, plus counts of the settings in the file that already match and of entries that are not settings. It says plainly when nothing would change.
- **Reset is a separate choice, and it tells you what it resets.** Merge stays the default. The second mode also puts the settings not in the file back to their defaults, and the option is labelled with how many that is and which ones.
- **An import can be undone.** The settings in place before an import are kept for six hours, and "Undo the last import" puts those exact bytes back. After that the copy is gone.
- **Verified:** 36 checks: the export round trip changes nothing, each refusal names its reason, values are validated before comparison (`9abc` to 9, `nowhere` to the default, 999 to 50), merge changed exactly one key, replace reset an omitted key, undo restored the md5 byte for byte, and the box rendered in all three states with the stored option restored identically. Details: `docs/TESTING.md` section 17.
- **Limits, stated plainly:** the form was not submitted over HTTP (no administrator login in this environment); the functions the handlers call were driven directly. Only one file layout exists, so the migration path for a future layout 2 is written but has not been exercised.
### The login lockout counts per address and account (2026-12-06)

- **One account's failures no longer lock everyone behind the same address.** The counter was keyed by the client address alone, so five wrong passwords on any account refused every account behind that address, including the owner's. Failures are counted for the address **and** the attempted account together (5 failures, 15 minutes), and an address-wide counter stays as a short backoff for spraying (20 failures across accounts, 5 minutes).
- **A successful sign-in clears the count.** Nothing ever reset it, so four failures one day plus one the next locked the account even though every sign-in in between had worked. `wp_login` now deletes the counters for the client that just signed in.
- **A locked client is refused even with the right password, without learning anything.** The check sits on `authenticate` at priority 30, after core has verified the password, so it is the last word; the message is `Too many failed login attempts. Please try again later.` for any submitted account, existing or not. Refused attempts do not restart the window, so a blocked client cannot keep its own lock alive.
- **The email form and the username form share one count.** An email that belongs to an account is counted against that account, so switching between the two no longer doubles the attempts per address.
- **Uninstall removes the lockout transients.** `uninstall.php` deleted only `wpck_settings` and left every expired `wpck_lockout_*` row on a site that receives no further traffic. It now deletes those rows, per site on multisite.
- **Verified:** correct passwords sign in (control); 4 failures then a 5th wrong password stay ordinary failures; the 6th attempt with the correct password is `wpck_locked_out`; a second account behind the same address signs in; an unknown account there still returns `invalid_username`; 4 failures + success + 3 failures still signs in and leaves 0 lockout rows; 20 failures across 20 accounts lock the address; 3 refused attempts leave the 21 timeout rows byte-identical; the email form's 5 failures lock the same account for the username; `wpck_max_login_attempts` = 1 locks after one failure; the real `uninstall.php` leaves 0 lockout rows and the settings option restored byte-identical; the run ends with the same 4 accounts and the baseline check unchanged. Details: `docs/TESTING.md` section 16.
- **Limits, stated plainly:** the `wp-login.php` form was not submitted in a browser (no administrator login in this environment); the checks drive core's `wp_signon()`, which is what the form calls. The password is hashed before the lock is consulted, because the filter must run after core's check, so a locked address and account still cost up to five hashes; this is not a replacement for hosting-level rate limiting. The module is off in the stored settings here, so the harness booted it for the run only.
### Order writes stay inside their own list (2026-12-06)

- **A partial list no longer overwrites other items.** Saving the order renumbered whatever list it was given from 1. When the list was not everything of that type - a second page of the Sort Order screen, or items the current user may not edit and which the screen therefore leaves out - those numbers were written over positions that other posts or terms already held, so two items ended up in the same place and the front-end order changed for items nobody touched. The handler now compares the submitted set with every item of that type: a complete set is still numbered 1..N, and a partial set only reuses the positions its own items already hold.
- **A list that cannot be expressed is refused.** If two submitted items share a position, the save returns 409 and a message saying this part cannot be saved on its own, and nothing is written. That happens when the positions were already duplicated by hand or by an import; the full list on the Sort Order screen always works.
- **Quick Edit no longer resets a post's position.** The order field in Quick Edit starts at `0`, and an ordinary Quick Edit of the title submitted that `0`, so every title edit in the list moved the post to position 0. A hidden marker next to the field is set to `1` only by the list script, after it has copied the row's real order into the field, and the server writes the order only when the marker is set.
- **The screen says when it is only showing part of the list.** Above 500 items the Sort Order screen lists the first 500 and now prints a line saying the rest keep their current position, for posts and for terms.
- **Verified:** a complete list of 21 posts numbered 1..21; the last 10 submitted as a partial list saved `10 items saved.` with the other 11 unchanged, the same ten positions permuted and all 21 distinct; two posts forced onto one position were refused with 409 and stayed put; 8 categories numbered 1..8 and 5 of them then kept slots 4..8 with the other 3 untouched; with the count inflated the screen printed the new note; Quick Edit kept the order with no marker and with marker `0`, stored 0 and 9 with the marker, and ignored a bad nonce. PHPCS 0 errors and 0 warnings on both classes, 142/142 unit checks, 85/85 hook callbacks, 59 of 59 files identical between source and live.
- **Limits, stated plainly:** not dragged or Quick-Edited in a logged-in screen (no administrator login in this environment); the handler and the Quick Edit callback were called directly, with real nonces, and every value was restored afterwards. A 500-item list was verified through the note only, because no type here is that large. Evidence: `docs/TESTING.md` section 15.

### Publishing checklist reads ACF fields live (2026-12-06)

- **One list, one count.** The six core checks and every required ACF field now share a single list with a single `N of M checks complete` line, in the block editor panel and in the classic meta box. The ACF part used to be a separate counter worked out once when the page loaded, so it was wrong from the first keystroke until the next save.
- **The rows follow the field while you type.** After any `input` or `change` (150 ms debounce) the panel reads the values ACF has on the screen - select, radio, button group, true/false, text, textarea, number, email, url, date - and flips the row. A field that is not on the screen keeps the value PHP sent, so a collapsed sidebar never reports a filled field as empty.
- **Every word on the panel comes from the server.** The plugin ships no JavaScript translation file, so `wp.i18n` strings were always English; labels, `Complete`/`Incomplete`, the count and the inactive note are now translated in PHP and passed in the payload. With ACF's script absent the list still renders and nothing is added unless ACF is really inactive.
- **The classic meta box no longer counts words with `str_word_count()`.** That function only knows ASCII words, so a Japanese, Arabic or mixed post read `0 words`, and a block-editor post counted its block comments as words. The meta box now strips block comments, strips the markup and splits on whitespace, the same rule the panel uses, so both editors print the same number.
- **The saved date follows the site settings.** It is formatted in PHP (date and time format, translated month names) and sent as `payload.saved`; the panel no longer calls `toLocaleString()`, which used the visitor's locale instead of the site's settings.
- **Asset versions include the file time.** The panel script and stylesheet are versioned with `WPCK_VERSION` plus the file's modification time, so an edited file reaches the browser without a version bump.
- **Verified:** a temporary three-field group (two required, one optional) plus an existing post gave 2 ACF rows and 8 rows in total with `4 of 8 checks complete` from both renderers; emptying the required field moved the row within the debounce and the count to `3 of 8`, filling the other moved it back to `4 of 8`; with `window.acf` removed the rows held and the page logged 0 errors; without ACF the same page showed 6 rows, `3 of 6` and `ACF is not active.` PHPCS 0 errors and 0 warnings, 142/142 unit checks, 85/85 hook callbacks, settings screen unchanged, 59 of 59 files identical between source and live.
- **Limits, stated plainly:** not clicked inside a logged-in editor (no administrator login in this environment), so the panel was rendered by the shipped script against the payload PHP really sent, in a page with stand-in `wp` and `acf` objects. The row list still comes from the server: a field added in another tab appears after the editor reloads, not while it is open. Evidence: `docs/TESTING.md` section 14.

### ACF filters above the list (2026-12-06)

- **Choice fields become filters.** ACF `select`, `radio`, `button_group` and `true_false` fields with two or more values now appear as dropdowns in the list's native filter bar, next to Categories, on the Posts and Pages lists. At most three fields become filters (`MAX_ACF_FILTERS`), and `wpck_acf_filter_fields` changes that set.
- **The main query carries the filter.** `pre_get_posts` adds one `meta_query` clause per active filter with `compare = '='`, and two filters combine as AND.
- **Only the field's own choices are accepted.** A value outside the field's choice list - a hand-edited URL, an array, or a field that is not a filter - is ignored, so the list stays unfiltered instead of going blank.
- **No control when there is nothing to choose.** Fewer than two values, a select that stores several values, and every other field type add no dropdown; a list screen whose module is off adds not one byte.
- **Module copy updated:** both cards now name the ACF filters alongside the columns and the checklist.
- **Verified:** a stored five-field group produced three controls with escaped labels; a chosen value returned 1 of 25 posts, a true/false returned 2, and both together returned 1 with `relation => AND`; an invalid value returned all 25 with no clause; a page screen with the module off produced 0 bytes and no clause. PHPCS 0 errors and 0 warnings, 142/142 unit checks, 85/85 hook callbacks, fixtures removed and the baseline re-checked.
- **Limits, stated plainly:** not clicked in a logged-in admin (no login in this environment), so the controls were produced by firing `restrict_manage_posts` and the query was measured with `WP_Query`. The status counts in the All / Published / Draft links come from `wp_count_posts()` and stay unfiltered, the same way core's category filter leaves them alone, and a filtered list costs one extra meta JOIN.

### ACF columns chosen from Screen Options (2026-12-05)

- **All eligible ACF fields now become columns, not just the first four.** Four stay visible by default; the rest are registered but hidden, so Screen Options on the Posts and Pages lists is the field picker. No new settings key and no new screen.
- **The choice is per user, the way core's own columns are.** Core seeds it through `default_hidden_columns` and keeps each user's answer in the `manage{screen}columnshidden` user option, so two editors can show different fields and nobody's view changes until they ask.
- **The list stayed query-free.** Hidden columns are still computed by core (a CSS class hides them), and 20 rows with 7 fields measured 0 queries after `prime_cache()`; `MAX_ACF_COLUMNS_LIMIT` (10) bounds how many fields are registered.
- **The filters keep their meaning.** `wpck_acf_columns` and `wpck_acf_columns_limit` still decide the set; an explicit list from the filter is shown whole, with nothing hidden.
- **Module copy corrected:** both cards now say four ACF columns are visible by default and the rest are in Screen Options.
- **Verified:** a stored 7-field ACF group produced 7 registered columns, 3 hidden by default, a Screen Options panel parsed as 4 ticked and 3 unticked (screenshot `.backups/wpck-preview/screen-options-panel.png`), and one row with 4 visible plus 3 hidden cells; PHPCS 0 errors and 0 warnings on the class, 142/142 unit checks, 83/83 hook callbacks. Evidence: `docs/TESTING.md` section 12.
- **Limits, stated plainly:** not clicked inside a logged-in admin (no login in this environment), so the panel was rendered by core's own function in a CLI bootstrap; the fixture group was removed afterwards and the database baseline re-checked.

### Settings screen slice S4, facts, warnings and slug check (2026-12-05)

- **Every module now says what it changes and how to undo it.** Each row carries an `Affects` and a `Recovery` line under its description: which screen, hook or setting the module touches, and what turning it back off restores. Both lines are inside the card's search text, so searching `menu_order` or `wp_head` finds the module that writes there.
- **Four modules can lock you out or run code, and they now say so before you enable them.** Login protection and the CSS/JS snippets block show a danger panel; REST API restriction and the file editor show a caution panel. Each links to one page that was fetched and checked (brute-force, hardening, REST authentication, `wp_head`): `target="_blank" rel="noopener noreferrer"` plus a screen-reader-only "(opens in a new tab)".
- **The login slug is checked as you type, and the message matches the sanitizer.** Empty, reserved (`login`, `wp admin`, `WP-ADMIN`, `Admin`, `feed` and the other 11) and characters WordPress rewrites each get their own sentence, sitting between the input and the hint, announced through `role="status" aria-live="polite"` and marked with `aria-invalid`. `WPCK_Settings::RESERVED_SLUGS` is now the single list shared by the PHP sanitizer and the field's `data-reserved` attribute, so the two cannot drift apart.
- **The check never blocks a save.** No `pattern`, no `required`: the field accepts anything, reports, and lets the form post, because a browser that refuses the submit would stop the sanitizer from saving a corrected value behind the user's back. An empty slug still saves and falls back to `secure-login`.
- **Two defects were found by the acceptance pass and fixed.** (1) The new facts block kept a column-2 placement inside the one-column card below 782px, which created an implicit grid column, shrank the 88px rail to 0px and left every title and description 0px wide; `wpck-facts` and `wpck-risk` are now in the narrow block's `grid-column: 1 / -1` list. (2) The first slug rule treated `_` as invalid and claimed `wp_admin` was reserved, while the sanitizer keeps underscores and stores it unchanged; the rule now models what the sanitizer was measured to do.
- **Verified:** 27 facts blocks and 54 fact rows in the rendered screen; 4 warnings (2 danger, 2 caution) with 4 working links; 15 slug inputs compared against the live sanitizer, message present exactly when the stored value would change; layout measured at 624px (one 553px track) and 1280px (`88px 921.33px`, text aligned at x=303) with no zero-width card child; unsaved-changes guard still fires only when dirty; `php -l` and `node --check` clean; PHPCS 0 errors with the same 109 pre-existing alignment warnings before and after; `tests/settings-tests.php` 142 passed; hook guard 82 callbacks, 0 failed; source and live identical across 59 files. Evidence in section 11 of `docs/TESTING.md`.
- **Limits, stated plainly:** still not opened inside a logged-in WordPress admin and keyboard-only traversal is still BLOCKED, both for lack of an administrator login. Layout numbers come from the rendered markup with core CSS at fixed widths, and slug values were set with `input` events rather than typed keystrokes.

### Settings screen redesign, slices S1 to S3 (2026-12-05)

- **Layout:** the gradient hero, the stat strip, the tab pills and the two-column card grid are gone. The screen is now one header (version, live `N of 27 modules active`, Save), five anchor links that jump to the group sections, and one row per module: switch, state label, title, description, and a native `<details>` disclosure for that module's fields. Nothing about the form changed: it is still the Settings API screen posting to `options.php` with the same nonce and the same 46 keys (`admin_menu_items` still prints its empty state outside a real admin session).
- **Search:** the box above the list filters by module title, description and field labels, rewrites the per-group counts in the anchors, hides groups that fall to zero, and reports `2 of 27 modules` in a polite live region. A query with no matches shows an empty state that quotes the query and offers a clear button. `/` focuses the box, Escape clears it.
- **Unsaved changes:** the first edit reveals a sticky bar reading `Unsaved changes` with `Discard changes` and `Save changes`, and enables the Save button in the header; `beforeunload` asks before leaving only while something is dirty. Discard runs `form.reset()` and re-syncs the switches, chips and header count, so the screen returns exactly to the saved state and Save disables again.
- **Leading slash:** `/revision` now filters on `revision` instead of matching nothing. The `/` shortcut only swallows the character when focus is outside the box, so anyone who clicks the field first was typing a literal slash into a search where no title, description or field label contains one, and landing on `No module matches "/revision"`. A lone `/` shows all modules.
- **Removed:** the dead `admin_enqueue_scripts` callback that fataled every admin screen (section 9 of `docs/TESTING.md`), and the orphaned tab code in `assets/js/admin.js`.
- **Verified:** 27 rows, 5 anchors, 11 disclosures, 45 of 46 keys through a CLI render; PHPCS WordPress, WordPress-Extra and WordPress-Docs 0 errors and 0 warnings; `tests/settings-tests.php` 142 passed; hook guard 82 callbacks, 0 failed; source and live identical across 59 files; database baseline unchanged (4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 keys, MD5 `06b8809377db30e856ddc972bc460b30`).
- **Limits, stated plainly:** the settings screen has still not been opened inside a logged-in WordPress admin (no administrator login here), so visual proof comes from the rendered markup with core CSS at fixed widths. Search, dirty state and Discard were exercised against the shipped `admin.js` over local HTTP but with DOM-dispatched clicks, so handler behaviour is proven and the hit area is not. Keyboard-only traversal is BLOCKED: the harness cannot deliver real Tab movement.
- **S4 landed on top of this entry:** per-module Affects/Recovery copy, warnings and documentation links for the risky modules, inline slug validation and the acceptance pass are in the entry above.

### Typed ACF list columns, P1-8 closed (2026-12-05)

- **Complex ACF cells:** `WPCK_Content_Manager` now formats by field type instead of by scalar shape. Text-like fields show the first three values with `+N more`; select/radio/checkbox show the stored value; true/false shows `Yes`/`No` including a stored `"0"`; `color_picker` shows a swatch and hex; `date_picker`/`date_time_picker`/`time_picker` show the stored value; `image` and `file` show a 32px thumbnail plus attachment title; `link` shows a linked label with `target="_blank"` and `rel="noopener noreferrer"` and only http/https schemes; `post_object`, `page_link` and `relationship` show linked post titles; `user` shows display names; `taxonomy` shows term names. Group, accordion, tab, message, separator and button_group are not offered as columns. Nothing is ever printed as an array or JSON.
- **ACF Pro types:** `gallery`, `repeater` and `flexible_content` are now accepted. A repeater renders `3 rows` (`1 row` singular), flexible content renders `2 layouts`, and a gallery renders its first thumbnail and title plus `+1 more`. Free installs never produce these types, so the entries are inert there; group and clone stay excluded because they have no single readable value. A gallery also gets its own cache warm-up — `post_type => 'any'` does not return attachments, so without it every thumbnail would query again. Measured with a flushed cache: 20 gallery cells cost 40 queries unprimed and 0 after a 4-query prime.
- **Escaping:** cells are truncated to 60 characters and escaped once at output with `wp_kses_post()`. A text value of `<script>alert(1)</script>" onmouseover="x` renders as `&quot; onmouseover=&quot;x`: tags stripped, quote escaped, no executable markup.
- **No N+1:** cells are rendered one at a time by core, so `prime_cache()` runs once on the list screen's main query (`the_posts`, guarded by `is_main_query()`, a `screen->base === 'edit'` check and a static flag) and warms the post meta, post, term and user caches for every row. The renderers then read `get_post()`, `get_term()` and `get_userdata()` from the object cache instead of running a query per cell. Measured: 20 rows x 4 complex columns cost 3 queries; 5 rows cost the same 3.
- **Field selection:** default is the first four eligible fields in group order (`MAX_ACF_COLUMNS`, filterable). The `wpck_acf_columns` filter takes a comma-separated field list, honours its order, and accepts an empty array to remove the columns. A picker in the settings screen is still not built; the filter is the supported interface. An off-by-one in `all_acf_fields()` used to drop the field's `taxonomy` setting, which made every taxonomy column render an empty cell; the field summary now carries it.
- **ACF optional:** with ACF free deactivated in a separate request, `get_field()` is absent, `selected_fields()` returns nothing so no columns are added, `acf_completion()` returns `active: false`, the core column list stays `cb,title`, and nothing fatals.
- **Exit criterion reworded, on the record:** P1-8 originally required repeater and flexible-content columns. ACF **free** ships neither (repeater, flexible content, clone and gallery are pro types), so the criterion could not be met on the supported stack. It is now: ACF free with text, select, true/false, image, link, post object, relationship, taxonomy and user fields produces readable columns; turning ACF off leaves the list working; no N+1 query explosion on 20 rows. The rewrite is recorded in `docs/GAP-SHORTLIST.md` rather than dropped silently.
- **Verified:** every cell above rendered through `WP_Posts_List_Table::column_default()`, the same path `edit.php` runs, against a real 13-field group; filter order `wpck_site,wpck_ref,wpck_cat,wpck_author` was honoured and an empty filter added no columns. PHPCS WordPress + WordPress-Extra + WordPress-Docs: 0 errors, 0 warnings; `tests/settings-tests.php`: 142 passed, 0 failed; source and live identical. Fixtures (group 2226-2239, attachment 2240, probe user, all `wpck_*` meta) were removed and the baseline re-checked: 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 settings keys, hash `06b8809377db30e856ddc972bc460b30`, 0 ACF groups.
- **Still open:** the list screen itself was not viewed in a browser (needs an admin session); the field picker and ACF-specific list filters are not built; the full M1-M23 suite has not been rerun.

### Native lists, ACF columns and editor checklist (2026-12-05)

- **Native list migration (P1-7):** the custom Post Manager and Page Manager `WP_Query`/`<table>` screens were removed. Each manager module is now a 39-line compatibility toggle that only registers the shared duplicate actions on the core list. The retired URLs redirect with `302` to `edit.php`; `WPCK_Admin` hooks both `admin_page_access_denied` and `admin_init`, and preserves only allowlisted `post_status`, `cat` and `paged` values. The native lists now provide search, status counts, select-all, screen options, Quick Edit, page hierarchy and capability-aware row actions. No new module or settings key was added; the option stays at 27 modules / 46 keys.
- **Native ACF columns:** when Post Manager is on, the core Posts list gets up to four scalar ACF fields after the title (the first four eligible fields; no field picker yet); Page Manager does the same for Pages. Only text/textarea/number/range/email/url/select/radio/true-false/date/time/color/wysiwyg fields were eligible on that day; image, relationship, taxonomy and link fields were excluded rather than printed as arrays or JSON (superseded the same day by the typed renderer below). Columns use the core `manage_{$post_type}_posts_columns` and `manage_posts_custom_column` hooks; no second list engine was added. A temporary ACF text group verified Posts and Pages render the value with HTTP 200 and no fatal; the group and option were removed/restored. Complex ACF types remain NOT TESTED.
- **Editor publishing checklist:** new `WPCK_Content_Manager` and `WPCK_Editor_Panel` services add a read-only document panel in the block editor and a matching classic meta box. It shows title/content/excerpt/featured image/category/tag state, word count, last-saved time, required-ACF completion, a “No required ACF fields” state and a nonce-protected duplicate link. It never writes post or ACF values. The block script uses `wp.editor.PluginDocumentSettingPanel` with a `wp.editPost` fallback and no build step; the deprecated API warning seen in the first browser run is gone.
- **Verified:** block panel 3 of 6 correct on “Hello world!”, ACF status, 15-word count and last-saved line; classic fallback showed the same data with Disable Gutenberg temporarily on; both returned HTTP 200 with no fatal. Login route and XML-RPC checks pass. The temporary admins, subscriber and author were deleted. The block-editor probe created auto-draft 2222 and revision 2224; both were deleted. Final state is 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 keys and hash `06b8809377db30e856ddc972bc460b30`.
- **Static:** PHPCS WordPress and PHPCompatibilityWP are 0 errors / 0 warnings in 40 PHP files; 142/142 settings checks pass; source and live code/assets are byte-identical across 49 files (40 PHP, 5 JS, 4 CSS). Evidence: `.backups/phpcs-final-wp-20261205135000.json`, `.backups/phpcs-final-compat-20261205135000.json`, `.backups/phpcs-native-lists-20261205124500.json`, `.backups/phpcs-native-lists-compat-20261205124500.json`, `.backups/native-editor-result.json`, `.backups/page-native-result.json`, `.backups/native-browser-panel-result.json`, `.backups/native-lists-browser-result.json`, `.backups/native-lists-state-audit.json`, `.backups/login-route-result.json`, `.backups/xmlrpc-result.json`.
- **Open on that date:** the full M1-M23 suite had not been rerun, and browser activation of the export/import controls and the duplicate link inside the panel were NOT TESTED. Later: the export/import controls were clicked on 2026-12-06 (`docs/TESTING.md` section 29.5) and the settings-screen redesign runs to S4 with a measured browser pass (section 26). The duplicate link inside the panel is still NOT TESTED, along with the rest of E11.

### P0 data, duplicate and export/import fixes (2026-12-05)

- **P0-1 settings defaults:** `defaults()` and `sanitize()` now use the field-aware `cast()` instead of forcing every scalar to `(int)`. `WPCK_Settings::get()` applies a narrow legacy repair, and `maybe_repair_legacy_defaults()` persists it on admin requests without touching unknown keys. Live option changed from `login_slug "0"`, `snippets_css "0"`, `snippets_js "0"` to `secure-login`, `""`, `""`; `snippets_location` stayed `front`; 46 keys and the three active modules were preserved. The current serialized-option MD5 is `06b8809377db30e856ddc972bc460b30` (the old `eae28b9d…36bc` hash is historical).
- **P0-2 duplicate service:** new `includes/class-wpck-duplicator.php` owns the capability checks and copy rules. The Duplicate module, Post Manager and Page Manager all use it. M20 now returns `302` with `wpck_bulk_done=2`, creates two complete drafts and does not fatal; an author can duplicate their own post but not an administrator's. Page copies preserve parent, menu order and meta. Evidence: `.backups/p0-run-20261204213000/m20-result.json`, `m20-caps-result.json`, `page-duplicate-result.json`.
- **P0-3 export/import:** the captured `.wpck-extra-body` panel is rendered outside the settings form. Export excludes `login_slug`; partial import merges over current settings; 1 MB, extension and MIME guards reject bad files with 413/415. Evidence: `.backups/p0-run-20261204213000/p03-result.json`.
- **Tests:** settings harness expanded to 142 checks, 0 failures; PHPCS and PHPCompatibilityWP report 0 errors / 0 warnings in 37 files. The full M1-M23 matrix is still 22/23 as a suite; only M20 and the duplicate/Page Manager paths were rerun, so this entry does not claim a full-suite pass. The live login route was later exercised and passed; browser activation of the export/import controls was NOT TESTED on this date and was clicked on 2026-12-06 (`docs/TESTING.md` section 29.5). Final content state: 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, no test leftovers (`.backups/p0-state-audit.json`).

## Historical: audit only, no code changes (2026-12-04)

- Full module matrix run: 22 PASS / 1 FAIL. M20 fails on the Post Manager bulk duplicate action (`can_duplicate()` is not callable); this is a real plugin defect, not a harness failure.
- Gap audit found two further P0 items (type-corrupted defaults on fresh install, and the unreachable Export/Import UI) plus a P1 architecture gap: the managers are custom tables without core list-table search/select-all/hierarchy. The working order, evidence and design decisions are in `docs/GAP-SHORTLIST.md`.
- README, roadmap, architecture and testing status were corrected where they overclaimed completion. No plugin behavior was changed by this audit.

## 2.1.0: settings screen, roadmap gap completion

- Closed six roadmap gaps. Duplicate now covers public custom post types in row actions and bulk actions, with a separate bulk action so row handlers cannot hijack bulk requests. List columns add a sortable Order column and a Quick Edit Order field. Drag-and-drop ordering has a Sort Order screen, drag handles, accessible up/down buttons, an authenticated AJAX writer for `menu_order` (preserving `post_modified`) and `wpck_order` term meta, plus Page Manager drag handles. Admin menu visibility now uses a per-role item picker for top-level and submenu targets. Dashboard widgets now include an admin-bar notice drawer with a count badge, toggle, focus handling and 375px support.
- Fixed the front-end term sort clause so it emits a complete `ORDER BY CAST( ... ) ASC, t.name ASC` statement; the previous form caused a MySQL syntax error and empty term results.
- Rebuilt the settings screen: module cards, group tabs, live search, accessible switches, role chips, sticky save bar and a no-JS fallback. Styles and script load only on Settings > WP CoreKit. The schema now has 46 keys.
- Custom login slug is now a stored setting instead of a hardcoded default. The suffix test stops `/secure-login-foo` from matching, but it also matches nested paths ending in the slug (B5); the login redirect no longer double-encodes `redirect_to`.
- CSS and JS snippets now store their code and output location (front end, admin, or both). The existing `wpck_custom_css_snippet` and `wpck_custom_js_snippet` filters still apply. JS is printed with `wp_print_inline_script_tag()`, so a closing script tag is neutralised.
- Settings import no longer runs the uploaded temp path through `sanitize_text_field()`, which stripped Windows backslashes and broke uploads. The path is validated with `is_uploaded_file()` instead.
- Settings import shows a success notice on return.
- Unit harness expanded to 122 checks; all pass. Source and live copies are byte-identical across 52 files (37 PHP, 4 JS, 2 CSS and documentation).
- Scoped live tests PASS for the settings screen, custom login slug, CSS/JS snippets, export/import HTTP endpoint (visible UI later found broken), 375px layout, Quick Edit, CPT row/bulk duplication, post/page/CPT/taxonomy ordering, sortable Order, admin-menu picker, notice drawer and Page Manager drag.
- Post-PHPCBF live smoke PASS for the settings screen, Post Manager status tabs and Page Manager status tabs; Page Manager was enabled only for the check and the 46-key `wpck_settings` option was restored exactly.
- Security S1 to S12 rerun after PHPCBF on 2026-12-04: 12 PASS, 0 FAIL (WordPress 7.1.5, PHP 8.2.29). S9 exercised `uninstall.php` directly; deleting the plugin from the Plugins screen was not performed. The three temporary test accounts and all temporary module toggles were removed; final state is the original 4 accounts, 59 `wp_posts` rows (36 content items), max ID 2035, 47 comments and the 46-key baseline hash `eae28b9d99a336fec953b7c3dc28c50dbb2936f880b103969f4bf83c965336bc`. R4 passed through the same direct uninstall test. The full module matrix was still NOT TESTED at that point; a later run recorded 22 PASS / 1 FAIL.
- Post-mirror state audit: one leftover draft copy (post 2042) and seven module toggles had changed after the prior baseline. The drift was backed up to `.backups/site-state-drift-20261204182500.json`; post 2042 was permanently deleted and `wpck_settings` was restored to the recorded 46-key baseline. Final state re-verified: 4 users (1 administrator, 3 subscribers), 59 `wp_posts` rows (36 content items plus 21 revisions and two special rows), max ID 2035, 47 comments, 46 settings keys and hash `eae28b9d99a336fec953b7c3dc28c50dbb2936f880b103969f4bf83c965336bc` (`.backups/security-rerun-final-after-phpcs-restored-20261204183000.json`).
- Static analysis: PHPCBF fixed all 447 auto-fixable PHPCS violations in 21 files; pre-run backup is `.backups/phpcbf-before-20261204132137/`. PHP lint, a token comparison against the backup and the 122-check unit harness pass. The 214 post-PHPCBF findings are resolved: all 27 module files were renamed to `class-wpck-module-*.php`, and the remaining 187 were fixed with docblocks, read-only nonce annotations, translator comments, escaping and unused-parameter cleanups. PHPCS with WordPress-Core, WordPress-Extra and WordPress-Docs now reports 0 errors and 0 warnings in 37 files; PHPCompatibilityWP remains PASS for PHP 7.4 to 8.3 (37 files, 0 errors, 0 warnings). Evidence: `.backups/phpcs-final-20261204174500.json` and `.backups/phpcs-phpcompatwp-final-20261204175000.json`.

## 1.2.0: lists, menus, roles, export/import

- Roles field type in settings schema (multi-select of user roles).
- Dashboard widgets per role module: hide Quick Draft, WordPress Events & News, and Site Health per role.
- Revision limit per post type module: custom limits per post type using `wp_revisions_to_keep`.
- Admin menu visibility per role module: hide specific top-level/submenu items per role.
- Duplicate navigation menus and items module: duplicate menus and hierarchical items in order.
- List table columns module: opt-in columns (ID, word count, last modified) for post and page list tables.
- Export and import settings module: JSON export and secure schema-validated import.
- Unit harness expanded to 70 checks. All tests pass successfully.

## 1.1.0: low-risk set

- New module: XML-RPC and pingbacks. Blocks xmlrpc.php, stops pingbacks, removes the X-Pingback header.
- New module: head cleanup. Removes generator, wlwmanifest, RSD, shortlink and adjacent-post links. Hides the generator in feeds.
- New module: file editor lock. Denies edit_themes, edit_plugins and edit_files; hides the editor menu links.
- New module: external links. Adds target=_blank and rel="noopener noreferrer" to off-site links in post content, using WP_HTML_Tag_Processor.
- Duplicate module: bulk action on posts and pages, and a Duplicate link in the classic editor Publish box.
- XML-RPC module fix: WordPress 3.5+ only uses xmlrpc_enabled to block authenticated methods, so the module now also returns 403 for xmlrpc.php itself. Verified on the test site (403 on POST).
- Unit harness now counts modules from the registry (46 checks).
- Status: code written and lint-clean. All live and static test rows PASS.

## 1.0.0: rebuilt from scratch

- Rebuilt the plugin. The earlier pack's build steps were removed.
- Six modules: disable comments, revisions limit, Heartbeat control, emoji removal, front-end admin bar, duplicate posts.
- One settings option (`wpck_settings`) with a whitelisted schema, strict casting and clamped ranges.
- Settings API screen under Settings > WP CoreKit. Wp-admin only.
- Modules load only when enabled. No front-end CSS or JavaScript.
- No custom tables, no cron, no outbound requests.
- Uninstall removes only the option.
- Documentation: architecture, security model, local Windows and XAMPP setup, adding a module, roadmap, testing record.

Status: code written and syntax checked. Live tests are NOT TESTED until `docs/TESTING.md` is completed.
