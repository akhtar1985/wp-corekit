# WP CoreKit

**Modular WordPress site-management toolkit.** 39 focused modules and 75+ individual settings — every single feature is **OFF by default**, so activating the plugin changes nothing until you switch something on.

- **Requires:** WordPress 6.2+, PHP 7.4+
- **License:** GPL-2.0-or-later
- **Current version:** 3.6.5 (see [CHANGELOG.md](CHANGELOG.md))

```text
Activate → open Settings → WP CoreKit → enable only what you need.
```

## Why WP CoreKit

Most "toolbox" plugins switch on a dozen things the moment you activate them. WP CoreKit is the opposite: it is a **switchboard**. Each of the 39 modules is a self-contained feature with its own toggle and (where relevant) its own settings — performance cleanups, security hardening, editor tweaks, content tools — all behind one isolated admin UI.

**Engineering constraints the plugin holds itself to:**

- Everything OFF by default — zero behaviour change on activation.
- One autoloaded option (`wpck_settings`) plus a non-autoloaded snippet store — tiny footprint on every page load.
- No cron jobs, no outbound HTTP calls, no Composer/Node build step, no data collected.
- Clean uninstall: options, user meta, post meta, transients and the single audit-log table are all removed.
- Settings API done properly: nonces, capability checks, a sanitize callback on every option.
- Custom table: one, with `dbDelta`, only if the Activity Log module is enabled.

## Module overview (39)

| | | |
|---|---|---|
| Disable comments | Limit post revisions | Heartbeat control |
| Remove emoji scripts | Hide admin bar on the front end | Duplicate posts and pages |
| Disable XML-RPC and pingbacks | Clean up the front-end head | Disable the theme and plugin file editors |
| Open external links in a new tab | Revision limit per post type | Admin menu per role |
| Duplicate navigation menus | List table columns | Export and import navigation menus |
| Export and import settings | Login protection and slug | Disable Block Editor per Post Type |
| CSS and JS snippets | Activity log | Menu order sorting |
| Native post list, ACF columns and checklist | Term image, colour and icon | Rich-text term description |
| Duplicate categories | Merge categories | Change post type |
| Maintenance and coming-soon mode | REST API restriction | Disable self-pingbacks |
| Remove dashboard welcome panel | Native page list, ACF columns and checklist | Disable RSS and Atom feeds |
| Autosave interval control | Dashboard widgets per role | Saved list filters and columns |
| Where is this used | Move one post or page as a file | Restrict a post or page by role |

Every module can also be exported/imported individually (JSON), so you can move a hand-tuned configuration between sites.

## Installation

1. Download **Code → Download ZIP** (or a release zip), unzip it.
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the `wp-corekit` folder zipped (the folder must contain `wp-corekit.php`).
3. Activate, then open **Settings → WP CoreKit**.

## The admin UI

The settings screen is a self-contained, SaaS-style shell that does not inherit wp-admin CSS: card-based modules with toggle switches, live search and Active/Inactive filters, accordions per module, an Export/Import tab with per-module selection, and a Plugin Info & Guide tab. Dark-mode tokens are built in, and all interactive controls are keyboard accessible.

## Self-check

`wpck-selfcheck.php` ships with the plugin (v3.6.0+). Open it in a browser while logged in as an administrator to run environment, option and module sanity checks — useful after moving a site between hosts.

## Documentation

The `docs/` folder covers the full engineering history and internals:

- [ARCHITECTURE.md](docs/ARCHITECTURE.md) — how the loader, registry and modules fit together
- [ADDING-A-MODULE.md](docs/ADDING-A-MODULE.md) — step-by-step guide to adding module #40
- [SECURITY.md](docs/SECURITY.md) — threat model and hardening notes
- [TESTING.md](docs/TESTING.md) — full manual test matrix
- [ROADMAP.md](docs/ROADMAP.md), [LIST.md](docs/LIST.md) — tracked work and feature ledger

## Changelog

All notable changes are documented in [CHANGELOG.md](CHANGELOG.md).

## Developer

**Akhtar Ali Shekh**
- Email: [web.aliakhtar@gmail.com](mailto:web.aliakhtar@gmail.com)
- GitHub: [github.com/akhtar1985](https://github.com/akhtar1985)
