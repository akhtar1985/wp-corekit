# WP CoreKit: Gap Shortlist and Working Plan

**Status:** P0-1 to P0-3 and the whole P1 set (P1-1 to P1-9) are closed, each with a passing exit test and a section in `TESTING.md`. P1-8's exit criterion was reworded, on the record, to the field types ACF free actually ships. A7, F8 and E11 closed on 2026-12-06 in a signed-in browser (`TESTING.md` section 33), and that pass found one real defect, now fixed: a required ACF select cleared to blank still read Complete. O9 closed the same day in the same browser (a real drag on Tools -> Sort Order plus a Quick Edit save; `TESTING.md` section 34), and so did I20: a real uploaded file went through preview, apply and undo on the settings screen (section 35). M8 closed the same day with a second signed-in session: the editor lock and an autosave both behaved (section 36). P2-10 closed the same day: with comments disabled the dashboard no longer shows comment leftovers (section 37). The shipped readme was audited the same day and two of its claims were false; both are corrected (section 38). Item 13, the activity log, closed the same day after decision D1: one opt-in table, ten event types, a capped trail readable at Tools > Activity log, plus a privacy exporter, eraser and policy text (section 39). The owner then declined item 14 (SMTP mailer and email log), which is now Not planned in `ROADMAP.md` with no code or setting behind it, and the last unmeasured gesture in item 2 was run: a trusted pointer drag on Tools > Sort Order moved a row, wrote the new positions, survived a reload and was dragged back (section 40). Item 11's last open point closed the same day: the four numbers behind the lockout are now settings on the Login protection card, with their old values as defaults and the filters still winning (section 41). One attempt failed for an outside reason and stays NOT TESTED: the headless browser would not mount the block editor, so the Pages editor panel (DR5, NL9, NL10) could not be read; the same failure occurred with this plugin's manager modules off. What is still open is owner input: S1-14, the documentation URL, and the readme's WordPress.org contributor name, which cannot be guessed. The one untestable bullet in P2-9 (ACF repeater and flexible content, which ACF free does not ship) is documented, not fixed.  
**Date:** 2026-12-04; P0 and native list work updated 2026-12-05; P1 residuals and documentation drift closed 2026-12-06; term duplicate and change post type added 2026-12-08; term fields, rich-text term description and the category merge added 2026-12-07; maintenance mode added 2026-12-08; per-page snippet placement and the page allowlist added 2026-12-09; saved list views and the reference finder added 2026-12-14; content transfer (N-13) version-stamped and documented 2026-12-15  
**Plugin:** WP CoreKit 3.3.0  
**Baseline:** WordPress 7.2, PHP 8.2.29, ACF free 6.8.x, LocalWP  
**Detailed evidence:** [`GAP-ANALYSIS.md`](GAP-ANALYSIS.md), [`TESTING.md`](TESTING.md), [`SECURITY.md`](SECURITY.md)

> This is the working shortlist. `GAP-ANALYSIS.md` remains the detailed evidence file. If the two disagree on priority or status, this file wins; correct `GAP-ANALYSIS.md` when an item is fixed. Do not create another planning file.

Nothing below is a claim that a fix is complete. A row is closed only after the exit test passes and evidence is added to `TESTING.md`.

---

## 1. Verdict

The plugin has a sound base: one whitelisted settings option, a registry-driven module boot, nonces and capability checks on state changes, no cron and no outbound requests. The activity log owns one optional table, created on demand and only while that module is on. PHPCS is clean in 45 files.

The three stop-ship defects are fixed in source and live:

1. Defaults now preserve string types, and a narrow legacy repair replaced the stored `"0"` login slug and snippet bodies.
2. The Post Manager bulk duplicate path now uses the shared `WPCK_Duplicator` service and no longer fatals.
3. The Export/Import panel is rendered outside the main settings form; export omits `login_slug`, and partial import preserves omitted settings.

The native Posts/Pages lists are now the only manager screens. They provide search, status counts, select-all, screen options, Quick Edit, page hierarchy and capability-aware row actions; the old manager URLs redirect there. The lists carry typed ACF columns, four visible by default and the rest available from Screen Options, and the block/classic editors have a read-only publishing checklist with ACF completion and a duplicate link. Complex ACF field types are now rendered by type (P1-8 closed), and the list migration no longer gates the settings-screen redesign.

### Current verified baseline

| Item | Value |
|---|---|
| Plugin code parity | 72 files byte-identical: 50 PHP, 7 JS, 4 CSS, 10 Markdown and `readme.txt` |
| PHP / JS / CSS | 50 PHP, 7 JS, 4 CSS |
| Modules / settings keys | 34 modules, 69 schema keys (`snippets_css_placement`, `snippets_js_placement` and `snippets_pages` from N-10, plus the earlier `enable_change_post_type` from N-05 and `enable_term_duplicate` from N-04, plus the earlier `enable_audit_log`, `audit_log_retention`, `audit_log_max` from item 13, the four `login_*_lockout_*` limits from item 11, `enforce_required_fields` from ENH-2, two admin-menu fields from ENH-3, `enable_term_fields` from N-01, `enable_term_editor` from N-02, `enable_term_merge` from N-03, `enable_maintenance`, `maintenance_mode`, `maintenance_title`, `maintenance_message` and `maintenance_roles` from N-09), 46 stored keys until the next save, one autoloaded `wpck_settings` option |
| Content | 41 `wp_posts` rows: 11 published pages, 3 auto-draft pages, 21 published posts (the `Hello world!` post, 20 reconstructed posts and post ID 4), 3 auto-draft posts, the global styles and navigation rows. The site lost content to an over-broad harness cleanup on 2026-12-07; `TESTING.md` section 52 records what could not be recovered |
| Revisions / comments / users | 0 revisions (none survived), 8 comments (reconstructed), 4 users |
| Max post ID | 2353 (the page auto-drafts; the 2035 figure predates the 2026-12-06 fixture runs) |
| Settings hash | `06b8809377db30e856ddc972bc460b30` (MD5 of serialized option after the P0-1 repair; the old `eae28b9d…36bc` hash is historical) |
| Module matrix | Rerun 2026-12-06: **34 of 34 PASS** (22 harness checks, 12 browser rows; `TESTING.md` section 31). The 2026-12-04 run was 22 PASS / 1 FAIL, M20, whose path is re-executed as MT14. Milestone 1.1 rows X, H, F, E, D9, D10 and R1 to R2 close in section 32; R3 is N/A. |
| PHPCS / PHPCompatibility | 0 errors, 77 warnings in 50 PHP files (WordPress standard, re-run 2026-12-09; the warnings are the pre-existing `Array double arrow not aligned correctly` style of `WPCK_Admin::copy()`); PHP 7.4 to 8.3 clean (2026-12-06 reports; the two modules added after them use no post-7.4 syntax) |
| Native list/editor | Posts/Pages native list PASS (search, views, select-all, screen options, Quick Edit, hierarchy); legacy manager URLs redirect `302`; ACF columns PASS for text, select, true/false, image, link, post object, relationship, taxonomy and user; block checklist and classic fallback PASS; Sort Order pointer drag PASS (section 40); Pages editor panel NOT TESTED - the block editor did not mount in the headless browser, reproduced with this plugin's manager modules off (section 40, DR5) |
| ACF | 6.8.12 active; **0 field groups at rest** (M17 and P1-8 each used a temporary group, then removed it) |

`59 posts` and `62 posts` are raw `wp_posts` row counts (39 content items plus 21 revisions and two special rows), not content counts. The `214 PHPCS findings` reference is historical; current PHPCS is 0 errors / 0 warnings.

### What genuinely holds up

- Module files are hard-coded in `WPCK_Registry`; no module path comes from input.
- Settings are normalised through a whitelist; unknown keys are dropped.
- Duplicate, order, import and bulk handlers use nonces and per-object capability checks.
- The plugin makes no outbound HTTP requests, and its only custom table is the activity log's, which exists only while that module is on and is dropped by `uninstall.php`.
- The settings screen is keyboard reachable, has labelled fields, respects `prefers-reduced-motion`, and has no horizontal overflow at 375px.
- The Sort Order screen's drag handle works with a real pointer, not only with keyboard buttons: a trusted drag moved a row, saved 1..21 and survived a reload (section 40).
- The plugin does not replace the block editor, which is the right starting point for the requested editor work.

---

## 2. Priority definitions

| Priority | Meaning | Release rule |
|---|---|---|
| **P0** | Data corruption, fatal error, or an advertised feature that cannot be reached | Must be fixed before any new UI work |
| **P1** | Correctness, security/availability, or architecture that will make the requested feature fragile | Fix before calling the content/editor feature done |
| **P2** | UX quality, documentation truth, cleanup, or test coverage | Schedule after P0/P1; some can ship with the redesign |
| **P3** | Deferred idea or deliberate non-goal | Record only; do not build now |

---

## 3. P0: stop-ship defects

### P0-1. Fresh-install settings corrupt every non-integer default (B1)

**Status: implemented and verified 2026-12-05.** `defaults()` and the missing-field branch of `sanitize()` now use the field-aware `cast()`. `get()` applies only the narrow legacy repairs; `maybe_repair_legacy_defaults()` persists them on an admin request and leaves unknown or unrelated keys alone. The live option moved from `login_slug "0"`, `snippets_css "0"`, `snippets_js "0"` to `secure-login`, `""`, `""`; `snippets_location` stayed `front`; 46 keys and the three active modules stayed intact. Evidence: `.backups/p0-option-after-repair.json`, `.backups/p0-verify-settings.php`.

