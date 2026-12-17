# WP CoreKit — New Gap Backlog and Build Plan (Dec 2026 owner list)

**Version at review:** 2.2.0 · WordPress 7.1.5 · PHP 8.2.29 (runtime) / 7.4 (floor) · ACF free 6.8.12
**Date:** 2026-12-07
**Source:** the owner's "WordPress Admin Gap Features" list (Dec 6, 2026 · @akhtar), cross-verified against the code. **Media items are excluded as instructed.**
**Relationship to other files:** [`GAP-SHORTLIST.md`](GAP-SHORTLIST.md) stays the live defect file (P0/P1/P2). [`ROADMAP.md`](ROADMAP.md) stays the single plan of record. **This file is the new-feature backlog only**: an item here graduates into `ROADMAP.md` as an approved milestone before any code is written. It is not a defect queue and does not create a competing priority scheme.

> Nothing in this file is Built or Done. An item is Done only when `ADDING-A-MODULE.md` was followed and its rows are PASS in [`TESTING.md`](TESTING.md). ⭐ marks the owner's priority.

---

## 0. Build rules every item must obey (from the project's own docs/skill)

Non-negotiable, from `SKILL.md`, `ARCHITECTURE.md`, `SECURITY.md`:

- **Shared hosting.** No plugin cron events, no outbound HTTP, no Composer/Node in the plugin, no build step. No second custom table unless a decision is recorded in `ROADMAP.md` first — the activity log's `wpck_log` is the only table today.
- **OFF by default.** A module adds no hook until its `enable_{id}` is `1`.
- **One source of truth.** Module, fields and file path live only in `WPCK_Registry::all()`. Labels/Dashicons/groups live only in `WPCK_Admin::copy()`. No `__()` while building the schema.
- **One settings row.** `wpck_settings` (autoloaded) plus `wpck_snippets` (autoload off). Modules never call `update_option()`; only the Settings API and the import handler write.
- **No front-end CSS/JS enqueues** except an opt-in module that genuinely needs them (`snippets`, the `external-links` markup filter). A front-end feature here changes markup, not asset loading.
- **Request data is untrusted.** Read `$_GET`/`$_POST` only inside a handler that checks a nonce **and** a capability; cast IDs with `absint( wp_unslash() )`. A nonce is not authorisation.
- **Escape at output** with `esc_html` / `esc_attr` / `esc_url` / `wp_kses_post` by context.
- **No dangerous functions.** No `eval`, no `unserialize()` on request data, no `include` built from input, no `@` suppression.
- **PHP 7.4 syntax only.** Prefer a new key on an existing module and a `copy()` entry over a brand-new field type (a new type needs a matching branch in `WPCK_Settings::cast()`).
- **Honest testing.** Default every row to NOT TESTED; PASS only what was run. Check `debug.log` after enabling a module — a new notice is that row's FAIL.

**Env caution:** the `wp-corekit-dev` skill names the test site `http://localhost/wordpress`; recent sessions and the live-debugging skill used `E:\sitepath\app\public` (`http://acf-advance.local`). Confirm the real root before the first live run of any item. Work only on the local site; never deploy/push.

**Legend:** ✅ built · ⚠️ partial · ❌ new gap · ⛔ conflicts with an existing decision / out of scope.

---

## 1. Already built — confirm, don't re-plan (only two small enhancements added)

| Feature | Module / class | Status | Note |
|---|---|---|---|
| Duplicate post, page and CPT (row + bulk + classic Publish box) | `duplicate-post` + `WPCK_Duplicator` | ✅ | covers all `public`+`show_ui` types. Only the block-panel button click is untested (NL9). |
| Drag-and-drop ordering — posts, pages **and taxonomies (categories)** | `drag-order` | ✅ | `menu_order` for types, `wpck_order` term meta for taxonomies; partial-set safe (P1-1). |
| List columns **ID**, Words, Modified, Order + Quick Edit | `list-columns` | ✅ | template + featured-image columns are the only missing sub-items → **ENH-1 (built 2026-12-07)**. |
| ACF fields as list columns + ACF choice-field filters | `WPCK_Content_Manager` | ✅ | typed cells, primed (no N+1), Screen Options picker, ≤3 filters. |
| Block + classic **Publishing checklist** (read-only) + ACF completion | `WPCK_Editor_Panel` | ✅ | it *shows* required fields, it does not *block* publish → **ENH-2**. |
| Menu **duplicate** | `duplicate-menu` | ✅ | copy + items, hierarchy kept. Export/import of menus is separate → N-13. |
| **Disable comments** across the site | `disable-comments` | ✅ | tested incl. dashboard leftovers (TESTING §37). |
| **Limit login attempts** + custom slug + 4 limits as settings | `login-protection` | ✅ | tested (§16, §22, §41). |
| **Activity log** (10 events, table, privacy exporter/eraser/policy) | `audit-log` | ✅ | tested (§39). |
| Hide **admin menu items** per role, rename and reorder top-level items | `admin-menu` | ✅ | hides, renames and reorders; tested (§46). |
| Hide **dashboard widgets** + notice drawer per role | `dashboard` | ⚠ | hides 3 core widgets; "hide arbitrary notices" is narrower → not re-planned here. |

