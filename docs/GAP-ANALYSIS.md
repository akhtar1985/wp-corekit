# WP CoreKit — Gap Analysis & Suggestions

- **Date:** 2026-12-04
- **Version audited:** 2.1.0 (all 27 modules, 46 setting keys, includes/, assets JS, uninstall.php, tests/)
- **Method:** line-by-line code review; cross-checked against WordPress 7.1.5 on the LocalWP site (`post.php` action handling, `AUTOSAVE_INTERVAL`, `wp_print_inline_script_tag` availability). ACF free 6.8.12 was active.
- **Legend:** **B** = confirmed bug (code defect) · **G** = gap (missing feature or option) · **S** = suggestion
- **Priority:** **P0** = fix now (affects every user of that module) · **P1** = next release · **P2** = backlog

> **Working order has moved to [`GAP-SHORTLIST.md`](GAP-SHORTLIST.md).** This file keeps the detailed evidence and original priorities; where the two differ, the shortlist wins. B2 and B4 were re-rated from P0 to P1 after distinguishing silent order corruption and a large autoload cost from the release-blocking set: corrupted defaults, a fatal action, and an unreachable feature.
>
> **P0 update 2026-12-05:** B1 (type-corrupted defaults), the M20 bulk-duplicate fatal, the unreachable Export/Import UI and B8 (login slug in export) are fixed and verified. The rows below preserve the pre-fix evidence; see `GAP-SHORTLIST.md` for the post-fix status and evidence links.
>
> **Native foundation update 2026-12-05:** the custom Post/Page Manager screens were retired; the core Posts/Pages lists are now the only list implementation and the old URLs redirect to `edit.php` (P1-7 closed). The lists have capped typed ACF columns, and the block/classic editors have a read-only publishing checklist. The manager findings below are kept as the pre-migration audit record; complex ACF types remain open under P1-8.

---

## Part 1 — Confirmed bugs

