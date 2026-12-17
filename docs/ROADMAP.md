# WP CoreKit: Roadmap (the plan)

This is the plan the AI agent works from. The working defect/priority list is [`GAP-SHORTLIST.md`](GAP-SHORTLIST.md); this roadmap records scope, not proof that every item is defect-free.

Each item has one status:

- **Built:** code exists in this folder and passes the static checks. Live tests are NOT TESTED until `docs/TESTING.md` rows are PASS.
- **Done:** built, and every live test row for it is PASS with evidence recorded.
- **Planned:** approved in principle. Needs a short design note before code.
- **Needs decision:** blocked on an owner decision, listed in the Decisions section.
- **Not planned:** excluded. Only the owner can move an item out of this state.

Current version: **3.6.5**. Status as of this file: all 39 modules are built and lint-clean, the Plugin Info & Guide tab carries full feature and options catalogs generated from the registry plus a developer card, accordion content on the settings page is padded, saved list views keep the filters, search words and columns of a list on the user's own account, the reference finder answers menu, link and field lookups read-only, a single post or page moves between sites as a JSON file and arrives as a draft, and a post or page can be restricted to one or more roles with excerpt or login-redirect for other visitors. The suite counts 20 harnesses and 1221 checks (was 19 and 1155 at 3.4.0; the content-restrict harness adds the 66); the 3.2.0 pass of the 18 older harnesses was green, and the newer harnesses have been verified by source inspection but their WordPress-backed runs are pending on a host with PHP and WordPress (`TESTING.md` row B10). Plus `php -l` on 56 files and `node --check` on 8 scripts (`tests/run-tests.ps1`); PHPCS is not installed on this machine, so the standards rows are BLOCKED rather than passed (`TESTING.md` section 66). The 3.1.0 release package passed its seven checks (the 2.8.0 package is in `TESTING.md` section 57, the 2.9.0 package in section 59 and the 3.0.0 package in section 61) (`TESTING.md` section 61). The ZIP is a build artifact and is not part of the repository. Corrective work is tracked in `GAP-SHORTLIST.md`, which is the live list; closed there since 2026-12-05 are the P0 defaults repair, the shared duplicate service, the export/import panel and its upload guards, the order and Quick Edit safety rules, the REST allowlist, the login route, the dashboard cleanup, the Admin Menu role picker and the settings screen. The settings screen was re-measured on 2026-12-06 in a headless browser at 375px and 1280px (`TESTING.md` section 26): no horizontal overflow, 5.53:1 body text, facts behind the disclosure on rows that have settings, and save/discard disabled until something changes. Item 13 (audit log) is built and closed on 2026-12-06 with decision D1. Item 14 (SMTP mailer and email log) was declined by the owner on 2026-12-06 and is Not planned, so no email log will be added. Item 2's last unmeasured gesture was measured the same day: a trusted pointer drag on Tools > Sort Order moved a row, saved, survived a reload and was dragged back (`TESTING.md` section 40). The keyboard-only traversal and the in-product pass inside `wp-admin` were both run on 2026-12-06 in a signed-in browser (`TESTING.md` section 27): every control is reachable and operable from the keyboard, the screen renders at the site's own width with no horizontal overflow and 27 module rows, and five defects were found and fixed. What still needs a second person is a non-administrator who can edit posts (F8, E11).

## Decisions taken for this plan

These are assumptions made where the owner did not answer. Change them here if they are wrong.

| # | Question | Assumption used | Effect |
|---|---|---|---|
| D1 | Where do audit and email logs store data? | One table the plugin owns, `{$wpdb->prefix}wpck_log`, created on demand by the module that writes to it, capped by rows and by age, and trimmed on write instead of by cron. Settings stay in `wpck_settings`. Both logs would have shared the table: the email log would have added its own action names rather than a second table. | Closed 2026-12-06 for item 13 (`TESTING.md` section 39). The owner declined item 14 the same day, so the email half is unused and the table holds activity rows only. |
| D2 | Allow PHP code snippets? | No. CSS and JS snippets only. | Item 15 covers CSS and JS only. |
| D3 | Which milestone is first? | 1.1, the low-risk set. | Items in 1.1 below. |
| D4 | How should the dashboard stop showing comment leftovers when comments are disabled (P2-10)? | Display-only: an inline style on the dashboard, only while the module is on, hides the Activity widget's comment block and the At a Glance comment counts. The comment rows stay in the page and the queries are untouched. | Closed 2026-12-06; `TESTING.md` section 37. A core markup change would turn the rule into a no-op, not a break. |

