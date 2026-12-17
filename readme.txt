=== WP CoreKit ===
Contributors: akhtar1985
Tags: performance, comments, revisions, heartbeat, admin bar, xmlrpc, security, admin ui
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optional, lightweight WordPress utilities. Every feature is OFF until you turn it on.

== Description ==

WP CoreKit is a small set of optional utilities. It is built for shared hosting:

* Every module is OFF by default.
* Only enabled modules are loaded. Nothing runs for disabled ones.
* Settings are stored in one option row, `wpck_settings`.
* No cron jobs, no external requests, no tracking. The optional activity log is the only module that creates a database table of its own, and it exists only while that module is on.
* No CSS or JavaScript is added to the public site unless you enable CSS/JS snippets.

The settings screen under Settings > WP CoreKit uses a light, wp-admin-native design: a sticky group sidebar with active counts, module cards with icon tiles and On/Off pills, live search, All / Active / Inactive filters and a sticky save bar. Every control on that screen and on Tools > Move content is rendered through a vendored, zero-dependency form library (ZidanForm 2.6.2, MIT) that ships inside the plugin — no CDN, no outbound HTTP. Selects become searchable listboxes, toggles become iOS-style switches, chip groups become pill buttons, textareas autogrow, number fields get a stepper and the import box becomes a dropzone. The native inputs stay in the DOM, so the Settings API, the nonce flow and the no-JS fallback all keep working. The screen is keyboard accessible and responsive down to 375px.

Modules in this version:

* **Content:** disable comments, duplicate posts, pages and public custom post types, external links in a new tab, duplicate navigation menus, disable RSS/Atom feeds.
* **Performance:** revision limit, Heartbeat control, emoji removal, front-end head cleanup, revision limit per post type, drag-and-drop ordering for pages, custom post types and taxonomies, autosave interval control.
* **Admin experience:** admin bar visibility, XML-RPC and pingback control, file editor lock, list table columns with a featured-image thumbnail, a page-template column, ID, word count, last modified and a sortable Order column plus a Quick Edit Order field, native ACF columns on the core Posts/Pages lists, a read-only publishing checklist in the block and classic editors with an optional server-side guard that keeps a new item as a draft while a required ACF field is empty, admin menu visibility per role with an item picker, dashboard widgets per role with a notice drawer, welcome panel removal.
* **Security:** custom login slug and login protection, disable the block editor per post type, restrict a post or page by role (per-post access control with excerpt or login redirect for other roles; administrators always pass; REST and feeds filtered too), native list toggles for duplicate post/page actions, REST API restriction, self-pingbacks.
* **Tools:** export/import settings, CSS/JS snippets with head, body and footer placement and a per-page allowlist, activity log with retention and row limits, readable and clearable at Tools > Activity log, move one post or page between sites as a JSON file.

== Installation ==

1. Upload the `wp-corekit` folder to `/wp-content/plugins/`, or install the ZIP from Plugins > Add New.
2. Activate WP CoreKit.
3. Go to Settings > WP CoreKit and enable only the modules you need.

== Frequently Asked Questions ==

= Does disabling comments delete existing comments? =

No. Comments stay in the database. They are hidden on the front end, and the comment screens are closed.

= Does limiting revisions delete old revisions? =

No. The limit applies to future saves only.

= Can I turn Heartbeat off completely? =

No. Turning Heartbeat off completely breaks autosave and post locking in wp-admin. WP CoreKit lets you set the interval, and optionally turn Heartbeat off on the public front end.

= Does turning on XML-RPC blocking break anything? =

Yes, for apps that use XML-RPC to publish, such as some mobile and desktop blog clients. Turn the module off if you use one.

= Can I use PHP snippets? =

No. The snippets module accepts CSS and JavaScript only. A `WPCK_DISABLE_SNIPPETS` constant in `wp-config.php` turns all snippets off.

= What if I lose my custom login URL? =

Define `WPCK_RECOVER_LOGIN` as true in `wp-config.php` to serve `wp-login.php` normally. The plugin never edits `wp-config.php`.

= What does the activity log store? =

When the module is on, it records the time, the user name, the action, a short description and the IP address of each event: settings saves (the names of changed keys, never their values), sign-ins, failed sign-ins, trashed or deleted content, plugin activation and deactivation, and user creation and deletion. Entries are capped by age and row count and are stored only in your own database. A privacy exporter, eraser and suggested policy text are registered with WordPress.