| ID | Where | What is wrong | Impact | Suggested fix | Pri |
|----|-------|---------------|--------|---------------|-----|
| B1 | `includes/class-wpck-settings.php:63` `defaults()` | Every non-array default is cast to `(int)`. `login_slug` ('secure-login') → `0`, `snippets_css`/`snippets_js` ('') → `0`, `snippets_location` ('front') → `0`. | Fresh install: login page lives at **`/0`**; front end emits `<style>0</style>` and `<script>0</script>` when Snippets is enabled; export/import carries the corrupt values. Unit tests never assert string defaults, so 122/122 PASS hides it. | Make `defaults()` type-aware: keep strings for `text`, `select`, `textarea`; cast only `int`/`bool`. Add tests: `defaults()['login_slug'] === 'secure-login'`, `defaults()['snippets_css'] === ''`. | **P0** |
| B2 | `assets/js/order.js` + `WPCK_Module_Drag_Order::save_order()` | `save_order` assigns `menu_order` 1..N from the submitted ID list. On the paginated Page Manager, `order.js` submits only the **current page's** rows, so a drag on page 2 rewrites those items to positions 1–20, colliding with page 1. | Front-end order interleaves/corrupts once any list exceeds one page. Sort Order screen (≤500, single list) is unaffected. | Offset positions by the first item's existing `menu_order`, or send the full list, or hide drag handles beyond page 1 until fixed. Add a live test for a 25-page set. | **P0** |
| B3 | `modules/class-wpck-module-list-columns.php` + `assets/js/quick-edit.js` | Quick Edit Order input is hardcoded `value="0"`; JS fills it by reading the row's `.wpck-menu-order-value` span. If the user hides the Order column (Screen Options), the span is gone, the input stays 0, and **saving Quick Edit for any reason resets the order to 0**. Also `save_quick_edit` uses `wp_update_post`, which bumps `post_modified` — while the drag screen deliberately does not. | Silent data loss (order wiped) + inconsistent modified dates. | Render the real value server-side in `quick_edit_box()` (the action fires per-row inside `inline_edit()`, where the post is available), or fetch via AJAX fallback. Use the direct `$wpdb->update` pattern from `save_order` to avoid bumping `post_modified`. | **P1** |
| B4 | `includes/class-wpck-plugin.php:27` + snippet caps | The single option is **autoloaded** and each snippet textarea allows 200,000 chars. Up to ~400KB is unserialized on **every request**, front end included. | Contradicts the "built for shared hosting" positioning; measurable per-request cost. | Move `snippets_css`/`snippets_js` to a separate **non-autoloaded** option (`wpck_snippets`), or lower the cap. Export/import must handle both options. | **P0** |
| B5 | `modules/class-wpck-module-login-protection.php:88` | Slug match is a **suffix** test: `substr($path, -strlen($suffix)) === $suffix`. Any URL ending in `/<slug>` (e.g. a post at `/guides/secure-login`, or a real page with that slug) serves the login form instead of the page. Saving a slug never checks existing posts/pages for a collision. | Existing pages can be shadowed and become unreachable; confusing 404s. | Match the **full path** exactly (`$path === '/' . $slug` plus optional trailing slash). On save, check `get_page_by_path()`/`get_post_by_path` for collisions and fall back to the default slug with an admin notice. | **P1** |
| B6 | Same file, `record_failed_login` / `check_lockout` | Lockout transient is **never cleared on success** (no `wp_login` hook) and is keyed by IP only. Behind Cloudflare/reverse proxies `REMOTE_ADDR` is the proxy IP, so one attacker's failures lock out **all visitors** for 15 minutes. | Legitimate users locked out; site-wide login outage possible on proxied hosts. | Delete the transient on `wp_login`. Keep not trusting `X-Forwarded-For` (correct), but add a trusted-proxy setting or a per-username counter alongside the IP counter. | **P1** |
| B7 | `modules/class-wpck-module-rest-api.php` | README promises an "optional allowlist" — **no setting exists**; the allowlist is a hardcoded array + code filter. The allowlist includes `/` (route index), handing unauthenticated users the full route map (including plugin routes). It also blocks `/wp/v2/search`, `/wp/v2/comments`, `/wp/v2/media` for logged-out visitors. | Docs/code mismatch; the module weakens its own privacy goal via `/`; some front-end themes/plugins can break. | Remove `/` from the default allowlist (keep it filterable), or add a real setting. Document the allowlist honestly. Consider allowing `/wp/v2/search` read-only. | **P2** |
| B8 | `modules/class-wpck-module-export-import.php` | Export includes `login_slug` (the secret login URL). The code comment claims "none stored currently" — false. | Anyone who obtains the JSON file learns the login endpoint. | Add `login_slug` to the default exclusion list; fix the comment. Optionally stamp the file with the plugin version. | **P1** |
| B9 | `uninstall.php` | Deletes only the option. `wpck_order` term meta (drag-order) and `wpck_lockout_*` transients (login protection) survive deletion. | Orphaned data after uninstall. | Delete `wpck_order` meta for all taxonomies; delete `wpck_lockout_*` transients (scan `_transient_timeout_wpck_lockout_%`). | **P2** |
| B10 | `list-columns`, `disable-gutenberg`, `revisions-per-type` | All three build dynamic keys (`list_columns_{$post_type}`, `disable_gutenberg_{$post_type}`, `revisions_limit_{$post_type}`) but the schema only defines `..._post` and `..._page`. The loops iterate all public post types but **can never match a CPT**. | CPTs silently get no columns, no Gutenberg-disable, no per-type revision limit — while `drag_order` and duplicate support CPTs correctly. Inconsistent parity inside the kit. | Switch all three to a `post_types` picker field like `drag_order_post_types`, and store per-type limits as an array or generate keys from the picker. | **P1** |

### Minor findings (P2 unless noted)