## Item status (the owner's full list)

| # | Item | Milestone | Status |
|---|---|---|---|
| 1 | Duplicate post, page and CPT (row, bulk, editor) | 1.0 row action; 1.1 bulk and editor | Built; P0-2 shared service fixed M20. Row, bulk and classic-editor duplicates all pass (D7 to D10); the classic Duplicate link was clicked on post 2459 and opened its copy. The block panel's own duplicate button stays NOT TESTED (NL9): the headless browser did not mount the block editor, and the failure was reproduced with this plugin's manager modules off (`TESTING.md` section 40). |
| 2 | Drag-and-drop ordering for pages, CPTs and taxonomies | 2.0 | Done 2026-12-06; scoped live PASS. P2-8 fixed: the front-end order is no longer written into a query that brought its own order, and the override is filterable (`TESTING.md` section 28). B2 fixed: a save stays inside the list it was given, so a partial list keeps the positions its own items hold, a list whose items share a position is refused instead of duplicating, and the screen says when it lists only the first 500 items. The missing gesture is now measured: a trusted pointer drag moved post 1008, the save wrote 1..21 and said `21 items saved.`, the order survived a reload and a second drag restored it (`TESTING.md` section 40). |
| 3 | Duplicate navigation menus and items | 1.2 | Done. |
| 4 | External links open in a new tab | 1.1 | Built |
| 5 | List table columns and quick edit | 1.2 | Built; typed native ACF columns added to the core Posts/Pages lists on 2026-12-05 (every eligible field registered, four visible by default, the rest in Screen Options; ACF choice fields as list filters on 2026-12-06; filterable list and order). Quick Edit without JS no longer resets the order (B3 fixed 2026-12-06: the field carries a marker only the list script sets, and `0` stays a valid deliberate value). CPT settings no-op (B10) remains. |
| 6 | Revision limit per post type | 1.0 global limit; 1.2 per type | Built for post/page. CPT fields are rendered but their dynamic keys are not read (B10), so the per-type CPT claim is not true. |
| 7 | Disable XML-RPC and pingbacks | 1.1 | Built |
| 8 | Clean up front-end head | 1.1 | Built |
| 9 | Notice drawer and dashboard widgets per role | 1.2 | Built; scoped live PASS. Role-gated dashboard widget hiding and admin-bar notice drawer. |
| 10 | Admin menu visibility per role | 1.2 | Built; scoped live PASS. Per-role top-level and submenu item picker; display-only hiding. |
| 11 | Custom login slug and login protection | 1.3 | Done 2026-12-06. Custom slug redirects direct GETs (login POSTs stay allowed for core form compatibility, which the card states), and only the exact login path is served, so a nested path 404s (`TESTING.md` section 22). B6 fixed: failures are counted per address and account with a short address-wide backoff, a successful sign-in clears the count, a locked client is refused even with the right password, and uninstall deletes the transients (`TESTING.md` section 16). The last open point closed the same day: the four lockout numbers are schema keys on the card, with the old values as defaults and the filters still winning (`TESTING.md` section 41). |
| 12 | Disable file editor | 1.1 | Built |
| 13 | Audit log | 1.3 | Done 2026-12-06. One opt-in module, one table created on first boot, ten event types (settings keys, sign-ins, failed sign-ins, trashed and deleted content, plugin activation and deactivation, user creation and deletion, log cleared), readable and clearable at Tools > Activity log behind `manage_options` and a nonce. Retention and row cap trim on write; no cron. A privacy exporter, eraser and policy text cover the stored IP addresses. Uninstall drops the table on every site. Evidence: `TESTING.md` section 39. |
| 14 | SMTP mailer and email log | 1.3 | **Not planned** (owner decision, 2026-12-06). The owner declined the feature. No code, setting, table column or wp-config constant was added; D1's email half stays unused and the activity log keeps the table. |
| 15 | Snippets (CSS and JS) | 1.3 | Done 2026-12-09. Built 2026-12-06 with B1 and B4 closed; N-10 added per-body placement (CSS head/footer, JS head/body/footer) and a page allowlist (`TESTING.md` section 60). |
| 16 | Export and import settings (JSON) | 1.2 | Built 2026-12-06: versioned envelope with the plugin name and layout version, newer layouts refused, the old bare file still accepted, two-step confirmation with a comparison table, an explicit reset mode, and a six-hour undo copy (`TESTING.md` section 17). The panel was then driven in a signed-in browser on 2026-12-06: the export control downloaded a 1767-byte file with 45 keys and `login_slug` excluded, and the import form refused a wrong extension without touching the option (`TESTING.md` section 29.5). |
| 17 | Post manager like Shopify, with ACF support | 2.0 | Partial; the custom manager was retired. The core Posts list now supplies search, views/counts, select-all, screen options, Quick Edit and duplicate actions, with typed ACF columns, four visible by default and the rest in Screen Options, plus ACF choice-field filters above the list. Complex ACF field types were closed under P1-8 on 2026-12-05 and the filters followed on 2026-12-06. |
| 18 | REST API restriction | 2.1 | Built 2026-12-06: fixed public read list, root route refused, documented `wpck_public_rest_routes` filter, no user-editable allowlist by design (`TESTING.md` section 20, `SECURITY.md`). |
| 19 | Disable self-pingbacks | 2.1 | Done. |
| 20 | Remove Dashboard welcome panel | 2.1 | Done. |
| 21 | Shopify-style Page Manager | 2.1 | Built; scoped live PASS. The standard Pages hierarchy is now the manager (search, views, select-all, screen options, Quick Edit); the old URL redirects to `edit.php?post_type=page`, re-checked in a signed-in browser on 2026-12-06. Typed ACF columns now cover the field types ACF free ships: complex values are summarised in the cell instead of being dumped (P1-8, closed 2026-12-05), four columns are visible by default and the rest wait in Screen Options, and ACF choice fields became list filters on 2026-12-06. |