**Evidence**

- `includes/class-wpck-settings.php:61-69`: `defaults()` casts every non-array field to `(int)`, including `text`, `select` and `textarea`.
- `includes/class-wpck-settings.php:115`: missing scalar fields in `sanitize()` also use `(int) $field['default']`.
- Direct call to `WPCK_Settings::defaults()` returns integers, not strings:

```json
{
  "login_slug": 0,
  "snippets_location": 0,
  "snippets_css": 0,
  "snippets_js": 0,
  "revisions_limit": 3,
  "heartbeat_frontend_off": 1
}
```

- Live option proof: `login_slug`, `snippets_css` and `snippets_js` each have length **1** (`"0"`). The login URL is therefore `/0`, not `/secure-login`.

**Why it is P0:** A fresh activation stores a broken login slug and snippet bodies. Enabling Login Protection sends users to `/0`; enabling Snippets emits the character `0`. A normal save can preserve the corruption because the form posts `0` back. This is not cosmetic.

**Fix**

1. Add a type-aware default helper, or route defaults through the existing `cast()` logic. Do not cast a string default to `int`.
2. Apply the same helper to missing-field handling in `sanitize()`.
3. Add a one-time repair for stored legacy values: only rewrite a text/select/textarea value when it is exactly `"0"` and the field's real default is a non-empty string; preserve legitimate empty strings and intentional `0` integers.
4. Make the repair idempotent and record a schema/repair version so it does not run on every request.
5. Test: fresh activation, missing-field save, legacy `"0"` option, and a deliberate empty snippet.

**Exit criteria:** fresh `defaults()` returns `secure-login`, `front`, `''`, `''`; the four keys have the correct types. **Met by the unit and live repair tests.** A fresh activation's actual `/secure-login` login route was **not exercised** because Login Protection remains off on this site; that browser row stays NOT TESTED.

### P0-2. Post Manager bulk duplicate calls a non-existent method (M20)

**Status: implemented and verified 2026-12-05.** The copy rules now live in `includes/class-wpck-duplicator.php`; the Duplicate module, Post Manager and Page Manager all call it. M20 created two draft copies over HTTP with a `302` and `wpck_bulk_done=2`, copied custom meta, category terms and the featured-image meta, and did not copy `_edit_lock`. An author in the same bulk request could duplicate their own post but not the administrator's (`wpck_bulk_done=1`). Page Manager copied parent, menu order and meta. Evidence: `.backups/p0-run-20261204213000/m20-result.json`, `m20-caps-result.json`, `page-duplicate-result.json`.

**Remaining P1 hardening:** bulk requests are still not capped and partial failures are not itemised; the current exit criteria do not require those. A crafted request can still submit many IDs, although every ID is capability-checked.

**Evidence**

- `modules/class-wpck-module-post-manager.php:458` calls `self::can_duplicate()`.
- `modules/class-wpck-module-duplicate-post.php:231` and `:248` declare `can_duplicate()` and `duplicate()` as `private static`.
- M20 result: HTTP 500, `Uncaught Error: Call to undefined method WPCK_Module_Post_Manager::can_duplicate()`.

**Why it is P0:** A visible bulk action on the primary Post Manager screen crashes the request. The matrix cannot be called green while this is open.

**Fix**

1. Extract a small shared service, for example `WPCK_Duplicate_Service`, with `can_duplicate( $post_id )` and `duplicate( $post_id )`.
2. Make both the Duplicate module and the two managers call that service. Do not make a private method public and leave two copy implementations.
3. Keep the existing rules: source `edit_post`, target `create_posts`, draft status, title suffix, taxonomies and allowed meta. ACF values ride along as post meta; add an explicit test rather than assuming.
4. Cap bulk requests and report partial failures instead of dying on the first denied ID.

**Exit criteria:** bulk duplicate on Post Manager creates one draft, redirects with a count, copies categories and ACF meta, and produces no PHP notice or fatal. Page Manager uses the same path.

### P0-3. Export/Import UI is unreachable

**Status: implemented and verified over HTTP on 2026-12-05.** The captured `$extra` markup is now rendered in `.wpck-extra-body` after the main form closes. The settings page returned the panel, a nonce-protected export link `admin.php?action=wpck_export_settings…` and the import form with `_wpnonce_wpck_import`. Export returned JSON without `login_slug`. A partial `{"revisions_limit":9}` import changed only that key and preserved the repaired login slug and other settings. A `.txt` upload returned 415; a file over 1 MB returned 413; neither changed the option. Evidence: `.backups/p0-run-20261204213000/p03-result.json`.

**Evidence limit, lifted 2026-12-06:** this was an HTTP/DOM and multipart-form test, not a pointer/keyboard browser click. The visible controls have since been activated in a signed-in browser (`TESTING.md` section 29.5): Export downloaded a 1767-byte file with 45 keys and `login_slug` excluded, and the import form refused a wrong extension and left the option at `06b8…0b30`. What is still not covered is an import that is previewed and then applied from the browser (the apply path is measured at request level in section 17).

**Evidence**

- `includes/class-wpck-admin.php:413-415` captures `do_action( 'wpck_after_settings_form' )` into `$extra`.
- `includes/class-wpck-admin.php:501` comments out the only output: `// echo '<div class="wpck-extra-body">' . $extra . '</div>';`.
- The browser audit of the 27-card settings screen found **0 export links, 0 import forms and 0 extra buttons**, even with Export/Import enabled.
- `modules/class-wpck-module-export-import.php:50` registers the hook and renders the panel, but its markup is discarded.

**Why it is P0:** The README and roadmap say export/import is done. A user cannot reach it. The HTTP endpoint passing does not make the feature usable.

**Fix**

1. Render the captured panel below the settings form, outside the main `<form>`. It is already captured after the form closes; output it there.
2. Escape according to context. The module builds escaped markup; if it is treated as a trusted internal fragment, use `wp_kses_post()` and document why.
3. If the module is disabled, do not render an empty card. If it is enabled, show the export link, download button, file input and import button.
4. Add a browser test that clicks Export and receives JSON, and one that uploads a valid file through the visible form.

**Exit criteria:** on a real settings page, the export link and import form are visible, keyboard reachable and functional; the empty extra card is gone when the module is off.

---

## 4. P1: correctness, data safety and architecture

### P1-1. Paginated drag order overwrites earlier positions (B2)

`modules/class-wpck-module-drag-order.php:376` resets `$position = 1` for every submitted page, and `:399` writes those positions to the visible subset. Reordering page 2 writes positions 1-20 over page 1's posts.

**Fix:** make the writer page-aware (send the page offset / full ordered ID set), or reject a save unless the request represents the complete list. Do not infer global positions from a paginated subset.

**Exit criteria:** reorder page 2; page 1 positions are unchanged; no duplicate positions; both posts and pages pass.

**Status: FIXED 2026-12-06.** One writer serves posts and pages, and terms use the same set comparison; posts and terms were measured directly. The writer now compares the submitted set with every item of that type instead of assuming it is complete: a complete set is numbered 1..N as before, a partial set only reuses the positions its own items already hold, and a partial set whose items share a position is refused with 409 and nothing written. The screen also says when it is showing only the first 500 items. Measured on the live database: 21 posts numbered 1..21; the last 10 submitted alone left the other 11 unchanged with all 21 positions distinct; two categories at 0 refused. Evidence: `TESTING.md` section 15, rows O1-O6 and O8-O9 (O9 BLOCKED: no administrator login).

### P1-2. Quick Edit can wipe a valid `menu_order` (B3)

`assets/js/quick-edit.js:4-16` fills the Order field from a hidden row value. If the script fails or is not loaded, core inline save submits the field's initial `0`. `modules/class-wpck-module-list-columns.php` updates when the field is present, so a normal Quick Edit can reset ordering.

**Fix:** add a hidden "order was edited" flag set only by the script, or only update when a nonce-protected sentinel is present. `0` must remain a valid explicit value, so an empty check alone is not enough.

**Exit criteria:** Quick Edit with JS disabled does not change `menu_order`; Quick Edit with JS enabled can set `0` deliberately.

**Status: FIXED 2026-12-06.** A hidden marker (`wpck_order_edited`) sits next to the field, starts at `0`, and is set to `1` only by `quick-edit.js` after it has copied the row's real order into the field; the server writes the order only when the marker is `1`, so `0` stays a valid deliberate value. Measured by calling the `save_post` callback with the real inline-edit nonce: no marker kept 15, marker `0` kept 15, marker `1` with `0` stored 0, with `9` stored 9, and a bad nonce kept 9. Evidence: `TESTING.md` section 15, row O7.

### P1-3. Login lockout never clears and treats a shared IP as one attacker (B6)

`modules/class-wpck-module-login-protection.php:123-129` keys the transient by IP only. `:140-158` blocks before authentication and never clears the transient on `wp_login`. A successful login after five failures is still blocked for 15 minutes; one bad actor on a shared/NAT address can lock every user.

**Fix:** count by IP **and** username, clear both on successful login, and keep a shorter IP-only backoff for obvious abuse. Do not blindly trust `X-Forwarded-For`; if proxy support is added, make it explicit, off by default, and validate the header against known proxies.

**Exit criteria:** failed attempts lock the pair; a correct login clears the user's counter; other users behind the same IP are not permanently locked; uninstall removes the transients.