| Where | Finding | Suggestion |
|-------|---------|------------|
| `class-wpck-module-dashboard.php` `remove_menus()` | Builds menu slugs like `index.php?page=dashboard_quick_press` that never exist — dead code. Fixed 2026-12-06: method and hook removed. Originally: Remove the method or wire it to real screen-option hiding. |
| Same file | `WIDGETS` titles are hardcoded untranslated English strings. | Use `__()` labels or drop the titles. |
| `class-wpck-module-self-pings.php` | `home_url()` string-prefix match misses `www.` / http-vs-https variants of the same site. | Compare normalized hosts (`wp_parse_url` + lowercase host). |
| `class-wpck-module-external-links.php` | `www.example.com` vs `example.com` counts as external → same-site links get `target="_blank"`. No domain exclusion list. Only `the_content` (widgets/feeds untouched). | Add an "keep same-site hosts" normalization and an exclusion-domain setting. |
| `class-wpck-module-drag-order.php` `front_order()` | Forces `menu_order title` on the blog main query; new posts (order 0) float above ordered content; no guard for theme-set `orderby`. | Only apply when the query has no explicit `orderby`, or document loudly. |
| Same file | Sort Order screen silently truncates at 500 items. | Show a notice when a type exceeds 500 and offer pagination or a warning. |
| `class-wpck-module-snippets.php` | Fallback branch (`wp_check_invalid_utf8` only) is dead code — `wp_print_inline_script_tag` exists since WP 5.7 and the plugin requires 6.2. | Delete the fallback. |
| `class-wpck-module-page-manager.php` bulk Duplicate | Copies meta but **not terms** (`wp_set_object_terms`), unlike the duplicate-post module. Two duplicate implementations, different behavior. | Unify on one duplicate helper used by all three. |
| `class-wpck-module-admin-menu.php` | Picker offers the Administrator role but `is_excluded_user()` silently ignores it. | Remove administrator from the picker or show a warning next to it. |
| `tests/settings-tests.php` | No assertions on string-typed defaults (B1), no module-level tests at all. | Add defaults-type tests; add boot tests per module with stubbed WP functions. |

---

## Part 2 — Feature-wise gap list (27 modules)

### Content

**1. Disable Comments** (`disable_comments`, no fields)
- Has: global `comments_open`/`pings_open` off, hides existing comments.
- G: **G1** global only — no per-post-type scope. **G2** hiding existing comments (`comments_array`/`the_comments` filters) is destructive and surprising; a user may want "close new comments only".
- S: per-type picker (reuse `post_types` field type); add a "hide existing" sub-toggle defaulting to off.

**2. Duplicate Post** (`duplicate_post`, no fields)
- Has: row, bulk, classic-editor link; posts/pages/public CPTs; copies terms and meta.
- G: **G3** no choice of the copy's status (always draft?). **G4** no meta exclusion list (copies everything except a small hardcoded skip list). **G5** no option to also duplicate children/attachments.
- S: status selector (draft/publish/same); exclusion list setting; document child behavior.

**3. Duplicate Menu** (`duplicate_menu`, no fields)
- Has: copies a menu + items recursively with hierarchy.
- G: **G6** button injection depends on `.menu-delete` existing in the DOM (breaks if the theme/menu screen changes). **G7** no per-item duplicate.
- S: keep; make injection fail-soft; consider item-level duplicate later.

**4. External Links** (`external_links`, no fields)
- Has: `target="_blank"` + `rel="noopener noreferrer"` on off-site `the_content` links via `WP_HTML_Tag_Processor`.
- G: **G8** no exclusion list for domains that should stay same-tab. **G9** www vs non-www treated as external (see minor findings). **G10** widgets/feeds/comments content untouched.
- S: exclusion-domains text field; normalize same-site hosts.

**5. Disable Feeds** (`disable_feeds`, no fields)
- Has: 404 on all core feed actions, removes feed links from head.
- G: **G11** blunt — no "summary only" mode (core Reading setting equivalent), no per-feed granularity, kills OPML.
- S: add a "shorten to summary" alternative option.

**6. Page Manager** (`page_manager`, no fields)
- **2026-12-05:** the custom screen was retired. The native Pages list supplies search, status counts, select-all, screen options, Quick Edit, hierarchy and row/bulk duplicate; the old URL redirects.
- The original **G12-G21** list gaps are resolved by the core list or no longer applicable: search (G12), sortable columns (G13), tab counts (G14), per-page screen option (G15), hierarchy (G17), row Duplicate/View (G18). **G16** tags on pages was never core behavior. **G19** CSV export was not built and is not planned. **G20** category filter does not apply to pages; hierarchy replaces it. **G21** remains: ACF columns are scalar-only with no field picker (P1-8).
- S: do not rebuild a manager screen. The next useful ACF work is type-aware complex columns, not a second table.