Also built in 1.0.0: disable comments, revisions limit, Heartbeat control, emoji removal, admin bar on the front end.

## Milestone 1.1: low-risk set (built)

No new storage. All changes are removals or filters that can be turned off.

- **XML-RPC and pingbacks (7):** blocks xmlrpc.php, stops pingbacks, removes the X-Pingback header.
- **Head cleanup (8):** removes generator, wlwmanifest, RSD, shortlink and adjacent-post links; hides the generator in feeds.
- **File editor (12):** denies `edit_themes`, `edit_plugins` and `edit_files` to all users; hides the editor menu links.
- **External links (4):** adds `target="_blank"` and `rel="noopener noreferrer"` to off-site links in post content, using `WP_HTML_Tag_Processor`.
- **Duplicate extras (1):** bulk action on posts and pages, and a Duplicate link in the classic editor Publish box.

## Milestone 1.2: lists, menus, roles (built)

- Roles field type in the settings schema (multi-select of roles). Needed by items 9 and 10.
- **Dashboard (9):** hide Quick Draft, WordPress Events and News, and Site Health for the chosen roles. Widgets are removed for display only. An admin-bar notice drawer collects the remaining notices for the chosen roles, with a count badge, toggle, focus handling and Escape/outside close.
- **Admin menu (10):** a per-role item picker hides selected top-level and submenu targets through `admin_menu_items`, and the same roles can rename top-level items and move them to the front with `admin_menu_renames`/`admin_menu_order` (ENH-3, `docs/TESTING.md` section 46). Changes are per request; capabilities are not removed. Direct URLs still check capabilities.
- **Revisions per type (6):** disable revisions for chosen post types. Uses `wp_revisions_to_keep` with the post passed in.
- **List columns (5):** ID, word count, last modified and sortable Order, plus a Featured image thumbnail on every enabled list and a Template column on post types that support `page-attributes` (ENH-1, `docs/TESTING.md` section 44). Opt-in per type; the settings screen stores post and page, and a custom post type joins through `wpck_list_columns_types` (the block editor and revision modules have matching filters). The Quick Edit Order field saves through a nonce- and capability-checked handler. Cheap queries only.
- **Duplicate navigation menus (3):** copy a menu and its items. Menu items are copied in order with their parent links.
- **Export and import (16):** JSON file in a header (plugin name, plugin version, layout version, time, excluded keys), schema-validated on import, nonce and capability checked. Reading a file writes nothing: the comparison lists the settings that change, the reset mode names what else it would put back, and the previous bytes can be restored for six hours. The panel renders, export excludes `login_slug`, and a partial import preserves omitted settings. Old bare files still import. HTTP submission untested (no administrator login).