---

## 2. The new gap list (❌ items), grouped

This is the confirmed answer to "which gaps are not in my plugin yet."

**Posts/pages/categories** — ❌ change post type · ❌ single-content export/import · ❌ saved filter+column presets · ❌ ACF quick-edit · ❌ auto-expire/scheduled-unpublish · ❌ edit-published-as-draft-then-replace · ❌ bulk add/remove/replace categories+tags · ❌ bulk featured image · ❌ primary category · ❌ per-category sticky · ❌ reading-time/view-count/related-posts · ❌ require-featured-image (enforcement) · ❌ default featured image · ❌ post-title external link · ❌ editorial calendar/status · ❌ page tree with drag-reparent · ❌ "where is this page used" · ❌ internal notes/labels · ❌ categories/folders for pages · ❌ restrict page by role/login · ❌ redirect a page · ❌ hide title/header/footer per page · ❌ per-page CSS/JS · ❌ delete-linked-page warning · ✅ **category image/icon/colour** · ❌ **rich-text description** · ❌ **merge categories + move posts** · ❌ duplicate/bulk-manage terms · ❌ archive content above/below · ❌ per-category layout/PPP/sort · ❌ hide category from menu/blog/search · ❌ redirect on delete/slug · ❌ strip `/category/`.

**Header/footer/menu/code** — ❌ per-page header/footer, sticky/transparent header, mobile logo, announcement bar, device/role visibility, social/search icons, copyright year, business details, back-to-top (theme-territory, see ⛔ note) · ❌ **menu export/import** · ❌ menu icons/images/badges · ❌ menu visibility by role/login/device · ❌ mega menu · ❌ schedule/rotate menu items · ❌ per-page menu · ❌ bulk move/delete menu items · ❌ broken/unpublished link warning · ❌ mobile drawer style · ❌ head/body/footer code split (snippets are site-wide) · ❌ script-on-selected-pages.

**ACF helpers** — ⚠ values as columns/filters exist; ❌ bulk edit values · ❌ copy values between posts · ❌ "where is this field used" · ❌ copy field name/PHP snippet · ❌ CSV import/export of values.

**Admin/users/site** — ❌ role & permission editor · ❌ switch user · ❌ login page logo/design · ❌ **maintenance/coming-soon** · ❌ **redirect manager + 404 log** · ❌ find & replace with preview/backup · ❌ broken-link checker.

**Out of scope for this plugin (⛔, do NOT re-add):** SEO fields (Yoast/RankMath territory), broken-link checker, switch user, role editor, PHP snippets, SMTP, and any header/footer/mega-menu visual build that fights the active theme. Each already conflicts with `ROADMAP.md`'s Not-planned list or the product's stated purpose. Flagged so they are not accidentally re-entered.

---

## 3. Build plan, one ticket per item, sorted EASY → HARD

Each ticket lists **Reuse** (old code it builds on), **Develop**, **Test**, **Debug focus**, **Rule risk**. Effort: S≈0.5 day, M≈1–2 days, L≈3+ (rough, not a promise).

### Tier A — EASY (extend existing code, no new storage)

#### ENH-1 — Featured-image and page-template list columns ⭐ (S) — **BUILT 2026-12-07, `TESTING.md` §44, 22 checks**
- **Reuse:** `WPCK_Module_List_Columns::add_columns/render_columns`.
- **Develop:** add `wpck_featured` + `wpck_template` to the title-block columns and renderers; featured image via `get_the_post_thumbnail( $id, [48,48] )` (empty `—` if none), template via `get_page_template_slug()` mapped through the theme's `theme-file` header names, falling back to "Default". Make both sortable=false. No new option: reuse the existing `list_columns_{type}` toggles.
- **Test:** harness — with `list_columns_page` on, the two headers exist; with off, they don't. Browser — Pages list shows a thumb + a template name; a post without a featured image shows `—`.
- **Debug focus:** the custom-column hook is an **action**, so `echo`, never `return`; escape the template label; thumbnails must use `wp_get_attachment_image`/`get_the_post_thumbnail`, not raw URLs.
- **Rule risk:** none (admin-only, no assets, no writes).