= What happens when I delete the plugin? =

It removes only what the plugin wrote: the `wpck_settings` and `wpck_snippets` options, the migration flag, the drag-order term meta (`wpck_order`), the login-lockout transients, the activity-log schema option and the activity-log table. Posts, pages, terms, comments, media and users are not changed.

== Privacy ==

WP CoreKit does not collect, send or store any data outside your site.

* No external HTTP requests, no telemetry, no usage tracking and no third-party services.
* Settings live in one row of your own database (`wpck_settings`), snippet bodies in a second (`wpck_snippets`).
* The login protection module counts failed attempts in short-lived transients on your site and nothing else.
* With the activity log on, event rows (including IP addresses) are stored in your own database and trimmed by the retention and row limits. WordPress's personal-data exporter and eraser cover a user's rows; failed sign-ins carry no user name, so an erasure by email cannot find them. The module also offers suggested privacy-policy text.
* Deleting the plugin removes those options, the drag-order term meta, the lockout transients and the activity-log table. Posts, terms, comments, media and users are never touched.

== Changelog ==

= 3.7.0 =
* Rebuilt the Settings and Info & Guide screens in a light, wp-admin-native design: sticky group sidebar with active counts, Expand all / Collapse all and a scroll highlight for the group in view.
* New module cards with an icon tile, On/Off pill, right-aligned toggle, clear description, and a collapsible Details & options panel with Affects and Recovery rows.
* Field layout fixed so ZidanForm inputs, selects, steppers, switches and native chip pickers line up in one column.
* New Info & Guide page with a hero, live stat tiles, quick start steps, build rules, Tools screens, filters and constants, feature cards, options catalog and developer card.
* Export / Import tab and the live save bar restyled to the same theme. Discard now resets the form, counts and Save button state.
* Fixed the unsaved-changes guard blocking the Save button: the form now clears the guard on submit, so saving completes and reloads with the WordPress "Settings saved" notice.
* Rewrote the Zidan bridge to target the vendor's real `.zs-*` classes and `--zs-*` tokens, and simplified the admin JS (one count updater, one toggle sync, simpler discard reset).
* Desktop and mobile review pass: the header Save button shows only on the Settings tab and hides on narrow screens, the mobile tabs fit one row at 375px, the Info & Guide stat tiles use a 2×2 grid on small screens, the import dropzone text and layout are fixed, and the Move content icon uses a valid Dashicons glyph.
* Tools > Move content and Tools > Activity log now match the shared admin design: cards, aligned form controls, 36px buttons, a capped import dropzone and a scrollable preview table. The activity log loads the admin stylesheet and scrolls its table inside the card on mobile instead of widening the page.
* Fixed the Move content preview and undo card buttons touching on mobile: the stacked action buttons now have an 8px gap. The admin asset version is raised to 3.7.0.6 to load the new CSS.
* No settings keys were added or removed. The schema is still 75 keys over 39 modules.

= 3.6.6 =
* Fixed the menu export/import panel printing at the bottom of every wp-admin screen. It now prints once, on the menu management screen, and on the Dashboard only when the active theme registers no menu locations and WordPress refuses that screen.
* Fixed the same panel also printing twice on the menu management screen (once in the page head, once in the footer); it now prints once, in the footer, below the menus table.
* No settings keys were added or removed. The schema is still 75 keys over 39 modules.

= 3.6.5 =
* Plugin Info & Guide tab gained three catalogs: All features (every module grouped like the Settings tab, each with its live On/Off state and option count), Options & settings (every stored option with its type and the value saved right now), and a Developer card (name, email and GitHub). The catalogs are generated from the module registry, so they always match the Settings tab.
* Added developer identity: Akhtar Ali Shekh (web.aliakhtar@gmail.com, github.com/akhtar1985) in the plugin header (Author + Author URI), the readme contributors and the new info-tab card.
* Fixed accordion padding on the settings page: content inside the Details disclosure (facts and fields) no longer touches the border; the info-tab accordions gained top padding; the nested admin-menu picker groups are now styled like the other accordions.
* Flattened the one remaining gradient (the vendored dropdown scrollbar thumb) to a solid bar — the UI is now 100% gradient-free.