**Status: FIXED 2026-12-06.** Failures are counted for the address **and** the attempted account (5, held 15 minutes), with a second counter for the address across accounts (20, held 5 minutes) as the short spray backoff; no forwarded header is read. `wp_login` deletes the counters of the client that has just signed in, so old failures no longer add up across successful sign-ins. The check runs on `authenticate` at priority 30, after core has verified the password, because core's own callback overrides an earlier `WP_Error` (measured), so a locked client is refused even with the right password and the reply does not reveal whether the account exists. Refused attempts do not restart the window. `uninstall.php` now deletes the `wpck_lockout_*` rows. Measured with `wp_signon()`, which is what the login form calls: a second account behind a locked address signs in, 4 failures + success + 3 failures still sign in, 20 failures across accounts lock the address, the email form and the username share one count, and the run ends with 4 accounts and 0 lockout rows. Evidence: `TESTING.md` section 16, rows L1-L17. Not covered: the form itself in a browser (no administrator login here).

### P1-4. Export leaks the login slug; import silently resets omitted settings

**Status: FIXED 2026-12-06.** The export is now an envelope - `plugin`, `plugin_version`, `schema_version` 1, `exported_at`, `excluded`, `settings` - and `login_slug` is still left out unless code re-adds it through `wpck_export_exclude_keys`. Import checks the envelope: another plugin's file is refused, a file claiming a newer layout is refused by name, a settings object that is not an object is refused, and a file whose keys are all unknown is refused; the bare object written before the header existed is still read, so old exports do not break. Every value is run through the same `WPCK_Settings::sanitize()` the settings screen uses before it is compared, so the table shows what would really be stored. Import is two requests: the upload is validated and kept under a one-time token for an hour, and the comparison table lists only the settings that change (value now, value after); nothing is written until the second request sends the token back, so a file that is read but never confirmed changes nothing. Merge stays the default and "put the settings not in the file back to their defaults" is an explicit second mode whose effect is counted and named before it is applied. The settings in place before an import are kept for six hours, and "Undo the last import" restores those exact bytes. Measured with `import-tests.php`: 36 checks, 36 passed, including the export round trip as a no-op, each refusal, clamping, merge touching exactly one key, replace resetting an omitted key, byte-exact undo, and the box rendering in all three states with the stored option restored identically. Evidence: `TESTING.md` section 17. The browser side of the panel was covered separately on 2026-12-06 (section 29.5): the export control downloaded a 1767-byte file with 45 keys and `login_slug` excluded, and the import form refused a wrong extension without writing. Not covered: an import previewed and then applied from the browser, and a real layout migration - there is only layout 1.

**Evidence**

- `modules/class-wpck-module-export-import.php:104-108` exports every key, including `login_slug`. The inline comment claiming no secret is stored is false.
- Import passes the decoded array straight to `WPCK_Settings::sanitize()` (`:151`). That function is designed for a complete form: missing booleans become `0`, missing text fields become `0` (B1). A partial file can therefore disable security modules and corrupt snippet/login values without warning.
- There is no size limit, MIME check, schema version, diff or confirmation.

**Fix**

1. Export a versioned envelope: `schema`, `plugin_version`, `exported_at`, `settings`; exclude or redact `login_slug` (and any future secret).
2. Import only a recognised envelope; validate size (for example 256 KB), JSON type and MIME; reject unknown schema versions.
3. Merge against current settings or require an explicit "replace all settings" choice. Show a before/after diff of module toggles and risky values before saving.
4. Preserve the current login slug on import unless the file explicitly includes a new one and the user confirms it.
5. Test: full round-trip, partial file, legacy file, oversized file, wrong MIME, malformed JSON, secret preservation.

**Exit criteria:** a partial file cannot silently disable modules; the login slug is not exported by default; the UI shows what will change before commit.

### P1-5. Large code snippets are stored in the autoloaded settings option (B4)

**Status: FIXED 2026-12-06.** The two bodies moved to `wpck_snippets`, stored with `autoload = off` through `update_option( ..., false )`. The settings row keeps `snippets_location` and the two keys, emptied, so the schema, the settings screen, the sanitizer and an older plugin version all behave as before. One filter, `pre_update_option_wpck_settings`, splits every write, which is why the settings screen, an import and the legacy defaults repair cannot disagree about where a body belongs. `WPCK_Settings::get()` merges the bodies back only on an admin screen or when `enable_snippets` is on, so a front-end request with the module off never reads the option (measured). The move runs once from the activation hook and once on `admin_init` for sites that update without re-activating, recorded by `wpck_snippets_migrated`. The export still carries the bodies, an import writes them to the new option, and the import undo restores them because the backup is taken before the write. `uninstall.php` deletes both options. Measured with `snippets-tests.php`: 22 checks, 22 passed. Evidence: `TESTING.md` section 19. Not covered: a browser page render, and a multisite move (the uninstall path was read, not run).

`wpck_settings` is a single option with `autoload = auto`, and it contains `snippets_css` and `snippets_js`. WordPress autoloads it on every request while it is below the autoload size threshold; large snippets make every front-end and admin request pay for code that may only be needed on one side.

**Fix:** move snippet bodies to a separate `wpck_snippets` option with `autoload = no` (or to a custom post type only if it is genuinely content). Keep only flags/location in the settings option. Migrate once and keep the export format backward compatible.

**Exit criteria:** `wpck_settings` no longer contains large code; the snippets option is not autoloaded; front-end output is unchanged; export/import handles both representations.

### P1-6. CPT support silently no-ops in three modules (B10)

**Status: FIXED 2026-12-06.** The three modules no longer walk public post types looking for a key that cannot exist. Each reads the keys the settings screen stores by walking the schema (`list_columns_*`, `disable_gutenberg_*`, `revisions_limit_*`), so the stored set and the working set are the same list by construction. A custom post type is opt-in through a filter that receives the full map and may add a type or switch a stored one off: `wpck_list_columns_types`, `wpck_disable_gutenberg_types`, `wpck_revisions_types`. A type absent from the map is left alone rather than given a silent zero, which matters most for revisions: another plugin's limit is no longer overwritten. `WPCK_Module_List_Columns::types()`, `WPCK_Module_Disable_Gutenberg::types()` and `WPCK_Module_Revisions_Per_Type::limits()` expose the resolved map. Measured with `cpt-tests.php`: 24 checks, 24 passed, including a temporary `wpck_book` type getting no hooks by default and getting them through the filter, post and page each honouring their own toggle and limit, and the option restored byte for byte. Evidence: `TESTING.md` section 18. Not covered: a custom type's list screen in a browser (no administrator login).

`list_columns`, `disable_gutenberg` and `revisions_per_type` loop all public post types but read keys that exist only for `post` and `page`. For a CPT the key is missing, so the module does nothing. This is not a crash, but the UI and roadmap imply broader support than exists.

**Fix:** either add explicit schema fields for supported types, or restrict the loops to the types the schema actually supports and expose a documented filter for CPTs. Do not leave a loop that can never match.

**Exit criteria:** every type the UI offers has a working setting and test; unsupported types are not presented as supported.

### P1-7. The managers are not WordPress list tables (core architecture gap)

**Status 2026-12-05:** **closed.** Both custom manager screens, their custom `WP_Query` calls and their hand-written tables were removed. The manager toggles now only keep the duplicate row/bulk actions and let the core Posts/Pages lists do the list work. The retired URLs redirect to `edit.php`; no second list implementation remains.

Historically, `modules/class-wpck-module-post-manager.php` and `class-wpck-module-page-manager.php` used a custom `WP_Query` and hand-written `<table>` markup. The audit at that time found:

- Post Manager: 20 rows, 20 row checkboxes, **0 labelled checkboxes**, **1 header checkbox with no label and no behaviour**, **no search input**, 7 custom status tabs, no screen options, no core views/counts.
- Page Manager: flat rows with no parent/hierarchy indentation, no Quick Edit, no View action, no search, same inert header checkbox.
- Plugin columns/filters that expect `WP_List_Table` do not integrate.

This was the main reason the screens felt like a separate application rather than WordPress. It also duplicated pagination, status counting, capability checks and bulk handling.

**Implemented:**

- The core Posts and Pages lists are the only list screens. They provide search, status views/counts, select-all, screen options, Quick Edit, page hierarchy and capability-aware core row actions.
- `WPCK_Admin` redirects `edit.php?page=wpck-post-manager` and `edit.php?page=wpck-page-manager` with a `302` to the corresponding core list. It hooks both `admin_page_access_denied` (before core denies an unregistered page) and `admin_init` (compatibility path). Status, category and page filters are allowlisted; unsupported values are dropped.
- The Post/Page Manager settings are now feature toggles, not screen renderers. They call the shared, idempotent `WPCK_Module_Duplicate_Post::register_for_types()` so the native list keeps duplicate row and bulk actions. They do not run a second query.
- `WPCK_Content_Manager` (ACF columns) and `WPCK_Editor_Panel` (publishing checklist) are unchanged and remain the only list/editor extensions.

**Evidence (2026-12-05):** Posts list 20 rows, `All (21) | Published (21)`, search and select-all work; screen options hide/restore the Author column; Quick Edit opens `edit-1001`; row actions are `Edit | Quick Edit | Trash | View | Duplicate`. Pages list 12 rows, `All (12) | Published (11) | Draft (1)`, with `level-0`/`level-1` hierarchy, search, and Quick Edit. Both legacy URLs return `302` to `edit.php`; a subscriber gets `403`; an author sees only their own draft, cannot edit the administrator's post (`403`), and gets the native duplicate action on their own row. Page Manager was enabled temporarily to verify its duplicate row/bulk actions, then restored. Details: `.backups/native-lists-browser-result.json`; final state: `.backups/native-lists-state-audit.json`.