**7. Post Manager** (`post_manager`, no fields)
- **2026-12-05:** the custom screen was retired. The native Posts list supplies search, status counts, select-all, screen options, Quick Edit and row/bulk duplicate; the old URL redirects.
- **G22** is no longer a custom-list gap: WordPress provides the CPT list screens. The plugin's ACF columns are still limited to Posts/Pages, so CPT parity remains P1-6. **G23-G31** are resolved by the core list, except **G21** (scalar-only ACF columns, no picker), which remains P1-8.
- S: do not rebuild a manager screen; extend the native columns and CPT field support instead.

### Performance

**8. Revisions** (`revisions_limit`)
- Has: global cap via `wp_revisions_to_keep`.
- G: **G32** lowering the cap does **not prune existing** excess revisions (core only prunes on the next save of that post).
- S: document it, or add a manual "prune now" button to a future cleanup tool (no cron, fits rules).

**9. Revisions Per Type** (`revisions_limit_post`, `revisions_limit_page`)
- G: **G33** = B10 — post/page only, CPTs impossible.
- S: `post_types` picker + per-type values.

**10. Heartbeat** (`heartbeat_interval`, `heartbeat_frontend_off`)
- Has: interval filter; front-end script deregister.
- G: **G34** no per-screen scope (often you want Heartbeat off only outside the post editor). **G35** `heartbeat_frontend_off` defaults to **1** — front-end Heartbeat is off by default when the module is enabled; surprising, can break front-end features of other plugins that use Heartbeat.
- S: add a screens scope option; flip the default to 0 or document loudly.

**11. Emoji** (`emoji`, no fields)
- Complete standard removal. No gaps found.

**12. Head Cleanup** (`head_cleanup`, no fields)
- Has: generator, wlwmanifest, RSD, shortlink, adjacent links, feed generator.
- G: **G36** does not remove `wp-embed.min.js` / oEmbed discovery / REST `Link` headers. **G37** no `?ver=` asset version removal, no DNS-prefetch/resource-hint options.
- S: add embed removal + a "remove asset version strings" toggle (cheap, high value on shared hosting).

**13. Drag & Drop Order** (`drag_order_post_types`, `drag_order_taxonomies`)
- Has: Sort Order screen (≤500), drag + up/down, AJAX save, front-end main-query and term ordering, `menu_order`/`wpck_order` writers.
- G: **G38** = B2 (paginated manager collision). **G39** 500-item silent truncation. **G40** no "reset order" action. **G41** blog main-query flooding (minor findings).
- S: fix B2; add reset button; notice when >500.

**14. Autosave** (`autosave_interval`)
- Has: `AUTOSAVE_INTERVAL` constant (30–600s).
- G: **G42** no "disable autosave" option (min is 30s).
- S: optional off switch (define 0 / filter `wp_autosave_interval`?) — low priority; current behavior is safe.

**15. List Columns** (`list_columns_post`, `list_columns_page`)
- Has: ID, Words, Modified, sortable Order; Quick Edit Order field.
- G: **G43** = B10 (CPTs impossible). **G44** = B3 (quick-edit wipe). **G45** all four columns always added — no per-column toggle. **G46** only Order is sortable.
- S: column picker; CPT picker; fix B3.

### Admin experience

**16. Admin Bar** (`admin_bar`, no fields)
- Has: hides the bar on the front end for everyone.
- G: **G47** no role granularity — unlike Dashboard and Admin Menu modules, there is no per-role option; you cannot "hide for subscribers only".
- S: add a `roles` picker consistent with the other two modules.

**17. Admin Menu** (`admin_menu_roles`, `admin_menu_items`)
- Has: per-role top-level/submenu hiding via item picker; display-only.
- G: **G48** administrator selectable but silently ignored (minor findings). **G49** display-only hiding is correct but users may mistake it for access control — no warning in the UI.
- S: UI note ("hiding is visual; capabilities still apply"); fix picker honesty.

**18. Dashboard** (`dashboard_widgets_roles`)
- Has: per-role widget hiding (Quick Draft, Events/News, Site Health), admin-bar notice drawer.
- G: **G50** At a Glance / Right Now not manageable. **G51** dead `remove_menus()` code. **G52** untranslated titles.
- S: fix dead code; optionally add At a Glance hide.

**19. Welcome Panel** (`welcome_panel`, no fields)
- Complete. No gaps found.