= 3.6.4 =
* Softened the whole admin palette (accent, hover, press, ok, warn tones plus new soft-tint tokens) and replaced both linear gradients (shell icon, active module header) with solid soft tints, per owner feedback.
* Completed the code-quality, security and optimization review: strict comparisons everywhere, no dead code, no N+1 queries, cached settings reads, prepared queries, guarded upload reads, fixed REST allowlist, zidan bundle enqueued only on the plugin's own screen.

= 3.6.3 =
* Security patch: removed a redundant maybe_unserialize() call in the duplicate-post routine. WordPress core already deserializes post meta inside get_post_meta(), so the second call was a no-op but opened an unnecessary PHP object-injection surface. No behavior change.
* Security patch: escaped </script> in the JS snippet fallback output path. The primary path uses wp_get_inline_script_tag() (WordPress 6.2+) which is safe; the dead-code fallback now escapes closing script tags so a literal </script> in the body cannot break out. The snippets module remains an intentional admin-only feature.
* No backdoors, missing capability checks, or injection vulnerabilities were found in the audit. All hooks, nonces, capability checks, and module behaviors are unchanged.

= 3.6.2 =
* Renamed the 5 category labels to match the plugin's scope: Content & Taxonomies, Security & Access, Performance & Cleanup, Import / Export & Logs, Admin & Editor Tweaks.
* Added All / Active / Inactive filter bar with live counts alongside the search. Counts update live when a toggle changes. Keyboard: / focuses search, Escape clears it.
* Added a status dot (green=on, muted=off) on each module card title.
* Cleaned up the token system (removed a duplicate self-referencing block). order.css adopts the dark tokens; editor-panel.css adopts shared spacing.

= 3.6.1 =
* Fixed dark-theme visibility: the shell is now dark-themed by default (dark surfaces, light text, vibrant accent) with `color-scheme: dark`, so card headers, the Save Changes button, the sticky save bar and nav pills all have proper contrast on a dark wp-admin scheme.
* Fixed toggle state label overlapping the module title (widened the head column from 56px to 120px).
* Fixed sticky save bar text bleeding through (solid opaque background + z-index 90).
* Fixed search icon overlapping the placeholder text (forced 40px left padding).
* Added visible card header strips with a distinct background and bottom border; description and fields are now in a separate body div.
* Suppressed the menu-transfer footer import box on the settings page so it no longer overlaps the Export / Import tab.

= 3.6.0 =
* Rebuilt the admin UI as a standalone SaaS-style shell. Every plugin admin page renders inside an isolated root container (`#plugin-modern-ui.wpck-admin-shell`) with a scoped CSS reset that overrides default wp-admin styles. No legacy WordPress markup is used anywhere: no `form-table`, no `do_settings_sections()`, no `.postbox`, no `.nav-tab-wrapper`.
* Sticky top header bar with plugin icon + name + version pill, navigation pills (Settings, Export / Import, Plugin Info & Guide), and a Save Changes CTA with an unsaved-changes dot indicator.
* Pill-style tabs with URL hash persistence (`#tab-settings`, `#tab-export-import`, `#tab-info`). Card grid, accordions, and custom 44×24px toggle switches replace every legacy control.
* Export / Import is rebuilt as a 2-column card grid. The Export card gains a ZidanSelect multi-select listing all 39 modules — pick specific modules to export only their keys, or leave empty for a full export. The JSON envelope gains a `modules` field. The Import card uses a ZidanSelect dropzone. The panel is always available (no longer gated by the module toggle).
* ZidanSelect moved to `assets/vendor/zidan-select/` and enqueued strictly on the plugin's admin screen hook. Initialized on every `.wpck-select` element via Vanilla ES6+ JS (zero jQuery), with search, multi-select tags and the dropzone file variant.
* New Plugin Info & Guide tab with documentation accordions: build rules, tools screens, filters and safe-mode constants.
* No settings keys were added or removed. The schema is still 75 keys over 39 modules. The Settings API contract, the nonce flow and the registry/copy single-source-of-truth are unchanged.