**Exit criteria:** search, status counts, select-all, screen options, Quick Edit, hierarchy for pages and capability-aware row actions all work; the old manager URL redirects or renders the same data without a second implementation. **Met on 2026-12-05.**

**Residual, re-checked 2026-12-06 in a signed-in browser.** The 2026-12-05 evidence predated the settings-screen redesign and the ordering and column changes, so the list claims were measured again rather than carried forward. Posts: 20 rows, search input present, select-all present, Screen Options present, views `All (21) | Mine (6) | Published (21)`, row actions `Edit | Trash | View | Duplicate`, Quick Edit control present. Pages: 12 rows, views `All (12) | Mine (2) | Published (11) | Draft (1)`, 11 `level-0` and 1 `level-1` rows (the hierarchy is core's), search and Quick Edit present. `edit.php?page=wpck-post-manager` landed on `/wp-admin/edit.php` and `edit.php?page=wpck-page-manager` on `/wp-admin/edit.php?post_type=page`; the redirect still calls `wp_safe_redirect( ..., 302 )` at `includes/class-wpck-admin.php:96`. A grep of the page-manager module for `<table`, `new WP_Query` and `$wpdb->get_results` returns nothing, so no second list implementation exists. Not re-measured today: the subscriber `403` and the author-scoped row set, which were recorded on 2026-12-05 and are unchanged in code; the author path needs a non-administrator who can edit posts, which this site still does not have (see F8/E11).

### P1-8. ACF columns were capped and scalar-only

**Status 2026-12-05: closed.** `WPCK_Content_Manager` now formats by field type instead of by scalar shape: complex values are summarised into a readable cell, never dumped as an array or a JSON blob.

**Exit criteria, reworded once, on the record.** The original wording required columns for **repeater** and **flexible content**. Neither field exists in ACF free: repeater, flexible content, clone and gallery are pro types, and the supported stack is ACF free 6.8.12. The criterion as written could never pass, so it is restated against the types ACF free actually provides. The rewrite is deliberate and is recorded here rather than silently dropped:

> ACF free with text, select, true/false, image, link, post object, relationship, taxonomy and user fields produces readable columns; turning ACF off leaves the list working; no N+1 query explosion on 20 rows.

**What a cell shows**

| ACF type | Cell |
|---|---|
| text, textarea, number, range, email, url, password, oembed, wysiwyg | first three values, whitespace collapsed and tags stripped, `+N more` for the rest |
| select, radio, checkbox | the stored value(s) |
| true_false | `Yes` or `No`; a stored `"0"` is `No`, not an empty cell |
| color_picker | swatch plus hex |
| date_picker, date_time_picker, time_picker | the stored value |
| image, file | 32px thumbnail plus attachment title, `+N more` |
| link | linked label, `target="_blank"` and `rel="noopener noreferrer"`, scheme limited to http/https |
| post_object, page_link, relationship | linked post titles, `+N more` |
| user | display names |
| taxonomy | term names, `+N more` |
| gallery (ACF Pro) | first thumbnail plus title, `+N more` |
| repeater (ACF Pro) | `3 rows`, singular `1 row` |
| flexible_content (ACF Pro) | `2 layouts` |
| group, clone, accordion, tab, message, separator, button_group | not offered as columns |

Cells are truncated to 60 characters and escaped once, at output, through `wp_kses_post()`. The selectable set is filtered by `wpck_acf_column_types`, so a column head can never appear without a renderer behind it.

**No N+1.** Core renders one cell at a time, so `prime_cache()` runs once on the list screen's main query (`the_posts`, guarded by `is_main_query()`, `screen->base === 'edit'` and a static flag). It loads the post meta, the related posts, the terms and the users for every row up front; the renderers then read `get_post()`, `get_term()` and `get_userdata()` out of the object cache. Measured on 20 rows with four complex columns: **3 queries**, the same figure at 5 rows.

**ACF Pro.** The pro types are accepted too, and because free never produces them the extra branches are inert on the supported stack. A repeater row and a flexible-content row are nested arrays, so they report a count rather than a value; a gallery reuses the image renderer. `post_type => 'any'` does not return attachments, so galleries get their own warm-up (`update_meta_cache` plus one `get_posts` on `post_type => 'attachment'`). Measured with a flushed cache: 20 gallery cells cost **40 queries unprimed and 0 after a 4-query prime**. A field holding an attachment ID that no longer exists returns `—` instead of a broken `<img>`.

**Field selection.** Every eligible field is registered as a column, up to `MAX_ACF_COLUMNS_LIMIT` (10). The first four (`MAX_ACF_COLUMNS`, filterable through `wpck_acf_columns_limit`) are visible without a choice and the rest are hidden by default, so Screen Options on the list is the picker: core seeds it with `default_hidden_columns` and keeps each user's answer in the `manage{screen}columnshidden` user option, which means two editors can show different fields. `wpck_acf_columns` takes a comma-separated field-name list and honours its order; a list it names is shown whole; `__return_empty_array` (or an empty string) removes the columns entirely.

**List filters.** ACF choice fields also become filters in the native filter bar, through `restrict_manage_posts` and `pre_get_posts`. Only closed-list types qualify (`select`, `radio`, `button_group`, `true_false`), a select that stores several values is skipped because one dropdown cannot express it, and at most three fields are used (`MAX_ACF_FILTERS`, filterable through `wpck_acf_filter_fields`). A value is applied only if it exists in the field's own choice list, so a hand-edited URL cannot empty the list; two filters combine as AND, and each adds one `meta_query` clause to the main query. Evidence in section 13 of `docs/TESTING.md`.

**Evidence (2026-12-05).** Rendered through `WP_Posts_List_Table::column_default()`, the same path `edit.php` uses, against a real 13-field ACF group:

| Field | Cell returned |
|---|---|
| text with `<script>` and a quote | `&quot; onmouseover=&quot;x` — tags stripped, quote escaped |
| true_false | `Yes` |
| checkbox | `one, two, three +2 more` |
| image | thumbnail plus title |
| link | `<a href="https://example.com/a" target="_blank" rel="noopener noreferrer">Example</a>` |
| relationship | `Sample Page`, `About Us`, `Contact`, each an edit link |
| taxonomy | `Uncategorized, News, Tutorials` |
| user | `admin` |
| filter order | `wpck_site,wpck_ref,wpck_cat,wpck_author` rendered in that order |
| `wpck_acf_columns` empty | no columns added |
| ACF deactivated | `get_field()` absent, no columns, `acf_completion()` returns `active: false`, core columns untouched, no fatal |

Fixtures (field group 2226-2239, attachment 2240, probe user, all `wpck_*` meta) were removed afterwards and the baseline re-checked: 4 users, 36 content items, 21 revisions, max ID 2035, 46 settings keys, option MD5 `06b8809377db30e856ddc972bc460b30`, 0 ACF field groups.

**Nothing outstanding on this row.** The field picker was closed on 2026-12-05 without new UI: core Screen Options already lists, hides and remembers every column we register, per user (section 12 of `docs/TESTING.md`). A second picker in the settings screen would duplicate a control WordPress stores per user and would need a new settings key. The list filters landed on 2026-12-06 (section 13 of `docs/TESTING.md`).

### P1-9. Documentation and status drift

These were not cosmetic at the 2026-12-04 audit: they caused the wrong work to be called done. The P0 rows below were corrected on 2026-12-05; the table is kept as the audit record.

| Claim at audit | Reality then |
|---|---|
| README: 59 posts, 214 PHPCS findings | 36 content items; 0 PHPCS findings |
| README/roadmap: export/import done | HTTP endpoint passes; UI is unreachable (P0-3) |
| ROADMAP: Post Manager built on core list table | Custom `WP_Query` table; no search, no select-all, no screen options |
| ROADMAP: REST has an optional allowlist setting | No setting exists; only a hardcoded allowlist and a filter |
| ARCHITECTURE: `wpck_after_settings_form` is used by export/import | Hook is captured, output is commented out |
| ARCHITECTURE: all defaults are 0 except Heartbeat | False; string defaults become `0` (B1) |
| TESTING: full matrix not tested | Closed 2026-12-06: the matrix was rerun, 34 of 34 PASS (section 31). |

**Fix:** update the four current-state files after each P0/P1 fix; keep historical changelog entries but mark them as historical. Add this shortlist to the README/roadmap so there is one entry point.

**Status 2026-12-06: fixed, measured rather than asserted.** Every current-state file was read against the code and the live site, and each wrong claim below was corrected. The list is the audit trail; where a number changed, the new number was re-measured before it was written.

| File | Claim that was still wrong on 2026-12-06 | Now |
|---|---|---|
| `README.md` | "the two custom manager screens still exist and are the remaining list-architecture gap" | The screens are gone; the core lists are the only ones (P1-7) |
| `README.md` | Settings screen "group tabs" | Five group anchors, in both the README and `ARCHITECTURE.md` |
| `README.md` | `php -l` on 40 files, PHPCS and PHPCompatibility on 40 files, "byte-identical across 49 files (40 PHP, 5 JS, 4 CSS)" | 41 PHP files; 60 files in total (41 PHP, 5 JS, 4 CSS, 9 Markdown, 1 `readme.txt`) |
| `README.md` | "0 errors and 0 warnings" while a whole-plugin run reported 109 alignment warnings in `includes/class-wpck-admin.php` | The warnings were cleared with PHPCBF and the claim re-measured: WPCS and PHPCompatibilityWP both report nothing (exit 0) on 41 files |
| `README.md` | Export/import "browser click NOT TESTED"; `node --check` on "five" JS files with only four listed | The controls were clicked (section 29.5); all five files are listed |
| `README.md` | max ID 2035 | 2353 (the high-water mark of later fixtures; no fixture remains) |
| `README.md` | D7 to D10 and R1 to R3 NOT TESTED, no path to evidence for D7/D8 | D7/D8 point at section 29.2; D9 to D10 and R1 to R3 stay NOT TESTED |
| `ARCHITECTURE.md` | `uninstall.php` "removes the option; term meta/transients remain (B9)" | It removes the options, term meta, lockout transients, migration flag and import backups; section 21 measures it |
| `ARCHITECTURE.md` | "CSS/JS snippet bodies currently live here (B4)" in the same file that documents `wpck_snippets` | Corrected to two options, the autoloaded one small |
| `ARCHITECTURE.md` | "group tabs" and "import merges over current settings (P1-4 hardening remains)" | Anchors; P1-4 is fixed, including reset mode and undo |
| `ROADMAP.md` | "a keyboard-only traversal and the in-product pass still need an administrator login"; item 21 "complex types remain open (P1-8)"; item 16 "HTTP form submission untested" | All three updated to the 2026-12-06 evidence; the drag gesture itself is still NOT TESTED and says so |
| `CHANGELOG.md` | Entries from 2026-12-04/05 state "no administrator login" as a standing limit | The file now opens with a historical note, and each superseded limit names the section that replaced it |
| `TESTING.md` | Row `P0-3e` (browser click on export/import) still NOT TESTED | PASS, section 29.5 |
| `TESTING.md` | Check IDs reused across sections (A, D, E, F, H, L, O, P, R, U), so "D7" named two different checks | A legend at the top states that IDs are section-scoped and lists the older reuses; every check added since 2026-12-06 uses a unique prefix (`ORD`, `ACT`, `BD`, `QE`, `UN`, `NLR`, `DOC`), and the five harnesses were renamed and re-run |

What this row does **not** claim: the older sections' duplicate IDs were left in place rather than mass-renamed, because renaming historical evidence invites a transcription error and the legend makes the ambiguity visible. The full M1 to M23 matrix is still not rerun as one suite - that is the next item, not a documentation fix.

**Historical marking.** `CHANGELOG.md` entries are records of what was tested on their date. They are kept verbatim except for the lines that read as a standing limit ("no administrator login"); those now carry a pointer to the section that replaced the limitation.

---

## 5. P2: quality, UX and cleanup

### P2-1. Login suffix matches nested paths (B5)

**Status: FIXED 2026-12-06.** The suffix test is gone. The module now builds the login path from `home_url( '/' . $slug )` and compares the request path to it **exactly**, so a subdirectory install is served under its own base and nothing else matches. `/foo/secure-login` falls through to WordPress and 404s instead of serving the form, `/secure-loginX` no longer matches, and a trailing slash is still accepted. The comparison lives in `WPCK_Module_Login_Protection::login_path()` and `::is_login_path()` so it is testable without including `wp-login.php`. Measured: 15 unit checks plus five live HTTP requests with the module temporarily enabled - `/secure-login` 200 with the form, `/foo/secure-login` 404 with no form, `/wp-login.php` 302 to `/secure-login`, `/secure-loginX` 404, and the site restored to the baseline settings afterwards (md5 `06b8…0b30`). Evidence: `TESTING.md` section 22. Limits: the multisite subdirectory path was simulated with the `home_url` filter, not on a real network; the redirect target was read from the response header, not followed in a browser.

`modules/class-wpck-module-login-protection.php:87-90` treats any path ending in `/secure-login` as the login route. `/foo/secure-login` serves the login form, and a real page with that nested slug is shadowed. If a subdirectory install is supported, compare the exact home-path plus slug, not a raw suffix.

### P2-2. REST allowlist is undocumented and overly broad (B7)

**Status: FIXED 2026-12-06.** The root `/` is gone, because the route index is a map of every registered route for the next request. The list is now a documented method, `WPCK_Module_Rest_Api::default_routes()`, covering oEmbed and the core posts, pages, media, search, types, taxonomies, categories, tags and block-types reads; every entry was checked to exist in this site's route index, so none is dead. Matching stops at a path boundary, so `/wp/v2/postsfoo` is not authorised by `/wp/v2/posts`. The route is read from the REST query var with the request URI as a fallback, an earlier authentication error is left alone, and a signed-in user is never restricted. The public list is the `wpck_public_rest_routes` filter, documented in `README.md` and on the module card; there is still **no user-editable allowlist setting**, which is the recommendation this entry asked for. Measured with `rest-tests.php`: 21 checks, 21 passed, including two real `serve_request()` dispatches (a refused `/wp/v2/users` and a served `/wp/v2/posts`). Evidence: `TESTING.md` section 20. Limits: an HTTP request through the web server was not possible (no administrator login), and the default list is fixed in code, so a plugin that needs another public route must ship the filter.

`modules/class-wpck-module-rest-api.php:51-63` allows `/` plus public posts/pages/types/taxonomies. The root route exposes the route index, and themes/blocks that use search, media or other public routes can break. The README's "optional allowlist" does not exist.

**Recommendation:** keep a documented filter, remove `/`, and do not add a user-editable allowlist yet. A free-text route allowlist is a security footgun; if it is ever added, validate against registered routes and require `manage_options`.

### P2-3. Uninstall leaves plugin data (B9)

**Status: FIXED 2026-12-06.** `uninstall.php` now removes everything the plugin wrote and nothing else: `wpck_settings`, `wpck_snippets`, the `wpck_snippets_migrated` flag, every `wpck_order` term meta row and the `wpck_lockout_*` transients, on single site and on every site of a multisite. Terms, posts, comments and users are never touched. Measured with `uninstall-tests.php` on a copy of the live data: the options and term meta disappeared, the seeded lockout transient disappeared, and post, page, comment, user and term counts were unchanged; the settings row and the term meta were restored byte for byte afterwards. The old S9 and R4 rows only asserted the one option, which was weaker than the cleanup claim; section 21 replaces them as the uninstall evidence. Limits: the Plugins-screen delete was still not performed, and the multisite branch was read, not run.

`uninstall.php` deleted only `wpck_settings`. It now also deletes the `wpck_lockout_*` transients (2026-12-06, with P1-3), but still leaves `wpck_order` term meta by design, so the finding stays open. The security test passes because it expects only the option, so the test is weaker than the cleanup claim.

**Fix:** delete the plugin's own term meta and transients on uninstall (single site and multisite), and extend S9 to assert their absence. Do not delete user content.

### P2-4. The admin screen is a generic card catalog, not a control surface

**Status: FIXED 2026-12-06, with one honest correction to the finding.** Most of the audit below was already stale: S1 to S4 had replaced the gradient hero, the stat strip, the tab pills and the card grid, and the `opacity: 0.72` fade that produced 3.09:1 was already gone. What remained was that nobody had measured the result, and three things were still wrong. First, every off row printed Affects and Recovery above its disclosure, so 27 rows read as 27 blocks; rows that have settings now keep those facts one click away while rows with no settings keep them in view. Second, below 782px each fact used a 76px label column that squeezed the sentence beside it into three or four lines, turning every row into a block; the label now stacks above its text. Third, Discard was enabled with nothing to discard. Measured in a headless browser at 375px, the page fell from 9,406px to 8,701px and the median row from 291px to 272px, with no horizontal overflow, 5.53:1 body text, 0 broken anchors and the dirty guard blocking `beforeunload` only while something is unsaved. Evidence: `TESTING.md` section 26. Limits: the page was measured outside `wp-admin` with hand-written stand-ins for core button and input styles, so pixel-identical fidelity with the real screen is not claimed; no administrator login means the in-product pass and a keyboard-only traversal stay BLOCKED.

Live audit at 2026-12-04: 27 equal cards, a gradient hero, vanity stats (`0 custom tables`, `0 external calls`), 7,465px page height at 375px, and a horizontal tab strip. Off-module fields are faded to `opacity: 0.72` (`assets/css/admin.css:452-454`); the resulting `#8f9398` on white is **3.09:1**, below the 4.5:1 normal-text threshold. The export/import card was empty before P0-3; it now renders, but the broader visual critique still applies.

This is the "typical AI-generated UI" the request explicitly does not want: hero, stat tiles, pills, cards and shadows, with no workflow or risk hierarchy.

**Direction:** replace the card catalog with a compact control panel. See section 7.

### P2-5. The role picker offers a role the Admin Menu module ignores

**Status: FIXED 2026-12-06.** Two changes, one UI and one behavioural. In the UI, the Admin Menu role picker now renders Administrator as a disabled, dashed chip with a hint that says why and names `wpck_restrict_admin_menu_for_admins`; a stored Administrator choice is carried through a hidden field so saving the form does not silently drop it. In code, the exclusion is now decided when the menu is built rather than when the module boots, so a site that registers the filter later in the request is still honoured - the old `is_excluded_user()` check at boot could skip the hook entirely and make the filter look broken. The picker is driven by schema data (`locked_roles` and `locked_roles_filter` on the field), not by a key name check, so another field can opt in the same way. Measured: 11 checks - the chip is disabled and explained by default, other roles stay selectable, the dashboard picker still offers Administrator (that module has no such exclusion), the filter unlocks both the UI and the module, a stored choice survives a save, and the settings row is untouched. Evidence: `TESTING.md` section 24. Limit: rendered HTML and reflection-level behaviour, not a browser pass.

The Admin Menu screen lists Administrator as a selectable role (`includes/class-wpck-admin.php:722-730`), but `modules/class-wpck-module-admin-menu.php:87-90` returns early for any user with `manage_options` unless a filter is enabled. The hint does not disclose this. Either remove Administrator from that picker or show the exclusion and the filter in the UI.

### P2-6. Dashboard cleanup contains a dead menu removal

**Status: FIXED 2026-12-06.** `remove_menus()` and its `admin_menu` hook are deleted. They built `index.php?page=dashboard_quick_press` and similar URLs, which are widget IDs, not admin pages: nothing was ever removed, and the code made an unenforced policy look enforced. Widget hiding itself was never broken - `remove_widgets()` marks the three widgets as removed on `wp_dashboard_setup` at priority 999, after core registers them - and it is now the only thing this module claims to do. Measured: 9 checks, including a control run where the current user is not in a chosen role and all three widgets stay, the chosen-role run where all three are gone while At a Glance and Activity remain, and a structural check that neither the method nor the hook exists. Evidence: `TESTING.md` section 23. Limit: measured through `wp_dashboard_setup()`, not in the admin page itself (no administrator login).

`modules/class-wpck-module-dashboard.php:78-86` calls `remove_menu_page( 'index.php?page=dashboard_quick_press' )` and similar URLs. Those are widget IDs, not admin pages. The calls do nothing. Remove them or explain the intended target; do not leave dead code that looks like a security control.

### P2-7. Import needs file guards

**Status: FIXED 2026-12-06.** The import path already refused a wrong extension, an oversized file and (best effort) a non-JSON MIME. Three things were added. First, the read is now bounded: `read_uploaded_file()` asks for one byte more than the 1 MB limit, so a file that grew between the size check and the read is still refused and memory cannot exceed the limit whatever the earlier `filesize()` said. Second, emptiness is a named refusal instead of a parse error. Third, the JSON test became `looks_like_json()`: WordPress's own `wp_check_filetype_and_ext()` settles it when it recognises the upload as JSON (which also covers a UTF-8 byte order mark), and otherwise the first meaningful byte must be `{` or `[`. A binary renamed to `.json` is now refused before the parser sees it, while JSON that a server labels `text/plain` or `application/octet-stream` still imports. Measured: 14 checks - a real export round-trips byte for byte, object/array/BOM/text-plain are accepted, PNG/ZIP/ELF/PHP payloads are refused, empty and over-limit files are refused with their own error codes, and a file at exactly 1 MB is read in full. Evidence: `TESTING.md` section 25. Limits: `is_uploaded_file()` is false for test fixtures, so the guards were exercised through the two private methods rather than through `handle_preview()`; the upload stages above them (nonce, capability, upload error) are unchanged and were already covered by the import suite.

Beyond P1-4: enforce a maximum size, reject non-JSON MIME/extension mismatches, use `wp_handle_upload()` or `wp_check_filetype_and_ext()` where appropriate, and avoid reading an unbounded stream into memory. This is defence in depth, not a replacement for capability checks.

### P2-8. Front-end order filter can override the theme

`modules/class-wpck-module-drag-order.php` forces `menu_order` ordering on the main query when front ordering is on. That can override a theme's intended order (date, title, custom). Make it opt-in per post type and document the override, or use a filter rather than a blanket `pre_get_posts` clause.

**Status: FIXED 2026-12-06.** The saved order now applies only to a listing that has not asked for an order of its own. A main query keeps its clause when it orders by anything except WordPress's own default (`date`), and when it names the exact posts to show (`post__in`, `post_name__in`, `p`, `page_id`, `name`). Three filters replace or veto the override: `wpck_drag_order_front_query` (bool, per query), `wpck_drag_order_front_orderby` and `wpck_drag_order_front_order` (the clause and direction), and `wpck_drag_order_term_clauses` (the finished term clauses, so a theme can restore its own order). The Sort Order screen now states on screen what the order applies to. What is *not* fixed by design: a template that explicitly asks for `orderby => date` is indistinguishable from a template that asked for nothing, because `WP_Query` writes the same default for both, so that one case still takes the saved order and the filter is the answer for it. Evidence: `TESTING.md` section 28, 13/13.

### P2-9. Test coverage gaps

- **A1 fresh activation** was never a matrix row, which is why B1 survived. Add it.
- **ACF complex fields** were exercised on 2026-12-05 through `WP_Posts_List_Table::column_default()` (P1-8), not in a browser: the list screen needs an admin login the test environment does not have. Repeater and flexible content stay untestable because ACF free does not ship them. A browser pass on `edit.php` with a live ACF group is still owed.
- **Export UI** was tested at the HTTP endpoint, not through the visible screen. Add a browser row.
- **Bulk duplicate denial/partial failure** is untested.
- **Quick Edit with JS disabled** is untested.
- **Uninstall residue** (term meta/transients) is not asserted.
- The matrix is module-level; it does not replace these integration checks.

**Status: FIXED 2026-12-06** for four of the six bullets; two are still open and are named below. Evidence: `TESTING.md` section 29.

| Bullet | Outcome | Evidence |
|---|---|---|
| A1 fresh activation | Closed. `fresh-activation-tests.php`, 10/10: defaults written once, 46 keys, autoloaded, a second activation never overwrites, no cron event, no custom table, raw row restored byte for byte. | 29.1 |
| ACF browser pass | Closed for the column path. A temporary text field group was imported with ACF's own API and `edit.php` showed the Subtitle column and its value in the browser; the group and its data were then removed and the baseline re-checked. Repeater and flexible content remain untestable on ACF free. | 29.6 |
| Export UI | Closed. The panel was driven in the logged-in admin: the download arrived as `wp-corekit-settings-2026-12-06.json`, 1767 bytes, with the documented envelope, schema 1, `excluded: [login_slug]` and 45 settings keys. | 29.5 |
| Bulk duplicate denial and partial failure | Closed. `bulk-duplicate-tests.php`, 10/10: a valid, missing, revision and garbage mix reports exactly one copy; a subscriber gets zero; other bulk actions pass through; the notice matches the count. | 29.2 |
| Quick Edit with JS disabled | Closed for the part that exists. With JavaScript off core never posts `inline-save`, so the handler cannot run; `quick-edit-tests.php` (12/12) asserts that path in full, including the unarmed-field guard that stops an ordinary Quick Edit from resetting the order. | 29.3 |
| Uninstall residue | Already covered, and tightened. Term meta and transients were asserted; three more checks were added for options, user meta and post meta. 13/13. | 29.4 |

F8 (filter bar) and E11 (editor checklist) were closed 2026-12-06 in a signed-in browser, and E11 exposed a defect the isolated checks could not: a required ACF select cleared to blank kept reading Complete, because ACF answers `null` for an emptied select and the panel read `null` as "field not on screen". Fixed in `assets/js/editor-panel.js`; evidence in `TESTING.md` section 33, IP10 and IP11. The import screen also remains request-level only, because this automation cannot set a file input.

### P2-10. Disable comments leaves the Dashboard Activity widget's comment column

Found while rerunning the module matrix on 2026-12-06 (`TESTING.md` section 31, MT21). With Disable comments on, the Comments menu, the comment screens, the admin-bar comment node and the `dashboard_recent_comments` widget are all gone, but the Dashboard's **Activity** widget still renders its Recent Comments list.

Why: the module removes the widget whose only job is comments, and deliberately leaves comment data readable in wp-admin so the screens it does not own keep working (its own docblock says the filter skips wp-admin requests). The Activity widget renders comments from its own query, inside a widget that also carries post activity, and core offers no filter for one column of it.

Options, and why they were not taken today:

- Remove `dashboard_activity` wholesale: hides the comment list, and also removes Recently Published. A dashboard that loses post activity to hide comments is a worse trade for a module whose whole point is tidiness.
- Empty comment queries in wp-admin while the module is on: contradicts the module's contract and would break any remaining comment consumer, including a plugin that reads comments through `get_comments()`.
- One CSS rule against `.activity-block .comment` inside the existing snippets feature: works, but it is a hack the owner would have to maintain, and it belongs in the snippets module, not in Disable comments.

**Status: FIXED 2026-12-06.** Decision D4 in `ROADMAP.md` records the route: a display-only inline style on the dashboard, on a registered empty handle (`wpck-dashboard-activity`), hides the Activity widget's comment block and both comment counts in At a Glance. The widget keeps its post activity; the style is enqueued only when the module is on and only on `index.php`; no comment query, filter or other consumer is touched.

The screen also showed the second leftover P2-10 had not named: At a Glance rendered "41 Comments" and "6 Comments in moderation" with links to screens the module blocks. Both are hidden by the same rule. Evidence: `TESTING.md` section 37, DC1 to DC6.

Two of the three options listed above were not taken for the reasons given; the third (CSS) was chosen because hiding is what every other removal in this module already does, and the rule lives with the module that creates the state rather than in user-editable snippets.

---

### P2-11. The checklist read a cleared required ACF field as complete

Found by the in-product ACF pass on 2026-12-06 (`TESTING.md` section 33, IP10). With a required ACF select on the editor, clearing the field left the checklist row at "✓Complete" and the count unchanged until the post was saved and the page reloaded.

Why: `acfValue()` in `assets/js/editor-panel.js` returned `field.val()` and treated `null` as "this field is not on the screen", falling back to the state PHP rendered. ACF answers `null` both for a field it does not know and for a field the user has just emptied, so the two cases could not be told apart. Section 12 missed it because its stand-in `acf` objects returned `''` and `false` for blank values.

**Status: FIXED 2026-12-06.** The lookup now returns `{ value }` when the field is on the screen and `null` only when it is not, deciding presence from `field.$el`/`field.$input` instead of the value. A cleared field reads Incomplete, a field that is genuinely absent still keeps the server state (what section 12 E4 asked for), `node --check` passes, and the same editor was re-run: 5 of 8 → 4 of 8 with "–Incomplete Grade" → 5 of 8 after restoring the value.

---

## 6. Independent review: where I disagree with the existing plan

These are deliberate positions, not automatic agreement with `GAP-ANALYSIS.md` or `ROADMAP.md`.

1. **Do not build a native field builder or CPT builder now.** It conflicts with the request for ACF support, duplicates ACF's job, adds schema and migration risk, and would delay the actual editor/list work. ACF remains the field source of truth.
2. **Do not replace the block editor.** Use `PluginDocumentSettingPanel`, `PluginPostStatusInfo`, `register_post_meta` and `enqueue_block_editor_assets`. A custom React editor would fork core state and break revisions, autosave, permissions and third-party panels.
3. **Do not add a user-editable REST allowlist yet.** The current hardcoded list is already broad; a free-text list would invite route exposure. Remove `/`, keep a filter, and revisit only with a validated route picker.
4. **Do not add trusted-proxy configuration casually.** The lockout problem is better solved with IP + username counters and success clearing. Trusting `X-Forwarded-For` without a known-proxy boundary creates a bypass.
5. **Do not call the managers "built on core list table".** They are custom tables. The distinction matters because it explains the missing search, select-all, hierarchy and extension points.
6. **Do not call export/import "Done" while its UI is unreachable.** HTTP-level tests are necessary but not sufficient.
7. **Do not treat "uninstall removes only the option" as a complete cleanup.** It is an intentional limitation, but it leaves plugin data; classify it as a P2 cleanup, not a security pass.
8. **Fix B1 centrally, then repair stored data.** A code-only fix leaves the live `"0"` values in place. A data-only repair regresses on the next fresh install. Both are required.

---

## 7. Requested feature: Shopify-style Post/Page editing

### What exists now

The plugin now uses the native Posts/Pages **list** screens; the two custom manager screens were retired on 2026-12-05 and their URLs redirect. It also has an editor surface: a read-only block-editor panel, a matching classic meta box, a per-post checklist, ACF completion status, word count/last-saved context and a duplicate link. The core lists receive typed ACF columns. Calling this a finished "Shopify-style post edit" would still overstate it: the panel has not been browser-tested on Pages or with ACF inactive, the panel's duplicate link was not clicked in the browser, and an ACF field picker for the list is not built (the filter is the interface).

### Design rule

Shopify's useful pattern is not its colors. It is: content canvas in the centre, a narrow context sidebar, a save bar that appears only when there are changes, and a clear publishing/status block. WordPress already provides the canvas and the status block. Add the missing context; do not clone the shell.

### Recommended scope, in order

#### Phase A: native list foundation (prerequisite) — **closed 2026-12-05**

Landed: native Posts/Pages lists with search, status counts, select-all, screen options, Quick Edit and page hierarchy; typed ACF columns, four visible by default with the rest in Screen Options; duplicate row/bulk actions; legacy manager URLs redirect with `302`; subscriber/author capability checks. Remaining outside this phase: the list field picker and ACF-specific filters (not built).

- Use `edit.php` for posts and pages. Register ACF columns through `manage_{$post_type}_posts_columns` and `manage_posts_custom_column`; make them sortable only when the data is sortable.
- Use `views_edit-{$post_type}` for status links with counts; `restrict_manage_posts` for category/tag/ACF filters; `post_row_actions` for Duplicate/View/Quick Edit; core bulk actions for duplicate/status changes.
- Use Screen Options for column visibility. Do not build a second pagination/status engine.
- If a "Content" overview is still wanted, put counts and quick filters in a compact header above the core list; do not replace the list with a hand-built table.
- Keep the existing manager URLs as redirects or wrappers so bookmarks do not 404.

**Why first:** the editor panel is only useful if the surrounding list is trustworthy. It also removes the duplicate code that caused M20 and the ACF N+1/formatting problems.

#### Phase B: block-editor publishing panel — **v1 landed**

Implemented: `PluginDocumentSettingPanel` with a `wp.editPost` fallback, classic meta box, title/content/excerpt/featured image/category/tag checks, word count, last-saved time, required-ACF completion, "No required ACF fields" state, duplicate link and no build step. Not implemented/verified: ACF-inactive hiding, a browser save/reload recomputation, Pages browser panel, panel-link duplicate click, and an ACF link/scroll-to-fields control.

Use the native slotfills:

- `PluginDocumentSettingPanel` named "Publishing checklist" for posts and pages.
- `PluginPostStatusInfo` only for a short status line; do not duplicate core status controls.
- `register_post_meta` for any new per-post value (for example a revision override), with `show_in_rest => true` and an `auth_callback` that checks `edit_post`.
- `enqueue_block_editor_assets` only on supported screens; no global admin load.

The panel should show, read-only:

- Title present, content non-empty, excerpt present, featured image present.
- Categories/tags assigned where the post type supports them.
- ACF: number of required fields completed, and a link/scroll to the ACF field area. Do not reimplement ACF inputs.
- Word count and last-saved time (from core data, not a second request).
- A "Duplicate this post" action, using the shared duplicate service and a POST/REST request with a nonce and capability check.

Classic editor fallback: one `add_meta_box()` with the same checklist; no JavaScript duplication. If ACF is inactive, hide the ACF section rather than showing empty rows.

**What not to do:** do not hide core panels, do not store a second copy of the post in React state, do not write ACF values from the checklist, and do not require ACF Pro.

#### Phase C: ACF-aware context (optional after B)

- A read-only "ACF content" panel that lists applicable groups/fields and completion status.
- Use `acf_get_field_groups( array( 'post_id' => $post_id ) )` and `acf_get_fields()`; check `function_exists()` first.
- Treat empty string, `null`, `false` and empty array as empty, but do not treat `0` or `"0"` as empty for numeric fields.
- Cache field definitions per request; do not run a query per field.
- Do not offer ACF field editing here. ACF's own meta boxes remain the editor.

#### Phase D: per-post controls (only if the owner asks)

- A revision-limit override is a reasonable native meta field; it must be registered for each supported post type and respected by `wp_revisions_to_keep`.
- A per-post "hide title" or layout override is theme territory; do not add it to this plugin without a theme contract.

### Acceptance criteria

- The panel appears for posts and pages only, in the block editor; no PHP notices with ACF active or inactive. **Posts PASS; Pages HTTP-only; the ACF-inactive payload was rendered in a browser harness on 2026-12-06 (`acf.active` false, no fields: six core rows plus the inactive note, 0 console errors), not by removing ACF from the site.**
- The checklist reflects the current post after save/reload and does not mark a missing required ACF field as complete. **Required-ACF rows PASS on 2026-12-06 in a browser harness: a row flips within the 150 ms debounce when the field is emptied or filled, and the count moves with it. Core checks read the editor store, so they never needed a save. Save/reload recomputation is still NOT TESTED in a real editor.**
- Duplicate creates a draft, copies taxonomies/ACF meta, and redirects to the new edit screen; denied users see a capability error, not a fatal. **Handler PASS via M20/Page Manager; panel-link click NOT TESTED.**
- No core publishing control is duplicated or hidden. **PASS by inspection: the panel is read-only and does not replace the Publish box.**
- `npm`/build step is not required for v1; if one is added, it must be documented and reproducible. **PASS: `wp.element.createElement` only.**

---

## 8. Requested feature: admin redesign

### Diagnosis

The current screen is visually polished but structurally a landing page. It presents 27 equal cards, decorative stats and a tab strip; it does not answer "what is on, what is risky, what changed, and where do I configure it?" The off state fades the fields instead of collapsing them, the mobile page is 7,465px tall, and the Export/Import card is empty.

### Direction: a control room, not a landing page

**Header**

- `WP CoreKit` + one line: `3 of 27 modules active`.
- ACF status only when relevant: `ACF 6.8.12 detected`; otherwise `ACF not active`.
- Primary `Save changes` disabled until dirty; secondary `Documentation` link.

**Navigation**

- Five group anchors: Content, Performance, Admin experience, Security, Tools.
- Use in-page anchor links, not a second set of toggle buttons. All groups remain in the DOM and are keyboard reachable.
- On mobile, the same anchors scroll horizontally with a visible edge/fade; no clipped tab strip.

**Module row**

```text
[On]  Disable comments                         Content
      Removes the comment UI. Stored comments are not deleted.
      Affects: all visitors / Reversible: turn off     [Details]
```

- Enabled rows show their fields; disabled rows are collapsed behind `Details`.
- Do not fade whole fields to meet a visual "off" state. If a field is disabled, keep 4.5:1 contrast and explain why.
- Show `Impact` (site-wide, content, login, performance) and `Recovery` in plain language. Do not use a generic "Low risk" badge without saying what changes.
- For risky modules (login slug, snippets, REST, file editor), add a short warning and a link to the relevant doc section.

**Search and state**

- Search filters module title + description + field labels; show `N modules` and a live "no matches" message.
- Save bar appears only when there are changes: `2 unsaved changes` + `Save` / `Discard`. Add a `beforeunload` guard while dirty.
- If a setting is invalid (for example a login slug of `0`), show an inline error near the field and in the header status; do not wait for save.

**Visual system**

- WordPress system font, 13px base, 1px `#c3c4c7` borders, 8px radius, no gradient hero, no stat tiles, no heavy shadows.
- Accent `#2271b1`; danger `#d63638`; success `#00a32a`. Use color plus text/icon, never color alone.
- 44px minimum touch targets; visible `:focus-visible` ring; `prefers-reduced-motion` respected.

### Wireframe

```text
WP CoreKit                         3 of 27 active        [Save changes]
Content · Performance · Admin · Security · Tools        ACF 6.8.12
Search modules…                                          12 shown

CONTENT                                                          5
[On]  Disable comments                         Content   [Details]
      Removes the comment UI; stored comments remain.
      Affects: visitors · Reversible
      …fields…

[Off] Duplicate posts and pages                Content   [Details]
      Adds Duplicate to row actions and bulk actions.
      Affects: editors · Creates drafts only

PERFORMANCE                                                      7
…
```

### What to remove

- The gradient hero and the `27 modules / 3 active / 46 keys / 0 tables / 0 calls` stat strip.
- The equal-card grid as the primary structure.
- The horizontal pill tabs that become a scroller on mobile.
- The empty extra card when Export/Import is off.
- Decorative copy that does not say what the module changes.

### Acceptance criteria

- At 375px: one column, no horizontal page overflow, no clipped navigation, all controls reachable.
- Off-module fields are not dimmed below 4.5:1; enabled/disabled state is conveyed by text, not opacity alone.
- Search, tab/group navigation, save bar and dirty guard work with keyboard only.
- Fresh and returning users can answer: what is on, what is risky, what changed, how to undo.

---

## 9. Execution order

| Step | Work | Gate |
|---|---|---|
| 0 | Timestamped backup; record option hash, content counts and active modules | Baseline matches section 1 |
| 1 | P0-1 defaults + repair | **CLOSED 2026-12-05:** unit tests and live repair pass; login route PASS (`/wp-login.php` 302 to `/secure-login`, on-host redirect) |
| 2 | P0-2 shared duplicate service | **CLOSED 2026-12-05:** M20, author-capability and Page Manager regressions pass |
| 3 | P0-3 export/import UI | **CLOSED 2026-12-06:** panel, export, partial import, 415 and 413 pass; the export and import controls were then clicked in a signed-in browser (1767-byte file, 45 keys, `login_slug` excluded, wrong extension refused) - `TESTING.md` section 29.5 |
| 4 | P1-1/P1-2 order safety | **CLOSED for the writer and the save hook 2026-12-06:** a complete list numbers 1..N, a partial list keeps its own slots (11 of 11 untouched posts unchanged, 21 distinct positions), a list whose items share a position is refused with 409 and nothing written, and Quick Edit writes the order only when the list script marked the field. Terms follow the same rules. The in-product drag/Quick Edit pass stays BLOCKED (no administrator login). Evidence: `TESTING.md` section 15 |
| 5 | P1-4/P1-5 import + autoload | **CLOSED 2026-12-06:** partial import leaves unmentioned modules alone, snippets are non-autoloaded, and the form itself ran end to end in a browser (`TESTING.md` section 35) |
| 6 | P1-7 list foundation | **CLOSED 2026-12-05:** native lists, redirects, search/select-all/screen options/Quick Edit/hierarchy and capability checks pass; complex ACF types closed in P1-8 |
| 7 | Admin redesign | **S1 to S4 landed 2026-12-05:** header, five group anchors, one row per module with native disclosure; search filters rows, anchors and the live count and reports an empty state; the unsaved-changes bar appears on first change and Discard restores the saved state; every module states what it affects and how to recover, the four risky modules warn before enabling with a verified documentation link, and the login slug reports a message that agrees with the sanitizer on all 15 inputs tried. 25 PASS across S2 to S4; the keyboard-only traversal and the in-product pass then ran on 2026-12-06 in a signed-in browser (`TESTING.md` section 27), which found and fixed five defects. Evidence: `TESTING.md` sections 8, 10 and 11. **P2-4 measured 2026-12-06** in a headless browser at 375px and 1280px: 17 structural checks and 36 browser checks, three fixes shipped (facts behind the disclosure on off rows that have settings, stacked fact labels below 782px, Discard disabled while clean). Evidence: `TESTING.md` section 26 |
| 8 | Editor panel + ACF | **v1 additive PASS:** Posts block panel, classic fallback, ACF text column; required-field rows now follow the field live and the ACF-inactive payload renders (2026-12-06); the Pages panel and the in-product pass ran on 2026-12-06 (section 27). **E11 and F8 closed 2026-12-06** in a signed-in browser (`TESTING.md` section 33): the checklist ran in the real block editor and the filter bar narrowed the real list; that run found P2-11 (a cleared required select kept reading Complete) and it is fixed |
| 9 | Docs/status | **CLOSED 2026-12-06:** README, ROADMAP, ARCHITECTURE, TESTING and CHANGELOG were each read against the code and the live site; 14 wrong claims corrected, the PHPCS claim made true by clearing 109 alignment warnings, `TESTING.md` given an ID legend, and the changelog marked historical. The correction table is in P1-9 |

Step 8's read-only v1 panel was built alongside step 6 because it does not touch settings or list data; it is not a substitute for the list migration. Step 6 is closed and step 7 has run to S4: S1 replaced the gradient hero, stat strip, tab pills and card grid with a header, five group anchors and one row per module; S2 added the search, S3 the unsaved-changes bar with Discard, and S4 the per-module facts, the four risk notices and the inline slug check. The redesign stays on the existing Settings API form and native components; it does not rebuild the list or the editor. What is left in step 7 is evidence, not code: an in-product pass, keyboard traversal and an owner-supplied documentation URL. P2-4 was measured on 2026-12-06 by rebuilding the screen as a standalone page from its own rendered HTML plus the shipped CSS and JavaScript and running it in a headless browser at 375px and 1280px; that measurement produced three changes (facts behind the disclosure on off rows that have settings, stacked fact labels below 782px, Discard disabled while clean) and is recorded in `TESTING.md` section 26.

---

## 10. Decisions needed from the owner

1. **List architecture:** extend core `edit.php` (recommended) or keep a custom screen and subclass `WP_List_Table`?
2. **Import semantics:** replace all settings with a diff/confirmation (recommended) or merge only supplied keys?
3. **Snippet storage:** split snippets into a non-autoloaded option (recommended) or keep one option and accept the request cost?
4. **ACF minimum:** support ACF free 6.x only (current 6.8.12), or attempt older versions? The code should not require Pro.
5. **Editor scope:** publishing checklist + duplicate only, or also per-post revision overrides?
6. **Uninstall:** delete plugin term meta/transients (recommended) or keep them for reinstall continuity?
7. **REST:** keep the filter-only policy (recommended) or add a validated route picker later?

---

## 11. Evidence index

- **P0 run 2026-12-05:** `.backups/p0-option-after-repair.json`, `.backups/p0-state-audit.json`, `.backups/p0-run-20261204213000/` (`m20-result.json`, `m20-caps-result.json`, `page-duplicate-result.json`, `p03-result.json`).
- **Tests:** `tests/settings-tests.php` — 142 passed, 0 failed.
- **Static (current):** `.backups/phpcs-final-wp-20261205135000.json` and `.backups/phpcs-final-compat-20261205135000.json` — 40 files, 0 errors / 0 warnings. Historical P0 scans are `.backups/phpcs-p0-full-20261205051400.json` and `.backups/phpcs-p0-phpcompat-full-20261205051500.json` (37 files).
- **Native list/editor 2026-12-05:** `.backups/native-editor-result.json`, `.backups/page-native-result.json`, `.backups/native-editor-probe-20261205112500.php`, `.backups/page-native-probe-20261205113500.php`; login `.backups/login-route-result.json`; XML-RPC `.backups/xmlrpc-result.json`; classic fallback verified in browser with settings restored to hash `06b8809377db30e856ddc972bc460b30`.
- **Matrix:** `.backups/wpck-preview/matrix-result.json` — the 2026-12-06 rerun, 22 harness checks of 22, plus the 12 browser rows in `TESTING.md` section 31. Historical: `.backups/matrix-run-20261204190000/matrix-final-results.json` and `result-m20.json` — 22 PASS / 1 FAIL from 2026-12-04.
- **Historical UI audit:** `.backups/matrix-run-20261204190000/ui-settings-1440.png`, `ui-settings-audit.json` (27 cards, 0 export links before P0-3); `ui-post-manager-1440.png`, `ui-managers-audit.json` (custom table gaps).
- M17 evidence: a temporary ACF text field rendered and was removed. Complex ACF types were covered separately on 2026-12-05 (P1-8) and their fixtures removed.
- **Restored state (final 2026-12-05 06:52 UTC):** 4 users, 59 `wp_posts` rows (36 content items), 21 revisions, max ID 2035, 47 comments, 46 settings keys, hash `06b8809377db30e856ddc972bc460b30`, active modules `enable_admin_bar`, `enable_dashboard`, `enable_post_manager`; no test users, ACF groups or auto-drafts left. `.backups/state-audit-after-editor.json`.

The P0 code changes were deployed to the live plugin and all temporary fixtures were removed. Content counts, revisions, comments and the three active modules match the original baseline; the settings hash changed only because the three intended legacy values were repaired. The following documents must remain aligned with the evidence above: `README.md`, `GITHUB_DOCS.md`, `ROADMAP.md`, `ARCHITECTURE.md`, `TESTING.md`, `SECURITY.md`, `LOCAL-DEV.md`, `GAP-ANALYSIS.md` and `CHANGELOG.md`.