## Milestone 1.3: security and logs (built; item 14 declined)

- **Login slug and protection (11):** optional custom login slug. Requires a recovery method first: a `wp-config.php` constant that restores `wp-login.php` and is documented. Failed-login lockout counted per address and account (with an address-wide backoff for spraying), transients only, cleared on a successful sign-in. Direct `wp-login.php` GETs redirect to the slug; login POSTs are accepted for core form compatibility.
- **SMTP (14):** declined by the owner on 2026-12-06. Not built, not planned, no settings keys reserved for it.
- **Snippets (15):** CSS and JS only. Bodies live in `wpck_snippets` (autoload off) and are read only when they can be printed; the settings option keeps the location and the flags. Output only where the location setting says, at the placement each body names, and only on pages the allowlist matches (an empty list means every page). Safe mode: a `wp-config.php` constant that turns all snippets off. No query-string bypass.
- **Audit log (13):** opt-in, one table, ten recorded event types, trimmed by age and row cap on write, read and cleared under Tools > Activity log, with a privacy exporter, eraser and policy text. Evidence: `TESTING.md` section 39.
- **Email log (14):** declined with the SMTP mailer. The activity log remains the table's only writer.

## Milestone 2.0: post manager (built)

- **Menu order sorting (2):** orders enabled post types by `menu_order` on the front-end main query and enabled taxonomies through `wpck_order` term meta. The Sort Order screen supports drag handles and up/down buttons, saving through one authenticated AJAX endpoint. It is opt-in through `wpck_drag_order_post_types` and `wpck_drag_order_taxonomies`.
- **Native manager (17/21):** the custom `WP_Query`/`<table>` screens were removed. The core Posts/Pages lists provide search, status counts, select-all, screen options, Quick Edit, page hierarchy and bulk actions. The retired URLs redirect to `edit.php`; manager toggles only add duplicate actions.
- **ACF support (17/21):** detect ACF by its functions. Never require it. Copy ACF fields in duplicate by copying meta as-is. Show up to four typed ACF columns only when ACF is active; image, link, relationship, taxonomy and user render as summaries (P1-8 closed 2026-12-05).
- **Publishing checklist (17/21):** a read-only checklist in the block and classic editors, with required ACF rows and one completion count. An opt-in `enforce_required_fields` adds a server-side guard that keeps a newly published post as a draft while a required field is empty and shows a notice naming it (ENH-2, `docs/TESTING.md` section 45); the editor panel still does not disable Gutenberg's publish button.
- **Responsive admin layout (17/21):** core list tables and controls adapt at narrow widths (including 375px mobile viewports); the plugin no longer ships a second responsive list layout.

## Milestone 2.1: admin experience and hardening (built)

- **REST API restriction (18):** refuses logged-out REST requests outside a fixed public read list - oEmbed and the core posts, pages, media, search, types, taxonomies, categories, tags and block-types reads. The route index at `/` is refused, because it maps every registered route. The list is extendable only by the `wpck_public_rest_routes` filter in code; there is no allowlist setting, because a free-text entry could open a write route to the public. Matching stops at a path boundary, so an allowed prefix cannot authorise a sibling. See `TESTING.md` section 20.
- **Self-pingbacks (19):** removes the site's own URL from pingback targets.
- **Welcome panel (20):** removes the dashboard welcome panel on `wp_dashboard_setup` at priority 999.
- **Page manager (21):** the native Pages list supplies search, status counts, select-all, screen options, Quick Edit, hierarchy and duplicate actions. The custom screen was retired and its URL redirects to `edit.php`; page hierarchy replaces the old drag handles there. Drag ordering for pages remains on the Sort Order screen and applies only when the page type is enabled for it.

