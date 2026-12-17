# WP CoreKit — Complete Gap and Task List

**Version:** 3.5.1 (2026-12-15)
**Modules:** 39 built, 75 settings keys
**Purpose:** one file that says, for every gap and task the project has tracked, whether it is done or not done — and if not done, why.

Legend:
- **DONE** — code exists, passes its static checks, and (where noted) passes a live test.
- **DONE (static)** — code exists and passes static checks; the live WordPress-backed test is pending on a host with PHP.
- **NOT DONE — needs decision** — blocked on an owner decision recorded in `docs/ROADMAP.md` §Decisions or `NEW-GAP-PLAN.md` §4.
- **NOT DONE — not planned** — excluded by an owner decision. Only the owner can move it out.
- **NOT DONE — pending live test** — code exists but a live browser/PHP pass has not confirmed it.

---

## 1. Defects (P0 / P1 / P2) — all DONE

These were the stop-ship, correctness and quality defects tracked in `docs/GAP-SHORTLIST.md`. Every one is closed with a passing exit test and a `TESTING.md` section.

| ID | Defect | Status |
|----|--------|--------|
| P0-1 | Fresh-install settings corrupt every non-integer default | DONE |
| P0-2 | Post Manager bulk duplicate calls a non-existent method | DONE |
| P0-3 | Export/Import UI is unreachable | DONE |
| P1-1 | Paginated drag order overwrites earlier positions | DONE |
| P1-2 | Quick Edit can wipe a valid `menu_order` | DONE |
| P1-3 | Login lockout never clears and treats a shared IP as one attacker | DONE |
| P1-4 | Export leaks the login slug; import silently resets omitted settings | DONE |
| P1-5 | Large code snippets stored in the autoloaded settings option | DONE |
| P1-6 | CPT support silently no-ops in three modules | DONE (per-type CPT keys are read through filters; the settings screen shows post/page only by design) |
| P1-7 | The managers are not WordPress list tables | DONE (custom screens retired; native lists are the managers) |
| P1-8 | ACF columns were capped and scalar-only | DONE (typed cells for every ACF free field type) |
| P1-9 | Documentation and status drift | DONE |
| P2-1 | Login suffix matches nested paths | DONE |
| P2-2 | REST allowlist is undocumented and overly broad | DONE |
| P2-3 | Uninstall leaves plugin data | DONE (extended again in 3.5.1 — see §4) |
| P2-4 | The admin screen is a generic card catalog, not a control surface | DONE (redesigned 3.4.0 + 3.5.0) |
| P2-5 | The role picker offers a role the Admin Menu module ignores | DONE |
| P2-6 | Dashboard cleanup contains a dead menu removal | DONE |
| P2-7 | Import needs file guards | DONE |
| P2-8 | Front-end order filter can override the theme | DONE |
| P2-9 | Test coverage gaps | DONE (4 of 6 bullets; the 2 open bullets are ACF Pro repeater/flexible-content fields that ACF free does not ship — documented, not fixable without ACF Pro) |
| P2-10 | Disable comments leaves the Dashboard Activity widget's comment column | DONE |
| P2-11 | The checklist read a cleared required ACF field as complete | DONE |

---

## 2. Enhancements (ENH-1 to ENH-3) — all DONE

| ID | Enhancement | Status | Evidence |
|----|-------------|--------|----------|
| ENH-1 | Featured-image and page-template list columns | DONE | `TESTING.md` §44, 22 checks |
| ENH-2 | Optional "block publish until required fields set" | DONE | `TESTING.md` §45, 20 checks |
| ENH-3 | Rename + reorder admin menu items by role | DONE | `TESTING.md` §46, 14 checks |

---