= 3.5.1 =
* Fixed a literal `\n` printed on the maintenance page between the stored message and the "due back in N minutes" line.
* Fixed term duplicate silently dropping the image, colour and icon: the META_KEYS constant listed fictitious keys no module writes. It now mirrors the keys the term-fields module writes (`wpck_term_image`, `wpck_term_colour`, `wpck_term_icon`), so a duplicate carries them as the card claims. The same fictitious key was dropped from the content-transfer always-local list.
* Fixed a REST leak in content_restrict: a restricted custom post type's direct GET `/wp/v2/{cpt}/{id}` returned the full payload to an unauthorized caller. The module now hooks `rest_prepare_{name}` for every public type with `show_in_rest`.
* Fixed external links not being processed in full-content feeds: `the_content_feed` is now hooked alongside `the_content`.
* Fixed the saved-list-views filter `wpck_list_presets_types` silently dropping any custom post type it returned, because the allowlist re-checked against the original `post`/`page` constant. A CPT returned by the filter now works as the card claims.
* Fixed uninstall leaving plugin-written data behind: the term-fields term meta, the content-transfer import marker, and the per-user preview/undo transients of the settings export/import, menu transfer and content transfer modules are now removed on plugin deletion. Imported drafts themselves are never touched.
* Fixed two filter docblocks (`wpck_disable_gutenberg_types`, `wpck_revisions_types`) that pointed at the wrong file. Each now has an inline docblock.
* No settings keys were added or removed. The schema is still 75 keys over 39 modules.

= 3.5.0 =
* Added Restrict a post or page by role (N-15). An "Access by role" side meta box on the edit screen of posts, pages and public custom post types lets you pick the roles that may view an item; a visitor who holds none of them sees the excerpt or is sent to the login screen. Administrators always see everything. REST responses and feeds are filtered too.
* The restriction is display-only access control, not encryption. Per-post configuration lives in protected post meta behind a nonce and the type's edit_post capability. The wpck_content_restrict_post_types filter narrows which public types carry the meta box. Turning the module off removes the meta box and stops every front-end filter; uninstall drops both meta keys.
* Redesigned the settings screen: a cooler, more modern palette, a pill-style group nav, and active-module cards that carry a left accent stripe so the ON state is visible without reading the toggle text. The Settings API contract, the nonce flow and the no-JS fallback are unchanged.
* The schema grows from 74 to 75 keys: the one module switch, and nothing else. The module is OFF by default and no existing value moves.
* Ships with the stub-based harness tests/content-restrict-tests.php (66 checks): the registry and schema, the role check, the post filter, the save path, boot hooks, the single-template gate and source-level safety. Auto-discovered by tests/run-all.php. The WordPress-backed run is pending on a host with PHP and WordPress.

= 3.4.0 =
* Redesigned the settings screen and Tools > Move content controls. Every select, switch, checkbox chip group, text field, textarea, number field and file input is now enhanced in place by a vendored zero-dependency form library (ZidanForm 2.6.2, MIT) that ships inside the plugin.
* No outbound HTTP, no CDN: the library files (`plugin-core.css`, `plugin-theme.css`, `zidan-form.js`) live under `assets/vendor/zidan/`. A bridge stylesheet maps the library's tokens onto the wp-admin palette; a bootstrap script scopes init to the settings and Move content screens and wraps it in a try/catch so a failure never breaks the form.
* The native `<input>`, `<select>` and `<textarea>` elements stay in the DOM, keep their names, values and constraint validation, and the form still saves through `options.php`. The Settings API contract, the nonce flow and the dirty-tracking in `admin.js` are unchanged.
* The Tools > Move content import box is a dropzone with a 1 MB guard and a hint line. The two-step import flow (preview via token, then `hash_equals` confirm) is unchanged: the dropzone is UI only, the file still POSTs to the existing handler, and nothing is written before the confirmation.
* No AJAX save endpoint was added. The library's AJAX/remote-select and upload APIs are NOT wired, because a per-field AJAX save would violate the one-settings-row rule and the two-step import preview would be bypassed.
* No settings keys were added, removed or renamed. The schema is still 74 keys over 38 modules. No existing value moves. No module adds a hook until its `enable_{id}` is `1`.
* `node --check` passes on `assets/js/admin.js`, `assets/js/zidan-bootstrap.js` and `assets/vendor/zidan/zidan-form.js`. A live WordPress-backed browser pass is pending on a host with PHP and WordPress.

