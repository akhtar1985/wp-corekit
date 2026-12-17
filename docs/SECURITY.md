# WP CoreKit: Security Model

This file lists what the plugin does to resist attack, what it does not do, and how to verify each claim. Keep it in step with the code. Do not claim a control that has not been tested.

## Trust boundaries

| Boundary | Trusted? | Control |
|---|---|---|
| Visitor request (front end) | No | The plugin reads no request data on the front end. |
| Logged-in editor request | Partly | Nonce and `edit_post` or `create_posts` capability on every state-changing action. |
| Settings form post | Partly | Settings API nonce, `manage_options` capability, sanitise callback with a whitelist. |
| Option row in the database | Trusted for shape, not for content | `get()` casts every value to its declared type and range. |
| Module file paths | Trusted | Hard-coded in `WPCK_Registry`. Never built from input. |

## Controls by area

### Access control
- Settings screen: `manage_options` checked in `WPCK_Admin::render()`, and again in `WPCK_Settings::sanitize()`.
- Duplicate action: `edit_post` for the source and `create_posts` for the type, checked in both the link builder and the handler.

### CSRF
- Settings save: Settings API nonce (`settings_fields()`), checked by `options.php`.
- Duplicate: `wp_nonce_url()` link with an action bound to the post ID, checked by `check_admin_referer()` in the handler.

### Input handling
- Settings: only keys in `WPCK_Settings::schema()` are kept. Booleans, integers and ranges are enforced.
- Duplicate: the post ID is read with `absint( wp_unslash() )`. Nothing else is read from the request.

### Output
- Every value printed in the admin screen goes through `esc_html`, `esc_attr` or `esc_url`.
- Row action HTML is built from escaped parts.

### Dangerous functions
- No `eval`, `assert` with strings, `create_function`, `preg_replace` with the `/e` flag, or `include` from input.
- `maybe_unserialize()` runs only on values from the plugin's own meta copy (duplicate module), never on request data.
- No `unserialize()` on request data.

### Data integrity
- No schema changes to core tables. The activity log's own table is created on demand, written only while that module is on, and dropped by `uninstall.php`; no bulk deletes outside it.
- Uninstall removes only rows the plugin wrote (`wpck_settings`, `wpck_snippets`, `wpck_snippets_migrated`, `wpck_order` term meta, `wpck_lockout_*` transients) on single site and multisite; no post, term, comment or user is deleted. Measured in `TESTING.md` section 21.
- Disable Comments hides comments but deletes nothing.
- Revisions limit affects future saves only.
- Duplicate creates drafts only and copies no edit-lock or history meta.

### Information disclosure
- No server paths, versions or debug output in the UI.
- `WP_DEBUG` is not required and no logging is added.

### Network
- No outbound HTTP requests. No telemetry. No remote fonts, scripts or styles.

## Controls added in 1.1.0

- **XML-RPC:** `xmlrpc_enabled` set to false (blocks authenticated methods only), plus a 403 for every request to xmlrpc.php before parsing. Pingbacks off.
- **Head cleanup:** removes tags only. Reads no request data.
- **File editor:** `map_meta_cap` returns `do_not_allow` for `edit_themes`, `edit_plugins` and `edit_files`. This also blocks direct URLs to the editors. Core update and install capabilities are not changed.
- **External links:** runs on front-end content only. Parses HTML with `WP_HTML_Tag_Processor`, not regular expressions. Changes only `target` and `rel` on `<a>` tags to other hosts.
- **Duplicate bulk and editor link:** bulk action uses WordPress's bulk nonce. Each ID is cast to int and checked with `can_duplicate()`. The editor link uses the same nonce as the row action.

## Controls added in 2.1.0