**20. File Editor** (`file_editor`, no fields)
- Has: caps denied for all roles, menu links hidden, `DISALLOW_FILE_EDIT` documented.
- G: **G53** no "allow administrators" escape hatch (some owners legitimately edit themes on staging).
- S: optional role exception, default off (deny all).

### Security

**21. Login Protection** (`login_slug`)
- Has: custom slug, GET redirect, IP lockout (5/15min), `WPCK_RECOVER_LOGIN` recovery.
- G: **G54** = B5 (suffix hijack, no collision check). **G55** = B6 (no reset on success, proxy IP lockout). **G56** login POSTs to `wp-login.php` stay allowed (documented "Partial") — the slug is obfuscation, not a wall; brute force still reaches the form directly. **G57** no 2FA, no "hide wp-admin from non-admins", no registration control, no login notifications.
- S: fix B5/B6 first. Be honest in docs that this is obfuscation + rate limiting. 2FA/hide-admin are separate design notes.

**22. XML-RPC** (`xmlrpc`, no fields)
- Has: `xmlrpc_enabled` off, 403 on the endpoint, pingback header removed, default ping status closed.
- G: **G58** no granularity — breaks Jetpack, mobile apps, remote publishing with no way to allow specific methods.
- S: document the trade-off (already partly done); optionally an "allow authenticated only" mode.

**23. REST API** (`rest_api`, no fields)
- G: **G59** = B7. **G60** author enumeration via `?author=` archives still open (module only gates REST).
- S: fix B7; consider an author-archive redirect option in a future module.

**24. Self Pings** (`self_pings`, no fields)
- G: **G61** host-variant miss (minor findings).
- S: normalize hosts.