= 3.3.0 =
* Added move one post or page as a file. Export writes one post or page — its fields, the custom fields a policy allows, and the terms it sits under — to a JSON file; import reads such a file and creates a draft.
* An import never edits or deletes an item that is already here. It always creates a new draft, written by the importing user, and the last import can be thrown away again for six hours from Tools > Move content. Undo deletes only that one draft.
* The author, the published date, the featured image and the comments stay on the site the file came from. A key beginning with an underscore never travels, the site-local keys stay local, nothing is ever unserialised, and a term the receiving site does not have is counted and skipped rather than created.
* The file is read twice: a preview shows what it holds, and nothing is written until the confirmation. Uploads are refused above 1 MB, when the name does not end in `.json`, and when the body is not JSON after a byte order mark.
* The schema grows from 73 to 74 keys: the one module switch, and nothing else. The module is OFF by default and no existing value moves.
* Ships with the unit harness `tests/content-transfer-tests.php` (152 checks): the registry and schema, the meta policy and its filter, the export envelope, every refusal path of the reader, the import and the undo, the file reader and the JSON sniff, the addresses and hooks, and the screen rendered without a fatal. The 152 checks have been verified by source inspection; the WordPress-backed run is pending on a host with PHP and WordPress.

= 3.2.0 =
* Added saved list views. A "Save this view" bar sits above the Posts, Pages and public custom post type lists and records the filters, the search words and the columns on screen as you see them, up to 10 named views per user. Choosing a view opens the same address again; one view can be marked as yours to open by default. Views are kept in your own user account, are never shared with another author, and are removed by uninstall with the rest of the plugin's data.
* Added "Where is this used": a read-only screen under Tools, plus a row action on posts, pages and public custom post types. It answers which navigation menus use an item, which posts link to it or mention a field name, and how many posts hold a value in an ACF field. Every read is a capped, prepared query; the module writes nothing at all.
* The two saved-view columns are read from the list table and the Screen Options panel, because recent WordPress no longer keeps that state in the script global older builds used. A view saved on WordPress 7.2 now carries its columns, and applying it shows them again without a reload.
* The schema grows from 70 to 73 keys: the two modules' switches, the role list for saved views, and nothing else. Both modules are OFF by default and no existing value moves.
* Tested on WordPress 7.2 with PHP 8.2.29 in a signed-in browser: save, apply, default, overwrite and delete were driven through the real screen at 1280px and 375px, and the Tools lookups and the row action were driven on live content (`docs/TESTING.md` sections 64 and 65).

= 3.1.0 =
* Added menu export and import. Export writes one navigation menu, its items, their order and their children to a JSON file; import builds a new menu from such a file.
* An import never edits or deletes a menu that is already here. It always creates a new menu with a dated name, and the last import can be deleted again for six hours.
* The file is read twice: a preview says what would be created, and nothing is written until the confirmation. A menu item that points at a page this site does not have is skipped and counted, and the item under it moves up a level rather than dangling.
* The import box sits in the admin footer of every screen, and the export link next to core's Delete on the menus screen. WordPress refuses that screen on a theme that registers no menu locations, which is why the box is in the footer.
* An import does not assign the new menu to a theme location; on a site whose theme registers menus, that is still one manual step.