- **Custom login slug:** stored through the whitelisted schema, normalised with `sanitize_title()` and capped at 50 characters. Reserved paths fall back to `secure-login`. The request is served only when its path is exactly the login path (`home_url()` path plus the slug, so a subdirectory install is served under its base). A nested path such as `/foo/secure-login` no longer serves the form, and a longer name such as `/secure-loginX` does not match. `redirect_to` is passed through `add_query_arg()` without double encoding.
- **CSS/JS snippets:** the bodies are stored in `wpck_snippets` with autoload off, so they are not loaded on requests that do not print them. PHP is not accepted. CSS is stripped of all tags at save and output. JavaScript is printed with `wp_print_inline_script_tag()`, which escapes closing script tags. `WPCK_DISABLE_SNIPPETS` in `wp-config.php` turns all snippets off. Only users with `manage_options` can store snippets.
- **Settings import:** capability and nonce checked on every step before the upload is read. The PHP temporary path is used as-is (it is not run through text sanitising) and validated with `is_uploaded_file()`; extension, an inclusive 1 MB cap and a JSON check follow: `wp_check_filetype_and_ext()` when it recognises the upload, otherwise the first meaningful byte must be `{` or `[`, so a binary renamed to `.json` never reaches the parser. The read itself is bounded by the cap (`file_get_contents()` is asked for one byte over the limit), so memory stays bounded even if the file changed after the size check. The file must name this plugin and a layout this version understands, and every value is sanitised against the schema before it is compared or stored. Reading a file writes nothing: it is kept under a random token for one hour, and the write happens only on a second request that sends that token back with a fresh nonce. The previous settings are kept for six hours so the import can be undone. Omitted keys are reset rather than preserved (P1-4). Guards measured in `TESTING.md` section 25.
- **REST API:** logged-out requests are refused except a fixed list of public read routes (oEmbed plus the core content and taxonomy reads), extendable only through the `wpck_public_rest_routes` filter in code. The root route index is refused because it lists every registered route. Matching respects path boundaries, so an allowed prefix cannot authorise a sibling route; an authentication error returned by an earlier handler is kept, and a signed-in user is never restricted. The route is read from the REST query var, with the request URI as a fallback for servers that rewrite the path before WordPress parses it.
- **Settings screen:** nonce and `manage_options` stay in the Settings API. Tabs, search and switches are display-only; every value still goes through `WPCK_Settings::sanitize()`.

## Known limits

- The plugin does not add a web application firewall or rate limiting. The login module redirects direct GET requests to `wp-login.php` and adds a failed-login lockout with transients. It still accepts POST requests to `wp-login.php` so the core login form keeps working, so the custom slug is not a hard block on POST-based brute force. The lockout counts per client address and attempted account (5 failures, 15 minutes) with a short address-wide backoff for spraying (20 failures across accounts, 5 minutes), and a successful sign-in clears the count (B6 fixed 2026-12-06, `TESTING.md` section 16). It reads `REMOTE_ADDR` only and does not trust any forwarded header, so behind a proxy every visitor is counted as the proxy. It is not a replacement for hosting-level rate limiting or a WAF.
- The plugin does not scan for malware or backdoors in other plugins or themes.
- Duplicate copies custom meta as stored. If another plugin stores secrets in post meta, those secrets are copied too. Review this before enabling the module on a site that stores such data.
- Capability checks follow WordPress core. A site that grants `edit_posts` broadly grants duplicate access broadly.
- The export leaves `login_slug` out unless code re-adds it with `wpck_export_exclude_keys`, and the header names the excluded keys. A file that does include it can still be imported, and an import file otherwise contains the whole settings set, so treat exports as sensitive.

## Verification checklist

Run these on a test site before each release. Record the result, the date and the WordPress and PHP versions. Mark anything not run as NOT TESTED.

| # | Check | How | Expected |
|---|---|---|---|
| S1 | Settings page needs login and capability | Open `options-general.php?page=wp-corekit` logged out, then as Subscriber | Redirect to login, then 403 |
| S2 | Settings save needs nonce | POST to `options.php` without `_wpnonce` | Rejected |
| S3 | Unknown keys are dropped | Add `wpck_settings[evil]=1` to a save | Key absent from the stored option |
| S4 | Out-of-range values are clamped | Set revisions to 999 and heartbeat to 1 | Stored as 50 and 15 |
| S5 | Duplicate needs nonce | Open `admin.php?action=wpck_duplicate_post&post=ID` without nonce | 403 or nonce failure |
| S6 | Duplicate needs capability | As Author, duplicate another author's post | 403 |
| S7 | Duplicate ignores other IDs | Change `post` in a valid link to another ID | Nonce failure |
| S8 | No admin-only assets on the front end | View page source with all modules on but snippets empty | No `wpck` admin CSS/JS, classes or comments |
| S9 | Uninstall removes plugin data | Delete the plugin | `wpck_settings` gone, posts/comments intact, and plugin term meta/transients gone (currently not true; B9) |
| S10 | Disabled modules load nothing | Disable all, then `get_included_files()` in a debug snippet | No `modules/` files included |
| S11 | Snippet PHP is excluded and JS cannot break out | Save CSS with a script tag and JS with `</script><script>alert(1)</script>` | CSS tags stripped; JS closing tags escaped; no alert |
| S12 | Import rejects bad files | POST a non-JSON file and a request without a nonce | 400 invalid JSON; nonce failure |

Live smoke test: `tests/live/smoke.mjs` runs U1, U2, X1, X2, H1, H2 and R1 against the test site. It needs `WPCK_USER` and `WPCK_PASS` set in the environment.

Latest execution: 2026-12-04 (WordPress 7.1.5, PHP 8.2.29), after PHPCBF — S1 to S12 PASS, 12 of 12. See `docs/TESTING.md`, section 5, for the per-row evidence and the final-state artifact.

Automated checks available with no server changes: `php -l` on every file, and PHPCS with WordPress-Core, WordPress-Extra and WordPress-Docs rules.