**25. Snippets** (`snippets_location`, `snippets_css`, `snippets_js`)
- Has: CSS/JS only (D2), location select, safe-mode constant, escaped output.
- G: **G62** = B1 (corrupt defaults). **G63** = B4 (autoloaded 400KB). **G64** single CSS + single JS only — no multiple snippets, no per-snippet location, no per-snippet enable/disable.
- S: fix B1/B4; keep the single-snippet design (it fits the kit's size) or add a repeating structure later behind a design note.

### Tools

**26. Export / Import** (`export_import`, no fields)
- Has: JSON export with nonce, import validated through `WPCK_Settings::sanitize()`.
- G: **G65** = B8 (login_slug leak). **G66** no plugin version stamp in the file. **G67** settings only — no content (posts/pages/media) export anywhere in the kit.
- S: exclude login_slug by default; stamp version; content export is a separate design note.

**27. (Registry/admin plumbing)**
- G: **G68** no per-module tests — `tests/settings-tests.php` covers settings/registry only; every module is untested at unit level. **G69** no migration hook despite the version policy promising major-version migrations.
- S: add stubbed-WP boot tests per module; add an `upgrade` routine skeleton now so future majors have a place to migrate.

---

## Part 3 — Option-wise gap list (46 keys)

### The 27 `enable_*` keys
Uniform bool, default 0. No per-key gaps — but **B1** means the stored row is created with corrupt sibling values on activation, and **G68** means enabling any module has zero test coverage.

### The 19 field keys

| Key | Type | Gaps | Suggestion |
|-----|------|------|------------|
| `revisions_limit` | int 0–50 | G32 no pruning of existing revisions | Document; future cleanup tool |
| `heartbeat_interval` | int 15–120 | — | — |
| `heartbeat_frontend_off` | bool | G35 defaults to **1** (on) | Default 0 or loud docs |
| `revisions_limit_post` | int | G33 CPTs impossible | `post_types` picker |
| `revisions_limit_page` | int | G33 | merge into picker |
| `admin_menu_roles` | roles | G48 admin selectable but ignored | Picker honesty |
| `admin_menu_items` | menus | G49 no "display-only" warning in UI | UI note |
| `list_columns_post` | bool | G43 CPTs impossible | `post_types` picker |
| `list_columns_page` | bool | G43, G45 no per-column choice | picker + column toggles |
| `login_slug` | text/slug | **B1** stored as 0; **B5** suffix hijack + no collision check; B8 exported | Fix all three |
| `disable_gutenberg_post` | bool | G43-class CPT gap | `post_types` picker |
| `disable_gutenberg_page` | bool | same | merge into picker |
| `snippets_location` | select | **B1** stored as 0 (falls back safely); G64 no per-snippet location | Fix B1 |
| `snippets_css` | textarea | **B1** stored as `0` → `<style>0</style>`; **B4** autoloaded | Fix B1 + move storage |
| `snippets_js` | textarea | same as css | same |
| `drag_order_post_types` | post_types | G39 500 cap; G40 no reset | Notice + reset button |
| `drag_order_taxonomies` | taxonomies | same | same |
| `autosave_interval` | int 30–600 | G42 no off option | Optional |
| `dashboard_widgets_roles` | roles | G50 At a Glance not covered | Optional |

---

## Part 4 — Options/features the plugin does not have at all

Ranked by fit with the project's constraints (no tables, no cron, no outbound requests, shared hosting, everything off by default).

### Would fix existing gaps first (Part 1–3)
1. **B1, B2, B4** — P0 bug fixes, small diffs.
2. **CPT parity pass** (B10/G33/G43/G22) — one `post_types` picker pattern applied to three modules + Post Manager.
3. **Manager cheap wins** (G12–G15, G18, G21): tab counts, search, sortable headers, items-per-page, View/row-Duplicate, ACF column picker.

### New modules that fit the constraints
| Module | What it adds | Why it fits | Size |
|--------|-------------|-------------|------|
| **Security headers** | X-Frame-Options, X-Content-Type-Options, Referrer-Policy, optional CSP | Pure `send_headers`/`wp_headers` filters, no storage | Small |
| **Script/style cleanup** | Remove `wp-embed`, `?ver=` strings, optional defer/async | Hooks only | Small |
| **Manual DB cleanup tool** | One-click: expired transients, spam/trashed posts, orphaned postmeta | Manual button = no cron; pairs with G32 | Medium |
| **Reading options** | Noindex (discourage search engines), feed summary/full-text, posts-per-page default | Option writes to core settings | Small |
| **Maintenance / coming-soon mode** | Template redirect for logged-out visitors | `template_redirect` + option | Small |
| **Registration control** | Closed / registration / admin-created only | Core filters | Small |
| **Hide wp-admin for roles** | Front-end-only login gate for chosen roles | Complements login module | Medium |
| **Block pattern library** | User-saved reusable layout blocks via `register_block_pattern` | Option storage, native hooks | Small–Medium |
| **Custom page templates** | Ship 2–3 templates, assign per page via core dropdown | `theme_page_templates` filter | Medium |
| **ACF prompt** | Dismissible notice: "install/activate ACF to unlock ACF columns" | User-initiated install link; **no outbound requests** (core installer does the fetching) | Small |

### Needs owner approval (currently "Not planned" in ROADMAP)
- **CPT/Taxonomy builder** — the piece that would make the kit truly Shopify-like (type + fields + templates together).
- **Native Field Builder MVP** (scalar fields via `register_post_meta` + `show_in_rest`, definitions in an option, **no tables**) — removes the ACF dependency entirely.

### Honest recommendation on ACF
Nothing in the plugin currently *requires* ACF — managers degrade gracefully and ACF columns are a bonus. So the ACF prompt is a UX nicety, not a fix for broken features. Ship it (small, useful), keep ACF optional, and decide the Native Field Builder separately based on real demand. Do **not** architect the template features around ACF Pro (paid).

---

## Part 5 — Suggested order of work

1. **P0 fixes:** B1 (defaults), B2 (drag offset), B4 (snippet storage) + the missing default-type tests. *Fix bugs before adding features — every new module multiplies the audit surface.*
2. **P1:** B3, B5, B6, B8, B10 + CPT parity pass (G33/G43/G22).
3. **Manager cheap wins** (G12–G15, G18) — highest perceived value per line of code.
4. **New small modules:** Security headers → Script/style cleanup → Reading options → ACF prompt.
5. **Design notes (owner decisions):** Native Field Builder, CPT builder, maintenance mode, DB cleanup tool, quick-view drawer.
6. **P2 backlog:** B7, B9, minor findings table, G68 per-module tests, G69 migration skeleton.

Each item above follows the roadmap rule: design note before code, test rows before "Done".