#### ENH-2 — Optional "block publish until required fields set" ⭐ (S) — **BUILT 2026-12-07, `TESTING.md` §45, 20 checks**
- **Reuse:** `WPCK_Editor_Panel` + `WPCK_Content_Manager::acf_completion()`; registry `fields` on `post_manager`.
- **Develop:** one new bool `enforce_required_fields` (default 0) + `copy()` entry. When on, add a filter on the existing checklist payload (`block: true`). Server-side truth: a `save_post` hook returns early (adds an admin notice, keeps status) only if the flag is on and completion says missing — never a hard fatal. Keep it advisory in the block editor (JS can be skipped; do not pretend to block Gutenberg).
- **Test:** flag off (default) = today's behaviour, byte-identical; flag on with a required empty field = notice + status reverted to draft; filled = saves.
- **Debug focus:** don't fight core autosave; only act on explicit user `publish` transitions, guard `DOING_AUTOSAVE`.
- **Rule risk:** must not corrupt saves; scope to `post`/`page` + filter for CPT like other per-type toggles.
- **Built as:** the bool plus copy entry; the checklist payload is unchanged because a JS flag cannot enforce anything. The guard lives in `WPCK_Editor_Panel` but is registered before its `is_admin()` return so REST saves are covered; it watches `transition_post_status`, then acts on `save_post` at priority 100 after ACF has saved, and reverts only when the missing list is non-empty. Tests also found and fixed `all_acf_fields()` skipping PHP-registered groups (ID 0). Browser evidence used a real REST publish, not the Gutenberg button (DR5 still cannot mount the editor).

#### ENH-3 — Rename + reorder admin menu items by role ⭐ (M) — **BUILT 2026-12-07, `TESTING.md` §46, 14 checks**
- **Reuse:** `WPCK_Module_Admin_Menu` (already removes per role via `admin_menu_items`).
- **Develop:** add two new keys: `admin_menu_renames` (`menu-slug => new label`, sanitised text map) and `admin_menu_order` (ordered array of top-level slugs). In `remove_menu_items()`, after removals, apply `add_action('admin_menu', ...)` re-hooks at default priority to set `$menu`/`$submenu` positions and labels. Store the **original** label so OFF restores exactly. Sanitise slugs against the live global `$menu`.
- **Test:** rename a top-level for Subscriber only; Admin unchanged; reorder moves Tools; turn module off → core order returns byte-for-byte.
- **Debug focus:** ordering must run **after** plugins/themes register; capability still gates direct URLs (this is cosmetic, same posture as hiding); no front-end effect.
- **Rule risk:** two new fields in the registry; keep to `text`/existing list shapes, add `cast()` branch if a new type is unavoidable.
- **Built as:** two `textarea` fields with dedicated sanitizers, so no new field type or picker was needed. The stored format is `slug|label` lines for renames and plain slugs for order. `WPCK_Module_Admin_Menu` applies them after the existing removals, at priority 999, to the live globals only; the update bubble is preserved and unknown slugs are ignored. Browser proof used a one-request option filter, so the stored row was untouched.

### Tier B — MEDIUM (small new storage in existing options / new handlers)

