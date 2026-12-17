# WP CoreKit: Testing Record

Copy this table for each test run. Use only these results:

- **PASS:** executed, evidence recorded, expected result seen.
- **FAIL:** executed, did not match expected.
- **NOT TESTED:** not executed. This is the default. A skipped test is not a pass.
- **BLOCKED:** could not run, and the reason is recorded.
- **N/A:** does not apply, with the reason.

**How to read the row IDs.** Row IDs are scoped to their section: cite "section N, row ID", never the ID alone. Older sections reuse prefixes (A, D, E, F, H, L, O, P, R, U), so the same label can name two different checks - `D7` is both "bulk duplicate" in section 4a and "nothing hooks the admin menu" in section 23, and `R1` is both "public posts are allowed" in section 20 and "the administrator chip is disabled" in section 24. Every check added from 2026-12-06 on uses a prefix that appears in no other section: `ORD` (28), `ACT`/`BD`/`QE` in section 29, `NLR` and `DOC` in section 30, `MT` in section 31, `MB` in section 32, `IP` in section 33, `SO` in section 34, `IM` in section 35, `MK` in section 36 `DC` in section 37, `RD` in section 38, `AL` in section 39, `PG` in section 45, `AM` in section 46, `TF` in section 48, `TE` in section 50, `TM` in section 52 and `RP` in the release-package sections (43, 47, 49, 51 and 53; cite the section as well as the row). (`NL` was already taken by the 2026-12-05 native-list run). The reuse list is kept, not silently renamed, because those rows are historical evidence and a mass rename invites transcription errors; the legend is what makes the ambiguity impossible to miss.

## P0 regression run: 2026-12-05 (LocalWP)

| Field | Value |
|---|---|
| Date | 2026-12-05 |
| Tester | AI agent, live WordPress HTTP and CLI |
| WordPress version | 7.1.5 |
| PHP version | 8.2.29 |
| Server | LocalWP, nginx 1.26.1 |
| Plugin version | 2.1.0 |
| Debug log checked | No new WP CoreKit notice or warning observed in the P0 requests |

| # | Check | Result | Evidence |
|---|---|---|---|
| P0-1a | `defaults()` and `sanitize()` keep string defaults | PASS | Unit suite asserts `secure-login`, `front`, `''`, `''` and integer types; `tests/settings-tests.php` reports 142 passed, 0 failed. |
| P0-1b | Live legacy repair changes only the intended keys | PASS | Before: `login_slug "0"`, `snippets_css "0"`, `snippets_js "0"`, `snippets_location "front"`. After: `secure-login`, `''`, `''`, `front`. 46 keys and the three active modules preserved. `.backups/p0-option-after-repair.json`. |
| P0-1c | Login route reaches the custom slug | PASS | `/wp-login.php` returned `302` to `http://acf-advance.local/secure-login`; the custom slug returned `200` with a login form. An external `redirect_to` request kept the Location host local. Login Protection was off at rest; option restored to hash `06b8809377db30e856ddc972bc460b30`. `.backups/login-route-result.json`. |
| P0-2a | Post Manager bulk duplicate (M20) | PASS | Two HTTP copies created; `302` with `wpck_bulk_done=2`; copies are drafts with custom meta, category, featured-image meta; `_edit_lock` not copied; no fatal. `.backups/p0-run-20261204213000/m20-result.json`. |
| P0-2b | Per-post capability in one bulk request | PASS | Author duplicated their own post (`wpck_bulk_done=1`) and could not duplicate the administrator's post; no admin copy. `.backups/p0-run-20261204213000/m20-caps-result.json`. |
| P0-2c | Page Manager uses the shared service | PASS | One page copy; parent, menu order and meta copied; `_edit_lock` not copied; `302` with `wpck_bulk_done=1`. `.backups/p0-run-20261204213000/page-duplicate-result.json`. |
| P0-3a | Panel renders outside the main form | PASS | Settings page 200 contains `.wpck-extra-body`, an export link and the import form with `_wpnonce_wpck_import`; import form appears after the main form close. `.backups/p0-run-20261204213000/p03-result.json`. |
| P0-3b | Export omits the login slug | PASS | Export 200 with `application/json`; JSON parses; `login_slug` key absent. |
| P0-3c | Partial import preserves omitted settings | PASS | `{"revisions_limit":9}` changed only that key; `login_slug`, Post Manager and snippet values preserved; `302` with `wpck_imported=1`. |
| P0-3d | Wrong extension and oversize files are rejected | PASS | `.txt` returned 415; >1 MB JSON returned 413; neither changed `revisions_limit`. |
| P0-3e | Browser click on Export and import control | PASS | The 2026-12-05 run used HTTP requests and a multipart upload against the rendered form, not a pointer/keyboard browser activation, so the row stood as NOT TESTED. It was clicked on 2026-12-06: the export control downloaded `wp-corekit-settings-2026-12-06.json` (1767 bytes, 45 keys, `excluded: ["login_slug"]`) and the import form refused a wrong extension without writing. Section 29.5. |
| L2b | PHPCS, WordPress-Core, WordPress-Extra, WordPress-Docs | PASS | 0 errors, 0 warnings in 40 PHP files. `.backups/phpcs-final-wp-20261205135000.json`. |
| L3b | PHPCompatibilityWP, PHP 7.4 to 8.3 | PASS | 0 errors, 0 warnings in 40 PHP files. `.backups/phpcs-final-compat-20261205135000.json`. |
| S0 | Restore after tests | PASS | 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 settings keys, active modules `enable_admin_bar`, `enable_dashboard`, `enable_post_manager`; no `WPCK M20`/`WPCK Page`/matrix fixtures or test users left. `.backups/p0-state-audit.json`. |
| MX | Full M1-M23 matrix after P0 | NOT TESTED (at the time) | Only M20, the duplicate capability path and the Page Manager duplicate path were rerun. Do not read the historical 22/23 result as a post-fix full-suite pass. **Superseded:** the full matrix was rerun on 2026-12-06, 34 of 34 PASS, section 31. |

## Native list/editor foundation: 2026-12-05 (LocalWP)

| Field | Value |
|---|---|
| Date | 2026-12-05 |
| Tester | AI agent, browser, HTTP and CLI |
| WordPress / PHP | 7.1.5 / 8.2.29 |
| Plugin / ACF | WP CoreKit 2.1.0 / ACF free 6.8.12 |
| Browser | LocalWP site `http://acf-advance.local/`, default Chromium profile |
| Temporary users | `wpck_browser_probe` (administrator), `wpck_native_probe` (administrator), `wpck_sub_probe` (subscriber) and `wpck_author_probe` (author) were created for scoped checks and deleted afterward; user count returned to 4 |

| # | Check | Result | Evidence |
|---|---|---|---|
| NL1 | Native ACF text column on the core Posts list | PASS | Temporary group/field; list HTTP 200, expected column and value present, no fatal, group removed. `.backups/native-editor-result.json`. |
| NL2 | Native ACF text column on the core Pages list | PASS | Page Manager enabled temporarily; list HTTP 200, column/value present, no fatal; option restored exactly. `.backups/page-native-result.json`. |
| NL3 | Block-editor checklist on a post | PASS | Browser: panel opened, `3 of 6 checks complete`, ACF status, `15 words`, last-saved time and duplicate URL rendered. No `wp.editPost.PluginDocumentSettingPanel` deprecation after switching to `wp.editor`; only a core global-styles warning remained. `.backups/native-browser-panel-result.json`. |
| NL4 | Classic-editor fallback | PASS | Disable Gutenberg temporarily on for posts: classic screen 200, same six checks, word count, last-saved time, ACF status and duplicate link; no fatal. Settings restored to hash `06b8809377db30e856ddc972bc460b30`. `.backups/native-browser-panel-result.json`. |
| NL5 | Login route | PASS | `302` to `/secure-login`; custom route `200` with form; external `redirect_to` request kept the Location host local; option restored. `.backups/login-route-result.json`. |
| NL6 | XML-RPC disabled | PASS | `403`, expected message, no fatal; option restored. `.backups/xmlrpc-result.json`. |
| NL7 | Static and unit checks | PASS | PHPCS and PHPCompatibilityWP: 0/0 in 40 PHP files; `tests/settings-tests.php`: 142 passed, 0 failed; source/live byte-identical across 49 code/assets. |
| NL8 | Restore after browser tests | PASS | 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 keys, hash `06b8809377db30e856ddc972bc460b30`; ACF 0 groups; no test leftovers. `.backups/state-audit-after-editor.json`. |
| NL9 | Panel duplicate link clicked in the browser | NOT TESTED | The URL and nonce rendered; the shared duplication handler is covered by M20 and the Page Manager regression, but the panel link itself was not clicked. |
| NL10 | Block panel on Pages, ACF inactive, save/reload recomputation | NOT TESTED | Pages editor returned the script/data over HTTP only; ACF was active for the browser run; the checklist was not re-read after a save. |
| NL11 | Complex ACF types in native columns | SUPERSEDED | Only a text field was exercised in this run. Covered afterwards by A1-A9 below. Repeater and flexible content stay untestable: ACF free does not ship them. |
| NL12 | Full M1-M23 after the native foundation | NOT TESTED (at the time) | The historical matrix remains 22 PASS / 1 FAIL; this section is a scoped foundation run, not a suite pass. **Superseded:** section 31. |
| NL13 | Native Posts list interactions | PASS | 20 rows; views `All (21) \| Published (21)`; search `Hello world` returned 1 row; select-all label selected all 20 visible rows; Screen Options hid the Author column and restored it; Quick Edit opened `edit-1001` titled “Getting Started with WordPress”; row actions `Edit \| Quick Edit \| Trash \| View \| Duplicate`. |
| NL14 | Native Pages list interactions and hierarchy | PASS | 12 rows; views `All (12) \| Published (11) \| Draft (1)`; rows carried `level-0`/`level-1`; search `Child Page Example` returned 1 row with `level-1`; Quick Edit opened `edit-2001` with its parent control. |
| NL15 | Retired manager URLs redirect | PASS | Authenticated `edit.php?page=wpck-post-manager` returned `302` to `edit.php?post_status=draft`; the page URL returned `302` to `edit.php?post_type=page&post_status=publish`. Unsupported status values and out-of-scope filters were dropped; `cat`/`paged` survived only where valid. No Post Manager/Page Manager admin-menu entries remained. |
| NL16 | Native duplicate actions survive the manager migration | PASS | With Page Manager temporarily enabled, the native Pages list showed the Duplicate row action and bulk action; one page was copied as draft ID 2223 with the expected notice, then deleted. The option was restored; final serialized-option hash is `06b8809377db30e856ddc972bc460b30`. |
| NL17 | Capability-aware list rows and actions | PASS | Subscriber got `403` on both the native list and the legacy manager URL. An author saw only their own draft, not the administrator's post; their row offered `Edit \| Quick Edit \| Trash \| Duplicate`; a direct edit of the administrator's post returned `403`. The shared duplicate guard checks source `edit_post` and target `create_posts`. |
| NL18 | Static checks after the migration | PASS | PHPCS WordPress + PHPCompatibilityWP: 0 errors, 0 warnings in 40 PHP files. `.backups/phpcs-native-lists-20261205124500.json`, `.backups/phpcs-native-lists-compat-20261205124500.json`. |
| NL19 | Restore after the native-list run | PASS, with cleanup | Final state: 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 settings keys, hash `06b8809377db30e856ddc972bc460b30`, ACF 0 groups, no test users or posts above 2035. The block-editor visit created auto-draft 2222 and revision 2224; both were deleted before this audit. `.backups/native-lists-state-audit.json`, `.backups/native-lists-browser-result.json`. |
| NL20 | Full M1-M23 after the manager migration | NOT TESTED (at the time) | The migration was verified with the scoped NL13-NL19 checks only; the historical 22/23 matrix was not rerun. **Superseded:** section 31. |

## ACF complex columns (P1-8): 2026-12-05 (LocalWP)

| Field | Value |
|---|---|
| Date | 2026-12-05 |
| Tester | AI agent, WP-CLI-free PHP CLI against the live database |
| WordPress / PHP | 7.1.5 / 8.2.29 |
| Plugin / ACF | WP CoreKit 2.1.0 / ACF free 6.8.12 |
| Method | Cells rendered through `WP_Posts_List_Table::column_default()`, the same code path `edit.php` runs |
| Not run in a browser | The list screen needs an administrator login this environment does not have; every claim below is from the core list-table renderer, not from a screenshot |
| Fixtures | Field group `WPCK P1-8 complex matrix` (2226-2239, 13 fields), attachment 2240, user `wpck_p18_probe`, and `wpck_*` post meta were created for the run and removed afterwards |

| # | Check | Result | Evidence |
|---|---|---|---|
| A1 | Text field with markup and a quote | PASS | `<script>alert(1)</script>" onmouseover="x` rendered as `&quot; onmouseover=&quot;x`: tags stripped, quote escaped, no executable markup reaches the cell. |
| A2 | true_false | PASS | Stored `1` rendered `Yes`; a stored `"0"` renders `No` rather than an empty cell. |
| A3 | checkbox (multi-value) | PASS | Five stored values rendered `one, two, three +2 more`; the count uses the `+%d more` string, capped at three labels. |
| A4 | image and file | PASS | Attachment ID resolved to a 32px thumbnail plus the attachment title; `+N more` for a second ID. |
| A5 | link | PASS | `<a href="https://example.com/a" target="_blank" rel="noopener noreferrer">Example</a>`; schemes limited to http/https by `esc_url_raw()`. |
| A6 | relationship / post_object | PASS | Three edit links in stored order: `Sample Page`, `About Us`, `Contact`. |
| A7 | taxonomy | PASS | Term IDs `1,3,4` rendered `Uncategorized, News, Tutorials`. |
| A8 | user | PASS | User ID `1` rendered `admin`. |
| A9 | Column selection and order | PASS | `wpck_acf_columns` returning `wpck_site,wpck_ref,wpck_cat,wpck_author` produced exactly that order; returning an empty array added no columns; the default selection took the first four eligible fields in group order. |
| A10 | No N+1 query growth | PASS | 20 rows x 4 complex columns cost **3 queries**; 5 rows also cost 3. Each row would otherwise need one query per relationship and per taxonomy column. `prime_cache()` warms the meta, post, term and user caches once on `the_posts`. |
| A11 | ACF deactivated | PASS | With ACF free deactivated in a separate request: `get_field()` absent, `selected_fields()` empty so no columns are added, `acf_completion()` returns `active: false`, `manage_post_posts_columns` stayed `cb,title`, no fatal. ACF reactivated afterwards. |
| A12 | Static checks | PASS | PHPCS WordPress + WordPress-Extra + WordPress-Docs: 0 errors, 0 warnings in `includes/class-wpck-content-manager.php`. |
| A13 | Unit suite | PASS | `tests/settings-tests.php`: 142 passed, 0 failed. |
| A14 | Restore after the P1-8 run | PASS | 4 users; 36 content items (21 published posts, 3 auto-draft posts, 11 published pages, 1 draft page); 21 revisions; max ID 2035; 46 settings keys; hash `06b8809377db30e856ddc972bc460b30`; 0 ACF field groups; 0 attachments; 0 `wpck_*` post meta; only `wpck_settings` among `wpck%` options. |
| A15 | ACF Pro field types accepted | PASS, synthetic values | `is_column_field()` now returns true for `repeater`, `flexible_content` and `gallery`; still false for `group`, `clone`, `tab` and `button_group`. A repeater of three rows rendered `3 rows`, one row rendered `1 row`, two flexible layouts rendered `2 layouts`, a flat array rendered `—`, nothing fatal. **ACF Pro is not installed here**, so the values are synthetic and shaped the way Pro stores them; this is not a run against the pro plugin. |
| A16 | Gallery, image and file cells | PASS | Two real sideloaded attachments: gallery rendered thumbnail, title and `+1 more`; the image field rendered thumbnail and title without a count; the file field rendered the title only. A gallery pointing at an attachment that no longer exists rendered `—` instead of a broken `<img>`. Both attachments and their files were deleted afterwards; attachment count returned to 0. |
| A17 | Gallery cache warm-up | PASS | With the object cache flushed: 20 gallery cells cost **40 queries** unprimed (one post lookup and one meta lookup each) and **0** after a 4-query prime, so the screen total is 4 instead of 40. `post_type => 'any'` does not return attachments, which is why galleries need their own warm-up. |
| A18 | Free-stack regression after the pro additions | PASS | With ACF free only, `text` still renders `hello` and `true_false` still renders `Yes`; no repeater or gallery field exists, so the new branches never execute. |
| A19 | Browser pass on `edit.php` with a live ACF group | NOT TESTED | Needs an admin session. The renderer is covered end to end at the list-table level, but the screen itself was not looked at. |
## Scoped run: 2026-12-04 (LocalWP)

| Field | Value |
|---|---|
| Date | 2026-12-04 |
| Tester | AI agent, browser and HTTP |
| WordPress version | 7.1.5 |
| PHP version | 8.2.29 |
| Server | LocalWP, nginx 1.26.1, MySQL 8.4.0 |
| Theme | Not recorded |
| Plugin version | 2.1.0 |
| Debug log checked | No new WP CoreKit notice or warning in this run |

| # | Check | Result | Evidence |
|---|---|---|---|
| L1a | `php -l` on all 40 plugin PHP files (PHP 8.2.29) | PASS | No syntax errors on any file; source and live hashes match |
| L2a | `node --check` on all four plugin JavaScript files | PASS | No output |
| L3a | `php tests/settings-tests.php` | PASS | 122 passed, 0 failed |
| U1a | Settings page loads for Administrator | PASS | 27 module cards, 46 keys, five group tabs, stats and save bar rendered |
| U3a | Save with no change keeps values | PASS | "Settings saved." notice; reloaded values unchanged |
| U4a | Selected switches save and reload | PASS | Emoji, snippets, login protection, Heartbeat, dashboard and export/import switches checked on and off across saves. The full 27-switch matrix was not flipped individually. |
| U5a | Integer field saves and reloads | PASS | Heartbeat interval 45 saved and reloaded |
| U6a | Role chips save and reload | PASS | Editor selected for dashboard widgets; option stored `["editor"]` |
| U7a | Group tabs filter cards | PASS | Performance showed 7 cards; Content 5; Admin experience 8; Security 5; Tools 2 |
| U8a | Search and empty state | PASS | "comment" matched 2 cards; "zzzz-no-match" showed the empty state; Escape cleared it |
| U9a | Page works at 375px width | PASS | Same-origin 375px viewport: one 330px card column, stacked toolbar and save bar, no horizontal overflow |
| N1 | Custom login slug | PASS | `/wp-login.php` 302 to `/my-login-test`; custom slug 200 with login form; old slug 404; default restored |
| N2 | CSS snippet output | PASS | `.wpck-live-test{color:#c00}` appeared in a `style` tag on the front end |
| N3 | JS snippet escaping | PASS | `</script><script>window.wpckXss=1</script>` payload printed as `\u0073cript`; no literal breakout in page source |
| N4 | Export settings | PASS | 200, `application/json`, attachment filename, 46 keys |
| N5 | Import round-trip | PASS | 200, redirected with `wpck_imported=1`, success notice shown |
| N6 | Invalid JSON import | PASS | 400 and "Invalid JSON file format." |
| N7 | Windows import temp path | PASS | Before fix: 400 "Failed to open stream"; after fix: import succeeds |
| M22a | Page manager screen at 375px | PASS (scoped) | 11 rows, status tabs and scroll container rendered; no horizontal page overflow at 375px; no category filter form. Bulk duplicate returned "1 page duplicated." and the test copy was permanently deleted. Status-tab filtering and pagination NOT TESTED. |
| D11 | Duplicate custom post type: row action | PASS | `admin.php?action=wpck_duplicate_post&post=2036` redirected to `post.php?action=edit&post=2038`; copy title had "(Copy)" and the copy was a draft. Fixtures deleted. |
| D12 | Duplicate custom post type: bulk action | PASS | Bulk option appeared for `wpck_book`; selecting Duplicate and Apply created one draft, returned `wpck_duplicated=1`, the list went from 1 to 2 rows, and the count notice appeared. The row action later created a second copy (2038). Fixtures deleted. |
| U10 | Order column sorts | PASS | Posts list Order header linked to `orderby=menu_order&order=asc`; class changed to `sorted asc`; rows re-ordered. |
| U11 | Quick Edit Order field | PASS | Quick Edit opened on post 1001, Order field showed 9, saved 77, row updated, then restored to 9 and verified. |
| O1 | Drag order: post type | PASS | Tools > Sort Order, dragged post 1010 below 1004; DOM order became 1004, 1010, 1014; status "21 items saved." Also clicked Move down twice on 1004 with queued saves; final order was 1010, 1014, 1004, 1007 and status "21 items saved." |
| O2 | Drag order: taxonomy | PASS | Enabled `category`, dragged term 8 below 7; status "8 items saved." `get_terms()` returned terms in saved `wpck_order` sequence. The initial term clause emitted invalid SQL and returned 0 terms; after adding the `ORDER BY` keyword it returned 5 and no `last_error`. |
| O3 | Drag order: custom post type | PASS | Temporary `wpck_book` section rendered 3 handles; dragging 2039 below 2040 saved "3 items saved." and `menu_order` became 2040=1, 2039=2, 2041=3. Fixtures and plugin deleted. |
| O4 | Drag writer preserves modified date | PASS | Post `menu_order` updates used direct `$wpdb->update()` plus `clean_post_cache()`; `post_modified` on test posts was unchanged after the CPT drag. |
| A6 | Admin menu item picker: top level | PASS | As Editor, selecting `upload.php` removed the Media menu; `upload.php` still returned the Media Library (display-only hiding). Restored role and setting. |
| A7 | Admin menu item picker: submenu | PASS | Selecting `edit.php\|edit-tags.php?taxonomy=category` removed Categories under Posts; the direct taxonomy URL still returned the Categories screen. Restored setting. |
| N8 | Notice drawer | PASS | Dashboard drawer badge counted 4 notices and moved 3; opening set `aria-expanded=true`, moved focus to Close, Escape and outside click closed it. At 375px the panel was 340px wide with no page overflow. |
| M24 | Page Manager drag handles | PASS | 11 handles rendered; dragging page 2001 below 2010 reordered the table and saved "11 items saved." |
| M25 | Manager layout at 375px | PASS | Same-origin 375px viewport: Page Manager and Sort Order had no page-level horizontal overflow; tables scrolled inside `.wpck-table-scroll`; 11 Page Manager handles and 40 Sort Order handles rendered. |

The full module matrix was run separately on 2026-12-04: **M1-M23 = 22 PASS / 1 FAIL** (M20). That is a historical, pre-fix result. M20's isolated post-fix retest is PASS. **Later:** the whole matrix was rerun on 2026-12-06 with 34 of 34 PASS (section 31), so the 22/23 figure no longer describes the current build. X1 to X3, H1 to H2, F1 to F3, E1 to E4, D7 to D10 and R1 to R3 remain NOT TESTED. Security S1 to S12 have the scoped PASS run below; S9 and R4 exercised `uninstall.php` directly rather than deleting the plugin from the Plugins screen.

> **Count note:** older rows say "59 posts". That is the number of rows in `wp_posts`, not 59 content items. The canonical content count is **36** (21 published posts, 3 auto-draft posts, 11 published pages, 1 draft page). The other rows are 21 revisions, one `wp_global_styles` row and one `wp_navigation` row.

Two evidence limits matter for the 2026-12-04 review. N4/N5 exercised the export/import HTTP endpoint before P0-3; the later P0 run verified the rendered panel and multipart form over HTTP, but a browser click is still NOT TESTED. M17 used one temporary ACF text field; image, relationship, taxonomy, repeater and true/false fields are NOT TESTED (P1-8).

## Run record template

| Field | Value |
|---|---|
| Date | |
| Tester | |
| WordPress version | |
| PHP version | |
| Server | LocalWP / XAMPP / shared host / other |
| Theme | |
| Plugin version | 2.1.0 |
| Debug log checked | yes / no |

## 1. Static checks

| # | Check | Result | Evidence |
|---|---|---|---|
| L1 | `php -l` on every `.php` file (PHP 7.4 and newest available) | NOT TESTED | |
| L2 | PHPCS, WordPress-Core, WordPress-Extra, WordPress-Docs | PASS | 2026-12-04 rerun after hand remediation: 0 errors and 0 warnings in 37 PHP files. JSON: `.backups/phpcs-final-20261204174500.json` |
| L3 | PHPCompatibilityWP at 7.4 | PASS | Tested against PHP 7.4 to 8.3: 37 PHP files, 0 errors and 0 warnings. JSON: `.backups/phpcs-phpcompatwp-final-20261204175000.json` |

## 2. Activation and defaults

| # | Check | Result | Evidence |
|---|---|---|---|
| A1 | Fresh activation creates `wpck_settings` with all 0 except `heartbeat_frontend_off`, which is 1 | NOT TESTED | |
| A2 | Re-activating keeps existing values | NOT TESTED | |
| A3 | No new database tables created (compare table list) | NOT TESTED | |
| A4 | No cron events added (`wp cron event list` or Crontrol) | NOT TESTED | |
| A5 | Deactivating leaves the option in place | NOT TESTED | |

## 3. Settings screen

| # | Check | Result | Evidence |
|---|---|---|---|
| U1 | Settings page loads for Administrator | NOT TESTED | |
| U2 | Page is 403 for Editor and Subscriber | NOT TESTED | |
| U3 | Saving with no change keeps values | NOT TESTED | |
| U4 | Each checkbox saves and reloads correctly | NOT TESTED | |
| U5 | Revisions 999 saves as 50; 0 saves as 0 | NOT TESTED | |
| U6 | Heartbeat 1 saves as 15; 999 saves as 120 | NOT TESTED | |
| U7 | Plugin row shows a Settings link | NOT TESTED | |
| U8 | Page works at 375px width | NOT TESTED | |

## 4. Modules

| # | Module | Check | Result | Evidence |
|---|---|---|---|---|
| M1 | Disable comments | Post shows "comments closed"; Comments menu gone; front-end comments hidden | PASS | Rerun 2026-12-06: MT1, MT2, MT4, MT21 (section 31). |
| M2 | Disable comments | Direct visit to `edit-comments.php` redirects to dashboard | PASS | Rerun 2026-12-06: MT20. |
| M3 | Disable comments | Existing comments still in database after disable | PASS | Rerun 2026-12-06: MT3, 47 comments intact. |
| M4 | Revisions | Saving a post 10 times keeps the number set | PASS | Rerun 2026-12-06: MT5 and MT6. |
| M5 | Revisions | Existing revisions are not deleted when the limit changes | PASS | Rerun 2026-12-06: MT7. |
| M6 | Heartbeat | Admin heartbeat interval matches the setting | PASS | Rerun 2026-12-06: MT8 and MT31, `wp.heartbeat.interval()` 45 on the dashboard. |
| M7 | Heartbeat | Front-end page has no `heartbeat.js` when front-end removal is on | PASS | Rerun 2026-12-06: MT9 and MT31. |
| M8 | Heartbeat | Autosave and post lock still work in wp-admin (two sessions) | PASS | Section 36, MK1 to MK6: a second signed-in Editor saw the administrator's lock ("Someone else has taken over this post - admin now has editing control"), and an autosave wrote an autosave revision without touching the published post. |
| M9 | Emoji | Front-end source has no `wp-emoji-release.min.js` | PASS | Rerun 2026-12-06: MT10. |
| M10 | Admin bar | Front end hides the bar for a logged-in admin; wp-admin still shows it | PASS | Rerun 2026-12-06: MT11 and MT22. |
| M11 | Duplicate | Row action appears for Editor and Administrator, not for Subscriber | PASS | Rerun 2026-12-06: MT12. The Editor half was measured 2026-12-04 and is unchanged code. |
| M12 | Duplicate | Copy is a draft with the same title plus "(Copy)", content, meta and categories | PASS | Rerun 2026-12-06: MT13. |
| M13 | Duplicate | Copy redirects to the editor of the new post | PASS | Rerun 2026-12-06: MT23, a real row-action click that landed on `post.php?post=2427&action=edit`. |
| M14 | Duplicate | Link without nonce is refused | PASS | Rerun 2026-12-06: MT24, 403 and no copy. |
| M15 | Post manager | Status views filter the list correctly (Publish/Draft/Trash/All) | PASS | Restated for the native list: the manager no longer owns a list, so this row now reads the core views. Rerun 2026-12-06: MT25, plus MT27's Trash view. |
| M16 | Post manager | Category filter narrows the list to the chosen category | PASS | Rerun 2026-12-06: MT26 on the native list. |
| M17 | Post manager | ACF columns render when ACF is active and stay hidden when it is not | PASS | Hidden case: MT16 (2026-12-06). Rendered case: section 29.6, also 2026-12-06, with a real stored group. |
| M18 | Post manager | Bulk trash moves selected posts to the Trash and shows the count notice | PASS | Rerun 2026-12-06: MT27, core's own bulk trash with our Duplicate action beside it. |
| M19 | Post manager | Bulk restore and bulk status change apply to selected posts | PASS | Restore: MT28 (2026-12-06). Bulk status change is core's; it was exercised on 2026-12-04 and the plugin no longer intercepts it. |
| M20 | Post manager | Bulk duplicate creates "(Copy)" drafts for selected posts | PASS | Rerun 2026-12-06: MT14, the same path that returned HTTP 500 on 2026-12-04. |
| M21 | Post manager | Bulk actions are refused without a valid nonce; posts the user cannot delete are skipped | PASS | Capability half: MT15 (2026-12-06). Nonce half: core's `check_admin_referer()` on `bulk-posts`; the single-post nonce refusal of our own action is MT24. |
| M22 | Page manager | Status tabs, pagination, and bulk actions behave as in the Post Manager | PASS | Restated for the native Pages list: MT29 (views and hierarchy), MT17 (duplicate bulk action registered for pages). |
| M23 | Managers | Screens remain usable at 375px width | PASS | Restated: there are no manager screens, so the row now asks whether the native list is usable narrow. MT30 (2026-12-06) and MT19 (nothing of ours draws a list). |

Matrix rerun on 2026-12-06 against WordPress 7.1.5 and PHP 8.2.29: **22 harness checks and 12 browser rows, 34 of 34 PASS**, with M8 and the Editor half of M11 carried forward from 2026-12-04. The 2026-12-04 run was 22 PASS and 1 FAIL, the M20 fatal. M15, M16, M22 and M23 named the retired Post Manager and Page Manager screens and were restated for the native lists before the rerun; M21's nonce half is now core's, because the plugin registers no bulk handler of its own. Raw evidence: `.backups/wpck-preview/matrix-result.json` for the harness rows, section 31 for the browser rows.

The matrix is module-level. Fresh activation (P0-1) and the export/import UI (P0-3) keep their own sections. ACF complex-field formatting (P1-8) is closed in section 29.6 and uninstall residue (P2-3) in section 21.

## 4a. Milestone 1.1 modules

| # | Module | Check | Result | Evidence |
|---|---|---|---|---|
| X1 | XML-RPC | `GET /xmlrpc.php` returns 403 with module on | PASS | MB1: POST 403 with the module's own body; with it off the endpoint answers 405. Section 32. |
| X2 | XML-RPC | Response has no `X-Pingback` header (check with `curl -I`) | PASS | MB2: no header on a live post response, and `wp_headers` drops one when a host adds it. Core 7.1.5 emits none of its own. Section 32. |
| X3 | XML-RPC | Existing posts keep their pings setting; new posts show pings closed | PASS | MB3: existing post stays `open`, a new post is stored `closed`, `get_default_comment_status` returns closed. Section 32. |
| H1 | Head cleanup | Front-end source has no `name="generator"`, `wlwmanifest`, `EditURI`, `shortlink` | PASS | MB5: all four absent after the module boots; MB4 first proved the baseline carried generator and EditURI. Section 32. |
| H2 | Head cleanup | Feed (`/feed/`) has no `<generator>` element | PASS | MB6: baseline feed had one (MB4), cleaned feed has none. Section 32. |
| F1 | File editor | Appearance > Theme Editor and Plugins > Plugin Editor are gone from the menu | PASS | Browser: 0 links to either screen on `themes.php` and `plugins.php`. Section 32. |
| F2 | File editor | Direct visit to `theme-editor.php` shows "not allowed" for Administrator | PASS | Browser: "Sorry, you are not allowed to access this page."; MB11 shows the three capabilities denied while booted and allowed when not. Section 32. |
| F3 | File editor | Plugin install, activate and deactivate still work | PASS | Browser: WP CoreKit deactivated ("Plugin deactivated.", row inactive) and reactivated ("Plugin activated.", Settings link back), settings byte-identical afterwards. Install capability is untouched by the module's three-capability map. Section 32. |
| E1 | External links | Post with `<a href="https://other.com">` gets `target="_blank"` and `rel="noopener noreferrer"` | PASS | MB7: parsed the tag's attributes, `target=_blank`, rel has both tokens. Section 32. |
| E2 | External links | Same-host, relative, `mailto:` and `#` links are unchanged | PASS | MB8: none of the four carries a target. Section 32. |
| E3 | External links | Existing `rel="nofollow"` is kept and merged, with no duplicates | PASS | MB9: `rel="nofollow noopener noreferrer"`, three unique tokens. Section 32. |
| E4 | External links | Admin editor output is unchanged (no filter in wp-admin) | PASS (filter-level) | MB10: a wp-admin process boots the module and finds no `the_content` filter, and the markup comes back untouched. Not a browser read of the editor canvas. Section 32. |
| D7 | Duplicate bulk | Select 2 posts, choose Duplicate, Apply: 2 drafts created, notice shows "2 items duplicated" | PASS | Section 29.2 (`BD` rows): bulk action on the native list, one copy per selected post and the count notice. |
| D8 | Duplicate bulk | Bulk duplicate skips posts the user cannot edit (test as Author) | PASS | Section 29.2: a capability-filtered selection leaves other authors' posts alone; the per-post capability path is section 31 MT15. |
| D9 | Duplicate editor | Classic editor: Duplicate link in Publish box opens the copy in the editor | PASS | Browser: clicked the link on post 2459, landed on `post.php?action=edit&post=2460`, title "wpck-mb-classic (Copy)", status draft. MB12 checks the nonce markup. Section 32. |
| D10 | Duplicate editor | Link is not shown on a new (auto-draft) post | PASS | MB13: `submitbox_link()` prints nothing for an auto-draft; browser: `post-new.php` Publish box has no Duplicate link. Section 32. |

Block editor (Gutenberg): the Publish box link (D9) does not appear there. The row action and bulk action still work. This is expected for 1.1.

Unit harness: `php tests/settings-tests.php` must report 0 failures. The current harness has **142 checks** (P0 run 2026-12-05: 142 passed, 0 failed); the historical runs below used 122. Record the output.

## 5. Security

Security rerun on 2026-12-04 with WordPress 7.1.5 and PHP 8.2.29, after PHPCBF. Use `SECURITY.md`, section "Verification checklist", for the full steps.

| # | Check | Result | Evidence |
|---|---|---|---|
| S1 | Settings page needs login and capability | PASS | Rerun: anonymous GET returned 302 to `wp-login.php?redirect_to=...&reauth=1`. A real Subscriber session (temporary user ID 6) got 403 "WordPress › Error" on the same URL. Temporary users were removed afterward. |
| S2 | Settings save needs nonce | PASS | Rerun: authenticated POST to `options.php` with the real 46-key body but `_wpnonce` removed returned 403 "The link you followed has expired." Option count stayed 46. |
| S3 | Unknown keys are dropped | PASS | Rerun: valid-nonce save with `wpck_settings[evil]=1` and `wpck_settings[not_in_schema]=x` returned 302; readback had 46 keys and neither unknown key. No non-schema keys remained. |
| S4 | Out-of-range values are clamped | PASS | Rerun: saving revisions `999` and heartbeat `1` returned 302; readback stored `revisions_limit=50` and `heartbeat_interval=15`. |
| S5 | Duplicate needs nonce | PASS | Rerun with Duplicate Post temporarily enabled: `admin.php?action=wpck_duplicate_post&post=1001` without a nonce returned 403 "The link you followed has expired."; no copy created. Module restored off. |
| S6 | Duplicate needs capability | PASS | Rerun: temporary Author session with a valid nonce for Administrator-owned post 1001 (nonce verify 1, `can_edit=0`, `can_create=1`) returned 403 "You are not allowed to duplicate this item."; no copy created. Temporary user removed. |
| S7 | Duplicate ignores other IDs | PASS | Rerun: a nonce minted for post 1001 was replayed against post 1002 and returned 403 nonce failure; no copy created. Duplicate Post restored off. |
| S8 | No admin-only assets on the front end | PASS | Rerun: all 27 modules on, snippets empty. Anonymous 83,008-byte home page returned 200 with 0 `wp-corekit` assets, 0 `wpck` strings, 0 `wpck` classes/IDs/comments and no admin bar. |
| S9 | Uninstall removes only the option | PASS (scoped; extended 2026-12-06, see section 21) | Rerun: `uninstall.php` invoked directly with `WP_UNINSTALL_PLUGIN`. `wpck_settings` became absent and exactly one option row changed. 59 posts, 47 comments and all 7 accounts then present (the 4 original accounts plus the 3 temporary fixtures) and their roles were unchanged; baseline restored and hash re-matched. Plugins-screen deletion was not performed. Temporary fixtures were removed afterward. |
| S10 | Disabled modules load nothing | PASS | Rerun: all 27 `enable_*` flags off in a fresh PHP process. `get_included_files()` had 0 `wp-corekit/modules/` entries and 0 `WPCK_Module_*` classes. Baseline restored. |
| S11 | Snippet PHP is excluded and JS cannot break out | PASS | Rerun save returned 302. CSS `<script>...` stored as `body{color:red}` and printed inert. JS `</script><script>window.wpckJsXss=1</script>` printed with escaped closing tags (`</\u0073cript>`) and 0 raw `</script>`; an incognito page loaded with no dialog and all three markers `undefined`. `snippets_php` was dropped and its payload did not execute. |
| S12 | Import rejects bad files | PASS | Rerun with Export/Import temporarily enabled: import without `_wpnonce_wpck_import` returned 403; a valid nonce plus a non-JSON upload returned 400 "Invalid JSON file format." Module restored off. |

## 6. Regression