## Milestone 2.2: term fields (built)

- **Term image, colour and icon (N-01):** an opt-in module adds an image from the core media library, a hex colour with a native picker, and a fixed Dashicon allowlist to the add and edit forms of public taxonomies. Values are stored as term meta (`wpck_term_image`, `wpck_term_colour`, `wpck_term_icon`) behind the `wpck_save_term` nonce and the taxonomy's `manage_terms` capability. Invalid values delete the key, missing inputs leave it alone, and the front end prints nothing; a theme calls `get_term_meta()` when it wants to show them. The form scope is filterable with `wpck_term_fields_taxonomies`. Evidence: `TESTING.md` section 48.

## Milestone 2.3: rich-text term description (built)

- **Rich-text term description (N-02):** an opt-in module replaces the plain Description box on the edit screen of public taxonomies with the core editor, and keeps posting into `term.description`, so themes and the archive description are unchanged. Core's own row is hidden by one inline style and removed by `assets/js/term-editor.js`; nothing buffers the page. The term is read back with the `raw` context so the editor does not escape markup twice. A user without the visual editor, or without the taxonomy's `manage_terms` capability, sees the untouched core form. Core's `wp_filter_kses` on term descriptions still removes block markup, and the editor hint says so. Evidence: `TESTING.md` section 50.

## Milestone 2.4: term merge (built)

- **Merge categories and move their posts (N-03):** an opt-in module adds a `Merge into…` row action to the Categories list. It opens a dry-run preview that names both terms and counts the posts that would move, and only the confirm form, which carries a nonce for that exact pair and requires `manage_categories`, writes anything. Posts move in batches of 50 through `wp_set_post_terms()`, keeping their other terms, and the source term is deleted only when every post moved. Self, cross-taxonomy, the site default, `uncategorized`, a term that still has children and the last term of its taxonomy are all refused, and the refusal is checked again at commit. Built and verified in `TESTING.md` section 52.

## Milestone 2.5: term duplicate (built)

- **Duplicate categories and tags (N-04):** an opt-in module adds a `Duplicate` row action to the list screen of public hierarchical taxonomies. It opens a dry-run confirmation that names the copy, and only the confirm form, which carries a nonce for that exact term and requires `edit_terms`, writes anything. The copy is made by `wp_insert_term()`, so core keeps the slug unique and a second click on a taken name is refused as `term_exists`; the parent, description and the plugin's term meta are copied, and the source's items are added to the copy as well, so the source keeps everything. Moving items is N-03 and assigning them is core's bulk edit, so nothing else was added. The default category is refused. Built and verified in `TESTING.md` section 54.

## Milestone 2.6: change post type (built)

- **Change post type (N-05):** an opt-in module adds a `Change type` row action to the list of posts, pages and every public post type that has one, plus one bulk action per target type. The change is a single `wp_update_post()` of the `post_type`, so the item keeps its ID, content, fields, author, comments and permalink setup; a confirmation screen names the item and, per target, the terms that would be removed. Core does **not** remove terms of a taxonomy the new type lacks, so the module removes those relationships itself and reports the count. A page moved to a post loses its parent, because a post is not hierarchical. Evidence: `TESTING.md` section 56.

## Milestone 2.7: saved list views (built)

- **Saved list filters and columns per user (N-12, first half):** an opt-in module prints a bar above the Posts, Pages and public custom post type lists. "Save this view" records the filters, the search words and the visible columns exactly as the list shows them, up to 10 named views, in one `wpck_views` key on the user's own account. Apply reopens that address, one view can be the default, a view can be overwritten in place, and deleting the default hands it to the next view. Nothing is shared between authors, nothing prints on the front end, and every write goes through one `admin_post` handler behind a nonce and a role check (`list_presets_roles`; administrators may always keep views). On WordPress 7.2 the columns come from the list table and the Screen Options panel, because the script global older builds used is gone. Evidence: `TESTING.md` section 64.