#### N-01 — Category image, icon and colour ⭐ (M) — BUILT 2026-12-07
- **Reuse:** nothing existing; a new `admin-menu`-style module `class-wpck-module-term-meta` OR fold under a new `content` module `enable_term_fields`.
- **Develop:** one bool `enable_term_fields` + optional `term_field_types` (`image,colour,icon`). Render fields on `{add_form|edit}_term` for public taxonomies; save with nonce `add_term`/`update-{tax}` + `manage_terms` cap into `term meta` (`wpck_term_image`, `wpck_term_colour`, `wpck_term_icon`) via `added_term`/`edited_term`. Read via `get_term_meta`. **No option row** — term meta is per-term, not `wpck_settings`.
- **Test:** add image/colour/icon to a category; reload shows stored values; remove icon field toggle hides it; a Subscriber's `add_term` POST without nonce is refused; uninstall does NOT delete content (it leaves posts/terms) so term-meta cleanup is **out of scope here** (owner data).
- **Debug focus:** image upload uses core media modal only (no front-end asset); colour via `<input type="color">` + `sanitize_hex_color`; icon via a fixed allowlist of Dashicons (never raw HTML). Escape every render.
- **Rule risk:** the only front-end hook is optional — do **not** auto-output these to the theme (that's theme job); admin-only.
- **Built as:** module `term_fields` (29th module) with one `enable_term_fields` key and no other settings. It renders on the add and edit forms of every public taxonomy, with the form scope filterable through `wpck_term_fields_taxonomies`. The image uses `wp_media` and stores an attachment ID, the colour uses a native picker plus a hex box saved with `sanitize_hex_color()`, and the icon is a fixed 25-item Dashicon allowlist. Saves run on `created_{taxonomy}`/`edited_{taxonomy}` behind the `wpck_save_term` nonce and `manage_terms`; missing inputs leave the meta alone, invalid or empty values delete it. No front-end output. Evidence: `TESTING.md` section 48; 17 harness checks. Limits: the media modal was opened but no library image was selected (the site has no attachments), so the attachment-ID path was proved by the harness and a scripted hidden-input save; the add form was rendered but not submitted in the browser.

#### N-02 — Rich-text term description ⭐ (S/M)
- **Reuse:** none; pair with N-01 module or standalone `enable_term_editor`.
- **Develop:** replace the plain description textarea on term edit with `wp_editor` for `manage_categories` users; render with `wp_kses` (core default tags). Store in `term.description` as core does — no new column.
- **Test:** edit a term, add a bold paragraph + link, save, reload, HTML persists and is sanitized.
- **Debug focus:** the `description` field passes through `wp_filter_kses`; ensure a raw `<script>` is stripped.
- **Built as:** module `term_editor` (30th module) with one `enable_term_editor` key. The editor replaces the plain box on `term.php` for public taxonomies (`wpck_term_editor_taxonomies`), posts `name=description`, and stores nothing new. Core prints its own description row before the only hook on that page, so the module hides it with one inline style in `admin_head` and `assets/js/term-editor.js` removes it. Nothing buffers the page. The term is re-read with the `raw` context, because core's `edit` context escapes the description for display and `wp_editor()` would escape it twice, which the browser pass caught. `wp_filter_kses` is untouched and still removes block markup, so the editor hint says inline tags only. The **add** form keeps core's plain textarea: its markup is printed before any reachable hook. Evidence: `TESTING.md` section 50.

#### N-03 — Merge categories and move their posts ⭐ (M)
- **Develop:** new handler on the Categories list (row action "Merge into…"). AJAX/`admin_post` handler: nonce + `manage_categories`; read source + target term IDs (`absint`); move every post's relationship from source to target with `wp_set_object_terms` per affected post in batches; then `wp_delete_term(source)`.
- **Test:** merge category B into A with 3 posts; posts now list A only; B gone; a bogus ID 403s; a Subscriber is refused; merging into self is a no-op with an error.
- **Debug focus:** batching to avoid timeouts on large term counts; keep a dry-run count before commit (matches import preview pattern); never touch non-category taxonomies.
- **Rule risk:** bulk post writes — needs the same care as bulk duplicate; capability per request is `manage_categories`, so it's an admin-only destructive op → add a confirmation step.
- **Built as:** module `term_merge` (31st module) with one `enable_term_merge` key and no other settings. It adds a `Merge into…` row action to the Categories list; the action opens a dry-run preview (both names, the post count, the first ten posts) and only the confirm form writes. Every refusal (`self`, `invalid`, `taxonomy`, `capability`, `default`, `uncategorized`, `children`, `last`) is computed the same way when the link is printed and again before the commit. Posts move in batches of 50 through `wp_set_post_terms()`, keeping their other terms, and the source is deleted only when every post moved. Only Categories and public custom taxonomies are offered: post tags are out of scope. Evidence: `TESTING.md` section 52; 38 harness checks. Limits: no second site, and no browser click-through of a real merge beyond the harness posting as an administrator.

#### N-04 — Duplicate and bulk-manage categories/tags (S/M)
- **Reuse:** N-01's term handlers concept; new term row action + bulk.
- **Develop:** duplicate a term (`wp_insert_term`, copy meta) + bulk delete for terms with the usual confirm. Reuse core bulk for assign; only "duplicate" and "merge" (N-03) are new.
- **Test:** duplicate News → "News (Copy)" with same meta; bulk delete refuses a default category.
- **Debug focus:** never allow deleting the default/last-category; slug uniqueness handled by `wp_insert_term`.
- **Built as:** module `term_duplicate` (32nd module) with one `enable_term_duplicate` key and no other settings. It adds a **Duplicate** row action to the list screen of the taxonomies `WPCK_Term_Tools::taxonomies( 'term_duplicate' )` returns (categories by default, then any public hierarchical taxonomy through the `wpck_term_merge_taxonomies` filter, which both term tools share). The link opens a confirmation page that names the source, the copy name (`name (Copy)`) and the number of items that would also be filed under the copy; nothing changes until the button, which carries a nonce for that exact term, is pressed. The copy is made with `wp_insert_term()`, so the slug is made unique by core and a second click on the same name is refused as `term_exists` rather than piling up rows; the parent, description and the plugin's term meta (`term_color`, `term_icon`, `term_image`, `term_image_alt`) are copied. The source's items are added to the copy in batches of 50 with `wp_set_object_terms( ..., true )`, so the source keeps everything: duplicating is not moving. Moving is N-03 and assigning is core's bulk edit, so nothing else was added. Refusals: an invalid term, a taxonomy without `edit_terms` (a Subscriber is refused and sees no row action), and the site's default category. The raw term read, the scope and the nonce helper moved into `includes/class-wpck-term-tools.php`, declared through the registry's new `shared` field so both term tools require it once.
- **Test result:** `tests/term-duplicate-tests.php` 39/39 PASS, plus a live drive of the handler (no nonce → "link expired", GET → form only, POST → copy `(Copy)` with the same description, colour, parent and item, source untouched). The default category is refused by writing the fixture as the option and restoring the site value in the same run. Harness suite: 12 files, 566 checks, 0 failed. Schema 60 keys, 32 modules, 47 PHP files, PHPCS clean. Evidence in `TESTING.md` section 54.

#### N-05 — Change post type (M)
- **Develop:** row + bulk action using `wp_update_post(['ID'=>..,'post_type'=>..])` in a nonce+`edit_post`+`create_posts`-in-target handler; warn when source has taxonomies the target lacks.
- **Test:** post→page moves under Pages, keeps content; unsupported-taxonomy warning shown; cross-cap refused.
- **Debug focus:** after change, terms are preserved only if the taxonomy is registered to the new type; call `wp_set_object_terms` not at all — let core prune; show a count of pruned terms.
- **Built as:** `modules/class-wpck-module-change-post-type.php` plus `enable_change_post_type`. The plan's premise was wrong: core does **not** prune. A probe on this site moved a post with `News` and `Tips` to a page and both relationship rows survived. The module therefore removes exactly the terms of a taxonomy the target type lacks with `wp_remove_object_terms()` after the move and counts them, and no `wp_set_object_terms()` call was added, so terms the new type shares are never rewritten. The prune list is computed before the move and printed on the confirmation screen per target.
- **Test result:** `tests/change-post-type-tests.php` 51/51 PASS plus a live drive of the handler (no nonce → "link expired", an unknown target → 403 "That post type cannot be chosen for this item.", a real POST → redirect with `wpck_type_changed=1&wpck_type_pruned=2`, the item a published page with its content and no relationship rows). Suite: 13 files, 617 checks, 0 failed. Schema 61 keys, 33 modules, 48 PHP files, PHPCS clean. Evidence in `TESTING.md` section 56.

#### N-09 — Maintenance / coming-soon mode ⭐ (M)
- **Reuse:** pattern of `disable-feeds`' `template_redirect`/early hook; opt-in bool + int `maintenance_mode`, `maintenance_role` (default `administrator` bypass) and optional `maintenance_message` (textarea, `wp_kses`).
- **Develop:** on `get_status_header`/`template_redirect`, if on and user is not in bypass role, `wp_die` with 503 + a Retry-After header, or render a tiny stored message from a buffer — **no new asset**, plain markup. Keep an always-available recovery: the module reads a `WPCK_DISABLE_MAINTENANCE` constant first (mirrors snippets' safe mode) so the admin is never locked out by a cookie miss.
- **Test:** logged-out front-end = 503 message; logged-in admin = normal; bypass role editor sees site; toggle off restores instantly; constant overrides even when setting is on.
- **Debug focus:** do NOT block `wp-login.php`, `wp-admin/*`, REST for logged-in, or the customizer; send 503 so SEO isn't fooled; ensure the admin never locks themselves (bypass + constant).
- **Rule risk:** it is a front-end behaviour change but emits no enqueued asset and adds no cron → allowed as an opt-in module.
- **Built as:** module `maintenance` (34th module) with one `enable_maintenance` key plus `maintenance_mode` (`maintenance` or `coming_soon`), `maintenance_title`, `maintenance_message` (kept HTML through `wp_kses_post`, a new `kses` textarea sanitizer) and `maintenance_roles` (default Editor, Administrator drawn locked). A bypass role list replaced the plan's single role, because one role cannot express "the administrator and the editor". `template_redirect` at priority 0 calls `wp_die()` with `response => 503`, `code => 'wpck_maintenance'` and `back_link => false` after sending `Retry-After: 3600`; the same scope test filters `set_status_header` so a 200 cannot slip through. `WPCK_DISABLE_MAINTENANCE` is read first and only stops the page, not the class. `wp-login.php`, `wp-admin/*`, REST, WP-Cron, XML-RPC, admin-ajax, embeds, `robots.txt` and 404s are left alone.
- **Test result:** `tests/maintenance-tests.php` 48/48 PASS, and a live drive with the module temporarily on: `/` and a post answered `503` with `Retry-After: 3600` and the stored sentence, `/feed/` answered `503`, while `/wp-login.php` (200), `wp-admin/*` (302 to the sign-in screen), `/wp-json/` (200), `robots.txt` (200), a missing page (404), `wp-cron.php` (200), `admin-post.php` (200) and `xmlrpc.php` (405) kept their own answers. Off again: `/` 200 and the stored row back to 46 keys, md5 `06b8809377db30e856ddc972bc460b30`. Not tested: a signed-in administrator or editor reaching the site with the page on, because the module's bypass answer was proven in the harness (`user_id` 1 and a subscriber ID) and not in a browser.

#### N-10 — Per-page CSS/JS + head/body/footer placement + "load only on selected pages" (M)
- **Reuse:** `WPCK_Snippets` bodies + `wpck_snippets` option.
- **Develop:** extend stored snippet array from `{css,js}` to include `placement` (`head`,`body`,`footer`) and `pages` (allowlist of post IDs / patterns). Emit via `wp_head` / `wp_body_open` / `wp_footer` **only when the current request matches**, using existing `wp_print_inline_script_tag` for JS and tag-stripped CSS.
- **Test:** JS only appears on the chosen page; nothing on others; `WPCK_DISABLE_SNIPPETS` still kills all.
- **Debug focus:** this is the riskiest area to leak assets — must prove (S8) no output when off/not-matching; keep bodies in `wpck_snippets` so they stay autoload-off.
- **Built as:** the existing `snippets` module keeps the two bodies and gains three keys in one place, `WPCK_Registry`'s `snippets` block: `snippets_css_placement` (`head`,`footer`), `snippets_js_placement` (`head`,`body`,`footer`) and `snippets_pages` (a textarea cleaned by `WPCK_Pages::clean()`). The bodies still live in `wpck_snippets`; the new keys live in `wpck_settings`, so the schema grows from 66 to 69 keys and the module count stays 34. `WPCK_Module_Snippets` registers six printers: `wp_head`/`wp_footer` for the CSS, `wp_head`/`wp_body_open`/`wp_footer` for the JS, plus `admin_head` for the CSS and `admin_footer` for the JS.
- **Test result:** `tests/snippets-tests.php` 54/54 PASS, and a live drive on the block theme: with the module on, `slug:contact` as the only rule and CSS `head` / JS `footer`, `/` and `/about-us/` printed neither body while `/contact/` printed the CSS at index 53677 (before `</head>` at 53702) and the JS before `</body>`; swapped placements moved both bodies; JS at `body` printed once at index 53860 (after `<body` at 53711); an empty rule list printed on `/`, `/contact/` and `/about-us/`; `location=front` kept `/wp-admin/index.php` clean, `location=admin` printed there only, and admin output ignored both the page list and the front-end placement choices (CSS at 48110 before the admin `</head>` at 48135, JS at 117008). The stored row was restored to 46 keys / `06b8809377db30e856ddc972bc460b30` and `wpck_snippets` deleted afterwards (`TESTING.md` section 60).

### Tier C — HARDER (new subsystems; several need a `D#` decision FIRST)

#### N-06 — Menu export/import (duplicate already exists) (L)
- Export a menu to a JSON envelope (reuse `Export_Import`'s envelope + token pattern) and import into a new menu with `wp_update_nav_menu_item`. Capability `edit_theme_options`, nonces, size cap. **Develop/Test/Debug:** same discipline as settings import — preview what will be created, undo copy, refuse foreign/other-plugin files. **Built as / Test result:** `WPCK_Menu_Export` in `includes/` (envelope version 1, field-by-field validation, text cleaned with the script bodies removed first) and `WPCK_Module_Menu_Transfer` (export link on the menus screen, a two-step import box in the admin footer, per-user preview for an hour, undo for six hours). `tests/menu-transfer-harness.php` 91/91 PASS, and a live HTTP drive with the admin cookies: preview `302` then apply `302` to `wpck_menu_created=3`, the imported menu with its parents, undo `302`, second undo `400`. The whole suite is 16 files, 718 checks, 0 failed. Limit: the box is in the admin footer because WordPress refuses the menus screen on a theme that registers no menu locations, and an import does not assign the new menu to a theme location.

#### N-07 — Menu icons/images/badges + visibility by role/device ⭐ (L)
- Uses `wp_nav_menu_item` meta (per-item, not `wpck_settings`). Add fields in the menu item editor; render filter adds classes/`data-` attributes only; front-end "hide by role" applies via `wp_get_nav_menu_items` **filter**, not CSS, so it's honest for non-JS. Device-hide is presentation → ship a body class + documented opt-in CSS, flagged. Debug focus: escape user-entered badge text; never output raw HTML per item.

#### N-12 — Saved list filters + columns per user, and "Where is this page/field used" (L) — BUILT 2026-12-14
- Presets store in `user_meta` (per user), not `wpck_settings` (avoids a second option). Reference-finder uses `WP_Query`/`LIKE` on `post_content` + `get_nav_menu_locations` read-only. Debug focus: escape the search string, cap results, `pre_get_posts` only on `edit.php`.
- **Shipped as** `list_presets` (`enable_list_presets`, `list_presets_roles`, one `wpck_views` user-meta key, cap 10) and `reference_finder` (`enable_reference_finder`, no storage of its own). Both off by default; the schema went 70 → 73.
- **The plan's own wording was wrong in two places, and both bit.** `get_nav_menu_locations` is what the code must call: the `wp_get_nav_menu_locations()` written in earlier drafts does not exist and fatals the screen on WordPress 7.2. And the columns of a list are not reachable through `window.hiddenColumns` any more, so the preset bar reads them from the list table and the Screen Options panel instead.
- **What the browser pass added that the harness could not see:** the columns saved empty, the applied view never restored them, and the row action's route did not match the hook that answers it. Evidence: `TESTING.md` sections 64 and 65.

#### N-13 — Single post/page export/import with fields (L) — BUILT 2026-12-15
- One post + meta + terms as a versioned JSON envelope; import writes as a draft via `wp_insert_post`. Reuse import guards (size, JSON sniff, nonce, capability, two-step). **Must not** accept arbitrary serialized meta; only scalar/array meta with a key allowlist + ACF names, never `_edit_lock` etc. (mirror `WPCK_Duplicator` skip list).
- **Shipped as** `content_transfer` (`enable_content_transfer`, one switch, no other settings). Rules in `includes/class-wpck-content-transfer.php`, screen and handlers in `modules/class-wpck-module-content-transfer.php`. Both off by default; the schema went 73 → 74. Export adds an "Export (JSON)" row action and a Tools > Move content picker; import is two-step (preview, then `hash_equals` confirm), always creates a new draft, and undo deletes only that draft for six hours via a `_wpck_content_import` marker. The meta policy mirrors `WPCK_Duplicator::SKIP_META`, refuses every `_`-prefixed key, caps names at `^[a-zA-Z0-9][a-zA-Z0-9_-]{0,127}$`, never unserialises, and a term that is not on the receiving site is skipped and counted rather than created. Evidence: `tests/content-transfer-tests.php` (152 checks).

#### N-15 — Restrict page/post by role or login (L) — BUILT 2026-12-15
- `pre_get_posts`/`template_redirect` gate by per-post `wpck_restrict_roles` term/post-meta; logged-out to a role = show excerpt or a login notice. Debug focus: must not hide from REST/feeds inconsistently; document that it is access-restriction of display, not encryption; admin can always view.
- **Shipped as** `content_restrict` (`enable_content_restrict`, one switch, no other settings). Module file: `modules/class-wpck-module-content-restrict.php` (no shared rules file). Adds an "Access by role" side meta box to posts, pages and public custom post types; per-post config lives in protected post meta (`_wpck_restrict_roles`, `_wpck_restrict_mode`) behind a nonce and the type's `edit_post` capability. On the front end, `the_posts` filters restricted items the viewer may not see (covers the main query, feeds and REST collections); `template_redirect` shows the excerpt or sends to login on a single restricted post; `rest_prepare_post`/`rest_prepare_page` return a 403 for a single restricted item fetched directly. Administrators always pass; a logged-out visitor fails any restricted post. The restriction is display-only access control, not encryption — the card's risk note says so. The `wpck_content_restrict_post_types` filter narrows which types carry the meta box. Off by default; the schema went 74 → 75 (one switch). Uninstall drops both meta keys. Evidence: `tests/content-restrict-tests.php` (66 checks).

#### N-08 — Auto-expire / scheduled unpublish (L) — **decision needed first**
- No plugin cron. Route A: store `wpck_expire_date` post meta, on `init` (already-loaded, admin+front) find past-due via a bounded `WP_Query` and `wp_update_post(status='draft')`. That is an index-less scan risk. **Needs a `D#` decision on how to bound it (a date-indexed meta query + a self-limiting window) before any code.** Until decided: not built.

#### N-19 — Redirect manager + 404 log ⭐ (L) — **decision needed first**
- ROADMAP lists "redirect manager and broken-link checker" under Not planned, and a redirect store is effectively a new table. **Needs a `D#` decision.** If approved: source/target pairs in a bounded store (post/meta table or one small custom table), `template_redirect` lookup, 404 capture logged like the audit log's on-write trim, `manage_options` only. **No wildcards from input, no open redirect** (validate target host is on-site unless explicitly allowed).

#### N-18 — View count / reading time / related posts (L)
- Reading time + related posts are pure reads (allowed, low risk). **View count writes on the front end per request** — clashes with the cache/asset rules and shared-hosting load. Needs a `D#` decision (e.g. only count on uncached requests, no write without a nonce-free guard) before building.

#### N-16 — Find & replace with preview + backup (L)
- Data-destructive bulk rewrite of `post_content`. Reuse the import preview/undo pattern: dry-run count, scoped to chosen types, write a rollback, `manage_options` + nonce + `prepare()`ed SQL only. Flagged high-risk; needs explicit owner go and its own TESTING section before any run.

#### N-20 — Quick-edit for ACF fields (L)
- Rendering ACF inputs inside Quick Edit + save via ACF's own `acf/update_value` path is essentially re-implementing ACF's editor. ROADMAP §6.1 says "do not build a field editor." **Recommend against**; if forced, it's a distinct project, not a module.

---

## 4. Decision points the owner must settle before those specific builds

| # | Blocks | Question | Default if you don't answer |
|---|---|---|---|
| Q1 | N-08 auto-expire | Add a bounded, no-cron expiry scan? | Leave Not planned |
| Q2 | N-19 redirect + 404, N-18 view count | Permit a second small custom table (a `D#` in ROADMAP)? | Leave Not planned |
| Q3 | N-07, N-09 | Front-end **behaviour/markup** change (503 body class) acceptable, but **no enqueued asset** — confirm. | Build admin-only parts, skip front-end toggle |
| Q4 | whole set | Which of Tier A (ENH-1, ENH-2, ENH-3) do you greenlight **first** as one approved milestone? | Start with ENH-1 only (zero new storage) |

---

## 5. Suggested execution order

1. **First milestone (approved now if you say go):** ENH-1 → ENH-2 → ENH-3. All small and admin-only: ENH-1 adds no storage, ENH-2 adds one bool under Post Manager, ENH-3 adds two fields under Admin menu. Then bump to a minor version per the version policy (new settings keys → minor).
2. Then Tier B as one milestone (N-01/N-02 together, then N-09, then N-03/N-04/N-05, then N-10, all six built and closed by 2026-12-09).
3. Only then revisit Tier C, and any HARD item gated behind its decision row in §4.

For each item I will, one at a time: (a) confirm it's the active milestone or you've greenlit it, (b) read the files it touches, (c) make the smallest change, (d) `php -l` every changed file, (e) add/extend a `tests/*-tests.php` harness with real assertions and restore-the-baseline discipline, (f) run the live test on the local site with a browser, watch `debug.log`, (g) apply the applicable `SECURITY.md` S-checks, (h) record PASS/NOT TESTED in `TESTING.md`, and (i) update `CHANGELOG.md`/`readme.txt`/`ROADMAP.md` status **only** for what was actually tested.