= 3.0.0 =
* Added per-page CSS and JavaScript: the CSS body has its own placement (head or footer) and the JS body its own (head, body or footer), so one body no longer forces the other.
* Added one page allowlist that decides whether the bodies load at all. A line can name an ID (`id:12`), a slug (`slug:contact`), a post type (`type:page`), a whole taxonomy (`taxonomy:category`) or one term (`term:category/books`); up to 50 lines of 120 characters, and an empty list means every page.
* The list describes front-end pages only. Admin screens show the CSS in the admin head and the JS in the admin footer, whatever the front-end placement is, and the list never narrows them.
* The bodies still live in `wpck_snippets` with autoload off and are read when they print, so a second settings load in one request prints the current bodies rather than the first ones.
* A body prints once per request. `define( 'WPCK_DISABLE_SNIPPETS', true );` still turns every snippet off, and the bodies are filterable with `wpck_custom_css_snippet` and `wpck_custom_js_snippet`.
* Unit harness now has 54 checks in the snippet file and 712 across 15 files; PHPCS has 0 errors. The schema has 69 keys and 34 modules.
= 2.9.0 =
* Added an opt-in maintenance and coming-soon module: front-end requests get a 503 with Retry-After and a short plain page built from your own text, while wp-login.php, wp-admin, REST, cron, XML-RPC, admin-ajax, embeds, robots.txt and 404s keep their own answer.
* Administrators always get through, the roles you tick also get through, and define( 'WPCK_DISABLE_MAINTENANCE', true ); in wp-config.php turns the page off without touching the settings, so an administrator cannot lock themselves out.
* The message is kept HTML run through wp_kses_post; the heading is plain text; both are filterable with wpck_maintenance_title and wpck_maintenance_message. No new stylesheet or script is loaded.
* Unit harness now has 179 checks, the hook guard 130, the term fields 17, the term editor 38, the lockout 16, the term merge 39, the term duplicate 39, the change type 51 and the new maintenance 48; the schema has 66 keys and PHPCS is clean in 49 PHP files.
= 2.8.0 =
* Added an opt-in change-type module: a Change type row action on posts, pages and public custom post types, plus one bulk action per target type, moves an item with core's wp_update_post instead of copying it.
* The item keeps its ID, content, fields, author, comments and permalink setup; the confirmation screen names it and shows, for each target, the terms that would be removed because the new type does not have that taxonomy.
* Core keeps the terms of a taxonomy the new type lacks, so the module removes those relationships with wp_remove_object_terms and reports the count; a post moved to a page keeps neither categories nor tags, and a page's parent is dropped when it becomes a post.
* The handler needs a nonce bound to the item and edit_post plus create_posts in the target; the bulk path runs inside core's own bulk screen and re-checks every item.
* Unit harness now has 169 checks, the hook guard 120, the term fields 17, the term editor 38, the lockout 16, the term merge 39, the term duplicate 39 and the new change type 51; the schema has 61 keys and PHPCS is clean in 48 files.
= 2.7.0 =
* Added an opt-in duplicate module for the Categories list and any public hierarchical taxonomy: a Duplicate action copies the term's name, slug, parent, description and the plugin's term meta, and files the source's items under the copy as well instead of moving them.
* The copy is made by core's wp_insert_term, so the slug stays unique; the source is never changed, and the confirmation page is a dry run that names the copy before it exists.
* Assigning items elsewhere is core's bulk edit and moving them is the merge module from 2.6.0; this module adds nothing else to the flow. The default category cannot be duplicated.
* Unit harness now has 169 checks, the hook guard 120, the term fields 17, the term editor 38, the lockout 16, the term merge 39 and the new term duplicate 39; the schema has 60 keys and PHPCS is clean in 47 files.
= 2.6.0 =
* Added an opt-in merge module for the Categories list: a Merge into action moves every post filed under one category to another, after a dry-run preview that counts the posts and names the first ten.
* The move runs in batches, keeps each post's other terms, refuses a term that is the site default or uncategorized, refuses a term that still has children, and deletes the source only when every post moved.
* Unit harness now has 166 checks, the hook guard 117, the term editor 38, the lockout 16 and the new term merge 38; the schema has 59 keys and PHPCS is clean in 45 files.

= 2.5.0 =
* Added an opt-in rich-text term description module: the edit screen of categories, tags and public custom taxonomies uses the standard WordPress editor instead of a plain box, and the value is still the term description column, so themes keep working.
* A user who turned the visual editor off in their profile still gets the plain box, and turning the module off restores it without losing stored HTML.
* Core still filters term descriptions, so inline tags survive and paragraphs, lists and quotes are removed when a term is saved; the editor hint says so. The add form keeps the plain box.
* Unit harness now has 163 checks, the hook guard 114 and the term editor 38; the schema has 58 keys and PHPCS is clean in 44 files.

= 2.4.0 =
* Added an opt-in term fields module: an image from the media library, a hex colour and a fixed Dashicon picker on the add and edit forms of public taxonomies, stored as term meta with nonce and capability checks.
* The front end is unchanged and the module prints no markup; turning it off keeps the stored term meta.
* Unit harness now has 160 checks, the hook guard 111 and the term fields 17; the schema has 57 keys and PHPCS is clean in 43 files.
= 2.3.0 =
* Added Featured image and Template columns to the native lists, with a Template fallback for an unregistered saved template.
* Added an opt-in publish guard under Post Manager: a newly published item stays a draft while a required ACF field is empty, with a notice naming the field. The editor checklist still advises rather than disabling Gutenberg.
* Fixed the shared ACF reader skipping every field group registered in PHP, which also affected columns, filters and the checklist.
* Added admin-menu renaming and top-level reordering for the roles already selected for hiding, with the core menu restored when the fields are empty or the module is off.
* Unit harness now has 157 checks, the hook guard 106, the publish guard 20, admin menu 14, list columns 22, lockout 16, upgrade 17 and 7 package checks; PHPCS and PHPCompatibilityWP are clean in 42 files.