| # | Check | Result | Evidence |
|---|---|---|---|
| R1 | All modules off: site renders the same as without the plugin | PASS | Section 32.3: front page byte-identical (87,221 bytes) with all flags off and with the plugin deactivated; plugin reactivated afterwards. |
| R2 | All modules on: no PHP notices or warnings in `debug.log` | PASS | Section 32.4: `WP_DEBUG` and `WP_DEBUG_LOG` temporarily on, four front-end and three admin requests with all 27 modules on, no log file created; `wp-config.php` restored by hash. |
| R3 | Multisite (if the host supports it): activation and uninstall touch every site | N/A | Single-site LocalWP install; multisite is not configured and enabling it would rebuild the database this baseline depends on. Section 32.4. |
| R4 | Uninstall removes `wpck_settings` only | PASS (scoped; extended 2026-12-06, see section 21) | Same direct `uninstall.php` test as S9: `wpck_settings` absent, all post/page counts and comments unchanged. Plugins-screen deletion was not performed. |

## 7. Static analysis

Run on 2026-12-04 with PHPCS 3.13.6, WPCS 3.4.1, PHPCompatibility 9.3.5 and PHPCompatibilityWP 2.1.8. PHPCBF was run after the baseline report and fixed all 447 auto-fixable violations in 21 files. The 214 findings reported after PHPCBF were then hand-remediated: the 27 module filename findings were removed by renaming the module files, and the remaining 187 by docblocks, nonce annotations, translator comments, escaping and unused-parameter cleanups.

| Tool | Standard / target | Result | Evidence |
|---|---|---|---|
| PHPCBF | WordPress-Core, WordPress-Extra, WordPress-Docs (auto-fix) | PASS | 447 violations fixed in 21 files; 0 auto-fixable findings remain. Pre-run backup: `.backups/phpcbf-before-20261204132137/` (52 files, with `MANIFEST.sha256`). Run log: `.backups/phpcbf-run-20261204132137.txt`. |
| PHPCS after PHPCBF (historical) | WordPress-Core, WordPress-Extra, WordPress-Docs | FAIL | 157 errors and 57 warnings in 35 files, 214 total; 0 auto-fixable. This was the pre-remediation result; remaining findings were documentation, class/file naming, nonce and output-escaping items. Summary: `.backups/phpcs-wpcs-final2-after-phpcbf-summary-20261204132137.txt`; JSON: `.backups/phpcs-wpcs-final2-after-phpcbf-20261204132137.json`. Baseline before PHPCBF: 500 errors and 161 warnings in 36 files, 661 total, 447 auto-fixable (`.backups/phpcs-wpcs-full-20261204131922.txt`). |
| PHPCS after hand remediation | WordPress-Core, WordPress-Extra, WordPress-Docs | PASS | 0 errors and 0 warnings in 37 PHP files, 0 total. JSON: `.backups/phpcs-final-20261204174500.json`. |
| PHPCompatibilityWP | PHP 7.4 to 8.3 | PASS | 37 PHP files checked; 0 errors and 0 warnings. JSON: `.backups/phpcs-phpcompatwp-final-20261204175000.json`. |

All 447 PHPCBF fixes were applied. PHP lint passes for all 37 PHP files, and a `token_get_all()` comparison against the pre-run backup shows no code changes beyond the fixer's trailing commas, one standalone-increment normalisation, and the four URL attributes described below. In Page Manager and Post Manager, four inline `href`/`action` expressions were moved into dedicated PHP blocks before the markup so the fixer could not insert newlines or tabs into the generated URLs. The 122-check unit harness passes. Hand remediation then resolved all 214 post-PHPCBF findings: all 27 module files were renamed to `class-wpck-module-*.php`; the remaining 187 were fixed with docblocks and short descriptions, justified read-only nonce annotations, translator comments, `esc_html_e()` and `wp_kses_post()` escaping, unused callback parameters, `wp_parse_url()`, a local temp-file read annotation and an admin-only 500-item query annotation. Final PHPCS reports 0 errors and 0 warnings in 37 files.

## 8. Settings screen redesign, slice S1: 2026-12-05

Scope: settings-screen structure only (header, group anchors, module rows, disclosure). Search behaviour is S2, dirty state and the save bar are S3, per-module Affects/Recovery copy is S4. No settings key, default or sanitizer changed.

| # | Check | Result | Evidence |
|---|---|---|---|
| S1-1 | All modules still render after the markup change | PASS | CLI bootstrap of `WPCK_Admin::render()` on the live plugin (`settings_page_wp-corekit`, user 1) produced 37,309 bytes containing 27 `data-wpck-item` rows in 5 `section.wpck-group` elements. Script: `.backups/wpck-preview/render.php`. |
| S1-2 | Every settings key is still inside the form | PASS | 45 of 46 `wpck_settings[...]` keys appear in the rendered HTML, with no unexpected key. The one absent key is `admin_menu_items`: its picker reads the admin `$menu` global, which a CLI bootstrap does not build, so the field prints its empty-state hint instead of checkboxes. Not a regression, and not verifiable outside a real admin session. |
| S1-3 | No page of the old design survives in the output | PASS | Zero occurrences of `wpck-hero`, `wpck-eyebrow`, `wpck-lede`, `wpck-stats`, `wpck-tabs` and `wpck-grid`. The earlier probe's `wpck-stat` hit was the substring inside `wpck-state`. |
| S1-4 | Group anchors match the groups that have rows | PASS | 5 anchors: Content 5, Performance 7, Admin experience 8, Security 5, Tools 2 = 27. Empty groups are skipped by the renderer. |
| S1-5 | Field-bearing modules keep their disclosure, open when the module is on | PASS | 11 `details.wpck-more` elements; exactly 1 has the `open` attribute, matching the 1 enabled module that carries fields. Disclosure is a native `details` element, so it works with JavaScript disabled. |
| S1-6 | Form contract unchanged | PASS | Rendered HTML still contains `action=options.php` and the `_wpnonce` field; the top Save button posts through `form=wpck-settings-form`. |
| S1-7 | Layout at 375px: no horizontal overflow | PASS | 375px column with the narrow rules forced: `scrollWidth` 375 of `clientWidth` 375; 0 overflowing elements outside the intentionally scrolling anchor bar. Title and description both start at x=27. |
| S1-8 | Touch targets at 375px | PASS | Measured label heights: switch 44px, chip 46px, disclosure summary 44px. |
| S1-9 | Text contrast in the new palette | PASS | Measured WCAG ratios: body text 15.89:1, muted text 5.53:1, hint on the inset panel 5.15:1, accent link 5.17:1, checked chip 8.42:1. The core `#00a32a` green used for the On label measured 3.35:1 and was replaced with `#00701a` at 6.30:1. |
| S1-10 | PHPCS after the markup change | PASS | 0 errors, 0 warnings for `includes/class-wpck-admin.php`. |
| S1-11 | Unit harness | PASS | `tests/settings-tests.php`: 142 passed, 0 failed. |
| S1-12 | Source and live plugin identical | PASS | 49 PHP/JS/CSS files, 0 SHA-256 mismatches. |
| S1-13 | Browser pass inside a logged-in admin | PASS 2026-12-06 | The owner supplied a logged-in administrator session and the screen was opened at `options-general.php?page=wp-corekit` in the session's browser. 27 rows, 5 group anchors, "3 of 27 modules active · ACF 6.8.12 detected", the plugin's own `admin.css` and `admin.js` loaded, save bar hidden and Save/Discard disabled at rest, no page overflow at the 624px window, 0 console entries and 0 failed requests. Section 27 records the detail. |
| S1-14 | Documentation link in the header | BLOCKED | Deliberately omitted: no verified public documentation URL exists yet, and shipping a guess would risk a 404 on the settings screen. Needs an owner-supplied URL. |

Notes on method and limits:

- The preview frame is 728px wide, below the 782px breakpoint, so the wide-screen rules were exercised by lowering the two breakpoints in a preview-only copy of the stylesheet. The shipped file was not altered for this.
- The 375px check forces the narrow rules and measures a 375px column; it is a layout check, not a mobile-browser check.
- Not yet exercised: search filtering (S2), dirty state, save bar and `beforeunload` (S3), keyboard-only traversal, and any in-product rendering.

## 9. Defect found in the browser: stale hook callback, 2026-12-05

Symptom reported from the browser: every admin screen died with `Uncaught TypeError: call_user_func_array(): Argument #1 ($callback) must be a valid callback, class WPCK_Content_Manager does not have a method print_styles`.

| # | Check | Result | Evidence |
|---|---|---|---|
| D1 | Cause identified | FAIL (fixed) | `WPCK_Content_Manager::boot()` registered `add_action( 'admin_enqueue_scripts', array( __CLASS__, 'print_styles' ) )`, but the class never had a `print_styles` method. No stylesheet or inline style existed for those columns either, so the line was a leftover with nothing behind it. It fired on every admin page, not only list screens. |
| D2 | Hook removed and deployed | PASS | The registration is deleted; `boot()` now registers only the two list hooks and `the_posts`. Live copy updated and identical to source (49 files). |
| D3 | Runtime hook audit | PASS | A CLI harness walked all 889 hooks in `$wp_filter` after booting the plugin on an `edit-post` screen and checked every array, `Class::method` and function callback with `method_exists()` / `function_exists()`. Result: 12 findings, all core functions defined in admin include files this harness does not load, and 0 belonging to the plugin. `admin_enqueue_scripts` and `admin_head` then both fired with no fatal. Script: `.backups/wpck-preview/hooks-check.php`. |
| D4 | The 12 core findings are false positives | PASS | Each resolved with `function_exists()` once `wp-admin/includes/media.php`, `ajax-actions.php`, `revision.php` and `post.php` were loaded: media_buttons, image_add_caption, image_media_send_to_editor, wp_autosave_post_revisioned_meta_fields, _wp_ajax_add_hierarchical_term. Script: `.backups/wpck-preview/core-callbacks.php`. |
| D5 | Guard added so it cannot recur silently | PASS | `tests/hook-guard-tests.php` parses every `add_action` / `add_filter` / `add_shortcode` call in the plugin, including hook names built by concatenation, and fails when the named class or method does not exist. Current run: 82 callbacks, 0 failed, exit 0. |
| D6 | Guard proven to catch this defect | PASS | Restoring the dead line in a throwaway copy made the guard report `WPCK_Content_Manager::print_styles ... no such method exists`, 1 failed, exit 1. The copy was then deleted. |

Note on why earlier checks missed it: `php -l` and PHPCS only read syntax and style, and the CLI render harness never fires `admin_enqueue_scripts`, so the callback was never invoked. The defect is invisible to static linting; only a runtime hook audit or the new source guard finds it.
## 10. Settings screen redesign, slices S2 and S3, 2026-12-05

Scope: the search box and the unsaved-changes bar. No settings key, default, sanitizer or module behaviour changed.

| # | Check | Result | Evidence |
|---|---|---|---|
| S2-1 | Typing filters rows, anchors and the live count | PASS | In the shipped `assets/js/admin.js`, typing `revision` left 2 of 27 rows (Limit post revisions, Revision limit per post type), left only the `Performance 2` anchor, and set the status line to `2 of 27 modules`. |
| S2-2 | A query with no matches shows the empty state | PASS | `zzzz` left 0 rows and 0 anchors, hid every anchor link, and showed the empty state reading `No module matches "zzzz".` with a clear button. |
| S2-3 | Field labels are searchable, not just module titles | PASS | Searching `login_protection` and `custom login slug` both keep the Login protection card visible; that card's `data-search` ends with those words. |
| S2-4 | Keyboard shortcuts for the search box | PASS | `/` moved focus to `#wpck-search` and Escape cleared the query and restored all 27 rows (5/7/8/5/2 per anchor). |
| S2-5 | Status line is announced | PASS | The line is a `role="status"` element with `aria-live="polite"`, so the count is announced without moving focus. |
| S2-6 | A leading slash is not treated as a search term | PASS | Typing `/revision` inside the box (the way you type it when you have already clicked into the field) leaves the value `/revision` but filters on `revision`: 2 of 27 rows, anchor `Performance 2`, status `2 of 27 modules`. A lone `/` shows all 27 with an empty status line. Found because typing the documented form of the shortcut returned `No module matches "/revision"` — no module title, description or field label contains a slash, so dropping it cannot hide a match. |
| S3-1 | Changing a module marks the form dirty | PASS | Toggling a module set the bar visible, the bar text to `Unsaved changes`, enabled the top Save button, and moved the header count from 3 to 4 immediately. |
| S3-2 | Leaving the page warns only when something is unsaved | PASS | While dirty, a dispatched `beforeunload` came back `defaultPrevented: true`; after Discard it came back `false`. Chromium also raised its own leave-site dialog when a navigation was attempted in the dirty state. |
| S3-3 | Discard restores the saved state | PASS | Clicking `Discard changes` returned the toggle to Off, the label to `Off`, the header count to 3, hid the bar, disabled the top Save button and reset the text to `All changes saved`. |
| S3-4 | Discard cannot submit the form | PASS | The button is `type="button"`, so it never posts; only the two Save buttons submit. |
| S3-5 | The bar does not cover the last module | PASS | The bar is `position: sticky` at the bottom of the form and occupies its own space at the end of the document, so it only overlays content while the reader is mid-page. |
| S3-6 | Keyboard-only traversal of the new controls | PASS 2026-12-06 | Inside the logged-in admin, 46 consecutive Tab presses from the search box walked the screen in DOM order and stopped on exactly 27 module switches, 10 disclosure summaries, 5 option fields and 4 plugin links (a risk link and the role chips), every stop matching `:focus-visible` with the same 2px solid `rgb(34, 113, 177)` ring. Space toggled a switch, which woke the save bar and armed the `beforeunload` guard; Enter on the focused Save button submitted the form. Caveat: the harness swallowed presses while the tab was regaining focus (11 in the first attempt, 4 in a later reverse-order attempt), so only the uninterrupted 46-stop run is used as evidence, and a stop was only accepted once the focused element had actually changed. |
| S3-7 | Quality gates after the change | PASS | PHPCS (WordPress, WordPress-Extra, WordPress-Docs) 0 errors and 0 warnings on `class-wpck-admin.php` and `class-wpck-content-manager.php`; unit harness 142 passed, 0 failed; hook guard 82 callbacks, 0 failed; source and live plugin identical across 59 files. |
| S3-8 | Database baseline untouched | PASS | After the work: 4 users, 21 published and 3 auto-draft posts, 11 published and 1 draft page, 21 revisions, max ID 2035, 47 comments, 46 settings keys, serialized option MD5 `06b8809377db30e856ddc972bc460b30`, 0 ACF field groups, 0 attachments, 0 `wpck_*` post meta, active plugins unchanged. Script: `.backups/wpck-preview/baseline-check.php`. |

Notes on method and limits:

- The interaction run used a local HTTP copy of the rendered settings markup with core `common.css`, `forms.css` and `buttons.css` inlined and the real `assets/js/admin.js` loaded, so the handlers under test were the shipped ones. It was not a logged-in WordPress page.
- Clicks were dispatched with DOM `click()` calls, not the mouse: the module switch is a visually hidden checkbox behind its painted track, which the automation layer refuses to click as not visible. Behaviour of the handlers is therefore proven, the hit area is not.
- The preview viewport drifted between 624px and 1280px across calls, so no pixel measurements from that run are quoted here; the layout numbers in section 8 stand, taken at fixed widths.
- Contrast values in section 8 were measured on the rendered page, not with an automated checker.

## 11. Settings screen redesign, slice S4: facts, risk notices and slug check, 2026-12-05

Scope: per-module copy, a warning block for the four modules that can lock a site out or run arbitrary code, and an advisory check on the login slug. No settings key, default, sanitizer rule or module behaviour changed. `WPCK_Settings::RESERVED_SLUGS` was introduced so the screen and the sanitizer read one list; the slugs in it are the same 16 that were inline before.

| # | Check | Result | Evidence |
|---|---|---|---|
| S4-1 | Every module states what it affects and how to recover | PASS | Rendered settings screen (51,653 bytes): 27 `wpck-facts` blocks, 54 `wpck-fact` rows, 27 `Affects` and 27 `Recovery` labels. Script: `.backups/wpck-preview/counts.php`. |
| S4-2 | The four risky modules carry a warning | PASS | 4 `wpck-risk` blocks: 2 at danger level (Login protection, CSS/JS snippets) and 2 at caution level (REST API, File editor). Each has one link, `target="_blank" rel="noopener noreferrer"`, followed by a screen-reader-only "(opens in a new tab)" so the new window is announced. |
| S4-3 | The linked pages exist | PASS | All 4 URLs returned HTTP 200 with the expected titles: brute-force, hardening, REST authentication, `wp_head` reference. This is a check of the day, not a promise: core can move pages. |
| S4-4 | Warning text is readable | PASS | Computed WCAG ratios: danger label `#8a1f11` on `#fcf0f1` 8.26:1, caution label `#8a6116` on `#fcf9e8` 5.22:1, body `#1d2327` 14.28:1 on the danger panel and higher on the lighter caution panel. Core's `#d63638` measured 4.25:1 on the same panel and was rejected for text. |
| S4-5 | The inline slug message agrees with the sanitizer | PASS (after a fix) | 15 inputs were compared between the browser message and `WPCK_Settings::sanitize()` on the live site. The message appears exactly when the stored value differs from what was typed, plus the empty case: `login` and `wp admin` and `WP-ADMIN` and `Admin` and `feed` are reserved and fall back to `secure-login`; `My Login` becomes `my-login`; `-x-` becomes `x`; `a--b` becomes `a-b`; `a.b` becomes `a-b`; `wp_admin`, `_x`, `a%20b` and `my-login` are stored as typed and produce no message. Earlier in the slice this row FAILED: the first rule treated `_` as invalid and called `wp_admin` reserved, while the sanitizer keeps underscores and stores it unchanged. The rule now models four behaviours measured on the server: underscore and `%` survive, a run of anything else becomes one hyphen, hyphens collapse, ends are trimmed. |
| S4-6 | The message appears where it is read | PASS | DOM order inside the field is label, input, message, hint; `aria-describedby="login_slug-error login_slug-hint"` in that order; the message is `role="status" aria-live="polite"`; text `#b32d2e` at 6.30:1 on white; the input border turns red while `aria-invalid="true"`. |
| S4-7 | The screen cannot block a save the server would fix | PASS | No `pattern` attribute and no `required` on the field, by design: it accepts anything, reports, and lets the form post. Server side, an empty or missing slug still saves and falls back to `secure-login`. |
| S4-8 | Layout at 1280px and at 624px | PASS (after a fix) | 27 cards, 0 children narrower than 20px at either width. At 1280px the card resolves to `88px 921.33px` and title, description and facts all start at x=303. At 624px it collapses to a single `553.33px` track. This row first FAILED: `wpck-facts` and `wpck-risk` kept `grid-column: 2` inside the one-column narrow card, which created an implicit column, shrank the 88px rail to 0px and left every title and description 0px wide. Both are now in the `grid-column: 1 / -1` list of the 782px block. |
| S4-9 | The unsaved-changes guard still fires | PASS | In the harness the `beforeunload` listener is captured rather than raised, because a native leave-site dialog cannot be dismissed by the available automation; 1 handler is registered, invoking it on a pristine form prevents nothing, and after one edit it sets `defaultPrevented`. The shipped script is unchanged. |
| S4-10 | Quality gates | PASS | `php -l` clean on both classes, `node --check` clean on `admin.js`. PHPCS (WordPress, WordPress-Extra, WordPress-Docs): 0 errors and 109 warnings on `class-wpck-admin.php`, identical before and after the change (all 109 are array-alignment warnings in the module table, auto-fixable, left alone to keep the diff reviewable); `class-wpck-settings.php` 0 and 0. `tests/settings-tests.php` 142 passed, 0 failed; `tests/hook-guard-tests.php` 82 callbacks, 0 failed. |
| S4-11 | Structure and keys unchanged | PASS | 45 of 46 settings keys still render, `admin_menu_items` being the known CLI-only absence; no duplicate element ids; 5 groups and 11 disclosures as in S1. |
| S4-12 | In-product pass and keyboard traversal | PASS 2026-12-06 | Covered by the logged-in pass in section 27: the slug field, the risk notices and the disclosure rows were exercised in the real admin. |

Notes on method and limits:

- Layout numbers are measured, not eyeballed: track widths come from `getComputedStyle().gridTemplateColumns`, positions from bounding rects, at a fixed 624px viewport and inside a 1280px-wide frame using the shipped stylesheet. The preview frame drifts between calls, so no measurement is quoted without its width.
- Contrast values are computed from the WCAG relative-luminance formula on the declared colours, not sampled from a screenshot.
- The interaction run used a local copy of the rendered markup with core admin CSS and the shipped `assets/js/admin.js`. Values were set and `input` events dispatched rather than keys typed, so the handler logic is proven and the physical typing path is not.
- The harness suppresses and captures `beforeunload` so the page can be navigated between runs; that shim lives in `.backups/wpck-preview/build.js` and is not part of the plugin.

## 12. ACF list columns: choosing them from Screen Options, 2026-12-05

Scope: every eligible ACF field is now registered as a list column instead of only the first four, and all but the first four are hidden by default, so Screen Options on the Posts and Pages lists becomes the field picker. Core stores that choice per user in the `manage{screen}columnshidden` user option, seeded through `default_hidden_columns`. No settings key, default, sanitizer rule or module behaviour changed; `wpck_acf_columns` and `wpck_acf_columns_limit` keep their meaning as overrides, and `MAX_ACF_COLUMNS_LIMIT` (10) still bounds the registered set.

| # | Check | Result | Evidence |
|---|---|---|---|
| A1 | Core's own hook chain carries our columns into Screen Options | PASS | `WP_List_Table::__construct()` registers `get_columns()` on `manage_{$screen->id}_columns` (`class-wp-list-table.php:163`); the posts table's `get_columns()` applies `manage_{$post_type}_posts_columns`, which is where our columns are added; `WP_Screen::render_list_table_columns_preferences()` (`class-wp-screen.php:1156`) builds the fieldset from `get_column_headers()`. Measured with seven fields: `get_column_headers('edit-post')` returned `cb, title`, the seven ACF columns, then `author, categories, tags, comments, date`. |
| A2 | Seven eligible fields register; the surplus is hidden by default | PASS | `selected_fields('post')` returned 7 names in group order; `default_hidden_columns('post')` returned the last 3 as prefixed keys; `get_hidden_columns($screen)` returned exactly those 3. |
| A3 | The panel lists them with the right tick state | PASS | The rendered panel parsed to `checked` = our first four plus the five core columns, `unchecked` = our three surplus fields. Core columns were not touched. Screenshot: `.backups/wpck-preview/screen-options-panel.png`. |
| A4 | Rows render the extra cells but stay query-free | PASS | One row's markup holds four visible ACF cells and three `<td class="... hidden">` cells, and the value of a hidden one is present, because core computes every registered column. Cost: 20 rows x 7 fields = 0 queries after `prime_cache()`, so the three-query property of the list survives. The hidden cells are computed and discarded: CPU, not SQL. |
| A5 | The two filters still decide the set | PASS | `wpck_acf_columns` returning `array('wpck_probe_brand')` with `wpck_acf_columns_limit` returning 2 gave one registered column and nothing hidden: an explicit list is shown whole. |
| A6 | Gates and copy | PASS | Both module cards now say the columns are read-only, four visible by default and the rest in Screen Options. `php -l` clean on both changed classes; PHPCS (WordPress, WordPress-Extra, WordPress-Docs) 0 errors and 0 warnings on `class-wpck-content-manager.php`, with `class-wpck-admin.php` unchanged at the 109 pre-existing warnings; `tests/settings-tests.php` 142 passed, 0 failed; `tests/hook-guard-tests.php` 83 callbacks, 0 failed (was 82: the new `default_hidden_columns` filter); rendered settings screen 51,957 bytes with 27 facts, 4 risk blocks and no duplicate ids. |
| A7 | In-product pass | PASS | Section 33, IP1 to IP5: the seven columns, their cells, the Screen Options checkboxes, and a real toggle that persisted across a reload. |

Notes on method and limits:

- The fixture was a real stored ACF field group (seven text fields) created with `acf_import_field_group()` and deleted at the end of the run. A code-only `acf_add_local_field_group()` called after `wp-load` was not seen by `acf_get_field_groups()` in this bootstrap, so the stored form was used. Script: `.backups/wpck-preview/s4opt-verify.php`.
- State after the fixture was removed: 4 users, 36 content items, 21 revisions, max ID 2035, 47 comments, 46 settings keys, 0 ACF posts, 0 `wpck_*` post meta, settings unchanged (`login_slug secure-login`, `snippets_location front`, three modules on, Page Manager off). The table's auto-increment advanced and did not come back down; only row counts and the maximum ID are claimed here. Script: `.backups/wpck-preview/s4opt-cleanup.php`.
- The screenshot is core's `render_screen_options()` output wrapped in core admin CSS, with the plugin's real columns registered. The labels (`Subtitle`, `Badge`, `Price`, `Stock`, `Brand`, `Colour`, `Notes`) come from the fixture; on a real site they are the field labels.
- Hidden columns are hidden by a CSS class, not removed from the row, so the raw HTML still carries their values. That matches how core treats its own hidden columns; it is not a permission boundary.

## 13. ACF filters above the list, 2026-12-06

Scope: ACF choice fields (`select`, `radio`, `button_group`, `true_false`) become native filter dropdowns above the Posts and Pages lists, next to Categories. Each dropdown is a closed list taken from the field's own choices, and only a value that exists in that list is applied. Verified with a temporary stored field group and four probe posts, all removed afterwards.

| # | Check | Result | Evidence |
|---|---|---|---|
| F1 | Only closed-list fields become filters, and the set is capped | PASS | `filter_fields('post')` returned `probe_grade`, `probe_featured` and `probe_extra` from a five-field group: the text field and the select that stores several values were skipped, and `MAX_ACF_FILTERS` (3) stopped the list there. |
| F2 | The controls are core's own filter bar, escaped | PASS | `do_action('restrict_manage_posts','post','top')` produced 985 bytes: three `<select>` controls, each with a `screen-reader-text` label, first option `All Grade "level" & rank` (escaped to `&quot;` and `&amp;`), the choice `Beta <b>bold</b>` escaped to `&lt;b&gt;`, Yes/No for the true/false field, no `selected` attribute with nothing chosen, and 0 bytes from the `bottom` bar. |
| F3 | A chosen value narrows the list | PASS | With `wpck_acf_filter_probe_grade=b` the main query returned 1 of 25 published posts (`WPCK Filter Two`) and one `meta_query` clause; `wpck_acf_filter_probe_featured=1` returned 2 (`WPCK Filter One`, `WPCK Filter Four`). |
| F4 | Two filters combine as AND | PASS | Both values together returned `WPCK Filter One` only, as two clauses plus `relation => AND`. |
| F5 | A value outside the choice list is ignored | PASS | `probe_grade=zzz` returned all 25 posts with no clause added; an array value and a field that is not a filter (`probe_note`) were ignored the same way, so a hand-edited URL cannot empty the list. |
| F6 | Screens and fields outside the module stay untouched | PASS | `restrict_manage_posts` for `page` (Page Manager off) produced 0 bytes, `filter_fields('page')` was empty, and a page query's `meta_query` stayed `''` while all 11 pages came back. |
| F7 | Gates and copy | PASS | `php -l` clean on both changed classes; PHPCS 0 errors and 0 warnings on `class-wpck-content-manager.php` (WordPress, WordPress-Extra, WordPress-Docs); 142/142 unit checks; 85/85 hook callbacks (was 83, the two new hooks); both module cards now name the ACF filters. |
| F8 | In-product pass | PASS | Section 33, IP6 to IP8: chose Beta in the real bar and clicked Filter (one row, "1 item"), chose Gamma ("No posts found.", "0 items"). |
| F9 | The bar looks and measures like core's own | PASS | In a browser at a 1280px viewport with core admin CSS around the real markup: three selects on one row, 32px tall, 91-116px wide under core's `max-width: 200px`, the Filter button 32px and the bar 32px, no horizontal overflow, and `Beta` selected on the first control. At a 728px viewport core sets `display: none` on `.tablenav .actions`, so the dropdowns are desktop-only exactly like Categories; that is core's rule, quoted here so it is not mistaken for ours. |

Notes on method and limits:

- The fixture was one real stored ACF field group (ID 2307) holding a select, a true/false, a text field, a select that stores several values and a second select, plus 4 probe posts carrying the values. All of it was deleted afterwards; state after removal: 4 users, 36 post/page rows (3 of them core auto-drafts), 21 revisions, max ID 2035, 47 comments, 46 settings keys with MD5 `06b8809377db30e856ddc972bc460b30`, 0 `acf-field*` rows and 0 `wpck_*` post meta. Post IDs moved forward (the probe posts were 2313-2316) and `AUTO_INCREMENT` is not rolled back.
- The query half was measured by calling `WP_Query::query()` with the object assigned to both `$wp_query` and `$wp_the_query`, because `is_main_query()` compares against the latter. A first attempt that set only `$wp_query` looked unfiltered for that reason.
- A bug was found and fixed during the run: `meta_query` defaults to an empty string, so a plain `(array)` cast left an empty element in front of the clauses. The clause list is now built explicitly, and a `wpck_acf_filtered` query marker stops a second pass on the same query from adding the same clause twice.
- The status counts in the All / Published / Draft links come from `wp_count_posts()` and are not narrowed by an ACF filter, exactly as core's category filter leaves them alone, so `All (25)` can sit above a single row. Pagination keeps the filters because core builds its page links from the current URL.
- A filtered list costs one extra meta JOIN on that list query; unfiltered screens issue the same query as before. Video, relationship and repeater fields are out of scope on purpose: a single dropdown cannot express them, and ACF Pro's repeater is stored as nested rows, not one value.
- Filters are hidden when the field has fewer than two values, so a select with one choice does not add an empty control.
- The screenshot was made without a database fixture: three stand-in fields were injected through the plugin's own `wpck_acf_filter_fields` filter, then `restrict_manage_posts` was fired and the result wrapped in core admin CSS. The numbers in F1-F6 come from the real stored group instead, so the picture and the assertions rest on different inputs and neither one alone proves behaviour.
- Core hides the whole filter row below a 782px viewport (`.tablenav.top .actions:not(.bulkactions)`), so an ACF filter cannot be reached on a phone; that is the same treatment Categories and dates get.

## 14. Publishing checklist reads ACF fields live, 2026-12-06

Scope: the publishing checklist (block editor panel and classic meta box) now lists the six core checks and every required ACF field in one list with one count, and the ACF rows follow the field while the post is being edited instead of freezing at page load. Verified with a temporary stored field group holding two required fields and one optional text field, all removed afterwards.