## Milestone 2.8: where is this used (built)

- **Reference finder (N-12, second half):** an opt-in module adds Tools > Where is this used and a `Used by` row action on public post type lists. It answers which navigation menus use a page, post or custom link, which posts link to an item or mention a field name, and how many posts hold a value in an ACF field. Four prepared, capped reads per lookup, `manage_options`, and no storage of any kind, so turning it off leaves nothing to clean. It calls core's `get_nav_menu_locations()`: the `wp_`-prefixed name some drafts use does not exist and fatals the screen on WordPress 7.2. Evidence: `TESTING.md` section 65.

## Milestone 2.9: move one post or page as a file (built)

- **Single post/page export and import (N-13):** an opt-in module moves one post or page between sites as a JSON file. Export adds an "Export (JSON)" row action to every editable row of posts, pages and public custom post types, and a picker on Tools > Move content; the download is a versioned envelope carrying the post fields, the custom fields a policy allows, the terms as slugs per taxonomy, and a `left_out` count of what stayed behind (author, date, featured image, comments). Import is two steps — read the file and see what it holds, then confirm — and nothing is written before the confirmation; the apply step compares its token with `hash_equals()`. An import never edits or deletes an existing row: it creates a new draft through `wp_insert_post`, written by the importing user, and the last import can be thrown away again for six hours, undo deleting only that one draft (proven by a `_wpck_content_import` marker matched against the transient). The meta policy mirrors `WPCK_Duplicator::SKIP_META`: a key beginning with an underscore never travels, site-local keys stay local, a key is refused unless it matches `^[a-zA-Z0-9][a-zA-Z0-9_-]{0,127}$`, and `wpck_content_transfer_may_carry` lets a site block one more. Nothing is ever unserialised, and a term is never created by an import — a slug this site does not have is counted and skipped. Upload guards mirror the menu and settings importers: 1 MB cap, `.json` name, a JSON sniff past a byte order mark. Capability checks gate every step (`edit_post` to export, the type's `create_posts` to import, `delete_post` to undo), and the screen is not reachable without the import right. Evidence: `tests/content-transfer-tests.php` (152 checks).

## Milestone 2.10: restrict a post or page by role (built)

- **Per-post role restriction (N-15):** an opt-in module adds an "Access by role" side meta box to the edit screen of posts, pages and public custom post types. Pick the roles that may view an item, and choose what others see: the excerpt, or the login screen. Per-post configuration lives in protected post meta (`_wpck_restrict_roles`, `_wpck_restrict_mode`) behind a nonce and the type's `edit_post` capability. On the front end, `the_posts` removes restricted items the current viewer may not see (covers the main query, feeds and REST collections that go through WP_Query); `template_redirect` shows the excerpt or sends to login on a single restricted post; `rest_prepare_post`/`rest_prepare_page` return a 403 for a single restricted item an unauthorized caller fetches directly. Administrators always pass; a logged-out visitor fails any restricted post. The restriction is display-only access control, not encryption — the card's risk note says so. The `wpck_content_restrict_post_types` filter narrows which public types carry the meta box. Turning the module off removes the meta box and stops every front-end filter; uninstall drops both meta keys. Evidence: `tests/content-restrict-tests.php` (66 checks).

## Not planned (removed from the earlier roadmap)

These need owner approval and a separate design before they can return:

- Standalone SVG upload
- Arbitrary PHP, CSS or JS execution (PHP snippets, see D2)
- Hooks inspector, shortcode builder, custom post type builder
- Redirect manager and broken-link checker
- Dedicated media management
- User switching (needs its own threat model)
- Cron management (needs its own reliability review)
- SMTP mailer and email log (owner declined 2026-12-06; the activity log keeps the storage it would have shared)
- Visual template manager (a separate project)

## Version policy

- **Patch (1.1.x):** fixes only. No new settings keys.
- **Minor (1.x.0):** a new module or setting. Defaults keep current behaviour.
- **Major (x.0.0):** changes stored data or removes a setting. Needs a migration.

## Build order rule

Only one milestone is active at a time. Do not start the next milestone until the current one is Done, meaning every test row for it is PASS, with evidence.