= 2.2.0 =
* Fixed type-corrupted defaults and repaired the stored legacy login slug and snippet bodies without touching unrelated settings.
* Added a shared duplicate service; the native post/page duplicate actions no longer fatal and copy meta, terms and featured-image meta. Both manager toggles register the same service.
* Restored the Export/Import panel, excluded `login_slug` from exports, preserved omitted settings on partial import, and added 1 MB/MIME/extension guards.
* Retired the custom Post/Page Manager screens and their separate queries/tables. The core Posts/Pages lists now provide search, status counts, select-all, screen options, Quick Edit, hierarchy and duplicate actions; the old manager URLs redirect to `edit.php`.
* Added typed native ACF columns (up to four) to the core Posts/Pages lists when the Post or Page Manager is enabled. Text-like fields, select/radio/checkbox, true/false, colour, date, image/file, link, post object, relationship, taxonomy and user fields render as readable summaries with `+N more`; nothing is printed as an array or JSON. On ACF Pro, repeater and flexible content fields show a row or layout count, and gallery fields show their first thumbnail.
* Added a read-only Publishing checklist to the block editor and a matching classic meta box: title/content/excerpt/featured image/taxonomy checks, word count, last-saved time, required-ACF status and a duplicate link.
* Unit harness now has 151 checks, the hook guard 103, the lockout harness 16, the upgrade harness 17 and 7 package checks; PHPCS and PHPCompatibilityWP are clean in 42 files. The full module matrix (M1 to M23) was rerun and all rows now have a passing exit test; the last blocked rows (A7, O9, I20, M8) were closed in a signed-in browser.
* Login protection now stores its own limits: failed attempts and lockout length per address and account, and per address across accounts. The old numbers are the defaults and the existing filters still override them.
* Added an opt-in activity log: ten event types in one table created on demand, trimmed by age and row count on write (no cron), readable and clearable at Tools > Activity log behind `manage_options` and a nonce, with a privacy exporter, eraser and policy text.
* Fixed a cleared required ACF field reading as complete in the editor checklist, hid the comment leftovers the dashboard still showed with comments disabled, and made the import preview, drag ordering and Quick Edit save run end to end in a browser.

= 2.1.0 =
* Closed six roadmap gaps: CPT row and bulk duplication; drag ordering with a Sort Order screen and a `menu_order`/term writer; sortable Order and Quick Edit; admin-bar notice drawer; per-role admin-menu item picker; Page Manager drag handles.
* Fixed the front-end term sort clause so it emits a complete ORDER BY statement instead of invalid SQL.
* Rebuilt the settings screen with cards, group tabs, live search, accessible switches, role chips, a sticky save bar and a no-JS fallback. The schema has 46 keys.
* Custom login slug is now a stored setting. Exact path matching and redirect encoding were fixed.
* CSS and JS snippets now store code and output location. The existing snippet filters still apply. JS output is escaped so a closing script tag cannot break out.
* Export/import: fixed Windows temporary-path handling; import now shows a success notice.
* Unit harness expanded to 122 checks. All source and live files are byte-identical. PHPCS (WordPress-Core, WordPress-Extra, WordPress-Docs) is clean: 0 errors and 0 warnings across 37 PHP files; PHPCompatibilityWP is clean for PHP 7.4 to 8.3.

= 1.2.0 =
* Roles field type; dashboard widgets, admin menu visibility and revisions per post type.
* Duplicate navigation menus, list table columns and JSON settings export/import.

= 1.1.0 =
* XML-RPC and pingback control, front-end head cleanup, file editor lock, external links in a new tab.
* Duplicate as a bulk action and in the classic editor.
* Ten modules, all OFF by default.

= 1.0.0 =
* First release of the rebuilt plugin.
* Six modules, all OFF by default.
* Settings API with a whitelisted schema and strict casting.