## 3. New-feature backlog (N-01 to N-20)

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| N-01 | Category image, icon and colour | DONE | Term-fields module, `TESTING.md` §48 |
| N-02 | Rich-text term description | DONE | Term-editor module, `TESTING.md` §50 |
| N-03 | Merge categories and move their posts | DONE | Term-merge module, `TESTING.md` §52 |
| N-04 | Duplicate and bulk-manage categories/tags | DONE | Term-duplicate module, `TESTING.md` §54 |
| N-05 | Change post type | DONE | Change-post-type module, `TESTING.md` §56 |
| N-06 | Menu export/import | DONE | Menu-transfer module (shipped 3.1.0) |
| N-07 | Menu icons/images/badges + visibility by role/device | **NOT DONE — not planned** | Front-end behavior + asset change; would need a design note and an owner decision. Not built. |
| N-08 | Auto-expire / scheduled unpublish | **NOT DONE — needs decision** | Needs a `D#` decision on how to bound the no-cron expiry scan (date-indexed meta query + self-limiting window). Blocked. |
| N-09 | Maintenance / coming-soon mode | DONE | Maintenance module (shipped 2.9.0) |
| N-10 | Per-page CSS/JS + head/body/footer placement + page allowlist | DONE | Snippets module, `TESTING.md` §60 |
| N-12 | Saved list filters + columns per user; "Where is this used" | DONE | list_presets + reference_finder modules, `TESTING.md` §64/§65 |
| N-13 | Single post/page export/import with fields | DONE (static) | content_transfer module, `tests/content-transfer-tests.php` (152 checks). WordPress-backed run pending. |
| N-15 | Restrict page/post by role or login | DONE (static) | content_restrict module (shipped 3.5.0), `tests/content-restrict-tests.php` (68 checks). WordPress-backed run pending. |
| N-16 | Find & replace with preview + backup | **NOT DONE — needs decision** | Data-destructive bulk rewrite of `post_content`. Needs explicit owner go and its own TESTING section before any run. Blocked. |
| N-18 | View count / reading time / related posts | **NOT DONE — needs decision** | Reading time + related posts are pure reads (low risk). View count writes on the front end per request — clashes with cache/asset rules. Needs a `D#` decision (e.g. only count on uncached requests). Partially blocked. |
| N-19 | Redirect manager + 404 log | **NOT DONE — needs decision** | A redirect store is effectively a new table. Needs a `D#` decision. Also listed under Not planned in `ROADMAP.md`. Blocked. |
| N-20 | Quick-edit for ACF fields | **NOT DONE — not planned** | ROADMAP §6.1 says "do not build a field editor." Recommended against; if forced, it's a separate project. |

---

## 4. Gap-audit fixes (3.5.1) — all DONE