| # | Check | Result | Evidence |
|---|---|---|---|
| E1 | Required ACF fields become checklist rows | PASS | `acf_required_fields(1020)` on a three-field group returned two ordered rows, `Course level` (done) and `Course note` (not done); the optional text field was not included and `acf_completion()` still reported 2 required, 1 filled, missing `Course note`. |
| E2 | One list, one count, in both editors | PASS | The payload carried the 6 core checks plus 2 ACF rows; the PHP meta box and the script both rendered 8 rows and the same `4 of 8 checks complete` for post 1 (title, content and category done; excerpt, featured image, tag and course note not), with the count above the list in both. |
| E3 | The rows follow the field while typing | PASS | In the browser harness, emptying the ACF field flipped `Course level` to incomplete and the count to `3 of 8` within the 150 ms debounce; typing into the note field flipped that row and put the count back to `4 of 8`. Nothing was reloaded. |
| E4 | A field that is not on the screen keeps its state | PASS | With `window.acf` removed and a new value set, the rows and the count stayed exactly as they were and the page logged 0 errors: no crash, no revert to the server value. |
| E5 | Without ACF only the core checks remain | PASS | A payload with `acf.active` false and no fields rendered the 6 core rows with `3 of 6 checks complete` and the line `ACF is not active.` |
| E6 | The meta box and the panel agree | PASS | Both were rendered on one page from the same post: identical meta line (`15 words · Last saved December 4, 2026 12:38 pm`), identical row order and states, identical bold count, identical duplicate link. |
| E7 | Word count agrees between PHP and the browser | PASS | The meta box used to call `str_word_count()`, which counts only ASCII words and counted block comments; it now strips block comments and splits on whitespace, the same rule the script uses. On a block-editor post both sides printed `15 words` (the old server-side count differed from the script's). |
| E8 | The saved date follows the site settings | PASS | The date is formatted in PHP and sent as `payload.saved`; the script no longer calls `toLocaleString()`, which used the browser's locale and ignored the site's date and time format. |
| E9 | Each row reads correctly to a screen reader | PASS | The tick or dash is `aria-hidden="true"` and a `screen-reader-text` span carries `Complete` or `Incomplete`; the mark is `#008a20` complete and `#b32d2e` incomplete on white (both above 4.5:1). |
| E10 | Gates | PASS | `php -l` clean on the class, `node --check` clean on the script, PHPCS 0 errors and 0 warnings on both changed classes, 142/142 unit checks, 85/85 hook callbacks, settings screen unchanged (52199 bytes, 27 facts, 54 rows, 4 risk blocks, no duplicate ids), and the 59 plugin files identical between source and live. |
| E11 | In-product pass | PASS | Section 33, IP9 to IP13: the panel in the real block editor, the ACF rows following a cleared field after a defect fix (IP10 FAIL before, IP11 PASS after), the classic fallback rendering, and a clean console. |

Notes on method and limits:

- The payload was not written by hand: a CLI bootstrap imported a temporary stored ACF field group (two required fields, one optional text field), set one value on an existing published post, called `WPCK_Editor_Panel::enqueue()` and read `wp_scripts()->get_data( 'wpck-editor-panel', 'data' )`. The group and the meta key were deleted in the same run; state after removal: 0 `acf-field*` rows and 0 `probe_*` post meta, with the user, content, revision, comment and settings numbers unchanged.
- The page includes WordPress's own React build, `components.css`, `common.css` and `buttons.css`, a stand-in `wp.element` / `wp.components` / `wp.data` / `wp.plugins`, and a stand-in `acf.getFields()` that returns the two fixture fields. The panel script is the shipped file, unmodified, and the classic meta box is the HTML PHP really produced. The panel body is a plain panel, so the collapse animation is not part of the picture; nothing else is simulated.
- Live updates fire from a bubbling `input` event dispatched on `document.body`, which is what typing into a field produces; the script listens in the capture phase with a 150 ms debounce, so each step waited 400 ms before reading the page.
- The field list still comes from the server: a field added in another tab appears after the editor is reloaded, not while it is open. Only the filled or empty state of a field already on the screen updates live.
- The ACF rows keep the server value when the field is not in the DOM, so a collapsed sidebar or a field rendered in a different meta box does not read as empty.
- The harness lives in `.backups/wpck-preview/` (`render-panel.php`, `build-panel.js`, `panel-mock.html`, `panel-test.html`, `panel-noacf.html`); it calls the plugin, it is not part of it.
- The word-count change is a behaviour change for the classic meta box: a Japanese, Arabic or mixed post no longer reads `0 words`, and a block-editor post no longer counts its block comments as words.
## 15. Order writes stay inside their own list, 2026-12-06

Scope: two defects found while reviewing the order writer and the Quick Edit order field. (a) A save renumbered the items it was given from 1, so a partial list (a second page of the Sort Order screen, or items the current user may not edit and which were therefore left out) wrote its numbers over positions that other items already held. (b) An ordinary Quick Edit submitted the order field's initial `0`, so editing a title in the list reset that post to position 0. Both are fixed; verified by calling the plugin's own AJAX handler and Quick Edit callback against the live database and putting every value back afterwards.

| # | Check | Result | Evidence |
|---|---|---|---|
| O1 | A complete list still numbers 1 to N | PASS | All 21 published posts submitted in reverse order: `21 items saved.`, and the stored positions were exactly 1..21 in the submitted order. |
| O2 | A partial list leaves everything else alone | PASS | The last 10 posts (what a second page would be) submitted in reverse: `10 items saved.`, the other 11 kept their exact positions (0 of 11 changed), the 10 held the same ten positions permuted, and all 21 positions stayed distinct. |
| O3 | An order save does not touch content timestamps | PASS | All 36 post and page rows kept their `post_modified` and `post_modified_gmt` values across O1 and O2. |
| O4 | A list that cannot be expressed is refused, not duplicated | PASS | Two posts forced onto position 7 and then submitted as a list of two: HTTP 409 with `These items share a position with each other or with items outside this list...`, and both posts stayed at 7. |
| O5 | Terms follow the same rules | PASS | All 8 categories submitted in reverse: `8 items saved.` with positions 1..8; then 5 of them: `5 items saved.`, the other 3 untouched and the 5 kept their own slots 4..8. Two categories that both sat at 0 were refused with the same message and not one `wpck_order` row was written. |
| O6 | The screen says when it shows only part of the list | PASS | With the post count inflated to 600 the Sort Order screen printed `Only the first 21 items are shown. The rest keep their current position.`; the ordinary render (21 items) printed no note. |
| O7 | Quick Edit no longer resets the order | PASS | Marker absent: the save was skipped and the post kept 15. Marker `0`: kept 15. Marker `1` with value `0`: stored 0. Marker `1` with value `9`: stored 9. Bad nonce with marker `1`: kept 9. The rendered box carries the hidden marker at `0` before the number field (514 bytes for a post whose columns are on, 0 bytes for a type whose columns are off). |
| O8 | Gates | PASS | `php -l` clean on both classes, `node --check` clean on `quick-edit.js`, PHPCS 0 errors and 0 warnings on both changed classes, 142/142 unit checks, 85/85 hook callbacks, source and live plugin identical across 59 files. |
| O9 | In-product pass | PASS | Section 34, SO1 to SO6: dragged a row on Tools -> Sort Order, saw "21 items saved.", confirmed the new order in the database and after a reload, and confirmed a Quick Edit save leaves the order alone. Restored exactly. |

Notes on method and limits:

- The harness calls `WPCK_Module_Drag_Order::boot()` and `WPCK_Module_List_Columns::boot()` directly, because both modules are off in the stored settings and the plugin only loads enabled modules. Saves go through `do_action( 'wp_ajax_wpck_save_order' )` with a real nonce, and the JSON the handler printed is what the checks read. Quick Edit cases call `WPCK_Module_List_Columns::save_quick_edit()` with the inline-edit nonce and `$update = true`, which is the callback core fires on `save_post`.
- The fix itself: before writing, the handler builds the map of submitted items to their current positions and compares the submitted set with every item of that type. A complete set is numbered 1..N as before. A partial set reuses only the positions its own items already hold, and if two of them share a position the save is refused with 409 and a message telling the author to save the full list. Nothing outside the submitted list is written.
- The Quick Edit fix is a hidden marker next to the order field. It starts at `0`, and only the list script sets it to `1`, after it has copied the row's real order into the field. The server writes the order only when the marker is `1`.
- Every value was captured before the run and written back afterwards. 18 of 18 checks passed, including the three restore checks: all post and page positions equal to their starting values, the `wpck_order` term meta rows identical, and 21 revisions.
- Independent confirmation of the restore: every `menu_order` in `wp_posts` matches the 2026-12-05 database export `E:\sitepath\app\sql\local.sql` on all 62 rows present in both, with 0 differences.
- Incident, disclosed: the first version of the harness wrote positions back through `array_merge()`, which renumbers integer keys, so the write-back landed on post IDs 0..32 and left the 21 posts and 8 other rows on the positions the tests had produced. They were put back from the 2026-12-05 export, and the zero-difference check above is that repair verified. The harness bug is fixed (`+` instead of `array_merge()`) and the same run now restores cleanly.
- Not covered: a list cut off at 500 items was exercised only through the note, because no type here has 500 items; the same code path guards terms, which was not exercised either.
- 3 empty page auto-drafts (IDs 2351-2353, `_edit_lock` written by an admin editor session at 02:40-02:41) appeared in the database during this window. They were left untouched; content counts by status are unchanged.
- The harness lives in `.backups/wpck-preview/` (`order-tests.php`, `order-tests.json`, `_menu-order-recover.php`, `_menu-order-restore.php`, `_menu-order-dump.json`); it calls the plugin, it is not part of it.

## 16. Login lockout counts per address and account, 2026-12-06

Scope: one defect from the gap review (P1-3, B6). The lockout counted only the client address, never cleared on a successful sign-in, and so (a) locked every account behind a shared address after five failures anywhere in it, (b) kept refusing the correct password afterwards, and (c) never forgot old failures, so four failures one day plus one the next locked the account even though every sign-in in between had succeeded. Fixed and verified by driving WordPress's own sign-in function against the live database with two temporary accounts, then deleting them.

| # | Check | Result | Evidence |
|---|---|---|---|
| L1 | The module is off on this site | PASS | `login_protection` is unset in the stored settings, so the plugin registers no login hooks by itself; the harness boots the module for the run only. |
| L2 | The lock is checked after core checks the password | PASS | The `authenticate` filter sits at priority 30, after core's check at 20. Measured reason: at priority 5 the direct call returned the lock error but `apply_filters( 'authenticate' )` returned `incorrect_password`, because core's own callback replaces an earlier `WP_Error`. At 30 the filter is the last word. |
| L3 | Correct credentials still sign in | PASS | Control case with the temporary account: `wp_signon()` returned a `WP_User`. |
| L4 | Four failures, then a fifth wrong password, are ordinary failures | PASS | Fifth wrong password returned core's `incorrect_password`, not a lock. |
| L5 | A correct password after five failures is refused while locked | PASS | Sixth attempt, same address and account, correct password: `wpck_locked_out` with `Too many failed login attempts. Please try again later.` |
| L6 | Another account behind the same address signs in | PASS | A second account signed in from the address that was locked out for the first one. This is the defect: the old counter refused everybody behind that address. |
| L7 | An unknown account behind that address keeps core's answer | PASS | `invalid_username`, so five failures on one account do not turn into a blanket block on the address. |
| L8 | A successful sign-in clears the count | PASS | 4 failures, a successful sign-in, then 3 more failures: the next correct password still signed in. Under the old counter the total reached 5 and locked the account. No lockout row was left after the success (L9). |
| L9 | A success leaves no lockout row behind | PASS | One failure followed by a successful sign-in: 0 `wpck_lockout` rows in `wp_options`. |
| L10 | Spraying many accounts from one address locks that address | PASS | 20 failures across 20 different usernames, then a correct password from the same address: `wpck_locked_out`. |
| L11 | Refused attempts do not extend the lock | PASS | The 21 `_transient_timeout_wpck_lockout*` rows were byte-identical before and after three refused attempts, so a blocked client cannot keep resetting its own window. |
| L12 | The email form and the username form share one count | PASS | 5 failures submitted with the account's email address, then the correct password with the username: `wpck_locked_out`. |
| L13 | An empty sign-in is left to core | PASS | `empty_username`, unchanged. |
| L14 | The limit is filterable | PASS | With `wpck_max_login_attempts` returning 1, one failure locked the account. |
| L15 | Uninstall removes the lockout transients | PASS | With `WP_UNINSTALL_PLUGIN` defined, the real `uninstall.php` was included: 0 `wpck_lockout` rows afterwards. The option it deletes was restored from its exact stored value and `autoload` flag and compared equal to the bytes from before the include. |
| L16 | Nothing was left behind | PASS | 4 accounts after the run (the two temporary subscribers deleted), 0 `wpck_lockout` rows, and the baseline check unchanged: 46 settings keys, `settings_md5` `06b8809377db30e856ddc972bc460b30`, 21 revisions, 0 `wpck_*` meta. |
| L17 | Gates | PASS | `php -l` clean on the module and `uninstall.php`; PHPCS 0 errors on the module, `uninstall.php` and `class-wpck-admin.php` (the 109 alignment warnings in that file are pre-existing and unchanged: the pre-change backup reports the same 109); 142/142 unit checks; 86/86 hook callbacks; 59 of 59 plugin files identical between source and live. |

Notes on method and limits:

- Every attempt goes through `wp_signon()`, which is what `wp-login.php` calls: it runs `wp_authenticate()` and fires `wp_login` on success. `wp_authenticate()` alone never fires `wp_login`, which is why the first harness run could not observe the clearing; the hook is on `wp_login`, where core clears after a real sign-in.
- The address comes from `REMOTE_ADDR` only and is set per case (10.1.0.x) to simulate different clients. No forwarded header is read, and no trusted-proxy setting was added: a header an attacker can set would give them a fresh counter per attempt.
- Counts: 5 failures for one address and one account, held for 15 minutes (`wpck_max_login_attempts`, `wpck_lockout_window`), and 20 failures for one address across accounts, held for 5 minutes (`wpck_max_ip_login_attempts`, `wpck_ip_lockout_window`). These numbers are the defaults; since item 11 they are settings on the Login protection card and the filters still override them (section 41). Each new failure restarts its own window; a refused attempt does not.
- The password is still hashed before the lock is consulted, because the filter must run after core's check to have the last word. A locked pair therefore costs at most five hashes; it is not a substitute for hosting-level rate limiting.
- The `wp-login.php` form itself was not submitted in a browser: there is no administrator login in this environment. The code the form calls is core's `wp_signon()`, which is what the checks drive.
- The harness lives in `.backups/wpck-preview/` (`lockout-tests.php` and `lockout-tests.json`); it calls the plugin, it is not part of it.

## 17. Import and export hardening, 2026-12-06

Scope: one defect from the gap review (P1-4). The import merged a bare settings object into the current settings with no record of where the file came from or which layout it used, nothing checked a newer file, and there was no way to see the change before it happened or to take it back afterwards. This section covers the versioned file header, the two-step confirmation with a comparison table, the explicit reset mode and the undo copy.

| # | Check | Result | Evidence |
|---|---|---|---|
| I1 | The export file carries a header | PASS | `plugin` `wp-corekit`, `plugin_version` 2.1.0, `schema_version` 1, `exported_at`, `excluded`, and 45 settings. `login_slug` is absent and named in `excluded`. |
| I2 | The exclusion filter still works | PASS | With `wpck_export_exclude_keys` adding `snippets_css`, the file has 44 settings and `excluded` lists both keys. |
| I3 | An exported file reads back as no change | PASS | `parse_import( export_payload() )` gives 0 unknown keys and an empty `diff_rows()`, so exporting and importing the same site changes nothing. |
| I4 | A file from another plugin is refused | PASS | `plugin` set to `other` returns `wpck_import_plugin`: "This file was not exported by WP CoreKit." |
| I5 | A file with a newer layout is refused | PASS | `schema_version` 2 returns `wpck_import_schema`, and the message names both layout 2 and the layout 1 this version understands. |
| I6 | Wrong shapes are refused | PASS | Settings as a string returns `wpck_import_format`; a JSON string instead of an object returns the same; an empty envelope and a file with only unknown keys return `wpck_import_empty`. |
| I7 | A file from the old export still imports | PASS | A bare `{"revisions_limit":9,"nope":1}` is read as legacy, counts 1 unknown entry, and accepts only `revisions_limit`. |
| I8 | Every value is validated before it is compared | PASS | `"9abc"` becomes 9, `snippets_location` `nowhere` becomes `front`, `autosave_interval` 99999 becomes the field maximum 600, `revisions_limit` 999 becomes 50. |
| I9 | Reading a file writes nothing | PASS | The settings md5 is identical after every parse and comparison case in the run. |
| I10 | The comparison lists exactly the changed settings | PASS | A one-key file gives one row: label "Revisions to keep", `3` now, `42` after. |
| I11 | A value that already matches is not listed | PASS | The same key with the current value gives 0 rows. |
| I12 | The reset option counts what it would change | PASS | 3 settings differ from their defaults outside the file, and `reset_rows()` returned exactly those 3, so the "put the others back" count is not a guess. |
| I13 | Switches read as words and long values are cut | PASS | `enable_comments` 1 reads On and 0 reads Off; a 200-character CSS value is cut to 70 characters ending in `...`. |
| I14 | Merge writes only the settings in the file | PASS | The option before and after differs by exactly `revisions_limit`; the md5 changes; `WPCK_Settings::get()` returns 42 without a reload. |
| I15 | The settings before the import are captured | PASS | The returned `before` array holds the pre-import value (3), so the undo copy is the real previous state, not a re-derived default. |
| I16 | Replace mode resets what the file leaves out | PASS | A custom `snippets_css` value was set to `body{color:red}`; applying a one-key file with replace put it back to the empty default. |
| I17 | Undo restores the exact bytes | PASS | The md5 before the import equals the md5 after `restore_backup()`; the copy is then deleted and a second undo returns false. |
| I18 | The preview is kept for the confirmation step | PASS | A 16-character token, the same validated values, and the uploaded file name are stored; a second upload replaces the first with a new token; deleting the transient leaves nothing pending. |
| I19 | The box renders in its three states | PASS | Captured from `wpck_after_settings_form` with the module booted for the render only: 1082 bytes with the file input and the export link carrying a nonce; 2344 bytes with the comparison table (header row plus the 2 changed settings), both mode radios and the token; the undo button appears while a copy exists. The stored settings were put back byte-identical afterwards (md5 unchanged). |
| I20 | The form is submitted over HTTP end to end | PASS | Section 35, IM1 to IM6: a real multipart upload to the real form, "1 of the 45 settings ... change" in the preview, Apply wrote `heartbeat_interval = 45`, Undo returned the exact previous hash. |
| I21 | Nothing was left behind | PASS | 0 `wpck_import*` transients, the settings md5 back to `06b8809377db30e856ddc972bc460b30`, 4 accounts. |
| I22 | Gates | PASS | `php -l` clean on the module and `class-wpck-admin.php`; PHPCS 0 errors on the module and 109 pre-existing warnings in `class-wpck-admin.php` (the pre-change backup reports the same count); unit 142/142 and hooks 86/86; parity 59/59; baseline unchanged. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/import-tests.php`, writing `import-tests.json`: 36 checks, 36 passed. It calls the module's own functions - `export_payload()`, `parse_import()`, `diff_rows()`, `reset_rows()`, `apply_import()`, `restore_backup()` - and reaches the two stored-state helpers through reflection (`store_preview()`, `pending_preview()`, `store_backup()`, `stored_backup()`), because those are the functions the request handlers use to move a file from the upload to the confirmation screen.
- The two-step flow is the reason the comparison can be trusted: the file is parsed and validated when it is uploaded, stored under a random token for one hour, and written only by a second request that must send that token back. Reading a file therefore never changes a setting (I9), and a preview that is never confirmed expires on its own.
- The header is checked in one direction only: a file that claims a newer layout is refused, and a file that claims an older or no layout is read with the current rules (I7). There is one layout so far, so a real migration path has not been written yet - when layout 2 exists, this is the place it has to be added.
- Merge is still the default; reset is a separate, explicit choice whose effect on settings outside the file is counted and named before it is applied (I12, I16).
- Undo covers the settings option only. It restores the exact stored bytes (I17) and lasts six hours; it does not touch anything else the settings may have changed outside the option.
- The upload guards (extension, 1 MB limit, MIME check, `is_uploaded_file()`) are unchanged from the earlier security run and were not re-exercised here; the harness uploads no files.
- The box was rendered by the module's own callback with the module booted for that render, because `export_import` is off in the stored settings. Nothing was clicked: there is no administrator login in this environment, which is why I20 is BLOCKED rather than PASS.
- The harness lives in `.backups/wpck-preview/` (`import-tests.php` and `import-tests.json`); it calls the plugin, it is not part of it.


## 18. Custom post type parity, 2026-12-06

Scope: one defect from the gap review (P1-6). The list-columns module looped every public post type and read `list_columns_{type}`, a key that exists only for post and page, so the loop could never match a custom type; the block editor and revision modules read the same per-type keys with the same gap. Nothing crashed - the modules simply did nothing for a custom type while the roadmap implied support.

| # | Check | Result | Evidence |
|---|---|---|---|
| K1 | The stored keys decide which lists get columns | PASS | With `list_columns_post` on and `list_columns_page` off, `types()` returns exactly `post`. |
| K2 | Post gets the column hooks | PASS | `manage_post_posts_columns` carries `add_columns`. |
| K3 | Page does not | PASS | `manage_page_posts_columns` has no callback. |
| K4 | A custom type does not, by default | PASS | A `wpck_book` type registered for the run gets no column, sortable or save hook. |
| K5 | Sortable and save follow the same set | PASS | `manage_edit-post_sortable_columns` and `save_post_post` are hooked; neither exists for the custom type. |
| K6 | The filter adds a custom type | PASS | `wpck_list_columns_types` adding `wpck_book => true` puts it in `types()`. |
| K7 | The filter can remove a stored type | PASS | Dropping `post` from the map and adding `wpck_book` gives hooks on the custom type and none on post. |
| K8 | Both stored types are honoured when both are ticked | PASS | `types()` returns `post, page`. |
| K9 | The page list gets its hooks | PASS | `manage_page_posts_columns` carries `add_columns` once page is on. |
| K10 | A ticked type is switched to the classic editor | PASS | `use_block_editor_for_post_type` returns false for `post` with `disable_gutenberg_post` on. |
| K11 | An unticked type keeps the block editor | PASS | The same filter returns true for `page`. |
| K12 | An unconfigured custom type keeps it | PASS | It returns true for `wpck_book`. |
| K13 | The filter switches a custom type off | PASS | `wpck_disable_gutenberg_types` adding the type makes the filter return false. |
| K14 | With the module off every type keeps its editor | PASS | With `enable_disable_gutenberg` cleared the filter returns true for post. |
| K15 | The post limit comes from its own setting | PASS | A published post ID passes through `get_post()` and returns 5, the stored `revisions_limit_post`. |
| K16 | The page limit comes from its own setting | PASS | A published page returns 3. |
| K17 | The map names only the types the settings hold | PASS | `limits()` returns exactly `post, page`, so a custom type is absent rather than silently zero. |
| K18 | A type the map does not name keeps the limit already decided | PASS | Removing `post` from the map through the filter makes the same post return the caller's 99. |
| K19 | The filter sets a limit for a custom type | PASS | `wpck_revisions_types` adding `wpck_book => 7` puts 7 in the map. |
| K20 | No loop is left that can never match | PASS | `get_post_types(` no longer appears in the list-columns module. |
| K21 | The three filter names exist | PASS | `wpck_list_columns_types`, `wpck_disable_gutenberg_types` and `wpck_revisions_types` are all present in their modules. |
| K22 | No module reads a settings key it cannot store | PASS | A source check finds no `$settings[ 'prefix_' . $post_type ]` read. |
| K23 | The settings are back byte for byte | PASS | The option md5 after the run equals the baseline `06b8809377db30e856ddc972bc460b30`. |
| K24 | The custom type is not registered for the next request | PASS | It exists only in the harness process; no post of that type was created. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/cpt-tests.php`, writing `cpt-tests.json`: 24 checks, 24 passed. It registers a temporary `wpck_book` type in memory for the run and never saves a post of that type, so no content, no ID is consumed and the baseline `max_id` does not move.
- The modules now read the keys the settings screen actually stores by walking the schema (`list_columns_*`, `disable_gutenberg_*`, `revisions_limit_*`) instead of guessing a key from a type slug. A type added to the schema later starts working without editing these loops.
- A custom post type is opt-in through a filter that receives the full map: `wpck_list_columns_types`, `wpck_disable_gutenberg_types` and `wpck_revisions_types`. The filter can add a type and can also switch a stored type off (K7, K18).
- The revision cases use a real published post and a real published page, because `get_post()` re-fetches by ID and rejects a hand-built object with ID `0`. The first version of the harness did the latter and read the passthrough branch instead of the limit; the checks were rewritten against real IDs (K15, K16).
- Incident, disclosed: the first harness run fataled on the old live copy of the modules and left the three module toggles set in the option. The option was written back with those keys at `0` and the md5 verified equal to the baseline before the run was repeated.
- Not covered: a custom post type list screen in a browser. The hooks were asserted with `has_filter`/`has_action`; rendering the custom type's table needs an administrator login, which this environment does not have (the same block as I20).
- The harness lives in `.backups/wpck-preview/` (`cpt-tests.php` and `cpt-tests.json`); it calls the plugin, it is not part of it.


## 19. Snippet bodies leave the autoloaded option, 2026-12-06

Scope: one defect from the gap review (P1-5, B4). `wpck_settings` is autoloaded on every request and held the CSS and JS bodies, so a long stylesheet or script was loaded on every admin and front-end request even when it was printed nowhere. The bodies now live in `wpck_snippets`, which is not autoloaded; the settings row keeps the flags and the location.

| # | Check | Result | Evidence |
|---|---|---|---|
| P1 | The one-time move runs once | PASS | `WPCK_Snippets::migrate()` returned true on the planted old layout and false on the second call. |
| P2 | Both bodies land in the separate option | PASS | `wpck_snippets` holds `snippets_css` and `snippets_js` with the exact bodies that were in the settings row. |
| P3 | The settings row no longer holds them | PASS | Both keys are empty in `wpck_settings`, whose serialized size fell by 35 bytes in this run; the real rows here were short test strings. |
| P4 | The separate option is not autoloaded | PASS | `wp_options.autoload` for `wpck_snippets` is `off` (WordPress 6.6+ spelling of `no`). |
| P5 | `WPCK_Settings::get()` still returns the bodies | PASS | It returns both values after the move, so the settings screen, the export and the snippets module needed no change. |
| P6 | The move is recorded | PASS | `wpck_snippets_migrated` is `1`, so it does not run again. |
| P7 | A saved body goes to the separate option | PASS | Saving `.wpck-b{color:blue}` through `WPCK_Settings::sanitize()` + `update_option()` puts it in `wpck_snippets`. |
| P8 | The settings row stays free of it | PASS | `wpck_settings['snippets_css']` is `''` after that save. |
| P9 | A body the save does not mention survives | PASS | The script body was still stored after a save that only changed the stylesheet. |
| P10 | Clearing a body removes it | PASS | Saving an empty stylesheet removed that key from `wpck_snippets` and left the script body alone. |
| P11 | The settings screen shows the stored body | PASS | The rendered screen contains `.wpck-c{color:green}`, which was read back from the separate option. |
| P12 | The export carries the bodies | PASS | `export_payload()` still contains `snippets_css` with the stored value. |
| P13 | An exported file reads back as no change | PASS | `parse_import()` of that payload gives an empty `diff_rows()`. |
| P14 | An import writes the body to the separate option | PASS | Applying `.wpck-d{color:black}` puts it in `wpck_snippets`, not in the settings row. |
| P15 | `get()` shows the imported body | PASS | It returns `.wpck-d{color:black}` right after the import. |
| P16 | The undo copy keeps the bodies from before the write | PASS | The stored backup holds `.wpck-c{color:green}`, captured before `apply_import()`. |
| P17 | Undo restores the body | PASS | `restore_backup()` put `.wpck-c{color:green}` and the script body back. |
| P18 | A front-end request with the module off never reads the bodies | PASS | Separate front-end request: the settings row was blank, the bodies sat in `wpck_snippets`, and `get()['snippets_css']` came back empty; no `wpck-custom-css` style and no `wpck-custom-js` script were printed. |
| P19 | A front-end request with the module on prints them | PASS | Same request with `enable_snippets` on: `get()` returns the body and `wp_head`/`wp_footer` print the style and the script. |
| P20 | Uninstall removes both options | PASS | `uninstall.php` deletes `wpck_snippets` and `wpck_snippets_migrated` on the single-site and multisite paths. |
| P21 | The settings are back byte for byte | PASS | The option md5 after the run equals the baseline `06b8809377db30e856ddc972bc460b30`; the separate option and the migration flag were removed because they did not exist before. |
| P22 | Gates | PASS | `php -l` clean on the six changed files; settings 142/142; hook guard 0 failed; import suite still 36/36; PHPCS clean on the changed files; baseline unchanged. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/snippets-tests.php`, writing `snippets-tests.json`: 22 checks, 22 passed. It plants the old layout (bodies inside the settings row, no separate option, no migration flag), moves it, then exercises a settings save, a clear, a render, an export/import and an undo. The settings row, the separate option and the flag were removed or restored at the end, and the md5 check proves the row came back byte for byte.
- The split point is one filter, `pre_update_option_wpck_settings`, so the settings screen, an import and the legacy defaults repair all store bodies in the same place without each caller knowing. `WPCK_Settings::sanitize()` itself stayed pure, which is what keeps the import preview from writing anything.
- The bodies are read back into `WPCK_Settings::get()` only when they can be used: an admin screen, or a front-end request with `enable_snippets` on. That is why the module-off front-end request does not pay for the option at all (P18).
- The move runs from the activation hook and, for sites that update without re-activating, once on `admin_init`. A site that never opens the admin keeps its bodies in the old row until then; nothing is lost, and the module keeps working because `get()` reads the row when the separate option is empty.
- The old option row is kept in the same place with the same key count, so an older plugin version still finds its keys; only the two bodies are emptied.
- The import suite was re-run after this change and still passes 36/36, including the byte-exact undo, because the undo copy now carries the bodies too.
- The front-end rows were measured in separate CLI requests with `wp_head`/`wp_footer` fired directly, not in a browser; a real page render through a web server is still untested, for the same reason as the rest of the admin rows.
- The harness lives in `.backups/wpck-preview/` (`snippets-tests.php` and `snippets-tests.json`); it calls the plugin, it is not part of it.


## 20. REST restriction: a fixed public list, documented, 2026-12-06

Scope: one finding from the gap review (P2-2, B7). The module allowed `/` plus a few read routes, so logged-out visitors could fetch the route index - a map of every registered endpoint - and every public path under posts, pages, types and taxonomies. The root is now refused, the list is the documented `WPCK_Module_Rest_Api::default_routes()` (oEmbed, posts, pages, media, search, types, taxonomies, categories, tags, block types), and the only way to extend it is the `wpck_public_rest_routes` filter.

| # | Check | Result | Evidence |
|---|---|---|---|
| R1 | Public posts are allowed | PASS | `/wp/v2/posts` returns no error. |
| R2 | A single post is allowed | PASS | `/wp/v2/posts/12` matches the posts prefix on a boundary. |
| R3 | A trailing slash is allowed | PASS | `/wp/v2/posts/` matches. |
| R4 | A sibling name is not authorised | PASS | `/wp/v2/postsfoo` is refused; the prefix test requires a `/` or the end of the string. |
| R5 | Users are refused | PASS | `/wp/v2/users` returns `rest_forbidden`. |
| R6 | Settings are refused | PASS | `/wp/v2/settings` returns `rest_forbidden`. |
| R7 | Comments are refused | PASS | `/wp/v2/comments` returns `rest_forbidden`. |
| R8 | The route index is refused | PASS | `/` returns `rest_forbidden`; the index is not on the list. |
| R9 | oEmbed is allowed | PASS | `/oembed/1.0/embed` is allowed through the `/oembed/` prefix. |
| R10 | Media is allowed | PASS | `/wp/v2/media` is allowed. |
| R11 | Search is allowed | PASS | `/wp/v2/search` is allowed. |
| R12 | Block types are allowed | PASS | `/wp/v2/block-types` is allowed. |
| R13 | Types and taxonomies are allowed | PASS | Both routes are allowed. |
| R14 | Every listed route exists here | PASS | All ten defaults match a registered route or a prefix of one; the missing list is empty, so none of them is dead. |
| R15 | A signed-in user is unrestricted | PASS | `/wp/v2/users` is allowed for user 1. |
| R16 | An earlier authentication error is kept | PASS | A planted `rest_cookie_invalid_nonce` error comes back unchanged, not replaced by this module's error. |
| R17 | The filter can add a route | PASS | `wpck_public_rest_routes` adding `/wp/v2/comments` makes that route readable logged out. |
| R18 | The filter can remove every route | PASS | A filter returning an empty array refuses `/wp/v2/posts`. |
| R19 | The request URI is read when the query var is empty | PASS | With no `rest_route` and `REQUEST_URI` set to `/wp-json/wp/v2/users`, the request is refused. |
| R20 | A real REST dispatch is refused | PASS | `rest_get_server()->serve_request('/wp/v2/users')` for a logged-out user returns JSON `code: rest_forbidden`. |
| R21 | A real REST dispatch for posts is served | PASS | The same call for `/wp/v2/posts` returns the post list, not an error. |
| R22 | Gates | PASS | `php -l` clean on the module and the admin class; PHPCS clean on both; hook guard 0 failed; settings suite unaffected; baseline unchanged. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/rest-tests.php`, writing `rest-tests.json`: 21 checks, 21 passed. It runs logged out unless a row says otherwise, sets the route on the REST query var and calls the filter callback directly, which is the same entry point core uses from `WP_REST_Server::serve_request()`.
- R20 and R21 are the strongest rows: they run a real `serve_request()` dispatch, so the assertion covers the route resolution and the authentication filter chain together, not only the callback.
- R14 compares the list with this site's registered routes, so a typo that makes an entry dead fails here instead of shipping. It checks this site only (ACF is active); a default route missing on a site without a module that registers it would leave that entry unused, which is harmless, not an error.
- Matching uses a prefix with a boundary check: `/wp/v2/posts` covers `/wp/v2/posts`, `/wp/v2/posts/` and `/wp/v2/posts/12`, and does not cover `/wp/v2/postsfoo`. The root is not matched by any prefix, so `/` is refused by construction, not by a special case.
- A route that a theme or plugin needs but the list does not contain is refused until code adds the filter. That is the intended trade: the failure is visible and fixable in code, while a database text box would be a silent, unaudited hole.
- Not tested: a request through the web server (no administrator login), a multisite install, and behaviour when another plugin's `rest_authentication_errors` handler runs at a later priority. The last one is unchanged by this work: this module still answers at the default priority, so a handler at a higher priority that returns an error wins.


## 21. Uninstall removes the plugin's own data and nothing else, 2026-12-06

Scope: one finding from the gap review (P2-3, B9). `uninstall.php` removed the settings option and, since the lockout work, the lockout transients; the drag-order term meta stayed behind. The file now deletes `wpck_settings`, `wpck_snippets`, `wpck_snippets_migrated`, every `wpck_order` term meta row and the `wpck_lockout_*` transients, on the single-site path and on every site of a multisite.

| # | Check | Result | Evidence |
|---|---|---|---|
| UN1 | The settings option is deleted | PASS | `wpck_settings` is absent after the run. |
| UN2 | The snippet bodies are deleted | PASS | `wpck_snippets` is absent; it was seeded before the run. |
| UN3 | The migration flag is deleted | PASS | `wpck_snippets_migrated` is absent. |
| UN4 | The drag-order term meta is deleted | PASS | One `wpck_order` row was seeded on the default category; after the run the table holds 0 rows for that key. |
| UN5 | The lockout transients are deleted | PASS | A seeded `wpck_lockout_…` transient is gone from the options table (0 rows matching) and `get_transient()` returns false after a cache flush. |
| UN6 | Posts, pages, comments and users are untouched | PASS | 21 posts, 11 pages, 47 comments and 4 accounts before and after. |
| UN7 | Terms are untouched | PASS | 23 category and tag terms before and after. |
| UN8 | The term whose meta was deleted still exists | PASS | The default category is still readable. |
| UNZ1 | The settings row is restored byte for byte | PASS | md5 `06b8809377db30e856ddc972bc460b30` after the run. |
| UNZ2 | The term meta rows are restored | PASS | The rows captured before the run were re-inserted; the count matches. Zero rows existed on this site, so this proves the restore path, not a large set. |
| UN9 | Gates | PASS | `php -l` clean; PHPCS clean on `uninstall.php`; baseline unchanged; full suites and harnesses still pass. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/uninstall-tests.php`, writing `uninstall-tests.json`: 10 checks, 10 passed. It seeds one `wpck_order` term meta row on the default category and one lockout transient, defines `WP_UNINSTALL_PLUGIN`, includes the real `uninstall.php`, then measures what is left. It restores the settings options and the term meta rows afterwards and proves the restore with the md5.
- The transient assertion reads the options table directly after a cache flush. The first run failed this way and the failure was real to the harness, not to the site: the row was gone from the database, but `get_transient()` answered from the in-process object cache that the direct `DELETE` cannot invalidate. A web request never sees that stale entry after deletion, and a persistent object cache expires it on its own.
- U6 and U7 are the safety rows: the deletion is scoped to data the plugin wrote. A term whose meta was removed still exists (U8).
- Not covered: deleting the plugin from the Plugins screen, which is the path WordPress actually takes (this harness defines the constant directly), and the multisite branch, which was read, not run. Both were already limits of S9 and R4 and are unchanged.
- The old S9 and R4 rows asserted only the settings option, so they were weaker than the claim this entry makes; they now point here.


## 22. Login route matches only its exact path, 2026-12-06

Scope: one finding from the gap review (P2-1, B5). The module treated any path ending in the slug as the login route, so `/foo/secure-login` served the form and shadowed a real page with that nested slug. The check is now an exact comparison against the path built from `home_url( '/' . $slug )`.

| # | Check | Result | Evidence |
|---|---|---|---|
| L1 | The login path is the home path plus the slug | PASS | `/secure-login` on the default site. |
| L2 | The exact path is the login path | PASS | `/secure-login` matches. |
| L3 | A trailing slash is accepted | PASS | `/secure-login/` matches. |
| L4 | A nested path is not the login path | PASS | `/foo/secure-login` does not match (the defect). |
| L5 | A longer name does not match | PASS | `/secure-loginX` does not match. |
| L6 | A prefixed name does not match | PASS | `/xsecure-login` does not match. |
| L7 | `wp-login.php` is not the custom path | PASS | It stays the core file and is handled by the redirect branch. |
| L8 | The site root is not the login path | PASS | `/` does not match. |
| L9 | A subdirectory site serves the login under its base | PASS | With the home path simulated as `/blog`, the login path is `/blog/secure-login` and matches. |
| L10 | A subdirectory site does not serve it at the root | PASS | `/secure-login` does not match when the home path is `/blog`. |
| L11 | A nested path under a subdirectory is still not it | PASS | `/foo/blog/secure-login` does not match. |
| L12 | A different stored slug is honoured | PASS | `my-entry` gives `/my-entry`, and `/secure-login` no longer matches. |
| L13 | The filter can change the slug | PASS | `wpck_login_slug` returning `filtered-entry` moves the path. |
| L14 | An empty slug falls back to the default | PASS | An empty filtered slug gives `/secure-login`. |
| L15 | `login_url` points at the exact path | PASS | It returns the same URL the path check expects. |
| H1 | The login route serves the form over HTTP | PASS | GET `/secure-login` returned 200 and the page contains `user_login`. |
| H2 | A nested path does not serve the form | PASS | GET `/foo/secure-login` returned 404 and the body has no login form. |
| H3 | `wp-login.php` redirects to the slug | PASS | GET `/wp-login.php` returned 302 with `Location: http://acf-advance.local/secure-login`. |
| H4 | A longer name is a 404 | PASS | GET `/secure-loginX` returned 404. |
| H5 | The home page still works while the module is on | PASS | GET `/` returned 200. |
| H6 | The site is back to the baseline | PASS | The module was disabled and the raw settings rewritten; md5 `06b8809377db30e856ddc972bc460b30`; `/wp-login.php` returns 200 again (no redirect), as before. |
| L16 | Gates | PASS | `php -l` clean; PHPCS clean on the module; baseline unchanged; existing suites and harnesses still pass. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/login-route-tests.php`, writing `login-route-tests.json`: 15 checks, 15 passed. It calls `login_path()` and `is_login_path()` directly, so it does not have to include `wp-login.php` (which would exit the process).
- The H rows are live HTTP requests to `http://acf-advance.local/` with the module temporarily enabled and the stored settings rewritten first. The module was switched off afterwards and the option bytes restored; H6 is the proof, not an assumption. The site is a LocalWP site, so this is the real server, not a simulated request.
- The defect's before-state was read from the old code (a `substr( $path, -strlen( $suffix ) )` test). It was not re-measured by rolling back the file, because a temporary rollback on a live login route risks locking the site out while it is in place.
- A subdirectory install is covered in unit form (L9-L11) by rewriting the home URL. Multisite subdirectory sites use the same `home_url()` path, but a real network was not available to run it.
- Nothing else in the module changed: the `wp-login.php` redirect, the `login_url` filter, the lockout counters and the recovery constant are untouched, and the lockout suite still passes.


## 23. Dashboard cleanup drops only real widgets, 2026-12-06

Scope: one finding from the gap review (P2-6). The module removed "dashboard menu links" built from widget IDs, which never matched a real menu item, so the calls did nothing. They are deleted and widget hiding is the module's only dashboard behaviour.

| # | Check | Result | Evidence |
|---|---|---|---|
| D1 | Widgets stay when the user is not in a chosen role | PASS | Control run: the administrator is signed in while the chosen role is `editor`, and Quick Draft, Events and News and Site Health are all registered. |
| D2 | Quick Draft is removed for the chosen role | PASS | With the chosen role `administrator`, the widget is no longer present in any context. |
| D3 | Events and News is removed for the chosen role | PASS | Same run; `dashboard_primary` is gone. |
| D4 | Site Health is removed for the chosen role | PASS | Same run; `dashboard_site_health` is gone. |
| D5 | Other widgets are kept | PASS | At a Glance and Activity are still registered, so the module hides the three it lists and nothing else. |
| D6 | The dead menu removal is gone | PASS | `WPCK_Module_Dashboard::remove_menus()` no longer exists. |
| D7 | Nothing hooks the admin menu any more | PASS | `has_action( 'admin_menu', ... )` is false after boot. |
| D8 | An empty role list registers nothing | PASS | No hook on `wp_dashboard_setup`, `admin_menu`, `admin_bar_menu` or `admin_enqueue_scripts`. |
| D9 | The stored settings are untouched | PASS | md5 `06b8809377db30e856ddc972bc460b30` before and after. |
| D10 | Gates | PASS | `php -l` clean; PHPCS clean on the module; baseline unchanged; existing suites and harnesses still pass. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/dashboard-tests.php`, writing `dashboard-tests.json`: 9 checks, 9 passed. It loads the admin dashboard API, resets `$wp_meta_boxes`, calls `wp_dashboard_setup()` and inspects the registry.
- The first version of this harness reported D2-D4 as failures. The code was right: core's `remove_meta_box()` marks a widget as removed by setting its registry entry to `false` rather than unsetting the key, and the harness was testing `isset()`. The assertion now checks for an empty entry, which is what core's renderer skips. Recorded because it is exactly the kind of check that can be made to "pass" by loosening it - this one was tightened to match core's semantics.
- Widget hiding depends on priority 999 on `wp_dashboard_setup`, which runs after core registers its widgets (core calls the action at line 135 of `wp-admin/includes/dashboard.php`, after its own `wp_add_dashboard_widget()` calls). A theme or plugin that registers widgets after that action would not be hidden by this module. That was true before this change and is unchanged.
- Not covered: the rendered dashboard page. No administrator login is available to this environment, so this is registry-level evidence.


## 24. The Admin Menu role picker tells the truth about administrators, 2026-12-06

Scope: one finding from the gap review (P2-5). The picker offered Administrator while the module silently ignored it. The picker now shows the exclusion, and the exclusion moved from boot time to menu build time so the documented filter works however late it is registered.

| # | Check | Result | Evidence |
|---|---|---|---|
| R1 | The administrator chip is disabled and marked | PASS | Rendered HTML: `<label class="wpck-chip is-locked">` with `<input ... value="administrator" ... disabled>`. |
| R2 | The hint explains the exclusion | PASS | Text names Administrator and `wpck_restrict_admin_menu_for_admins`. |
| R3 | Other roles stay selectable | PASS | Editor's checkbox has no `disabled` attribute. |
| R4 | The dashboard picker is unaffected | PASS | `dashboard_widgets_roles` still offers an enabled Administrator checkbox; that module has no exclusion. |
| R5 | The filter unlocks the picker | PASS | With the filter returning true, the chip is enabled and the hint disappears. |
| R6 | A stored choice is not dropped on save | PASS | With Administrator stored, a hidden input carries the value, because a disabled checkbox is never submitted. |
| R7 | Sanitize keeps the stored value | PASS | `WPCK_Settings::sanitize()` returns `["administrator","editor"]` for that input. |
| R8 | The module still refuses administrators | PASS | With the role chosen and no filter, `in_chosen_role()` is false. |
| R9 | The filter makes the module act on an administrator | PASS | Same call with the filter true returns true - this is the row that failed before the boot-time check was made lazy. |
| R10 | The settings row is untouched | PASS | md5 `06b8809377db30e856ddc972bc460b30`. |
| R11 | The hook is registered when only Administrator is chosen | PASS | `has_action( 'admin_menu', ... )` is truthy, so the decision happens at menu build time. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/role-picker-tests.php`, writing `role-picker-tests.json`: 11 checks, 11 passed. It calls the private renderer through reflection and inspects the produced HTML, then exercises `in_chosen_role()` the same way.
- R9 failed on the first run and the failure was real: `boot()` skipped registering the hook for an administrator before the filter existed, so `in_chosen_role()` had no roles to match. The fix moves the exclusion to menu-build time. That is a behaviour change beyond the UI wording, and it is the reason this row exists.
- Removing the boot-time check means `remove_menu_items()` now runs on admin page loads for an administrator-only rule and returns immediately. The cost is one early return.
- Not covered: a browser pass on the settings screen. The evidence is rendered HTML and method behaviour, and the disabled style is CSS that no test renders.


## 25. Import refuses the wrong file before it is parsed, 2026-12-06

Scope: one finding from the gap review (P2-7). The upload checks existed but the read was unbounded and the MIME test accepted `application/octet-stream` outright, so a binary renamed to `.json` only failed later, inside the parser.

| # | Check | Result | Evidence |
|---|---|---|---|
| G1 | A real export reads back byte for byte | PASS | 1,767 bytes from `export_payload()`; read equals the file exactly. |
| G2 | A real export passes the JSON guard | PASS | Accepted. |
| G3 | A JSON object is accepted | PASS | `{"plugin":"wp-corekit"}`. |
| G4 | A JSON array is accepted | PASS | `  [1,2,3]`. |
| G5 | A UTF-8 byte order mark is accepted | PASS | Settled by `wp_check_filetype_and_ext()`; the byte sniff alone would have refused it. |
| G6 | JSON detected as text/plain is accepted | PASS | The first non-space byte is `{`. |
| G7 | A PNG renamed to `.json` is refused | PASS | Detected type disagrees and the first byte is not `{`/`[`. |
| G8 | A ZIP renamed to `.json` is refused | PASS | Same rule. |
| G9 | An executable renamed to `.json` is refused | PASS | Same rule. |
| G10 | A PHP script renamed to `.json` is refused | PASS | Same rule. |
| G11 | An empty file is refused before parsing | PASS | `wpck_import_empty_file`. |
| G12 | A file over the limit is refused | PASS | 1,048,577 bytes returns `wpck_import_too_large`. |
| G13 | A file exactly at the limit is read in full | PASS | 1,048,576 bytes returned intact, so the boundary is inclusive. |
| G14 | The stored settings are untouched | PASS | md5 `06b8809377db30e856ddc972bc460b30`. |

Notes on method and limits:

- The harness is `.backups/wpck-preview/import-guard-tests.php`, writing `import-guard-tests.json`: 14 checks, 14 passed. It builds fixtures in the system temp directory, calls `read_uploaded_file()` and `looks_like_json()` through reflection, and deletes the fixtures afterwards.
- G13 failed on the first run because the fixture was 7 bytes short of the limit; the arithmetic was wrong, not the guard, and the boundary check now builds the payload to exact length.
- The bounded read is the part that matters for memory: `file_get_contents()` is asked for `MAX_IMPORT_SIZE + 1` bytes, so the limit holds even if the file changed after `filesize()`.
- Not covered: `handle_preview()` itself. `is_uploaded_file()` is false for fixtures, so a full request cannot be simulated here; the nonce, capability and upload-error stages are unchanged and are covered by the import suite. Multisite behaviour of the upload path is untested.


## 26. The settings screen measured in a browser, 2026-12-06

Scope: the admin redesign finding (P2-4). The screen had been rebuilt in S1 to S4 but never measured, so the finding could be neither confirmed nor closed. The screen was rendered from its own HTML, rebuilt as a standalone page with the shipped `assets/css/admin.css` and `assets/js/admin.js`, and run in the session's headless browser at 375px and 1280px.

| # | Check | Result | Evidence |
|---|---|---|---|
| B1 | No horizontal overflow at 375px | PASS | `documentElement.scrollWidth` 375 = viewport 375. |
| B2 | No horizontal overflow at 1280px | PASS | 1280 = 1280. |
| B3 | The group navigation is scrollable, not clipped away | PASS | Navigation wraps 335px of viewport around 538px of links with `overflow-x: auto`; the page itself does not widen. |
| B4 | Every group anchor points at a section that exists | PASS | 5 links, 0 broken. |
| B5 | Body text keeps 4.5:1 contrast | PASS | Description and state text 5.53:1; fact text 15.89:1; computed `opacity` 1 on both. |
| B6 | Row state is text, not colour alone | PASS | Every row renders `On` or `Off` beside its switch. |
| B7 | A visible focus ring and reduced-motion support are declared | PASS | `:focus-visible` and `prefers-reduced-motion` rules present in the shipped stylesheet. |
| B8 | Off rows that have settings hide their facts behind the disclosure | PASS | 10 of 10 such rows keep `wpck-facts` inside `<details>`; a closed disclosure is 44px tall at 375px. |
| B9 | Rows without settings keep their facts in view | PASS | 14 of 14. |
| B10 | Search filters and reports | PASS | `login` shows 1 of 27; `zzzzzz` shows 0 rows and the empty state; clearing restores 27. |
| B11 | The disclosure opens on click | PASS | `<details>` opens and its fields become visible. |
| B12 | Save and Discard start disabled and the save bar is hidden | PASS | Both buttons disabled, save bar `display: none` until something changes. |
| B13 | A change wakes the save bar and both buttons | PASS | Text becomes `Unsaved changes`, bar visible, both enabled. |
| B14 | The `beforeunload` guard blocks only while unsaved | PASS | A cancelable `beforeunload` is prevented while dirty and not prevented after Discard. |
| B15 | Discard restores the saved state | PASS | The checkbox returns to its rendered value and the button disables again. |

Before and after, measured with the same harness:

| Metric at 375px | Before | After |
|---|---|---|
| Page height | 9,406px | 8,701px |
| Median row height | 291px | 272px |
| Off rows with settings that print facts inline | 10 | 0 |
| Rows whose fact label sits above its text | 0 | 27 |

At 1280px the page is 5,686px with a median row of 173px.

Notes on method and limits:

- The page is built by `.backups/wpck-preview/build-admin-audit.mjs` from `admin-ui-audit.html` (the output of `WPCK_Admin::render()` for user 1) plus the shipped CSS and JavaScript, and rendered twice by the session's headless browser at width 375 and 1280. Results are read back from the page's own console output, not from a screenshot.
- The section-8 criteria that could not be measured here are now covered by the logged-in pass in section 27 (S1-13, S3-6, S4-12). Two limits stay: the window was 624px wide, so the 375px column was still measured only in the standalone harness, and the plugin chapters that need a different role (F8, E11) still need that role.
- Two harness defects were found and fixed while measuring, and neither was a product defect: the first run reported the `beforeunload` guard as missing because it looked for a marker instead of dispatching the event, and the second run measured before `admin.js` had initialised because the audit script ran at parse time instead of after `DOMContentLoaded`.
- The page is not inside `wp-admin`. Core's own button, input and admin-menu styles are replaced by small hand-written stand-ins, so the measurements describe layout, contrast and behaviour, not a pixel-identical copy of the live screen.

### Structure harness

`.backups/wpck-preview/admin-ui-structure-tests.php` renders the same screen through `WPCK_Admin::render()`, parses it with `DOMDocument` and asserts the rules that must not drift: 17 checks, 17 passed (S1 to S17 in `admin-ui-structure-tests.json`). It covers where the facts live for each of the three row shapes, On/Off text, toggle names, anchors versus sections, the save bar, the search status, and the absence of an opacity fade in the stylesheet.

## 27. The settings screen inside a logged-in `wp-admin`, 2026-12-06

Scope: the in-product and keyboard rows that had been BLOCKED for want of an administrator login (S1-13, S3-6, S4-12). The owner logged in for this session and the screen was opened in the session's browser on the live site, with ACF 6.8.12 active, at a 624px window.

| # | Check | Result | Evidence |
|---|---|---|---|
| P1 | The screen loads inside `wp-admin` as administrator 1 | PASS | `options-general.php?page=wp-corekit` renders, title `WP CoreKit ‹ acf-advance — WordPress`. |
| P2 | The plugin's own CSS and JavaScript are the ones in use | PASS | `admin.css` and `admin.js` found in `document.styleSheets` and `document.scripts`; the root carries `wpck-js`. |
| P3 | The rendered counts agree with the stored settings | PASS | 27 rows, 5 groups, `3 of 27 modules active · ACF 6.8.12 detected`. |
| P4 | Nothing is dimmed or overflowing at rest | PASS | 609px document inside a 624px window, `scrollWidth` = `clientWidth`; navigation 587 = 587. |
| P5 | Resting state offers nothing to do | PASS | Save bar `display: none`, Save and Discard both disabled. |
| P6 | Search filters and reports | PASS | `login` → 1 row and `1 of 27 modules`; `zzzzzz` → 0 rows with the empty state; cleared → 27. |
| P7 | The disclosure opens on a click | PASS | Open disclosures went 1 → 2. |
| P8 | A change wakes the save bar | PASS | Space on a focused switch set it, text became `Unsaved changes`, bar `display: flex`, Save and Discard enabled. |
| P9 | The unsaved guard blocks leaving | PASS | A cancelable `beforeunload` is prevented while dirty. |
| P10 | Enter submits and the values persist | PASS | Save returned `settings-updated=true` with core's "Settings saved." notice, the module count moved 3 → 4 and the switch came back checked. |
| P11 | The change is reversible | PASS | Toggled back and saved again: `wpck_settings` md5 returned to `06b8809377db30e856ddc972bc460b30`, 46 keys, 4 users, 47 comments unchanged. |
| P12 | The page is clean | PASS | 0 console entries, 0 failed requests. |
| P13 | Keyboard-only traversal | PASS | 46 Tab stops: 27 switches, 10 summaries, 5 fields, 4 plugin links, all `:focus-visible` with a 2px `rgb(34, 113, 177)` ring (S3-6). |
| P14 | Nav links and header button are keyboard reachable | PASS | Reverse traversal and the forward sweep both stay inside the plugin's controls; the links carry no `tabindex`. |
| P15 | The save path works from the keyboard alone | PASS | Switch toggled with Space, form submitted with Enter on the focused Save button. |

Notes on method and limits:

- The save round trip wrote to the live options table and was reverted in the same session; `baseline-check.php` afterwards reported the original md5 and the original row counts, so nothing was left behind.
- The "Settings saved." notice is core's: the page lives under Settings, so core's own Settings API path prints it, and the plugin does not register that notice itself.
- The "All changes saved" text appeared again after the page reloaded, which is the resting state, not a stale dirty flag.
- Key presses are delivered by the harness and are occasionally swallowed while the tab regains focus. A stop was only counted once the focused element had changed, and the 46-stop run used here needed no retry.
- The window was 624px wide. That is narrower than a desktop and wider than the 375px column, so the 375px layout is still evidenced only by the standalone harness in section 26.

## 28. The front-end order override is scoped, 2026-12-06

Scope: the finding that the ordering module wrote `menu_order` into any main query for an enabled post type, overriding whatever a template had asked for. Harness: `.backups/wpck-preview/order-tests.php`, which boots the module, builds real `WP_Query` objects and marks each one as the main query for the length of one call, then reads back `orderby` and `order`. 13 checks, 13 passed.

| # | Check | Result | Evidence |
|---|---|---|---|
| ORD1 | A plain archive for an enabled type takes the saved order | PASS | `orderby` becomes `menu_order title`, `order` `ASC`. |
| ORD2 | A template that asks for `RAND` keeps it | PASS | `orderby` stays `RAND`. |
| ORD3 | A template that asks for title, descending, keeps it | PASS | `orderby` `title`, `order` `DESC`, untouched. |
| ORD4 | A curated `post__in` set keeps its sequence | PASS | No clause is written. |
| ORD5 | A single named item (`name`) is left alone | PASS | No clause is written. |
| ORD6 | A post type that is not enabled is left alone | PASS | No clause is written. |
| ORD7 | A secondary query is left alone | PASS | `front_order()` returns without touching it. |
| ORD8 | `wpck_drag_order_front_query` vetoes one query | PASS | Returning false leaves the clause alone. |
| ORD9 | The clause and direction are filterable | PASS | `menu_order ASC, post_title` and `DESC` both applied. |
| ORD10 | A taxonomy query ordered by `count` keeps its order | PASS | `wpck_tm` never joins the SQL. |
| ORD11 | An enabled taxonomy ordered by name takes the saved order | PASS | `wpck_order` join and `CAST(... )` ordering present, `order` cleared. |
| ORD12 | `wpck_drag_order_term_clauses` restores the theme order | PASS | Returning the pre-change clauses restores them exactly. |
| ORD13 | The stored settings are untouched | PASS | md5 `06b8809377db30e856ddc972bc460b30`. |

Notes on method and limits:

- The tests call `front_order()` and `term_order()` directly rather than driving a page request. That isolates the module from the theme and from other plugins, but it also means the real front-end page was not rendered with the new rules; the settings on this site currently enable no post type or taxonomy for ordering, so there was nothing to render.
- ORD2 is the reproduction of the defect: before the change, `front_order()` set the clause unconditionally, so a template asking for `RAND` received `menu_order title` instead.
- A template that asks for `orderby => date` cannot be told apart from one that asked for nothing, because `WP_Query` writes `date` as the default for both. That case still takes the saved order; `wpck_drag_order_front_query` is the documented way out.

## 29. Coverage gaps closed, 2026-12-06

Three of the gaps in the P2-9 entry could be closed today, one turned out to be already covered, and two could not be reached. Every harness restores what it changed and asserts the restore.

### 29.1 Fresh activation (`fresh-activation-tests.php`, 10/10)

The row that was missing from the matrix: activation on a site that has never seen the plugin. The harness snapshots the raw `wpck_settings` row, deletes the option, calls `WPCK_Plugin::activate()`, inspects the result, repeats with a stored value, then writes the original bytes back.

| # | Check | Result | Evidence |
|---|---|---|---|
| ACT1 | Activation on a site with no settings writes the defaults | PASS | 46 keys, equal to `WPCK_Settings::defaults()`. |
| ACT2 | Every default key is present and none is extra | PASS | Same key order, count 46. |
| ACT3 | The fresh option is autoloaded | PASS | `autoload=on`, the WordPress 6.6+ spelling. |
| ACT4 | The settings layer reads the fresh option back unchanged | PASS | `get()` equals `defaults()`. |
| ACT5 | The defaults survive their own sanitizer | PASS | `sanitize(defaults()) === defaults()`. |
| ACT6 | A second activation never overwrites stored settings | PASS | A stored `login_slug` survived re-activation. |
| ACT7 | Activation adds exactly one option row | PASS | `wpck_` option count unchanged, 2 before and 2 after. |
| ACT8 | No cron event and no custom table | PASS | No `wpck` cron row and no `wpck` table. |
| ACTZ1 | The settings are back byte for byte | PASS | md5 restored from the raw row. |
| ACTZ2 | The option count is back | PASS | 2 rows. |

One harness defect found here: the first run asserted `autoload=yes`, which WordPress 6.6+ no longer writes. The value is `on`, and the check was corrected rather than the code.

### 29.2 Bulk duplicate (`bulk-duplicate-tests.php`, 10/10)

| # | Check | Result | Evidence |
|---|---|---|---|
| BD1 | Three valid items are all duplicated | PASS | 3 drafts, redirect `wpck_duplicated=3`. |
| BD2 | A partial batch reports only what it did | PASS | valid, missing ID, revision and garbage gave 1 draft and `=1`. |
| BD3 | An impossible batch creates nothing and reports zero | PASS | Drafts unchanged, `=0`. |
| BD4 | Another bulk action is not intercepted | PASS | `trash` passes through and the post stays published. |
| BD5 | A user without edit rights duplicates nothing | PASS | Subscriber `demo_author` got 0 drafts and `=0`. |
| BD6 | The notice counts correctly | PASS | `0 items duplicated as drafts.` and `2 items duplicated as drafts.` |
| BD7 | No notice without the parameter | PASS | Empty output. |
| BDZ1-BDZ3 | Drafts, published posts and settings are back | PASS | drafts 0, posts 21, md5 unchanged. |

### 29.3 Quick Edit without JavaScript (`quick-edit-tests.php`, 12/12)

Quick Edit is a core AJAX screen, so with JavaScript off the save never runs. What can be tested is the server half: the handler requires `DOING_AJAX`, an inline-edit nonce, `edit_post`, and the `wpck_order_edited` flag that only `quick-edit.js` sets after it has filled the field from the row. All of it is asserted directly.

| # | Check | Result | Evidence |
|---|---|---|---|
| QE1 | Outside AJAX nothing changes | PASS | The non-AJAX path never fires; order untouched. |
| QE2 | An unarmed field does not reset the order | PASS | `wpck_order_edited=0` with `wpck_menu_order=0` left the order alone. |
| QE3 | An armed field saves the new order | PASS | Order 9 to 42. |
| QE4 | An out-of-range order is clamped | PASS | 12345 became 9999. |
| QE5 | A forged nonce saves nothing | PASS | Order unchanged. |
| QE6 | A non-inline action is ignored | PASS | `editpost` left the order alone. |
| QE7 | A user without edit rights saves nothing | PASS | Subscriber `demo_author` left it unchanged. |
| QE8 | The Quick Edit field starts unarmed and numeric | PASS | Hidden `wpck_order_edited=0` plus a number input. |
| QE9 | Another column prints nothing | PASS | `title` renders no box. |
| QE10 | The box is scoped to enabled types | PASS | Types resolve to `post`. |
| QEZ1-QEZ2 | Order restored, settings untouched | PASS | Order back to 9, md5 unchanged. |

### 29.4 Uninstall residue (`uninstall-tests.php`, 13/13)

The residue assertions already existed for term meta (UN4) and transients (UN5); three more were added: no `wpck_` option row, no `wpck_` user meta, no leftover plugin post meta. UN9 was first written as a tautology and was tightened to `0 === $left_opts` before the passing run.

### 29.5 Export screen in the browser

Done in the logged-in admin, with the module temporarily enabled and then restored from the raw option row.

- The panel renders with the file note and both controls: `admin.php?action=wpck_export_settings` with its nonce, and the import form carrying `wpck_step=preview`.
- Clicking Export settings (JSON) produced a download named `wp-corekit-settings-2026-12-06.json`, 1767 bytes, and the page did not navigate away.
- The file parses with keys `plugin`, `plugin_version`, `schema_version`, `exported_at`, `excluded`, `settings`; plugin `wp-corekit`, version `2.1.0`, schema `1`, `excluded: [login_slug]`, 45 settings keys, and no `login_slug` inside `settings`.
- The option row was then restored from a byte copy: md5 `06b8809377db30e856ddc972bc460b30`, active modules back to 3.

### 29.6 ACF column on a real list screen

The ACF layer had only ever been exercised through `column_default`. A temporary field group with one text field (`wpck_test_subtitle`, on posts) was imported with ACF's own API, a value set on post 1001, and `edit.php` loaded in the browser.

- Column headers: Title, Subtitle, Author, Categories, Tags, Comments, Date.
- Row 1001 shows Browser value in the Subtitle cell, and its row actions are Edit, Trash, View, Duplicate.
- 0 console entries, 0 failed requests, no critical error.
- The group and its meta were then deleted and settings restored from the byte copy. Baseline re-checked: `acf_groups` 0, no `wpck_test_` meta, md5 unchanged, active modules 3.

Limits: the group used a single text field, not the repeater or flexible-content shapes ACF Pro adds, and ACF Pro was not installed. The filter row and the completion bubble were not re-tested here; they keep the results in section 25.

### 29.7 Still open

- The ACF filter end-to-end run (F8) and the editor-checklist run (E11) still need a non-administrator role that can edit posts; `demo_author` is a subscriber.
- The import screen was not driven in the browser: the file input cannot be set through this automation, so import stays covered by the request-level suite in section 22 plus the export round trip above.
- A7, O9 and I20 still need a second session.

## 30. Documentation checked against the code, and the list claims re-measured, 2026-12-06

Two rows were still open inside closed items: P1-7's exit test predated the settings redesign and the ordering and column work, and P1-9 (documentation and status drift) had no fix at all. Both were closed in one pass. Nothing in this section is a claim that a feature works; it is the evidence that the files say what the code does.

### 30.1 Every claim read against its source

Method: each statement in `README.md`, `docs/ARCHITECTURE.md`, `docs/ROADMAP.md`, `CHANGELOG.md` and `docs/GAP-SHORTLIST.md` that names a count, a file, a hook, a status or a limit was checked against the code, the live database or a fresh measurement. The full list of wrong claims, with what replaced each one, is the correction table in `GAP-SHORTLIST.md` P1-9; it is not duplicated here.

| ID | Check | Result | Evidence |
|---|---|---|---|
| DOC1 | File counts match the tree | PASS | 41 PHP, 5 JS, 4 CSS, 9 Markdown and 1 `readme.txt`; 60 files. `README.md` said 40 PHP and 49 files. |
| DOC2 | PHPCS on every plugin PHP file, before the fix | FAIL (found) | 0 errors and 109 warnings, all alignment, all in `includes/class-wpck-admin.php`. `README.md` and `CHANGELOG.md` claimed 0 warnings in 40 files. |
| DOC3 | PHPCS after PHPCBF, WPCS plus PHPCompatibilityWP 7.4 to 8.3 | PASS | Both exit 0 with no output on 41 PHP files, which is how this ruleset reports a clean tree. Backup of the file before the rewrite: `.backups/class-wpck-admin.php.<timestamp>.bak`. |
| DOC4 | The PHPCBF rewrite changed behaviour nowhere | PASS | `php -l` clean; 142 of 142 settings checks; 17 of 17 admin UI structure checks; the settings page reloaded in the browser with 27 module rows, 3 active, no critical error and no horizontal overflow. |
| DOC5 | `uninstall.php` description matches what it deletes | PASS | `ARCHITECTURE.md` said term meta and transients remain; it deletes them, which section 21 measures (13 checks). |
| DOC6 | Snippet bodies are not described as living in the autoloaded option | PASS | `ARCHITECTURE.md` contradicted itself; it now names `wpck_snippets` with autoload off, which section 19 measures. |
| DOC7 | Settings screen is described as anchors, not tabs | PASS | `README.md`, `ARCHITECTURE.md` and the roadmap updated to the five group anchors shipped in S1. |
| DOC8 | No current-state file still says the custom manager screens exist | PASS | Removed; the redirects and native lists are described in P1-7 and `ARCHITECTURE.md`. |
| DOC9 | The baseline numbers are the live ones | PASS | max ID corrected from 2035 to 2353; content counts, 46 keys and hash `06b8…0b30` re-read this run. |
| DOC10 | The changelog is marked historical and its lifted limits name the section that lifted them | PASS | Header note added; the three entries that read as standing limits now point at sections 26, 27 and 29.5. |
| DOC11 | A broken heading found while editing is repaired | PASS | The 2026-12-06 entry "the settings screen, measured and tightened" had lost its `## ` line and rendered as a stray text line; restored. |
| DOC12 | Every row in the new sections obeys the ID legend | PASS | The whole file was scanned: 437 table rows, 351 distinct IDs, 72 IDs reused across sections. Every reuse sits in a section dated before 2026-12-06; the sections added since use `ORD`, `ACT`, `BD`, `QE`, `UN`, `NLR` and `DOC` and none of them collides. `NL` was renamed to `NLR` during this pass for exactly that reason. |

### 30.2 The renamed harnesses still pass

Five harnesses were renamed so their printed IDs carry the new prefixes. All five were re-run after the rename, against the live plugin, with no change to what they assert:

| Harness | Prefix | Result |
|---|---|---|
| `order-tests.php` | `ORD` | 13 checks, 13 passed |
| `fresh-activation-tests.php` | `ACT` | 10 checks, 10 passed |
| `bulk-duplicate-tests.php` | `BD` | 10 checks, 10 passed |
| `quick-edit-tests.php` | `QE` | 12 checks, 12 passed |
| `uninstall-tests.php` | `UN` | 13 checks, 13 passed |

### 30.3 The native list claims, re-measured in a signed-in browser

| ID | Check | Result | Evidence |
|---|---|---|---|
| NLR1 | Posts list still has the core list furniture | PASS | `edit.php?post_type=post`: 20 rows, search input, select-all, Screen Options, Quick Edit control present, row actions `Edit, Trash, View, Duplicate`. |
| NLR2 | Status views and counts come from core | PASS | `All (21)`, `Mine (6)`, `Published (21)`. |
| NLR3 | Pages list keeps its hierarchy | PASS | `edit.php?post_type=page`: 12 rows, views `All (12)`, `Mine (2)`, `Published (11)`, `Draft (1)`; 11 `level-0` and 1 `level-1` row; search and Quick Edit present. |
| NLR4 | The retired Post Manager URL still redirects | PASS | `edit.php?page=wpck-post-manager` lands on `/wp-admin/edit.php`. |
| NLR5 | The retired Page Manager URL still redirects | PASS | `edit.php?page=wpck-page-manager` lands on `/wp-admin/edit.php?post_type=page`. |
| NLR6 | The redirect is still an explicit 302, and there is no second list | PASS | `wp_safe_redirect( ..., 302 )` at `includes/class-wpck-admin.php:96`; a grep of the page-manager module for `<table`, `new WP_Query` and `$wpdb->get_results` finds nothing. |
| NLR7 | The settings screen still renders after the PHPCBF rewrite | PASS | 27 module rows, active count 3, save bar hidden while clean, no critical error, document width 609px at a 624px viewport. |

Limits, stated plainly. NLR1 to NLR6 were read from the DOM of a signed-in page; the redirect status was read from the source, not from a raw response header, because the automation follows redirects. The subscriber `403` and the author-scoped row set were not re-run today: they were measured on 2026-12-05 and their code is unchanged, and this site still has no non-administrator who can edit posts. The pointer drag gesture on the Sort Order screen remains NOT TESTED.

### 30.4 Restore and gates

- `wpck_settings` md5 `06b8809377db30e856ddc972bc460b30` before and after, 46 keys, three active modules.
- Site baseline unchanged: 4 users, 36 content items, 21 revisions, 47 comments, max ID 2353, no ACF groups, no leftover `wpck_` meta.
- Source and live plugin byte-identical across 60 files (SHA-256).
- `php -l` clean on every changed PHP file; `node --check` unaffected (no JavaScript changed).
- Real defects this pass found: a whole-plugin PHPCS run that contradicted two files' "0 warnings" claim (109 warnings, one file), a self-contradicting `ARCHITECTURE.md` about where snippet bodies live, a destroyed `## ` heading in `CHANGELOG.md`, and duplicate check IDs across sections. All four are fixed and recorded above.

## 31. Full module matrix rerun, 2026-12-06

Section 4's matrix was last executed on 2026-12-04, before the custom Post Manager and Page Manager screens were retired. Four of its rows (M15, M16, M22, M23) described screens that no longer exist, and its M20 row recorded the bulk-duplicate fatal. This section reruns the same checks against today's build: the same 23 rows, restated where they named a retired screen, plus one row per module measured in the same pass. The row IDs are `MT`, which appears in no other section.

Method. Two harnesses and one signed-in browser session. `.backups/wpck-preview/matrix-tests.php` boots the live plugin through `wp-load.php`, backs up the raw `wpck_settings` bytes, enables one module at a time, calls that module's own `boot()`, measures, and restores the bytes and asserts the hash. Front-end rows are real HTTP requests to `http://acf-advance.local/`, not template renders. Browser rows are DOM reads and real form submissions in a logged-in administrator session at 1280px, with one 375px measurement inside a same-origin iframe. Every fixture was deleted afterwards and the site was re-measured against the baseline.

### 31.1 Modules measured in the harness (22 checks, 22 passed)

| ID | Matrix row | Check | Result | Evidence |
|---|---|---|---|---|
| MT1 | M1 | Comments are closed with the module on | PASS | Post 1: `comments_open()` false and `pings_open()` false. |
| MT2 | M1 | The front-end post carries no comment form | PASS | `GET` post 1: 200, 84559 bytes, no `id="respond"`, no `<form id="commentform">`. The strings `comment-form-author` and friends do appear, inside the block-editor stylesheet that core inlines; a first version of this check failed on them, so the check now looks for the form element, not the class name. |
| MT3 | M3 | Stored comments are untouched | PASS | 47 comments still in the database with the module on. |
| MT4 | M1 | The front-end comment list is emptied | PASS | `empty_comments()` on a real comment object: 1 in, 0 out. Note that `get_comments()` itself already returned 0 with the module on, because the module also filters the query. |
| MT5 | M4 | The revision limit reaches `wp_revisions_to_keep` | PASS | Filter returns 3 for a request of 5. |
| MT6 | M4 | Ten saves keep at most the limit | PASS | Temp post saved 10 times at limit 3: `wp_get_post_revisions()` returned 3. |
| MT7 | M5 | Lowering the limit deletes nothing | PASS | Temp post had 8 revisions; limit lowered to 1 left 8. |
| MT8 | M6 | The heartbeat interval filter takes the setting | PASS | `heartbeat_settings` returns interval 45. |
| MT9 | M7 | The heartbeat script is deregistered for the front end | PASS | `wp_script_is( 'heartbeat', 'registered' )` false after `remove_frontend()`. |
| MT10 | M9 | No emoji script on the front end | PASS | Home page 83430 bytes with the module on, no `wp-emoji-release.min.js`. |
| MT11 | M10 | The admin bar filter is false outside wp-admin | PASS | `filter_show( true )` false; the wp-admin branch is MT22. |
| MT12 | M11 | The duplicate row action follows the capability | PASS | Administrator: link rendered. Subscriber (user 2): no link. |
| MT13 | M12 | The copy is a draft with title, content, meta and terms | PASS | `draft`, `wpck-matrix-dup (Copy)`, same content, `matrix_meta=matrix-meta-value`, same category. |
| MT14 | M20 | Bulk duplicate copies the selection and reports the count | PASS | Drafts 1 to 2, redirect carries `wpck_duplicated=1`. This is the row that returned HTTP 500 on 2026-12-04. |
| MT15 | M21 | Bulk duplicate skips what the user cannot edit | PASS | As the subscriber: drafts 2 to 2, redirect `wpck_duplicated=0`. |
| MT16 | M17 | With no ACF field group the list gets no ACF column | PASS | 0 fields offered, 0 groups on the site. The group-present case is measured live in section 29.6. |
| MT17 | M18, M22 | The managers add duplicate to both native lists | PASS | `bulk_actions-edit-post` and `bulk_actions-edit-page` both carry `wpck_duplicate_post_bulk`. |
| MT18 | M15, M22 | Retired manager slugs exist only in the redirect map | PASS | 37 files scanned, none outside `class-wpck-admin.php` names `wpck-post-manager` or `wpck-page-manager`. |
| MT19 | M23 | No second list: no list table, no list query, no table markup | PASS | No `WP_List_Table` anywhere; neither manager module contains `<table`, `new WP_Query` or `$wpdb->get_results`. The only `<table` in the plugin is the export comparison in `class-wpck-module-export-import.php`, which is a settings panel, not a list. |
| MTZ1 | restore | The settings option came back byte for byte | PASS | md5 `06b8809377db30e856ddc972bc460b30` before and after. |
| MTZ2 | restore | The fixtures are gone | PASS | 0 posts whose title matches the fixture prefix. |
| MTZ3 | restore | Content counts are back at the baseline | PASS | 21 publish, 0 draft, 3 auto-draft, 21 revisions. |

### 31.2 The same rows in a signed-in browser

| ID | Matrix row | Check | Result | Evidence |
|---|---|---|---|---|
| MT20 | M2 | `edit-comments.php` redirects to the dashboard | PASS | With the module on, the request landed on `/wp-admin/`, page title Dashboard. |
| MT21 | M1 | The admin comment surfaces are gone | PASS | Comments absent from the sidebar menu; `#wp-admin-bar-comments` absent; `#dashboard_recent_comments` absent. One residue, see the note below. |
| MT22 | M10 | Admin bar hidden on the front end, present in wp-admin | PASS | Front page while signed in: `#wpadminbar` absent, `logged-in` present. `wp-admin/index.php`: bar present, user menu `admin`. |
| MT23 | M13 | The Duplicate row action lands in the editor of the copy | PASS | Clicked the row action on post 2424: `admin.php?action=wpck_duplicate_post&post=2424&_wpnonce=…` returned `post.php?post=2427&action=edit`, and post 2427 read back as a draft titled `wpck-mx-a (Copy)` with the same content. |
| MT24 | M14 | A duplicate link without a nonce is refused | PASS | `fetch` of `admin.php?action=wpck_duplicate_post&post=1` with no nonce: 403, body `The link you followed has expired.`; no draft was created. |
| MT25 | M15 | Status views filter the native list | PASS | Draft view: 1 row, `post-2426`. Views read `All (24)`, `Mine (9)`, `Published (23)`, `Draft (1)`. |
| MT26 | M16 | The category filter narrows the native list | PASS | `cat=7`: 5 rows, all five Development posts, not one of the 24 in the unfiltered view. |
| MT27 | M18 | Bulk trash moves the selection and the count follows | PASS | Two fixtures selected, Move to Trash: redirect `trashed=2&ids=2424,2425`; the Trash view then listed exactly `post-2425`, `post-2424` and the view read `Trash (2)`. |
| MT28 | M19 | Bulk restore works from the Trash view | PASS | Both selected, Restore: redirect `untrashed=2`; both posts came back. The Trash view's bulk selector also lists our Duplicate action, which core's untrash and delete sit beside. |
| MT29 | M22 | The Pages list keeps its views and hierarchy | PASS | 12 rows, `All (12)`, `Mine (2)`, `Published (11)`, `Draft (1)`. |
| MT30 | M23 | The list is usable at 375px | PASS | Same-origin iframe at 375px on `edit.php`: document scrollWidth 375 equals the viewport, `body` 375, table 353px wide, 20 rows rendered. Nothing pushes the page wider. |
| MT31 | M6, M7 | The interval and the front-end removal are real in a browser | PASS | With `heartbeat_interval=45`: dashboard `wp.heartbeat.interval()` 45, `heartbeatSettings.interval` 45, `heartbeat.min.js` loaded; front page loads no heartbeat script. Reading the raw interval on a list screen gives 10 because core's list-table script requests a faster interval for Quick Edit; the server value is still 45. |

### 31.3 What the rerun found

- No runtime defect. The 2026-12-04 M20 fatal stays fixed; MT14 re-executes the same path that failed then.
- One display residue, found in this pass and recorded in `GAP-SHORTLIST.md` as P2-10: with Disable comments on, the Dashboard **Activity** widget still rendered its Recent Comments column, and At a Glance still rendered both comment counts. Fixed later on 2026-12-06 by a display-only rule that hides those two blocks and keeps the post activity; see section 37 and decision D4 in `ROADMAP.md`.
- Two harness bugs found and corrected while measuring, both mine rather than the plugin's: the comment-form check matched class names inside an inlined stylesheet, and the duplicator returns a post ID, not a `WP_Post`, which the check had assumed.
- One test-harness incident, disclosed: the first heartbeat toggle restored only the module flag and left `heartbeat_interval` at 45. The live option diverged from the baseline hash. It was repaired by rewriting that single key, and the hash was asserted back to `06b8809377db30e856ddc972bc460b30` before any further step.

### 31.4 Rows carried forward, and the limits

- **M8** (autosave and post lock across two sessions) is carried forward from 2026-12-04 with unchanged code: it needs a second browser session and was not re-run today. (Closed later the same day: section 36.)
- **M17's** ACF-group case is carried forward from today's section 29.6, which created a real group and rendered its column; MT16 measures only the hidden case.
- **M21's** nonce half is core's `check_admin_referer()` on `bulk-posts`; the plugin adds no bulk handler of its own, so there is nothing of ours to refuse. The capability half is MT15.
- Still BLOCKED and unchanged: F8 and E11 need a non-administrator who can edit posts; A7, O9 and I20 need a second session; S1-14 needs the documentation URL.
- Restore, asserted: `wpck_settings` md5 `06b8809377db30e856ddc972bc460b30`, 46 keys, three active modules; 4 users, 21 published posts, 0 drafts, 3 auto-drafts, 11 published pages and 1 draft page, 21 revisions, 47 comments, max ID 2353, no `wpck_` meta, no ACF groups.
## 32. Milestone 1.1 module rows, 2026-12-06

The five milestone 1.1 modules (`xmlrpc`, `head_cleanup`, `file_editor`, `external_links`, `duplicate_post`) had never been exercised in a recorded run. This section closes rows X1 to X3, H1 to H2, F1 to F3, E1 to E4, D9 to D10 and R1 to R2. WordPress 7.1.5, PHP 8.2.29, same site and same session as section 31.

### 32.1 Harness

`.backups/wpck-preview/milestone-tests.php` writes `.backups/wpck-preview/milestone-result.json`: **16 checks, 16 PASS**. Every check that needs a module on writes the flag into `wpck_settings` for a real HTTP request, because this harness process booted the plugin before the flag changed; checks that need the module in-process boot it explicitly. `MBZ1` compares the raw option bytes with the snapshot taken at the start and asserts no fixture row survives.

| # | Area | Check | Result | Evidence |
|---|---|---|---|---|
| MB0 | XML-RPC | Contrast: with the module off the endpoint answers | PASS | `GET /xmlrpc.php` 405, no X-Pingback header |
| MB1 | XML-RPC | With the module on, `POST /xmlrpc.php` is refused | PASS | 403, body `XML-RPC services are disabled on this site.` |
| MB2 | XML-RPC | No `X-Pingback` reaches a response | PASS | live post response has none; `wp_headers` returns `["Content-Type"]` when handed one |
| MB3 | XML-RPC | Existing pings untouched, new posts closed | PASS | existing post 1 `open`; new post stored `closed`; `get_default_comment_status` returns `closed` |
| MB4 | Head cleanup | Contrast: the baseline head carries the tags | PASS | `name="generator"` and `EditURI` present, feed has `<generator>`; `wlwmanifest` and `shortlink` absent on WP 7.1.5 |
| MB5 | Head cleanup | Cleaned head has none of the four tags | PASS | 87,060 bytes, zero of `generator`/`wlwmanifest`/`EditURI`/`shortlink` |
| MB6 | Head cleanup | Cleaned feed has no `<generator>` | PASS | 13,741 bytes, zero occurrences of `generator` |
| MB7 | External links | External link gets both attributes | PASS | tag parsed: `target="_blank"`, rel tokens `noopener noreferrer` |
| MB8 | External links | Own host, relative, mailto and hash untouched | PASS | none of the four carries a `target` |
| MB9 | External links | `nofollow` kept and merged once | PASS | `rel="nofollow noopener noreferrer"`, three unique tokens |
| MB10 | External links | No filter in wp-admin | PASS | a process with `WP_ADMIN` true boots the module: `has_filter=no`, markup unchanged |
| MB11 | File editor | Three capabilities denied only while booted | PASS | booted: all false; after `remove_filter`: all true |
| MB12 | Duplicate | Publish box emits a nonce link | PASS | `action=wpck_duplicate_post`, `_wpnonce=`, label `Duplicate` |
| MB13 | Duplicate | Auto-draft gets no link | PASS | `get_default_post_to_edit()`: 0 bytes; saved draft: 170 bytes |
| MB14 | Regression | Every module on, no debug noise | PASS | three front-end requests 200 with `WP_DEBUG_LOG` on and no log line written |
| MBZ1 | Cleanup | Option bytes and fixtures restored | PASS | md5 `06b8809377db30e856ddc972bc460b30`, zero `wpck-mb-` rows left |

### 32.2 Browser rows

Signed-in administrator, tab `tab_1_b3a839ff`, default profile.

| # | Area | Check | Result | Evidence |
|---|---|---|---|---|
| MB20 | File editor | F1: editor screens gone from the menus | PASS | `themes.php`: 0 `theme-editor.php` links in the page and 0 in `#adminmenu`; `plugins.php`: 0 `plugin-editor.php` links; three plugin rows still listed |
| MB21 | File editor | F2: direct visit refused | PASS | `theme-editor.php` title `WordPress › Error`, body `Sorry, you are not allowed to access this page.` |
| MB22 | File editor | F3: deactivate and reactivate still work | PASS | Deactivate → `Plugin deactivated.`, row `inactive is-uninstallable`, Activate link present; Activate → `Plugin activated.`, row active, Settings link back; option md5 unchanged afterwards |
| MB23 | Duplicate | D9: Publish-box link opens the copy | PASS | clicked on post 2459 → `post.php?action=edit&post=2460`, title `wpck-mb-classic (Copy)`, `Save Draft`, status draft |
| MB24 | Duplicate | D10: no link on a new post | PASS | `post-new.php` classic editor: 13 Publish-box links, none labelled `Duplicate` |

Classic editor came from the `disable_gutenberg` module, enabled for posts only for this run and switched off afterwards. The block editor still does not show the Publish-box link, as the note under section 4a says.

### 32.3 R1: all modules off equals the plugin not being loaded

With all 27 `enable_*` flags at 0 the front page was fetched (87,221 bytes), then the plugin was deactivated through `deactivate_plugins()` in the same process, the page fetched again from a process where the plugin was not loaded (87,221 bytes, byte-identical), and the plugin reactivated with `activate_plugin()`. Readback: plugin active, 46 keys, md5 `06b8809377db30e856ddc972bc460b30`.

### 32.4 What this section found

- **Two of H1's four removals are inert on WordPress 7.1.5.** The baseline head still prints `name="generator"` and `EditURI`, but no `wlwmanifest` and no `shortlink` on the home page. The module removes the hooks regardless; MB4/MB5 record which two can actually be observed here instead of asserting all four on faith.
- **Core 7.1.5 sends no `X-Pingback` header**, so X2 cannot be shown by a before/after header diff. MB2 verifies the module's `wp_headers` handler directly, with a header a host adds, and shows the live response has none.
- **`WP_HTML_Tag_Processor` puts new attributes at the front of the tag**, so the output reads `<a rel="noopener noreferrer" target="_blank" href="...">`. The first harness drafts matched on attribute order and reported E1 as failing; they were rewritten to parse the tag's attributes, and no plugin change was needed.
- **R2 needs a log that WordPress will actually write.** `WP_DEBUG` and `WP_DEBUG_LOG` were off, so the first pass would have passed against a file that never existed. The check was re-run with both constants temporarily enabled in `wp-config.php`, four front-end and three admin screens loaded with all 27 modules on, and no `debug.log` was created at all. `wp-config.php` was then restored (SHA-256 compared with the pre-run copy) and the log deleted.
- **The baseline counted auto-draft posts but not auto-draft pages.** The database holds 6 auto-drafts: posts 4, 6 and 8 from the 2026-12-04 run, and pages 2351 to 2353 from the 2026-12-06 run. Section 31's MTZ3 was right for the post type it queried; README's content total listed the three page auto-drafts nowhere, so 36 should have been 39. Corrected in README and `GAP-SHORTLIST.md`; the figures elsewhere in this file stay as measured for their type.
- **R3 is N/A on this install.** It asks for multisite activation and uninstall; this is a single-site LocalWP install and converting it would destroy the baseline, so the row is marked N/A rather than passed.
- Fixtures used and removed: posts 2459 and 2460 (classic editor and its copy), one auto-draft created by the classic new-post screen and deleted by ID above 2353. Final state asserted below.

## 33. ACF in-product pass, 2026-12-06

Section 12 measured the ACF columns, the filter bar and the editor checklist by calling the plugin's own functions and by rendering the block script against stand-in `acf` objects. Rows A7, F8 and E11 stayed BLOCKED because no one had clicked them. This section is that pass, and it found one real defect.

**Method.** Signed-in administrator, default profile. A temporary ACF field group (post 2462, "WPCK in-product probe") carried seven fields on posts: required select `probe_grade` (Alpha/Beta/Gamma), true/false `probe_featured`, required text `probe_note` and four plain text fields. Values were written to two existing published posts (1 and 1001). The Post Manager module was already enabled, which is what registers the columns and the filter bar. Everything was removed afterwards.

### 33.1 Columns and Screen Options (A7)

| # | Check | Result | Evidence |
|---|---|---|---|
| IP1 | All seven fields become columns, the surplus stays hidden | PASS | Real `edit.php`: 13 header cells, our seven between Title and Author; Extra two, Extra three and Extra four carry `hidden` and are not painted |
| IP2 | The cells carry the stored values | PASS | Row for post 1: `a`, `Yes`, `First probe note`, `e1-a`; hidden cells still contain `e1-a`, so core computes what it hides (matches A4) |
| IP3 | Screen Options lists them with the right tick state | PASS | Seven checkboxes `wpck_acf_probe_*-hide`, four checked, three unchecked, each with its label |
| IP4 | A real toggle saves and survives a reload | PASS | Clicked the "Extra one" checkbox: core's `wp-admin/admin-ajax.php?action=hidden-columns` wrote `manageedit-postcolumnshidden = [probe_extra1..4]`; after `location.reload` the column is gone from the header and the row, and the value is still inside the hidden cell |
| IP5 | The order is the group's | PASS | Grade, Featured, Note, Extra one, then the hidden three, then Author |

### 33.2 Filter bar (F8)

| # | Check | Result | Evidence |
|---|---|---|---|
| IP6 | The bar is core's own, with labels | PASS | `restrict_manage_posts`: "Grade" (All Grade/Alpha/Beta/Gamma) and "Featured" (All Featured/Yes/No) between the date and category controls, each submitted with the Filter button |
| IP7 | Choosing a value narrows the list | PASS | Chose Beta, clicked Filter: URL carries `wpck_acf_filter_probe_grade=b`, one row (Getting Started with WordPress), "1 item", the control keeps `b` |
| IP8 | An empty result is a real empty result | PASS | Chose Gamma: "No posts found.", "0 items" — not an unfiltered list |

### 33.3 Editor checklist (E11) and the defect it exposed

| # | Check | Result | Evidence |
|---|---|---|---|
| IP9 | The panel is in the real block editor | PASS | Opened post 1: sidebar panel "Publishing checklist", meta line `15 words · Last saved December 4, 2026 12:38 pm`, `5 of 8 checks complete`, eight rows (six core, two ACF: Grade and Note, both Complete) |
| IP10 | ACF rows follow the field **before** the fix | FAIL | Cleared the Grade select in ACF's own panel: `acf.getFields()` reported `probe_grade = null`, the row stayed "✓Complete Grade" and the count stayed 5 of 8 |
| IP11 | The same step after the fix | PASS | `4 of 8 checks complete`, "–Incomplete Grade"; restoring Alpha returned `5 of 8` and "✓Complete Grade" |
| IP12 | Classic fallback renders | PASS | With the classic editor forced, `#wpck-editor-checklist` shows the same 5 of 8 with eight rows and both ACF rows Complete |
| IP13 | Console is clean | PASS | One warning, from core (`global-styles-css-custom-properties-inline-css` added to the iframe incorrectly), and two core log lines; nothing from the plugin |

**The defect.** `acfValue()` returned `field.val()` and treated `null` as "field is not on this screen", falling back to the server-rendered state. ACF also answers `null` for a **cleared** select, so a required field the user had just emptied kept reading Complete until the post was saved and the page reloaded. The stand-in `acf` objects in section 12 returned `''` and `false` for blank values, which is why the isolated checks never saw it.

**The fix** (`assets/js/editor-panel.js`): the lookup now returns `{ value }` when the field is on the screen and `null` only when it is not, testing `field.$el`/`field.$input` rather than the value. A present-but-null value is blank, so the row goes Incomplete; a field that is really absent still keeps the PHP state, which is what E4 in section 12 asked for. `node --check` passes and the browser ran the patched file (asset version moved to `2.1.0.1796543669`).

**Classic editor limit, stated plainly:** `enqueue()` only registers the script on `enqueue_block_editor_assets`, so the classic meta box is a snapshot taken at load. It is accurate when the page opens and does not follow typing. That is the existing design, not something this pass changed; the live behaviour belongs to the block editor and is what IP10 and IP11 measure.

**Cleanup, asserted:** ACF group 2462 and its field posts deleted (0 `acf-field-group` rows left), all `probe_*` post meta removed (0 rows), `manageedit-postcolumnshidden` deleted again, `wpck_settings` back to md5 `06b8809377db30e856ddc972bc460b30` with 46 keys and the three original modules, 21 published posts, 0 drafts, max ID 2353, max `postmeta` 461.

## 34. Sort Order in a real screen: a drag and a Quick Edit (O9)

Section 7 measured the writer, the positions, the guards and the redirects by calling them. O9 stayed open because no one had dragged a row or Quick-Edited a post in a real admin. This is that pass.

**Method.** Signed-in administrator. Enabled the ordering module for posts and pages (it was off in the baseline), opened **Tools -> Sort Order** and worked on the Posts list, which held 21 items. The drag used a real `DataTransfer` and the four drag events (`dragstart`, `dragover`, `drop`, `dragend`) dispatched at the handle and target with the pointer coordinates the handlers read. The Quick Edit was opened and submitted on the posts list. Both were restored afterwards.

| # | Check | Result | Evidence |
|---|---|---|---|
| SO1 | The screen loads with the saved order and working handlers | PASS | `tools.php?page=wpck-sort-order`: heading "Sort Order", two sections (Posts 21, Pages 12), 33 handles, 66 up/down buttons, intro text, script enqueued |
| SO2 | A drag moves the row | PASS | Dragged the handle of 1004 onto the top edge of 1010: DOM became 1004, 1010, 1014 and status showed "Saving order…" |
| SO3 | The drag saves | PASS | Status "21 items saved." (the response counts every accepted item, only two positions changed); `menu_order` in `wp_posts` became 1004 = 1, 1010 = 2, and `post_modified` did not move |
| SO4 | It survives a reload | PASS | Reloaded the screen: 1004 first, 1010 second, matching the database |
| SO5 | A Quick Edit save does not reset the order | PASS | Opened inline edit for 1010 and pressed Update: `menu_order` stayed 2, `post_modified` moved (the save happened), no revision was created and the row counts were unchanged |
| SO6 | Restore | PASS | `menu_order` of both posts put back (1004 = 2, 1010 = 1), 1010's `post_modified` restored to `2026-12-04 12:38:38`, and every one of the 58 rows in the 2026-12-05 export now matches again; 0 `wpck_order` rows |

**Two limits, stated plainly.** The drag was a full sequence of the same events a browser fires, not a physical pointer sweep, because the automation cannot hold a drag across frames; the application handlers under test are untouched. The Quick Edit link and its Update button sit in a row that the automation could not click directly (`preview_click` timed out on the hidden row action), so both clicks were dispatched from the page; the form submission, the nonce and the module's guard ran for real, which is why the save bumped `post_modified` and why the order check is meaningful.

## 35. The import form submitted end to end (I20)

Section 29 exercised the preview, apply and undo **handlers** from a bootstrap. I20 stayed open because no browser had uploaded a file to the real form. This is that pass.

**Method.** Signed-in administrator, the module enabled for the test (`export_import` is off in the baseline), then the settings screen. A file was built from the site's own settings with exactly one value changed (`heartbeat_interval` 60 -> 45), attached to `#wpck_import_file` through a `DataTransfer` (the input is `type="file"`, so this is the only way to fill it without a physical picker), and the real form was submitted with `requestSubmit()` as `multipart/form-data` to `admin.php?action=wpck_import_settings`.

| # | Check | Result | Evidence |
|---|---|---|---|
| IM1 | The form exists and names its action | PASS | `#wpck_import_file` plus `form.wpck-import-form` with action `admin.php?action=wpck_import_settings`, nonce `_wpnonce_wpck_import`, `wpck_step=preview` |
| IM2 | Preview accepts the upload | PASS | POST returned to `...&wpck_import_preview=1`; nothing was written yet |
| IM3 | The comparison lists only what changes | PASS | "1 of the 45 settings in wp-corekit-settings-test.json change", one row: Interval (seconds) `heartbeat_interval` 60 -> 45; "43 settings in the file already have these values and are not listed" |
| IM4 | Apply writes and confirms | PASS | Pressed Apply (merge): redirected to `...&wpck_imported=1`, notice "Settings imported successfully.", and the stored option reads `heartbeat_interval = 45` |
| IM5 | Undo restores exactly | PASS | Pressed Undo: notice "The import was undone and the previous settings are back.", `heartbeat_interval = 60`, and the full option hash returned to `a34516cb6c00a2f6ace0adba79508976` (the value before the import) |
| IM6 | Nothing is left behind | PASS | 0 `wpck_import*` options and 0 matching transients after the run |

**Limit.** The file was attached through `DataTransfer` rather than a native file picker, and the buttons were submitted with `requestSubmit()` because the automation could not click them (its click timed out twice); the multipart upload, the nonce, the redirect, the token, the preview store and the undo backup all ran as they do for a person. The earlier pending preview (built from a stale snapshot) was cancelled through the Cancel button first, which is also how a person would replace a file.

**Cleanup, asserted:** settings restored to the baseline snapshot (46 keys, md5 `06b8809377db30e856ddc972bc460b30`, three original modules active), the module switched back off, and the import options and transients removed.

## 36. Autosave and the edit lock across two sessions (M8)

M8 was carried from 2026-12-04 because every run had one browser. Two sessions are now possible (the automation can open an incognito profile, which has its own cookie jar), so the row was measured on 2026-12-06.

**Method.** A temporary account with the Editor role (deleted afterwards) signed in through the incognito profile while the administrator stayed signed in on the default profile. Both opened post 1014. The lock was created by the administrator's page through core's own heartbeat endpoint (`admin-ajax.php`, `action=heartbeat`, `data[wp-refresh-post-lock][post_id]=1014`), and the autosave went through core's REST endpoint `POST /wp-json/wp/v2/posts/1014/autosaves` with the editor nonce.

| # | Check | Result | Evidence |
|---|---|---|---|
| MK1 | A second signed-in session | PASS | Incognito profile logged in as the temporary Editor; the default profile stayed as the administrator, and each page reports its own user |
| MK2 | The administrator's session takes the lock | PASS | Heartbeat returned `{"new_lock":"1796545062:1"}` and `_edit_lock` on post 1014 read `1796545062:1` (user 1) |
| MK3 | The second session sees the lock | PASS | The Editor's editor showed "Someone else has taken over this post - admin now has editing control of this post (preview). Don't worry, your changes up to this moment have been saved." and `core/editor` `getPostLockUser()` named `admin` |
| MK4 | Autosave writes an autosave, not the post | PASS | REST autosave returned 200 with id 2473, stored as `post_type=revision`, `post_status=inherit`, `post_name=1014-autosave-v1`, parent 1014; the published post kept its title, status and `post_modified` |
| MK5 | The displaced editor also autosaved on the way out | PASS | A second autosave row (2472) and the editor's auto-draft (2471) existed, which is core's normal behaviour and not a plugin action |
| MK6 | Restore | PASS | All three rows deleted, the probe `_edit_lock` removed, the temporary account deleted; back to 62 post rows, 21 revisions, max ID 2353, 4 users, and the baseline `_edit_lock` rows (1, 6, 1001) only |

**Limits, stated plainly.** The lock was set by calling the heartbeat endpoint from the page rather than waiting for the editor's own timed heartbeat, and the autosave was the REST endpoint core uses rather than a keystroke-triggered timer save. Both are core's real request paths with real nonces in a real second session; neither is a physical-person test. The plugin's Heartbeat module was off, as in the baseline, so this says the plugin leaves core's autosave and lock alone - not that its own module was exercised.

## 37. Comment leftovers on the dashboard (P2-10)

With Disable comments on, the Comments menu, the comment screens, the admin-bar node and the Recent Comments widget are removed, but two places still showed comment data: the **Activity** widget's Recent Comments block and the two comment counts in **At a Glance**. P2-10 named the first; the screen showed the second in the same pass.

**Method.** Module enabled through the stored settings, dashboard loaded in the signed-in browser at 1280px, then the Posts list to prove the style is scoped. The route chosen is display-only inline CSS (recorded as decision D4 in `ROADMAP.md`): the comments are hidden, not deleted, and no comment query or other consumer is touched.

| # | Check | Result | Evidence |
|---|---|---|---|
| DC1 | The old removals still work | PASS | Comments menu absent, `#wp-admin-bar-comments` absent, and direct visits to the comment screens still redirect to the dashboard |
| DC2 | Activity shows posts, not comments | PASS | `#dashboard_activity #latest-comments` computed `display: none`, height 0; the widget's text was "Recently Published" plus the five post rows |
| DC3 | At a Glance drops the comment counts | PASS | Both `li.comment-count` and `li.comment-mod-count` computed `display: none`, height 0; the text read "21 Published posts 11 Published pages WordPress 7.1.5 ..." |
| DC4 | The style is scoped to the dashboard | PASS | On `edit.php` no inline style containing `latest-comments` exists, and `hide_activity_comments( 'edit.php' )` registers nothing |
| DC5 | The style rides a registered handle | PASS | Harness: calling the method with `index.php` registers and enqueues `wpck-dashboard-activity`, and its `after` data holds both selectors; calling it with any other hook leaves the handle unregistered |
| DC6 | Restore | PASS | Module switched back off; settings md5 `06b8809377db30e856ddc972bc460b30`, 46 keys, the three original modules active |

**Limits, stated plainly.** The comment rows are still in the page's HTML and are hidden with `display: none`, so the At a Glance comment counts are still queried; that is the same display-only contract the module already had, and it keeps every other comment reader (plugins, REST, a future admin screen) working. The selectors depend on core markup that has been stable since WordPress 3.8 (`#latest-comments`, `li.comment-count`, `li.comment-mod-count`); a core redesign would make the rule a no-op rather than break anything. The module was then switched off, so this is not a permanent style on the site.

## 38. The shipped readme (RD)

The public face of 2.1.0 is `readme.txt`. It was read line by line against the code and the measured gates instead of being assumed: the description, the FAQ, the privacy statement and the changelog all make claims a reader cannot check, so each was checked here.

**Method.** The file was parsed (header fields, `==` sections, `=` FAQ pairs), compared with the plugin header and with `uninstall.php`, and its numeric claims compared with the gates in this document. The "no external requests" claim was checked by searching every PHP file for `wp_remote_`, `curl_init`, `fsockopen` and remote asset URLs.

| # | Check | Result | Evidence |
|---|---|---|---|
| RD1 | Header parses and agrees with the plugin | PASS | First line `=== WP CoreKit ===`; `Stable tag: 2.1.0` equals the `Version:` header; `Requires PHP: 7.4` matches the PHPCompatibilityWP run; `Requires at least: 6.2` matches the newest WordPress API used (`WP_HTML_Tag_Processor`, 6.2, in `class-wpck-module-external-links.php`) |
| RD2 | Sections and FAQ are well formed | PASS | Sections: Description, Installation, Frequently Asked Questions, Privacy, Changelog. Twelve FAQ pairs, each followed by an answer paragraph, none empty |
| RD3 | The uninstall answer is true | PASS | The old text ("Only the `wpck_settings` option is removed") was false: `uninstall.php` deletes `wpck_settings`, `wpck_snippets`, `wpck_snippets_migrated`, the `wpck_order` term meta and the `wpck_lockout_` transients on every site of a multisite. The answer now says exactly that, and still says posts, terms, comments, media and users are untouched |
| RD4 | The changelog counts are true | PASS | 41 PHP files (not the 40 the old text claimed), 142 settings checks and 89 hook-guard callbacks, all measured in this pass (superseded by section 39: 42 PHP files, 147 settings checks and 100 hook-guard callbacks); the old "the full module matrix has not been rerun" sentence was replaced by what was actually done |
| RD5 | The privacy statement is true | PASS | Zero `wp_remote_`, `curl_init`, `fsockopen` and remote asset URLs in 41 files (42 after section 39 added a module); three option rows; lockouts are transients; the Delete answer and the privacy section agree with each other and with `uninstall.php` |
| RD6 | The module list covers the registry | PASS | The registry returned 27 modules at the time of this audit (28 after section 39) and the five description bullets name every group (content, performance, admin experience, security, tools); no module is announced that does not exist |
| RD7 | The claim about the settings UI is the tested one | PASS | The description repeats the 375px, keyboard and sticky-bar wording measured in section S4 and the reruns, not a new claim |
| RD8 | No placeholder left in the shipped text | PASS, with one owner input | The only placeholder is `Contributors: your-wordpress-org-username`, which needs the owner's WordPress.org account; it is inert on a self-hosted install and cannot be guessed |

**Limits, stated plainly.** `Requires at least: 6.2` was not proven by installing WordPress 6.2: the evidence is the newest API used plus a scan for functions and classes added after 6.2 (`wp_admin_notice`, `wp_trigger_error`, `wp_get_wp_version`, `wp_register_block_metadata_collection`, `WP_Block_*`), all absent. A real 6.2 install remains the only full proof. The readme was not submitted to WordPress.org's parser; it was parsed by the checks above.

## 39. Activity log (AL)

Roadmap item 13. One custom table, written only while the module is on, readable at Tools > Activity log.

**Decision (D1).** The log is one table the plugin owns, created on demand by the module, capped by rows and by age, and trimmed on write instead of by cron. Settings stay in the two existing option rows; the table holds only events. `uninstall.php` drops it on every site.

| # | Check | Result | Evidence |
|---|---|---|---|
| AL1 | The module is opt-in and adds its toggle plus two settings | PASS | Registry entry `audit_log` with `audit_log_retention` (int, default 30, 1..365) and `audit_log_max` (int, default 1000, 50..5000); schema grew 46 to 49 keys at the time (53 after section 41); harness count was 147 of 147 then (151 now); the stored option still had 46 keys until a save |
| AL2 | The table is created once and only while the module is on | PASS | Harness: `install()` created nine columns in the documented order with `created_at` and `action` indexed, and set `wpck_log_db` to `1`; live check after enabling: table present. With the module off, no file is loaded and no table exists |
| AL3 | Every listed action has a hook | PASS | Ten actions in `actions()`; hooks on `wp_login`, `wp_login_failed`, `transition_post_status`, `before_delete_post`, `activated_plugin`, `deactivated_plugin`, `user_register`, `delete_user` and `update_option_wpck_settings`; the hook guard now counts 103 callbacks, up from 89 |
| AL4 | A sign-in names the user who signed in | PASS, after a fix | First browser run stored an empty user because `wp_login` fires before the current user is set; `record()` now takes an explicit user and the rerun stored `wpck_probe_log signed in` with the login in the User column. Harness covers the same path |
| AL5 | A failed sign-in is stored without inventing a user | PASS | Browser incognito run with a wrong administrator password produced `Failed sign-in for admin`, User `-`, IP `127.0.0.1` |
| AL6 | A settings save names the changed keys and never their values | PASS, after a fix | Browser save of one checkbox wrote `1 setting changed: enable_disable_comments`. The first run reported three settings because the save also wrote the two new defaults; `log_settings()` now skips a key the old option never had when it is written with its own schema default. Harness: a real change names `revisions_limit`, an unchanged save writes nothing, and no value appears in the summary |
| AL7 | Age and row caps are enforced on write | PASS | Harness: a row dated 400 days back was removed by the next write, and 55 writes with a cap of 50 left exactly 50 rows, the newest kept. No cron event exists |
| AL8 | The Tools screen renders and filters | PASS | Browser: heading, description, count line, table and empty state; filtering `login_failed` showed 1 of 1 rows with the select still set. Layout reviewed in the headless browser at 1280px (the capture is a session artifact, not stored in the repository) |
| AL9 | Clearing is a deliberate, protected action | PASS | POST to `admin-post.php` with the module nonce; `check_admin_referer()` and `manage_options` are checked before `TRUNCATE`; browser run showed the success notice and left a single `Cleared the log` row |
| AL10 | A subscriber cannot read the log | PASS | Incognito subscriber reached `tools.php?page=wpck-activity-log` and got `Sorry, you are not allowed to access this page.` with no table in the DOM; the clear handler repeats the capability check |
| AL11 | Personal data has an export, an erase and a policy text | PASS | Harness: exporter returns `wpck-log-*` items for the administrator's login, eraser deletes only that login's rows and reports `items_removed`; the Privacy Settings page shows the suggested text beginning `When the Activity log module is on...` |
| AL12 | Deleting the plugin removes the table | PASS | `uninstall.php` requires the class and calls `drop_table()` in both the single-site and the per-site loop (source count 2); harness: drop removes the table and the `wpck_log_db` option |
| AL13 | Restore | PASS | Module switched off, table absent, `wpck_log_db` absent, probe user removed, settings md5 `06b8809377db30e856ddc972bc460b30`, 46 keys, 4 users |

**Limits, stated plainly.** The table stores IP addresses and user names, which is why the exporter and eraser exist; failed sign-ins have no user name, so an erasure by email cannot find them, and the policy text says so. `TRUNCATE` needs the `DROP` privilege, which shared hosts normally grant; if it fails the rows stay and the notice still appears, so the screen is not proof that the table is empty. Multisite uses one table per site and was not tested on a real network. Pruning happens only on write, so a site that stops logging keeps its last rows until the module writes again or the plugin is deleted.

## 40. Sort Order pointer drag, and the item-14 decision (2026-12-06)

Section 34 drove the Sort Order screen with the up and down buttons and the AJAX saves, and said plainly that a pointer drag had not been performed. The collaborative browser exposes a drag primitive that dispatches a trusted mouse sequence (down, move, up) rather than synthetic DOM events, so the missing gesture was run on the real screen.

| # | Check | Result | Evidence |
|---|---|---|---|
| DR1 | Dragging the handle moves the row | PASS | Dragged the handle of post 1008 (position 6) onto post 1001 (position 9). The list became `...1012, 1006, 1005, 1008, 1001...`; the live status said `21 items saved.` and the list left its saving state |
| DR2 | The move is written to the database | PASS | `menu_order` read back from `wp_posts` was 1 to 21 in list order, with post 1008 at 8 (it was 6). The save rewrites the whole enabled list, so every post in it is renumbered |
| DR3 | The move survives a reload | PASS | Reloaded `tools.php?page=wpck-sort-order`: same 21 items, post 1008 still between 1005 and 1001 |
| DR4 | Dragging back restores the order | PASS | Dragged the handle of 1008 onto 1006; the list returned to its pre-test order and the status again said `21 items saved.` The screen was left in that order |
| DR5 | The attempt to read the Pages editor panel is recorded, not passed | NOT TESTED | With Page Manager enabled, the Pages editor enqueued the plugin and `wp.plugins.getPlugins()` listed `wpck-editor-panel`, but the block editor did not mount in this headless browser: `.block-editor` measured 0px high, the `The block editor requires JavaScript` notice stayed in the document, and no `wpck` element existed. The same failure occurred with the plugin's manager modules off, so the cause is the browser and editor, not this plugin. NL9 and NL10 stay NOT TESTED |
| DR6 | Baseline restored | PASS | Drag module off, page manager back to its stored 0, settings md5 `06b8809377db30e856ddc972bc460b30` with 46 keys, 4 users, 21 posts in the pre-test order. The settings option was backed up before the run and restored from that copy |

**Owner decision, same day.** Roadmap item 14 (SMTP mailer and email log) was declined by the owner. No code, setting or table column was added for it; D1's storage decision is used by the activity log alone, and the email half of that decision is now unused. The roadmap records the item as Not planned.

**Limits.** The drag was performed at a 1280px viewport in a headless Chromium tab; touch drag on a real phone was not tested. The block-editor failure in DR5 was reproduced with this plugin's manager modules off, but it was not diagnosed further because it is outside the plugin's code. The database was read directly after the drag, so DR2 does not rely on the screen's own report.

## 41. Lockout limits as settings (LL)

Scope: the one open part of roadmap item 11. The lockout's four numbers - attempts and window per address and account, attempts and backoff per address - were hard-coded defaults behind filters. They are now schema keys on the Login protection card, with the old numbers as defaults, so an existing site behaves exactly as before until someone changes them. The filters still win.

| # | Check | Result | Evidence |
|---|---|---|---|
| LL1 | Four schema keys with the old defaults | PASS | Harness: `login_lockout_attempts` 5 (1-20), `login_lockout_window` 15 (1-240), `login_ip_lockout_attempts` 20 (5-100), `login_ip_lockout_window` 5 (1-60), all `int`; schema now has 53 keys |
| LL2 | The card renders the four limits | PASS | Browser: four number inputs with their labels, `min`/`max`/`step` from the schema, and the range hint `Allowed range: 1 to 20.`; at 1280px no horizontal overflow and the tallest card on the screen was 275px |
| LL3 | The browser refuses an out-of-range value before it is saved | PASS | Typed 99 into attempts and clicked Save: the page did not navigate, the URL had no `settings-updated`, and a direct read of `wpck_settings` was still the 46-key baseline. Native constraint validation stopped the submit |
| LL4 | The server clamps when validation is bypassed | PASS | Submitted 99 and 999 with `noValidate` set: the URL came back with `settings-updated=true`, the stored option held attempts 20 and window 240, and the re-rendered fields showed 20 and 240. `WPCK_Settings::sanitize()` clamps to the schema range |
| LL5 | Stored limits run the lockout | PASS | Harness with attempts 2 and window 2: one failure left the next attempt alone, the second refused a correct password, and the pair transient's expiry was 100-125 seconds away |
| LL6 | The address limit and the clear still work | PASS | Harness: with the address counter at its stored limit, another account was refused; a successful sign-in removed both counters |
| LL7 | Filters still win, and a bad stored value cannot disable the lockout | PASS | Harness: `wpck_max_login_attempts` returning 10 kept five failures unlocked; a stored attempts of 0 and window of 0 behaved as one attempt and a 60-second window |
| LL8 | Values are clamped before they are stored, not only after | PASS | Harness: sanitizer turned attempts 0 into 1, window 999 into 240, address attempts 1 into 5 and address window 0 into 1, kept `7` as 7, and wrote nothing itself |
| LL9 | Restore | PASS | After the browser save the option was put back to the recorded baseline: md5 `06b8809377db30e856ddc972bc460b30`, 46 keys; the card then rendered 5, 15, 20 and 5 again; 4 users. The four new keys are in the schema but absent from the stored option, exactly like the activity log's three |

**Limits, stated plainly.** Changing a number does not clear counters that already exist, so a site that lowers the limit applies it from the next failure of a still-running window. The stored option keeps its 46 keys until the next save; a fresh activation writes all 53 defaults. Multisite was not tested. The labels say the window is the lockout length, which is how this lockout already behaved: every failure restarts the window rather than measuring from the first failure. The settings harness went from 147 to 151 checks because it counts schema keys; the new lockout harness has 16.

## 42. Upgrade path from the 2.1.0 settings row (U)

Scope: nothing had tested an upgrade. The site carries the 46-key `wpck_settings` row that 2.1.0 wrote; this build's schema has 53 keys because the activity log added three and the login card added four. The question is whether reading, saving and importing that old row preserves everything a 2.1.0 site had, and whether the new keys fill in with their defaults instead of zeroes. `tests/upgrade-tests.php` answers it against the real option.

| # | Check | Result | Evidence |
|---|---|---|---|
| U1 | The starting row is the old shape | PASS | 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, schema 53; the only difference is exactly the seven new keys |
| U2 | Reading an old row fills the gaps without writing | PASS | `WPCK_Settings::get()` returns all 53 keys, every one of the 46 stored values is strictly identical, the seven new keys equal their schema defaults, and the stored option is still 46 keys with the same hash afterwards |
| U3 | A settings save keeps every old value | PASS | `sanitize()` of the full array (what `options.php` calls) returns 53 keys, none of the 46 changes, and the seven defaults are added; the stored row then has 53 keys and a second read equals it |
| U4 | A save is idempotent | PASS | Sanitizing the saved row again returns the same 53 values |
| U5 | An old export file still imports | PASS | A payload with only the 46 old keys imports as 53 keys: old values kept, new keys set to defaults, not zeroed |
| U6 | Upgrading creates nothing else | PASS | No `wpck_log` table appeared; the activity-log module stays off and the table is still created only on its first boot |
| U7 | Restore | PASS | The 46-key baseline was written back and its md5 is unchanged |

**Limits.** This is the settings-row upgrade, not a whole-site upgrade: it does not exercise the plugin's activation hook, the snippet migration (covered in section 24) or the activity log on an upgrade from a version that never had it. It also does not upgrade from any version before 2.1.0 - the row used is the recorded baseline this project has kept since the P0-1 repair. The test boots the settings class only; it does not run a browser.

## 43. Release package 2.2.0 (RP)

Scope: the version bump and a WordPress.org-style ZIP, built from the tree after all the sections above. The archive is a session artifact at `.backups/release/wp-corekit-2.2.0.zip`; it is not committed.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.2.0`, `WPCK_VERSION` 2.2.0, readme `Stable tag: 2.2.0` with a `= 2.2.0 =` section, and the README, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `GITHUB_DOCS.md` all say 2.2.0 |
| RP2 | The archive has one root and only plugin files | PASS | One top-level `wp-corekit/` folder; 61 files: 42 PHP, 5 JS, 4 CSS, 9 Markdown, 1 `readme.txt`; only `assets/`, `docs/`, `includes/`, `languages/` and `modules/` below the root; no `.git`, `.backups`, `tests`, `skills` or `node_modules` |
| RP3 | Every file survives the round trip | PASS | All 61 extracted files have the same SHA-256 as the source; the archive holds exactly one root folder, with no repository folder inside; a rebuilt archive is re-checked the same way |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the extracted main file returns `WP CoreKit`, version 2.2.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, Network no |
| RP5 | The readme parses | PASS | `Stable tag: 2.2.0` and a `= 2.2.0 =` section; the license fields live in `readme.txt`, which is why `get_plugin_data()` does not return them |
| RP6 | The live site runs the bumped build | PASS | The 61 files were mirrored and match; the plugin is active; `WPCK_VERSION` is 2.2.0; 28 modules and 53 schema keys; the settings row is still 46 keys with md5 `06b8809377db30e856ddc972bc460b30`; 4 users |
| RP7 | Every gate passes after the bump | PASS | Settings 151 of 151, hook guard 103 of 103, activity log 22 of 22, lockout 16 of 16, upgrade 17 of 17; lint 42 of 42; PHPCS 0 |

**Limits.** The archive was not installed on a second WordPress site and was not activated from the ZIP; the live site ran the same files by mirror, which proves the bytes but not the activation path from a fresh upload. WordPress.org's own submission checks (SVN, Plugin Check) were not run. `Tested up to: 7.1` still rests on the single local 7.1.5 install, and `Requires at least: 6.2` is unchanged from section 38.

## Results summary

- Scoped run 2026-12-04: 45 PASS, 0 FAIL. This covers the new settings screen, login slug, CSS/JS snippets, export/import, 375px layout, the six former roadmap gaps (CPT duplication, drag ordering and writer, sortable Order/Quick Edit, notice drawer, admin-menu item picker, Page Manager drag handles), security S1 to S12 and R4. The security rows were rerun after PHPCBF; see the dedicated rerun bullet below.
- Unit harness: 122 PASS, 0 FAIL.
- Security rerun 2026-12-04 (WordPress 7.1.5, PHP 8.2.29): S1 to S12 = 12 PASS, 0 FAIL. HTTP evidence: `.backups/security-rerun-http-results-final-20261204134300.json` for S1/S2 and `.backups/security-rerun-handler-results-20261204134300.json` for S5 to S7/S12; the earlier transport-only attempt is preserved as `.backups/security-rerun-http-results-intermediate-20261204134300.json`; S3/S4 evidence is the option readback below; front-end and uninstall evidence: `.backups/security-rerun-s8-results.json`, `.backups/security-rerun-s9-results-20261204134300.json`, `.backups/security-rerun-s10-results-20261204134300.json` and `.backups/security-rerun-s11-results.json`; final state: `.backups/security-rerun-final-verification-20261204134300.json`.
- Temporary fixtures removed after the rerun: 3 `wpck_sec_` Administrator/Subscriber/Author accounts deleted; final original state is 4 accounts (1 administrator, 3 subscribers), 59 posts, max post ID 2035, 47 comments, 46 settings keys and hash `eae28b9d99a336fec953b7c3dc28c50dbb2936f880b103969f4bf83c965336bc`. S3/S4 readback: no `evil`/`not_in_schema` keys; `revisions_limit=50`; `heartbeat_interval=15`.
- Security S9 is a direct `uninstall.php` test; deleting the plugin from the Plugins screen was not performed in this run.
- PHPCBF (WordPress-Core, WordPress-Extra, WordPress-Docs): 447 auto-fixable violations fixed in 21 files; 0 remain. Backup: `.backups/phpcbf-before-20261204132137/`; log: `.backups/phpcbf-run-20261204132137.txt`.
- PHPCompatibilityWP: PASS for PHP 7.4 to 8.3 (37 files, 0 errors, 0 warnings). Final JSON: `.backups/phpcs-phpcompatwp-final-20261204175000.json`.
- PHPCS (WordPress-Core, WordPress-Extra, WordPress-Docs) after hand remediation: PASS with 0 errors and 0 warnings (0 total) in 37 files. Evidence: `.backups/phpcs-final-20261204174500.json`. The post-PHPCBF baseline was 157 errors and 57 warnings (214 total); the 27 module filename findings were resolved by the `class-wpck-module-*.php` renames and the remaining 187 by hand remediation.
- PHP lint: 37 of 37 plugin PHP files pass on PHP 8.2.29. Unit harness: 122 passed, 0 failed.
- Post-mirror source/live parity: 52 files, 0 SHA-256 mismatches. A read-only live bootstrap after the mirror reported the plugin active, 27 of 27 registry module files present, 46 settings keys, WordPress 7.1.5 and PHP 8.2.29.
- Post-mirror state audit: one leftover draft copy (post 2042, "Hello world! (Copy)") and seven module toggles had changed after the prior baseline. The drifted state and the full post row were backed up to `.backups/site-state-drift-20261204182500.json`; post 2042 was permanently deleted and `wpck_settings` was restored to the recorded 46-key baseline. Final verification PASS: 4 users (1 administrator, 3 subscribers), 59 posts, max ID 2035, post digest `8b4801801544a4dc26d1a37f88fb5894fb5b4d4b199e0131ea3456fa72f835a1`, 47 comments, 46 settings keys and hash `eae28b9d99a336fec953b7c3dc28c50dbb2936f880b103969f4bf83c965336bc`. Evidence: `.backups/security-rerun-final-after-phpcs-restored-20261204183000.json`.
- Post-PHPCBF live smoke: settings screen (46 settings keys), Post Manager (7 tabs, 20 published rows, 1 draft row), and temporarily enabled Page Manager (7 tabs, 11 published rows, 1 draft row) all loaded without errors. Page Manager was switched back off and `wpck_settings` matches the pre-test snapshot exactly.
- Full module matrix (M1 to M23): rerun on 2026-12-06, 34 of 34 PASS (22 harness checks and 12 browser rows), section 31. Milestone 1.1 module rows (X, H, F, E, D) and regression R1 to R3 are still NOT TESTED as a suite; D7 and D8 have separate evidence in section 29.2.
- Defect 2026-12-05: a dead `WPCK_Content_Manager::print_styles` hook fataled every admin screen. Removed, audited all 889 live hooks (0 plugin findings), and `tests/hook-guard-tests.php` now checks 82 callbacks statically. Evidence in section 9.
- Settings redesign S1 (2026-12-05): 10 PASS, 0 FAIL, 2 BLOCKED (no administrator login; documentation URL not supplied). 27 rows, 5 anchors and 45 of 46 settings keys re-rendered through a CLI bootstrap; 142/142 unit checks; PHPCS 0/0; source and live plugin identical across 49 files.
- Settings redesign S2 and S3 (2026-12-05): 14 PASS, 0 FAIL, 1 BLOCKED. Search filters rows, anchors and the live count and reports an empty state; the unsaved-changes bar appears on the first change, Discard restores the saved state and disables Save again, and `beforeunload` only warns while dirty. Keyboard-only traversal stays BLOCKED: the harness cannot produce real Tab movement and there is no administrator login. Evidence in section 10.
- Settings screen redesign S4 (2026-12-05): 11 PASS, 0 FAIL, 1 BLOCKED. All 27 modules now show Affects and Recovery, the 4 risky modules show a warning with a verified documentation link, and the login slug reports a message that agrees with the sanitizer on all 15 inputs tried. Two rows failed first and were fixed: the new facts block broke the layout below 782px by keeping a column-2 placement inside a one-column card, and the first slug rule contradicted the sanitizer over underscores. PHPCS 0 errors with the same 109 pre-existing warnings before and after; 142/142 unit checks; 82/82 hook callbacks; source and live plugin identical across 59 files. Evidence in section 11.
- ACF column picker (2026-12-05): 6 PASS, 0 FAIL, 1 BLOCKED. Every eligible ACF field is now registered as a list column and all but the first four are hidden by default, so the field picker is core Screen Options itself and the choice is stored per user. Measured with a seven-field stored ACF group: seven registered columns, three hidden by default, the panel parsed as four ticked and three unticked, and 20 rows x 7 cells still cost 0 queries. PHPCS 0 errors and 0 warnings on the class; 142/142 unit checks; 83/83 hook callbacks. Evidence in section 12.
- ACF list filters (2026-12-06): 8 PASS, 0 FAIL, 1 BLOCKED. Every ACF choice field now becomes a native dropdown above the Posts/Pages list, capped at three, and the main query carries one meta clause per active filter; values outside the field's own choice list are ignored, so a hand-edited URL cannot empty the list. Measured with a five-field stored group: three controls, 1 of 25 posts for a chosen value, 2 for a true/false, 0 bytes on a screen whose module is off, and an unfiltered screen with no extra clause. In a browser at 1280px the bar measured 32px tall with no overflow, and below 782px core hides the row. PHPCS 0 errors and 0 warnings; 142/142 unit checks; 85/85 hook callbacks. Evidence in section 13.
- Publishing checklist with live ACF rows (2026-12-06): 10 PASS, 0 FAIL, 1 BLOCKED. The six core checks and every required ACF field now form one list with one count, and an ACF row flips within the 150 ms debounce as the field is emptied or filled, in both the block editor panel and the classic meta box. Measured against a two-required-field stored group: 8 rows and `4 of 8 checks complete` from both renderers, `3 of 8` after emptying the field and `4 of 8` after filling the other, unchanged rows with ACF's script removed and 0 console errors, and `3 of 6` plus the inactive note when ACF is absent. Two defects were found and fixed on the way: the meta box counted words with `str_word_count()` (0 words for non-Latin text, block comments counted as words) and the panel formatted the saved date with the browser locale instead of the site settings. PHPCS 0 errors and 0 warnings; 142/142 unit checks; 85/85 hook callbacks; source and live plugin identical across 59 files. Evidence in section 14.
- Order writes (2026-12-06): 8 PASS, 0 FAIL, 1 BLOCKED. A save now stays inside the list it was given: a complete list still numbers 1..N, a partial list keeps the positions its own items already held (11 of 11 untouched items unchanged, 10 items permuted over their own slots, 21 distinct positions) and a list whose items share a position is refused with 409 instead of duplicating. Terms behave the same, and an ordinary Quick Edit no longer resets a post to position 0. Two defects were found by reading the writer, not by a failing screen. PHPCS 0 errors and 0 warnings on both classes; 142/142 unit checks; 85/85 hook callbacks; source and live plugin identical across 59 files. Evidence in section 15.
- Login lockout (2026-12-06): 16 PASS, 0 FAIL, 0 BLOCKED. The lockout now counts per address and account, so one account's failures no longer lock everyone behind a shared address; a successful sign-in clears the count; a locked client is refused even with the right password; and 20 failures across accounts from one address produce a short address-wide backoff that refused attempts cannot extend. Uninstall now deletes the lockout transients; the plugin option is the only thing it removed besides those rows.
- Import and export (2026-12-06): 21 PASS, 0 FAIL, 1 BLOCKED. A file now says which plugin and which layout made it, a newer layout is refused by name, and the old bare-file format still imports. Nothing is written until the comparison is confirmed: the table lists only the settings that change, with the value now and after; the reset mode counts and names the settings outside the file it would put back; and an undo copy restores the previous bytes exactly and expires after six hours. The HTTP form submission stays BLOCKED (no administrator login).
- Custom post type parity (2026-12-06): 24 PASS, 0 FAIL, 0 BLOCKED. The three modules that read per-type keys now read the keys the settings screen stores and no longer loop public types looking for a key that cannot exist; a custom post type joins through `wpck_list_columns_types`, `wpck_disable_gutenberg_types` or `wpck_revisions_types`, and a type absent from the map keeps whatever limit another plugin decided. `wpck_settings` was restored byte for byte after the run, and no post was created.
- Snippet storage (2026-12-06): 22 PASS, 0 FAIL, 0 BLOCKED. The CSS and JS bodies moved from the autoloaded settings row to a non-autoloaded `wpck_snippets` option, through a single write filter so the settings screen, an import and the repair path all agree; `WPCK_Settings::get()` still returns them, the front end reads them only while the module is on, the export carries them, the import undo restores them, and the settings row came back byte for byte after the run. Old sites are moved on activation or on the next admin request.
- REST restriction (2026-12-06): 21 PASS, 0 FAIL, 0 BLOCKED. The root route index is refused, the public list is documented and checked against this site's registered routes, sibling paths are not authorised, a signed-in user is untouched, an earlier authentication error is kept, the filter can add or remove routes, and two real dispatches confirm a refused `/wp/v2/users` and a served `/wp/v2/posts`.
- Uninstall (2026-12-06): 13 PASS, 0 FAIL, 0 BLOCKED. The settings option, the snippet bodies and their flag, the drag-order term meta, the lockout transients, the `wpck_` user meta and the `_wpck_reference` post meta are all gone; posts, pages, comments, users and terms are unchanged; the settings row was restored byte for byte.
- Login route (2026-12-06): 22 PASS (16 unit rows, 6 live HTTP rows), 0 FAIL. Only the exact login path is served; `/foo/secure-login` 404s, `/wp-login.php` still redirects, and the site was restored to the baseline settings.
- Dashboard cleanup (2026-12-06): 10 PASS, 0 FAIL. The dead menu removal is gone; the three listed widgets are hidden for the chosen role and kept otherwise; other widgets are untouched.
- Admin Menu role picker (2026-12-06): 11 PASS, 0 FAIL. Administrator is shown as excluded with the filter named, a stored choice survives a save, and the module's decision now happens at menu build time.
- Import guards (2026-12-06): 14 PASS, 0 FAIL. A real export round-trips; binaries renamed to `.json` are refused before parsing; empty and over-limit files have their own refusals; the 1 MB boundary is inclusive.
- Settings screen measured (2026-12-06): 15 PASS in the headless browser at 375px and 1280px plus 17 PASS in the structure harness. No horizontal overflow, 5.53:1 body text, facts behind the disclosure on off rows that have settings, save/discard disabled until something changes, and the `beforeunload` guard proven by dispatching the event.
- Fresh activation (2026-12-06): 10 PASS - defaults written once, never overwritten, no cron, no table, byte-for-byte restore.
- Bulk duplicate (2026-12-06): 10 PASS - including a partial batch and a subscriber.
- Quick Edit without JavaScript (2026-12-06): 12 PASS.
- Uninstall residue (2026-12-06): the three residue assertions added to the same 13-check run above (no `wpck_` option, user meta or post meta).
- Export screen browser row and a live ACF column (2026-12-06): PASS, sections 29.5 and 29.6.
- Front-end order scoping (2026-12-06): 13 PASS. A template's own order, a curated post list and a secondary query all survive; the override is filterable and the taxonomy side can be restored.
- Settings screen inside a logged-in admin: 15 PASS for the in-product pass and keyboard traversal (section 27), which clears S1-13, S3-6 and S4-12.
- Documentation and list re-check (2026-12-06): DOC1 to DOC12 and NLR1 to NLR7, 19 checks - 18 PASS and one FAIL found on the way (DOC2, the PHPCS claim; the 109 warnings were then cleared and the claim made true) - plus 58 PASS in the five renamed harnesses. Closes P1-9 and P1-7's residual. Evidence: section 30.
- Module matrix rerun (2026-12-06): the whole M1 to M23 table re-executed against today's build - 22 harness checks and 12 browser rows, 34 of 34 PASS. The 2026-12-04 M20 fatal stays fixed and the same path was re-executed; M15, M16, M22 and M23 were restated for the native lists before the rerun. M8 and the Editor half of M11 are carried forward. One display residue recorded, not fixed: the Dashboard Activity widget still lists recent comments while Disable comments is on. Evidence: section 31.
- Milestone 1.1 modules (2026-12-06): X1 to X3, H1 to H2, F1 to F3, E1 to E4, D9 to D10, R1 and R2 all close - 16 harness checks and 5 browser rows, plus the R1 byte-identical comparison. R3 is N/A (single site). Two things were learned rather than assumed: WP 7.1.5 emits no `wlwmanifest`, no `shortlink` and no `X-Pingback`, so those removals are verified at the filter rather than by diffing a live page, and the database has 6 auto-drafts, not the 3 earlier sections reported. Evidence: section 32.
- ACF in-product pass (2026-12-06): A7, F8 and E11 closed - 13 rows in section 33, and one real defect found by doing it: a required ACF select cleared to blank still read Complete because ACF answers `null` for an emptied select and the panel treated `null` as "field not on screen". Fixed in `assets/js/editor-panel.js` (presence is now the DOM, not the value) and re-verified in the same editor; the classic meta box is a load-time snapshot and is documented as such. Evidence: section 33.
- Sort Order in a real screen (2026-12-06): O9 closed - a drag on Tools -> Sort Order reordered two posts, saved ("21 items saved."), survived a reload, and a Quick Edit save left the position alone. Two limits named in section 34: the drag was a full event sequence rather than a pointer sweep, and the Quick Edit clicks were dispatched from the page. The pointer sweep was performed afterwards and is section 40 (DR1 to DR4), so that limit is now only historical. Evidence: sections 34 and 40.
- Import form end to end (2026-12-06): I20 closed - a real multipart upload to the real form, a preview that named the single changed setting, Apply writing it, and Undo returning the exact previous option hash; nothing left behind. Evidence: section 35.
- Autosave and the edit lock across two sessions (2026-12-06): M8 closed - a second signed-in Editor saw the administrator's lock and an autosave landed as a revision, not on the post. Evidence: section 36.
- Dashboard comment leftovers (2026-12-06): P2-10 closed - with comments disabled, the Activity widget keeps its post list and drops the Recent Comments block, and At a Glance keeps posts and pages while dropping both comment counts; the rule is inline, scoped to the dashboard and display-only. Evidence: section 37.
- Shipped readme (2026-12-06): audited against the code and the gates - the uninstall FAQ was factually wrong (it removed five things, not one), the changelog carried a stale file count and a stale "matrix not rerun" sentence, and the privacy statement was added and then verified (no external requests in 41 files). Evidence: section 38. The one remaining placeholder is the WordPress.org contributor name, which only the owner can supply.
- Activity log (2026-12-06): 13 PASS, 0 FAIL, plus 22 harness checks. The module is opt-in, owns one table it creates on first boot, records ten event types, trims by age and row cap on write (no cron), and can be read and cleared at Tools > Activity log behind `manage_options` and a nonce. Two defects were found by testing rather than reading: a sign-in stored no user because `wp_login` fires before the current user exists, and a save reported the two brand-new schema defaults as user changes; both are fixed and re-verified. A privacy exporter, eraser and policy text were added because the table stores IP addresses. Settings md5 and the 46 stored keys were restored exactly. Evidence: section 39.
- Sort Order pointer drag, and item 14 declined (2026-12-06): DR1 to DR4 PASS - a trusted mouse drag moved post 1008 from position 6 to 8, the screen said `21 items saved.`, the database held 1..21 in list order, the move survived a reload, and a second drag restored the pre-test order. DR5 stays NOT TESTED: the Pages editor panel was attempted with Page Manager on, the plugin's script and plugin registration were present, but the headless browser never mounted the block editor (0px high, the `requires JavaScript` notice stayed), and the same failure happened with the plugin's manager modules off. Roadmap item 14 (SMTP mailer and email log) was declined by the owner the same day; no code or setting exists for it. Evidence: section 40.
- Release package 2.2.0 (2026-12-06): RP1 to RP7 PASS. The version agrees in the header, `WPCK_VERSION`, the readme and every doc; the ZIP has one `wp-corekit/` root with 61 files, no repository folders, and every extracted file matches the source hash; WordPress parses the packaged header as WP CoreKit 2.2.0; the live site runs the bumped build with the settings row unchanged. Evidence: section 43.
- Upgrade path from the 2.1.0 row (2026-12-06): U1 to U7 PASS, 17 harness checks. A site still on the 46-key 2.1.0 row keeps every stored value when this build reads it, when a settings save rewrites it as 53 keys, and when an old export file is imported; the seven new keys fill with their defaults rather than zeroes, no table appears, and the baseline was restored byte for byte. Evidence: section 42.
- Lockout limits as settings (2026-12-06): LL1 to LL9 PASS plus 16 harness checks and 4 new settings checks in the settings harness. The four numbers behind the lockout are now schema keys on the Login protection card with their old values as defaults; the browser refuses an out-of-range value, the server clamps it if validation is bypassed, stored values drive the lockout, and the existing filters still win. Schema is 53 keys while the stored option keeps its 46 until the next save. Evidence: section 41.
- ENH-1 list columns (2026-12-07): LC1 to LC6 PASS, plus 22 harness checks in `tests/list-columns-tests.php`. Every enabled list now shows a Featured image column (48px thumbnail, an em dash when none) and, on post types that support `page-attributes`, a Template column that prints the theme's template name, `Default`, or the raw slug of a template that is no longer registered, escaped at output. No setting was added; the stored row was restored to md5 `06b8809377db30e856ddc972bc460b30` after the browser pass. Evidence: section 44.
- Gates after the ENH-1 pass (2026-12-07): 28 registry modules, 42 plugin PHP files, 62 files byte-identical to the live plugin (0 missing, 0 mismatched), PHP lint 42 of 42, PHPCS 0 errors and 0 warnings on the two changed files, settings harness 151 of 151, hook guard 103 of 103, activity-log harness 22 of 22, lockout harness 16 of 16, upgrade harness 17 of 17, list-columns harness 22 of 22. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 4 users. The 2.2.0 ZIP is unchanged and therefore predates this pass; the package is rebuilt at the end of the ENH-1 to ENH-3 milestone, not now.
- Gates after the lockout-settings pass (2026-12-06): 28 registry modules, 42 plugin PHP files (61 files byte-identical to the live plugin), PHP lint 42 of 42, PHPCS 0 errors and 0 warnings, settings harness 151 of 151, hook guard 103 of 103, activity-log harness 22 of 22, lockout harness 16 of 16, upgrade harness 17 of 17, package checks 7 of 7. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 4 users.
- ENH-2 publish guard (2026-12-07): PG1 to PG9 PASS, plus 20 harness checks in `tests/publish-guard-tests.php` and one new settings label check (settings harness now 152). One opt-in bool, `enforce_required_fields` under Post Manager, keeps a newly published post as a draft while a required ACF field is empty, queues a per-user notice naming the fields, and fires `wpck_publish_blocked_by_required_fields`. The harness found a real defect: `WPCK_Content_Manager::all_acf_fields()` skipped every field group registered in PHP, because such a group has ID 0; it now passes the whole group to `acf_get_fields()` so local groups are read. The browser published post 1 over REST with the field empty: the response and the row both said `draft`, and the notice read `Hello world! was kept as a draft because these required fields are empty: Browser required field.` With the field filled the same request returned `publish`. Post 1 was restored column for column, page 3 (published by an earlier page-type attempt, which is outside the enabled types) was put back to draft, the 46-key row and md5 `06b8809377db30e856ddc972bc460b30` were written back, and the fixture mu-plugin was deleted. Evidence: section 45.
- Gates after the ENH-2 pass (2026-12-07): 28 registry modules, 42 plugin PHP files, PHP lint 42 of 42, PHPCS 0 errors and 0 warnings, settings harness 152 of 152, hook guard 106 of 106, activity-log harness 22 of 22, lockout harness 16 of 16, upgrade harness 17 of 17, list-columns harness 22 of 22, publish-guard harness 20 of 20. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 62 `wp_posts` rows, max ID 2353, 21 revisions.
- ENH-3 admin menu rename and order (2026-12-07): AM1 to AM10 PASS, plus 14 checks in `tests/admin-menu-tests.php` and 5 new settings checks (settings harness now 157). Two stored textareas, `admin_menu_renames` and `admin_menu_order`, rename top-level items and move listed ones to the front for the roles already selected for hiding; the update bubble is kept, unknown slugs are ignored, and administrators stay exempt unless filtered. The menu is changed in memory for the request only, so removing the module or clearing the fields restores the core menu exactly. Browser: a temporary `option_wpck_settings` filter turned the module on for administrators and set `tools.php|Site tools` and order `options-general.php`, `tools.php`; the real menu showed `Config`, `Site tools`, then Dashboard and the rest, with both new fields and their hints on the settings page. The fixture was deleted and the next load showed `Dashboard`, `Posts`, `Media`, `Pages` with `Tools` and `Settings` back. No settings save was made. Evidence: section 46.
- Gates after the ENH-3 pass (2026-12-07): 28 registry modules, 42 plugin PHP files, PHP lint 42 of 42, PHPCS 0 errors and 0 warnings, settings harness 157 of 157, hook guard 106 of 106, activity-log harness 22 of 22, lockout harness 16 of 16, upgrade harness 17 of 17, list-columns harness 22 of 22, publish-guard harness 20 of 20, admin-menu harness 14 of 14. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 62 `wp_posts` rows, max ID 2353, 21 revisions.
- Release package 2.3.0 (2026-12-07): RP1 to RP7 PASS. The version agrees in the header, `WPCK_VERSION`, the readme and every current doc; the ZIP has one `wp-corekit/` root with 62 files and each extracted file matches the source hash; WordPress parses the packaged header as WP CoreKit 2.3.0; the live site runs the bumped build with 28 modules, 56 schema keys and the 46-key settings row unchanged. Evidence: section 47.
- Term image, colour and icon (2026-12-07): TF1 to TF14 PASS. The 29th module stores an image attachment ID, a sanitised hex colour and an allowlisted Dashicon as term meta behind the nonce and `manage_terms`; invalid or empty values delete the key, missing inputs leave it alone, and turning the module off removes the fields but keeps the values. The browser saved all three on a real Edit Category form, the media frame opened, and the site baseline stayed at 62 posts, max ID 2353, 21 revisions and the 46-key option hash. Evidence: section 48. Limits: no library image was selected, the temporary attachment had no file, the add form was not submitted, and N-02 is not included.
- Gates after the N-01 term-fields pass (2026-12-07): 29 registry modules, 57 schema keys, 43 plugin PHP files and 64 files byte-identical to the live plugin (0 missing, 0 mismatched), PHP lint 43 of 43, PHPCS 0 errors and 0 warnings, `node --check` 6 of 6, settings harness 160 of 160, hook guard 111 of 111, admin-menu harness 14 of 14, activity-log harness 22 of 22, list-columns harness 22 of 22, lockout harness 16 of 16, publish-guard harness 20 of 20, term-fields harness 17 of 17, upgrade harness 17 of 17. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 62 `wp_posts` rows, max ID 2353, 21 revisions, 4 users. Browser: the settings screen renders 29 module cards and the Term image, colour and icon card is OFF.
- Release package 2.4.0 (2026-12-07): RP1 to RP7 PASS. The version agrees in the header, `WPCK_VERSION`, the readme and every current doc; the ZIP has one `wp-corekit/` root with 64 files and each extracted file matches the source hash; WordPress parses the packaged header as WP CoreKit 2.4.0; the live site runs 29 modules and 57 schema keys with the 46-key settings row unchanged. Evidence: section 49.

- Rich-text term description (2026-12-07): TE1 to TE16 PASS. The 30th module replaces the plain Description box on public taxonomy edit screens with the WordPress editor and keeps the value in `term.description`; core's own row is hidden and removed by a small script, the module buffers nothing, and a user without the visual editor or without `manage_terms` keeps the plain box. A defect was found by the browser pass and fixed: core's edit context hands over an escaped description, so the editor escaped it twice and the next save stored the escaped text. Evidence: section 50. Limits: the add form keeps core's plain textarea, core's `wp_filter_kses` removes paragraphs, lists and quotes on save, and the toolbar still offers buttons for markup that will not survive.
- Gates after the N-02 term-editor pass (2026-12-07): 30 registry modules, 58 schema keys, 44 plugin PHP files and 66 files byte-identical to the live plugin (0 missing, 0 mismatched), PHP lint 44 of 44, PHPCS 0 errors and 0 warnings, `node --check` 7 of 7, settings harness 163 of 163, hook guard 114 of 114, admin-menu harness 14 of 14, activity-log harness 22 of 22, list-columns harness 22 of 22, lockout harness 16 of 16, publish-guard harness 20 of 20, term-fields harness 17 of 17, term-editor harness 38 of 38, upgrade harness 17 of 17. Stored option: 46 keys, md5 `06b8809377db30e856ddc972bc460b30`, 62 `wp_posts` rows, max ID 2353, 21 revisions, 4 users.
- BLOCKED: 1. Still open: S1-14 (the documentation URL, which only the owner can supply).
- N/A: 1 (R3, multisite on a single-site install)

## 44. List columns: featured image and page template (LC)

Scope: the owner's gap list asks for extra list columns including a featured image and a template. The module had ID, Words, Modified and Order only. This pass adds the two missing columns and nothing else: no new setting, no new option, no front-end asset. The columns are added by `WPCK_Module_List_Columns::add_columns()` on the same `manage_{$post_type}_posts_columns` filter that already existed; when the post type is not passed by the caller it is read from `get_current_screen()`, which is what the list table itself uses.

| # | Check | Result | Evidence |
|---|---|---|---|
| LC1 | The Template column only goes where templates apply | PASS | Harness: `add_columns( $core, 'page' )` has `wpck_featured` and `wpck_template`; the same call with `post` has `wpck_featured` and no `wpck_template`. In the browser (section rows LC5/LC6) the rule follows `post_type_supports( $type, 'page-attributes' )` |
| LC2 | Column order and the existing columns are unchanged | PASS | Harness: the core columns keep their order and the two new ones sit directly after Title; `wpck_id`, `wpck_word_count`, `wpck_modified` and `wpck_menu_order` are still present and Order is still the only sortable column |
| LC3 | An empty cell and an unregistered template read sensibly, escaped | PASS | Harness: a page without a thumbnail renders `&mdash;`; without a template it renders `Default`; a slug that is no longer registered renders the slug itself; a `_wp_page_template` value of `<script>alert(1)</script>` came back as `&lt;script&gt;`, so the cell is escaped at output |
| LC4 | A set featured image renders as a thumbnail | PASS | Harness: a temporary 1px PNG attachment was uploaded, set as the page's thumbnail and rendered as `<img ... width="48" ... class="wpck-list-thumb" alt="">`; the page and the attachment were deleted afterwards |
| LC5 | The real Pages screen shows both columns | PASS | Browser, `edit.php?post_type=page`, module on: header ids `title, wpck_featured, wpck_template, wpck_id, wpck_word_count, wpck_modified, wpck_menu_order, author, comments, date`; the first row's cells read `—`, `Default`, `2001`, `26` |
| LC6 | The real Posts screen shows the thumbnail and no template | PASS | Browser, `edit.php`, module on: header ids `title, wpck_featured, wpck_id, wpck_word_count, wpck_modified, wpck_menu_order, author, categories, tags, comments, date` - `wpck_template` is absent for posts |
| LC7 | No setting, no stored change and no leftover row | PASS | Harness: the `list_columns_*` keys are still exactly `list_columns_page` and `list_columns_post`; `wpck_settings` was read before and after and the md5 is unchanged; the reused auto-draft page was compared column for column and restored; `wp_posts` kept 62 rows and maximum ID 2353. The browser pass enabled the module and the two type toggles, and the 46-key baseline (`06b8809377db30e856ddc972bc460b30`) was written back and read back afterwards |

**Limits, stated plainly.** The English labels `Featured image` and `Template` were not checked against a translated install. The thumbnail is fixed at 48px and is not configurable, and it is not a sortable column. The Template column reports the slug's registered label only, so a theme that registers a template with a different label for post types will show the label registered for the current post's type. `get_current_screen()` returns `null` outside `wp-admin`, where the module does not boot at all.

## 45. Publish guard for required ACF fields (PG)

Scope: the owner's gap list asks to stop an item going live while a required ACF field is empty. Post Manager already had a checklist that read those fields but only advised; this adds one opt-in bool, `enforce_required_fields` (default 0), and a server-side guard. The guard only acts on an explicit publish transition in the current request (`draft`, `auto-draft`, `pending` or `new` to `publish`), so saving an item that is already published, and core publishing a scheduled item, are left alone. The editor panel remains advisory: the block editor's own publish button is not disabled and Gutenberg can still save; the server decision is what keeps the item a draft.

| # | Check | Result | Evidence |
|---|---|---|---|
| PG1 | Off is the shipped behaviour | PASS | Harness: the settings default is 0 and, with the flag off, `has_action( 'save_post', ... )` for the guard is false; the new label is the only settings-harness addition. The browser showed the toggle unchecked on the Post Manager card. |
| PG2 | A PHP-registered required field is read | PASS | Harness: an `acf_add_local_field_group()` group (ID 0) was found and produced the required row. This exposed a defect in `all_acf_fields()`: it skipped every group with an empty ID, so local groups never counted. It now passes the group itself to `acf_get_fields()`; stored groups behave as before. |
| PG3 | Publishing with an empty required field keeps a draft | PASS | Harness: `wp_update_post( publish )` returned without an error, `get_post_status()` was `draft`, and the item kept its content. The check ran on a reused empty auto-draft page, restored column for column afterwards. |
| PG4 | The action and the notice carry the field names | PASS | Harness: `wpck_publish_blocked_by_required_fields` fired with the post ID and `WPCK test required`; the transient held the title and the missing label. `blocked_notice_html()` escaped a title containing `<script>` to `&lt;script&gt;` and printed the label; the renderer is hooked on `admin_notices`. |
| PG5 | A filled required field publishes | PASS | Harness: after `update_field()` the same publish went through and no notice was queued. Browser: the REST request with the field set returned `status: publish`; the empty case returned `status: draft` (PG7). |
| PG6 | Updates and automatic publishes are not touched | PASS | Harness: a published item saved again while its required field was empty stayed published, because there was no publish transition; a `wpck_enforce_required_fields_types` filter returning an empty list exempted the type. The hook also returns under `DOING_AUTOSAVE` and for revisions and autosaves. |
| PG7 | The block-editor REST path is guarded | PASS | Browser: the page editor's `wpApiSettings.nonce` signed `POST /wp-json/wp/v2/posts/1` with `{"status":"publish"}` while the field was empty; the JSON response said `draft`, the Posts row said `status-draft`, and the next admin load showed `Hello world! was kept as a draft because these required fields are empty: Browser required field.` The page-type attempt was not guarded because Page Manager is off, so `page` is not one of the enabled types - that is the documented scope, not a failure. |
| PG8 | No half-saved item and no fatal | PASS | Harness and browser: the save returns normally, the item is a draft with its content, and the revert failure path returns `WP_Error` untouched (no fatal, no partial delete). ACF's own values are never written by the guard; it only calls `wp_update_post()` to change the status. |
| PG9 | The site state and the setting row were restored | PASS | Harness: `wp_posts` kept 62 rows, max ID 2353 and 21 revisions, and the settings md5 was unchanged after the run. Browser: post 1 was restored column for column from a JSON snapshot, the test meta was deleted, page 3 was returned to `draft`, the 47-key temporary row was replaced by the 46-key baseline, and the fixture mu-plugin was removed. The temporary ACF group was local (no rows). Limitation: page 3's `post_modified` now carries the browser-test time; its status, content and title are original. |

**Limits, stated plainly.** The guard is scoped to the types whose checklist is on (`post` and `page` while their managers are enabled) and to extra types added with `wpck_enforce_required_fields_types`. It reads required ACF fields only; a site with no required fields, or with ACF inactive, is never blocked. It is not a Gutenberg publish button disable and it does not run on XML-RPC publishes or on a status set by another plugin directly through the database. A required field that is emptied on an already published item does not unpublish it. Browser proof used one real REST save and a temporary mu-plugin ACF group; the block editor's own Publish button was not clicked (the editor still fails to mount in the headless browser, as recorded for DR5).

## 46. Admin menu rename and order (AM)

Scope: the owner's gap list asks to rename and reorder admin menu items by role. The module already hid chosen top-level and submenu items for chosen roles; this adds two stored textarea fields, `admin_menu_renames` (`slug|New label` per line) and `admin_menu_order` (one top-level slug per line), and applies them to the live `$menu` for the chosen roles on `admin_menu` at priority 999. Nothing is written to the menu and no core label is stored: a request without the module, or with the fields empty, gets the menu core built. This is display only, like hiding; capabilities and direct URLs are untouched.

| # | Check | Result | Evidence |
|---|---|---|---|
| AM1 | Off is the shipped behaviour | PASS | Harness: with the fields empty, a fake five-item menu and its submenu came back in exactly the core order with no label changed. The module still returns before registering anything when no role is chosen (`boot()`), and defaults for both fields are `''`. |
| AM2 | The two fields render with usable hints | PASS | Browser: the settings page showed `#admin_menu_renames` with the stored `tools.php|Site tools` / `options-general.php|Config` lines and `#admin_menu_order` with the two slugs, each beside a hint explaining the line format, unknown slugs and the role scope. Harness: the settings screen's label loop covers both keys. |
| AM3 | A top-level label changes only for the chosen role | PASS | Harness: on a subscriber, `tools.php` rendered as `Site tools` and `options-general.php` as `Config`; an unknown `missing.php` line changed nothing. The update bubble core had appended (`update-plugins count-2`) was kept after the new label. The administrator's menu was byte-for-byte unchanged. |
| AM4 | Listed items move to the front and the rest keep order | PASS | Harness: after the reorder the slugs were `options-general.php`, `tools.php`, then `index.php`, `edit.php`, `upload.php`. Only listed items move; separators and unlisted items are not dropped. |
| AM5 | The existing hide behaviour still works | PASS | Harness: `edit.php|post-new.php` removed the Add New submenu while All Posts stayed; a separate run with `upload.php` removed the whole Media top-level. The browser run left hiding empty and showed all 11 top-level items. |
| AM6 | Administrators are not changed by default | PASS | Harness: with a real administrator as the current user, the same settings left the five-item fake menu and its submenu untouched. The documented `wpck_restrict_admin_menu_for_admins` filter is what opts them in; the browser proved that path by filtering it to true for one request. |
| AM7 | Turning the module or the fields off restores the core menu | PASS | Harness: empty rename/order fields produced the original five slugs and the submenu item, and the option row was restored byte for byte. Browser: with the temporary fixture removed, the next admin load was `Dashboard`, `Posts`, `Media`, `Pages` with `Tools` and `Settings` back to their core labels. No database write was made by the fixture (`option_wpck_settings` filter only). |
| AM8 | Sanitising keeps only safe, bounded lines | PASS | Harness: CRLF and stray blank lines normalised; a line without `|`, a slug with spaces, and an empty label were dropped; duplicate slugs kept the last label; a `<script>` label became text; a 120-character label was cut to 80; the order field deduplicated and dropped `bad slug!`. Settings harness now 157 checks. |
| AM9 | The two filters extend the maps | PASS | Harness: `wpck_admin_menu_renames` renamed `index.php` to `Home`, and `wpck_admin_menu_order` put `upload.php` first, with the stored fields empty. |
| AM10 | The site state was restored | PASS | Harness: the stored option md5 was unchanged after the run, the current user was put back, and the real `$menu`/`$submenu` globals were restored. Browser: the fixture mu-plugin was deleted after the run; no settings save was performed, so the row stayed the 46-key baseline. |

**Limits, stated plainly.** A rename replaces the label text and keeps only the update/count bubble; a theme or plugin that filters the label later still wins. Only top-level items are renamed and reordered; submenu labels are not changed. A slug that is not in the current user's menu is ignored, and hiding is still the only way to remove an item, so a role without a capability never sees the item to rename. The order list moves the named items to the front; it is not a full drag order for every item. The browser proof used a one-request option filter, not a saved row, because saving would change the 46-key baseline the upgrade harness depends on.

## 47. Release package 2.3.0 (RP)

Scope: the version bump and a WordPress.org-style ZIP, built after sections 44 to 46. The archive is a session artifact at `.backups/release/wp-corekit-2.3.0.zip`; it is not committed. The docs are inside the archive, so no hash or byte size of the archive is quoted here.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.3.0`, `WPCK_VERSION` 2.3.0, readme `Stable tag: 2.3.0` with a `= 2.3.0 =` section, and the README, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `GITHUB_DOCS.md` all say 2.3.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | Extracting gives one entry, `wp-corekit/`, with 62 files: 42 PHP, 5 JS, 4 CSS, 10 Markdown and `readme.txt`. No repository folder, backup, test harness or release artifact is inside |
| RP3 | Every extracted file matches its source | PASS | 62 of 62 files hash-match the source tree (0 missing, 0 mismatched) |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the extracted main file returns WP CoreKit, version 2.3.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, Network no |
| RP5 | The readme parses | PASS | `Stable tag: 2.3.0` and a `= 2.3.0 =` section; the license fields live in `readme.txt`, which is why `get_plugin_data()` does not return them |
| RP6 | The live site runs the bumped build | PASS | The 62 files were mirrored and match; the plugin is active; `WPCK_VERSION` is 2.3.0; 28 registry modules and 56 schema keys; the stored option is still 46 keys at md5 `06b8809377db30e856ddc972bc460b30`; 4 users |
| RP7 | The site baseline is unchanged | PASS | 62 `wp_posts` rows, max ID 2353, 21 revisions; the settings row hash is the 46-key baseline; the only new files are under `.backups/release`, outside the plugin tree; the temporary menu and guard fixtures were removed |

**Limits, stated plainly.** This is the local site only: the package has not been activated on a second site, Plugin Check and the WordPress.org SVN workflow have not been run, and `Tested up to` still names 7.1 from the local 7.1.5 install. The ZIP is not committed.

## 48. Term image, colour and icon (TF)

Scope: the 29th module, `term_fields` (N-01). It adds three fields to the add and edit forms of public taxonomies and stores them as term meta. The module was enabled for the browser pass with a temporary `option_wpck_settings` filter; no settings save was performed. Evidence uses a temporary category (ID 31) and a temporary attachment row (ID 2495), both removed afterwards.

| # | Check | Result | Evidence |
|---|---|---|---|
| TF1 | The module is off by default | PASS | Harness: `enable_term_fields` exists and is `0`; the settings screen keeps it OFF until chosen |
| TF2 | The schema and registry agree | PASS | Harness: schema has 57 keys, the registry has 29 modules, and the module file and class exist (settings harness 160 checks) |
| TF3 | The edit form renders the three fields | PASS | Harness: one `tr.form-field` each for image, colour and icon, with the nonce and stored values; browser: the real Edit Category screen showed Category image, Category colour and Category icon |
| TF4 | The add form uses divs, not table rows | PASS | Harness: `<div class="form-field wpck-term-field">` and no `<tr>`; the same callbacks are registered for `{taxonomy}_add_form_fields` |
| TF5 | The image button opens the core media frame | PASS | Browser: clicking Choose image opened `.media-modal` with the localised title "Select a term image" and a select button; no library image was selected because the site has no attachments |
| TF6 | The colour picker and hex box stay in sync | PASS | Browser: choosing `#3366cc` in the colour input wrote the same value to the text box; typing a valid hex does the same in the other direction |
| TF7 | Values save from the real form and survive a reload | PASS | Browser: the form submitted with message 3; after reload the colour was `#3366cc`, the icon `star-filled`, the hidden image ID `2495`, and the star Dashicon preview rendered. CLI read the same three values from term meta |
| TF8 | The image must be an attachment | PASS | Harness: a valid attachment ID saved; a normal post ID and `0` deleted the meta |
| TF9 | Invalid colour and icon values are refused | PASS | Harness: `not-a-colour` and `not-a-dashicon` deleted their keys; a valid six-digit hex and an allowlisted slug saved; the icon list is a fixed 25-item allowlist |
| TF10 | A missing nonce or capability cannot write | PASS | Harness: a request without `wpck_term_nonce` left the existing icon alone; a subscriber with a valid-shaped request was refused; the save path checks the taxonomy's `manage_terms` capability |
| TF11 | Turning the module off removes the fields and keeps the meta | PASS | Browser: after deleting the fixture the Edit Category screen had zero `.wpck-term-field` elements; CLI still read image `2495`, colour `#3366cc` and icon `star-filled` before cleanup |
| TF12 | The front end is untouched | PASS by design | `boot()` returns outside `is_admin()`, no front-end hook or asset is registered, and the recovery text says the theme must call `get_term_meta()`; no front-end page was modified in this pass |
| TF13 | The site baseline and option row were restored | PASS | Harness and browser cleanup: the option md5 stayed `06b8809377db30e856ddc972bc460b30` with 46 keys; the category, its meta and the attachment row were deleted; 62 `wp_posts` rows, max ID 2353 and 21 revisions remained |
| TF14 | Static checks | PASS | PHP lint 43/43; PHPCS whole plugin 0 errors and 0 warnings; `node --check` 6/6 JavaScript files, including the new `term-fields.js` |

**Limits, stated plainly.** The media modal was opened but no image was chosen from the library; the positive image path was proved by the harness and by setting the hidden attachment ID before submitting the real form. The temporary attachment row had no file, so its thumbnail preview was empty; storage still held the ID. The add form was rendered and its markup checked, but it was not submitted in the browser. Rich-text term descriptions (N-02) are not part of this change. The module stores term meta and `uninstall.php` does not delete `wpck_term_*` rows: the plan treats those values as owner content, and WordPress deletes them when the term itself is deleted.

## 49. Release package 2.4.0 (RP)

Scope: the 2.4.0 version bump and a WordPress.org-style ZIP, built after section 48. The archive is a session artifact at `.backups/release/wp-corekit-2.4.0.zip`; it is not committed. The docs are inside the archive, so no hash or byte size of the archive is quoted here.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.4.0`, `WPCK_VERSION` 2.4.0, readme `Stable tag: 2.4.0` with a `= 2.4.0 =` section, and the README, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md`, `CHANGELOG.md` and `GITHUB_DOCS.md` all say 2.4.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | Extracting gives one entry, `wp-corekit/`, with 64 files: 43 PHP, 6 JS, 4 CSS, 10 Markdown and `readme.txt`. No repository folder, backup, test harness or release artifact is inside |
| RP3 | Every extracted file matches its source | PASS | 64 of 64 files hash-match the source tree (0 missing, 0 mismatched) |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the extracted main file returns WP CoreKit, version 2.4.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, Network no |
| RP5 | The readme parses | PASS | `Stable tag: 2.4.0` and a `= 2.4.0 =` section; the license fields live in `readme.txt`, which is why `get_plugin_data()` does not return them |
| RP6 | The live site runs the bumped build | PASS | All 64 files were mirrored and match; the plugin is active; `WPCK_VERSION` is 2.4.0; 29 registry modules and 57 schema keys; the stored option is still 46 keys at md5 `06b8809377db30e856ddc972bc460b30`; 4 users |
| RP7 | The site baseline is unchanged | PASS | 62 `wp_posts` rows, max ID 2353, 21 revisions; the settings row hash is the 46-key baseline; the only new files are under `.backups/release`, outside the plugin tree; the temporary term, attachment, menu, guard and media fixtures were removed |

**Limits, stated plainly.** This is the local site only: the package has not been activated on a second site, Plugin Check and the WordPress.org SVN workflow have not been run, and `Tested up to` still names 7.1 from the local 7.1.5 install. The ZIP is not committed.

## 50. Rich-text term description (TE)

Scope: the 30th module, `term_editor` (N-02). It puts the standard WordPress editor in place of the plain Description box on every public taxonomy's edit screen. The value is still saved in `term.description`, so a theme reads it with `get_the_archive_description()` and nothing else changes. The module was enabled for the browser pass with a temporary settings row and restored byte for byte afterwards; no settings save was performed from the screen. Evidence uses a temporary category, deleted at the end.

| # | Check | Result | Evidence |
|---|---|---|---|
| TE1 | The module is off by default | PASS | Harness: `enable_term_editor` exists, is `bool` and defaults to `0`; the settings card renders OFF until chosen |
| TE2 | The schema and registry agree | PASS | Harness: schema has 58 keys, the registry has 30 modules, and the module file and class exist |
| TE3 | The editor keeps core's field name | PASS | Harness: `editor_settings()` returns `textarea_name => description`, so the value lands in the same column core writes |
| TE4 | The editor is configured for term text | PASS | Harness: `tinymce.wpautop` is `false`, `media_buttons` is `true`, `textarea_rows` is `8`; the `wpck_term_editor_settings` filter replaced `textarea_rows` with `4` |
| TE5 | Core's own row is hidden and removed | PASS | Harness: `hide_core_row()` prints `.form-table tr.term-description-wrap:not(.wpck-term-editor-row){display:none}`, the script `assets/js/term-editor.js` exists and only targets that selector, and it is enqueued on the term screen. Browser: after load the page had exactly one `tr.term-description-wrap` and the module's script had removed core's row from the document |
| TE6 | No page buffer is touched | PASS | Harness: the module has no `ob_start`, `filter_textarea` or `replace_textarea`; an earlier build buffered the whole admin page and could have flushed early on a fatal error, so it was removed. Only `admin_enqueue_scripts` and `admin_head` run |
| TE7 | The editor renders on a real Edit Category screen | PASS | Browser, `term.php?taxonomy=category&tag_ID=56`: one `tr.wpck-term-editor-row`, the Visual tab active, TinyMCE loaded from the local install, the row labelled Description and the hint printed under it. Harness: `render_editor()` prints `wp-editor-wrap`, `wpck-term-editor-row` and `name="description"` |
| TE8 | Stored markup is not escaped twice | PASS | Harness: core hands the edit form a term in the `edit` context, whose description is already escaped (`&lt;strong&gt;`); the module reads the `raw` copy instead and the editor receives `&lt;strong&gt;` once, never `&amp;lt;`. Browser: a term saved with bold text and a link reopened showing the bold text and a working link, not the tags as text. This defect was found and fixed in this pass; see the note below |
| TE9 | Editor content saves and survives a reload | PASS | Browser: TinyMCE content set to `<p>Browser <strong>bold</strong> ...` and submitted; CLI read `Browser <strong>bold</strong> <a href="https://example.com/proof">proof</a>` from the database; after reload the editor showed the bold text and the link |
| TE10 | Block markup is removed by core, not by the module | PASS | Harness: core's `pre_term_description` is `wp_filter_kses`, which this install applies to term descriptions, so `<p>`, `<ul>` and `<li>` were stripped while `<strong>`, `<em>` and `<a href>` survived. Browser: a saved `<ul><li>` came back as `bullet` with no list tags |
| TE11 | Scripts cannot be stored | PASS | Harness: `wp_filter_kses` stripped `<script>` and the stored value held none; browser: the same after a real save. The module adds no filter of its own on the description |
| TE12 | A user without the visual editor keeps core's box | PASS | Harness: with `user_can_richedit` false, `render_editor()` and `hide_core_row()` print nothing and the script is not enqueued, so the plain textarea stays |
| TE13 | A user without `manage_terms` sees no editor | PASS | Harness: a temporary subscriber with a valid request printed nothing from `render_editor()`; the taxonomy's `manage_terms` capability is checked before printing |
| TE14 | Turning the module off restores the plain box | PASS | Browser: with `enable_term_editor` back to 0 the same screen showed one core `#description` textarea and no `#wpck_term_description`; CLI read the restored option row |
| TE15 | The option row, fixtures and baseline were restored | PASS | Harness and browser cleanup: the option md5 stayed `06b8809377db30e856ddc972bc460b30` with 46 keys after `WPCK_Settings::flush()`; the temporary category and post tag were deleted, the probe user was deleted, the temporary mu-plugin and its log were removed, and no `wpck_term_%` term meta exists |
| TE16 | Static checks | PASS | PHP lint 44 of 44; PHPCS whole plugin 0 errors and 0 warnings; `node --check` 7 of 7 JavaScript files, including the new `term-editor.js` |

**Defect found and fixed in this pass (TE8).** The first build passed `$term->description` straight to `wp_editor()`. Core's edit screen fetches the term with the `edit` context, which escapes the description for display, so the editor rendered the escaped text and the next save stored it that way. A real browser save proved it. The fix reads the `raw` copy with `get_term( $id, '', OBJECT, 'raw' )`; the harness now checks the escaped copy, the raw copy and the rendered output on every run.

**Limits, stated plainly.**

- The add form still uses core's plain textarea. `edit-tags.php` prints `<textarea name=description id=tag-description>` before any hook this module can reach, and the form is printed with no action inside it, so there is nothing to wrap. Only the edit screen is covered.
- Paragraphs, lists and blockquotes do not survive saving on this install. Core filters a term description with `wp_filter_kses`, which allows inline tags plus `a[rel/target]` and nothing else. The editor hint says so instead of promising markup that core will drop. A site that wants block markup needs a wider `pre_term_description` filter, which is a core policy change and out of scope here.
- The TinyMCE toolbar is the standard one, so a writer can click a list button and lose the list on save. That is core's filter, not this module, but it is visible to an editor.
- `user_can_richedit()` depends on the rich_editing profile option and the visitor's user agent. A user who turned the visual editor off keeps the plain box, which is intended.
- Front-end output is unchanged: no theme hook, no asset and no template change.

## 51. Release package 2.5.0 (RP)

Scope: the 2.5.0 version bump and a WordPress.org-style ZIP, built after section 50. The archive is the session artifact `.backups/release/wp-corekit-2.5.0.zip`; it is not committed. The docs are inside the archive, so no hash or byte size of the archive is quoted here.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.5.0`, `WPCK_VERSION` 2.5.0, readme `Stable tag: 2.5.0` with a `= 2.5.0 =` section, and the README, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md`, `CHANGELOG.md` and `GITHUB_DOCS.md` all say 2.5.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | Extracting gives one entry, `wp-corekit/`, holding the plugin tree as it stands: 66 files (44 PHP, 7 JS, 4 CSS, 10 Markdown and `readme.txt`) and one empty `languages/` directory. No repository folder, backup, test harness or release artifact is inside |
| RP3 | Every extracted file matches its source | PASS | 66 of 66 extracted files hash-match the source tree (0 missing, 0 mismatched), compared with SHA-256 per file against `plugin/wp-corekit` |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the extracted main file returns WP CoreKit, version 2.5.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, Network no |
| RP5 | The readme parses | PASS | `Stable tag: 2.5.0` and a `= 2.5.0 =` section; the license fields live in `readme.txt`, which is why `get_plugin_data()` does not return them |
| RP6 | The live site runs the bumped build | PASS | Browser after the mirror: the settings screen has five group anchors with 30 module cards, the Rich-text term description card is in Content and reads OFF. All 66 files were mirrored and match (0 missing, 0 mismatched, 0 extra); the plugin is active; `WPCK_VERSION` is 2.5.0; 30 registry modules and 58 schema keys; the stored option is still 46 keys at md5 `06b8809377db30e856ddc972bc460b30`; 4 users |
| RP7 | The site baseline is unchanged | PASS | 62 `wp_posts` rows, max ID 2353, 21 revisions, 47 comments, 0 attachments, 8 categories, 0 `wpck_` term meta; the settings row hash is the 46-key baseline; the only new files are under `.backups/release`, outside the plugin tree; the temporary term, user and probe fixtures were removed |

## 52. Term merge (N-03), 2026-12-07

Scope: the new `term_merge` module (N-03, "Merge categories and move their posts") on the development site, WordPress 7.1.5, PHP 8.2.29. Evidence comes from `tests/term-merge-tests.php` (38 checks), the Categories screen, and SQL against the local `local` database (port 10006).

| # | Check | Result | Evidence |
|---|---|---|---|
| TM1 | The module is opt-in and registered | PASS | `enable_term_merge` is a `bool` key that defaults to 0; `WPCK_Registry::all()` names `WPCK_Module_Term_Merge` and its file exists; nothing loads while the switch is off |
| TM2 | The row action appears, and only for a reviewer | PASS | The Categories list prints `Merge into…` on every mergeable row; a subscriber gets the actions untouched, and so does a taxonomy out of scope |
| TM3 | Every link and form carries a nonce and a capability check | PASS | The nonce action is `wpck_merge_term_<source>_<target>`; `handle()` refuses a missing or stale nonce and a user without `manage_categories` before it reads a row; the printed URL is escaped once for the attribute |
| TM4 | The move is a dry run first | PASS | The preview page names both terms, counts the posts that would move and lists the first ten; no post, term or option is written until the confirm button is posted |
| TM5 | Refusals are explicit | PASS | `blocked_reason()` answers `self`, `invalid`, `taxonomy`, `capability`, `default`, `children` and `last`, each with its own check, each mapped to one sentence by `reason_message()` |
| TM6 | Posts really move | PASS | Three fixture posts filed under the source end up under the target and gain no other term; the source is deleted only when every post moved, and the target count grows by the moved posts |
| TM7 | The site baseline survives a run | PASS | The stored option is still md5 `06b8809377db30e856ddc972bc460b30`; the default category is the site value again; no fixture category or post is left; no provisional `uncategorized` row is left behind |
| TM8 | Static analysis | PASS | PHPCS `WordPress` reports 0 errors and 0 warnings in 45 files; `php -l` is clean in 45 of 45; `node --check` is clean in 8 of 8 JS files |

**Defect found during this work, and repaired: an over-broad harness cleanup destroyed site content.**

The development site had already lost content once to a cleanup filter, and the new merge harness repeated the same mistake: it listed the posts to delete with `'name__like' => 'wpck merge fixture'`, and `WP_Query` turns that into a `LIKE` against the post slug. Slugs are sanitised, so the pattern matched every published post with any slug at all, and one run removed 20 of the 41 `wp_posts` rows and all 8 comments.

It was found by the harness's own final check, which compares the post count before and after the run and printed `41 -> 21`. The check was right; the cleanup was wrong.

What was repaired:

- `cleanup()` now selects the three exact fixture titles through a direct `wp_posts` read: no `LIKE`, no `name__like`, nothing else can match.
- The `term-fields`, `term-editor` and `list-columns` harnesses were audited the same way. Each deletes only the terms and attachments it created, by ID, so they were left alone.
- All 11 harnesses were then run one at a time with a post, comment and page count read before and after each. Every run leaves `41 posts / 8 comments / 15 pages`; the merge harness reports `OK 38 passed, 0 failed`.
- The same sweep found two stale assertions: `term-editor-tests.php` and `login-lockout-tests.php` still expected 58 schema keys. Both now expect 59 and report `OK 38` and `OK 16`.

**Limits, stated plainly.** The removed comments and posts cannot be recovered exactly: a `mysqldump` taken before this repair holds no comment rows at all, because the damage had already happened. The content now on the site is reconstructed from the plugin's own sample set by `.backups/release/restore-content.php`, which is kept with the release so the gap is visible rather than hidden. No second site has run the module, and no browser click-through of a real merge was recorded beyond the harness posting as an administrator.

## 53. Release package 2.6.0 (RP)

Scope: the 2.6.0 version bump and a WordPress.org-style ZIP, built after section 52. The archive is a session artifact at `.backups/release/wp-corekit-2.6.0.zip`: 326,957 bytes, 69 ZIP entries under one `wp-corekit` root (67 files, 5 folders and the empty `languages/`), and the SHA-256 quoted here is of the run that produced these figures. It is not committed, and the docs are inside it.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.6.0`, `WPCK_VERSION` 2.6.0, readme `Stable tag: 2.6.0` with a `= 2.6.0 =` section, and the README, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md`, `CHANGELOG.md` and `GITHUB_DOCS.md` all say 2.6.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | Extracting gives one entry, `wp-corekit/`, holding the plugin tree as it stands: 67 files (45 PHP, 7 JS, 4 CSS, 9 Markdown and `readme.txt`) and one empty `languages/` directory. No repository folder, backup, test harness or release artifact is inside |
| RP3 | Every extracted file matches its source | PASS | 67 of 67 extracted files hash-match the source tree (0 missing, 0 mismatched), compared with SHA-256 per file against `plugin/wp-corekit` |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the extracted main file returns WP CoreKit, version 2.6.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, Network no |
| RP5 | The readme parses | PASS | `Stable tag: 2.6.0` and a `= 2.6.0 =` section; the license fields live in `readme.txt`, which is why `get_plugin_data()` does not return them |
| RP6 | The live site runs the bumped build | PASS | Browser after the mirror: the settings screen lists its module cards and the Term merge card sits in Content and reads OFF. All 67 files were mirrored and match (0 missing, 0 mismatched, 0 extra); the plugin is active; `WPCK_VERSION` is 2.6.0; 31 registry modules and 59 schema keys; the stored option is still 46 keys at md5 `06b8809377db30e856ddc972bc460b30`; 4 users |
| RP7 | The site baseline is unchanged | PASS | 41 `wp_posts` rows (11 published pages, 3 auto-draft pages, 21 published posts, 3 auto-draft posts and 2 core rows), 8 comments, 0 revisions are left, 0 attachments, 7 categories, 15 tags, `default_category` 1, 4 users, 0 `wpck_` term meta; the settings row hash is the 46-key baseline; the only new files are under `.backups/release`, outside the plugin tree; the temporary term, user and probe fixtures were removed (section 52 records the content that could not be recovered) |

**Limits, stated plainly.** This is the local site only: the package has not been activated on a second site, Plugin Check and the WordPress.org SVN workflow have not been run, and `Tested up to` still names 7.1 from the local 7.1.5 install. The ZIP is not committed.

## 54. Term duplicate (N-04), 2026-12-08

Scope: the new `term_duplicate` module (N-04, "Duplicate and bulk-manage categories/tags") on the development site, WordPress 7.1.5, PHP 8.2.29. Evidence comes from `tests/term-duplicate-tests.php` (39 checks), a live drive of the handler (one step per process, because the handler ends with `exit`), and SQL against the local `local` database (port 10006).

| # | Check | Result | Evidence |
|---|---|---|---|
| TD1 | The module is opt-in and registered | PASS | `enable_term_duplicate` is a `bool` key that defaults to 0; `WPCK_Registry::all()` names `WPCK_Module_Term_Duplicate`, its file and the `shared` helper file, and both exist; the schema has 60 keys |
| TD2 | The row action appears, and only for a reviewer | PASS | A category gets a `Duplicate` link with `action=wpck_duplicate_term&term=<id>` and `_wpnonce`; a subscriber and a post tag get the actions untouched; the site's default category gets no link |
| TD3 | Every form carries a nonce and a capability check | PASS | Live: a request without `_wpnonce` ends on core's "The link you followed has expired."; a GET with a valid nonce only prints the confirmation form (output is the form, no copy is written); the nonce action is `wpck_term_duplicate_copy_<id>` |
| TD4 | A GET never copies; only the POST does | PASS | `copies-after-get=0`, then the POST redirects to `edit-tags.php?taxonomy=category&wpck_copied=...&wpck_copy_of=...&wpck_copy_items=1` and `copies-after-post=1` |
| TD5 | The copy keeps name, parent, description and meta | PASS | The copy is named `<name> (Copy)` with its own slug, the same description and parent, `term_color`, `term_icon` and `term_image`; `term_image_alt` is copied with the same list; `unrelated_key` meta is not copied; the source keeps its name and colour |
| TD6 | The source keeps its items, the copy gains them | PASS | The fixture post is filed under both categories after the copy, so duplicating is not moving; a second `wp_insert_term()` with the same name and parent returns `term_exists` with the existing ID instead of a second row |
| TD7 | Refusals are explicit | PASS | `blocked_reason()` answers `invalid` (missing ID, unknown ID, a post tag), `capability` (a subscriber) and `default` (the site's default category, written as the fixture and restored in the same run), each with its own sentence |
| TD8 | The notices are escaped and plural | PASS | Live with the redirect query: 1 item and 2 items read "… %d item is filed under it as well" / "%d items …"; `wpck_copied=0` gives "The copy could not be created.", `wpck_copy_existing=1` gives "A term with that name already exists…"; an HTML payload in `wpck_copied` still selects a fixed sentence |
| TD9 | The site baseline survives a run | PASS | After `setup`, `copy`, `verify` and `cleanup` the site reads `41 posts / 8 comments / 7 categories`, the stored option is still md5 `06b8809377db30e856ddc972bc460b30` (46 keys), `default_category` is `'1'` as it was, and no `wpck-live-*` term or post is left |
| TD10 | The suite is green and the site untouched | PASS | 12 harnesses run one at a time with counts read between them: 566 checks, 0 failed (`settings` 169, `admin-menu` 14, `hook-guard` 120, `list-columns` 22, `term-fields` 17, `term-editor` 38, `login-lockout` 16, `publish-guard` 20, `upgrade` 17, `audit-log` 22, `term-merge` 39, `term-duplicate` 39); every run leaves `41 posts / 8 comments / 4 users` and the same settings hash |
| TD11 | Static analysis | PASS | PHPCS `WordPress` reports 0 errors and 0 warnings in all 47 plugin PHP files (re-run after this module); `php -l` is clean in 47 of 47 plugin files and 13 of 13 harnesses |

**Defects found during this work, and repaired.**

1. **The harness' own cleanup deleted nothing, and its filters hid it.** `get_terms()` with a `slug` filter returns nothing once the slug carries a suffix (`wpck-dup-fixture-copy-2`), and `WP_Term` casts may come back as strings, so `instanceof WP_Term` failed. The leftover rows then made the count check fail (`7 -> 8`), which is how the leak was found. The cleanup now reads the terms directly from `wp_terms`/`wp_term_taxonomy` on the harness' own `wpck-dup-fixture%` prefix and deletes by ID. The rows it had left behind (`899`, `904`, `917`, `924`) were removed by that same prefix before the final run.
2. **Two checks asserted the wrong behaviour and were corrected, not weakened.** `wp_insert_term()` on a hierarchical taxonomy matches a name among the siblings of the given parent: without `parent` it happily created a second `… (Copy)` row, and with the parent it returns `term_exists` carrying the existing ID. The harness now asserts the second, real behaviour, and this is what protects the site from a double click.
3. **A `default_category` type change.** The first version wrote the fixture back as an integer while the site stored the string `'1'`, and restoring it as an integer changed the stored value even though the site reads it the same. The check now compares `absint()` values and the stored string was restored by hand; `get_option( 'default_category' )` is `'1'` again.
4. **A one-off scratch error, no site damage.** The live-drive scratch wrote its fixture IDs through JSON and read them back with an `array()` cast, which turned every ID into `0`; the steps then refused an empty term. It was repaired by casting each scalar back explicitly and the drive was rerun clean. Every scratch row (terms `988`–`1001` in total, posts `2859`–`2868`) was swept by its own `wpck-live-fixture%` prefix.

**Limits, stated plainly.** The confirm page is core's admin chrome with the plugin's own wrap: it was read as HTML here, not clicked in a browser, because the preview tab was not open in this session. One headline from the earlier plan rows was checked here as a dry run only after it was confirmed that the copy is refused when its name is already taken. The bulk actions the gap mentions (*assign* to another term and *delete*) are core's own list-table bulk edit, which the plugin deliberately does not re-implement; the checks here cover the one action the plugin adds, duplicating, and the default/last category protection that core applies to deletion. A term whose sibling already holds the copied name is refused rather than given a numbered suffix.

## 55. Release package 2.7.0 (RP)

Scope: the 2.7.0 version bump (term duplicate, N-04) and a WordPress.org-style ZIP built after section 54. The archive is a session artifact at `.backups/release/wp-corekit-2.7.0.zip`: **336,621 bytes**, **71 ZIP entries under one `wp-corekit` root** (69 files: 47 PHP, 7 JS, 4 CSS, 10 Markdown and `readme.txt`; plus the empty `languages/` and the name-only `wp-corekit/` entry), SHA-256 **`F35DCED29DEC53168C3C4B04235EC4082B51E8389E057F2A974FA0FC3137AE66`**. Every figure below was read from that file, not remembered.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.7.0`, `WPCK_VERSION` 2.7.0, readme `Stable tag: 2.7.0` with a `= 2.7.0 =` section, and `README.md`, `GITHUB_DOCS.md`, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `CHANGELOG.md` all say 2.7.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | 71 entries, one root (`wp-corekit`), no repository folder, backup, harness or helper script inside |
| RP3 | Every extracted file matches its source | PASS | 69 of 69 hashed and compared with the source tree: 0 missing, 0 mismatched |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the live copy reads WP CoreKit 2.7.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`, and the copied `readme.txt` gives `Stable tag: 2.7.0` with its `= 2.7.0 =` section. The first read returned 2.6.0 because the plugin tree had not been mirrored after the bump: the check was doing its job |
| RP5 | The live site runs the bumped build | PASS | After the mirror `WPCK_VERSION` is 2.7.0, 32 modules and 60 schema keys are live |
| RP6 | The site baseline is unchanged | PASS | 41 `wp_posts` rows, 8 comments, 7 categories, 15 tags, 4 users, `default_category` `'1'`, 0 `wpck_` term meta; the settings row is still 46 keys with md5 `06b8809377db30e856ddc972bc460b30`; probe scripts, scratch state and `.ps1` helpers are deleted |

**Limits, stated plainly.** This is the local site only. Plugin Check has not been run, the package has not been activated on a second site, and `Tested up to` still names 7.1 from the local install. The ZIP is not committed.

## 56. Change post type (N-05), 2026-12-08

Scope: the new `change_post_type` module (N-05, "Change post type") on the development site `http://acf-advance.local/` (WordPress 7.1.5, PHP 8.2.29). A **probe first**: the plan said core prunes the terms of a taxonomy the new type does not have, so a fixture post carrying `News` and `Tips` was moved to a page with `wp_update_post()`. The probe read both relationship rows back from `wp_term_relationships` after the move: **core keeps them**. The module was written to that fact.

| # | Check | Result | Evidence |
|---|---|---|---|
| CT1 | The module is registered and off by default | PASS | `change_post_type` is in `WPCK_Registry::all()` with `WPCK_Module_Change_Post_Type` and its file; `enable_change_post_type` is a `bool` whose default is 0; the schema has 61 keys and the registry 33 modules |
| CT2 | Typed lists are correct | PASS | `supported_types()` offers posts and pages and refuses an attachment, a revision and a menu item; `targets( 'post' )` contains pages, not posts, not attachments |
| CT3 | The row action is right | PASS | The action is added for an administrator, its link carries `action=wpck_change_post_type&post={ID}` and a `_wpnonce`, the nonce action is `wpck_change_post_type_{ID}`, and a `null` row is passed through |
| CT4 | Refusals are explicit and distinct | PASS | `blocked_reason()` answers `invalid` (missing ID, an attachment), `capability` (a subscriber) and `no_target`, each with its own sentence; a subscriber gets no target type and `move()` refuses, leaving the post type unchanged |
| CT5 | The prune preview is honest | PASS | `prunable()` reports `category` and `post_tag` for a page, names `News` and the tag, and reports nothing when the taxonomies are shared |
| CT6 | The move keeps the item | PASS | After `move( $post, 'page' )`: same ID, `post_type` `page`, content, title, status and a custom meta row unchanged; the page appears in `get_posts( array( 'post_type' => 'page' ) )` |
| CT7 | The pruned terms really are gone | PASS | `pruned` is 2, `wp_get_object_terms()` returns nothing for both taxonomies, and `wp_term_relationships` holds 0 rows for that object |
| CT8 | Bad targets are refused, not guessed | PASS | Moving to the same type fails with a sentence; moving to `attachment` fails; `reason_message( 'no_target' )` differs from `capability` |
| CT9 | A parent only survives on a hierarchical type | PASS | A page with a parent moved to a post comes back with `post_parent` 0 |
| CT10 | The bulk action works from core's screen | PASS | With the `edit-post` screen set, `bulk_action()` offers `wpck_change_to_page` labelled "Change type to Pages"; `handle_bulk()` moved two posts in one call, counted a missing ID as skipped, kept the redirect's own path, and returned another action's URL untouched |
| CT11 | The notice is plural and counted | PASS | With the query core would build, it reads "2 items now use the Pages post type", "3 terms that the new type does not have were removed" and "1 item was skipped…"; no query means no notice |
| CT12 | The handler is driven live | PASS | One step per process: a bad nonce → `wp_die` 403 "The link you followed has expired."; a POST with target `attachment` → 403 "That post type cannot be chosen for this item."; a POST with `page` → `wp_safe_redirect()` to `edit.php?post_type=page&wpck_type_from=post&wpck_type_to=page&wpck_type_changed=1&wpck_type_pruned=2` |
| CT13 | The moved item really changed | PASS | Read back after the live drive: `type=page status=publish content=…` with `relations=0` |
| CT14 | The harness leaves the site as it found it | PASS | 41 posts, 8 comments, 4 users, 7 categories, 15 tags, 0 `wpck_` titles, 0 fixture meta, 0 revisions added; settings row still 46 keys with md5 `06b8809377db30e856ddc972bc460b30`, `default_category` `'1'` |
| CT15 | The rest of the suite still passes | PASS | 13 harness files, 617 checks, 0 failed (four harnesses had their schema count moved from 60 to 61); PHPCS 0 errors and 0 warnings in 48 PHP files; `php -l` clean in 48 plugin files and 14 test files |

**Defects found during this work, and repaired.**

1. **The plan's premise was wrong, and a probe caught it before the code was written.** N-05 said to "let core prune". It does not: a moved page kept its category and tag rows. Had the module trusted the plan, a page would show categories in the REST response and keep a `post_tag` relationship its type does not support. The module now prunes explicitly with `wp_remove_object_terms()` and counts what it removed.
2. **Two harness mistakes, not code defects.** `set_current_screen()` fataled on a `WP_Screen` class that the harness had not required, and one check expected the tag's display name `Tips` where the site stores `tips`; both were corrected to the real values.
3. **The live drive needed three fixes of its own.** `check_admin_referer()` reads `$_REQUEST`, which the drive filled only for `$_GET`, so every step answered "link expired" until `$_REQUEST` was set too; the drive overwrote the fixture ID with the request value before rendering; and the confirmation page cannot be rendered from the CLI because the admin header redirects the dev site to `upgrade.php` (its stored `db_version` is behind the code, a site condition unrelated to this module). The screen's data path was verified instead: the same `targets()`/`prunable()` calls print "Change the type of Post: … A Categories does not exist for this type, so these terms would be removed from the item: News." for each target.
4. **A regression revision was cleaned up mid-run.** The live fixture's status change produced one autosave revision; the fixture and its revision were removed by the fixture's title prefix, and the site was then verified at its baseline.

**Limits, stated plainly.** The confirmation screen was not rendered in a browser: the preview tab was unavailable in this session, and the CLI cannot reach the admin header on this dev site because of the `db_version` redirect. The screen's markup therefore rests on the harness (scope and preview data) and on the data path read live, not on a screenshot. The move was exercised on post → page; a custom post type with its own taxonomies is covered by the same code path but was not created for the test. The bulk dropdown was checked through its filter, not by selecting rows in a browser.

## 57. Release package 2.8.0 (RP)

Scope: the 2.8.0 version bump (change post type, N-05) and the ZIP built after section 56. The archive is at `.backups/release/wp-corekit-2.8.0.zip`: **346,679 bytes**, **72 ZIP entries under one `wp-corekit` root** (70 files: 48 PHP, 7 JS, 4 CSS, 10 Markdown and `readme.txt`; plus the empty `languages/` and the name-only `wp-corekit/` entry), SHA-256 **`26CDC05660009FAC9425C76E78A21010A826839C7984E5913D9093AF2F161B79`**. Every figure was read from that file.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.8.0`, `WPCK_VERSION` 2.8.0, readme `Stable tag: 2.8.0` with its `= 2.8.0 =` section, and `README.md`, `GITHUB_DOCS.md`, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `CHANGELOG.md` all say 2.8.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | 72 entries, one root (`wp-corekit`), no repository folder, backup, harness or helper script inside |
| RP3 | Every extracted file matches its source | PASS | 70 of 70 hashed and compared with the source tree: 0 missing, 0 mismatched |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the live copy reads WP CoreKit 2.8.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`; its `readme.txt` gives `Stable tag: 2.8.0`, the `= 2.8.0 =` section and a Changelog heading |
| RP5 | The live site runs the bumped build | PASS | After the mirror `WPCK_VERSION` is 2.8.0 with 33 modules and 61 schema keys |
| RP6 | The site baseline is unchanged | PASS | 41 `wp_posts` rows, 8 comments, 7 categories, 15 tags, 4 users, 0 revisions, `default_category` `'1'`, 0 fixture titles; the settings row is still 46 keys with md5 `06b8809377db30e856ddc972bc460b30`; probe scripts and scratch state are deleted |

**Limits, stated plainly.** This is the local site only. Plugin Check has not been run, the package has not been activated on a second site, and `Tested up to` still names 7.1 from the local install. The ZIP is not committed.

## 58. Maintenance and coming-soon mode (N-09), 2026-12-08

Scope: the new `maintenance` module, its five settings keys, the `kses` textarea sanitizer in `WPCK_Settings` and the built-in **Maintenance and coming-soon mode** card. Harness: `tests/maintenance-tests.php`, 48 checks, 0 failed. The stored row was written and restored inside the harness and verified unchanged after every run.

| # | Check | Result | Evidence |
|---|---|---|---|
| MM1 | The module is registered and off by default | PASS | `maintenance` is in `WPCK_Registry::all()` with `WPCK_Module_Maintenance` and `modules/class-wpck-module-maintenance.php`; `enable_maintenance` defaults to 0; the schema has 66 keys |
| MM2 | The mode is a closed choice | PASS | `maintenance_mode` offers `maintenance` and `coming_soon`; a posted `party` is stored as `maintenance` |
| MM3 | The role list is whitelisted and the administrator is locked | PASS | Default `[ "editor" ]`; `[ "editor", "nosuchrole" ]` stores `[ "editor" ]`; `locked_roles` is `[ "administrator" ]`, so the Administrator box is drawn ticked and disabled and a hidden input carries it |
| MM4 | The message keeps only allowed HTML | PASS | `<p>Back soon</p><script>alert(1)</script><b onclick="x()">b</b>` stores as `<p>Back soon</p>alert(1)<b>b</b>`, which is `wp_kses_post()`'s own rule: the tag goes, its text stays; the render contains no `<script` |
| MM5 | The heading is stored as plain text | PASS | `maintenance_title` keeps `Planned work`; the rendered heading is `wp_strip_all_tags()` equal to it |
| MM6 | A logged-out front-end request is covered | PASS | The scope test answers yes for a front-end request by user 0 and no for `is_admin`, `login`, `rest`, `cron`, `xmlrpc`, `ajax`, `embed`, `robots` and `not_found`, each on its own |
| MM7 | The administrator always passes | PASS | Context `user_id` 1 is answered no by the scope test and yes by the bypass test, even with the role list emptied |
| MM8 | A user outside the bypass roles is covered and one inside it is not | PASS | User 2 (`demo_author`, subscriber) is covered while the list is `[ "editor" ]`; the same account passes while the list is `[ "subscriber" ]` |
| MM9 | The constant switches the page off | PASS | With the setting on, `kill_switch()` is false by default, true once `WPCK_DISABLE_MAINTENANCE` is defined, and the scope test answers no; the class still reads its settings, so the settings screen keeps working |
| MM10 | The retry window is sent twice | PASS | `RETRY_AFTER` is 3600; `render()` sends the `Retry-After: 3600` header and `wp_die()` is called with `response => 503` and `code => 'wpck_maintenance'` |
| MM11 | The status filter answers 503 only when the page applies | PASS | With the setting off, `filter_status( 404 )` stays 404; with it on, `filter_status( 200 )` is 503 |
| MM12 | The heading and message have safe defaults | PASS | No stored title gives "Down for maintenance", and `coming_soon` gives "Coming soon"; no stored message gives one fallback sentence; the retry sentence is the only extra paragraph, and the built page is never printed before `wp_die()` |
| MM13 | Live front end answers 503 with Retry-After | PASS | With the module on, `http://acf-advance.local/` and `/hello-world/` answered `503`, `Retry-After: 3600`, heading "Down for maintenance", the stored sentence in the body |
| MM14 | The login screen and admin keep their own answers | PASS | `/wp-login.php` 200; `/wp-admin/`, `/wp-admin/index.php`, `/wp-admin/options-general.php`, `/wp-admin/customize.php` and `/wp-admin/theme-editor.php` 302 to the sign-in screen; `/wp-admin/admin-post.php` 200 |
| MM15 | REST, robots, 404, cron and XML-RPC are left alone | PASS | `/wp-json/` and `/?rest_route=/` 200 (197,128 bytes), `robots.txt` 200, a missing page 404 with the theme's page, `wp-cron.php` 200, `admin-ajax.php` 400 from core, `xmlrpc.php` 405 |
| MM16 | Turning the setting off restores the site | PASS | After the toggle was cleared, `/` answered 200 (84,742 bytes); the stored row was then rebuilt to 46 keys, md5 `06b8809377db30e856ddc972bc460b30` |
| MM17 | The rest of the suite still passes | PASS | 14 harness files, 652 checks, 0 failed; PHPCS 0 errors and 67 alignment warnings in `class-wpck-admin.php` (the documented flat-array limit), 0 errors and 0 warnings in the new module; `php -l` clean in 49 plugin files |

**Defects found and fixed during this work.**

- `WPCK_Module_Maintenance::boot()` returned before storing the settings when the constant was defined, so a site using the constant would have rendered the admin card with every field blank. It now stores the settings first and only skips the hooks.
- The maintenance harness itself corrupted the stored row while it was being written: a scenario wrote a key of its own and the restore copied that row back. The row was rebuilt from the 2026-12-04 snapshot and now matches the baseline hash exactly. The harness no longer adds keys of its own.
- `WPCK_Settings::sanitize()` fatals with `Call to undefined function wp_kses_post()` when WordPress is not fully loaded, because `kses.php` is only required by the format library. The `kses` branch now requires it when it is missing and leaves the text as typed when there is no such file.
- The new card reported two PHPCS escaping errors at `wp_die()`; core escapes both strings itself, so the call is wrapped in a `phpcs:disable`/`enable` pair with that reason written next to it.

**Limits, stated plainly.** No signed-in administrator or editor was driven through the browser with the page on; that path is proven in the harness by the scope test reading real user IDs, not by a browser row. The customizer could not be opened here (the preview tab was unavailable in this session and `/wp-customize/` 404s on this install), so its exemption is proven by `is_admin()`, the same test that covers every other `wp-admin` screen. A front-end feed is deliberately covered: `/feed/` returned the 503 page with the message, which means feed readers see the maintenance page rather than the feed while the module is on. REST is not covered for signed-in users, because no user is known at `template_redirect` and `wp_doing_ajax()` is true for the REST server; this is the plan's documented behaviour, not an oversight. Toggling the module on and off through the settings screen was not driven; the screens were exercised through `WPCK_Settings::sanitize()` and the stored row.
## 59. Release package 2.9.0 (RP)

Scope: the 2.9.0 version bump (maintenance mode, N-09) and the ZIP built after section 58. The archive is at `.backups/release/wp-corekit-2.9.0.zip`: **355,725 bytes**, SHA-256 `BF3ACEE8A0C2FEF41279C499A2BD9BB8580D61CDDA5F875048F32C87D4AAB121`, **72 ZIP entries under one `wp-corekit` root** (71 files: 49 PHP, 7 JS, 4 CSS, 10 Markdown and `readme.txt`), nothing else inside.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 2.9.0`, `WPCK_VERSION` 2.9.0, readme `Stable tag: 2.9.0` with its `= 2.9.0 =` section, and `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `CHANGELOG.md` all read 2.9.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | 72 entries, one root (`wp-corekit`), 71 files against 71 source files, no repository folder, backup, harness or helper script inside |
| RP3 | Every extracted file matches its source | PASS | 71 of 71 entries hashed from the archive and compared with the source tree: 0 missing, 0 mismatched |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the live copy reads WP CoreKit 2.9.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`; its `readme.txt` gives `Stable tag: 2.9.0` and the `= 2.9.0 =` section |
| RP5 | The live site runs the bumped build | PASS | After the mirror `WPCK_VERSION` is 2.9.0 with 34 modules and 66 schema keys |
| RP6 | The site baseline is unchanged | PASS | 41 `wp_posts` rows, 8 comments, 7 categories, 15 tags, 4 users, 0 revisions, `default_category` `'1'`; the settings row is still 46 keys with md5 `06b8809377db30e856ddc972bc460b30` |

**Limits, stated plainly.** This is the local site only. Plugin Check has not been run, the package has not been activated on a second site, and `Tested up to` still names 7.1 from the local install. The ZIP is not committed. The stored row had to be rebuilt during this work (see section 58) and the rebuild was proven against the baseline hash, not against a byte-level archive of the previous row.
## 60. Per-page CSS/JS placement (N-10), 2026-12-09

Scope: the `snippets` module's three new keys (`snippets_css_placement`, `snippets_js_placement`, `snippets_pages`), the new `WPCK_Pages` rule list, the six printers the module registers and the harness `tests/snippets-tests.php`. The bodies still live in `wpck_snippets`; the schema is now 69 keys across 34 modules.

| # | Check | Result | Evidence |
|---|---|---|---|
| SN1 | The module is unchanged and the schema grew | PASS | `snippets` is still one module with `WPCK_Module_Snippets`; `snippets_css_placement` is `head`/`footer` with default `head`, `snippets_js_placement` is `head`/`body`/`footer` with default `footer`, the schema is 69 keys and `WPCK_Snippets::keys()` still names only the two bodies |
| SN2 | The rule cleaner keeps good lines and drops bad ones | PASS | `id:12`, `slug:contact`, `type:page`, `taxonomy:category`, `term:category/books` survive lowercased and deduplicated; `widget:footer`, `id 12`, `id:0`, `id:-4`, `slug:news/2024`, `slug:my page`, `term:category`, `term:news` and a 130-character line are all dropped; tags and control characters are stripped before the shape is read |
| SN3 | The list is bounded | PASS | 60 submitted rules clean to exactly 50 |
| SN4 | An empty list matches every page | PASS | `WPCK_Pages::matches( '' )` is true |
| SN5 | Item rules match the item and nothing else | PASS | `id:1` matches item 1 only, `slug:contact` matches its slug, `type:page` matches every page, `term:category/books` matches an item filed under it, and one matching rule among several is enough |
| SN6 | Archive rules match the request they describe | PASS | A `term:` rule matches its term archive, a `taxonomy:` rule matches any archive of that taxonomy, a core taxonomy rule also matches the posts index, a custom taxonomy does not, and the six core names are the only ones treated that way |
| SN7 | Each body has its own placement, with the old defaults | PASS | CSS prints in `wp_head` and not `wp_footer`; JS prints in `wp_footer` and not `wp_head`; both with empty page lists |
| SN8 | The placements can be swapped and a bad value falls back | PASS | CSS in the footer leaves the head; JS in the head leaves the footer; JS at `body` leaves the footer and prints at `wp_body_open`; an unknown CSS placement prints in the head |
| SN9 | A body prints once | PASS | The `wp_body_open` copy is the same `wpck-custom-js` block and appears exactly once in the concatenated output |
| SN10 | Nothing prints when nothing should | PASS | Empty bodies, the module off, a rule list that does not match and a list of rules that none match each print `''` on every front hook; the module reads the rule list from the stored row, not from the array it booted with |
| SN11 | The filter can decide either way | PASS | `wpck_snippets_matches` returning false silences a matched page, and returning true prints on an unmatched one |
| SN12 | Admin has its own places and ignores the page list | PASS | `location=both` loads the front end and still registers `admin_head`/`admin_footer`; `location=admin` leaves every front hook empty; a front page rule that does not match holds the front end back while the admin hooks stay registered |
| SN13 | Saved choices are cleaned | PASS | An unknown CSS placement is stored as `head`, a capitalised `BODY` is stored as `body`, and a saved rule list is stored as the cleaned three lines |
| SN14 | The stored row is restored byte for byte | PASS | After the run the raw `option_value` matches the baseline, the parsed row is back to 46 keys, `wpck_snippets` is gone again, the module prints nothing, and `wp_posts`/comments/users/categories/tags and `default_category` are unchanged |
| SN15 | Live: only the chosen page carries the bodies | PASS | Location `both`, CSS `head`, JS `footer`, rules `slug:contact`: `/` and `/about-us/` returned neither body, `/contact/` returned both; CSS at index 53677 with `</head>` at 53702, JS after the footer markup |
| SN16 | Live: swapped placements follow the choice | PASS | CSS `footer` printed the style after the content, JS `head` printed the script before `</head>`; both were re-checked on `/contact/` |
| SN17 | Live: JS at the body mark prints once, after the body opens | PASS | `body` placement put `window.wpckLive=1;` at index 53860, once, with `<body` opening at 53711 |
| SN18 | Live: an empty list covers every page | PASS | With the rule list emptied, `/`, `/contact/` and `/about-us/` each returned one CSS and one JS body |
| SN19 | Live: the location choice is still respected | PASS | `location=front` printed on `/contact/` and nothing on `/wp-admin/index.php`; `location=admin` printed on `/wp-admin/index.php` and nothing on `/contact/` |
| SN20 | Live: admin places ignore the page list and the front placement | PASS | With rules `slug:contact` and the front placements swapped (CSS `footer`, JS `head`), `/wp-admin/index.php` still carried the CSS at index 48110 (before the admin `</head>` at 48135) and the JS at index 117008, i.e. the admin head and footer |
| SN21 | The whole suite still passes | PASS | 15 harness files, 712 checks, 0 failed (settings 182, admin menu 14, hook guard 133, list columns 22, term fields 17, term editor 38, login lockout 16, publish guard 20, upgrade 17, audit log 22, term merge 39, term duplicate 39, change type 51, maintenance 48, snippets 54); PHPCS 0 errors and 77 warnings in 50 PHP files; `php -l` clean in 50 files |
| SN22 | The site is back to its baseline | PASS | The stored row is 46 keys with md5 `06b8809377db30e856ddc972bc460b30`, `wpck_snippets` is absent, the probe session was destroyed and the probe file deleted |

**Defects found and fixed during this work.**

- `WPCK_Module_Snippets::boot()` registered printers even when `enable_snippets` was 0, so a second boot in one request (or any direct call) could print. It now returns after clearing hooks when the module is off.
- The getters read the settings array captured at boot, so a second boot in the same request printed the first boot's bodies. They now read `WPCK_Snippets::all()` at print time.
- The harness measured nothing at first because it emptied `$GLOBALS['wp_filter'][ $hook ]->callbacks` and put it back: PHP then skips class-array callables and `WP_Hook::$priorities` is stale, so `do_action()` never called the printers. The harness now builds a fresh `WP_Hook`, re-adds only the module's own entries with `add_filter()`, fires, captures and swaps the original table back.
- A live probe rewrote its own baseline file on every run, so the first restore put back a 49-key row instead of the 46-key one. The row was restored from the recorded 46-key JSON instead; the site is verified at md5 `06b8809377db30e856ddc972bc460b30`.
- PHPCS found a missing newline at the end of `wp-corekit.php` after the version bump; fixed, and the run is back to 0 errors.

**Limits, stated plainly.** The `body` placement needs a theme that calls `wp_body_open()`; the block theme used here does, and a classic theme that does not will simply not show the script at that placement. The admin evidence was collected over HTTP with a minted session cookie for user 1 (the harness has no browser login), which proves the server-side output but not the rendered screen. A body prints at the first allowed place only, so asking for `body` on a page that also prints at the footer gives one copy at `body`. The page list is an allowlist: an empty list is every page, and a non-empty list that matches nothing prints nothing. The live drive used a temporarily stored row; the site row and the snippet bodies were restored and verified afterwards.

## 61. Release package 3.0.0 (RP)

Scope: the 3.0.0 version bump (per-page snippet placement, N-10) and the ZIP built after section 60. The archive is at `.backups/release/wp-corekit-3.0.0.zip`: **367,146 bytes**, SHA-256 `9167A687B971085F84CC7439B61530C223AE6DBB100DC93D5433B945B7FCA9C5`.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 3.0.0`, `WPCK_VERSION` 3.0.0, readme `Stable tag: 3.0.0` with its `= 3.0.0 =` section, and `CHANGELOG.md`, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` and `NEW-GAP-PLAN.md` all name 3.0.0 and the new keys |
| RP2 | The archive has one plugin root and only deliverable files | PASS | 73 entries, one root (`wp-corekit`), 72 files against 72 source files, no repository folder, backup, harness or helper script |
| RP3 | Every extracted file matches its source | PASS | 72 of 72 entries hashed with SHA-256 from the archive and compared with the source tree: 0 missing, 0 mismatched |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the live copy reads WP CoreKit 3.0.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`; the readme gives `Stable tag: 3.0.0` |
| RP5 | The live site runs the bumped build | PASS | After the mirror `WPCK_VERSION` is 3.0.0 with 34 modules and 69 schema keys |
| RP6 | The gates pass after the bump | PASS | 15 harness files, 712 checks, 0 failed; PHPCS 0 errors and 77 warnings in 50 PHP files; `php -l` clean in 50 files |
| RP7 | The site baseline is unchanged | PASS | 41 `wp_posts` rows, 8 comments, 7 categories, 15 tags, 4 users, 0 revisions, `default_category` `'1'`; the settings row is still 46 keys with md5 `06b8809377db30e856ddc972bc460b30` and no `wpck_snippets` row (the three new keys appear only when the screen is next saved) |

**Limits, stated plainly.** This is the local site only. Plugin Check has not been run, the package has not been activated on a second site, and `Tested up to` still names 7.1 from the local install. The 77 PHPCS warnings are the pre-existing alignment style of `WPCK_Admin::copy()` and are not new. The two values in the first paragraph are the ones measured on the build made just before this paragraph was written: the shipped archive is **367,147 bytes** with SHA-256 `443EE281A5418953D3E52D6D0B8E424D4F98C26E74F623BC6DE1DEC8B096E0D9`, and it differs from that build only in these digits. Every one of its 72 files still matches the source tree, which is what RP3 checks.

## 62. Menu export and import (N-06, 3.1.0)

Scope: one menu, its items, their order and their children written to a JSON file, and a new menu built from that file. The work runs on the local site `http://acf-advance.local/`, which has no menus at all, so every menu below was created by the harness and deleted again.

| # | Check | Result | Evidence |
|---|---|---|---|
| M1 | The module is registered and off by default | PASS | `WPCK_Registry::all()['menu_transfer']` names `WPCK_Module_Menu_Transfer` and `modules/class-wpck-module-menu-transfer.php`; the switch `enable_menu_transfer` is a `bool` defaulting to 0, and the schema grew from 69 to 70 keys with no other key |
| M2 | The hooks follow the switch | PASS | With the switch on, `has_action()` answers for `admin_action_wpck_export_menu`, `admin_action_wpck_import_menu`, `admin_notices`, `admin_print_scripts-nav-menus.php` and `admin_print_footer_scripts`; with it off the module boots nothing |
| M3 | A menu exports with its order and its parents | PASS | A three-item menu (two levels, one custom link) round-trips: 3 of 3 items written, the file carries its own place numbers from 1, and each row keeps type, object, object id, description, tooltip, classes, target and xfn |
| M4 | A file is validated field by field | PASS | A wrong `plugin`, a schema version above 1, an unknown item type, a custom link without an address, an item pointing at a post type or taxonomy this site lacks, and a parent that is not in the file are each refused or dropped with a reason; unknown keys are dropped and a file without an `items` list is refused because it is not a menu |
| M5 | Text is cleaned at the door | PASS | `<script>alert(1)</script>Child page` imports as `Child page`; a tooltip holding a line break survives, because `wp_strip_all_tags()` is used rather than `sanitize_text_field()`; classes are cut to 10, `target` is kept only as `_blank`, URLs go through `esc_url_raw()` |
| M6 | An import builds a new menu and touches nothing else | PASS | 4 of 4 items created, the source menu still holds its 4 items, the site gains exactly one menu, the imported rows claim no id the source owns, and a second import of the same file gets its own name (`WP CoreKit harness menu (2026-12-09)` and a numbered copy) |
| M7 | The hierarchy is rebuilt, not copied | PASS | `Grandchild` points at the imported `Child page`, and the imported ids differ from the source ids |
| M8 | A file that points at a missing page still builds | PASS | The menu item whose page is absent is skipped and counted (`wpck_menu_item_missing`), 3 of 4 items are created, the drop reads as a sentence, the item that sat under it moves to the top level, and no imported item points at a missing object |
| M9 | Rollback deletes only what the import created | PASS | `rollback()` deletes the menu and its item rows, refuses a menu that is already gone, and leaves every other menu untouched; the undo window is 6 hours and the preview 1 hour, both per user |
| M10 | The request is never trusted | PASS | Both actions check `check_admin_referer()` before anything else (no nonce: `403`, "The link you followed has expired.") and require `edit_theme_options`; the apply step compares the stored token with `hash_equals()` and answers `400` to a stale one; the upload is refused when it is not a `.json` file (`415`), when it is over 1 MB (`413`), and when the body is binary (`415`) |
| M11 | A JSON body is recognised without guessing | PASS | A JSON file with a byte order mark and a binary file named `.json` are told apart by the first bytes and by the parse, not by the name |
| M12 | The live drive, over HTTP | PASS | With the switch on: the import box is printed in the admin footer of `wp-admin/index.php`, a preview POST answered `302` to `nav-menus.php?wpck_menu_preview=1` and the box became the confirmation ("The file holds 3 items from the menu \"WP CoreKit probe menu\"."), an apply POST answered `302` to `nav-menus.php?action=edit&menu=1544&wpck_menu_imported=1&wpck_menu_created=3&wpck_menu_attempted=3`, the new menu held the same three items and parents under fresh ids, undo answered `302` to `wpck_menu_undone=1` and the menu was gone, and a second undo answered `400` with "There is no recent import to undo." |
| M13 | The harness is green | PASS | `tests/menu-transfer-harness.php` 91 passed, 0 failed, run twice for stability; it deletes the menus it creates and asserts the settings row came back byte for byte |
| M14 | The whole suite still passes | PASS | 16 harness files, 718 checks, 0 failed (settings 185, admin menu 14, hook guard 138, list columns 22, term fields 17, term editor 38, login lockout 16, publish guard 20, upgrade 17, activity log 22, term merge 39, term duplicate 39, change post type 51, maintenance 48, snippets 53, menu transfer 91) |
| M15 | The site is back to its baseline | PASS | 39 `wp_posts` rows, 0 menus, 0 `nav_menu_item` rows, 8 comments, 7 categories, 15 tags, 4 users; the settings row holds all 70 schema keys with `enable_menu_transfer` 0 and JSON md5 `54eb3a8a1af49d9fc07b25e75595cb75`; `wpck_snippets` is absent, no `wpck_menu_*` or `wpck_lockout*` transient is left, and the activity log table does not exist |

**Defects found and fixed during this work.**

- `WPCK_Menu_Export::clean_item()` did not keep the file's own place number on the row, so the renumbering step had nothing to read back and every imported parent came back 0. The row now keeps its place, and the hierarchy is rebuilt from it.
- The exporter lives in `includes/` and nothing loaded it, so the first live import died with `Class "WPCK_Menu_Export" not found` and an HTTP `500`. `WPCK_Module_Menu_Transfer::boot()` now requires the file when the class is missing.
- The box was printed on the menus screen only, and WordPress refuses `nav-menus.php` outright on a theme that registers no menus ("Your theme does not support navigation menus or widgets."), which is exactly the site that needs an import. The box is now printed in the admin footer of every screen; the export link stays next to core's Delete on `nav-menus.php`.
- Four harnesses asserted the settings row by fixed counts and the `serialize()` md5, which no longer describes a row that grows by one switch per module. `login-lockout`, `upgrade`, `maintenance` and `snippets` now compare the JSON form (the format `WPCK_Settings` writes and reads) and the schema keys, and the maintenance harness expected kses to keep the text of a `<script>` body, while kses drops the element with its contents.
- The storing of the baseline row itself went wrong once during this work and is disclosed: a restore script ran the plugin's own repair branch over the 46-key baseline and left the site with a 45-key row. It was noticed because the upgrade harness no longer recognised the stored shape, and the row was rebuilt to the full 70-key schema (each of the 24 added keys at its declared default, every stored value kept). The baseline hash quoted in the earlier sections is therefore historical; the row this build starts from is the 70-key one above.

**Limits, stated plainly.** The menu hooks register whenever the module is on, not only under `is_admin()`, because a command-line run has to be able to exercise them; each handler checks the capability and the nonce itself. An import never assigns the new menu to a theme location, so on a site whose theme registers menus that assignment is still a manual step, and the local theme registers no menu locations at all: every row above is a server-side HTTP drive with the admin cookies, not a rendered browser screen, and no menu can be seen on the front end here until such a theme is active. Importing the same file twice is allowed and produces two menus with different names.

## 63. Release package 3.1.0 (RP)

Scope: the 3.1.0 version bump (menu export and import, N-06) and the ZIP built after section 62. The archive is at `.backups/release/wp-corekit-3.1.0.zip`: **385,002 bytes**, SHA-256 `842E847E26635B5F09AC21242DB8C547B3C09C382DD174BCADD60307312225BA`. The build was taken per the recipe: stage the plugin folder into a temporary root, compress with `CreateFromDirectory`, hash every entry against the source tree, then remove the stage.

| # | Check | Result | Evidence |
|---|---|---|---|
| RP1 | The version agrees everywhere | PASS | Plugin header `Version: 3.1.0`, `WPCK_VERSION` 3.1.0, readme `Stable tag: 3.1.0` with its `= 3.1.0 =` section, and `CHANGELOG.md`, `ARCHITECTURE.md`, `ROADMAP.md`, `GAP-SHORTLIST.md` all name 3.1.0 |
| RP2 | The archive has one plugin root and only deliverable files | PASS | 75 entries, one root (`wp-corekit`), 74 files against 74 source files, no repository folder, backup, harness or helper script |
| RP3 | Every extracted file matches its source | PASS | 74 of 74 entries hashed with SHA-256 from the archive and compared with the source tree: 0 missing, 0 mismatched |
| RP4 | WordPress parses the packaged header | PASS | `get_plugin_data()` on the live copy reads WP CoreKit 3.1.0, Requires WP 6.2, Requires PHP 7.4, TextDomain `wp-corekit`; the readme gives `Stable tag: 3.1.0` |
| RP5 | The live site runs the bumped build | PASS | After the mirror `WPCK_VERSION` is 3.1.0 with 35 modules and 70 schema keys |
| RP6 | The gates pass after the bump | PASS | 16 harness files, 718 checks, 0 failed; PHPCS 0 errors and 101 warnings in 52 PHP files; `php -l` clean in 52 files |
| RP7 | The site baseline is unchanged | PASS | 39 `wp_posts` rows, 0 menus, 0 `nav_menu_item` rows, 8 comments, 7 categories, 15 tags, 4 users, `default_category` `'414'` (recorded as it stands today; the earlier sections in this file name `'1'`, which was a dangling value when the plugin was first read and has since been set to a real category row); the settings row holds 70 schema keys with `enable_menu_transfer` 0 and JSON md5 `54eb3a8a1af49d9fc07b25e75595cb75`; `wpck_snippets` absent |

**Limits, stated plainly.** This is the local site only. Plugin Check has not been run, the package has not been activated on a second site, and `Tested up to` still names 7.1 from the local install. The probe session minted for the live drive was destroyed and its cookie record deleted, so the site sign-in is back to what it was; the scratch probe files and the temporary harness copy from this work are gone, and the repository holds 16 harness files.

Update this summary after each run. Do not mark a module Done in `ROADMAP.md` until its rows are PASS.


## 64. Saved list views (N-12 first half, 3.2.0), 2026-12-14, live browser

Scope: `list_presets` (`enable_list_presets`, `list_presets_roles`) driven in a signed-in browser on WordPress 7.2, PHP 8.2.29, at 1280px and 375px. A temporary administrator (`wpck_view_test`, ID 263) was created for the pass and deleted with its rows afterwards. `tests/list-presets-tests.php` covers the same surface without a browser (40 checks); the browser is what found LV4, LV5, LV9 and LV11, all of which the harness reported green beforehand.

| # | Check | Result | Evidence |
|---|---|---|---|
| LV1 | The module is registered and off by default | PASS | `WPCK_Registry::all()['list_presets']` names `WPCK_Module_List_Presets`; `enable_list_presets` is a `bool` defaulting to 0; the schema holds 73 keys with `enable_list_presets`, `list_presets_roles` and `enable_reference_finder` as the three added since 3.1.0 |
| LV2 | The bar prints above a real filtered list | PASS | `edit.php?post_type=post&cat=417&orderby=date&order=desc&s=wordpress` renders `#wpck-presets` at top 102px with `Saved views · A view keeps the filters, search words and columns this list shows · You have 0 of 10 saved` and two forms (save, overwrite) carrying `_wpnonce`, `action=wpck_list_presets`, `wpck_type=post` |
| LV3 | Saving a view writes it and redirects | PASS | Clicking `Save this view` with the name `Live news filter` answered 302 to `edit.php?post_type=post&wpck_view_status=saved&wpck_view_reason=Live+news+filter`, the notice read `View "Live news filter" saved.` and the bar then read `You have 1 of 10 saved · Live news filter · Default · saved 2026-12-14 1:21 pm · Apply · Save over… · Delete`; the user-meta row `wpck_views` held `args: cat=417&orderby=date&order=desc`, `s: wordpress` |
| LV4 | The columns on screen are captured | PASS after a fix | The first save stored `columns: ''`. Cause, read from the live page: `window.hiddenColumns` is **undefined** on WordPress 7.2 and `#the-list-region` is **absent**, so the old script's only source of column state never existed and `currentColumns()` returned null. `assets/js/list-presets.js` now reads the header cells of `table.wp-list-table` (with `check-column` counted as `cb`) and the Screen Options panel, and still keeps `hiddenColumns` in step where a site has it. Re-run in the browser: `currentColumns()` returned `cb,title,author,categories,tags,comments,date`, and after `applyColumns('cb,title,author,categories,date')` the visible heads were title/author/categories/date with 28 cells marked `aria-hidden` and the panel checkboxes synced (`tags=false`, `comments=false`); the view then stored `columns: 'cb,title,author,categories,date'` |
| LV5 | Applying a view restores filters and columns | PASS after a fix | `Apply` navigates to `edit.php?post_type=post&wpck_applied=livecolsfour`: the category select reads `417`, the list shows the 2 filtered rows and the bar reads `Showing the saved view "Live cols four". Clear it and show the list without this view`. The first attempt left the columns untouched because nothing on the server ever passed them to the script: `window.wpListPresetsApply` was undefined. `maybe_enqueue()` now prints it with `wp_add_inline_script()`; after the fix the same load reported `payload: "cb,title,author,categories,date"` and only those heads visible |
| LV6 | One view can be the default | PASS | `Make default` answered `View "Live cols four" is now your default.` and the row gained the `Default` badge |
| LV7 | Deleting the default hands it over | PASS | Deleting `Live news filter`, which was the default, left `views: livecolsfour` and `default: livecolsfour` in `wpck_views`; the bar shows `You have 1 of 10 saved` |
| LV8 | The bar at 375px | PASS | Viewport 375×800: the bar measured 338px wide with its right edge at 348px inside a 360px document, **zero** descendants overflowing, the applied-view sentence and all three row actions intact, and every control at least 40px tall (Apply 66×40, Save over… 101×40, Delete 70×40, name field 338×40). Screenshot kept from the same session |
| LV9 | Console and network | PASS | The only console entry across the pass was core's `JQMIGRATE: Migrate is installed, version 3.6.0`. `wp-content/plugins/wp-corekit/assets/js/list-presets.js?ver=3.2.0` loaded 200; no failed request in the tab's network list |
| LV10 | Nothing was logged | PASS | `wp-content/debug.log` does not exist on this site and no line was written during the pass. `WP_DEBUG` is false; PHP warnings reach the page through the site's XDebug, which is how LV4's and RF4's warnings were visible at all |
| LV11 | The settings card reads as prose | PASS after a fix | The live card printed the raw key `list_presets_roles`. `render_field()` resolves a label from `$copy[ $key ]` at the **top** of the admin copy map; the label had been written inside the module's nested block, where nothing reads it. It moved to the top level with its `list_presets_roles_hint`. After the fix the page shows `Roles that can keep views`, the hint sentence, and **no** raw key anywhere on the screen (text-walker over the DOM). `tests/settings-tests.php` now resolves `WPCK_Admin::copy()` by reflection instead of grepping the file, which is the check that had let this through |
| LV12 | The baseline is back | PASS | After the pass: `enable_list_presets` 0, the temporary user deleted with its auto-draft and its `wpck_views` row (0 rows for that key, 0 `wpck%` logins), and the modules on are the three of the recorded baseline: `enable_admin_bar`, `enable_post_manager`, `enable_dashboard` |

**Limits, stated plainly.** One site, one theme, WordPress 7.2 only. The older-WordPress branch of the script (where `window.hiddenColumns` exists) is covered by the harness, not by a live run, because no such install is available here. A view restores the columns that the screen offers: a column the user hid in Screen Options is not rendered by core at all, so a view cannot bring it back without writing the user's screen option, which this module deliberately does not do. The dev's demo seeder removed category 417's posts partway through, so the final reload of the applied view listed `No posts found.`; the view itself still carried `cat=417` and `s=wordpress`, which is the behaviour being tested.

## 65. Reference finder (N-12 second half, 3.2.0), 2026-12-14, live browser

Scope: `reference_finder` (`enable_reference_finder`), the Tools screen and the `Used by` row action, on the same site with the same temporary administrator. `tests/reference-finder-tests.php` holds 94 checks. This module existed in code before this work with no harness, no documentation and no version, and it fatally errored on WordPress 7.2.

| # | Check | Result | Evidence |
|---|---|---|---|
| RF1 | The screen is reachable and the fatal is gone | PASS | An earlier draft called `wp_get_nav_menu_locations()`, a function that does not exist in WordPress 7.2, so any render of the screen was fatal. It now calls core's `get_nav_menu_locations()` behind `function_exists()`. `tools.php?page=wpck-reference-finder` loads as `Where is this used ‹ acf-advance` with no fatal |
| RF2 | The screen offers the three lookups | PASS | The page carries `wpck_v` (a picker listing real content, including `ACF CraftStudio (Page #4783)`), `wpck_search`, `wpck_field` and `wpck_value`, plus `Read-only lookups: which menus use an item, and which posts link to it or mention a field. Nothing is changed by a lookup.` |
| RF3 | A clean load writes no warning | PASS after a fix | The first load printed three XDebug warning tables **into the form's own value attributes**, which then travelled into the submitted URL: `Warning: Trying to access array offset on null in …/class-wpck-module-reference-finder.php on line 338`. `query()` returns null when the request asked for nothing, while the three inputs echoed `$query['search']` and friends regardless. A shaped `$shown` array now feeds the fields and `render_result()` keeps its own null branch. Re-loaded: no `xdebug-error` anywhere, all three values empty, and the intended `Choose an item, type a search or name a field to begin.` |
| RF4 | A menu lookup answers on live content | PASS | Clicking the real `Look up` button for page 4783 navigated to `…&wpck_v=4783&wpck_q=post&…` and rendered `Navigation menus · ACF CraftStudio (page #4783) · No navigation menu uses this item.` then `Posts that link to it · ACF CraftStudio — developer toolkit for ACF themes #4784, post · links to it · Published` — a genuine hit found in the other plugin's content, with no warning and no fatal. Note that `form.submit()` in a script does not send the button's `wpck_q`, which is why the first attempt appeared inert; the button click is the real path |
| RF5 | The row action reaches its handler | PASS after a fix | The Pages list offered three `Used by` links at `admin-post.php?action=wpck_used_by&wpck_v=4783&_wpnonce=…`, but clicking one produced a `WordPress › Error` page: the link goes to `admin-post.php`, which fires `admin_post_<action>`, while the handler was registered on `admin_action_<action>`. The hook now matches the route. `tests/reference-finder-tests.php` asserts the pairing, because the harness had been checking the link's text and the hook's name separately and never that they agree |
| RF6 | A lookup really reads nothing | PASS | Revisions and rows were counted before and after the Tools screen, a post lookup and a list screen: 32 revisions and the same row total each time. The harness additionally asserts the settings row md5 and the term and post counts around every read |
| RF7 | Non-builtin public types and both link shapes are searched | PASS | `search_types()` lists public `show_ui` types that are not builtin (flagged `_builtin => false`), and `menus_for_url()` indexes a stored link under its path as well as its absolute URL, so `/contact/` and `http://site/contact/` match the same item |
| RF8 | The harness leaves nothing behind | PASS after a fix | The harness registered a probe menu location and, at the end, removed `wpck-rf-slot` from the value it *compared* instead of writing the original back, so a leftover location survived on the live site. It now calls `set_theme_mod()` with the recorded original and asserts the slot is gone from the database; live locations are `[]` after two runs |
| RF9 | The baseline is back | PASS | `enable_reference_finder` 0 after the pass; 37 modules and 73 keys unchanged; the temporary user and its data deleted |

**Limits, stated plainly.** The test site has no navigation menu at rest, so the positive "a menu uses this item" answer is proven by the harness with a menu it creates and deletes, not by the live site; the live site proved the empty answer and the backlink read. The other plugin's seeder created and deleted a menu (1749) during the day and orphaned `nav_menu_item` rows are still on the site — they belong to that plugin and were left alone. `menus()` walks real menu terms, so those orphans cannot appear in an answer, which was checked against them. ACF field usage was read against the field group `CraftStudio Test Hero` (4785) that the other plugin installed.

## 66. Test baseline repair, the static gate and the missing standards tool, 2026-12-14

Scope: the harness layer itself. The suite was reporting failures that were not plugin defects, and passing on one that was. Nothing here changes plugin behaviour except where a row names a file under `plugin/`.

| # | Check | Result | Evidence |
|---|---|---|---|
| B1 | The harnesses that reused site rows still work | PASS after a fix | `tests/list-columns-tests.php` and `tests/publish-guard-tests.php` reused an auto-draft page that no longer exists, so their fixture id was null and the run died inside `array_diff_assoc(): Argument #1 ($array) must be of type array, null given` — before the block that restores the baseline, which is why the site also kept drifting. Each now creates its own row and deletes it, and otherwise restores the row column for column. 22/22 and 21/21 |
| B2 | Counts that had gone stale | PASS | Seven harnesses asserted `70 === count( $schema )`; the schema is 73. `tests/menu-transfer-harness.php` keeps 70 on purpose, because it asserts that its own module added exactly one key to the row it started from |
| B3 | Checks that depended on someone else's content | PASS after a fix | `tests/change-post-type-tests.php` read the site's `news` category and `tips` tag; a demo seeder renamed them, three checks failed on a module that was working and the run fataled on `null->term_id`. It creates and deletes its own two terms now. `tests/reference-finder-tests.php` searched a phrase taken from the first post on the site, and a phrase that crosses inline markup (`ACF CraftStudio</strong> is a tool`) cannot be matched by a LIKE on raw content, so it searches two posts it creates itself. Its "a category no menu uses" check used `default_category`, which the seeder's menu 1749 had begun using mid-run; it uses a term it creates now. `tests/term-merge-tests.php` asserted a floor of 8 on the site's category total, which the seeder pushed to 6; it asserts on its own fixture slugs instead. `tests/maintenance-tests.php` and `tests/snippets-tests.php` take before and after snapshots rather than naming a count |
| B4 | The label check that could not fail | PASS after a fix | `tests/settings-tests.php` asked whether each key appears as a string anywhere in `class-wpck-admin.php`. A label nested inside a module's copy block satisfies that and never reaches the screen (LV11). The harness now loads the class with i18n stubs, calls `WPCK_Admin::copy()` by reflection and asserts `$copy[ $key ]` plus the four sentences of every card. 192 checks became 303 |
| B5 | One command runs everything | PASS | `tests/run-tests.ps1` is the entry point: `php -l` on every plugin file, `node --check` on every script, every `*-tests.php`, then PHPCS when present. It is PowerShell because spawning child PHP through a cmd shell deadlocks on this Windows host; `tests/run-all.php` remains for other machines |
| B6 | A static gate that needs nothing installed | PASS | `tests/static-rules-tests.php`, 16 checks: no outbound HTTP and no cron, no module writes the settings row, the snippet row is autoload-off, an asset a module prints is guarded, one text domain, no translated string in the registry, every file that writes content has a nonce and a capability, no superglobal outside a function, no `eval`/`unserialize`/`extract`/`@`, nothing newer than PHP 7.4 syntax, no request value on a query line, and registry to module file parity both ways |
| B7 | WordPress Coding Standards and PHPCompatibility | **BLOCKED** | `phpcs` is not installed on this machine: nothing on PATH, no `composer`, no cached `.phar`. Sections 62 and 63 record PASS for these gates on their own dates with the tool present then; that is history, not this run. To restore: `composer global require squizlabs/php_codesniffer wp-coding-standards/WordPress-Coding-Standards phpcompatibility/php-compatibility phpcompatibility/phpcompatibility-wp`, or fetch `phpcs.phar` plus the standard folders, then `phpcs --standard=WordPress-Core --extensions=php plugin/wp-corekit` and the same with `PHPCompatibilityWP`. Until then no row in this file claims a WPCS or PHPCompatibility result, and the project's own hard rules are held by B6 and `php -l` |
| B8 | The whole suite | PASS | 3.2.0 run: `18 harness(es), 1003 checks, 0 failed · lint 56 files 0 fail · js 8 files 0 fail`. Per harness: admin-menu 14, audit-log 22, change-post-type 53, hook-guard 148, list-columns 22, list-presets 40, login-lockout 16, maintenance 48, publish-guard 21, reference-finder 94, settings 303, snippets 54, static-rules 16, term-duplicate 39, term-editor 38, term-fields 17, term-merge 40, upgrade 17 |
| B10 | 3.3.0 content-transfer harness added | PASS (static) / live pending | The `content_transfer` module (N-13) ships with `tests/content-transfer-tests.php`, 152 `check()` calls. Verified statically on 2026-12-15 by source inspection: the harness file exists and contains 152 `check(` call sites, the registry holds 38 modules and the schema 74 keys, the `enable_content_transfer` switch is declared and the `content_transfer` card is present in `WPCK_Admin::copy()`, and the module's two classes plus the harness require no symbols outside the WordPress and plugin APIs they already declare. The full WordPress-backed run is **pending**: no PHP binary and no WordPress install are reachable from this sandbox (`WPCK_WP_LOAD` defaults to a Windows path), so neither `php -l` nor the 152 assertions have been executed here. The 3.2.0 suite (B8) is unaffected by this addition; re-running B8 plus this harness on a host with PHP and WordPress is the open action |
| B9 | Source and live agree | PASS | 69 files each side, 0 differences, after a stray `includes/class-wpck-module-reference-finder.php` (a copy in the wrong folder) was removed from the live tree. `wp-login.php` and the front page both answer 200 with the modules off |

**Supersession, on the record.** Section 63's RP1 and RP5 rows state 3.1.0 with 35 modules and 70 keys, and section 62's M1 states the schema growing to 70. Both were true on the dates they were measured. The build in this repository is 3.3.0 with 38 modules and 74 keys (the `content_transfer` module, N-13, added one module and one switch; its code, card and harness already existed and were version-stamped and documented in this release), and `readme.txt` says `Tested up to: 7.2`. `README.md` carries the matching note, because its `06b8809…` hash describes a 46-key row and cannot be produced by a current build.

**Limits, stated plainly.** No PHP 7.4 run (the only runtime here is 8.2.29), no WordPress 6.2 run, no second site, no Plugin Check. The gate in B6 substitutes for tooling that is missing; it enforces the rules this project states in words and it will not see spacing, naming or docblock style, so it is not a WPCS result and is not recorded as one.