These were found by a systematic audit of the existing 39 modules (cross-referencing each module's card text against its code). None were in the live defect list. All fixed in 3.5.1.

| # | Module | Gap | Status |
|---|--------|-----|--------|
| 1 | maintenance | Literal `\n` printed on the maintenance page (single-quote `'\n<p>'`) | DONE |
| 2 | term_duplicate | `META_KEYS` listed fictitious keys no module writes — image/colour/icon silently dropped | DONE |
| 3 | content_transfer | Same fictitious `_wpck_term_image_alt` in `always_local()` | DONE |
| 4 | content_restrict | REST leak: restricted CPT's direct `GET /wp/v2/{cpt}/{id}` bypassed the filter | DONE |
| 5 | external_links | "in feeds" claim was false for full-content feeds (`the_content_feed` not hooked) | DONE |
| 6 | list_presets | `wpck_list_presets_types` filter could never add a CPT (allowlist re-checked against original constant) | DONE |
| 7 | term_fields | Uninstall left `wpck_term_image`/`colour`/`icon` term meta behind | DONE |
| 8 | content_transfer | Uninstall left `_wpck_content_import` marker on imported drafts | DONE |
| 9 | menu_transfer | Uninstall left `wpck_menu_pending_*`/`wpck_menu_undo_*` transients | DONE |
| 10 | export_import | Uninstall left `wpck_import_pending_*`/`wpck_import_backup_*` transients | DONE |
| 11 | disable_gutenberg + revisions_per_type | Filter docblocks pointed at the wrong file | DONE |

---

## 5. Roadmap items (1–21) — the owner's original feature list

| # | Item | Status |
|---|------|--------|
| 1 | Duplicate post, page and CPT (row, bulk, editor) | DONE (block panel duplicate button NOT TESTED — headless browser did not mount the block editor) |
| 2 | Drag-and-drop ordering for pages, CPTs and taxonomies | DONE |
| 3 | Duplicate navigation menus and items | DONE |
| 4 | External links open in a new tab | DONE |
| 5 | List table columns and quick edit | DONE |
| 6 | Revision limit per post type | DONE for post/page. CPT per-type keys are read through the `wpck_revisions_types` filter (fixed 3.5.1); the settings screen shows post/page only by design. |
| 7 | Disable XML-RPC and pingbacks | DONE |
| 8 | Clean up front-end head | DONE |
| 9 | Notice drawer and dashboard widgets per role | DONE |
| 10 | Admin menu visibility per role | DONE |
| 11 | Custom login slug and login protection | DONE |
| 12 | Disable file editor | DONE |
| 13 | Audit log | DONE |
| 14 | SMTP mailer and email log | **NOT DONE — not planned** (owner declined 2026-12-06) |
| 15 | Snippets (CSS and JS) | DONE |
| 16 | Export and import settings (JSON) | DONE |
| 17 | Post manager like Shopify, with ACF support | DONE (partial — the custom manager was retired; the native Posts list is the manager, with ACF columns/filters/checklist) |
| 18 | REST API restriction | DONE |
| 19 | Disable self-pingbacks | DONE |
| 20 | Remove Dashboard welcome panel | DONE |
| 21 | Shopify-style Page Manager | DONE (native Pages list is the manager) |

---

## 6. Milestones — all built

| Milestone | Scope | Status |
|-----------|-------|--------|
| 1.1 | Low-risk set (XML-RPC, head cleanup, file editor, external links, duplicate extras) | Built |
| 1.2 | Lists, menus, roles (roles field, dashboard, admin menu, revisions per type, list columns, duplicate menus, export/import) | Built |
| 1.3 | Security and logs (login slug/protection, snippets, audit log; SMTP declined) | Built |
| 2.0 | Post manager (menu order sorting, native manager, ACF support, publishing checklist, responsive layout) | Built |
| 2.1 | Admin experience and hardening (REST restriction, self-pingbacks, welcome panel, page manager) | Built |
| 2.2 | Term fields (image, colour, icon) | Built |
| 2.3 | Rich-text term description | Built |
| 2.4 | Term merge | Built |
| 2.5 | Term duplicate | Built |
| 2.6 | Change post type | Built |
| 2.7 | Saved list views | Built |
| 2.8 | Where is this used (reference finder) | Built |
| 2.9 | Move one post or page as a file | Built |
| 2.10 | Restrict a post or page by role | Built |

---

## 7. What is still NOT DONE

This is the single list of everything that is not finished, with the reason.

### Blocked on an owner decision

| Item | Why blocked | What needs to happen |
|------|-------------|---------------------|
| N-08 — Auto-expire / scheduled unpublish | No-cron expiry scan needs a bounded design (date-indexed meta query + self-limiting window) | A `D#` decision in `ROADMAP.md` on the scan bound |
| N-16 — Find & replace with preview + backup | Data-destructive bulk rewrite of `post_content` | Explicit owner go + its own `TESTING.md` section |
| N-18 — View count (the write half) | Writes on the front end per request; clashes with cache rules | A `D#` decision on counting only uncached requests |
| N-19 — Redirect manager + 404 log | A redirect store is effectively a new custom table | A `D#` decision permitting the table |

### Not planned (owner declined or excluded)

| Item | Reason |
|------|--------|
| Item 14 — SMTP mailer and email log | Owner declined 2026-12-06 |
| N-07 — Menu icons/images/badges + visibility by role/device | Front-end behavior + asset change; no design note, no owner ask |
| N-20 — Quick-edit for ACF fields | ROADMAP §6.1: "do not build a field editor" |
| Standalone SVG upload | Excluded |
| Arbitrary PHP/CSS/JS execution (PHP snippets) | Decision D2: CSS and JS only |
| Hooks inspector, shortcode builder, custom post type builder | Excluded |
| Dedicated media management | Excluded |
| User switching | Needs its own threat model |
| Cron management | Needs its own reliability review |
| Visual template manager | A separate project |

### Pending a live test (code exists, static checks pass)

| Item | What is pending |
|------|-----------------|
| N-13 content_transfer | WordPress-backed run of `tests/content-transfer-tests.php` (152 checks) on a host with PHP + WordPress |
| N-15 content_restrict | WordPress-backed run of `tests/content-restrict-tests.php` (68 checks) on a host with PHP + WordPress |
| Block editor duplicate button (NL9) | The headless browser did not mount the block editor, so the panel's own duplicate button was not clicked |
| Pages editor panel (DR5, NL9, NL10) | Same block-editor mount failure; the classic-editor fallback passed |
| 3.5.1 gap fixes | A live pass to confirm: maintenance page no longer prints `\n`; term duplicate carries image/colour/icon; restricted CPT REST refusal; external links in feeds; list_presets CPT filter |
| S1-14 | The documentation URL for the file-editor hardening link — owner input only |
| Readme contributor name | The WordPress.org contributor username — owner input only |

---

## 8. Summary counts

| Category | Total | Done | Not done |
|----------|-------|------|----------|
| Defects (P0/P1/P2) | 23 | 23 | 0 |
| Enhancements (ENH) | 3 | 3 | 0 |
| New features (N-items) | 17 | 11 | 6 (4 need decision: N-08, N-16, N-18, N-19; 2 not planned: N-07, N-20) |
| Roadmap items (1–21) | 21 | 20 | 1 (item 14 SMTP, not planned) |
| Milestones | 14 | 14 | 0 |
| 3.5.1 gap-audit fixes | 11 | 11 | 0 |
| **Total** | **89** | **82** | **7** |

The 7 not-done items are: **N-08, N-16, N-18, N-19** (need an owner decision), **N-07, N-20, item 14** (not planned). Everything else is done, modulo the live-test pending items in §7 (N-13 and N-15 are built and statically verified but await a WordPress-backed run; the block-editor duplicate button and the Pages editor panel await a browser that can mount the block editor).
